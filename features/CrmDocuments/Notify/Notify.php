<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm\Mail;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Notify		The mails of the portal part of the package. Where the portal is on, a document that is released is mailed to the active accounts of its client (release), an invoice that is open or sent is reminded the same way (remind) - both are
	 *						mails of the kind OWNER, set off by an account of the workbench in a POST, which counts against no cap - and what a customer does in the portal is mailed: an order (to the contact address of the company, and a confirmation to the
	 *						account that ordered), a decline and a report of a payment (to the contact address) are mails of the kind CLIENT, set off by a visitor's act, which count one try of the cap of mails an hour of the address that did it.
	 *
	 *						The keys are the package's own, crm-documents/<what>: release-<id>-<stamp of the second>, remind-<id>-<the time the reminder was noted>, order-<id of the record>, decline-<id of the record> and payment-<id of the record>. The call of
	 *						Mail::deliver() adds -<n> where it takes more than one mail, so that a key is kept with the portal in every form it can be queued in (keep()): the bare key and -0, -1 and on. A second call with the same key and the same mail is the same mail.
	 *
	 *						The markup is the project's (templates/mail/crm-documents-<name>.tpl, so that it can look like the project) and the words are texts of the project below /feature/crm-documents/mail-<part>/ in the language of the account
	 *						(Members::mailLocale(), else the native language of the website). The template is rendered first and the values go in afterwards in ONE pass (strtr), escaped, so that nothing a person wrote - a title, a note, a reason - is read as
	 *						markup, a fill or a shortcode. A mail whose template or word the project lacks is not sent: a warning names the mail, never a person, and the answer is 0.
	 *
	 *	@package						Dape/Nino
	 */
	class Notify {

		/**	The root of the words of the mails, as Mail::addWords() has it	*/
		public const string WORDS = '/feature/crm-documents/';

		/**	The most mails a call of the package makes at once under one key that has no -<n>: the forms a key is kept in are the bare key and this many with a number	*/
		private const int KEPT_FORMS = 2;

		/**	The page of the portal the mails link to, and the folder of the markup the project holds	*/
		public const string PAGE = '/portal/documents';

		/**	The route of the customer's download of a document: the PDF, with ?download=1 as an attachment	*/
		public const string DOWNLOAD = '/.crm/documents/pdf/';

		/**
		 *	The keys of the mails of the package
		 */
		public static function releaseKey( int $id, string $stamp ): string {

			return \Nino\Modules\CrmDocuments::KEY. '/release-'. $id. '-'. $stamp;
		}

		public static function remindKey( int $id, string $reminded ): string {

			return \Nino\Modules\CrmDocuments::KEY. '/remind-'. $id. '-'. $reminded;
		}

		public static function orderKey( int $record ): string {

			return \Nino\Modules\CrmDocuments::KEY. '/order-'. $record;
		}

		public static function declineKey( int $record ): string {

			return \Nino\Modules\CrmDocuments::KEY. '/decline-'. $record;
		}

		public static function paymentKey( int $record ): string {

			return \Nino\Modules\CrmDocuments::KEY. '/payment-'. $record;
		}

		/**
		 *	Keep a key with the portal in every form the outbox may get it in: the key as it is, and -0 to -<$count - 1> (Mail::deliver() adds the number where it takes more than one mail). In the transaction of the caller, or before the mail is queued
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id and number
		 *	@param		string		$key
		 *	@param		int				$count				How many mails the call may take; at least two forms are kept
		 *
		 *	@return 	bool											Whether every form was kept
		 *
		 *	@throws		\PDOException
		 */
		public static function keep( array &$appData, array $client, string $key, int $count = self::KEPT_FORMS ): bool {

			$kept = \Nino\Modules\CrmPortal\Mail::keepIn( $appData, $client, $key );

			for( $form = 0; $form < max( self::KEPT_FORMS, $count ); $form++ )
				$kept = \Nino\Modules\CrmPortal\Mail::keepIn( $appData, $client, $key. '-'. $form ) && $kept;

			return $kept;
		}

		/**
		 *	One mail of a call that makes more than one: made, or - where the project lacks a template or a word of it - left out with a warning, so that the other mails of the call still go
		 *
		 *	@param		string		$about				What the mail is about, for the warning
		 *	@param		\Closure	$make
		 *
		 *	@return 	array|null								What $make answers; null for a mail that could not be made
		 */
		private static function made( string $about, \Closure $make ): ?array {

			try {
				return $make();
			}
			catch( \OutOfBoundsException $e ) {
				trigger_error( 'CrmDocuments: the mail about '. $about. ' was not sent: '. $e->getMessage(), E_USER_WARNING );

				return null;
			}
		}

		/**
		 *	The link to a document in the portal, absolute: the page of the documents, filtered to the project of a document that has one, at the row of the document
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			id and project
		 *
		 *	@return 	string										'' where the site has no address to link to
		 */
		public static function href( array &$appData, array $document ): string {

			$path = \Nino\Modules\CrmPortal\Pages::address( $appData, self::PAGE );
			$path = $path === '' ? self::PAGE : $path;
			$query = (string) ( $document['project'] ?? '' ) === '' ? '' : '?project='. rawurlencode( (string) $document['project'] );

			return \Nino\Html::absoluteUrl( $appData, $path. $query. '#document-'. (int) $document['id'] );
		}

		/**
		 *	The link of an invoice to PayPal.me: made of the name the settings hold once it is checked again and of the sum; the currency is the euro
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			gross
		 *
		 *	@return 	string										'' where the settings hold no name, or the invoice has no sum or another currency
		 */
		public static function paypalLink( array &$appData, array $document ): string {

			$name = Settings::get( $appData, 'paypal' );
			$gross = $document['gross'] ?? null;

			if( preg_match( '/^[A-Za-z0-9]{1,20}$/D', $name ) !== 1 || is_int( $gross ) === false || $gross <= 0 || in_array( Settings::get( $appData, 'currency' ), [ '€', 'EUR' ], true ) === false )
				return '';

			return 'https://paypal.me/'. $name. '/'. intdiv( $gross, 100 ). '.'. sprintf( '%02d', $gross % 100 ). 'EUR';
		}

		/**
		 *	The mails of a release or a reminder, one for each active account of the client that has an address, each in the language of its account
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it
		 *	@param		string		$kind					release or remind
		 *	@param		bool			$download			Whether the release opens the download of the project's files: a sentence says so (release only)
		 *	@param		string		$note					A sentence of the owner (release only; '' for none)
		 *
		 *	@return 	array											[ { to, subject, body, replyTo }, ... ] in the order of the accounts; none for a client without an account that can be written to, for a client whose gate has a step pending, or where the site has no address to link to
		 *
		 *	@throws		\OutOfBoundsException			A word or a template the project lacks
		 */
		public static function compose( array &$appData, array $document, string $kind, bool $download = false, string $note = '' ): array {

			$link = self::href( $appData, $document );

			if( $link === '' || \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return [];

			// A client with a step of its gate to take is mailed nothing about its documents: the gate holds the page back from every account of it, and a mail cannot be taken back. Asked afresh, as the gate stands now
			$owner = \Nino\Modules\Crm\Clients::get( $appData, (int) $document['client_id'] );

			if( $owner === null || \Nino\Modules\CrmPortal\Gate::pending( $appData, $owner ) !== '' )
				return [];

			$release = $kind === 'release';
			$part = $release === true ? 'mail-release/' : 'mail-remind/';
			$markup = self::render( $appData, Mail::body( $appData, 'crm-documents-release' ) );
			$parts = [
				'detail' => $release === true ? self::render( $appData, Mail::body( $appData, 'crm-documents-release-detail' ) ) : '',
				'note'   => $release === true ? self::render( $appData, Mail::body( $appData, 'crm-documents-release-note' ) ) : '',
				'files'  => $release === true && $download === true ? self::render( $appData, Mail::body( $appData, 'crm-documents-release-files' ) ) : '',
			];
			$reply = trim( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/email' ) );
			$reply = filter_var( $reply, FILTER_VALIDATE_EMAIL ) === false ? '' : $reply;
			$project = $parts['files'] !== '' && (string) $document['project'] !== '' ? \Nino\Modules\Crm\Projects::get( $appData, (string) $document['project'] ) : null;
			$mails = [];

			foreach( \Nino\Modules\CrmPortal\Accounts::accounts( $appData, (int) $document['client_id'] ) as $id ) {

				$account = \Nino\Modules\Members::account( $appData, (string) $id );

				if( $account === null || $account['active'] !== true || filter_var( $account['email'], FILTER_VALIDATE_EMAIL ) === false )
					continue;

				$language = \Nino\Modules\Members::mailLocale( $appData, (string) $id );

				// The words are read in the language the project has words of, and the days are written in that language. Asked a second time, speak() answers the language the first call set
				$wanted = $language !== '' ? $language : \Nino\Locales::getNativeLocale( $appData );
				$before = Mail::speak( $appData, $wanted );
				$spoken = Mail::speak( $appData, $wanted );

				try {
					$mails[] = self::one( $appData, $document, $account, $release, $part, $markup, $parts, $link, $reply, $download === true ? $project : null, $note, $spoken );
				}
				finally {
					Mail::resume( $appData, $before );
				}
			}

			return $mails;
		}

		/**
		 *	One mail of compose(), in the words the caller has set
		 *
		 *	@param		string		$locale				The language the words are read in: the days of the mail are written in it
		 *
		 *	@return 	array											to, subject, body and replyTo
		 */
		private static function one( array &$appData, array $document, array $account, bool $release, string $part, string $markup, array $parts, string $link, string $reply, ?array $project, string $note, string $locale ): array {

			$words = static function( string $name, string ...$params ) use ( &$appData ): string { return Mail::text( $appData, self::WORDS. $name, ...$params ); };
			$name = self::line( (string) $document['title'] !== '' ? (string) $document['title'] : (string) $document['number'] );
			$about = $words( 'mail-release/line', $words( 'mail-release/kind-'. $document['category'] ), $name );
			$told = $release === true ? self::told( $appData, $document, $words, $locale ) : null;
			$owner = Settings::ownerName( $appData );
			$due = $release === true ? '' : Render::day( (string) ( $document['due_date'] ?? '' ), $locale );
			$greeting = $words( 'mail-release/greeting', (string) $account['name'] !== '' ? (string) $account['name'] : (string) $account['email'] );
			$intro = $release === true ? $words( 'mail-release/intro' ) : self::remindIntro( $document, $due, $owner, $words );
			$values = [
				'[[heading]]'  => $words( $part. 'title' ),
				'[[greeting]]' => $greeting,
				'[[intro]]'    => $intro,
				'[[document]]' => $about,
				'[[link]]'     => $link,
				'[[cta]]'      => $told === null ? $words( $part. 'button' ) : $told['button'],
				'[[notice]]'   => $words( $part. 'notice' ),
				'[[closing]]'  => $words( 'mail-release/closing' ),
				'[[owner]]'    => $owner,
			];
			$escape = static fn( string $value ): string => \Nino\Components::escape( $value );
			$pieces = [
				'[[detail]]' => $told === null || $parts['detail'] === '' ? '' : strtr( $parts['detail'], [ '[[detail-text]]' => $escape( $told['detail'] ) ] ),
				'[[note]]'   => $release === false || $note === '' || $parts['note'] === '' ? '' : strtr( $parts['note'], [ '[[note-text]]' => $escape( $note ) ] ),
				'[[files]]'  => $project === null || $parts['files'] === '' ? '' : strtr( $parts['files'], [
					'[[files-text]]' => $escape( $words( 'mail-release/files-text', self::line( (string) $project['title'] !== '' ? (string) $project['title'] : \Nino\Modules\Crm\Projects::named( (string) $project['id'], '' ) ) ) ),
					'[[files-link]]' => $escape( \Nino\Html::absoluteUrl( $appData, ( \Nino\Modules\CrmPortal\Pages::address( $appData, \Nino\Modules\CrmPortal\Pages::PROJECTS ) ?: '/portal/projects' ). '?project='. rawurlencode( (string) $project['id'] ). '&tab=files' ) ),
					'[[files-cta]]'  => $escape( $words( 'mail-release/files-button' ) ),
				] ),
			];

			return [
				'to'      => (string) $account['email'],
				'subject' => $told === null ? $words( 'mail-remind/subject', $about ) : $told['subject'],
				'body'    => strtr( $markup, array_map( $escape, $values ) + $pieces ),
				'replyTo' => $reply,
			];
		}

		/**
		 *	The first sentence of a reminder: the day the invoice was due, the day it is due, or no day
		 */
		private static function remindIntro( array $document, string $due, string $owner, \Closure $words ): string {

			if( $due === '' )
				return $words( 'mail-remind/intro-undated', $owner );

			return (string) $document['due_date'] >= date( 'Y-m-d' ) ? $words( 'mail-remind/intro-due', $owner, $due ) : $words( 'mail-remind/intro', $owner, $due );
		}

		/**
		 *	What the mail of a released document says in its own words, by the kind of the document: the subject (one line: a title is typed by the owner), the button and the sentence of the body
		 *
		 *	@param		string		$locale				The language the words are read in: the days are written in it
		 *
		 *	@return 	array											subject, button and detail, all plain text
		 */
		private static function told( array &$appData, array $document, \Closure $words, string $locale ): array {

			$category = (string) $document['category'];
			$kind = $words( 'mail-release/kind-'. $category );
			$number = self::line( (string) ( $document['number'] ?? '' ) );
			$title = self::line( (string) ( $document['title'] ?? '' ) );
			$id = in_array( $category, Documents::PLAIN, true ) === true ? ( $title !== '' ? $title : $number ) : ( $number !== '' ? $number : $title );
			$head = $id === '' ? $kind : $words( 'mail-release/subject-head', $kind, $id );
			$gross = is_int( $document['gross'] ?? null ) === true && in_array( $category, [ 'offer', 'invoice' ], true ) === true ? Money::format( $document['gross'], Settings::get( $appData, 'currency' ) ) : '';
			$day = Render::day( (string) ( $category === 'offer' ? ( $document['valid_until'] ?? '' ) : ( $document['due_date'] ?? '' ) ), $locale );
			$facts = [];

			if( $category === 'offer' ) {
				$project = self::line( (string) ( $document['project_title'] ?? '' ) );
				$head = $project === '' ? $head : $words( 'mail-release/subject-project', $head, $project );
				$facts = array_filter( [ $gross, $day === '' ? '' : $words( 'mail-release/subject-valid', $day ) ], static fn( string $fact ): bool => $fact !== '' );
				$detail = $words( 'mail-release/detail-offer' ). ( $day === '' ? '' : ' '. $words( 'mail-release/detail-offer-valid', $day ) );
				$button = $words( 'mail-release/button-offer' );
			}
			elseif( $category === 'invoice' ) {
				$facts = array_filter( [ $gross, $day === '' ? $words( 'mail-release/subject-due-none' ) : $words( 'mail-release/subject-due', $day ) ], static fn( string $fact ): bool => $fact !== '' );
				$ways = array_filter( [
					Settings::get( $appData, 'iban' ) !== '' || Settings::get( $appData, 'bank_name' ) !== '' ? $words( 'mail-release/detail-pay-transfer' ) : '',
					self::paypalLink( $appData, $document ) !== '' ? $words( 'mail-release/detail-pay-paypal' ) : '',
				], static fn( string $way ): bool => $way !== '' );
				$detail = ( $gross === '' ? $words( 'mail-release/detail-invoice' ) : ( $day === '' ? $words( 'mail-release/detail-invoice-now', $gross ) : $words( 'mail-release/detail-invoice-due', $gross, $day ) ) )
					. ( $ways === [] ? '' : ' '. $words( 'mail-release/detail-pay', implode( $words( 'mail-release/detail-pay-or' ), $ways ) ) );
				$button = $words( 'mail-release/button-invoice' );
			}
			else {
				$detail = $words( 'mail-release/detail-'. $category );
				$button = $words( 'mail-release/button-kind', $kind );
			}

			return [ 'subject' => $facts === [] ? $head : $words( 'mail-release/subject-facts', $head, implode( ', ', $facts ) ), 'button' => $button, 'detail' => $detail ];
		}

		/**
		 *	Mail the accounts of the client of a document that it was released (kind OWNER)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it, with its client
		 *	@param		bool			$download
		 *	@param		string		$note
		 *	@param		string		$stamp				The second of the release, for the key
		 *
		 *	@return 	int|string								How many mails the outbox took (0 where none could be made: no account that can be written to, a word the project lacks); 'address' where the site has no address; 'limit' as Mail::deliver() has it
		 */
		public static function release( array &$appData, array $document, bool $download, string $note, string $stamp ): int|string {

			return self::send( $appData, $document, 'release', $download, $note, self::releaseKey( (int) $document['id'], $stamp ) );
		}

		/**
		 *	Mail the accounts of the client of an invoice a reminder to pay (kind OWNER)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *	@param		string		$reminded			The time the reminder was noted, for the key
		 *
		 *	@return 	int|string								As release() has it
		 */
		public static function remind( array &$appData, array $document, string $reminded ): int|string {

			return self::send( $appData, $document, 'remind', false, '', self::remindKey( (int) $document['id'], $reminded ) );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *	@param		string		$kind
		 *	@param		bool			$download
		 *	@param		string		$note
		 *	@param		string		$key
		 *
		 *	@return 	int|string
		 */
		private static function send( array &$appData, array $document, string $kind, bool $download, string $note, string $key ): int|string {

			if( self::href( $appData, $document ) === '' )
				return 'address';

			$about = 'the document '. Render::name( $document );

			return Mail::attempt( $appData, $about, 0, static function() use ( &$appData, $document, $kind, $download, $note, $key, $about ): int|string {

				$mails = self::compose( $appData, $document, $kind, $download, $note );

				if( $mails === [] )
					return 0;

				$client = \Nino\Modules\Crm\Clients::get( $appData, (int) $document['client_id'] ) ?? [ 'id' => (int) $document['client_id'], 'number' => '' ];

				// The key is kept with the portal before the mail is queued: a client that is deleted takes its mails out of the outbox by it
				if( self::keep( $appData, $client, $key, count( $mails ) ) === false )
					return 0;

				return Mail::deliver( $appData, $mails, 'the mails '. ( $kind === 'release' ? 'about the release of ' : 'about the reminder of ' ). $about, true, $key, \Nino\Mail::OWNER );
			} );
		}

		/**
		 *	The mails of an order: to the contact address of the company that an offer was ordered, and to the account that ordered, in its language, the confirmation (kind CLIENT, key crm-documents/order-<record>)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			The offer, as Documents::get() has it, accepted
		 *	@param		array 		$record				The record of the order, as Records::insert() answers it
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$consents			The records of the consents that were given with the order
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address' where the site has no address to link to; 'limit'
		 */
		public static function ordered( array &$appData, array $document, array $record, array $client, array $consents = [] ): int|string {

			$link = self::href( $appData, $document );

			if( $link === '' ) {
				trigger_error( 'CrmDocuments: the mails about the order of document '. Render::name( $document ). ' were not sent: the site has no address to link to', E_USER_WARNING );

				return 'address';
			}

			return Mail::attempt( $appData, 'the order of document '. Render::name( $document ), 0, static function() use ( &$appData, $document, $record, $client, $consents, $link ): int|string {

				$owner = self::contact( $appData );
				$escape = static fn( string $value ): string => \Nino\Components::escape( $value );
				$name = self::line( (string) $document['number'] !== '' ? (string) $document['number'] : (string) $document['title'] );
				$who = self::line( (string) $record['member_name'] !== '' ? (string) $record['member_name'] : (string) $record['member_email'] );
				$customer = self::line( (string) $client['number']. ' '. \Nino\Modules\Crm\Clients::title( $client ) );
				$purposes = array_values( array_filter( array_map( static fn( array $consent ): string => (string) ( $consent['purpose'] ?? '' ), $consents ), static fn( string $purpose ): bool => in_array( $purpose, \Nino\Modules\CrmPortal\Consent::PURPOSES, true ) ) );
				$mails = [];

				if( $owner !== '' ) {

					$mails[] = self::made( 'the order of '. $name, static function() use ( &$appData, $document, $record, $owner, $escape, $name, $who, $customer, $purposes ): array {

						$before = Mail::speak( $appData, \Nino\Locales::getNativeLocale( $appData ) );

						try {
							$words = static function( string $key, string ...$params ) use ( &$appData ): string { return Mail::text( $appData, self::WORDS. 'mail-order/'. $key, ...$params ); };
							$consent = Mail::body( $appData, 'crm-documents-order-consent' );
							$rows = '';

							foreach( $purposes as $purpose )
								$rows .= strtr( self::render( $appData, $consent ), [ '[[sentence]]' => $escape( $words( 'owner-consent', $words( 'consent-'. $purpose ) ) ) ] );

							$account = self::line( (string) $record['member_name'] !== '' ? $record['member_name']. ' <'. $record['member_email']. '>' : (string) $record['member_email'] );
							$values = [
								'[[heading]]' => $words( 'owner-title' ),
								'[[intro]]'   => $words( 'owner-intro' ),
								'[[offer]]'   => $words( 'owner-offer', $name ),
								'[[client]]'  => $words( 'owner-client', $customer ),
								'[[sum]]'     => $words( 'owner-sum', Money::format( (int) $document['gross'], Settings::get( $appData, 'currency' ) ) ),
								'[[account]]' => $words( 'owner-account', $account ),
								'[[link]]'    => \Nino\Html::absoluteUrl( $appData, '/crm#document-'. (int) $document['id'] ),
								'[[cta]]'     => $words( 'owner-button' ),
								'[[notice]]'  => $words( 'owner-notice' ),
							];

							return [
								'to'      => $owner,
								'subject' => $words( 'owner-subject', $name, $customer, $who ),
								'body'    => strtr( self::render( $appData, Mail::body( $appData, 'crm-documents-order-owner' ) ), array_map( $escape, $values ) + [ '[[consents]]' => $rows ] ),
								'replyTo' => filter_var( $record['member_email'], FILTER_VALIDATE_EMAIL ) === false ? '' : (string) $record['member_email'],
							];
						}
						finally {
							Mail::resume( $appData, $before );
						}
					} );
				}

				if( filter_var( $record['member_email'], FILTER_VALIDATE_EMAIL ) !== false )
					$mails[] = self::made( 'the order of '. $name, static function() use ( &$appData, $document, $record, $owner, $escape, $name, $who, $purposes, $link ): array {

						$language = (string) ( $record['member_id'] ?? '' ) === '' ? '' : \Nino\Modules\Members::mailLocale( $appData, (string) $record['member_id'] );
						$wanted = $language !== '' ? $language : \Nino\Locales::getNativeLocale( $appData );
						$before = Mail::speak( $appData, $wanted );
						$spoken = Mail::speak( $appData, $wanted );

						try {
							$words = static function( string $key, string ...$params ) use ( &$appData ): string { return Mail::text( $appData, self::WORDS. 'mail-order/'. $key, ...$params ); };
							$consent = Mail::body( $appData, 'crm-documents-order-consent' );
							$rows = '';

							foreach( $purposes as $purpose )
								$rows .= strtr( self::render( $appData, $consent ), [ '[[sentence]]' => $escape( $words( 'confirm-consent', $words( 'consent-'. $purpose ) ) ) ] );

							$project = preg_match( \Nino\Modules\Crm\Projects::ID, (string) $document['project'] ) === 1 ? (string) $document['project'] : '';
							$owned = Settings::ownerName( $appData );
							$values = [
								'[[heading]]'        => $words( 'confirm-title' ),
								'[[greeting]]'       => $words( 'greeting', $who ),
								'[[intro]]'          => $words( 'confirm-intro', $owned, Render::day( substr( (string) $record['at'], 0, 10 ), $spoken ) ),
								'[[offer]]'          => $words( 'confirm-offer', $name ),
								'[[link]]'           => $link,
								'[[cta]]'            => $words( $project === '' ? 'confirm-button-documents' : 'confirm-button-project' ),
								'[[download]]'       => \Nino\Html::absoluteUrl( $appData, self::DOWNLOAD. (int) $document['id']. '?download=1' ),
								'[[download-label]]' => $words( 'confirm-download' ),
								'[[notice]]'         => $words( 'confirm-notice' ),
								'[[closing]]'        => $words( 'closing' ),
								'[[owner]]'          => $owned,
							];

							return [
								'to'      => (string) $record['member_email'],
								'subject' => $words( 'confirm-subject', $name ),
								'body'    => strtr( self::render( $appData, Mail::body( $appData, 'crm-documents-order-confirm' ) ), array_map( $escape, $values ) + [ '[[consents]]' => $rows ] ),
								'replyTo' => $owner,
							];
						}
						finally {
							Mail::resume( $appData, $before );
						}
					} );

				$mails = array_values( array_filter( $mails, static fn( mixed $mail ): bool => is_array( $mail ) ) );

				return $mails === [] ? 0 : Mail::deliver( $appData, $mails, 'the mails about the order of document '. Render::name( $document ), true, self::orderKey( (int) $record['id'] ), \Nino\Mail::CLIENT );
			} );
		}

		/**
		 *	The mail to the contact address of the company that an offer was declined (kind CLIENT, key crm-documents/decline-<record>); the customer gets none
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *	@param		array 		$record
		 *	@param		array 		$client
		 *	@param		string		$reason				As Records::reason() has it; '' for none
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address'; 'limit'
		 */
		public static function declined( array &$appData, array $document, array $record, array $client, string $reason ): int|string {

			$name = self::line( (string) $document['number'] !== '' ? (string) $document['number'] : (string) $document['title'] );
			$customer = self::line( (string) $client['number']. ' '. \Nino\Modules\Crm\Clients::title( $client ) );

			return self::toOwner( $appData, 'decline', 'crm-documents-decline-owner', $document, $record, self::declineKey( (int) $record['id'] ), static fn( \Closure $words ): array => [
				'[[offer]]'  => $words( 'offer', $name ),
				'[[client]]' => $words( 'client', $customer ),
			], static fn( \Closure $words ): array => [ '[[reason]]' => $reason === '' ? $words( 'reason-none' ) : $words( 'reason', $reason ) ], static fn( \Closure $words, string $who ): string => $words( 'subject', $name, $customer, $who ) );
		}

		/**
		 *	The mail to the contact address of the company that a customer reports an invoice as paid (kind CLIENT, key crm-documents/payment-<record>); the customer gets none
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *	@param		array 		$record
		 *	@param		array 		$client
		 *
		 *	@return 	int|string								How many mails the outbox took; 'address'; 'limit'
		 */
		public static function paid( array &$appData, array $document, array $record, array $client ): int|string {

			$name = self::line( (string) $document['number'] !== '' ? (string) $document['number'] : (string) $document['title'] );
			$customer = self::line( (string) $client['number']. ' '. \Nino\Modules\Crm\Clients::title( $client ) );
			$sum = Money::format( (int) $document['gross'], Settings::get( $appData, 'currency' ) );

			return self::toOwner( $appData, 'payment', 'crm-documents-payment-owner', $document, $record, self::paymentKey( (int) $record['id'] ), static fn( \Closure $words ): array => [
				'[[invoice]]' => $words( 'invoice', $name ),
				'[[client]]'  => $words( 'client', $customer ),
				'[[sum]]'     => $words( 'sum', $sum ),
			], static fn( \Closure $words ): array => [], static fn( \Closure $words, string $who ): string => $words( 'subject', $name, $sum, $customer, $who ) );
		}

		/**
		 *	The one mail to the contact address of the company that tells what a customer did: the template and the words of a part, the account as the reply-to and in the body
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$part					decline or payment: the words are below mail-<part>/
		 *	@param		string		$template
		 *	@param		array 		$document
		 *	@param		array 		$record
		 *	@param		string		$key
		 *	@param		\Closure	$values				( $words ): token => plain text
		 *	@param		\Closure	$free					( $words ): token => text a customer wrote, escaped, its line breaks kept (the box of the template shows them)
		 *	@param		\Closure	$subject			( $words, $who ): the subject
		 *
		 *	@return 	int|string
		 */
		private static function toOwner( array &$appData, string $part, string $template, array $document, array $record, string $key, \Closure $values, \Closure $free, \Closure $subject ): int|string {

			$owner = self::contact( $appData );
			$about = 'the '. $part. ' of document '. Render::name( $document );

			if( $owner === '' ) {
				trigger_error( 'CrmDocuments: the mail about '. $about. ' was not sent: the company has no contact address', E_USER_WARNING );

				return 'address';
			}

			return Mail::attempt( $appData, $about, 0, static function() use ( &$appData, $part, $template, $document, $record, $key, $values, $free, $subject, $owner, $about ): int|string {

				$before = Mail::speak( $appData, \Nino\Locales::getNativeLocale( $appData ) );

				try {
					$words = static function( string $name, string ...$params ) use ( &$appData, $part ): string { return Mail::text( $appData, self::WORDS. 'mail-'. $part. '/'. $name, ...$params ); };
					$escape = static fn( string $value ): string => \Nino\Components::escape( $value );
					$who = self::line( (string) $record['member_name'] !== '' ? (string) $record['member_name'] : (string) $record['member_email'] );
					$account = self::line( (string) $record['member_name'] !== '' ? $record['member_name']. ' <'. $record['member_email']. '>' : (string) $record['member_email'] );
					$tokens = array_map( $escape, $values( $words ) + [
						'[[heading]]' => $words( 'title' ),
						'[[intro]]'   => $words( 'intro' ),
						'[[account]]' => $words( 'account', $account ),
						'[[link]]'    => \Nino\Html::absoluteUrl( $appData, '/crm#document-'. (int) $document['id'] ),
						'[[cta]]'     => $words( 'button' ),
						'[[notice]]'  => $words( 'notice' ),
					] );

					foreach( $free( $words ) as $token => $text )
						$tokens[$token] = $escape( str_replace( [ "\r\n", "\r" ], "\n", $text ) );

					$body = strtr( self::render( $appData, Mail::body( $appData, $template ) ), $tokens );
					$mail = [ 'to' => $owner, 'subject' => $subject( $words, $who ), 'body' => $body, 'replyTo' => filter_var( $record['member_email'], FILTER_VALIDATE_EMAIL ) === false ? '' : (string) $record['member_email'] ];
				}
				finally {
					Mail::resume( $appData, $before );
				}

				return Mail::deliver( $appData, [ $mail ], 'the mail about '. $about, false, $key, \Nino\Mail::CLIENT );
			} );
		}

		/**
		 *	The contact address of the company, as the owner wrote it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where there is none that is an address
		 */
		private static function contact( array &$appData ): string {

			$owner = trim( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/email' ) );

			return filter_var( $owner, FILTER_VALIDATE_EMAIL ) === false ? '' : $owner;
		}

		/**
		 *	The markup of a template with its fills and shortcodes drawn and the tokens of the mail left as they stand
		 */
		private static function render( array &$appData, string $markup ): string {

			return \Nino\Html::renderHtml( $appData, $markup );
		}

		/**
		 *	A text as one line: every run of control characters and spaces is one blank
		 */
		public static function line( string $text ): string {

			return trim( (string) preg_replace( '/[\s\p{C}\p{Zl}\p{Zp}]+/u', ' ', $text ) );
		}
	}
}

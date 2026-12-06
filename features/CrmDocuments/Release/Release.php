<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Projects;

	/**
	 *	Release		What a document does between the owner and the portal: the release of a finalised document to the accounts of its client (and, with it, the mail that tells them and the opening of the download of the files of its project),
	 *							the taking back of the release, and the reminder to pay that is mailed to the accounts. All of it is the package's part for the portal and is there only where crm-portal is on: without the portal the three answer 'portal' and
	 *							nothing changes (the document stays a draft, a PDF, an export; the owner passes it on as a file).
	 *
	 *							The release is made in this order: the mail is made and queued first - the key of it is kept with the portal before it is queued, crm-documents/release-<id>-<second> - and then one transaction writes the release, the step of an
	 *							offer, an invoice or a credit note that was open to sent (where at least one mail was taken), the sentence of the owner and - through the hook '/crm-documents/released' that the package fires inside the transaction, with
	 *							document, download, by and refusal - the opening of the download of the project. A refusal of the hook, or a document that is a draft by then, ends the transaction with nothing written and takes the mails out of the outbox
	 *							again (CrmPortal\Mail::withdraw()). A release again keeps the time of the first.
	 *
	 *							The reminder notes the invoice first (reminded_at, reminded_mail), in a transaction of its own that is over before the mail goes, and only a note that was made is mailed; a mail that is refused takes its note back - the note of that
	 *							time and of nobody else's. Where no account of the client can be written to the note stands and says that no mail went (reminded_mail false).
	 *
	 *	@package						Dape/Nino
	 */
	class Release {

		/**	The longest sentence of the owner to the customer, in characters	*/
		public const int MAX_NOTE = 500;

		/**	Where the refusal of the hook of the release is put for the caller that asked: the answer 'refused' says there is one	*/
		public const string REFUSAL = './crm-documents/release/refusal';

		private const string TIME = 'Y-m-d\TH:i:s\Z';

		/**
		 *	Whether the portal is on: what every step of this class asks first
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function portal( array &$appData ): bool {

			return Crm::featureOn( $appData, 'crm-portal' ) === true;
		}

		/**
		 *	The sentence of the owner to the customer: line breaks kept as \n, at most MAX_NOTE characters, no control character but the line break and the tab, no character that turns the direction of the text
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string|null								The text to keep, '' for none; null for a text that is none
		 */
		public static function cleanNote( string $text ): ?string {

			$text = trim( str_replace( [ "\r\n", "\r" ], "\n", $text ) );

			if( mb_check_encoding( $text, 'UTF-8' ) === false || mb_strlen( $text, 'UTF-8' ) > self::MAX_NOTE || preg_match( '/[^\P{Cc}\n\t]|[\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', $text ) !== 0 )
				return null;

			return $text;
		}

		/**
		 *	Release a finalised document to the portal; with $mail the active accounts of its client are mailed, and an offer, an invoice or a credit note that is still open is sent by it, where at least one mail was taken
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *	@param		bool			$mail
		 *	@param		bool			$download			Switch the download of the files of the project of an invoice on, in the transaction of the release
		 *	@param		string		$by						The account of the workbench that asks, kept with the switch
		 *	@param		string		$note					A sentence of the owner, which the mail carries; it needs the mail
		 *
		 *	@return 	array|string							document (as Documents::get() has it), mailed (how many mails the outbox took) and download; or why not: portal, note (the sentence is none), note_mail (a sentence and no mail), unknown, state (a draft, or a document with no PDF),
		 *																		download (the document is no invoice of a project that exists, or the files are not there to open), refused (the hook said no: REFUSAL holds why), address, limit (see Mail::deliver())
		 */
		public static function release( array &$appData, int $id, bool $mail, bool $download = false, string $by = '', string $note = '' ): array|string {

			if( self::portal( $appData ) === false )
				return 'portal';

			Projects::forget( $appData );
			unset( $appData[self::REFUSAL] );

			$note = self::cleanNote( $note );

			if( $note === null )
				return 'note';

			if( $note !== '' && $mail === false )
				return 'note_mail';

			$document = Documents::get( $appData, $id );

			if( $document === null )
				return 'unknown';

			if( $document['state'] === 'draft' || $document['pdf_path'] === '' )
				return 'state';

			if( $download === true && ( $document['category'] !== 'invoice' || $document['project'] === '' || Projects::get( $appData, $document['project'] ) === null || Crm::featureOn( $appData, 'crm-files' ) === false ) )
				return 'download';

			// One instant for the time of the release and the second of the key of its mail
			$instant = time();
			$now = gmdate( self::TIME, $instant );
			$stamp = gmdate( 'YmdHis', $instant );
			$mailed = 0;

			if( $mail === true ) {

				$sent = Notify::release( $appData, $document, $download, $note, $stamp );

				if( is_string( $sent ) === true )
					return $sent;

				$mailed = $sent;
			}

			$sends = $mailed > 0 && in_array( $document['category'], Documents::PLAIN, true ) === false;
			$refusal = null;

			try {
				Db::transaction( $appData, static function( \PDO $pdo ) use ( &$appData, $id, $now, $sends, $mailed, $note, $download, $by, $document, &$refusal ): string {

					$statement = $pdo->prepare( 'SELECT state FROM documents WHERE id = :id' );
					$statement->execute( [ 'id' => $id ] );
					$state = $statement->fetchColumn();

					if( $state === false || $state === 'draft' )
						throw new \RuntimeException( $state === false ? 'unknown' : 'state' );

					$pdo->prepare( 'UPDATE documents SET released_at = CASE WHEN released = 1 THEN released_at ELSE :now END, released = 1, updated = :now WHERE id = :id' )->execute( [ 'now' => $now, 'id' => $id ] );

					// The mail is the sending: an offer or an invoice that was open is sent now
					if( $sends === true && $state === 'open' )
						$pdo->prepare( 'UPDATE documents SET state = \'sent\', sent_at = :now WHERE id = :id AND state = \'open\'' )->execute( [ 'now' => $now, 'id' => $id ] );

					// What the owner told the customer stays with the document
					if( $mailed > 0 && $note !== '' )
						$pdo->prepare( 'UPDATE documents SET release_note = :note, release_note_at = :now WHERE id = :id' )->execute( [ 'note' => $note, 'now' => $now, 'id' => $id ] );

					// The files of the project are opened with the invoice, in this transaction: whoever listens may refuse, and the release does not happen
					$told = [ 'document' => $document, 'download' => $download, 'by' => $by, 'refusal' => null ];
					\Nino\Callbacks::doCallbacks( $appData, '/crm-documents/released', $told );

					if( is_array( $told['refusal'] ?? null ) === true ) {
						$refusal = $told['refusal'];

						throw new \RuntimeException( 'refused' );
					}

					return 'released';
				} );
			}
			catch( \RuntimeException $e ) {
				self::unsend( $appData, $document, $stamp );

				if( $refusal !== null )
					$appData[self::REFUSAL] = $refusal;

				return in_array( $e->getMessage(), [ 'unknown', 'state', 'refused' ], true ) === true ? $e->getMessage() : 'state';
			}
			catch( \Throwable $e ) {
				self::unsend( $appData, $document, $stamp );

				throw $e;
			}

			$released = (array) Documents::get( $appData, $id );
			Documents::logged( $appData, 'document-released', $released, [ 'mailed' => $mailed, 'download' => $download ], $now );

			return [ 'document' => $released, 'mailed' => $mailed, 'download' => $download ];
		}

		/**
		 *	Take a document back from the portal. The file stays, as the books want it; the customer's records and the sentence of the owner stay with the document
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|string							The document as Documents::get() has it; or portal, unknown, state (a draft)
		 */
		public static function unrelease( array &$appData, int $id ): array|string {

			if( self::portal( $appData ) === false )
				return 'portal';

			Projects::forget( $appData );

			if( Db::exec( $appData, 'UPDATE documents SET released = 0, released_at = NULL, updated = :now WHERE id = :id AND state != \'draft\' AND released = 1', [ 'now' => gmdate( self::TIME ), 'id' => $id ] ) === 0 ) {

				$row = Db::row( $appData, 'SELECT state, released FROM documents WHERE id = :id', [ 'id' => $id ] );

				if( $row === null )
					return 'unknown';

				return $row['state'] === 'draft' ? 'state' : (array) Documents::get( $appData, $id );
			}

			$document = (array) Documents::get( $appData, $id );
			Documents::logged( $appData, 'document-unreleased', $document );

			return $document;
		}

		/**
		 *	The reminder to pay with a mail: an invoice that is open or sent and released
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it, read before
		 *
		 *	@return 	array|string							document and mailed (how many mails the outbox took); or address, limit
		 */
		public static function remind( array &$appData, array $document ): array|string {

			$now = gmdate( self::TIME );
			$changed = Db::exec( $appData, 'UPDATE documents SET reminded_at = :now, reminded_mail = 1 WHERE id = :id AND category = \'invoice\' AND state IN ( \'open\', \'sent\' ) AND released = 1', [ 'now' => $now, 'id' => $document['id'] ] );

			if( $changed === 0 )
				return 'state';

			try {
				$sent = Notify::remind( $appData, $document, $now );
			}
			catch( \Throwable $e ) {
				self::putBack( $appData, $document, $now );

				throw $e;
			}

			// A mail that was refused leaves no note: the one of this call goes, and a note another call made after it stays
			if( is_string( $sent ) === true ) {
				self::putBack( $appData, $document, $now );

				return $sent;
			}

			if( $sent === 0 )
				Db::exec( $appData, 'UPDATE documents SET reminded_mail = 0 WHERE id = :id AND reminded_at = :now', [ 'id' => $document['id'], 'now' => $now ] );

			Documents::logged( $appData, 'document-reminded', $document, [ 'mail' => $sent > 0 ], $now );

			return [ 'document' => (array) Documents::get( $appData, (int) $document['id'] ), 'mailed' => $sent ];
		}

		/**
		 *	Take the note of a reminder back to what it was before it was made
		 */
		private static function putBack( array &$appData, array $document, string $now ): void {

			Db::exec( $appData, 'UPDATE documents SET reminded_at = :before, reminded_mail = :mail WHERE id = :id AND reminded_at = :now', [ 'before' => $document['reminded_at'] === '' ? null : $document['reminded_at'], 'mail' => $document['reminded_mail'] === true ? 1 : 0, 'now' => $now, 'id' => $document['id'] ] );
		}

		/**
		 *	Take the mails of a release that did not happen out of the outbox again
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *	@param		string		$stamp
		 *
		 *	@return 	void
		 */
		private static function unsend( array &$appData, array $document, string $stamp ): void {

			$key = Notify::releaseKey( (int) $document['id'], $stamp );
			$keys = [ $key ];

			for( $form = 0; $form < 20; $form++ )
				$keys[] = $key. '-'. $form;

			\Nino\Modules\CrmPortal\Mail::withdraw( $appData, $keys );
		}
	}
}

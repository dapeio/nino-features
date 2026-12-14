<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\Crm\Values;

	/**
	 *	Api		The actions of the documents behind the endpoint of the CRM (POST /crm/api, action crm-documents/<name>): the documents (the list with its filters, the draft with its lines, finalising, the steps of a finalised document, the
	 *						offer that becomes an invoice and the invoice that is taken back by a credit note; the contract, the privacy document and the information document without lines), what the screens draw them with (the templates of Pdf, the
	 *						items of the catalogue, the figures) and the note of a payment reminder. It validates what it is posted and answers the failures a person can cause with codes, whose sentences are the surface's (error.<code>); the rules of
	 *						the data are the classes of the package's, the storage the core's. A database failure is answered 500 with the code crm_database.
	 *
	 *						A finalised document is the books: the only actions that write one are the step of its state (sent, paid, accepted, declined), the change of its project, the correction of its division (which writes that column and the credit notes' of the invoice and nothing else), its internal notes and the note of a reminder - what a
	 *						finalised document says (its number, its date, its lines, its amounts, its client, its PDF and its hash) no action changes, and no action deletes it. save answers 409 crm_documents_fixed for anything but the notes.
	 *						Every action asks the permission of the CRM itself, on top of what the endpoint asks.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		// What the model refuses with, as the status and the code a person is answered. A kind that stands for a field names it
		private const array REFUSALS = [
			'unknown'  => [ 404, 'crm_documents_unknown', 'id' ],
			'fixed'    => [ 409, 'crm_documents_fixed', '' ],
			'state'    => [ 409, 'crm_documents_state', '' ],
			'category' => [ 400, 'crm_documents_category', 'category' ],
			'client'   => [ 400, 'crm_documents_client', 'client_id' ],
			'client_gone' => [ 409, 'crm_documents_client_gone', 'client_id' ],
			'inactive' => [ 409, 'crm_documents_inactive', 'client_id' ],
			'unready'  => [ 409, 'crm_documents_unready', 'client_id' ],
			'period'   => [ 400, 'crm_documents_period', 'period_from' ],
			'reverse'  => [ 409, 'crm_documents_reverse', 'reverse_charge' ],
			'lines'    => [ 400, 'crm_documents_lines', 'lines' ],
			'total'    => [ 400, 'crm_documents_total', 'lines' ],
			'pdf'      => [ 409, 'crm_documents_pdf', '' ],
			'template' => [ 409, 'crm_documents_template', 'template_key' ],
			'no_lines' => [ 400, 'crm_documents_no_lines', 'lines' ],
			'changed'  => [ 409, 'crm_documents_draft_changed', 'id' ],
			'notes_changed' => [ 409, 'crm_documents_notes_changed', 'notes' ],
			'gross'    => [ 409, 'crm_documents_gross', 'lines' ],
			'credit_parent' => [ 409, 'crm_documents_credit_parent', '' ],
			'credit_lines'  => [ 400, 'crm_documents_credit_lines', 'lines' ],
			'credit_over'   => [ 409, 'crm_documents_credit_over', 'lines' ],
			'daterange' => [ 400, 'crm_documents_date_range', 'date' ],
			'number'   => [ 409, 'crm_documents_number', '' ],
			'render'   => [ 500, 'crm_documents_render', '' ],
			'words'    => [ 409, 'crm_documents_words', '' ],
			'markup'   => [ 409, 'crm_documents_markup', '' ],
			'write'    => [ 500, 'crm_documents_write', '' ],
			'nothing'  => [ 409, 'crm_documents_restore_nothing', '' ],
			'differs'  => [ 409, 'crm_documents_restore_differs', '' ],
			'foreign'  => [ 409, 'crm_documents_restore_foreign', '' ],
			'offer'    => [ 400, 'crm_documents_offer', 'parent_id' ],
			'portal'   => [ 409, 'crm_documents_portal_off', '' ],
			'released' => [ 409, 'crm_documents_not_released', '' ],
			'address'  => [ 409, 'crm_documents_address', '' ],
			'limit'    => [ 429, 'crm_documents_limit', '' ],
			'download' => [ 409, 'crm_documents_download', 'download' ],
			'note'     => [ 400, 'crm_documents_note', 'note' ],
			'note_mail' => [ 409, 'crm_documents_note_mail', 'note' ],
			'project'  => [ 400, 'crm_documents_project', 'project' ],
			'draft_division'  => [ 409, 'crm_documents_division_draft', 'division' ],
			'credit_division' => [ 409, 'crm_documents_division_credit', 'division' ],
			'project_client' => [ 409, 'crm_documents_project_foreign', 'project' ],
			'pending'  => [ 409, 'crm_documents_pending', '' ],
			'days'     => [ 400, 'crm_documents_days', 'days' ],
			'field'    => [ 409, 'crm_documents_field', 'template_key' ],
			'account'  => [ 400, 'crm_documents_account', 'account' ],
			'sign'     => [ 409, 'crm_documents_sign', '' ],
			'mail'     => [ 409, 'crm_documents_sign_mail', '' ],
			'link_perm' => [ 403, 'crm_documents_link_perm', '' ],
		];

		// The fields of a draft a post may carry
		private const array FIELDS = [ 'date', 'due_date', 'valid_until', 'period_from', 'period_to', 'template_key', 'inputs', 'reverse_charge', 'lines', 'title', 'project', 'buyer_reference', 'division' ];

		/**
		 *	Enter the actions of the package
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether the endpoint took them
		 */
		public static function register( array &$appData ): bool {

			return Endpoint::add( $appData, [
				'crm-documents/list'       => [ self::class, 'apiList' ],
				'crm-documents/get'        => [ self::class, 'apiGet' ],
				'crm-documents/save'       => [ self::class, 'apiSave' ],
				'crm-documents/remove'     => [ self::class, 'apiRemove' ],
				'crm-documents/project'    => [ self::class, 'apiProject' ],
				'crm-documents/division'   => [ self::class, 'apiDivision' ],
				'crm-documents/finalise'   => [ self::class, 'apiFinalise' ],
				'crm-documents/state'      => [ self::class, 'apiState' ],
				'crm-documents/from-offer' => [ self::class, 'apiFromOffer' ],
				'crm-documents/credit'     => [ self::class, 'apiCredit' ],
				'crm-documents/copy'       => [ self::class, 'apiCopy' ],
				'crm-documents/figures'    => [ self::class, 'apiFigures' ],
				'crm-documents/templates'  => [ self::class, 'apiTemplates' ],
				'crm-documents/items'      => [ self::class, 'apiItems' ],
				'crm-documents/remind'     => [ self::class, 'apiRemind' ],
				'crm-documents/release'    => [ self::class, 'apiRelease' ],
				'crm-documents/unrelease'  => [ self::class, 'apiUnrelease' ],
				'crm-documents/restore-file' => [ self::class, 'apiRestoreFile' ],
			], [ 'package' => 'crm-documents', 'reads' => [ 'crm-documents/list', 'crm-documents/get', 'crm-documents/figures', 'crm-documents/templates', 'crm-documents/items' ] ] );
		}

		/**
		 *	The documents by the filters (category, state, year, client, project and division: without the word division all documents, '' those without a division, a key those that hold exactly that key - one that no division has any more too -; a division that
		 *	is no text or no key is the 400 crm_documents_format at division), the clients and years to filter by, the settings the screen draws with, the active items of the catalogue a line is filled from - those that fit a division that is named, Items::fits() - and what the export of the list can do (export: whether the ZIP
		 *	can be made, for how many documents, and how many documents of the year of the filter have a PDF file)
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			$data = Values::posted();
			$filter = [];

			foreach( [ 'category', 'state' ] as $field )
				$filter[$field] = Values::string( $data, $field );

			foreach( [ 'year' => 'year', 'client' => 'client_id' ] as $posted => $key ) {

				$value = Values::string( $data, $posted );

				if( $value !== '' && preg_match( '/^[0-9]{1,10}$/D', $value ) !== 1 ) {
					\Nino\Http::fail( $request, 400, 'the filter is not valid', 'crm_documents_format', [], $posted );
					return;
				}

				if( $value !== '' )
					$filter[$key] = (int) $value;
			}

			$project = Values::string( $data, 'project' );

			if( $project !== '' && preg_match( Projects::ID, $project ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the filter is not valid', 'crm_documents_format', [], 'project' );
				return;
			}

			if( $project !== '' )
				$filter['project'] = $project;

			// The division is none without a word of it ('' is the documents that have none, a key those that hold it, also a key that no division has any more) and a text of the form of a key; anything else is no filter and no leave to show all
			if( array_key_exists( 'division', $data ) === true ) {

				if( is_string( $data['division'] ) === false || ( $data['division'] !== '' && preg_match( Projects::PHASE_KEY, $data['division'] ) !== 1 ) ) {
					\Nino\Http::fail( $request, 400, 'the filter is not valid', 'crm_documents_format', [], 'division' );
					return;
				}

				$filter['division'] = $data['division'];
			}

			Endpoint::run( $request, static function() use ( &$appData, &$request, $filter ): void {

				\Nino\Http::ok( $request, [
					'documents' => Signing::live( $appData, Documents::list( $appData, $filter ) ),
					'years'     => Documents::years( $appData ),
					'clients'   => self::_clients( $appData ),
					'settings'  => self::_settings( $appData ),
					'items'     => self::_catalogue( $appData, (string) ( $filter['division'] ?? '' ) ),
					'offers'    => self::_offers( $appData ),
					'export'    => [ 'zip' => Export::zipAvailable(), 'limit' => Export::MAX_FILES, 'files' => isset( $filter['year'] ) === true ? Figures::exportable( $appData, $filter['year'] ) : 0 ],
				] );
			} );
		}

		/**
		 *	The figures of the block of the figures on the first screen: the last twelve months, the five clients that were billed most this year and the offers of the year (see Figures::figures()), with the settings the amounts are written by.
		 *	The division narrows them as it narrows the list: without the word division all documents, '' those without a division, a key those that hold exactly that key - one that no division has any more too -; a division that is no text or no key is the 400
		 *	crm_documents_format at division
		 */
		public static function apiFigures( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			$data = Values::posted();
			$division = null;

			// The same form as the filter of the list: no word of it is all, and a value that is no key is no leave to show all
			if( array_key_exists( 'division', $data ) === true ) {

				if( is_string( $data['division'] ) === false || ( $data['division'] !== '' && preg_match( Projects::PHASE_KEY, $data['division'] ) !== 1 ) ) {
					\Nino\Http::fail( $request, 400, 'the filter is not valid', 'crm_documents_format', [], 'division' );
					return;
				}

				$division = $data['division'];
			}

			Endpoint::run( $request, static function() use ( &$appData, &$request, $division ): void {
				\Nino\Http::ok( $request, Figures::figures( $appData, null, $division ) + [ 'settings' => self::_settings( $appData ) ] );
			} );
		}

		/**
		 *	A draft from a document of any state
		 */
		public static function apiCopy( array &$appData, array &$request ): void {
			self::_derived( $appData, $request, 'Copied document %s to a draft', [ Finalise::class, 'copy' ] );
		}

		/**
		 *	Note that the accounts of the client of an invoice that is open or sent were reminded to pay it - overdue or not -: the answer is the document and how many mails were taken. Without notify false the reminder is
		 *	mailed to the accounts of the client, which only the portal does: without it that is the 409 crm_documents_portal_off, and a reminder noted with notify false is all there is
		 */
		public static function apiRemind( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				$notify = ( $data['notify'] ?? true ) !== false;
				$reminded = Documents::remind( $appData, $document['id'], $notify );

				if( is_string( $reminded ) === true ) {
					self::_refused( $appData, $request, $reminded );
					return;
				}

				Endpoint::made( $appData, 'Noted a payment reminder for document '. Render::name( $document ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $reminded['document'] ), 'mailed' => $reminded['mailed'], 'notify' => $notify ] );
			} );
		}

		/**
		 *	Release a finalised document to the portal: its client sees it in the portal; with mail true the accounts of the client are mailed as well (and an offer, an invoice or a credit note that was still open is sent by it, where a mail was taken). With
		 *	download true the release of an invoice of a project also opens the download of the files of the project, in the same step. note is a sentence of the owner to the customer (at most Release::MAX_NOTE characters) that the mail carries and the document keeps;
		 *	it needs the mail. Without the portal the answer is the 409 crm_documents_portal_off and nothing changes. Answers the document, how many mails the outbox took and whether the download was opened
		 */
		public static function apiRelease( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				if( array_key_exists( 'note', $data ) === true && is_string( $data['note'] ) === false ) {
					self::_refused( $appData, $request, 'note' );
					return;
				}

				$mail = ( $data['mail'] ?? false ) === true;
				$released = Release::release( $appData, $document['id'], $mail, ( $data['download'] ?? false ) === true, \Nino\Modules\Crm\Logbook::who( $appData ), (string) ( $data['note'] ?? '' ) );

				if( is_string( $released ) === true ) {

					// The hook of the release refused: its own answer, as the package that listens words it
					if( $released === 'refused' && is_array( $appData[Release::REFUSAL] ?? null ) === true ) {
						$refusal = $appData[Release::REFUSAL];
						\Nino\Http::fail( $request, (int) $refusal['status'], (string) $refusal['message'], (string) $refusal['code'], (array) $refusal['params'], (string) $refusal['field'] );
						return;
					}

					self::_refused( $appData, $request, $released === 'refused' ? 'download' : $released );
					return;
				}

				Endpoint::made( $appData, 'Released document '. Render::name( $document ). ( $released['download'] === true ? ', with the download of project '. $document['project'] : '' ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $released['document'] ), 'mailed' => $released['mailed'], 'mail' => $mail, 'download' => $released['download'] ] );
			} );
		}

		/**
		 *	Take a document back from the portal: the file stays, as the books want it. Without the portal the 409 crm_documents_portal_off
		 */
		public static function apiUnrelease( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$document = self::_document( $appData, $request, Values::posted() );

				if( $document === null )
					return;

				$taken = Release::unrelease( $appData, $document['id'] );

				if( is_string( $taken ) === true ) {
					self::_refused( $appData, $request, $taken );
					return;
				}

				Endpoint::made( $appData, 'Took back document '. Render::name( $document ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $taken ) ] );
			} );
		}

		/**
		 *	Make the file of a finalised document again where it is gone (the status says 'missing' for it): the PDF and the electronic invoice, each of its own, are rendered from the document - which does not change - and are
		 *	written only where their hash is the one that was stored. Answers the document, the files that were made and those that were not, because the hash was another (the template or the fonts were changed): the 409
		 *	crm_documents_restore_differs where none was made for that reason, crm_documents_restore_nothing where no file is missing, and crm_documents_restore_foreign where another file, a link or a folder lies at the name of a missing file: that is never written over
		 */
		public static function apiRestoreFile( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$document = self::_document( $appData, $request, Values::posted() );

				if( $document === null )
					return;

				$made = Finalise::restoreFiles( $appData, $document['id'] );

				if( is_string( $made ) === true ) {
					self::_refused( $appData, $request, $made, $document['template_key'] );
					return;
				}

				if( $made['restored'] === [] && $made['differs'] !== [] ) {
					self::_refused( $appData, $request, 'differs' );
					return;
				}

				Endpoint::made( $appData, 'Made the file of document '. Render::name( $document ). ' again' );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, (array) Documents::get( $appData, $document['id'] ) ), 'restored' => array_map( 'basename', $made['restored'] ), 'differs' => array_map( 'basename', $made['differs'] ) ] );
			} );
		}

		/**
		 *	Ask an account of the client of a contract or a privacy document for a signature through Sign: account is the id of the account, days how long the link is good for (1 to 90; none is the setting of Sign), notify (true unless it says false): with false the
		 *	request is made, nobody is mailed and the answer carries the link, once - which only an account that may manage Sign is given. Without the portal there is no such action; with Sign not on it is the 409 sign_off
		 */
		public static function apiSign( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			$data = Values::posted();
			$account = Values::string( $data, 'account' );
			$days = Values::string( $data, 'days' );

			if( preg_match( Signing::ID, $account ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the account is none', 'crm_documents_account', [], 'account' );
				return;
			}

			if( $days !== '' && preg_match( '/^[0-9]{1,3}$/D', $days ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the days are none', 'crm_documents_days', [], 'days' );
				return;
			}

			Endpoint::run( $request, static function() use ( &$appData, &$request, $data, $account, $days ): void {

				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				$notify = ( $data['notify'] ?? true ) !== false;

				if( $notify === false && \Nino\Auth::checkPermission( $appData, Signing::PERM ) !== true ) {
					self::_refused( $appData, $request, 'link_perm' );
					return;
				}

				$asked = Signing::request( $appData, $document['id'], $account, $days === '' ? null : (int) $days, $notify );

				if( is_string( $asked ) === true ) {
					self::_refused( $appData, $request, $asked );
					return;
				}

				// The link is the answer's and nothing else's: no line of the log holds it
				Endpoint::made( $appData, 'Asked for a signature of document '. Render::name( $document ). ( $notify === true ? '' : ', without mail' ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $asked['document'] ), 'mailed' => $asked['mailed'] ] + ( $notify === false ? [ 'link' => (string) $asked['link'] ] : [] ) );
			} );
		}

		/**
		 *	Send the link of a signature request once more - or, with notify false, make the new link and send nothing: the answer carries it, once, to an account that may manage Sign
		 */
		public static function apiSignRemind( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				$notify = ( $data['notify'] ?? true ) !== false;

				if( $notify === false && \Nino\Auth::checkPermission( $appData, Signing::PERM ) !== true ) {
					self::_refused( $appData, $request, 'link_perm' );
					return;
				}

				$reminded = Signing::remind( $appData, $document['id'], $notify );

				if( is_string( $reminded ) === true ) {
					self::_refused( $appData, $request, $reminded );
					return;
				}

				// The link is taken off the document before it is shown: it is the answer's, once
				$link = (string) ( $reminded['link'] ?? '' );
				unset( $reminded['link'] );

				Endpoint::made( $appData, 'Sent the signature link of document '. Render::name( $document ). ( $notify === true ? '' : ', without mail' ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $reminded ) ] + ( $notify === false ? [ 'link' => $link ] : [] ) );
			} );
		}

		/**
		 *	Take a signature request back: the link is dead and the document can ask anew
		 */
		public static function apiSignCancel( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$document = self::_document( $appData, $request, Values::posted() );

				if( $document === null )
					return;

				$taken = Signing::cancel( $appData, $document['id'] );

				if( is_string( $taken ) === true ) {
					self::_refused( $appData, $request, $taken );
					return;
				}

				Endpoint::made( $appData, 'Took back the signature request of document '. Render::name( $document ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $taken ) ] );
			} );
		}

		/**
		 *	One document with what its editor needs: the templates of its tag with their inputs
		 */
		public static function apiGet( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$document = self::_document( $appData, $request, Values::posted() );

				if( $document !== null )
					\Nino\Http::ok( $request, self::_view( $appData, $document ) );
			} );
		}

		/**
		 *	Add a draft (no id: category and client_id) or change one (id and version). A division ('' for none, a key of a division of the CRM or the key the draft holds) may be named: a draft that is not told one takes the division of its project (none where it holds none), else - without a project - the default of its client; a division
		 *	that is none of those is the 400 crm_documents_format at division. A finalised document takes its notes and nothing else. The version is the number of writes of the draft that the request read (every answer
		 *	that holds a document has it): where the draft has been written since - in another window - the answer is the 409 crm_documents_draft_changed and nothing is written; where a request of a draft has none it is the 400.
		 *	The notes of a finalised document are written from the version that was read in the same way: the 409 is crm_documents_notes_changed, and a request without a version is the 400. A 409 for a version that is old holds what is stored
		 *	(document, and credit_before as in the answer of a write), so that the window that was refused can tell its own write that was stored but never answered from the write of another window.
		 *	The same holds for the deletion of a draft and for its finalising (see _version() for the orders). The answer holds the document and, for a credit note that is a draft, what its invoice has given back (credit_before).
		 *	A new draft may come with a mark (32 hexadecimal characters, which the page makes once for the draft it opens): the draft is made once for the mark - a save whose answer was lost, sent a second time, is answered with the draft that
		 *	was made, as it is stored (replayed: true), and nothing is written; see Documents::add() for the orders. The mark counts for the account, the kind of document and the client (the offer of a contract) it was posted with: the same mark of
		 *	another account, kind or client makes a draft of its own. A mark that has another form is the 400 crm_documents_format at mark; a save of a draft that is made already ignores a mark that has the form
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			$data = Values::posted();
			$input = [];

			foreach( array_merge( self::FIELDS, [ 'notes' ] ) as $field )
				if( array_key_exists( $field, $data ) === true )
					$input[$field] = $data[$field];

			$client = Values::string( $data, 'client_id' );

			if( preg_match( '/^[1-9][0-9]{0,9}$/D', $client ) === 1 )
				$input['client_id'] = (int) $client;

			$offer = Values::string( $data, 'parent_id' );

			if( preg_match( '/^[1-9][0-9]{0,9}$/D', $offer ) === 1 )
				$input['parent_id'] = (int) $offer;

			if( array_key_exists( 'mark', $data ) === true && preg_match( '/^[0-9a-f]{32}$/D', Values::string( $data, 'mark' ) ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the mark of the draft has no form', 'crm_documents_format', [], 'mark' );
				return;
			}

			$key = self::_key( $appData, Values::string( $data, 'category' ), $input, Values::string( $data, 'mark' ) );

			Endpoint::run( $request, static function() use ( &$appData, &$request, $data, $input, $key ): void {

				$existing = null;
				$replayed = false;

				if( Values::string( $data, 'id' ) === '' ) {
					$saved = Documents::add( $appData, Values::string( $data, 'category' ), $input['client_id'] ?? 0, array_diff_key( $input, [ 'client_id' => 0 ] ), $key, $replayed );
				}
				else {
					$existing = self::_document( $appData, $request, $data );

					if( $existing === null )
						return;

					// A draft is changed from the version that was read: a request that does not say which is no request (400), one that read an older version is the 409 and writes nothing
					$version = $existing['state'] === 'draft' ? self::_version( $request, $data ) : null;

					if( $existing['state'] === 'draft' && $version === null )
						return;

					// The notes are what a finalised document still takes, from the version that was read as a draft is; anything else of it is fixed
					if( $existing['state'] !== 'draft' ) {

						$noted = array_diff_key( $input, [ 'notes' => 0 ] ) === [] && array_key_exists( 'notes', $input ) === true && is_string( $input['notes'] ) === true;
						$version = $noted === true ? self::_version( $request, $data ) : null;

						if( $noted === true && $version === null )
							return;

						$saved = $noted === true ? Documents::setNotes( $appData, $existing['id'], $input['notes'], $version ) : 'fixed';
					}
					else
						$saved = Documents::change( $appData, $existing['id'], $input, $version );
				}

				if( is_string( $saved ) === true ) {
					self::_refused( $appData, $request, $saved );

					// A window that was refused for a write of another window is told what is stored, so that the person decides with it in front of them
					if( $existing !== null && in_array( $saved, [ 'changed', 'notes_changed' ], true ) === true && ( $stored = Documents::get( $appData, $existing['id'] ) ) !== null ) {
						$request['/nino/http/response']['body']['document'] = self::_shown( $appData, $stored );
						$request['/nino/http/response']['body']['credit_before'] = self::_creditBefore( $appData, $stored );
					}

					return;
				}

				if( $replayed === false )
					Endpoint::made( $appData, ( Values::string( $data, 'id' ) !== '' ? 'Changed document ' : 'Added draft ' ). ( $saved['number'] !== '' ? $saved['number'] : (string) $saved['id'] ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $saved ), 'credit_before' => self::_creditBefore( $appData, $saved ) ] + ( $replayed === true ? [ 'replayed' => true ] : [] ) );
			} );
		}

		/**
		 *	Delete a draft
		 */
		public static function apiRemove( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$document = self::_document( $appData, $request, Values::posted() );

				if( $document === null )
					return;

				$version = $document['state'] === 'draft' ? self::_version( $request, Values::posted() ) : null;

				if( $document['state'] === 'draft' && $version === null )
					return;

				$removed = Documents::remove( $appData, $document['id'], $version );

				if( is_string( $removed ) === true ) {
					self::_refused( $appData, $request, $removed );
					return;
				}

				Endpoint::made( $appData, 'Deleted draft '. $document['id'] );

				\Nino\Http::ok( $request, [ 'removed' => true ] );
			} );
		}

		/**
		 *	Set the project of a document of any state, a finalised one included: id and project (the id of a project of the document's client, '' for none). The relation is no part of the finalised content, the PDF and its hash stay.
		 *	Answers the document as save does
		 */
		public static function apiProject( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				$project = is_string( $data['project'] ?? null ) === true ? $data['project'] : null;

				if( $project === null ) {
					\Nino\Http::fail( $request, 400, 'the value has a wrong format', 'crm_documents_format', [], 'project' );
					return;
				}

				$moved = Documents::setProject( $appData, $document['id'], $project );

				if( is_string( $moved ) === true ) {
					self::_refused( $appData, $request, $moved );
					return;
				}

				Endpoint::made( $appData, 'Changed the project of document '. Render::name( $moved ). ' to '. ( $moved['project'] === '' ? 'none' : 'project '. $moved['project'] ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $moved ) ] );
			} );
		}

		/**
		 *	Correct the division of a finalised document that is no credit note: id and division ('' for none, the key of a division of the CRM or the key the document holds). Writes the division and nothing else - the PDF, the electronic invoice, their hashes, the version and the
		 *	time of the last change stay - moves the credit notes of the invoice with it and writes one line into the logbook. A draft is 409 crm_documents_division_draft (it takes save), a credit note 409 crm_documents_division_credit, a division that is none is 400
		 *	crm_documents_format at division. Answers the document as save does
		 */
		public static function apiDivision( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				$division = is_string( $data['division'] ?? null ) === true ? $data['division'] : null;

				if( $division === null ) {
					\Nino\Http::fail( $request, 400, 'the value has a wrong format', 'crm_documents_format', [], 'division' );
					return;
				}

				$moved = Documents::setDivision( $appData, $document['id'], $division );

				if( is_string( $moved ) === true ) {
					self::_refused( $appData, $request, $moved );
					return;
				}

				Endpoint::made( $appData, 'Changed the division of document '. Render::name( $moved ). ' to '. ( $moved['division'] === '' ? 'none' : 'division '. $moved['division'] ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $moved ) ] );
			} );
		}

		/**
		 *	Finalise a draft; answers the view of the finalised document, as get does. A document dated in a year that is over is finalised only with closed_year, the year of its date: without it the answer is 409 crm_documents_year_closed, which names the year
		 */
		public static function apiFinalise( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				// The year of a date that lies in a year that is over, said by the person who was asked: nothing else is a yes
				$closed = Values::string( $data, 'closed_year' );

				if( $closed !== '' && preg_match( '/^[0-9]{4}$/D', $closed ) !== 1 ) {
					\Nino\Http::fail( $request, 400, 'the value has a wrong format', 'crm_documents_format', [], 'closed_year' );
					return;
				}

				$version = $document['state'] === 'draft' ? self::_version( $request, $data ) : null;

				if( $document['state'] === 'draft' && $version === null )
					return;

				$final = Finalise::finalise( $appData, $document['id'], $closed === '' ? null : (int) $closed, $version );

				if( is_string( $final ) === true ) {
					self::_refused( $appData, $request, $final, $document['template_key'] );
					return;
				}

				Endpoint::made( $appData, 'Finalised document '. Render::name( $final ) );

				\Nino\Http::ok( $request, self::_view( $appData, $final ) );
			} );
		}

		/**
		 *	Move a finalised document a step: state is sent, paid, accepted or declined; date is the day of it
		 */
		public static function apiState( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$document = self::_document( $appData, $request, $data );

				if( $document === null )
					return;

				$date = Values::string( $data, 'date' );
				$moved = Documents::setState( $appData, $document['id'], Values::string( $data, 'state' ), $date === '' ? null : $date );

				if( is_string( $moved ) === true ) {
					self::_refused( $appData, $request, $moved );
					return;
				}

				Endpoint::made( $appData, 'Moved document '. Render::name( $moved ). ' to '. $moved['state'] );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $moved ) ] );
			} );
		}

		/**
		 *	An invoice draft from an offer
		 */
		public static function apiFromOffer( array &$appData, array &$request ): void {
			self::_derived( $appData, $request, 'Made an invoice draft from offer %s', [ Finalise::class, 'fromOffer' ] );
		}

		/**
		 *	A credit note draft from an invoice
		 */
		public static function apiCredit( array &$appData, array &$request ): void {
			self::_derived( $appData, $request, 'Made a credit note draft from invoice %s', [ Finalise::class, 'creditOf' ] );
		}

		/**
		 *	The templates of Pdf for a category, each with its inputs, the offers a contract can hang on and the active items of the catalogue; with a division (a key, or '' for none) the items that fit it, Items::fits(), else all
		 */
		public static function apiTemplates( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			$data = Values::posted();
			$category = Values::string( $data, 'category' );

			if( in_array( $category, Documents::CATEGORIES, true ) === false ) {
				\Nino\Http::fail( $request, 400, 'the category is none', 'crm_documents_category', [], 'category' );
				return;
			}

			// The same form as the filter of the list: a value that is no key is no leave to show all the items
			if( array_key_exists( 'division', $data ) === true && ( is_string( $data['division'] ) === false || ( $data['division'] !== '' && preg_match( Projects::PHASE_KEY, $data['division'] ) !== 1 ) ) ) {
				\Nino\Http::fail( $request, 400, 'the filter is not valid', 'crm_documents_format', [], 'division' );
				return;
			}

			$division = (string) ( $data['division'] ?? '' );

			Endpoint::run( $request, static function() use ( &$appData, &$request, $category, $division ): void {

				$templates = Templates::of( $appData, $category );
				$standard = Documents::STANDARD[$category];

				\Nino\Http::ok( $request, [ 'templates' => $templates, 'standard' => in_array( $standard, array_column( $templates, 'key' ), true ) === true ? $standard : '', 'offers' => self::_offers( $appData ), 'items' => self::_catalogue( $appData, $division ) ] );
			} );
		}

		/**
		 *	The items of the catalogue as the Elements panel keeps them, for the screen that looks at them: every item, hidden ones too, in the order of their sort, with its words in each language of the site (what the element holds in that
		 *	language, nothing taken from another), the price and the rate. missing says the element type is not there, which applying the content of the feature again brings
		 */
		public static function apiItems( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				\Nino\Http::ok( $request, [
					'missing'   => Items::missing( $appData ),
					'unit_code' => Items::hasUnitCode( $appData ),
					'locales'   => array_values( \Nino\Locales::getAvailableLocales( $appData ) ),
					'native'    => \Nino\Locales::getNativeLocale( $appData ),
					'items'     => Items::all( $appData ),
					'settings'  => self::_settings( $appData ),
				] );
			} );
		}

		/**
		 *	The step from a document to another or to itself again: the offer's invoice, the invoice's credit note, a copy
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$line					The line of the activity log, with the place for the number of the source
		 *	@param		callable	$derive
		 *
		 *	@return 	void
		 */
		private static function _derived( array &$appData, array &$request, string $line, callable $derive ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request, $line, $derive ): void {

				$source = self::_document( $appData, $request, Values::posted() );

				if( $source === null )
					return;

				$draft = $derive( $appData, $source['id'] );

				if( is_string( $draft ) === true ) {
					self::_refused( $appData, $request, $draft );
					return;
				}

				Endpoint::made( $appData, sprintf( $line, Render::name( $source ) ) );

				\Nino\Http::ok( $request, [ 'document' => self::_shown( $appData, $draft ) ] );
			} );
		}

		/**
		 *	The document a request names by id, or the 400/404 that says why not
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null
		 */
		private static function _document( array &$appData, array &$request, array $data ): ?array {

			$id = Endpoint::id( $request, $data, 'crm_documents_id' );

			if( $id === null )
				return null;

			$document = Documents::get( $appData, $id );

			if( $document === null )
				\Nino\Http::fail( $request, 404, 'there is no such document', 'crm_documents_unknown', [], 'id' );

			return $document;
		}

		/**
		 *	A document as the screen has it: the frozen client is the client, and the address of its PDF is there once it has one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *
		 *	@return 	array
		 */
		private static function _shown( array &$appData, array $document ): array {

			unset( $document['client_frozen'] );
			$dir = \Nino\Filesystem::getDir( $appData );
			$document['pdf_url'] = $document['pdf_path'] === '' ? '' : $dir. '/.crm/pdf/'. $document['id'];
			$document['xml_url'] = $document['xml_path'] === '' ? '' : $dir. '/.crm/xml/'. $document['id'];
			$document['erechnung'] = self::_electronic( $appData, $document );

			// The PDFs of a request are Sign's to give out, to the account that may manage it: another account has no link to a page that answers it 404
			$mayLink = \Nino\Auth::checkPermission( $appData, Signing::PERM ) === true;
			$document['sign_shown_url'] = $mayLink === true && $document['sign_id'] !== '' ? $dir. '/.sign/pdf?r='. $document['sign_id']. '&kind=shown' : '';
			$document['sign_signed_url'] = $mayLink === true && $document['sign_state'] === 'signed' && $document['sign_id'] !== '' ? $dir. '/.sign/pdf?r='. $document['sign_id']. '&kind=signed' : '';

			return $document;
		}

		/**
		 *	What the screens say of the electronic invoice of a document: null for a document that gets none (an offer, a document without lines, a document of a private client, one finalised before the client had the flag); otherwise
		 *	whether the file is there (xml) and what is missing, each with its key and its sentence. A draft is read as it stands now; a finalised document says what was missing when it was finalised
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As get() has it
		 *
		 *	@return 	array|null								xml (bool) and lacks ( [ key, text ] )
		 */
		private static function _electronic( array &$appData, array $document ): ?array {

			if( $document['state'] === 'draft' )
				return XRechnung::applies( $document ) === false ? null : [ 'xml' => false, 'lacks' => XRechnung::sentences( $appData, XRechnung::lacks( $appData, $document ) ) ];

			if( $document['xml_path'] !== '' )
				return [ 'xml' => true, 'lacks' => [] ];

			return $document['xml_lacks'] === [] ? null : [ 'xml' => false, 'lacks' => XRechnung::sentences( $appData, $document['xml_lacks'] ) ];
		}

		/**
		 *	A document with the templates of its tag, the settings the editor draws with and the offers a contract can hang on
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *
		 *	@return 	array
		 */
		private static function _view( array &$appData, array $document ): array {

			return [
				'document'  => self::_shown( $appData, Signing::live( $appData, [ $document ] )[0] ),
				'files'     => self::_files( $appData, $document ),
				'credit_before' => self::_creditBefore( $appData, $document ),
				'answers'   => Release::portal( $appData ) === true ? Orders::answers( $appData, (int) $document['id'] ) : [],
				'templates' => Templates::of( $appData, $document['category'] ),
				'clients'   => self::_clients( $appData ),
				'settings'  => self::_settings( $appData ),
				'items'     => self::_catalogue( $appData ),
				'offers'    => self::_offers( $appData ),
				'projects'  => self::_projects( $appData, $document['client_id'] ),
			] + Signing::asked( $appData, $document );
		}

		/**
		 *	The version of a draft a request names: the number of writes the person read it at. A request of a draft without one, or with anything but a number, is the 400 - no request is passed in silence, for it would
		 *	overwrite what another window wrote. The orders that can happen with two windows on a draft: the first write wins and raises the version; the second names the old one and is refused with 409
		 *	crm_documents_draft_changed, nothing written; a finalising or a deletion that names an old version is refused the same way, and a draft that is finalised answers fixed to the one that follows, a draft that is deleted - by a window, the deletion of its client, the test phase - answers unknown
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	int|null								null where the 400 was answered
		 */
		private static function _version( array &$request, array $data ): ?int {

			$version = Values::string( $data, 'version' );

			if( preg_match( '/^[0-9]{1,9}$/D', $version ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the version of the draft is missing', 'crm_documents_format', [], 'version' );

				return null;
			}

			return (int) $version;
		}

		/**
		 *	The key a new draft is made under: a hash of the account that is signed in, the kind of document, the client (the offer of a contract) and the mark that was posted, so that the mark of another account, kind or client
		 *	is no mark of this draft. The one string that is hashed is a list, so that no two sets of values are one text. Nothing is the key for a save that has no mark, for one that changes a draft, and for a caller without an account
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$category
		 *	@param		array 		$input					client_id and parent_id as the request was read
		 *	@param		string		$mark						As posted; a form that was checked
		 *
		 *	@return 	string										'' for none
		 */
		private static function _key( array &$appData, string $category, array $input, string $mark ): string {

			$user = $mark === '' ? false : \Nino\Auth::getCurrentUser( $appData );

			if( $user === false || is_string( $user['mail'] ?? null ) === false )
				return '';

			return hash( 'sha256', json_encode( [ $user['mail'], $category, $input['client_id'] ?? 0, $input['parent_id'] ?? 0, $mark ], JSON_THROW_ON_ERROR ) );
		}

		/**
		 *	What the invoice of a credit note that is a draft has given back so far, net in cents per rate, which the sums of the editor need to round the tax of the credit note as the finalising does
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it
		 *
		 *	@return 	array|null								rate => net, written as an object; null for what is no draft of a credit note of an invoice
		 */
		private static function _creditBefore( array &$appData, array $document ): ?array {

			if( $document['category'] !== 'credit' || $document['state'] !== 'draft' || $document['parent_id'] === null )
				return null;

			$before = [];

			foreach( Finalise::creditBefore( $appData, $document ) as $rate => $net )
				$before[(string) $rate] = $net;

			return $before;
		}

		/**
		 *	What lies at the names of the files of a finalised document, for the screen that offers to make a missing one again: a file that a process left under a pending name after its commit is given its name first (Render::settle()),
		 *	then each file is ok (the file with the stored hash is there), missing (nothing lies at its name) or foreign (anything else: another file, a link, a folder, a file of no bytes - which is never written over) - and none for a
		 *	file the document does not have (a draft; a document without an electronic invoice)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document			As Documents::get() has it
		 *
		 *	@return 	array											pdf and xml, each ok, missing, foreign or none
		 */
		private static function _files( array &$appData, array $document ): array {

			$state = static function( string $path, string $hash ) use ( &$appData ): string {

				if( $path === '' )
					return 'none';

				if( Render::settle( $appData, $path, $hash ) === true )
					return 'ok';

				return Render::looks( $appData, $path ) === 'none' ? 'missing' : 'foreign';
			};

			return $document['state'] === 'draft' ? [ 'pdf' => 'none', 'xml' => 'none' ] : [ 'pdf' => $state( (string) $document['pdf_path'], (string) $document['pdf_sha256'] ), 'xml' => $state( (string) $document['xml_path'], (string) $document['xml_sha256'] ) ];
		}

		/**
		 *	The items a line is filled from: the active elements of the type of the items in the native language, as the editor reads them (price_net in cents, vat_rate in hundredths). Where the project is a small business the rate is
		 *	not asked for and 0 is written. The editor of a draft narrows what it is given to the division the draft has at the moment (the person may change it before the next request), so a request that has a draft in hand asks for all
		 *	of them, each with its division; one that names a division gets the items that fit it (Items::fits())
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$division			The division the items are for; '' for all
		 *
		 *	@return 	array											id, title, description, unit, unit_code, price_net, vat_rate, active, sort and division of each
		 */
		private static function _catalogue( array &$appData, string $division = '' ): array {

			$small = Settings::get( $appData, 'vat_mode' ) === 'small_business';

			return array_map( static fn( array $item ): array => [
				'id'          => $item['id'],
				'title'       => $item['title'],
				'description' => $item['description'],
				'unit'        => $item['unit'],
				'unit_code'   => $item['unit_code'],
				'price_net'   => $item['price'],
				'vat_rate'    => $small === true ? 0 : $item['vat'],
				'active'      => $item['active'],
				'sort'        => $item['sort'],
				'division'    => $item['division'],
			], Items::list( $appData, '', true, $division ) );
		}

		/**
		 *	The projects of a client, the newest first, the done ones included (the screen offers the open ones and the one the document names)
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$clientId
		 *
		 *	@return 	array											id, title and done of each
		 */
		private static function _projects( array &$appData, int $clientId ): array {

			$client = Clients::get( $appData, $clientId );

			return $client === null ? [] : array_map( static fn( array $project ): array => [ 'id' => (string) $project['id'], 'title' => $project['title'], 'done' => $project['done'] ], Projects::ofClient( $appData, (string) $client['number'] ) );
		}

		/**
		 *	The offers a contract can hang on: finalised, the newest first
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											id, number, date, client_id and client_title of each
		 */
		private static function _offers( array &$appData ): array {

			$offers = array_filter( Documents::list( $appData, [ 'category' => 'offer' ] ), static fn( array $offer ): bool => $offer['state'] !== 'draft' );

			return array_values( array_map( static fn( array $offer ): array => [ 'id' => $offer['id'], 'number' => $offer['number'], 'date' => $offer['date'], 'client_id' => $offer['client_id'], 'client_title' => $offer['client_title'] ], $offers ) );
		}

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											id, number, title, ready, bare (neither company nor name), active, business and buyer_reference of every client, by number
		 */
		private static function _clients( array &$appData ): array {

			return array_map( static fn( array $client ): array => [ 'id' => $client['id'], 'number' => $client['number'], 'title' => $client['title'], 'ready' => Documents::invoiceReady( $client ), 'bare' => $client['company'] === '' && $client['name'] === '', 'active' => $client['active'], 'business' => $client['business'], 'buyer_reference' => $client['buyer_reference'], 'division' => (string) ( $client['division'] ?? '' ) ], Clients::list( $appData ) );
		}

		/**
		 *	What the screen needs to compute and draw a document
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The settings, and the rates as a list
		 */
		private static function _settings( array &$appData ): array {

			return Settings::all( $appData ) + [ 'rates' => Rules::rates( $appData ) ];
		}

		/**
		 *	The answer to a refusal of the model
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$why					See Documents
		 *	@param		string		$template			The template of the document, whose inputs a refusal may be about (the label of an input is the template's)
		 *
		 *	@return 	void
		 */
		private static function _refused( array &$appData, array &$request, string $why, string $template = '' ): void {

			[ $kind, $rest ] = array_pad( explode( ':', $why, 2 ), 2, '' );

			// What Sign refused the request with; a refusal it does not make is the package's own error
			if( $kind === 'sign' && $rest !== '' ) {

				if( isset( Signing::REFUSALS[$rest] ) === false ) {
					\Nino\Http::fail( $request, 500, 'the document package refused with "'. $why. '"' );
					return;
				}

				[ $status, $code ] = Signing::REFUSALS[$rest];
				\Nino\Http::fail( $request, $status, 'Sign refused the request: '. $rest, $code );
				return;
			}

			// A document without lines has a title, and it is the title that is missing, too long or wrong
			if( $kind === 'empty' && $rest === 'title' ) {
				\Nino\Http::fail( $request, 400, 'the title is missing', 'crm_documents_title', [], 'title' );
				return;
			}

			// The year of the date is over: the owner has to say so before a document is written into it
			if( $kind === 'year' ) {
				\Nino\Http::fail( $request, 409, 'the date lies in a year that is over', 'crm_documents_year_closed', [ (int) $rest ], 'date' );
				return;
			}

			// A character the PDF has no glyph for: the sentence names it and the field it stands in
			if( $kind === 'glyph' ) {
				self::_glyph( $appData, $request, $rest, $template );
				return;
			}

			if( isset( self::REFUSALS[$kind] ) === true ) {
				[ $status, $code, $field ] = self::REFUSALS[$kind];
				\Nino\Http::fail( $request, $status, 'the document does not allow it: '. $kind, $code, match( $kind ) { 'lines' => [ Documents::MAX_LINES ], 'words', 'markup' => [ $rest ], default => [] }, $field );
				return;
			}

			match( $kind ) {
				'date'   => \Nino\Http::fail( $request, 400, 'the date is none', 'crm_documents_date', [], $rest ),
				'long'   => \Nino\Http::fail( $request, 400, 'the value is too long', 'crm_documents_long', [ match( $rest ) { 'title' => Documents::MAX_TITLE, 'buyer_reference' => Documents::MAX_REFERENCE, default => Documents::MAX_NOTES } ], $rest ),
				'format' => \Nino\Http::fail( $request, 400, 'the value has a wrong format', 'crm_documents_format', [], $rest ),
				'exists' => str_ends_with( $rest, '.xml' ) === true
					? \Nino\Http::fail( $request, 409, 'the file of the electronic invoice is there already', 'crm_documents_exists_xml', [ basename( $rest, '.xml' ), ltrim( $rest, '/' ) ] )
					: \Nino\Http::fail( $request, 409, 'the PDF file is there already', 'crm_documents_exists', [ basename( $rest, '.pdf' ), ltrim( $rest, '/' ) ] ),
				'inputs' => \Nino\Http::fail( $request, 409, 'a required input is missing', 'crm_documents_inputs', [], 'inputs.'. $rest ),
				'line'   => self::_refusedLine( $request, $rest ),
				default  => \Nino\Http::fail( $request, 500, 'the document package refused with "'. $kind. '"' ),
			};
		}

		/**
		 *	A text that holds a character the PDF cannot print: glyph:<field>:<code point in hex>. The sentence says the character, its code point and where it stands, in the words of the person who is signed in
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$rest					<field>:<hex>, the field as Finalise::unprintable() names it
		 *	@param		string		$template			The template of the document: an input is named by its label there, the name of the input where the template has none of that name
		 *
		 *	@return 	void
		 */
		private static function _glyph( array &$appData, array &$request, string $rest, string $template = '' ): void {

			[ $field, $hex ] = array_pad( explode( ':', $rest, 2 ), 2, '' );
			$char = preg_match( '/^[0-9a-f]{1,6}$/D', $hex ) === 1 ? (string) mb_chr( (int) hexdec( $hex ), 'UTF-8' ) : "\u{FFFD}";
			$word = static function( string $key ) use ( &$appData ): string { return \Nino\Modules\Crm\Surface\Texts::word( $appData, $key ); };

			$where = match( true ) {
				$field === 'title'                                                    => $word( 'glyph.field-title' ),
				preg_match( '/^lines\.([0-9]+)\.(title|description|unit)$/D', $field, $found ) === 1 => sprintf( $word( 'glyph.field-line' ), (int) $found[1] + 1, $word( 'glyph.line-'. $found[2] ) ),
				preg_match( '/^inputs\.([a-z][a-z0-9-]*)$/D', $field, $found ) === 1    => sprintf( $word( 'glyph.field-input' ), self::_inputLabel( $appData, $template, $found[1] ) ),
				preg_match( '/^client\.([a-z_]+)$/D', $field, $found ) === 1           => sprintf( $word( 'glyph.field-client' ), $word( 'glyph.client-'. $found[1] ) ),
				preg_match( '/^pdf\.('. implode( '|', Render::PDF_FIELDS ). ')$/D', $field, $found ) === 1 => $word( 'glyph.pdf-'. $found[1] ),
				preg_match( '/^package\.([A-Za-z0-9]+)\.(\/site\/[a-z-]+)$/D', $field, $found ) === 1 => sprintf( $word( 'glyph.field-package' ), $found[1], $found[2] ),
				preg_match( '/^settings\.(tax_id|bank_name|iban|bic|currency)$/D', $field, $found ) === 1 => sprintf( $word( 'glyph.field-setting' ), $word( 'glyph.setting-'. $found[1] ) ),
				default                                                               => $field,
			};

			// What is invisible comes from copied text and is taken out when the text is saved: the sentence says that, and not to replace what cannot be seen
			if( in_array( $char, Lines::INVISIBLE, true ) === true ) {
				\Nino\Http::fail( $request, 400, 'an invisible character of the document is not printed in the PDF', 'crm_documents_glyph_invisible', [ Glyphs::point( $char ), $where ], str_starts_with( $field, 'client.' ) === true ? 'client_id' : $field );

				return;
			}

			\Nino\Http::fail( $request, 400, 'a character of the document cannot be printed in the PDF', 'crm_documents_glyph', [ $char, Glyphs::point( $char ), $where ], str_starts_with( $field, 'client.' ) === true ? 'client_id' : $field );
		}

		/**
		 *	What a person calls an input of a template: the label the template gives it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$template
		 *	@param		string		$name					The name of the input
		 *
		 *	@return 	string										The label; the name where the template has no input of that name
		 */
		private static function _inputLabel( array &$appData, string $template, string $name ): string {

			foreach( \Nino\Modules\Pdf::inputs( $appData, $template ) as $input )
				if( $input['name'] === $name && is_string( $input['label'] ?? null ) === true && trim( $input['label'] ) !== '' )
					return trim( $input['label'] );

			return $name;
		}

		/**
		 *	A line that is wrong: line:<index>:<kind>:<field>
		 *
		 *	@param		array 		&$request
		 *	@param		string		$rest					<index>:<kind>:<field>
		 *
		 *	@return 	void
		 */
		private static function _refusedLine( array &$request, string $rest ): void {

			[ $index, $kind, $field ] = array_pad( explode( ':', $rest, 3 ), 3, '' );
			$code = in_array( $kind, [ 'empty', 'long', 'format', 'amount', 'rate' ], true ) === true ? $kind : 'format';

			\Nino\Http::fail( $request, 400, 'a line is wrong', 'crm_documents_line_'. $code, [ (int) $index + 1 ], 'lines.'. (int) $index. ( $field === '' ? '' : '.'. $field ) );
		}
	}
}

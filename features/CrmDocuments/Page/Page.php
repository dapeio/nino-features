<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm\Records;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\Consent;
	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\Projects as Portal;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Page		The page /portal/documents: the documents of the signed-in client that are released, as a list that unfolds - the offer with its lines, its sums and the order (the box of the sentence, the boxes of consent, the decline), the open invoice with the
	 *							way to pay and the report of a payment - and the files to download. The shortcode [crm-documents-portal] draws it (guarded, and for a client whose gate has no step pending), the route of the install unit names the features crm-documents and crm-portal and answers only while both are
	 *							on, and for a signed-in client it answers 404 where ?document= names a document that is not the client's to see or ?project= a project that is not the client's. The values the page shows are tokens, each escaped by View::esc(); the
	 *							words are the package's own (/feature/crm-documents/portal-<part>/<name>). The page reads the documents once through Customer.
	 *
	 *	@package						Dape/Nino
	 */
	class Page {

		public const string URI = '/portal/documents';
		public const string DIRECTORY = '/templates/crm-documents-portal';

		/**	What a post tells the page: state => tone, icon and the role of its note	*/
		public const array STATES = [
			'ordered'   => [ 'success', 'circle-check', 'status' ],
			'nomail'    => [ 'success', 'circle-check', 'status' ],
			'declined'  => [ 'success', 'circle-check', 'status' ],
			'paid'      => [ 'success', 'circle-check', 'status' ],
			'invalid'   => [ 'error', 'circle-alert', 'alert' ],
			'unchecked' => [ 'error', 'circle-alert', 'alert' ],
			'expired'   => [ 'error', 'circle-alert', 'alert' ],
			'changed'   => [ 'error', 'circle-alert', 'alert' ],
			'reason'    => [ 'error', 'circle-alert', 'alert' ],
		];

		/**	What Sign told on the way back: state => tone and icon of the note	*/
		private const array SIGNED = [ 'signed' => [ 'success', 'circle-check' ], 'declined' => [ 'success', 'circle-check' ] ];

		/**	The tone of the pill of a state of the customer's view	*/
		public const array TONES = [ 'open' => 'warning', 'accepted' => 'success', 'declined' => 'muted', 'paid' => 'success', 'expired' => 'muted', 'overdue' => 'error', 'signed' => 'success' ];

		private const array ICONS = [ 'offer' => 'file-text', 'invoice' => 'receipt', 'credit' => 'receipt', 'contract' => 'file-text', 'privacy' => 'shield-check', 'information' => 'info' ];
		private const array FILTERS = [ 'offer' => [ 'offer' ], 'invoice' => [ 'invoice', 'credit' ], 'other' => [ 'contract', 'privacy', 'information' ] ];

		/**
		 *	[crm-documents-portal]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doDocuments( array &$appData, array $args ): string {

			// The classes of the portal are not there where it is removed: the shortcode draws nothing then, on a page of the project as well
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return '';

			return Chrome::guarded( $appData, static function() use ( &$appData ): string {

				[ $client, $pending ] = Chrome::standing( $appData );

				if( $client === null || $pending !== '' )
					return Chrome::gated( $appData, static fn( array $client ): string => '' );

				$head = View::draw( $appData, 'head', [ '[[title]]' => View::esc( (string) \Nino\Html::resolveTextfill( $appData, '/_nino/webpage'. self::URI. '/title' ) ), '[[actions]]' => Chrome::doActions( $appData, [] ) ] );

				return $head. Chrome::gated( $appData, static function( array $client ) use ( &$appData ): string {

					return self::list( $appData, $client, Customer::visible( $appData, $client ), '' );
				} );
			} );
		}

		/**
		 *	'/nino/http/response/GET://portal/documents': where the portal is not on the route is a page that is not there (the route the unit installs names the features and the kernel does not answer it then; a route of a project that does not name them reaches this answer); for a signed-in client a document or a project the query names and that is not its own is a page that is not there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackResponse( array &$appData, array &$request ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true && self::named( $appData, $request ) === true )
				return;

			$request['/nino/http/response']['statusCode'] = 404;
			$request['/nino/http/response']['body'] = '';
		}

		/**
		 *	Whether what the query names is the client's to see
		 */
		private static function named( array &$appData, array $request ): bool {

			$query = $request['/nino/http/request']['query'] ?? [];

			if( is_array( $query ) === false || ( isset( $query['document'] ) === false && isset( $query['project'] ) === false ) )
				return true;

			try {
				$who = Customer::who( $appData );

				if( $who === null || $who[2] !== '' )
					return true;

				if( isset( $query['document'] ) === true && ( Customer::id( $query['document'] ) === 0 || Customer::find( $appData, $who[0], Customer::id( $query['document'] ) ) === null ) )
					return false;

				return isset( $query['project'] ) === false || ( is_string( $query['project'] ) === true && Portal::find( $appData, $who[0], $query['project'] ) !== null );
			}
			catch( \PDOException $e ) {

				// A database that cannot be read says nothing about what the query names: the busy answer of the portal is the one that is given
				return true;
			}
		}

		/**
		 *	The list of documents
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$documents		As Customer::visible() has them
		 *	@param		string		$project			The project the list is for, '' for all: the page of a project lists its own
		 *
		 *	@return 	string
		 */
		public static function list( array &$appData, array $client, array $documents, string $project ): string {

			if( $project !== '' )
				$documents = array_values( array_filter( $documents, static fn( array $document ): bool => $document['project'] === $project ) );

			if( $documents === [] )
				return View::draw( $appData, 'documents-empty', [ '[[classes]]' => '', '[[empty]]' => Chrome::emptyState( $appData, 'receipt', View::text( $appData, Notify::WORDS. 'portal-list/empty' ), 'crm-documents__empty' ) ], [], self::DIRECTORY );

			$records = self::records( $appData, $documents );
			$named = Customer::id( Chrome::query( $appData, 'document' ) );
			$state = Chrome::query( $appData, 'state' );
			$state = isset( self::STATES[$state] ) === true ? $state : '';
			$back = self::signReturn( $appData, $documents );
			$asked = $project !== '' ? $project : Chrome::query( $appData, 'project' );
			$projects = [];
			$kinds = [];
			$due = false;
			$rows = '';
			$shown = 0;
			$total = 0;
			$noted = false;
			$english = Render::english( \Nino\Locales::getCurrentLocale( $appData ) );

			foreach( self::arrange( $documents ) as $document ) {

				$hidden = $asked !== '' && $document['project'] !== $asked;
				$mine = $named === $document['id'] || ( $back['id'] !== '' && $back['id'] === $document['sign_id'] );
				$note = $mine === true && $state !== '' ? self::note( $appData, $state, $document['id'] ) : '';
				$noted = $noted === true || $note !== '';
				$rows .= self::row( $appData, $client, $document, $records[(string) $document['id']] ?? [], $hidden, $mine, $note, $english, $project === '' );
				$total++;
				$shown += $hidden === true ? 0 : 1;
				$kinds[$document['category']] = true;
				$due = $due === true || self::needsAction( $document ) === true;

				if( $document['project'] !== '' && $document['project_title'] !== '' )
					$projects['p'. $document['project']] = [ $document['project'], $document['project_title'] ];
			}

			uasort( $projects, static fn( array $one, array $two ): int => strnatcasecmp( $one[1], $two[1] ) );

			$count = View::text( $appData, Notify::WORDS. 'portal-list/count-'. ( $total === 1 ? 'one' : 'many' ), [ '{count}' => (string) $total ] );

			if( $shown !== $total )
				$count = View::text( $appData, Notify::WORDS. 'portal-list/shown', [ '{shown}' => (string) $shown, '{total}' => (string) $total ] );

			return View::draw( $appData, 'documents', [
				'[[classes]]' => '',
				'[[state]]'   => ( $state !== '' && $noted === false ? self::note( $appData, $state, 0 ) : '' ). ( $back['state'] === '' ? '' : View::draw( $appData, 'sign-note', [ '[[state]]' => $back['state'], '[[tone]]' => self::SIGNED[$back['state']][0], '[[icon]]' => View::icon( $appData, self::SIGNED[$back['state']][1] ), '[[text]]' => View::text( $appData, Notify::WORDS. 'portal-sign/state-'. $back['state'] ) ], [], self::DIRECTORY ) ),
				'[[privacy]]' => '',
				'[[filter]]'  => $project === '' ? self::filter( $appData, array_keys( $kinds ), $due, $projects, $asked ) : '',
				'[[count]]'   => $count,
				'[[counts]]'  => $project === '' ? self::counts( $appData ) : '',
				'[[mode]]'    => $project === '' ? '' : ' crm-table--project',
				'[[column]]'  => $project === '' ? View::draw( $appData, 'column-project', [], [], self::DIRECTORY ) : '',
				'[[rows]]'    => $rows,
			], [], self::DIRECTORY );
		}

		/**
		 *	The sentences the script of the page counts with when it filters, as they are in the words: {count}, {shown} and {total} are filled by it
		 */
		private static function counts( array &$appData ): string {

			$html = '';

			foreach( [ 'one' => 'count-one', 'many' => 'count-many', 'shown' => 'shown' ] as $name => $word )
				$html .= ' data-count-'. $name. '="'. View::esc( View::text( $appData, Notify::WORDS. 'portal-list/'. $word ) ). '"';

			return $html;
		}

		/**
		 *	Whether a document asks something of the customer: an offer to answer, an invoice to pay, a document to sign
		 */
		public static function needsAction( array $document ): bool {

			return ( $document['sign_waiting'] ?? '' ) !== '' || Orders::orderable( $document ) === true || ( $document['category'] === 'invoice' && in_array( self::stateOf( $document ), [ 'open', 'overdue' ], true ) === true );
		}

		/**
		 *	The state the customer reads: a sent document is open for it, and an offer past its day or an invoice past its due day says so
		 */
		public static function stateOf( array $document ): string {

			if( ( $document['expired'] ?? false ) === true )
				return 'expired';

			if( ( $document['overdue'] ?? false ) === true )
				return 'overdue';

			return $document['state'] === 'sent' ? 'open' : (string) $document['state'];
		}

		/**
		 *	What waits first: the invoices that are overdue, the offers, the invoices that are open, then the rest, the newest first
		 */
		private static function arrange( array $documents ): array {

			$rank = static function( array $document ): int {

				if( self::needsAction( $document ) === true )
					return $document['category'] === 'invoice' ? ( self::stateOf( $document ) === 'overdue' ? 0 : 2 ) : 1;

				return $document['category'] === 'information' ? 3 : 4;
			};

			usort( $documents, static fn( array $one, array $two ): int => [ $rank( $one ), $two['date'], $two['id'] ] <=> [ $rank( $two ), $one['date'], $one['id'] ] );

			return $documents;
		}

		/**
		 *	The newest record of each kind of each document
		 *
		 *	@return 	array											thing_id (a text) => kind => record
		 */
		private static function records( array &$appData, array $documents ): array {

			$found = [];

			foreach( Records::forThings( $appData, Orders::THING, array_column( $documents, 'id' ) ) as $record )
				if( in_array( $record['kind'], [ Orders::ORDER, Orders::DECLINE, Orders::PAYMENT ], true ) === true )
					$found[(string) $record['thing_id']][$record['kind']] ??= $record;

			return $found;
		}

		/**
		 *	What Sign said when it sent the member back to the list (?sign=<request>&sign-state=signed|declined): the state, where the request is that of a document of this list that is the request of the signed-in member, and a word the page does not use is no state
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$documents		As Customer::visible() has them
		 *
		 *	@return 	array											state ('' for none), id ('' for none)
		 */
		public static function signReturn( array &$appData, array $documents ): array {

			$state = Chrome::query( $appData, 'sign-state' );
			$id = Chrome::query( $appData, 'sign' );

			if( isset( self::SIGNED[$state] ) === false || preg_match( Signing::ID, $id ) !== 1 || array_filter( $documents, static fn( array $document ): bool => $document['sign_id'] === $id && ( $document['sign_mine'] ?? false ) === true ) === [] )
				return [ 'state' => '', 'id' => '' ];

			return [ 'state' => $state, 'id' => $id ];
		}

		private static function note( array &$appData, string $state, int $id ): string {

			return View::draw( $appData, 'note', [
				'[[state]]' => $state,
				'[[tone]]'  => self::STATES[$state][0],
				'[[icon]]'  => View::icon( $appData, self::STATES[$state][1] ),
				'[[role]]'  => self::STATES[$state][2],
				'[[id]]'    => (string) $id,
				'[[text]]'  => View::text( $appData, Notify::WORDS. 'portal-order/state-'. $state ),
			], [], self::DIRECTORY );
		}

		private static function filter( array &$appData, array $kinds, bool $due, array $projects, string $chosen ): string {

			$pills = [ 'all' => [] ];

			if( $due === true )
				$pills['due'] = [];

			foreach( self::FILTERS as $name => $members )
				if( array_intersect( $members, $kinds ) !== [] )
					$pills[$name] = $members;

			if( count( $pills ) < 2 )
				return '';

			$query = Chrome::query( $appData, 'art' );
			$on = isset( $pills[$query] ) === true ? $query : 'all';
			$html = '';

			foreach( $pills as $name => $members )
				$html .= View::draw( $appData, 'filter-pill', [ '[[name]]' => View::esc( (string) $name ), '[[kinds]]' => $members === [] ? '' : ' data-kinds="'. View::esc( implode( ' ', $members ) ). '"', '[[pressed]]' => $name === $on ? 'true' : 'false', '[[word]]' => View::text( $appData, Notify::WORDS. 'portal-filter/'. $name ) ], [], self::DIRECTORY );

			$options = '';

			foreach( $projects as [ $id, $title ] )
				$options .= View::draw( $appData, 'filter-option', [ '[[id]]' => View::esc( (string) $id ), '[[title]]' => View::esc( (string) $title ), '[[selected]]' => (string) $id === $chosen ? ' selected' : '' ], [], self::DIRECTORY );

			return View::draw( $appData, 'filter', [ '[[pills]]' => $html, '[[project]]' => $projects === [] ? '' : View::draw( $appData, 'filter-project', [ '[[options]]' => $options ], [], self::DIRECTORY ) ], [], self::DIRECTORY );
		}

		private static function row( array &$appData, array $client, array $document, array $records, bool $hidden, bool $mine, string $note, bool $english, bool $withProject ): string {

			$state = self::stateOf( $document );
			$id = (string) $document['id'];
			$locale = $english === true ? 'en_US' : 'de_DE';
			$number = View::esc( $document['number'] !== '' ? $document['number'] : $document['title'] );
			$links = View::draw( $appData, 'document-download', [ '[[href]]' => View::esc( Host::href( $appData, Download::PDF. $id. '?download=1' ) ), '[[number]]' => $number ], [], self::DIRECTORY );

			if( $document['xml'] === true )
				$links .= View::draw( $appData, 'document-xml', [ '[[href]]' => View::esc( Host::href( $appData, Download::XML. $id ) ), '[[number]]' => $number ], [], self::DIRECTORY );

			// The page of Sign for the request that waits, or the signed file of a document that was signed
			$request = (string) ( $document['sign_waiting'] ?? '' );

			if( $request !== '' && Signing::href( $appData, $request ) !== '' )
				$links .= View::draw( $appData, 'document-sign', [ '[[href]]' => View::esc( Signing::href( $appData, $request ) ), '[[number]]' => $number ], [], self::DIRECTORY );
			elseif( ( $document['sign_mine'] ?? false ) === true && $document['state'] === 'signed' && $document['sign_state'] === 'signed' && \Nino\Modules\Crm::featureOn( $appData, 'sign' ) === true )
				$links .= View::draw( $appData, 'document-signed', [ '[[href]]' => View::esc( Host::href( $appData, '/.sign/pdf?r='. $document['sign_id']. '&kind=signed' ) ), '[[number]]' => $number ], [], self::DIRECTORY );

			$body = '';
			$word = '';

			if( $document['category'] === 'offer' ) {
				$body = self::offer( $appData, $client, $document, $records, $english );
				$word = 'portal-list/fold-offer';
			}
			elseif( $document['category'] === 'invoice' && in_array( $state, [ 'open', 'overdue' ], true ) === true ) {
				$body = self::pay( $appData, $document, $records );
				$word = 'portal-list/fold-pay';
			}

			$kind = View::text( $appData, Notify::WORDS. 'portal-category/'. $document['category'] );
			$title = $document['title'] !== '' ? View::esc( $document['title'] ) : $kind. ( $document['project_title'] === '' ? '' : ' '. View::esc( $document['project_title'] ) );
			$project = '';

			if( $withProject === true )
				$project = $document['project'] === '' || $document['project_title'] === ''
					? View::draw( $appData, 'document-project-none', [], [], self::DIRECTORY )
					: View::draw( $appData, 'document-project', [ '[[href]]' => View::esc( Portal::address( $appData, $document['project'] ) ), '[[title]]' => View::esc( $document['project_title'] ) ], [], self::DIRECTORY );

			$line = View::draw( $appData, 'document-line', [
				'[[icon]]'     => View::icon( $appData, self::ICONS[$document['category']] ?? 'file-text' ),
				'[[title]]'    => $title,
				'[[new]]'      => \Nino\Modules\CrmPortal\Fresh::isNew( $appData, (string) ( $document['released_at'] ?? '' ) ) === true ? View::draw( $appData, 'document-new', [], [], self::DIRECTORY ) : '',
				'[[kindline]]' => $document['number'] === '' ? $kind : ( $document['title'] === '' ? View::draw( $appData, 'document-number', [ '[[number]]' => View::esc( $document['number'] ) ], [], self::DIRECTORY ) : View::draw( $appData, 'document-kind', [ '[[category]]' => $kind, '[[number]]' => View::esc( $document['number'] ) ], [], self::DIRECTORY ) ),
				'[[project]]'  => $project,
				'[[iso]]'      => View::esc( $document['date'] ),
				'[[date]]'     => View::esc( Render::day( $document['date'], $locale ) ),
				'[[amount]]'   => in_array( $document['category'], Documents::PLAIN, true ) === true ? '' : View::esc( Money::format( (int) $document['gross'], Settings::get( $appData, 'currency' ), $english ) ),
				'[[due]]'      => self::due( $appData, $document, $state, $locale ),
				'[[tone]]'     => self::TONES[$state] ?? 'info',
				'[[word]]'     => View::text( $appData, Notify::WORDS. 'portal-state/'. $state ),
				'[[links]]'    => $links,
				'[[toggle]]'   => $body === '' ? '' : View::draw( $appData, 'document-toggle', [ '[[word]]' => View::text( $appData, Notify::WORDS. $word ), '[[number]]' => $number ], [], self::DIRECTORY ),
			], [], self::DIRECTORY );

			return View::draw( $appData, 'document', [
				'[[id]]'       => View::esc( $id ),
				'[[category]]' => View::esc( $document['category'] ),
				'[[kind]]'     => View::esc( $document['category'] ),
				'[[due]]'      => self::needsAction( $document ) === true ? ' data-due="1"' : '',
				'[[project]]'  => $withProject === true && $document['project'] !== '' ? ' data-project="'. View::esc( $document['project'] ). '"' : '',
				'[[hidden]]'   => $hidden === true ? ' hidden' : '',
				'[[state]]'    => View::esc( $state ),
				'[[inner]]'    => $body === '' ? View::draw( $appData, 'document-plain', [ '[[line]]' => $line ], [], self::DIRECTORY ) : View::draw( $appData, 'document-fold', [ '[[open]]' => $mine === true ? ' open' : '', '[[line]]' => $line, '[[body]]' => $note. $body ], [], self::DIRECTORY ),
			], [], self::DIRECTORY );
		}

		private static function due( array &$appData, array $document, string $state, string $locale ): string {

			if( $document['category'] !== 'invoice' || in_array( $state, [ 'open', 'overdue' ], true ) === false )
				return '';

			$day = Render::day( (string) $document['due_date'], $locale );

			return $day === '' ? View::draw( $appData, 'document-due-none', [], [], self::DIRECTORY ) : View::draw( $appData, 'document-due', [ '[[iso]]' => View::esc( (string) $document['due_date'] ), '[[date]]' => View::esc( $day ) ], [], self::DIRECTORY );
		}

		/**
		 *	What the card of an offer shows: the lines and the sums, and where it is answered the order - or what became of it
		 */
		private static function offer( array &$appData, array $client, array $document, array $records, bool $english ): string {

			$full = Documents::get( $appData, $document['id'] );

			if( $full === null )
				return '';

			$currency = Settings::get( $appData, 'currency' );
			$totals = Money::totals( $full['lines'], (string) $full['vat_mode'], (bool) $full['reverse_charge'] );
			$lines = '';

			foreach( $full['lines'] as $index => $line ) {

				$amount = $totals['amounts'][$index] ?? Money::lineAmount( (int) $line['qty'], (int) $line['price_net'] );
				$lines .= View::draw( $appData, 'offer-line', [
					'[[title]]'       => View::esc( (string) $line['title'] ),
					'[[amount]]'      => View::esc( Money::format( $amount, $currency, $english ) ),
					'[[description]]' => (string) $line['description'] === '' ? '' : View::draw( $appData, 'offer-description', [ '[[text]]' => View::esc( (string) $line['description'] ) ], [], self::DIRECTORY ),
					'[[qty]]'         => View::esc( Money::formatQty( (int) $line['qty'], $english ). ( (string) $line['unit'] === '' ? '' : ' '. (string) $line['unit'] ) ),
					'[[price]]'       => View::esc( Money::format( (int) $line['price_net'], $currency, $english ) ),
					'[[rate]]'        => $totals['rates'] === [] || count( $totals['rates'] ) < 1 || ( (string) $full['vat_mode'] === 'small_business' || (bool) $full['reverse_charge'] === true ) ? '' : View::draw( $appData, 'offer-rate', [ '[[rate]]' => View::esc( Money::formatRate( (int) $line['vat_rate'], $english ) ) ], [], self::DIRECTORY ),
				], [], self::DIRECTORY );
			}

			$sums = self::sum( $appData, 'net', View::text( $appData, Notify::WORDS. 'portal-offer/net' ), Money::format( $totals['net'], $currency, $english ) );

			foreach( $totals['rates'] as $rate => $part )
				if( $totals['vat'] > 0 )
					$sums .= self::sum( $appData, 'vat', View::text( $appData, Notify::WORDS. 'portal-offer/vat', [ '{rate}' => Money::formatRate( (int) $rate, $english ) ] ), Money::format( (int) $part['vat'], $currency, $english ) );

			$sums .= self::sum( $appData, 'gross', View::text( $appData, Notify::WORDS. 'portal-offer/gross' ), Money::format( $totals['gross'], $currency, $english ) );
			$note = (string) $full['vat_mode'] === 'small_business' ? View::draw( $appData, 'offer-note', [ '[[text]]' => View::text( $appData, Notify::WORDS. 'portal-offer/small-business' ) ], [], self::DIRECTORY ) : ( (bool) $full['reverse_charge'] === true ? View::draw( $appData, 'offer-note', [ '[[text]]' => View::text( $appData, Notify::WORDS. 'portal-offer/reverse' ) ], [], self::DIRECTORY ) : '' );
			$until = (string) ( $full['valid_until'] ?? '' );
			$valid = $until === '' ? View::draw( $appData, 'offer-valid-none', [], [], self::DIRECTORY ) : View::draw( $appData, 'offer-valid', [ '[[iso]]' => View::esc( $until ), '[[date]]' => View::esc( Render::day( $until, $english === true ? 'en_US' : 'de_DE' ) ) ], [], self::DIRECTORY );

			return View::draw( $appData, 'offer', [ '[[id]]' => View::esc( (string) $document['id'] ), '[[state]]' => View::esc( (string) $document['state'] ), '[[lines]]' => $lines, '[[sums]]' => $sums, '[[note]]' => $note, '[[validnote]]' => $document['state'] === 'accepted' || $document['state'] === 'declined' ? '' : $valid, '[[order]]' => self::order( $appData, $client, $full, $records ) ], [], self::DIRECTORY );
		}

		private static function sum( array &$appData, string $kind, string $label, string $amount ): string {

			return View::draw( $appData, 'offer-sum', [ '[[kind]]' => $kind, '[[label]]' => $label, '[[amount]]' => View::esc( $amount ) ], [], self::DIRECTORY );
		}

		private static function order( array &$appData, array $client, array $document, array $records ): string {

			$id = (string) $document['id'];

			if( isset( $records[Orders::ORDER] ) === true )
				return self::done( $appData, 'order-done', $records[Orders::ORDER] ). self::given( $appData, $client, $records[Orders::ORDER] );

			if( isset( $records[Orders::DECLINE] ) === true && $document['state'] === 'declined' )
				return self::done( $appData, 'order-declined', $records[Orders::DECLINE] );

			if( Orders::orderable( $document ) === false )
				return '';

			$offered = Customer::offered( $appData, $client, (string) $document['project'] );
			$boxes = '';

			foreach( $offered as $purpose => $sentence )
				$boxes .= View::draw( $appData, 'order-consent', [ '[[purpose]]' => View::esc( (string) $purpose ), '[[field]]' => View::esc( 'consent['. $purpose. ']' ), '[[id]]' => View::esc( $id ), '[[sentence]]' => View::esc( $sentence ) ], [], self::DIRECTORY );

			$form = View::draw( $appData, 'order-form', [
				'[[action]]'   => View::esc( Host::href( $appData, Post::ORDER ) ),
				'[[id]]'       => View::esc( $id ),
				'[[hash]]'     => View::esc( Customer::hash( $appData, $document, $offered, true ) ),
				'[[sentence]]' => View::esc( Customer::sentence( $appData, $document ) ),
				'[[consents]]' => $boxes === '' ? '' : View::draw( $appData, 'order-consents', [ '[[boxes]]' => $boxes ], [], self::DIRECTORY ),
			], [], self::DIRECTORY );

			$mail = Chrome::contactMail( $appData );
			$name = (string) $document['number'] !== '' ? (string) $document['number'] : (string) $document['title'];
			$subject = View::plain( $appData, Notify::WORDS. 'portal-order/question-subject', [ '{number}' => (string) preg_replace( '/[\s\p{C}]+/u', ' ', $name ) ] );
			$question = $mail === '' ? '' : View::draw( $appData, 'order-question', [ '[[href]]' => View::esc( 'mailto:'. str_replace( '%40', '@', rawurlencode( $mail ) ). '?subject='. rawurlencode( $subject ) ) ], [], self::DIRECTORY );

			return $form. View::draw( $appData, 'order-ways', [
				'[[decline]]'  => View::draw( $appData, 'order-decline', [
					'[[action]]' => View::esc( Host::href( $appData, Post::DECLINE ) ),
					'[[id]]'     => View::esc( $id ),
					'[[hash]]'   => View::esc( Customer::hash( $appData, $document, [], false ) ),
					'[[max]]'    => (string) Orders::REASON
				], [], self::DIRECTORY ),
				'[[question]]' => $question,
			], [], self::DIRECTORY );
		}

		/**
		 *	The line of what an account did: the day and the name
		 */
		private static function done( array &$appData, string $template, array $record ): string {

			$name = (string) $record['member_name'] !== '' ? (string) $record['member_name'] : (string) $record['member_email'];
			$day = substr( (string) $record['at'], 0, 10 );

			return View::draw( $appData, $template, [
				'[[id]]'   => View::esc( (string) $record['thing_id'] ),
				'[[iso]]'  => View::esc( $day ),
				'[[date]]' => View::esc( Render::day( $day, Render::english( \Nino\Locales::getCurrentLocale( $appData ) ) === true ? 'en_US' : 'de_DE' ) ),
				'[[name]]' => View::esc( $name ),
			], [], self::DIRECTORY );
		}

		/**
		 *	The consents the order gave, as the order record names them, with what became of them
		 */
		private static function given( array &$appData, array $client, array $record ): string {

			$shown = json_decode( (string) $record['shown'], true );
			$given = is_array( $shown ) === true && is_array( $shown['given'] ?? null ) === true ? $shown['given'] : [];
			$consents = [];

			foreach( Consent::of( $appData, (int) $client['id'] ) as $consent )
				$consents[$consent['id']] = $consent;

			$lines = '';

			foreach( $given as $one ) {

				$consent = is_array( $one ) === true && is_int( $one['id'] ?? null ) === true ? ( $consents[$one['id']] ?? null ) : null;

				if( $consent === null || in_array( $consent['purpose'], Consent::PURPOSES, true ) === false )
					continue;

				$holds = $consent['revoked'] === null;
				$lines .= View::draw( $appData, 'order-consent-done', [
					'[[tone]]'        => $holds === true ? 'success' : 'info',
					'[[purpose]]'     => View::esc( (string) $consent['purpose'] ),
					'[[state]]'       => $holds === true ? 'given' : 'revoked',
					'[[icon]]'        => View::icon( $appData, $holds === true ? 'check' : 'x' ),
					'[[purposeword]]' => View::text( $appData, Notify::WORDS. 'portal-consent/purpose-'. $consent['purpose'] ),
					'[[when]]'        => View::text( $appData, Notify::WORDS. 'portal-consent/'. ( $holds === true ? 'given' : 'revoked' ) ),
				], [], self::DIRECTORY );
			}

			return $lines;
		}

		/**
		 *	How an open invoice is paid, and the report of a payment
		 */
		private static function pay( array &$appData, array $document, array $records ): string {

			$bank = Settings::get( $appData, 'bank_name' );
			$iban = Settings::get( $appData, 'iban' );
			$bic = Settings::get( $appData, 'bic' );
			$link = Notify::paypalLink( $appData, $document );

			if( $bank === '' && $iban === '' && $link === '' )
				return '';

			$company = Settings::ownerName( $appData );
			$rows = '';

			foreach( [ 'to' => $bank !== '' || $iban !== '' ? $company : '', 'bank' => $bank, 'iban' => $iban, 'bic' => $bic ] as $name => $value ) {

				if( $value === '' )
					continue;

				$rows .= $name === 'iban'
					? View::draw( $appData, 'pay-iban', [ '[[value]]' => View::esc( $value ), '[[copy]]' => View::esc( (string) preg_replace( '/\s+/u', '', $value ) ) ], [], self::DIRECTORY )
					: View::draw( $appData, 'pay-row', [ '[[name]]' => $name, '[[label]]' => View::text( $appData, Notify::WORDS. 'portal-pay/'. $name ), '[[value]]' => View::esc( $value ) ], [], self::DIRECTORY );
			}

			$english = Render::english( \Nino\Locales::getCurrentLocale( $appData ) );
			$parts = explode( '{number}', View::plain( $appData, Notify::WORDS. 'portal-pay/paypal-purpose' ), 2 );
			$purpose = View::esc( $parts[0] ). ( count( $parts ) === 2 ? View::draw( $appData, 'pay-purpose', [ '[[number]]' => View::esc( (string) $document['number'] ) ], [], self::DIRECTORY ). View::esc( $parts[1] ) : '' );
			$notice = '';

			if( isset( $records[Orders::PAYMENT] ) === true ) {

				$day = substr( (string) $records[Orders::PAYMENT]['at'], 0, 10 );
				$notice = View::draw( $appData, 'pay-noticed', [ '[[id]]' => View::esc( (string) $document['id'] ), '[[sentence]]' => View::text( $appData, Notify::WORDS. 'portal-pay/noticed', [ '{date}' => Render::day( $day, $english === true ? 'en_US' : 'de_DE' ) ] ) ], [], self::DIRECTORY );
			}
			elseif( Orders::payable( $document ) === true )
				$notice = View::draw( $appData, 'pay-notice', [ '[[action]]' => View::esc( Host::href( $appData, Post::PAYMENT ) ), '[[id]]' => View::esc( (string) $document['id'] ) ], [], self::DIRECTORY );

			return View::draw( $appData, 'pay', [
				'[[amount]]' => View::esc( Money::format( (int) $document['gross'], Settings::get( $appData, 'currency' ), $english ) ),
				'[[rows]]'   => $rows,
				'[[number]]' => View::esc( (string) $document['number'] ),
				'[[paypal]]' => $link === '' ? '' : View::draw( $appData, 'pay-paypal', [ '[[link]]' => View::esc( $link ), '[[purpose]]' => $purpose ], [], self::DIRECTORY ),
				'[[notice]]' => $notice,
			], [], self::DIRECTORY );
		}
	}
}

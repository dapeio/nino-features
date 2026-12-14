<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm;
	use Nino\Modules\Crm\Projects;

	/**
	 *	Figures		What the first screen and the export read of the documents: the books at a glance (summary()), the block of the figures (figures()), what goes to the accountant (ledger(), exportable()), what needs
	 *								the owner (needs()) and the documents of the latest dates (recent()). Every method reads and writes nothing.
	 *
	 *								The figures that are read as a whole (summary(), figures(), needs(), recent()) take a division as their last argument: null for all the documents, '' for the documents that have none, a key for the documents that hold exactly that
	 *								key - a key no division has any more too, for what hangs on a division is sums and a key whose element is gone is counted under that key and never as none. The documents are told apart by their own column division, never by the
	 *								client that is frozen into them (client_json) and never by the client or the project of the document as these hold a division at the time of the read: the division of a document is set where it is made (see Documents) and is read as it stands.
	 *								A credit note holds the division of its invoice, so it is counted with it. The sums over every key, over '' and over every key no division has any more are the sums over all the documents.
	 *
	 *	@package						Dape/Nino
	 */
	class Figures {

		// The months the block of the figures lists, and the clients it names
		public const int MONTHS = 12;
		public const int CLIENTS = 5;

		/**
		 *	The condition on the column division of the documents (the table is called d) and its parameter
		 *
		 *	@param		string|null	$division			null for all the documents, '' for the ones with none, else the key
		 *
		 *	@return 	array											The text to put after AND ( '' for none) and the parameters
		 */
		private static function by( ?string $division ): array {

			return $division === null ? [ '', [] ] : [ ' AND d.division = :division', [ 'division' => $division ] ];
		}

		/**
		 *	The books at a glance: the open invoices - open or sent, not paid yet - and what they come to, what of them is overdue and since
		 *	when, the offers still waiting, what was paid this year and the drafts. What an open invoice comes to is what is still asked for of it: the credit notes that were finalised for it are taken off (Documents::OPEN),
		 *	and an invoice that was credited in full - it is cancelled then - is none
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$division			null for all the documents, '' for those without a division, else exactly that key (also one no division has any more)
		 *
		 *	@return 	array											count and gross (the open invoices); overdue_count, overdue_gross and overdue_oldest (the oldest due date, '' for none); offers_count and offers_gross
		 *																		(open or sent offers); paid_year, paid_count and paid_gross (invoices paid in the year now); drafts_count and drafts_last (the day of the newest draft, '' for none)
		 */
		public static function summary( array &$appData, ?string $division = null ): array {

			$today = Clock::today();
			[ $only, $given ] = self::by( $division );
			$open = Db::row( $appData, 'SELECT COUNT(*) AS n, COALESCE( SUM( '. Documents::OPEN. ' ), 0 ) AS gross FROM documents d WHERE d.category = \'invoice\' AND d.state IN ( \'open\', \'sent\' )'. $only, $given );
			$late = Db::row( $appData, 'SELECT COUNT(*) AS n, COALESCE( SUM( '. Documents::OPEN. ' ), 0 ) AS gross, MIN( d.due_date ) AS oldest FROM documents d WHERE d.category = \'invoice\' AND d.state IN ( \'open\', \'sent\' ) AND d.due_date IS NOT NULL AND d.due_date < :today'. $only, [ 'today' => $today ] + $given );
			$offers = Db::row( $appData, 'SELECT COUNT(*) AS n, COALESCE( SUM( d.gross ), 0 ) AS gross FROM documents d WHERE d.category = \'offer\' AND d.state IN ( \'open\', \'sent\' )'. $only, $given );
			$year = (string) Clock::year();
			$paid = Db::row( $appData, 'SELECT COUNT(*) AS n, COALESCE( SUM( d.gross ), 0 ) AS gross FROM documents d WHERE d.category = \'invoice\' AND d.state = \'paid\' AND SUBSTR( d.paid_at, 1, 4 ) = :year'. $only, [ 'year' => $year ] + $given );
			$drafts = Db::row( $appData, 'SELECT COUNT(*) AS n, MAX( d.date ) AS last FROM documents d WHERE d.state = \'draft\''. $only, $given );

			return [
				'count'          => (int) ( $open['n'] ?? 0 ),
				'gross'          => (int) ( $open['gross'] ?? 0 ),
				'overdue_count'  => (int) ( $late['n'] ?? 0 ),
				'overdue_gross'  => (int) ( $late['gross'] ?? 0 ),
				'overdue_oldest' => (string) ( $late['oldest'] ?? '' ),
				'offers_count'   => (int) ( $offers['n'] ?? 0 ),
				'offers_gross'   => (int) ( $offers['gross'] ?? 0 ),
				'paid_year'      => (int) $year,
				'paid_count'     => (int) ( $paid['n'] ?? 0 ),
				'paid_gross'     => (int) ( $paid['gross'] ?? 0 ),
				'drafts_count'   => (int) ( $drafts['n'] ?? 0 ),
				'drafts_last'    => (string) ( $drafts['last'] ?? '' ),
			];
		}

		/**
		 *	The figures of the first screen's block Zahlen, one query for each table. Months: the invoices and credit notes that are no drafts, by the month of their date,
		 *	for the month now and the eleven before it, the newest first and a month with nothing in it as a row of zeros - billed (the gross of the invoices less the gross of the
		 *	credit notes, which carry theirs as a negative sum, by the day of the document), paid (the gross of the invoices that were paid, by the day of the payment - the money came, though
		 *	a credit note may have taken the invoice back since) and open (what of the invoices that are open or sent is still asked for, the credit notes taken off, by the day of the document, as summary() and the list count them). Clients: the five that were billed most in the year now, by the same sum, the live name of the client. Offers: those of the year now that are no drafts, by what
		 *	became of them - accepted, declined, expired (open or sent past the day they are valid until) and open - with their number and their gross
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$today				Y-m-d; today where none is given
		 *	@param		string|null	$division			null for all the documents, '' for those without a division, else exactly that key (also one no division has any more)
		 *
		 *	@return 	array											year, months (month Y-m, billed, paid, open), clients (client_id, client_title, billed) and offers (accepted, declined, expired, open, each count and gross)
		 */
		public static function figures( array &$appData, ?string $today = null, ?string $division = null ): array {

			$today ??= Clock::today();
			[ $only, $given ] = self::by( $division );
			$first = new \DateTimeImmutable( substr( $today, 0, 7 ). '-01' );
			$months = [];

			for( $back = 0; $back < self::MONTHS; $back++ ) {
				$month = $first->modify( '-'. $back. ' months' )->format( 'Y-m' );
				$months[$month] = [ 'month' => $month, 'billed' => 0, 'paid' => 0, 'open' => 0 ];
			}

			$from = $first->modify( '-'. ( self::MONTHS - 1 ). ' months' )->format( 'Y-m-d' );
			$until = $first->modify( '+1 month' )->format( 'Y-m-d' );

			// One read: what was billed by the month of the document and what is open of it, and - as a second set of rows of the same read - what was paid by the month of the payment
			foreach( Db::rows( $appData, 'SELECT month, SUM( billed ) AS billed, SUM( paid ) AS paid, SUM( open ) AS open FROM (
					SELECT SUBSTR( d.date, 1, 7 ) AS month, d.gross AS billed, 0 AS paid, CASE WHEN d.category = \'invoice\' AND d.state IN ( \'open\', \'sent\' ) THEN '. Documents::OPEN. ' ELSE 0 END AS open
						FROM documents d WHERE d.category IN ( \'invoice\', \'credit\' ) AND d.state != \'draft\' AND d.date >= :from AND d.date < :until'. $only. '
					UNION ALL
					SELECT SUBSTR( d.paid_at, 1, 7 ) AS month, 0 AS billed, d.gross AS paid, 0 AS open
						FROM documents d WHERE d.category = \'invoice\' AND d.paid_at IS NOT NULL AND d.paid_at >= :from AND d.paid_at < :until'. $only. '
				) GROUP BY month', [ 'from' => $from, 'until' => $until ] + $given ) as $row ) {

				if( isset( $months[$row['month']] ) === false )
					continue;

				$months[$row['month']] = [ 'month' => $row['month'], 'billed' => (int) $row['billed'], 'paid' => (int) $row['paid'], 'open' => (int) $row['open'] ];
			}

			$year = substr( $today, 0, 4 );
			$clients = array_map( static fn( array $row ): array => [ 'client_id' => (int) $row['client_id'], 'client_title' => Clients::title( [ 'company' => $row['company'], 'name' => $row['name'], 'email' => $row['email'] ] ), 'billed' => (int) $row['billed'] ],
				Db::rows( $appData, 'SELECT d.client_id, c.company, c.name, c.email, SUM( d.gross ) AS billed FROM documents d JOIN clients c ON c.id = d.client_id
					WHERE d.category IN ( \'invoice\', \'credit\' ) AND d.state != \'draft\' AND d.date >= :from AND d.date < :until'. $only. ' GROUP BY d.client_id ORDER BY billed DESC, d.client_id LIMIT '. self::CLIENTS,
					[ 'from' => $year. '-01-01', 'until' => sprintf( '%04d', (int) $year + 1 ). '-01-01' ] + $given ) );

			$offers = [ 'accepted' => [ 'count' => 0, 'gross' => 0 ], 'declined' => [ 'count' => 0, 'gross' => 0 ], 'expired' => [ 'count' => 0, 'gross' => 0 ], 'open' => [ 'count' => 0, 'gross' => 0 ] ];

			foreach( Db::rows( $appData, 'SELECT CASE WHEN state = \'accepted\' THEN \'accepted\' WHEN state = \'declined\' THEN \'declined\' WHEN valid_until IS NOT NULL AND valid_until < :today THEN \'expired\' ELSE \'open\' END AS result, COUNT(*) AS n, SUM( gross ) AS gross
				FROM documents d WHERE d.category = \'offer\' AND d.state IN ( \'open\', \'sent\', \'accepted\', \'declined\' ) AND d.date >= :from AND d.date < :until'. $only. ' GROUP BY result',
				[ 'today' => $today, 'from' => $year. '-01-01', 'until' => sprintf( '%04d', (int) $year + 1 ). '-01-01' ] + $given ) as $row )
				$offers[$row['result']] = [ 'count' => (int) $row['n'], 'gross' => (int) $row['gross'] ];

			return [ 'year' => (int) $year, 'months' => array_values( $months ), 'clients' => $clients, 'offers' => $offers ];
		}

		/**
		 *	How many documents of a year have a PDF file in the books: the offers, invoices and credit notes that are no drafts and name one - what the ZIP of the year can hold at most
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$year
		 *
		 *	@return 	int
		 */
		public static function exportable( array &$appData, int $year ): int {

			return (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM documents WHERE category IN ( \'offer\', \'invoice\', \'credit\' ) AND state != \'draft\' AND pdf_path != \'\' AND date >= :from AND date < :until',
				[ 'from' => sprintf( '%04d', $year ). '-01-01', 'until' => sprintf( '%04d', $year + 1 ). '-01-01' ] )['n'] ?? 0 );
		}

		/**
		 *	The documents of a year that go to the accountant: the offers, invoices and credit notes that are no drafts (a contract, a privacy or an information document has no
		 *	number and no amount), the oldest first, by the day of their date; or - with ids - those of the ids that are such documents
		 *
		 *	@param		array 		&$appData
		 *	@param		int|null	$year					The year of the date; null with ids
		 *	@param		array 		$ids					The ids to take; none for the whole year
		 *
		 *	@return 	array											Each with id, category, number, date, client_title (as it was frozen into the document), net, vat, gross, state, paid_at (Y-m-d, '' for none), project (the id, '' for none), project_title, pdf_path, pdf_sha256, xml_path, xml_sha256 and division (the key the document holds, '' for none; also one no division has any more)
		 */
		public static function ledger( array &$appData, ?int $year, array $ids = [] ): array {

			$where = [ 'category IN ( \'offer\', \'invoice\', \'credit\' )', 'state != \'draft\'' ];
			$params = [];

			if( $year !== null ) {
				$where[] = 'date >= :from AND date < :until';
				$params = [ 'from' => sprintf( '%04d', $year ). '-01-01', 'until' => sprintf( '%04d', $year + 1 ). '-01-01' ];
			}

			if( $ids !== [] ) {

				$names = [];

				foreach( array_values( $ids ) as $at => $id ) {
					$names[] = ':id'. $at;
					$params['id'. $at] = (int) $id;
				}

				$where[] = 'id IN ( '. implode( ', ', $names ). ' )';
			}

			$titles = Projects::titles( $appData );

			return array_map( static function( array $row ) use ( $titles ): array {

				$frozen = json_decode( (string) $row['client_json'], true );

				return [
					'id'           => (int) $row['id'],
					'category'     => (string) $row['category'],
					'number'       => (string) ( $row['number'] ?? '' ),
					'date'         => (string) $row['date'],
					'client_title' => Clients::title( is_array( $frozen ) === true ? $frozen : [] ),
					'net'          => (int) $row['net'],
					'vat'          => (int) $row['vat'],
					'gross'        => (int) $row['gross'],
					'state'        => (string) $row['state'],
					'paid_at'      => substr( (string) ( $row['paid_at'] ?? '' ), 0, 10 ),
					'project'      => (string) $row['project'],
					'project_title' => (string) ( $titles[(string) $row['project']] ?? '' ),
					'pdf_path'     => (string) $row['pdf_path'],
					'pdf_sha256'   => (string) $row['pdf_sha256'],
					'xml_path'     => (string) ( $row['xml_path'] ?? '' ),
					'xml_sha256'   => (string) ( $row['xml_sha256'] ?? '' ),
					'division'     => (string) $row['division'],
				];
			}, Db::rows( $appData, 'SELECT id, category, number, date, client_json, net, vat, gross, state, paid_at, project, pdf_path, pdf_sha256, xml_path, xml_sha256, division FROM documents WHERE '. implode( ' AND ', $where ). ' ORDER BY date, number, id', $params ) );
		}

		/**
		 *	What needs the owner: the invoices that are overdue (the oldest due first) and the offers that run out within the next seven days. The portal adds what it knows of (the orders and the payments a customer reported, the offers a
		 *	customer declined, the clients that have no account), a package of files what it knows of, through the hook of the overview
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$division			null for all the documents, '' for those without a division, else exactly that key (also one no division has any more)
		 *
		 *	@return 	array											A list in that order; each has kind (overdue, sign, expiring), id (the document), client_id, client_title, number, title, date (the due date, the day the offer runs out), gross, open (what of an invoice is still asked for, the credit notes taken off; the gross of an offer) and reminded_at (the time of the last payment reminder, '' for none)
		 */
		public static function needs( array &$appData, ?string $division = null ): array {

			$today = Clock::today();
			[ $only, $given ] = self::by( $division );
			$until = Documents::addDays( $today, 7 );
			$rows = Db::rows( $appData, 'SELECT d.id, d.category, d.number, d.title, d.state, d.date, d.due_date, d.valid_until, d.gross, '. Documents::OPEN. ' AS open_gross, d.client_id, d.client_json, d.reminded_at, d.sign_id, d.sign_state, d.updated
				FROM documents d WHERE d.state IN ( \'open\', \'sent\' )'. $only. ' ORDER BY d.date, d.id', $given );
			$groups = [ 'overdue' => [], 'expiring' => [], 'sign' => [] ];
			$signing = Crm::featureOn( $appData, 'crm-portal' ) === true && Crm::featureOn( $appData, 'sign' ) === true;

			// What Sign says of a request at the time of the read, over the stored state (display only): a link that was looked at and a link that ran out are what waits for the owner
			if( $signing === true )
				$rows = Signing::live( $appData, $rows );

			foreach( $rows as $row ) {

				$frozen = json_decode( (string) $row['client_json'], true );
				$frozen = is_array( $frozen ) === true ? $frozen : [];
				$entry = [
					'kind' => '', 'id' => (int) $row['id'], 'client_id' => (int) $row['client_id'], 'client_title' => Clients::title( $frozen ), 'number' => (string) ( $row['number'] ?? '' ),
					'title' => (string) $row['title'], 'date' => '', 'gross' => (int) $row['gross'], 'open' => $row['category'] === 'invoice' ? (int) $row['open_gross'] : (int) $row['gross'], 'reminded_at' => (string) ( $row['reminded_at'] ?? '' ),
				];

				if( Documents::overdue( $row, $today ) === true )
					$groups['overdue'][] = [ 'kind' => 'overdue', 'date' => (string) $row['due_date'] ] + $entry;
				elseif( $row['category'] === 'offer' && is_string( $row['valid_until'] ) === true && $row['valid_until'] >= $today && $row['valid_until'] <= $until )
					$groups['expiring'][] = [ 'kind' => 'expiring', 'date' => $row['valid_until'] ] + $entry;
				elseif( $signing === true && in_array( $row['category'], Signing::SIGNABLE, true ) === true && in_array( $row['sign_state'], [ 'viewed', 'expired' ], true ) === true )
					$groups['sign'][] = [ 'kind' => 'sign', 'date' => substr( (string) $row['updated'], 0, 10 ), 'sign_state' => (string) $row['sign_state'] ] + $entry;
			}

			// The oldest due date first: it has waited longest
			usort( $groups['overdue'], static fn( array $a, array $b ): int => [ $a['date'], $a['id'] ] <=> [ $b['date'], $b['id'] ] );
			usort( $groups['expiring'], static fn( array $a, array $b ): int => [ $a['date'], $a['id'] ] <=> [ $b['date'], $b['id'] ] );

			return array_merge( $groups['overdue'], $groups['sign'], $groups['expiring'] );
		}

		/**
		 *	The documents of the latest dates, drafts among them
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$limit
		 *	@param		string|null	$division			null for all the documents, '' for those without a division, else exactly that key (also one no division has any more)
		 *
		 *	@return 	array											As list() has them, the newest first
		 */
		public static function recent( array &$appData, int $limit = 8, ?string $division = null ): array {

			return array_slice( Documents::list( $appData, $division === null ? [] : [ 'division' => $division ] ), 0, max( 0, $limit ) );
		}
	}
}

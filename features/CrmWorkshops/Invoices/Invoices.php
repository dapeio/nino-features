<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Invoices		The closing of an event: an invoice draft in the package crm-documents for each person who was there, and the fixing of the drafts. Who is invoiced is decided by the check-in (a confirmed or waiting
	 *							registration with attended_at), never by the sign-up; a person who did not come has no invoice, and an event with the price 0 has none for anybody - and is closed without any, with or without
	 *							crm-documents. Every call of crm-documents is made below Invoices::on(): where the package is off, an event with a price cannot be closed (the action answers 409 crm_documents_off) and the page of
	 *							the owner draws no column and no button for the invoices.
	 *
	 *							One draft for each person: the client of the registration, one line "<title of the event>, <day>" (the word /feature/crm-workshops/invoice/line in the main language of the site) of quantity 1 whose
	 *							net price makes the price of the event the final amount of the invoice (net(): a price that is no sum of a net and its tax in the rate of the project makes no draft), today as the date, the days of
	 *							the event as the days of the service, no project of the invoice (the division of the project of the event is its division, as an input of its own). The registration keeps the id of the draft (workshop_registrations.document_id, one registration for each document).
	 *
	 *							THE ORDERS A DRAFT IS MADE IN. The draft is made by Documents::add() with the mark crm-workshops:<uid of the registration>, in a transaction of crm-documents, and the id is written into the registration
	 *							afterwards by one statement that names what it expects (the person is still there, and still has no document or the one that was missing) - the two are never in one transaction: add() opens its own,
	 *							which cannot be nested. The orders that can happen: (1) two requests for one person at the same time - the transaction of add() that inserts is the one that decides: the second finds the draft of the
	 *							first (replayed), and its statement finds the id there already (kept); one draft; (2) a process that ends between add() and the statement leaves a draft that no registration names and that carries the
	 *							mark: the next call of add() with the mark answers that draft (adopted), and one draft; (3) the owner deletes the draft in the CRM: the registration names a document that is not there, the person is
	 *							missing, and the next closing makes the draft anew, the mark being free; (4) the owner fixes the draft of the mark before the id was written: add() answers fixed and no id, and nothing is made - the
	 *							person stays missing with the code fixed beside it (a wish to crm-documents is that the answer carries the id); (5) the client is deleted or the test phase runs between the two: the draft goes with
	 *							the step of crm-documents, the registration with ours, and the statement writes no row - the answer says gone, never a row for what is not there; (6) the tick is taken back between the two: the
	 *							statement writes no row, the draft stays, found by its mark when the person is ticked off once more.
	 *
	 *							The closing goes in portions like the messages: PORTION drafts a request, or BUDGET seconds, and the card goes on ("go on closing") until nobody who was there lacks a draft - then the event is closed.
	 *							A person who cannot get a draft (no client, a client who is not active, an address that is not complete) is a reason in the card and keeps the event from closing; the owner puts it right in the
	 *							CRM, or takes the check-in of the person back. A person who is ticked off after the event is closed lacks a draft, and the card says so.
	 *
	 *							Fixing the drafts (fix()) is the finalise of crm-documents, one draft after the other: it numbers the draft, freezes the client into it and writes its PDF in a transaction of its own, so a draft it
	 *							refuses stays a draft with the code of the refusal beside it (workshop_registrations.document_refused) and the others go through. The person is looked at before the call and not inside it: a tick
	 *							that is taken back in between leaves a fixed invoice for a person who is not there (the group kept), which is true. Nothing is released to the portal and no mail goes out; the package never sets
	 *							the year a document is dated in as closed - a draft of December that is fixed in January is refused with year:<year> and the owner decides in the documents.
	 *
	 *	@package						Dape/Nino
	 */
	class Invoices {

		/**	The kind of the line of the logbook that a draft leaves with the client	*/
		public const string KIND = 'invoice-draft';

		/**	The most drafts or fixings one request makes, and the seconds it works at most	*/
		public const int PORTION = 25;
		public const int BUDGET = 15;

		/**	The keys of the app data that set the portion and the budget of a request, and the steps a test stops at (a callable told the uid of the registration - and for the first the id of the draft -, between the draft and the id written, and between the list of the drafts to fix and the fixing): a test sets them, nothing else does	*/
		public const string PORTION_KEY = './crm-workshops/invoice/portion';
		public const string BUDGET_KEY = './crm-workshops/invoice/budget';
		public const string HOLD_KEY = './crm-workshops/invoice/after-document';
		public const string BEFORE_FIX_KEY = './crm-workshops/invoice/before-fix';

		/**	The word of the line of the invoice, in the texts of the project	*/
		public const string WORD = '/feature/crm-workshops/invoice/line';

		/**	The states of the events that have invoices: a draft or a cancelled one has none	*/
		public const array STATES = [ 'open', 'full', 'closed' ];

		/**	The code of the refusal that says the draft of a person was fixed before its id was written: the person has no draft here and none is made	*/
		public const string FIXED = 'fixed';

		/**
		 *	Whether the invoices are on: the package crm-documents is
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function on( array &$appData ): bool {

			return \Nino\Modules\Crm::featureOn( $appData, 'crm-documents' ) === true;
		}

		/**
		 *	Whether the event has begun: the instant of its begin is before the clock of the site
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	bool
		 */
		public static function begun( array &$appData, array $event ): bool {

			$begin = $event['starts_at'] === null ? null : Rules::instant( (string) $event['starts_at'], (string) $event['timezone'] );

			return $begin !== null && $begin < \Nino\Modules\CrmWorkshops::clock( $appData );
		}

		/**
		 *	Why no draft can be made at all, whoever the person is
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	string										'' where drafts can be made (and for a free event, which has none); else documents (the package is off), pdf, template, inputs, tax, price (no net makes the price the final amount) or word
		 */
		public static function setup( array &$appData, array $event ): string {

			if( (int) $event['price_cents'] === 0 )
				return '';

			if( self::on( $appData ) === false )
				return 'documents';

			if( \Nino\Modules\Crm::featureOn( $appData, 'pdf' ) === false )
				return 'pdf';

			$template = \Nino\Modules\CrmDocuments\Documents::template( $appData, 'invoice', 0, self::divisionOf( $appData, $event ) );

			if( $template === '' )
				return 'template';

			foreach( \Nino\Modules\Pdf::inputs( $appData, $template ) as $input )
				if( $input['required'] === true )
					return 'inputs';

			if( self::rate( $appData ) === null )
				return 'tax';

			if( self::net( $appData, (int) $event['price_cents'] ) === null )
				return 'price';

			return self::line( $appData, $event ) === '' ? 'word' : '';
		}

		/**
		 *	The rate an invoice of the package counts with: 0 where the project is a small business, else the first of the rates the project lists (what a new line of the surface starts with) - and none where that is
		 *	0, since an invoice with "plus 0 % tax" under regular taxation is a statement the owner has not made. Asked below on() only: the setting is the package's of crm-documents
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int|null									Hundredths of a percent; null where the list has none above 0 under regular taxation
		 */
		public static function rate( array &$appData ): ?int {

			if( \Nino\Modules\Crm\Settings::get( $appData, 'vat_mode' ) === 'small_business' )
				return 0;

			$first = \Nino\Modules\CrmDocuments\Rules::rates( $appData )[0] ?? 0;

			return $first > 0 ? $first : null;
		}

		/**
		 *	The net price of the one line of an invoice whose final amount is a price: crm-documents counts net and adds the tax of the rate, so the net is the price less its tax, found by asking its own arithmetic
		 *	about the cents around it. Some final amounts are no sum of a net and its tax in a rate (at 19 % a net of 84,02 makes 99,98 and one of 84,03 makes 100,00: there is no net for 99,99)
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$price				The final price, in cents
		 *
		 *	@return 	int|null									The net, in cents; null where no net makes that final amount
		 */
		public static function net( array &$appData, int $price ): ?int {

			$rate = self::rate( $appData );

			if( $rate === null || $price < 1 )
				return null;

			$mode = (string) \Nino\Modules\Crm\Settings::get( $appData, 'vat_mode' );
			$first = intdiv( $price * 10000 + intdiv( 10000 + $rate, 2 ), 10000 + $rate );

			for( $net = max( 1, $first - 2 ); $net <= $first + 2; $net++ )
				if( \Nino\Modules\CrmDocuments\Money::totals( [ [ 'qty' => 1000, 'price_net' => $net, 'vat_rate' => $rate ] ], $mode )['gross'] === $price )
					return $net;

			return null;
		}

		/**
		 *	The text of the line of the invoice: the word in the main language of the site with the title and the day of the event, without what an invoice cannot print
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	string										'' where the word has no text
		 */
		public static function line( array &$appData, array $event ): string {

			$native = \Nino\Locales::getNativeLocale( $appData );
			$word = \Nino\Html::getFills( $appData, $native )['[['. self::WORD. ']]'] ?? null;

			if( is_string( $word ) === false || trim( $word ) === '' )
				return '';

			// One pass over the word: a place for a value in the title of the event is a letter of the title
			return Persons::plain( strtr( $word, [ '{title}' => (string) $event['title'], '{date}' => Display::day( (string) $event['starts_at'], (string) $event['timezone'], $native ) ] ), 200 );
		}

		/**
		 *	The line of the internal note and the mark by which a draft is found: the same for the same registration and no other
		 *
		 *	@param		string		$uid					The registration
		 *
		 *	@return 	string
		 */
		public static function mark( string $uid ): string {

			return 'crm-workshops:'. $uid;
		}

		/**
		 *	Invoices by their ids, as much of each as the card shows
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$ids
		 *
		 *	@return 	array											id => category, state, number, gross, client (the number of the client), client_title and credit (the number of the first credit note that names it, '')
		 */
		public static function documents( array &$appData, array $ids ): array {

			$found = [];

			if( self::on( $appData ) === false )
				return $found;

			foreach( array_values( array_unique( array_filter( array_map( 'intval', $ids ), static fn( int $id ): bool => $id > 0 ) ) ) as $id ) {

				$document = \Nino\Modules\CrmDocuments\Documents::get( $appData, $id );

				if( $document === null )
					continue;

				$client = is_array( $document['client'] ?? null ) === true ? $document['client'] : [];
				$credit = '';

				foreach( $document['children'] as $child )
					if( $child['category'] === 'credit' && $child['number'] !== '' ) {
						$credit = $child['number'];
						break;
					}

				$found[$id] = [
					'category' => (string) $document['category'], 'state' => (string) $document['state'], 'number' => (string) $document['number'], 'gross' => (int) $document['gross'],
					'client' => (string) ( $client['number'] ?? '' ), 'client_title' => \Nino\Modules\Crm\Clients::title( $client ), 'credit' => $credit,
				];
			}

			return $found;
		}

		/**
		 *	How the invoices of an event stand: the people who were there with their state, the people who were not, and the people whose draft stays although their check-in was taken back. Nothing is written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array											uid, state, price_cents, documents (whether crm-documents is on: where it is not, the people carry no state), begun, setup, counts, sum, drafts, drafts_sum and people (id, name, group, stand - ready, blocked, missing, draft, fixed, cancelled or free -, why, refused, number, amount, document - the id, 0 for none -, to - the client the owner made a draft out to, where it is another one - and credit)
		 */
		public static function standing( array &$appData, array $event ): array {

			$price = (int) $event['price_cents'];
			$documentsOn = self::on( $appData );
			$setup = self::setup( $appData, $event );
			$begun = self::begun( $appData, $event );
			$rows = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT * FROM workshop_registrations WHERE event_id = :event AND ( state IN ( \'confirmed\', \'waiting\' ) OR document_id IS NOT NULL ) ORDER BY id', [ 'event' => $event['id'] ] );
			$documents = self::documents( $appData, array_column( $rows, 'document_id' ) );
			$clients = [];
			$people = [];
			$counts = [ 'there' => 0, 'absent' => 0, 'ready' => 0, 'blocked' => 0, 'draft' => 0, 'fixed' => 0, 'cancelled' => 0, 'missing' => 0, 'kept' => 0, 'free' => 0 ];
			$sum = 0;
			$drafts = 0;
			$draftsSum = 0;

			foreach( $rows as $row ) {

				$client = null;

				if( $row['client_id'] !== null ) {
					$clients[(int) $row['client_id']] ??= Persons::byId( $appData, (int) $row['client_id'] );
					$client = $clients[(int) $row['client_id']];
				}

				$name = trim( (string) $row['name'] ) !== '' ? (string) $row['name'] : ( $client === null ? '' : (string) $client['title'] );
				$there = in_array( $row['state'], [ 'confirmed', 'waiting' ], true ) === true && $row['attended_at'] !== null;
				$document = $row['document_id'] === null ? null : ( $documents[(int) $row['document_id']] ?? null );

				// A document the registration names and crm-documents still has is the invoice of the person, whoever the owner made it out to (ids are never given twice); one that is no invoice is none
				if( $document !== null && $document['category'] !== 'invoice' )
					$document = null;

				$person = [ 'id' => $row['uid'], 'name' => $name !== '' ? $name : (string) $row['email'], 'group' => 'there', 'stand' => '', 'why' => '', 'refused' => '', 'number' => '', 'amount' => 0, 'document' => 0, 'to' => '', 'credit' => '' ];

				if( $document !== null ) {

					$stand = $document['state'] === 'draft' ? 'draft' : ( $document['state'] === 'cancelled' ? 'cancelled' : 'fixed' );
					$person['stand'] = $stand;
					$person['number'] = $document['number'];
					$person['amount'] = $document['gross'];
					$person['document'] = (int) $row['document_id'];
					$person['to'] = $client !== null && $document['client'] !== $client['number'] ? $document['client_title'] : '';
					$person['credit'] = $document['credit'];
					$person['refused'] = $stand === 'draft' ? (string) ( $row['document_refused'] ?? '' ) : '';

					if( $there === false ) {
						$person['group'] = 'kept';
						$counts['kept']++;
					}
					else {
						$counts['there']++;
						$counts[$stand]++;

						// Only a draft of a person who was there is fixed, and only that is counted for it
						$drafts += $stand === 'draft' ? 1 : 0;
						$draftsSum += $stand === 'draft' ? $document['gross'] : 0;
					}

					$people[] = $person;
					continue;
				}

				if( $there === false ) {

					// Somebody who was confirmed and did not come - once the event has begun; a person on the waiting list who did not come is not counted among them
					if( $row['state'] === 'confirmed' && $begun === true ) {
						$person['group'] = 'absent';
						$counts['absent']++;
						$people[] = $person;
					}

					continue;
				}

				$counts['there']++;

				if( $price === 0 ) {
					$person['stand'] = 'free';
					$counts['free']++;
					$people[] = $person;
					continue;
				}

				// Where crm-documents is off nothing is known of a document: the person is one who was there and nothing more is said
				if( $documentsOn === false ) {
					$people[] = $person;
					continue;
				}

				$why = $client === null ? 'client' : ( $client['active'] === false ? 'inactive' : ( $client['ready'] === false ? 'unready' : '' ) );
				$refused = (string) ( $row['document_refused'] ?? '' );

				// A draft the registration names and crm-documents does not have (anymore) is missing, and so is a person whose draft was fixed before its id was written; a person who has no draft is to get one, or cannot, and the reason says why
				$person['stand'] = $row['document_id'] !== null || $refused === self::FIXED ? 'missing' : ( $why === '' ? 'ready' : 'blocked' );
				$person['why'] = $why;
				$person['refused'] = $refused;
				$counts[$person['stand']]++;
				$sum += $why === '' && $refused !== self::FIXED ? $price : 0;

				$people[] = $person;
			}

			usort( $people, static fn( array $a, array $b ): int => [ $a['group'] === 'there' ? 0 : ( $a['group'] === 'kept' ? 1 : 2 ), mb_strtolower( $a['name'] ), $a['id'] ] <=> [ $b['group'] === 'there' ? 0 : ( $b['group'] === 'kept' ? 1 : 2 ), mb_strtolower( $b['name'] ), $b['id'] ] );

			return [
				'uid'         => $event['uid'],
				'state'       => $event['state'],
				'price_cents' => $price,
				'documents'   => $documentsOn,
				'begun'       => $begun,
				'setup'       => $setup,
				'counts'      => $counts,
				'sum'         => $sum,
				'drafts'      => $drafts,
				'drafts_sum'  => $draftsSum,
				'people'      => $people,
			];
		}

		/**
		 *	The people who lack a draft and can have one
		 *
		 *	@param		array 		$standing			As standing() has it
		 *
		 *	@return 	array											The ids (uids of the registrations), in the order of the list
		 */
		public static function wanted( array $standing ): array {

			return array_column( array_filter( $standing['people'], static fn( array $person ): bool => $person['group'] === 'there' && in_array( $person['stand'], [ 'ready', 'missing' ], true ) === true && $person['why'] === '' && $person['refused'] !== self::FIXED ), 'id' );
		}

		/**
		 *	Whether anybody who was there lacks a draft, one who cannot get it included
		 *
		 *	@param		array 		$standing
		 *
		 *	@return 	bool
		 */
		public static function lacking( array $standing ): bool {

			return array_filter( $standing['people'], static fn( array $person ): bool => $person['group'] === 'there' && in_array( $person['stand'], [ 'ready', 'blocked', 'missing' ], true ) === true ) !== [];
		}

		/**
		 *	Make the drafts that are lacking, a portion of them, and close the event when nobody lacks one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		string		$by						The account
		 *	@param		int				$now
		 *	@param		array|null	$only					The registrations the owner was asked about: no other person gets a draft
		 *
		 *	@return 	array											made, adopted, refused (this portion), stopped ('' where the portion reached the end, portion, budget) and closed (whether this call closed the event)
		 */
		public static function make( array &$appData, array $event, string $by, int $now, ?array $only = null ): array {

			$portion = is_int( $appData[self::PORTION_KEY] ?? null ) === true ? $appData[self::PORTION_KEY] : self::PORTION;
			$budget = is_int( $appData[self::BUDGET_KEY] ?? null ) === true || is_float( $appData[self::BUDGET_KEY] ?? null ) === true ? (float) $appData[self::BUDGET_KEY] : (float) self::BUDGET;
			$started = hrtime( true );
			$done = [ 'made' => 0, 'adopted' => 0, 'refused' => 0, 'stopped' => '', 'closed' => false ];

			foreach( array_values( array_filter( self::wanted( self::standing( $appData, (array) Store::get( $appData, (string) $event['uid'] ) ) ), static fn( string $uid ): bool => $only === null || in_array( $uid, $only, true ) === true ) ) as $uid ) {

				if( $done['made'] + $done['adopted'] + $done['refused'] >= $portion ) {
					$done['stopped'] = 'portion';
					break;
				}

				if( ( hrtime( true ) - $started ) / 1e9 >= $budget ) {
					$done['stopped'] = 'budget';
					break;
				}

				$outcome = self::one( $appData, $event, $uid, $by, $now );

				if( in_array( $outcome, [ 'made', 'adopted', 'refused' ], true ) === true )
					$done[$outcome]++;
			}

			// The event is closed when nobody who was there lacks a draft - and a person whom crm-documents refused is one who lacks it. A state that was seen is moved from, so that two requests close it once
			$fresh = (array) Store::get( $appData, (string) $event['uid'] );

			if( $done['stopped'] === '' && in_array( $fresh['state'], [ 'open', 'full' ], true ) === true && self::lacking( self::standing( $appData, $fresh ) ) === false )
				$done['closed'] = Store::move( $appData, (string) $fresh['uid'], (string) $fresh['state'], 'closed' );

			return $done;
		}

		/**
		 *	The division an invoice of the event is booked in: the division of the project of the event, the key as the project holds it (also one whose element is gone, and '' for none)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	string|null								null where the event has no project or the project is gone: the invoice then takes the default of the person's client
		 */
		private static function divisionOf( array &$appData, array $event ): ?string {

			$id = $event['project'] ?? null;

			if( is_string( $id ) === false || $id === '' || \Nino\Modules\Crm\Projects::get( $appData, $id ) === null )
				return null;

			return \Nino\Modules\Crm\Projects::state( $appData, $id )['division'];
		}

		/**
		 *	The draft of one person: found, adopted or made, and written down as the person's (see the orders in the description of the class). Nothing here opens a transaction: add() has its own
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		string		$uid					The registration
		 *	@param		string		$by
		 *	@param		int				$now
		 *
		 *	@return 	string										made, adopted, kept (the person has a draft already), refused (crm-documents did not make one) or gone (the person is not there any more, or cannot have one)
		 */
		private static function one( array &$appData, array $event, string $uid, string $by, int $now ): string {

			$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_registrations WHERE uid = :uid AND event_id = :event', [ 'uid' => $uid, 'event' => $event['id'] ] );
			$fresh = (array) Store::get( $appData, (string) $event['uid'] );

			if( $row === null || in_array( $row['state'], [ 'confirmed', 'waiting' ], true ) === false || $row['attended_at'] === null || in_array( $fresh['state'] ?? '', self::STATES, true ) === false || self::on( $appData ) === false )
				return 'gone';

			$client = $row['client_id'] === null ? null : Persons::byId( $appData, (int) $row['client_id'] );
			$price = (int) $fresh['price_cents'];
			$net = $price === 0 ? null : self::net( $appData, $price );

			if( $client === null || $client['active'] === false || $client['ready'] === false || $net === null || $price === 0 )
				return 'gone';

			// An invoice the registration names and crm-documents still has - whoever it is made out to - is the person's: they have one
			if( $row['document_id'] !== null ) {

				$have = self::documents( $appData, [ (int) $row['document_id'] ] )[(int) $row['document_id']] ?? null;

				if( $have !== null && $have['category'] === 'invoice' )
					return 'kept';
			}

			$line = self::line( $appData, $fresh );
			$rate = self::rate( $appData );

			if( $line === '' || $rate === null )
				return 'gone';

			$from = substr( (string) $fresh['starts_at'], 0, 10 );
			$to = $fresh['ends_at'] !== null && substr( (string) $fresh['ends_at'], 0, 10 ) > $from ? substr( (string) $fresh['ends_at'], 0, 10 ) : $from;
			$replayed = false;

			try {
				$division = self::divisionOf( $appData, $fresh );
				$made = \Nino\Modules\CrmDocuments\Documents::add( $appData, 'invoice', (int) $client['id'], ( $division === null ? [] : [ 'division' => $division, 'division_keeps' => [ $division ] ] ) + [
					'template_key' => \Nino\Modules\CrmDocuments\Documents::template( $appData, 'invoice', (int) $client['id'], $division ), 'period_from' => $from, 'period_to' => $to,
					'notes' => sprintf( \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.invoice.note' ), Persons::plain( (string) $fresh['title'], 200 ) ),
					'lines' => [ [ 'title' => $line, 'unit_code' => 'H87', 'qty' => 1000, 'price' => $net, 'vat_rate' => $rate ] ],
				], self::mark( (string) $row['uid'] ), $replayed );
			}
			catch( \PDOException $e ) {

				// The client was deleted between the look at it and the insert (the file refuses a document of a client that is not there, and crm-documents has rolled its transaction back): the person has nobody to be made out to at that moment
				if( Persons::byId( $appData, (int) $client['id'] ) === null )
					return 'gone';

				throw $e;
			}

			// A refusal is written beside the person, where the registration is still the one that was read and still has no document
			if( is_string( $made ) === true ) {

				\Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_registrations SET document_refused = :code, updated_at = :now WHERE id = :id AND document_id IS NULL AND attended_at IS NOT NULL', [ 'code' => mb_substr( $made, 0, 100 ), 'now' => $now, 'id' => $row['id'] ] );

				// A draft that is fixed already is no refusal to try a second time: the invoice is there, in the documents, and no registration names it
				if( $made !== self::FIXED )
					trigger_error( 'Workshops: crm-documents made no invoice draft for the sign-up '. (string) $row['uid']. ' ('. $made. ')', E_USER_WARNING );

				return 'refused';
			}

			$id = (int) $made['id'];

			if( is_callable( $appData[self::HOLD_KEY] ?? null ) === true )
				$appData[self::HOLD_KEY]( (string) $row['uid'], $id );

			// One statement that names what it expects: the person is still there and has no document, or the one that was missing. A row that is not written leaves the draft, found by its mark - nothing is made a second time
			$written = \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_registrations SET document_id = :document, document_refused = NULL, updated_at = :now
				WHERE id = :id AND state IN ( \'confirmed\', \'waiting\' ) AND attended_at IS NOT NULL AND ( document_id IS NULL OR document_id = :old )', [ 'document' => $id, 'now' => $now, 'id' => $row['id'], 'old' => $row['document_id'] ?? 0 ] );

			if( $written === 0 ) {

				// The other request of the same moment wrote the id of the same draft: the person has it
				$named = \Nino\Modules\Crm\Db::row( $appData, 'SELECT document_id FROM workshop_registrations WHERE id = :id', [ 'id' => $row['id'] ] );

				return $named !== null && $named['document_id'] !== null && (int) $named['document_id'] === $id ? 'kept' : 'gone';
			}

			// The line of the logbook comes after the id: a draft that was adopted after a process died has its line already where that process got as far as writing it
			if( self::logged( $appData, (string) $row['uid'], $id ) === false )
				Journal::say( $appData, 'invoice-draft', $fresh, $row, $by, null, [ 'document' => (string) $id ] );

			return $replayed === true ? 'adopted' : 'made';
		}

		/**
		 *	Whether the package has written the line of a draft for a sign-up already
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid					The registration
		 *	@param		int				$document
		 *
		 *	@return 	bool
		 */
		private static function logged( array &$appData, string $uid, int $document ): bool {

			foreach( \Nino\Modules\Crm\Logbook::find( $appData, \Nino\Modules\CrmWorkshops::KEY, self::KIND, [ 'ref' => $uid ], \Nino\Modules\Crm\Logbook::MOST ) as $entry )
				if( (string) ( $entry['data']['document'] ?? '' ) === (string) $document )
					return true;

			return false;
		}

		/**
		 *	Fix the drafts of an event, a portion of them: the finalise of crm-documents, one after the other, each after a look at the person (still there, still naming this draft). Only a draft of a person who was
		 *	there is fixed: a person whose tick was taken back or who cancelled keeps a draft that stays one. The drafts nobody tried go first; when only drafts that were refused are left they are tried once more (the
		 *	owner may have put the cause right). The look and the call are two steps (the call has its transaction): the orders are in the description of the class
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array|null	$only					The registrations the owner was asked about: no other draft is fixed
		 *
		 *	@return 	array											fixed, refused (this portion), stopped ('' where the portion reached the end, portion, budget)
		 */
		public static function fix( array &$appData, array $event, ?array $only = null ): array {

			$portion = is_int( $appData[self::PORTION_KEY] ?? null ) === true ? $appData[self::PORTION_KEY] : self::PORTION;
			$budget = is_int( $appData[self::BUDGET_KEY] ?? null ) === true || is_float( $appData[self::BUDGET_KEY] ?? null ) === true ? (float) $appData[self::BUDGET_KEY] : (float) self::BUDGET;
			$started = hrtime( true );
			$done = [ 'fixed' => 0, 'refused' => 0, 'stopped' => '' ];

			if( self::on( $appData ) === false )
				return $done;

			$drafts = array_values( array_filter( self::drafts( $appData, $event ), static fn( array $draft ): bool => $only === null || in_array( $draft['id'], $only, true ) === true ) );
			$untried = array_values( array_filter( $drafts, static fn( array $draft ): bool => $draft['refused'] === '' ) );

			foreach( $untried === [] ? $drafts : $untried as $draft ) {

				if( $done['fixed'] + $done['refused'] >= $portion ) {
					$done['stopped'] = 'portion';
					break;
				}

				if( ( hrtime( true ) - $started ) / 1e9 >= $budget ) {
					$done['stopped'] = 'budget';
					break;
				}

				// A test stops here, between the list that was read and the look at the person: a callable told the uid of the registration
				if( is_callable( $appData[self::BEFORE_FIX_KEY] ?? null ) === true )
					$appData[self::BEFORE_FIX_KEY]( $draft['id'] );

				$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT * FROM workshop_registrations WHERE id = :id', [ 'id' => $draft['row'] ] );

				// Looked at a second time: the tick may have been taken back, the sign-up cancelled, the draft given to another reference
				if( $row === null || in_array( $row['state'], [ 'confirmed', 'waiting' ], true ) === false || $row['attended_at'] === null || (int) $row['document_id'] !== $draft['document'] )
					continue;

				$fixed = \Nino\Modules\CrmDocuments\Finalise::finalise( $appData, $draft['document'] );

				// A draft that another request fixed meanwhile is fixed
				if( is_array( $fixed ) === true || $fixed === 'fixed' ) {
					\Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_registrations SET document_refused = NULL WHERE id = :id AND document_id = :document', [ 'id' => $draft['row'], 'document' => $draft['document'] ] );
					$done['fixed'] += is_array( $fixed ) === true ? 1 : 0;
					continue;
				}

				\Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_registrations SET document_refused = :code WHERE id = :id AND document_id = :document', [ 'code' => mb_substr( $fixed, 0, 100 ), 'id' => $draft['row'], 'document' => $draft['document'] ] );
				$done['refused']++;
			}

			return $done;
		}

		/**
		 *	The drafts of the people who were there, in the order of the registrations: the ones the closing fixes. A draft of a person who was not there (the tick taken back, the sign-up cancelled) is not among them
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array											id (the uid of the registration), row, document and refused (the code of the last refusal, '' for none)
		 */
		public static function drafts( array &$appData, array $event ): array {

			$rows = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT id, uid, document_id, document_refused FROM workshop_registrations WHERE event_id = :event AND document_id IS NOT NULL AND state IN ( \'confirmed\', \'waiting\' ) AND attended_at IS NOT NULL ORDER BY id', [ 'event' => $event['id'] ] );
			$documents = self::documents( $appData, array_column( $rows, 'document_id' ) );
			$drafts = [];

			foreach( $rows as $row ) {

				$document = $documents[(int) $row['document_id']] ?? null;

				if( $document !== null && $document['state'] === 'draft' && $document['category'] === 'invoice' )
					$drafts[] = [ 'id' => (string) $row['uid'], 'row' => (int) $row['id'], 'document' => (int) $row['document_id'], 'refused' => (string) ( $row['document_refused'] ?? '' ) ];
			}

			return $drafts;
		}

		/**
		 *	The state of the invoice of a registration, for the check-in that takes a person's tick back: the draft stays
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$registration
		 *
		 *	@return 	string										'' for none, draft or fixed
		 */
		public static function kept( array &$appData, array $registration ): string {

			if( $registration['document_id'] === null )
				return '';

			$document = self::documents( $appData, [ (int) $registration['document_id'] ] )[(int) $registration['document_id']] ?? null;

			if( $document === null || $document['category'] !== 'invoice' )
				return '';

			return $document['state'] === 'draft' ? 'draft' : 'fixed';
		}
	}
}

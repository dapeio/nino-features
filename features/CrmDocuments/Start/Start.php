<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\CrmPortal\Fresh;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Start		What the package says in the places of the portal that are not its own page: the card, the figure and the news of the start page, the count beside each project, what waits in a project, the sentence where an offer holds the files of a project back, the button to the documents of a project, and the tab of the documents of a project. Every
	 *							answer is made of Customer::visible(), so that what is counted and listed is what the page of the documents shows, and no more.
	 *
	 *	@package						Dape/Nino
	 */
	class Start {

		public const string KEY = 'documents';

		/**
		 *	The documents that ask something of the customer: an offer to answer, an invoice to pay
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$project			'' for all projects
		 *
		 *	@return 	array
		 */
		public static function waiting( array &$appData, array $client, string $project = '' ): array {

			return array_values( array_filter( Customer::visible( $appData, $client ), static fn( array $document ): bool => ( $project === '' || $document['project'] === $project ) && Page::needsAction( $document ) === true ) );
		}

		/**
		 *	'gather' of the start page: what the card and the figure read once
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	array
		 */
		public static function load( array &$appData, array $client, ?array $project ): array {

			return self::waiting( $appData, $client );
		}

		private static function row( array &$appData, array $document, bool $fresh ): array {

			$sign = (string) ( $document['sign_waiting'] ?? '' );
			$word = $sign !== '' ? 'card/row-sign' : ( $document['category'] === 'offer' ? 'card/row-offer' : ( Page::stateOf( $document ) === 'overdue' ? 'card/row-overdue' : 'card/row-invoice' ) );

			return [
				'title'     => $document['title'] !== '' ? $document['title'] : ( $document['number'] !== '' ? $document['number'] : View::plain( $appData, Notify::WORDS. 'portal-category/'. $document['category'] ) ),
				'href'      => $sign !== '' ? Signing::href( $appData, $sign ) : View::address( $appData, Page::URI, '?document='. $document['id']. '#document-'. $document['id'] ),
				'meta'      => '',
				'extra'     => View::plain( $appData, Notify::WORDS. $word ),
				'pill'      => '',
				'important' => $document['category'] === 'invoice' && Page::stateOf( $document ) === 'overdue',
				'new'       => $fresh,
			];
		}

		/**
		 *	'card' of the start page: the documents that wait for the customer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	string										'' where nothing waits
		 */
		public static function card( array &$appData, array &$context ): string {

			$waiting = is_array( $context['packages'][self::KEY] ?? null ) === true ? $context['packages'][self::KEY] : self::waiting( $appData, $context['client'] );
			$rows = [];

			foreach( array_slice( $waiting, 0, \Nino\Modules\CrmPortal\Start::ROWS ) as $document ) {

				$row = self::row( $appData, $document, Fresh::isNew( $appData, (string) $document['released_at'] ) );

				if( $row['href'] !== '' )
					$rows[] = \Nino\Modules\CrmPortal\Start::row( $appData, $row );
			}

			if( $rows === [] )
				return '';

			return View::draw( $appData, 'start-list', [ '[[rows]]' => implode( "\n\t\t\t\t", $rows ) ], [], Page::DIRECTORY );
		}

		/**
		 *	'tile' of the start page: how many documents wait
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null								href, value and sub; null where nothing waits or the portal has no page for them
		 */
		public static function tile( array &$appData, array &$context ): ?array {

			$waiting = is_array( $context['packages'][self::KEY] ?? null ) === true ? $context['packages'][self::KEY] : self::waiting( $appData, $context['client'] );
			$href = View::address( $appData, Page::URI );

			if( $waiting === [] || $href === '' )
				return null;

			return [ 'href' => $href, 'value' => (string) count( $waiting ), 'sub' => View::plain( $appData, '/feature/crm-documents/tile/waiting-'. ( count( $waiting ) === 1 ? 'one' : 'many' ), [ '{count}' => (string) count( $waiting ) ] ) ];
		}

		/**
		 *	'fresh': the documents released since the last visit
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	int
		 */
		public static function fresh( array &$appData, array $client ): int {

			if( Fresh::since( $appData ) === null )
				return 0;

			$count = 0;

			foreach( Customer::visible( $appData, $client ) as $document )
				$count += Fresh::isNew( $appData, (string) $document['released_at'] ) === true ? 1 : 0;

			return $count;
		}

		/**
		 *	'fresh': where the news lead to
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string										A path of the portal
		 */
		public static function href( array &$appData, array $client ): string {

			return View::address( $appData, Page::URI );
		}

		/**
		 *	'pill': how many documents each project has for the customer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array											The id of the project => count and last
		 */
		public static function counts( array &$appData, array $client ): array {

			$counts = [];

			foreach( Customer::visible( $appData, $client ) as $document ) {

				if( $document['project'] === '' )
					continue;

				// The key is a text with a letter in front while it is counted: a numeric id is an integer once it is a key of an array
				$key = 'p'. $document['project'];
				$counts[$key] = [ 'project' => $document['project'], 'count' => ( $counts[$key]['count'] ?? 0 ) + 1, 'last' => max( $counts[$key]['last'] ?? '', $document['date'] ) ];
			}

			$found = [];

			foreach( $counts as $entry )
				$found[(string) $entry['project']] = [ 'count' => $entry['count'], 'last' => $entry['last'] ];

			return $found;
		}

		/**
		 *	'need': what the customer has to do in a project
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function items( array &$appData, array $client, array $project, array &$context ): string {

			$rows = [];

			foreach( self::waiting( $appData, $client, (string) $project['id'] ) as $document ) {

				$row = self::row( $appData, $document, false );

				if( $row['href'] !== '' )
					$rows[] = View::draw( $appData, 'start-row', [ '[[href]]' => View::esc( $row['href'] ), '[[title]]' => View::esc( $row['title'] ), '[[meta]]' => View::esc( $row['extra'] ) ], [], Page::DIRECTORY );
			}

			return $rows === [] ? '' : View::draw( $appData, 'start-list', [ '[[rows]]' => implode( "\n\t\t", $rows ) ], [], Page::DIRECTORY );
		}

		/**
		 *	'button': the way to the documents of the project, where the customer sees one of them there. A project that is released to the customer (a guest) has none of its own to show
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string										'' where there is no document of the project to read or the portal has no page for them
		 */
		public static function button( array &$appData, array $client, array $project, array &$context ): string {

			if( $project['guest'] !== false || self::count( $appData, $client, $project ) < 1 )
				return '';

			$href = View::address( $appData, Page::URI, '?project='. rawurlencode( (string) $project['id'] ) );

			return $href === '' ? '' : View::draw( $appData, 'start-button', [ '[[href]]' => View::esc( $href ), '[[icon]]' => View::icon( $appData, 'file-text' ) ], [], Page::DIRECTORY );
		}

		/**
		 *	'hold': the sentence where an offer of the project holds its files back, with the way to the offer for the customer the project belongs to. A guest reads a sentence without the number or the title of the offer and gets no link: the offer is not the guest's to see
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project
		 *	@param		array 		$held					key, id (of the offer), label (its number, else its title) and detail
		 *
		 *	@return 	array											text, and href and link where the customer may open the offer
		 */
		public static function note( array &$appData, array $project, array $held ): array {

			if( $project['guest'] !== false )
				return [ 'text' => View::plain( $appData, '/feature/crm-documents/hold/guest' ) ];

			$note = [ 'text' => View::plain( $appData, '/feature/crm-documents/hold/waiting', [ '{label}' => (string) ( $held['label'] ?? '' ) ] ). ' '. View::plain( $appData, '/feature/crm-documents/hold/waiting-next' ) ];
			$id = Customer::id( (string) ( $held['id'] ?? '' ) );
			$href = $id > 0 ? View::address( $appData, Page::URI, '?document='. $id. '#document-'. $id ) : '';

			return $href === '' ? $note : $note + [ 'href' => $href, 'link' => View::plain( $appData, '/feature/crm-documents/hold/open' ) ];
		}

		/**
		 *	'tab': the documents of a project
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function content( array &$appData, array $client, array $project, array &$context ): string {

			return View::draw( $appData, 'tab', [ '[[list]]' => Page::list( $appData, $client, Customer::visible( $appData, $client ), (string) $project['id'] ) ], [], Page::DIRECTORY );
		}

		/**
		 *	'tab': whether the project has a document to show
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	bool
		 */
		public static function when( array &$appData, array $client, array $project ): bool {

			return self::count( $appData, $client, $project ) > 0;
		}

		/**
		 *	'tab': how many documents the project has for the customer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, array $client, array $project ): int {

			return count( array_filter( Customer::visible( $appData, $client ), static fn( array $document ): bool => $document['project'] === (string) $project['id'] ) );
		}

		/**
		 *	'tab': how many of them are new
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	int
		 */
		public static function freshTab( array &$appData, array $client, array $project ): int {

			$count = 0;

			if( Fresh::since( $appData ) === null )
				return 0;

			foreach( Customer::visible( $appData, $client ) as $document )
				$count += $document['project'] === (string) $project['id'] && Fresh::isNew( $appData, (string) $document['released_at'] ) === true ? 1 : 0;

			return $count;
		}
	}
}

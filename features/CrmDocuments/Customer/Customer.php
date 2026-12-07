<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Records;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Consent;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\Projects as Portal;

	/**
	 *	Customer		What a client of the portal may see of the documents: the documents of the client that are released, finalised and have a PDF, and whose project is one of the client's own (or that have none). Everything the portal part of the package
	 *							reads - the page, the download, the posts, the cards - asks here, so that a document of another client, a draft, a document whose release was taken back and a document of a project that is not the client's are one and the same
	 *							answer: not there. The class draws nothing and keeps nothing between two calls.
	 *
	 *	@package						Dape/Nino
	 */
	class Customer {

		/**	The id of a document as it is posted and asked	*/
		public const string ID = '/^[1-9][0-9]{0,9}$/D';

		/**
		 *	The id a text names
		 *
		 *	@param		mixed			$text
		 *
		 *	@return 	int												0 for a text that is no id
		 */
		public static function id( mixed $text ): int {

			return is_string( $text ) === true && preg_match( self::ID, $text ) === 1 ? (int) $text : 0;
		}

		/**
		 *	The documents of the client it may see, the newest first
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array											The rows of Documents::list() with xml (whether the electronic invoice is there), pdf_path and sign_mine (the request of the document is the signed-in member's) and sign_waiting (the id of that request where it waits for the signature, '' for none)
		 */
		public static function visible( array &$appData, array $client ): array {

			$files = [];

			foreach( Db::rows( $appData, 'SELECT id, pdf_path, xml_path, released_at FROM documents WHERE client_id = :client AND released = 1 AND state != \'draft\' AND pdf_path != \'\'', [ 'client' => (int) $client['id'] ] ) as $row )
				$files[(int) $row['id']] = [ 'pdf_path' => (string) $row['pdf_path'], 'xml' => (string) ( $row['xml_path'] ?? '' ) !== '', 'released_at' => (string) ( $row['released_at'] ?? '' ) ];

			if( $files === [] )
				return [];

			$own = [];
			$visible = [];

			foreach( Documents::list( $appData, [ 'client_id' => (int) $client['id'] ] ) as $row ) {

				if( isset( $files[$row['id']] ) === false || $row['released'] !== true || $row['state'] === 'draft' )
					continue;

				$project = (string) $row['project'];

				if( $project !== '' ) {

					// The key is a text with a letter in front: a numeric id is an integer once it is a key of an array
					$own['p'. $project] ??= ( Portal::find( $appData, $client, $project )['guest'] ?? true ) === false;

					if( $own['p'. $project] === false )
						continue;
				}

				$visible[] = $row + $files[$row['id']];
			}

			// What Sign says of the requests at the time of the read, for showing; and which request is the member's and waits for the signature
			$visible = Signing::live( $appData, $visible );

			return Signing::own( $appData, $visible );
		}

		/**
		 *	One document of the client as the portal may show it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		int				$id
		 *
		 *	@return 	array|null								The document as Documents::get() has it, with xml; null for each document that is not the client's to see
		 */
		public static function find( array &$appData, array $client, int $id ): ?array {

			foreach( self::visible( $appData, $client ) as $row ) {

				if( $row['id'] !== $id )
					continue;

				$document = Documents::get( $appData, $id );

				return $document === null || $document['released'] !== true || $document['state'] === 'draft' ? null : $document + [ 'xml' => $row['xml'] ];
			}

			return null;
		}

		/**
		 *	Who asks and what stands before it: the client and the account, and the step of the gate that is pending
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								[ client, member, step ]; null for a visitor and an account of no client
		 */
		public static function who( array &$appData ): ?array {

			$who = Accounts::actor( $appData );

			return $who === null ? null : [ $who[0], $who[1], Gate::pending( $appData, $who[0] ) ];
		}

		/**
		 *	A text of the package as the characters it is, with the name of the site in its place
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name					part/name below the words of the package
		 *	@param		array 		$places
		 *
		 *	@return 	string
		 */
		public static function word( array &$appData, string $name, array $places = [] ): string {

			return \Nino\Modules\CrmPortal\View::plain( $appData, Notify::WORDS. $name, $places );
		}

		/**
		 *	The sentence beside the box of an order, as the customer reads it now
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *
		 *	@return 	string										Not escaped
		 */
		public static function sentence( array &$appData, array $document ): string {

			$name = (string) $document['number'] !== '' ? (string) $document['number'] : (string) $document['title'];
			$company = \Nino\Modules\Crm\Settings::ownerName( $appData );

			return strtr( self::word( $appData, 'portal-order/sentence' ), [ '{company}' => $company !== '' ? $company : self::word( $appData, 'portal-order/company-none' ), '{number}' => $name ] );
		}

		/**
		 *	The boxes of consent the page offers with an order: purpose => the sentence of the setting, for the purposes the client does not hold for the project
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$project
		 *
		 *	@return 	array
		 */
		public static function offered( array &$appData, array $client, string $project ): array {

			$offered = [];

			foreach( Consent::PURPOSES as $purpose ) {

				$sentence = Consent::sentence( $appData, $purpose );

				if( $sentence !== '' && Consent::holding( $appData, (int) $client['id'], $purpose, $project ) === null )
					$offered[$purpose] = $sentence;
			}

			return $offered;
		}

		/**
		 *	The purposes of the offered boxes that were ticked
		 *
		 *	@param		array 		$offered
		 *
		 *	@return 	array
		 */
		public static function ticked( array $offered ): array {

			$posted = is_array( $_POST['consent'] ?? null ) === true ? $_POST['consent'] : [];

			return array_values( array_filter( array_keys( $offered ), static fn( mixed $purpose ): bool => is_string( $purpose ) === true && ( $posted[$purpose] ?? null ) === '1' ) );
		}

		/**
		 *	The hash of what the page of an offer shows with the box of the order, and of the box of the decline
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$document
		 *	@param		array 		$offered			Only for the order
		 *	@param		bool			$order
		 *
		 *	@return 	string
		 */
		public static function hash( array &$appData, array $document, array $offered, bool $order ): string {

			return Records::hash( $order === true
				? Orders::shown( $appData, $document, [ 'sentence' => self::sentence( $appData, $document ) ] + ( $offered === [] ? [] : [ 'consents' => $offered ] ) )
				: Orders::shown( $appData, $document, [ 'reason' => '' ] ) );
		}
	}

}

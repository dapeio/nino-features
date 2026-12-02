<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Values;

	/**
	 *	Activity		What the card of the first screen of the surface reads about the portal: the latest things the customers did there, newest first, at most LIMIT of them. Two sources of its own, one query each - the records of the portal
	 *									(origin crm-portal: the proof of a package for a person with no account is none of the portal's and stands in the logbook and on the card of the client) of the kinds it keeps, and the problems the clients
	 *									reported - and what the other packages add through the hook '/crm/portal/activity' (the order of an offer, the comment on a file), each row held to the shape of the others.
	 *
	 *									crm-portal/activity		rows: each with at (the time), kind (a kind of record, problem, or the kind a package says), client_id, client_title, account (the name of the account, else its address; '' where there is none)
	 *																				and object - type project (id, label: its name P-0001 and the title), problem (id, page: the page it was written on, label: the first LOGGED characters of the text on one line, for the page to draw as text) or
	 *																				client (the card of the client holds it); a package says its own type, an id and a label. Read under the permission of the CRM. Nothing here changes anything, and the answer carries no address and no browser:
	 *																				those stay in the record.
	 *
	 *	@package						Dape/Nino
	 */
	class Activity {

		/**	How many events the card lists, and how much of the text of a problem the line of the card tells	*/
		public const int LIMIT = 20;
		public const int LOGGED = 120;

		/**	The hook the other packages answer: [ 'rows' => [] ], to which a listener adds rows	*/
		public const string HOOK = '/crm/portal/activity';

		private const string STAMP = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D';

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiActivity( array &$appData, array &$request ): void {

			if( Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			\Nino\Modules\Crm\Api::run( $request, static function() use ( &$appData, &$request ): void {
				\Nino\Http::ok( $request, [ 'rows' => self::read( $appData ) ] );
			}, true );
		}

		/**
		 *	The latest events of every source, merged
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											As the class has them, the newest first
		 */
		public static function read( array &$appData ): array {

			$rows = array_merge( self::records( $appData ), self::problems( $appData ), self::asked( $appData ) );
			usort( $rows, static fn( array $a, array $b ): int => $b['at'] <=> $a['at'] );

			return array_slice( $rows, 0, self::LIMIT );
		}

		/**
		 *	The latest records of the portal, one query
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		private static function records( array &$appData ): array {

			$titles = Projects::titles( $appData );
			$rows = [];

			foreach( Db::rows( $appData, 'SELECT r.kind, r.at, r.client_id, r.member_email, r.member_name, r.project, c.company, c.name, c.email FROM records r JOIN clients c ON c.id = r.client_id
				WHERE r.kind IN ( \'privacy\', \'consent\', \'revocation\' ) AND r.origin = :origin ORDER BY r.at DESC, r.id DESC LIMIT '. self::LIMIT, [ 'origin' => \Nino\Modules\CrmPortal::KEY ] ) as $row ) {

				$project = (string) $row['project'];

				$rows[] = [
					'at'           => (string) $row['at'],
					'kind'         => (string) $row['kind'],
					'client_id'    => (int) $row['client_id'],
					'client_title' => Clients::title( $row ),
					'account'      => trim( (string) $row['member_name'] ) !== '' ? trim( (string) $row['member_name'] ) : trim( (string) $row['member_email'] ),
					'object'       => $project !== '' ? [ 'type' => 'project', 'id' => $project, 'label' => Projects::named( $project, (string) ( $titles[$project] ?? '' ) ) ] : [ 'type' => 'client', 'id' => (string) $row['client_id'], 'label' => '' ],
				];
			}

			return $rows;
		}

		/**
		 *	The latest problems clients reported in the portal, one query: kind problem, the client and the account, and as the object the page the report was written on and the first LOGGED characters of the text on one line - text for the page to
		 *	draw as text. The browser stays in the table
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		private static function problems( array &$appData ): array {

			$members = \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true;
			$rows = [];

			foreach( Db::rows( $appData, 'SELECT p.id, p.client_id, p.member_id, p.text, p.page, p.created, c.company, c.name, c.email FROM portal_problems p JOIN clients c ON c.id = p.client_id ORDER BY p.created DESC, p.id DESC LIMIT '. self::LIMIT ) as $row ) {

				$account = $members === true ? \Nino\Modules\Members::account( $appData, (string) $row['member_id'] ) : null;
				$text = trim( (string) preg_replace( '/[\s\p{C}\p{Zl}\p{Zp}]+/u', ' ', (string) $row['text'] ) );

				$rows[] = [
					'at'           => (string) $row['created'],
					'kind'         => 'problem',
					'client_id'    => (int) $row['client_id'],
					'client_title' => Clients::title( $row ),
					'account'      => $account === null ? '' : ( trim( (string) $account['name'] ) !== '' ? trim( (string) $account['name'] ) : (string) $account['email'] ),
					'object'       => [ 'type' => 'problem', 'id' => (string) $row['id'], 'page' => (string) $row['page'], 'label' => mb_substr( $text, 0, self::LOGGED, 'UTF-8' ). ( mb_strlen( $text, 'UTF-8' ) > self::LOGGED ? '...' : '' ) ],
				];
			}

			return $rows;
		}

		/**
		 *	What the other packages add: a row that is not the shape of the others - a time that is none, a kind that is no slug, a client that is none, a value that is no text - is left out, the others stay
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array
		 */
		private static function asked( array &$appData ): array {

			$ask = [ 'rows' => [] ];
			\Nino\Callbacks::doCallbacks( $appData, self::HOOK, $ask );
			$rows = [];

			foreach( is_array( $ask ) === true && is_array( $ask['rows'] ?? null ) === true ? $ask['rows'] : [] as $row ) {

				$object = is_array( $row ) === true && is_array( $row['object'] ?? null ) === true ? $row['object'] : null;

				if( $object === null || is_string( $row['at'] ?? null ) === false || preg_match( self::STAMP, $row['at'] ) !== 1 || is_string( $row['kind'] ?? null ) === false || preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $row['kind'] ) !== 1
					|| is_int( $row['client_id'] ?? null ) === false || is_string( $row['client_title'] ?? null ) === false || is_string( $row['account'] ?? null ) === false
					|| is_string( $object['type'] ?? null ) === false || preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $object['type'] ) !== 1 || is_string( $object['id'] ?? null ) === false || is_string( $object['label'] ?? null ) === false )
					continue;

				$rows[] = [ 'at' => $row['at'], 'kind' => $row['kind'], 'client_id' => $row['client_id'], 'client_title' => mb_substr( $row['client_title'], 0, 200, 'UTF-8' ), 'account' => mb_substr( $row['account'], 0, 200, 'UTF-8' ),
					'object' => [ 'type' => $object['type'], 'id' => mb_substr( $object['id'], 0, 100, 'UTF-8' ), 'label' => mb_substr( $object['label'], 0, 200, 'UTF-8' ) ] ];
			}

			return $rows;
		}
	}
}

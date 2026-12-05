<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Fragments		A piece of a page that the page asks for on its own, answered by the package that entered it at the point fragment: GET /.crm/portal/fragment?key=<key>&... for a signed-in member of a client that has passed the
	 *								gate. The entry says what it answers (answer( &$appData, array $client, array $query ): ?string); the answer is the markup alone - no frame, no script - drawn by the package, final (the kernel reads it no
	 *								more), in no cache, with nosniff. A visitor, a member of no client, a member whose client has a step of the gate pending, a key that is none or that no package entered, an entry that says nothing or throws, and a
	 *								query that is no list of texts are the 404 with a plain body: what is not answered is not told apart. The query the entry gets is the plain texts of the request, the key left out.
	 *
	 *	@package						Dape/Nino
	 */
	class Fragments {

		/**	The route of the fragments	*/
		public const string ROUTE = '/.crm/portal/fragment';

		/**
		 *	The route and what answers it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			$appData['/nino/http/routes']['GET:/'. self::ROUTE] = [ 'uri' => self::ROUTE, 'maintenance' => false ];

			// A database that another process holds is the answer "busy" - never a 500 and never a 404 that says the piece is not there - and nothing was asked of a package
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. self::ROUTE, static function( array &$appData, array &$request ): void {

				try {
					self::callbackFragment( $appData, $request );
				}
				catch( \PDOException $e ) {

					if( Write::busy( $e ) === false )
						throw $e;

					Gate::busy( $appData, $request );
				}
			} );
		}

		/**
		 *	'/nino/http/response/GET://.crm/portal/fragment'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackFragment( array &$appData, array &$request ): void {

			$request['/nino/http/response']['header']['X-Content-Type-Options'] = 'nosniff';

			$who = Accounts::actor( $appData );
			$query = $request['/nino/http/request']['query'] ?? [];
			$key = is_array( $query ) === true && is_string( $query['key'] ?? null ) === true ? $query['key'] : '';
			$entry = $who === null || \Nino\Modules\Crm\Register::word( $key ) === false || Gate::pending( $appData, $who[0] ) !== '' ? null : Slots::find( $appData, 'fragment', $key );
			$html = null;

			if( $who !== null && $entry !== null ) {

				$texts = [];

				foreach( $query as $name => $value ) {

					// A query that is no list of texts is no question a package is asked
					if( is_string( $value ) === false ) {
						Gate::answer( $request, 404, 'Not Found' );

						return;
					}

					if( $name !== 'key' )
						$texts[(string) $name] = $value;
				}

				try {
					$html = call_user_func_array( $entry['answer'], [ &$appData, $who[0], $texts ] );
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: a fragment ('. $key. ') could not be answered ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
				}
			}

			if( is_string( $html ) === false || trim( $html ) === '' ) {
				Gate::answer( $request, 404, 'Not Found' );

				return;
			}

			$request['/nino/http/response']['statusCode'] = 200;
			$request['/nino/http/response']['body'] = $html;
			$request['/nino/http/response']['raw'] = true;
			$request['/nino/http/response']['header']['Content-Type'] = 'text/html; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control'] = 'no-store';
		}
	}
}

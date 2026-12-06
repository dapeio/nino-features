<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Download		The files of a released document for its client: GET /.crm/documents/pdf/<id> and /.crm/documents/xml/<id> on the host of the portal. The answer is the 404 for everything that is not a document of the signed-in client that is released
	 *							and has the file - a visitor, an account of no client, a client whose gate has a step pending, another client's document, a draft, a document whose release was taken back, the id of one that is none - and the same answer
	 *							for each. The file is the one the owner's route serves (the same checks of its path and of its SHA-256); only the way to it is the client's. The portal's routes exist only where the portal is on.
	 *
	 *	@package						Dape/Nino
	 */
	class Download {

		public const string PDF = '/.crm/documents/pdf/';
		public const string XML = '/.crm/documents/xml/';

		/**
		 *	'/nino/http/response/GET://.crm/documents/pdf/*' and '.../xml/*'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callback( array &$appData, array &$request ): void {

			try {
				self::answer( $appData, $request );
			}
			catch( \PDOException $e ) {

				if( Db::occupied( $e ) === true ) {
					Render::answer( $request, 503, Texts::word( $appData, 'error.crm_busy' ) );
					$request['/nino/http/response']['header']['Retry-After'] = '5';

					return;
				}

				Render::answer( $request, 503, Texts::word( $appData, 'error.crm_database' ) );
			}
		}

		private static function answer( array &$appData, array &$request ): void {

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$xml = str_starts_with( $uri, self::XML );
			$id = $xml === true || str_starts_with( $uri, self::PDF ) === true ? Customer::id( substr( $uri, strlen( $xml === true ? self::XML : self::PDF ) ) ) : 0;
			$who = \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true && $id > 0 ? Customer::who( $appData ) : null;
			$document = $who === null || $who[2] !== '' ? null : Customer::find( $appData, $who[0], $id );

			if( $document === null || ( $xml === true && $document['xml'] === false ) ) {
				Render::answer( $request, 404, 'Not Found' );

				return;
			}

			$path = (string) ( $xml === true ? $document['xml_path'] : $document['pdf_path'] );
			$hash = (string) ( $xml === true ? $document['xml_sha256'] : $document['pdf_sha256'] );
			$file = $xml === true ? XRechnung::file( $appData, $path ) : Render::file( $appData, $path );

			if( $file === null && Render::settle( $appData, $path, $hash ) === true )
				$file = $xml === true ? XRechnung::file( $appData, $path ) : Render::file( $appData, $path );

			$name = basename( $path, $xml === true ? '.xml' : '.pdf' );

			if( $file === null ) {
				trigger_error( 'Crm: the '. ( $xml === true ? 'electronic invoice' : 'PDF' ). ' of document '. $name. ' is gone', E_USER_WARNING );
				Render::answer( $request, 409, Texts::word( $appData, 'error.'. Render::MISSING ) );

				return;
			}

			if( hash_equals( $hash, (string) hash_file( 'sha256', $file ) ) === false ) {
				trigger_error( 'Crm: the '. ( $xml === true ? 'electronic invoice' : 'PDF' ). ' of document '. $name. ' does not match its hash', E_USER_WARNING );
				Render::answer( $request, 409, 'Conflict' );

				return;
			}

			$query = $request['/nino/http/request']['query'] ?? [];
			$saved = $xml === true || ( is_array( $query ) === true && ( $query['download'] ?? null ) === '1' );

			$request['/nino/http/response']['file'] = $file;
			$request['/nino/http/response']['header']['Content-Type'] = $xml === true ? 'application/xml' : 'application/pdf';
			$request['/nino/http/response']['header']['Content-Disposition'] = ( $saved === true ? 'attachment' : 'inline' ). '; filename="'. $name. ( $xml === true ? '.xml' : '.pdf' ). '"';
			$request['/nino/http/response']['header']['Cache-Control'] = 'private, no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options'] = 'nosniff';
		}
	}
}

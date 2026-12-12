<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Download	The two ways to the bytes of a medium of the library, both the package's own - the address /.files/<id> of Files stays shut to every member (Hold):
	 *							GET /.crm/exercises/file/<id of a medium>   for whoever Access::may() says yes to: the owner, and a client whose plan names the exercise
	 *							GET /.crm/exercises/shared/<token>          for whoever has the token of the link of a medium (Share)
	 *							Both answer the file the kernel streams - the whole of it, or the range a request asks for (206) - with the headers Files::callbackDownload() gives its own files: the type from the index of Files, the disposition (shown in place for an image,
	 *							a sound, a film and a pdf, saved with ?download=1 and for every other type) under the cleaned name, Cache-Control private and no-store, nosniff, and a Content-Security-Policy that lets the bytes run nothing (a pdf that is shown: sandbox).
	 *							The route of a link says Referrer-Policy no-referrer and X-Robots-Tag noindex besides.
	 *
	 *							ONE ANSWER FOR EVERY NO: a stranger, a member of no client, a member of the library's group, the account of another client, a client with a step of the gate to take, an id nobody has, a link that is none or was taken back or was
	 *							fetched too often, a medium that is a link to a page, and a file Files does not know or that has no bytes for someone who may not have it are the 404 of notFound() - the same status, body and headers every time, whatever the reason.
	 *							What cannot be looked at is not "there is none": a database that is held is the 503 with Retry-After for every request alike, and the index of Files or the type of the exercises that cannot be read is the same 503 - for a request that was let past the
							question of who may only, so that a stranger is told 404 whatever state the index is in.
	 *							A file Files carries as gone is the 410 for whoever may have it, as Files does it.
	 *
	 *							THE ORDER of the link is the security of it: the address is counted first (Share::COUNTER), before anything is looked at; then the row of the token is read and the token is compared with hash_equals(); then the bytes are named.
	 *							The kernel is not asked for the file before the question of who may is answered: the path is the one Files::path() resolved from the id of the row, never what the request said.
	 *
	 *	@package						Dape/Nino
	 */
	class Download {

		/**	The routes: the path of the one and of the other with a segment after it, and the path of the folder below which every host answers them	*/
		public const string FILE = '/.crm/exercises/file/';
		public const string SHARED = Share::ROUTE;
		public const string SHARE = '/.crm/exercises/';

		/**
		 *	'/nino/http/response/GET://.crm/exercises/file/*'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackFile( array &$appData, array &$request ): void {

			try {
				$id = self::last( $request, self::FILE );
				$media = preg_match( Media::ID, $id ) === 1 ? Media::row( $appData, (int) $id ) : null;

				// The question of who may comes first and is asked of the row; what is not asked is not answered
				if( $media === null || Access::may( $appData, $media ) === false ) {
					self::notFound( $request );

					return;
				}

				self::deliver( $appData, $request, $media, false );
			}
			catch( \PDOException $e ) {
				self::unavailable( $request );
			}
		}

		/**
		 *	'/nino/http/response/GET://.crm/exercises/shared/*'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackShared( array &$appData, array &$request ): void {

			try {
				// Counted before the token is looked at, whoever asks and whatever they ask: the bare address is the key, so that the kernel counts a network as one
				if( \Nino\Feature::count( $appData, Share::COUNTER, \Nino\Http::getClientIp( $appData ), Share::hits( $appData ), Share::WINDOW ) === false ) {
					self::notFound( $request );

					return;
				}

				$media = Share::find( $appData, self::last( $request, self::SHARED ) );

				if( $media === null ) {
					self::notFound( $request );

					return;
				}

				self::deliver( $appData, $request, $media, true );
			}
			catch( \PDOException $e ) {
				self::unavailable( $request );
			}
		}

		/**
		 *	The last segment of the path of a request below a prefix: the id or the token a request names, as it is - nothing is cut or decoded
		 *
		 *	@param		array 		$request
		 *	@param		string		$prefix
		 *
		 *	@return 	string										'' where the path is not below the prefix
		 */
		private static function last( array $request, string $prefix ): string {

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );

			return str_starts_with( $uri, $prefix ) === true ? substr( $uri, strlen( $prefix ) ) : '';
		}

		/**
		 *	Answer the bytes of a medium for somebody who may have them (the owner, a client with the exercise, the holder of the link): what can be looked at is looked at, and a medium that has no file, or none that the library holds, is the 404 of every no
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$media				The row
		 *	@param		bool			$shared				Whether the way in was a link
		 *
		 *	@return 	void
		 *
		 *	@throws		\PDOException
		 */
		private static function deliver( array &$appData, array &$request, array $media, bool $shared ): void {

			// A medium that is a link to a page has no bytes
			if( (string) $media['file'] === '' ) {
				self::notFound( $request );

				return;
			}

			// The type and the index are looked at for somebody who may: a type or an index that cannot be read is not "no such exercise" and not "no such file"
			$exercise = Library::exists( $appData, (string) $media['exercise'] );

			if( $exercise === 'unreadable' || \Nino\Modules\Files::indexState( $appData ) === 'unreadable' ) {
				self::unavailable( $request );

				return;
			}

			$entry = $exercise === 'yes' ? Files::file( $appData, (string) $media['file'] ) : null;

			// A file that lies outside the library is no file of a medium, whatever a row says
			if( $entry === null || Media::inLibrary( $appData, $entry ) === false ) {
				self::notFound( $request );

				return;
			}

			if( isset( $entry['gone'] ) === true ) {
				self::gone( $appData, $request );

				return;
			}

			$path = Files::path( $appData, (string) $media['file'] );

			if( $path === null ) {
				self::notFound( $request );

				return;
			}

			self::send( $request, $entry, $path, $shared );
		}

		/**
		 *	Name the file for the kernel to stream, with the headers Files::callbackDownload() gives
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$entry				The file as Files has it
		 *	@param		string		$path					The bytes, as Files::path() resolved them
		 *	@param		bool			$shared
		 *
		 *	@return 	void
		 */
		private static function send( array &$request, array $entry, string $path, bool $shared ): void {

			$query = $request['/nino/http/request']['query'] ?? [];
			$saved = is_array( $query ) === true && ( $query['download'] ?? null ) === '1';
			$mime = (string) $entry['mime'];

			$request['/nino/http/response']['file']															= $path;
			$request['/nino/http/response']['header']['Content-Type']						= $mime !== '' ? $mime : 'application/octet-stream';
			$request['/nino/http/response']['header']['Content-Disposition']		= Files::disposition( (string) $entry['name'], $saved === false && Store::inline( $mime ) === true );
			$request['/nino/http/response']['header']['Cache-Control']					= 'private, no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options']	= 'nosniff';

			// What a browser may do with the bytes: a pdf that is shown is shown in a sandbox, so that nothing in it runs as this site; anything else is let run nothing at all
			$request['/nino/http/response']['header']['Content-Security-Policy']	= $mime === 'application/pdf' && $saved === false ? 'sandbox' : "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox allow-same-origin";

			if( $shared === true ) {
				$request['/nino/http/response']['header']['Referrer-Policy']			= 'no-referrer';
				$request['/nino/http/response']['header']['X-Robots-Tag']					= 'noindex';
			}
		}

		/**
		 *	The answer to every no: the same status, body and headers whatever the reason
		 *
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function notFound( array &$request ): void {

			$request['/nino/http/response']['statusCode']											= 404;
			$request['/nino/http/response']['body']														= 'Not Found';
			$request['/nino/http/response']['header']['Content-Type']					= 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control']				= 'no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options']	= 'nosniff';
			$request['/nino/http/response']['header']['Referrer-Policy']			= 'no-referrer';
			$request['/nino/http/response']['header']['X-Robots-Tag']					= 'noindex';
		}

		/**
		 *	The file whose bytes Files has removed, for whoever may have it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function gone( array &$appData, array &$request ): void {

			$request['/nino/http/response']['statusCode']											= 410;
			$request['/nino/http/response']['body']														= Texts::word( $appData, 'exercises.gone' );
			$request['/nino/http/response']['header']['Content-Type']					= 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control']				= 'no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options']	= 'nosniff';
			$request['/nino/http/response']['header']['Referrer-Policy']			= 'no-referrer';
			$request['/nino/http/response']['header']['X-Robots-Tag']					= 'noindex';
		}

		/**
		 *	What cannot be looked at: the 503 with the time to wait, the same for every cause
		 *
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function unavailable( array &$request ): void {

			$request['/nino/http/response']['statusCode']											= 503;
			$request['/nino/http/response']['body']														= 'Service Unavailable';
			$request['/nino/http/response']['header']['Content-Type']					= 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control']				= 'no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options']	= 'nosniff';
			$request['/nino/http/response']['header']['Retry-After']					= '5';
		}
	}
}

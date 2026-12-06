<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Projects as Core;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\Projects;
	use Nino\Modules\Files;

	/**
	 *	Finals		The files a project's client takes home as one ZIP: GET /.crm/files/final.zip?project=<id> for the signed-in member of a client that has passed the gate. The files of the ZIP are the final files - the owner marked them as the finished ones -
	 *							of the folder of the project that the member may have as a download (Files::allowed(), which asks the rules of Access), whose bytes are on the server; a hidden file, a file that is not final, a file of another folder and one that
	 *							is gone are never in it. The project is one of the client's own or one that is released to it, and its download is open (Release::on()). What cannot be answered is the 404 with a plain body, not told apart: a visitor, a member of no
	 *							client, a gate step that is pending, an id that is none or that is no project of the client, a project with no final file the member may have. The download that is closed is the 403, a server without ZipArchive the 409, more
	 *							than Zip::MAX_FILES files the 413, and a member that asks more than LIMIT times within WINDOW seconds the 429 with Retry-After - the archive is made from the files each time. The ZIP lives for the length of the request (Zip::send()).
	 *
	 *	@package						Dape/Nino
	 */
	class Finals {

		/**	The route	*/
		public const string ROUTE = '/.crm/files/final.zip';

		/**	The most ZIPs one session asks for within WINDOW seconds	*/
		public const int LIMIT = 6;
		public const int WINDOW = 600;

		/**	Where the session keeps the times of its ZIPs	*/
		private const string SESSION = 'crm-files-final-zip';

		/**
		 *	The final files of a project that the member may have as a download: visible to the member, final, in the folder of the project, with bytes on the server that are no link
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$project			As Projects::find() has it
		 *
		 *	@return 	array											Each with file (the entry), number (the directory of the ZIP) and path (the bytes), in the order of the folder
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits
		 */
		public static function files( array &$appData, array $client, array $project ): array {

			$read = Tabs::read( $appData, $client, $project );
			$found = [];

			foreach( $read === null ? [] : $read['files'] as $file ) {

				$path = isset( $file['gone'] ) === false ? Files::path( $appData, (string) $file['id'] ) : null;

				if( $path !== null && is_link( $path ) === false && Files::allowed( $appData, $file, true ) === true )
					$found[] = [ 'file' => $file, 'number' => Zip::entryName( [ 'id' => (string) $project['id'], 'name' => (string) $project['title'] ] ), 'path' => $path ];
			}

			return $found;
		}

		/**
		 *	Whether the download of the final files is there for the member: the download of the project is open, ZipArchive is there and the member has a file for it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	bool
		 */
		public static function offered( array &$appData, array $client, array $project ): bool {

			return Release::on( $appData, (string) $project['id'] ) === true && Zip::available() === true && self::files( $appData, $client, $project ) !== [];
		}

		/**
		 *	'/nino/http/response/GET://.crm/files/final.zip'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callback( array &$appData, array &$request ): void {

			$request['/nino/http/response']['header']['X-Content-Type-Options'] = 'nosniff';

			try {
				self::answer( $appData, $request );
			}
			catch( \PDOException $e ) {

				// A database that another process holds is busy, with the time to wait; any other failure of the database is the one it was
				if( \Nino\Modules\Crm\Db::occupied( $e ) === true ) {
					Zip::answer( $request, 503, Texts::word( $appData, 'error.crm_busy' ) );
					$request['/nino/http/response']['header']['Retry-After'] = '5';

					return;
				}

				Zip::answer( $request, 503, Texts::word( $appData, 'error.crm_database' ) );
			}
		}

		/**
		 *	The answer of callback(), where the database can be asked
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function answer( array &$appData, array &$request ): void {

			$who = \Nino\Modules\Crm::featureOn( $appData, 'files' ) === true ? Accounts::actor( $appData ) : null;
			$query = $request['/nino/http/request']['query'] ?? [];
			$asked = is_array( $query ) === true && is_string( $query['project'] ?? null ) === true ? $query['project'] : '';
			$project = $who === null || Gate::pending( $appData, $who[0] ) !== '' || preg_match( Core::ID, $asked ) !== 1 ? null : Projects::find( $appData, $who[0], $asked );

			// A project of another client, an id that is none and a gate that is not passed are not told apart
			if( $who === null || $project === null ) {
				Zip::answer( $request, 404, 'Not Found' );

				return;
			}

			if( Release::on( $appData, (string) $project['id'] ) === false ) {
				Zip::answer( $request, 403, 'Forbidden' );

				return;
			}

			if( Zip::available() === false ) {
				Zip::answer( $request, 409, 'Conflict' );

				return;
			}

			$files = self::files( $appData, $who[0], $project );

			if( $files === [] ) {
				Zip::answer( $request, 404, 'Not Found' );

				return;
			}

			if( count( $files ) > Zip::MAX_FILES ) {
				Zip::answer( $request, 413, 'Payload Too Large' );

				return;
			}

			// The session counts its ZIPs: a request over the limit is told to wait, and nothing is made
			$now = time();
			$times = array_values( array_filter( (array) ( $_SESSION[self::SESSION] ?? [] ), static fn( mixed $time ): bool => is_int( $time ) === true && $time > $now - self::WINDOW ) );

			if( count( $times ) >= self::LIMIT ) {
				Zip::answer( $request, 429, 'Too Many Requests' );
				$request['/nino/http/response']['header']['Retry-After'] = (string) max( 1, $times[0] + self::WINDOW - $now );

				return;
			}

			$_SESSION[self::SESSION] = array_merge( $times, [ $now ] );

			Zip::send( $appData, $request, $files, Zip::FINAL, false );
		}
	}
}

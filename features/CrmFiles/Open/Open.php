<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Files\Store;

	/**
	 *	Open		The files of the CRM while the site is in maintenance. The routes of Files (a file, an upload) belong to the website's members as well, so they carry no 'maintenance' => false: init() names their paths to
	 *						\Nino\Modules\Maintenance::open(), and the question it asks for each request is whether it is one of the CRM - the file is in a folder of the group of a client, or the upload is posted to one - and whether the member
	 *						who asks is of that group. A file or folder that is not found, a group that is no client's and a database or an index that cannot be read are no files of the CRM: nothing is opened (fail closed). An account of the workbench is let through by the switch itself.
	 *
	 *	@package						Dape/Nino
	 */
	class Open {

		/**
		 *	Name the paths of Files to the switch of the maintenance page, for the request: the answer is asked for each of them, by method and path as Files has them (a file is GET /.files/<id>, an upload POST /.files/upload)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			if( class_exists( \Nino\Modules\Maintenance::class ) === true )
				\Nino\Modules\Maintenance::open( $appData, [ '/.files/*' ], [ self::class, 'decide' ] );
		}

		/**
		 *	Whether the request is for a file or an upload of a client of the CRM, from a member of its group
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request
		 *
		 *	@return 	bool
		 */
		public static function decide( array &$appData, array $request ): bool {

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$method = (string) ( $request['/nino/http/request']['method'] ?? '' );

			try {
				if( $method === 'POST' && $uri === '/.files/upload' )
					$folder = is_string( $_POST['folder'] ?? null ) === true ? Store::folder( $appData, $_POST['folder'] ) : null;
				else if( $method === 'GET' && str_starts_with( $uri, '/.files/' ) === true && substr_count( $uri, '/' ) === 2 )
					$folder = ( $file = Store::file( $appData, substr( $uri, strlen( '/.files/' ) ) ) ) === null ? null : Store::folder( $appData, (string) ( $file['folder'] ?? '' ) );
				else
					return false;

				// Only the member of that very group: a visitor or a member of another group gets the maintenance page for a file of a client as for any other, so the answer does not tell whose a file is (without maintenance Files answers them alike)
				$member = class_exists( \Nino\Modules\Members::class ) === true ? \Nino\Modules\Members::current( $appData ) : null;

				return $folder !== null && is_string( $folder['group'] ?? null ) === true && $member !== null && ( $member['group'] ?? null ) === $folder['group'] && Clients::ofGroup( $appData, $folder['group'] ) !== null;
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				return false;
			}
		}
	}
}

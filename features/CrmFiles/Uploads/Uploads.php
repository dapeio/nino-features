<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Uploads		What the screen Uploads of the surface reads: the files the customers put into their upload folders, all in one list, newest first, and what a ZIP of a choice of them takes (Zip, GET /crm/uploads.zip).
	 *								crm-files/uploads answers the files of every folder that is marked as the upload folder of the group of a client - a folder of a group that is no client's is none of it - with the client, the name, who sent it,
	 *								the size, the day and the age in days, the sums of the screen, and the files that are older than OLD_DAYS apart. A file that was removed from the server is listed as that and counts for nothing. Read under
	 *								the permission of the CRM; allowed says whether the account may change them (the permission of the Files panel), which the ZIP needs as well. Nothing is stored here.
	 *
	 *	@package						Dape/Nino
	 */
	class Uploads {

		/**	A file that is older than this many days is the one the screen points at: nothing deletes it	*/
		public const int OLD_DAYS = 30;

		/**
		 *	The actions of the package that are the uploads'
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [ 'crm-files/uploads' => [ self::class, 'apiUploads' ] ];
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiUploads( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				\Nino\Http::ok( $request, [
					'allowed'  => \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ),
					'zip'      => Zip::available(),
					'old_days' => self::OLD_DAYS,
					'limit'    => Zip::MAX_FILES,
					'large'    => Zip::LARGE,
				] + self::read( $appData ) );
			} );
		}

		/**
		 *	The rows of the screen: every file of every upload folder of a client, the newest first
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											rows and summary
		 */
		public static function read( array &$appData ): array {

			$index = Store::read( $appData );
			$clients = [];

			foreach( Clients::list( $appData ) as $client )
				$clients[Clients::group( (string) $client['number'] )] = $client;

			$folders = [];

			foreach( $index['folders'] as $id => $folder )
				if( $folder['upload'] === true && isset( $clients[$folder['group']] ) === true )
					$folders[(string) $id] = $clients[$folder['group']];

			$labels = [];
			$rows = [];
			$now = time();

			foreach( $index['files'] as $id => $file ) {

				if( isset( $folders[$file['folder']] ) === false )
					continue;

				$client = $folders[$file['folder']];
				$kind = $file['by']['kind'];
				$who = $file['by']['id'];

				if( $kind === 'member' && isset( $labels[$who] ) === false ) {
					$account = \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true ? \Nino\Modules\Members::account( $appData, $who ) : null;
					$labels[$who] = $account === null ? '' : ( $account['name'] !== '' ? $account['name'] : $account['email'] );
				}

				$made = strtotime( $file['created'] );

				$rows[] = [
					'id'           => (string) $id,
					'client_id'    => $client['id'],
					'client'       => $client['number'],
					'client_title' => $client['title'],
					'name'         => $file['name'],
					'ext'          => $file['ext'],
					'size'         => $file['size'],
					'created'      => $file['created'],
					'age'          => $made === false ? 0 : max( 0, intdiv( $now - $made, 86400 ) ),
					'by'           => [ 'kind' => $kind, 'label' => $kind === 'member' ? $labels[$who] : '' ],
					'gone'         => $file['gone'] ?? '',
				];
			}

			usort( $rows, static fn( array $a, array $b ): int => [ $b['created'], $a['id'] ] <=> [ $a['created'], $b['id'] ] );

			return [ 'rows' => $rows, 'summary' => self::sums( $rows ) ];
		}

		/**
		 *	The sums over the line at the top of the screen: the files that are on the server, and those of them that are older than OLD_DAYS
		 *
		 *	@param		array 		$rows
		 *
		 *	@return 	array											count, bytes, old_count, old_bytes
		 */
		private static function sums( array $rows ): array {

			$sum = [ 'count' => 0, 'bytes' => 0, 'old_count' => 0, 'old_bytes' => 0 ];

			foreach( $rows as $row ) {

				if( $row['gone'] !== '' )
					continue;

				$sum['count']++;
				$sum['bytes'] += $row['size'];

				if( $row['age'] > self::OLD_DAYS ) {
					$sum['old_count']++;
					$sum['old_bytes'] += $row['size'];
				}
			}

			return $sum;
		}
	}
}

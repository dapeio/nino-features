<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Files\Store;

	/**
	 *	Overview		What the files show on the first screen of the CRM and in the rows of the projects: the room the files take, the projects that are done and whose files have lain there for long (stale), the uploads of the customers that
	 *									nobody has looked at for long, and what needs the owner - a project that is done and has files and none of them marked Final (the need finals). And the figures of a project in the list: how many files it has,
	 *									its folder and whether its client may download them. Nothing is read where the index of Files cannot be read: the part says so (index false) and carries no number, and no need is made of it.
	 *
	 *	@package						Dape/Nino
	 */
	class Overview {

		/**	How many days the youngest file of a finished project has to be old for the project to be stale	*/
		public const int STALE_DAYS = 60;

		/**	The most projects a need names	*/
		public const int ITEMS = 20;

		/**
		 *	'/crm/overview'
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				packages and needs
		 *
		 *	@return 	void
		 */
		public static function callbackOverview( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false )
				return;

			if( Scope::state( $appData ) === 'unreadable' ) {
				$args['packages'][Scope::KEY] = [ 'index' => false ];

				return;
			}

			$index = Store::read( $appData );
			$clients = [];

			foreach( Clients::list( $appData ) as $client )
				$clients[Clients::group( (string) $client['number'] )] = $client;

			$folders = [];

			foreach( $index['folders'] as $id => $folder )
				if( isset( $clients[$folder['group']] ) === true )
					$folders[(string) $id] = $folder;

			$files = 0;
			$bytes = 0;
			$gone = 0;

			foreach( $index['files'] as $file ) {

				if( isset( $folders[$file['folder']] ) === false )
					continue;

				if( isset( $file['gone'] ) === true )
					$gone++;
				else {
					$files++;
					$bytes += (int) $file['size'];
				}
			}

			$uploads = Uploads::read( $appData )['summary'];
			$stale = self::stale( $appData, self::STALE_DAYS );
			$args['packages'][Scope::KEY] = [ 'index' => true, 'files' => $files, 'bytes' => $bytes, 'removed' => $gone, 'stale' => $stale, 'uploads' => $uploads ];

			$missing = self::finals( $appData );

			if( $missing !== [] )
				$args['needs'][] = [ 'kind' => 'finals', 'package' => Scope::KEY, 'count' => count( $missing ), 'items' => array_slice( $missing, 0, self::ITEMS ) ];
		}

		/**
		 *	The finished projects whose files are still on the server and have lain there for long: a project that is done, whose folder is one of its client's group, holds files that are not removed, and none of them is younger
		 *	than the days. What is meant is the room those files take, which the owner may free
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$days					The age of the youngest file that is still counted
		 *
		 *	@return 	array											count (the projects), bytes (of their files on the server) and days
		 */
		public static function stale( array &$appData, int $days = self::STALE_DAYS ): array {

			$stale = [ 'count' => 0, 'bytes' => 0, 'days' => $days ];
			$limit = gmdate( 'Y-m-d\TH:i:s\Z', time() - $days * 86400 );
			$mapped = Folders::all( $appData );

			foreach( Scope::projects( $appData ) as $project ) {

				$folder = $mapped[(string) $project['id']] ?? '';

				if( $project['done'] !== true || $folder === '' )
					continue;

				$kept = array_filter( Store::files( $appData, $folder ), static fn( array $file ): bool => isset( $file['gone'] ) === false );

				if( $kept === [] || array_filter( $kept, static fn( array $file ): bool => (string) $file['created'] > $limit ) !== [] )
					continue;

				$stale['count']++;
				$stale['bytes'] += array_sum( array_column( $kept, 'size' ) );
			}

			return $stale;
		}

		/**
		 *	The projects that are done and have files on the server and none marked Final: what the owner has still to hand over
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											client_id, client_title, number (the id of the project), title and count (the files) of each
		 */
		public static function finals( array &$appData ): array {

			$mapped = Folders::all( $appData );
			$clients = [];
			$found = [];

			foreach( Clients::list( $appData ) as $client )
				$clients[$client['number']] = $client;

			foreach( Scope::projects( $appData ) as $project ) {

				$folder = $mapped[(string) $project['id']] ?? '';
				$client = $clients[$project['client']] ?? null;

				if( $project['done'] !== true || $folder === '' || $client === null )
					continue;

				$kept = array_filter( Store::files( $appData, $folder ), static fn( array $file ): bool => isset( $file['gone'] ) === false );

				if( $kept === [] || array_filter( $kept, static fn( array $file ): bool => ( $file['final'] ?? false ) === true ) !== [] )
					continue;

				$found[] = [ 'client_id' => (int) $client['id'], 'client_title' => (string) $client['title'], 'number' => (string) $project['id'], 'title' => (string) $project['title'], 'count' => count( $kept ) ];
			}

			return $found;
		}

		/**
		 *	'/crm/project/figures': how many files each project of a list has, its folder and whether its client may download them - one question for the whole list, whatever its length
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				projects (the ids) and figures
		 *
		 *	@return 	void
		 */
		public static function callbackFigures( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || is_array( $args['projects'] ?? null ) === false )
				return;

			$counts = Scope::state( $appData ) === 'unreadable' ? [] : array_count_values( array_column( Store::read( $appData )['files'], 'folder' ) );

			foreach( $args['projects'] as $id ) {

				$folder = Scope::state( $appData ) === 'unreadable' ? '' : Folders::of( $appData, (string) $id );

				$args['figures'][(string) $id] = ( $args['figures'][(string) $id] ?? [] ) + [ 'folder' => $folder, 'files' => $folder === '' ? 0 : (int) ( $counts[$folder] ?? 0 ), 'download' => Release::on( $appData, (string) $id ) ];
			}
		}
	}
}

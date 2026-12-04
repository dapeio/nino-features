<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\Files\Store;

	/**
	 *	Overview		What the comments and the approvals show on the first screen of the CRM, in the rows of the projects and in the lists of files: how many comments of members are open - not marked as done by the owner - and on how many files, the files with the most
	 *									of them (at most LIST_MAX, each with its project), the open ones of each project for the project list, and the comments each file has for the list of the files of a folder - with who approved the version and when, where one was - and the
	 *									approvals of the last days as a need of the owner (kind approved), how many approvals each project has. An open comment is one of a member:
	 *									a comment of the owner is no work of its own. Only the files that are audio or video in the folders of clients count - a file of the site's own folders, a file Files has no entry of and a comment on a folder that is no
	 *									client's are none of it. Where the index of Files cannot be read the part says so (index false) and carries no number: nothing is taken for nothing.
	 *
	 *	@package						Dape/Nino
	 */
	class Overview {

		/**	The most files the first screen lists	*/
		public const int LIST_MAX = 10;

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

			// The approvals of the last days are a need of the owner whether the index of Files can be read or not: they are records of the core
			$need = self::approved( $appData );

			if( $need !== null )
				$args['needs'][] = $need;

			if( Status::judged( $appData ) === false ) {
				$args['packages'][\Nino\Modules\CrmMediareview::KEY] = [ 'index' => false ];

				return;
			}

			$found = self::scan( $appData );
			$list = [];
			$titles = [];

			foreach( Folders::all( $appData ) as $project => $folder )
				if( isset( $titles[$folder] ) === false )
					$titles[$folder] = (string) $project;

			usort( $found, static fn( array $a, array $b ): int => [ $b['count'], $a['name'], $a['file'] ] <=> [ $a['count'], $b['name'], $b['file'] ] );

			foreach( array_slice( $found, 0, self::LIST_MAX ) as $one ) {

				$project = (string) ( $titles[$one['folder']] ?? '' );
				$list[] = [ 'file' => $one['file'], 'name' => $one['name'], 'count' => $one['count'], 'project' => $project, 'project_title' => $project === '' ? '' : (string) ( Scope::get( $appData, $project )['title'] ?? '' ) ];
			}

			$args['packages'][\Nino\Modules\CrmMediareview::KEY] = [ 'index' => true, 'count' => array_sum( array_column( $found, 'count' ) ), 'files' => count( $found ), 'list' => $list ];
		}

		/**
		 *	'/crm/project/figures': how many comments of members are open on the files of each project of a list - one question for the whole list, whatever its length
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				projects (the ids) and figures
		 *
		 *	@return 	void
		 */
		public static function callbackFigures( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || is_array( $args['projects'] ?? null ) === false )
				return;

			$readable = Status::judged( $appData );
			$approvals = Approval::all( $appData );
			$open = [];

			if( $readable === true )
				foreach( self::scan( $appData ) as $one )
					$open[$one['folder']] = (int) ( $open[$one['folder']] ?? 0 ) + $one['count'];

			foreach( $args['projects'] as $id ) {

				// An index that cannot be read says no number: nothing is no comment open
				if( $readable === false ) {
					$args['figures'][(string) $id] = ( $args['figures'][(string) $id] ?? [] ) + [ 'approvals' => count( $approvals[(string) $id] ?? [] ) ];

					continue;
				}

				$folder = Folders::of( $appData, (string) $id );

				$args['figures'][(string) $id] = ( $args['figures'][(string) $id] ?? [] ) + [ 'comments_open' => $folder === '' ? 0 : (int) ( $open[$folder] ?? 0 ), 'approvals' => count( $approvals[(string) $id] ?? [] ) ];
			}
		}

		/**
		 *	'/crm/files/rows': the comments each file of a list has - total and open - for the files that have any
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$args				files (the ids of the list) and packages
		 *
		 *	@return 	void
		 */
		public static function callbackRows( array &$appData, mixed &$args ): void {

			if( is_array( $args ) === false || is_array( $args['files'] ?? null ) === false || is_array( $args['packages'] ?? null ) === false )
				return;

			$part = [];
			$ids = array_map( 'strval', $args['files'] );
			$approved = Approval::ofFiles( $appData, $ids );

			// A file that has comments or was approved has an entry; the approval is who gave it and when, and nothing else of the record
			foreach( Comments::counts( $appData, $ids ) as $id => $count )
				if( $count['total'] > 0 || isset( $approved[(string) $id] ) === true )
					$part[(string) $id] = $count + ( isset( $approved[(string) $id] ) === false ? [] : [ 'approved' => [ 'at' => $approved[(string) $id]['at'], 'by' => (string) ( $approved[(string) $id]['member']['name'] !== '' ? $approved[(string) $id]['member']['name'] : $approved[(string) $id]['member']['email'] ) ] ] );

			$args['packages'][\Nino\Modules\CrmMediareview::KEY] = $part;
		}

		/**
		 *	The need of the owner that the customers approved versions: the approvals of the last Approval::DAYS days - how many, and the newest LIST_MAX of them, each with the file (the id of the version and its name), the project and the client
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								The need (kind approved, package, count, days and items); null where there is none
		 */
		private static function approved( array &$appData ): ?array {

			$since = gmdate( Comments::TIME, time() - Approval::DAYS * 86400 );
			$recent = [];

			foreach( Approval::all( $appData ) as $list )
				foreach( $list as $approval )
					if( $approval['at'] >= $since )
						$recent[] = $approval;

			if( $recent === [] )
				return null;

			usort( $recent, static fn( array $a, array $b ): int => [ $b['at'], $b['id'] ] <=> [ $a['at'], $a['id'] ] );
			$items = [];

			foreach( array_slice( $recent, 0, self::LIST_MAX ) as $approval ) {

				$project = Scope::get( $appData, $approval['project'] );
				$client = Clients::get( $appData, $approval['client_id'] );
				$items[] = [ 'file' => $approval['file'], 'name' => $approval['title']. ( $approval['version'] === '' ? '' : ' v'. $approval['version'] ), 'project' => $approval['project'], 'project_title' => (string) ( $project['title'] ?? '' ),
					'client_id' => $approval['client_id'], 'client_title' => $client === null ? '' : Clients::title( $client ), 'at' => $approval['at'] ];
			}

			return [ 'kind' => 'approved', 'package' => \Nino\Modules\CrmMediareview::KEY, 'count' => count( $recent ), 'days' => Approval::DAYS, 'items' => $items ];
		}

		/**
		 *	The files of the folders of clients that have open comments of members, each with how many
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											A list of file (its id), name, folder (its id) and count; none where the index of Files cannot be read
		 */
		public static function scan( array &$appData ): array {

			$open = Comments::open( $appData );

			if( $open === [] || in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return [];

			$index = Store::read( $appData );
			$groups = [];
			$clients = [];
			$found = [];

			foreach( Clients::list( $appData ) as $client )
				$groups[Clients::group( (string) $client['number'] )] = true;

			foreach( $open as $id => $count ) {

				$file = $index['files'][$id] ?? null;

				if( is_array( $file ) === false || Access::medium( (string) $file['mime'] ) === false )
					continue;

				$folder = (string) $file['folder'];

				if( isset( $clients[$folder] ) === false )
					$clients[$folder] = isset( $index['folders'][$folder] ) === true && isset( $groups[(string) $index['folders'][$folder]['group']] ) === true;

				if( $clients[$folder] === true )
					$found[] = [ 'file' => (string) $id, 'name' => (string) $file['name'], 'folder' => $folder, 'count' => $count ];
			}

			return $found;
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Fresh;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\Pages;
	use Nino\Modules\CrmPortal\Projects;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\Files;

	/**
	 *	Start		What the package says on the start page and on the overview of a project in the portal: the row of a version that is ready for the approval (point action), the line of a project that has such versions (point need) and the
	 *						answers of the owner to the comments of the client's accounts that came in since the visit before this one (point fresh). All three are for the projects of the client itself: a guest of a released project is asked of nothing, and
	 *						nothing is said while a step of the gate is pending or the index of the files cannot be read. A version is ready where Approval::open() says it may be approved: the newest version of a title that is on the server, with no approval
	 *						and no later version approved, in a project that is open and is not held back.
	 *
	 *	@package						Dape/Nino
	 */
	class Start {

		/**
		 *	The versions of a client that are ready for the approval: for each title of each project of its own, the newest version that is on the server, where it may be approved
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		string		$only					The id of a project, '' for all of them
		 *
		 *	@return 	array											Each: project (as the portal has it), entry (the file), title (the name of the title), folder (the folder of the file)
		 *
		 *	@throws		\PDOException							The database cannot be read
		 */
		private static function ready( array &$appData, array $client, string $only = '' ): array {

			if( ( class_exists( Gate::class ) === true && Gate::pending( $appData, $client ) !== '' ) || in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return [];

			$found = [];

			foreach( Projects::of( $appData, $client ) as $project ) {

				$id = (string) $project['id'];

				if( $project['guest'] === true || $project['done'] === true || ( $only !== '' && $only !== $id ) )
					continue;

				$folder = Folders::of( $appData, $id );
				$scope = $folder === '' || Access::withheld( $appData, $id, (int) $client['id'] ) === true ? null : Scope::get( $appData, $id );

				if( $scope === null )
					continue;

				$approvals = Approval::ofProject( $appData, $id );

				foreach( Approval::titles( $appData, $folder ) as $title ) {

					$newest = null;

					foreach( $title['versions'] as $version )
						if( isset( $version['gone'] ) === false ) {
							$newest = $version;

							break;
						}

					if( $newest !== null && Files::allowed( $appData, $newest ) === true && Approval::open( $appData, $client, $scope, $newest, $approvals ) === true )
						$found[] = [ 'project' => $project, 'entry' => $newest, 'title' => (string) $title['title'], 'folder' => $folder ];
				}
			}

			return $found;
		}

		/**
		 *	'action': a row for each version that is ready for the approval
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context			The client among them
		 *
		 *	@return 	array											Rows of title, href, extra
		 */
		public static function rows( array &$appData, array &$context ): array {

			if( is_array( $context['client'] ?? null ) === false )
				return [];

			$rows = [];

			foreach( self::ready( $appData, $context['client'] ) as $one ) {

				$folder = Scope::fileOf( $appData, (string) $one['entry']['id'] )[1] ?? null;

				if( $folder === null )
					continue;

				$rows[] = [
					'title' => (string) $one['project']['title']. ' · '. $one['title'],
					'href'  => Post::page( $appData, [ $one['entry'], $folder, (string) $one['project']['id'] ] ),
					'extra' => View::plain( $appData, '/feature/crm-mediareview/start/ready' ),
				];
			}

			return $rows;
		}

		/**
		 *	'need': the line of a project that has versions ready for the approval, with the way to its preview
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function items( array &$appData, array $client, array $project, array &$context ): string {

			if( $project['guest'] !== false || self::ready( $appData, $client, (string) $project['id'] ) === [] )
				return '';

			$href = View::address( $appData, Pages::PROJECTS, '?project='. rawurlencode( (string) $project['id'] ). '&tab=preview' );

			return $href === '' ? '' : View::draw( $appData, 'need', [ '[[href]]' => View::esc( $href ) ], [], Player::TEMPLATES );
		}

		/**
		 *	'fresh': the answers of the owner that came in since the visit before this one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	int
		 */
		public static function fresh( array &$appData, array $client ): int {

			return array_sum( self::answers( $appData, $client ) );
		}

		/**
		 *	'fresh': where the news lead to: the preview of the project where one project holds them all, else the list of the projects
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		public static function href( array &$appData, array $client ): string {

			$projects = array_keys( array_filter( self::answers( $appData, $client ) ) );

			return View::address( $appData, Pages::PROJECTS, count( $projects ) === 1 ? '?project='. rawurlencode( (string) $projects[0] ). '&tab=preview' : '' );
		}

		/**
		 *	How many answers of the owner the comments of the accounts of the client got after the mark, on the files of the client's own projects
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array											The id of the project => the number
		 */
		private static function answers( array &$appData, array $client ): array {

			$counts = [];

			if( Fresh::since( $appData ) === null || in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				return $counts;

			$accounts = Accounts::accounts( $appData, (int) $client['id'] );

			foreach( Projects::of( $appData, $client ) as $project ) {

				$id = (string) $project['id'];
				$folder = $project['guest'] === true ? '' : Folders::of( $appData, $id );

				if( $folder === '' || Access::withheld( $appData, $id, (int) $client['id'] ) === true )
					continue;

				$files = array_values( array_filter( \Nino\Modules\Files\Store::files( $appData, $folder ), static fn( array $file ): bool => ( $file['visible'] ?? false ) === true && Access::medium( (string) $file['mime'] ) === true ) );
				$counted = Comments::counts( $appData, array_column( $files, 'id' ) );

				foreach( $files as $file )
					if( ( $counted[(string) $file['id']]['total'] ?? 0 ) > 0 )
						foreach( Comments::of( $appData, (string) $file['id'] ) as $comment )
							if( $comment['by']['kind'] === 'member' && in_array( $comment['by']['id'], $accounts, true ) === true )
								foreach( $comment['answers'] as $answer )
									if( $answer['by']['kind'] === 'owner' && Fresh::isNew( $appData, $answer['created'] ) === true )
										$counts[$id] = ( $counts[$id] ?? 0 ) + 1;
			}

			return $counts;
		}
	}
}

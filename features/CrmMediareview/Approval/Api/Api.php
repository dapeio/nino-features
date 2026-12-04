<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview\Approval {

	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\CrmFiles\Guard;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\CrmMediareview\Approval;
	use Nino\Modules\CrmMediareview\Status;
	use Nino\Modules\Files;

	/**
	 *	Api		The action of the endpoint of the CRM that is the approvals': crm-mediareview/approvals, for the permission of the CRM and for no other. It only reads: the owner gives no approval - what a customer approved is the customer's act, and there is
	 *						no action that writes, moves or deletes the record of one. The first thing it asks is the guard of CRM files (the permission, and an index of Files that can be read: 503 crm_files_index); the read runs through Guard::run(), so that a held
	 *						database is a 503 crm_busy.
	 *
	 *						crm-mediareview/approvals: project (the id of a project; one that is none, one that is not there and an id of no form are the one answer, 404 crm_mediareview_project) answers the approvals of the project, the newest first, and how many of its
	 *						titles are approved and how many are open. Each approval carries what the record keeps (id, file, project, title, version, name, sha256, note, at, member, client_id) and current: whether the file is still there (exists), the name it has at the time of the read, whether
	 *						its bytes were taken from the server (gone) and whether it is the version that was approved (same: the SHA-256 of the file at the time of the read is the one the record keeps). The address and the browser of the record are not told to the surface. Where the index of Files cannot be judged (Status::judged()) the answer says index false and carries the approvals alone: no current, no titles.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [ 'crm-mediareview/approvals' => [ self::class, 'apiApprovals' ] ];
		}

		/**
		 *	The approvals of a project: project (an id)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiApprovals( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Guard::run( $request, static function() use ( &$appData, &$request ): void {

				$id = Values::string( Values::posted(), 'project' );
				$project = preg_match( Projects::ID, $id ) === 1 ? Scope::get( $appData, $id ) : null;

				if( $project === null ) {
					\Nino\Http::fail( $request, 404, 'there is no such project', 'crm_mediareview_project', [], 'project' );

					return;
				}

				$approvals = Approval::ofProject( $appData, (string) $project['id'] );

				// An index that is not there - with approvals that name files - or cannot be read says nothing of the files: no word of whether a file is there, and no number - the approvals are records of the core and are told as they are
				if( Scope::state( $appData ) !== 'ok' && ( Status::judged( $appData ) === false || $approvals !== [] ) ) {
					\Nino\Http::ok( $request, [ 'project' => (string) $project['id'], 'index' => false, 'approvals' => $approvals ] );

					return;
				}

				$folder = Folders::of( $appData, (string) $project['id'] );

				\Nino\Http::ok( $request, [
					'project'   => (string) $project['id'],
					'index'     => true,
					'approvals' => array_map( static function( array $approval ) use ( &$appData ): array {

						$file = Files::file( $appData, $approval['file'] );

						return $approval + [ 'current' => [
							'exists' => $file !== null,
							'name'   => $file === null ? '' : (string) $file['name'],
							'gone'   => $file !== null && isset( $file['gone'] ) === true,
							'same'   => $file !== null && $approval['sha256'] !== '' && hash_equals( (string) $file['sha256'], $approval['sha256'] ),
						] ];
					}, $approvals ),
					'titles'    => Approval::count( $appData, $folder, $approvals ),
				] );
			} );
		}
	}
}

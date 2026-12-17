<?php
declare(strict_types=1);

namespace Nino\Modules\RoleDashboard {

	/**
	 *	Nino features					Role Dashboard panel: the roles that have a list of blocks and how
	 *												many blocks each list holds. The panel only reads. A workbench takes
	 *												the script and the words of a feature through a panel alone, and the
	 *												page the Dashboard shows needs both
	 */
	class Admin {

		public static function perm(): string {
			return '/_admin/role-dashboard/manage';
		}

		public static function actions(): array {
			return [ 'role-dashboard/list' => [ self::class, 'apiList' ] ];
		}

		public static function nav(): array {
			return [ 'role-dashboard', '/_admin/role-dashboard/nav', 90 ];
		}

		// The sign of the rail entry: Lucide layout-dashboard, geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>';
		}

		public static function assets(): array {
			return [
				\Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ),
				\Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ),
			];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The roles that have a list, in the order of the roles, each with the number of blocks the list holds as it
		 *	is read (see \Nino\Modules\RoleDashboard::blocks()); a role without a list, or with one that holds no valid
		 *	block, is not in the answer
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$roles = [];

			foreach( \Nino\Modules\Users\Roles::all( $appData ) as $id => $role ) {

				$count = count( \Nino\Modules\RoleDashboard::blocks( $appData, (string) $id ) );

				if( $count > 0 )
					$roles[] = [ 'id' => (string) $id, 'label' => is_string( $role['label'] ?? null ) === true && $role['label'] !== '' ? $role['label'] : (string) $id, 'blocks' => $count ];
			}

			\Nino\Http::ok( $request, [ 'roles' => $roles ] );
		}
	}
}

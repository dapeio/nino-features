<?php
declare(strict_types=1);

namespace Nino\Modules\RoleDashboard {

	/**
	 *	Nino features					Role Dashboard panel: an administrator sets up the list of blocks of
	 *												a role - tiles of the Dashboard, a row of actions, notes - and saves it as
	 *												a whole. role-dashboard/list answers the roles with the number of blocks of
	 *												each; role-dashboard/open the list of one role as it is stored, its stamp and
	 *												what can be put in it; role-dashboard/save writes the list of one role on that
	 *												stamp. All three are guarded with the right of the panel, which no role gets by
	 *												itself. A workbench takes the script and the words of a feature through a panel
	 *												alone, and the page the Dashboard shows needs both
	 */
	class Admin {

		public static function perm(): string {
			return '/_admin/role-dashboard/manage';
		}

		public static function actions(): array {
			return [
				'role-dashboard/list'	=> [ self::class, 'apiList' ],
				'role-dashboard/open'	=> [ self::class, 'apiOpen' ],
				'role-dashboard/save'	=> [ self::class, 'apiSave' ],
				'role-dashboard/preview'	=> [ self::class, 'apiPreview' ],
			];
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
		 *	The roles of the project in the order of the roles, each with the number of blocks its list holds as it is read
		 *	(see \Nino\Modules\RoleDashboard::blocks()): a role without a list has none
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

			foreach( \Nino\Modules\Users\Roles::all( $appData ) as $id => $role )
				$roles[] = [ 'id' => (string) $id, 'label' => self::_label( $role, (string) $id ), 'blocks' => count( \Nino\Modules\RoleDashboard::blocks( $appData, (string) $id ) ) ];

			\Nino\Http::ok( $request, [ 'roles' => $roles ] );
		}

		/**
		 *	The list of one role as it is stored, the stamp of the list, and what a person can put in it: the catalogue of the
		 *	tiles of the website - the titles, whatever the account that sets the list up may see (\Nino\Modules\Dashboard\Admin::catalogue()) -,
		 *	the name of the place each tile comes from, and the limits of a list. The panel is behind its own right, which is why
		 *	the titles of all tiles may be sent here and by no action of the Dashboard. An action carries its address as the workbench
		 *	writes it, for a person to read; the address is no field of the action when it is saved. Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOpen( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$role		= \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'role' );
			$roles	= \Nino\Modules\Users\Roles::all( $appData );

			if( array_key_exists( $role, $roles ) === false ) {
				\Nino\Http::fail( $request, 400, 'there is no such role', 'role_dashboard_role', [], 'role' );
				return;
			}

			$stamp = \Nino\Modules\RoleDashboard::stamp( $appData, $role );

			if( $stamp === null ) {
				\Nino\Http::fail( $request, 500, 'the lists could not be read', 'role_dashboard_stored' );
				return;
			}

			$blocks = \Nino\Modules\RoleDashboard::blocks( $appData, $role );

			$blocks = self::_shown( $appData, $blocks );

			$templates = [];

			foreach( \Nino\Modules\RoleDashboard::templates( $appData ) as $id => $list )
				$templates[] = [ 'id' => $id, 'blocks' => self::_shown( $appData, $list ) ];

			$catalogue = array_map( static fn( array $tile ): array => array_intersect_key( $tile, array_flip( [ 'name', 'label', 'kind', 'options', 'panel', 'replaces' ] ) ), \Nino\Modules\Dashboard\Admin::catalogue( $appData ) );

			\Nino\Http::ok( $request, [
				'role' 			=> $role,
				'label' 		=> self::_label( $roles[$role], $role ),
				'blocks' 		=> $blocks,
				'templates' => $templates,
				'stamp' 		=> $stamp,
				'catalogue' => $catalogue,
				'sources' 	=> self::_sources( $appData, array_column( $catalogue, 'name' ) ),
				'limits' 		=> [
					'blocks' 	=> \Nino\Modules\RoleDashboard::MAX_BLOCKS,
					'actions' => \Nino\Modules\RoleDashboard::MAX_ACTIONS,
					'word' 		=> \Nino\Modules\RoleDashboard::MAX_WORD,
					'note' 		=> \Nino\Modules\RoleDashboard::MAX_NOTE,
				],
			] );
		}

		/**
		 *	A list the way the panel reads it: every action with the address of its screen, for the one who sets the page up to read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$blocks				A list of blocks
		 *
		 *	@return 	array
		 */
		private static function _shown( array &$appData, array $blocks ): array {

			foreach( $blocks as $at => $block )
				if( $block['art'] === \Nino\Modules\RoleDashboard::ACTIONS )
					foreach( $block['items'] as $item => $action )
						$blocks[$at]['items'][$item]['address'] = \Nino\Modules\RoleDashboard::addressOf( $appData, $action );

			return $blocks;
		}

		/**
		 *	Write the list of one role, whole: a list with anything wrong in it is refused as a whole, with the block and the field it is
		 *	wrong at (see \Nino\Modules\RoleDashboard::problem()), and nothing is written. The stamp is the one open sent; a list that
		 *	was written since is a conflict (409), which a request that says `force` writes over. The answer holds the list as it is
		 *	stored and the stamp it has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data		= \Nino\Admin\Admin::postData();
			$role		= \Nino\Admin\Admin::postString( $data, 'role' );
			$stamp	= $data['stamp'] ?? null;

			if( array_key_exists( $role, \Nino\Modules\Users\Roles::all( $appData ) ) === false ) {
				\Nino\Http::fail( $request, 400, 'there is no such role', 'role_dashboard_role', [], 'role' );
				return;
			}

			$problem = \Nino\Modules\RoleDashboard::problem( $appData, $role, $data['blocks'] ?? null );

			if( $problem !== null ) {
				\Nino\Http::fail( $request, 400, 'the list is refused', $problem['code'], $problem['params'], $problem['field'] );
				return;
			}

			$list	= \Nino\Modules\RoleDashboard::normalize( $data['blocks'] ?? null );

			if( $list === null ) {
				\Nino\Http::fail( $request, 400, 'the list is refused', 'role_dashboard_blocks', [ \Nino\Modules\RoleDashboard::MAX_BLOCKS ], 'blocks' );
				return;
			}

			// A request that sends no stamp and does not force knows nothing of what is stored: it is the conflict it would be with another list
			$base		= ( $data['force'] ?? false ) === true ? null : ( is_string( $stamp ) === true ? $stamp : '' );
			$saved	= \Nino\Modules\RoleDashboard::save( $appData, $role, $list, $base );

			if( $saved === true ) {
				\Nino\Http::ok( $request, [ 'role' => $role, 'blocks' => $list, 'stamp' => \Nino\Modules\RoleDashboard::stampOf( $list ) ] );
				return;
			}

			match( $saved ) {
				\Nino\Modules\RoleDashboard::REFUSED_CHANGED	=> \Nino\Http::fail( $request, 409, 'the list was changed since it was opened', 'role_dashboard_changed', [], 'blocks' ),
				\Nino\Modules\RoleDashboard::REFUSED_FILE		=> \Nino\Http::fail( $request, 500, 'the lists could not be read', 'role_dashboard_stored' ),
				\Nino\Modules\RoleDashboard::REFUSED_WRITE		=> \Nino\Http::fail( $request, 500, 'the list could not be written', 'role_dashboard_write' ),
				default																					=> \Nino\Http::fail( $request, 400, 'the list is refused', 'role_dashboard_blocks', [ \Nino\Modules\RoleDashboard::MAX_BLOCKS ], 'blocks' ),
			};
		}

		/**
		 *	The preview of a draft list: the list is checked as save() checks it, and drawn with the rights of the account that is signed in
		 *	- never with more than it has, whatever the role may do - with a place holder for a tile the account may not see; what the role
		 *	lacks is told for each block. Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiPreview( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data		= \Nino\Admin\Admin::postData();
			$role		= \Nino\Admin\Admin::postString( $data, 'role' );

			if( array_key_exists( $role, \Nino\Modules\Users\Roles::all( $appData ) ) === false ) {
				\Nino\Http::fail( $request, 400, 'there is no such role', 'role_dashboard_role', [], 'role' );
				return;
			}

			$problem = \Nino\Modules\RoleDashboard::problem( $appData, $role, $data['blocks'] ?? null );

			if( $problem !== null ) {
				\Nino\Http::fail( $request, 400, 'the list is refused', $problem['code'], $problem['params'], $problem['field'] );
				return;
			}

			$list = \Nino\Modules\RoleDashboard::normalize( $data['blocks'] ?? null );

			if( $list === null ) {
				\Nino\Http::fail( $request, 400, 'the list is refused', 'role_dashboard_blocks', [ \Nino\Modules\RoleDashboard::MAX_BLOCKS ], 'blocks' );
				return;
			}

			$panels = \Nino\Admin\Admin::allPanels( $appData );

			\Nino\Http::ok( $request, [
				'role'			=> $role,
				'blocks'		=> \Nino\Modules\RoleDashboard::preview( $appData, $role, $list ),
				'rolesLink'	=> isset( $panels['roles'] ) === true && \Nino\Admin\Admin::mayUse( $appData, $panels['roles'] ) === true,
			] );
		}

		/**
		 *	The name of a role: its label, else its id
		 *
		 *	@param		mixed		$role					An entry of \Nino\Modules\Users\Roles::all()
		 *	@param		string		$id
		 *
		 *	@return 	string
		 */
		private static function _label( mixed $role, string $id ): string {
			return is_array( $role ) === true && is_string( $role['label'] ?? null ) === true && $role['label'] !== '' ? $role['label'] : $id;
		}

		/**
		 *	The name of the place each tile comes from, by the part of its name before the colon: the key of the label of the panel of that
		 *	uri - of the panel a tab stands in, for a tab - which the workbench names in the rail, else the name of the feature of that key that is on, in the language of the
		 *	workbench - and nothing for a source that is neither. Of the sources of $names only
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$names				The names of tiles
		 *
		 *	@return 	array											source => label key or name; the key stands where it is a key of the workbench's words
		 */
		private static function _sources( array &$appData, array $names ): array {

			$panels		= \Nino\Admin\Admin::allPanels( $appData );
			$features	= \Nino\Features::all( $appData );
			$locale		= \Nino\Admin\Admin::sessionLocale( $appData );
			$sources	= [];

			foreach( $names as $name ) {

				$source = (string) strstr( (string) $name, ':', true );

				if( array_key_exists( $source, $sources ) === true )
					continue;

				// A tab of a panel is named by the panel it stands in, which the rail names
				$shown = isset( $panels[$source] ) === true ? ( $panels[$source]['parent'] === '' ? $source : $panels[$source]['parent'] ) : '';

				if( $shown !== '' && isset( $panels[$shown] ) === true )
					$sources[$source] = $panels[$shown]['label'];
				elseif( is_array( $features[$source] ?? null ) === true && ( $features[$source]['active'] ?? false ) === true )
					$sources[$source] = \Nino\Features::localized( $features[$source]['name'] ?? '', $locale );
				else
					$sources[$source] = '';
			}

			return $sources;
		}
	}
}

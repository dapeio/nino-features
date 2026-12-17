/**
 *	Nino features
 *	admin.js		The Role Dashboard feature in the workbench, two things in one script:
 *							the page the Dashboard opens with for an account, and the panel that
 *							lists the roles which have one.
 *
 *							The page is a view of the Dashboard (Nino.admin.dashboard.views),
 *							answered by the callback of \Nino\Modules\RoleDashboard::views(): the
 *							server sends the blocks of the list of the role of the account that
 *							may be shown - each tile with the data the account may see - and the
 *							script stands them in a grid in the order of the list. A tile is
 *							drawn by the Dashboard's own Nino.admin.dashboard.tile(); a block of
 *							a kind this script does not know is left out. Where the Dashboard has
 *							no views - an older workbench - the script registers nothing and the
 *							panel alone is there.
 *
 *							The panel names the roles that have a list and the number of blocks
 *							in it. It only reads.
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// --- the page ------------------------------------------------------------

	const page = {

		/**
		 *	The kinds of block this script draws, by name: each draws the data of its block as an element, or null
		 */
		kinds : {

			tile : function( block ) {
				return block.tile !== null && typeof block.tile === 'object' ? Nino.admin.dashboard.tile( block.tile ) : null;
			},
		},

		/**
		 *	The page from the data the server sent for the view
		 *
		 *	@param		{Object}	data							{ blocks: [ { art, ... } ] }
		 *
		 *	@return		{Element|null}							The grid, null where there is no block to draw
		 */
		render : function( data ) {

			if( data === null || typeof data !== 'object' || Array.isArray( data.blocks ) === false )
				return null;

			const grid = dc.createElement('div');
			grid.id = 'admin-dashboard-role';
			grid.className = 'role-dashboard-grid';

			data.blocks.forEach( function( block ) {

				if( block === null || typeof block !== 'object' || Object.hasOwn( page.kinds, block.art ) === false )
					return;

				const element = page.kinds[block.art]( block );

				if( element !== null )
					grid.appendChild( element );
			} );

			return grid.children.length > 0 ? grid : null;
		},
	};

	// A Nino whose Dashboard has no views draws no page
	const hasViews = function() {
		return typeof Nino.admin.dashboard === 'object' && Nino.admin.dashboard !== null
			&& typeof Nino.admin.dashboard.views === 'object' && Nino.admin.dashboard.views !== null && typeof Nino.admin.dashboard.views.add === 'function'
			&& typeof Nino.admin.dashboard.tile === 'function';
	};

	if( hasViews() === true )
		Nino.admin.dashboard.views.add( 'redaktion', page.render );

	// --- the panel -----------------------------------------------------------

	// The roles with a list, the number of blocks of each, or the sentence that no role has one. The workbench shows a panel by calling
	// Nino.admin[ <uri> ].showCurrent(), and the uri has a hyphen: the panel stands under that name, not under a camel-case one
	Nino.admin['role-dashboard'] = Nino.adminUi.panel( {
		uri		: 'role-dashboard',
		mount	: 'role-dashboard-list',
		show	: 'always',
		render	: function( data, panel ) {

			const mount = panel.mount();
			const roles = Array.isArray( data.roles ) === true ? data.roles : [];

			mount.innerHTML = '';

			if( roles.length === 0 ) {
				mount.appendChild( Nino.adminUi.emptyState( Nino.content.getText('/_admin/role-dashboard/empty') ) );
				return;
			}

			mount.appendChild( Nino.adminUi.list( roles.map( function( role ) {
				return {
					key		: role.id,
					title	: role.label,
					detail	: role.blocks === 1
						? Nino.content.getText('/_admin/role-dashboard/count/one')
						: Nino.content.getText('/_admin/role-dashboard/count/many').replace( '%s', String( role.blocks ) ),
				};
			} ), { label : Nino.content.getText('/_admin/role-dashboard/list/label') } ) );
		},
	} );

	// What a test reaches: the page's own functions
	Nino.admin['role-dashboard'].page = page;

} )(window, document);

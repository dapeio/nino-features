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
 *							drawn by the Dashboard's own Nino.admin.dashboard.tile(); a row of
 *							actions is a card of buttons, each the word of the administrator, which
 *							follows the address the server wrote only where the router of the
 *							workbench reads it; a note is a card with the text of the administrator;
 *							a block of a kind this script does not know is left out. Where the Dashboard has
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

			/**
			 *	A card with a row of buttons, one for each action { word, address }. The address is a link only where the
			 *	Dashboard's own _href() has the router write it as it stands - the way a tile draws its links - and an action
			 *	without one has no button; a card without a button is none
			 */
			actions : function( block ) {

				if( Array.isArray( block.items ) === false )
					return null;

				const row = Nino.adminUi.el( 'div', 'role-dashboard-actions' );

				block.items.forEach( function( item ) {

					const href = item !== null && typeof item === 'object' && typeof item.word === 'string' && item.word !== '' ? page.href( item.address ) : null;

					if( href !== null )
						row.appendChild( Nino.adminUi.button( item.word, function() { page.follow( href ) }, { kind : 'secondary' } ) );
				} );

				if( row.children.length === 0 )
					return null;

				const card = Nino.adminUi.el( 'div', 'nino-admin-card' );
				card.dataset.art = 'actions';
				card.appendChild( row );

				return card;
			},

			/**
			 *	A card with the text of the administrator, as text: markup in it is shown as the characters it is made of
			 */
			note : function( block ) {

				if( typeof block.text !== 'string' || block.text === '' )
					return null;

				const card = Nino.adminUi.el( 'div', 'nino-admin-card' );
				card.dataset.art = 'note';
				card.appendChild( Nino.adminUi.el( 'p', 'role-dashboard-note', block.text ) );

				return card;
			},
		},

		/**
		 *	The address of an action as the router of the workbench writes it, null where the router does not read it (see
		 *	Nino.admin.dashboard._href())
		 *
		 *	@param		{*}					address
		 *
		 *	@return		{string|null}
		 */
		href : function( address ) {
			return typeof Nino.admin.dashboard._href === 'function' ? Nino.admin.dashboard._href( address ) : null;
		},

		/**
		 *	Go where a button of an action leads: the address that href() gave, followed as a link is. The router's own go()
		 *	moves within the screen that is on show and is no way from the Dashboard to another one
		 *
		 *	@param		{string}	href
		 *
		 *	@return		{void}
		 */
		follow : function( href ) {

			const link = dc.createElement('a');
			link.href = href;
			link.click();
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

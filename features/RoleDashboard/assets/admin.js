/**
 *	Nino features
 *	admin.js		The Role Dashboard feature in the workbench, two things in one script:
 *							the page the Dashboard opens with for an account, and the panel where an
 *							administrator sets up the list of blocks of each role.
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
 *							The panel is a work surface (Nino.adminUi.split()): the role is chosen at
 *							the head of the settings, under it stand the blocks of its list - a row each,
 *							with up, down and remove, opened to set the block up - and "Add block", and
 *							beside it the draft as a page. The list is saved whole by the bar at the foot
 *							(Nino.adminUi.saveBar()), on the stamp it was opened with: a list that
 *							another person saved since is a conflict, and the question is the workbench's
 *							(Nino.adminUi.conflict()). What was not saved is reported to the shell's
 *							registry of unsaved input, which asks before it is lost, and before the role is
 *							changed. The server checks every block and names the one that is wrong and its
 *							field, and the panel puts the sentence at that field.
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// --- the page ------------------------------------------------------------

	const page = {

		/**
		 *	The kinds of block this script draws, by name: each draws the data of its block as an element, or null
		 */
		kinds : {

			// A tile whose block says `big` draws its action as the main button of its card
			tile : function( block ) {
				return block.tile !== null && typeof block.tile === 'object' ? Nino.admin.dashboard.tile( block.tile, block.big === true ? { big : true } : undefined ) : null;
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

	// The mount of the panel, the name of its entry in the registry of unsaved input, and the ids of what it draws
	const MOUNT = 'role-dashboard-list';
	const ENTRY = 'role-dashboard';
	const PREFIX = 'role-dashboard';

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	/**
	 *	A word of the panel in the language of the interface: a fill /_admin/role-dashboard/<key>
	 *
	 *	@param		{string}		key
	 *	@param		{...*}			params			What goes where the text has %s
	 *
	 *	@return		{string}
	 */
	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/role-dashboard/'+ key ), ...params );
	};

	const copy = function( value ) {
		return JSON.parse( JSON.stringify( value ) );
	};

	// A map as the server sends it: an empty one comes as a list
	const plain = function( map ) {
		return map !== null && typeof map === 'object' && Array.isArray( map ) === false ? copy( map ) : {};
	};

	// What the screen holds: the roles, the role that is open with its list as it is typed and as it is saved, the stamp of the saved one, the
	// catalogue of the tiles, where each comes from and the limits of a list (the server's), which block is open to be set up, the fields of the
	// open ones by block, and the parts of the screen. A block has a number of its own, which is no part of what is saved
	const S = {
		roles			: [],
		role			: '',
		blocks		: [],
		saved			: '',
		stamp			: '',
		catalogue	: {},
		order			: [],
		replacing	: {},
		sources		: {},
		templates	: [],
		limits		: { blocks : 12, actions : 6, word : 40, note : 280 },
		open			: {},
		fields		: {},
		moves			: {},
		errors		: {},
		serial		: 0,
		view			: null,
	};

	const call = function( action, payload, done ) {
		Nino.admin['role-dashboard'].call( action, payload, done );
	};

	// --- the blocks as the screen holds them ---------------------------------------------------------------------------------

	/**
	 *	A block of the list as the server stored it, as the screen holds it: a tile has its options, the word of its action and whether
	 *	the action is the big one; a row of actions its actions - each with the address as it is typed, and where it leads - and a note its text
	 *
	 *	@param		{Object}		block
	 *
	 *	@return		{Object}
	 */
	const made = function( block ) {

		const held = { uid : ++S.serial, art : block.art };

		if( block.art === 'tile' ) {
			held.tile = block.tile;
			held.options = plain( block.options );
			held.action = typeof plain( block.words ).action === 'string' ? block.words.action : '';
			held.big = block.big === true;
		}
		else if( block.art === 'actions' )
			held.items = ( Array.isArray( block.items ) === true ? block.items : [] ).map( function( item ) {

				const address = typeof item.address === 'string' ? item.address : '';
				const at = { panel : item.panel, tab : item.tab ?? null, parts : copy( item.parts ?? [] ) };

				return { word : item.word, address : address, at : at, origin : { address : address, at : copy( at ) } };
			} );
		else
			held.text = typeof block.text === 'string' ? block.text : '';

		return held;
	};

	/**
	 *	What a block is when it is saved: the form the server stores
	 *
	 *	@param		{Object}		block					A block as the screen holds it, its actions with an address that leads somewhere
	 *
	 *	@return		{Object}
	 */
	const payload = function( block ) {

		if( block.art === 'tile' )
			return Object.assign( { art : 'tile', tile : block.tile, options : block.options, words : block.action.trim() === '' ? {} : { action : block.action.trim() } }, block.big === true ? { big : true } : {} );

		if( block.art === 'actions' )
			return { art : 'actions', items : block.items.map( function( item ) { return { word : item.word.trim(), panel : item.at.panel, tab : item.at.tab, parts : item.at.parts } } ) };

		return { art : 'note', text : block.text.trim() };
	};

	// The list as it is on the screen, as one text: an action whose address leads nowhere is the address as it is typed. Two lists are the same where this is
	const signature = function() {

		return JSON.stringify( S.blocks.map( function( block ) {

			if( block.art !== 'actions' )
				return payload( block );

			return { art : 'actions', items : block.items.map( function( item ) { return [ item.word.trim(), item.at, item.at === null ? item.address.trim() : '' ] } ) };
		} ) );
	};

	const isDirty = function() {
		return S.view !== null && signature() !== S.saved;
	};

	// --- what the catalogue says of a block ----------------------------------------------------------------------------------

	// The tile that stands in the end for a tile of the list: a tile that is replaced is shown as the one that replaces it
	const standing = function( name ) {

		for( let step = 0; step < 4 && Object.hasOwn( S.replacing, name ) === true; step++ )
			name = S.replacing[name];

		return name;
	};

	const entryOf = function( name ) {
		return S.catalogue[ standing( name ) ] ?? S.catalogue[name] ?? null;
	};

	// Where a tile comes from, in the words of the workbench: the panel it belongs to, the feature, or - for the tiles of the types of elements - the types
	const sourceOf = function( name ) {

		const source = name.split(':')[0];

		if( source === 'elements' )
			return word('group/elements');

		const label = Object.hasOwn( S.sources, source ) === true ? Nino.adminUi.text( S.sources[source] ) : '';

		return label === '' ? word('group/other') : label;
	};

	const kindWord = function( entry ) {
		return word( entry.kind === 'todo' ? 'kind/todo' : 'kind/stock' );
	};

	const titleOf = function( block ) {

		if( block.art === 'actions' )
			return word('art/actions');

		if( block.art === 'note' )
			return word('art/note');

		const entry = entryOf( block.tile );

		return entry === null ? block.tile : Nino.adminUi.text( entry.label );
	};

	// The short line under the title of a block: what it is and what is set up in it
	const detailOf = function( block ) {

		if( block.art === 'actions' ) {

			const words = block.items.map( function( item ) { return item.word.trim() } ).filter( function( text ) { return text !== '' } );

			return words.length === 0 ? word('row/actions-none') : words.join(' · ');
		}

		if( block.art === 'note' ) {

			const text = block.text.trim();

			return text === '' ? word('row/note-empty') : ( text.length > 60 ? text.slice( 0, 60 )+ '…' : text );
		}

		const entry = entryOf( block.tile );

		if( entry === null )
			return word('row/unseen');

		return [ sourceOf( block.tile ), kindWord( entry ) ].concat( block.big === true ? [ word('row/big') ] : [] ).join(' · ');
	};

	// --- the preview: the draft as a page, as the account that sets it up sees it ------------------------------------------------

	// The page is drawn by the server with the rights of this account, never with more: what the account may not see stands as a place
	// holder with a title and no data. What the role would not see is told in the row of the block. The server is asked when the hand rests,
	// one request at a time; what was asked last is drawn
	const PREVIEW_WAIT = 600;

	const P = { entries : [], uids : [], kept : [], rolesLink : false, timer : null, busy : false, queued : false, failed : false, serial : 0 };

	const roleName = function() {

		const role = S.roles.find( function( entry ) { return entry.id === S.role } );

		return role === undefined ? S.role : role.label;
	};

	// The blocks of the draft as the server can read them, each with the place it has in the draft: an action that is not finished, a note
	// with no text are left out of the question, as they are left out of the page
	const sendable = function() {

		const blocks = [];
		const uids = [];
		const kept = [];

		S.blocks.forEach( function( block ) {

			if( block.art === 'note' && block.text.trim() === '' )
				return;

			if( block.art === 'actions' ) {

				// An action that has a word and a screen: one that was just added has an empty panel, which the server would refuse
				const items = block.items.filter( function( item ) { return item.word.trim() !== '' && item.at !== null && item.at.panel !== '' } );

				if( items.length === 0 )
					return;

				kept.push( items );

				blocks.push( { art : 'actions', items : items.map( function( item ) { return { word : item.word.trim(), panel : item.at.panel, tab : item.at.tab, parts : item.at.parts } } ) } );
			}
			else {
				blocks.push( payload( block ) );
				kept.push( null );
			}

			uids.push( block.uid );
		} );

		return { blocks : blocks, uids : uids, kept : kept };
	};

	const noteOf = function( text ) {
		return el( 'p', 'nino-admin-hint role-dashboard-lack', text );
	};

	// What the server said of each block, as a sentence under its row
	const paintNotes = function() {

		S.blocks.forEach( function( block ) {

			const row = rowOf( block );

			if( row === null )
				return;

			row.querySelectorAll('.role-dashboard-notes').forEach( function( old ) { old.remove() } );

			const at = P.uids.indexOf( block.uid );
			const entry = at === -1 ? null : P.entries[at];

			if( entry === null )
				return;

			const lines = [];

			if( entry.state === 'hidden' )
				lines.push( noteOf( word('msg/hidden') ) );
			else if( entry.state === 'twice' )
				lines.push( noteOf( word('msg/twice') ) );
			else if( entry.state === 'empty' )
				lines.push( noteOf( word('msg/empty') ) );

			entry.lack.forEach( function( lack ) {

				const area = Nino.adminUi.text( lack.area );
				const line = noteOf( lack.item === null || lack.item === undefined ? word( 'msg/lacks', roleName(), area ) : word( 'msg/lacks-action', roleName(), P.kept[at] === null || P.kept[at][lack.item] === undefined ? '' : P.kept[at][lack.item].word, area ) );

				// The way to the roles, where the account may open them
				if( P.rolesLink === true ) {

					const link = el( 'a', 'nino-admin-linkbutton', word('label/roles') );

					link.href = Nino.admin.router.href( 'roles', [ S.role ] );
					line.appendChild( dc.createTextNode(' ') );
					line.appendChild( link );
				}

				lines.push( line );
			} );

			if( lines.length === 0 )
				return;

			const notes = el( 'div', 'role-dashboard-notes' );

			lines.forEach( function( line ) { notes.appendChild( line ) } );
			row.insertBefore( notes, row.children[1] ?? null );
		} );
	};

	// The last answer as a page. It cannot be used: the buttons of its cards lead nowhere, so that the draft is not left by a click
	const drawPreview = function() {

		if( S.view === null )
			return;

		const preview = S.view.preview;

		preview.innerHTML = '';
		preview.appendChild( Nino.adminUi.hint( word('preview/head') ) );

		if( P.failed === true )
			preview.appendChild( Nino.adminUi.hint( word('preview/failed') ) );

		const grid = el( 'div', 'role-dashboard-grid' );

		P.entries.forEach( function( entry, at ) {

			if( S.blocks.some( function( block ) { return block.uid === P.uids[at] } ) === false )
				return;

			let card = null;

			if( entry.state === 'shown' && entry.block !== undefined && Object.hasOwn( page.kinds, entry.block.art ) === true )
				card = page.kinds[entry.block.art]( entry.block );
			else if( entry.state === 'hidden' ) {

				card = el( 'div', 'nino-admin-card role-dashboard-hidden' );
				card.dataset.art = 'hidden';
				card.appendChild( el( 'strong', '', typeof entry.label === 'string' && entry.label !== '' ? Nino.adminUi.text( entry.label ) : String( ( S.blocks.find( function( block ) { return block.uid === P.uids[at] } ) ?? {} ).tile ?? '' ) ) );
				card.appendChild( el( 'p', 'role-dashboard-note', word('preview/hidden') ) );
			}

			if( card !== null )
				grid.appendChild( card );
		} );

		if( grid.children.length === 0 ) {
			preview.appendChild( Nino.adminUi.emptyState( word( S.blocks.length === 0 ? 'preview/empty' : 'preview/none' ) ) );
			return;
		}

		grid.inert = true;
		grid.setAttribute( 'inert', '' );
		preview.appendChild( grid );
	};

	// Ask the server for the draft as a page: one request at a time, and the draft as it stands when it is sent
	const previewNow = function() {

		wn.clearTimeout( P.timer );
		P.timer = null;

		if( S.view === null || S.role === '' )
			return;

		if( P.busy === true ) {
			P.queued = true;
			return;
		}

		const sent = sendable();
		const role = S.role;
		const serial = ++P.serial;

		P.busy = true;
		P.queued = false;

		call( 'preview', { role : role, blocks : sent.blocks }, function( status, response ) {

			P.busy = false;

			if( serial === P.serial && role === S.role && S.view !== null ) {

				if( status === 200 && response !== null && typeof response === 'object' && Array.isArray( response.blocks ) === true ) {
					P.entries = response.blocks;
					P.uids = sent.uids;
					P.kept = sent.kept;
					P.rolesLink = response.rolesLink === true;
					P.failed = false;
				}
				else
					P.failed = true;

				drawPreview();
				paintNotes();
			}

			if( P.queued === true )
				previewNow();
		} );
	};

	// The draft was changed: it is drawn from the last answer, and asked for when the hand rests
	const paintPreview = function() {

		if( S.view === null )
			return;

		drawPreview();
		paintNotes();
		wn.clearTimeout( P.timer );
		P.timer = wn.setTimeout( previewNow, PREVIEW_WAIT );
	};

	const rowOf = function( block ) {
		return Array.from( S.view.blocks.querySelectorAll('li.nino-admin-list-row') ).find( function( row ) { return row.dataset.row === String( block.uid ) } ) ?? null;
	};

	// The bar says what is the case, the row says what is in the block, the preview shows the page
	const changed = function( block ) {

		if( S.view === null )
			return;

		S.view.bar.set( { dirty : isDirty() } );

		if( block !== undefined ) {

			const row = rowOf( block );

			if( row !== null ) {
				row.querySelector('strong').textContent = titleOf( block );
				row.querySelector('small').textContent = detailOf( block );
			}
		}

		paintPreview();
	};

	// --- the fields of an open block -----------------------------------------------------------------------------------------

	// The place of a field, by the name the server gives it (blocks.<n>.<field>), so that a refusal finds it
	const known = function( block, name, wrapper, control ) {

		S.fields[block.uid] = S.fields[block.uid] ?? {};
		S.fields[block.uid][name] = { wrapper : wrapper, control : control };
	};

	const controlOf = function( field ) {
		return field.querySelector('input, textarea, select');
	};

	// What a person typed into a field is dropped as an error until the next input: the sentence at the field goes with the input
	const forget = function( editor ) {
		Nino.adminUi.clearFieldErrors( editor );
	};

	const tileEditor = function( block, editor ) {

		const entry = entryOf( block.tile );
		const grid = el( 'div', 'nino-admin-fieldgrid' );

		if( entry === null )
			editor.appendChild( Nino.adminUi.hint( word('row/unseen') ) );

		const said = Nino.adminUi.textField( { key : 'action', label : word('field/word'), value : block.action, maxLength : S.limits.word, help : word('hint/word'),
			onInput : function( value ) { forget( editor ); block.action = value; changed( block ) } } );

		known( block, 'words.action', said, controlOf( said ) );
		grid.appendChild( said );

		const big = Nino.adminUi.switchField( { key : 'big', checked : block.big, label : word('field/big'), help : word('hint/big') } );

		controlOf( big ).addEventListener( 'change', function() {
			block.big = controlOf( big ).checked === true;
			changed( block );
		} );
		grid.appendChild( big );

		// The options the tile declares, each as the kind it says: a number in bounds or a switch. An option of another kind is left to the tile's own default
		const options = entry === null ? {} : plain( entry.options );

		Object.keys( options ).forEach( function( key ) {

			const spec = options[key];

			if( spec === null || typeof spec !== 'object' )
				return;

			const label = Nino.adminUi.text( spec.label );
			const value = Object.hasOwn( block.options, key ) === true ? block.options[key] : spec.default;

			if( spec.kind === 'int' ) {

				const field = Nino.adminUi.numberField( { key : key, label : label, value : value, min : spec.min, max : spec.max, step : 1 } );
				const input = controlOf( field );

				// A number that is in bounds is the option; one that is not is put back to the option when the field is left
				input.addEventListener( 'input', function() {

					const number = Nino.adminUi.numberOf( input.value );

					if( number !== null && Number.isInteger( number ) === true && number >= spec.min && number <= spec.max ) {
						block.options[key] = number;
						changed( block );
					}
				} );
				input.addEventListener( 'change', function() {
					input.value = String( Object.hasOwn( block.options, key ) === true ? block.options[key] : spec.default );
				} );
				grid.appendChild( field );
			}
			else if( spec.kind === 'bool' ) {

				const field = Nino.adminUi.switchField( { key : key, checked : value === true, label : label } );

				controlOf( field ).addEventListener( 'change', function() {
					block.options[key] = controlOf( field ).checked === true;
					changed( block );
				} );
				grid.appendChild( field );
			}
		} );

		editor.appendChild( grid );
	};

	// Where an address leads, read by the router of the workbench - the same that reads the address bar - and written the way a block stores it
	const addressAt = function( text ) {

		const router = Nino.admin.router;
		const read = router.read( text );

		if( read === null )
			return null;

		return { panel : read.panel, tab : read.tab, parts : read.parts.map( function( part, at ) { return read.words[at] === true ? { word : part } : part } ) };
	};

	// What an address is for another tab: its hash, so that it opens at the screen it names. Only an address the router read gets here
	const testHref = function( text ) {

		const typed = text.trim();
		const hash = typed.indexOf('#');

		return '#'+ ( hash === -1 ? typed : typed.slice( hash + 1 ) );
	};

	const actionsEditor = function( block, editor ) {

		const list = el( 'div', 'role-dashboard-actions-edit' );

		const draw = function() {

			list.innerHTML = '';

			block.items.forEach( function( item, at ) {

				const group = el( 'fieldset', 'role-dashboard-action' );
				const legend = el( 'legend', '', word( 'label/action-n', at + 1 ) );
				const grid = el( 'div', 'nino-admin-fieldgrid' );

				group.appendChild( legend );

				const said = Nino.adminUi.textField( { key : 'word', label : word('field/action-word'), value : item.word, maxLength : S.limits.word, required : true,
					onInput : function( value ) { forget( group ); item.word = value; changed( block ) } } );
				const where = Nino.adminUi.textField( { key : 'address', label : word('field/address'), value : item.address, required : true, help : word('hint/address'),
					onInput : function( value ) {
						forget( group );
						item.address = value;
						item.at = value.trim() === item.origin.address ? copy( item.origin.at ) : addressAt( value );
						test.hidden = item.at === null;
						test.href = item.at === null ? '' : testHref( value );
						changed( block );
					} } );

				const test = el( 'a', 'nino-admin-linkbutton', word('label/test') );

				test.target = '_blank';
				test.rel = 'noopener';
				test.hidden = item.at === null;
				test.href = item.at === null ? '' : testHref( item.address );

				known( block, 'items.'+ at+ '.word', said, controlOf( said ) );
				known( block, 'items.'+ at+ '.address', where, controlOf( where ) );

				grid.appendChild( said );
				grid.appendChild( where );

				const row = el( 'div', 'role-dashboard-action-tools' );

				row.appendChild( test );
				row.appendChild( Nino.adminUi.iconButton( 'trash-2', word( 'label/action-remove', at + 1 ), function() {

					block.items.splice( at, 1 );
					S.fields[block.uid] = {};
					changed( block );
					draw().focus();
				}, { small : true, danger : true } ) );

				group.appendChild( grid );
				group.appendChild( row );
				list.appendChild( group );
			} );

			const full = block.items.length >= S.limits.actions;
			const add = Nino.adminUi.button( word('label/action-add'), function() {

				block.items.push( { word : '', address : '', at : null, origin : { address : '', at : null } } );
				changed( block );
				draw();

				const groups = list.querySelectorAll('fieldset');

				controlOf( groups[ groups.length - 1 ] ).focus();
			}, { id : PREFIX+ '-add-action-'+ block.uid, kind : 'secondary' } );

			add.disabled = full;
			list.appendChild( add );

			if( full === true )
				list.appendChild( Nino.adminUi.hint( word( 'msg/actions-full', S.limits.actions ) ) );

			return add;
		};

		draw();
		editor.appendChild( list );
	};

	const noteEditor = function( block, editor ) {

		const field = Nino.adminUi.textField( { key : 'text', label : word('field/note'), value : block.text, maxLength : S.limits.note, counter : true, help : word('hint/note'), required : true,
			onInput : function( value ) { forget( editor ); block.text = value; changed( block ) } } );

		known( block, 'text', field, controlOf( field ) );
		editor.appendChild( field );
	};

	// The place of the sentence for a refusal that has no field of its own - a tile the website does not have, a row of no action: the top of the block
	const editorOf = function( block ) {

		const editor = el( 'div', 'role-dashboard-edit' );

		S.fields[block.uid] = {};
		editor.id = PREFIX+ '-edit-'+ block.uid;
		editor.appendChild( el( 'div', 'role-dashboard-edit-error' ) );

		if( block.art === 'tile' )
			tileEditor( block, editor );
		else if( block.art === 'actions' )
			actionsEditor( block, editor );
		else
			noteEditor( block, editor );

		return editor;
	};

	// --- the list of blocks ---------------------------------------------------------------------------------------------------

	const buttonOf = function( row ) {
		return row === null ? null : row.querySelector('.nino-admin-row-open');
	};

	// Open the block to set it up, or close it: the editor stands in the row, under its line
	const toggle = function( block ) {

		const row = rowOf( block );
		const opener = buttonOf( row );
		const opened = S.open[block.uid] === true;

		if( opened === true ) {

			delete S.open[block.uid];
			delete S.fields[block.uid];
			row.querySelectorAll('.role-dashboard-edit').forEach( function( editor ) { editor.remove() } );
		}
		else {
			S.open[block.uid] = true;
			row.appendChild( editorOf( block ) );
		}

		if( opener !== null )
			opener.setAttribute( 'aria-expanded', opened === true ? 'false' : 'true' );
	};

	const move = function( from, to ) {

		if( to < 0 || to >= S.blocks.length )
			return;

		S.blocks.splice( to, 0, S.blocks.splice( from, 1 )[0] );
		draw();
		changed();

		// The focus stays on the row that was moved: on the same button, or - at the end of the list, where it is off - on the other one
		const buttons = S.moves[ S.blocks[to].uid ];
		const stay = buttons[ from < to ? 1 : 0 ];

		( stay.disabled === true ? buttons[ from < to ? 0 : 1 ] : stay ).focus();
	};

	const remove = function( at ) {

		const gone = S.blocks.splice( at, 1 )[0];

		delete S.open[gone.uid];
		delete S.fields[gone.uid];
		draw();
		changed();

		const next = S.blocks[ Math.min( at, S.blocks.length - 1 ) ];
		const target = next === undefined ? S.view.add : buttonOf( rowOf( next ) );

		if( target !== null )
			target.focus();
	};

	// The list as rows: what a block is, in a line; the arrows and the removal at the end of it
	const draw = function() {

		const mount = S.view.blocks;

		mount.innerHTML = '';
		S.fields = {};
		S.moves = {};

		if( S.blocks.length === 0 )
			mount.appendChild( Nino.adminUi.emptyState( word('empty/list') ) );
		else {

			const rows = S.blocks.map( function( block, at ) {

				const name = titleOf( block );
				const up = Nino.adminUi.iconButton( 'arrow-up', word( 'label/move-up', name ), function() { move( at, at - 1 ) }, { small : true, disabled : at === 0 } );
				const down = Nino.adminUi.iconButton( 'arrow-down', word( 'label/move-down', name ), function() { move( at, at + 1 ) }, { small : true, disabled : at === S.blocks.length - 1 } );
				const drop = Nino.adminUi.iconButton( 'trash-2', word( 'label/remove', name ), function() { remove( at ) }, { small : true, danger : true } );

				S.moves[block.uid] = [ up, down ];

				return { key : block.uid, title : name, detail : detailOf( block ), onOpen : function() { toggle( block ) }, actions : [ up, down, drop ] };
			} );

			mount.appendChild( Nino.adminUi.list( rows, { label : word('list/label') } ) );

			S.blocks.forEach( function( block ) {

				const opener = buttonOf( rowOf( block ) );

				if( opener !== null )
					opener.setAttribute( 'aria-expanded', 'false' );

				if( S.open[block.uid] === true ) {
					delete S.open[block.uid];
					toggle( block );
				}
			} );
		}

		const full = S.blocks.length >= S.limits.blocks;

		S.view.add.disabled = full;
		S.view.template.hidden = S.templates.length === 0;
		S.view.full.hidden = full === false;
		S.view.full.textContent = full === true ? word( 'msg/full', S.limits.blocks ) : '';
		paintPreview();
	};

	// A new block of a kind: a tile with the options of the catalogue left to the tile, a row with one action to fill in, a note with no text
	const blank = function( pick ) {

		if( pick === 'actions' )
			return made( { art : 'actions', items : [ { word : '', panel : '', tab : null, parts : [] } ] } );

		if( pick === 'note' )
			return made( { art : 'note', text : '' } );

		return made( { art : 'tile', tile : pick.slice( 5 ), options : [], words : [] } );
	};

	// What can be put in: the two kinds of block of the administrator, then the tiles of the website by where they come from - the ones the list holds already left out,
	// and the ones another tile stands in for. Two tiles of one title are told apart by their kind, a tile that is a count from one that is a task
	const offered = function() {

		const own = word('group/own');
		const items = [
			{ value : 'actions', label : word('art/actions'), description : word('desc/actions'), group : own },
			{ value : 'note', label : word('art/note'), description : word('desc/note'), group : own },
		];
		const held = S.blocks.filter( function( block ) { return block.art === 'tile' } ).map( function( block ) { return standing( block.tile ) } );
		const replaced = Object.keys( S.replacing );

		S.order.forEach( function( name ) {

			const entry = S.catalogue[name];

			if( replaced.indexOf( name ) !== -1 || held.indexOf( name ) !== -1 )
				return;

			items.push( { value : 'tile:'+ name, label : Nino.adminUi.text( entry.label ), description : word( 'desc/tile', kindWord( entry ) ), group : sourceOf( name ) } );
		} );

		return items;
	};

	const add = function() {

		Nino.adminUi.pickDialog( {
			title		: word('title/add'),
			items		: offered(),
			search	: word('search/add'),
			empty		: word('empty/add'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: S.view.add,
			onChoose : function( value ) {

				const block = blank( value );

				S.blocks.push( block );
				S.open[block.uid] = true;
				draw();
				changed();

				// The focus goes to the first field of the block that is new: it is set up there
				const editor = rowOf( block ).querySelector('.role-dashboard-edit');
				const field = editor === null ? null : editor.querySelector('input, textarea');

				if( field !== null )
					field.focus();
			},
		} );
	};

	// "Fill from template": the list of the draft is the list of a template of this website. The templates are the server's - what the website does not have
	// is not in them - and nothing is written before Save. A draft that holds blocks is replaced after one question: the work typed and not saved is what goes
	// The words of each template, by its id: a template the script has no words for is not offered
	const templateWords = function( id ) {

		if( id === 'blog' )
			return { label : word('template/blog'), description : word('template/blog-desc') };

		if( id === 'website' )
			return { label : word('template/website'), description : word('template/website-desc') };

		return null;
	};

	const fill = function() {

		const opener = S.view.template;

		Nino.adminUi.pickDialog( {
			title		: word('title/template'),
			items		: S.templates.map( function( entry ) {
				const said = templateWords( entry.id );

				return { value : entry.id, label : said.label, description : said.description };
			} ),
			search	: word('search/template'),
			empty		: word('empty/template'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: opener,
			onChoose : function( value ) {

				const entry = S.templates.find( function( found ) { return found.id === value } );

				if( entry === undefined )
					return;

				const apply = function() {

					S.blocks = entry.blocks.map( made );
					S.open = {};
					draw();
					changed();
					opener.focus();
				};

				if( S.blocks.length === 0 ) {
					apply();
					return;
				}

				Nino.adminUi.confirm( 'destructive', {
					title			: word('confirm/template-title'),
					message		: word( 'confirm/template', templateWords( entry.id ).label ),
					visitors	: false,
					yes				: word('confirm/template-title'),
					no				: Nino.content.getText('/_admin/common/label/cancel'),
					opener		: opener,
					onChoose	: function( ok ) {

						if( ok === true )
							apply();
					},
				} );
			},
		} );
	};

	// --- saving ---------------------------------------------------------------------------------------------------------------

	// The field of a refusal, as the server names it - blocks.<n>[.<field>] - and what it says: the block is opened, and the sentence stands at the field
	const refused = function( status, response ) {

		const bar = S.view.bar;
		const text = Nino.adminUi.api.errorText( status, response, '/_admin/role-dashboard/error/save' );

		bar.line.error( status, response, '/_admin/role-dashboard/error/save' );

		const at = response !== null && typeof response === 'object' && typeof response.field === 'string' ? /^blocks\.(\d+)(?:\.(.+))?$/.exec( response.field ) : null;
		const block = at === null ? undefined : S.blocks[ Number( at[1] ) ];

		if( block === undefined )
			return;

		if( S.open[block.uid] !== true )
			toggle( block );

		const editor = rowOf( block ).querySelector('.role-dashboard-edit');
		const field = at[2] === undefined ? undefined : S.fields[block.uid][at[2]];

		forget( editor );

		if( field === undefined ) {
			Nino.adminUi.fieldError( editor.querySelector('.role-dashboard-edit-error'), null, PREFIX+ '-error-'+ block.uid, text );
			buttonOf( rowOf( block ) ).focus();
			return;
		}

		Nino.adminUi.fieldError( field.wrapper, field.control, PREFIX+ '-error-'+ block.uid, text );
		field.control.focus();
	};

	// What the screen can say is wrong before it asks: an action with no word, or an address that leads nowhere. The first of them is opened and has the focus
	const wrong = function() {

		for( let at = 0; at < S.blocks.length; at++ ) {

			const block = S.blocks[at];

			if( block.art !== 'actions' )
				continue;

			for( let item = 0; item < block.items.length; item++ ) {

				const one = block.items[item];
				const name = one.word.trim() === '' ? 'word' : ( one.at === null ? 'address' : '' );

				if( name === '' )
					continue;

				if( S.open[block.uid] !== true )
					toggle( block );

				const field = S.fields[block.uid][ 'items.'+ item+ '.'+ name ];
				const label = word( name === 'word' ? 'field/action-word' : 'field/address' );
				const text = name === 'word' || one.address.trim() === '' ? Nino.adminUi.format( Nino.content.getText('/_admin/common/error/missing'), label ) : word('error/address');

				forget( rowOf( block ) );
				Nino.adminUi.fieldError( field.wrapper, field.control, PREFIX+ '-error-'+ block.uid, text );
				field.control.focus();

				return true;
			}
		}

		return false;
	};

	// The role of the screen is the one the server has: the list as it is stored and the stamp it has
	const adopt = function( data ) {

		S.role = data.role;
		S.stamp = data.stamp;
		S.blocks = data.blocks.map( made );
		S.open = {};
		S.catalogue = {};
		S.order = [];
		S.replacing = {};
		S.sources = plain( data.sources );
		S.templates = Array.isArray( data.templates ) === true ? data.templates.filter( function( entry ) { return typeof entry === 'object' && entry !== null && typeof entry.id === 'string' && templateWords( entry.id ) !== null && Array.isArray( entry.blocks ) === true && entry.blocks.length > 0 } ) : [];
		S.limits = Object.assign( S.limits, plain( data.limits ) );

		( Array.isArray( data.catalogue ) === true ? data.catalogue : [] ).forEach( function( entry ) {

			S.catalogue[entry.name] = entry;
			S.order.push( entry.name );

			if( typeof entry.replaces === 'string' && entry.replaces !== '' )
				S.replacing[entry.replaces] = entry.name;
		} );

		S.saved = signature();
	};

	// The count of a role in the choice of roles, as the list stands
	const counted = function() {

		const role = S.roles.find( function( entry ) { return entry.id === S.role } );

		if( role !== undefined )
			role.blocks = S.blocks.length;

		Array.from( S.view.select.querySelector('select').children ).forEach( function( option ) {

			const entry = S.roles.find( function( found ) { return found.id === option.value } );

			if( entry !== undefined )
				option.textContent = roleLabel( entry );
		} );
	};

	// The role asked for, drawn as the server has it
	const show = function( data ) {

		adopt( data );
		P.entries = [];
		P.uids = [];
		P.kept = [];
		P.failed = false;
		draw();
		S.view.bar.set( { dirty : false } );
		counted();
		previewNow();
	};

	// A list that another tab or another person saved since: the workbench asks what to do - Reload shows what is there, Overwrite saves this list over it
	const conflict = function( status, response, done ) {

		Nino.adminUi.conflict( {
			opener			: S.view.bar.save,
			message			: Nino.adminUi.api.errorText( status, response, '/_admin/role-dashboard/error/save' ),
			onCancel		: function() { done( false ) },
			onReload		: function() {

				open( S.role, function() {
					Nino.adminUi.say( word('msg/reloaded'), { kind : 'info' } );
					done( true );
				} );
			},
			onOverwrite	: function() { save( true, done ) },
		} );
	};

	/**
	 *	Save the list of the role: on the stamp it was opened with, or - where the person answered a conflict with Overwrite - over whatever is stored
	 *
	 *	@param		{boolean}		force
	 *	@param		{Function}	done					done( ok )
	 *
	 *	@return		{void}
	 */
	const save = function( force, done ) {

		const bar = S.view.bar;

		Nino.adminUi.clearFieldErrors( S.view.blocks );

		if( wrong() === true ) {
			bar.line.fail( word('error/fix') );
			done( false );
			return;
		}

		bar.line.saving();

		call( 'save', { role : S.role, blocks : S.blocks.map( payload ), stamp : S.stamp, force : force }, function( status, response ) {

			if( status === 200 ) {

				S.stamp = response.stamp;
				S.saved = signature();
				counted();
				done( true );
				return;
			}

			if( response !== null && typeof response === 'object' && response.code === 'role_dashboard_changed' ) {
				bar.line.error( status, response, '/_admin/role-dashboard/error/save' );
				conflict( status, response, done );
				return;
			}

			refused( status, response );
			done( false );
		} );
	};

	// The draft is given up where the person left the screen without saving it: what the shell's question was answered with. The list is what it was
	// saved as, so that the screen is asked for when it is shown anew
	const discard = function() {

		if( S.view !== null )
			S.saved = signature();
	};

	// --- the screen -----------------------------------------------------------------------------------------------------------

	const roleLabel = function( role ) {
		return word( 'label/role-option', role.label, role.blocks === 1 ? word('count/one') : ( role.blocks === 0 ? word('count/none') : word( 'count/many', role.blocks ) ) );
	};

	/**
	 *	Ask the server for the list of a role and draw it
	 *
	 *	@param		{string}		role
	 *	@param		{Function}	[then]				Called once it is drawn
	 *
	 *	@return		{void}
	 */
	const open = function( role, then ) {

		call( 'open', { role : role }, function( status, response ) {

			if( status !== 200 || response === null || typeof response !== 'object' ) {
				S.view.bar.line.error( status, response, '/_admin/role-dashboard/error/load' );
				S.view.select.querySelector('select').value = S.role;
				return;
			}

			show( response );

			if( typeof then === 'function' )
				then();
		} );
	};

	/**
	 *	The screen: the choice of the role and its blocks beside the draft as a page, and the bar under them
	 *
	 *	@param		{Object}		data					The answer of the list: { roles }
	 *	@param		{Object}		panel
	 *
	 *	@return		{void}
	 */
	const render = function( data, panel ) {

		const mount = panel.mount();

		S.view = null;
		S.blocks = [];
		S.saved = '';
		S.roles = Array.isArray( data.roles ) === true ? data.roles : [];
		mount.innerHTML = '';

		if( S.roles.length === 0 ) {
			mount.appendChild( Nino.adminUi.emptyState( word('empty/roles') ) );
			return;
		}

		if( S.roles.some( function( role ) { return role.id === S.role } ) === false )
			S.role = ( S.roles.find( function( role ) { return role.blocks > 0 } ) ?? S.roles[0] ).id;

		const level = el( 'div', PREFIX+ '-level' );
		const bar = Nino.adminUi.saveBar( {
			id			: PREFIX+ '-bar',
			restore	: false,
			onSave	: function( done ) {

				save( false, function( ok ) {

					done( ok );

					// Save is off while the save is under way: where it ended without a write, Save - which is on when the save has ended - has the focus
					if( ok !== true && ( dc.activeElement === null || dc.activeElement === dc.body ) && bar.save.disabled === false )
						bar.save.focus();
				} );
			},
		} );

		const select = Nino.adminUi.selectField( {
			key			: 'role',
			id			: PREFIX+ '-role',
			label		: word('label/role'),
			help		: word('hint/role'),
			options	: S.roles.map( function( role ) { return { value : role.id, label : roleLabel( role ) } } ),
			value		: S.role,
			onChange	: function( value ) {

				// What is unsaved is asked about before the role is changed; Cancel puts the choice back
				const proceed = function() { open( value ) };
				const back = function() { select.querySelector('select').value = S.role };

				Nino.admin.dirty.guard( [ ENTRY ], proceed, back );
			},
		} );

		const settings = el( 'div', PREFIX+ '-settings' );
		const blocks = el( 'div', PREFIX+ '-blocks' );
		const grid = el( 'div', 'nino-admin-fieldgrid' );
		const addButton = Nino.adminUi.button( word('label/add'), add, { id : PREFIX+ '-add', kind : 'secondary', icon : 'plus' } );
		const templateButton = Nino.adminUi.button( word('label/template'), fill, { id : PREFIX+ '-template', kind : 'secondary', icon : 'layout-grid' } );
		const tools = el( 'div', PREFIX+ '-add-tools' );
		const full = Nino.adminUi.hint( '' );
		const preview = el( 'div', PREFIX+ '-preview' );

		full.hidden = true;
		grid.appendChild( select );
		settings.appendChild( grid );
		settings.appendChild( blocks );
		tools.appendChild( addButton );
		tools.appendChild( templateButton );
		settings.appendChild( tools );
		settings.appendChild( full );

		const split = Nino.adminUi.split( { id : PREFIX+ '-split', fill : true, settingsWidth : 'wide', settings : settings, preview : preview } );

		S.view = { level : level, bar : bar, select : select, blocks : blocks, add : addButton, template : templateButton, full : full, preview : preview, split : split };

		// The shell asks the bar about unsaved lists and presses its Save for the keyboard
		Nino.admin.dirty.register( ENTRY, bar.entry( { discard : discard } ) );

		level.appendChild( split.el );
		level.appendChild( bar.el );
		mount.appendChild( level );

		open( S.role );
	};

	// The panel, as the workbench asks for it: by its uri. What is typed and not saved stays where it is when the panel is shown a second time
	Nino.admin['role-dashboard'] = Nino.adminUi.panel( {
		uri		: 'role-dashboard',
		mount	: MOUNT,
		show	: 'always',
		render	: render,
	} );

	const asked = Nino.admin['role-dashboard'].showCurrent;

	Nino.admin['role-dashboard'].showCurrent = function() {

		if( S.view !== null && isDirty() === true )
			return;

		asked();
	};

	// What a test reaches: the page's own functions
	Nino.admin['role-dashboard'].page = page;

} )(window, document);

/**
 *	Nino features
 *	Theme lab / Pool		The pools of the panel "Theme lab", each a window over the lab that has the button Import in the bar: the block pool (the area Blocks, see admin-blocks.js) and the look pool (the area Components,
 *											see admin.js). One piece of code draws both, and what is of one pool alone is the description it is built from (blocksPool(), looksPool()): the state of each - what it read, what the hand
 *											chose, the window - is its own, so is the prefix of the ids in its window, and the two windows never stand over each other.
 *
 *											The block pool is a window over the lab: the blocks of every source there is to import from - the pool of the project (the blocks the project has of its own and the ones the feature delivers) and each
 *											theme - as live tiles, and the way to import the forms of one into the working theme. The look pool is the same window for the looks of components: one look of one component in each tile, in the
 *											stylesheet of the working theme, from the pool of the project (its own looks and the ones the feature delivers) - there is no choice of a source, and the choice over the tiles is the component.
 *
 *											One request (theme-lab/pool-list, theme-lab/lookpool-list) reads every row; it is made when the window is opened and the list is older than half a minute. The directory (Nino.adminUi.directory with views)
 *											has two shapes of tiles - three and four to a row, both with the bar under the picture - and the table; over them stand the search and the choice of the shape (the block pool starts with three to a row, the look pool with four) and, in the
 *											look pool, the choice of the category; in the block pool the choice of the source, and over the directory a line of chips: the categories, one of them pressed, and the two switches Compatible and With loop. A block is a block of its source and its key: the same key in the pool and in two themes are three
 *											blocks, and each says its source and its key. The block pool has one tile and one row of the table for each form - block.tpl and each variant - in its own style, the forms of a block together, each with a box to tick (a press on the picture ticks it too). The bar over them says how many
 *											forms are ticked, whatever the search, the category, the source, the page or the shape hides, and its button Import takes exactly those. Opened from the forms of a block in Blocks, the window holds the forms of the blocks of that key from every source and has the button Select all besides. A tile of the look pool is a look of a component, and so is a row of its table. What the hand chose - the shape, the source, the category, the switches, the search - is kept when the window is closed and is there when it is opened; the block pool is opened for a kind of call - the blocks of the pages from Blocks, the headers or the footers from the list of a place - which holds the blocks of that side alone, and what the hand chose is kept for each kind.
 *
 *											The picture of a tile is a page of the website in the stylesheet of the working theme (a frame the browser draws as a picture): the form of a block alone on it (theme-lab/pool-tile), the demo of the group of a
 *											component with the look as the look of that component (theme-lab/lookpool-tile). It is asked for when the tile is on screen and not before, once for as long as the draft the server keeps for it holds, and the server keeps the newest 192 (TILES), which the tiles of the blocks, the tiles of the looks of the look pool and the two pictures of the area Header & footer share: one ledger holds them in the order they were asked for. A block the kernel does not read says why in its
 *											picture, a block that needs a feature that is off says so, and neither has a button; the look pool has the same for a look that is refused and for one whose component has no feature that is on. The button Import of the bar imports the forms that are ticked - of each block one request - into the working theme (theme-lab/pool-take, soft, on the stamp)
 *											and the window stays open: a form that was imported says Imported on its tile, and the next block is imported on the stamp the answer gave (the lab itself is read anew when the window is
 *											closed). Of a theme the looks the block names that the working theme has not are offered (admin-take.js), of the pool the looks the block brings (parts/) are offered the same way, the ones
 *											its templates use ticked: the offer takes the place of the tiles in the window and gives them back. A look is imported the same way (theme-lab/lookpool-take); the working theme that has the look says so on the
 *											tile, and the question of the import - the look is replaced - is asked before the request is sent.
 *
 *											The own pools (private/data/theme-lab/pool/ and pool-looks/) are written from here: a block of the working theme is copied into the block pool (copy(), called from the Blocks table and the view of a block), a look of
 *											the working theme into the look pool (called from the tab Looks of a component), any tile is duplicated into it, an entry of it is deleted, and in either window both pools are downloaded as one file (a post into a hidden frame, as the lab's file is). A toast does not show above a window that fills the
 *											screen: what the window has to say it says in a line of its own at the top of its content, besides the toast that a screen reader reads.
 *
 *											The tile of a form (tile(), shown to the other files as panel().tile) is one function for the lab and for these windows: the picture, the bar with the title, its lines, the badges and the buttons, and - where a list of the lab
 *											is its place - the button over the picture that does what a press on its row does. The shapes of a list (views(), panel().views) give a directory its three to a row, four to a row and table, and the choice is kept for the session by the id of the list.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// The shapes of the rows: the key is the class of the grid (nino-admin-tiles--3) and the sizes of the kernel's tiles
	const VIEWS = [ { key : '3', icon : 'layout-grid' }, { key : '4', icon : 'grid-3x3' }, { key : 'table', icon : 'table' } ];
	// The page a tile shows is laid out as a desktop lays it out and scaled into its box. A header is a flat picture (4 : 1) and a footer a wide one (16 : 9): the frame of a tile has the ratio of the picture
	// of its place, which the stylesheet gives the tile (--nino-admin-tile-ratio) and the height of the frame is as high as that. A block of a page keeps the page of a desktop
	const TILE = { width : 960, height : 600 };
	const SIZES = { header : { width : 960, height : 240 }, footer : { width : 960, height : 540 } };
	// How many drafts of tiles the server keeps (two pages of 96: BlockPool::TILES), and how long before they end the picture is asked for anew
	const TILES = 192;
	const GRACE = 30000;
	// How long what the list read is trusted
	const FRESH = 30000;
	// How many groups of a block a page of the tiles of the block pool holds before the hand chooses another size: 74 blocks of the pages are one page
	const GROUPS = 96;
	// Whether a row is of the source that is chosen: '' is every source, THEMES the themes - every source but the pool and the blocks of the features - and any other value one source by its kind and key
	const THEMES = '@themes';

	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/theme-lab/'+ key ), ...params );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	const panel = function() {
		return Nino.admin['theme-lab'];
	};

	const say = function( text, kind ) {
		Nino.adminUi.say( text, { kind : kind ?? 'info' } );
	};

	const cancelText = function() {
		return Nino.content.getText('/_admin/common/label/cancel');
	};

	// The name of a block, of a source or of a look in the language of the workbench; the key where the language has none
	const named = function( names, fallback ) {

		const list = names !== null && typeof names === 'object' ? names : {};
		const text = list[Nino.admin.workLocale.current] ?? list[Object.keys( list )[0]] ?? '';

		return typeof text === 'string' && text !== '' ? text : fallback;
	};

	// The drafts of the pictures the server keeps (the newest TILES, for every picture of every consumer: the two windows of the pools and the two tiles of the area Header & footer), in the order in
	// which they were asked for: the ones the lab holds by the key of the picture - the token, the address, when it ends - and how many requests are out. One ledger for all of them, because the
	// server has one budget: a consumer that counted its own drafts only would take a draft of another for one that is still there
	const DRAFTS = { tiles : {}, pending : 0, out : {} };

	/**
	 *	The picture of a tile is asked for once for as long as the draft holds: the token goes with the request, so that the server renews the draft that is its own and does not keep a second one. A token that is
	 *	held is used for the frame at once only where so few drafts can be made before the frame has loaded - the ones that are newer than it, the requests that are out and the tiles that are asked for together with
	 *	this one - that it cannot be the oldest to fall out; any other is asked for with its token, which renews it (it becomes the newest) or, where it was dropped, makes a new one, and the frame is made from the answer.
	 *	A tile whose request is out is not asked for a second time: a box that is drawn a second time for it waits for that answer, or the server would make a second draft that the ledger does not know of and its
	 *	order of the drafts would be ahead of the server's
	 *
	 *	@param		{Object}		lab						What the screen gives an area
	 *	@param		{Object}		request				{ key, action, payload( token ) } - the key of the picture in the ledger and the request that makes its draft
	 *	@param		{Element}		box
	 *	@param		{number}		together			How many tiles are asked for in the same turn, this one included
	 *	@param		{Function}		done					done( boxes, held, response ): the boxes that wait for the picture, the draft ({ token, query, address, until }) - null where there is none - and the answer, null where the request failed or none was made
	 *
	 *	@return		{void}
	 */
	const draft = function( lab, request, box, together, done ) {

		const key = request.key;
		const held = DRAFTS.tiles[key];
		const keys = Object.keys( DRAFTS.tiles );

		if( held !== undefined && Date.now() < held.until && keys.length - 1 - keys.indexOf( key ) + DRAFTS.pending + together < TILES ) {
			done( [ box ], held, null );
			return;
		}

		if( DRAFTS.out[key] !== undefined ) {
			DRAFTS.out[key].push( box );
			return;
		}

		const waiting = DRAFTS.out[key] = [ box ];

		DRAFTS.pending++;
		lab.call( request.action, request.payload( held === undefined ? '' : held.token ), function( status, response ) {

			const answered = response !== null && typeof response === 'object';
			const boxes = waiting.filter( function( one ) { return one.isConnected !== false && one.querySelector('iframe') === null } );

			DRAFTS.pending--;

			if( DRAFTS.out[key] === waiting )
				delete DRAFTS.out[key];

			if( status !== 200 || answered === false ) {
				done( boxes, null, null );
				return;
			}

			// A tile that says why it has no picture: the block is refused or needs a feature that is off, the look has no demo or no room in the theme
			if( response.state !== 'ok' && typeof response.state === 'string' ) {
				delete DRAFTS.tiles[key];
				done( boxes, null, response );
				return;
			}

			delete DRAFTS.tiles[key];
			DRAFTS.tiles[key] = { token : response.token, query : response.query, address : response.address, until : Date.now() + response.ttl * 1000 - GRACE };

			Object.keys( DRAFTS.tiles ).slice( 0, Math.max( 0, Object.keys( DRAFTS.tiles ).length - TILES ) ).forEach( function( old ) { delete DRAFTS.tiles[old] } );

			done( boxes, DRAFTS.tiles[key], response );
		} );
	};

	// --- the tile of a form ---------------------------------------------------------------------------------------------

	// The size of the page a tile of a side shows: a header and a footer are flat, a block of a page keeps the page of a desktop
	const sizeOf = function( side ) {
		return SIZES[side] ?? TILE;
	};

	// What a picture says in place of the page. The bar of a tile in the small tiles stands in the picture, and stays: the buttons of the tile are in it
	const noteIn = function( box, text ) {

		Array.from( box.children ).filter( function( child ) { return String( child.className ).split(' ').indexOf('theme-lab-pool-bar') === -1 } ).forEach( function( child ) { child.remove() } );
		box.classList.add('theme-lab-pool-picture--note');
		box.appendChild( el( 'span', 'theme-lab-pool-note', text ) );
	};

	// The frame of a tile, once there is an address for it: a picture and no page, with no right at all
	const frameOf = function( box, held, size ) {

		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';
		const frame = el( 'iframe', 'theme-lab-pool-frame' );

		frame.setAttribute( 'sandbox', '' );
		frame.setAttribute( 'loading', 'lazy' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'src', dir+ held.address+ ( held.address.indexOf('?') === -1 ? '?' : '&' )+ held.query );
		box.appendChild( frame );

		Nino.adminUi.scaleFrame( frame, box, size.width, size.height );
	};

	// What the server says of a form that has no picture, in the words of the tile: a block that needs a feature that is off, a block the kernel does not read, a group that has no demo
	const sayOf = function( response ) {

		if( response.state === 'off' )
			return word('pool/tile/off');

		return response.state === 'demo' ? word('lookpool/state/demo') : word('pool/tile/refused');
	};

	/**
	 *	The picture of a tile is asked for: from the ledger of the drafts (draft()), and drawn in the box as a frame - or, where the server says why there is none, as the sentence. A box that has its frame asks no second time
	 *
	 *	@param		{Object}		lab
	 *	@param		{Element}		box
	 *	@param		{Object}		spec					What tile() was given
	 *	@param		{number}		together			How many tiles are asked for in the same turn, this one included
	 *
	 *	@return		{void}
	 */
	const pictureOf = function( lab, box, spec, together ) {

		if( box.querySelector('iframe') !== null || ( typeof spec.pictured === 'function' && spec.pictured() === false ) )
			return;

		draft( lab, spec.image, box, together, function( boxes, held, response ) {

			if( held === null && response === null ) {
				boxes.forEach( function( one ) { noteIn( one, word('pool/tile/failed') ) } );
				return;
			}

			// A picture that says why it is none: the one that owns the tile says it, or the tile does
			if( held === null ) {

				if( typeof spec.said === 'function' )
					spec.said( response );
				else
					boxes.forEach( function( one ) { noteIn( one, sayOf( response ) ) } );

				return;
			}

			boxes.forEach( function( one ) {

				frameOf( one, held, sizeOf( one.tileSide ) );

				// The theme has no room for every look of the block: the picture says so
				if( response !== null && response.cut === true )
					one.appendChild( el( 'span', 'theme-lab-pool-cut', word('pool/tile/cut') ) );
			} );
		} );
	};

	/**
	 *	The sight of a list of tiles: the picture of a tile is asked for when its box is near the screen (a little before it is), not before. The root is what scrolls - the window of a pool - or none, for the page
	 *
	 *	@param		{Element|null}		root
	 *
	 *	@return		{Object}											{ watch( box ), stop() } - the box has what asks for its picture, box.tileAsk( together )
	 */
	const sight = function( root ) {

		let look = null;
		let boxes = [];

		if( typeof wn.IntersectionObserver === 'function' )
			look = new wn.IntersectionObserver( function( seen ) {

				seen.forEach( function( one ) {

					if( one.isIntersecting === true && look !== null ) {
						look.unobserve( one.target );
						one.target.tileAsk( seen.length );
					}
				} );
			}, { root : root, rootMargin : '120px' } );

		return {

			watch : function( box ) {

				// A box that stood in the page and has left it is let go; a box that is not in the page yet is the one of a list that is being drawn, and waits for it
				boxes = boxes.filter( function( one ) {

					if( one.isConnected === true ) {
						one.tileLive = true;
						return true;
					}

					if( one.tileLive !== true )
						return true;

					if( look !== null )
						look.unobserve( one );

					return false;
				} );

				if( look === null ) {
					box.tileAsk( 1 );
					return;
				}

				boxes.push( box );
				look.observe( box );
			},

			stop : function() {

				if( look !== null )
					look.disconnect();

				look = null;
				boxes = [];
			},
		};
	};

	// The sight of the lists of the lab, which the page scrolls: one for all of them, made when the first tile is drawn
	let labSight = null;

	/**
	 *	One tile of a directory: the picture of a form, and under it the bar with the name, the lines under it, the marks as badges and the buttons. The bar is under the picture in every shape: a bar over the foot of the
	 *	picture hides the foot of a footer, and in a narrow tile it leaves no room for the title. The pool of the blocks, the pool of the looks and the lists of the lab - Styles, Blocks, the forms of a block, the forms of a
	 *	place - draw their tiles with this, each from what it says of its row
	 *
	 *	A tile that opens something has a button for the picture, beside the buttons of the bar and not round them: the picture is no button and holds none, and each button is a stop of the Tab key with its own name
	 *
	 *	@param		{Object}		lab								What the screen gives an area
	 *	@param		{Element}		item							The li the directory gave
	 *	@param		{Object}		spec							{ side, title, lines, badges, buttons, note, image, pictured, said, sight, onOpen, openId, name }
	 *															- side       page, header or footer: the size of the page the picture shows and the ratio of the tile
	 *															- title      the name; lines the sentences under it; badges [ { text, state, className } ]; buttons the elements at the end of the bar
	 *															- note       the sentence the picture says in place of a page, '' where there is a page
	 *															- image      { key, action, payload( token ) }: the picture, as draft() asks for it
	 *															- pictured   pictured() is false for a picture that is not asked for any more; said( response ) is told what the server says of a picture it has none of
	 *															- sight      the sight that asks for the picture (sight()), the one of the lab where none is given
	 *															- onOpen     what a press of the picture does, with the id of its button and its name; openQuiet makes the button a second way to a control the tile has - a box in its bar - and not a control of its own:
	 *																			it is no stop of the Tab key, a screen reader does not read it, and it has no name
	 *
	 *	@return		{void}
	 */
	const tile = function( lab, item, spec ) {

		const picture = el( 'div', 'nino-admin-tiles-picture theme-lab-pool-picture' );
		const bar = el( 'div', 'theme-lab-pool-bar' );
		const text = el( 'span', 'theme-lab-pool-text' );
		const title = el( 'strong', 'theme-lab-pool-title', spec.title );
		const side = spec.side ?? 'page';
		const note = spec.note ?? '';

		item.classList.add( 'theme-lab-pool-tile' );

		// The picture of a header or a footer is flat: the class gives it the ratio of its place
		if( SIZES[side] !== undefined )
			item.classList.add( 'theme-lab-pool-tile--'+ side );

		title.title = spec.title;
		text.appendChild( title );

		( spec.lines ?? [] ).filter( function( line ) { return typeof line === 'string' && line !== '' } ).forEach( function( line ) {

			const about = el( 'span', 'theme-lab-pool-about', line );

			about.title = line;
			text.appendChild( about );
		} );

		bar.appendChild( text );

		( spec.badges ?? [] ).forEach( function( mark ) {

			const badge = el( 'span', 'nino-admin-badge theme-lab-pool-badge'+ ( mark.className === undefined ? '' : ' '+ mark.className ), mark.text );

			if( mark.state !== undefined )
				badge.setAttribute( 'data-state', mark.state );

			bar.appendChild( badge );
		} );

		const buttons = el( 'span', 'theme-lab-pool-buttons' );

		( spec.buttons ?? [] ).forEach( function( one ) { buttons.appendChild( one ) } );

		if( buttons.firstChild !== null )
			bar.appendChild( buttons );

		picture.tileSide = side;
		picture.tileAsk = function( together ) { pictureOf( lab, picture, spec, together ) };

		if( note !== '' )
			noteIn( picture, note );

		item.appendChild( picture );

		if( typeof spec.onOpen === 'function' ) {

			const open = Nino.adminUi.button( '', spec.onOpen, spec.openQuiet === true ? { className : 'theme-lab-pool-open' } : { id : spec.openId, name : spec.name, className : 'theme-lab-pool-open' } );

			// Not removed from the page, and no name: the press on the picture is the pointer's way to the box, the box is the way of the keyboard and of a screen reader
			if( spec.openQuiet === true ) {
				open.setAttribute( 'tabindex', '-1' );
				open.setAttribute( 'aria-hidden', 'true' );
			}

			item.appendChild( open );
		}

		item.appendChild( bar );

		if( spec.image !== undefined && spec.image !== null && note === '' ) {

			if( spec.sight === undefined || spec.sight === null )
				labSight = labSight ?? sight( null );

			( spec.sight ?? labSight ).watch( picture );
		}
	};

	// The shapes of the rows of a list of the lab, as the directory has them: three tiles to a row, four, and the table, which is the one it starts as. tileOf( row, item ) draws a tile
	const viewsOf = function( id, tileOf, options = {} ) {

		return Object.assign( {
			id		: id,
			list	: VIEWS.map( function( one ) { return { key : one.key, icon : one.icon, label : word( 'pool/view/'+ one.key ) } } ),
			value	: 'table',
			label	: word('pool/view'),
			tile	: tileOf,
		}, options );
	};

	/**
	 *	One pool: the window, what it read and what the hand chose, drawn from the description of its pool (blocksPool() and looksPool() say what a description holds)
	 *
	 *	@param		{string}		id						The id of the window: the prefix of every id in it and of its class
	 *	@param		{Function}		build					build( h ) answers the description; h is what the pool of the window gives it - its state, its lines, the lists - and is complete when build is called, at the end of the pool
	 *
	 *	@return		{Object}											What the area gets: state, attach, open, close, hide, load, take, copy, stale
	 */
	const make = function( id, build ) {

		const h = {};
		const PREFIX = id+ '-';

		// The description of the pool, made at the end of this function: the code below asks it at the moment it is needed
		let K = null;

		// What the window holds: the lab, what the list read (the answer, its rows - a row for each form of a block, a row for each look, a tile and a row of the table alike - and when), what the hand chose that outlives every drawing and
		// every opening (the state of the directory, the source, the shape), the pictures that were asked for (the newest 192 by the row and its source), what a tile said of its row (off, refused), the
		// directory that is drawn, the sight of the tiles, the id of the button that has the focus once the window is drawn, the rows that were imported while the window is open, the stamp the last import
		// answered ('' before the first), and the window itself with the elements of its content (the line, the body, the step that takes the place of the body) and what called it
		const P = {
			lab : null, data : null, rows : [], extra : [], after : null, at : 0, wait : false, failed : '', held : {}, settled : '', source : '', view : '', tiles : DRAFTS.tiles, marks : {}, table : null, sight : null,
			focus : '', focusRow : '', entry : false, taking : false, copying : false, scope : '', memory : {},
			// What the chips over the directory say, where the pool has them (K.visible): the category, and the switches that narrow the rows to the forms that can be imported and to the ones that loop over elements. It is not in P.held:
			// the directory hands P.held back at every search, and with no category of its own it says ''. chips is the line that shows it
			pick : { category : '', takeable : false, loop : false }, chips : null,
			dialog : null, done : null, mount : null, line : null, body : null, step : null, scroll : 0, pressed : '', imported : {}, touched : false, stamp : '',
			// The size of a page the hand chose, for the tiles and for the table, 0 where it chose none: the directory is drawn anew at every change of the shape and starts with the size it is given
			size : { tiles : 0, table : 0 },
			// Of a pool that has a choice of its rows (K.pick): the key of the block the window was opened for - only, '' for every block -, the forms that are ticked, and the row the focus goes to once the
			// forms that were ticked are imported
			only : '', ticked : {}, landing : '',
		};

		// A word of the pool: the description names the key
		const w = function( key, ...params ) {
			return word( K.t[key], ...params );
		};

		// The title of the window: the description says it where it has one for the kind of the call
		const heading = function() {
			return typeof K.title === 'function' ? K.title() : w('title');
		};


		// What the window says: the toast, which a screen reader reads, and the line at the top of the window, which is there to be seen - the toast shows behind a window that fills the screen
		const told = function( text, kind ) {

			say( text, kind );

			if( P.line === null )
				return;

			P.line.innerHTML = '';
			P.line.appendChild( Nino.adminUi.hint( text, kind === 'error' ? 'error' : '' ) );
			P.line.hidden = false;
		};

		// The line is emptied where the hand starts something else
		const calm = function() {

			if( P.line === null )
				return;

			P.line.innerHTML = '';
			P.line.hidden = true;
		};

		// What scrolls in the window: the content of the dialog the pool is drawn in
		const scroller = function() {
			return P.mount === null ? null : P.mount.closest('.nino-admin-dialog-content');
		};


		// --- the pictures -----------------------------------------------------------------------------------------------

		// A row has a picture where nothing is said in its place: what the description says of it, and what its tile answered
		const pictured = function( row ) {
			return K.state( row ) === '';
		};

		// The tile of a row that has no picture: its picture says why, and where it cannot be imported either its button is gone
		const settle = function( row ) {

			if( P.mount === null )
				return;

			Array.from( P.mount.querySelectorAll( '[data-pool-row]' ) ).filter( function( one ) { return one.dataset.poolRow === row.id } ).forEach( function( item ) {

				const picture = item.querySelector('.theme-lab-pool-picture');
				const buttons = item.querySelectorAll('[data-pool-take], .theme-lab-pool-pick, .theme-lab-pool-open');

				if( K.takeable( row ) === false ) {
					buttons.forEach( function( one ) { one.remove() } );
					item.classList.add('theme-lab-pool-tile--off');
				}

				if( picture !== null )
					noteIn( picture, K.state( row ) );
			} );

			// A form that cannot be imported has no box: it is not counted
			syncBar();
		};

		// --- importing ----------------------------------------------------------------------------------------------------

		const buttonsOf = function() {
			if( P.mount === null )
				return [];

			// The boxes and the buttons of the bar wait as the buttons of the tiles do: they are part of what is out of reach while a block is imported
			return Array.from( P.mount.querySelectorAll('[data-pool-take], [data-pool-pick], [data-pool-all]') ).concat( [ S.take, S.clear ].filter( function( one ) { return one !== null } ) );
		};

		const importedBadge = function() {
			return el( 'span', 'nino-admin-badge theme-lab-pool-imported', word('pool/imported') );
		};

		// A block or a look that is imported says so on every tile and every row it is in: the button is the badge, and nothing is drawn anew
		const markImported = function( unit ) {

			buttonsOf().filter( function( one ) { return one.dataset.poolUnit === unit } ).forEach( function( one ) { one.replaceWith( importedBadge() ) } );
		};

		// The forms of a block are imported: the box of each says so, and nothing is drawn anew
		const markPicked = function( forms ) {

			const ids = forms.map( function( one ) { return one.id } );

			if( P.mount === null )
				return;

			Array.from( P.mount.querySelectorAll('[data-pool-pick]') ).filter( function( one ) { return ids.indexOf( one.dataset.poolPick ) !== -1 } ).forEach( function( one ) {
				( one.parentNode !== null && one.parentNode.className === 'theme-lab-pool-pick' ? one.parentNode : one ).replaceWith( importedBadge() );
			} );
			syncBar();
		};

		// The window the offer of the looks is a step of: it takes the place of the tiles and gives them back
		const win = {

			show : function( node, focus ) {

				if( P.mount === null )
					return;

				const bar = scroller();

				P.scroll = bar === null ? 0 : bar.scrollTop;
				P.step = node;
				P.body.hidden = true;
				P.mount.appendChild( node );

				// The row of the dialog holds nothing for a step that is the offer of the looks
				Object.keys( P.dialog?.buttons ?? {} ).forEach( function( key ) { if( key !== 'close' ) P.dialog.buttons[key].hidden = true } );

				if( bar !== null )
					bar.scrollTop = 0;

				if( typeof focus === 'function' )
					focus();
			},

			// The step is gone: the tiles are back where they were, and the focus is on the tile that was pressed
			leave : function() {

				if( P.step !== null ) {
					P.step.remove();
					P.step = null;
				}

				if( P.mount === null ) {

					// The window was closed while the step was open: the lab is read anew for what was imported
					if( P.touched === true )
						panel().reload();

					return;
				}

				P.body.hidden = false;

				Object.keys( P.dialog?.buttons ?? {} ).forEach( function( key ) { P.dialog.buttons[key].hidden = false } );

				// The pictures are drawn anew in the stylesheet the import left: the tiles come back with new boxes
				redraw();

				const bar = scroller();

				if( bar !== null )
					bar.scrollTop = P.scroll;
			},

			moved : function() { moved() },

			say : function( text, kind ) { told( text, kind ) },

			stamp : function( value ) { P.stamp = value },
		};

		/**
		 *	A row is imported into the working theme, on the stamp the last answer gave (the one the screen read for the first). A draft that stands makes it wait: a block or a look is imported into the saved theme.
		 *	The answer of a block says the key the copy has and what it leaves to do: of a theme the looks it names that the working theme has not are offered, of the pool it is said that it draws the default look there. The
		 *	window stays open, and the stamp of the answer is the stamp of the next import: the screen behind it is read anew when the window is closed. A look the working theme has is replaced only where the hand says
		 *	so (K.replace asks, and the server - theme-lab_taken - says it where the list was old): the request goes with how = replace then
		 *
		 *	@param		{Object}		row						A tile or a row of the table; of a pool with a choice of its rows the forms of one block that are ticked - { unit, kind, sourceKey, sourceName, key, forms, rows }
		 *	@param		{string}		how						'' or 'replace'
		 *	@param		{Function}	[then]				Called once the answer was said and the window has no step of the offer in the way: the next block of the forms that are ticked
		 *	@param		{Function}	[refused]			Called once a refusal was said: the forms that are ticked after it are not sent
		 *
		 *	@return		{void}
		 */
		const send = function( row, how, then, refused ) {

			if( P.taking === true )
				return;

			calm();
			P.taking = true;
			P.pressed = Array.isArray( row.rows ) === true ? '' : row.id;
			buttonsOf().forEach( function( one ) { one.disabled = true } );

			P.lab.call( K.take.action, K.take.payload( row, P.stamp !== '' ? P.stamp : P.lab.stamp(), how ), function( status, response ) {

				const answered = response !== null && typeof response === 'object';

				P.taking = false;
				buttonsOf().forEach( function( one ) { one.disabled = false } );
				syncBar();

				if( status !== 200 || answered === false || K.take.done( response ) === false ) {

					if( answered === true && response.code === 'theme-lab_changed' ) {
						moved();
						return;
					}

					// The list is older than the theme: the look is there, and the hand is asked
					if( answered === true && response.code === 'theme-lab_taken' && how === '' && typeof K.replace === 'function' ) {
						K.replace( row, function( how ) { send( row, how ) } );
						return;
					}

					told( Nino.adminUi.api.errorText( status, response, typeof K.take.error === 'function' ? K.take.error( row ) : K.take.error ), 'error' );

					if( typeof refused === 'function' )
						refused();

					return;
				}

				if( typeof response.stamp === 'string' )
					P.stamp = response.stamp;

				P.touched = true;

				// The forms of a block are marked one by one: a form that is imported has no box to tick any more, and the first one of the forms that were ticked is where the focus goes once the window is drawn
				if( Array.isArray( row.rows ) === true ) {

					P.landing = P.landing === '' ? row.rows[0].id : P.landing;
					row.rows.forEach( function( one ) {
						P.imported[one.id] = true;
						delete P.ticked[one.id];
					} );
				}
				else
					P.imported[row.unit] = true;

				// The pictures are drawn in the stylesheet of the working theme, which the copy may have given a look: they are asked for anew, under the tokens they have
				Object.keys( P.tiles ).forEach( function( key ) { P.tiles[key].until = 0 } );

				// The window was closed while the request was out: the lab is read anew, and there is nobody to say it to
				if( P.mount === null ) {
					say( K.take.late( row, response ) );
					panel().reload();
					return;
				}

				told( K.take.said( row, response ) );

				if( Array.isArray( row.rows ) === false )
					markImported( row.unit );
				else
					markPicked( row.rows );

				if( K.take.offer( row, response, win ) === true )
					return;

				if( typeof then === 'function' )
					then();
				else
					redraw();
			} );
		};

		// The button of a row is pressed
		const take = function( row ) {

			if( P.taking === true )
				return;

			if( P.lab.isDirty() === true ) {
				told( w('wait') );
				return;
			}

			if( typeof K.replace === 'function' && row.has === true ) {
				K.replace( row, function( how ) { send( row, how ) } );
				return;
			}

			send( row, '' );
		};

		// The tiles are drawn anew - their pictures are asked for under the tokens they have - and the focus is on the one that was pressed
		const redraw = function() {

			draw();

			// A row the table has not - an addition, which is in the list below it - has the focus in its place there
			if( P.table !== null && P.pressed !== '' && P.table.focusRow( P.pressed ) === false && P.after !== null ) {

				const row = Array.from( P.after.querySelectorAll('[data-row]') ).find( function( one ) { return one.dataset.row === P.pressed } );

				if( row !== undefined ) {
					row.tabIndex = -1;
					row.focus();
				}
			}
		};

		// The list below the directory is drawn anew where what the directory shows changed: the search, the choice of the category and the other choices say which of its rows stay
		const refreshAfter = function() {

			if( P.after === null || typeof K.after !== 'function' )
				return;

			P.after.innerHTML = '';

			const next = K.after();

			if( next !== null )
				P.after.appendChild( next );
		};

		// The theme is not the one the window was drawn on: the window is closed and the lab is read anew
		const moved = function() {

			P.touched = false;
			close();
			P.lab.moved();
		};

		// What the list read is old: it is read anew where the window is open, or when it is opened next
		const stale = function() {

			P.at = 0;

			if( P.mount !== null )
				load();
		};

		// --- the file ---------------------------------------------------------------------------------------------------

		const F = { downloading : false };

		// The frame has loaded something: a file that is saved does not load, so it is the refusal of the server, a json body
		const downloaded = function( frame ) {

			if( F.downloading === false )
				return;

			let body = null;

			try {
				if( frame.contentWindow.location.href === 'about:blank' )
					return;
			} catch( error ) {
				return;
			}

			F.downloading = false;

			try {
				body = JSON.parse( frame.contentDocument.body.textContent );
			} catch( error ) {
				return;
			}

			if( body !== null && typeof body === 'object' )
				told( Nino.adminUi.api.errorText( 409, { code : body.code, params : body.params }, '/_admin/theme-lab/error/pool/download' ), 'error' );
		};

		// The whole pool as one file: a form post into a hidden frame, so that the browser saves what the server answers with
		const download = function() {

			let frame = dc.getElementById( PREFIX+ 'file' );

			if( frame === null ) {
				frame = dc.createElement('iframe');
				frame.id = PREFIX+ 'file';
				frame.name = PREFIX+ 'file';
				frame.hidden = true;
				frame.setAttribute( 'title', word('pool/download') );
				frame.setAttribute( 'tabindex', '-1' );
				frame.addEventListener( 'load', function() { downloaded( frame ) } );
				dc.body.appendChild( frame );
			}

			const fields = { action : 'theme-lab/pool-download', data : JSON.stringify( {} ) };
			const csrf = dc.querySelector( 'input[name="_csrf"]' );

			if( csrf !== null )
				fields._csrf = csrf.value;

			const form = dc.createElement('form');

			form.method = 'post';
			form.action = ( typeof Nino.dir === 'string' ? Nino.dir : '' )+ [ '', '_admin', '' ].join('/');
			form.target = PREFIX+ 'file';
			form.hidden = true;

			Object.keys( fields ).forEach( function( name ) {

				const input = dc.createElement('input');

				input.type = 'hidden';
				input.name = name;
				input.value = fields[name];
				form.appendChild( input );
			} );

			dc.body.appendChild( form );
			F.downloading = true;
			form.submit();
			dc.body.removeChild( form );
		};

		// The dialog says what the file is: the entire pool, and what it replaces. It stands on the window, and the button of the window gets the focus back
		const downloadDialog = function() {

			calm();

			Nino.adminUi.choiceDialog( {
				title			: word('pool/download/title'),
				message		: word('pool/download/message'),
				nested		: true,
				opener		: function() { return P.dialog !== null ? P.dialog.buttons.download : null },
				choices		: [
					{ value : 'cancel', label : cancelText(), kind : 'secondary' },
					{ value : 'yes', label : word('pool/download/yes'), kind : 'primary' },
				],
				onChoose	: function( value ) {

					if( value === 'yes' )
						download();
				},
			} );
		};

		// --- the tiles --------------------------------------------------------------------------------------------------

		// The button of a row that is not imported yet, the badge of one that is. A block is imported whole, whichever of its forms is pressed
		const takeButton = function( row ) {

			if( P.imported[row.unit] === true )
				return importedBadge();

			const one = Nino.adminUi.button( word('pool/take'), function() { take( row ) }, { kind : 'secondary', id : PREFIX+ 'take-'+ row.n, className : 'nino-admin-btn--small' } );

			one.setAttribute( 'aria-label', K.label.take( row ) );
			one.dataset.poolTake = '';
			one.dataset.poolUnit = row.unit;

			return one;
		};

		// The standard icon buttons of a row and of a tile (the same in both): the name is the word of the action, the entry is named in the aria-label
		const duplicateButton = function( row ) {

			const one = Nino.adminUi.iconButton( 'copy', word('pool/duplicate'), function() { K.duplicate( row ) }, { small : true, id : PREFIX+ 'duplicate-'+ row.n } );

			one.setAttribute( 'aria-label', K.label.duplicate( row ) );

			return one;
		};

		const removeButton = function( row ) {

			const one = Nino.adminUi.iconButton( 'trash-2', word('pool/remove'), function() { K.remove( row ) }, { small : true, danger : true, id : PREFIX+ 'remove-'+ row.n } );

			one.setAttribute( 'aria-label', K.label.remove( row ) );

			return one;
		};

		/**
		 *	One tile of the directory: the picture, and the bar with the name of the form or of the look, the line under it (K.about) and the buttons (tile() draws it, as the lists of the lab draw theirs). The tile of a pool that
		 *	has a choice of its rows (K.pick) is one form: a box to tick - the press on its picture ticks it too, and is no stop of the Tab key and has no name. In a pool that has groups (K.group) the tile is the tile of a form in
		 *	the group of its block: the title is the name of the form - none where the block has one form -, the buttons that act on the whole block and the lines about its source are the group's, and a form that loops says so.
		 *	In a pool that has none, the base form of a block has the buttons of the whole block
		 *
		 *	@param		{Object}		row
		 *	@param		{Element}		item					The li the directory gave, or the li of the form in its group
		 *
		 *	@return		{void}
		 */
		const tileOf = function( row, item ) {

			const buttons = [];
			const badges = [];
			const grouped = typeof K.group === 'function';
			const badge = typeof K.badge === 'function' ? K.badge( row ) : '';
			const picking = typeof K.pick === 'object';
			const box = picking === true ? pickOf( row ) : null;
			const input = box !== null && box.tickBox !== undefined ? box.tickBox : null;

			if( K.takeable( row ) === false )
				item.classList.add('theme-lab-pool-tile--off');

			if( box !== null )
				buttons.push( box );
			else if( K.takeable( row ) === true )
				buttons.push( takeButton( row ) );

			// The server reads the entry and refuses what it cannot read, so that every tile has it, the one that shows no picture too. Duplicate and Delete are of the block: only its base form has them - or the head of its group
			if( grouped === false && ( picking === false || K.pick.whole( row ) === true ) ) {

				buttons.push( duplicateButton( row ) );

				if( K.removable( row ) === true )
					buttons.push( removeButton( row ) );
			}

			if( badge !== '' )
				badges.push( { text : badge } );

			// A form that is left out of the choice of a page is listed all the same, and says so; so is a block that is left out whole, on each of its tiles
			if( row.formHidden === true || row.unlisted === true )
				badges.push( { text : word( 'pool/form/hidden' ), className : 'theme-lab-pool-hidden' } );

			if( grouped === true && row.loop === true )
				badges.push( { text : word('pool/form/loop'), className : 'theme-lab-pool-loop' } );

			item.dataset.poolRow = row.id;

			tile( P.lab, item, {
				side		: row.side,
				title		: grouped === true ? ( row.formCount > 1 ? row.formText : '' ) : row.title,
				lines		: typeof K.about === 'function' ? [ K.about( row ) ] : [],
				badges	: badges,
				buttons	: buttons,
				note		: pictured( row ) === false ? K.state( row ) : '',
				image		: { key : K.tile.key( row ), action : K.tile.action, payload : function( token ) { return K.tile.payload( row, token ) } },
				pictured	: function() { return pictured( row ) },
				sight		: P.sight,
				// The picture of a form is one more way to its box: the box is the control with the name, so that the button over the picture has none
				onOpen	: input === null ? undefined : function() {

					if( input.disabled !== true ) {
						input.checked = input.checked !== true;
						tick( row, input.checked );
					}
				},
				openQuiet	: true,
				said		: function( response ) {

					P.marks[row.id] = { state : response.state, reason : typeof response.reason === 'string' ? response.reason : '' };
					settle( row );
				},
			} );

			// The form of a block that has one form has no title: tile() draws the bar with a title, and the one that is empty is taken away
			if( grouped === true && row.formCount <= 1 )
				item.querySelector('.theme-lab-pool-title')?.remove();
		};

		// --- the choice of the forms ---------------------------------------------------------------------------------------

		// The buttons of the row of the dialog that act on the forms that are ticked: Clear selection and Import. The dialog makes the row (open()); a pool that has no choice of its rows has neither
		const S = { clear : null, take : null };

		// The forms that are ticked, wherever the search, the choices and the pages of the directory leave them: the ones that can be imported and are not imported yet
		const ticks = function() {
			return P.rows.filter( function( row ) { return P.ticked[row.id] === true && P.imported[row.id] !== true && K.takeable( row ) === true } );
		};

		// The number of the forms that are ticked is the label of the button Import - there is no count of its own -, and both buttons wait where none is ticked
		const syncBar = function() {

			if( S.take === null )
				return;

			const count = ticks().length;

			S.take.disabled = count === 0;
			S.take.textContent = count === 0 ? word('pool/take') : ( count === 1 ? word('pool/take/one') : word( 'pool/take/many', count ) );
			S.clear.disabled = count === 0;
			syncGroups();
		};

		// The boxes of a group: the ones that are in it - a form that is imported or cannot be imported has none
		const boxesOf = function( item ) {
			return Array.from( item.querySelectorAll('[data-pool-pick]') );
		};

		// The button of each group that ticks its forms: there from two forms that can be ticked, and it gives them up where they are all ticked. What the group shows is the boxes it has, so that a form that was imported or
		// refused since is not counted
		const syncGroups = function() {

			if( P.mount === null )
				return;

			P.mount.querySelectorAll('[data-pool-all]').forEach( function( one ) {

				const item = one.closest('.theme-lab-pool-group');
				const boxes = item === null ? [] : boxesOf( item );
				const all = boxes.length > 0 && boxes.every( function( box ) { return P.ticked[box.dataset.poolPick] === true } );
				const name = one.dataset.poolAllName ?? '';

				one.hidden = boxes.length < 2;
				one.textContent = word( all === true ? 'pool/group/none' : 'pool/forms/all' );
				one.setAttribute( 'aria-label', word( all === true ? 'pool/group/none/of' : 'pool/group/all/of', name ) );
			} );
		};

		// The boxes in view show what P.ticked says
		const showTicks = function() {

			if( P.mount === null )
				return;

			Array.from( P.mount.querySelectorAll('[data-pool-pick]') ).forEach( function( one ) { one.checked = P.ticked[one.dataset.poolPick] === true } );
		};

		const tick = function( row, on ) {

			if( on === true )
				P.ticked[row.id] = true;
			else
				delete P.ticked[row.id];

			syncBar();
		};

		// The forms of a group: every one that has a box is ticked, and where all are ticked none is
		const tickGroup = function( button ) {

			const item = button.closest('.theme-lab-pool-group');

			if( item === null )
				return;

			const boxes = boxesOf( item );
			const on = boxes.every( function( box ) { return P.ticked[box.dataset.poolPick] === true } ) === false;

			boxes.forEach( function( box ) {

				if( on === true )
					P.ticked[box.dataset.poolPick] = true;
				else
					delete P.ticked[box.dataset.poolPick];
			} );
			showTicks();
			syncBar();
		};

		// The button of a group that ticks its forms: the box of the base form of the block names it - the block has one - and the label says which block it is of
		const allButton = function( row ) {

			const one = Nino.adminUi.button( word('pool/forms/all'), function() { tickGroup( one ) }, { kind : 'secondary', id : PREFIX+ 'all-'+ row.n, className : 'nino-admin-btn--small theme-lab-pool-all' } );

			one.dataset.poolAll = row.unit;
			one.dataset.poolAllName = row.name;
			one.setAttribute( 'aria-label', word( 'pool/group/all/of', row.name ) );

			return one;
		};

		// No form is ticked: the button that did it is gone with the choice, and the focus goes to the search, the first control of the directory
		const clearTicks = function() {

			P.ticked = {};
			showTicks();
			syncBar();
			P.table?.focusSearch();
		};

		// The box of a form: the one thing a tile of the forms has to press. The input is kept on the box for the button over the picture
		const pickBox = function( row ) {

			const box = el( 'label', 'theme-lab-pool-pick' );
			const input = dc.createElement('input');

			input.type = 'checkbox';
			input.id = PREFIX+ 'pick-'+ row.n;
			input.checked = P.ticked[row.id] === true;
			input.dataset.poolPick = row.id;
			input.setAttribute( 'aria-label', K.label.pick( row ) );
			input.addEventListener( 'change', function() { tick( row, input.checked ) } );
			box.appendChild( input );
			box.tickBox = input;

			return box;
		};

		// What a form says in place of its box: that it is imported, or nothing - the picture says why it cannot be
		const pickOf = function( row ) {

			if( P.imported[row.id] === true )
				return importedBadge();

			return K.takeable( row ) === true ? pickBox( row ) : el( 'span', 'theme-lab-pool-pick-none' );
		};

		// The forms are imported: the block of each form that is ticked is asked for once, the forms of it in one request, and the stamp of each answer is the stamp of the next. The first refusal stops it: the forms
		// that were imported leave the choice, the ones that were refused and the ones after them stay ticked, and the focus is on the button Import. A block whose looks are offered takes the window for the offer,
		// and the blocks after it wait: their forms stay ticked
		const takeTicked = function() {

			if( P.taking === true )
				return;

			if( P.lab.isDirty() === true ) {
				told( w('wait') );
				return;
			}

			const groups = K.pick.groups( ticks() );

			if( groups.length === 0 )
				return;

			P.landing = '';

			const run = function( at ) {

				if( at >= groups.length ) {
					redraw();
					return;
				}

				send( groups[at], '', function() { run( at + 1 ) }, function() {

					// The button Import was disabled while the request was out and gave the focus away; measured: after a refusal the focus was on the page
					P.landing = '';
					dc.getElementById( PREFIX+ 'import' )?.focus();
				} );
			};

			run( 0 );
		};

		// --- the table --------------------------------------------------------------------------------------------------

		// What the table says of a row beside its name: the key, and where the row has no picture or is in the theme already, why
		const nameCell = function( value, row ) {

			const cell = el( 'span', 'theme-lab-block-name' );
			const note = K.state( row ) !== '' ? K.state( row ) : K.note( row );

			cell.appendChild( el( 'strong', 'theme-lab-block-title', value ) );
			cell.appendChild( el( 'code', 'theme-lab-block-key', row.key ) );

			if( note !== '' )
				cell.appendChild( el( 'span', 'theme-lab-block-state', note ) );

			return cell;
		};

		// The buttons of a row of the table: of a pool with a choice of its rows - one row for each form - those of the block, on its base form alone
		const actionsOf = function( row ) {

			if( typeof K.pick === 'object' && K.pick.whole( row ) === false )
				return [];

			const buttons = K.takeable( row ) === true && typeof K.pick !== 'object' ? [ takeButton( row ), duplicateButton( row ) ] : [ duplicateButton( row ) ];

			if( K.removable( row ) === true )
				buttons.push( removeButton( row ) );

			return buttons;
		};

		// --- the view ---------------------------------------------------------------------------------------------------

		const stop = function() {

			if( P.sight !== null ) {
				P.sight.stop();
				P.sight = null;
			}

			if( P.table !== null && typeof P.table.destroy === 'function' )
				P.table.destroy();

			P.table = null;
		};


		// The rows of the answer for the window that is open: a window for a place holds the blocks of that place only. The server does not choose: the answer has every block, and the side of each is in its row
		const arrange = function() {

			if( P.data === null )
				return;

			const rows = K.rows( P.data );

			P.rows = rows.table;

			// A form that is ticked and is not in the answer any more - the list was read anew - leaves the choice: it is neither counted nor sent, and is not ticked when it is back
			const present = new Set( P.rows.map( function( row ) { return row.id } ) );

			Object.keys( P.ticked ).forEach( function( key ) {

				if( present.has( key ) === false )
					delete P.ticked[key];
			} );
			P.extra = rows.extra ?? [];
		};

		// What the hand chose in a window is kept for the kind of its call - the blocks of the pages, the headers, the footers - and is there when that kind is opened next: the search for a footer does not stand in the
		// window that imports blocks. The session keeps the shape of the tiles under the id of the window, and the id says the kind as well
		const viewsId = function() {
			return ( P.scope === '' || P.scope === 'page' ? id : id+ '-'+ P.scope )+ ( P.only === '' ? '' : '-forms' );
		};

		// The bar beside the directory of a pool that narrows its rows by chips (K.visible): the categories one under the other, "All" first, each with the number of its forms at the end of its line, and under them, set apart
		// by a heading, the switches. A window that has no choice of the category (a place, the forms of one block) has the switches alone, in a line over the directory. A chip is one button that turns over
		// (Nino.adminUi.chip): the bar makes the categories a choice of one - a press on the one that is pressed leaves it pressed - and gives the directory the rows that are left; a category that has no form is not pressed
		// by anyone: its chip waits. The counts of the categories are those of the source and of the switches, never of the search. The rows go back to the first page, as a choice of the directory's own does; the search and the shape stay.
		// Under 40rem the stylesheet makes it the line of chips that scrolls sideways
		const chipsOf = function() {

			const options = K.categories();
			const side = options !== null;
			const line = el( 'div', 'theme-lab-pool-chips'+ ( side === true ? ' theme-lab-pool-chips--side' : '' ) );
			const kinds = [];
			const switches = [];

			// The browser leaves a chip that is partly in view where it is, and the ring of its focus is cut by the line that scrolls: a chip that gets the focus is brought wholly into the line, with the room scroll-padding gives it
			const seen = function( chip ) {

				chip.addEventListener( 'focus', function() {

					if( typeof chip.scrollIntoView === 'function' )
						chip.scrollIntoView( { block : 'nearest', inline : 'nearest' } );
				} );

				return chip;
			};

			const group = function( label, parent, heading ) {

				const box = el( 'div', 'theme-lab-pool-chip-group' );

				box.setAttribute( 'role', 'group' );
				box.setAttribute( 'aria-label', label );

				// The heading is what the group is named by for the eye; the group has its name by its label
				if( heading === true ) {

					const title = el( 'p', 'theme-lab-pool-chips-title', label );

					title.setAttribute( 'aria-hidden', 'true' );
					parent.appendChild( title );
				}

				parent.appendChild( box );

				return box;
			};

			// A chip of a category: its name and, at the end of the line, the number of its forms. It says both as its name - the label of the option - for a reader, and waits where it has no form
			const fill = function( chip, option ) {

				// The two parts are made with the first text and written to afterwards
				if( chip.nameOf === undefined ) {
					chip.textContent = '';
					chip.nameOf = chip.appendChild( el( 'span', 'theme-lab-pool-chip-name' ) );
					chip.countOf = chip.appendChild( el( 'span', 'theme-lab-pool-chip-count' ) );
				}

				chip.nameOf.textContent = option.name;
				chip.countOf.textContent = String( option.count );
				chip.setAttribute( 'aria-label', option.label );
				chip.disabled = option.count === 0;
			};

			// The state of every chip is the state of P.pick, and the counts are what K.categories() says
			const paint = function() {

				const current = K.categories() ?? [];

				kinds.forEach( function( one ) {

					const option = current.find( function( found ) { return found.value === one.value } );

					if( option !== undefined )
						fill( one.chip, option );

					one.chip.setAttribute( 'aria-pressed', one.value === P.pick.category ? 'true' : 'false' );
				} );

				switches.forEach( function( one ) { one.chip.setAttribute( 'aria-pressed', P.pick[one.key] === true ? 'true' : 'false' ) } );
			};

			const refresh = function() {

				paint();
				P.settled = '';
				P.table?.setRows( rowsFor() );
				drawn();
			};

			if( side === true ) {

				const kindsBox = group( w('category'), line, false );

				options.forEach( function( option ) {

					const chip = Nino.adminUi.chip( option.name, {
						id				: PREFIX+ 'category-'+ ( option.value === '' ? 'all' : option.value ),
						pressed		: option.value === P.pick.category,
						onToggle	: function() {

							// The chip that is pressed stays pressed: nothing changes
							if( P.pick.category === option.value ) {
								paint();
								return;
							}

							P.pick = Object.assign( {}, P.pick, { category : option.value } );
							refresh();
						},
					} );

					fill( chip, option );
					kinds.push( { value : option.value, chip : seen( chip ) } );
					kindsBox.appendChild( chip );
				} );
			}

			const box = group( word('pool/filter'), line, side );

			[ { key : 'takeable', text : word('pool/filter/takeable') }, { key : 'loop', text : word('pool/filter/loop') } ].forEach( function( one ) {

				const chip = Nino.adminUi.chip( one.text, {
					id				: PREFIX+ one.key,
					pressed		: P.pick[one.key] === true,
					onToggle	: function( pressed ) {

						P.pick = Object.assign( {}, P.pick, { [one.key] : pressed } );
						refresh();
					},
				} );

				switches.push( { key : one.key, chip : seen( chip ) } );
				box.appendChild( chip );
			} );

			return { el : line, side : side };
		};

		// The rows the directory is given for the shape it shows: the forms for the table, and for the tiles of a pool that has groups (K.groups) one row for each block, arranged for the columns of the shape
		const rowsFor = function() {

			if( typeof K.visible !== 'function' )
				return P.rows;

			return typeof K.groups === 'function' && P.view !== 'table' ? K.groups( Number( P.view ) ) : K.visible();
		};

		// The groups are arranged for the columns before the directory searches them: where a search leaves some of them, the ones that are left are arranged anew, so that a row is filled from the groups that remain and not
		// from the ones the search took out. The directory is given the groups the search left, arranged; a search that is given up gets the whole arrangement back. P.settled is the search the rows are arranged for
		const narrowed = function() {

			const query = String( P.held.query ?? '' ).trim();

			if( typeof K.arrange !== 'function' || P.table === null || P.view === 'table' || query === P.settled )
				return;

			if( P.settled !== '' )
				P.table.setRows( rowsFor(), { keep : true } );

			P.settled = query;

			if( query === '' )
				return;

			const matched = P.table.rows();
			const next = K.arrange( matched.slice(), Number( P.view ) );

			if( next.some( function( row, at ) { return row !== matched[at] } ) === true )
				P.table.setRows( next, { keep : true } );
		};

		// What the pool says once the directory has drawn a page: the headings of the kinds count what the search and the choices leave, and the buttons of the groups say what is ticked in them
		const drawn = function() {

			narrowed();

			if( typeof K.headings === 'function' )
				K.headings( P.table );

			syncGroups();
		};

		// A row of the directory in a shape of tiles: the group of a block in a pool that has groups. A form that is given in the shape of tiles is the row of the table before the directory is drawn anew for the shape: it has no tile
		const tileFor = function( row, item, key ) {

			if( typeof K.group !== 'function' )
				tileOf( row, item );
			else if( row.forms !== undefined )
				K.group( row, item, key );
		};

		// What the directory starts as: the state of the hand's choices, and the size of the page - the tiles of a pool with groups start with GROUPS, whatever page size the shape before had
		const startOf = function() {

			if( typeof K.groups !== 'function' )
				return P.held;

			const size = P.view === 'table' ? P.size.table : ( P.size.tiles > 0 ? P.size.tiles : GROUPS );

			return size > 0 ? Object.assign( {}, P.held, { pageSize : size } ) : P.held;
		};

		const draw = function() {

			if( P.mount === null )
				return;

			const bar = scroller();
			const top = bar === null ? 0 : bar.scrollTop;

			stop();
			syncBar();
			P.body.innerHTML = '';
			P.after = null;
			P.chips = null;

			if( P.failed !== '' ) {

				const box = el( 'div', 'theme-lab-pool-failed' );

				box.appendChild( Nino.adminUi.notice( P.failed, { kind : 'error' } ) );
				box.appendChild( Nino.adminUi.button( word('pool/retry'), function() { load() }, { kind : 'secondary', id : PREFIX+ 'retry' } ) );
				P.body.appendChild( box );
				return;
			}

			if( P.data === null ) {
				P.body.appendChild( Nino.adminUi.emptyState( w('loading') ) );
				return;
			}

			// The tiles that are near the edge of the window are asked for: the window is what scrolls, so that it is the root of the sight
			P.sight = sight( bar );

			// A key none of the sources has: the window says so, and has nothing to take
			if( P.only !== '' && P.rows.length === 0 ) {
				P.body.appendChild( Nino.adminUi.emptyState( word( 'pool/forms/empty', P.only ) ) );
				return;
			}

			P.body.appendChild( K.notes() );

			const mount = el( 'div', 'theme-lab-pool-table' );
			const categories = K.categories();

			// A category the rows have none of is not kept: the choice goes back to all
			if( categories !== null && typeof K.visible !== 'function' && categories.some( function( one ) { return one.value === ( P.held.category ?? '' ) } ) === false )
				P.held = Object.assign( {}, P.held, { category : '' } );

			P.held = K.keep( P.held );

			// The chips say the category and the switches; the directory is given the rows they leave. A place and the forms of one block have no choice of the category
			if( typeof K.visible === 'function' ) {

				if( categories === null || categories.some( function( one ) { return one.value === P.pick.category } ) === false )
					P.pick = Object.assign( {}, P.pick, { category : '' } );

				P.chips = chipsOf();
			}

			// The bar stands beside the directory where it has the categories, over it where it has the switches alone: the layout holds both, the directory in the room that is left
			if( P.chips !== null ) {

				const layout = el( 'div', 'theme-lab-pool-layout'+ ( P.chips.side === true ? ' theme-lab-pool-layout--side' : '' ) );
				const main = el( 'div', 'theme-lab-pool-main' );

				layout.appendChild( P.chips.el );
				main.appendChild( mount );
				layout.appendChild( main );
				P.body.appendChild( layout );
			}
			else
				P.body.appendChild( mount );

			P.settled = '';
			P.table = Nino.adminUi.directory( {
				mount		: mount,
				rows		: rowsFor(),
				rowKey	: 'id',
				columns	: K.columns( nameCell, pickOf ),
				labels	: { search : w('search'), get empty() { return K.empty() }, noMatch : w('nomatch') },
				// The rows of a place are of one category: there is no choice of it
				category	: categories === null || typeof K.visible === 'function' ? undefined : {
					id			: PREFIX+ 'category',
					label		: w('category'),
					value		: P.held.category ?? '',
					options	: categories,
					match		: function( row, value ) { return value === '' || row.category === value },
				},
				filters	: K.filters(),
				searchText	: function( row ) { return row.searchText },
				actions			: actionsOf,
				actionsInline	: 3,
				views				: viewsOf( viewsId(), tileFor, { value : P.view } ),
				state				: startOf(),
				onState			: function( state ) {

					const before = P.source;
					const view = typeof state.view === 'string' && VIEWS.some( function( one ) { return one.key === state.view } ) === true ? state.view : P.view;
					// A pool that has groups draws them for the columns of the shape: the change from three to four is a new shape for it, as the change to the table is. The page size is the hand's where the shape stayed
					// and the kernel's own where it changed, which is none
					const grouping = typeof K.groups === 'function';
					const flipped = ( view === 'table' ) !== ( P.view === 'table' ) || ( grouping === true && view !== P.view );

					if( grouping === true && flipped === false )
						P.size[view === 'table' ? 'table' : 'tiles'] = state.pageSize;

					// A choice of the category by the hand is the hand's: it stays when the window is closed
					if( P.before !== null && ( state.category ?? '' ) !== ( P.held.category ?? '' ) )
						P.before = null;

					P.held = state;
					P.source = K.source( state );
					P.view = view;
					refreshAfter();
					drawn();

					// The counts of the categories are those of the source, and the table and the tiles are drawn from the same rows: the directory is drawn anew where the source or the shape changed, with the control the hand used in focus
					if( P.source !== before || flipped === true )
						wn.setTimeout( function() {

							draw();

							if( flipped === true )
								P.mount?.querySelectorAll('.nino-admin-views-button')[VIEWS.findIndex( function( one ) { return one.key === P.view } )]?.focus();
							else
								dc.getElementById( PREFIX+ 'source' )?.focus();
						}, 0 );
				},
			} );

			// The directory starts in the shape the hand chose earlier in the session, which is not always the one the window has: it is drawn anew for that shape, with the rows of its own
			if( typeof K.groups === 'function' ) {

				const shape = P.table.state().view;

				if( typeof shape === 'string' && shape !== P.view ) {
					P.view = shape;
					draw();
					return;
				}
			}

			drawn();

			// What the pool holds that is no tile, and has a list of its own below them: the looks pool has its additions
			if( typeof K.after === 'function' ) {

				P.after = el( 'div', 'theme-lab-pool-after' );
				P.body.appendChild( P.after );
				refreshAfter();
			}

			// The row that was duplicated: its own button is in the list that is drawn, the new row has the same button
			if( P.focus === '' && P.focusRow !== '' ) {

				const found = P.rows.find( function( row ) { return row.id === P.focusRow } );

				if( found !== undefined )
					P.focus = PREFIX+ 'duplicate-'+ found.n;

				P.focusRow = '';
			}

			if( P.focus !== '' ) {
				dc.getElementById( P.focus )?.focus();
				P.focus = '';
			}
			else if( P.landing !== '' ) {

				// The forms that were ticked are imported: the focus is on the row of the first of them - the group of its block in the tiles -, where the search and the choices leave it in sight - the directory has it, tiles and rows alike - and on the search where they do not.
				// Not through P.focusRow: draw() turns that into the button Duplicate of the row, which only the base form has, and the look pool uses it for the same after its Duplicate. reveal() says whether the row is among the rows
				// the search and the choices leave, and brings its page. Without it the focus is lost: the box that has it is replaced by the badge Imported
				// The tiles are the groups of the blocks: the row of a form is the group of its block there
				const landing = typeof K.groups === 'function' && P.view !== 'table' ? ( P.rows.find( function( row ) { return row.id === P.landing } )?.unit ?? P.landing ) : P.landing;

				P.landing = '';

				if( P.table.reveal( landing ) === false || P.table.focusRow( landing ) === false )
					P.table.focusSearch();
			}
			else if( P.entry === true ) {

				// The window is opened: the hand is at the search, the first control of the list
				P.table.focusSearch();
				P.entry = false;
			}

			if( bar !== null )
				bar.scrollTop = top;
		};


		/**
		 *	Read every source in one request. What stands is kept while it is read anew; a source that cannot be read is in the answer and says so
		 *
		 *	@return		{void}
		 */
		const load = function() {

			if( P.wait === true )
				return;

			P.wait = true;
			P.failed = '';

			if( P.data === null )
				draw();

			P.lab.call( K.list.action, {}, function( status, response ) {

				P.wait = false;

				if( status !== 200 || response === null || typeof response !== 'object' || K.valid( response ) === false ) {
					P.failed = Nino.adminUi.api.errorText( status, response, K.list.error );
					draw();
					return;
				}

				P.data = response;
				arrange();
				P.at = Date.now();
				P.marks = {};

				K.read( response );

				draw();
			} );
		};

		// --- the window -------------------------------------------------------------------------------------------------

		/**
		 *	The lab is drawn: the pool is given it. What the pool read and what the hand chose stay; the stamp of the last import goes back to the lab's
		 *
		 *	@param		{Object}		lab						What the screen gives an area
		 *
		 *	@return		{void}
		 */
		const attach = function( lab ) {

			P.lab = lab;
			P.stamp = '';
		};

		const teardown = function() {

			stop();
			P.mount = null;
			P.line = null;
			P.body = null;
			P.step = null;
			P.chips = null;
			P.dialog = null;
			S.clear = null;
			S.take = null;
			P.pressed = '';
			P.entry = false;
			P.only = '';
			P.ticked = {};
			P.landing = '';
		};

		/**
		 *	The window is opened over the lab: the tiles of every source, in a dialog that fills the screen. The list is read where there is none or it is old. Closing it - the button, Escape, the step back of
		 *	the browser or another area - reads the lab anew where something was imported, which is what `done( imported )` is for
		 *
		 *	@param		{Element|Function}	opener		What gets the focus back: the button that opened it
		 *	@param		{Function}			done			done( imported ) once the window is closed
		 *	@param		{Object}			[options]		{ category, scope, block } - the category that is chosen when the window is opened, where the caller has one (the look pool opened over a component: its group); none keeps what the hand chose. block is the key of a block: the block pool holds the forms of the blocks of that key alone
		 *
		 *	@return		{void}
		 */
		const open = function( opener, done, options = {} ) {

			if( P.lab === null || P.dialog !== null )
				return;

			P.done = typeof done === 'function' ? done : null;
			P.imported = {};
			P.touched = false;
			P.stamp = '';
			P.entry = true;

			// The call says what the window holds - the blocks of the pages or the blocks of one place - and what the hand chose in a window of that kind is back. A call that names the key of a block holds the forms of the
			// blocks of that key, whatever their source: it starts with nothing chosen, and what the hand chooses in it is not kept
			P.scope = K.scope( options.scope );
			P.only = typeof options.block === 'string' && options.block !== '' && typeof K.pick === 'object' ? options.block : '';
			P.ticked = {};
			P.landing = '';

			const kept = P.only === '' ? P.memory[P.scope] : undefined;

			P.held = kept === undefined ? {} : kept.held;
			P.source = kept === undefined ? '' : kept.source;
			P.view = kept === undefined ? K.view : kept.view;
			P.pick = Object.assign( { category : '', takeable : false, loop : false }, kept?.pick );
			arrange();

			// The component of a view is chosen for this opening alone: what the hand had chosen is back at the next opening, unless the hand chose in the window
			P.before = null;

			if( typeof options.category === 'string' && options.category !== '' ) {
				P.before = P.held.category ?? '';
				P.held = Object.assign( {}, P.held, { category : options.category } );
			}

			P.mount = el( 'div', 'theme-lab-pool-area' );
			P.line = el( 'div', 'theme-lab-pool-line' );
			P.line.hidden = true;
			P.body = el( 'div', 'theme-lab-pool-body' );
			P.mount.appendChild( P.line );
			P.mount.appendChild( P.body );

			// What was read long ago is read anew, and the window says that it is loading until it is
			if( P.data !== null && Date.now() - P.at > FRESH )
				P.data = null;

			// The row of the dialog of a pool that has a choice of its rows: Close at the left, then Clear selection, Download pool and, as the main answer at the far right, Import, which says how many forms it imports. Each
			// of the three keeps the dialog open (guard) and does its work in the window. The pool of the looks has Close and Download pool, as it had
			const picks = typeof K.pick === 'object';
			const choices = picks === true ? [
				{ value : 'close', label : Nino.content.getText('/_admin/common/label/close'), kind : 'secondary' },
				{ value : 'clear', label : word('pool/forms/clear'), kind : 'secondary' },
				{ value : 'download', label : word('pool/download'), kind : 'secondary' },
				{ value : 'import', label : word('pool/take'), kind : 'primary' },
			] : [
				{ value : 'download', label : word('pool/download'), kind : 'secondary' },
				{ value : 'close', label : Nino.content.getText('/_admin/common/label/close'), kind : 'primary' },
			];

			const shown = Nino.adminUi.choiceDialog( {
				title		: heading(),
				message	: heading(),
				content	: P.mount,
				size		: 'full',
				className	: 'theme-lab-pool-lightbox '+ id+ '-lightbox',
				opener	: opener,
				escape	: 'close',
				refuseWithoutDialog	: true,
				choices	: choices,
				// The file is asked about in a dialog on the window, which stays; the choice is given up and the forms are imported in the window too
				guard		: function( value ) {

					if( value === 'download' )
						downloadDialog();
					else if( value === 'clear' )
						clearTicks();
					else if( value === 'import' )
						takeTicked();
					else
						return true;

					return false;
				},
				onOpen	: function( handle ) {

					P.dialog = handle;

					// The buttons of the choice are the ones the pins and the focus find by their ids, as the bar over the tiles had them
					if( picks === true ) {
						S.clear = handle.buttons.clear;
						S.take = handle.buttons.import;
						S.clear.id = PREFIX+ 'clear';
						S.take.id = PREFIX+ 'import';
						syncBar();
					}

					if( P.data === null )
						load();
					else
						draw();
				},
				onChoose	: function() {},
				onClose	: function() {

					const finish = P.done;
					const imported = P.touched;

					if( P.before !== null )
						P.held = Object.assign( {}, P.held, { category : P.before } );

					P.before = null;
					if( P.only === '' )
						P.memory[P.scope] = { held : P.held, source : P.source, view : P.view, pick : P.pick };

					P.done = null;
					teardown();

					if( finish !== null )
						finish( imported );
				},
			} );

			if( shown === false )
				teardown();
		};

		// The window is closed, whatever it is showing
		const close = function() {

			if( P.dialog !== null )
				P.dialog.close( 'close', false );
		};

		// The step back of the browser is an address that is not the lab's own: the window is closed with it
		wn.addEventListener( 'hashchange', close );

		// What the description reaches of the pool: its state, the line, the lists and the requests of the window
		Object.assign( h, { P : P, PREFIX : PREFIX, w : w, told : told, say : say, calm : calm, stale : stale, redraw : redraw, close : close, takeButton : takeButton, removeButton : removeButton, duplicateButton : duplicateButton, allButton : allButton, tileOf : tileOf, importedBadge : importedBadge } );

		K = build( h );
		P.view = K.view;

		return { state : P, attach : attach, open : open, close : close, hide : close, load : load, take : take, copy : K.copy, stale : stale };
	};

	/**
	 *	The description of the block pool: what a pool of the window is built from. The window asks it for
	 *		id, view, t		the id of the window, the shape that is chosen first, the keys of the words the window shares in form with the other pool
	 *		rows( data )		the rows of the answer of the list: { table, extra } - a tile and a row of the table alike - each with an id, a unit (what is imported and marked Imported), a title and an n
	 *		valid( data ), read( data ), list, tile, take, label		the answer that is a list, what the pool does with it, the requests and the words of the buttons
	 *		state( row ), takeable( row ), about( row ), note( row ), badge( row ), removable( row )		what a row says in place of its picture, whether it can be imported, the line under its name and the badge (a pool that has groups has neither), the note in the table, whether it can be deleted
	 *		groups( columns ), group( row, item, key ), headings( table )		a pool whose tiles are the groups of its rows: the rows of the shapes of tiles for the columns of the shape, the tile of one of them, and what is written over each kind once a page is drawn
	 *		scope( value ), title()		the kind of call a window is opened for (the blocks of the pages, or of one place) with the title of the window of that kind - what the hand chose is kept for each kind
	 *		categories(), filters(), keep( held ), source( state ), columns( nameCell ), empty(), notes()		the choices over the rows - the categories are null where the rows have one - the columns, the sentence of an empty list and what the list says besides the rows
	 *		copy( ... ), duplicate( row ), remove( row )		what writes the own pool
	 *	and, for a pool that asks before it replaces, replace( row, go ): the question, which calls go( 'replace' ); for a pool whose rows are ticked and imported together, pick { groups( rows ), whole( row ) }: the requests that import the rows that are ticked, and whether a row
 *	is the one that holds the buttons of the whole block
	 *
	 *	@param		{Object}		h							What the window gives: P (its state), PREFIX, w, told, say, calm, stale, redraw, close
	 *
	 *	@return		{Object}
	 */
	const blocksPool = function( h ) {

		const P = h.P;
		const PREFIX = h.PREFIX;
		const told = h.told;
		const say = h.say;
		const calm = h.calm;
		const stale = h.stale;

		const categoryText = function( category ) {

			if( category === '' )
				return word('pool/category/none');

			return Nino.content.getText( '/_admin/theme-lab/blocks/category/'+ category ) === '/_admin/theme-lab/blocks/category/'+ category ? category : word( 'blocks/category/'+ category );
		};

		/**
		 *	The rows the answer makes: a block is a block of one source - the same key of two sources are two blocks -, and each of its forms is a row, a tile and a row of the table alike. The rows of a block stand together, block.tpl
		 *	first and then the forms in the order of block.json; the blocks are in the order of the page: the place of their category in the categories of the lab (a category that is not there last), then the rank, then the key, then the place in the
		 *	answer. A header and a footer have one category, so their blocks are in the order of the rank. The id of a form is the id of its block and the key of the form, last, so that the key of the block stays the third part of
		 *	it; block.tpl has the id of the block. A call that names the key of a block holds the rows of the blocks of that key alone
		 *
		 *	@param		{Object}		data					The answer of pool-list
		 *
		 *	@return		{Object}										{ table } - the rows of the forms
		 */
		const rowsOf = function( data ) {

			const sources = {};
			const units = [];
			const known = Array.isArray( P.lab.data.blockMeta?.categories ) === true ? P.lab.data.blockMeta.categories : [];

			data.sources.forEach( function( one ) { sources[one.kind+ '|'+ one.key] = one } );

			data.blocks.forEach( function( block ) {

				// The window holds the blocks of its kind of call alone: the answer has every block of every side
				if( ( block.side ?? 'page' ) !== P.scope || ( P.only !== '' && block.key !== P.only ) )
					return;

				const source = sources[block.source.kind+ '|'+ block.source.key] ?? { kind : block.source.kind, key : block.source.key, name : '' };
				const name = named( block.names, block.key );
				const forms = Array.isArray( block.forms ) === true && block.forms.length > 0 ? block.forms : [ { key : '', label : name } ];
				const id = source.kind+ '|'+ source.key+ '|'+ block.key;

				const place = known.indexOf( block.category );
				const rank = Number.isInteger( block.rank ) === true ? block.rank : 999;
				const rows = [];

				const common = {
					unit				: id,
					kind				: source.kind,
					sourceKey		: source.key,
					sourceId		: source.kind+ '|'+ source.key,
					sourceName	: source.name !== '' ? source.name : source.key,
					key					: block.key,
					name				: name,
					names				: Object.values( block.names ?? {} ).join(' '),
					// What block.json says of the block, in the language of the workbench: the group shows it, and says nothing where the block has none
					description	: named( block.descriptions, '' ),
					// The feature a block of the features belongs to, as the list says it: the name, '' for a block of any other source
					feature			: typeof block.feature?.name === 'string' ? block.feature.name : '',
					nameMap			: block.names !== null && typeof block.names === 'object' ? block.names : {},
					own					: block.own === true,
					covers			: block.covers === true,
					category		: block.category,
					categoryText	: categoryText( block.category ),
					side				: block.side,
					reason			: block.reason,
					unlisted		: block.unlisted === true,
					formIds			: forms.map( function( form ) { return id+ '|'+ String( form.key ) } ),
					// How many forms the block has, whatever the switches leave of them
					formCount		: forms.length,
				};

				// What the search reads of the block - the key, the names, the source and the feature - and of each form its label besides
				common.blockText = [ common.key, common.names, common.sourceName, common.feature ].join(' ');

				forms.forEach( function( form, at ) {

					// block.tpl that is labelled by the name of the block is the base form of a block that has more
					const label = form.key === '' && form.label === name ? word('pool/form/base') : String( form.label );

					rows.push( Object.assign( {
						id					: common.formIds[at],
						formKey			: String( form.key ),
						formText		: forms.length > 1 ? label : name,
						formLabel		: String( form.label ),
						formHidden	: form.hidden === true,
						// The features the form needs that are off - [ { key, name } ] - and whether it loops over elements: the list says it, and the picture does not have to
						missing			: Array.isArray( form.missing ) === true ? form.missing : [],
						loop				: form.loop === true,
						// The column of the boxes draws a node, and has a value all the same: a cell with none is empty, and the table shows no empty cell of a card (a window up to 40rem) - the box would be gone
						pick				: name,
						title				: forms.length > 1 ? word( 'pool/tile/title', name, label ) : name,
						searchText	: common.blockText+ ' '+ String( form.label ),
					}, common ) );
				} );

				units.push( { rows : rows, key : block.key, at : units.length, rank : rank, category : P.scope === 'page' ? ( place === -1 ? known.length : place ) : 0 } );
			} );

			// One block stays together in the order of its forms. Array.prototype.sort() is stable; the place in the answer is compared all the same
			units.sort( function( a, b ) {

				if( a.category !== b.category )
					return a.category - b.category;

				if( a.rank !== b.rank )
					return a.rank - b.rank;

				if( a.key !== b.key )
					return a.key < b.key ? -1 : 1;

				return a.at - b.at;
			} );

			const table = [];

			units.forEach( function( unit ) {
				unit.rows.forEach( function( row ) {
					row.n = table.length;
					table.push( row );
				} );
			} );

			return { table : table };
		};


		// What stands of a form that has no picture: the kernel does not read its block, a picture of the block said that it is refused, or a feature the form needs is off. One that is none of these has no word here
		const stateOf = function( row ) {

			// The list says which features a form needs that are off: the tile is grey as it is drawn and says them, and its picture is never asked for
			if( row.missing.length > 0 )
				return word( 'pool/tile/needs', row.missing.map( function( one ) { return one.name !== '' ? one.name : one.key } ).join(', ') );

			if( row.reason !== '' )
				return word( 'blocks/state/refused', row.reason );

			const marks = row.formIds.map( function( id ) { return P.marks[id] } ).filter( function( mark ) { return mark !== undefined } );
			const refused = marks.find( function( mark ) { return mark.state !== 'off' } );

			if( refused !== undefined )
				return refused.reason !== '' ? word( 'blocks/state/refused', refused.reason ) : word('pool/tile/refused');

			// The tile of a form says that its own feature is off, whatever the other forms of the block are
			return P.marks[row.id] !== undefined ? word('pool/tile/off') : '';
		};

		// A form that can be imported: the kernel reads its block and no feature it needs is off. The form that is off is the form's: the other forms of the block need no feature and are there to be imported
		const takeable = function( row ) {
			return stateOf( row ) === '';
		};

		// A source that is a theme: the pool and the blocks of the features are no themes
		const isTheme = function( kind ) {
			return kind !== 'pool' && kind !== 'features';
		};

		const inChoice = function( row, value ) {
			return value === '' || ( value === THEMES ? isTheme( row.kind ) : row.sourceId === value );
		};

		// The rows of the source that is chosen
		const inSource = function() {
			return P.rows.filter( function( row ) { return inChoice( row, P.source ) } );
		};

		// Whether the switches leave a row. Compatible: no feature is missing, the kernel reads the block and no picture refused it (takeable() says all three). A picture that refuses a form after the switch is on does not
		// take its tile away under the pointer: the row is gone with the next choice of a chip or of the source, which is when the rows are chosen anew
		const switched = function( row ) {
			return ( P.pick.takeable !== true || takeable( row ) === true ) && ( P.pick.loop !== true || row.loop === true );
		};

		// The rows the chips leave, for the directory, which narrows them further by the source and the search
		const visible = function() {
			return P.rows.filter( function( row ) { return switched( row ) === true && ( P.pick.category === '' || row.category === P.pick.category ) } );
		};

		// The categories of the rows of the source: the ones of the lab first, in its order, then what else is there. Each has the number of its forms that the switches leave, and a category with none stays with 0
		const categoryOptions = function() {

			// A place has one category: its rows are the header or the footer, and there is nothing to choose; nor have the forms of one block
			if( P.scope !== 'page' || P.only !== '' )
				return null;

			const rows = inSource();
			const known = Array.isArray( P.lab.data.blockMeta?.categories ) === true ? P.lab.data.blockMeta.categories : [];
			const counts = {};

			rows.forEach( function( row ) { counts[row.category] = counts[row.category] ?? 0 } );
			rows.filter( switched ).forEach( function( row ) { counts[row.category]++ } );

			const keys = known.filter( function( key ) { return counts[key] !== undefined } ).concat( Object.keys( counts ).filter( function( key ) { return known.indexOf( key ) === -1 } ).sort() );

			// The label is the name with the count in one text, for a select and for a reader; the bar of chips draws the name and the count apart
			return [ { value : '', label : word( 'pool/category/all', rows.filter( switched ).length ), name : word('pool/category/every'), count : rows.filter( switched ).length } ].concat( keys.map( function( key ) { return { value : key, label : word( 'pool/category/choice', categoryText( key ), counts[key] ), name : categoryText( key ), count : counts[key] } } ) );
		};

		const sourceOptions = function() {

			const sources = P.data.sources;
			const pool = sources.filter( function( one ) { return one.kind === 'pool' } );
			const features = sources.filter( function( one ) { return one.kind === 'features' } );
			const themes = sources.filter( function( one ) { return isTheme( one.kind ) } );
			const rows = P.rows;
			const choice = function( one ) { return { value : one.kind+ '|'+ one.key, label : word( 'pool/source/choice', one.name !== '' ? one.name : one.key, rows.filter( function( row ) { return row.sourceId === one.kind+ '|'+ one.key } ).length ) } };

			// All sources, the pool, the blocks of the features, the themes together, and each theme by its name
			return [ { value : '', label : word( 'pool/source/all', rows.length ) } ].concat( pool.map( choice ), features.map( choice ), themes.length > 0 ? [ { value : THEMES, label : word( 'pool/source/themes', rows.filter( function( row ) { return isTheme( row.kind ) } ).length ) } ] : [], themes.map( choice ) );
		};

		// What the lists say that the rows do not: a source that could not be read, and the blocks of a source that are not listed
		const notesOf = function() {

			const notes = el( 'div', 'theme-lab-pool-notes' );

			// The pool has no block: where it is, and what makes one
			if( P.rows.length > 0 && P.data.sources.some( function( one ) { return one.kind === 'pool' && one.count === 0 } ) === true && ( P.source === '' || P.source === 'pool|pool' ) )
				notes.appendChild( Nino.adminUi.notice( word('pool/empty'), { kind : 'info' } ) );

			P.data.sources.forEach( function( one ) {

				const name = one.name !== '' ? one.name : one.key;

				if( one.failed === true )
					notes.appendChild( Nino.adminUi.notice( word( 'pool/source/failed', name ), { kind : 'warning' } ) );

				if( one.more > 0 )
					notes.appendChild( Nino.adminUi.notice( word( 'pool/more', name, one.more ), { kind : 'info' } ) );
			} );

			return notes;
		};

		// What the table of the block pool has beside the name: the source and where it is from
		const sourceCell = function( value, row ) {

			const cell = el( 'span', 'theme-lab-pool-source' );

			cell.appendChild( el( 'span', 'theme-lab-pool-source-name', value ) );

			if( row.kind === 'pool' )
				cell.appendChild( el( 'span', 'nino-admin-badge theme-lab-pool-badge', row.own === true ? word('pool/own') : word('pool/delivered') ) );

			return cell;
		};

		// --- the own pool -----------------------------------------------------------------------------------------------

		// A block of the pool that was replaced or deleted is another block under the same key: its pictures are asked for anew, under the tokens they have (the draft they
		// hold is of the block that is gone), and what its tile said of it is said anew
		const renew = function( block ) {

			Object.keys( P.tiles ).forEach( function( key ) {

				const part = key.split('|');

				if( part[0] === 'pool' && part[2] === block )
					P.tiles[key].until = 0;
			} );

			Object.keys( P.marks ).forEach( function( id ) {

				const part = id.split('|');

				if( part[0] === 'pool' && part[2] === block )
					delete P.marks[id];
			} );
		};

		// What the list read is old: it is read anew where the window is open, or when it is opened next
		const looksText = function( looks ) {
			return ( Array.isArray( looks ) === true ? looks : [] ).map( function( one ) { return one.component+ '/'+ one.look } ).join(', ');
		};

		/**
		 *	A block of the working theme is copied into the own pool. A key the pool holds, or a look the block names that no schema has, is asked first (the server answers 409 theme-lab_pool_ask and writes
		 *	nothing); the dialog names the block that is replaced - the own or the delivered one - and says that the block shows in the standard look without its own looks. choiceDialog() and not
		 *	confirm(): the question is always asked, whatever the mode of the site says
		 *
		 *	@param		{string}				key						The key of the block in the working theme
		 *	@param		{string}				name					Its name, as it is shown
		 *	@param		{Element|Function|null}	opener		The element that gets the focus back once the copy is done or the dialog is closed, or a function that answers it
		 *
		 *	@return		{void}
		 */
		const copy = function( key, name, opener ) {

			// The button of a menu is gone once the menu is closed: the opener is a function that finds the control that has the block when it is needed, and the focus goes there where no dialog gives it back
			const back = function() {

				const one = typeof opener === 'function' ? opener() : opener;

				if( one !== null && one !== undefined && one.isConnected === true )
					one.focus();
			};

			if( P.lab === null || P.copying === true )
				return;

			if( P.lab.isDirty() === true ) {
				say( word('blocks/wait') );
				return;
			}

			P.copying = true;

			const send = function( over ) {

				P.lab.call( 'pool-copy', { stamp : P.lab.stamp(), block : key, over : over }, function( status, response ) {

					const told = response !== null && typeof response === 'object';

					P.copying = false;

					if( status === 200 && told === true && response.key === key ) {

						say( word( response.replaced === true ? 'pool/copied/over' : 'pool/copied', key ) );
						renew( key );
						stale();
						back();
						return;
					}

					if( told === true && response.code === 'theme-lab_changed' ) {
						P.lab.moved();
						return;
					}

					if( told === true && response.code === 'theme-lab_pool_ask' && over === false ) {
						question( key, name, response, opener, function() { P.copying = true; send( true ) } );
						return;
					}

					say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/pool/copy' ), 'error' );
					back();
				} );
			};

			send( false );
		};

		// The question of a copy: the block that is replaced, the looks that stay behind
		const question = function( key, name, response, opener, yes ) {

			const held = response.held !== null && typeof response.held === 'object' ? response.held : null;
			const looks = Array.isArray( response.looks ) === true ? response.looks : [];
			const content = el( 'div', 'theme-lab-pool-question' );

			// choiceDialog() draws the content in the place of the message: the question is the first paragraph of the content
			content.appendChild( el( 'p', '', word( 'pool/copy/message', name ) ) );

			if( held !== null )
				content.appendChild( el( 'p', '', word( held.own === true ? 'pool/copy/over/own' : 'pool/copy/over/delivered', key, held.name ) ) );

			if( looks.length > 0 )
				content.appendChild( el( 'p', '', word( 'pool/copy/looks', looksText( looks ) ) ) );

			Nino.adminUi.choiceDialog( {
				title			: word('pool/copy/title'),
				message		: word( 'pool/copy/message', name ),
				content		: content,
				opener		: opener ?? undefined,
				choices		: [
					{ value : 'cancel', label : cancelText(), kind : 'secondary' },
					{ value : 'yes', label : word( held !== null ? 'pool/copy/yes/over' : 'pool/copy/yes' ), kind : held !== null && held.own === true ? 'danger' : 'primary' },
				],
				onChoose	: function( value ) {

					if( value === 'yes' )
						yes();
				},
			} );
		};

		// Any block of the tiles is duplicated into the own pool: the name is asked for in each language the block has a name in. The dialog stands on the window
		const duplicate = function( row ) {

			const locales = Object.keys( row.nameMap ).length > 0 ? Object.keys( row.nameMap ) : ( Array.isArray( P.lab.data.locales ) === true && P.lab.data.locales.length > 0 ? P.lab.data.locales : [ Nino.admin.workLocale.current ] );
			const limit = P.lab.data.blockMeta?.limits?.name;

			calm();

			Nino.adminUi.formDialog( {
				title		: word('pool/duplicate/title'),
				message	: word( 'pool/duplicate/message', row.name ),
				submit	: word('pool/duplicate/submit'),
				cancel	: cancelText(),
				nested	: true,
				// The list is drawn anew when the block is duplicated: the button is found when the dialog is closed
				opener	: function() { return dc.getElementById( PREFIX+ 'duplicate-'+ row.n ) },
				fields	: [ { key : 'names', type : 'locales', label : word('blocks/make/name'), locales : locales, work : Nino.admin.workLocale.current, values : row.nameMap, required : true, maxLength : typeof limit === 'number' ? limit : 60 } ],
				onSubmit	: function( values, ctl ) {

					P.lab.call( 'pool-duplicate', { kind : row.kind, key : row.sourceKey, block : row.key, names : values.names }, function( status, response ) {

						if( status === 200 && response !== null && typeof response === 'object' && typeof response.key === 'string' ) {

							ctl.close();
							told( word( 'pool/duplicated', row.key, response.key ) );
							P.focus = '';
							P.focusRow = row.formIds[0];
							stale();
							return;
						}

						ctl.fail( 'names', Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/pool/duplicate' ) );
					} );
				},
			} );
		};

		// A block of the own pool is deleted: no backup, and where a delivered block has the key it is the block of the pool once more
		const remove = function( row ) {

			calm();

			Nino.adminUi.confirm( 'destructive', {
				title		: word('pool/remove/title'),
				message	: word( 'pool/remove/message', row.key )+ ( row.covers === true ? ' '+ word('pool/remove/covers') : '' ),
				yes			: word('pool/remove/yes'),
				no			: cancelText(),
				nested	: true,
				onChoose	: function( yes ) {

					if( yes !== true )
						return;

					P.lab.call( 'pool-remove', { block : row.key }, function( status, response ) {

						if( status === 200 && response !== null && typeof response === 'object' && response.key === row.key ) {

							told( word( response.shown === true ? 'pool/removed/shown' : 'pool/removed', row.key ) );
							renew( row.key );
							stale();
							return;
						}

						told( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/pool/remove' ), 'error' );
					} );
				},
			} );
		};

		// What is said of the forms of a block that were imported: the block and where it came from, the key it was given where another block held its key, and the forms - with the key each has
		// where a form came to a block the working theme had under another key than its own
		const said = function( row, response ) {

			const from = response.taken.source.name !== '' ? response.taken.source.name : row.sourceName;
			const forms = response.forms.map( function( entry ) {

				const form = row.rows.find( function( one ) { return one.formKey === entry.form } );
				const text = form === undefined ? entry.as : form.formText;

				return response.joined === true && ( entry.as !== entry.form || entry.form === '' ) ? text+ ' ('+ entry.as+ ')' : text;
			} ).join(', ');

			if( response.joined === true )
				return word( 'take/block/joined', response.taken.block, from, forms );

			return ( response.as === response.taken.block ? word( 'take/block/taken', response.as, from ) : word( 'take/block/taken/as', response.taken.block, from, response.as ) )+ ( typeof response.named === 'string' && response.named !== '' ? ' '+ word( 'take/block/named', response.named ) : '' )+ ' '+ word( 'take/block/forms', forms );
		};

		// --- the groups ---------------------------------------------------------------------------------------------------

		// How many columns a group spans: as many as it has forms, and no more than the shape has to a row. The kernel keeps one column under 40rem whatever the class of the shape says: the stylesheet gives the group the one
		// column there, and the arrangement of the groups (arranged()) is made for the columns of the shape
		const spanOf = function( count, columns ) {
			return Math.max( 1, Math.min( count, columns ) );
		};

		// The groups in the order the page shows them, for the columns of the shape. Without 'grid-auto-flow: dense', which would draw a small group into a gap before the heading of the next kind, the groups of one kind are put in
		// the order of the rows: the next group that does not fit in what is left of a row gives its place to the next one that does, and the groups stay in their kind
		const arranged = function( groups, columns ) {

			const out = [];
			let at = 0;

			while( at < groups.length ) {

				let end = at;

				while( end < groups.length && groups[end].category === groups[at].category )
					end++;

				const rest = groups.slice( at, end );
				let free = columns;

				while( rest.length > 0 ) {

					let next = rest.findIndex( function( one ) { return spanOf( one.forms.length, columns ) <= free } );

					// A row that none of them fits in is full: the next group opens the next row
					if( next === -1 ) {
						free = columns;
						next = 0;
					}

					const one = rest.splice( next, 1 )[0];

					out.push( one );
					free -= spanOf( one.forms.length, columns );

					if( free <= 0 )
						free = columns;
				}

				at = end;
			}

			return out;
		};

		/**
		 *	The rows of the tiles: one for each block that has a form the switches leave. A group has the fields of the base form of its block - the block's own, which the buttons and the table read - and the forms that are left, in the order
		 *	of the rows; it is told apart by its id, which is the unit of the block: the id of a form is the unit and the key of the form
		 *
		 *	@param		{number}		columns				The columns of the shape of the tiles
		 *
		 *	@return		{Array}
		 */
		const groupsOf = function( columns ) {

			const by = {};
			const list = [];
			const base = {};

			P.rows.forEach( function( row ) {

				if( base[row.unit] === undefined )
					base[row.unit] = row;
			} );

			visible().forEach( function( row ) {

				if( by[row.unit] === undefined ) {

					by[row.unit] = Object.assign( {}, base[row.unit], { id : row.unit, forms : [], title : row.name, pick : row.name, formKey : '', formText : row.name, formHidden : false, loop : false, missing : [] } );
					list.push( by[row.unit] );
				}

				by[row.unit].forms.push( row );
			} );

			list.forEach( function( one ) { one.searchText = one.blockText+ ' '+ one.forms.map( function( form ) { return form.formLabel } ).join(' ') } );

			return arranged( list, columns );
		};

		// Only a block of the own pool is deleted: the button is not there for any other, and the server checks it too
		const removable = function( row ) {
			return row.kind === 'pool' && row.own === true;
		};

		// What a block says of where it is from, small under its forms: the feature of a block of the features, the theme of a block of a theme, and Own for a block of the own pool. A block the feature delivers says nothing: it is the rule
		const marksOf = function( row ) {

			if( row.kind === 'features' && row.feature !== '' )
				return [ row.feature ];

			if( isTheme( row.kind ) === true )
				return [ row.sourceName ];

			return row.kind === 'pool' && row.own === true ? [ word('pool/own') ] : [];
		};

		// The kinds - the categories - of the blocks of the pages stand over their groups, in the order of the page; not in the window of a place or of one block, and not where the directory is sorted: a sort is the hand's order, and
		// a group that follows a heading of another kind is under a wrong heading
		const kinded = function() {
			return P.scope === 'page' && P.only === '' && ( P.held.sort?.key ?? '' ) === '';
		};

		// The heading of a kind: a row of its own over the first group of the kind on the page. It has no data-row, which the directory gives each of its rows, so that no row is of it; every drawing empties the list, and
		// a group looks at what stands before it, so that a kind has one heading on a page. The count is written once the directory has drawn the page (headings())
		const kindHeading = function( row, item ) {

			const list = item.parentNode;
			const siblings = list === null ? [] : Array.from( list.children );
			const before = siblings[siblings.indexOf( item ) - 1];

			if( list === null || ( before !== undefined && before.dataset.poolKind === row.category ) )
				return;

			const heading = el( 'li', 'theme-lab-pool-kind' );

			heading.dataset.poolKind = row.category;
			heading.appendChild( el( 'h3', 'theme-lab-pool-kind-title', row.categoryText ) );
			list.insertBefore( heading, item );
		};

		// The headings count the blocks and the forms the search and the choices leave of their kind, on every page - the rows of the directory - and not the ones of the page that is shown
		const headings = function( table ) {

			if( P.mount === null || table === null )
				return;

			const rows = table.rows();

			P.mount.querySelectorAll('.theme-lab-pool-kind').forEach( function( heading ) {

				const own = rows.filter( function( row ) { return row.category === heading.dataset.poolKind && Array.isArray( row.forms ) === true } );
				const forms = own.reduce( function( sum, row ) { return sum + row.forms.length }, 0 );

				heading.querySelector('.theme-lab-pool-kind-title').textContent = word( 'pool/kind/title', categoryText( heading.dataset.poolKind ), word( own.length === 1 ? 'pool/kind/blocks/one' : 'pool/kind/blocks', own.length ), word( forms === 1 ? 'pool/forms/one' : 'pool/forms', forms ) );
			} );
		};

		/**
		 *	The group of a block, the tile of the directory in the shapes of tiles: the head - the name, how many forms, Select all, Duplicate and Delete of the block -, the description, the tiles of the forms in a grid of as many
		 *	columns as the group spans, and what the block says of its source. The heading of its kind stands over it where it is the first of the kind on the page
		 *
		 *	@param		{Object}		row						The group (groupsOf())
		 *	@param		{Element}		item					The li the directory gave
		 *	@param		{string}		key						The shape: the number of columns
		 *
		 *	@return		{void}
		 */
		const group = function( row, item, key ) {

			const span = spanOf( row.forms.length, Math.max( 1, Number( key ) || 1 ) );
			const kinds = kinded();
			const head = el( 'div', 'theme-lab-pool-group-head' );
			const name = el( kinds === true ? 'h4' : 'h3', 'theme-lab-pool-group-name', row.name );
			const actions = el( 'span', 'theme-lab-pool-group-actions' );
			const forms = el( 'ul', 'theme-lab-pool-forms' );
			const marks = marksOf( row );

			if( kinds === true )
				kindHeading( row, item );

			item.classList.add( 'theme-lab-pool-group' );

			if( span > 1 )
				item.classList.add('theme-lab-pool-group--wide');

			item.style.setProperty( '--theme-lab-pool-span', String( span ) );
			item.dataset.poolKind = row.category;
			name.title = row.name;
			head.appendChild( name );

			// A block of one form says nothing of its forms: the name of the block is the name of the form
			if( row.formCount > 1 ) {
				head.appendChild( el( 'span', 'theme-lab-pool-group-count', row.forms.length < row.formCount ? word( 'pool/group/forms/of', row.forms.length, row.formCount ) : word( 'pool/forms', row.forms.length ) ) );

				if( row.forms.length > 1 )
					actions.appendChild( h.allButton( row ) );
			}

			// Duplicate and Delete are of the block, whichever forms the switches leave
			actions.appendChild( h.duplicateButton( row ) );

			if( removable( row ) === true )
				actions.appendChild( h.removeButton( row ) );

			head.appendChild( actions );
			item.appendChild( head );

			// Its whole text is in its title: the paragraph shows a line or two
			if( row.description !== '' ) {

				const about = el( 'p', 'theme-lab-pool-group-about', row.description );

				about.title = row.description;
				item.appendChild( about );
			}

			item.appendChild( forms );

			row.forms.forEach( function( form ) {

				const tileItem = dc.createElement('li');

				forms.appendChild( tileItem );
				h.tileOf( form, tileItem );
			} );

			if( marks.length > 0 ) {

				const list = el( 'ul', 'theme-lab-pool-marks' );

				marks.forEach( function( mark ) {

					const one = el( 'li', 'theme-lab-pool-mark', mark );

					one.title = mark;
					list.appendChild( one );
				} );
				item.appendChild( list );
			}
		};

		// A column of the table is drawn for a form: the table is given the forms, and a group that was given to it before the directory was drawn anew for the shape has nothing in it
		const ofForm = function( render ) {
			return function( value, row ) { return Array.isArray( row.forms ) === true ? el( 'span' ) : render( value, row ) };
		};

		return {
			id			: 'theme-lab-pool',
			view		: '3',
			// What a window of this pool is opened for: the blocks of the pages, or those of one place (the header or the footer). The call says which; none says the pages
			scope		: function( value ) { return value === 'header' || value === 'footer' ? value : 'page' },
			title		: function() { return word( P.only !== '' ? 'pool/title/forms' : ( P.scope === 'page' ? 'pool/title' : 'pool/title/'+ P.scope ) ) },
			t				: { title : 'pool/title', search : 'pool/search', nomatch : 'pool/nomatch', loading : 'pool/loading', category : 'pool/category', wait : 'pool/wait' },
			list		: { action : 'pool-list', error : '/_admin/theme-lab/error/pool' },
			tile		: {
				action	: 'pool-tile',
				key			: function( row ) { return row.id+ '|'+ Nino.admin.workLocale.current },
				payload	: function( row, token ) { return { kind : row.kind, key : row.sourceKey, block : row.key, variant : row.formKey, locale : Nino.admin.workLocale.current, token : token } },
			},
			// The forms that are ticked are imported, block by block: the answer says the key the block has - -2, -3 ... where the project or the working theme holds that key, not where only a feature does -,
			// the key each form has and what the import leaves to do
			take		: {
				action	: 'pool-take',
				error		: '/_admin/theme-lab/error/pool/take',
				payload	: function( row, stamp ) { return { stamp : stamp, kind : row.kind, key : row.sourceKey, block : row.key, forms : row.forms } },
				done		: function( response ) { return typeof response.as === 'string' && Array.isArray( response.forms ) === true },
				late		: function( row, response ) { return said( row, response ) },
				said		: said,
				// Of a block of the pool or of the features the offer needs the key it has there: its looks are looked for in that block
				offer		: function( row, response, win ) {

					if( response.looks.length === 0 )
						return false;

					const from = response.taken.source.name !== '' ? response.taken.source.name : row.sourceName;

					panel().take.offer( P.lab, Object.assign( { kind : row.kind, key : row.sourceKey, name : from }, row.kind === 'pool' || row.kind === 'features' ? { block : row.key } : {} ), response.as, response.looks, response.stamp, win );

					return true;
				},
			},
			// The forms that are ticked, and what the pool needs of its rows for it
			pick		: {
				// The forms that are ticked, as the requests that import them: the forms of one block - of one source - are one
				groups	: function( rows ) {

					const order = [];
					const by = {};

					rows.forEach( function( row ) {

						if( by[row.unit] === undefined ) {
							by[row.unit] = { id : row.unit+ '|forms', unit : row.unit, kind : row.kind, sourceKey : row.sourceKey, sourceName : row.sourceName, key : row.key, name : row.name, forms : [], rows : [] };
							order.push( by[row.unit] );
						}

						by[row.unit].forms.push( row.formKey );
						by[row.unit].rows.push( row );
					} );

					return order;
				},
				// Duplicate and Delete are of the whole block: the base form, block.tpl, holds them
				whole		: function( row ) { return row.formKey === '' },
			},
			label		: {
				pick			: function( row ) { return word( 'pool/forms/pick/of', row.formText, row.name, row.sourceName ) },
				duplicate	: function( row ) { return word( 'pool/duplicate/of', row.name ) },
				remove		: function( row ) { return word( 'pool/remove/of', row.name ) },
			},
			rows		: rowsOf,
			valid		: function( response ) { return Array.isArray( response.sources ) === true && Array.isArray( response.blocks ) === true },
			// A source that is not there any more is not the choice any more
			read		: function( response ) {

				if( P.source !== '' && P.source !== THEMES && response.sources.some( function( one ) { return one.kind+ '|'+ one.key === P.source } ) === false )
					P.source = '';
			},
			state		: stateOf,
			takeable	: takeable,
			note		: function() { return '' },
			// The tiles of the blocks are groups: one row for each block, arranged for the columns of the shape, and the heading of each kind
			groups	: groupsOf,
			arrange	: arranged,
			group		: group,
			headings	: headings,
			removable	: removable,
			categories	: categoryOptions,
			visible		: visible,
			filters	: function() {

				return [ {
					id			: PREFIX+ 'source',
					label		: word('pool/source'),
					value		: P.source,
					options	: sourceOptions(),
					match		: function( row, value ) { return inChoice( row, value ) },
				} ];
			},
			keep		: function( held ) { return Object.assign( {}, held, { filters : Object.assign( {}, held.filters ?? {}, { [PREFIX+ 'source'] : P.source } ) } ) },
			source	: function( state ) { return state.filters?.[PREFIX+ 'source'] ?? '' },
			columns	: function( nameCell, pickOf ) {

				return [
					{ key : 'pick', label : word('pool/forms/col/pick'), sortable : false, render : ofForm( function( value, row ) { return pickOf( row ) } ) },
					{ key : 'title', label : word('blocks/col/name'), primary : true, render : ofForm( nameCell ) },
					{ key : 'categoryText', label : word('blocks/col/kind') },
					{ key : 'sourceName', label : word('pool/col/source'), render : ofForm( sourceCell ) },
				];
			},
			// The directory says this where no row is left: the chips may leave none of a source that has some
			empty		: function() { return inSource().length > 0 ? word('pool/nomatch') : word( P.source === 'pool|pool' || P.rows.length === 0 ? 'pool/empty' : 'pool/none' ) },
			notes		: notesOf,
			copy		: copy,
			duplicate	: duplicate,
			remove	: remove,
		};
	};


	/**
	 *	The description of the look pool (see blocksPool() for what it holds): a row is a look of a component, a tile and a row of the table alike. The rows are chosen by the group of the component, which the
	 *	area Components calls a component; no source is chosen - the pool of the project is the only one. A look the working theme has says so and is imported only where the hand says that it is replaced.
	 *	The pool is written from the tab Looks of a component (copy()), and from the window (duplicate(), remove())
	 *
	 *	@param		{Object}		h							What the window gives: P (its state), PREFIX, w, told, say, calm, stale, redraw, close
	 *
	 *	@return		{Object}
	 */
	const looksPool = function( h ) {

		const P = h.P;
		const PREFIX = h.PREFIX;
		const told = h.told;
		const say = h.say;
		const calm = h.calm;
		const stale = h.stale;

		// The groups the project has, with their names: the looks of the lab list a group for every component of the register and the page after them; the page is the first, as it is in the area Components
		const groups = function() {

			const list = Array.isArray( P.lab.data.looks ) === true ? P.lab.data.looks : [];

			return list.filter( function( one ) { return one.group === 'page' } ).concat( list.filter( function( one ) { return one.group !== 'page' } ) );
		};

		// The page is a group of the lab with no name of its own: the word of the workbench is its name
		const groupText = function( group ) {

			if( group === 'page' )
				return word('components/page');

			const found = groups().find( function( one ) { return one.group === group } );

			return found !== undefined && found.label !== '' ? found.label : group;
		};

		/**
		 *	The rows the answer makes: one for each entry, which is a tile and a row of the table. The id of a row is the key of its entry
		 *
		 *	@param		{Object}		data					The answer of lookpool-list
		 *
		 *	@return		{Object}										{ table, extra } - the tiles and the rows of the table are the looks, extra is the additions: they have no tile
		 */
		const rowsOf = function( data ) {

			const table = data.entries.filter( function( entry ) { return entry.kind !== 'mod' } ).map( function( entry, at ) {

				const labels = entry.labels !== null && typeof entry.labels === 'object' ? entry.labels : {};
				const label = named( labels, entry.look );
				const component = entry.componentLabel !== '' ? entry.componentLabel : entry.component;
				const directions = Array.isArray( entry.directions ) === true ? entry.directions.map( String ) : [];
				const directionsText = directions.map( directionName ).join(', ');

				return {
					n						: at,
					id					: entry.key,
					unit				: entry.key,
					key					: entry.key,
					own					: entry.own === true,
					covers			: entry.covers === true,
					off					: entry.off === true,
					has					: entry.has === true,
					clash				: entry.clash === true,
					reason			: entry.reason,
					group				: entry.group,
					category		: entry.group,
					categoryText	: entry.group === '' ? '' : groupText( entry.group ),
					component		: entry.component,
					componentText	: component,
					directions	: directions,
					directionsText	: directionsText,
					look				: entry.look,
					label				: label,
					labels			: labels,
					originText	: entry.own === true ? word('pool/own') : word('pool/delivered'),
					title				: entry.component === '' ? entry.key : word( 'pool/tile/title', component, label ),
					searchText	: [ entry.key, component, label, entry.look, entry.group === '' ? '' : groupText( entry.group ) ].join(' '),
				};
			} );

			return { table : table, extra : modRowsOf( data ) };
		};

		// What a row says of the look and its component: a look of the page is told as a look of the page, not of a component that is called page; an addition is told by its word
		const rowText = function( key, row ) {

			if( row.kind === 'mod' )
				return word( key+ '/mod', row.wordText, row.componentText );

			return row.component === 'page' ? word( key+ '/page', row.label ) : word( key, row.label, row.componentText );
		};

		// The name of a direction in the language of the workbench
		const directionName = function( direction ) {
			return word( 'direction/'+ direction );
		};

		// The words of an addition and the names of its axes: one text for each, in the language of the workbench - the lab and the builder say the same words
		const modName = function( mod ) {
			return word( 'mod-word/'+ mod );
		};

		const axisName = function( axis ) {
			return word( 'mod-axis/'+ axis );
		};

		/**
		 *	The rows of the additions the answer has: one for each entry that holds an addition, by the name of its component, then in the order of the axes and the words the kernel has. An addition is no tile
		 *	and no row of the table: it has no picture, and it is listed by its component
		 *
		 *	@param		{Object}		data					The answer of lookpool-list
		 *
		 *	@return		{Array}
		 */
		const modRowsOf = function( data ) {

			const axes = data.axes !== null && typeof data.axes === 'object' ? data.axes : {};
			const order = Object.keys( axes ).reduce( function( list, axis ) { return list.concat( Array.isArray( axes[axis] ) === true ? axes[axis] : [] ) }, [] );

			return data.entries.filter( function( entry ) { return entry.kind === 'mod' } ).map( function( entry, at ) {

				const component = entry.componentLabel !== '' ? entry.componentLabel : entry.component;
				const wordText = modName( entry.word );

				return {
					n						: 'mod-'+ at,
					id					: entry.key,
					unit				: entry.key,
					key					: entry.key,
					kind				: 'mod',
					own					: entry.own === true,
					covers			: false,
					off					: entry.off === true,
					has					: entry.has === true,
					same				: entry.same === true,
					clash				: entry.clash === true,
					reason			: entry.reason,
					group				: entry.group,
					category		: entry.group,
					directions	: [],
					axisText		: axisName( entry.axis ),
					component		: entry.component,
					componentText	: component,
					axis				: entry.axis,
					word				: entry.word,
					wordText		: wordText,
					look				: '',
					labels			: {},
					title				: word( 'lookpool/mod/title', wordText, component ),
					searchText	: [ entry.key, component, wordText, entry.word, axisName( entry.axis ), entry.group === '' ? '' : groupText( entry.group ) ].join(' '),
					order				: order.indexOf( entry.word ) === -1 ? order.length : order.indexOf( entry.word ),
				};
			} ).sort( function( one, other ) {
				return one.componentText.localeCompare( other.componentText ) || one.order - other.order;
			} );
		};

		// What stands of a look that has no picture: the pool refuses it, the feature of its component is off, or the tile said that it has no demo or no room in the theme
		const stateOf = function( row ) {

			if( row.reason !== '' )
				return word( 'lookpool/state/refused', row.reason );

			if( row.off === true )
				return word('lookpool/state/off');

			if( row.clash === true )
				return word('lookpool/state/clash');

			const mark = P.marks[row.id];

			if( mark === undefined )
				return '';

			if( mark.state === 'off' )
				return word('lookpool/state/off');

			// The tile says what the list did not know: an import in this window made the word the other thing in the working theme
			if( mark.state === 'clash' )
				return word('lookpool/state/clash');

			if( mark.state === 'refused' )
				return word( 'lookpool/state/refused', mark.reason );

			return mark.state === 'limit' ? word('lookpool/state/limit') : word('lookpool/state/demo');
		};

		// A look that can be imported: the pool reads it and the feature of its component is on. No picture - no demo, no room - is no reason against it: the server says what is to say
		const takeable = function( row ) {

			const mark = P.marks[row.id];

			return row.reason === '' && row.off !== true && row.clash !== true && ( mark === undefined || ( mark.state !== 'off' && mark.state !== 'refused' && mark.state !== 'clash' ) );
		};

		// The working theme has the look: the line under the name says so until it is imported, and then the badge does
		const hasText = function( row ) {
			return row.has === true && P.imported[row.unit] !== true ? word('pool/take/looks/state/have') : '';
		};

		// What a row of the additions says of its state: it is refused or off, or the working theme has the word - with the same values, or with others - or nothing
		const modState = function( row ) {

			if( row.reason !== '' )
				return word( 'lookpool/state/refused', row.reason );

			if( row.off === true )
				return word('lookpool/state/off');

			if( row.clash === true )
				return word('lookpool/state/clash');

			if( row.has === false && P.imported[row.unit] !== true )
				return '';

			return word( row.same === true || P.imported[row.unit] === true ? 'lookpool/mod/state/same' : 'lookpool/mod/state/differs' );
		};

		/**
		 *	The list of the additions: below the tiles, one group for each component with a row for each word - its axis and where the theme stands with it -, the button to import it where it can be imported
		 *	and the one to delete it where it is the project's own. An addition the working theme has with the same values is imported: the badge says so in place of the button
		 *
		 *	@return		{Element|null}						null where the pool has no addition
		 */
		const modsOf = function() {

			// What the directory above shows - the component, the direction, the search - says which of the additions stay
			const query = String( P.held.query ?? '' ).trim().toLowerCase();
			const category = P.held.category ?? '';
			const direction = P.held.filters?.[PREFIX+ 'direction'] ?? '';
			const rows = P.extra.filter( function( row ) {
				return ( category === '' || row.category === category ) && ( direction === '' || direction === NO_DIRECTION ) && ( query === '' || row.searchText.toLowerCase().indexOf( query ) !== -1 );
			} );

			if( rows.length === 0 )
				return null;

			const box = el( 'div', 'theme-lab-pool-mods' );
			const components = [];

			box.appendChild( Nino.adminUi.sectionTitle( word('lookpool/mods/title') ) );
			box.appendChild( Nino.adminUi.hint( word('lookpool/mods/hint') ) );

			rows.forEach( function( row ) {

				if( components.length === 0 || components[components.length - 1].component !== row.component )
					components.push( { component : row.component, text : row.componentText, rows : [] } );

				components[components.length - 1].rows.push( row );
			} );

			components.forEach( function( one ) {

				box.appendChild( Nino.adminUi.list( one.rows.map( function( row ) {

					const state = modState( row );
					const actions = [];

					if( takeable( row ) === true )
						actions.push( row.has === true && ( row.same === true || P.imported[row.unit] === true ) ? h.importedBadge() : h.takeButton( row ) );

					if( row.own === true )
						actions.push( h.removeButton( row ) );

					return { key : row.id, title : row.wordText, badge : row.own === true ? word('pool/own') : '', detail : [ axisName( row.axis ), state ].filter( function( text ) { return text !== '' } ).join(' \u00b7 '), actions : actions };
				} ), { title : one.text, level : 3, label : word( 'lookpool/mods/of', one.text ) } ) );
			} );

			return box;
		};


		// The groups the project has, each with how many looks the pool has of it - the one that is chosen even where it has none -, in the order of the lab
		const categoryOptions = function() {

			const counts = {};

			P.rows.forEach( function( row ) { counts[row.category] = ( counts[row.category] ?? 0 ) + 1 } );

			return [ { value : '', label : word( 'lookpool/category/all', P.rows.length ) } ].concat( groups().filter( function( one ) { return counts[one.group] !== undefined || one.group === ( P.held.category ?? '' ) } ).map( function( one ) {
				return { value : one.group, label : word( 'lookpool/category/choice', groupText( one.group ), counts[one.group] ?? 0 ) };
			} ) );
		};

		// What the choice of the direction says of a row that has none
		const NO_DIRECTION = '@none';

		// The directions the looks of the pool have, each with how many looks have it, in the order of the list the server gives, and the looks that have none last
		const directionOptions = function() {

			const counts = {};
			let bare = 0;

			P.rows.forEach( function( row ) {

				row.directions.forEach( function( one ) { counts[one] = ( counts[one] ?? 0 ) + 1 } );

				if( row.directions.length === 0 )
					bare++;
			} );

			const words = Array.isArray( P.data?.directions ) === true ? P.data.directions : [];
			const options = [ { value : '', label : word( 'lookpool/direction/all', P.rows.length ) } ].concat( words.filter( function( one ) { return counts[one] !== undefined } ).map( function( one ) {
				return { value : one, label : word( 'lookpool/direction/choice', directionName( one ), counts[one] ?? 0 ) };
			} ) );

			if( bare > 0 )
				options.push( { value : NO_DIRECTION, label : word( 'lookpool/direction/none', bare ) } );

			return options;
		};

		// What the list says besides the rows: the looks of the pool that are not listed
		const notesOf = function() {

			const notes = el( 'div', 'theme-lab-pool-notes' );

			if( P.data.more > 0 )
				notes.appendChild( Nino.adminUi.notice( word( 'lookpool/more', P.data.more ), { kind : 'info' } ) );

			return notes;
		};

		// The question of an import over a look the working theme has: the look is replaced
		const replace = function( row, go ) {

			Nino.adminUi.confirm( 'destructive', {
				title		: word( row.kind === 'mod' ? 'lookpool/take/replace/title/mod' : 'lookpool/take/replace/title' ),
				message	: rowText( 'lookpool/take/replace', row ),
				yes			: word('pool/take'),
				no			: cancelText(),
				nested	: true,
				onChoose	: function( yes ) {

					if( yes === true )
						go('replace');
				},
			} );
		};

		// --- the own pool -----------------------------------------------------------------------------------------------

		// A look of the pool that was replaced or deleted is another look under the same key: its picture is asked for anew, under the token it has (the draft it holds is of the look that is gone), and what its tile said of it is said anew
		const renew = function( key ) {

			if( P.tiles[key] !== undefined )
				P.tiles[key].until = 0;

			delete P.marks[key];
		};

		/**
		 *	A look of the working theme is copied into the own look pool, the way the saved theme has it. A key the pool holds is asked first (the server answers 409 theme-lab_pool_look_ask and writes nothing); the
		 *	dialog names the look that is replaced - the own or the delivered one. choiceDialog() and not confirm(): the question is always asked, whatever the mode of the site says
		 *
		 *	@param		{Object}				one						{ group, component, look, name } - the look of the working theme, with its name as it is shown
		 *	@param		{Element|Function|null}	opener		The element that gets the focus back once the copy is done or the dialog is closed
		 *
		 *	@return		{void}
		 */
		const copy = function( one, opener ) {

			// A look of the page is told as a look of the page, not of a component of that name
			const copyText = function( key ) {
				return one.component === 'page' ? word( key+ '/page', one.look ) : word( key, one.look, one.component );
			};

			const back = function() {

				const target = typeof opener === 'function' ? opener() : opener;

				if( target !== null && target !== undefined && target.isConnected === true )
					target.focus();
			};

			if( P.lab === null || P.copying === true )
				return;

			P.copying = true;

			const send = function( over ) {

				P.lab.call( 'lookpool-copy', { stamp : P.lab.stamp(), group : one.group, component : one.component, look : one.look, over : over }, function( status, response ) {

					const answered = response !== null && typeof response === 'object';

					P.copying = false;

					if( status === 200 && answered === true && typeof response.key === 'string' ) {

						say( copyText( response.replaced === true ? 'lookpool/copied/over' : 'lookpool/copied' ) );
						renew( response.key );
						stale();
						back();
						return;
					}

					if( answered === true && response.code === 'theme-lab_changed' ) {
						P.lab.moved();
						return;
					}

					if( answered === true && response.code === 'theme-lab_pool_look_ask' && over === false ) {
						question( one, response, opener, function() { P.copying = true; send( true ) }, copyText( 'lookpool/copy/message' ) );
						return;
					}

					say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/lookpool/copy' ), 'error' );
					back();
				} );
			};

			send( false );
		};

		// The question of a copy: the look that is replaced
		const question = function( one, response, opener, yes, message ) {

			const held = response.held !== null && typeof response.held === 'object' ? response.held : null;
			const content = el( 'div', 'theme-lab-pool-question' );

			// choiceDialog() draws the content in the place of the message: the question is the first paragraph of the content
			content.appendChild( el( 'p', '', message ) );

			if( held !== null )
				content.appendChild( el( 'p', '', word( held.own === true ? 'lookpool/copy/over/own' : 'lookpool/copy/over/delivered', response.key, named( held.labels, response.key ) ) ) );

			Nino.adminUi.choiceDialog( {
				title			: word('lookpool/copy/title'),
				message		: message,
				content		: content,
				opener		: opener ?? undefined,
				choices		: [
					{ value : 'cancel', label : cancelText(), kind : 'secondary' },
					{ value : 'yes', label : word( held !== null ? 'lookpool/copy/yes/over' : 'lookpool/copy/yes' ), kind : held !== null && held.own === true ? 'danger' : 'primary' },
				],
				onChoose	: function( value ) {

					if( value === 'yes' )
						yes();
				},
			} );
		};

		// Any look of the tiles is duplicated into the own pool: the word and the label in each language are asked for. The dialog stands on the window
		const duplicate = function( row ) {

			const locales = Object.keys( row.labels ).length > 0 ? Object.keys( row.labels ) : ( Array.isArray( P.lab.data.locales ) === true && P.lab.data.locales.length > 0 ? P.lab.data.locales : [ Nino.admin.workLocale.current ] );
			const limit = P.lab.data.limits?.label ?? 200;

			calm();

			Nino.adminUi.formDialog( {
				title		: word('lookpool/duplicate/title'),
				message	: word( 'lookpool/duplicate/message', row.title ),
				submit	: word('lookpool/duplicate/submit'),
				cancel	: cancelText(),
				nested	: true,
				// The list is drawn anew when the look is duplicated: the button is found when the dialog is closed
				opener	: function() { return dc.getElementById( PREFIX+ 'duplicate-'+ row.n ) },
				fields	: [
					{ key : 'word', type : 'text', label : word('looks/word'), help : word('lookpool/duplicate/word'), required : true, maxLength : 40 },
					{ key : 'names', type : 'locales', label : word('looks/label'), help : word( 'looks/label/help', limit ), locales : locales, work : Nino.admin.workLocale.current, values : row.labels, required : true, maxLength : limit },
				],
				onSubmit	: function( values, ctl ) {

					P.lab.call( 'lookpool-duplicate', { entry : row.key, word : values.word.trim(), names : values.names }, function( status, response ) {

						if( status === 200 && response !== null && typeof response === 'object' && typeof response.key === 'string' ) {

							ctl.close();
							told( word( 'lookpool/duplicated', row.key, response.key ) );
							P.focus = '';
							P.focusRow = row.id;
							stale();
							return;
						}

						ctl.fail( response !== null && typeof response === 'object' && response.field === 'names' ? 'names' : 'word', Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/lookpool/duplicate' ) );
					} );
				},
			} );
		};

		// A look of the own pool is deleted: no backup, and where a delivered look has the key it is the look of the pool once more
		const remove = function( row ) {

			calm();

			Nino.adminUi.confirm( 'destructive', {
				title		: word( row.kind === 'mod' ? 'lookpool/remove/title/mod' : 'lookpool/remove/title' ),
				message	: word( 'lookpool/remove/message', row.title )+ ( row.covers === true ? ' '+ word('lookpool/remove/covers') : '' ),
				yes			: word( row.kind === 'mod' ? 'lookpool/remove/yes/mod' : 'lookpool/remove/yes' ),
				no			: cancelText(),
				nested	: true,
				onChoose	: function( yes ) {

					if( yes !== true )
						return;

					P.lab.call( 'lookpool-remove', { entry : row.key }, function( status, response ) {

						if( status === 200 && response !== null && typeof response === 'object' && response.key === row.key ) {

							told( word( response.shown === true ? 'lookpool/removed/shown' : 'lookpool/removed', row.title ) );
							renew( row.key );
							stale();
							return;
						}

						told( Nino.adminUi.api.errorText( status, response, row.kind === 'mod' ? '/_admin/theme-lab/error/lookpool/remove/mod' : '/_admin/theme-lab/error/lookpool/remove' ), 'error' );
					} );
				},
			} );
		};

		return {
			id			: 'theme-lab-looks',
			view		: '4',
			scope		: function() { return '' },
			t				: { title : 'lookpool/title', search : 'lookpool/search', nomatch : 'lookpool/nomatch', loading : 'lookpool/loading', category : 'lookpool/category', wait : 'lookpool/wait' },
			list		: { action : 'lookpool-list', error : '/_admin/theme-lab/error/lookpool' },
			tile		: {
				action	: 'lookpool-tile',
				key			: function( row ) { return row.id },
				payload	: function( row, token ) { return { entry : row.key, token : token } },
			},
			take		: {
				action	: 'lookpool-take',
				error		: function( row ) { return row.kind === 'mod' ? '/_admin/theme-lab/error/lookpool/take/mod' : '/_admin/theme-lab/error/lookpool/take' },
				payload	: function( row, stamp, how ) { return { stamp : stamp, entry : row.key, how : how } },
				done		: function( response ) { return response.taken !== null && typeof response.taken === 'object' },
				late		: function( row ) { return rowText( 'lookpool/taken', row ) },
				said		: function( row ) { return rowText( 'lookpool/taken', row ) },
				offer		: function() { return false },
			},
			label		: {
				take			: function( row ) { return word( 'lookpool/take/of', row.title ) },
				duplicate	: function( row ) { return word( 'lookpool/duplicate/of', row.title ) },
				remove		: function( row ) { return word( 'lookpool/remove/of', row.title ) },
			},
			rows		: rowsOf,
			valid		: function( response ) { return Array.isArray( response.entries ) === true },
			read		: function() {},
			state		: stateOf,
			takeable	: takeable,
			about		: hasText,
			note		: hasText,
			badge		: function( row ) { return row.own === true ? word('pool/own') : '' },
			removable	: function( row ) { return row.own === true },
			after		: modsOf,
			categories	: categoryOptions,
			filters	: function() {

				return [ {
					id			: PREFIX+ 'direction',
					label		: word('lookpool/direction'),
					value		: P.held.filters?.[PREFIX+ 'direction'] ?? '',
					options	: directionOptions(),
					match		: function( row, value ) { return value === '' || ( value === NO_DIRECTION ? row.directions.length === 0 : row.directions.includes( value ) ) },
				} ];
			},
			// A direction that no look has is not kept: the choice goes back to all, as the one of the component does
			keep		: function( held ) {

				const id = PREFIX+ 'direction';

				if( directionOptions().some( function( one ) { return one.value === ( held.filters?.[id] ?? '' ) } ) === true )
					return held;

				return Object.assign( {}, held, { filters : Object.assign( {}, held.filters ?? {}, { [id] : '' } ) } );
			},
			source	: function() { return '' },
			columns	: function( nameCell ) {

				return [
					{ key : 'title', label : word('lookpool/col/look'), primary : true, render : nameCell },
					{ key : 'categoryText', label : word('lookpool/col/component') },
					{ key : 'directionsText', label : word('lookpool/col/direction') },
					{ key : 'originText', label : word('lookpool/col/origin') },
				];
			},
			// The pool has looks but the chosen component or direction has none: the sentence says that, and the one of an empty pool stays for a pool that is empty
			empty		: function() { return word( P.rows.length > 0 || P.extra.length > 0 ? 'lookpool/none' : 'lookpool/empty' ) },
			notes		: notesOf,
			replace	: replace,
			copy		: copy,
			duplicate	: duplicate,
			remove	: remove,
		};
	};

	// The area Header & footer draws two pictures of its own: they are drafts of the same budget as the tiles of the windows
	panel().draft = draft;
	panel().tile = tile;
	panel().sight = sight;
	panel().views = viewsOf;
	panel().pool = make( 'theme-lab-pool', blocksPool );
	panel().lookpool = make( 'theme-lab-looks', looksPool );

} )(window,document);

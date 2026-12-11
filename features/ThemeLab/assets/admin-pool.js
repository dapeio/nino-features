/**
 *	Nino features
 *	Theme lab / Pool		The block pool of the panel "Theme lab", a window over the lab (see admin-blocks.js, which has the button Import in the bar and opens it): the blocks of every source there is to
 *											import from - the pool of the project (the blocks the project has of its own and the ones the feature delivers) and each theme - as live tiles, and the way to import one into the
 *											working theme with a click.
 *
 *											One request (theme-lab/pool-list) reads every source; it is made when the window is opened and the list is older than half a minute. The directory (Nino.adminUi.directory with views)
 *											has two shapes of tiles - three to a row with a bar under the picture, four to a row with the bar over it - and the table; over them stand the categories with how many rows each has in the
 *											source that is chosen, the search, the choice of the source and the choice of the shape. A block is a block of its source and its key: the same key in the pool and in two themes are three
 *											blocks, and each says its source and its key. A tile is a form of a block - block.tpl and each variant - so that a block with seven forms has seven tiles, each in its own style, and the table
 *											has one row for the block with how many forms it has. What the hand chose - the shape, the source, the category, the search - is kept when the window is closed and is there when it is opened.
 *
 *											The picture of a tile is a page of the website with the form of the block alone on it, in the stylesheet of the working theme (theme-lab/pool-tile, a frame the browser draws as a picture): it is asked
 *											for when the tile is on screen and not before, once for as long as the draft the server keeps for it holds, and the server keeps the newest 192 (TILES), which the tiles of the blocks and the tiles of the looks of the look pool share. A block the kernel does not read says why in its
 *											picture, a block that needs a feature that is off says so, and neither has a button. The button imports the block - every form of it - into the working theme (theme-lab/pool-take, soft, on the stamp)
 *											and the window stays open: the block says Imported on every tile and row it is in, and the next block is imported on the stamp the answer gave (the lab itself is read anew when the window is
 *											closed). Of a theme the looks the block names that the working theme has not are offered (admin-take.js), of the pool the looks the block brings (parts/) are offered the same way, the ones
 *											its templates use ticked: the offer takes the place of the tiles in the window and gives them back.
 *
 *											The own pool (private/data/theme-lab/pool/) is written from here: a block of the working theme is copied into it (copy(), called from the Blocks table and the view of a block), any tile is duplicated
 *											into it, a block of it is deleted, and in the window the whole pool is downloaded as one file (a post into a hidden frame, as the lab's file is). A toast does not show above a window that fills the
 *											screen: what the window has to say it says in a line of its own at the top of its content, besides the toast that a screen reader reads.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// The shapes of the rows: the key is the class of the grid (nino-admin-tiles--3) and the sizes of the kernel's tiles
	const VIEWS = [ { key : '3', icon : 'layout-grid' }, { key : '4', icon : 'grid-3x3' }, { key : 'table', icon : 'table' } ];
	// The page a tile shows is laid out as a desktop lays it out and scaled into its box
	const TILE = { width : 960, height : 600 };
	// How many drafts of tiles the server keeps (two pages of 96: BlockPool::TILES), and how long before they end the picture is asked for anew
	const TILES = 192;
	const GRACE = 30000;
	// How long what the list read is trusted
	const FRESH = 30000;
	const PREFIX = 'theme-lab-pool-';
	// Whether a row is of the source that is chosen: '' is every source, THEMES the themes - every source but the pool - and any other value one source by its kind and key
	const THEMES = '@themes';

	// What the window holds: the lab, what the list read (the answer, its tiles - a row for each form - and its blocks - a row for each block - and when), what the hand chose that outlives every drawing and every
	// opening (the state of the directory, the source, the shape), the pictures that were asked for (the newest 192 by the form of the block and its source), what a tile said of its block (off, refused), the
	// directory that is drawn, the observer of the tiles, the id of the button that has the focus once the window is drawn, the blocks that were imported while the window is open, the stamp the last import
	// answered ('' before the first), and the window itself with the elements of its content (the line, the body, the step that takes the place of the body) and what called it
	const P = {
		lab : null, data : null, cards : [], blocks : [], at : 0, wait : false, failed : '', held : {}, source : '', view : '3', tiles : {}, marks : {}, table : null, look : null, boxes : [],
		focus : '', focusRow : '', entry : false, taking : false, copying : false, pending : 0, out : {},
		dialog : null, done : null, mount : null, line : null, body : null, step : null, scroll : 0, pressed : '', imported : {}, touched : false, stamp : '',
	};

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

	// The name of a block or of a source in the language of the workbench; the key where the language has none
	const named = function( names, fallback ) {

		const list = names !== null && typeof names === 'object' ? names : {};
		const text = list[Nino.admin.workLocale.current] ?? list[Object.keys( list )[0]] ?? '';

		return typeof text === 'string' && text !== '' ? text : fallback;
	};

	const categoryText = function( category ) {

		if( category === '' )
			return word('pool/category/none');

		return Nino.content.getText( '/_admin/theme-lab/blocks/category/'+ category ) === '/_admin/theme-lab/blocks/category/'+ category ? category : word( 'blocks/category/'+ category );
	};

	/**
	 *	The rows the answer makes: a block is a block of one source - the same key of two sources are two blocks - and each of its forms is a tile. The id of a tile is the id of its block and the key of its
	 *	form, last, so that the key of the block stays the third part of it
	 *
	 *	@param		{Object}		data					The answer of pool-list
	 *
	 *	@return		{Object}										{ cards, blocks }
	 */
	const rowsOf = function( data ) {

		const sources = {};
		const cards = [];
		const blocks = [];

		data.sources.forEach( function( one ) { sources[one.kind+ '|'+ one.key] = one } );

		data.blocks.forEach( function( block ) {

			const source = sources[block.source.kind+ '|'+ block.source.key] ?? { kind : block.source.kind, key : block.source.key, name : '' };
			const name = named( block.names, block.key );
			const forms = Array.isArray( block.forms ) === true && block.forms.length > 0 ? block.forms : [ { key : '', label : name } ];
			const id = source.kind+ '|'+ source.key+ '|'+ block.key;

			const common = {
				blockId			: id,
				kind				: source.kind,
				sourceKey		: source.key,
				sourceId		: source.kind+ '|'+ source.key,
				sourceName	: source.name !== '' ? source.name : source.key,
				key					: block.key,
				name				: name,
				names				: Object.values( block.names ?? {} ).join(' '),
				nameMap			: block.names !== null && typeof block.names === 'object' ? block.names : {},
				own					: block.own === true,
				covers			: block.covers === true,
				category		: block.category,
				categoryText	: categoryText( block.category ),
				side				: block.side,
				forms				: forms.length,
				formsText		: forms.length === 1 ? word('pool/forms/one') : word( 'pool/forms', forms.length ),
				reason			: block.reason,
				formIds			: forms.map( function( form ) { return id+ '|'+ String( form.key ) } ),
			};

			blocks.push( Object.assign( { n : blocks.length, id : id, searchText : block.key+ ' '+ Object.values( block.names ?? {} ).join(' ')+ ' '+ common.sourceName+ ' '+ forms.map( function( form ) { return String( form.label ) } ).join(' ') }, common ) );

			forms.forEach( function( form, at ) {

				// block.tpl that is labelled by the name of the block is the base form of a block that has more
				const label = form.key === '' && form.label === name ? word('pool/form/base') : String( form.label );

				cards.push( Object.assign( {
					n						: cards.length,
					id					: common.formIds[at],
					formKey			: String( form.key ),
					formLabel		: String( form.label ),
					title				: forms.length > 1 ? word( 'pool/tile/title', name, label ) : name,
					searchText	: block.key+ ' '+ common.names+ ' '+ common.sourceName+ ' '+ String( form.label ),
				}, common ) );
			} );
		} );

		return { cards : cards, blocks : blocks };
	};

	// What stands of a block or form that has no picture: the kernel does not read it, or a feature it needs is off. One that is none of both has no word here
	const stateOf = function( row ) {

		if( row.reason !== '' )
			return word( 'blocks/state/refused', row.reason );

		const marks = row.formIds.map( function( id ) { return P.marks[id] } ).filter( function( mark ) { return mark !== undefined } );
		const refused = marks.find( function( mark ) { return mark.state !== 'off' } );

		if( refused !== undefined )
			return refused.reason !== '' ? word( 'blocks/state/refused', refused.reason ) : word('pool/tile/refused');

		// The tile of a form says that its own feature is off, whatever the other forms of the block are; the row of a block says it where every form is
		if( row.formKey !== undefined )
			return P.marks[row.id] !== undefined ? word('pool/tile/off') : '';

		return marks.length === row.formIds.length ? word('pool/tile/off') : '';
	};

	// A block or form that can be imported: the kernel reads it and no feature it needs is off
	const takeable = function( row ) {
		return stateOf( row ) === '';
	};

	// --- the pictures -----------------------------------------------------------------------------------------------

	const tileKey = function( row ) {
		return row.id+ '|'+ Nino.admin.workLocale.current;
	};

	// The frame of a tile, once there is an address for it: a picture and no page, with no right at all
	const frameOf = function( box, held ) {

		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';
		const frame = el( 'iframe', 'theme-lab-pool-frame' );

		frame.setAttribute( 'sandbox', '' );
		frame.setAttribute( 'loading', 'lazy' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'src', dir+ held.address+ ( held.address.indexOf('?') === -1 ? '?' : '&' )+ held.query );
		box.appendChild( frame );
		Nino.adminUi.scaleFrame( frame, box, TILE.width, TILE.height );
	};

	// What a picture says in place of the page
	const noteIn = function( box, text ) {

		box.innerHTML = '';
		box.classList.add('theme-lab-pool-picture--note');
		box.appendChild( el( 'span', 'theme-lab-pool-note', text ) );
	};

	// The tile of a form that has no picture to import by: its button is gone and its picture says why
	const settle = function( row ) {

		if( P.mount === null )
			return;

		Array.from( P.mount.querySelectorAll( '[data-pool-row]' ) ).filter( function( one ) { return one.dataset.poolRow === row.id } ).forEach( function( item ) {

			const picture = item.querySelector('.theme-lab-pool-picture');
			const buttons = item.querySelectorAll('[data-pool-take]');

			buttons.forEach( function( one ) { one.remove() } );

			if( picture !== null )
				noteIn( picture, stateOf( row ) );

			item.classList.add('theme-lab-pool-tile--off');
		} );
	};

	/**
	 *	The picture of a tile is asked for when its box is on screen, and once for as long as the draft holds: the token goes with the request, so that the server renews the draft that is its
	 *	own and does not keep a second one. The server keeps the newest TILES drafts and drops the oldest where a new one is made, in the order in which it was asked for: P.tiles has the same order. A
	 *	token that is held is used for the frame at once only where so few drafts can be made before the frame has loaded - the ones that are newer than it, the requests that are out and the tiles that
	 *	are asked for together with this one - that it cannot be the oldest to fall out; any other is asked for with its token, which renews it (it becomes the newest) or, where it was dropped, makes a
	 *	new one, and the frame is made from the answer. A tile whose request is out is not asked for a second time: a box that is drawn a second time for it waits for that answer, or the server would make a second draft that
	 *	the client does not know of and its order of the drafts would be ahead of the client's. Every form of a block is a draft of its own: the form is the variant of the request
	 *
	 *	@param		{Element}		box
	 *	@param		{Object}		row
	 *	@param		{number}		together			How many tiles are asked for in the same turn, this one included
	 *
	 *	@return		{void}
	 */
	const ask = function( box, row, together = 1 ) {

		if( box.querySelector('iframe') !== null || takeable( row ) === false )
			return;

		const key = tileKey( row );
		const held = P.tiles[key];

		const keys = Object.keys( P.tiles );

		if( held !== undefined && Date.now() < held.until && keys.length - 1 - keys.indexOf( key ) + P.pending + together < TILES ) {
			frameOf( box, held );
			return;
		}

		// The tile is already asked for and its answer is not in: this box waits for it and does not make a second draft
		if( P.out[key] !== undefined ) {
			P.out[key].push( box );
			return;
		}

		const waiting = P.out[key] = [ box ];

		P.pending++;
		P.lab.call( 'pool-tile', { kind : row.kind, key : row.sourceKey, block : row.key, variant : row.formKey, locale : Nino.admin.workLocale.current, token : held === undefined ? '' : held.token }, function( status, response ) {

			const answered = response !== null && typeof response === 'object';
			const boxes = waiting.filter( function( one ) { return one.isConnected !== false && one.querySelector('iframe') === null } );

			P.pending--;

			if( P.out[key] === waiting )
				delete P.out[key];

			if( status !== 200 || answered === false ) {

				boxes.forEach( function( one ) { noteIn( one, word('pool/tile/failed') ) } );
				return;
			}

			if( response.state === 'off' || response.state === 'refused' ) {

				P.marks[row.id] = { state : response.state, reason : typeof response.reason === 'string' ? response.reason : '' };
				delete P.tiles[key];
				settle( row );
				return;
			}

			delete P.tiles[key];
			P.tiles[key] = { token : response.token, query : response.query, address : response.address, until : Date.now() + response.ttl * 1000 - GRACE };

			Object.keys( P.tiles ).slice( 0, Math.max( 0, Object.keys( P.tiles ).length - TILES ) ).forEach( function( old ) { delete P.tiles[old] } );

			boxes.forEach( function( one ) {

				frameOf( one, P.tiles[key] );

				// The theme has no room for every look of the block: the picture says so
				if( response.cut === true )
					one.appendChild( el( 'span', 'theme-lab-pool-cut', word('pool/tile/cut') ) );
			} );
		} );
	};

	// The tile is looked at: its picture is asked for once it is on screen (a little before it is)
	const watch = function( box, row ) {

		P.boxes = P.boxes.filter( function( one ) {

			if( one.isConnected === true )
				return true;

			if( P.look !== null )
				P.look.unobserve( one );

			return false;
		} );

		box.poolRow = row;

		if( takeable( row ) === false )
			return;

		if( P.look === null ) {
			ask( box, row );
			return;
		}

		P.boxes.push( box );
		P.look.observe( box );
	};

	// --- importing ----------------------------------------------------------------------------------------------------

	const buttonsOf = function() {
		return P.mount === null ? [] : Array.from( P.mount.querySelectorAll('[data-pool-take]') );
	};

	const importedBadge = function() {
		return el( 'span', 'nino-admin-badge theme-lab-pool-imported', word('pool/imported') );
	};

	// A block that is imported says so on every tile and every row it is in: the button is the badge, and nothing is drawn anew
	const markImported = function( blockId ) {

		buttonsOf().filter( function( one ) { return one.dataset.poolBlock === blockId } ).forEach( function( one ) { one.replaceWith( importedBadge() ) } );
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

			if( P.dialog !== null && P.dialog.buttons.download !== undefined )
				P.dialog.buttons.download.hidden = true;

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

			if( P.dialog !== null && P.dialog.buttons.download !== undefined )
				P.dialog.buttons.download.hidden = false;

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
	 *	The block is imported into the working theme, on the stamp the last answer gave (the one the screen read for the first). A draft that stands makes it wait: a block is imported into the saved theme.
	 *	The answer says the key the copy has and what it leaves to do: of a theme the looks it names that the working theme has not are offered, of the pool it is said that it draws the default look there. The
	 *	window stays open, and the stamp of the answer is the stamp of the next import: the screen behind it is read anew when the window is closed
	 *
	 *	@param		{Object}		row						A tile or a row of the table
	 *
	 *	@return		{void}
	 */
	const take = function( row ) {

		if( P.taking === true )
			return;

		if( P.lab.isDirty() === true ) {
			told( word('pool/wait') );
			return;
		}

		calm();
		P.taking = true;
		P.pressed = row.id;
		buttonsOf().forEach( function( one ) { one.disabled = true } );

		P.lab.call( 'pool-take', { stamp : P.stamp !== '' ? P.stamp : P.lab.stamp(), kind : row.kind, key : row.sourceKey, block : row.key }, function( status, response ) {

			const answered = response !== null && typeof response === 'object';

			P.taking = false;
			buttonsOf().forEach( function( one ) { one.disabled = false } );

			if( status !== 200 || answered === false || typeof response.as !== 'string' ) {

				if( answered === true && response.code === 'theme-lab_changed' ) {
					moved();
					return;
				}

				told( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/pool/take' ), 'error' );
				return;
			}

			const from = response.taken.source.name !== '' ? response.taken.source.name : row.sourceName;

			if( typeof response.stamp === 'string' )
				P.stamp = response.stamp;

			P.touched = true;
			P.imported[row.blockId] = true;

			// The pictures are drawn in the stylesheet of the working theme, which the copy may have given a look: they are asked for anew, under the tokens they have
			Object.keys( P.tiles ).forEach( function( key ) { P.tiles[key].until = 0 } );

			// The window was closed while the request was out: the lab is read anew, and there is nobody to say it to
			if( P.mount === null ) {
				say( word( 'take/block/taken', response.as, from ) );
				panel().reload();
				return;
			}

			told( ( response.as === response.taken.block ? word( 'take/block/taken', response.as, from ) : word( 'take/block/taken/as', response.taken.block, from, response.as ) )+ ( typeof response.named === 'string' && response.named !== '' ? ' '+ word( 'take/block/named', response.named ) : '' ) );
			markImported( row.blockId );

			if( response.looks.length === 0 ) {
				redraw();
				return;
			}

			// Of a block of the pool the offer needs the key it has there: its looks are looked for in that block
			panel().take.offer( P.lab, Object.assign( { kind : row.kind, key : row.sourceKey, name : from }, row.kind === 'pool' ? { block : row.key } : {} ), response.as, response.looks, response.stamp, win );
		} );
	};

	// The tiles are drawn anew - their pictures are asked for under the tokens they have - and the focus is on the one that was pressed
	const redraw = function() {

		draw();

		if( P.table !== null && P.pressed !== '' )
			P.table.focusRow( P.pressed );
	};

	// The theme is not the one the window was drawn on: the window is closed and the lab is read anew
	const moved = function() {

		P.touched = false;
		close();
		P.lab.moved();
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
	const stale = function() {

		P.at = 0;

		if( P.mount !== null )
			load();
	};

	const cancelText = function() {
		return Nino.content.getText('/_admin/common/label/cancel');
	};

	// The looks of the answer as the dialog names them: component/look, each once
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
						P.focusRow = row.id;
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

		let frame = dc.getElementById('theme-lab-pool-file');

		if( frame === null ) {
			frame = dc.createElement('iframe');
			frame.id = 'theme-lab-pool-file';
			frame.name = 'theme-lab-pool-file';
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
		form.target = 'theme-lab-pool-file';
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

	// The button of a block that is not imported yet, the badge of one that is. A block is imported whole, whichever of its forms is pressed
	const takeButton = function( row ) {

		if( P.imported[row.blockId] === true )
			return importedBadge();

		const label = word( 'pool/take/of', row.title ?? row.name, row.sourceName );
		const one = Nino.adminUi.button( word('pool/take'), function() { take( row ) }, { kind : 'secondary', id : PREFIX+ 'take-'+ row.n, className : 'nino-admin-btn--small' } );

		one.setAttribute( 'aria-label', label );
		one.dataset.poolTake = '';
		one.dataset.poolBlock = row.blockId;

		return one;
	};

	const duplicateButton = function( row, icon ) {

		const label = word( 'pool/duplicate/of', row.name );
		const press = function() { duplicate( row ) };
		const one = icon === true ? Nino.adminUi.iconButton( 'repeat', label, press, { small : true, id : PREFIX+ 'duplicate-'+ row.n } ) : Nino.adminUi.button( word('pool/duplicate'), press, { kind : 'secondary', id : PREFIX+ 'duplicate-'+ row.n, className : 'nino-admin-btn--small' } );

		if( icon !== true )
			one.setAttribute( 'aria-label', label );

		return one;
	};

	// Only a block of the own pool is deleted: the button is not there for any other, and the server checks it too
	const removable = function( row ) {
		return row.kind === 'pool' && row.own === true;
	};

	const removeButton = function( row, icon ) {

		const label = word( 'pool/remove/of', row.name );
		const press = function() { remove( row ) };
		const one = icon === true ? Nino.adminUi.iconButton( 'trash-2', label, press, { small : true, id : PREFIX+ 'remove-'+ row.n } ) : Nino.adminUi.button( word('pool/remove'), press, { kind : 'danger', id : PREFIX+ 'remove-'+ row.n, className : 'nino-admin-btn--small' } );

		if( icon !== true )
			one.setAttribute( 'aria-label', label );

		return one;
	};

	// The line under a name: the source and the key - the same key may be in several sources
	const aboutOf = function( row ) {
		return word( 'pool/about', row.sourceName, row.key );
	};

	/**
	 *	One tile of the directory: the picture, and the bar with the name of the form, the source and the key and the buttons. Of the shape 3 the bar is under the picture, of the shape 4 over it
	 *
	 *	@param		{Object}		row
	 *	@param		{Element}		item					The li the directory gave
	 *	@param		{string}		shape
	 *
	 *	@return		{void}
	 */
	const tileOf = function( row, item, shape ) {

		const over = shape === '4';
		const picture = el( 'div', 'nino-admin-tiles-picture theme-lab-pool-picture' );
		const bar = el( 'div', 'theme-lab-pool-bar' );
		const text = el( 'span', 'theme-lab-pool-text' );
		const title = el( 'strong', 'theme-lab-pool-title', row.title );

		item.classList.add( 'theme-lab-pool-tile', over === true ? 'theme-lab-pool-tile--over' : 'theme-lab-pool-tile--under' );
		item.dataset.poolRow = row.id;
		title.title = row.title;
		text.appendChild( title );

		const about = el( 'span', 'theme-lab-pool-about', aboutOf( row ) );

		about.title = aboutOf( row );
		text.appendChild( about );
		bar.appendChild( text );

		if( row.kind === 'pool' )
			bar.appendChild( el( 'span', 'nino-admin-badge theme-lab-pool-badge', row.own === true ? word('pool/own') : word('pool/delivered') ) );

		const buttons = el( 'span', 'theme-lab-pool-buttons' );

		if( takeable( row ) === true )
			buttons.appendChild( takeButton( row ) );
		else {
			noteIn( picture, stateOf( row ) );
			item.classList.add('theme-lab-pool-tile--off');
		}

		// The server reads the block and refuses what it cannot read, so that every tile has it, the one that shows no picture too
		buttons.appendChild( duplicateButton( row, true ) );

		if( removable( row ) === true )
			buttons.appendChild( removeButton( row, true ) );

		if( buttons.firstChild !== null )
			bar.appendChild( buttons );

		if( over === true )
			picture.appendChild( bar );

		item.appendChild( picture );

		if( over === false )
			item.appendChild( bar );

		watch( picture, row );
	};

	// --- the table --------------------------------------------------------------------------------------------------

	const nameCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-block-name' );

		cell.appendChild( el( 'strong', 'theme-lab-block-title', value ) );
		cell.appendChild( el( 'code', 'theme-lab-block-key', row.key ) );

		if( stateOf( row ) !== '' )
			cell.appendChild( el( 'span', 'theme-lab-block-state', stateOf( row ) ) );

		return cell;
	};

	const sourceCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-pool-source' );

		cell.appendChild( el( 'span', 'theme-lab-pool-source-name', value ) );

		if( row.kind === 'pool' )
			cell.appendChild( el( 'span', 'nino-admin-badge theme-lab-pool-badge', row.own === true ? word('pool/own') : word('pool/delivered') ) );

		return cell;
	};

	const actionsOf = function( row ) {

		const buttons = takeable( row ) === true ? [ takeButton( row ), duplicateButton( row, false ) ] : [ duplicateButton( row, false ) ];

		if( removable( row ) === true )
			buttons.push( removeButton( row, false ) );

		return buttons;
	};

	// --- the view ---------------------------------------------------------------------------------------------------

	// The rows of the shape that is drawn: a tile for each form, or a row for each block in the table
	const current = function() {
		return P.view === 'table' ? P.blocks : P.cards;
	};

	const inChoice = function( row, value ) {
		return value === '' || ( value === THEMES ? row.kind !== 'pool' : row.sourceId === value );
	};

	// The rows of the source that is chosen
	const inSource = function() {
		return current().filter( function( row ) { return inChoice( row, P.source ) } );
	};

	// The categories of the rows of the source with how many each has: the ones of the lab first, in its order, then what else is there
	const categoryOptions = function() {

		const rows = inSource();
		const known = Array.isArray( P.lab.data.blockMeta?.categories ) === true ? P.lab.data.blockMeta.categories : [];
		const counts = {};

		rows.forEach( function( row ) { counts[row.category] = ( counts[row.category] ?? 0 ) + 1 } );

		const keys = known.filter( function( key ) { return counts[key] !== undefined } ).concat( Object.keys( counts ).filter( function( key ) { return known.indexOf( key ) === -1 } ).sort() );

		return [ { value : '', label : word( 'pool/category/all', rows.length ) } ].concat( keys.map( function( key ) { return { value : key, label : word( 'pool/category/choice', categoryText( key ), counts[key] ) } } ) );
	};

	const sourceOptions = function() {

		const sources = P.data.sources;
		const pool = sources.filter( function( one ) { return one.kind === 'pool' } );
		const themes = sources.filter( function( one ) { return one.kind !== 'pool' } );
		const rows = current();
		const choice = function( one ) { return { value : one.kind+ '|'+ one.key, label : word( 'pool/source/choice', one.name !== '' ? one.name : one.key, rows.filter( function( row ) { return row.sourceId === one.kind+ '|'+ one.key } ).length ) } };

		// All sources, the pool, the themes together, and each theme by its name
		return [ { value : '', label : word( 'pool/source/all', rows.length ) } ].concat( pool.map( choice ), themes.length > 0 ? [ { value : THEMES, label : word( 'pool/source/themes', rows.filter( function( row ) { return row.kind !== 'pool' } ).length ) } ] : [], themes.map( choice ) );
	};

	// What the lists say that the rows do not: a source that could not be read, and the blocks of a source that are not listed
	const notesOf = function() {

		const notes = el( 'div', 'theme-lab-pool-notes' );

		// The pool has no block: where it is, and what makes one
		if( P.blocks.length > 0 && P.data.sources.some( function( one ) { return one.kind === 'pool' && one.count === 0 } ) === true && ( P.source === '' || P.source === 'pool|pool' ) )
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

	const stop = function() {

		if( P.look !== null ) {
			P.look.disconnect();
			P.look = null;
		}

		P.boxes = [];

		if( P.table !== null && typeof P.table.destroy === 'function' )
			P.table.destroy();

		P.table = null;
	};

	const draw = function() {

		if( P.mount === null )
			return;

		const bar = scroller();
		const top = bar === null ? 0 : bar.scrollTop;

		stop();
		P.body.innerHTML = '';

		if( P.failed !== '' ) {

			const box = el( 'div', 'theme-lab-pool-failed' );

			box.appendChild( Nino.adminUi.notice( P.failed, { kind : 'error' } ) );
			box.appendChild( Nino.adminUi.button( word('pool/retry'), function() { load() }, { kind : 'secondary', id : PREFIX+ 'retry' } ) );
			P.body.appendChild( box );
			return;
		}

		if( P.data === null ) {
			P.body.appendChild( Nino.adminUi.emptyState( word('pool/loading') ) );
			return;
		}

		// The tiles that are near the edge of the window are asked for: the window is what scrolls, so that it is the root of the observer
		P.look = typeof wn.IntersectionObserver === 'function' ? new wn.IntersectionObserver( function( seen ) {

			seen.forEach( function( one ) {

				if( one.isIntersecting === true && P.mount !== null ) {
					P.look.unobserve( one.target );
					ask( one.target, one.target.poolRow, seen.length );
				}
			} );
		}, { root : bar, rootMargin : '120px' } ) : null;

		P.body.appendChild( notesOf() );

		const mount = el( 'div', 'theme-lab-pool-table' );
		const categories = categoryOptions();

		// A category the source has none of is not kept: the choice goes back to all
		if( categories.some( function( one ) { return one.value === ( P.held.category ?? '' ) } ) === false )
			P.held = Object.assign( {}, P.held, { category : '' } );

		P.held = Object.assign( {}, P.held, { filters : Object.assign( {}, P.held.filters ?? {}, { [PREFIX+ 'source'] : P.source } ) } );
		P.body.appendChild( mount );

		P.table = Nino.adminUi.directory( {
			mount		: mount,
			rows		: current(),
			rowKey	: 'id',
			columns	: [
				{ key : 'name', label : word('blocks/col/name'), primary : true, render : nameCell },
				{ key : 'sourceName', label : word('pool/col/source'), render : sourceCell },
				{ key : 'categoryText', label : word('blocks/col/kind') },
				{ key : 'formsText', label : word('pool/col/forms'), sortable : false },
			],
			labels	: { search : word('pool/search'), empty : word( P.source === 'pool|pool' || current().length === 0 ? 'pool/empty' : 'pool/none' ), noMatch : word('pool/nomatch') },
			category	: {
				id			: PREFIX+ 'category',
				label		: word('pool/category'),
				value		: P.held.category ?? '',
				options	: categories,
				match		: function( row, value ) { return value === '' || row.category === value },
			},
			filters	: [ {
				id			: PREFIX+ 'source',
				label		: word('pool/source'),
				value		: P.source,
				options	: sourceOptions(),
				match		: function( row, value ) { return inChoice( row, value ) },
			} ],
			searchText	: function( row ) { return row.searchText },
			actions			: actionsOf,
			actionsInline	: 1,
			views				: {
				id		: 'theme-lab-pool',
				list	: VIEWS.map( function( one ) { return { key : one.key, icon : one.icon, label : word( 'pool/view/'+ one.key ) } } ),
				value	: P.view,
				label	: word('pool/view'),
				tile	: tileOf,
			},
			state				: P.held,
			onState			: function( state ) {

				const before = P.source;
				const view = typeof state.view === 'string' && VIEWS.some( function( one ) { return one.key === state.view } ) === true ? state.view : P.view;
				const flipped = ( view === 'table' ) !== ( P.view === 'table' );

				P.held = state;
				P.source = state.filters?.[PREFIX+ 'source'] ?? '';
				P.view = view;

				// The counts of the categories are those of the source, and the rows of the table are the blocks where the tiles are the forms: the directory is drawn anew, with the control the hand used in focus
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

		// The block that was duplicated: its own button is in the list that is drawn, the new block is a row of its own with the same button
		if( P.focus === '' && P.focusRow !== '' ) {

			const found = current().find( function( row ) { return row.id === P.focusRow } );

			if( found !== undefined )
				P.focus = PREFIX+ 'duplicate-'+ found.n;

			P.focusRow = '';
		}

		if( P.focus !== '' ) {
			dc.getElementById( P.focus )?.focus();
			P.focus = '';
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

		P.lab.call( 'pool-list', {}, function( status, response ) {

			P.wait = false;

			if( status !== 200 || response === null || typeof response !== 'object' || Array.isArray( response.sources ) === false || Array.isArray( response.blocks ) === false ) {
				P.failed = Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/pool' );
				draw();
				return;
			}

			const rows = rowsOf( response );

			P.data = response;
			P.cards = rows.cards;
			P.blocks = rows.blocks;
			P.at = Date.now();
			P.marks = {};

			// A source that is not there any more is not the choice any more
			if( P.source !== '' && P.source !== THEMES && response.sources.some( function( one ) { return one.kind+ '|'+ one.key === P.source } ) === false )
				P.source = '';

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
		P.dialog = null;
		P.pressed = '';
		P.entry = false;
	};

	/**
	 *	The window is opened over the lab: the tiles of every source, in a dialog that fills the screen. The list is read where there is none or it is old. Closing it - the button, Escape, the step back of
	 *	the browser or another area - reads the lab anew where something was imported, which is what `done( imported )` is for
	 *
	 *	@param		{Element|Function}	opener		What gets the focus back: the button that opened it
	 *	@param		{Function}			done			done( imported ) once the window is closed
	 *
	 *	@return		{void}
	 */
	const open = function( opener, done ) {

		if( P.lab === null || P.dialog !== null )
			return;

		P.done = typeof done === 'function' ? done : null;
		P.imported = {};
		P.touched = false;
		P.stamp = '';
		P.entry = true;
		P.mount = el( 'div', 'theme-lab-pool-area' );
		P.line = el( 'div', 'theme-lab-pool-line' );
		P.line.hidden = true;
		P.body = el( 'div', 'theme-lab-pool-body' );
		P.mount.appendChild( P.line );
		P.mount.appendChild( P.body );

		// What was read long ago is read anew, and the window says that it is loading until it is
		if( P.data !== null && Date.now() - P.at > FRESH )
			P.data = null;

		const shown = Nino.adminUi.choiceDialog( {
			title		: word('pool/title'),
			message	: word('pool/title'),
			content	: P.mount,
			size		: 'full',
			className	: 'theme-lab-pool-lightbox',
			opener	: opener,
			escape	: 'close',
			refuseWithoutDialog	: true,
			choices	: [
				{ value : 'download', label : word('pool/download'), kind : 'secondary' },
				{ value : 'close', label : Nino.content.getText('/_admin/common/label/close'), kind : 'primary' },
			],
			// The file is asked about in a dialog on the window, which stays
			guard		: function( value ) {

				if( value !== 'download' )
					return true;

				downloadDialog();

				return false;
			},
			onOpen	: function( handle ) {

				P.dialog = handle;

				if( P.data === null )
					load();
				else
					draw();
			},
			onChoose	: function() {},
			onClose	: function() {

				const finish = P.done;
				const imported = P.touched;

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

	// The step back of the browser is an address that is not the lab's Blocks: the window is closed with it
	wn.addEventListener( 'hashchange', close );

	Object.assign( panel(), { pool : { state : P, attach : attach, open : open, close : close, hide : close, load : load, take : take, copy : copy, stale : stale } } );

} )(window,document);

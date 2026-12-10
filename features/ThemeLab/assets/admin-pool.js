/**
 *	Nino features
 *	Theme lab / Pool		The view Block pool of the area Blocks of the panel "Theme lab" (see admin-blocks.js, which has the tabs and the address #theme-lab/blocks/@pool): the blocks of every source there is
 *											to take from - the pool of the project (the blocks the project has of its own and the ones the feature delivers) and each theme - as live tiles, and the way to take one into the
 *											working theme with a click.
 *
 *											One request (theme-lab/pool-list) reads every source; it is made when the view is shown first and once more when what it read is older than half a minute. The directory
 *											(Nino.adminUi.directory with views) has two shapes of tiles - three to a row with a bar under the picture, four to a row with the bar over it - and the table; over them stand the categories
 *											with how many blocks each has in the source that is chosen, the search, the choice of the source and the choice of the shape. A block is a row of its source and its key: the same key
 *											in the pool and in two themes are three rows, and each says its source and its key.
 *
 *											The picture of a tile is a page of the website with the block alone on it, in the stylesheet of the working theme (theme-lab/pool-tile, a frame the browser draws as a picture): it is asked
 *											for when the tile is on screen and not before, once for as long as the draft the server keeps for it holds, and the server keeps the newest 48. A block the kernel does not read says why in its
 *											picture, a block that needs a feature that is off says so, and neither has a button. The button takes the block into the working theme (theme-lab/pool-take, soft, on the stamp); of a theme
 *											the looks the block names that the working theme has not are offered (admin-take.js), of the pool the looks the block brings (parts/) are offered the same way, the ones its templates use ticked. The lab is read anew when it is done.
 *
 *											The own pool (private/data/theme-lab/pool/) is written from here: a block of the working theme is copied into it (copy(), called from the Blocks table and the view of a block), any tile is duplicated
 *											into it, a block of it is deleted, and above the view the whole pool is downloaded as one file (a post into a hidden frame, as the lab's file is).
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
	// How many drafts of tiles the server keeps, and how long before they end the picture is asked for anew
	const TILES = 48;
	const GRACE = 30000;
	// How long what the list read is trusted
	const FRESH = 30000;
	const PREFIX = 'theme-lab-pool-';

	// What the view holds: the lab, the element it is drawn into, what the list read (the answer, its rows and when), what the hand chose that outlives every drawing (the state of the directory, the source),
	// the pictures that were asked for (the newest 48 by the block and its source), what a tile said of its block (off, refused), the directory that is drawn, the observer of the tiles, and the id of the
	// button that has the focus once the view is drawn
	const P = { lab : null, host : null, mount : null, data : null, rows : [], at : 0, wait : false, failed : '', held : {}, source : '', tiles : {}, marks : {}, table : null, look : null, boxes : [], focus : '', focusRow : '', taking : false, copying : false, shown : false, pending : 0, out : {} };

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

	// The rows the answer makes: a row is a block of one source - the same key of two sources are two rows
	const rowsOf = function( data ) {

		const sources = {};

		data.sources.forEach( function( one ) { sources[one.kind+ '|'+ one.key] = one } );

		return data.blocks.map( function( block, n ) {

			const source = sources[block.source.kind+ '|'+ block.source.key] ?? { kind : block.source.kind, key : block.source.key, name : '' };
			const name = named( block.names, block.key );

			return {
				n						: n,
				id					: source.kind+ '|'+ source.key+ '|'+ block.key,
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
				variants		: block.variants,
				variantsText	: block.variants === 0 ? word('blocks/col/variants/none') : ( block.variants === 1 ? word('pool/variants/one') : word( 'pool/variants', block.variants ) ),
				reason			: block.reason,
			};
		} );
	};

	// What stands of a block that has no picture: the kernel does not read it, or a feature it needs is off. A block that is none of both has no word here
	const stateOf = function( row ) {

		if( row.reason !== '' )
			return word( 'blocks/state/refused', row.reason );

		const mark = P.marks[row.id];

		if( mark === undefined )
			return '';

		if( mark.state === 'off' )
			return word('pool/tile/off');

		return mark.reason !== '' ? word( 'blocks/state/refused', mark.reason ) : word('pool/tile/refused');
	};

	// A block that can be taken: the kernel reads it and no feature it needs is off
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

	// The tile of a block that has no picture to take: its button is gone and its picture says why
	const settle = function( row ) {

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
 *	the client does not know of and its order of the drafts would be ahead of the client's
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
		P.lab.call( 'pool-tile', { kind : row.kind, key : row.sourceKey, block : row.key, locale : Nino.admin.workLocale.current, token : held === undefined ? '' : held.token }, function( status, response ) {

			const told = response !== null && typeof response === 'object';
			const boxes = waiting.filter( function( one ) { return one.isConnected !== false && one.querySelector('iframe') === null } );

			P.pending--;

			if( P.out[key] === waiting )
				delete P.out[key];

			if( status !== 200 || told === false ) {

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

	// --- taking -----------------------------------------------------------------------------------------------------

	const buttonsOf = function() {
		return Array.from( P.mount.querySelectorAll('[data-pool-take]') );
	};

	/**
	 *	The block is taken into the working theme, on the stamp the screen read. A draft that stands makes it wait: a block is taken into the saved theme. The answer says the key the copy has and
	 *	what it leaves to do: of a theme the looks it names that the working theme has not are offered, of the pool it is said that it draws the default look there
	 *
	 *	@param		{Object}		row
	 *
	 *	@return		{void}
	 */
	const take = function( row ) {

		if( P.taking === true )
			return;

		if( P.lab.isDirty() === true ) {
			say( word('pool/wait') );
			return;
		}

		P.taking = true;
		buttonsOf().forEach( function( one ) { one.disabled = true } );

		P.lab.call( 'pool-take', { stamp : P.lab.stamp(), kind : row.kind, key : row.sourceKey, block : row.key }, function( status, response ) {

			const told = response !== null && typeof response === 'object';

			P.taking = false;
			buttonsOf().forEach( function( one ) { one.disabled = false } );

			if( status !== 200 || told === false || typeof response.as !== 'string' ) {

				if( told === true && response.code === 'theme-lab_changed' ) {
					P.lab.moved();
					return;
				}

				say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/pool/take' ), 'error' );
				return;
			}

			const from = response.taken.source.name !== '' ? response.taken.source.name : row.sourceName;

			say( ( response.as === response.taken.block ? word( 'take/block/taken', response.as, from ) : word( 'take/block/taken/as', response.taken.block, from, response.as ) )+ ( typeof response.named === 'string' && response.named !== '' ? ' '+ word( 'take/block/named', response.named ) : '' ) );

			// The pictures are drawn in the stylesheet of the working theme, which the copy may have given a look: they are asked for anew, under the tokens they have
			Object.keys( P.tiles ).forEach( function( key ) { P.tiles[key].until = 0 } );
			P.focus = PREFIX+ 'take-'+ row.n;

			if( response.looks.length === 0 ) {
				panel().reload();
				return;
			}

			// Of a block of the pool the offer needs the key it has there: its looks are looked for in that block
			panel().take.offer( P.lab, Object.assign( { kind : row.kind, key : row.sourceKey, name : from }, row.kind === 'pool' ? { block : row.key } : {} ), response.as, response.looks, response.stamp );
		} );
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

	// What the list read is old: it is read anew where the view is shown, or when it is next shown
	const stale = function() {

		P.at = 0;

		if( P.shown === true && P.mount !== null )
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

	// Any block of the tiles is duplicated into the own pool: the name is asked for in each language the block has a name in
	const duplicate = function( row ) {

		const locales = Object.keys( row.nameMap ).length > 0 ? Object.keys( row.nameMap ) : ( Array.isArray( P.lab.data.locales ) === true && P.lab.data.locales.length > 0 ? P.lab.data.locales : [ Nino.admin.workLocale.current ] );
		const limit = P.lab.data.blockMeta?.limits?.name;

		Nino.adminUi.formDialog( {
			title		: word('pool/duplicate/title'),
			message	: word( 'pool/duplicate/message', row.name ),
			submit	: word('pool/duplicate/submit'),
			cancel	: cancelText(),
			opener	: dc.getElementById( PREFIX+ 'duplicate-'+ row.n ) ?? undefined,
			fields	: [ { key : 'names', type : 'locales', label : word('blocks/make/name'), locales : locales, work : Nino.admin.workLocale.current, values : row.nameMap, required : true, maxLength : typeof limit === 'number' ? limit : 60 } ],
			onSubmit	: function( values, ctl ) {

				P.lab.call( 'pool-duplicate', { kind : row.kind, key : row.sourceKey, block : row.key, names : values.names }, function( status, response ) {

					if( status === 200 && response !== null && typeof response === 'object' && typeof response.key === 'string' ) {

						ctl.close();
						say( word( 'pool/duplicated', row.key, response.key ) );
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

		Nino.adminUi.confirm( 'destructive', {
			title		: word('pool/remove/title'),
			message	: word( 'pool/remove/message', row.key )+ ( row.covers === true ? ' '+ word('pool/remove/covers') : '' ),
			yes			: word('pool/remove/yes'),
			no			: cancelText(),
			onChoose	: function( yes ) {

				if( yes !== true )
					return;

				P.lab.call( 'pool-remove', { block : row.key }, function( status, response ) {

					if( status === 200 && response !== null && typeof response === 'object' && response.key === row.key ) {

						say( word( response.shown === true ? 'pool/removed/shown' : 'pool/removed', row.key ) );
						renew( row.key );
						stale();
						return;
					}

					say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/pool/remove' ), 'error' );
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
			say( Nino.adminUi.api.errorText( 409, { code : body.code, params : body.params }, '/_admin/theme-lab/error/pool/download' ), 'error' );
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

	// The dialog says what the file is: the entire pool, and what it replaces
	const downloadDialog = function() {

		Nino.adminUi.choiceDialog( {
			title			: word('pool/download/title'),
			message		: word('pool/download/message'),
			opener		: dc.getElementById( PREFIX+ 'download' ) ?? undefined,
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

	const takeButton = function( row, icon ) {

		const label = word( 'pool/take/of', row.name, row.sourceName );
		const press = function() { take( row ) };
		const one = icon === true ? Nino.adminUi.iconButton( 'copy', label, press, { small : true, id : PREFIX+ 'take-'+ row.n } ) : Nino.adminUi.button( word('pool/take'), press, { kind : 'secondary', id : PREFIX+ 'take-'+ row.n, className : 'nino-admin-btn--small' } );

		if( icon !== true )
			one.setAttribute( 'aria-label', label );

		one.dataset.poolTake = '';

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
	 *	One tile of the directory: the picture, and the bar with the name, the source and the key and the button. Of the shape 3 the bar is under the picture, of the shape 4 over it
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
		const title = el( 'strong', 'theme-lab-pool-title', row.name );

		item.classList.add( 'theme-lab-pool-tile', over === true ? 'theme-lab-pool-tile--over' : 'theme-lab-pool-tile--under' );
		item.dataset.poolRow = row.id;
		title.title = row.name;
		text.appendChild( title );

		const about = el( 'span', 'theme-lab-pool-about', aboutOf( row ) );

		about.title = aboutOf( row );
		text.appendChild( about );
		bar.appendChild( text );

		if( row.variants > 0 )
			bar.appendChild( el( 'span', 'theme-lab-pool-forms', row.variantsText ) );

		if( row.kind === 'pool' )
			bar.appendChild( el( 'span', 'nino-admin-badge theme-lab-pool-badge', row.own === true ? word('pool/own') : word('pool/delivered') ) );

		const buttons = el( 'span', 'theme-lab-pool-buttons' );

		if( takeable( row ) === true )
			buttons.appendChild( takeButton( row, true ) );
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

		const buttons = takeable( row ) === true ? [ takeButton( row, false ), duplicateButton( row, false ) ] : [ duplicateButton( row, false ) ];

		if( removable( row ) === true )
			buttons.push( removeButton( row, false ) );

		return buttons;
	};

	// --- the view ---------------------------------------------------------------------------------------------------

	// Whether a row is of the source that is chosen: '' is every source, THEMES the themes - every source but the pool - and any other value one source by its kind and key
	const THEMES = '@themes';

	const inChoice = function( row, value ) {
		return value === '' || ( value === THEMES ? row.kind !== 'pool' : row.sourceId === value );
	};

	// The rows of the source that is chosen
	const inSource = function() {
		return P.rows.filter( function( row ) { return inChoice( row, P.source ) } );
	};

	// The categories of the rows of the source with how many blocks each has: the ones of the lab first, in its order, then what else is there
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
		const choice = function( one ) { return { value : one.kind+ '|'+ one.key, label : word( 'pool/source/choice', one.name !== '' ? one.name : one.key, one.count ) } };

		// All sources, the pool, the themes together, and each theme by its name
		return [ { value : '', label : word( 'pool/source/all', P.rows.length ) } ].concat( pool.map( choice ), themes.length > 0 ? [ { value : THEMES, label : word( 'pool/source/themes', P.rows.filter( function( row ) { return row.kind !== 'pool' } ).length ) } ] : [], themes.map( choice ) );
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

		stop();
		P.mount.innerHTML = '';

		if( P.failed !== '' ) {

			const box = el( 'div', 'theme-lab-pool-failed' );

			box.appendChild( Nino.adminUi.notice( P.failed, { kind : 'error' } ) );
			box.appendChild( Nino.adminUi.button( word('pool/retry'), function() { load() }, { kind : 'secondary', id : PREFIX+ 'retry' } ) );
			P.mount.appendChild( box );
			return;
		}

		if( P.data === null ) {
			P.mount.appendChild( Nino.adminUi.emptyState( word('pool/loading') ) );
			return;
		}

		P.look = typeof wn.IntersectionObserver === 'function' ? new wn.IntersectionObserver( function( seen ) {

			seen.forEach( function( one ) {

				// A tile that is reported seen while the pool is out of sight stays observed: it asks once the pool is shown
				if( one.isIntersecting === true && P.shown === true ) {
					P.look.unobserve( one.target );
					ask( one.target, one.target.poolRow, seen.length );
				}
			} );
		}, { rootMargin : '120px' } ) : null;

		const top = el( 'div', 'theme-lab-pool-top' );

		top.appendChild( Nino.adminUi.button( word('pool/download'), downloadDialog, { kind : 'secondary', id : PREFIX+ 'download' } ) );
		P.mount.appendChild( top );
		P.mount.appendChild( notesOf() );

		const body = el( 'div', 'theme-lab-pool-table' );
		const categories = categoryOptions();

		// A category the source has none of is not kept: the choice goes back to all
		if( categories.some( function( one ) { return one.value === ( P.held.category ?? '' ) } ) === false )
			P.held = Object.assign( {}, P.held, { category : '' } );

		P.held = Object.assign( {}, P.held, { filters : Object.assign( {}, P.held.filters ?? {}, { [PREFIX+ 'source'] : P.source } ) } );
		P.mount.appendChild( body );

		P.table = Nino.adminUi.directory( {
			mount		: body,
			rows		: P.rows,
			rowKey	: 'id',
			columns	: [
				{ key : 'name', label : word('blocks/col/name'), primary : true, render : nameCell },
				{ key : 'sourceName', label : word('pool/col/source'), render : sourceCell },
				{ key : 'categoryText', label : word('blocks/col/kind') },
				{ key : 'variantsText', label : word('blocks/col/variants'), sortable : false },
			],
			labels	: { search : word('pool/search'), empty : word( P.source === 'pool|pool' || P.rows.length === 0 ? 'pool/empty' : 'pool/none' ), noMatch : word('pool/nomatch') },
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
			searchText	: function( row ) { return row.key+ ' '+ row.names+ ' '+ row.sourceName },
			actions			: actionsOf,
			actionsInline	: 1,
			views				: {
				id		: 'theme-lab-pool',
				list	: VIEWS.map( function( one ) { return { key : one.key, icon : one.icon, label : word( 'pool/view/'+ one.key ) } } ),
				value	: '3',
				label	: word('pool/view'),
				tile	: tileOf,
			},
			state				: P.held,
			onState			: function( state ) {

				const before = P.source;

				P.held = state;
				P.source = state.filters?.[PREFIX+ 'source'] ?? '';

				// The counts of the categories are those of the source: the directory is drawn anew, with the select the hand used in focus
				if( P.source !== before )
					wn.setTimeout( function() { draw(); dc.getElementById( PREFIX+ 'source' )?.focus() }, 0 );
			},
		} );

		// The block that was duplicated: its own button is in the list that is drawn, the new block is a row of its own with the same button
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

			P.data = response;
			P.rows = rowsOf( response );
			P.at = Date.now();
			P.marks = {};

			// A source that is not there any more is not the choice any more
			if( P.source !== '' && response.sources.some( function( one ) { return one.kind+ '|'+ one.key === P.source } ) === false )
				P.source = '';

			draw();
		} );
	};

	// --- the area ---------------------------------------------------------------------------------------------------

	/**
	 *	The view is given its place: nothing is read and nothing is drawn until it is shown
	 *
	 *	@param		{Element}		host
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const render = function( host, lab ) {

		stop();
		P.lab = lab;
		P.host = host;
		P.mount = el( 'div', 'theme-lab-pool-area' );
		P.shown = false;
		host.appendChild( P.mount );
	};

	// The view is the one that is shown: the list is read where there is none or it is old, and what was read is drawn where this drawing of the lab has not
	const show = function() {

		if( P.mount === null )
			return;

		P.shown = true;

		if( P.data === null || Date.now() - P.at > FRESH ) {
			load();
			return;
		}

		if( P.mount.firstChild === null )
			draw();
	};

	// Another view or area is the one that is shown: no picture is asked for while the tiles are out of sight
	const hide = function() {
		P.shown = false;
	};

	Object.assign( panel(), { pool : { state : P, render : render, show : show, hide : hide, load : load, take : take, copy : copy, stale : stale } } );

} )(window,document);

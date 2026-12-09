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
 *											the looks the block names that the working theme has not are offered (admin-take.js), of the pool the block says that it draws the default look there. The lab is read anew when it is done.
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
	const P = { lab : null, host : null, mount : null, data : null, rows : [], at : 0, wait : false, failed : '', held : {}, source : '', tiles : {}, marks : {}, table : null, look : null, boxes : [], focus : '', taking : false, shown : false, pending : 0, out : {} };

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
				own					: block.own === true,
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

			boxes.forEach( function( one ) { frameOf( one, P.tiles[key] ) } );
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

			if( row.kind === 'pool' ) {

				if( response.looks.length > 0 )
					say( word('pool/looks') );

				panel().reload();
				return;
			}

			if( response.looks.length === 0 ) {
				panel().reload();
				return;
			}

			panel().take.offer( P.lab, { kind : row.kind, key : row.sourceKey, name : from }, response.as, response.looks, response.stamp );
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

		if( takeable( row ) === true )
			bar.appendChild( takeButton( row, true ) );
		else {
			noteIn( picture, stateOf( row ) );
			item.classList.add('theme-lab-pool-tile--off');
		}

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

		if( takeable( row ) === false )
			return [];

		return [ takeButton( row, false ) ];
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

	Object.assign( panel(), { pool : { state : P, render : render, show : show, hide : hide, load : load, take : take } } );

} )(window,document);

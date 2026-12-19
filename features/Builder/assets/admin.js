/**
 *	Nino features
 *	Builder						The panel of the workbench for the pages: the list of them, and for a page the page itself - drawn by the website as a draft, in
 *										a frame - with a bar on each block that moves, copies or removes it, and the texts of the page written where they stand. Everything
 *										it shows is the answer of the API (see Modules\Builder\Admin): the page as it is saved from open, the draft from preview. A change
 *										is a change of the working state - the tree of the template and the words of its namespace - and nothing is written before Save.
 *
 *										The address is #builder (the list), #builder/builder/<page> (a page: its template without page-), #builder/builder/@new (the view that makes one; with a page behind it,
 *										#builder/builder/@new/<page>, the view that makes a copy of that page). The header and the footer of the site are the tab #builder/frames. The extended view of a
 *										block is #builder/builder/<page>/<block> - the tree of its components - and the frames of a page are the same views at #builder/builder/<page>/@header and
 *										#builder/builder/<page>/@footer: the words for the call of the head and of the foot, which every page has; a block is a key. They are for the account that may design. The properties of a component have no address
 *										of their own: they are the lightbox that the pencil at the component, the row of the tree and the row of the outline open.
 *
 *										A block is put in with "Insert block": between the blocks of the page, at its end and in the outline. The dialog lists what the
 *										server offers, by category, each with a small picture drawn by the website in the active theme; the block that is chosen is asked
 *										for as a tree with its texts in every language, its ids are made free by the rule (hero, hero-2 - what is inside begins with the
 *										new id of the root), and it stands in the working state like any other change until Save.
 *
 *										The tree is the one \Nino\Markup reads, kept canonical (a text that follows a text is one node), so that the position of a node
 *										in it is the position the trace of the drawing names. A block is a node on the top level that the register has; free markup and a
 *										call that has no schema are locked and stay where they are. Moving a block swaps it with the next block - never past a locked
 *										piece. The extended view works on the same tree: a component is put in where the register says it may stand, moved among its
 *										neighbours, taken out - the undo brings it back - and has its properties, by the schema of its component, in the lightbox.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// How many steps the undo goes back, the widths of the preview and the width the page is laid out at for each: in the page the desktop is as wide as the pane,
	// beside the tree of the extended view the pane is narrow and the desktop is laid out at DESKTOP and scaled into it
	const MAX_STEPS	= 200;
	const LAYOUT		= { mobile : 390, tablet : 768, desktop : null };
	const DESKTOP		= 1280;

	// The step that builds - the blocks of a page and the pages -, and the step that designs - the components of a block or a page and their settings
	const BUILD			= 2;
	const DESIGN		= 3;

	// Below this width of the preview a person who has chosen no width is shown the page as a phone shows it
	const NARROW		= 520;

	// The words after an id that is a copy of another: hero-2, and the longest id there is
	const MAX_ID		= 64;

	// The rows of a section that have a button of their own in its bar
	const ROW_BUTTONS	= 6;

	// The longest word an address is made a name of a template of - what the server takes
	const MAX_SLUG	= 60;

	// How long a text typed in the page may be, in characters: the server keeps 20000 bytes of what a format makes of it
	const MAX_TEXT	= 5000;

	// How long the words in the name of a block are, in characters
	const NAMED			= 24;

	// How strong the other blocks are drawn where the setting fades them
	const FADE			= .8;

	// The blanks the server calls a gap
	const BLANKS		= /^[ \t\r\n]*$/;

	// The page a tile of the insert dialog is drawn at, in pixels, and how long before its time is out a draft is asked for again, in milliseconds
	const TILE			= { width : 960, height : 600 };
	const TILES			= 12;
	const GRACE			= 30000;

	/**
	 *	What the panel holds: the list, the page that is open with its tree and words as they are saved and as they are being worked on, the steps
	 *	of the undo and what the frame shows
	 */
	const S = {
		list			: null,
		relinked		: 0,
		sheet			: 'page',
		adapter		: null,
		ready			: false,
		saving		: false,
		dropped		: null,
		extra		: {},
		keep			: false,
		form			: false,
		template	: '',
		top				: [],
		texts			: {},
		saved			: '',
		stamp			: '',
		known			: {},
		slots			: [],
		sources		: [],
		hold			: null,
		ownUrls		: {},
		ownAsked	: {},
		pending		: null,
		address		: '/',
		dir				: '',
		locale		: '',
		locales		: [],
		undo			: [],
		redo			: [],
		last			: 0,
		unback		: '',
		origin		: null,
		originNext	: null,
		view			: null,
		width			: 'desktop',
		chosen		: false,
		editing		: null,
		stale			: false,
		force			: false,
		refocus		: null,
		imageBack	: '',
		keys			: false,
		place			: null,
		savedTexts	: {},
		copies			: {},
		inserted		: {},
		named				: {},
		fresh				: {},
		oldIds			: new Set(),
		native			: '',
		catalog			: null,
		tiles				: {},
		category		: '',
		looking			: null,
		level				: 1,
		page				: '',
		target			: null,
		at					: [],
		adv					: null,
		schemas			: {},
		findings		: {},
		variants		: [],
		variantBusy	: false,
		variantWant	: null,
		variantFocus	: false,
		pickers		: [],
		typeTitles	: {},
		pendingVariants	: [],
		links				: [],
		notation		: {},
		marked			: '',
		mark				: null,
		tree				: null,
		focusNext		: '',
		advFocus		: '',
		// The component that was copied, with what it reads: kept for the whole load of the page, so that it can be put into the sheet of another block. Not saved anywhere
		clip				: null,
		// What the server said of whether a kind may stand in a container, by place and name: kept until the tree changes
		fits				: {},
		// How many sheets of a block were opened: a file that was put aside is held to the sheet it was put aside in
		opened			: 0,
		strips			: {},
		built				: false,
		mode				: 'basic',
		focusFrom		: '',
		look				: null,
		pictures		: {},
		images			: {},
		staged			: [],
		types				: [],
		typesAsked	: false,
		dim					: 'frame',
		gl					: null,
		found				: null,
		host				: null,
		hot					: '',
		focus				: '',
		overBar			: '',
		selected		: '',
		paintBars		: null,
		scroll			: null,
		box					: null,
		penBack			: '',
		penFocus		: null,
		penHost			: null,
		tools				: null,
		fields			: {},
		fieldInfo		: {},
		uses			: {},
		shared			: {},
	};

	/**
	 *	What the view that makes a page holds: whether it is the one on the screen, the bar of its form and the button of the list that opened it
	 */
	const N = {
		open		: false,
		bar			: null,
		button	: null,
		taken		: '',
		choosing	: false,
		source	: '',
	};

	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/builder/'+ key ), ...params );
	};

	// The word of a source that is the page's - or the block's, on the sheet of a block
	const ownWord = function( page, block ) {
		return S.adapter.sources === 'block' ? block : page;
	};

	/**
	 *	The pictures of the knobs that are pictures: the devices of a width, the alignments, the direction. ONE place says which picture a value has - GLYPH_OF, by the name of the
	 *	attribute and the value, where a name or a value that is not in it is a word - and the workbench draws them: its set (Nino.adminUi.icon(), steps() with an icon) holds each of them
	 */
	// Which picture a value of an attribute has: the alignment of a text, of the columns and of the rows, the direction, hidden or shown
	const GLYPH_OF = {
		align		: { start : 'align-left', center : 'align-center', end : 'align-right' },
		valign	: { stretch : 'stretch-vertical', start : 'align-start-horizontal', center : 'align-center-horizontal', end : 'align-end-horizontal' },
		halign	: { start : 'align-start-vertical', center : 'align-center-vertical', end : 'align-end-vertical', between : 'align-horizontal-space-between' },
		reverse	: { off : 'arrow-right', on : 'arrow-left' },
		hide		: { off : 'eye', on : 'eye-off' },
	};

	// The device of each width, as a person says it: the phone, the tablet, the desktop - and the name of the part of a value that each stands for: below a tablet, from a tablet, from a desktop
	const DEVICES = [ { width : 'mobile', part : '', glyph : 'smartphone' }, { width : 'tablet', part : 'm', glyph : 'tablet' }, { width : 'desktop', part : 'l', glyph : 'monitor' } ];

	const glyph = function( name, size ) {
		return Nino.adminUi.icon( name, { size : size ?? 16 } );
	};

	// The picture of a value of an attribute, or null where there is none: the knob is then a word
	const glyphOf = function( name, value ) {
		return Object.hasOwn( GLYPH_OF, name ) === true && Object.hasOwn( GLYPH_OF[name], value ) === true ? GLYPH_OF[name][value] : null;
	};

	const localized = function( value ) {

		if( typeof value === 'string' )
			return value;

		if( value === null || typeof value !== 'object' )
			return '';

		const tag		= String( ( dc.documentElement && dc.documentElement.lang ) || '' ).replace( '-', '_' );
		const names	= Object.keys( value );
		const near	= names.find( function( name ) { return tag !== '' && name.slice( 0, 2 ) === tag.slice( 0, 2 ) } );

		return String( value[tag] ?? ( near !== undefined ? value[near] : undefined ) ?? value.en_US ?? value[names[0]] ?? '' );
	};

	const clone = function( value ) {
		return JSON.parse( JSON.stringify( value ) );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	const here = function() {
		return Nino.admin.router.current();
	};

	// --- the model: the tree, the blocks and the words ---------------------------------------------------------

	/**
	 *	The nodes of a level with the texts that follow a text made one, and the empty ones left out: the form the server reads back from what it writes
	 *
	 *
	 */
	const normalize = function( nodes ) {

		const out = [];

		nodes.forEach( function( node ) {

			if( Array.isArray( node.c ) === true )
				node.c = normalize( node.c );

			if( node.t !== undefined && node.n === undefined && node.f === undefined ) {

				if( node.t === '' )
					return;

				const last = out[out.length - 1];

				if( last !== undefined && last.t !== undefined && last.n === undefined && last.f === undefined ) {
					out[out.length - 1] = { t : last.t+ node.t };
					return;
				}
			}

			out.push( node );
		} );

		return out;
	};

	/**
	 *	What a node of the top level is: a gap, free markup, a call without a schema (the register tells which names it has), or a block
	 *
	 *
	 *	@return		{string}									'gap', 'free', 'call' or 'block'
	 */
	const kindOf = function( node ) {

		if( node.n !== undefined )
			return S.known[node.n] !== undefined ? 'block' : 'call';

		return node.t !== undefined && node.f === undefined && BLANKS.test( node.t ) === true ? 'gap' : 'free';
	};

	// Whether a block holds free markup or a call that has no schema: such a block stays where it is, as it is - it is locked like a piece of the top level
	const lockedInside = function( node ) {

		return ( node.c ?? [] ).some( function( inner ) {

			if( inner.f !== undefined || ( inner.t !== undefined && BLANKS.test( inner.t ) === false ) )
				return true;

			return inner.n !== undefined && ( S.known[inner.n] === undefined || lockedInside( inner ) === true );
		} );
	};

	// Whether a node of the top level is a block that a person may move, copy and take out
	const free = function( node ) {
		return node !== undefined && kindOf( node ) === 'block' && lockedInside( node ) === false;
	};

	// The id a block has - the attribute its component has for it - or ''
	const idOf = function( node ) {

		const name = S.known[node.n] !== undefined ? S.known[node.n].id : '';

		return name !== '' && node.a !== undefined && typeof node.a[name] === 'string' ? node.a[name] : '';
	};

	// Every id the tree names, in a set
	const idsOf = function( nodes, into ) {

		nodes.forEach( function( node ) {

			if( node.n === undefined )
				return;

			const id = idOf( node );

			if( id !== '' )
				into.add( id );

			if( Array.isArray( node.c ) === true )
				idsOf( node.c, into );
		} );

		return into;
	};

	/**
	 *	The index of the block a move goes to: the next block that way, with nothing but blanks between - a locked piece is no way past
	 *
	 *	@param		{number}		direction			-1 or 1
	 *
	 *	@return		{number}									-1 for none
	 */
	const neighbour = function( at, direction ) {

		for( let next = at + direction; next >= 0 && next < S.top.length; next += direction ) {

			const kind = kindOf( S.top[next] );

			if( kind === 'block' )
				return free( S.top[next] ) === true ? next : -1;

			if( kind !== 'gap' )
				return -1;
		}

		return -1;
	};

	// Whether an id is free: it is no id of the page - the one that is saved and the one that is worked on - and no key or slot of the page has it for a scope
	const isFree = function( candidate, taken ) {

		const prefix = '/template/'+ S.template+ '/'+ candidate+ '/';

		return candidate.length <= MAX_ID && taken.has( candidate ) === false && S.oldIds.has( candidate ) === false
			&& Object.keys( S.texts ).concat( S.slots, Object.keys( S.copies ) ).some( function( key ) { return key.indexOf( prefix ) === 0 } ) === false;
	};

	// The id of a copy: the id of its root with the number after it that is the first free one - a number is no part of the base, hero-2 is hero again. A block
	// that is put in has its own id first, where that is free
	const freeId = function( id, taken, own ) {

		const base = id.replace( /-\d+$/, '' );

		if( own === true && isFree( id, taken ) === true )
			return id;

		for( let count = 2; count < 10000; count++ ) {

			const candidate = base+ '-'+ count;

			if( isFree( candidate, taken ) === true )
				return candidate;
		}

		return '';
	};

	// The id a copy has for an id of the original (the rule: it begins with the id of the new root and a hyphen)
	const innerId = function( id, root, now ) {
		return id.indexOf( root+ '-' ) === 0 ? now+ id.slice( root.length ) : now+ '-'+ id;
	};

	/**
	 *	A copy of a block with its ids made new, and which id is which
	 *
	 *	@param		{string}		root					Its id
	 *	@param		{string}		now						The id of the copy
	 *	@param		{Object}		map						(filled) old id => new id
	 *
	 */
	const copied = function( block, root, now, map ) {

		const copy = clone( block );
		const walk = function( node ) {

			if( node.n === undefined )
				return;

			const name = S.known[node.n] !== undefined ? S.known[node.n].id : '';

			if( name !== '' && node.a !== undefined && typeof node.a[name] === 'string' && node.a[name] !== '' ) {
				const was = node.a[name];
				node.a[name] = was === root ? now : innerId( was, root, now );
				map[was] = node.a[name];
			}

			if( Array.isArray( node.c ) === true )
				node.c.forEach( walk );
		};

		walk( copy );

		return copy;
	};

	// The attributes of a node that has none come as an empty list from the server and are an empty map here, so that an attribute can be set on them
	const fixAttrs = function( nodes ) {

		nodes.forEach( function( node ) {

			if( node.n === undefined )
				return;

			if( Array.isArray( node.a ) === true || node.a === undefined || node.a === null )
				node.a = {};

			if( Array.isArray( node.c ) === true )
				fixAttrs( node.c );
		} );

		return nodes;
	};

	// What the screen knows of a component by name - its label, the attribute that is its id and what its source is - from the schemas the server sent
	const learn = function( schemas ) {

		Object.keys( schemas ).forEach( function( name ) {
			S.known[name] = { label : schemas[name].label, id : schemas[name].id, source : schemas[name].source };
		} );
	};

	const snap = function() {
		return { top : clone( S.top ), texts : clone( S.texts ), copies : clone( S.copies ), inserted : clone( S.inserted ), pictures : clone( S.pictures ), extra : clone( S.extra ?? {} ) };
	};

	// What the draft is for the question whether it was changed: a sheet that keeps more than the tree - the variants of a block, its details - says in its adapter which of it is
	// the draft and which is only how it is looked at
	const stateOf = function() {
		return JSON.stringify( typeof S.adapter.canon === 'function' ? [ S.adapter.canon( S.top, S.extra ), S.texts, S.pictures ] : [ S.top, S.texts, S.pictures ] );
	};

	const isDirty = function() {
		return S.ready === true && stateOf() !== S.saved;
	};

	/**
	 *	Make a change: the state before it is kept for the undo and what the frame shows is asked for again, unless the change is a text that is
	 *	typed in the frame, which stands there as it was typed
	 *
	 *	@param		{Function}	make					Changes S.top and S.texts
	 *	@param		{boolean}	[reload]				false for a typed text
	 */
	const change = function( make, reload ) {

		if( S.adapter.readOnly === true )
			return;

		const before = snap();

		make();
		S.top = normalize( S.top );

		if( stateOf() === JSON.stringify( [ before.top, before.texts, before.pictures ] ) )
			return;

		S.undo.push( before );

		if( S.undo.length > MAX_STEPS )
			S.undo.shift();

		S.redo = [];
		changed( reload !== false );
	};

	// What is made of the draft without being a change of it - which variant of a block is edited, and so which of its values stands in the attributes: the page is drawn again
	// and the views are painted, and nothing is kept for the undo and nothing is said to be unsaved
	const reshape = function( make ) {

		make();
		changed( true );
		redrawBox();
	};

	const changed = function( reload ) {

		// What the server said of the places of the tree is true of the tree it was asked about
		S.fits = {};

		if( reload === true && S.view !== null ) {
			S.stale = true;
			S.view.preview.schedule();
		}

		paint();
	};

	const step = function( from, to ) {

		if( from.length === 0 )
			return;

		to.push( snap() );

		const now = from.pop();

		S.top = now.top;
		S.texts = now.texts;
		S.copies = now.copies;
		S.inserted = now.inserted;
		S.pictures = now.pictures;
		S.extra = now.extra ?? {};
		changed( true );
		redrawBox();

		// What the bar said of a change is not true of a page that is back to what is saved
		if( S.view !== null && isDirty() === false )
			S.view.bar.line.idle();
	};

	const undo = function() {
		step( S.undo, S.redo );
	};

	const redo = function() {
		step( S.redo, S.undo );
	};

	// The build of a page - blocks put in, moved, copied, taken out, a variant chosen - is the work of the one who builds, and of the one who designs: the one who changes the content
	// holds the words and the pictures of the blocks that stand there and no more. The server holds the same line (Tree::refused for the content, Tree::built for the build)
	const builds = function() {
		return S.level >= BUILD;
	};

	/**
	 *	Move the block at an index to the place of the next block that way
	 *
	 *
	 */
	const move = function( at, direction, from ) {

		if( builds() === false )
			return;

		const to = S.top[at] === undefined || free( S.top[at] ) === false ? -1 : neighbour( at, direction );

		if( to === -1 )
			return false;

		change( function() {
			const held = S.top[at];
			S.top[at] = S.top[to];
			S.top[to] = held;
		} );

		S.refocus = { at : to, action : direction < 0 ? 'up' : 'down', from : from ?? 'frame' };

		return true;
	};

	/**
	 *	Put a copy of a block behind it: its ids made new by the rule (the new root is the first free id of its name, what is inside begins with it), and the
	 *	words of every id the block has put under the new ids, in every language
	 *
	 *
	 */
	const duplicate = function( at, from ) {

		if( builds() === false )
			return;

		const block = S.top[at];

		if( free( block ) === false )
			return false;

		const root = idOf( block );
		let copy = null;
		let map = {};

		if( root === '' )
			copy = clone( block );
		else {

			const now = freeId( root, idsOf( S.top, new Set() ) );

			if( now === '' )
				return false;

			copy = copied( block, root, now, map );

			if( idsOf( [ copy ], new Set() ).size !== Object.keys( map ).length )
				return false;
		}

		// The focus is put on the copy before the page is drawn: the page is drawn by the change, and the button that had the focus is gone with it
		S.refocus = { at : at + 2, action : 'copy', from : from ?? 'frame' };

		change( function() {

			S.top.splice( at + 1, 0, { t : '\n' }, copy );

			// A copy of a block that is put in and not saved is that block as well: the server holds it to the block it was made from
			if( root !== '' && S.inserted[root] !== undefined )
				S.inserted[ idOf( copy ) ] = S.inserted[root];

			if( root !== '' && S.named[root] !== undefined )
				S.named[ idOf( copy ) ] = S.named[root];

			Object.keys( S.texts ).forEach( function( key ) {

				const parts = key.split('/');

				if( parts.length === 5 && parts[2] === S.template && map[parts[3]] !== undefined )
					S.texts[ '/template/'+ S.template+ '/'+ map[parts[3]]+ '/'+ parts[4] ] = clone( S.texts[key] );
			} );

			// The pictures of the copy are made from those of the original when the page is saved: the same file, a slot of their own
			S.slots.forEach( function( uri ) {

				const parts = uri.split('/');

				if( parts.length === 5 && parts[2] === S.template && map[parts[3]] !== undefined )
					S.copies[ '/template/'+ S.template+ '/'+ map[parts[3]]+ '/'+ parts[4] ] = uri;
			} );
		} );

		return true;
	};

	/**
	 *	Take a block out, with the blanks that stood in front of it - or, for the first, behind it
	 *
	 *
	 */
	const remove = function( at, from ) {

		if( builds() === false )
			return;

		if( free( S.top[at] ) === false || joins( at ) === true )
			return false;

		S.refocus = { at : at, action : 'remove', from : from ?? 'frame' };

		change( function() {

			if( at > 0 && kindOf( S.top[at - 1] ) === 'gap' )
				S.top.splice( at - 1, 2 );
			else if( at + 1 < S.top.length && kindOf( S.top[at + 1] ) === 'gap' )
				S.top.splice( at, 2 );
			else
				S.top.splice( at, 1 );
		} );

		return true;
	};

	/**
	 *	The places of the page a block can be put in: each seam of the top level between the calls of the frames and, where the page has none, each seam there is.
	 *	A place knows the row before and behind it, the block that carries its button and the name of its neighbour. A frame has none
	 *
	 *	@return		{Array}										[ { b, after, before, block, carry : 'after'|'before'|'', name } ]
	 */
	const points = function() {

		const list = [];

		if( builds() === false )
			return list;

		const rows = items();
		const calls = rows.map( function( row, at ) { return row.kind === 'frame' ? at : -1 } ).filter( function( at ) { return at !== -1 } );

		for( let b = 0; b <= rows.length; b++ ) {

			if( calls.length > 0 && ( b <= calls[0] || ( calls.length > 1 && b > calls[calls.length - 1] ) ) )
				continue;

			const above = rows[b - 1];
			const below = rows[b];

			list.push( {
				b			: b,
				after	: above === undefined ? null : above.last,
				before	: below === undefined ? null : below.at,
				block	: above !== undefined && above.kind === 'block' ? above.at : ( below !== undefined && below.kind === 'block' ? below.at : null ),
				carry	: above !== undefined && above.kind === 'block' ? 'after' : ( below !== undefined && below.kind === 'block' ? 'before' : '' ),
				name	: above !== undefined ? titleOf( above.node ) : ( below !== undefined ? titleOf( below.node ) : S.name ),
			} );
		}

		return list;
	};

	// The text of a block in the languages of the site, as the block has it: each language its own, the native one the English where the block has none for it, any
	// other language none - the page then shows the text of the native language
	const wordsOf = function( block, name ) {

		const out = {};

		S.locales.filter( function( entry ) { return entry.active === true } ).forEach( function( entry ) {

			const own = ( block.texts[entry.locale] ?? {} )[name];
			const text = typeof own === 'string' ? own : ( entry.locale === S.native ? ( block.texts.en_US ?? {} )[name] : undefined );

			if( typeof text === 'string' )
				out[entry.locale] = text;
		} );

		return out;
	};

	// What the server is told of a block that was put in: its key and, behind a slash, the name of the variant its root was made of - the marks the root carries
	const claimOf = function( block ) {
		return block.key+ ( typeof block.variant === 'string' && block.variant !== '' ? '/'+ block.variant : '' );
	};

	// The words and the picture places of a block that is put in, under the id it has on the page now
	const carry = function( block, now ) {

		block.slots.forEach( function( slot ) {

			const was = slot.scope === '' ? block.id : block.id+ '-'+ slot.scope;
			const id = was === block.id ? now : innerId( was, block.id, now );
			const key = '/template/'+ S.template+ '/'+ id+ '/'+ slot.word;

			if( slot.kind === 'image' ) {

				// The slot is made when the page is saved; until then the panel knows its label and size, so that a file can be chosen
				const spec = ( block.images ?? {} )[slot.name];

				if( spec !== undefined )
					S.pictures[key] = { label : localized( spec.label ) || slot.word, width : spec.width, height : spec.height };

				return;
			}

			const words = wordsOf( block, slot.name );

			if( Object.keys( words ).length > 0 )
				S.texts[key] = words;
		} );
	};

	/**
	 *	Put a block in the page: its tree with free ids (its own id or the first number behind it; what is inside begins with it) and its texts under the keys
	 *	of the new ids, each language with its own
	 *
	 *	@param		{Object}		place					One of points()
	 *	@param		{Object}		block					The answer of the server
	 *	@param		{string}		[from]				outline or frame
	 *	@param		{string|Object}	[name]		What the dialog calls the block
	 */
	const insert = function( place, block, from, name ) {

		Object.assign( S.known, block.known );
		Object.assign( S.schemas, block.schemas ?? {} );

		const now = freeId( block.id, idsOf( S.top, new Set() ), true );

		if( now === '' )
			return false;

		const map = {};
		const copy = copied( block.tree[0], block.id, now, map );

		if( idsOf( [ copy ], new Set() ).size !== Object.keys( map ).length )
			return false;

		// Behind the row before the place, else in front of the row behind it, else at the end
		const at = place.after !== null ? place.after + 1 : ( place.before !== null ? place.before : S.top.length );

		change( function() {

			if( place.after !== null )
				S.top.splice( at, 0, { t : '\n' }, copy );
			else
				S.top.splice( at, 0, copy, { t : '\n' } );

			// The focus is put on the new block before the page is drawn - the button that had it is gone with the drawing -, where the blanks that were joined left it
			S.refocus = { at : normalize( S.top ).indexOf( copy ), action : 'copy', from : from ?? 'frame' };

			carry( block, now );

			S.inserted[now] = claimOf( block );

			// The block is called what the dialog called it until it has words to be called by
			if( name !== undefined )
				S.named[now] = name;
		} );

		return true;
	};

	// The blocks that were put in and are still on the top level of the page: what the server is told, so that it holds each to the block it is
	const insertedNow = function() {

		const out = {};

		S.top.forEach( function( node ) {

			const id = node.n === undefined ? '' : idOf( node );

			if( id !== '' && S.inserted[id] !== undefined )
				out[id] = S.inserted[id];
		} );

		return out;
	};

	// The node a position names, 'a.b.c' - the indices from the top level down - or null
	const nodeAt = function( path ) {

		let list = S.top;
		let node = null;

		for( const part of String( path ).split('.') ) {

			node = list[ Number( part ) ];

			if( node === undefined )
				return null;

			list = Array.isArray( node.c ) === true ? node.c : [];
		}

		return node;
	};

	const textOf = function( key ) {
		return S.texts[key] !== undefined && typeof S.texts[key][S.locale] === 'string' ? S.texts[key][S.locale] : '';
	};

	// --- the blocks of the page: their names and the outline ------------------------------------------------------

	// The words of a text for a title: no markup, one line, cut at a word where it is long
	const shortened = function( text, most ) {

		const plain = String( text ).replace( /<[^>]*>/g, ' ' ).replace( /&[a-z#0-9]+;/gi, ' ' ).replace( /\s+/g, ' ' ).trim();

		return plain.length <= most ? plain : plain.slice( 0, most ).replace( /\s+\S*$/, '' )+ '…';
	};

	/**
	 *	The first text a block shows: the value of its first source that is a text, or a fixed text - in the language of the view - where the page has one
	 *
	 *	@param		{string}		scope					The id of the nearest call above that has one
	 *
	 */
	const firstText = function( nodes, scope, most ) {

		for( const node of nodes ) {

			if( node.n === undefined )
				continue;

			const known = S.known[node.n];
			const id = idOf( node ) === '' ? scope : idOf( node );

			if( known !== undefined && known.source === 'text' ) {

				const written = typeof node.s === 'string' ? node.s : '';
				const value = typeof ( node.a ?? {} ).text === 'string' ? node.a.text : ( written.charAt(0) === '~' && id !== '' ? textOf( '/template/'+ S.template+ '/'+ id+ '/'+ written.slice( 1 ) ) : '' );

				if( shortened( value, most ) !== '' )
					return shortened( value, most );
			}

			const inner = Array.isArray( node.c ) === true ? firstText( node.c, id, most ) : '';

			if( inner !== '' )
				return inner;
		}

		return '';
	};

	// The kind of a block in a word: the one this panel has for the component - a section is a Sektion -, else the label the register gives it
	const kindName = function( node ) {

		const own = Nino.content.getText( '/_admin/builder/kind/'+ node.n );

		return own !== '' ? own : localized( S.known[node.n].label );
	};

	// The name of a block: its kind and, behind it, the first text it shows or - where it shows none - its id
	const titleOf = function( node, whole ) {

		if( kindOf( node ) !== 'block' )
			return isCall( node ) === true ? word('word/frame') : ( kindOf( node ) === 'call' ? word( 'word/call', node.n ) : word('word/free') );

		// A header and a footer are what they are called: the first words in them are a button or a link
		// A name is the kind and the first words: where they are longer than a name is, the kind and the id - the whole of the words is the title of the name
		const text = isFrameRoot( node ) === true ? '' : firstText( [ node ], '', 120 );
		const named = S.named[idOf( node )];
		const label = text !== '' && ( whole === true || text.length <= NAMED ) ? text : ( isFrameRoot( node ) === true ? '' : ( named !== undefined ? localized( named ) : idOf( node ) ) );

		return label === '' ? kindName( node ) : kindName( node )+ ' · '+ label;
	};

	/**
	 *	The rows of the outline: a block each, the call of a frame as a line of its own, and the locked pieces that stand one after the other as one row
	 *	of free markup - the imprint of a site is one row, and not the seven nodes it is made of
	 *
	 *	@return		{Array}										[ { at, kind : 'block'|'frame'|'free', node, last } ]
	 */
	const items = function() {

		const list = [];

		S.top.forEach( function( node, at ) {

			const kind = kindOf( node );

			// A note the template begins with is no piece of the page to look at
			if( kind === 'gap' || ( node.t !== undefined && /^\s*(?:<!--[\s\S]*?-->\s*)+$/.test( node.t ) === true ) )
				return;

			// The call that chooses the look of the page is written by the dialog of its appearance and is no row: a place behind the head is behind this call as well
			if( lookOfCall( node ) !== null ) {

				const head = list[list.length - 1];

				if( head !== undefined && head.kind === 'frame' && S.top.slice( head.last + 1, at ).every( function( between ) { return kindOf( between ) === 'gap' } ) === true )
					head.last = at;

				return;
			}

			const row = kind === 'block' ? 'block' : ( isCall( node ) === true ? 'frame' : 'free' );
			const before = list[list.length - 1];

			if( row === 'free' && before !== undefined && before.kind === 'free' && S.top.slice( before.last + 1, at ).every( function( between ) { return kindOf( between ) === 'gap' } ) === true ) {
				before.last = at;
				return;
			}

			list.push( { at : at, kind : row, node : node, last : at } );
		} );

		return list;
	};

	/**
	 *	Ask whether a block may be taken out: the question is asked, and answered with yes only by a person who read it
	 *
	 *	@param		{string}		from					Where the action was started: outline or frame
	 */
	const askRemove = function( at, opener, from ) {

		if( builds() === false )
			return;

		// Nothing a visitor sees changes before Save, so the question is the one of a thing that is taken away - and not the one of a live site
		Nino.adminUi.confirm( 'destructive', {
			title		: word('confirm/remove-title'),
			message	: word( 'confirm/remove-message', titleOf( S.top[at] ) ),
			yes			: word('label/remove'),
			no			: Nino.adminUi.text('/_admin/common/label/cancel'),
			kind		: 'danger',
			opener	: opener,
			onChoose : function( ok ) {
				if( ok === true )
					remove( at, from );
			},
		} );
	};

	// What the server read of a root of the page from its marks, and told with the page that is drawn: the block it is - key and name -, the variant it has - '' for the template block.tpl -
	// and the forms it can be put in; a root that carries no marks is its own layout, one whose block the project has not is told so, and neither has a choice. None where the account does
	// not build (a frame: not design), or where the place is no block - the one rule for every place the block is shown, in a frame as on a page
	const variantOfBlock = function( at ) {

		if( S.level < BUILD || S.top[at] === undefined || kindOf( S.top[at] ) !== 'block' )
			return undefined;

		return S.variants.find( function( entry ) { return entry.at === at } );
	};

	// A form by its label, and by the word that says it is hidden where the server marks it so
	const formLabel = function( item ) {
		return localized( item[1] )+ ( item[3] === true ? ' · '+ word('variant/hidden') : '' );
	};

	// The form a section has, as the button of its bar says it: the label, where it is hidden with the word that says so; the word that names a mark the block has no variant for
	const heldForm = function( held ) {

		const here = held.items.find( function( item ) { return item[0] === held.current } );

		return held.unknown === true ? word('variant/unknown') : ( here === undefined ? held.current : formLabel( here ) );
	};

	// What a block is called where it is shown: its name and the variant it has, "Block · Variant"; the form of block.tpl is called by the label of block.json
	const blockShown = function( held ) {

		if( held.state === 'own' )
			return word('variant/own');

		if( held.state === 'gone' )
			return held.key+ ' · '+ word('variant/gone');

		const form = held.items.find( function( item ) { return item[0] === held.current } );

		// A mark that names a variant the block has not is told so, and not shown as the word it is
		if( held.unknown === true )
			return localized( held.name )+ ' · '+ word('variant/unknown');

		return localized( held.name )+ ( form === undefined ? '' : ' · '+ formLabel( form ) );
	};

	// What a form of a block is called in a choice: its label, that it is hidden where the server says so - it says so to an account that sees what is hidden, and to no other - and, where its
	// template needs a feature that is off, that it does
	const formShown = function( item ) {
		return formLabel( item )+ ( ( item[2] ?? [] ).length > 0 ? ' · '+ word('variant/off') : '' );
	};

	// A control that chooses a variant: it cannot be used while a choice is asked of the server - the block of the draft is that block until the answer comes
	const pickerLock = function( set, keep ) {

		// The one of the lightbox is kept when the bars are drawn again, and is replaced by the next of its kind
		if( keep === true ) {
			set.keep = true;
			S.pickers = S.pickers.filter( function( other ) { return other.keep !== true } );
		}

		set( S.variantBusy );
		S.pickers.push( set );
	};

	// The block of the draft is the block of the answer, in one step to undo: its root under the id it had, the words and the pictures that the new template reads and the page has not, and
	// without the ones it does not read
	const putVariant = function( at, response, from ) {

		S.variantFocus = from === 'box';
		S.refocus = from === 'box' ? null : { at : at, action : 'variant', from : from ?? 'frame' };

		change( function() {

			Object.assign( S.known, response.known );
			Object.assign( S.schemas, response.schemas ?? {} );
			S.top[at] = fixAttrs( [ response.node ] )[0];
			S.inserted[ idOf( S.top[at] ) ] = response.claim;

			Object.keys( response.texts ?? {} ).forEach( function( key ) {
				if( S.texts[key] === undefined )
					S.texts[key] = response.texts[key];
			} );

			Object.keys( response.pictures ?? {} ).forEach( function( key ) {
				if( S.pictures[key] === undefined && S.slots.indexOf( key ) === -1 )
					S.pictures[key] = { label : localized( response.pictures[key].label ) || key.slice( key.lastIndexOf('/') + 1 ), width : response.pictures[key].width, height : response.pictures[key].height };
			} );

			( response.lost ?? [] ).forEach( function( entry ) {
				delete S.texts[entry.key];
				delete S.pictures[entry.key];
			} );
		} );
	};

	// The texts and the pictures a variant does not read are lost, and what was changed below the root: the question names each, in the words the person knows it by
	const lostLines = function( lost ) {

		return lost.map( function( entry ) {

			const kind = S.known[entry.component] !== undefined ? localized( S.known[entry.component].label ) : entry.component;

			if( entry.kind === 'layout' )
				return word('variant/lost-layout');

			return entry.kind === 'image' ? word( 'variant/lost-image', entry.label === '' ? kind : entry.label ) : word( 'variant/lost-text', kind, entry.label );
		} );
	};

	// A variant is chosen: the server says what the block is with it - which block it is and which variant it has are its to tell from the marks of the root - and the block of the draft is
	// that, in one step to undo, once the person has read what it loses: the texts and the pictures the new variant does not read, where there are any. The answer is for the block that was
	// asked about: where the draft has another block at the place - it was moved, taken out or brought back while the answer came - it is dropped and nothing is written. The place of the
	// choice keeps the focus when the page is drawn
	const chooseVariant = function( at, name, from ) {

		const held = variantOfBlock( at );

		if( S.variantBusy === true || held === undefined || held.state !== 'block' || held.current === name || held.items.some( function( item ) { return item[0] === name && ( item[2] ?? [] ).length > 0 } ) === true )
			return;

		const sent = JSON.stringify( S.top[at] );

		S.variantBusy = true;
		S.pickers.forEach( function( set ) { set( true ) } );

		api( 'variant', { tree : S.top, at : String( at ), name : name, texts : S.texts, slots : S.copies, pictures : picturesNow(), inserted : insertedNow() }, function( status, response ) {

			S.variantBusy = false;
			S.pickers.forEach( function( set ) { set( false ) } );

			if( status !== 200 ) {
				S.variantFocus = false;
				S.view.bar.line.error( status, response );
				paint();
				return;
			}

			const stale = function() { return S.top[at] === undefined || JSON.stringify( S.top[at] ) !== sent };

			if( stale() === true ) {
				S.variantFocus = false;
				S.view.bar.line.fail( word('msg/variant-stale') );
				return;
			}

			if( ( response.lost ?? [] ).length === 0 ) {
				putVariant( at, response, from );
				return;
			}

			// Nothing visitors see changes before Save; what the page loses is what the person reads here, and Cancel leaves the block as it is
			Nino.adminUi.confirm( 'destructive', {
				title		: word('variant/lost-title'),
				message	: word( 'variant/lost-message', blockShown( held ) ),
				details	: lostLines( response.lost ),
				yes			: word('variant/lost-yes'),
				no			: Nino.adminUi.text('/_admin/common/label/cancel'),
				kind		: 'danger',
				onChoose : function( ok ) {

					if( ok !== true || stale() === true ) {
						S.variantFocus = from === 'box';
						paint();
						return;
					}

					putVariant( at, response, from );
				},
			} );
		} );
	};

	// A strip of steps chooses with every arrow key: what it says is asked of the server once it has rested, so that going past a variant is no request and no step to undo
	const queueVariant = function( at, name, from ) {

		const id = ( S.variantWant === null ? 0 : S.variantWant.id ) + 1;

		S.variantWant = { id : id, at : at, name : name };
		wn.setTimeout( function() {

			if( S.variantWant !== null && S.variantWant.id === id ) {
				S.variantWant = null;
				chooseVariant( at, name, from );
			}
		}, VARIANT_REST );
	};

	const act = function( at, action, opener, from ) {

		if( action === 'up' )
			move( at, -1, from );
		else if( action === 'down' )
			move( at, 1, from );
		else if( action === 'copy' )
			duplicate( at, from );
		else if( action === 'remove' )
			askRemove( at, opener, from );
	};

	// The four things done to a block: the key and whether its word is written out beside its icon where there is room for it
	const ACTIONS = [ [ 'up', false ], [ 'down', false ], [ 'copy', false ], [ 'remove', true ] ];

	/**
	 *	Whether taking the block out puts two pieces that are no blocks side by side, which the server refuses: two texts become one text, which is no piece the page had
	 *	(Tree::built(), the count of the pieces, builder_refused_free), and for the design two units of pieces become one (Tree::designed(), builder_refused_unit) - but for
	 *	two calls of a frame, which stay a unit each (Tree::_pieces(), the template call that Tree::unframed() makes of a choice - a [frame] call is one only where Tree::frameChoice()
	 *	takes it: a path /templates/frame-header|footer[-word] with a word of at most 40 characters that is not default, no attributes, no content).
	 *	Measured: <p>A</p> [block] <p>B</p> is refused on the build and the design, [mystery] [block] <p>B</p>
	 *	on the design
	 *
	 *	@return		{boolean}
	 */
	const joins = function( at ) {

		const next = function( direction ) {

			for( let index = at + direction; index >= 0 && index < S.top.length; index += direction )
				if( kindOf( S.top[index] ) !== 'gap' )
					return S.top[index];

			return undefined;
		};
		const call = function( node ) {

			if( node.n === 'template' )
				return true;

			const found = node.n === 'frame' ? /^\/templates\/frame-(?:header|footer)(?:-([a-z0-9]+(?:-[a-z0-9]+)*))?$/.exec( String( node.s ?? '' ) ) : null;

			// 40 is Store::FRAME_WORD_MAX of the server: the two change together
			return found !== null && Object.keys( node.a ?? {} ).length === 0 && ( node.c ?? null ) === null && found[1] !== 'default' && ( found[1] ?? '' ).length <= 40;
		};
		const text = function( node ) { return node.t !== undefined && node.n === undefined && node.f === undefined };
		const piece = function( node ) { return kindOf( node ) !== 'block' || isMarkup( node ) === true };
		const before = next( -1 );
		const after = next( 1 );

		if( before === undefined || after === undefined )
			return false;

		if( text( before ) === true && text( after ) === true )
			return true;

		return S.level >= DESIGN && piece( before ) === true && piece( after ) === true && ( call( before ) === false || call( after ) === false );
	};

	// Whether an action can be done to the block at an index now
	const possible = function( at, action ) {

		if( free( S.top[at] ) === false )
			return false;

		if( action === 'remove' )
			return joins( at ) === false;

		return action === 'up' ? neighbour( at, -1 ) !== -1 : ( action === 'down' ? neighbour( at, 1 ) !== -1 : true );
	};

	// --- the outline: the blocks of the page as the tree of the workbench, and as the strip it folds to ------------

	// The key a block has in every view that shows it - the outline, its strip, the page in the frame -: its id, and where it has none the place it stands at. The
	// The call of the frame of a page: the scaffold called directly - [template /templates/html-header] - or the frame - [frame /templates/frame-header-landing]
	const isCall = function( node ) {
		return node.n === 'template' || node.n === 'frame';
	};

	// The side of a page the root of a block stands on - 'page', 'header' or 'footer' - as the schema of the component says it, and '' for a component that is no root of a block
	const rootSide = function( node ) {

		const schema = node.n === undefined ? undefined : S.schemas[node.n];

		return schema === undefined ? '' : ( schema.side ?? '' );
	};

	// The root of a header or of a footer: what a frame is made of is told by the side of its root, never by the name of the component
	const isFrameRoot = function( node ) {
		return rootSide( node ) === 'header' || rootSide( node ) === 'footer';
	};

	// Whether the component is the one whose content is the markup of the page itself: its schema says so
	const isMarkup = function( node ) {

		const schema = node.n === undefined ? undefined : S.schemas[node.n];

		return schema !== undefined && schema.markup === true;
	};

	// Which side a call of the frame of a page is of, null for another template: by the template it names, the scaffold's or the frame's
	const sideOfCall = function( node ) {

		if( node.n === 'template' )
			return node.s === FRAME_CALLS[0] ? 'header' : ( node.s === FRAME_CALLS[1] ? 'footer' : null );

		const found = node.n === 'frame' ? /^\/templates\/frame-(header|footer)(?:-|$)/.exec( String( node.s ?? '' ) ) : null;

		return found === null ? null : found[1];
	};

	// What a call of the frame of a page chooses: 'default' - the standard frame, which the call of the scaffold has too -, 'none' or the word of a frame
	const choiceOfCall = function( node ) {

		if( node.n !== 'frame' )
			return 'default';

		const found = /^\/templates\/frame-(?:header|footer)-([a-z0-9]+(?:-[a-z0-9]+)*)$/.exec( String( node.s ?? '' ) );

		return found === null ? 'default' : found[1];
	};

	// The value of the choice of the look that stands for the standard look of the page: no word of a look is this, a word begins with a letter
	const LOOK_STANDARD = '-';

	// The look a call chooses for the page - [page look="narrow"] -, null for a node that is no such call: the form the server holds the call to (Tree::lookChoice())
	const lookOfCall = function( node ) {

		if( node.n !== 'page' || ( node.s ?? '' ) !== '' || ( node.c ?? null ) !== null || Object.keys( node.a ?? {} ).join() !== 'look' )
			return null;

		return typeof node.a.look === 'string' && node.a.look.length <= 40 && /^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/.test( node.a.look ) === true ? node.a.look : null;
	};

	// calls of the two frames have a key of their own
	const keyAt = function( at ) {

		const node = S.top[at];

		if( node === undefined )
			return '';

		if( kindOf( node ) === 'block' )
			return idOf( node ) !== '' ? idOf( node ) : '@'+ at;

		if( isCall( node ) === false )
			return '@'+ at;

		// The first call of a frame on the top level is the head, the last the foot, and what stands between is a template of its own: no second head
		const calls = [];

		S.top.forEach( function( other, index ) {
			if( isCall( other ) === true )
				calls.push( index );
		} );

		if( calls.length === 1 )
			return /footer/i.test( String( node.s ?? '' ) ) === true ? '@footer' : '@header';

		return at === calls[0] ? '@header' : ( at === calls[calls.length - 1] ? '@footer' : '@'+ at );
	};

	// The index in the top level that a key names, -1 for none
	const atOf = function( key ) {

		for( let at = 0; at < S.top.length; at++ )
			if( keyAt( at ) === key )
				return at;

		return -1;
	};

	// The calls inside a call, at any depth
	const innerCalls = function( node, into ) {

		( node.c ?? [] ).forEach( function( inner ) {

			if( inner.n !== undefined )
				into.push( inner );

			if( Array.isArray( inner.c ) === true )
				innerCalls( inner, into );
		} );

		return into;
	};

	// Whether a call is a loop: a collection or any component the register says repeats its content
	const isLoopCall = function( call ) {
		return call.n.indexOf('collection') === 0 || ( S.schemas[call.n] !== undefined && S.schemas[call.n].loop === true );
	};

	/**
	 *	The icon of a block, from what makes it what it is - the first of these that the block has:
	 *
	 *		a loop or a collection in it			repeat
	 *		a picture (the call or the attribute)	image
	 *		a row of two columns or more			columns-3
	 *		a table									table
	 *		a form									rows-2
	 *		a button									mouse-pointer-click
	 *		free html								code
	 *		a text									text
	 *		a title and nothing else				heading
	 *		nothing of these						square (the icon its component names is the one of the head of the page: no block has it)
	 *
	 *	The call of a frame - the head and the foot - has the icon of the component. Free markup has the one of code
	 */
	const iconOf = function( node ) {

		if( node.n === undefined )
			return 'code';

		if( isFrameRoot( node ) === true )
			return rootSide( node ) === 'header' ? 'panel-top' : 'panel-bottom';

		const inner = innerCalls( node, [] );
		const has = function( test ) { return inner.some( test ) };
		const columns = [ node ].concat( inner ).some( function( call ) {
			return call.n === 'section-row' && ( call.c ?? [] ).filter( function( child ) { return child.n === 'section-col' } ).length >= 2;
		} );

		if( has( isLoopCall ) === true )
			return 'repeat';

		if( has( function( call ) { return call.n === 'image' } ) === true || [ node ].concat( inner ).some( function( call ) { return typeof ( call.a ?? {} ).image === 'string' } ) === true )
			return 'image';

		if( columns === true )
			return 'columns-3';

		if( has( function( call ) { return call.n.indexOf('table') !== -1 } ) === true )
			return 'table';

		if( has( function( call ) { return call.n.indexOf('form') === 0 } ) === true )
			return 'rows-2';

		if( has( function( call ) { return call.n.indexOf('button') === 0 } ) === true )
			return 'mouse-pointer-click';

		if( has( isMarkup ) === true )
			return 'code';

		if( has( function( call ) { return call.n === 'text' } ) === true )
			return 'text';

		if( has( function( call ) { return call.n === 'section-title' || call.n === 'section-subtitle' } ) === true )
			return 'heading';

		return 'square';
	};

	// The icons of the four things done to a block, and of the place to put one in
	const ACTION_ICONS = { insert : 'plus', up : 'arrow-up', down : 'arrow-down', copy : 'copy', remove : 'trash-2' };

	// What a choice of a form is called: "Standard" - with the form the theme makes of it, where the answer of pageframes names it -, "None", or the label of the form the theme gives
	// and, for a word the theme does not give, the word itself
	const frameWord = function( choice, info ) {

		if( choice === 'default' )
			return info !== undefined && typeof info.standard === 'string' ? word( 'frames/look-standard', info.standard ) : word('frames/default');

		if( choice === 'none' )
			return word('frames/none');

		return info !== undefined && typeof ( info.labels ?? {} )[choice] === 'string' ? info.labels[choice] : choice;
	};

	// What a row of the outline is: its key, the word it shows - the id of a block, the name of a form -, the full name for a hint, the icon and its type
	const rowOf = function( item ) {

		const node = item.node;
		const key = keyAt( item.at );

		if( item.kind === 'frame' && ( key === '@header' || key === '@footer' ) )
			return { key : key, label : word( key === '@footer' ? 'word/frame-footer' : 'word/frame-header' ), detail : frameWord( choiceOfCall( node ) ), name : '', icon : key === '@footer' ? 'panel-bottom' : 'panel-top', locked : false };

		// A template that is put in the middle of the page has its name and an id of its own
		if( item.kind === 'frame' )
			return { key : key, label : String( node.s ?? '' ).split('/').pop(), detail : '', name : String( node.s ?? '' ), icon : 'file-text', locked : false };

		if( item.kind === 'free' )
			return { key : key, label : word('word/free'), detail : '', name : '', icon : 'code', locked : true };

		return { key : key, label : idOf( node ) !== '' ? idOf( node ) : kindName( node ), detail : '', name : titleOf( node, true ), icon : iconOf( node ), locked : lockedInside( node ) === true };
	};

	// The entries of the outline tree: a row for each block, the calls of the frames as quiet rows over and under them, the locked pieces as one row. What can be done
	// to a row stands at its end - put a block in behind it, up, down, duplicate, delete, the extended view - and is drawn by the tree under the pointer, with the
	// focus in the row and on the row that is chosen
	const outlineItems = function() {

		const rows = items();
		const spots = points();

		// The call of the head or of the foot that the page has lost: a row says so where it stood, for the one who designs, with the button that puts it back
		// The action keeps the icon `plus`: its word, "insert", adds the call to the page, and the tree draws an action only as an icon, with no button with a word
		const lost = missingFrames().map( function( which ) {
			return { id : '@missing-'+ which, label : word( 'frame/missing-'+ which ), detail : '', icon : which === 'footer' ? 'panel-bottom' : 'panel-top', locked : false, actions : [ { key : 'restore-'+ which, icon : ACTION_ICONS.insert, name : word( 'frame/restore-'+ which ) } ] };
		} );

		const listed = rows.map( function( item, index ) {

			const row = rowOf( item );
			const actions = [];
			const spot = spots.find( function( candidate ) { return candidate.b === index + 1 } );
			const title = item.kind === 'block' ? titleOf( item.node ) : row.label;

			if( spot !== undefined )
				actions.push( { key : 'insert', icon : ACTION_ICONS.insert, name : word( 'label/insert-after', spot.name ) } );

			if( item.kind === 'block' && builds() === true && free( item.node ) === true )
				[ 'up', 'down', 'copy', 'remove' ].forEach( function( action ) {
					actions.push( { key : action, icon : ACTION_ICONS[action], name : word( 'label/'+ action )+ ': '+ title, disabled : possible( item.at, action ) === false, danger : action === 'remove' } );
				} );

			// The forms are made in the lab: the one who designs is taken to the form the page has from the row - where the lab is there for this account
			if( item.kind === 'frame' && S.level >= DESIGN && labThere() === true && ( row.key === '@header' || row.key === '@footer' ) )
				actions.push( { key : 'frame-edit', icon : 'external-link', name : word( row.key === '@footer' ? 'frame/edit-footer' : 'frame/edit-header' ) } );

			const held = item.kind === 'block' ? variantOfBlock( item.at ) : undefined;

			return { id : row.key, label : row.label, detail : held === undefined ? row.detail : blockShown( held ), icon : row.icon, locked : row.locked, actions : actions };
		} );

		return lost.filter( function( entry ) { return entry.id === '@missing-header' } ).concat( listed, lost.filter( function( entry ) { return entry.id === '@missing-footer' } ) );
	};

	// The frames of the page that it has not: the call of the head and the call of the foot, by the template each names. Only a page, and only for the one who designs
	const missingFrames = function() {

		if( S.sheet !== 'page' || S.level < DESIGN || Array.isArray( S.top ) === false )
			return [];

		return [ 'header', 'footer' ].filter( function( side ) {
			return S.top.some( function( node ) { return sideOfCall( node ) === side } ) === false;
		} );
	};

	// The call of the head or of the foot is put back where it belongs: the head behind the note of the page, the foot at its end
	const restoreFrame = function( which ) {

		if( S.level < DESIGN || missingFrames().indexOf( which ) === -1 )
			return;

		const call = { n : 'template', s : FRAME_CALLS[which === 'header' ? 0 : 1], a : {}, c : null };

		change( function() {

			if( which === 'footer' )
				S.top = normalize( S.top.concat( [ { t : '\n' }, call, { t : '\n' } ] ) );
			else
				S.top = normalize( S.top.slice( 0, S.top[0] !== undefined && S.top[0].t !== undefined ? 1 : 0 ).concat( [ call, { t : '\n' } ], S.top.slice( S.top[0] !== undefined && S.top[0].t !== undefined ? 1 : 0 ) ) );
		} );
		told( word( 'frame/restored-'+ which ) );
	};

	/**
	 *	The call that chooses the look of the page, written into the draft - or taken out of it for the standard look: [page look="narrow"] on a line of its own behind the call of the head,
	 *	or in the place of the call the page has. The line that is taken out takes one line break with it. Called in a step of the undo
	 *
	 *	@param		{string}		look					LOOK_STANDARD or a word
	 */
	const putLook = function( look ) {

		const at = S.top.findIndex( function( node ) { return lookOfCall( node ) !== null } );
		const text = function( node ) { return node !== undefined && node.t !== undefined && node.n === undefined && node.f === undefined };

		if( look === LOOK_STANDARD ) {

			if( at === -1 )
				return;

			if( text( S.top[at+1] ) === true && S.top[at+1].t.charAt( 0 ) === '\n' )
				S.top[at+1] = { t : S.top[at+1].t.slice( 1 ) };
			else if( text( S.top[at-1] ) === true && S.top[at-1].t.slice( -1 ) === '\n' )
				S.top[at-1] = { t : S.top[at-1].t.slice( 0, -1 ) };

			S.top.splice( at, 1 );
			S.top = normalize( S.top );

			return;
		}

		const call = { n : 'page', s : '', a : { look : look }, c : null };

		if( at !== -1 ) {
			S.top[at] = call;
			return;
		}

		const head = S.top.findIndex( function( node ) { return sideOfCall( node ) === 'header' } );

		if( head === -1 )
			return;

		if( text( S.top[head+1] ) === true && S.top[head+1].t.charAt( 0 ) === '\n' )
			S.top.splice( head + 1, 1, { t : '\n' }, call, { t : S.top[head+1].t } );
		else
			S.top.splice( head + 1, 0, { t : '\n' }, call, { t : '\n' } );

		S.top = normalize( S.top );
	};

	/**
	 *	The frames a page chooses, written into its draft: the call of the head and the call of the foot become the call of the frame - [frame /templates/frame-header-landing] - with the
	 *	word that is chosen, in ONE step of the undo; the call that is not there is put where it belongs. The word is one of the choices the server offered and the server holds the call to it
	 *	again when it draws and saves
	 *
	 *	The look of the page is the same step: the call [page look="narrow"] behind the head, or none for the standard look
	 *
	 *	@param		{Object}		choices				{ header : 'default' | 'none' | the word, footer : ..., look : LOOK_STANDARD | the word } - a side or the look that is left out is as it is
	 *
	 *	@return		{boolean}										Whether the draft changed
	 */
	const setFrames = function( choices ) {

		if( S.level < DESIGN || S.sheet !== 'page' )
			return false;

		const wanted = {};
		const kept = S.top.find( function( node ) { return lookOfCall( node ) !== null } );
		const head = S.top.some( function( node ) { return sideOfCall( node ) === 'header' } );

		// The look of the page is written behind the call of its head, or taken out: a page that calls none has none to write, and a word that is none of a look is none
		const look = typeof choices.look === 'string' && head === true && ( choices.look === LOOK_STANDARD || /^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/.test( choices.look ) === true )
			&& choices.look !== ( kept === undefined ? LOOK_STANDARD : lookOfCall( kept ) ) ? choices.look : null;

		[ 'header', 'footer' ].forEach( function( side ) {

			if( typeof choices[side] !== 'string' || /^(?:default|none|[a-z0-9]+(?:-[a-z0-9]+)*)$/.test( choices[side] ) === false )
				return;

			const have = S.top.find( function( node ) { return sideOfCall( node ) === side } );

			if( have === undefined || choiceOfCall( have ) !== choices[side] )
				wanted[side] = { n : 'frame', s : '/templates/frame-'+ side+ ( choices[side] === 'default' ? '' : '-'+ choices[side] ), a : {}, c : null };
		} );

		if( Object.keys( wanted ).length === 0 && look === null )
			return false;

		// The first change of a page that calls the scaffold itself writes both calls as the call of the frame - the other side with the standard frame it had
		if( Object.keys( wanted ).length > 0 )
			[ 'header', 'footer' ].forEach( function( side ) {

				const have = S.top.find( function( node ) { return sideOfCall( node ) === side } );

				if( wanted[side] === undefined && have !== undefined && have.n === 'template' && Object.keys( have.a ?? {} ).length === 0 && ( have.c ?? null ) === null )
					wanted[side] = { n : 'frame', s : '/templates/frame-'+ side, a : {}, c : null };
			} );

		change( function() {

			if( look !== null )
				putLook( look );

			[ 'header', 'footer' ].forEach( function( side ) {

				if( wanted[side] === undefined )
					return;

				const at = S.top.findIndex( function( node ) { return sideOfCall( node ) === side } );

				if( at !== -1 )
					S.top[at] = wanted[side];
				else if( side === 'footer' )
					S.top = normalize( S.top.concat( [ { t : '\n' }, wanted[side], { t : '\n' } ] ) );
				else
					S.top = normalize( S.top.slice( 0, S.top[0] !== undefined && S.top[0].t !== undefined ? 1 : 0 ).concat( [ wanted[side], { t : '\n' } ], S.top.slice( S.top[0] !== undefined && S.top[0].t !== undefined ? 1 : 0 ) ) );
			} );
		} );

		return true;
	};

	/**
	 *	The tile of the choice that is marked: the choice the page has where it is one of the tiles, none where the frame it names is not there - nothing is marked for what is not shown
	 *
	 *	@param		{Array}			options				The words of the tiles
	 *	@param		{string}		choice				What the page has chosen
	 *
	 *	@return		{string|null}
	 */
	const markedFrame = function( options, choice ) {
		return options.indexOf( choice ) === -1 ? null : choice;
	};

	/**
	 *	The tile an arrow key leads to in a group of tiles, as the lists of the workbench do it: Left and Right go along the tiles, Up and Down to the tile in the line over or under
	 *	the one that has the focus - the one whose middle is nearest -, Home and End to the ends. Where the boxes cannot say where the tiles stand, the keys go along the tiles
	 *
	 *	@param		{Array}			tiles
	 *	@param		{number}		at						The tile that has the focus
	 *	@param		{string}		key
	 *
	 *	@return		{number}										The tile, -1 where the key leads nowhere
	 */
	const tileTo = function( tiles, at, key ) {

		const boxes = tiles.map( function( tile ) { return tile.getBoundingClientRect() } );

		if( ( key !== 'ArrowUp' && key !== 'ArrowDown' ) || boxes.some( function( box ) { return typeof box.top !== 'number' } ) === true )
			return roveTo( tiles.length, at, key );

		const down = key === 'ArrowDown';
		const over = boxes.map( function( box, index ) { return index } ).filter( function( index ) { return down === true ? boxes[index].top > boxes[at].top + 1 : boxes[index].top < boxes[at].top - 1 } );

		if( over.length === 0 )
			return -1;

		const line = over.reduce( function( best, index ) { return down === true ? Math.min( best, boxes[index].top ) : Math.max( best, boxes[index].top ) }, down === true ? Infinity : -Infinity );
		const middle = function( index ) { return boxes[index].left + boxes[index].width / 2 };

		return over.filter( function( index ) { return Math.abs( boxes[index].top - line ) < 1 } ).reduce( function( best, index ) { return Math.abs( middle( index ) - middle( at ) ) < Math.abs( middle( best ) - middle( at ) ) ? index : best } );
	};

	/**
	 *	The groups of the lightbox "Appearance of this page", as the block of the workbench for tiles takes them: the look of the page first, then a group for the header and one for the footer, each with the tiles of the frames the
	 *	site has - the standard one, the named ones by their name with the word beside it, none -, the tile the page has chosen marked, and the line that says why a side shows no tiles or
	 *	what is wrong with the one it has
	 *
	 *	@param		{Object}		response			The answer of pageframes
	 *	@param		{Object}		have					side => what the page has chosen
	 *
	 *	@return		{Array}
	 */
	const frameGroups = function( response, have ) {

		return lookGroups( response, have ).concat( [ 'header', 'footer' ].map( function( side ) {

			const info = response.sides[side];
			const group = { key : side, label : word( 'frame/'+ side ), value : null, items : [], note : '' };

			if( info.framed !== true ) {
				group.note = word( 'frames/scaffold-note', 'html-'+ side+ '.tpl' );
				return group;
			}

			// A call of the scaffold that has an attribute cannot be written as the call of a frame without changing what it does: the page keeps it and the choice is not offered
			if( info.locked === true ) {
				group.note = word('frames/locked-note');
				return group;
			}

			// What the theme hides is offered to an account that sees what is hidden, and the answer names it: each of those says so in its label
			group.items = info.options.map( function( choice ) { return { value : choice, label : frameWord( choice, info )+ ( ( info.hidden ?? [] ).indexOf( choice ) === -1 ? '' : ' · '+ word('variant/hidden') ), hint : '' } } );
			group.value = markedFrame( info.options, have[side] );

			if( info.missing === true )
				group.note = word( 'frames/missing-note', info.current );

			return group;
		} ) );
	};

	/**
	 *	The look of the page as the first group of the lightbox: the standard look - "Standard (<its name>)" - and every look the theme offers, the one the page has marked, and the line that
	 *	says that the call that chooses it cannot be changed here or that the look it names is gone. No group where the answer has none: the site has no look of the page
	 *
	 *	@param		{Object}		response			The answer of pageframes
	 *	@param		{Object}		have					The choice of the page, under 'look' LOOK_STANDARD or the word
	 *
	 *	@return		{Array}										The group, or none
	 */
	const lookGroups = function( response, have ) {

		const info = response.look;

		if( info === undefined || info === null )
			return [];

		const called = function( look ) { return labelOfLook( info.labels, look ) };
		const group = { key : 'look', label : word('frames/look'), help : word('frames/look-help'), value : null, items : [], note : '' };

		if( info.locked === true ) {
			group.note = word('frames/look-locked');
			return [ group ];
		}

		group.items = [ { value : LOOK_STANDARD, label : word( 'frames/look-standard', called( info.standard ) || info.standard ), hint : '' } ].concat( info.options.map( function( look ) {
			return { value : look, label : ( called( look ) || look )+ ( ( info.hidden ?? [] ).indexOf( look ) === -1 ? '' : ' · '+ word('variant/hidden') ), hint : called( look ) === '' ? '' : look };
		} ) );
		// regular is the page itself: a page that says it has the standard look where the theme's standard is regular too, and the call that says it stays where the choice is not changed
		if( have.look === 'regular' && info.standard === 'regular' )
			group.same = 'regular';

		group.value = markedFrame( group.items.map( function( item ) { return item.value } ), group.same === undefined ? have.look : LOOK_STANDARD );

		if( info.missing === true )
			group.note = word( 'frames/look-missing', info.current );

		return [ group ];
	};

	/**
	 *	What the lightbox sets: the frame of each side that has tiles - the tile that is chosen, or what the page has where a frame it names is missing and no tile is marked; a side that has none
	 *	is not touched
	 */
	const frameValues = function( tiles, groups, have ) {

		const values = tiles.value();
		const picks = {};

		groups.forEach( function( group ) {

			if( group.items.length > 0 )
				picks[group.key] = values[group.key] ?? have[group.key];

			// The standard look of a page that says regular is the word it says
			if( group.same !== undefined && picks[group.key] === LOOK_STANDARD )
				picks[group.key] = group.same;
		} );

		return picks;
	};

	/**
	 *	The block of the workbench for one tile in each of several groups, Nino.adminUi.tileChoice(); a workbench that has none - one older than the block - gets the same tiles from legacyTiles(),
	 *	which is the only place the choice of a frame is built by hand
	 */
	const frameTileChoice = function( groups ) {

		const options = { groups : groups };

		return typeof Nino.adminUi.tileChoice === 'function' ? Nino.adminUi.tileChoice( options ) : legacyTiles( options );
	};

	/**
	 *	tileChoice() for a workbench that lacks it: the groups as radiogroups of tiles with a picture, a name and a line, a tab stop for the chosen tile of each group, the arrow keys in four
	 *	directions, the note of a group - as much of the block as the lightbox uses, answering the same handle: el, faces, value(), get(), set(), focus()
	 */
	const legacyTiles = function( options ) {

		const root = el( 'div', 'nino-admin-pick builder-framechoice' );
		const list = el( 'div', 'nino-admin-pick-list nino-admin-pick-list--tiles' );
		const faces = {};
		const state = {};
		const sets = {};

		root.appendChild( list );

		options.groups.forEach( function( group ) {

			const box = el( 'div', 'nino-admin-pick-group' );
			const title = el( 'h3', 'nino-admin-pick-group-title', group.label );
			const set = el( 'div', 'nino-admin-pick-set' );
			const tiles = [];

			title.id = 'builder-framechoice-'+ group.key;
			box.dataset.group = group.key;
			set.setAttribute( 'role', 'radiogroup' );
			set.setAttribute( 'aria-labelledby', title.id );
			box.appendChild( title );

			if( group.note !== '' )
				box.appendChild( el( 'small', 'nino-admin-hint builder-framechoice-note', group.note ) );

			box.appendChild( set );
			list.appendChild( box );
			faces[group.key] = {};
			sets[group.key] = tiles;
			state[group.key] = null;

			const choose = function( tile, focus ) {

				state[group.key] = tile === null ? null : tile.dataset.value;
				tiles.forEach( function( other ) {
					other.setAttribute( 'aria-checked', other === tile ? 'true' : 'false' );
					other.tabIndex = other === ( tile ?? tiles[0] ) ? 0 : -1;
				} );

				if( focus === true && tile !== null )
					tile.focus();
			};

			group.items.forEach( function( item ) {

				const tile = el( 'button', 'nino-admin-pick-item nino-admin-pick-item--tile builder-framechoice-item' );
				const face = el( 'span', 'nino-admin-pick-image' );
				const text = el( 'span', 'nino-admin-pick-text' );

				tile.type = 'button';
				tile.setAttribute( 'role', 'radio' );
				tile.dataset.value = item.value;
				tile.dataset.group = group.key;
				text.appendChild( el( 'strong', 'nino-admin-pick-label', item.label ) );

				if( item.hint !== '' )
					text.appendChild( el( 'span', 'nino-admin-hint builder-framechoice-word', item.hint ) );

				tile.appendChild( face );
				tile.appendChild( text );
				faces[group.key][item.value] = face;
				tiles.push( tile );
				set.appendChild( tile );
			} );

			tiles.forEach( function( tile, at ) {

				tile.addEventListener( 'click', function() { choose( tile, false ) } );
				tile.addEventListener( 'keydown', function( event ) {

					const to = tileTo( tiles, at, event.key );

					if( to !== -1 ) {
						event.preventDefault();
						choose( tiles[to], true );
					}
				} );
			} );

			choose( tiles.find( function( tile ) { return tile.dataset.value === group.value } ) ?? null, false );
		} );

		return {
			el : root,
			faces : faces,
			value : function() {

				const values = {};

				options.groups.forEach( function( group ) { values[group.key] = state[group.key] } );

				return values;
			},
			get : function( key ) { return state[key] ?? null },
			set : function( key, value ) {

				const tile = ( sets[key] ?? [] ).find( function( one ) { return one.dataset.value === value } );

				if( tile !== undefined )
					tile.click();
			},
			focus : function( key ) { ( ( sets[key] ?? [] ).find( function( tile ) { return tile.tabIndex === 0 } ) ?? { focus : function() {} } ).focus() },
		};
	};

	/**
	 *	"Appearance of this page": the lightbox beside the name of the page. The look of the page, the header and the footer are groups, each a choice of ONE tile - the standard frame, the frames of the site by their
	 *	word, none - with the picture of the page in the frame; the one the page has now is marked. The main answer sets both in one step of the undo. Where the scaffold of the site does not
	 *	carry the place for the choice, the lightbox says so and offers to turn it
	 *
	 *	@param		{Element}		opener
	 */
	const openPageFrames = function( opener ) {

		if( S.sheet !== 'page' || S.level < DESIGN || S.stale === true || S.editing !== null )
			return;

		api( 'pageframes', {}, function( status, response ) {

			if( status !== 200 ) {
				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/builder/error/frame' ), { kind : 'error' } );
				return;
			}

			let opened = null;
			let reload = false;
			const have = {};

			[ 'header', 'footer' ].forEach( function( side ) {

				const call = S.top.find( function( node ) { return sideOfCall( node ) === side } );

				have[side] = call === undefined ? 'default' : choiceOfCall( call );
			} );

			// The look the page has: the one its call chooses
			const chosen = S.top.map( lookOfCall ).find( function( look ) { return look !== null } );

			have.look = chosen === undefined ? LOOK_STANDARD : chosen;

			const groups = frameGroups( response, have );
			const tiles = frameTileChoice( groups );
			const root = tiles.el;

			// A side that is not turned has the button that turns it, in its group
			groups.forEach( function( group ) {

				if( group.key === 'look' || response.sides[group.key].framed === true )
					return;

				const side = group.key;
				const host = root.querySelector( '.nino-admin-pick-group[data-group="'+ side+ '"]' );
				const turn = Nino.adminUi.button( word('frames/scaffold-turn'), function() {

					Nino.adminUi.confirm( 'destructive', {
						title		: word('frames/scaffold-turn'),
						message	: word( 'frames/scaffold-ask', 'html-'+ side+ '.tpl' ),
						yes			: word('frames/scaffold-turn'),
						no			: Nino.adminUi.text('/_admin/common/label/cancel'),
						kind		: 'danger',
						nested	: true,
						opener	: turn,
						onChoose	: function() {

							api( 'scaffold', { side : side }, function( code, answer ) {

								if( code === 200 ) {

									// The lightbox is drawn anew from what the site says after the turn, so that the tiles of the side are there
									Nino.adminUi.say( word( 'frames/scaffold-done', answer.kept ) );
									reload = true;

									if( opened !== null )
										opened.close( 'cancel' );
								}
								else
									Nino.adminUi.say( Nino.adminUi.api.errorText( code, answer, '/_admin/builder/error/frame' ), { kind : 'error' } );
							} );
						},
					} );
				}, { className : 'nino-admin-btn--small' } );

				if( host !== null )
					host.appendChild( turn );
			} );

			const some = [ 'header', 'footer' ].some( function( side ) { return response.sides[side].framed === true && response.sides[side].locked !== true } ) || groups.some( function( group ) { return group.key === 'look' && group.items.length > 0 } );
			const shown = Nino.adminUi.choiceDialog( {
				title		: word('frames/page-title'),
				message	: word('frames/page-note'),
				tools		: Nino.adminUi.fieldHelp( word('frames/page-note'), { field : root, name : word('frames/page-title') } ),
				content	: root,
				size		: 'wide',
				opener	: opener,
				choices	: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' } ].concat( some === true ? [ { value : 'set', label : word('frames/page-set'), kind : 'primary' } ] : [] ),
				onOpen	: function( handle ) { opened = handle },
				onChoose	: function( value ) {

					if( value === 'set' )
						setFrames( frameValues( tiles, groups, have ) );
					else if( reload === true )
						openPageFrames( opener );
				},
			} );

			if( shown === false )
				return;

			// The picture of each frame: the page in it, drawn as the tiles of the blocks are
			groups.forEach( function( group ) {

				// The looks of the page have no picture of the page in them
				if( group.key === 'look' )
					return;

				group.items.forEach( function( item ) {

					const face = tiles.faces[group.key][item.value];

					if( item.value === 'none' || face === undefined )
						return;

					face.dataset.block = group.key+ ':'+ item.value;

					api( 'pageframetile', { side : group.key, word : item.value }, function( code, answer ) {

						if( code === 200 && face.isConnected === true && face.querySelector('iframe') === null )
							tileFrame( face, { address : answer.address, query : answer.query }, S.dir );
					} );
				} );
			} );
		} );
	};

	// The full name of a block is the hint of its row: the tree has the id in it, and a long id its own
	const titled = function() {

		items().forEach( function( item ) {

			const row = rowOf( item );
			const entry = S.gl.tree.el.querySelector( 'li[data-id="'+ row.key.replace( /["\\]/g, '\\$&' )+ '"]' );

			if( entry === null || row.name === '' )
				return;

			entry.querySelector('.nino-admin-tree-row').title = row.name;
			entry.querySelector('.nino-admin-tree-label').title = row.name;
		} );
	};

	// The place that is above the first row, where a page has no call of a head: the only place the rows have no button for
	const firstSpot = function() {
		return points().find( function( spot ) { return spot.b === 0 } );
	};

	// Whether a place for the forms is there - the one who has it answers the hook of the server for the account that may go in -: the list says so
	const labThere = function() {
		return S.form === true;
	};

	/**
	 *	The form a page has for its header or its footer, open where it is made: the answer of pageframes says the panel and the address inside it, which the place for the forms of the
	 *	site gives for the form the call names. Where the account has no such place there is nothing to open and nothing happens
	 *
	 *	@param		{string}		side					'header' or 'footer'
	 *	@param		{Element}		opener
	 */
	const openInLab = function( side, opener ) {

		if( labThere() === false || S.sheet !== 'page' || S.level < DESIGN )
			return;

		const call = S.top.find( function( node ) { return sideOfCall( node ) === side } );
		const choice = call === undefined ? 'default' : choiceOfCall( call );

		if( choice === 'none' ) {
			told( word( 'frame/lab-none', word( 'frame/'+ side ) ) );
			return;
		}

		api( 'pageframes', {}, function( status, response ) {

			const open = status === 200 ? ( ( response.sides ?? {} )[side] ?? {} ).open : undefined;

			if( open === undefined || open === null || typeof open.panel !== 'string' || Array.isArray( open.parts ) === false ) {
				told( word( 'frame/lab-gone', word( 'frame/'+ side ) ) );
				return;
			}

			const address = Nino.admin.router.href( open.panel, open.parts );

			Nino.admin.dirty.guard( [ 'builder' ], function() { window.location.hash = address } );
		} );
	};

	// A press on a button of a row: the block it is on is chosen, and what the button says is done to it
	const rowAction = function( key, id, opener ) {

		if( key === 'restore-header' || key === 'restore-footer' ) {
			restoreFrame( key.slice( 8 ) );
			return;
		}

		const at = atOf( id );

		if( at === -1 )
			return;

		if( key === 'frame-edit' ) {
			openInLab( id === '@footer' ? 'footer' : 'header', opener );
			return;
		}

		if( key === 'insert' ) {
			const index = items().findIndex( function( item ) { return keyAt( item.at ) === id } );
			const spot = points().find( function( candidate ) { return candidate.b === index + 1 } );

			if( spot !== undefined )
				openInsert( spot, opener, 'outline' );

			return;
		}

		selectBlock( id, false );
		act( at, key, opener, 'outline' );
	};

	// Roll the page in the frame to what a key names: the block, the head or the foot of the page
	const rollTo = function( key ) {

		if( S.view === null || S.view.split.frame === null )
			return;

		let win = null;
		let doc = null;

		try {
			win = S.view.split.frame.contentWindow;
			doc = S.view.split.frame.contentDocument;
		} catch( error ) {
			return;
		}

		if( win === null || win === undefined || doc === null || doc === undefined || doc.body === null )
			return;

		if( key === '@header' )
			win.scrollTo( { top : 0 } );
		else if( key === '@footer' )
			win.scrollTo( { top : doc.documentElement.scrollHeight } );
		else {

			const block = S.found === null ? undefined : S.found.blocks.find( function( candidate ) { return candidate.key === key } );
			const box = block === undefined ? null : boxOf( block.elements, win );

			if( box !== null )
				win.scrollTo( { top : Math.max( 0, box.top - 24 ) } );
		}
	};

	// Choose a block: its row is the chosen one, its bar stays on the page and, where asked, the page rolls to it
	const selectBlock = function( key, roll ) {

		S.selected = key;

		if( S.gl !== null ) {
			S.gl.tree.select( key === '' ? null : key );
			paintRail();
		}

		if( S.paintBars !== null )
			S.paintBars();

		if( roll === true )
			rollTo( key );
	};

	// What the other views are pointing at, as the outline shows it: the rows of the keys and their icons in the strip are marked, nothing is moved
	const lightOutline = function( keys ) {

		const list = keys === null ? [] : ( Array.isArray( keys ) === true ? keys : [ keys ] );

		if( S.gl === null )
			return;

		S.gl.tree.highlight( list.length > 0 ? list : null );
		S.gl.lit = list;
		paintRail();
	};

	// The strip the outline folds to: one button for each row, with the icon of its type; a press chooses the block and rolls the page to it
	const paintRail = function() {

		const gl = S.gl;

		if( gl === null )
			return;

		gl.rail.innerHTML = '';

		items().forEach( function( item ) {

			const row = rowOf( item );
			const name = item.kind === 'block' ? titleOf( item.node ) : row.label;
			const button = Nino.adminUi.iconButton( row.icon, name, function() { selectBlock( row.key, true ) }, { className : 'builder-rail-button' } );

			button.dataset.key = row.key;
			button.setAttribute( 'aria-pressed', String( row.key === S.selected ) );
			button.classList.toggle( 'is-lit', gl.lit.indexOf( row.key ) !== -1 );
			button.classList.toggle( 'is-quiet', item.kind === 'frame' );

			// What the strip is over is told to the other views, as the rows of the tree are: the pointer and the focus both
			button.addEventListener( 'pointerenter', function() { S.view.board.outline.set( row.key ) } );
			button.addEventListener( 'pointerleave', function() { S.view.board.outline.set( null ) } );
			button.addEventListener( 'focus', function() { S.view.board.outline.set( row.key ) } );
			button.addEventListener( 'blur', function() { S.view.board.outline.set( null ) } );
			gl.rail.appendChild( button );
		} );
	};

	// The outline is drawn again after every change: the tree keeps what is chosen and the focus where the ids stay, and puts the focus on the row that is new
	const paintOutline = function() {

		const gl = S.gl;

		if( gl === null )
			return;

		if( S.selected !== '' && atOf( S.selected ) === -1 )
			S.selected = '';

		gl.tree.update( outlineItems() );
		gl.tree.select( S.selected === '' ? null : S.selected );
		titled();
		paintRail();
		gl.first.hidden = firstSpot() === undefined;

		const wanted = S.refocus !== null && S.refocus.from === 'outline' ? S.refocus : null;

		if( wanted === null )
			return;

		S.refocus = null;

		// A move or a removal leaves the focus where the tree keeps it; a copy names the row and the button
		if( wanted.action === 'copy' )
			gl.tree.focus( keyAt( wanted.at ), 'copy' );
	};

	// --- the frame: bars over the blocks, the texts that are written where they stand ------------------------------

	// The colours and measures of the workbench the page in the frame is drawn with: read from its tokens where the page is marked, so that the bars are the ones of the
	// workbench in the scheme it is in
	const toneOf = function() {

		const style = wn.getComputedStyle( dc.documentElement );
		const read = function( name ) { return style.getPropertyValue( name ).trim() };

		return {
			blue : read('--editor-blue'), soft : read('--editor-blue-soft'), ground : read('--editor-bg-elevated'), ink : read('--editor-text'), line : read('--editor-border'),
			red : read('--editor-red-ink'), redsoft : read('--editor-red-soft'), shadow : read('--editor-shadow-sm'), radius : read('--editor-radius-sm'), bluehover : read('--editor-blue-hover'),
			// The two rings round a control that stands on a page: the ground of the workbench next to it and the ink of the workbench outside that - one of the two is told from the ground
			// of the page, whether the page is light or dark
			ring : '0 0 0 1px '+ read('--editor-bg-elevated')+ ', 0 0 0 2px '+ read('--editor-text')+ ', 0 1px 4px rgba(0,0,0,.3)',
		};
	};

	// What the page in the frame is given: the texts that are written where they stand have a frame of the accent colour, and where the setting fades the other blocks
	// they are drawn at four fifths of their strength - without a transition for a person who has asked for none
	const frameCss = function( tone ) {

		return '[data-nino-text],[data-nino-image]{cursor:text;outline:2px dashed transparent;outline-offset:2px}'
			+ '[data-nino-image]{cursor:pointer}'
			+ '[data-nino-text]:focus,[data-nino-image]:focus{outline-color:'+ tone.blue+ '}'
			+ '[data-nino-text][contenteditable]{outline:2px solid '+ tone.blue+ ';background:'+ tone.soft+ '}'
			+ '[data-nino-placeholder]:not([contenteditable]){opacity:.6;font-style:italic}'
			+ '[data-nino-locked]{cursor:not-allowed}'
			+ '[data-nino-carrier]:focus-visible{outline:2px solid '+ tone.blue+ ';outline-offset:2px}'
			+ '[data-nino-block]{transition:opacity .12s}'
			+ '[data-nino-dim]{opacity:'+ FADE+ '}'
			+ '@media (prefers-reduced-motion:reduce){[data-nino-block]{transition:none}}';
	};

	// The two buttons of the page that stand on it alone - the pencil at a component and the place to put a block in - are ONE button: the same milk glass, size, radius, edge, shadow and
	// icon colour - a deep blue on the light glass, whatever the workbench is -, the rules of one string that both shadows take; they differ in the icon, which the plus has a little larger, and so in the size. Where the browser has no backdrop-filter
	// the surface is more solid, so that the icon reads
	const GLASS_CSS = 'button.pen,button.insert{--glass:32px;box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-width:var(--glass);height:var(--glass);min-height:24px;margin:0;padding:0 7px;'
		+ 'border:1px solid rgba(255,255,255,.6);border-radius:12px;background:rgba(255,255,255,.8);color:rgb(29,78,216);'
		+ '-webkit-backdrop-filter:blur(12px) saturate(1.5);backdrop-filter:blur(12px) saturate(1.5);box-shadow:0 4px 16px rgba(15,23,42,.18);font:600 13px/1 system-ui,sans-serif;cursor:pointer}'
		+ 'button.pen{width:var(--glass);padding:0}button.insert{--glass:36px;width:auto}'
		+ 'button.pen svg{width:16px;height:16px}button.insert svg{width:20px;height:20px}'
		+ 'button.pen:hover,button.insert:hover{background:rgba(255,255,255,.92);border-color:rgba(255,255,255,.85)}'
		+ 'button.pen:active,button.insert:active{background:rgba(255,255,255,.98);box-shadow:0 2px 8px rgba(15,23,42,.18);transform:scale(.96)}'
		+ 'button.pen:focus-visible,button.insert:focus-visible{outline:2px solid var(--b-ink);outline-offset:2px;background:rgba(255,255,255,.92)}'
		+ '@supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){button.pen,button.insert{background:rgba(255,255,255,.95)}}';

	// The bars stand in the shadow of one element at the end of the page: nothing of the website's style reaches them and they reach nothing of its. A bar, the frame
	// of its block and the places to put a block in are shown only for the block that is on - the pointer or the focus is in it, or it is the chosen one
	const BAR_CSS = ':host{all:initial;position:absolute;top:0;left:0;width:0;height:0;z-index:2147483000}'
		+ '.bar{position:absolute;width:max-content;display:flex;flex-wrap:wrap;gap:2px;align-items:center;box-sizing:border-box;max-width:calc(100vw - 16px);padding:3px;border:1px solid var(--b-line);border-radius:var(--b-radius);background:var(--b-ground);color:var(--b-ink);font:600 13px/1.2 system-ui,sans-serif;box-shadow:var(--b-ring);opacity:0;visibility:hidden;transition:opacity .12s,visibility 0s .12s}'
		+ '.bar[data-on],.bar:focus-within,button.insert[data-on],button.insert:focus-visible{opacity:1;visibility:visible;transition-delay:0s}'
		+ '.name{flex:1 1 auto;min-width:0;padding:0 6px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
		+ 'button{box-sizing:border-box;display:inline-flex;align-items:center;justify-content:center;gap:4px;min-width:28px;min-height:28px;margin:0;padding:0 6px;border:1px solid transparent;border-radius:var(--b-radius);background:transparent;color:inherit;font:600 13px/1 system-ui,sans-serif;cursor:pointer}'
		+ 'button:hover{background:var(--b-soft);background:color-mix(in srgb,var(--b-blue) 16%,var(--b-ground))}button:focus-visible{outline:2px solid var(--b-ink);outline-offset:1px}button:disabled{opacity:.5;cursor:default}'
		+ 'button.danger{color:var(--b-red)}button.danger:hover{background:var(--b-redsoft)}'
		+ 'span.variant{position:relative;display:inline-flex}'
		+ 'button.variant-trigger{max-width:170px;border-color:var(--b-line);background:var(--b-ground)}'
		+ 'button.variant-trigger[aria-expanded=true]{background:var(--b-soft)}'
		+ '.variant-menu{display:none;position:absolute;top:calc(100% + 2px);right:0;z-index:1;flex-direction:column;gap:1px;min-width:100%;width:max-content;max-width:calc(100vw - 32px);padding:2px;border:1px solid var(--b-line);border-radius:var(--b-radius);background:var(--b-ground);box-shadow:var(--b-shadow)}'
		+ '.variant-menu[data-open]{display:flex}'
		+ '.variant-menu button{justify-content:flex-start;width:100%;white-space:nowrap}'
		+ '.variant-menu button[aria-checked=true]{background:var(--b-soft);font-weight:600}'
		+ 'svg{flex:none;width:14px;height:14px}'
		+ '.ident{flex:0 1 auto;min-width:28px;max-width:16em;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}'
		+ 'input.ident{box-sizing:border-box;width:12em;min-height:28px;padding:0 6px;border:1px solid var(--b-blue);border-radius:var(--b-radius);background:var(--b-ground);color:var(--b-ink);font:600 13px/1 system-ui,sans-serif;text-overflow:clip;overflow:visible}'
		+ 'input.ident[aria-invalid=true]{border-color:var(--b-red)}input.ident:focus-visible{outline:2px solid var(--b-ink);outline-offset:1px}'
		+ 'span.note{flex:1 0 100%;padding:0 6px 2px;color:var(--b-red);font-weight:600;white-space:normal}'
		+ '.frame{position:absolute;display:none;pointer-events:none;box-sizing:border-box;border:2px solid var(--b-blue);border-radius:3px}'
		+ '.frame[data-on]{display:block}'
		+ 'button.insert{position:absolute;max-width:calc(100vw - 16px);white-space:nowrap;opacity:0;visibility:hidden;transition:opacity .12s,visibility 0s .12s,background-color .12s,border-color .12s,box-shadow .12s}'
		+ GLASS_CSS
		+ '@media (prefers-reduced-motion:reduce){.bar,button.insert{transition:none}}';

	// The pencil stands in a shadow of its own, in the window of the page: it is moved in the page to stand next to the component the keyboard is on, so that the Tab key reaches it
	// next to the component, and that place may lie in a box of the page that is positioned
	const PEN_CSS = ':host{all:initial;position:fixed;top:0;left:0;width:0;height:0;z-index:2147483000}'
		+ 'button.pen{position:fixed;opacity:0;visibility:hidden;transition:opacity .12s,visibility 0s .12s,background-color .12s,border-color .12s,box-shadow .12s}'
		+ 'button.pen[data-on],button.pen:focus-visible{opacity:1;visibility:visible;transition-delay:0s}'
		+ GLASS_CSS
		+ '.mark{display:none;position:fixed;box-sizing:border-box;margin:0;pointer-events:none;border:1px solid var(--b-blue);border-radius:0;box-shadow:inset 0 0 0 1px var(--b-ground)}'
		+ '.mark.chosen{border-width:2px;border-style:solid;opacity:1}'
		+ '.mark.hovered{border-width:1px;border-style:solid;opacity:.6}'
		+ 'button.pen.loop{visibility:visible;pointer-events:none}button.pen.loop:focus-visible{opacity:1;pointer-events:auto}'
		+ 'svg{flex:none;width:14px;height:14px}'
		+ '@media (prefers-reduced-motion:reduce){button.pen{transition:none}}';

	/**
	 *	The blocks and the texts of the page in the frame, from the comments the trace of the drawing writes: a block is the elements between the comment
	 *	that opens a call of the top level of this template and the one that ends it, a text is the element that holds a value between the comments of its source
	 *
	 *	@return		{Object}									{ blocks : [ { at, elements } ], texts : [ { element, path, written } ], all : [ { path, elements } ] }
	 */
	const traced = function( doc ) {

		const found = { blocks : [], texts : [], all : [] };
		const prefix = S.template+ ':';
		const walker = doc.createTreeWalker( doc.body, 128 );
		const open = [];
		const values = [];
		let comment = walker.nextNode();

		while( comment !== null ) {

			const data = comment.data;

			if( data.indexOf('nino:n ') === 0 ) {

				const path = data.slice( 7 );

				open.push( { path : path, start : comment } );
			}
			else if( data === '/nino:n' ) {

				const closed = open.pop();

				if( closed !== undefined && closed.path.indexOf( prefix ) === 0 && /^\d+(?:\.\d+)*$/.test( closed.path.slice( prefix.length ) ) === true ) {

					const elements = [];
					const where = closed.path.slice( prefix.length );

					for( let sibling = closed.start.nextSibling; sibling !== null && sibling !== comment; sibling = sibling.nextSibling )
						if( sibling.nodeType === 1 )
							elements.push( sibling );

					found.all.push( { path : where, elements : elements, holder : closed.start.parentNode } );

					if( /^\d+$/.test( where ) === true )
						found.blocks.push( { at : Number( where ), elements : elements } );
				}
			}
			else if( data.indexOf('nino:s ') === 0 ) {
				values.push( { start : comment, written : data.slice( 7 ), path : open.length > 0 ? open[open.length - 1].path : '' } );
			}
			else if( data === '/nino:s' ) {

				const value = values.pop();

				if( value !== undefined && value.path.indexOf( prefix ) === 0 && value.start.parentNode !== null && value.start.parentNode.nodeType === 1 && value.start.parentNode !== doc.body )
					found.texts.push( { element : value.start.parentNode, path : value.path.slice( prefix.length ), written : value.written } );
			}

			comment = walker.nextNode();
		}

		return found;
	};

	// Whether a text is one this panel writes: the page has a place for it in its namespace (or a fixed text), and it is the one that is open
	const entryOf = function( text ) {

		return S.sources.find( function( entry ) { return entry.path === text.path && entry.written === text.written && entry.kind !== 'image' && entry.kind !== 'link' } ) ?? null;
	};

	// The words of a text that is written: the trace comments the drawing puts round a value are no part of it
	const stripped = function( html ) {
		return String( html ).replace( /<!--[\s\S]*?-->/g, '' );
	};

	/**
	 *	Settle a text that was written: the value the element showed at the start is no change, any other is the text of the key in the language of the view
	 *
	 *	@param		{Object}		entry					The source of the page
	 *	@param		{string}		path					Where the call is in the tree
	 *	@param		{boolean}		[reload]			Whether the page in the frame is drawn again: it is where it does not show what was typed
	 *
	 *	@return		{boolean}									Whether it was a change
	 */
	const settle = function( entry, path, value, initial, reload ) {

		if( value === initial )
			return false;

		if( entry.kind === 'fixed' ) {

			const node = nodeAt( path );

			if( node === null || node.a === undefined || node.a.text === value )
				return false;

			change( function() { nodeAt( path ).a.text = value }, reload === true );

			return true;
		}

		// A text that is emptied is drawn as the website would draw it, which the page in the frame is asked for; any other stands there as it was typed
		change( function() {
			S.texts[entry.key] = Object.assign( {}, S.texts[entry.key] ?? {}, { [S.locale] : value } );
		}, reload === true || value.trim() === '' );

		return true;
	};

	// What the element holds as a text: its markup where the key's format has some, else its words; a fixed text is one line
	const valueOf = function( target, entry ) {

		const rich = entry.kind === 'text' && entry.format !== 'plain';
		let value = rich === true ? stripped( target.innerHTML ) : target.textContent;

		if( entry.kind === 'fixed' )
			value = value.replace( /\s+/g, ' ' ).trim();
		else if( rich === true )
			value = value.replace( /(<br\s*\/?>)+$/i, '' );

		return value;
	};

	const endEdit = function( keep ) {

		const editing = S.editing;

		if( editing === null )
			return;

		S.editing = null;

		const target = editing.element;

		target.removeAttribute('contenteditable');
		target.removeEventListener( 'keydown', editing.keys );
		target.removeEventListener( 'blur', editing.blur );
		target.removeEventListener( 'paste', editing.paste );
		target.removeEventListener( 'beforeinput', editing.limit );

		const value = keep === false ? editing.initial : valueOf( target, editing.entry );

		// What stood there is back where the text is not changed - the words of another language, shown for a text that has none, among them
		if( settle( editing.entry, editing.path, value, editing.initial ) === false )
			target.innerHTML = editing.was;
		else
			target.removeAttribute('data-nino-placeholder');
	};

	/**
	 *	Write a text where it stands: the element of the frame is made editable and what is typed is the new text of the key in the language of the view. Enter,
	 *	Tab and Escape end it (Enter in a text of lines or blocks is a line) and what was typed stays - the step of Undo takes it back
	 *
	 *	@param		{Object}		text					{ element, path, written }
	 *	@param		{Object}		entry					The source of the page this text is
	 */
	const beginEdit = function( text, entry ) {

		endEdit( true );

		const target = text.element;
		const rich = entry.kind === 'text' && entry.format !== 'plain';
		const lines = rich === true && ( entry.format === 'lines' || entry.format === 'blocks' );
		const empty = entry.kind === 'text' && textOf( entry.key ).trim() === '';
		const editing = { element : target, entry : entry, path : text.path, was : target.innerHTML, initial : empty === true ? '' : valueOf( target, entry ), keys : null, blur : null, paste : null, limit : null };

		if( empty === true )
			target.textContent = '';

		editing.keys = function( event ) {

			// Escape leaves the text as a click beside it does: what was typed stays, and the step of Undo takes it back
			if( event.key === 'Escape' ) {
				event.preventDefault();
				endEdit( true );
				target.focus();
				return;
			}

			if( event.key === 'Tab' || ( event.key === 'Enter' && ( lines === false || event.ctrlKey === true ) ) ) {

				if( event.key === 'Enter' )
					event.preventDefault();

				endEdit( true );
				return;
			}

			if( event.key === 'Enter' && entry.format === 'lines' ) {
				event.preventDefault();
				target.ownerDocument.execCommand( 'insertLineBreak' );
			}

			// What is typed in a text is no shortcut of the page
			event.stopPropagation();
		};

		editing.blur = function() { endEdit( true ) };

		// A text has its length: what would go beyond it is not typed, and the line says why
		editing.limit = function( event ) {

			if( event.inputType !== undefined && event.inputType.indexOf('insert') === 0 && target.textContent.length + String( event.data ?? '' ).length > MAX_TEXT ) {
				event.preventDefault();

				if( S.view !== null )
					S.view.bar.line.fail( word( 'msg/too-long', MAX_TEXT ) );
			}
		};

		// Pasted text is text, and no longer than a text may be: the markup of what was copied is not the person's
		editing.paste = function( event ) {

			event.preventDefault();

			const given = String( ( event.clipboardData ?? wn.clipboardData ).getData('text/plain') );
			const room = Math.max( 0, MAX_TEXT - target.textContent.length );

			if( given.length > room && S.view !== null )
				S.view.bar.line.fail( word( 'msg/too-long', MAX_TEXT ) );

			target.ownerDocument.execCommand( 'insertText', false, given.slice( 0, room ) );
		};

		target.addEventListener( 'keydown', editing.keys );
		target.addEventListener( 'blur', editing.blur );
		target.addEventListener( 'paste', editing.paste );
		target.addEventListener( 'beforeinput', editing.limit );
		target.setAttribute( 'contenteditable', rich === true ? 'true' : 'plaintext-only' );

		// A browser that does not know plaintext-only takes the text as it is, which the key's own format cleans at the server
		if( rich === false && target.contentEditable !== 'plaintext-only' )
			target.setAttribute( 'contenteditable', 'true' );

		S.editing = editing;
		target.focus();

		const range = target.ownerDocument.createRange();
		const selection = target.ownerDocument.defaultView.getSelection();

		range.selectNodeContents( target );
		range.collapse( false );
		selection.removeAllRanges();
		selection.addRange( range );
	};

	// The boxes of an element as the page draws them: its own border box, and - where it has none because it is drawn as its children are (display: contents) - the boxes of those
	const rectsOf = function( element ) {

		const box = element.getBoundingClientRect();

		if( box.width === 0 && box.height === 0 )
			return element.children !== undefined && element.children.length > 0 ? Array.from( element.children ).reduce( function( list, child ) { return list.concat( rectsOf( child ) ) }, [] ) : [];

		return [ box ];
	};

	// The union of the border boxes of the elements of a block or a component, in the coordinates of the page
	const boxOf = function( elements, win ) {

		let top = Infinity;
		let left = Infinity;
		let right = -Infinity;
		let bottom = -Infinity;

		elements.forEach( function( element ) {

			rectsOf( element ).forEach( function( box ) {

				top = Math.min( top, box.top );
				left = Math.min( left, box.left );
				right = Math.max( right, box.right );
				bottom = Math.max( bottom, box.bottom );
			} );
		} );

		return top === Infinity ? null : { top : top + win.scrollY, left : left + win.scrollX, width : right - left, height : bottom - top };
	};

	// Which block is on: the one the pointer is in, else the one the focus is in - a text, a picture, a bar -, and where neither is in a block the chosen one stays on.
	// `current` is what the pointer or the focus is in: the block the other blocks are measured against
	const activeOf = function() {

		const current = S.hot !== '' ? S.hot : S.focus;

		return { current : current, active : current !== '' ? current : S.selected };
	};

	/**
	 *	What a block shows, by the setting "dim": its bar and the places for a block beside it are drawn for the block that is on; the setting "frame" (the default) draws a
	 *	frame of the accent colour round that block and leaves the others as they are; the setting "fade" leaves it without a frame and draws the other blocks at four fifths
	 *	of their strength while the pointer or the focus is in one
	 *
	 *	@param		{string}		mode					'frame' or 'fade'
	 *	@param		{string}		key
	 *	@param		{Object}		now						activeOf()
	 *
	 *	@return		{Object}									{ bar, frame, dim }
	 */
	const lookOf = function( mode, key, now ) {
		return { bar : key === now.active, frame : key === now.active && mode !== 'fade', dim : mode === 'fade' && now.current !== '' && key !== now.current };
	};

	/**
	 *	What the account may open at a component of the page, and how it is named: its properties in the lightbox - the one form of them in the Builder. The pencil on a
	 *	component is drawn from this and opens what open() does; an account that may only write the content is given a pencil where the lightbox has the source to read or
	 *	a content to write, and none where it has nothing to show it
	 *
	 *	@param		{string}		path					The position of the component in the tree of the page, 'a.b.c'
	 *	@param		{Object}		node					The call
	 *
	 *	@return		{Object|null}							{ name, source, open( opener ) } or null where there is nothing to open
	 */
	const penOf = function( path, node ) {

		if( node.n === undefined || S.schemas[node.n] === undefined || /^\d+\.\d+/.test( path ) === false )
			return null;

		const parts = path.split('.');
		const at = Number( parts[0] );
		const block = S.top[at];

		if( block === undefined || kindOf( block ) !== 'block' || idOf( block ) === '' )
			return null;

		const rel = parts.slice( 1 ).join('.');
		const had = S.box;

		S.box = { block : idOf( block ) };

		const has = hasProperties( rel );

		S.box = had;

		if( has === false )
			return null;

		const schema = S.schemas[node.n];
		const own = Nino.content.getText( '/_admin/builder/kind/'+ node.n );

		return {
			name	: word( 'label/edit-component', own !== '' ? own : localized( schema.label ) ),
			source	: schema.source !== 'none' || schema.loop === true,
			open	: function( opener ) { openProperties( at, rel, opener, function() { penBack( path ) } ) },
		};
	};

	// The properties of a section, for its bar: the same lightbox as a component has, opened on the root of the block - null where the account has nothing to open or the block has no id
	const sectionPen = function( at ) {

		const root = S.top[at];

		if( root === undefined || kindOf( root ) !== 'block' || idOf( root ) === '' || S.schemas[root.n] === undefined )
			return null;

		const had = S.box;

		S.box = { block : idOf( root ) };

		const has = hasProperties( 'root' );

		S.box = had;

		if( has === false )
			return null;

		return { name : word( 'label/edit-section', idOf( root ) ), open : function( opener ) { openProperties( at, 'root', opener ) } };
	};

	// Why the id of a section cannot be changed in its bar, '' where it can - the word of the reason: the one who may only write the content does not design the page; the id of a frame of
	// the site and the id of the root of a block of the library are the ones the rest of the site names the block by; a block with a locked piece is not changed
	const identWhy = function( node ) {

		if( S.sheet === 'block' )
			return 'block';

		if( S.level < DESIGN )
			return 'content';

		return free( node ) === false ? 'locked' : '';
	};

	// What is wrong with an id for the section at an index: 'form' - lower case letters, digits and single hyphens, a letter first -, 'long', or 'taken' - an id of another call of the page,
	// one the saved page has, or one that a key or a picture place of the page has for a scope; the inner ids are made from it by the rule of a copy and each of them is held to the same
	const identProblem = function( at, now ) {

		const block = S.top[at];

		if( block === undefined || kindOf( block ) !== 'block' || idOf( block ) === '' )
			return 'form';

		if( /^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/.test( now ) === false )
			return 'form';

		if( now.length > MAX_ID )
			return 'long';

		const own = idsOf( [ block ], new Set() );
		const others = idsOf( S.top.filter( function( node, index ) { return index !== at } ), new Set() );
		const map = {};
		const copy = copied( block, idOf( block ), now, map );
		const made = Object.keys( map ).map( function( was ) { return map[was] } );

		if( idsOf( [ copy ], new Set() ).size !== Object.keys( map ).length || made.some( function( id ) { return id.length > MAX_ID } ) === true )
			return 'long';

		return made.some( function( id ) { return others.has( id ) === true || ( own.has( id ) === false && isFree( id, others ) === false ) } ) === true ? 'taken' : '';
	};

	// The ids a block has before it is renamed: its own and those of the parts inside it that are named after it
	const identIds = function( at ) {

		const ids = {};
		const walk = function( node ) {

			if( node.n === undefined )
				return;

			const name = S.known[node.n] !== undefined ? S.known[node.n].id : '';

			if( name !== '' && node.a !== undefined && typeof node.a[name] === 'string' && node.a[name] !== '' )
				ids[node.a[name]] = true;

			if( Array.isArray( node.c ) === true )
				node.c.forEach( walk );
		};

		if( S.top[at] !== undefined )
			walk( S.top[at] );

		return Object.keys( ids );
	};

	// What the change of an id says: how many jump marks of this page went with it, and - asked of the server, which looks through the templates of the other pages - how many links of other
	// pages still point at the old id, and on which pages. Nothing is refused: it is a hint
	const announceLinks = function( old, now, ids, moved ) {

		const say = function( others ) {

			const lines = [];

			if( moved > 0 )
				lines.push( moved === 1 ? word( 'ident/relinked-one', '#'+ now ) : word( 'ident/relinked', String( moved ), '#'+ now ) );

			if( others !== null && others.links > 0 ) {

				const names = others.pages.slice( 0, 3 ).map( function( page ) { return page.name } ).join(', ');

				const where = names+ ( others.pages.length > 3 ? ' '+ word( 'ident/others-more', String( others.pages.length - 3 ) ) : '' );

				lines.push( others.links === 1 ? word( 'ident/others-one', '#'+ old, where ) : word( 'ident/others', String( others.links ), '#'+ old, where ) );
			}

			if( lines.length > 0 && S.view !== null )
				S.view.bar.line.idle( lines.join(' ') );
		};

		// Only a page has other pages that link to it: the sheet of a block or of a frame has none
		if( S.sheet !== 'page' ) {
			say( null );
			return;
		}

		api( 'anchorlinks', { ids : ids }, function( status, response ) {
			say( status === 200 && Array.isArray( ( response ?? {} ).pages ) === true ? response : null );
		} );
	};

	// The jump marks of the page that point at an id that is renamed: the value of an attribute, or the text of a key of the page, that is just #old is #new; how many there are is answered
	const relink = function( map ) {

		const links = {};
		const to = function( value ) { return typeof value === 'string' && value.charAt(0) === '#' && Object.prototype.hasOwnProperty.call( map, value.slice( 1 ) ) === true && map[value.slice( 1 )] !== value.slice( 1 ) ? '#'+ map[value.slice( 1 )] : null };
		const walk = function( node ) {

			if( node.n === undefined )
				return;

			Object.keys( node.a ?? {} ).forEach( function( name ) {

				const next = to( node.a[name] );

				if( next !== null ) {
					node.a[name] = next;
					links[ 'a:'+ Object.keys( links ).length ] = true;
				}
			} );

			if( Array.isArray( node.c ) === true )
				node.c.forEach( walk );
		};

		S.top.forEach( walk );

		Object.keys( S.texts ).forEach( function( key ) {

			if( key.split('/')[2] !== S.template )
				return;

			let hit = false;

			Object.keys( S.texts[key] ?? {} ).forEach( function( locale ) {

				const next = to( S.texts[key][locale] );

				if( next !== null ) {
					S.texts[key][locale] = next;
					hit = true;
				}
			} );

			if( hit === true )
				links[ 't:'+ key ] = true;
		} );

		return Object.keys( links ).length;
	};

	/**
	 *	Change the id of a section: the block is made again under the new ids by the rule of a copy - the words of each of its ids put under the new ones - and takes the place of the old one,
	 *	in ONE step that an undo takes back. The anchor of the section on the page is its id: the links that name the old one - #old - are not looked for
	 *
	 *	@param		{number}		at						The index of the block
	 *	@param		{string}		now						The new id
	 *
	 *	@return		{string}									'' where it was done, else why not: form, long, taken, locked
	 */
	const renameBlock = function( at, now ) {

		const block = S.top[at];

		if( block === undefined || kindOf( block ) !== 'block' || identWhy( block ) !== '' )
			return 'locked';

		const root = idOf( block );

		if( now === root )
			return '';

		const problem = identProblem( at, now );

		if( problem !== '' )
			return problem;

		const map = {};
		const copy = copied( block, root, now, map );
		const was = keyAt( at );
		let moved = 0;

		change( function() {

			S.top[at] = copy;

			if( S.inserted[root] !== undefined ) {
				S.inserted[now] = S.inserted[root];
				delete S.inserted[root];
			}

			if( S.named[root] !== undefined ) {
				S.named[now] = S.named[root];
				delete S.named[root];
			}

			Object.keys( S.texts ).forEach( function( key ) {

				const parts = key.split('/');

				if( parts.length === 5 && parts[2] === S.template && map[parts[3]] !== undefined )
					S.texts[ '/template/'+ S.template+ '/'+ map[parts[3]]+ '/'+ parts[4] ] = clone( S.texts[key] );
			} );

			Object.keys( S.pictures ).forEach( function( key ) {

				const parts = key.split('/');

				if( parts.length === 5 && parts[2] === S.template && map[parts[3]] !== undefined ) {
					S.pictures[ '/template/'+ S.template+ '/'+ map[parts[3]]+ '/'+ parts[4] ] = S.pictures[key];
					delete S.pictures[key];
				}
			} );

			S.slots.forEach( function( uri ) {

				const parts = uri.split('/');

				if( parts.length === 5 && parts[2] === S.template && map[parts[3]] !== undefined )
					S.copies[ '/template/'+ S.template+ '/'+ map[parts[3]]+ '/'+ parts[4] ] = uri;
			} );

			// The jump marks of this page that pointed at an id that goes - href="#old" in a component, or a text that is just "#old" - point at the new one, in the same step of Undo
			moved = relink( map );
		} );

		S.relinked = moved;

		if( S.selected === was )
			S.selected = keyAt( at );

		return '';
	};

	// The pencil gets the focus back where the page is drawn again after the lightbox: the page in the frame is a new one by then, or about to be
	const penBack = function( path ) {

		S.penBack = path;

		if( S.stale === false && S.penFocus !== null ) {
			S.penBack = '';
			S.penFocus( path );
		}
	};

	// Where the pencil stands for the box of a component, in the coordinates of the window - the box and the window in those of the page: always INSIDE the box, in its top corner on the
	// right, inside the border of its frame; never outside it and never at another corner. Where the component is scrolled up past the top of the window the pencil keeps to the top
	// of what is in sight (and never below the foot of the box); where it reaches beyond the window at the right it keeps to the edge of the window. A component that is smaller than the
	// pencil has it aligned at its top right corner, covering the component rather than standing outside it
	const PEN_INSET = 2;

	// The size of the pencil in the page, as GLASS_CSS draws it
	const PEN_SIZE = 32;

	const penSpot = function( box, size, view ) {

		const right = box.left + box.width;
		const bottom = box.top + box.height;

		// Two pixels in from the border; a component that has no room for that - it is hardly larger than the pencil - has the pencil flush at its corner
		const across = box.width >= size + 2 * PEN_INSET ? PEN_INSET : 0;
		const down = box.height >= size + 2 * PEN_INSET ? PEN_INSET : 0;
		const first = box.top + down;
		const top = Math.min( Math.max( first, view.top ), Math.max( first, bottom - size - down ) );
		const left = Math.min( right, view.left + view.width ) - size - across;

		return { top : top - view.top, left : left - view.left };
	};

	// What is drawn for the component the pointer is over and the one that is chosen: the pencil is for the first and, where the pointer is over none, for the second; each has its mark, the
	// chosen one in a line that is drawn through and the other in a quiet one - and where they are one component, there is the one mark, the chosen one's
	const aimFor = function( hovered, chosen ) {

		const same = hovered !== null && chosen !== null && hovered.entry.path === chosen.entry.path;

		return { pen : hovered ?? chosen, marks : { chosen : chosen, hovered : same === true ? null : hovered } };
	};

	// The place of the button at a seam between two sections, from the boxes of the section above and of the one below - null for a side where there is none -: its middle on the edge, on the
	// middle of the edge between two, and held in only by the top and the foot of the page. It depends on the boxes and on nothing that is on: it is the same whichever section the pointer is over
	const seamAt = function( above, below, size, page ) {

		const edge = above !== null && below !== null ? ( above.top + above.height + below.top ) / 2 : ( above !== null ? above.top + above.height : ( below !== null ? below.top : 0 ) );

		return { top : Math.min( Math.max( edge - size.height / 2, 0 ), Math.max( 0, page.height - size.height ) ), left : Math.max( 0, ( page.width - size.width ) / 2 ) };
	};

	// The frame of a component: its border box and nothing more, in the coordinates of the window
	const markBox = function( box, view ) {
		return { top : box.top - view.top, left : box.left - view.left, width : box.width, height : box.height };
	};

	// The element of a component that the Tab key stops at: the text that is written where it stands, the picture that is exchanged, else its first element - which is given
	// a stop of its own where it has none. A loop has no element to stop at: its pencil is a stop of its own (loopStopsOf), the pointer never aims at it (pickAim takes the
	// innermost component), and the lightbox of what stands in it and of the container that holds it has a button for its lightbox (reachRows)
	const carrierOf = function( found, entry ) {

		if( entry.loop === true || entry.elements.length === 0 )
			return null;

		const text = found.texts.find( function( candidate ) { return candidate.path === entry.path && candidate.element.hasAttribute('data-nino-text') === true } );

		if( text !== undefined )
			return text.element;

		const image = entry.elements.find( function( element ) { return element.hasAttribute('data-nino-image') === true } );

		return image ?? entry.elements[0];
	};

	// The element the one pencil stands behind for the Tab key, null where it stands inside the carrier: after a text or a picture, which hold nothing else - and after the link or
	// the button that holds the carrier, as a pencil in a link would be a part of it, taken by its click and read with it
	const seatAfter = function( carrier ) {

		const holding = carrier.closest === undefined ? null : carrier.closest('a, button');

		if( holding !== null )
			return holding;

		return carrier.hasAttribute('data-nino-text') === true || carrier.hasAttribute('data-nino-image') === true ? carrier : null;
	};

	// Where the one pencil stands in the page: after the element of seatAfter, else as the last thing in a component that holds others - so that the components inside keep the places the page counts them at
	const seatOf = function( carrier ) {
		return seatAfter( carrier ) !== null ? 'after' : 'inside';
	};

	// Whether the carrier is a stop of the Tab key already: a text that is written and a picture that is exchanged are
	const isStop = function( carrier ) {
		return carrier.hasAttribute('data-nino-text') === true || carrier.hasAttribute('data-nino-image') === true;
	};

	// The elements that are given a stop of the Tab key: of every component that has a pencil, the one it stands next to - those that are stops already (a text, a picture) are none
	const stopsOf = function( found, entries, hasPen ) {

		const out = [];

		entries.forEach( function( entry ) {

			const carrier = carrierOf( found, entry );

			if( carrier !== null && hasPen( entry ) === true && isStop( carrier ) === false && out.indexOf( carrier ) === -1 )
				out.push( carrier );
		} );

		return out;
	};

	// The loops that have a stop of the Tab key of their own, with a pencil: a loop that has repetitions has the pencil in front of the first, one that has none - an empty
	// source - at the end of the element that holds it
	const loopStopsOf = function( entries, hasPen ) {
		return entries.filter( function( entry ) { return entry.loop === true && ( entry.elements.length > 0 || entry.holder !== undefined && entry.holder !== null ) && hasPen( entry ) === true } );
	};

	// The elements a loop is drawn at: its repetitions, or the element that holds it where it shows none
	const shownOf = function( entry ) {
		return entry.elements.length > 0 ? entry.elements : ( entry.holder === undefined || entry.holder === null ? [] : [ entry.holder ] );
	};

	// The Tab key stops once in a block: at the one component of it that was on last, and the arrows go from one component of the block to the next. The member that an arrow
	// key at a member of a list of members of a block leads to, -1 where it leads nowhere
	const roveTo = function( count, at, key ) {

		if( count === 0 )
			return -1;

		const to = { ArrowRight : at + 1, ArrowDown : at + 1, ArrowLeft : at - 1, ArrowUp : at - 1, Home : 0, End : count - 1 }[key];

		return to === undefined || to < 0 || to >= count ? -1 : to;
	};

	// The member of a list that a key leads to where some members are off: the one the key names, else the next that can have the focus - walking on the way the key goes, round the list - and -1 where none can
	const stepOver = function( off, to, key ) {

		const step = key === 'ArrowUp' || key === 'End' ? -1 : 1;
		let target = ( to + off.length ) % off.length;

		for( let tried = 0; off[target] === true && tried < off.length; tried++ )
			target = ( target + step + off.length ) % off.length;

		return off[target] === true ? -1 : target;
	};

	/**
	 *	Hang a bar on each block of the frame: its name and the things that can be done to it, in an element that has a shadow of its own. The bar, the frame of the block
	 *	and the places to put a block in next to it are drawn for the block that is on, and the pencil for the component under the pointer
	 *
	 */
	const bars = function( frame, blocks, behind ) {

		const doc = frame.contentDocument;
		const win = frame.contentWindow;
		const spots = points();
		const tone = toneOf();
		const host = doc.createElement('nino-builder-bars');
		const shadow = host.attachShadow( { mode : 'open' } );
		const style = doc.createElement('style');
		const placed = [];
		const pics = [];
		const fade = S.dim === 'fade';

		// On a page that is laid out as wide as a tablet the words of the bar are written out, on a phone they are the icons, with their names
		const wide = win.innerWidth >= 768;

		style.textContent = BAR_CSS;
		shadow.appendChild( style );
		S.pickers = S.pickers.filter( function( set ) { return set.keep === true } );
		Object.keys( tone ).forEach( function( name ) { host.style.setProperty( '--b-'+ name, tone[name] ) } );
		host.setAttribute( 'role', 'region' );
		host.setAttribute( 'aria-label', word('label/bars') );
		S.host = host;

		const glyph = function( name ) {
			return Nino.adminUi.icon( name, { size : 14 } );
		};

		// A button of the bar: an icon, and where there is room the word of the thing it does
		const tool = function( icon, text, name, className ) {

			const button = doc.createElement('button');

			button.type = 'button';
			button.className = className ?? '';
			button.title = name;
			button.setAttribute( 'aria-label', name );
			button.appendChild( glyph( icon ) );

			if( text !== '' )
				button.appendChild( doc.createTextNode( text ) );

			return button;
		};

		// The button that puts a block in at a place: the words are written out where there is room for them and where a phone has to have them
		const pill = function( text, name, press, icon ) {

			const button = tool( icon ?? ACTION_ICONS.insert, text, name, 'insert' );

			button.addEventListener( 'click', function() { press( button ) } );

			return button;
		};
		const pillOf = function( spot ) {

			const button = pill( '', word( spot.after === null && spot.before !== null ? 'label/insert-before' : 'label/insert-after', spot.name ), function( opener ) { openInsert( spot, opener, 'frame' ) } );

			button.dataset.insert = String( spot.b );

			return button;
		};

		// What the id of a section is in its bar: a button with the id on it, which a press turns into a field in the same place - Enter and leaving the field take it, Escape leaves it as
		// it was, and what is wrong with it is said at the field. For an account that may not design, and where the id is the page's or the block's own, it is the id and why it stays
		const identOf = function( node, block ) {

			const id = idOf( node );
			const why = identWhy( node ) === '' ? '' : word( 'ident/why-'+ identWhy( node ) );
			const holder = doc.createElement('span');
			const note = doc.createElement('span');
			const button = doc.createElement('button');

			holder.className = 'ident-holder';
			holder.style.display = 'contents';
			note.className = 'note';
			note.setAttribute( 'role', 'alert' );
			note.hidden = true;
			button.type = 'button';
			button.className = 'ident';
			button.dataset.action = 'ident';
			button.dataset.at = String( block.at );
			button.textContent = id === '' ? titleOf( node ) : id;

			if( why !== '' ) {

				button.setAttribute( 'aria-disabled', 'true' );
				button.title = why;
				button.setAttribute( 'aria-label', word( 'ident/fixed-of', id )+ ' '+ why );
				holder.appendChild( button );

				return holder;
			}

			button.title = word( 'ident/change-of', id );
			button.setAttribute( 'aria-label', word( 'ident/change-of', id ) );
			holder.appendChild( button );
			holder.appendChild( note );

			button.addEventListener( 'click', function() {

				if( S.stale === true || S.editing !== null )
					return;

				const input = doc.createElement('input');
				let ended = false;

				input.type = 'text';
				input.className = 'ident';
				input.value = id;
				input.maxLength = MAX_ID;
				input.spellcheck = false;
				input.setAttribute( 'aria-label', word( 'ident/field-of', id ) );
				input.dataset.at = String( block.at );
				button.replaceWith( input );
				S.place?.();
				input.focus();
				input.select();

				const end = function() {

					if( ended === true )
						return;

					ended = true;
					note.hidden = true;
					input.replaceWith( button );
					S.place?.();
				};
				const take = function( leaving ) {

					if( ended === true )
						return;

					const value = input.value.trim();
					const problem = value === id ? '' : identProblem( block.at, value );

					if( problem !== '' ) {

						input.setAttribute( 'aria-invalid', 'true' );
						note.textContent = word( 'ident/'+ problem );
						note.hidden = false;
						S.place?.();

						if( leaving !== true )
							input.focus();

						return;
					}

					end();

					if( value !== id ) {
						S.refocus = { at : block.at, action : 'ident', from : 'frame' };
						S.relinked = 0;

						const wasIds = identIds( block.at );

						if( renameBlock( block.at, value ) === '' )
							announceLinks( id, value, wasIds, S.relinked );
					}
					else
						button.focus();
				};

				input.addEventListener( 'input', function() {
					input.removeAttribute('aria-invalid');
					note.hidden = true;
					S.place?.();
				} );
				input.addEventListener( 'keydown', function( event ) {

					if( event.key === 'Enter' ) {
						event.preventDefault();
						take( false );
					}
					else if( event.key === 'Escape' ) {
						event.preventDefault();
						event.stopPropagation();
						end();
						button.focus();
					}
				} );
				input.addEventListener( 'blur', function() { take( true ) } );
			} );

			return holder;
		};

		// The pencil of a section - its properties - and a button for each row of it, for the rows whose columns fill them to the edge: the pointer never comes to the row itself there. Both
		// stand in the bar, a press away and no menu; the button of a row shows the row in the page as the pointer does
		const sectionTools = function( node, block ) {

			const list = [];
			const open = sectionPen( block.at );

			if( open !== null ) {

				const pencil = tool( 'pencil', '', open.name, '' );

				pencil.dataset.action = 'properties';
				pencil.dataset.at = String( block.at );
				pencil.addEventListener( 'click', function() { if( S.stale === false && S.editing === null ) open.open( pencil ) } );
				list.push( pencil );
			}

			( node.c ?? [] ).forEach( function( inner, at ) {

				const path = block.at+ '.'+ at;
				const found = inner.n === 'section-row' && list.filter( function( one ) { return one.dataset.action === 'row' } ).length < ROW_BUTTONS ? penOf( path, inner ) : null;

				if( found === null )
					return;

				const number = list.filter( function( one ) { return one.dataset.action === 'row' } ).length + 1;
				const button = tool( 'pencil', wide === true ? String( number ) : '', word( 'label/edit-row', String( number ) ), '' );
				const show = function( on ) {

					const entry = on === true ? aims().find( function( candidate ) { return candidate.path === path } ) : undefined;

					hovered = entry === undefined ? null : { entry : entry, pen : found, key : keyAt( block.at ) };
					placePen();
				};

				button.dataset.action = 'row';
				button.dataset.at = String( block.at );
				button.dataset.row = path;
				button.addEventListener( 'click', function() { if( S.stale === false && S.editing === null ) found.open( button ) } );
				button.addEventListener( 'pointerenter', function() { show( true ) } );
				button.addEventListener( 'pointerleave', function() { show( false ) } );
				button.addEventListener( 'focus', function() { show( true ) } );
				button.addEventListener( 'blur', function() { show( false ) } );
				list.push( button );
			} );

			return list;
		};

		blocks.forEach( function( block, index ) {

			const node = S.top[block.at];

			if( node === undefined || kindOf( node ) !== 'block' )
				return;

			const title = titleOf( node );
			const bar = doc.createElement('div');
			const frameBox = doc.createElement('div');

			bar.className = 'bar';
			bar.dataset.key = block.key;
			bar.setAttribute( 'role', 'group' );
			bar.setAttribute( 'aria-label', word( 'label/block-bar', title ) );
			frameBox.className = 'frame';

			// The id of the section in place of its kind, which is the same for every one; the pencil of the section and the way to each of its rows
			bar.appendChild( identOf( node, block ) );
			sectionTools( node, block ).forEach( function( button ) { bar.appendChild( button ) } );

			if( builds() === true && free( node ) === true )
				ACTIONS.forEach( function( action ) {

					const name = word( 'label/'+ action[0] )+ ': '+ title;
					const button = tool( ACTION_ICONS[action[0]], wide === true && action[1] === true ? word( 'label/'+ action[0]+ '-short' ) : '', name, action[0] === 'remove' ? 'danger' : '' );

					button.dataset.action = action[0];
					button.dataset.at = String( block.at );
					button.disabled = possible( block.at, action[0] ) === false;

					// A click and a key press both end here; the dialog of a removal is the panel's, so it is asked from outside the frame
					button.addEventListener( 'click', function() { selectBlock( block.key, false ); act( block.at, action[0], S.view.split.frame, 'frame' ) } );
					bar.appendChild( button );
				} );
			else if( free( node ) === false ) {

				const lock = doc.createElement('span');

				lock.className = 'name';
				lock.textContent = word('word/locked');
				bar.appendChild( lock );
			}

			const held = variantOfBlock( block.at );

			// A root that is its own layout, or whose block the project has not, says so where the choice would be: it has none, and the page stays as it is
			if( held !== undefined && held.state !== 'block' ) {

				const note = doc.createElement('span');

				note.className = 'name';
				note.dataset.state = held.state;
				note.textContent = blockShown( held );
				bar.appendChild( note );
			}

			// The choice of a variant: a button with the name of the one that holds and a menu of the others - a choice is made when it is confirmed, never by an arrow key
			if( held !== undefined && held.state === 'block' && held.items.length > 1 ) {

				const box = doc.createElement('span');
				const trigger = doc.createElement('button');
				const menu = doc.createElement('div');
				const shown = heldForm( held );
				const entries = [];

				box.className = 'variant';
				trigger.type = 'button';
				trigger.className = 'variant-trigger';
				trigger.dataset.action = 'variant';
				trigger.dataset.at = String( block.at );
				trigger.title = word('label/variant')+ ': '+ shown;
				trigger.setAttribute( 'aria-label', word('label/variant')+ ': '+ title+ ': '+ shown );
				trigger.setAttribute( 'aria-haspopup', 'menu' );
				trigger.setAttribute( 'aria-expanded', 'false' );
				trigger.appendChild( doc.createTextNode( shown ) );
				trigger.appendChild( glyph( 'chevron-down' ) );
				menu.className = 'variant-menu';
				menu.setAttribute( 'role', 'menu' );
				menu.setAttribute( 'aria-label', word('label/variant')+ ': '+ title );

				const close = function( back ) {

					menu.removeAttribute('data-open');
					trigger.setAttribute( 'aria-expanded', 'false' );

					if( back === true )
						trigger.focus();
				};
				const open = function() {

					menu.setAttribute( 'data-open', '' );
					trigger.setAttribute( 'aria-expanded', 'true' );
					( entries.find( function( entry ) { return entry.getAttribute('aria-checked') === 'true' } ) ?? entries[0] ).focus();
				};

				held.items.forEach( function( item, at ) {

					const entry = doc.createElement('button');

					entry.type = 'button';
					entry.setAttribute( 'role', 'menuitemradio' );
					entry.setAttribute( 'aria-checked', item[0] === held.current ? 'true' : 'false' );
					entry.dataset.variant = item[0];
					entry.textContent = formShown( item );
					entry.disabled = ( item[2] ?? [] ).length > 0;
					entry.tabIndex = -1;
					entry.addEventListener( 'click', function() {

						close( true );

						if( item[0] !== held.current ) {
							selectBlock( block.key, false );
							chooseVariant( block.at, item[0] );
						}
					} );
					entry.addEventListener( 'keydown', function( event ) {

						const to = { ArrowDown : at + 1, ArrowUp : at - 1, Home : 0, End : entries.length - 1 }[event.key];

						if( event.key === 'Escape' || event.key === 'Tab' ) {
							event.preventDefault();
							event.stopPropagation();
							close( event.key === 'Escape' );
						}
						else if( to !== undefined ) {
							event.preventDefault();
							event.stopPropagation();

							const target = stepOver( entries.map( function( other ) { return other.disabled === true } ), to, event.key );

							if( target !== -1 )
								entries[target].focus();
						}
					} );
					entries.push( entry );
					menu.appendChild( entry );
				} );

				trigger.addEventListener( 'click', function() { menu.hasAttribute('data-open') === true ? close( false ) : open() } );
				trigger.addEventListener( 'keydown', function( event ) {

					if( event.key === 'ArrowDown' || event.key === 'ArrowUp' ) {
						event.preventDefault();
						open();
					}
				} );
				box.addEventListener( 'focusout', function( event ) {

					if( event.relatedTarget === null || box.contains( event.relatedTarget ) === false )
						close( false );
				} );
				pickerLock( function( off ) { trigger.disabled = off } );
				box.appendChild( trigger );
				box.appendChild( menu );
				bar.appendChild( box );
			}

			[ frameBox, bar ].forEach( function( piece ) {

				piece.dataset.key = block.key;
				shadow.appendChild( piece );
			} );

			// Where the setting fades the other blocks they change their strength with a transition
			if( fade === true )
				block.elements.forEach( function( element ) { element.setAttribute( 'data-nino-block', '' ) } );

			placed.push( { block : block, bar : bar, box : frameBox } );
		} );

		// The places to put a block in: ONE button for each seam - the top edge of the first section, the edge between two, the bottom edge of the last - on a place of its own that does not
		// change with what is on: which of them are shown is all that changes. The block above the seam and the one below it are told, for the buttons are shown with either of them
		const edges = [];

		spots.filter( function( spot ) { return spot.block !== null } ).forEach( function( spot ) {

			const above = spot.carry === 'after' ? placed.findIndex( function( item ) { return item.block.at === spot.block } ) : -1;
			const below = placed.findIndex( function( item ) { return item.block.at === spot.before } );

			if( above === -1 && below === -1 )
				return;

			const button = pillOf( spot );

			button.dataset.key = placed[above === -1 ? below : above].block.key;
			shadow.appendChild( button );
			edges.push( { pill : button, above : above, below : below } );
		} );

		// A page of free markup only has its places in the frame too: the first under the header of the site, the others above its footer. They are always there, as no
		// block is on
		const loose = spots.filter( function( spot ) { return spot.block === null } ).map( function( spot ) {

			const button = pillOf( spot );

			button.setAttribute( 'data-on', '' );
			shadow.appendChild( button );

			return button;
		} );

		// The picture a call reads as an attribute: a button in the foot corner of the call
		behind.forEach( function( item ) {

			// The picture behind a section is set in the dialog of the section and has no button in the page; the one who writes the content has the picture of it to exchange
			const button = pill( word('picture/replace-title'), word( 'picture/replace-of', item.target.label ), function( opener ) {

				if( S.stale === false && S.editing === null )
					openImage( item.target, opener );
			}, 'image' );

			button.dataset.image = item.target.key;
			button.setAttribute( 'data-on', '' );
			shadow.appendChild( button );
			pics.push( { button : button, element : item.element } );
		} );

		// The pencil: one button, put at the corner of the component the pointer or the focus is on
		const loopPens = [];
		const pen = tool( 'pencil', '', word('hint/write'), 'pen' );
		const penHost = doc.createElement('nino-builder-pen');
		const penShadow = penHost.attachShadow( { mode : 'open' } );
		const penStyle = doc.createElement('style');

		// What the pointer is over - it follows the pointer, the innermost component - and what is chosen - the component the focus is on, which stays until something else is chosen -; the
		// pencil is for the first, and where the pointer is over nothing, for the second
		let hovered = null;
		let chosen = null;
		let aimed = null;

		penStyle.textContent = PEN_CSS;
		penShadow.appendChild( penStyle );
		Object.keys( tone ).forEach( function( name ) { penHost.style.setProperty( '--b-'+ name, tone[name] ) } );
		penHost.setAttribute( 'aria-hidden', 'false' );
		S.penHost = penHost;
		pen.addEventListener( 'click', function() {

			if( aimed !== null )
				aimed.pen.open( pen );
		} );
		penShadow.appendChild( pen );

		// A thing of the page that is in one of the two shadows: the bars or the pencil
		const ownOf = function( node ) { return shadow.contains( node ) === true || penShadow.contains( node ) === true || loopPens.some( function( held ) { return held.shadow.contains( node ) === true } ) };

		// The page is laid out at a width and scaled into the pane where the person chose a width the pane has not: a bar is scaled back, so that it is as large
		// as the workbench's own controls
		const scaleBack = function() {

			const scale = win.innerWidth > 0 ? frame.getBoundingClientRect().width / win.innerWidth : 1;

			return scale > 0 && scale < 1 ? 1 / scale : 1;
		};

		// What each block shows: its bar, its frame and its strength, by what is on and the setting
		const paintBars = function() {

			const now = activeOf();

			placed.forEach( function( item ) {

				const look = lookOf( S.dim, item.block.key, now );

				item.bar.toggleAttribute( 'data-on', look.bar );
				item.box.toggleAttribute( 'data-on', look.frame );

				item.block.elements.forEach( function( element ) {
					element.toggleAttribute( 'data-nino-dim', look.dim );
				} );
			} );

			// A seam is shown with the block above it and with the one below it
			edges.forEach( function( edge ) {

				const keys = [ edge.above, edge.below ].filter( function( at ) { return at !== -1 } ).map( function( at ) { return placed[at].block.key } );

				edge.pill.toggleAttribute( 'data-on', keys.some( function( key ) { return lookOf( S.dim, key, now ).bar } ) );
			} );
		};

		// The marks of what the pointer is over and of what is chosen: the border box of each component and nothing more - the chosen one in a line that is drawn through, the one
		// the pointer is over in a quiet one - in the shadow of the pencil, in the coordinates of the window; they are no part of the page. Where both are one component, it is the chosen one
		const marks = { chosen : null, hovered : null };
		const markFor = function( which ) {

			if( marks[which] === null ) {

				marks[which] = doc.createElement('div');
				marks[which].className = 'mark '+ which;
				penShadow.insertBefore( marks[which], pen );
			}

			return marks[which];
		};
		const drawMarks = function() {

			const view = { top : win.scrollY, left : win.scrollX };
			const back = scaleBack();
			const show = S.editing === null ? aimFor( hovered, chosen ).marks : { chosen : null, hovered : null };

			[ 'chosen', 'hovered' ].forEach( function( which ) {

				const aim = show[which];
				const box = aim === null ? null : boxOf( aim.entry.elements.length > 0 ? aim.entry.elements : shownOf( aim.entry ), win );

				if( box === null ) {

					if( marks[which] !== null )
						marks[which].style.display = 'none';

					return;
				}

				const rect = markBox( box, view );
				const mark = markFor( which );

				mark.style.display = 'block';
				mark.style.top = rect.top+ 'px';
				mark.style.left = rect.left+ 'px';
				mark.style.width = rect.width+ 'px';
				mark.style.height = rect.height+ 'px';
				mark.style.borderWidth = ( which === 'chosen' ? 2 : 1 ) * back+ 'px';
			} );
		};
		// The component the pencil was put next to in the page last: where the component is another one, it is put next to that - never inside a link or a button, which it
		// would be taken by
		let anchored = '';

		const placePen = function() {

			aimed = S.editing !== null ? null : aimFor( hovered, chosen ).pen;
			drawMarks();

			const box = aimed === null ? null : boxOf( aimed.entry.elements.length > 0 ? aimed.entry.elements : shownOf( aimed.entry ), win );

			if( box === null ) {
				pen.removeAttribute('data-on');
				return;
			}

			// The place the Tab key finds the pencil at is the component that is chosen - the one the keyboard is on - whatever the pointer is over
			const seated = chosen ?? aimed;

			if( anchored !== seated.entry.path && penShadow.activeElement !== pen ) {
				anchored = seated.entry.path;
				anchorPen();
			}

			const back = scaleBack();
			const size = PEN_SIZE * back;
			const view = { top : win.scrollY, left : win.scrollX, width : win.innerWidth };

			pen.title = aimed.pen.name;
			pen.setAttribute( 'aria-label', aimed.pen.name );
			pen.dataset.key = aimed.key;
			pen.style.transformOrigin = '0 0';
			pen.style.transform = back === 1 ? '' : 'scale('+ back+ ')';

			// Inside the box of the component, in the corner at the top on the right
			const spot = penSpot( box, size, view );

			pen.style.top = spot.top+ 'px';
			pen.style.left = spot.left+ 'px';
			pen.setAttribute( 'data-on', '' );
		};

		// What the focus is on, told to the other views - where the view is still the one the page was drawn for
		const tell = function( key ) {

			if( S.view !== null && S.view.board !== null )
				S.view.board.page.set( key );
		};

		// What the pencil can be at: every call of the page that has elements, and for each loop - which has none of its own - the elements of its repetitions
		const aims = function() {

			const list = S.found.all.filter( function( entry ) { return entry.elements.length > 0 } );
			const loops = {};
			const empty = [];

			list.forEach( function( entry ) {

				const parts = entry.path.split('.');

				for( let depth = 2; depth < parts.length; depth++ ) {

					const path = parts.slice( 0, depth ).join('.');
					const call = nodeAt( path );

					if( call !== null && call.n !== undefined && isLoopCall( call ) === true )
						loops[path] = ( loops[path] ?? [] ).concat( entry.elements );
				}
			} );

			// A loop that shows nothing has none to be seen from: the element that holds it is where its pencil stands
			S.found.all.forEach( function( entry ) {

				const call = entry.elements.length === 0 && entry.path.split('.').length > 1 && entry.holder !== null && entry.holder !== undefined && entry.holder !== doc.body ? nodeAt( entry.path ) : null;

				if( call !== null && call.n !== undefined && isLoopCall( call ) === true && loops[entry.path] === undefined )
					empty.push( { path : entry.path, elements : [], holder : entry.holder, loop : true } );
			} );

			return list.map( function( entry ) { return { path : entry.path, elements : entry.elements, loop : false } } )
				.concat( Object.keys( loops ).map( function( path ) { return { path : path, elements : loops[path], loop : true } } ) )
				.concat( empty );
		};

		// The component the pencil is for: the innermost one that holds the element and has something to open for the account - a card of a loop and the field in it have theirs,
		// and the loop its own at the edge of its repetitions. The pencil is no part of the page: the pointer on it does not change the component
		const pickAim = function( target ) {

			let found = null;

			if( S.stale === false && S.editing === null && target !== null )
				aims().filter( function( entry ) {
					return entry.elements.some( function( element ) { return element.contains( target ) } ) === true;
				} ).sort( function( one, other ) { return other.path.length - one.path.length || ( one.loop === true ? 1 : 0 ) - ( other.loop === true ? 1 : 0 ) } ).some( function( entry ) {

					const node = nodeAt( entry.path );
					const open = node === null ? null : penOf( entry.path, node );

					if( open === null )
						return false;

					found = { entry : entry, pen : open, key : keyAt( Number( entry.path.split('.')[0] ) ) };

					return true;
				} );

			return found;
		};

		// The component the focus is on is the chosen one - and a pointer over another one does not change that - and the one the pointer is over is the one the pencil is for
		const aim = function( target ) {
			chosen = pickAim( target );
			placePen();
		};

		const hover = function( target ) {
			hovered = pickAim( target );
			placePen();
		};

		// The pencil stands in the page next to its component for the Tab key: after a text or a picture, which hold nothing else, and as the last thing in a component that
		// holds others. The selectors of a page count the children of a component - :first-child, :nth-child( n ), as `beside` and `bleed` of a column do, and the looks of the
		// pool - and the pencil is one of them for as long as it stands there, though it is fixed and takes no room: as the first child it made the icon of a column the second one,
		// and a column that was chosen or only passed over was laid out another way (measured with `beside` and `bleed`). As the last child it is where no such selector looks;
		// the one that does is :last-child of a component that holds others, which takes the pencil for the last component
		const anchorPen = function() {

			const target = chosen ?? aimed;

			if( target === null )
				return;

			const carrier = carrierOf( S.found, target.entry );

			anchored = target.entry.path;

			// A loop has no element of its own: the pencil rests at the end of the page, where no link holds it
			if( carrier === null ) {

				if( penHost.parentNode !== doc.body )
					doc.body.appendChild( penHost );

				return;
			}

			const behind = seatAfter( carrier );

			if( behind !== null )
				behind.after( penHost );
			else
				carrier.appendChild( penHost );
		};

		// The pencil of a component, with the focus on it: where the lightbox of the component was closed
		S.penFocus = function( path ) {

			const entry = aims().find( function( candidate ) { return candidate.path === path } );
			const node = entry === undefined ? null : nodeAt( entry.path );
			const open = node === null ? null : penOf( entry.path, node );

			if( open === null )
				return;

			const own = loopPens.find( function( held ) { return held.entry.path === path } );

			if( own !== undefined ) {
				own.button.focus();
				return;
			}

			chosen = { entry : entry, pen : open, key : keyAt( Number( entry.path.split('.')[0] ) ) };
			hovered = null;
			placePen();
			anchorPen();
			pen.focus();
		};

		// The page is laid out at a width and scaled into the pane where the person chose a width the pane has not: a bar is scaled back, so that it is as large
		// as the workbench's own controls. It stands in the top corner on the right, inside the block, where a block has the room; one that is low - a header - has it
		// below its edge, where it covers the top of the next, and never the logo or the menu
		const place = function() {

			const back = scaleBack();

			pics.forEach( function( pic ) {

				const box = boxOf( [ pic.element ], win );

				pic.button.style.display = box === null ? 'none' : '';

				if( box === null )
					return;

				pic.button.style.transformOrigin = '0 0';
				pic.button.style.transform = back === 1 ? '' : 'scale('+ back+ ')';
				pic.button.style.top = ( box.top + box.height - pic.button.offsetHeight * back - 8 * back )+ 'px';
				pic.button.style.left = Math.max( box.left, box.left + box.width - pic.button.offsetWidth * back - 8 * back )+ 'px';
			} );

			loose.forEach( function( button, which ) {

				const header = doc.querySelector('header');
				const footer = doc.querySelector('footer');

				button.style.transformOrigin = '0 0';
				button.style.transform = back === 1 ? '' : 'scale('+ back+ ')';
				button.style.left = Math.max( 0, ( win.innerWidth - button.offsetWidth * back ) / 2 )+ 'px';

				if( which === 0 )
					button.style.top = ( ( header === null ? 0 : header.getBoundingClientRect().bottom + win.scrollY ) + 4 * back )+ 'px';
				else
					button.style.top = ( ( footer === null ? doc.documentElement.scrollHeight : footer.getBoundingClientRect().top + win.scrollY ) - button.offsetHeight * back - 4 * back )+ 'px';
			} );

			placed.forEach( function( item ) {

				const box = boxOf( item.block.elements, win );

				if( box === null ) {
					item.bar.style.display = 'none';
					item.box.style.display = 'none';
					return;
				}

				item.bar.style.display = '';
				item.box.style.display = '';
				item.box.style.top = box.top+ 'px';
				item.box.style.left = box.left+ 'px';
				item.box.style.width = box.width+ 'px';
				item.box.style.height = box.height+ 'px';
				item.bar.style.transformOrigin = '0 0';
				item.bar.style.transform = back === 1 ? '' : 'scale('+ back+ ')';
				item.bar.style.maxWidth = Math.max( 120, ( box.width - 16 * back ) / back )+ 'px';

				const width = item.bar.offsetWidth * back;
				const height = item.bar.offsetHeight * back;
				const low = box.height < 120 * back;

				// A block that is higher than the screen keeps its bar at the top of what is in sight, and never below its own foot
				const seen = Math.min( Math.max( box.top + 8 * back, win.scrollY + 8 * back ), box.top + box.height - height - 2 * back );

				item.bar.style.top = ( low === true ? box.top + box.height + 2 * back : seen )+ 'px';
				item.bar.style.left = Math.max( box.left, box.left + box.width - width - 8 * back )+ 'px';
				item.height = height;
			} );

			// The seams: the middle of the button on the edge between two sections - the first section's top edge, the last one's bottom edge -, in the middle of the page, at a place
			// that is the same whichever block is on. Only the top and the foot of the document hold them in: a button is never cut off by the page
			const boxes = placed.map( function( item ) { return boxOf( item.block.elements, win ) } );

			edges.forEach( function( edge ) {

				const above = edge.above === -1 ? null : boxes[edge.above];
				const below = edge.below === -1 ? null : boxes[edge.below];

				edge.pill.style.display = above === null && below === null ? 'none' : '';

				if( above === null && below === null )
					return;

				edge.pill.style.transformOrigin = '0 0';
				edge.pill.style.transform = back === 1 ? '' : 'scale('+ back+ ')';

				const high = edge.pill.offsetHeight * back;
				const wide = edge.pill.offsetWidth * back;
				const spot = seamAt( above, below, { width : wide, height : high }, { width : doc.documentElement.clientWidth || win.innerWidth, height : doc.documentElement.scrollHeight } );

				edge.pill.style.top = spot.top+ 'px';
				edge.pill.style.left = spot.left+ 'px';
			} );

			loopPens.forEach( function( held ) {

				const box = boxOf( shownOf( held.entry ), win );

				if( box === null )
					return;

				const size = PEN_SIZE * back;
				const spot = penSpot( box, size, { top : win.scrollY, left : win.scrollX, width : win.innerWidth } );

				held.button.style.transformOrigin = '0 0';
				held.button.style.transform = back === 1 ? '' : 'scale('+ back+ ')';
				held.button.style.top = spot.top+ 'px';
				held.button.style.left = spot.left+ 'px';
			} );

			placePen();
		};

		// What stands over the page is told which block the pointer is on while it is on a bar, a place or the pencil - they stand in the shadow, where the page
		// takes the pointer for the element that holds it
		S.overBar = '';
		shadow.addEventListener( 'pointerover', function( event ) {

			const target = event.target;
			const own = target.closest === undefined ? null : target.closest('[data-key]');

			S.overBar = own === null ? '' : own.dataset.key;
		} );

		doc.addEventListener( 'pointerover', function( event ) {

			const origin = typeof event.composedPath === 'function' ? event.composedPath()[0] : event.target;

			if( ownOf( origin ) === false )
				S.overBar = '';

			if( ownOf( origin ) === false )
				hover( event.target );
		} );
		doc.documentElement.addEventListener( 'pointerleave', function( event ) {

			// A finger that is lifted leaves the page too: the pencil it has tapped stays until another place is tapped
			if( event.pointerType !== undefined && event.pointerType !== 'mouse' )
				return;

			S.overBar = '';

			// The pointer has left the page: what is chosen stays, and nothing else is on
			if( hovered !== null && penShadow.activeElement !== pen ) {
				hovered = null;
				placePen();
			}
		} );

		// The keyboard is on the block the focus is in - a text, a picture, or a bar - and the pencil is at the component of the text
		doc.addEventListener( 'focusin', function( event ) {

			const origin = typeof event.composedPath === 'function' ? event.composedPath()[0] : event.target;
			const inside = ownOf( origin ) === true;
			const own = inside === true && origin.closest !== undefined ? origin.closest('[data-key]') : null;

			S.focus = own !== null ? own.dataset.key : ( keyInPage( event.target ) ?? '' );

			// What moved last counts: the focus holds until the pointer moves again
			S.hot = '';
			paintBars();
			tell( S.focus === '' ? null : S.focus );

			if( inside === false ) {
				aim( event.target );
				anchorPen();
			}
		} );
		// Where the pointer is in the page: what it is over after the page was rolled under it, which no movement tells
		let pointerAt = null;
		let outerAt = null;

		doc.addEventListener( 'pointerleave', function() { pointerAt = null; outerAt = null } );
		doc.addEventListener( 'pointermove', function( event ) {

			pointerAt = { x : event.clientX, y : event.clientY };

			// Where that is in the window of the workbench, for the roll of that window
			const seat = frame.getBoundingClientRect();
			const factor = win.innerWidth > 0 && seat.width > 0 ? seat.width / win.innerWidth : 1;

			outerAt = { x : seat.left + event.clientX * factor, y : seat.top + event.clientY * factor };

			const origin = typeof event.composedPath === 'function' ? event.composedPath()[0] : event.target;
			const key = ownOf( origin ) === true ? S.overBar : ( keyInPage( event.target ) ?? '' );

			if( key !== S.hot ) {
				S.hot = key;
				paintBars();
			}
		} );
		doc.addEventListener( 'focusout', function( event ) {

			S.focus = '';
			paintBars();
			tell( null );

			if( event.relatedTarget === null || ( event.relatedTarget !== host && event.relatedTarget !== penHost && loopPens.some( function( held ) { return held.host === event.relatedTarget } ) === false && ownOf( event.relatedTarget ) === false ) )
				aim( null );
		} );

		penShadow.addEventListener( 'pointerover', function() { S.overBar = pen.dataset.key ?? '' } );
		doc.body.appendChild( host );
		doc.body.appendChild( penHost );

		// The Tab key stops once in a block, at the component that was on last; the arrow keys go from one component of the block to the next, Enter and Space open what the
		// component has - the lightbox, or the cursor in a text that is written - and the pencil stands for the mouse and the finger, and after the component for Tab once the
		// arrows were used. Where the focus came by Tab the pencil is no stop: the next Tab goes on to the next block
		const roving = function( page, seat, pencil, loops ) {

			const members = [];
			const current = {};
			let arrowed = false;

			aims().filter( function( entry ) { return entry.loop === false } ).forEach( function( entry ) {

				const node = nodeAt( entry.path );
				const open = node === null ? null : penOf( entry.path, node );
				const carrier = carrierOf( S.found, entry );

				if( carrier === null || ( open === null && isStop( carrier ) === false ) || members.some( function( member ) { return member.element === carrier } ) === true )
					return;

				members.push( {
					at : Number( entry.path.split('.')[0] ), element : carrier, order : carrier,
					owns : function( target ) { return target === carrier },
					focus : function() { carrier.focus() },
					mark : function( on ) { carrier.tabIndex = on === true ? 0 : -1 },
					open : open,
				} );
			} );

			loops.forEach( function( held ) {
				members.push( {
					at : Number( held.entry.path.split('.')[0] ), element : held.button, order : held.host,
					owns : function( target ) { return target === held.host },
					focus : function() { held.button.focus() },
					mark : function( on ) { held.button.tabIndex = on === true ? 0 : -1 },
					open : null,
				} );
			} );

			members.sort( function( one, other ) { return ( one.order.compareDocumentPosition( other.order ) & 4 ) !== 0 ? -1 : 1 } );

			const groups = {};

			members.forEach( function( member ) {

				( groups[member.at] = groups[member.at] ?? [] ).push( member );
				member.mark( false );
			} );

			Object.keys( groups ).forEach( function( at ) {
				current[at] = groups[at][0];
				groups[at][0].mark( true );
			} );

			// What a screen reader is told of a stop: it is in a group named for its block, and one sentence - the same for every stop - says what the keys do
			const keys = doc.createElement('span');

			keys.id = 'nino-builder-keys';
			keys.hidden = true;
			keys.textContent = word('hint/keys');
			doc.body.appendChild( keys );

			S.found.blocks.forEach( function( block ) {

				const node = S.top[block.at];

				if( node === undefined || kindOf( node ) !== 'block' )
					return;

				block.elements.forEach( function( element ) {

					if( element.hasAttribute('role') === false ) {
						element.setAttribute( 'role', 'group' );
						element.setAttribute( 'aria-label', word( 'label/block-group', titleOf( node ) ) );
					}
				} );
			} );

			members.forEach( function( member ) {

				if( member.element.nodeType === 1 && member.owns( member.element ) === true && member.element.tagName !== 'BUTTON' )
					member.element.setAttribute( 'aria-describedby', keys.id );
			} );

			const memberOf = function( target ) { return members.find( function( member ) { return member.owns( target ) } ) };

			page.addEventListener( 'focusin', function( event ) {

				const member = memberOf( event.target );

				if( member !== undefined && current[member.at] !== member ) {
					current[member.at].mark( false );
					current[member.at] = member;
					member.mark( true );
				}

				// The pencil of a component is a stop after it where the arrows brought the focus there
				if( member !== undefined )
					pencil.tabIndex = arrowed === true ? 0 : -1;

				arrowed = false;
			} );

			page.addEventListener( 'keydown', function( event ) {

				const member = memberOf( event.target );

				if( member === undefined || S.editing !== null || S.stale === true || event.defaultPrevented === true || event.altKey === true || event.ctrlKey === true || event.metaKey === true )
					return;

				if( event.key === 'Enter' || event.key === ' ' ) {

					if( member.open === null && member.element.hasAttribute('data-nino-text') === false )
						return;

					if( member.element.hasAttribute('data-nino-image') === true || ( event.key === 'Enter' && member.element.hasAttribute('data-nino-text') === true ) )
						return;

					event.preventDefault();

					const text = S.found.texts.find( function( candidate ) { return candidate.element === member.element } );
					const entry = text === undefined ? null : entryOf( text );

					if( member.element.hasAttribute('data-nino-text') === true && entry !== null )
						beginEdit( text, entry );
					else if( member.open !== null )
						member.open.open( member.element );

					return;
				}

				const group = groups[member.at];
				const to = roveTo( group.length, group.indexOf( member ), event.key );

				if( to === -1 )
					return;

				event.preventDefault();
				arrowed = true;
				group[to].focus();
			} );
		};

		// Every component that has a pencil is a stop of the Tab key, in the order of the page
		stopsOf( S.found, aims(), function( entry ) { const node = nodeAt( entry.path ); return node !== null && penOf( entry.path, node ) !== null } ).forEach( function( carrier ) {
			carrier.tabIndex = -1;
			carrier.setAttribute( 'data-nino-carrier', '' );
		} );

		// A loop has no element of its own to stop at: its pencil is a stop of its own, in front of the first repetition, which shows where the loop stands when the keyboard is on it
		loopStopsOf( aims(), function( entry ) { const node = nodeAt( entry.path ); return node !== null && penOf( entry.path, node ) !== null } ).forEach( function( entry ) {

			const open = penOf( entry.path, nodeAt( entry.path ) );

			const loopHost = doc.createElement('nino-builder-pen');
			const loopShadow = loopHost.attachShadow( { mode : 'open' } );
			const loopStyle = doc.createElement('style');
			const button = tool( 'pencil', '', open.name, 'pen loop' );

			loopStyle.textContent = PEN_CSS;
			loopShadow.appendChild( loopStyle );
			Object.keys( tone ).forEach( function( name ) { loopHost.style.setProperty( '--b-'+ name, tone[name] ) } );
			button.dataset.key = keyAt( Number( entry.path.split('.')[0] ) );
			button.addEventListener( 'click', function() { open.open( button ) } );
			button.addEventListener( 'focus', function() {
				shownOf( entry )[0].scrollIntoView( { block : 'nearest' } );
				place();
			} );
			button.tabIndex = -1;
			loopShadow.appendChild( button );

			if( entry.elements.length > 0 )
				( entry.elements[0].closest('a, button') ?? entry.elements[0] ).before( loopHost );
			else
				entry.holder.appendChild( loopHost );

			loopPens.push( { entry : entry, button : button, shadow : loopShadow, host : loopHost } );
		} );

		roving( doc, penHost, pen, loopPens );
		S.paintBars = paintBars;
		place();
		paintBars();
		S.place = place;

		if( typeof win.ResizeObserver === 'function' )
			new win.ResizeObserver( place ).observe( doc.body );

		win.addEventListener( 'resize', place );
		win.addEventListener( 'load', place );

		// The page was rolled under a pointer that stood still: the pencil belongs to the component that is under the pointer now, where it can be pressed - not to the one that
		// was, which is on its way out of sight. What the pointer is over is the page's own bar or the pencil itself, nothing changes
		const rollAim = function() {

			if( pointerAt === null || S.editing !== null )
				return;

			const under = doc.elementFromPoint( pointerAt.x, pointerAt.y );

			if( under === null || ownOf( under ) === true || under === penHost || under === host )
				return;

			hover( under );
		};

		// The window of the workbench rolls under a pointer that stands still over the preview: the pointer in the page is where the pointer of the window falls on it now. The
		// listener is the window's and goes with the page that is drawn
		const outer = new AbortController();

		win.addEventListener( 'pagehide', function() { outer.abort() } );
		wn.addEventListener( 'scroll', function() {

			if( outerAt === null )
				return;

			const rect = frame.getBoundingClientRect();
			const scale = win.innerWidth > 0 && rect.width > 0 ? rect.width / win.innerWidth : 1;

			pointerAt = { x : ( outerAt.x - rect.left ) / scale, y : ( outerAt.y - rect.top ) / scale };
			win.requestAnimationFrame( rollAim );
		}, { capture : true, passive : true, signal : outer.signal } );

		// The bars keep to what is in sight: they follow the scrolling, once for the frames between
		let waiting = false;

		win.addEventListener( 'scroll', function() {

			if( waiting === true )
				return;

			waiting = true;
			win.requestAnimationFrame( function() {
				waiting = false;
				place();
				rollAim();
			} );
		} );

		if( S.refocus !== null && S.refocus.from === 'frame' ) {

			const wanted = S.refocus;

			const target = shadow.querySelector( '[data-at="'+ wanted.at+ '"][data-action="'+ wanted.action+ '"]:not(:disabled)' ) ?? shadow.querySelector( 'button[data-at="'+ wanted.at+ '"]:not(:disabled)' );

			S.refocus = null;

			if( target !== null ) {
				selectBlock( keyAt( wanted.at ), false );
				target.focus();
			}
		}

		imageFocus( doc );
	};

	// After the dialog of a picture the focus stands on the picture or its button, once the page is drawn again
	const imageFocus = function( doc ) {

		const back = S.imageBack;
		const host = doc.querySelector('nino-builder-bars');

		if( back === '' || host === null )
			return;

		S.imageBack = '';
		( host.shadowRoot.querySelector( 'button[data-image="'+ back+ '"]' ) ?? Array.from( doc.querySelectorAll('[data-nino-image]') ).find( function( element ) { return element.getAttribute('data-nino-image') === back } ) )?.focus();
	};

	// What the page in the frame shows is what the loops are counted from: the tree of the extended view and the lightbox that is open are told again, whichever view drew it
	const pageDrawn = function( found ) {

		S.found = found;
		paintOwn();

		if( S.mode === 'advanced' && S.tree !== null )
			S.tree.update( itemsNow() );

		if( S.box !== null && S.box.recount !== null )
			S.box.recount();

		if( S.box !== null && S.box.variantField !== undefined && S.box.variantField !== null )
			refreshVariant();
	};

	/**
	 *	What a page that was loaded in the frame becomes: its texts can be written and its blocks have their bars. Only a page that is the draft of the last
	 *	answer is touched - the page as it was before the first answer, or one the person navigated to, has no trace and is left as it is
	 *
	 */
	const instrument = function( frame ) {

		let doc = null;

		try {
			doc = frame.contentDocument;
		} catch( error ) {
			return;
		}

		if( doc === null || doc.body === null || S.pending === null || S.ready === false )
			return;

		S.sources = S.pending;
		S.variants = S.pendingVariants;
		S.stale = false;
		S.editing = null;

		// What a sheet says of the sources of the page it has - the picture places that are read - is told again when they are new
		if( typeof S.adapter.painted === 'function' && S.view !== null )
			S.adapter.painted();

		if( S.mode === 'advanced' ) {
			instrumentAdvanced( frame, doc );
			return;
		}

		const found = traced( doc );
		const style = doc.createElement('style');

		// What the page shows is the one it is drawn for: the blocks have the keys of the views that show them, and nothing is on until the pointer or the focus comes
		found.blocks.forEach( function( block ) { block.key = keyAt( block.at ) } );
		pageDrawn( found );

		S.hot = '';
		S.focus = '';
		S.overBar = '';
		style.textContent = frameCss( toneOf() );
		doc.head.appendChild( style );

		found.texts.forEach( function( text ) {

			const entry = entryOf( text );

			if( entry === null || entry.editable !== true ) {
				text.element.setAttribute( 'data-nino-locked', '' );
				text.element.title = word('word/not-here');
				return;
			}

			text.element.setAttribute( 'data-nino-text', '' );

			// A text the language of the view has none of shows the text of another language: it is told from one that is written
			if( entry.kind === 'text' && textOf( entry.key ).trim() === '' )
				text.element.setAttribute( 'data-nino-placeholder', '' );

			text.element.title = word('hint/write');
			text.element.tabIndex = 0;
			text.element.addEventListener( 'click', function() {

				if( S.stale === false && S.editing === null )
					beginEdit( text, entry );
			} );
			text.element.addEventListener( 'keydown', function( event ) {

				if( event.key === 'Enter' && S.editing === null && S.stale === false ) {
					event.preventDefault();
					beginEdit( text, entry );
				}
			} );
		} );

		// A picture of a slot of the page is changed where it stands, by every step that may change the content: a click, Enter or Space opens its dialog. A picture a call reads
		// as an attribute - the background of a section - has a button of its own in the corner of that call
		const behind = [];

		pictureTargets().forEach( function( target ) {

			const where = found.all.find( function( entry ) { return entry.path === target.path } );
			const element = where === undefined ? undefined : where.elements[0];

			if( element === undefined )
				return;

			if( target.attribute === true ) {
				// The picture behind a section of a page is set in the dialog of the section, for the one who designs: it has no button in the page
				if( S.level < DESIGN || rootSide( nodeAt( target.path ) ?? {} ) !== 'page' )
					behind.push( { target : target, element : element } );

				return;
			}

			element.setAttribute( 'data-nino-image', target.key );
			element.setAttribute( 'role', 'button' );
			element.setAttribute( 'aria-label', word( 'picture/replace-of', target.label ) );
			element.title = word('picture/replace-title');
			element.tabIndex = 0;
			element.addEventListener( 'click', function() {

				if( S.stale === false && S.editing === null )
					openImage( target, element );
			} );
			element.addEventListener( 'keydown', function( event ) {

				if( ( event.key === 'Enter' || event.key === ' ' ) && S.editing === null && S.stale === false ) {
					event.preventDefault();
					openImage( target, element );
				}
			} );
		} );

		// The page is a preview: nothing in it goes anywhere or is sent, and the keys of the page are the texts and the bars first
		doc.querySelectorAll('a, button, input, select, textarea, summary, [tabindex]').forEach( function( element ) {

			if( element.hasAttribute('data-nino-text') === false && element.hasAttribute('data-nino-image') === false )
				element.tabIndex = -1;
		} );
		doc.addEventListener( 'click', function( event ) {

			if( event.target.closest && event.target.closest('a') !== null )
				event.preventDefault();
		}, true );

		// A block that is clicked or tapped is the chosen one: where no pointer rests over a block - a touch screen - its bar is the one that stays
		doc.addEventListener( 'click', function( event ) {

			const key = keyInPage( event.target );

			if( key !== null && key !== S.selected )
				selectBlock( key, false );
		} );
		doc.addEventListener( 'submit', function( event ) { event.preventDefault() }, true );
		doc.addEventListener( 'keydown', function( event ) { keys( event, found.blocks, doc ) } );

		bars( frame, found.blocks, behind );

		if( S.penBack !== '' && S.penFocus !== null ) {

			const path = S.penBack;

			S.penBack = '';
			S.penFocus( path );
		}

	};

	// The keys of the page in the frame: the undo and the save as in the workbench, and Alt and an arrow moves the block the focus is in
	const keys = function( event, blocks, doc ) {

		if( S.editing !== null )
			return;

		const mod = event.ctrlKey === true || event.metaKey === true;
		const key = String( event.key ).toLowerCase();

		if( mod === true && key === 'z' ) {
			event.preventDefault();
			event.shiftKey === true ? redo() : undo();
		}
		else if( mod === true && key === 'y' ) {
			event.preventDefault();
			redo();
		}
		else if( mod === true && key === 's' ) {
			event.preventDefault();
			S.view.bar.press();
		}
		else if( event.altKey === true && ( event.key === 'ArrowUp' || event.key === 'ArrowDown' ) ) {

			const path = typeof event.composedPath === 'function' ? event.composedPath() : [];
			const origin = path.length > 0 ? path[0] : event.target;
			let at = origin.dataset !== undefined && origin.dataset.at !== undefined ? Number( origin.dataset.at ) : -1;

			if( at === -1 )
				blocks.forEach( function( block ) {
					if( block.elements.some( function( element ) { return element.contains( origin ) } ) === true )
						at = block.at;
				} );

			if( at !== -1 ) {
				event.preventDefault();
				move( at, event.key === 'ArrowUp' ? -1 : 1 );
			}
		}

		return doc;
	};

	// --- the screen of a page ---------------------------------------------------------------------------------------

	const paint = function() {

		const view = S.view;

		if( view === null )
			return;

		paintBox();

		// A sheet that says more in its bar than the draft - the variant that is edited - says it again with every paint
		if( typeof S.adapter.painted === 'function' )
			S.adapter.painted();

		if( S.mode === 'advanced' ) {
			paintAdvanced();
			return;
		}

		paintBar( view );
		view.buttons.undo.disabled = S.undo.length === 0;
		view.buttons.redo.disabled = S.redo.length === 0;
		paintOutline();
	};

	// --- the dialog "Insert block" ----------------------------------------------------------------------------------

	// Where a block comes from, as a chip says it: the label the kernel gives the origin
	const originWord = function( origin ) {
		return localized( origin.label );
	};

	// The frame of a tile, once there is an address for it: the page with the block in it, laid out as a desktop lays it out and scaled into the box
	const tileFrame = function( box, held, dir ) {

		const frame = el( 'iframe', 'builder-tile-frame' );

		// A picture, not a page: no script of the site runs in it, and nothing in it reaches the workbench - the frame has no right at all
		frame.setAttribute( 'sandbox', '' );
		frame.setAttribute( 'loading', 'lazy' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'src', ( dir ?? S.dir )+ held.address+ ( held.address.indexOf('?') === -1 ? '?' : '&' )+ held.query );
		box.appendChild( frame );
		Nino.adminUi.scaleFrame( frame, box, TILE.width, TILE.height );
	};

	/**
	 *	The picture of a tile is asked for when its box is on screen, and once for as long as the draft holds. The server keeps the newest TILES drafts of the session and
	 *	drops the others, so what is held here is the newest as well
	 *
	 */
	const tileAsk = function( box, adapter ) {

		// A panel that shows tiles outside of a sheet brings its adapter: the request goes through it, the tokens are kept apart from the page panel's, and its dir is the one the picture is asked at
		const via = adapter ?? S.adapter;
		const locale = adapter === undefined ? S.locale : adapter.base().locale;
		// A block has one draft for its picture, whichever variant is shown: another variant is asked for under the token the block has, so that the drafts of the session are those of the blocks
		const variant = box.dataset.variant ?? '';
		const key = ( adapter === undefined ? '' : adapter.panel+ '|' )+ box.dataset.block+ '|'+ locale;
		const held = S.tiles[key];
		const dir = adapter === undefined ? S.dir : adapter.dir ?? S.dir;

		if( box.querySelector('iframe') !== null )
			return;

		if( held !== undefined && held.variant === variant && Date.now() < held.until ) {
			tileFrame( box, held, dir );
			return;
		}

		via.call( 'tile', Object.assign( via.base(), { key : box.dataset.block, variant : variant, page : S.page, token : held === undefined ? '' : held.token } ), function( status, response ) {

			if( status !== 200 )
				return;

			delete S.tiles[key];
			S.tiles[key] = { token : response.token, query : response.query, address : response.address, variant : variant, until : Date.now() + response.ttl * 1000 - GRACE };

			Object.keys( S.tiles ).slice( 0, Math.max( 0, Object.keys( S.tiles ).length - TILES ) ).forEach( function( old ) { delete S.tiles[old] } );

			if( box.isConnected !== false && box.querySelector('iframe') === null )
				tileFrame( box, S.tiles[key], dir );
		} );
	};

	/**
	 *	A block of the dialog: the button that puts it in, with its picture, its name, what it is for and where it comes from. A block that is left out because a feature is
	 *	off is no button: it says which one
	 *
	 */
	const tileOf = function( entry, pick ) {

		const item = el( 'li', 'builder-tile'+ ( entry.off === null ? '' : ' builder-tile--off' ) );
		const thumb = el( 'span', 'builder-tile-thumb' );
		const text = el( 'span', 'builder-tile-text' );
		const name = el( 'strong', 'builder-tile-name', localized( entry.name ) );
		const about = el( 'span', 'nino-admin-hint builder-tile-about', localized( entry.description ) );
		const note = entry.off !== null ? word( 'insert/off', entry.off.map( localized ).join(', ') ) : '';
		const described = [];

		thumb.setAttribute( 'aria-hidden', 'true' );
		about.id = 'builder-tile-'+ entry.key+ '-about';

		if( localized( entry.description ) !== localized( entry.name ) )
			described.push( about.id );
		text.appendChild( name );

		// A block that block.json leaves out of the choice is offered to an account that sees what is hidden, and says so
		if( entry.unlisted === true ) {

			const mark = el( 'span', 'nino-admin-badge builder-tile-hidden', word('variant/hidden') );

			mark.dataset.state = 'muted';
			text.appendChild( mark );
		}

		// Where the block comes from is a quiet second line under its name - words in the colour of a hint, no label of its own
		text.appendChild( el( 'span', 'nino-admin-hint builder-tile-origin', originWord( entry.origin ) ) );

		if( localized( entry.description ) !== localized( entry.name ) )
			text.appendChild( about );

		if( note !== '' ) {

			const line = el( 'span', 'nino-admin-hint builder-tile-note', note );

			line.id = 'builder-tile-'+ entry.key+ '-note';
			described.push( line.id );
			text.appendChild( line );
		}

		if( entry.off !== null ) {
			item.appendChild( thumb );
			item.appendChild( text );
			return item;
		}

		const button = el( 'button', 'builder-tile-pick' );

		// The variants of a block are chosen in the tile, beside its button: the picture shows the one that is chosen, and the button puts that one in
		const listed = Array.isArray( entry.variants ) === true ? entry.variants : [];
		const forms = listed.length > 1 ? listed : [];
		// The first form that can be put in is chosen: the standard form, which the server lists first, unless it needs a feature that is off. A block that is left with one form to choose
		// puts that one in, whatever it is - block.tpl or a variant, whose root then carries its mark
		const open = listed.find( function( form ) { return ( form[2] ?? [] ).length === 0 } );
		let chosen = open === undefined ? '' : open[0];

		thumb.dataset.block = entry.key;
		thumb.dataset.variant = chosen;
		button.type = 'button';
		button.dataset.block = entry.key;
		button.setAttribute( 'aria-label', word( 'insert/pick', localized( entry.name ) ) );
		button.setAttribute( 'aria-describedby', described.join(' ') );
		button.addEventListener( 'click', function() { pick( entry, chosen ) } );
		button.appendChild( thumb );
		button.appendChild( text );
		item.appendChild( button );

		if( forms.length > 0 ) {

			const field = Nino.adminUi.selectField( { key : 'tile:'+ entry.key, label : word('label/variant'), options : forms.map( function( form ) { return { value : form[0], label : formShown( form ) } } ), value : chosen, className : 'nino-admin-field builder-tile-forms', onChange : function( value ) {

				chosen = value;
				thumb.dataset.variant = value;
				Array.from( thumb.querySelectorAll('iframe') ).forEach( function( frame ) { frame.remove() } );
				tileAsk( thumb );
			} } );

			Array.from( field.querySelectorAll('option') ).forEach( function( option ) {
				option.disabled = ( forms.find( function( form ) { return form[0] === option.value } )[2] ?? [] ).length > 0;
			} );
			item.appendChild( field );
		}

		return item;
	};

	// The words a list of blocks may carry as its note (Builder::NOTES), each with the sentence of the dialog that says it
	const OFFER_NOTES = { 'import' : 'insert/note-import' };

	/**
	 *	The dialog: the categories as tabs - the arrows walk them - and the blocks of the one that is chosen, each as a tile. A block that is chosen closes the dialog,
	 *	is asked for and put in; Cancel and Escape give the focus back to what opened it
	 */
	const insertDialog = function( catalog, place, opener, from ) {

		const body = el( 'div', 'builder-insert-body' );
		const strip = el( 'div', 'nino-admin-tabs nino-admin-tabs--bar builder-cats' );
		const panel = el( 'div', 'nino-admin-tabpanel builder-tiles' );
		const by = {};
		const buttons = {};
		let picked = null;
		let looking = null;

		catalog.categories.forEach( function( category ) { by[category] = [] } );
		catalog.blocks.forEach( function( entry ) {
			if( by[entry.group] !== undefined )
				by[entry.group].push( entry );
		} );

		const cats = [ 'all' ].concat( catalog.categories.filter( function( category ) { return by[category].length > 0 } ) );

		by.all = catalog.blocks.filter( function( entry ) { return by[entry.group] !== undefined } );

		const close = function( entry, variant ) {

			picked = { entry : entry, variant : variant ?? '' };

			const dialog = body.closest('dialog');

			if( dialog !== null )
				dialog.close();
		};

		const draw = function( category ) {

			S.category = category;

			if( looking !== null )
				looking.disconnect();

			panel.innerHTML = '';
			panel.setAttribute( 'aria-labelledby', 'builder-cat-'+ category );

			const list = el( 'ul', 'builder-tilelist' );

			by[category].forEach( function( entry ) {																																													list.appendChild( tileOf( entry, close ) ) } );
			panel.appendChild( list );

			const boxes = Array.from( list.querySelectorAll('.builder-tile-thumb[data-block]') );

			looking = typeof wn.IntersectionObserver === 'function' ? new wn.IntersectionObserver( function( seen ) {

				seen.forEach( function( entry ) {

					if( entry.isIntersecting === true ) {
						looking.unobserve( entry.target );
						tileAsk( entry.target );
					}
				} );
			}, { rootMargin : '120px' } ) : null;

			boxes.forEach( function( box ) {
				if( looking === null )
					tileAsk( box );
				else
					looking.observe( box );
			} );
		};

		body.appendChild( el( 'p', 'nino-admin-hint builder-insert-note', word('insert/note') ) );

		// Where a feature took blocks out of the dialog, the answer says why in a word the panel knows: the sentence says where the blocks are to be had, and with no block left it stands for the empty state of a category
		const offered = typeof catalog.note === 'string' && Object.prototype.hasOwnProperty.call( OFFER_NOTES, catalog.note ) === true ? OFFER_NOTES[catalog.note] : '';

		if( offered !== '' )
			body.appendChild( el( 'p', 'nino-admin-hint builder-insert-note builder-insert-offer', word( offered ) ) );

		if( by.all.length === 0 ) {

			if( offered === '' )
				body.appendChild( Nino.adminUi.emptyState( word('insert/empty') ) );
		}
		else {

			strip.setAttribute( 'role', 'tablist' );
			strip.setAttribute( 'aria-label', word('insert/categories') );
			panel.id = 'builder-cat-panel';
			panel.setAttribute( 'role', 'tabpanel' );

			cats.forEach( function( category ) {

				const tab = el( 'button', 'nino-admin-tab builder-cat', word( 'insert/cat-'+ category ) );

				tab.type = 'button';
				tab.id = 'builder-cat-'+ category;
				tab.setAttribute( 'role', 'tab' );
				tab.setAttribute( 'aria-controls', 'builder-cat-panel' );
				buttons[category] = tab;
				strip.appendChild( tab );
			} );

			const active = cats.indexOf( S.category ) !== -1 ? S.category : cats[0];

			Nino.adminUi.buttonRow( buttons, active, draw, 'aria-selected' );
			body.appendChild( strip );
			body.appendChild( panel );
			draw( active );
		}

		Nino.adminUi.choiceDialog( {
			title			: word('insert/title'),
			message		: word('insert/note'),
			content		: body,
			size			: 'wide',
			className	: 'builder-insert-dialog',
			opener		: opener,
			choices		: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' } ],
			onChoose	: function() {

				if( looking !== null )
					looking.disconnect();

				if( picked !== null )
					put( picked.entry, place, from, picked.variant );
			},
		} );

		// The dialog has its own scrolling content, where the browser puts the focus: the arrows are the tabs' - the active one has it
		if( buttons[S.category] !== undefined )
			buttons[S.category].focus();
	};

	// The block that was chosen is asked for - its tree, its texts in every language - and put in; what the server says of it is what stands
	const put = function( entry, place, from, variant ) {

		api( 'block', { key : entry.key, variant : variant ?? '' }, function( status, response ) {

			if( status !== 200 ) {
				S.view.bar.line.error( status, response );
				return;
			}

			if( insert( place, response, from, entry.name ) === true )
				S.view.bar.line.idle( word( 'msg/inserted', localized( entry.name ) ) );
			else
				S.view.bar.line.fail( word('error/insert') );
		} );
	};

	/**
	 *	Open the dialog at a place: the blocks are asked for once for a page that is open, and kept
	 *
	 *	@param		{Object}		place					One of points()
	 *	@param		{Element}		opener				What has the focus back when the dialog is closed
	 *	@param		{string}		from					Where the action was started: outline or frame
	 */
	const openInsert = function( place, opener, from ) {

		if( S.view === null )
			return;

		if( S.catalog !== null ) {
			insertDialog( S.catalog, place, opener, from );
			return;
		}

		api( 'blocks', {}, function( status, response ) {

			if( status !== 200 ) {
				S.view.bar.line.fail( Nino.adminUi.api.errorText( status, response, '/_admin/builder/error/blocks' ) );
				return;
			}

			S.catalog = response;
			insertDialog( response, place, opener, from );
		} );
	};

	/**
	 *	What a save says of the languages that were given the text of the working language: for which languages, from which language, for which parts
	 *
	 *	@param		{Array}			filled				[ { locale, parts } ]
	 *
	 *	@return		{string}
	 */
	const filledSentence = function( filled ) {

		return word( 'msg/filled', filled.map( function( entry ) { return Nino.adminUi.localeName( entry.locale ) } ).join(', '), Nino.adminUi.localeName( S.locale ), Array.from( new Set( [].concat( ...filled.map( function( entry ) { return entry.parts } ) ) ) ).join(', ') );
	};

	/**
	 *	The sheet the editor works on: a page of the site - which is what the panel of the Builder opens - or a block, a draft whose top level is that one block and that has no page,
	 *	no outline and no frames. Everything that takes the draft to a place - where the requests go and what they carry, where "back" leads, the address and the name of the
	 *	panel, which level of the screen is shown, whether there is a last state - is the adapter's, so that another panel can work on a sheet of its own with the same
	 *	code. The adapter of a page is what the panel has always done
	 *
	 *	@return		{Object}									{ panel, level, call( action, payload, done, extra ), base(), go( parts, options ), href( parts ), set( parts ), show(), back( advanced ), fail( level, status, response ), restore } - and, for a sheet that is
	 *														not a page: readOnly (nothing of it is changed), sources: 'block' (the dialog of a source offers what a block can carry), uploads: false (a picture
	 *														is no file here), props: 'panel' (the properties of a component open in the column beside the preview of the extended view, not in a lightbox),																																			badge ({ text, reason }: a quiet badge beside the state in the bar, for a sheet that is only looked at), buttons ([ { key, label, name, onPress } ] more of the bar), reload() (what the conflict of a save does to load the sheet anew), code (what stands quietly behind the name in the title: the key of the block), taken() (the names of texts and places that a new source may not take: those the other templates of the block read)
	 */
	const pageAdapter = {
		panel		: 'builder',
		level		: 'builder-page',
		restore	: true,
		call		: function( action, payload, done, extra ) { Nino.admin.builder.call( action, payload, done, extra ) },
		base		: function() { return { template : S.template, locale : S.locale } },
		go			: function( parts, options ) { Nino.admin.builder.go( parts, options ) },
		href		: function( parts ) { return Nino.admin.router.href( 'builder', parts ) },
		set			: function( parts ) { Nino.admin.router.set( 'builder', parts ) },
		show		: function() { Nino.adminUi.showLevel( 'builder-page', { focus : false } ) },
		fail		: function( level, status, response ) { Nino.admin.builder.fail( level, status, response ) },

		// Where "back" goes from the view and the name it says: a page goes to the list. The page that is left is asked about first (go() guards it)
		back		: function() {
			return { parts : [], name : word('label/pages'), keep : false, block : false };
		},
	};

	S.adapter = pageAdapter;

	const api = function( action, payload, done, extra ) {

		const body = Object.assign( S.adapter.base(), payload );

		// A sheet that keeps more than a tree puts it into what it sends, and sends the tree in the form the server takes
		if( typeof S.adapter.out === 'function' )
			S.adapter.out( action, body );

		S.adapter.call( action, body, done, extra );
	};

	// The pictures that are put aside for the places of a block of the project are kept by this panel, whichever panel holds the sheet: the request names the block as the adapter of the sheet says
	const apiPictures = function( action, payload, done, extra ) {
		Nino.admin.builder.call( action, Object.assign( S.adapter.base(), payload ), done, extra );
	};

	// The pictures a person chose, as the server takes them: the slot a source reads and the file that was made for it
	const picturesNow = function() {

		const out = {};

		Object.keys( S.pictures ).forEach( function( uri ) {
			out[uri] = { label : S.pictures[uri].label, width : S.pictures[uri].width, height : S.pictures[uri].height };

			if( typeof S.pictures[uri].placeholder === 'string' )
				out[uri].placeholder = S.pictures[uri].placeholder;

			if( typeof S.pictures[uri].file === 'string' )
				out[uri].file = S.pictures[uri].file;
		} );

		return out;
	};

	// The files that were uploaded and are given up - the draft is thrown away, the page is saved and some were not the ones given -: the server takes away the ones no slot reads
	const release = function() {

		const files = S.staged;

		S.staged = [];

		if( files.length > 0 && S.template !== '' )
			api( 'unstage', { files : files }, function() {} );
	};

	// What the server answers after a save or a restore, and an open: the page as it stands now
	const take = function( response ) {

		const previous = S.extra ?? {};

		S.top = normalize( fixAttrs( response.tree ) );
		S.extra = {};

		// The schemas come first: what a sheet keeps beside the tree is made from the answer with them - which component is the root of the block is a word of its schema
		S.schemas = response.schemas ?? S.schemas;

		// What a sheet keeps beside the tree is made from the answer, before the draft is told from the saved
		if( typeof S.adapter.took === 'function' )
			S.adapter.took( response, previous );

		S.shared = response.shared ?? S.shared;
		S.uses = response.uses ?? S.uses;
		S.level = response.level ?? S.level;
		S.findings = response.findings ?? {};
		S.pendingVariants = response.variants ?? [];
		S.typeTitles = response.titles ?? S.typeTitles;
		S.links = response.links ?? S.links;
		learn( response.schemas ?? {} );
		// An answer with no texts is an empty list in JSON: the texts are a map, and a text that is typed is a key of it
		S.texts = Array.isArray( response.texts ) === true || response.texts === undefined || response.texts === null ? {} : response.texts;
		S.known = Object.assign( {}, S.known, response.known );
		S.stamp = response.stamp;
		S.last = response.last ?? 0;
		S.unback = response.unback ?? '';
		S.sources = response.sources;
		S.pending = response.sources;
		S.pictures = {};
		S.saved = stateOf();
		S.savedSnap = snap();
		S.savedTexts = clone( S.texts );
		S.copies = {};
		S.inserted = {};
		S.images = response.images ?? S.images;
		S.oldIds = idsOf( S.top, new Set() );

		if( Array.isArray( response.slots ) === true )
			S.slots = response.slots;
	};

	// The words that are not the ones the server holds: a key that is new, a language whose text was changed - the rest stays as it was written
	const changedTexts = function() {

		const out = {};

		Object.keys( S.texts ).forEach( function( key ) {
			Object.keys( S.texts[key] ).forEach( function( locale ) {

				if( S.savedTexts[key] === undefined || S.savedTexts[key][locale] !== S.texts[key][locale] ) {
					out[key] = out[key] ?? {};
					out[key][locale] = S.texts[key][locale];
				}
			} );
		} );

		return out;
	};

	const send = function( token, done ) {
		api( 'preview', { tree : S.top, texts : S.texts, slots : S.copies, pictures : picturesNow(), inserted : insertedNow(), token : token, look : null, page : S.page }, function( status, response ) {

			if( status === 200 ) {
				S.pending = response.sources;
				S.address = response.address;
				S.findings = response.findings ?? {};
				S.pendingVariants = response.variants ?? [];

				// The pictures a block has of its own were made for the draft: a draft that is thrown away gives them up like the pictures that were uploaded
				( response.staged ?? [] ).forEach( function( file ) {
					if( S.staged.indexOf( file ) === -1 )
						S.staged.push( file );
				} );

				if( S.mode === 'advanced' && S.tree !== null )
					S.tree.update( itemsNow() );
			}

			done( status, response );
		} );
	};

	const save = function( done ) {

		const forced = S.force;
		const pressed = S.view !== null && dc.activeElement === S.view.bar.save;

		S.force = false;
		S.saving = true;
		endEdit( true );

		api( 'save', { tree : S.top, texts : changedTexts(), slots : S.copies, pictures : picturesNow(), inserted : insertedNow(), base : S.stamp, force : forced }, function( status, response ) {

			S.saving = false;

			if( status === 200 ) {

				release();
				take( response );

				// A text that is new and was written in one language is the text of the others as well, until it is written there: the bar says so, once
				if( Array.isArray( response.filled ) === true && response.filled.length > 0 )
					S.view.bar.line.idle( filledSentence( response.filled ) );

				S.view.preview.schedule();
				done( true );
				paint();

				// The pressed button is off now and takes the focus with it: it goes to the state of the bar
				if( pressed === true && ( dc.activeElement === null || dc.activeElement === dc.body ) ) {
					S.view.bar.state.tabIndex = -1;
					S.view.bar.state.focus();
				}

				return;
			}

			if( status === 409 && /^(?:builder|blocks)_changed$/.test( ( response ?? {} ).code ) === true ) {

				done( false );
				Nino.adminUi.conflict( {
					message			: Nino.adminUi.api.errorText( status, response, '/_admin/builder/error/save' ),
					opener			: S.view.bar.save,
					onOverwrite : function() {
						S.force = true;
						S.view.bar.press();
					},
					onReload		: function() {

						if( typeof S.adapter.reload !== 'function' ) {
							openPage( S.target, S.origin, function() {} );
							return;
						}

						holdProperties();
						S.adapter.reload();
					},
					onCancel		: function() { S.view.bar.line.dirty() },
				} );
				return;
			}

			S.view.bar.line.error( status, response );
			done( false );
		} );
	};

	// The last state takes the place of this one, and this one becomes the last: the question is asked, as it is wherever an editor does the same
	const askRestore = function( opener ) {

		Nino.adminUi.confirm( 'destructive', {
			title		: word('confirm/restore-title'),
			message	: word('confirm/restore-message'),
			yes			: word('confirm/restore-title'),
			no			: Nino.adminUi.text('/_admin/common/label/cancel'),
			kind		: 'danger',
			opener	: opener,
			onChoose : function( ok ) {
				if( ok === true )
					restore( opener );
			},
		} );
	};

	const restore = function( opener ) {

		api( 'restore', { base : S.stamp, force : S.force }, function( status, response ) {

			S.force = false;

			if( status === 200 ) {

				S.undo = [];
				S.redo = [];
				take( response );
				S.view.bar.line.idle( Array.isArray( response.missingFrames ) === true && response.missingFrames.length > 0 ? word( 'msg/restored-frame', response.missingFrames.join(', ') ) : word('msg/restored') );
				S.view.preview.flush();
				paint();
				return;
			}

			if( status === 409 && /^(?:builder|blocks)_changed$/.test( ( response ?? {} ).code ) === true ) {

				Nino.adminUi.conflict( {
					message			: Nino.adminUi.api.errorText( status, response, '/_admin/builder/error/save' ),
					opener			: opener,
					onOverwrite : function() {
						S.force = true;
						restore( opener );
					},
					onReload		: function() { openPage( S.target, S.origin, function() {} ) },
					onCancel		: function() {},
				} );
				return;
			}

			S.view.bar.line.error( status, response );
		} );
	};

	// The working language moved, whoever moved it: unsaved input is asked about first (Save writes it in the language it was typed in), then the page is opened again
	// in the new one at the place it was left. A page that Discard closed on the way is opened again
	const followLanguage = function( locale ) {

		// A sheet of a block is the panel's that brought it: that panel follows the language, and there is no page here to open again
		if( S.sheet === 'block' )
			return;

		if( S.ready === false ) {

			const left = S.dropped;

			S.dropped = null;

			if( Nino.admin.builder.ready === true )
				Nino.admin.builder.reload( left === null ? undefined : function() { Nino.admin.builder.go( left ) } );

			return;
		}

		if( locale === S.locale )
			return;

		Nino.admin.dirty.guard( [ 'builder' ], function() {
			Nino.admin.builder.reload( function() { openPage( targetOf( here().parts ) ?? S.target, S.origin, function() {} ) } );
		}, function() { Nino.admin.workLocale.set( S.locale ) } );
	};

	// Discard of the choice of a language: the shell closes the page, its address is kept for the moment it does
	const dropDraft = function() {

		S.dropped = S.at;
		wn.setTimeout( function() { S.dropped = null }, 0 );
		discard();
	};

	// A button of the bar that has done its work and has nothing left to do is no place for the focus: it goes to the one that undoes it, or to Save
	const settle2 = function( pressed, other ) {

		const buttons = S.view.buttons;
		const to = buttons[pressed].disabled === false ? buttons[pressed] : ( buttons[other].disabled === false ? buttons[other] : S.view.bar.save );

		to.focus();
	};

	// The width the page is laid out at, for each width of the preview
	const layoutsOf = function( advanced ) {
		return advanced === true ? Object.assign( {}, LAYOUT, { desktop : DESKTOP } ) : LAYOUT;
	};

	// Where "back" goes from the view: the adapter of the sheet says
	const backOf = function( advanced ) {
		return S.adapter.back( advanced );
	};

	// What the page in the frame stands for, for the switchboard between the views: the elements of a block by its key, and the key of the block an element is part of
	const elementsOfKey = function( key ) {

		const block = S.found === null ? undefined : S.found.blocks.find( function( candidate ) { return candidate.key === key } );

		return block === undefined ? [] : block.elements;
	};

	// The extended view: the elements of the page that stand for a component of the block - every repetition of it where it stands in a loop - and the component an element is
	// part of, the innermost one, both by the place in the block
	const elementsOfRel = function( rel ) {

		if( S.found === null || rootAt() === -1 )
			return [];

		const abs = absOf( rel );

		return S.found.all.filter( function( entry ) { return entry.path === abs } ).reduce( function( all, entry ) { return all.concat( entry.elements ) }, [] );
	};

	const relInPage = function( element ) {

		const root = String( rootAt() );
		let best = null;

		if( S.found === null || rootAt() === -1 )
			return null;

		S.found.all.forEach( function( entry ) {

			const inside = entry.path === root || entry.path.indexOf( root+ '.' ) === 0;

			if( inside === true && entry.elements.some( function( held ) { return held.contains( element ) } ) === true && ( best === null || entry.path.length > best.path.length ) )
				best = entry;
		} );

		return best === null ? null : ( best.path === root ? 'root' : best.path.slice( root.length + 1 ) );
	};

	const keyInPage = function( element ) {

		// A bar, a place or the pencil stands in the shadow of one element, which the page takes for the element that holds the pointer: it is the block of that bar
		if( ( S.host !== null && element === S.host ) || ( S.penHost !== null && element === S.penHost ) )
			return S.overBar === '' ? null : S.overBar;

		const block = S.found === null ? undefined : S.found.blocks.find( function( candidate ) {
			return candidate.elements.some( function( inside ) { return inside.contains( element ) } );
		} );

		return block === undefined ? null : block.key;
	};

	// The way back from a view: the page goes to the list, a sheet of another panel to where its adapter leads
	const leaveExtended = function( advanced, way ) {
		S.adapter.go( way.parts );
	};

	// The view that is on the screen is left: what it asked of the page in the frame and of the other views stops
	const leaveView = function() {

		if( S.view === null )
			return;

		S.view.preview.stop();

		if( S.view.board !== null )
			S.view.board.leave();
	};

	const build = function( level ) {

		level.innerHTML = '';

		// The extended view goes back to the page it is of - or the frame -, the page to the list
		const advanced = S.mode === 'advanced';
		const layouts = layoutsOf( advanced );
		const way = backOf( advanced );
		const home = way.parts;
		const settings = el( 'div', 'builder-column' );
		const buttons = {};
		const gl = { tree : null, rail : el( 'div', 'builder-rail' ), lit : [], first : null };

		// The widths are the devices of them - the phone, the tablet, the desktop: the pictures are the workbench's, their names stay the names of the steps and their tooltips
		const tools = Nino.adminUi.previewTools( {
			icons		: true,
			width		: S.width,
			onWidth	: function( name ) {
				S.width = name;
				S.chosen = true;
				S.view.preview.width( name );
			},
			// The draft is drawn again, and not the last one that was sent: what was typed in a text is no change that sends a draft, and the page that is loaded again
			// would not show it
			onReload	: function() {
				S.stale = true;
				S.view.preview.flush();
			},
		} );

		S.tools = tools;

		// What a sheet puts beside the name of the sheet - an icon and a word each, for what is about the sheet as a whole
		const beside = {};
		const besideList = ( S.adapter.context ?? [] ).map( function( entry ) {

			const one = Nino.adminUi.button( entry.label, function( event ) { entry.onPress( event ) }, { small : true, icon : entry.icon, name : entry.name, className : 'builder-context-button' } );

			one.dataset.key = entry.key;
			beside[entry.key] = one;

			return one;
		} );

		// "Appearance of this page": for the one who designs a page - its look, the header and the footer it has - beside its name
		if( S.sheet === 'page' && advanced === false && S.level >= DESIGN ) {

			const frames = Nino.adminUi.iconButton( 'panels-top-left', word('frames/page'), function( event ) { openPageFrames( event.currentTarget ) }, { small : true, className : 'builder-context-button' } );

			frames.dataset.key = 'frames';
			beside.frames = frames;
			besideList.push( frames );
		}

		const context = Nino.adminUi.contextBar( {
			panel	: Nino.adminUi.panelName( level ),
			panelLabel	: false,
			title	: S.sheet === 'block' ? S.name : ( advanced === true ? blockTitle() : S.name ),
			code	: S.sheet === 'block' ? ( S.adapter.code ?? '' ) : ( advanced === true ? '' : S.template+ '.tpl' ),
			back	: {
				to			: way.name,
				href		: S.adapter.href( home ),
				onClick	: function() { leaveExtended( advanced, way ) },
			},
			icons	: besideList,
			tools	: tools.el,
			within	: level,
		} );

		const back = context.querySelector('.nino-admin-back-link');

		back.id = 'builder-back-list';
		Nino.adminUi.localeBadge( S.locale, context );

		if( way.keep === true )
			back.setAttribute( 'data-keep-draft', '' );

		const bar = Nino.adminUi.saveBar( {
			id			: 'builder-bar',
			buttons	: [
				{ key : 'undo', label : word('label/undo'), name : word('label/undo'), onPress : function() { undo(); settle2( 'undo', 'redo' ) } },
				{ key : 'redo', label : word('label/redo'), name : word('label/redo'), onPress : function() { redo(); settle2( 'redo', 'undo' ) } },
			].concat( S.adapter.buttons ?? [] ),
			onSave		: save,
			onRestore	: askRestore,
		} );

		bar.buttons.undo.insertBefore( Nino.adminUi.icon('undo-2'), bar.buttons.undo.firstChild );
		bar.buttons.redo.insertBefore( Nino.adminUi.icon('redo-2'), bar.buttons.redo.firstChild );
		buttons.undo = bar.buttons.undo;
		buttons.redo = bar.buttons.redo;

		( S.adapter.buttons ?? [] ).forEach( function( extra ) { buttons[extra.key] = bar.buttons[extra.key] } );

		Object.keys( beside ).forEach( function( key ) {
			bar.buttons[key] = beside[key];
			buttons[key] = beside[key];
		} );

		// A sheet that is only looked at has nothing to save, and says so beside the state: a quiet badge with the reason as its tooltip and for a screen reader
		if( S.adapter.readOnly === true )
			bar.save.hidden = true;

		if( S.adapter.badge !== undefined && S.adapter.badge !== null && bar.state !== undefined && bar.state !== null && bar.state.parentNode !== null ) {

			const badge = el( 'span', 'nino-admin-badge builder-state-badge' );

			badge.dataset.state = 'muted';
			badge.title = S.adapter.badge.reason;
			badge.appendChild( el( 'span', '', S.adapter.badge.text ) );
			badge.appendChild( el( 'span', 'nino-admin-sr-only', ' - '+ S.adapter.badge.reason ) );
			bar.state.parentNode.insertBefore( badge, bar.state.nextSibling );
		}

		// The outline: the blocks of the page as a tree - the place above the first one where the page has no head, and below it the rows -, in the column at the left of the surface
		if( advanced === false ) {

			const body = el( 'div', 'builder-outline builder-tree-pane' );

			gl.first = Nino.adminUi.button( word('label/insert-short'), function() {

				const spot = firstSpot();

				if( spot !== undefined )
					openInsert( spot, gl.first, 'outline' );
			}, { className : 'nino-admin-btn--small builder-insert', name : word('label/insert-short') } );
			gl.first.hidden = true;
			gl.tree = Nino.adminUi.tree( {
				id			: 'builder-outline',
				label		: word('label/outline'),
				items		: [],
				onSelect	: function( id ) { selectBlock( id, true ) },
				onAction	: function( key, id ) { rowAction( key, id, dc.activeElement !== null && gl.tree.el.contains( dc.activeElement ) === true ? dc.activeElement : gl.tree.el ) },
				onHover		: function( id ) { S.view.board.outline.set( id ) },
			} );

			// Alt and an arrow moves the block of the row the focus is in, as in the page
			gl.tree.el.addEventListener( 'keydown', function( event ) {

				const row = event.target.closest === undefined ? null : event.target.closest('li[data-id]');

				if( event.altKey === true && ( event.key === 'ArrowUp' || event.key === 'ArrowDown' ) && row !== null && atOf( row.dataset.id ) !== -1 ) {
					event.preventDefault();
					move( atOf( row.dataset.id ), event.key === 'ArrowUp' ? -1 : 1, 'outline' );
				}
			} );
			body.appendChild( gl.first );
			body.appendChild( gl.tree.el );
			gl.body = body;
		}

		const split = Nino.adminUi.split( {
			id			: advanced === true ? 'builder-split-extended' : 'builder-split',
			fill		: true,
			settingsWidth	: S.adapter.props === 'panel' ? 'wide' : undefined,
			settings	: advanced === true ? settings : undefined,
			aside		: advanced === true ? undefined : { content : gl.body, label : word('label/outline'), rail : gl.rail, collapsed : true },
			preview		: { src : 'about:blank', title : word('label/preview-title'), width : layouts[S.width] ?? undefined },
			onLoad		: instrument,
			onView		: function( view ) {

				if( view === 'preview' && S.chosen === false && split.frame.parentNode.getBoundingClientRect().width < NARROW ) {
					S.width = 'mobile';
					tools.setWidth( 'mobile' );
					S.view.preview.width( 'mobile' );
				}
			},
		} );

		const preview = Nino.adminUi.previewFrame( {
			split		: split,
			send		: send,
			widths	: layouts,
			mark		: 'loose',
			address	: function( query ) { return S.dir+ S.address+ ( S.address.indexOf('?') === -1 ? '?' : '&' )+ query },
			onError	: function( status, response ) { bar.line.error( status, response ) },
		} );

		if( typeof wn.ResizeObserver === 'function' )
			new wn.ResizeObserver( function() { if( S.place !== null ) S.place() } ).observe( split.frame.parentNode );

		// What the pointer or the focus is on, in every view that shows the blocks: the outline, its strip and the frame of the page are joined by one switchboard
		let board = null;

		if( advanced === false ) {

			const sync = Nino.adminUi.hoverSync();
			const inOutline = sync.join( function( key ) { lightOutline( key ) } );
			const marks = preview.marks( {
				elements	: elementsOfKey,
				keyAt			: keyInPage,
				onHover		: function( key ) {
					S.hot = key === null ? '' : key;

					if( S.paintBars !== null )
						S.paintBars();

					inPage.set( key );
				},
			} );
			const inPage = sync.join( function( key ) { marks.highlight( key ) } );

			board = {
				outline	: inOutline,
				page		: inPage,
				leave		: function() {
					marks.stop();
					inOutline.leave();
					inPage.leave();
				},
			};
		}
		else {

			// The tree, the page in the frame and the line of the path show the same component: what the pointer or the focus is over in one is marked in the others - the page
			// shows the chosen component where nothing is pointed at, and every repetition of a pattern of a loop where the pattern is
			const sync = Nino.adminUi.hoverSync();
			let pointed = null;
			const inTree = sync.join( function( key ) {
				if( S.tree !== null )
					S.tree.highlight( key );
			} );
			const marks = preview.marks( {
				elements	: elementsOfRel,
				keyAt			: relInPage,
				// The innermost component under the pointer has the quiet frame of the workbench in the page, and the same one is lit in the tree - a workbench without the option draws none
				hover			: true,
				onHover		: function( key ) { inPage.set( key ) },
			} );
			const inPage = sync.join( function( key ) {
				pointed = key;
				marks.highlight( key === null ? ( S.marked === '' ? null : S.marked ) : key );
			} );

			board = {
				tree		: inTree,
				page		: inPage,
				show		: function( scroll ) { marks.highlight( pointed === null && S.marked !== '' ? S.marked : pointed, { scroll : scroll === true } ) },
				refresh	: function() { marks.refresh() },
				leave		: function() {
					marks.stop();
					inTree.leave();
					inPage.leave();
				},
			};
		}

		S.found = null;
		S.paintBars = null;
		S.penFocus = null;
		S.penHost = null;
		S.host = null;
		S.hot = '';
		S.focus = '';
		S.gl = advanced === true ? null : gl;
		S.view = { level : level, split : split, preview : preview, bar : bar, buttons : buttons, title : context.querySelector('.nino-admin-contextbar-title'), kind : S.mode, board : board, tools : tools };

		if( advanced === true )
			split.words( { settings : word('adv/tree'), preview : word('label/preview') } );

		level.appendChild( context );
		level.appendChild( split.el );
		level.appendChild( bar.el );

		if( typeof Nino.admin.dirty === 'object' ) Nino.admin.dirty.register( S.adapter.panel, bar.entry( { discard : dropDraft, saving : function() { return S.saving === true } } ) );

		if( advanced === true )
			drawLeft();

		paint();
		preview.flush();
		preview.width( S.width );
	};

	// Restore is on the bar where the page has a last state, and off - with the reason - where this account may not put it back
	const paintBar = function( view ) {

		view.bar.set( { dirty : isDirty(), restorable : S.last > 0 } );

		// The reason stands beside the button, where it is read, and not in its title alone
		const off = S.last > 0 && S.unback !== '';

		if( off === true ) {
			view.bar.restore.disabled = true;
			view.bar.restore.title = word('msg/no-restore');
		}

		if( off === true || view.note !== undefined ) {
			view.note = view.note ?? view.bar.el.insertBefore( el( 'span', 'nino-admin-hint builder-restore-note' ), view.bar.restore );
			view.note.textContent = off === true ? word('msg/no-restore') : '';
		}
	};

	// The work is dropped: the page as it is saved
	// The pictures that were put aside for the places of a block and are not wanted - the draft is given up, the sheet is left, another one came for the place - are let go of
	const dropStaged = function( tokens ) {

		// A file that two places hold - the copy of a component with an own picture takes the file of the original - is let go when the last of them lets go: the places that are still
		// there are counted against the places that ask
		const held = S.extra !== undefined && S.extra !== null && S.extra.ownChosen !== undefined ? Object.keys( S.extra.ownChosen ).map( function( spot ) { return S.extra.ownChosen[spot] } ) : [];
		const files = Array.from( new Set( tokens.filter( function( token ) {
			return typeof token === 'string' && token !== '' && held.filter( function( other ) { return other === token } ).length <= tokens.filter( function( one ) { return one === token } ).length;
		} ) ) );

		if( files.length === 0 || S.sheet !== 'block' || S.adapter.readOnly === true )
			return;

		apiPictures( 'picture-drop', { files : files }, function() {} );
	};

	// The picture that a person chose for a place of a block and did not save is drawn in the page where the place is: from the file that was put aside, which the panel gives as an
	// address of data to the session and the block it was put aside for - the page the server draws has the placeholder of the kernel, and no address of the site is made for the file
	const paintOwn = function() {

		if( S.sheet !== 'block' || S.found === null || S.extra === undefined || S.extra === null || S.extra.ownChosen === undefined )
			return;

		Object.keys( S.extra.ownChosen ).forEach( function( spot ) {

			const token = S.extra.ownChosen[spot];

			if( typeof token !== 'string' || token === '' )
				return;

			const url = S.ownUrls[token];

			if( url === undefined ) {

				if( S.ownAsked[token] === true )
					return;

				S.ownAsked[token] = true;
				apiPictures( 'picture-show', { file : token }, function( status, response ) {

					if( status === 200 && typeof response.url === 'string' ) {
						S.ownUrls[token] = response.url;
						paintOwn();
					}
				} );

				return;
			}

			( S.sources ?? [] ).forEach( function( entry ) {

				if( entry.kind !== 'image' || typeof entry.key !== 'string' )
					return;

				const parts = entry.key.split('/');

				if( parts.length !== 5 || detailKey( parts[3], parts[4] ) !== spot )
					return;

				const found = S.found.all.find( function( candidate ) { return candidate.path === entry.path } );

				if( found === undefined )
					return;

				found.elements.forEach( function( element ) {

					const picture = element.matches !== undefined && element.matches('img') === true ? element : ( element.querySelector === undefined ? null : element.querySelector('img') );

					if( picture !== null ) {
						picture.removeAttribute('srcset');
						picture.setAttribute( 'src', url );
					}
				} );
			} );
		} );
	};

	// What a sheet has put aside and not saved
	const stagedNow = function() {
		return S.extra !== undefined && S.extra !== null && S.extra.ownChosen !== undefined ? Object.keys( S.extra.ownChosen ).map( function( place ) { return S.extra.ownChosen[place] } ) : [];
	};

	const discard = function() {

		if( S.ready === false )
			return;

		dropStaged( stagedNow() );

		// The draft goes back to what was saved: its tree, its words and what a sheet keeps beside them - the variants of a block, its details - from the copy made when it was
		// saved, since the form the question is asked in is only that: a sheet whose variants were changed is no more changed once they are given up
		const was = S.savedSnap ?? snap();

		S.top = clone( was.top );
		S.texts = clone( was.texts );
		S.extra = clone( was.extra ?? {} );
		S.copies = {};
		S.inserted = {};
		S.pictures = {};
		S.undo = [];
		S.redo = [];
		release();
		paint();
	};

	// The address of the list: the pages
	const tabParts = function() {
		return [];
	};

	const templateOf = function( part ) {

		return /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test( part ) === true ? 'page-'+ part : '';
	};

	const addressOf = function( template ) {

		return template.replace( /^page-/, '' );
	};

	/**
	 *	Open a sheet of the kind block: a draft whose top level is one block, with no page, no outline and no frames. The panel that works on it brings its adapter - where
	 *	the requests go, where "back" leads, the name of the panel - and the draft in the form of the answer of an opened page: tree, texts, sources, schemas, known,
	 *	images, slots, stamp, level, locale. The tree view of that block is drawn into the level the adapter names, with the line of its path, the marks that join the views, the
	 *	frame with the page of the block, the lightbox of its components and the steps of Undo
	 *
	 *	@param		{Object}		adapter				As pageAdapter, with template (the name its words are filed under), name and, where the address has a first part, slug
	 *	@param		{Object}		draft					The answer of an opened page, for one block
	 *
	 *	@return		{boolean}									Whether the sheet is open: false where the draft has no block
	 */
	const openSheet = function( adapter, draft ) {

		// The same sheet drawn anew - the working language moved, and the panel that follows it asked to hold the place - keeps the properties open that were open in the column: the same
		// component, in the new language. What was held is used once, by the sheet of the same template, and goes stale after ten seconds
		const held = S.hold;
		const kept = held !== null && held.template === adapter.template && Date.now() - held.at < 10000 ? held : null;

		S.hold = null;

		if( S.box !== null && S.box.panel === true && S.box.left !== true )
			S.box.unlisten();

		S.box = null;
		leaveView();
		release();

		const page = dc.getElementById('builder-page');

		// The page of the pane of the pages is gone with it - its view was drawn into that level, which the sheet of another panel takes for itself: the pane shows its list when it is shown
		// next time, and no empty page
		if( page !== null && adapter.level !== 'builder-page' ) {

			page.innerHTML = '';

			if( dc.getElementById('builder-list') !== null )
				Nino.adminUi.showLevel( 'builder-list', { focus : false } );
		}

		S.sheet = 'block';
		S.adapter = adapter;
		S.fits = {};
		S.opened++;
		S.ready = false;
		S.built = false;
		S.template = adapter.template;
		S.page = '';
		S.origin = null;
		S.named = {};
		S.selected = '';
		S.staged = [];
		S.dir = draft.dir ?? '';
		S.dim = draft.dim ?? 'frame';
		S.address = draft.address ?? '/';
		S.locale = draft.contentLocale ?? draft.locale ?? S.locale;
		S.fresh = draft.fresh ?? {};
		S.locales = draft.locales ?? [];
		S.native = draft.native ?? '';
		S.catalog = null;
		S.tiles = {};
		S.undo = [];
		S.redo = [];
		S.name = adapter.name ?? '';
		S.extra = kept !== null && kept.edited !== undefined ? { edited : kept.edited } : {};
		take( draft );

		const block = S.top.find( function( node ) { return kindOf( node ) === 'block' } );

		if( block === undefined || idOf( block ) === '' )
			return false;

		S.adv = { slug : adapter.slug ?? '', block : idOf( block ) };
		S.mode = 'advanced';
		S.tree = null;
		S.mark = null;
		S.ready = true;
		S.stale = true;
		S.target = null;
		build( dc.getElementById( adapter.level ) );
		S.built = true;
		adapter.show();
		S.at = partsOf();
		adapter.set( S.at );

		if( kept !== null && kept.rel !== null && relNode( kept.rel ) !== null && openProperties( rootAt(), kept.rel, null ) === true && kept.advancedOpen === true && S.box !== null ) {
			S.box.advancedOpen = true;
			S.box.draw();
		}

		return true;
	};

	// The sheet is about to be drawn anew - the working language moved, a conflict is answered with "Reload": the variant that is edited is the one that is edited then, and the component whose
	// properties are open in the column is the one that is open again
	const holdProperties = function() {
		const open = S.box !== null && S.box.panel === true && S.box.left !== true;

		S.hold = S.sheet === 'block' ? { template : S.template, rel : open === true ? S.box.rel : null, advancedOpen : open === true ? S.box.advancedOpen : false, edited : ( S.extra ?? {} ).edited, at : Date.now() } : null;
	};

	// The sheet is left: the editor is the page panel's again, with nothing open
	const closeSheet = function() {

		if( S.sheet === 'page' )
			return;

		if( S.box !== null && S.box.panel === true )
			S.box.unlisten();

		dropStaged( stagedNow() );
		leaveView();
		release();

		// What the sheet drew is no more: a view of the page that is drawn next has the ids of the bar and the split to itself
		const drawn = dc.getElementById( S.adapter.level );

		if( drawn !== null )
			drawn.innerHTML = '';

		S.sheet = 'page';
		S.extra = {};
		S.adapter = pageAdapter;
		S.ready = false;
		S.built = false;
		S.view = null;
		S.adv = null;
		S.mode = 'basic';
		S.template = '';
		S.top = [];
		S.undo = [];
		S.redo = [];
		S.found = null;
		S.tree = null;
		S.box = null;
	};

	/**
	 *	Open a template: the page as the server has it, drawn on the screen, its draft asked for
	 *
	 *	@param		{Array|null}	origin				The address the extended view of a frame goes back to; null where that is the page the address shows it on
	 *	@param		{Function}	done					Called with whether it was opened
	 */
	const openPage = function( target, origin, done ) {

		closeSheet();

		const template = target.template;

		// The block that is chosen is a block of the page that is open
		if( template !== S.template )
			S.selected = '';

		leaveView();

		S.ready = false;
		S.built = false;
		S.template = template;
		S.page = target.page;
		S.origin = origin;
		S.named = {};

		Nino.admin.builder.call( 'open', { template : template, page : target.page, locale : Nino.admin.workLocale.current }, function( status, response ) {

			const level = dc.getElementById('builder-page');

			if( status !== 200 ) {
				Nino.admin.builder.fail( level, status, response );
				Nino.adminUi.showLevel( 'builder-page', { focus : false } );
				done( false );
				return;
			}

			// The language moved while the page was on its way: it is asked for again in the language of the workbench
			if( response.contentLocale !== Nino.admin.workLocale.current ) {
				openPage( target, origin, done );
				return;
			}

			S.staged = [];
			S.dir = response.dir;
			S.dim = response.dim;
			S.address = response.address;
			S.locale = response.contentLocale;
			S.fresh = response.fresh ?? {};
			S.locales = response.locales;
			S.native = response.native;
			S.catalog = null;
			S.tiles = {};
			S.undo = [];
			S.redo = [];
			S.name = nameOfPage( template );
			take( response );
			S.ready = true;
			S.stale = true;
			S.target = target;
			show( target );
			done( true );
		} );
	};

	/**
	 *	What an address names: the page, and - for an address of the form #builder/<page>/<block> that the extended view used to have - the block of it that is marked where the
	 *	page opens. A frame is no address of this panel; the editor of the blocks has it
	 *
	 *	@param		{Array}			parts				[ page, block ]
	 *
	 */
	const blockOf = function( parts ) {

		const router = Nino.admin.router;

		// The call of the head and of the foot of the page are words; any other block is a key
		if( router.isWord( parts, 1, 'header' ) === true || router.isWord( parts, 1, 'footer' ) === true )
			return parts[1];

		return router.wordOf( parts, 1 ) === '' && /^[a-z][a-z0-9-]*$/.test( parts[1] ?? '' ) === true ? parts[1] : '';
	};

	const targetOf = function( parts ) {

		const template = templateOf( parts[0] ?? '' );

		if( template === '' )
			return null;

		return { mode : 'basic', template : template, page : '', slug : addressOf( template ), block : blockOf( parts ) };
	};

	/**
	 *	Show what an address names: the page as it is written on. A block the address names - the old address of the extended view of it - is marked in the page; one that is not
	 *	there is told, and the page stays as it is
	 *
	 *	@param		{Object}		target				As targetOf() answers
	 */
	const show = function( target ) {

		const level = dc.getElementById( S.adapter.level );

		S.adv = null;
		S.mode = 'basic';
		S.tree = null;
		S.mark = null;

		if( S.built === false || S.view === null || S.view.kind !== 'basic' ) {

			leaveView();

			build( level );
			S.built = true;
		}

		S.adapter.show();
		S.at = [ addressOf( S.template ) ];
		S.adapter.set( S.at );

		if( target.block !== '' ) {

			if( atOf( target.block ) !== -1 )
				selectBlock( target.block, true );
			else
				told( word('msg/no-block') );
		}

		// The focus goes where the move says: on the title of the page that was opened
		const wanted = S.focusNext;

		S.focusNext = '';

		if( wanted === 'page' ) {

			S.view.title.setAttribute( 'tabindex', '-1' );
			S.view.title.focus();
		}

		S.focusFrom = '';
	};

	const nameOfPage = function( template ) {

		const page = S.list.pages.find( function( candidate ) { return candidate.template === template } );

		if( page !== undefined )
			return page.name;

		return template === 'frame-header' ? word('word/frame-header') : ( template === 'frame-footer' ? word('word/frame-footer') : template );
	};

	// --- the extended view: the tree of a block and the settings of a component ----------------------------------------------------

	// The index in the top level of the tree of the block the view is about: the block with its id - a frame has one block, its first - or -1 where it is gone
	const rootAt = function() {

		const block = S.box !== null ? S.box.block : ( S.adv !== null ? S.adv.block : null );

		if( block === null )
			return -1;

		return S.top.findIndex( function( node ) {
			return kindOf( node ) === 'block' && idOf( node ) === block;
		} );
	};

	// A position in the block - 'root' for the block itself, else the indices in each level, the blanks counted - as the position in the tree of the page
	const absOf = function( rel ) {
		return String( rootAt() )+ ( rel === 'root' ? '' : '.'+ rel );
	};

	const relNode = function( rel ) {
		return rootAt() === -1 ? null : nodeAt( absOf( rel ) );
	};

	const parentOf = function( rel ) {
		return rel.indexOf('.') === -1 ? 'root' : rel.slice( 0, rel.lastIndexOf('.') );
	};

	const indexOfRel = function( rel ) {
		return Number( rel.slice( rel.lastIndexOf('.') + 1 ) );
	};

	const childOf = function( rel, at ) {
		return rel === 'root' ? String( at ) : rel+ '.'+ at;
	};

	// Whether a node of a level is a piece of it - a call, a fill or words - and not the blanks that lay it out
	const isPiece = function( node ) {
		return node.n !== undefined || node.f !== undefined || ( node.t !== undefined && BLANKS.test( node.t ) === false );
	};

	// The id a component reads its words under: its own, or the nearest one above it
	const scopeOf = function( rel ) {

		let node = S.top[rootAt()];
		let scope = idOf( node );

		if( rel === 'root' )
			return scope;

		for( const part of rel.split('.') ) {

			node = ( node.c ?? [] )[ Number( part ) ];

			if( node === undefined )
				return scope;

			if( node.n !== undefined && idOf( node ) !== '' )
				scope = idOf( node );
		}

		return scope;
	};

	// Where a component reads its first word, as the server tells of the page: the kind of the source, its key, the format and whether it is written here
	const sourceOf = function( rel ) {

		const node = relNode( rel );
		const schema = node === null ? undefined : S.schemas[node.n];

		if( schema === undefined || schema.source === 'none' )
			return null;

		const given = node.a ?? {};
		const format = typeof given.format === 'string' && given.format !== '' ? given.format : ( schema.format !== '' ? schema.format : 'plain' );
		const written = typeof node.s === 'string' ? node.s : '';

		if( schema.source === 'text' && typeof given.text === 'string' )
			return { kind : 'fixed', key : '', written : 'text', format : format, editable : true };

		const scope = scopeOf( rel );
		const key = written.charAt(0) === '~' && written !== '~' && scope !== '' ? '/template/'+ S.template+ '/'+ scope+ '/'+ written.slice( 1 ) : ( written.charAt(0) === '/' && schema.source !== 'link' ? written : '' );

		return { kind : schema.source, key : key, written : written, format : format, editable : schema.source === 'text' && key.indexOf( '/template/'+ S.template+ '/' ) === 0 };
	};

	// The words of a component for a title: its kind and, where it has a text of its own, the beginning of it
	const ownText = function( node, rel, most ) {

		const source = node.n !== undefined && S.schemas[node.n] !== undefined && S.schemas[node.n].source === 'text' ? sourceOf( rel ) : null;

		if( source === null )
			return '';

		return shortened( source.kind === 'fixed' ? ( node.a ?? {} ).text : ( source.key === '' ? '' : textOf( source.key ) ), most );
	};

	const titleOfRel = function( rel ) {

		const node = relNode( rel );

		if( node === null )
			return '';

		return node.n === undefined ? word('word/free') : ( S.schemas[node.n] === undefined ? word( 'word/call', node.n ) : kindName( node ) );
	};

	// The next piece of the level of a component, before it or behind it: its index there, -1 for none
	// Whether a node of a level is a locked piece: free markup, a fill or a call that has no schema - the pieces that follow one another are one unit
	const lockedNode = function( node ) {
		return isPiece( node ) === true && ( node.n === undefined || S.schemas[node.n] === undefined );
	};

	// The nodes a component or a unit takes in its level: the node itself, or the locked pieces that follow one another with nothing but blanks between
	const runAt = function( list, at ) {

		if( lockedNode( list[at] ) === false )
			return [ at, at ];

		let from = at;
		let to = at;

		for( let before = at - 1; before >= 0; before-- ) {

			if( isPiece( list[before] ) === false )
				continue;

			if( lockedNode( list[before] ) === false )
				break;

			from = before;
		}

		for( let after = at + 1; after < list.length; after++ ) {

			if( isPiece( list[after] ) === false )
				continue;

			if( lockedNode( list[after] ) === false )
				break;

			to = after;
		}

		return [ from, to ];
	};

	// The next piece of the level of a component, before it or behind it - past the whole unit where it is one -: its index there, -1 for none
	const siblingAt = function( rel, direction ) {

		const parent = relNode( parentOf( rel ) );
		const list = parent === null || Array.isArray( parent.c ) === false ? [] : parent.c;
		const run = runAt( list, indexOfRel( rel ) );

		for( let next = direction < 0 ? run[0] - 1 : run[1] + 1; next >= 0 && next < list.length; next += direction )
			if( isPiece( list[next] ) === true )
				return next;

		return -1;
	};

	// What the register has against a place of the tree, as one sentence
	const hintOf = function( abs ) {

		const found = S.findings[abs];

		if( found === undefined )
			return undefined;

		// The words are the ones the schema gives: the label of the attribute and of the component, and of the look - never the key
		const node = nodeAt( abs ) ?? {};
		const schema = node.n === undefined ? undefined : S.schemas[node.n];
		const attribute = function( name ) { return schema !== undefined && schema.attributes[name] !== undefined ? localized( schema.attributes[name].label ) : name };
		const component = function( name ) {

			const own = Nino.content.getText( '/_admin/builder/kind/'+ name );

			return own !== '' ? own : ( S.schemas[name] !== undefined ? localized( S.schemas[name].label ) : name );
		};
		const say = function( entry ) {

			if( entry[0] === 'outside' || entry[0] === 'foreign' )
				return word( 'finding/'+ entry[0], attribute( entry[1] ) );

			if( entry[0] === 'look' )
				return schema === undefined || labelOfLook( schema.lookLabels, entry[1] ) === '' ? word('finding/look-plain') : word( 'finding/look', lookLabel( schema, entry[1] ) );

			// The detail of an addition is its word, or the two words of one axis joined by a plus: it is no name of a component
			if( entry[0] === 'mod' )
				return entry[1].indexOf( '+' ) === -1 ? word( 'finding/mod', modShown( schema, entry[1] ) ) : word( 'finding/mod-axis', ...entry[1].split( '+', 2 ).map( function( one ) { return modShown( schema, one ) } ) );

			if( entry[0] === 'unknown' )
				return entry[2] === undefined ? word( 'finding/nofeature', component( entry[1] ) ) : word( 'finding/unknown', component( entry[1] ), localized( entry[2] ) );

			return word( 'finding/'+ entry[0], component( entry[1] ) );
		};

		return { text : found.map( say ).join(' '), state : 'warn' };
	};

	// The word of a look: the label the register gives it, else the word of this panel for the standard one, else ''
	const labelOfLook = function( labels, look ) {

		if( labels !== undefined && labels !== null && labels[look] !== undefined && labels[look] !== null )
			return localized( labels[look] );

		return Nino.content.getText( '/_admin/builder/look/'+ look );
	};

	const lookLabel = function( schema, look ) {
		return labelOfLook( schema.lookLabels, look ) || look;
	};

	const actionsOf = function( rel, container, editable ) {

		const list = [];
		const title = titleOfRel( rel );

		// A sheet that is only looked at has the properties of a component to read and nothing to do with it
		if( S.adapter.readOnly === true )
			return editable === true ? [ { key : 'edit', icon : 'pencil', name : word( 'label/edit-component', title ) } ] : [];

		if( container === true )
			list.push( { key : 'add', icon : 'plus', name : word( 'label/add-in', title ) } );

		if( rel !== 'root' ) {
			list.push( { key : 'up', icon : 'arrow-up', name : word( 'label/up-comp', title ), disabled : siblingAt( rel, -1 ) === -1 } );
			list.push( { key : 'down', icon : 'arrow-down', name : word( 'label/down-comp', title ), disabled : siblingAt( rel, 1 ) === -1 } );
		}

		// What the register knows has its properties in the lightbox: the pieces that are locked have none
		if( editable === true )
			list.push( { key : 'edit', icon : 'pencil', name : word( 'label/edit-component', title ) } );

		// Duplicate, copy and paste stand after the pencil. They are for what the register knows and has a place in a container: the block itself is no component of a
		// container, the call of html is no one's to write - the dialog of the places does not offer it either - and a locked piece is taken whole or not at all. What a place takes is the server's to say (the same answer as the dialog of the places): where it said no,
		// the button is grey with the reason, and where it has not been asked yet the button is on and the press asks
		// The icons are Lucide's copy, clipboard-copy and clipboard-paste. The tree draws an action by an icon of the workbench's own set (ICONS of Nino.admin.js); a name the set has
		// not is drawn as a button with a word and no text, so the two clipboard icons have to be in that set for the row to show them
		if( rel !== 'root' && editable === true && S.schemas[ relNode( rel ).n ].markup !== true ) {

			const inside = relNode( rel );
			const whole = lockedInside( inside ) === false;
			const fitting = function( name ) { return S.fits[ absOf( parentOf( rel ) )+ '|'+ name ] ?? '' };
			const reason = function( why ) { return why === '' ? '' : ': '+ word( 'offer/why-'+ why ) };
			const duplicateOff = whole === false || fitting( inside.n ) !== '';
			const pasteOff = S.clip === null || fitting( S.clip.node.n ) !== '';

			list.push( { key : 'duplicate', icon : 'copy', name : word( 'label/duplicate-comp', title )+ ( whole === false ? ': '+ word('copy/locked') : reason( fitting( inside.n ) ) ), disabled : duplicateOff } );
			list.push( { key : 'copy', icon : 'clipboard-copy', name : word( 'label/copy-comp', title )+ ( whole === true ? '' : ': '+ word('copy/locked') ), disabled : whole === false } );
			list.push( { key : 'paste', icon : 'clipboard-paste', name : word( 'label/paste-comp', title )+ ( S.clip === null ? ': '+ word('copy/empty') : reason( fitting( S.clip.node.n ) ) ), disabled : pasteOff } );
		}

		if( rel !== 'root' )
			list.push( { key : 'remove', icon : 'trash-2', name : word( 'label/remove-comp', title ), danger : true } );

		return list;
	};

	// The note at the right of an entry: the width of a column - the one every screen has - and the look where it is not the standard one
	const metaOf = function( node, schema ) {

		const parts = [];
		const width = schema.attributes.size !== undefined && schema.attributes.size.responsive === true ? widthsOf( ( node.a ?? {} ).size )[''] : '';
		const look = typeof ( node.a ?? {} ).look === 'string' ? node.a.look : '';

		// A share of the row is a number and says so; auto and fill are words of the schema, and not a share
		if( width !== '' )
			parts.push( /^\d+$/.test( width ) === true ? width+ ' %' : attrWord( schema.attributes.size, width ) );

		if( look !== '' && look !== schema.standard )
			parts.push( lookLabel( schema, look ) );

		return parts.join(' · ');
	};

	// What a loop shows, in a note: the title of the type of its elements and how they are sorted
	const loopNote = function( node, schema, rel ) {

		const type = typeof node.s === 'string' && node.s.charAt(0) === '/' ? typeTitle( node.s ) : '';
		const sort = schema.attributes.sort !== undefined && typeof ( node.a ?? {} ).sort === 'string' && node.a.sort !== '' ? word( 'sort/by', sortSentence( typeof node.s === 'string' ? node.s : '', node.a.sort ) ) : '';

		return [ type, sort, loopCount( node, rel ) ].filter( function( part ) { return part !== '' } ).join(' · ');
	};

	// --- the sort of a loop, in words -------------------------------------------------------------------------------------

	// The most steps a sort has: the first orders, and where two are equal the next decides
	// How long a strip of variants rests before its choice is asked for, in milliseconds
	const VARIANT_REST = 450;

	const SORT_STEPS = 3;

	// What a field is for the words of its direction: a date is newest and oldest, a number smallest and largest, anything else a text from A to Z
	const sortKind = function( type ) {
		return type === 'date' || type === 'datetime' ? 'date' : ( type === 'integer' || type === 'double' ? 'number' : 'text' );
	};

	// The sort attribute as steps - `-date,title` is the field date reversed and then title - and whether the list can show it: a field the type does not have, the word
	// random, an empty step or more steps than the list takes are shown as they are written
	const sortSteps = function( value, names ) {

		const steps = [];
		let exact = true;

		String( value ?? '' ).split(',').forEach( function( part ) {

			const word = part.trim();

			if( word === '' )
				return;

			const reverse = word.charAt(0) === '-';
			const field = reverse === true ? word.slice( 1 ) : word;

			if( names.indexOf( field ) === -1 )
				exact = false;

			steps.push( { field : field, reverse : reverse } );
		} );

		// No sort at all is a list of no steps; a part that is empty in a written list (a stray comma) is none the list can show
		if( String( value ?? '' ).trim() === '' )
			return { steps : steps, exact : true };

		return { steps : steps, exact : exact === true && steps.length <= SORT_STEPS && String( value ?? '' ).trim().split(',').every( function( part ) { return part.trim() !== '' } ) };
	};

	const sortWritten = function( steps ) {
		return steps.map( function( step ) { return ( step.reverse === true ? '-' : '' )+ step.field } ).join(',');
	};

	// The name of a field the way the project gives it: the label of the model, the word for the three the elements all have, else the name
	const fieldWord = function( type, name ) {

		const info = S.fieldInfo[type];
		const label = info === undefined ? undefined : info.labels[name];

		if( typeof label === 'string' && label !== '' )
			return label;

		return [ 'id', 'uri', 'slug' ].indexOf( name ) !== -1 ? word( 'source/field-'+ name ) : name;
	};

	// The direction of a step in words that fit the field: "A to Z" for a text, "newest first" for a date, "smallest first" for a number
	const directionWord = function( type, name, reverse ) {

		const info = S.fieldInfo[type];

		return word( 'sort/'+ ( reverse === true ? 'desc' : 'asc' )+ '-'+ sortKind( info === undefined ? '' : info.types[name] ) );
	};

	// The sort of a loop in a sentence: where it is the order the elements were made in, and else its steps - a step that runs against the grain is told how
	const sortSentence = function( type, value ) {

		if( String( value ?? '' ).trim() === '' )
			return word('sort/none');

		const info = S.fieldInfo[type];
		const read = sortSteps( value, info === undefined ? [] : Object.keys( info.types ) );

		if( read.exact !== true )
			return String( value );

		return read.steps.map( function( step ) { return fieldWord( type, step.field )+ ( step.reverse === true || sortKind( info.types[step.field] ) === 'date' ? ' ('+ directionWord( type, step.field, step.reverse )+ ')' : '' ) } ).join(', ');
	};

	// How many elements a loop shows, counted from the page in the frame: the first component inside it is drawn once for each element. None where there is no page to count in
	const loopCount = function( node, rel ) {

		const count = loopElements( node, rel );

		return count === null || count === 0 ? '' : ( count === 1 ? word('adv/element') : word( 'adv/elements', count ) );
	};

	// How often the first component inside a loop is on the page, null where there is nothing to count in
	const drawnOf = function( node, rel ) {

		if( S.found === null )
			return null;

		const list = node.c ?? [];

		for( let at = 0; at < list.length; at++ )
			if( isPiece( list[at] ) === true && list[at].n !== undefined && S.schemas[list[at].n] !== undefined ) {

				const abs = absOf( childOf( rel, at ) );

				return S.found.all.filter( function( entry ) { return entry.path === abs } ).length;
			}

		return null;
	};

	// The number of elements a loop shows: one repetition of it. A table draws its first component once more in its head, which is no element; a loop inside another loop is
	// drawn once for each element of the outer one, and the number told is of one of them
	const loopElements = function( node, rel ) {

		let count = drawnOf( node, rel );

		if( count === null )
			return null;

		const schema = S.schemas[node.n];

		if( schema !== undefined && schema.preview === 'table' && count > 0 )
			count--;

		for( let up = parentOf( rel ), seen = rel; seen !== 'root' && up !== undefined; seen = up, up = parentOf( up ) ) {

			const outer = relNode( up );

			if( outer !== null && outer.n !== undefined && S.schemas[outer.n] !== undefined && S.schemas[outer.n].loop === true ) {

				const times = drawnOf( outer, up );

				if( times !== null && times > 1 )
					count = Math.round( count / times );

				break;
			}
		}

		return count;
	};

	// The finding of a loop whose sort the list cannot show - a field the type has not, the word random, too many steps: the row of the tree says it as the lightbox does
	const unsortable = function( node, schema ) {

		if( schema === undefined || schema.loop !== true || S.level < DESIGN || typeof node.s !== 'string' || S.fieldInfo[node.s] === undefined )
			return undefined;

		const given = typeof ( node.a ?? {} ).sort === 'string' ? node.a.sort : '';

		return given.trim() === '' || sortSteps( given, Object.keys( S.fieldInfo[node.s].types ) ).exact === true ? undefined : word( 'sort/unknown', given );
	};

	// The entry of the tree for a component or for a piece that is locked, and for everything inside it
	const itemOf = function( node, rel ) {

		const schema = node.n === undefined ? undefined : S.schemas[node.n];
		const children = [];

		if( schema !== undefined ) {

			const list = node.c ?? [];

			for( let at = 0; at < list.length; at++ ) {

				if( isPiece( list[at] ) === false )
					continue;

				// A unit of locked pieces is one entry
				children.push( itemOf( list[at], childOf( rel, at ) ) );
				at = runAt( list, at )[1];
			}
		}

		const entry = {
			id			: rel,
			kind		: titleOfRel( rel ),
			icon		: schema === undefined ? 'code' : schema.icon,
			children	: children,
			open		: true,
			locked	: schema === undefined,
			finding	: hintOf( absOf( rel ) ) ?? unsortable( node, schema ),
			actions	: actionsOf( rel, schema !== undefined && schema.container === true, schema !== undefined ),
		};

		if( schema === undefined )
			return entry;

		entry.name = ownText( node, rel, 40 );
		entry.meta = metaOf( node, schema );

		// A value that comes from a field of the element - its first word, or an attribute, begins with a dot - is the field, and no text of its own; the word before the field
		// of an attribute is the attribute's
		const fieldsRead = [];

		if( typeof node.s === 'string' && node.s.charAt(0) === '.' ) {
			entry.source = node.s;
			fieldsRead.push( node.s );
		}
		else
			Object.keys( schema.attributes ).forEach( function( name ) {

				const given = ( node.a ?? {} )[name];

				if( [ 'text', 'link', 'image' ].indexOf( schema.attributes[name].type ) !== -1 && typeof given === 'string' && /^\.[A-Za-z][A-Za-z0-9_-]*$/.test( given ) === true && fieldsRead.length === 0 ) {
					entry.source = { field : given, label : localized( schema.attributes[name].label ) };
					fieldsRead.push( given );
				}
			} );

		// A field that the type of the loop does not have is the commonest mistake in a loop: the row says so
		const type = fieldsRead.length === 0 ? null : loopOf( rel );

		if( type !== null && type !== '' && Array.isArray( S.fields[type] ) === true ) {

			const missing = fieldsRead.find( function( written ) { return [ 'id', 'uri', 'slug', 'lang' ].indexOf( written.slice( 1 ) ) === -1 && S.fields[type].indexOf( written.slice( 1 ) ) === -1 } );

			if( missing !== undefined )
				entry.finding = { text : word( 'finding/nofield', missing.slice( 1 ), typeTitle( type ) ), state : 'warn' };
		}

		// What is inside a loop is drawn for each element: the type is told in the tag where the loop stands in another
		if( schema.loop === true )
			entry.loop = { detail : loopNote( node, schema, rel ), type : typeof node.s === 'string' && node.s.charAt(0) === '/' ? typeTitle( node.s ) : '' };

		return entry;
	};

	const itemsNow = function() {

		const node = rootAt() === -1 ? undefined : S.top[rootAt()];

		return node === undefined ? [] : [ itemOf( node, 'root' ) ];
	};

	// The parts of an address of the extended view: the page and the block
	const partsOf = function() {
		return [ S.adv.slug, S.adv.block ];
	};

	// A line for the bar of the page, where there is one
	const told = function( text ) {

		if( S.view !== null )
			S.view.bar.line.idle( text );
	};

	// The place of a node is where the blanks that lay it out stand: the node goes, with the blanks in front of it where there are, else the ones behind it
	const takeOut = function( list, from, to ) {

		const blank = function( node ) { return node.t !== undefined && node.n === undefined && BLANKS.test( node.t ) === true };

		if( from > 0 && blank( list[from - 1] ) === true )
			list.splice( from - 1, to - from + 2 );
		else if( to + 1 < list.length && blank( list[to + 1] ) === true )
			list.splice( from, to - from + 2 );
		else
			list.splice( from, to - from + 1 );
	};

	const moveComponent = function( rel, direction ) {

		if( S.adapter.readOnly === true )
			return false;

		const here = relNode( rel );

		if( rel === 'root' || here === null || here === undefined )
			return false;

		const to = siblingAt( rel, direction );
		const list = relNode( parentOf( rel ) ).c;
		const mine = runAt( list, indexOfRel( rel ) );

		if( to === -1 )
			return false;

		const other = runAt( list, to );
		const first = direction < 0 ? other : mine;
		const second = direction < 0 ? mine : other;
		let at = first[0];

		// The two runs change places with the blanks between them where they were: a unit is moved whole, and a call is moved past it whole
		change( function() {
			list.splice( first[0], second[1] - first[0] + 1, ...list.slice( second[0], second[1] + 1 ), ...list.slice( first[1] + 1, second[0] ), ...list.slice( first[0], first[1] + 1 ) );
		} );

		if( direction > 0 )
			at = first[0] + ( second[1] - second[0] + 1 ) + ( second[0] - first[1] - 1 );

		S.advFocus = childOf( parentOf( rel ), at );
		S.marked = S.advFocus;

		return true;
	};

	// A unit of locked pieces is taken out only after the question, as a block is: what is in it is nobody's to write again here
	const askRemoveUnit = function( rel, opener ) {

		if( S.adapter.readOnly === true )
			return false;

		Nino.adminUi.confirm( 'destructive', {
			title		: word('confirm/unit-title'),
			message	: word('confirm/unit-message'),
			yes			: word('confirm/unit-title'),
			no			: Nino.adminUi.text('/_admin/common/label/cancel'),
			kind		: 'danger',
			opener	: opener,
			onChoose : function( ok ) {
				if( ok === true )
					removeComponent( rel );
			},
		} );
	};

	const removeComponent = function( rel ) {

		if( S.adapter.readOnly === true )
			return false;

		if( rel === 'root' || relNode( rel ) === null )
			return false;

		const list = relNode( parentOf( rel ) ).c;
		const title = titleOfRel( rel );
		const run = runAt( list, indexOfRel( rel ) );

		// Taking a component out asks nothing: the undo brings it back; a unit of locked pieces goes whole
		change( function() { takeOut( list, run[0], run[1] ) } );
		S.advFocus = parentOf( rel );
		told( word( 'msg/component-removed', title ) );

		return true;
	};


	// --- duplicate, copy and paste of a component ----------------------------------------------------------------------------------------------

	// What a component reads that is a source of its scope: `~name` as its first word or as the value of an attribute - a text, a picture, a link the block keeps under that name
	const SOURCE_NAME = /^~[A-Za-z0-9_-]+$/;

	const refsOf = function( node ) {

		const found = [];
		const take = function( value ) {
			if( typeof value === 'string' && SOURCE_NAME.test( value ) === true )
				found.push( value.slice(1) );
		};

		take( node.s );

		if( node.a !== undefined && node.a !== null && Array.isArray( node.a ) === false )
			Object.keys( node.a ).forEach( function( key ) { take( node.a[key] ) } );

		return found;
	};

	// The names the tree reads, as scope/name: a scope is the nearest id at or above the component that reads
	const readNow = function() {

		const set = new Set();
		const walk = function( nodes, scope ) {

			nodes.forEach( function( node ) {

				if( node.n === undefined )
					return;

				const here = idOf( node ) !== '' ? idOf( node ) : scope;

				refsOf( node ).forEach( function( name ) { set.add( here+ '/'+ name ) } );
				walk( node.c ?? [], here );
			} );
		};

		walk( S.top, '' );

		return set;
	};

	// The places of the pictures a sheet keeps details of (the lab's sheet of a block): spot => { label, placeholder, width, height }, undefined where the sheet has none
	const placeDetails = function() {
		return S.extra !== undefined && S.extra !== null && S.extra.details !== undefined && S.extra.details !== null && S.extra.details.images !== undefined && S.extra.details.images !== null ? S.extra.details.images : undefined;
	};

	// The key of the block the sheet is of: what a file that was put aside is held to
	const blockKey = function() {
		return typeof S.adapter.base === 'function' ? String( S.adapter.base().key ?? '' ) : '';
	};

	// The address the preview draws the saved own picture of a place from, '' where it shows a placeholder (an address of data) or nothing
	const savedPicture = function( key ) {

		const entry = ( S.sources ?? [] ).find( function( one ) { return one.kind === 'image' && one.key === key } );
		const found = entry === undefined || S.found === null || S.found === undefined ? undefined : S.found.all.find( function( one ) { return one.path === entry.path } );
		const element = found === undefined ? undefined : found.elements.find( function( one ) { return one.matches !== undefined && one.matches('img') === true || ( one.querySelector !== undefined && one.querySelector('img') !== null ) } );
		const picture = element === undefined ? null : ( element.matches('img') === true ? element : element.querySelector('img') );
		const source = picture === null ? '' : String( picture.getAttribute('src') ?? '' );

		return source.indexOf('data:') === 0 ? '' : source;
	};

	/**
	 *	A component with its children and with what its sources hold - their texts in every language, the pictures of its places, the slots of the pictures that are saved - as
	 *	a package that can be put in at another place, in this sheet or in the sheet of another block. A package is a deep copy: the sheet it was made from can change after
	 *
	 *	@param		{string}		rel						The place of the component in the block
	 */
	const capture = function( rel ) {

		const node = relNode( rel );
		const pack = { node : clone( node ), template : S.template, block : blockKey(), opened : S.opened, scope : scopeOf( parentOf( rel ) ), texts : {}, pictures : {}, slots : {}, details : {}, own : {}, schemas : {}, known : {} };
		const images = placeDetails();
		const walk = function( at, scope ) {

			if( at.n === undefined )
				return;

			const here = idOf( at ) !== '' ? idOf( at ) : scope;

			// The sheet of another block knows what its own tree has: the package brings what the kinds in it are
			if( S.schemas[at.n] !== undefined )
				pack.schemas[at.n] = clone( S.schemas[at.n] );

			if( S.known[at.n] !== undefined )
				pack.known[at.n] = clone( S.known[at.n] );

			refsOf( at ).forEach( function( name ) {

				const tail = here+ '/'+ name;
				const key = '/template/'+ S.template+ '/'+ tail;

				if( S.texts[key] !== undefined )
					pack.texts[tail] = clone( S.texts[key] );

				if( S.pictures[key] !== undefined )
					pack.pictures[tail] = clone( S.pictures[key] );

				if( S.slots.indexOf( key ) !== -1 )
					pack.slots[tail] = key;

				// A place of a picture of a block of the library: its label in each language, its placeholder and its size are the sheet's details, and its own picture is a file that
				// is put aside for it (chosen, not saved yet) or one that the block has (saved: the preview draws it from an address of the site)
				const spot = images === undefined ? '' : detailKey( here, name );

				if( spot !== '' && images[spot] !== undefined ) {

					pack.details[tail] = clone( images[spot] );
					delete pack.details[tail].used;

					const chosen = S.extra.ownChosen === undefined ? undefined : S.extra.ownChosen[spot];

					if( typeof chosen === 'string' && chosen !== '' )
						pack.own[tail] = { token : chosen };
					else if( chosen === undefined && S.extra.own !== undefined && S.extra.own[spot] !== undefined && savedPicture( key ) !== '' )
						pack.own[tail] = { url : savedPicture( key ) };
				}
			} );

			( at.c ?? [] ).forEach( function( inner ) { walk( inner, here ) } );
		};

		walk( node, pack.scope );

		return pack;
	};

	/**
	 *	Put a package behind a component, in the same container, as a component of its own: the ids by the rule of a copy - the first free one of the name, and what is inside
	 *	begins with it - and each source it reads under a name that is free in its scope, with the words of the original under it. The stand of the answer is one step of the undo
	 *
	 *	@param		{Object}		pack					What capture() made
	 *	@param		{string}		rel						The component it is put behind
	 *
	 *	@return		{string}									The place of what was put in, '' where it could not be made
	 */
	const insertPack = function( pack, rel, done ) {

		const parentRel = parentOf( rel );
		const taken = idsOf( S.top, new Set() );
		const map = {};
		let failed = false;

		// What the kinds are: a sheet that has no tree of them does not know them
		Object.keys( pack.known ).forEach( function( name ) { S.known[name] = S.known[name] ?? clone( pack.known[name] ) } );
		Object.keys( pack.schemas ).forEach( function( name ) { S.schemas[name] = S.schemas[name] ?? clone( pack.schemas[name] ) } );

		// Each part of the package that has an id is made new by the rule of a copy: a part without one is the same part, and what it holds is looked at for ids
		const remake = function( node ) {

			if( node.n === undefined )
				return node;

			const id = idOf( node );

			if( id === '' ) {
				node.c = Array.isArray( node.c ) === true ? node.c.map( remake ) : node.c;
				return node;
			}

			const now = freeId( id, taken, true );

			if( now === '' ) {
				failed = true;
				return node;
			}

			const copy = copied( node, id, now, map );

			idsOf( [ copy ], taken );

			return copy;
		};

		const fresh = remake( clone( pack.node ) );

		if( failed === true || idsOf( [ fresh ], new Set() ).size !== idsOf( [ pack.node ], new Set() ).size ) {
			done( '', [] );
			return;
		}

		// The sources: a name that is free in the scope it is read in stays; one that is not gets the first number that is free. freeName() looks at the whole block, not at the scope
		// alone, so a part that is duplicated inside a column of its own gets title-2 as well: the names stay unique in the block, which is the rule of a new component too. The same name is the same new name everywhere it is read
		const read = readNow();
		const reserved = {};
		const names = {};
		const moves = [];
		const nameFor = function( from, name, to ) {

			const key = from+ '/'+ name+ '>'+ to;

			if( names[key] !== undefined )
				return names[key];

			reserved[to] = reserved[to] ?? new Set();

			// A name the scope reads or has a picture for is taken; so is a name that was given out for it a moment ago
			const more = Array.from( read ).filter( function( entry ) { return entry.indexOf( to+ '/' ) === 0 } ).map( function( entry ) { return entry.slice( to.length + 1 ) } )
				.concat( Array.from( reserved[to] ), Object.keys( S.pictures ).filter( function( entry ) { return entry.indexOf( '/template/'+ S.template+ '/'+ to+ '/' ) === 0 } ).map( function( entry ) { return entry.split('/')[4] } ) );
			let chosen = freeName( name, to, more );

			// A name with a number is called by its base, so that title-2 copied is title-3 and not title-2-2
			if( chosen !== name && /-\d+$/.test( name ) === true )
				chosen = freeName( name.replace( /-\d+$/, '' ), to, more );

			reserved[to].add( chosen );
			names[key] = chosen;
			moves.push( { from : from+ '/'+ name, to : to+ '/'+ chosen } );

			return chosen;
		};
		const rename = function( old, now, from, to ) {

			if( now.n === undefined )
				return;

			const outer = idOf( old ) !== '' ? idOf( old ) : from;
			const inner = idOf( now ) !== '' ? idOf( now ) : to;
			const swap = function( value ) {
				return typeof value === 'string' && SOURCE_NAME.test( value ) === true && inner !== '' ? '~'+ nameFor( outer, value.slice(1), inner ) : value;
			};

			now.s = swap( now.s );

			if( now.a !== undefined && now.a !== null && Array.isArray( now.a ) === false )
				Object.keys( now.a ).forEach( function( key ) { now.a[key] = swap( now.a[key] ) } );

			( now.c ?? [] ).forEach( function( inside, at ) { rename( ( old.c ?? [] )[at], inside, outer, inner ) } );
		};

		rename( pack.node, fresh, pack.scope, scopeOf( parentRel ) );

		// The own picture of a place goes with it: a file that was put aside for this block and is still held is the copy's as well (one file, two places - dropStaged() lets it go
		// when the last of them lets go); a file of another block or of a sheet that is closed cannot be used, and a picture the block has saved is fetched from the preview and put
		// aside anew for the place. What cannot be carried is told, by the label of the place
		const spots = {};
		const lost = [];
		const queue = moves.filter( function( move ) { return pack.own[move.from] !== undefined && placeDetails() !== undefined } );
		const commit = function() {

			let made = '';

			change( function() {

				const list = relNode( parentRel ).c;
				const run = runAt( list, indexOfRel( rel ) );
				const before = list[ run[0] - 1 ];
				const lead = before !== undefined && before.n === undefined && before.t !== undefined && isPiece( before ) === false ? before.t : '\n';

				list.splice( run[1] + 1, 0, { t : lead }, fresh );
				made = childOf( parentRel, list.indexOf( fresh ) );

				moves.forEach( function( move ) {

					const into = '/template/'+ S.template+ '/'+ move.to;

					if( pack.texts[move.from] !== undefined )
						S.texts[into] = clone( pack.texts[move.from] );

					if( pack.pictures[move.from] !== undefined )
						S.pictures[into] = clone( pack.pictures[move.from] );

					// The saved pictures of the slots of a page: the file is made anew for the slot when the page is saved - the same file, a slot of its own, as for a copy of a block.
					// Only where the slot is of this template; the sheet of a block keeps its pictures as details and own pictures, below
					if( pack.slots[move.from] !== undefined && pack.template === S.template )
						S.copies[into] = pack.slots[move.from];

					// The details of a place of a picture - label in each language, placeholder, size - are the copy's own, to change apart from the original's
					const images = placeDetails();

					if( images !== undefined && pack.details[move.from] !== undefined )
						images[ spotOf( move.to ) ] = clone( pack.details[move.from] );

					if( spots[ spotOf( move.to ) ] !== undefined ) {
						S.extra.ownChosen = S.extra.ownChosen ?? {};
						S.extra.ownChosen[ spotOf( move.to ) ] = spots[ spotOf( move.to ) ];
					}
				} );
			} );

			done( made, lost );
		};
		const next = function() {

			const move = queue.shift();

			if( move === undefined ) {
				commit();
				return;
			}

			const held = pack.own[move.from];
			const spot = spotOf( move.to );
			const label = ( ( pack.details[move.from] ?? {} ).label ?? {} )[S.locale] ?? move.to;

			if( held.token !== undefined && pack.block === blockKey() && pack.opened === S.opened ) {
				spots[spot] = held.token;
				next();
				return;
			}

			// A file that was put aside belongs to the block and the sheet it was put aside in: it is not there for another
			if( held.url === undefined || typeof wn.fetch !== 'function' || typeof wn.File !== 'function' ) {
				lost.push( label );
				next();
				return;
			}

			wn.fetch( held.url ).then( function( answer ) { return answer.ok === true ? answer.blob() : null } ).then( function( blob ) {

				if( blob === null )
					throw new Error('gone');

				const type = String( blob.type ?? '' ).replace( /^image\//, '' ).replace( 'svg+xml', 'svg' ).replace( 'jpeg', 'jpg' );

				apiPictures( 'picture', { name : spot }, function( status, response ) {

					if( status === 200 && typeof response.file === 'string' )
						spots[spot] = response.file;
					else
						lost.push( label );

					next();
				}, { file : new wn.File( [ blob ], 'picture.'+ ( type === '' ? 'png' : type ), { type : blob.type } ) } );
			} ).catch( function() {
				lost.push( label );
				next();
			} );
		};

		next();
	};

	// The key a place of a picture has among the details of the sheet, for the scope and name it is read under: 'scope/name'
	const spotOf = function( tail ) {
		return detailKey( tail.slice( 0, tail.lastIndexOf('/') ), tail.slice( tail.lastIndexOf('/') + 1 ) );
	};

	// Ask the server whether a kind may stand in a container - the answer of the dialog of the places - and say it: where it says no, the reason is kept and the tree is drawn
	// with the button grey
	const askFit = function( parentRel, name, done ) {

		const slot = absOf( parentRel )+ '|'+ name;

		if( S.fits[slot] !== undefined ) {
			done( S.fits[slot] );
			return;
		}

		api( 'offer', { tree : S.top, at : absOf( parentRel ) }, function( status, response ) {

			if( status !== 200 ) {

				if( S.view !== null )
					S.view.bar.line.error( status, response );

				return;
			}

			const entry = ( response.offers ?? [] ).find( function( offer ) { return offer.name === name } );
			const why = entry === undefined ? 'place' : ( entry.ok === true ? '' : String( entry.why ) );

			S.fits[slot] = why;

			if( why !== '' && S.tree !== null )
				S.tree.update( itemsNow() );

			done( why );
		} );
	};

	// Whether a component may be duplicated and copied: the sheet is not only looked at, it is a component of the register that is not the call of html, and nothing inside it is locked
	const copyable = function( rel ) {

		const node = rel === 'root' || S.adapter.readOnly === true ? null : relNode( rel );

		return node !== null && node !== undefined && S.schemas[node.n] !== undefined && S.schemas[node.n].markup !== true && lockedInside( node ) === false;
	};

	/**
	 *	Whether everything in a package may stand where it is put, as the server says: each part of it at its container, in the tree as it would be - the way the dialog of the
	 *	places is asked, at the container with the part itself not in it, so that "only once" is about the others. The root of the package is asked by askFit(); what is below it can
	 *	be against the place all the same: a container for the flow does not stand in itself, and a block has at most six levels
	 *
	 *	@param		{Object}		pack					What capture() made
	 *	@param		{string}		rel						The component it is put behind
	 *	@param		{Function}	done					Called with '' where all of it may stand, else the reason the server gives for the first part that may not
	 */
	const fitPack = function( pack, rel, done ) {

		const parentRel = parentOf( rel );
		const top = clone( S.top );
		const where = absOf( parentRel ).split('.').map( Number );
		let holder = top[where[0]];

		where.slice( 1 ).forEach( function( index ) { holder = holder.c[index] } );

		const list = holder.c;
		const run = runAt( relNode( parentRel ).c, indexOfRel( rel ) );
		const packed = clone( pack.node );

		// The package stands where the paste puts it; ids are of no matter to the rules of the register
		list.splice( run[1] + 1, 0, { t : '\n' }, packed );

		// The paths are those of the tree as the server reads it: texts that touch are one text there
		const flat = normalize( top );
		const find = function( nodes, path ) {

			for( let index = 0; index < nodes.length; index++ ) {

				const here = path === '' ? String( index ) : path+ '.'+ index;

				if( nodes[index] === packed )
					return here;

				const inner = Array.isArray( nodes[index].c ) === true ? find( nodes[index].c, here ) : '';

				if( inner !== '' )
					return inner;
			}

			return '';
		};
		const at = find( flat, '' );
		const jobs = [];
		const seen = new Set();
		const gather = function( node, path, names ) {

			( node.c ?? [] ).forEach( function( inner, index ) {

				if( inner.n === undefined )
					return;

				const before = ( node.c ?? [] ).filter( function( other, place ) { return place < index && other.n === inner.n } ).length;
				const key = names.join('>')+ '|'+ inner.n+ '|'+ Math.min( before, 1 );

				if( seen.has( key ) === false ) {
					seen.add( key );
					jobs.push( { path : path, index : index, name : inner.n } );
				}

				gather( inner, path+ '.'+ index, names.concat( inner.n ) );
			} );
		};

		gather( packed, at, [ packed.n ] );

		const ask = function() {

			const job = jobs.shift();

			if( job === undefined ) {
				done( '' );
				return;
			}

			// The tree as it would be, without the part that is asked about: the container is asked as the dialog asks it
			const without = clone( flat );
			let container = without[ Number( job.path.split('.')[0] ) ];

			job.path.split('.').slice( 1 ).forEach( function( index ) { container = container.c[ Number( index ) ] } );
			container.c.splice( job.index, 1 );

			api( 'offer', { tree : normalize( without ), at : job.path }, function( status, response ) {

				if( status !== 200 ) {

					if( S.view !== null )
						S.view.bar.line.error( status, response );

					return;
				}

				const entry = ( response.offers ?? [] ).find( function( offer ) { return offer.name === job.name } );

				if( entry === undefined || entry.ok !== true ) {
					done( entry === undefined ? 'place' : String( entry.why ) );
					return;
				}

				ask();
			} );
		};

		ask();
	};

	// What was put in, said and chosen: the component is the chosen entry, and a picture that could not be carried says which place has none
	const putIn = function( made, lost, said ) {

		S.marked = made;
		S.advFocus = made;

		if( S.tree !== null )
			S.tree.select( made );

		told( lost.length === 0 ? said : said+ ' '+ word( 'msg/own-lost', lost.join(', ') ) );
	};

	// A package behind a component: the place is asked of the server for the root of it and for every part of it, and where nothing is against it it is put in
	const putPack = function( pack, rel, title, refused, said ) {

		askFit( parentOf( rel ), pack.node.n, function( why ) {

			if( why !== '' ) {
				told( word( refused, title, word( 'offer/why-'+ why ) ) );
				return;
			}

			fitPack( pack, rel, function( deeper ) {

				if( deeper !== '' ) {
					told( word( refused, title, word( 'offer/why-'+ deeper ) ) );
					return;
				}

				insertPack( pack, rel, function( made, lost ) {
					if( made !== '' )
						putIn( made, lost, word( said, title ) );
				} );
			} );
		} );
	};

	// The component behind a component, a copy of it: where the container takes another of its kind. Answers at once whether it was asked for - the answer of the server comes later
	const duplicateComponent = function( rel ) {

		if( copyable( rel ) === false )
			return false;

		putPack( capture( rel ), rel, titleOfRel( rel ), 'msg/duplicate-refused', 'msg/component-duplicated' );

		return true;
	};

	// The component is kept for the paste - one at a time, with what it reads. Nothing is written and nothing is sent: a package that is kept is a copy in the memory of the panel
	const copyComponent = function( rel ) {

		if( copyable( rel ) === false )
			return false;

		S.clip = capture( rel );

		// The buttons to paste are on from here
		if( S.tree !== null )
			S.tree.update( itemsNow() );

		told( word( 'msg/component-copied', titleOfRel( rel ) ) );

		return true;
	};

	// What was copied, behind a component in its container: as a component of its own, with its sources
	const pasteComponent = function( rel ) {

		if( S.adapter.readOnly === true || rel === 'root' || relNode( rel ) === null || S.clip === null )
			return false;

		const pack = S.clip;

		putPack( pack, rel, localized( ( S.schemas[pack.node.n] ?? pack.schemas[pack.node.n] ?? { label : pack.node.n } ).label ), 'msg/paste-refused', 'msg/component-pasted' );

		return true;
	};

	// --- the place of a content in a block of the library -------------------------------------------------------------------------------
	// A block of the library is a template that every page takes a copy of: what it holds of content is a place with a name - the id of the place in the block - and the
	// sample of what the place holds, which says how long it is. Where the content comes from, and what it is, is the page's to choose

	// Where a part of a block begins in the library: what the blocks of the basis write there - the same as Blocks\Sheet::BEGIN, which makes the first of them
	const PLACE_BEGIN = { 'section-row' : { width : 'narrow' } };
	// The templates the calls of the head and of the foot of a page name: the same as Tree::FRAME_CALLS
	const FRAME_CALLS = [ '/templates/html-header', '/templates/html-footer' ];
	// A loop that is put into a block of the library is complete at once: the placeholder type of the kernel and a pattern that shows its elements - what the blocks of Basis over elements
	// have as theirs: a list with the title of an element, a collection with a card of a title and a text.
	// The card is a column, and the register takes a column only in a row of sections: a collection in a slider, in tabs, in an accordion or in a table has the child of that container
	// as its pattern (LOOP_CHILDREN), and one in any other container the register lets a collection into - a column, a slide, a tab, an entry of an accordion - has the title and the
	// text of the element as two texts (LOOP_TEXTS). A container that passes its children through (posts, events, a filter, another collection) is looked past: what counts is the
	// first container around it that does not. The library refuses a block that holds a card anywhere else - measured on the block sheet of the Theme lab: preview and save answer 403
	const LOOP_PATTERNS = {
		'collection-list'		: { a : { sort : 'title' }, c : [ { n : 'text', s : '.title', a : {}, c : null } ], words : {} },
		'collection'				: { a : {}, c : [ { n : 'section-col', s : '', a : { size : '100 m:50', look : 'card' }, c : [ { n : 'section-title', s : '.title', a : { tag : 'h3', size : 's' }, c : null }, { n : 'text', s : '.text', a : {}, c : null } ] } ], words : {} },
	};
	// The title and the text of an element as two texts: what a container that holds flow takes of a collection
	const LOOP_TEXTS = [ { n : 'text', s : '.title', a : { format : 'inline', size : 'l' }, c : null }, { n : 'text', s : '.text', a : {}, c : null } ];
	// The pattern of a collection by the container it is put into: the one child that container takes, with the title and the text of the element
	const LOOP_CHILDREN = {
		'slider'		: [ { n : 'slide', s : '', a : {}, c : LOOP_TEXTS } ],
		'tabs'		: [ { n : 'tab', s : '', a : { title : '.title' }, c : [ { n : 'text', s : '.text', a : {}, c : null } ] } ],
		'accordion'	: [ { n : 'accordion-item', s : '', a : { title : '.title' }, c : [ { n : 'text', s : '.text', a : {}, c : null } ] } ],
		'table'		: [ { n : 'table-row', s : '', a : {}, c : [ { n : 'table-cell', s : '.title', a : {}, c : null }, { n : 'table-cell', s : '.text', a : {}, c : null } ] } ],
	};
	const LENGTHS = [ [ 'short', 3 ], [ 'line', 8 ], [ 'paragraph', 30 ], [ 'long', 80 ] ];
	const LOREM = 'lorem ipsum dolor sit amet consectetur adipiscing elit sed do eiusmod tempor incididunt ut labore et dolore magna aliqua enim ad minim veniam quis nostrud exercitation ullamco laboris nisi aliquip ex ea commodo consequat duis aute irure in reprehenderit voluptate velit esse cillum fugiat nulla pariatur excepteur sint occaecat cupidatat non proident sunt culpa qui officia deserunt mollit anim id est laborum'.split( ' ' );

	// The lengths a sample may have: a button holds one word or two, and says so - the others are the four lengths
	const lengthsOf = function( kind ) {
		return kind.button === true ? [ [ 'short', 1 ], [ 'line', 2 ] ] : LENGTHS;
	};

	// Whether the sheet is the one of a block of the library: the frames of the site and the pages are none
	const placing = function() {
		return S.sheet === 'block';
	};

	const hashOf = function( text ) {

		let hash = 2166136261;

		for( let at = 0; at < text.length; at++ ) {
			hash ^= text.charCodeAt( at );
			hash = Math.imul( hash, 16777619 ) >>> 0;
		}

		return hash;
	};

	/**
	 *	The sample of a place: Lorem ipsum of the length that was chosen, made from the id of the place and the number of words and from nothing else - the same place has the same
	 *	words in every language, in every draft and in every session. A title has no full stop at its end and a button no more than two words; a text that is written as html is in paragraphs
	 *
	 *	@param		{string}		name				The id of the place
	 *	@param		{number}		words				How many words
	 *	@param		{Object}		kind				{ title, button, rich }
	 *
	 *	@return		{string}
	 */
	const loremOf = function( name, words, kind ) {

		const count = kind.button === true ? Math.min( words, 2 ) : words;
		let seed = hashOf( name+ ':'+ count );
		const next = function() {

			seed = ( Math.imul( seed, 1664525 ) + 1013904223 ) >>> 0;

			return seed >>> 8;
		};
		const list = [];

		for( let at = 0; at < count; at++ )
			list.push( LOREM[next() % LOREM.length] );

		const sentences = [];

		for( let from = 0; from < list.length; ) {

			const size = Math.min( list.length - from, 6 + next() % 7 );

			sentences.push( list.slice( from, from + size ) );
			from += size;
		}

		// A sentence of one or two words is the end of the one before it
		while( sentences.length > 1 && sentences[sentences.length - 1].length < 3 )
			sentences[sentences.length - 2] = sentences[sentences.length - 2].concat( sentences.pop() );

		const closed = kind.title !== true && kind.button !== true && count > 3;
		const said = sentences.map( function( sentence ) { const text = sentence.join( ' ' ); return text.charAt( 0 ).toUpperCase()+ text.slice( 1 ) } );

		if( kind.rich === true && count >= 30 && said.length > 1 ) {

			const half = Math.ceil( said.length / 2 );

			return [ said.slice( 0, half ), said.slice( half ) ].filter( function( part ) { return part.length > 0 } ).map( function( part ) { return '<p>'+ part.join( '. ' )+ '.</p>' } ).join( '' );
		}

		const text = said.join( closed === true ? '. ' : ' ' )+ ( closed === true ? '.' : '' );

		return kind.rich === true && count >= 30 ? '<p>'+ text+ '</p>' : text;
	};

	// What a place is by the call that reads it: a title, a button, or a text that is written as html
	const kindOfPlace = function( node, format ) {

		const name = String( node.n ?? '' );

		return { title : /title$/.test( name ), button : name === 'button', rich : format !== undefined && format !== 'plain' && format !== 'inline' };
	};

	// The languages a sample is written in: the sample is the same words in each
	const sampleLocales = function() {
		return Array.from( new Set( [ S.native, S.locale ].concat( S.locales.map( function( entry ) { return entry.locale } ) ).filter( function( locale ) { return typeof locale === 'string' && locale !== '' } ) ) );
	};

	// The length of a place by what it holds: the one whose sample it is in each language - null for words that nobody made from a length, which are the person's own
	const lengthOf = function( name, key, kind ) {

		const held = S.texts[key];

		if( held === undefined || held === null )
			return null;

		const found = lengthsOf( kind ).find( function( entry ) {

			const sample = loremOf( name, entry[1], kind );

			return sampleLocales().every( function( locale ) { return typeof held[locale] === 'string' && held[locale] === sample } );
		} );

		return found === undefined ? null : found[0];
	};

	// What a place is called when it is made: by the kind of the call, as the blocks of the kernel call theirs
	const placeName = function( component ) {

		if( /subtitle$/.test( component ) )
			return 'untertitel';

		if( /title$/.test( component ) )
			return 'titel';

		if( /(?:^|-)(?:image|picture|logo|photo)$/.test( component ) )
			return 'bild';

		return component.replace( /^.*-/, '' );
	};

	// The length a sample has when the place is made: a title is short, a subtitle a line, a text a paragraph, a button two words
	const firstLength = function( component ) {

		if( component === 'button' )
			return 'line';

		if( /subtitle$/.test( component ) )
			return 'line';

		if( /title$/.test( component ) )
			return 'short';

		return /text|paragraph|copy/.test( component ) === true ? 'paragraph' : 'line';
	};

	// The name of a new source in the scope: the last word of the component's name, then the first number behind it that nothing in the scope reads or has words for
	const freeName = function( base, scope, more ) {

		const used = new Set( more ?? [] );
		const prefix = '/template/'+ S.template+ '/'+ scope+ '/';
		const walk = function( nodes ) {

			nodes.forEach( function( node ) {

				if( node.n === undefined )
					return;

				if( typeof node.s === 'string' && node.s.charAt(0) === '~' )
					used.add( node.s.slice( 1 ) );

				if( Array.isArray( node.c ) === true )
					walk( node.c );
			} );
		};

		walk( S.top );
		Object.keys( S.texts ).concat( S.slots, Object.keys( S.copies ) ).forEach( function( key ) {
			if( key.indexOf( prefix ) === 0 )
				used.add( key.slice( prefix.length ) );
		} );

		// A sheet that is one template of a block is told the names its block's other templates read: a name is the block's, so a new source may not be called as one of them
		( typeof S.adapter.taken === 'function' ? S.adapter.taken() : [] ).forEach( function( name ) { used.add( String( name ) ) } );

		for( let count = 1; count < 10000; count++ ) {

			const candidate = count === 1 ? base : base+ '-'+ count;

			if( used.has( candidate ) === false )
				return candidate;
		}

		return base;
	};

	/**
	 *	Put a component into a container, behind the last call it holds, laid out the way the page is: the blanks come from the server, which writes a template as the
	 *	kernel does. A component with a text reads it from a key of its own under the nearest id - where there is none, the text is fixed - and has a first text
	 */
	const addComponent = function( rel, offer, blank ) {

		if( S.adapter.readOnly === true )
			return false;

		const container = relNode( rel );
		const fresh = clone( offer.node );
		const schema = S.schemas[offer.name];
		const scope = scopeOf( rel );
		const close = blank.length > 1 && blank.slice( -1 ) === '\t' ? blank.slice( 0, -1 ) : '\n';
		let made = '';

		fresh.a = placing() === true && PLACE_BEGIN[offer.name] !== undefined ? clone( PLACE_BEGIN[offer.name] ) : {};

		// A loop of a block of the library shows placeholder elements: its type is the kernel's, and it has a pattern for them
		if( placing() === true && LOOP_PATTERNS[offer.name] !== undefined && schema.loop === true ) {

			fresh.s = '/_placeholder';
			fresh.a = clone( LOOP_PATTERNS[offer.name].a );
			let around = container;
			let at = rel;

			while( at !== 'root' && ( S.schemas[around.n] ?? {} ).through === true ) {

				at = parentOf( at );
				around = relNode( at );
			}

			fresh.c = clone( offer.name !== 'collection' || around.n === 'section-row' ? LOOP_PATTERNS[offer.name].c : LOOP_CHILDREN[around.n] ?? LOOP_TEXTS );
		}

		change( function() {

			if( placing() === true && LOOP_PATTERNS[offer.name] !== undefined && schema.loop === true && scope !== '' )
				Object.keys( LOOP_PATTERNS[offer.name].words ).forEach( function( heading ) {

					const name = freeName( heading, scope );
					const was = JSON.stringify( fresh.c );

					fresh.c = JSON.parse( was.split( '~'+ heading ).join( '~'+ name ) );

					S.texts[ '/template/'+ S.template+ '/'+ scope+ '/'+ name ] = {};
					sampleLocales().forEach( function( locale ) { S.texts[ '/template/'+ S.template+ '/'+ scope+ '/'+ name ][locale] = LOOP_PATTERNS[offer.name].words[heading] } );
				} );

			if( schema.source !== 'none' && schema.source !== 'link' && scope !== '' ) {

				const name = freeName( placing() === true ? placeName( offer.name ) : offer.name.replace( /^.*-/, '' ), scope );

				fresh.s = '~'+ name;

				if( schema.source === 'text' ) {

					const key = '/template/'+ S.template+ '/'+ scope+ '/'+ name;

					if( placing() === true ) {

						const sample = loremOf( name, LENGTHS.find( function( entry ) { return entry[0] === firstLength( offer.name ) } )[1], kindOfPlace( { n : offer.name }, schema.format === '' ? 'plain' : schema.format ) );

						S.texts[key] = {};
						sampleLocales().forEach( function( locale ) { S.texts[key][locale] = sample } );
					}
					else
						S.texts[key] = { [S.locale] : freshText() };
				}
				// A picture place of a block of the library has its format from the start: the placeholder and the size are the person's to change at once
				else if( schema.source === 'image' && placing() === true )
					S.pictures[ '/template/'+ S.template+ '/'+ scope+ '/'+ name ] = { label : name, width : 800, height : 600, placeholder : '/nino/placeholder/landscape' };
			}
			else if( schema.source === 'text' )
				fresh.a.text = word('new/text');

			if( Array.isArray( container.c ) === false )
				container.c = [];

			// Behind the last piece the container holds - a unit of locked pieces is never cut by what is put in
			let last = -1;

			container.c.forEach( function( inner, at ) {
				if( isPiece( inner ) === true )
					last = at;
			} );

			if( last === -1 )
				container.c = [ { t : blank }, fresh, { t : close } ];
			else {

				container.c.splice( last + 1, 0, { t : blank }, fresh );

				if( container.c[container.c.length - 1] === fresh )
					container.c.push( { t : close } );
			}

			made = childOf( rel, container.c.indexOf( fresh ) );
		} );

		S.marked = made;
		S.advFocus = made;

		// What was put in is the chosen entry, and what is above it is opened by that: a column that had nothing in it has the new component in view
		if( S.tree !== null )
			S.tree.select( made );

		told( word( 'msg/component-added', localized( schema.label ) ) );
	};

	// The place for a component: asked of the server, which says what the register offers there - by group, each as the call it would be - and the dialog lists it
	const openOffer = function( rel, opener ) {

		if( S.adapter.readOnly === true )
			return false;

		api( 'offer', { tree : S.top, at : absOf( rel ) }, function( status, response ) {

			if( status !== 200 ) {
				S.view.bar.line.error( status, response );
				return;
			}

			Object.assign( S.schemas, response.schemas );
			learn( response.schemas );

			const body = el( 'div', 'builder-offer' );
			let picked = null;

			if( response.offers.length === 0 )
				body.appendChild( Nino.adminUi.emptyState( word('offer/none') ) );

			// The dialog's own order, and where each component stands in it is said by the server (Admin::dialogGroup): a row for each part, its name at the left, the tiles at the
			// right - an icon and the name - and what the place does not take grey, with the reason for it
			const rows = [];

			[ 'section', 'card', 'general', 'features', 'groups', 'loops' ].forEach( function( key ) {

				const list = response.offers.filter( function( offer ) { return offer.section === key } );

				if( list.length === 0 )
					return;

				if( key !== 'features' ) {
					rows.push( { section : key, label : word( 'offer/sec-'+ key ), sub : '', offers : list } );
					return;
				}

				rows.push( { section : key, label : word( 'offer/sec-'+ key ), sub : '', offers : [] } );

				Array.from( new Set( list.map( function( offer ) { return offer.feature } ) ) ).forEach( function( feature ) {

					const of = list.filter( function( offer ) { return offer.feature === feature } );

					rows.push( { section : key, label : '', sub : of[0].featureLabel === null || of[0].featureLabel === undefined ? String( feature ) : localized( of[0].featureLabel ), offers : of } );
				} );
			} );

			rows.forEach( function( entry ) {

				const row = el( 'div', 'builder-offer-row' );
				const name = el( 'div', 'builder-offer-name' );

				row.dataset.section = entry.section;

				if( entry.label !== '' )
					name.appendChild( el( 'h4', 'builder-offer-group', entry.label ) );

				if( entry.sub !== '' )
					name.appendChild( el( 'span', 'builder-offer-sub', entry.sub ) );

				row.appendChild( name );

				const tiles = el( 'ul', 'builder-offer-list' );

				entry.offers.forEach( function( offer ) {

					const item = el( 'li', 'builder-offer-item' );
					const button = el( 'button', 'nino-admin-btn builder-offer-pick' );

					button.type = 'button';
					button.dataset.name = offer.name;
					const icon = el( 'span', 'builder-offer-icon' );

					icon.appendChild( glyph( offer.icon === '' || offer.icon === undefined ? 'box' : offer.icon, 16 ) );
					button.appendChild( icon );
					button.appendChild( el( 'span', '', localized( offer.label ) ) );

					if( offer.ok === true )
						button.addEventListener( 'click', function() {

							picked = offer;
							button.closest('dialog').close();
						} );
					else {
						button.disabled = true;
						button.title = word( 'offer/why-'+ offer.why );
						button.setAttribute( 'aria-label', localized( offer.label )+ ': '+ word( 'offer/why-'+ offer.why ) );
					}

					item.appendChild( button );
					tiles.appendChild( item );
				} );

				row.appendChild( tiles );
				body.appendChild( row );
			} );

			// The arrows walk the tiles that can be used: left and right to the next, up and down to the one nearest above or below
			body.addEventListener( 'keydown', function( event ) {

				if( [ 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown' ].indexOf( event.key ) === -1 || event.altKey === true || event.ctrlKey === true || event.metaKey === true )
					return;

				const buttons = Array.from( body.querySelectorAll('button:not(:disabled)') );
				const at = buttons.indexOf( dc.activeElement );

				if( at === -1 )
					return;

				let to = null;

				if( event.key === 'ArrowLeft' || event.key === 'ArrowRight' )
					to = buttons[at + ( event.key === 'ArrowLeft' ? -1 : 1 )] ?? null;
				else if( typeof buttons[at].getBoundingClientRect === 'function' ) {

					const here = buttons[at].getBoundingClientRect();
					const down = event.key === 'ArrowDown';
					const others = buttons.filter( function( other ) {

						const box = other.getBoundingClientRect();

						return down === true ? box.top > here.bottom - 2 : box.bottom < here.top + 2;
					} );
					const row = others.length === 0 ? null : ( down === true ? Math.min : Math.max ).apply( null, others.map( function( other ) { return other.getBoundingClientRect().top } ) );

					others.filter( function( other ) { return other.getBoundingClientRect().top === row } ).forEach( function( other ) {
						if( to === null || Math.abs( other.getBoundingClientRect().left - here.left ) < Math.abs( to.getBoundingClientRect().left - here.left ) )
							to = other;
					} );
				}

				if( to !== null ) {
					event.preventDefault();
					to.focus();
				}
			} );

			Nino.adminUi.choiceDialog( {
				title			: word( 'offer/title', titleOfRel( rel ) ),
				message		: word('offer/note'),
				content		: body,
				size			: 'wide',
				className	: 'builder-offer-dialog',
				opener		: opener,
				choices		: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' } ],
				onChoose	: function() {

					if( picked !== null )
						addComponent( rel, picked, response.blank );
				},
			} );

			const first = body.querySelector('button:not(:disabled)');

			if( first !== null )
				first.focus();
		} );
	};

	// --- the source of a content: the dialog, the pictures, the block of the project ---------------------------------------------------

	// Where a text of the project is from, in words: the part of the project it is of, or the page
	const areaOf = function( entry ) {

		if( [ 'company', 'website', 'mail', 'project' ].indexOf( entry.area ) !== -1 )
			return word( 'source/shared', word( 'source/area-'+ entry.area ) );

		if( entry.area === 'page' || entry.area === 'feature' )
			return word( 'source/area-'+ entry.area, entry.of );

		if( entry.area === 'common' )
			return word('source/area-common');

		// Any other place is named by what its key names: a module of the kernel, or else the first part of the key
		const parts = String( entry.key ?? '' ).split('/');

		if( parts[1] === '_nino' && parts[2] !== undefined && parts[2] !== '' )
			return word( 'source/area-module', parts[2] );

		return parts[1] !== undefined && parts[1] !== '' ? word( 'source/area-place', parts[1] ) : '';
	};

	// A name that is written in a template: lower case words, joined by hyphens - the umlauts as the German writes them out
	const slugOf = function( text, most ) {

		const plain = String( text ).toLowerCase().replace( /ä/g, 'ae' ).replace( /ö/g, 'oe' ).replace( /ü/g, 'ue' ).replace( /ß/g, 'ss' ).normalize('NFD').replace( /[̀-ͯ]/g, '' );

		return plain.replace( /[^a-z0-9]+/g, '-' ).replace( /^-+|-+$/g, '' ).slice( 0, most ?? 40 ).replace( /-+$/, '' );
	};

	const NAME = /^[a-z0-9]+(?:-[a-z0-9]+)*$/;
	const ADDRESS = /^(?:https?:\/\/[^\s]+|mailto:[^\s]+|tel:[^\s]+|#[^\s]*|\/(?!\/)[^\s]*)$/i;

	// The type of elements of the loop a component stands in: the nearest call above it that holds calls and names a type of elements as its first word - '' where the
	// loop names none yet, null where the component stands in no loop
	const loopOf = function( rel ) {

		if( rel === 'root' )
			return null;

		let node = S.top[rootAt()];
		let type = null;

		const look = function( candidate ) {

			if( S.schemas[candidate.n] !== undefined && S.schemas[candidate.n].loop === true )
				type = typeof candidate.s === 'string' && /^\/[a-z_][a-z0-9_-]{0,63}$/.test( candidate.s ) === true ? candidate.s : '';
		};

		look( node );

		for( const part of rel.split('.').slice( 0, -1 ) ) {

			node = ( node.c ?? [] )[ Number( part ) ];

			if( node === undefined )
				break;

			look( node );
		}

		return type;
	};

	// The key a written source of a component names, for a text or a picture: the key of the page for ~name, the key as it is written for one that begins with a slash
	const keyOf = function( rel, written ) {

		if( written.charAt(0) === '~' )
			return scopeOf( rel ) === '' ? '' : '/template/'+ S.template+ '/'+ scopeOf( rel )+ '/'+ written.slice( 1 );

		return written.charAt(0) === '/' ? written : '';
	};

	// The names in use in the scope of a component - a source of the page, a word of the page, a slot of the page - so that a new name is one nobody has
	const namesIn = function( scope ) {

		const prefix = '/template/'+ S.template+ '/'+ scope+ '/';
		const used = new Set();

		Object.keys( S.texts ).concat( S.slots, Object.keys( S.copies ), Object.keys( S.pictures ), Object.keys( S.images ) ).forEach( function( key ) {
			if( key.indexOf( prefix ) === 0 )
				used.add( key.slice( prefix.length ) );
		} );

		return used;
	};

	// The words of a new text, in the language the page is written in - which is not always the one of the workbench
	const freshText = function() {
		return typeof S.fresh[S.locale] === 'string' ? S.fresh[S.locale] : word('new/text');
	};

	// The text the page shows where the language of the view has none: the next language that has one, the native language first - what the website does
	const fallbackText = function( key ) {

		const order = [ S.native ].concat( S.locales.map( function( entry ) { return entry.locale } ) ).filter( function( locale ) { return locale !== S.locale } );
		const found = order.find( function( locale ) { return typeof ( S.texts[key] ?? {} )[locale] === 'string' && S.texts[key][locale].trim() !== '' } );

		return found === undefined ? '' : shortened( S.texts[key][found], 200 );
	};

	/**
	 *	What a written source says, in a few words: the text it reads, the page it leads to, the field it takes
	 *
	 *	@param		{Object}		spec					{ kind, attr }
	 *
	 */
	const sayOf = function( spec, written, rel ) {

		if( written === '' )
			return word('source/empty');

		if( written.charAt(0) === '.' && /^\.[A-Za-z][A-Za-z0-9_-]*$/.test( written ) === true )
			return word( 'source/is-field', written.slice( 1 ) );

		if( spec.kind === 'link' && written.indexOf('page:') === 0 ) {

			const page = S.links.find( function( entry ) { return 'page:'+ entry.uri === written } );

			return word( 'source/is-page', page === undefined ? written.slice( 5 ) : page.name );
		}

		if( spec.kind === 'link' && written.charAt(0) !== '~' && ( written.charAt(0) !== '/' || /\s/.test( written ) === true || ( S.texts[written] === undefined && written.split('/').length !== 5 ) ) )
			return word( 'source/is-address', written );

		const key = keyOf( rel, written );

		if( spec.kind === 'image' )
			return key === '' ? word( 'source/is-address', written ) : word( key.indexOf( '/template/'+ S.template+ '/' ) === 0 ?																																																																																																																									ownWord( 'source/is-slot', 'source/is-slot-block' ) : 'source/is-slot-other', ( S.pictures[key] ?? S.images[key] ?? {} ).label ?? key.slice( key.lastIndexOf('/') + 1 ) );

		if( key === '' )
			return word( 'source/is-fixed', shortened( written, 60 ) );

		// A block of a frame names the text of the website by its key - the whole key - and says what it says
		if( S.adapter.frameBlock === true && key.indexOf( '/template/'+ S.template+ '/' ) !== 0 )
			return word( 'source/is-key-site', key, shortened( textOf( key ) || ( S.shared[key] ?? '' ), 60 ) || '–' );

		return word( key.indexOf( '/template/'+ S.template+ '/' ) === 0 ?																																																																				ownWord( 'source/is-key', 'source/is-key-block' ) : 'source/is-key-other', key.slice( key.lastIndexOf('/') + 1 ), shortened( textOf( key ) || ( S.shared[key] ?? '' ), 60 ) || '–' );
	};

	// Where a link goes, for the account that may not design: the text of the key the call reads, in the language of the view, or the address the call holds - the call keeps what it reads
	const retarget = function( rel, spec, choice ) {

		const node = relNode( rel );
		const given = ( node.a ?? {} )[spec.attr];

		change( function() {

			if( typeof given === 'string' && given.charAt(0) === '~' ) {

				const key = keyOf( rel, given );

				S.texts[key] = Object.assign( {}, S.texts[key] ?? {}, { [S.locale] : choice.written } );
			}
			else
				ensureAttrs( node )[spec.attr] = choice.written;
		} );

		told( word('msg/source-set') );
		redrawBox();
	};

	// Put a source into a call: the first word of it or one of its attributes. A new text is a key of the scope of the call with the words of the view, a new picture a slot of
	// it, a fixed text the text of the call - and a source that is written takes the place of the fixed text
	const applySource = function( rel, spec, choice ) {

		const node = relNode( rel );
		const scope = scopeOf( rel );
		const base = '/template/'+ S.template+ '/'+ scope+ '/';

		change( function() {

			const attrs = ensureAttrs( node );
			let written = choice.written ?? '';

			if( choice.form === 'new' ) {

				written = '~'+ choice.name;

				if( spec.kind === 'image' )
					S.pictures[ base+ choice.name ] = { label : choice.label, width : choice.width, height : choice.height };
				else
					S.texts[ base+ choice.name ] = { [S.locale] : choice.text };
			}

			if( choice.form === 'fixed' ) {

				if( spec.attr === '' ) {
					attrs.text = choice.text;
					node.s = '';
				}
				else
					attrs[spec.attr] = choice.text;

				return;
			}

			if( spec.attr === '' ) {
				node.s = written;
				delete attrs.text;
			}
			else if( written === '' )
				delete attrs[spec.attr];
			else
				attrs[spec.attr] = written;
		} );

		// What the text of the website says is shown at the component until the sheet is opened again: it is the website's, never written into the block
		if( choice.form === 'key' && typeof choice.text === 'string' && choice.text !== '' && S.shared !== undefined && S.shared !== null )
			S.shared[choice.written] = choice.text;

		told( word('msg/source-set') );
		redrawBox();
	};

	/**
	 *	The dialog Source: where the content of a call comes from. Tabs - the arrows walk them - for the text of a key that is there, a new one, a fixed one; for an
	 *	address also a page of the site and an address; for a picture a slot that is there or a new one. A source that is chosen closes the dialog and is put into the call
	 */
	const openSource = function( rel, spec, opener ) {

		const node = relNode( rel );
		const scope = scopeOf( rel );
		const loop = loopOf( rel );
		// Below the design only where a link goes is changed: a page of the site or an address, never another source
		const tabs = ( spec.kind === 'link' ? ( S.level < DESIGN ? [ 'page', 'address' ] : [ 'page', 'address', 'pick', 'new' ] ) : ( spec.kind === 'image' ? [ 'pick', 'new' ] : [ 'pick', 'new', 'fixed' ] ) ).filter( function( tab ) { return S.adapter.sources !== 'block' || [ 'pick', 'new' ].indexOf( tab ) !== -1 } );
		const written = spec.attr === '' ? ( typeof node.s === 'string' ? node.s : '' ) : ( typeof ( node.a ?? {} )[spec.attr] === 'string' ? node.a[spec.attr] : '' );
		const given = S.level < DESIGN && spec.kind === 'link' ? linkTargetOf( rel, { written : written } ) : written;
		const fixed = spec.attr === '' && spec.kind === 'text' && typeof ( node.a ?? {} ).text === 'string' ? node.a.text : ( spec.attr !== '' && spec.kind === 'text' && given !== '' && given.match( /^[~./]\S*$/ ) === null ? given : '' );
		const body = el( 'div', 'builder-source-body' );
		const strip = el( 'div', 'nino-admin-tabs nino-admin-tabs--bar builder-source-tabs' );
		const panel = el( 'div', 'nino-admin-tabpanel builder-source-panel' );
		const buttons = {};
		const base = '/template/'+ S.template+ '/'+ scope+ '/';
		let choice = null;

		const finish = function( made ) {

			choice = made;

			const dialog = body.closest('dialog');

			if( dialog !== null )
				dialog.close();
		};

		const error = function( box, text ) {

			box.textContent = text;
			box.hidden = text === '';
		};

		const oops = function() {

			const box = el( 'p', 'nino-admin-hint builder-source-error', '' );

			box.setAttribute( 'role', 'alert' );
			box.hidden = true;

			return box;
		};

		const entryOf = function( name, text, chip, onPick, code, uri ) {

			const item = el( 'li', 'builder-source-item' );
			const button = el( 'button', 'builder-source-pick' );

			button.type = 'button';
			button.appendChild( el( 'span', 'builder-source-name', name ) );

			// The technical name of a field stands quietly behind the words it is given
			if( typeof code === 'string' && code !== '' && code !== name )
				button.appendChild( el( 'code', 'builder-source-code', code ) );

			if( text !== '' )
				button.appendChild( el( 'span', 'nino-admin-hint', text ) );

			if( chip !== '' )
				button.appendChild( el( 'span', 'nino-admin-badge', chip ) );

			// The key a text is saved under - the address of its textfill - on a line of its own, quietly: two rows with the same words are told apart by it
			if( typeof uri === 'string' && uri !== '' )
				button.appendChild( el( 'code', 'builder-source-code builder-source-uri', uri ) );

			button.addEventListener( 'click', onPick );
			item.appendChild( button );

			return item;
		};

		// What a key of this page is called where it is the scope's own: ~name; any other is written as it is
		const writtenFor = function( key ) {
			return key.indexOf( base ) === 0 ? '~'+ key.slice( base.length ) : key;
		};

		const pick = function() {

			const box = el( 'div', 'builder-source-picker' );
			const search = Nino.adminUi.textField( { key : 'source-search', label : word('source/search'), value : '', placeholder : word( spec.kind === 'image' ? 'source/search-hint-image' : 'source/search-hint' ) } );
			const list = el( 'ul', 'builder-source-list' );
			const note = el( 'p', 'nino-admin-hint', '' );
			const fields = el( 'div', 'builder-source-fields' );
			let waiting = null;
			let asked = 0;

			const show = function( found, more ) {

				list.innerHTML = '';

				found.forEach( function( entry ) { list.appendChild( entry ) } );
				note.textContent = found.length === 0 ? word('source/none-found') : ( more === true ? word('source/more') : '' );
			};

			const ask = function() {

				const query = search.querySelector('input').value.trim();
				const mine = query.toLowerCase();
				const turn = ++asked;

				api( 'keys', { kind : spec.kind === 'image' ? 'image' : 'text', query : query }, function( status, response ) {

					if( turn !== asked || status !== 200 )
						return;

					const out = [];
					const draft = spec.kind === 'image' ? Object.assign( {}, S.images, S.pictures ) : S.texts;
					const seen = new Set();

					// What is on the page - saved or not - first, as it is now; the rest as the server found it. A text is shown first, and where it is from quietly behind it
					Object.keys( draft ).filter( function( key ) { return key.indexOf( '/template/'+ S.template+ '/' ) === 0 } ).sort().forEach( function( key ) {

						const name = key.slice( key.lastIndexOf('/') + 1 );
						const text = spec.kind === 'image' ? '' : shortened( textOf( key ) !== '' ? textOf( key ) : fallbackText( key ), 80 );
						const label = spec.kind === 'image' ? String( draft[key].label ?? '' ) : '';
						const block = S.top.find( function( node ) { return node.n !== undefined && idsOf( [ node ], new Set() ).has( key.split('/')[3] ) } );
						const root = block === undefined ? '' : idOf( block );

						if( mine !== '' && ( name+ ' '+ text+ ' '+ label+ ' '+ key ).toLowerCase().indexOf( mine ) === -1 )
							return;

						seen.add( key );
						out.push( entryOf( label !== '' ? label : ( text !== '' ? text : name ), root === '' ? word(																																																																																																			ownWord( 'source/page', 'source/page-block' ) ) : word(																																																																																																																																																																																																																																																													ownWord( 'source/page-of', 'source/page-of-block' ), root.charAt(0).toUpperCase()+ root.slice( 1 ) ), '', function() { finish( { form : 'key', written : writtenFor( key ) } ) }, '', key ) );
					} );

					response.entries.forEach( function( entry ) {

						if( seen.has( entry.key ) === true || entry.key.indexOf( '/template/'+ S.template+ '/' ) === 0 )
							return;

						// One row for a key, whatever the server says: the same address twice is the same text
						seen.add( entry.key );
						out.push( entryOf( entry.text !== '' ? entry.text : entry.name, areaOf( entry ), S.adapter.frameBlock === true && entry.withheld === true ? word('source/withheld') : '', function() { finish( { form : 'key', written : entry.key, text : entry.text } ) }, '', entry.key ) );
					} );

					show( out, response.more );
				} );
			};

			search.querySelector('input').addEventListener( 'input', function() {
				wn.clearTimeout( waiting );
				waiting = wn.setTimeout( ask, 200 );
			} );

			// ONE scroll, the dialog's: the search stays at the top, and under it the groups - the texts or pictures of the site, then the fields of the element - each with a quiet heading and
			// the sentences that belong to it
			const texts = el( 'section', 'builder-source-group' );

			texts.appendChild( el( 'h4', 'builder-offer-group', word( spec.kind === 'image' ? 'source/group-images' : 'source/group-texts' ) ) );
			texts.appendChild( list );
			texts.appendChild( note );

			if( spec.kind !== 'image' )
				texts.appendChild( el( 'p', 'nino-admin-hint', word( S.adapter.frameBlock === true ? 'source/elsewhere-block' : 'source/elsewhere-note' ) ) );

			box.appendChild( search );
			box.appendChild( texts );

			// The field of the element: where there is a loop, the fields of the type of its elements - else the sentence that says why there is none
			fields.className += ' builder-source-group';
			fields.appendChild( el( 'h4', 'builder-offer-group', word('source/field-title') ) );

			if( loop === null || loop === '' )
				fields.appendChild( el( 'p', 'nino-admin-hint', word( loop === null ? 'source/no-loop' : 'source/loop-first' ) ) );
			else {

				const holder = el( 'ul', 'builder-source-list' );

				fields.appendChild( holder );
				api( 'keys', { kind : 'fields', type : loop }, function( status, response ) {

					if( status !== 200 )
						return;

					// The fields of the model by the words the model gives them, the ones every element has - its number, its address, its short name - quietly at the end
					const technical = [ 'id', 'uri', 'slug' ];
					const names = Object.keys( response.fields ).filter( function( name ) {
						return spec.kind === 'image' ? response.fields[name] === 'image' : [ 'string', 'integer', 'double', 'boolean', 'date', 'datetime' ].indexOf( response.fields[name] ) !== -1;
					} );

					const labelled = function( name ) { return response.labels[name] !== undefined && response.labels[name] !== '' };
					const plain = names.filter( function( name ) { return technical.indexOf( name ) === -1 } );

					// By the words the model gives them first, then those that have only their name, the ones every element has at the end - nothing is left out: each is a text that can be shown
					plain.filter( labelled ).concat( plain.filter( function( name ) { return labelled( name ) === false } ), names.filter( function( name ) { return technical.indexOf( name ) !== -1 } ) ).forEach( function( name ) {
						holder.appendChild( entryOf( technical.indexOf( name ) !== -1 ? word( 'source/field-'+ name ) : ( labelled( name ) ? response.labels[name] : name ), '', '', function() { finish( { form : 'field', written : '.'+ name } ) }, technical.indexOf( name ) !== -1 ? '' : name ) );
					} );

					if( holder.children.length === 0 )
						fields.appendChild( el( 'p', 'nino-admin-hint', word('source/no-field') ) );
				} );
			}

			// The fields of the element are few and what a loop is for: they stand first where there is a loop to take them from, the texts of the site - which may be many - under them
			if( loop !== null && loop !== '' )
				box.insertBefore( fields, texts );
			else
				box.appendChild( fields );

			ask();

			return box;
		};

		const fresh = function() {

			const box = el( 'div', 'builder-source-new' );
			const problem = oops();

			if( scope === '' ) {
				box.appendChild( el( 'p', 'nino-admin-hint', word('source/no-scope') ) );
				return box;
			}

			const first = node.n.replace( /^.*-/, '' );
			const called = Nino.adminUi.textField( { key : 'source-name', label : word('source/name'), value : spec.attr === '' ? first : spec.attr, hint : word('source/name-hint') } );
			const used = namesIn( scope );
			const input = called.querySelector('input');
			let name = input.value;

			for( let count = 2; used.has( name ) === true && count < 1000; count++ )
				name = ( spec.attr === '' ? first : spec.attr )+ '-'+ count;

			input.value = name;
			box.appendChild( called );

			let text = null;
			let label = null;
			let width = null;
			let height = null;

			if( spec.kind === 'image' ) {

				label = Nino.adminUi.textField( { key : 'source-label', label : word('source/label'), value : S.schemas[node.n] === undefined ? '' : localized( S.schemas[node.n].label ) } );
				width = Nino.adminUi.numberField( { key : 'source-width', label : word('source/width'), value : 1200, min : 16, max : 4096 } );
				height = Nino.adminUi.numberField( { key : 'source-height', label : word('source/height'), value : 800, min : 16, max : 4096 } );
				box.appendChild( label );
				box.appendChild( width );
				box.appendChild( height );
			}
			else {

				const rich = spec.kind === 'text' && sourceOf( rel ) !== null && spec.attr === '' && sourceOf( rel ).format !== 'plain' && sourceOf( rel ).format !== 'inline';
				const field = el( 'label', 'nino-admin-field' );

				text = el( rich === true ? 'textarea' : 'input', 'nino-admin-input' );
				field.appendChild( el( 'span', '', word( spec.kind === 'link' ? 'source/address-text' : 'source/text-in', Nino.adminUi.localeName( S.locale ) ) ) );

				if( rich === true )
					text.rows = 4;
				else
					text.type = 'text';

				text.value = spec.kind === 'link' ? '' : freshText();
				field.appendChild( text );
				box.appendChild( field );
			}

			box.appendChild( problem );
			box.appendChild( Nino.adminUi.button( word('source/apply'), function() {

				const now = input.value.trim();

				if( NAME.test( now ) === false || now.length > 40 )
					return error( problem, word('source/bad-name') );

				if( namesIn( scope ).has( now ) === true )
					return error( problem, word( ownWord( 'source/taken', 'source/taken-block' ) ) );

				if( spec.kind === 'image' )
					return finish( { form : 'new', name : now, label : label.querySelector('input').value.trim() === '' ? now : label.querySelector('input').value.trim(), width : Number( width.querySelector('input').value ), height : Number( height.querySelector('input').value ) } );

				if( text.value.trim() === '' || ( spec.kind === 'link' && ADDRESS.test( text.value.trim() ) === false ) )
					return error( problem, word( spec.kind === 'link' ? 'source/bad-address' : 'source/empty-text' ) );

				finish( { form : 'new', name : now, text : text.value } );
			}, { className : 'nino-admin-btn-primary' } ) );

			return box;
		};

		const plain = function( which ) {

			const box = el( 'div', 'builder-source-plain' );
			const problem = oops();
			let field = null;

			if( which === 'page' ) {

				const current = S.links.some( function( entry ) { return 'page:'+ entry.uri === given } ) === true ? given : '';

				field = Nino.adminUi.selectField( { key : 'source-page', label : word('source/page-label'), options : [ { value : '', label : word('source/page-choose') } ].concat( S.links.map( function( entry ) { return { value : 'page:'+ entry.uri, label : entry.name } } ) ), value : current } );
			}
			else
				field = Nino.adminUi.textField( { key : 'source-plain', label : word( which === 'address' ? 'source/address-label' : 'source/fixed-label' ), value : which === 'address' ? ( given !== '' && given.match( /^[~.]/ ) === null && given.indexOf('page:') !== 0 ? given : '' ) : fixed, hint : word( which === 'address' ? 'source/address-hint' : 'source/fixed-hint' ) } );

			box.appendChild( field );
			box.appendChild( problem );
			box.appendChild( Nino.adminUi.button( word('source/apply'), function() {

				const control = field.querySelector( which === 'page' ? 'select' : 'input' );
				const value = which === 'fixed' ? control.value : control.value.trim();

				if( which === 'page' && value === '' )
					return error( problem, word('source/page-choose') );

				if( which === 'address' && ADDRESS.test( value ) === false )
					return error( problem, word('source/bad-address') );

				if( which === 'fixed' && value.trim() === '' )
					return error( problem, word('source/empty-text') );

				finish( which === 'fixed' ? { form : 'fixed', text : value } : { form : which, written : value } );
			}, { className : 'nino-admin-btn-primary' } ) );

			return box;
		};

		const draw = function( tab ) {

			panel.innerHTML = '';
			panel.setAttribute( 'aria-labelledby', 'builder-source-tab-'+ tab );
			panel.appendChild( tab === 'pick' ? pick() : ( tab === 'new' ? fresh() : plain( tab ) ) );
		};

		body.appendChild( el( 'p', 'nino-admin-hint builder-source-now', word( 'source/now', fixed !== '' ? word( 'source/is-fixed', shortened( fixed, 60 ) ) : sayOf( spec, given, rel ) ) ) );
		strip.setAttribute( 'role', 'tablist' );
		strip.setAttribute( 'aria-label', word('source/tabs') );
		panel.id = 'builder-source-panel';
		panel.setAttribute( 'role', 'tabpanel' );

		tabs.forEach( function( tab ) {

			const button = el( 'button', 'nino-admin-tab', word( tab === 'pick' && spec.kind === 'text' && S.adapter.frameBlock === true ? 'source/tab-site' : 'source/tab-'+ tab ) );

			button.type = 'button';
			button.id = 'builder-source-tab-'+ tab;
			button.setAttribute( 'role', 'tab' );
			button.setAttribute( 'aria-controls', 'builder-source-panel' );
			buttons[tab] = button;
			strip.appendChild( button );
		} );

		// The tab that is open is the one that shows what the call has now: of a link the page of the site or the address, else a value that is chosen; where it has nothing
		// the first tab of the kind - for a link the internal page - and for a text or a picture the choice of a value
		const open = spec.kind === 'link'
			? ( given.indexOf('page:') === 0 ? 'page' : ( given !== '' && given.match( /^[~.]/ ) === null ? 'address' : ( given !== '' ? 'pick' : tabs[0] ) ) )
			: 'pick';
		const first = tabs.indexOf( open ) === -1 ? tabs[0] : open;

		Nino.adminUi.buttonRow( buttons, first, draw, 'aria-selected' );
		body.appendChild( strip );
		body.appendChild( panel );
		draw( first );

		Nino.adminUi.choiceDialog( {
			title			: word( 'source/title', spec.label ),
			message		: word('source/note'),
			content		: body,
			size			: 'form',
			nested		: true,
			opener		: opener,
			choices		: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' } ],
			onChoose	: function() {

				if( choice === null )
					return;

				if( S.level < DESIGN )
					retarget( rel, spec, choice );
				else
					applySource( rel, spec, choice );
			},
		} );

		buttons[first].focus();
	};

	// The id above a place of the top level of the page: where a ~name of a call there is read
	const scopeAt = function( path ) {

		let list = S.top;
		let scope = '';

		for( const part of path.split('.') ) {

			const node = list[ Number( part ) ];

			if( node === undefined )
				break;

			if( node.n !== undefined && idOf( node ) !== '' )
				scope = idOf( node );

			list = Array.isArray( node.c ) === true ? node.c : [];
		}

		return scope;
	};

	// The pictures of the page that a person who changes the content may exchange: a call that is a picture and reads a slot of the page
	const pictureTargets = function() {

		const out = [];

		S.sources.forEach( function( entry ) {

			if( entry.kind !== 'image' || entry.key.indexOf( '/template/'+ S.template+ '/' ) !== 0 )
				return;

			const node = nodeAt( entry.path );
			const alt = node !== null && typeof ( node.a ?? {} ).alt === 'string' && node.a.alt.charAt(0) === '~' ? '/template/'+ S.template+ '/'+ scopeAt( entry.path )+ '/'+ node.a.alt.slice( 1 ) : '';

			out.push( { path : entry.path, key : entry.key, attribute : entry.attribute !== '', alt : alt, label : ( S.images[entry.key] ?? S.pictures[entry.key] ?? {} ).label ?? entry.key.slice( entry.key.lastIndexOf('/') + 1 ) } );
		} );

		return out;
	};

	/**
	 *	The dialog that exchanges a picture of the page where it stands: the picture and the button that uploads another - made at once, given by Save - and the alt text of
	 *	the picture, where it is a text of the page
	 *
	 *	@param		{Object}		target				One of pictureTargets()
	 */
	const openImage = function( target, opener ) {

		const body = el( 'div', 'builder-own-body' );
		const holder = el( 'div', 'builder-picture-holder' );
		const draw = function() {

			holder.innerHTML = '';
			holder.appendChild( pictureBox( target.key, target.label, draw ) );
		};

		draw();
		body.appendChild( holder );

		if( target.alt !== '' ) {

			const alt = Nino.adminUi.textField( { key : 'picture-alt', label : word('picture/alt'), value : textOf( target.alt ), maxLength : 250, hint : word('picture/alt-hint') } );

			alt.querySelector('input').addEventListener( 'change', function( event ) {

				const value = event.target.value;

				change( function() { S.texts[target.alt] = Object.assign( {}, S.texts[target.alt] ?? {}, { [S.locale] : value } ) } );
			} );
			body.appendChild( alt );
		}

		Nino.adminUi.choiceDialog( {
			title			: word( 'picture/replace-of', target.label ),
			message		: word('picture/replace-note'),
			content		: body,
			size			: 'form',
			opener		: opener,
			choices		: [ { value : 'close', label : Nino.adminUi.text('/_admin/common/label/close'), kind : 'secondary' } ],
			onChoose	: function() {

				S.imageBack = target.key;

				if( S.stale === false && S.view !== null )
					imageFocus( S.view.split.frame.contentDocument );
			},
		} );

		( holder.querySelector('button') ?? holder ).focus();
	};

	/**
	 *	The picture of a slot, as it is now - saved or chosen - with the button that uploads another: the file is made at once, and the slot is given it by Save. A slot that is not
	 *	the page's is shown and not changed here
	 *
	 *	@param		{string}		key						The slot
	 *
	 */
	const pictureBox = function( key, label, again, fallback ) {

		const box = el( 'div', 'builder-picture' );
		// A place of the page that is written and not made yet has the size the caller says: it is made with the first picture, and until then it is the placeholder
		const info = Object.assign( {}, fallback, S.images[key], S.pictures[key] );
		const own = key !== '' && key.indexOf( '/template/'+ S.template+ '/' ) === 0;
		const line = el( 'p', 'nino-admin-hint builder-picture-line', '' );

		if( typeof info.url === 'string' && info.url !== '' ) {

			const image = el( 'img', 'builder-picture-image' );

			image.src = info.url;
			image.alt = '';
			box.appendChild( image );
		}
		else
			box.appendChild( el( 'p', 'nino-admin-hint', word( S.pictures[key] !== undefined && S.pictures[key].file === undefined ? 'picture/placeholder' : 'picture/none' ) ) );

		line.setAttribute( 'role', 'status' );

		if( own === false || info.width === undefined ) {
			box.appendChild( el( 'p', 'nino-admin-hint', word( key === '' ? 'picture/no-slot' : 'picture/other' ) ) );
			return box;
		}

		// A picture of a block is the placeholder of the kernel: there is no file to give it
		if( S.adapter.uploads === false )
			return box;

		const input = el( 'input', 'builder-picture-file' );
		const button = Nino.adminUi.button( word( typeof info.url === 'string' && info.url !== '' ? 'picture/replace' : 'picture/upload' ), function() { input.click() }, { className : 'nino-admin-btn--small', name : word( 'picture/upload-of', label ) } );

		input.type = 'file';
		input.accept = 'image/*';
		input.hidden = true;
		input.tabIndex = -1;
		button.dataset.key = 'picture:'+ key;
		input.addEventListener( 'change', function() {

			if( input.files.length === 0 )
				return;

			line.textContent = word('picture/sending');

			api( 'upload', { uri : key, width : info.width, height : info.height }, function( status, response ) {

				if( status !== 200 ) {
					line.textContent = Nino.adminUi.api.errorText( status, response, '/_admin/builder/error/upload' );
					return;
				}

				S.staged.push( response.file );
				change( function() {
					S.pictures[key] = Object.assign( {}, S.pictures[key] ?? { label : info.label, width : info.width, height : info.height }, { file : response.file, url : response.url } );
				} );
				told( word( response.belowTarget === true ? 'picture/small' : 'picture/chosen' ) );

				if( typeof again === 'function' )
					again();

				const back = dc.querySelector( '[data-key="picture:'+ key+ '"]' );

				if( back !== null )
					back.focus();
			}, { file : input.files[0] } );
		} );

		box.appendChild( button );
		box.appendChild( input );
		box.appendChild( line );

		if( typeof S.pictures[key] === 'object' && typeof S.pictures[key].file === 'string' )
			box.appendChild( el( 'p', 'nino-admin-hint', word('picture/unsaved') ) );

		return box;
	};

	// A request to keep a block of the page or of a frame: the panel of the pages asks whoever answers the hook of the blocks that are kept
	const askBlocks = function( action, payload, done ) {
		Nino.admin.builder.call( action, payload, done );
	};

	/**
	 *	Mark the root of the block that was kept as the block it was kept as: block="<key>" behind its id, and no variant, as the root of block.tpl of that block has it. The mark is a change of
	 *	the draft like any other and is saved with the next save of the page or the frame
	 *
	 *	@param		{string}		key						The key the block was kept under
	 *	@param		{number}		[at]					The place of the root in the top level; the first block of the sheet where it is left out (the sheet of a frame)
	 *
	 *	@return		{void}
	 */
	const markBlock = function( key, at ) {

		const place = at === undefined ? S.top.findIndex( function( node ) { return kindOf( node ) === 'block' } ) : at;

		if( place < 0 || S.top[place] === undefined || kindOf( S.top[place] ) !== 'block' )
			return;

		change( function() {

			const root = S.top[place];
			const id = S.known[root.n].id;
			const marked = {};
			let put = false;

			Object.keys( root.a ?? {} ).forEach( function( name ) {

				if( name === 'block' || name === 'variant' )
					return;

				marked[name] = root.a[name];

				if( name === id ) {
					marked.block = key;
					put = true;
				}
			} );

			root.a = put === true ? marked : Object.assign( { block : key }, marked );

			// A block that was put in or switched to a variant and is not saved yet is claimed as it was made of: the claim goes with the mark - the block that was kept, no variant - or the store
			// refuses the root, whose marks differ from the ones that were claimed
			if( typeof id === 'string' && id !== '' && typeof root.a[id] === 'string' && S.inserted[root.a[id]] !== undefined )
				S.inserted[root.a[id]] = key;
		} );
	};

	/**
	 *	The dialog that makes a block of the project of the block of the page that is open: a name, a category and the folder it is kept in. It is made only where the
	 *	kernel takes it as a block; where it does not, the dialog says what is in the way and stays
	 *
	 */
	const openBlockSave = function( opener, at ) {

		const body = el( 'div', 'builder-own-body' );
		const name = Nino.adminUi.textField( { key : 'own-name', label : word('own/name'), required : true, maxLength : 80, value : '' } );
		const about = Nino.adminUi.textField( { key : 'own-about', label : word('own/about'), maxLength : 240, value : '', hint : word('own/about-hint') } );
		const kinds = [ 'intro', 'content', 'trust', 'offer', 'action', 'contact' ];
		const category = Nino.adminUi.selectField( { key : 'own-category', label : word('own/category'), options : kinds.map( function( kind ) { return { value : kind, label : word( 'insert/cat-'+ kind ) } } ), value : 'content' } );
		const key = Nino.adminUi.textField( { key : 'own-key', label : word('own/key'), maxLength : 40, value : '', hint : word('own/key-hint') } );
		let typed = false;
		let made = '';

		name.querySelector('input').addEventListener( 'input', function() {
			if( typed === false )
				key.querySelector('input').value = slugOf( name.querySelector('input').value );
		} );
		key.querySelector('input').addEventListener( 'input', function() { typed = true } );

		[ name, about, category, key ].forEach( function( part ) { body.appendChild( part ) } );

		Nino.adminUi.formDialog( {
			title			: word('own/title'),
			message		: word('own/note'),
			body			: body,
			submit		: word('own/title'),
			cancel		: Nino.adminUi.text('/_admin/common/label/cancel'),
			opener		: opener,
			onSubmit	: function( values, ctl ) {

				// What is wrong is said at the field it is about, which gets the focus; the dialog stays
				const refuse = function( label, text ) {

					const control = label.querySelector( label === category ? 'select' : 'input' );

					Nino.adminUi.fieldError( label, control, 'builder-own-problem', text );
					control.focus();
					ctl.idle();
				};

				if( name.querySelector('input').value.trim() === '' )
					return refuse( name, word('own/need-name') );

				if( NAME.test( key.querySelector('input').value ) === false )
					return refuse( key, word('own/bad-key') );

				askBlocks( 'keep', { template : S.template, locale : S.locale, tree : S.top, at : String( at ), key : key.querySelector('input').value, name : name.querySelector('input').value.trim(), description : about.querySelector('input').value.trim(), category : category.querySelector('select').value, texts : S.texts, pictures : picturesNow() }, function( status, response ) {

					if( status !== 200 ) {
						refuse( ( response ?? {} ).field === 'key' ? key : ( ( response ?? {} ).field === 'category' ? category : name ), Nino.adminUi.api.errorText( status, response, '/_admin/builder/error/own' ) );
						return;
					}

					S.catalog = null;
					markBlock( String( response.key ), at );
					made = name.querySelector('input').value.trim();

					// What the answerer adds - a picture that stayed a placeholder - is said behind the sentence of the block, with the words of its own code
					const note = response.note !== null && typeof response.note === 'object' ? ' '+ Nino.adminUi.api.errorText( status, response.note, '' ) : '';

					body.closest('dialog').addEventListener( 'close', function() { told( word( 'own/saved', made )+ note ) } );
					ctl.close();
				} );
			},
		} );
	};

	// --- the view "New page" ----------------------------------------------------------------------------------------

	/**
	 *	A field of a short value that every language of the site has - the name of the page, its address -: the name of the field with its (?), and a row for each language,
	 *	the language as a quiet badge in front of its input. The rows are a group, named by the name of the field
	 *
	 *	@param		{Object}		options				{ key, label, help, example, maxLength, locales }
	 *
	 *	@return		{Object}									{ el, inputs, rows } - the inputs and the rows (the labels) by language
	 */
	const perLanguage = function( options ) {

		const field = el( 'div', 'nino-admin-field' );
		const name = el( 'span', 'nino-admin-field-name', options.label );
		const group = el( 'div', 'builder-new-rows' );
		const inputs = {};
		const rows = {};

		options.locales.forEach( function( locale ) {

			const row = el( 'label', 'builder-new-row' );
			const input = el( 'input', 'nino-admin-input' );

			input.type = 'text';
			input.dataset.key = options.key+ '-'+ locale;
			input.setAttribute( 'aria-required', 'true' );

			if( options.maxLength !== undefined )
				input.maxLength = options.maxLength;

			if( options.example !== undefined )
				input.placeholder = options.example;

			row.appendChild( el( 'span', 'builder-new-language', Nino.adminUi.localeName( locale, options.locales ) ) );
			row.appendChild( input );
			group.appendChild( row );
			inputs[locale] = input;
			rows[locale] = row;
		} );

		field.appendChild( name );
		field.appendChild( group );
		Nino.adminUi.sectionHelp( name, group, options.help );

		// The star follows the words once the (?) has taken the name: the help is "Help for Name", not "Help for Name*"
		const star = el( 'span', 'nino-admin-required', '*' );

		star.setAttribute( 'aria-hidden', 'true' );
		name.querySelector('.nino-admin-field-text').appendChild( star );

		return { el : field, inputs : inputs, rows : rows };
	};

	// What a menu is called: the name it has in the words of the panel, else its identifier
	const menuName = function( nav ) {
		return Nino.content.getText( '/_admin/builder/page/menu-'+ nav ) !== '' ? word( 'page/menu-'+ nav ) : nav;
	};

	/**
	 *	The menus a page can be in: the name of the field with its (?) and a checkbox for each menu, a checklist of the workbench
	 *
	 *	@param		{Array}			navs					The keys of the menus
	 *
	 *	@return		{Object}									{ el, boxes } - the boxes by menu
	 */
	const menusField = function( navs ) {

		const field = el( 'div', 'nino-admin-field' );
		const name = el( 'span', 'nino-admin-field-name', word('page/menus') );
		const list = el( 'div', 'nino-admin-checklist' );
		const boxes = {};

		navs.forEach( function( nav ) {

			const label = el( 'label', '' );
			const box = el( 'input', '' );

			box.type = 'checkbox';
			box.value = nav;
			box.dataset.key = 'menu-'+ nav;
			boxes[nav] = box;
			label.appendChild( box );
			label.appendChild( el( 'span', '', menuName( nav ) ) );

			// The identifier stands quietly behind a name that the menu has
			if( menuName( nav ) !== nav )
				label.appendChild( el( 'small', 'nino-admin-checklist-state', nav ) );

			list.appendChild( label );
		} );

		field.appendChild( name );
		field.appendChild( list );
		Nino.adminUi.sectionHelp( name, list, word('page/menus-help') );

		return { el : field, boxes : boxes };
	};

	// What the Builder wrote of the pages - a page made, copied or taken away - is told to the shell, which lets the panels that show the same things ask again and
	// the window beside the workbench draw the website anew; where the writer knows the address of the page, it says it
	const announce = function( uri ) {
		[ 'templates', 'texts', 'slots', 'routes', 'navigations' ].forEach( function( topic ) { Nino.admin.touch( topic, uri ) } );
	};

	// What stands in the place of the choice of the block in the view that makes a copy: the page it is made from, which is no choice
	const copiedFrom = function( origin ) {

		const field = el( 'div', 'nino-admin-field' );

		field.appendChild( el( 'span', 'nino-admin-field-name', word('page/copy-source') ) );
		field.appendChild( el( 'p', 'builder-new-origin', word( 'page/copy-of', origin.label ) ) );

		return field;
	};

	/**
	 *	Draw the view that makes a page, at #builder/@new: the way back to the list, a name and an address for each language of the site - the address is proposed from the
	 *	name until it is written by hand -, the menus the page is in and the block it starts with, and the bar with the one button that makes it. What the server refuses
	 *	is said at the field it is about; the page that is made is opened as it stands. The view of a copy (#builder/@new/<page>) is the same form, filled with what the server
	 *	proposes, with the page it is made from where the block would be chosen
	 *
	 *	@param		{Element}		level					The element the view is drawn in
	 *	@param		{Object}		data					The answer of the list: the languages and the menus
	 *	@param		{Object|null}	origin				The answer of copyof for the view that makes the copy of a page: its names and addresses and menus, which the form starts with, and the page itself in
	 *																		place of the block to start with; null for a new page
	 *
	 *	@return		{Element|boolean}					Where the focus goes when the person opened the view: the name of the panel, the heading of the view
	 */
	const drawNew = function( level, data, origin ) {

		const locales = data.locales.filter( function( entry ) { return entry.active === true } ).map( function( entry ) { return entry.locale } );
		const native = locales.indexOf( data.native ) !== -1 ? data.native : locales[0];
		const form = el( 'form', 'builder-new-form' );
		const group = el( 'fieldset', '' );
		const names = perLanguage( { key : 'name', label : word('page/name'), help : word('page/name-help'), maxLength : 120, locales : locales } );
		const addresses = perLanguage( { key : 'address', label : word('page/address'), help : word( origin === null || origin === undefined ? 'page/address-hint' : 'page/copy-address-hint' ), example : word('page/address-example'), locales : locales } );
		const menus = menusField( data.navs );
		const copy = origin !== null && origin !== undefined;
		const start = copy === true ? copiedFrom( origin ) : Nino.adminUi.selectField( { key : 'block', label : word('page/start'), help : word('page/start-help'), options : [ { value : '', label : word('page/start-none') } ], value : '' } );
		const chosen = copy === true ? null : start.querySelector('select');
		const message = el( 'p', '' );
		const primary = Nino.adminUi.button( word( copy === true ? 'page/copy-title' : 'page/title' ), null, { type : 'submit' } );
		const bar = Nino.adminUi.actionBar( { status : { line : message, fresh : true }, primary : primary } );
		const touched = {};
		let sending = false;

		level.innerHTML = '';
		form.id = 'builder-new-form';
		form.noValidate = true;
		const legend = el( 'legend', '', word( copy === true ? 'page/copy-open' : 'page/open' ) );

		group.appendChild( legend );
		group.appendChild( names.el );
		group.appendChild( addresses.el );

		if( data.navs.length > 0 )
			group.appendChild( menus.el );

		group.appendChild( start );
		Nino.adminUi.sectionHelp( legend, group, word( copy === true ? 'page/copy-note' : 'page/note' ) );
		form.appendChild( group );
		form.appendChild( bar.el );
		bar.line.bind( form );

		level.appendChild( Nino.adminUi.contextBar( {
			back : { to : word('label/pages'), href : Nino.admin.router.href( 'builder', tabParts() ), onClick : function() { Nino.admin.builder.go( tabParts() ) } },
		} ) );
		level.appendChild( form );

		// The copy starts from the names and the addresses of the page it is made from - the addresses are the ones the server found free, and stay until a hand changes them
		if( copy === true ) {

			locales.forEach( function( locale ) {
				names.inputs[locale].value = origin.names[locale] ?? '';
				addresses.inputs[locale].value = origin.addresses[locale] ?? '';
				touched[locale] = true;
			} );

			Object.keys( menus.boxes ).forEach( function( nav ) { menus.boxes[nav].checked = origin.navs.indexOf( nav ) !== -1 } );
		}

		// The address of a language is proposed from its name until a hand has written it
		locales.forEach( function( locale ) {

			addresses.inputs[locale].addEventListener( 'input', function() { touched[locale] = addresses.inputs[locale].value !== '' } );
			names.inputs[locale].addEventListener( 'input', function() {

				if( touched[locale] === true )
					return;

				const slug = slugOf( names.inputs[locale].value, MAX_SLUG );

				addresses.inputs[locale].value = slug === '' ? '' : '/'+ slug;
			} );
		} );

		if( copy === false )
			Nino.admin.builder.call( 'blocks', {}, function( status, response ) {

				if( status !== 200 )
					return;

				response.blocks.filter( function( entry ) { return entry.off === null } ).forEach( function( entry ) {
					chosen.appendChild( Object.assign( el( 'option', '', localized( entry.name )+ ( entry.unlisted === true ? ' · '+ word('variant/hidden') : '' ) ), { value : entry.key } ) );
				} );
			} );

		// What is wrong is said at the field it is about, in the line of the bar and in the field, which has the focus
		const refuse = function( wrapper, input, key, text ) {

			Nino.adminUi.fieldError( wrapper, input, 'builder-new-error-'+ key, text );
			bar.line.fail( word('error/create') );
			input.focus();
		};

		const check = function() {

			const missing = Nino.content.getText('/_admin/common/error/missing');

			for( const kind of [ [ names, 'name', 'page/name' ], [ addresses, 'address', 'page/address' ] ] )
				for( const locale of locales )
					if( kind[0].inputs[locale].value.trim() === '' ) {
						refuse( kind[0].rows[locale], kind[0].inputs[locale], kind[1]+ '-'+ locale, Nino.adminUi.format( missing, word( kind[2] )+ ' ('+ Nino.adminUi.localeName( locale, locales )+ ')' ) );
						return false;
					}

			return true;
		};

		const submit = function( done ) {

			Nino.adminUi.clearFieldErrors( form );

			if( sending === true || check() === false ) {
				done( false );
				return;
			}

			const sent = { names : {}, addresses : {}, navs : Object.keys( menus.boxes ).filter( function( nav ) { return menus.boxes[nav].checked } ) };

			if( copy === true )
				sent.from = origin.template;
			else
				sent.block = chosen.value;

			locales.forEach( function( locale ) {
				sent.names[locale] = names.inputs[locale].value;
				sent.addresses[locale] = addresses.inputs[locale].value;
			} );

			sending = true;
			primary.disabled = true;
			bar.line.saving();

			Nino.admin.builder.call( copy === true ? 'duplicate' : 'create', sent, function( status, response ) {

				if( status !== 200 ) {

					sending = false;
					primary.disabled = false;

					const named = ( response ?? {} ).field;
					const target = named === 'uri' || named === 'template' ? 'address-'+ native : ( typeof named === 'string' ? named.replace( /^httpUri-/, 'address-' ) : '' );
					const where = target.indexOf('name-') === 0 ? [ names, target.slice( 5 ) ] : ( target.indexOf('address-') === 0 ? [ addresses, target.slice( 8 ) ] : null );
					const text = Nino.adminUi.api.errorText( status, response, '/_admin/builder/error/create' );

					if( where !== null && where[0].inputs[where[1]] !== undefined ) {
						Nino.adminUi.fieldError( where[0].rows[where[1]], where[0].inputs[where[1]], 'builder-new-error-'+ target, text );
						where[0].inputs[where[1]].focus();
						bar.line.fail( word('error/create') );
					}
					else if( target === 'block' && chosen !== null ) {
						Nino.adminUi.fieldError( start, chosen, 'builder-new-error-block', text );
						chosen.focus();
						bar.line.fail( word('error/create') );
					}
					else
						bar.line.fail( text );

					done( false );
					return;
				}

				// The form holds what is made: nothing is lost by leaving it, and the page that was made is opened - unless the answer of a question has taken the person elsewhere
				N.taken = valuesOf();
				announce();
				Nino.adminUi.say( word( 'page/made', names.inputs[ locales.indexOf( Nino.admin.workLocale.current ) !== -1 ? Nino.admin.workLocale.current : native ].value.trim() ) );
				Nino.admin.builder.init( function() {

					if( N.open === true )
						Nino.admin.builder.go( [ response.slug ], { focus : 'page' } );
				} );
				done( true );
			} );
		};

		form.addEventListener( 'submit', function( event ) {
			event.preventDefault();
			submit( function() {} );
		} );

		// What the form holds, to know whether it holds more than was taken for saved
		const valuesOf = function() {
			return JSON.stringify( [ locales.map( function( locale ) { return [ names.inputs[locale].value, addresses.inputs[locale].value ] } ), Object.keys( menus.boxes ).map( function( nav ) { return menus.boxes[nav].checked } ), chosen === null ? '' : chosen.value ] );
		};

		N.bar = bar;
		N.taken = valuesOf();

		// The form is no view of the language of the workbench - it shows them all - so the choice of another asks nothing of it and loses nothing (see choosing())
		if( typeof Nino.admin.dirty === 'object' ) Nino.admin.dirty.register( 'builder', {
			bar			: function() { return bar.el },
			save		: submit,
			saving	: function() { return sending === true },
			discard	: function() { N.taken = valuesOf() },
			isDirty	: function() { return N.choosing === false && N.open === true && valuesOf() !== N.taken },
		} );

		return nameOfPanel();
	};

	// The heading of the list is the name of the panel: the first heading in it is the title of the group of the frames, which is no place for the focus
	const nameOfPanel = function() {

		const pane = dc.getElementById('builder-list').closest('[data-panel]');
		const title = pane === null ? null : pane.querySelector('.admin-panel-title');

		return title === null ? true : title;
	};

	// Whether an address is the one of the view that makes a page: #builder/@new - or, with the word of a page behind it, the one that makes the copy of that page
	const isNew = function( parts ) {

		// A word a panel made is an object (router.word()), one the router read is a part that says it is one
		const word = typeof parts[0] === 'object' && parts[0] !== null ? parts[0].word === '@new' : Nino.admin.router.isWord( parts, 0, 'new' );

		return word === true && ( parts.length === 1 || ( parts.length === 2 && templateOf( parts[1] ) !== '' ) );
	};

	// The address of the view that is open: that of a copy names the page it is made from
	const newParts = function() {
		return N.source === '' ? [ Nino.admin.router.word('new') ] : [ Nino.admin.router.word('new'), N.source ];
	};

	// The page a view that makes a copy is about: the word behind #builder/@new, '' for the view that makes a new page
	const sourceOfNew = function( parts ) {
		return parts.length === 2 ? parts[1] : '';
	};

	// The view is shown for the account that may make a page, by the address #builder/@new - or #builder/@new/<page> for the copy of a page, which asks the server for
	// what the form starts from: any other account is taken to the list
	const showNew = function() {

		leaveView();

		S.ready = false;

		if( S.list === null || S.list.create !== true ) {
			N.open = false;
			N.source = '';
			Nino.admin.builder.go( [] );
			return;
		}

		const source = sourceOfNew( here().parts );

		N.open = true;
		N.source = source;
		Nino.admin.router.set( 'builder', newParts() );

		if( source === '' ) {
			Nino.adminUi.showLevel( 'builder-new', { focus : drawNew( dc.getElementById('builder-new'), S.list, null ) } );
			return;
		}

		Nino.admin.builder.call( 'copyof', { template : templateOf( source ), locale : Nino.admin.workLocale.current }, function( status, response ) {

			// The person has gone elsewhere while the answer was on its way
			if( N.open !== true || N.source !== source )
				return;

			if( status !== 200 ) {

				N.open = false;
				N.source = '';
				Nino.admin.builder.go( [] );
				listFail( status, response, '/_admin/builder/error/copy' );
				return;
			}

			Nino.adminUi.showLevel( 'builder-new', { focus : drawNew( dc.getElementById('builder-new'), S.list, response ) } );
		} );
	};


	// --- the settings of a component, by the schema ---

	const ON = [ '1', 'true', 'yes', 'on' ];

	const ensureAttrs = function( node ) {

		if( node.a === undefined || node.a === null || Array.isArray( node.a ) === true )
			node.a = {};

		return node.a;
	};

	// Set an attribute of the component at a place - or take it away where the value is none or is the default the register draws without it
	const setAttr = function( rel, name, value ) {

		change( function() {

			const attrs = ensureAttrs( relNode( rel ) );

			if( value === null )
				delete attrs[name];
			else
				attrs[name] = value;
		} );
	};

	const attrWord = function( declared, option ) {

		const labels = declared.optionLabels;

		return labels !== null && labels !== undefined && labels[option] !== undefined ? localized( labels[option] ) : String( option );
	};

	// The three widths of a responsive choice - everywhere, from a tablet, from a desktop - as the parts of the value "100 m:33"
	const widthsOf = function( value ) {

		const out = { '' : '', m : '', l : '' };

		String( value ?? '' ).split( /\s+/ ).filter( function( part ) { return part !== '' } ).forEach( function( part ) {

			const colon = part.indexOf(':');

			if( colon === -1 )
				out[''] = part;
			else if( out[ part.slice( 0, colon ) ] !== undefined )
				out[ part.slice( 0, colon ) ] = part.slice( colon + 1 );
		} );

		return out;
	};

	const widthsWritten = function( widths, standard ) {

		const parts = [ widths[''] !== '' ? widths[''] : standard ];

		[ 'm', 'l' ].forEach( function( at ) {
			if( widths[at] !== '' )
				parts.push( at+ ':'+ widths[at] );
		} );

		return parts.join(' ');
	};

	// The sentence that explains what an attribute does: it stands behind the (?) at the name of the field, and is none where the schema has no hint
	const helpOf = function( declared ) {

		const hint = localized( declared.hint );

		return hint === '' ? undefined : hint;
	};

	// The (?) of a field that is made by hand - a strip of steps, the three rows of a width -: after its name, and tied to what it explains
	const withHelp = function( field, caption, control, declared, label ) {

		const hint = helpOf( declared );

		if( hint !== undefined )
			caption.appendChild( Nino.adminUi.fieldHelp( hint, { field : control, name : label } ) );

		return field;
	};

	// The options of a choice as the steps and the picks have them: a width is a share of the row, the numbers say so
	const optionsOf = function( name, declared ) {

		const percent = name === 'size' && declared.responsive === true && ( declared.optionLabels === null || declared.optionLabels === undefined ) && declared.options.every( function( option ) { return /^\d+$/.test( option ) } );

		return declared.options.map( function( option ) { return { value : option, label : percent === true ? option+ ' %' : attrWord( declared, option ) } } );
	};

	// What a choice for a width offers at a part of the value: at the first part - everywhere - the options, at the others also "like the width below"
	const partOptions = function( options, part ) {
		return part === '' ? options : [ { value : '', label : part === 'm' ? word('rows/below-tablet') : word('rows/below-desktop') } ].concat( options );
	};

	// One part of the value of a setting that has one for each width - "100 m:33" - is written: the rest of it stays, and the value that is the standard is no value
	const setPart = function( rel, name, declared, part, value ) {

		const next = widthsOf( ( relNode( rel ).a ?? {} )[name] ?? declared.default );

		next[part] = value;

		const text = widthsWritten( next, declared.default );

		setAttr( rel, name, text === declared.default ? null : text );
	};

	// Whether something is written for a width, by any of the settings: the dot at the device says so
	const isSetAt = function( rel, names, part ) {

		const given = relNode( rel ).a ?? {};
		const declared = S.schemas[relNode( rel ).n].attributes;

		return names.some( function( name ) {

			if( given[name] === undefined )
				return false;

			// The first part is written whenever another is - as the standard - and counts as set where it is something else
			return part === '' ? widthsOf( given[name] )[''] !== String( declared[name].default ) : widthsOf( given[name] )[part] !== '';
		} );
	};

	// The text of a device: everywhere, from a tablet, from a desktop - its tooltip, and the name that a screen reader says
	const deviceWord = function( device ) {
		return word( device.part === '' ? 'rows/all' : ( device.part === 'm' ? 'rows/tablet' : 'rows/desktop' ) );
	};

	// The width the page in the frame is laid out at is the one that is chosen in the lightbox: a choice of a width there is the same as the choice in the bar of the preview
	const showWidth = function( device ) {

		S.width = device.width;
		S.chosen = true;

		if( S.view !== null && S.view.preview !== undefined && S.view.preview !== null )
			S.view.preview.width( device.width );

		if( S.tools !== null && typeof S.tools.setWidth === 'function' )
			S.tools.setWidth( device.width );
	};

	// A device as a head of a column or a step: its picture, its name for a screen reader and the dot that says that a value is written for it
	const deviceHead = function( device, set ) {

		const head = el( 'span', 'builder-device' );

		head.title = deviceWord( device );
		head.appendChild( glyph( device.glyph, 16 ) );
		head.appendChild( el( 'span', 'nino-admin-sr-only', deviceWord( device ) ) );

		if( set === true )
			head.appendChild( el( 'span', 'builder-device-dot' ) ).setAttribute( 'aria-hidden', 'true' );

		return head;
	};

	// A setting that is off or on
	const isSwitchSetting = function( declared ) {
		return declared.options.length === 2 && declared.options.indexOf('off') !== -1 && declared.options.indexOf('on') !== -1;
	};

	// A setting that is off or on for each width, in ONE row: its name, and at the right the three devices as the heads of three small switches. A switch that writes nothing is quiet and
	// shows what it has from the width below - that is said by its name for a screen reader and by its tooltip, in no sentence of the row -, one that writes a value is drawn full, its device
	// has a dot, and the reset button at its side gives it back to the width below
	const switchRow = function( rel, name, declared ) {

		const label = localized( declared.label );
		const row = el( 'div', 'nino-admin-field builder-switch-row' );
		const caption = el( 'span', 'builder-field-label', label );
		const cells = el( 'div', 'builder-switch-cells' );
		const widths = widthsOf( ( relNode( rel ).a ?? {} )[name] ?? declared.default );

		caption.id = 'builder-switch-'+ rel.replace( /\./g, '-' )+ '-'+ name;
		row.setAttribute( 'role', 'group' );
		row.setAttribute( 'aria-labelledby', caption.id );
		row.appendChild( caption );

		DEVICES.forEach( function( device ) {

			const part = device.part;
			const own = widths[part];
			const written = part === '' ? own !== String( declared.default ) : own !== '';
			const inherited = part !== '' && own === '';
			const effective = inherited === true ? inheritedOf( widths, part ) : own;
			const below = part === 'm' ? word('rows/below-tablet') : word('rows/below-desktop');
			const name_ = label+ ' - '+ deviceWord( device )+ ( inherited === true ? ' - '+ word( effective === 'on' ? 'rows/shows-on' : 'rows/shows-off', below ) : '' );
			const cell = el( 'div', 'builder-switch-cell' );
			const field = Nino.adminUi.switchField( { key : rel+ ':'+ name+ ':'+ part, checked : effective === 'on', label : name_ } );

			field.title = name_;
			field.classList.add('builder-switch');

			if( inherited === true )
				field.classList.add('builder-width-inherited');

			field.querySelector('input').addEventListener( 'change', function( event ) {

				setPart( rel, name, declared, part, event.target.checked === true ? 'on' : 'off' );
				redrawBox();
			} );

			cell.appendChild( deviceHead( device, written ) );

			const control = el( 'div', 'builder-switch-control' );

			control.appendChild( field );

			// The way back stands at every width but the first and is locked where nothing is written, so the switch keeps its place when a value is written; a press builds the box
			// anew, so the focus goes to the switch of the same width in the new box
			if( part !== '' )
				control.appendChild( Nino.adminUi.resetButton( word( part === 'm' ? 'rows/reset-tablet' : 'rows/reset-desktop', label+ ' ('+ deviceWord( device )+ ')' ), function() { setPart( rel, name, declared, part, '' ); redrawBox() }, {
					className : 'builder-width-back',
					disabled : written === false,
					focus : function() { return S.box === null ? null : S.box.holder.querySelector( '[data-key="'+ rel+ ':'+ name+ ':'+ part+ '"]' ) },
				} ) );

			cell.appendChild( control );
			cells.appendChild( cell );
		} );

		row.appendChild( cells );

		return withHelp( row, caption, row, declared, label );
	};

	// A setting with a value for each width, alone in its section: the name, a row of the three devices as the heads of the columns and under each its choice
	const widthSingle = function( rel, name, declared, options ) {

		if( isSwitchSetting( declared ) === true )
			return switchRow( rel, name, declared );

		const label = localized( declared.label );
		const group = el( 'div', 'nino-admin-field builder-widths-set builder-widths-box' );
		const caption = el( 'span', 'builder-field-label', label );
		const grid = el( 'div', 'builder-widths-grid' );

		caption.id = 'builder-widths-'+ rel.replace( /\./g, '-' )+ '-'+ name;
		group.setAttribute( 'role', 'group' );
		group.setAttribute( 'aria-labelledby', caption.id );
		group.appendChild( caption );
		group.appendChild( grid );

		DEVICES.forEach( function( device ) {

			const head = deviceHead( device, false );
			const column = el( 'div', 'builder-widths-column' );

			head.dataset.part = device.part;
			column.appendChild( head );
			column.appendChild( widthControl( rel, name, declared, device.part, options, deviceWord( device ), redrawBox ) );
			grid.appendChild( column );
		} );

		return withHelp( group, caption, group, declared, label );
	};

	// Several settings with a value for each width in one section: ONE choice of the width - the devices, the one that is chosen is the width of the preview - and under it one choice
	// for each setting, for that width. The dot at a device says that a value is written for it. A change is one step of the undo, as ever
	// The value that a width has where it writes none: the one of the widths below it - the tablet has the phone's, the desktop the tablet's where it has one, else the phone's
	const inheritedOf = function( widths, part ) {
		return part === 'l' ? ( widths.m !== '' ? widths.m : widths[''] ) : widths[''];
	};

	/**
	 *	The control of one setting at one width. A choice that is off or on is a switch: on is what this width does - it hides, it reverses -, and a width that writes nothing is
	 *	quiet: the switch shows what it has from the width below it and says so in words, and a width that writes a value has the reset button, which gives it back to the one below.
	 *	A choice whose values have a picture - the alignments - is a strip of pictures, with a first step that is the value of the width below; any other is a choice
	 *
	 *	@param		{string}		rel
	 *	@param		{string}		name
	 *	@param		{Object}		declared
	 *	@param		{string}		part					'' (phone), 'm' (tablet) or 'l' (desktop)
	 *	@param		{Array}			options				[ { value, label } ]
	 *	@param		{string}		[caption]			The label, where it is not the setting's own
	 *
	 *	@return		{Element}
	 */
	const widthControl = function( rel, name, declared, part, options, caption, after ) {

		const widths = widthsOf( ( relNode( rel ).a ?? {} )[name] ?? declared.default );
		const label = caption ?? localized( declared.label );
		const key = rel+ ':'+ name+ ':'+ part;
		const own = widths[part];
		const below = part === 'm' ? word('rows/below-tablet') : word('rows/below-desktop');
		const set = function( value ) {

			setPart( rel, name, declared, part, value );

			if( typeof after === 'function' )
				after();
		};

		if( declared.options.length === 2 && declared.options.indexOf('off') !== -1 && declared.options.indexOf('on') !== -1 ) {

			const effective = own === '' ? inheritedOf( widths, part ) : own;
			const field = Nino.adminUi.switchField( { key : key, checked : effective === 'on', label : label, help : helpOf( declared ) } );

			field.querySelector('input').addEventListener( 'change', function( event ) { set( event.target.checked === true ? 'on' : 'off' ) } );

			// Nothing written at this width: the switch is quiet and says whose value it shows; a value that is written has its way back
			if( part !== '' && own === '' ) {
				field.classList.add('builder-width-inherited');
				field.appendChild( el( 'small', 'nino-admin-hint', word( effective === 'on' ? 'rows/shows-on' : 'rows/shows-off', below ) ) );
			}
			else if( part !== '' )
				field.appendChild( Nino.adminUi.resetButton( word( part === 'm' ? 'rows/reset-tablet' : 'rows/reset-desktop', label ), function() { set( '' ) }, { className : 'builder-width-back', focus : function() { return S.box === null ? null : S.box.holder.querySelector( '[data-key="'+ key+ '"]' ) } } ) );

			return field;
		}

		const pictures = options.map( function( option ) { return glyphOf( name, option.value ) } );

		if( pictures.length > 1 && pictures.every( function( one ) { return one !== null } ) ) {

			const box = el( 'div', 'nino-admin-field builder-steps-field' );
			const head = el( 'span', 'builder-field-label', label );
			const list = ( part === '' ? [] : [ { value : '', label : below, title : below, icon : 'chevrons-left' } ] ).concat( options.map( function( option, at ) { return { value : option.value, label : option.label, title : option.label, icon : pictures[at] } } ) );

			head.id = 'builder-steps-'+ key.replace( /[^a-z0-9]/gi, '-' );
			box.dataset.stepKey = key;
			box.appendChild( head );

			const steps = Nino.adminUi.steps( { labelledby : head.id, steps : list, value : own, onChange : set } );

			S.strips[key] = steps;
			box.appendChild( steps.el );

			return withHelp( box, head, steps.el, declared, label );
		}

		return Nino.adminUi.selectField( { key : key, label : label, options : partOptions( options, part ), value : own, help : helpOf( declared ), onChange : set } );
	};

	const widthGroup = function( rel, names ) {

		const group = el( 'div', 'builder-widths-group builder-widths-box' );
		const pick = el( 'div', 'nino-admin-field builder-width-pick' );

		// The row of the devices has no caption on the screen - the devices say what they are - and keeps its name for a screen reader
		const caption = el( 'span', 'nino-admin-sr-only', word('rows/width') );
		const list = el( 'div', 'nino-admin-dialog-fields builder-widths-list' );
		const box = S.box;
		const dots = {};

		caption.id = 'builder-width-pick-'+ rel.replace( /\./g, '-' );

		const strip = Nino.adminUi.steps( {
			labelledby	: caption.id,
			steps				: DEVICES.map( function( device ) { return { value : device.width, label : deviceWord( device ), title : deviceWord( device ), icon : device.glyph } } ),
			value				: box.width,
			onChange		: function( value ) {

				box.width = value;
				showWidth( DEVICES.find( function( device ) { return device.width === value } ) );
				fill();
			},
		} );

		// The dots: one at each device where something is written
		Array.from( strip.el.querySelectorAll('.nino-admin-steps-step') ).forEach( function( button, at ) {

			dots[DEVICES[at].part] = el( 'span', 'builder-device-dot' );
			dots[DEVICES[at].part].setAttribute( 'aria-hidden', 'true' );
			button.appendChild( dots[DEVICES[at].part] );
		} );

		const paintDots = function() {

			DEVICES.forEach( function( device ) { dots[device.part].hidden = isSetAt( rel, names, device.part ) === false } );
		};

		const fill = function() {

			const device = DEVICES.find( function( one ) { return one.width === box.width } ) ?? DEVICES[2];

			list.innerHTML = '';

			names.forEach( function( name ) {

				const declared = S.schemas[relNode( rel ).n].attributes[name];
				const field = widthControl( rel, name, declared, device.part, optionsOf( name, declared ), undefined, function() { paintDots(); fill() } );

				list.appendChild( field );
			} );
		};

		pick.appendChild( caption );
		pick.appendChild( strip.el );
		group.appendChild( pick );
		group.appendChild( list );
		paintDots();
		fill();

		return group;
	};

	// One attribute as the control its type says: a choice as a pick or a strip of steps, a responsive choice as three rows, a bool as a switch, a number, a line. What an
	// attribute reads - a text, an address, a picture - is a source and has its row in the content; the id is not changed and stands in the advanced part
	const attributeField = function( rel, name, declared ) {

		const node = relNode( rel );
		const given = ( node.a ?? {} )[name];
		const label = localized( declared.label );
		const standard = declared.default;
		const key = rel+ ':'+ name;
		const help = helpOf( declared );

		if( declared.type === 'choice' ) {

			// A choice between off and on is a switch
			if( declared.responsive !== true && declared.options.length === 2 && declared.options.indexOf('off') !== -1 && declared.options.indexOf('on') !== -1 ) {

				const field = Nino.adminUi.switchField( { key : key, checked : ( given === undefined ? standard : String( given ) ) === 'on', label : label, help : help } );

				field.querySelector('input').addEventListener( 'change', function( event ) {

					const now = event.target.checked === true ? 'on' : 'off';

					setAttr( rel, name, now === standard ? null : now );
				} );

				return field;
			}

			const options = optionsOf( name, declared );

			// A value for each width: a row of the devices over one choice for each - a setting that is alone in its section; with more of them the section has ONE choice of the width
			if( declared.responsive === true )
				return widthSingle( rel, name, declared, options );

			const current = given === undefined ? standard : String( given );

			// A value that is none of the options stays where it is, and says so: where a method listed the options, the thing that was chosen is gone and the label names the field
			const stray = given !== undefined && declared.options.indexOf( String( given ) ) === -1;

			if( stray === true )
				options.push( { value : String( given ), label : declared.listed === true ? word( 'field/gone', label ) : word( 'field/outside', String( given ) ) } );

			// A choice whose values the builder has a picture for - the alignments, the direction - is a strip of pictures, each named by its word: a value that has none is a word
			const pictures = options.map( function( option ) { return glyphOf( name, option.value ) } );
			const pictured_ = pictures.length > 1 && pictures.every( function( one ) { return one !== null } );
			const wide = pictured_ === false && ( stray === true || options.length > 6 || options.some( function( option ) { return option.label.length > 8 } ) );
			const set = function( value ) { setAttr( rel, name, value === standard ? null : value ) };

			if( wide === true )
				return Nino.adminUi.selectField( { key : key, label : label, options : options, value : current, onChange : set, help : help } );

			const box = el( 'div', 'nino-admin-field builder-steps-field' );
			const caption = el( 'span', 'builder-field-label', label );
			const steps = Nino.adminUi.steps( { labelledby : 'builder-steps-'+ rel.replace( /\./g, '-' )+ '-'+ name, steps : options.map( function( option, at ) { return { value : option.value, label : option.label, title : option.label, icon : pictured_ === true ? pictures[at] : undefined } } ), value : current, standard : standard, onChange : set } );

			// The strip is drawn again with the page of the settings: the focus finds its way back to it by this
			box.dataset.stepKey = key;
			S.strips[key] = steps;
			caption.id = 'builder-steps-'+ rel.replace( /\./g, '-' )+ '-'+ name;
			box.appendChild( caption );
			box.appendChild( steps.el );

			return withHelp( box, caption, steps.el, declared, label );
		}

		if( declared.type === 'bool' ) {

			const on = given === undefined ? standard === true : ( given === true || ON.indexOf( String( given ).toLowerCase() ) !== -1 );
			const field = Nino.adminUi.switchField( { key : key, checked : on, label : label, help : help } );

			field.querySelector('input').addEventListener( 'change', function( event ) {

				const now = event.target.checked === true;

				setAttr( rel, name, now === ( standard === true ) ? null : ( now === true ? true : 'off' ) );
			} );

			return field;
		}

		if( declared.type === 'int' ) {

			const field = Nino.adminUi.numberField( { key : key, label : label, value : given === undefined ? standard : Number( given ), min : declared.min ?? undefined, max : declared.max ?? undefined, help : help } );

			let told = null;

			field.querySelector('input').addEventListener( 'change', function( event ) {

				const value = String( event.target.value ).trim();
				const least = typeof declared.min === 'number' ? declared.min : null;
				const most = typeof declared.max === 'number' ? declared.max : null;

				if( told !== null ) {
					told.remove();
					told = null;
					Nino.adminUi.clearFieldErrors( event.target );
				}

				// A value the setting does not take is told at the field and stays out of the draft - the page keeps showing what the draft draws
				if( value !== '' && ( /^-?\d{1,9}$/.test( value ) === false || ( least !== null && Number( value ) < least ) || ( most !== null && Number( value ) > most ) ) ) {

					const text = least !== null && most !== null ? word( 'field/range-both', least, most ) : ( least !== null ? word( 'field/range-min', least ) : ( most !== null ? word( 'field/range-max', most ) : word('field/whole') ) );

					told = Nino.adminUi.fieldError( field, event.target, 'builder-number-error-'+ key.replace( /[^a-z0-9]/gi, '-' ), text );
					return;
				}

				setAttr( rel, name, value === '' || value === String( standard ) ? null : value );
			} );

			return field;
		}

		const line = Nino.adminUi.textField( { key : key, label : label, value : given === undefined ? '' : String( given ), help : help } );

		line.querySelector('input').addEventListener( 'change', function( event ) {
			setAttr( rel, name, event.target.value === '' ? null : event.target.value );
		} );

		return line;
	};

	// The variants of the block, as a choice in the lightbox of its root: a strip of steps for two to five - where an arrow key is a choice that is asked of the server once it has
	// rested - and a pick for more. A root that is its own layout, or of a block the project has not, shows that and no choice. The field is drawn with every page that is drawn
	const blockVariantField = function( at ) {

		const held = variantOfBlock( at );
		const label = word('variant/of-block');
		const help = { hint : word('variant/help') };
		let field;

		if( held.state !== 'block' || held.items.length < 2 ) {

			field = el( 'div', 'nino-admin-field' );
			field.appendChild( el( 'span', 'builder-field-label', label ) );
			field.appendChild( el( 'p', 'nino-admin-hint', blockShown( held ) ) );
			field.focusControl = function() {};
		}
		else if( held.items.length <= 5 ) {

			const caption = el( 'span', 'builder-field-label', label );
			const steps = Nino.adminUi.steps( { labelledby : 'builder-block-variant', steps : held.items.map( function( item ) { return { value : item[0], label : formShown( item ), disabled : ( item[2] ?? [] ).length > 0 } } ), value : held.current, onChange : function( value ) { queueVariant( at, value, 'box' ) } } );

			field = el( 'div', 'nino-admin-field builder-steps-field' );
			caption.id = 'builder-block-variant';
			field.appendChild( caption );
			field.appendChild( steps.el );
			withHelp( field, caption, steps.el, help, label );
			pickerLock( function( off ) { steps.disable( off ) }, true );
			field.focusControl = function() { steps.focus() };
		}
		else {

			field = Nino.adminUi.selectField( { key : 'root:block-variant', label : label, options : held.items.map( function( item ) { return { value : item[0], label : formShown( item ) } } ), value : held.current, help : help.hint, onChange : function( value ) {
				chooseVariant( at, value, 'box' );
			} } );

			const select = field.querySelector('select');

			Array.from( field.querySelectorAll('option') ).forEach( function( option ) {
				option.disabled = ( held.items.find( function( item ) { return item[0] === option.value } )[2] ?? [] ).length > 0;
			} );

			pickerLock( function( off ) { select.disabled = off }, true );
			field.focusControl = function() { select.focus() };
		}

		// A mark that names a variant the block has not is said beside the choice, in the words of the display
		if( held.state === 'block' && held.unknown === true && held.items.length >= 2 )
			field.appendChild( el( 'p', 'nino-admin-hint', blockShown( held ) ) );

		field.dataset.blockVariant = '';

		if( S.box !== null )
			S.box.variantField = field;

		return field;
	};

	// The field of the lightbox is the choice as the page that was drawn last has it: after a change by hand it says "own" and the way back is a step that can be chosen
	const refreshVariant = function() {

		const old = S.box.variantField;

		if( old === null || old === undefined || old.isConnected === false )
			return;

		const held = S.box.rel === 'root' ? variantOfBlock( rootAt() ) : undefined;
		const fresh = held === undefined ? null : blockVariantField( rootAt() );

		if( fresh === null ) {
			old.remove();
			S.box.variantField = null;
			return;
		}

		old.replaceWith( fresh );

		if( S.variantFocus === true ) {
			S.variantFocus = false;
			fresh.focusControl();
		}
	};

	// The look: the schema's and the ones the theme adds - a word of a look that the theme does not have stays where it is, with the sentence of the register
	const lookField = function( rel, node, schema, beside ) {

		const given = typeof ( node.a ?? {} ).look === 'string' ? node.a.look : '';
		const labelOf = function( look ) { return lookLabel( schema, look ) };
		const options = [ { value : '', label : word( 'look/standard', labelOf( schema.standard ) ) } ].concat( schema.looks.map( function( look ) { return { value : look, label : labelOf( look ) } } ) );

		if( given !== '' && schema.looks.indexOf( given ) === -1 )
			options.push( { value : given, label : word( 'look/missing', given ) } );

		return Nino.adminUi.selectField( { key : rel+ ':look', label : schema.attributes.look !== undefined ? localized( schema.attributes.look.label ) : word( beside === true ? 'field/look-component' : 'field/look' ), options : options, value : given, onChange : function( value ) { setAttr( rel, 'look', value === '' ? null : value ) } } );
	};

	// --- the additions of a component: "Adjust", under its look ---------------------------------------------------------------------------

	// The words of mod in the call, in the order the call has them
	const modWordsOf = function( node ) {
		return String( ( node.a ?? {} ).mod ?? '' ).split( /\s+/ ).filter( function( one ) { return one !== '' } );
	};

	// A word of the register in the words of this panel, any other as it is written
	const modShown = function( schema, one ) {
		return schema !== undefined && ( schema.modAxes ?? {} )[one] !== undefined ? word( 'mod/word-'+ one ) : one;
	};

	// The axes that get a switch: the ones the theme has additions for and the ones whose word the call names - the theme may have lost its only word of an axis, and the word is to be switched off -, in
	// the order of the register, each with the words of the theme, the word the call has in it - the first, where it names more than one - and whether the theme has that word. A word of the call that
	// is the word of another axis, or of none, is no state of this axis
	const modAxesOf = function( schema, node ) {

		const given = modWordsOf( node );
		const of = schema.modAxes ?? {};
		const has = schema.mods ?? {};
		const axes = [];

		Object.keys( of ).forEach( function( one ) {

			if( axes.indexOf( of[one] ) === -1 && ( has[of[one]] !== undefined || given.indexOf( one ) !== -1 ) )
				axes.push( of[one] );
		} );

		return axes.map( function( axis ) {

			const words = has[axis] ?? [];
			const current = given.find( function( one ) { return of[one] === axis } ) ?? '';

			return { axis : axis, words : words, current : current, missing : current !== '' && words.indexOf( current ) === -1 };
		} );
	};

	// The value of mod after a word is chosen in an axis ('' for none): what the call names in the axis - the words of it the theme has and the ones it has not - is replaced by the word, the rest of the
	// call stays, and the words stand in the order of Components::MODS, which the schema has as the order of modAxes. A word that is none of MODS stays too, behind the others: the finding says what is wrong with it
	const modWritten = function( schema, node, axis, chosen ) {

		const order = Object.keys( schema.modAxes ?? {} );
		const kept = modWordsOf( node ).filter( function( one ) { return ( schema.modAxes ?? {} )[one] !== axis } );
		const place = function( one ) { return order.indexOf( one ) === -1 ? order.length : order.indexOf( one ) };

		if( chosen !== '' )
			kept.push( chosen );

		return kept.map( function( one, at ) { return { one : one, at : at } } ).sort( function( first, second ) { return place( first.one ) - place( second.one ) || first.at - second.at } ).map( function( entry ) { return entry.one } ).join(' ');
	};

	// A word chosen in an axis is written into the call: the call that has no word left has no mod at all
	const setMod = function( rel, axis, chosen ) {

		const node = relNode( rel );
		const next = modWritten( S.schemas[node.n], node, axis, chosen );

		setAttr( rel, 'mod', next === '' ? null : next );
	};

	// How wide a strip of steps may be in the field of the lightbox, from the window it stands in - or, where the properties open in the column of a sheet, from that column, which is as wide as it is and no
	// more than the window says. Measured in Chromium. In a dialog: 30 px narrower than the window up to 600 px, and its field 64 px narrower than the dialog, so 281 px at 375 px of window and 226 px at 320 px;
	// from 640 px of window the label has a column of its own and the strip has 360 px (1280 px: field 536, label 176). In the column: the field is 23 px narrower than the column, and from 640 px of
	// window the label takes 144 px of it (1024 px: column 399, field 376, strip 232). A window or a column of no width - a test - has the room of the widest dialog
	const MOD_ROOM = 360;
	const modRoom = function( width, column ) {

		if( column > 0 )
			return column - 23 - ( width >= 640 ? 144 : 0 );

		return width > 0 ? Math.min( MOD_ROOM, width - 94 ) : MOD_ROOM;
	};

	// The width of the column of the sheet where the properties stand in it, and 0 in a dialog
	const modColumn = function() {
		return S.box !== null && S.box.panel === true && S.view !== null && S.view.split !== undefined && S.view.split.settings ? Number( S.view.split.settings.clientWidth ) || 0 : 0;
	};

	// Whether a strip of steps with these labels keeps to one line of that room, or the axis is a choice. A strip is about 5.2 px for each character of its labels and 27 px for each step - "None" and 4 words,
	// 34 characters, are 311 px, "None" and 3 words of 32 characters are 291 px, 20 characters in 4 steps are 195 px, 23 in 5 are 248 px - and it is clipped at the edge of its field, and widens the lightbox
	// where the field is a grid cell, so a long one is never a strip: the rule takes 5.5 px a character, which keeps what is measured above the edge
	const modFits = function( labels, room ) {
		return labels.reduce( function( sum, one ) { return sum + one.length * 5.5 + 27 }, 0 ) <= room;
	};

	// One axis: a strip of steps - none and the words - or, where that does not fit a line, a choice. A word the call names that the theme does not have is the chosen one and says so
	const modField = function( rel, node, schema, entry ) {

		const label = word( 'mod/axis-'+ entry.axis );
		const shown = function( one ) { return modShown( schema, one ) };
		const options = [ { value : '', label : word('mod/none') } ].concat( entry.words.map( function( one ) { return { value : one, label : shown( one ) } } ) );
		const key = rel+ ':mod:'+ entry.axis;
		const set = function( value ) { setMod( rel, entry.axis, value ) };

		if( entry.missing === true )
			options.push( { value : entry.current, label : word( 'look/missing', shown( entry.current ) ) } );

		if( modFits( options.map( function( option ) { return option.label } ), modRoom( wn.innerWidth, modColumn() ) ) === false )
			return Nino.adminUi.selectField( { key : key, label : label, options : options, value : entry.current, onChange : set } );

		const field = el( 'div', 'nino-admin-field builder-steps-field' );
		const caption = el( 'span', 'builder-field-label', label );
		const steps = Nino.adminUi.steps( { labelledby : 'builder-steps-'+ rel.replace( /\./g, '-' )+ '-mod-'+ entry.axis, steps : options.map( function( option ) { return { value : option.value, label : option.label, title : option.label } } ), value : entry.current, onChange : set } );

		field.dataset.stepKey = key;
		S.strips[key] = steps;
		caption.id = 'builder-steps-'+ rel.replace( /\./g, '-' )+ '-mod-'+ entry.axis;
		field.appendChild( caption );
		field.appendChild( steps.el );

		return field;
	};

	// The rows of "Adjust": a heading and one field for each axis the theme has additions for in this component; none for a component whose theme has none
	const modRows = function( rel, node, schema ) {

		const axes = modAxesOf( schema, node );

		if( axes.length === 0 )
			return [];

		return [ el( 'h4', 'builder-mods-heading', word('mod/heading') ) ].concat( axes.map( function( entry ) { return modField( rel, node, schema, entry ) } ) );
	};

	// --- the properties of a component: the lightbox ----------------------------------------------------------------------------------

	// The title the project gives a type of elements, else what the loop names
	const typeTitle = function( given ) {
		// The kernel's own placeholder type has the words of the placeholders whatever title the answer brings
		if( given.indexOf('/_') === 0 )
			return word('type/example');

		return ( S.types.find( function( entry ) { return entry.type === given } ) ?? { title : S.typeTitles[given] ?? given } ).title;
	};

	// The types of elements of the project are asked for once, where a loop shows one by its title; what comes is told to the caller
	const askTypes = function( then ) {

		if( S.types.length > 0 || S.typesAsked === true )
			return;

		S.typesAsked = true;
		api( 'keys', { kind : 'types' }, function( status, response ) {

			if( status === 200 && response.types.length > 0 ) {
				S.types = response.types;
				then();
			}
		} );
	};

	// The types of elements of the project, to choose what a loop shows
	const openType = function( rel, opener ) {

		api( 'keys', { kind : 'types' }, function( status, response ) {

			if( status !== 200 ) {
				S.view.bar.line.error( status, response );
				return;
			}

			S.types = response.types;

			const body = el( 'div', 'builder-offer' );
			const list = el( 'ul', 'builder-offer-list' );
			let picked = '';

			if( response.types.length === 0 )
				body.appendChild( Nino.adminUi.emptyState( word('type/empty') ) );

			response.types.forEach( function( entry ) {

				const item = el( 'li', 'builder-offer-item' );
				const button = el( 'button', 'nino-admin-btn builder-offer-pick', entry.title );

				button.type = 'button';
				button.addEventListener( 'click', function() {
					picked = entry.type;
					button.closest('dialog').close();
				} );
				item.appendChild( button );
				list.appendChild( item );
			} );
			body.appendChild( list );

			Nino.adminUi.choiceDialog( {
				title			: word('type/title'),
				message		: word('type/note'),
				content		: body,
				size			: 'form',
				nested		: true,
				opener		: opener,
				choices		: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' } ],
				onChoose	: function() {

					if( picked !== '' ) {
						change( function() { relNode( rel ).s = picked } );

						if( S.box !== null )
							S.box.fieldsAsk = true;
					}

					redrawBox();

					// The fields of the new type are what the sort is made of: they are asked for, and the lightbox is drawn again with them
					if( picked !== '' && S.level >= DESIGN )
						askFields( redrawBox );
				},
			} );

			const first = body.querySelector('button');

			if( first !== null )
				first.focus();
		} );
	};

	// Where a call reads its words from, at each place it does: its first word and each attribute that is a text, an address or a picture - and a loop reads the elements of a
	// type. `where` says where a value comes from: the field of an element, a text of another place than the page, or the page's own (a fixed text and a value that is not set too)
	const readsOf = function( rel ) {

		const node = relNode( rel );
		const schema = node === null || node === undefined || node.n === undefined ? undefined : S.schemas[node.n];
		const out = [];

		if( schema === undefined )
			return out;

		const place = function( kind, written ) {

			if( written.charAt(0) === '.' )
				return 'field';

			const key = kind === 'link' ? '' : keyOf( rel, written );

			return key !== '' && key.indexOf( '/template/'+ S.template+ '/' ) !== 0 ? 'shared' : 'own';
		};

		if( schema.loop === true && schema.source === 'none' )
			out.push( { form : 'type', kind : 'type', attr : '', label : word('loop/type'), written : typeof node.s === 'string' ? node.s : '', where : 'collection' } );

		const source = schema.source === 'none' ? null : sourceOf( rel );

		if( source !== null )
			out.push( { form : source.kind === 'fixed' ? 'fixed' : 'first', kind : source.kind === 'fixed' ? 'text' : source.kind, attr : '', label : word('field/content'), written : source.written, where : source.kind === 'fixed' ? 'own' : place( source.kind, source.written ), source : source } );

		// What stands under the source is told by what it is - the text, the picture, the target - and not by "content", which is the next section's name
		if( source !== null && out[out.length - 1].where !== 'own' )
			out[out.length - 1].label = word( 'source/label-'+ out[out.length - 1].kind );

		Object.keys( schema.attributes ).forEach( function( name ) {

			const declared = schema.attributes[name];
			const given = ( node.a ?? {} )[name];
			const written = typeof given === 'string' ? given : '';

			if( declared.type === 'text' || declared.type === 'link' || declared.type === 'image' )
				out.push( { form : 'attribute', kind : declared.type, attr : name, label : localized( declared.label ), written : written, where : place( declared.type, written ) } );
		} );

		return out;
	};

	// Where a link goes as the page has it: the address in the call, or the text of the key the call reads
	const linkTargetOf = function( rel, read ) {
		return read.written.charAt(0) === '~' ? textOf( keyOf( rel, read.written ) ) : read.written;
	};

	// What the content of a component is made of, for the account: a text that is written here, a picture that is exchanged here, and - for the one that may design - the sentence
	// of every other value with the button that changes its source. An account that may write the content only is given the texts of the page and its pictures, the alt of a
	// picture and every text attribute of its own among them, and where a link goes - the text of the key it reads or the address it holds - what the server lets it write; a key that a
	// link reads as well is the target of that link, and it is changed there, not as a text
	const contentPlan = function( rel, reads ) {

		const own = '/template/'+ S.template+ '/';
		const plan = [];
		const targets = reads.filter( function( read ) { return read.kind === 'link' && read.form === 'attribute' && read.written.charAt(0) === '~' } ).map( function( read ) { return keyOf( rel, read.written ) } );

		reads.forEach( function( read ) {

			if( read.where !== 'own' )
				return;

			const key = read.form === 'first' ? read.source.key : ( read.form === 'fixed' ? '' : keyOf( rel, read.written ) );
			const mine = key !== '' && key.indexOf( own ) === 0;

			if( read.kind === 'text' && read.form === 'fixed' && S.level >= DESIGN )
				plan.push( { how : 'text', read : read, key : '' } );
			else if( read.kind === 'text' && mine === true && ( S.level >= DESIGN || read.form === 'first' || ( read.form === 'attribute' && targets.indexOf( key ) === -1 ) ) && ( read.form !== 'first' || read.source.editable === true ) )
				plan.push( { how : 'text', read : read, key : key } );
			else if( read.kind === 'image' && mine === true && ( S.images[key] !== undefined || S.pictures[key] !== undefined ) )
				plan.push( { how : 'picture', read : read, key : key } );
			else if( S.level < DESIGN && read.kind === 'link' && read.form === 'attribute' && read.written !== '' && ( read.written.charAt(0) === '~' ? mine === true : read.written.charAt(0) !== '.' ) )
				plan.push( { how : 'link', read : Object.assign( {}, read, { written : linkTargetOf( rel, read ) } ), key : key } );
			else if( S.level >= DESIGN )
				plan.push( { how : 'sentence', read : read, key : key } );
		} );

		return plan;
	};

	// Whether the lightbox of a component has anything to show the account: the sources it reads from elsewhere and the content it may write, and for the one that may design the
	// look and the advanced part as well
	const hasProperties = function( rel ) {

		if( S.level >= DESIGN )
			return true;

		const reads = readsOf( rel );

		return reads.some( function( read ) { return read.where !== 'own' } ) === true || contentPlan( rel, reads ).length > 0;
	};

	// The place of the loop a component stands in: the nearest loop above it, null where it stands in none
	const loopAbove = function( rel ) {

		if( rel === 'root' || rootAt() === -1 )
			return null;

		const isLoop = function( candidate ) { return candidate !== undefined && candidate.n !== undefined && S.schemas[candidate.n] !== undefined && S.schemas[candidate.n].loop === true };
		let node = S.top[rootAt()];
		let at = 'root';
		let found = isLoop( node ) === true ? at : null;

		for( const part of rel.split('.').slice( 0, -1 ) ) {

			node = ( node.c ?? [] )[ Number( part ) ];
			at = childOf( at, part );

			if( node === undefined )
				break;

			if( isLoop( node ) === true )
				found = at;
		}

		return found;
	};

	// The places of the loops a container holds itself - its direct children, a slider or a column that shows a collection -, and none for a loop: its own lightbox is the loop's
	const loopsHeld = function( rel ) {

		const node = relNode( rel );
		const schema = node === null || node === undefined || node.n === undefined ? undefined : S.schemas[node.n];
		const out = [];

		if( schema === undefined || schema.loop === true )
			return out;

		( node.c ?? [] ).forEach( function( child, at ) {

			if( child.n !== undefined && S.schemas[child.n] !== undefined && S.schemas[child.n].loop === true )
				out.push( childOf( rel, at ) );
		} );

		return out;
	};

	// The way to the lightbox of a loop with the mouse, from the lightbox of what stands in it and of the container that holds it: the pencil of a loop is hidden and never aimed
	// at by the pointer, as what is in the loop is always nearer. A row with a button that closes this lightbox and opens the loop's, one for each loop the account has a lightbox for
	const reachRows = function( at, rel, opener, box ) {

		const places = [];
		const above = loopAbove( rel );

		if( above !== null )
			places.push( { rel : above, how : 'in' } );

		loopsHeld( rel ).forEach( function( held ) {

			if( places.every( function( place ) { return place.rel !== held } ) === true )
				places.push( { rel : held, how : 'holds' } );
		} );

		return places.filter( function( place ) { return hasProperties( place.rel ) === true } ).map( function( place ) {

			const loop = relNode( place.rel );
			const own = Nino.content.getText( '/_admin/builder/kind/'+ loop.n );
			const name = word( 'label/edit-component', own !== '' ? own : localized( S.schemas[loop.n].label ) );
			const path = absOf( place.rel );
			const row = el( 'div', 'builder-box-reach' );
			const button = Nino.adminUi.button( name, function() {

				box.next = function() { return openProperties( at, place.rel, opener, function() { penBack( path ) } ) };
				box.close();
			}, { className : 'nino-admin-btn--small', icon : 'repeat' } );

			button.dataset.key = rel+ ':reach:'+ place.rel;
			row.appendChild( el( 'p', 'nino-admin-hint', S.level >= DESIGN ? ( place.how === 'in' ? word('loop/reach-in') : word('loop/reach-holds') ) : ( place.how === 'in' ? word('loop/reach-in-read') : word('loop/reach-holds-read') ) ) );
			row.appendChild( button );

			return row;
		} );
	};

	// The text types a field may have where a text or an address is read: what a source of the kind text takes, as Tree::sourced() has it
	const TEXT_FIELDS = [ 'string', 'integer', 'double', 'boolean', 'date', 'datetime' ];

	// A field of the element, written as a call reads it
	const FIELD_WRITTEN = /^\.[A-Za-z][A-Za-z0-9_-]*$/;

	// Every place in the children of a loop that reads a field of its elements - the first word of a call or a text, a picture or an address attribute -, with the name of the
	// field, whether a picture or a text is read there and what the place is called. What stands in a loop of its own is read from that loop's type: it is not looked into
	const fieldReads = function( rel ) {

		const out = [];
		const walk = function( node ) {

			( node.c ?? [] ).forEach( function( child ) {

				const schema = child.n === undefined ? undefined : S.schemas[child.n];

				if( schema === undefined || schema.loop === true )
					return;

				const own = Nino.content.getText( '/_admin/builder/kind/'+ child.n );

				if( schema.source !== 'none' && typeof child.s === 'string' && FIELD_WRITTEN.test( child.s ) === true )
					out.push( { node : child, attr : '', field : child.s.slice( 1 ), kind : schema.source === 'image' ? 'image' : 'text', label : own !== '' ? own : localized( schema.label ) } );

				Object.keys( schema.attributes ).forEach( function( attr ) {

					const declared = schema.attributes[attr];
					const given = ( child.a ?? {} )[attr];

					if( [ 'text', 'link', 'image' ].indexOf( declared.type ) !== -1 && typeof given === 'string' && FIELD_WRITTEN.test( given ) === true )
						out.push( { node : child, attr : attr, field : given.slice( 1 ), kind : declared.type === 'image' ? 'image' : 'text', label : localized( declared.label ) } );
				} );

				walk( child );
			} );
		};
		const node = relNode( rel );

		if( node !== null && node !== undefined )
			walk( node );

		return out;
	};

	// The fields a loop's children read, one entry for each field, with what suits each in the type of the loop - a picture is read from a picture field, a text from a text
	// field - and whether the type has the field: null where the fields of the type are not known yet
	const fieldGroups = function( rel ) {

		const node = relNode( rel );
		const type = node === null || node === undefined || typeof node.s !== 'string' ? '' : node.s;
		const info = S.fieldInfo[type];

		if( info === undefined )
			return null;

		const technical = [ 'id', 'uri', 'slug' ];
		const groups = [];

		fieldReads( rel ).forEach( function( read ) {

			let group = groups.find( function( held ) { return held.field === read.field } );

			if( group === undefined ) {
				group = { field : read.field, kinds : [], labels : [] };
				groups.push( group );
			}

			group.kinds.push( read.kind );

			if( group.labels.indexOf( read.label ) === -1 )
				group.labels.push( read.label );
		} );

		groups.forEach( function( group ) {

			const image = group.kinds.every( function( kind ) { return kind === 'image' } );
			const suits = Object.keys( info.types ).filter( function( name ) { return image === true ? info.types[name] === 'image' : TEXT_FIELDS.indexOf( info.types[name] ) !== -1 } );

			group.options = suits.filter( function( name ) { return technical.indexOf( name ) === -1 } ).concat( suits.filter( function( name ) { return technical.indexOf( name ) !== -1 } ) );
			group.lacking = group.options.indexOf( group.field ) === -1;
		} );

		return { type : type, groups : groups };
	};

	// The children of a loop read another field where it read this one: every place of this loop, and no place of another loop or outside of it
	const remapField = function( rel, from, to ) {

		change( function() {
			fieldReads( rel ).forEach( function( read ) {

				if( read.field !== from )
					return;

				if( read.attr === '' )
					read.node.s = '.'+ to;
				else
					read.node.a[read.attr] = '.'+ to;
			} );
		} );
	};

	// The rows of the fields the children of a loop read: each a choice among the fields of its type that suit it, and where the type has not the field, the sentence that says so
	const fieldRows = function( rel, found ) {

		const rows = [ el( 'p', 'nino-admin-hint', word( 'fields/note', typeTitle( found.type ) ) ) ];

		found.groups.forEach( function( group, at ) {

			const options = group.options.map( function( name ) { return { value : name, label : fieldWord( found.type, name ) } } );

			if( group.lacking === true )
				options.unshift( { value : group.field, label : group.field } );

			rows.push( Nino.adminUi.selectField( {
				key			: rel+ ':fields:'+ at,
				label		: group.labels.join(', '),
				options	: options,
				value		: group.field,
				note		: group.lacking === true ? word( 'fields/missing', typeTitle( found.type ) ) : undefined,
				onChange	: function( value ) {
					remapField( rel, group.field, value );
					redrawBox();
				},
			} ) );
		} );

		return rows;
	};

	// The sentence of a value in words
	const sentenceOf = function( rel, read ) {

		if( read.form === 'type' )
			return read.written === '' ? word('type/none') : word( 'type/is', typeTitle( read.written ) );

		if( read.form === 'fixed' )
			return word( 'source/is-fixed', shortened( ( relNode( rel ).a ?? {} ).text ?? '', 60 ) );

		return sayOf( { kind : read.kind, attr : read.attr }, read.written, rel );
	};

	// The button that changes where a value comes from, for the one that may design
	const changeButton = function( rel, read ) {

		const spec = { kind : read.kind, attr : read.attr, label : read.label };
		const button = Nino.adminUi.button( read.form === 'type' ? word('type/change') : word('source/change'), function() {

			if( read.form === 'type' )
				openType( rel, button );
			else
				openSource( rel, spec, button );
		}, { className : 'nino-admin-btn--small', name : word( 'source/change-of', read.label ) } );

		button.dataset.key = rel+ ':source:'+ read.attr;

		return button;
	};

	// A value that is told and not written: its name at the left, what it is in a sentence and - for the one that may design, and for a link whose target the account may change - the button that changes it
	const sentenceRow = function( rel, read, mayChange ) {

		const row = el( 'div', 'nino-admin-field builder-box-row' );
		const value = el( 'div', 'builder-box-value' );

		const name = el( 'span', '', read.label );

		row.appendChild( name );
		value.appendChild( el( 'p', 'builder-box-sentence', sentenceOf( rel, read ) ) );

		// A text of another place is not changed here: where it is changed stands behind the (?), and where more pages read it that is said
		if( read.where === 'shared' && read.kind === 'text' ) {

			const key = keyOf( rel, read.written );

			name.appendChild( Nino.adminUi.fieldHelp( word('word/not-here'), { field : value, name : read.label } ) );

			if( S.uses[key] !== undefined )
				value.appendChild( el( 'p', 'builder-box-sentence', word( 'source/used', S.uses[key] ) ) );
		}

		if( S.level >= DESIGN || mayChange === true )
			value.appendChild( changeButton( rel, read ) );

		row.appendChild( value );

		return row;
	};

	// The language a field is in, at its name: the quiet code of the language - "DE" - and for what is the same in every language a quiet word; the name of the language is its
	// tooltip and said to a screen reader. No label with a ground of its own: the working language is the one of the whole workbench
	const languageTag = function( every ) {

		const tag = el( 'span', 'builder-field-lang' );
		const name = every === true ? word('field/all-languages') : Nino.adminUi.localeName( S.locale );

		tag.title = name;
		tag.appendChild( el( 'span', '', every === true ? name : String( S.locale ).slice( 0, 2 ).toUpperCase() ) ).setAttribute( 'aria-hidden', 'true' );
		tag.appendChild( el( 'span', 'nino-admin-sr-only', ' ('+ name+ ')' ) );

		return tag;
	};

	// A text of the format lines is shown in its field with a line where the value has a <br>, <br/> or <br />, and written back with a <br> for each line of the field: the
	// server makes a <br> of a newline and drops a break at either end, so what is saved for the same lines is what it was for the same <br>. Tabs and every other character
	// stay as they are - a text of a table is pasted with tabs, and "&amp;", "&lt;" and the tags are the value's, not the field's
	const linesShown = function( value ) {
		return String( value ).replace( /<br\s*\/?>/gi, '\n' );
	};

	const linesSaved = function( typed ) {
		return String( typed ).replace( /\r\n?|\n/g, '<br>' );
	};

	// The text a call reads and this page writes: one field, in the language of the view - a fixed text for every language -, whose change is one step of the undo
	const textRow = function( rel, step ) {

		const read = step.read;
		const fixed = read.form === 'fixed';
		const first = read.form === 'first';
		const format = first === true ? read.source.format : 'plain';
		const rich = first === true && read.kind === 'text' && format !== 'plain' && format !== 'inline';
		const now = function() { return fixed === true ? String( ( relNode( rel ).a ?? {} ).text ?? '' ) : textOf( step.key ) };
		const lines = first === true && read.kind === 'text' && format === 'lines';
		const value = now();
		const options = { key : rel+ ':'+ ( read.attr === '' ? 'content' : read.attr ), label : read.label, value : lines === true ? linesShown( value ) : value };

		// A text the language of the view has none of is shown as the page shows it - the text of the next language - and says so: the field begins empty
		if( fixed === false && value.trim() === '' && fallbackText( step.key ) !== '' ) {
			options.placeholder = lines === true ? linesShown( fallbackText( step.key ) ) : fallbackText( step.key );
			options.note = word( 'hint/missing', Nino.adminUi.localeName( S.locale ) );
		}

		if( rich === true )
			options.rows = 5;

		const field = rich === true ? Nino.adminUi.textareaField( options ) : Nino.adminUi.textField( options );

		field.querySelector('span').appendChild( languageTag( fixed ) );
		field.querySelector( rich === true ? 'textarea' : 'input' ).addEventListener( 'change', function( event ) {

			// What the field shows of the value is no change; the value, which may spell a break otherwise, stays as it is until the lines are changed
			if( lines === true && event.target.value === linesShown( now() ) )
				return;

			settle( { kind : fixed === true ? 'fixed' : 'text', key : step.key, format : format }, absOf( rel ), lines === true ? linesSaved( event.target.value ) : event.target.value, now(), true );
		} );

		return field;
	};

	// The picture a call reads and this page owns: the picture as it is and the button that uploads another
	const pictureRow = function( rel, step ) {

		const row = el( 'div', 'nino-admin-field builder-box-row' );
		const value = el( 'div', 'builder-box-value' );

		row.appendChild( el( 'span', '', step.read.label ) );
		value.appendChild( pictureBox( step.key, step.read.label, redrawBox ) );
		row.appendChild( value );

		return row;
	};

	// The button that makes a value come from another source, under a text or a picture of the page: for the one that may design
	const moreRow = function( rel, read ) {

		const row = el( 'div', 'builder-box-change' );

		row.appendChild( changeButton( rel, read ) );

		return row;
	};

	// What belongs with a link where the link is shown: where it opens - the window - stands under it, in the section the link is in, and not among the looks of the component
	const linkRows = function( rel, read ) {

		const schema = S.schemas[relNode( rel ).n];

		if( S.level < DESIGN || read.kind !== 'link' || read.attr === '' || schema.attributes.target === undefined || schema.attributes.target.type !== 'choice' )
			return [];

		return [ attributeField( rel, 'target', schema.attributes.target ) ];
	};

	// Whether a setting is shown with the link of its call and not among the looks
	const isLinkTarget = function( schema, name ) {
		return name === 'target' && schema.attributes.target.type === 'choice' && Object.keys( schema.attributes ).some( function( other ) { return schema.attributes[other].type === 'link' } );
	};

	const sourceRows = function( rel, reads ) {

		const rows = [];

		reads.filter( function( read ) { return read.where !== 'own' } ).forEach( function( read ) {

			if( read.form === 'type' )
				loopRows( rel, read ).forEach( function( row ) { rows.push( row ) } );
			else {
				rows.push( sentenceRow( rel, read ) );
				linkRows( rel, read ).forEach( function( row ) { rows.push( row ) } );
			}
		} );

		return rows;
	};

	// The key of a picture place in the details of a block: the id of the place, with the id of the part of the block it stands in in front of it
	const detailKey = function( scope, name ) {

		const root = idOf( S.top[rootAt()] );
		const inner = scope === root ? '' : ( scope.indexOf( root+ '-' ) === 0 ? scope.slice( root.length + 1 ) : scope );

		return ( inner === '' ? '' : inner+ '-' )+ name;
	};

	// A place has another id: the call reads it by the new id, and what the block holds under the old one - the words, the size of the picture - goes under the new
	const renamePlace = function( rel, read, name ) {

		const node = relNode( rel );
		const scope = scopeOf( rel );
		const base = '/template/'+ S.template+ '/'+ scope+ '/';
		const old = read.written.slice( 1 );
		const images = S.extra !== undefined && S.extra !== null && S.extra.details !== undefined && S.extra.details !== null ? S.extra.details.images : undefined;

		change( function() {

			if( read.attr === '' )
				node.s = '~'+ name;
			else
				ensureAttrs( node )[read.attr] = '~'+ name;

			[ S.texts, S.pictures ].forEach( function( held ) {

				if( held[base+ old] !== undefined ) {
					held[base+ name] = held[base+ old];
					delete held[base+ old];
				}
			} );

			if( images !== undefined && images[detailKey( scope, old )] !== undefined ) {
				images[detailKey( scope, name )] = images[detailKey( scope, old )];
				delete images[detailKey( scope, old )];
			}
		} );
		redrawBox();
	};

	// The row of a text attribute that reads no place: a button that makes the place - an id from the name of the attribute, a sample of its own words, and the words the call
	// holds already where it holds a fixed text - and binds the attribute to it
	const addPlaceRow = function( rel, node, read, scope ) {

		const row = el( 'div', 'nino-admin-field builder-box-row' );
		const value = el( 'div', 'builder-box-value' );
		const button = Nino.adminUi.button( word('place/add'), function() {

			const name = freeName( read.attr, scope );
			const key = '/template/'+ S.template+ '/'+ scope+ '/'+ name;
			const sample = read.written !== '' ? read.written : loremOf( name, /(title|label)$/.test( read.attr ) === true ? 3 : 8, kindOfPlace( node, 'plain' ) );

			change( function() {
				ensureAttrs( node )[read.attr] = '~'+ name;
				S.texts[key] = {};
				sampleLocales().forEach( function( locale ) { S.texts[key][locale] = sample } );
			} );
			redrawBox();
		}, { className : 'nino-admin-btn--small', icon : 'plus', name : word( 'place/add-of', read.label ) } );

		button.dataset.key = rel+ ':add:'+ read.attr;
		row.appendChild( el( 'span', '', read.label ) );
		value.appendChild( el( 'p', 'builder-box-sentence', word( 'place/add-note', read.label ) ) );
		value.appendChild( button );
		row.appendChild( value );

		return row;
	};

	// The rows of the place of a content in a block of the library: its id - the name of the place in the block, and where it becomes the page's -, how long its sample is for a
	// text, what format it is for a picture, and for an address nothing: where that goes is chosen on the page
	const placeRows = function( rel, reads ) {

		const rows = [];
		const node = relNode( rel );
		const scope = scopeOf( rel );
		const base = '/template/'+ S.template+ '/'+ scope+ '/';

		reads.forEach( function( read ) {

			// An address has no id here: where it goes is chosen on the page; where it opens is the call's own
			if( read.kind === 'link' ) {
				linkRows( rel, read ).forEach( function( row ) { rows.push( row ) } );
				return;
			}

			// A field of the elements of a loop is chosen from what the elements have: the id of a field, here, is the name of the field the placeholder elements are given
			if( read.written.charAt( 0 ) === '.' && read.kind !== 'link' ) {

				const type = loopOf( rel );
				const info = type === null || type === '' ? undefined : S.fieldInfo[type];

				if( info !== undefined ) {

					const names = Object.keys( info.types ).filter( function( field ) { return [ 'id', 'uri', 'slug' ].indexOf( field ) === -1 } );
					const current = read.written.slice( 1 );
					const options = names.map( function( field ) { return { value : field, label : fieldWord( type, field ) } } );

					if( names.indexOf( current ) === -1 )
						options.unshift( { value : current, label : current } );

					const pick = Nino.adminUi.selectField( { key : rel+ ':field:'+ ( read.attr === '' ? 'first' : read.attr ), label : read.attr === '' ? word('place/field') : word( 'place/field-of', read.label ), options : options, value : current, help : word('place/field-help'), onChange : function( value ) {

						change( function() {
							if( read.attr === '' )
								node.s = '.'+ value;
							else
								ensureAttrs( node )[read.attr] = '.'+ value;
						} );
						redrawBox();
					} } );

					rows.push( pick );
				}

				return;
			}

			// A text of the component that no place gives its words: the way to give it one is here, as the call is put into the block without it - binding it as it is put in would
			// make an icon with a label announce itself and show a caption nobody wrote. The alt of a picture is chosen on the page, and a text of the website that the call reads is the website's: a place would show its key
			if( read.form === 'attribute' && read.kind === 'text' && read.attr !== 'alt' && read.where === 'own' && read.written.charAt( 0 ) !== '~' && scope !== '' && S.adapter.readOnly !== true ) {
				rows.push( addPlaceRow( rel, node, read, scope ) );
				return;
			}

			if( read.form === 'type' || read.written.charAt( 0 ) !== '~' || read.written.length < 2 )
				return;

			const name = read.written.slice( 1 );
			const key = base+ name;
			const group = el( 'div', 'builder-place' );
			const field = Nino.adminUi.textField( { key : rel+ ':place:'+ ( read.attr === '' ? 'first' : read.attr ), label : read.attr === '' ? word('place/id') : word( 'place/id-of', read.label ), maxLength : 40, value : name, help : word('place/id-help') } );
			const problem = el( 'p', 'nino-admin-hint builder-source-error', '' );
			const becomes = el( 'p', 'nino-admin-hint builder-place-becomes', word( 'place/becomes', name ) );
			const input = field.querySelector('input');

			problem.setAttribute( 'role', 'alert' );
			problem.hidden = true;
			input.addEventListener( 'change', function() {

				const now = input.value.trim();

				if( now === name )
					return;

				if( NAME.test( now ) === false || now.length > 40 )
					problem.textContent = word('source/bad-name');
				else if( namesIn( scope ).has( now ) === true )
					problem.textContent = word( ownWord( 'source/taken', 'source/taken-block' ) );
				else {
					renamePlace( rel, read, now );
					return;
				}

				problem.hidden = false;
				input.value = name;
			} );
			group.appendChild( field );
			group.appendChild( problem );
			group.appendChild( becomes );

			if( read.kind === 'text' ) {

				const format = read.form === 'first' ? read.source.format : 'plain';
				const kind = kindOfPlace( node, format );
				const lengths = lengthsOf( kind ).map( function( entry ) { return { value : entry[0], label : kind.button === true ? ( entry[1] === 1 ? word('place/words-1') : word( 'place/words-n', entry[1] ) ) : word( 'place/len-'+ entry[0], entry[1] ) } } ).concat( [ { value : 'own', label : word('place/len-own') } ] );
				// The sample of a place is made from a length, and lengthOf() takes it for that length: "Own sample text" is no state of the words until something else is typed, so the choice
				// is kept for the session, per place, and drops when a length is chosen
				const chosenOwn = S.ownSample !== undefined && S.ownSample[key] === true;
				const current = chosenOwn === true ? 'own' : lengthOf( name, key, kind ) ?? 'own';
				const select = Nino.adminUi.selectField( { key : rel+ ':length:'+ name, label : word('place/length'), help : word('place/length-help'), options : lengths, value : current } );

				select.querySelector('select').addEventListener( 'change', function( event ) {

					const chosen = lengthsOf( kind ).find( function( entry ) { return entry[0] === event.target.value } );

					if( chosen === undefined ) {

						S.ownSample = Object.assign( S.ownSample ?? {}, { [key] : true } );
						redrawBox();

						const field = dc.querySelector( 'textarea[data-key="'+ rel+ ':own:'+ name+ ':'+ sampleLocales()[0]+ '"]' );

						if( field !== null )
							field.focus();

						return;
					}

					if( S.ownSample !== undefined )
						delete S.ownSample[key];

					const sample = loremOf( name, chosen[1], kind );

					change( function() {
						S.texts[key] = {};
						sampleLocales().forEach( function( locale ) { S.texts[key][locale] = sample } );
					} );
					redrawBox();
				} );
				group.appendChild( select );

				// The block of a frame may read the text of the website instead of its own: the dialog of a source chooses it, from the keys of the text store
				if( S.adapter.frameBlock === true && S.adapter.readOnly !== true ) {

					const site = Nino.adminUi.button( word('place/site'), function() { openSource( rel, { kind : 'text', attr : read.attr, label : read.label }, site ) }, { className : 'nino-admin-btn--small', name : word( 'place/site-of', read.label ) } );

					site.dataset.key = rel+ ':site:'+ read.attr;
					group.appendChild( el( 'p', 'nino-admin-hint', word('place/site-note') ) );
					group.appendChild( site );
				}

				// The words of the person: one field for each language, folded away until they are wanted
				if( current === 'own' ) {

					const own = el( 'details', 'builder-place-own' );

					own.open = chosenOwn === true;

					own.appendChild( el( 'summary', '', word('place/len-own') ) );
					sampleLocales().forEach( function( locale ) {

						const text = Nino.adminUi.textareaField( { key : rel+ ':own:'+ name+ ':'+ locale, label : Nino.adminUi.localeName( locale ), value : String( ( S.texts[key] ?? {} )[locale] ?? '' ), rows : kind.rich === true ? 5 : 2 } );

						text.querySelector('textarea').addEventListener( 'change', function( event ) {
							change( function() { S.texts[key] = Object.assign( {}, S.texts[key] ?? {}, { [locale] : event.target.value } ) } );
						} );
						own.appendChild( text );
					} );
					group.appendChild( own );
				}
			}
			else if( read.kind === 'image' ) {

				const images = S.extra !== undefined && S.extra !== null && S.extra.details !== undefined && S.extra.details !== null ? S.extra.details.images : undefined;
				const held = images !== undefined && images[detailKey( scope, name )] !== undefined ? images[detailKey( scope, name )] : ( S.pictures[key] ?? null );

				if( held !== null ) {

					const sizes = el( 'div', 'builder-place-format' );
					const placeholders = S.extra !== undefined && S.extra !== null && S.extra.details !== undefined && S.extra.details !== null && Array.isArray( S.extra.details.placeholders ) === true ? S.extra.details.placeholders : [];

					sizes.appendChild( el( 'p', 'nino-admin-hint', word('place/format') ) );

					// What the place is called, in each language: the words the panel of the pictures shows for it
					if( held.label !== null && typeof held.label === 'object' )
						sizes.appendChild( Nino.adminUi.localeRows( { key : 'image-'+ name, label : word('place/image-label'), locales : sampleLocales(), work : S.locale, values : held.label, required : false, maxLength : 80, onChange : function( locale, text ) {
							change( function() { held.label[locale] = text } );
						} } ).el );

					// What the page shows until a picture is chosen: one of the placeholders of the kernel
					if( placeholders.length > 0 )
						sizes.appendChild( Nino.adminUi.selectField( { key : rel+ ':placeholder:'+ name, label : word('place/placeholder'), help : word('place/placeholder-help'), options : placeholders.map( function( one ) { return { value : one, label : word( 'place/ph-'+ one.slice( one.lastIndexOf('/') + 1 ) ) } } ), value : held.placeholder ?? ( held.width >= held.height * 1.25 ? '/nino/placeholder/landscape' : '/nino/placeholder/mark' ), onChange : function( value ) {
							change( function() { held.placeholder = value } );
						} } ) );

					[ [ 'width', word('place/width') ], [ 'height', word('place/height') ] ].forEach( function( pair ) {

						const number = Nino.adminUi.numberField( { key : rel+ ':'+ pair[0]+ ':'+ name, label : pair[1], value : held[pair[0]], min : 16, max : 4096 } );

						number.querySelector('input').addEventListener( 'change', function( event ) {

							const value = Math.max( 16, Math.min( 4096, Math.round( Number( event.target.value ) ) ) );

							event.target.value = String( Number.isNaN( value ) === true ? 16 : value );
							change( function() { held[pair[0]] = Number.isNaN( value ) === true ? 16 : value } );
						} );
						sizes.appendChild( number );
					} );
					group.appendChild( sizes );
				}

				// The own picture of the place: what the block gives the page when it is put in, instead of the placeholder - chosen here, kept when the block is saved
				const keep = S.extra !== undefined && S.extra !== null && S.extra.own !== undefined ? S.extra : null;

				if( keep !== null && S.adapter.readOnly !== true ) {

					const chosen = keep.ownChosen ?? ( keep.ownChosen = {} );
					const spot = detailKey( scope, name );
					const has = chosen[spot] !== undefined ? chosen[spot] !== '' : keep.own[spot] !== undefined;
					const holder = el( 'div', 'builder-place-own-picture' );
					const line = el( 'p', 'nino-admin-hint', chosen[spot] === '' ? word('place/own-taken') : ( chosen[spot] !== undefined ? word('place/own-chosen') : ( keep.own[spot] !== undefined ? word( 'place/own-has', keep.own[spot] ) : word('place/own-none') ) ) );
					const input = el( 'input', 'builder-picture-file' );
					const upload = Nino.adminUi.button( word( has === true ? 'place/own-replace' : 'place/own-upload' ), function() { input.click() }, { className : 'nino-admin-btn--small' } );
					const status = el( 'p', 'nino-admin-hint', '' );

					input.type = 'file';
					input.accept = 'image/*';
					input.hidden = true;
					input.tabIndex = -1;
					upload.dataset.key = 'own:'+ spot;
					status.setAttribute( 'role', 'status' );
					input.addEventListener( 'change', function() {

						if( input.files.length === 0 )
							return;

						status.textContent = word('picture/sending');

						apiPictures( 'picture', { name : spot }, function( state, response ) {

							if( state !== 200 ) {
								status.textContent = Nino.adminUi.api.errorText( state, response, '/_admin/builder/error/upload' );
								return;
							}

							dropStaged( [ chosen[spot] ] );
							change( function() { chosen[spot] = response.file } );
							redrawBox();
						}, { file : input.files[0] } );
					} );
					holder.appendChild( line );
					holder.appendChild( upload );
					holder.appendChild( input );

					if( has === true )
						holder.appendChild( Nino.adminUi.button( word('place/own-remove'), function() {

							dropStaged( [ chosen[spot] ] );

							change( function() {

								if( keep.own[spot] === undefined )
									delete chosen[spot];
								else
									chosen[spot] = '';
							} );
							redrawBox();
						}, { className : 'nino-admin-btn--small', kind : 'danger' } ) );

					holder.appendChild( status );
					group.appendChild( holder );
				}
			}

			rows.push( group );
		} );

		// What a place shows that is not one of these - a text of its own where nothing is read, a sentence of a source of the site - is as it is
		return rows;
	};

	// The rows of a loop in a block of the library: the type is a placeholder and the page chooses the real one, so no source, no sort and no query - and the number of the elements
	// the block shows as examples
	const loopPlaceRows = function( rel ) {

		const node = relNode( rel );
		const schema = S.schemas[node.n];
		const rows = [];

		const count = loopElements( node, rel );

		// How many elements the block shows as examples: one to twelve, a choice - the attribute that says at most how many the loop shows
		if( schema.attributes.limit !== undefined ) {

			const set = Number( ( node.a ?? {} ).limit );
			const now = Number.isInteger( set ) === true && set >= 1 ? Math.min( 12, set ) : Math.max( 1, Math.min( 12, count ?? 3 ) );
			const options = Array.from( { length : 12 }, function( _, at ) { return { value : String( at + 1 ), label : String( at + 1 ) } } );

			rows.push( Nino.adminUi.selectField( { key : rel+ ':examples', label : word('place/examples'), help : word('place/examples-help'), options : options, value : String( now ), onChange : function( value ) { setAttr( rel, 'limit', value ) } } ) );
		}

		if( count !== null ) {

			const row = el( 'div', 'nino-admin-field builder-box-row' );
			const value = el( 'div', 'builder-box-value' );
			const shown = el( 'p', 'builder-box-sentence', count === 1 ? word('adv/element') : word( 'adv/elements', count ) );

			row.appendChild( el( 'span', '', word('loop/shows') ) );
			shown.dataset.count = 'loop';
			value.appendChild( shown );
			row.appendChild( value );
			rows.push( row );
		}

		rows.push( el( 'p', 'nino-admin-hint', word('place/loop-note') ) );

		return rows;
	};

	// The names of the attributes that make a call a loop: what it shows is its source, and stands in the source of the lightbox and nowhere else
	const LOOP_ATTRIBUTES = [ 'sort', 'limit', 'offset', 'query' ];

	// The rows of the source of a loop: its type, its sort in words, how many it shows at most, from which on, the query - and, quietly, how many elements it shows now. The one
	// who may only write the content reads the type and the sort
	const loopRows = function( rel, read ) {

		const node = relNode( rel );
		const schema = S.schemas[node.n];
		const type = typeof node.s === 'string' ? node.s : '';
		const rows = [ sentenceRow( rel, read ) ];

		if( schema.attributes.sort !== undefined )
			rows.push( sortRow( rel, node, schema, type ) );

		if( S.level >= DESIGN )
			[ 'limit', 'offset', 'query' ].forEach( function( name ) {
				if( schema.attributes[name] !== undefined )
					rows.push( attributeField( rel, name, schema.attributes[name] ) );
			} );

		const count = loopElements( node, rel );

		if( count !== null ) {

			const row = el( 'div', 'nino-admin-field builder-box-row' );
			const value = el( 'div', 'builder-box-value' );

			row.appendChild( el( 'span', '', word('loop/shows') ) );
			const shown = el( 'p', 'builder-box-sentence', count === 1 ? word('adv/element') : word( 'adv/elements', count ) );

			shown.dataset.count = 'loop';
			value.appendChild( shown );
			row.appendChild( value );
			rows.push( row );
		}

		return rows;
	};

	// The sort of a loop as a list of steps - the field and the direction in words that fit it, each step to be taken away, and a step to be added - for the one who designs;
	// a value the list cannot show stays as it is written, with the finding and the way to begin a list of one's own
	const sortRow = function( rel, node, schema, type ) {

		const row = el( 'div', 'nino-admin-field builder-box-row' );
		const value = el( 'div', 'builder-box-value' );
		const label = localized( schema.attributes.sort.label );
		const name = el( 'span', '', label );
		const given = typeof ( node.a ?? {} ).sort === 'string' ? node.a.sort : '';
		const info = S.fieldInfo[type];

		row.appendChild( name );
		name.appendChild( Nino.adminUi.fieldHelp( word('sort/help'), { field : value, name : label } ) );
		row.appendChild( value );

		// Without the fields of the type - the step below the design does not have them, or they are on their way - the sort is the sentence of what is written
		if( S.level < DESIGN || info === undefined ) {
			value.appendChild( el( 'p', 'builder-box-sentence', sortSentence( type, given ) ) );
			return row;
		}

		const names = Object.keys( info.types );
		const read = sortSteps( given, names );
		const write = function( steps ) { box.pending = false; setAttr( rel, 'sort', steps.length === 0 ? null : sortWritten( steps ) ); redrawBox() };
		const box = S.box !== null && S.box.rel === rel ? S.box : { pending : false };

		if( read.exact === false ) {

			value.appendChild( el( 'p', 'builder-box-sentence', given ) );
			value.appendChild( Nino.adminUi.notice( word( 'sort/unknown', given ) ) );

			const reset = Nino.adminUi.button( word('sort/reset'), function() { write( [] ) }, { className : 'nino-admin-btn--small' } );

			reset.dataset.key = rel+ ':sort:reset';
			value.appendChild( reset );

			return row;
		}

		if( read.steps.length === 0 )
			value.appendChild( el( 'p', 'builder-box-sentence', word('sort/none') ) );

		read.steps.forEach( function( step, at ) {

			const line = el( 'div', 'builder-sort-step' );
			const fields = names.map( function( field ) { return { value : field, label : fieldWord( type, field ) } } );
			const kind = sortKind( info.types[step.field] );
			const directions = [ { value : 'asc', label : word( 'sort/asc-'+ kind ) }, { value : 'desc', label : word( 'sort/desc-'+ kind ) } ];
			const change = function( field, reverse ) {

				const next = read.steps.map( function( held ) { return { field : held.field, reverse : held.reverse } } );

				next[at] = { field : field, reverse : reverse };
				write( next );
			};

			line.appendChild( Nino.adminUi.selectField( { key : rel+ ':sort:'+ at+ ':field', label : word( 'sort/field', at + 1 ), options : fields, value : step.field, onChange : function( field ) { change( field, false ) } } ) );
			line.appendChild( Nino.adminUi.selectField( { key : rel+ ':sort:'+ at+ ':direction', label : word( 'sort/direction', at + 1 ), options : directions, value : step.reverse === true ? 'desc' : 'asc', onChange : function( direction ) { change( step.field, direction === 'desc' ) } } ) );
			line.appendChild( Nino.adminUi.iconButton( 'trash-2', word( 'sort/remove', at + 1 ), function() { write( read.steps.filter( function( held, index ) { return index !== at } ) ) }, { danger : true } ) );
			value.appendChild( line );
		} );

		if( read.steps.length < SORT_STEPS ) {

			const free = names.filter( function( field ) { return read.steps.every( function( step ) { return step.field !== field } ) } ).sort( function( one, other ) { return ( [ 'id', 'uri', 'slug' ].indexOf( one ) === -1 ? 0 : 1 ) - ( [ 'id', 'uri', 'slug' ].indexOf( other ) === -1 ? 0 : 1 ) } );

			// A step that is added is a row with no field yet: the page is written when a field is chosen, and nothing before
			if( box.pending === true && free.length > 0 ) {

				const line = el( 'div', 'builder-sort-step' );
				const options = [ { value : '', label : word('sort/choose') } ].concat( free.map( function( field ) { return { value : field, label : fieldWord( type, field ) } } ) );

				line.appendChild( Nino.adminUi.selectField( { key : rel+ ':sort:new:field', label : word( 'sort/field', read.steps.length + 1 ), options : options, value : '', onChange : function( field ) {
					if( field !== '' )
						write( read.steps.concat( [ { field : field, reverse : false } ] ) );
				} } ) );
				line.appendChild( Nino.adminUi.iconButton( 'trash-2', word( 'sort/remove', read.steps.length + 1 ), function() { box.pending = false; redrawBox() }, { danger : true } ) );
				value.appendChild( line );
			}

			const add = Nino.adminUi.button( word('sort/add'), function() { box.pending = true; redrawBox() }, { className : 'nino-admin-btn--small' } );

			add.dataset.key = rel+ ':sort:add';
			add.disabled = free.length === 0 || box.pending === true;
			value.appendChild( add );
		}

		return row;
	};

	const contentRows = function( rel, plan ) {

		const rows = [];

		plan.forEach( function( step ) {

			if( step.how === 'link' )
				rows.push( sentenceRow( rel, step.read, true ) );
			else if( step.how === 'sentence' ) {
				rows.push( sentenceRow( rel, step.read ) );
				linkRows( rel, step.read ).forEach( function( row ) { rows.push( row ) } );
			}
			else {

				const row = step.how === 'text' ? textRow( rel, step ) : pictureRow( rel, step );

				// The button that changes the source stands where it stands at every other value: at the left of the value's column, under the value
				if( S.level >= DESIGN )
					( step.how === 'text' ? row : row.querySelector('.builder-box-value') ).appendChild( moreRow( rel, step.read ) );

				rows.push( row );
			}
		} );

		return rows;
	};

	// How it looks and where it stands: the look and the settings of the schema - not what a call reads, which is its content, and not its id
	const lookRows = function( rel ) {

		const node = relNode( rel );
		const schema = S.schemas[node.n];
		const rows = [];

		// The variant of the block: the first thing of the look of a block that has some - the same choice as the bar of the block has
		if( rel === 'root' && variantOfBlock( rootAt() ) !== undefined )
			rows.push( blockVariantField( rootAt() ) );

		if( schema.looks.length > 0 )
			rows.push( lookField( rel, node, schema, rows.length > 0 ) );

		modRows( rel, node, schema ).forEach( function( row ) { rows.push( row ) } );

		const shown = Object.keys( schema.attributes ).filter( function( name ) {
			return [ 'text', 'link', 'image', 'id' ].indexOf( schema.attributes[name].type ) === -1 && ( schema.loop !== true || LOOP_ATTRIBUTES.indexOf( name ) === -1 ) && isLinkTarget( schema, name ) === false;
		} );
		const widthy = shown.filter( function( name ) { return schema.attributes[name].type === 'choice' && schema.attributes[name].responsive === true && isSwitchSetting( schema.attributes[name] ) === false } );

		// The choice of the width that the settings of one section share: it begins at the width of the preview
		if( widthy.length > 1 && S.box !== null && S.box.width === undefined )
			S.box.width = DEVICES.some( function( device ) { return device.width === S.width } ) === true ? S.width : 'desktop';

		shown.forEach( function( name ) {

			if( widthy.length > 1 && widthy.indexOf( name ) !== -1 ) {

				if( widthy[0] === name )
					rows.push( widthGroup( rel, widthy ) );

				return;
			}

			rows.push( attributeField( rel, name, schema.attributes[name] ) );
		} );

		return rows;
	};

	// What stands under "Advanced": the id the texts and pictures of the block stand under, the markup of a call of html and the block as a block of the project. The notation of the
	// component is a developer's information and is no row of the lightbox: it is behind the button <> in the foot of it
	// A lightbox of a sheet that is only looked at: every control of it is off, the heads of its sections and the (?) behind a name are not
	const freeze = function( holder ) {

		holder.querySelectorAll('input, select, textarea, button').forEach( function( control ) {

			if( control.getAttribute('aria-expanded') === null && String( control.className ).indexOf('nino-admin-help-button') === -1 )
				control.disabled = true;
		} );
	};

	// What the advanced part holds: the id of a section of a page - the anchor #id of it, which is read nowhere else - the HTML of an html component for the one who develops, and the way to
	// keep the block of a page as a block of the project. The id of any other component only names the texts below it, which the content shows: it has no row, and a component with nothing else has no part
	const advancedWants = function( rel ) {

		const node = relNode( rel );

		return ( rel === 'root' && S.sheet === 'page' && Object.keys( S.schemas[node.n].attributes ).some( function( name ) { return S.schemas[node.n].attributes[name].type === 'id' } ) )
			|| ( rel === 'root' && S.sheet === 'page' && S.keep === true );
	};

	// The way to keep the block of a page as a block of the project - the page stays as it is -, for the account that a listener of the hook of the blocks that are kept says may do it.
	// The lightbox gives way to the dialog that asks for its name
	const keepRow = function( rel, box ) {

		if( rel === 'root' && S.sheet === 'page' && S.keep === true ) {

			const row = el( 'div', 'builder-box-change' );
			const own = Nino.adminUi.button( word('own/open'), function() {
				// The place of the block is kept while the lightbox is open: the lightbox is closed when the dialog of the name asks for it, and rootAt() reads the open one
				box.then = 'own';
				box.at = rootAt();
				box.close();
			}, { className : 'nino-admin-btn--small' } );

			own.dataset.key = 'block:own';
			row.appendChild( own );

			return row;
		}

		return null;
	};

	const advancedRows = function( rel, box ) {

		const node = relNode( rel );
		const schema = S.schemas[node.n];
		const rows = [];
		const id = rel === 'root' && S.sheet === 'page' ? Object.keys( schema.attributes ).find( function( name ) { return schema.attributes[name].type === 'id' } ) : undefined;

		if( id !== undefined ) {

			const row = el( 'div', 'nino-admin-field builder-box-row' );
			const label = localized( schema.attributes[id].label );
			const name = el( 'span', '', label );
			const value = el( 'code', 'builder-field-value', ( node.a ?? {} )[id] === undefined ? '-' : String( node.a[id] ) );

			name.appendChild( Nino.adminUi.fieldHelp( word('field/read-id'), { field : value, name : label } ) );
			row.appendChild( name );
			row.appendChild( value );
			rows.push( row );
		}

		const kept = keepRow( rel, box );

		if( kept !== null )
			rows.push( kept );

		return rows;
	};

	// The notation as the template has it, which the server writes of the draft: asked for with every change that is made while the lightbox is open
	const askNotation = function( box ) {

		const turn = ++box.asked;

		api( 'notation', { tree : S.top, look : { block : absOf('root'), node : box.rel === 'root' ? '' : absOf( box.rel ) } }, function( status, response ) {

			if( status === 200 && turn === box.asked && S.box === box && box.code !== null ) {
				S.notation = response.notation ?? {};
				box.code.textContent = S.notation[ box.rel === 'root' ? 'block' : 'node' ] ?? '';
			}
		} );
	};

	// The component of a lightbox is gone - an undo took it away: the focus goes to the work surface, to the row of the tree that is chosen or else to the name of the view
	const focusWork = function() {

		if( S.tree !== null && S.tree.focus( S.marked === '' ? 'root' : S.marked ) === true )
			return;

		if( S.view !== null ) {
			S.view.title.setAttribute( 'tabindex', '-1' );
			S.view.title.focus();
		}
	};

	// The lightbox is drawn again where something it shows was changed from outside - a source that was chosen, a picture, an undo
	const redrawBox = function() {

		if( S.box !== null )
			S.box.draw();
	};

	// What every change leaves in the lightbox that is open: the notation
	const paintBox = function() {

		if( S.box !== null && S.box.notationOn === true && S.level >= DESIGN )
			askNotation( S.box );
	};

	// The button <> in the foot of the lightbox, at the right on the height of "Close": a small window over it with the notation of the component as the template has it - to read,
	// to mark and to copy. The Escape key closes the window and nothing else; the focus goes back to the button
	const notationButton = function( handle, box, place ) {

		const actions = place ?? handle.el.querySelector('.nino-admin-dialog-actions');

		if( actions === null )
			return;

		const name = word( box.rel === 'root' ? 'field/notation-block' : 'field/notation' );
		const wrap = el( 'div', 'builder-notation' );
		const pop = el( 'div', 'builder-notation-pop' );
		const button = Nino.adminUi.iconButton( 'code', name, function() { show( pop.hidden ) }, { className : 'builder-notation-button' } );
		const copy = Nino.adminUi.button( word('notation/copy'), function() {

			const text = String( box.code.textContent );

			if( typeof Nino.clipboard === 'function' )
				Nino.clipboard( text ).then( function( done ) { Nino.adminUi.say( done === false ? word('notation/select') : word('notation/copied') ) } );
			else
				Nino.adminUi.say( word('notation/select') );

			box.code.focus();
		}, { className : 'nino-admin-btn--small' } );

		const show = function( on ) {

			pop.hidden = on === false;
			box.notationOn = on;
			button.setAttribute( 'aria-expanded', String( on ) );

			if( on === true ) {
				askNotation( box );
				box.code.focus();
			}
		};

		pop.hidden = true;
		pop.setAttribute( 'role', 'group' );
		pop.setAttribute( 'aria-label', name );
		button.setAttribute( 'aria-expanded', 'false' );
		button.dataset.key = 'notation';
		pop.appendChild( box.code );
		pop.appendChild( copy );
		wrap.appendChild( button );
		wrap.appendChild( pop );
		actions.appendChild( wrap );

		// Escape closes the window and not the lightbox: the key is taken before the dialog sees it
		handle.el.addEventListener( 'keydown', function( event ) {

			if( event.key !== 'Escape' || pop.hidden === true )
				return;

			event.preventDefault();
			event.stopPropagation();
			show( false );
			button.focus();
		}, true );
		handle.el.addEventListener( 'cancel', function( event ) {

			if( pop.hidden === false ) {
				event.preventDefault();
				show( false );
				button.focus();
			}
		} );
	};

	// The way to a component in its block, as the head of the column says it: "Section > Row > Column" - the names of the ones it stands in, from the block down
	const pathOfRel = function( rel ) {

		if( rel === 'root' )
			return '';

		const steps = rel.split('.');
		const names = [ titleOfRel( 'root' ) ];

		for( let at = 1; at < steps.length; at++ )
			names.push( titleOfRel( steps.slice( 0, at ).join('.') ) );

		return names.join(' \u203a ');
	};

	// The properties in the column beside the preview, in place of the outline: a head with the way back, the name of the component, where it stands and - for the account that designs -
	// the notation; under it the groups of rows that the lightbox has, one under the other. The outline stays where it is, out of sight, and is told of what changes as before
	const mountProperties = function( box, holder, rel, name ) {

		const settings = S.view.split.settings;
		const panel = el( 'section', 'builder-props builder-lightbox' );
		const head = el( 'div', 'builder-props-head' );
		// A button in the style of the back link, and no link: the workbench reads a link to an address as a way out of the editor and asks about unsaved work first - this is a change
		// of what the column shows, and nothing is left
		const link = el( 'button', 'nino-admin-back-link builder-props-back', word('props/back') );
		const line = el( 'div', 'builder-props-line' );
		const title = el( 'h2', 'builder-props-title', word( 'label/edit-component', name ) );
		const tools = el( 'div', 'builder-props-tools' );
		const where = pathOfRel( rel );

		title.id = 'builder-props-title';
		title.tabIndex = -1;
		panel.setAttribute( 'aria-labelledby', title.id );
		link.type = 'button';
		link.addEventListener( 'click', function( event ) {
			event.preventDefault();
			box.leave( true );
		} );

		line.appendChild( title );
		line.appendChild( tools );
		head.appendChild( link );
		head.appendChild( line );

		if( where !== '' )
			head.appendChild( el( 'p', 'builder-props-path', where ) );

		panel.appendChild( head );
		panel.appendChild( holder );
		settings.classList.add('builder-props-open');
		settings.appendChild( panel );
		settings.scrollTop = 0;

		// In a narrow window the view is one of two - the column or the preview - and the change that is made is not seen: a low strip of the preview stands over the column, it stays where it
		// is when the column scrolls, and a press on it is the way to the preview
		const split = S.view.split;
		const peek = el( 'button', 'builder-props-peek' );

		peek.type = 'button';
		peek.setAttribute( 'aria-label', word('props/peek') );
		peek.addEventListener( 'click', function() { split.show('preview') } );

		if( split.preview !== null && split.preview !== undefined ) {

			split.preview.appendChild( peek );
			split.el.classList.add('builder-props-live');

			if( S.chosen === false && split.el.getBoundingClientRect().width < NARROW && S.width !== 'mobile' ) {
				S.width = 'mobile';
				if( S.tools !== null && typeof S.tools.setWidth === 'function' )
					S.tools.setWidth( 'mobile' );

				S.view.preview.width( 'mobile' );
			}

			wn.setTimeout( function() { if( S.mark !== null ) S.mark( true ) }, 0 );
		}

		box.title = title;
		box.panelEl = panel;
		box.close = function() { box.leave( true ) };

		// Leaving the column: the outline is back - on the row of the component that was open, which is the one that is chosen, in view and has the focus - or, where the component is gone
		// or another one is asked for, as it is
		box.leave = function( toTree ) {

			if( box.left === true )
				return;

			box.left = true;
			S.box = null;
			box.unlisten();
			split.el.classList.remove('builder-props-live');
			peek.parentNode === null || peek.parentNode.removeChild( peek );
			panel.parentNode === null || panel.parentNode.removeChild( panel );
			settings.classList.remove('builder-props-open');

			if( toTree === true ) {

				if( box.gone === true )
					focusWork();
				else {
					chooseRow( rel, true );

					if( S.tree !== null )
						S.tree.focus( rel );
				}
			}

			if( box.then === 'own' )
				openBlockSave( link, box.at );
		};

		// Escape is the way back from wherever in the view the focus is - the column, the bar under it - unless a control took the key for itself
		const escape = function( event ) {

			if( event.key === 'Escape' && event.defaultPrevented !== true && box.left !== true && S.box === box ) {
				event.preventDefault();
				box.leave( true );
			}
		};

		S.view.level.addEventListener( 'keydown', escape );
		box.unlisten = function() { S.view !== null && S.view.level.removeEventListener( 'keydown', escape ) };

		if( box.code !== null )
			notationButton( { el : panel }, box, tools );

		chooseRow( rel, false );

		// The panel is not a dialog: the focus goes to the name of what is open, which is the heading of the view that was drawn (docs/admin-ui.md), and the rows are one Tab away
		title.focus();
	};

	// The id of a section as text - the anchor #id of it on the page - with a button to rename it: the button turns the text into a field in the same place, as the bar of the section does
	// - Enter and leaving the field take it, Escape leaves it as it was, and what is wrong with it is said at the field. The ids below it go with it, and so do the links of the page. Where the
	// id is not the account's to change - the page's own, the block's own - it is the text and why it stays
	const idRow = function( rel, box ) {

		const node = relNode( rel );
		const name = Object.keys( S.schemas[node.n].attributes ).find( function( attribute ) { return S.schemas[node.n].attributes[attribute].type === 'id' } );

		if( name === undefined || rel !== 'root' || S.sheet !== 'page' )
			return null;

		const at = rootAt();
		const row = el( 'div', 'nino-admin-field builder-box-row builder-id-row' );
		const label = el( 'span', '', word('field/section-id') );
		const cell = el( 'span', 'builder-id-cell' );
		const why = identWhy( node ) === '' ? '' : word( 'ident/why-'+ identWhy( node ) );
		const draw = function() {

			const id = idOf( node );
			const text = el( 'code', 'builder-id-text', id === '' ? '-' : id );

			cell.innerHTML = '';
			cell.appendChild( text );

			if( why !== '' ) {
				text.title = why;
				return;
			}

			// Renaming has no icon of its own (docs/admin-ui.md, standard actions): a small button with the word, named for the section by its aria-label
			const rename = Nino.adminUi.button( Nino.adminUi.text('/_admin/common/label/rename'), function() { edit( id ) }, { small : true, name : word( 'ident/change-of', id ) } );

			rename.dataset.key = 'root:id-rename';
			cell.appendChild( rename );
		};
		const edit = function( id ) {

			const input = Nino.adminUi.textField( { key : 'root:id', label : word('field/section-id'), value : id } ).querySelector('input');
			let ended = false;

			input.maxLength = MAX_ID;
			input.spellcheck = false;
			input.className += ' builder-id-input';
			input.setAttribute( 'aria-label', word( 'ident/field-of', id ) );
			cell.innerHTML = '';
			cell.appendChild( input );
			input.focus();
			input.select();

			const end = function() {

				if( ended === true )
					return;

				ended = true;
				Nino.adminUi.clearFieldErrors( row );
				draw();
			};
			const take = function( leaving ) {

				if( ended === true )
					return;

				const value = input.value.trim();
				const problem = value === id ? '' : identProblem( at, value );

				if( problem !== '' ) {

					Nino.adminUi.clearFieldErrors( row );
					Nino.adminUi.fieldError( row, input, 'builder-id-error', word( 'ident/'+ problem ) );

					if( leaving !== true )
						input.focus();

					return;
				}

				if( value === id ) {
					end();
					return;
				}

				ended = true;
				S.relinked = 0;

				const wasIds = identIds( at );

				// The lightbox is the block's and the block has a new id: it stays with it
				box.block = value;

				if( renameBlock( at, value ) === '' )
					announceLinks( id, value, wasIds, S.relinked );
				else
					box.block = id;

				redrawBox();
			};

			input.addEventListener( 'input', function() {
				Nino.adminUi.clearFieldErrors( row );
			} );
			input.addEventListener( 'keydown', function( event ) {

				if( event.key === 'Enter' ) {
					event.preventDefault();
					take( false );
				}
				else if( event.key === 'Escape' ) {
					event.preventDefault();
					event.stopPropagation();
					end();
				}
			} );
			input.addEventListener( 'blur', function() { take( true ) } );
		};

		label.appendChild( Nino.adminUi.fieldHelp( word('field/read-id'), { field : cell, name : word('field/section-id') } ) );
		row.appendChild( label );
		row.appendChild( cell );
		draw();

		return row;
	};

	// A section of a page, for the one who designs, as ONE flat list - no head over it, no section in it -: its id, the height, the look, the ground, whether the picture behind it shows and, only
	// where it does, the picture and whether it is dimmed. What the section has besides follows; the way into the editor of the blocks is a quiet button under the list. Where the picture does not show, what is
	// about it is not drawn - it is there again, with the values it has, the moment the picture shows
	const sectionRows = function( rel, plan, box ) {

		const node = relNode( rel );
		const schema = S.schemas[node.n];
		const declared = schema.attributes;
		const rows = [];
		const about = [];
		const done = { id : true, image : true };
		const attribute = function( name ) {

			if( declared[name] === undefined || done[name] === true )
				return null;

			done[name] = true;

			return attributeField( rel, name, declared[name] );
		};
		const push = function( row, list ) {

			if( row !== null ) {
				rows.push( row );

				if( list !== undefined )
					list.push( row );
			}

			return row;
		};
		const id = idRow( rel, box );

		if( id !== null )
			rows.push( id );

		push( attribute('height') );

		// The variant of the block and the look of the component: where the look of a section begins
		const ofBlock = rel === 'root' && variantOfBlock( rootAt() ) !== undefined;

		if( ofBlock === true )
			rows.push( blockVariantField( rootAt() ) );

		if( schema.looks.length > 0 ) {

			// The title of the dialog says it is the section, so "Look" is enough - unless the block has a variant of its own beside it
			rows.push( lookField( rel, node, schema, ofBlock === true ) );
		}

		modRows( rel, node, schema ).forEach( function( row ) { rows.push( row ) } );

		push( attribute('ground') );

		const shows = push( attribute('picture') );

		// The picture: what the section reads as its picture, with the way to change its source - and, where it has none, the way to give it one
		contentRows( rel, plan ).forEach( function( row ) { push( row, about ) } );

		if( declared.image !== undefined && typeof ( node.a ?? {} ).image !== 'string' && S.adapter.uploads !== false && idOf( node ) !== '' )
			push( addPicture( rel, localized( declared.image.label ) ), about );

		push( attribute('dim'), about );

		Object.keys( declared ).forEach( function( name ) {

			if( [ 'text', 'link', 'image', 'id' ].indexOf( declared[name].type ) === -1 && isLinkTarget( schema, name ) === false )
				push( attribute( name ) );
		} );

		const sync = function() {
			about.forEach( function( row ) { row.hidden = ( relNode( rel ).a ?? {} ).picture === 'off' } );
		};

		sync();

		if( shows !== null && shows.querySelector('input') !== null )
			shows.querySelector('input').addEventListener( 'change', sync );

		const kept = keepRow( rel, box );

		if( kept !== null )
			rows.push( kept );

		return rows;
	};

	// A section that has no picture is given one: its place is made when the page is saved
	const addPicture = function( rel, label ) {

		const node = relNode( rel );
		const add = Nino.adminUi.button( word('bg/add'), function() {

			const place = '/template/'+ S.template+ '/'+ idOf( node )+ '/background';

			change( function() {
				relNode( rel ).a = Object.assign( {}, relNode( rel ).a ?? {}, { image : '~background' } );
				S.pictures[place] = { label : label, width : 1920, height : 1080 };
			} );
			redrawBox();
		}, { className : 'nino-admin-btn--small' } );

		add.dataset.key = 'background:add';

		return add;
	};

	/**
	 *	The properties of one component of a page - the one form of them in the whole Builder, whoever opens it: the pencil at the component in the page, its row in the tree of the
	 *	extended view, the row of a block in the outline. A modal dialog of the workbench in the size of a form, its sections in a fixed order - the source where the content comes
	 *	from one, the content, how it looks and where it stands, the advanced part - and only those that have something to show the account: the one that may only write the content
	 *	is given the source, to read, and the content. A value is in the draft the moment it is changed - one step of the undo each -, and Close is all there is to press
	 *
	 *	@param		{number}		at						The index of its block in the top level of the tree
	 *	@param		{string}		rel						'root' for the block itself, else its place in the block
	 *	@param		{Element}		opener				What opened it
	 *	@param		{Function}	[back]				Called when it is closed: gives the focus to what opened it where that is not the element itself
	 *
	 *	@return		{boolean}									Whether it was opened
	 */
	const openProperties = function( at, rel, opener, back ) {

		const root = S.top[at];

		// Where the properties open: in a lightbox - the page, and every sheet that does not say otherwise - or, where the sheet says so, in the column beside the preview, in place of
		// the outline. The rows are the same in both; a column that is open is given another component by the one that is asked for
		const inPanel = S.adapter.props === 'panel' && S.mode === 'advanced' && S.view !== null && S.view.split !== undefined && S.view.split.settings !== undefined && S.view.split.settings !== null;

		if( inPanel === true && S.box !== null && S.box.panel === true ) {

			if( S.box.rel === rel )
				return true;

			S.box.leave( false );
		}

		if( S.box !== null || root === undefined || kindOf( root ) !== 'block' || idOf( root ) === '' )
			return false;

		const box = { panel : inPanel, leave : null, block : idOf( root ), rel : rel, width : undefined, open : '', code : null, notationOn : false, asked : 0, then : '', next : null, fieldsAsk : true, draw : null, close : null, gone : false, recount : null, holder : null };

		// The notation is read and copied from a small window of its own, for the account that designs: the one that writes content has no such button
		if( S.level >= DESIGN && S.sheet === 'block' ) {
			box.code = el( 'pre', 'builder-code', '' );
			box.code.tabIndex = 0;
		}

		S.box = box;

		// The notation of the component that was open before is not this one's: it stands empty until the answer comes
		S.notation = {};

		const node = relNode( rel );

		if( node === null || node === undefined || node.n === undefined || S.schemas[node.n] === undefined || hasProperties( rel ) === false ) {
			S.box = null;
			return false;
		}

		const holder = el( 'div', 'builder-box' );

		box.holder = holder;

		const body = function( rows ) {

			const part = el( 'div', 'nino-admin-dialog-fields builder-box-body' );

			rows.forEach( function( row ) { part.appendChild( row ) } );

			// A sheet that is only looked at has every control of its rows off, whenever a section makes them
			if( S.adapter.readOnly === true )
				freeze( part );

			return part;
		};
		let accordion = null;

		box.draw = function() {

			const now = relNode( rel );

			if( now === null || now === undefined || S.schemas[now.n] === undefined ) {
				box.gone = true;
				box.close();
				return;
			}

			const inside = holder.contains( dc.activeElement ) === true;
			const held = dc.activeElement !== null && dc.activeElement.dataset !== undefined ? dc.activeElement.dataset.key : undefined;
			// A strip of choices has its stops one by one: the one that has the focus is told by the strip and its place in it
			const strip = inside === true && dc.activeElement.closest !== undefined ? dc.activeElement.closest('[data-step-key]') : null;
			const stripKey = strip === null ? undefined : strip.dataset.stepKey;
			const stripAt = strip === null ? -1 : Array.from( strip.querySelectorAll('button') ).indexOf( dc.activeElement );
			const reads = readsOf( rel );
			const plan = contentPlan( rel, reads );
			const sections = [];

			// A section of a page is one flat list for the one who designs: its id, the height, the look, the ground and the picture behind it - no section, no head
			const flat = S.level >= DESIGN && placing() === false && rootSide( now ) === 'page' && rel === 'root';

			if( placing() === true ) {

				// A block of the library has no source and no content of its own to write: it has places, with an id and a sample - the page chooses the rest
				const isLoop = reads.some( function( read ) { return read.form === 'type' } );
				const placed = isLoop === true ? loopPlaceRows( rel ) : placeRows( rel, reads );
				const rest = plan.filter( function( step ) { return step.read.written.charAt( 0 ) !== '~' && step.how !== 'sentence' && step.how !== 'link' } );
				const elsewhere = isLoop === true ? [] : reads.filter( function( read ) { return read.where !== 'own' && read.form !== 'type' && read.kind !== 'link' } ).map( function( read ) { return sentenceRow( rel, read ) } );

				if( placed.length > 0 || rest.length > 0 || elsewhere.length > 0 )
					sections.push( { key : 'place', label : word('box/place'), content : function() { return body( placed.concat( contentRows( rel, rest ), elsewhere ) ) } } );

				if( box.open === '' && sections.length > 0 )
					box.open = 'place';
			}
			else if( reads.some( function( read ) { return read.where !== 'own' } ) === true )
				sections.push( { key : 'source', label : word('box/source'), content : function() { return body( sourceRows( rel, reads ) ) } } );

			// The fields that the children of a loop read are the loop's to set, for the one who designs: the fields of the type are known - the section stands open, once for as long as
			// the lightbox is open, when a read field is missing in the type, which is what the children would show empty
			const fieldsOf = placing() === false && S.level >= DESIGN && reads.some( function( read ) { return read.form === 'type' } ) === true ? fieldGroups( rel ) : null;

			if( fieldsOf !== null && fieldsOf.groups.length > 0 ) {

				if( box.fieldsAsk === true && fieldsOf.groups.some( function( group ) { return group.lacking === true } ) === true )
					box.open = 'fields';

				sections.push( { key : 'fields', label : word('box/fields'), content : function() { return body( fieldRows( rel, fieldsOf ) ) } } );
			}

			if( fieldsOf !== null )
				box.fieldsAsk = false;

			if( flat === false && placing() === false && plan.length > 0 )
				sections.push( { key : 'content', label : word('box/content'), summary : ownText( now, rel, 40 ), content : function() { return body( contentRows( rel, plan ) ) } } );

			const flatRows = flat === true ? sectionRows( rel, plan, box ) : [];

			if( flat === true ) {

				if( flatRows.length > 0 )
					sections.push( { key : 'look', label : word('box/look'), content : function() { return body( flatRows ) } } );
			}
			else if( S.level >= DESIGN && lookRows( rel ).length > 0 )
				sections.push( { key : 'look', label : word('box/look'), summary : lookSummary( now ), content : function() { return body( lookRows( rel ) ) } } );

			if( flat === false && S.level >= DESIGN && advancedWants( rel ) === true )
				sections.push( { key : 'advanced', label : word('box/advanced'), content : function() { return body( advancedRows( rel, box ) ) } } );

			if( sections.length > 0 && sections.some( function( section ) { return section.key === box.open } ) === false )
				box.open = sections[0].key;

			S.strips = {};
			holder.innerHTML = '';

			const finding = S.level >= DESIGN ? hintOf( absOf( rel ) ) : undefined;

			if( finding !== undefined )
				holder.appendChild( Nino.adminUi.notice( finding.text ) );

			// What stands in a loop and what holds one has the way to the lightbox of the loop: its pencil is out of the pointer's reach
			if( inPanel === false && placing() === false )
				reachRows( at, rel, opener, box ).forEach( function( row ) { holder.appendChild( row ) } );

			// A component with nothing to set - no source, no content, no look, no advanced part - says so, in one line: no empty section
			if( sections.length === 0 ) {
				holder.appendChild( el( 'p', 'builder-props-none', word('box/none') ) );
				return;
			}

			// ONE section is the whole of the lightbox: its rows stand open, with no head of the accordion and no heading over them - the title of the dialog says what it is
			if( sections.length === 1 ) {

				if( inPanel === true ) {

					// In the column the one section stays a group of its own - without its heading
					const group = el( 'section', 'builder-props-group' );

					group.dataset.section = sections[0].key;
					group.appendChild( sections[0].content() );
					holder.appendChild( group );
				}
				else
					holder.appendChild( sections[0].content() );

				const only = held === undefined ? null : holder.querySelector( '[data-key="'+ held+ '"]' );

				if( only !== null )
					only.focus();

				return;
			}

			if( inPanel === true ) {

				// In the column the sections stand one under the other, each with its heading; only the advanced part folds
				sections.forEach( function( section ) {

					const group = el( 'section', 'builder-props-group' );
					const head = el( 'h3', 'builder-props-heading', section.label );

					group.dataset.section = section.key;

					if( section.key === 'advanced' ) {

						const fold = Nino.adminUi.accordion( {
							id					: 'builder-props-advanced',
							level				: 3,
							collapsible	: true,
							open				: box.advancedOpen === true ? 'advanced' : [],
							sections		: [ { key : 'advanced', label : section.label, content : section.content } ],
							onToggle		: function( open ) { box.advancedOpen = open.indexOf('advanced') !== -1 },
						} );

						group.appendChild( fold.el );
					}
					else {

						group.appendChild( head );

						if( typeof section.summary === 'string' && section.summary !== '' )
							head.appendChild( el( 'span', 'builder-props-summary', section.summary ) );

						group.appendChild( section.content() );
					}

					holder.appendChild( group );
				} );

				const kept = held === undefined ? null : holder.querySelector( '[data-key="'+ held+ '"]' );
				const stops = stripKey === undefined ? null : holder.querySelector( '[data-step-key="'+ stripKey+ '"]' );

				if( kept !== null )
					kept.focus();
				else if( stops !== null && stops.querySelectorAll('button')[stripAt] !== undefined )
					stops.querySelectorAll('button')[stripAt].focus();

				return;
			}

			accordion = Nino.adminUi.accordion( {
				id			: 'builder-box-acc',
				level		: 3,
				open		: box.open,
				sections	: sections,
				onToggle	: function( open ) {

					box.open = open[0] ?? box.open;
				},
			} );
			holder.appendChild( accordion.el );

			// The focus stays in the dialog: on the field it was on, else on the head of the section that is open
			const again = held === undefined ? null : holder.querySelector( '[data-key="'+ held+ '"]' );

			if( again !== null )
				again.focus();
			else if( inside === true && accordion.head( box.open ) !== null )
				accordion.head( box.open ).focus();
		};

		// The number of elements a loop shows is the page's: it is told again when the page in the frame was drawn again, and nothing else of the lightbox is
		box.recount = function() {

			const shown = holder.querySelector('[data-count="loop"]');
			const count = shown === null || relNode( rel ) === null ? null : loopElements( relNode( rel ), rel );

			if( count !== null )
				shown.textContent = count === 1 ? word('adv/element') : word( 'adv/elements', count );
		};

		box.draw();

		// The types of elements are the design's to read: a loop is told by the path of its type to the step below
		if( S.level >= DESIGN ) {
			askTypes( redrawBox );
			askFields( redrawBox );
		}

		const name = titleOfRel( rel );

		if( inPanel === true ) {

			mountProperties( box, holder, rel, name, back, opener );

			return true;
		}

		const first = accordion === null || accordion === undefined ? holder.querySelector('input, textarea, select, button') : accordion.body( box.open ).querySelector('input, textarea, select, button');

		Nino.adminUi.choiceDialog( {
			title			: word( 'label/edit-component', name ),
			message		: word( 'label/edit-component', name ),
			content		: holder,
			size			: 'form',
			className	: 'builder-lightbox',
			// A press in the dimmed area beside it closes it like "Close": the workbench asks that of the one that is on top and of no dialog with a form
			dismiss		: true,
			opener		: opener,
			focus			: first ?? undefined,
			choices		: [ { value : 'close', label : Nino.adminUi.text('/_admin/common/label/close'), kind : 'secondary' } ],
			onOpen		: function( handle ) {

				box.close = function() { handle.close('close') };

				if( box.code !== null )
					notationButton( handle, box );
			},
			onChoose	: function() {

				S.box = null;

				if( box.gone === true )
					focusWork();
				else if( typeof box.next === 'function' ) {

					// The lightbox of another component is the next one: it opens where this one was, and the focus goes back as that one has it
					if( box.next() === false && typeof back === 'function' )
						back();
				}
				else if( typeof back === 'function' )
					back();

				if( box.then === 'own' )
					openBlockSave( opener, box.at );
			},
		} );

		return true;
	};

	// --- the extended view: the tree of a block ---

	const lookSummary = function( node ) {

		const count = Object.keys( node.a ?? {} ).filter( function( name ) { return name !== 'id' } ).length;

		return count === 0 ? word('adv/defaults') : word( 'adv/given', count );
	};

	const blockTitle = function() {

		const node = S.top[rootAt()];

		return node === undefined ? '' : titleOf( node );
	};

	// A row of the tree is the chosen one, and the page in the frame shows it
	const chooseRow = function( id, roll ) {

		S.marked = id;

		if( S.tree !== null )
			S.tree.select( id );

		if( S.mark !== null )
			S.mark( roll === true );

	};

	// The types of the loops of the block, and what fields each has: asked for once, and the rows that read a field are drawn again with the answer
	const loopTypes = function( node, into ) {

		if( node.n !== undefined && S.schemas[node.n] !== undefined && S.schemas[node.n].loop === true && typeof node.s === 'string' && /^\/[a-z_][a-z0-9_-]{0,63}$/.test( node.s ) === true )
			into.add( node.s );

		( node.c ?? [] ).forEach( function( inner ) { loopTypes( inner, into ) } );

		return into;
	};

	const askFields = function( then ) {

		if( rootAt() === -1 )
			return;

		loopTypes( S.top[rootAt()], new Set() ).forEach( function( type ) {

			if( S.fields[type] !== undefined )
				return;

			S.fields[type] = null;
			api( 'keys', { kind : 'fields', type : type }, function( status, response ) {

				if( status === 200 ) {
					S.fields[type] = Object.keys( response.fields );
					S.fieldInfo[type] = { types : response.fields, labels : response.labels ?? {} };

					if( typeof then === 'function' )
						then();
					else if( S.tree !== null )
						S.tree.update( itemsNow() );
				}
				else
					delete S.fields[type];
			} );
		} );
	};

	// A component is taken out of the block after the question, where the key for Delete asks it: the undo brings it back
	const askRemoveComponent = function( rel, opener ) {

		if( S.adapter.readOnly === true )
			return;

		if( rel === 'root' || relNode( rel ) === null )
			return;

		if( lockedNode( relNode( rel ) ) === true ) {
			askRemoveUnit( rel, opener );
			return;
		}

		Nino.adminUi.confirm( 'destructive', {
			title		: word('confirm/component-title'),
			message	: word( 'confirm/component-message', titleOfRel( rel ) ),
			yes			: word('confirm/component-title'),
			no			: Nino.adminUi.text('/_admin/common/label/cancel'),
			kind		: 'danger',
			opener	: opener,
			onChoose : function( ok ) {
				if( ok === true )
					removeComponent( rel );
			},
		} );
	};

	const treeLevel = function() {

		const holder = el( 'div', 'builder-adv-tree' );

		S.tree = Nino.adminUi.tree( {
			id				: 'builder-tree',
			label			: word('adv/tree-label'),
			items			: itemsNow(),
			selected	: S.marked === '' ? 'root' : S.marked,
			onSelect	: function( id ) { chooseRow( id, true ) },
			onAction	: function( key, id ) {

				const opener = S.tree.el.querySelector( '[data-key="'+ key+ '"]' );
				const held = dc.activeElement ?? opener;

				if( key === 'add' )
					openOffer( id, held );
				else if( key === 'edit' )
					openProperties( rootAt(), id, held, function() { S.tree.focus( id, 'edit' ) } );
				else if( key === 'remove' && lockedNode( relNode( id ) ) === true )
					askRemoveUnit( id, held );
				else if( key === 'remove' )
					removeComponent( id );
				else if( key === 'duplicate' )
					duplicateComponent( id );
				else if( key === 'copy' )
					copyComponent( id );
				else if( key === 'paste' )
					pasteComponent( id );
				else
					moveComponent( id, key === 'up' ? -1 : 1 );
			},
			// The entry that has the stop is the one the preview marks; the tree is not drawn again here - a press on a button of another row moves the stop first
			// The stop of the tree moves by a hand or by the keyboard - the pointer over a row only marks it, in onHover -: the page rolls to the component
			onFocus		: function( id ) {

				S.marked = id;

				if( S.mark !== null )
					S.mark( true );
			},
			onHover		: function( id ) { S.view.board.tree.set( id ) },
		} );

		// A loop is told by the title of its type: the types come and the entries are drawn again
		askTypes( function() { if( S.tree !== null ) S.tree.update( itemsNow() ) } );
		askFields();

		// Enter on a row is the way into its properties and Delete asks to take it out; a button of the row has its own keys
		S.tree.el.addEventListener( 'keydown', function( event ) {

			const row = event.target.closest === undefined ? null : event.target.closest('li[data-id]');

			if( row === null || event.target !== row || relNode( row.dataset.id ) === null )
				return;

			if( event.key === 'Enter' && S.schemas[ relNode( row.dataset.id ).n ] !== undefined )
				openProperties( rootAt(), row.dataset.id, row, function() { S.tree.focus( row.dataset.id ) } );
			else if( event.key === 'Delete' )
				askRemoveComponent( row.dataset.id, row );
		} );

		// A double click on a row is the way into its properties as Enter on it is - not on a button of the row, nor on the arrow that opens or closes it
		S.tree.el.addEventListener( 'dblclick', function( event ) {

			const target = event.target;
			const row = target === null || target === undefined || target.closest === undefined ? null : target.closest('li[data-id]');

			if( row === null || target.closest('button') !== null || target.closest('.nino-admin-tree-toggle') !== null || relNode( row.dataset.id ) === null || S.schemas[ relNode( row.dataset.id ).n ] === undefined )
				return;

			openProperties( rootAt(), row.dataset.id, row, function() { S.tree.focus( row.dataset.id ) } );
		} );

		holder.appendChild( S.tree.el );

		return holder;
	};

	// The left column of the extended view: the tree of the block
	const drawLeft = function() {

		const view = S.view;

		S.tree = null;
		view.split.settings.innerHTML = '';
		view.split.words( { settings : word('adv/tree'), preview : word('label/preview') } );

		// The block itself is the one that is marked, until the focus is on another entry
		if( S.marked === '' || S.marked === '@block' || relNode( S.marked ) === null )
			S.marked = 'root';

		// The column is the pane of the outline of a page: one ground and one measure for both
		view.split.settings.classList.add('builder-tree-pane');
				view.split.settings.classList.add('builder-tree-pane--column');
		view.split.settings.appendChild( treeLevel() );
	};

	// What a change does to the left column of the extended view
	const paintAdvanced = function() {

		const view = S.view;

		paintBar( view );
		view.buttons.undo.disabled = S.undo.length === 0;
		view.buttons.redo.disabled = S.redo.length === 0;

		if( rootAt() === -1 ) {
			S.adapter.go( [ S.adv.slug ] );
			return;
		}

		const advFocus = S.advFocus;

		S.advFocus = '';

		if( S.tree !== null ) {

			S.tree.update( itemsNow() );

			if( advFocus !== '' )
				S.tree.focus( advFocus );
		}

		if( S.mark !== null )
			S.mark( false );
	};

	// A press on a component in the page of the extended view chooses its row; the column of the properties that is open is given that component
	const pickComponent = function( rel ) {

		const node = relNode( rel );

		if( node === null || S.schemas[node.n] === undefined )
			return;

		chooseRow( rel, false );

		if( S.box !== null && S.box.panel === true && S.box.rel !== rel )
			openProperties( rootAt(), rel, S.tree === null ? null : S.tree.el );
	};

	// The page in the frame of the extended view: the components of the block are marked by the switchboard of the views, and a click on one of them - on any repetition of a
	// pattern of a loop - chooses the one row of the pattern. Nothing is written in the frame here
	const instrumentAdvanced = function( frame, doc ) {

		const style = doc.createElement('style');

		pageDrawn( traced( doc ) );

		style.textContent = '[data-nino-pick]{cursor:pointer}';
		doc.head.appendChild( style );

		S.mark = function( scroll ) {
			if( S.view !== null && S.view.board !== null )
				S.view.board.show( scroll );
		};

		doc.querySelectorAll('a, button, input, select, textarea, summary, [tabindex]').forEach( function( element ) { element.tabIndex = -1 } );
		doc.addEventListener( 'submit', function( event ) { event.preventDefault() }, true );
		doc.addEventListener( 'keydown', function( event ) { keys( event, [], doc ) } );
		doc.addEventListener( 'click', function( event ) {

			if( event.target.closest && event.target.closest('a') !== null )
				event.preventDefault();

			const rel = relInPage( event.target );

			if( rel === null || S.stale === true )
				return;

			pickComponent( rel );
		}, true );

		S.mark( true );
	};

	// --- the list ---------------------------------------------------------------------------------------------------

	// When a page was written, as the workbench writes a date: day and minute, the German way round in German and the year first in any other language
	const dateOf = function( seconds ) {

		const at = new Date( seconds * 1000 );
		const two = function( number ) { return String( number ).padStart( 2, '0' ) };
		const german = String( dc.documentElement.lang ).slice( 0, 2 ) === 'de';
		const day = german === true ? two( at.getDate() )+ '.'+ two( at.getMonth() + 1 )+ '.'+ at.getFullYear() : at.getFullYear()+ '-'+ two( at.getMonth() + 1 )+ '-'+ two( at.getDate() );

		return day+ ', '+ two( at.getHours() )+ ':'+ two( at.getMinutes() );
	};

	// The sort key of a date: the year first, whatever the language writes
	const isoOf = function( seconds ) {

		const at = new Date( seconds * 1000 );
		const two = function( number ) { return String( number ).padStart( 2, '0' ) };

		return at.getFullYear()+ '-'+ two( at.getMonth() + 1 )+ '-'+ two( at.getDate() )+ 'T'+ two( at.getHours() )+ ':'+ two( at.getMinutes() );
	};

	// The button that makes a page: the one main button of the bar of the list
	const makeButton = function( id ) {
		return Nino.adminUi.button( word('page/open'), function() { Nino.admin.builder.go( [ Nino.admin.router.word('new') ] ) }, { kind : 'primary', id : id } );
	};

	// What a row of the table says of a page: the name with its template quietly under it, and a sign where a language lacks its name or its address
	const nameCell = function( value, row ) {

		const cell = el( 'span', 'builder-cell-name' );
		const first = el( 'span', 'builder-cell-first' );

		first.appendChild( el( 'strong', '', value ) );

		if( row.complete === false ) {

			const sign = el( 'span', 'builder-cell-warn' );

			sign.title = word('list/incomplete');
			sign.appendChild( Nino.adminUi.icon( 'triangle-alert', { label : word('list/incomplete') } ) );
			first.appendChild( sign );
		}

		cell.appendChild( first );
		cell.appendChild( el( 'small', 'builder-cell-file', row.template+ '.tpl' ) );

		return cell;
	};

	// The most readers, and pages that link, a question before a page is deleted lists: the others are counted
	const LISTED = 5;

	/**
	 *	A list of names as a sentence, at most LISTED of them, and how many more there are for the rest. What is not a name is none
	 *
	 *	@param		{Array}			names
	 *
	 *	@return		{string}
	 */
	const listed = function( each ) {

		const shown = each.slice( 0, LISTED ).join(', ');

		return each.length > LISTED ? shown+ ' '+ word( 'confirm/more', each.length - LISTED ) : shown;
	};

	// Who reads or links: each once, a template by the name of its page where the list has it
	const whoIs = function( names ) {

		const named = {};

		( S.list === null ? [] : S.list.pages ).forEach( function( page ) { named[page.template+ '.tpl'] = page.name } );

		return Array.from( new Set( names.filter( function( name ) { return typeof name === 'string' && name !== '' } ).map( function( name ) { return named[name] ?? name } ) ) );
	};

	/**
	 *	The question before a page is deleted, from the answer of the server (uses): the page with its address, and where others read words or pictures of it or link to it,
	 *	who they are - the readers and the pages that link, each at most LISTED, the rest counted. A leftover that has no address is named by its template
	 *
	 *	@param		{Object}		asked					The answer of uses
	 *
	 *	@return		{string}
	 */
	const deleteMessage = function( asked ) {

		const lines = [ asked.remnant === true ? word( 'confirm/delete-leftover', asked.name ) : word( 'confirm/delete-page', asked.name, asked.path ) ];

		// The number and the names are the same thing: the pages and files that read what stays, and the pages that link
		const readers = whoIs( [].concat( ...asked.kept.map( function( entry ) { return entry.by } ) ) );
		const linking = whoIs( asked.linked.map( function( entry ) { return entry.by } ) );

		if( readers.length > 0 )
			lines.push( word( 'confirm/delete-kept', readers.length, listed( readers ) ) );

		if( linking.length > 0 )
			lines.push( word( 'confirm/delete-linked', listed( linking ) ) );

		return lines.join(' ');
	};

	// What an action of the list said was wrong is taken away when the next one starts
	const clearFail = function() {

		const old = dc.getElementById('builder-list').querySelector('.builder-list-error');

		if( old !== null )
			old.remove();
	};

	// What went wrong with an action of the list is said above the table, where the person is looking - and nowhere else - until the next action or a new list
	const listFail = function( status, response, fallback ) {

		const mount = dc.getElementById('builder-list');

		clearFail();

		const message = el( 'p', 'nino-admin-error builder-list-error', Nino.adminUi.api.errorText( status, response, fallback ) );

		message.setAttribute( 'role', 'alert' );
		mount.insertBefore( message, mount.firstChild );
	};

	/**
	 *	Delete a page of the list: the server is asked what the deletion would keep and leave a link to - and refuses, in the kernel's words, a page that may not go -,
	 *	then one question names all of it, and only a yes takes the page away
	 *
	 *	@param		{Object}		row						The row of the table
	 *	@param		{Element}		opener				The button that was pressed: the focus returns there
	 */
	const askDelete = function( row, opener ) {

		clearFail();

		Nino.admin.builder.call( 'uses', { template : row.template, locale : Nino.admin.workLocale.current }, function( status, asked ) {

			if( status !== 200 ) {
				listFail( status, asked, '/_admin/builder/error/remove' );
				return;
			}

			Nino.adminUi.confirm( 'destructive', {
				title		: word('confirm/delete-page-title'),
				message	: deleteMessage( asked ),
				yes			: word('confirm/delete-page-title'),
				no			: Nino.adminUi.text('/_admin/common/label/cancel'),
				kind		: 'danger',
				opener	: opener,
				onChoose : function( ok ) {

					if( ok === true )
						deletePage( asked );
				},
			} );
		} );
	};

	// The page is taken away: said as a toast, the other panels and the window beside the workbench told, the table drawn again without it
	const deletePage = function( asked ) {

		Nino.admin.builder.call( 'remove', { template : asked.template }, function( status, response ) {

			if( status !== 200 ) {
				listFail( status, response, '/_admin/builder/error/remove' );
				return;
			}

			announce( asked.path === '' ? undefined : asked.path );
			Nino.adminUi.say( word( 'msg/page-deleted', asked.name ) );

			// The row that had the focus is gone: it goes to the search over the table, or - where no page is left - to the button that makes one
			Nino.admin.builder.reload( function() {

				const mount = dc.getElementById('builder-list');
				const next = mount.querySelector('.nino-admin-table-search') ?? N.button;

				if( next !== null && next !== undefined )
					next.focus();
			} );
		} );
	};

	// The buttons at the end of a row of the table, for the account that may make a page: the page is copied - the view of a copy is its address - or deleted, which the two
	// pages the kernel never takes away say they cannot be
	const rowButtons = function( row ) {

		// A page that the website serves itself is no page to copy, and the two it never takes away are no pages to delete
		const copy = Nino.adminUi.iconButton( 'copy', word( 'list/duplicate', row.name ), function() { Nino.admin.builder.go( [ Nino.admin.router.word('new'), addressOf( row.template ) ], { origin : [] } ) }, { small : true, disabled : row.locked === 'runtime' } );
		const drop = Nino.adminUi.iconButton( 'trash-2', word( 'list/delete', row.name ), function() { askDelete( row, drop ) }, { small : true, danger : true, disabled : row.locked !== '' } );

		if( row.locked === '' )
			return [ copy, drop ];

		// The reason stands as the title of the shut buttons and behind a (?) at them, which a keyboard and a touch screen reach
		const reason = word( 'list/locked-'+ row.locked );

		drop.title = reason;

		if( row.locked === 'runtime' )
			copy.title = reason;

		return [ copy, Nino.adminUi.fieldHelp( reason, { name : row.name } ), drop ];
	};

	const render = function( data ) {

		closeSheet();

		S.list = data;
		S.level = data.level ?? S.level;
		S.keep = data.keep === true;
		S.form = data.form === true;

		const mount = dc.getElementById('builder-list');
		const holder = el( 'div', '' );
		const menus = data.navs.length > 0;
		const dated = data.pages.some( function( page ) { return page.saved > 0 } );

		mount.innerHTML = '';

		N.button = null;

		mount.appendChild( holder );

		// A page is made by the one who may design and may write routes: the list says so, and the action asks again
		if( data.pages.length === 0 )
			holder.appendChild( Nino.adminUi.emptyState( word('msg/none') ) );
		else {

			const columns = [
				{ key : 'name', label : word('page/name'), type : 'string', render : nameCell },
				{ key : 'path', label : word('page/address'), type : 'string' },
				{ key : 'blocks', label : word('list/blocks'), type : 'integer' },
			];

			if( menus === true )
				columns.push( { key : 'menus', label : word('list/menus'), type : 'string' } );

			if( dated === true )
				columns.push( { key : 'saved', label : word('list/saved'), type : 'date', render : function( value, row ) { return row.saved === '' ? '' : dateOf( row.stamp ) } } );

			Nino.adminUi.table( {
				mount			: holder,
				rowKey		: 'template',
				columns		: columns,
				rows			: data.pages.map( function( page ) {
					return { template : page.template, name : page.name, path : page.path, blocks : page.blocks, menus : page.navs.map( menuName ).join(', '), saved : page.saved > 0 ? isoOf( page.saved ) : '', stamp : page.saved, complete : page.complete, locked : page.locked };
				} ),
				actions		: data.create === true ? rowButtons : undefined,
				labels		: { search : word('list/search'), empty : word('msg/none'), noMatch : word('list/no-match') },
				search		: true,
				// The file of the template is a name of the page as well - it is what a person who has seen the files looks for -, and the date is the one the row shows
				searchText	: function( row ) { return row.template+ '.tpl '+ ( row.stamp > 0 ? dateOf( row.stamp ) : '' ) },
				onRowClick	: function( row ) { Nino.admin.builder.go( [ addressOf( row.template ) ], { origin : [] } ) },
			} );
		}

		if( data.create === true ) {

			N.button = makeButton('builder-new-page');
			mount.appendChild( Nino.adminUi.actionBar( { list : true, primary : N.button } ).el );
		}
	};

	// --- the panel --------------------------------------------------------------------------------------------------

	Nino.admin.builder = Nino.adminUi.panel( {
		uri		: 'builder',
		mount	: 'builder-list',
		render	: render,
		payload	: function() { return { locale : Nino.admin.workLocale.current } },
		show	: 'always',
		onError	: function() { Nino.adminUi.showLevel( 'builder-list', { focus : false } ) },
		dirty	: {
			isDirty	: isDirty,
			save		: function( done ) { S.view.bar.press( done ) },
			bar			: function() { return S.view === null ? null : S.view.bar.el },
			discard	: dropDraft,
			saving	: function() { return S.saving === true },
		},
	} );

	Object.assign( Nino.admin.builder, {

		// The model, for what drives it without a page
		model : {
			state : S, builds : builds, lengthsOf : lengthsOf, restoreFrame : restoreFrame, missingFrames : missingFrames, openPageFrames : openPageFrames, dropStaged : dropStaged, openOffer : openOffer, discard : discard, snap : snap, loremOf : loremOf, lengthOf : lengthOf, kindOfPlace : kindOfPlace, placeName : placeName, normalize : normalize, kindOf : kindOf, neighbour : neighbour, move : move, duplicate : duplicate, remove : remove,
			undo : undo, redo : redo, isDirty : isDirty, nodeAt : nodeAt, templateOf : templateOf, addressOf : addressOf,
			items : items, titleOf : titleOf, settle : settle, free : free, possible : possible, points : points, insert : insert, insertedNow : insertedNow, tileFrame : tileFrame,
			targetOf : targetOf, rootAt : rootAt, absOf : absOf, itemsNow : itemsNow, siblingAt : siblingAt, moveComponent : moveComponent, removeComponent : removeComponent, duplicateComponent : duplicateComponent, copyComponent : copyComponent, pasteComponent : pasteComponent, capture : capture, insertPack : insertPack,
			addComponent : addComponent, relNode : relNode, sourceOf : sourceOf, setAttr : setAttr, widthsOf : widthsOf, widthsWritten : widthsWritten, fixAttrs : fixAttrs, hintOf : hintOf, partsOf : partsOf,
			slugOf : slugOf, loopOf : loopOf, keyOf : keyOf, applySource : applySource, fallbackText : fallbackText, picturesNow : picturesNow, pictureTargets : pictureTargets, layoutsOf : layoutsOf, freshText : freshText, backOf : backOf, paintBar : paintBar, api : api, save : save,
			build : build, keyAt : keyAt, atOf : atOf, rowOf : rowOf, outlineItems : outlineItems, leaveExtended : leaveExtended, penOf : penOf, iconOf : iconOf, activeOf : activeOf, lookOf : lookOf,
			glyphOf : glyphOf, glyph : glyph, DEVICES : DEVICES, selectBlock : selectBlock, variantOfBlock : variantOfBlock, stepOver : stepOver, chooseVariant : chooseVariant, modAxesOf : modAxesOf, modWritten : modWritten, setMod : setMod, modFits : modFits, modRoom : modRoom, modRows : modRows, blockVariantField : blockVariantField, heldForm : heldForm, tileOf : tileOf, insertDialog : insertDialog, typeTitle : typeTitle, loopElements : loopElements, pageDrawn : pageDrawn, instrument : instrument, seatAfter : seatAfter, roveTo : roveTo, tileTo : tileTo, markedFrame : markedFrame, shownOf : shownOf, rowAction : rowAction, redrawBox : redrawBox, focusWork : focusWork, sortSteps : sortSteps, sortWritten : sortWritten, sortSentence : sortSentence, directionWord : directionWord, sortKind : sortKind, penSpot : penSpot, PEN_INSET : PEN_INSET, PEN_SIZE : PEN_SIZE, markBox : markBox, boxOf : boxOf, aimFor : aimFor, seamAt : seamAt, renameBlock : renameBlock, setFrames : setFrames, lookOfCall : lookOfCall, lookGroups : lookGroups, sideOfCall : sideOfCall, choiceOfCall : choiceOfCall, frameWord : frameWord, frameGroups : frameGroups, frameValues : frameValues, frameTileChoice : frameTileChoice, legacyTiles : legacyTiles, identProblem : identProblem, identWhy : identWhy, sectionPen : sectionPen, carrierOf : carrierOf, seatOf : seatOf, stopsOf : stopsOf, loopStopsOf : loopStopsOf, openProperties : openProperties, readsOf : readsOf, frameCss : frameCss, paintOutline : paintOutline, elementsOfKey : elementsOfKey, keyInPage : keyInPage,
		},

		/**
		 *	The editor, for a panel that works on a sheet of its own - the draft of one block of the library - with the code the page is edited with. Nothing of it is copied: the
		 *	functions are the ones the panel of the pages runs, on the sheet the adapter brings (see openSheet())
		 *
		 *		open( adapter, draft )				the sheet of a block is open and its tree view is drawn into adapter.level; false for a draft with no block
		 *		close()												the sheet is left, the panel of the pages has none
		 *		view( level )									the tree view with the line of the path, the marks of the views, the frame and the bar, drawn again into a level
		 *		properties( at, rel, opener, back )	the lightbox of a component - its source, its content, its look - of the block at an index of the top level
		 *		source( rel, spec, opener )		the dialog that chooses where a value comes from, of the component at a place of the block (spec is what the lightbox reads: { form, kind, attr, written, where })
		 *		change( make, reload )				a step of the draft that Undo takes back; make() changes it
		 *		undo(), redo()								one step back, one step forward
		 *		save( done )									the draft is sent as the adapter's 'save' and the answer is taken
		 *		mark( key, [at] )							the root of the block that was kept as key is marked block="key" in the draft - the root at, or the first block of the sheet of a frame
		 *		call( action, payload, done, extra )	a request of the sheet, through the adapter, with the base of its payload
		 *		tile( box, [adapter] )				the picture of a block - a tile - asked for and drawn into box (box.dataset.block is its key); with an adapter, outside of any sheet: its call() asks, its dir is where the picture is drawn
		 *		tileFrame( box, held, [dir] )	the frame of a tile that is asked for already ({ address, query })
		 *		select( rel )									the entry of the tree that is chosen - 'root' or the places of a component, as the tree has them, 0.2.1 -, which opens what is above it
		 *		state()												the model of the sheet, for the tests of the panel
		 */
		editor : {
			open : openSheet, close : closeSheet, view : build, properties : openProperties, pick : pickComponent, hold : holdProperties, paintOwn : paintOwn, source : openSource, change : change, undo : undo, redo : redo, save : save,
			call : api, mark : markBlock, tile : tileAsk, tileFrame : tileFrame, state : function() { return S }, reshape : reshape, select : function( rel ) { if( S.sheet === 'block' && S.tree !== null && relNode( rel ) !== null ) chooseRow( rel, false ) },
		},

		go : function( parts, options ) {

			closeSheet();

			const target = targetOf( parts );
			const leaves = ( N.open === true && ( isNew( parts ) === false || sourceOfNew( parts ) !== N.source ) ) || ( S.ready === true && ( parts.length === 0 || target === null || target.template !== S.template || target.page !== S.page ) );

			S.focusNext = ( options ?? {} ).focus ?? '';
			S.focusFrom = ( options ?? {} ).from ?? '';

			Nino.admin.dirty.guard( leaves === true ? [ 'builder' ] : [], function() {
				S.originNext = ( options ?? {} ).origin ?? null;
				Nino.admin.router.go( 'builder', parts );
				Nino.admin.builder.follow();
			} );
		},

		follow : function() {

			// What an action of the list said was wrong belongs to the address it was said at
			clearFail();

			const at = here();
			const parts = at.panel === 'builder' ? at.parts : [];

			if( isNew( parts ) === true ) {
				showNew();
				return;
			}

			// The view that makes a page is left for the list with the focus on the button that opened it
			const from = N.open;

			N.open = false;
			N.source = '';

			if( parts.length === 0 ) {

				leaveView();

				S.ready = false;
				Nino.admin.router.set( 'builder', parts );

				Nino.adminUi.showLevel( 'builder-list', { focus : from === true && N.button !== null && N.button.isConnected === true ? N.button : nameOfPanel() } );

				return;
			}

			const target = targetOf( parts );
			const origin = S.originNext;

			S.originNext = null;

			if( target === null ) {
				Nino.admin.builder.go( [] );
				return;
			}

			// The page that is open is shown again - at another level of the extended view where the address says so -, and any other is opened
			if( target.template === S.template && target.page === S.page && S.ready === true ) {
				show( target );
				return;
			}

			openPage( target, origin, function() {} );
		},

		showCurrent : function() {

			const at = here();

			if( Nino.admin.builder.ready === true && at.panel !== 'builder' )
				return;

			// The theme lab imports blocks, styles and additions while this panel is off screen, and sends no word the panel could hear (the lab is not touched from here, and
			// touch() of the shell has no kind for blocks). Whatever is held of the theme - the list of the blocks and the pictures of them - is dropped each time the shell shows
			// the panel, and asked for at the next Insert block. The page that is open stays: its tree, its texts, its undo and its selection are not read from the theme here.
			// Measured with the surface suite: a block the lab added is missing from the dialog after the return, and the dialog asks nothing while the panel stays on screen
			S.catalog = null;
			S.tiles = {};

			const proceed = function() { Nino.admin.builder.follow() };

			if( Nino.admin.builder.ready === false ) {
				Nino.admin.builder.init( proceed );
				return;
			}

			const there = targetOf( at.parts );
			const leaving = ( N.open === true && ( isNew( at.parts ) === false || sourceOfNew( at.parts ) !== N.source ) ) || ( S.ready === true && ( at.parts.length === 0 || there === null || there.template !== S.template || there.page !== S.page ) );

			Nino.admin.router.leave( [ 'builder' ], leaving, proceed, function() {
				Nino.admin.router.set( 'builder', N.open === true ? newParts() : ( S.ready === true ? S.at : tabParts() ) );
			} );
		},
	} );

	Nino.admin.workLocale.follow( 'builder', followLanguage );

	// The choice of a language in the workbench asks every view that follows it about its unsaved input, by the name of the panel: the form that makes a page does not
	// follow it, and is let out of that question for as long as the choice is made - the handler of the shell runs inside this event
	dc.addEventListener( 'change', function( event ) {

		if( event.target !== null && typeof event.target === 'object' && event.target.dataset !== undefined && event.target.dataset.worklocale !== undefined ) {
			N.choosing = true;
			wn.setTimeout( function() { N.choosing = false }, 0 );
		}
	}, true );

	// The keys of the workbench over a page that is open: the undo and the redo, where no field takes the keys for itself
	if( S.keys === false ) {

		S.keys = true;

		dc.addEventListener( 'keydown', function( event ) {

			if( S.ready === false || here().panel !== 'builder' || event.ctrlKey === false && event.metaKey === false )
				return;

			const held = dc.activeElement;

			if( held !== null && held !== dc.body && ( held.isContentEditable === true || /^(INPUT|TEXTAREA|SELECT)$/.test( held.tagName ) === true ) )
				return;

			const key = String( event.key ).toLowerCase();

			if( key === 'z' || key === 'y' ) {
				event.preventDefault();
				key === 'y' || event.shiftKey === true ? redo() : undo();
			}
		} );
	}

} )(window,document);

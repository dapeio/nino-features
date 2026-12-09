/**
 *	Nino features
 *	Theme lab / Blocks		The area Blocks of the panel "Theme lab" (see admin.js beside this file): the blocks of the working theme - blocks/<key>/ - as a table over the whole width, made, edited in the
 *												editor of the Builder, renamed and taken away.
 *
 *												The table (Nino.adminUi.directory) has a row for each block: its name with its key under it, its kind (its category, or the header or the footer), its variants - the number and their
 *												labels - and on how many templates the finder of the Builder finds it (not known where nobody answers, which is not none) and which. A choice of the side - page, header or footer - and
 *												the search narrow it; what they and the order and the page hold is kept in B and outlives the reading of the lab anew. A block that the kernel does not read - a project block has its key, or the
 *												folder is no block - or that rests says why in its row and can be renamed or taken away; where the block has the key of a block of a feature it says that it hides that block. A press on a
 *												row opens the editor. Edit and Variants stand in the row, Details, Rename and Delete are in its menu: the button of a menu item is in the page only while it is pressed, and the dialogs it
 *												opens take it as their opener, which gives the focus back to the menu button of the row. The button Create block stands over the table.
 *
 *												Over the table stands the choice of the view: the blocks of the working theme, or the Block pool (admin-pool.js) - the blocks of every source there is to take from, as tiles. The pool has an address
 *												of its own, #theme-lab/blocks/@pool (the word is no key a block can have), so that the step back and forward of the browser go between the two views; the view is held in B and is the table after
 *												another area was shown.
 *
 *												A block is made from a name (which makes the key), a kind - a category of a page, or the header or the footer - and is written soft, on the stamp. A key that only a
 *												block of a feature holds is made over it only after the dialog says that the feature's block is hidden. The editor of the Builder (Nino.admin.builder.editor) works on the
 *												sheet of a block: the two calls of the frame of the site round the block, drawn alone on a page of the lab (the draft is held by the kernel's preview), and saves
 *												through the action block-save, soft. The sheet is the level theme-lab-sheet beside the surface of the lab and carries .builder-hosted; its address is
 *												#theme-lab/blocks/<key>, the sheet of a variant #theme-lab/blocks/<key>/<variant> (a key is a key and never the word @pool, which is the address of the pool). Renaming a block that a template names is refused. Taking a block away is soft where no template names it, and a hard change - the state first, the
 *												pages named in the dialog, the tick of the maintenance mode (Nino.admin.theme.hard) - where one does or nobody can say. The lab is read anew after each change.
 *
 *												A block has up to eight variants besides block.tpl, each a template of its own. Variants on a row opens them as a view of their own under the area (lab.under): the bar has the way back to
 *												Blocks, the block's name and its key, the strip of the areas is out of the way and the table is not in view. The view has the forms - block.tpl first, then each variant in the order they are
 *												offered - with what names each one, and makes, renames, orders and removes them. It has no address of its own - unlike the pool - and the block is held in B, so that the view is back after the lab is read anew and
 *												after the sheet of a form is left. Each form - block.tpl and every variant - is a sheet of its own in the editor and has its own save; the texts and the pictures
 *												are the block's. A form that needs a feature that is off rests: it says so and has no sheet. A variant a template names is not renamed by its key and is taken away only by a
 *												hard change, as a block is. A block with no variants has no form in the answer: the view shows block.tpl, which has a sheet and no label to change.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const LEVEL = 'theme-lab-sheet';
	// The word of the address of the pool: #theme-lab/blocks/@pool
	const POOL = 'pool';
	const SIDES = [ 'page', 'header', 'footer' ];
	// What a block may have of variants besides block.tpl: the kernel's limit, which the server holds to as well
	const MOST = 8;
	// The name of the form that block.tpl is: no variant
	const PLAIN = '';

	// What the area holds while it is on screen: the answer the lab was drawn from, the lab's interface, the elements of the area (the table with the buttons over it, and the view of the variants of a block), the table
	// and what it was left as - the search, the choice of the side, the order and the page - which outlive every reading of the lab, the block whose variants are in view ('' for the table) with the level under the area
	// that says so, the block whose sheet is open with its form, the id of the button that has the focus once the screen is drawn, and the view of the area that is wanted - 'list' for the table, 'pool' for the Block pool, which
	// has its element and the two strips of tabs (one over the table and one over the pool)
	const B = { lab : null, body : null, main : null, sub : null, head : null, table : null, held : {}, variants : '', level : null, open : '', form : '', sheet : null, focus : '', want : 'list', pool : null, strips : [] };

	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/theme-lab/'+ key ), ...params );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	const panel = function() {
		return Nino.admin['theme-lab'];
	};

	const router = function() {
		return typeof Nino.admin.router === 'object' && Nino.admin.router !== null ? Nino.admin.router : null;
	};

	const editor = function() {
		return Nino.admin.builder.editor;
	};

	const hardTools = function() {
		return typeof Nino.admin.theme === 'object' && Nino.admin.theme !== null && typeof Nino.admin.theme.hard === 'object' ? Nino.admin.theme.hard : null;
	};

	// How many templates name a block, as the finder counts them
	const tally = function( entry ) {
		return entry.pages + entry.frames + entry.last + ( entry.other ?? 0 );
	};

	const namesOf = function( entry ) {
		return entry.templates.join(', ')+ ( entry.more > 0 ? word( 'looks/more', entry.more ) : '' );
	};

	// What the finder says of a block: null where nobody answers
	const usedOf = function( key ) {

		const uses = B.lab.data.uses;

		if( uses === undefined || uses === null || uses.known !== true )
			return null;

		return uses.blocks?.[key] ?? { pages : 0, frames : 0, last : 0, other : 0, calls : 0, templates : [], more : 0 };
	};

	// What the finder says of one form of a block - a variant by its name - on the same terms: null where nobody answers
	const formUsedOf = function( key, name ) {

		const uses = B.lab.data.uses;

		if( uses === undefined || uses === null || uses.known !== true )
			return null;

		return uses.forms?.[key]?.[name] ?? { pages : 0, frames : 0, last : 0, other : 0, calls : 0, templates : [], more : 0 };
	};

	// --- the sheet: the editor of the Builder ----------------------------------------------------------------------

	// The editor asks its host for these hooks: what the sheet keeps beside its tree is the details of the block and the pictures chosen for its places
	const outOf = function( action, body ) {

		const x = editor().state().extra ?? {};

		// The places whose own picture the draft takes away: the preview draws the placeholder there
		if( action === 'preview' && x.ownChosen !== undefined )
			body.taken = Object.keys( x.ownChosen ).filter( function( spot ) { return x.ownChosen[spot] === '' } );

		if( action === 'save' ) {

			if( x.details !== undefined && x.details !== null )
				body.details = x.details;

			// The pictures that were chosen for a place, or taken away: what the save makes of the staged files
			if( x.ownChosen !== undefined && Object.keys( x.ownChosen ).length > 0 )
				body.own = x.ownChosen;
		}
	};

	const tookFrom = function( response ) {

		const x = editor().state().extra;

		x.details = response.details === undefined ? undefined : JSON.parse( JSON.stringify( response.details ) );
		x.own = response.own === undefined || Array.isArray( response.own ) === true ? {} : Object.assign( {}, response.own );
		x.ownChosen = {};
	};

	const canonOf = function( top, x ) {
		return { tree : top, details : x.details ?? null, own : x.ownChosen ?? null };
	};

	const localized = function( value ) {

		if( value === null || typeof value !== 'object' )
			return typeof value === 'string' ? value : '';

		const current = Nino.admin.workLocale.current;

		return value[current] ?? value.en_US ?? Object.values( value )[0] ?? '';
	};

	// The label of a form as the answer of its sheet gives it: the list of the forms of the block is read from the lab, the sheet knows its own
	const formLabel = function( response, variant ) {

		const form = ( response.forms ?? B.lab?.data?.blocks?.find( function( one ) { return one.key === response.key } )?.forms ?? [] ).find( function( one ) { return one.name === variant } );

		return form === undefined ? variant : ( form.label === '' ? variant : form.label );
	};

	const adapterOf = function( key, response, variant = PLAIN ) {

		const frameBlock = response.side === 'header' || response.side === 'footer';
		let taken = Array.isArray( response.taken ) === true ? response.taken : [];

		return {
			panel			: 'theme-lab',
			level			: LEVEL,
			template	: response.template,
			name			: variant === '' ? localized( response.name ) : word( 'blocks/variants/sheet', localized( response.name ), formLabel( response, variant ) ),
			slug			: '',
			dir				: response.dir,
			restore		: false,
			sources		: 'block',
			// The block of a header or a footer reads the texts of the site as well as its own: the dialog of a source says which is which
			frameBlock	: frameBlock,
			uploads		: false,
			// The properties of a component open in the column beside the preview, not in a lightbox
			props			: 'panel',
			call			: function( action, payload, done, extra ) { panel().call( 'block-'+ action, payload, done, extra ) },
			code			: variant === '' ? key : key+ '/'+ variant,
			// The names the block's other templates read, which a new text or picture of this sheet does not take
			taken		: function() { return taken },
			// The key, the form and the language every request of the sheet names, and the sentence the preview puts in a column that has nothing in it
			base			: function() {

				const body = { key : key, locale : editor().state().locale, hint : word( frameBlock === true ? 'blocks/preview/page' : 'blocks/preview/place' ) };

				if( variant !== '' )
					body.variant = variant;

				return body;
			},
			go				: function( parts, options ) { go( parts, options ) },
			href			: function( parts ) { return Nino.admin.router.href( 'theme-lab', parts ) },
			set				: function() { Nino.admin.router.set( 'theme-lab', variant === '' ? [ 'blocks', key ] : [ 'blocks', key, variant ] ) },
			show			: function() { Nino.adminUi.showLevel( LEVEL, { focus : false } ) },
			fail			: function( level, status, answer ) { fail( level, status, answer ) },
			back			: function() { return { parts : [ 'blocks' ], name : word('area/blocks'), keep : false, block : false } },
			reload		: function() { openSheet( key, variant ) },
			canon			: canonOf,
			out				: outOf,
			took			: function( answer ) {

				tookFrom( answer );
				taken = Array.isArray( answer.taken ) === true ? answer.taken : taken;
			},
		};
	};

	// What went wrong with a request of the sheet that has no bar to say it: in the level, as a notice
	const fail = function( level, status, response ) {

		level.innerHTML = '';
		level.appendChild( Nino.adminUi.notice( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ), { kind : 'error' } ) );
	};

	// The sheet is left: the editor is closed, the lab is the level that is shown and is read anew - the stamp and the lists moved with what was saved
	const leave = function() {

		if( B.open === '' )
			return;

		// The focus goes back to what opened the sheet: the button of the form in the view of the variants, the one of the block in the table
		B.focus = B.variants === '' ? 'theme-lab-block-edit-'+ B.open : 'theme-lab-variant-edit-'+ B.open+ ( B.form === '' ? '' : '-'+ B.form );
		editor().close();
		B.open = '';
		B.form = '';
		Nino.adminUi.showLevel( 'theme-lab-list', { focus : false } );
		panel().reload();
	};

	// Another address of the panel: the unsaved work of the editor is asked about first
	const go = function( parts, options ) {

		Nino.admin.dirty.guard( B.open !== '' ? [ 'theme-lab' ] : [], function() {
			Nino.admin.router.go( 'theme-lab', parts );
			follow();
		} );

		return options;
	};

	// The address names a block: its sheet is opened; any other address of the panel is the lab, and the sheet that is open is left
	const follow = function() {

		const where = router();
		const named = where === null ? { panel : '', parts : [] } : where.current();
		const pooled = where !== null && named.parts[0] === 'blocks' && where.isWord( named.parts, 1, POOL ) === true;

		// The address of the area is the table, or the word of the pool: the view follows it
		if( named.panel === 'theme-lab' && named.parts[0] === 'blocks' && ( named.parts[1] === undefined || pooled === true ) ) {
			B.want = pooled === true ? 'pool' : 'list';
			setView( B.want, { quiet : true } );
		}

		if( named.panel === 'theme-lab' && named.parts[0] === 'blocks' && pooled === false && typeof named.parts[1] === 'string' && named.parts[1] !== '' ) {

			const variant = typeof named.parts[2] === 'string' ? named.parts[2] : '';

			if( B.open !== named.parts[1] || B.form !== variant )
				openSheet( named.parts[1], variant );

			return true;
		}

		if( B.open !== '' ) {
			leave();
			return true;
		}

		return false;
	};

	/**
	 *	The view of the area that is shown: the table of the working theme, or the Block pool. The strips of tabs say it, the other view is hidden, and the pool - which reads nothing until it is shown - is told.
	 *	The view of the variants is left for the pool. A quiet change moves the elements and tells the pool nothing: the area is not the one that is shown, or is being drawn
	 *
	 *	@param		{string}		view					'list' or 'pool'
	 *	@param		{Object}		[options]				{ quiet }
	 *
	 *	@return		{void}
	 */
	const setView = function( view, options = {} ) {

		B.want = view;

		if( B.main === null || B.pool === null )
			return;

		const pooled = view === 'pool';

		if( pooled === true && ( B.variants !== '' || B.level !== null ) )
			closeVariants();

		B.strips.forEach( function( strip ) { strip.select( view ) } );
		B.main.hidden = pooled === true || B.variants !== '';
		B.pool.hidden = pooled === false;

		if( options.quiet === true || typeof panel().pool !== 'object' )
			return;

		if( pooled === true )
			panel().pool.show();
		else
			panel().pool.hide();
	};

	// A press on a tab of the view writes the address, which the step back and forward of the browser go through as well
	const goView = function( view ) {

		const where = router();

		if( where === null )
			return;

		where.go( 'theme-lab', view === 'pool' ? [ 'blocks', where.word( POOL ) ] : [ 'blocks' ] );
		follow();
		setView( B.want );
	};

	// The tabs of the two views: one stands over the table and one over the pool, and both say the view that is shown
	const strip = function( id ) {

		return Nino.adminUi.tabs( [ { key : 'list', label : word('blocks/view/theme') }, { key : 'pool', label : word('blocks/view/pool') } ], {
			id			: id,
			label		: word('blocks/views'),
			active	: B.want,
			onSelect	: goView,
		} );
	};

	const openSheet = function( key, variant = PLAIN ) {

		const level = dc.getElementById( LEVEL );

		if( level === null )
			return;

		level.classList.add('builder-hosted');
		B.open = '';
		B.form = '';

		// The sheet of a variant is a form of the block's variants and is left for them; the sheet of block.tpl is left for the view it was opened from - the table, where the hand did not come from the variants
		B.variants = variant !== '' ? key : ( B.variants === key ? key : '' );

		// The form is named only where it is a variant: block.tpl is the sheet a request without a form asks for
		const asked = { key : key, locale : Nino.admin.workLocale.current };

		if( variant !== '' )
			asked.variant = variant;

		panel().call( 'block-open', asked, function( status, response ) {

			if( status !== 200 ) {

				editor().close();
				fail( level, status, response );
				Nino.adminUi.showLevel( LEVEL, { focus : false } );
				return;
			}

			// The language moved while the sheet was on its way: it is asked for anew in the language of the workbench
			if( response.contentLocale !== Nino.admin.workLocale.current ) {
				openSheet( key, variant );
				return;
			}

			level.innerHTML = '';

			if( editor().open( adapterOf( key, response, variant ), response ) === false ) {
				Nino.admin.router.go( 'theme-lab', [ 'blocks' ] );
				follow();
				return;
			}

			B.open = key;
			B.form = variant;
			B.sheet = response;
		} );
	};

	// The block is edited: the address names it, which opens its sheet. A draft of the lab that stands is saved or given up first - the stamp the sheet saves on is the working theme's
	const edit = function( key, variant = PLAIN ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		Nino.admin.router.go( 'theme-lab', variant === '' ? [ 'blocks', key ] : [ 'blocks', key, variant ] );
		follow();
	};

	// --- the list ---------------------------------------------------------------------------------------------------

	const categories = function() {
		return Array.isArray( B.lab.data.blockMeta?.categories ) === true ? B.lab.data.blockMeta.categories : [ 'intro', 'content', 'trust', 'offer', 'action', 'contact' ];
	};

	const limits = function() {
		return Object.assign( { name : 80, description : 240, key : 40 }, B.lab.data.blockMeta?.limits ?? {} );
	};

	const categoryText = function( category ) {
		return Nino.content.getText( '/_admin/theme-lab/blocks/category/'+ category ) === '/_admin/theme-lab/blocks/category/'+ category ? category : word( 'blocks/category/'+ category );
	};

	// The names of the features a block hides, as a list for a sentence
	const hidesText = function( entry ) {
		return entry.hides.map( function( one ) { return one.label } ).join(', ');
	};

	// The sentence under the name of a block that is not drawn as a block of the site: why it is left out
	const stateText = function( entry ) {

		if( entry.state === 'hidden' )
			return word( 'blocks/state/hidden', entry.why );

		if( entry.state === 'refused' )
			return word( 'blocks/state/refused', entry.why );

		return entry.state === 'resting' ? word('blocks/state/resting') : '';
	};

	const button = function( label, press, id, name, kind = 'secondary' ) {

		const one = Nino.adminUi.button( label, press, { kind : kind, id : id, className : 'nino-admin-btn--small' } );

		if( name !== '' )
			one.setAttribute( 'aria-label', name );

		return one;
	};

	// The variants of a block, in the view the lab has for them: block.tpl first, then each variant in the order it is offered, with what names it, a form that rests says why, and the ways to edit, rename, order and
	// remove it. A form is a sheet of its own; the order is the order of block.json. A block with no variants has no form in the answer: block.tpl is shown all the same, with its sheet to edit and nothing to rename
	const formsOf = function( entry ) {

		const forms = Array.isArray( entry.forms ) === true ? entry.forms : [];
		const shown = forms.length === 0 ? [ { name : PLAIN, label : '', labels : {}, missing : [] } ] : forms;
		const box = el( 'div', 'theme-lab-block-variants' );

		if( forms.length === 0 )
			box.appendChild( el( 'p', 'theme-lab-block-variants-none', word('blocks/variants/none') ) );
		else
			box.appendChild( el( 'p', 'theme-lab-block-variants-hint', word('blocks/variants/hint') ) );

		box.appendChild( button( word('pool/copy/title'), function() { toPool( entry ) }, 'theme-lab-block-pool-view-'+ entry.key, word( 'pool/copy/of', entry.name ) ) );

		const list = el( 'ol', 'theme-lab-block-forms' );

		shown.forEach( function( form, index ) { list.appendChild( formRow( entry, form, index, shown.length, forms.length > 0 ) ) } );
		box.appendChild( list );

		if( forms.length > MOST )
			box.appendChild( el( 'p', 'theme-lab-block-variants-most', word( 'blocks/variants/most', MOST ) ) );
		else
			box.appendChild( button( word('blocks/variants/make'), function() { makeVariantDialog( entry ) }, 'theme-lab-variant-make-'+ entry.key, word( 'blocks/variants/make/of', entry.name ) ) );

		return box;
	};

	const formRow = function( entry, form, index, count, renamable ) {

		const row = el( 'li', 'theme-lab-block-form' );
		const head = el( 'div', 'theme-lab-block-form-head' );
		const name = form.label === '' ? word('blocks/variants/standard') : form.label;
		const id = entry.key+ ( form.name === '' ? '' : '-'+ form.name );
		const text = el( 'div', 'theme-lab-block-form-text' );

		row.dataset.form = form.name;
		head.appendChild( el( 'strong', 'theme-lab-block-form-name', name ) );

		if( form.name !== '' )
			head.appendChild( el( 'code', 'theme-lab-block-form-key', form.name ) );
		else
			head.appendChild( el( 'code', 'theme-lab-block-form-key', word('blocks/variants/standard') ) );

		text.appendChild( head );

		if( form.name !== '' )
			text.appendChild( el( 'p', 'theme-lab-block-form-used', formUsedText( entry.key, form.name ) ) );

		if( form.missing.length > 0 )
			text.appendChild( el( 'p', 'theme-lab-block-form-state', word( 'blocks/variants/off', form.missing.join(', ') ) ) );

		row.appendChild( text );

		const buttons = el( 'div', 'theme-lab-look-buttons' );

		if( form.missing.length === 0 )
			buttons.appendChild( button( word('blocks/variants/edit'), function() { edit( entry.key, form.name ) }, 'theme-lab-variant-edit-'+ id, word( 'blocks/variants/edit/of', name ) ) );

		if( renamable === true )
			buttons.appendChild( button( word('blocks/variants/rename'), function() { renameVariantDialog( entry, form ) }, 'theme-lab-variant-rename-'+ id, word( 'blocks/variants/rename/of', name ) ) );

		// block.tpl is the first form and stays it: the variants are ordered among themselves
		if( form.name !== '' ) {

			if( index > 1 )
				buttons.appendChild( button( word('blocks/variants/up'), function() { moveVariant( entry, form.name, -1 ) }, 'theme-lab-variant-up-'+ id, word( 'blocks/variants/up/of', name ) ) );

			if( index < count - 1 )
				buttons.appendChild( button( word('blocks/variants/down'), function() { moveVariant( entry, form.name, 1 ) }, 'theme-lab-variant-down-'+ id, word( 'blocks/variants/down/of', name ) ) );

			buttons.appendChild( button( word('blocks/variants/remove'), function() { removeVariant( entry, form ) }, 'theme-lab-variant-remove-'+ id, word( 'blocks/variants/remove/of', name ), 'danger' ) );
		}

		row.appendChild( buttons );

		return row;
	};

	// What the finder says of a variant, in the words it has for a block
	const formUsedText = function( key, name ) {

		const used = formUsedOf( key, name );

		if( used === null )
			return word('blocks/used/unknown');

		const count = tally( used );

		return count === 0 ? word('blocks/used/none') : ( count === 1 ? word( 'blocks/used/one', namesOf( used ) ) : word( 'blocks/used', count, namesOf( used ) ) );
	};

	// --- the variants of a block: a view under the area -------------------------------------------------------------------------

	const entryOf = function( key ) {
		return ( Array.isArray( B.lab?.data?.blocks ) === true ? B.lab.data.blocks : [] ).find( function( one ) { return one.key === key } );
	};

	// A block the kernel reads is one that has a sheet and forms
	const readable = function( entry ) {
		return entry.state === 'ok' || entry.state === 'resting';
	};

	// The menu button of the row of a block: the row is the one of the table that has the block's key
	const menuButtonOf = function( node, key ) {

		if( node === null || node === undefined )
			return null;

		if( node.tagName === 'TR' && node.dataset?.row === key )
			return Array.from( node.querySelectorAll('button') ).find( function( one ) { return one.getAttribute('aria-haspopup') === 'menu' } ) ?? null;

		for( const child of Array.from( node.children ?? [] ) ) {

			const found = menuButtonOf( child, key );

			if( found !== null )
				return found;
		}

		return null;
	};

	// The focus goes to the element of the screen that has this id, once the screen is drawn: a screen that is read anew has lost it. 'menu:<key>' is the menu button of the row of that block - a button of the
	// menu has no id - and 'search' the search of the table, where the row the focus was on is gone
	const focusAt = function( id ) {

		let target = null;

		if( id === 'search' )
			B.table?.focusSearch();
		else if( id.indexOf('menu:') === 0 )
			target = menuButtonOf( B.main, id.slice( 5 ) );
		else if( id !== '' )
			target = dc.getElementById( id );

		if( target !== null )
			target.focus();
	};

	/**
	 *	The variants of a block are a view of their own under the area: the context bar says the way back to Blocks, the name of the block and its key, and the table is not in view. The view has no address of
	 *	its own (the pool has: #theme-lab/blocks/@pool) and is held in B, so that it comes back after the lab is read anew and after the sheet of a form is left. Where the block is not there any more, or the kernel does not read it, the table is shown
	 *
	 *	@param		{string}		key
	 *	@param		{Object}		[options]				{ focus } - focus puts the focus on the name, where the hand opened the view
	 *
	 *	@return		{void}
	 */
	const openVariants = function( key, options = {} ) {

		const entry = entryOf( key );

		if( entry === undefined || readable( entry ) === false ) {
			closeVariants();
			return;
		}

		B.variants = key;

		// The view stands: it is drawn once for each reading of the lab
		if( B.level !== null )
			return;

		B.sub.innerHTML = '';
		B.sub.appendChild( formsOf( entry ) );
		B.main.hidden = true;
		B.sub.hidden = false;

		const where = router();

		B.level = B.lab.under( {
			title	: entry.name,
			code	: entry.key,
			back	: {
				to			: word('area/blocks'),
				href		: where === null ? undefined : where.href( 'theme-lab', [ 'blocks' ] ),
				onClick	: function() { closeVariants( { focus : true } ) },
			},
			focus	: options.focus === true,
		} );
	};

	/**
	 *	The table is back in view and the view of the variants is gone. The focus goes to the button of the block that was left, where the hand came back
	 *
	 *	@param		{Object}		[options]				{ focus }
	 *
	 *	@return		{void}
	 */
	const closeVariants = function( options = {} ) {

		const key = B.variants;

		B.variants = '';

		if( B.level !== null ) {
			B.level.leave();
			B.level = null;
		}

		if( B.main === null || B.sub === null )
			return;

		B.sub.innerHTML = '';
		B.sub.hidden = true;
		B.main.hidden = B.want === 'pool';

		if( options.focus === true )
			focusAt( 'theme-lab-block-variants-'+ key );
	};

	// --- the table --------------------------------------------------------------------------------------------------

	// The kind of a block as the table says it: its category, the header or the footer; a block the kernel does not read has none
	const kindOf = function( entry ) {
		return readable( entry ) === true ? categoryText( entry.category ) : '';
	};

	// The variants of a block in the table: how many, and their labels in the order they are offered
	const variantsOf = function( entry ) {

		if( readable( entry ) === false )
			return '';

		const names = ( Array.isArray( entry.forms ) === true ? entry.forms : [] ).filter( function( form ) { return form.name !== PLAIN } ).map( function( form ) { return form.label === '' ? form.name : form.label } );

		if( names.length === 0 )
			return word('blocks/col/variants/none');

		return names.length === 1 ? word( 'blocks/col/variants/one', names[0] ) : word( 'blocks/col/variants/many', names.length, names.join(', ') );
	};

	// Where the finder finds the block: the templates, or why it names none
	const usedOfBlock = function( entry ) {

		if( readable( entry ) === false )
			return '';

		const used = usedOf( entry.key );

		if( used === null )
			return word('blocks/col/used/unknown');

		return tally( used ) === 0 ? word('blocks/col/used/none') : namesOf( used );
	};

	// The cell of the name: the name, under it the short name, and under that what is said of a block that is not drawn as a block of the site or that hides the block of a feature
	const nameCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-block-name' );

		cell.appendChild( el( 'strong', 'theme-lab-block-title', value ) );
		cell.appendChild( el( 'code', 'theme-lab-block-key', row.key ) );

		if( row.hides.length > 0 )
			cell.appendChild( el( 'span', 'theme-lab-block-hides', word( 'blocks/hides', hidesText( row ) ) ) );

		if( stateText( row ) !== '' )
			cell.appendChild( el( 'span', 'theme-lab-block-state', stateText( row ) ) );

		return cell;
	};

	// Edit and Variants stand in the row, Details, Rename and Delete are in its menu - a block the kernel does not read has only the last two, and they stand in the row. A button of the menu is in the
	// page only while it is pressed (its dialog is opened by the handler), and the dialogs take it as their opener
	// The block is copied into the own pool of the lab (admin-pool.js asks what there is to ask)
	const toPool = function( entry ) {
		// What gets the focus back is found when it is needed: the button of the menu item is gone with the menu, the menu button of the row and the button of the view are there
		panel().pool.copy( entry.key, entry.name, function() { return B.open === entry.key ? dc.getElementById( 'theme-lab-block-pool-view-'+ entry.key ) : menuButtonOf( B.main, entry.key ) } );
	};

	const actionsOf = function( row ) {

		const open = readable( row );
		const buttons = [];

		if( open === true ) {
			buttons.push( button( word('blocks/edit'), function() { edit( row.key ) }, 'theme-lab-block-edit-'+ row.key, word( 'blocks/edit/of', row.name ) ) );
			buttons.push( button( word('blocks/variants/open'), function() { openVariants( row.key, { focus : true } ) }, 'theme-lab-block-variants-'+ row.key, word( 'blocks/variants/open/of', row.name ) ) );
			buttons.push( button( word('blocks/details'), function() { detailsDialog( row ) }, 'theme-lab-block-details-'+ row.key, '' ) );
			buttons.push( button( word('pool/copy/title'), function() { toPool( row ) }, 'theme-lab-block-pool-'+ row.key, '' ) );
		}

		buttons.push( button( word('blocks/rename'), function() { renameDialog( row ) }, 'theme-lab-block-rename-'+ row.key, open === true ? '' : word( 'blocks/rename/of', row.name ) ) );
		buttons.push( button( word('blocks/remove'), function() { removeBlock( row ) }, 'theme-lab-block-remove-'+ row.key, open === true ? '' : word( 'blocks/remove/of', row.name ), 'danger' ) );

		return buttons;
	};

	const draw = function() {

		// The blocks of the pages first, then the headers and the footers, each in the order the answer has them
		const blocks = ( Array.isArray( B.lab.data.blocks ) === true ? B.lab.data.blocks : [] ).slice().sort( function( a, b ) { return SIDES.indexOf( a.side ) - SIDES.indexOf( b.side ) } );

		B.body.innerHTML = '';
		B.main = el( 'div', 'theme-lab-blocks-main' );
		B.sub = el( 'div', 'theme-lab-blocks-view' );
		B.sub.hidden = true;
		B.head = el( 'div', 'theme-lab-blocks-head' );
		B.level = null;
		B.body.appendChild( B.main );
		B.body.appendChild( B.sub );

		if( B.lab.data.blockMeta?.shell === false )
			B.main.appendChild( Nino.adminUi.notice( word('blocks/no-shell'), { kind : 'info' } ) );
		else
			B.head.appendChild( Nino.adminUi.button( word('blocks/make'), function() { makeDialog() }, { kind : 'secondary', id : 'theme-lab-block-make' } ) );

		B.main.appendChild( B.head );

		// The pool: its own element beside the table, with its strip of tabs over it; it reads and draws nothing until it is shown
		B.pool = el( 'div', 'theme-lab-blocks-pool' );
		B.pool.hidden = true;
		B.body.insertBefore( B.pool, B.sub );
		B.strips = [ strip('theme-lab-blocks-views'), strip('theme-lab-pool-views') ];
		B.main.insertBefore( B.strips[0].el, B.main.firstChild );
		B.pool.appendChild( B.strips[1].el );

		if( typeof panel().pool === 'object' )
			panel().pool.render( B.pool, B.lab );

		const mount = el( 'div', 'theme-lab-blocks-table' );

		B.main.appendChild( mount );

		B.table = Nino.adminUi.directory( {
			mount		: mount,
			rows		: blocks.map( function( entry ) { return Object.assign( {}, entry, { kind : kindOf( entry ), variantsText : variantsOf( entry ), usedText : usedOfBlock( entry ) } ) } ),
			rowKey	: 'key',
			columns	: [
				{ key : 'name', label : word('blocks/col/name'), primary : true, render : nameCell },
				{ key : 'kind', label : word('blocks/col/kind') },
				{ key : 'variantsText', label : word('blocks/col/variants'), cell : 'clamp', sortable : false },
				{ key : 'usedText', label : word('blocks/col/used'), cell : 'clamp', sortable : false },
			],
			labels	: { search : word('blocks/search'), empty : word('blocks/none'), noMatch : word('blocks/nomatch') },
			category	: {
				id			: 'theme-lab-blocks-side',
				label		: word('blocks/side/label'),
				value		: '',
				options	: [ { value : '', label : word('blocks/side/all') } ].concat( SIDES.map( function( side ) { return { value : side, label : word( 'blocks/side/choice/'+ side ) } } ) ),
				match		: function( row, value ) { return value === '' || row.side === value },
			},
			// The short name and the names in each language are read by the search besides what the cells say
			searchText	: function( row ) { return row.key+ ' '+ Object.values( row.names ?? {} ).join(' ') },
			actions			: actionsOf,
			actionsInline	: 2,
			state				: B.held,
			onState			: function( state ) { B.held = state },
			onOpen			: function( row ) {

				if( readable( row ) === true )
					edit( row.key );
			},
		} );

		setView( B.want, { quiet : true } );
	};

	// --- the dialogs ------------------------------------------------------------------------------------------------

	// What a request that writes is answered with, for a dialog: a stamp that is not the working theme's closes it and reads the lab anew; any other refusal is said at the field
	const refused = function( ctl, status, response, field ) {

		if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
			ctl.close();
			B.lab.moved();
			return;
		}

		ctl.fail( response !== null && typeof response === 'object' && response.field === field ? field : null, Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ) );
	};

	// The question that comes before a key a block of a feature has is given to a block of the working theme: the feature's block is hidden by it
	const hidesQuestion = function( response, key, ctl, send ) {

		ctl.idle();

		Nino.adminUi.confirm( 'destructive', {
			title		: word('blocks/hides/title'),
			message	: word( 'blocks/hides/message', ( response.hides ?? [] ).map( function( one ) { return one.label } ).join(', '), response.key ?? key ),
			yes			: word('blocks/hides/yes'),
			no			: Nino.content.getText('/_admin/common/label/cancel'),
			nested	: true,
			onChoose	: function( yes ) {

				if( yes === true )
					send( true );
			},
		} );
	};

	const kindOptions = function() {

		return categories().map( function( category ) { return { value : category, label : categoryText( category ) } } ).concat( [ { value : 'header', label : word('blocks/side/header/one') }, { value : 'footer', label : word('blocks/side/footer/one') } ] );
	};

	const makeDialog = function() {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		Nino.adminUi.formDialog( {
			title		: word('blocks/make/title'),
			message	: word('blocks/make/message'),
			submit	: word('blocks/make/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: dc.getElementById('theme-lab-block-make'),
			fields	: [
				{ key : 'name', type : 'text', label : word('blocks/make/name'), required : true, maxLength : limits().name },
				{ key : 'kind', type : 'select', label : word('blocks/make/kind'), required : true, options : kindOptions(), value : 'content' },
			],
			onSubmit	: function( values, ctl ) {

				const framed = values.kind === 'header' || values.kind === 'footer';

				const send = function( over ) {

					B.lab.call( 'block-make', { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, name : values.name, side : framed === true ? values.kind : 'page', category : values.kind, over : over === true }, function( status, response ) {

						if( status === 200 ) {

							ctl.close();
							Nino.adminUi.say( response.hides.length > 0 ? word( 'blocks/made/hides', response.key, response.hides.join(', ') ) : word( 'blocks/made', response.key ) );

							// The block is made to be worked on: its sheet opens, and the lab is read anew when it is left
							Nino.admin.router.go( 'theme-lab', [ 'blocks', response.key ] );
							follow();
							return;
						}

						if( response !== null && typeof response === 'object' && response.code === 'theme-lab_block_hides' ) {
							hidesQuestion( response, values.name, ctl, send );
							return;
						}

						refused( ctl, status, response, 'name' );
					} );
				};

				send( false );
			},
		} );
	};

	const detailsDialog = function( entry ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const locales = Array.isArray( B.lab.data.locales ) === true && B.lab.data.locales.length > 0 ? B.lab.data.locales : [ Nino.admin.workLocale.current ];
		const framed = entry.side !== 'page';

		Nino.adminUi.formDialog( {
			title		: word( 'blocks/details/title', entry.name ),
			submit	: word('blocks/details/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: dc.getElementById( 'theme-lab-block-details-'+ entry.key ),
			fields	: [
				{ key : 'names', type : 'locales', label : word('blocks/make/name'), locales : locales, work : Nino.admin.workLocale.current, values : entry.names, required : true, maxLength : limits().name },
				{ key : 'descriptions', type : 'locales', label : word('blocks/details/description'), locales : locales, work : Nino.admin.workLocale.current, values : entry.descriptions, maxLength : limits().description, multiline : true },
			].concat( framed === true ? [] : [ { key : 'category', type : 'select', label : word('blocks/details/category'), required : true, options : categories().map( function( category ) { return { value : category, label : categoryText( category ) } } ), value : entry.category } ] ),
			onSubmit	: function( values, ctl ) {

				const details = { names : values.names, descriptions : values.descriptions };

				if( framed === false )
					details.category = values.category;

				B.lab.call( 'block-save', { key : entry.key, locale : Nino.admin.workLocale.current, base : B.lab.stamp(), details : details }, function( status, response ) {

					if( status === 200 ) {
						ctl.close();
						Nino.adminUi.say( word( 'blocks/details/saved', entry.key ) );
						B.focus = 'menu:'+ entry.key;
						panel().reload();
						return;
					}

					if( response !== null && typeof response === 'object' && response.code === 'blocks_changed' ) {
						ctl.close();
						B.lab.moved();
						return;
					}

					refused( ctl, status, response, 'name' );
				} );
			},
		} );
	};

	const renameDialog = function( entry ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		Nino.adminUi.formDialog( {
			title		: word( 'blocks/rename/title', entry.key ),
			message	: word('blocks/rename/message'),
			submit	: word('blocks/rename/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: dc.getElementById( 'theme-lab-block-rename-'+ entry.key ),
			fields	: [ { key : 'to', type : 'text', label : word('blocks/rename/key'), required : true, maxLength : limits().key, value : entry.key } ],
			onSubmit	: function( values, ctl ) {

				const send = function( over ) {

					B.lab.call( 'block-rename', { stamp : B.lab.stamp(), key : entry.key, to : values.to.trim(), over : over === true }, function( status, response ) {

						if( status === 200 ) {
							ctl.close();
							Nino.adminUi.say( word( 'blocks/renamed', response.from, response.key ) );
							B.focus = 'menu:'+ response.key;
							panel().reload();
							return;
						}

						if( response !== null && typeof response === 'object' && response.code === 'theme-lab_block_hides' ) {
							hidesQuestion( response, values.to, ctl, send );
							return;
						}

						refused( ctl, status, response, 'to' );
					} );
				};

				send( false );
			},
		} );
	};

	// A variant is made from a label, which makes its key: empty, or as a copy of block.tpl or of another variant; the first one of a block also gives block.tpl the label it is offered under.
	// It is made to be worked on: its sheet opens
	const makeVariantDialog = function( entry ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const forms = Array.isArray( entry.forms ) === true ? entry.forms : [];
		// Where to begin: '-' is an empty template and '+' is block.tpl; any other value is the name of a variant, whose names are letters, digits and hyphens that begin with a letter
		const fields = [ { key : 'label', type : 'text', label : word('blocks/variants/make/label'), required : true, maxLength : limits().name } ];

		// The first variant gives block.tpl the label it is offered under; block.tpl is a template to begin with like the others, under the word the list has for it until it has a label
		if( forms.length === 0 )
			fields.push( { key : 'form', type : 'text', label : word('blocks/variants/make/form'), hint : word('blocks/variants/make/form/hint'), required : true, maxLength : limits().name } );

		const starts = forms.length === 0 ? [ { value : '+', label : word( 'blocks/variants/make/copy', word('blocks/variants/standard') ) } ] : forms.filter( function( form ) { return form.missing.length === 0 } ).map( function( form ) { return { value : form.name === '' ? '+' : form.name, label : word( 'blocks/variants/make/copy', form.label === '' ? word('blocks/variants/standard') : form.label ) } } );

		fields.push( { key : 'from', type : 'select', label : word('blocks/variants/make/from'), required : true, value : '-', options : [ { value : '-', label : word('blocks/variants/make/empty') } ].concat( starts ) } );

		Nino.adminUi.formDialog( {
			title		: word('blocks/variants/make/title'),
			message	: word('blocks/variants/make/message'),
			submit	: word('blocks/variants/make/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: dc.getElementById( 'theme-lab-variant-make-'+ entry.key ),
			fields	: fields,
			onSubmit	: function( values, ctl ) {

				const body = { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, label : values.label.trim() };

				if( forms.length === 0 )
					body.form = values.form.trim();

				if( values.from !== '-' )
					body.from = values.from === '+' ? '' : values.from;

				B.lab.call( 'variant-make', body, function( status, response ) {

					if( status === 200 ) {

						ctl.close();
						Nino.adminUi.say( word( 'blocks/variants/made', response.variant ) );
						Nino.admin.router.go( 'theme-lab', [ 'blocks', entry.key, response.variant ] );
						follow();
						return;
					}

					refused( ctl, status, response, response?.field === 'form' ? 'form' : ( response?.field === 'from' ? 'from' : 'label' ) );
				} );
			},
		} );
	};

	// The label of a form in each language, and the key of a variant no template names; block.tpl has a label and no key
	const renameVariantDialog = function( entry, form ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const locales = Array.isArray( B.lab.data.locales ) === true && B.lab.data.locales.length > 0 ? B.lab.data.locales : [ Nino.admin.workLocale.current ];
		const name = form.label === '' ? word('blocks/variants/standard') : form.label;
		const id = entry.key+ ( form.name === '' ? '' : '-'+ form.name );
		const fields = [ { key : 'label', type : 'locales', label : word('blocks/variants/rename/label'), locales : locales, work : Nino.admin.workLocale.current, values : form.labels, required : true, maxLength : limits().name } ];

		if( form.name !== '' )
			fields.push( { key : 'to', type : 'text', label : word('blocks/variants/rename/key'), required : true, maxLength : limits().key, value : form.name } );

		Nino.adminUi.formDialog( {
			title		: word( 'blocks/variants/rename/title', name ),
			message	: word('blocks/variants/rename/message'),
			submit	: word('blocks/variants/rename/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: dc.getElementById( 'theme-lab-variant-rename-'+ id ),
			fields	: fields,
			onSubmit	: function( values, ctl ) {

				const body = { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, variant : form.name, label : values.label };

				// The key is sent where it is another: a variant a template names keeps its key, and the server says so
				if( form.name !== '' && values.to.trim() !== form.name )
					body.to = values.to.trim();

				B.lab.call( 'variant-rename', body, function( status, response ) {

					if( status === 200 ) {
						ctl.close();
						Nino.adminUi.say( word( 'blocks/variants/renamed', response.variant === '' ? name : response.variant ) );
						B.focus = 'theme-lab-variant-rename-'+ entry.key+ ( response.variant === '' ? '' : '-'+ response.variant );
						panel().reload();
						return;
					}

					refused( ctl, status, response, response?.field === 'label' ? 'label' : 'to' );
				} );
			},
		} );
	};

	// One step in the order the variants are offered in: the list of the names, as block.json has it, with the variant one place on
	const moveVariant = function( entry, name, step ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const order = entry.forms.filter( function( form ) { return form.name !== '' } ).map( function( form ) { return form.name } );
		const at = order.indexOf( name );

		if( at === -1 || at + step < 0 || at + step >= order.length )
			return;

		order.splice( at + step, 0, order.splice( at, 1 )[0] );

		B.lab.call( 'variant-order', { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, order : order }, function( status, response ) {

			if( status === 200 ) {
				Nino.adminUi.say( word('blocks/variants/ordered') );
				B.focus = 'theme-lab-variant-edit-'+ entry.key+ '-'+ name;
				panel().reload();
				return;
			}

			if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
				B.lab.moved();
				return;
			}

			Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ), { kind : 'error' } );
		} );
	};

	// The question before a variant is taken away: one no template names is soft; one that is named - or that nobody could be asked about - is hard, with the pages named, the state
	// saved first and the maintenance tick of the panel Theme. The pages stay as they are
	const removeVariant = function( entry, form ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const used = formUsedOf( entry.key, form.name );
		const count = used === null ? 0 : tally( used );
		const hard = used === null || count > 0;
		const tools = hardTools();
		const name = form.label === '' ? form.name : form.label;

		const send = function( ticks ) {

			B.lab.call( 'variant-remove', { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, variant : form.name, hard : hard === true, maintenance : ticks.maintenance === true }, function( status, response ) {

				if( response !== null && typeof response === 'object' && tools !== null )
					tools.tell( response.mode );

				if( status === 200 ) {
					Nino.adminUi.say( response.hard === true ? word( 'blocks/variants/removed/hard', form.name ) : word( 'blocks/variants/removed', form.name ) );
					B.focus = 'theme-lab-variant-make-'+ entry.key;
					panel().reload();
					return;
				}

				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
					B.lab.moved();
					return;
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ), { kind : 'error' } );

				// A variant that is named after all, or a change that was refused after it began: the screen is read anew
				if( response !== null && typeof response === 'object' && ( response.code === 'theme-lab_block_variant_used' || response.state !== undefined ) )
					panel().reload();
			} );
		};

		if( hard === false ) {

			Nino.adminUi.confirm( 'destructive', {
				title		: word('blocks/variants/remove/title'),
				message	: word( 'blocks/variants/remove/message', name, entry.key ),
				yes			: word('blocks/variants/remove/yes'),
				no			: Nino.content.getText('/_admin/common/label/cancel'),
				onChoose	: function( yes ) { if( yes === true ) send( {} ) },
			} );

			return;
		}

		const message = used === null ? word( 'blocks/variants/remove/unknown', name ) : word( count === 1 ? 'blocks/variants/remove/used/one' : 'blocks/variants/remove/used', name, count, namesOf( used ) );

		if( tools !== null ) {

			tools.dialog( { title : word('blocks/variants/remove/title'), message : message, notes : [ word('blocks/variants/remove/pages') ], design : false, mode : B.lab.data.mode ?? { may : false }, onYes : send } );
			return;
		}

		Nino.adminUi.confirm( 'destructive', { title : word('blocks/variants/remove/title'), message : message+ ' '+ word('blocks/variants/remove/pages'), yes : word('blocks/variants/remove/yes'), no : Nino.content.getText('/_admin/common/label/cancel'), onChoose : function( yes ) { if( yes === true ) send( {} ) } } );
	};

	// The question before a block is taken away: one that no template names is soft and asked as a removal is; one that is named - or that nobody could be asked about - is hard, with
	// the pages named, the state saved first and the maintenance tick of the panel Theme
	const removeBlock = function( entry ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const used = usedOf( entry.key );
		const count = used === null ? 0 : tally( used );
		const hard = used === null || count > 0;
		const tools = hardTools();

		const send = function( ticks ) {

			B.lab.call( 'block-remove', { stamp : B.lab.stamp(), key : entry.key, hard : hard === true, maintenance : ticks.maintenance === true }, function( status, response ) {

				if( response !== null && typeof response === 'object' && tools !== null )
					tools.tell( response.mode );

				if( status === 200 ) {
					Nino.adminUi.say( response.hard === true ? word( 'blocks/removed/hard', entry.key ) : word( 'blocks/removed', entry.key ) );
					B.focus = 'search';
					panel().reload();
					return;
				}

				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
					B.lab.moved();
					return;
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ), { kind : 'error' } );

				// A block that is named after all, or a change that was refused after it began: the screen is read anew
				if( response !== null && typeof response === 'object' && ( response.code === 'theme-lab_block_used' || response.state !== undefined ) )
					panel().reload();
			} );
		};

		if( hard === false ) {

			Nino.adminUi.confirm( 'destructive', {
				title		: word('blocks/remove/title'),
				message	: word( 'blocks/remove/message', entry.key ),
				yes			: word('blocks/remove/yes'),
				no			: Nino.content.getText('/_admin/common/label/cancel'),
				onChoose	: function( yes ) { if( yes === true ) send( {} ) },
			} );

			return;
		}

		const message = used === null ? word( 'blocks/remove/unknown', entry.key ) : word( count === 1 ? 'blocks/remove/used/one' : 'blocks/remove/used', entry.key, count, namesOf( used ) );

		if( tools !== null ) {

			tools.dialog( { title : word('blocks/remove/title'), message : message, notes : [ word('blocks/remove/pages') ], design : false, mode : B.lab.data.mode ?? { may : false }, onYes : send } );
			return;
		}

		Nino.adminUi.confirm( 'destructive', { title : word('blocks/remove/title'), message : message+ ' '+ word('blocks/remove/pages'), yes : word('blocks/remove/yes'), no : Nino.content.getText('/_admin/common/label/cancel'), onChoose : function( yes ) { if( yes === true ) send( {} ) } } );
	};

	// --- the area ---------------------------------------------------------------------------------------------------

	/**
	 *	The area: the blocks of the working theme by their side, and the ways to make one, edit it, rename it and take it away
	 *
	 *	@param		{Element}		body
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const render = function( body, lab ) {

		B.lab = lab;
		B.body = el( 'div', 'theme-lab-blocks-area' );
		body.appendChild( B.body );
		draw();
	};

	// The area is the one that is shown: the view of the variants a block was left in is back, and the focus is where the hand was
	const show = function() {

		if( B.body === null )
			return;

		setView( B.want );

		if( B.want === 'list' && B.variants !== '' )
			openVariants( B.variants );

		if( B.focus !== '' ) {
			focusAt( B.focus );
			B.focus = '';
		}
	};

	// Another area is the one that is shown: the variants and the pool are left, and the table is what Blocks shows when it is shown the next time
	const hide = function() {

		B.focus = '';
		B.want = 'list';

		if( B.body !== null && ( B.variants !== '' || B.level !== null ) )
			closeVariants();

		if( B.body !== null && B.pool !== null )
			setView('list');
	};

	const lab = panel();
	const areas = lab.areas;

	// Between Components and Theme CSS
	areas.splice( Math.max( 0, areas.findIndex( function( one ) { return one.key === 'css' } ) ), 0, { key : 'blocks', render : render, show : show, hide : hide } );

	// The shell shows the panel by its address: an address that names a block is its sheet, anything else is the lab
	const asked = lab.showCurrent;

	lab.showCurrent = function() {

		if( follow() === true )
			return;

		asked();
	};

	Object.assign( lab, { blocks : { state : B, render : render, follow : follow, adapterOf : adapterOf, tally : tally, usedOf : usedOf, formUsedOf : formUsedOf } } );

} )(window,document);

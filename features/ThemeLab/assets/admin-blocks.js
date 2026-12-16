/**
 *	Nino features
 *	Theme lab / Blocks		The area Blocks of the panel "Theme lab" (see admin.js beside this file): the blocks of the working theme - blocks/<key>/ - as a table over the whole width, made, edited in the
 *												editor of the Builder, renamed and taken away.
 *
 *												The table (Nino.adminUi.directory) has a row for each block of the pages - a header or a footer is in the area Header & footer, not here -: its name, its slug (the key), its kind (its category),
 *												the number of its forms, block.tpl counted, and on how many templates the finder of the Builder finds it (not known where nobody answers,
 *												which is not none) and which. A choice of the category and the search - which reads the labels of the forms as well - narrow it; what they and the order and the page hold is kept in B and outlives the reading of
 *												the lab anew. A block that the kernel does not read - a project block has its key, or the folder is no block - or that rests says why in its row and can be renamed or taken away; where the
 *												block has the key of a block of a feature it says that it hides that block. A press on a row, or on the name in it or on Edit, opens the list of its forms. Details, Copy to the block pool and Rename are
 *												in the menu of the row between Edit and Delete, which is the icon at its end: the button of a menu item is in the page only while it is pressed, and the dialogs it opens take it as their opener, which gives the focus
 *												back to the menu button of the row. The button New block stands in the bar of the lab, beside Import from pool.
 *
 *												The block of a header or a footer is the one the website shows where theme.json names it under frames: Set as standard on one of its forms makes the form the header or the footer of the
 *												website in the same write, and that form is marked Standard of the website in the list of its place. A notice above that list says that the website has no
 *												header or footer where theme.json names no block of the place or the working theme lacks it, and that it shows one of its own where the template of the place is the project's: Set as standard
 *												on a form then asks first (Nino.admin.theme.hard) and replaces it, after a backup. Renaming the block of the website carries frames, taking it away asks and says that the
 *												website has no header or footer afterwards, and the editor of its forms says that the website shows the form after saving.
 *
 *												The area Header & footer (key frames, see the end of this file) has two tiles on its first level, the picture of the form the website shows, and behind each tile a list of the place with a row for
 *												each form of each block of it, in the order of the website: the forms of a block stand together, Up and Down move a form among the forms of its block and the form at the end of its block moves the block
 *												(theme-lab/block-order). It is a level under the area with an address of its own, #theme-lab/frames/<place>.
 *
 *												Import in the bar, at its left, opens in Blocks the block pool (admin-pool.js) as a window over the lab: the blocks of the pages of every source there is to import from, a tile for each
 *												form of each block, with a box to tick, and a bar that imports the forms that are ticked; in the list of a place it opens the window for the blocks of that place alone, and in the list of the forms of a block for the forms of that key. The window has no address; the step back of the browser closes it. An address that ends in a word behind blocks/ - the pool had one - shows the table.
 *
 *												A block is made from a name (which makes the key) and a kind - a category of a page; the header and the footer are made in the list of their place, where the kind is the place - and is written soft, on the stamp. A key that only a
 *												block of a feature holds is made over it only after the dialog says that the feature's block is hidden. The editor of the Builder (Nino.admin.builder.editor) works on the
 *												sheet of a block: the two calls of the frame of the site round the block, drawn alone on a page of the lab (the draft is held by the kernel's preview), and saves
 *												through the action block-save, soft. The sheet is the level theme-lab-sheet beside the surface of the lab and carries .builder-hosted; its address is
 *												#theme-lab/blocks/<key>, the sheet of a variant #theme-lab/blocks/<key>/<variant> (a key is a key, never a word). Renaming a block that a template names is refused. Taking a block away is soft where no template names it and theme.json does not name it as the header or the footer, and a hard change - the state first, the
 *												pages named in the dialog, the tick of the maintenance mode (Nino.admin.theme.hard) - where one does, where theme.json names it for a side, or nobody can say. The lab is read anew after each change.
 *
 *												A block is a list of forms that stand side by side: block.tpl - the base form - and up to eight variants, each a template of its own. One is the standard form, which is put in where a
 *												person makes no choice; the others can be hidden, which keeps them out of the choice in "Pages" and nowhere else. A press on a block opens its forms as a view of their own under the area (lab.under): the bar
 *												has the way back to Blocks, the block's name and its key, the strip of the areas is out of the way and the table is not in view. The view is a table with a row for each form, block.tpl first and
 *												then each variant in the order of block.json: its label, the mark Standard, the switch Hidden (off and locked for the standard form) and what names it. A press on a row edits the form, as does Edit in the menu of the row; Up and Down
 *												stand in view, Rename and Delete (not on block.tpl) in the menu, and Set as standard is the button in the cell of the mark of every form that is not the standard form; New variant stands over the table. The view has no address of its own and the block is held in B, so that
 *												the view is back after the lab is read anew and after the sheet of a form is left. Each form is a sheet of its own in the editor and has its own save; the texts and the pictures
 *												are the block's. A form that needs a feature that is off rests: it says so and has no sheet. A variant a template names is not renamed by its key and is taken away only by a
 *												hard change, as a block is. A block with no variants has no form in the answer: the view shows block.tpl as the one form, the standard one, with no label to change.
 *
 *											The lists of this file have the shapes three to a row, four to a row and the table (the table is the first): the blocks, the forms of a block and the list of a place. A tile is drawn by the tile function of admin-pool.js - the picture
 *											is the form of its row, the bar has its name, its line and its badges, and the actions of the row, with Set as standard and Hide, are in the menu of the bar. The shape of the list of the forms is held in B beside the choice of the table.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const LEVEL = 'theme-lab-sheet';
	// The two places of the website a block can stand in besides a page: the header and the footer
	const PLACES = [ 'header', 'footer' ];
	// What a block may have of variants besides block.tpl: the kernel's limit, which the server holds to as well
	const MOST = 8;
	// The name of the form that block.tpl is: no variant
	const PLAIN = '';
	// The page a tile of the area Header & footer shows is laid out as a desktop lays it out and scaled into its box: the header is a flat picture (4 : 1) and the footer a wide one (16 : 9), the ratio the stylesheet
	// gives the tile of the place (the tiles of the pool have the same: admin-pool.js SIZES)
	const SIZES = { header : { width : 960, height : 240 }, footer : { width : 960, height : 540 } };

	// What the area holds while it is on screen: the answer the lab was drawn from, the lab's interface, the elements of the area (the table, and the view of the forms of a block), the table
	// and what it was left as - the search, the choice of the side, the order and the page - which outlive every reading of the lab, the block whose variants are in view ('' for the table) with the level under the area
	// that says so, the block whose sheet is open with its form, and the id of the button that has the focus once the screen is drawn. The area Header & footer has its own: its element and the two it
	// holds (the two tiles, and the list of a place), the place whose list is in view ('' for the tiles) with the level under the area that says so and the place that level was drawn for, the list of the
	// place and what it was left as (the pictures of the two tiles are drafts of the server that the ledger of admin-pool.js holds, with the tiles of the windows of the pools)
	const B = {
		lab : null, body : null, main : null, sub : null, table : null, held : {}, variants : '', level : null, open : '', form : '', sheet : null, focus : '',
		frames : null, tiles : null, list : null, place : '', placed : '', plevel : null, ptable : null, pheld : { header : {}, footer : {} }, shown : false, pooled : false, vview : '',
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

	const router = function() {
		return typeof Nino.admin.router === 'object' && Nino.admin.router !== null ? Nino.admin.router : null;
	};

	const editor = function() {
		return Nino.admin.builder.editor;
	};

	const hardTools = function() {
		return typeof Nino.admin.theme === 'object' && Nino.admin.theme !== null && typeof Nino.admin.theme.hard === 'object' ? Nino.admin.theme.hard : null;
	};

	// Whether a side is a place of the website besides the pages: the header or the footer
	const framed = function( side ) {
		return PLACES.indexOf( side ) !== -1;
	};

	// How many templates name a block, as the finder counts them: the pages that choose a form of a header or a footer by its word name it too
	const tally = function( entry ) {
		return entry.pages + entry.frames + entry.last + ( entry.other ?? 0 ) + ( entry.words ?? 0 );
	};

	// The templates that name a block, and the pages that choose it as the header or the footer of the page
	const namesOf = function( entry ) {

		const names = entry.templates.join(', ')+ ( entry.more > 0 ? word( 'looks/more', entry.more ) : '' );
		const pages = entry.words ?? 0;

		if( pages === 0 )
			return names;

		return ( names === '' ? '' : names+ ', ' )+ word( pages === 1 ? 'blocks/used/words/one' : 'blocks/used/words', pages );
	};

	// What the website shows as the header or the footer of the block's side: { block, found, form, foreign } - null for a block of a page, which has no side of the website
	const frameOf = function( entry ) {

		if( entry.side !== 'header' && entry.side !== 'footer' )
			return null;

		return B.lab.data.frames?.[entry.side] ?? { block : '', found : false, form : '', foreign : false };
	};

	// Whether the website shows the block: theme.json names it for its side and the template of the side is the theme's own, not the project's
	const siteBlock = function( entry ) {

		const frame = frameOf( entry );

		return frame !== null && frame.block === entry.key && frame.foreign === false;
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

		const frameBlock = framed( response.side );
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
			// The sheet of a header or a footer is left for the list of its place, the sheet of a block of a page for the table of Blocks. Two ways lead to the one sheet - the row of a list of a place and the
			// address #theme-lab/blocks/<key>[/<variant>], which pages and bookmarks hold - and both come back to the list of the place: the place is read from the side of the block the server answered,
			// and no state of the lab is needed for it, so it holds after the lab is read anew and after a reload of the page. Measured in the browser: open by address, press back - the list of the header, the focus on the name of the form
			back			: function() { return frameBlock === true ? { parts : [ 'frames', response.side ], name : word( 'blocks/side/'+ response.side+ '/one' ), keep : false, block : false } : { parts : [ 'blocks' ], name : word('area/blocks'), keep : false, block : false } },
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

		// The focus goes back to what opened the sheet: the name of the form in the view of the forms and in the list of a place, the name of the block in the table
		B.focus = B.variants === '' && ( B.sheet === null || framed( B.sheet.side ) === false ) ? 'theme-lab-block-variants-'+ B.open : 'theme-lab-variant-edit-'+ B.open+ ( B.form === '' ? '' : '-'+ B.form );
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
		const blocks = named.panel === 'theme-lab' && named.parts[0] === 'blocks';

		// The address of the area Header & footer names the place whose list is in view: #theme-lab/frames/header. A part behind frames/ that is no place is cut. The area is shown by the lab itself (showCurrent
		// asks for it once this function has said no), which has the area draw the list: show()
		if( named.panel === 'theme-lab' && named.parts[0] === 'frames' ) {

			B.place = PLACES.indexOf( named.parts[1] ) !== -1 ? named.parts[1] : '';

			if( named.parts.length > ( B.place === '' ? 1 : 2 ) && where !== null )
				where.set( 'theme-lab', B.place === '' ? [ 'frames' ] : [ 'frames', B.place ] );
		}

		// A word behind blocks/ is no block (a key is never a word): the address #theme-lab/blocks/@pool, which the pool had, shows the table, and is written as the address of the table
		const wordAt = blocks === true && where !== null && where.wordOf( named.parts, 1 ) !== '';

		if( wordAt === true ) {

			where.set( 'theme-lab', [ 'blocks' ] );

			if( B.variants !== '' || B.level !== null )
				closeVariants();
		}

		if( blocks === true && wordAt === false && typeof named.parts[1] === 'string' && named.parts[1] !== '' ) {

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

	const openSheet = function( key, variant = PLAIN ) {

		const level = dc.getElementById( LEVEL );

		if( level === null )
			return;

		level.classList.add('builder-hosted');
		B.open = '';
		B.form = '';

		// The sheet of a variant is a form of the block's variants and is left for them; the sheet of block.tpl is left for the view it was opened from - the table, where the hand did not come from the variants.
		// A header or a footer has no view of its variants: its sheet is left for the list of its place (adapterOf()), which the answer of the sheet says
		B.variants = framed( entryOf( key )?.side ) === true ? '' : ( variant !== '' ? key : ( B.variants === key ? key : '' ) );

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
				Nino.admin.router.go( 'theme-lab', framed( response.side ) === true ? [ 'frames', response.side ] : [ 'blocks' ] );
				follow();
				return;
			}

			B.open = key;
			B.form = variant;
			B.sheet = response;

			// The preview of the editor draws the form on a page of the lab: the header or the footer of the website changes when the form is saved. The lab was not read when the address was opened
			// by hand, so the answer is what knows the block for a header or a footer
			if( framed( response.side ) === true ) {

				B.variants = '';
				level.insertBefore( el( 'p', 'nino-admin-hint theme-lab-block-site-note', word( 'blocks/sheet/site/'+ response.side ) ), level.firstChild );
			}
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

	// The forms of a block as the lists have them: block.tpl first, then each variant in the order of block.json. A block with no variants has no form in the answer: block.tpl is its one form, and the
	// standard one
	const formsOfEntry = function( entry ) {

		const forms = Array.isArray( entry.forms ) === true ? entry.forms : [];

		return forms.length === 0 ? [ { name : PLAIN, label : '', labels : {}, missing : [], standard : true, concealed : false } ] : forms;
	};

	// What a form is called: its label; block.tpl without one is the base form
	const formName = function( form ) {
		return form.label !== '' ? form.label : ( form.name === PLAIN ? word('blocks/forms/base') : form.name );
	};

	// What a row of a list says of its form in a sentence: the text of the row - in the list of a place the name of the block and the form - where it has one
	const nameOf = function( form ) {
		return typeof form.text === 'string' && form.text !== '' ? form.text : formName( form );
	};

	// The id of the things of a form: the key of the block and the name of the variant, block.tpl has the key alone
	const formId = function( entry, form ) {
		return entry.key+ ( form.name === PLAIN ? '' : '-'+ form.name );
	};

	// The cell of the name of a form: its label - a button, which opens its sheet, where the form can be edited - and under it the short name of a variant and why a form rests
	const formCell = function( entry, row ) {

		const cell = el( 'span', 'theme-lab-block-form-name' );

		if( row.missing.length === 0 )
			cell.appendChild( Nino.adminUi.button( row.text, function() { edit( entry.key, row.name ) }, { kind : 'link', id : 'theme-lab-variant-edit-'+ row.fid } ) );
		else
			cell.appendChild( el( 'strong', 'theme-lab-block-form-label', row.text ) );

		// A variant has its short name under its label, block.tpl the word for what it is
		if( row.name !== PLAIN )
			cell.appendChild( el( 'code', 'theme-lab-block-form-key', row.name ) );
		else if( row.label !== '' )
			cell.appendChild( el( 'code', 'theme-lab-block-form-key', word('blocks/forms/base') ) );

		if( row.missing.length > 0 )
			cell.appendChild( el( 'span', 'theme-lab-block-form-state', word( 'blocks/variants/off', row.missing.join(', ') ) ) );

		return cell;
	};

	// Whether a form is what it is: the standard form of the block that the website shows is the standard form, any other form, and the form of a block that is not the website's, can be made it. Where the
	// template of the side is the project's own the standard form of the block that theme.json names takes it over
	const settledOf = function( entry, row ) {

		const frame = frameOf( entry );

		return row.standard === true && ( frame === null || siteBlock( entry ) === true );
	};

	// The cell of the mark: the standard form says so, and the standard form of the block that is the header or the footer of the website says that too. A form that can be made the standard form has the
	// button for it here, in view: it stands in the cell of the mark and not in the menu of the row, and it has no aria-label with the name of the form, as no button of the list has
	const markCell = function( entry, row ) {

		const cell = el( 'span', 'theme-lab-block-form-marks' );

		if( row.standard === true ) {

			const mark = el( 'span', 'nino-admin-badge', word('blocks/forms/mark/standard') );

			mark.setAttribute( 'data-state', 'ok' );
			cell.appendChild( mark );

			if( siteBlock( entry ) === true ) {

				const site = el( 'span', 'nino-admin-badge theme-lab-block-form-site', word('blocks/forms/mark/site') );

				site.setAttribute( 'data-state', 'ok' );
				cell.appendChild( site );
			}
		}

		if( settledOf( entry, row ) === false )
			cell.appendChild( button( word('blocks/forms/standard/set'), function() { standardForm( entry, row ) }, 'theme-lab-variant-standard-'+ row.fid, '' ) );

		return cell;
	};

	// A switch that is put back where it was: with a draft that is open the switch and the word it shows are set by hand, otherwise the screen is read anew, which draws every switch as the lab has it
	const revert = function( input, hide, quiet ) {

		if( quiet !== true ) {
			panel().reload();
			return;
		}

		// The tile has no switch: its menu says what a press does, and there is nothing to put back
		if( input === null )
			return;

		const state = input.parentNode !== null ? input.parentNode.querySelector('.nino-admin-switch-state') : null;

		input.checked = ! hide;

		if( state !== null )
			state.textContent = input.checked === true ? ( Nino.content.getText('/_admin/common/label/on') || 'On' ) : ( Nino.content.getText('/_admin/common/label/off') || 'Off' );
	};

	// The cell of the switch Hidden: a hidden form is not offered in "Pages". The standard form is always offered: its switch is off and locked
	const concealCell = function( entry, row ) {

		const field = Nino.adminUi.switchField( { key : 'theme-lab-variant-hidden-'+ row.fid, checked : row.concealed === true, label : '' } );
		const input = field.querySelector('input');

		input.id = 'theme-lab-variant-hidden-'+ row.fid;
		input.setAttribute( 'aria-label', word( 'blocks/forms/hidden/of', row.text ) );

		if( row.standard === true ) {
			input.disabled = true;
			field.title = word('blocks/forms/hidden/standard');
		}

		input.addEventListener( 'change', function() {

			concealForm( entry, row, input.checked === true, input );
		} );

		return field;
	};

	// The cell of the switch Hidden of a block: a hidden block is not offered in "Pages" - the pages that have it keep it. A block the kernel does not read has no switch. The switch is soft, as the one of a form
	const unlistedCell = function( value, row ) {

		if( readable( row ) === false )
			return el( 'span', 'theme-lab-block-unlisted-none' );

		const field = Nino.adminUi.switchField( { key : 'theme-lab-block-unlisted-'+ row.key, checked : row.unlisted === true, label : '' } );
		const input = field.querySelector('input');

		input.id = 'theme-lab-block-unlisted-'+ row.key;
		input.setAttribute( 'aria-label', word( 'blocks/unlisted/of', row.name ) );

		input.addEventListener( 'change', function() {

			unlistBlock( row, input.checked === true, input );
		} );

		return field;
	};

	// Where a form is named, as the column says it: the templates, or why it names none
	const formUsedText = function( key, name ) {

		const used = formUsedOf( key, name );

		if( used === null )
			return word('blocks/col/used/unknown');

		return tally( used ) === 0 ? word('blocks/col/used/none') : namesOf( used );
	};

	// The buttons of the row of a form: Up, Down, Edit, Rename, Delete. Up, Down, Rename and Delete stand in the row of a block that has variants - block.tpl is the first form and stays it, the variants are
	// ordered among themselves; it has no Delete -, a block with no variants has no label to change and no order: Edit alone, in view as the only button. Edit opens what a press on the row opens, so a form
	// that needs a feature that is off has none. Set as standard is in the cell of the mark (markCell()). A row with more buttons than actionsInline allows (3 at most) has the first two in view and the rest
	// behind More actions, the one that takes something away last (the kernel's rowActionsMenu): David chose Up and Down for the two in view, so Edit comes after them and stands in the menu with Rename and
	// Delete; a press on the row edits all the same. None of the buttons carries an aria-label with the name of the form - the name of a button is the word of the action, which is what the person reads, as
	// the tooltip and as the entry of the menu: the menu names its entries by the aria-label first
	const formButtons = function( entry, row, count ) {

		const id = row.fid;
		const buttons = [];
		const pencil = row.missing.length === 0 ? Nino.adminUi.iconButton( 'pencil', word('blocks/variants/edit'), function() { edit( entry.key, row.name ) }, { small : true, id : 'theme-lab-variant-pencil-'+ id } ) : null;

		if( count < 2 )
			return pencil === null ? buttons : [ pencil ];

		const up = Nino.adminUi.iconButton( 'arrow-up', word('blocks/variants/up'), function() { moveVariant( entry, row.name, -1 ) }, { small : true, id : 'theme-lab-variant-up-'+ id } );
		const down = Nino.adminUi.iconButton( 'arrow-down', word('blocks/variants/down'), function() { moveVariant( entry, row.name, 1 ) }, { small : true, id : 'theme-lab-variant-down-'+ id } );

		up.disabled = row.index < 2;
		down.disabled = row.name === PLAIN || row.index > count - 2;
		buttons.push( up, down );

		if( pencil !== null )
			buttons.push( pencil );

		buttons.push( button( word('blocks/variants/rename'), function() { renameVariantDialog( entry, row ) }, 'theme-lab-variant-rename-'+ id, '' ) );

		if( row.name !== PLAIN )
			buttons.push( Nino.adminUi.iconButton( 'trash-2', word('blocks/variants/remove'), function() { removeVariant( entry, row ) }, { small : true, danger : true, id : 'theme-lab-variant-remove-'+ id } ) );

		return buttons;
	};

	// --- the tiles of the lists ---------------------------------------------------------------------------------------

	// What the picture of a tile says of a form of a block of the working theme: the page of the website with the form alone on it, in the stylesheet of the theme as it is stored (theme-lab/pool-tile of the working
	// theme) - or why there is none: the kernel does not read the block, or the form needs a feature that is off. The draft is a snapshot of the stored theme, so the stamp of the theme is part of its key: a theme
	// that was saved since is another picture and is asked for with no token, where the key of a draft that is only to be renewed stays the same. The first level of the area Header & footer asks for the same key
	const pictureOfForm = function( entry, form ) {

		if( readable( entry ) === false )
			return { note : stateText( entry ) !== '' ? stateText( entry ) : word('pool/tile/refused'), image : null };

		if( form.missing.length > 0 )
			return { note : word('pool/tile/off'), image : null };

		const locale = Nino.admin.workLocale.current;

		return {
			note	: '',
			image	: {
				key			: [ 'working', 'working', entry.key, form.name, locale, B.lab.stamp() ].join('|'),
				action	: 'pool-tile',
				payload	: function( token ) { return { kind : 'working', key : 'working', block : entry.key, variant : form.name, locale : locale, token : token } },
			},
		};
	};

	// The buttons at the end of the bar of a tile: what the row has at its end - the first two in view, the rest behind More actions, the one that takes something away last (the kernel's rowActionsMenu, which
	// the table uses for the row) - and the two things a row has in its cells: Set as standard, which the cell of the mark has, and Hide or Show, which the switch has
	const tileButtons = function( entry, row, buttons ) {

		const extra = [];

		if( settledOf( entry, row ) === false )
			extra.push( button( word('blocks/forms/standard/set'), function() { standardForm( entry, row ) }, 'theme-lab-variant-standard-'+ row.fid, '' ) );

		// The standard form is always offered: there is nothing to hide
		if( row.standard !== true )
			extra.push( button( word( row.concealed === true ? 'blocks/forms/show' : 'blocks/forms/hide' ), function() { concealForm( entry, row, row.concealed !== true ) }, 'theme-lab-variant-conceal-'+ row.fid, '' ) );

		// The menu puts what takes something away last, whatever the order is
		return [ Nino.adminUi.rowActionsMenu( buttons.concat( extra ), 3 ) ];
	};

	// The tile of a form of a block in a list of the lab: the picture of the form, the name and what is said under it, the marks as badges and the buttons of the row. A press on the picture edits the form, as a press on the row does.
	// The button of the picture has the id of the name of the form in the table, which is where the focus goes after the sheet of the form is left and after the form was moved, made the standard form or hidden
	const formTile = function( entry, row, item, options ) {

		const shown = pictureOfForm( entry, row );

		panel().tile( B.lab, item, {
			side		: options.side,
			title		: row.text,
			lines		: [ options.line ],
			badges	: options.badges.concat( row.concealed === true ? [ { text : word('pool/form/hidden'), className : 'theme-lab-pool-hidden' } ] : [] ),
			buttons	: tileButtons( entry, row, options.buttons ),
			note		: shown.note,
			image		: shown.image,
			onOpen	: row.missing.length === 0 ? function() { edit( entry.key, row.name ) } : null,
			openId	: 'theme-lab-variant-edit-'+ row.fid,
			name		: word( 'blocks/forms/edit/of', row.text ),
		} );
	};

	// The forms of a block, in the view the lab has for them: the sentence that says what they are, New variant and Copy to the block pool, and the table with a row for each form. The order is the
	// order of block.json; the standard form is marked, not moved. A form is a sheet of its own
	const formsOf = function( entry ) {

		const forms = formsOfEntry( entry );
		const made = Array.isArray( entry.forms ) === true && entry.forms.length > 0;
		const box = el( 'div', 'theme-lab-block-variants' );

		box.appendChild( el( 'p', made === true ? 'theme-lab-block-variants-hint' : 'theme-lab-block-variants-none', word( made === true ? 'blocks/variants/hint' : 'blocks/variants/none' ) ) );

		const bar = el( 'div', 'theme-lab-block-variants-bar' );

		if( made === true && entry.forms.length > MOST )
			bar.appendChild( el( 'p', 'theme-lab-block-variants-most', word( 'blocks/variants/most', MOST ) ) );
		else
			bar.appendChild( button( word('blocks/variants/make'), function() { makeVariantDialog( entry ) }, 'theme-lab-variant-make-'+ entry.key, word( 'blocks/variants/make/of', entry.name ) ) );

		bar.appendChild( button( word('pool/copy/title'), function() { toPool( entry ) }, 'theme-lab-block-pool-view-'+ entry.key, word( 'pool/copy/of', entry.name ) ) );
		box.appendChild( bar );

		const mount = el( 'div', 'theme-lab-block-forms' );

		box.appendChild( mount );

		Nino.adminUi.table( {
			mount			: mount,
			rows			: forms.map( function( form, index ) {
				return Object.assign( {}, form, { id : form.name === PLAIN ? '-' : form.name, fid : formId( entry, form ), index : index, text : formName( form ), usedText : formUsedText( entry.key, form.name ) } );
			} ),
			rowKey		: 'id',
			cards			: true,
			columns		: [
				{ key : 'text', label : word('blocks/forms/col/name'), primary : true, sortable : false, render : function( value, row ) { return formCell( entry, row ) } },
				{ key : 'standard', label : word('blocks/forms/col/mark'), sortable : false, render : function( value, row ) { return markCell( entry, row ) } },
				{ key : 'concealed', label : word('blocks/forms/col/hidden'), sortable : false, render : function( value, row ) { return concealCell( entry, row ) } },
				{ key : 'usedText', label : word('blocks/col/used'), sortable : false, cell : 'clamp' },
			],
			labels		: { search : word('blocks/search'), empty : word('blocks/none'), noMatch : word('blocks/nomatch') },
			actions		: function( row ) { return formButtons( entry, row, forms.length ) },
			actionsInline	: 3,
			// The shape is held for the session, for all the lists of forms: this table has no id to keep it under
			views			: panel().views( undefined, function( row, item ) {

				formTile( entry, row, item, {
					side		: 'page',
					line		: row.name !== PLAIN ? row.name : ( row.label !== '' ? word('blocks/forms/base') : '' ),
					badges	: row.standard === true ? [ { text : word('blocks/forms/mark/standard'), state : 'ok' } ] : [],
					buttons	: formButtons( entry, row, forms.length ),
				} );
			}, { onChange : function( key ) { B.vview = key } } ),
			state			: { view : B.vview },
			onRowClick	: function( row ) {

				if( row.missing.length === 0 )
					edit( entry.key, row.name );
			},
		} );

		return box;
	};

	// --- the variants of a block: a view under the area -------------------------------------------------------------------------

	const entryOf = function( key ) {
		return ( Array.isArray( B.lab?.data?.blocks ) === true ? B.lab.data.blocks : [] ).find( function( one ) { return one.key === key } );
	};

	// A block the kernel reads is one that has a sheet and forms
	const readable = function( entry ) {
		return entry.state === 'ok' || entry.state === 'resting';
	};

	// The menu button of the row of a block: the row is the one of the table - or the tile of the list - that has the block's key
	const menuButtonOf = function( node, key ) {

		if( node === null || node === undefined )
			return null;

		if( ( node.tagName === 'TR' || node.tagName === 'LI' ) && node.dataset?.row === key )
			return Array.from( node.querySelectorAll('button') ).find( function( one ) { return one.getAttribute('aria-haspopup') === 'menu' } ) ?? null;

		for( const child of Array.from( node.children ?? [] ) ) {

			const found = menuButtonOf( child, key );

			if( found !== null )
				return found;
		}

		return null;
	};

	// The focus goes to the element of the screen that has this id, once the screen is drawn: a screen that is read anew has lost it. 'menu:<key>' is the menu button of the row of that block - a button of the
	// menu has no id - and 'search' the search of the table, where the row the focus was on is gone, 'place' the search of the list of a place, 'hidden:<form>' the switch Hidden of a form, 'unlisted:<block>' the switch Hidden of a block - or, in a list of tiles, which has
	// no switch, the button of the picture of its tile
	const focusAt = function( id ) {

		let target = null;

		if( id === 'search' )
			B.table?.focusSearch();
		else if( id === 'place' )
			B.ptable?.focusSearch();
		else if( id.indexOf('menu:') === 0 )
			target = menuButtonOf( B.main, id.slice( 5 ) ) ?? menuButtonOf( B.list, id.slice( 5 ) );
		else if( id.indexOf('unlisted:') === 0 )
			target = dc.getElementById( 'theme-lab-block-unlisted-'+ id.slice( 9 ) ) ?? menuButtonOf( B.main, id.slice( 9 ) ) ?? menuButtonOf( B.list, id.slice( 9 ) );
		else if( id.indexOf('hidden:') === 0 )
			target = dc.getElementById( 'theme-lab-variant-hidden-'+ id.slice( 7 ) ) ?? dc.getElementById( 'theme-lab-variant-edit-'+ id.slice( 7 ) );
		else if( id !== '' )
			target = dc.getElementById( id );

		if( target !== null )
			target.focus();
	};

	/**
	 *	The variants of a block are a view of their own under the area: the context bar says the way back to Blocks, the name of the block and its key, and the table is not in view. The view has no address of
	 *	its own and is held in B, so that it comes back after the lab is read anew and after the sheet of a form is left. Where the block is not there any more, or the kernel does not read it, the table is shown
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

		// The forms of a header or a footer are the rows of the list of its place, which is where this goes: the address names the place, and the lab shows the area it belongs to. There is no second list of
		// forms for such a block, and so no second place for Set as standard of a header. B.variants stays empty for it: a leftover key there would draw the list of the forms of a block of a page over the list of the place
		if( framed( entry.side ) === true ) {

			B.variants = '';
			Nino.admin.router.go( 'theme-lab', [ 'frames', entry.side ] );
			panel().showCurrent();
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
		B.main.hidden = false;

		if( options.focus === true )
			focusAt( 'theme-lab-block-variants-'+ key );
	};

	// --- the table --------------------------------------------------------------------------------------------------

	// The kind of a block as the table says it: its category, the header or the footer; a block the kernel does not read has none
	const kindOf = function( entry ) {
		return readable( entry ) === true ? categoryText( entry.category ) : '';
	};

	// The forms of a block in the table: how many - block.tpl counts -, narrow, so that the name has the room. The labels of the forms are in the list of the forms, and the search reads them (searchTextOf())
	const variantsOf = function( entry ) {
		return readable( entry ) === false ? '' : String( formsOfEntry( entry ).length );
	};

	// What the search of the table reads of a block besides what its cells say: the short name, the names in each language and the labels of its forms in each language
	const searchTextOf = function( row ) {
		return [ row.key ].concat( Object.values( row.names ?? {} ) ).concat( formsOfEntry( row ).map( function( form ) { return [ form.name, form.label ].concat( Object.values( form.labels ?? {} ) ).join(' ') } ) ).join(' ');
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

	// The cell of the name, as the table of Styles has it: the name in the strong text of the component name - where the kernel reads the block it is a button, which opens the forms of the block, in the type
	// and the colour of that text (admin.css) - and under it what is said of a block that is not drawn as a block of the site or that hides the block of a feature. The short name has a column of its own
	const nameCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-component-name theme-lab-block-name' );
		const title = el( 'strong', 'theme-lab-component-title' );

		if( readable( row ) === true )
			title.appendChild( Nino.adminUi.button( value, function() { openVariants( row.key, { focus : true } ) }, { kind : 'link', id : 'theme-lab-block-variants-'+ row.key } ) );
		else
			title.textContent = value;

		cell.appendChild( title );

		if( row.hides.length > 0 )
			cell.appendChild( el( 'span', 'theme-lab-block-hides', word( 'blocks/hides', hidesText( row ) ) ) );

		if( stateText( row ) !== '' )
			cell.appendChild( el( 'span', 'theme-lab-block-state', stateText( row ) ) );

		return cell;
	};

	// The cell of the short name of a block, the word a page names it by
	const slugCell = function( value, row ) {
		return el( 'code', 'theme-lab-block-key', row.key );
	};

	// The block is copied into the own pool of the lab (admin-pool.js asks what there is to ask)
	const toPool = function( entry, rowId = entry.key ) {
		// What gets the focus back is found when it is needed: the menu button of the row and the button of the view are there
		panel().pool.copy( entry.key, entry.name, function() { return B.open === entry.key ? dc.getElementById( 'theme-lab-block-pool-view-'+ entry.key ) : ( menuButtonOf( B.main, rowId ) ?? menuButtonOf( B.list, rowId ) ) } );
	};

	// The end of the row of a block: Edit, which opens what a press on the row opens, a menu of Details, Copy to the block pool, Hide or Show (in a tile only) and Rename, and Delete as the icon of a row, last. A block the kernel does not
	// read has no Edit and no menu - Rename stands in its row, named for the block. The dialogs the menu opens take its button as their opener, which gives the focus back to it
	const actionsOf = function( row, tile = false ) {

		const buttons = [];
		let opener = null;

		if( readable( row ) === true ) {

			const items = [
				{ label : word('blocks/details'), onClick : function() { detailsDialog( row, menu.button ) } },
				{ label : word('pool/copy/title'), onClick : function() { toPool( row ) } },
				{ label : word('blocks/rename'), onClick : function() { renameDialog( row, menu.button ) } },
			];

			// A tile has no switch: its menu says what a press does. The table has the switch in its row
			if( tile === true )
				items.splice( 2, 0, { label : word( row.unlisted === true ? 'blocks/forms/show' : 'blocks/forms/hide' ), onClick : function() { unlistBlock( row, row.unlisted !== true ) } } );

			const menu = Nino.adminUi.menuButton( { label : Nino.adminUi.text('/_admin/common/table/more'), small : true, items : items } );

			const edit = Nino.adminUi.iconButton( 'pencil', word('blocks/edit'), function() { openVariants( row.key, { focus : true } ) }, { small : true, id : 'theme-lab-block-edit-'+ row.key } );

			// The row has a menu beside the button: the label names the block, the title is the word
			edit.setAttribute( 'aria-label', word( 'blocks/edit/of', row.name ) );
			buttons.push( edit, menu.el );
		}
		else {

			opener = button( word('blocks/rename'), function() { renameDialog( row, opener ) }, 'theme-lab-block-rename-'+ row.key, word( 'blocks/rename/of', row.name ) );
			buttons.push( opener );
		}

		const remove = Nino.adminUi.iconButton( 'trash-2', word('blocks/remove'), function() { removeBlock( row ) }, { small : true, danger : true, id : 'theme-lab-block-remove-'+ row.key } );

		// A delete button of a row with a menu has the word; the one of a row that has none names the block
		if( opener !== null )
			remove.setAttribute( 'aria-label', word( 'blocks/remove/of', row.name ) );

		buttons.push( remove );

		return buttons;
	};

	// The tile of a block of the pages: the picture of its standard form, the name, its key and kind - and the forms it has, as a badge - and the buttons of its row. A press on the picture opens its forms, as a press on the
	// row does. A block the kernel does not read has the sentence that says why in the place of the picture, and the buttons of its row: Rename and Delete
	const blockTile = function( row, item ) {

		const forms = formsOfEntry( row );
		const form = forms.find( function( one ) { return one.standard === true } ) ?? forms[0];
		const shown = pictureOfForm( row, form );
		const count = readable( row ) === true ? forms.length : 0;

		panel().tile( B.lab, item, {
			side		: 'page',
			title		: row.name,
			lines		: [ row.kind !== '' ? row.key+ ' · '+ row.kind : row.key, row.hides.length > 0 ? word( 'blocks/hides', hidesText( row ) ) : '' ],
			badges	: ( count > 0 ? [ { text : word( count === 1 ? 'pool/forms/one' : 'pool/forms', count ) } ] : [] ).concat( row.unlisted === true ? [ { text : word('pool/form/hidden'), className : 'theme-lab-pool-hidden' } ] : [] ),
			buttons	: [ Nino.adminUi.rowActionsMenu( actionsOf( row, true ), 3 ) ],
			note		: shown.note,
			image		: shown.image,
			onOpen	: readable( row ) === true ? function() { openVariants( row.key, { focus : true } ) } : null,
			openId	: 'theme-lab-block-variants-'+ row.key,
			name		: word( 'blocks/open/of', row.name ),
		} );
	};

	const draw = function() {

		// The blocks of the pages, in the order the answer has them. A header and a footer are the rows of the area Header & footer; a block the kernel does not read has no place the website shows it in
		// and stays here, with the sentence that says why (measured: the answer gives it the side page)
		const blocks = ( Array.isArray( B.lab.data.blocks ) === true ? B.lab.data.blocks : [] ).filter( function( entry ) { return framed( entry.side ) === false } );

		B.body.innerHTML = '';
		B.main = el( 'div', 'theme-lab-blocks-main' );
		B.sub = el( 'div', 'theme-lab-blocks-view' );
		B.sub.hidden = true;
		B.level = null;
		B.body.appendChild( B.main );
		B.body.appendChild( B.sub );

		if( B.lab.data.blockMeta?.shell === false )
			B.main.appendChild( Nino.adminUi.notice( word('blocks/no-shell'), { kind : 'info' } ) );

		// New block in the bar opens the dialog that makes one, and is there only where the website has a page to show it on
		B.lab.onLead( 'make', function() { makeDialog() }, 'blocks' );

		// Import in the bar opens the pool over the lab; the pool is given the lab and reads nothing until it is opened. Over the forms of a block the window offers the forms of the blocks of that key alone, from
		// every source: the key is the one of the block that is open when the button is pressed
		if( typeof panel().pool === 'object' ) {

			panel().pool.attach( B.lab );
			B.lab.onLead( 'import', function() {
				panel().pool.open( B.lab.lead('import'), function( imported ) {

					// A block that was imported is in the table: the lab is read anew, and the focus is on the button that opened the window
					if( imported === true ) {
						B.focus = 'theme-lab-bar-import';
						panel().reload();
					}
				}, B.variants !== '' ? { scope : 'page', block : B.variants } : { scope : 'page' } );
			}, 'blocks' );
		}

		const mount = el( 'div', 'theme-lab-blocks-table' );

		B.main.appendChild( mount );

		B.table = Nino.adminUi.directory( {
			mount		: mount,
			rows		: blocks.map( function( entry ) { return Object.assign( {}, entry, { kind : kindOf( entry ), variantsText : variantsOf( entry ), usedText : usedOfBlock( entry ) } ) } ),
			rowKey	: 'key',
			columns	: [
				{ key : 'name', label : word('blocks/col/name'), primary : true, render : nameCell },
				{ key : 'key', label : word('blocks/col/slug'), render : slugCell },
				{ key : 'kind', label : word('blocks/col/kind') },
				{ key : 'variantsText', label : word('blocks/col/variants'), sortable : false },
				{ key : 'unlisted', label : word('blocks/col/unlisted'), sortable : false, render : unlistedCell },
				{ key : 'usedText', label : word('blocks/col/used'), cell : 'clamp', sortable : false },
			],
			labels	: { search : word('blocks/search'), empty : word('blocks/none'), noMatch : word('blocks/nomatch') },
			// The categories of the blocks of the pages narrow the table
			category	: {
				id			: 'theme-lab-blocks-category',
				label		: word('blocks/categories/label'),
				value		: '',
				options	: [ { value : '', label : word('blocks/categories/all') } ].concat( categories().map( function( category ) { return { value : category, label : categoryText( category ) } } ) ),
				match		: function( row, value ) { return value === '' || row.category === value },
			},
			// The short name, the names in each language and the labels of the forms are read by the search besides what the cells say
			searchText	: searchTextOf,
			views				: panel().views( 'theme-lab-blocks', blockTile ),
			actions			: actionsOf,
			// Edit, the menu and Delete stand in view: with two the kernel would put Delete behind the menu
			actionsInline	: 3,
			state				: B.held,
			onState			: function( state ) { B.held = state },
			onOpen			: function( row ) {

				if( readable( row ) === true )
					openVariants( row.key, { focus : true } );
			},
		} );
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

		return categories().map( function( category ) { return { value : category, label : categoryText( category ) } } );
	};

	// A block is made from a name and a kind: a category of a page in Blocks. In the list of a place the kind is the place - the side and the category of a header or a footer are its name - and the dialog has no choice of it
	const makeDialog = function( place = '' ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const fixed = place !== '';

		Nino.adminUi.formDialog( {
			title		: word( fixed === true ? 'frames/make/'+ place : 'blocks/make/title' ),
			message	: word('blocks/make/message'),
			submit	: word( fixed === true ? 'frames/make/'+ place : 'blocks/make/submit' ),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: B.lab.lead('make'),
			fields	: [ { key : 'name', type : 'text', label : word('blocks/make/name'), required : true, maxLength : limits().name } ].concat( fixed === true ? [] : [ { key : 'kind', type : 'select', label : word('blocks/make/kind'), required : true, options : kindOptions(), value : 'content' } ] ),
			onSubmit	: function( values, ctl ) {

				const kind = fixed === true ? place : values.kind;

				const send = function( over ) {

					B.lab.call( 'block-make', { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, name : values.name, side : fixed === true ? place : 'page', category : kind, over : over === true }, function( status, response ) {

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

	// The details of a block: its names and descriptions in each language and, for a block of a page, its category. With `only` the dialog asks for the names alone - the rename of a block that has one form, whose
	// name is what its row is called by - and keeps the descriptions as they are
	const detailsDialog = function( entry, opener, only = false ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const locales = Array.isArray( B.lab.data.locales ) === true && B.lab.data.locales.length > 0 ? B.lab.data.locales : [ Nino.admin.workLocale.current ];
		const beside = framed( entry.side );
		const names = { key : 'names', type : 'locales', label : word('blocks/make/name'), locales : locales, work : Nino.admin.workLocale.current, values : entry.names, required : true, maxLength : limits().name };

		Nino.adminUi.formDialog( {
			title		: only === true ? word( 'blocks/variants/rename/title', entry.name ) : word( 'blocks/details/title', entry.name ),
			submit	: only === true ? word('blocks/variants/rename/submit') : word('blocks/details/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: opener,
			fields	: only === true ? [ names ] : [
				names,
				{ key : 'descriptions', type : 'locales', label : word('blocks/details/description'), locales : locales, work : Nino.admin.workLocale.current, values : entry.descriptions, maxLength : limits().description, multiline : true },
			].concat( beside === true ? [] : [ { key : 'category', type : 'select', label : word('blocks/details/category'), required : true, options : categories().map( function( category ) { return { value : category, label : categoryText( category ) } } ), value : entry.category } ] ),
			onSubmit	: function( values, ctl ) {

				const details = { names : values.names, descriptions : only === true ? entry.descriptions : values.descriptions };

				if( beside === false && only === false )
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

	const renameDialog = function( entry, opener ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		Nino.adminUi.formDialog( {
			title		: word( 'blocks/rename/title', entry.key ),
			message	: word('blocks/rename/message'),
			submit	: word('blocks/rename/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: opener,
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
	const makeVariantDialog = function( entry, opener = dc.getElementById( 'theme-lab-variant-make-'+ entry.key ) ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const forms = Array.isArray( entry.forms ) === true ? entry.forms : [];
		// Where to begin: '-' is an empty template and '+' is block.tpl; any other value is the name of a variant, whose names are letters, digits and hyphens that begin with a letter
		const fields = [ { key : 'label', type : 'text', label : word('blocks/variants/make/label'), required : true, maxLength : limits().name } ];

		// The first variant gives block.tpl the label it is offered under; block.tpl is a template to begin with like the others, under the base form until it has a label
		if( forms.length === 0 )
			fields.push( { key : 'form', type : 'text', label : word('blocks/variants/make/form'), hint : word('blocks/variants/make/form/hint'), required : true, maxLength : limits().name } );

		const starts = forms.length === 0 ? [ { value : '+', label : word( 'blocks/variants/make/copy', word('blocks/forms/base') ) } ] : forms.filter( function( form ) { return form.missing.length === 0 } ).map( function( form ) { return { value : form.name === '' ? '+' : form.name, label : word( 'blocks/variants/make/copy', formName( form ) ) } } );

		fields.push( { key : 'from', type : 'select', label : word('blocks/variants/make/from'), required : true, value : '-', options : [ { value : '-', label : word('blocks/variants/make/empty') } ].concat( starts ) } );

		Nino.adminUi.formDialog( {
			title		: word('blocks/variants/make/title'),
			message	: word('blocks/variants/make/message'),
			submit	: word('blocks/variants/make/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: opener,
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
		const name = nameOf( form );
		const id = formId( entry, form );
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
						B.focus = 'theme-lab-variant-edit-'+ entry.key+ ( response.variant === '' ? '' : '-'+ response.variant );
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

	// A form is made the standard form: it is put in where a person makes no choice, and a form that was hidden is shown with it. block.tpl is the form named ''. Soft, on the stamp the screen read.
	// Of a block of the header or the footer it is also the one the website shows: theme.json names the block in the same write. Where the website shows a template of the project's own, that is
	// replaced, and the question says so before - it asks anew where the template became the project's while the screen was open
	const standardForm = function( entry, form ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const side = frameOf( entry ) === null ? '' : entry.side;

		const send = function( adopt ) {

			const body = { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, variant : form.name };

			// The word of the one who asked, said only where the question was answered
			if( adopt === true )
				body.adopt = true;

			B.lab.call( 'variant-standard', body, function( status, response ) {

				if( status === 200 ) {

					if( response.backup !== undefined && response.backup !== '' )
						Nino.adminUi.say( word( 'blocks/frames/taken/'+ side, nameOf( form ), response.backup ) );
					else
						Nino.adminUi.say( side === '' ? word( 'blocks/forms/standard/done', nameOf( form ) ) : word( 'blocks/forms/standard/done/'+ side, nameOf( form ) ) );

					B.focus = 'theme-lab-variant-edit-'+ formId( entry, form );
					panel().reload();
					return;
				}

				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
					B.lab.moved();
					return;
				}

				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_block_frame_foreign' ) {
					takeQuestion( entry, form, side, send );
					return;
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ), { kind : 'error' } );
			} );
		};

		if( side !== '' && frameOf( entry ).foreign === true ) {
			takeQuestion( entry, form, side, send );
			return;
		}

		send( false );
	};

	// The question before the header or the footer that the project wrote is replaced by a form of a block: the replacement cannot be undone but by the backup that is made first. No tick for the maintenance
	// mode: a backup that is made in the mode would hold the mode
	const takeQuestion = function( entry, form, side, send ) {

		const tools = hardTools();
		const title = word( 'blocks/frames/take/title/'+ side );
		const message = word( 'blocks/frames/take/message/'+ side, entry.name+ ' · '+ formName( form ) );

		if( tools !== null ) {
			tools.dialog( { title : title, message : message, notes : [], design : false, mode : { may : false }, onYes : function() { send( true ) } } );
			return;
		}

		Nino.adminUi.confirm( 'destructive', { title : title, message : message, yes : title, no : Nino.content.getText('/_admin/common/label/cancel'), onChoose : function( yes ) { if( yes === true ) send( true ) } } );
	};

	// The switch Hidden of a form was pressed - or Hide in the menu of its tile, which has no switch (input is null): the form is left out of the choice in "Pages", or offered. The switch stands as the server answered:
	// a refusal puts it back. Soft, on the stamp the screen read
	const concealForm = function( entry, form, hide, input = null ) {

		if( B.lab.isDirty() === true ) {
			revert( input, hide, true );
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		B.lab.call( 'variant-hidden', { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, variant : form.name, hidden : hide }, function( status, response ) {

			if( status === 200 ) {
				Nino.adminUi.say( word( hide === true ? 'blocks/forms/hidden/done' : 'blocks/forms/hidden/undone', nameOf( form ) ) );
				B.focus = 'hidden:'+ formId( entry, form );
				panel().reload();
				return;
			}

			revert();

			if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
				B.lab.moved();
				return;
			}

			Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ), { kind : 'error' } );
		} );
	};

	// The switch Hidden of a block was pressed - or Hide in the menu of its tile, which has no switch (input is null): the block is left out of the choice in "Pages", or offered. A block that pages use is hidden
	// without a question: the pages keep it. The switch stands as the server answered: a refusal puts it back. Soft, on the stamp the screen read
	const unlistBlock = function( entry, hide, input = null ) {

		if( B.lab.isDirty() === true ) {
			revert( input, hide, true );
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		B.lab.call( 'block-unlisted', { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, unlisted : hide }, function( status, response ) {

			if( status === 200 ) {
				Nino.adminUi.say( word( hide === true ? 'blocks/unlisted/done' : 'blocks/unlisted/undone', entry.name ) );
				B.focus = input !== null ? 'unlisted:'+ entry.key : 'menu:'+ entry.key;
				panel().reload();
				return;
			}

			revert();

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
		const name = nameOf( form );
		// The standard form that goes leaves block.tpl as the standard form
		const note = form.standard === true ? ' '+ word('blocks/variants/remove/standard') : '';

		const send = function( ticks ) {

			B.lab.call( 'variant-remove', { stamp : B.lab.stamp(), locale : Nino.admin.workLocale.current, key : entry.key, variant : form.name, hard : hard === true, maintenance : ticks.maintenance === true }, function( status, response ) {

				if( response !== null && typeof response === 'object' && tools !== null )
					tools.tell( response.mode );

				if( status === 200 ) {
					Nino.adminUi.say( response.hard === true ? word( 'blocks/variants/removed/hard', form.name ) : word( 'blocks/variants/removed', form.name ) );
					B.focus = B.place !== '' ? 'place' : 'theme-lab-variant-make-'+ entry.key;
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
				message	: word( 'blocks/variants/remove/message', name, entry.key )+ note,
				yes			: word('blocks/variants/remove/yes'),
				no			: Nino.content.getText('/_admin/common/label/cancel'),
				onChoose	: function( yes ) { if( yes === true ) send( {} ) },
			} );

			return;
		}

		const message = ( used === null ? word( 'blocks/variants/remove/unknown', name ) : word( count === 1 ? 'blocks/variants/remove/used/one' : 'blocks/variants/remove/used', name, count, namesOf( used ) ) )+ note;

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
		// The block that theme.json names as the header or the footer: a hard change, as the website has none after it - or keeps the template of its own, where it shows one
		const named = frameOf( entry )?.block === entry.key;
		const hard = used === null || count > 0 || named === true;
		const tools = hardTools();
		// The block that the website shows as its header or footer: the website has none after it
		const site = siteBlock( entry ) === true ? word( 'blocks/remove/site/'+ entry.side ) : '';

		const send = function( ticks ) {

			B.lab.call( 'block-remove', { stamp : B.lab.stamp(), key : entry.key, hard : hard === true, maintenance : ticks.maintenance === true }, function( status, response ) {

				if( response !== null && typeof response === 'object' && tools !== null )
					tools.tell( response.mode );

				if( status === 200 ) {
					Nino.adminUi.say( response.hard === true ? word( 'blocks/removed/hard', entry.key ) : word( 'blocks/removed', entry.key ) );
					B.focus = B.place !== '' ? 'place' : 'search';
					panel().reload();
					return;
				}

				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
					B.lab.moved();
					return;
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/block' ), { kind : 'error' } );

				// A block that is named after all, or a change that was refused after it began: the screen is read anew
				if( response !== null && typeof response === 'object' && ( response.code === 'theme-lab_block_used' || response.code === 'theme-lab_block_frame' || response.state !== undefined ) )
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

		// No template names a block that only theme.json does: the question says what the website has afterwards, and does not count nought templates
		const only = used !== null && count === 0;
		const message = only === true ? ( site === '' ? word( 'blocks/remove/frame/own', entry.key ) : site+ ' '+ word('blocks/remove/frame/backup') )
			: ( used === null ? word( 'blocks/remove/unknown', entry.key ) : word( count === 1 ? 'blocks/remove/used/one' : 'blocks/remove/used', entry.key, count, namesOf( used ) ) )+ ( site === '' ? '' : ' '+ site );

		if( tools !== null ) {

			tools.dialog( { title : word('blocks/remove/title'), message : message, notes : [ word('blocks/remove/pages') ], design : false, mode : B.lab.data.mode ?? { may : false }, onYes : send } );
			return;
		}

		Nino.adminUi.confirm( 'destructive', { title : word('blocks/remove/title'), message : message+ ' '+ word('blocks/remove/pages'), yes : word('blocks/remove/yes'), no : Nino.content.getText('/_admin/common/label/cancel'), onChoose : function( yes ) { if( yes === true ) send( {} ) } } );
	};

	// --- the area Header & footer ------------------------------------------------------------------------------------

	// The blocks of a place in the order the website has them: the kernel's, by rank and then by key, which is the order of the answer
	const blocksOf = function( place ) {
		return ( Array.isArray( B.lab.data.blocks ) === true ? B.lab.data.blocks : [] ).filter( function( entry ) { return entry.side === place && readable( entry ) === true } );
	};

	// The id of the row of a form in the list of its place: the key of the block, and for a variant the key and the name - a key has no slash
	const rowIdOf = function( entry, form ) {
		return form.name === PLAIN ? entry.key : entry.key+ '/'+ form.name;
	};

	// What a form is called in the list of its place: the name of the block and the form - a block with one form is called by its name alone
	const placeName = function( entry, form, count ) {
		return count === 1 ? entry.name : word( 'pool/tile/title', entry.name, formName( form ) );
	};

	// The rows of the list of a place: a row for each form of each block, the forms of a block together and in the order of block.json
	const placeRows = function( place ) {

		const rows = [];

		blocksOf( place ).forEach( function( entry ) {

			const forms = formsOfEntry( entry );

			forms.forEach( function( form, index ) {

				rows.push( Object.assign( {}, form, {
					id			: rowIdOf( entry, form ),
					blockKey	: entry.key,
					fid			: formId( entry, form ),
					index		: index,
					count		: forms.length,
					text		: placeName( entry, form, forms.length ),
					usedText	: formUsedText( entry.key, form.name ),
					// The search reads the short name of the block, the names in each language and what the form is called in each
					search		: [ entry.key, form.name ].concat( Object.values( entry.names ?? {} ) ).concat( [ form.label ] ).concat( Object.values( form.labels ?? {} ) ).join(' '),
				} ) );
			} );
		} );

		return rows;
	};

	// The number of forms the blocks of a place have together: what the tile of the place says
	const formsIn = function( place ) {
		return blocksOf( place ).reduce( function( sum, entry ) { return sum + formsOfEntry( entry ).length }, 0 );
	};

	// The cell of the name of a form in the list of a place: the label as a button that opens its sheet and under it the short name of the block and the word of the form
	const placeCell = function( entry, row ) {

		const cell = el( 'span', 'theme-lab-block-form-name' );

		if( row.missing.length === 0 )
			cell.appendChild( Nino.adminUi.button( row.text, function() { edit( entry.key, row.name ) }, { kind : 'link', id : 'theme-lab-variant-edit-'+ row.fid } ) );
		else
			cell.appendChild( el( 'strong', 'theme-lab-block-form-label', row.text ) );

		cell.appendChild( el( 'code', 'theme-lab-block-form-key', entry.key+ ( row.count > 1 ? ' · '+ ( row.name === PLAIN ? word('blocks/forms/base') : row.name ) : '' ) ) );

		if( row.missing.length > 0 )
			cell.appendChild( el( 'span', 'theme-lab-block-form-state', word( 'blocks/variants/off', row.missing.join(', ') ) ) );

		return cell;
	};

	// The cell of the mark in the list of a place: one mark, Standard of the website, on the one form the website shows; every other form has the button that makes it that
	const placeMark = function( entry, row ) {

		const cell = el( 'span', 'theme-lab-block-form-marks' );

		if( settledOf( entry, row ) === true ) {

			const site = el( 'span', 'nino-admin-badge theme-lab-block-form-site', word('blocks/forms/mark/site') );

			site.setAttribute( 'data-state', 'ok' );
			cell.appendChild( site );
		}
		else
			cell.appendChild( button( word('blocks/forms/standard/set'), function() { standardForm( entry, row ) }, 'theme-lab-variant-standard-'+ row.fid, '' ) );

		return cell;
	};

	// One step in the order of the blocks of a place: the block changes places with its neighbour, and every block of the place gets the rank of its place in the list (soft, on the stamp the screen read)
	const moveBlock = function( entry, place, step, row ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		const order = blocksOf( place ).map( function( one ) { return one.key } );
		const at = order.indexOf( entry.key );

		if( at === -1 || at + step < 0 || at + step >= order.length )
			return;

		order.splice( at + step, 0, order.splice( at, 1 )[0] );

		B.lab.call( 'block-order', { stamp : B.lab.stamp(), place : place, order : order }, function( status, response ) {

			if( status === 200 ) {
				Nino.adminUi.say( word('frames/ordered') );
				B.focus = 'theme-lab-variant-edit-'+ row.fid;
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

	// The buttons of the row of a form in the list of a place. Up and Down stand in view and move the row: a form changes places with the next form of its block - block.tpl stays the first -, and a form at the
	// edge of its block moves the block as a whole over or under the next block (the header or the footer is a list of blocks, and the forms of a block stand together). A form that cannot move says so: the
	// button is off - block.tpl of a block with variants has nothing under it that it could change places with, and the first variant has nothing over it but block.tpl, the first and the last row of the list are
	// at the end of the list. Edit, Rename, what is of the block - Details, New variant, Copy to the block pool, Rename block - and Delete stand behind More actions (the kernel's rowActionsMenu: three buttons
	// at most in view, with actionsInline 3 the first two); Delete of block.tpl takes the block with all its forms. The names of the buttons are the words of the actions
	const placeButtons = function( entry, row, place ) {

		const id = row.fid;
		const blocks = blocksOf( place );
		const at = blocks.findIndex( function( one ) { return one.key === entry.key } );
		const upBlock = row.index === 0;
		const downBlock = row.index === row.count - 1;
		const buttons = [];

		const up = Nino.adminUi.iconButton( 'arrow-up', word('blocks/variants/up'), function() { upBlock === true ? moveBlock( entry, place, -1, row ) : moveVariant( entry, row.name, -1 ) }, { small : true, id : 'theme-lab-variant-up-'+ id } );
		const down = Nino.adminUi.iconButton( 'arrow-down', word('blocks/variants/down'), function() { downBlock === true ? moveBlock( entry, place, 1, row ) : moveVariant( entry, row.name, 1 ) }, { small : true, id : 'theme-lab-variant-down-'+ id } );

		up.disabled = ( upBlock === false && row.index < 2 ) || ( upBlock === true && at < 1 );
		down.disabled = ( downBlock === false && row.index === 0 ) || ( downBlock === true && at === blocks.length - 1 );
		buttons.push( up, down );

		if( row.missing.length === 0 )
			buttons.push( Nino.adminUi.iconButton( 'pencil', word('blocks/variants/edit'), function() { edit( entry.key, row.name ) }, { small : true, id : 'theme-lab-variant-pencil-'+ id } ) );

		// A block with one form has no label to change: what its row is called by is the name of the block
		buttons.push( button( word('blocks/variants/rename'), function() { row.count === 1 ? detailsDialog( entry, dc.getElementById( 'theme-lab-variant-rename-'+ id ), true ) : renameVariantDialog( entry, row ) }, 'theme-lab-variant-rename-'+ id, '' ) );
		buttons.push( button( word('blocks/details'), function() { detailsDialog( entry, dc.getElementById( 'theme-lab-place-details-'+ id ) ) }, 'theme-lab-place-details-'+ id, '' ) );

		if( row.count - 1 <= MOST )
			buttons.push( button( word('blocks/variants/make'), function() { makeVariantDialog( entry, dc.getElementById( 'theme-lab-variant-make-'+ id ) ) }, 'theme-lab-variant-make-'+ id, '' ) );

		buttons.push( button( word('pool/copy/title'), function() { toPool( entry, rowIdOf( entry, row ) ) }, 'theme-lab-block-pool-'+ id, '' ) );
		buttons.push( button( word('frames/menu/block-rename'), function() { renameDialog( entry, dc.getElementById( 'theme-lab-block-rename-'+ id ) ) }, 'theme-lab-block-rename-'+ id, '' ) );

		// block.tpl takes the block with all its forms, any other form is a variant of it: the icon is the trash either way, the word of the first says what goes
		if( row.name === PLAIN )
			buttons.push( Nino.adminUi.iconButton( 'trash-2', word( row.count === 1 ? 'blocks/remove' : 'frames/menu/block-remove' ), function() { removeBlock( entry ) }, { small : true, danger : true, id : 'theme-lab-block-remove-'+ id } ) );
		else
			buttons.push( Nino.adminUi.iconButton( 'trash-2', word('blocks/variants/remove'), function() { removeVariant( entry, row ) }, { small : true, danger : true, id : 'theme-lab-variant-remove-'+ id } ) );

		return buttons;
	};

	// The list of a place: the sentence of what the website shows there where that is no form of the theme, and a table with a row for each form of each block of the place, in the order the website has
	// them. The cells and the dialogs are those of the list of the forms of a block (formsOf()); a row opens the sheet of its form. What the hand left in the search stays while the lab is read anew
	const listOf = function( place ) {

		const box = el( 'div', 'theme-lab-frames-place' );
		const frame = B.lab.data.frames?.[place];
		const rows = placeRows( place );

		// The notice that the website has no page to show a block on stands once, over the tiles and the list (drawFrames()): both are in its element

		// "Set as standard" on a form replaces the header or the footer the project has of its own: the sentence stands over the list that has the button
		if( frame?.foreign === true )
			box.appendChild( Nino.adminUi.notice( word( 'blocks/frames/foreign/'+ place ), { kind : 'info' } ) );
		else if( rows.length > 0 && frame !== undefined && frame !== null && ( frame.block === '' || frame.found === false ) )
			box.appendChild( Nino.adminUi.notice( word( 'blocks/frames/none/'+ place ), { kind : 'info' } ) );

		const mount = el( 'div', 'theme-lab-frames-table' );

		box.appendChild( mount );

		B.ptable = Nino.adminUi.directory( {
			mount		: mount,
			rows		: rows,
			rowKey	: 'id',
			columns	: [
				{ key : 'text', label : word('blocks/forms/col/name'), primary : true, sortable : false, render : function( value, row ) { return placeCell( entryOf( row.blockKey ), row ) } },
				{ key : 'standard', label : word('blocks/forms/col/mark'), sortable : false, render : function( value, row ) { return placeMark( entryOf( row.blockKey ), row ) } },
				{ key : 'concealed', label : word('blocks/forms/col/hidden'), sortable : false, render : function( value, row ) { return concealCell( entryOf( row.blockKey ), row ) } },
				{ key : 'usedText', label : word('blocks/col/used'), sortable : false, cell : 'clamp' },
			],
			labels	: { search : word('frames/search'), empty : word( 'frames/empty/'+ place ), noMatch : word('frames/nomatch') },
			searchText	: function( row ) { return row.search },
			views				: panel().views( 'theme-lab-frames-'+ place, function( row, item ) {

				const entry = entryOf( row.blockKey );

				formTile( entry, row, item, {
					side		: place,
					line		: entry.key+ ( row.count > 1 ? ' · '+ ( row.name === PLAIN ? word('blocks/forms/base') : row.name ) : '' ),
					badges	: settledOf( entry, row ) === true ? [ { text : word('blocks/forms/mark/site'), state : 'ok' } ] : [],
					buttons	: placeButtons( entry, row, place ),
				} );
			} ),
			actions			: function( row ) { return placeButtons( entryOf( row.blockKey ), row, place ) },
			actionsInline	: 3,
			state				: B.pheld[place],
			onState			: function( state ) { B.pheld[place] = state },
			onOpen			: function( row ) {

				if( row.missing.length === 0 )
					edit( row.blockKey, row.name );
			},
		} );

		return box;
	};

	// The bar of the lab in the area Header & footer: Import from pool and New header (New footer) stand in it where the list of a place is in view, and are gone from the tiles
	const frameBar = function() {

		if( B.shown === false )
			return;

		const inList = B.plevel !== null;
		const button = B.lab.lead('import');
		const make = B.lab.lead('make');

		if( button !== null )
			button.hidden = inList === false;

		if( make !== null ) {

			make.hidden = inList === false;

			if( inList === true )
				make.textContent = word( 'frames/new/'+ B.placed );
		}
	};

	/**
	 *	The list of a place is a level of its own under the area: the context bar says the way back to Header & footer and the name of the place, and the tiles are not in view. The address names it
	 *	(#theme-lab/frames/header), and it is held in B, so that it is back after the lab is read anew and after the sheet of a form is left
	 *
	 *	@param		{string}		place					header or footer
	 *	@param		{Object}		[options]				{ focus } - focus puts the focus on the name, where the hand opened the list
	 *
	 *	@return		{void}
	 */
	const openPlace = function( place, options = {} ) {

		B.place = place;

		// The list stands: it is drawn once for each reading of the lab and for each place
		if( B.plevel !== null && B.placed === place )
			return;

		if( B.plevel !== null ) {
			B.plevel.leave();
			B.plevel = null;
		}

		B.placed = place;
		B.list.innerHTML = '';
		B.list.appendChild( listOf( place ) );
		B.tiles.hidden = true;
		B.list.hidden = false;

		const where = router();

		B.plevel = B.lab.under( {
			title	: word( 'blocks/side/'+ place+ '/one' ),
			back	: {
				to			: word('area/frames'),
				href		: where === null ? undefined : where.href( 'theme-lab', [ 'frames' ] ),
				onClick	: function() { leavePlace( { focus : true } ) },
			},
			focus	: options.focus === true,
		} );

		frameBar();
	};

	/**
	 *	The tiles are back in view and the list of the place is gone; the address is the area's. The focus goes to the tile of the place that was left, where the hand came back
	 *
	 *	@param		{Object}		[options]				{ focus }
	 *
	 *	@return		{void}
	 */
	const closePlace = function( options = {} ) {

		const place = B.place;

		B.place = '';

		if( B.plevel !== null ) {
			B.plevel.leave();
			B.plevel = null;
		}

		B.ptable = null;
		B.placed = '';

		if( B.tiles === null || B.list === null )
			return;

		B.list.innerHTML = '';
		B.list.hidden = true;
		B.tiles.hidden = false;
		frameBar();

		// The pictures of the tiles were not asked for while the list was in view
		if( B.shown === true )
			askPictures();

		if( options.focus === true && place !== '' )
			focusAt( 'theme-lab-frames-open-'+ place );
	};

	// The hand went back to the tiles: the address says so as well
	const leavePlace = function( options = {} ) {

		closePlace( options );
		Nino.admin.router.go( 'theme-lab', [ 'frames' ] );
	};

	// A picture the server could not make or says why it has none: the tile says it in the place of the picture
	const noteOf = function( box, text ) {

		box.innerHTML = '';
		box.classList.add('theme-lab-frames-picture--note');
		box.appendChild( el( 'span', 'theme-lab-frames-note', text ) );
	};

	// The frame of a tile, once there is an address for it: a picture and no page, with no right at all
	const pictureFrame = function( box, held, place ) {

		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';
		const frame = el( 'iframe', 'theme-lab-frames-frame' );

		frame.setAttribute( 'sandbox', '' );
		frame.setAttribute( 'loading', 'lazy' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'src', dir+ held.address+ ( held.address.indexOf('?') === -1 ? '?' : '&' )+ held.query );
		box.appendChild( frame );
		Nino.adminUi.scaleFrame( frame, box, SIZES[place].width, SIZES[place].height );
	};

	// The picture of a tile: the form of the block the website shows, on a page of the website in the stylesheet of the working theme as it is stored (theme-lab/pool-tile of the working theme). It is asked
	// for once the area is shown, as the tiles of the windows of the pools are (draft() of admin-pool.js): the server keeps the newest 192 drafts for the two windows and these two pictures, one ledger holds the
	// order they were asked for in, and a picture whose draft may be gone by the time its frame loads - after a window paged through its tiles - is asked for with the token the ledger holds, which makes a new
	// draft where the old one was dropped. The draft is a snapshot of the stored theme, so the stamp of the theme is part of the key: a theme that was saved since - a block edited in the editor - is another picture and
	// is asked for with no token, where the key of a draft that is only to be renewed stays the same. A box that has its picture, or whose request is out, is not asked for a second time
	const askPicture = function( place, box ) {

		const frame = B.lab.data.frames?.[place];
		const locale = Nino.admin.workLocale.current;

		if( box.querySelector('iframe') !== null || box.dataset.asked === 'true' || typeof panel().draft !== 'function' )
			return;

		box.dataset.asked = 'true';

		panel().draft( B.lab, { key : [ 'working', 'working', frame.block, frame.form, locale, B.lab.stamp() ].join('|'), action : 'pool-tile', payload : function( token ) { return { kind : 'working', key : 'working', block : frame.block, variant : frame.form, locale : locale, token : token } } }, box, 1, function( boxes, held, response ) {

			boxes.forEach( function( one ) {

				if( one.isConnected === false )
					return;

				if( held === null && response === null ) {
					noteOf( one, word('pool/tile/failed') );
					return;
				}

				// The form needs a feature that is off, or the kernel does not read the block: the picture says it
				if( held === null ) {
					noteOf( one, word( response.state === 'off' ? 'pool/tile/off' : 'pool/tile/refused' ) );
					return;
				}

				pictureFrame( one, held, place );
			} );
		} );
	};

	// What a tile shows: the block and the form the website shows - none where the theme names no block for the place or has not the block, and not the theme's where the website shows a template of its own
	const tileState = function( place ) {

		const frame = B.lab.data.frames?.[place] ?? { block : '', found : false, form : '', foreign : false };

		if( frame.foreign === true )
			return { note : word( 'frames/tile/foreign/'+ place ), line : '' };

		const entry = frame.block !== '' && frame.found === true ? entryOf( frame.block ) : undefined;

		if( entry === undefined || readable( entry ) === false )
			return { note : word( 'frames/tile/none/'+ place ), line : '' };

		const forms = formsOfEntry( entry );
		const form = forms.find( function( one ) { return one.name === frame.form } ) ?? forms[0];

		return { note : '', line : placeName( entry, form, forms.length ) };
	};

	// The tile of a place: the picture, and under it the bar with the name of the place, the block and the form the website shows and how many forms the place has. The whole tile is one button that opens the list of the
	// place - it holds no button of its own, a button holds no button - and the picture does not take the press: the button covers the tile and carries the name. Measured in the browser: Tab goes from the tile of the header to the tile
	// of the footer, Enter opens the list, and every control of the area has a name
	const tileOf = function( place ) {

		const item = el( 'li', 'theme-lab-frames-tile' );
		const picture = el( 'div', 'nino-admin-tiles-picture theme-lab-frames-picture' );
		const bar = el( 'div', 'theme-lab-frames-bar' );
		const text = el( 'span', 'theme-lab-frames-text' );
		const state = tileState( place );
		const count = formsIn( place );
		const title = word( 'blocks/side/'+ place+ '/one' );

		item.dataset.place = place;
		picture.dataset.place = place;
		text.appendChild( el( 'strong', 'theme-lab-frames-title', title ) );

		if( state.line !== '' )
			text.appendChild( el( 'span', 'theme-lab-frames-about', state.line ) );

		bar.appendChild( text );
		bar.appendChild( el( 'span', 'nino-admin-badge theme-lab-frames-count', word( count === 1 ? 'pool/forms/one' : 'pool/forms', count ) ) );

		if( state.note !== '' )
			noteOf( picture, state.note );

		item.appendChild( picture );
		item.appendChild( bar );
		item.appendChild( Nino.adminUi.button( '', function() { openPlace( place, { focus : true } ); Nino.admin.router.go( 'theme-lab', [ 'frames', place ] ) }, { id : 'theme-lab-frames-open-'+ place, name : word( 'frames/open/'+ place ), className : 'theme-lab-frames-open' } ) );

		return item;
	};

	// The pictures of the two tiles are asked for: a place that shows nothing has none
	const askPictures = function() {

		if( B.tiles === null )
			return;

		Array.from( B.tiles.querySelectorAll('.theme-lab-frames-picture') ).forEach( function( box ) {

			if( box.classList.contains('theme-lab-frames-picture--note') === false )
				askPicture( box.dataset.place, box );
		} );
	};

	// The area is drawn: the notice that the website has no page to show a block on, the two tiles and, hidden until a tile is pressed, the list of a place
	const drawFrames = function() {

		B.frames.innerHTML = '';
		B.tiles = el( 'ul', 'nino-admin-tiles theme-lab-frames-tiles' );
		B.list = el( 'div', 'theme-lab-frames-view' );
		B.list.hidden = true;
		B.plevel = null;
		B.ptable = null;
		B.placed = '';

		if( B.lab.data.blockMeta?.shell === false )
			B.frames.appendChild( Nino.adminUi.notice( word('blocks/no-shell'), { kind : 'info' } ) );

		PLACES.forEach( function( place ) { B.tiles.appendChild( tileOf( place ) ) } );
		B.frames.appendChild( B.tiles );
		B.frames.appendChild( B.list );

		// New header (New footer) and Import from pool in the bar belong to the list of a place: the pool opens for the blocks of the place alone
		B.lab.onLead( 'make', function() { makeDialog( B.place ) }, 'frames' );

		if( typeof panel().pool === 'object' ) {

			panel().pool.attach( B.lab );
			B.lab.onLead( 'import', function() {

				B.pooled = true;
				panel().pool.open( B.lab.lead('import'), function( imported ) {

					B.pooled = false;

					// A block that was imported is in the list: the lab is read anew, and the focus is on the button that opened the window
					if( imported === true ) {
						B.focus = 'theme-lab-bar-import';
						panel().reload();
					}
				}, { scope : B.place } );
			}, 'frames' );
		}
	};

	/**
	 *	The area Header & footer: two tiles, one for the header and one for the footer, with the form the website shows, and behind each the list of every form of every block of the place
	 *
	 *	@param		{Element}		body
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const renderFrames = function( body, lab ) {

		B.lab = lab;
		B.frames = el( 'div', 'theme-lab-frames-area' );
		body.appendChild( B.frames );

		// The list that is in view is the one the address names: a lab that is read anew at another address - the rail, the sheet of a block of a page - shows the tiles
		const named = router() === null ? { panel : '', parts : [] } : router().current();

		B.place = named.panel === 'theme-lab' && named.parts[0] === 'frames' && PLACES.indexOf( named.parts[1] ) !== -1 ? named.parts[1] : '';
		drawFrames();
	};

	// The area is the one that is shown: the list of the place the address names is in view, or the tiles with their pictures; the bar has the buttons of the list only where a list is in view
	const showFrames = function() {

		if( B.frames === null )
			return;

		B.shown = true;

		if( B.place !== '' )
			openPlace( B.place );
		else {

			if( B.plevel !== null )
				closePlace();

			askPictures();
		}

		frameBar();

		if( B.focus !== '' ) {
			focusAt( B.focus );
			B.focus = '';
		}
	};

	// Another area is the one that is shown: the list is left - the address of the area that is shown is the next one's -, and the bar has none of the buttons of this one
	const hideFrames = function() {

		B.shown = false;

		const button = B.lab === null ? null : B.lab.lead('import');
		const make = B.lab === null ? null : B.lab.lead('make');

		if( button !== null )
			button.hidden = true;

		if( make !== null )
			make.hidden = true;

		if( B.pooled === true && typeof panel().pool === 'object' )
			panel().pool.close();

		if( B.frames !== null && ( B.plevel !== null || B.place !== '' ) )
			closePlace();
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

		const button = B.lab.lead('import');
		const make = B.lab.lead('make');

		if( button !== null )
			button.hidden = false;

		if( make !== null ) {
			make.hidden = B.lab.data.blockMeta?.shell === false;
			make.textContent = word('bar/make');
		}

		if( B.variants !== '' )
			openVariants( B.variants );

		if( B.focus !== '' ) {
			focusAt( B.focus );
			B.focus = '';
		}
	};

	// Another area is the one that is shown: the variants and the pool are left, and the table is what Blocks shows when it is shown the next time
	const hide = function() {

		const button = B.lab === null ? null : B.lab.lead('import');
		const make = B.lab === null ? null : B.lab.lead('make');

		if( button !== null )
			button.hidden = true;

		if( make !== null )
			make.hidden = true;

		if( typeof panel().pool === 'object' )
			panel().pool.close();

		if( B.body !== null && ( B.variants !== '' || B.level !== null ) )
			closeVariants();
	};

	const lab = panel();
	const areas = lab.areas;

	// Between Styles and Details. Details is looked for by its key: a key that is not in the list would put Blocks in front of Styles
	areas.splice( Math.max( 0, areas.findIndex( function( one ) { return one.key === 'details' } ) ), 0, { key : 'blocks', render : render, show : show, hide : hide } );

	// Header & footer stands between Blocks and Details. The key of the area is frames and it is drawn in this file, with the state and the dialogs it shares with Blocks: a script or an identifier of the
	// area named after the words that the guard of the catalogue forbids would fail it (grep of the catalogue for those words stays empty)
	areas.splice( Math.max( 0, areas.findIndex( function( one ) { return one.key === 'details' } ) ), 0, { key : 'frames', render : renderFrames, show : showFrames, hide : hideFrames } );

	// The shell shows the panel by its address: an address that names a block is its sheet, anything else is the lab
	const asked = lab.showCurrent;

	lab.showCurrent = function() {

		if( follow() === true )
			return;

		asked();
	};

	Object.assign( lab, { blocks : { state : B, render : render, renderFrames : renderFrames, follow : follow, adapterOf : adapterOf, tally : tally, usedOf : usedOf, formUsedOf : formUsedOf } } );

} )(window,document);

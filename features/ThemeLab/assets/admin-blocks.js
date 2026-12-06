/**
 *	Nino features
 *	Theme lab / Blocks		The area Blocks of the panel "Theme lab" (see admin.js beside this file): the blocks of the working theme - blocks/<key>/ - listed by their side, made, edited in the
 *												editor of the Builder, renamed and taken away.
 *
 *												The list says for each block its name and key, its category, on how many templates the finder of the Builder finds it (not known where nobody answers, which is not none)
 *												and, where the block has the key of a block of a feature, that it hides that block. A block that the kernel does not read - a project block has its key, or the
 *												folder is no block - is listed with the reason and can be renamed or taken away.
 *
 *												A block is made from a name (which makes the key), a kind - a category of a page, or the header or the footer - and is written soft, on the stamp. A key that only a
 *												block of a feature holds is made over it only after the dialog says that the feature's block is hidden. The editor of the Builder (Nino.admin.builder.editor) works on the
 *												sheet of a block: the two calls of the frame of the site round the block, drawn alone on a page of the lab (the draft is held by the kernel's preview), and saves
 *												through the action block-save, soft. The sheet is the level theme-lab-sheet beside the surface of the lab and carries .builder-hosted; its address is
 *												#theme-lab/blocks/<key>. Renaming a block that a template names is refused. Taking a block away is soft where no template names it, and a hard change - the state first, the
 *												pages named in the dialog, the tick of the maintenance mode (Nino.admin.theme.hard) - where one does or nobody can say. The lab is read anew after each change.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const LEVEL = 'theme-lab-sheet';
	const SIDES = [ 'page', 'header', 'footer' ];

	// What the area holds while it is on screen: the answer the lab was drawn from, the lab's interface and the block whose sheet is open
	const B = { lab : null, body : null, open : '', sheet : null };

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

	const usedText = function( key ) {

		const used = usedOf( key );

		if( used === null )
			return word('blocks/used/unknown');

		const count = tally( used );

		return count === 0 ? word('blocks/used/none') : ( count === 1 ? word( 'blocks/used/one', namesOf( used ) ) : word( 'blocks/used', count, namesOf( used ) ) );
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

	const adapterOf = function( key, response ) {

		const frameBlock = response.side === 'header' || response.side === 'footer';

		return {
			panel			: 'theme-lab',
			level			: LEVEL,
			template	: response.template,
			name			: localized( response.name ),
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
			code			: key,
			// The key and the language every request of the sheet names, and the sentence the preview puts in a column that has nothing in it
			base			: function() { return { key : key, locale : editor().state().locale, hint : word( frameBlock === true ? 'blocks/preview/page' : 'blocks/preview/place' ) } },
			go				: function( parts, options ) { go( parts, options ) },
			href			: function( parts ) { return Nino.admin.router.href( 'theme-lab', parts ) },
			set				: function() { Nino.admin.router.set( 'theme-lab', [ 'blocks', key ] ) },
			show			: function() { Nino.adminUi.showLevel( LEVEL, { focus : false } ) },
			fail			: function( level, status, answer ) { fail( level, status, answer ) },
			back			: function() { return { parts : [ 'blocks' ], name : word('area/blocks'), keep : false, block : false } },
			reload		: function() { openSheet( key ) },
			canon			: canonOf,
			out				: outOf,
			took			: tookFrom,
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

		editor().close();
		B.open = '';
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

		if( named.panel === 'theme-lab' && named.parts[0] === 'blocks' && typeof named.parts[1] === 'string' && named.parts[1] !== '' ) {

			if( B.open !== named.parts[1] )
				openSheet( named.parts[1] );

			return true;
		}

		if( B.open !== '' ) {
			leave();
			return true;
		}

		return false;
	};

	const openSheet = function( key ) {

		const level = dc.getElementById( LEVEL );

		if( level === null )
			return;

		level.classList.add('builder-hosted');
		B.open = '';

		panel().call( 'block-open', { key : key, locale : Nino.admin.workLocale.current }, function( status, response ) {

			if( status !== 200 ) {

				editor().close();
				fail( level, status, response );
				Nino.adminUi.showLevel( LEVEL, { focus : false } );
				return;
			}

			// The language moved while the sheet was on its way: it is asked for anew in the language of the workbench
			if( response.contentLocale !== Nino.admin.workLocale.current ) {
				openSheet( key );
				return;
			}

			level.innerHTML = '';

			if( editor().open( adapterOf( key, response ), response ) === false ) {
				Nino.admin.router.go( 'theme-lab', [ 'blocks' ] );
				follow();
				return;
			}

			B.open = key;
			B.sheet = response;
		} );
	};

	// The block is edited: the address names it, which opens its sheet. A draft of the lab that stands is saved or given up first - the stamp the sheet saves on is the working theme's
	const edit = function( key ) {

		if( B.lab.isDirty() === true ) {
			Nino.adminUi.say( word('blocks/wait'), { kind : 'info' } );
			return;
		}

		Nino.admin.router.go( 'theme-lab', [ 'blocks', key ] );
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

	const button = function( label, press, id, name ) {

		const one = Nino.adminUi.button( label, press, { kind : 'secondary', id : id, className : 'nino-admin-btn--small' } );

		if( name !== '' )
			one.setAttribute( 'aria-label', name );

		return one;
	};

	const rowOf = function( entry ) {

		const row = el( 'li', 'theme-lab-block' );
		const head = el( 'div', 'theme-lab-block-head' );
		const readable = entry.state === 'ok' || entry.state === 'resting';

		row.dataset.key = entry.key;
		head.appendChild( el( 'strong', 'theme-lab-block-name', entry.name ) );
		head.appendChild( el( 'code', 'theme-lab-block-key', entry.key ) );

		if( readable === true )
			head.appendChild( el( 'span', 'theme-lab-block-category', categoryText( entry.category ) ) );

		row.appendChild( head );

		if( readable === true )
			row.appendChild( el( 'p', 'theme-lab-block-used', usedText( entry.key ) ) );

		if( entry.hides.length > 0 )
			row.appendChild( el( 'p', 'theme-lab-block-hides', word( 'blocks/hides', hidesText( entry ) ) ) );

		if( stateText( entry ) !== '' )
			row.appendChild( el( 'p', 'theme-lab-block-state', stateText( entry ) ) );

		const buttons = el( 'div', 'theme-lab-look-buttons' );

		if( readable === true ) {
			buttons.appendChild( button( word('blocks/edit'), function() { edit( entry.key ) }, 'theme-lab-block-edit-'+ entry.key, word( 'blocks/edit/of', entry.name ) ) );
			buttons.appendChild( button( word('blocks/details'), function() { detailsDialog( entry ) }, 'theme-lab-block-details-'+ entry.key, word( 'blocks/details/of', entry.name ) ) );
		}

		buttons.appendChild( button( word('blocks/rename'), function() { renameDialog( entry ) }, 'theme-lab-block-rename-'+ entry.key, word( 'blocks/rename/of', entry.name ) ) );
		buttons.appendChild( button( word('blocks/remove'), function() { removeBlock( entry ) }, 'theme-lab-block-remove-'+ entry.key, word( 'blocks/remove/of', entry.name ) ) );
		row.appendChild( buttons );

		return row;
	};

	const draw = function() {

		const blocks = Array.isArray( B.lab.data.blocks ) === true ? B.lab.data.blocks : [];

		B.body.innerHTML = '';

		if( B.lab.data.blockMeta?.shell === false )
			B.body.appendChild( Nino.adminUi.notice( word('blocks/no-shell'), { kind : 'info' } ) );
		else
			B.body.appendChild( Nino.adminUi.button( word('blocks/make'), function() { makeDialog() }, { kind : 'secondary', id : 'theme-lab-block-make' } ) );

		if( blocks.length === 0 ) {
			B.body.appendChild( Nino.adminUi.emptyState( word('blocks/none') ) );
			return;
		}

		SIDES.forEach( function( side ) {

			const list = blocks.filter( function( entry ) { return entry.side === side } );

			if( list.length === 0 )
				return;

			const group = el( 'div', 'theme-lab-blocks-side' );
			const rows = el( 'ul', 'theme-lab-looks-list theme-lab-blocks' );

			group.dataset.side = side;
			group.appendChild( el( 'h6', 'theme-lab-looks-title', word( 'blocks/side/'+ side ) ) );
			list.forEach( function( entry ) { rows.appendChild( rowOf( entry ) ) } );
			group.appendChild( rows );
			B.body.appendChild( group );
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

	const lab = panel();
	const areas = lab.areas;

	// Between Parts and Theme CSS
	areas.splice( Math.max( 0, areas.findIndex( function( one ) { return one.key === 'css' } ) ), 0, { key : 'blocks', render : render } );

	// The shell shows the panel by its address: an address that names a block is its sheet, anything else is the lab
	const asked = lab.showCurrent;

	lab.showCurrent = function() {

		if( follow() === true )
			return;

		asked();
	};

	Object.assign( lab, { blocks : { state : B, render : render, follow : follow, adapterOf : adapterOf, tally : tally, usedOf : usedOf } } );

} )(window,document);

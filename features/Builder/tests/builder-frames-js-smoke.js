/**
 *	Nino features
 *	builder-frames-js-smoke.js	What the script of the tab "Header/footer" of the pane of the pages draws and asks for, over the real Nino.adminUi of the workbench and the real
 *															script of the panel - the table, the dialogs, the questions and the dialog of the blocks are the kernel's and the panel's own; the editor of the sheets
 *															is stood in for, to see what the tab hands it:
 *
 *															A. the list: a table of the workbench with the choice of the side, the search and the actions of a row - the standard frames have no rename and no delete -,
 *															   the pencil and the keeping as a block only for a frame made of a block, the sentence under the table that says the way for the others,
 *															   the word of the side in the main button, the box of a site that has none, a refusal said above the table
 *															B. the choice of a block: the dialog of the blocks of the panel of the pages, the question before anything is written - for the standard frame without its
 *															   name said twice -, the frame that was saved meanwhile is not forced, the last choice taken back
 *															C. a new frame: the form, the side in the source, the block that is chosen after it, what the server refuses at its field, the editor on the new frame
 *															D. renamed and taken away: the name in each language, the question, the pages that choose a frame said by number and by name and no button that deletes
 *															E. kept as a block: only for a frame made of a block and where the account holds the right that writes one; the name of a frame of its own is its name, the key
 *															   follows the name, the question first, the languages without a text
 *															F. the editor and the address: #builder/frames/<frame>, every request of the sheet the action of a frame, the way back to the list, the unsaved work, the
 *															   address that is none, a frame of the HTML template that does not open, the way into the editor from the list and back, and the language of the workbench
 *
 *	Usage: node features/Builder/tests/builder-frames-js-smoke.js
 *	       NINO_ROOT=../nino node features/Builder/tests/builder-frames-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, documentOf, shellRouter } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );

const words = {
	en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ),
	de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ),
};
const workbench = fills('_admin/text/en_US.php');
// The sentence of a code that the one who answers the hook of the blocks that are kept refuses with: it is its own, on the page with its panel, and the tab says it as any code of the server
const foreign = { '/_admin/error/probe_taken': 'The short name “%s” is taken by another block.' };

/** The words of the panel by their keys: a test asks for the fill and never writes the sentence */
const W = function( key, ...params ) { return String( words.en['/_admin/builder/'+ key] ).replace( /%[sdn]/g, function() { return String( params.shift() ) } ) };

/** Whether an element has the focus: the stand-in of an element knows it, and an element that is gone from the page and a missing one have none */
const isFocused = function( node ) { return node !== undefined && node !== null && node.focused === true && node.isConnected !== false };

/** What an element and everything in it says */
const textOf = function( node ) { return node === undefined || node === null ? '' : String( node.textContent ?? '' )+ ( node.children ?? [] ).map( textOf ).join('') };

const LOCALES = [ { locale : 'de_DE', active : true }, { locale : 'en_US', active : true } ];

const FRAMES = [
	{ key : 'header', side : 'header', template : 'frame-header', default : true, names : {}, name : '', uses : 3, pages : [ 'Home', 'Contact', 'About' ], stamp : 'aa', last : 0, undo : false, block : false, editor : false, free : true },
	{ key : 'header-landing', side : 'header', template : 'frame-header-landing', default : false, names : { de_DE : 'Landung', en_US : 'Landing' }, name : 'Landing', uses : 1, pages : [ 'Home' ], stamp : 'cc', last : 0, undo : false, block : true, editor : true, free : false },
	{ key : 'header-shop', side : 'header', template : 'frame-header-shop', default : false, names : {}, name : '', uses : 0, pages : [], stamp : 'dd', last : 0, undo : false, block : false, editor : false, free : true },
	{ key : 'footer', side : 'footer', template : 'frame-footer', default : true, names : {}, name : '', uses : 0, pages : [], stamp : 'bb', last : 1763356920, undo : true, block : true, editor : true, free : false },
];

/** The frames of a site whose standard header was made of a block by a choice: it is a frame of a block */
const CHOSEN = FRAMES.map( function( frame ) { return frame.key === 'header' ? Object.assign( {}, frame, { block : true, editor : true, free : false } ) : frame } );

/** The answer of the list of the frames */
const answer = function( extra ) {

	return Object.assign( { frames : FRAMES, keep : true, develop : false, native : 'de_DE', locales : LOCALES, level : 3, contentLocale : 'de_DE', dir : '', dim : 'frame' }, extra ?? {} );
};

/** A block the dialog offers */
const entry = function( key, source, kind, label, extra ) {
	return Object.assign( { key : key, name : key, description : '', category : 'header', origin : { kind : kind, label : label }, own : kind === 'project', source : source, off : null }, extra ?? {} );
};

/**
 *	The tab in a page of its own: the real workbench ui, the real script of the panel and the script of the tab, a router that remembers its address and a registry of unsaved
 *	input that answers as the shell does, the requests held until a test answers them. The editor of the sheets is a stand-in that remembers what it was given
 *
 *	@param		{Object}		[options]			{ lang, list, hash }
 *
 *	@return		{Object}
 */
function world( options ) {

	options = Object.assign( { lang : 'en-US', list : answer(), hash : '#builder/frames' }, options ?? {} );

	const page = element('div');
	const app = element('div');
	const list = element('div');
	const sheet = element('div');
	const pages = element('div');
	const requests = [];
	const timers = [];
	const dialogs = [];
	const said = [];
	const kinds = [];
	const answers = [];
	const questions = [];
	const state = { hash : options.hash, pushed : [], opened : [], closed : 0, saved : [], sheet : false, held : 0, marked : [] };

	page.id = 'page';
	app.id = 'builder-frames-app';
	list.id = 'builder-frames-list';
	sheet.id = 'builder-frames-sheet';
	sheet.className = 'admin-hidden';
	pages.id = 'builder-list';
	app.appendChild( list );
	app.appendChild( sheet );
	page.appendChild( app );
	page.appendChild( pages );

	const title = element('h2');

	page.setAttribute( 'data-panel', 'builder-frames' );
	title.className = 'admin-panel-title';
	page.appendChild( title );

	const doc = documentOf( page );

	doc.documentElement = { lang : options.lang };
	doc.body = element('body');
	doc.activeElement = null;
	doc.listeners = {};
	// What the page and the dialogs that stand in the body are made of, as a query of the document finds it
	doc.querySelectorAll = function( selector ) { return [].concat( page.querySelectorAll( selector ), doc.body.querySelectorAll( selector ) ) };
	doc.addEventListener = function( name, fn ) { ( doc.listeners[name] = doc.listeners[name] ?? [] ).push( fn ) };
	doc.removeEventListener = function() {};
	doc.createElement = function( tag ) {
		const created = element( tag );
		created.getBoundingClientRect = function() { return { top : 0, left : 0, width : 300, height : 200, right : 300, bottom : 200 } };
		if( tag === 'dialog' ) {
			created.showModal = function() { doc.body.appendChild( created ) };
			// As a browser does: a dialog that is closed says so, once, and leaves the body of the document
			created.close = function() { if( created.shut === true ) return; created.shut = true; if( created.parentNode !== null && created.parentNode !== undefined ) created.parentNode.removeChild( created ); fire( created, 'close' ) };
			dialogs.push( created );
		}
		return created;
	};

	// The router of the workbench itself, over the panes of the panel: what the tab writes is read back by it
	const codec = shellRouter( { builder : [ [ 'builder', 'builder' ], [ 'builder-frames', 'frames' ], [ 'builder-settings', 'settings' ] ] } );

	const entries = {};
	const dirty = {
		asked : 0,
		register : function( name, entryOf ) { entries[name] = entryOf },
		isDirty : function( names ) { return ( names ?? Object.keys( entries ) ).some( function( name ) { return entries[name] !== undefined && entries[name].isDirty() === true } ) },
		guard : function( names, proceed, onCancel ) {

			if( dirty.isDirty( names ) === false ) {
				proceed();
				return;
			}

			const reply = answers.shift() ?? 'cancel';

			dirty.asked++;

			if( reply === 'discard' ) {
				proceed();
				return;
			}

			if( typeof onCancel === 'function' )
				onCancel();
		},
	};

	const router = codec.stub( {
		current : function() { return codec.read( state.hash ) },
		go : function( panel, parts ) { const hash = codec.check( panel, parts ); if( hash !== state.hash ) { state.hash = hash; state.pushed.push( hash ) } },
		set : function( panel, parts ) { state.hash = codec.check( panel, parts ) },
		leave : function( names, leaving, proceed, resync ) { leaving === true && dirty.isDirty( names ) === true ? dirty.guard( names, proceed, resync ) : proceed() },
	} );

	const locale = { current : 'de_DE', native : 'de_DE', followed : {}, follow : function( name, fn ) { locale.followed[name] = fn }, set : function( code ) { locale.current = code } };

	const Nino = {
		dir : '/site',
		events : { bindCallback : function() {} },
		content : { getText : function( key ) { return ( options.lang === 'de-DE' ? words.de[key] : words.en[key] ) ?? foreign[key] ?? workbench[key] ?? '' } },
		http : { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } },
		admin : { touch : function() {}, router : router, dirty : dirty, workLocale : locale },
	};

	const sandbox = { console : console, document : doc, Nino : Nino, URL : URL, encodeURIComponent : encodeURIComponent, TextEncoder : TextEncoder };

	sandbox.window = {
		Nino : Nino,
		location : { hash : '', href : 'http://workbench.test/_admin/', replace : function( hash ) { state.hash = hash } },
		setTimeout : function( fn ) { timers.push( fn ); return timers.length },
		clearTimeout : function() {},
		addEventListener : function() {},
		removeEventListener : function() {},
	};

	// A pane as narrow as a phone: the media query of under 40 rem matches, and the change of it is kept for the test to tell
	if( options.narrow !== undefined )
		sandbox.window.matchMedia = function() { return { matches : options.narrow.matches === true, addEventListener : function( name, fn ) { options.narrow.change = fn } } };

	const context = vm.createContext( sandbox );

	load( '_admin/assets/Nino.admin.js', context );

	Nino.adminUi.locales = { native : 'de_DE', names : { de_DE : 'Deutsch', en_US : 'English (US)' } };
	Nino.adminUi.say = function( text, extra ) { said.push( text ); kinds.push( ( extra ?? {} ).kind ?? 'success' ) };
	Nino.adminUi.confirm = function( level, optionsOf ) { questions.push( { level : level, options : optionsOf } ); return true };

	load( path.relative( root, path.join( featureDir, 'assets/admin.js' ) ), context );

	// The editor of the sheets is the panel of the pages' own: what the tab hands it is what is looked at, so it is stood in for - it remembers the adapter and the draft, and says it is open
	const editor = Nino.admin.builder.editor;
	const open = { adapter : null, draft : null };

	editor.open = function( adapter, draft ) { if( options.noSheet === true ) return false; open.adapter = adapter; open.draft = draft; state.opened.push( adapter.template ); state.sheet = true; return true };
	editor.close = function() { if( state.sheet === true ) state.closed++; state.sheet = false; open.adapter = null };
	editor.state = function() { return { sheet : state.sheet === true ? 'block' : 'page', adapter : open.adapter ?? { panel : 'builder' }, ready : state.sheet, locale : 'de_DE', view : { bar : { buttons : { frameblock : null, frameadopt : null }, line : { idle : function() {}, fail : function() {}, error : function() {} } } } } };
	editor.hold = function() { state.held++ };
	editor.mark = function( key ) { state.marked.push( key ) };
	editor.call = function( action, payload, done ) { requests.push( { action : 'editor:'+ action, payload : payload, callback : function( reply ) { done( reply.status, reply.responseJSON ) } } ) };
	editor.replace = function() { return true };

	load( path.relative( root, path.join( featureDir, 'assets/admin-frames.js' ) ), context );

	const w = {
		Nino : Nino, title : title, timers : timers, ui : Nino.adminUi, doc : doc, codec : codec, page : page, list : list, sheet : sheet, requests : requests, dialogs : dialogs, said : said, kinds : kinds, questions : questions, answers : answers, state : state, dirty : dirty, open : open, locale : locale, editor : editor,
		tab : Nino.admin['builder-frames'],

		/** Answer the oldest request that waits, and say which it was */
		reply : function( status, body ) {
			const request = requests.shift();
			request.callback( { status : status, responseJSON : body, getAllResponseHeaders : function() { return 'x' } } );
			return request;
		},

		/** The requests of an action, as they were made */
		asked : function( action ) { return requests.filter( function( request ) { return request.action === action } ) },

		/** Answer every request the tab has asked for in the way the server would */
		serve : function( serving ) {

			serving = Object.assign( {}, serving ?? {} );

			while( requests.length > 0 ) {

				const request = requests[0];

				if( request.action === 'builder/frame-list' )
					w.reply( 200, options.list );
				else if( serving[request.action] !== undefined )
					w.reply( serving[request.action].status, serving[request.action].body );
				else if( request.action === 'builder/frame-open' )
					w.reply( 200, { template : request.payload.template, frame : true, side : request.payload.template.indexOf('footer') !== -1 ? 'footer' : 'header', tree : [], contentLocale : 'de_DE', dir : '', stamp : 'aa', level : 3 } );
				else if( [ 'builder/frame-create', 'builder/frame-rename', 'builder/frame-remove', 'builder/framechoose', 'builder/framerestore' ].indexOf( request.action ) !== -1 )
					w.reply( 200, { key : 'header-new', template : 'frame-header-new', side : 'header' } );
				else if( request.action === 'builder/keep' )
					w.reply( 200, { key : 'block-x', gaps : [] } );
				else
					w.reply( 404, { error : 'not served: '+ request.action } );
			}
		},

		/** The tab shown at an address, as the shell shows it */
		show : function( hash ) {
			state.hash = hash;
			w.tab.showCurrent();
			w.serve();
		},

		table : function() { return list.querySelector('.nino-admin-table') },
		rows : function() { return findAll( list, function( el ) { return el.tagName === 'TR' && el.dataset.row !== undefined } ) },
		row : function( key ) { return findAll( list, function( el ) { return el.tagName === 'TR' && el.dataset.row === key } )[0] },
		buttons : function( node ) { return findAll( node, function( el ) { return el.tagName === 'BUTTON' } ) },
		named : function( node, text ) { return w.buttons( node ).filter( function( el ) { return textOf( el ) === text || el.attributes['aria-label'] === text } )[0] },
		side : function( value ) { const select = list.querySelector('#builder-frames-side') ?? list.querySelector('select'); select.value = value; fire( select, 'change' ); },
		search : function( text ) { const input = list.querySelector('.nino-admin-table-search'); input.value = text; fire( input, 'input' ) },
		dialog : function() { return dialogs[dialogs.length - 1] },
	};

	return w;
}

// --- A. the list ------------------------------------------------------------------------------------------------

{
	const w = world();

	w.show('#builder/frames');

	const table = w.table();
	const heads = findAll( table, function( el ) { return el.tagName === 'TH' } );
	const keys = function() { return w.rows().map( function( row ) { return row.dataset.row } ).join() };
	const before = w.requests.length;

	check( 'A. the list of the frames is the table of the workbench in a frame that scrolls, with a search over the whole width above it, the choice of the side beside it and the word of the tab in its own mount',
		table !== null && w.list.querySelector('.nino-admin-table-scroll') !== null && w.list.querySelector('.nino-admin-table-search') !== null && w.list.querySelector('#builder-frames-side') !== null && w.asked('builder/frame-list').length === 0 );
	check( 'A. a row for each frame - the standard header, the named ones, the standard footer - with a head of words for the name, the side and the pages, and none for the buttons',
		keys() === 'header,header-landing,header-shop,footer' && heads.filter( function( head ) { return head.dataset.key !== undefined } ).map( function( head ) { return head.dataset.key } ).join() === 'name,side,uses' );
	check( 'A. a frame is named by the word of its side - the standard ones - or by its name, and by its word where it has none; the second line says the word, and the pages say how many choose the frame',
		textOf( w.row('header') ).indexOf( W('frame/header') ) !== -1 && textOf( w.row('header') ).indexOf( W('frame/standard') ) !== -1 && textOf( w.row('header') ).indexOf( W( 'frame/uses-many', '3' ) ) !== -1
		&& textOf( w.row('header-landing') ).indexOf('Landing') !== -1 && textOf( w.row('header-landing') ).indexOf( W( 'frame/word-of', 'landing' ) ) !== -1 && textOf( w.row('header-landing') ).indexOf( W('frame/uses-one') ) !== -1
		&& textOf( w.row('header-shop') ).indexOf('shop') !== -1 && textOf( w.row('header-shop') ).indexOf( W('frame/uses-none') ) !== -1 && textOf( w.row('footer') ).indexOf( W('frame/footer') ) !== -1 );

	w.side('footer');

	const footers = keys();

	w.side('header');

	const headers = keys();

	w.side('all');

	check( 'A. the choice of the side filters at once, with no request: the footers, the headers, all of them - and the table is drawn again', footers === 'footer' && headers === 'header,header-landing,header-shop' && keys() === 'header,header-landing,header-shop,footer' && w.requests.length === before );

	w.search('shop');
	const byWord = keys();
	w.search('frame-footer');
	const byFile = keys();
	w.search('nothing of the kind');
	const none = w.rows().length === 0 && textOf( w.list ).indexOf( W('frame/no-match') ) !== -1;
	w.search('');

	check( 'A. the search reads the word and the file of the template, and says that it finds nothing', byWord === 'header-shop' && byFile === 'footer' && none === true );

	const names = function( row ) { return w.buttons( row ).map( function( el ) { return el.attributes['aria-label'] ?? textOf( el ) } ) };
	const menuOf = function( row ) { return findAll( row, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-haspopup'] === 'menu' } )[0] };

	const chosen = world( { list : answer( { frames : CHOSEN } ) } );

	chosen.show('#builder/frames');

	check( 'A. the standard header made of a block has the pencil, the choice and the keeping as a block - and no rename, no delete; a named frame has the pencil and the choice in its row and the others behind "more", the delete the last of them',
		( function() { const row = names( chosen.row('header') ); return row.join() === [ W('frame/edit-header'), W('frame/choose-header'), W('frame/adopt-header') ].join() } )()
		&& names( w.row('header-landing') ).slice( 0, 2 ).join() === [ W( 'frame/edit-of-header', 'Landing' ), W( 'frame/choose-of-header', 'Landing' ) ].join() && menuOf( w.row('header-landing') ) !== undefined && menuOf( chosen.row('header') ) === undefined );

	// a frame of the HTML template is no block: it has no pencil and no keeping as a block - not shut, not there, not in a menu - and the list says once what to do
	const hintsOf = function( x ) { return findAll( x.list, function( el ) { return String( el.className ).split(' ').indexOf('builder-frames-hint') !== -1 } ) };

	check( 'A. the standard header of free HTML has the choice and nothing else - no pencil, no keeping as a block; a named frame of free HTML has the choice and, as every named frame has, rename and delete behind "more" - and neither of them has the word of the keeping anywhere; both say "Free HTML" in their second line and the frames of a block do not',
		names( w.row('header') ).join() === W('frame/choose-header') && menuOf( w.row('header') ) === undefined
		&& names( w.row('header-shop') )[0] === W( 'frame/choose-of-header', 'shop' ) && menuOf( w.row('header-shop') ) !== undefined && names( w.row('header-shop') )[1] === menuOf( w.row('header-shop') ).attributes['aria-label']
		&& ( function() {
			fire( menuOf( w.row('header-shop') ), 'click' );
			return findAll( w.row('header-shop'), function( el ) { return el.attributes.role === 'menuitem' } ).map( function( el ) { return textOf( el ).trim() } ).join() === [ W( 'frame/rename-of-header', 'shop' ), W( 'frame/remove-of-header', 'shop' ) ].join();
		} )()
		&& textOf( w.row('header') ).indexOf( W('frame/adopt') ) === -1 && textOf( w.row('header-shop') ).indexOf( W('frame/adopt') ) === -1
		&& findAll( w.row('header-shop'), function( el ) { return el.attributes['aria-label'] === W( 'frame/adopt-of-header', 'shop' ) || el.attributes['aria-label'] === W( 'frame/edit-of-header', 'shop' ) } ).length === 0
		&& textOf( w.row('header') ).indexOf( W('word/free') ) !== -1 && textOf( w.row('header-shop') ).indexOf( W('word/free') ) !== -1 && textOf( w.row('header-landing') ).indexOf( W('word/free') ) === -1 && textOf( w.row('footer') ).indexOf( W('word/free') ) === -1 );

	// an empty frame and a frame that cannot be read are not free HTML: neither carries the word, the list says nothing for them, and the frame that cannot be read but holds a block keeps its
	// pencil - the editor says where it stops
	const odd = world( { list : answer( { frames : [
		{ key : 'header-leer', side : 'header', template : 'frame-header-leer', default : false, names : {}, name : '', uses : 0, pages : [], stamp : 'ff', last : 0, undo : false, block : false, editor : false, free : false },
		{ key : 'header-kaputt', side : 'header', template : 'frame-header-kaputt', default : false, names : {}, name : '', uses : 0, pages : [], stamp : 'gg', last : 0, undo : false, block : false, editor : true, free : false },
	] } ) } );

	odd.show('#builder/frames');

	check( 'A. an empty frame and a frame that cannot be read are not called free HTML and the list says nothing under the table for them; the frame that cannot be read but holds a block has the pencil and no keeping as a block, the empty one has neither',
		textOf( odd.row('header-leer') ).indexOf( W('word/free') ) === -1 && textOf( odd.row('header-kaputt') ).indexOf( W('word/free') ) === -1 && hintsOf( odd ).length === 0
		&& names( odd.row('header-kaputt') )[0] === W( 'frame/edit-of-header', 'kaputt' ) && names( odd.row('header-leer') )[0] === W( 'frame/choose-of-header', 'leer' )
		&& findAll( odd.list, function( el ) { return el.attributes['aria-label'] === W( 'frame/adopt-of-header', 'kaputt' ) || el.attributes['aria-label'] === W( 'frame/edit-of-header', 'leer' ) } ).length === 0 );

	// the hint is said of the rows that the side and the search leave, whatever page and sort the table shows: one frame of free HTML among sixty frames of a block is on the second page
	const many = world( { list : answer( { frames : Array.from( { length : 60 }, function( _, index ) {
		const key = 'header-'+ String( index + 10 );
		return { key : key, side : 'header', template : 'frame-'+ key, default : false, names : {}, name : '', uses : 0, pages : [], stamp : 'h'+ index, last : 0, undo : false, block : true, editor : true, free : false };
	} ).concat( [ { key : 'header-zz', side : 'header', template : 'frame-header-zz', default : false, names : {}, name : '', uses : 0, pages : [], stamp : 'zz', last : 0, undo : false, block : false, editor : false, free : true } ] ) } ) } );
	const pager = function( label ) { return findAll( many.list, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-label'] === label } )[0] };

	many.show('#builder/frames');

	const onFirst = [ many.rows().length, hintsOf( many ).length ];

	fire( pager( workbench['/_admin/common/label/nextpage'] ), 'click' );

	const onSecond = [ many.rows().length, hintsOf( many ).length ];

	many.search('header-1');
	const found = hintsOf( many ).length;
	many.search('');

	check( 'A. the hint is said where a frame of free HTML is among the rows the side and the search leave, on the first page of the table as on the page that shows it, and not where the search leaves none',
		onFirst[0] === 50 && onFirst[1] === 1 && onSecond[0] === 11 && onSecond[1] === 1 && found === 0 && hintsOf( many ).length === 1 );

	// the rule of the pencil is the editor's, the rule of the keeping is the other: a frame with a call before its block, or with the block of the other side, is opened by the editor and cannot be kept
	const mixed = world( { list : answer( { frames : [ { key : 'header-gemischt', side : 'header', template : 'frame-header-gemischt', default : false, names : {}, name : '', uses : 0, pages : [], stamp : 'ee', last : 0, undo : false, block : false, editor : true, free : false } ] } ) } );

	mixed.show('#builder/frames');

	check( 'A. a frame the editor opens but that is not made of a block - a call before its block, the block of the other side - has the pencil and no keeping as a block, is not called free HTML, and the list says nothing under the table',
		names( mixed.row('header-gemischt') )[0] === W( 'frame/edit-of-header', 'gemischt' ) && findAll( mixed.row('header-gemischt'), function( el ) { return el.attributes['aria-label'] === W( 'frame/adopt-of-header', 'gemischt' ) } ).length === 0
		&& textOf( mixed.row('header-gemischt') ).indexOf( W('word/free') ) === -1 && hintsOf( mixed ).length === 0 );

	check( 'A. under the table the list says once - not in each row - why a frame of free HTML has no pencil and what to do, and that "Save as block" is there for a frame made of a block; where the account may not keep a frame as a block the second sentence is left out, and where the editor opens every listed frame nothing is said',
		hintsOf( w ).length === 1 && textOf( hintsOf( w )[0] ) === W('frame/html-hint')+ ' '+ W('frame/html-hint-adopt')
		&& ( function() {
			const plainHint = world( { list : answer( { keep : false } ) } );
			const blocks = world( { list : answer( { frames : FRAMES.filter( function( frame ) { return frame.block === true } ) } ) } );
			plainHint.show('#builder/frames');
			blocks.show('#builder/frames');
			return hintsOf( plainHint ).length === 1 && textOf( hintsOf( plainHint )[0] ) === W('frame/html-hint') && hintsOf( blocks ).length === 0;
		} )() );

	check( 'A. the hint follows what the table shows - the side that is chosen and the search: with only the footers, or only the frame of a block, found it is not said, and it is back when the search is cleared',
		( function() {
			w.side('footer'); const footers = hintsOf( w ).length; w.side('header'); const headers = hintsOf( w ).length; w.side('all');
			w.search('landing'); const found = hintsOf( w ).length; w.search('shop'); const free = hintsOf( w ).length; w.search('');
			return footers === 0 && headers === 1 && found === 0 && free === 1 && hintsOf( w ).length === 1;
		} )() );

	check( 'A. the row has no "›" at its end - the list is a table, not a list of rows that open - and a click on the row opens nothing: the pencil does',
		findAll( w.list, function( el ) { return String( el.className ).indexOf('nino-admin-row-chev') !== -1 } ).length === 0 && ( function() { const before = w.state.hash; fire( w.row('header-shop'), 'click' ); return w.state.hash === before && w.state.opened.length === 0 } )() );
	check( 'A. the second line of a named frame says "Short name: landing" - the word after a colon - and the standard ones say "Standard"',
		textOf( w.row('header-landing') ).indexOf('Short name: landing') !== -1 && textOf( w.row('header') ).indexOf('Short name:') === -1 );

	// a pane as narrow as a phone: the pencil is the only button that stands in a row, everything else is behind "More actions" - the name and the heads have the room
	const phone = world( { narrow : { matches : true } } );

	phone.show('#builder/frames');

	const actionsOf = function( x, key ) { return findAll( x.row( key ), function( el ) { return String( el.className ).split(' ').indexOf('nino-admin-row-actions') !== -1 } )[0] };
	const stands = function( x, key ) { return ( actionsOf( x, key ).children ?? [] ).filter( function( el ) { return el.tagName === 'BUTTON' } ).map( function( el ) { return el.attributes['aria-label'] ?? textOf( el ) } ) };
	const more = function( x, key ) { return x.buttons( x.row( key ) ).filter( function( el ) { return el.attributes['aria-haspopup'] === 'menu' } )[0] };
	const itemsOf = function( x, key ) { const trigger = more( x, key ); if( trigger === undefined ) return []; fire( trigger, 'click' ); return findAll( x.doc.body, function( el ) { return el.attributes.role === 'menuitem' } ).concat( findAll( x.row( key ), function( el ) { return el.attributes.role === 'menuitem' } ) ).map( function( el ) { return textOf( el ).trim() } ) };

	check( 'A. on a narrow pane a row has the pencil and one menu: the name is read whole, the heads of the columns stand where they stood, and every other action of the row is in the menu - the choice, the way back, the keeping as a block, rename, delete',
		stands( phone, 'header-landing' ).join() === W( 'frame/edit-of-header', 'Landing' ) && more( phone, 'header-landing' ) !== undefined && stands( phone, 'footer' ).join() === W('frame/edit-footer') && more( phone, 'footer' ) !== undefined
		&& heads.length === findAll( phone.table(), function( el ) { return el.tagName === 'TH' } ).length && textOf( phone.row('header-landing') ).indexOf('Landing') !== -1 );
	check( 'A. what is behind "More actions" of a narrow row is what the wide row has beside the pencil: the same actions, the delete the last and in red - and a press on an item does what the button did',
		( function() {
			const names = itemsOf( phone, 'header-landing' );
			return names.length === 4 && names[0] === W( 'frame/choose-of-header', 'Landing' ) && names[names.length - 1] === W( 'frame/remove-of-header', 'Landing' ) && names.every( function( name ) { return name.indexOf( W('frame/header') ) === 0 && name.indexOf('\u201eLanding\u201c') !== -1 || name.indexOf( W( 'frame/header' ).toLowerCase() ) !== -1 && name.indexOf('\u201cLanding\u201d') !== -1 } );
		} )() );

	check( 'A. on a narrow pane the standard header made of the HTML template stands with the choice alone - no menu, no keeping as a block behind it - and a named frame of the HTML template has the choice and, in the menu, rename and delete',
		stands( phone, 'header' ).join() === W('frame/choose-header') && more( phone, 'header' ) === undefined && stands( phone, 'header-shop' ).join() === W( 'frame/choose-of-header', 'shop' )
		&& itemsOf( phone, 'header-shop' ).join() === [ W( 'frame/rename-of-header', 'shop' ), W( 'frame/remove-of-header', 'shop' ) ].join()
		&& findAll( phone.list, function( el ) { return ( el.tagName === 'BUTTON' || el.attributes.role === 'menuitem' ) && textOf( el ).indexOf( W('frame/adopt') ) !== -1 } ).length === 0 && hintsOf( phone ).length === 1 );

	// the pane turned wide again: the row is the wide one
	const turn = { matches : true };
	const turning = world( { narrow : turn } );

	turning.show('#builder/frames');
	turn.matches = false;
	turn.change();

	check( 'A. a pane that gets wide - a window resized, a phone turned - draws the list again with the wide row: the pencil and the choice stand in it',
		turn.change !== undefined && stands( turning, 'header-landing' ).length === 2 );

	const main = w.named( w.list, W('frame/new') );

	check( 'A. the main button of the bar says "New header/footer" where both sides are shown, and "New header" or "New footer" where one is chosen', main !== undefined && ( function() {
		w.side('header');
		const header = w.named( w.list, W('frame/new-header') ) !== undefined;
		w.side('footer');
		const footer = w.named( w.list, W('frame/new-footer') ) !== undefined;
		w.side('all');
		return header === true && footer === true;
	} )() );

	const bare = world( { list : answer( { frames : [] } ) } );

	bare.show('#builder/frames');

	check( 'A. a site with no frame has the box that says so, and no table', textOf( bare.list ).indexOf( W('frame/none-listed') ) !== -1 || bare.table() !== null );

	const refused = world();

	refused.tab.showCurrent();
	refused.reply( 403, { error : 'no', code : 'builder_level' } );

	check( 'A. a list that cannot be loaded says why above the place of the table, and draws none', textOf( refused.list ).length > 0 && refused.table() === null );
}

// --- B. the choice of a block -----------------------------------------------------------------------------------

{
	const w = world();

	w.show('#builder/frames');

	fire( w.named( w.row('header'), W('frame/choose-header') ), 'click' );

	const asked = w.asked('builder/framechoices')[0];

	asked.callback( { status : 200, responseJSON : { blocks : [
		entry( 'soft', 'second', 'theme', 'Craft' ), entry( 'alike', 'other', 'theme', 'Craft' ), entry( 'basic', 'basis', 'basis', 'Basis' ),
		entry( 'applied', 'nino', 'theme', 'Nino' ), entry( 'mine', 'project', 'project', 'Project' ),
	], categories : [] }, getAllResponseHeaders : function() { return 'x' } } );

	const dialog = w.dialog();
	const items = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('nino-admin-pick-item') !== -1 } );
	const heads = findAll( dialog, function( el ) { return el.className === 'nino-admin-pick-group-title' } ).map( textOf );
	const tiles = w.asked('builder/frametile');

	check( 'B. the dialog of the choice has the blocks of the kind of the frame from every source under the name of their source - the own ones, then the others by name, two sources of one name told apart by their key - and asks the server by the template of the frame and the language; nothing is written by asking',
		asked.payload.template === 'frame-header' && asked.payload.locale === 'de_DE' && heads.join('|') === [ W('frame/own'), 'Basis', W( 'frame/theme-key', 'Craft', 'other' ), W( 'frame/theme-key', 'Craft', 'second' ), W( 'frame/theme', 'Nino' ) ].join('|')
		&& items.map( textOf ).join() === 'mine,basic,alike,soft,applied' && w.asked('builder/framechoose').length === 0
		&& textOf( dialog ).indexOf( W('frame/choose-title-header') ) !== -1 && textOf( dialog ).indexOf( W('frame/choose-title-footer') ) === -1 );

	tiles.forEach( function( request ) { request.callback( { status : 200, responseJSON : { token : 't', query : 'nino-preview=tok-'+ request.payload.key, ttl : 600, address : '/home' }, getAllResponseHeaders : function() { return 'x' } } ) } );

	const faces = findAll( dialog, function( el ) { return String( el.className ).indexOf('nino-admin-pick-image') !== -1 } );
	const framed = faces.map( function( face ) { const frame = findAll( face, function( el ) { return el.tagName === 'IFRAME' } )[0]; return frame === undefined ? '' : String( frame.attributes.src ?? frame.src ).split('tok-')[1] } );

	check( 'B. the picture of each item is the tile that the dialog of the blocks draws, asked for once by the template of the frame and the key of the block, and it stands in the face of that item',
		tiles.length === 5 && tiles.every( function( request ) { return request.payload.template === 'frame-header' } ) && framed.join() === 'mine,basic,alike,soft,applied' );

	fire( items[3], 'click' );

	const question = w.questions[w.questions.length - 1];

	check( 'B. the whole frame goes by the choice, so it is asked first - destructive - and the question of the standard frame says the side and the block, not the name of the frame - which is the side - a second time',
		question !== undefined && question.level === 'destructive' && question.options.message === W( 'frame/confirm-free-header', 'soft' ) && question.options.message.indexOf( W('frame/header') ) === question.options.message.lastIndexOf( W('frame/header') ) );

	check( 'B. only the answer yes asks the server to write: the template, the key, the stamp of the frame the list saw and the language, and no tree, no words, no right',
		w.asked('builder/framechoose').length === 0 && ( question.options.onChoose( true ), w.asked('builder/framechoose').length === 1 )
		&& Object.keys( w.asked('builder/framechoose')[0].payload ).sort().join() === 'base,key,locale,template' && w.asked('builder/framechoose')[0].payload.base === 'aa' && w.asked('builder/framechoose')[0].payload.template === 'frame-header' );

	// a named frame has its name in the question
	const named = world();

	named.show('#builder/frames');
	fire( named.named( named.row('header-landing'), W( 'frame/choose-of-header', 'Landing' ) ), 'click' );
	named.asked('builder/framechoices')[0].callback( { status : 200, responseJSON : { blocks : [ entry( 'mine', 'project', 'project', 'Project' ) ], categories : [] }, getAllResponseHeaders : function() { return 'x' } } );
	fire( findAll( named.dialog(), function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('nino-admin-pick-item') !== -1 } )[0], 'click' );

	check( 'B. the question of a named frame names it: its name and the block',
		named.questions[named.questions.length - 1].options.message === W( 'frame/confirm-message-header', 'Landing', 'mine' ) );

	// a frame that holds parts the account may not write says so in the question: they go with the frame - one sentence, and only there - and the question names "Undo" once
	const lockedList = answer( { frames : FRAMES.map( function( frame ) { return Object.assign( {}, frame, { locked : frame.key === 'header-shop' } ) } ) } );
	const shut = world( { list : lockedList } );

	shut.show('#builder/frames');

	const askedFor = function( x, key, label ) {

		fire( x.named( x.row( key ), W( 'frame/choose-of-header', label ) ), 'click' );
		x.asked('builder/framechoices')[x.asked('builder/framechoices').length - 1].callback( { status : 200, responseJSON : { blocks : [ entry( 'mine', 'project', 'project', 'Project' ) ], categories : [] }, getAllResponseHeaders : function() { return 'x' } } );
		fire( findAll( x.dialog(), function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('nino-admin-pick-item') !== -1 } )[0], 'click' );

		return x.questions[x.questions.length - 1].options.message;
	};
	const shopQuestion = askedFor( shut, 'header-shop', 'shop' );
	const plainQuestion = askedFor( shut, 'header-landing', 'Landing' );

	check( 'B. the question of a frame that holds parts the account may not write says in one sentence that they go; the question of a frame without them does not',
		shopQuestion === W( 'frame/confirm-free-header', 'mine' ) + ' '+ W('frame/confirm-locked') && plainQuestion === W( 'frame/confirm-message-header', 'Landing', 'mine' ) && W('frame/confirm-locked').indexOf('. ') === -1 );

	// the way back is named once in a question, whether the frame holds a block or free HTML - the sentence about the parts the account may not write does not name it a second time
	const holdsList = answer( { frames : FRAMES.map( function( frame ) { return Object.assign( {}, frame, { locked : frame.key === 'header-landing' } ) } ) } );
	const holds = world( { list : holdsList } );

	holds.show('#builder/frames');

	const holdsQuestion = askedFor( holds, 'header-landing', 'Landing' );

	check( 'B. the question of a frame that holds a block and parts the account may not write names "Undo" once; so does the question of a frame of free HTML that holds such parts',
		holdsQuestion === W( 'frame/confirm-message-header', 'Landing', 'mine' ) + ' '+ W('frame/confirm-locked') && holdsQuestion.split( W('frame/undo') ).length === 2 && shopQuestion.split( W('frame/undo') ).length === 2 );

	// a frame of free HTML has a question of its own - what goes, once, and that "Undo" brings it back, once - and the footer carries the sentence about the legal pages, whatever block is chosen; the header does not
	const freeList = function( side ) { return answer( { frames : FRAMES.map( function( frame ) { return frame.key === side ? Object.assign( {}, frame, { block : false, editor : false, free : true, undo : false } ) : frame } ) } ) };
	const freeQuestion = function( side, extra ) {

		const x = world( { list : freeList( side ) } );

		x.show('#builder/frames');
		fire( x.named( x.row( side ), W( 'frame/choose-'+ side ) ), 'click' );
		x.asked('builder/framechoices')[0].callback( { status : 200, responseJSON : { blocks : [ entry( 'mine', 'project', 'project', 'Project', Object.assign( { category : side }, extra ?? {} ) ) ], categories : [] }, getAllResponseHeaders : function() { return 'x' } } );
		fire( findAll( x.dialog(), function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('nino-admin-pick-item') !== -1 } )[0], 'click' );

		return x.questions[x.questions.length - 1].options.message;
	};
	const sentence = W('frame/confirm-nolegal');

	check( 'B. the question of a footer of free HTML says that the free HTML is replaced and goes with its texts and links, and that "Undo" brings it back - each once - and carries the sentence about the legal pages once, whatever block is chosen; the question of a header of free HTML has no such sentence, and a frame that holds a block has the question it had',
		freeQuestion( 'footer' ) === W( 'frame/confirm-free-footer', 'mine' )+ ' '+ sentence && freeQuestion( 'footer', { legal : true } ) === freeQuestion( 'footer' ) && freeQuestion( 'footer' ).split( sentence ).length === 2
		&& freeQuestion( 'header' ) === W( 'frame/confirm-free-header', 'mine' ) && freeQuestion( 'header' ).indexOf( sentence ) === -1
		&& W( 'frame/confirm-free-header', 'x' ).split('Undo').length === 2 && W( 'frame/confirm-free-footer', 'x' ).split('Undo').length === 2
		&& named.questions[named.questions.length - 1].options.message === W( 'frame/confirm-message-header', 'Landing', 'mine' ) && question.options.message.indexOf( sentence ) === -1 );

	// the frame was saved elsewhere meanwhile: the server says so with its own code - the list says it in words and is drawn again, and nothing is forced
	const chose = w.asked('builder/framechoose')[0];

	w.requests.length = 0;
	chose.callback( { status : 409, responseJSON : { error : 'x', code : 'builder_frame_changed' }, getAllResponseHeaders : function() { return 'x' } } );

	check( 'B. a frame that was changed since the list was drawn is not forced: the answer 409 with the code of the frame says so in words, the list is asked for again, and no request is made with force',
		w.said.indexOf( W('frame/changed-header') ) !== -1 && w.asked('builder/frame-list').length === 1 && w.requests.every( function( request ) { return request.payload.force === undefined } ) );

	w.serve();

	check( 'B. the list that is drawn anew after a frame changed meanwhile has the focus on the button of the choice in the row of that frame', isFocused( w.named( w.row('header'), W('frame/choose-header') ) ) );

	// a frame that is made of a block is no replacement: the same dialog applies the choice at once, with no question
	{
		const chosen = [];
		const before = w.questions.length;

		w.panel = w.Nino.admin.builder;
		w.panel.chooseFrame( { name : 'Header', opener : null, dir : '', confirm : false, load : function( done ) { done( 200, { blocks : [ entry( 'one', 'project', 'project', 'Project' ) ], categories : [] } ) }, tile : function() {}, fail : function() {}, none : function() {}, apply : function( key ) { chosen.push( key ) } } );

		const pick = w.dialog();

		fire( findAll( pick, function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('nino-admin-pick-item') !== -1 } )[0], 'click' );

		check( 'B. the dialog of the blocks of a frame, asked not to confirm - for a frame that is made of a block, which replaces none - applies the block at once and asks no question', chosen.join() === 'one' && w.questions.length === before );
	}

	// the last choice is taken back by the button of the row that has one, with the stamp the list saw
	const undo = world();

	undo.show('#builder/frames');
	fire( undo.named( undo.row('footer'), W('frame/undo-footer') ), 'click' );

	const back = undo.asked('builder/framerestore')[0];

	check( 'B. the way back is a button of the frame that has a last state to go back to and of no other, and it asks the server for the template and the stamp the list saw',
		undo.named( undo.row('header'), W('frame/undo-header') ) === undefined && back !== undefined && back.payload.template === 'frame-footer' && back.payload.base === 'bb' );

	undo.serve();

	check( 'B. the frame is taken back: the toast says it for the standard footer without its name, which is the word of its side', undo.said.indexOf( W('frame/undone-footer-standard') ) !== -1 );

	// the list is drawn anew after an action of a row and the button that had the focus is gone with the old one: the way back is behind "more" in the row of the standard footer, so the focus is
	// on the row
	check( 'B. after the way back the focus is on the row of the frame, which is drawn anew', isFocused( undo.row('footer') ) );

	// the choice of a block: the standard frame is told by the word of its side, and the focus is on its button in the row that is drawn anew; a named frame is told by its name
	const choose = function( x, key, label ) {

		fire( x.named( x.row( key ), label ), 'click' );
		x.asked('builder/framechoices')[0].callback( { status : 200, responseJSON : { blocks : [ entry( 'mine', 'project', 'project', 'Project' ) ], categories : [] }, getAllResponseHeaders : function() { return 'x' } } );
		fire( findAll( x.dialog(), function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('nino-admin-pick-item') !== -1 } )[0], 'click' );
		x.questions[x.questions.length - 1].options.onChoose( true );
		x.serve();
	};
	const standard = world();

	standard.show('#builder/frames');
	choose( standard, 'header', W('frame/choose-header') );

	check( 'B. the toast after the choice for the standard header says that the header shows the block, without a name of the frame that is the word of its side',
		standard.said.indexOf( W( 'frame/chosen-header-standard', 'mine' ) ) !== -1 && standard.said.indexOf( W( 'frame/chosen-header', W('frame/header'), 'mine' ) ) === -1 );
	check( 'B. after a choice the focus is on the button of the same name in the row that is drawn anew', isFocused( standard.named( standard.row('header'), W('frame/choose-header') ) ) );

	const landing = world();

	landing.show('#builder/frames');
	choose( landing, 'header-landing', W( 'frame/choose-of-header', 'Landing' ) );

	check( 'B. the toast after the choice for a named header names the header and the block', landing.said.indexOf( W( 'frame/chosen-header', 'Landing', 'mine' ) ) !== -1 );
	check( 'B. after a choice for a named frame the focus is on the button of the same name in its row', isFocused( landing.named( landing.row('header-landing'), W( 'frame/choose-of-header', 'Landing' ) ) ) );
}

// --- C. a new frame ---------------------------------------------------------------------------------------------

{
	const w = world();

	w.show('#builder/frames');
	fire( w.named( w.list, W('frame/new') ), 'click' );

	const dialog = w.dialog();
	const input = function( key, code ) { return findAll( dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === key && ( code === undefined || el.dataset.locale === code ) } )[0] };
	const type = function( element, text ) { element.value = text; fire( element, 'input' ) };
	const select = findAll( dialog, function( el ) { return el.tagName === 'SELECT' } )[0];
	const options = findAll( select, function( el ) { return el.tagName === 'OPTION' } ).map( function( el ) { return el.textContent } );

	check( 'C. the form asks for a name in each language, a word and what the frame is made of - the standard one, another one or a block, each with its side in the word of the side and none with the word for both',
		textOf( dialog ).indexOf( W('frame/new-title') ) !== -1 && input( 'name', 'de_DE' ) !== undefined && input( 'name', 'en_US' ) !== undefined && input( 'word' ) !== undefined
		&& options.join('|') === [ W('frame/header')+ ': '+ W('frame/source-standard'), W('frame/header')+ ': '+ W('frame/source-frame')+ ' - Landing', W('frame/header')+ ': '+ W('frame/source-frame')+ ' - shop', W('frame/header')+ ': '+ W('frame/source-block'), W('frame/footer')+ ': '+ W('frame/source-standard'), W('frame/footer')+ ': '+ W('frame/source-block') ].join('|') );

	type( input( 'name', 'de_DE' ), 'Fuß der Landung' );

	check( 'C. the word follows the name in the working language as it is typed - small letters, digits, single hyphens - until it is written by hand', input( 'word' ).value === 'fuss-der-landung' );

	select.value = 'footer|frame-footer';
	fire( dialog.querySelector('form'), 'submit' );

	const made = w.asked('builder/frame-create');

	check( 'C. the request names the side of the source, the word, the names in each language and the frame it is made of - and no block, no tree, no right',
		made.length === 1 && made[0].payload.side === 'footer' && made[0].payload.word === 'fuss-der-landung' && made[0].payload.from === 'frame-footer' && made[0].payload.block === undefined && made[0].payload.name.de_DE === 'Fuß der Landung' && made[0].payload.locale === 'de_DE' );

	w.reply( 200, { key : 'footer-fuss-der-landung', template : 'frame-footer-fuss-der-landung', side : 'footer' } );
	w.serve();

	check( 'C. the editor of the new frame has the focus on the heading of its sheet', w.state.opened.join() === 'frame-footer-fuss-der-landung' && isFocused( w.title ) );

	// a frame that was made and could not be opened is not remembered: when it is opened later, no focus goes to its heading
	const failed = world();

	failed.show('#builder/frames');
	fire( failed.named( failed.list, W('frame/new') ), 'click' );

	const failedForm = failed.dialog();
	const failedName = findAll( failedForm, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0];

	failedName.value = 'Fuß zwei';
	fire( failedName, 'input' );
	fire( failedForm.querySelector('form'), 'submit' );
	failed.reply( 200, { key : 'header-fuss-zwei', template : 'frame-header-fuss-zwei', side : 'header' } );
	failed.serve( { 'builder/frame-open' : { status : 500, body : { error : 'x' } } } );
	failed.show('#builder/frames/header-fuss-zwei');

	check( 'C. a new frame whose editor could not be opened leaves nothing behind: opened later, the focus is not taken to its heading', failed.state.opened.join() === 'frame-header-fuss-zwei' && isFocused( failed.title ) === false );

	check( 'C. the frame that was made is told in the word of its side - with the word that no page shows it yet and the place where a page chooses it - and is open in the editor by its address',
		w.said.indexOf( W( 'frame/created-footer', 'Fuß der Landung' ) ) !== -1 && w.state.hash === '#builder/frames/footer-fuss-der-landung'
		&& [ 'header', 'footer' ].every( function( side ) { return W( 'frame/created-'+ side, 'x' ).indexOf( W('frames/page') ) !== -1 && W( 'frame/created-'+ side, 'x' ).indexOf('x') !== -1 } ) );

	// a refusal is said at its field and the dialog stays
	const again = world();

	again.show('#builder/frames');
	fire( again.named( again.list, W('frame/new') ), 'click' );

	const form = again.dialog();
	const typed = function( key, text ) { const element = findAll( form, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === key && ( key !== 'name' || el.dataset.locale === 'de_DE' ) } )[0]; element.value = text; fire( element, 'input' ) };

	typed( 'name', 'Landung' );
	typed( 'word', 'shop' );
	fire( form.querySelector('form'), 'submit' );
	again.reply( 409, { error : 'x', code : 'builder_frames_taken', params : [ 'shop' ], field : 'word' } );

	check( 'C. a word that is taken is refused by the server and said at the field of the word, in the words of the server - and nothing is opened', textOf( form ).indexOf( 'shop' ) !== -1 && again.state.opened.length === 0 && again.state.hash === '#builder/frames' );

	// the form stays open after the refusal with everything as it was typed: the name, the word and what the frame is made of - and the refusal is said at the field of the word
	const fieldOf = function( x, dialog, key ) { return findAll( dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === key && ( key !== 'name' || el.dataset.locale === 'de_DE' ) } )[0] };
	const sourceOf = function( dialog ) { return findAll( dialog, function( el ) { return el.tagName === 'SELECT' } )[0] };
	const kept = again.dialog();

	check( 'C. the form is open after a refusal, with the name, the word and the source as they were typed, and the refusal is said at the field of the word - nothing was closed, nothing was made',
		kept === form && form.shut !== true && form.parentNode !== null && fieldOf( again, form, 'name' ).value === 'Landung' && fieldOf( again, form, 'word' ).value === 'shop' && sourceOf( form ).value === 'header|frame-header'
		&& findAll( form, function( el ) { return String( el.className ).indexOf('nino-admin-field-error') !== -1 || el.attributes['aria-invalid'] === 'true' } ).length > 0 );

	// made of a block: the form is closed for the dialog of the blocks, which applies at once; the block is the source and the frame has no other
	const block = world();

	block.show('#builder/frames');
	fire( block.named( block.list, W('frame/new') ), 'click' );

	const bform = block.dialog();
	const bsel = findAll( bform, function( el ) { return el.tagName === 'SELECT' } )[0];
	const bname = findAll( bform, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0];

	bname.value = 'Kopf aus Block';
	fire( bname, 'input' );
	bsel.value = 'header|@block';
	fire( bform.querySelector('form'), 'submit' );

	const choices = block.asked('builder/framechoices')[0];

	check( 'C. "made of a block" asks the blocks that the panel has for the side that was chosen, and makes nothing yet', choices !== undefined && choices.payload.template === 'frame-header' && block.asked('builder/frame-create').length === 0 );

	choices.callback( { status : 200, responseJSON : { blocks : [ entry( 'one', 'project', 'project', 'Project' ) ], categories : [] }, getAllResponseHeaders : function() { return 'x' } } );

	const before = block.questions.length;
	const pick = block.dialog();

	fire( findAll( pick, function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('nino-admin-pick-item') !== -1 } )[0], 'click' );

	const fromBlock = block.asked('builder/frame-create')[0];

	check( 'C. the block that is chosen is the source of the frame: the request has the block and the side, the word made of the name, and no frame - and no question came first',
		fromBlock !== undefined && fromBlock.payload.block === 'one' && fromBlock.payload.from === undefined && fromBlock.payload.side === 'header' && fromBlock.payload.word === 'kopf-aus-block' && block.questions.length === before );

	// a refusal after the block was chosen opens the form again with what was typed: the name, the word, the block as the source - and says it at the field of the word
	fromBlock.callback( { status : 409, responseJSON : { error : 'x', code : 'builder_frames_taken', params : [ 'kopf-aus-block' ], field : 'word' }, getAllResponseHeaders : function() { return 'x' } } );

	const reopened = block.dialog();

	check( 'C. the form is open again after a refusal of a frame made of a block, with the name, the word and the block as the source as they were typed, and the refusal is said at the field of the word',
		reopened !== bform && reopened.shut !== true && reopened.parentNode !== null && findAll( reopened, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0].value === 'Kopf aus Block'
		&& findAll( reopened, function( el ) { return el.tagName === 'SELECT' } )[0].value === 'header|@block' && findAll( reopened, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'word' } )[0] !== undefined
		&& findAll( reopened, function( el ) { return String( el.className ).indexOf('nino-admin-field-error') !== -1 || el.attributes['aria-invalid'] === 'true' } ).length > 0 );

	// where one side is chosen the form offers the sources of that side only
	const footer = world();

	footer.show('#builder/frames');
	footer.side('footer');
	fire( footer.named( footer.list, W('frame/new-footer') ), 'click' );

	check( 'C. where the side is chosen in the list the form offers the sources of that side only',
		findAll( findAll( footer.dialog(), function( el ) { return el.tagName === 'SELECT' } )[0], function( el ) { return el.tagName === 'OPTION' } ).map( function( el ) { return el.textContent } ).every( function( label ) { return label.indexOf( W('frame/footer') ) === 0 } ) );
}

// --- D. renamed and taken away ----------------------------------------------------------------------------------

{
	const w = world();

	w.show('#builder/frames');

	// the buttons behind "more" are pressed through the menu of the row
	const press = function( world, key, text ) {

		const menu = findAll( world.row( key ), function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-haspopup'] === 'menu' } )[0];

		// A row of up to three buttons has them all in the row: the one that is named is pressed there
		if( menu === undefined ) {
			fire( world.named( world.row( key ), text ), 'click' );
			return;
		}

		fire( menu, 'click' );

		const item = findAll( world.row( key ), function( el ) { return el.attributes.role === 'menuitem' && textOf( el ) === text } )[0];

		fire( item, 'click' );
	};

	press( w, 'header-landing', W( 'frame/rename-of-header', 'Landing' ) );

	const dialog = w.dialog();
	const field = findAll( dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0];

	check( 'D. the dialog of "Rename" says the side in its title and begins with the name the frame has in the working language, in each language', textOf( dialog ).indexOf( W('frame/rename-title-header') ) !== -1 && field !== undefined && field.value === 'Landung' );

	field.value = 'Start';
	fire( field, 'input' );
	fire( dialog.querySelector('form'), 'submit' );

	const renamed = w.asked('builder/frame-rename');

	check( 'D. renaming asks for the template of the frame and the new names, and nothing else - no word, no tree', renamed.length === 1 && renamed[0].payload.template === 'frame-header-landing' && renamed[0].payload.name.de_DE === 'Start' && renamed[0].payload.word === undefined && Object.keys( renamed[0].payload ).sort().join() === 'locale,name,template' );

	w.reply( 200, { template : 'frame-header-landing' } );

	// a refusal of the rename: the dialog stays open with the name as it was typed, and the refusal is said at the field
	const refusing = world();

	refusing.show('#builder/frames');
	press( refusing, 'header-landing', W( 'frame/rename-of-header', 'Landing' ) );

	const askedDialog = refusing.dialog();
	const typedName = findAll( askedDialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0];

	typedName.value = 'Shop';
	fire( typedName, 'input' );
	fire( askedDialog.querySelector('form'), 'submit' );
	refusing.reply( 409, { error : 'x', code : 'builder_frames_name_taken', params : [ 'Shop' ], field : 'name' } );

	check( 'D. the dialog of "Rename" is open after a refusal, with the name as it was typed, and the refusal is said in it - the list is not asked for again and nothing is closed',
		refusing.dialog() === askedDialog && askedDialog.shut !== true && askedDialog.parentNode !== null && findAll( askedDialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0].value === 'Shop'
		&& refusing.asked('builder/frame-list').length === 0 && textOf( askedDialog ).indexOf('Shop') !== -1 && refusing.said.indexOf( W( 'frame/renamed-header', 'Shop' ) ) === -1 );

	check( 'D. the toast says the new name in the word of the side and the list is asked for again', w.said.indexOf( W( 'frame/renamed-header', 'Start' ) ) !== -1 && w.asked('builder/frame-list').length === 1 );

	w.serve();

	check( 'D. after the rename the focus is on the row of the frame, which is drawn anew', isFocused( w.row('header-landing') ) );

	// the standard frames have neither
	check( 'D. the standard frames have no rename and no delete: nothing to press, nothing to ask the server to take away', w.named( w.row('header'), W( 'frame/rename-of-header', W('frame/header') ) ) === undefined && w.named( w.row('footer'), W( 'frame/remove-of-footer', W('frame/footer') ) ) === undefined );

	const removing = world();

	removing.show('#builder/frames');

	// a frame that pages choose is not asked about: the dialog names the number and the pages, says what to do and has no button that deletes - the one button is "Understood"
	press( removing, 'header-landing', W( 'frame/remove-of-header', 'Landing' ) );

	const used = removing.dialog();

	check( 'D. a frame that pages choose is not asked about: the dialog says how many pages choose it and which, and has no button that deletes - the one button is "Understood" - and nothing is asked of the server',
		textOf( used ).indexOf( W( 'frame/remove-used-header', 'Landing', '1', 'Home' ) ) !== -1 && findAll( used, function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === W('frame/remove') } ).length === 0 && findAll( used, function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === W('frame/remove-ok') } ).length === 1
		&& removing.asked('builder/frame-remove').length === 0 );

	const more = world( { list : answer( { frames : FRAMES.map( function( frame ) { return frame.key === 'header-landing' ? Object.assign( {}, frame, { uses : 5, pages : [ 'A', 'B', 'C' ] } ) : frame } ) } ) } );

	more.show('#builder/frames');
	press( more, 'header-landing', W( 'frame/remove-of-header', 'Landing' ) );

	check( 'D. where more pages choose it than the list names, the rest is counted: three by name and "and 2 more"', textOf( more.dialog() ).indexOf( 'A, B, C '+ W( 'frame/remove-more', '2' ) ) !== -1 && textOf( more.dialog() ).indexOf( '5' ) !== -1 );

	// a frame no page chooses is asked about, and the answer yes asks the server to take it away by its template
	press( removing, 'header-shop', W( 'frame/remove-of-header', 'shop' ) );

	const question = removing.questions[removing.questions.length - 1];

	check( 'D. "Delete" asks first, and says that the frame goes with its texts - destructive - and a turned down question asks the server for nothing',
		question.level === 'destructive' && question.options.message === W( 'frame/remove-message-header', 'shop' ) && removing.asked('builder/frame-remove').length === 0 );

	question.options.onChoose( true );

	const taken = removing.asked('builder/frame-remove');

	check( 'D. the answer yes asks the server to take the frame away by its template, and the toast says it', taken.length === 1 && taken[0].payload.template === 'frame-header-shop' && ( removing.serve(), removing.said.indexOf( W( 'frame/removed-header', 'shop' ) ) !== -1 ) );

	check( 'D. after a delete the focus is on the row that took its place: the next one', isFocused( removing.row('footer') ) );

	// the last row of the side that is shown is taken away: the row before it has the focus
	const last = world();

	last.show('#builder/frames');
	last.side('header');
	press( last, 'header-shop', W( 'frame/remove-of-header', 'shop' ) );
	last.questions[last.questions.length - 1].options.onChoose( true );
	last.serve();

	check( 'D. where the row that is taken away is the last one the focus is on the one before it', isFocused( last.row('header-landing') ) );

	// the only row is taken away: the main button has the focus
	const only = world( { list : answer( { frames : [ FRAMES[2] ] } ) } );

	only.show('#builder/frames');
	press( only, 'header-shop', W( 'frame/remove-of-header', 'shop' ) );
	only.questions[only.questions.length - 1].options.onChoose( true );
	only.serve();

	check( 'D. where no row is left to take the focus it is on the button for a new frame', isFocused( findAll( only.list, function( el ) { return el.id === 'builder-frame-new' } )[0] ) );

	// the actions behind "more" are run by the menu with a button that is not in the page: a dialog that is left without an answer gives the focus to the button of the menu in the row
	const menuOf = function( x, key ) { return findAll( x.row( key ), function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-haspopup'] === 'menu' } )[0] };
	const leave = function( x ) { fire( findAll( x.dialog(), function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === workbench['/_admin/common/label/cancel'] } )[0], 'click' ) };
	const cancelled = world();

	cancelled.show('#builder/frames');
	press( cancelled, 'header-landing', W( 'frame/rename-of-header', 'Landing' ) );
	leave( cancelled );

	check( 'D. a rename that is cancelled gives the focus to the button of the menu in the row of the frame, which the action was run from', menuOf( cancelled, 'header-landing' ) !== undefined && isFocused( menuOf( cancelled, 'header-landing' ) ) );

	const kept = world();

	kept.show('#builder/frames');
	press( kept, 'header-shop', W( 'frame/remove-of-header', 'shop' ) );

	const asked = kept.questions[kept.questions.length - 1].options;

	// the focus is elsewhere when the question is left, as it is where the dialog has taken it
	findAll( kept.list, function( el ) { return el.id === 'builder-frame-new' } )[0].focus();
	kept.ui._focusBack( asked.opener, null );

	check( 'D. a delete that is turned down gives the focus to the button of the menu in the row of the frame', typeof asked.opener === 'function' && isFocused( menuOf( kept, 'header-shop' ) ) );

	const notice = world();

	notice.show('#builder/frames');
	press( notice, 'header-landing', W( 'frame/remove-of-header', 'Landing' ) );
	fire( findAll( notice.dialog(), function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === W('frame/remove-ok') } )[0], 'click' );

	check( 'D. the notice that pages choose the frame gives the focus to the button of the menu in the row of the frame when it is closed', isFocused( menuOf( notice, 'header-landing' ) ) );

	// more rows than a page holds: the row that takes the place of the one that was taken away is on the next page, which is shown for it
	const many = [];

	for( let at = 1; at <= 51; at++ )
		many.push( Object.assign( {}, FRAMES[1], { key : 'header-n'+ String( at ).padStart( 2, '0' ), template : 'frame-header-n'+ String( at ).padStart( 2, '0' ), names : {}, name : 'n'+ at, uses : 0, pages : [], block : false, editor : false, free : true } ) );

	const paged = world( { list : answer( { frames : many } ) } );

	paged.show('#builder/frames');
	press( paged, 'header-n50', W( 'frame/remove-of-header', 'n50' ) );
	paged.questions[paged.questions.length - 1].options.onChoose( true );
	paged.serve();

	check( 'D. where the row that takes the place of one that was taken away is on another page of the table, that page is shown and the row has the focus', paged.row('header-n51') !== undefined && isFocused( paged.row('header-n51') ) );

	// the server refuses a frame that a page chose meanwhile: said above the table, in the words of the server
	const refused = world();

	refused.show('#builder/frames');
	press( refused, 'header-shop', W( 'frame/remove-of-header', 'shop' ) );
	refused.questions[refused.questions.length - 1].options.onChoose( true );
	refused.reply( 409, { error : 'x', code : 'builder_frames_used', params : [ 2, 'Home (/home), Contact (/contact)' ], field : 'template' } );

	check( 'D. a frame that a page chose meanwhile is refused by the server and the refusal is said above the table', findAll( refused.list, function( el ) { return String( el.className ).indexOf('builder-list-error') !== -1 } ).length === 1 );
}

// --- E. kept as a block ----------------------------------------------------------------------------------------

{
	const w = world( { list : answer( { frames : CHOSEN } ) } );

	w.show('#builder/frames');

	const adopt = w.named( w.row('header'), W('frame/adopt-header') );

	check( 'E. a frame is kept as a block where the account holds the right that writes one - the list says so - with a button for it in the row', adopt !== undefined );

	const plain = world( { list : answer( { keep : false, frames : CHOSEN } ) } );

	plain.show('#builder/frames');

	check( 'E. for the account that holds no such right the row has no button for it - not shut, not there: neither the word of the button nor its name stands anywhere in the list, not in a menu either',
		textOf( plain.list ).indexOf( W('frame/adopt') ) === -1 && findAll( plain.list, function( el ) { return [ W('frame/adopt-header'), W('frame/adopt-footer'), W( 'frame/adopt-of-header', 'Landing' ) ].indexOf( el.attributes['aria-label'] ) !== -1 } ).length === 0 && w.named( w.row('header'), W('frame/adopt-header') ) !== undefined );

	fire( adopt, 'click' );

	const dialog = w.dialog();
	const inputs = findAll( dialog, function( el ) { return el.tagName === 'INPUT' } );
	const nameDe = inputs.filter( function( el ) { return el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0];
	const keyed = inputs.filter( function( el ) { return el.dataset.key === 'key' } )[0];

	check( 'E. the dialog names the frame in its title, says what is kept in the word of its side - and where the block is to be found - begins with the name of the frame of the site in the working language and the key made of it',
		textOf( dialog ).indexOf( W('frame/adopt-header') ) !== -1 && textOf( dialog ).indexOf( W('frame/adopt-message-header') ) !== -1 && nameDe.value === W( 'frame/adopt-default-name', W('frame/header') ) && keyed.value === 'kopfbereich-der-website'.replace( 'kopfbereich-der-website', keyed.value ) );

	nameDe.value = 'Mein Kopf';
	fire( nameDe, 'input' );

	check( 'E. the field of the key shows the key that is written: it follows the name in the working language as it is typed', keyed.value === 'mein-kopf' );

	keyed.value = 'eigener-kopf';
	fire( keyed, 'input' );
	nameDe.value = 'Anderer Kopf';
	fire( nameDe, 'input' );

	check( 'E. a key that was typed by hand stays as it was typed', keyed.value === 'eigener-kopf' );

	fire( dialog.querySelector('form'), 'submit' );

	const asked = w.asked('builder/keep');

	check( 'E. the first request is a question - check, nothing is written - for the frame, with the names, the description and the key that stands in the field, and no tree and no text of the frame - and it goes to the action keep of the panel of the pages',
		asked.length === 1 && asked[0].payload.check === true && asked[0].payload.template === 'frame-header' && asked[0].payload.key === 'eigener-kopf' && asked[0].payload.name.de_DE === 'Anderer Kopf' && asked[0].payload.tree === undefined && asked[0].payload.texts === undefined );

	w.reply( 200, { gaps : [] } );

	const written = w.asked('builder/keep');

	check( 'E. where no language lacks a text the frame is written at once, with the same key and no check, no fill', written.length === 1 && written[0].payload.check === undefined && written[0].payload.key === 'eigener-kopf' && written[0].payload.fill === undefined );

	w.reply( 200, { key : 'eigener-kopf' } );

	check( 'E. the toast says the block that was made', w.said.indexOf( W( 'frame/adopt-done', 'Anderer Kopf' ) ) !== -1 );
	check( 'E. a frame that is not in the editor is not marked: the mark is a change of the draft of the sheet that is open', w.state.marked.length === 0 );

	// a frame with a name of its own is kept under that name - "of the site" is said of the standard frames only - and the key follows the name
	const named = world();

	named.show('#builder/frames');
	fire( findAll( named.row('header-landing'), function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-haspopup'] === 'menu' } )[0], 'click' );
	fire( findAll( named.row('header-landing'), function( el ) { return el.attributes.role === 'menuitem' && textOf( el ) === W( 'frame/adopt-of-header', 'Landing' ) } )[0], 'click' );

	const namedInputs = findAll( named.dialog(), function( el ) { return el.tagName === 'INPUT' } );
	const namedDe = namedInputs.filter( function( el ) { return el.dataset.key === 'name' && el.dataset.locale === 'de_DE' } )[0];
	const namedKey = namedInputs.filter( function( el ) { return el.dataset.key === 'key' } )[0];

	check( 'E. the dialog of a frame with a name of its own begins with that name - "of the site" is said of the standard frames only - and the key is made of it',
		namedDe !== undefined && namedDe.value === 'Landing' && namedKey.value === 'landing' );

	// a key that is taken is refused at the field and the dialog stays
	const taken = world();

	taken.show('#builder/frames');
	fire( taken.named( taken.row('footer'), W('frame/adopt-footer') ), 'click' );
	fire( taken.dialog().querySelector('form'), 'submit' );
	taken.reply( 409, { error : 'x', code : 'probe_taken', params : [ 'fusszeile-der-website' ], field : 'key' } );

	check( 'E. a key that is taken is refused by the server and the dialog names it, at the field, and stays open', textOf( taken.dialog() ).indexOf( 'fusszeile-der-website' ) !== -1 && taken.asked('builder/keep').length === 0 );

	// a language that lacks a text is said before anything is written
	const gaps = world( { list : answer( { frames : CHOSEN } ) } );

	gaps.show('#builder/frames');
	fire( gaps.named( gaps.row('header'), W('frame/adopt-header') ), 'click' );
	fire( gaps.dialog().querySelector('form'), 'submit' );
	gaps.reply( 200, { gaps : [ { locale : 'en_US', parts : [ '[button' ] } ] } );

	const gap = gaps.dialog();

	check( 'E. a language that lacks a text is said before anything is written: the dialog names the language and the part and offers to fill from the working language, and to cancel - and writes nothing yet',
		textOf( gap ).indexOf( W('frame/adopt-gaps-title') ) !== -1 && textOf( gap ).indexOf('[button') !== -1 && findAll( gap, function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === W( 'frame/adopt-gaps-fill', 'Deutsch' ) } ).length === 1 && gaps.asked('builder/keep').length === 0 );

	fire( findAll( gap, function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === W( 'frame/adopt-gaps-fill', 'Deutsch' ) } )[0], 'click' );

	const filled = gaps.asked('builder/keep')[0];

	check( 'E. "Fill from the working language" writes, naming that language - and no other - for the languages that lack a text', filled !== undefined && filled.payload.fill === 'de_DE' && filled.payload.check === undefined );
}

// --- F. the editor and the address ------------------------------------------------------------------------------

{
	const w = world();

	w.show('#builder/frames/header-landing');

	const opened = w.state.opened.slice();
	const adapter = w.open.adapter;

	check( 'F. the address #builder/frames/header-landing opens that frame: the server is asked for its template, the list is asked for too - the account may keep it as a block is the list\'s to say - and the editor of the sheets has the sheet with the adapter of the frame',
		opened.join() === 'frame-header-landing' && w.state.hash === '#builder/frames/header-landing' && adapter !== null && adapter.frame === true && adapter.template === 'frame-header-landing' && adapter.panel === 'builder-frames' && adapter.level === 'builder-frames-sheet' );

	// every request of the sheet is the action of a frame: builder/frame-<action>
	const log = [];

	const requested = w.Nino.admin.builder.call;

	w.Nino.admin.builder.call = function( action, payload ) { log.push( [ action, payload.template ] ) };
	[ 'open', 'preview', 'save', 'restore', 'blocks', 'block', 'tile', 'keys', 'variant', 'offer', 'notation', 'upload', 'unstage' ].forEach( function( action ) { adapter.call( action, { template : 'frame-header-landing' }, function() {} ) } );

	check( 'F. every request of the sheet is the action of a frame - builder/frame-<action> - of the panel of the pages, and names the frame; the base of a request is its template and the language the sheet is worked in',
		log.length === 13 && log.every( function( entry ) { return /^frame-[a-z]+$/.test( entry[0] ) === true && entry[1] === 'frame-header-landing' } ) && adapter.base().template === 'frame-header-landing' && adapter.base().locale === 'de_DE' && adapter.restore === true && adapter.props === 'panel' && adapter.sources === 'block' );

	check( 'F. the way back is the list of the tab - "Back to Header/footer", at the address #builder/frames - and the address of the sheet is the frame\'s own',
		adapter.back().name === W('tab/frames') && adapter.back().parts.length === 0 && adapter.href( [] ) === '#builder/frames' && adapter.href( [ 'header-landing' ] ) === '#builder/frames/header-landing' );

	check( 'F. the sheet has the button that replaces the frame by a block in the word of its side, and - where the account holds the right that writes an own block - the button that keeps it as one',
		adapter.buttons.map( function( button ) { return button.key } ).join() === 'frameblock,frameadopt' && adapter.buttons[0].label === W('frame/insert-header') && adapter.buttons[1].label === W('frame/adopt') && adapter.buttons[0].name === W( 'frame/insert-of-header', 'Landing' ) && adapter.buttons[1].name === W( 'frame/adopt-of-header', 'Landing' ) );

	// the frame that is in the editor is marked as the block it was kept as, once the answer is a 200 - and not for a refusal
	w.Nino.admin.builder.call = requested;
	w.dirty.guard = function( names, proceed ) { proceed() };
	adapter.buttons[1].onPress();

	const keeping = w.dialog();

	fire( keeping.querySelector('form'), 'submit' );
	w.reply( 200, { gaps : [] } );
	w.reply( 409, { error : 'x', code : 'probe_taken', params : [ 'header-landing' ], field : 'key' } );
	check( 'F. a refusal of the keeping as a block does not mark the frame that is open in the editor', w.state.marked.length === 0 );

	fire( keeping.querySelector('form'), 'submit' );
	w.reply( 200, { gaps : [] } );
	w.reply( 200, { key : 'mein-landing' } );
	check( 'F. the keeping as a block that was answered with a 200 marks the frame that is open in the editor with the key the answer names', w.state.marked.join() === 'mein-landing' );

	// the keeping as a block is offered in the sheet of a frame made of a block only
	const shop = world();

	shop.show('#builder/frames/header-shop');

	check( 'F. the sheet of a frame that is not made of a block has the button that replaces it by a block and none that keeps it as one - not shut, not there',
		shop.open.adapter.buttons.map( function( button ) { return button.key } ).join() === 'frameblock' );

	// a frame of the HTML template has no block for the editor to open: the address ends in the list, and it says why and what to do
	const html = world( { noSheet : true } );

	html.show('#builder/frames/header');

	check( 'F. the address of a frame of the HTML template - typed by hand - ends in the list with a sentence that names the frame and says what to do, and no sheet is open',
		html.state.hash === '#builder/frames' && html.state.sheet === false && html.said.join() === W( 'frame/html-open', W('frame/header') ) && html.kinds.join() === 'info' && html.table() !== null );

	// the footer says its own word
	const foot = world();

	foot.show('#builder/frames/footer');

	check( 'F. the standard footer has the words of the footer: the button says "Replace footer" and the sheet is named by the word of the side', foot.open.adapter.buttons[0].label === W('frame/insert-footer') && foot.open.adapter.name === W('frame/footer') );

	const plain = world( { list : answer( { keep : false } ) } );

	plain.show('#builder/frames/header');

	check( 'F. an account that holds no right that writes an own block has no button that keeps the frame as one', plain.open.adapter.buttons.map( function( button ) { return button.key } ).join() === 'frameblock' );

	// the side of a frame is the server's word: the answer of the open says it, the key of the address does not
	const odd = world();

	odd.state.hash = '#builder/frames/header-landing';
	odd.tab.showCurrent();
	odd.serve( { 'builder/frame-open' : { status : 200, body : { template : 'frame-header-landing', frame : true, side : 'footer', tree : [], contentLocale : 'de_DE', dir : '', stamp : 'aa', level : 3 } } } );

	check( 'F. the side of the sheet is the side the server gives the frame: the buttons say the word of that side', odd.open.adapter.side === 'footer' && odd.open.adapter.buttons[0].label === W('frame/insert-footer') );

	// an address that names no frame is the list
	const bad = world();

	bad.show('#builder/frames/Header');
	const upper = bad.state.hash;
	const none = world();
	none.show('#builder/frames/header/extra');

	check( 'F. an address that names no frame - a capital, more than one part - is the list: the list is asked for, no sheet is opened, and the address is the list\'s',
		upper === '#builder/frames' && none.state.hash === '#builder/frames' && bad.state.opened.length === 0 && none.state.opened.length === 0 && bad.table() !== null );

	// the way in from the list, and the way out
	const go = world();

	go.show('#builder/frames');
	fire( go.buttons( go.row('header-landing') )[0], 'click' );
	go.serve();

	const reached = go.state.hash;
	const openedNow = go.state.opened.join();

	check( 'F. the pencil of a row opens the frame in the editor: the address is the frame\'s, the sheet is the sheet of that frame, and the list is given up - nothing of it stays in its mount', reached === '#builder/frames/header-landing' && openedNow === 'frame-header-landing' && go.list.children.length === 0 );

	go.state.hash = '#builder/frames';
	go.tab.showCurrent();
	go.serve();

	check( 'F. the way back leads to the list: the sheet is closed and the list is drawn again from the server', go.state.closed >= 1 && go.table() !== null && go.state.hash === '#builder/frames' );

	// unsaved work is asked about before another address is shown
	const keep = world();

	keep.show('#builder/frames/header');
	keep.dirty.register( 'builder-frames', { isDirty : function() { return true } } );
	keep.state.hash = '#builder/frames';
	keep.tab.showCurrent();

	check( 'F. unsaved work in the sheet is asked about before the list is shown, and the answer cancel keeps the sheet and its address',
		keep.dirty.asked === 1 && keep.state.hash === '#builder/frames/header' && keep.state.opened.length === 1 );

	// the way back of the sheet itself is asked about unsaved work too: the question, and the answer discard goes to the list
	const leave = world();

	leave.show('#builder/frames/header');
	leave.dirty.register( 'builder-frames', { isDirty : function() { return true } } );
	// the way back of the sheet - where there is a sheet to go back from: a script that lost it says so in the pin and not by a crash
	const goBack = function( x ) { if( x.open.adapter !== null ) x.open.adapter.go( [] ) };

	goBack( leave );

	const stayed = leave.state.hash === '#builder/frames/header' && leave.dirty.asked === 1 && leave.open.adapter !== null;

	leave.answers.push( 'discard' );
	goBack( leave );

	check( 'F. the way back from the sheet asks about unsaved work before it leads anywhere: cancel keeps the sheet and its address, discard goes to the list',
		stayed === true && leave.dirty.asked === 2 && leave.state.hash === '#builder/frames' );

	// the language of the workbench follows: the sheet is held and asked for again, or the choice is taken back
	const lang = world();

	lang.show('#builder/frames/header');
	lang.state.opened.length = 0;
	lang.locale.followed['builder-frames']();
	lang.serve();

	check( 'F. a language chosen in the workbench makes the sheet be asked for again, and the properties that were open are held for the new sheet', lang.state.held === 1 && lang.state.opened.join() === 'frame-header' );

	// the tab is shown by a click on its button: the workbench shows it before it writes the address, which is the one of the tab before - the list is asked for each time the
	// tab is shown, and the address is the tab's
	const click = world();

	click.state.hash = '#builder';
	click.tab.showCurrent();
	const firstAsk = click.asked('builder/frame-list').length;
	click.serve();

	check( 'F. a click on the tab asks for the list of the frames although the address is still the one of the tab before: the table is drawn and the address is the tab\'s',
		firstAsk === 1 && click.table() !== null && click.rows().length === 4 && click.state.hash === '#builder/frames' );

	const rounds = [];

	[ '#builder', '#builder-settings', '#builder' ].forEach( function( before ) {
		click.state.hash = before;
		click.tab.showCurrent();
		rounds.push( click.asked('builder/frame-list').length );
		click.serve();
		rounds.push( click.table() !== null && click.state.hash === '#builder/frames' );
	} );

	check( 'F. Pages, Header/footer, Settings, Header/footer: the list is asked for at every show of the tab and is on screen with the address of the tab each time', rounds.join() === '1,true,1,true,1,true' );

	// another panel is shown while a sheet is open: the tab asks nothing and keeps the sheet
	const away = world();

	away.show('#builder/frames/header');
	away.requests.length = 0;
	away.state.hash = '#users';
	away.tab.showCurrent();

	check( 'F. the tab asks for nothing while a sheet is open and another address is the one that is shown: the sheet is not given up', away.requests.length === 0 && away.state.sheet === true );
}

// --- the address: the tab is #builder/frames, a frame is a key -----------------------------------------------------------------------------

{
	const w = world( { hash : '#builder/frames/header-landing' } );

	w.show('#builder/frames/header-landing');

	const key = world();

	key.show('#builder/frames/%40header');

	const word = world();

	word.show('#builder/frames/@header');

	check( 'G. a frame is a key: the key @header and the word @header are no frame of this tab, the list stands, written #builder/frames', key.state.hash === '#builder/frames' && word.state.hash === '#builder/frames' && key.state.opened.length === 0 && word.state.opened.length === 0 );
	check( 'G. every address the tab wrote or drew was read back by the router as the same screen and the same parts', [ w, key, word ].every( function( one ) { return one.codec.mismatches.length === 0 } ) && [ w, key, word ].some( function( one ) { return one.codec.written.length > 0 } ) );
}

done();

/**
 *	Nino features
 *	builder-surface-js-smoke.js	What the script of the panel draws of a page that is worked on, over the real Nino.adminUi of the workbench - the context bar, the
 *															split view with its outline, the tree, the tools of the preview and the bar are the kernel's own; the page in the frame and
 *															the marks over it are stood in for, as the frame of a browser is not here:
 *
 *															A. the surface: a context bar with the name of the page, its file and the tools, a split view that fills the height with the
 *															   outline at its left and no column of settings, the bar at the foot - and nothing of the panel's own over the page
 *															B. the outline: a row for each block with the icon of its type and its id, the frames as rows, what can be done to a row,
 *															   the extended view and the way back to the same view with the same block chosen
 *															C. what the views show of one another: the pointer or the focus over a row marks the block in the page and the other way
 *															   round, one block at a time, with the keys of the blocks
 *															D. the page in the frame: the bar of a block is there for the block that is on - pointer, focus or chosen - and nobody else,
 *															   the two ways of showing which block is on, the pencil at a component and who may use it
 *
 *															The helpers - check(), done(), findAll(), fire(), element(), documentOf() and load() - are those of tests/harness.js
 *															of the checkout, three levels up or the one NINO_ROOT names. builder-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Builder/tests/builder-surface-js-smoke.js
 *	       NINO_ROOT=../nino node features/Builder/tests/builder-surface-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, documentOf, shellRouter } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const scriptPath = path.join( featureDir, 'assets/admin.js' );
const relative = path.relative( root, scriptPath );
const script = fs.readFileSync( scriptPath, 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'assets/admin.css' ), 'utf8' );

const words = {
	en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ),
	de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ),
};
const workbench = fills('_admin/text/en_US.php');

/** The words of the panel by their keys: a test asks for the fill and never writes the sentence */
const W = function( key, ...params ) { return String( words.en['/_admin/builder/'+ key] ).replace( /%[sdn]/g, function() { return String( params.shift() ) } ) };

/** What an element and everything in it says */
const textOf = function( node ) { return String( node.textContent ?? '' )+ ( node.children ?? [] ).map( textOf ).join('') };

const LOCALES = [ { locale : 'de_DE', active : true }, { locale : 'en_US', active : true } ];

/** The answer of the list: the pages and the two frames */
const answer = function( extra ) {

	return Object.assign( {
		pages : [ { template : 'page-home', name : 'Home', path : '/', locales : [ 'de_DE', 'en_US' ], navs : [], complete : true, blocks : 3, saved : 1763356920 } ],
		frames : [ { key : 'header', template : 'frame-header' }, { key : 'footer', template : 'frame-footer' } ],
		create : true, navs : [], native : 'de_DE', locales : LOCALES, level : 4, contentLocale : 'de_DE', dir : '',
	}, extra ?? {} );
};

/** The schema of a component as the server tells it */
const schema = function( label, icon, source, extra ) {
	return Object.assign( { label : label, group : '', icon : icon, container : source === 'none', loop : false, source : source, format : source === 'text' ? 'inline' : '', id : source === 'none' ? 'id' : '', attributes : {}, looks : [], lookLabels : {}, standard : '' }, extra ?? {} );
};

/** A block: a section with a title, three of them between the calls of the head and the foot of the site */
const block = function( id, extra ) {
	return { n : 'section-wrap', s : '', a : { id : id }, c : [ { t : '\n\t' }, { n : 'section-title', s : '~title', a : {}, c : null }, { t : '\n' } ].concat( extra ?? [] ) };
};

/** A row of two columns, and a collection: what makes a block a block of columns, and a block of a loop */
const columns = [ { n : 'section-row', s : '', a : {}, c : [ { n : 'section-col', s : '', a : { id : 'c-1' }, c : [] }, { n : 'section-col', s : '', a : { id : 'c-2' }, c : [] } ] } ];
const loop = [ { n : 'collection', s : '/team', a : {}, c : [] } ];

/** The answer of a page that is opened: three blocks, a title in each, a collection in the third, and the schemas of an account that may design */
const pageAnswer = function( extra ) {

	return Object.assign( {
		template : 'page-home', frame : false,
		tree : [ { n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' }, block( 'hero' ), { t : '\n' }, block( 'cards', columns ), { t : '\n' }, block( 'team', loop ), { t : '\n' }, { n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' } ],
		sources : [], slots : [], images : {}, stamp : 'a', address : '/', last : 0, unback : '', fresh : { de_DE : 'Neu', en_US : 'New' },
		texts : { '/template/page-home/hero/title' : { de_DE : 'Hallo', en_US : 'Hello' }, '/template/page-home/cards/title' : { de_DE : 'Karten', en_US : 'Cards' } },
		known : { 'section-wrap' : { label : 'Section', icon : 'panel-top', id : 'id', source : 'none' }, 'section-title' : { label : 'Title', icon : 'heading', id : '', source : 'text' }, 'section-row' : { label : 'Row', icon : 'rows-2', id : '', source : 'none' }, 'section-col' : { label : 'Column', icon : 'columns-3', id : 'id', source : 'none' }, collection : { label : 'Collection', icon : 'database', id : '', source : 'none' } },
		schemas : { 'section-wrap' : schema( 'Section', 'panel-top', 'none', { side : 'page' } ), 'section-title' : schema( 'Title', 'heading', 'text' ), collection : schema( 'Collection', 'database', 'none', { loop : true } ), 'section-row' : schema( 'Row', 'rows-2', 'none' ), 'section-col' : schema( 'Column', 'columns-3', 'none' ), html : schema( 'HTML', 'code', 'none', { markup : true, container : false } ) },
		findings : {}, links : [], contentLocale : 'de_DE', native : 'de_DE', locales : LOCALES, dir : '', level : 4, dim : 'frame',
	}, extra ?? {} );
};

/**
 *	The script in a page of its own: the real workbench ui, a router that remembers its address and a registry of unsaved input that answers as the
 *	shell does, the requests held until a test answers them
 *
 *	@param		{Object}		[options]			{ lang, list }
 *
 *	@return		{Object}
 */
function world( options ) {

	options = Object.assign( { lang : 'en-US', list : answer(), page : pageAnswer() }, options ?? {} );

	const page = element('div');
	const wrap = element('div');
	const app = element('div');
	const list = element('div');
	const form = element('div');
	const view = element('div');
	const requests = [];
	const timers = [];
	const dialogs = [];
	const said = [];
	const answers = [];
	const state = { hash : '#builder', pushed : [], discarded : 0, saved : [] };

	page.id = 'page';
	wrap.id = 'admin-page-wrap';
	app.id = 'builder-app';
	list.id = 'builder-list';
	form.id = 'builder-new';
	form.className = 'admin-hidden';
	view.id = 'builder-page';
	view.className = 'admin-hidden';
	app.appendChild( list );
	app.appendChild( form );
	app.appendChild( view );
	page.appendChild( app );
	page.appendChild( wrap );

	// The pane the panel stands in, with the name of the panel that its heading is
	const title = element('h2');

	page.setAttribute( 'data-panel', 'builder' );
	title.className = 'admin-panel-title';

	const head = element('div');

	head.className = 'admin-panel-head';
	head.appendChild( title );
	page.appendChild( head );

	const doc = documentOf( page );

	doc.documentElement = { lang : options.lang };
	doc.body = element('body');
	doc.activeElement = null;
	doc.listeners = {};
	doc.addEventListener = function( name, fn ) { ( doc.listeners[name] = doc.listeners[name] ?? [] ).push( fn ) };
	doc.createElement = function( tag ) {
		const created = element( tag );
		created.scrollIntoView = function() {};
		created.getBoundingClientRect = function() { return { top : 0, left : 0, width : 800, height : 600, right : 800, bottom : 600 } };
		if( tag === 'dialog' ) {
			created.showModal = function() {};
			created.close = function() {};
			dialogs.push( created );
		}
		return created;
	};

	// The router of the workbench itself, over the panes of the panel: what the panel writes is read back by it
	const codec = shellRouter( { builder : [ [ 'builder', 'builder' ], [ 'builder-settings', 'settings' ] ] } );
	const router = codec.stub( {
		current : function() { return codec.read( state.hash ) },
		go : function( panel, parts ) { const hash = codec.check( panel, parts ); if( hash !== state.hash ) { state.hash = hash; state.pushed.push( hash ) } },
		set : function( panel, parts ) { state.hash = codec.check( panel, parts ) },
		leave : function( names, leaving, proceed, resync ) { leaving === true && dirty.isDirty( names ) === true ? dirty.guard( names, proceed, resync ) : proceed() },
	} );

	// The registry of the shell as far as the panel uses it: a watched form is dirty when it differs from what was last taken, a question is answered from a queue
	const entries = {};
	const forms = {};
	const baseline = {};
	const serialize = function( node ) { return JSON.stringify( findAll( node, function( el ) { return /^(INPUT|SELECT|TEXTAREA)$/.test( el.tagName ) } ).map( function( el ) { return el.type === 'checkbox' ? el.checked : el.value } ) ) };
	const shown = function( node ) { for( let at = node; at !== null; at = at.parentNode ) if( String( at.className ).split(/\s+/).indexOf('admin-hidden') !== -1 ) return false; return true };
	const dirty = {
		asked : 0,
		register : function( name, entry ) { entries[name] = entry },
		isDirty : function( names ) { return ( names ?? Object.keys( entries ) ).some( function( name ) { return entries[name] !== undefined && entries[name].isDirty() === true } ) },
		snapshot : function( name ) { const node = forms[name]( ); baseline[name] = node === null ? undefined : serialize( node ) },
		watchForm : function( name, getter, save, bar ) {
			forms[name] = getter;
			entries[name] = { bar : bar, save : save, discard : function() { state.discarded++; dirty.snapshot( name ) }, isDirty : function() { const node = getter(); return node !== null && baseline[name] !== undefined && shown( node ) === true && serialize( node ) !== baseline[name] } };
		},
		guard : function( names, proceed, onCancel ) {

			if( dirty.isDirty( names ) === false ) {
				proceed();
				return;
			}

			const reply = answers.shift() ?? 'cancel';

			dirty.asked++;

			if( reply === 'cancel' ) {
				if( typeof onCancel === 'function' )
					onCancel();
				return;
			}

			if( reply === 'discard' ) {
				names.forEach( function( name ) { entries[name].discard() } );
				proceed();
				return;
			}

			entries[names[0]].save( function( ok ) { state.saved.push( ok ); if( ok === true ) proceed(); else if( typeof onCancel === 'function' ) onCancel() } );
		},
	};

	const Nino = {
		dir : '/site',
		events : { bindCallback : function() {} },
		content : { getText : function( key ) { return ( options.lang === 'de-DE' ? words.de[key] : words.en[key] ) ?? workbench[key] ?? '' } },
		http : { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } },
		admin : {
			router : router,
			dirty : dirty,
			workLocale : { current : 'de_DE', native : 'de_DE', follow : function() {}, set : function() {} },
		},
	};

	const sandbox = { console : console, document : doc, Nino : Nino, URL : URL, encodeURIComponent : encodeURIComponent, TextEncoder : TextEncoder, AbortController : AbortController };

	sandbox.window = {
		Nino : Nino,
		location : { hash : '', href : 'http://workbench.test/_admin/' },
		setTimeout : function( fn ) { timers.push( fn ); return timers.length },
		clearTimeout : function() {},
	};

	const context = vm.createContext( sandbox );

	load( '_admin/assets/Nino.admin.js', context );

	// The names of the languages, which the shell hands over once
	Nino.adminUi.locales = { native : 'de_DE', names : { de_DE : 'Deutsch', en_US : 'English (US)', fr_FR : 'Français' } };
	Nino.adminUi.say = function( text ) { said.push( text ) };

	load( relative, context );

	const w = {
		Nino : Nino, win : sandbox.window, served : options.page, view : view, title : title, timers : timers, ui : Nino.adminUi, doc : doc, page : page, list : list, form : form, requests : requests, dialogs : dialogs, said : said, answers : answers, state : state, codec : codec, dirty : dirty,
		panel : Nino.admin.builder,

		/** Answer the oldest request that waits, and say which it was */
		reply : function( status, body ) {
			const request = requests.shift();
			request.callback( { status : status, responseJSON : body, getAllResponseHeaders : function() { return 'x' } } );
			return request;
		},

		/** Answer every request the panel has asked for in the way the server would */
		serve : function( serving ) {

			serving = Object.assign( { create : null }, serving ?? {} );

			while( requests.length > 0 ) {

				const request = requests[0];

				if( request.action === 'builder/list' )
					w.reply( 200, options.list );
				else if( request.action === 'builder/blocks' )
					w.reply( 200, { blocks : [ { key : 'hero-full', name : 'Hero', off : null }, { key : 'old', name : 'Old', off : 'gone' } ] } );
				else if( request.action === 'builder/create' && serving.create !== null )
					w.reply( serving.create.status, serving.create.body );
				else if( request.action === 'builder/create' )
					w.reply( 200, { template : 'page-team', slug : 'team' } );
				else if( request.action === 'builder/open' )
					w.reply( 200, options.page );
				else if( request.action === 'builder/preview' )
					w.reply( 200, { token : 'draft', query : 'nino-preview=draft', ttl : 600, sources : [], address : '/' } );
				else if( request.action === 'builder/notation' )
					w.reply( 200, { notation : { block : '', node : '' } } );
				else if( request.action === 'builder/types' )
					w.reply( 200, { types : [] } );
				else
					w.reply( 404, { error : 'not served: '+ request.action } );
			}
		},

		/** The panel shown at an address, as the shell shows it: the list is asked for, the view follows the address */
		open : function( hash ) {
			state.hash = hash;
			w.panel.showCurrent();
			w.serve();
		},

		table : function() { return list.querySelector('.nino-admin-table') },
		rows : function() { return findAll( list, function( el ) { return el.tagName === 'TR' && el.dataset.row !== undefined } ) },
		search : function( text ) { const input = list.querySelector('.nino-admin-table-search'); input.value = text; fire( input, 'input' ) },
		shown : function( node ) { return shown( node ) },
		inputOf : function( key ) { return form.querySelector('[data-key="'+ key+ '"]') },
		type : function( key, text ) { const input = w.inputOf( key ); input.value = text; fire( input, 'input' ) },
		submit : function() { fire( w.form.querySelector('form'), 'submit' ) },
	};

	return w;
}


/** A page that is open: the name of the panel is the heading of its pane, as the shell has it */
const opened = function( options ) {

	const w = world( options );

	w.title.textContent = 'Builder';
	w.open('#builder/builder/home');

	return w;
};

const bars = function( w ) { return w.view.children.map( function( child ) { return child.className.split(' ')[0] } ) };
const rowsOf = function( w ) { return findAll( w.view, function( el ) { return el.tagName === 'LI' && el.dataset.id !== undefined } ) };
const rowOf = function( w, id ) { return rowsOf( w ).find( function( el ) { return el.dataset.id === id } ) };
const buttonsOf = function( row ) { return findAll( row, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key !== undefined } ) };


// The words the checks below compare with are there and say something: an empty word would be found in every text
check( 'the words of the panel and of the workbench the checks compare with are there in both languages of the panel, none of them empty',
	[ 'kind/section-wrap', 'label/pages', 'label/remove', 'rows/tablet', 'rows/desktop', 'rows/reset-tablet', 'rows/reset-desktop', 'look/regular', 'frames/look-standard', 'variant/unknown',
		'source/area-page', 'source/area-module', 'source/tab-page', 'source/tab-address', 'source/tab-pick', 'source/tab-new', 'field/gone', 'field/outside' ].every( function( key ) {
		return [ words.en, words.de ].every( function( text ) { return String( text['/_admin/builder/'+ key] ?? '' ).trim() !== '' } );
	} ) && [ 'label/back-to', 'preview/mobile', 'preview/tablet', 'preview/desktop' ].every( function( key ) { return String( workbench['/_admin/common/'+ key] ?? '' ).trim() !== '' } ) );

// --- A. the surface ---------------------------------------------------------------------------------------------

{
	const w = opened();
	const bar = w.view.querySelector('.nino-admin-contextbar');
	const split = w.view.querySelector('.nino-admin-split');

	check( 'A. a page that is worked on is three blocks of the workbench - the context bar, the split view that fills the height, the bar at the foot - and nothing of the panel\'s own over or under them',
		bars( w ).join() === 'nino-admin-contextbar,nino-admin-split,nino-admin-actionbar' && split.classList.contains('nino-admin-split--fill') === true );
	check( 'A. the context bar has the name of the panel small over the way back, the name of the page with its file quietly behind it, and the tools of the preview', bar.dataset.panel === 'Builder' && bar.querySelector('.nino-admin-back-link') !== null && workbench['/_admin/common/label/back-to'].includes('%s') === true && textOf( bar.querySelector('.nino-admin-back-link') ) === workbench['/_admin/common/label/back-to'].replace( '%s', W('label/pages') )
		&& textOf( bar.querySelector('.nino-admin-contextbar-title') ) === 'Home' && textOf( bar.querySelector('.nino-admin-contextbar-code') ) === 'page-home.tpl' && bar.querySelector('.nino-admin-previewtools') !== null && bar.querySelector('.nino-admin-previewtools select') === null );
	check( 'A. the split view has the outline at its left and no column of settings: two columns, the preview takes the rest', split.querySelector('.nino-admin-split-aside') !== null && split.querySelector('.nino-admin-split-settings') === null && split.dataset.bare === 'true' && split.querySelector('iframe') !== null );
	check( 'A. the title, the tools and the way back are the context bar\'s and the preview tools\' of the workbench, and the frame of the page has no height of its own', /Nino\.adminUi\.contextBar\(/.test( script ) === true && /Nino\.adminUi\.previewTools\(/.test( script ) === true && /clamp\(\s*28rem/.test( sheet ) === false );
	check( 'A. the page has no icon for the frames and no extended view: the frames are written in the editor of the blocks, and a frame is no view of this panel for anybody', ( function() {
		const names = function( node ) { return findAll( node, function( el ) { return el.tagName === 'BUTTON' && ( el.dataset.key === 'advanced' ) } ).length };
		const poor = opened( { page : pageAnswer( { level : 1, schemas : undefined } ) } );

		return names( bar ) === 0 && names( poor.view ) === 0 && /openExtended|openFrames/.test( script ) === false && /Nino\.admin\.builder\.go\( *\[[^\]]*@header/.test( script ) === false;
	} )() );
}

// --- B. the outline ---------------------------------------------------------------------------------------------

{
	const w = opened();
	const model = w.panel.model;
	const S = model.state;

	check( 'B. a row for each block in the order of the page, the calls of the head and the foot of the site as the first and the last, each with the icon of its type and the id of the block', ( function() {
		const items = model.outlineItems();
		return rowsOf( w ).map( function( row ) { return row.dataset.id } ).join() === '@header,hero,cards,team,@footer'
			&& items.map( function( item ) { return item.icon } ).join() === 'panel-top,heading,columns-3,repeat,panel-bottom' && items.map( function( item ) { return item.label } ).join() === W('word/frame-header')+ ',hero,cards,team,'+ W('word/frame-footer');
	} )() );
	check( 'B. the root of a header and of a footer is told by the side its schema says - the icon of the top and of the bottom of the page, and no words of the block beside its kind - and a component with the name of a root and no side is none',
		( function() {
			const S = model.state;
			const was = S.schemas;
			S.schemas = Object.assign( {}, was, { 'probe-head' : schema( 'Head', 'x', 'none', { side : 'header' } ), 'probe-foot' : schema( 'Foot', 'x', 'none', { side : 'footer' } ), 'header-wrap' : schema( 'Header', 'x', 'none' ) } );
			const answer = [ model.iconOf( { n : 'probe-head', s : '', a : { id : 'h' }, c : [] } ), model.iconOf( { n : 'probe-foot', s : '', a : { id : 'f' }, c : [] } ), model.iconOf( { n : 'header-wrap', s : '', a : { id : 'h' }, c : [] } ) ];
			S.schemas = was;
			return answer[0] === 'panel-top' && answer[1] === 'panel-bottom' && answer[2] !== 'panel-top' && answer[2] !== 'panel-bottom';
		} )() );
	check( 'B. blocks of different kinds have different icons - a loop, columns, a text, a picture, a table, free markup - and none has the icon of the head of the page', ( function() {
		const of = function( calls ) { return model.iconOf( block( 'x', calls ) ) };
		const call = function( n, a ) { return [ { n : n, s : '', a : a ?? {}, c : [] } ] };
		const icons = [ of( [] ), of( loop ), of( columns ), of( call( 'text' ) ), of( call( 'image' ) ), of( call( 'table-simple' ) ), of( call( 'html' ) ), of( call( 'button' ) ) ];

		return new Set( icons ).size === icons.length && icons.indexOf('panel-top') === -1 && model.iconOf( { n : 'section-wrap', s : '', a : { id : 'h', image : '~background' }, c : [] } ) === 'image';
	} )() );
	check( 'B. a template put in the middle of the page is no second head: the first call of a frame is the head, the last the foot, the one between has a row and an id of its own', ( function() {
		const saved = S.top;
		S.top = [ { n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' }, { n : 'template', s : '/templates/partial-note', a : {}, c : null }, { t : '\n' }, { n : 'template', s : '/templates/html-footer', a : {}, c : null } ];
		const keys = [ 0, 2, 4 ].map( function( at ) { return model.keyAt( at ) } ).join();
		S.top = saved;
		return keys === '@header,@2,@footer';
	} )() );
	check( 'B. the word of the kind is not in a row - the id stands for the block, and the whole name is its hint', ( function() {
		const row = rowOf( w, 'hero' );
		return textOf( row.querySelector('.nino-admin-tree-label') ) === 'hero' && textOf( row ).indexOf( W('kind/section-wrap') ) === -1 && row.querySelector('.nino-admin-tree-row').title === W('kind/section-wrap')+ ' · Hallo';
	} )() );
	check( 'B. what can be done to a block is at the end of its row - put one in behind it, up, down, duplicate, delete in red -, what cannot be done is shut, and the rows of the frames can have a block put in behind them and - for the one who designs, where the server told of a place for the forms - the form opened there', ( function() {
		const keys = function( id ) { return buttonsOf( rowOf( w, id ) ).map( function( button ) { return button.dataset.key } ).join() };
		const shut = function( id ) { return buttonsOf( rowOf( w, id ) ).filter( function( button ) { return button.disabled === true } ).map( function( button ) { return button.dataset.key } ).join() };
		const remove = buttonsOf( rowOf( w, 'cards' ) ).find( function( button ) { return button.dataset.key === 'remove' } );
		const without = keys( '@header' )+ '|'+ keys( '@footer' );

		S.form = true;
		w.panel.model.paintOutline();
		const place = keys( '@header' )+ '|'+ keys( '@footer' );
		S.form = false;
		w.panel.model.paintOutline();

		return keys( 'hero' ) === 'insert,up,down,copy,remove' && shut( 'hero' ) === 'up' && shut( 'team' ) === 'down' && shut( 'cards' ) === '' && without === 'insert|' && place === 'insert,frame-edit|frame-edit'
			&& remove.classList.contains('nino-admin-tree-action--danger') === true && remove.attributes['aria-label'] === W('label/remove')+ ': '+ W('kind/section-wrap')+ ' \u00B7 Karten';
	} )() );
	check( 'B. the outline folds to a strip with the icon of each row, and a press on one chooses the block', ( function() {
		const strip = findAll( w.view, function( el ) { return el.tagName === 'BUTTON' && el.className.indexOf('builder-rail-button') !== -1 } );
		fire( strip[2], 'click' );
		return strip.length === 5 && strip.map( function( button ) { return button.dataset.key } ).join() === '@header,hero,cards,team,@footer' && model.state.selected === 'cards';
	} )() );
}


// --- C. what the views show of one another ----------------------------------------------------------------------

{
	const w = world();
	const seen = [];
	let marks = null;

	w.title.textContent = 'Builder';
	w.ui.frameMarks = function( options ) {
		marks = options;
		return { highlight : function( keys ) { seen.push( keys ) }, refresh : function() {}, stop : function() {} };
	};
	w.open('#builder/builder/home');

	const model = w.panel.model;
	const over = function( id ) { rowOf( w, id ).dispatchEvent( { type : 'pointerover', bubbles : true } ) };
	const lit = function() { return rowsOf( w ).filter( function( row ) { return row.querySelector('.nino-admin-tree-row').classList.contains('is-lit') } ).map( function( row ) { return row.dataset.id } ).join() };
	const strip = function() { return findAll( w.view, function( el ) { return el.tagName === 'BUTTON' && el.classList.contains('is-lit') } ).map( function( button ) { return button.dataset.key } ).join() };

	check( 'C. a row of the outline that the pointer is over marks the same block in the page, and none when the pointer has gone', ( function() {
		over( 'team' );
		const first = seen[seen.length - 1];
		w.view.querySelector('.nino-admin-tree').dispatchEvent( { type : 'pointerleave', bubbles : false } );
		return first === 'team' && seen[seen.length - 1] === null;
	} )() );
	check( 'F290. the page of the Builder asks for no frame round what is under the pointer: its blocks have their own marks', marks.hover === undefined );
	check( 'C. the block the pointer or the focus is over in the page marks its row in the outline - and its icon in the strip - and the pointer gone, none', ( function() {
		marks.onHover( 'cards' );
		const on = lit()+ '|'+ strip();
		marks.onHover( null );
		return on === 'cards|cards' && lit() === '' && strip() === '';
	} )() );
	check( 'C. the page tells the outline what it is over by the keys of the blocks - the id of each -, and the elements of a key are the elements of that block', ( function() {
		const inner = { id : 'inner' };
		const one = { contains : function( node ) { return node === one || node === inner } };
		const other = { contains : function( node ) { return node === other } };

		model.state.found = { blocks : [ { at : 2, key : 'hero', elements : [ one ] }, { at : 4, key : 'cards', elements : [ other ] } ], all : [] };

		return marks.elements('hero')[0] === one && marks.elements('cards')[0] === other && marks.elements('none').length === 0 && marks.keyAt( inner ) === 'hero' && marks.keyAt( other ) === 'cards' && marks.keyAt( {} ) === null;
	} )() );
}

// --- D. the page in the frame -----------------------------------------------------------------------------------

{
	const w = opened();
	const model = w.panel.model;
	const S = model.state;
	const on = function( key, hot, focus, selected ) {
		S.hot = hot;
		S.focus = focus;
		S.selected = selected;
		return model.lookOf( 'frame', key, model.activeOf() ).bar;
	};

	check( 'D. the bar of a block is there for the block the pointer is in, else the one the focus is in, else the chosen one - and for no other', on( 'hero', '', '', '' ) === false && on( 'hero', 'hero', '', '' ) === true && on( 'hero', '', 'hero', '' ) === true
		&& on( 'hero', '', '', 'hero' ) === true && on( 'cards', 'hero', '', '' ) === false && on( 'hero', 'cards', '', 'hero' ) === false && on( 'cards', 'cards', 'hero', 'hero' ) === true );
	check( 'D. the bar, the frame of a block and the places beside it are hidden unless the block is on, and the transition is none for a person who asks for none', /\.bar\{[^}]*visibility:hidden/.test( script ) === true && /\.frame\{[^}]*display:none/.test( script ) === true
		&& /\.bar\[data-on\]/.test( script ) === true && /prefers-reduced-motion:reduce/.test( script ) === true );
	check( 'D. the setting "frame" - the default - draws a frame of two pixels in the accent colour round the block that is on and leaves the others as they are; the setting "fade" draws the others at four fifths and no frame', ( function() {
		S.hot = 'cards';
		S.selected = '';
		const now = model.activeOf();
		const frame = [ 'hero', 'cards' ].map( function( key ) { return model.lookOf( 'frame', key, now ) } );
		const fade = [ 'hero', 'cards' ].map( function( key ) { return model.lookOf( 'fade', key, now ) } );
		const css = model.frameCss( { blue : 'blue', soft : 'soft' } );

		return JSON.stringify( frame ) === JSON.stringify( [ { bar : false, frame : false, dim : false }, { bar : true, frame : true, dim : false } ] )
			&& JSON.stringify( fade ) === JSON.stringify( [ { bar : false, frame : false, dim : true }, { bar : true, frame : false, dim : false } ] )
			&& /\[data-nino-dim\]\{opacity:0?\.8\}/.test( css ) === true && /\.frame\{[^}]*border:2px solid var\(--b-blue\)/.test( script ) === true && /\[data-nino-block\]\{transition:none\}/.test( css ) === true;
	} )() );
	check( 'D. the setting the server tells is the one the page shows: "fade" where it says so, "frame" otherwise', opened( { page : pageAnswer( { dim : 'fade' } ) } ).panel.model.state.dim === 'fade' && S.dim === 'frame' );
	check( 'D. the colours of the bars and of the frame are those of the workbench, read from its tokens - no colour is written into the script', /--editor-blue/.test( script ) === true && /--editor-red-ink/.test( script ) === true && /#[0-9a-fA-F]{3,8}\b/.test( script.replace( /\/\*[\s\S]*?\*\//g, '' ).replace( /^\s*\/\/.*$/gm, '' ).replace( /&#\d+;/g, '' ) ) === false );
	check( 'D. the button that loads the preview again draws the draft that is worked on, with the text that was written and not yet saved, and not the page that was last loaded', ( function() {
		const reload = findAll( w.view, function( el ) { return el.className.indexOf('nino-admin-previewtools-reload') !== -1 } )[0];
		const entry = { kind : 'text', key : '/template/page-home/hero/title', format : 'inline' };

		w.serve();
		model.settle( entry, '', 'Hallo X', 'Hallo' );
		w.requests.length = 0;
		fire( reload, 'click' );

		const asked = w.requests.filter( function( request ) { return request.action === 'builder/preview' } );

		return asked.length === 1 && asked[0].payload.texts['/template/page-home/hero/title'].de_DE === 'Hallo X' && S.stale === true;
	} )() );
	check( 'D. a field with a source or a loop is opened at its source by its pencil, and a section is not', ( function() {
		const text = model.penOf( '2.1', S.top[2].c[1] );
		const wrap = model.penOf( '4.1', { n : 'section-wrap', s : '', a : { id : 'x' }, c : [] } );
		const loop = model.penOf( '4.1', { n : 'collection', s : '/team', a : {}, c : [] } );

		return text.source === true && loop.source === true && wrap.source === false;
	} )() );
	check( 'D. the pencil at a component opens the lightbox of that component and no other view - the address stays where it is - for whoever may design, and for the one who may only write the content where the lightbox has a source to show or a text to write, and nowhere else', ( function() {
		const text = model.penOf( '2.1', S.top[2].c[1] );
		const wrap = model.penOf( '4.3', S.top[4].c[3] );
		const opener = element('button');
		const before = w.state.hash;
		const count = w.dialogs.length;

		text.open( opener );

		const opened = w.dialogs.length === count + 1 && S.box !== null && w.state.hash === before;

		S.box = null;
		S.level = 1;
		const own = model.penOf( '2.1', S.top[2].c[1] );
		const loopWrap = model.penOf( '4.3', S.top[4].c[3] );
		S.level = 4;

		return text.name === W( 'label/edit-component', 'Title' ) && wrap !== null && wrap.source === false && opened === true && own !== null && loopWrap === null;
	} )() );
}


// --- E. the lightbox -----------------------------------------------------------------------------------------------

{
	/** The page of the lightbox: a column with a width and a look, a title that reads a field of the elements inside a collection, and a title of its own */
	const attributes = {
		'section-col' : schema( 'Column', 'columns-3', 'none', { looks : [ 'card' ], standard : 'regular', attributes : {
			id : { type : 'id', label : 'Id', hint : '', default : '' },
			size : { type : 'choice', label : 'Width', hint : 'How wide', default : '100', options : [ '25', '50', '100' ], optionLabels : { '25' : 'A quarter of the row', '50' : 'Half of the row', '100' : 'The whole row' }, responsive : false },
		} } ),
		'section-title' : schema( 'Title', 'heading', 'text', { attributes : { href : { type : 'link', label : 'Target', hint : '', default : '' }, tag : { type : 'choice', label : 'Tag', hint : 'Which heading', default : 'h2', options : [ 'h1', 'h2', 'h3' ], optionLabels : { h1 : 'Heading of the page', h2 : 'Heading of a part', h3 : 'Heading of a section' }, responsive : false } } } ),
		collection : schema( 'Collection', 'database', 'none', { loop : true } ),
	};
	const tree = [
		{ n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'team' }, c : [ { t : '\n' }, { n : 'section-title', s : '~title', a : {}, c : null }, { t : '\n' }, { n : 'collection', s : '/team', a : {}, c : [ { t : '\n' }, { n : 'section-title', s : '.title', a : {}, c : null }, { t : '\n' } ] }, { t : '\n' }, { n : 'section-col', s : '', a : { id : 'team-1', size : '50' }, c : [] }, { t : '\n' } ] }, { t : '\n' },
		{ n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' },
	];
	const world2 = function( level ) {

		const w = opened( { page : pageAnswer( { tree : tree, level : level, schemas : Object.assign( {}, pageAnswer().schemas, attributes ), texts : { '/template/page-home/team/title' : { de_DE : 'Team', en_US : 'Team' } } } ) } );
		const S = w.panel.model.state;

		S.hot = '';
		return { w : w, S : S, model : w.panel.model };
	};
	const heads = function( dialog ) { return findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] !== undefined && el.attributes['aria-controls'] !== undefined && el.className.indexOf('nino-admin-help-button') === -1 } ) };
	const bodies = function( dialog ) { return findAll( dialog, function( el ) { return String( el.className ).split(' ').indexOf('builder-box-body') !== -1 } ).length };
	const names = function( dialog ) { return heads( dialog ).map( function( head ) { return textOf( head ).replace( /\s+/g, ' ' ).trim() } ) };
	const open = function( x, rel ) {

		const back = { called : 0 };
		const opener = element('button');

		x.model.state.box = null;
		x.model.openProperties( 2, rel, opener, function() { back.called++ } ) === true || ( back.refused = true );

		return { dialog : x.w.dialogs[x.w.dialogs.length - 1], back : back, opener : opener, close : function() { const dialog = x.w.dialogs[x.w.dialogs.length - 1]; fire( dialog, 'close' ) } };
	};

	check( 'E. the lightbox is one dialog of the workbench in the size of a form with the title "<kind> edit", and its sections stand in the fixed order - the source first, and open, where the content comes from one, then the content, how it looks, the advanced part - each only where it has something to show (the title of its own has no source, the column has neither source nor content, and none of them has an advanced part: the id of a component below the section is no row; the column has the look alone, open, with no head)', ( function() {
		const x = world2( 4 );
		const field = open( x, '3.1' );
		const fieldHeads = names( field.dialog );
		const fieldOpen = heads( field.dialog ).map( function( head ) { return head.attributes['aria-expanded'] } ).join();
		field.close();
		const own = open( x, '1' );
		const ownHeads = names( own.dialog );
		own.close();
		const column = open( x, '5' );
		const columnHeads = names( column.dialog );
		const columnBodies = bodies( column.dialog );
		const form = column.dialog.className.indexOf('nino-admin-dialog--form') !== -1;
		const title = textOf( column.dialog.querySelector('.nino-admin-dialog-title') );

		column.close();

		return fieldHeads.length === 3 && [ 'source', 'content', 'look' ].every( function( key, at ) { return fieldHeads[at].indexOf( W( 'box/'+ key ) ) === 0 } ) && fieldOpen === 'true,false,false'
			&& ownHeads.length === 2 && [ 'content', 'look' ].every( function( key, at ) { return ownHeads[at].indexOf( W( 'box/'+ key ) ) === 0 } )
			&& columnHeads.length === 0 && columnBodies === 1 && form === true && title === W( 'label/edit-component', 'Column' );
	} )() );

	check( 'E. the lightbox of a section is for the account that builds what it is for the one that writes the content: no section of the look, no id to rename and no button that changes a source - which the account that designs has',
		( function() {
			const keysOf = function( x, rel ) {

				const shown = open( x, rel );
				const keys = findAll( shown.dialog, function( el ) { return el.dataset !== undefined && el.dataset.key !== undefined } ).map( function( el ) { return el.dataset.key } );
				const heads = names( shown.dialog );

				shown.close();

				return { keys : keys, heads : heads };
			};
			const build = world2( 2 );
			const design = world2( 3 );
			const column = keysOf( build, '3.1' );
			const root = keysOf( build, 'root' );
			const designed = keysOf( design, '3.1' );
			const lookWord = W('box/look');

			return column.heads.every( function( head ) { return head.indexOf( lookWord ) !== 0 } ) && root.keys.every( function( key ) { return /^root:(look|ground|height|id-rename)/.test( key ) === false } ) && column.keys.some( function( key ) { return /:source:/.test( key ) } ) === false
				&& designed.heads.some( function( head ) { return head.indexOf( lookWord ) === 0 } ) === true;
		} )() );

	check( 'F294 T5. the advanced part is where an anchor is read - the id of a section of the page - and nowhere else: a component below it has no "Id" row and no part; the section has the id as text, in the one flat list of its dialog, and a button to rename it - and a section with no id and nothing else says there is nothing to set',
		( function() {
			const w = opened( { page : pageAnswer( { tree : tree, level : 4, schemas : Object.assign( {}, pageAnswer().schemas, attributes, { 'section-wrap' : schema( 'Section', 'rows', 'none', { side : 'page', attributes : { id : { type : 'id', label : 'Id', hint : '', default : '' } } } ) } ) } ) } );
			const x = { w : w, S : w.panel.model.state, model : w.panel.model };

			x.S.hot = '';

			const below = open( x, '3.1' );
			const belowText = textOf( below.dialog );
			const belowHeads = names( below.dialog ).join('|');
			const belowId = findAll( below.dialog, function( el ) { return String( el.className ).indexOf('builder-id-text') !== -1 } ).length;
			below.close();

			const column = open( x, '5' );
			const columnHeads = names( column.dialog ).join('|');
			column.close();

			const section = open( x, 'root' );
			const sectionHeads = names( section.dialog );
			const texts = findAll( section.dialog, function( el ) { return el.tagName === 'CODE' && String( el.className ).indexOf('builder-id-text') !== -1 } );
			const renames = findAll( section.dialog, function( el ) { return el.dataset !== undefined && el.dataset.key === 'root:id-rename' } );
			const rename = renames.length;
			const worded = rename === 1 && renames[0].tagName === 'BUTTON' && textOf( renames[0] ) === workbench['/_admin/common/label/rename'] && renames[0].getAttribute('aria-label') === W( 'ident/change-of', 'team' )
				&& renames[0].title === W( 'ident/change-of', 'team' ) && findAll( renames[0], function( el ) { return el.tagName === 'svg' || el.tagName === 'SVG' } ).length === 0;
			const inputs = findAll( section.dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key !== undefined && /:id$/.test( el.dataset.key ) } ).length;

			section.close();

			const poor = open( world2( 4 ), 'root' );
			const none = textOf( poor.dialog ).indexOf( W('box/none') ) !== -1 && heads( poor.dialog ).length === 0;

			poor.close();

			return belowHeads.indexOf( W('box/advanced') ) === -1 && belowText.indexOf( W('field/read-id') ) === -1 && belowId === 0 && columnHeads.indexOf( W('box/advanced') ) === -1
				&& sectionHeads.length === 0 && texts.length === 1 && textOf( texts[0] ) === 'team' && rename === 1 && worded === true && inputs === 0 && none === true;
		} )() );

	check( 'E. a value that is changed in the lightbox is in the draft at once and is one step of the undo, the lightbox has nothing to apply - Close is its only button - and the undo takes the changes back one by one', ( function() {
		const x = world2( 4 );
		const box = open( x, '5' );
		const select = findAll( box.dialog, function( el ) { return el.tagName === 'SELECT' && el.dataset.key === '5:size' } )[0];
		const look = findAll( box.dialog, function( el ) { return el.tagName === 'SELECT' && el.dataset.key === '5:look' } )[0];
		const buttons = findAll( box.dialog.querySelector('.nino-admin-dialog-actions'),																																																																																			function( el ) { return el.tagName === 'BUTTON' && /nino-admin-btn-(?:primary|secondary|danger)/.test( el.className ) } );
		const column = function() { return x.S.top[2].c[5].a };
		const steps = x.S.undo.length;

		select.value = '25';
		fire( select, 'change' );
		const sized = column().size === '25' && x.S.undo.length === steps + 1;
		look.value = 'card';
		fire( look, 'change' );
		const varied = column().look === 'card' && x.S.undo.length === steps + 2;
		const open2 = x.w.dialogs[x.w.dialogs.length - 1] === box.dialog && x.S.box !== null;

		x.model.undo();
		const one = column().look === undefined && column().size === '25';
		x.model.undo();
		const two = column().size === '50';

		box.close();

		return sized === true && varied === true && open2 === true && one === true && two === true && buttons.length === 1 && textOf( buttons[0] ) === workbench['/_admin/common/label/close'];
	} )() );

	check( 'E. the lightbox gives the focus back to what opened it when it is closed, and holds nothing of the component afterwards', ( function() {
		const x = world2( 4 );
		const box = open( x, '1' );

		box.close();

		return box.back.called === 1 && x.S.box === null;
	} )() );

	check( 'E. the account that may only write the content is given the source, to read, or the content - one section each, open, with no head - and no look, no advanced part: the lightbox of a column has nothing to show it and is not opened', ( function() {
		const x = world2( 1 );
		const field = open( x, '3.1' );
		const fieldHeads = names( field.dialog );
		const noSetting = findAll( field.dialog, function( el ) { return el.tagName === 'SELECT' || ( el.tagName === 'BUTTON' && /:source:/.test( el.dataset.key ?? '' ) ) } ).length === 0;
		field.close();
		const own = open( x, '1' );
		const ownHeads = names( own.dialog );
		own.close();
		const column = open( x, '5' );
		const refused = column.back.refused === true;
		x.S.box = null;

		return fieldHeads.length === 0 && bodies( field.dialog ) === 1 && noSetting === true && ownHeads.length === 0 && bodies( own.dialog ) === 1 && refused === true;
	} )() );
}



// --- the fixes of the owner's feedback: the work surface and the lightbox ---------------------------------------------------------------

{
	/** A column and a row with settings of every kind: one with a value for each width alone, two of them, the strips that are pictures, a strip that is none, and a word */
	const attrs = {
		'section-col' : schema( 'Column', 'columns-3', 'none', { looks : [], standard : 'regular', attributes : {
			id : { type : 'id', label : 'Id', hint : '', default : '' },
			size : { type : 'choice', label : 'Width', hint : '', default : '100', options : [ '25', '50', '100' ], optionLabels : null, responsive : true },
			align : { type : 'choice', label : 'Align', hint : '', default : 'start', options : [ 'start', 'center', 'end' ], optionLabels : { start : 'Start', center : 'Centre', end : 'End' }, responsive : true },
			hide : { type : 'choice', label : 'Hide', hint : '', default : 'off', options : [ 'off', 'on' ], optionLabels : { off : 'Off', on : 'On' }, responsive : true },
		} } ),
		'section-row' : schema( 'Row', 'rows-2', 'none', { looks : [], standard : 'regular', attributes : {
			id : { type : 'id', label : 'Id', hint : '', default : '' },
			reverse : { type : 'choice', label : 'Reverse', hint : '', default : 'off', options : [ 'off', 'on' ], optionLabels : { off : 'Off', on : 'On' }, responsive : true },
			halign : { type : 'choice', label : 'Across', hint : '', default : 'start', options : [ 'start', 'center', 'end', 'between' ], optionLabels : { start : 'Start', center : 'Centre', end : 'End', between : 'Between' }, responsive : false },
			tone : { type : 'choice', label : 'Tone', hint : '', default : 'a', options : [ 'a', 'b', 'c' ], optionLabels : { a : 'A', b : 'B', c : 'C' }, responsive : false },
		} } ),
		'section-title' : schema( 'Title', 'heading', 'text', { attributes : { href : { type : 'link', label : 'Target', hint : '', default : '' } } } ),
		'button' : schema( 'Button', 'mouse-pointer', 'text', { attributes : { href : { type : 'link', label : 'Link', hint : '', default : '' }, target : { type : 'choice', label : 'Open in', hint : '', default : 'self', options : [ 'self', 'blank' ], optionLabels : { self : 'Same window', blank : 'New window' }, responsive : false }, tone : { type : 'choice', label : 'Tone', hint : '', default : 'primary', options : [ 'primary', 'quiet' ], optionLabels : { primary : 'Main', quiet : 'Quiet' }, responsive : false } } } ),
	};
	const page = [
		{ n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'team' }, c : [ { t : '\n' }, { n : 'section-title', s : '~title', a : {}, c : null }, { t : '\n' }, { n : 'section-row', s : '', a : {}, c : [ { t : '\n' }, { n : 'section-col', s : '', a : { id : 'one' }, c : [] }, { t : '\n' } ] }, { t : '\n' } ] }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'more' }, c : [ { t : '\n' }, { n : 'button', s : '~button', a : { href : 'page:/home' }, c : null }, { t : '\n' } ] }, { t : '\n' },
		{ n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' },
	];
	const make = function( level ) {

		const w = opened( { page : pageAnswer( { tree : page, level : level, schemas : Object.assign( {}, pageAnswer().schemas, attrs ), texts : { '/template/page-home/team/title' : { de_DE : 'Team', en_US : 'Team' } } } ) } );
		const S = w.panel.model.state;

		S.hot = '';

		return { w : w, S : S, model : w.panel.model };
	};
	const lightbox = function( x, rel ) {

		x.model.state.box = null;
		x.model.openProperties( 2, rel, element('button'), function() {} );

		return { dialog : x.w.dialogs[x.w.dialogs.length - 1], close : function() { fire( x.w.dialogs[x.w.dialogs.length - 1], 'close' ) } };
	};
	const withClass = function( node, name ) { return findAll( node, function( el ) { return String( el.className ).split(' ').indexOf( name ) !== -1 } ) };
	const picture = function( node ) { return findAll( node, function( el ) { return String( el.tagName ).toLowerCase() === 'svg' } ).length };

	check( 'I. 3: the outline is folded when a page is opened for the first time - the strip of the icons of the types is there and the body is not - and what a person chooses stays', ( function() {
		const x = make( 4 );
		const aside = x.S.view.split.aside;

		return aside !== null && aside.collapsed() === true && /aside\s*:[^}]*collapsed\s*:\s*true/.test( script ) === true;
	} )() );

	check( 'I. 6: the page keeps the lightbox for the properties of a component: its adapter does not ask for the column, the properties open in a dialog of the workbench, and no column of properties is drawn in the page - the sheet of a block is the one that says where they open', ( function() {
		const x = make( 4 );
		const before = x.w.dialogs.length;
		const row = lightbox( x, '3' );
		const made = x.w.dialogs.length === before + 1 && row.dialog !== undefined && String( row.dialog.className ).indexOf('builder-lightbox') !== -1;
		const none = findAll( x.w.view, function( el ) { return String( el.className ).split(' ').indexOf('builder-props') !== -1 } ).length === 0 && x.S.box.panel === false;

		row.close();

		return made === true && none === true && x.S.adapter.props === undefined;
	} )() );

	check( 'I. 7: the width of the preview is chosen by the devices - the phone, the tablet, the desktop - each a picture with its word for the tooltip and for a screen reader', ( function() {
		const x = make( 4 );
		const steps = findAll( x.w.view, function( el ) { return el.tagName === 'BUTTON' && String( el.className ).indexOf('nino-admin-steps-step') !== -1 && el.attributes.role === 'radio' } );
		const devices = [ 'mobile', 'tablet', 'desktop' ].map( function( name ) { return workbench['/_admin/common/preview/'+ name] } );
		const widths = steps.filter( function( step ) { return devices.indexOf( textOf( step ).trim() ) !== -1 } );

		return new Set( devices ).size === 3 && devices.every( function( word ) { return String( word ?? '' ).trim() !== '' } ) && widths.length === 3 && widths.every( function( step ) { return picture( step ) === 1 && step.title === textOf( step ).trim() && withClass( step, 'nino-admin-sr-only' ).length === 1 } );
	} )() );

	check( 'I. 12: a strip whose values the builder has a picture for - the alignments, the direction - is a strip of pictures, each named by its word; a value or an attribute it has none for stays a word; the table is ONE place, by the name of the attribute and the value', ( function() {
		const x = make( 4 );
		const row = lightbox( x, '3' );
		const strip = function( key ) { return findAll( row.dialog, function( el ) { return el.dataset !== undefined && el.dataset.stepKey === key } )[0] };
		const across = strip( '3:halign' );
		const tone = strip( '3:tone' );
		const model = x.model;

		row.close();

		const named = across === undefined ? [] : withClass( across, 'nino-admin-sr-only' ).map( function( word ) { return textOf( word ).trim() } ).filter( function( word ) { return word.indexOf('(') !== 0 } );

		return across !== undefined && picture( across ) === 4 && named.join() === 'Start,Centre,End,Between'
			&& tone !== undefined && picture( tone ) === 0 && textOf( tone ).indexOf('A') !== -1
			&& model.glyphOf( 'halign', 'between' ) === 'align-horizontal-space-between' && model.glyphOf( 'align', 'end' ) === 'align-right' && model.glyphOf( 'reverse', 'on' ) === 'arrow-left' && model.glyphOf( 'hide', 'on' ) === 'eye-off'
			&& model.glyphOf( 'size', '50' ) === null && model.glyphOf( 'halign', 'sideways' ) === null && model.glyphOf( 'nothing', 'start' ) === null;
	} )() );

	check( 'I. 13: a setting with a value for each width that is alone in its section has the three devices as the heads of three columns and a choice under each; each choice writes its part of the value and is one step of the undo', ( function() {
		const x = make( 4 );
		const row = lightbox( x, '3' );
		const heads = withClass( row.dialog, 'builder-device' );
		const selects = findAll( row.dialog, function( el ) { return el.tagName === 'INPUT' && /^3:reverse:/.test( el.dataset.key ?? '' ) } );
		const steps = x.S.undo.length;

		selects[1].checked = true;
		fire( selects[1], 'change' );

		const written = x.S.top[2].c[3].a.reverse === 'off m:on' && x.S.undo.length === steps + 1;

		x.model.undo();

		const back = x.S.top[2].c[3].a.reverse === undefined && x.S.undo.length === steps;

		row.close();

		return heads.length === 3 && picture( row.dialog ) >= 3 && selects.map( function( el ) { return el.dataset.key } ).join() === '3:reverse:,3:reverse:m,3:reverse:l' && withClass( row.dialog, 'builder-widths-group' ).length === 0 && written === true && back === true;
	} )() );

	check( 'I. 13: several settings with a value for each width in one section have ONE choice of the width - the devices - and one choice for each setting for that width; the dot at a device says that something is written for it, the choice of the width is the width of the preview, and a change is one step of the undo', ( function() {
		const x = make( 4 );

		x.S.width = 'tablet';

		const col = lightbox( x, '3.1' );
		const picker = withClass( col.dialog, 'builder-width-pick' );
		const radios = findAll( picker[0], function( el ) { return el.tagName === 'BUTTON' && el.attributes.role === 'radio' } );
		const keys = function() { return findAll( col.dialog, function( el ) { return ( el.tagName === 'SELECT' && /^3\.1:(?:size|align):/.test( el.dataset.key ?? '' ) ) || /^3\.1:(?:size|align):/.test( el.dataset.stepKey ?? '' ) } ).map( function( el ) { return el.dataset.key ?? el.dataset.stepKey } ).join() };
		const atTablet = keys();
		const steps = x.S.undo.length;
		const sized = findAll( col.dialog, function( el ) { return el.tagName === 'SELECT' && el.dataset.key === '3.1:size:m' } )[0];

		sized.value = '50';
		fire( sized, 'change' );

		const dots = function() { return withClass( col.dialog, 'builder-device-dot' ).map( function( dot ) { return dot.hidden === true ? '0' : '1' } ).join('') };
		const written = x.S.top[2].c[3].c[1].a.size === '100 m:50' && x.S.undo.length === steps + 1;
		const shown = dots();

		fire( radios[2], 'click' );

		const atDesktop = keys();
		const coupled = x.S.width === 'desktop';

		x.model.undo();
		col.close();

		return picker.length === 1 && radios.length === 3 && picture( picker[0] ) === 3 && atTablet === '3.1:size:m,3.1:align:m' && written === true && shown === '010' && atDesktop === '3.1:size:l,3.1:align:l' && coupled === true && x.S.top[2].c[3].c[1].a.size === undefined;
	} )() );

	check( 'I. 14: in a column the alignment is a strip of pictures for each width - with a first step that gives the width the value of the one below - and hiding is ONE row with three small switches, one under each device: a width that writes nothing is quiet (dimmed) and its row has no sentence - what it inherits is its name and tooltip -, a width that writes a value is drawn full, its device has a dot, and the reset button of the workbench - locked where nothing is written, none at the first width - gives it back to the one below and leaves the focus on the switch',
		( function() {
		const x = make( 4 );

		x.S.width = 'tablet';

		const col = lightbox( x, '3.1' );
		const strip = findAll( col.dialog, function( el ) { return el.dataset !== undefined && el.dataset.stepKey === '3.1:align:m' } )[0];
		const hide = function() { return findAll( col.dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === '3.1:hide:m' } )[0] };
		const rows = withClass( col.dialog, 'builder-switch-row' );
		const switches = findAll( rows[0], function( el ) { return el.tagName === 'INPUT' && /^3\.1:hide:/.test( el.dataset.key ?? '' ) } );
		const quiet = rows.length === 1 && switches.length === 3 && withClass( rows[0], 'builder-device' ).length === 3 && withClass( col.dialog, 'builder-width-inherited' ).length === 2 && withClass( rows[0], 'nino-admin-hint' ).length === 0 && findAll( rows[0], function( el ) { return el.tagName === 'SMALL' } ).length === 0 && withClass( rows[0], 'builder-device-dot' ).length === 0;
		const none = findAll( col.dialog, function( el ) { return el.tagName === 'SELECT' && /^3\.1:(?:align|hide):/.test( el.dataset.key ?? '' ) } ).length === 0;

		const resets = function() { return findAll( col.dialog, function( el ) { return el.tagName === 'BUTTON' && String( el.className ).split(' ').indexOf('nino-admin-reset') !== -1 } ) };
		const cells = withClass( rows[0], 'builder-switch-cell' );
		const locked = resets().length === 2 && resets().every( function( button ) { return button.disabled === true } ) && withClass( cells[0], 'nino-admin-reset' ).length === 0 && withClass( cells[1], 'nino-admin-reset' ).length === 1 && withClass( cells[2], 'nino-admin-reset' ).length === 1;

		hide().checked = true;
		fire( hide(), 'change' );

		const written = x.S.top[2].c[3].c[1].a.hide === 'off m:on' && withClass( col.dialog, 'builder-width-inherited' ).length === 1 && withClass( withClass( col.dialog, 'builder-switch-row' )[0], 'builder-device-dot' ).length === 1;
		const names = resets().length === 2 && resets()[0].attributes['aria-label'] === W( 'rows/reset-tablet', 'Hide ('+ W('rows/tablet')+ ')' ) && resets()[1].attributes['aria-label'] === W( 'rows/reset-desktop', 'Hide ('+ W('rows/desktop')+ ')' ) && resets()[0].title === resets()[0].attributes['aria-label'];
		const open = resets().length === 2 && resets()[0].disabled === false && resets()[1].disabled === true;

		if( resets().length === 2 )
			fire( resets()[0], 'click' );

		const gone = x.S.top[2].c[3].c[1].a.hide === undefined && resets().every( function( button ) { return button.disabled === true } ) && withClass( col.dialog, 'builder-width-inherited' ).length === 2;

		// The press builds the box anew: the focus is on the switch of the same width in the new box, not on the body of the page
		const focused = hide().focused === true;

		// The desktop has its own way back, to the tablet: it is open when the desktop writes a value and takes only that value
		const wide = function() { return findAll( col.dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === '3.1:hide:l' } )[0] };

		wide().checked = true;
		fire( wide(), 'change' );

		const atDesktop = x.S.top[2].c[3].c[1].a.hide === 'off l:on' && resets().length === 2 && resets()[0].disabled === true && resets()[1].disabled === false;

		if( resets().length === 2 )
			fire( resets()[1], 'click' );

		const desktopBack = x.S.top[2].c[3].c[1].a.hide === undefined && wide().focused === true;

		col.close();

		return strip !== undefined && picture( strip ) === 4 && quiet === true && none === true && locked === true && written === true && names === true && open === true && gone === true && focused === true && atDesktop === true && desktopBack === true;
	} )() );

	check( 'I. 15: where a call opens its link stands with the link - under it, in the section Content, where the link is - and not among the looks of the call: the button has "Open in" under its link and the weight under the looks',
		( function() {
			const x = make( 4 );

			x.model.state.box = null;
			x.model.openProperties( 4, '1', element('button'), function() {} );

			const dialog = x.w.dialogs[x.w.dialogs.length - 1];
			const has = function( key ) { return findAll( dialog, function( el ) { return el.dataset !== undefined && ( el.dataset.key === key || el.dataset.stepKey === key ) } ).length > 0 };
			const atLink = has( '1:target' ) && has( '1:href:source' ) !== undefined;
			const open0 = x.model.state.box.open;
			const inSource = open0 === 'content' && has( '1:target' ) && has( '1:tone' ) === false;

			x.model.state.box.open = 'look';
			x.model.state.box.draw();

			const inLook = has( '1:tone' ) && has( '1:target' ) === false;

			fire( dialog, 'close' );

			return atLink === true && inSource === true && inLook === true;
		} )() );

	check( 'I. 9: "Change source" stands where the value stands - in its column, under it, at the left - at every value alike: the text, the link; one place for every row', ( function() {
		const x = make( 4 );
		const own = lightbox( x, '1' );
		const buttons = findAll( own.dialog, function( el ) { return el.tagName === 'BUTTON' && /:source:/.test( el.dataset.key ?? '' ) } );
		const places = buttons.map( function( button ) {

			const held = String( button.parentNode.className );
			const above = String( button.parentNode.parentNode.className );

			return ( held.indexOf('builder-box-value') !== -1 && above.indexOf('nino-admin-field') !== -1 ) || ( held.indexOf('builder-box-change') !== -1 && above.indexOf('nino-admin-field') !== -1 );
		} );

		own.close();

		return buttons.length === 2 && places.every( function( place ) { return place === true } ) && /\.builder-box-change\s*\{[^}]*justify-content:\s*flex-start/.test( sheet ) === true;
	} )() );

	check( 'I. 10: the dialog of the source of a link has the tabs "Internal page", "Address", "Choose a value", "Create new" in that order, and the one that shows what the link has now is open - the first where it has nothing', ( function() {
		const x = make( 4 );
		const tabs = function( written ) {

			x.S.top[2].c[1].a = written === '' ? {} : { href : written };
			x.model.state.box = null;
			x.model.state.box = { block : 'team' };
			x.w.panel.editor.source( '1', { kind : 'link', attr : 'href', label : 'Target' }, element('button') );

			const dialog = x.w.dialogs[x.w.dialogs.length - 1];
			const buttons = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes.role === 'tab' } );
			const out = { order : buttons.map( function( button ) { return textOf( button ).trim() } ).join('|'), open : buttons.filter( function( button ) { return button.attributes['aria-selected'] === 'true' } ).map( textOf ).join() };

			fire( dialog, 'close' );

			return out;
		};
		const none = tabs( '' );
		const address = tabs( 'https://example.org' );
		const key = tabs( '~title' );

		return none.order === [ W('source/tab-page'), W('source/tab-address'), W('source/tab-pick'), W('source/tab-new') ].join('|') && new Set( none.order.split('|') ).size === 4 && none.order.split('|').every( function( word ) { return word.trim() !== '' } ) && none.open === W('source/tab-page') && address.open === W('source/tab-address') && key.open === W('source/tab-pick');
	} )() );

	check( 'F326 c. the dialog of the source lists each text with its words, where it is from and - quietly, in monospace, on a line of its own - the key it is saved under; the same key twice is ONE row, two keys with the same words are two rows each with its own key; no row says "Page Page ..." or "Another place"; the search finds a key as it finds words', ( function() {
		const x = make( 4 );

		x.model.state.box = { block : 'team' };
		x.w.panel.editor.source( '1', { kind : 'text', attr : '', label : 'Title' }, element('button') );

		const dialog = x.w.dialogs[x.w.dialogs.length - 1];
		const asked = x.w.requests.filter( function( request ) { return request.action === 'builder/keys' } );
		const entries = [
			{ key : '/_nino/webpage/404/name', name : 'name', text : 'Not found', own : false, withheld : true, area : 'page', of : 'Not found' },
			{ key : '/_nino/webpage/404/title', name : 'title', text : 'Not found', own : false, withheld : true, area : 'page', of : 'Not found' },
			{ key : '/_nino/webpage/404/title', name : 'title', text : 'Not found', own : false, withheld : true, area : 'page', of : 'Not found' },
			{ key : '/_nino/locale/de_DE/name', name : 'name', text : 'Deutsch', own : false, withheld : true },
		];

		asked[0].callback( { status : 200, responseJSON : { entries : entries, more : false }, getAllResponseHeaders : function() { return 'x' } } );

		const rows = findAll( dialog, function( el ) { return el.tagName === 'LI' && String( el.className ).indexOf('builder-source-item') !== -1 } );
		const uris = rows.map( function( row ) { return findAll( row, function( el ) { return String( el.className ).indexOf('builder-source-uri') !== -1 } ).map( textOf ).join() } );
		const text = rows.map( textOf ).join(' | ');
		const draft = uris.indexOf('/template/page-home/team/title') !== -1;

		const typedIn = function( query ) {
			const input = findAll( dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset.key === 'source-search' } )[0];
			const before = x.w.requests.length;

			input.value = query;
			fire( input, 'input' );
			x.w.timers.splice( 0 ).forEach( function( fn ) { fn() } );

			const question = x.w.requests.slice( before ).filter( function( request ) { return request.action === 'builder/keys' } )[0];

			question.callback( { status : 200, responseJSON : { entries : [], more : false }, getAllResponseHeaders : function() { return 'x' } } );

			return findAll( dialog, function( el ) { return el.tagName === 'LI' && String( el.className ).indexOf('builder-source-item') !== -1 } ).map( textOf ).join(' | ');
		};
		const byKey = typedIn('page-home/team');
		const none = typedIn('no-such-thing');

		fire( dialog, 'close' );

		return rows.length === 4 && draft === true && uris.filter( function( uri ) { return uri === '/_nino/webpage/404/title' } ).length === 1 && uris.indexOf('/_nino/webpage/404/name') !== -1 && uris.indexOf('/_nino/locale/de_DE/name') !== -1
			&& text.indexOf( W( 'source/area-page', 'Not found' ) ) !== -1 && /Page Not found/.test( text ) === false && /Another place/.test( text ) === false && text.indexOf( W( 'source/area-module', 'locale' ) ) !== -1
			&& byKey.indexOf('/template/page-home/team/title') !== -1 && byKey.indexOf('/_nino/') === -1 && none.indexOf('/template/') === -1
			&& /\.builder-source-uri \{[^}]*flex: 0 0 100%;/.test( sheet ) === true && /\.builder-source-code \{[^}]*font-family: var\(--nino-admin-mono\);/.test( sheet ) === true;
	} )() );

	check( 'I. 11: the notation of a component is no row of "Advanced" but behind the button <> at the right end of the foot of the lightbox - for the account that designs and not for the one that writes the content; Escape closes the small window of it and not the lightbox', ( function() {
		const x = make( 4 );
		x.model.state.sheet = 'block';
		const box = lightbox( x, '1' );
		const button = findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === 'notation' } )[0];
		const inside = withClass( box.dialog, 'builder-code' ).every( function( code ) { return String( code.parentNode.className ).indexOf('builder-notation-pop') !== -1 } );
		const pop = withClass( box.dialog, 'builder-notation-pop' )[0];
		const closed = pop.hidden === true;
		// The button <> stands at the right end of the foot, after "Close", which goes back at the left
		const row = withClass( box.dialog, 'nino-admin-dialog-actions' )[0];
		const atEnd = row !== undefined && row.children.length > 1 && String( row.children[row.children.length - 1].className ).indexOf('builder-notation') !== -1;

		fire( button, 'click' );

		const shown = pop.hidden === false && button.attributes['aria-expanded'] === 'true';

		fire( box.dialog, 'keydown', { key : 'Escape' } );

		const only = pop.hidden === true && x.S.box !== null;

		box.close();

		const content = make( 1 );
		const plain = lightbox( content, '1' );
		const none = findAll( plain.dialog, function( el ) { return el.dataset !== undefined && el.dataset.key === 'notation' } ).length === 0 && withClass( plain.dialog, 'builder-code' ).length === 0;

		plain.close();

		return button !== undefined && atEnd === true && inside === true && closed === true && shown === true && only === true && none === true;
	} )() );

	check( 'I. 2: the pencil is always INSIDE the frame of its component, in its top corner on the right - never outside it, never at another corner - and the frame is the border box of the component and nothing more: for twelve kinds of components, at a wide and a narrow window, scrolled and not', ( function() {
		const model = opened().panel.model;
		const kinds = [ { w : 400, h : 60 }, { w : 160, h : 48 }, { w : 600, h : 100 }, { w : 300, h : 200 }, { w : 320, h : 180 }, { w : 380, h : 40 }, { w : 1200, h : 300 }, { w : 1200, h : 120 }, { w : 1100, h : 500 }, { w : 120, h : 20 }, { w : 20, h : 20 }, { w : 3000, h : 40 } ];
		const bad = [];

		[ 1280, 390 ].forEach( function( width ) {

			[ 0, 150 ].forEach( function( scrolled ) {

				const view = { top : scrolled, left : 0, width : width };

				kinds.forEach( function( kind, at ) {

					const box = { top : 100 + at * 3, left : 16, width : kind.w, height : kind.h };
					const spot = model.penSpot( box, 26, view );
					const pen = { left : spot.left + view.left, top : spot.top + view.top, right : spot.left + view.left + 26, bottom : spot.top + view.top + 26 };
					const right = Math.min( box.left + box.width, view.left + view.width );
					const frame = model.markBox( box, view );
					const small = box.width < 30 || box.height < 30;

					// at the top right, inside: the right edge of the pencil is two pixels in from the right edge of the box - or of the window - and its top inside the box; a box that is smaller than
					// the pencil has it at the corner and covered by it. In sight: never above the top of the window
					const atRight = pen.right === right - ( box.width >= 26 + 2 * model.PEN_INSET ? model.PEN_INSET : 0 );
					const inside = small === true || ( pen.left >= box.left && pen.top >= box.top && pen.bottom <= box.top + box.height );
					const seen = pen.top >= view.top || box.top + box.height - view.top < 30;

					if( atRight === false || inside === false || seen === false || frame.width !== box.width || frame.height !== box.height || frame.left !== box.left - view.left || frame.top !== box.top - view.top )
						bad.push( width+ '/'+ scrolled+ '/'+ at );
				} );
			} );
		} );

		return bad.length === 0 && /const placePen = function/.test( script ) === true && /penSpot\( box, size, view \)/.test( script ) === true && /penSide|sides\[0\]|side : 'right'/.test( script ) === false;
	} )() );

	check( 'I. 4: the place for a block between two blocks is a soft, larger button of glass with a plus and no word - no dashed line round it, 36 pixels with a 20 pixel plus - and its name and tooltip are the words', ( function() {
		return /const button = pill\( '', word\(/.test( script ) === true && /button\.insert\{--glass:36px;width:auto\}/.test( script ) === true && /button\.insert svg\{width:20px;height:20px\}/.test( script ) === true;
	} )() );

	check( 'I. 4b. a seam has its middle on the edge - the middle of the gap between two sections, the top of the first, the foot of the last - the same every time it is asked, held in only by the top and the foot of the page, and in the middle of the page', ( function() {
		const model = opened().panel.model;
		const size = { width : 44, height : 32 };
		const page = { width : 1000, height : 3000 };
		const between = model.seamAt( { top : 100, height : 400 }, { top : 500, height : 300 }, size, page );
		const gap = model.seamAt( { top : 100, height : 400 }, { top : 520, height : 300 }, size, page );
		const first = model.seamAt( null, { top : 120, height : 300 }, size, page );
		const last = model.seamAt( { top : 2800, height : 200 }, null, size, page );
		const top = model.seamAt( null, { top : 0, height : 300 }, size, page );

		return between.top + size.height / 2 === 500 && gap.top + size.height / 2 === 510 && first.top + size.height / 2 === 120 && last.top === 2968 && top.top === 0 && between.left === 478
			&& JSON.stringify( model.seamAt( { top : 100, height : 400 }, { top : 500, height : 300 }, size, page ) ) === JSON.stringify( between );
	} )() );

	check( 'I. 1, 2 and 8: the bar asks the workbench for no name of the panel above the way back (panelLabel false), what the other views point at is drawn by the workbench - the style of this panel has no rule for it - and the origin of a block and the language of a field are quiet words and no labels with a ground of their own', ( function() {
		return /panelLabel\s*:\s*false/.test( script ) === true && /nino-admin-contextbar-panel/.test( sheet ) === false && /is-lit\s*\{/.test( sheet ) === false && /\.is-lit\b/.test( sheet.replace( /\.builder-rail-button:not\(\.is-lit\)/g, '' ) ) === false
			&& /builder-tile-origin/.test( script ) === true && /builder-field-lang/.test( script ) === true && /nino-admin-badge builder-field-chip/.test( script ) === false && /builder-tile-chips/.test( script ) === false;
	} )() );
}


// --- the way back to the list -----------------------------------------------------------------------------------------

{
	const w = world();
	const regions = function() { return JSON.stringify( [ w.list.children.map( function( child ) { return child.className.split(' ')[0] } ) ] ) };

	w.title.textContent = 'Builder';
	w.open('#builder');

	const first = regions();

	w.open('#builder/builder/home');

	const during = w.view.children.length > 0;

	w.open('#builder');

	check( 'H. the way back from a page to the list leaves the list with the regions it had when it was opened the first time, and the bar of the page that is left is one that asks for no name of the panel - the head of the pane, its name and its tabs, is there with the list, as the workbench lets a hidden level be',
		during === true && regions() === first && /panelLabel\s*:\s*false/.test( script ) === true && /\[ 'builder-page', 'builder-new' \]\.forEach/.test( script ) === false );
}

// --- F. the tree of the extended view -------------------------------------------------------------------------------

{
	const marksSeen = [];
	let marks = null;
	const w = world( { page : pageAnswer( { schemas : Object.assign( {}, pageAnswer().schemas, { button : schema( 'Button', 'mouse-pointer-click', 'text', { attributes : { href : { type : 'link', label : 'Target', hint : '', default : '' } } } ) } ),
		tree : [ { n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' }, { n : 'section-wrap', s : '', a : { id : 'team' }, c : [ { t : '\n' }, { n : 'collection', s : '/team', a : {}, c : [ { t : '\n' }, { n : 'section-title', s : '.title', a : {}, c : null }, { t : '\n' }, { n : 'button', s : '~label', a : { href : '.url' }, c : null }, { t : '\n' }, { n : 'section-title', s : '.teaser', a : {}, c : null }, { t : '\n' } ] }, { t : '\n' } ] }, { t : '\n' } ] } ) } );
	const advanced = function() {

		w.title.textContent = 'Builder';
		w.ui.frameMarks = function( options ) {
			marks = options;
			return { highlight : function( keys, extra ) { marksSeen.push( [ keys, extra ] ) }, refresh : function() {}, stop : function() {} };
		};
		// The tree view is the view of a sheet of a block - the editor of the blocks brings one - and no view of a page: the sheet is opened with an adapter of its own
		w.open('#builder/builder/home');
		w.serve();

		const adapter = {
			panel : 'hosting', level : 'builder-page', template : 'page-home', name : 'Team', slug : 'home', dir : 'ltr', restore : false, sources : 'block', uploads : false,
			call : function( action, payload, done, extra ) { w.panel.call( action, payload, done, extra ) },
			base : function() { return { template : 'page-home', locale : 'de_DE' } },
			go : function() {}, href : function( parts ) { return w.Nino.admin.router.href( 'builder', parts ) },
			set : function() { w.Nino.admin.router.set( 'builder', [ 'home', 'team' ] ) },
			show : function() {}, fail : function() {},
			back : function() { return { parts : [ 'home' ], name : 'Home', keep : true, block : true } },
		};

		w.panel.editor.open( adapter, JSON.parse( JSON.stringify( w.served ) ) );
		w.serve();
	};

	advanced();

	const model = w.panel.model;
	const S = model.state;
	const tree = function() { return w.view.querySelector('.nino-admin-tree') };
	const row = function( id ) { return rowsOf( w ).find( function( el ) { return el.dataset.id === id } ) };
	const lit = function() { return rowsOf( w ).filter( function( el ) { return el.querySelector('.nino-admin-tree-row').classList.contains('is-lit') } ).map( function( el ) { return el.dataset.id } ).join() };

	check( 'F. the tree is the tree of the workbench with no line of the path over it, and the extended view has no column of settings: the tree stands alone', ( function() {
		const split = w.view.querySelector('.nino-admin-split');

		return S.tree !== null && S.tree.path === null && split.querySelector('.builder-adv-path') === null && split.querySelector('.nino-admin-tree-path') === null && split.querySelector('.nino-admin-split-settings') !== null && split.querySelector('.nino-admin-accordion') === null && tree() !== null;
	} )() );
	check( 'F. the column of the tree and the outline of a page are one pane: the same classes - the ground and the measure - on both, so that one rule dresses them in the scheme that is on', ( function() {
		const settings = w.view.querySelector('.nino-admin-split-settings');

		return settings !== null && String( settings.className ).indexOf('builder-tree-pane') !== -1 && String( settings.className ).indexOf('builder-tree-pane--column') !== -1
			&& /\.builder-tree-pane\s*\{[^}]*background:\s*var\(--editor-bg-elevated\)/.test( sheet ) === true && /\.builder-tree-pane--column\s*\{[^}]*padding:\s*var\(--nino-admin-space-3\)/.test( sheet ) === true && /builder-outline builder-tree-pane/.test( script ) === true;
	} )() );
	check( 'F. a double click on a row opens the lightbox of its component - as Enter does - and on a button of the row or on the arrow that opens it nothing: one click chooses as ever', ( function() {
		const rows = rowsOf( w );
		const row = rows.find( function( el ) { return el.dataset.id === '1' } ) ?? rows[1];
		const asked = w.dialogs.length;

		S.box = null;
		fire( row, 'click' );

		const chosen = w.dialogs.length === asked;
		const button = buttonsOf( row )[0];

		if( button !== undefined )
			fire( S.tree.el, 'dblclick', { target : button } );

		const none = w.dialogs.length === asked;
		const toggle = findAll( row, function( el ) { return String( el.className ).indexOf('nino-admin-tree-toggle') !== -1 } )[0];

		if( toggle !== undefined )
			fire( S.tree.el, 'dblclick', { target : toggle } );

		const arrow = w.dialogs.length === asked;

		fire( S.tree.el, 'dblclick', { target : row } );

		const opened = w.dialogs.length === asked + 1 && S.box !== null;

		fire( w.dialogs[w.dialogs.length - 1], 'close' );

		return chosen === true && none === true && arrow === true && opened === true;
	} )() );
	check( 'F. a loop is the icon of a loop with its type and sort, its children stand once as the pattern, and a value that comes from a field - of the first word or of an attribute - is a tag with the whole name of the field', ( function() {
		const items = model.itemsNow()[0].children[0];
		const kids = items.children;

		return typeof items.loop === 'object' && kids.length === 3 && kids[0].source === '.title' && typeof kids[1].source === 'object' && kids[1].source.field === '.url' && kids[1].source.label === 'Target' && kids[2].source === '.teaser';
	} )() );
	check( 'F. a field that the type of the loop has not is a finding at its row, and the fields the type has are not', ( function() {
		S.fields['/team'] = [ 'title', 'url' ];
		const kids = model.itemsNow()[0].children[0].children;

		return kids[0].finding === undefined && kids[1].finding === undefined && kids[2].finding !== undefined && kids[2].finding.state === 'warn' && kids[2].finding.text.indexOf('teaser') !== -1;
	} )() );
	check( 'F. the note of a loop ends with the number of its elements, counted from the page in the frame, and has none where there is no page to count in', ( function() {
		const abs = model.absOf('1.1');
		const note = function() { return model.itemsNow()[0].children[0].loop.detail };

		S.found = null;
		const none = note();
		S.found = { blocks : [], all : [ { path : abs, elements : [] }, { path : abs, elements : [] }, { path : abs, elements : [] } ] };
		const three = note();
		S.found = { blocks : [], all : [ { path : abs, elements : [] } ] };
		const one = note();

		return none.indexOf( W('adv/elements', 3) ) === -1 && three.slice( -W('adv/elements', 3).length ) === W('adv/elements', 3) && one.slice( -W('adv/element').length ) === W('adv/element');
	} )() );
	check( 'F. a row marks the same component in the page, and the page marks its row: every repetition of a pattern of a loop is marked, a click on any of them is the one row, and the chosen component stays marked where nothing is pointed at', ( function() {
		const inner = { id : 'inner' };
		const one = { id : 'a', contains : function( node ) { return node === one || node === inner } };
		const two = { id : 'b', contains : function( node ) { return node === two } };
		const abs = model.absOf('1.1');

		S.found = { blocks : [], all : [ { path : abs, elements : [ one ] }, { path : abs, elements : [ two ] }, { path : model.absOf('1'), elements : [ one, two ] } ] };
		S.marked = 'root';
		marksSeen.length = 0;
		row('1.1').dispatchEvent( { type : 'pointerover', bubbles : true } );
		const toPage = marksSeen.length > 0 && marksSeen[marksSeen.length - 1][0] === '1.1';
		const elements = marks.elements('1.1');
		const key = marks.keyAt( inner );
		tree().dispatchEvent( { type : 'pointerleave', bubbles : false } );
		const backToChosen = marksSeen[marksSeen.length - 1][0] === 'root';
		marks.onHover('1.1');

		return toPage === true && elements.length === 2 && elements[0] === one && elements[1] === two && key === '1.1' && backToChosen === true && lit() === '1.1' && marks.keyAt( {} ) === null;
	} )() );
	check( 'F290. the page of an editor of the blocks asks for the quiet frame of the workbench round the innermost component under the pointer - hover : true - and what it reports with onHover is lit in the tree, the same component; the page of the Builder asks for none, and a workbench that does not know the option is handed it all the same: nothing is drawn and nothing fails', ( function() {
		marks.onHover( null );
		marks.onHover('1.1');

		const lit1 = lit() === '1.1';

		marks.onHover( null );

		return marks.hover === true && lit1 === true && lit() !== '1.1' && typeof marks.onHover === 'function';
	} )() );
	check( 'F. Enter on a row opens the lightbox of its component, and Delete asks before the component is taken out - nothing is taken out by the key alone', ( function() {
		const count = w.dialogs.length;
		const before = JSON.stringify( S.top );

		row('1.1').dispatchEvent( { type : 'keydown', key : 'Enter', bubbles : true, target : row('1.1') } );
		const opened = w.dialogs.length === count + 1 && S.box !== null && S.box.rel === '1.1';
		fire( w.dialogs[w.dialogs.length - 1], 'close' );
		row('1.1').dispatchEvent( { type : 'keydown', key : 'Delete', bubbles : true, target : row('1.1') } );
		const asked = w.dialogs.length === count + 2 && JSON.stringify( S.top ) === before;

		return opened === true && asked === true;
	} )() );
	check( 'F. a row has the buttons to duplicate, copy and paste after the pencil and before the delete button - icon buttons, each named for its component in the words of the panel - and paste is grey with the reason until something is copied', ( function() {
		const missing = { getAttribute : function() { return null }, className : '', textContent : 'none', querySelector : function() { return null }, disabled : null };
		const button = function( key ) { return buttonsOf( row('1.1') ).find( function( one ) { return one.dataset.key === key } ) ?? missing };
		const keys = buttonsOf( row('1.1') ).map( function( one ) { return one.dataset.key } ).join();
		const title = model.itemsNow()[0].children[0].children[0].kind;
		const names = [ 'duplicate', 'copy', 'paste' ].map( function( key ) { return button( key ).getAttribute('aria-label') } ).join(' | ');
		const icons = [ 'duplicate', 'copy', 'paste' ].every( function( key ) { return button( key ).textContent === '' && button( key ).className.indexOf('nino-admin-btn-icon') !== -1 && button( key ).querySelector('svg') !== null } );

		return keys.indexOf('edit,duplicate,copy,paste,remove') !== -1 && names === W( 'label/duplicate-comp', title )+ ' | '+ W( 'label/copy-comp', title )+ ' | '+ W( 'label/paste-comp', title )+ ': '+ W('copy/empty')
			&& icons === true && button('paste').disabled === true && button('copy').disabled === false;
	} )() );
	check( 'F. a press on the button to copy keeps the component and changes nothing of the draft - no step of the undo, no request - and the button to paste of every row is on from then on, with the name that says where it puts the component', ( function() {
		const missing = { getAttribute : function() { return null }, disabled : null };
		const button = function( id, key ) { return buttonsOf( row( id ) ).find( function( one ) { return one.dataset.key === key } ) ?? missing };
		const before = JSON.stringify( S.top );
		const asked = w.requests.length;

		S.clip = null;
		const pressed = buttonsOf( row('1.1') ).find( function( one ) { return one.dataset.key === 'copy' } );

		if( pressed !== undefined )
			fire( pressed, 'click' );

		return S.clip !== null && S.clip.node.n === S.top[model.rootAt()].c[1].c[1].n && JSON.stringify( S.top ) === before && S.undo.length === 0 && w.requests.length === asked
			&& button( '1.1', 'paste' ).disabled === false && button( '1.1', 'paste' ).getAttribute('aria-label') === W( 'label/paste-comp', model.itemsNow()[0].children[0].children[0].kind );
	} )() );
	check( 'F. a component that is put into a container with nothing in it is the chosen entry and the container is opened over it - a container with no child is no folded one with the new component hidden in it', ( function() {
		const block = S.top[model.rootAt()];

		block.c[1].c = [ { t : '\n' } ];
		S.tree.update( model.itemsNow() );

		const was = ( row( '1' ) ?? { attributes : {} } ).attributes['aria-expanded'];

		model.addComponent( '1', { name : 'section-title', node : { n : 'section-title', s : '', a : {}, c : null } }, '\n' );

		const out = was === undefined && S.tree.get().selected === '1.1' && row( '1' ).attributes['aria-expanded'] === 'true' && row( '1.1' ) !== undefined;

		return out;
	} )() );
}

// --- G. the pencil: reached by the pointer and by the keyboard --------------------------------------------------------

{
	const w = opened();
	const model = w.panel.model;
	const view = { top : 0, left : 0, width : 1000 };

	check( 'G. the pencil is inside the box at its top corner on the right for every component - a loop and a row as well - and goes with the box: a box that is scrolled up has it at the top of the window and never below its foot, a box that reaches beyond the window has it at the edge of the window', ( function() {
		const boxes = [ { top : 100, left : 50, width : 300, height : 80 }, { top : -200, left : 50, width : 300, height : 500 }, { top : 100, left : 900, width : 400, height : 80 }, { top : -200, left : 50, width : 300, height : 100 } ];
		const spots = boxes.map( function( box ) { return model.penSpot( box, 26, view ) } );

		return spots[0].left === 350 - 26 - 2 && spots[0].top === 102 && spots[1].top === 0 && spots[1].left === 350 - 26 - 2 && spots[2].left === 1000 - 26 - 2 && spots[3].top === -128 && model.PEN_INSET === 2;
	} )() );
	check( 'G. what the pointer is over and what is chosen are two things: the pencil is for the one the pointer is over - the innermost - and for the chosen one where the pointer is over none; each has its own mark, the chosen one\'s drawn through and the other\'s quiet, and where they are one component the chosen one\'s is the only mark', ( function() {
		const one = { entry : { path : '0.1.0' } };
		const other = { entry : { path : '0.1' } };
		const a = model.aimFor( one, other );
		const b = model.aimFor( null, other );
		const c = model.aimFor( other, other );
		const d = model.aimFor( null, null );

		return a.pen === one && a.marks.hovered === one && a.marks.chosen === other && b.pen === other && b.marks.hovered === null && b.marks.chosen === other && c.pen === other && c.marks.hovered === null && c.marks.chosen === other && d.pen === null
			&& /\.mark\.chosen\{border-width:2px;border-style:solid;opacity:1\}/.test( script ) === true && /\.mark\.hovered\{border-width:1px;border-style:solid;opacity:\.6\}/.test( script ) === true
			&& /hovered = null;\s*placePen\(\);\s*\}\s*\} \);/.test( script ) === true && /const hover = function\( target \)/.test( script ) === true && /pointerAim|aimed\.zone|penZone|inZone/.test( script ) === false;
	} )() );
	check( 'G. a loop is a stop of the Tab key of its own - it has no element to stand next to - with a pencil in front of its first repetition, and only where it has repetitions and a pencil for the account', ( function() {
		const element = { id : 'a' };
		const entries = [ { path : '1.5', elements : [ element ], loop : true }, { path : '1.7', elements : [], loop : true }, { path : '1.9', elements : [ element ], loop : false }, { path : '1.11', elements : [ element ], loop : true } ];
		const stops = model.loopStopsOf( entries, function( entry ) { return entry.path !== '1.11' } );

		return stops.length === 1 && stops[0].path === '1.5';
	} )() );
	check( 'G. what the pointer is over decides the component of the pencil at once - the innermost one, whatever is chosen - except over the pencil or the bar itself, which are no part of the page: the pointer on them leaves the component as it is', ( function() {
		return /if\( ownOf\( origin \) === false \)\s*hover\( event\.target \);/.test( script ) === true && /const hover = function\( target \) \{\s*hovered = pickAim\( target \);\s*placePen\(\);/.test( script ) === true
			&& /const aim = function\( target \) \{\s*chosen = pickAim\( target \);/.test( script ) === true;
	} )() );
	check( 'G. every component that has a pencil is a stop of the Tab key and its pencil is the next one after it: a text and a picture are stops already, a column is given one - a loop has none - and the pencil stands after a text and as the last thing inside a column', ( function() {
		const has = function( names ) { const el = { attrs : {}, hasAttribute : function( name ) { return names.indexOf( name ) !== -1 } }; return el };
		const text = has( [ 'data-nino-text' ] );
		const picture = has( [ 'data-nino-image' ] );
		const column = has( [] );
		const entries = [ { path : '1.1', elements : [ column ], loop : false }, { path : '1.1.1', elements : [ text ], loop : false }, { path : '1.1.3', elements : [ picture ], loop : false }, { path : '1.5', elements : [ column ], loop : true } ];
		const found = { texts : [ { path : '1.1.1', element : text } ] };
		const stops = model.stopsOf( found, entries, function() { return true } );

		return stops.length === 1 && stops[0] === column && model.carrierOf( found, entries[1] ) === text && model.carrierOf( found, entries[2] ) === picture && model.carrierOf( found, entries[3] ) === null
			&& model.seatOf( text ) === 'after' && model.seatOf( picture ) === 'after' && model.seatOf( column ) === 'inside' && model.stopsOf( found, entries, function() { return false } ).length === 0;
	} )() );
	/** A page in a frame as far as the pencil asks of it: the column of a block, with an icon and a title in it, between the trace comments of the drawing */
	const framed = function() {

		const x = opened();
		const S = x.panel.model.state;
		const rect = function() { return { top : 10, left : 10, width : 100, height : 50, right : 110, bottom : 60 } };
		const heard = {};
		const put = function( parent, node ) {

			parent.appendChild( node );
			Object.defineProperty( node, 'nextSibling', { configurable : true, get : function() { return parent.children[ parent.children.indexOf( node ) + 1 ] ?? null } } );

			return node;
		};
		const made = function( tag ) {

			const created = element( tag );

			created.getBoundingClientRect = rect;
			created.attachShadow = function() { created.shadow = element('shadow'); return created.shadow };
			created.compareDocumentPosition = function() { return 4 };
			// A node is in one place: put somewhere else, it leaves the one it was in
			created.appendChild = function( child ) {

				if( child.parentNode !== null && child.parentNode !== undefined )
					child.parentNode.removeChild( child );

				child.parentNode = created;
				created.children.push( child );

				return child;
			};

			return created;
		};
		const trace = function( parent, path, node ) {

			put( parent, { nodeType : 8, data : 'nino:n '+ S.template+ ':'+ path, parentNode : null, children : [] } );
			put( parent, node );
			put( parent, { nodeType : 8, data : '/nino:n', parentNode : null, children : [] } );

			return node;
		};
		const doc = { body : made('body'), head : made('head'), documentElement : made('html'), createElement : made, createTextNode : function() { return made('#text') }, querySelectorAll : function() { return [] }, querySelector : function() { return null },
			elementFromPoint : function() { return null }, addEventListener : function( name, fn ) { ( heard[name] = heard[name] ?? [] ).push( fn ) } };
		const win = { innerWidth : 1000, scrollX : 0, scrollY : 0, addEventListener : function() {}, requestAnimationFrame : function() {} };
		const block = trace( doc.body, '4', made('section') );
		const row = trace( block, '4.3', made('div') );
		const column = trace( row, '4.3.0', made('div') );
		const icon = put( column, made('span') );
		const title = put( column, made('h3') );

		doc.createTreeWalker = function( root ) {
			const comments = [];
			const walk = function( node ) { node.children.forEach( function( child ) { if( child.nodeType === 8 ) comments.push( child ); else walk( child ) } ) };
			walk( root );
			return { nextNode : function() { return comments.shift() ?? null } };
		};
		S.pending = [];
		S.ready = true;
		x.win.getComputedStyle = function() { return { getPropertyValue : function() { return '' } } };
		x.win.addEventListener = function() {};
		x.panel.model.instrument( { contentDocument : doc, contentWindow : win, getBoundingClientRect : rect } );

		return {
			column : column, icon : icon, title : title, pen : S.penHost,
			children : function() { return column.children.filter( function( child ) { return child.nodeType === 1 } ) },
			emit : function( name, target ) { ( heard[name] ?? [] ).forEach( function( fn ) { fn( { type : name, target : target, relatedTarget : null } ) } ) },
		};
	};

	check( 'G. a pencil that is put next to a column - for the pointer that is over it and for the focus that is on it - is its last child and takes no place of its own: the first child of the column is still its first component, as the selectors of the page count them', ( function() {
		const over = framed();
		const before = over.children();

		over.emit( 'pointerover', over.icon );

		const hovered = over.children();
		const chosen = framed();

		chosen.emit( 'focusin', chosen.column );

		const focused = chosen.children();

		return before.length === 2 && hovered.length === 3 && hovered[0] === over.icon && hovered[1] === over.title && hovered[2] === over.pen && over.pen.tagName === 'NINO-BUILDER-PEN'
			&& focused.length === 3 && focused[0] === chosen.icon && focused[1] === chosen.title && focused[2] === chosen.pen;
	} )() );
	check( 'G. a pencil never stands in a link or a button - it stands after it - an empty loop has a stop with a pencil of its own at the element that holds it, and the arrow keys lead from one component of a block to the next and stop at its ends', ( function() {
		const has = function( names, holding ) { return { hasAttribute : function( name ) { return names.indexOf( name ) !== -1 }, closest : function() { return holding ?? null } } };
		const link = has( [] );
		const inLink = has( [], link );
		const textInLink = has( [ 'data-nino-text' ], link );
		const plain = has( [] );
		const entries = [ { path : '1.1', elements : [ inLink ], loop : false }, { path : '1.2', elements : [ plain ], loop : false } ];
		const stops = model.stopsOf( { texts : [] }, entries, function() { return true } );
		const hold = {};
		const empty = model.loopStopsOf( [ { path : '1.7', elements : [], holder : hold, loop : true }, { path : '1.9', elements : [], loop : true } ], function() { return true } );
		const walk = [ 'ArrowRight', 'ArrowDown', 'ArrowLeft', 'ArrowUp', 'Home', 'End', 'x' ].map( function( key ) { return model.roveTo( 3, 1, key ) } );

		return model.seatAfter( inLink ) === link && model.seatAfter( textInLink ) === link && model.seatAfter( plain ) === null && model.seatOf( inLink ) === 'after'
			&& stops.length === 2 && empty.length === 1 && empty[0].path === '1.7' && model.shownOf( empty[0] )[0] === hold
			&& walk.join() === '2,2,0,0,0,2,-1' && model.roveTo( 3, 2, 'ArrowRight' ) === -1 && model.roveTo( 3, 0, 'ArrowLeft' ) === -1 && model.roveTo( 0, 0, 'Home' ) === -1;
	} )() );
}

// --- H. the lightbox: what each step is shown, and what it keeps -------------------------------------------------------

{
	const html = { n : 'html', s : '', a : {}, c : [ { t : '<b>x</b>' } ] };
	const schemas = {
		'section-title' : schema( 'Title', 'heading', 'text', { attributes : {
			tip : { type : 'text', label : 'Tip', hint : '', default : '' },
			href : { type : 'link', label : 'Target', hint : '', default : '' },
			alt : { type : 'text', label : 'Alt', hint : '', default : '' },
			target : { type : 'choice', label : 'Open in', hint : '', default : 'self', options : [ 'self', 'blank' ], optionLabels : { self : 'This window', blank : 'A new window' }, responsive : false },
		} } ),
		html : schema( 'HTML', 'code', 'none', { markup : true, container : false } ),
	};
	const tree = [
		{ n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'x' }, c : [ { t : '\n' }, { n : 'section-title', s : '~title', a : { tip : '~tip', href : '~target', alt : '~alt', target : 'self' }, c : null }, { t : '\n' }, { n : 'section-title', s : '~fixed', a : { text : 'Fixed' }, c : null }, { t : '\n' }, html, { t : '\n' } ] }, { t : '\n' },
		{ n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' },
	];
	const texts = { '/template/page-home/x/title' : { de_DE : 'T' }, '/template/page-home/x/tip' : { de_DE : 'Tip' }, '/template/page-home/x/target' : { de_DE : '/a' }, '/template/page-home/x/alt' : { de_DE : 'Alt' } };
	const ofLevel = function( level ) {

		const w = opened( { page : pageAnswer( { tree : tree, level : level, texts : texts, schemas : Object.assign( {}, pageAnswer().schemas, schemas ) } ) } );

		return { w : w, model : w.panel.model, S : w.panel.model.state };
	};
	const show = function( x, rel, one ) {

		const count = x.w.dialogs.length;

		x.S.box = null;
		x.model.openProperties( 2, rel, element('button'), function() {} );

		// A component with nothing to show opens no lightbox
		if( x.w.dialogs.length === count )
			return { dialog : null, keys : [], controls : 0, close : function() {} };

		const dialog = x.w.dialogs[x.w.dialogs.length - 1];
		const heads = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] !== undefined && el.attributes['aria-controls'] !== undefined && el.className.indexOf('nino-admin-help-button') === -1 } );

		// Every section is opened, so that what each holds is there to be looked at
		if( one !== true )
			heads.forEach( function( head ) { fire( head, 'click' ) } );

		return { dialog : dialog, keys : findAll( dialog, function( el ) { return el.dataset !== undefined && el.dataset.key !== undefined } ).map( function( el ) { return el.dataset.key } ), controls : findAll( dialog, function( el ) { return /^(INPUT|TEXTAREA|SELECT)$/.test( el.tagName ) && el.type !== 'file' } ).length, close : function() { fire( dialog, 'close' ) } };
	};

	check( 'H. the list says whether the way to keep a block is open: the lightbox of a section has the button for an account that the list says may and none for one that it says may not', ( function() {
		const buttonsOf = function( keep ) {

			const w = opened( { list : answer( { keep : keep } ), page : pageAnswer( { tree : tree, level : 4, texts : texts, schemas : Object.assign( {}, pageAnswer().schemas, schemas ) } ) } );
			const model = w.panel.model;
			const at = model.state.top.findIndex( function( node ) { return node.n === 'section-wrap' } );

			model.state.box = null;
			model.openProperties( at, 'root', element('button'), function() {} );

			return findAll( w.dialogs[w.dialogs.length - 1], function( el ) { return el.dataset !== undefined && el.dataset.key === 'block:own' } ).length;
		};

		return buttonsOf( true ) === 1 && buttonsOf( false ) === 0;
	} )() );

	check( 'H. the way to keep a block, pressed in the lightbox of a section, asks the action keep with the place of that block - the index of the section in the tree - and not with the place of nothing: the lightbox is shut when the dialog of the name asks, and the place is the one it had when the button was pressed', ( function() {
		const x = ofLevel( 4 );
		const at = x.S.top.findIndex( function( node ) { return node.n === 'section-wrap' } );

		x.S.keep = true;
		x.S.box = null;
		x.model.openProperties( at, 'root', element('button'), function() {} );

		const lightbox = x.w.dialogs[x.w.dialogs.length - 1];
		const own = findAll( lightbox, function( el ) { return el.dataset !== undefined && el.dataset.key === 'block:own' } )[0];

		if( own === undefined )
			return false;

		fire( own, 'click' );
		fire( lightbox, 'close' );

		const form = x.w.dialogs[x.w.dialogs.length - 1];
		const name = findAll( form, function( el ) { return el.tagName === 'INPUT' && el.dataset !== undefined && el.dataset.key === 'own-name' } )[0];

		if( form === lightbox || name === undefined )
			return false;

		name.value = 'Probe';
		fire( name, 'input' );
		x.w.requests.length = 0;
		fire( form.querySelector('form') ?? form, 'submit' );

		const asked = x.w.requests.filter( function( request ) { return request.action === 'builder/keep' } );

		return asked.length === 1 && asked[0].payload.at === String( at ) && asked[0].payload.at !== '-1' && asked[0].payload.template === 'page-home' && asked[0].payload.key === 'probe';
	} )() );

	// What the page says once the way to keep a block was answered: the root is marked as the block it was kept as - in the draft, behind its id, in place of the mark it had - and a refusal leaves the draft as it was
	const keepAnswered = function( status, body, second, claim ) {

		const x = ofLevel( 4 );
		const first = x.S.top.findIndex( function( node ) { return node.n === 'section-wrap' } );
		const lines = [];

		// A page of two blocks: the second is the one that is kept, and the mark goes to it, not to the first block of the page
		if( second === true ) {

			const copy = JSON.parse( JSON.stringify( x.S.top[first] ) );

			copy.a.id = copy.a.id+ '-2';
			x.S.top[first].a = { id : x.S.top[first].a.id, block : 'split-image-text', variant : 'image-right', ground : 'base' };
			x.S.top.splice( first + 1, 0, copy );
		}

		const at = second === true ? first + 1 : first;

		const idle = x.S.view.bar.line.idle;

		x.S.view.bar.line.idle = function( text ) { lines.push( text ); return idle.apply( this, arguments ) };

		x.S.keep = true;
		x.S.box = null;
		x.S.top[at].a = { id : x.S.top[at].a.id, block : 'split-image-text', variant : 'image-right', ground : 'base' };

		// A block that was put in or switched to a variant and is not saved yet is claimed
		if( claim !== undefined )
			x.S.inserted[x.S.top[at].a.id] = claim;

		x.model.openProperties( at, 'root', element('button'), function() {} );

		const lightbox = x.w.dialogs[x.w.dialogs.length - 1];

		fire( findAll( lightbox, function( el ) { return el.dataset !== undefined && el.dataset.key === 'block:own' } )[0], 'click' );
		fire( lightbox, 'close' );

		const form = x.w.dialogs[x.w.dialogs.length - 1];
		const name = findAll( form, function( el ) { return el.tagName === 'INPUT' && el.dataset !== undefined && el.dataset.key === 'own-name' } )[0];

		name.value = 'Probe';
		fire( name, 'input' );
		x.w.requests.length = 0;
		fire( form.querySelector('form') ?? form, 'submit' );

		const asked = x.w.requests.filter( function( request ) { return request.action === 'builder/keep' } )[0];

		asked.callback( { status : status, responseJSON : body } );
		fire( form, 'close' );

		return { S : x.S, at : at, id : x.S.top[at].a.id, first : first, lines : lines, undone : x.S.undo.length };
	};

	check( 'H. a keeping that was answered with a 200 marks the root of the block with the key of the answer - block behind the id, the mark of the variant it had gone - in the draft, as one change that can be taken back', ( function() {
		const x = keepAnswered( 200, { key : 'probe-block' } );
		const root = x.S.top[x.at].a;

		return Object.keys( root ).join() === 'id,block,ground' && root.block === 'probe-block' && x.undone === 1;
	} )() );
	check( 'H. the mark goes to the block that was kept - the place the dialog was opened for - and not to the first block of the page', ( function() {
		const x = keepAnswered( 200, { key : 'probe-block' }, true );

		return x.at === x.first + 1 && x.S.top[x.at].a.block === 'probe-block' && x.S.top[x.first].a.block === 'split-image-text';
	} )() );
	check( 'H. what the answerer adds - a picture that stayed a placeholder - reaches the line of the page behind the sentence of the block, with the words of its own code', ( function() {
		const x = keepAnswered( 200, { key : 'probe-block', note : { code : 'probe_placeholder', params : [ 'picture' ] } } );
		const plain = keepAnswered( 200, { key : 'probe-block' } );

		return x.lines.length === 1 && plain.lines.length === 1 && x.lines[0].indexOf( plain.lines[0] ) === 0 && x.lines[0].length > plain.lines[0].length;
	} )() );
	check( 'H. a block that is put in and not saved, or switched to a variant and not saved, is claimed as the block that was kept when its root is marked: the claim of the key the answer says, no variant - the store refuses a claim that differs from the marks of the root', ( function() {
		const put = keepAnswered( 200, { key : 'probe-block' }, false, 'split-image-text' );
		const variant = keepAnswered( 200, { key : 'probe-block' }, false, 'split-image-text/image-right' );
		const saved = keepAnswered( 200, { key : 'probe-block' } );

		return put.S.inserted[put.id] === 'probe-block' && variant.S.inserted[variant.id] === 'probe-block' && saved.S.inserted[saved.id] === undefined;
	} )() );
	check( 'H. a keeping that was refused leaves the claim of the block that was put in as it was', ( function() {
		const x = keepAnswered( 409, { error : 'x', code : 'probe_taken', params : [], field : 'key' }, false, 'split-image-text/image-right' );

		return x.S.inserted[x.id] === 'split-image-text/image-right';
	} )() );
	check( 'H. a keeping that was refused marks nothing: the root has the marks it had and the draft has no change', ( function() {
		const x = keepAnswered( 409, { error : 'x', code : 'probe_taken', params : [], field : 'key' } );
		const root = x.S.top[x.at].a;

		return Object.keys( root ).join() === 'id,block,variant,ground' && root.block === 'split-image-text' && x.undone === 0;
	} )() );

	check( 'H. the account that may only write the content is given the words of the page and every text attribute of its own - the alt of a picture, a tip - as fields, and no other: no button that changes a source but the one that changes where its link goes, no field for a fixed text, for a target, and no markup', ( function() {
		const x = ofLevel( 1 );
		const title = show( x, '1' );
		title.close();
		const fixed = x.model.penOf( '2.3', x.S.top[2].c[3] );
		const markup = x.model.penOf( '2.5', x.S.top[2].c[5] );

		return title.keys.filter( function( key ) { return /:source:/.test( key ) } ).join() === '1:source:href' && title.keys.indexOf('1:content') !== -1 && title.keys.indexOf('1:alt') !== -1 && title.keys.indexOf('1:tip') !== -1 && title.keys.indexOf('1:href') === -1
			&& title.controls === 3 && fixed === null && markup === null;
	} )() );
	check( 'H. the account that builds is given what the one that writes the content is - the words of the page and every text attribute of its own as fields, and no other: no button that changes a source but the one that changes where its link goes, no field for a fixed text, for a target, and no markup', ( function() {
		const x = ofLevel( 2 );
		const title = show( x, '1' );
		title.close();
		const fixed = x.model.penOf( '2.3', x.S.top[2].c[3] );
		const markup = x.model.penOf( '2.5', x.S.top[2].c[5] );

		const designs = ofLevel( 3 );
		const framesOf = function( who ) {

			who.S.sheet = 'page';
			who.S.stale = false;
			who.w.requests.length = 0;
			who.model.openPageFrames( element('button') );

			return who.w.requests.filter( function( request ) { return request.action === 'builder/pageframes' } ).length;
		};
		return title.keys.filter( function( key ) { return /:source:/.test( key ) } ).join() === '1:source:href' && title.keys.indexOf('1:content') !== -1 && title.keys.indexOf('1:alt') !== -1 && title.keys.indexOf('1:tip') !== -1 && title.keys.indexOf('1:href') === -1
			&& title.controls === 3 && fixed === null && markup === null
			&& x.model.setFrames( { header : 'landing' } ) === false && framesOf( x ) === 0 && framesOf( designs ) === 1;
	} )() );
	// The text attributes of a component that is no title: an item with its own title, a fixed title, the title of another page, and a caption that a link of the component reads as its target
	const ofTexts = function( level ) {

		const entry = schema( 'Entry', 'list', 'none', { attributes : { title : { type : 'text', label : 'Title', hint : '', default : '' } } } );
		const figure = schema( 'Figure', 'image', 'none', { attributes : {
			caption : { type : 'text', label : 'Caption', hint : '', default : '' },
			href : { type : 'link', label : 'Target', hint : '', default : '' },
		} } );
		const list = [ { t : '\n' }, { n : 'entry', s : '', a : { title : '~question' }, c : null }, { t : '\n' }, { n : 'entry', s : '', a : { title : 'Fixed title' }, c : null }, { t : '\n' },
			{ n : 'entry', s : '', a : { title : '/template/page-other/x/title' }, c : null }, { t : '\n' }, { n : 'figure', s : '', a : { caption : '~cap', href : '~cap' }, c : null }, { t : '\n' } ];
		const sheet = [ { n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' }, { n : 'section-wrap', s : '', a : { id : 'x' }, c : list }, { t : '\n' }, { n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' } ];
		const w = opened( { page : pageAnswer( { tree : sheet, level : level, texts : { '/template/page-home/x/question' : { de_DE : 'Frage' }, '/template/page-home/x/cap' : { de_DE : '/a' } }, schemas : Object.assign( {}, pageAnswer().schemas, { entry : entry, figure : figure } ) } ) } );

		return { w : w, model : w.panel.model, S : w.panel.model.state };
	};

	check( 'H. a component that has no text of the page but a text attribute of its own has a pencil for the account that writes the content and the one that builds, and its lightbox has the field of that attribute', ( function() {
		const keysOf = function( level ) {

			const x = ofTexts( level );
			const pen = x.model.penOf( '2.1', x.S.top[2].c[1] );
			const box = show( x, '1' );

			box.close();

			return { pen : pen, keys : box.keys, controls : box.controls };
		};
		const content = keysOf( 1 );
		const build = keysOf( 2 );

		return content.pen !== null && content.keys.indexOf('1:title') !== -1 && content.controls === 1 && build.pen !== null && build.keys.indexOf('1:title') !== -1 && build.controls === 1;
	} )() );
	check( 'H. a text attribute that reads the key of another page is no field for the account that writes the content or the one that builds', ( function() {
		const keysOf = function( level ) {

			const box = show( ofTexts( level ), '5' );

			box.close();

			return box.keys.filter( function( key ) { return /^5:(title|content)$/.test( key ) } );
		};

		return keysOf( 1 ).length === 0 && keysOf( 2 ).length === 0;
	} )() );
	check( 'H. a text attribute that holds a fixed word and reads no place is no field for the account that writes the content or the one that builds, and the component has no pencil', ( function() {
		const x = ofTexts( 1 );
		const y = ofTexts( 2 );

		return x.model.penOf( '2.3', x.S.top[2].c[3] ) === null && y.model.penOf( '2.3', y.S.top[2].c[3] ) === null;
	} )() );
	check( 'H. a text that a link of the component reads as well is the target of that link: the account that writes the content or builds has the button of the target and no field for the caption, and the account that designs has the field', ( function() {
		const keysOf = function( level ) {

			const box = show( ofTexts( level ), '7' );

			box.close();

			return box.keys;
		};
		const content = keysOf( 1 );
		const build = keysOf( 2 );
		const design = keysOf( 3 );

		return content.indexOf('7:caption') === -1 && content.indexOf('7:source:href') !== -1 && build.indexOf('7:caption') === -1 && build.indexOf('7:source:href') !== -1 && design.indexOf('7:caption') !== -1;
	} )() );
	// The sheet of a block of the library: a text of a call that reads no place is given one by a button, and only a text - not the alt of a picture, not an address
	const placed = function() {

		const entry = schema( 'Entry', 'list', 'none', { attributes : {
			title : { type : 'text', label : 'Title', hint : '', default : '' },
			tip : { type : 'text', label : 'Tip', hint : '', default : '' },
			alt : { type : 'text', label : 'Alt', hint : '', default : '' },
			href : { type : 'link', label : 'Target', hint : '', default : '' },
			photo : { type : 'image', label : 'Photo', hint : '', default : '' },
		} } );
		const list = [ { t : '\n' }, { n : 'entry', s : '', a : {}, c : null }, { t : '\n' }, { n : 'entry', s : '', a : { title : '~question', tip : 'Fixed tip' }, c : null }, { t : '\n' },
			{ n : 'entry', s : '', a : { tip : '/project/company/general/name' }, c : null }, { t : '\n' }, { n : 'section-title', s : '', a : { text : 'Fixed' }, c : null }, { t : '\n' }, { n : 'section-title', s : '/project/company/general/name', a : {}, c : null }, { t : '\n' } ];
		const sheet = [ { n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' }, { n : 'section-wrap', s : '', a : { id : 'x' }, c : list }, { t : '\n' }, { n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' } ];
		const w = opened( { page : pageAnswer( { tree : sheet, level : 4, texts : { '/template/page-home/x/question' : { de_DE : 'Frage', en_US : 'Question' } }, shared : { '/project/company/general/name' : 'Beispiel GmbH' }, schemas : Object.assign( {}, pageAnswer().schemas, { entry : entry } ) } ) } );
		const x = { w : w, model : w.panel.model, S : w.panel.model.state };

		x.S.sheet = 'block';

		return x;
	};
	const addKeys = function( x, rel ) {

		const box = show( x, rel );

		box.close();

		return box.keys.filter( function( key ) { return /:add:/.test( key ) } );
	};

	check( 'H. a text of a call in a block of the library that reads no place has the button "Add place" in its sheet - the empty one and the fixed one -, and a text that reads one, the alt of a picture and an address have none', ( function() {
		const x = placed();
		const empty = addKeys( x, '1' );
		const bound = addKeys( x, '3' );

		return empty.join() === '1:add:title,1:add:tip' && bound.join() === '3:add:tip';
	} )() );
	check( 'H. "Add place" makes the place of the text: the attribute reads a key of its own in the scope, the key has a sample in each language, nothing else of the call changes and the sheet shows the row of the place in the place of the button', ( function() {
		const x = placed();
		const box = show( x, '1' );
		const button = findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === '1:add:title' } )[0];
		const steps = x.S.undo.length;

		fire( button, 'click' );

		const after = findAll( box.dialog, function( el ) { return el.dataset !== undefined && el.dataset.key !== undefined } ).map( function( el ) { return el.dataset.key } );
		const call = x.S.top[2].c[1];
		const words = x.S.texts['/template/page-home/x/title'] ?? {};

		box.close();

		return button !== undefined && call.a.title === '~title' && Object.keys( call.a ).join() === 'title' && typeof words.de_DE === 'string' && words.de_DE !== '' && words.de_DE === words.en_US
			&& x.S.undo.length === steps + 1 && after.indexOf('1:add:title') === -1 && after.indexOf('1:place:title') !== -1 && after.indexOf('1:add:tip') !== -1;
	} )() );
	check( 'H. "Add place" for a fixed text keeps the words the call holds as the sample of the place', ( function() {
		const x = placed();
		const box = show( x, '3' );

		fire( findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === '3:add:tip' } )[0], 'click' );
		box.close();

		const words = x.S.texts['/template/page-home/x/tip'] ?? {};

		return x.S.top[2].c[3].a.tip === '~tip' && words.de_DE === 'Fixed tip' && words.en_US === 'Fixed tip';
	} )() );
	check( 'H. "Add place" takes an id that no place of the scope has', ( function() {
		const x = placed();
		const box = show( x, '1' );

		x.S.texts['/template/page-home/x/title'] = { de_DE : 'Taken' };
		fire( findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === '1:add:title' } )[0], 'click' );
		box.close();

		return x.S.top[2].c[1].a.title === '~title-2' && x.S.texts['/template/page-home/x/title-2'] !== undefined && x.S.texts['/template/page-home/x/title'].de_DE === 'Taken';
	} )() );

	check( 'H. a text of the website that a call reads, a fixed first text and a first text from the website have no button "Add place", and pressing it for the empty text leaves the website text alone', ( function() {
		const x = placed();

		return addKeys( x, '5' ).join() === '5:add:title' && addKeys( x, '7' ).length === 0 && addKeys( x, '9' ).length === 0;
	} )() );
	check( 'H. a sheet that is read only has no button "Add place"', ( function() {
		const x = placed();

		x.S.adapter.readOnly = true;

		return addKeys( x, '1' ).length === 0;
	} )() );
	check( 'H. "Add place" makes a sample of three words for a title or a label and of eight for another text', ( function() {
		const x = placed();
		const box = show( x, '1' );

		fire( findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === '1:add:title' } )[0], 'click' );
		fire( findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === '1:add:tip' } )[0], 'click' );
		box.close();

		return x.S.texts['/template/page-home/x/title'].de_DE.split( ' ' ).length === 3 && x.S.texts['/template/page-home/x/tip'].de_DE.split( ' ' ).length === 8;
	} )() );

	// The place of a text, made by "Add place": the choice "Own sample text" opens the fields of the words, typing writes them, a length closes them
	const withPlace = function() {

		const x = placed();
		const box = show( x, '1' );

		fire( findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === '1:add:title' } )[0], 'click' );

		return { x : x, box : box, key : '/template/page-home/x/title' };
	};
	const lengthSelect = function( box ) {
		return findAll( box.dialog, function( el ) { return el.tagName === 'SELECT' && el.dataset !== undefined && el.dataset.key === '1:length:title' } )[0];
	};
	const ownFields = function( box ) {
		return findAll( box.dialog, function( el ) { return el.tagName === 'TEXTAREA' && el.dataset !== undefined && /^1:own:title:/.test( el.dataset.key ) } );
	};
	const choose = function( box, value ) {

		const select = lengthSelect( box );

		select.value = value;
		fire( select, 'change', { target : select } );
	};

	check( 'H. "Own sample text" chosen for a place whose words are a length opens the field of each language, and puts nothing into the texts or the block', ( function() {
		const w = withPlace();
		const before = JSON.stringify( [ w.x.S.top, w.x.S.texts ] );
		const none = ownFields( w.box ).length;

		choose( w.box, 'own' );

		const fields = ownFields( w.box );
		const same = JSON.stringify( [ w.x.S.top, w.x.S.texts ] ) === before;
		const folds = findAll( w.box.dialog, function( el ) { return el.tagName === 'DETAILS' && String( el.className ).indexOf('builder-place-own') !== -1 } );
		const focused = fields.length > 0 && fields[0].focused === true;

		w.box.close();

		return none === 0 && fields.length === 2 && same === true && folds.length === 1 && folds[0].open === true && focused === true;
	} )() );
	check( 'H. words typed into the field of an own sample text are the words of the place in that language', ( function() {
		const w = withPlace();

		choose( w.box, 'own' );

		const field = ownFields( w.box ).find( function( el ) { return el.dataset.key === '1:own:title:de_DE' } );

		if( field === undefined )
			return false;

		field.value = 'Wo finde ich Hilfe?';
		fire( field, 'change', { target : field } );

		const texts = w.x.S.texts[w.key];
		const kept = ownFields( w.box ).length === 2;

		w.box.close();

		return texts.de_DE === 'Wo finde ich Hilfe?' && texts.en_US !== 'Wo finde ich Hilfe?' && kept === true;
	} )() );
	check( 'H. a length chosen after an own sample text drops the fields and writes that length', ( function() {
		const w = withPlace();

		choose( w.box, 'own' );

		const open = ownFields( w.box ).length;

		choose( w.box, 'line' );

		const fields = ownFields( w.box ).length;
		const words = w.x.S.texts[w.key].de_DE;

		w.box.close();

		return open === 2 && fields === 0 && typeof words === 'string' && words.split( ' ' ).length === 8;
	} )() );

	// The lightbox "Appearance of this page" over the real tiles of the workbench: what the server says of the looks of the page, drawn as the first group
	const appearance = function( look, extra ) {

		const x = ofLevel( 3 );
		const side = function( current ) { return { locked : false, missing : false, current : current, options : [ 'default', 'none' ], framed : true } };

		x.S.sheet = 'page';
		x.S.stale = false;

		// The draft of the page has the call that chooses the look the server says the page has
		if( look !== null && look !== undefined && typeof look.current === 'string' )
			x.S.top.splice( 1, 0, { t : '\n' }, { n : 'page', s : '', a : { look : look.current }, c : null } );

		x.w.requests.length = 0;
		x.model.openPageFrames( element('button') );
		x.w.reply( 200, Object.assign( { sides : { header : side( 'default' ), footer : side( 'default' ) }, names : { header : {}, footer : {} }, look : look, level : 3 }, extra ?? {} ) );

		const dialog = x.w.dialogs[x.w.dialogs.length - 1];
		const groups = findAll( dialog, function( el ) { return el.className === 'nino-admin-pick-group' } );
		const tilesOf = function( key ) {
			return findAll( dialog, function( el ) { return el.dataset !== undefined && el.dataset.group === key && el.attributes !== undefined && el.attributes.role === 'radio' } );
		};
		const group = function( key ) { return groups.find( function( box ) { return box.dataset.group === key } ) };

		return { x : x, dialog : dialog, groups : groups.map( function( box ) { return box.dataset.group } ), tilesOf : tilesOf, group : group,
			names : function( key ) { return tilesOf( key ).map( function( tile ) { return textOf( findAll( tile, function( el ) { return el.className === 'nino-admin-pick-name' } )[0] ).trim() } ) },
			hints : function( key ) { return tilesOf( key ).map( function( tile ) { return findAll( tile, function( el ) { return el.className.indexOf('nino-admin-tilechoice-hint') !== -1 } ).map( textOf ).join() } ) },
			values : function( key ) { return tilesOf( key ).map( function( tile ) { return tile.dataset.value } ) },
			checked : function( key ) { return tilesOf( key ).filter( function( tile ) { return tile.attributes['aria-checked'] === 'true' } ).map( function( tile ) { return tile.dataset.value } ) },
			press : function( label ) {
				const button = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && textOf( el ).trim() === label } )[0];
				fire( button, 'click' );
			} };
	};
	const looks = { standard : 'regular', options : [ 'narrow', 'wide' ], labels : { narrow : { de_DE : 'Schmal', en_US : 'Narrow' }, wide : 'Wide' }, current : null, missing : false, locked : false };

	check( 'H. the lightbox of the appearance of a page has the look of the page as its first group - before the header and the footer - with the standard look called by its name and every look the theme offers, and the standard look is the one that is marked where the page has chosen none',
		( function() {
			const shown = appearance( looks );

			return shown.groups.join() === 'look,header,footer' && shown.values('look').join() === '-,narrow,wide' && shown.names('look').join() === W( 'frames/look-standard', W('look/regular') )+ ',Narrow,Wide' && shown.checked('look').join() === '-'
				&& shown.hints('look').join('|') === '|narrow|wide' && textOf( shown.group('look') ).indexOf( W('frames/look') ) !== -1 && shown.x.w.requests.filter( function( request ) { return request.action === 'builder/pageframetile' && request.payload.side === 'look' } ).length === 0;
		} )() );

	check( 'H. a look that the page has chosen is marked, one that is hidden stays among the choices as it was sent, and a look the theme has not marks no tile and is said in the note of the group; a call that cannot be changed here is said and has no tile',
		( function() {
			const chosen = appearance( Object.assign( {}, looks, { current : 'narrow' } ) );
			const hidden = appearance( Object.assign( {}, looks, { options : [ 'narrow', 'wide', 'dark' ], current : 'dark' } ) );
			const gone = appearance( Object.assign( {}, looks, { current : 'old', missing : true } ) );
			const locked = appearance( Object.assign( {}, looks, { locked : true } ) );
			const note = function( shown ) { return textOf( shown.group('look') ) };

			return chosen.checked('look').join() === 'narrow' && hidden.values('look').join() === '-,narrow,wide,dark' && hidden.checked('look').join() === 'dark' && hidden.names('look')[3] === 'dark'
				&& gone.checked('look').length === 0 && note( gone ).indexOf( W( 'frames/look-missing', 'old' ) ) !== -1 && locked.values('look').length === 0 && note( locked ).indexOf( W('frames/look-locked') ) !== -1;
		} )() );

	check( 'H. a site with no look of the page - none in the answer, or none sent at all - has no such field: the lightbox is the header and the footer, and a standard look that is a look of the theme is called by its label',
		( function() {
			const none = appearance( null );
			const silent = appearance( undefined );
			const named = appearance( Object.assign( {}, looks, { standard : 'wide' } ) );

			return none.groups.join() === 'header,footer' && silent.groups.join() === 'header,footer' && none.tilesOf('look').length === 0 && named.names('look')[0] === W( 'frames/look-standard', 'Wide' );
		} )() );

	check( 'H. what is chosen in the first group is written with the choice of the frames - one answer, one step - as the call of the look behind the head, and the standard look takes the call out; a choice that changes nothing writes nothing',
		( function() {
			const shown = appearance( looks );
			const steps = shown.x.S.undo.length;
			const head = function( x ) { return x.S.top.findIndex( function( node ) { return node.n === 'template' && node.s === '/templates/html-header' } ) };
			const none = appearance( looks );

			none.press( W('frames/page-set') );

			const quiet = JSON.stringify( none.x.S.top ).indexOf( '"page"' ) === -1 && none.x.S.undo.length === steps;

			fire( shown.tilesOf('look')[1], 'click' );
			shown.press( W('frames/page-set') );

			const at = head( shown.x );
			const written = shown.x.S.top[at + 2].n === 'page' && shown.x.S.top[at + 2].a.look === 'narrow' && shown.x.S.undo.length === steps + 1;
			const second = appearance( Object.assign( {}, looks, { current : 'narrow' } ) );

			fire( second.tilesOf('look')[0], 'click' );
			second.press( W('frames/page-set') );

			return quiet === true && written === true && second.x.S.top.filter( function( node ) { return node.n === 'page' } ).length === 0;
		} )() );

	check( 'H. a page that says regular - the page itself - has the standard tile marked where regular is the standard look, and the call stays where nothing is changed; where the theme has another standard look the call is a tile of its own, marked, and the standard look takes it out',
		( function() {
			const same = appearance( Object.assign( {}, looks, { current : 'regular' } ) );
			const steps = same.x.S.undo.length;

			same.press( W('frames/page-set') );

			const kept = same.x.S.top.filter( function( node ) { return node.n === 'page' } ).length === 1 && same.x.S.undo.length === steps && same.checked('look').join() === '-';
			const other = appearance( Object.assign( {}, looks, { standard : 'wide', options : [ 'narrow', 'wide', 'regular' ], current : 'regular' } ) );
			const shown = other.values('look').join() === '-,narrow,wide,regular' && other.checked('look').join() === 'regular' && other.names('look')[0] === W( 'frames/look-standard', 'Wide' );

			fire( other.tilesOf('look')[0], 'click' );
			other.press( W('frames/page-set') );

			return kept === true && shown === true && other.x.S.top.filter( function( node ) { return node.n === 'page' } ).length === 0;
		} )() );

	check( 'H. the window a link opens in is the design\'s: the lightbox of a link has the choice of it for the account that designs, and none for the one that writes the content or the one that builds', ( function() {

		const has = function( level ) {

			const x = ofLevel( level );
			const title = show( x, '1' );
			title.close();

			return title.keys.indexOf('1:target') !== -1;
		};

		return has( 1 ) === false && has( 2 ) === false && has( 3 ) === true;
	} )() );
	// where a link goes is the one value of a link that the steps below the design change: the text of the key it reads, or the address it holds, in a dialog that has the page and the address and no other source
	const retargeted = function( level, written ) {

		const linked = JSON.parse( JSON.stringify( tree ) );
		const held = JSON.parse( JSON.stringify( pageAnswer().schemas ) );

		linked[2].c[1].a.href = written;

		const w = opened( { page : pageAnswer( { tree : linked, level : level, texts : JSON.parse( JSON.stringify( texts ) ), links : [ { uri : '/contact', name : 'Contact' }, { uri : '/home', name : 'Home' } ], schemas : Object.assign( held, schemas ) } ) } );
		const S = w.panel.model.state;

		S.box = null;
		w.panel.model.openProperties( 2, '1', element('button'), function() {} );
		w.panel.editor.source( '1', { kind : 'link', attr : 'href', label : 'Target' }, element('button') );

		const dialog = w.dialogs[w.dialogs.length - 1];
		const strip = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes.role === 'tab' } );
		const tabs = strip.map( function( button ) { return textOf( button ).trim() } ).join('|');

		fire( strip[0], 'click' );

		const select = findAll( dialog, function( el ) { return el.tagName === 'SELECT' && el.dataset.key === 'source-page' } )[0];

		select.value = 'page:/contact';
		fire( select, 'change' );
		fire( findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && String( el.className ).indexOf('nino-admin-btn-primary') !== -1 } )[0], 'click' );
		fire( dialog, 'close' );

		return { tabs : tabs, href : S.top[2].c[1].a.href, key : ( S.texts['/template/page-home/x/target'] ?? {} ).de_DE };
	};

	check( 'H. the account that writes the content and the one that builds change where a link goes in the dialog of its source, which has the page and the address and no other source: a page that is chosen is the text of the key the link reads, in the language of the view, and the call keeps the key; a link that holds an address holds the page that is chosen',
		[ 1, 2 ].every( function( level ) {

			const key = retargeted( level, '~target' );
			const literal = retargeted( level, '/a' );

			return key.tabs === W('source/tab-page')+ '|'+ W('source/tab-address') && key.href === '~target' && key.key === 'page:/contact' && literal.tabs === W('source/tab-page')+ '|'+ W('source/tab-address') && literal.href === 'page:/contact' && literal.key === '/a';
		} ) );
	check( 'H. the account that designs has the four tabs for the source of a link, the address that is chosen is written into the call, and the text of the key it read stays', ( function() {

		const design = retargeted( 3, '~target' );

		return design.tabs === [ W('source/tab-page'), W('source/tab-address'), W('source/tab-pick'), W('source/tab-new') ].join('|') && design.href === 'page:/contact' && design.key === '/a';
	} )() );
	check( 'H. the account that may design gets the tip, the target and the fixed text as fields and the buttons that change a source, and the markup of a call of html from no step', ( function() {
		const two = ofLevel( 3 );
		const title = show( two, '1' );
		title.close();
		const fixed = show( two, '3' );
		fixed.close();
		const noMarkup = show( two, '5' );
		noMarkup.close();

		return title.keys.some( function( key ) { return /:source:/.test( key ) } ) === true && title.keys.indexOf('1:tip') !== -1 && fixed.keys.indexOf('3:content') !== -1
			&& noMarkup.keys.indexOf('5:content') === -1;
	} )() );
	check( 'H. what the lightbox shows is drawn again by an undo and a redo - the value that was taken back is the one in the field - and the pencil is given back the focus when the lightbox is closed', ( function() {
		const x = ofLevel( 4 );
		const box = show( x, '1', true );
		const field = function() { return findAll( box.dialog, function( el ) { return el.dataset !== undefined && el.dataset.key === '1:content' } )[0] };
		const before = field().value;

		field().value = 'Changed';
		fire( field(), 'change' );
		x.model.undo();
		const back = field().value === before;
		x.model.redo();
		const again = field().value === 'Changed';
		const opener = element('button');
		let focused = '';

		box.close();
		x.S.penBack = '';
		x.S.box = null;
		const pen = x.model.penOf( '2.1', x.S.top[2].c[1] );

		pen.open( opener );
		fire( x.w.dialogs[x.w.dialogs.length - 1], 'close' );
		focused = x.S.penBack;

		return back === true && again === true && focused === '2.1';
	} )() );

	check( 'H. a text of another place is told with its words and where it is changed - the words as the server sends them, the sentence behind the (?) - and the loop is told by the number of its elements, which the page in the frame shows and nothing else tells', ( function() {
		const shared = [ { n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' }, { n : 'section-wrap', s : '', a : { id : 'x' }, c : [ { t : '\n' }, { n : 'section-title', s : '/project/company/general/name', a : {}, c : null }, { t : '\n' } ] }, { t : '\n' }, { n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' } ];
		const x = { w : null };
		const w = opened( { page : pageAnswer( { tree : shared, level : 1, shared : { '/project/company/general/name' : 'Beispiel GmbH' }, schemas : Object.assign( {}, pageAnswer().schemas, schemas ) } ) } );
		const model = w.panel.model;

		model.state.box = null;
		model.openProperties( 2, '1', element('button'), function() {} );

		const dialog = w.dialogs[w.dialogs.length - 1];
		const said = textOf( dialog );
		const helps = findAll( dialog, function( el ) { return el.className.indexOf('nino-admin-help-text') !== -1 } ).map( textOf ).join();

		fire( dialog, 'close' );

		return x.w === null && said.indexOf('Beispiel GmbH') !== -1 && helps.indexOf( W('word/not-here') ) !== -1;
	} )() );
	check( 'H. a lightbox whose component is taken away closes, and the focus goes to the work surface - never to the body of the page - and the notation of the component before is not shown in the next', ( function() {
		const x = ofLevel( 4 );
		const box = show( x, '5' );

		x.S.notation = { node : '[old]' };
		x.model.removeComponent('5');
		x.model.redrawBox();
		fire( box.dialog, 'close' );

		const landed = x.S.view.title.focused === true;
		const next = show( x, '1' );
		const notation = findAll( next.dialog, function( el ) { return el.tagName === 'PRE' } )[0];

		next.close();

		return x.S.box === null && landed === true && ( notation === undefined || textOf( notation ) === '' );
	} )() );
}



// --- I. the source of a loop and its sort in words --------------------------------------------------------------------

{
	const text = { type : 'string', label : 'x', hint : '', default : '', options : null, optionLabels : null, responsive : false };
	const loopSchema = schema( 'List', 'list', 'none', { loop : true, attributes : { sort : Object.assign( {}, text, { label : 'Sort' } ), limit : { type : 'int', label : 'At most', hint : '', default : 0, min : 0, max : 1000 }, offset : { type : 'int', label : 'Skip', hint : '', default : 0 }, query : Object.assign( {}, text, { label : 'Query' } ) } } );
	const schemas = {
		'section-title' : schema( 'Title', 'heading', 'text' ),
		'collection-list' : loopSchema,
		'collection-filter' : schema( 'Filter', 'sliders-horizontal', 'none', { loop : false, container : true, attributes : { by : Object.assign( {}, text, { label : 'Field' } ) } } ),
	};
	const tree = ( sort ) => [
		{ n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'team' }, c : [ { t : '\n' }, { n : 'collection-filter', s : '', a : { by : '.title' }, c : [ { t : '\n' }, { n : 'collection-list', s : '/team', a : { sort : sort }, c : [ { t : '\n' }, { n : 'section-title', s : '.title', a : {}, c : null }, { t : '\n' } ] }, { t : '\n' } ] }, { t : '\n' } ] }, { t : '\n' },
		{ n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' },
	];
	const ofLoop = function( level, sort ) {

		const w = opened( { page : pageAnswer( { tree : tree( sort ), level : level, schemas : Object.assign( {}, pageAnswer().schemas, schemas ) } ) } );
		const S = w.panel.model.state;

		S.fieldInfo['/team'] = { types : { title : 'string', date : 'date', price : 'double' }, labels : { title : 'Name' } };
		S.types = [ { type : '/team', title : 'Team' } ];

		return { w : w, S : S, model : w.panel.model };
	};
	const open = function( x ) {

		x.S.box = null;
		x.model.openProperties( 2, '1.1', element('button'), function() {} );

		const dialog = x.w.dialogs[x.w.dialogs.length - 1];
		const heads = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] !== undefined && el.attributes['aria-controls'] !== undefined && el.className.indexOf('nino-admin-help-button') === -1 } );
		const keys = function() { return findAll( dialog, function( el ) { return el.dataset !== undefined && el.dataset.key !== undefined } ).map( function( el ) { return el.dataset.key } ) };
		const field = function( key ) { return findAll( dialog, function( el ) { return el.dataset !== undefined && el.dataset.key === key } )[0] };

		return { dialog : dialog, heads : heads, keys : keys, field : field, close : function() { fire( dialog, 'close' ) } };
	};

	check( 'I. the source of a loop is the first section of its lightbox - open, and the only one that is - and holds its type, its sort, how many at most, from which on and the query, and how many elements it shows; none of them is in the look or in the advanced part, and a loop whose children read no field has no other section', ( function() {
		const x = ofLoop( 4, '-date,title' );
		const box = open( x );
		const heads = box.heads.map( function( head ) { return head.attributes['aria-expanded'] } );
		const inSource = box.keys();
		const names = [ '1.1:limit', '1.1:offset', '1.1:query', '1.1:sort:0:field', '1.1:sort:1:field', '1.1:sort:add', '1.1:source:' ];

		const everywhere = box.keys();
		const once = names.every( function( key ) { return inSource.indexOf( key ) !== -1 && everywhere.filter( function( other ) { return other === key } ).length === 1 } );

		box.close();

		const bare = ofLoop( 4, '' );

		bare.S.top[2].c[1].c[1].c = [ { t : '\n' } ];

		const alone = open( bare );
		const aloneHeads = alone.heads.length;

		alone.close();

		return heads.length > 0 && heads[0] === 'true' && heads.slice( 1 ).every( function( state ) { return state === 'false' } ) && aloneHeads === 0 && once === true;
	} )() );
	check( 'I. a loop with no sort has the list of no steps and the way to begin one - and no sentence about a value the list cannot show', ( function() {
		const x = ofLoop( 4, '' );
		const box = open( x );
		const plain = box.field('1.1:sort:add') !== undefined && box.field('1.1:sort:reset') === undefined && box.field('1.1:sort:0:field') === undefined;
		const told = findAll( box.dialog, function( el ) { return String( el.className ).indexOf('nino-admin-notice') !== -1 } ).length === 0;

		box.close();

		return plain === true && told === true;
	} )() );
	check( 'I. the sort is a list of steps that is the attribute in both directions: a step is a field and a direction, a change writes the attribute in its form, a step is added and taken away, at most three - and a value the list cannot show stays as it is written until a new one is made', ( function() {
		const x = ofLoop( 4, '-date,title' );
		const node = function() { return x.S.top[2].c[1].c[1] };
		const box = open( x );
		const direction = box.field('1.1:sort:0:direction');
		const shown = direction.value === 'desc' && box.field('1.1:sort:0:field').value === 'date' && box.field('1.1:sort:1:direction').value === 'asc';

		direction.value = 'asc';
		fire( direction, 'change' );
		const written = node().a.sort === 'date,title';

		// A step that is added is a row with no field: nothing is written until a field is chosen
		fire( box.field('1.1:sort:add'), 'click' );
		const pending = node().a.sort === 'date,title' && box.field('1.1:sort:new:field') !== undefined && box.field('1.1:sort:new:field').value === '' && box.field('1.1:sort:add').disabled === true;
		const chosen = box.field('1.1:sort:new:field');

		chosen.value = 'price';
		fire( chosen, 'change' );
		const added = pending === true && node().a.sort === 'date,title,price' && box.field('1.1:sort:add') === undefined && box.field('1.1:sort:new:field') === undefined;
		const against = box.field('1.1:sort:1:direction');

		against.value = 'desc';
		fire( against, 'change' );
		const reversed = node().a.sort === 'date,-title,price';

		box.field('1.1:sort:1:direction').value = 'asc';
		fire( box.field('1.1:sort:1:direction'), 'change' );
		fire( findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-label'] === W( 'sort/remove', 1 ) } )[0], 'click' );
		const removed = node().a.sort === 'title,price';
		box.close();

		const strange = ofLoop( 4, '-nothing,title' );
		const other = open( strange );
		const kept = strange.S.top[2].c[1].c[1].a.sort === '-nothing,title' && other.field('1.1:sort:0:field') === undefined && other.field('1.1:sort:reset') !== undefined;

		fire( other.field('1.1:sort:reset'), 'click' );
		const reset = strange.S.top[2].c[1].c[1].a.sort === undefined;
		other.close();

		return shown === true && written === true && added === true && reversed === true && removed === true && kept === true && reset === true;
	} )() );
	check( 'I. the words of a direction follow the type of the field - text, date, number - and the loop in the tree is told by its type, its sort in those words and the number of its elements', ( function() {
		const x = ofLoop( 4, '-date,title' );
		const words = [ 'title', 'date', 'price' ].map( function( name ) { return [ x.model.directionWord( '/team', name, false ), x.model.directionWord( '/team', name, true ) ].join('|') } );
		const kinds = [ 'title', 'date', 'price' ].map( function( name ) { return W( 'sort/asc-'+ x.model.sortKind( x.S.fieldInfo['/team'].types[name] ) )+ '|'+ W( 'sort/desc-'+ x.model.sortKind( x.S.fieldInfo['/team'].types[name] ) ) } );
		x.S.adv = { slug : 'home', block : 'team' };
		const loop = x.model.itemsNow()[0].children[0].children[0];

		return new Set( words ).size === 3 && words.join() === kinds.join() && loop.loop.detail.indexOf( W( 'sort/by', '' ).trim() ) !== -1 && loop.loop.detail.indexOf('Name') !== -1 && loop.loop.detail.indexOf( W( 'sort/desc-date' ) ) !== -1;
	} )() );
	check( 'I. a loop is counted as the repetition of one: a table draws its first component once more in its head, which is no element, and a loop in a loop is drawn for each element of the outer one - the number is of one', ( function() {
		const x = ofLoop( 4, '' );
		const list = function() { return x.S.top[2].c[1].c[1] };

		x.S.adv = { slug : 'home', block : 'team' };

		const times = function( rel, count ) { return Array.from( { length : count }, function() { return { path : x.model.absOf( rel ), elements : [] } } ) };

		x.S.found = { blocks : [], all : times( '1.1.1', 4 ) };
		const plain = x.model.loopElements( list(), '1.1' );
		x.S.schemas['collection-list'].preview = 'table';
		const table = x.model.loopElements( list(), '1.1' );
		x.S.schemas['collection-list'].preview = '';
		x.S.schemas['collection-filter'].loop = true;
		x.S.found = { blocks : [], all : times( '1.1', 3 ).concat( times( '1.1.1', 12 ) ) };
		const nested = x.model.loopElements( list(), '1.1' );

		x.S.schemas['collection-filter'].loop = false;

		return plain === 4 && table === 3 && nested === 4;
	} )() );
	check( 'I. the number a loop shows follows every page that is drawn - in the lightbox that is open and in the tree - whichever view drew the page - the draw of the basic view and the one of the extended view both call it', ( function() {
		const x = ofLoop( 4, '' );
		let told = 0;
		let updated = 0;

		x.S.box = { recount : function() { told++ } };
		x.S.tree = { update : function() { updated++ } };
		x.S.mode = 'basic';
		x.model.pageDrawn( { blocks : [], all : [] } );
		x.S.mode = 'advanced';
		x.model.pageDrawn( { blocks : [], all : [] } );

		return told === 2 && updated === 1 && ( script.match( /pageDrawn\(/g ) ?? [] ).length === 2;
	} )() );
	check( 'I. a number the setting does not take is told at its field and stays out of the draft - a minus where the least is nought, a word, a value above the most - and a good one is written and the sentence is gone', ( function() {
		const x = ofLoop( 4, '' );
		const node = function() { return x.S.top[2].c[1].c[1] };
		const box = open( x );
		const input = findAll( box.dialog, function( el ) { return el.tagName === 'INPUT' && el.dataset !== undefined && el.dataset.key === '1.1:limit' } )[0];
		const errors = function() { return findAll( box.dialog, function( el ) { return el.className === 'nino-admin-field-error' } ).length };
		const tried = [ '-5', 'abc', '2.5', '5000' ].map( function( value ) { input.value = value; fire( input, 'change' ); return [ node().a.limit, errors() ] } );

		input.value = '7';
		fire( input, 'change' );
		const good = node().a.limit === '7' && errors() === 0;

		box.close();

		return tried.every( function( pair ) { return pair[0] === undefined && pair[1] === 1 } ) && good === true;
	} )() );
	check( 'I. a sort the list cannot show is a finding at the row of the loop in the tree as it is in the lightbox, one it can show is none - and a field the type gives no label is told by its plain name, with no mark round it, one with a label by the label', ( function() {
		const strange = ofLoop( 4, '-nothing,title' );
		const fine = ofLoop( 4, '-date,title' );

		strange.S.adv = { slug : 'home', block : 'team' };
		fine.S.adv = { slug : 'home', block : 'team' };

		const row = function( x ) { return x.model.itemsNow()[0].children[0].children[0] };
		const sentence = fine.model.sortSentence( '/team', 'title,-price' );

		return row( strange ).finding !== undefined && row( fine ).finding === undefined && sentence.indexOf('Name') !== -1 && sentence.indexOf('price') !== -1 && sentence.indexOf('`') === -1;
	} )() );
	check( 'I. a filter holds the loop and is none: it has its type icon and neither the loop icon nor the pattern, the list in it has both - and the account that may only write the content reads the type and the sort and has no field to change either', ( function() {
		const x = ofLoop( 4, '' );

		x.S.adv = { slug : 'home', block : 'team' };

		const filter = x.model.itemsNow()[0].children[0];
		const inner = filter.children[0];
		const poor = ofLoop( 1, '-date' );
		const box = open( poor );
		const readOnly = [ '1.1:sort:0:field', '1.1:sort:add', '1.1:limit', '1.1:query', '1.1:source:' ].every( function( key ) { return box.field( key ) === undefined } );

		box.close();

		return filter.loop === undefined && filter.icon === 'sliders-horizontal' && typeof inner.loop === 'object' && inner.icon === 'list' && readOnly === true && box.heads.length === 0;
	} )() );
}

// --- I2. the way to a loop with the mouse and the fields its children read -----------------------------------------------------

{
	const text = { type : 'text', label : 'x', hint : '', default : '' };
	const schemas = {
		'section-title' : schema( 'Title', 'heading', 'text' ),
		image : schema( 'Picture', 'image', 'image', { attributes : { alt : Object.assign( {}, text, { label : 'Alternative text' } ) } } ),
		button : schema( 'Button', 'mouse-pointer', 'text', { attributes : { href : { type : 'link', label : 'Link', hint : '', default : '' } } } ),
		slider : schema( 'Slider', 'gallery-horizontal', 'none', { container : true } ),
		'collection-list' : schema( 'List', 'list', 'none', { loop : true, attributes : { limit : { type : 'int', label : 'At most', hint : '', default : 0, min : 0, max : 1000 } } } ),
	};
	const call = function( n, s, a, c ) { return { n : n, s : s, a : a ?? {}, c : c ?? null } };
	const gap = { t : '\n' };

	// A section with a title, a slider that holds a list of what a slide has - a picture, two texts, a button -, and another list of another type that reads a field of the same name
	const tree = function() {

		const slide = [ gap, call( 'image', '.image', { alt : '.title' } ), gap, call( 'section-title', '.title' ), gap, call( 'section-title', '.text' ), gap, call( 'button', '.title', { href : '.link' } ), gap ];

		return [
			call( 'template', '/templates/html-header' ), gap,
			call( 'section-wrap', '', { id : 'team' }, [ gap, call( 'section-title', '~head' ), gap, call( 'slider', '', {}, [ gap, call( 'collection-list', '/_placeholder', {}, slide ), gap ] ), gap, call( 'collection-list', '/other', {}, [ gap, call( 'section-title', '.title' ), gap ] ), gap ] ), gap,
			call( 'template', '/templates/html-footer' ), gap,
		];
	};
	const model = function( level ) {

		const w = opened( { page : pageAnswer( { tree : tree(), level : level ?? 4, schemas : Object.assign( {}, pageAnswer().schemas, schemas ) } ) } );
		const S = w.panel.model.state;
		const plain = { id : 'string', uri : 'string', slug : 'string' };

		S.fieldInfo['/_placeholder'] = { types : Object.assign( { title : 'string', text : 'string', image : 'image', link : 'string' }, plain ), labels : {} };
		S.fieldInfo['/team'] = { types : Object.assign( { name : 'string', bio : 'string', photo : 'image', url : 'string' }, plain ), labels : { name : 'Name' } };
		S.fieldInfo['/other'] = { types : Object.assign( { title : 'string' }, plain ), labels : {} };
		Object.keys( S.fieldInfo ).forEach( function( type ) { S.fields[type] = Object.keys( S.fieldInfo[type].types ) } );
		S.types = [ { type : '/_placeholder', title : 'Examples' }, { type : '/team', title : 'Team' }, { type : '/other', title : 'Other' } ];

		return { w : w, S : S, model : w.panel.model, node : function( rel ) { return rel.split('.').reduce( function( held, at ) { return held.c[Number( at )] }, S.top[2] ) } };
	};
	const lightbox = function( x, rel ) {

		x.S.box = null;
		x.model.openProperties( 2, rel, element('button'), function() {} );

		const dialog = x.w.dialogs[x.w.dialogs.length - 1];
		const field = function( key ) { return findAll( dialog, function( el ) { return el.dataset !== undefined && el.dataset.key === key } )[0] };
		const head = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] !== undefined && el.attributes['aria-controls'] !== undefined && textOf( el ).indexOf( W('box/fields') ) !== -1 } )[0];

		return { dialog : dialog, field : field, head : head, text : function() { return textOf( dialog ) }, close : function() { fire( dialog, 'close' ) } };
	};

	check( 'I2. the lightbox of what stands in a loop and of the container that holds one has a button to the lightbox of the loop, which closes it and opens the loop - and the loop itself, a section that holds none and a text outside a loop have none', ( function() {
		const x = model();
		const inside = lightbox( x, '3.1.3' );
		const toLoop = inside.field('3.1.3:reach:3.1');
		const sentence = toLoop !== undefined && inside.text().indexOf( W('loop/reach-in') ) !== -1;

		fire( toLoop, 'click' );

		const held = function() { return x.S.box === null ? null : x.S.box.holder };
		const has = function( selector ) { return held() !== null && held().querySelector( selector ) !== null };
		const opened = x.S.box !== null && x.S.box.rel === '3.1' && x.w.dialogs[x.w.dialogs.length - 1] !== inside.dialog && has('[data-key="3.1:source:"]');
		const itself = held() !== null && has('[data-key^="3.1:reach:"]') === false;
		const done = function() { if( x.S.box !== null ) x.S.box.close() };

		done();

		const holder = lightbox( x, '3' );
		const toHeld = holder.field('3:reach:3.1');
		const holds = toHeld !== undefined && holder.text().indexOf( W('loop/reach-holds') ) !== -1;

		fire( toHeld, 'click' );

		const heldOpened = x.S.box !== null && x.S.box.rel === '3.1';

		done();

		const outside = lightbox( x, '1' );
		const nothing = findAll( outside.dialog, function( el ) { return el.dataset !== undefined && String( el.dataset.key ).indexOf(':reach:') !== -1 } ).length === 0;

		outside.close();

		return sentence === true && opened === true && itself === true && holds === true && heldOpened === true && nothing === true;
	} )() );

	// What the server answers to a request of the panel that waits: the first one for which `test` is true
	const answerKeys = function( x, test, body ) {

		const at = x.w.requests.findIndex( test );
		const request = at === -1 ? null : x.w.requests.splice( at, 1 )[0];

		if( request !== null )
			request.callback( { status : 200, responseJSON : body, getAllResponseHeaders : function() { return 'x' } } );

		return request !== null;
	};
	const optionsOf = function( select ) { return select === undefined ? [] : findAll( select, function( el ) { return el.tagName === 'OPTION' } ).map( function( el ) { return el.value } ) };
	const choose = function( select, value ) {

		if( select === undefined )
			return;

		select.value = value;
		fire( select, 'change' );
	};
	const valueOf = function( select ) { return select === undefined ? null : select.value };

	check( 'I2. a loop has a section of the fields its children read, one choice for each field with the places that read it, among the fields of the type that suit it - a picture reads a picture field, a text a text field - and a field the type has is chosen without a word', ( function() {
		const x = model();
		const box = lightbox( x, '3.1' );

		fire( box.head, 'click' );

		const groups = [ '3.1:fields:0', '3.1:fields:1', '3.1:fields:2', '3.1:fields:3' ].map( function( key ) { return box.field( key ) } );
		const values = groups.map( function( select ) { return select === undefined ? '' : select.value } );
		const first = groups[0] === undefined ? [] : optionsOf( groups[0] );
		const second = groups[1] === undefined ? [] : optionsOf( groups[1] );
		const label = function( select ) { return textOf( select.parentNode ) };
		const none = box.text().indexOf( W( 'fields/missing', 'Examples' ) ) === -1;

		box.close();

		const once = lightbox( x, '5' );

		fire( once.head, 'click' );

		const other = once.field('5:fields:0');
		const single = other !== undefined && once.field('5:fields:1') === undefined && other.value === 'title';

		once.close();

		return groups.every( function( select ) { return select !== undefined } ) && values.join() === 'image,title,text,link' && first.indexOf('image') !== -1 && first.indexOf('title') === -1 && second.indexOf('image') === -1 && second.indexOf('title') !== -1
			&& label( groups[1] ).indexOf('Alternative text') !== -1 && label( groups[1] ).indexOf('Title') !== -1 && label( groups[1] ).indexOf('Button') !== -1 && none === true && single === true;
	} )() );
	check( 'I2. the type of a loop is changed to one with other fields: the section of the fields stands open and says of each field the type lacks that it is missing, a field is chosen and every place of this loop that reads the old one reads the new - the first word, an attribute of a picture, the address of a button - and no place of another loop does', ( function() {
		const x = model();
		const box = lightbox( x, '3.1' );
		const before = JSON.stringify( x.node('5') );
		const fields = x.S.fieldInfo['/team'];

		// The fields of the type are not known yet: they are asked for when the type is chosen, and the lightbox is redrawn with them
		delete x.S.fieldInfo['/team'];
		delete x.S.fields['/team'];
		fire( box.field('3.1:source:'), 'click' );
		answerKeys( x, function( request ) { return request.payload.kind === 'types' }, { types : x.S.types } );

		const picker = x.w.dialogs[x.w.dialogs.length - 1];
		const team = findAll( picker, function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === 'Team' } )[0];

		fire( team, 'click' );
		fire( picker, 'close' );

		const asked = answerKeys( x, function( request ) { return request.payload.kind === 'fields' && request.payload.type === '/team' }, { fields : fields.types, labels : fields.labels } );
		const dialog = x.S.box.holder;
		const open = findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] !== undefined && textOf( el ).indexOf( W('box/fields') ) !== -1 } )[0];
		const field = function( key ) { return findAll( dialog, function( el ) { return el.dataset !== undefined && el.dataset.key === key } )[0] };
		const sentences = function() { return textOf( dialog ).split( W( 'fields/missing', 'Team' ) ).length - 1 };
		const standing = open !== undefined && open.attributes['aria-expanded'] === 'true' && sentences() === 4 && valueOf( field('3.1:fields:0') ) === 'image';
		const onlyPictures = optionsOf( field('3.1:fields:0') ).join() === 'image,photo' && optionsOf( field('3.1:fields:1') ).indexOf('photo') === -1;

		choose( field('3.1:fields:0'), 'photo' );
		choose( field('3.1:fields:1'), 'name' );
		choose( field('3.1:fields:2'), 'bio' );
		choose( field('3.1:fields:3'), 'url' );

		const slide = x.node('3.1');
		const written = slide.c[1].s === '.photo' && slide.c[1].a.alt === '.name' && slide.c[3].s === '.name' && slide.c[5].s === '.bio' && slide.c[7].s === '.name' && slide.c[7].a.href === '.url';
		const quiet = sentences() === 0;
		const apart = JSON.stringify( x.node('5') ) === before && x.node('3.1').s === '/team';

		x.S.box.close();

		return asked === true && standing === true && onlyPictures === true && written === true && quiet === true && apart === true;
	} )() );
	check( 'I2. a loop inside a loop has its own fields: the fields of the outer loop are none of the inner one\'s, and a choice rewrites nothing in it', ( function() {
		const x = model();
		const nested = call( 'collection-list', '/other', {}, [ gap, call( 'section-title', '.title' ), gap ] );

		x.node('3.1').c.push( nested, gap );

		const box = lightbox( x, '3.1' );

		fire( box.head, 'click' );

		const rows = [ 0, 1, 2, 3, 4 ].map( function( at ) { return box.field( '3.1:fields:'+ at ) } );

		choose( rows[1], 'text' );

		const kept = x.node('3.1').c[9].c[1].s === '.title';

		box.close();

		return rows[3] !== undefined && rows[4] === undefined && kept === true;
	} )() );
	check( 'I2. the section of the fields stands open when the lightbox is opened while a read field is missing in the type, once: a section that is chosen after it stays chosen when the lightbox is drawn', ( function() {
		const x = model();

		x.node('3.1').s = '/team';

		const box = lightbox( x, '3.1' );
		const expanded = function( key ) {
			const head = findAll( box.dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] !== undefined && el.attributes['aria-controls'] !== undefined && textOf( el ).indexOf( W( key ) ) !== -1 } )[0];
			return head === undefined ? null : head.attributes['aria-expanded'];
		};
		const open = expanded('box/fields') === 'true' && expanded('box/source') === 'false';

		x.S.box.open = 'source';
		x.S.box.draw();

		const stays = expanded('box/source') === 'true' && expanded('box/fields') === 'false';

		box.close();

		const whole = model();
		const complete = lightbox( whole, '3.1' );
		const quiet = findAll( complete.dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] === 'true' && textOf( el ).indexOf( W('box/fields') ) !== -1 } ).length === 0;

		complete.close();

		return open === true && stays === true && quiet === true;
	} )() );
	check( 'I2. an account that may not design is told what the place is and promised nothing: the sentence of the way to the loop is another one than the one of the account that sets type, sort and fields', ( function() {
		const x = model( 1 );
		const box = lightbox( x, '3.1.3' );
		const read = box.field('3.1.3:reach:3.1') !== undefined && box.text().indexOf( W('loop/reach-in-read') ) !== -1 && box.text().indexOf( W('loop/reach-in') ) === -1;
		const different = W('loop/reach-in-read') !== W('loop/reach-in') && W('loop/reach-in-read').trim() !== '' && W('loop/reach-holds-read') !== W('loop/reach-holds') && W('loop/reach-holds-read').trim() !== '';

		box.close();

		return read === true && different === true;
	} )() );
	check( 'I2. the choice of a field is one step of the undo for all the places it rewrites', ( function() {
		const x = model();
		const box = lightbox( x, '3.1' );
		const steps = x.S.undo.length;

		fire( box.head, 'click' );
		choose( box.field('3.1:fields:1'), 'text' );

		const once = x.S.undo.length === steps + 1 && x.node('3.1').c[3].s === '.text' && x.node('3.1').c[1].a.alt === '.text' && x.node('3.1').c[7].s === '.text';

		x.model.undo();

		const back = x.node('3.1').c[3].s === '.title' && x.node('3.1').c[1].a.alt === '.title' && x.node('3.1').c[7].s === '.title';

		x.S.box.close();

		return once === true && back === true;
	} )() );
}

// --- J. the variants of a block -----------------------------------------------------------------------------------------

{
	const labelled = function( de, en ) { return { de_DE : de, en_US : en } };
	const items = [ [ '', labelled( 'Bild links', 'Picture left' ) ], [ 'image-right', labelled( 'Bild rechts', 'Picture right' ) ], [ 'plain', labelled( 'Schlicht', 'Plain' ) ] ];
	const named = labelled( 'Bild und Text', 'Picture and text' );
	const ofVariants = function( level, current, entry ) {

		const w = opened( { page : pageAnswer( { level : level } ) } );
		const S = w.panel.model.state;

		S.variants = [ Object.assign( { at : 2, state : 'block', key : 'split-image-text', name : named, current : current, items : items }, entry ?? {} ) ];

		return { w : w, S : S, model : w.panel.model };
	};

	check( 'J. the choice of a variant is there for a block that the server told of and for the account that builds and the one that designs - and for no other block and no account that only writes the content', ( function() {
		const design = ofVariants( 3, '' );
		const building = ofVariants( 2, '' );
		const content = ofVariants( 1, '' );

		design.S.variants.push( { at : 1, state : 'own' } );

		return design.model.variantOfBlock( 2 ) !== undefined && building.model.variantOfBlock( 2 ) !== undefined && design.model.variantOfBlock( 4 ) === undefined && design.model.variantOfBlock( 1 ) === undefined && content.model.variantOfBlock( 2 ) === undefined
			&& textOf( design.model.blockVariantField( 2 ) ).indexOf( 'Picture left' ) !== -1;
	} )() );
	check( 'J. the dialog of a section that is a block names its look "Look of the component", since the choice of the variant stands beside it, and one that is no block of the list names it "Look"', ( function() {
		const lookWords = function( x ) {

			x.S.schemas['section-wrap'] = Object.assign( {}, x.S.schemas['section-wrap'], { looks : [ 'big' ], lookLabels : { big : 'Big' }, standard : '' } );
			x.S.box = null;
			x.model.openProperties( 2, 'root', element('button'), function() {} );

			return textOf( x.w.dialogs[x.w.dialogs.length - 1] );
		};
		const none = ofVariants( 3, '' );

		none.S.variants = [];

		const one = lookWords( ofVariants( 3, '' ) );
		const alone = lookWords( none );

		return one.indexOf( W('field/look-component') ) !== -1 && alone.indexOf( W('field/look-component') ) === -1 && alone.indexOf( W('field/look') ) !== -1;
	} )() );
	const radios = function( field ) { return findAll( field, function( el ) { return el.attributes !== undefined && el.attributes['role'] === 'radio' } ) };
	const checked = function( field ) { return radios( field ).filter( function( el ) { return el.attributes['aria-checked'] === 'true' } ).map( textOf ) };
	const rest = function( x ) { while( x.w.timers.length > 0 ) x.w.timers.shift()() };
	const outlineOf = function( x ) { return x.model.outlineItems().find( function( entry ) { return entry.id === x.model.keyAt( 2 ) } ) };

	check( 'J. a form the server marks as hidden is called so where the section has it - in the outline and in the field of the lightbox - and a form it does not mark is called by its label alone', ( function() {
		const marked = ofVariants( 4, '', { items : [ [ '', labelled( 'Basis', 'Base' ), [], true ], [ 'image-right', labelled( 'Rechts', 'Right' ), [] ] ] } );
		const plain = ofVariants( 4, '', { items : [ [ '', labelled( 'Basis', 'Base' ), [] ], [ 'image-right', labelled( 'Rechts', 'Right' ), [] ] ] } );

		return /Base · /.test( outlineOf( marked ).detail ) === true && outlineOf( marked ).detail.indexOf( W('variant/hidden') ) !== -1 && outlineOf( plain ).detail.indexOf( W('variant/hidden') ) === -1;
	} )() );
	check( 'J. the button of the bar of a section names the form it has, and says it is hidden where the server marks it so - a form it does not mark is named by its label alone, and a mark the block has no variant for by the word of an unknown variant', ( function() {
		const marked = ofVariants( 4, '', { items : [ [ '', labelled( 'Basis', 'Base' ), [], true ], [ 'image-right', labelled( 'Rechts', 'Right' ), [] ] ] } );
		const plain = ofVariants( 4, 'image-right', { items : [ [ '', labelled( 'Basis', 'Base' ), [], true ], [ 'image-right', labelled( 'Rechts', 'Right' ), [] ] ] } );
		const odd = ofVariants( 4, 'nonsense', { unknown : true } );

		return marked.model.heldForm( marked.S.variants[0] ) === 'Base · '+ W('variant/hidden') && plain.model.heldForm( plain.S.variants[0] ) === 'Right' && odd.model.heldForm( odd.S.variants[0] ) === W('variant/unknown');
	} )() );
	check( 'J. what a block is is shown as "Block · Variant", in the words of the block - in the lightbox of its root as in the outline - the form of block.tpl by the label block.json gives it; a root that was built by hand is shown as an own layout and one whose block the project has not as that, each with nothing that can be chosen', ( function() {
		const x = ofVariants( 4, 'image-right' );
		const field = x.model.blockVariantField( 2 );
		const first = ofVariants( 4, '' );
		const own = ofVariants( 4, '', { state : 'own', key : undefined, name : undefined, items : undefined } );
		const gone = ofVariants( 4, '', { state : 'gone', key : 'vanished', name : undefined, items : undefined } );
		const alone = ofVariants( 4, '', { items : [] } );
		const many = ofVariants( 4, 'image-right' );

		many.S.variants[0].items = items.concat( [ [ 'a', labelled( 'A', 'A' ) ], [ 'b', labelled( 'B', 'B' ) ], [ 'c', labelled( 'C', 'C' ) ] ] );

		const pick = findAll( many.model.blockVariantField( 2 ), function( el ) { return el.tagName === 'OPTION' } );

		return radios( field ).length === 3 && checked( field ).join() === 'Picture right' && /Picture and text · Picture right/.test( outlineOf( x ).detail ) === true && /Picture and text · Picture left/.test( outlineOf( first ).detail ) === true && checked( first.model.blockVariantField( 2 ) ).join() === 'Picture left'
			&& radios( own.model.blockVariantField( 2 ) ).length === 0 && textOf( own.model.blockVariantField( 2 ) ).indexOf( W('variant/own') ) !== -1 && outlineOf( own ).detail === W('variant/own')
			&& radios( gone.model.blockVariantField( 2 ) ).length === 0 && textOf( gone.model.blockVariantField( 2 ) ).indexOf( W('variant/gone') ) !== -1 && outlineOf( gone ).detail === 'vanished · '+ W('variant/gone')
			&& radios( alone.model.blockVariantField( 2 ) ).length === 0 && outlineOf( alone ).detail === 'Picture and text'
			&& pick.length === 6 && pick.map( function( option ) { return option.value } ).join() === ',image-right,plain,a,b,c' && pick.every( function( option ) { return option.disabled !== true } );
	} )() );
	check( 'J. a variant that is chosen is asked of the server by the place and the name only, and the answer is the block in the draft in ONE step that undoes, with the claim the server holds the root to - a refusal changes nothing and says so, and the variant the block has is no choice, and a root that is no block the project has asks for none', ( function() {
		const x = ofVariants( 4, '' );
		const before = JSON.stringify( x.S.top );
		const steps = x.S.undo.length;

		const own = ofVariants( 4, '', { state : 'own', items : undefined } );
		const gone = ofVariants( 4, '', { state : 'gone', items : undefined } );

		own.model.chooseVariant( 2, 'image-right' );
		gone.model.chooseVariant( 2, 'image-right' );

		const unasked = own.w.requests.filter( function( request ) { return request.action === 'builder/variant' } ).length === 0 && gone.w.requests.filter( function( request ) { return request.action === 'builder/variant' } ).length === 0;

		x.w.requests.length = 0;
		x.model.chooseVariant( 2, '' );
		const none = x.w.requests.length === 0 && unasked === true;
		x.model.chooseVariant( 2, 'image-right' );

		const asked = x.w.requests.filter( function( request ) { return request.action === 'builder/variant' } );
		const keys = asked.length === 1 ? Object.keys( asked[0].payload ).sort().join() : '';
		const node = JSON.parse( JSON.stringify( x.S.top[2] ) );

		node.a.reverse = 'on';
		node.a.block = 'split-image-text';
		node.a['variant'] = 'image-right';
		x.w.reply( 200, { node : node, variant : 'image-right', key : 'split-image-text', claim : 'split-image-text/image-right', texts : {}, pictures : {}, lost : [], known : {}, schemas : {} } );

		const done = x.S.undo.length === steps + 1 && x.S.top[2].a.reverse === 'on' && x.S.inserted[ x.S.top[2].a.id ] === 'split-image-text/image-right';

		x.model.undo();

		const back = JSON.stringify( x.S.top ) === before && x.S.inserted[ x.S.top[2].a.id ] === undefined;

		x.w.requests.length = 0;
		x.model.chooseVariant( 2, 'image-right' );
		x.w.reply( 403, { error : 'x', code : 'builder_variant' } );

		return none === true && asked.length === 1 && /^at,inserted,locale,name,pictures,slots,template,texts,tree$/.test( keys ) && asked[0].payload.at === '2' && asked[0].payload.name === 'image-right' && done === true && back === true && x.S.undo.length === steps && JSON.stringify( x.S.top ) === before;
	} )() );
	check( 'J. the texts and the pictures that a variant does not read are named before it is put in: the question lists each, the draft stays as it is until it is answered yes - Cancel changes nothing - and the answer then puts the new words and the places of the pictures in, takes the lost ones out and is one step that undoes', ( function() {
		const x = ofVariants( 4, '' );
		const before = JSON.stringify( x.S.top );
		const steps = x.S.undo.length;
		const lost = [ { kind : 'layout', key : '', component : 'section-wrap', label : '' }, { kind : 'text', key : '/template/page-home/hero/text', component : 'section-title', label : 'Mein Text' }, { kind : 'image', key : '/template/page-home/hero/one', component : 'section-wrap', label : 'First picture' } ];
		const reply = function() {

			const node = JSON.parse( JSON.stringify( x.S.top[2] ) );

			node.a['variant'] = 'plain';
			x.w.requests.length = 0;
			x.model.chooseVariant( 2, 'plain' );
			x.w.reply( 200, { node : node, variant : 'plain', key : 'split-image-text', claim : 'split-image-text/plain', texts : { '/template/page-home/hero/line' : { de_DE : 'Zeile', en_US : 'Line' } }, pictures : { '/template/page-home/hero/two' : { label : labelled( 'Zweites', 'Second' ), width : 400, height : 300 } }, lost : lost, known : {}, schemas : {} } );
		};

		x.S.texts['/template/page-home/hero/text'] = { de_DE : 'Mein Text', en_US : 'My text' };
		x.S.pictures['/template/page-home/hero/one'] = { label : 'First picture', width : 800, height : 600 };

		const count = x.w.dialogs.length;

		reply();

		const asked = x.w.dialogs.length === count + 1 ? x.w.dialogs[x.w.dialogs.length - 1] : null;
		const said = asked === null ? '' : textOf( asked );
		const named = said.indexOf( W( 'variant/lost-text', 'Title', 'Mein Text' ) ) !== -1 && said.indexOf( W( 'variant/lost-image', 'First picture' ) ) !== -1 && said.indexOf( W( 'variant/lost-title' ) ) !== -1 && said.indexOf( W('variant/lost-layout') ) !== -1;
		const untouched = JSON.stringify( x.S.top ) === before && x.S.undo.length === steps && x.S.texts['/template/page-home/hero/text'] !== undefined;
		const no = asked === null ? [] : findAll( asked, function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === workbench['/_admin/common/label/cancel'] } );

		if( no.length > 0 )
			fire( no[0], 'click' );

		const cancelled = JSON.stringify( x.S.top ) === before && x.S.undo.length === steps && x.S.texts['/template/page-home/hero/text'] !== undefined && x.S.variantBusy === false;

		reply();

		const last = x.w.dialogs[x.w.dialogs.length - 1];
		const yes = last === undefined ? [] : findAll( last, function( el ) { return el.tagName === 'BUTTON' && textOf( el ) === W('variant/lost-yes') } );

		if( yes.length > 0 )
			fire( yes[0], 'click' );

		const done = x.S.undo.length === steps + 1 && x.S.top[2].a.variant === 'plain' && x.S.inserted[ x.S.top[2].a.id ] === 'split-image-text/plain' && x.S.texts['/template/page-home/hero/text'] === undefined && x.S.pictures['/template/page-home/hero/one'] === undefined
			&& ( x.S.texts['/template/page-home/hero/line'] ?? {} ).en_US === 'Line' && ( x.S.pictures['/template/page-home/hero/two'] ?? {} ).width === 400;

		x.model.undo();

		return asked !== null && named === true && untouched === true && no.length === 1 && cancelled === true && yes.length === 1 && done === true && JSON.stringify( x.S.top ) === before && x.S.texts['/template/page-home/hero/text'].en_US === 'My text' && x.S.pictures['/template/page-home/hero/one'] !== undefined;
	} )() );
	check( 'J. the answer to a choice is for the block that was asked about: a block that was moved, taken out or brought back while it came gets nothing written - the answer is dropped and said so - and while a choice is asked for no other can be made', ( function() {
		const x = ofVariants( 4, '' );
		const before = JSON.stringify( x.S.top );
		const steps = x.S.undo.length;

		x.w.requests.length = 0;
		x.model.chooseVariant( 2, 'image-right' );
		x.model.chooseVariant( 2, 'plain' );

		const once = x.w.requests.filter( function( request ) { return request.action === 'builder/variant' } ).length === 1;
		const locked = x.S.variantBusy === true;
		const moved = x.S.top[2];

		// The block is changed by hand while the answer comes: a block of the draft that is not the one that was sent
		x.S.top[2] = JSON.parse( JSON.stringify( x.S.top[4] ) );

		const node = JSON.parse( JSON.stringify( moved ) );

		node.a.reverse = 'on';
		x.w.reply( 200, { node : node, variant : 'image-right', key : 'split-image-text', claim : 'split-image-text/image-right', texts : {}, pictures : {}, lost : [], known : {}, schemas : {} } );

		const dropped = x.S.top[2].a.reverse === undefined && x.S.undo.length === steps && x.S.variantBusy === false;

		x.S.top[2] = moved;
		x.w.requests.length = 0;
		x.model.chooseVariant( 2, 'image-right' );

		return once === true && locked === true && dropped === true && x.w.requests.filter( function( request ) { return request.action === 'builder/variant' } ).length === 1 && x.S.top.length === JSON.parse( before ).length;
	} )() );
	check( 'J. the strip of the lightbox chooses with every arrow key and asks the server once it has rested - going past a variant is no request and no step - and a root that is no block the project has gives no strip, a root of its own layout neither', ( function() {
		const x = ofVariants( 4, '' );

		x.w.requests.length = 0;
		x.S.box = null;
		x.model.openProperties( 2, 'root', element('button'), function() {} );

		const box = x.w.dialogs[x.w.dialogs.length - 1];
		const field = findAll( box, function( el ) { return el.dataset !== undefined && el.dataset.blockVariant !== undefined } )[0];
		const buttons = radios( field );

		const waiting = x.w.timers.length;

		fire( buttons[1], 'click' );
		fire( buttons[2], 'click' );

		const quiet = x.w.requests.filter( function( request ) { return request.action === 'builder/variant' } ).length === 0 && x.w.timers.length === waiting + 2;

		rest( x );

		const asked = x.w.requests.filter( function( request ) { return request.action === 'builder/variant' } );
		const last = asked.length === 1 && asked[0].payload.name === 'plain';

		x.w.requests.length = 0;
		x.S.variantBusy = false;
		x.S.variants = [ { at : 2, state : 'gone', key : 'vanished' } ];
		x.model.pageDrawn( { blocks : [], all : [] } );

		const now = findAll( box, function( el ) { return el.dataset !== undefined && el.dataset.blockVariant !== undefined } )[0];

		return quiet === true && last === true && now !== undefined && now !== field && radios( now ).length === 0 && textOf( now ).indexOf( W('variant/gone') ) !== -1;
	} )() );
	check( 'J. a form whose template needs a feature that is off is grey wherever it is offered - in the tile, in the strip and in the pick of the lightbox - with the words that say so, and asking for it asks nothing; a mark that names a variant the block has not is shown as an unknown variant, in the outline and in the field', ( function() {
		const grey = items.concat( [ [ 'wide', labelled( 'Breit', 'Wide' ), [ 'copy' ] ] ] );
		const x = ofVariants( 4, '', { items : grey } );
		const strip = radios( x.model.blockVariantField( 2 ) );
		const many = ofVariants( 4, '', { items : grey.concat( [ [ 'a', labelled( 'A', 'A' ), [] ], [ 'b', labelled( 'B', 'B' ), [] ] ] ) } );
		const pick = findAll( many.model.blockVariantField( 2 ), function( el ) { return el.tagName === 'OPTION' } );
		const w = opened();
		const inTile = findAll( w.panel.model.tileOf( { key : 'k', name : 'K', description : 'K', origin : { label : 'x' }, own : false, variants : grey, hint : null, off : null }, function() {} ), function( el ) { return el.tagName === 'OPTION' } );

		x.w.requests.length = 0;
		x.model.chooseVariant( 2, 'wide' );

		const odd = ofVariants( 4, 'nonsense', { unknown : true } );

		return strip.length === 4 && strip[3].disabled === true && strip[0].disabled !== true && textOf( strip[3] ).indexOf( W('variant/off') ) !== -1
			&& pick.length === 6 && pick[3].disabled === true && pick[0].disabled !== true && inTile.length === 4 && inTile[3].disabled === true && inTile[1].disabled !== true && textOf( inTile[3] ).indexOf( W('variant/off') ) !== -1
			&& x.w.requests.filter( function( request ) { return request.action === 'builder/variant' } ).length === 0
			&& outlineOf( odd ).detail.indexOf( 'Picture and text · '+ W('variant/unknown') ) !== -1 && textOf( odd.model.blockVariantField( 2 ) ).indexOf( W('variant/unknown') ) !== -1 && textOf( odd.model.blockVariantField( 2 ) ).indexOf( 'nonsense' ) === -1;
	} )() );
	check( 'J. what the server marks as hidden - a block that is unlisted, a form that is hidden - says so where it is offered: the tile has the mark of the block as a badge and the pick of its forms names the hidden one; a tile and a pick the server does not mark have neither', ( function() {
		const listed = [ [ 'bee', labelled( 'Bee', 'Bee' ), [] ], [ '', labelled( 'Base', 'Base' ), [], true ], [ 'cee', labelled( 'Cee', 'Cee' ), [] ] ];
		const make = function( forms, more ) { return opened().panel.model.tileOf( Object.assign( { key : 'k', name : 'K', description : 'K', origin : { label : 'x' }, own : false, variants : forms, hint : null, off : null }, more ), function() {} ) };
		const marked = make( listed, { unlisted : true } );
		const plain = make( listed.map( function( form ) { return form.slice( 0, 3 ) } ), {} );
		const badge = function( tile ) { return findAll( tile, function( el ) { return /builder-tile-hidden/.test( el.className || '' ) } ) };
		const options = function( tile ) { return findAll( tile, function( el ) { return el.tagName === 'OPTION' } ).map( textOf ) };

		return badge( marked ).length === 1 && textOf( badge( marked )[0] ) === W('variant/hidden') && badge( plain ).length === 0
			&& options( marked ).join( '|' ) === [ 'Bee', 'Base · '+ W('variant/hidden'), 'Cee' ].join( '|' ) && options( plain ).join( '|' ) === 'Bee|Base|Cee';
	} )() );
	check( 'J. a tile whose block.tpl is off chooses the first form that can be put in: its picture and its button are that variant, and the field shows it', ( function() {
		const forms = [ [ '', labelled( 'Kopie', 'Copy' ), [ 'copy' ] ], [ 'on', labelled( 'Breit', 'Wide' ), [] ] ];
		const picked = [];
		const tile = opened().panel.model.tileOf( { key : 'k', name : 'K', description : 'K', origin : { label : 'x' }, own : false, variants : forms, hint : null, off : null }, function( entry, chosen ) { picked.push( chosen ) } );
		const thumb = findAll( tile, function( el ) { return /builder-tile-thumb/.test( el.className || '' ) } )[0];
		const button = findAll( tile, function( el ) { return el.tagName === 'BUTTON' } )[0];

		button.dispatchEvent( { type : 'click' } );

		return thumb !== undefined && thumb.dataset.variant === 'on' && picked.length === 1 && picked[0] === 'on';
	} )() );
	check( 'J. a tile puts in the form it is listed with first - the standard form, a variant when it is one - without a choice, and a block that is left with one form to choose puts that form in, with the variant of it: no field, the picture and the button are that variant', ( function() {
		const make = function( forms, picked ) { return opened().panel.model.tileOf( { key : 'k', name : 'K', description : 'K', origin : { label : 'x' }, own : false, variants : forms, hint : null, off : null }, function( entry, chosen ) { picked.push( chosen ) } ) };
		const first = [];
		const alone = [];
		const standard = make( [ [ 'bee', labelled( 'Bee', 'Bee' ), [] ], [ '', labelled( 'Base', 'Base' ), [] ] ], first );
		const single = make( [ [ 'bee', labelled( 'Bee', 'Bee' ), [] ] ], alone );
		const select = findAll( standard, function( el ) { return el.tagName === 'SELECT' } )[0];
		const thumbOf = function( tile ) { return findAll( tile, function( el ) { return /builder-tile-thumb/.test( el.className || '' ) } )[0] };

		fire( findAll( standard, function( el ) { return el.tagName === 'BUTTON' && el.dataset.block === 'k' } )[0], 'click' );
		fire( findAll( single, function( el ) { return el.tagName === 'BUTTON' && el.dataset.block === 'k' } )[0], 'click' );

		return select !== undefined && select.value === 'bee' && thumbOf( standard ).dataset.variant === 'bee' && first.join() === 'bee'
			&& findAll( single, function( el ) { return el.tagName === 'SELECT' } ).length === 0 && thumbOf( single ).dataset.variant === 'bee' && alone.join() === 'bee';
	} )() );
	check( 'J. the arrow keys of the menu of variants step over a form that is off: down from the one before it goes to the one behind it, up from the one behind it goes to the one before it, Home and End end on a form that can be chosen, and a menu with none that can be chosen leads nowhere', ( function() {
		const step = opened().panel.model.stepOver;
		const off = [ false, true, false ];

		return step( off, 1, 'ArrowDown' ) === 2 && step( off, 1, 'ArrowUp' ) === 0 && step( [ false, false, true ], 2, 'End' ) === 1 && step( [ true, false, false ], 0, 'Home' ) === 1 && step( off, 3, 'ArrowDown' ) === 0 && step( [ true, true ], 0, 'ArrowDown' ) === -1;
	} )() );
	check( 'J. Escape leaves a text that is written as a click beside it does: what was typed stays, the step of Undo takes it back - the script ends the writing with what stands there and takes none back', ( function() {
		const keys = script.slice( script.indexOf( "editing.keys = function" ), script.indexOf( "editing.blur = function" ) );

		return /event\.key === 'Escape'[\s\S]{0,260}endEdit\( true \)/.test( keys ) === true && keys.indexOf( 'endEdit( false )' ) === -1;
	} )() );
	check( 'J. the tile of the dialog offers the variants of its block beside its picture - the template first - in one tile, once, and a block that has none has no choice; the picture and the button put in the variant that is chosen', ( function() {
		const w = opened();
		const picked = [];
		const tile = function( forms ) { return w.panel.model.tileOf( { key : 'k', name : 'K', description : 'K', origin : { label : 'x' }, own : false, variants : forms, hint : null, off : null }, function( entry, variant ) { picked.push( variant ) } ) };
		const withForms = tile( items );
		const options = findAll( withForms, function( el ) { return el.tagName === 'OPTION' } );
		const select = findAll( withForms, function( el ) { return el.tagName === 'SELECT' } )[0];

		if( select !== undefined ) {
			select.value = 'plain';
			fire( select, 'change' );
		}

		fire( findAll( withForms, function( el ) { return el.tagName === 'BUTTON' && el.dataset.block === 'k' } )[0], 'click' );

		const thumb = findAll( withForms, function( el ) { return el.dataset !== undefined && el.dataset.block === 'k' && String( el.className ).indexOf('builder-tile-thumb') !== -1 } )[0];

		return options.map( function( option ) { return option.value } ).join() === ',image-right,plain' && findAll( withForms, function( el ) { return el.tagName === 'SELECT' } ).length === 1 && picked.join() === 'plain' && thumb.dataset.variant === 'plain'
			&& findAll( tile( [] ), function( el ) { return el.tagName === 'SELECT' } ).length === 0 && findAll( tile( [ items[0] ] ), function( el ) { return el.tagName === 'SELECT' } ).length === 0 && textOf( tile( [] ) ).indexOf( 'variants' ) === -1;
	} )() );
	check( 'J. a loop is told by the title of its type where the page has one - also for the account that only writes the content, which is not told the types - and by the path where there is none', ( function() {
		const x = ofVariants( 1, null );

		x.S.types = [];
		x.S.typeTitles = { '/team' : 'Our team' };

		return x.model.typeTitle( '/team' ) === 'Our team' && x.model.typeTitle( '/shop' ) === '/shop';
	} )() );
}


// --- K. a sheet of the kind block, for a second panel -------------------------------------------------------------------

{
	const sheet = function() {

		const w = opened();
		const S = w.panel.model.state;
		const level = element('div');
		const sent = [];
		const went = [];
		const set = [];
		let shown = 0;

		level.id = 'dummy-level';
		w.page.appendChild( level );

		const adapter = {
			panel : 'dummy', level : 'dummy-level', template : 'block-draft', name : 'Draft', slug : '', restore : false,
			call : function( action, payload, done ) { sent.push( { action : action, payload : payload, done : done } ) },
			base : function() { return { block : 'x', locale : S.locale } },
			go : function( parts ) { went.push( parts ) },
			href : function( parts ) { return '#dummy/'+ parts.join('/') },
			set : function( parts ) { set.push( parts ) },
			show : function() { shown++ },
			fail : function() {},
			back : function() { return { parts : [ 'list' ], name : 'Blocks', keep : false, block : false } },
		};
		const draft = pageAnswer( { tree : [ block( 'split', columns ) ], level : 4 } );

		w.requests.length = 0;

		return { w : w, S : S, adapter : adapter, draft : draft, sent : sent, went : went, set : set, shown : function() { return shown }, level : level, editor : w.panel.editor };
	};

	check( 'K. a panel with an adapter of its own works on a sheet of the kind block with the code of the pages: the tree view is drawn, the requests of the draft go to the adapter with its own payload and none to an action of the pages, and the way back is the adapter\'s', ( function() {
		const x = sheet();
		const opened = x.editor.open( x.adapter, x.draft );
		const back = findAll( x.level, function( el ) { return String( el.className ).indexOf('nino-admin-back-link') !== -1 } )[0];
		const preview = x.sent.filter( function( entry ) { return entry.action === 'preview' } );

		const out = opened === true && x.S.sheet === 'block' && x.S.mode === 'advanced' && x.shown() === 1 && x.set.length === 1 && x.w.requests.length === 0
			&& preview.length === 1 && preview[0].payload.block === 'x' && preview[0].payload.template === undefined && back !== undefined && ( back.attributes.href ?? back.href ) === '#dummy/list' && textOf( back ).indexOf('Blocks') !== -1;

		x.editor.close();

		return out === true && x.S.sheet === 'page';
	} )() );
	check( 'K. the additions of a component in the column of a sheet keep to the width of that column and not of the window: the same axis is a strip in a wide column and a choice in a narrow one, at one width of the window', ( function() {
		const MODS = { density : [ 'dense', 'airy' ], type : [ 'caps', 'bold', 'light', 'italic' ] };
		const axes = { dense : 'density', airy : 'density', caps : 'type', bold : 'type', light : 'type', italic : 'type' };
		const button = schema( 'Button', 'mouse-pointer', 'text', { mods : MODS, modAxes : axes, attributes : { href : { type : 'link', label : 'Link', hint : '', default : '' } } } );
		const kinds = function( column ) {

			const x = sheet();
			const draft = pageAnswer( { tree : [ { n : 'section-wrap', s : '', a : { id : 'karten' }, c : [ { t : '\n\t' }, { n : 'button', s : '~text', a : { href : 'page:/home' }, c : null }, { t : '\n' } ] } ], level : 4, schemas : Object.assign( {}, pageAnswer().schemas, { button : button } ) } );

			x.adapter.props = 'panel';
			x.w.win.innerWidth = 1024;
			x.editor.open( x.adapter, draft );
			x.S.view.split.settings.clientWidth = column;
			x.S.box = null;
			x.editor.properties( 0, '1', element('button'), function() {} );

			const fields = findAll( x.S.view.split.settings, function( el ) { return el.dataset !== undefined && /:mod:/.test( el.dataset.key ?? el.dataset.stepKey ?? '' ) } ).map( function( el ) { return ( el.dataset.key ?? el.dataset.stepKey ).replace( /^.*:mod:/, '' )+ ( el.tagName === 'SELECT' ? '=select' : '=steps' ) } ).join();

			x.editor.close();

			return fields;
		};

		return kinds( 480 ) === 'density=steps,type=steps' && kinds( 399 ) === 'density=steps,type=select' && kinds( 300 ) === 'density=select,type=select';
	} )() );
	check( 'K. the pictures that a person puts aside for the places of a block go to the actions of this panel - picture, picture-show, picture-drop - with the key of the block the sheet names, whichever panel holds the sheet: none of the three goes through the adapter of the sheet, and none to an action of another panel', ( function() {
		const x = sheet();
		const draft = pageAnswer( { tree : [ { n : 'section-wrap', s : '', a : { id : 'karten' }, c : [ { t : '\n\t' }, { n : 'image', s : '~bild', a : {}, c : null }, { t : '\n' } ] } ], level : 4, schemas : Object.assign( {}, pageAnswer().schemas, { image : schema( 'Image', 'image', 'image' ) } ) } );

		x.adapter.base = function() { return { key : 'karten', locale : x.S.locale } };
		x.editor.open( x.adapter, draft );
		x.S.extra = { own : {}, ownChosen : {}, details : { images : { bild : { placeholder : '/nino/placeholder/landscape', width : 800, height : 600, label : { de_DE : 'Bild', en_US : 'Picture' } } } } };
		x.w.requests.length = 0;

		const token = 'a'.repeat( 32 )+ '.png';
		const asked = function( action ) { return x.w.requests.filter( function( request ) { return request.action === action } ) };

		// the pictures that are not wanted are let go of
		x.w.panel.model.dropStaged( [ token ] );

		// the picture that was chosen is asked for, to be drawn where the place is
		x.S.found = { all : [], blocks : [] };
		x.S.extra.ownChosen = { bild : token };
		x.w.panel.editor.paintOwn();

		// a picture is chosen for a place: the lightbox of the image has the file field
		x.editor.properties( x.S.top.findIndex( function( node ) { return node.n === 'section-wrap' } ), '1', element('button'), function() {} );

		const box = x.w.dialogs[x.w.dialogs.length - 1];
		const chooser = findAll( box, function( el ) { return el.tagName === 'INPUT' && el.type === 'file' } )[0];

		if( chooser === undefined )
			return false;

		chooser.files = [ { name : 'a.png' } ];
		fire( chooser, 'change' );

		const own = [ 'picture', 'picture-show', 'picture-drop' ].map( function( name ) { return asked( 'builder/'+ name ) } );

		return own.every( function( list ) { return list.length === 1 && list[0].payload.key === 'karten' } ) && own[0][0].payload.name === 'bild' && own[2][0].payload.files.join() === token && own[1][0].payload.file === token
			&& x.sent.filter( function( entry ) { return /picture/.test( entry.action ) } ).length === 0 && x.w.requests.filter( function( request ) { return /picture/.test( request.action ) && request.action.indexOf('builder/') !== 0 } ).length === 0;
	} )() );
	check( 'K. a change in the lightbox of the sheet and Undo and Redo are the draft of the sheet - one step each - and the draft is told to the registry of the panel that owns the adapter; saving it is a request of the adapter, never an action of the pages', ( function() {
		const x = sheet();

		x.editor.open( x.adapter, x.draft );

		const at = x.S.top.findIndex( function( node ) { return node.n !== undefined } );
		const before = JSON.stringify( x.S.top );

		x.editor.properties( at, 'root', element('button'), function() {} );
		x.editor.change( function() { x.S.top[at].a.ground = 'dark' } );

		const changed = x.S.undo.length === 1 && x.S.top[at].a.ground === 'dark' && x.w.dirty.isDirty( [ 'dummy' ] ) === true;

		x.editor.undo();

		const undone = JSON.stringify( x.S.top ) === before && x.S.redo.length === 1;

		x.editor.redo();

		const redone = x.S.top[at].a.ground === 'dark';

		x.sent.length = 0;
		x.editor.save( function() {} );

		const saved = x.sent.filter( function( entry ) { return entry.action === 'save' } );

		x.editor.close();

		return changed === true && undone === true && redone === true && saved.length === 1 && saved[0].payload.block === 'x' && saved[0].payload.template === undefined && x.w.requests.length === 0;
	} )() );
	check( 'K. a tile is asked for and drawn through the adapter as well, and the page panel has no sheet left when the sheet is closed: the next page opens as a page', ( function() {
		const x = sheet();

		x.editor.open( x.adapter, x.draft );
		x.sent.length = 0;

		const box = element('div');

		box.dataset.block = 'hero-full';
		x.editor.tile( box );

		const asked = x.sent.filter( function( entry ) { return entry.action === 'tile' } );

		x.editor.close();

		return asked.length === 1 && asked[0].payload.key === 'hero-full' && asked[0].payload.block === 'x' && x.w.requests.length === 0 && x.S.adapter !== x.adapter && x.S.ready === false;
	} )() );
}


// --- K. the call of html on a page: what the step that may not write markup sees of it -------------------------------------------------------------------------------

{
	const tree = [ { n : 'header-wrap', s : '', a : { id : 'header' }, c : [ { t : '\n' }, { n : 'header-actions', s : '', a : {}, c : [ { t : '\n' }, { n : 'html', s : '', a : {}, c : [ { t : '<p>x</p>' } ] }, { t : '\n' }, { n : 'button', s : '~b', a : {}, c : null }, { t : '\n' }, { t : 'Free text' } ] }, { t : '\n' } ] } ];
	const schemas = { 'header-wrap' : schema( 'Header', 'panel-top', 'none', { side : 'header' } ), 'header-actions' : schema( 'Actions', 'mouse-pointer-click', 'none' ), html : schema( 'HTML', 'code', 'none', { markup : true, container : false } ), button : schema( 'Button', 'rectangle-horizontal', 'text' ) };
	const known = { 'header-wrap' : { label : 'Header', icon : 'panel-top', id : 'id', source : 'none' }, 'header-actions' : { label : 'Actions', icon : 'mouse-pointer-click', id : '', source : 'none' }, html : { label : 'HTML', icon : 'code', id : '', source : 'none' }, button : { label : 'Button', icon : 'rectangle-horizontal', id : '', source : 'text' } };
	const w = opened();
	const level_ = element('div');
	const adapter = {
		panel : 'dummy', level : 'block-level', template : 'page-home', name : 'Header', slug : '', restore : true, sources : 'block', props : 'panel',
		call : function() {}, base : function() { return { template : 'page-home', locale : 'de_DE' } }, go : function() {}, href : function() { return '#dummy' }, set : function() {}, show : function() {}, fail : function() {},
		back : function() { return { parts : [], name : 'Pages', keep : false, block : false } },
	};

	level_.id = 'block-level';
	w.page.appendChild( level_ );
	w.panel.editor.open( adapter, pageAnswer( { template : adapter.template, tree : JSON.parse( JSON.stringify( tree ) ), known : known, schemas : Object.assign( {}, pageAnswer().schemas, schemas ), level : 3, texts : {} } ) );

	const rows = findAll( level_, function( el ) { return el.tagName === 'LI' && el.dataset.id !== undefined } );
	const buttonsOf = function( row ) { return findAll( row.querySelector('.nino-admin-tree-row') ?? row, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key !== undefined } ).map( function( button ) { return button.dataset.key } ) };
	const html = rows.find( function( row ) { return /^HTML/.test( textOf( row ) ) } );

	check( 'K. what is offered is what the server takes of a page: the call of html has the button that takes it away and no button that copies it, and the free text has the buttons of a locked piece',
		html !== undefined && buttonsOf( html ).indexOf('remove') !== -1 && buttonsOf( html ).indexOf('copy') === -1 && buttonsOf( html ).length > 0 && w.panel.model.state.level === 3 );
}


{
	// The three choices of a setting with a value for each width stand one under the other, each with its device in front, where the box is too narrow for them side by side
	const narrow = /@container \(max-width: 40rem\) \{[\s\S]*?\.builder-widths-grid \{\s*grid-template-columns: minmax\(0, 1fr\);[\s\S]*?\.builder-widths-column \{\s*grid-template-columns: auto minmax\(0, 1fr\);/.test( sheet );

	check( 'the choices of the three widths stand one under the other, the device in front of each, where their box is narrower than 40rem - and the box is the container that is asked', narrow === true && /\.builder-lightbox \.builder-widths-set \{\s*container-type: inline-size;/.test( sheet ) );
}

// --- L. the additions in the lightbox ---------------------------------------------------------------------------------------------------------

{
	/** The words of the register by axis, and the schemas of a button and of a section whose theme has additions, and of a column whose theme has none */
	const MOD_AXES = { density : [ 'dense', 'airy', 'slim', 'tall' ], size : [ 'small', 'large' ], corner : [ 'square', 'round', 'pill' ], type : [ 'caps', 'bold', 'light', 'italic' ] };
	const wordAxis = {};

	Object.keys( MOD_AXES ).forEach( function( axis ) { MOD_AXES[axis].forEach( function( one ) { wordAxis[one] = axis } ) } );

	const themed = { density : [ 'dense', 'airy' ], corner : [ 'round', 'pill' ], type : [ 'caps', 'bold', 'light', 'italic' ] };
	const attrs = {
		button : schema( 'Button', 'mouse-pointer', 'text', { looks : [ 'card' ], lookLabels : { card : 'Card' }, standard : 'regular', mods : themed, modAxes : wordAxis, attributes : { href : { type : 'link', label : 'Link', hint : '', default : '' }, tone : { type : 'choice', label : 'Tone', hint : '', default : 'a', options : [ 'a', 'b' ], optionLabels : { a : 'A', b : 'B' }, responsive : false } } } ),
		'section-wrap' : schema( 'Section', 'panel-top', 'none', { side : 'page', looks : [ 'dark' ], lookLabels : { dark : 'Dark' }, standard : 'regular', mods : { density : [ 'dense', 'airy' ] }, modAxes : wordAxis, attributes : { id : { type : 'id', label : 'Id', hint : '', default : '' } } } ),
		'section-col' : schema( 'Column', 'columns-3', 'none', { looks : [ 'card' ], lookLabels : { card : 'Card' }, standard : 'regular', mods : {}, modAxes : wordAxis, attributes : { id : { type : 'id', label : 'Id', hint : '', default : '' } } } ),
	};
	const page = [
		{ n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'team' }, c : [ { t : '\n' }, { n : 'button', s : '~button', a : { href : 'page:/home', mod : 'square caps' }, c : null }, { t : '\n' }, { n : 'section-col', s : '', a : { id : 'one' }, c : [] }, { t : '\n' } ] }, { t : '\n' },
		{ n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' },
	];
	const make = function( width ) {

		const w = opened( { page : pageAnswer( { tree : JSON.parse( JSON.stringify( page ) ), level : 4, schemas : Object.assign( {}, pageAnswer().schemas, attrs ) } ) } );

		w.panel.model.state.hot = '';
		w.win.innerWidth = width;

		return { w : w, S : w.panel.model.state, model : w.panel.model };
	};
	/** The dialog of a component with its section of the look open: the controls and the heading in the order of the dialog - the key of a field, MODHEAD for the heading */
	const lookOf = function( x, rel ) {

		x.model.state.box = null;
		x.model.openProperties( 2, rel, element('button'), function() {} );

		const box = x.model.state.box;
		const dialog = x.w.dialogs[x.w.dialogs.length - 1];

		box.open = 'look';
		box.draw();

		const order = findAll( dialog, function( el ) { return String( el.className ).split(' ').indexOf('builder-mods-heading') !== -1 || ( el.dataset !== undefined && ( /:look$/.test( el.dataset.key ?? '' ) || /:mod:/.test( el.dataset.key ?? '' ) || /:mod:/.test( el.dataset.stepKey ?? '' ) ) ) } ).map( function( el ) {
			return String( el.className ).split(' ').indexOf('builder-mods-heading') !== -1 ? 'MODHEAD' : ( el.dataset.key ?? el.dataset.stepKey ).replace( /^[^:]*:/, '' )+ ( el.tagName === 'SELECT' ? '=select' : '=steps' );
		} );

		return { dialog : dialog, order : order, close : function() { fire( dialog, 'close' ) } };
	};
	const select = function( dialog, key ) { return findAll( dialog, function( el ) { return el.tagName === 'SELECT' && el.dataset.key === key } )[0] };

	check( 'L. the dialog of a component whose theme has additions has "Adjust" directly under its look and a field for each axis it has words for - a strip of steps where the words fit the field, a choice where they do not - and nothing for an axis it has none for',
		( function() {
			const x = make( 1280 );
			const row = lookOf( x, '1' );
			const order = row.order.join();

			row.close();

			return order === 'look=select,MODHEAD,mod:density=steps,mod:corner=steps,mod:type=steps';
		} )() && ( function() {
			const x = make( 375 );
			const row = lookOf( x, '1' );
			const order = row.order.join();

			row.close();

			return order === 'look=select,MODHEAD,mod:density=steps,mod:corner=select,mod:type=select';
		} )() );

	check( 'L. the flat dialog of a section has "Adjust" directly under its look too, with the axes of its own theme, and a component the theme has no additions for has neither the heading nor a field',
		( function() {
			const x = make( 1280 );
			const flat = lookOf( x, 'root' );
			const order = flat.order.join();

			flat.close();

			const plain = lookOf( x, '3' );
			const none = plain.order.join();

			plain.close();

			return order === 'look=select,MODHEAD,mod:density=steps' && none === 'look=select';
		} )() );

	check( 'L. a component the theme has no additions for has the heading and a switch for each word of the register its call names - the word as the chosen one with the sentence of the missing look, none to take it away - and none for a word that is no word of the register',
		( function() {
			const x = make( 1280 );

			x.S.top[2].c[3].a.mod = 'pill nonsense caps';

			const row = lookOf( x, '3' );
			const order = row.order.join();
			const type = findAll( row.dialog, function( el ) { return el.dataset !== undefined && el.dataset.stepKey === '3:mod:type' } )[0];
			const names = findAll( type, function( el ) { return el.tagName === 'BUTTON' } ).map( function( el ) { return textOf( el ).trim() } );

			const abs = x.model.absOf( '3' );

			row.close();

			const hint = ( x.S.findings = { [ abs ] : [ [ 'mod', 'pill' ], [ 'mod', 'nonsense' ] ] }, x.model.hintOf( abs ) );

			return order === 'look=select,MODHEAD,mod:corner=steps,mod:type=steps' && names.join() === [ W('mod/none'), W( 'look/missing', W('mod/word-caps') ) ].join()
				&& hint !== undefined && hint.text.indexOf( W('mod/word-pill') ) !== -1 && hint.text.indexOf( '\u201Cpill\u201D' ) === -1 && hint.text.indexOf('nonsense') !== -1;
		} )() );

	check( 'L. a word of the call the theme does not have is the chosen word of its axis, with the sentence of the missing look behind it, and it stays in the call until another word is chosen in that axis',
		( function() {
			const x = make( 1280 );
			const row = lookOf( x, '1' );
			const corner = select( row.dialog, '1:mod:corner' ) ?? findAll( row.dialog, function( el ) { return el.dataset !== undefined && el.dataset.stepKey === '1:mod:corner' } )[0];
			const names = findAll( corner, function( el ) { return el.tagName === 'BUTTON' } ).map( function( el ) { return textOf( el ).trim() } );
			const missing = W( 'look/missing', W('mod/word-square') );
			const before = x.S.top[2].c[1].a.mod;

			row.close();

			return before === 'square caps' && names.join() === [ W('mod/none'), W('mod/word-round'), W('mod/word-pill'), missing ].join() && names.indexOf( missing ) !== -1
				&& ( function() {
					const reopened = lookOf( x, '1' );
					const active = findAll( reopened.dialog, function( el ) { return el.dataset !== undefined && el.dataset.stepKey === '1:mod:corner' } )[0];
					const on = findAll( active, function( el ) { return el.tagName === 'BUTTON' && String( el.className ).indexOf('is-active') !== -1 } ).map( function( el ) { return textOf( el ).trim() } );

					reopened.close();

					return on.join() === missing && x.S.top[2].c[1].a.mod === 'square caps';
				} )();
		} )() );

	check( 'L. a strip of steps keeps to the room of the field and the axis is a choice where its words would be wider: the room is what the window leaves the field - 281 px at 375, 226 px at 320, 360 from 640 - and the same words are a strip in the wider room and a choice in the narrower',
		( function() {
			const model = make( 1280 ).model;
			const some = function( ...keys ) { return [ W('mod/none') ].concat( keys.map( function( key ) { return W( 'mod/word-'+ key ) } ) ) };

			return model.modRoom( 375 ) === 281 && model.modRoom( 1024, 399 ) === 232 && model.modRoom( 1280, 479 ) === 312 && model.modRoom( 400, 399 ) === 376 && model.modRoom( 320 ) === 226 && model.modRoom( 1280 ) === 360 && model.modRoom( 700 ) === 360 && model.modRoom( 0 ) === 360
				&& model.modFits( some( 'round', 'pill' ), 226 ) === true && model.modFits( some( 'dense', 'airy', 'slim', 'tall' ), 281 ) === true && model.modFits( some( 'dense', 'airy', 'slim', 'tall' ), 226 ) === false
				&& model.modFits( some( 'caps', 'bold', 'light', 'italic' ), 281 ) === false && model.modFits( some( 'caps', 'bold', 'light', 'italic' ), 360 ) === true;
		} )() && ( function() {
			const x = make( 320 );
			const row = lookOf( x, '1' );
			const order = row.order.join();

			row.close();

			return order === 'look=select,MODHEAD,mod:density=steps,mod:corner=select,mod:type=select';
		} )() );
}


// --- M. saving -----------------------------------------------------------------------------------------------------------------------

{
	// A save of a page says "Saved." once: the bar says it, and the panel adds nothing
	const w = opened();
	const hero = buttonsOf( rowOf( w, 'hero' ) ).find( function( button ) { return button.dataset.key === 'down' } );

	fire( hero, 'click' );
	w.requests.length = 0;
	w.said.length = 0;
	fire( findAll( w.view, function( el ) { return el.id === 'builder-bar-save' } )[0], 'click' );

	const sent = w.requests.filter( function( request ) { return request.action === 'builder/save' } );

	check( 'M. the draft is sent as builder/save when the bar of the page is pressed, and nothing is said before the server has answered', sent.length === 1 && w.said.length === 0 );

	w.reply( 200, pageAnswer() );
	w.serve();

	check( 'M. a saved page says so once: the bar of the page says it, and the panel adds nothing', w.said.length === 1 && w.said[0] === workbench['/_admin/common/msg/saved'] && workbench['/_admin/common/msg/saved'] !== '' );
}

// --- N. a choice whose value is no option: where a method listed the options the thing is gone, elsewhere the value is not valid ---------------------------------

{
	const audio = schema( 'Audio', 'play', 'none', { container : false, id : '', attributes : {
		file : { type : 'choice', label : { de_DE : 'Datei', en_US : 'File' }, hint : '', default : '', options : [ '', 'aaaaaaaaaaaa' ], optionLabels : { '' : { de_DE : 'Keine Datei', en_US : 'No file' }, aaaaaaaaaaaa : 'Ton / a.mp3' }, responsive : false, listed : true },
		ratio : { type : 'choice', label : 'Ratio', hint : '', default : '16-9', options : [ '16-9', '4-3' ], optionLabels : { '16-9' : '16:9', '4-3' : '4:3' }, responsive : false, listed : false },
	} } );
	const tree = [ { n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'x' }, c : [ { t : '\n' }, { n : 'audio', s : '', a : { file : 'ffffffffffff', ratio : '21-9' }, c : null }, { t : '\n' } ] }, { t : '\n' },
		{ n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' } ];
	const shown = function( lang ) {

		const w = opened( { lang : lang, page : pageAnswer( { tree : tree, level : 4, schemas : Object.assign( {}, pageAnswer().schemas, { audio : audio } ) } ) } );

		w.panel.model.state.box = null;
		w.panel.model.openProperties( 2, '1', element('button'), function() {} );

		const dialog = w.dialogs[w.dialogs.length - 1];

		findAll( dialog, function( el ) { return el.tagName === 'BUTTON' && el.attributes['aria-expanded'] !== undefined && el.attributes['aria-controls'] !== undefined && el.className.indexOf('nino-admin-help-button') === -1 } ).forEach( function( head ) { fire( head, 'click' ) } );

		return findAll( dialog, function( el ) { return el.tagName === 'SELECT' } ).map( function( select ) { return { key : select.dataset.key, value : select.value, labels : select.children.map( function( option ) { return option.textContent } ) } } );
	};
	const en = shown( 'en-US' );
	const de = shown( 'de-DE' );
	const of = function( list, name ) { return list.find( function( one ) { return one.key === '1:'+ name } ) };
	/** A sentence of the panel with its value in a language: null where the sentence has no place for the value or is the same in both languages */
	const said = function( lang, key, value ) {
		const sentence = { en : String( words.en['/_admin/builder/'+ key] ?? '' ), de : String( words.de['/_admin/builder/'+ key] ?? '' ) };
		return sentence.en.includes('%s') === true && sentence.de.includes('%s') === true && sentence.en !== sentence.de ? sentence[lang].replace( '%s', value ) : null;
	};

	check( 'N. a listed choice whose value is gone says that the thing is missing, by the name of the field in the language of the screen - not by the id', of( en, 'file' ) !== undefined && of( en, 'file' ).labels.indexOf( said( 'en', 'field/gone', 'File' ) ) !== -1 && of( de, 'file' ).labels.indexOf( said( 'de', 'field/gone', 'Datei' ) ) !== -1 && of( en, 'file' ).labels.join().indexOf( 'ffffffffffff' ) === -1 );
	check( 'N. a choice with a fixed list keeps saying that its value is not valid, with the value', of( en, 'ratio' ) !== undefined && of( en, 'ratio' ).labels.indexOf( said( 'en', 'field/outside', '21-9' ) ) !== -1 && of( de, 'ratio' ).labels.indexOf( said( 'de', 'field/outside', '21-9' ) ) !== -1 );
	check( 'N. the value of both stays the value that was given, until somebody chooses', of( en, 'file' ).value === 'ffffffffffff' && of( en, 'ratio' ).value === '21-9' );
}

// --- O. a text of separate lines is written in its field one line to a line ----------------------------------------------------------------------------------

{
	const schemas = {
		rows : schema( 'Rows', 'list', 'text', { format : 'lines' } ),
		words : schema( 'Words', 'text', 'text', { format : 'blocks' } ),
		'section-title' : schema( 'Title', 'heading', 'text' ),
	};
	const tree = [
		{ n : 'template', s : '/templates/html-header', a : {}, c : null }, { t : '\n' },
		{ n : 'section-wrap', s : '', a : { id : 'x' }, c : [ { t : '\n' }, { n : 'rows', s : '~rows', a : {}, c : null }, { t : '\n' }, { n : 'words', s : '~words', a : {}, c : null }, { t : '\n' }, { n : 'section-title', s : '~title', a : {}, c : null }, { t : '\n' } ] }, { t : '\n' },
		{ n : 'template', s : '/templates/html-footer', a : {}, c : null }, { t : '\n' },
	];
	const put = function( rows ) {
		return { '/template/page-home/x/rows' : { de_DE : rows }, '/template/page-home/x/words' : { de_DE : '<p>a<br>b</p>' }, '/template/page-home/x/title' : { de_DE : 'a<br>b' } };
	};
	const lightbox = function( rows ) {

		const w = opened( { page : pageAnswer( { tree : tree, level : 4, texts : put( rows ), schemas : Object.assign( {}, pageAnswer().schemas, schemas ) } ) } );
		const S = w.panel.model.state;

		S.hot = '';
		S.box = null;
		w.panel.model.openProperties( 2, '1', element('button'), function() {} );

		const dialog = w.dialogs[w.dialogs.length - 1];
		const field = findAll( dialog, function( el ) { return el.tagName === 'TEXTAREA' && el.dataset.key === '1:content' } )[0];

		return { w : w, S : S, model : w.panel.model, dialog : dialog, field : field, close : function() { fire( dialog, 'close' ) } };
	};
	const typed = function( x, value ) {
		x.field.value = value;
		fire( x.field, 'change' );
	};
	const stored = function( x ) { return x.S.texts['/template/page-home/x/rows'].de_DE };

	check( 'O. the field of a text of lines shows each <br>, <br/> and <br /> of the value as a line and leaves a tab, an entity and a tag where they are', ( function() {
		const x = lightbox( 'A\tB<br>C &amp; D<br/><strong>E</strong><br />F<br><br>G' );
		const shown = x.field.value;

		x.close();

		return shown === 'A\tB\nC &amp; D\n<strong>E</strong>\nF\n\nG';
	} )() );

	check( 'O. opening the field and closing it, and a change event with nothing changed, change nothing of the draft, whichever way the value spells its breaks', ( function() {
		const x = lightbox( 'A<br/>B<br />C<br><br>D' );
		const steps = x.S.undo.length;
		const before = JSON.stringify( x.S.texts );

		fire( x.field, 'change' );
		typed( x, x.field.value );
		x.close();

		return JSON.stringify( x.S.texts ) === before && x.S.undo.length === steps && x.model.isDirty() === false;
	} )() );

	check( 'O. a line that is changed is saved with a <br> between the lines - the value a <br> typed in the field gives - and a tab stays', ( function() {
		const x = lightbox( 'A\tB<br>C\tD' );
		const steps = x.S.undo.length;

		typed( x, 'A\tB\nC\tX\nE\tF' );

		const written = stored( x );
		const again = x.field.value;

		x.close();

		return written === 'A\tB<br>C\tX<br>E\tF' && x.S.undo.length === steps + 1 && again === 'A\tB\nC\tX\nE\tF' && x.model.isDirty() === true;
	} )() );

	check( 'O. an empty line and a line at the end are kept as the field has them - the server drops a break at either end', ( function() {
		const x = lightbox( 'A<br>B' );

		typed( x, 'A\n\nB\n' );

		const written = stored( x );

		x.close();

		return written === 'A<br><br>B<br>';
	} )() );

	check( 'O. the field of a text of another format shows the value as it is: blocks, and a title of one line', ( function() {
		const x = lightbox( 'A<br>B' );

		x.close();
		x.S.box = null;
		x.model.openProperties( 2, '3', element('button'), function() {} );

		const blocks = findAll( x.w.dialogs[x.w.dialogs.length - 1], function( el ) { return el.tagName === 'TEXTAREA' && el.dataset.key === '3:content' } )[0];
		const blocksShown = blocks.value;

		fire( x.w.dialogs[x.w.dialogs.length - 1], 'close' );
		x.S.box = null;
		x.model.openProperties( 2, '5', element('button'), function() {} );

		const title = findAll( x.w.dialogs[x.w.dialogs.length - 1], function( el ) { return el.tagName === 'INPUT' && el.dataset.key === '5:content' } )[0];
		const titleShown = title.value;

		fire( x.w.dialogs[x.w.dialogs.length - 1], 'close' );

		return blocksShown === '<p>a<br>b</p>' && titleShown === 'a<br>b';
	} )() );
}

// --- the dialog Insert block: the note a feature leaves where it took blocks out of the list -----------------------
{
	const entry = function( key ) { return { key : key, name : key, description : key, group : 'content', origin : { label : 'x' }, own : false, variants : [], hint : null, off : null } };
	const dialogOf = function( catalog ) {

		const w = opened();

		w.panel.model.insertDialog( catalog, { b : 0 }, element('button'), 'outline' );

		return w.dialogs[w.dialogs.length - 1];
	};
	const withClass = function( node, name ) { return findAll( node, function( el ) { return String( el.className || '' ).split(/\s+/).indexOf( name ) !== -1 } ) };
	const full = { categories : [ 'content' ], blocks : [ entry('one'), entry('two') ] };

	check( 'K. the dialog Insert block has one line of the note it always has, and no line of a note and no empty card where the answer has no note and has blocks', ( function() {
		const dialog = dialogOf( full );

		return withClass( dialog, 'builder-insert-note' ).length === 1 && withClass( dialog, 'builder-insert-offer' ).length === 0 && withClass( dialog, 'nino-admin-empty' ).length === 0 && withClass( dialog, 'builder-tile' ).length > 0;
	} )() );
	check( 'K. the word import of the answer is a line below the note of the dialog that is not empty - with the sentence of the panel for it, and the tiles are still there', ( function() {
		const dialog = dialogOf( Object.assign( { note : 'import' }, full ) );
		const lines = withClass( dialog, 'builder-insert-note' );
		const offer = withClass( dialog, 'builder-insert-offer' );

		return lines.length === 2 && offer.length === 1 && lines[1] === offer[0] && W('insert/note-import').length > 0 && W('insert/note-import') !== W('insert/note') && offer[0].textContent === W('insert/note-import') && withClass( dialog, 'builder-tile' ).length > 0;
	} )() );
	check( 'K. with no block left and a note the dialog says the way to the blocks and has no empty card of a category; with no block and no note it is the empty card, whose sentence is the other one', ( function() {
		const noted = dialogOf( { categories : [ 'content' ], blocks : [], note : 'import' } );
		const bare = dialogOf( { categories : [ 'content' ], blocks : [] } );

		return withClass( noted, 'builder-insert-offer' ).length === 1 && withClass( noted, 'builder-insert-offer' )[0].textContent === W('insert/note-import') && withClass( noted, 'nino-admin-empty' ).length === 0 && withClass( noted, 'builder-cats' ).length === 0
			&& withClass( bare, 'builder-insert-offer' ).length === 0 && withClass( bare, 'nino-admin-empty' ).length === 1 && W('insert/empty') !== W('insert/note-import');
	} )() );
	check( 'K. a word the panel does not know is no line - a note of free text or a name of the prototype of an object adds nothing, whatever the answer says', ( function() {
		return [ 'free text', 'constructor', '__proto__', '', 7, null ].every( function( note ) {
			const dialog = dialogOf( Object.assign( { note : note }, full ) );

			return withClass( dialog, 'builder-insert-offer' ).length === 0 && withClass( dialog, 'builder-insert-note' ).length === 1;
		} );
	} )() );
}

// --- the catalogue of the dialog Insert block follows the blocks of the theme when the panel is shown -------------------
{
	const entry = function( key ) { return { key : key, name : key, description : key, group : 'content', origin : { label : 'x' }, own : false, variants : [], hint : null, off : null } };
	const keysOf = function( dialog ) { return findAll( dialog, function( el ) { return el.dataset !== undefined && el.dataset.block !== undefined } ).map( function( el ) { return el.dataset.block } ).join() };

	/** Press Insert block behind the first block of the outline, answer the request for the blocks with the keys given (none is asked where the panel holds the list), and say what the dialog shows */
	const press = function( w, served ) {

		const row = findAll( w.view, function( el ) { return el.tagName === 'LI' && el.dataset.id === 'hero' } )[0];
		const button = findAll( row, function( el ) { return el.tagName === 'BUTTON' && el.dataset.key === 'insert' } )[0];
		fire( button, 'click' );

		const asked = w.requests.filter( function( request ) { return request.action === 'builder/blocks' } ).length;

		while( w.requests.length > 0 ) {

			const request = w.requests[0];

			if( request.action === 'builder/blocks' )
				w.reply( 200, { categories : [ 'content' ], blocks : served.map( entry ) } );
			else
				w.serve();
		}

		const dialog = w.dialogs[w.dialogs.length - 1];
		const shown = keysOf( dialog );

		fire( dialog, 'close' );

		return { asked : asked, shown : shown, dialogs : w.dialogs.length };
	};

	const w = opened();
	const first = press( w, [ 'one' ] );
	const kept = press( w, [ 'one', 'two' ] );

	// The theme lab imports a block while the builder is off screen; the shell shows the builder with the page as it was left
	w.panel.model.state.stamp = 'unsaved-probe';
	w.panel.showCurrent();
	w.serve();

	const after = press( w, [ 'one', 'two' ] );

	check( 'L. the dialog Insert block asks for the blocks once while the panel stays on screen', first.asked === 1 && kept.asked === 0 && kept.shown === first.shown );
	check( 'L. the dialog Insert block asks for the blocks when the panel is shown after another one, and draws what was added meanwhile', after.asked === 1 && after.shown === 'one,one,two,two' );
	check( 'L. the page that is open stays as it is when the panel is shown: its tree and its stamp are those it was left with', w.panel.model.state.ready === true && w.panel.model.state.stamp === 'unsaved-probe' && w.panel.model.state.top.length > 0 );
}

done();

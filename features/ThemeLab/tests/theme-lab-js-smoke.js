/**
 *	Nino features
 *	theme-lab-js-smoke.js		What the script of the panel Theme lab does over the kernel's stand-in of a page and the real Nino.adminUi:
 *
 *												A. the frame: the context bar with the name and the key of the working theme, the tools of the preview, the areas as tabs, the bar of a work
 *												   surface with no Save, and the preview in a split that fills
 *												B. the address: #theme-lab/theme-lab/<area>, an address that names no area is written over with the first
 *												C. the draft: a change marks the bar dirty and is sent - the changed files and the stamp - once the hand has rested; a file that is back to the
 *												   working theme leaves the draft; the address of the preview is the page or the demo, with the query of the token
 *												D. a working theme that moved: the question of a conflict - Reload reads the theme anew and the draft is gone, Overwrite lays the draft over the theme as it
 *												   is, Cancel leaves it; any other refusal is said in the bar
 *												   the draft is in the registry of unsaved input of the shell; only the open area shows; a step through the history follows the address, and a coming back
 *												   keeps the area where there is a draft
 *												E. a website that is no theme website: the hint with the way to the conversion, and no surface
 *												F. every key the script asked for is a fill of both languages, and the languages have the same keys under the panel
 *												G. the area Tokens: a section for the page and one for each group, a field for each token with the value of the working theme, - + and Default; what a press, a typed
 *												   value and Default do to the draft - the part.json of the group, the working theme's with the tokens of the draft in it, or a part that is new with its contract -; a typed
 *												   value that is none is kept out of the draft and blocks Save; Save sends the draft on the stamp and takes what was stored; a theme that moved is read anew; a refusal is
 *												   said in the bar; the values the frame measures stand beside the fields, the word of the CSS where it sets the token
 *												I. the area Theme CSS: the rule is asked once the hand has rested and before Save, what it refuses stays out of the draft with its findings and blocks Save; the area
 *												   Details: the fields are the theme.json of the draft, the brand is in it by the button alone, the picture is sent at once on the stamp; Save as theme asks for a
 *												   name and puts the question of a taken key with the weight destructive; Download as file posts into a frame, whose refusal is read; a stale stamp reads the panel anew
 *
 *												K2. the area Components: the list (order, badges, search, the whole width), the view of a component (the bar with the way back, the strip of its tabs, the address, the held view, ids with the group),
 *												   the preview (the demo, and back unless another page was chosen) and Show in preview (in the request only, never in the draft; it drops with the component, the area or the draft)
 *												L. Take from a theme: the button over the list of the components and in the tab Part, the sources, the choice of a part or a look of the theme chosen (the late answer of an earlier choice dropped), the
 *												   hard dialog of a part with its notes and tick, the soft look, the question of a taken word and how = replace, a draft that stands, no source, a stamp that moved
 *
 *												The helpers are those of tests/harness.js of the checkout, three levels up or the one NINO_ROOT names. theme-lab-smoke.php runs this where node is
 *												on the path.
 *
 *	Usage: node features/ThemeLab/tests/theme-lab-js-smoke.js
 *	       NINO_ROOT=../nino node features/ThemeLab/tests/theme-lab-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate, Buffer */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const own = { en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ), de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ) };
const workbench = Object.assign( fills('_admin/text/en_US.php') );
const blocksRelative = path.relative( root, path.join( featureDir, 'assets/admin-blocks.js' ) );
const takeRelative = path.relative( root, path.join( featureDir, 'assets/admin-take.js' ) );
const poolRelative = path.relative( root, path.join( featureDir, 'assets/admin-pool.js' ) );
const themeDir = path.join( featureDir, '../Theme' );
const themeRelative = path.relative( root, path.join( themeDir, 'assets/admin.js' ) );
const themeWords = fills( path.relative( root, path.join( themeDir, 'text/en_US.php' ) ) );
const copy = function( value ) { return JSON.parse( JSON.stringify( value ) ) };

// The additions of the kernel: the axes and the words of each, as the kernel says them (one process, no copy of the list here)
const KERNEL_MODS = JSON.parse( require( 'child_process' ).execFileSync( 'php', [ '-r', 'require $argv[1]. "/_nino/Nino.php"; echo json_encode( \\Nino\\Components::MODS );', root ], { encoding : 'utf8' } ) );
const KERNEL_AXES = Object.keys( KERNEL_MODS );
const KERNEL_WORDS = [].concat.apply( [], KERNEL_AXES.map( function( axis ) { return KERNEL_MODS[axis] } ) );

// The lab says every axis and every word of the kernel in both languages, and no axis or word the kernel has not
check( 'the lab has a text for every axis and every word of the additions of the kernel in German and in English, and for no other', KERNEL_AXES.length > 0 && KERNEL_WORDS.length > 0 && [ 'en', 'de' ].every( function( language ) {

	const axes = [];
	const words = [];

	Object.keys( own[language] ).forEach( function( key ) {

		const axis = /^\/_admin\/theme-lab\/mod-axis\/([a-z]+)$/.exec( key );
		const word = /^\/_admin\/theme-lab\/mod-word\/([a-z0-9]+(?:-[a-z0-9]+)*)$/.exec( key );

		if( axis !== null && own[language][key] !== '' )
			axes.push( axis[1] );
		else if( word !== null && own[language][key] !== '' )
			words.push( word[1] );
	} );

	return axes.sort().join() === KERNEL_AXES.slice().sort().join() && words.sort().join() === KERNEL_WORDS.slice().sort().join();
} ) );

// The words of the additions are those of the builder, in both languages: an axis as it is written there, a word in the lower case the labs of this panel have - where the builder has the text; the builder's own suite holds that it has them all
check( 'every axis and word of the additions that the builder has a text for is the same word in the lab as in the builder - in German and in English - where a word of the lab is written in lower case', ( function() {

	const builder = { en : fills( path.relative( root, path.join( featureDir, '../Builder/text/en_US.php' ) ) ), de : fills( path.relative( root, path.join( featureDir, '../Builder/text/de_DE.php' ) ) ) };
	let compared = 0;
	const unlike = [];

	[ 'en', 'de' ].forEach( function( language ) {

		KERNEL_AXES.forEach( function( axis ) {

			const there = builder[language]['/_admin/builder/mod/axis-'+ axis];

			if( there !== undefined ) {
				compared++;

				if( there !== own[language]['/_admin/theme-lab/mod-axis/'+ axis] )
					unlike.push( axis );
			}
		} );

		KERNEL_WORDS.forEach( function( word ) {

			const there = builder[language]['/_admin/builder/mod/word-'+ word];

			if( there !== undefined ) {
				compared++;

				if( String( there ).toLowerCase() !== String( own[language]['/_admin/theme-lab/mod-word/'+ word] ).toLowerCase() )
					unlike.push( word );
			}
		} );
	} );

	return compared > 0 && unlike.length === 0;
} )() );

// The keys the script asked for while the suites ran
const asked = new Set();

// The tokens of the list: the page, which has no part in the working theme, and the section, which has one with a token, its looks and a contract
const WORKING = { contract : 'basis@^1.0', tokens : { 'section-title.size' : '120%' }, looks : { 'section-wrap' : { band : { label : { en_US : 'Band' } } } } };
const TOKENS = function() {
	return [
		{ group : 'page', label : '', contract : 'kernel@^2.0', part : '', components : [ { component : '', label : '', tokens : [
			{ key : 'radius', token : '--page-radius', label : 'Corner radius', kind : 'length', default : '.375rem' },
			{ key : 'weight-title', token : '--page-weight-title', label : 'Weight of titles', kind : 'number', default : '700', min : 100, max : 900, step : 100 },
			{ key : 'size', token : '--page-size', label : 'Size of the page', kind : 'text', default : '100%' },
		] } ] },
		{ group : 'section', label : 'Section', contract : 'basis@^1.0', part : JSON.stringify( WORKING ), components : [ { component : 'section-title', label : 'Title', tokens : [
			{ key : 'section-title.size', token : '--section-title-size', label : 'Size of the title', kind : 'text', default : 'var(--page-text-5)' },
			{ key : 'section-title.tracking', token : '--section-title-tracking', label : 'Letter spacing', kind : 'length', default : '0em', signed : true },
			{ key : 'section-title.transform', token : '--section-title-transform', label : 'Case', kind : 'choice', default : 'none', options : [ [ 'none', 'As written' ], [ 'uppercase', 'Capitals' ] ] },
			{ key : 'section-title.colour', token : '--section-title-colour', label : 'Colour', kind : 'colour', default : 'var(--brand-ink)', options : [ [ 'ink', '' ], [ 'accent', '' ] ] },
		] } ] },
	];
};

const ANSWER = function( extra ) {
	return Object.assign( {
		website : true, stamp : 'stamp-1', theme : { key : 'nino', name : 'Nino' },
		pages : [ { path : '/', title : 'Home' }, { path : '/contact', title : '' } ],
		demos : [ { key : 'hero', label : 'Hero' } ],
		tokens : TOKENS(),
	}, extra ?? {} );
};

// The looks of the group Section as far as the fields of its tokens go: its component Title, whose base style has them - the editor of the base style of the title is the address EDITOR
const LOOKS_TITLE = function() {
	return [ { group : 'section', label : 'Section', contract : 'basis@^1.0', part : JSON.stringify( WORKING ), components : [
		{ component : 'section-title', label : 'Title', standard : 'regular', grounds : [], schema : [ { look : 'regular', label : '' }, { look : 'card', label : 'Card' } ], own : [] },
	] } ];
};
const EDITOR = [ 'looks', 'section', 'section-title', 'regular' ];

/** The script in the workbench of a page of its own: the real blocks and shell over one document - the requests held until a test answers them */
function world() {

	const h = adminPage( { 'theme-lab' : [], theme : [] } );
	const mount = element('div');
	const requests = [];
	const panes = {};
	const known = h.doc.getElementById;

	// The pane of the workbench: the head with the title - the strip of the areas is put beside it - and the mount of the panel
	const pane = element('div');
	const head = element('div');
	const title = element('h1');

	pane.setAttribute( 'data-panel', 'theme-lab' );
	head.className = 'admin-panel-head';
	title.className = 'admin-panel-title';
	title.textContent = 'Theme lab';
	head.appendChild( title );
	pane.appendChild( head );
	mount.id = 'theme-lab-list';
	pane.appendChild( mount );
	h.page.appendChild( pane );
	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };

	h.Nino.content.getText = function( key ) {
		asked.add( key );
		return own.en[key] ?? themeWords[key] ?? workbench[key] ?? '';
	};
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), file : data.file, callback : callback } ) } };
	h.Nino.dir = '/site';

	// The shell switches panels with pushState and fires no hashchange: what takes the lab off the screen is the element that has no box any more, which a ResizeObserver tells
	const watchers = [];

	h.box.ResizeObserver = function( callback ) { this.observe = function( target ) { watchers.push( { callback : callback, target : target } ) }; this.disconnect = function() {} };

	// The stand-in element has no layout: the box that holds the frame reports the width of a page
	const created = h.doc.createElement;

	h.doc.createElement = function( tag ) {
		return Object.assign( created.call( h.doc, tag ), { getBoundingClientRect : function() { return { top : 0, left : 0, width : 1280, height : 800 } } } );
	};
	// The menu of a row of a table listens on the document for a press beside it
	if( typeof h.doc.addEventListener !== 'function' ) {
		h.doc.addEventListener = function() {};
		h.doc.removeEventListener = function() {};
	}

	Object.defineProperty( h.dirty, 'entries', { get : function() { return h.dirty._entries }, configurable : true } );
	h.router.start();
	load( relative, h.context );
	load( blocksRelative, h.context );
	load( takeRelative, h.context );
	load( poolRelative, h.context );
	load( themeRelative, h.context );

	const w = {
		h : h, mount : mount, head : head, requests : requests,
		answer : function( status, body ) {
			const request = requests.shift();
			if( request === undefined ) {
				check( 'a request waits for the answer', false );
				return { action : '', payload : {}, callback : function() {} };
			}
			try { request.callback( { status : status, responseJSON : body } ) } catch( error ) { check( 'the answer to '+ request.action +' is taken by the lab: '+ String( error.message ).slice( 0, 80 ), false ) }
			return request;
		},
		// The answer to the request of an action, whichever place it has in the queue
		reply : function( action, status, body ) {
			const at = requests.findIndex( function( request ) { return request.action === action } );
			if( at === -1 && requests.length === 0 ) {
				check( 'a request for '+ action +' waits for the answer', false );
				return { action : action, payload : {}, callback : function() {} };
			}
			const request = requests.splice( at, 1 )[0];
			try { request.callback( { status : status, responseJSON : body } ) } catch( error ) { check( 'the answer to '+ request.action +' is taken by the lab: '+ String( error.message ).slice( 0, 80 ), false ) }
			return request;
		},
		open : function( data, parts ) {
			h.show( 'theme-lab' );
			h.router.set( 'theme-lab', parts ?? [] );
			h.admin['theme-lab'].showCurrent();
			w.answer( 200, copy( data ?? ANSWER() ) );
		},
		// Another panel takes the screen: the pane of the lab has no box
		hide : function() { watchers.filter( function( one ) { return one.target.id === 'theme-lab-list' } ).forEach( function( one ) { one.callback( [ { contentRect : { width : 0, height : 0 } } ] ) } ) },
		dialog : function() { return h.dialogs.filter( function( one ) { return one.open } ).pop() ?? null },
		press : function( label ) {
			const button = findAll( w.dialog(), function( node ) { return node.tagName === 'BUTTON' } ).find( function( one ) { return one.textContent.trim() === label } );
			if( button !== undefined ) fire( button, 'click' );
			return button !== undefined;
		},
		// The hand has rested: the timers that were set run, and the draft goes out
		rest : function() { h.runTimers() },
	};

	return w;
}

const Nino_cancel = function( w ) { return w.h.Nino.content.getText('/_admin/common/label/cancel') };
const text = function( root ) { return findAll( root, function( node ) { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
const T = function( key ) { return own.en['/_admin/theme-lab/'+ key] };
// The words of the workbench the question of a conflict and the other dialogs answer with
const RELOAD = workbench['/_admin/common/conflict/reload'];
const OVERWRITE = workbench['/_admin/common/conflict/overwrite'];
const CANCEL = workbench['/_admin/common/label/cancel'];
const CLOSE = workbench['/_admin/common/label/close'];
// The keys of the panel whose words the checks below compare with: each a fill of both languages, none of them empty
const COMPARED = [ 'take/rests/feature', 'blocks/category/intro', 'blocks/category/content', 'blocks/category/trust', 'pool/form/base', 'page/ground/base', 'page/ground/alt', 'page/ground/tint', 'page/ground/primary', 'page/ground/dark', 'page/ground/gradient-1', 'page/ground/gradient-2', 'gradient/none', 'gradient/gradient-1', 'gradient/gradient-2', 'lookpool/category/all', 'pool/category/all', 'components/page', 'components/col/name', 'components/col/looks', 'components/col/tokens', 'components/looks', 'components/looks/one', 'components/looks/groups', 'components/looks/standard', 'token/more', 'token/less', 'token/default/page', 'token/default/space', 'token/default/calculated', 'font/title', 'font/text', 'font/button', 'font/mono', 'component/tab/tokens', 'component/tab/css', 'component/tab/details', 'area/looks', 'area/blocks', 'area/frames', 'area/details', 'page/section/size', 'page/section/space', 'page/section/text', 'page/section/shape', 'page/section/other', 'page/section/feature', 'tokens/only' ];

check( 'the workbench has the words Reload, Overwrite, Cancel and Close, none of them empty and no two the same', [ RELOAD, OVERWRITE, CANCEL, CLOSE ].every( function( word ) { return typeof word === 'string' && word !== '' } ) && new Set( [ RELOAD, OVERWRITE, CANCEL, CLOSE ] ).size === 4 );
// The labels of the buttons - and + of a token: the sentence with the name of the token in it
const MORE = function( label ) { return T('token/more').replace( '%s', label ) };
const LESS = function( label ) { return T('token/less').replace( '%s', label ) };
// The label of Default of a token, a sentence of the workbench with the name of the token in it, and the switch that counts the tokens that are set
const RESET = function( label ) { return workbench['/_admin/common/label/reset-default'].replace( '%s', label ) };
const ONLY = function( count ) { return T('tokens/only').replace( '%d', count ) };
// A sentence of the panel with its numbers and names in the places of %d and %s, in their order
const SAY = function( key, ...params ) { let at = 0; return T( key ).replace( /%[sd]/g, function() { return String( params[at++] ) } ) };
// The hint of a default that is a token of the page, and the name of a space of the page that is no token of the list
const PAGE = function( name ) { return T('token/default/page').replace( '%s', name ) };
const SPACE = function( number ) { return T('token/default/space').replace( '%s', number ) };

check( 'the label of Default of a token takes the name of the token, and the switch of the set tokens their number', workbench['/_admin/common/label/reset-default'].includes( '%s' ) === true && T('tokens/only').includes( '%d' ) === true
	&& T('token/default/page').includes( '%s' ) === true && T('token/default/space').includes( '%s' ) === true );
check( 'the labels of - and + of a token are two sentences that take the name of the token', T('token/more').includes( '%s' ) === true && T('token/less').includes( '%s' ) === true && T('token/more') !== T('token/less') );
check( 'the words the checks compare with are fills of both languages, none of them empty', COMPARED.every( function( key ) { return [ 'en', 'de' ].every( function( language ) { return typeof own[language]['/_admin/theme-lab/'+ key] === 'string' && own[language]['/_admin/theme-lab/'+ key].trim() !== '' } ) } ) );

console.log( 'Theme lab - the frame, the draft and the preview\n' );

// --- A. the frame ------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	const lab = w.h.admin['theme-lab'];
	const model = lab.model;

	check( 'the panel is drawn from the answer of the API: the screen holds it with its stamp', model.state.data !== null && model.state.stamp === 'stamp-1' && model.state.view !== null );
	check( 'the top of the lab has no context bar: the screen starts with the surface', findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } ).length === 0 && model.state.view.context === null && model.state.view.row === null );
	check( 'the key of the working theme stands in the area Details, over the field of its name', text( findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.area === 'details' } )[0] ).indexOf( w.h.ui.format( T('details/key'), 'nino' ) ) === 0 );
	const strip = findAll( w.head, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf('theme-lab-areas-') === 0 } );

	check( 'the areas are tabs: styles, blocks, header and footer, and details, each with its renderer, the header and footer between the blocks and the details', strip.length === 4 && lab.areas.length === 4 && lab.areas.map( function( area ) { return area.key } ).join() === 'looks,blocks,frames,details' && lab.areas.every( function( area ) { return typeof area.render === 'function' } ) );
	check( 'the tabs are the words of the areas', strip.map( function( tab ) { return tab.textContent.trim() } ).join() === [ T('area/looks'), T('area/blocks'), T('area/frames'), T('area/details') ].join() && new Set( [ T('area/looks'), T('area/blocks'), T('area/frames'), T('area/details') ] ).size === 4 );

	// The strip of the areas stands in the head of the pane, beside the title - not in the column of the settings
	const level = model.state.view.level;
	const within = function( node, test ) { for( let up = node; up !== null && up !== undefined; up = up.parentNode ) { if( test( up ) === true ) return true } return false };
	const classed = function( name ) { return function( node ) { return node.className !== undefined && String( node.className ).split(' ').indexOf( name ) !== -1 } };

	check( 'the strip of the areas is not in the column of the settings but in the head of the pane, behind the title and in the class of the head\'s strip; the level holds the surface and the bar of the draft',
		within( strip[0], classed('theme-lab-settings') ) === false && within( strip[0], classed('admin-panel-head') ) === true && within( strip[0], classed('theme-lab-level') ) === false
		&& w.head.children.map( function( child ) { return String( child.className ).split(' ')[0] } ).join() === 'admin-panel-title,nino-admin-tabs'
		&& String( w.head.children[1].className ).split(' ').indexOf('admin-panel-tabs') !== -1
		&& level.children.map( function( child ) { return String( child.className ).split(' ')[0] } ).slice( 0, 1 ).join() === 'nino-admin-split' );
	const reloads = findAll( level, function( n ) { return n.tagName === 'BUTTON' && ( n.textContent === '⟳' || String( n.className ).indexOf('nino-admin-previewtools-reload') !== -1 ) } );

	check( 'the tools of the preview - the page it shows and its width - stand in the bar over the preview, beside its title',
		model.state.view.split.tools !== null && within( model.state.view.tools.el, classed('nino-admin-split-bar') ) === true && within( model.state.view.tools.el, classed('nino-admin-split-tools') ) === true
		&& findAll( model.state.view.tools.el, function( n ) { return n.tagName === 'SELECT' } ).length === 1 );
	check( 'exactly one button loads the preview once more: the one of the bar over the preview, not one among the tools', reloads.length === 1 && within( reloads[0], classed('nino-admin-split-bar') ) === true && within( reloads[0], classed('nino-admin-previewtools') ) === false );

	// The button sends the draft once more, once - a token that has run out holds no page - and the page the answer names is loaded without a second request
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	w.requests.length = 0;
	fire( reloads[0], 'click' );
	w.rest();
	check( 'a press on it sends the draft with the token the screen holds, and it is one request', w.requests.length === 1 && w.requests[0].action === 'theme-lab/preview' && w.requests[0].payload.token === 'tok1' );
	w.answer( 200, { token : 'tok2', query : 'nino-preview=tok2', ttl : 900 } );
	check( '...the page of the answer is loaded in the frame, and loading it asks for nothing more', w.requests.length === 0 && String( model.state.view.split.frame.attributes.src ?? model.state.view.split.frame.src ).indexOf('tok2') !== -1 );
	check( 'the bar of the surface is there with Save, and there is nothing to save', model.state.view.bar.save.hidden === false && model.isDirty() === false );
	check( 'the preview is a frame in the split', model.state.view.split.frame !== null && model.state.view.split.frame !== undefined );
	check( 'the first page is the start page', model.state.page === 'page:/' );
	check( 'the pages and the demos are what the preview may show', JSON.stringify( model.shows( ANSWER() ).map( function( e ) { return e.value } ) ) === JSON.stringify( [ 'page:/', 'page:/contact', 'demo:hero' ] ) );
	check( 'a page with no title is its path, one with a title has both; a demo is said with its label', model.shows( ANSWER() )[1].label === '/contact' && model.shows( ANSWER() )[0].label === 'Home (/)' && model.shows( ANSWER() )[2].label === w.h.ui.format( T('preview/demo'), 'Hero' ) );
}

{
	// A site that is no theme site, read after the lab was drawn: the strip of the areas leaves the head, and the sentence stands
	const w = world();

	w.open();
	w.h.admin['theme-lab'].model.state.panel.reload();
	w.reply( 'theme-lab/list', 200, ANSWER( { website : false } ) );
	check( 'a lab read anew for a site with no theme has no strip of areas in the head, and says so', findAll( w.head, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' } ).length === 0 && text( w.mount ).indexOf( T('no-theme') ) !== -1 );
}

// --- B. the address ------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	check( 'a lab with no part in its address is written over with the first area', w.h.router.current().panel === 'theme-lab' && JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) );

	// The group that is open: the view of a group the table is hidden by is the one that is shown
	const openGroup = function( one ) {
		const view = findAll( one.mount, function( n ) { return n.dataset !== undefined && n.dataset.group !== undefined && n.hidden !== true } );
		return view.length === 0 ? '' : view[0].dataset.group;
	};

	const details = world();

	details.open( ANSWER(), [ 'details' ] );
	check( 'an address that names an area keeps it', JSON.stringify( details.h.router.current().parts ) === JSON.stringify( [ 'details' ] ) && details.h.admin['theme-lab'].model.state.area === 'details' );

	const none = world();

	none.open( ANSWER(), [ 'nothing', 'x' ] );
	check( 'an address that names no area is written over with the first', JSON.stringify( none.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) );

	// The addresses of the areas an earlier lab had name no area of this one: the first, with no redirect of their own
	[ 'tokens', 'parts' ].forEach( function( earlier ) {

		const o = world();

		o.open( ANSWER(), [ earlier ] );
		check( 'the address #theme-lab/'+ earlier+ ' names no area: it is written over with the first', JSON.stringify( o.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) && o.h.admin['theme-lab'].model.state.area === 'looks' && openGroup( o ) === '' );
	} );

	// The addresses of the areas Page, Theme CSS and Components lead to the place that took them over - in areaOf, with no memory of the lab
	const selected = function( one, group, base = 'theme-lab-component-' ) {
		return findAll( one.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf( base+ group+ '-' ) === 0 && n.getAttribute('aria-selected') === 'true' } ).map( function( n ) { return n.id.slice( ( base+ group+ '-' ).length ) } ).join();
	};

	// The tab the editor of the base style of the page shows
	const pageTab = function( one ) {
		return selected( one, 'editor-page-page-regular', 'theme-lab-' );
	};

	[ [ [ 'page' ], 'tokens', [] ], [ [ 'page', 'x' ], 'tokens', [] ], [ [ 'css' ], 'css', [ 'css' ] ] ].forEach( function( earlier ) {

		const o = world();

		o.open( ANSWER(), earlier[0] );
		check( 'the address #theme-lab/'+ earlier[0].join('/')+ ' of an earlier lab is the editor of the base style of the page, with the tab it showed: the address is #theme-lab/looks/page/page/regular'+ ( earlier[2].length > 0 ? '/css' : '' ), JSON.stringify( o.h.router.current().parts ) === JSON.stringify( [ 'looks', 'page', 'page', 'regular' ].concat( earlier[2] ) ) && o.h.admin['theme-lab'].model.state.area === 'looks' && openGroup( o ) === 'page' && pageTab( o ) === earlier[1] );
	} );

	const comp = world();

	comp.open( ANSWER(), [ 'components' ] );
	check( 'the address #theme-lab/components of an earlier lab is the table of the area Styles', JSON.stringify( comp.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) && comp.h.admin['theme-lab'].model.state.area === 'looks' && openGroup( comp ) === '' );

	[ [ 'components', 'section', 'looks' ], [ 'components', 'section' ], [ 'components', 'section', 'nothing' ] ].forEach( function( earlier ) {

		const o = world();

		o.open( ANSWER(), earlier );
		check( 'the address #theme-lab/'+ earlier.join('/')+ ' of an earlier lab is the list of the styles of the group, whatever tab it named: the address is #theme-lab/looks/section and no tab is open', JSON.stringify( o.h.router.current().parts ) === JSON.stringify( [ 'looks', 'section' ] ) && openGroup( o ) === 'section' && selected( o, 'section' ) === '' );
	} );

	const gone = world();

	gone.open( ANSWER(), [ 'components', 'nothing', 'looks' ] );
	check( '...a group that is none is the table', JSON.stringify( gone.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) && openGroup( gone ) === '' );

	const table = world();

	table.open( ANSWER(), [ 'looks' ] );
	check( 'the area Styles with no group in the address is the table: the address stays #theme-lab/looks', JSON.stringify( table.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) && openGroup( table ) === '' );

	const group = world();

	group.open( ANSWER(), [ 'looks', 'section' ] );
	check( 'a group in the address opens the styles of that group', JSON.stringify( group.h.router.current().parts ) === JSON.stringify( [ 'looks', 'section' ] ) && openGroup( group ) === 'section' );

	const page = world();

	page.open( ANSWER(), [ 'looks', 'page' ] );
	check( 'the page in the address opens the list of its styles: one row, the base style with its Edit button, the button that adds a style and no menu Part', ( function() {
		const view = findAll( page.mount, function( n ) { return n.dataset !== undefined && n.dataset.group === 'page' } )[0];
		const rows = findAll( view, function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } );
		const ids = findAll( view, function( n ) { return n.tagName === 'BUTTON' && n.id !== '' } ).map( function( n ) { return n.id } );
		return JSON.stringify( page.h.router.current().parts ) === JSON.stringify( [ 'looks', 'page' ] ) && openGroup( page ) === 'page' && rows.length === 1 && rows[0].dataset.row === 'regular' && text( rows[0] ).indexOf( T('looks/base') ) !== -1
			&& ids.indexOf('theme-lab-look-edit-page-page-regular') !== -1 && ids.indexOf('theme-lab-look-create-page-page') !== -1 && ids.every( function( id ) { return id.indexOf('theme-lab-part-menu-') !== 0 } ) && pageTab( page ) === '';
	} )() );

	const pageEdit = world();

	pageEdit.open( ANSWER(), [ 'looks', 'page', 'page', 'regular', 'css' ] );
	check( 'the address of the editor of the base style of the page opens it on the tab the address names', JSON.stringify( pageEdit.h.router.current().parts ) === JSON.stringify( [ 'looks', 'page', 'page', 'regular', 'css' ] ) && openGroup( pageEdit ) === 'page' && pageTab( pageEdit ) === 'css' );

	const editor = world();

	editor.open( ANSWER(), [ 'looks', 'section', 'section-title', 'regular', 'css' ] );
	check( 'the address of the editor of a style the group has no styles of is the list of the styles of its group, and the address says so', JSON.stringify( editor.h.router.current().parts ) === JSON.stringify( [ 'looks', 'section' ] ) && openGroup( editor ) === 'section' );

	const nothing = world();

	nothing.open( ANSWER(), [ 'looks', 'nothing' ] );
	check( 'a group that is none is the table', JSON.stringify( nothing.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) && openGroup( nothing ) === '' );

	const model = w.h.admin['theme-lab'].model;

	check( 'areaOf reads the area and its parts, partsOf writes them', JSON.stringify( model.areaOf( [ 'details', 'a', 'b' ] ) ) === JSON.stringify( { area : 'details', parts : [ 'a', 'b' ] } ) && JSON.stringify( model.partsOf( 'looks', [ 'x' ] ) ) === JSON.stringify( [ 'looks', 'x' ] ) );
	check( 'areaOf takes the address of an earlier area to the place that took it over', JSON.stringify( model.areaOf( [ 'css' ] ) ) === JSON.stringify( { area : 'looks', parts : [ 'page', 'page', 'regular', 'css' ] } ) && JSON.stringify( model.areaOf( [ 'page' ] ) ) === JSON.stringify( { area : 'looks', parts : [ 'page', 'page', 'regular' ] } ) && JSON.stringify( model.areaOf( [ 'components', 'section', 'css' ] ) ) === JSON.stringify( { area : 'looks', parts : [ 'section', 'css' ] } ) && JSON.stringify( model.areaOf( [ 'components' ] ) ) === JSON.stringify( { area : 'looks', parts : [] } ) && JSON.stringify( model.areaOf( [ 'looks', 'section' ] ) ) === JSON.stringify( { area : 'looks', parts : [ 'section' ] } ) );
}

// --- C. the draft --------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	const model = w.h.admin['theme-lab'].model;

	// What the split is asked to load: the addresses of the frame
	const loaded = [];
	const reload = model.state.view.split.reload;

	model.state.view.split.reload = function( src ) { loaded.push( src ); return reload.apply( this, arguments ) };

	w.rest();
	check( 'the screen asks for the preview as it is drawn, with the stamp and no file', w.requests.length === 1 && w.requests[0].action === 'theme-lab/preview' && w.requests[0].payload.stamp === 'stamp-1' && Object.keys( w.requests[0].payload.files ).length === 0 );
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	model.change( 'css/site.css', 'body{}' );
	check( 'a change marks the bar dirty', model.isDirty() === true && model.state.view.bar.dirty !== false );
	w.rest();
	check( 'the draft is sent when the hand has rested: the changed files and the stamp, and the token it holds', w.requests.length === 1 && w.requests[0].payload.files['css/site.css'] === 'body{}' && w.requests[0].payload.token === 'tok1' && w.requests[0].payload.stamp === 'stamp-1' );
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	check( 'the page in the frame is the page of the site with the query of the token', loaded.length > 0 && loaded[loaded.length - 1] === '/site/?nino-preview=tok1&nino-preview-mark=loose' );

	model.change( 'css/site.css', null );
	check( 'a file that is back to the working theme leaves the draft', model.isDirty() === false && Object.keys( model.state.files ).length === 0 );
	w.rest();
	check( '...and the draft that goes out has no file', w.requests.length === 1 && Object.keys( w.requests[0].payload.files ).length === 0 );
	w.requests.length = 0;

	model.state.page = 'demo:hero';
	check( 'the address of a demo is the start page with the name of the group and the query', model.addressOf( 'nino-preview=t' ) === '/site/?nino-demo=hero&nino-preview=t' );
	model.state.page = 'page:/contact';
	check( 'the address of a page is the page with the query', model.addressOf( 'nino-preview=t' ) === '/site/contact?nino-preview=t' );
	model.state.page = 'page://evil.example/';
	check( 'a page that is another host is not a page of the site: the start page', model.addressOf( 'nino-preview=t' ) === '/site/?nino-preview=t' );
	model.state.page = 'demo:Bad Name';
	check( 'a demo with a name that is none is the start page', model.addressOf( 'nino-preview=t' ) === '/site/?nino-preview=t' );
}

// --- D. what goes wrong --------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	w.h.admin['theme-lab'].model.change( 'theme.css', '.a {}' );
	w.rest();
	w.answer( 409, { code : 'theme-lab_changed' } );

	check( 'a working theme that moved asks the question of a conflict, with the sentence of the lab, and reads nothing yet', w.dialog() !== null && text( w.dialog() ).indexOf( T('changed') ) !== -1 && w.requests.length === 0 );
	check( '...Reload, Cancel and Overwrite are the answers', [ RELOAD, CANCEL, OVERWRITE ].every( function( label ) { return findAll( w.dialog(), function( node ) { return node.tagName === 'BUTTON' && node.textContent.trim() === label } ).length === 1 } ) );
	w.press( CANCEL );
	check( 'Cancel leaves everything as it is: the draft stays and nothing is read', w.dialog() === null && w.h.admin['theme-lab'].model.isDirty() === true && w.requests.length === 0 );

	w.h.admin['theme-lab'].model.state.loop.flush();
	w.answer( 409, { code : 'theme-lab_changed' } );
	w.press( RELOAD );
	check( 'Reload reads the theme anew', w.requests.length === 1 && w.requests[0].action === 'theme-lab/list' );
	w.answer( 200, ANSWER( { stamp : 'stamp-2' } ) );
	check( '...with the stamp it read, and the draft is gone', w.h.admin['theme-lab'].model.state.stamp === 'stamp-2' && w.h.admin['theme-lab'].model.isDirty() === false );

	const o = world();

	o.open();
	o.h.admin['theme-lab'].model.change( 'theme.css', '.a {}' );
	o.rest();
	o.answer( 409, { code : 'theme-lab_changed' } );
	const said = [];

	o.h.ui.say = function( words ) { said.push( words ) };
	o.press( OVERWRITE );
	check( 'Overwrite asks the theme for its stamp', o.requests.length === 1 && o.requests[0].action === 'theme-lab/list' );
	o.answer( 200, ANSWER( { stamp : 'stamp-3' } ) );
	check( '...and says that the draft lies over the theme as it is', said.length === 1 && said[0] === T('adopted') );
	o.rest();
	check( '...and sends the draft once more over the theme as it is: the same files, the new stamp', o.h.admin['theme-lab'].model.isDirty() === true && o.requests.length === 1 && o.requests[0].action === 'theme-lab/preview' && o.requests[0].payload.stamp === 'stamp-3' && o.requests[0].payload.files['theme.css'] === '.a {}' );

	const x = world();

	x.open();
	x.rest();
	const model_x = x.h.admin['theme-lab'].model;

	x.answer( 400, { code : 'theme-lab_refused', params : [ 'a.md', 'because' ] } );
	check( 'any other refusal is said in the bar and the screen stays', x.requests.length === 0 && model_x.state.view !== null && text( x.mount ).indexOf( 'because' ) !== -1 );
}

// --- E. a website that is no theme website -------------------------------------------------------------------------------------

{
	const w = world();

	w.open( ANSWER( { website : false } ) );
	check( 'the hint with the way to the conversion and no surface', text( w.mount ).indexOf( T('no-theme') ) !== -1 && text( w.mount ).indexOf( T('no-theme/link') ) !== -1 && w.h.admin['theme-lab'].model.state.view === null );
	check( 'the way to the conversion is the panel Theme', findAll( w.mount, function( n ) { return n.tagName === 'A' } ).map( function( n ) { return n.getAttribute('href') ?? n.href } ).join() === '#theme' );
	w.rest();
	check( 'and nothing is sent for a preview', w.requests.length === 0 );
}

// --- G. unsaved input, the history and the areas ------------------------------------------------------------------------------


{
	const w = world();

	w.open();

	const lab = w.h.admin['theme-lab'];
	const panes = function( x ) { return findAll( x.mount, function( n ) { return /(^|\s)theme-lab-area(\s|$)/.test( n.className ?? '' ) } ) };
	const shown = function( x ) { return panes( x ).filter( function( n ) { return n.hidden !== true } ).map( function( n ) { return n.dataset.area } ).join() };

	check( 'only the open area is shown: the others are hidden, and the one the address names is open', panes( w ).length === 4 && shown( w ) === 'looks' );

	check( 'a lab with no draft is clean for the shell', w.h.dirty.isDirty( [ 'theme-lab' ] ) === false );
	lab.model.change( 'theme.css', '.a {}' );
	check( 'a draft is unsaved input of the shell, under the name of the panel', w.h.dirty.isDirty( [ 'theme-lab' ] ) === true );
	lab.model.change( 'theme.css', null );
	check( '...and a file that is back to the working theme makes it clean once more', w.h.dirty.isDirty( [ 'theme-lab' ] ) === false );
	lab.model.change( 'theme.css', '.a {}' );
	w.h.dirty.entries['theme-lab'] !== undefined && w.h.dirty.entries['theme-lab'].discard();
	check( 'Discard of the shell gives the draft up', lab.model.isDirty() === false && w.h.dirty.isDirty( [ 'theme-lab' ] ) === false );

	// A step through the history with a draft: the area follows the address, and nothing is read anew
	lab.model.change( 'theme.css', '.a {}' );
	w.rest();
	w.requests.length = 0;
	w.h.router.go( 'theme-lab', [ 'details' ] );
	lab.showCurrent();
	check( 'a step to another area with a draft opens that area and reads nothing: no list, no preview', shown( w ) === 'details' && lab.model.state.area === 'details' && w.requests.length === 0 && lab.model.isDirty() === true );
	w.h.show( 'theme' );
	w.h.router.go( 'theme', [] );
	w.hide();
	w.h.show( 'theme-lab' );
	w.h.router.go( 'theme-lab', [] );
	lab.showCurrent();
	check( 'a coming back to the lab with a draft keeps the area and writes its address: #theme-lab/theme-lab/details', JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'details' ] ) && w.h.router.current().panel === 'theme-lab' && w.requests.length === 0 && shown( w ) === 'details' );

	// With no draft: a step between the areas does not read the lab anew, a coming back does
	const x = world();

	x.open();
	x.rest();
	x.requests.length = 0;
	x.h.router.go( 'theme-lab', [ 'details' ] );
	x.h.admin['theme-lab'].showCurrent();
	check( 'with no draft a step between the areas follows the address and asks for neither the list nor the preview', shown( x ) === 'details' && x.requests.length === 0 );
	x.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	x.h.admin['theme-lab'].showCurrent();
	check( '...nor does the one after it', shown( x ) === 'looks' && x.requests.length === 0 );
	x.h.show( 'theme' );
	x.h.router.go( 'theme', [] );
	x.hide();
	x.h.show( 'theme-lab' );
	x.h.router.go( 'theme-lab', [] );
	x.h.admin['theme-lab'].showCurrent();
	check( 'a coming back from another panel by the rail with no draft reads the lab anew', x.requests.length === 1 && x.requests[0].action === 'theme-lab/list' );
	x.answer( 200, ANSWER( { stamp : 'stamp-9' } ) );
	check( '...with the stamp it reads, and the address is the one of the area that was open, with no group: #theme-lab/theme-lab/looks', x.h.admin['theme-lab'].model.state.stamp === 'stamp-9' && JSON.stringify( x.h.router.current().parts ) === JSON.stringify( [ 'looks' ] ) && shown( x ) === 'looks' );

	// The browser's Back from another panel is a hashchange: the lab was left by it as well
	const y = world();

	y.open();
	y.h.router.go( 'theme-lab', [ 'details' ] );
	y.h.show( 'theme' );
	y.h.router.go( 'theme', [] );
	y.h.hashchange();
	y.h.show( 'theme-lab' );
	y.h.router.go( 'theme-lab', [ 'details' ] );
	y.requests.length = 0;
	y.h.admin['theme-lab'].showCurrent();
	check( 'the step of the browser away from the lab and back to it reads the lab anew as well', y.requests.length === 1 && y.requests[0].action === 'theme-lab/list' );
}

// --- P. the whole width, the row Page and the area Styles ---------------------------------------------------------------

{
	const w = world();

	w.open();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const view = model.state.view;
	const tab = function( key ) { return findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-'+ key } )[0] };
	const whole = function() { return view.level.dataset.whole === 'true' };
	const rowOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.row === key } )[0] };

	// The row Page of the table opens the list of its styles, and its Edit button the editor of the base style, beside the preview
	const editPage = function() {
		fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-edit-page-page-regular' } )[0], 'click' );
	};
	const toPage = function() {
		tab('looks').click();
		fire( rowOf('page'), 'click' );
		editPage();
	};

	check( 'the table of the area Styles has the whole width: the level is marked, the settings column is the wide one, and the address is #theme-lab/looks', whole() === true && view.split.el.className.indexOf('nino-admin-split--settings-wide') !== -1 && w.h.router.current().parts.join() === 'looks' );

	// What a hook of the areas is called with when the preview is back after an area with the whole width: the document of the frame, once the page has been drawn
	const frames = [];

	model.state.hooks.frame.push( function( doc ) { frames.push( doc ) } );

	fire( rowOf('page'), 'click' );
	check( 'the row Page opens the list of its styles over the whole width, and the address says it', whole() === true && w.h.router.current().parts.join() === 'looks,page' && frames.length === 0 );
	editPage();
	check( 'the editor of its base style opens beside the preview: no mark of the whole width, and the address says it', whole() === false && w.h.router.current().parts.join() === 'looks,page,page,regular' && frames.length === 0 );
	w.rest();
	w.rest();
	check( 'the preview is back after the table, which has the whole width: the hooks of the areas that measure the page are called once more with the document of the frame, after the next picture', frames.length === 1 );

	tab('blocks').click();
	check( 'Blocks have the whole width: the level is marked, and the address names the area', whole() === true && w.h.router.current().parts.join() === 'blocks' && model.state.area === 'blocks' );
	check( 'the one surface stays in the tree: the preview is hidden by the mark and the frame is still there', view.split.frame !== null && view.split.el.parentNode === view.level && view.split.preview !== null );

	tab('details').click();
	check( 'Details have the whole width as well, and a step from Blocks to them leaves the mark', whole() === true && model.state.area === 'details' && frames.length === 1 );

	// The narrow view that shows the preview hides the settings: they are shown before an area takes the whole width
	toPage();
	w.rest();
	w.rest();
	check( 'the page is back after an area with the whole width: the hooks are called once more, after the next picture', whole() === false && frames.length === 2 );
	view.split.show('preview');
	check( 'in the narrow view of the preview (the settings are hidden by the design system)...', view.split.view() === 'preview' );
	tab('details').click();
	check( '...an area that has the whole width shows the settings first, so that it is not empty', view.split.view() === 'settings' && whole() === true );
	tab('blocks').click();
	w.rest();
	w.rest();
	check( 'a step between two areas with the whole width calls no hook', frames.length === 2 );
	toPage();
	w.rest();
	w.rest();
	check( '...and one that leaves the whole width calls them once', whole() === false && frames.length === 3 );
	w.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	w.h.admin['theme-lab'].showCurrent();
	w.rest();
	w.rest();
	check( '...the list of the styles of a group has the whole width, as the list of the groups has, and a step to it calls no hook', whole() === true && w.h.router.current().parts.join() === 'looks,section' && frames.length === 3 );

	// The hook that was due when the screen was drawn anew is not called on the new one: it was for the screen that is gone
	tab('details').click();
	toPage();
	w.h.admin['theme-lab'].model.state.view.level.dataset.whole = 'true';
	w.rest();
	w.rest();
	check( 'the hooks are not called while the level keeps the whole width before the picture', frames.length === 3 );
}

{
	// The area Page: the tokens of the page under their headings, the search and the switch
	const answer = ANSWER();
	const page = answer.tokens[0].components[0].tokens;

	page.push( { key : 'gutter', token : '--page-gutter', label : 'Gutter', kind : 'space', default : 'var(--page-size)' } );
	page.push( { key : 'space-1', token : '--page-space-1', label : 'Space 1', kind : 'space', default : '.25rem' } );
	page.push( { key : 'space-spread', token : '--page-space-spread', label : 'Multiplier', kind : 'number', default : '1', min : 0.25, max : 2, step : 0.05 } );
	page.push( { key : 'text-5', token : '--page-text-5', label : 'Text 5', kind : 'text', default : 'clamp( 1.6rem, 1.25rem + 1.6vw, 2.25rem )' } );
	page.push( { key : 'scroll-pad', token : '--page-scroll-pad', label : 'Space when jumping to a heading', kind : 'space', default : 'calc( 3rem + 2 * var(--page-space-3) )' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.space', token : '--section-title-space', label : 'Space under the title', kind : 'space', default : 'var(--page-space-2)' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.size-s', token : '--section-title-size-s', label : 'Small size', kind : 'text', default : 'calc( var(--section-title-size) * .875 )' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.mark', token : '--section-title-mark', label : 'Mark', kind : 'length', default : 'var(--brand-mark)' } );

	const w = world();

	w.open( answer, [ 'looks', 'page', 'page', 'regular' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const area = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.group === 'page' } )[0];
	const typeText = function( node, value ) { node.value = value; fire( node, 'input' ) };
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const buttonOf = function( label ) { return findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === label } )[0] };
	const byId = function( id ) { return findAll( w.mount, function( n ) { return n.id === id } )[0] };
	const holders = function() { return findAll( area, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-token') !== -1 } ) };
	const visible = function() { return holders().filter( function( n ) { return n.hidden !== true } ).length };
	// The headings of the tokens are the heads of an accordion: the head of a section is the button that controls the body its box stands in
	const sectionBoxes = function() { return findAll( area, function( n ) { return n.dataset !== undefined && n.dataset.section !== undefined } ) };
	const headButton = function( key ) { const box = sectionBoxes().find( function( n ) { return n.dataset.section === key } ); return box === undefined ? undefined : findAll( area, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-controls') === box.parentNode.id } )[0] };
	const headings = function() { return findAll( area, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-accordion-label') !== -1 } ).map( function( n ) { return n.textContent } ).join() };
	const boxes = function() { return sectionBoxes().filter( function( n ) { return headButton( n.dataset.section )?.parentNode.hidden !== true } ).map( function( n ) { return n.dataset.section } ).join() };
	const opened = function() { return sectionBoxes().filter( function( n ) { return headButton( n.dataset.section )?.getAttribute('aria-expanded') === 'true' } ).map( function( n ) { return n.dataset.section } ).join() };
	const press = function( key ) { if( headButton( key ) !== undefined ) fire( headButton( key ), 'click' ) };
	const search = byId('theme-lab-page-search');
	const only = byId('theme-lab-page-only');
	const none = findAll( area, function( n ) { return n.textContent === T('tokens/nomatch') } )[0];

	check( 'the page has its tokens in an area of its own, under the headings Sizes, Spacing, Text and Shape and motion, which are the heads of one accordion; Gradients and Other stay out where no token has them as a heading', holders().length === 8 && headings() === [ T('page/section/size'), T('page/section/space'), T('page/section/text'), T('page/section/shape') ].join() && new Set( [ T('page/section/size'), T('page/section/space'), T('page/section/text'), T('page/section/shape'), T('page/section/gradient'), T('page/section/other') ] ).size === 6 && boxes() === 'size,space,text,shape'
		&& findAll( area, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-accordion') !== -1 } ).length === 1 && findAll( area, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-component-title') !== -1 } ).length === 0 );
	check( '...the first section is open at the start and the others are closed, and the fields of a closed section are in the page all the same: the field of a token is found by its id whichever section it is in', opened() === 'size' && headButton('shape')?.getAttribute('aria-expanded') === 'false' && inputOf('page/radius') !== undefined && visible() === 8 );
	check( '...the tokens of a heading stand under it, in the order of the list: size and gutter; space; text and weight; radius', findAll( area, function( n ) { return n.dataset !== undefined && n.dataset.section !== undefined } ).map( function( box ) { return box.dataset.section+ ':'+ findAll( box, function( n ) { return n.dataset !== undefined && n.dataset.key !== undefined && n.tagName === 'INPUT' } ).map( function( n ) { return n.dataset.key.replace( 'page/', '' ) } ).join('+') } ).join(' ') === 'size:size+gutter space:space-1+space-spread+scroll-pad text:weight-title+text-5 shape:radius' );
	check( 'a token no heading knows is listed under Other, the last heading', ( function() {
		const x = ANSWER();

		x.tokens[0].components[0].tokens.push( { key : 'odd', token : '--page-odd', label : 'Odd', kind : 'length', default : '1px' } );

		const o = world();

		o.open( x );

		const others = findAll( o.mount, function( n ) { return n.dataset !== undefined && n.dataset.section === 'other' } );
		const labels = findAll( o.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-accordion-label') !== -1 } ).map( function( n ) { return n.textContent } );

		return others.length === 1 && labels[labels.length - 1] === T('page/section/other') && findAll( others[0], function( n ) { return n.dataset !== undefined && n.dataset.key === 'page/odd' } ).length === 1;
	} )() );
	check( 'the switch says how many tokens of the page are set: none, and a search over the fields is there', only.textContent === ONLY( 0 ) && search !== undefined && only.getAttribute('aria-pressed') === 'false' && visible() === 8 && none.hidden === true );

	// The search reads the name and the custom property
	search.value = 'RADIUS';
	fire( search, 'input' );
	check( 'the search narrows the fields to those whose name has the text, whatever its case: Corner radius', visible() === 1 && text( holders().filter( function( n ) { return n.hidden !== true } )[0] ).indexOf( 'Corner radius' ) !== -1 && boxes() === 'shape' );
	search.value = '--page-text';
	fire( search, 'input' );
	check( '...and to those whose custom property has it: --page-text-5', visible() === 1 && boxes() === 'text' );
	search.value = 'nothing like it';
	fire( search, 'input' );
	check( '...where no token fits one sentence says so, and no heading is left', visible() === 0 && none.hidden === false && boxes() === '' );
	search.value = '';
	fire( search, 'input' );
	check( 'an empty search shows all of them', visible() === 8 && none.hidden === true && boxes() === 'size,space,text,shape' );

	// The sections are the hand's: a search opens those that have a hit and closes the others, and an empty search gives back what the hand had open
	check( 'a search that found something and was emptied gives back the sections as they were: the first alone is open', opened() === 'size' );
	press('space');
	check( 'several sections are open at once: a press on a head opens its section and closes none', opened() === 'size,space' );
	search.value = 'RADIUS';
	fire( search, 'input' );
	check( 'a search opens the section that has a hit, closes the ones that were open and leaves the headings with no hit out', boxes() === 'shape' && opened() === 'shape' && headButton('shape')?.getAttribute('aria-expanded') === 'true' );
	search.value = 'a';
	fire( search, 'input' );
	check( '...and a search with a hit in several sections opens each of them: "a" is in the names of all four sections', boxes() === 'size,space,text,shape' && opened() === 'size,space,text,shape' );
	search.value = '';
	fire( search, 'input' );
	check( 'an empty search gives back the sections the hand had open: size and space', boxes() === 'size,space,text,shape' && opened() === 'size,space' );
	press('size');
	press('text');
	check( 'a press on an open head closes its section: space and text are open', opened() === 'space,text' );

	// "Only set" counts the draft, narrows the fields to the set ones, and is applied where it changes - never while a field is typed in
	buttonOf( MORE( 'Corner radius' ) ).click();
	check( 'a value in the draft is counted at once, and nothing is narrowed by it', only.textContent === ONLY( 1 ) && visible() === 8 );
	fire( only, 'click' );
	check( 'the switch narrows the fields to the ones that are set', only.getAttribute('aria-pressed') === 'true' && visible() === 1 && boxes() === 'shape' );
	check( '...and opens the section that has the field that is left', opened() === 'shape' );
	fire( only, 'click' );
	check( 'the switch off gives back the sections the hand had open: space and text', visible() === 8 && boxes() === 'size,space,text,shape' && opened() === 'space,text' );
	fire( only, 'click' );

	const radius = inputOf('page/radius');

	radius.focus();
	typeText( radius, '' );
	check( 'a value taken away by the hand that types in the field is no reason to take the field away: it stays where it is, with its focus, and only the count follows', model.state.files['parts/page/part.json'] === undefined && only.textContent === ONLY( 0 ) && visible() === 1 && radius.hidden !== true && findAll( area, function( n ) { return n === radius } ).length === 1 && radius.focused === true );
	typeText( radius, '3rem' );
	check( '...and a value typed a second time counts, in the same field', only.textContent === ONLY( 1 ) && visible() === 1 && JSON.parse( model.state.files['parts/page/part.json'] ).tokens.radius === '3rem' );
	typeText( radius, '' );
	model.discard();
	check( 'a draft that is given up applies the narrowing: nothing is set, nothing is shown', only.textContent === ONLY( 0 ) && visible() === 0 && none.hidden === false );

	fire( only, 'click' );
	check( 'the switch off shows them all', visible() === 8 && only.getAttribute('aria-pressed') === 'false' );

	// A save applies the narrowing as well: what is set is what was stored
	typeText( inputOf('page/radius'), '2rem' );
	fire( only, 'click' );
	check( 'with the switch on, a field that is set is the only one shown', visible() === 1 );
	typeText( inputOf('page/radius'), '' );
	typeText( inputOf('page/space-1'), '1rem' );
	check( 'a value set in another field while the switch is on does not bring the field in: nothing is applied under the hand', visible() === 1 && inputOf('page/space-1').value === '1rem' && only.textContent === ONLY( 1 ) );
	model.state.view.bar.save.click();
	w.answer( 200, { stamp : 'stamp-2', parts : { page : JSON.stringify( { contract : 'kernel@^2.0', tokens : { 'space-1' : '1rem' } } ) } } );
	check( 'a save applies the narrowing: the field that is stored is shown, the one that was cleared is not', visible() === 1 && text( holders().filter( function( n ) { return n.hidden !== true } )[0] ).indexOf( 'Space 1' ) !== -1 && only.textContent === ONLY( 1 ) );

	// What the hand opened and closed stays where the fields are drawn anew: a value, Default, a discard and a save do not set the sections
	fire( only, 'click' );
	check( 'with the switch off after a save the sections are the hand\'s: space and text', opened() === 'space,text' );
	typeText( inputOf('page/size'), '110%' );
	check( 'a value typed in a field of a closed section does not open or close a section', opened() === 'space,text' );
	buttonOf( RESET( 'Size of the page' ) ).click();
	check( 'Default does not either', inputOf('page/size').value === '' && opened() === 'space,text' );
	typeText( inputOf('page/size'), '120%' );
	model.discard();
	check( 'nor does a discard of the draft', inputOf('page/size').value === '' && opened() === 'space,text' );
	press('shape');
	press('space');
	check( 'a press after all of it is the hand\'s as well: text and shape are open', opened() === 'text,shape' );
	model.state.view.bar.save.click();
	w.answer( 200, { stamp : 'stamp-3', parts : { page : JSON.stringify( { contract : 'kernel@^2.0', tokens : { 'space-1' : '1rem' } } ) } } );
	check( 'and a save does not touch them', opened() === 'text,shape' );
}

{
	// What the empty field says of its default: the token a var() points to by its name, "Page: ..." at a component, one word for what is calculated, the value as it is where it is plain
	const answer = ANSWER();
	const page = answer.tokens[0].components[0].tokens;

	page.push( { key : 'gutter', token : '--page-gutter', label : 'Gutter', kind : 'space', default : 'var(--page-size)' } );
	page.push( { key : 'space-1', token : '--page-space-1', label : 'Space 1', kind : 'space', default : '.25rem' } );
	page.push( { key : 'space-spread', token : '--page-space-spread', label : 'Multiplier', kind : 'number', default : '1', min : 0.25, max : 2, step : 0.05 } );
	page.push( { key : 'text-5', token : '--page-text-5', label : 'Text 5', kind : 'text', default : 'clamp( 1.6rem, 1.25rem + 1.6vw, 2.25rem )' } );
	page.push( { key : 'inset', token : '--page-inset', label : 'Inset', kind : 'space', default : 'var(--page-space-3)' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.space', token : '--section-title-space', label : 'Space under the title', kind : 'space', default : 'var(--page-space-2)' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.gap', token : '--section-title-gap', label : 'Gap of the title', kind : 'space', default : 'var(--page-space-4)' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.after', token : '--section-title-after', label : 'Space after the title', kind : 'space', default : 'var(--page-space-6)' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.lead', token : '--section-title-lead', label : 'Lead of the title', kind : 'space', default : 'var(--page-space-1)' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.size-s', token : '--section-title-size-s', label : 'Small size', kind : 'text', default : 'calc( var(--section-title-size) * .875 )' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.mark', token : '--section-title-mark', label : 'Mark', kind : 'length', default : 'var(--brand-mark)' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.same', token : '--section-title-same', label : 'Same as size', kind : 'text', default : 'var(--section-title-size)' } );

	answer.tokens[1].components[0].tokens.push( { key : 'section-title.weight', token : '--section-title-weight', label : 'Weight of the title', kind : 'number', default : 'var(--page-weight-title)', min : 100, max : 900, step : 100 } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.corner', token : '--section-title-corner', label : 'Corner of the title', kind : 'length', default : 'calc( var(--page-radius) )' } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.corner-s', token : '--section-title-corner-s', label : 'Small corner of the title', kind : 'length', default : 'calc( var(--page-radius) * .875 )' } );

	const w = world();

	answer.looks = LOOKS_TITLE();

	w.open( answer, EDITOR );

	const hint = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0].placeholder };

	check( 'a default that is a var() of another token of the page is that token\'s name, at the page itself: "Size of the page"', hint('page/gutter') === 'Size of the page' );
	check( '...at a component it is "Page:" and the name: "Page: Space 2"', hint('section/section-title.regular/section-title.space') === PAGE( SPACE( 2 ) ) );
	check( '...space 2 to 6 are no tokens of the list, so that their name is the text of the lab with the number: "Page: Space 4" and "Page: Space 6" at a component, "Space 3" at the page itself', hint('section/section-title.regular/section-title.gap') === PAGE( SPACE( 4 ) ) && hint('section/section-title.regular/section-title.after') === PAGE( SPACE( 6 ) ) && hint('page/inset') === SPACE( 3 ) );
	check( '...space 1 is a token of the list and has its name from it: "Page: Space 1"', hint('section/section-title.regular/section-title.lead') === PAGE( 'Space 1' ) );
	check( '...a token of the component\'s own group is its name without "Page:"', hint('section/section-title.regular/section-title.same') === 'Size of the title' );
	check( 'what is calculated - clamp(), calc() - is one word: Calculated', hint('page/text-5') === T('token/default/calculated') && hint('section/section-title.regular/section-title.size-s') === T('token/default/calculated') );
	check( 'a plain default is the value, and a number has it as the hint too', hint('page/space-1') === '.25rem' && hint('page/space-spread') === '1' && hint('page/weight-title') === '700' && hint('page/radius') === '.375rem' );
	check( 'the empty number field names its default as well: "Page: Weight of titles"', hint('section/section-title.regular/section-title.weight') === PAGE( 'Weight of titles' ) );
	check( 'a calc() around one var() and nothing else is that token: "Page: Corner radius" - and with a factor behind the var() it is calculated', hint('section/section-title.regular/section-title.corner') === PAGE( 'Corner radius' ) && hint('section/section-title.regular/section-title.corner-s') === T('token/default/calculated') );
	check( 'a custom property that no token of the list has - the brand\'s - stays as the group wrote it', hint('section/section-title.regular/section-title.mark') === 'var(--brand-mark)' );
}

{
	// The multiplier of the spaces is a number like the leading: a press goes by its step, a typed value has to be on the grid and within the limits
	const answer = ANSWER();

	answer.tokens[0].components[0].tokens.push( { key : 'space-spread', token : '--page-space-spread', label : 'Multiplier', kind : 'number', default : '1', min : 0.25, max : 2, step : 0.05 } );

	const w = world();

	w.open( answer );

	const model = w.h.admin['theme-lab'].model;
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const buttonOf = function( label ) { return findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === label } )[0] };
	const draftOf = function( group ) { return model.state.files['parts/'+ group+ '/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/'+ group+ '/part.json'] ) };
	const type = function( input, value ) { input.value = value; fire( input, 'input' ); };

	type( inputOf('page/space-spread'), '1.27' );
	check( 'the multiplier takes a value on its grid of .05 only: 1.27 is not taken', draftOf('page') === null );
	type( inputOf('page/space-spread'), '2.05' );
	check( '...nor is 2.05, beyond 2', draftOf('page') === null );
	type( inputOf('page/space-spread'), '1.25' );
	check( '...and 1.25 is: it is in the draft of the page as written', draftOf('page') !== null && draftOf('page').tokens['space-spread'] === '1.25' );
	buttonOf( MORE( 'Multiplier' ) ).click();
	check( 'a press on + goes by its step of .05: 1.3', inputOf('page/space-spread').value === '1.3' );
	buttonOf( LESS( 'Multiplier' ) ).click();
	buttonOf( LESS( 'Multiplier' ) ).click();
	check( '...a press on - goes back by it: 1.2', inputOf('page/space-spread').value === '1.2' );
}

{
	// A token of the kind gradient is a list of the words of the kernel, with the words of the lab; the angle, the start and the end of a gradient of the page say their unit behind the label, and a press on the angle goes by fifteen
	const WORDS = [ 'none', 'gradient-1', 'gradient-2' ];
	const answer = ANSWER();

	answer.tokens[0].components[0].tokens.push( { key : 'gradient-1-angle', token : '--page-gradient-1-angle', label : 'Angle of gradient 1', kind : 'number', default : '135', min : 0, max : 360, step : 1 } );
	answer.tokens[0].components[0].tokens.push( { key : 'gradient-1-start', token : '--page-gradient-1-start', label : 'Start of gradient 1', kind : 'number', default : '0', min : 0, max : 100, step : 1 } );
	answer.tokens[1].components[0].tokens.push( { key : 'section-title.gradient', token : '--section-title-gradient', label : 'Gradient of the title', kind : 'gradient', default : 'none', options : WORDS.map( function( word ) { return [ word, '' ] } ) } );
	answer.looks = LOOKS_TITLE();

	const w = world();

	w.open( answer, EDITOR );
	w.rest();

	const model = w.h.admin['theme-lab'].model;
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const buttonOf = function( label ) { return findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === label } )[0] };
	const draftOf = function( group ) { return model.state.files['parts/'+ group+ '/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/'+ group+ '/part.json'] ) };
	const type = function( input, value ) { input.value = value; fire( input, 'input' ); };
	// The name of a field: the element its input says it is labelled by
	const labelOf = function( key ) {

		const id = inputOf( key ).getAttribute('aria-labelledby');

		return findAll( w.mount, function( n ) { return n.id === id } )[0].textContent;
	};
	const field = inputOf('section/section-title.regular/section-title.gradient');
	const options = findAll( field, function( n ) { return n.tagName === 'OPTION' } );

	check( 'a token of the kind gradient is a list with the words of the kernel, each with a name of the lab and no word raw: None, Gradient 1, Gradient 2', field.tagName === 'SELECT' && options.map( function( n ) { return n.value } ).join() === WORDS.join()
		&& options.map( function( n ) { return n.textContent } ).join() === WORDS.map( function( word ) { return T('gradient/'+ word) } ).join() && new Set( WORDS.map( function( word ) { return T('gradient/'+ word) } ) ).size === 3 );
	check( 'it shows the word of its default, has Default and no - and +', field.value === 'none' && buttonOf( RESET( 'Gradient of the title' ) ) !== undefined && buttonOf( LESS( 'Gradient of the title' ) ) === undefined && buttonOf( MORE( 'Gradient of the title' ) ) === undefined );
	field.value = 'gradient-1';
	fire( field, 'change' );
	check( 'a word of it is the value: gradient-1 is in the draft of the group', draftOf('section') !== null && draftOf('section').tokens['section-title.gradient'] === 'gradient-1' && model.isDirty() === true );

	check( 'the angle says degrees and the start percent behind the label, a number of another range says nothing', labelOf('page/gradient-1-angle').endsWith( 'Angle of gradient 1 (\u00B0)' ) && labelOf('page/gradient-1-start').endsWith( 'Start of gradient 1 (%)' ) && labelOf('page/weight-title').indexOf('(') === -1 );
	check( '...and the buttons are named by the label alone', buttonOf( MORE( 'Angle of gradient 1' ) ) !== undefined && buttonOf( LESS( 'Start of gradient 1' ) ) !== undefined );
	buttonOf( MORE( 'Angle of gradient 1' ) ).click();
	check( 'a press on + at an angle that is not set goes from 135 to 150', inputOf('page/gradient-1-angle').value === '150' && draftOf('page').tokens['gradient-1-angle'] === '150' );
	buttonOf( LESS( 'Angle of gradient 1' ) ).click();
	buttonOf( LESS( 'Angle of gradient 1' ) ).click();
	check( '...and - goes by fifteen too: 135, then 120', inputOf('page/gradient-1-angle').value === '120' );
	type( inputOf('page/gradient-1-angle'), '140' );
	check( 'a typed angle is held to the degree, not to the press: 140 is in the draft', draftOf('page').tokens['gradient-1-angle'] === '140' );
	buttonOf( MORE( 'Angle of gradient 1' ) ).click();
	check( 'a press from it goes to the next place of fifteen: 150', inputOf('page/gradient-1-angle').value === '150' );
	type( inputOf('page/gradient-1-angle'), '361' );
	check( 'a degree beyond the turn is not taken: 361 leaves the draft at 150', draftOf('page').tokens['gradient-1-angle'] === '150' );
	buttonOf( MORE( 'Start of gradient 1' ) ).click();
	check( 'the start goes by its own step, one: from 0 to 1', inputOf('page/gradient-1-start').value === '1' );

	// A style names the word the base style has by the name of the lab
	const card = world();

	card.open( answer, [ 'looks', 'section', 'section-title', 'card' ] );

	const empty = findAll( findAll( card.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === 'section/section-title.card/section-title.gradient' } )[0], function( n ) { return n.tagName === 'OPTION' && n.value === '' } )[0];

	check( 'the empty choice of a style says the base style\'s word by its name in the lab: "Base style: None"', empty !== undefined && empty.textContent === card.h.ui.format( T('token/default/ground'), T('gradient/none') ) );
}

// --- the headings of the tokens: the page, and a component under the heads of an accordion ------------------------------------------------

{
	// The tokens of the delivered components with their kinds, as the server answers them, and the heading each stands under: by the word of its key, by its kind where that is a text or a time, a space the word leaves open by its kind
	const pageSpecs = [ [ 'size', 'length' ], [ 'width', 'length' ], [ 'gutter', 'space' ], [ 'space-1', 'space' ], [ 'space-spread', 'number' ], [ 'text-1', 'text' ], [ 'text-2', 'text' ], [ 'text-3', 'text' ], [ 'text-4', 'text' ], [ 'text-5', 'text' ], [ 'text-6', 'text' ],
		[ 'leading', 'number' ], [ 'weight-title', 'number' ], [ 'weight-text', 'number' ], [ 'radius', 'length' ], [ 'line', 'length' ], [ 'motion', 'time' ], [ 'scroll-pad', 'space' ] ];
	const REAL = {
		'button' : [ [ [ 'space', 'space' ], [ 'radius', 'length' ], [ 'size', 'text' ], [ 'size-s', 'text' ], [ 'size-l', 'text' ], [ 'height', 'length' ], [ 'height-s', 'length' ], [ 'height-l', 'length' ], [ 'space-inline', 'space' ], [ 'line', 'length' ], [ 'weight', 'number' ], [ 'transform', 'choice' ], [ 'tracking', 'length' ] ],
			'size:height+height-s+height-l space:space+space-inline text:size+size-s+size-l+weight+transform+tracking shape:radius+line' ],
		'header-nav' : [ [ [ 'gap', 'space' ], [ 'size', 'text' ], [ 'weight', 'number' ], [ 'transform', 'choice' ], [ 'tracking', 'length' ], [ 'align', 'choice' ], [ 'font', 'font' ], [ 'toggle', 'length' ], [ 'radius', 'length' ] ],
			'size:toggle space:gap text:size+weight+transform+tracking+font shape:radius other:align' ],
		'icon' : [ [ [ 'size-s', 'length' ], [ 'size', 'length' ], [ 'size-l', 'length' ], [ 'size-xl', 'length' ], [ 'stroke', 'number' ], [ 'colour', 'colour' ] ],
			'size:size-s+size+size-l+size-xl text:colour shape:stroke' ],
		'image' : [ [ [ 'radius', 'length' ], [ 'height', 'space' ], [ 'caption-size', 'text' ] ],
			'size:height text:caption-size shape:radius' ],
		'accordion-item' : [ [ [ 'pad', 'space' ], [ 'size', 'text' ], [ 'weight', 'number' ], [ 'marker', 'choice' ] ],
			'space:pad text:size+weight other:marker' ],
		'section-title' : [ [ [ 'space', 'space' ], [ 'size-s', 'text' ], [ 'size', 'text' ], [ 'size-l', 'text' ], [ 'size-xl', 'text' ], [ 'weight', 'number' ], [ 'leading', 'number' ], [ 'transform', 'choice' ], [ 'tracking', 'length' ], [ 'colour', 'colour' ], [ 'rule', 'length' ] ],
			'space:space text:size-s+size+size-l+size-xl+weight+leading+transform+tracking+colour shape:rule' ],
		'text' : [ [ [ 'size', 'text' ], [ 'gap', 'space' ], [ 'size-s', 'text' ], [ 'size-l', 'text' ], [ 'measure', 'length' ] ],
			'size:measure space:gap text:size+size-s+size-l' ],
		'section-row' : [ [ [ 'gap', 'space' ], [ 'narrow', 'length' ], [ 'wide', 'length' ] ],
			'size:narrow+wide space:gap' ],
	};
	const spec = function( component, name, kind ) {
		return Object.assign( { key : component+ '.'+ name, token : '--'+ component+ '-'+ name, label : name, kind : kind, default : kind === 'number' ? '1' : ( kind === 'time' ? '.2s' : '1rem' ) },
			{ choice : { default : 'a', options : [ [ 'a', 'A' ], [ 'b', 'B' ] ] }, font : { default : 'title', options : [ [ 'title', '' ], [ 'text', '' ], [ 'button', '' ], [ 'mono', '' ] ] }, colour : { default : 'ink', options : [ [ 'ink', '' ], [ 'accent', '' ] ] } }[kind] ?? {} );
	};
	const open = function( component, tokens ) {

		const x = ANSWER( { looks : [ { group : 'section', label : 'Section', contract : 'basis@^1.0', part : JSON.stringify( { contract : 'basis@^1.0' } ), components : [
			{ component : component, label : component, standard : 'regular', grounds : [], schema : [ { look : 'regular', label : '' } ], own : [] } ] } ] } );

		x.tokens[1] = { group : 'section', label : 'Section', contract : 'basis@^1.0', part : JSON.stringify( { contract : 'basis@^1.0' } ), components : [
			{ component : component, label : component, tokens : tokens.map( function( one ) { return spec( component, one[0], one[1] ) } ) } ] };

		const w = world();

		w.open( x, [ 'looks', 'section', component, 'regular' ] );

		return { w : w, area : findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.component === component && n.dataset.look === 'regular' } )[0] };
	};
	const classes = function( n ) { return String( n.className ).split(' ') };
	const byBox = function( view, component ) {
		return findAll( view.area, function( n ) { return n.dataset !== undefined && n.dataset.section !== undefined } ).map( function( box ) {
			return box.dataset.section+ ':'+ findAll( box, function( n ) { return n.dataset !== undefined && n.dataset.key !== undefined && ( n.tagName === 'INPUT' || n.tagName === 'SELECT' ) } ).map( function( n ) { return n.dataset.key.split('/').pop().replace( component+ '.', '' ) } ).join('+');
		} ).join(' ');
	};
	const labels = function( view ) { return findAll( view.area, function( n ) { return classes( n ).indexOf('nino-admin-accordion-label') !== -1 } ).map( function( n ) { return n.textContent } ).join() };
	const expanded = function( view ) { return findAll( view.area, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-expanded') !== null } ).map( function( n ) { return n.getAttribute('aria-expanded') } ).join() };

	Object.keys( REAL ).forEach( function( component ) {

		const view = open( component, REAL[component][0] );

		check( 'the tokens of '+ component+ ' stand under the headings its kinds and the words of its keys give: '+ REAL[component][1], byBox( view, component ) === REAL[component][1] );
	} );

	const title = open( 'section-title', REAL['section-title'][0] );
	const nav = open( 'header-nav', REAL['header-nav'][0] );
	const fields = function( view ) { return findAll( view.area, function( n ) { return n.dataset !== undefined && n.dataset.key !== undefined && ( n.tagName === 'INPUT' || n.tagName === 'SELECT' ) } ).length };

	check( 'a component with its tokens under several headings has them as the heads of an accordion, the headings in the order of the page - Sizes, Spacing, Text, Shape and motion, Other - and a heading with no token is left out: Title has no Sizes, Navigation has all five', labels( title ) === [ 'space', 'text', 'shape' ].map( function( key ) { return T('page/section/'+ key) } ).join() && labels( nav ) === [ 'size', 'space', 'text', 'shape', 'other' ].map( function( key ) { return T('page/section/'+ key) } ).join() );
	check( '...the first head is open and the others are closed, and every token of the component is a field in the page: none falls out', expanded( title ) === 'true,false,false' && expanded( nav ) === 'true,false,false,false,false' && fields( title ) === REAL['section-title'][0].length && fields( nav ) === REAL['header-nav'][0].length );
	check( 'the heads of the sections are headings of the fourth level, under the third-level title of the editor: the title of the editor is an h3, the heading of each head an h4 and none is another level', findAll( title.w.mount, function( n ) { return n.tagName === 'H3' } ).length === 1 && findAll( title.area, function( n ) { return /^H[1-6]$/.test( n.tagName ) && classes( n ).indexOf('nino-admin-accordion-head') !== -1 } ).map( function( n ) { return n.tagName } ).join() === 'H4,H4,H4' && findAll( title.area, function( n ) { return /^H[1-6]$/.test( n.tagName ) && classes( n ).indexOf('nino-admin-accordion-head') === -1 } ).length === 0 );
	check( '...the boxes of the sections have no heading of their own: the head says it', findAll( title.area, function( n ) { return classes( n ).indexOf('theme-lab-component-title') !== -1 } ).length === 0 );

	const fontSelect = findAll( nav.area, function( n ) { return n.tagName === 'SELECT' && n.dataset !== undefined && n.dataset.key !== undefined && n.dataset.key.split('/').pop() === 'header-nav.font' } )[0];

	check( 'a token of the kind font lists the words of the fonts of the brand - titles, text, buttons and mono - each with the name the panel says it by', fontSelect !== undefined
		&& findAll( fontSelect, function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.textContent } ).join() === [ T('font/title'), T('font/text'), T('font/button'), T('font/mono') ].join() && new Set( [ T('font/title'), T('font/text'), T('font/button'), T('font/mono') ] ).size === 4 );

	const one = open( 'footer-logo', [ [ 'height', 'length' ] ] );
	const flat = open( 'button-group', [ [ 'gap', 'space' ] ] );

	check( 'a component whose tokens all stand under one heading has nothing to choose between: its fields stand with no head and no accordion, and the box has no heading', labels( one ) === '' && findAll( one.area, function( n ) { return classes( n ).indexOf('nino-admin-accordion') !== -1 } ).length === 0
		&& fields( one ) === 1 && byBox( one, 'footer-logo' ) === 'size:height' && byBox( flat, 'button-group' ) === 'space:gap' && findAll( flat.area, function( n ) { return classes( n ).indexOf('theme-lab-component-title') !== -1 } ).length === 0 );

	// The search of a component opens the heads that have a hit and leaves out the others
	const search = findAll( nav.area, function( n ) { return n.tagName === 'INPUT' && n.type === 'search' } )[0];

	search.value = 'tracking';
	fire( search, 'input' );
	check( 'the search of a component opens the section that has a hit and closes the one that was open: tracking is in Text', findAll( nav.area, function( n ) { return classes( n ).indexOf('nino-admin-accordion-head') !== -1 && n.hidden !== true } ).length === 1 && expanded( nav ).split(',').filter( function( on ) { return on === 'true' } ).length === 1
		&& findAll( nav.area, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-expanded') === 'true' } ).map( text ).join().indexOf( T('page/section/text') ) !== -1 );
	search.value = '';
	fire( search, 'input' );
	check( '...and with the search empty the first head is the one that is open, as it was at the start', expanded( nav ) === 'true,false,false,false,false' && findAll( nav.area, function( n ) { return classes( n ).indexOf('nino-admin-accordion-head') !== -1 && n.hidden !== true } ).length === 5 );

	// The page, as the server answers it: the same headings as before
	const real = ANSWER();

	real.tokens[0].components[0].tokens = pageSpecs.map( function( one ) { return Object.assign( spec( 'page', one[0], one[1] ), { key : one[0], token : '--page-'+ one[0] } ) } );

	const page = world();

	page.open( real );

	const pageArea = findAll( page.mount, function( n ) { return n.dataset !== undefined && n.dataset.group === 'page' } )[0];

	check( 'the page has its tokens under the headings by their keys alone, as the server lists them: size, width, gutter; space-1, space-spread, scroll-pad; text-1 to 6, leading, weights; radius, line, motion - and none under Other', findAll( pageArea, function( n ) { return n.dataset !== undefined && n.dataset.section !== undefined } ).map( function( box ) {
		return box.dataset.section+ ':'+ findAll( box, function( n ) { return n.dataset !== undefined && n.dataset.key !== undefined && n.tagName === 'INPUT' } ).map( function( n ) { return n.dataset.key.replace( 'page/', '' ) } ).join('+');
	} ).join(' ') === 'size:size+width+gutter space:space-1+space-spread+scroll-pad text:text-1+text-2+text-3+text-4+text-5+text-6+leading+weight-title+weight-text shape:radius+line+motion' );
}

// --- H. the area Tokens ----------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open( ANSWER( { looks : LOOKS_TITLE() } ), EDITOR );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const buttonOf = function( label ) { return findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === label } )[0] };
	const heads = function() { return findAll( w.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('nino-admin-accordion-button') !== -1 } ) };
	const sent = function() { w.rest(); return w.requests.length === 0 ? null : w.requests[0].payload };
	const answered = function() { w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } ) };
	const draftOf = function( group ) { return model.state.files['parts/'+ group+ '/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/'+ group+ '/part.json'] ) };
	const type = function( input, value ) { input.value = value; fire( input, 'input' ); };

	// The preview that is out is answered, as the server does: the loop sends one request at a time
	const settle = function() {
		w.rest();
		while( w.requests.length > 0 && w.requests[0].action === 'theme-lab/preview' )
			answered();
	};

	check( 'the row Page has a field for each token of the page, under the three heads of its accordion; the tab Tokens of the base style of a component has the fields of that component, which stand under one heading and so have no head', heads().length === 3 && heads().every( function( n ) { return findAll( findAll( w.mount, function( one ) { return one.dataset !== undefined && one.dataset.group === 'page' } )[0], function( one ) { return one === n } ).length === 1 } )
		&& text( w.mount ).indexOf( 'Section' ) !== -1 && inputOf('page/radius') !== undefined && inputOf('section/section-title.regular/section-title.size') !== undefined && findAll( findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.component === 'section-title' && n.dataset.look === 'regular' } )[0], function( n ) { return String( n.className ).indexOf('nino-admin-accordion') !== -1 } ).length === 0
		&& w.h.router.current().parts.join() === 'looks,section,section-title,regular' );

	check( 'the tab has a field for each token: the value of the working theme stands in it, a token with none is empty with its default as the hint', inputOf('section/section-title.regular/section-title.size') !== undefined && inputOf('section/section-title.regular/section-title.size').value === '120%' && inputOf('section/section-title.regular/section-title.tracking').value === ''
		&& inputOf('section/section-title.regular/section-title.tracking').placeholder === '0em' && inputOf('page/radius').value === '' && inputOf('page/radius').placeholder === '.375rem' );
	check( 'a choice and a colour are lists: the choice shows its default, the words of a colour are those of the brand', inputOf('section/section-title.regular/section-title.transform').tagName === 'SELECT' && inputOf('section/section-title.regular/section-title.transform').value === 'none' && inputOf('section/section-title.regular/section-title.colour').value === 'ink'
		&& text( w.mount ).indexOf( T('colour/accent') ) !== -1 && text( w.mount ).indexOf( 'Capitals' ) !== -1 );
	check( 'a field of a number or a length has - and + and Default, each with its name; a list has Default only', buttonOf( LESS( 'Size of the title' ) ) !== undefined && buttonOf( MORE( 'Size of the title' ) ) !== undefined && buttonOf( LESS( 'Size of the title' ) ).textContent === '−' && buttonOf( MORE( 'Size of the title' ) ).textContent === '+'
		&& buttonOf( LESS( 'Case' ) ) === undefined && buttonOf( LESS( 'Colour' ) ) === undefined && buttonOf( RESET( 'Case' ) ) !== undefined );
	check( 'Default is for a value that is set: it is off for the token that has none and on for the one that has', buttonOf( RESET( 'Letter spacing' ) ).disabled === true && buttonOf( RESET( 'Size of the title' ) ).disabled === false );
	check( 'nothing is changed by looking at the fields', model.isDirty() === false && Object.keys( model.state.files ).length === 0 );

	// The line of the label: the name, the measured value and the reset button, in the label before the field
	{
		const reset = buttonOf( RESET( 'Size of the title' ) );
		const field = inputOf('section/section-title.regular/section-title.size');
		const line = reset.parentNode;
		const labelled = findAll( w.mount, function( n ) { return n.id === field.getAttribute('aria-labelledby') } )[0];

		check( 'Default is an icon button in the line of the label, with its name as the tooltip and no word of its own', reset.className.indexOf('nino-admin-reset') !== -1 && reset.className.indexOf('theme-lab-reset') === -1 && reset.className.indexOf('nino-admin-btn-icon') !== -1 && reset.textContent === '' && reset.title === RESET( 'Size of the title' ) && reset.getAttribute('aria-label') === w.h.ui.format( workbench['/_admin/common/label/reset-default'], 'Size of the title' ) );
		check( '...the line is the first thing of the token, above the field with its - and +, the width of the whole row: the name, the measured value, then the button', line.parentNode.children[0] === line && line.parentNode.children[1].children.indexOf( field.parentNode ) !== -1 && line.children.length === 3 && line.children[1].className.indexOf('theme-lab-measure') !== -1 && line.children[2] === reset );
		check( '...the field is named by the words of the line alone - not by the value or the button', labelled !== undefined && labelled === line.children[0] && text( labelled ) === 'Size of the title' && field.id !== '' && text( field.parentNode ) === '' );
		// The tokens of a box stand as the fields of the workbench's .nino-admin-fieldgrid: the box is the grid, a token a .nino-admin-field of it, and the line of the name its first child, which the
		// workbench puts in the column of the names (the rules are the kernel's: the settings column decides, from 29 rem, whether the name stands at the left)
		const classes = function( node ) { return String( node.className ).split(' ') };
		const box = line.parentNode.parentNode;
		const all = findAll( w.mount, function( n ) { return classes( n ).indexOf('theme-lab-token') !== -1 } );

		check( 'a token is a field of the workbench\'s grid of fields: the box of its component is a .nino-admin-fieldgrid, the token a .nino-admin-field in it, the line of the name its first child and the field with its - and + its second',
			classes( box ).indexOf('theme-lab-component') !== -1 && classes( box ).indexOf('nino-admin-fieldgrid') !== -1 && classes( line.parentNode ).indexOf('nino-admin-field') !== -1
			&& line.tagName === 'SPAN' && line.parentNode.children.length === 2 && line.parentNode.parentNode === box );
		check( '...and every token of the page is one: none is drawn outside a fieldgrid, none without the class of a field', all.length > 0 && all.every( function( n ) { return classes( n ).indexOf('nino-admin-field') !== -1 && classes( n.parentNode ).indexOf('nino-admin-fieldgrid') !== -1 } ) );
		{
			const sheet = fs.readFileSync( path.join( featureDir, 'assets/admin.css' ), 'utf8' ).replace( /\/\*[\s\S]*?\*\//g, '' );
			const wide = /@container nino-settings \(min-width: 29rem\) \{([\s\S]*?)\n\}\n/.exec( sheet );

			check( '...from the width of the settings column at which the workbench puts the name at the left, the line of the name is a grid of the name and the reset button with the measured value under them, and the spacing of the box is the grid\'s own',
				wide !== null && /\.theme-lab-token-name\s*\{[^}]*display:\s*grid/.test( wide[1] ) && /\.theme-lab-token-name > \.nino-admin-reset\s*\{[^}]*grid-column:\s*2/.test( wide[1] ) && /\.theme-lab-token-name > \.theme-lab-measure\s*\{[^}]*grid-row:\s*2/.test( wide[1] )
				&& /\.theme-lab-component\.nino-admin-fieldgrid\s*\{\s*gap:\s*0/.test( wide[1] ) );
			// The rule of the line of the name: no gap between the name, the measured value and the reset button - flex - and no gap between the columns of the grid it is from that width on
			const line = new RegExp( '(?:^|\\})\\s*#theme-lab-list \\.theme-lab-token-name\\s*\\{([^}]*)\\}' ).exec( sheet );
			const lineWide = wide === null ? null : /\.theme-lab-token-name\s*\{([^}]*)\}/.exec( wide[1] );

			check( '...the line of the name has no gap of its own, as a flex line and as a grid: its rule says neither gap nor column-gap',
				line !== null && lineWide !== null && /display:\s*flex/.test( line[1] ) && /display:\s*grid/.test( lineWide[1] ) && /gap/.test( line[1] ) === false && /gap/.test( lineWide[1] ) === false );
			check( '...and only the box of the tokens is touched: every rule of it names the fieldgrid, so the boxes of the looks and of the details keep their spacing; what stands between tokens has a rule for the second visible token on',
				wide !== null && wide[1].split('{').map( function( part ) { return part.split('}').pop().trim() } ).filter( function( selector ) { return selector.indexOf('theme-lab-component') !== -1 } ).every( function( selector ) { return /theme-lab-component\.nino-admin-fieldgrid/.test( selector ) } )
				&& /\.theme-lab-token:not\(\[hidden\]\) ~ \.theme-lab-token:not\(\[hidden\]\)\s*\{[^}]*:[^}]*\}/.test( wide[1] ) );
		}
		reset.focus();
		fire( labelled, 'click' );
		check( '...a press on the words gives the focus to the field and does not press the button', field.focused === true && reset.focused !== true && buttonOf( RESET( 'Size of the title' ) ).disabled === false );
	}

	// A press
	buttonOf( MORE( 'Size of the title' ) ).click();
	check( 'a press on + moves a share by five points: the field says 125% and the draft is the part.json of the section, the working theme\'s with the token changed', inputOf('section/section-title.regular/section-title.size').value === '125%' && model.isDirty() === true
		&& JSON.stringify( draftOf('section') ) === JSON.stringify( Object.assign( {}, WORKING, { tokens : { 'section-title.size' : '125%' } } ) ) );
	const first = sent();
	check( 'it goes to the preview as a file of the draft, on the stamp', first !== null && first.stamp === 'stamp-1' && Object.keys( first.files ).join() === 'parts/section/part.json' && JSON.parse( first.files['parts/section/part.json'] ).tokens['section-title.size'] === '125%' );
	answered();
	buttonOf( LESS( 'Size of the title' ) ).click();
	check( 'and - takes them back: a draft that is the working theme\'s own tokens leaves the draft', inputOf('section/section-title.regular/section-title.size').value === '120%' && model.isDirty() === false && Object.keys( model.state.files ).length === 0 );
	settle();

	// Nothing stored: a signed length begins at its default, which is zero
	buttonOf( LESS( 'Letter spacing' ) ).click();
	check( 'a field with no value starts from the default: a tracking of 0em goes to -0.05em with -, and the Default of the field is on', inputOf('section/section-title.regular/section-title.tracking').value === '-0.05em' && draftOf('section').tokens['section-title.tracking'] === '-0.05em' && draftOf('section').tokens['section-title.size'] === '120%'
		&& buttonOf( RESET( 'Letter spacing' ) ).disabled === false );
	buttonOf( MORE( 'Corner radius' ) ).click();
	check( 'a field with a default that is a length starts from 100% of it: + is 105%', inputOf('page/radius').value === '105%' );
	check( 'the page has no part in the working theme: its part is new, with the contract the list says, in the draft with its tokens only', JSON.stringify( draftOf('page') ) === JSON.stringify( { contract : 'kernel@^2.0', tokens : { radius : '105%' } } ) );

	// Default
	buttonOf( RESET( 'Corner radius' ) ).click();
	check( 'Default takes the value away: the field is empty, and the part that was new is no change any more', inputOf('page/radius').value === '' && draftOf('page') === null && Object.keys( model.state.files ).join() === 'parts/section/part.json' );
	check( 'a press on Default has nothing left to set back: the button is off, and the focus is in the field of the value rather than lost', buttonOf( RESET( 'Corner radius' ) ).disabled === true && inputOf('page/radius').focused === true );
	buttonOf( RESET( 'Size of the title' ) ).click();
	check( 'Default on a value the working theme has: the token is gone from the draft of the part, the rest of the part is kept', draftOf('section').tokens['section-title.size'] === undefined && draftOf('section').contract === 'basis@^1.0' && draftOf('section').looks['section-wrap'].band.label.en_US === 'Band' );
	buttonOf( RESET( 'Letter spacing' ) ).click();
	check( 'a part that lost its last token has no key tokens in the draft, whatever the working part had: the form of a part with none is the form it began with', draftOf('section').tokens === undefined && draftOf('section').contract === 'basis@^1.0' && model.isDirty() === true );
	inputOf('section/section-title.regular/section-title.size').value = '';

	// A typed value
	type( inputOf('section/section-title.regular/section-title.size'), '3rem' );
	check( 'a typed length is taken into the draft as it is typed, and is fixed: 3rem', draftOf('section').tokens['section-title.size'] === '3rem' );
	type( inputOf('section/section-title.regular/section-title.size'), '3 rem' );
	check( 'a typed value that is none is not taken: the draft holds the last good one', draftOf('section').tokens['section-title.size'] === '3rem' );
	check( 'and Save is blocked while it stands, with a sentence in the bar', model.state.view.bar.save.disabled === true || text( model.state.view.bar.el ).indexOf( T('token/blocked') ) !== -1 );
	fire( inputOf('section/section-title.regular/section-title.size'), 'change' );
	check( 'where the hand leaves the field the field says what it takes: the sentence of its kind, at the field', text( w.mount ).indexOf( w.h.ui.format( T('token/invalid'), 'Size of the title', T('token/expects/length') ) ) !== -1 );
	type( inputOf('section/section-title.regular/section-title.size'), '4vw' );
	fire( inputOf('section/section-title.regular/section-title.size'), 'change' );
	check( 'a value that is made right clears the sentence and the block', draftOf('section').tokens['section-title.size'] === '4vw' && text( w.mount ).indexOf( T('token/blocked') ) === -1 && text( w.mount ).indexOf( T('token/expects/length') ) === -1 );
	type( inputOf('section/section-title.regular/section-title.tracking'), '-0.02em' );
	check( 'a signed token takes a minus', draftOf('section').tokens['section-title.tracking'] === '-0.02em' );
	type( inputOf('page/radius'), '-1px' );
	check( 'one that is not signed does not', draftOf('page') === null && inputOf('page/radius').value === '-1px' );
	type( inputOf('page/radius'), '' );
	check( 'an empty field is the default: the value is taken away and nothing is blocked', draftOf('page') === null && text( w.mount ).indexOf( T('token/blocked') ) === -1 );
	type( inputOf('page/weight-title'), '650' );
	check( 'a number off its grid is not taken, one on it is', draftOf('page') === null && ( type( inputOf('page/weight-title'), '600' ), draftOf('page').tokens['weight-title'] === '600' ) );
	buttonOf( MORE( 'Weight of titles' ) ).click();
	check( 'a press on a number goes by its step', inputOf('page/weight-title').value === '700' );

	// A list
	inputOf('section/section-title.regular/section-title.transform').value = 'uppercase';
	fire( inputOf('section/section-title.regular/section-title.transform'), 'change' );
	inputOf('section/section-title.regular/section-title.colour').value = 'accent';
	fire( inputOf('section/section-title.regular/section-title.colour'), 'change' );
	check( 'a word of a list is the value: the choice and the role of a colour are in the draft as words', draftOf('section').tokens['section-title.transform'] === 'uppercase' && draftOf('section').tokens['section-title.colour'] === 'accent' );
	check( 'the head of the closed section counts what is set', JSON.stringify( Object.keys( draftOf('section').tokens ).sort() ) === JSON.stringify( [ 'section-title.colour', 'section-title.size', 'section-title.tracking', 'section-title.transform' ] ) );

	// Save
	settle();
	model.state.view.bar.save.click();
	check( 'Save asks the server with the files of the draft and the stamp that was read, as one request of the action save', w.requests.length === 1 && w.requests[0].action === 'theme-lab/save' && w.requests[0].payload.stamp === 'stamp-1'
		&& Object.keys( w.requests[0].payload.files ).sort().join() === 'parts/page/part.json,parts/section/part.json' && JSON.parse( w.requests[0].payload.files['parts/page/part.json'] ).contract === 'kernel@^2.0' );
	const stored = { page : JSON.stringify( { contract : 'kernel@^2.0', tokens : { 'weight-title' : '700' } } ), section : JSON.stringify( Object.assign( {}, WORKING, { tokens : draftOf('section').tokens } ) ) };
	w.answer( 200, { stamp : 'stamp-2', written : [ 'parts/page/part.json', 'parts/section/part.json' ], parts : stored } );
	check( 'the answer is taken: the draft is empty, the bar is saved, the stamp is the new one, and what is stored is what the fields say', model.isDirty() === false && Object.keys( model.state.files ).length === 0 && model.state.stamp === 'stamp-2' && inputOf('page/weight-title').value === '700' && inputOf('section/section-title.regular/section-title.transform').value === 'uppercase' );
	check( 'the preview is drawn anew, on the new stamp and with no file', ( w.rest(), w.requests.length === 1 && w.requests[0].action === 'theme-lab/preview' && w.requests[0].payload.stamp === 'stamp-2' && Object.keys( w.requests[0].payload.files ).length === 0 ) );
	settle();

	// What the saved values are the working theme's: a press from here is a change against them
	buttonOf( RESET( 'Weight of titles' ) ).click();
	check( 'what was saved is what the draft is held against: Default on a saved value is a change, and the part of the page that was new, with its last token away, is the contract alone: the key tokens is not sent empty', draftOf('page') !== null && draftOf('page').tokens === undefined && JSON.stringify( Object.keys( draftOf('page') ) ) === JSON.stringify( [ 'contract' ] ) );
	settle();
	type( inputOf('page/weight-title'), '700' );
	check( 'and the value typed back is no change', draftOf('page') === null && model.isDirty() === false );
	settle();

	// Discard
	buttonOf( MORE( 'Size of the title' ) ).click();
	check( 'a change is a draft', model.isDirty() === true );
	settle();
	model.discard();
	check( 'the draft that is thrown away leaves every field with the value of the working theme and the bar with nothing to save', model.isDirty() === false && inputOf('section/section-title.regular/section-title.size').value === '4vw' && inputOf('page/weight-title').value === '700' && Object.keys( model.state.files ).length === 0 );
	check( 'the preview is drawn without the draft that was thrown away', ( w.rest(), w.requests.length === 1 && Object.keys( w.requests[0].payload.files ).length === 0 ) );
}

{
	// Save that is refused: the working theme moved, a value the server does not take, and a failure of the request
	const w = world();

	w.open();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const press = function() { findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === MORE( 'Corner radius' ) } )[0].click() };

	press();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.state.view.bar.save.click();
	w.answer( 409, { code : 'theme-lab_changed' } );
	check( 'a working theme that moved while it was saved: the screen reads the theme anew, the draft is gone, and it says so', w.requests.length === 1 && w.requests[0].action === 'theme-lab/list' && model.state.view.bar !== null );
	w.answer( 200, ANSWER( { stamp : 'stamp-3' } ) );
	check( '...and has the new stamp and no draft', model.state.stamp === 'stamp-3' && model.isDirty() === false );

	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	press();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.state.view.bar.save.click();
	w.answer( 400, { code : 'theme-lab_value', params : [ 'radius', '105%' ], field : 'files' } );
	check( 'a value the server does not take is said in the bar, in its words, and the draft stays', model.isDirty() === true && text( model.state.view.bar.el ).indexOf( 'radius' ) !== -1 && w.requests.length === 0 );

	model.state.view.bar.save.click();
	w.answer( 500, null );
	check( 'a request that failed says the sentence of the save in the bar, and the draft stays', model.isDirty() === true && text( model.state.view.bar.el ).indexOf( T('error/save') ) !== -1 );
}

{
	// What the frame measures: stand beside the fields, from the document of the frame
	const w = world();

	w.open( ANSWER( { looks : LOOKS_TITLE() } ), EDITOR );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;


	// A document that says what the browser would: the tokens on :root, and at the elements of a component
	const rootOf = { '--page-radius' : 'calc( ( .375rem ) * 1 )', '--section-title-size' : 'calc( ( 2rem ) * 1 )', '--section-title-tracking' : '0em', '--section-title-transform' : 'none', '--section-title-colour' : 'light-dark( #1b1d21, #eceef1 )', '--page-weight-title' : '700', '--page-size' : '100%' };
	const places = { 'section-title' : [ { '--section-title-size' : 'calc( ( 1.5rem ) * 1 )', '--section-title-tracking' : '0em', '--section-title-transform' : 'none', '--section-title-colour' : '#fff' }, { '--section-title-size' : 'calc( ( 1.5rem ) * 1 )', '--section-title-tracking' : '0em', '--section-title-transform' : 'none', '--section-title-colour' : '#fff' } ] };
	const spacing = { '--page-radius' : '6px', '--section-title-size' : '32px', '--section-title-tracking' : '-0.32px' };
	const fakeDoc = function( root, at ) {

		const doc = { body : { name : 'body' }, defaultView : null, documentElement : { name : 'root', appendChild : function( node ) { doc.probe = node } } };

		doc.createElement = function() {
			const node = { style : { setProperty : function( name, value ) { node.style[name] = value } }, remove : function() {} };
			return node;
		};
		doc.querySelectorAll = function( selector ) { return ( at[selector.slice( 1 )] ?? [] ).map( function( values ) { return { values : values } } ) };
		doc.defaultView = { getComputedStyle : function( node ) {
			return {
				getPropertyValue : function( name ) { return node === doc.documentElement ? ( root[name] ?? '' ) : ( node === doc.body ? ( root[name] ?? '' ) : ( node.values[name] ?? '' ) ) },
				fontSize : '16px',
				get letterSpacing() { const token = /var\((--[a-z-]+)\)/.exec( node.style['letter-spacing'] ?? '' ); return token === null ? 'normal' : ( spacing[token[1]] ?? 'normal' ) },
			};
		} };

		return doc;
	};

	const frame = model.state.view.split.frame;

	frame.contentDocument = fakeDoc( rootOf, places );
	fire( frame, 'load' );

	const measures = function() {
		return findAll( w.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('theme-lab-measure') !== -1 } ).map( function( n ) { return n.textContent } );
	};

	// Page, in the order of its headings: size, weight of titles (a number), radius; Section: size, tracking, transform, colour
	check( 'the value beside a length is what the frame measures at the size of :root, in pixels: the radius of the page 6px; a length of the page that has no element is the body\'s', measures()[2] === '6px' );
	check( 'a number has none, and a token that the CSS sets at every element of its component says so in words, not a value: the size of the title is set at both titles of the frame', measures()[1] === '' && measures()[3] === T('token/css') && measures()[4] === '-0.32px' );
	check( 'the size of the page is a share and no length: what it measures is the size of the text of :root itself, 16px', measures()[0] === '16px' );
	check( 'a choice has no measured value', measures()[5] === '' );
	check( 'a colour has none, and is no override where the elements have another value than :root: under a ground the colour is the ground\'s by design', measures()[6] === '' );
	check( 'where the frame cannot be read the fields say nothing: no document, no value', ( frame.contentDocument = null, fire( frame, 'load' ), measures().every( function( text ) { return text === '' } ) ) );

	// The CSS of the theme sets the token on :root itself: the elements have the value of :root, so the frame alone cannot tell - the list says which tokens the theme declares
	const x = world();

	x.open( ANSWER( { looks : LOOKS_TITLE(), cssSet : [ '--section-title-size', '--section-title-transform' ] } ), EDITOR );
	x.rest();
	x.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const measuresX = function() {
		return findAll( x.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('theme-lab-measure') !== -1 } ).map( function( n ) { return n.textContent } );
	};

	check( 'a token the theme CSS declares says so before the frame has loaded, and the others say nothing', measuresX()[3] === T('token/css') && measuresX()[4] === '' && measuresX()[0] === '' );
	check( 'a token of a list that the theme CSS sets on :root says so as well - a choice has no number, but it has this word - while the choice that the CSS does not set says nothing', measuresX()[5] === T('token/css') );

	const plain = { 'section-title' : [ { '--section-title-size' : 'calc( ( 2rem ) * 1 )' }, { '--section-title-size' : 'calc( ( 2rem ) * 1 )' } ] };
	const frameX = x.h.admin['theme-lab'].model.state.view.split.frame;

	frameX.contentDocument = fakeDoc( rootOf, plain );
	fire( frameX, 'load' );
	check( 'where the elements have the value of :root - the theme CSS set it on :root - the field says "set by the CSS" and shows no number, as the draft cannot move it', measuresX()[3] === T('token/css') && measuresX()[2] === '6px' );

	// The CSS of the draft: a stylesheet of the draft that declares a token
	x.h.admin['theme-lab'].model.change( 'theme.css', ':root { --page-radius: 2px; }\n/* --page-size: 3px; */' );
	fire( frameX, 'load' );
	check( 'a stylesheet of the draft that sets a token says so as well, and a token only named in a comment of it is not set', measuresX()[2] === T('token/css') && measuresX()[0] === '16px' );
	x.h.admin['theme-lab'].model.change( 'theme.css', '.section-wrap--look-airy { --page-radius: 2px; }\n.a, .b { --page-size: 3px; }' );
	fire( frameX, 'load' );
	check( 'a stylesheet of the draft that sets a token only at an element - a look, a list of classes - does not say it: the number stays, the frame\'s element check is the one that tells', measuresX()[2] === '6px' && measuresX()[0] === '16px' );
	x.h.admin['theme-lab'].model.change( 'theme.css', null );
	fire( frameX, 'load' );
	check( 'and with the stylesheet gone from the draft the number is back', measuresX()[2] === '6px' );
}

// --- G2. Overwrite after a conflict, and input the fields do not take ----------------------------------------------------------

{
	const w = world();

	w.open( ANSWER( { looks : LOOKS_TITLE() } ), EDITOR );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const buttonOf = function( label ) { return findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === label } )[0] };
	const draftOf = function( group ) { return model.state.files['parts/'+ group+ '/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/'+ group+ '/part.json'] ) };

	buttonOf( RESET( 'Size of the title' ) ).click();
	buttonOf( LESS( 'Letter spacing' ) ).click();
	check( 'a draft of the section part, made on the part as it was read: the size taken away, the letter spacing set', draftOf('section').tokens['section-title.size'] === undefined && draftOf('section').tokens['section-title.tracking'] === '-0.05em' );

	// Another hand writes the part: a token more, a look more, and the size the screen changed too
	const moved = Object.assign( JSON.parse( JSON.stringify( WORKING ) ), { tokens : { 'section-title.size' : '150%', 'section-title.weight' : '600' } } );

	moved.looks['section-wrap'].dark = { label : { en_US : 'Dark' } };
	w.rest();
	w.answer( 409, { code : 'theme-lab_changed' } );
	w.press( OVERWRITE );
	w.answer( 200, ANSWER( { stamp : 'stamp-9', tokens : ( function() { const list = TOKENS(); list[1].part = JSON.stringify( moved ); return list } )() } ) );

	const laid = draftOf('section');

	check( 'Overwrite lays what the screen changed over the part as it stands: a token the screen set is set, one the screen took away is gone, a token another hand wrote stays, and so does a look it wrote',
		laid !== null && laid.tokens['section-title.size'] === undefined && laid.tokens['section-title.tracking'] === '-0.05em' && laid.tokens['section-title.weight'] === '600' && laid.looks['section-wrap'].dark.label.en_US === 'Dark' );
	check( '...and the fields say what the draft says, on the new stamp', inputOf('section/section-title.regular/section-title.size').value === '' && inputOf('section/section-title.regular/section-title.tracking').value === '-0.05em' && model.state.stamp === 'stamp-9' && model.isDirty() === true );

	// A token the screen took away stays away over the new part
	buttonOf( RESET( 'Letter spacing' ) ).click();
	check( 'a token the screen took away is gone from the draft, the one that was not touched is the other hand\'s', draftOf('section').tokens['section-title.tracking'] === undefined && draftOf('section').tokens['section-title.weight'] === '600' );
}

{
	// Input that no field takes is unsaved input, and a keystroke that is no number is no Default
	const w = world();

	w.open( ANSWER( { looks : LOOKS_TITLE() } ), EDITOR );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const draftOf = function( group ) { return model.state.files['parts/'+ group+ '/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/'+ group+ '/part.json'] ) };
	const dirty = w.h.dirty;


	check( 'a lab with nothing typed is clean for the shell and says so in the bar', model.isDirty() === false && dirty.isDirty( [ 'theme-lab' ] ) === false );

	const size = inputOf('section/section-title.regular/section-title.size');

	size.value = '3 rem';
	fire( size, 'input' );
	check( 'a typed value no token takes is not in the draft, and it is unsaved input: the shell asks before the screen is left, and the bar is not saved', draftOf('section') === null && model.isDirty() === true && dirty.isDirty( [ 'theme-lab' ] ) === true && model.state.view.bar.el.dataset.state !== 'saved' );
	size.value = '130%';
	fire( size, 'input' );
	check( 'typed right it is a draft, and the field that is wrong no more is no reason to ask: the draft is the one that is unsaved', draftOf('section').tokens['section-title.size'] === '130%' && model.isDirty() === true );
	model.discard();
	check( 'Discard gives the typed input up with the draft', model.isDirty() === false && dirty.isDirty( [ 'theme-lab' ] ) === false );

	// A number field gives an empty value for a keystroke that is no number
	const weight = inputOf('page/weight-title');

	weight.value = '600';
	fire( weight, 'input' );
	check( 'a number is a draft', draftOf('page').tokens['weight-title'] === '600' );
	weight.value = '';
	weight.validity = { badInput : true };
	fire( weight, 'input' );
	check( 'a keystroke that is no number makes no Default: the value stays in the draft, the field is wrong and blocks the save, and it is unsaved input', draftOf('page') !== null && draftOf('page').tokens['weight-title'] === '600' && text( w.mount ).indexOf( T('token/blocked') ) !== -1 );
	check( 'and leaving the field says it at the field too, in its words: the browser fires no change for a keystroke that is no number', ( fire( weight, 'blur' ), text( w.mount ).indexOf( w.h.ui.format( T('token/invalid'), 'Weight of titles', T('token/expects/number') ) ) !== -1 ) );
	weight.validity = { badInput : false };
	weight.value = '';
	fire( weight, 'input' );
	check( 'a field that is really empty is the default: the value is taken away', draftOf('page') === null );
}

// --- I. the areas Theme CSS and Details, save as theme, download as file ---------------------------------------------------------

const INFO = JSON.stringify( { key : 'nino', source : 'shipped', name : 'Nino', version : '1.0.0', description : 'A theme', license : 'MIT', brand : { tone : 'neutral' } }, null, '\t' )+ '\n';
const FULL = function( extra ) {
	return ANSWER( Object.assign( { css : '.a { color: red }\n', info : INFO, locales : [ 'en_US', 'de_DE' ], project : { 'color-1' : '#9a4b1d' }, brandKeys : [ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button', 'font-mono' ], picture : '' }, extra ?? {} ) );
};
const typeInto = function( node, value ) { node.value = value; fire( node, 'input' ) };
const buttonOf = function( root, label ) { return findAll( root, function( n ) { return n.tagName === 'BUTTON' && ( n.textContent.trim() === label || n.getAttribute('aria-label') === label ) } )[0] };

{
	// The area Theme CSS: what is typed is asked of the rule once the hand has rested; a css the rule refuses stays in the field, out of the draft, with its findings
	const w = world();

	w.open( FULL(), [ 'looks', 'page', 'page', 'regular', 'css' ] );

	const lab = w.h.admin['theme-lab'];
	const model = lab.model;
	const area = findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' } )[0];

	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	check( 'the area shows the theme.css of the working theme in a code field, and there is nothing to save', area !== undefined && area.value === '.a { color: red }\n' && model.isDirty() === false );

	typeInto( area, '.a { color: blue }\n' );
	check( 'a css that is typed is not in the draft before the rule has been asked, and the draft is pending: Save does not go out with it', model.isDirty() === true && model.state.files['theme.css'] === undefined && w.requests.length === 0 );
	w.rest();
	check( 'when the hand has rested the rule is asked - one request, the css in it', w.requests.length === 1 && w.requests[0].action === 'theme-lab/css' && w.requests[0].payload.css === '.a { color: blue }\n' );
	w.reply( 'theme-lab/css', 200, { findings : [ { code : 'url', params : [], text : 'a url', line : 1 } ] } );
	check( 'a css the rule refuses is shown with its findings, each with its line, and stays out of the draft; Save is blocked', model.state.files['theme.css'] === undefined && text( w.mount ).indexOf( w.h.ui.format( T('css/found'), 1 ) ) !== -1 && text( w.mount ).indexOf( w.h.ui.format( T('css/line'), 1 ) ) !== -1 && model.state.view.bar.save.disabled === true );

	// An answer about a css that is gone is dropped: the hand went on typing before it came
	typeInto( area, '.a { color: gray }\n' );
	w.rest();
	typeInto( area, '.a { color: black }\n' );
	w.reply( 'theme-lab/css', 200, { findings : [ { code : 'url', params : [], text : 'a url', line : 1 } ] } );
	check( 'the answer to a css that was typed over is dropped: no findings stand for the css in the field, and it is not in the draft', model.state.files['theme.css'] === undefined && text( w.mount ).indexOf( w.h.ui.format( T('css/line'), 1 ) ) === -1 );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	check( '...and the css that is in the field is the one that is asked and taken', model.state.files['theme.css'] === '.a { color: black }\n' );

	typeInto( area, '.a { color: green }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
		check( 'a css the rule takes is in the draft, with the findings gone, and Save is free', model.state.files['theme.css'] === '.a { color: green }\n' && text( w.mount ).indexOf( w.h.ui.format( T('css/line'), 1 ) ) === -1 && model.state.view.bar.save.disabled !== true );

	typeInto( area, '.a { color: red }\n' );
	check( 'a css that is typed back to the working theme\'s leaves the draft with no question', model.state.files['theme.css'] === undefined && model.isDirty() === false && model.state.view.bar.save.disabled === true );
	w.requests.length = 0;

	typeInto( area, 'x'.repeat( 70000 ) );
	w.rest();
	check( 'a css above the limit of the kernel is refused where it is typed, with no request for it', w.requests.every( function( r ) { return r.action !== 'theme-lab/css' } ) && model.state.files['theme.css'] === undefined && model.state.view.bar.save.disabled === true );
}

{
	// Save asks for the css that was typed last, before it goes out
	const w = world();

	w.open( FULL(), [ 'looks', 'page', 'page', 'regular', 'css' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const area = findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' } )[0];

	typeInto( area, '.b {}\n' );
	model.state.view.bar.save.click();
	check( 'Save with a css the rule has not been asked about asks it first, and sends nothing before the answer', w.requests.length === 1 && w.requests[0].action === 'theme-lab/css' );
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	check( '...and then the draft goes out with the css in it, on the stamp', w.requests.length === 1 && w.requests[0].action === 'theme-lab/save' && w.requests[0].payload.files['theme.css'] === '.b {}\n' && w.requests[0].payload.stamp === 'stamp-1' );
	w.answer( 200, { stamp : 'stamp-2', written : [ 'theme.css' ], parts : [], info : INFO, css : '.b {}\n' } );
	check( '...the answer is the new stamp and the css the theme holds; nothing is left to save', model.state.stamp === 'stamp-2' && model.isDirty() === false );

	// A working theme that was changed meanwhile: the screen says so and reads the panel anew
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	typeInto( area, '.d {}\n' );
	model.state.view.bar.save.click();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	w.reply( 'theme-lab/save', 409, { code : 'theme-lab_changed' } );
	check( 'a save on a stale stamp says so and reads the panel anew', told.length === 1 && told[0] === T('changed') && w.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
	w.requests.length = 0;

	typeInto( area, '.c {}\n' );
	model.state.view.bar.save.click();
	w.reply( 'theme-lab/css', 200, { findings : [ { code : 'url', params : [], text : 'a url', line : 1 } ] } );
	check( 'Save with a css the rule refuses sends nothing', w.requests.length === 0 && model.state.view.bar.save.disabled === true );
}

{
	// The area Details: the fields are the theme.json of the working theme; a change is a theme.json in the draft in the fixed form, a wrong one blocks Save
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const inputs = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.type !== 'file' } );
	const version = inputs.find( function( n ) { return n.value === '1.0.0' } );

	check( 'the fields hold the details of the working theme, and there is nothing to save', version !== undefined && version.value === '1.0.0' && inputs.some( function( n ) { return n.value === 'MIT' } ) && model.isDirty() === false );

	typeInto( version, '1.1.0' );
	const draft = JSON.parse( model.state.files['theme.json'] );

	check( 'a changed version is a theme.json in the draft that has the other details as they were', draft.version === '1.1.0' && draft.license === 'MIT' && draft.key === 'nino' && draft.source === 'shipped' && JSON.stringify( draft.brand ) === JSON.stringify( { tone : 'neutral' } ) && model.state.files['theme.json'].endsWith('\n') === true );

	typeInto( version, 'one' );
	check( 'a version that is none is kept out of the draft and Save is blocked', model.state.files['theme.json'] === undefined && model.state.view.bar.save.disabled === true );

	typeInto( version, '1.0.0' );
	check( 'a version that is back to the working theme\'s leaves the draft and takes the block away', model.state.files['theme.json'] === undefined && model.isDirty() === false && text( model.state.view.bar.el ).indexOf( T('details/blocked') ) === -1 );

	check( 'the proposal of the brand: the project has colours, the button takes them, and nothing is in the draft before it is pressed', model.state.files['theme.json'] === undefined && buttonOf( w.mount, T('details/brand/take') ) !== undefined );
	fire( buttonOf( w.mount, T('details/brand/take') ), 'click' );

	const drafted = function() { return model.state.files['theme.json'] === undefined ? null : JSON.parse( model.state.files['theme.json'] ) };

	check( 'the button puts the values of the project over the suggestion of the theme: the theme keeps the key the project does not set', drafted() !== null && drafted().brand['color-1'] === '#9a4b1d' && drafted().brand.tone === 'neutral' && Object.keys( drafted().brand ).length === 2 );
	fire( buttonOf( w.mount, T('details/brand/clear') ), 'click' );
	check( 'the other button takes the brand out of the draft', drafted() !== null && 'brand' in drafted() === false );
	model.discard();
	check( 'a draft that is thrown away leaves the fields as the working theme has them', model.isDirty() === false && version.value === '1.0.0' );
}

{
	// The button merges key by key: a key the project sets wins, a key it does not set keeps the theme's value, a key that is no key of the brand goes
	const info = JSON.stringify( { key : 'nino', source : 'shipped', name : 'Nino', version : '1.0.0', description : 'A theme', license : 'MIT', brand : { tone : 'neutral', mode : 'dark', 'font-title' : 'system-serif', 'font-mono' : 'system-mono', 'color-1' : '#000000', size : 'big' } }, null, '\t' )+ '\n';
	const w = world();

	w.open( FULL( { info : info, project : { 'color-1' : '#9a4b1d', 'font-mono' : 'zeta-mono' } } ), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;

	fire( buttonOf( w.mount, T('details/brand/take') ), 'click' );

	const brand = JSON.parse( model.state.files['theme.json'] ).brand;

	check( 'the brand of the draft is the theme\'s own with the project\'s colour over it: the colour and the mono font of the project, and the mode, the tone and the font of the titles of the theme', JSON.stringify( brand, Object.keys( brand ).sort() ) === JSON.stringify( { 'color-1' : '#9a4b1d', 'font-mono' : 'zeta-mono', 'font-title' : 'system-serif', mode : 'dark', tone : 'neutral' } ) );
}

{
	// A sentence at a field is taken away where it stands, when the field is right: the version and the licence have the sentence after their label
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();

	const version = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === '1.0.0' } )[0];
	const licence = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'MIT' } )[0];
	const said = function() { return findAll( w.mount, function( n ) { return String( n.className ).indexOf( 'nino-admin-field-error' ) !== -1 } ).length };

	typeInto( version, 'one' );
	fire( version, 'change' );
	typeInto( licence, 'a b c' );
	fire( licence, 'change' );
	check( 'a version and a licence that are wrong have a sentence each', said() === 2 );
	typeInto( version, '1.2.0' );
	fire( version, 'change' );
	check( 'a version that is right has no sentence beside it, the licence keeps its own', said() === 1 );
	typeInto( licence, 'MIT' );
	fire( licence, 'change' );
	check( 'a licence that is right has none either', said() === 0 );
}

{
	// The description is required as the name is: emptied in every language it is wrong at its field and Save waits
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const rows = findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.value === 'A theme' } );

	check( 'the description is in a row for each language of the site', rows.length === 2 );
	check( 'the group of the description is marked required, as the group of the name is', findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('aria-required') === 'true' && findAll( n, function( m ) { return m === rows[0] } ).length === 1 } ).length >= 1 );
	rows.forEach( function( row ) { typeInto( row, '' ) } );
	check( 'a description that is emptied is kept out of the draft, and Save is blocked', model.state.files['theme.json'] === undefined && model.state.view.bar.save.disabled === true && text( model.state.view.bar.el ).indexOf( T('details/blocked') ) !== -1 );
	fire( rows[0], 'change' );
	check( 'and the field says that the description is missing', text( w.mount ).indexOf( T('details/error/description') ) !== -1 );
	typeInto( rows[0], 'Another' );
	check( 'a text in one language counts as a description', JSON.parse( model.state.files['theme.json'] ).description !== undefined );
}

{
	// A preview that is refused while a save on the same stamp is out asks nothing: the answer of the save decides - a refusal of it is the toast and the read of the panel
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'MIT' } )[0], 'X1' );
	w.rest();
	w.h.admin['theme-lab'].model.state.view.bar.save.click();
	w.reply( 'theme-lab/preview', 409, { code : 'theme-lab_changed' } );
	check( 'the preview that is refused while the save is out asks no question', w.dialog() === null );
	w.reply( 'theme-lab/save', 409, { code : 'theme-lab_changed' } );
	check( 'the refusal of the save says so and reads the panel once', told.indexOf( T('changed') ) !== -1 && w.requests.length === 1 && w.requests[0].action === 'theme-lab/list' );
	w.reply( 'theme-lab/list', 200, FULL( { stamp : 'stamp-7' } ) );
	check( 'the screen has the theme as it is, and no question was asked', w.dialog() === null && told.indexOf( T('adopted') ) === -1 && w.h.admin['theme-lab'].model.state.stamp === 'stamp-7' );
}

{
	// A write that has been answered is not out: a conflict of a preview after it is asked
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'MIT' } )[0], 'X5' );
	w.rest();
	w.h.admin['theme-lab'].model.state.view.bar.save.click();
	w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', written : [ 'theme.json' ], parts : [], info : INFO, css : '' } );
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'X5' } )[0], 'X6' );
	w.rest();
	w.reply( 'theme-lab/preview', 409, { code : 'theme-lab_changed' } );
	check( 'after the answer of the save a refused preview asks the question of a conflict', w.dialog() !== null );
}

{
	// The count of writes that are out belongs to the screen it was made on: a save that is out when the panel is read anew does not keep a conflict from being asked on the new screen
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'MIT' } )[0], 'X3' );
	w.rest();
	w.h.admin['theme-lab'].model.state.view.bar.save.click();
	w.h.admin['theme-lab'].model.state.panel.reload();
	w.reply( 'theme-lab/list', 200, FULL( { stamp : 'stamp-9' } ) );
	w.rest();
	w.answer( 200, { token : 'tok2', query : 'nino-preview=tok2', ttl : 900 } );
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'MIT' } )[0], 'X4' );
	w.rest();
	w.reply( 'theme-lab/preview', 409, { code : 'theme-lab_changed' } );
	check( 'on a screen drawn anew a refused preview asks the question, whatever write of the old screen is still out', w.dialog() !== null );
}

{
	// Overwrite: the picture and the name are the other hand's
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'MIT' } )[0], 'X2' );
	w.rest();
	w.reply( 'theme-lab/preview', 409, { code : 'theme-lab_changed' } );
	w.press( OVERWRITE );

	const address = 'data:image/webp;base64,BBBB';

	w.reply( 'theme-lab/list', 200, FULL( { stamp : 'stamp-8', picture : address, info : INFO.replace( '"name": "Nino"', '"name": "Morgen"' ) } ) );
	check( 'the picture of the other hand is drawn after Overwrite', findAll( w.mount, function( n ) { return n.tagName === 'IMG' && n.src === address } ).length === 1 );
	check( 'the name fields of the area Details hold the name of the other hand after Overwrite, one for each language', findAll( w.h.admin['theme-lab'].model.state.view.split.settings, function( n ) { return n.tagName === 'INPUT' && n.value === 'Morgen' } ).length === 2 );
}

{
	// A conflict with no draft: there is nothing to overwrite or to give up, so the question is not asked and the panel reads the theme anew
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	w.requests.length = 0;

	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	w.h.admin['theme-lab'].model.state.loop.flush();
	w.reply( 'theme-lab/preview', 409, { code : 'theme-lab_changed' } );
	check( 'a theme that moved while there is no draft asks no question: the panel says so and reads the theme anew', w.dialog() === null && told.indexOf( T('changed') ) !== -1 && w.requests.length === 1 && w.requests[0].action === 'theme-lab/list' );
	w.reply( 'theme-lab/list', 200, FULL( { stamp : 'stamp-6' } ) );
	check( 'the screen has the theme as it is, and the draft stands for nothing', w.dialog() === null && w.h.admin['theme-lab'].model.state.stamp === 'stamp-6' && told.indexOf( T('adopted') ) === -1 );
}

{
	// The title of the context bar follows the name the theme was saved with
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'Nino' } )[0], 'Sunset' );
	w.h.admin['theme-lab'].model.state.view.bar.save.click();
	w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', written : [ 'theme.json' ], parts : [], info : JSON.stringify( { key : 'nino', source : 'shipped', name : { de_DE : 'Abendrot', en_US : 'Sunset' }, version : '1.0.0', description : 'A theme' } ), css : '' } );
	w.h.admin['theme-lab'].model.state.view.keep.click();
	check( 'Save as theme proposes the name that was saved: the one of the first language of the site that has a text', w.dialog() !== null && findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' && n.value === 'Sunset' } ).length === 1 );
}

{
	// The picture: the file is sent at once with the stamp, and the answer's stamp is the one the screen goes on with
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const field = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.type === 'file' } )[0];

	check( 'the area has a field for a screenshot', field !== undefined );

	// A chosen file is checked in the browser first, then sent at once on the stamp, and the stamp of the answer is the one the screen goes on with
	const checked = [];
	const file = { name : 'shot.png', size : 10, type : 'image/png' };

	w.h.Nino.adminUi.checkImage = function( chosen, then ) { checked.push( chosen ); then( null ) };
	field.files = [ file ];
	( field.listeners.change || [] ).forEach( function( listener ) { listener( { target : field } ) } );
	check( 'a chosen screenshot is checked by the browser and sent at once with the stamp', checked.length === 1 && w.requests.length === 1 && w.requests[0].action === 'theme-lab/picture' && w.requests[0].payload.stamp === 'stamp-1' );

	const address = 'data:image/webp;base64,AAAA';

	w.answer( 200, { stamp : 'stamp-9', picture : address } );
	check( 'the answer\'s stamp is the screen\'s, the picture is drawn from its data address, and nothing is in the draft', model.state.stamp === 'stamp-9' && model.isDirty() === false && findAll( w.mount, function( n ) { return n.tagName === 'IMG' && n.src === address } ).length === 1 );

	field.files = [ file ];
	( field.listeners.change || [] ).forEach( function( listener ) { listener( { target : field } ) } );
	w.answer( 400, { code : 'theme-lab_picture_type', params : [] } );
	check( 'a picture the server refuses is said at the field, in the words of the code, and the screen keeps its stamp', model.state.stamp === 'stamp-9' && text( w.mount ).indexOf( own.en['/_admin/error/theme-lab_picture_type'] ) !== -1 );

	field.files = [ file ];
	( field.listeners.change || [] ).forEach( function( listener ) { listener( { target : field } ) } );
	w.answer( 409, { code : 'theme-lab_changed' } );
	check( 'a picture sent on a stale stamp: the panel is read anew', w.requests.length === 1 && w.requests[0].action === 'theme-lab/list' );

	w.h.Nino.adminUi.checkImage = function( chosen, then ) { then( { code : 'image_too_large', params : [ 8 ] } ) };
	field.files = [ file ];
	( field.listeners.change || [] ).forEach( function( listener ) { listener( { target : field } ) } );
	check( 'a picture the browser can tell is too large is not sent', w.requests.length === 1 );
}

{
	// The picture goes through fitImage(): what it gives is what is sent, a photo larger than the limit reaches it, the place it is given is the one of the lab, and a refusal is said as it stands
	const w = world();
	const calls = [];
	const waiting = [];

	// The limits of the server are known, and the file is larger than they say: the field must not refuse it before fitImage() has seen it
	w.h.Nino.adminUi.limits = function() { return { bytes : 1000, pixels : 1000000 } };
	w.h.Nino.adminUi.fitImage = function( chosen, want, then ) { calls.push( { file : chosen, want : want } ); waiting.push( then ) };

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const field = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.type === 'file' } )[0];
	const choose = function( chosen ) {
		field.files = [ chosen ];
		( field.listeners.change || [] ).forEach( function( listener ) { listener( { target : field } ) } );
	};
	const big = { name : 'big.png', size : 5000000, type : 'image/png' };
	const small = { name : 'small.png', size : 400, type : 'image/png' };
	const first = { name : 'first.png', size : 900000, type : 'image/png' };

	choose( big );
	check( 'a file larger than the limit of the server reaches fitImage()', calls.length === 1 && calls[0].file === big );
	check( 'the place fitImage() is given is 800 x 500', calls[0].want !== null && calls[0].want.width === 800 && calls[0].want.height === 500 );
	check( 'nothing is sent before fitImage() has answered', w.requests.length === 0 );

	waiting[0]( small, null );
	check( 'the file fitImage() gives is the one that is sent, and not the one that was chosen', w.requests.length === 1 && w.requests[0].action === 'theme-lab/picture' && w.requests[0].file === small );

	w.answer( 200, { stamp : 'stamp-7', picture : 'data:image/webp;base64,AAAA' } );
	w.requests.length = 0;
	choose( big );
	choose( first );
	waiting[1]( small, null );
	check( 'an answer for a file that is not the one the field holds is dropped', w.requests.length === 0 );
	waiting[2]( first, null );
	check( '...and the answer for the chosen one is sent', w.requests.length === 1 && w.requests[0].file === first );
	w.answer( 200, { stamp : 'stamp-8', picture : 'data:image/webp;base64,AAAA' } );

	choose( big );
	waiting[3]( null, { code : 'image_heic', params : [], error : 'Convert the picture to JPEG first.' } );
	check( 'a refusal with its own sentence is said as it stands, with no status before it', w.requests.length === 0 && findAll( w.mount, function( n ) { return n.textContent === 'Convert the picture to JPEG first.' } ).length > 0 );
}

{
	// Overwrite after a conflict: what the other hand wrote is the working theme, a field the hand did not change takes it, one it changed keeps its text, and the css likewise
	const w = world();

	w.open( FULL(), [ 'details' ] );

	const model = w.h.admin['theme-lab'].model;
	const inputs = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.type !== 'file' } );
	const version = inputs.find( function( n ) { return n.value === '1.0.0' } );
	const licence = inputs.find( function( n ) { return n.value === 'MIT' } );

	typeInto( version, '2.0.0' );
	w.rest();
	w.reply( 'theme-lab/preview', 409, { code : 'theme-lab_changed' } );
	w.press( OVERWRITE );

	const other = JSON.stringify( Object.assign( JSON.parse( INFO ), { version : '9.9.9', license : 'GPL-3.0-only' } ), null, '\t' )+ '\n';

	w.reply( 'theme-lab/list', 200, FULL( { stamp : 'stamp-5', info : other, css : '.other {}\n' } ) );
	check( 'Overwrite: a field the hand changed keeps its text, one it did not change takes what the other hand wrote', version.value === '2.0.0' && licence.value === 'GPL-3.0-only' && model.state.stamp === 'stamp-5' );
	check( '...and the draft is the theme.json of the other hand\'s theme with the version of this hand', JSON.parse( model.state.files['theme.json'] ).version === '2.0.0' && JSON.parse( model.state.files['theme.json'] ).license === 'GPL-3.0-only' );
}

{
	// The name that was saved last is the one the dialog offers, not the one the screen was drawn with
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const named = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'Nino' } )[0];

	typeInto( named, 'Saved Name' );
	model.state.view.bar.save.click();
	w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', written : [ 'theme.json' ], parts : [], info : JSON.stringify( { key : 'nino', source : 'shipped', name : 'Saved Name', version : '1.0.0' } ), css : '' } );
	fire( buttonOf( w.mount, T('keep') ), 'click' );
	check( 'the dialog offers the name the theme was saved with last', findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' && n.value === 'Saved Name' } ).length === 1 );
}

{
	// Save as theme: the name is asked for; a key that is taken is a question of weight destructive - replace, or another name
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const keep = buttonOf( w.mount, T('keep') );

	const details = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.area === 'details' } )[0];
	const brand = findAll( details, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-brand') !== -1 } )[0];
	const inside = function( root, node ) { for( let up = node; up !== null && up !== undefined; up = up.parentNode ) { if( up === root ) return true } return false };
	const order = findAll( details, function( n ) { return n.id === 'theme-lab-brand-take' || n.id === 'theme-lab-keep' || n.id === 'theme-lab-file' } ).map( function( n ) { return n.id } ).join();
	const contextBar = findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-split-bar') !== -1 } )[0];

	check( 'Save as theme and Download as file stand in the area Details, under the brand, and both can be used while there is no draft', keep !== undefined && inside( details, keep ) === true && inside( details, buttonOf( w.mount, T('file') ) ) === true && order === 'theme-lab-brand-take,theme-lab-keep,theme-lab-file' && keep.disabled !== true && buttonOf( w.mount, T('file') ).disabled !== true );
	check( '...they are not in the bar over the preview, which has the tools of the preview alone', contextBar !== undefined && inside( contextBar, keep ) === false && inside( contextBar, buttonOf( w.mount, T('file') ) ) === false && findAll( contextBar, function( n ) { return n.tagName === 'BUTTON' } ).every( function( n ) { return n.id !== 'theme-lab-keep' && n.id !== 'theme-lab-file' } ) );
	check( '...each has a sentence that says what it does: a copy of its own name with the themes of the project, a file to pass on or to keep', text( details ).indexOf( T('details/keep/hint') ) !== -1 && text( details ).indexOf( T('details/file/hint') ) !== -1 );

	// The brand says that colours and fonts are the project's, and the way to Design is a link of the router
	const design = findAll( brand, function( n ) { return n.id === 'theme-lab-brand-design' } )[0];

	check( 'the brand says that colours and fonts belong to the project and the theme brings a suggestion, with a link to Design', text( brand ).indexOf( T('details/brand/note') ) !== -1 && design !== undefined && design.tagName === 'A' && design.textContent === T('details/brand/design') );
	check( '...the link is the address of the router for the panel Design - a link, not a button', ( design.getAttribute('href') ?? design.href ) === w.h.router.href( 'design', [] ) && /^#design/.test( design.getAttribute('href') ?? design.href ) === true );
	fire( keep, 'click' );
	check( 'the dialog asks for a name, and has the name of the working theme in it', w.dialog() !== null && text( w.dialog() ).indexOf( T('keep/message') ) !== -1 );
	check( '...it names no catalogue', text( w.dialog() ).toLowerCase().indexOf( 'catalogue' ) === -1 );
	w.press( T('keep/submit') );
	check( 'the name goes out with the stamp, with no way to replace', w.requests.length === 1 && w.requests[0].action === 'theme-lab/keep' && w.requests[0].payload.stamp === 'stamp-1' && w.requests[0].payload.name === 'Nino' && w.requests[0].payload.how === '' );
	w.answer( 409, { code : 'theme-lab_exists', taken : { key : 'nino', version : '1.0.0', time : 1700000000 }, field : 'name' } );

	const question = w.h.dialogs.filter( function( one ) { return one.open } );

	check( 'a key that is taken is asked, with the key and its version in the question; the weight is destructive and the answers are Replace and Another name', question.length === 2 && text( question[1] ).indexOf( 'nino' ) !== -1 && text( question[1] ).indexOf( '1.0.0' ) !== -1 && buttonOf( question[1], T('keep/replace') ).className === 'nino-admin-btn-danger' && buttonOf( question[1], T('keep/other') ).className === 'nino-admin-btn-secondary'
		&& buttonOf( question[1], T('keep/replace') ) !== undefined && buttonOf( question[1], T('keep/other') ) !== undefined );
	fire( buttonOf( question[1], T('keep/other') ), 'click' );
	check( '"Another name" leaves the first dialog open with the sentence at the name field, and sends nothing', w.requests.length === 0 && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('keep/taken'), 'nino' ) ) !== -1 );
	w.press( T('keep/submit') );
	w.answer( 409, { code : 'theme-lab_exists', taken : { key : 'nino', version : '1.0.0', time : 1700000000 }, field : 'name' } );
	fire( buttonOf( w.h.dialogs.filter( function( one ) { return one.open } )[1], T('keep/replace') ), 'click' );
	check( '"Replace" asks once more with how = replace and the same stamp', w.requests.length === 1 && w.requests[0].payload.how === 'replace' && w.requests[0].payload.stamp === 'stamp-1' );

	const said = [];

	w.h.ui.say = function( words ) { said.push( words ) };
	w.answer( 200, { key : 'nino', asked : 'nino', version : '1.0.0', replaced : true } );
	check( 'the answer closes the dialogs and says what was done', w.dialog() === null && said.length === 1 && said[0] === w.h.ui.format( T('keep/replaced'), 'nino' ) );
}

{
	// A name that is kept under another key says both; a stale stamp is the conflict: the panel is read anew and says so
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const said = [];

	w.h.ui.say = function( words ) { said.push( words ) };
	fire( buttonOf( w.mount, T('keep') ), 'click' );
	w.press( T('keep/submit') );
	w.answer( 200, { key : 'mine-2', asked : 'mine', version : '1.0.0', replaced : false } );
	check( 'a name kept under another key says the key it got', said.length === 1 && said[0] === w.h.ui.format( T('keep/kept-as'), 'mine', 'mine-2' ) );

	fire( buttonOf( w.mount, T('keep') ), 'click' );
	w.press( T('keep/submit') );
	w.answer( 409, { code : 'theme-lab_changed' } );
	check( 'a working theme that was changed meanwhile: the dialog is closed, the panel is read anew, and it says so', w.dialog() === null && said[1] === T('changed') && w.requests.length === 1 && w.requests[0].action === 'theme-lab/list' );
}

{
	// While there is a draft the two buttons wait: they keep the working theme, not the draft
	const w = world();

	w.open( FULL(), [ 'looks', 'page', 'page', 'regular', 'css' ] );

	const model = w.h.admin['theme-lab'].model;

	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' } )[0], '.z {}\n' );
	check( 'with a draft Save as theme and Download as file are not to be pressed', buttonOf( w.mount, T('keep') ).disabled === true && buttonOf( w.mount, T('file') ).disabled === true && model.isDirty() === true );
}

{
	// Download: a form post into a frame with the stamp; a refusal that loads into the frame is read and said
	const w = world();

	w.open( FULL(), [ 'details' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const posted = [];
	const made = w.h.doc.createElement;

	w.h.doc.createElement = function( tag ) {
		const node = made.call( w.h.doc, tag );
		if( tag === 'form' ) node.submit = function() { posted.push( node ) };
		return node;
	};
	fire( buttonOf( w.mount, T('file') ), 'click' );
	const form = posted[0];
	const field = function( name ) { return form === undefined ? undefined : findAll( form, function( n ) { return n.name === name } )[0] };

	check( 'Download as file posts a form to the admin with the action theme-lab/download and the stamp, into a hidden frame', form !== undefined && field('action').value === 'theme-lab/download' && JSON.parse( field('data').value ).stamp === 'stamp-1' && form.target === 'theme-lab-download' && form.method === 'post' );

	// What loads into the frame is the refusal of the server, a json body: a stale stamp reads the panel anew, any other refusal is said in the bar
	const frame = findAll( w.h.doc.body, function( n ) { return n.id === 'theme-lab-download' } )[0];
	const loaded = function( body ) {
		frame.contentWindow = { location : { href : '/site/_admin/' } };
		frame.contentDocument = { body : { textContent : JSON.stringify( body ) } };
		fire( frame, 'load' );
	};

	check( 'the hidden frame is there', frame !== undefined );
	loaded( { error : 'x', code : 'theme-lab_download_none', params : [] } );
	check( 'a refusal is said in the bar, in the words of the download, and nothing is read', text( model.state.view.bar.el ).indexOf( T('error/download') ) !== -1 && w.requests.length === 0 );

	fire( buttonOf( w.mount, T('file') ), 'click' );
	loaded( { error : 'x', code : 'theme-lab_changed' } );
	check( 'a stale stamp loads into the frame: the panel is read anew', w.requests.length === 1 && w.requests[0].action === 'theme-lab/list' );
}

// --- J. the area Styles ---------------------------------------------------------------------------------------------------------

const none = function( w, action ) { return w.requests.every( function( r ) { return r.action !== action } ) };
const SCHEMA_WRAP = [ { look : 'regular', label : '' } ];
const GROUNDS = [ { word : 'base', label : 'Default' }, { word : 'alt', label : 'Offset' }, { word : 'primary', label : 'Brand color' }, { word : 'dark', label : 'Dark' } ];
const LOOKS = function() {
	return [ { group : 'section', label : 'Section', contract : 'basis@^1.0', part : JSON.stringify( WORKING ), components : [
		{ component : 'section-wrap', label : 'Wrap', standard : 'regular', grounds : GROUNDS, schema : SCHEMA_WRAP, own : [ { look : 'band', label : { en_US : 'Band', de_DE : 'Band' }, text : 'Band', ground : '', css : '.section-wrap--look-band { gap: 0; }\n', source : false, colours : false } ] },
		{ component : 'section-col', label : 'Column', standard : 'regular', grounds : [], schema : [ { look : 'regular', label : '' }, { look : 'card', label : 'Card' } ], own : [] },
	] } ];
};
const NAMED = function( pages, templates ) { return { pages : pages, frames : 0, last : 0, calls : pages, templates : templates, more : 0 } };
const USES = function() {
	return { known : true, looks : { 'section-wrap' : { band : NAMED( 1, [ 'page-home' ] ) } }, bare : { 'section-wrap' : { pages : 2, frames : 1, last : 0, calls : 3, templates : [ 'page-home', 'page-contact', 'frame-header' ], more : 0 } } };
};
const STYLES = function( extra ) {
	return ANSWER( Object.assign( { looks : LOOKS(), uses : USES(), mode : { on : false, may : true }, limits : { looks : 8, label : 200 }, locales : [ 'en_US', 'de_DE' ] }, extra ?? {} ) );
};
const fieldsOf = function( dialog ) {
	return { inputs : findAll( dialog, function( n ) { return n.tagName === 'INPUT' && n.type !== 'checkbox' } ), css : findAll( dialog, function( n ) { return n.tagName === 'TEXTAREA' } )[0], ticks : findAll( dialog, function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' } ) };
};

// The table of the styles of a component in the group Section, its rows by the word of the style, what a row says and the buttons it has
const boxOf = function( w, component ) {
	return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.component === component && String( n.className ).indexOf('theme-lab-looks-component') !== -1 } )[0];
};
const styleRows = function( w, component ) {
	return findAll( boxOf( w, component ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } );
};
const styleRow = function( w, component, look ) {
	return styleRows( w, component ).find( function( row ) { return row.dataset.row === look } );
};
const styleCells = function( row ) {
	return findAll( row, function( n ) { return n.tagName === 'TD' } ).map( function( cell ) { return [ cell ].concat( findAll( cell, function() { return true } ) ).map( function( n ) { return n.textContent } ).join('').trim() } );
};
// The name of a style in the first column: the label alone, which is its word where the style has no name
const labelOf = function( row ) {
	return findAll( row, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-look-label') !== -1 } )[0].textContent;
};
const styleMarks = function( row ) {
	return findAll( row, function( n ) { return String( n.className ).indexOf('nino-admin-badge') !== -1 } ).map( function( n ) { return n.textContent } );
};
const styleButton = function( w, what, component, look ) {
	return findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-'+ what+ '-section-'+ component+ '-'+ look } )[0];
};
const styleMenu = function( row ) {
	return findAll( row, function( n ) { return n.getAttribute && n.getAttribute('role') === 'menuitem' } );
};
const styleItem = function( row, label ) {
	return styleMenu( row ).find( function( n ) { return n.textContent.trim() === label } );
};
// The buttons that stand in a row, by what they are called: the ids of the ones that have one, the name of the others
const styleActions = function( row ) {
	return findAll( row, function( n ) { return n.tagName === 'BUTTON' && findAll( row, function( m ) { return m.getAttribute && m.getAttribute('role') === 'menuitem' && m === n } ).length === 0 } ).map( function( n ) { return n.id !== '' ? n.id.replace( /^theme-lab-look-/, '' ).replace( /-section-.*$/, '' ) : n.getAttribute('aria-label') } );
};
// Edit on a row opens the editor of the style on its tab Details, which has the label, the ground and the source
const editDialog = function( w, component, look ) {

	fire( styleButton( w, 'edit', component, look ), 'click' );
	findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf( 'theme-lab-editor-section-'+ component+ '-'+ look+ '-' ) === 0 && n.textContent.trim() === T('component/tab/details') } )[0].click();
};
// The details pane of the editor that is open: the label fields and the ground
const detailsOf = function( w ) {

	const shown = function( n ) { for( let at = n; at !== null && at !== undefined; at = at.parentNode ) if( at.hidden === true ) return false; return true };

	return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.part === 'details' && shown( n ) } )[0];
};

{
	// The list of the styles of a group: a table for each component - the name of the component over it where the group has several -, the base style first, then the built-in ones, the theme's own
	// and the ones the templates name that nobody has; what a row says of the style and the buttons it has depend on what the style is
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;

	check( 'the list of a group has a table for each component, with the name of the component over it', boxOf( w, 'section-wrap' ) !== undefined && boxOf( w, 'section-col' ) !== undefined && text( boxOf( w, 'section-wrap' ) ).indexOf( 'Wrap' ) !== -1 && text( boxOf( w, 'section-col' ) ).indexOf( 'Column' ) !== -1 && text( w.mount ).indexOf( T('looks/intro') ) !== -1 );
	check( 'the rows are the base style first, then the built-in styles of the schema, then the theme\'s own: Grundstil, band for the wrap; the base style and the card for the column', styleRows( w, 'section-wrap' ).map( function( row ) { return row.dataset.row } ).join() === 'regular,band' && styleRows( w, 'section-col' ).map( function( row ) { return row.dataset.row } ).join() === 'regular,card' );
	check( 'the base style is called the base style and is the standard where no other style is', labelOf( styleRow( w, 'section-wrap', 'regular' ) ) === T('looks/base') && styleMarks( styleRow( w, 'section-wrap', 'regular' ) ).join() === T('looks/mark/standard') );
	check( 'a built-in style is marked Built in; an own style of the theme says how many templates use it', styleMarks( styleRow( w, 'section-col', 'card' ) ).join() === T('looks/mark/builtin') && styleCells( styleRow( w, 'section-wrap', 'band' ) )[2] === w.h.ui.format( T('looks/used/one'), 1 ) && styleMarks( styleRow( w, 'section-wrap', 'band' ) ).length === 0 );
	check( 'the second column is the slug: the word of the style, in a code element - regular for the base style, card for a built-in one, band for the own style that is called Band - and the first column has the name alone, with no word in it',
		[ [ 'section-wrap', 'regular', T('looks/base') ], [ 'section-col', 'card', 'Card' ], [ 'section-wrap', 'band', 'Band' ] ].every( function( one ) {

			const cells = findAll( styleRow( w, one[0], one[1] ), function( n ) { return n.tagName === 'TD' } );
			const codes = function( cell ) { return findAll( cell, function( n ) { return n.tagName === 'CODE' } ) };

			return labelOf( styleRow( w, one[0], one[1] ) ) === one[2] && codes( cells[0] ).length === 0 && text( cells[0] ).indexOf( one[1] ) === ( one[1] === one[2] ? 0 : -1 ) && codes( cells[1] ).length === 1 && codes( cells[1] )[0].textContent === one[1];
		} ) );
	check( 'the heads of the columns are the style, its slug and its marks, and none of them sorts', ( function() {
		const heads = findAll( boxOf( w, 'section-wrap' ), function( n ) { return n.tagName === 'TH' && n.textContent.trim() !== '' } );
		return heads.map( function( n ) { return n.textContent.trim() } ).join() === T('looks/col/look')+ ','+ T('looks/col/slug')+ ','+ T('looks/col/marks') && heads.every( function( n ) { return findAll( n, function( one ) { return one.tagName === 'BUTTON' } ).length === 0 } );
	} )() );

	// The buttons of a row, by the kind of style
	check( 'the base style that is the standard has Edit alone', styleActions( styleRow( w, 'section-wrap', 'regular' ) ).join() === 'edit' );
	check( 'a built-in style has Edit and the button that makes it the standard - Reset only where the theme has an entry for it', styleActions( styleRow( w, 'section-col', 'card' ) ).join() === 'edit,standard' );
	check( 'an own style has Edit, the menu of more actions, and Delete last: the standard, a copy and the copy to the look pool are in the menu', styleActions( styleRow( w, 'section-wrap', 'band' ) ).join() === 'edit,more,remove'
		&& styleMenu( styleRow( w, 'section-wrap', 'band' ) ).map( function( n ) { return n.textContent.trim() } ).join() === [ T('looks/standard/set'), T('looks/duplicate'), T('looks/pool') ].join() );
	check( 'the buttons are icons with the name of the style in their names: Edit has the pencil and Delete the bin, which is the danger button of the row', styleButton( w, 'edit', 'section-wrap', 'band' ).getAttribute('aria-label') === w.h.ui.format( T('looks/edit/title'), 'band' ) && styleButton( w, 'remove', 'section-wrap', 'band' ).getAttribute('aria-label') === w.h.ui.format( T('looks/remove/of'), 'band' ) && String( styleButton( w, 'remove', 'section-wrap', 'band' ).className ).indexOf('nino-admin-btn-danger') !== -1 );
	check( 'the standard look says what a change of it hits: the calls that name no look and the pages and frames they are in, under the table of its component', text( boxOf( w, 'section-wrap' ) ).indexOf( w.h.ui.format( T('looks/hits'), w.h.ui.format( T('looks/calls'), 3 ), w.h.ui.format( T('looks/places'), 3 ) ) ) !== -1 && model.isDirty() === false );
	check( 'the limit of the component is said beside the button that adds a style: how many of how many', text( boxOf( w, 'section-wrap' ) ).indexOf( w.h.ui.format( T('looks/count'), 1, 8 ) ) !== -1 && text( boxOf( w, 'section-col' ) ).indexOf( w.h.ui.format( T('looks/count'), 0, 8 ) ) !== -1 );
}

{
	// A group of one component has no name over its table
	const one = LOOKS();

	one[0].components.splice( 1, 1 );

	const w = world();

	w.open( STYLES( { looks : one } ), [ 'looks', 'section' ] );
	check( 'a group of one component has no heading over its table: the head of the view says the name', findAll( boxOf( w, 'section-wrap' ), function( n ) { return n.tagName === 'H5' } ).length === 0 && styleRows( w, 'section-wrap' ).length === 2 );
}

{
	// As the standard: the draft has the part.json with the standard of the component; taking the base style as the standard takes it away; a click on a row opens the editor
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;

	fire( styleItem( styleRow( w, 'section-wrap', 'band' ), T('looks/standard/set') ), 'click' );

	const part = JSON.parse( model.state.files['parts/section/part.json'] ?? 'null' );

	check( 'Make default on an own style puts it in the draft as the part.json of its group - the tokens and the looks of the working theme are in it, and standard is the component\'s word - and the draft is dirty', part !== null && part.standard !== undefined && part.standard['section-wrap'] === 'band' && part.tokens['section-title.size'] === '120%' && part.looks['section-wrap'].band !== undefined && model.isDirty() === true );
	check( '...the table says so: the style is the standard, the base style is not and offers the button, and the style has no button for it in its menu', styleMarks( styleRow( w, 'section-wrap', 'band' ) ).join() === T('looks/mark/standard') && styleMarks( styleRow( w, 'section-wrap', 'regular' ) ).length === 0 && styleActions( styleRow( w, 'section-wrap', 'regular' ) ).join() === 'edit,standard'
		&& styleItem( styleRow( w, 'section-wrap', 'band' ), T('looks/standard/set') ) === undefined );

	fire( styleButton( w, 'standard', 'section-wrap', 'regular' ), 'click' );
	check( 'Make default on the base style takes the standard away: the part is the working theme\'s and nothing is in the draft', model.state.files['parts/section/part.json'] === undefined && model.isDirty() === false && styleMarks( styleRow( w, 'section-wrap', 'regular' ) ).join() === T('looks/mark/standard') );

	// A built-in style as the standard
	fire( styleButton( w, 'standard', 'section-col', 'card' ), 'click' );
	check( 'Make default on a built-in style puts its word in the draft as the standard of its component', JSON.parse( model.state.files['parts/section/part.json'] ?? 'null' ).standard['section-col'] === 'card' && styleMarks( styleRow( w, 'section-col', 'card' ) ).join() === T('looks/mark/standard')+ ','+ T('looks/mark/builtin') );
	fire( styleButton( w, 'standard', 'section-col', 'regular' ), 'click' );
	check( '...and the base style takes it back', model.state.files['parts/section/part.json'] === undefined && model.isDirty() === false );

	// The standard is a word that no style has: the base style is the standard, as the page draws it
	const stray = LOOKS();

	stray[0].components[0].standard = 'ghost';

	const x = world();

	x.open( STYLES( { looks : stray } ), [ 'looks', 'section' ] );
	check( 'a standard that names no style of the component leaves the base style the standard, as the page draws it', styleMarks( styleRow( x, 'section-wrap', 'regular' ) ).join() === T('looks/mark/standard') );

	// A press on the row is Edit
	const y = world();

	y.open( STYLES(), [ 'looks', 'section' ] );
	fire( styleRow( y, 'section-wrap', 'band' ), 'click' );
	check( 'a press on a row opens the editor of the style: the address is #theme-lab/looks/section/section-wrap/band', y.h.router.current().parts.join() === 'looks,section,section-wrap,band' );
}

{
	// A style is added: the word, the label in each language, empty or as a copy; no ground and no css in the dialog. The style is in the draft, and its editor opens
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;
	const create = findAll( boxOf( w, 'section-wrap' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') } )[0];

	fire( create, 'click' );

	let fields = fieldsOf( w.dialog() );
	const choice = function( dialog ) { return findAll( dialog, function( n ) { return n.tagName === 'SELECT' } )[0] };

	check( 'Add style opens a dialog with the word and the label in each language of the site - and no ground and no css, which are the editor\'s', w.dialog() !== null && fields.inputs.length === 3 && fields.css === undefined && text( w.dialog() ).indexOf( T('looks/word') ) !== -1 && findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' } ).length === 1 );
	check( '...and the choice what it starts from: empty first, then a copy of each style of the theme with its label and word; a component with no style of the theme has no such choice', choice( w.dialog() ) !== undefined && choice( w.dialog() ).value === ''
		&& findAll( choice( w.dialog() ), function( n ) { return n.tagName === 'OPTION' } ).map( function( o ) { return o.textContent } ).join() === T('looks/from/empty')+ ','+ w.h.ui.format( T('looks/from/copy'), 'Band', 'band' ) );

	const send = function( word, en, de ) {

		fields = fieldsOf( w.dialog() );
		typeInto( fields.inputs[0], word );
		typeInto( fields.inputs[1], en );
		typeInto( fields.inputs[2], de );
		w.press( T('looks/create/submit') );
	};

	send( 'regular', 'Regular', 'Regulaer' );
	check( 'regular is refused at the word, with the sentence of the lab', text( w.dialog() ).indexOf( T('looks/error/regular') ) !== -1 );
	send( 'Bad Word', 'Bad', 'Schlecht' );
	check( 'a word that is none is refused at the word', text( w.dialog() ).indexOf( w.h.ui.format( T('looks/error/word'), 40 ) ) !== -1 );
	send( 'band', 'Band', 'Band' );
	check( 'a word the component has made already is refused at the word', text( w.dialog() ).indexOf( w.h.ui.format( T('looks/error/exists'), 'band' ) ) !== -1 );
	send( 'ridge', 'x'.repeat( 201 ), 'Grat' );
	check( 'a label of more than 200 bytes is refused at the label', text( w.dialog() ).indexOf( w.h.ui.format( T('looks/error/label'), 200 ) ) !== -1 && model.isDirty() === false );

	send( 'ridge', 'Ridge', 'Grat' );

	const part = JSON.parse( model.state.files['parts/section/part.json'] ?? 'null' );

	check( 'an empty style is in the draft: its entry in the part.json has its label in each language and nothing else - no source, no ground, no tokens - and no file of css; the css is not asked of the rule', w.dialog() === null && part !== null && JSON.stringify( part.looks['section-wrap'].ridge ) === JSON.stringify( { label : { en_US : 'Ridge', de_DE : 'Grat' } } ) && Object.keys( model.state.files ).join() === 'parts/section/part.json' && none( w, 'theme-lab/css' ) && model.isDirty() === true );
	check( '...the table has it as an own style, and its editor is open: the address is #theme-lab/looks/section/section-wrap/ridge', styleRow( w, 'section-wrap', 'ridge' ) !== undefined && w.h.router.current().parts.join() === 'looks,section,section-wrap,ridge' );
	check( '...and the preview shows it: the next request has it as the standard of its component, which the draft has not', ( function() {
		w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
		w.rest();

		const request = w.requests.filter( function( r ) { return r.action === 'theme-lab/preview' } ).pop();

		return request !== undefined && JSON.parse( request.payload.files['parts/section/part.json'] ).standard['section-wrap'] === 'ridge';
	} )() && JSON.parse( model.state.files['parts/section/part.json'] ).standard === undefined );
}

{
	// A copy: the tokens, the ground and the css of the style it copies, the css with its class under the new word, longer words untouched; no source
	const looks = LOOKS();
	const held = JSON.parse( looks[0].part );
	const css = '.section-wrap--look-band { gap: 0; }\n.section-wrap--look-band-wide { gap: 1px; }\n.section-wrap--look-bands { gap: 2px; }\n';

	held.looks['section-wrap'].band.tokens = { 'section-wrap.space' : '4rem' };
	held.looks['section-wrap'].band.ground = 'dark';
	looks[0].part = JSON.stringify( held );
	looks[0].components[0].own[0].css = css;
	looks[0].components[0].own[0].ground = 'dark';
	looks[0].components[0].own[0].tokens = { 'section-wrap.space' : '4rem' };
	looks[0].components[0].own[0].source = true;

	const tokened = TOKENS();

	tokened.find( function( one ) { return one.group === 'section' } ).part = looks[0].part;

	const w = world();

	w.open( STYLES( { looks : looks, tokens : tokened } ), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;

	fire( findAll( boxOf( w, 'section-wrap' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') } )[0], 'click' );

	const fields = fieldsOf( w.dialog() );

	typeInto( fields.inputs[0], 'ridge' );
	typeInto( fields.inputs[1], 'Ridge' );
	typeInto( fields.inputs[2], 'Grat' );
	findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' } )[0].value = 'band';
	fire( findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' } )[0], 'change' );
	w.press( T('looks/create/submit') );

	const part = JSON.parse( model.state.files['parts/section/part.json'] ?? 'null' );

	check( 'a copy of a style has its own label, the ground and the tokens of the style it copies, and no source: it is the theme\'s own', part !== null && JSON.stringify( part.looks['section-wrap'].ridge ) === JSON.stringify( { label : { en_US : 'Ridge', de_DE : 'Grat' }, ground : 'dark', tokens : { 'section-wrap.space' : '4rem' } } ) );
	check( '...and its css is the file of the new style, with --look-band the class of the new word - not in --look-band-wide and --look-bands - and the original is not touched', model.state.files['parts/section/looks/section-wrap.ridge.css'] === '.section-wrap--look-ridge { gap: 0; }\n.section-wrap--look-band-wide { gap: 1px; }\n.section-wrap--look-bands { gap: 2px; }\n' && model.state.files['parts/section/looks/section-wrap.band.css'] === undefined );
	check( '...the entry the copy came from keeps its source and its tokens in the draft', JSON.parse( model.state.files['parts/section/part.json'] ).looks['section-wrap'].band.tokens['section-wrap.space'] === '4rem' );
}

{
	// Duplicate: the same dialog, with the style it copies chosen, a word that is free - the word with the first number after it - and the label as it is
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;

	fire( styleItem( styleRow( w, 'section-wrap', 'band' ), T('looks/duplicate') ), 'click' );

	const fields = fieldsOf( w.dialog() );

	check( 'Duplicate opens the dialog that adds a style, with the word band-2, the label of the style in each language, and the style as what it starts from', w.dialog() !== null && fields.inputs[0].value === 'band-2' && fields.inputs[1].value === 'Band' && fields.inputs[2].value === 'Band' && findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' } )[0].value === 'band' );
	w.press( T('looks/create/submit') );
	check( '...and sends nothing to the server: the copy is in the draft with its css, and the editor of the copy is open', none( w, 'theme-lab/css' ) && JSON.parse( model.state.files['parts/section/part.json'] ).looks['section-wrap']['band-2'] !== undefined && model.state.files['parts/section/looks/section-wrap.band-2.css'] === '.section-wrap--look-band-2 { gap: 0; }\n' && w.h.router.current().parts.join() === 'looks,section,section-wrap,band-2' );

	// The word that is free is the next one, and none where the word would be too long
	const looks = LOOKS();

	looks[0].components[0].own.push( { look : 'band-2', label : 'Two', text : 'Two', css : '', source : false, colours : false } );
	looks[0].components[0].own.push( { look : 'x'.repeat( 39 ), label : 'Long', text : 'Long', css : '', source : false, colours : false } );

	const x = world();

	x.open( STYLES( { looks : looks } ), [ 'looks', 'section' ] );
	fire( styleItem( styleRow( x, 'section-wrap', 'band' ), T('looks/duplicate') ), 'click' );
	check( 'the word offered is the first that the component does not have: band-3 where band-2 is there', fieldsOf( x.dialog() ).inputs[0].value === 'band-3' );
	x.press( CANCEL );
	fire( styleItem( styleRow( x, 'section-wrap', 'x'.repeat( 39 ) ), T('looks/duplicate') ), 'click' );
	check( '...and none where the word and the number would be longer than a word is allowed to be', fieldsOf( x.dialog() ).inputs[0].value === '' );
}

{
	// Eight own styles are the most a theme has for a component: Add is off and says why, and so does Duplicate where it is pressed
	const looks = LOOKS();

	for( let n = 0; n < 7; n++ )
		looks[0].components[0].own.push( { look : 'more-'+ n, label : 'More', text : 'More', css : '', source : false, colours : false } );

	const w = world();

	w.open( STYLES( { looks : looks } ), [ 'looks', 'section' ] );

	const create = findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') && String( n.id ).indexOf('theme-lab-look-create-section-') === 0 } );

	check( 'a component with eight own styles has Add style off, with the limit in its title and the count beside it; the other component has it on', create[0].disabled === true && create[0].title === w.h.ui.format( T('looks/limit'), 8 ) && create[1].disabled !== true && text( boxOf( w, 'section-wrap' ) ).indexOf( w.h.ui.format( T('looks/count'), 8, 8 ) ) !== -1 );
	fire( styleItem( styleRow( w, 'section-wrap', 'band' ), T('looks/duplicate') ), 'click' );
	check( 'Duplicate at the limit opens no dialog and says why', w.dialog() === null );
}

{
	// Make default by its button redraws the list - and twice where the draft starts or ends with it: the focus is on the row of the style once all of it is drawn
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );

	const inRow = function( look ) {
		const row = styleRow( w, 'section-col', look );
		const active = w.h.doc.activeElement;

		return row !== undefined && active !== null && ( active === row || findAll( row, function( n ) { return n === active } ).length === 1 );
	};

	fire( styleButton( w, 'standard', 'section-col', 'card' ), 'click' );
	check( 'a Make default that starts the draft leaves the focus on the row of the style', w.h.admin['theme-lab'].model.isDirty() === true && inRow('card') );
	fire( styleButton( w, 'standard', 'section-col', 'regular' ), 'click' );
	check( '...and one that ends the draft leaves it on the row of the style as well', w.h.admin['theme-lab'].model.isDirty() === false && inRow('regular') );
}

{
	// Every way into the dialog that adds a style meets the limit: the button, a missing style made by its button or by its row, a copy - none opens the dialog or puts a ninth style in the draft
	const looks = LOOKS();

	for( let n = 0; n < 7; n++ )
		looks[0].components[0].own.push( { look : 'more-'+ n, label : 'More', text : 'More', css : '', source : false, colours : false } );

	const uses = { known : true, looks : { 'section-wrap' : { band : NAMED( 1, [ 'page-home' ] ), ghost : NAMED( 2, [ 'page-a', 'page-b' ] ) } }, bare : {} };
	const w = world();
	const told = [];

	w.open( STYLES( { looks : looks, uses : uses } ), [ 'looks', 'section' ] );
	w.h.ui.say = function( words ) { told.push( words ) };

	const limit = w.h.ui.format( T('looks/limit'), 8 );

	check( 'Create on a missing style at the limit is off, with the limit at the button', styleButton( w, 'make', 'section-wrap', 'ghost' ).disabled === true && styleButton( w, 'make', 'section-wrap', 'ghost' ).title === limit );
	fire( styleRow( w, 'section-wrap', 'ghost' ), 'click' );
	check( 'a press on the row of a missing style at the limit opens no dialog and says the limit', w.dialog() === null && told.join() === limit );
	fire( styleItem( styleRow( w, 'section-wrap', 'band' ), T('looks/duplicate') ), 'click' );
	check( 'Duplicate at the limit opens no dialog and says the limit as well', w.dialog() === null && told.join() === [ limit, limit ].join() );
	check( '...and the draft has no ninth style', w.h.admin['theme-lab'].model.isDirty() === false );
}

{
	// A style the pages name that neither the component nor the theme has is a row of its own, with how many templates use it and which, and Create, which opens the dialog with its word
	const w = world();
	const one = { known : true, looks : { 'section-wrap' : { band : NAMED( 1, [ 'page-home' ] ), ghost : NAMED( 2, [ 'page-a', 'page-b' ] ), regular : NAMED( 4, [ 'page-r' ] ) }, 'section-col' : { solo : NAMED( 1, [ 'page-c' ] ) } }, bare : { 'section-wrap' : { pages : 1, frames : 0, last : 0, calls : 1, templates : [ 'page-home' ], more : 0 } } };

	w.open( STYLES( { uses : one } ), [ 'looks', 'section' ] );

	const said = text( w.mount );

	check( 'one call in one template is said in the singular, and the templates that name a style that is none are counted in the standard style\'s hits: two of the wrap, one of the column',
		said.indexOf( w.h.ui.format( T('looks/hits'), w.h.ui.format( T('looks/calls/one'), 1 ), w.h.ui.format( T('looks/places/one'), 1 ) ) ) !== -1 && said.indexOf( w.h.ui.format( T('looks/hits/missing'), 2 ) ) !== -1 && said.indexOf( w.h.ui.format( T('looks/hits/missing/one'), 1 ) ) !== -1 );
	check( 'the missing styles are rows after the others: ghost for the wrap, solo for the column - and regular is no such style, band is the theme\'s', styleRows( w, 'section-wrap' ).map( function( row ) { return row.dataset.row } ).join() === 'regular,band,ghost' && styleRows( w, 'section-col' ).map( function( row ) { return row.dataset.row } ).join() === 'regular,card,solo' );
	check( '...a missing style is marked missing with how many templates use it, and says which', styleMarks( styleRow( w, 'section-wrap', 'ghost' ) ).join() === w.h.ui.format( T('looks/mark/missing'), 2 ) && text( styleRow( w, 'section-wrap', 'ghost' ) ).indexOf( 'page-a, page-b' ) !== -1 && styleMarks( styleRow( w, 'section-col', 'solo' ) ).join() === w.h.ui.format( T('looks/mark/missing/one'), 1 ) );
	check( '...its slug is its word, as it is its name where it has none: ghost in both columns', labelOf( styleRow( w, 'section-wrap', 'ghost' ) ) === 'ghost' && findAll( styleRow( w, 'section-wrap', 'ghost' ), function( n ) { return n.tagName === 'CODE' } ).map( function( n ) { return n.textContent } ).join() === 'ghost' );
	check( '...and has one button, Create, and no edit', styleActions( styleRow( w, 'section-wrap', 'ghost' ) ).join() === 'make' && styleButton( w, 'edit', 'section-wrap', 'ghost' ) === undefined );
	check( '...which is the plus icon button with the name Create look ghost, as Add is in a row', String( styleButton( w, 'make', 'section-wrap', 'ghost' ).className ).indexOf('nino-admin-btn-icon') !== -1 && styleButton( w, 'make', 'section-wrap', 'ghost' ).getAttribute('aria-label') === w.h.ui.format( T('looks/make/of'), 'ghost' ) );
	fire( styleButton( w, 'make', 'section-wrap', 'ghost' ), 'click' );
	check( 'Create opens the dialog that adds a style with the word of the missing one', w.dialog() !== null && fieldsOf( w.dialog() ).inputs[0].value === 'ghost' );
	w.press( CANCEL );
	fire( styleRow( w, 'section-wrap', 'ghost' ), 'click' );
	check( 'a press on the row of a missing style is Create as well', w.dialog() !== null && fieldsOf( w.dialog() ).inputs[0].value === 'ghost' );

	const unknown = world();

	unknown.open( STYLES( { uses : { known : false, looks : { 'section-wrap' : { ghost : NAMED( 2, [ 'page-a' ] ) } }, bare : {} } } ), [ 'looks', 'section' ] );
	check( 'where nobody answers nothing is said of what pages name that is none: no such row', styleRow( unknown, 'section-wrap', 'ghost' ) === undefined );
}

{
	// The editor of a style: the address names it and its tab; the base style has the tokens and the css of its group, another style the details besides, with the label, the ground and the source
	const w = world();

	w.open( STYLES(), [ 'looks', 'section', 'section-wrap', 'band' ] );

	const model = w.h.admin['theme-lab'].model;
	const tabs = function( one, group ) { return findAll( one.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf( 'theme-lab-editor-'+ group+ '-' ) === 0 } ) };
	const bar = function( one ) { return findAll( one.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } )[0] };

	check( 'the address of the editor of a style opens it: the address stays, the tabs are Tokens, CSS and Details', w.h.router.current().parts.join() === 'looks,section,section-wrap,band' && tabs( w, 'section-section-wrap-band' ).map( function( n ) { return n.textContent.trim() } ).join() === [ T('component/tab/tokens'), T('component/tab/css'), T('component/tab/details') ].join() );
	check( 'the context bar of the editor is Back to the group, the component with the style, and the key of the group', text( bar( w ) ).indexOf( 'Section' ) !== -1 && text( bar( w ) ).indexOf( 'Wrap · Band' ) !== -1 && text( bar( w ) ).indexOf( 'section' ) !== -1 );
	check( 'the list of the group is not in view: its level is the editor\'s', ( function() {
		const view = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.group === 'section' && String( n.className ).indexOf('theme-lab-component-view') !== -1 } )[0];
		return findAll( view, function( n ) { return String( n.className ) === 'theme-lab-looks-view' } )[0].hidden === true && findAll( view, function( n ) { return String( n.className ) === 'theme-lab-look-editor' } )[0].hidden !== true;
	} )() );

	tabs( w, 'section-section-wrap-band' )[1].click();
	check( 'a tab of the editor is in the address, unless it is the first: #theme-lab/looks/section/section-wrap/band/css', w.h.router.current().parts.join() === 'looks,section,section-wrap,band,css' );
	tabs( w, 'section-section-wrap-band' )[0].click();
	check( '...and the first tab leaves it out', w.h.router.current().parts.join() === 'looks,section,section-wrap,band' );

	// The details: the label in each language, written into the draft where it is typed
	tabs( w, 'section-section-wrap-band' )[2].click();

	const labelEn = findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.dataset !== undefined && String( n.dataset.key ).indexOf( 'theme-lab-look-label-section-section-wrap-band' ) === 0 && n.dataset.locale === 'en_US' } )[0] ?? findAll( w.mount, function( n ) { return n.tagName === 'INPUT' && n.dataset !== undefined && String( n.dataset.key ).indexOf( 'theme-lab-look-label-section-section-wrap-band' ) === 0 } )[0];

	check( 'the tab Details has the label field of the style and no dialog opens', labelEn !== undefined && w.dialog() === null );
	typeInto( labelEn, 'Band, edited' );

	const edited = JSON.parse( model.state.files['parts/section/part.json'] );

	check( 'what is edited is in the draft: the label of the style, and no css file where the css is the working theme\'s', Object.values( edited.looks['section-wrap'].band.label ).indexOf( 'Band, edited' ) !== -1 && model.state.files['parts/section/looks/section-wrap.band.css'] === undefined );

	// The base style: no details, the tabs of its group
	const base = world();

	base.open( STYLES(), [ 'looks', 'section', 'section-wrap', 'regular', 'css' ] );
	check( 'the editor of the base style has the tokens and the css and no details; the address names the tab css and it is the one that is open', base.h.router.current().parts.join() === 'looks,section,section-wrap,regular,css' && tabs( base, 'section-section-wrap-regular' ).map( function( n ) { return n.textContent.trim() } ).join() === [ T('component/tab/tokens'), T('component/tab/css') ].join() && tabs( base, 'section-section-wrap-regular' )[1].getAttribute('aria-selected') === 'true' && text( bar( base ) ).indexOf( 'Wrap · '+ T('looks/base') ) !== -1 );

	// A built-in style the theme has no entry for: the details say what to do
	const card = world();

	card.open( STYLES(), [ 'looks', 'section', 'section-col', 'card' ] );
	check( 'the editor of a built-in style the theme has no entry for says that, and has no fields of the details', text( findAll( card.mount, function( n ) { return n.dataset !== undefined && n.dataset.part === 'details' } )[0] ).indexOf( card.h.ui.format( T('looks/editor/none'), 'card' ) ) !== -1 && findAll( card.mount, function( n ) { return /^theme-lab-look-dialog-/.test( n.id ) } ).length === 0 );

	// An address that names a style that is none is the list
	const gone = world();

	gone.open( STYLES(), [ 'looks', 'section', 'section-wrap', 'nothing' ] );
	check( 'the address of a style the component does not have is the list of the styles of its group', gone.h.router.current().parts.join() === 'looks,section' );

	// Back: the list, with the focus on the row of the style that was left
	const back = findAll( bar( w ), function( n ) { return n.tagName === 'A' } )[0];

	back.click();
	check( 'Back leaves the editor: the address is that of the group and the focus is on the row of the style that was left', w.h.router.current().parts.join() === 'looks,section' && w.h.doc.activeElement === styleRow( w, 'section-wrap', 'band' ) );
}

{
	// The editor of a style and the editor of the base style of the same component: each field writes into its own level of the part.json, the hint of an empty field names the base style,
	// the css of a style says what it sets under the class of the style, the preview shows the style as the standard of its component
	const loud = function() {

		const spoken = LOOKS_TITLE();
		const held = JSON.parse( spoken[0].part );

		held.looks['section-title'] = { loud : { label : { en_US : 'Loud' } } };
		spoken[0].part = JSON.stringify( held );
		spoken[0].components[0].own.push( { look : 'loud', label : { en_US : 'Loud' }, text : 'Loud', ground : '', tokens : [], css : '.section-title--look-loud { --section-title-size: 2rem; }\n', source : false, colours : false } );

		return spoken;
	};
	const key = function( look, token ) { return 'section/section-title.'+ look+ '/section-title.'+ token };
	const fieldOf = function( w, look, token ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key( look, token ) } )[0] };
	const partOf = function( w ) { return JSON.parse( w.h.admin['theme-lab'].model.state.files['parts/section/part.json'] ?? 'null' ) };
	// What the field says it measures: the first measure in the nearest box around the input that has one
	const measureOfField = function( w, look, token ) {

		for( let at = fieldOf( w, look, token ).parentNode; at !== null && at !== undefined; at = at.parentNode ) {

			const found = findAll( at, function( n ) { return n.className !== undefined && String( n.className ).indexOf('theme-lab-measure') !== -1 } );

			if( found.length > 0 )
				return found.map( function( n ) { return n.textContent } );
		}

		return [];
	};

	// The address names the style and its tab
	const at = world();

	at.open( STYLES( { looks : loud() } ), [ 'looks', 'section', 'section-title', 'loud', 'details' ] );
	check( 'the address of a style with its tab opens the editor on that tab and keeps the address', at.h.router.current().parts.join() === 'looks,section,section-title,loud,details' && findAll( at.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf( 'theme-lab-editor-section-section-title-loud-' ) === 0 } ).map( function( n ) { return n.getAttribute('aria-selected') } ).join() === 'false,false,true' );

	// A field of the style writes the entry of the style, and only it
	const w = world();

	w.open( STYLES( { looks : loud() } ), [ 'looks', 'section', 'section-title', 'loud' ] );
	check( 'the editor of a style has the one box of the tokens of its component: the field of each token carries the style in its id', fieldOf( w, 'loud', 'size' ) !== undefined && fieldOf( w, 'regular', 'size' ) === undefined );
	check( 'a field of the style that has no value says the base style: the hint names the value of the base style in the part', fieldOf( w, 'loud', 'size' ).placeholder === w.h.ui.format( T('token/default/ground'), '120%' ) && fieldOf( w, 'loud', 'tracking' ).placeholder === w.h.ui.format( T('token/default/ground'), '0em' ) );
	typeInto( fieldOf( w, 'loud', 'size' ), '150%' );

	const first = partOf( w );

	check( 'a value typed in a field of a style is the tokens of its entry in the part.json, and the tokens of the part are as they were', first !== null && first.looks['section-title']?.loud?.tokens?.['section-title.size'] === '150%' && first.tokens['section-title.size'] === '120%' && Object.keys( first.tokens ).join() === 'section-title.size' );

	// The editor of the base style: its field writes the tokens of the part and no style
	const b = world();

	b.open( STYLES( { looks : loud() } ), [ 'looks', 'section', 'section-title', 'regular' ] );
	check( 'the field of the base style shows the value of the part and has no hint of a base', fieldOf( b, 'regular', 'size' ).value === '120%' && fieldOf( b, 'regular', 'tracking' ).placeholder.indexOf( T('token/default/ground').split('%s')[0] ) === -1 );
	typeInto( fieldOf( b, 'regular', 'tracking' ), '0.2em' );

	const second = partOf( b );

	check( 'a value typed in a field of the base style is in the tokens of the part and in no style: the entry of the style has none', second.tokens['section-title.tracking'] === '0.2em' && JSON.stringify( second.looks ).indexOf( 'section-title.tracking' ) === -1 && JSON.stringify( second.looks ).indexOf( '"tokens"' ) === -1 );

	// A value of the base style is what the empty fields of a style follow
	check( '...and a style whose field is empty has the new value of the base style in its hint', ( function() {
		b.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', 'loud' ] );
		b.h.admin['theme-lab'].showCurrent();
		return fieldOf( b, 'loud', 'tracking' ).placeholder === b.h.ui.format( T('token/default/ground'), '0.2em' );
	} )() );

	// The css of a style that sets a token at its own class: the field of the style says so, and the field of the base style does not
	const c = world();

	c.open( STYLES( { looks : loud() } ), [ 'looks', 'section', 'section-title', 'loud' ] );
	check( 'the css of a style that sets a token at the class of the style is said in the field of that style: set by the CSS', measureOfField( c, 'loud', 'size' )[0] === T('token/css') );
	c.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', 'regular' ] );
	c.h.admin['theme-lab'].showCurrent();
	check( '...and the field of the base style does not say it for what a style sets', measureOfField( c, 'regular', 'size' ).indexOf( T('token/css') ) === -1 );

	// The preview shows the style as the standard of its component, in the request only, and drops it where the editor is left
	const v = world();

	v.open( STYLES( { looks : loud() } ), [ 'looks', 'section' ] );
	v.rest();
	v.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const standardOf = function() {
		v.rest();

		const request = v.requests.filter( function( r ) { return r.action === 'theme-lab/preview' } ).pop();
		const files = request === undefined ? null : request.payload.files;

		if( request !== undefined )
			v.reply( 'theme-lab/preview', 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

		return files === null || files['parts/section/part.json'] === undefined ? null : JSON.parse( files['parts/section/part.json'] ).standard ?? null;
	};

	v.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', 'loud' ] );
	v.h.admin['theme-lab'].showCurrent();
	check( 'the editor of a style asks the preview for its page with the style as the standard of its component', ( standardOf() ?? {} )['section-title'] === 'loud' );
	check( '...and no file of the draft carries it', Object.keys( v.h.admin['theme-lab'].model.state.files ).length === 0 );
	v.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	v.h.admin['theme-lab'].showCurrent();
	check( '...and the next request of the preview has no standard once the editor is left', standardOf() === null );

	// The css of a built-in style: typing makes its entry, labelled as the schema labels it, with the css in the file of the style
	const k = world();

	k.open( STYLES( { looks : LOOKS_TITLE(), partList : [ { group : 'section', exists : true, label : 'Section', contract : 'basis@^1.0', source : null, css : '', applies : true, why : '', have : '', dropped : [], looks : [], editable : true } ] } ), [ 'looks', 'section', 'section-title', 'card', 'css' ] );

	const area = findAll( k.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'look-css-section-section-title-card' } )[0];

	check( 'the editor of a built-in style that the theme has no entry for has an empty css field', area !== undefined && area.value === '' && partOf( k ) === null );
	typeInto( area, '.section-title--look-card { letter-spacing: 0; }\n' );
	k.rest();
	k.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'the css typed for a built-in style makes its entry - the label is the one of the schema - and the file of the style', ( function() {
		const part = partOf( k );
		return part !== null && part.looks['section-title'].card !== undefined && part.looks['section-title'].card.label !== undefined && k.h.admin['theme-lab'].model.state.files['parts/section/looks/section-title.card.css'] === '.section-title--look-card { letter-spacing: 0; }\n';
	} )() );

	// Two editors of one component: no id is in the page twice
	const d = world();

	d.open( STYLES( { looks : loud() } ), [ 'looks', 'section', 'section-title', 'loud' ] );
	[ 'regular', 'card', 'loud' ].forEach( function( look ) {
		d.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', look ] );
		d.h.admin['theme-lab'].showCurrent();
	} );

	const ids = findAll( d.mount, function( n ) { return typeof n.id === 'string' && n.id !== '' } ).map( function( n ) { return n.id } );
	const keys = findAll( d.mount, function( n ) { return n.dataset !== undefined && typeof n.dataset.key === 'string' && n.dataset.key.indexOf( 'section/' ) === 0 } ).map( function( n ) { return n.dataset.key } );

	check( 'three editors held for the styles of one component have no id twice, and no field of the tokens twice', ids.length === new Set( ids ).size && keys.length === new Set( keys ).size && keys.indexOf( key( 'loud', 'size' ) ) !== -1 && keys.indexOf( key( 'card', 'size' ) ) !== -1 && keys.indexOf( key( 'regular', 'size' ) ) !== -1 );
}

{
	// The editor of a style, second round: the step of a style starts from what it takes over, the hints follow the base style, the css sentences are taken off, the counts are those of the component, the measures
	// are taken at the right elements, the cleaning up of an entry, Save, Discard, the details that follow the entry, and the head with the label
	const spoken = function() {

		const looks = LOOKS_TITLE();
		const held = JSON.parse( looks[0].part );

		held.looks['section-title'] = { loud : { label : { en_US : 'Loud' } } };
		looks[0].part = JSON.stringify( held );
		looks[0].components[0].own.push( { look : 'loud', label : { en_US : 'Loud' }, text : 'Loud', ground : '', tokens : [], css : '.section-title--look-loud { gap: 0; }\n', source : false, colours : false } );

		return looks;
	};
	const partList = [ { group : 'section', exists : true, label : 'Section', contract : 'basis@^1.0', source : null, css : '', applies : true, why : '', have : '', dropped : [], looks : [], editable : true } ];
	const key = function( look, token ) { return 'section/section-title.'+ look+ '/section-title.'+ token };
	const fieldOf = function( w, look, token ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key( look, token ) } )[0] };
	const partOf = function( w ) { return JSON.parse( w.h.admin['theme-lab'].model.state.files['parts/section/part.json'] ?? 'null' ) };
	const goTo = function( w, look, tab ) { w.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', look ].concat( tab === undefined ? [] : [ tab ] ) ); w.h.admin['theme-lab'].showCurrent() };
	const cssField = function( w, look ) { return findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'look-css-section-section-title-'+ look } )[0] };
	const holderOf = function( input ) { let at = input; while( at !== null && String( at.className ).indexOf('theme-lab-token ') === -1 ) at = at.parentNode; return at };

	// The step of a style starts from the value it takes over from the base style: + makes it bigger
	const s1 = world();

	s1.open( STYLES( { looks : spoken() } ), [ 'looks', 'section', 'section-title', 'loud' ] );

	const plus = findAll( holderOf( fieldOf( s1, 'loud', 'size' ) ), function( n ) { return n.tagName === 'BUTTON' && n.textContent === '+' } )[0];

	fire( plus, 'click' );
	check( 'a press of + in a style whose field is empty starts from the value of the base style: 120% is 125%, and the base style stays as it is', partOf( s1 ).looks['section-title'].loud.tokens['section-title.size'] === '125%' && partOf( s1 ).tokens['section-title.size'] === '120%' );

	// The hints follow the base style where it changes while the editor of the style is held
	const s2 = world();

	s2.open( STYLES( { looks : spoken() } ), [ 'looks', 'section', 'section-title', 'loud' ] );
	goTo( s2, 'regular' );
	typeInto( fieldOf( s2, 'regular', 'size' ), '130%' );
	fieldOf( s2, 'regular', 'transform' ).value = 'uppercase';
	fire( fieldOf( s2, 'regular', 'transform' ), 'change' );
	goTo( s2, 'loud' );

	const emptyChoice = function( w, look ) { return findAll( fieldOf( w, look, 'transform' ), function( n ) { return n.tagName === 'OPTION' && n.value === '' } )[0] };

	check( 'a style that is held says the new value of the base style in the hint of an empty field', fieldOf( s2, 'loud', 'size' ).placeholder === s2.h.ui.format( T('token/default/ground'), '130%' ) );
	check( 'the choice of a style has the empty choice that names the base style, and it follows the base style: Capitals where the base style has them', emptyChoice( s2, 'loud' ) !== undefined && emptyChoice( s2, 'loud' ).textContent === s2.h.ui.format( T('token/default/ground'), 'Capitals' ) );
	// A style that has a value keeps the empty choice, with which the value is taken back
	const s2b = world();
	const valued = spoken();
	const valuedPart = JSON.parse( valued[0].part );

	valuedPart.looks['section-title'].loud.tokens = { 'section-title.transform' : 'uppercase' };
	valued[0].part = JSON.stringify( valuedPart );
	valued[0].components[0].own[0].tokens = { 'section-title.transform' : 'uppercase' };

	const valuedTokens = TOKENS();

	valuedTokens.find( function( one ) { return one.group === 'section' } ).part = valued[0].part;
	s2b.open( STYLES( { looks : valued, tokens : valuedTokens } ), [ 'looks', 'section', 'section-title', 'loud' ] );
	check( 'the choice of a style that has a value has the empty choice as well: it names the base style, and the value is the style\'s', fieldOf( s2b, 'loud', 'transform' ).value === 'uppercase' && emptyChoice( s2b, 'loud' ) !== undefined && emptyChoice( s2b, 'loud' ).textContent === s2b.h.ui.format( T('token/default/ground'), 'As written' ) );
	s2.h.admin['theme-lab'].model.discard();
	check( 'the hints say the base style as the working theme has it once the draft is given up', fieldOf( s2, 'loud', 'size' ).placeholder === s2.h.ui.format( T('token/default/ground'), '120%' ) && emptyChoice( s2, 'loud' ).textContent === s2.h.ui.format( T('token/default/ground'), 'As written' ) );

	// What the css rule said at a field is taken off where the css is taken
	const s3 = world();

	s3.open( STYLES( { looks : spoken(), partList : partList } ), [ 'looks', 'section', 'section-title', 'loud', 'css' ] );
	s3.rest();

	const sentences = function( w ) { return findAll( w.mount, function( n ) { return String( n.className ).indexOf('nino-admin-field-error') !== -1 } ).map( function( n ) { return n.textContent } ) };

	typeInto( cssField( s3, 'loud' ), '.section-title--look-loud { background: url(x.png); }\n' );
	s3.rest();
	s3.reply( 'theme-lab/css', 200, { findings : [ { code : '', params : [], line : null, text : 'No url().' } ] } );
	check( 'a css the rule refuses is said at the field of the style, once', sentences( s3 ).length === 1 );
	typeInto( cssField( s3, 'loud' ), '.section-title--look-loud { gap: 1rem; }\n' );
	s3.rest();
	s3.reply( 'theme-lab/css', 200, { findings : [] } );
	check( '...and no sentence is left at the field once the css is taken: it is in the draft and Save is not blocked', sentences( s3 ).length === 0 && s3.h.admin['theme-lab'].model.state.files['parts/section/looks/section-title.loud.css'] === '.section-title--look-loud { gap: 1rem; }\n' && text( s3.mount ).indexOf( T('looks/css/blocked') ) === -1 );
	s3.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', 'regular', 'css' ] );
	s3.h.admin['theme-lab'].showCurrent();

	const groupCss = findAll( s3.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'part-css-section' } )[0];

	typeInto( groupCss, '.section-title { background: url(x.png); }\n' );
	s3.rest();
	s3.reply( 'theme-lab/css', 200, { findings : [ { code : '', params : [], line : null, text : 'No url().' } ] } );
	typeInto( groupCss, '.section-title { gap: 1rem; }\n' );
	s3.rest();
	s3.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'the same for the css of the group: the sentence is gone once it is taken', sentences( s3 ).length === 0 );

	// The count of the base style is that of its component
	const s4 = world();

	s4.open( STYLES(), [ 'looks', 'section', 'section-wrap', 'regular' ] );

	const chips = function( w ) { return findAll( w.mount, function( n ) { return n.id === 'theme-lab-tokens-only-section-section-wrap-regular' } )[0] };

	check( 'a base style whose component has none of the tokens the group has set says none set: no badge on the tab and none on the switch', ( function() {
		const badge = findAll( findAll( s4.mount, function( n ) { return String( n.id ).indexOf( 'theme-lab-editor-section-section-wrap-regular-' ) === 0 && n.getAttribute && n.getAttribute('role') === 'tab' } )[0], function( n ) { return String( n.className ).indexOf('nino-admin-tab-badge') !== -1 } )[0];
		return ( badge === undefined || badge.textContent === '' ) && ( chips( s4 ) === undefined || chips( s4 ).textContent.indexOf( '1' ) === -1 );
	} )() );

	// What is measured: the base style at the elements with no style, a style at the elements of its class
	const measureDoc = function( plainFirst ) {

		const doc = { body : { name : 'body' }, documentElement : { name : 'root', appendChild : function( node ) { node.parent = this } } };
		const elements = { 'section-title' : ( plainFirst === true ? [ { className : 'section-title', values : { '--section-title-tracking' : '0em' } } ] : [] ).concat( [ { className : 'section-title section-title--look-loud', values : { '--section-title-tracking' : '0.5em' } } ] ), 'section-title--look-loud' : [ { className : 'section-title section-title--look-loud', values : { '--section-title-tracking' : '0.5em' } } ] };

		doc.createElement = function() { return { style : { setProperty : function( name, value ) { this[name] = value } }, remove : function() {} } };
		doc.querySelectorAll = function( selector ) { const found = elements[selector.slice( 1 )] ?? []; found.forEach( function( node ) { node.appendChild = function( probe ) { probe.parent = node }; } ); return found };
		doc.defaultView = { getComputedStyle : function( node ) {
			return {
				getPropertyValue : function( name ) { return node.values !== undefined ? ( node.values[name] ?? '' ) : ( { '--section-title-tracking' : '0em', '--section-title-size' : 'calc( ( 2rem ) * 1 )' }[name] ?? '' ) },
				fontSize : '16px',
				get letterSpacing() { const at = node.parent !== undefined && node.parent.values !== undefined ? node.parent.values['--section-title-tracking'] : '0em'; return String( parseFloat( at ) * 16 )+ 'px' },
			};
		} };

		return doc;
	};
	const measured = function( w, look, token ) {

		for( let at = fieldOf( w, look, token ).parentNode; at !== null && at !== undefined; at = at.parentNode ) {

			const found = findAll( at, function( n ) { return String( n.className ).indexOf('theme-lab-measure') !== -1 } );

			if( found.length > 0 )
				return found[0].textContent;
		}

		return null;
	};
	const loaded = function( w, plainFirst ) { const frame = w.h.admin['theme-lab'].model.state.view.split.frame; frame.contentDocument = measureDoc( plainFirst ); fire( frame, 'load' ) };

	const s5 = world();

	s5.open( STYLES( { looks : spoken() } ), [ 'looks', 'section', 'section-title', 'regular' ] );
	loaded( s5 );
	check( 'the base style measures at the elements that carry no style of their own: a style on another element does not make its value an override', measured( s5, 'regular', 'tracking' ) !== T('token/css') && measured( s5, 'regular', 'tracking' ) === '0px' );
	goTo( s5, 'loud' );
	loaded( s5, true );
	check( 'a style measures at the element that carries its class, whatever other elements of the component come first: 0.5em at 16px is 8px', measured( s5, 'loud', 'tracking' ) === '8px' );

	// A built-in style whose entry was made by a css that is taken back has no change left: the entry goes with the draft
	const s6 = world();

	s6.open( STYLES( { looks : LOOKS_TITLE(), partList : partList } ), [ 'looks', 'section', 'section-title', 'card', 'css' ] );
	s6.rest();

	check( 'the details of a built-in style with no entry say so', findAll( s6.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === 'theme-lab-look-label-section-section-title-card' } ).length === 0 );
	typeInto( cssField( s6, 'card' ), '.section-title--look-card { gap: 0; }\n' );
	s6.rest();
	s6.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'once the entry is made by the css the details have the label field of the style', findAll( s6.mount, function( n ) { return n.dataset !== undefined && String( n.dataset.key ).indexOf( 'theme-lab-look-label-section-section-title-card' ) === 0 } ).length > 0 );
	typeInto( cssField( s6, 'card' ), '' );
	s6.rest();
	s6.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'the css taken back leaves a built-in style bare: the entry is gone, nothing is in the draft, and the details have no fields of an entry', partOf( s6 ) === null && s6.h.admin['theme-lab'].model.isDirty() === false && findAll( s6.mount, function( n ) { return n.dataset !== undefined && String( n.dataset.key ).indexOf( 'theme-lab-look-label-section-section-title-card' ) === 0 } ).length === 0 );

	// ...but a built-in style that has a direction is not bare: the entry stays with it
	const s6d = world();

	s6d.open( STYLES( { looks : LOOKS_TITLE(), partList : partList, directions : [ 'clear', 'soft' ] } ), [ 'looks', 'section', 'section-title', 'card', 'css' ] );
	s6d.rest();
	typeInto( cssField( s6d, 'card' ), '.section-title--look-card { gap: 0; }\n' );
	s6d.rest();
	s6d.reply( 'theme-lab/css', 200, { findings : [] } );

	const s6box = findAll( findAll( s6d.mount, function( n ) { return n.dataset !== undefined && n.dataset.part === 'details' && n.hidden !== true } )[0] ?? s6d.mount, function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' && n.value === 'soft' } )[0];

	s6box.checked = true;
	fire( s6box, 'change' );
	typeInto( cssField( s6d, 'card' ), '' );
	s6d.rest();
	s6d.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'the css taken back leaves the entry of a built-in style that has a direction: the draft has it, with the direction', partOf( s6d ) !== null && JSON.stringify( partOf( s6d ).looks['section-title'].card.directions ) === JSON.stringify( [ 'soft' ] ) );

	// Save asks for the css of a style that was typed last
	const s7 = world();

	s7.open( STYLES( { looks : spoken(), partList : partList } ), [ 'looks', 'section', 'section-title', 'loud', 'css' ] );
	s7.rest();
	s7.requests.length = 0;
	check( 'the css field of an own style has the css of its file', cssField( s7, 'loud' ).value === '.section-title--look-loud { gap: 0; }\n' );
	typeInto( cssField( s7, 'loud' ), '.section-title--look-loud { gap: 3rem; }\n' );
	s7.h.admin['theme-lab'].model.state.view.bar.save.click();
	check( 'Save with a css of a style the rule has not been asked about asks it first', s7.requests.length === 1 && s7.requests[0].action === 'theme-lab/css' && s7.requests[0].payload.css.indexOf( '3rem' ) !== -1 );
	s7.reply( 'theme-lab/css', 200, { findings : [] } );
	check( '...and then the file of the style goes out with the draft', s7.requests.length === 1 && s7.requests[0].action === 'theme-lab/save' && s7.requests[0].payload.files['parts/section/looks/section-title.loud.css'] === '.section-title--look-loud { gap: 3rem; }\n' );

	// A draft that is given up puts the css of the working theme back in the field of the style
	const s8 = world();

	s8.open( STYLES( { looks : spoken(), partList : partList } ), [ 'looks', 'section', 'section-title', 'loud', 'css' ] );
	s8.rest();
	typeInto( cssField( s8, 'loud' ), '.section-title--look-loud { gap: 3rem; }\n' );
	s8.rest();
	s8.reply( 'theme-lab/css', 200, { findings : [] } );
	s8.h.admin['theme-lab'].model.discard();
	check( 'a draft that is given up puts the css of the working theme back in the field of the style', cssField( s8, 'loud' ).value === '.section-title--look-loud { gap: 0; }\n' );

	// The base style is shown with regular as the standard of its component, the head names the style by its label
	const s9 = world();

	const carded = spoken();
	const cardedPart = JSON.parse( carded[0].part );

	cardedPart.standard = { 'section-title' : 'card' };
	carded[0].part = JSON.stringify( cardedPart );
	carded[0].components[0].standard = 'card';

	const cardedTokens = TOKENS();

	cardedTokens.find( function( one ) { return one.group === 'section' } ).part = carded[0].part;
	s9.open( STYLES( { looks : carded, tokens : cardedTokens } ), [ 'looks', 'section' ] );
	s9.rest();
	s9.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	goTo( s9, 'regular' );
	s9.rest();

	const sent = s9.requests.filter( function( r ) { return r.action === 'theme-lab/preview' } ).pop();

	check( 'the editor of the base style shows the preview with the built-in style as the standard of its component, whatever the part says is the standard: the part\'s standard is not in the request', sent !== undefined && sent.payload.files['parts/section/part.json'] !== undefined && JSON.parse( sent.payload.files['parts/section/part.json'] ).standard === undefined );
	goTo( s9, 'loud', 'details' );

	const titleOf = function() { return findAll( s9.mount, function( n ) { return String( n.className ).indexOf('nino-admin-contextbar-title') !== -1 } )[0].textContent };

	check( 'the head of the editor of a style names the component and the label of the style, not its word', titleOf() === 'Title · Loud' );
	typeInto( findAll( s9.mount, function( n ) { return n.tagName === 'INPUT' && n.dataset !== undefined && String( n.dataset.key ).indexOf( 'theme-lab-look-label-section-section-title-loud' ) === 0 } )[0], 'Louder' );
	check( '...and follows the label where it is typed', titleOf() === 'Title · Louder' );
}

{
	// The tokens of a style: the screen does not show them, and they stay through every edit of the label, the ground and the css, through the save, and over a theme that moved
	const space = { 'section-wrap.line' : '2px', 'section-wrap.space' : '4rem' };
	const spoken = LOOKS();
	const held = JSON.parse( spoken[0].part );

	held.looks['section-wrap'].band.tokens = space;
	held.looks['section-wrap'].plain = { label : { en_US : 'Plain' } };
	spoken[0].part = JSON.stringify( held );
	spoken[0].components[0].own[0].tokens = space;
	spoken[0].components[0].own.push( { look : 'plain', label : { en_US : 'Plain' }, text : 'Plain', ground : '', tokens : [], css : '', source : false, colours : false } );

	const tokened = TOKENS();

	tokened.find( function( one ) { return one.group === 'section' } ).part = spoken[0].part;

	const w = world();

	w.open( STYLES( { looks : spoken, tokens : tokened } ), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;
	const entryOf = function( world ) { return JSON.parse( world.h.admin['theme-lab'].model.state.files['parts/section/part.json'] ?? 'null' ) };

	editDialog( w, 'section-wrap', 'band' );

	const fields = fieldsOf( detailsOf( w ) );

	typeInto( fields.inputs[0], 'Band, edited' );

	const edited = entryOf( w );

	check( 'the label of a style with tokens is edited: the draft has the new label and the tokens as the working theme has them', edited !== null && edited.looks['section-wrap'].band.label.en_US === 'Band, edited' && JSON.stringify( edited.looks['section-wrap'].band.tokens ) === JSON.stringify( space ) );
	check( 'the style that has none says none: no key tokens in its entry, and the entry is not in the draft as a change', edited.looks['section-wrap'].plain !== undefined && Object.keys( edited.looks['section-wrap'].plain ).join() === 'label' );

	// The ground is edited on a second style of the part: the tokens stay
	editDialog( w, 'section-wrap', 'band' );

	const ground = findAll( detailsOf( w ), function( n ) { return n.tagName === 'SELECT' } )[0];

	ground.value = 'dark';
	fire( ground, 'change' );
	check( 'the ground of a style with tokens is edited: the entry has the ground and the tokens', entryOf( w ).looks['section-wrap'].band.ground === 'dark' && JSON.stringify( entryOf( w ).looks['section-wrap'].band.tokens ) === JSON.stringify( space ) );

	// Save sends it and the answer has the tokens as the server stored them
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.save( function() {} );
	const saved = w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', parts : { section : '{}' }, looks : spoken, uses : USES() } );

	check( 'the save sends the part.json with the tokens of the style in it', JSON.parse( saved.payload.files['parts/section/part.json'] ).looks['section-wrap'].band.tokens['section-wrap.space'] === '4rem' );

	// A style with the same label and ground as the working theme's and other tokens is another style: a theme that moved while the label was edited
	const other = world();

	other.open( STYLES( { looks : spoken, tokens : tokened } ), [ 'looks', 'section' ] );
	editDialog( other, 'section-wrap', 'band' );
	typeInto( fieldsOf( detailsOf( other ) ).inputs[0], 'Band, mine' );
	other.rest();
	other.answer( 200, { token : 'tok2', query : 'nino-preview=tok2', ttl : 900 } );

	const moved = JSON.parse( JSON.stringify( spoken ) );
	const movedPart = JSON.parse( moved[0].part );

	movedPart.looks['section-wrap'].band.tokens = { 'section-wrap.space' : '9rem' };
	moved[0].part = JSON.stringify( movedPart );
	moved[0].components[0].own[0].tokens = { 'section-wrap.space' : '9rem' };

	const movedTokens = TOKENS();

	movedTokens.find( function( one ) { return one.group === 'section' } ).part = moved[0].part;
	other.answer( 409, { code : 'theme-lab_changed' } );
	other.press( OVERWRITE );
	other.answer( 200, ANSWER( { stamp : 'stamp-9', tokens : movedTokens, looks : moved } ) );

	const laid = entryOf( other );

	check( 'a draft over a theme that moved keeps its label and takes the tokens the theme moved to: the screen did not change them', laid !== null && laid.looks['section-wrap'].band.label.en_US === 'Band, mine' && JSON.stringify( laid.looks['section-wrap'].band.tokens ) === JSON.stringify( { 'section-wrap.space' : '9rem' } ) );
}

{
	// A style the screen made and another hand wrote with the same label and css but tokens: after Overwrite the draft differs from the theme in its tokens alone, and the draft's style wins as it is
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );
	fire( findAll( boxOf( w, 'section-wrap' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') } )[0], 'click' );

	const fields = fieldsOf( w.dialog() );

	typeInto( fields.inputs[0], 'ridge' );
	typeInto( fields.inputs[1], 'Ridge' );
	typeInto( fields.inputs[2], 'Grat' );
	w.press( T('looks/create/submit') );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const moved = LOOKS();
	const part = JSON.parse( moved[0].part );
	const label = { en_US : 'Ridge', de_DE : 'Grat' };

	part.looks['section-wrap'].ridge = { label : label, tokens : { 'section-wrap.space' : '9rem' } };
	moved[0].part = JSON.stringify( part );
	moved[0].components[0].own.push( { look : 'ridge', label : label, text : 'Ridge', ground : '', tokens : { 'section-wrap.space' : '9rem' }, css : '', source : false, colours : false } );

	const list = TOKENS();

	list.find( function( one ) { return one.group === 'section' } ).part = moved[0].part;
	w.rest();
	w.answer( 409, { code : 'theme-lab_changed' } );
	w.press( OVERWRITE );
	w.answer( 200, ANSWER( { stamp : 'stamp-9', tokens : list, looks : moved } ) );

	const model = w.h.admin['theme-lab'].model;
	const drafted = JSON.parse( model.state.files['parts/section/part.json'] ?? 'null' );

	check( 'a style that differs from the working theme in its tokens alone is a draft: the part.json is in it, and the style of the draft has no tokens - the draft\'s new style wins as it is', drafted !== null && model.isDirty() === true
		&& drafted.looks['section-wrap'].ridge !== undefined && Object.keys( drafted.looks['section-wrap'].ridge ).join() === 'label' );
}

{
	// The ground of a style: chosen in the details it is the entry's; where it is the working theme's the draft has nothing of it; a component without grounds has no field
	const w = world();
	const spoken = LOOKS();

	// A label that says another word in each language is kept as it is
	spoken[0].components[0].own[0].label = { en_US : 'Band', de_DE : 'Streifen' };
	spoken[0].components[0].own.push( { look : 'rim', label : { en_US : 'Rim', de_DE : 'Rand' }, text : 'Rim', ground : 'primary', css : '.section-wrap--look-rim { gap: 0; }\n', source : false, colours : false } );
	w.open( STYLES( { looks : spoken } ), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;
	const choice = function( pane ) { return findAll( pane, function( n ) { return n.tagName === 'SELECT' } )[0]; };
	const edit = function( look ) { editDialog( w, 'section-wrap', look ) };
	const choose = function( word ) {

		edit( 'band' );
		choice( detailsOf( w ) ).value = word;
		fire( choice( detailsOf( w ) ), 'change' );
	};

	edit( 'band' );
	check( 'the tab Details shows the ground of the style in the field Ground: none for a style of the working theme that names none', choice( detailsOf( w ) ).value === '' );

	edit( 'rim' );
	check( 'the details of a style that the working theme has on a ground have it in the field, and the working theme is not a draft', choice( detailsOf( w ) ).value === 'primary' && model.isDirty() === false );
	// The working theme holds the style rim on the ground primary: emptying the field is a draft whose entry has no ground
	const held = JSON.parse( spoken[0].part );
	const v = world();

	held.looks['section-wrap'].rim = { label : { en_US : 'Rim', de_DE : 'Rand' }, ground : 'primary' };
	spoken[0].part = JSON.stringify( held );

	// The part of the group is the one the area Tokens holds: it has the style with its ground as well
	const tokened = TOKENS();

	tokened.find( function( one ) { return one.group === 'section' } ).part = spoken[0].part;
	v.open( STYLES( { looks : spoken, tokens : tokened } ), [ 'looks', 'section' ] );
	editDialog( v, 'section-wrap', 'rim' );
	choice( detailsOf( v ) ).value = '';
	fire( choice( detailsOf( v ) ), 'change' );

	const emptied = JSON.parse( v.h.admin['theme-lab'].model.state.files['parts/section/part.json'] ?? 'null' );

	check( 'a ground the working theme holds is emptied by the field: the draft is the part.json whose entry of the style has no ground key', emptied !== null && v.h.admin['theme-lab'].model.isDirty() === true && Object.keys( emptied.looks['section-wrap'].rim ).join() === 'label' );
	check( 'a style that is applied as it is, ground and all, is not a draft', model.state.files['parts/section/part.json'] === undefined && model.isDirty() === false );

	choose( 'alt' );

	const part = JSON.parse( model.state.files['parts/section/part.json'] ?? 'null' );

	check( 'a ground chosen is in the draft: the entry of the style has it beside its label - and the label is the working theme\'s, so the ground alone made the draft', part !== null && JSON.stringify( part.looks['section-wrap'].band ) === JSON.stringify( { label : { en_US : 'Band', de_DE : 'Streifen' }, ground : 'alt' } ) && model.isDirty() === true && w.dialog() === null );

	edit( 'band' );
	check( 'and the details of that style have the ground in its field', choice( detailsOf( w ) ).value === 'alt' );

	choose( 'primary' );
	check( 'a ground is changed: the entry has the new word', JSON.parse( model.state.files['parts/section/part.json'] ).looks['section-wrap'].band.ground === 'primary' );

	choose( '' );
	check( 'a ground that is emptied to what the working theme has leaves the draft: nothing of the part is in it', model.state.files['parts/section/part.json'] === undefined && model.isDirty() === false );

	choose( 'dark' );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.save( function() {} );
	const saved = w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', parts : { section : '{}' }, looks : LOOKS(), uses : USES() } );

	check( 'the save sends the part.json with the ground of the style, and no css file: the css of the style is the working theme\'s', Object.keys( saved.payload.files ).join() === 'parts/section/part.json' && JSON.parse( saved.payload.files['parts/section/part.json'] ).looks['section-wrap'].band.ground === 'dark' );

	fire( findAll( boxOf( w, 'section-col' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') } )[0], 'click' );
	check( 'the dialog that adds a style of a component without grounds has no field Ground, and no choice of what it starts from where the component has no style of the theme', w.dialog() !== null && choice( w.dialog() ) === undefined && text( w.dialog() ).indexOf( T('looks/ground') ) === -1 && text( w.dialog() ).indexOf( T('looks/word') ) !== -1 );
}

{
	// The directions of a style of a component: a list of ticks in the tab Details with the words the server gave, at most three - the rest are out of reach while three are ticked -, kept in the order of the list; none is no key; a copy has those of its source, a new style none
	const WORDS = [ 'clear', 'soft', 'sharp', 'editorial', 'fine', 'poster', 'playful', 'technical', 'classic', 'modern' ];
	const w = world();
	const spoken = LOOKS();

	spoken[0].components[0].own.push( { look : 'rim', label : { en_US : 'Rim', de_DE : 'Rand' }, text : 'Rim', ground : '', directions : [ 'clear', 'fine' ], css : '.section-wrap--look-rim { gap: 0; }\n', source : false, colours : false } );

	const held = JSON.parse( spoken[0].part );

	held.looks['section-wrap'].rim = { label : { en_US : 'Rim', de_DE : 'Rand' }, directions : [ 'clear', 'fine' ] };
	spoken[0].components[0].own.push( { look : 'ring', label : { en_US : 'Ring' }, text : 'Ring', ground : '', directions : [ 'clear', 'soft', 'editorial' ], css : '', source : false, colours : false } );
	held.looks['section-wrap'].ring = { label : { en_US : 'Ring' }, directions : [ 'clear', 'soft', 'editorial' ] };
	spoken[0].part = JSON.stringify( held );

	const tokened = TOKENS();

	tokened.find( function( one ) { return one.group === 'section' } ).part = spoken[0].part;
	w.open( STYLES( { looks : spoken, tokens : tokened, directions : WORDS } ), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;
	const ticks = function() { return findAll( detailsOf( w ), function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' } ) };
	const tick = function( word ) {

		const box = ticks().find( function( n ) { return n.value === word } );

		box.checked = box.checked !== true;
		fire( box, 'change' );
	};
	const ticked = function() { return ticks().filter( function( n ) { return n.checked === true } ).map( function( n ) { return n.value } ).join() };
	const entry = function( look ) { return JSON.parse( model.state.files['parts/section/part.json'] ?? 'null' )?.looks['section-wrap'][look] };

	editDialog( w, 'section-wrap', 'band' );
	check( 'the tab Details has the field Direction: a list of ticks, one for each word of the server, in its order, named by the words of the lab, none ticked on a style that has none', findAll( detailsOf( w ), function( n ) { return n.tagName === 'FIELDSET' && String( n.className ).indexOf('nino-admin-checklist-field') !== -1 && text( n ).indexOf( T('looks/directions') ) !== -1 } ).length === 1
		&& ticks().map( function( n ) { return n.value } ).join() === WORDS.join() && findAll( detailsOf( w ), function( n ) { return n.tagName === 'SPAN' && WORDS.some( function( word ) { return n.textContent === T('direction/'+ word) } ) } ).length === 10 && ticked() === '' && ticks().every( function( n ) { return n.disabled !== true } ) );

	tick( 'editorial' );
	tick( 'soft' );
	check( 'two ticks are the draft: the entry has them in the order of the list - soft, editorial - and not in the order they were ticked in', JSON.stringify( entry( 'band' ).directions ) === JSON.stringify( [ 'soft', 'editorial' ] ) && model.isDirty() === true && ticks().every( function( n ) { return n.disabled !== true } ) );

	tick( 'modern' );
	check( 'three ticks are the most: every other tick is out of reach, the three are not', ticked() === 'soft,editorial,modern' && ticks().filter( function( n ) { return n.disabled === true } ).length === 7 && ticks().filter( function( n ) { return n.checked === true && n.disabled === true } ).length === 0 && JSON.stringify( entry( 'band' ).directions ) === JSON.stringify( [ 'soft', 'editorial', 'modern' ] ) );

	tick( 'soft' );
	check( 'a tick taken away gives the others back', ticks().every( function( n ) { return n.disabled !== true } ) && JSON.stringify( entry( 'band' ).directions ) === JSON.stringify( [ 'editorial', 'modern' ] ) );

	editDialog( w, 'section-wrap', 'band' );
	check( 'the editor opened anew has the ticks of the draft, with the rest out of reach where there are three', ticked() === 'editorial,modern' );
	tick( 'clear' );
	editDialog( w, 'section-wrap', 'band' );
	check( '...three ticked from a draft: the other seven are out of reach as the field is drawn', ticked() === 'clear,editorial,modern' && ticks().filter( function( n ) { return n.disabled === true } ).length === 7 );

	// The save sends the part.json with the directions, in the order of the list
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.save( function() {} );
	const saved = w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', parts : { section : '{}' }, looks : LOOKS(), uses : USES() } );

	check( 'the save sends the part.json with the directions of the style in the order of the list', JSON.stringify( JSON.parse( saved.payload.files['parts/section/part.json'] ).looks['section-wrap'].band.directions ) === JSON.stringify( [ 'clear', 'editorial', 'modern' ] ) );

	// A style the working theme gave directions: the field has them, and all ticks taken away is a draft whose entry has no key
	const v = world();

	v.open( STYLES( { looks : spoken, tokens : tokened, directions : WORDS } ), [ 'looks', 'section' ] );

	const vModel = v.h.admin['theme-lab'].model;
	const vTicks = function() { return findAll( detailsOf( v ), function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' } ) };

	editDialog( v, 'section-wrap', 'rim' );
	check( 'a style that the working theme has with directions shows them ticked, and is no draft', vTicks().filter( function( n ) { return n.checked === true } ).map( function( n ) { return n.value } ).join() === 'clear,fine' && vModel.isDirty() === false );

	editDialog( v, 'section-wrap', 'ring' );
	check( 'a style that has three directions is drawn with the other seven out of reach', vTicks().filter( function( n ) { return n.checked === true } ).map( function( n ) { return n.value } ).join() === 'clear,soft,editorial' && vTicks().filter( function( n ) { return n.disabled === true } ).length === 7 && vTicks().filter( function( n ) { return n.checked === true && n.disabled === true } ).length === 0 );
	editDialog( v, 'section-wrap', 'rim' );

	[ 'clear', 'fine' ].forEach( function( word ) {

		const box = vTicks().find( function( n ) { return n.value === word } );

		box.checked = false;
		fire( box, 'change' );
	} );

	const emptied = JSON.parse( vModel.state.files['parts/section/part.json'] ?? 'null' );

	check( 'no tick is no key: the entry of the draft has the label alone', emptied !== null && vModel.isDirty() === true && Object.keys( emptied.looks['section-wrap'].rim ).join() === 'label' );

	// A copy of a style that has directions has them; a new style has none
	const z = world();

	z.open( STYLES( { looks : spoken, tokens : tokened, directions : WORDS } ), [ 'looks', 'section' ] );
	fire( styleItem( styleRow( z, 'section-wrap', 'rim' ), T('looks/duplicate') ), 'click' );
	z.press( T('looks/create/submit') );

	const zPart = JSON.parse( z.h.admin['theme-lab'].model.state.files['parts/section/part.json'] ?? 'null' );

	check( 'a copy of a style has the directions of the style it copies, and the style it was copied from keeps its own', zPart !== null && JSON.stringify( zPart.looks['section-wrap']['rim-2'].directions ) === JSON.stringify( [ 'clear', 'fine' ] ) && JSON.stringify( zPart.looks['section-wrap'].rim.directions ) === JSON.stringify( [ 'clear', 'fine' ] ) );

	const y = world();

	y.open( STYLES( { looks : spoken, tokens : tokened, directions : WORDS } ), [ 'looks', 'section' ] );
	fire( findAll( boxOf( y, 'section-wrap' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') } )[0], 'click' );

	const yFields = fieldsOf( y.dialog() );

	typeInto( yFields.inputs[0], 'ridge' );
	typeInto( yFields.inputs[1], 'Ridge' );
	typeInto( yFields.inputs[2], 'Grat' );
	y.press( T('looks/create/submit') );
	check( 'a style that is added empty has no key of directions', JSON.stringify( Object.keys( JSON.parse( y.h.admin['theme-lab'].model.state.files['parts/section/part.json'] ).looks['section-wrap'].ridge ) ) === JSON.stringify( [ 'label' ] ) );
}

{
	// A style the pages name is taken away hard: the dialog of the panel Theme names the pages and offers the tick; the state is the server's to save
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;

	fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );

	const asked = w.dialog();

	check( 'Delete on a style that is named opens the dialog of the hard change: it says the style, the number of templates and their names, and the state that is saved first', asked !== null && text( asked ).indexOf( 'section-wrap.band' ) !== -1 && text( asked ).indexOf( 'page-home' ) !== -1 && text( asked ).indexOf( w.h.ui.format( T('looks/remove/used/one'), 'section-wrap.band', 1, 'page-home' ) ) !== -1 && text( asked ).indexOf( T('looks/remove/standard').slice( 0, 30 ) ) === -1 && none( w, 'theme-lab/remove' ) );
	check( '...and the tick of the maintenance mode of the panel Theme, ticked, as the account may switch it', fieldsOf( asked ).ticks.length === 1 && fieldsOf( asked ).ticks[0].checked === true );
	w.press( T('looks/remove/title') );
	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } );

	check( 'the answer Delete sends the style with the hard flag and the tick, on the stamp the screen read', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'section', component : 'section-wrap', look : 'band', hard : true, maintenance : true } ) );

	const after = LOOKS();

	after[0].components[0].own = [];
	w.reply( 'theme-lab/remove', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-1', maintenance : true, removed : { component : 'section-wrap', look : 'band' }, parts : { section : '{}' }, looks : after, uses : { known : true, looks : {}, bare : USES().bare }, mode : { on : true, may : true } } );
	check( 'the answer takes the style off the screen, the stamp is the new one, and nothing is in the draft', styleRow( w, 'section-wrap', 'band' ) === undefined && styleButton( w, 'remove', 'section-wrap', 'band' ) === undefined && model.state.stamp === 'stamp-2' && model.isDirty() === false );
}

{
	// A style no page names is taken away soft: a question of a removal, no hard flag, no tick; a draft that stands has the button off, with the reason in it; a refusal of the server is said
	const w = world();
	const data = STYLES( { uses : { known : true, looks : {}, bare : USES().bare } } );

	w.open( data, [ 'looks', 'section' ] );

	const model = w.h.admin['theme-lab'].model;

	check( 'with no draft Delete is on and has no reason in its title beyond its name', styleButton( w, 'remove', 'section-wrap', 'band' ).disabled !== true && styleButton( w, 'remove', 'section-wrap', 'band' ).title === T('looks/remove') );
	model.change( 'theme.css', '.x { color: red }\n' );
	check( 'a draft that stands turns Delete off, and the reason stands at the button: the draft is saved or discarded first', styleButton( w, 'remove', 'section-wrap', 'band' ).disabled === true && styleButton( w, 'remove', 'section-wrap', 'band' ).title === T('looks/remove/wait') );
	fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
	check( '...and where the press comes all the same nothing is asked: no dialog and no request', w.dialog() === null && none( w, 'theme-lab/remove' ) );
	model.change( 'theme.css', null );
	check( 'the draft gone, Delete is on with no reason', styleButton( w, 'remove', 'section-wrap', 'band' ).disabled !== true && styleButton( w, 'remove', 'section-wrap', 'band' ).title === T('looks/remove') );

	const levels = [];
	const policy = w.h.admin.mode.policy;

	w.h.admin.mode.policy = function( level ) { levels.push( level ); return policy( level ) };
	fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
	check( 'a style that nobody names is asked about as a removal is, and the dialog does not offer the tick', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/message'), 'section-wrap.band' ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 0 );
	check( '...its weight is destructive: the shell is asked for no other', levels.length > 0 && levels.every( function( level ) { return level === 'destructive' } ) );
	w.press( T('looks/remove/yes') );
	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } );

	check( '...and is sent soft: no hard flag, no tick', sent !== undefined && sent.payload.hard === false && sent.payload.maintenance === false );
	w.reply( 'theme-lab/remove', 409, { error : 'the look is named by templates', code : 'theme-lab_used', params : [ 'section-wrap.band', 1 ], used : NAMED( 1, [ 'page-new' ] ) } );
	check( 'a refusal of the server - a page names it after all - is said and the panel is read anew', w.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
}

{
	// Nobody answers the finder: the screen says it does not know, and a removal is a hard one
	const w = world();

	w.open( STYLES( { uses : { known : false, looks : {}, bare : {} } } ), [ 'looks', 'section' ] );
	check( 'where the finder is not answered the standard style says it is not known which pages draw it', text( w.mount ).indexOf( T('looks/hits/unknown') ) !== -1 );
	fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
	check( '...and Delete is a hard change that says it does not know the pages', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/unknown'), 'section-wrap.band' ) ) !== -1 );
}

{
	// The finder counts a template of a header or a footer and a last state of the builder as well: a style only they name is a hard change, and the screen says how many name it
	for( const where of [ 'frames', 'last' ] ) {

		const named = Object.assign( NAMED( 0, [] ), { calls : 0, templates : [ 'x-template' ] } );

		named[where] = 1;

		const w = world();

		w.open( STYLES( { uses : { known : true, looks : { 'section-wrap' : { band : named } }, bare : {} } } ), [ 'looks', 'section' ] );
		check( 'a style that only '+ ( where === 'frames' ? 'a header or a footer' : 'the last state of the builder' )+ ' names says it is named by one template', text( styleRow( w, 'section-wrap', 'band' ) ).indexOf( w.h.ui.format( T('looks/used/one'), 1 ) ) !== -1 );
		fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
		check( '...and Delete on it is the hard change, with the tick, and says the template', w.dialog() !== null && fieldsOf( w.dialog() ).ticks.length === 1 && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/used/one'), 'section-wrap.band', 1, 'x-template' ) ) !== -1 );
		w.press( T('looks/remove/title') );
		check( '...and sends it with the hard flag', w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } ).payload.hard === true );
	}
}

{
	// The standard style is the one that a call that names no style draws: taking it away says how many calls change, soft or hard; the note is for the style that is the standard only
	const looks = LOOKS();

	looks[0].components[0].standard = 'band';

	const hits = function( w, calls, places ) { return w.h.ui.format( T('looks/hits'), w.h.ui.format( T('looks/calls'), calls ), w.h.ui.format( T('looks/places'), places ) ) };
	const bare = function( entry ) { return { 'section-wrap' : Object.assign( { pages : 0, frames : 0, last : 0, other : 0, calls : 0, templates : [], more : 0 }, entry ) } };

	{
		const w = world();

		w.open( STYLES( { looks : looks, uses : USES() } ), [ 'looks', 'section' ] );
		fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
		check( 'the hard dialog of the style that is the standard and that a page names says what the standard draws: the calls and where they are', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/standard'), hits( w, 3, 3 ) ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 1 );
	}

	{
		const w = world();

		w.open( STYLES( { looks : looks, uses : { known : true, looks : {}, bare : USES().bare } } ), [ 'looks', 'section' ] );
		fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
		check( 'the style that is the standard and that no page names is a hard change where templates draw it: the dialog says what they draw, offers the tick, and the question of a routine removal is not asked',
			w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/drawn'), 'section-wrap.band', hits( w, 3, 3 ) ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 1 && text( w.dialog() ).indexOf( T('looks/remove/message/standard').slice( 0, 30 ) ) === -1 );
		w.press( T('looks/remove/title') );
		check( '...and it is sent with the hard flag', w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } ).payload.hard === true );
	}

	{
		const w = world();

		w.open( STYLES( { looks : looks, uses : { known : true, looks : {}, bare : bare( { other : 1, calls : 1, templates : [ 'part-teaser' ] } ) } } ), [ 'looks', 'section' ] );
		fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
		check( 'a template of the folder that is no page and no frame draws the standard style as well: it counts, the removal is hard, and the template is one place', w.dialog() !== null && fieldsOf( w.dialog() ).ticks.length === 1 && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/hits'), w.h.ui.format( T('looks/calls/one'), 1 ), w.h.ui.format( T('looks/places/one'), 1 ) ) ) !== -1 );
	}

	{
		const w = world();

		w.open( STYLES( { looks : looks, uses : { known : true, looks : {}, bare : {} } } ), [ 'looks', 'section' ] );
		fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
		check( 'the question of the style that is the standard and that nothing draws is the routine one, with the count (none): no tick', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/message/standard'), 'section-wrap.band', T('looks/hits/none') ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 0 );
	}

	{
		const w = world();
		const own = Object.assign( NAMED( 0, [] ), { other : 1, templates : [ 'social-links' ] } );

		w.open( STYLES( { uses : { known : true, looks : { 'section-wrap' : { band : own } }, bare : {} } } ), [ 'looks', 'section' ] );
		check( 'a style that only a template of the folder names says it is named by one template', text( styleRow( w, 'section-wrap', 'band' ) ).indexOf( w.h.ui.format( T('looks/used/one'), 1 ) ) !== -1 );
		fire( styleButton( w, 'remove', 'section-wrap', 'band' ), 'click' );
		check( '...and Delete on it is the hard change with the template named', w.dialog() !== null && fieldsOf( w.dialog() ).ticks.length === 1 && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/used/one'), 'section-wrap.band', 1, 'social-links' ) ) !== -1 );
	}
}

{
	// A built-in style the theme colours: its row says Adjusted, it is reset - the entry of the theme is taken away the way a style is - and the question says the pages show the built-in style afterwards
	const coloured = LOOKS();

	coloured[0].components[1].own = [ { look : 'card', label : { en_US : 'Coloured' }, text : 'Coloured', css : '', source : false, colours : true } ];
	coloured[0].components[1].standard = 'card';

	const w = world();

	w.open( STYLES( { looks : coloured, uses : { known : true, looks : {}, bare : {} } } ), [ 'looks', 'section' ] );
	check( 'the row of a built-in style that the theme has an entry for says Built in and Adjusted, and Default where it is the standard', styleMarks( styleRow( w, 'section-col', 'card' ) ).join() === [ T('looks/mark/standard'), T('looks/mark/builtin'), T('looks/mark/custom') ].join() && styleMarks( styleRow( w, 'section-col', 'regular' ) ).length === 0 );
	check( '...and it has Edit and Reset - no Delete, and no button of the standard, which it is - and the own style of the other component has no Reset', styleActions( styleRow( w, 'section-col', 'card' ) ).join() === 'edit,reset' && styleButton( w, 'reset', 'section-wrap', 'band' ) === undefined );
	check( 'a style that only colours a built-in one is no row of its own: the table has the one row of the word', styleRows( w, 'section-col' ).map( function( row ) { return row.dataset.row } ).join() === 'regular,card' );

	fire( styleButton( w, 'reset', 'section-col', 'card' ), 'click' );
	check( 'Reset of the style that is the standard asks, and says that the calls without a style lose the adjustment as well - with what the table says of them', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/reset/message/standard'), 'section-col.card', T('looks/hits/none') ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 0 );
	w.press( T('looks/reset/yes') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } );

	check( '...and sends the removal of the entry on the stamp the screen read, soft - nobody names the style', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'section', component : 'section-col', look : 'card', hard : false, maintenance : false } ) );

	// A draft that stands: the button is off and says so, as Delete does
	const model = w.h.admin['theme-lab'].model;

	model.change( 'theme.css', '.x { color: red }\n' );
	check( 'a draft that stands turns Reset off, with the reason at the button', styleButton( w, 'reset', 'section-col', 'card' ).disabled === true && styleButton( w, 'reset', 'section-col', 'card' ).title === T('looks/reset/wait') );
	model.change( 'theme.css', null );
}

{
	// A built-in style that is the standard of its component, with calls that name no style: they draw the adjustment, so the reset is the hard change and the question says so
	const coloured = LOOKS();

	coloured[0].components[1].own = [ { look : 'card', label : { en_US : 'Coloured' }, text : 'Coloured', css : '', source : false, colours : true } ];
	coloured[0].components[1].standard = 'card';

	const uses = { known : true, looks : {}, bare : { 'section-col' : { pages : 2, frames : 1, last : 0, calls : 7, templates : [ 'page-home' ], more : 0 } } };
	const w = world();

	w.open( STYLES( { looks : coloured, uses : uses } ), [ 'looks', 'section' ] );
	fire( styleButton( w, 'reset', 'section-col', 'card' ), 'click' );
	const hits = w.h.ui.format( T('looks/hits'), w.h.ui.format( T('looks/calls'), 7 ), w.h.ui.format( T('looks/places'), 3 ) );

	check( 'Reset of the standard style that calls without a style draw says so with the number of calls, and is the hard change with its tick', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/reset/drawn'), 'section-col.card', hits ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 1 );
	w.press( T('looks/reset/title') );
	check( '...and it is sent with the hard flag', w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } ).payload.hard === true );

	check( 'a built-in style that is not the standard has no such sentence: its reset stays soft', ( function() {
		const plain = LOOKS();

		plain[0].components[1].own = coloured[0].components[1].own;

		const x = world();

		x.open( STYLES( { looks : plain, uses : uses } ), [ 'looks', 'section' ] );
		fire( styleButton( x, 'reset', 'section-col', 'card' ), 'click' );

		return x.dialog() !== null && text( x.dialog() ).indexOf( x.h.ui.format( T('looks/reset/message'), 'section-col.card' ) ) !== -1 && fieldsOf( x.dialog() ).ticks.length === 0;
	} )() );
}

{
	// A built-in style the pages name: Reset is the hard change, and its sentences say that the pages show the built-in style afterwards
	const coloured = LOOKS();

	coloured[0].components[1].own = [ { look : 'card', label : { en_US : 'Coloured' }, text : 'Coloured', css : '', source : false, colours : true } ];

	const w = world();

	w.open( STYLES( { looks : coloured, uses : { known : true, looks : { 'section-col' : { card : NAMED( 2, [ 'page-home', 'page-posts' ] ) } }, bare : {} } } ), [ 'looks', 'section' ] );
	fire( styleButton( w, 'reset', 'section-col', 'card' ), 'click' );
	check( 'Reset on a style that templates name opens the dialog of the hard change with the templates and the sentence about the built-in style, and the tick', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/reset/used'), 'section-col.card', 2, 'page-home, page-posts' ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 1 );
	w.press( T('looks/reset/title') );
	check( '...and it is sent with the hard flag', w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } ).payload.hard === true );

	const after = LOOKS();

	w.reply( 'theme-lab/remove', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-1', maintenance : true, removed : { component : 'section-col', look : 'card' }, parts : { section : '{}' }, looks : after, uses : { known : true, looks : {}, bare : {} }, mode : { on : true, may : true } } );
	check( '...the answer takes the entry away: the row says Built in alone', styleMarks( styleRow( w, 'section-col', 'card' ) ).join() === T('looks/mark/builtin') && styleButton( w, 'reset', 'section-col', 'card' ) === undefined );

	const unknown = world();

	unknown.open( STYLES( { looks : coloured, uses : { known : false, looks : {}, bare : {} } } ), [ 'looks', 'section' ] );
	fire( styleButton( unknown, 'reset', 'section-col', 'card' ), 'click' );
	check( 'where nobody answers the finder Reset is hard as well and says it does not know the pages', unknown.dialog() !== null && text( unknown.dialog() ).indexOf( unknown.h.ui.format( T('looks/reset/unknown'), 'section-col.card' ) ) !== -1 );
}

{
	// A style of the theme that colours a built-in one says so in the dialog that adds it: a word of the schema is allowed, and the sentence is said
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );
	fire( findAll( boxOf( w, 'section-col' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') } )[0], 'click' );

	const fields = fieldsOf( w.dialog() );

	typeInto( fields.inputs[0], 'card' );
	typeInto( fields.inputs[1], 'Coloured' );
	typeInto( fields.inputs[2], 'Gefaerbt' );
	w.press( T('looks/create/submit') );
	check( 'a style with the word of a built-in one is added and its row says Built in and Adjusted: it colours that style', w.dialog() === null && styleMarks( styleRow( w, 'section-col', 'card' ) ).join() === T('looks/mark/builtin')+ ','+ T('looks/mark/custom') && w.h.router.current().parts.join() === 'looks,section,section-col,card' );
}

{
	// The limit of a label is bytes: 101 times ä is 202 bytes and is refused at the label, 100 times ä is 200 and is not
	for( const count of [ 101, 100 ] ) {

		const w = world();

		w.open( STYLES(), [ 'looks', 'section' ] );
		fire( findAll( boxOf( w, 'section-wrap' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('looks/add') } )[0], 'click' );

		const fields = fieldsOf( w.dialog() );

		typeInto( fields.inputs[0], 'umlaut' );
		typeInto( fields.inputs[1], 'ä'.repeat( count ) );
		typeInto( fields.inputs[2], 'Umlaut' );
		w.press( T('looks/create/submit') );

		const refused = text( w.dialog() ?? w.mount ).indexOf( w.h.ui.format( T('looks/error/label'), 200 ) ) !== -1;

		check( count === 101 ? 'a label of 101 times ä - 202 bytes - is refused at the label and nothing is added' : 'a label of 100 times ä - 200 bytes - is not refused at the label',
			count === 101 ? refused === true && w.h.admin['theme-lab'].model.isDirty() === false : refused === false );
	}
}

// --- K. the area Parts ----------------------------------------------------------------------------------------------------------

const PART_LIST = function() {
	return [
		{ group : 'button', exists : false, label : 'Buttons', contract : 'basis@^1.0', source : null, css : '', applies : true, why : '', have : '', dropped : [], looks : [], editable : true },
		{ group : 'countdown', exists : true, label : '', contract : 'countdown@^1.0', source : null, css : '.countdown { gap: 0; }\n', applies : false, why : 'absent', have : '', dropped : [], looks : [], editable : false },
		{ group : 'footer', exists : true, label : 'Footer', contract : 'basis@^1.0', source : { theme : 'cosy', name : 'Cosy', version : '1.2.0' }, css : '', applies : true, why : '', have : '', dropped : [ { token : 'footer-col.gap', value : 'wide', why : 'value' }, { token : 'footer-wrap', value : 'ghost', why : 'standard' } ], looks : [ { component : 'footer-wrap', look : 'dark', named : 2 } ], editable : true },
		{ group : 'header', exists : true, label : 'Header', contract : 'basis@^9.0', source : null, css : '.header-logo { min-height: 24px; }\n', applies : false, why : 'version', have : '1.0.3', dropped : [], looks : [ { component : 'header-wrap', look : 'bar', named : null } ], editable : true },
		{ group : 'section', exists : true, label : 'Section', contract : 'nothing@^1.0', source : null, css : '', applies : false, why : 'feature', have : '', dropped : [], looks : [], editable : true },
	];
};
const PARTS = function( extra ) {
	return STYLES( Object.assign( { partList : PART_LIST() }, extra ?? {} ) );
};
// The groups whose css is a field in the pane CSS of the editor of the base style of their first component
const PART_GROUPS = [ 'button', 'countdown', 'footer', 'header' ];
const PARTS_CSS = function( extra ) {
	return PARTS( Object.assign( { looks : LOOKS().concat( PART_GROUPS.map( function( group ) {
		return { group : group, label : '', contract : 'basis@^1.0', part : '', components : [ { component : group+ '-wrap', label : 'Wrap', standard : 'regular', grounds : [], schema : [ { look : 'regular', label : '' } ], own : [] } ] };
	} ) ) }, extra ?? {} ) );
};
// The field of the css of a group where it stands: none before the editor of a base style of the group was opened
const partFieldOf = function( w, group ) {
	return findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'part-css-'+ group } )[0];
};
// ...and the field of the css of a group with the editor of the base style of its first component opened on its tab CSS, where the field stands
const areaOfPart = function( w, group ) {

	if( partFieldOf( w, group ) === undefined && PART_GROUPS.indexOf( group ) !== -1 ) {
		w.h.router.go( 'theme-lab', [ 'looks', group, group+ '-wrap', 'regular', 'css' ] );
		w.h.admin['theme-lab'].showCurrent();
	}

	return partFieldOf( w, group );
};
// The menu Part of a group: its items by their label, and the dialog of the item that says what is known of the part
const partItems = function( w, group ) {
	const button = findAll( w.mount, function( n ) { return n.id === 'theme-lab-part-menu-'+ group } )[0];
	return button === undefined ? [] : findAll( button.parentNode, function( n ) { return n.getAttribute && n.getAttribute('role') === 'menuitem' } );
};
const partItem = function( w, group, label ) {
	return partItems( w, group ).find( function( n ) { return n.textContent.trim() === label } );
};
const partSaid = function( w, group ) {
	w.h.router.go( 'theme-lab', [ 'looks', group ] );
	w.h.admin['theme-lab'].showCurrent();
	fire( partItem( w, group, T('parts/info') ), 'click' );

	const said = text( w.dialog() );

	w.press( CLOSE );

	return said;
};

// --- the area Components: the list and the view of a component ------------------------------------------------------------------

const LISTED = function( extra ) {
	return PARTS( Object.assign( { demos : [ { key : 'section', label : 'Section' } ] }, extra ?? {} ) );
};
const rowsOf = function( w ) {

	const table = findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-components-rows') !== -1 } )[0];

	return findAll( table, function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } );
};
const rowText = function( row, className ) {
	const found = findAll( row, function( n ) { return n.className === className || ( className === 'badge' && String( n.className ).indexOf('nino-admin-badge') !== -1 ) } )[0];
	return found === undefined ? null : found.textContent;
};
// The row of a group in the table of the area Styles: a press on it opens the group
const rowOpen = function( w, group ) {
	return rowsOf( w ).find( function( row ) { return row.dataset.row === group } );
};
// The cells of a row of the table, by column, with what is in them on one line, and the search over the table
const tableCells = function( row ) {
	return findAll( row, function( n ) { return n.tagName === 'TD' } ).map( function( cell ) { return [ cell ].concat( findAll( cell, function() { return true } ) ).map( function( n ) { return n.textContent } ).join('').trim() } );
};
const tableSearch = function( w ) {
	return findAll( findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-components-rows') !== -1 } )[0], function( n ) { return n.tagName === 'INPUT' && n.type === 'search' } )[0];
};
// A step of the history to a component and a tab: the view is built if it was not, and nothing is read
const visit = function( w, group, tab ) {
	// The tabs are the editor's: the base style of the first component of the group stands for it
	w.h.router.go( 'theme-lab', tab === undefined ? [ 'looks', group ] : [ 'looks', group, 'section-wrap', 'regular' ].concat( tab === 'tokens' ? [] : [ tab ] ) );
	w.h.admin['theme-lab'].showCurrent();
};
const tabsOf = function( w, group ) {

	const shown = function( n ) { for( let at = n; at !== null && at !== undefined; at = at.parentNode ) if( at.hidden === true ) return false; return true };

	return findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && ( String( n.id ).indexOf( 'theme-lab-editor-'+ group+ '-' ) === 0 || String( n.id ).indexOf( 'theme-lab-component-'+ group+ '-' ) === 0 ) && shown( n ) } );
};

{
	// The table of the area Styles: the row Page first, then a row for each group, with its name, its components, its styles and its tokens; the search; the whole width
	const w = world();

	w.open( LISTED(), [ 'looks' ] );

	const model = w.h.admin['theme-lab'].model;
	const view = model.state.view;

	check( 'the table has the whole width: the level is marked, and no strip of a component and no view of a group is shown', view.level.dataset.whole === 'true' && tabsOf( w, 'section' ).length === 0 );
	check( 'the row Page is the first row, then a row for each group of the answer: the groups of the tokens, then those that only the looks or the parts have', rowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'page,section,button,countdown,footer,header' );
	check( 'a row has the name of the group - its label, else its key - and the row Page is called Page', rowsOf( w ).map( function( row ) { return findAll( row, function( n ) { return n.tagName === 'STRONG' } )[0].textContent } ).join() === [ T('components/page'), 'Section', 'Buttons', 'countdown', 'Footer', 'Header' ].join() );
	check( 'the heads of the columns are Name, Styles and Tokens, and no head is a button: no column sorts', ( function() {
		const heads = findAll( rowsOf( w )[0].parentNode.parentNode, function( n ) { return n.tagName === 'TH' && n.textContent.trim() !== '' } );
		return heads.map( function( n ) { return n.textContent.trim() } ).join() === [ T('components/col/name'), T('components/col/looks'), T('components/col/tokens') ].join() && heads.every( function( n ) { return findAll( n, function( one ) { return one.tagName === 'BUTTON' } ).length === 0 } );
	} )() );
	check( 'the only mark a row has is Inactive, where its part does not apply, with the reason beside it - no Customised and no Standard', rowsOf( w ).map( function( row ) { return rowText( row, 'badge' ) } ).join() === [ null, T('components/state/inactive'), null, T('components/state/inactive'), null, T('components/state/inactive') ].join()
		&& text( rowsOf( w )[3] ).indexOf( T('components/why/absent') ) !== -1 && text( rowsOf( w )[5] ).indexOf( w.h.ui.format( T('components/why/version'), 'basis@^9.0' ) ) !== -1 && text( rowsOf( w )[1] ).indexOf( w.h.ui.format( T('components/why/feature'), 'nothing@^1.0' ) ) !== -1
		&& text( w.mount ).indexOf( 'Customised' ) === -1 );
	check( 'the table has no column of the number of components: the groups of a row say it in the Styles column, and the key of the column is no text of the lab', tableCells( rowsOf( w )[1] ).length === 3 && tableCells( rowsOf( w )[1] )[1] === SAY( 'components/looks/groups', 2, 4 ) && own.en['/_admin/theme-lab/components/col/components'] === undefined && own.en['/_admin/theme-lab/components/count'] === undefined && own.de['/_admin/theme-lab/components/col/components'] === undefined );
	check( 'the Styles column says how many groups - the components, each a table in the list of the group - and how many styles a group of several components has, the built-in style, those of the schema and the own ones: Section has two components, the built-in style and the card of its columns, the built-in one and the band of its wraps', tableCells( rowsOf( w )[1] )[1] === SAY( 'components/looks/groups', 2, 4 ) && tableCells( rowsOf( w )[0] )[1] === T('components/looks/one') && T('components/looks/one') !== SAY( 'components/looks', 1 ) && tableCells( rowsOf( w )[2] )[1] === '' );
	check( 'the Tokens column says how many tokens are set, and that the part has css of its own', tableCells( rowsOf( w )[1] )[2] === w.h.ui.format( T('token/summary'), 1 ) && tableCells( rowsOf( w )[5] )[2] === T('components/summary/css') && tableCells( rowsOf( w )[0] )[2] === '' && tableCells( rowsOf( w )[4] )[2] === '' );

	// Every head that could be pressed is pressed: the row Page stays first
	findAll( rowsOf( w )[0].parentNode.parentNode, function( n ) { return n.tagName === 'TH' } ).forEach( function( head ) {
		findAll( head, function( n ) { return n.tagName === 'BUTTON' } ).forEach( function( button ) { fire( button, 'click' ) } );
		fire( head, 'click' );
	} );
	check( 'a press on a head of the table leaves the row Page first, and the other rows in the order of the answer', rowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'page,section,button,countdown,footer,header' );
	check( 'the search is over the table, and Import from a theme is no part of it but of the bar', tableSearch( w ) !== undefined && findAll( w.mount, function( n ) { return n.id === 'theme-lab-take' } ).length === 0 );

	const search = tableSearch( w );

	search.value = 'FOOT';
	fire( search, 'input' );
	check( 'the search narrows the rows by name or key, whatever its case, and the row Page is not among them', rowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'footer' );
	search.value = 'page';
	fire( search, 'input' );
	check( '...the row Page is found by its name like every other row', rowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'page' );
	search.value = 'nothing like it';
	fire( search, 'input' );
	check( '...and says so where no row fits', rowsOf( w ).length === 0 && text( w.mount ).indexOf( T('components/nomatch') ) !== -1 );
	search.value = '';
	fire( search, 'input' );
	check( 'an empty search shows every row, the row Page first', rowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'page,section,button,countdown,footer,header' );

	// The standard style of a component that is not the built-in one is said by its word
	const other = world();
	const looked = LISTED();

	looked.looks[0].components[0].standard = 'band';
	other.open( looked, [ 'looks' ] );
	check( 'the Styles column names the standard style where it is not the built-in one: with its component where the group has several', tableCells( rowsOf( other )[1] )[1] === SAY( 'components/looks/groups', 2, 4 )+ ' · '+ SAY( 'components/looks/standard', 'section-wrap.band' ) );

	// A group of three components says three groups, whatever the number of its styles, and a group of one says its styles alone
	const three = world();
	const triple = LISTED();

	triple.looks[0].components.push( { component : 'section-title', label : 'Title', standard : 'regular', grounds : [], schema : [ { look : 'regular', label : '' } ], own : [] } );
	three.open( triple, [ 'looks' ] );
	check( 'the German text of the Styles column of a group of several components takes both numbers, the groups and the styles, and is not the English one', ( own.de['/_admin/theme-lab/components/looks/groups'].match( /%d/g ) ?? [] ).length === 2 && own.de['/_admin/theme-lab/components/looks/groups'] !== T('components/looks/groups') );
	check( 'the Styles column of a group of three components says 3 groups with all their styles: the built-in style of each, the card, the band', tableCells( rowsOf( three )[1] )[1] === SAY( 'components/looks/groups', 3, 5 ) && tableCells( rowsOf( three )[0] )[1] === T('components/looks/one') );

	const single = world();
	const one = LISTED();

	one.looks[0].components.splice( 1, 1 );
	one.looks[0].components[0].standard = 'band';
	one.tokens.splice( 1, 1 );
	single.open( one, [ 'looks' ] );
	check( '...and with the word alone where the group has one component, and no count of components', tableCells( rowsOf( single )[1] )[1] === SAY( 'components/looks', 2 )+ ' · '+ SAY( 'components/looks/standard', 'band' ) );

	// The keyboard opens a row as a press does: a row with no control in it is a stop of the Tab key, and Enter on it opens its group
	check( 'a row is a stop of the Tab key', rowOpen( w, 'footer' ).tabIndex === 0 );
	fire( rowOpen( w, 'footer' ), 'keydown', { key : 'Enter', preventDefault : function() {} } );
	check( 'Enter on a row opens the group: the address is #theme-lab/looks/footer, with no tab in it', w.h.router.current().parts.join() === 'looks,footer' && model.state.area === 'looks' );
}

{
	// A component is opened by its row: its view and its strip take the place of the list and of the strip of the areas, and the way back is in the bar
	const w = world();

	w.open( LISTED(), [ 'looks' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const view = model.state.view;
	const bar = function() { return findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } )[0] };

	rowOpen( w, 'button' ).click();
	check( 'a press on a row opens the group: the address is #theme-lab/looks/button, and the list of its styles has the whole width, with no preview', w.h.router.current().parts.join() === 'looks,button' && view.level.dataset.whole === 'true' );
	check( 'the context bar is the one of the group: Back to the styles, its name and its key', text( bar() ).indexOf( T('area/looks') ) !== -1 && text( bar() ).indexOf( 'Buttons' ) !== -1 && text( bar() ).indexOf( 'button' ) !== -1 && text( bar() ).indexOf( 'Nino' ) === -1 );
	check( 'the list of the styles of a group has no row of tabs and the menu Part beside its name: the level is the context bar, the surface and the bar of the draft - and the head keeps the tabs of the areas', tabsOf( w, 'button' ).length === 0 && findAll( w.mount, function( n ) { return n.id === 'theme-lab-part-menu-button' } ).length === 1 && view.row === null
		&& findAll( w.head, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf('theme-lab-areas-') === 0 } ).length === 4 && view.level.children.map( function( child ) { return String( child.className ).split(' ')[0] } ).join() === 'nino-admin-contextbar,nino-admin-split,nino-admin-actionbar' );
	check( 'in the level the head stays: its title and its strip of the areas are there, and the context bar of the level does not name the panel, which would take the head away (a bar with a panel name hides the head)', bar().dataset.panel === undefined && String( bar().getAttribute('data-panel') ?? '' ) === '' && findAll( w.head, function( n ) { return n.className === 'admin-panel-title' } ).length === 1 && findAll( w.head, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' } ).length === 4 );
	check( 'no inner tabs of the earlier area and no accordion are left in the list of the styles', findAll( w.mount, function( n ) { return String( n.id ).indexOf('theme-lab-components-') === 0 && n.getAttribute && n.getAttribute('role') === 'tab' } ).length === 0 && findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-looks-view') !== -1 } ).every( function( list ) { return findAll( list, function( n ) { return String( n.className ).indexOf('nino-admin-accordion') !== -1 } ).length === 0 } ) );


	// Back to the styles: the table is back with the whole width, the bar and the strip of the areas as they were
	const back = findAll( bar(), function( n ) { return n.tagName === 'A' || ( n.tagName === 'BUTTON' && n.textContent.indexOf( T('area/looks') ) !== -1 ) } ).find( function( n ) { return n.textContent.indexOf( T('area/looks') ) !== -1 } );

	check( 'the bar has Back to the styles', back !== undefined );
	back.click();
	check( 'Back to the styles leaves the group: the address is #theme-lab/looks and the table has the whole width', w.h.router.current().parts.join() === 'looks' && view.level.dataset.whole === 'true' );
	check( '...the level is gone: no context bar and no row of tabs stand under the head, and the surface follows it directly', bar() === undefined && view.under === null && view.context === null && view.row === null && view.level.children[0] === view.split.el );
	check( '...and the head has the tabs of the areas, with Styles the one that is open', findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-looks' } ).length === 1 && model.state.area === 'looks' );
	check( '...and the focus is on the row of the component that was left', w.h.doc.activeElement === rowOpen( w, 'button' ) );

	// A held view is the same element when the component is opened a second time, with its tab as the address says
	const held = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.group === 'button' && String( n.className ).indexOf('theme-lab-component-view') !== -1 } )[0];

	rowOpen( w, 'button' ).click();
	check( 'a view is built once and held: the same element comes back - and no second one is made - ', held !== undefined && findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.group === 'button' && String( n.className ).indexOf('theme-lab-component-view') !== -1 } ).length === 1 && w.h.router.current().parts.join() === 'looks,button' );

	// Leaving the area closes the component, and the bar and the strip are the theme's
	check( 'while a component is open the head has the tabs of the areas, and an area is reached by them', findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-blocks' } ).length === 1 );
}

{
	// The ids of what a view holds carry its group: two components do not share an id
	const w = world();

	w.open( LISTED(), [ 'looks', 'section', 'section-wrap', 'regular' ] );
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	w.h.router.go( 'theme-lab', [ 'looks', 'footer' ] );
	w.h.admin['theme-lab'].showCurrent();

	const ids = findAll( w.mount, function( n ) { return typeof n.id === 'string' && n.id !== '' } ).map( function( n ) { return n.id } );

	check( 'the ids in the page are one each, with two views held', ids.length === new Set( ids ).size );
	check( '...and the ids of a view have its group in them', ids.indexOf('theme-lab-editor-section-section-wrap-regular-pane-tokens') !== -1 && ids.indexOf('theme-lab-editor-page-page-regular-pane-tokens') !== -1 && ids.indexOf('theme-lab-page-search') !== -1 );
}

{
	// The preview: the demo of the group while it is open, and back to the page it showed - unless the hand chose another
	const w = world();

	w.open( LISTED(), [ 'looks' ] );

	const model = w.h.admin['theme-lab'].model;

	check( 'over the list the preview shows the page it had', model.state.page === 'page:/' );
	rowOpen( w, 'section' ).click();
	check( 'a component with a demo makes the demo of its group the page of the preview', model.state.page === 'demo:section' );
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'back at the list the page is the one it was before', model.state.page === 'page:/' );
	rowOpen( w, 'button' ).click();
	check( 'a component with no demo leaves the page as it is', model.state.page === 'page:/' );

	const x = world();

	x.open( LISTED(), [ 'looks' ] );
	rowOpen( x, 'section' ).click();
	x.h.admin['theme-lab'].model.state.page = 'page:/contact';
	x.h.router.go( 'theme-lab', [ 'looks' ] );
	x.h.admin['theme-lab'].showCurrent();
	check( 'a page the hand chose in the meantime is kept when the component is left', x.h.admin['theme-lab'].model.state.page === 'page:/contact' );
}

{
	// The page has its list of styles - the base style alone - and its editor, whose tabs are the tokens and the css; the preview shows the page the hand chose, never a demo
	const w = world();

	w.open( LISTED(), [ 'looks', 'page' ] );

	const model = w.h.admin['theme-lab'].model;
	const bar = function() { return findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } )[0] };
	const tabKeys = function() { return findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf('theme-lab-editor-page-page-regular-') === 0 && n.id.indexOf('-pane-') === -1 && n.hidden !== true } ).map( function( n ) { return n.id.slice( 'theme-lab-editor-page-page-regular-'.length ) } ).join() };
	const field = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const where = function() { return w.h.router.current().parts.join() };
	const go = function( parts ) { w.h.router.go( 'theme-lab', parts ); w.h.admin['theme-lab'].showCurrent() };

	check( 'the list of the styles of the page has the way back to the styles, the name Page and its key, the button that adds a style and no menu Part', text( bar() ).indexOf( T('area/looks') ) !== -1 && text( bar() ).indexOf( T('components/page') ) !== -1 && findAll( w.mount, function( n ) { return String( n.id ).indexOf('theme-lab-part-menu-') === 0 } ).length === 0 && findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-create-page-page' } ).length === 1 && tabKeys() === '' );
	check( '...and the preview keeps the page it had', model.state.page === 'page:/' );

	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-edit-page-page-regular' } )[0], 'click' );
	check( 'Edit opens the editor of the base style: the head is Page and Base look, the way back is the list of the styles of the page, and the address names it', text( bar() ).indexOf( T('components/page')+ ' \u00b7 '+ T('looks/base') ) !== -1 && where() === 'looks,page,page,regular' && bar().textContent.indexOf( T('area/looks') ) === -1 );
	check( '...it has the tabs Tokens and CSS and no tab Details', tabKeys() === 'tokens,css' );
	check( '...and the preview still shows the page the hand chose - no demo', model.state.page === 'page:/' );

	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-editor-page-page-regular-css' } )[0], 'click' );
	check( 'the tab CSS is in the address, the tab Tokens is not', where() === 'looks,page,page,regular,css' );
	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-editor-page-page-regular-tokens' } )[0], 'click' );
	check( '...and a press on the tab Tokens writes the address without it', where() === 'looks,page,page,regular' );

	// A draft survives the steps between the page, the editor of another style and the table
	typeInto( field('page/radius'), '3rem' );
	check( 'a token typed in the editor of the page is counted at its tab Tokens', ( function() {
		const badge = findAll( tabsOf( w, 'page' )[0], function( n ) { return String( n.className ).indexOf('nino-admin-tab-badge') !== -1 } )[0];
		return badge !== undefined && badge.textContent === '1';
	} )() );
	typeInto( findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'theme-css' } )[0], '.b { color: blue }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	go( [ 'looks', 'section', 'section-wrap', 'regular' ] );
	check( 'the editor of a style of a group shows its demo, and the page is left', model.state.page === 'demo:section' );
	go( [ 'looks', 'page', 'page', 'regular' ] );
	check( 'the editor of the page shows the page the hand chose last, not the demo of the group that was open', model.state.page === 'page:/' && where() === 'looks,page,page,regular' );
	go( [ 'looks' ] );
	go( [ 'looks', 'page' ] );
	go( [ 'looks', 'page', 'page', 'regular' ] );
	check( 'the token and the css that were typed are still in their fields and in the draft after the steps over a style of a group, the table and the list of the page', field('page/radius').value === '3rem' && model.state.files['parts/page/part.json'] !== undefined && JSON.parse( model.state.files['parts/page/part.json'] ).tokens.radius === '3rem' && findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'theme-css' } )[0].value === '.b { color: blue }\n' && model.state.files['theme.css'] === '.b { color: blue }\n' );

	// The page the hand chose in the meantime stays through the editor of the page
	model.state.page = 'page:/contact';
	go( [ 'looks', 'page' ] );
	go( [ 'looks', 'page', 'page', 'regular' ] );
	check( 'a page the hand chose is the page of the preview while the editor of the page is open and after it', model.state.page === 'page:/contact' );
	go( [ 'looks', 'page' ] );
	check( 'the way back from the editor is the list of the styles of the page', where() === 'looks,page' && tabKeys() === '' );
}

{
	// What the visible tab of the editor of the page shows, the row that opens it, the focus on the way back, and no sentence of an empty group under its list
	const w = world();

	w.open( LISTED(), [ 'looks', 'page' ] );

	const shown = function( n ) { for( let at = n; at !== null && at !== undefined; at = at.parentNode ) if( at.hidden === true ) return false; return true };
	const seen = function( filter ) { return findAll( w.mount, function( n ) { return filter( n ) && shown( n ) } ) };
	const pageFields = function() { return seen( function( n ) { return n.tagName === 'INPUT' && n.dataset !== undefined && /^page\//.test( n.dataset.key ?? '' ) } ).length };
	const cssFields = function() { return seen( function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'theme-css' } ).length };
	const where = function() { return w.h.router.current().parts.join() };
	const row = function() { return findAll( w.mount, function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'regular' && shown( n ) } )[0] };

	check( 'the list of the styles of the page says nothing of an empty group under its table, and shows no field of the editor', text( seen( function( n ) { return n.dataset !== undefined && n.dataset.group === 'page' } )[0] ).indexOf( T('component/none') ) === -1 && pageFields() === 0 && cssFields() === 0 );

	fire( row(), 'click' );
	check( 'a press on the row Base look opens the editor of the page', where() === 'looks,page,page,regular' );
	check( 'the tab Tokens shows the fields of the page and no field of the css', pageFields() > 0 && cssFields() === 0 );

	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-editor-page-page-regular-css' } )[0], 'click' );
	check( 'the tab CSS shows the field of the theme css and no field of the tokens', cssFields() === 1 && pageFields() === 0 );

	fire( findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } )[0].querySelector('a'), 'click' );
	check( 'Back leaves the editor of the page: the list, with the focus on the row Base look', where() === 'looks,page' && w.h.doc.activeElement === row() );
}

{
	// A style is shown in the preview while its editor is open: in the preview request only - never in the files of the screen or the saved data - and it drops where the editor is left
	const w = world();

	w.open( LISTED(), [ 'looks', 'section' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const sentPart = function() {
		w.rest();

		const request = w.requests.filter( function( r ) { return r.action === 'theme-lab/preview' } ).pop();
		const files = request === undefined ? null : request.payload.files;

		// The loop sends one request at a time: this one is answered
		if( request !== undefined )
			w.reply( 'theme-lab/preview', 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

		return files === null ? null : ( files['parts/section/part.json'] === undefined ? {} : JSON.parse( files['parts/section/part.json'] ) );
	};

	check( 'a list of the styles shows none of them in the preview: the request has no standard', ( function() { const part = sentPart(); return part === null || part.standard === undefined } )() );
	fire( styleButton( w, 'edit', 'section-wrap', 'band' ), 'click' );

	const shown = sentPart();

	check( 'the editor of a style puts it in the preview request as standard[component] of the part.json of its group', shown !== null && shown.standard !== undefined && shown.standard['section-wrap'] === 'band' && shown.looks['section-wrap'].band !== undefined );
	check( '...and not in the files of the screen: no draft, nothing to save', Object.keys( model.state.files ).length === 0 && model.isDirty() === false );
	w.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'a style is not shown any more once its editor is left: the next request has none', ( function() { const part = sentPart(); return part !== null && part.standard === undefined } )() );
	w.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-wrap', 'band' ] );
	w.h.admin['theme-lab'].showCurrent();
	sentPart();
	findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-details' } ).forEach( function( n ) { n.click() } );
	w.h.router.go( 'theme-lab', [ 'details' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( '...and where the area is left', ( function() { const part = sentPart(); return part !== null && part.standard === undefined } )() );
}

{
	// The css of a style is asked of the rule with the group once the hand has rested: the sentences of the kernel are said at the field of the tab CSS and the draft has nothing; a css the rule takes is the file of the style
	const w = world();

	w.open( PARTS(), [ 'looks', 'section', 'section-wrap', 'band', 'css' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const area = findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'look-css-section-section-wrap-band' } )[0];

	typeInto( area, '.section-wrap--look-band { background: url(x.png); }\n' );
	check( 'a css that is typed is not asked before the hand has rested, and is not in the draft', w.requests.length === 0 && model.state.files['parts/section/looks/section-wrap.band.css'] === undefined );
	w.rest();

	const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/css' } );

	check( 'a css is asked of the rule with the group of the style, and nothing is in the draft yet', asked.length === 1 && asked[0].payload.group === 'section' && asked[0].payload.css.indexOf( 'url(x.png)' ) !== -1 && model.state.files['parts/section/looks/section-wrap.band.css'] === undefined );
	w.reply( 'theme-lab/css', 200, { findings : [ { code : '', params : [], line : null, text : 'The css uses url(), which a theme has no use for.' } ] } );
	check( 'the sentences of the kernel are said at the css field, and the draft has nothing of it', text( w.mount ).indexOf( 'The css uses url(), which a theme has no use for.' ) !== -1 && model.state.files['parts/section/looks/section-wrap.band.css'] === undefined );

	typeInto( area, '.section-wrap--look-band { gap: 1rem; }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'a css the rule takes is the file of the style in the draft', model.state.files['parts/section/looks/section-wrap.band.css'] === '.section-wrap--look-band { gap: 1rem; }\n' && model.isDirty() === true );
}

{
	// A style added and then given up with the draft: its editor is left, the list is back, and the preview shows none of it
	const w = world();

	w.open( STYLES(), [ 'looks', 'section' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;

	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-create-section-section-wrap' } )[0], 'click' );

	const fields = fieldsOf( w.dialog() );

	typeInto( fields.inputs[0], 'ridge' );
	typeInto( fields.inputs[1], 'Ridge' );
	typeInto( fields.inputs[2], 'Grat' );
	w.press( T('looks/create/submit') );
	w.rest();
	check( 'a style that was added has its editor open and is the style the preview shows', w.h.router.current().parts.join() === 'looks,section,section-wrap,ridge' && JSON.parse( w.requests.filter( function( r ) { return r.action === 'theme-lab/preview' } ).pop().payload.files['parts/section/part.json'] ).standard['section-wrap'] === 'ridge' );
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.discard();
	w.rest();

	const gone = w.requests.filter( function( r ) { return r.action === 'theme-lab/preview' } ).pop();

	check( 'the style leaves the draft (Discard): its editor is left for the list of the group, and the request has no file', w.h.router.current().parts.join() === 'looks,section' && gone !== undefined && Object.keys( gone.payload.files ).length === 0 );
}

{
	// A step of the history into a component, or a coming back to the lab with a draft in it, reads the lab no more
	const w = world();

	w.open( LISTED(), [ 'looks' ] );
	w.rest();
	w.requests.length = 0;
	visit( w, 'section', 'looks' );
	check( 'a step through the history into a component opens it and reads nothing: no list of the lab', w.requests.every( function( r ) { return r.action !== 'theme-lab/list' } ) && w.h.admin['theme-lab'].model.state.area === 'looks' );
	w.h.admin['theme-lab'].model.change( 'theme.css', '.a {}' );
	w.h.show( 'theme' );
	w.h.router.go( 'theme', [] );
	w.hide();
	w.h.show( 'theme-lab' );
	w.h.router.go( 'theme-lab', [ 'looks', 'section', 'tokens' ] );
	w.requests.length = 0;
	w.h.admin['theme-lab'].showCurrent();
	check( 'a coming back with a draft into a component keeps the draft and reads nothing', w.requests.every( function( r ) { return r.action !== 'theme-lab/list' } ) && w.h.admin['theme-lab'].model.isDirty() === true && w.h.router.current().parts.join() === 'looks,section' );
}

{
	// The row follows the draft where the table is drawn anew; a group that is open when the area is left is closed
	const w = world();

	w.open( LISTED(), [ 'looks', 'button', 'tokens' ] );

	const model = w.h.admin['theme-lab'].model;

	model.change( 'parts/button/part.css', '.button { gap: 1rem; }\n' );
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'a group whose part has css in the draft says so in the table when the table is drawn anew', tableCells( rowOpen( w, 'button' ) )[2] === T('components/summary/css') );
	visit( w, 'footer' );
	model.state.view.strip.select('css');
	w.h.router.go( 'theme-lab', [ 'details' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'leaving the area closes the group: no context bar stands under the head and the strip of the areas in the head has the area', model.state.view.under === null && model.state.view.context === null && findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-details' } ).length === 1 && model.state.view.level.dataset.whole === 'true' );
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( '...and the way back to the area is the table', model.state.view.level.dataset.whole === 'true' && w.h.router.current().parts.join() === 'looks' && model.state.area === 'looks' );
}

{
	// The bar of a component: the way back keeps the draft, the tools of the preview stay in the bar over the preview
	const w = world();

	w.open( LISTED(), [ 'looks', 'section', 'tokens' ] );

	const view = w.h.admin['theme-lab'].model.state.view;
	const bar = function() { return findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } )[0] };
	const within = function( node, root ) { for( let up = node; up !== null && up !== undefined; up = up.parentNode ) { if( up === root ) return true } return false };
	const back = findAll( bar(), function( n ) { return n.tagName === 'A' && String( n.className ).indexOf('nino-admin-back-link') !== -1 } )[0];

	check( 'the way back of a component is a link that keeps the draft for the guard of the shell', back !== undefined && back.dataset.keepDraft !== undefined );
	const over = function() { return findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-split-bar') !== -1 } )[0] };

	check( 'the tools of the preview are in the bar over the preview and not in the context bar of the component', within( view.tools.el, over() ) === true && within( view.tools.el, bar() ) === false && view.under !== null );
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( '...and in the bar over the preview once the component is left, where no context bar stands', within( view.tools.el, over() ) === true && view.under === null && bar() === undefined );
}

{
	// An address with no tab keeps the tab that is open; the list and the tabs follow the draft
	const w = world();

	w.open( LISTED(), [ 'looks', 'section', 'section-wrap', 'regular', 'css' ] );
	check( 'the editor of the base style opens on the tab its address names', tabsOf( w, 'section' )[1].getAttribute('aria-selected') === 'true' && w.h.router.current().parts.join() === 'looks,section,section-wrap,regular,css' );
	const t = world();

	t.open( LISTED( { looks : LOOKS_TITLE() } ), EDITOR );

	const input = findAll( t.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === 'section/section-title.regular/section-title.tracking' } )[0];
	const tab = function() { const badge = findAll( tabsOf( t, 'section' )[0], function( n ) { return String( n.className ).indexOf('nino-admin-tab-badge') !== -1 } )[0]; return badge === undefined ? '' : badge.textContent };

	check( 'the tab Tokens has the badge of the tokens that are set: 1', tab() === '1' );
	input.value = '0.1em';
	fire( input, 'input' );
	check( 'a token set in the draft is in the badge of the tab at once: 2', tab() === '2' );
	t.h.router.go( 'theme-lab', [ 'looks' ] );
	t.h.admin['theme-lab'].showCurrent();

	const row = rowsOf( t ).find( function( one ) { return one.dataset.row === 'section' } );

	check( 'the line of a row in the list follows the draft: 2 set', text( row ).indexOf( t.h.ui.format( T('token/summary'), 2 ) ) !== -1 );
	t.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', 'regular' ] );
	t.h.admin['theme-lab'].showCurrent();
	input.value = '';
	fire( input, 'input' );
	t.h.router.go( 'theme-lab', [ 'looks' ] );
	t.h.admin['theme-lab'].showCurrent();
	check( '...and back to 1 where the draft has it back', text( rowsOf( t ).find( function( one ) { return one.dataset.row === 'section' } ) ).indexOf( t.h.ui.format( T('token/summary'), 1 ) ) !== -1 );
}

{
	// An inactive component names why in its line
	const w = world();

	w.open( LISTED(), [ 'looks' ] );

	const line = function( group ) { return text( rowsOf( w ).find( function( one ) { return one.dataset.row === group } ) ) };

	check( 'the line of an inactive component says why: the feature is off, the version does not meet the contract, the feature is missing', line('countdown').indexOf( T('components/why/absent') ) !== -1 && line('header').indexOf( w.h.ui.format( T('components/why/version'), 'basis@^9.0' ) ) !== -1 && line('section').indexOf( w.h.ui.format( T('components/why/feature'), 'nothing@^1.0' ) ) !== -1 );
	check( '...and the line of a component that applies says none of it', line('footer').indexOf( 'feature' ) === -1 && line('footer').indexOf( 'version' ) === -1 );
}

{
	// The area lists the parts of the working theme: where each came from, its contract, whether it applies or rests and why, the values the build leaves out, the looks it brings and its css
	const w = world();

	w.open( PARTS_CSS(), [ 'looks', 'button' ] );

	// A view is built when its component is opened, and what was made stays in the page
	[ 'countdown', 'footer', 'header', 'section' ].forEach( function( group ) {
		w.h.router.go( 'theme-lab', [ 'looks', group ] );
		w.h.admin['theme-lab'].showCurrent();
	} );

	// What is known of the part of a group is in the dialog of the menu Part; the css of the part is in the field of the view
	const said = [ 'countdown', 'footer', 'header', 'section', 'button' ].map( function( group ) { return partSaid( w, group ) } ).join('\n')+ '\n'+ text( w.mount );

	check( 'the area Parts has a section for each part of the answer, with the label of its group or its name', said.indexOf( 'Footer' ) !== -1 && said.indexOf( 'Header' ) !== -1 && said.indexOf( 'countdown' ) !== -1 );
	check( 'a part with a source says it: the name, the theme and the version, and that it is a copy; a part with none says it is the theme\'s own', said.indexOf( w.h.ui.format( T('parts/source/from'), 'Cosy', 'cosy', '1.2.0' ) ) !== -1 && said.indexOf( T('parts/source/own') ) !== -1 );
	check( '...each says its contract', said.indexOf( 'basis@^1.0' ) !== -1 && said.indexOf( 'countdown@^1.0' ) !== -1 );
	check( 'a part that applies says it; one that rests says why - the feature is off, the project has the contract\'s feature in another version, the contract names a feature the project has not', said.indexOf( T('parts/applies') ) !== -1 && said.indexOf( T('parts/rests/absent') ) !== -1
		&& said.indexOf( w.h.ui.format( T('parts/rests/version'), 'basis@^9.0', '1.0.3' ) ) !== -1 && said.indexOf( w.h.ui.format( T('parts/rests/feature'), 'nothing@^1.0' ) ) !== -1 );
	check( '...a part that rests says so in the list: its row has the badge Inactive, the rows of the parts that apply have none of it', ( function() {
		w.h.router.go( 'theme-lab', [ 'looks' ] );
		w.h.admin['theme-lab'].showCurrent();
		return rowsOf( w ).filter( function( row ) { return rowText( row, 'badge' ) === T('components/state/inactive') } ).map( function( row ) { return row.dataset.row } ).join() === 'section,countdown,header'.split(',').sort( function( a, b ) { return [ 'section', 'button', 'countdown', 'footer', 'header' ].indexOf( a ) - [ 'section', 'button', 'countdown', 'footer', 'header' ].indexOf( b ) } ).join();
	} )() );
	check( 'the settings the build leaves out are named for a part that applies - a value as the token and its value, a standard look as a look, not as a value - and the looks the part brings with how many templates name each', said.indexOf( w.h.ui.format( T('parts/dropped'), 2, 'footer-col.gap = wide, '+ w.h.ui.format( T('parts/dropped/look'), 'footer-wrap', 'ghost' ) ) ) !== -1 && said.indexOf( 'footer-wrap.dark' ) !== -1 && said.indexOf( w.h.ui.format( T('parts/looks/named'), 2 ) ) !== -1 && said.indexOf( 'header-wrap.bar' ) !== -1 );
	check( 'the css of each part is in a field of its own with the working theme\'s text; the part of a group whose feature is off is read only, the others are not', areaOfPart( w, 'header' ).value === '.header-logo { min-height: 24px; }\n' && areaOfPart( w, 'footer' ).value === '' && areaOfPart( w, 'countdown' ).readOnly === true && areaOfPart( w, 'footer' ).readOnly !== true && text( w.mount ).indexOf( T('parts/css/off') ) !== -1 );
	check( 'the menu Part of a group has the three items - what is known of the part, the import and Remove part -, and a group that has no part has the first two', ( function() {
		const names = function( group ) { w.h.router.go( 'theme-lab', [ 'looks', group ] ); w.h.admin['theme-lab'].showCurrent(); return partItems( w, group ).map( function( n ) { return n.textContent.trim() } ).join() };

		return names('footer') === [ T('parts/info'), T('bar/take'), T('parts/remove') ].join() && names('button') === [ T('parts/info'), T('bar/take') ].join();
	} )() && w.h.admin['theme-lab'].model.isDirty() === false );
	check( 'a group that has no part is in the list as drawing the standard part: no source, the contract a part would be made with, the sentence of the standard, and its css is a field that can be typed in', said.indexOf( T('parts/source/none') ) !== -1 && said.indexOf( w.h.ui.format( T('parts/standard'), 'basis@^1.0' ) ) !== -1 && areaOfPart( w, 'button' ).value === '' && areaOfPart( w, 'button' ).readOnly !== true && rowText( rowOpen( w, 'button' ), 'badge' ) === null );
}

{
	// A count of one is said in the singular
	const list = PART_LIST();

	list[2].dropped = [ { token : 'footer-col.gap', value : 'wide', why : 'value' } ];
	list[2].looks = [ { component : 'footer-wrap', look : 'dark', named : 1 } ];

	const w = world();

	w.open( PARTS( { partList : list } ), [ 'looks', 'footer' ] );

	const said = partSaid( w, 'footer' );

	check( 'one setting that is left out, and one template that names a look, are said in the singular', said.indexOf( w.h.ui.format( T('parts/dropped/one'), 'footer-col.gap = wide' ) ) !== -1 && said.indexOf( T('parts/looks/named/one') ) !== -1 && said.indexOf( w.h.ui.format( T('parts/looks/named'), 1 ) ) === -1 );
	fire( partItem( w, 'footer', T('parts/info') ), 'click' );
	check( 'the look of a part and the number of templates that name it are apart in the text of its line, not run into each other: a space stands between them', text( w.dialog() ).indexOf( 'footer-wrap.dark\n \n'+ T('parts/looks/named/one') ) !== -1 );
	w.press( CLOSE );
	fire( partItem( w, 'footer', T('parts/remove') ), 'click' );
	check( 'the dialog of a part says that one template names the looks that go with it', text( w.dialog() ).indexOf( T('parts/remove/named/one') ) !== -1 );
}

{
	// A part that rests names no value the build leaves out: nothing of it is drawn
	const list = PART_LIST();

	list[3].dropped = [ { token : 'header-logo.size', value : 'huge', why : 'value' } ];

	const w = world();

	w.open( PARTS( { partList : list } ), [ 'looks', 'header' ] );
	const said = partSaid( w, 'header' );

	check( 'a part that rests says nothing of the settings the build leaves out', said.indexOf( 'header-logo.size' ) === -1 && said.indexOf( w.h.ui.format( T('parts/rests/version'), 'basis@^9.0', '1.0.3' ) ) !== -1 );
}

{
	// What is typed in the css of a part is asked of the rule with the group once the hand has rested: a css it refuses stays at the field with the kernel's sentences, out of the draft
	const w = world();

	w.open( PARTS_CSS(), [ 'looks', 'footer' ] );
	w.rest();
	w.requests.length = 0;

	const model = w.h.admin['theme-lab'].model;
	const area = areaOfPart( w, 'footer' );

	check( 'the field of the header is not built until the editor of its base style is opened', partFieldOf( w, 'header' ) === undefined );
	w.h.router.go( 'theme-lab', [ 'looks', 'header', 'header-wrap', 'regular', 'css' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( '...and its field is there when it is opened', areaOfPart( w, 'header' ) !== undefined );

	typeInto( area, '.footer-wrap { gap: 0; }\n' );
	check( 'a css that is typed is not in the draft before the rule has been asked, and the draft is pending', model.isDirty() === true && model.state.files['parts/footer/part.css'] === undefined && w.requests.length === 0 );
	w.rest();
	check( 'when the hand has rested the rule is asked once, with the css and the group of the part', w.requests.length === 1 && w.requests[0].action === 'theme-lab/css' && w.requests[0].payload.group === 'footer' && w.requests[0].payload.css === '.footer-wrap { gap: 0; }\n' );
	w.reply( 'theme-lab/css', 200, { findings : [ { code : '', params : [], line : null, text : 'The css uses url(), which a part has no use for.' } ] } );
	check( 'a css the rule refuses is said at the field with the sentence of the kernel and stays out of the draft; Save is blocked with the sentence of the area', model.state.files['parts/footer/part.css'] === undefined && text( w.mount ).indexOf( 'The css uses url(), which a part has no use for.' ) !== -1 && text( w.mount ).indexOf( w.h.ui.format( T('css/found'), 1 ) ) !== -1 && model.state.view.bar.save.disabled === true );

	typeInto( area, '.footer-wrap { gap: 1rem; }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'a css the rule takes is in the draft as the part.css of its group, the findings are gone and Save is free', model.state.files['parts/footer/part.css'] === '.footer-wrap { gap: 1rem; }\n' && text( w.mount ).indexOf( 'The css uses url()' ) === -1 && model.state.view.bar.save.disabled !== true );

	typeInto( area, '' );
	check( 'a css typed back to the working theme\'s leaves the draft with no question', model.state.files['parts/footer/part.css'] === undefined && model.isDirty() === false );

	// Save asks for the css that was typed last, sends the file on the stamp and takes the parts of the answer
	typeInto( area, '.footer-wrap { gap: 2rem; }\n' );
	model.state.view.bar.save.click();
	check( 'Save with a css the rule has not been asked about asks it first', w.requests.length === 1 && w.requests[0].action === 'theme-lab/css' );
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	check( '...and then the draft goes out with the file of the part, on the stamp', w.requests.length === 1 && w.requests[0].action === 'theme-lab/save' && JSON.stringify( Object.keys( w.requests[0].payload.files ) ) === JSON.stringify( [ 'parts/footer/part.css' ] ) && w.requests[0].payload.stamp === 'stamp-1' );
	const after = PART_LIST();

	after[2].css = '.footer-wrap { gap: 2rem; }\n';
	w.answer( 200, { stamp : 'stamp-2', written : [ 'parts/footer/part.css' ], parts : { section : '{}' }, partList : after } );
	check( '...the answer is the new stamp and the parts anew: nothing is left to save, and the views that are held are drawn anew from it: the css of the footer is the working theme\'s', model.state.stamp === 'stamp-2' && model.isDirty() === false && areaOfPart( w, 'header' ) !== undefined && areaOfPart( w, 'footer' ).value === '.footer-wrap { gap: 2rem; }\n' );
	visit( w, 'footer' );
	check( '...and it is the same when the view is shown a second time', areaOfPart( w, 'footer' ) !== undefined && areaOfPart( w, 'footer' ).value === '.footer-wrap { gap: 2rem; }\n' );

	// The draft is thrown away: the field says what the working theme says
	typeInto( areaOfPart( w, 'header' ), '.header-logo { min-height: 99px; }\n' );
	model.discard();
	check( 'a draft that is given up puts the working theme\'s css back in the field', areaOfPart( w, 'header' ).value === '.header-logo { min-height: 24px; }\n' && model.isDirty() === false );
}

{
	// Css typed for a group that has no part brings the part.json with the contract into the same draft, so that the preview and the save see a part
	const w = world();

	w.open( PARTS_CSS(), [ 'looks', 'button' ] );

	const model = w.h.admin['theme-lab'].model;
	const area = areaOfPart( w, 'button' );

	typeInto( area, '.button-wrap { gap: 0; }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'a css the rule takes for a group that has no part is in the draft with a part.json that holds the contract of the group and nothing else', model.state.files['parts/button/part.css'] === '.button-wrap { gap: 0; }\n' && model.state.files['parts/button/part.json'] !== undefined && JSON.stringify( JSON.parse( model.state.files['parts/button/part.json'] ) ) === JSON.stringify( { contract : 'basis@^1.0' } ) );
	typeInto( area, '.button-wrap { background: url(x.png); }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [ { code : '', params : [], line : null, text : 'No url().' } ] } );
	check( 'a css the rule refuses takes both files out of the draft', model.state.files['parts/button/part.css'] === undefined && model.state.files['parts/button/part.json'] === undefined );
	typeInto( area, '.button-wrap { gap: 0; }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	typeInto( area, '' );
	check( 'a css typed back to nothing leaves no part.json in the draft either', model.state.files['parts/button/part.css'] === undefined && model.state.files['parts/button/part.json'] === undefined && model.isDirty() === false );
}

{
	// The part.json of a group is one file for three areas: css typed in Parts for a group that has no part does not take away what Tokens put in it, whichever came first
	const withButton = function() {

		const tokens = TOKENS();

		tokens.push( { group : 'button', label : 'Buttons', contract : 'basis@^1.0', part : '', components : [ { component : 'button-wrap', label : 'Button', tokens : [
			{ key : 'button.space', token : '--button-space', label : 'Space', kind : 'text', default : '100%' },
		] } ] } );

		return PARTS_CSS( { tokens : tokens } );
	};
	const start = function() {

		const w = world();

		w.open( withButton(), [ 'looks', 'button', 'button-wrap', 'regular' ] );
		w.rest();
		w.requests.length = 0;

		const space = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === 'button/button-wrap.regular/button.space' } )[0];

		return { w : w, model : w.h.admin['theme-lab'].model, space : space };
	};
	const part = function( model ) { return model.state.files['parts/button/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/button/part.json'] ) };
	const css = '.button-wrap { gap: 0; }\n';

	// A value in Tokens first, the css after it
	let one = start();

	check( 'the field of a token of a group that has no part is there', one.space !== undefined );
	typeInto( one.space, '105%' );
	check( 'a value set in Tokens makes the part.json of the group, with its contract', part( one.model ) !== null && ( part( one.model ).tokens ?? {} )['button.space'] === '105%' && part( one.model ).contract === 'basis@^1.0' );

	// The area Parts is drawn from the same answer: its field for the group
	const typeCss = function( state, text ) {
		typeInto( areaOfPart( state.w, 'button' ), text );
		state.w.rest();
		state.w.requests.filter( function( r ) { return r.action === 'theme-lab/css' } ).forEach( function( r ) { r.callback( { status : 200, responseJSON : { findings : [] } } ) } );
	};

	typeCss( one, css );
	check( 'css typed for the group after the value keeps the value: the draft has the part.css, and the part.json with the token and the contract', one.model.state.files['parts/button/part.css'] === css && part( one.model ) !== null && ( part( one.model ).tokens ?? {} )['button.space'] === '105%' && part( one.model ).contract === 'basis@^1.0' );
	one.model.state.view.bar.save.click();

	const saving = one.w.requests.find( function( r ) { return r.action === 'theme-lab/save' } );

	check( 'Save sends the part.json with the token and the contract, and the part.css', saving !== undefined && saving.payload.files['parts/button/part.json'] !== undefined && ( JSON.parse( saving.payload.files['parts/button/part.json'] ).tokens ?? {} )['button.space'] === '105%' && JSON.parse( saving.payload.files['parts/button/part.json'] ).contract === 'basis@^1.0' && saving.payload.files['parts/button/part.css'] === css );
	typeCss( one, '' );
	check( 'the css taken back keeps the value in the draft: the part.json stays with the token', one.model.state.files['parts/button/part.css'] === undefined && part( one.model ) !== null && ( part( one.model ).tokens ?? {} )['button.space'] === '105%' );

	// The css first, the value after it
	one = start();
	typeCss( one, css );
	check( 'css first: the draft has the part.css and a part.json that holds the contract', one.model.state.files['parts/button/part.css'] === css && part( one.model ) !== null && part( one.model ).contract === 'basis@^1.0' );

	const second = one.space;

	typeInto( second, '110%' );
	check( 'a value set in Tokens after the css is in the part.json beside the contract, and the css stays', part( one.model ) !== null && ( part( one.model ).tokens ?? {} )['button.space'] === '110%' && part( one.model ).contract === 'basis@^1.0' && one.model.state.files['parts/button/part.css'] === css );
	typeInto( second, '' );
	check( 'the value taken away while css is in the draft leaves the part.json with the contract for the css', one.model.state.files['parts/button/part.css'] === css && part( one.model ) !== null && part( one.model ).contract === 'basis@^1.0' && part( one.model ).tokens === undefined );
	typeCss( one, '' );
	check( 'and when the css is taken back as well, the draft is the working theme\'s', one.model.isDirty() === false && part( one.model ) === null );
}

{
	// Two questions to the rule that are answered in the wrong order: the answer about the css that was typed first is about a css that is gone
	const w = world();

	w.open( PARTS_CSS(), [ 'looks', 'footer' ] );

	const model = w.h.admin['theme-lab'].model;
	const area = areaOfPart( w, 'footer' );

	typeInto( area, '.footer-wrap { background: url(x.png); }\n' );
	w.rest();
	typeInto( area, '.footer-wrap { gap: 1rem; }\n' );
	w.rest();

	const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/css' } );

	check( 'two questions are out, one for each css that was typed', asked.length === 2 && asked[0].payload.css.indexOf('url') !== -1 && asked[1].payload.css.indexOf('1rem') !== -1 );
	asked[1].callback( { status : 200, responseJSON : { findings : [] } } );
	asked[0].callback( { status : 200, responseJSON : { findings : [ { code : '', params : [], line : null, text : 'No url().' } ] } } );
	check( 'the answer to the first one that comes last does not take the css out of the draft or say its findings at the field', model.state.files['parts/footer/part.css'] === '.footer-wrap { gap: 1rem; }\n' && text( w.mount ).indexOf( 'No url().' ) === -1 );
}

{
	// A working theme that moved while css was typed: the draft is laid over it, the css that was typed stays in its field and in the draft, the parts are the theme's
	const w = world();

	w.open( PARTS_CSS(), [ 'looks', 'footer' ] );

	const model = w.h.admin['theme-lab'].model;

	typeInto( areaOfPart( w, 'footer' ), '.footer-wrap { gap: 3rem; }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	w.reply( 'theme-lab/preview', 409, { code : 'theme-lab_changed' } );
	w.press( OVERWRITE );

	const moved = PART_LIST();

	moved[3].css = '.header-logo { min-height: 48px; }\n';
	w.answer( 200, PARTS_CSS( { stamp : 'stamp-3', partList : moved } ) );

	// The footer is the section that stays open; the header is made when its head is pressed
	visit( w, 'header' );
	check( 'the draft lies over the theme as it is: the css typed in the field of the footer stays there and in the draft, the field of the header says the theme\'s new css', model.state.stamp === 'stamp-3' && areaOfPart( w, 'footer' ).value === '.footer-wrap { gap: 3rem; }\n' && model.state.files['parts/footer/part.css'] === '.footer-wrap { gap: 3rem; }\n' && areaOfPart( w, 'header' ).value === '.header-logo { min-height: 48px; }\n' && model.state.files['parts/header/part.css'] === undefined );
}

{
	// A part is taken away: always hard, in the dialog of the panel Theme with the looks that go with it and the tick of the maintenance mode
	const w = world();

	w.open( PARTS_CSS(), [ 'looks', 'footer' ] );

	const model = w.h.admin['theme-lab'].model;
	const remove = partItem( w, 'footer', T('parts/remove') );

	model.change( 'theme.css', '.x { color: red }\n' );
	fire( remove, 'click' );
	check( 'a draft that stands is not asked about: the removal waits for it, and no dialog is opened', w.dialog() === null && none( w, 'theme-lab/remove-part' ) );
	model.change( 'theme.css', null );

	const levels = [];
	const policy = w.h.admin.mode.policy;

	w.h.admin.mode.policy = function( level ) { levels.push( level ); return policy( level ) };
	fire( remove, 'click' );

	const asked = w.dialog();

	check( 'Remove part opens the dialog of the hard change: it says the part by the label of its group, the standard part the group draws afterwards, the looks that go with it and how many templates name them; nothing is sent', asked !== null && text( asked ).indexOf( w.h.ui.format( T('parts/remove/message'), 'Footer' ) ) !== -1 && text( asked ).indexOf( T('parts/remove/standard') ) !== -1
		&& text( asked ).indexOf( w.h.ui.format( T('parts/remove/looks'), 'footer-wrap.dark' ) ) !== -1 && text( asked ).indexOf( w.h.ui.format( T('parts/remove/named'), 2 ) ) !== -1 && none( w, 'theme-lab/remove-part' ) );
	check( '...it offers the tick of the maintenance mode, ticked, and not the colours of the state; its weight is destructive', fieldsOf( asked ).ticks.length === 1 && fieldsOf( asked ).ticks[0].checked === true && levels.indexOf( 'destructive' ) !== -1 );
	w.press( T('parts/remove/title') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/remove-part' } );

	check( 'Remove sends the group with the hard flag and the tick, on the stamp the screen read', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'footer', hard : true, maintenance : true } ) );

	const told = [];
	const kept = PART_LIST().map( function( one ) { return one.group === 'footer' ? Object.assign( one, { exists : false, css : '', source : null, dropped : [], looks : [] } ) : one } );

	w.h.ui.say = function( words ) { told.push( words ) };
	w.reply( 'theme-lab/remove-part', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-1', maintenance : true, removed : { group : 'footer', files : 2, standard : true }, parts : { section : '{}' }, looks : LOOKS(), uses : USES(), partList : kept, mode : { on : true, may : true } } );
	check( 'the answer takes the part off the screen - the group stays in the list as drawing the standard part, with no Remove -, the stamp is the new one and nothing is in the draft; the sentence says the group draws the standard part and where the state is', findAll( w.mount, function( n ) { return n.id === 'theme-lab-part-remove-footer' } ).length === 0 && model.state.stamp === 'stamp-2' && model.isDirty() === false
		&& told.length === 1 && told[0] === w.h.ui.format( T('parts/removed'), 'Footer' ) );
}

{
	// The part of a group whose feature is off: the sentence says nothing draws the group afterwards; a refusal of the server is said and the panel is read anew after a change that began
	const w = world();

	w.open( PARTS(), [ 'looks', 'countdown' ] );
	fire( partItem( w, 'countdown', T('parts/remove') ), 'click' );
	check( 'the dialog of a part that rests says that its feature is off and nothing draws the group afterwards; there are no looks to name', text( w.dialog() ).indexOf( T('parts/remove/off') ) !== -1 && text( w.dialog() ).indexOf( T('parts/remove/standard') ) === -1 && text( w.dialog() ).indexOf( w.h.ui.format( T('parts/remove/looks'), '' ) ) === -1 );
	w.press( T('parts/remove/title') );

	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	w.reply( 'theme-lab/remove-part', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-2', maintenance : null, removed : { group : 'countdown', files : 2, standard : false }, parts : {}, looks : LOOKS(), uses : USES(), partList : PART_LIST().filter( function( one ) { return one.group !== 'countdown' } ), mode : { on : false, may : true } } );
	check( 'and the answer says it', told.length === 1 && told[0] === w.h.ui.format( T('parts/removed/off'), 'countdown' ) );

	const failed = world();

	failed.open( PARTS(), [ 'looks', 'footer' ] );
	fire( partItem( failed, 'footer', T('parts/remove') ), 'click' );
	failed.press( T('parts/remove/title') );
	failed.reply( 'theme-lab/remove-part', 409, { error : 'x', code : 'theme-lab_no_part', params : [ 'footer' ] } );
	check( 'a refusal of the server is said with its words and the panel is not read anew for a change that did not begin', failed.requests.every( function( r ) { return r.action !== 'theme-lab/list' } ) );
	fire( partItem( failed, 'footer', T('parts/remove') ), 'click' );
	failed.press( T('parts/remove/title') );
	failed.reply( 'theme-lab/remove-part', 500, { error : 'x', code : 'theme-lab_x', state : '20260101000000-3' } );
	check( '...and a change that failed after it began, with a state saved, reads the panel anew', failed.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
}

{
	// A website with no part in its working theme says so
	const w = world();

	w.open( PARTS( { partList : [] } ), [ 'looks', 'section', 'section-wrap', 'regular', 'css' ] );
	check( 'a working theme with no part says there is nothing to show of it in the tab Part, and has nothing to take away', text( w.mount ).indexOf( T('component/none') ) !== -1 && findAll( w.mount, function( n ) { return /^theme-lab-part-remove-/.test( n.id ) } ).length === 0 );
}

// --- L. Take from a theme --------------------------------------------------------------------------------------------------

const SOURCES = function() {
	return [
		{ kind : 'shipped', key : 'nino', version : '1.0.0', name : 'Nino', license : 'MIT', original : true },
		{ kind : 'own', key : 'stock', version : '1.1.0', name : '', license : '' },
	];
};
const SOURCE_PARTS = function() {
	return { source : { kind : 'own', key : 'stock', version : '1.1.0', name : 'Stock', license : '' }, mode : { on : false, may : true, design : false }, parts : [
		{ group : 'footer', label : 'Footer', known : true, has : true, mine : [ 'footer-wrap.dark' ], mods : [ { component : 'footer-wrap', word : 'round' } ], named : 3, contract : 'basis@^1.0', tokens : 0, css : false, standard : {}, looks : [ { component : 'footer-wrap', look : 'mine', label : 'Mine', taken : false, refused : '' }, { component : 'footer-ghost', look : 'g', label : '', taken : false, refused : 'component' } ] },
		{ group : 'countdown', label : '', known : false, has : false, mine : [], contract : 'countdown@^1.0', tokens : 1, css : true, standard : {}, looks : [] },
		{ group : 'section', label : 'Section', known : true, has : true, mine : [ 'section-wrap.band' ], contract : 'basis@^1.0', tokens : 0, css : true, standard : {}, looks : [ { component : 'section-wrap', look : 'band', label : '', taken : true, refused : '' } ] },
	] };
};
const selectOf = function( w, key ) { return findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' } )[key === 'source' ? 0 : 1] };
const choose = function( select, value ) { select.value = value; fire( select, 'change' ) };
// The button of the dialog in the tab Part of the component that is open
const takeOf = function( w, group ) { return partItem( w, group === 'parts' || group === 'looks' ? 'footer' : group, T('bar/take') ) };

{
	// The dialog is in both areas, asks the themes there are to take from, and offers a part or a look of the one that is chosen
	const w = world();

	w.open( PARTS(), [ 'looks', 'footer' ] );
	w.requests.length = 0;
	check( 'the menu Part of a group has the item Take from a theme', takeOf( w, 'parts' ) !== undefined && takeOf( w, 'parts' ).textContent.trim() === T('bar/take') );
	check( '...and it asks nothing until it is pressed', none( w, 'theme-lab/sources' ) && w.h.admin['theme-lab'].model.isDirty() === false );

	const told = [];

	w.h.ui.say = function( words, options ) { told.push( words ) };
	takeOf( w, 'parts' ).click();
	check( 'pressed, it asks the sources, with nothing else in the request', w.requests.length === 1 && w.requests[0].action === 'theme-lab/sources' && JSON.stringify( w.requests[0].payload ) === '{}' && w.dialog() === null );
	w.answer( 200, { sources : SOURCES() } );

	const dialog = w.dialog();
	const options = Array.from( findAll( selectOf( w, 'source' ), function( n ) { return n.tagName === 'OPTION' } ) ).map( function( n ) { return n.textContent } );

	check( 'the dialog says what it does and has two choices; the sources are every theme the answer lists, with the name - or the key - its kind and its version', dialog !== null && text( dialog ).indexOf( T('take/message') ) !== -1 && JSON.stringify( options ) === JSON.stringify( [ T('take/source/choose'), w.h.ui.format( T('take/source/option'), 'Nino', T('take/kind/shipped'), '1.0.0' )+ ' '+ T('take/source/original'), w.h.ui.format( T('take/source/option'), 'stock', T('take/kind/own'), '1.1.0' ) ] ) );
	check( '...what to take waits for the choice of the theme', findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ).length === 1 );

	choose( selectOf( w, 'source' ), 'own:stock' );
	check( 'a theme that is chosen is asked what it has: its kind and key and nothing else', w.requests.length === 1 && w.requests[0].action === 'theme-lab/source' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { kind : 'own', key : 'stock' } ) );
	w.answer( 200, SOURCE_PARTS() );

	const what = Array.from( findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ) ).map( function( n ) { return [ n.value, n.textContent ] } );

	check( 'what is of the component that is open comes first - its part, then its looks - and then the rest, the parts before the looks; a part whose feature is off says so, a look that is taken already says so; the look says its label', JSON.stringify( what ) === JSON.stringify( [
		[ 'part:footer', w.h.ui.format( T('take/what/part'), 'Footer' ) ],
		[ 'look:footer-wrap.mine', w.h.ui.format( T('take/what/look'), 'footer-wrap.mine' )+ ' (Mine)' ], [ 'look:footer-ghost.g', w.h.ui.format( T('take/what/look'), 'footer-ghost.g' )+ ' - '+ T('take/what/refused/component') ],
		[ 'part:countdown', w.h.ui.format( T('take/what/part'), 'countdown' )+ ' '+ T('take/what/off') ], [ 'part:section', w.h.ui.format( T('take/what/part'), 'Section' ) ],
		[ 'look:section-wrap.band', w.h.ui.format( T('take/what/look'), 'section-wrap.band' )+ ' '+ T('take/what/taken') ],
	] ) );
	check( '...and no path of the disk is in the dialog: the words are the group, the component and the look', text( w.dialog() ).indexOf( 'parts/' ) === -1 && text( w.dialog() ).indexOf( '.css' ) === -1 );

	// A part: the hard dialog of the panel Theme, with what goes with the part that is replaced; nothing is sent before it is said yes
	choose( selectOf( w, 'what' ), 'part:footer' );
	w.press( T('take/submit') );

	const hard = w.dialog();

	check( 'a part is taken in the dialog of the hard change: the group and the theme, that a state is saved first, and the looks of the own part that go - nothing is sent', hard !== null && text( hard ).indexOf( w.h.ui.format( T('take/part/message'), 'Footer', 'Stock' ) ) !== -1 && text( hard ).indexOf( T('take/part/replaces') ) !== -1
		&& text( hard ).indexOf( w.h.ui.format( T('take/part/looks'), 'footer-wrap.dark' ) ) !== -1 && text( hard ).indexOf( w.h.ui.format( T('take/part/named'), 3 ) ) !== -1 && text( hard ).indexOf( T('take/part/off') ) === -1 && none( w, 'theme-lab/take' ) && fieldsOf( hard ).ticks.length === 1 );
	check( '...and the additions of the own part that go, named by the component and the word of the lab, as the looks are: a part with none says nothing of them', text( hard ).indexOf( w.h.ui.format( T('take/part/mods'), 'footer-wrap.'+ own.en['/_admin/theme-lab/mod-word/round'] ) ) !== -1 && T('take/part/mods') !== '' && T('take/part/mods') !== T('take/part/looks') );
	w.press( T('take/part/title') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/take' } );

	check( 'yes sends the words and the hard flag with the tick, on the stamp the screen read: no path', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', kind : 'own', key : 'stock', group : 'footer', component : '', look : '', hard : true, maintenance : true, how : '' } ) );

	const after = PART_LIST();

	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-1', maintenance : true, taken : { group : 'footer', component : '', look : '', source : { key : 'stock', name : 'Stock', version : '1.1.0' } }, part : { group : 'footer', word : 'applies', why : '', have : '', dropped : [] }, parts : { section : '{}' }, looks : LOOKS(), uses : USES(), partList : after, mode : { on : true, may : true } } );
	check( 'the answer is the new stamp and the parts anew, the sentence says the part and the theme and that the state is kept; nothing is left to save', w.h.admin['theme-lab'].model.state.stamp === 'stamp-2' && w.h.admin['theme-lab'].model.isDirty() === false && told.length === 1
		&& told[0] === w.h.ui.format( T('take/taken/part'), 'Footer', 'Stock' )+ ' '+ T('take/taken/state') );
}

{
	// Import from theme in the bar of the area Styles: the same dialog as the button of a group, over the table with no group first and in the view of a group with that group first; a draft that stands makes it wait
	const w = world();
	const told = [];

	w.open( PARTS(), [ 'looks' ] );
	w.requests.length = 0;
	w.h.ui.say = function( words ) { told.push( words ) };

	const take = function() { return findAll( w.mount, function( n ) { return n.id === 'theme-lab-bar-take' } )[0] };
	const firsts = function() { return findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.value } ) };

	check( 'the button of the bar asks nothing until it is pressed, and the table has no button of its own for it', none( w, 'theme-lab/sources' ) && take().textContent.trim() === T('bar/take') && findAll( w.mount, function( n ) { return n.id === 'theme-lab-take' } ).length === 0 );
	take().click();
	check( 'pressed over the table, it asks the sources, with nothing else in the request', w.requests.length === 1 && w.requests[0].action === 'theme-lab/sources' && JSON.stringify( w.requests[0].payload ) === '{}' );
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );
	check( 'over the table no group comes first: the parts of the theme in its order, then its looks', firsts().join() === 'part:footer,part:countdown,part:section,look:footer-wrap.mine,look:footer-ghost.g,look:section-wrap.band' );
	w.press( Nino_cancel( w ) );

	fire( rowOpen( w, 'section' ), 'click' );
	w.requests.length = 0;
	take().click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );
	check( 'in the view of a group the parts and the looks of that group come first', firsts().join() === 'part:section,look:section-wrap.band,part:footer,part:countdown,look:footer-wrap.mine,look:footer-ghost.g' );
	w.press( Nino_cancel( w ) );

	w.h.admin['theme-lab'].model.change( 'theme.css', '.x { color: red }\n' );
	told.length = 0;
	w.requests.length = 0;
	take().click();
	check( 'a draft that stands makes it wait: the sentence says so and nothing is asked', told[0] === T('take/wait') && none( w, 'theme-lab/sources' ) );
}

{
	// The row Page of the table follows the css that was saved: the table is drawn after the area of the css took the answer
	const w = world();

	w.open( LISTED( { css : '' } ), [ 'looks', 'page', 'page', 'regular', 'css' ] );

	const model = w.h.admin['theme-lab'].model;
	const area = findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' } )[0];

	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	typeInto( area, '.b { color: blue }\n' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the row Page says its own css where the css is in the draft', tableCells( rowOpen( w, 'page' ) )[2].indexOf( T('components/summary/css') ) !== -1 );
	model.save( function() {} );
	w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', css : '.b { color: blue }\n', parts : {}, looks : LOOKS(), uses : USES() } );
	check( '...and right after the save, with the table in view and no reload', model.isDirty() === false && tableCells( rowOpen( w, 'page' ) )[2].indexOf( T('components/summary/css') ) !== -1 );
}

{
	// The page without css says none, and a draft with css says it; the counter of the tab Tokens of the page is read when the view is built
	const w = world();

	w.open( LISTED( { tokens : TOKENS().map( function( entry ) { return entry.group === 'page' ? Object.assign( {}, entry, { part : JSON.stringify( { tokens : { radius : '1rem', size : '90%' } } ) } ) : entry } ) } ), [ 'looks', 'page', 'page', 'regular' ] );

	const badgeOf = function( one ) {
		const badge = findAll( tabsOf( one, 'page' )[0], function( n ) { return String( n.className ).indexOf('nino-admin-tab-badge') !== -1 } )[0];
		return badge === undefined ? '' : badge.textContent;
	};

	check( 'the tab Tokens of the page has the counter of the tokens the page sets, when the editor is built', badgeOf( w ) === '2' );
}

{
	// An old address opened while the lab is open lands on the new place
	[ [ [ 'page' ], 'looks,page,page,regular', 'tokens' ], [ [ 'css' ], 'looks,page,page,regular,css', 'css' ], [ [ 'components', 'section', 'looks' ], 'looks,section', '' ] ].forEach( function( one ) {

		const w = world();

		w.open( LISTED(), [ 'details' ] );
		w.h.router.go( 'theme-lab', one[0] );
		w.h.admin['theme-lab'].showCurrent();

		const group = one[1].split(',')[1];
		const base = group === 'page' ? 'theme-lab-editor-page-page-regular-' : 'theme-lab-component-'+ group+ '-';
		const tab = findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf( base ) === 0 && n.getAttribute('aria-selected') === 'true' } ).map( function( n ) { return n.id.slice( base.length ) } ).join();

		check( 'the address #theme-lab/'+ one[0].join('/')+ ' opened while the lab is open lands on #theme-lab/'+ one[1].replace( /,/g, '/' )+ ( one[2] === '' ? ', the list of its looks with no tab' : ', tab '+ one[2] ), w.h.router.current().parts.join() === one[1] && w.h.admin['theme-lab'].model.state.area === 'looks' && tab === one[2] );
	} );
}

{
	// Import from theme in the page: no group comes first
	const w = world();

	w.open( PARTS(), [ 'looks', 'page' ] );
	w.requests.length = 0;

	const take = findAll( w.mount, function( n ) { return n.id === 'theme-lab-bar-take' } )[0];

	take.click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );
	check( 'pressed in the page, the dialog of the themes offers no group first: the order is the one over the table', findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.value } ).join() === 'part:footer,part:countdown,part:section,look:footer-wrap.mine,look:footer-ghost.g,look:section-wrap.band' );
}

{
	// A part whose feature is off: the dialog says it comes along and rests; the answer says what the build makes of it
	const w = world();
	const told = [];

	w.open( PARTS(), [ 'looks', 'footer' ] );
	w.requests.length = 0;
	w.h.ui.say = function( words ) { told.push( words ) };
	takeOf( w, 'parts' ).click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );
	choose( selectOf( w, 'what' ), 'part:countdown' );
	w.press( T('take/submit') );
	check( 'the dialog of a part whose feature is off says that it comes along and rests', text( w.dialog() ).indexOf( T('take/part/off') ) !== -1 && text( w.dialog() ).indexOf( T('take/part/looks').slice( 0, 6 ) ) === -1 );
	w.press( T('take/part/title') );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-2', maintenance : null, taken : { group : 'countdown', component : '', look : '', source : { key : 'stock', name : 'Stock', version : '1.1.0' } }, part : { group : 'countdown', word : 'absent', why : '', have : '', dropped : [] }, parts : {}, looks : LOOKS(), uses : USES(), partList : PART_LIST(), mode : { on : false, may : true } } );
	check( 'and the answer says the part rests: its feature is off', told.length === 1 && told[0].indexOf( T('take/rests/absent') ) !== -1 && told[0].indexOf( w.h.ui.format( T('take/taken/part'), 'countdown', 'Stock' ) ) === 0 );
}

{
	// What the dialog tells beforehand: a look the kernel would refuse is greyed out with its reason and is not the one that is chosen first; the word of a part that rests by its version has the contract
	// and the version; a refusal after a change began tells the mode and reads the theme anew
	const w = world();
	const told = [];
	const modes = [];

	w.open( PARTS(), [ 'looks', 'footer' ] );
	w.requests.length = 0;
	w.h.admin.mode.maintenance = function( on ) { modes.push( on ) };
	w.h.ui.say = function( words ) { told.push( words ) };
	takeOf( w, 'parts' ).click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );

	const ghost = findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' && n.value === 'look:footer-ghost.g' } )[0];
	const mine = findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' && n.value === 'look:footer-wrap.mine' } )[0];

	check( 'a look of a component the group has none of is greyed out, with its reason in the label; a look the kernel takes is not', ghost.disabled === true && ghost.textContent.indexOf( T('take/what/refused/component') ) !== -1 && mine.disabled !== true );

	choose( selectOf( w, 'what' ), 'part:footer' );
	w.press( T('take/submit') );
	w.press( T('take/part/title') );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-4', maintenance : null, taken : { group : 'footer', component : '', look : '', source : { key : 'stock', name : 'Stock', version : '1.1.0' } }, part : { group : 'footer', word : 'rests', why : 'version', have : '1.0.3', contract : 'basis@^9.0', dropped : [] }, parts : {}, looks : LOOKS(), uses : USES(), partList : PART_LIST(), mode : { on : false, may : true } } );
	check( 'a part that rests by its version says the contract it names and the version the website has', told.length === 1 && told[0].indexOf( w.h.ui.format( T('take/rests/version'), 'basis@^9.0', '1.0.3' ) ) !== -1 && told[0].indexOf( '%s' ) === -1 );

	// A look taken into a part that rests: the sentence says the part rests
	takeOf( w, 'parts' ).click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );
	choose( selectOf( w, 'what' ), 'look:footer-wrap.mine' );
	w.press( T('take/submit') );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-3', hard : false, state : '', maintenance : null, taken : { group : 'footer', component : 'footer-wrap', look : 'mine', source : { key : 'stock', name : 'Stock', version : '1.1.0' } }, part : { group : 'footer', word : 'rests', why : 'feature', have : '', contract : 'nothing@^1.0', dropped : [] }, parts : {}, looks : LOOKS(), uses : USES(), partList : PART_LIST(), mode : { on : false, may : true } } );
	check( 'the sentence of a look taken into a part that rests says that the part is inactive', told.length === 2 && told[1] === w.h.ui.format( T('take/taken/look'), 'footer-wrap.mine', 'Stock' )+ ' '+ T('take/rests/feature') );

	// A refusal after the change began: the mode is told - the screen learns it from the answer - and the theme is read anew
	takeOf( w, 'parts' ).click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );
	choose( selectOf( w, 'what' ), 'part:footer' );
	w.press( T('take/submit') );
	w.press( T('take/part/title') );
	w.reply( 'theme-lab/take', 409, { error : 'x', code : 'theme_fault', params : [ 'parts/footer/part.json', 'looks' ], state : '20260101000000-5', mode : { on : true, may : true } } );
	check( 'a refusal after the state was saved tells the mode the answer carries and reads the panel anew', modes.indexOf( true ) !== -1 && w.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
}

{
	// A look: soft, no hard dialog; a word the part has asks the question, replace sends how
	const w = world();
	const told = [];

	w.open( PARTS(), [ 'looks', 'section' ] );
	w.requests.length = 0;
	w.h.ui.say = function( words ) { told.push( words ) };
	takeOf( w, 'section' ).click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, SOURCE_PARTS() );
	check( 'what is of the component that is open comes first: its part and its look, before the rest', findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ).slice( 0, 2 ).map( function( n ) { return n.value } ).join() === 'part:section,look:section-wrap.band' );
	choose( selectOf( w, 'what' ), 'look:section-wrap.band' );
	w.press( T('take/submit') );

	const first = w.requests.find( function( r ) { return r.action === 'theme-lab/take' } );

	check( 'a look is sent at once, soft - no hard flag, no tick - with its group, component and word', first !== undefined && JSON.stringify( first.payload ) === JSON.stringify( { stamp : 'stamp-1', kind : 'own', key : 'stock', group : 'section', component : 'section-wrap', look : 'band', hard : false, maintenance : false, how : '' } ) );
	w.reply( 'theme-lab/take', 409, { error : 'x', code : 'theme-lab_taken', params : [ 'section-wrap.band' ] } );

	const asked = w.dialog();

	check( 'a look the part has asks the question with the weight destructive: replace it, or leave it; nothing else is sent', asked !== null && text( asked ).indexOf( w.h.ui.format( T('take/look/replace'), 'section-wrap.band', 'Stock' ) ) !== -1 && none( w, 'theme-lab/take' ) );
	w.press( T('take/look/replace/yes') );

	const second = w.requests.find( function( r ) { return r.action === 'theme-lab/take' } );

	check( 'yes sends the same words with how replace', second !== undefined && second.payload.how === 'replace' && second.payload.look === 'band' && second.payload.hard === false );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-2', hard : false, state : '', maintenance : null, taken : { group : 'section', component : 'section-wrap', look : 'band', source : { key : 'stock', name : 'Stock', version : '1.1.0' } }, part : { group : 'section', word : 'applies', why : '', have : '', dropped : [] }, parts : { section : '{}' }, looks : LOOKS(), uses : USES(), partList : PART_LIST(), mode : { on : false, may : true } } );
	check( 'the answer is the new stamp, the sentence says the look and the theme and no state - there is none', w.h.admin['theme-lab'].model.state.stamp === 'stamp-2' && told.length === 1 && told[0] === w.h.ui.format( T('take/taken/look'), 'section-wrap.band', 'Stock' ) && w.dialog() === null );
}

{
	// What stops it: a draft that stands, no theme to take from, a theme that is gone, a stamp that moved, a refusal of the check
	const w = world();
	const told = [];

	w.open( PARTS(), [ 'looks', 'footer' ] );
	w.requests.length = 0;
	w.h.ui.say = function( words ) { told.push( words ) };
	w.h.admin['theme-lab'].model.change( 'theme.css', '.x { color: red }\n' );
	takeOf( w, 'parts' ).click();
	check( 'a draft that stands makes the dialog wait: the sentence says so and nothing is asked', told[0] === T('take/wait') && none( w, 'theme-lab/sources' ) );
	w.h.admin['theme-lab'].model.change( 'theme.css', null );
	told.length = 0;
	takeOf( w, 'parts' ).click();
	w.answer( 200, { sources : [] } );
	check( 'with no other theme the sentence says there is none, and no dialog is drawn', told.length === 1 && told[0] === T('take/none') && w.dialog() === null );
	takeOf( w, 'parts' ).click();
	w.answer( 500, { error : 'x' } );
	check( 'a list that cannot be read is said with the sentence of the panel', told.length === 2 && told[1] !== T('take/none') && w.dialog() === null );

	takeOf( w, 'parts' ).click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 409, { error : 'x', code : 'theme_source', params : [ 'stock' ] } );
	check( 'a theme that is gone is said at the field, and what to take stays with nothing to take', findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ).length === 1 && w.dialog() !== null );
	choose( selectOf( w, 'source' ), 'own:stock' );
	choose( selectOf( w, 'source' ), 'shipped:nino' );
	check( 'a choice that goes on drops the answer of the one before: only the theme chosen last is asked for its parts and shown', w.requests.length === 2 );
	w.reply( 'theme-lab/source', 200, SOURCE_PARTS() );
	check( '...the late answer of the first choice is not shown', findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ).length === 1 );
	w.reply( 'theme-lab/source', 200, SOURCE_PARTS() );
	check( '...the answer to the last one is', findAll( selectOf( w, 'what' ), function( n ) { return n.tagName === 'OPTION' } ).length === 6 );

	choose( selectOf( w, 'what' ), 'look:footer-wrap.mine' );
	w.press( T('take/submit') );
	w.reply( 'theme-lab/take', 409, { error : 'x', code : 'theme-lab_changed' } );
	check( 'a stamp that moved closes the dialog and reads the panel anew, as any change does', w.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
}

// --- M. the area Blocks ------------------------------------------------------------------------------------------------------

const ENTRY = function( key, side, extra ) {
	return Object.assign( { key : key, name : 'Name of '+ key, names : { en_US : 'Name of '+ key }, description : '', descriptions : { en_US : '' }, category : side === 'page' ? 'content' : side, side : side, variants : 0, rank : 900, unlisted : false, state : 'ok', why : '', hides : [], looks : [] }, extra ?? {} );
};
const NAMEDBY = function( pages, templates ) { return { pages : pages, frames : 0, last : 0, other : 0, calls : 0, templates : templates, more : 0 } };
const BLOCKS = function( extra ) {
	return ANSWER( Object.assign( {
		locales : [ 'en_US', 'de_DE' ], native : 'en_US', mode : { on : false, may : true },
		blockMeta : { categories : [ 'intro', 'content', 'trust' ], limits : { name : 80, description : 300, key : 40, id : 32 }, shell : true },
		// The order of the answer: by the name of the side - footer, header, page - as the server sorts them
		blocks : [ ENTRY( 'bottom-bar', 'footer' ), ENTRY( 'top-bar', 'header' ), ENTRY( 'big-hero', 'page', { category : 'intro', hides : [ { origin : 'basis', label : 'Basic components' } ] } ), ENTRY( 'used-one', 'page' ) ],
		uses : { known : true, looks : {}, bare : {}, blocks : { 'used-one' : NAMEDBY( 2, [ 'page-home', 'page-contact' ] ) } },
	}, extra ?? {} ) );
};

// The variants of a block: block.tpl and the forms of the block, one sheet for each, and the ways to make, rename, order and remove them
// block.tpl is the standard form unless the form says it is not: extra is { standard, concealed }
const FORM = function( name, label, missing, extra ) { return Object.assign( { name : name, label : label, labels : label === '' ? {} : { en_US : label, de_DE : label }, missing : missing ?? [], standard : name === '', concealed : false }, extra ?? {} ) };
const PREISE = function( extra, forms, named ) {

	const list = forms ?? [ FORM( '', 'Three' ), FORM( 'vier', 'Four' ), FORM( 'drei-eins', 'Three plus one', [ 'countdown' ] ) ];

	return BLOCKS( Object.assign( {
		blocks : [ ENTRY( 'preise', 'page', { variants : list.length > 0 ? list.length - 1 : 0, forms : list } ), ENTRY( 'used-one', 'page' ) ],
		uses : { known : true, looks : {}, bare : {}, blocks : { preise : NAMEDBY( 1, [ 'page-vier' ] ) }, forms : { preise : named ?? { vier : NAMEDBY( 1, [ 'page-vier' ] ) } } },
	}, extra ?? {} ) );
};
// The window of the pool: the dialog that is open and has the class of the pool
const lightbox = function( w ) { return w.h.dialogs.filter( function( one ) { return one.open === true && String( one.className ).split(' ').indexOf('theme-lab-pool-lightbox') !== -1 } ).pop() };
const idOf = function( w, id ) { return findAll( w.mount, function( n ) { return n.id === id } )[0] ?? ( lightbox( w ) !== undefined ? findAll( lightbox( w ), function( n ) { return n.id === id } )[0] : undefined ) };
// The rows of the table of the forms of a block, block.tpl first; the name of the form of a row is '' for block.tpl ('-' is its row key)
const formRows = function( w ) { return findAll( findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-block-forms') !== -1 } )[0] ?? element('div'), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ) };
const formNameOf = function( row ) { return row.dataset.row === '-' ? '' : row.dataset.row };
// A button of the row of a form: its id is the key of the block and the name of the variant; the buttons of the menu are in the row while their dialog is open - pressItem() presses one by its name
const pressForm = function( w, key, form, name ) { return pressItem( w, form === '' ? '-' : form, name ) };
// Set as standard is the button in the cell of the mark of the row of a form: its id is the key of the block and the name of the variant
const pressStandard = function( w, key, form ) {

	const one = idOf( w, 'theme-lab-variant-standard-'+ key+ ( form === '' ? '' : '-'+ form ) );

	if( one !== undefined )
		fire( one, 'click' );

	return one !== undefined;
};
// The drawing of an icon: the names of the shapes it is made of with their coordinates. A button has the icon that is asked for where it has the drawing of that one
const drawing = function( node ) { return findAll( node, function( n ) { return n.getAttribute !== undefined && String( n.tagName ).toLowerCase() !== 'svg' && n.parentNode !== undefined && String( n.parentNode.tagName ).toLowerCase() !== 'button' } ).map( function( n ) { return String( n.tagName ).toLowerCase()+ ':'+ [ 'd', 'x1', 'y1', 'cx', 'x', 'points' ].map( function( a ) { return n.getAttribute( a ) } ).join(',') } ).join('|') };
const hasIcon = function( w, node, name ) { return drawing( node ) !== '' && drawing( node ) === drawing( w.h.Nino.adminUi.icon( name ) ) };
const rowOf = function( w, key ) { return findAll( w.mount, function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === key } )[0] };
// The search over the table of the blocks
const blockSearch = function( w ) { return findAll( findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-table') !== -1 } )[0], function( n ) { return n.tagName === 'INPUT' && n.type === 'search' } )[0] };
const rowKeys = function( w ) { return findAll( findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-table') !== -1 } )[0], function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ).map( function( n ) { return n.dataset.row } ) };
// What a node says with what is in it, on one line: the stand-in keeps the text of a node in its text nodes
const flat = function( node ) { return [ node ].concat( findAll( node, function() { return true } ) ).map( function( n ) { return n.textContent } ).join('').trim() };
// The rows of the list of a place: the table that holds them is the one of the area Header & footer
const placeRowsOf = function( w ) { return findAll( findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-frames-place') !== -1 } )[0] ?? element('div'), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ) };
const cellsOf = function( row ) { return findAll( row, function( n ) { return n.tagName === 'TD' } ).map( flat ) };
const menuOf = function( row ) { return findAll( row, function( n ) { return n.getAttribute !== undefined && n.getAttribute('aria-haspopup') === 'menu' } )[0] };
const itemsOf = function( row ) { return findAll( row, function( n ) { return n.getAttribute !== undefined && n.getAttribute('role') === 'menuitem' } ) };
// A button of the menu of a row is in the page only while its press is handled: the menu is opened and the item that has the name is pressed
const pressItem = function( w, key, name ) {

	fire( menuOf( rowOf( w, key ) ), 'click' );

	const item = itemsOf( rowOf( w, key ) ).find( function( one ) { return flat( one ) === name } );

	if( item !== undefined )
		fire( item, 'click' );

	return item !== undefined;
};
// Delete is the icon at the end of the row of a block
const pressRemove = function( w, key ) { fire( findAll( rowOf( w, key ), function( n ) { return n.id === 'theme-lab-block-remove-'+ key } )[0], 'click' ) };
// The variants of a block are a view of their own: the table is left for it
const openVariants = function( w, key ) { fire( idOf( w, 'theme-lab-block-variants-'+ key ), 'click' ) };

{
	// The area is a table over the whole width: the blocks of the pages first, then the headers and the footers, each with its name and key, its kind, its variants and the templates that name it - none, the
	// templates, or unknown where nobody answers - and the hint of a hidden block
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );

	const said = text( w.mount );
	const heads = findAll( findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-table') !== -1 } )[0], function( n ) { return n.tagName === 'TH' } ).map( flat ).filter( function( one ) { return one !== '' } );

	check( 'the area Blocks is a table with the columns Name, Slug, Kind, Variants, Hidden and Used in, one row for each block of the pages, none for a header or a footer', heads.join() === [ T('blocks/col/name'), T('blocks/col/slug'), T('blocks/col/kind'), T('blocks/col/variants'), T('blocks/col/unlisted'), T('blocks/col/used') ].join() && rowKeys( w ).join() === 'big-hero,used-one' && rowOf( w, 'top-bar' ) === undefined && rowOf( w, 'bottom-bar' ) === undefined );
	check( '...the name of a block alone in its first cell, its slug in the second one as code, and its kind: the category of a block of a page', cellsOf( rowOf( w, 'big-hero') )[0].indexOf( 'Name of big-hero' ) !== -1 && cellsOf( rowOf( w, 'big-hero') )[1] === 'big-hero' && findAll( rowOf( w, 'big-hero' ), function( n ) { return n.tagName === 'CODE' && flat( n ) === 'big-hero' } ).length === 1 && findAll( findAll( rowOf( w, 'big-hero' ), function( n ) { return n.tagName === 'TD' } )[0], function( n ) { return n.tagName === 'CODE' } ).length === 0 && findAll( findAll( rowOf( w, 'big-hero' ), function( n ) { return n.tagName === 'TD' } )[1], function( n ) { return n.tagName === 'CODE' && n.className === 'theme-lab-block-key' } ).length === 1 && cellsOf( rowOf( w, 'big-hero' ) )[2] === T('blocks/category/intro') );
	check( '...the name has the form it has in the table of Styles: a strong .theme-lab-component-title in a .theme-lab-component-name, and in it the button that opens the forms - the hint that the block hides another stays in that cell', ( function() {

		const name = findAll( findAll( rowOf( w, 'big-hero' ), function( n ) { return n.tagName === 'TD' } )[0], function( n ) { return n.className === 'theme-lab-component-name theme-lab-block-name' } )[0];
		const title = name === undefined ? undefined : findAll( name, function( n ) { return n.tagName === 'STRONG' && n.className === 'theme-lab-component-title' } )[0];

		return name !== undefined && title !== undefined && title.parentNode === name && flat( title ) === 'Name of big-hero' && idOf( w, 'theme-lab-block-variants-big-hero' ).parentNode === title && text( name ).indexOf( w.h.ui.format( T('blocks/hides'), 'Basic components' ) ) !== -1;
	} )() );
	check( '...the button in the name takes the type and the colour of that text, as the name in the table of Styles has them: the rule of the stylesheet says color, font and line-height inherit', ( function() {

		const sheet = fs.readFileSync( path.join( featureDir, 'assets/admin.css' ), 'utf8' ).replace( /\/\*[\s\S]*?\*\//g, '' );
		const rule = /#theme-lab-list \.theme-lab-component-title \.nino-admin-linkbutton\s*\{([^}]*)\}/.exec( sheet );

		return rule !== null && /(?:^|;|\s)color:\s*inherit/.test( rule[1] ) && /(?:^|;|\s)font:\s*inherit/.test( rule[1] ) && /line-height:\s*inherit/.test( rule[1] );
	} )() );
	check( '...what names it: not used for a block nothing names, the names of the templates for one that is named', cellsOf( rowOf( w, 'big-hero' ) )[5] === T('blocks/col/used/none') && cellsOf( rowOf( w, 'used-one' ) )[5] === 'page-home, page-contact' );
	check( '...its forms: the number of them with block.tpl counted, and only the number - a block with no variant has one', cellsOf( rowOf( w, 'big-hero' ) )[3] === '1' && ( function() {

		const x = world();

		x.open( PREISE(), [ 'blocks' ] );

		return cellsOf( rowOf( x, 'preise' ) )[3] === '3' && cellsOf( rowOf( x, 'used-one' ) )[3] === '1';
	} )() );
	check( '...the search over the table reads the labels of the forms, which the column does not list: a label of a form finds its block', ( function() {

		const x = world();

		x.open( PREISE(), [ 'blocks' ] );

		const box = blockSearch( x );

		typeInto( box, 'plus one' );

		return rowKeys( x ).join() === 'preise';
	} )() );
	check( '...and the hint that a block of the theme hides the block of a feature, with the feature\'s name', said.indexOf( w.h.ui.format( T('blocks/hides'), 'Basic components' ) ) !== -1 );
	check( '...each block has Details, Copy to the block pool and Rename in its menu and Delete as the icon at the end of its row, named as the buttons are; there is no Variants button: the name of the block is the button that opens its forms; New block stands in the bar of the lab beside Import from pool, and no button takes a block from a theme', [ 'details', 'pool', 'rename' ].every( function( one ) { return idOf( w, 'theme-lab-block-'+ one +'-big-hero' ) === undefined } )
		&& findAll( rowOf( w, 'big-hero' ), function( n ) { return n.id === 'theme-lab-block-remove-big-hero' } ).length === 1 && findAll( rowOf( w, 'big-hero' ), function( n ) { return n.id === 'theme-lab-block-remove-big-hero' } )[0].getAttribute('aria-label') === T('blocks/remove')
		&& ( fire( menuOf( rowOf( w, 'big-hero' ) ), 'click' ), itemsOf( rowOf( w, 'big-hero' ) ).map( flat ).join() === [ T('blocks/details'), T('pool/copy/title'), T('blocks/rename') ].join() )
		&& idOf( w, 'theme-lab-block-variants-big-hero' ).tagName === 'BUTTON' && flat( idOf( w, 'theme-lab-block-variants-big-hero' ) ) === 'Name of big-hero'
		&& w.h.admin['theme-lab'].blocks.state.lab.lead('make') === idOf( w, 'theme-lab-bar-make' ) && flat( idOf( w, 'theme-lab-bar-make' ) ) === T('bar/make') && idOf( w, 'theme-lab-blocks-take' ) === undefined );
	check( '...Edit is the pencil: its tooltip is the word, its name is the word with the block of its row, and its icon is the pencil', ( function() {

		const x = world();

		x.open( BLOCKS(), [ 'blocks' ] );

		const edit = idOf( x, 'theme-lab-block-edit-used-one' );

		return edit !== undefined && edit.getAttribute('aria-label') === x.h.ui.format( T('blocks/edit/of'), 'Name of used-one' ) && edit.title === T('blocks/edit') && hasIcon( x, edit, 'pencil' );
	} )() );
	check( '...the Edit buttons of two blocks say two different names, each with the block of its own row', ( function() {

		const x = world();

		x.open( BLOCKS(), [ 'blocks' ] );

		const one = idOf( x, 'theme-lab-block-edit-used-one' );
		const other = idOf( x, 'theme-lab-block-edit-big-hero' );

		return one !== undefined && other !== undefined && other.getAttribute('aria-label') === x.h.ui.format( T('blocks/edit/of'), 'Name of big-hero' ) && one.getAttribute('aria-label') !== other.getAttribute('aria-label');
	} )() );
	check( '...the buttons of the row stand in the order Edit, the menu, Delete, all in view: there is no menu behind the menu', ( function() {

		const x = world();

		x.open( BLOCKS(), [ 'blocks' ] );

		const row = rowOf( x, 'used-one' );
		const order = findAll( row, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('role') !== 'menuitem' } ).map( function( n ) { return n.id !== '' ? n.id : n.getAttribute('aria-haspopup') } );

		return order.join() === 'theme-lab-block-variants-used-one,theme-lab-block-edit-used-one,menu,theme-lab-block-remove-used-one';
	} )() );
	check( '...Edit opens what a press on the row opens: the view of the forms of the block, no editor', ( function() {

		const x = world();

		x.open( BLOCKS(), [ 'blocks' ] );
		fire( idOf( x, 'theme-lab-block-edit-used-one' ), 'click' );

		return findAll( x.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-view') !== -1 } )[0].hidden === false && x.h.router.current().parts.join('/') === 'blocks' && none( x, 'theme-lab/block-open' );
	} )() );
	check( '...Delete is last and the danger button, with the trash icon', ( function() {

		const x = world();

		x.open( BLOCKS(), [ 'blocks' ] );

		const remove = idOf( x, 'theme-lab-block-remove-used-one' );
		const row = findAll( rowOf( x, 'used-one' ), function( n ) { return n.tagName === 'BUTTON' } );

		return row[row.length - 1] === remove && String( remove.className ).indexOf('nino-admin-btn-danger') !== -1 && hasIcon( x, remove, 'trash-2' );
	} )() );
	check( '...New block is in the bar where Blocks is shown and nowhere else: the area Styles hides it, as it hides Import from pool of the blocks', ( function() {

		const x = world();

		x.open( BLOCKS(), [ 'blocks' ] );

		const shown = idOf( x, 'theme-lab-bar-make' ).hidden !== true;

		x.open( BLOCKS(), [ 'looks' ] );

		return shown === true && idOf( x, 'theme-lab-bar-make' ).hidden === true;
	} )() );
	check( '...the website that has no page to show a block on has the hint and no New block', ( function() {

		const x = world();

		x.open( BLOCKS( { blockMeta : { categories : [ 'intro' ], limits : { name : 80, description : 300, key : 40, id : 32 }, shell : false } } ), [ 'blocks' ] );

		return text( x.mount ).indexOf( T('blocks/no-shell') ) !== -1 && idOf( x, 'theme-lab-bar-make' ).hidden === true;
	} )() );
	check( '...the row opens the list of its forms: a press on it - or on the name in it - shows the view of its forms, no editor is opened and the address stays', ( function() {

		const x = world();

		x.open( BLOCKS(), [ 'blocks' ] );
		fire( rowOf( x, 'used-one' ), 'click' );

		const view = findAll( x.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-view') !== -1 } )[0];

		return view.hidden === false && x.h.router.current().parts.join('/') === 'blocks' && none( x, 'theme-lab/block-open' );
	} )() );

	// A block that is hidden is no block of the site: it says why and has no Edit
	const hidden = BLOCKS();
	hidden.blocks.push( ENTRY( 'dead-one', 'page', { state : 'refused', why : 'the root has no id' } ) );

	const x = world();

	x.open( hidden, [ 'blocks' ] );
	check( 'a block the kernel refuses says why in its row and has no Edit, no Variants and no Details, but it can be renamed and taken away - both in the row, as it has no menu', text( x.mount ).indexOf( w.h.ui.format( T('blocks/state/refused'), 'the root has no id' ) ) !== -1 && findAll( x.mount, function( n ) { return n.id === 'theme-lab-block-edit-dead-one' || n.id === 'theme-lab-block-variants-dead-one' } ).length === 0
		&& findAll( x.mount, function( n ) { return n.id === 'theme-lab-block-remove-dead-one' || n.id === 'theme-lab-block-rename-dead-one' } ).length === 2 && menuOf( rowOf( x, 'dead-one' ) ) === undefined );
	check( '...its name is the strong text of the name and no button, the sentence that says why stands under it in the same cell, and its slug is in the slug cell', ( function() {

		const cell = findAll( rowOf( x, 'dead-one' ), function( n ) { return n.tagName === 'TD' } );
		const title = findAll( cell[0], function( n ) { return n.tagName === 'STRONG' && n.className === 'theme-lab-component-title' } )[0];

		return title !== undefined && flat( title ) === 'Name of dead-one' && findAll( title, function( n ) { return n.tagName === 'BUTTON' } ).length === 0 && flat( cell[0] ).indexOf( x.h.ui.format( T('blocks/state/refused'), 'the root has no id' ) ) !== -1 && flat( cell[1] ) === 'dead-one';
	} )() );
	check( '...a press on its row opens no editor', ( function() {

		fire( rowOf( x, 'dead-one' ), 'click' );

		return none( x, 'theme-lab/block-open' ) && x.h.router.current().parts.join('/') === 'blocks';
	} )() );
}

{
	// The choice of the category narrows the table, the search too; both - and the order - are held when the lab is read anew
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );

	const side = idOf( w, 'theme-lab-blocks-category' );

	check( 'the choice of the category has All categories and the categories of the blocks of the pages, and no side: a header or a footer is not a category of this table', findAll( side, function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.value } ).join() === ',intro,content,trust' && idOf( w, 'theme-lab-blocks-side' ) === undefined && findAll( side, function( n ) { return n.tagName === 'OPTION' } )[0].textContent === T('blocks/categories/all') );
	choose( side, 'intro' );
	check( 'a category leaves the blocks of that category', rowKeys( w ).join() === 'big-hero' );
	choose( side, '' );

	typeInto( blockSearch( w ), 'used-o' );
	w.rest();
	check( 'the search reads the name and the key', rowKeys( w ).join() === 'used-one' );

	const quiet = BLOCKS();
	const q = world();

	quiet.blocks.push( ENTRY( 'quiet-one', 'page', { name : 'Plain', names : { en_US : 'Plain' } } ) );
	q.open( quiet, [ 'blocks' ] );
	typeInto( blockSearch( q ), 'quiet' );
	q.rest();
	check( 'the search finds a block by its key where the name has not the key in it', rowKeys( q ).join() === 'quiet-one' );

	choose( idOf( w, 'theme-lab-blocks-category' ), 'content' );
	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, BLOCKS() );
	check( 'the lab read anew has the search and the category as they were, and the table they narrow', rowKeys( w ).join() === 'used-one' && idOf( w, 'theme-lab-blocks-category' ).value === 'content' && blockSearch( w ).value === 'used-o' );
}

{
	// Where nobody answers the finder a block is not said to be unused
	const w = world();

	w.open( BLOCKS( { uses : { known : false, looks : {}, bare : {}, blocks : {} } } ), [ 'blocks' ] );
	check( 'where nobody answers what the pages name the block says it is not known - and not that no page names it', cellsOf( rowOf( w, 'used-one' ) )[5] === T('blocks/col/used/unknown') && text( w.mount ).indexOf( T('blocks/col/used/none') ) === -1 );

	pressRemove( w, 'big-hero' );
	check( '...and Remove is the hard change that says it does not know the pages', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/remove/unknown'), 'big-hero' ) ) !== -1 );
}

{
	// Make: a name and a kind; the answer is the block, and its sheet opens
	const w = world();

	w.h.Nino.admin.workLocale.current = 'de_DE';
	w.open( BLOCKS(), [ 'blocks' ] );
	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-bar-make' } )[0], 'click' );

	const dialog = w.dialog();
	const inputs = findAll( dialog, function( n ) { return n.tagName === 'INPUT' } );
	const kinds = findAll( dialog, function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.value } );

	check( 'Make opens the dialog with the name and the kind: the categories of a page, and not the header and the footer, which are made in their own area', dialog !== null && inputs.length === 1 && kinds.join() === 'intro,content,trust' );
	typeInto( inputs[0], 'Studio banner' );
	w.press( T('blocks/make/submit') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-make' } );

	check( 'the answer sends the name, the side and the category on the stamp the screen read, in the language of the work', sent !== undefined && sent.payload.stamp === 'stamp-1' && sent.payload.name === 'Studio banner' && sent.payload.side === 'page' && sent.payload.category === 'content' && sent.payload.over === false && sent.payload.locale === 'de_DE' );

	// A refusal is said at the field
	w.reply( 'theme-lab/block-make', 409, { error : 'x', code : 'theme-lab_block_name_taken', params : [ 'Studio banner' ], field : 'name' } );
	check( 'a refusal of the server is said in the dialog, which stays open', w.dialog() !== null && text( w.dialog() ).indexOf( 'Studio banner' ) !== -1 );
}

{
	// A block of the header or the footer is made in the list of its place: the kind is fixed by the place, there is no choice of it, and the category is the side itself
	const w = world();

	w.open( BLOCKS(), [ 'frames', 'header' ] );
	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-bar-make' } )[0], 'click' );
	check( 'the dialog of a header has its own title and no choice of the kind', w.dialog() !== null && text( w.dialog() ).indexOf( T('frames/make/header') ) !== -1 && findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' } ).length === 0 );
	typeInto( findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' } )[0], 'Top strip' );
	w.press( T('frames/make/header') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-make' } );

	check( 'a block of the header is made with the side header and the category header', sent !== undefined && sent.payload.side === 'header' && sent.payload.category === 'header' && sent.payload.name === 'Top strip' );
}

{
	// A key a block of a feature holds: the dialog asks, and only a yes sends the word over
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );
	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-bar-make' } )[0], 'click' );
	typeInto( findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' } )[0], 'Hero full' );
	w.press( T('blocks/make/submit') );
	w.reply( 'theme-lab/block-make', 409, { error : 'x', code : 'theme-lab_block_hides', params : [ 'hero-full', 'Basic components' ], field : 'name', hides : [ { origin : 'basis', label : 'Basic components' } ], key : 'hero-full' } );
	check( 'the dialog says that the block of the feature is hidden by the new one, by the label of the feature and the key, and no second request of making is sent', text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/hides/message'), 'Basic components', 'hero-full' ) ) !== -1 && w.requests.filter( function( r ) { return r.action === 'theme-lab/block-make' } ).length === 0 );
	w.press( T('blocks/hides/yes') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-make' } );

	check( 'with the yes the request is sent once more, with over', sent !== undefined && sent.payload.over === true && sent.payload.name === 'Hero full' );
}

{
	// Remove: a block no page names is a question of a removal, sent soft
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );
	pressRemove( w, 'big-hero' );
	check( 'Remove on a block no page names asks the question of a removal and sends nothing', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/remove/message'), 'big-hero' ) ) !== -1 && none( w, 'theme-lab/block-remove' ) );
	w.press( T('blocks/remove/yes') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-remove' } );

	check( '...and sends it soft: no hard flag, no tick', sent !== undefined && sent.payload.hard === false && sent.payload.maintenance === false && sent.payload.key === 'big-hero' && sent.payload.stamp === 'stamp-1' );
	w.reply( 'theme-lab/block-remove', 200, { stamp : 'stamp-2', hard : false } );
	w.reply( 'theme-lab/list', 200, BLOCKS() );
	check( '...the row is gone with the lab read anew: the focus is on the search of the table', w.h.doc.activeElement === blockSearch( w ) );
}

{
	// The details and the short name: once the answer is in and the lab is read anew, the focus is on the menu button of the row
	const w = world();

	const named = BLOCKS();

	named.blocks.forEach( function( one ) { one.names = { en_US : 'Name of '+ one.key, de_DE : 'Name von '+ one.key } } );
	w.open( named, [ 'blocks' ] );
	pressItem( w, 'used-one', T('blocks/details') );
	w.press( T('blocks/details/submit') );
	w.reply( 'theme-lab/block-save', 200, { stamp : 'stamp-2' } );
	w.reply( 'theme-lab/list', 200, BLOCKS() );
	check( 'Details saved: the focus is on the menu button of that row', w.dialog() === null && w.h.doc.activeElement === menuOf( rowOf( w, 'used-one' ) ) );

	const x = world();

	x.open( BLOCKS(), [ 'blocks' ] );
	pressItem( x, 'big-hero', T('blocks/rename') );

	const field = findAll( x.dialog(), function( n ) { return n.tagName === 'INPUT' && n.value === 'big-hero' } )[0];

	field.value = 'big-hero-2';
	x.press( T('blocks/rename/submit') );
	x.reply( 'theme-lab/block-rename', 200, { stamp : 'stamp-2', from : 'big-hero', key : 'big-hero-2' } );

	const moved = BLOCKS();

	moved.blocks.forEach( function( one ) { if( one.key === 'big-hero' ) one.key = 'big-hero-2' } );
	x.reply( 'theme-lab/list', 200, moved );
	check( 'Rename done: the focus is on the menu button of the row of the new key', x.dialog() === null && x.h.doc.activeElement === menuOf( rowOf( x, 'big-hero-2' ) ) );
}

{
	// A block the pages name is a hard change: the dialog of the panel Theme names the pages, offers the tick, and the request carries the hard flag
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );
	pressRemove( w, 'used-one' );

	const asked = w.dialog();

	check( 'Remove on a block that is named opens the dialog of the hard change: it says the block, the number of pages and their names, and that the pages stay as they are; nothing is sent', asked !== null && text( asked ).indexOf( w.h.ui.format( T('blocks/remove/used'), 'used-one', 2, 'page-home, page-contact' ) ) !== -1 && text( asked ).indexOf( T('blocks/remove/pages') ) !== -1 && none( w, 'theme-lab/block-remove' ) );
	check( '...and the tick of the maintenance mode, ticked, as the account may switch it', fieldsOf( asked ).ticks.length === 1 && fieldsOf( asked ).ticks[0].checked === true );
	w.press( T('blocks/remove/yes') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-remove' } );

	check( 'the answer sends the block with the hard flag and the tick, on the stamp the screen read', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', key : 'used-one', hard : true, maintenance : true } ) );
}

{
	// A press on a form in the list of the forms opens its sheet in the editor of the Builder: the address names the block, the host is the level of the lab with the class of a hosted editor, and the adapter
	// makes the requests of the editor the actions of the area
	const w = world();
	const sheet = element('div');
	const known = w.h.doc.getElementById;
	const opened = [];
	const state = { locale : 'en_US', extra : {} };

	sheet.id = 'theme-lab-sheet';
	w.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known( id ) };
	w.h.Nino.admin.workLocale.current = 'en_US';
	w.h.Nino.admin.builder = { editor : { open : function( adapter, response ) { opened.push( { adapter : adapter, response : response } ); return true }, close : function() {}, state : function() { return state } } };
	w.open( BLOCKS(), [ 'blocks' ] );
	openVariants( w, 'used-one' );
	fire( idOf( w, 'theme-lab-variant-edit-used-one' ), 'click' );

	const asked = w.requests.find( function( r ) { return r.action === 'theme-lab/block-open' } );

	check( 'a press on the form in the list of the forms asks the server for the sheet of the block, in the language of the work, and the address of the panel names the block', asked !== undefined && JSON.stringify( asked.payload ) === JSON.stringify( { key : 'used-one', locale : 'en_US' } ) && w.h.router.current().parts.join('/') === 'blocks/used-one' );
	check( '...the host is the level of the lab and carries the class of a hosted editor', sheet.classList.contains('builder-hosted') === true );
	w.reply( 'theme-lab/block-open', 200, { key : 'used-one', side : 'page', stamp : 'stamp-1', name : { en_US : 'Name of used-one' }, template : 'page-home', contentLocale : 'en_US', tree : [] } );

	const adapter = opened[0]?.adapter;

	check( 'the editor is opened with an adapter of the lab: the panel theme-lab, the level theme-lab-sheet, the sources of a block, the key as its code, the name of the block, and no uploads of its own',
		adapter !== undefined && adapter.panel === 'theme-lab' && adapter.level === 'theme-lab-sheet' && adapter.sources === 'block' && adapter.code === 'used-one' && adapter.name === 'Name of used-one' && adapter.template === 'page-home' && adapter.uploads === false && adapter.frameBlock === false );
	check( '...its requests are the actions of the area: save is block-save, with the key and the language of the sheet', ( function() {

		adapter.call( 'save', Object.assign( adapter.base(), { base : 'stamp-1' } ), function() {} );

		const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-save' } );

		return sent !== undefined && sent.payload.key === 'used-one' && sent.payload.locale === 'en_US' && sent.payload.base === 'stamp-1';
	} )() );
	check( '...the address of a step of the sheet is the lab\'s: #theme-lab/blocks, and the way back is the list of the blocks', adapter.href( [ 'blocks', 'x' ] ).indexOf( 'theme-lab' ) !== -1 && JSON.stringify( adapter.back().parts ) === JSON.stringify( [ 'blocks' ] ) );
	check( '...what the editor keeps beside its tree goes with a save: the details of the block and the pictures chosen for its places', ( function() {

		state.extra = { details : { names : { en_US : 'X' } }, ownChosen : { picture : 'abc.png' } };

		const body = { key : 'used-one' };

		adapter.out( 'save', body );

		return JSON.stringify( body.details ) === JSON.stringify( { names : { en_US : 'X' } } ) && JSON.stringify( body.own ) === JSON.stringify( { picture : 'abc.png' } );
	} )() );
}

{
	// The list of the forms: a table with a row for each form, block.tpl first under its label, then each variant with its key, the mark, the switch Hidden and what names it; a form that needs a
	// feature that is off says so and has no sheet
	const w = world();

	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );

	const rows = formRows( w );
	const said = text( w.mount );
	const heads = findAll( findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-block-forms') !== -1 } )[0], function( n ) { return n.tagName === 'TH' } ).map( flat ).filter( function( one ) { return one !== '' } );

	check( 'a block with variants lists its forms as a table, in the order of the answer: block.tpl under its label, then the variants, each with its short name; the columns are Label, Mark, Hidden and Used in', heads.join() === [ T('blocks/forms/col/name'), T('blocks/forms/col/mark'), T('blocks/forms/col/hidden'), T('blocks/col/used') ].join() && rows.map( formNameOf ).join() === ',vier,drei-eins' && text( rows[0] ).indexOf( 'Three' ) !== -1 && text( rows[0] ).indexOf( T('blocks/forms/base') ) !== -1 && text( rows[1] ).indexOf( 'Four' ) !== -1 && text( rows[1] ).indexOf( 'vier' ) !== -1 && text( rows[2] ).indexOf( 'Three plus one' ) !== -1 );
	check( '...what names a form: the templates for the one a page carries, not used for the one nothing names - block.tpl too', cellsOf( rows[1] )[3] === 'page-vier' && cellsOf( rows[2] )[3] === T('blocks/col/used/none') && cellsOf( rows[0] )[3] === T('blocks/col/used/none') );
	check( '...the standard form is marked, and only it; the others have Set as standard in that cell, in view and not in the menu; its switch is off and locked, the others can be switched', cellsOf( rows[0] )[1] === T('blocks/forms/mark/standard') && cellsOf( rows[1] )[1] === T('blocks/forms/standard/set') && cellsOf( rows[2] )[1] === T('blocks/forms/standard/set')
		&& idOf( w, 'theme-lab-variant-hidden-preise' ).disabled === true && idOf( w, 'theme-lab-variant-hidden-preise-vier' ).disabled === false && idOf( w, 'theme-lab-variant-hidden-preise-vier' ).checked === false );
	check( '...a form that needs a feature that is off says which, and has no button to open its sheet; the others have one, the name of the form', text( rows[2] ).indexOf( w.h.ui.format( T('blocks/variants/off'), 'countdown' ) ) !== -1 && idOf( w, 'theme-lab-variant-edit-preise-drei-eins' ) === undefined && idOf( w, 'theme-lab-variant-edit-preise' ).tagName === 'BUTTON' && flat( idOf( w, 'theme-lab-variant-edit-preise-vier' ) ) === 'Four' && idOf( w, 'theme-lab-variant-edit-preise-vier' ).className.indexOf('nino-admin-linkbutton') !== -1 );
	check( '...Up and Down are the icons in view in every row, named with their word and with no form in the name; Up is disabled for block.tpl and the first variant and for nothing else, Down for block.tpl and the last variant', ( function() {

		const named = function( one ) { return idOf( w, 'theme-lab-variant-'+ one ) };

		return [ 'preise', 'preise-vier', 'preise-drei-eins' ].every( function( one ) { return named('up-'+ one) !== undefined && named('down-'+ one) !== undefined && hasIcon( w, named('up-'+ one ), 'arrow-up' ) && hasIcon( w, named('down-'+ one ), 'arrow-down' ) } )
			&& named('up-preise-vier').getAttribute('aria-label') === T('blocks/variants/up') && named('up-preise-vier').title === T('blocks/variants/up') && named('down-preise-vier').getAttribute('aria-label') === T('blocks/variants/down') && named('down-preise-vier').title === T('blocks/variants/down')
			&& named('up-preise').disabled === true && named('up-preise-vier').disabled === true && named('up-preise-drei-eins').disabled === false
			&& named('down-preise').disabled === true && named('down-preise-vier').disabled === false && named('down-preise-drei-eins').disabled === true
			&& findAll( rows[1], function( n ) { return n.tagName === 'BUTTON' } ).map( function( n ) { return n.id } ).filter( function( id ) { return id !== '' } ).join() === 'theme-lab-variant-edit-preise-vier,theme-lab-variant-standard-preise-vier,theme-lab-variant-up-preise-vier,theme-lab-variant-down-preise-vier';
	} )() );
	check( '...Edit, Rename and Delete are in the menu, as the kernel keeps the first two buttons of a row in view and Up and Down are those: the entries are the words of the actions, Delete is last and the danger entry, block.tpl has no Delete, and a form that needs a feature that is off has no Edit', ( function() {

		const items = function( row ) { fire( menuOf( row ), 'click' ); return itemsOf( row ); };
		const first = items( rows[0] );
		const second = items( rows[1] );
		const third = items( rows[2] );

		return first.map( flat ).join() === [ T('blocks/variants/edit'), T('blocks/variants/rename') ].join() && second.map( flat ).join() === [ T('blocks/variants/edit'), T('blocks/variants/rename'), T('blocks/variants/remove') ].join()
			&& third.map( flat ).join() === [ T('blocks/variants/rename'), T('blocks/variants/remove') ].join() && String( second[2].className ).indexOf('nino-admin-menu-item--danger') !== -1
			&& idOf( w, 'theme-lab-variant-pencil-preise-vier' ) === undefined && idOf( w, 'theme-lab-variant-remove-preise-vier' ) === undefined && idOf( w, 'theme-lab-variant-rename-preise-vier' ) === undefined;
	} )() );
	check( '...Edit in the menu does what a press on the row does: the address becomes that of the sheet of its form, for a variant and for block.tpl', ( function() {

		const go = function( open ) {

			const x = world();

			x.open( PREISE(), [ 'blocks' ] );
			openVariants( x, 'preise' );
			open( x );

			return x.h.router.current().parts.join('/');
		};
		const menu = function( form ) { return function( x ) { pressForm( x, 'preise', form, T('blocks/variants/edit') ) } };
		const row = function( at ) { return function( x ) { fire( formRows( x )[at], 'click' ) } };

		return go( menu('vier') ) === 'blocks/preise/vier' && go( menu('vier') ) === go( row( 1 ) ) && go( menu('') ) === 'blocks/preise' && go( menu('') ) === go( row( 0 ) );
	} )() );
	check( '...no button of the list names a form in its name, its tooltip or its entry of the menu: Set as standard has the word alone, and every action is the same word in every row', ( function() {

		const names = [ 'Three', 'Four', 'Three plus one' ];
		const said = findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && ( n.id || '' ).indexOf('theme-lab-variant-edit-') !== 0 && ( n.id || '' ).indexOf('theme-lab-variant-make-') !== 0 } ).concat( rows.reduce( function( all, row ) { return all.concat( itemsOf( row ) ) }, [] ) ).map( function( n ) { return [ n.getAttribute('aria-label') ?? '', n.title ?? '', flat( n ) ].join('|') } );
		const standard = idOf( w, 'theme-lab-variant-standard-preise-vier' );

		return said.length > 8 && said.every( function( one ) { return names.every( function( name ) { return one.indexOf( name ) === -1 } ) } ) && standard.getAttribute('aria-label') === null && flat( standard ) === T('blocks/forms/standard/set') && idOf( w, 'theme-lab-variant-standard-preise-drei-eins' ).getAttribute('aria-label') === null;
	} )() );
	check( '...the view has Make variant', idOf( w, 'theme-lab-variant-make-preise' ) !== undefined && said.indexOf( T('blocks/variants/none') ) === -1 );
	check( '...a variant the finder cannot be asked about is not said to be unused', ( function() {

		const x = world();

		x.open( PREISE( { uses : { known : false, looks : {}, bare : {}, blocks : {}, forms : {} } } ), [ 'blocks' ] );
		openVariants( x, 'preise' );

		return cellsOf( formRows( x )[1] )[3] === T('blocks/col/used/unknown');
	} )() );

	const eight = world();

	eight.open( PREISE( {}, [ FORM( '', 'Three' ) ].concat( [ 'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h' ].map( function( one ) { return FORM( one, 'Form '+ one ) } ) ) ), [ 'blocks' ] );
	openVariants( eight, 'preise' );
	check( 'a block with eight variants says it has the most and offers no Make variant', text( eight.mount ).indexOf( w.h.ui.format( T('blocks/variants/most'), 8 ) ) !== -1 && idOf( eight, 'theme-lab-variant-make-preise' ) === undefined );
}

{
	// The variants of a block are a view of their own under the area: the context bar under the head says the way back, the name and the key, with no row of tabs; the head keeps the strip of the areas and the table is not in view
	const w = world();
	const view = function() { return findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-view') !== -1 } )[0] };
	const main = function() { return findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-main') !== -1 } )[0] };
	const bar = function() { return findAll( w.mount, function( n ) { return String( n.className ) === 'nino-admin-contextbar' } )[0] };
	const model = w.h.admin['theme-lab'].model;

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PREISE(), [ 'blocks' ] );
	check( 'before the variants are opened the table is in view and no context bar stands under the head', main().hidden === false && view().hidden === true && bar() === undefined && model.state.view.row === null && model.state.view.context === null );
	openVariants( w, 'preise' );
	check( 'Variants on a row opens them: the table is out of view, the view is in view, and the context bar of the block stands under the head, which keeps the strip of the areas', main().hidden === true && view().hidden === false && model.state.view.row === null && bar() !== undefined && findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-blocks' } ).length === 1 && formRows( w ).length === 3 );
	check( '...the bar has the way back to Blocks, the name of the block as the title and its key beside it - and not the tools of the preview, which stand in the bar over the preview', ( function() {

		const said = text( bar() );
		const back = findAll( bar(), function( n ) { return String( n.className ).indexOf('nino-admin-back-link') !== -1 } )[0];

		return back !== undefined && flat( back ) === w.h.ui.format( w.h.Nino.adminUi.text('/_admin/common/label/back-to'), T('area/blocks') ) && said.indexOf( 'Name of preise' ) !== -1 && flat( findAll( bar(), function( n ) { return String( n.className ).indexOf('nino-admin-contextbar-code') !== -1 } )[0] ) === 'preise' && findAll( bar(), function( n ) { return n === model.state.view.tools.el } ).length === 0 && findAll( findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-split-bar') !== -1 } )[0], function( n ) { return n === model.state.view.tools.el } ).length === 1;
	} )() );
	check( '...the focus is on the title of the block, where the hand opened the view', w.h.doc.activeElement !== null && w.h.doc.activeElement.tagName === 'H3' && flat( w.h.doc.activeElement ).indexOf( 'Name of preise' ) !== -1 );
	check( '...the head stays: the context bar of the block does not name the panel', bar().dataset.panel === undefined && findAll( w.head, function( n ) { return n.className === 'admin-panel-title' } ).length === 1 && findAll( w.head, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' } ).length === 4 );
	check( '...the address stays the one of the area', w.h.router.current().parts.join('/') === 'blocks' );
	check( '...the reading of the lab anew keeps the view: the table is out of view, the variants are there, the bar says the block', ( function() {

		w.h.admin['theme-lab'].reload();
		w.reply( 'theme-lab/list', 200, PREISE() );

		return main().hidden === true && view().hidden === false && formRows( w ).length === 3 && text( bar() ).indexOf( 'Name of preise' ) !== -1 && model.state.view.row === null;
	} )() );
	check( '...a variant that is made, renamed, ordered or removed ends with the lab read anew, which keeps the view', ( function() {

		fire( idOf( w, 'theme-lab-variant-down-preise-vier' ), 'click' );
		w.reply( 'theme-lab/variant-order', 200, { stamp : 'stamp-2' } );
		w.reply( 'theme-lab/list', 200, PREISE() );

		return view().hidden === false && formRows( w ).length === 3;
	} )() );
	check( '...and the focus is on Edit of the variant that was moved, as the screen read anew has lost it', w.h.doc.activeElement === idOf( w, 'theme-lab-variant-edit-preise-vier' ) );

	// The way back: the table is in view, the focus is on the button that opened the view
	fire( findAll( bar(), function( n ) { return String( n.className ).indexOf('nino-admin-back-link') !== -1 } )[0], 'click' );
	check( 'Back to Blocks shows the table, takes the view and the context bar out of the way, and the focus is on Variants of that block', main().hidden === false && view().hidden === true && bar() === undefined && model.state.view.context === null && w.h.doc.activeElement === idOf( w, 'theme-lab-block-variants-preise' ) );
	check( '...and the tools of the preview stay in the bar over the preview', findAll( findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-split-bar') !== -1 } )[0], function( n ) { return n === model.state.view.tools.el } ).length === 1 );
	check( '...a reading of the lab anew has the table', ( function() {

		w.h.admin['theme-lab'].reload();
		w.reply( 'theme-lab/list', 200, PREISE() );

		return main().hidden === false && view().hidden === true;
	} )() );

	// Another area takes the view away
	openVariants( w, 'preise' );
	w.h.router.set( 'theme-lab', [ 'details' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'another area leaves the variants: the table is what Blocks shows when it is shown the next time', view().hidden === true && main().hidden === false && bar() === undefined );

	// A block with no variants: block.tpl is the one form, with its sheet and no label to change
	const x = world();

	x.open( PREISE( {}, [] ), [ 'blocks' ] );
	openVariants( x, 'preise' );
	check( 'a block with no variants shows block.tpl first: it can be edited - the pencil is its one button, in view - and not renamed, it has no order and no Delete, the view says there is none and offers Make variant', formRows( x ).map( formNameOf ).join() === ''
		&& idOf( x, 'theme-lab-variant-edit-preise' ) !== undefined && idOf( x, 'theme-lab-variant-pencil-preise' ) !== undefined && hasIcon( x, idOf( x, 'theme-lab-variant-pencil-preise' ), 'pencil' ) && idOf( x, 'theme-lab-variant-pencil-preise' ).getAttribute('aria-label') === T('blocks/variants/edit') && idOf( x, 'theme-lab-variant-pencil-preise' ).title === T('blocks/variants/edit') && idOf( x, 'theme-lab-variant-up-preise' ) === undefined && idOf( x, 'theme-lab-variant-down-preise' ) === undefined && idOf( x, 'theme-lab-variant-rename-preise' ) === undefined && idOf( x, 'theme-lab-variant-remove-preise' ) === undefined && menuOf( formRows( x )[0] ) === undefined && text( x.mount ).indexOf( T('blocks/variants/none') ) !== -1 && idOf( x, 'theme-lab-variant-make-preise' ) !== undefined );

	// A block the kernel does not read has no view; the table is shown
	const y = world();

	y.open( BLOCKS(), [ 'blocks' ] );
	y.h.admin['theme-lab'].blocks.state.variants = 'gone';
	y.h.admin['theme-lab'].reload();
	y.reply( 'theme-lab/list', 200, BLOCKS() );
	check( 'a view of a block that is not in the answer any more is not drawn: the table is', findAll( y.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-main') !== -1 } )[0].hidden === false && y.h.admin['theme-lab'].blocks.state.variants === '' );
}

{
	// The sheet of a form is left for the view it was opened from: the view of the variants for a form, the table for a block that was opened from the table
	const w = world();
	const sheet = element('div');
	const known = w.h.doc.getElementById;
	const closed = [];

	sheet.id = 'theme-lab-sheet';
	w.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known( id ) };
	w.h.Nino.admin.workLocale.current = 'en_US';
	w.h.Nino.admin.builder = { editor : { open : function() { return true }, close : function() { closed.push( true ) }, state : function() { return { locale : 'en_US', extra : {} } } } };

	const sheetOf = function( key, form ) {

		w.reply( 'theme-lab/block-open', 200, { key : key, side : 'page', stamp : 'stamp-1', name : { en_US : 'Name of '+ key }, template : 'page-home', contentLocale : 'en_US', form : form, tree : [] } );
	};
	const leave = function() {

		w.h.router.go( 'theme-lab', [ 'blocks' ] );
		w.h.admin['theme-lab'].blocks.follow();
		w.reply( 'theme-lab/list', 200, PREISE() );
	};
	const view = function() { return findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-view') !== -1 } )[0] };

	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	fire( idOf( w, 'theme-lab-variant-edit-preise-vier' ), 'click' );
	sheetOf( 'preise', 'vier' );
	leave();
	check( 'leaving the sheet of a variant that was opened from the view of the variants shows that view, and the focus is on Edit of that variant', closed.length === 1 && view().hidden === false && w.h.admin['theme-lab'].blocks.state.variants === 'preise' && w.h.doc.activeElement === idOf( w, 'theme-lab-variant-edit-preise-vier' ) );

	fire( idOf( w, 'theme-lab-variant-edit-preise' ), 'click' );
	sheetOf( 'preise', '' );
	leave();
	check( '...so does the sheet of block.tpl opened from the view', view().hidden === false && w.h.doc.activeElement === idOf( w, 'theme-lab-variant-edit-preise' ) );

	// From an address that names the block alone - a link, a step of the history -: its sheet is opened and the table is what comes back
	const x = world();
	const known_ = x.h.doc.getElementById;

	x.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known_( id ) };
	x.h.Nino.admin.builder = w.h.Nino.admin.builder;
	x.h.Nino.admin.workLocale.current = 'en_US';
	x.open( PREISE(), [ 'blocks' ] );
	x.h.router.go( 'theme-lab', [ 'blocks', 'preise' ] );
	x.h.admin['theme-lab'].blocks.follow();
	x.reply( 'theme-lab/block-open', 200, { key : 'preise', side : 'page', stamp : 'stamp-1', name : { en_US : 'Name of preise' }, template : 'page-home', contentLocale : 'en_US', form : '', tree : [] } );
	x.h.router.go( 'theme-lab', [ 'blocks' ] );
	x.h.admin['theme-lab'].blocks.follow();
	x.reply( 'theme-lab/list', 200, PREISE() );
	check( 'the sheet of a block that was opened by its address gives the table back, and the focus is on the name of that block', findAll( x.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-main') !== -1 } )[0].hidden === false && findAll( x.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-view') !== -1 } )[0].hidden === true && x.h.doc.activeElement === idOf( x, 'theme-lab-block-variants-preise' ) );

	// A variant that is opened by its address - a link, a step of the history - belongs to the view of its block
	const y = world();
	const known_y = y.h.doc.getElementById;

	y.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known_y( id ) };
	y.h.Nino.admin.builder = w.h.Nino.admin.builder;
	y.h.Nino.admin.workLocale.current = 'en_US';
	y.open( PREISE(), [ 'blocks' ] );
	y.h.router.go( 'theme-lab', [ 'blocks', 'preise', 'vier' ] );
	y.h.admin['theme-lab'].blocks.follow();
	y.reply( 'theme-lab/block-open', 200, { key : 'preise', side : 'page', stamp : 'stamp-1', name : { en_US : 'Name of preise' }, template : 'page-home', contentLocale : 'en_US', form : 'vier', tree : [] } );
	y.h.router.go( 'theme-lab', [ 'blocks' ] );
	y.h.admin['theme-lab'].blocks.follow();
	y.reply( 'theme-lab/list', 200, PREISE() );
	check( 'a variant opened by its address is left for the view of its block', findAll( y.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-view') !== -1 } )[0].hidden === false );
}

{
	// Details, Copy to the pool and Rename are in the menu of the row: the press of the item opens the dialog, whose opener is the menu button, and the focus goes back to it
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );
	check( 'Details in the menu opens the dialog of the details of that block', pressItem( w, 'used-one', T('blocks/details') ) === true && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/details/title'), 'Name of used-one' ) ) !== -1 );
	idOf( w, 'theme-lab-bar-make' ).focus();
	w.press( w.h.Nino.adminUi.text('/_admin/common/label/cancel') );
	check( '...and the focus is on the menu button of the row once the dialog is closed', w.dialog() === null && w.h.doc.activeElement === menuOf( rowOf( w, 'used-one' ) ) );
	check( 'Rename in the menu opens the dialog of the short name of that block', pressItem( w, 'big-hero', T('blocks/rename') ) === true && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/rename/title'), 'big-hero' ) ) !== -1 );
	idOf( w, 'theme-lab-bar-make' ).focus();
	w.press( w.h.Nino.adminUi.text('/_admin/common/label/cancel') );
	check( '...and the focus is on the menu button of that row', w.h.doc.activeElement === menuOf( rowOf( w, 'big-hero' ) ) );
	pressRemove( w, 'big-hero' );
	check( 'Delete is the last button of the row, after the menu, and opens the question', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/remove/message'), 'big-hero' ) ) !== -1 && findAll( rowOf( w, 'big-hero' ), function( n ) { return n.tagName === 'BUTTON' } ).pop().id === 'theme-lab-block-remove-big-hero' );
}

{
	// Make, the first variant of a block: the label of the variant and the label of block.tpl, and an empty template or a copy of block.tpl to begin with
	const w = world();

	w.h.Nino.admin.workLocale.current = 'de_DE';
	w.open( PREISE( {}, [] ), [ 'blocks' ] );
	openVariants( w, 'preise' );
	fire( idOf( w, 'theme-lab-variant-make-preise' ), 'click' );

	const dialog = w.dialog();
	const inputs = findAll( dialog, function( n ) { return n.tagName === 'INPUT' } );

	check( 'Make variant on a block without variants asks for the label of the variant and the label block.tpl is offered under, and what to begin with: an empty template or a copy of block.tpl', dialog !== null && inputs.length === 2 && findAll( dialog, function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.value } ).join() === '-,+' );
	typeInto( inputs[0], ' Vier Spalten ' );
	typeInto( inputs[1], 'Drei Spalten' );
	w.press( T('blocks/variants/make/submit') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-make' } );

	check( 'the answer sends the labels, trimmed, the block, the stamp the screen read and the language of the work - and no template to copy where it is empty', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'de_DE', key : 'preise', label : 'Vier Spalten', form : 'Drei Spalten' } ) );
	w.reply( 'theme-lab/variant-make', 409, { error : 'x', code : 'theme-lab_block_variant_taken', params : [ 'vier-spalten' ], field : 'label' } );
	check( 'a refusal is said in the dialog, which stays open', w.dialog() !== null && text( w.dialog() ).indexOf( 'vier-spalten' ) !== -1 );
}

{
	// The first variant as a copy of block.tpl
	const w = world();

	w.h.Nino.admin.workLocale.current = 'de_DE';
	w.open( PREISE( {}, [] ), [ 'blocks' ] );
	openVariants( w, 'preise' );
	fire( idOf( w, 'theme-lab-variant-make-preise' ), 'click' );

	const inputs = findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' } );

	typeInto( inputs[0], 'Vier Spalten' );
	typeInto( inputs[1], 'Drei Spalten' );
	choose( findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' } )[0], '+' );
	w.press( T('blocks/variants/make/submit') );
	check( 'a copy of block.tpl for the first variant sends the empty from with the label of block.tpl', JSON.stringify( w.requests.find( function( r ) { return r.action === 'theme-lab/variant-make' } )?.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'de_DE', key : 'preise', label : 'Vier Spalten', form : 'Drei Spalten', from : '' } ) );
}

{
	// Make, where the block has forms: empty or as a copy of block.tpl or of a variant that is not resting; the new variant is made to be worked on - its sheet opens
	const w = world();

	const sheet = element('div');
	const known = w.h.doc.getElementById;

	sheet.id = 'theme-lab-sheet';
	w.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known( id ) };
	w.h.Nino.admin.builder = { editor : { open : function() { return true }, close : function() {}, state : function() { return { locale : 'en_US', extra : {} } } } };
	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	fire( idOf( w, 'theme-lab-variant-make-preise' ), 'click' );

	const dialog = w.dialog();
	const options = findAll( dialog, function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.value } );

	check( 'Make variant on a block with forms asks for the label and what to begin with: an empty template, block.tpl, and each variant that can be read - not the one that rests', findAll( dialog, function( n ) { return n.tagName === 'INPUT' } ).length === 1 && options.join() === '-,+,vier' );
	typeInto( findAll( dialog, function( n ) { return n.tagName === 'INPUT' } )[0], 'Five' );
	choose( findAll( dialog, function( n ) { return n.tagName === 'SELECT' } )[0], 'vier' );
	w.press( T('blocks/variants/make/submit') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-make' } );

	check( 'a copy of a variant sends its name as from', sent !== undefined && sent.payload.from === 'vier' && sent.payload.label === 'Five' && sent.payload.form === undefined );
	w.reply( 'theme-lab/variant-make', 200, { variant : 'five', key : 'preise' } );

	const asked = w.requests.find( function( r ) { return r.action === 'theme-lab/block-open' } );

	check( 'the answer opens the sheet of the new variant: the address names it and the sheet is asked for with its name', w.h.router.current().parts.join('/') === 'blocks/preise/five' && asked !== undefined && JSON.stringify( asked.payload ) === JSON.stringify( { key : 'preise', locale : 'en_US', variant : 'five' } ) );

	const x = world();

	x.open( PREISE(), [ 'blocks' ] );
	openVariants( x, 'preise' );
	fire( idOf( x, 'theme-lab-variant-make-preise' ), 'click' );
	typeInto( findAll( x.dialog(), function( n ) { return n.tagName === 'INPUT' } )[0], 'Six' );
	choose( findAll( x.dialog(), function( n ) { return n.tagName === 'SELECT' } )[0], '+' );
	x.press( T('blocks/variants/make/submit') );
	check( 'a copy of block.tpl sends an empty from, which is block.tpl', x.requests.find( function( r ) { return r.action === 'theme-lab/variant-make' } )?.payload.from === '' );

	const y = world();

	y.open( PREISE(), [ 'blocks' ] );
	openVariants( y, 'preise' );
	fire( idOf( y, 'theme-lab-variant-make-preise' ), 'click' );
	typeInto( findAll( y.dialog(), function( n ) { return n.tagName === 'INPUT' } )[0], 'Seven' );
	y.press( T('blocks/variants/make/submit') );
	check( 'an empty template sends no from', y.requests.find( function( r ) { return r.action === 'theme-lab/variant-make' } )?.payload.from === undefined );
}

{
	// Rename: the label in each language; the key of a variant too, sent only where it is another; block.tpl has a label and no key
	const w = world();

	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	pressForm( w, 'preise', 'vier', T('blocks/variants/rename') );

	const keyField = findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' && n.value === 'vier' } )[0];

	check( 'Rename of a variant has the label in each language and the key', w.dialog() !== null && keyField !== undefined );
	w.press( T('blocks/variants/rename/submit') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-rename' } );

	check( 'a key that is the same is not sent: the answer has the block, the variant, the labels and the stamp', sent !== undefined && sent.payload.to === undefined && sent.payload.variant === 'vier' && sent.payload.key === 'preise' && sent.payload.stamp === 'stamp-1' && sent.payload.label.en_US === 'Four' );
	w.reply( 'theme-lab/variant-rename', 409, { error : 'x', code : 'theme-lab_block_variant_used', params : [ 'vier', 1 ], field : 'to' } );
	check( 'a refusal - a key that a page carries is not changed - is said in the dialog, which stays open', w.dialog() !== null );

	const x = world();

	x.open( PREISE(), [ 'blocks' ] );
	openVariants( x, 'preise' );
	pressForm( x, 'preise', 'drei-eins', T('blocks/variants/rename') );
	typeInto( findAll( x.dialog(), function( n ) { return n.tagName === 'INPUT' && n.value === 'drei-eins' } )[0], 'three-one' );
	x.press( T('blocks/variants/rename/submit') );
	check( 'a key that is another is sent as to', x.requests.find( function( r ) { return r.action === 'theme-lab/variant-rename' } )?.payload.to === 'three-one' );

	const y = world();

	y.open( PREISE(), [ 'blocks' ] );
	openVariants( y, 'preise' );
	pressForm( y, 'preise', '', T('blocks/variants/rename') );
	check( 'block.tpl has no key to change', findAll( y.dialog(), function( n ) { return n.tagName === 'INPUT' && n.value === 'vier' } ).length === 0 );
	y.press( T('blocks/variants/rename/submit') );
	check( '...its request names no variant', y.requests.find( function( r ) { return r.action === 'theme-lab/variant-rename' } )?.payload.variant === '' );
}

{
	// Standard and hidden: both are soft changes on the stamp the screen read; the switch stands as the server answered
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	pressStandard( w, 'preise', 'vier' );

	const set = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-standard' } );

	check( 'Set as standard on a variant sends the block and the variant on the stamp the screen read, and nothing else', set !== undefined && JSON.stringify( set.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'preise', variant : 'vier' } ) );
	w.reply( 'theme-lab/variant-standard', 200, { stamp : 'stamp-2', key : 'preise', variant : 'vier' } );
	w.reply( 'theme-lab/list', 200, PREISE( {}, [ FORM( '', 'Three', [], { standard : false } ), FORM( 'vier', 'Four', [], { standard : true } ), FORM( 'drei-eins', 'Three plus one', [ 'countdown' ] ) ] ) );
	check( '...the lab is read anew: the mark moves to the variant, its switch is locked and the one of block.tpl is free', cellsOf( formRows( w )[1] )[1] === T('blocks/forms/mark/standard') && cellsOf( formRows( w )[0] )[1] === T('blocks/forms/standard/set') && idOf( w, 'theme-lab-variant-hidden-preise-vier' ).disabled === true && idOf( w, 'theme-lab-variant-hidden-preise' ).disabled === false );
	check( '...and the row of the standard form has no Set as standard, the row of block.tpl has it', idOf( w, 'theme-lab-variant-standard-preise-vier' ) === undefined && idOf( w, 'theme-lab-variant-standard-preise' ) !== undefined );

	const y = world();

	y.h.Nino.admin.workLocale.current = 'en_US';
	y.open( PREISE(), [ 'blocks' ] );
	openVariants( y, 'preise' );

	const input = idOf( y, 'theme-lab-variant-hidden-preise-vier' );

	input.checked = true;
	fire( input, 'change' );

	const hid = y.requests.find( function( r ) { return r.action === 'theme-lab/variant-hidden' } );

	check( 'the switch Hidden sends the variant and the state it was switched to, on the stamp the screen read', hid !== undefined && JSON.stringify( hid.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'preise', variant : 'vier', hidden : true } ) );
	y.reply( 'theme-lab/variant-hidden', 409, { error : 'x', code : 'theme-lab_block_variant_standard', params : [], field : 'variant' } );
	check( 'a refusal puts the switch back by reading the lab anew, which draws it as the lab has it', y.requests.filter( function( r ) { return r.action === 'theme-lab/list' } ).length === 1 );

	const z = world();

	z.h.Nino.admin.workLocale.current = 'en_US';
	z.open( PREISE(), [ 'blocks' ] );
	openVariants( z, 'preise' );

	const on = idOf( z, 'theme-lab-variant-hidden-preise-vier' );

	on.checked = true;
	fire( on, 'change' );
	z.reply( 'theme-lab/variant-hidden', 200, { stamp : 'stamp-2', key : 'preise', variant : 'vier', hidden : true } );
	check( 'an answer that is good reads the lab anew', z.requests.filter( function( r ) { return r.action === 'theme-lab/list' } ).length >= 1 );

	const d = world();
	const told = [];

	d.h.Nino.admin.workLocale.current = 'en_US';
	d.open( PREISE(), [ 'blocks' ] );
	openVariants( d, 'preise' );
	d.h.ui.say = function( words ) { told.push( words ) };
	d.h.admin['theme-lab'].model.state.files['theme.css'] = 'x { }';

	const held = idOf( d, 'theme-lab-variant-hidden-preise-vier' );
	const asked = d.requests.length;

	held.checked = true;
	fire( held, 'change' );
	check( 'where a draft stands the switch Hidden says so, goes back to where it was and sends nothing', d.requests.length === asked && d.requests.every( function( r ) { return r.action !== 'theme-lab/variant-hidden' } ) && held.checked === false && told[told.length - 1] === T('blocks/wait') );
	delete d.h.admin['theme-lab'].model.state.files['theme.css'];

	const v = world();

	v.h.Nino.admin.workLocale.current = 'en_US';
	v.open( PREISE( {}, [ FORM( '', 'Three', [], { standard : false } ), FORM( 'vier', 'Four', [], { standard : true } ), FORM( 'c', 'C', [], { concealed : true } ) ] ), [ 'blocks' ] );
	openVariants( v, 'preise' );
	check( 'a form that is hidden has its switch on', idOf( v, 'theme-lab-variant-hidden-preise-c' ).checked === true );
	pressForm( v, 'preise', 'vier', T('blocks/variants/remove') );
	check( 'Delete on the standard form says that block.tpl is the standard afterwards', v.dialog() !== null && text( v.dialog() ).indexOf( T('blocks/variants/remove/standard') ) !== -1 );
}

// A header block with a second form, a footer block with one, and what the website shows of the two sides
const SITE = function( frames, extra, uses ) {

	const forms = [ FORM( '', 'Full' ), FORM( 'slim', 'Slim' ) ];

	return BLOCKS( Object.assign( {
		blocks : [ ENTRY( 'bottom-bar', 'footer' ), ENTRY( 'top-bar', 'header', { variants : 1, forms : forms } ), ENTRY( 'used-one', 'page' ) ],
		frames : Object.assign( { header : { block : 'top-bar', found : true, form : '', foreign : false }, footer : { block : 'bottom-bar', found : true, form : '', foreign : false } }, frames ?? {} ),
		uses : Object.assign( { known : true, looks : {}, bare : {}, blocks : {}, forms : {} }, uses ?? {} ),
	}, extra ?? {} ) );
};

{
	// The header and the footer of the website: the standard form of the block that the website shows says so in the list of its place with one mark, Standard of the website; every other form of that place, and the
	// standard form of a block that the website does not show, can be made the header or the footer of the website
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( SITE(), [ 'frames', 'header' ] );
	check( 'the list of the header says the form that the website shows with the mark Standard of the website, and the other form of the block has the button that makes it that', cellsOf( rowOf( w, 'top-bar' ) )[1] === T('blocks/forms/mark/site') && cellsOf( rowOf( w, 'top-bar/slim' ) )[1] === T('blocks/forms/standard/set') );
	check( '...the mark is the only one: no row says Standard besides it, and the footer and the blocks of the pages are not in the list', placeRowsOf( w ).every( function( row ) { return [ T('blocks/forms/mark/site'), T('blocks/forms/standard/set') ].indexOf( cellsOf( row )[1] ) !== -1 } ) && placeRowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'top-bar,top-bar/slim' );
	check( '...says nothing above the list where the website shows a block for both sides', text( w.mount ).indexOf( T('blocks/frames/none/header') ) === -1 && text( w.mount ).indexOf( T('blocks/frames/none/footer') ) === -1 && text( w.mount ).indexOf( T('blocks/frames/foreign/header') ) === -1 );
	check( '...the form of the website has no Set as standard: it is what it is; the other form has it in its cell of the mark', idOf( w, 'theme-lab-variant-standard-top-bar' ) === undefined
		&& pressStandard( w, 'top-bar', 'slim' ) === true );

	const set = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-standard' } );

	check( 'Set as standard on a form of a header block sends what it sent for a block of a page: the block and the form on the stamp the screen read - nothing says the website, the server knows the side', set !== undefined && JSON.stringify( set.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'top-bar', variant : 'slim' } ) );

	const said = [];

	w.h.ui.say = function( words ) { said.push( words ) };
	w.reply( 'theme-lab/variant-standard', 200, { stamp : 'stamp-2', key : 'top-bar', variant : 'slim' } );
	check( '...and the answer says that the form is the standard form and the header of the website', said[said.length - 1] === w.h.ui.format( T('blocks/forms/standard/done/header'), 'Name of top-bar · Slim' ) );

	// Where the website shows no block of that place: the lab says it above the list, and the standard form of a block can be made it
	const x = world();

	x.h.Nino.admin.workLocale.current = 'en_US';
	x.open( SITE( { header : { block : '', found : false, form : '', foreign : false } } ), [ 'frames', 'header' ] );
	check( 'where the website has no header the lab says it above the list, and the footer it has says nothing', text( x.mount ).indexOf( T('blocks/frames/none/header') ) !== -1 && text( x.mount ).indexOf( T('blocks/frames/none/footer') ) === -1 && cellsOf( rowOf( x, 'top-bar' ) )[1] === T('blocks/forms/standard/set') );
	check( '...a block that theme.json names and the working theme has not says the same', ( function() {

		const y = world();

		y.open( SITE( { footer : { block : 'gone', found : false, form : '', foreign : false } } ), [ 'frames', 'footer' ] );

		return text( y.mount ).indexOf( T('blocks/frames/none/footer') ) !== -1 && text( y.mount ).indexOf( T('blocks/frames/none/header') ) === -1;
	} )() );
	check( '...the form that is the standard form of its block has Set as standard, as the form of a block of a page has it where it is not the standard', pressStandard( x, 'top-bar', '' ) === true && x.requests.find( function( r ) { return r.action === 'theme-lab/variant-standard' } )?.payload.variant === '' );

	// A block with one form: its form is the standard form, and where the block is not the website's it can be made it
	const z = world();

	z.h.Nino.admin.workLocale.current = 'en_US';
	z.open( SITE( { footer : { block : '', found : false, form : '', foreign : false } } ), [ 'frames', 'footer' ] );
	check( 'a footer block with one form: its row has Set as standard, and a press sends it', idOf( z, 'theme-lab-variant-standard-bottom-bar' ) !== undefined && ( fire( idOf( z, 'theme-lab-variant-standard-bottom-bar' ), 'click' ), z.requests.find( function( r ) { return r.action === 'theme-lab/variant-standard' } )?.payload.key === 'bottom-bar' ) );
	check( '...the block of the website has no button on its one form, and its row is called by the name of the block alone', ( function() {

		const y = world();

		y.open( SITE(), [ 'frames', 'footer' ] );

		return idOf( y, 'theme-lab-variant-standard-bottom-bar' ) === undefined && cellsOf( rowOf( y, 'bottom-bar' ) )[1] === T('blocks/forms/mark/site') && cellsOf( rowOf( y, 'bottom-bar' ) )[0].indexOf( 'Name of bottom-bar' ) === 0;
	} )() );
}

{
	// The header the project wrote: the website shows it and not the theme's. The lab says it, the standard form of the block that theme.json names takes it over after a question, and the request says it was asked
	const foreign = { header : { block : 'top-bar', found : true, form : '', foreign : true } };
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( SITE( foreign ), [ 'frames', 'header' ] );
	check( 'the lab says that the website shows a header of its own, above the list, and the standard form of the block is not marked as the website\'s', text( w.mount ).indexOf( T('blocks/frames/foreign/header') ) !== -1 && text( w.mount ).indexOf( T('blocks/frames/none/header') ) === -1 && cellsOf( rowOf( w, 'top-bar' ) )[1].indexOf( T('blocks/forms/mark/site') ) === -1 );
	check( '...the standard form has Set as standard and no mark of the website: it takes the header over', cellsOf( rowOf( w, 'top-bar' ) )[1] === T('blocks/forms/standard/set') && pressStandard( w, 'top-bar', '' ) === true );
	check( '...the press asks first and sends nothing: the question names the replacement and the backup, the button the act', w.requests.every( function( r ) { return r.action !== 'theme-lab/variant-standard' } ) && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/frames/take/message/header'), 'Name of top-bar · Full' ) ) !== -1 );
	check( '...it has no tick for the maintenance mode: a backup that is made in the mode would hold the mode', fieldsOf( w.dialog() ).ticks.length === 0 );
	w.press( CANCEL );
	check( 'Cancel sends nothing', w.requests.every( function( r ) { return r.action !== 'theme-lab/variant-standard' } ) );
	pressStandard( w, 'top-bar', '' );
	w.press( T('blocks/frames/take/title/header') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-standard' } );

	check( 'the answer to the question sends the form with adopt', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'top-bar', variant : '', adopt : true } ) );

	const said = [];

	w.h.ui.say = function( words ) { said.push( words ) };
	w.reply( 'theme-lab/variant-standard', 200, { stamp : 'stamp-2', key : 'top-bar', variant : '', backup : '2026-12-01-101500-manual', taken : [ 'header' ] } );
	check( '...the answer says the backup', said[said.length - 1] === w.h.ui.format( T('blocks/frames/taken/header'), 'Name of top-bar · Full', '2026-12-01-101500-manual' ) );

	// The footer says it with its own words; a project whose file became its own while the screen was open is asked at the answer
	const x = world();

	x.h.Nino.admin.workLocale.current = 'en_US';
	x.open( SITE( { footer : { block : 'bottom-bar', found : true, form : '', foreign : true } } ), [ 'frames', 'footer' ] );
	check( 'the footer says its own sentence', text( x.mount ).indexOf( T('blocks/frames/foreign/footer') ) !== -1 && text( x.mount ).indexOf( T('blocks/frames/foreign/header') ) === -1 );

	const y = world();

	y.h.Nino.admin.workLocale.current = 'en_US';
	y.open( SITE(), [ 'frames', 'header' ] );
	pressStandard( y, 'top-bar', 'slim' );
	y.reply( 'theme-lab/variant-standard', 409, { error : 'x', code : 'theme-lab_block_frame_foreign', params : [], side : 'header' } );
	check( 'a refusal that says the header became the project\'s own opens the same question', y.dialog() !== null && text( y.dialog() ).indexOf( y.h.ui.format( T('blocks/frames/take/message/header'), 'Name of top-bar · Slim' ) ) !== -1 );
	y.press( T('blocks/frames/take/title/header') );
	check( '...and its yes sends the form a second time, with adopt - the request that was answered has left the list', y.requests.filter( function( r ) { return r.action === 'theme-lab/variant-standard' } ).length === 1 && y.requests.find( function( r ) { return r.action === 'theme-lab/variant-standard' } ).payload.adopt === true );
}

{
	// Taking the block of the website away: the question is hard and says that the website has no header afterwards; a block of a page says nothing of it
	const w = world();

	w.open( SITE(), [ 'frames', 'header' ] );
	pressItem( w, 'top-bar', T('frames/menu/block-remove') );
	check( 'Delete on the block that is the header of the website says that the website has no header afterwards and that the theme is backed up, and counts no template', w.dialog() !== null && text( w.dialog() ).indexOf( T('blocks/remove/site/header') ) !== -1 && text( w.dialog() ).indexOf( T('blocks/remove/frame/backup') ) !== -1
		&& text( w.dialog() ).indexOf( T('blocks/remove/message') ) === -1 && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/remove/used'), 'top-bar', 0, '' ) ) === -1 );
	w.press( T('blocks/remove/yes') );
	check( '...and sends the removal as a hard change', w.requests.find( function( r ) { return r.action === 'theme-lab/block-remove' } )?.payload.key === 'top-bar' && w.requests.find( function( r ) { return r.action === 'theme-lab/block-remove' } )?.payload.hard === true );

	const x = world();

	x.open( SITE(), [ 'frames', 'footer' ] );
	pressItem( x, 'bottom-bar', T('blocks/remove') );
	check( 'the footer says its own sentence', text( x.dialog() ).indexOf( T('blocks/remove/site/footer') ) !== -1 && text( x.dialog() ).indexOf( T('blocks/remove/site/header') ) === -1 );

	const y = world();

	y.open( SITE(), [ 'blocks' ] );
	pressRemove( y, 'used-one' );
	check( 'a block of a page says nothing of the website', y.dialog() !== null && text( y.dialog() ).indexOf( T('blocks/remove/site/header') ) === -1 && text( y.dialog() ).indexOf( T('blocks/remove/site/footer') ) === -1 );

	// Where the website shows a header of its own the block is not its header, but theme.json names it: the change is hard and the question says that the website keeps its own
	const z = world();

	z.open( SITE( { header : { block : 'top-bar', found : true, form : '', foreign : true } } ), [ 'frames', 'header' ] );
	pressItem( z, 'top-bar', T('frames/menu/block-remove') );
	check( 'where the header is the project\'s own, taking the block away says that the website keeps it, and does not say that it has none', z.dialog() !== null && text( z.dialog() ).indexOf( z.h.ui.format( T('blocks/remove/frame/own'), 'top-bar' ) ) !== -1 && text( z.dialog() ).indexOf( T('blocks/remove/site/header') ) === -1 );
	z.press( T('blocks/remove/yes') );
	check( '...and sends it as a hard change', z.requests.find( function( r ) { return r.action === 'theme-lab/block-remove' } )?.payload.hard === true );

	// A block that theme.json does not name asked soft is still soft
	const t = world();

	t.open( SITE( {}, { blocks : [ ENTRY( 'bottom-bar', 'footer' ), ENTRY( 'top-bar', 'header' ), ENTRY( 'lone-one', 'page' ) ] } ), [ 'blocks' ] );
	pressRemove( t, 'lone-one' );
	check( 'a block that nothing names is deleted with the soft question', t.dialog() !== null && text( t.dialog() ).indexOf( t.h.ui.format( T('blocks/remove/message'), 'lone-one' ) ) !== -1 );
	t.press( T('blocks/remove/yes') );
	check( '...and sends no hard flag', t.requests.find( function( r ) { return r.action === 'theme-lab/block-remove' } )?.payload.hard === false );

	// A block that pages choose by the word of a form: the pages are counted and named in the column and the question, and the change is hard
	const u = world();

	u.open( SITE( {}, {}, { blocks : { 'top-bar' : Object.assign( NAMEDBY( 0, [] ), { words : 3 } ) }, forms : { 'top-bar' : { slim : Object.assign( NAMEDBY( 0, [] ), { words : 3 } ) } } } ), [ 'frames', 'header' ] );
	check( 'the column Used in of a form says the pages that choose it as their header or footer', cellsOf( rowOf( u, 'top-bar/slim' ) )[3] === u.h.ui.format( T('blocks/used/words'), 3 ) );
	pressItem( u, 'top-bar', T('frames/menu/block-remove') );
	check( '...deleting the block is a hard change with the pages counted and the site note', u.dialog() !== null && u.dialog() !== undefined && text( u.dialog() ).indexOf( u.h.ui.format( T('blocks/remove/used'), 'top-bar', 3, u.h.ui.format( T('blocks/used/words'), 3 ) ) ) !== -1 && text( u.dialog() ).indexOf( T('blocks/remove/site/header') ) !== -1 );
	u.press( T('blocks/remove/yes') );
	check( '...and sends the hard flag', u.requests.find( function( r ) { return r.action === 'theme-lab/block-remove' } )?.payload.hard === true );
	check( 'one page says it in the singular', ( function() {

		const v = world();

		v.open( SITE( {}, {}, { forms : { 'top-bar' : { slim : Object.assign( NAMEDBY( 0, [] ), { words : 1 } ) } }, blocks : { 'top-bar' : Object.assign( NAMEDBY( 0, [] ), { words : 1 } ) } } ), [ 'frames', 'header' ] );

		return cellsOf( rowOf( v, 'top-bar/slim' ) )[3] === T('blocks/used/words/one');
	} )() );
}

{
	// The editor of the form of a header or a footer says that the website shows the form when it is saved; the editor of a block of a page does not
	const sheetOf = function( side ) {

		const w = world();
		const sheet = element('div');
		const known = w.h.doc.getElementById;

		sheet.id = 'theme-lab-sheet';
		w.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known( id ) };
		w.h.Nino.admin.workLocale.current = 'en_US';
		w.h.Nino.admin.builder = { editor : { open : function() { return true }, close : function() {}, state : function() { return { locale : 'en_US', extra : {} } } } };
		w.open( SITE(), [ 'blocks' ] );
		w.h.Nino.admin.router.go( 'theme-lab', [ 'blocks', side === 'page' ? 'used-one' : ( side === 'header' ? 'top-bar' : 'bottom-bar' ) ] );
		w.h.admin['theme-lab'].blocks.follow();
		w.reply( 'theme-lab/block-open', 200, { key : 'x', side : side, stamp : 'stamp-1', name : { en_US : 'X' }, template : 'page-home', contentLocale : 'en_US', tree : [] } );

		return text( sheet );
	};

	check( 'the sheet of a block of the header says so above the editor, the footer with its own sentence, and the sheet of a block of a page nothing', sheetOf( 'header' ).indexOf( T('blocks/sheet/site/header') ) !== -1 && sheetOf( 'footer' ).indexOf( T('blocks/sheet/site/footer') ) !== -1
		&& sheetOf( 'page' ).indexOf( T('blocks/sheet/site/header') ) === -1 && sheetOf( 'page' ).indexOf( T('blocks/sheet/site/footer') ) === -1 );
}

{
	// Order: a step sends the whole list of the variants as it is to be
	const w = world();

	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	fire( idOf( w, 'theme-lab-variant-down-preise-vier' ), 'click' );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-order' } );

	check( 'Down on the first variant sends the names with it in the second place, without block.tpl, on the stamp the screen read', sent !== undefined && JSON.stringify( sent.payload.order ) === JSON.stringify( [ 'drei-eins', 'vier' ] ) && sent.payload.key === 'preise' && sent.payload.stamp === 'stamp-1' );

	const x = world();

	x.open( PREISE(), [ 'blocks' ] );
	openVariants( x, 'preise' );
	fire( idOf( x, 'theme-lab-variant-up-preise-drei-eins' ), 'click' );
	check( 'Up on the second sends the same list', JSON.stringify( x.requests.find( function( r ) { return r.action === 'theme-lab/variant-order' } )?.payload.order ) === JSON.stringify( [ 'drei-eins', 'vier' ] ) );
}

{
	// Remove: a variant no template names is a question of a removal and soft; one a page carries is the hard change, with the pages named, the note that they stay, and the tick
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	pressForm( w, 'preise', 'drei-eins', T('blocks/variants/remove') );
	check( 'Remove on a variant no template names asks the question of a removal and sends nothing', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/variants/remove/message'), 'Three plus one', 'preise' ) ) !== -1 && none( w, 'theme-lab/variant-remove' ) );
	w.press( T('blocks/variants/remove/yes') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-remove' } );

	check( '...and sends it soft: no hard flag, no tick, the block and the variant', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'preise', variant : 'drei-eins', hard : false, maintenance : false } ) );

	const x = world();

	x.h.Nino.admin.workLocale.current = 'en_US';
	x.open( PREISE(), [ 'blocks' ] );
	openVariants( x, 'preise' );
	pressForm( x, 'preise', 'vier', T('blocks/variants/remove') );

	const asked = x.dialog();

	check( 'Remove on a variant a page carries opens the dialog of the hard change: the variant, the number of templates and their names, that the pages stay; nothing is sent', asked !== null && text( asked ).indexOf( x.h.ui.format( T('blocks/variants/remove/used/one'), 'Four', 1, 'page-vier' ) ) !== -1 && text( asked ).indexOf( T('blocks/variants/remove/pages') ) !== -1 && none( x, 'theme-lab/variant-remove' ) );
	check( '...and the tick of the maintenance mode, ticked, as the account may switch it', fieldsOf( asked ).ticks.length === 1 && fieldsOf( asked ).ticks[0].checked === true );
	x.press( T('blocks/variants/remove/yes') );
	check( 'the answer sends the variant with the hard flag and the tick', JSON.stringify( x.requests.find( function( r ) { return r.action === 'theme-lab/variant-remove' } )?.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'preise', variant : 'vier', hard : true, maintenance : true } ) );

	const y = world();

	y.open( PREISE( { uses : { known : false, looks : {}, bare : {}, blocks : {}, forms : {} } } ), [ 'blocks' ] );
	openVariants( y, 'preise' );
	pressForm( y, 'preise', 'vier', T('blocks/variants/remove') );
	check( 'where nobody answers what the pages name a variant is taken away as a named one: the dialog says it is not known', text( y.dialog() ).indexOf( y.h.ui.format( T('blocks/variants/remove/unknown'), 'Four' ) ) !== -1 );
	y.press( T('blocks/variants/remove/yes') );
	check( '...and the request is hard', y.requests.find( function( r ) { return r.action === 'theme-lab/variant-remove' } )?.payload.hard === true );
}

{
	// A variant that is renamed or taken away: the lab is read anew, which has lost the button the hand was on - the focus is on Rename of the variant, or on Make variant where it is gone
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	pressForm( w, 'preise', 'vier', T('blocks/variants/rename') );
	w.press( T('blocks/variants/rename/submit') );
	w.reply( 'theme-lab/variant-rename', 200, { stamp : 'stamp-2', key : 'preise', variant : 'vier' } );
	w.reply( 'theme-lab/list', 200, PREISE() );
	check( 'Rename on a variant done: the view stays and the focus is on the name of that variant', w.dialog() === null && idOf( w, 'theme-lab-variant-edit-preise-vier' ) !== undefined && w.h.doc.activeElement === idOf( w, 'theme-lab-variant-edit-preise-vier' ) );
	pressForm( w, 'preise', 'drei-eins', T('blocks/variants/remove') );
	w.press( T('blocks/variants/remove/yes') );
	w.reply( 'theme-lab/variant-remove', 200, { stamp : 'stamp-3', hard : false } );
	w.reply( 'theme-lab/list', 200, PREISE() );
	check( 'Remove on a variant done: the focus is on Make variant', w.h.doc.activeElement === idOf( w, 'theme-lab-variant-make-preise' ) );
}

{
	// Each form is a sheet of its own: the address names the variant, the request names it, and the adapter of the editor carries it into every request of the sheet
	const w = world();
	const sheet = element('div');
	const known = w.h.doc.getElementById;
	const opened = [];
	const state = { locale : 'en_US', extra : {} };

	sheet.id = 'theme-lab-sheet';
	w.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known( id ) };
	w.h.Nino.admin.workLocale.current = 'en_US';
	w.h.Nino.admin.builder = { editor : { open : function( adapter, response ) { opened.push( { adapter : adapter, response : response } ); return true }, close : function() {}, state : function() { return state } } };
	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	fire( idOf( w, 'theme-lab-variant-edit-preise-vier' ), 'click' );

	const asked = w.requests.find( function( r ) { return r.action === 'theme-lab/block-open' } );

	check( 'Edit on a variant asks for the sheet of that form and the address names it', asked !== undefined && JSON.stringify( asked.payload ) === JSON.stringify( { key : 'preise', locale : 'en_US', variant : 'vier' } ) && w.h.router.current().parts.join('/') === 'blocks/preise/vier' );
	w.reply( 'theme-lab/block-open', 200, { key : 'preise', side : 'page', stamp : 'stamp-1', name : { en_US : 'Prices' }, template : 'page-home', contentLocale : 'en_US', form : 'vier', taken : [ 'five', 'six' ], tree : [] } );

	const adapter = opened[0]?.adapter;

	check( 'the sheet of a variant has its own title and code: the name of the block and the label of the form, the key of the block and the variant', adapter !== undefined && adapter.name === w.h.ui.format( T('blocks/variants/sheet'), 'Prices', 'Four' ) && adapter.code === 'preise/vier' );
	check( '...every request of the sheet names the form: a save is block-save with the variant', ( function() {

		adapter.call( 'save', Object.assign( adapter.base(), { base : 'stamp-1' } ), function() {} );

		const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-save' } );

		return sent !== undefined && sent.payload.key === 'preise' && sent.payload.variant === 'vier' && sent.payload.base === 'stamp-1';
	} )() );
	check( '...the address of the sheet is the one of its form: a step of the editor keeps the variant in it', ( function() {

		w.h.router.go( 'theme-lab', [ 'blocks' ] );
		adapter.set();

		return w.h.router.current().parts.join('/') === 'blocks/preise/vier';
	} )() );
	check( '...the editor is told the names the block\'s other templates read, and the answer of a save tells it the names as they are then', ( function() {

		const before = adapter.taken().join();

		adapter.took( { taken : [ 'one', 'two' ] } );

		return before === 'five,six' && adapter.taken().join() === 'one,two';
	} )() );
	check( '...and the sheet is the same one when it is asked for anew', ( function() {

		const before = w.requests.length;

		adapter.reload();

		const asked = w.requests.slice( before ).find( function( r ) { return r.action === 'theme-lab/block-open' } );

		return asked !== undefined && asked.payload.variant === 'vier';
	} )() );

	const x = world();
	const first = [];
	const knownX = x.h.doc.getElementById;

	x.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : knownX( id ) };
	x.h.Nino.admin.workLocale.current = 'en_US';
	x.h.Nino.admin.builder = { editor : { open : function( adapter, response ) { first.push( adapter ); return true }, close : function() {}, state : function() { return state } } };
	x.open( PREISE(), [ 'blocks' ] );
	openVariants( x, 'preise' );
	fire( idOf( x, 'theme-lab-variant-edit-preise' ), 'click' );
	check( 'Edit on block.tpl asks as it always did, with no form in the request', JSON.stringify( x.requests.find( function( r ) { return r.action === 'theme-lab/block-open' } )?.payload ) === JSON.stringify( { key : 'preise', locale : 'en_US' } ) && x.h.router.current().parts.join('/') === 'blocks/preise' );
	x.reply( 'theme-lab/block-open', 200, { key : 'preise', side : 'page', stamp : 'stamp-1', name : { en_US : 'Prices' }, template : 'page-home', contentLocale : 'en_US', form : '', tree : [] } );
	check( '...and its adapter names no form: the code is the key, and the requests of the sheet carry none', first[0] !== undefined && first[0].code === 'preise' && first[0].name === 'Prices' && first[0].base().variant === undefined );
}

{
	// A draft that stands waits first for the dialogs of the variants too
	const w = world();

	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	w.h.admin['theme-lab'].model.state.files['theme.css'] = 'x { }';
	[ 'theme-lab-variant-make-preise', 'theme-lab-variant-standard-preise-vier', 'theme-lab-variant-down-preise-vier', 'theme-lab-variant-up-preise-drei-eins', 'theme-lab-variant-edit-preise-vier' ].forEach( function( id ) { fire( idOf( w, id ), 'click' ) } );
	[ 'blocks/variants/rename', 'blocks/variants/remove', 'blocks/variants/edit' ].forEach( function( word ) { pressForm( w, 'preise', 'vier', T( word ) ) } );
	check( 'where a draft stands the area says to wait: no dialog, no request of the variants - for Up and Down in the row, the button in the cell of the mark and the entries of the menu', w.dialog() === null && none( w, 'theme-lab/variant-make' ) && none( w, 'theme-lab/variant-order' ) && none( w, 'theme-lab/variant-remove' ) && none( w, 'theme-lab/variant-standard' ) && none( w, 'theme-lab/block-open' ) && w.h.router.current().parts.join('/') === 'blocks' );
}

{
	// A draft that stands waits first: no dialog of the area is opened over unsaved input
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );
	w.h.admin['theme-lab'].model.state.files['theme.css'] = 'x { }';
	pressRemove( w, 'big-hero' );
	check( 'where a draft stands the area says to wait and opens no dialog', w.dialog() === null && none( w, 'theme-lab/block-remove' ) );
}

// The header and the footer are cases of the area Header & footer: the list of a place holds the notices over its rows, the forms of a header block, Set as standard and Delete (the cases of the standard
// form, the header of the project and Delete above), and the dialog that makes a header block. The pool's window keeps the header and the footer among its blocks: it is the lightbox, not this area

// --- M2. the area Header & footer ---------------------------------------------------------------------------------------------

// The header has two blocks, the first with three forms and the second with one; the footer has one block with one form; the website shows the first form of each first block
const PLACED = function( extra ) {

	const header = [ FORM( '', 'Full' ), FORM( 'slim', 'Slim' ), FORM( 'tiny', 'Tiny' ) ];

	return BLOCKS( Object.assign( {
		blocks : [
			ENTRY( 'bottom-bar', 'footer', { rank : 10 } ), ENTRY( 'top-bar', 'header', { rank : 10, variants : 2, forms : header } ), ENTRY( 'alt-bar', 'header', { rank : 20 } ),
			ENTRY( 'used-one', 'page' ),
		],
		frames : { header : { block : 'top-bar', found : true, form : '', foreign : false }, footer : { block : 'bottom-bar', found : true, form : '', foreign : false } },
	}, extra ?? {} ) );
};
const tilesOf = function( w ) { return findAll( w.mount, function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.place !== undefined } ) };
const stepOf = function( w, kind, key, form ) { return idOf( w, 'theme-lab-variant-'+ kind+ '-'+ key+ ( form === '' ? '' : '-'+ form ) ) };

{
	// The first level: two tiles, one for the header and one for the footer, each one button that opens its list
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PLACED(), [ 'frames' ] );

	const tiles = tilesOf( w );

	check( 'the area Header & footer shows two tiles, the header and the footer, and no list of a place', tiles.map( function( tile ) { return tile.dataset.place } ).join() === 'header,footer' && placeRowsOf( w ).length === 0 );
	check( '...a tile says its place, the block and the form the website shows there, and how many forms the place has: the header has 4 with the block of one form', flat( tiles[0] ).indexOf( T('blocks/side/header/one') ) !== -1 && flat( tiles[0] ).indexOf( 'Name of top-bar · Full' ) !== -1 && flat( tiles[0] ).indexOf( w.h.ui.format( T('pool/forms'), 4 ) ) !== -1
		&& flat( tiles[1] ).indexOf( 'Name of bottom-bar' ) !== -1 && flat( tiles[1] ).indexOf( T('pool/forms/one') ) !== -1 );
	check( '...the whole tile is one button that carries the name of the place, and the tile holds no other button: a button in a button is not one', tiles.every( function( tile ) { return findAll( tile, function( n ) { return n.tagName === 'BUTTON' } ).length === 1 } ) && idOf( w, 'theme-lab-frames-open-header' ).getAttribute('aria-label') === T('frames/open/header') && idOf( w, 'theme-lab-frames-open-footer' ).getAttribute('aria-label') === T('frames/open/footer') );
	check( '...the bar of the lab has neither Import from pool nor New header on the first level', w.h.admin['theme-lab'].blocks.state.lab.lead('import').hidden === true && w.h.admin['theme-lab'].blocks.state.lab.lead('make').hidden === true );

	const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } );

	check( 'the picture of each tile is asked for once, as the working theme\'s form that the website shows, in the language of the work', asked.length === 2 && JSON.stringify( asked[0].payload ) === JSON.stringify( { kind : 'working', key : 'working', block : 'top-bar', variant : '', locale : 'en_US', token : '' } ) && asked[1].payload.block === 'bottom-bar' );
	w.reply( 'theme-lab/pool-tile', 200, { state : 'ok', token : 'a1', query : 'nino-preview=a1', ttl : 900, address : '/' } );
	w.reply( 'theme-lab/pool-tile', 200, { state : 'off', token : '', query : '', ttl : 0, address : '' } );

	const frames = findAll( w.mount, function( n ) { return n.tagName === 'IFRAME' && String( n.className ).indexOf('theme-lab-frames-frame') !== -1 } );

	check( '...the answer is a picture without a page to use: a frame that holds the form, with no right at all, and a form that needs a feature that is off says so in the place of the picture', frames.length === 1 && frames[0].getAttribute('sandbox') === '' && frames[0].getAttribute('src').indexOf('nino-preview=a1') !== -1 && frames[0].getAttribute('aria-hidden') === 'true' && flat( tiles[1] ).indexOf( T('pool/tile/off') ) !== -1 );
}

{
	// A place the website shows nothing in, and a place the project wrote itself: the tile says it with its own sentence and asks for no picture
	const w = world();

	w.open( PLACED( { frames : { header : { block : '', found : false, form : '', foreign : false }, footer : { block : 'bottom-bar', found : true, form : '', foreign : true } } } ), [ 'frames' ] );

	const tiles = tilesOf( w );

	check( 'a place with no block of the theme says so in its tile, the place the project wrote says that', flat( tiles[0] ).indexOf( T('frames/tile/none/header') ) !== -1 && flat( tiles[1] ).indexOf( T('frames/tile/foreign/footer') ) !== -1 );
	check( '...and no picture is asked for for either', w.requests.every( function( r ) { return r.action !== 'theme-lab/pool-tile' } ) );
}

{
	// A press on a tile opens the list of its place: the address, the context bar with the way back, the rows, the buttons of the bar - and the way back holds the focus on the tile
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PLACED(), [ 'frames' ] );
	fire( idOf( w, 'theme-lab-frames-open-header' ), 'click' );

	const bar = findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } ).pop();
	const lab = w.h.admin['theme-lab'].blocks.state.lab;

	check( 'a press on the tile of the header writes the address #theme-lab/frames/header and opens the list: a row for each form of each block, the forms of a block together', JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'frames', 'header' ] ) && placeRowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'top-bar,top-bar/slim,top-bar/tiny,alt-bar' );
	check( '...the tiles are out of view, the context bar says the way back to Header & footer and the name of the place, and the rows say the block and the form', findAll( w.mount, function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('theme-lab-frames-tiles') !== -1 } )[0].hidden === true && bar !== undefined && flat( bar ).indexOf( T('area/frames') ) !== -1 && flat( bar ).indexOf( T('blocks/side/header/one') ) !== -1
		&& cellsOf( rowOf( w, 'top-bar/slim' ) )[0].indexOf( 'Name of top-bar · Slim' ) === 0 && cellsOf( rowOf( w, 'alt-bar' ) )[0].indexOf( 'Name of alt-bar' ) === 0 && cellsOf( rowOf( w, 'alt-bar' ) )[0].indexOf( ' · ' ) === -1 );
	check( '...Import from pool and New header stand in the bar', lab.lead('import').hidden === false && lab.lead('make').hidden === false && flat( lab.lead('make') ) === T('frames/new/header') );
	check( '...the key of the block stands under the name, with the form where the block has more than one', cellsOf( rowOf( w, 'top-bar/slim' ) )[0].indexOf( 'top-bar · slim' ) !== -1 && cellsOf( rowOf( w, 'top-bar' ) )[0].indexOf( 'top-bar · '+ T('blocks/forms/base') ) !== -1 && cellsOf( rowOf( w, 'alt-bar' ) )[0].indexOf( 'alt-bar' ) !== -1 && cellsOf( rowOf( w, 'alt-bar' ) )[0].indexOf( 'alt-bar · ' ) === -1 );

	const back = findAll( bar, function( n ) { return n.tagName === 'A' } )[0];

	fire( back, 'click' );
	check( 'the way back is the tiles with the address of the area, and the focus is on the tile of the place that was left', JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'frames' ] ) && placeRowsOf( w ).length === 0 && w.h.doc.activeElement === idOf( w, 'theme-lab-frames-open-header' ) && lab.lead('import').hidden === true );
}

{
	// The address names a place: the list is the first thing in view, and an address that names no place is the tiles
	const w = world();

	w.open( PLACED(), [ 'frames', 'footer' ] );
	check( 'an address with a place opens its list', placeRowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'bottom-bar' );
	check( '...and the bar says New footer', flat( w.h.admin['theme-lab'].blocks.state.lab.lead('make') ) === T('frames/new/footer') );

	const x = world();

	x.open( PLACED(), [ 'frames', 'nonsense' ] );
	check( 'an address with a place that is none is written over with the tiles', JSON.stringify( x.h.router.current().parts ) === JSON.stringify( [ 'frames' ] ) && placeRowsOf( x ).length === 0 );
}

{
	// The order of the rows: the buttons say what they can do. A form moves among the forms of its block, block.tpl stays the first, and a form at the end of its block moves the block as a whole
	const w = world();

	w.open( PLACED(), [ 'frames', 'header' ] );

	const off = function( kind, key, form ) { return stepOf( w, kind, key, form ).disabled === true };

	check( 'the first row has no Up and the last row has no Down', off( 'up', 'top-bar', '' ) === true && off( 'down', 'alt-bar', '' ) === true );
	check( '...block.tpl of a block with variants has no Down: it stays the first form, and the first variant has no Up for the same reason', off( 'down', 'top-bar', '' ) === true && off( 'up', 'top-bar', 'slim' ) === true );
	check( '...the other buttons are on: Down of a middle form, Up of the last one, Down of the last form of a block and Up of the first form of the next block', off( 'down', 'top-bar', 'slim' ) === false && off( 'up', 'top-bar', 'tiny' ) === false && off( 'down', 'top-bar', 'tiny' ) === false && off( 'up', 'alt-bar', '' ) === false );

	fire( stepOf( w, 'down', 'top-bar', 'slim' ), 'click' );

	const swapped = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-order' } );

	check( 'Down on a middle form changes its place with the next form of the block: the order of the variants is sent, and no order of the blocks', swapped !== undefined && JSON.stringify( swapped.payload.order ) === JSON.stringify( [ 'tiny', 'slim' ] ) && swapped.payload.key === 'top-bar' && none( w, 'theme-lab/block-order' ) );

	const up = world();

	up.open( PLACED(), [ 'frames', 'header' ] );
	fire( stepOf( up, 'up', 'top-bar', 'tiny' ), 'click' );
	check( 'Up on the last form of a block changes its place with the form before it: the order of the variants, and no order of the blocks', JSON.stringify( up.requests.find( function( r ) { return r.action === 'theme-lab/variant-order' } )?.payload.order ) === JSON.stringify( [ 'tiny', 'slim' ] ) && none( up, 'theme-lab/block-order' ) );

	const x = world();

	x.open( PLACED(), [ 'frames', 'header' ] );
	fire( stepOf( x, 'down', 'top-bar', 'tiny' ), 'click' );

	const moved = x.requests.find( function( r ) { return r.action === 'theme-lab/block-order' } );

	check( 'Down on the last form of a block moves the block under the next one: the order of the keys of the place is sent on the stamp the screen read', moved !== undefined && JSON.stringify( moved.payload ) === JSON.stringify( { stamp : 'stamp-1', place : 'header', order : [ 'alt-bar', 'top-bar' ] } ) && none( x, 'theme-lab/variant-order' ) );

	const said = [];

	x.h.ui.say = function( words ) { said.push( words ) };
	x.reply( 'theme-lab/block-order', 200, { stamp : 'stamp-2' } );
	check( '...the answer says the order is saved and reads the lab anew', said[said.length - 1] === T('frames/ordered') && x.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );

	x.reply( 'theme-lab/list', 200, PLACED() );
	check( '...the lab read anew keeps the list of the place in view, and the focus is on the name of the form that moved', placeRowsOf( x ).length === 4 && x.h.doc.activeElement === idOf( x, 'theme-lab-variant-edit-top-bar-tiny' ) );

	const y = world();

	y.open( PLACED(), [ 'frames', 'header' ] );
	fire( stepOf( y, 'up', 'alt-bar', '' ), 'click' );
	check( 'Up on the first form of a block moves the block over the one before it', JSON.stringify( y.requests.find( function( r ) { return r.action === 'theme-lab/block-order' } )?.payload.order ) === JSON.stringify( [ 'alt-bar', 'top-bar' ] ) );

	const z = world();

	z.open( PLACED(), [ 'frames', 'header' ] );
	z.h.admin['theme-lab'].model.state.files['theme.css'] = 'x { }';
	fire( stepOf( z, 'down', 'top-bar', 'tiny' ), 'click' );
	check( 'where a draft stands the area says to wait and sends no order', none( z, 'theme-lab/block-order' ) );
}

{
	// The menu behind More actions, and what the names of its entries do on the first form of a block and on a form of a block with one form
	const w = world();

	w.open( PLACED(), [ 'frames', 'header' ] );

	const names = function( key ) { return itemsOf( rowOf( w, key ) ).map( flat ) };

	check( 'a variant has Edit, Rename, Details, New variant, Copy to the block pool, Rename block and Delete in its menu', names( 'top-bar/slim' ).join() === [ T('blocks/variants/edit'), T('blocks/variants/rename'), T('blocks/details'), T('blocks/variants/make'), T('pool/copy/title'), T('frames/menu/block-rename'), T('blocks/variants/remove') ].join() );
	check( '...block.tpl of a block with forms takes the block with all its forms in Delete block, and the block with one form has Delete', names( 'top-bar' ).slice( -1 )[0] === T('frames/menu/block-remove') && names( 'alt-bar' ).slice( -1 )[0] === T('blocks/remove') );
	check( '...Rename on a variant opens the dialog of its label, on a block with one form the dialog of the names of the block', pressItem( w, 'top-bar/slim', T('blocks/variants/rename') ) === true && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/variants/rename/title'), 'Name of top-bar · Slim' ) ) !== -1 );
	w.press( Nino_cancel( w ) );
	check( '...and Rename block opens the dialog of the key of the block', pressItem( w, 'top-bar/slim', T('frames/menu/block-rename') ) === true && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/rename/title'), 'top-bar' ) ) !== -1 );
}

{
	// Rename of a block with one form is the dialog of the names of the block: a block with forms has the dialog of the label of the form
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PLACED(), [ 'frames', 'header' ] );
	check( 'Rename on the one form of a block opens the dialog of its names, and its answer is the save of the names of the block - no variant is renamed', pressItem( w, 'alt-bar', T('blocks/variants/rename') ) === true && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('blocks/variants/rename/title'), 'Name of alt-bar' ) ) !== -1 );
	findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' } ).forEach( function( input ) { typeInto( input, 'Alt strip' ) } );
	w.press( T('blocks/variants/rename/submit') );
	check( '...it sends block-save, not variant-rename', w.requests.some( function( r ) { return r.action === 'theme-lab/block-save' && r.payload.key === 'alt-bar' } ) && none( w, 'theme-lab/variant-rename' ) );
}

{
	// After a deletion in the list of a place the focus is on its search: the row is gone, and so is the button the focus was on
	const search = function( x ) { return findAll( findAll( x.mount, function( n ) { return String( n.className ).indexOf('theme-lab-frames-place') !== -1 } )[0], function( n ) { return n.tagName === 'INPUT' && n.type === 'search' } )[0] };

	const w = world();

	w.open( PLACED(), [ 'frames', 'header' ] );
	pressItem( w, 'top-bar/slim', T('blocks/variants/remove') );
	w.press( T('blocks/variants/remove/yes') );
	w.reply( 'theme-lab/variant-remove', 200, { stamp : 'stamp-2', hard : false } );
	w.reply( 'theme-lab/list', 200, PLACED() );
	check( 'a variant that is deleted in the list of a place: the focus is on the search of the list', search( w ) !== undefined && w.h.doc.activeElement === search( w ) );

	const x = world();

	x.open( PLACED(), [ 'frames', 'header' ] );
	pressItem( x, 'alt-bar', T('blocks/remove') );
	x.press( T('blocks/remove/yes') );
	x.reply( 'theme-lab/block-remove', 200, { stamp : 'stamp-2', hard : false } );
	x.reply( 'theme-lab/list', 200, PLACED() );
	check( 'a block that is deleted in the list of a place: the focus is on the search of the list', search( x ) !== undefined && x.h.doc.activeElement === search( x ) );
}

{
	// Another area takes the screen: the list of the place is closed, the buttons of the bar are gone, and the address is the area's that is shown
	const w = world();

	w.open( PLACED(), [ 'frames', 'header' ] );

	const lab = w.h.admin['theme-lab'].blocks.state.lab;

	findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-blocks' } )[0].click();
	check( 'a tab of another area closes the list of the place, and the bar has the button of that area - New block - and not New header', placeRowsOf( w ).length === 0 && flat( lab.lead('make') ) === T('bar/make') && JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'blocks' ] ) );
	findAll( w.head, function( n ) { return n.id === 'theme-lab-areas-frames' } )[0].click();
	check( '...and the tab of Header & footer is the tiles, not the list that was left', placeRowsOf( w ).length === 0 && tilesOf( w ).length === 2 && JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'frames' ] ) );
}

{
	// Where the kernel has no shell to draw a block in, the notice is said once: over the tiles, and over the list of a place that is in view
	const meta = { categories : [ 'intro', 'content', 'trust' ], limits : { name : 80, description : 300, key : 40, id : 32 }, shell : false };
	const area = function( x ) { return findAll( x.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-frames-area') !== -1 } )[0] };
	const count = function( x ) { return flat( area( x ) ).split( T('blocks/no-shell') ).length - 1 };

	const w = world();

	w.open( PLACED( { blockMeta : meta } ), [ 'frames' ] );
	check( 'the notice that there is no shell is said once over the tiles', count( w ) === 1 );

	const x = world();

	x.open( PLACED( { blockMeta : meta } ), [ 'frames', 'header' ] );
	check( '...and once over the list of a place', count( x ) === 1 );
}

{
	// A press on a row opens the sheet of its form, and the way back from the sheet of a block of the header is the list of the header
	const w = world();
	const sheet = element('div');
	const known = w.h.doc.getElementById;
	const opened = [];

	sheet.id = 'theme-lab-sheet';
	w.h.doc.getElementById = function( id ) { return id === 'theme-lab-sheet' ? sheet : known( id ) };
	w.h.Nino.admin.workLocale.current = 'en_US';
	w.h.Nino.admin.builder = { editor : { open : function( adapter ) { opened.push( adapter ); return true }, close : function() {}, state : function() { return { locale : 'en_US', extra : {} } } } };
	w.open( PLACED(), [ 'frames', 'header' ] );
	fire( rowOf( w, 'top-bar/slim' ), 'click' );

	const asked = w.requests.find( function( r ) { return r.action === 'theme-lab/block-open' } );

	check( 'a press on the row of a form asks for its sheet: the key of the block and the name of the form', asked !== undefined && asked.payload.key === 'top-bar' && asked.payload.variant === 'slim' && JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'blocks', 'top-bar', 'slim' ] ) );
	w.reply( 'theme-lab/block-open', 200, { key : 'top-bar', side : 'header', stamp : 'stamp-1', name : { en_US : 'Name of top-bar' }, template : 'page-home', contentLocale : 'en_US', tree : [] } );

	const adapter = opened[0];

	check( '...the way back from the sheet is the list of the header, named by the word of the place, and not the table of the blocks', adapter !== undefined && adapter.frameBlock === true && JSON.stringify( adapter.back().parts ) === JSON.stringify( [ 'frames', 'header' ] ) && adapter.back().name === T('blocks/side/header/one') );
}

{
	// Blocks has no header and no footer: its table, its bar and its notices are those of the blocks of the pages, and the pool is imported from the bar of either area
	const w = world();

	w.open( PLACED(), [ 'blocks' ] );
	check( 'the table of the blocks holds the blocks of the pages and neither a header nor a footer', rowKeys( w ).join() === 'used-one' && rowOf( w, 'top-bar' ) === undefined );
	check( '...and says nothing of the website\'s header or footer above the table, where the website has none: that is said in the area of the place', ( function() {

		const x = world();

		x.open( PLACED( { frames : { header : { block : '', found : false, form : '', foreign : true }, footer : { block : '', found : false, form : '', foreign : false } } } ), [ 'blocks' ] );

		return findAll( x.mount, function( n ) { return n.tagName === 'DIV' && String( n.className ).indexOf('theme-lab-blocks-main') !== -1 } ).every( function( area ) { return flat( area ).indexOf( T('blocks/frames/foreign/header') ) === -1 && flat( area ).indexOf( T('blocks/frames/none/footer') ) === -1 } );
	} )() );
}

// --- M3. the shapes of the lists: three tiles to a row, four, and the table ---------------------------------------------------------

// The buttons that choose the shape of a list, in the order three, four, table; the tiles of a list and the rows the tiles are for
const shapesIn = function( root ) { return findAll( root, function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } ) };
const pickShape = function( root, key ) { fire( shapesIn( root ).find( function( one ) { return one.getAttribute('aria-label') === T('pool/view/'+ key) } ), 'click' ) };
const shapeOf = function( root ) { return ( shapesIn( root ).find( function( one ) { return one.getAttribute('aria-pressed') === 'true' } ) ?? element('button') ).getAttribute('aria-label') };
const labTiles = function( root ) { return findAll( root, function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.row !== undefined && String( n.className ).split(' ').indexOf('theme-lab-pool-tile') !== -1 } ) };
const labTileIn = function( root, key ) { return labTiles( root ).find( function( one ) { return one.dataset.row === key } ) };
const labTile = function( w, key ) { return labTiles( w.mount ).find( function( one ) { return one.dataset.row === key } ) };
const frameIn = function( node ) { return findAll( node, function( n ) { return n.tagName === 'IFRAME' && String( n.className ).split(' ').indexOf('theme-lab-pool-frame') !== -1 } )[0] };
const buttonsIn = function( node ) { return findAll( node, function( n ) { return n.tagName === 'BUTTON' } ) };
const pictureIn = function( node ) { return findAll( node, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };
const gridOf = function( root ) { return findAll( root, function( n ) { return n.tagName === 'UL' && String( n.className ).split(' ').indexOf('nino-admin-tiles') !== -1 } )[0] };
// The button of the menu of a tile is pressed and the item that has the name is pressed: the item presses the button of the row
const pressTileItem = function( tile, name ) {

	fire( menuOf( tile ), 'click' );

	const item = itemsOf( tile ).find( function( one ) { return flat( one ) === name } );

	if( item !== undefined )
		fire( item, 'click' );

	return item !== undefined;
};
// The element of a list by its class: the area Styles, Blocks and Header & footer are all in the page, and each has its own shapes
const listBy = function( w, className ) { return findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf( className ) !== -1 } )[0] ?? element('div') };
const blocksList = function( w ) { return listBy( w, 'theme-lab-blocks-table' ) };
const placeList = function( w ) { return listBy( w, 'theme-lab-frames-place' ) };
const TILE_OK = function( token ) { return { state : 'ok', token : token, query : 'nino-preview='+ token, ttl : 900, address : '/' } };
const DEMO_OK = function( token ) { return { state : 'ok', token : token, query : 'nino-preview='+ token, ttl : 900, address : '/', stamp : 'stamp-1' } };
const demoAsked = function( w ) { return w.requests.filter( function( r ) { return r.action === 'theme-lab/demo-tile' } ) };
const tileAsked = function( w ) { return w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } ) };

{
	// The list of the groups in Styles: the table is what it starts as, the tiles show the demo of each group in the saved theme, the choice is kept when the lab is read anew
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( LISTED(), [ 'looks' ] );

	const styles = function() { return listBy( w, 'theme-lab-components-list' ) };

	check( 'the list of the groups offers three tiles to a row, four to a row and the table - named as the window of the pool names them - and starts as the table', shapesIn( styles() ).map( function( one ) { return one.getAttribute('aria-label') } ).join() === [ T('pool/view/3'), T('pool/view/4'), T('pool/view/table') ].join() && shapeOf( styles() ) === T('pool/view/table') && labTiles( styles() ).length === 0 );
	check( '...a table has no picture, so none is asked for', demoAsked( w ).length === 0 );

	pickShape( styles(), '3' );

	const keys = rowsOf( w ).length === 0 ? labTiles( styles() ).map( function( one ) { return one.dataset.row } ) : [];

	check( 'three to a row: a tile for each group, the page first, in the grid of the kernel', keys.join() === 'page,section,button,countdown,footer,header' && String( gridOf( styles() ).className ).split(' ').indexOf('nino-admin-tiles--3') !== -1 && rowsOf( w ).length === 0 );

	const asked = demoAsked( w );

	check( 'the picture of a tile is the demo of its group - asked for with the group and no token, the page as page - once for each tile', asked.length === 6 && asked.map( function( r ) { return r.payload.group } ).join() === 'page,section,button,countdown,footer,header' && asked.every( function( r ) { return r.payload.token === '' && Object.keys( r.payload ).join() === 'group,token' } ) );
	w.reply( 'theme-lab/demo-tile', 200, DEMO_OK( 'd1' ) );
	w.reply( 'theme-lab/demo-tile', 200, { state : 'demo' } );

	const first = frameIn( labTileIn( styles(), 'page' ) );

	check( '...the answer is a frame with no right at all, the size of the page of a desktop, in the picture of the tile', first !== undefined && first.getAttribute('sandbox') === '' && first.getAttribute('src') === '/site/?nino-preview=d1' && first.getAttribute('aria-hidden') === 'true' && first.parentNode === pictureIn( labTileIn( styles(), 'page' ) ) );
	check( '...a group with no demo says so in its picture, as a look with none does in the pool', frameIn( labTileIn( styles(), 'section' ) ) === undefined && flat( pictureIn( labTileIn( styles(), 'section' ) ) ) === T('lookpool/state/demo') );

	const tile = labTileIn( styles(), 'section' );
	const open = idOf( w, 'theme-lab-component-open-section' );

	check( 'a press on the picture is the press on the row: its own button, named for what it opens, beside the bar and not in the picture - and the tile holds no other button', open !== undefined && open.parentNode === tile && open.getAttribute('aria-label') === w.h.ui.format( T('components/open/of'), 'Section' ) && buttonsIn( tile ).length === 1 );
	check( '...the name of the group stands in the bar, with what the table says of its styles', flat( findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 } )[0] ).indexOf( 'Section' ) === 0 );
	fire( open, 'click' );
	check( '...it opens the group, and the address says so', JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'looks', 'section' ] ) );
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the way back is the tiles, as the list was left', shapeOf( styles() ) === T('pool/view/3') && labTiles( styles() ).length === 6 );

	const before = demoAsked( w ).length;

	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, LISTED() );
	check( 'the lab is read anew: the list is back as tiles - the choice is kept for the session - and the pictures the ledger holds are asked for once', shapeOf( styles() ) === T('pool/view/3') && labTiles( styles() ).length === 6 && demoAsked( w ).length === before );

	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, LISTED( { stamp : 'stamp-2' } ) );
	check( 'a theme that was saved since is another picture: the key has the stamp, so every tile asks anew, with no token', demoAsked( w ).length === before + 6 && demoAsked( w ).slice( before ).every( function( r ) { return r.payload.token === '' } ) );
	pickShape( styles(), '4' );
	check( 'four to a row is the other grid', String( gridOf( styles() ).className ).split(' ').indexOf('nino-admin-tiles--4') !== -1 && labTiles( styles() ).length === 6 );
}

{
	// The pictures show the saved theme: while a draft stands, the list says so in a sentence - in the shapes that have pictures
	const w = world();

	w.open( LISTED(), [ 'looks' ] );

	const sentence = function() { return findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-components-draft') !== -1 } )[0] };

	check( 'with no draft the list says nothing of one, in either shape', sentence().hidden === true && flat( sentence() ) === T('components/draft') );
	w.h.admin['theme-lab'].model.change( 'theme.css', '.a {}' );
	pickShape( w.mount, '3' );
	check( 'with a draft, in tiles, the sentence says that the pictures show the saved theme', sentence().hidden === false );
	pickShape( w.mount, 'table' );
	check( '...in the table, which has no pictures, it is gone', sentence().hidden === true );
	pickShape( w.mount, '4' );
	check( '...and it is back in the other shape of tiles', sentence().hidden === false );
	w.h.admin['theme-lab'].model.change( 'theme.css', null );
	w.h.admin['theme-lab'].model.reset?.();
}

{
	// The list of the blocks: a tile for each block with the picture of its standard form, its name, key and kind, how many forms it has and the buttons of its row
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PREISE( { blocks : [ ENTRY( 'preise', 'page', { variants : 2, forms : [ FORM( '', 'Three' ), FORM( 'vier', 'Four', [], { standard : true } ), FORM( 'drei-eins', 'Three plus one', [ 'countdown' ] ) ].map( function( one, at ) { return at === 0 ? Object.assign( one, { standard : false } ) : one } ) } ), ENTRY( 'used-one', 'page' ), ENTRY( 'dead-one', 'page', { state : 'refused', why : 'the root has no id', category : '' } ), ENTRY( 'top-bar', 'header' ) ] } ), [ 'blocks' ] );

	check( 'the list starts as the table, and a block that is a header is not in it', shapeOf( blocksList(w) ) === T('pool/view/table') && labTiles( blocksList(w) ).length === 0 && tileAsked( w ).length === 0 );
	pickShape( blocksList(w), '3' );
	check( 'three to a row: a tile for each block of the pages', labTiles( blocksList(w) ).map( function( one ) { return one.dataset.row } ).join() === 'dead-one,preise,used-one' || labTiles( blocksList(w) ).map( function( one ) { return one.dataset.row } ).sort().join() === 'dead-one,preise,used-one' );

	const asked = tileAsked( w );

	check( 'the picture of a block is its standard form of the working theme - asked for as the first level of Header & footer asks for a form - one for each block the kernel reads', asked.length === 2 && JSON.stringify( asked[0].payload ) === JSON.stringify( { kind : 'working', key : 'working', block : 'preise', variant : 'vier', locale : 'en_US', token : '' } ) && asked[1].payload.block === 'used-one' && asked[1].payload.variant === '' );
	check( '...a block the kernel does not read says why in its picture and asks for none', flat( pictureIn( labTile( w, 'dead-one' ) ) ) === w.h.ui.format( T('blocks/state/refused'), 'the root has no id' ) );
	w.reply( 'theme-lab/pool-tile', 200, TILE_OK( 'b1' ) );
	w.reply( 'theme-lab/pool-tile', 200, { state : 'off', token : '', query : '', ttl : 0, address : '' } );
	check( '...a form that needs a feature that is off says so, as in the pool', frameIn( labTile( w, 'preise' ) ) !== undefined && flat( pictureIn( labTile( w, 'used-one' ) ) ) === T('pool/tile/off') );

	const tile = labTile( w, 'preise' );
	const bar = findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 } )[0];

	check( 'the bar has the name, the key and the kind of the block, and how many forms it has, block.tpl counted', flat( bar ).indexOf( 'Name of preise' ) === 0 && flat( bar ).indexOf( 'preise · '+ T('blocks/category/content') ) !== -1 && flat( bar ).indexOf( w.h.ui.format( T('pool/forms'), 3 ) ) !== -1 );
	check( 'the buttons of the row are in the bar: Edit, the menu and Delete, each with the name of the block - and the picture has a button of its own beside them, named for what it opens', findAll( bar, function( n ) { return n.id === 'theme-lab-block-edit-preise' } ).length === 1 && menuOf( tile ) !== undefined && findAll( bar, function( n ) { return n.id === 'theme-lab-block-remove-preise' } ).length === 1
		&& ( idOf( w, 'theme-lab-block-variants-preise' ) ?? element('button') ).getAttribute('aria-label') === w.h.ui.format( T('blocks/open/of'), 'Name of preise' ) && ( idOf( w, 'theme-lab-block-variants-preise' ) ?? element('button') ).parentNode === tile );
	fire( menuOf( tile ), 'click' );
	check( '...the menu has what the row has: Details, Copy to the block pool and Rename, and Hide, which the switch of the table has', itemsOf( tile ).map( flat ).join() === [ T('blocks/details'), T('pool/copy/title'), T('blocks/forms/hide'), T('blocks/rename') ].join() );
	fire( menuOf( tile ), 'click' );

	fire( idOf( w, 'theme-lab-block-variants-preise' ), 'click' );
	check( 'a press on the picture opens the forms of the block, as a press on the row does', idOf( w, 'theme-lab-variant-make-preise' ) !== undefined );
}

{
	// The switch Hidden of a block: a soft change on the stamp the screen read, and the switch stands as the server answered. A block the kernel does not read has none
	const entries = function( hidden ) { return [ ENTRY( 'big-hero', 'page', { unlisted : hidden } ), ENTRY( 'used-one', 'page', { unlisted : true } ), ENTRY( 'dead-one', 'page', { state : 'refused', why : 'the root has no id' } ) ] };
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( BLOCKS( { blocks : entries( false ) } ), [ 'blocks' ] );

	const mine = idOf( w, 'theme-lab-block-unlisted-big-hero' );
	const other = idOf( w, 'theme-lab-block-unlisted-used-one' );

	check( 'each block the kernel reads has a switch Hidden in its row, named for the block, on where block.json hides the block; a block it does not read has none', mine !== undefined && mine.checked === false && other !== undefined && other.checked === true
		&& mine.getAttribute('aria-label') === w.h.ui.format( T('blocks/unlisted/of'), 'Name of big-hero' ) && idOf( w, 'theme-lab-block-unlisted-dead-one' ) === undefined );
	check( 'the menu of a row of the table has no Hide: the switch is where it is done', pressItem( w, 'big-hero', T('blocks/forms/hide') ) === false && pressItem( w, 'used-one', T('blocks/forms/show') ) === false );
	mine.checked = true;
	fire( mine, 'change' );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-unlisted' } );

	check( 'the switch sends the block and the state it was switched to, on the stamp the screen read, and nothing else - the block is hidden without a question, used or not', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'big-hero', unlisted : true } ) && w.dialog() === null );
	w.reply( 'theme-lab/block-unlisted', 200, { stamp : 'stamp-2', key : 'big-hero', unlisted : true } );
	w.reply( 'theme-lab/list', 200, BLOCKS( { blocks : entries( true ) } ) );
	check( 'a good answer reads the lab anew: the switch is on, and the focus is on it', idOf( w, 'theme-lab-block-unlisted-big-hero' ).checked === true && w.h.doc.activeElement === idOf( w, 'theme-lab-block-unlisted-big-hero' ) );

	const off = idOf( w, 'theme-lab-block-unlisted-big-hero' );

	off.checked = false;
	fire( off, 'change' );
	check( '...and a switch that is turned off sends unlisted false', w.requests.filter( function( r ) { return r.action === 'theme-lab/block-unlisted' } ).pop().payload.unlisted === false );

	const y = world();
	const told = [];

	y.h.Nino.admin.workLocale.current = 'en_US';
	y.h.ui.say = function( words ) { told.push( words ) };
	y.open( BLOCKS( { blocks : entries( false ) } ), [ 'blocks' ] );

	const input = idOf( y, 'theme-lab-block-unlisted-big-hero' );

	input.checked = true;
	fire( input, 'change' );
	y.reply( 'theme-lab/block-unlisted', 409, { error : 'x', code : 'theme-lab_block_unlisted_side', params : [], field : 'key' } );
	check( 'a refusal says why and puts the switch back by reading the lab anew, which draws it as the lab has it', y.requests.filter( function( r ) { return r.action === 'theme-lab/list' } ).length === 1 && told.length === 1 );

	const d = world();
	const said = [];

	d.h.Nino.admin.workLocale.current = 'en_US';
	d.h.ui.say = function( words ) { said.push( words ) };
	d.open( BLOCKS( { blocks : entries( false ) } ), [ 'blocks' ] );
	d.h.admin['theme-lab'].model.state.files['theme.css'] = 'x { }';

	const held = idOf( d, 'theme-lab-block-unlisted-big-hero' );
	const asked = d.requests.length;

	held.checked = true;
	fire( held, 'change' );
	check( 'where a draft stands the switch says so, goes back to where it was and sends nothing', d.requests.length === asked && held.checked === false && said[said.length - 1] === T('blocks/wait') );
	delete d.h.admin['theme-lab'].model.state.files['theme.css'];
}

{
	// The tile of a hidden block says Hidden as a badge, and its menu has Show where the table has the switch on; a block that is offered has Hide
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( BLOCKS( { blocks : [ ENTRY( 'big-hero', 'page' ), ENTRY( 'used-one', 'page', { unlisted : true } ) ] } ), [ 'blocks' ] );
	pickShape( blocksList(w), '3' );
	check( 'a tile that is hidden has the mark Hidden in its bar, and a tile that is offered has none', flat( labTile( w, 'used-one' ) ).indexOf( T('pool/form/hidden') ) !== -1 && flat( labTile( w, 'big-hero' ) ).indexOf( T('pool/form/hidden') ) === -1 );
	fire( menuOf( labTile( w, 'big-hero' ) ), 'click' );
	check( '...the menu of a block that is offered has Hide', itemsOf( labTile( w, 'big-hero' ) ).map( flat ).indexOf( T('blocks/forms/hide') ) !== -1 );
	fire( menuOf( labTile( w, 'big-hero' ) ), 'click' );
	fire( menuOf( labTile( w, 'used-one' ) ), 'click' );
	check( '...and the menu of a block that is hidden has Show', itemsOf( labTile( w, 'used-one' ) ).map( flat ).indexOf( T('blocks/forms/show') ) !== -1 );
	fire( menuOf( labTile( w, 'used-one' ) ), 'click' );
	pressTileItem( labTile( w, 'used-one' ), T('blocks/forms/show') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/block-unlisted' } );

	check( 'Show in the menu of a tile sends what the switch of the row sends', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'used-one', unlisted : false } ) );
	w.reply( 'theme-lab/block-unlisted', 200, { stamp : 'stamp-2' } );
	w.reply( 'theme-lab/list', 200, BLOCKS( { blocks : [ ENTRY( 'big-hero', 'page' ), ENTRY( 'used-one', 'page' ) ] } ) );
	check( '...the shape stays, the badge is gone, and the focus is on the menu button of the tile', labTiles( blocksList(w) ).length === 2 && flat( labTile( w, 'used-one' ) ).indexOf( T('pool/form/hidden') ) === -1 && w.h.doc.activeElement === menuOf( labTile( w, 'used-one' ) ) );
}

{
	// The block is renamed in its tile: the lab is read anew, and the focus is on the menu button of the tile of the block - as it is on the row in the table
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );
	pickShape( blocksList(w), '4' );
	check( 'four to a row: the tile of a block has no picture for a form that is not asked for before an answer', String( gridOf( blocksList(w) ).className ).split(' ').indexOf('nino-admin-tiles--4') !== -1 && labTile( w, 'used-one' ) !== undefined );
	pressTileItem( labTile( w, 'big-hero' ), T('blocks/rename') );

	const field = findAll( w.dialog(), function( n ) { return n.tagName === 'INPUT' && n.value === 'big-hero' } )[0];

	field.value = 'big-hero-2';
	w.press( T('blocks/rename/submit') );
	w.reply( 'theme-lab/block-rename', 200, { stamp : 'stamp-2', from : 'big-hero', key : 'big-hero-2' } );

	const moved = BLOCKS();

	moved.blocks.forEach( function( one ) { if( one.key === 'big-hero' ) one.key = 'big-hero-2' } );
	w.reply( 'theme-lab/list', 200, moved );
	check( 'Rename done: the shape stays, and the focus is on the menu button of the tile of the new key', w.dialog() === null && shapeOf( blocksList(w) ) === T('pool/view/4') && w.h.doc.activeElement === menuOf( labTile( w, 'big-hero-2' ) ) );
}

{
	// The forms of a block: the table is what the list starts as - the shape is held for the session, for every block - and a tile has what the row has, and the switch Hidden and Set as standard in its menu
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	check( 'the forms are a table to begin with, with the shapes beside the search', formRows( w ).length === 3 && shapeOf( findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-block-forms') !== -1 } )[0] ) === T('pool/view/table') && tileAsked( w ).length === 0 );

	const forms = function() { return findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-block-forms') !== -1 } )[0] };

	pickShape( forms(), '3' );

	const keys = function() { return labTiles( forms() ).map( function( one ) { return one.dataset.row } ).join() };

	check( 'three to a row: a tile for each form, block.tpl first', keys() === '-,vier,drei-eins' && formRows( w ).length === 0 );
	check( '...the picture of a tile is its form of the working theme, a form that needs a feature that is off has none and says so', tileAsked( w ).map( function( r ) { return r.payload.variant } ).join() === ',vier' && flat( pictureIn( labTile( w, 'drei-eins' ) ) ) === T('pool/tile/off') );
	check( '...the name of the form stands in the bar with its short name under it, and the mark Standard as a badge where the form is the standard form', flat( labTile( w, '-' ) ).indexOf( 'Three' ) === 0 && flat( labTile( w, 'vier' ) ).indexOf( 'vier' ) !== -1 && flat( labTile( w, '-' ) ).indexOf( T('blocks/forms/mark/standard') ) !== -1 && flat( labTile( w, 'vier' ) ).indexOf( T('blocks/forms/mark/standard') ) === -1 );
	check( '...Up and Down stand in view as they do in the row, the rest is behind More actions, with Set as standard and Hide among it - the standard form is always offered, so it has no Hide', ( itemsOf( labTile( w, 'vier' ) ).map( flat ).join() === [ T('blocks/variants/edit'), T('blocks/variants/rename'), T('blocks/forms/standard/set'), T('blocks/forms/hide'), T('blocks/variants/remove') ].join() )
		&& itemsOf( labTile( w, '-' ) ).map( flat ).join() === [ T('blocks/variants/edit'), T('blocks/variants/rename') ].join() );

	check( '...the tile and its buttons are siblings, each a stop of the Tab key with a name: the button of the picture is named for the form', idOf( w, 'theme-lab-variant-edit-preise-vier' ).parentNode === labTile( w, 'vier' ) && idOf( w, 'theme-lab-variant-edit-preise-vier' ).getAttribute('aria-label') === w.h.ui.format( T('blocks/forms/edit/of'), 'Four' )
		&& buttonsIn( labTile( w, 'vier' ) ).every( function( one ) { return one.getAttribute('aria-label') !== null && one.getAttribute('aria-label') !== '' || flat( one ) !== '' } ) );

	pressTileItem( labTile( w, 'vier' ), T('blocks/forms/hide') );

	const hidden = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-hidden' } );

	check( 'Hide in the menu of a tile sends what the switch of the row sends', hidden !== undefined && JSON.stringify( hidden.payload ) === JSON.stringify( { stamp : 'stamp-1', locale : 'en_US', key : 'preise', variant : 'vier', hidden : true } ) );
	w.reply( 'theme-lab/variant-hidden', 200, { stamp : 'stamp-2' } );
	w.reply( 'theme-lab/list', 200, PREISE( { blocks : [ ENTRY( 'preise', 'page', { variants : 2, forms : [ FORM( '', 'Three' ), FORM( 'vier', 'Four', [], { concealed : true } ), FORM( 'drei-eins', 'Three plus one', [ 'countdown' ] ) ] } ), ENTRY( 'used-one', 'page' ) ] } ) );
	check( 'Hidden done: the view and the shape stay, the tile says Hidden as a badge, and the focus is on the button of the picture of that tile', labTiles( forms() ).length === 3 && flat( labTile( w, 'vier' ) ).indexOf( T('pool/form/hidden') ) !== -1 && w.h.doc.activeElement === idOf( w, 'theme-lab-variant-edit-preise-vier' ) );

	pressTileItem( labTile( w, 'vier' ), T('blocks/forms/show') );
	check( '...and the menu of a form that is hidden offers Show, which sends hidden false', w.requests.find( function( r ) { return r.action === 'theme-lab/variant-hidden' } )?.payload.hidden === false );
	w.reply( 'theme-lab/variant-hidden', 200, { stamp : 'stamp-3' } );
	w.reply( 'theme-lab/list', 200, PREISE() );

	pressTileItem( labTile( w, 'vier' ), T('blocks/forms/standard/set') );

	const set = w.requests.find( function( r ) { return r.action === 'theme-lab/variant-standard' } );

	check( 'Set as standard in the menu of a tile sends the form', set !== undefined && set.payload.key === 'preise' && set.payload.variant === 'vier' );
	w.reply( 'theme-lab/variant-standard', 200, { stamp : 'stamp-4' } );
	w.reply( 'theme-lab/list', 200, PREISE() );
	check( 'Set as standard done: the focus is on the button of the picture of that tile', w.h.doc.activeElement === idOf( w, 'theme-lab-variant-edit-preise-vier' ) );

	fire( idOf( w, 'theme-lab-variant-edit-preise-vier' ), 'click' );
	check( 'a press on the picture edits the form, as a press on the row does', JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'blocks', 'preise', 'vier' ] ) );
}

{
	// The shape of the list of the forms is held for the session: another block's list starts as the one that was chosen
	const w = world();
	const two = function() { return PREISE( { blocks : [ ENTRY( 'preise', 'page', { variants : 1, forms : [ FORM( '', 'Three' ), FORM( 'vier', 'Four' ) ] } ), ENTRY( 'zwei', 'page', { variants : 1, forms : [ FORM( '', 'One' ), FORM( 'zwei', 'Two' ) ] } ) ] } ) };

	w.open( two(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	pickShape( findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-block-forms') !== -1 } )[0], '4' );
	fire( findAll( w.mount, function( n ) { return n.tagName === 'A' && n.textContent.trim() === T('area/blocks') } )[0] ?? element('a'), 'click' );
	w.h.router.go( 'theme-lab', [ 'blocks' ] );
	w.h.admin['theme-lab'].showCurrent();
	openVariants( w, 'zwei' );

	const forms = findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-block-forms') !== -1 } )[0];

	check( 'the forms of another block are tiles four to a row, as the hand chose', shapeOf( forms ) === T('pool/view/4') && labTiles( forms ).length === 2 );
}

{
	// The list of a place: the tiles have the flat picture of a header - 960 by 240 - and the wide one of a footer, the website's form is marked, and a form that moves keeps the focus on its tile
	const w = world();

	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PLACED(), [ 'frames', 'header' ] );
	check( 'the list of a place starts as the table', shapeOf( placeList(w) ) === T('pool/view/table') && labTiles( placeList(w) ).length === 0 && tileAsked( w ).length === 0 );
	pickShape( placeList(w), '3' );
	check( 'three to a row: a tile for each form of each block of the place, in the order of the website', labTiles( placeList(w) ).map( function( one ) { return one.dataset.row } ).join() === 'top-bar,top-bar/slim,top-bar/tiny,alt-bar' );
	check( '...a tile of a header has the class that gives its picture the flat ratio, and the page is drawn at 960 by 240', labTiles( placeList(w) ).every( function( one ) { return String( one.className ).split(' ').indexOf('theme-lab-pool-tile--header') !== -1 } ) );

	const asked = tileAsked( w );

	check( 'the picture of a form is asked for as the first level asks for the form the website shows: the key of the ledger has the stamp, the request the block and the form', asked.length === 4 && JSON.stringify( asked[1].payload ) === JSON.stringify( { kind : 'working', key : 'working', block : 'top-bar', variant : 'slim', locale : 'en_US', token : '' } ) );
	w.reply( 'theme-lab/pool-tile', 200, TILE_OK( 'p1' ) );

	const picture = pictureIn( labTile( w, 'top-bar' ) );

	check( '...the answer is the frame, scaled from the size of the place', frameIn( labTile( w, 'top-bar' ) ) !== undefined && frameIn( labTile( w, 'top-bar' ) ).parentNode === picture );
	check( 'the mark of the website stands in the bar as a badge on the one form the website shows, and the other forms have Set as standard in the menu', flat( labTile( w, 'top-bar' ) ).indexOf( T('blocks/forms/mark/site') ) !== -1 && flat( labTile( w, 'top-bar/slim' ) ).indexOf( T('blocks/forms/mark/site') ) === -1
		&& ( fire( menuOf( labTile( w, 'top-bar/slim' ) ), 'click' ), itemsOf( labTile( w, 'top-bar/slim' ) ).map( flat ).indexOf( T('blocks/forms/standard/set') ) !== -1 ) );
	fire( menuOf( labTile( w, 'top-bar/slim' ) ), 'click' );

	// A form is moved in its tile: Down of top-bar/slim changes places with the next form of its block
	fire( idOf( w, 'theme-lab-variant-down-top-bar-slim' ), 'click' );
	w.reply( 'theme-lab/variant-order', 200, { stamp : 'stamp-2' } );
	w.reply( 'theme-lab/list', 200, PLACED() );
	check( 'a form that was moved: the shape stays, and the focus is on the button of the picture of the tile of that form', shapeOf( placeList(w) ) === T('pool/view/3') && w.h.doc.activeElement === idOf( w, 'theme-lab-variant-edit-top-bar-slim' ) );
	pickShape( placeList(w), '4' );
	check( 'four to a row is the other grid', String( gridOf( placeList(w) ).className ).split(' ').indexOf('nino-admin-tiles--4') !== -1 );

	const x = world();

	x.open( PLACED(), [ 'frames', 'footer' ] );
	pickShape( placeList(x), '3' );
	check( 'the choice of a place is the choice of its own list: the footer has the footer\'s tile', shapeOf( placeList(x) ) === T('pool/view/3') && labTiles( placeList(x) ).length === 1 && String( labTiles( placeList(x) )[0].className ).split(' ').indexOf('theme-lab-pool-tile--footer') !== -1 );
}

// --- N. The block pool: the window over the area Blocks, one tile for each form ------------------------------------------------

// The answer of the one request that reads every source: the pool and two themes, three of them with a block that has the key hero-a
const POOL = function() {

	// The forms of a block: block.tpl, labelled by the name of the block (the answer of the server for a block that has no variant)
	const formsOf = function( block ) {
		return [ { key : '', label : Object.values( block.names )[0] ?? block.key } ];
	};
	const data = { sources : [
		{ kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 2, more : 0, failed : false },
		{ kind : 'own', key : 'stock', name : 'Stock', version : '1.1.0', count : 3, more : 0, failed : false },
		{ kind : 'shipped', key : 'nino', name : 'Nino', version : '1.0.0', count : 1, more : 0, failed : false },
	], blocks : [
		{ source : { kind : 'pool', key : 'pool' }, own : false, key : 'hero-a', names : { en_US : 'Hero A of the pool' }, category : 'intro', side : 'page', variants : 0, reason : '' },
		{ source : { kind : 'pool', key : 'pool' }, own : true, key : 'solo', names : { en_US : 'Solo' }, category : 'content', side : 'page', variants : 1, reason : '' },
		{ source : { kind : 'own', key : 'stock' }, own : false, key : 'hero-a', names : { en_US : 'Hero A' }, category : 'intro', side : 'page', variants : 2, reason : '' },
		{ source : { kind : 'own', key : 'stock' }, own : false, key : 'top-bar', names : {}, category : 'trust', side : 'page', variants : 0, reason : '' },
		{ source : { kind : 'own', key : 'stock' }, own : false, key : 'broken', names : { en_US : 'Broken' }, category : 'content', side : 'page', variants : 0, reason : 'the root has no id' },
		{ source : { kind : 'shipped', key : 'nino' }, own : false, key : 'hero-a', names : { en_US : 'Hero A of Nino' }, category : 'intro', side : 'page', variants : 0, reason : '' },
	] };

	data.blocks.forEach( function( block ) { block.forms = formsOf( block ) } );

	return data;
};
const TAKE_ANSWER = function( extra ) {
	return Object.assign( { stamp : 'stamp-2', as : 'hero-a', named : '', forms : [ { form : '', as : '' } ], joined : false, taken : { block : 'hero-a', as : 'hero-a', source : { key : 'stock', name : 'Stock', version : '1.1.0' } }, looks : [] }, extra ?? {} );
};
const BAND_OFFER = [ { component : 'section-wrap', look : 'band', group : 'section', label : 'Band', fetch : true }, { component : 'section-wrap', look : 'ghost', group : '', label : '', fetch : false } ];
const TILE_ANSWER = function( token ) { return { state : 'ok', token : token, query : 'nino-preview='+ token, ttl : 900, address : '/' } };

// The tile of a row, by its source and key: its element, its picture, its bar and its button
const tileOf = function( w, source, key, form = '' ) { return findAll( lightbox( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow === source+ '|'+ key+ '|'+ form } )[0] };
const poolIn = function( w ) { return lightbox( w ) === undefined ? undefined : findAll( lightbox( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-area') !== -1 } )[0] };
// The group of a block - the row of the window - by its source and key; its forms are the tiles inside it
const groupOf = function( w, source, key ) { return findAll( lightbox( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.row === source+ '|'+ key } )[0] };
const takeIn = function( tile ) { return findAll( tile, function( n ) { return n.dataset !== undefined && n.dataset.poolTake !== undefined } )[0] };

// A form is ticked - the box of a form has the id of the form - and imported with the button of the bar; the button over the picture of its tile is a second way to its box
const quietIn = function( tile ) { return findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-open') !== -1 } )[0] };
const pickIn = function( w, source, key, form = '' ) { return findAll( lightbox( w ), function( n ) { return n.tagName === 'INPUT' && n.dataset !== undefined && n.dataset.poolPick === source+ '|'+ key+ '|'+ form } )[0] };
const rowsOfLightbox = function( w ) { return findAll( lightbox( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).length };
const importOf = function( w ) { return findAll( lightbox( w ), function( n ) { return n.id === 'theme-lab-pool-import' } )[0] };
// The button of a group that ticks its forms: the one of the group of the block
const groupAllOf = function( w, source, key ) { return findAll( groupOf( w, source, key ), function( n ) { return n.dataset !== undefined && n.dataset.poolAll !== undefined } )[0] };
const allOf = function( w ) { return findAll( lightbox( w ), function( n ) { return n.id === 'theme-lab-pool-all' } )[0] };
const clearOf = function( w ) { return findAll( lightbox( w ), function( n ) { return n.id === 'theme-lab-pool-clear' } )[0] };
// The row of the buttons at the foot of a window of the pool: Close at the left - the one with data-back - and the answers of the window in the order of the Tab key
const footRow = function( root ) { return findAll( root, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-dialog-actions') !== -1 } )[0] };
const footButtons = function( root ) { return findAll( footRow( root ), function( n ) { return n.tagName === 'BUTTON' } ) };
const isPrimary = function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-btn-primary') !== -1 };
// The place of a node in the window, in the order the document has them, which is the order of the Tab key where nothing says otherwise
const placeIn = function( root, node ) { return findAll( root, function() { return true } ).indexOf( node ) };

const tickBox = function( box, on = true ) {

	box.checked = on;
	fire( box, 'change' );
};
// The button that imports the forms named of a block: the boxes of the forms are ticked, the ones that are not ticked yet
const ready = function( w, source, key, forms = [ '' ] ) {

	forms.forEach( function( form ) { tickBox( pickIn( w, source, key, form ) ) } );

	return importOf( w );
};
const importForms = function( w, source, key, forms = [ '' ] ) { fire( ready( w, source, key, forms ), 'click' ) };

// The observer that says which tiles are on screen is the test's: only the ones it names are
const observe = function( w, looked ) {
	w.roots = [];
	w.h.box.IntersectionObserver = function( callback, options ) {
		w.roots.push( options?.root ?? null );
		this.observe = function( target ) { looked.push( target ) };
		this.unobserve = function( target ) { if( looked.indexOf( target ) !== -1 ) looked.splice( looked.indexOf( target ), 1 ) };
		this.disconnect = function() { looked.length = 0 };
		w.see = function( targets ) { callback( targets.map( function( target ) { return { isIntersecting : true, target : target } } ) ) };
	};
};

// The lab is opened at the address of the pool and its one request is answered
const poolWorld = function( data ) {

	const w = world();
	const looked = [];
	const clock = { shift : 0 };
	const Real = require('vm').runInContext( 'Date', w.h.context );

	// The time of the page can be moved on: the draft of a picture ends after fifteen minutes
	w.clock = clock;
	w.h.box.Date = class extends Real {
		constructor( ...given ) { given.length === 0 ? super( Real.now() + clock.shift ) : super( ...given ) }
		static now() { return Real.now() + clock.shift }
	};

	observe( w, looked );
	w.looked = looked;
	w.open( BLOCKS(), [ 'blocks' ] );
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	w.reply( 'theme-lab/pool-list', 200, copy( data ?? POOL() ) );
	w.requests.length = 0;

	return w;
};

// The tiles open with 96 groups on a page; the pins of the picture budget count pages of 24, which the hand chooses with the size of the page
const sizeIn = function( w, size ) {

	const select = findAll( poolIn( w ), function( n ) { return n.tagName === 'SELECT' && String( n.className ).split(' ').indexOf('nino-admin-table-size') !== -1 } )[0];

	select.value = String( size );
	fire( select, 'change' );
	w.rest();
	w.requests.length = 0;

	return w;
};

{
	// The address the pool had, #theme-lab/blocks/@pool, is the table: nothing is read, no window opens, and the address is written as the one of the table
	const w = world();

	observe( w, [] );
	w.open( BLOCKS(), [ 'blocks', w.h.router.word('pool') ] );

	check( 'the lab opened at #theme-lab/blocks/@pool shows the table of the blocks, opens no window and asks nothing for the pool', lightbox( w ) === undefined && none( w, 'theme-lab/pool-list' ) && w.h.router.current().parts.join('/') === 'blocks' );
	check( '...and the table has no tabs and no block of the pool in it', findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf('theme-lab-blocks-views-') === 0 } ).length === 0 );
}

{
	// The address of the pool, reached while the variants of a block are open - a step of the history -, leaves the view of the variants and shows the table
	const w = world();

	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	w.h.router.go( 'theme-lab', [ 'blocks', w.h.router.word('pool') ] );
	w.h.admin['theme-lab'].blocks.follow();

	check( 'a word behind blocks/ over the view of the variants closes that view: the table is shown and the address is the one of the table', w.h.admin['theme-lab'].blocks.state.variants === '' && w.h.router.current().parts.join('/') === 'blocks'
		&& findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-blocks-view') !== -1 } ).every( function( one ) { return one.hidden === true } ) );
}

{
	// Import: the button of the bar at the left, only where Blocks is shown; it opens the window, which reads the pool once and says its title; closing gives the focus back
	const w = world();

	observe( w, [] );
	w.open( BLOCKS(), [ 'blocks' ] );
	w.requests.length = 0;

	const button = idOf( w, 'theme-lab-bar-import' );
	const bar = idOf( w, 'theme-lab-bar' );

	const order = findAll( bar, function( n ) { return n === button || n.id === 'theme-lab-bar-save' } );

	check( 'the bar has Import from pool in the area Blocks, before Save', button !== undefined && button.textContent.trim() === T('bar/import') && button.hidden !== true && order[0] === button && order.length === 2 );
	check( '...and Import from theme is in the bar but not shown: the area Blocks has no use of it', idOf( w, 'theme-lab-bar-take' ) !== undefined && idOf( w, 'theme-lab-bar-take' ).hidden === true );
	check( '...and the window is not open and nothing is asked for the pool before the button is pressed', lightbox( w ) === undefined && w.requests.length === 0 );

	button.focus();
	fire( button, 'click' );

	const box = lightbox( w );

	check( 'a press on Import opens the window over the lab: a dialog that fills the screen, titled Import blocks, and asks for every source with nothing in the request', box !== undefined && String( box.className ).indexOf('nino-admin-dialog--full') !== -1 && text( box ).indexOf( T('pool/title') ) !== -1
		&& w.requests.length === 1 && w.requests[0].action === 'theme-lab/pool-list' && JSON.stringify( w.requests[0].payload ) === '{}' );
	check( '...and it says that it is loading until the answer is in', text( poolIn( w ) ).indexOf( T('pool/loading') ) !== -1 );
	w.reply( 'theme-lab/pool-list', 200, POOL() );
	check( '...the tiles are in the window and not in the lab behind it', tileOf( w, 'pool|pool', 'hero-a' ) !== undefined && findAll( w.mount, function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).length === 0 );

	fire( findAll( box, function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' );
	check( 'Close closes the window, reads nothing anew - nothing was imported - and gives the focus back to Import', lightbox( w ) === undefined && w.requests.length === 0 && w.h.doc.activeElement === button );
}

{
	// What the pool read is fresh for half a minute: opened after twenty seconds it is not read anew, after thirty-one it is - and the window says that it is loading until it is
	const w = poolWorld();
	const reopen = function() {

		fire( findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' );
		w.requests.length = 0;
		fire( idOf( w, 'theme-lab-bar-import' ), 'click' );

		return w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-list' } ).length;
	};

	w.clock.shift += 20 * 1000;

	const early = reopen();

	w.clock.shift += 11 * 1000;

	check( 'the pool that is opened after twenty seconds is not read anew, and after thirty-one it is - every source, once', early === 0 && tileOf( w, 'pool|pool', 'hero-a' ) !== undefined && reopen() === 1 && text( poolIn( w ) ).indexOf( T('pool/loading') ) !== -1 );
}

{
	// Leaving: the step back of the browser, another area and Escape close the window; the shape, the source and the search the hand chose are there at the next opening
	const w = poolWorld();
	const select = function( id ) { return findAll( poolIn( w ), function( n ) { return n.id === id } )[0] };
	const shapes = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } ) };

	choose( select('theme-lab-pool-source'), 'own|stock' );
	w.rest();
	fire( shapes()[1], 'click' );
	fire( lightbox( w ), 'keydown', { key : 'Escape' } );
	check( 'Escape closes the window', lightbox( w ) === undefined );
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	check( 'the source and the shape the hand chose are kept for the next time: the stock, in the small tiles', select('theme-lab-pool-source').value === 'own|stock' && findAll( poolIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles--4') !== -1 } ).length === 1 );

	w.h.router.set( 'theme-lab', [ 'details' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'another area - one that has no pool - closes the window and hides Import', lightbox( w ) === undefined && idOf( w, 'theme-lab-bar-import' ).hidden === true );
	w.h.router.set( 'theme-lab', [ 'blocks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( '...and it is shown with Blocks', idOf( w, 'theme-lab-bar-import' ).hidden === false );

	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	w.h.hashchange();
	check( 'a step of the history - the browser\'s Back - closes the window', lightbox( w ) === undefined );
}

{
	// The picture is made in the language of the workbench: a tile seen after the language changed asks anew, with no token - the token it had is of the other language
	const w = poolWorld();
	const pictureOf = function( source, key ) { return findAll( tileOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };
	const shapes = findAll( poolIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } );

	w.see( [ pictureOf( 'pool|pool', 'hero-a' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER('tok-en') );
	w.h.Nino.admin.workLocale.current = 'de_DE';
	fire( shapes[1], 'click' );
	fire( shapes[0], 'click' );
	w.requests.length = 0;
	w.see( [ pictureOf( 'pool|pool', 'hero-a' ) ] );

	check( 'a tile seen after the language of the workbench changed asks anew in that language, with no token', w.requests.length === 1 && w.requests[0].payload.locale === 'de_DE' && w.requests[0].payload.token === '' );
	w.h.Nino.admin.workLocale.current = 'en_US';
}

{
	// A source that the pool does not list any more is not the choice any more
	const w = poolWorld();
	const select = function( id ) { return findAll( poolIn( w ), function( n ) { return n.id === id } )[0] };

	select('theme-lab-pool-source').value = 'own|stock';
	fire( select('theme-lab-pool-source'), 'change' );
	w.rest();
	w.clock.shift += 31 * 1000;
	fire( findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' );
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );

	const gone = POOL();

	gone.sources = gone.sources.filter( function( one ) { return one.key !== 'stock' } );
	gone.blocks = gone.blocks.filter( function( one ) { return one.source.key !== 'stock' } );
	const read = w.requests.some( function( r ) { return r.action === 'theme-lab/pool-list' } );

	if( read === true )
		w.reply( 'theme-lab/pool-list', 200, gone );

	w.rest();

	check( 'where the source that was chosen is gone from the list the choice is all sources once more', read === true && select('theme-lab-pool-source').value === '' && findAll( poolIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).length === 3 );
}

{
	// The server drops the oldest of the 192 drafts (eight pages of 24) where a new one is made: on a page that is come back to, a held picture that would be the oldest is asked for with its token - which renews it - and its frame is made from the answer
	const data = { sources : [ { kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 204, more : 0, failed : false } ], blocks : [] };

	for( let i = 0; i < 204; i++ )
		data.blocks.push( { source : { kind : 'pool', key : 'pool' }, own : false, key : 'b-'+ ( i < 10 ? '0' : '' )+ i, names : { en_US : 'B '+ i }, category : 'intro', side : 'page', variants : 0, reason : '' } );

	const w = sizeIn( poolWorld( data ), 24 );
	const frames = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'IFRAME' } ) };
	const step = function( at ) {

		fire( findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-table-step') !== -1 } )[at], 'click' );
		w.rest();
	};
	const seeAll = function() {

		const boxes = findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } );

		w.requests.length = 0;
		w.see( boxes );
		return boxes.length;
	};
	const answerAll = function( prefix ) {

		while( w.requests.some( function( r ) { return r.action === 'theme-lab/pool-tile' } ) )
			w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( prefix+ w.requests.find( function( r ) { return r.action === 'theme-lab/pool-tile' } ).payload.block ) );
	};

	w.requests.length = 0;
	seeAll();
	answerAll( 't-' );

	for( let page = 1; page < 9; page++ ) {
		step( 1 );
		seeAll();
		answerAll( 't-' );
	}

	for( let page = 1; page < 9; page++ )
		step( 0 );

	const total = seeAll();
	const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } );

	check( 'back on a page whose pictures are held but are the oldest of the 192, none is framed with its token at once: each asks, with the token it has', total === 24 && asked.length === 24 && asked.filter( function( r ) { return r.payload.token !== '' } ).length === 12 && asked.every( function( r ) { return r.payload.token === '' || r.payload.token === 't-'+ r.payload.block } ) && frames().every( function( one ) { return one.getAttribute('src').indexOf( 'nino-preview=t-' ) === -1 } ) );
	answerAll( 'r-' );
	check( '...and the frame of each is made from the answer, which is the token the server renewed', frames().length === 24 && frames().every( function( one ) { return one.getAttribute('src').indexOf( 'nino-preview=r-' ) !== -1 } ) );

	// Drafts that are being made count too: the oldest is dropped for each of them
	const x = sizeIn( poolWorld( data ), 24 );
	const stepX = function( at ) { fire( findAll( poolIn( x ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-table-step') !== -1 } )[at], 'click' ); x.rest() };
	const boxesX = function() { return findAll( poolIn( x ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } ) };

	x.requests.length = 0;
	x.see( boxesX() );
	while( x.requests.some( function( r ) { return r.action === 'theme-lab/pool-tile' } ) )
		x.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 't-'+ x.requests.find( function( r ) { return r.action === 'theme-lab/pool-tile' } ).payload.block ) );

	for( let page = 1; page < 8; page++ ) {
		stepX( 1 );
		x.see( boxesX() );
	}

	for( let page = 1; page < 8; page++ )
		stepX( 0 );

	x.requests.length = 0;
	x.see( boxesX() );

	check( 'a page that is come back to while the pictures of another page are being made asks for the pictures it holds, with their tokens: those drafts push the oldest out as well', x.requests.length === 24 && x.requests.every( function( r ) { return r.payload.token === 't-'+ r.payload.block } ) );
}

{
	// A tile whose request is out is asked for once: a box that is drawn a second time for it waits for the answer, and the server makes one draft for it
	const data = { sources : [ { kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 192, more : 0, failed : false } ], blocks : [] };

	for( let i = 0; i < 192; i++ )
		data.blocks.push( { source : { kind : 'pool', key : 'pool' }, own : false, key : 'b-'+ ( i < 10 ? '0' : '' )+ i, names : { en_US : 'B '+ i }, category : 'intro', side : 'page', variants : 0, reason : '' } );

	const w = sizeIn( poolWorld( data ), 24 );
	const frames = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'IFRAME' } ) };
	const boxes = function() { return findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } ) };
	const step = function( at ) {

		fire( findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-table-step') !== -1 } )[at], 'click' );
		w.rest();
	};
	const asks = function() { return w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } ) };
	const answerAll = function( prefix ) {

		while( asks().length > 0 )
			w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( prefix+ asks()[0].payload.block ) );
	};

	w.requests.length = 0;
	w.see( boxes() );

	const first = asks().length;

	step( 1 );
	step( 0 );
	w.see( boxes() );

	check( 'the pictures of a page are asked for once while their answers are out, though the page is drawn a second time and seen a second time: one request for each, none for a second draft', first === 24 && asks().length === 24 && asks().every( function( r ) { return r.payload.token === '' } ) );
	answerAll( 'o-' );
	check( '...and each box that waited gets its frame from the answer: 24 frames, each with the one token the server made', frames().length === 24 && frames().every( function( one ) { return one.getAttribute('src').indexOf( 'nino-preview=o-' ) !== -1 } ) );

	// Eight pages held: 192 drafts. Back on the first page, every one of its 24 would be the oldest to fall out of the drafts that the others make
	for( let page = 1; page < 8; page++ ) {
		step( 1 );
		w.see( boxes() );
		answerAll( 'o-' );
	}

	for( let page = 1; page < 8; page++ )
		step( 0 );

	w.requests.length = 0;
	w.see( boxes() );

	check( 'with 192 pictures held, the 24 of a page that is come back to are asked for together: each asks with its token, none is framed at once', asks().length === 24 && asks().every( function( r ) { return r.payload.token === 'o-'+ r.payload.block } ) && frames().length === 0 );
}

{
	// A picture is held for its draft less half a minute: seen after that, it is asked for with its token
	const data = { sources : [ { kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 30, more : 0, failed : false } ], blocks : [] };

	for( let i = 0; i < 30; i++ )
		data.blocks.push( { source : { kind : 'pool', key : 'pool' }, own : false, key : 'b-'+ ( i < 10 ? '0' : '' )+ i, names : { en_US : 'B '+ i }, category : 'intro', side : 'page', variants : 0, reason : '' } );

	const w = sizeIn( poolWorld( data ), 24 );
	const boxes = function() { return findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } ) };
	const step = function( at ) {

		fire( findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-table-step') !== -1 } )[at], 'click' );
		w.rest();
	};
	const asks = function() { return w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } ) };

	w.requests.length = 0;
	w.see( boxes() );

	while( asks().length > 0 )
		w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'g-'+ asks()[0].payload.block ) );

	step( 1 );
	step( 0 );
	w.clock.shift += 880 * 1000;
	w.requests.length = 0;
	w.see( boxes() );

	check( 'a picture seen in the last thirty seconds of its draft is asked for, with its token: the draft may be gone before the frame has loaded', asks().length === boxes().length && asks().every( function( r ) { return r.payload.token === 'g-'+ r.payload.block } ) );
}

{
	// The tiles that are asked for in the same turn make drafts too: a held picture with 24 newer ones and 23 asked together with it is asked for with its token
	const data = { sources : [ { kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 192, more : 0, failed : false } ], blocks : [] };

	for( let i = 0; i < 192; i++ )
		data.blocks.push( { source : { kind : 'pool', key : 'pool' }, own : false, key : 'b-'+ ( i < 10 ? '0' : '' )+ i, names : { en_US : 'B '+ i }, category : 'intro', side : 'page', variants : 0, reason : '' } );

	const w = sizeIn( poolWorld( data ), 24 );
	const boxes = function() { return findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } ) };
	const step = function( at ) {

		fire( findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-table-step') !== -1 } )[at], 'click' );
		w.rest();
	};
	const asks = function() { return w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } ) };

	w.requests.length = 0;
	w.see( boxes() );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'h-'+ asks()[0].payload.block ) );

	while( asks().length > 0 )
		w.reply( 'theme-lab/pool-tile', 500, null );

	for( let page = 1; page < 8; page++ ) {
		step( 1 );
		w.see( boxes() );

		while( asks().length > 0 )
			w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'h-'+ asks()[0].payload.block ) );
	}

	for( let page = 1; page < 8; page++ )
		step( 0 );

	w.requests.length = 0;
	w.see( boxes() );

	check( 'the first tile of a page is held, 168 drafts are newer and 23 more are asked for with it: it is asked for with its token, not framed at once', asks().length === 24 && asks()[0].payload.token === 'h-b-00' );
}

// --- The window of the pool is opened for a kind of call: the blocks of the pages, the headers or the footers ----------------------------------------------

// The answer of the pool with blocks of the sides header and footer as well: the server does not choose, the script does
const PLACE_POOL = function() {

	const data = POOL();
	const add = function( kind, source, key, side, forms ) {
		data.blocks.push( { source : { kind : kind, key : source }, own : false, key : key, names : { en_US : 'Name of '+ key }, category : side, side : side, variants : forms.length - 1, reason : '', forms : forms.map( function( one ) { return { key : one, label : one === '' ? 'Name of '+ key : one } } ) } );
	};

	add( 'pool', 'pool', 'bar-foot', 'footer', [ '', 'wide' ] );
	add( 'pool', 'pool', 'plain-foot', 'footer', [ '' ] );
	add( 'own', 'stock', 'stock-foot', 'footer', [ '' ] );
	add( 'pool', 'pool', 'head-line', 'header', [ '', 'lite' ] );
	add( 'own', 'stock', 'stock-head', 'header', [ '' ] );

	return data;
};

// The lab at the list of a place, the window opened from its bar and the one request of the pool answered
const placeWorld = function( place, data ) {

	const w = world();
	const looked = [];

	observe( w, looked );
	w.looked = looked;
	w.open( PLACED(), [ 'frames', place ] );
	w.requests.length = 0;
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	w.asked = w.requests.map( function( r ) { return { action : r.action, payload : r.payload } } );
	w.reply( 'theme-lab/pool-list', 200, copy( data ?? PLACE_POOL() ) );
	w.requests.length = 0;

	return w;
};
const poolTiles = function( w ) { return findAll( poolIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).map( function( n ) { return n.dataset.poolRow } ).sort() };
const poolField = function( w, id ) { return findAll( poolIn( w ), function( n ) { return n.id === id } )[0] };
const poolOptions = function( w, id ) { return Array.from( findAll( poolField( w, id ), function( n ) { return n.tagName === 'OPTION' } ) ).map( function( n ) { return n.textContent } ) };
// The chips over the directory: the group a line has by its name, its buttons, their texts, and the ones that are pressed
const poolGroup = function( w, key ) { return findAll( poolIn( w ), function( n ) { return n.tagName === 'DIV' && n.getAttribute('role') === 'group' && n.getAttribute('aria-label') === T( key ) } )[0] };
const poolChips = function( w, key ) { const group = poolGroup( w, key ); return group === undefined ? [] : findAll( group, function( n ) { return n.tagName === 'BUTTON' } ) };
// What a chip is called: the label a reader hears - a chip of a category draws its name and its count apart and says both as its label; a switch is its text
const chipName = function( n ) { return n.getAttribute('aria-label') ?? n.textContent };
const chipTexts = function( w, key ) { return poolChips( w, key ).map( chipName ) };
const chipsPressed = function( w, key ) { return poolChips( w, key ).filter( function( n ) { return n.getAttribute('aria-pressed') === 'true' } ).map( chipName ) };
// The two parts a chip of a category draws: its name and the number of its forms
const chipPart = function( chip, part ) { return findAll( chip, function( n ) { return String( n.className ).split(' ').indexOf( 'theme-lab-pool-chip-'+ part ) !== -1 } )[0]?.textContent };
const categoryChip = function( w, value ) { return poolField( w, 'theme-lab-pool-category-'+ ( value === '' ? 'all' : value ) ) };
const pressCategory = function( w, value ) { fire( categoryChip( w, value ), 'click' ) };
const poolSearch = function( w ) { return findAll( poolIn( w ), function( n ) { return n.tagName === 'INPUT' && n.type === 'search' } )[0] };
const poolShapes = function( w ) { return findAll( poolIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } ) };
const poolPicture = function( w, source, key, form = '' ) { return findAll( tileOf( w, source, key, form ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };
const shutPool = function( w ) { fire( findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' ) };

{
	// From Blocks the window holds the blocks of the pages: no tile of a header or a footer, no choice of the category for them, and the counts are those of the pages
	const w = poolWorld( PLACE_POOL() );
	const f = w.h.ui.format;
	const labels = chipTexts( w, 'pool/category' );

	check( 'from Blocks the window is titled Import blocks and has no tile of a header or a footer, whichever source it is of', text( lightbox( w ) ).indexOf( T('pool/title') ) !== -1 && poolTiles( w ).length === 6
		&& [ 'bar-foot', 'plain-foot', 'head-line' ].every( function( key ) { return tileOf( w, 'pool|pool', key ) === undefined } ) && [ 'stock-foot', 'stock-head' ].every( function( key ) { return tileOf( w, 'own|stock', key ) === undefined } ) );
	check( '...the choice of the category has none of them and counts the blocks of the pages: all categories are the six tiles', labels[0] === f( T('pool/category/all'), 6 ) && labels.every( function( one ) { return one.indexOf('Header') === -1 && one.indexOf('Footer') === -1 } ) );
	check( '...and so does the choice of the source: the pool has two blocks, as it has without the places', poolOptions( w, 'theme-lab-pool-source' )[1] === f( T('pool/source/choice'), 'Block pool', 2 ) );
}

for( const place of [ 'footer', 'header' ] ) {

	// From the list of a place the window holds the forms of the blocks of that place: its title, no choice of a category, and nothing is asked of the server but the pool
	const w = placeWorld( place );
	const f = w.h.ui.format;
	const wanted = place === 'footer' ? [ 'own|stock|stock-foot|', 'pool|pool|bar-foot|', 'pool|pool|bar-foot|wide', 'pool|pool|plain-foot|' ] : [ 'own|stock|stock-head|', 'pool|pool|head-line|', 'pool|pool|head-line|lite' ];

	check( 'from the list of the '+ place+ ' the window is titled '+ T( 'pool/title/'+ place )+ ' and has a tile for each form of each block of that place, the forms of a block together, and no other', text( lightbox( w ) ).indexOf( T( 'pool/title/'+ place ) ) !== -1 && poolTiles( w ).join() === wanted.join() );
	check( '...there is one category and so no choice of it, the source and the search are there, and the request has no word of the place: the server does not choose', poolGroup( w, 'pool/category' ) === undefined && poolGroup( w, 'pool/filter' ) !== undefined && poolField( w, 'theme-lab-pool-source' ) !== undefined && poolSearch( w ) !== undefined
		&& w.asked.length === 1 && w.asked[0].action === 'theme-lab/pool-list' && JSON.stringify( w.asked[0].payload ) === '{}' );
	check( '...the source counts the forms of the place alone', poolOptions( w, 'theme-lab-pool-source' )[0] === f( T('pool/source/all'), wanted.length ) );
	check( '...Download pool is there as it is in every window of the pool', findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('pool/download') } ).length === 1 );
}

{
	// What the hand chose is kept for each kind of call: the search, the source and the shape of a footer do not stand in Blocks or in the headers
	const w = placeWorld( 'footer' );

	choose( poolField( w, 'theme-lab-pool-source' ), 'pool|pool' );
	w.rest();
	typeInto( poolSearch( w ), 'wide' );
	w.rest();
	fire( poolShapes( w )[1], 'click' );
	w.rest();
	check( 'in the window of the footers: a source, a search and the small tiles are chosen, and the groups are the ones that fit - the search reads the label of a form and the block of it is shown with all its forms', poolTiles( w ).join() === 'pool|pool|bar-foot|,pool|pool|bar-foot|wide' && poolField( w, 'theme-lab-pool-source' ).value === 'pool|pool' );
	shutPool( w );

	w.h.router.set( 'theme-lab', [ 'frames', 'header' ] );
	w.h.admin['theme-lab'].showCurrent();
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	check( 'the window of the headers starts as it is: no search, every source, large tiles', poolSearch( w ).value === '' && poolField( w, 'theme-lab-pool-source' ).value === '' && poolTiles( w ).length === 3
		&& findAll( poolIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles--3') !== -1 } ).length === 1 );
	shutPool( w );

	w.h.router.set( 'theme-lab', [ 'blocks' ] );
	w.h.admin['theme-lab'].showCurrent();
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	check( 'the window of Blocks starts as it is too: the search for a footer does not stand in it', poolSearch( w ).value === '' && poolField( w, 'theme-lab-pool-source' ).value === '' && poolTiles( w ).length === 6
		&& findAll( poolIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles--3') !== -1 } ).length === 1 );
	fire( poolShapes( w )[2], 'click' );
	w.rest();
	shutPool( w );

	w.h.router.set( 'theme-lab', [ 'frames', 'footer' ] );
	w.h.admin['theme-lab'].showCurrent();
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	check( 'the window of the footers is as the hand left it - the search, the source and the small tiles - and the table that was chosen in Blocks is not its shape', poolSearch( w ).value === 'wide' && poolField( w, 'theme-lab-pool-source' ).value === 'pool|pool'
		&& poolTiles( w ).join() === 'pool|pool|bar-foot|,pool|pool|bar-foot|wide' && findAll( poolIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles--4') !== -1 } ).length === 1 );
}

{
	// The ratio of the picture is the place's: the frame of a header is 960 by 240, of a footer 960 by 540 and of a page 960 by 600, and the tile says its place
	const heights = function( w, source, key, form ) {

		w.see( [ poolPicture( w, source, key, form ) ] );
		w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'r-'+ key ) );

		const frame = findAll( poolPicture( w, source, key, form ), function( n ) { return n.tagName === 'IFRAME' } )[0];

		return frame === undefined ? '' : frame.style.width+ ' '+ frame.style.height;
	};
	const header = placeWorld( 'header' );
	const footer = placeWorld( 'footer' );
	const page = poolWorld( PLACE_POOL() );

	check( 'the frame of a header tile is 960 by 240, and the tile says its place', heights( header, 'pool|pool', 'head-line', '' ) === '960px 240px' && tileOf( header, 'pool|pool', 'head-line' ).className.split(' ').indexOf('theme-lab-pool-tile--header') !== -1 );
	check( 'the frame of a footer tile is 960 by 540, and the tile says its place', heights( footer, 'pool|pool', 'bar-foot', '' ) === '960px 540px' && tileOf( footer, 'pool|pool', 'bar-foot', '' ).className.split(' ').indexOf('theme-lab-pool-tile--footer') !== -1 );
	check( 'the frame of the tile of a block of a page is 960 by 600 and the tile has no ratio of a place', heights( page, 'pool|pool', 'hero-a', '' ) === '960px 600px' && tileOf( page, 'pool|pool', 'hero-a' ).className.indexOf('theme-lab-pool-tile--') === -1 );

	fire( poolShapes( header )[1], 'click' );
	check( 'the small tiles keep the class of the place: the ratio is the same in four to a row', tileOf( header, 'pool|pool', 'head-line', '' ).className.split(' ').indexOf('theme-lab-pool-tile--header') !== -1 );
}

{
	// The two tiles of the area Header & footer have the ratio of their place too: the frame of the header is 960 by 240 and the one of the footer 960 by 540
	const w = world();

	w.open( PLACED(), [ 'frames' ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'h1' ) );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'f1' ) );

	const sizes = findAll( w.mount, function( n ) { return n.tagName === 'IFRAME' && String( n.className ).indexOf('theme-lab-frames-frame') !== -1 } ).map( function( n ) { return n.style.width+ ' '+ n.style.height } );

	check( 'the picture of the header tile is laid out 960 by 240 and the one of the footer tile 960 by 540', sizes.join() === '960px 240px,960px 540px' );
}

{
	// The tiles of the area and the tiles of the window share the budget of the server (192 drafts): a picture of the window that the two of the area pushed out of the server is asked for with its token, and is not framed at once
	const w = world();
	const looked = [];

	observe( w, looked );

	w.h.Nino.admin.workLocale.current = 'en_US';

	const locale = w.h.Nino.admin.workLocale.current;
	const book = w.h.admin['theme-lab'].pool.state.tiles;
	const far = Date.now() + 600000;

	// The window holds 191 drafts, the oldest of them the picture of the block hero-a: it is there for as long as nothing pushes it out
	book[ 'pool|pool|hero-a||'+ locale ] = { token : 'tok-hero', query : 'nino-preview=tok-hero', address : '/', until : far };

	for( let at = 1; at < 191; at++ )
		book[ 'pool|pool|filler-'+ at+ '||'+ locale ] = { token : 'tok-'+ at, query : '', address : '/', until : far };

	w.open( PLACED(), [ 'frames' ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'h1' ) );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'f1' ) );

	check( 'the two pictures of the area are drafts of the same budget: 193 drafts are one too many, the oldest - the picture of hero-a - is not held any more, and the newest are the two of the area', Object.keys( book ).length === 192 && book[ 'pool|pool|hero-a||'+ locale ] === undefined
		&& book[ 'working|working|top-bar||'+ locale+ '|stamp-1' ].token === 'h1' && Object.keys( book ).slice( -2 ).join() === 'working|working|top-bar||'+ locale+ '|stamp-1,working|working|bottom-bar||'+ locale+ '|stamp-1' );

	w.h.router.set( 'theme-lab', [ 'blocks' ] );
	w.h.admin['theme-lab'].showCurrent();
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	w.reply( 'theme-lab/pool-list', 200, copy( POOL() ) );
	w.requests.length = 0;
	w.see( [ poolPicture( w, 'pool|pool', 'hero-a' ) ] );

	const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } );

	check( 'the picture of hero-a is asked for in the window: the draft it had is gone, so no frame is made of it before the answer', asked.length === 1 && asked[0].payload.block === 'hero-a' && findAll( poolPicture( w, 'pool|pool', 'hero-a' ), function( n ) { return n.tagName === 'IFRAME' } ).length === 0 );
}

{
	// A picture of the area is asked for with the token it holds where the window has asked for so many after it that the draft may be gone before the frame loads
	const w = world();
	w.h.Nino.admin.workLocale.current = 'en_US';

	const locale = w.h.Nino.admin.workLocale.current;
	const book = w.h.admin['theme-lab'].pool.state.tiles;

	w.open( PLACED(), [ 'frames' ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'h1' ) );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'f1' ) );

	for( let at = 1; at < 191; at++ )
		book[ 'pool|pool|filler-'+ at+ '||'+ locale ] = { token : 'tok-'+ at, query : '', address : '/', until : Date.now() + 600000 };

	w.requests.length = 0;
	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, PLACED() );

	const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } );

	check( 'the lab read anew draws its two tiles and asks for each picture with the token the ledger holds: the window asked for 190 pictures after them, so the draft may be gone before the frame loads', asked.length === 2 && asked[0].payload.token === 'h1' && asked[1].payload.token === 'f1' );
}

{
	// The picture of a tile of the area is a snapshot of the stored theme: once the theme was saved (another stamp) the tile is asked for with no token, and a theme that did not move is not asked for at all
	const w = world();

	w.open( PLACED(), [ 'frames' ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'h1' ) );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER( 'f1' ) );
	w.requests.length = 0;
	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, PLACED() );
	check( 'the lab read anew at the same stamp draws its tiles from the drafts it holds: no request', none( w, 'theme-lab/pool-tile' ) );
	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, PLACED( { stamp : 'stamp-7' } ) );

	const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } );

	check( 'the lab read anew at another stamp - the theme was saved - asks for both pictures with no token: the old draft shows the theme as it was', asked.length === 2 && asked.every( function( r ) { return r.payload.token === '' } ) );
}

{
	// A block imported from the list of a place is in that list: the window closes, the lab is read anew at the same address, and the focus is on the button of the bar
	const w = placeWorld( 'footer' );
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	importForms( w, 'pool|pool', 'plain-foot' );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/pool-take' } );

	check( 'Import in the forms of a block of a footer sends the block of the pool and its forms, as it does from Blocks', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', kind : 'pool', key : 'pool', block : 'plain-foot', forms : [ '' ] } ) );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { as : 'plain-foot', taken : { block : 'plain-foot', as : 'plain-foot', source : { key : 'pool', name : 'Block pool', version : '1.0.0' } } } ) );
	shutPool( w );
	check( 'closing the window reads the lab anew', w.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
	w.reply( 'theme-lab/list', 200, PLACED( { blocks : [ ENTRY( 'bottom-bar', 'footer', { rank : 10 } ), ENTRY( 'plain-foot', 'footer', { rank : 20 } ), ENTRY( 'top-bar', 'header', { rank : 10 } ), ENTRY( 'used-one', 'page' ) ] } ) );
	check( 'the block stands in the list of the footer, the address is the list\'s, and the focus is on Import in the bar', JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'frames', 'footer' ] ) && placeRowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'bottom-bar,plain-foot'
		&& w.h.doc.activeElement !== null && w.h.doc.activeElement.id === 'theme-lab-bar-import' );
}

{
	// The window draws a tile for each block it read; another area closes it, and a tile that is reported seen after that asks for no picture
	const w = poolWorld();

	check( 'the pool is read once when the window is opened, and its groups are drawn: three groups with the key hero-a, one for each source, each with a tile for its form - and the group of a theme says the theme, the group of the pool does not say the pool', w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-list' } ).length === 0
		&& [ 'pool|pool', 'own|stock', 'shipped|nino' ].every( function( one ) { return groupOf( w, one, 'hero-a' ) !== undefined && tileOf( w, one, 'hero-a' ) !== undefined && groupOf( w, one, 'hero-a' ).contains( tileOf( w, one, 'hero-a' ) ) } )
		&& text( groupOf( w, 'own|stock', 'hero-a' ) ).indexOf( 'Stock' ) !== -1 && text( groupOf( w, 'shipped|nino', 'hero-a' ) ).indexOf( 'Nino' ) !== -1 && text( groupOf( w, 'pool|pool', 'hero-a' ) ).indexOf( 'Block pool' ) === -1 );
	check( '...a block with no name in the language has its key, and the mark of the pool says the block is the project\'s own, and a block that is delivered says nothing', text( groupOf( w, 'own|stock', 'top-bar' ) ).indexOf( 'top-bar' ) !== -1 && text( groupOf( w, 'pool|pool', 'solo' ) ).indexOf( T('pool/own') ) !== -1 && text( groupOf( w, 'pool|pool', 'hero-a' ) ).indexOf( T('pool/own') ) === -1 );

	const picture = findAll( tileOf( w, 'pool|pool', 'hero-a' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0];

	w.h.router.set( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	w.see( [ picture ] );
	check( 'a tile that is reported seen once the window is closed asks for no picture', none( w, 'theme-lab/pool-tile' ) && lightbox( w ) === undefined );
}

{
	// The toolbar: the categories with their counts, the choice of the source - which gives the categories their counts anew -, the search and the shapes
	const w = poolWorld();
	const select = function( id ) { return findAll( poolIn( w ), function( n ) { return n.id === id } )[0] };
	const labels = function( id ) { return Array.from( findAll( select( id ), function( n ) { return n.tagName === 'OPTION' } ) ).map( function( n ) { return n.textContent } ) };
	const tiles = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ) };
	const fmt = w.h.ui.format;

	check( 'the categories are listed with how many blocks each has, all of them first, the categories of the lab in its order and then what else there is', chipTexts( w, 'pool/category' ).join() === [ fmt( T('pool/category/all'), 6 ), fmt( T('pool/category/choice'), T('blocks/category/intro'), 3 ), fmt( T('pool/category/choice'), T('blocks/category/content'), 2 ), fmt( T('pool/category/choice'), T('blocks/category/trust'), 1 ) ].join() );
	check( '...the sources are listed with the name and the number of their blocks: all of them, the pool, the themes together and each theme by its name', labels('theme-lab-pool-source').join() === [ fmt( T('pool/source/all'), 6 ), fmt( T('pool/source/choice'), 'Block pool', 2 ), fmt( T('pool/source/themes'), 4 ), fmt( T('pool/source/choice'), 'Stock', 3 ), fmt( T('pool/source/choice'), 'Nino', 1 ) ].join() && tiles().length === 6 );

	choose( select('theme-lab-pool-source'), 'own|stock' );
	w.rest();

	check( 'a source that is chosen narrows the tiles to its blocks and gives the categories the counts of that source', tiles().length === 3 && chipTexts( w, 'pool/category' ).join() === [ fmt( T('pool/category/all'), 3 ), fmt( T('pool/category/choice'), T('blocks/category/intro'), 1 ), fmt( T('pool/category/choice'), T('blocks/category/content'), 1 ), fmt( T('pool/category/choice'), T('blocks/category/trust'), 1 ) ].join() );

	pressCategory( w, 'trust' );
	check( 'a category narrows the tiles of the source', tiles().length === 1 && tiles()[0].dataset.poolRow === 'own|stock|top-bar|' );

	choose( select('theme-lab-pool-source'), '@themes' );
	w.rest();
	check( 'the themes together are every source but the pool: the counts of the categories are those of the four blocks of the themes, and the category that is chosen narrows them', chipTexts( w, 'pool/category' )[0] === fmt( T('pool/category/all'), 4 ) && tiles().length === 1 && tiles()[0].dataset.poolRow === 'own|stock|top-bar|' );
	pressCategory( w, '' );
	check( '...without a category they are four tiles and none of them is of the pool', tiles().length === 4 && tiles().every( function( one ) { return one.dataset.poolRow.indexOf('pool|') !== 0 } ) );
	pressCategory( w, 'trust' );

	choose( select('theme-lab-pool-source'), '' );
	w.rest();
	check( 'all sources once more: the category stays, with the counts of all of them', tiles().length === 1 && chipTexts( w, 'pool/category' )[0] === fmt( T('pool/category/all'), 6 ) );
	pressCategory( w, '' );

	const shapes = findAll( poolIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } );
	const grid = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles') !== -1 } )[0] };

	check( 'three shapes - large tiles, small tiles and the table - and the large tiles are the one that is shown', shapes.map( function( one ) { return one.getAttribute('aria-label') } ).join() === [ T('pool/view/3'), T('pool/view/4'), T('pool/view/table') ].join() && String( grid().className ).split(' ').indexOf('nino-admin-tiles--3') !== -1 );
	fire( shapes[1], 'click' );
	check( 'the small tiles have the bar after the picture and the button over the picture, a child of the tile and no part of the picture, so that it covers none of it', String( grid().className ).split(' ').indexOf('nino-admin-tiles--4') !== -1 && findAll( tileOf( w, 'own|stock', 'hero-a' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 && n.parentNode === tileOf( w, 'own|stock', 'hero-a' ) } ).length === 1
		&& findAll( tileOf( w, 'own|stock', 'hero-a' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 && findAll( n, function( m ) { return String( m.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 } ).length === 0 } ).length === 1
		&& tileOf( w, 'own|stock', 'hero-a' ).children.length === 3 && tileOf( w, 'own|stock', 'hero-a' ).children[2] === findAll( tileOf( w, 'own|stock', 'hero-a' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 } )[0] );
	fire( shapes[0], 'click' );
	check( '...and in the large tiles the bar is a child of the tile and no part of the picture', findAll( tileOf( w, 'own|stock', 'hero-a' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 && n.parentNode === tileOf( w, 'own|stock', 'hero-a' ) } ).length === 1 );
	fire( shapes[2], 'click' );
	w.rest();

	const rows = findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } );

	check( 'the table has a row for each form with its source and its key, and the sources have their own column', rows.length === 6 && rows.filter( function( r ) { return r.dataset.row === 'own|stock|hero-a|' } ).length === 1 && text( rows[0] ).indexOf('Block pool') !== -1 );
}

// The answer of the list with the blocks of the features as a source of their own: two blocks, each of a feature
const FEATURE_POOL = function() {

	const FEATURE = { key : 'slider', name : 'Slider feature' };
	const data = POOL();

	data.sources.splice( 1, 0, { kind : 'features', key : 'features', name : 'Blocks of features', version : '1.0.0', count : 2, more : 0, failed : false } );
	data.blocks.push(
		{ source : { kind : 'features', key : 'features' }, own : false, covers : false, key : 'feat-a', names : { en_US : 'Feature block A' }, category : 'intro', side : 'page', variants : 0, reason : '', feature : FEATURE, forms : [ { key : '', label : 'Feature block A' } ] },
		{ source : { kind : 'features', key : 'features' }, own : false, covers : false, key : 'feat-b', names : { en_US : 'Feature block B' }, category : 'content', side : 'page', variants : 0, reason : '', feature : { key : 'menu', name : 'Menu feature' }, forms : [ { key : '', label : 'Feature block B' } ] } );

	return data;
};

{
	// The blocks of the features are a source of their own: an entry of the source select, no theme, an about line that names the feature, and a search that finds the feature by its name
	const FEATURE = { key : 'slider', name : 'Slider feature' };
	const data = FEATURE_POOL();

	const w = poolWorld( data );
	const select = function( id ) { return findAll( poolIn( w ), function( n ) { return n.id === id } )[0] };
	const options = function( id ) { return Array.from( findAll( select( id ), function( n ) { return n.tagName === 'OPTION' } ) ).map( function( n ) { return n.textContent } ) };
	const tiles = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).map( function( n ) { return n.dataset.poolRow } ) };
	const fmt = w.h.ui.format;

	check( 'the blocks of the features are an entry of the source select with their name and their number of blocks, after the pool and before the themes, and the themes together count the blocks of the themes alone', options('theme-lab-pool-source').join() === [ fmt( T('pool/source/all'), 8 ), fmt( T('pool/source/choice'), 'Block pool', 2 ),
		fmt( T('pool/source/choice'), 'Blocks of features', 2 ), fmt( T('pool/source/themes'), 4 ), fmt( T('pool/source/choice'), 'Stock', 3 ), fmt( T('pool/source/choice'), 'Nino', 1 ) ].join() );

	choose( select('theme-lab-pool-source'), '@themes' );
	w.rest();
	check( 'the themes together leave the blocks of the features out: four tiles, none of them of the features', tiles().length === 4 && tiles().every( function( one ) { return one.indexOf('features|') !== 0 && one.indexOf('pool|') !== 0 } ) );

	choose( select('theme-lab-pool-source'), 'features|features' );
	w.rest();
	check( 'the entry of the features narrows the tiles to their blocks', tiles().join() === 'features|features|feat-a|,features|features|feat-b|' );
	check( 'the marks of a group of the features say the feature and not the source, and the group of a block of another source says the source', text( groupOf( w, 'features|features', 'feat-a' ) ).indexOf( FEATURE.name ) !== -1
		&& text( groupOf( w, 'features|features', 'feat-a' ) ).indexOf( 'Blocks of features' ) === -1 );

	choose( select('theme-lab-pool-source'), '' );
	w.rest();
	check( '...and a block of another source keeps the mark of the source', text( groupOf( w, 'own|stock', 'hero-a' ) ).indexOf( 'Stock' ) !== -1 );

	const search = findAll( poolIn( w ), function( n ) { return n.tagName === 'INPUT' && n.getAttribute('aria-label') === T('pool/search') } )[0];

	typeInto( search, 'Menu feature' );
	w.rest();
	check( 'the search finds a block of the features by the name of its feature', search !== undefined && tiles().join() === 'features|features|feat-b|' );
	typeInto( search, '' );
	w.rest();
}

{
	// The order of a page: the blocks by the place of their category in the categories of the lab (an unknown category last), then rank, then key, then the place in the answer; the forms of a block stay together, block.tpl first
	const data = POOL();
	const add = function( source, key, category, rank, forms ) {

		const block = { source : source, own : false, key : key, names : { en_US : 'Name of '+ key }, category : category, side : 'page', variants : forms.length - 1, reason : '', forms : forms.map( function( one ) { return { key : one, label : one === '' ? 'Name of '+ key : one } } ) };

		if( rank !== null )
			block.rank = rank;

		data.blocks.push( block );
	};

	data.blocks.length = 0;
	add( { kind : 'pool', key : 'pool' }, 'z-trust', 'trust', 5, [ '' ] );
	add( { kind : 'pool', key : 'pool' }, 'odd', 'offer', 0, [ '' ] );
	add( { kind : 'pool', key : 'pool' }, 'b-content', 'content', 20, [ '', 'wide' ] );
	add( { kind : 'pool', key : 'pool' }, 'a-content', 'content', 20, [ '' ] );
	add( { kind : 'pool', key : 'pool' }, 'r-content', 'content', 3, [ '', 'wide' ] );
	add( { kind : 'pool', key : 'pool' }, 'hero', 'intro', 999, [ '' ] );
	add( { kind : 'own', key : 'stock' }, 'hero', 'intro', null, [ '', 'dark' ] );
	add( { kind : 'own', key : 'stock' }, 'also-odd', 'action', 0, [ '' ] );
	add( { kind : 'shipped', key : 'nino' }, 'top', 'intro', 1, [ '' ] );

	const order = [ 'shipped|nino|top|', 'pool|pool|hero|', 'own|stock|hero|', 'own|stock|hero|dark', 'pool|pool|r-content|', 'pool|pool|r-content|wide', 'pool|pool|a-content|', 'pool|pool|b-content|', 'pool|pool|b-content|wide', 'pool|pool|z-trust|', 'own|stock|also-odd|', 'pool|pool|odd|' ];
	const w = poolWorld( data );
	const inOrder = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).map( function( n ) { return n.dataset.poolRow } ) };

	w.h.ui.say = function() {};
	check( 'the tiles stand in the order of a page: the categories of the lab in its order, in each the rank, then the key, then the source as the answer has it; the forms of a block together, block.tpl first - a block with no rank has 999, and an unknown category comes last', inOrder().join() === order.join() );
	fire( poolShapes( w )[2], 'click' );
	w.rest();
	check( 'the table begins in the same order', findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ).map( function( n ) { return n.dataset.row } ).join() === order.join() );
}

{
	// A header and a footer have one category: their blocks stand by rank, then key
	const data = PLACE_POOL();

	data.blocks.forEach( function( block ) {
		block.rank = { 'bar-foot' : 30, 'plain-foot' : 10, 'stock-foot' : 10 }[block.key] ?? 999;
	} );

	const w = placeWorld( 'footer', data );

	check( 'the window of the footers lists them by rank and then by key, and the forms of a block together', poolTiles( w ).length === 4
		&& findAll( poolIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).map( function( n ) { return n.dataset.poolRow } ).join() === 'pool|pool|plain-foot|,own|stock|stock-foot|,pool|pool|bar-foot|,pool|pool|bar-foot|wide' );
}

{
	// The pictures: asked for when the tile is on screen, once, with the source and the key, and drawn as a frame the browser makes a picture of
	const w = poolWorld();
	const pictureOf = function( source, key ) { return findAll( tileOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };

	check( 'no picture is asked for while no tile is on screen: 6 tiles are drawn, the 5 that have a picture to make are observed and none is asked', w.looked.length === 5 && none( w, 'theme-lab/pool-tile' ) );

	w.see( [ pictureOf( 'own|stock', 'hero-a' ), pictureOf( 'pool|pool', 'hero-a' ) ] );
	check( 'a tile that is seen asks for its picture with its source, its key and the language of the workbench - and a token only where it has one -; the two that are on screen ask, the other four do not', w.requests.length === 2 && w.requests.every( function( r ) { return r.action === 'theme-lab/pool-tile' } )
		&& JSON.stringify( w.requests[0].payload ) === JSON.stringify( { kind : 'own', key : 'stock', block : 'hero-a', variant : '', locale : w.h.admin.workLocale.current, token : '' } ) && w.requests[1].payload.kind === 'pool' && w.requests[1].payload.key === 'pool' );

	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER('tok-a') );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER('tok-b') );

	const frames = findAll( poolIn( w ), function( n ) { return n.tagName === 'IFRAME' } );
	const own = findAll( tileOf( w, 'own|stock', 'hero-a' ), function( n ) { return n.tagName === 'IFRAME' } )[0];

	check( 'the answer puts a frame in the picture: the address and the query of the draft in the directory of the site, no right at all - a picture, not a page -, and nothing a hand can reach', frames.length === 2 && own.getAttribute('src') === '/site/?nino-preview=tok-a' && own.getAttribute('sandbox') === ''
		&& own.getAttribute('tabindex') === '-1' && own.getAttribute('aria-hidden') === 'true' );

	// A tile that is drawn a second time - the shape of the tiles changed - takes the picture it has and asks nothing, as long as the draft holds
	const shapes = findAll( poolIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } );

	fire( shapes[1], 'click' );
	w.see( [ pictureOf( 'own|stock', 'hero-a' ) ] );
	check( 'a picture that was asked for is not asked for a second time while its draft holds: the tiles of another shape take it', none( w, 'theme-lab/pool-tile' ) && findAll( tileOf( w, 'own|stock', 'hero-a' ), function( n ) { return n.tagName === 'IFRAME' } ).length === 1 );

	// The draft ends after its time: a tile asks anew with the token it had, so that the server renews the draft that is its own
	w.clock.shift += 901 * 1000;
	fire( shapes[0], 'click' );
	w.see( [ pictureOf( 'own|stock', 'hero-a' ) ] );
	check( 'once the time of the draft is over a tile asks anew, with the token it had', w.requests.length === 1 && w.requests[0].payload.token === 'tok-a' );
}

{
	// The counts of the toolbar are the counts of what is drawn: a tile and a row of the table are a form, so that a block with three forms counts three, in the tiles and in the table alike
	const data = POOL();

	data.blocks[2].forms = [ { key : '', label : 'Hero A' }, { key : 'wide', label : 'Wide' }, { key : 'dark', label : 'Dark' } ];
	data.blocks[2].variants = 2;

	const w = poolWorld( data );
	const select = function( id ) { return findAll( poolIn( w ), function( n ) { return n.id === id } )[0] };
	const labels = function( id ) { return Array.from( findAll( select( id ), function( n ) { return n.tagName === 'OPTION' } ) ).map( function( n ) { return n.textContent } ) };
	const fmt = w.h.ui.format;
	const counted = function() {
		return chipTexts( w, 'pool/category' ).join() === [ fmt( T('pool/category/all'), 8 ), fmt( T('pool/category/choice'), T('blocks/category/intro'), 5 ), fmt( T('pool/category/choice'), T('blocks/category/content'), 2 ), fmt( T('pool/category/choice'), T('blocks/category/trust'), 1 ) ].join()
			&& labels('theme-lab-pool-source').join() === [ fmt( T('pool/source/all'), 8 ), fmt( T('pool/source/choice'), 'Block pool', 2 ), fmt( T('pool/source/themes'), 6 ), fmt( T('pool/source/choice'), 'Stock', 5 ), fmt( T('pool/source/choice'), 'Nino', 1 ) ].join();
	};

	check( 'in the shape of tiles the categories and the sources count forms: a block with three forms counts three, in its category, in its source and in all of them', counted() );

	const shapes = findAll( poolIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } );

	fire( shapes[2], 'click' );
	w.rest();
	check( 'in the table they count the same forms: the table has the rows the tiles have', counted() && findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ).length === 8 );

	const heads = findAll( poolIn( w ), function( n ) { return n.tagName === 'TH' } ).map( function( n ) { return n.textContent.trim() !== '' ? n.textContent.trim() : text( n ).trim() } ).filter( function( one ) { return one !== '' } );

	check( 'the table has the columns Selection, Name, Kind and Source - no column of the forms of a block - and the name of a row is the block and its form', heads.slice( 0, 4 ).join() === [ T('pool/forms/col/pick'), T('blocks/col/name'), T('blocks/col/kind'), T('pool/col/source') ].join() && heads.indexOf('Forms') === -1
		&& text( findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'own|stock|hero-a|wide' } )[0] ).indexOf( fmt( T('pool/tile/title'), 'Hero A', 'Wide' ) ) !== -1 );
}

{
	// A form whose component is missing says so on its own tile and has no box to tick; the other forms of the block are drawn and can be imported
	const data = POOL();

	data.blocks[2].forms = [ { key : '', label : 'Hero A' }, { key : 'wide', label : 'Wide' }, { key : 'dark', label : 'Dark' } ];
	data.blocks[2].variants = 2;

	const w = poolWorld( data );
	const pictureOf = function( form ) { return findAll( tileOf( w, 'own|stock', 'hero-a', form ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };

	tickBox( pickIn( w, 'own|stock', 'hero-a', 'wide' ) );
	w.see( [ pictureOf( 'wide' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, { state : 'off' } );
	w.see( [ pictureOf( '' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER('tok-a') );
	check( 'a form that was ticked and then says that its feature is off is not counted: the bar says none and Import waits', importOf( w ).textContent.trim() === T('pool/take') && importOf( w ).disabled === true );
	check( 'the tile of a form that needs a feature that is off says so and loses its box and the button over its picture; the tiles of the other forms keep theirs and their picture', text( pictureOf( 'wide' ) ).indexOf( T('pool/tile/off') ) !== -1 && pickIn( w, 'own|stock', 'hero-a', 'wide' ) === undefined && quietIn( tileOf( w, 'own|stock', 'hero-a', 'wide' ) ) === undefined
		&& quietIn( tileOf( w, 'own|stock', 'hero-a', 'dark' ) ) !== undefined
		&& text( pictureOf( '' ) ).indexOf( T('pool/tile/off') ) === -1 && pickIn( w, 'own|stock', 'hero-a', '' ) !== undefined && pickIn( w, 'own|stock', 'hero-a', 'dark' ) !== undefined
		&& findAll( tileOf( w, 'own|stock', 'hero-a', '' ), function( n ) { return n.tagName === 'IFRAME' } ).length === 1 );
}

{
	// A block that is off or that the kernel does not read: it says so in its picture, and its forms have no box; the answer of the tile is what says it where the list did not
	const w = poolWorld();
	const pictureOf = function( source, key ) { return findAll( tileOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };

	check( 'a block the kernel does not read says why in its picture and its form has no box and no button over the picture; it is not looked at for a picture', pickIn( w, 'own|stock', 'broken' ) === undefined && quietIn( tileOf( w, 'own|stock', 'broken' ) ) === undefined && text( pictureOf( 'own|stock', 'broken' ) ).indexOf( w.h.ui.format( T('blocks/state/refused'), 'the root has no id' ) ) !== -1
		&& pickIn( w, 'own|stock', 'hero-a' ) !== undefined && quietIn( tileOf( w, 'own|stock', 'hero-a' ) ) !== undefined && w.looked.every( function( one ) { return one !== pictureOf( 'own|stock', 'broken' ) } ) );

	w.see( [ pictureOf( 'pool|pool', 'solo' ), pictureOf( 'shipped|nino', 'hero-a' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, { state : 'off' } );
	w.reply( 'theme-lab/pool-tile', 200, { state : 'refused', reason : 'the block names no place' } );
	check( 'a block that needs a feature that is off says so in its picture and loses its box; one the kernel refuses says why', text( pictureOf( 'pool|pool', 'solo' ) ).indexOf( T('pool/tile/off') ) !== -1 && pickIn( w, 'pool|pool', 'solo' ) === undefined && quietIn( tileOf( w, 'pool|pool', 'solo' ) ) === undefined
		&& text( pictureOf( 'shipped|nino', 'hero-a' ) ).indexOf( w.h.ui.format( T('blocks/state/refused'), 'the block names no place' ) ) !== -1 && pickIn( w, 'shipped|nino', 'hero-a' ) === undefined && quietIn( tileOf( w, 'shipped|nino', 'hero-a' ) ) === undefined );

	w.see( [ pictureOf( 'pool|pool', 'hero-a' ) ] );
	w.reply( 'theme-lab/pool-tile', 500, { error : 'x' } );
	check( 'a picture that could not be made says so and the form keeps its box', text( pictureOf( 'pool|pool', 'hero-a' ) ).indexOf( T('pool/tile/failed') ) !== -1 && pickIn( w, 'pool|pool', 'hero-a' ) !== undefined );
}

// The step that takes the place of the tiles in the window, the line the window says things in, and the body that is out of view while the step is shown
const stepIn = function( w ) { return poolIn( w ) === undefined ? undefined : findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-take-step') !== -1 } )[0] };
const lineOf = function( w ) { return findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-line') !== -1 } )[0] };
const bodyOf = function( w ) { return findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-body') !== -1 } )[0] };
const downloadOf = function( w ) { return findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('pool/download') } )[0] };
const badgeIn = function( tile ) { return findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-imported') !== -1 } )[0] };
const listed = function( w ) { return w.requests.filter( function( r ) { return r.action === 'theme-lab/list' } ).length };

{
	// Importing: the request names the source and the block and carries the stamp; the answer is said with the key the copy has - as a toast and in the line of the window -, the window stays open, and the looks the block names are offered as a step of the window
	const w = poolWorld();
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	w.requests.length = 0;

	const box = pickIn( w, 'own|stock', 'hero-a' );
	const button = ready( w, 'own|stock', 'hero-a' );

	check( 'the box of a form is named with the form, the block and its source, so that the boxes of three sources of one key can be told apart; the button of the row says how many forms it imports', box.getAttribute('aria-label') === w.h.ui.format( T('pool/forms/pick/of'), 'Hero A', 'Hero A', 'Stock' ) && pickIn( w, 'pool|pool', 'hero-a' ).getAttribute('aria-label') === w.h.ui.format( T('pool/forms/pick/of'), 'Hero A of the pool', 'Hero A of the pool', 'Block pool' )
		&& button.textContent.trim() === T('pool/take/one') && button.tagName === 'BUTTON' && button.id === 'theme-lab-pool-import' );
	check( 'the line of the window has nothing to say before something is done', lineOf( w ).hidden === true );

	w.h.admin['theme-lab'].model.state.files['theme.css'] = 'x { }';
	button.click();
	check( 'where a draft stands the button says to wait - as a toast and in the line of the window, which shows behind no toast - and asks nothing', told.join() === T('pool/wait') && lineOf( w ).hidden === false && text( lineOf( w ) ).indexOf( T('pool/wait') ) !== -1 && w.requests.length === 0 );
	delete w.h.admin['theme-lab'].model.state.files['theme.css'];
	told.length = 0;

	button.click();

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/pool-take' } );

	check( 'the block is sent with its source, the forms that are ticked and the stamp the screen read, and nothing else - no path', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', kind : 'own', key : 'stock', block : 'hero-a', forms : [ '' ] } ) );
	check( '...while it is out no second import starts', ( button.click(), w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-take' } ).length === 1 ) );

	const waiting = findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && ( n.id === 'theme-lab-pool-import' || n.id === 'theme-lab-pool-clear' ) || n.tagName === 'INPUT' && n.dataset !== undefined && n.dataset.poolPick !== undefined } );

	check( '...and while it is out every button of the pool waits: a block is imported into the saved theme one at a time', waiting.length > 1 && waiting.every( function( one ) { return one.disabled === true } ) );

	w.reply( 'theme-lab/pool-take', 404, { error : 'x', code : 'theme-lab_take_block', params : [ 'hero-a' ], field : 'block' } );
	check( 'a refusal is said, as a toast and in the line, and the tile can be pressed once more - every button of the pool does', told.length === 1 && text( lineOf( w ) ).indexOf( told[0] ) !== -1 && importOf( w ).disabled !== true && waiting.every( function( one ) { return one.disabled !== true } ) );
	check( '...the form that was refused stays ticked, the bar still counts it, and the focus is on Import - not on the page', box.checked === true && importOf( w ).textContent.trim() === T('pool/take/one') && w.h.doc.activeElement === importOf( w ) );
	told.length = 0;
	importOf( w ).click();
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { as : 'hero-a-2', named : 'Hero A 2', taken : { block : 'hero-a', as : 'hero-a-2', source : { key : 'stock', name : 'Stock', version : '1.1.0' } }, looks : BAND_OFFER } ) );

	const said = w.h.ui.format( T('take/block/taken/as'), 'hero-a', 'Stock', 'hero-a-2' )+ ' '+ w.h.ui.format( T('take/block/named'), 'Hero A 2' )+ ' '+ w.h.ui.format( T('take/block/forms'), 'Hero A' );

	check( 'a copy that has another key than the block has says so: the block, the theme and the key of the copy - and the name it was given where its own was taken - as a toast and in the line', told[0] === said && text( lineOf( w ) ).indexOf( said ) !== -1 && lineOf( w ).hidden === false );
	check( 'the form says Imported on its tile, in place of its box, and it has left the choice: the bar counts none and Import waits', badgeIn( tileOf( w, 'own|stock', 'hero-a' ) ) !== undefined && badgeIn( tileOf( w, 'own|stock', 'hero-a' ) ).textContent.trim() === T('pool/imported') && pickIn( w, 'own|stock', 'hero-a' ) === undefined
		&& importOf( w ).textContent.trim() === T('pool/take') && importOf( w ).disabled === true );
	check( 'the window stays open and nothing is read anew: no list of the lab, no list of the pool', lightbox( w ) !== undefined && listed( w ) === 0 && none( w, 'theme-lab/pool-list' ) );

	const step = stepIn( w );

	check( 'the looks the block names are offered as a step of the window, which takes the place of the tiles: the one the theme has can be imported, the one it has not is said to be drawn in the standard look - and nothing is asked yet',
		step !== undefined && bodyOf( w ).hidden === true && text( step ).indexOf( T('take/looks/title') ) !== -1 && text( step ).indexOf( w.h.ui.format( T('take/looks/message'), 'hero-a-2' ) ) !== -1 && text( step ).indexOf( w.h.ui.format( T('take/looks/fetch'), 'section-wrap.band', 'Stock' ) ) !== -1
		&& text( step ).indexOf( w.h.ui.format( T('take/looks/standard'), 'section-wrap.ghost' ) ) !== -1 && none( w, 'theme-lab/take' ) );
	check( '...it is no dialog of its own - the window is the only one open -, its two buttons are in its content, and the button that downloads the pool is out of the way while it is shown', w.h.dialogs.filter( function( one ) { return one.open === true } ).length === 1
		&& findAll( step, function( n ) { return n.tagName === 'BUTTON' } ).map( function( n ) { return n.textContent.trim() } ).join() === [ T('take/looks/leave'), T('take/looks/submit') ].join() && downloadOf( w ).hidden === true
		&& importOf( w ).hidden === true && clearOf( w ).hidden === true && footButtons( lightbox( w ) )[0].hidden !== true );

	w.press( T('take/looks/submit') );

	const fetch = w.requests.find( function( r ) { return r.action === 'theme-lab/take' } );

	check( 'importing the looks sends the path of a look - the group, the component and the word, soft - on the stamp the answer of the block gave', fetch !== undefined
		&& JSON.stringify( fetch.payload ) === JSON.stringify( { stamp : 'stamp-2', kind : 'own', key : 'stock', group : 'section', component : 'section-wrap', look : 'band', hard : false, maintenance : false, how : '' } ) );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-3', hard : false, taken : { group : 'section', component : 'section-wrap', look : 'band', source : { key : 'stock', name : 'Stock', version : '1.1.0' } } } );
	check( 'the answer is said with the number of looks that were imported and the step is gone: the tiles are back, the button that downloads the pool too, and the window is open', told[1] === w.h.ui.format( T('take/looks/taken/one'), 'Stock' ) && stepIn( w ) === undefined && bodyOf( w ).hidden === false && downloadOf( w ).hidden === false && importOf( w ).hidden === false && clearOf( w ).hidden === false && lightbox( w ) !== undefined );
	check( '...the focus is on the group of the block that was imported, the form says Imported, and the lab is not read anew while the window is open', w.h.doc.activeElement === groupOf( w, 'own|stock', 'hero-a' ) && badgeIn( tileOf( w, 'own|stock', 'hero-a' ) ) !== undefined && listed( w ) === 0 );
	check( 'the other forms keep their box, and it can be pressed', pickIn( w, 'pool|pool', 'hero-a' ) !== undefined && pickIn( w, 'pool|pool', 'hero-a' ).disabled !== true );
}

{
	// The looks of a block of the features are offered after its import as the looks of a block of the pool are
	const w = poolWorld( FEATURE_POOL() );

	// The looks a block of the features brings are offered after its import as those of a block of the pool are: a list to tick, the ones its templates use ticked. They are imported from the block: the request names
	// the source and the key the block has there, and the sentence at the end names no source
	const told = [];
	const offered = [ { component : 'header-wrap', look : 'one', group : 'header', label : 'One', fetch : true, named : true, have : false, room : 2, limit : 8 }, { component : 'header-wrap', look : 'two', group : 'header', label : 'Two', fetch : true, named : false, have : false, room : 2, limit : 8 } ];

	w.h.ui.say = function( words ) { told.push( words ) };
	w.requests.length = 0;
	ready( w, 'features|features', 'feat-a' ).click();
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { as : 'feat-a', taken : { block : 'feat-a', as : 'feat-a', source : { key : 'features', name : 'Blocks of features', version : '1.0.0' } }, looks : offered } ) );

	const step = stepIn( w );
	const boxes = step === undefined ? [] : findAll( step, function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' } );

	check( 'the step of the looks of a block of the features is the one of the pool: its sentence, a box for each look, the one its templates use ticked - and no sentence names the source', step !== undefined && text( step ).indexOf( w.h.ui.format( T('pool/take/looks/message'), 'feat-a' ) ) !== -1
		&& boxes.map( function( b ) { return b.checked === true ? 'on' : 'off' } ).join() === 'on,off' && text( step ).indexOf( 'Blocks of features' ) === -1 );
	w.requests.length = 0;
	w.press( T('take/looks/submit') );

	const look = w.requests.find( function( r ) { return r.action === 'theme-lab/take' } );

	check( 'importing the looks of a block of the features names the source and the block it was taken from, and the looks that are ticked alone', look !== undefined && look.payload.kind === 'features' && look.payload.key === 'features' && look.payload.block === 'feat-a' && look.payload.look === 'one' );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-3', hard : false, taken : { group : 'header', component : 'header-wrap', look : 'one', source : { key : 'features', name : 'Blocks of features', version : '1.0.0' } } } );
	check( 'the sentence at the end counts the looks and has the words of the blocks of the features, not the name of the source', told[told.length - 1] === T('take/looks/taken/features/one') && T('take/looks/taken/features/one') !== '' && T('take/looks/taken/features/one') !== T('take/looks/taken/one') && stepIn( w ) === undefined );
}

{
	// Three blocks are imported without closing the window: each is sent on the stamp the answer before it gave - the lab behind the window still has the first one - and none is refused as changed; closing reads the lab anew once
	const w = poolWorld();

	w.h.ui.say = function() {};
	w.requests.length = 0;
	ready( w, 'own|stock', 'hero-a' ).click();
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { stamp : 'stamp-2', looks : BAND_OFFER } ) );
	w.press( T('take/looks/submit') );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-3', hard : false, taken : { group : 'section', component : 'section-wrap', look : 'band', source : { key : 'stock', name : 'Stock', version : '1.1.0' } } } );
	w.requests.length = 0;
	ready( w, 'own|stock', 'top-bar' ).click();

	const second = w.requests.find( function( r ) { return r.action === 'theme-lab/pool-take' } );

	check( 'the second import is sent on the stamp the looks of the first answered, not on the stamp the screen read', second !== undefined && second.payload.stamp === 'stamp-3' && second.payload.block === 'top-bar' );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { stamp : 'stamp-4', as : 'top-bar', taken : { block : 'top-bar', as : 'top-bar', source : { key : 'stock', name : 'Stock', version : '1.1.0' } } } ) );
	w.requests.length = 0;
	ready( w, 'shipped|nino', 'hero-a' ).click();
	check( 'the third is sent on the stamp of the second', w.requests.length === 1 && w.requests[0].payload.stamp === 'stamp-4' && w.requests[0].payload.kind === 'shipped' );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { stamp : 'stamp-5', taken : { block : 'hero-a', as : 'hero-a', source : { key : 'nino', name : 'Nino', version : '1.0.0' } } } ) );
	// The directory is drawn anew - as the table, and as the tiles once more - and what was imported says so in it
	fire( poolShapes( w )[2], 'click' );
	w.rest();
	fire( poolShapes( w )[0], 'click' );
	w.rest();
	check( 'the forms of all three say Imported when the directory is drawn anew - as the table and as the tiles once more -, and the window is still open, with the forms that are not imported keeping their box', [ [ 'own|stock', 'hero-a' ], [ 'own|stock', 'top-bar' ], [ 'shipped|nino', 'hero-a' ] ].every( function( one ) {
		return badgeIn( tileOf( w, one[0], one[1] ) ) !== undefined && pickIn( w, one[0], one[1] ) === undefined && quietIn( tileOf( w, one[0], one[1] ) ) === undefined;
	} ) && pickIn( w, 'pool|pool', 'hero-a' ) !== undefined && lightbox( w ) !== undefined && listed( w ) === 0 );

	w.requests.length = 0;
	fire( findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' );
	check( 'closing the window reads the lab anew - once', listed( w ) === 1 );
	w.reply( 'theme-lab/list', 200, BLOCKS() );
	check( '...and the focus is on the button Import of the bar that was drawn anew', w.h.doc.activeElement === idOf( w, 'theme-lab-bar-import' ) );
}

{
	// A block that block.json leaves out of the choice of the pages is listed all the same, and each of its tiles says so: the tile of each of its forms - a block that is offered has no such mark
	const data = POOL();

	data.blocks[2].forms = [ { key : '', label : 'Hero A', standard : true, hidden : false }, { key : 'wide', label : 'Wide', standard : false, hidden : true }, { key : 'dark', label : 'Dark', standard : false, hidden : false } ];
	data.blocks[2].variants = 2;
	data.blocks[2].unlisted = true;
	data.blocks[5].unlisted = false;

	const w = poolWorld( data );
	const markOf = function( tile ) { return findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-hidden') !== -1 } ) };

	w.h.ui.say = function() {};
	check( 'the tile of each form of a block that is unlisted has the mark Hidden in its bar, once, whether the form is hidden as well or not - and the tile of a block that is offered has none', [ '', 'wide', 'dark' ].every( function( form ) { return markOf( tileOf( w, 'own|stock', 'hero-a', form ) ).length === 1 && markOf( tileOf( w, 'own|stock', 'hero-a', form ) )[0].textContent === T('pool/form/hidden') } ) && markOf( tileOf( w, 'shipped|nino', 'hero-a' ) ).length === 0 );
}

{
	// The forms of a block that are imported say Imported, the form that is not ticked does not; a block has a tile for each of its forms, together, block.tpl first
	const data = POOL();

	data.blocks[2].forms = [ { key : '', label : 'Hero A', standard : true, hidden : false }, { key : 'wide', label : 'Wide', standard : false, hidden : true }, { key : 'dark', label : 'Dark', standard : false, hidden : false } ];
	data.blocks[2].variants = 2;

	const w = poolWorld( data );

	w.h.ui.say = function() {};
	check( 'a block with three forms has three tiles in one group, the forms of the block together, block.tpl first and then the forms in the order of block.json; the groups stand by category, and a group that is as wide as the row (three forms of three columns) starts a row of its own, where the groups that fit take the places before it', [ '', 'wide', 'dark' ].every( function( form ) { return tileOf( w, 'own|stock', 'hero-a', form ) !== undefined } )
		&& findAll( poolIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).map( function( n ) { return n.dataset.poolRow } ).join() === [ 'pool|pool|hero-a|', 'shipped|nino|hero-a|', 'own|stock|hero-a|', 'own|stock|hero-a|wide', 'own|stock|hero-a|dark', 'own|stock|broken|', 'pool|pool|solo|', 'own|stock|top-bar|' ].join()
		&& [ '', 'wide', 'dark' ].every( function( form ) { return groupOf( w, 'own|stock', 'hero-a' ).contains( tileOf( w, 'own|stock', 'hero-a', form ) ) } ) );
	check( '...no tile has a button that imports: the forms are imported with the button of the bar', findAll( lightbox( w ), function( n ) { return n.dataset !== undefined && n.dataset.poolTake !== undefined } ).length === 0 && takeIn( tileOf( w, 'own|stock', 'hero-a' ) ) === undefined );
	check( 'each of the three tiles has its own key made of the source, the block and the form, and its own box', [ '', 'wide', 'dark' ].every( function( form ) { return tileOf( w, 'own|stock', 'hero-a', form ) !== undefined && pickIn( w, 'own|stock', 'hero-a', form ) !== undefined } ) );
	check( '...a tile says its form alone - the name of the block is the one of the group -, and the form that is block.tpl says Base form; the group says its block once', text( tileOf( w, 'own|stock', 'hero-a', 'wide' ) ).indexOf( 'Wide' ) !== -1 && text( tileOf( w, 'own|stock', 'hero-a', 'wide' ) ).indexOf( 'Hero A' ) === -1 && text( tileOf( w, 'own|stock', 'hero-a', '' ) ).indexOf( T('pool/form/base') ) !== -1
		&& findAll( groupOf( w, 'own|stock', 'hero-a' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-group-name') !== -1 } )[0].textContent === 'Hero A' );
	const hiddenMark = function( tile ) { return findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-hidden') !== -1 } ) };
	check( 'a form that block.json hides is listed all the same, with the mark Hidden in the bar of its tile - and the forms that are not hidden have none', tileOf( w, 'own|stock', 'hero-a', 'wide' ) !== undefined && hiddenMark( tileOf( w, 'own|stock', 'hero-a', 'wide' ) ).length === 1
		&& hiddenMark( tileOf( w, 'own|stock', 'hero-a', 'wide' ) )[0].textContent === T('pool/form/hidden') && hiddenMark( tileOf( w, 'own|stock', 'hero-a', 'wide' ) )[0].parentNode === findAll( tileOf( w, 'own|stock', 'hero-a', 'wide' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 } )[0]
		&& hiddenMark( tileOf( w, 'own|stock', 'hero-a', '' ) ).length === 0 && hiddenMark( tileOf( w, 'own|stock', 'hero-a', 'dark' ) ).length === 0 );
	w.requests.length = 0;
	w.see( [ findAll( tileOf( w, 'own|stock', 'hero-a', 'wide' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] ] );
	check( 'the picture of a form is asked for with the key of the form as the variant, and the one of block.tpl with an empty one', w.requests.length === 1 && w.requests[0].payload.variant === 'wide' && w.requests[0].payload.block === 'hero-a' && w.requests[0].payload.token === '' );
	w.see( [ findAll( tileOf( w, 'own|stock', 'hero-a', '' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] ] );
	check( '...each form is a draft of its own: two requests, and the second has no token of the first', w.requests.length === 2 && w.requests[1].payload.variant === '' && w.requests[1].payload.token === '' );
	check( 'nothing is ticked: the button that imports waits, and says how many are ticked', importOf( w ).disabled === true && importOf( w ).textContent.trim() === T('pool/take') );
	tickBox( pickIn( w, 'own|stock', 'hero-a', 'wide' ) );
	tickBox( pickIn( w, 'own|stock', 'hero-a', '' ) );
	check( 'two forms are ticked: the button is ready and the count says two', importOf( w ).disabled === false && importOf( w ).textContent.trim() === w.h.ui.format( T('pool/take/many'), 2 ) );
	w.requests.length = 0;
	importOf( w ).click();
	check( 'only the forms that are ticked are sent, in the order of the block', w.requests.length === 1 && JSON.stringify( w.requests[0].payload.forms ) === JSON.stringify( [ '', 'wide' ] ) );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { forms : [ { form : '', as : '' }, { form : 'wide', as : 'wide' } ] } ) );
	check( 'importing two forms imports those two: their tiles say Imported and have no box, the form that was not ticked keeps its box, and the tiles of other blocks do not say it', [ '', 'wide' ].every( function( form ) { return badgeIn( tileOf( w, 'own|stock', 'hero-a', form ) ) !== undefined && pickIn( w, 'own|stock', 'hero-a', form ) === undefined } )
		&& badgeIn( tileOf( w, 'own|stock', 'hero-a', 'dark' ) ) === undefined && pickIn( w, 'own|stock', 'hero-a', 'dark' ) !== undefined && importOf( w ).disabled === true );
	check( 'the focus is on the group of the block of the first form that was imported, and the tiles of other blocks keep their box', w.h.doc.activeElement === groupOf( w, 'own|stock', 'hero-a' ) && pickIn( w, 'own|stock', 'top-bar' ) !== undefined );

	const shapes = findAll( poolIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } );

	fire( shapes[2], 'click' );
	w.rest();

	const rowOf = function( form ) { return findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'own|stock|hero-a|'+ form } )[0] };

	check( 'the table has a row for each form: the forms that were imported say Imported, the form that was not has its box in the column Selection', rowOf( '' ) !== undefined && badgeIn( rowOf( '' ) ) !== undefined && badgeIn( rowOf( 'wide' ) ) !== undefined && badgeIn( rowOf( 'dark' ) ) === undefined && pickIn( w, 'own|stock', 'hero-a', 'dark' ) !== undefined
		&& findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ).length === 8 );
}

{
	// The block that is open in Blocks: Import from pool opens the forms of the blocks of that key alone, from every source, and imports the ones that are ticked
	const w = world();
	const data = POOL();
	const forms = function( block, list ) { block.forms = list.map( function( one ) { return { key : one[0], label : one[1] } } ); block.variants = list.length - 1 };

	w.h.Nino.admin.workLocale.current = 'en_US';
	data.blocks.forEach( function( block ) { block.key = block.key === 'hero-a' ? 'preise' : block.key } );
	forms( data.blocks[0], [ [ '', 'Three' ], [ 'lite', 'Lite' ] ] );
	forms( data.blocks[2], [ [ '', 'Three' ], [ 'vier', 'Four' ], [ 'wide', 'Wide' ] ] );
	forms( data.blocks[5], [ [ '', 'Three of Nino' ] ] );
	observe( w, [] );
	w.open( PREISE(), [ 'blocks' ] );
	openVariants( w, 'preise' );
	w.requests.length = 0;
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	w.reply( 'theme-lab/pool-list', 200, copy( data ) );

	const rowIds = function() { return findAll( lightbox( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).map( function( n ) { return n.dataset.poolRow } ).sort() };

	check( 'from the forms of a block the window holds the forms of that key alone: Import is in the bar and waits, the title says forms, and the groups of more than one form have their own Select all - the group of one form has none', allOf( w ) === undefined && groupAllOf( w, 'own|stock', 'preise' ) !== undefined && groupAllOf( w, 'own|stock', 'preise' ).hidden !== true && groupAllOf( w, 'pool|pool', 'preise' ).hidden !== true && groupAllOf( w, 'shipped|nino', 'preise' ) === undefined && importOf( w ) !== undefined && importOf( w ).disabled === true && text( lightbox( w ) ).indexOf( T('pool/title/forms') ) !== -1 );
	check( '...the source and the search are there, and no choice of the category: the forms have one', poolField( w, 'theme-lab-pool-source' ) !== undefined && poolSearch( w ) !== undefined && poolGroup( w, 'pool/category' ) === undefined && poolGroup( w, 'pool/filter' ) !== undefined && w.h.doc.activeElement === poolSearch( w ) );
	check( '...it holds the forms of the blocks of that key from every source - three sources - and of no other block', rowIds().join() === [ 'own|stock|preise|', 'own|stock|preise|vier', 'own|stock|preise|wide', 'pool|pool|preise|', 'pool|pool|preise|lite', 'shipped|nino|preise|' ].sort().join() );
	check( '...each form has a box, and the groups of a theme are named with it', rowIds().every( function( id ) { return pickIn( w, id.split('|').slice( 0, 2 ).join('|'), 'preise', id.split('|')[3] ) !== undefined } ) && text( groupOf( w, 'own|stock', 'preise' ) ).indexOf( 'Stock' ) !== -1 && text( groupOf( w, 'shipped|nino', 'preise' ) ).indexOf( 'Nino' ) !== -1 );
	tickBox( pickIn( w, 'pool|pool', 'preise', 'lite' ) );
	tickBox( pickIn( w, 'own|stock', 'preise', 'wide' ) );
	w.requests.length = 0;
	importOf( w ).click();
	check( 'one request for each block, with the forms that are ticked of it - the order of the list of sources, the forms of a block in one request', w.requests.length === 1 && w.requests[0].payload.block === 'preise' && w.requests[0].payload.kind === 'pool' && JSON.stringify( w.requests[0].payload.forms ) === JSON.stringify( [ 'lite' ] ) );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { as : 'preise', forms : [ { form : 'lite', as : 'lite-2' } ], joined : true, taken : { block : 'preise', as : 'preise', source : { key : 'pool', name : 'Block pool', version : '1.0.0' } } } ) );
	check( '...the next block is sent on the stamp of the answer, and the box of the form that was imported is gone', w.requests.length === 1 && w.requests[0].payload.stamp === 'stamp-2' && w.requests[0].payload.kind === 'own' && JSON.stringify( w.requests[0].payload.forms ) === JSON.stringify( [ 'wide' ] ) && pickIn( w, 'pool|pool', 'preise', 'lite' ) === undefined );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { stamp : 'stamp-3', as : 'preise', forms : [ { form : 'wide', as : 'wide' } ], joined : true, taken : { block : 'preise', as : 'preise', source : { key : 'stock', name : 'Stock', version : '1.1.0' } } } ) );
	check( '...the focus is on the group of the block of the first form that was imported', w.h.doc.activeElement === groupOf( w, 'pool|pool', 'preise' ) );
	check( '...both say Imported, the other forms keep their box, and the window stays open', badgeIn( tileOf( w, 'own|stock', 'preise', 'wide' ) ) !== undefined && badgeIn( tileOf( w, 'pool|pool', 'preise', 'lite' ) ) !== undefined && pickIn( w, 'own|stock', 'preise', 'vier' ) !== undefined );

	// A key that no source has
	const none_ = world();

	none_.h.Nino.admin.workLocale.current = 'en_US';
	observe( none_, [] );
	none_.open( PREISE(), [ 'blocks' ] );
	openVariants( none_, 'preise' );
	fire( idOf( none_, 'theme-lab-bar-import' ), 'click' );
	none_.reply( 'theme-lab/pool-list', 200, copy( POOL() ) );
	check( 'a key that no source has says so, has no form, and Import waits with nothing to import', text( lightbox( none_ ) ).indexOf( none_.h.ui.format( T('pool/forms/empty'), 'preise' ) ) !== -1 && importOf( none_ ).disabled === true && importOf( none_ ).textContent.trim() === T('pool/take') && rowsOfLightbox( none_ ) === 0 );
}

{
	// The window of the blocks has no Select all - over 87 forms it would be a trap -, and the choice is given up with its own button; in the window for one block Select all ticks every form that can be imported; the answer of a block that was joined names the forms and the keys they were written under
	const data = POOL();

	data.blocks[2].forms = [ { key : '', label : 'Hero A' }, { key : 'wide', label : 'Wide' }, { key : 'dark', label : 'Dark' } ];
	data.blocks[2].variants = 2;

	const w = poolWorld( data );

	check( 'the window of the blocks has no Select all, and Clear selection waits while nothing is ticked', allOf( w ) === undefined && clearOf( w ) !== undefined && clearOf( w ).disabled === true );
	tickBox( pickIn( w, 'own|stock', 'hero-a', 'wide' ) );
	tickBox( pickIn( w, 'pool|pool', 'hero-a', '' ) );
	check( '...with a form ticked it works, as the one button that gives the choice up: it clears the boxes, waits once the choice is empty and the focus goes to the search', clearOf( w ).disabled === false && clearOf( w ).textContent.trim() === T('pool/forms/clear')
		&& ( clearOf( w ).focus(), fire( clearOf( w ), 'click' ), pickIn( w, 'own|stock', 'hero-a', 'wide' ).checked === false && pickIn( w, 'pool|pool', 'hero-a', '' ).checked === false ) && clearOf( w ).disabled === true && importOf( w ).disabled === true && w.h.doc.activeElement === poolSearch( w ) );

	const v = world();
	const told = [];
	const one = POOL();

	one.blocks.forEach( function( block ) { block.key = block.key === 'hero-a' ? 'preise' : block.key } );
	one.blocks[2].forms = [ { key : '', label : 'Hero A' }, { key : 'wide', label : 'Wide' }, { key : 'dark', label : 'Dark' } ];
	one.blocks[2].variants = 2;
	v.h.Nino.admin.workLocale.current = 'en_US';
	v.h.ui.say = function( words ) { told.push( words ) };
	observe( v, [] );
	v.open( PREISE(), [ 'blocks' ] );
	openVariants( v, 'preise' );
	fire( idOf( v, 'theme-lab-bar-import' ), 'click' );
	v.reply( 'theme-lab/pool-list', 200, copy( one ) );

	check( 'Select all of a group ticks every form of its block that can be imported - three forms - and says so; the other groups keep theirs, the button that imports is ready, and the button of the group clears its forms', ( fire( groupAllOf( v, 'own|stock', 'preise' ), 'click' ), [ [ 'own|stock', '' ], [ 'own|stock', 'wide' ], [ 'own|stock', 'dark' ] ].every( function( one ) { return pickIn( v, one[0], 'preise', one[1] ).checked === true } ) ) && importOf( v ).disabled === false
		&& pickIn( v, 'pool|pool', 'preise', '' ).checked === false && pickIn( v, 'shipped|nino', 'preise', '' ).checked === false
		&& importOf( v ).textContent.trim() === v.h.ui.format( T('pool/take/many'), 3 ) && clearOf( v ).disabled === false && groupAllOf( v, 'own|stock', 'preise' ).textContent.trim() === T('pool/group/none') );
	check( '...the button of the group pressed once more clears them, and offers Select all; Clear selection of the bar clears the ticks of every group as well', ( fire( groupAllOf( v, 'own|stock', 'preise' ), 'click' ), [ 'wide', 'dark', '' ].every( function( form ) { return pickIn( v, 'own|stock', 'preise', form ).checked === false } ) ) && groupAllOf( v, 'own|stock', 'preise' ).textContent.trim() === T('pool/forms/all') && importOf( v ).disabled === true
		&& ( fire( groupAllOf( v, 'own|stock', 'preise' ), 'click' ), fire( clearOf( v ), 'click' ), [ 'wide', 'dark', '' ].every( function( form ) { return pickIn( v, 'own|stock', 'preise', form ).checked === false } ) ) && groupAllOf( v, 'own|stock', 'preise' ).textContent.trim() === T('pool/forms/all') );
	tickBox( pickIn( v, 'own|stock', 'preise', '' ) );
	tickBox( pickIn( v, 'own|stock', 'preise', 'wide' ) );
	importOf( v ).click();
	v.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { joined : true, forms : [ { form : '', as : 'hero-a-2' }, { form : 'wide', as : 'wide-2' } ] } ) );
	check( 'a joined block says the block, the source and the forms - with the key where it is not the one of the form, and always for the base form', told[0] === v.h.ui.format( T('take/block/joined'), 'hero-a', 'Stock', T('pool/form/base')+ ' (hero-a-2), Wide (wide-2)' ) );

	// The table: the row of a form has its box in the column Selection, and a box of the table counts as a box of the tiles does
	fire( poolShapes( w )[2], 'click' );
	w.rest();
	tickBox( pickIn( w, 'own|stock', 'hero-a', 'dark' ) );
	check( 'the row of a form in the table has its box, and ticking it is counted by the bar', pickIn( w, 'own|stock', 'hero-a', 'dark' ) !== undefined && importOf( w ).textContent.trim() === T('pool/take/one') && importOf( w ).disabled === false );
}

{
	// The button over the picture of a form is a second way to its box: no stop of the Tab key, no name for a screen reader, and a press on it ticks the box
	const w = poolWorld();
	const quiet = quietIn( tileOf( w, 'pool|pool', 'hero-a' ) );
	const box = pickIn( w, 'pool|pool', 'hero-a' );

	check( 'the button over the picture of a form is no stop of the Tab key and is hidden from a screen reader, and it has no name - the box is the control that has one', quiet !== undefined && quiet.getAttribute('tabindex') === '-1' && quiet.getAttribute('aria-hidden') === 'true'
		&& quiet.getAttribute('aria-label') === null && quiet.getAttribute('title') === null && quiet.id === '' && box.getAttribute('aria-label') !== null && box.getAttribute('tabindex') === null );
	fire( quiet, 'click' );
	check( 'a press on it ticks the box, and the bar counts the form', box.checked === true && importOf( w ).textContent.trim() === T('pool/take/one') && importOf( w ).disabled === false );
	fire( quiet, 'click' );
	check( '...a second press clears it', box.checked === false && importOf( w ).textContent.trim() === T('pool/take') && importOf( w ).disabled === true );

	const lab = world();

	lab.open( PLACED(), [ 'frames', 'header' ] );
	pickShape( placeList( lab ), '3' );

	const labQuiet = findAll( placeList( lab ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-open') !== -1 } )[0];

	check( 'the lists of the lab keep the button over the picture as a control with a name: it is a stop of the Tab key and a screen reader reads it', labQuiet !== undefined && labQuiet.getAttribute('aria-label') !== null && labQuiet.getAttribute('aria-label') !== '' && labQuiet.getAttribute('aria-hidden') === null && labQuiet.getAttribute('tabindex') === null );
}

{
	// The choice lives until the window closes: it stays over the search, the category, the source, the page and the shape, the bar counts the forms the filters hide, and Import sends exactly the forms that are counted
	const data = { sources : [
		{ kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 20, more : 0, failed : false },
		{ kind : 'own', key : 'stock', name : 'Stock', version : '1.1.0', count : 10, more : 0, failed : false },
	], blocks : [] };

	for( let i = 0; i < 30; i++ )
		data.blocks.push( { source : i < 20 ? { kind : 'pool', key : 'pool' } : { kind : 'own', key : 'stock' }, own : false, key : 'b-'+ ( i < 10 ? '0' : '' )+ i, names : { en_US : 'B '+ i }, category : i % 2 === 0 ? 'intro' : 'content', side : 'page', variants : 0, reason : '' } );

	const w = sizeIn( poolWorld( data ), 24 );
	const select = function( id ) { return findAll( poolIn( w ), function( n ) { return n.id === id } )[0] };
	const step = function( at ) { fire( findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-table-step') !== -1 } )[at], 'click' ); w.rest() };
	const ticked = function() { return importOf( w ).textContent.trim() };
	const fmt = w.h.ui.format;

	w.h.ui.say = function() {};
	tickBox( pickIn( w, 'pool|pool', 'b-00' ) );
	tickBox( pickIn( w, 'pool|pool', 'b-02' ) );
	check( 'two forms ticked: the bar counts two', ticked() === fmt( T('pool/take/many'), 2 ) );

	typeInto( poolSearch( w ), 'B 29' );
	w.rest();
	check( 'a search that hides both of them leaves the choice and the count as they are; the form that is found has its box', tileOf( w, 'pool|pool', 'b-00' ) === undefined && ticked() === fmt( T('pool/take/many'), 2 ) && pickIn( w, 'own|stock', 'b-29' ) !== undefined );
	tickBox( pickIn( w, 'own|stock', 'b-29' ) );
	typeInto( poolSearch( w ), '' );
	w.rest();
	check( '...the choice is back in the boxes when the search is cleared, and counts three', pickIn( w, 'pool|pool', 'b-00' ).checked === true && pickIn( w, 'pool|pool', 'b-02' ).checked === true && ticked() === fmt( T('pool/take/many'), 3 ) );

	pressCategory( w, 'content' );
	w.rest();
	check( 'a category that hides the forms leaves the choice: the two forms of the other category are hidden, and the count stays three', tileOf( w, 'pool|pool', 'b-00' ) === undefined && ticked() === fmt( T('pool/take/many'), 3 ) && pickIn( w, 'own|stock', 'b-29' ).checked === true );
	pressCategory( w, '' );
	w.rest();
	choose( select('theme-lab-pool-source'), 'own|stock' );
	w.rest();
	check( 'a source that hides the forms of the pool leaves the choice: the count stays three', tileOf( w, 'pool|pool', 'b-00' ) === undefined && ticked() === fmt( T('pool/take/many'), 3 ) && pickIn( w, 'own|stock', 'b-29' ).checked === true );
	choose( select('theme-lab-pool-source'), '' );
	w.rest();

	step( 1 );
	tickBox( pickIn( w, 'own|stock', 'b-25' ) );
	step( 0 );
	check( 'a page of the directory leaves the choice: ticked on the second page, counted from the first, and the box on the first page is ticked when it is back', ticked() === fmt( T('pool/take/many'), 4 ) && pickIn( w, 'pool|pool', 'b-00' ).checked === true );

	fire( poolShapes( w )[2], 'click' );
	w.rest();
	check( 'the table has the boxes as the tiles had them', pickIn( w, 'pool|pool', 'b-00' ).checked === true && pickIn( w, 'pool|pool', 'b-01' ).checked === false && ticked() === fmt( T('pool/take/many'), 4 ) );
	fire( poolShapes( w )[0], 'click' );
	w.rest();
	check( '...and the tiles once more', pickIn( w, 'pool|pool', 'b-02' ).checked === true && ticked() === fmt( T('pool/take/many'), 4 ) );

	w.requests.length = 0;
	importOf( w ).click();

	const sent = [];
	const answer = function() {

		const asked = w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-take' } );

		if( asked.length === 0 )
			return false;

		sent.push( asked[0].payload.block+ ':'+ asked[0].payload.forms.join() );
		w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { as : asked[0].payload.block, taken : { block : asked[0].payload.block, as : asked[0].payload.block, source : { key : asked[0].payload.key, name : 'Source', version : '1.0.0' } } } ) );

		return true;
	};

	while( answer() );

	check( 'Import sends exactly the forms that are counted - the ones the search, the category, the source and the page left out too -, one request for each block, in the order of the list', sent.join() === 'b-00:,b-02:,b-25:,b-29:' );
	check( '...every one of them says Imported - the first page shows two, and the second page two -, the choice is empty, and the focus is on the first of them', [ [ 'pool|pool', 'b-00' ], [ 'pool|pool', 'b-02' ] ].every( function( one ) { return badgeIn( tileOf( w, one[0], one[1] ) ) !== undefined } ) && ticked() === T('pool/take') && clearOf( w ).disabled === true
		&& w.h.doc.activeElement === groupOf( w, 'pool|pool', 'b-00' ) );
	step( 1 );
	check( '...the second page says it too', [ [ 'own|stock', 'b-25' ], [ 'own|stock', 'b-29' ] ].every( function( one ) { return badgeIn( tileOf( w, one[0], one[1] ) ) !== undefined } ) );
}

{
	// A refusal in the middle of the forms that are ticked: the request that was refused is the last that is sent, the forms that were imported leave the choice, the refused one and the ones after it stay ticked, and the focus is on Import
	const w = poolWorld();

	w.h.ui.say = function() {};
	const kinds = [];
	const seen = new Set();
	const sentOf = function() {

		w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-take' && seen.has( r ) === false } ).forEach( function( r ) { seen.add( r ); kinds.push( r.payload.kind ) } );

		return kinds;
	};

	[ [ 'pool|pool', 'hero-a' ], [ 'own|stock', 'hero-a' ], [ 'shipped|nino', 'hero-a' ] ].forEach( function( one ) { tickBox( pickIn( w, one[0], one[1] ) ) } );
	w.requests.length = 0;
	importOf( w ).click();
	sentOf();
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { taken : { block : 'hero-a', as : 'hero-a', source : { key : 'pool', name : 'Block pool', version : '1.0.0' } } } ) );
	sentOf();
	w.reply( 'theme-lab/pool-take', 404, { error : 'x', code : 'theme-lab_take_block', params : [ 'hero-a' ], field : 'block' } );
	sentOf();

	check( 'the third request is not sent after the second was refused: two requests in all, of the pool and of the stock', w.requests.length === 0 && kinds.join() === 'pool,own' );
	check( '...the form that was imported says Imported and has left the choice; the refused one and the one after it stay ticked, and the bar counts two', badgeIn( tileOf( w, 'pool|pool', 'hero-a' ) ) !== undefined && pickIn( w, 'own|stock', 'hero-a' ).checked === true && pickIn( w, 'shipped|nino', 'hero-a' ).checked === true && importOf( w ).textContent.trim() === w.h.ui.format( T('pool/take/many'), 2 ) );
	check( '...Import can be pressed once more, and the focus is on it', importOf( w ).disabled === false && w.h.doc.activeElement === importOf( w ) );
	importOf( w ).click();
	sentOf();
	check( '...and it sends what is left: the refused one first, the one after it when that one is answered', kinds.join() === 'pool,own,own' && w.requests.length === 1 );
}

{
	// Where the focus goes once the forms are imported: on the row of the first of them, and on the search where the filters hide that row
	const w = poolWorld();

	w.h.ui.say = function() {};
	importForms( w, 'own|stock', 'top-bar' );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { as : 'top-bar', taken : { block : 'top-bar', as : 'top-bar', source : { key : 'stock', name : 'Stock', version : '1.1.0' } } } ) );
	check( 'the focus is on the group of the block that was imported, whichever of the forms of the window was ticked first - and not on the page', w.h.doc.activeElement === groupOf( w, 'own|stock', 'top-bar' ) );

	tickBox( pickIn( w, 'pool|pool', 'hero-a' ) );
	choose( poolField( w, 'theme-lab-pool-source' ), 'own|stock' );
	w.rest();
	check( 'a form that the source leaves out is ticked, and is no tile any more', tileOf( w, 'pool|pool', 'hero-a' ) === undefined && importOf( w ).disabled === false );
	importOf( w ).click();
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { taken : { block : 'hero-a', as : 'hero-a', source : { key : 'pool', name : 'Block pool', version : '1.0.0' } } } ) );
	check( 'the form that was imported is not in sight - the source hides it -: the focus is on the search', w.h.doc.activeElement === poolSearch( w ) );
	choose( poolField( w, 'theme-lab-pool-source' ), '' );
	w.rest();
	check( '...and it says Imported when the source is back', badgeIn( tileOf( w, 'pool|pool', 'hero-a' ) ) !== undefined );

	// The table of the directory gives the row the focus as well, and the page of the row is the page that is shown
	const x = poolWorld();

	x.h.ui.say = function() {};
	fire( poolShapes( x )[2], 'click' );
	x.rest();
	importForms( x, 'own|stock', 'top-bar' );
	x.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { as : 'top-bar', taken : { block : 'top-bar', as : 'top-bar', source : { key : 'stock', name : 'Stock', version : '1.1.0' } } } ) );
	check( 'in the table the focus is on the row of the form that was imported', x.h.doc.activeElement !== null && x.h.doc.activeElement.tagName === 'TR' && x.h.doc.activeElement.dataset.row === 'own|stock|top-bar|' );
}

{
	// Duplicate and Delete are of the whole block: the group has them in its head, none of its tiles has, and in the table only the row of the base form has them; they are named with the block
	const data = POOL();

	data.blocks[1].forms = [ { key : '', label : 'Solo' }, { key : 'wide', label : 'Wide' }, { key : 'dark', label : 'Dark' } ];

	const w = poolWorld( data );
	const ids = function( tile, key ) { return findAll( tile, function( n ) { return n.tagName === 'BUTTON' && String( n.id ).indexOf( 'theme-lab-pool-'+ key+ '-' ) === 0 } ) };
	const names = function( tile ) { return ids( tile, 'duplicate' ).concat( ids( tile, 'remove' ) ).map( function( n ) { return n.getAttribute('aria-label') } ).join() };
	const wanted = [ w.h.ui.format( T('pool/duplicate/of'), 'Solo' ), w.h.ui.format( T('pool/remove/of'), 'Solo' ) ].join();

	check( 'the group of a block of the own pool has Duplicate and Delete, named with the block - the name of the block, not the form -, once, and none of its tiles has either', names( groupOf( w, 'pool|pool', 'solo' ) ) === wanted && ids( groupOf( w, 'pool|pool', 'solo' ), 'duplicate' ).length === 1 && ids( groupOf( w, 'pool|pool', 'solo' ), 'remove' ).length === 1
		&& [ '', 'wide', 'dark' ].every( function( form ) { return ids( tileOf( w, 'pool|pool', 'solo', form ), 'duplicate' ).length === 0 && ids( tileOf( w, 'pool|pool', 'solo', form ), 'remove' ).length === 0 } ) );
	check( '...a block that is not of the own pool has Duplicate in its group alone', ids( groupOf( w, 'own|stock', 'hero-a' ), 'duplicate' ).length === 1 && ids( groupOf( w, 'own|stock', 'hero-a' ), 'remove' ).length === 0 );

	fire( poolShapes( w )[2], 'click' );
	w.rest();

	const row = function( form ) { return findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'pool|pool|solo|'+ form } )[0] };

	check( 'in the table the same: the row of the base form has them, the rows of the other forms have none', names( row( '' ) ) === wanted && ids( row( 'wide' ), 'duplicate' ).length === 0 && ids( row( 'wide' ), 'remove' ).length === 0 && ids( row( 'dark' ), 'duplicate' ).length === 0 );
}

{
	// The groups of the tiles: each block is one group - its forms under its name - and the groups stand under the heading of their kind. Thirty blocks of the three kinds, with one to four forms each
	const KINDS = [ 'intro', 'content', 'trust' ];
	const data = { sources : [ { kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 30, more : 0, failed : false } ], blocks : [] };
	const counts = [ 1, 2, 3, 4, 2, 1, 4 ];
	const label = function( i ) { return 'G '+ ( i < 10 ? '0' : '' )+ i };

	for( let i = 0; i < 30; i++ ) {

		const forms = [];

		for( let j = 0; j < counts[i % 7]; j++ )
			forms.push( { key : j === 0 ? '' : 'f'+ j, label : label( i )+ ' F'+ j, missing : [], loop : false } );

		data.blocks.push( { source : { kind : 'pool', key : 'pool' }, own : false, key : 'g-'+ ( i < 10 ? '0' : '' )+ i, names : { en_US : label( i ), de_DE : label( i ) }, category : KINDS[i % 3], side : 'page', variants : forms.length - 1, reason : '', forms : forms } );
	}

	const w = poolWorld( data );
	const fmt = w.h.ui.format;
	const pool = function() { return w.h.admin['theme-lab'].pool.state };
	const listOf = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles') !== -1 } )[0] };
	const has = function( node, name ) { return String( node.className ).split(' ').indexOf( name ) !== -1 };

	// What the list holds, in the order it is read: the headings of the kinds and the groups
	const seq = function() {

		return Array.from( listOf().children ).map( function( li ) {

			if( has( li, 'theme-lab-pool-kind' ) )
				return { head : li.dataset.poolKind, text : text( li ), row : li.dataset.row };

			return { group : li.dataset.row, kind : li.dataset.poolKind, span : Number( li.style['--theme-lab-pool-span'] ), forms : findAll( li, function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).length };
		} );
	};
	const headsOf = function() { return seq().filter( function( one ) { return one.head !== undefined } ) };
	const groupsOf = function() { return seq().filter( function( one ) { return one.group !== undefined } ) };

	// Every group stands under the heading of its kind, the span is as many columns as the group has forms and no more than the shape has, and a group that opens a row leaves no gap that a later group of its kind would have filled
	// (the arrangement is made over every page: the row that stands on the break of a page can have the group that fills it on the other page, so that the second page is not asked for the gaps)
	const filled = function( columns, gaps = true ) {

		const list = seq();
		let kind = null;
		let free = columns;

		return list.every( function( one, at ) {

			if( one.head !== undefined ) {
				kind = one.head;
				free = columns;
				return list.slice( 0, at ).every( function( before ) { return before.head !== one.head } );
			}

			if( one.kind !== kind || one.span !== Math.min( one.forms, columns ) )
				return false;

			let fine = true;

			if( one.span > free && gaps === true ) {
				fine = list.slice( at + 1 ).filter( function( later ) { return later.group !== undefined && later.kind === kind } ).every( function( later ) { return later.span > free } );
				free = columns;
			}

			free -= one.span;

			if( free <= 0 )
				free = columns;

			return fine;
		} );
	};
	const expected = function( kind, blocks ) {

		const own = data.blocks.filter( function( block ) { return block.category === kind && blocks( block ) } );

		return fmt( T('pool/kind/title'), T('blocks/category/'+ kind), fmt( T( own.length === 1 ? 'pool/kind/blocks/one' : 'pool/kind/blocks' ), own.length ), fmt( T('pool/forms'), own.reduce( function( sum, block ) { return sum + block.forms.length }, 0 ) ) );
	};
	const everyone = function() { return true };

	check( 'each kind has one heading over its groups - a row of the list that has no data-row -, in the order of the page, and it says the blocks and the forms of its kind', headsOf().map( function( one ) { return one.head } ).join() === KINDS.join() && headsOf().every( function( one ) { return one.row === undefined && one.text === expected( one.head, everyone ) } ) );
	check( '...the groups are one for each block, none of them is a form row, and each is under the heading of its kind in the shape of three columns', groupsOf().length === 30 && rowsOfLightbox( w ) === data.blocks.reduce( function( sum, block ) { return sum + block.forms.length }, 0 ) && filled( 3 ) === true );

	const before = seq().map( function( one ) { return one.group ?? 'K:'+ one.head } ).join();

	pool().table.update( pool().table.rows(), 'pool|pool|g-00' );
	w.rest();
	check( 'a row that is changed - the directory draws its page anew - leaves one heading for each kind and the groups as they were', headsOf().length === 3 && seq().map( function( one ) { return one.group ?? 'K:'+ one.head } ).join() === before );

	// Three or four columns: the groups are arranged anew for the columns
	fire( poolShapes( w )[1], 'click' );
	w.rest();
	const four = seq().map( function( one ) { return one.group ?? 'K:'+ one.head } ).join();

	check( 'the shape of four columns arranges the groups anew: the span is as many as the group has forms up to four, the groups of a kind fill the rows, and the order is not the one of three columns', filled( 4 ) === true && headsOf().length === 3 && four !== before && groupsOf().some( function( one ) { return one.span === 4 } ) );
	fire( poolShapes( w )[0], 'click' );
	w.rest();
	check( '...and back to three columns it is the arrangement of three', seq().map( function( one ) { return one.group ?? 'K:'+ one.head } ).join() === before && filled( 3 ) === true );

	// A search: the groups of the blocks that have a form it finds, under the heading of their kind, which counts what is left
	typeInto( poolSearch( w ), 'G 1' );
	w.rest();
	const found = function( block ) { return block.names.en_US.indexOf('G 1') === 0 || block.forms.some( function( form ) { return form.label.indexOf('G 1') === 0 } ) };

	check( 'a search leaves the groups of the blocks it finds, each under the heading of its kind, and the heading counts the blocks and forms that are left', groupsOf().length === data.blocks.filter( found ).length && filled( 3 ) === true && headsOf().every( function( one ) { return one.text === expected( one.head, found ) } ) );
	fire( poolShapes( w )[1], 'click' );
	w.rest();
	check( '...the same in four columns', filled( 4 ) === true && headsOf().every( function( one ) { return one.text === expected( one.head, found ) } ) );
	typeInto( poolSearch( w ), '' );
	w.rest();
	fire( poolShapes( w )[0], 'click' );
	w.rest();

	// Pages: the heading counts the rows of its kind over every page, and a kind that goes over a page has its heading on each page - and only once
	const size = findAll( poolIn( w ), function( n ) { return n.tagName === 'SELECT' && has( n, 'nino-admin-table-size' ) } )[0];
	const steps = findAll( poolIn( w ), function( n ) { return has( n, 'nino-admin-table-step' ) } );

	check( 'the tiles open with 96 groups on a page', size.value === '96' && groupsOf().length === 30 );
	size.value = '24';
	fire( size, 'change' );
	w.rest();
	check( 'a page of 24 holds 24 groups, and the heading of a kind counts the kind over both pages', groupsOf().length === 24 && headsOf().length === 3 && headsOf().every( function( one ) { return one.text === expected( one.head, everyone ) } ) );
	fire( steps[1], 'click' );
	w.rest();
	check( 'the second page holds the six groups that are left, each under the heading of its kind, with that heading once - and the count of the whole kind', groupsOf().length === 6 && headsOf().every( function( one, at, all ) { return one.text === expected( one.head, everyone ) && all.filter( function( other ) { return other.head === one.head } ).length === 1 } ) && filled( 3, false ) === true );
	fire( steps[0], 'click' );
	w.rest();
	size.value = '96';
	fire( size, 'change' );
	w.rest();

	// Sorted by the hand, the groups have no heading: the order is not the one of the kinds
	fire( poolShapes( w )[2], 'click' );
	w.rest();
	const head = findAll( poolIn( w ), function( n ) { return n.tagName === 'TH' } ).map( function( th ) { return findAll( th, function( n ) { return n.tagName === 'BUTTON' } )[0] } ).filter( function( one ) { return one !== undefined } )[0];

	fire( head, 'click' );
	w.rest();
	fire( poolShapes( w )[0], 'click' );
	w.rest();
	check( 'a directory that is sorted shows its groups with no heading of a kind', pool().table.state().sort !== null && pool().table.state().sort !== undefined && headsOf().length === 0 && groupsOf().length === 30 );
}

{
	// The window for the forms of one block takes nothing of what the hand chose in the window of the blocks, and leaves nothing in it
	const w = poolWorld();
	const reopen = function( options ) { w.h.admin['theme-lab'].pool.open( idOf( w, 'theme-lab-bar-import' ), function() {}, options ) };

	typeInto( poolSearch( w ), 'solo' );
	w.rest();
	shutPool( w );
	reopen( { scope : 'page', block : 'hero-a' } );
	check( 'a search typed in the window of the blocks does not stand in the window of the forms of a block: no search, and the forms of the key from its three sources', poolSearch( w ).value === '' && poolField( w, 'theme-lab-pool-source' ).value === '' && poolTiles( w ).length === 3 );
	typeInto( poolSearch( w ), 'zzz' );
	choose( poolField( w, 'theme-lab-pool-source' ), 'own|stock' );
	w.rest();
	shutPool( w );
	reopen( { scope : 'page' } );
	check( 'the window of the forms leaves its search and its source out of the window of the blocks: it is as the hand left it', poolSearch( w ).value === 'solo' && poolField( w, 'theme-lab-pool-source' ).value === '' && poolTiles( w ).join() === 'pool|pool|solo|' );
}

// The forms of the pool as the list of the server says them: the features a form needs that are off, and whether it loops over elements
const FILTER_POOL = function() {

	const data = POOL();
	const form = function( key, label, missing, loop ) { return { key : key, label : label, missing : missing, loop : loop } };
	const slider = { key : 'slider', name : 'Slider' };
	const gallery = { key : 'gallery', name : 'Gallery' };

	data.blocks[1].forms = [ form( '', 'Solo', [], false ), form( 'wide', 'Wide', [ slider, gallery ], false ) ];
	data.blocks[2].forms = [ form( '', 'Hero A', [], true ), form( 'wide', 'Wide', [], false ) ];
	data.blocks[3].forms = [ form( '', 'Top bar', [ slider ], true ) ];

	return data;
};

{
	// The head of a group: the description - a line of the text of block.json, none where there is none -, the count of the forms, the button that ticks them, the marks; and the forms the switches leave
	const data = FILTER_POOL();

	data.blocks[2].descriptions = { en_US : 'A band with a big title', de_DE : 'Ein Band mit grossem Titel' };

	const w = poolWorld( data );
	const fmt = w.h.ui.format;
	const about = function( source, key ) { return findAll( groupOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-group-about') !== -1 } ) };
	const count = function( source, key ) { return findAll( groupOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-group-count') !== -1 } ).map( function( n ) { return n.textContent } ).join() };

	check( 'a block that has a description shows it under its name, with the whole text as its title; a block that has none has no paragraph', about( 'own|stock', 'hero-a' ).length === 1 && about( 'own|stock', 'hero-a' )[0].textContent === 'A band with a big title' && about( 'own|stock', 'hero-a' )[0].title === 'A band with a big title'
		&& about( 'pool|pool', 'solo' ).length === 0 && about( 'own|stock', 'top-bar' ).length === 0 );
	check( 'a block of several forms counts them in its head, and a block of one form says nothing of its forms', count( 'own|stock', 'hero-a' ) === fmt( T('pool/forms'), 2 ) && count( 'own|stock', 'top-bar' ) === '' );

	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	check( 'where the switches leave some of its forms the count says how many of how many: one of two forms', count( 'pool|pool', 'solo' ) === fmt( T('pool/group/forms/of'), 1, 2 ) && count( 'own|stock', 'hero-a' ) === fmt( T('pool/forms'), 2 ) );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );

	const all = groupAllOf( w, 'own|stock', 'hero-a' );

	check( 'the button of a group says Select all, and says what it does to the forms of that block in its label', all.textContent.trim() === T('pool/forms/all') && all.getAttribute('aria-label') === fmt( T('pool/group/all/of'), 'Hero A' ) );
	fire( all, 'click' );
	check( '...it ticks the forms of its group alone - the form of another block stays -, and then offers to clear them', pickIn( w, 'own|stock', 'hero-a', '' ).checked === true && pickIn( w, 'own|stock', 'hero-a', 'wide' ).checked === true && pickIn( w, 'pool|pool', 'solo', '' ).checked === false
		&& importOf( w ).textContent.trim() === fmt( T('pool/take/many'), 2 ) && all.textContent.trim() === T('pool/group/none') && all.getAttribute('aria-label') === fmt( T('pool/group/none/of'), 'Hero A' ) );
	tickBox( pickIn( w, 'own|stock', 'hero-a', 'wide' ), false );
	check( '...a form that is let go of makes the button offer Select all, and a press ticks the form that is left', all.textContent.trim() === T('pool/forms/all') && ( fire( all, 'click' ), pickIn( w, 'own|stock', 'hero-a', 'wide' ).checked === true ) );
	fire( all, 'click' );
	check( '...a press on Clear selection of the group lets go of all its forms, and the bar counts none', pickIn( w, 'own|stock', 'hero-a', '' ).checked === false && pickIn( w, 'own|stock', 'hero-a', 'wide' ).checked === false && importOf( w ).textContent.trim() === T('pool/take') );

	// What the switches leave: the heading counts the forms that are left, and a group with fewer than two forms that can be imported has no Select all
	const classIn = function( node, name ) { return findAll( node, function( n ) { return String( n.className ).split(' ').indexOf( name ) !== -1 } ) };
	const headingOf = function( kind ) { return findAll( poolIn( w ), function( n ) { return n.dataset !== undefined && n.dataset.poolKind === kind && String( n.className ).split(' ').indexOf('theme-lab-pool-kind') !== -1 } )[0] };
	const kindText = function( kind, blocks, forms ) { return fmt( T('pool/kind/title'), T('blocks/category/'+ kind), fmt( T( blocks === 1 ? 'pool/kind/blocks/one' : 'pool/kind/blocks' ), blocks ), fmt( T( forms === 1 ? 'pool/forms/one' : 'pool/forms' ), forms ) ) };

	check( 'with no switch the heading of a kind counts every form of it: three blocks and four forms of Intro, and the group of two forms that can be imported has Select all where the group of two forms of which one needs a feature that is off has none', text( headingOf('intro') ) === kindText( 'intro', 3, 4 ) && text( headingOf('content') ) === kindText( 'content', 2, 3 ) && groupAllOf( w, 'own|stock', 'hero-a' ).hidden !== true && groupAllOf( w, 'pool|pool', 'solo' ).hidden === true );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	check( 'Compatible leaves one form of the group Solo: the heading of its kind counts the forms that are left - and the kind that has none has no heading', text( headingOf('content') ) === kindText( 'content', 1, 1 ) && headingOf('trust') === undefined && groupAllOf( w, 'pool|pool', 'solo' ) === undefined && groupAllOf( w, 'own|stock', 'hero-a' ).hidden !== true );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );

	// The tile of a form: the title is of a block with several forms, the mark Loop of a form that loops; the name of a group stands one level under the heading of its kind
	check( 'the tile of a block with one form has no title element, and the tile of a form of a block with two has one', classIn( tileOf( w, 'own|stock', 'top-bar' ), 'theme-lab-pool-title' ).length === 0 && classIn( tileOf( w, 'own|stock', 'hero-a', 'wide' ), 'theme-lab-pool-title' ).length === 1 );
	check( 'the mark Loop stands on the form that loops - once - and on no other', classIn( tileOf( w, 'own|stock', 'hero-a', '' ), 'theme-lab-pool-loop' ).map( function( n ) { return n.textContent } ).join() === T('pool/form/loop') && classIn( tileOf( w, 'own|stock', 'hero-a', 'wide' ), 'theme-lab-pool-loop' ).length === 0 && classIn( tileOf( w, 'own|stock', 'top-bar' ), 'theme-lab-pool-loop' ).length === 1 );
	check( 'the heading of a kind is a third-level heading and the name of a group is a fourth-level heading, which stands under it', findAll( headingOf('intro'), function( n ) { return n.tagName === 'H3' } ).length === 1 && classIn( groupOf( w, 'own|stock', 'hero-a' ), 'theme-lab-pool-group-name' )[0].tagName === 'H4' );
	check( 'a group spans its columns - and one column - under 40rem: every declaration of the stylesheet that reads the span of a group stands in a rule of media that has a lower bound of the width and in none outside, for the group and for its inner grid each', ( function() {

		const sheet = fs.readFileSync( path.join( featureDir, 'assets/admin.css' ), 'utf8' ).replace( /\/\*[\s\S]*?\*\//g, '' );
		const reads = [];
		const stack = [];
		let from = 0;

		// Each declaration that reads the variable, with the preludes of the rules around it
		for( let c = 0; c < sheet.length; c++ ) {

			const mark = sheet[c];

			if( mark !== '{' && mark !== '}' && mark !== ';' )
				continue;

			const piece = sheet.slice( from, c );

			if( mark !== '{' && /var\(\s*--theme-lab-pool-span/.test( piece ) === true )
				reads.push( stack.slice() );

			if( mark === '{' )
				stack.push( sheet.slice( from, c ).trim() );
			else if( mark === '}' )
				stack.pop();

			from = c + 1;
		}

		const bounded = function( rules ) { return rules.some( function( rule ) { return /^@media\b/.test( rule ) === true && /(?:min-width|(?:^|[\s(])width)\s*(?::|>=)/.test( rule.replace( /^@media/, '' ) ) === true } ) };
		const inner = function( rules ) { return rules.some( function( rule ) { return rule.indexOf('theme-lab-pool-forms') !== -1 } ) };

		return reads.every( bounded ) === true && reads.filter( inner ).length > 0 && reads.filter( function( rules ) { return inner( rules ) === false } ).length > 0;
	} )() );
}

{
	// The shapes of the tiles open with the groups of a page of 96 - the table has its own size, and what the hand chose in the tiles stays chosen - and the window of one place or one block has no heading
	const w = poolWorld();
	const sizeOf = function() { return findAll( poolIn( w ), function( n ) { return n.tagName === 'SELECT' && String( n.className ).split(' ').indexOf('nino-admin-table-size') !== -1 } )[0] };
	const heads = function() { return findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-kind') !== -1 } ).length };

	check( 'the tiles open with 96 on a page', sizeOf().value === '96' && heads() === 3 );
	fire( poolShapes( w )[2], 'click' );
	w.rest();
	check( '...the table has the size of the table, not 96, and no heading', sizeOf().value !== '96' && heads() === 0 );
	fire( poolShapes( w )[0], 'click' );
	w.rest();
	check( '...back in the tiles it is 96 once more, and the headings are back', sizeOf().value === '96' && heads() === 3 );
	sizeOf().value = '48';
	fire( sizeOf(), 'change' );
	w.rest();
	fire( poolShapes( w )[2], 'click' );
	w.rest();
	fire( poolShapes( w )[1], 'click' );
	w.rest();
	check( 'a size that the hand chose in the tiles is kept through the table and the other shape of the tiles', sizeOf().value === '48' );
	shutPool( w );

	// A window for the forms of one block: the groups have no heading, and the name of the block is the heading of its group
	w.h.router.set( 'theme-lab', [ 'blocks' ] );
	w.h.admin['theme-lab'].showCurrent();
	w.h.admin['theme-lab'].pool.open( idOf( w, 'theme-lab-bar-import' ), function() {}, { scope : 'page', block : 'hero-a' } );
	check( 'the window of one block has its groups and no heading of a kind', heads() === 0 && groupOf( w, 'own|stock', 'hero-a' ) !== undefined && findAll( groupOf( w, 'own|stock', 'hero-a' ), function( n ) { return n.tagName === 'H3' } ).length === 1 );
	shutPool( w );

	const place = placeWorld( 'footer' );

	check( 'the window of the footers has its groups and no heading of a kind', findAll( poolIn( place ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-kind') !== -1 } ).length === 0 && findAll( poolIn( place ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-group') !== -1 } ).length > 0 );
}

{
	// The chips over the directory: the categories - one is pressed - and, in a group of their own, the two switches Compatible and With loop
	// Rows: pool hero-a (intro), pool solo (content) and its form wide (content, needs Slider and Gallery), stock hero-a (intro, loops) and its form wide (intro), stock top-bar (trust, needs Slider, loops),
	// stock broken (content, the kernel does not read it), nino hero-a (intro)
	const w = poolWorld( FILTER_POOL() );
	const fmt = w.h.ui.format;
	const cats = function( all, intro, content, trust ) {
		return [ fmt( T('pool/category/all'), all ), fmt( T('pool/category/choice'), T('blocks/category/intro'), intro ), fmt( T('pool/category/choice'), T('blocks/category/content'), content ), fmt( T('pool/category/choice'), T('blocks/category/trust'), trust ) ];
	};
	const flip = function( key ) { fire( poolField( w, 'theme-lab-pool-'+ key ), 'click' ) };

	check( 'the line has two groups with a name each - the categories and the filters - and the filters are two chips, Compatible and With loop, none of them pressed', poolGroup( w, 'pool/category' ) !== undefined && poolGroup( w, 'pool/filter' ) !== undefined
		&& chipTexts( w, 'pool/filter' ).join() === [ T('pool/filter/takeable'), T('pool/filter/loop') ].join() && chipsPressed( w, 'pool/filter' ).length === 0 && T('pool/filter/takeable') !== T('pool/filter/loop') && T('pool/filter/takeable') !== '' );
	check( '...exactly one category is pressed, all of them, and it counts every form', chipTexts( w, 'pool/category' ).join() === cats( 8, 4, 3, 1 ).join() && chipsPressed( w, 'pool/category' ).join() === cats( 8, 4, 3, 1 )[0] && poolTiles( w ).length === 8 );

	pressCategory( w, 'intro' );
	check( 'a press on a category presses it and lets go of the one that was pressed: the tiles are the forms of that category', chipsPressed( w, 'pool/category' ).join() === cats( 8, 4, 3, 1 )[1] && poolTiles( w ).length === 4 && poolTiles( w ).every( function( id ) { return id.split('|')[2] === 'hero-a' } ) );
	pressCategory( w, 'intro' );
	check( 'a press on the category that is pressed leaves it pressed and changes nothing', chipsPressed( w, 'pool/category' ).join() === cats( 8, 4, 3, 1 )[1] && poolTiles( w ).length === 4 && categoryChip( w, 'intro' ).getAttribute('aria-pressed') === 'true' );
	pressCategory( w, '' );

	flip( 'takeable' );
	check( 'Compatible leaves the forms that can be imported: none that needs a feature, none of a block the kernel does not read', poolTiles( w ).join() === [ 'own|stock|hero-a|', 'own|stock|hero-a|wide', 'pool|pool|hero-a|', 'pool|pool|solo|', 'shipped|nino|hero-a|' ].join() && chipsPressed( w, 'pool/filter' ).join() === T('pool/filter/takeable') );
	check( '...the counts of the categories are those of the forms it leaves, and a category with none stays, with 0, and can be pressed', chipTexts( w, 'pool/category' ).join() === cats( 5, 4, 1, 0 ).join() );
	pressCategory( w, 'trust' );
	check( '...a category that nothing is left of shows the sentence of the directory, and the chips stay', poolTiles( w ).length === 0 && text( poolIn( w ) ).indexOf( T('pool/nomatch') ) !== -1 && chipsPressed( w, 'pool/category' ).join() === cats( 5, 4, 1, 0 )[3] );
	pressCategory( w, '' );
	flip( 'takeable' );
	check( 'a second press turns the switch off: every form is back', poolTiles( w ).length === 8 && chipsPressed( w, 'pool/filter' ).length === 0 && chipTexts( w, 'pool/category' ).join() === cats( 8, 4, 3, 1 ).join() );

	flip( 'loop' );
	check( 'With loop leaves the forms that loop over elements, and the counts follow', poolTiles( w ).join() === [ 'own|stock|hero-a|', 'own|stock|top-bar|' ].join() && chipTexts( w, 'pool/category' ).join() === cats( 2, 1, 0, 1 ).join() && chipsPressed( w, 'pool/filter' ).join() === T('pool/filter/loop') );
	flip( 'takeable' );
	check( 'both switches narrow together: a form that loops and can be imported', poolTiles( w ).join() === 'own|stock|hero-a|' && chipTexts( w, 'pool/category' ).join() === cats( 1, 1, 0, 0 ).join() );
	flip( 'loop' );
	flip( 'takeable' );

	typeInto( poolSearch( w ), 'wide' );
	w.rest();
	check( 'the counts of the categories are not those of the search; the blocks that have a form the search finds are shown with all their forms', poolTiles( w ).join() === [ 'own|stock|hero-a|', 'own|stock|hero-a|wide', 'pool|pool|solo|', 'pool|pool|solo|wide' ].join() && chipTexts( w, 'pool/category' ).join() === cats( 8, 4, 3, 1 ).join() );
	typeInto( poolSearch( w ), '' );
	w.rest();
	choose( poolField( w, 'theme-lab-pool-source' ), 'own|stock' );
	w.rest();
	flip( 'takeable' );
	check( 'the counts are those of the source and of the switches: one source with Compatible', chipTexts( w, 'pool/category' ).join() === cats( 2, 2, 0, 0 ).join() && poolTiles( w ).join() === [ 'own|stock|hero-a|', 'own|stock|hero-a|wide' ].join() );
	choose( poolField( w, 'theme-lab-pool-source' ), '' );
	w.rest();
	flip( 'takeable' );
	check( 'the counts are those of all the sources with the switch turned off and the source left', chipTexts( w, 'pool/category' ).join() === cats( 8, 4, 3, 1 ).join() && poolTiles( w ).length === 8 );
}

{
	// Compatible also leaves out a block that a picture refused, but takes no tile away under the hand: the form is gone with the next choice of a filter
	const w = poolWorld( FILTER_POOL() );
	const pictureOf = function( source, key, form ) { return findAll( tileOf( w, source, key, form ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };

	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	w.see( [ pictureOf( 'pool|pool', 'hero-a', '' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, { state : 'refused', reason : 'the block names no place' } );
	check( 'a picture that refuses a form while Compatible is on leaves its tile where it is, grey', tileOf( w, 'pool|pool', 'hero-a', '' ) !== undefined && String( tileOf( w, 'pool|pool', 'hero-a', '' ).className ).indexOf('theme-lab-pool-tile--off') !== -1 );
	pressCategory( w, 'intro' );
	check( '...and the next choice of a chip leaves it out', tileOf( w, 'pool|pool', 'hero-a', '' ) === undefined && poolTiles( w ).join() === [ 'own|stock|hero-a|', 'own|stock|hero-a|wide', 'shipped|nino|hero-a|' ].join() );
}

{
	// A form that needs a feature that is off is grey as it is drawn, says which, and its picture is never asked for
	const w = poolWorld( FILTER_POOL() );
	const fmt = w.h.ui.format;
	const pictureOf = function( source, key, form ) { return findAll( tileOf( w, source, key, form ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };
	const off = tileOf( w, 'pool|pool', 'solo', 'wide' );

	check( 'the tile of a form that needs features is grey in its first drawing, with its sentence and the names of the features in it, and has no box and no button over the picture', String( off.className ).split(' ').indexOf('theme-lab-pool-tile--off') !== -1
		&& text( pictureOf( 'pool|pool', 'solo', 'wide' ) ).indexOf( fmt( T('pool/tile/needs'), 'Slider, Gallery' ) ) !== -1 && pickIn( w, 'pool|pool', 'solo', 'wide' ) === undefined && quietIn( off ) === undefined );
	check( '...the sentence takes the names - it is not the sentence of a form that says nothing - and the tiles of the other forms are not grey', T('pool/tile/needs').indexOf('%s') !== -1 && T('pool/tile/needs') !== T('pool/tile/off')
		&& String( tileOf( w, 'pool|pool', 'solo', '' ).className ).indexOf('theme-lab-pool-tile--off') === -1 && pickIn( w, 'pool|pool', 'solo', '' ) !== undefined );
	check( '...its picture is not looked at, the pictures of the others are', w.looked.indexOf( pictureOf( 'pool|pool', 'solo', 'wide' ) ) === -1 && w.looked.indexOf( pictureOf( 'pool|pool', 'solo', '' ) ) !== -1 );

	w.see( Array.from( w.looked ) );
	check( 'the pictures that are seen are asked for, and none of the forms that need features', w.requests.filter( function( r ) { return r.action === 'theme-lab/pool-tile' } ).length > 0
		&& w.requests.every( function( r ) { return r.action !== 'theme-lab/pool-tile' || ( r.payload.block !== 'top-bar' && ( r.payload.block !== 'solo' || r.payload.variant !== 'wide' ) ) } ) );
	check( '...a form that needs a feature has no box to tick, and the bar does not count it', pickIn( w, 'own|stock', 'top-bar', '' ) === undefined && importOf( w ).textContent.trim() === T('pool/take') );
}

{
	// The table says it too, from the first drawing: nothing was asked of a picture before
	const w = poolWorld( FILTER_POOL() );
	const fmt = w.h.ui.format;

	fire( poolShapes( w )[2], 'click' );
	w.rest();

	const row = function( source, key, form ) { return findAll( poolIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === source+ '|'+ key+ '|'+ form } )[0] };

	check( 'a row of the table of a form that needs features says which, with no picture asked for', text( row( 'pool|pool', 'solo', 'wide' ) ).indexOf( fmt( T('pool/tile/needs'), 'Slider, Gallery' ) ) !== -1 && text( row( 'own|stock', 'top-bar', '' ) ).indexOf( fmt( T('pool/tile/needs'), 'Slider' ) ) !== -1
		&& text( row( 'pool|pool', 'solo', '' ) ).indexOf( T('pool/tile/needs').split('%s')[0] ) === -1 && none( w, 'theme-lab/pool-tile' ) );
}

{
	// What is ticked stays ticked where a switch or a chip hides it, and counts
	const w = poolWorld( FILTER_POOL() );
	const fmt = w.h.ui.format;
	const ticked = function() { return importOf( w ).textContent.trim() };

	w.h.ui.say = function() {};
	tickBox( pickIn( w, 'own|stock', 'hero-a', 'wide' ) );
	tickBox( pickIn( w, 'pool|pool', 'hero-a', '' ) );
	fire( poolField( w, 'theme-lab-pool-loop' ), 'click' );
	check( 'With loop hides the forms that are ticked: the count stays two', tileOf( w, 'own|stock', 'hero-a', 'wide' ) === undefined && tileOf( w, 'pool|pool', 'hero-a', '' ) === undefined && ticked() === fmt( T('pool/take/many'), 2 ) );
	pressCategory( w, 'trust' );
	check( '...and a category that has none of them leaves them in the count too', ticked() === fmt( T('pool/take/many'), 2 ) );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	check( '...and Compatible as well', ticked() === fmt( T('pool/take/many'), 2 ) );
	fire( poolField( w, 'theme-lab-pool-loop' ), 'click' );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	pressCategory( w, '' );
	check( 'the boxes are ticked when the forms are back', pickIn( w, 'own|stock', 'hero-a', 'wide' ).checked === true && pickIn( w, 'pool|pool', 'hero-a', '' ).checked === true && ticked() === fmt( T('pool/take/many'), 2 ) );

	// Import takes the forms that are ticked while the chips hide them
	fire( poolField( w, 'theme-lab-pool-loop' ), 'click' );
	pressCategory( w, 'trust' );
	w.requests.length = 0;
	importOf( w ).click();
	check( 'Import takes the forms that are ticked where the chips hide them: the first block is sent with its form', w.requests.length === 1 && w.requests[0].action === 'theme-lab/pool-take' && w.requests[0].payload.kind === 'pool' && w.requests[0].payload.block === 'hero-a' && JSON.stringify( w.requests[0].payload.forms ) === JSON.stringify( [ '' ] ) );
}

{
	// The bar beside the directory: the categories one under the other with "All" first, the name and the number of the forms apart, the group named, the switches set apart under a heading of their own
	const data = FILTER_POOL();
	const w = poolWorld( data );
	const fmt = w.h.ui.format;
	// The forms of the blocks of the pages in a category, 'every' for all of them, that a rule leaves: the counts come from the rows of the fixture
	const forms = function( category, rule ) { return data.blocks.filter( function( block ) { return block.side === 'page' && ( category === '' || block.category === category ) } ).reduce( function( sum, block ) { return sum + block.forms.filter( rule ).length }, 0 ) };
	const every = function() { return true };
	const looped = function( form ) { return form.loop === true };
	const area = poolIn( w );
	const kindsOf = function() { return poolChips( w, 'pool/category' ) };
	const bar = findAll( area, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-chips--side') !== -1 } )[0];

	check( 'the categories stand in a bar of their own, a group named by the word of the category, and the bar is the first thing of the window before the directory', bar !== undefined && poolGroup( w, 'pool/category' ).parentNode === bar && placeIn( area, bar ) < placeIn( area, poolSearch( w ) ) );
	check( '...All is the first chip, then the categories of the lab in its order; they are the buttons the window had: the ids are the same', kindsOf()[0] === categoryChip( w, '' ) && kindsOf().map( function( n ) { return n.id } ).join() === [ 'all', 'intro', 'content', 'trust' ].map( function( key ) { return 'theme-lab-pool-category-'+ key } ).join() );
	check( '...each draws its name and, apart from it, the number of its forms: All counts every form, a category its own', kindsOf().map( function( n ) { return chipPart( n, 'name' ) } ).join() === [ T('pool/category/every'), T('blocks/category/intro'), T('blocks/category/content'), T('blocks/category/trust') ].join()
		&& kindsOf().map( function( n ) { return chipPart( n, 'count' ) } ).join() === [ '', 'intro', 'content', 'trust' ].map( function( key ) { return String( forms( key, every ) ) } ).join() );
	check( '...and says both as its name for a reader - the text the select of a category had - while the chip that is pressed is one', kindsOf().map( chipName ).join() === [ fmt( T('pool/category/all'), forms( '', every ) ), fmt( T('pool/category/choice'), T('blocks/category/intro'), forms( 'intro', every ) ), fmt( T('pool/category/choice'), T('blocks/category/content'), forms( 'content', every ) ), fmt( T('pool/category/choice'), T('blocks/category/trust'), forms( 'trust', every ) ) ].join()
		&& chipsPressed( w, 'pool/category' ).length === 1 && categoryChip( w, '' ).getAttribute('aria-pressed') === 'true' );
	check( 'the switches are a group of their own under the categories, with their heading - which the group is named by for a reader, so that the heading is hidden from it - and they are the two buttons the window had', poolChips( w, 'pool/filter' ).map( function( n ) { return n.id } ).join() === 'theme-lab-pool-takeable,theme-lab-pool-loop'
		&& placeIn( area, poolGroup( w, 'pool/filter' ) ) > placeIn( area, poolGroup( w, 'pool/category' ) ) && findAll( bar, function( n ) { return n.tagName === 'P' && n.getAttribute('aria-hidden') === 'true' && n.textContent === T('pool/filter') } ).length === 1 );

	// A category that the switches leave with no form stays in the bar, with 0, and waits: the others work, and the one that is pressed is still pressed
	fire( poolField( w, 'theme-lab-pool-loop' ), 'click' );
	check( 'a category that has no form under the switches stays in its place with 0 and waits; the categories that have forms do not', kindsOf().map( function( n ) { return chipPart( n, 'count' ) } ).join() === [ '', 'intro', 'content', 'trust' ].map( function( key ) { return String( forms( key, looped ) ) } ).join() && forms( 'content', looped ) === 0 && categoryChip( w, 'content' ).disabled === true
		&& [ '', 'intro', 'trust' ].every( function( value ) { return categoryChip( w, value ).disabled === false } ) && categoryChip( w, 'content' ).getAttribute('aria-label') === fmt( T('pool/category/choice'), T('blocks/category/content'), 0 ) );
	fire( categoryChip( w, 'trust' ), 'click' );
	check( '...a category is always chosen: a press on the one that is chosen leaves it chosen, and the counts follow the switch that is turned off', chipsPressed( w, 'pool/category' ).length === 1 && ( fire( categoryChip( w, 'trust' ), 'click' ), chipsPressed( w, 'pool/category' ).length === 1 && categoryChip( w, 'trust' ).getAttribute('aria-pressed') === 'true' )
		&& ( fire( poolField( w, 'theme-lab-pool-loop' ), 'click' ), categoryChip( w, 'content' ).disabled === false && chipPart( categoryChip( w, 'content' ), 'count' ) === String( forms( 'content', every ) ) ) );

	pressCategory( w, '' );
	// The order of the Tab key: the bar, the search, the source, the shapes, then for each group the buttons of its head and its boxes, and the row of the window last
	const first = groupOf( w, 'own|stock', 'hero-a' );
	const order = [ categoryChip( w, '' ), poolField( w, 'theme-lab-pool-takeable' ), poolSearch( w ), poolField( w, 'theme-lab-pool-source' ), poolShapes( w )[0], groupAllOf( w, 'own|stock', 'hero-a' ), pickIn( w, 'own|stock', 'hero-a', '' ), pickIn( w, 'own|stock', 'hero-a', 'wide' ), importOf( w ) ];

	check( 'the order of the Tab key is the bar, the search, the source, the shapes, the head of the first group, its boxes, and the row of the window', order.every( function( node, at ) { return node !== undefined && ( at === 0 || placeIn( lightbox( w ), node ) > placeIn( lightbox( w ), order[at - 1] ) ) } ) && first !== undefined );
}

{
	// The bar stands beside the directory from 40rem only: every rule of the stylesheet for the two classes that the script sets for it is inside a media rule that has a lower bound of the width, so that below it the bar is the line it was; and there is such a rule for each
	const sheet = fs.readFileSync( path.join( featureDir, 'assets/admin.css' ), 'utf8' ).replace( /\/\*[\s\S]*?\*\//g, '' );
	const rules = [];
	const stack = [];
	let from = 0;

	for( let c = 0; c < sheet.length; c++ ) {

		if( sheet[c] === '{' ) {
			rules.push( { prelude : sheet.slice( from, c ).trim(), outer : stack.slice() } );
			stack.push( sheet.slice( from, c ).trim() );
			from = c + 1;
		} else if( sheet[c] === '}' ) {
			stack.pop();
			from = c + 1;
		} else if( sheet[c] === ';' )
			from = c + 1;
	}

	const sideRules = function( name ) { return rules.filter( function( rule ) { return rule.prelude.indexOf( name ) !== -1 } ) };
	const wide = function( rule ) { return rule.outer.filter( function( one ) { return /^@layer\b/.test( one ) === false } ).length === 1 && /^@media\b/.test( rule.outer.filter( function( one ) { return /^@layer\b/.test( one ) === false } )[0] ) === true && /(?:min-width|(?:^|[\s(])width)\s*(?::|>=)/.test( rule.outer.filter( function( one ) { return /^@layer\b/.test( one ) === false } )[0].replace( /^@media/, '' ) ) };

	check( 'the rules for the bar and for its layout exist, and every one of them stands in a media rule that has a lower bound of the width and none stands outside one', [ 'theme-lab-pool-chips--side', 'theme-lab-pool-layout--side' ].every( function( name ) { return sideRules( name ).length > 0 && sideRules( name ).every( wide ) } ) );
}

{
	// A header, a footer and the forms of one block have no bar and no side layout: there is no kind to choose, and the switches stay in a line over the directory
	const side = function( w ) { return findAll( lightbox( w ), function( n ) { return String( n.className ).split(' ').some( function( one ) { return one === 'theme-lab-pool-chips--side' || one === 'theme-lab-pool-layout--side' } ) } ).length };
	const place = placeWorld( 'footer' );
	const only = poolWorld( FILTER_POOL() );

	only.h.admin['theme-lab'].pool.close();
	only.h.admin['theme-lab'].pool.open( idOf( only, 'theme-lab-bar-import' ), function() {}, { scope : 'page', block : 'hero-a' } );
	check( 'a window for a place has no bar of categories and no layout for one, and its switches are there', side( place ) === 0 && poolGroup( place, 'pool/filter' ) !== undefined );
	check( '...nor has the window for the forms of one block', side( only ) === 0 && poolGroup( only, 'pool/filter' ) !== undefined && poolGroup( only, 'pool/category' ) === undefined );
	check( '...and the blocks of the pages have both', side( poolWorld( FILTER_POOL() ) ) === 2 );
}

{
	// The selection is in the row of the window: Close at the left and not the main answer, then Clear selection, Download pool, and at the far right Import, the main answer, with the number of the forms in its label
	const w = poolWorld( FILTER_POOL() );
	const fmt = w.h.ui.format;
	const names = function() { return footButtons( lightbox( w ) ).map( function( n ) { return n.textContent.trim() } ) };
	const back = function() { return footButtons( lightbox( w ) ).filter( function( n ) { return n.hasAttribute('data-back') } ) };

	check( 'the row holds Close, Clear selection, Download pool and Import, in that order, and nothing is drawn over the tiles that says how many are ticked', names().join() === [ w.h.Nino.content.getText('/_admin/common/label/close'), T('pool/forms/clear'), T('pool/download'), T('pool/take') ].join()
		&& findAll( poolIn( w ), function( n ) { return n.id === 'theme-lab-pool-import' || n.id === 'theme-lab-pool-clear' || String( n.className ).split(' ').indexOf('theme-lab-pool-picked-bar') !== -1 } ).length === 0 );
	check( '...Close is the one that goes back and is not the main answer; Import is the only main answer and the last button; the other two are quiet', back().length === 1 && back()[0] === footButtons( lightbox( w ) )[0] && !isPrimary( back()[0] ) && footButtons( lightbox( w ) ).filter( isPrimary ).length === 1 && isPrimary( importOf( w ) ) && footButtons( lightbox( w ) )[3] === importOf( w ) );
	check( 'with nothing ticked Import is called by its plain word and Clear selection waits, like Import', importOf( w ).textContent.trim() === T('pool/take') && importOf( w ).disabled === true && clearOf( w ).disabled === true );

	tickBox( pickIn( w, 'own|stock', 'hero-a', '' ) );
	check( 'one form ticked: the label says one form, the two buttons work', importOf( w ).textContent.trim() === T('pool/take/one') && importOf( w ).disabled === false && clearOf( w ).disabled === false );
	tickBox( pickIn( w, 'own|stock', 'hero-a', 'wide' ) );
	tickBox( pickIn( w, 'pool|pool', 'hero-a', '' ) );
	check( '...three forms: the label counts them', importOf( w ).textContent.trim() === fmt( T('pool/take/many'), 3 ) );
	check( '...the three labels are different words, so that a count that is wrong shows', new Set( [ T('pool/take'), T('pool/take/one'), fmt( T('pool/take/many'), 3 ) ] ).size === 3 && [ 'pool/take/one', 'pool/take/many' ].every( function( key ) { return T( key ) !== '' } ) );

	clearOf( w ).focus();
	fire( clearOf( w ), 'click' );
	check( 'Clear selection gives the choice up and the window stays open: the boxes are empty, both buttons wait, Import is called by its plain word, and the focus is on the search', lightbox( w ) !== undefined && lightbox( w ).open === true && pickIn( w, 'own|stock', 'hero-a', '' ).checked === false && pickIn( w, 'pool|pool', 'hero-a', '' ).checked === false
		&& importOf( w ).disabled === true && clearOf( w ).disabled === true && importOf( w ).textContent.trim() === T('pool/take') && w.h.doc.activeElement === poolSearch( w ) );
}

{
	// The category and the switches are kept for each kind of call, as the source and the search are; a window for the forms of one block starts with the switches off and keeps nothing
	const w = poolWorld( FILTER_POOL() );
	const reopen = function( options ) { w.h.admin['theme-lab'].pool.open( idOf( w, 'theme-lab-bar-import' ), function() {}, options ) };

	pressCategory( w, 'intro' );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	shutPool( w );
	reopen( { scope : 'page' } );
	check( 'the category and the switch are there when the window is opened next', chipsPressed( w, 'pool/category' ).length === 1 && categoryChip( w, 'intro' ).getAttribute('aria-pressed') === 'true' && chipsPressed( w, 'pool/filter' ).join() === T('pool/filter/takeable')
		&& poolTiles( w ).join() === [ 'own|stock|hero-a|', 'own|stock|hero-a|wide', 'pool|pool|hero-a|', 'shipped|nino|hero-a|' ].join() );
	shutPool( w );
	reopen( { scope : 'page', block : 'hero-a' } );
	check( 'the window for the forms of a block starts with the switches off, and has no categories', chipsPressed( w, 'pool/filter' ).length === 0 && poolGroup( w, 'pool/category' ) === undefined );
	fire( poolField( w, 'theme-lab-pool-loop' ), 'click' );
	shutPool( w );
	reopen( { scope : 'page' } );
	check( '...and takes nothing into the window of the blocks and leaves nothing in it', chipsPressed( w, 'pool/filter' ).join() === T('pool/filter/takeable') && categoryChip( w, 'intro' ).getAttribute('aria-pressed') === 'true' );
	shutPool( w );
	reopen( { scope : 'footer' } );
	check( 'the window of another kind of call has its own, and the switches that work there are the same two', chipsPressed( w, 'pool/filter' ).length === 0 && poolGroup( w, 'pool/filter' ) !== undefined && poolGroup( w, 'pool/category' ) === undefined );
}

{
	// A header and a footer: no categories, the switches there and at work
	const data = PLACE_POOL();
	const head = data.blocks.find( function( block ) { return block.side === 'header' && block.key === 'head-line' } );

	head.forms = head.forms.map( function( one, at ) { return Object.assign( one, at === 0 ? { missing : [ { key : 'slider', name : 'Slider' } ], loop : false } : { missing : [], loop : true } ) } );

	const w = placeWorld( 'header', data );
	const before = poolTiles( w ).length;

	check( 'in the window of the headers there are the switches and no categories', poolGroup( w, 'pool/filter' ) !== undefined && poolGroup( w, 'pool/category' ) === undefined && before === 3 );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	check( '...Compatible leaves out the form that needs a feature', poolTiles( w ).length === before - 1 && tileOf( w, 'pool|pool', 'head-line', '' ) === undefined );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	fire( poolField( w, 'theme-lab-pool-loop' ), 'click' );
	check( '...and With loop the forms that loop', poolTiles( w ).join() === 'pool|pool|head-line|lite' );
}

{
	// A choice of a chip is a new set of rows: it starts on the first page, and a press on the category that is pressed changes nothing - not the page either. Sixty forms: fifty of one category, ten of the other
	const data = { sources : [ { kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 60, more : 0, failed : false } ], blocks : [] };

	for( let i = 0; i < 60; i++ )
		data.blocks.push( { source : { kind : 'pool', key : 'pool' }, own : false, key : 'b-'+ ( i < 10 ? '0' : '' )+ i, names : { en_US : 'B '+ i }, category : i < 50 ? 'intro' : 'content', side : 'page', variants : 0, reason : '', forms : [ { key : '', label : 'B '+ i, missing : [], loop : false } ] } );

	const w = sizeIn( poolWorld( data ), 24 );
	const step = function( at ) { fire( findAll( poolIn( w ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-table-step') !== -1 } )[at], 'click' ); w.rest() };
	const first = function() { return poolTiles( w )[0] };

	step( 1 );
	step( 1 );
	const third = poolTiles( w ).join();

	check( 'the third page of sixty forms has the last twelve', poolTiles( w ).length === 12 );
	pressCategory( w, '' );
	check( 'a press on the category that is pressed leaves the page too', poolTiles( w ).join() === third );
	pressCategory( w, 'intro' );
	check( 'a new category starts on the first page, though the page it was on exists in the new rows', poolTiles( w ).length === 24 && first() === 'pool|pool|b-00|' );
	step( 1 );
	step( 1 );
	fire( poolField( w, 'theme-lab-pool-takeable' ), 'click' );
	check( 'a switch starts on the first page as well', poolTiles( w ).length === 24 && first() === 'pool|pool|b-00|' );
	check( 'the blocks window has the chips and no select of the category beside them; the directory has none of its own', poolField( w, 'theme-lab-pool-category' ) === undefined && poolGroup( w, 'pool/category' ) !== undefined );
}

{
	// A category that the source that is chosen has none of is not kept: All is pressed and the rows are those of the source
	const w = poolWorld( FILTER_POOL() );

	pressCategory( w, 'trust' );
	check( 'a category of one source is chosen: its form is the only one', poolTiles( w ).join() === 'own|stock|top-bar|' );
	choose( poolField( w, 'theme-lab-pool-source' ), 'pool|pool' );
	w.rest();
	check( '...the source that has none of it: the category is gone from the line, All is pressed and the rows are the source\'s', categoryChip( w, 'trust' ) === undefined && chipsPressed( w, 'pool/category' ).length === 1 && categoryChip( w, '' ).getAttribute('aria-pressed') === 'true'
		&& poolTiles( w ).join() === [ 'pool|pool|hero-a|', 'pool|pool|solo|', 'pool|pool|solo|wide' ].join() );
}

{
	// The list is read anew while forms are ticked: a form that is not in the answer any more is not counted and not sent, and is not ticked when it is back
	const w = poolWorld();

	w.h.ui.say = function() {};
	tickBox( pickIn( w, 'pool|pool', 'hero-a' ) );
	tickBox( pickIn( w, 'own|stock', 'hero-a' ) );
	check( 'two forms are ticked', importOf( w ).textContent.trim() === w.h.ui.format( T('pool/take/many'), 2 ) );

	const gone = POOL();

	gone.blocks = gone.blocks.filter( function( one ) { return one.source.key !== 'stock' } );
	w.h.admin['theme-lab'].pool.stale();
	w.reply( 'theme-lab/pool-list', 200, copy( gone ) );
	w.rest();
	check( 'a form that the new answer has not is not counted: the bar counts the one that is left', importOf( w ).textContent.trim() === T('pool/take/one') && pickIn( w, 'pool|pool', 'hero-a' ).checked === true );
	w.requests.length = 0;
	importOf( w ).click();
	check( '...and is not sent: one request, of the pool', w.requests.length === 1 && w.requests[0].payload.kind === 'pool' );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { taken : { block : 'hero-a', as : 'hero-a', source : { key : 'pool', name : 'Block pool', version : '1.0.0' } } } ) );
	check( '...nothing else follows', w.requests.length === 0 );

	// It is back in a later answer: it is not ticked
	w.h.admin['theme-lab'].pool.stale();
	w.reply( 'theme-lab/pool-list', 200, copy( POOL() ) );
	w.rest();
	check( 'a form that was ticked, left the answer and is back is not ticked', pickIn( w, 'own|stock', 'hero-a' ).checked === false && importOf( w ).textContent.trim() === T('pool/take') );
}

{
	// The column of the boxes has a value in every row: a cell that has none is empty, and the table shows no empty cell of a card in a narrow window - the box would be gone
	const w = poolWorld();

	fire( poolShapes( w )[2], 'click' );
	w.rest();

	const cell = pickIn( w, 'pool|pool', 'hero-a' ).parentNode.parentNode;

	check( 'the cell of the box in the table is no empty cell', cell.tagName === 'TD' && cell.classList.contains('is-empty') === false );
}

{
	// A block of the pool that brings no look it names: the block says that it uses the standard look; the window stays open, shows no step, and the lab is not read anew
	const w = poolWorld();
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	const pictureOf = function( source, key ) { return findAll( tileOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };

	w.see( [ pictureOf( 'pool|pool', 'hero-a' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER('tok-p') );
	w.requests.length = 0;
	ready( w, 'pool|pool', 'hero-a' ).click();

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/pool-take' } );

	check( 'a block of the pool is sent with the kind and the key of the pool', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', kind : 'pool', key : 'pool', block : 'hero-a', forms : [ '' ] } ) );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { taken : { block : 'hero-a', as : 'hero-a', source : { key : 'pool', name : 'Block pool', version : '1.0.0' } }, looks : [ BAND_OFFER[1] ] } ) );
	check( 'the answer is said with the pool as its source, then a hint that the block uses the standard look where the working theme lacks a look; no step, nothing is fetched, the lab is not read anew',
		told[0] === w.h.ui.format( T('take/block/taken'), 'hero-a', 'Block pool' )+ ' '+ w.h.ui.format( T('take/block/forms'), 'Hero A of the pool' ) && told[1] === T('pool/looks') && stepIn( w ) === undefined && none( w, 'theme-lab/take' ) && listed( w ) === 0 && bodyOf( w ).hidden === false );
	check( '...and the hint is in the line of the window, and the focus is on the group of the block that was imported', text( lineOf( w ) ).indexOf( T('pool/looks') ) !== -1 && w.h.doc.activeElement === groupOf( w, 'pool|pool', 'hero-a' ) );

	// The copy may have given the working theme a look the pictures are drawn in: a picture that was made is asked for anew after an import, with the token it had
	w.requests.length = 0;
	w.see( [ pictureOf( 'pool|pool', 'hero-a' ) ] );
	check( '...and the pictures are asked for anew after an import, under the token they have: the draft of the stylesheet of before is not the picture of the stylesheet that is there', w.requests.length === 1 && w.requests[0].action === 'theme-lab/pool-tile' && w.requests[0].payload.token === 'tok-p' );
}

{
	// A block of the pool that brings looks: the step lists them with a tick, those its templates use are ticked, the one the theme has is shown and not to be ticked; only the ticked ones are imported, with the kind pool and the block
	const w = poolWorld();
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };

	const pictureOf = function( source, key ) { return findAll( tileOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };
	const POOL_LOOKS = [
		{ component : 'header-nav', look : 'fade', group : 'header', label : 'Fade', fetch : true, named : false, have : false },
		{ component : 'header-wrap', look : 'bar', group : 'header', label : 'Bar', fetch : false, named : true, have : true },
		{ component : 'header-wrap', look : 'line', group : 'header', label : 'Line', fetch : true, named : true, have : false },
		{ component : 'header-wrap', look : 'ghost', group : '', label : '', fetch : false, named : true, have : false },
	];

	w.see( [ pictureOf( 'pool|pool', 'hero-a' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, TILE_ANSWER('tok-q') );
	w.requests.length = 0;
	ready( w, 'pool|pool', 'hero-a' ).click();
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { taken : { block : 'hero-a', as : 'hero-a', source : { key : 'pool', name : 'Block pool', version : '1.1.0' } }, looks : POOL_LOOKS } ) );

	const offer = stepIn( w );
	const boxes = offer === undefined ? [] : findAll( offer, function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' } );
	const state = function( box ) { return box.checked === true ? 'on' : ( box.disabled === true ? 'locked' : 'off' ) };

	check( 'the looks a block of the pool brings are offered in a list to tick: every look it brings, the one its templates use is ticked, the one that is not used is not, and the one the working theme has is shown and cannot be ticked',
		offer !== undefined && text( offer ).indexOf( w.h.ui.format( T('pool/take/looks/message'), 'hero-a' ) ) !== -1 && boxes.map( state ).join() === 'off,on,locked' && text( offer ).indexOf( 'header-nav.fade' ) !== -1 && text( offer ).indexOf( T('pool/take/looks/state/have') ) !== -1 );
	check( '...the notes say which look the theme has already, and which look the block uses and does not bring', text( offer ).indexOf( w.h.ui.format( T('pool/take/looks/have'), 'header-wrap.bar' ) ) !== -1 && text( offer ).indexOf( w.h.ui.format( T('pool/take/looks/standard'), 'header-wrap.ghost' ) ) !== -1 && none( w, 'theme-lab/take' ) );

	w.requests.length = 0;
	w.press( T('take/looks/submit') );

	const pooled = w.requests.filter( function( r ) { return r.action === 'theme-lab/take' } );

	check( 'only the ticked look is imported, with the kind pool, the key and the block it comes from, on the stamp the answer of the import gave', pooled.length === 1
		&& JSON.stringify( pooled[0].payload ) === JSON.stringify( { stamp : 'stamp-2', kind : 'pool', key : 'pool', group : 'header', component : 'header-wrap', look : 'line', hard : false, maintenance : false, how : '', block : 'hero-a' } ) );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-3', hard : false, taken : { group : 'header', component : 'header-wrap', look : 'line', source : { key : 'pool', name : 'Block pool', version : '1.1.0' } } } );
	check( '...and the step is gone, the window is open and the lab is not read anew', stepIn( w ) === undefined && lightbox( w ) !== undefined && listed( w ) === 0 && bodyOf( w ).hidden === false );
}

{
	// A part holds at most eight looks of a component: the step ticks only as many as fit, says how many are free, and does not import more than fit
	const w = poolWorld();

	w.h.ui.say = function() {};

	const pictureOf = function( source, key ) { return findAll( tileOf( w, source, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };
	const entry = function( look ) { return { component : 'header-wrap', look : look, group : 'header', label : look, fetch : true, named : true, have : false, room : 2, limit : 8 } };

	w.see( [ pictureOf( 'pool|pool', 'hero-a' ) ] );
	w.reply( 'theme-lab/pool-tile', 200, Object.assign( TILE_ANSWER('tok-r'), { cut : true } ) );
	check( 'a tile whose block has looks left off for want of room says so in its picture, and keeps its box', text( tileOf( w, 'pool|pool', 'hero-a' ) ).indexOf( T('pool/tile/cut') ) !== -1 && pickIn( w, 'pool|pool', 'hero-a' ) !== undefined );
	w.requests.length = 0;
	ready( w, 'pool|pool', 'hero-a' ).click();
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { taken : { block : 'hero-a', as : 'hero-a', source : { key : 'pool', name : 'Block pool', version : '1.1.0' } }, looks : [ entry( 'a' ), entry( 'b' ), entry( 'c' ) ] } ) );

	const offer = stepIn( w );
	const boxes = offer === undefined ? [] : findAll( offer, function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' } );

	check( 'where the part has room for two of three looks of a component the step ticks two and says that a theme has at most eight looks per component and how many are free', boxes.map( function( b ) { return b.checked === true ? 'on' : 'off' } ).join() === 'on,on,off'
		&& text( offer ).indexOf( w.h.ui.format( T('pool/take/looks/room'), 8, 'header-wrap', 2 ) ) !== -1 );

	check( 'a part with no room at all ticks none: the sentence says that no place is free', ( function() {
		const none = poolWorld();

		none.h.ui.say = function() {};
		ready( none, 'pool|pool', 'hero-a' ).click();
		none.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { taken : { block : 'hero-a', as : 'hero-a', source : { key : 'pool', name : 'Block pool', version : '1.1.0' } }, looks : [ Object.assign( entry( 'a' ), { room : 0 } ), Object.assign( entry( 'b' ), { room : 0 } ) ] } ) );

		return findAll( stepIn( none ), function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' && n.checked === true } ).length === 0 && text( stepIn( none ) ).indexOf( none.h.ui.format( T('pool/take/looks/room'), 8, 'header-wrap', 0 ) ) !== -1;
	} )() );

	boxes[2].checked = true;
	w.requests.length = 0;
	w.press( T('take/looks/submit') );
	check( 'more looks ticked than fit are not imported: nothing is sent, the step stays and says how many fit', none( w, 'theme-lab/take' ) && stepIn( w ) !== undefined && text( stepIn( w ) ).indexOf( w.h.ui.format( T('pool/take/looks/over'), 'header-wrap', 2 ) ) !== -1 );
}

{
	// A look that is in the working theme meanwhile is no reason to stop; a stamp that moved closes the window and reads the lab anew; leaving the step leaves the looks as they are and keeps the window
	const offerOf = function( w, looks ) {
		w.requests.length = 0;
		ready( w, 'own|stock', 'hero-a' ).click();
		w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { looks : looks } ) );
	};
	const w = poolWorld();

	offerOf( w, [ BAND_OFFER[0], { component : 'footer-wrap', look : 'dark', group : 'footer', label : 'Dark', fetch : true }, { component : 'header-wrap', look : 'bar', group : 'header', label : 'Bar', fetch : true } ] );
	w.requests.length = 0;
	w.press( T('take/looks/submit') );
	w.reply( 'theme-lab/take', 200, { stamp : 'stamp-3', hard : false, taken : { group : 'section', component : 'section-wrap', look : 'band', source : { key : 'stock', name : 'Stock', version : '1.1.0' } } } );
	check( 'the looks are imported one after the other, each on the stamp the answer before it gave', w.requests.length === 1 && w.requests[0].payload.look === 'dark' && w.requests[0].payload.stamp === 'stamp-3' );
	w.reply( 'theme-lab/take', 409, { error : 'x', code : 'theme-lab_taken', params : [ 'footer-wrap.dark' ] } );
	check( 'a look that the working theme has already is not imported a second time and the next one goes on, on the stamp it had', w.requests.length === 1 && w.requests[0].payload.look === 'bar' && w.requests[0].payload.stamp === 'stamp-3' );
	w.reply( 'theme-lab/take', 409, { error : 'x', code : 'theme-lab_changed' } );
	check( 'a working theme that moved ends the offer, closes the window and reads the lab anew', lightbox( w ) === undefined && listed( w ) === 1 );

	const x = poolWorld();

	x.h.ui.say = function() {};
	offerOf( x, BAND_OFFER );
	x.requests.length = 0;
	x.press( T('take/looks/submit') );
	x.reply( 'theme-lab/take', 500, { error : 'the look could not be imported' } );
	check( 'a refusal of a look is said in the step, which stays; nothing else is sent, and both buttons can be pressed once more', stepIn( x ) !== undefined && text( stepIn( x ) ).indexOf('the look could not be imported') !== -1 && x.requests.length === 0
		&& findAll( stepIn( x ), function( n ) { return n.tagName === 'BUTTON' } ).every( function( one ) { return one.disabled !== true } ) );
	x.requests.length = 0;
	x.press( T('take/looks/leave') );
	check( 'leaving the step leaves the looks as they are: the tiles are back, the window is open, and the lab is not read anew before the window is closed', stepIn( x ) === undefined && bodyOf( x ).hidden === false && lightbox( x ) !== undefined && none( x, 'theme-lab/take' ) && listed( x ) === 0 );
	fire( findAll( lightbox( x ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === x.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' );
	check( 'closing the window after the import reads the lab anew', listed( x ) === 1 );
}

{
	// A block that names no look the theme lacks, and one whose looks no theme has: no question to ask
	const w = poolWorld();
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };

	const taken = function( source, key, looks ) {
		told.length = 0;
		w.requests.length = 0;
		ready( w, source, key ).click();
		w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER( { looks : looks } ) );
	};

	taken( 'own|stock', 'hero-a', [] );
	check( 'a block that leaves no look to fetch says that it is imported and asks nothing; the window stays open and the lab is not read anew', told.join() === w.h.ui.format( T('take/block/taken'), 'hero-a', 'Stock' )+ ' '+ w.h.ui.format( T('take/block/forms'), 'Hero A' ) && stepIn( w ) === undefined && lightbox( w ) !== undefined && listed( w ) === 0 );
	taken( 'shipped|nino', 'hero-a', [ BAND_OFFER[1] ] );
	check( 'a block whose look no theme has says that it is drawn in the standard look - and there is nothing to import, so no step', told[1] === w.h.ui.format( T('take/looks/standard'), 'section-wrap.ghost' ) && stepIn( w ) === undefined && none( w, 'theme-lab/take' ) );
}

{
	// The window is closed while an import is out: its answer reads the lab anew, once, and there is no window to say it in
	const w = poolWorld();

	w.h.ui.say = function() {};
	w.requests.length = 0;
	ready( w, 'own|stock', 'hero-a' ).click();
	fire( findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' );
	check( 'the window closed while an import is out does not read the lab yet', lightbox( w ) === undefined && listed( w ) === 0 );
	w.reply( 'theme-lab/pool-take', 200, TAKE_ANSWER() );
	check( '...the answer of the import reads the lab anew, once', listed( w ) === 1 );
}

{
	// The theme moved meanwhile: the import is refused as changed, and the window is closed, with the lab read anew
	const w = poolWorld();

	w.h.ui.say = function() {};
	ready( w, 'own|stock', 'hero-a' ).click();
	w.reply( 'theme-lab/pool-take', 409, { error : 'x', code : 'theme-lab_changed' } );
	check( 'an import on a stamp that is not the working theme\'s closes the window and reads the lab anew - once', lightbox( w ) === undefined && listed( w ) === 1 );
}

{
	// The list that cannot be read, and the sources that are only part of it
	const w = world();

	w.open( BLOCKS(), [ 'blocks' ] );
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	w.reply( 'theme-lab/pool-list', 500, {} );
	w.requests.length = 0;
	check( 'a list that could not be read says so, with a button to ask once more, and no tile', text( poolIn( w ) ).indexOf( T('error/pool') ) !== -1 && idOf( w, 'theme-lab-pool-retry' ) !== undefined );
	idOf( w, 'theme-lab-pool-retry' ).click();
	check( 'the button asks once more', w.requests.length === 1 && w.requests[0].action === 'theme-lab/pool-list' );

	const data = POOL();

	data.sources[1].failed = true;
	data.sources[2].more = 7;
	w.reply( 'theme-lab/pool-list', 200, data );
	check( 'a source that failed is said, and one with more blocks than are listed says how many are left out; the others are drawn', text( poolIn( w ) ).indexOf( w.h.ui.format( T('pool/source/failed'), 'Stock' ) ) !== -1 && text( poolIn( w ) ).indexOf( w.h.ui.format( T('pool/more'), 'Nino', 7 ) ) !== -1 && tileOf( w, 'pool|pool', 'solo' ) !== undefined );

	const empty = world();

	empty.open( BLOCKS(), [ 'blocks' ] );
	fire( idOf( empty, 'theme-lab-bar-import' ), 'click' );
	empty.reply( 'theme-lab/pool-list', 200, { sources : [ { kind : 'pool', key : 'pool', name : 'Block pool', version : '1.0.0', count : 0, more : 0, failed : false } ], blocks : [] } );
	check( 'a pool with no block says so and says how a block gets there', text( poolIn( empty ) ).indexOf( T('pool/empty') ) !== -1 );

	const bare = world();
	const some = POOL();

	some.blocks = some.blocks.filter( function( one ) { return one.source.kind !== 'pool' } );
	some.sources[0].count = 0;
	bare.open( BLOCKS(), [ 'blocks' ] );
	fire( idOf( bare, 'theme-lab-bar-import' ), 'click' );
	bare.reply( 'theme-lab/pool-list', 200, some );
	check( 'a pool with no block beside themes that have some says so over their tiles', text( poolIn( bare ) ).indexOf( T('pool/empty') ) !== -1 && tileOf( bare, 'own|stock', 'hero-a' ) !== undefined );
}

{
	// A component group may be named blocks, as any group may: no id of the lab is there twice, and the area Blocks has no button of the old dialog
	const w = world();

	w.open( PARTS( { partList : PART_LIST().map( function( one ) { return one.group === 'footer' ? Object.assign( one, { group : 'blocks', label : 'Blocks' } ) : one } ) } ), [ 'looks', 'blocks' ] );

	const ids = findAll( w.mount, function( n ) { return typeof n.id === 'string' && n.id !== '' } ).map( function( n ) { return n.id } );

	check( 'with a group named blocks no id of the lab is there twice, the button of that group is its own, and the area Blocks has no button that takes a block from a theme', ids.length === new Set( ids ).size && ids.indexOf('theme-lab-part-menu-blocks') !== -1 && ids.indexOf('theme-lab-blocks-take') === -1 );
}

{
	// The tile is one function for the lab and the lightbox: a tile of each has the same parts in the same order
	const w = poolWorld();
	const lab = w.h.admin['theme-lab'];
	const parts = function( tile ) { return Array.from( tile.children ).map( function( n ) { return String( n.className ).split(' ')[0] } ).filter( function( c ) { return c !== '' } ).join() };
	const inWindow = findAll( lightbox( w ), function( n ) { return n.tagName === 'LI' && String( n.className ).indexOf('theme-lab-pool-tile') !== -1 } )[0];
	const inWindowParts = inWindow === undefined ? '' : parts( inWindow );

	fire( findAll( lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0], 'click' );
	fire( shapesIn( blocksList( w ) )[0], 'click' );

	const inLab = labTiles( w.mount )[0];

	check( 'the lab has the function that draws the tile of a form, and the function that gives a list its shapes', typeof lab.tile === 'function' && typeof lab.views === 'function' );
	check( 'a tile of the window of the pool and a tile of a list of the lab have the same parts, drawn by that function', inWindow !== undefined && inLab !== undefined && inWindowParts.indexOf('nino-admin-tiles-picture') === 0 && parts( inLab ).indexOf('nino-admin-tiles-picture') === 0 && inWindowParts.split(',').pop() === parts( inLab ).split(',').pop() );
}


{
	// A list that is drawn anew while it is not yet in the page: every picture of it is watched, and the ones that left are let go; the pictures of a theme that was saved since are asked for with no token; the choice of the shape is one for each place
	const w = world();
	const looked = [];

	observe( w, looked );
	w.h.Nino.admin.workLocale.current = 'en_US';
	w.open( PLACED(), [ 'frames', 'header' ] );
	pickShape( placeList( w ), '3' );

	const pictures = function() { return labTiles( placeList( w ) ).map( pictureIn ) };
	const watched = function() { return pictures().length > 0 && pictures().every( function( one ) { return looked.indexOf( one ) !== -1 } ) };

	check( 'a list of tiles that is drawn watches the picture of every tile, not the last alone', pictures().length === 4 && watched() );

	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, PLACED() );
	check( '...a list that is drawn a second time - the lab read anew - watches every picture of it, and the pictures that left the page are let go', watched() && looked.length <= 8 );

	fire( idOf( w, 'theme-lab-variant-down-top-bar-slim' ), 'click' );
	w.reply( 'theme-lab/variant-order', 200, { stamp : 'stamp-1' } );
	w.reply( 'theme-lab/list', 200, PLACED() );
	check( '...and so does a list after a form was moved', watched() );

	w.see( looked.slice() );

	const first = tileAsked( w ).length;

	tileAsked( w ).forEach( function() { w.reply( 'theme-lab/pool-tile', 200, TILE_OK( 'p1' ) ) } );
	check( '...a picture that is seen is asked for', first === 4 );

	w.h.admin['theme-lab'].reload();
	w.reply( 'theme-lab/list', 200, PLACED( { stamp : 'stamp-2' } ) );
	w.see( looked.slice() );
	check( 'a theme that was saved since is another picture: the key of a form has the stamp, so every tile asks anew, with no token', tileAsked( w ).length === 4 && tileAsked( w ).every( function( r ) { return r.payload.token === '' } ) );

	// The boxes of a list that is being drawn are not in the page yet: each is watched, and only a box that was in the page and has left it is let go
	const seen = [];
	observe( w, seen );
	const sight = w.h.admin['theme-lab'].sight( null );
	const box = function() { return { isConnected : false, tileAsk : function() {} } };
	const drawn = [ box(), box(), box(), box() ];

	drawn.forEach( function( one ) { sight.watch( one ) } );
	check( 'a sight watches every box that is not in the page yet - the tiles of a list are made before the list is put in it', drawn.every( function( one ) { return seen.indexOf( one ) !== -1 } ) );
	drawn.forEach( function( one ) { one.isConnected = true } );
	sight.watch( box() );
	drawn[0].isConnected = false;
	sight.watch( box() );
	check( '...and lets go of the one that was in the page and left it', seen.indexOf( drawn[0] ) === -1 && drawn.slice( 1 ).every( function( one ) { return seen.indexOf( one ) !== -1 } ) );

	w.h.router.go( 'theme-lab', [ 'frames', 'footer' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the header and the footer have each their own choice of the shape: the footer is the table where the header is three to a row', shapeOf( placeList( w ) ) === T('pool/view/table') );
}

{
	// The window of the pool watches its pictures from the window that scrolls, not from the page
	const w = poolWorld();
	const box = lightbox( w );
	const inside = function( node ) { for( let one = node; one !== null && one !== undefined; one = one.parentNode ) if( one === box ) return true; return false };

	check( 'the sight of the window of the pool is rooted in the window', w.roots.some( function( root ) { return root !== null && inside( root ) } ) );
}


// --- N2. The own pool: copying into it, duplicating, deleting and the file -----------------------------------------------------

{
	// The buttons: Duplicate on the base form of every block, Delete on a block of the own pool alone (these blocks have one form each: the other forms have none, see the tiles of a block with three forms)
	const w = poolWorld();
	const named = function( tile, key ) { return findAll( tile, function( n ) { return n.tagName === 'BUTTON' && String( n.id ).indexOf( 'theme-lab-pool-'+ key +'-' ) === 0 } )[0] };

	check( 'the group of every block has Duplicate, named with the block, the one the kernel refuses too: the server reads the block and says what it refuses', [ [ 'pool|pool', 'hero-a' ], [ 'pool|pool', 'solo' ], [ 'own|stock', 'hero-a' ], [ 'shipped|nino', 'hero-a' ] ].every( function( one ) { return named( groupOf( w, one[0], one[1] ), 'duplicate' ) !== undefined } )
		&& named( groupOf( w, 'own|stock', 'broken' ), 'duplicate' ) !== undefined && named( groupOf( w, 'own|stock', 'broken' ), 'take' ) === undefined && named( groupOf( w, 'own|stock', 'hero-a' ), 'duplicate' ).getAttribute('aria-label') === w.h.ui.format( T('pool/duplicate/of'), 'Hero A' ) );
	check( 'only the group of a block of the own pool has Delete: not a delivered one, not one of a theme', named( groupOf( w, 'pool|pool', 'solo' ), 'remove' ) !== undefined && named( groupOf( w, 'pool|pool', 'solo' ), 'remove' ).getAttribute('aria-label') === w.h.ui.format( T('pool/remove/of'), 'Solo' )
		&& [ [ 'pool|pool', 'hero-a' ], [ 'own|stock', 'hero-a' ], [ 'shipped|nino', 'hero-a' ] ].every( function( one ) { return named( groupOf( w, one[0], one[1] ), 'remove' ) === undefined } ) );
}

{
	// Duplicating: the dialog has the names of the block, the request names the source and the block, a refusal keeps the dialog, the answer is said and the pool is read anew
	const w = poolWorld();
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	fire( findAll( groupOf( w, 'own|stock', 'hero-a' ), function( n ) { return n.id === 'theme-lab-pool-duplicate-'+ w.h.admin['theme-lab'].pool.state.rows.find( function( r ) { return r.id === 'own|stock|hero-a|' } ).n } )[0], 'click' );

	const dialog = w.dialog();

	check( 'Duplicate opens a dialog with the title, the name of the block in its field, and nothing is sent yet', dialog !== null && text( dialog ).indexOf( T('pool/duplicate/title') ) !== -1 && text( dialog ).indexOf( w.h.ui.format( T('pool/duplicate/message'), 'Hero A' ) ) !== -1
		&& findAll( dialog, function( n ) { return n.tagName === 'INPUT' && n.value === 'Hero A' } ).length === 1 && w.requests.length === 0 );
	w.press( T('pool/duplicate/submit') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/pool-duplicate' } );

	check( 'the request has the kind and key of the source, the block and the names - and no path', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { kind : 'own', key : 'stock', block : 'hero-a', names : { en_US : 'Hero A' } } ) );
	w.reply( 'theme-lab/pool-duplicate', 400, { error : 'x', code : 'theme-lab_pool_names', params : [], field : 'names' } );
	check( 'a refusal is said in the dialog, which stays', w.dialog() !== null && text( w.dialog() ).indexOf( 'theme-lab_pool_names' ) === -1 && told.length === 0 );
	w.press( T('pool/duplicate/submit') );
	w.reply( 'theme-lab/pool-duplicate', 200, { key : 'hero-a-2', from : 'hero-a' } );
	check( 'the answer closes the dialog, says the key of the copy, and the pool is read anew - the window stays', w.dialog() === lightbox( w ) && told[0] === w.h.ui.format( T('pool/duplicated'), 'hero-a', 'hero-a-2' ) && w.requests.some( function( r ) { return r.action === 'theme-lab/pool-list' } ) );
	w.reply( 'theme-lab/pool-list', 200, copy( POOL() ) );
	check( 'the focus is on Duplicate of the block that was duplicated, in the list that is drawn, and not on the page', w.h.doc.activeElement !== null && w.h.doc.activeElement.tagName === 'BUTTON'
		&& w.h.doc.activeElement.id === 'theme-lab-pool-duplicate-'+ w.h.admin['theme-lab'].pool.state.rows.find( function( r ) { return r.id === 'own|stock|hero-a|' } ).n );
}

{
	// Deleting: a question first - with no backup said, and with the delivered block that is shown once more where one covers - then the request with the key alone
	const data = POOL();

	data.blocks[1].covers = true;

	const w = poolWorld( data );
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };

	const row = w.h.admin['theme-lab'].pool.state.rows.find( function( r ) { return r.id === 'pool|pool|solo|' } );
	const levels = [];
	const policy = w.h.admin.mode.policy;

	w.h.admin.mode.policy = function( level ) { levels.push( level ); return policy( level ) };
	fire( findAll( groupOf( w, 'pool|pool', 'solo' ), function( n ) { return n.id === 'theme-lab-pool-remove-'+ row.n } )[0], 'click' );
	check( 'Delete is asked with the weight destructive, and with no other', levels.length > 0 && levels.every( function( level ) { return level === 'destructive' } ) );
	check( 'Delete asks first, says that there is no backup and - the block covers a delivered one - that the delivered block is shown once more; nothing is sent', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('pool/remove/message'), 'solo' ) ) !== -1 && text( w.dialog() ).indexOf( T('pool/remove/covers') ) !== -1 && w.requests.length === 0 );
	w.press( Nino_cancel( w ) );
	check( 'Cancel sends nothing and leaves the window', w.requests.length === 0 && w.dialog() === lightbox( w ) );
	fire( findAll( groupOf( w, 'pool|pool', 'solo' ), function( n ) { return n.id === 'theme-lab-pool-remove-'+ row.n } )[0], 'click' );
	w.press( T('pool/remove/yes') );
	check( 'the request has the key of the block and nothing else', w.requests.length === 1 && w.requests[0].action === 'theme-lab/pool-remove' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { block : 'solo' } ) );
	const tiles = w.h.admin['theme-lab'].pool.state.tiles;
	const late = Date.now() + 600000;

	tiles['pool|pool|solo||de_DE'] = { token : 'tok-solo', query : '', address : '', until : late };
	tiles['own|stock|solo||de_DE'] = { token : 'tok-stock', query : '', address : '', until : late };
	w.reply( 'theme-lab/pool-remove', 200, { key : 'solo', shown : true } );
	check( 'the answer says that the delivered block is shown once more, and the pool is read anew', told[0] === w.h.ui.format( T('pool/removed/shown'), 'solo' ) && w.requests.some( function( r ) { return r.action === 'theme-lab/pool-list' } ) );
	check( '...and the picture of the pool under that key is asked for anew, under its token: the draft it holds is of the block that is gone (S12); the block of a theme with that key keeps its picture', tiles['pool|pool|solo||de_DE'].until === 0 && tiles['pool|pool|solo||de_DE'].token === 'tok-solo' && tiles['own|stock|solo||de_DE'].until === late );
}

{
	// A block that covers nothing: the question has no word of a delivered block
	const w = poolWorld();
	const row = w.h.admin['theme-lab'].pool.state.rows.find( function( r ) { return r.id === 'pool|pool|solo|' } );

	fire( findAll( groupOf( w, 'pool|pool', 'solo' ), function( n ) { return n.id === 'theme-lab-pool-remove-'+ row.n } )[0], 'click' );
	check( 'a block that covers no delivered one is asked about without that sentence', w.dialog() !== null && text( w.dialog() ).indexOf( T('pool/remove/covers') ) === -1 );
}

{
	// Copying from the table of the blocks: the question names the block that is replaced and the looks that stay behind; with the answer yes the request is sent once more with over
	const w = world();
	const told = [];

	w.open( BLOCKS() );
	w.requests.length = 0;
	w.h.ui.say = function( words ) { told.push( words ) };
	fire( menuOf( rowOf( w, 'big-hero' ) ), 'click' );
	fire( itemsOf( rowOf( w, 'big-hero' ) ).find( function( one ) { return flat( one ) === T('pool/copy/title') } ), 'click' );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/pool-copy' } );

	check( 'In den Blockpool kopieren is in the menu of a row and sends the key of the block, the stamp and over false - no path', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', block : 'big-hero', over : false } ) );
	w.reply( 'theme-lab/pool-copy', 409, { error : 'x', code : 'theme-lab_pool_ask', params : [ 'big-hero' ], key : 'big-hero', held : { own : true, name : 'Mine' }, looks : [ { component : 'section-wrap', look : 'band' } ] } );
	check( 'the dialog says what is asked, with the name of the block: the question is in the dialog', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('pool/copy/message'), 'Name of big-hero' ) ) !== -1 );
	check( 'a key that is held asks first: the dialog names the block that is replaced, and the look the pool does not keep', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('pool/copy/over/own'), 'big-hero', 'Mine' ) ) !== -1
		&& text( w.dialog() ).indexOf( w.h.ui.format( T('pool/copy/looks'), 'section-wrap/band' ) ) !== -1 && w.requests.length === 0 );
	check( 'replacing a block of the own pool is the red button, and Cancel is not', buttonOf( w.dialog(), T('pool/copy/yes/over') ).className === 'nino-admin-btn-danger' && buttonOf( w.dialog(), Nino_cancel( w ) ).className === 'nino-admin-btn-secondary' );
	w.press( T('pool/copy/yes/over') );

	const second = w.requests.find( function( r ) { return r.action === 'theme-lab/pool-copy' } );

	check( 'yes sends the request once more with over true', second !== undefined && second.payload.over === true && second.payload.block === 'big-hero' );
	const tiles = w.h.admin['theme-lab'].pool.state.tiles;
	const late = Date.now() + 600000;

	tiles['pool|pool|big-hero||de_DE'] = { token : 'tok-big', query : '', address : '', until : late };
	tiles['pool|pool|used-one||de_DE'] = { token : 'tok-used', query : '', address : '', until : late };
	w.reply( 'theme-lab/pool-copy', 200, { key : 'big-hero', replaced : true, looks : [] } );
	check( 'the answer says that the block replaced the one there', told[0] === w.h.ui.format( T('pool/copied/over'), 'big-hero' ) );
	check( '...and the picture of the pool under that key is asked for anew, under its token: the draft it holds is of the block that was replaced (S12); another block of the pool keeps its picture', tiles['pool|pool|big-hero||de_DE'].until === 0 && tiles['pool|pool|big-hero||de_DE'].token === 'tok-big' && tiles['pool|pool|used-one||de_DE'].until === late );
	check( 'the focus is on the menu button of the row, where the copy was started', w.h.doc.activeElement === menuOf( rowOf( w, 'big-hero' ) ) );

	fire( menuOf( rowOf( w, 'big-hero' ) ), 'click' );
	fire( itemsOf( rowOf( w, 'big-hero' ) ).find( function( one ) { return flat( one ) === T('pool/copy/title') } ), 'click' );
	w.reply( 'theme-lab/pool-copy', 409, { error : 'x', code : 'theme-lab_pool_ask', params : [ 'big-hero' ], key : 'big-hero', held : { own : false, name : 'Delivered' }, looks : [] } );
	check( 'replacing a delivered block is not the red button: the pool keeps the block it covers', buttonOf( w.dialog(), T('pool/copy/yes/over') ).className === 'nino-admin-btn-primary' );
	check( 'a delivered block of the key is named as the one the copy takes the place of', text( w.dialog() ).indexOf( w.h.ui.format( T('pool/copy/over/delivered'), 'big-hero', 'Delivered' ) ) !== -1 && text( w.dialog() ).indexOf( T('pool/copy/looks').split('%s')[0] ) === -1 );
	w.press( Nino_cancel( w ) );
	check( 'Cancel sends nothing more', w.requests.length === 0 && w.dialog() === null );
	fire( menuOf( rowOf( w, 'used-one' ) ), 'click' );
	fire( itemsOf( rowOf( w, 'used-one' ) ).find( function( one ) { return flat( one ) === T('pool/copy/title') } ), 'click' );
	idOf( w, 'theme-lab-bar-make' ).focus();
	w.reply( 'theme-lab/pool-copy', 200, { key : 'used-one', replaced : false, looks : [] } );
	check( 'a copy that asks nothing puts the focus on the menu button of its row too, the button of the menu item being gone', w.dialog() === null && w.h.doc.activeElement === menuOf( rowOf( w, 'used-one' ) ) );
	w.h.admin['theme-lab'].model.state.files['theme.css'] = 'x { }';
	fire( menuOf( rowOf( w, 'big-hero' ) ), 'click' );
	fire( itemsOf( rowOf( w, 'big-hero' ) ).find( function( one ) { return flat( one ) === T('pool/copy/title') } ), 'click' );
	check( 'where a draft stands the copy waits and sends nothing', w.requests.length === 0 && told[told.length - 1] === T('blocks/wait') );
	delete w.h.admin['theme-lab'].model.state.files['theme.css'];
}

{
	// The view of a block has the button as well
	const w = world();

	w.open( PREISE() );
	openVariants( w, 'preise' );
	check( 'the view of a block has In den Blockpool kopieren, named with the block', idOf( w, 'theme-lab-block-pool-view-preise' ) !== undefined && idOf( w, 'theme-lab-block-pool-view-preise' ).getAttribute('aria-label') === w.h.ui.format( T('pool/copy/of'), 'Name of preise' ) );
	fire( idOf( w, 'theme-lab-block-pool-view-preise' ), 'click' );
	check( '...and it sends the copy', w.requests.some( function( r ) { return r.action === 'theme-lab/pool-copy' && r.payload.block === 'preise' } ) );
}

{
	// The file of the whole pool: the button over the view, the dialog that says what the file is, the post into a hidden frame, the refusal of the server said
	const w = poolWorld();
	const told = [];
	const posted = [];
	const made = w.h.doc.createElement;

	w.h.ui.say = function( words ) { told.push( words ) };
	w.h.doc.createElement = function( tag ) {
		const node = made.call( w.h.doc, tag );
		if( tag === 'form' ) node.submit = function() { posted.push( node ) };
		return node;
	};
	fire( downloadOf( w ), 'click' );
	check( 'the button of the window opens a dialog on it that says that the file is the entire pool and replaces features/ThemeLab/pool/; nothing is posted yet', w.dialog() !== null && text( w.dialog() ).indexOf( T('pool/download/message') ) !== -1 && T('pool/download/message').indexOf('features/ThemeLab/pool/') !== -1 && posted.length === 0 );
	w.press( T('pool/download/yes') );

	const form = posted[0];
	const field = function( name ) { return form === undefined ? undefined : findAll( form, function( n ) { return n.name === name } )[0] };

	check( 'yes posts the action theme-lab/pool-download into a hidden frame, with nothing but the action', form !== undefined && field('action').value === 'theme-lab/pool-download' && form.target === 'theme-lab-pool-file' && form.method === 'post' && Object.keys( JSON.parse( field('data').value ) ).length === 0 );

	const frame = findAll( w.h.doc.body, function( n ) { return n.id === 'theme-lab-pool-file' } )[0];

	frame.contentWindow = { location : { href : '/site/_admin/' } };
	frame.contentDocument = { body : { textContent : JSON.stringify( { error : 'x', code : 'theme-lab_pool_large', params : [ 200, 1000, 16 ] } ) } };
	fire( frame, 'load' );
	check( 'the refusal of the server loads into the frame and is said in the words of the download', told.length === 1 && told[0] !== '' );
}

// --- N3. The look pool: the second pool, a window over the area Components --------------------------------------------------------

// The answer of the one request that reads the look pool: a look of a component of the theme, an own one the theme has, one it has not, one the pool refuses and one whose feature is off
const LOOKPOOL = function() {

	const entry = function( key, group, component, label, look, extra ) {
		return Object.assign( { key : key, group : group, component : component, componentLabel : label, look : look, labels : { en_US : look.charAt(0).toUpperCase()+ look.slice(1) }, own : false, covers : false, off : false, reason : '', has : false }, extra ?? {} );
	};

	return { more : 0, entries : [
		entry( 'section-col-frame', 'section', 'section-col', 'Column', 'frame' ),
		entry( 'button-ghost', 'button', 'button', 'Button', 'ghost', { own : true, has : true } ),
		entry( 'button-soft', 'button', 'button', 'Button', 'soft' ),
		entry( 'button-twice', 'button', 'button', 'Button', 'twice', { own : true, reason : 'the entry has more than one look' } ),
		entry( 'form-line', 'form', 'form', 'Form', 'line', { off : true } ),
	] };
};
// The lab with a second group: the components the project has are the groups of its looks
const COMPONENTS = function() {

	const data = STYLES();

	data.looks.push( { group : 'button', label : 'Button', contract : 'basis@^1.0', part : '', components : [ { component : 'button', label : 'Button', standard : 'regular', grounds : [], schema : [ { look : 'regular', label : '' } ], own : [] } ] } );

	return data;
};
const LOOKS_TAKEN = function( key, extra ) {
	return Object.assign( { stamp : 'stamp-2', taken : { entry : key, group : 'button', component : 'button', look : key.replace( 'button-', '' ), source : { name : 'Look pool', version : '1.0.0' } } }, extra ?? {} );
};

const looksLightbox = function( w ) { return w.h.dialogs.filter( function( one ) { return one.open === true && String( one.className ).split(' ').indexOf('theme-lab-looks-lightbox') !== -1 } ).pop() };
const looksTile = function( w, key ) { return looksLightbox( w ) === undefined ? undefined : findAll( looksLightbox( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow === key } )[0] };
const looksIn = function( w ) { return looksLightbox( w ) === undefined ? undefined : findAll( looksLightbox( w ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-area') !== -1 } )[0] };
const closeOf = function( w ) { return findAll( looksLightbox( w ) ?? lightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === w.h.Nino.content.getText('/_admin/common/label/close') } )[0] };
const lookButton = function( tile, key ) { return findAll( tile, function( n ) { return n.tagName === 'BUTTON' && String( n.id ).indexOf( 'theme-lab-looks-'+ key+ '-' ) === 0 } )[0] };
const idsOf = function( root ) { return findAll( root, function( n ) { return n.id !== undefined && n.id !== '' } ).map( function( n ) { return n.id } ) };

// The lab at the area Components - or the view of a component - and the window of the looks opened with its one request answered
const looksWorld = function( parts, data, open = true, pool = null ) {

	const w = world();
	const looked = [];

	observe( w, looked );
	w.looked = looked;
	w.open( data ?? COMPONENTS(), parts ?? [ 'looks' ] );

	if( open === true ) {
		fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
		w.reply( 'theme-lab/lookpool-list', 200, copy( pool ?? LOOKPOOL() ) );
	}

	w.requests.length = 0;

	return w;
};
const lookSelect = function( w, id ) { return findAll( looksIn( w ), function( n ) { return n.id === id } )[0] };

{
	// The window of the looks has the row it had: Download pool and Close, Close the main answer and the one that goes back, and nothing of a choice of its rows
	const w = looksWorld();
	const row = footButtons( looksLightbox( w ) );

	check( 'the row of the window of the looks holds Close and Download pool, Close at the left and the main answer, and has no button for a selection', row.map( function( n ) { return n.textContent.trim() } ).sort().join() === [ T('pool/download'), w.h.Nino.content.getText('/_admin/common/label/close') ].sort().join()
		&& row.filter( function( n ) { return n.hasAttribute('data-back') } ).length === 1 && row.filter( isPrimary ).length === 1 && isPrimary( closeOf( w ) ) && closeOf( w ).hasAttribute('data-back')
		&& findAll( looksLightbox( w ), function( n ) { return n.id === 'theme-lab-looks-import' || n.id === 'theme-lab-looks-clear' } ).length === 0 );
}

{
	// Import in the bar of the area Components: shown over the list and in the view of a component, opening the window of the looks; in Blocks it opens the block pool; in any other area it is not there
	const w = world();

	observe( w, [] );
	w.open( COMPONENTS(), [ 'looks' ] );

	const button = idOf( w, 'theme-lab-bar-import' );

	const take = idOf( w, 'theme-lab-bar-take' );
	const lead = findAll( idOf( w, 'theme-lab-bar' ), function( n ) { return n === button || n === take || n.id === 'theme-lab-bar-save' } );

	check( 'the bar has Import from pool over the table of the styles: shown, named Import from pool, before Save', button !== undefined && button.hidden === false && button.textContent.trim() === T('bar/import') && lead[0] === button );
	check( '...and Import from theme beside it, after it and before Save: shown, named Import from theme, and neither of them is the main button', take !== undefined && take.hidden === false && take.textContent.trim() === T('bar/take') && lead[1] === take && lead[2] === idOf( w, 'theme-lab-bar-save' )
		&& String( button.className ).indexOf('nino-admin-btn-primary') === -1 && String( take.className ).indexOf('nino-admin-btn-primary') === -1 && idOf( w, 'theme-lab-take' ) === undefined );
	w.requests.length = 0;
	button.focus();
	fire( button, 'click' );

	const box = looksLightbox( w );

	check( 'a press on it opens the window of the looks - titled Import looks, a dialog that fills the screen - and asks for the entries of the look pool with nothing in the request',
		box !== undefined && String( box.className ).indexOf('nino-admin-dialog--full') !== -1 && text( box ).indexOf( T('lookpool/title') ) !== -1 && w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-list' && JSON.stringify( w.requests[0].payload ) === '{}' );
	check( '...and no block is asked for: the window is the one of the looks', none( w, 'theme-lab/pool-list' ) );
	w.reply( 'theme-lab/lookpool-list', 200, copy( LOOKPOOL() ) );
	check( '...the tiles are in the window and not in the lab behind it', looksTile( w, 'button-soft' ) !== undefined && findAll( w.mount, function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.poolRow !== undefined } ).length === 0 );

	fire( closeOf( w ), 'click' );
	check( 'Close closes the window and gives the focus back to Import, and nothing was imported: the lab is not read anew', looksLightbox( w ) === undefined && w.h.doc.activeElement === button && none( w, 'theme-lab/list' ) );

	// The view of a component has Import as well
	const view = world();

	observe( view, [] );
	view.open( COMPONENTS(), [ 'looks', 'section', 'looks' ] );
	check( 'the view of a group has both buttons too', idOf( view, 'theme-lab-bar-import' ).hidden === false && idOf( view, 'theme-lab-bar-take' ).hidden === false );

	// Blocks keeps its own pool
	const blocks = world();

	observe( blocks, [] );
	blocks.open( BLOCKS(), [ 'blocks' ] );
	blocks.requests.length = 0;
	fire( idOf( blocks, 'theme-lab-bar-import' ), 'click' );
	check( 'in the area Blocks the same button opens the block pool and not the look pool', blocks.requests.length === 1 && blocks.requests[0].action === 'theme-lab/pool-list' && looksLightbox( blocks ) === undefined && lightbox( blocks ) !== undefined );

	// The areas that have no pool do not have the button
	const other = world();

	other.open( COMPONENTS(), [ 'details' ] );
	check( 'the other areas hide it - and Import from theme, which only the area Styles has', idOf( other, 'theme-lab-bar-import' ).hidden === true && idOf( other, 'theme-lab-bar-take' ).hidden === true );
}

{
	// Leaving: Escape closes the window and gives the focus back to Import; so does the step back of the browser; another area closes it and hides Import
	const w = looksWorld( [ 'looks' ] );
	const button = idOf( w, 'theme-lab-bar-import' );

	button.focus();
	fire( looksLightbox( w ), 'keydown', { key : 'Escape' } );
	check( 'Escape closes the window of the looks and the focus is on Import', looksLightbox( w ) === undefined && w.h.doc.activeElement === button );

	fire( button, 'click' );
	w.h.hashchange();
	check( 'a step of the history - the browser\'s Back - closes it', looksLightbox( w ) === undefined );

	fire( button, 'click' );
	check( 'it is read at the next opening only when what it read is old: the list is there at once', looksTile( w, 'button-soft' ) !== undefined );
	w.h.router.set( 'theme-lab', [ 'details' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'another area closes the window and hides Import and Import from theme', looksLightbox( w ) === undefined && button.hidden === true && idOf( w, 'theme-lab-bar-take' ).hidden === true );
	w.h.router.set( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( '...and Styles shows them', button.hidden === false && idOf( w, 'theme-lab-bar-take' ).hidden === false );
	w.h.router.set( 'theme-lab', [ 'blocks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( '...and Blocks shows Import from pool alone', button.hidden === false && idOf( w, 'theme-lab-bar-take' ).hidden === true );
}

{
	// The choice over the tiles is the component: the groups the project has - and the ones the pool has looks of - with how many, in front of them All; there is no choice of a source
	const w = looksWorld( [ 'looks' ] );
	const category = lookSelect( w, 'theme-lab-looks-category' );
	const options = findAll( category, function( n ) { return n.tagName === 'OPTION' } );
	const f = w.h.ui.format;

	check( 'the choice is named Component, and has All and then the components the project has - Section and Button, not Form, which the register has no group of - each with its count',
		category !== undefined && text( looksIn( w ) ).indexOf( T('lookpool/category') ) !== -1 && options.map( function( o ) { return o.textContent } ).join('|') === [ f( T('lookpool/category/all'), 5 ), f( T('lookpool/category/choice'), 'Section', 1 ), f( T('lookpool/category/choice'), 'Button', 3 ) ].join('|') && category.value === '' );
	check( '...there is no choice of a source, and the table of the first window is not drawn twice', lookSelect( w, 'theme-lab-looks-source' ) === undefined && lookSelect( w, 'theme-lab-pool-source' ) === undefined );
	check( 'every look is a tile, the one whose feature is off too', [ 'section-col-frame', 'button-ghost', 'button-soft', 'button-twice', 'form-line' ].every( function( key ) { return looksTile( w, key ) !== undefined } ) );

	category.value = 'button';
	fire( category, 'change' );
	w.rest();
	check( 'a component chosen shows its looks alone', looksTile( w, 'button-soft' ) !== undefined && looksTile( w, 'section-col-frame' ) === undefined && looksTile( w, 'form-line' ) === undefined );

	fire( closeOf( w ), 'click' );
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	check( 'the choice of the hand is kept for the next opening over the list', lookSelect( w, 'theme-lab-looks-category' ).value === 'button' );

	// Over the view of the page the page is chosen, as a component is over its view - whatever the hand chose before
	const pageLab = COMPONENTS();

	pageLab.looks.push( { group : 'page', label : '', contract : 'kernel@^2.0', part : '', components : [ { component : 'page', label : '', standard : 'regular', grounds : [], schema : [], own : [] } ] } );
	fire( closeOf( w ), 'click' );

	const onPage = looksWorld( [ 'looks', 'page' ], pageLab );

	check( 'the import pressed in the view of the page has the page chosen, and the window says that the pool has no look of it', looksLightbox( onPage ) !== undefined && lookSelect( onPage, 'theme-lab-looks-category' ).value === 'page' && text( looksIn( onPage ) ).indexOf( T('lookpool/none') ) !== -1 );
}

{
	// Opened over the view of a component, its component is chosen - whatever the hand chose before
	const w = looksWorld( [ 'looks', 'section', 'tokens' ] );

	check( 'the component of the view is the one that is chosen: its looks are the tiles', lookSelect( w, 'theme-lab-looks-category' ).value === 'section' && looksTile( w, 'section-col-frame' ) !== undefined && looksTile( w, 'button-soft' ) === undefined );

	const list = looksWorld( [ 'looks' ] );

	check( 'over the list nothing is chosen', lookSelect( list, 'theme-lab-looks-category' ).value === '' && looksTile( list, 'button-soft' ) !== undefined && looksTile( list, 'section-col-frame' ) !== undefined );

	// A component the pool has no look of is a choice with 0 and the window says that it is empty
	const bare = world();

	observe( bare, [] );
	bare.open( COMPONENTS(), [ 'looks', 'button', 'tokens' ] );
	fire( idOf( bare, 'theme-lab-bar-import' ), 'click' );

	const none_ = LOOKPOOL();

	none_.entries = none_.entries.filter( function( one ) { return one.group !== 'button' } );
	bare.reply( 'theme-lab/lookpool-list', 200, none_ );
	check( 'the component of the view is the choice even where the pool has no look of it: it says 0', lookSelect( bare, 'theme-lab-looks-category' ).value === 'button' && findAll( lookSelect( bare, 'theme-lab-looks-category' ), function( n ) { return n.tagName === 'OPTION' && n.value === 'button' } )[0].textContent === bare.h.ui.format( T('lookpool/category/choice'), 'Button', 0 ) );

	// The pool has looks, the component has none: the window says that, and not that the pool is empty
	check( 'a component with no look in a pool that has looks says so - and not that the pool is empty', text( looksIn( bare ) ).indexOf( T('lookpool/none') ) !== -1 && text( looksIn( bare ) ).indexOf( T('lookpool/empty') ) === -1 );

	// The component of a view is chosen for that opening alone: over the list the window has All chosen
	fire( closeOf( bare ), 'click' );
	bare.h.router.set( 'theme-lab', [ 'looks' ] );
	bare.h.admin['theme-lab'].showCurrent();
	fire( idOf( bare, 'theme-lab-bar-import' ), 'click' );
	check( 'over the list after a view the window has All chosen and shows the looks of the pool', lookSelect( bare, 'theme-lab-looks-category' ).value === '' && looksTile( bare, 'section-col-frame' ) !== undefined && looksTile( bare, 'button-ghost' ) === undefined );

	// A component the hand chose in the window stays, whatever the opening was
	const hand = looksWorld( [ 'looks', 'section', 'tokens' ] );
	const pick = lookSelect( hand, 'theme-lab-looks-category' );

	pick.value = 'button';
	fire( pick, 'change' );
	hand.rest();
	fire( closeOf( hand ), 'click' );
	hand.h.router.set( 'theme-lab', [ 'looks' ] );
	hand.h.admin['theme-lab'].showCurrent();
	fire( idOf( hand, 'theme-lab-bar-import' ), 'click' );
	check( 'a component the hand chose in a window opened over a view is kept for the next opening', lookSelect( hand, 'theme-lab-looks-category' ).value === 'button' );

	// A pool that holds nothing says that it is empty
	const empty = looksWorld( [ 'looks' ], null, true, Object.assign( LOOKPOOL(), { entries : [] } ) );

	check( 'a pool that holds no look says that it is empty', text( looksIn( empty ) ).indexOf( T('lookpool/empty') ) !== -1 && text( looksIn( empty ) ).indexOf( T('lookpool/none') ) === -1 );
}

{
	// Two windows one after the other: no id is in both - the ids of each have the prefix of its pool - and none is twice in one, the box of each form of a block with three forms and its Duplicate and Delete included. The shapes: the small tiles are the first of the looks, the large ones of the blocks
	const many = POOL();

	many.blocks[1].forms = [ { key : '', label : 'Solo' }, { key : 'wide', label : 'Wide' }, { key : 'dark', label : 'Dark' } ];
	many.blocks[2].forms = [ { key : '', label : 'Hero A' }, { key : 'wide', label : 'Wide' }, { key : 'dark', label : 'Dark' } ];

	const w = poolWorld( many );
	// The ids of the kernel's own parts (a dialog's title) are the kernel's to keep apart: the ids of the lab are the ones in question
	const labOnly = function( ids ) { return ids.filter( function( id ) { return id.indexOf('theme-lab-') === 0 } ) };
	const blocks = labOnly( idsOf( lightbox( w ) ) );

	check( 'the block pool starts in the large tiles', w.h.admin['theme-lab'].pool.state.view === '3' && findAll( poolIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles--3') !== -1 } ).length === 1 );
	fire( closeOf( w ), 'click' );
	w.h.router.set( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	w.reply( 'theme-lab/lookpool-list', 200, copy( LOOKPOOL() ) );

	const looks = labOnly( idsOf( looksLightbox( w ) ) );

	check( 'the ids of the two windows are told apart: not one is in both, and the ones of each have the prefix of its pool', blocks.length > 0 && looks.length > 0 && looks.every( function( id ) { return blocks.indexOf( id ) === -1 } )
		&& looks.every( function( id ) { return id.indexOf('theme-lab-looks-') === 0 } ) && blocks.every( function( id ) { return id.indexOf('theme-lab-pool-') === 0 } ) );
	check( '...no id is in a window twice', new Set( blocks ).size === blocks.length && new Set( looks ).size === looks.length && blocks.filter( function( id ) { return id.indexOf('theme-lab-pool-pick-') === 0 } ).length === 9 );
	check( 'the look pool starts in the small tiles: four to a row, the bar after the picture, in the tile and not in the picture', w.h.admin['theme-lab'].lookpool.state.view === '4' && findAll( looksIn( w ), function( n ) { return n.tagName === 'UL' && String( n.className ).indexOf('nino-admin-tiles--4') !== -1 } ).length === 1
		&& findAll( looksTile( w, 'button-soft' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-bar') !== -1 && n.parentNode === looksTile( w, 'button-soft' ) } ).length === 1 );
}

{
	// The choice of the direction beside the component: the words are the server's, in its order, each with how many looks have it, and the looks that have none last; both choices together are the cut of the two; the choice is kept like the component's; the search reads the names of the directions; the table has a column Direction after Component that sorts like the others
	const WORDS = [ 'clear', 'soft', 'sharp', 'editorial', 'fine', 'poster', 'playful', 'technical', 'classic', 'modern' ];
	const WITH = function() {

		const data = LOOKPOOL();
		const said = { 'section-col-frame' : [ 'clear', 'editorial' ], 'button-ghost' : [ 'clear', 'fine' ], 'button-soft' : [ 'soft', 'modern' ], 'button-twice' : [], 'form-line' : [ 'technical' ] };

		data.directions = WORDS.slice();
		data.entries.forEach( function( one ) { one.directions = said[one.key] } );

		return data;
	};
	const w = looksWorld( [ 'looks' ], null, true, WITH() );
	const f = w.h.ui.format;
	const direction = function() { return lookSelect( w, 'theme-lab-looks-direction' ) };
	const choose = function( select, value ) { select.value = value; fire( select, 'change' ); w.rest() };
	const shown = function() { return [ 'section-col-frame', 'button-ghost', 'button-soft', 'button-twice', 'form-line' ].filter( function( key ) { return looksTile( w, key ) !== undefined } ).join() };
	const names = function( words ) { return words.map( function( one ) { return T( 'direction/'+ one ) } ) };

	check( 'the choice Direction stands in the bar beside Component, named by its word', direction() !== undefined && text( looksIn( w ) ).indexOf( T('lookpool/direction') ) !== -1 && lookSelect( w, 'theme-lab-looks-category' ) !== undefined );
	check( 'it has All, then the directions the looks have in the order of the list the server gave - not the ones no look has - each with its count, and No direction with the count of the looks that have none', findAll( direction(), function( n ) { return n.tagName === 'OPTION' } ).map( function( o ) { return o.textContent } ).join('|')
		=== [ f( T('lookpool/direction/all'), 5 ), f( T('lookpool/direction/choice'), T('direction/clear'), 2 ), f( T('lookpool/direction/choice'), T('direction/soft'), 1 ), f( T('lookpool/direction/choice'), T('direction/editorial'), 1 ), f( T('lookpool/direction/choice'), T('direction/fine'), 1 ), f( T('lookpool/direction/choice'), T('direction/technical'), 1 ), f( T('lookpool/direction/choice'), T('direction/modern'), 1 ), f( T('lookpool/direction/none'), 1 ) ].join('|') && direction().value === '' );
	check( 'a tile shows no direction: the tile of a look that has two says none of their names', names( [ 'clear', 'fine' ] ).every( function( name ) { return text( looksTile( w, 'button-ghost' ) ).indexOf( name ) === -1 } ) );

	choose( direction(), 'clear' );
	check( 'a direction chosen shows the looks that have it, whichever place it has in their lists', shown() === 'section-col-frame,button-ghost' );
	choose( direction(), 'fine' );
	check( '...the second word of a list counts as the first does', shown() === 'button-ghost' );
	choose( direction(), '@none' );
	check( 'No direction shows the looks that have none', shown() === 'button-twice' );
	choose( direction(), 'clear' );
	choose( lookSelect( w, 'theme-lab-looks-category' ), 'button' );
	check( 'a direction and a component together show the looks that have both', shown() === 'button-ghost' );
	choose( direction(), 'technical' );
	check( 'a pair that no look has shows nothing, and the window says that the pool has no look for the choice - and not that it is empty', shown() === '' && text( looksIn( w ) ).indexOf( T('lookpool/none') ) !== -1 && text( looksIn( w ) ).indexOf( T('lookpool/empty') ) === -1 );
	choose( direction(), '' );
	check( 'All takes the narrowing of the direction away and leaves the component', shown() === 'button-ghost,button-soft,button-twice' );

	choose( direction(), 'soft' );
	fire( closeOf( w ), 'click' );
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	check( 'the choice of the direction is kept for the next opening, as the component is', direction().value === 'soft' && shown() === 'button-soft' );
	choose( direction(), '' );
	choose( lookSelect( w, 'theme-lab-looks-category' ), '' );

	const search = findAll( looksIn( w ), function( n ) { return n.tagName === 'INPUT' && n.getAttribute('aria-label') === T('lookpool/search') } )[0];

	typeInto( search, T('direction/technical') );
	w.rest();
	check( 'the search finds a look by the name of its direction', search !== undefined && shown() === 'form-line' );
	typeInto( search, '' );
	w.rest();

	// The table: a column Direction after Component, the names with a comma, empty where a look has none
	const shapes = findAll( looksIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } );

	fire( shapes[2], 'click' );
	w.rest();

	const sorters = findAll( looksIn( w ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-table-sort') !== -1 } );
	const heads = sorters.map( function( n ) { return n.textContent.trim() } );
	const rows = function() { return findAll( looksIn( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ) };
	const cell = function( row, at ) { return findAll( row, function( n ) { return n.tagName === 'TD' } )[at].textContent.trim() };

	check( 'the table has the column Direction right after Component', heads.indexOf( T('lookpool/col/component') ) !== -1 && heads.indexOf( T('lookpool/col/direction') ) === heads.indexOf( T('lookpool/col/component') ) + 1 );

	const at = heads.indexOf( T('lookpool/col/direction') );
	const byKey = function( key ) { return rows().find( function( r ) { return r.dataset.row === key } ) };

	check( 'a row names the directions of the look with a comma between, in the order of its list, and says nothing where it has none', cell( byKey( 'button-ghost' ), at ) === names( [ 'clear', 'fine' ] ).join(', ') && cell( byKey( 'button-soft' ), at ) === names( [ 'soft', 'modern' ] ).join(', ') && cell( byKey( 'button-twice' ), at ) === '' );

	const sorter = sorters[at];

	check( 'the column is a column that sorts: its head is a button', sorter !== undefined );
	fire( sorter, 'click' );
	w.rest();
	check( 'a press sorts the rows by the names of the directions, ascending, the looks that have none last', rows().map( function( r ) { return r.dataset.row } ).join() === [ 'section-col-frame', 'button-ghost', 'button-soft', 'form-line', 'button-twice' ].join() );

	choose( direction(), 'clear' );
	check( 'the choice narrows the table as it does the tiles', rows().map( function( r ) { return r.dataset.row } ).sort().join() === 'button-ghost,section-col-frame' );
}

{
	// A direction no look has any more is not kept: the only look with it is deleted, and the choice goes back to All - in the list and after the window is opened anew
	const data = LOOKPOOL();
	const said = { 'section-col-frame' : [ 'clear' ], 'button-ghost' : [ 'clear' ], 'button-soft' : [ 'soft' ], 'button-twice' : [], 'form-line' : [ 'technical' ] };

	data.directions = [ 'clear', 'soft', 'technical' ];
	data.entries.forEach( function( one ) { one.directions = said[one.key] } );
	data.entries[4].own = true;

	const w = looksWorld( [ 'looks' ], null, true, data );
	const select = function() { return lookSelect( w, 'theme-lab-looks-direction' ) };
	const keys = function() { return [ 'section-col-frame', 'button-ghost', 'button-soft', 'button-twice', 'form-line' ].filter( function( key ) { return looksTile( w, key ) !== undefined } ).join() };

	select().value = 'technical';
	fire( select(), 'change' );
	w.rest();
	check( 'the direction of the one look that has it is chosen: that look alone is shown', keys() === 'form-line' );
	fire( lookButton( looksTile( w, 'form-line' ), 'remove' ), 'click' );
	w.press( T('lookpool/remove/yes') );
	w.reply( 'theme-lab/lookpool-remove', 200, { key : 'form-line', shown : false } );

	const rest = copy( data );

	rest.entries = rest.entries.filter( function( one ) { return one.key !== 'form-line' } );
	w.reply( 'theme-lab/lookpool-list', 200, rest );
	check( 'the look is deleted: the choice is All, the direction is no option any more, and the looks are shown', select().value === '' && findAll( select(), function( n ) { return n.tagName === 'OPTION' && n.value === 'technical' } ).length === 0 && keys() === 'section-col-frame,button-ghost,button-soft,button-twice' );
	fire( closeOf( w ), 'click' );
	fire( idOf( w, 'theme-lab-bar-import' ), 'click' );
	check( 'and after the window is opened anew the choice is still All', select().value === '' && keys() === 'section-col-frame,button-ghost,button-soft,button-twice' );
}

{
	// An answer with no directions of its own - a pool whose entries have none - has the choice with All and No direction alone
	const w = looksWorld( [ 'looks' ] );
	const options = findAll( lookSelect( w, 'theme-lab-looks-direction' ), function( n ) { return n.tagName === 'OPTION' } ).map( function( o ) { return o.value } );

	check( 'a list with no word of directions has the choices All and No direction alone', options.join() === ',@none' );
}

{
	// A pool whose every entry has a direction - the delivered pool is such a one - offers no choice No direction
	const data = LOOKPOOL();

	data.directions = [ 'clear', 'soft', 'sharp', 'editorial', 'fine', 'poster', 'playful', 'technical', 'classic', 'modern' ];
	data.entries.forEach( function( one ) { one.directions = [ 'soft' ] } );

	const w = looksWorld( [ 'looks' ], null, true, data );
	const options = findAll( lookSelect( w, 'theme-lab-looks-direction' ), function( n ) { return n.tagName === 'OPTION' } ).map( function( o ) { return o.value } );

	check( 'a pool whose every look has a direction has the choices All and that direction, and no choice No direction', options.join() === ',soft' );
}

{
	// The buttons of the pools are the standard icon buttons: Duplicate the copy and Delete the bin in the colour of the danger, in the tile and in the table of both pools - named by the word of the action, with the entry in the aria-label; Import stays a button with its word
	const icon = function( w, name ) { return findAll( w.h.Nino.adminUi.icon( name ), function( n ) { return n.getAttribute && n.getAttribute('d') !== null } ).map( function( n ) { return n.getAttribute('d') } ).join('|') };
	const iconOf = function( w, button ) { return findAll( button, function( n ) { return n.getAttribute && n.getAttribute('d') !== null } ).map( function( n ) { return n.getAttribute('d') } ).join('|') };
	const danger = function( button ) { return String( button.className ).split(' ').indexOf('nino-admin-btn-danger') !== -1 };
	const f = function( w ) { return w.h.ui.format };
	const shapesOf = function( root ) { return findAll( root, function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } ) };

	const looks = looksWorld( [ 'looks' ] );

	[ 'tile', 'table' ].forEach( function( shape ) {

		if( shape === 'table' ) {
			fire( shapesOf( looksIn( looks ) )[2], 'click' );
			looks.rest();
		}

		const scope = shape === 'tile' ? looksTile( looks, 'button-ghost' ) : findAll( looksIn( looks ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'button-ghost' } )[0];
		const copy_ = lookButton( scope, 'duplicate' );
		const bin = lookButton( scope, 'remove' );
		const take = findAll( scope, function( n ) { return n.tagName === 'BUTTON' && n.dataset !== undefined && n.dataset.poolTake !== undefined } )[0];

		check( 'the look pool: Duplicate in the '+ shape+ ' is the icon copy, named by the word of the action, with the look in its aria-label, and is no danger', copy_ !== undefined && iconOf( looks, copy_ ) === icon( looks, 'copy' ) && copy_.title === T('pool/duplicate') && copy_.getAttribute('aria-label') === f( looks )( T('lookpool/duplicate/of'), 'Button · Ghost' ) && danger( copy_ ) === false );
		check( 'the look pool: Delete in the '+ shape+ ' is the icon trash-2 in the colour of the danger, named by the word of the action, with the look in its aria-label', bin !== undefined && iconOf( looks, bin ) === icon( looks, 'trash-2' ) && bin.title === T('pool/remove') && bin.getAttribute('aria-label') === f( looks )( T('lookpool/remove/of'), 'Button · Ghost' ) && danger( bin ) === true );
		check( 'the look pool: Import in the '+ shape+ ' keeps its word and has no icon', take !== undefined && take.textContent.trim() === T('pool/take') && iconOf( looks, take ) === '' );
		check( 'the look pool: Delete is the last of the buttons of the '+ shape, [ take, copy_, bin ].every( function( one ) { return one !== undefined } ) && findAll( scope, function( n ) { return n.tagName === 'BUTTON' && ( n === take || n === copy_ || n === bin ) } ).join() === [ take, copy_, bin ].join() );
	} );

	const blocks = poolWorld();

	[ 'tile', 'table' ].forEach( function( shape ) {

		if( shape === 'table' ) {
			fire( shapesOf( poolIn( blocks ) )[2], 'click' );
			blocks.rest();
		}

		const copy_ = findAll( poolIn( blocks ), function( n ) { return n.tagName === 'BUTTON' && String( n.id ).indexOf('theme-lab-pool-duplicate-') === 0 } )[0];
		const bin = findAll( poolIn( blocks ), function( n ) { return n.tagName === 'BUTTON' && String( n.id ).indexOf('theme-lab-pool-remove-') === 0 } )[0];

		check( 'the block pool: Duplicate in the '+ shape+ ' is the icon copy with the block in its aria-label, named by the word of the action', copy_ !== undefined && iconOf( blocks, copy_ ) === icon( blocks, 'copy' ) && copy_.title === T('pool/duplicate') && copy_.getAttribute('aria-label') !== T('pool/duplicate') && danger( copy_ ) === false );
		check( 'the block pool: Delete in the '+ shape+ ' is the icon trash-2 in the colour of the danger, named by the word of the action, with the block in its aria-label', bin !== undefined && iconOf( blocks, bin ) === icon( blocks, 'trash-2' ) && bin.title === T('pool/remove') && bin.getAttribute('aria-label') !== T('pool/remove') && danger( bin ) === true );
	} );
}

{
	// The tile: the picture, the component and the look, the mark Own, Import, Duplicate and - on an own look alone - Delete; a look the theme has says so; a look that is refused or whose feature is off has no picture and no button to import by
	const w = looksWorld( [ 'looks' ] );
	const f = w.h.ui.format;
	const soft = looksTile( w, 'button-soft' );
	const ghost = looksTile( w, 'button-ghost' );
	const twice = looksTile( w, 'button-twice' );
	const off = looksTile( w, 'form-line' );
	const badge = function( tile ) { return findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-badge') !== -1 } ).map( function( n ) { return n.textContent } ).join() };
	const picture = function( tile ) { return findAll( tile, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };

	check( 'a tile says the component and the look, "Button · Soft", and it has the mark Own only on a look of the own pool', text( soft ).indexOf( f( T('pool/tile/title'), 'Button', 'Soft' ) ) !== -1 && badge( soft ) === '' && badge( ghost ) === T('pool/own') );
	check( 'a look the theme has not has Import, one it has says so under its name: Already in the theme', takeIn( soft ) !== undefined && text( soft ).indexOf( T('pool/take/looks/state/have') ) === -1 && takeIn( ghost ) !== undefined && text( ghost ).indexOf( T('pool/take/looks/state/have') ) !== -1 );
	check( 'Import is named with the component and the look', takeIn( soft ).getAttribute('aria-label') === f( T('lookpool/take/of'), 'Button · Soft' ) );
	check( 'every tile has Duplicate, and Delete is on a look of the own pool alone: not on a delivered one', lookButton( soft, 'duplicate' ) !== undefined && lookButton( ghost, 'duplicate' ) !== undefined && lookButton( soft, 'remove' ) === undefined && lookButton( ghost, 'remove' ) !== undefined && lookButton( looksTile( w, 'section-col-frame' ), 'remove' ) === undefined );
	check( 'a look the pool refuses has no picture and no Import: it says why', takeIn( twice ) === undefined && text( picture( twice ) ).indexOf( f( T('lookpool/state/refused'), 'the entry has more than one look' ) ) !== -1 && twice.className.indexOf('theme-lab-pool-tile--off') !== -1 );
	check( 'a look whose feature is off has no picture and no Import: it says that the feature is off', takeIn( off ) === undefined && text( picture( off ) ).indexOf( T('lookpool/state/off') ) !== -1 );
	check( 'the window has the file of the pool: Download pool', findAll( looksLightbox( w ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('pool/download') } ).length === 1 );
}

{
	// The picture of a tile: asked for when it is on screen, with the key of the entry and the token it has - never a path -; a tile that says that it has no demo or no room still has Import, one that says its feature is off has none
	const w = looksWorld( [ 'looks' ] );
	const pictureOf = function( key ) { return findAll( looksTile( w, key ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] };

	w.see( [ pictureOf( 'button-soft' ), pictureOf( 'section-col-frame' ), pictureOf( 'button-ghost' ) ] );
	check( 'a tile seen asks for its picture with the entry and no token; nothing else is in the request', w.requests.length === 3 && w.requests.every( function( r ) { return r.action === 'theme-lab/lookpool-tile' && r.payload.token === '' && Object.keys( r.payload ).sort().join() === 'entry,token' } )
		&& w.requests.map( function( r ) { return r.payload.entry } ).sort().join() === 'button-ghost,button-soft,section-col-frame' );

	w.reply( 'theme-lab/lookpool-tile', 200, { state : 'ok', token : 'tok-a', query : 'nino-preview=tok-a', ttl : 900, address : '/' } );
	w.reply( 'theme-lab/lookpool-tile', 200, { state : 'demo' } );
	w.reply( 'theme-lab/lookpool-tile', 200, { state : 'limit' } );

	const frames = function( key ) { return findAll( pictureOf( key ), function( n ) { return n.tagName === 'IFRAME' } ) };

	check( 'an answer with a draft is a frame in the picture', frames( 'button-ghost' ).length + frames( 'button-soft' ).length + frames( 'section-col-frame' ).length === 1 );

	const demo = [ 'button-ghost', 'button-soft', 'section-col-frame' ].filter( function( key ) { return text( pictureOf( key ) ).indexOf( T('lookpool/state/demo') ) !== -1 } );
	const limit = [ 'button-ghost', 'button-soft', 'section-col-frame' ].filter( function( key ) { return text( pictureOf( key ) ).indexOf( T('lookpool/state/limit') ) !== -1 } );

	check( 'one tile says that it has no demo, one that the theme has no room - in its picture - and both have Import', demo.length === 1 && limit.length === 1 && takeIn( looksTile( w, demo[0] ) ) !== undefined && takeIn( looksTile( w, limit[0] ) ) !== undefined );

	// A feature that is off, said by the tile: no picture and no Import
	const off = looksWorld( [ 'looks' ] );
	const target = findAll( looksTile( off, 'section-col-frame' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0];

	off.see( [ target ] );
	off.reply( 'theme-lab/lookpool-tile', 200, { state : 'off' } );
	check( 'a tile that says its feature is off loses Import and says it in its picture', takeIn( looksTile( off, 'section-col-frame' ) ) === undefined && text( target ).indexOf( T('lookpool/state/off') ) !== -1 );
	check( '...and keeps its bar, which stands in the picture in the small tiles: the name and Duplicate are still there', lookButton( looksTile( off, 'section-col-frame' ), 'duplicate' ) !== undefined && text( looksTile( off, 'section-col-frame' ) ).indexOf( 'Column · Frame' ) !== -1 );

	// The same in the block pool, in its small tiles
	const blocks = poolWorld();
	const shapes = findAll( poolIn( blocks ), function( n ) { return n.tagName === 'BUTTON' && String( n.className ).split(' ').indexOf('nino-admin-views-button') !== -1 } );

	fire( shapes[1], 'click' );
	blocks.see( [ findAll( tileOf( blocks, 'own|stock', 'hero-a' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0] ] );
	blocks.reply( 'theme-lab/pool-tile', 200, { state : 'off' } );
	check( 'a block that says its feature is off in the small tiles keeps the head of its group: the name and Duplicate; its tile says so in the picture', findAll( groupOf( blocks, 'own|stock', 'hero-a' ), function( n ) { return n.tagName === 'BUTTON' && String( n.id ).indexOf('theme-lab-pool-duplicate-') === 0 } ).length === 1
		&& takeIn( tileOf( blocks, 'own|stock', 'hero-a' ) ) === undefined && text( groupOf( blocks, 'own|stock', 'hero-a' ) ).indexOf( 'Hero A' ) !== -1 && text( tileOf( blocks, 'own|stock', 'hero-a' ) ).indexOf( T('pool/tile/off') ) !== -1 );
}

{
	// The window of the looks is no window of groups: its tiles are the tiles of the entries, with no group and no heading
	const w = looksWorld( [ 'looks' ] );

	check( 'the tiles of the looks have no group, no heading of a kind and no button that ticks a group', findAll( looksLightbox( w ), function( n ) { const names = String( n.className ).split(' '); return names.indexOf('theme-lab-pool-group') !== -1 || names.indexOf('theme-lab-pool-kind') !== -1 || ( n.dataset !== undefined && n.dataset.poolAll !== undefined ) } ).length === 0 );
}

{
	// Import of a look the theme has not: no question, one request - the entry, the stamp the screen read and how = nothing -, the window stays open, the tile says Imported, the next import goes on the stamp of the answer, and the lab is read anew when the window is closed
	const w = looksWorld( [ 'looks' ] );
	const f = w.h.ui.format;
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	fire( takeIn( looksTile( w, 'button-soft' ) ), 'click' );

	check( 'Import asks nothing of a look the theme has not: the one request is the entry on the stamp, with no way of replacing', w.dialog() === looksLightbox( w ) && w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-take' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { stamp : 'stamp-1', entry : 'button-soft', how : '' } ) );
	w.reply( 'theme-lab/lookpool-take', 200, LOOKS_TAKEN( 'button-soft' ) );

	const imported = findAll( looksTile( w, 'button-soft' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-imported') !== -1 } )[0];

	check( 'the tile says Imported in place of the button, the window says it in its line and stays open, and the lab is not read anew yet', imported !== undefined && imported.textContent === T('pool/imported') && takeIn( looksTile( w, 'button-soft' ) ) === undefined
		&& looksLightbox( w ) !== undefined && text( looksIn( w ) ).indexOf( f( T('lookpool/taken'), 'Soft', 'Button' ) ) !== -1 && none( w, 'theme-lab/list' ) );

	fire( takeIn( looksTile( w, 'section-col-frame' ) ), 'click' );
	check( 'the next import goes on the stamp the answer gave', w.requests.length === 1 && w.requests[0].payload.stamp === 'stamp-2' && w.requests[0].payload.entry === 'section-col-frame' );
	w.reply( 'theme-lab/lookpool-take', 409, { error : 'x', code : 'theme-lab_pool_look_limit', params : [ 'frame', 'section-col', 8 ], field : 'entry' } );
	check( 'a refusal is said with the sentence of the server - no room - and the tile keeps Import', text( looksIn( w ) ).indexOf( f( own.en['/_admin/error/theme-lab_pool_look_limit'], 'frame', 'section-col', 8 ) ) !== -1 && takeIn( looksTile( w, 'section-col-frame' ) ) !== undefined );

	fire( closeOf( w ), 'click' );
	check( 'closing the window reads the lab anew, because something was imported', w.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
	w.reply( 'theme-lab/list', 200, COMPONENTS() );
	check( 'and the focus is on Import, which the lab that is drawn anew has', w.h.doc.activeElement !== null && w.h.doc.activeElement.id === 'theme-lab-bar-import' );
}

{
	// Import of a look the theme has: the question first - with the weight destructive - and the request goes with how = replace; Cancel sends nothing; a look the list did not say the theme has is asked about on the answer of the server
	const w = looksWorld( [ 'looks' ] );
	const f = w.h.ui.format;
	const levels = [];
	const policy = w.h.admin.mode.policy;

	w.h.admin.mode.policy = function( level ) { levels.push( level ); return policy( level ) };
	fire( takeIn( looksTile( w, 'button-ghost' ) ), 'click' );

	const dialog = w.dialog();

	check( 'Import of a look the theme has asks first, nothing is sent: the title and the question name the look and the component, and the answer that goes on is Import', dialog !== looksLightbox( w ) && w.requests.length === 0 && text( dialog ).indexOf( T('lookpool/take/replace/title') ) !== -1
		&& text( dialog ).indexOf( f( T('lookpool/take/replace'), 'Ghost', 'Button' ) ) !== -1 && findAll( dialog, function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('pool/take') } ).length === 1 && levels.every( function( level ) { return level === 'destructive' } ) && levels.length > 0 );
	w.press( Nino_cancel( w ) );
	check( 'Cancel sends nothing and leaves the window open', w.requests.length === 0 && w.dialog() === looksLightbox( w ) );
	fire( takeIn( looksTile( w, 'button-ghost' ) ), 'click' );
	w.press( T('pool/take') );
	check( 'Import sends how = replace on the stamp', w.requests.length === 1 && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { stamp : 'stamp-1', entry : 'button-ghost', how : 'replace' } ) );
	w.reply( 'theme-lab/lookpool-take', 200, LOOKS_TAKEN( 'button-ghost' ) );
	check( 'the tile says Imported, and the line that says the theme has the look is gone', findAll( looksTile( w, 'button-ghost' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-imported') !== -1 } ).length === 1 && text( looksTile( w, 'button-ghost' ) ).indexOf( T('pool/take/looks/state/have') ) === -1 );

	// The list is older than the theme: the server says that the theme has the look
	fire( takeIn( looksTile( w, 'button-soft' ) ), 'click' );
	check( 'a look the list does not say the theme has is sent at once', w.requests.length === 1 && w.requests[0].payload.how === '' );
	w.reply( 'theme-lab/lookpool-take', 409, { error : 'x', code : 'theme-lab_taken', params : [ 'soft' ], field : 'entry' } );
	check( 'theme-lab_taken from the server asks the same question, and nothing more is sent', w.dialog() !== looksLightbox( w ) && w.requests.length === 0 && text( w.dialog() ).indexOf( f( T('lookpool/take/replace'), 'Soft', 'Button' ) ) !== -1 );
	w.press( T('pool/take') );
	check( '...and Import sends the same entry with how = replace', w.requests.length === 1 && w.requests[0].payload.entry === 'button-soft' && w.requests[0].payload.how === 'replace' );
}

{
	// The additions of the pool: no tile, no row of the table, a list of their own under the tiles - by component, in the order of the axes the answer gives - with the word, the axis and where the theme stands, and the buttons Import and Delete
	const data = LOOKPOOL();
	const mod = function( key, word, axis, extra ) {
		return Object.assign( { key : key, kind : 'mod', group : 'button', component : 'button', componentLabel : 'Button', look : '', axis : axis, word : word, labels : {}, directions : [], own : true, covers : false, off : false, reason : '', has : false, same : false }, extra ?? {} );
	};

	data.axes = { corner : [ 'pill' ], type : [ 'caps', 'bold' ] };
	data.entries.push( mod( 'mod-button-bold', 'bold', 'type' ), mod( 'mod-button-caps', 'caps', 'type', { has : true } ), mod( 'mod-button-pill', 'pill', 'corner', { has : true, same : true } ), mod( 'mod-button-x', 'dots', 'fill', { reason : 'a fault of the entry' } ) );

	const w = looksWorld( [ 'looks' ], null, true, data );
	const f = w.h.ui.format;
	const rowsOfMods = function() { return findAll( looksIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && String( n.dataset.row ).indexOf('mod-') === 0 } ) };
	const modRow = function( key ) { return rowsOfMods().find( function( n ) { return n.dataset.row === key } ) };

	check( 'an addition has no tile, and the looks keep theirs: the tiles are the looks of the answer', looksTile( w, 'mod-button-bold' ) === undefined && looksTile( w, 'button-soft' ) !== undefined && lookSelect( w, 'theme-lab-looks-category' ) !== undefined
		&& findAll( lookSelect( w, 'theme-lab-looks-category' ), function( n ) { return n.tagName === 'OPTION' } )[0].textContent === f( T('lookpool/category/all'), 5 ) );
	check( 'the additions stand in a list of their own under the heading Additions, with the hint, by component, in the order of the axes and words the answer has - corner first - and a word it does not name last: pill, caps, bold, dots',
		text( looksIn( w ) ).indexOf( T('lookpool/mods/title') ) !== -1 && text( looksIn( w ) ).indexOf( T('lookpool/mods/hint') ) !== -1 && rowsOfMods().map( function( n ) { return n.dataset.row } ).join() === 'mod-button-pill,mod-button-caps,mod-button-bold,mod-button-x' );
	check( 'a row says the word of the addition in the language of the workbench and its axis', text( modRow( 'mod-button-bold' ) ).indexOf( T('mod-word/bold') ) !== -1 && text( modRow( 'mod-button-bold' ) ).indexOf( T('mod-axis/type') ) !== -1 && text( modRow( 'mod-button-pill' ) ).indexOf( T('mod-axis/corner') ) !== -1 );
	check( 'the state of an addition is said: the same values are in the theme - Imported in place of the button -, other values are, or the entry is refused and has no button', text( modRow( 'mod-button-pill' ) ).indexOf( T('lookpool/mod/state/same') ) !== -1 && takeIn( modRow( 'mod-button-pill' ) ) === undefined
		&& findAll( modRow( 'mod-button-pill' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-imported') !== -1 } ).length === 1 && text( modRow( 'mod-button-caps' ) ).indexOf( T('lookpool/mod/state/differs') ) !== -1 && takeIn( modRow( 'mod-button-caps' ) ) !== undefined
		&& text( modRow( 'mod-button-x' ) ).indexOf( f( T('lookpool/state/refused'), 'a fault of the entry' ) ) !== -1 && takeIn( modRow( 'mod-button-x' ) ) === undefined && takeIn( modRow( 'mod-button-bold' ) ) !== undefined );

	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	fire( takeIn( modRow( 'mod-button-bold' ) ), 'click' );
	check( 'Import of an addition the theme has not asks nothing: the one request is the entry on the stamp', w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-take' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { stamp : 'stamp-1', entry : 'mod-button-bold', how : '' } ) );
	w.reply( 'theme-lab/lookpool-take', 200, { stamp : 'stamp-2', taken : { entry : 'mod-button-bold', group : 'button', component : 'button', look : '', mod : 'bold', source : { name : 'Look pool', version : '1.0.0' } } } );
	check( 'the key that pressed Import has the focus after the import: the row of the addition, which the table of the looks does not have', w.h.doc.activeElement === modRow( 'mod-button-bold' ) );
	check( 'the row says Imported in place of the button, and the window says that the addition was imported into the component', takeIn( modRow( 'mod-button-bold' ) ) === undefined && text( modRow( 'mod-button-bold' ) ).indexOf( T('pool/imported') ) !== -1
		&& text( looksIn( w ) ).indexOf( f( T('lookpool/taken/mod'), T('mod-word/bold'), 'Button' ) ) !== -1 );

	fire( takeIn( modRow( 'mod-button-caps' ) ), 'click' );
	check( 'an addition the theme has with other values is asked about first, with the title of an addition: nothing is sent, and the question names the word and the component', text( w.dialog() ).indexOf( T('lookpool/take/replace/title/mod') ) !== -1 && w.requests.length === 0 && w.dialog() !== looksLightbox( w ) && text( w.dialog() ).indexOf( f( T('lookpool/take/replace/mod'), T('mod-word/caps'), 'Button' ) ) !== -1 );
	w.press( T('pool/take') );
	check( '...and Import sends the entry on the stamp the last answer gave, with how = replace', w.requests.length === 1 && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { stamp : 'stamp-2', entry : 'mod-button-caps', how : 'replace' } ) );
	w.reply( 'theme-lab/lookpool-take', 200, { stamp : 'stamp-3', taken : { entry : 'mod-button-caps', group : 'button', component : 'button', look : '', mod : 'caps', source : { name : 'Look pool', version : '1.0.0' } } } );

	fire( findAll( modRow( 'mod-button-pill' ), function( n ) { return n.tagName === 'BUTTON' && String( n.id ).indexOf('theme-lab-looks-remove-') === 0 } )[0], 'click' );
	check( 'the question to delete an addition says addition: its title', text( w.dialog() ).indexOf( T('lookpool/remove/title/mod') ) !== -1 );
	w.press( T('lookpool/remove/yes/mod') );
	check( 'an addition of the own pool is deleted: the request is the entry, as for a look', w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-remove' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { entry : 'mod-button-pill' } ) );
	w.reply( 'theme-lab/lookpool-remove', 500, {} );
	check( 'a deletion that fails says it of the addition', text( looksIn( w ) ).indexOf( T('error/lookpool/remove/mod') ) !== -1 );
}

{
	// A word the working theme has as the other thing - a look or an addition - is listed as it is and cannot be imported: the sentence says why, in the tile of the look and in the row of the addition, and neither has a button
	const data = LOOKPOOL();

	data.axes = { type : [ 'bold' ] };
	data.entries[2].clash = true;
	data.entries.push( { key : 'mod-button-bold', kind : 'mod', group : 'button', component : 'button', componentLabel : 'Button', look : '', axis : 'type', word : 'bold', labels : {}, directions : [], own : true, covers : false, off : false, reason : '', has : false, same : false, clash : true } );

	const w = looksWorld( [ 'looks' ], null, true, data );
	const row = findAll( looksIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.row === 'mod-button-bold' } )[0];

	check( 'the look the theme has as an addition says that it cannot be imported and has no button, and no picture is asked for', text( looksTile( w, 'button-soft' ) ).indexOf( T('lookpool/state/clash') ) !== -1 && takeIn( looksTile( w, 'button-soft' ) ) === undefined && none( w, 'theme-lab/lookpool-tile' ) );
	check( 'the addition the theme has as a look says it the same way and has no button', text( row ).indexOf( T('lookpool/state/clash') ) !== -1 && takeIn( row ) === undefined );
}

{
	// A tile that says clash - the working theme has the word of the look as an addition since an import in this window - loses Import and says why, as a tile of the list that said it; the list is not read anew
	const w = looksWorld( [ 'looks' ] );
	const target = findAll( looksTile( w, 'button-soft' ), function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-pool-picture') !== -1 } )[0];

	w.see( [ target ] );
	w.reply( 'theme-lab/lookpool-tile', 200, { state : 'clash' } );
	check( 'a tile that answers clash has no Import and says in its picture that the word is the other thing in the working theme - not that it has no preview', takeIn( looksTile( w, 'button-soft' ) ) === undefined && text( target ).indexOf( T('lookpool/state/clash') ) !== -1 && text( target ).indexOf( T('lookpool/state/demo') ) === -1 );
}

{
	// The refusal of an import has the words of what was imported: a look says it of a look, an addition of an addition
	const data = LOOKPOOL();

	data.axes = { type : [ 'bold' ] };
	data.entries.push( { key : 'mod-button-bold', kind : 'mod', group : 'button', component : 'button', componentLabel : 'Button', look : '', axis : 'type', word : 'bold', labels : {}, directions : [], own : true, covers : false, off : false, reason : '', has : false, same : false, clash : false } );

	const w = looksWorld( [ 'looks' ], null, true, data );
	const row = findAll( looksIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && n.dataset.row === 'mod-button-bold' } )[0];

	fire( takeIn( row ), 'click' );
	w.reply( 'theme-lab/lookpool-take', 500, {} );
	check( 'an import of an addition that fails says that the addition could not be imported', text( looksIn( w ) ).indexOf( T('error/lookpool/take/mod') ) !== -1 );
	fire( takeIn( looksTile( w, 'button-soft' ) ), 'click' );
	w.reply( 'theme-lab/lookpool-take', 500, {} );
	check( 'an import of a look that fails says it of the look', text( looksIn( w ) ).indexOf( T('error/lookpool/take') ) !== -1 && text( looksIn( w ) ).indexOf( T('error/lookpool/take/mod') ) === -1 );
}

{
	// What the directory shows says which additions stay in the list: the component, the search and a direction (an addition has none)
	const data = LOOKPOOL();
	const mod = function( key, component, group, label, word, axis ) {
		return { key : key, kind : 'mod', group : group, component : component, componentLabel : label, look : '', axis : axis, word : word, labels : {}, directions : [], own : true, covers : false, off : false, reason : '', has : false, same : false, clash : false };
	};

	data.axes = { type : [ 'caps', 'bold' ], corner : [ 'round' ] };
	data.directions = [ 'clear', 'soft' ];
	data.entries[0].directions = [ 'soft' ];
	data.entries.push( mod( 'mod-button-bold', 'button', 'button', 'Button', 'bold', 'type' ), mod( 'mod-button-caps', 'button', 'button', 'Button', 'caps', 'type' ), mod( 'mod-section-col-round', 'section-col', 'section', 'Column', 'round', 'corner' ) );

	const w = looksWorld( [ 'looks' ], null, true, data );
	const shown = function() { return findAll( looksIn( w ), function( n ) { return n.tagName === 'LI' && n.dataset !== undefined && String( n.dataset.row ).indexOf('mod-') === 0 } ).map( function( n ) { return n.dataset.row } ).join() };

	check( 'with no choice every addition is listed', shown() === 'mod-button-caps,mod-button-bold,mod-section-col-round' );
	choose( lookSelect( w, 'theme-lab-looks-category' ), 'section' );
	w.rest();
	check( 'the choice of a component narrows the additions as it narrows the looks: those of the Column only', shown() === 'mod-section-col-round' );
	choose( lookSelect( w, 'theme-lab-looks-category' ), '' );
	w.rest();

	const search = findAll( looksIn( w ), function( n ) { return n.tagName === 'INPUT' && n.getAttribute('aria-label') === T('lookpool/search') } )[0];

	typeInto( search, T('mod-word/caps') );
	w.rest();
	check( 'the search finds an addition by the word it says', shown() === 'mod-button-caps' );
	typeInto( search, T('mod-axis/corner') );
	w.rest();
	check( 'and by its axis', shown() === 'mod-section-col-round' );
	typeInto( search, 'nothing of that' );
	w.rest();
	check( 'a search that finds none leaves no list of additions and no heading', shown() === '' && text( looksIn( w ) ).indexOf( T('lookpool/mods/title') ) === -1 );
	typeInto( search, '' );
	w.rest();
	choose( lookSelect( w, 'theme-lab-looks-direction' ), 'soft' );
	w.rest();
	check( 'a direction is the choice of a look: an addition has none and stays out', shown() === '' );
}

{
	// A pool that holds additions and no look says that the choice has no look - and not that the pool is empty; a pool with no addition draws no list
	const data = LOOKPOOL();

	data.entries = [ { key : 'mod-button-bold', kind : 'mod', group : 'button', component : 'button', componentLabel : 'Button', look : '', axis : 'type', word : 'bold', labels : {}, directions : [], own : true, covers : false, off : false, reason : '', has : false, same : false } ];
	data.axes = { type : [ 'caps', 'bold' ] };

	const w = looksWorld( [ 'looks' ], null, true, data );

	check( 'a pool with an addition and no look has the sentence of a choice with no look, and the addition below it', text( looksIn( w ) ).indexOf( T('lookpool/none') ) !== -1 && text( looksIn( w ) ).indexOf( T('lookpool/empty') ) === -1 && text( looksIn( w ) ).indexOf( T('mod-word/bold') ) !== -1 );
	check( 'a pool with no addition has no list of them', text( looksIn( looksWorld( [ 'looks' ] ) ) ).indexOf( T('lookpool/mods/title') ) === -1 );
}

{
	// A draft that stands makes the import wait; a theme that moved closes the window and reads the lab anew
	const w = looksWorld( [ 'looks' ] );

	w.h.admin['theme-lab'].model.change( 'css/site.css', 'body{}' );
	fire( takeIn( looksTile( w, 'button-soft' ) ), 'click' );
	check( 'where a draft stands Import asks for nothing and says that the draft is to be saved or discarded', w.requests.length === 0 && text( looksIn( w ) ).indexOf( T('lookpool/wait') ) !== -1 );

	const moved = looksWorld( [ 'looks' ] );

	fire( takeIn( looksTile( moved, 'button-soft' ) ), 'click' );
	moved.reply( 'theme-lab/lookpool-take', 409, { error : 'x', code : 'theme-lab_changed' } );
	check( 'a theme that was changed meanwhile closes the window and reads the lab anew', looksLightbox( moved ) === undefined && moved.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
}

{
	// Duplicate: a dialog with the word and the label in each language of the look, the request is the entry, the word and the labels; a refusal of the word is said at the word; the answer is said and the pool is read anew
	const w = looksWorld( [ 'looks' ] );
	const f = w.h.ui.format;
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	fire( lookButton( looksTile( w, 'button-soft' ), 'duplicate' ), 'click' );

	const dialog = w.dialog();
	const inputs = findAll( dialog, function( n ) { return n.tagName === 'INPUT' && n.type !== 'checkbox' } );

	check( 'Duplicate opens a dialog on the window: the title, the question with the look, a field for the word - empty - and one for the label with the label of the look', dialog !== looksLightbox( w ) && text( dialog ).indexOf( T('lookpool/duplicate/title') ) !== -1
		&& text( dialog ).indexOf( f( T('lookpool/duplicate/message'), 'Button · Soft' ) ) !== -1 && inputs.length === 2 && inputs[0].value === '' && inputs[1].value === 'Soft' && w.requests.length === 0 );
	typeInto( inputs[0], 'solid' );
	w.press( T('lookpool/duplicate/submit') );
	check( 'the request has the entry, the word and the labels - and no path', w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-duplicate' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { entry : 'button-soft', word : 'solid', names : { en_US : 'Soft' } } ) );
	w.reply( 'theme-lab/lookpool-duplicate', 409, { error : 'x', code : 'theme-lab_pool_look_schema', params : [ 'button', 'solid' ], field : 'word' } );
	check( 'a refusal is said in the dialog, which stays', w.dialog() === dialog && text( dialog ).indexOf( f( own.en['/_admin/error/theme-lab_pool_look_schema'], 'button', 'solid' ) ) !== -1 && told.length === 0 );
	// A refusal that names a field puts the hand on that field: the word, or the label
	check( 'a refusal at the word puts the focus on the field of the word', w.h.doc.activeElement === inputs[0] );
	w.press( T('lookpool/duplicate/submit') );
	w.reply( 'theme-lab/lookpool-duplicate', 409, { error : 'x', code : 'theme-lab_pool_look_schema', params : [ 'button', 'other' ], field : 'names' } );
	check( 'a refusal at the labels puts the focus on the field of the labels, and the dialog stays', w.dialog() === dialog && w.h.doc.activeElement === inputs[1] );
	w.press( T('lookpool/duplicate/submit') );
	w.reply( 'theme-lab/lookpool-duplicate', 200, { key : 'button-soft-2', from : 'button-soft' } );
	check( 'the answer closes the dialog and says the key of the copy; the window stays and reads the pool anew', w.dialog() === looksLightbox( w ) && text( looksIn( w ) ).indexOf( f( T('lookpool/duplicated'), 'button-soft', 'button-soft-2' ) ) !== -1 && w.requests.some( function( r ) { return r.action === 'theme-lab/lookpool-list' } ) );
}

{
	// Delete: a question with the weight destructive that says that there is no backup - and the delivered look that is shown once more where one covers - then the request with the entry alone
	const data = LOOKPOOL();

	data.entries[1].covers = true;

	const w = looksWorld( [ 'looks' ], null, true, data );
	const f = w.h.ui.format;
	fire( lookButton( looksTile( w, 'button-ghost' ), 'remove' ), 'click' );

	const dialog = w.dialog();

	check( 'Delete asks first: the title, the question with the look, the delivered look that is shown once more, and nothing is sent', dialog !== looksLightbox( w ) && w.requests.length === 0 && text( dialog ).indexOf( T('lookpool/remove/title') ) !== -1 && text( dialog ).indexOf( f( T('lookpool/remove/message'), 'Button · Ghost' ) ) !== -1 && text( dialog ).indexOf( T('lookpool/remove/covers') ) !== -1 );
	w.press( T('lookpool/remove/yes') );
	check( 'the request has the entry alone', w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-remove' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { entry : 'button-ghost' } ) );
	w.reply( 'theme-lab/lookpool-remove', 200, { key : 'button-ghost', shown : true } );
	check( 'the answer is said - with the delivered look that is shown once more - and the pool is read anew', text( looksIn( w ) ).indexOf( f( T('lookpool/removed/shown'), 'Button · Ghost' ) ) !== -1 && w.requests.some( function( r ) { return r.action === 'theme-lab/lookpool-list' } ) );
}

{
	// Copy into the pool, from the list of the styles of a group: an item in the menu of a look of the theme that is no word of the schema; the request names the group, the component and the word on the stamp; a key the pool holds is asked
	const data = STYLES();

	data.looks[0].components[1].own = [ { look : 'card', label : { en_US : 'Card' }, text : 'Card', ground : '', css : '.section-col--look-card { gap: 0; }\n', source : false, colours : true } ];

	const w = world();
	const f = w.h.ui.format;
	const told = [];

	w.open( data, [ 'looks', 'section' ] );
	w.requests.length = 0;
	w.h.ui.say = function( words ) { told.push( words ) };

	// The item of the menu of a row, and the button that opens the menu, where the focus comes back
	const copyOf = function( word ) { return styleItem( styleRow( w, word.replace( /-[a-z]+$/, '' ), word.replace( /^.*-/, '' ) ), T('looks/pool') ) };
	const moreOf = function( word ) { return styleButton( w, 'more', word.replace( /-[a-z]+$/, '' ), word.replace( /^.*-/, '' ) ) };

	check( 'a look of the theme has the item Copy to look pool in its menu, and a look that colours a look of the schema has none', copyOf('section-wrap-band') !== undefined && copyOf('section-wrap-band').textContent.trim() === T('looks/pool')
		&& styleItem( styleRow( w, 'section-col', 'card' ), T('looks/pool') ) === undefined && styleRow( w, 'section-col', 'card' ) !== undefined );
	check( '...the looks of the schema have none: the schema\'s are the component\'s', styleItem( styleRow( w, 'section-wrap', 'regular' ), T('looks/pool') ) === undefined && styleItem( styleRow( w, 'section-col', 'regular' ), T('looks/pool') ) === undefined );

	moreOf('section-wrap-band').focus();
	fire( copyOf('section-wrap-band'), 'click' );
	check( 'a press sends the group, the component and the word on the stamp - no path, no key - and nothing is asked first', w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-copy' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'section', component : 'section-wrap', look : 'band', over : false } ) && w.dialog() === null );
	w.reply( 'theme-lab/lookpool-copy', 409, { error : 'x', code : 'theme-lab_pool_look_ask', params : [ 'section-wrap-band' ], key : 'section-wrap-band', held : { own : true, labels : { en_US : 'Old band' } } } );
	check( 'a key the pool holds is asked about: the look that is replaced is named, and nothing is written until the answer', w.dialog() !== null && text( w.dialog() ).indexOf( T('lookpool/copy/title') ) !== -1 && text( w.dialog() ).indexOf( f( T('lookpool/copy/over/own'), 'section-wrap-band', 'Old band' ) ) !== -1 && w.requests.length === 0 );
	w.press( T('lookpool/copy/yes/over') );
	check( 'Replace and copy sends the request a second time with over', w.requests.length === 1 && w.requests[0].payload.over === true );
	w.reply( 'theme-lab/lookpool-copy', 200, { key : 'section-wrap-band', replaced : true } );
	check( 'the answer is said, and the focus is on the button that was pressed', told.indexOf( f( T('lookpool/copied/over'), 'band', 'section-wrap' ) ) !== -1 && w.h.doc.activeElement === moreOf('section-wrap-band') );

	fire( copyOf('section-wrap-band'), 'click' );
	// The hand moves on while the answer is on its way: the focus comes back to the button that was pressed
	findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n !== moreOf('section-wrap-band') } )[0].focus();
	w.reply( 'theme-lab/lookpool-copy', 200, { key : 'section-wrap-band', replaced : false } );
	check( 'a key the pool does not hold is copied with no question, and the focus is back on the button that was pressed', told.indexOf( f( T('lookpool/copied'), 'band', 'section-wrap' ) ) !== -1 && w.h.doc.activeElement === moreOf('section-wrap-band') );
	// A theme that was changed meanwhile is read anew
	w.requests.length = 0;
	fire( copyOf('section-wrap-band'), 'click' );
	w.reply( 'theme-lab/lookpool-copy', 409, { error : 'x', code : 'theme-lab_changed' } );
	check( 'a theme that was changed meanwhile is read anew and no question is asked', w.dialog() === null && w.requests.some( function( r ) { return r.action === 'theme-lab/list' } ) );
}

{
	// The server reads the saved theme: a look that is only in the draft - or has been changed in it - is not copied, and the button says so
	const w = world();
	const told = [];

	w.open( STYLES(), [ 'looks', 'section' ] );
	w.h.ui.say = function( words ) { told.push( words ) };

	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-create-section-section-wrap' } )[0], 'click' );

	const fields = fieldsOf( w.dialog() );

	typeInto( fields.inputs[0], 'ridge' );
	typeInto( fields.inputs[1], 'Ridge' );
	typeInto( fields.inputs[2], 'Grat' );
	w.press( T('looks/create/submit') );

	const copyOf = function( word ) { return styleItem( styleRow( w, 'section-wrap', word ), T('looks/pool') ) };

	w.requests.length = 0;
	check( 'a look that is only in the draft has the item too', copyOf('ridge') !== undefined && copyOf('band') !== undefined );
	fire( copyOf('ridge'), 'click' );
	check( 'but it copies nothing: it says that the look is not saved yet', w.requests.length === 0 && told.length === 1 && told[0] === w.h.ui.format( T('looks/pool/draft'), 'ridge' ) );
	fire( copyOf('band'), 'click' );
	check( 'a look that is saved is copied, with a draft elsewhere', w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-copy' );
}

// --- J2. The looks of the page --------------------------------------------------------------------------------------------------

// The page is a group of the list with one component, page: the list of its looks is the list of a component's, its editor has the tokens of the page, the css and the details - with the switch Hidden -, and the
// preview is asked for the page in the look that is open
const PAGE_GROUNDS = [ { word : 'base', label : '' }, { word : 'alt', label : '' }, { word : 'tint', label : '' }, { word : 'primary', label : '' }, { word : 'dark', label : '' }, { word : 'gradient-1', label : '' }, { word : 'gradient-2', label : '' } ];
const PAGE_NARROW = function( extra ) { return Object.assign( { look : 'narrow', label : { en_US : 'Narrow', de_DE : 'Schmal' }, text : 'Narrow', ground : '', css : '.page--look-narrow .section { padding: 0; }\n', tokens : { radius : '1rem' }, source : false, colours : false, hidden : false }, extra ?? {} ) };
const PAGE_DARK = function( extra ) { return Object.assign( { look : 'dark', label : { en_US : 'Dark', de_DE : 'Dunkel' }, text : 'Dark', ground : 'dark', css : '', tokens : [], source : false, colours : false, hidden : true }, extra ?? {} ) };
const PAGE_PART = function( own, standard ) {

	const looks = {};

	own.forEach( function( one ) {

		looks[one.look] = { label : one.label };

		if( one.ground !== '' )
			looks[one.look].ground = one.ground;

		if( Object.keys( one.tokens ).length > 0 )
			looks[one.look].tokens = one.tokens;

		if( ( one.directions ?? [] ).length > 0 )
			looks[one.look].directions = one.directions;

		if( one.hidden === true )
			looks[one.look].hidden = true;
	} );

	return JSON.stringify( Object.assign( { contract : 'kernel@^2.0' }, own.length > 0 ? { looks : { page : looks } } : {}, standard === undefined ? {} : { standard : { page : standard } } ) );
};
const PAGE_LOOKS = function( own, standard ) {
	return LOOKS().concat( [ { group : 'page', label : '', contract : 'kernel@^2.0', part : PAGE_PART( own, standard ), components : [ { component : 'page', label : '', standard : standard ?? 'regular', grounds : PAGE_GROUNDS, schema : [], own : own } ] } ] );
};
const PAGE_ANSWER = function( own, standard, extra ) {

	const tokens = TOKENS();

	tokens.find( function( one ) { return one.group === 'page' } ).part = PAGE_PART( own, standard );

	return STYLES( Object.assign( { tokens : tokens, looks : PAGE_LOOKS( own, standard ), uses : { known : true, looks : {}, bare : {} } }, extra ?? {} ) );
};
const pageButton = function( w, what, look ) { return findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-'+ what+ '-page-page-'+ look } )[0] };
const pageRows = function( w ) { return findAll( boxOf( w, 'page' ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ) };
const pageRow = function( w, look ) { return pageRows( w ).find( function( row ) { return row.dataset.row === look } ) };
const pageTabs = function( w, look ) { return findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf( 'theme-lab-editor-page-page-'+ look+ '-' ) === 0 && n.id.indexOf('-pane-') === -1 } ) };
const pageField = function( w, look, key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === ( look === 'regular' ? 'page/'+ key : 'page/page.'+ look+ '/'+ key ) } )[0] };
const pageActions = function( row ) { return findAll( row, function( n ) { return n.tagName === 'BUTTON' && n.id !== '' } ).map( function( n ) { return n.id.replace( /^theme-lab-look-/, '' ).replace( /-page-page-.*$/, '' ) } ) };
const pagePart = function( w ) { const files = w.h.admin['theme-lab'].model.state.files; return files['parts/page/part.json'] === undefined ? null : JSON.parse( files['parts/page/part.json'] ) };

{
	// The list of the page: the base style, the styles of the theme with their marks, the button that adds one, and the style pool
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW(), PAGE_DARK() ], 'narrow', { uses : { known : true, looks : { page : { narrow : NAMED( 2, [ 'page-a', 'page-b' ] ), ghost : NAMED( 1, [ 'page-c' ] ) } }, bare : {} } } ), [ 'looks', 'page' ] );

	check( 'the page lists its base style, its styles of the theme in the order of the answer and a style the templates name that the theme has not', pageRows( w ).map( function( row ) { return row.dataset.row } ).join() === 'regular,narrow,dark,ghost' );
	check( 'the standard style of the page is marked Default, a style that templates use says how many, a hidden style says it, and a missing one how many templates use it', styleMarks( pageRow( w, 'narrow' ) ).join() === T('looks/mark/standard') && text( pageRow( w, 'narrow' ) ).indexOf( w.h.ui.format( T('looks/used'), 2 ) ) !== -1
		&& styleMarks( pageRow( w, 'dark' ) ).join() === T('looks/mark/hidden') && styleMarks( pageRow( w, 'regular' ) ).join() === '' && styleMarks( pageRow( w, 'ghost' ) ).join() === w.h.ui.format( T('looks/mark/missing/one'), 1 ) );
	check( 'the base style has Edit and Make default, a style of the theme has Edit, the menu and Delete, a missing style has Create', pageActions( pageRow( w, 'regular' ) ).join() === 'edit,standard' && pageButton( w, 'edit', 'narrow' ) !== undefined && pageButton( w, 'more', 'narrow' ) !== undefined && pageButton( w, 'remove', 'narrow' ) !== undefined && pageButton( w, 'make', 'ghost' ) !== undefined );
	check( 'the menu of a style of the page has Duplicate and, the style being the standard, no Make default - and Copy to look pool, as a style of a component has', styleMenu( pageRow( w, 'narrow' ) ).map( function( n ) { return n.textContent.trim() } ).join() === [ T('looks/duplicate'), T('looks/pool') ].join() && styleMenu( pageRow( w, 'dark' ) ).map( function( n ) { return n.textContent.trim() } ).join() === [ T('looks/standard/set'), T('looks/duplicate'), T('looks/pool') ].join() );
	check( 'the intro and the count are the page\'s: a style of the page, two of eight', text( w.mount ).indexOf( T('page/looks/intro') ) !== -1 && text( boxOf( w, 'page' ) ).indexOf( w.h.ui.format( T('looks/count'), 2, 8 ) ) !== -1 );
	check( 'a template that names a style the theme has not is said in the words of the page', text( boxOf( w, 'page' ) ).indexOf( w.h.ui.format( T('page/hits/missing/one'), 1 ) ) !== -1 );

	const table = world();

	table.open( PAGE_ANSWER( [ PAGE_NARROW(), PAGE_DARK() ], 'narrow' ), [ 'looks' ] );

	const rowText = findAll( table.mount, function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'page' } ).map( function( n ) { return text( n ) } ).join();

	check( 'the row Page of the table of the groups says how many styles the page has and which is the standard', rowText.indexOf( w.h.ui.format( T('components/looks'), 3 ) ) !== -1 && rowText.indexOf( w.h.ui.format( T('components/looks/standard'), 'narrow' ) ) !== -1 );

	// An answer with no entry of the page - an earlier server - draws the list of the base style alone, and the page can still be opened
	const old = world();

	old.open( STYLES(), [ 'looks', 'page' ] );
	check( 'an answer that has no entry for the page draws its list: the base style', pageRows( old ).map( function( row ) { return row.dataset.row } ).join() === 'regular' && pageButton( old, 'create', '' ) === undefined && findAll( old.mount, function( n ) { return n.id === 'theme-lab-look-create-page-page' } ).length === 1 );
}

{
	// Adding a style of the page: the dialog in the words of the page, the entry in the draft - label, no tokens, not hidden - the editor opens with Tokens, CSS and Details
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page' ] );

	const model = w.h.admin['theme-lab'].model;

	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-create-page-page' } )[0], 'click' );

	const dialog = w.dialog();
	const fields = fieldsOf( dialog );

	check( 'the dialog that adds a style of the page says the page, the word with its rule, and offers a copy of the styles the theme has', text( dialog ).indexOf( T('page/create/message') ) !== -1 && text( dialog ).indexOf( T('page/word/help') ) !== -1 && fields.inputs.length === 3 && findAll( dialog, function( n ) { return n.tagName === 'SELECT' } ).length === 1 );
	const send = function( word, en, de ) {

		const fresh = fieldsOf( w.dialog() );

		typeInto( fresh.inputs[0], word );
		typeInto( fresh.inputs[1], en );
		typeInto( fresh.inputs[2], de );
		w.press( T('looks/create/submit') );
	};

	send( 'regular', 'Base', 'Basis' );
	check( 'the word regular is refused in the field', text( w.dialog() ).indexOf( T('looks/error/regular') ) !== -1 );
	send( 'narrow', 'Narrow', 'Schmal' );
	check( 'a word the page has is refused in the words of the page', text( w.dialog() ).indexOf( w.h.ui.format( T('page/error/exists'), 'narrow' ) ) !== -1 );
	send( 'wide', 'Wide', 'Weit' );

	const made = pagePart( w );

	check( 'the style is in the draft: the part.json of the page has it with its label alone - no tokens, no ground, hidden not written - next to the one the theme has, and there is no css file', made !== null && Object.keys( made.looks.page.wide ).join() === 'label' && made.looks.page.wide.label.de_DE === 'Weit' && made.looks.page.wide.label.en_US === 'Wide'
		&& made.looks.page.narrow !== undefined && model.state.files['parts/page/looks/page.wide.css'] === undefined && made.standard === undefined );
	check( 'its editor opens at the address of the page, its component and the word, with the tabs Tokens, CSS and Details', w.h.router.current().parts.join() === 'looks,page,page,wide' && pageTabs( w, 'wide' ).map( function( n ) { return n.textContent.trim() } ).join() === [ T('component/tab/tokens'), T('component/tab/css'), T('component/tab/details') ].join() );

	// The ninth style
	const full = world();
	const eight = [];

	for( let n = 0; n < 8; n++ )
		eight.push( PAGE_NARROW( { look : 'look-'+ n } ) );

	full.open( PAGE_ANSWER( eight ), [ 'looks', 'page' ] );

	const create = findAll( full.mount, function( n ) { return n.id === 'theme-lab-look-create-page-page' } )[0];

	check( 'eight styles of the page are the most: Add is off and says it in the words of the page', create.disabled === true && create.title === full.h.ui.format( T('page/limit'), 8 ) );

	// Duplicate: a copy with the tokens, the ground and the css of the style, its class under the new word, and not hidden
	const dup = world();

	dup.open( PAGE_ANSWER( [ PAGE_NARROW( { hidden : true } ) ] ), [ 'looks', 'page' ] );
	fire( styleItem( pageRow( dup, 'narrow' ), T('looks/duplicate') ), 'click' );

	const copyFields = fieldsOf( dup.dialog() );

	check( 'Duplicate offers the next free word and what the style is called', copyFields.inputs[0].value === 'narrow-2' );
	dup.press( T('looks/create/submit') );

	const copied = pagePart( dup );

	check( 'the copy has the tokens of the style, its label, and the css file with the class of the new word; it is not hidden', copied.looks.page['narrow-2'].tokens.radius === '1rem' && copied.looks.page['narrow-2'].hidden === undefined && copied.looks.page.narrow.hidden === true
		&& dup.h.admin['theme-lab'].model.state.files['parts/page/looks/page.narrow-2.css'].indexOf( '.page--look-narrow-2 .section' ) !== -1 );
}

{
	// The tokens a feature brings to the page: one heading for each feature, behind the headings of the kernel, with the sign of where they come from; the four fields of a form are of the shape
	const reveal = { key : 'reveal', name : 'Reveal' };
	const drift = { key : 'drift', name : 'Drift' };
	const extra = [
		{ key : 'field-radius', token : '--page-field-radius', label : 'Field radius', kind : 'length', default : '.375rem' },
		{ key : 'field-line', token : '--page-field-line', label : 'Field line', kind : 'length', default : '1px' },
		{ key : 'field-height', token : '--page-field-height', label : 'Field height', kind : 'length', default : '2.5rem' },
		{ key : 'field-fill', token : '--page-field-fill', label : 'Field fill', kind : 'choice', default : 'ground', options : [ [ 'ground', 'Ground' ], [ 'none', 'None' ] ] },
		{ key : 'gradient-1', token : '--page-gradient-1', label : 'Gradient 1', kind : 'choice', default : 'initial', options : [ [ 'initial', 'On' ], [ 'none', 'Off' ] ] },
		{ key : 'gradient-1-angle', token : '--page-gradient-1-angle', label : 'Gradient 1 angle', kind : 'number', default : '135', min : 0, max : 360, step : 1 },
		{ key : 'gradient-1-start', token : '--page-gradient-1-start', label : 'Gradient 1 start', kind : 'number', default : '0', min : 0, max : 100, step : 1 },
		{ key : 'gradient-1-end', token : '--page-gradient-1-end', label : 'Gradient 1 end', kind : 'number', default : '100', min : 0, max : 100, step : 1 },
		{ key : 'gradient-2', token : '--page-gradient-2', label : 'Gradient 2', kind : 'choice', default : 'initial', options : [ [ 'initial', 'On' ], [ 'none', 'Off' ] ] },
		{ key : 'reveal-image', token : '--page-reveal-image', label : 'Reveal image', kind : 'choice', default : 'rise', options : [ [ 'rise', 'Rise' ], [ 'fade', 'Fade' ] ], feature : reveal },
		{ key : 'reveal-pace', token : '--page-reveal-pace', label : 'Reveal pace', kind : 'number', default : '1', min : 1, max : 8, step : 0.5, feature : reveal },
		{ key : 'drift-pace', token : '--page-drift-pace', label : 'Drift pace', kind : 'number', default : '1', min : 1, max : 8, step : 0.5, feature : drift },
	];
	const answer = ANSWER();

	answer.tokens[0].components[0].tokens.push( ...extra );
	// The theme holds a value of a token that no field is shown for - the feature of it is off
	answer.tokens[0].part = JSON.stringify( { contract : 'kernel@^2.0', tokens : { radius : '2rem', 'reveal-image' : 'fade', 'gone-token' : '3' } } );

	const w = world();

	w.open( answer, [ 'looks', 'page', 'page', 'regular' ] );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const area = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.group === 'page' } )[0];
	const byClass = function( name ) { return findAll( area, function( n ) { return String( n.className ).split(' ').indexOf( name ) !== -1 } ) };
	const sectionBoxes = function() { return findAll( area, function( n ) { return n.dataset !== undefined && n.dataset.section !== undefined } ) };
	const keysOf = function( key ) {

		const box = sectionBoxes().find( function( n ) { return n.dataset.section === key } );

		return box === undefined ? '' : findAll( box, function( n ) { return n.dataset !== undefined && n.dataset.key !== undefined && ( n.tagName === 'INPUT' || n.tagName === 'SELECT' ) } ).map( function( n ) { return n.dataset.key.replace( 'page/', '' ) } ).join('+');
	};
	const fmt = w.h.ui.format;
	const only = findAll( w.mount, function( n ) { return n.id === 'theme-lab-page-only' } )[0];

	check( 'a feature that brings tokens to the page has a heading of its own with its name, behind the headings of the kernel and in the order the server lists the features: Reveal, Drift', byClass('nino-admin-accordion-label').map( function( n ) { return n.textContent } ).join() === [ T('page/section/size'), T('page/section/text'), T('page/section/shape'), T('page/section/gradient'), 'Reveal', 'Drift' ].join()
		&& sectionBoxes().map( function( n ) { return n.dataset.section } ).join() === 'size,text,shape,gradient,feature-reveal,feature-drift' );
	check( '...each heading of a feature says where its tokens come from, "from feature <name>", and the headings of the kernel say nothing of the kind', byClass('nino-admin-accordion-badge').filter( function( n ) { return n.textContent !== '' } ).map( function( n ) { return n.textContent } ).join() === [ fmt( T('page/section/feature'), 'Reveal' ), fmt( T('page/section/feature'), 'Drift' ) ].join()
		&& T('page/section/feature').indexOf('%s') !== -1 );
	check( '...the tokens of a feature stand under its heading in the order of the list, and under no other', keysOf('feature-reveal') === 'reveal-image+reveal-pace' && keysOf('feature-drift') === 'drift-pace' && [ 'size', 'text', 'shape', 'gradient' ].every( function( key ) { return keysOf( key ).indexOf('reveal') === -1 && keysOf( key ).indexOf('drift') === -1 } ) );
	check( 'the four fields of a form are under Shape and motion, with the radius; the gradients have a heading of their own, Gradients: the switch, the angle, the start and the end of each, in the order of the list - and none stands under Other', keysOf('shape') === 'radius+field-radius+field-line+field-height+field-fill'
		&& keysOf('gradient') === 'gradient-1+gradient-1-angle+gradient-1-start+gradient-1-end+gradient-2' && keysOf('other') === '' && T('page/section/gradient') !== T('page/section/other') );
	check( '"Only set" counts the fields that are shown: the value of the theme that has no field - the token of a feature that is off - is not counted, the two with a field are', only.textContent === ONLY( 2 ) );

	fire( only, 'click' );

	const shown = findAll( area, function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-token') !== -1 && n.hidden !== true } );

	check( '...and the switch lists exactly those two fields', shown.length === 2 && only.textContent === ONLY( 2 ) );

	// A style of the page has the same headings
	const look = world();

	look.open( PAGE_ANSWER( [ PAGE_NARROW( { tokens : [] } ) ], undefined, { tokens : ( function() { const held = TOKENS(); held[0].components[0].tokens.push( ...extra ); return held } )() } ), [ 'looks', 'page', 'page', 'narrow' ] );

	// The switch of a style of the page counts the fields that are shown: a value of the style that has no field is not counted
	const held = world();

	held.open( PAGE_ANSWER( [ PAGE_NARROW( { tokens : { radius : '1rem', 'reveal-image' : 'fade', 'gone-token' : '3' } } ) ], undefined, { tokens : ( function() { const held = TOKENS(); held[0].components[0].tokens.push( ...extra ); return held } )() } ), [ 'looks', 'page', 'page', 'narrow' ] );

	check( 'the switch "Only set" of a style of the page counts the fields that are shown - radius and the token of the feature - and not the value that has no field', findAll( held.mount, function( n ) { return n.id === 'theme-lab-tokens-only-page-page-narrow' } )[0]?.textContent === ONLY( 2 ) );
	check( 'the editor of a style of the page has them as well: the heading of each feature with its sign, and the fields of a form under Shape and motion', pageField( look, 'narrow', 'reveal-image' ) !== undefined && text( look.mount ).indexOf( fmt( T('page/section/feature'), 'Drift' ) ) !== -1
		&& findAll( look.mount, function( n ) { return n.dataset !== undefined && n.dataset.section === 'shape' } ).some( function( box ) { return findAll( box, function( n ) { return n.dataset !== undefined && n.dataset.key === 'page/page.narrow/field-fill' } ).length === 1 } ) );
}

{
	// The switch of a gradient of the page: the label of the lab, the sentence that the brand has the last word, and - where the brand has turned the gradient off - the note at the switch, with the field left as it is
	const extra = [
		{ key : 'gradient-1', token : '--page-gradient-1', label : 'Gradient 1', kind : 'choice', default : 'initial', options : [ [ 'initial', 'On' ], [ 'none', 'Off' ] ] },
		{ key : 'gradient-1-angle', token : '--page-gradient-1-angle', label : 'Gradient 1 angle', kind : 'number', default : '135', min : 0, max : 360, step : 1 },
		{ key : 'gradient-2', token : '--page-gradient-2', label : 'Gradient 2', kind : 'choice', default : 'initial', options : [ [ 'initial', 'On' ], [ 'none', 'Off' ] ] },
	];
	const answerOf = function( project ) {

		const answer = ANSWER( project === undefined ? {} : { project : project } );

		answer.tokens[0].components[0].tokens.push( ...extra );

		return answer;
	};
	const holderOf = function( w, key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const tokenHolder = function( w, key ) {

		let node = holderOf( w, key );

		while( node !== undefined && String( node.className ).split(' ').indexOf('theme-lab-token') === -1 )
			node = node.parentNode;

		return node;
	};
	const labelOf = function( w, key ) {

		const id = holderOf( w, key ).getAttribute('aria-labelledby');

		return findAll( w.mount, function( n ) { return n.id === id } )[0].textContent;
	};
	// Whether the switch has the note and the note is shown: a switch with no note is false, a note that is hidden is false
	const noteShown = function( w, key ) {

		const note = findAll( tokenHolder( w, key ), function( n ) { return n.textContent === T('page/gradient/brand-off') } )[0];

		return note !== undefined && note.hidden !== true;
	};
	const noteHeld = function( w, key ) { return findAll( tokenHolder( w, key ), function( n ) { return n.textContent === T('page/gradient/brand-off') } ).length === 1 };
	const hintsOf = function( w, key ) { return findAll( tokenHolder( w, key ), function( n ) { return n.textContent === T('page/gradient/hint') } ).length };
	const fmt = function( w, key, n ) { return w.h.ui.format( T( key ), n ) };

	const w = world();

	w.open( answerOf(), [ 'looks', 'page', 'page', 'regular' ] );
	check( 'the switch of a gradient says "on this website" with the number of the gradient, in the base style of the page: the label of the lab, not the one of the kernel', labelOf( w, 'page/gradient-1' ) === fmt( w, 'page/gradient/switch', 1 ) && labelOf( w, 'page/gradient-2' ) === fmt( w, 'page/gradient/switch', 2 )
		&& labelOf( w, 'page/gradient-1' ) !== labelOf( w, 'page/gradient-2' ) && T('page/gradient/switch').indexOf('%s') !== -1 );
	check( '...the angle keeps the label of the kernel, and the field of the switch stays a choice of two words', labelOf( w, 'page/gradient-1-angle' ).indexOf('Gradient 1 angle') === 0 && holderOf( w, 'page/gradient-1' ).tagName === 'SELECT' );
	check( 'a sentence under each switch says that the brand has the last word, and under no other field', hintsOf( w, 'page/gradient-1' ) === 1 && hintsOf( w, 'page/gradient-2' ) === 1 && hintsOf( w, 'page/gradient-1-angle' ) === 0 && T('page/gradient/hint') !== T('page/gradient/brand-off') );
	check( 'the brand has turned nothing off: no note at either switch is shown', noteHeld( w, 'page/gradient-1' ) === true && noteShown( w, 'page/gradient-1' ) === false && noteHeld( w, 'page/gradient-2' ) === true && noteShown( w, 'page/gradient-2' ) === false );

	const off = world();

	off.open( answerOf( { 'gradient-1-off' : 'none' } ), [ 'looks', 'page', 'page', 'regular' ] );
	check( 'the brand has turned gradient 1 off: its switch has the note, gradient 2 has none', noteShown( off, 'page/gradient-1' ) === true && noteHeld( off, 'page/gradient-2' ) === true && noteShown( off, 'page/gradient-2' ) === false );
	check( '...and the switch is no error and no blocked field: it can be set', holderOf( off, 'page/gradient-1' ).disabled !== true && ( function() {
		holderOf( off, 'page/gradient-1' ).value = 'none';
		fire( holderOf( off, 'page/gradient-1' ), 'change' );
		return JSON.parse( off.h.admin['theme-lab'].model.state.files['parts/page/part.json'] ).tokens['gradient-1'] === 'none';
	} )() );

	const other = world();

	other.open( answerOf( { 'gradient-2-off' : 'initial', 'gradient-1-off' : 'none' } ), [ 'looks', 'page', 'page', 'regular' ] );
	check( 'only the word none of the brand is a no: another word at the key says nothing', noteHeld( other, 'page/gradient-2' ) === true && noteShown( other, 'page/gradient-2' ) === false && noteShown( other, 'page/gradient-1' ) === true );

	// The same in a style of the page
	const look = world();

	look.open( PAGE_ANSWER( [ PAGE_NARROW( { tokens : [] } ) ], undefined, { tokens : ( function() { const held = TOKENS(); held[0].components[0].tokens.push( ...extra ); return held } )(), project : { 'gradient-2-off' : 'none' } } ), [ 'looks', 'page', 'page', 'narrow' ] );
	check( 'in a style of the page the switch has the label and the sentence as well, and the note where the brand has said no', labelOf( look, 'page/page.narrow/gradient-1' ) === fmt( look, 'page/gradient/switch', 1 ) && hintsOf( look, 'page/page.narrow/gradient-1' ) === 1
		&& noteShown( look, 'page/page.narrow/gradient-2' ) === true && noteHeld( look, 'page/page.narrow/gradient-1' ) === true && noteShown( look, 'page/page.narrow/gradient-1' ) === false );
	check( 'in a style of the page the gradients have their heading too', findAll( look.mount, function( n ) { return n.dataset !== undefined && n.dataset.section === 'gradient' } ).length > 0 && findAll( look.mount, function( n ) { return n.dataset !== undefined && n.dataset.section === 'other' } ).length === 0 );

	// A token of a feature whose key reads like a switch is no switch of the page: it keeps the label of the list and has no sentence
	const mine = ANSWER();

	mine.tokens[0].components[0].tokens.push( { key : 'gradient-1', token : '--page-gradient-1', label : 'Mine', kind : 'choice', default : 'a', options : [ [ 'a', 'A' ], [ 'b', 'B' ] ], feature : { key : 'gradient', name : 'Gradient' } } );

	const feat = world();

	feat.open( mine, [ 'looks', 'page', 'page', 'regular' ] );
	check( 'a token of a feature with the key of a switch keeps its label and gets no sentence of the brand', labelOf( feat, 'page/gradient-1' ) === 'Mine' && hintsOf( feat, 'page/gradient-1' ) === 0 && noteHeld( feat, 'page/gradient-1' ) === false );

	// The hint of a token of a feature stands behind the (?) at the name of its field, in every kind a token of the page has: the sentence is in the document, the field is described by it and named by the words alone
	const SAID = 'What this does, in one sentence.';
	const kinds = [
		{ key : 'mine-choice', kind : 'choice', default : 'a', options : [ [ 'a', 'A' ], [ 'b', 'B' ] ] },
		{ key : 'mine-number', kind : 'number', default : '2', min : 1, max : 8, step : 1 },
		{ key : 'mine-length', kind : 'length', default : '1rem' },
		{ key : 'mine-text', kind : 'text', default : '100%' },
		{ key : 'mine-quiet', kind : 'text', default : '100%' },
	];
	const hinted = ANSWER();

	kinds.forEach( function( one ) {
		hinted.tokens[0].components[0].tokens.push( Object.assign( { token : '--page-'+ one.key, label : 'Own '+ one.key, feature : { key : 'mine', name : 'Mine' } }, one, one.key === 'mine-quiet' ? {} : { hint : SAID } ) );
	} );

	const helped = world();

	helped.open( hinted, [ 'looks', 'page', 'page', 'regular' ] );

	const helpOf = function( key ) { return findAll( tokenHolder( helped, 'page/'+ key ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-help') !== -1 } )[0] };
	const buttonOf = function( key ) { return findAll( helpOf( key ), function( n ) { return n.tagName === 'BUTTON' } )[0] };
	const namedBy = function( key ) { return findAll( helped.mount, function( n ) { return n.id === holderOf( helped, 'page/'+ key ).getAttribute('aria-labelledby') } )[0] };
	const sentenceOf = function( key ) { return findAll( helpOf( key ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-help-text') !== -1 } )[0] };

	kinds.filter( function( one ) { return one.key !== 'mine-quiet' } ).forEach( function( one ) {

		const field = holderOf( helped, 'page/'+ one.key );

		check( 'a token of a feature with a hint has the (?) at its name and the sentence in the document, whatever its kind - '+ one.kind, helpOf( one.key ) !== undefined && sentenceOf( one.key ).textContent === SAID && buttonOf( one.key ).getAttribute('aria-expanded') === 'false'
			&& buttonOf( one.key ).getAttribute('aria-label') === helped.h.ui.format( helped.h.ui.text('/_admin/common/label/help-for'), 'Own '+ one.key ) );
		check( '...the field is described by the sentence and named by the words of the name alone, the sentence and the (?) are no part of its name', ( field.getAttribute('aria-describedby') ?? '' ).split(' ').indexOf( sentenceOf( one.key ).id ) !== -1
			&& namedBy( one.key ) !== undefined && findAll( namedBy( one.key ), function( n ) { return n === helpOf( one.key ) } ).length === 0 && namedBy( one.key ).parentNode !== null && findAll( namedBy( one.key ).parentNode, function( n ) { return n === helpOf( one.key ) } ).length === 1 );
		fire( buttonOf( one.key ), 'click' );
		check( '...and a press on the (?) opens the sentence and leaves the focus where it was', buttonOf( one.key ).getAttribute('aria-expanded') === 'true' && helpOf( one.key ).dataset.open === 'true' );
		fire( buttonOf( one.key ), 'click' );
		// A press on the (?) reaches the box of the name by bubbling: only a press on the words focuses the field
		buttonOf( one.key ).focus();
		fire( helpOf( one.key ).parentNode, 'click' );
		check( '...a press that reaches the box of the name from the (?) does not focus the field, a press on the words does', helped.h.doc.activeElement === buttonOf( one.key ) && ( fire( namedBy( one.key ), 'click' ), helped.h.doc.activeElement === field ) );
	} );

	check( 'a token of a feature with no hint has no (?) and no sentence, and its field has no description', helpOf('mine-quiet') === undefined && ( holderOf( helped, 'page/mine-quiet' ).getAttribute('aria-describedby') ?? '' ) === '' && namedBy('mine-quiet') !== undefined );
	check( 'a token of the kernel has none either', findAll( tokenHolder( helped, 'page/radius' ), function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-help') !== -1 } ).length === 0 );

	// The draft is laid over a theme that moved: the list the server answers then has the labels of the kernel, and a style of the page that is opened after it has the switch worded as the lab words it
	const moreTokens = function() { const held = TOKENS(); held[0].components[0].tokens.push( ...extra ); return held };
	const adopt = world();

	adopt.open( PAGE_ANSWER( [ PAGE_NARROW( { tokens : [] } ) ], undefined, { tokens : moreTokens() } ), [ 'looks', 'page', 'page', 'regular' ] );
	adopt.rest();
	adopt.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	typeInto( pageField( adopt, 'regular', 'gradient-1-angle' ), '45' );
	adopt.rest();
	adopt.answer( 409, { code : 'theme-lab_changed' } );
	adopt.press( OVERWRITE );
	adopt.answer( 200, PAGE_ANSWER( [ PAGE_NARROW( { tokens : [] } ) ], undefined, { stamp : 'stamp-9', tokens : moreTokens() } ) );
	adopt.h.router.go( 'theme-lab', [ 'looks', 'page', 'page', 'narrow' ] );
	adopt.h.admin['theme-lab'].showCurrent();
	check( 'a theme that moved and is read anew: a style of the page opened after it has the switch with the label of the lab', labelOf( adopt, 'page/page.narrow/gradient-1' ) === fmt( adopt, 'page/gradient/switch', 1 ) && adopt.h.admin['theme-lab'].model.state.stamp === 'stamp-9' );
}

{
	// The editor of a style of the page: the tokens of the page in the entry of the style, an empty field names the base style, the base style's own fields write the tokens of the part
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW( { tokens : [] } ) ] ), [ 'looks', 'page', 'page', 'narrow' ] );

	check( 'the editor of the style has the fields of the tokens of the page, under the headings of the page', pageField( w, 'narrow', 'radius' ) !== undefined && text( w.mount ).indexOf( T('page/section/shape') ) !== -1 );
	check( 'an empty field names the value of the base style', pageField( w, 'narrow', 'radius' ).placeholder === w.h.ui.format( T('token/default/ground'), '.375rem' ) );
	typeInto( pageField( w, 'narrow', 'radius' ), '2rem' );

	let part = pagePart( w );

	check( 'a value typed into it is the token of the style in the part.json of the page, and the tokens of the part are not changed', part !== null && part.looks.page.narrow.tokens.radius === '2rem' && part.tokens === undefined );

	w.h.router.go( 'theme-lab', [ 'looks', 'page', 'page', 'regular' ] );
	w.h.admin['theme-lab'].showCurrent();
	typeInto( pageField( w, 'regular', 'radius' ), '.5rem' );
	part = pagePart( w );
	check( 'the base style\'s field writes the tokens of the part and leaves the style as it was', part.tokens.radius === '.5rem' && part.looks.page.narrow.tokens.radius === '2rem' );
	check( 'the empty field of the style names what the base style has after the change', pageField( w, 'narrow', 'weight-title' ).placeholder === w.h.ui.format( T('token/default/ground'), '700' ) && pageField( w, 'narrow', 'radius' ).value === '2rem' );
}

{
	// A style of the page has directions as a style of a component has: the tab Details has the list of ticks beside the switch Hidden, a tick is the draft in the order of the list, and a change of the label keeps them
	const WORDS = [ 'clear', 'soft', 'sharp', 'editorial', 'fine', 'poster', 'playful', 'technical', 'classic', 'modern' ];
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW( { directions : [ 'clear', 'soft' ] } ), PAGE_DARK() ], undefined, { directions : WORDS } ), [ 'looks', 'page', 'page', 'narrow', 'details' ] );

	const model = w.h.admin['theme-lab'].model;
	const pane = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.part === 'details' && n.parentNode !== undefined && n.parentNode.dataset !== undefined && n.parentNode.dataset.look === 'narrow' } )[0];
	const ticks = function() { return findAll( pane, function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' && WORDS.indexOf( n.value ) !== -1 } ) };
	const ticked = function() { return ticks().filter( function( n ) { return n.checked === true } ).map( function( n ) { return n.value } ).join() };

	check( 'a style of the page has the switch Hidden and the list of ticks for directions, one for each word of the server, the ones of the style ticked', pane !== undefined && findAll( pane, function( n ) { return n.tagName === 'FIELDSET' && text( n ).indexOf( T('looks/directions') ) !== -1 } ).length === 1
		&& ticks().map( function( n ) { return n.value } ).join() === WORDS.join() && ticked() === 'clear,soft' && text( pane ).indexOf( T('looks/hidden/help') ) !== -1 );
	check( '...and the draft is the theme\'s', pagePart( w ) === null && model.isDirty() === false );

	ticks().find( function( n ) { return n.value === 'modern' } ).checked = true;
	fire( ticks().find( function( n ) { return n.value === 'modern' } ), 'change' );
	check( 'a tick is the draft: the entry has the words in the order of the list', pagePart( w ).looks.page.narrow.directions.join() === 'clear,soft,modern' && model.isDirty() === true && ticks().filter( function( n ) { return n.disabled === true } ).length === 7 );

	const labelEn = findAll( pane, function( n ) { return n.tagName === 'INPUT' && n.dataset !== undefined && String( n.dataset.key ).indexOf( 'theme-lab-look-label-page-page-narrow' ) === 0 && n.dataset.locale === 'en_US' } )[0];

	typeInto( labelEn, 'Narrow, edited' );
	check( 'a label that is changed keeps the directions: the entry of the draft has the new label and the same words', pagePart( w ).looks.page.narrow.label.en_US === 'Narrow, edited' && pagePart( w ).looks.page.narrow.directions.join() === 'clear,soft,modern' );

	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.save( function() {} );
	const saved = w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', parts : { page : '{}' }, looks : LOOKS(), uses : USES() } );

	check( 'the save sends the part.json of the page with the directions of the style, the label changed and no directions on a style that has none', JSON.parse( saved.payload.files['parts/page/part.json'] ).looks.page.narrow.directions.join() === 'clear,soft,modern'
		&& JSON.parse( saved.payload.files['parts/page/part.json'] ).looks.page.narrow.label.en_US === 'Narrow, edited' && JSON.parse( saved.payload.files['parts/page/part.json'] ).looks.page.dark.directions === undefined );
}

{
	// The menu of a style of the page copies it into the look pool: the group is the page, as the component is
	const w = world();
	const told = [];

	w.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page' ] );
	w.h.ui.say = function( words ) { told.push( words ) };
	w.requests.length = 0;
	fire( styleItem( pageRow( w, 'narrow' ), T('looks/pool') ), 'click' );
	check( 'a press sends the group page, the component page and the word on the stamp', w.requests.length === 1 && w.requests[0].action === 'theme-lab/lookpool-copy' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'page', component : 'page', look : 'narrow', over : false } ) );
	w.reply( 'theme-lab/lookpool-copy', 200, { key : 'page-narrow', replaced : false } );
	check( 'the answer is said: a look of the page, not of a component that is called page', told.length === 1 && told[0] === w.h.ui.format( T('lookpool/copied/page'), 'narrow' ) && told[0].indexOf('component') === -1 );
	fire( styleItem( pageRow( w, 'narrow' ), T('looks/pool') ), 'click' );
	w.reply( 'theme-lab/lookpool-copy', 409, { error : 'x', code : 'theme-lab_pool_look_ask', params : [ 'page-narrow' ], key : 'page-narrow', held : { own : true, labels : { en_US : 'Old narrow' } } } );
	check( 'the question of a key the pool holds names the page: the look of the page is copied, and the look that is replaced is named', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('lookpool/copy/message/page'), 'narrow' ) ) !== -1 && text( w.dialog() ).indexOf( w.h.ui.format( T('lookpool/copy/over/own'), 'page-narrow', 'Old narrow' ) ) !== -1
		&& text( w.dialog() ).indexOf('component') === -1 );
	w.press( T('lookpool/copy/yes/over') );
	w.reply( 'theme-lab/lookpool-copy', 200, { key : 'page-narrow', replaced : true } );
	check( 'the answer of a replaced entry names the page too', told.length === 2 && told[1] === w.h.ui.format( T('lookpool/copied/over/page'), 'narrow' ) && told[1].indexOf('component') === -1 );
}

{
	// Duplicating a style of the page: the copy has the directions of its source, is not hidden, and the source keeps its own
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW( { directions : [ 'clear', 'soft' ] } ) ], undefined, { directions : [ 'clear', 'soft', 'sharp' ] } ), [ 'looks', 'page' ] );
	fire( styleItem( pageRow( w, 'narrow' ), T('looks/duplicate') ), 'click' );
	w.press( T('looks/create/submit') );

	const copied = pagePart( w );

	check( 'a copy of a style of the page has the directions of the style it copies, and the style keeps its own', copied !== null && Object.keys( copied.looks.page ).length === 2 && copied.looks.page['narrow-2'] !== undefined
		&& copied.looks.page['narrow-2'].directions.join() === 'clear,soft' && copied.looks.page.narrow.directions.join() === 'clear,soft' && copied.looks.page['narrow-2'].hidden === undefined );
}

{
	// The tab Details: the label, the ground in the words of the lab, the switch Hidden
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page', 'page', 'narrow', 'details' ] );

	const model = w.h.admin['theme-lab'].model;
	const pane = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.part === 'details' && n.parentNode !== undefined && n.parentNode.dataset !== undefined && n.parentNode.dataset.look === 'narrow' } )[0];
	const select = findAll( pane, function( n ) { return n.tagName === 'SELECT' } )[0];
	const hidden = findAll( pane, function( n ) { return n.tagName === 'INPUT' && n.type === 'checkbox' } )[0];

	check( 'the details have the label, the ground with the words of the lab for the grounds of the kernel but none, and the switch Hidden, off', select !== undefined && hidden !== undefined && hidden.checked === false
		&& Array.from( select.options ?? select.children ).map( function( o ) { return o.textContent.trim() } ).join() === [ T('looks/ground/none') ].concat( PAGE_GROUNDS.map( function( ground ) { return ground.word } ).map( function( ground ) { return T('page/ground/'+ ground)+ ' ('+ ground+ ')' } ) ).join()
		&& text( pane ).indexOf( T('page/ground/help') ) !== -1 && text( pane ).indexOf( T('looks/hidden/help') ) !== -1 );
	hidden.checked = true;
	fire( hidden, 'change' );
	check( 'the switch writes hidden: true into the entry of the style in the draft, and the list says it', pagePart( w ).looks.page.narrow.hidden === true && model.isDirty() === true );
	hidden.checked = false;
	fire( hidden, 'change' );
	check( 'the switch back leaves the draft: the entry is the theme\'s', model.state.files['parts/page/part.json'] === undefined && model.isDirty() === false );
	select.value = 'dark';
	fire( select, 'change' );
	check( 'a ground chosen is in the entry', pagePart( w ).looks.page.narrow.ground === 'dark' );
}

{
	// The css of a style of the page is asked of the rule with its word; what it finds stays out of the draft, what it takes goes to the file of the style
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page', 'page', 'narrow', 'css' ] );

	const model = w.h.admin['theme-lab'].model;
	const area = findAll( w.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'look-css-page-page-narrow' } )[0];

	check( 'the field of the css of the style has the css of the file and can be typed in', area !== undefined && area.value === '.page--look-narrow .section { padding: 0; }\n' && area.readOnly !== true );
	typeInto( area, '.section { padding: 1rem; }' );
	w.rest();

	const asked = w.requests.find( function( r ) { return r.action === 'theme-lab/css' } );

	check( 'the rule is asked with the group, the word of the style and the css', asked !== undefined && JSON.stringify( asked.payload ) === JSON.stringify( { group : 'page', look : 'narrow', css : '.section { padding: 1rem; }' } ) );
	w.reply( 'theme-lab/css', 200, { findings : [ { code : 'page-look', params : [ 'narrow', '.section' ], line : 1, text : 'has a selector that does not start with the class .page--look-narrow of its look: .section' } ] } );
	check( 'a finding is said at the field in the words of the lab, with its line, and the css is not in the draft; Save waits', text( w.mount ).indexOf( w.h.ui.format( T('css/why/page-look'), 'narrow', '.section' ) ) !== -1 && model.state.files['parts/page/looks/page.narrow.css'] === undefined && Object.keys( model.state.blocks ).some( function( key ) { return model.state.blocks[key] !== '' } ) );
	typeInto( area, '.page--look-narrow .section { padding: 1rem; }' );
	w.rest();
	w.reply( 'theme-lab/css', 200, { findings : [] } );
	check( 'a css that keeps the rule goes into the draft as the file of the style', model.state.files['parts/page/looks/page.narrow.css'] === '.page--look-narrow .section { padding: 1rem; }' );

	// The css of the base style of a group is asked as it was: no word of a style
	const base = world();

	base.open( PAGE_ANSWER( [ PAGE_NARROW() ], undefined, { partList : PART_LIST() } ), [ 'looks', 'section', 'section-wrap', 'band', 'css' ] );

	const bandArea = findAll( base.mount, function( n ) { return n.tagName === 'TEXTAREA' && n.dataset !== undefined && n.dataset.key === 'look-css-section-section-wrap-band' } )[0];

	base.rest();
	base.requests.length = 0;
	typeInto( bandArea, '.section-wrap--look-band { gap: 1rem; }' );
	base.rest();
	check( 'the css of a style of a component is asked with its group and no word of a look', JSON.stringify( base.requests.find( function( r ) { return r.action === 'theme-lab/css' } ).payload ) === JSON.stringify( { group : 'section', css : '.section-wrap--look-band { gap: 1rem; }' } ) );
}

{
	// The standard style of the page: Make default writes standard.page, on the base style it takes the choice away
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page' ] );
	fire( styleItem( pageRow( w, 'narrow' ), T('looks/standard/set') ), 'click' );
	check( 'Make default on a style writes standard.page in the part.json of the page', JSON.stringify( pagePart( w ).standard ) === JSON.stringify( { page : 'narrow' } ) && styleMarks( pageRow( w, 'narrow' ) ).join() === T('looks/mark/standard') );
	fire( pageButton( w, 'standard', 'regular' ), 'click' );
	check( '...and on the base style takes it away: the draft is the working theme\'s', w.h.admin['theme-lab'].model.state.files['parts/page/part.json'] === undefined && w.h.admin['theme-lab'].model.isDirty() === false );
}

{
	// The preview is asked for the page in the style whose editor is open
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page' ] );

	const model = w.h.admin['theme-lab'].model;
	const address = function() { return model.addressOf('nino-preview=tok') };
	const frame = function() { return String( model.state.view.split.frame.attributes.src ?? model.state.view.split.frame.src ) };

	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	check( 'with the list of the styles open the preview is asked for no style: each page is drawn in its own choice', address() === '/site/?nino-preview=tok' && model.state.look === '' );
	w.requests.length = 0;
	w.h.router.go( 'theme-lab', [ 'looks', 'page', 'page', 'narrow' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the editor of a style asks for the page in that style: the query has nino-preview-look with its word', address() === '/site/?nino-preview=tok&nino-preview-look=narrow' && model.state.look === 'narrow' );
	w.rest();
	check( '...and the frame is loaded once more with it: the address of the frame has the query', frame().indexOf('nino-preview-look=narrow') !== -1 );
	w.h.router.go( 'theme-lab', [ 'looks', 'page', 'page', 'regular' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the editor of the base style asks for regular: the page is drawn without a style of the page, whatever it chooses or the standard is', address() === '/site/?nino-preview=tok&nino-preview-look=regular' && model.state.look === 'regular' );
	w.h.router.go( 'theme-lab', [ 'looks', 'page' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'back to the list of the styles the preview asks for none', address() === '/site/?nino-preview=tok' && model.state.look === '' );
	w.h.router.go( 'theme-lab', [ 'looks', 'page', 'page', 'narrow' ] );
	w.h.admin['theme-lab'].showCurrent();
	w.h.router.go( 'theme-lab', [ 'looks' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the table of the groups asks for none either', address() === '/site/?nino-preview=tok' );
	w.h.router.go( 'theme-lab', [ 'looks', 'page', 'page', 'narrow' ] );
	w.h.admin['theme-lab'].showCurrent();
	w.h.router.go( 'theme-lab', [ 'details' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'another area asks for none as well', address() === '/site/?nino-preview=tok' && model.state.look === '' );

	// The editor of a style of a component shows its demo as before: no word for the page
	w.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-wrap', 'band' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the editor of a style of a component asks for no style of the page', model.addressOf('nino-preview=tok').indexOf('nino-preview-look') === -1 );

	// The lab left in the editor of a style and read anew on the way back: the table is shown, and the preview is asked for no style of the page
	const away = world();

	away.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page', 'page', 'narrow' ] );
	away.rest();
	away.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	away.h.show( 'theme' );
	away.h.router.go( 'theme', [] );
	away.hide();
	away.h.show( 'theme-lab' );
	away.h.router.go( 'theme-lab', [] );
	away.h.admin['theme-lab'].showCurrent();
	away.reply( 'theme-lab/list', 200, PAGE_ANSWER( [ PAGE_NARROW() ] ) );
	check( 'a lab that was left in the editor of a style of the page and is read anew on the way back shows the table, and the preview is asked for no style of the page', away.h.router.current().parts.join() === 'looks' && away.h.admin['theme-lab'].model.state.look === '' && away.h.admin['theme-lab'].model.addressOf('nino-preview=tok') === '/site/?nino-preview=tok' );

	// A demo of a group has no page to ask it for
	w.h.router.go( 'theme-lab', [ 'looks', 'page', 'page', 'narrow' ] );
	w.h.admin['theme-lab'].showCurrent();
	model.state.page = 'demo:hero';
	check( 'the demo of a group is asked for with no style of the page', model.addressOf('nino-preview=tok') === '/site/?nino-demo=hero&nino-preview=tok' );
}

{
	// Taking a style of the page away: a style no template names and that is not the standard is a plain question; the standard says the page goes back to the base style; one that is named is the hard change with the count
	const w = world();

	w.open( PAGE_ANSWER( [ PAGE_NARROW(), PAGE_DARK( { hidden : false } ) ], 'narrow', { uses : { known : true, looks : { page : { dark : NAMED( 2, [ 'page-a', 'page-b' ] ) } }, bare : {} } } ), [ 'looks', 'page' ] );

	fire( pageButton( w, 'remove', 'narrow' ), 'click' );
	check( 'Delete on the standard style that no template names and that no page carries (the finder counts none without a style) asks in the words of the page: the style, that it is the standard style, and that the pages go back to the base style; no tick', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('page/remove/message/standard'), 'narrow' ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 0 );
	w.press( T('looks/remove/yes') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/remove' } );

	check( 'it is sent with the group page, the component page and the word, soft', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'page', component : 'page', look : 'narrow', hard : false, maintenance : false } ) );
	w.reply( 'theme-lab/remove', 200, { stamp : 'stamp-2', hard : false, state : '', maintenance : null, removed : { component : 'page', look : 'narrow' }, parts : { page : PAGE_PART( [ PAGE_DARK( { hidden : false } ) ] ) }, looks : PAGE_LOOKS( [ PAGE_DARK( { hidden : false } ) ] ), uses : { known : true, looks : { page : { dark : NAMED( 2, [ 'page-a', 'page-b' ] ) } }, bare : {} }, mode : { on : false, may : true } } );
	check( 'the answer takes the style off the list, and the standard is the base style', pageRow( w, 'narrow' ) === undefined && styleMarks( pageRow( w, 'regular' ) ).join() === T('looks/mark/standard') );

	fire( pageButton( w, 'remove', 'dark' ), 'click' );
	check( 'Delete on a style that two templates name is the hard change: the style by its word, the count and the names, the tick, and the state saved first', w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('looks/remove/used'), 'dark', 2, 'page-a, page-b' ) ) !== -1 && fieldsOf( w.dialog() ).ticks.length === 1 );
	w.press( T('looks/remove/title') );

	const hard = w.requests.filter( function( r ) { return r.action === 'theme-lab/remove' } ).pop();

	check( '...and goes out with the hard flag and the tick', hard.payload.hard === true && hard.payload.maintenance === true && hard.payload.look === 'dark' && hard.payload.group === 'page' );

	// The standard style that no template names and that pages carry - the pages that choose none - is a hard change with their count, as the standard style of a component is
	const carried = world();

	carried.open( PAGE_ANSWER( [ PAGE_NARROW(), PAGE_DARK( { hidden : false } ) ], 'narrow', { uses : { known : true, looks : { page : { dark : NAMED( 1, [ 'page-a' ] ) } }, bare : { page : NAMED( 3, [ 'page-home', 'page-contact', 'page-404' ] ) } } } ), [ 'looks', 'page' ] );
	fire( pageButton( carried, 'remove', 'narrow' ), 'click' );
	check( 'Delete on the standard style that three pages carry is the hard change: the count of the pages in the words of the page, the tick, and not the question of a routine removal', carried.dialog() !== null && text( carried.dialog() ).indexOf( carried.h.ui.format( T('page/remove/drawn'), 3, 'narrow' ) ) !== -1 && fieldsOf( carried.dialog() ).ticks.length === 1 && text( carried.dialog() ).indexOf( T('page/remove/message/standard').slice( 0, 30 ) ) === -1 );
	carried.press( T('looks/remove/title') );

	const carriedSent = carried.requests.find( function( r ) { return r.action === 'theme-lab/remove' } );

	check( '...and goes out with the hard flag and the tick', carriedSent !== undefined && carriedSent.payload.hard === true && carriedSent.payload.maintenance === true && carriedSent.payload.look === 'narrow' && carriedSent.payload.group === 'page' );

	// A style that is not the standard is not carried by the pages that choose none
	fire( pageButton( carried, 'remove', 'dark' ), 'click' );
	check( 'Delete on a style that is not the standard says the one template that names it and never the count of the pages that carry the standard', carried.dialog() !== null && text( carried.dialog() ).indexOf( carried.h.ui.format( T('looks/remove/used/one'), 'dark', 1, 'page-a' ) ) !== -1 && text( carried.dialog() ).indexOf( carried.h.ui.format( T('page/remove/drawn'), 3, 'dark' ) ) === -1 );

	const unknown = world();

	unknown.open( PAGE_ANSWER( [ PAGE_NARROW() ], undefined, { uses : { known : false, looks : {}, bare : {} } } ), [ 'looks', 'page' ] );
	check( 'where nobody answers what the pages name nothing is said of it, and a removal is hard', text( unknown.mount ).indexOf( T('page/hits/unknown') ) !== -1 );
	fire( pageButton( unknown, 'remove', 'narrow' ), 'click' );
	check( '...and says it does not know the pages', unknown.dialog() !== null && text( unknown.dialog() ).indexOf( unknown.h.ui.format( T('looks/remove/unknown'), 'narrow' ) ) !== -1 );

	// A draft that stands makes it wait
	const dirty = world();

	dirty.open( PAGE_ANSWER( [ PAGE_NARROW() ] ), [ 'looks', 'page' ] );
	dirty.h.admin['theme-lab'].model.change( 'theme.css', '.x { color: red }\n' );
	check( 'a draft that stands turns Delete of a style of the page off, with the reason at the button', pageButton( dirty, 'remove', 'narrow' ).disabled === true && pageButton( dirty, 'remove', 'narrow' ).title === T('looks/remove/wait') );
}

{
	// Saving: the files are the part.json of the page and the css file of the style - no file for a style that is a label
	const w = world();

	w.open( PAGE_ANSWER( [] ), [ 'looks', 'page' ] );

	const model = w.h.admin['theme-lab'].model;

	fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-look-create-page-page' } )[0], 'click' );

	const fields = fieldsOf( w.dialog() );

	typeInto( fields.inputs[0], 'narrow' );
	typeInto( fields.inputs[1], 'Narrow' );
	typeInto( fields.inputs[2], 'Schmal' );
	w.press( T('looks/create/submit') );
	typeInto( pageField( w, 'narrow', 'radius' ), '1rem' );
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	model.save( function() {} );

	const saved = w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', parts : { page : '{}' }, looks : PAGE_LOOKS( [ PAGE_NARROW( { css : '' } ) ] ), uses : { known : true, looks : {}, bare : {} } } );

	check( 'the save sends the part.json of the page with the style, its label and its token, and nothing else', Object.keys( saved.payload.files ).join() === 'parts/page/part.json' && JSON.parse( saved.payload.files['parts/page/part.json'] ).looks.page.narrow.tokens.radius === '1rem' );
	check( 'the answer is the working theme: nothing is in the draft, and the style is a row of the list', model.isDirty() === false && pageRow( w, 'narrow' ) !== undefined );
}

{
	// "Import from a theme" offers the styles of the page and no part of it
	const w = world();

	w.open( PAGE_ANSWER( [] ), [ 'looks', 'page' ] );
	w.requests.length = 0;
	findAll( w.mount, function( n ) { return n.id === 'theme-lab-bar-take' } )[0].click();
	w.answer( 200, { sources : SOURCES() } );
	choose( selectOf( w, 'source' ), 'own:stock' );
	w.answer( 200, { source : { kind : 'own', key : 'stock', version : '1.1.0', name : 'Stock', license : '' }, mode : { on : false, may : true, design : false }, parts : [
		{ group : 'page', label : '', known : true, has : false, mine : [], named : 0, contract : 'kernel@^2.0', tokens : 0, css : false, standard : { page : 'wide' }, looks : [ { component : 'page', look : 'wide', label : 'Wide', taken : false, refused : '' }, { component : 'page', look : 'old', label : 'Old', taken : true, refused : '' } ] },
		{ group : 'section', label : 'Section', known : true, has : true, mine : [], named : 0, contract : 'basis@^1.0', tokens : 0, css : false, standard : {}, looks : [] },
	] } );

	const selects = [ selectOf( w, 'source' ), selectOf( w, 'what' ) ];

	const options = Array.from( selects[1].options ?? selects[1].children ).map( function( o ) { return o.value } );

	check( 'the choice of what is imported has the styles of the page, by component and word, and no part of the page', options.indexOf('look:page.wide') !== -1 && options.indexOf('look:page.old') !== -1 && options.indexOf('part:page') === -1 && options.indexOf('part:section') !== -1 );
	choose( selects[1], 'look:page.wide' );
	w.press( T('take/submit') );

	const sent = w.requests.find( function( r ) { return r.action === 'theme-lab/take' } );

	check( 'it is sent by its words - the group page, the component page and the word - and soft: no hard flag', sent !== undefined && sent.payload.group === 'page' && sent.payload.component === 'page' && sent.payload.look === 'wide' && sent.payload.hard === false && sent.payload.kind === 'own' && sent.payload.key === 'stock' );
}

// --- J3. The looks of the page in the look pool ----------------------------------------------------------------------------------

{
	// The page is a choice of the component, the first one, with the word of the page; its entries are the looks of that choice, and All counts them as it counts the rest. Direction and search work on them
	const WORDS = [ 'clear', 'soft', 'sharp', 'editorial', 'fine', 'poster', 'playful', 'technical', 'classic', 'modern' ];
	const lab = function() {

		const data = COMPONENTS();

		data.looks.push( { group : 'page', label : '', contract : 'kernel@^2.0', part : '', components : [ { component : 'page', label : '', standard : 'regular', grounds : PAGE_GROUNDS, schema : [], own : [] } ] } );

		return data;
	};
	const pool = function() {

		const data = LOOKPOOL();
		const entry = function( look, directions ) {
			return { key : 'page-'+ look, group : 'page', component : 'page', componentLabel : 'Page', look : look, labels : { en_US : look.charAt(0).toUpperCase()+ look.slice(1) }, directions : directions, own : false, covers : false, off : false, reason : '', has : false };
		};

		data.directions = WORDS.slice();
		data.entries.push( entry( 'reading', [ 'editorial', 'fine' ] ), entry( 'brand', [ 'poster', 'playful' ] ) );

		return data;
	};
	const w = looksWorld( [ 'looks' ], lab(), true, pool() );
	const f = w.h.ui.format;
	const category = function() { return lookSelect( w, 'theme-lab-looks-category' ) };
	const direction = function() { return lookSelect( w, 'theme-lab-looks-direction' ) };
	const choose = function( select, value ) { select.value = value; fire( select, 'change' ); w.rest() };
	const shown = function() { return [ 'page-reading', 'page-brand', 'section-col-frame', 'button-ghost', 'button-soft', 'button-twice', 'form-line' ].filter( function( key ) { return looksTile( w, key ) !== undefined } ).join() };

	check( 'the choice has the page in front of the components, named by the word of the page, with its count - and All counts every look, the looks of the page too',
		findAll( category(), function( n ) { return n.tagName === 'OPTION' } ).map( function( o ) { return o.textContent } ).join('|') === [ f( T('lookpool/category/all'), 7 ), f( T('lookpool/category/choice'), T('components/page'), 2 ), f( T('lookpool/category/choice'), 'Section', 1 ), f( T('lookpool/category/choice'), 'Button', 3 ) ].join('|') );
	check( 'All of the looks is a sentence of its own with the count, not the one of the categories of the blocks', T('lookpool/category/all').includes( '%d' ) === true && T('lookpool/category/all') !== T('pool/category/all') );
	check( 'every look of the page is a tile, with the page as its component', looksTile( w, 'page-reading' ) !== undefined && looksTile( w, 'page-brand' ) !== undefined && text( looksTile( w, 'page-reading' ) ).indexOf('Page') !== -1 );

	choose( category(), 'page' );
	check( 'the page chosen shows the looks of the page and no other', shown() === 'page-reading,page-brand' );
	choose( direction(), 'fine' );
	check( 'a direction narrows the looks of the page as it narrows the others', shown() === 'page-reading' );
	choose( direction(), '' );

	const search = findAll( looksIn( w ), function( n ) { return n.tagName === 'INPUT' && n.getAttribute('aria-label') === T('lookpool/search') } )[0];

	typeInto( search, 'brand' );
	w.rest();
	check( 'the search finds a look of the page by its name', shown() === 'page-brand' );
	typeInto( search, '' );
	w.rest();
	choose( category(), 'button' );
	check( 'a component chosen shows no look of the page', shown() === 'button-ghost,button-soft,button-twice' );

	// Importing a look of the page is told as a look of the page
	const take = function( key ) { return findAll( looksTile( w, key ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('pool/take') } )[0] };
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	choose( category(), 'page' );
	fire( take('page-reading'), 'click' );
	w.reply( 'theme-lab/lookpool-take', 200, { stamp : 'stamp-2', taken : { entry : 'page-reading', group : 'page', component : 'page', look : 'reading', source : { name : 'Look pool', version : '1.0.0' } } } );
	check( 'the look of the page that was imported is said as imported into the page', text( looksIn( w ) ).indexOf( f( T('lookpool/taken/page'), 'Reading' ) ) !== -1 && text( looksIn( w ) ).indexOf('component') === -1 );
	w.requests.length = 0;
	fire( take('page-brand'), 'click' );
	w.reply( 'theme-lab/lookpool-take', 409, { error : 'x', code : 'theme-lab_taken', params : [ 'brand' ], field : 'entry' } );
	check( 'the question of a look of the page that the theme has names the page', w.dialog() !== looksLightbox( w ) && w.requests.length === 0 && text( w.dialog() ).indexOf( f( T('lookpool/take/replace/page'), 'Brand' ) ) !== -1 && text( w.dialog() ).indexOf('component') === -1 );
}

{
	// The window is closed while the import of a look of the page is on its way: the answer is said in the line of the toast, as a look of the page
	const lab = COMPONENTS();

	lab.looks.push( { group : 'page', label : '', contract : 'kernel@^2.0', part : '', components : [ { component : 'page', label : '', standard : 'regular', grounds : [], schema : [], own : [] } ] } );

	const data = LOOKPOOL();

	data.entries.push( { key : 'page-reading', group : 'page', component : 'page', componentLabel : 'Page', look : 'reading', labels : { en_US : 'Reading' }, directions : [], own : false, covers : false, off : false, reason : '', has : false } );

	const w = looksWorld( [ 'looks' ], lab, true, data );
	const told = [];

	w.h.ui.say = function( words ) { told.push( words ) };
	fire( findAll( looksTile( w, 'page-reading' ), function( n ) { return n.tagName === 'BUTTON' && n.textContent.trim() === T('pool/take') } )[0], 'click' );
	fire( closeOf( w ), 'click' );
	w.reply( 'theme-lab/lookpool-take', 200, { stamp : 'stamp-2', taken : { entry : 'page-reading', group : 'page', component : 'page', look : 'reading', source : { name : 'Look pool', version : '1.0.0' } } } );
	check( 'the answer that comes after the window was closed says the look of the page as imported into the page', told.length === 1 && told[0] === w.h.ui.format( T('lookpool/taken/page'), 'Reading' ) && told[0].indexOf('component') === -1 );
}

// --- I2. the picture made of the preview -----------------------------------------------------------------------------------------
// The browser draws nothing in the stand-in: what is pinned is the way - the hidden frame, the page handed to the svg, the picture shown before anything is sent, the one request
// with the file, the answers of the upload for it - and the picture itself is seen in a browser

const tick = function() { return new Promise( function( resolve ) { setImmediate( resolve ) } ) };
const until = async function( condition ) {
	for( let i = 0; i < 200 && condition() !== true; i++ )
		await tick();
	return condition();
};

// The page the hidden frame has loaded: one image in view with a srcset, one below the fold, one of another origin, a frame, a canvas and an element with a url() in its style
const shotPage = function( log ) {

	const attrs = function( node ) {
		return { getAttribute : function( name ) { return node.attrs[name] ?? null }, setAttribute : function( name, value ) { node.attrs[name] = String( value ) }, removeAttribute : function( name ) { delete node.attrs[name] } };
	};
	const place = function( top ) { return function() { return { top : top, bottom : top + 100, left : 0, right : 100, width : 100, height : 100 } } };
	const original = function( tag, top, extra ) {
		const node = Object.assign( { tagName : tag.toUpperCase(), attrs : {}, parentNode : null, currentSrc : '', complete : true, getBoundingClientRect : place( top ), addEventListener : function() {} }, extra ?? {} );
		return Object.assign( node, attrs( node ) );
	};
	const copy = function( tag, attributes ) {
		const node = { tag : tag, attrs : Object.assign( {}, attributes ?? {} ), replacedBy : null, removed : false, replaceWith : function( other ) { node.replacedBy = other }, remove : function() { node.removed = true } };
		return Object.assign( node, attrs( node ) );
	};

	const originals = [
		original( 'img', 0, { currentSrc : 'http://localhost/site/hero-1600.jpg', attrs : { src : '/site/hero-400.jpg', srcset : 'a 400w', loading : 'lazy' } } ),
		original( 'img', 5000, { currentSrc : 'http://localhost/site/below.jpg', attrs : { src : '/site/below.jpg' } } ),
		original( 'img', 0, { currentSrc : 'http://elsewhere.test/x.jpg', attrs : { src : 'http://elsewhere.test/x.jpg' } } ),
		original( 'iframe', 0 ),
		original( 'canvas', 0, { toDataURL : function() { return 'data:image/png;base64,CANVAS' } } ),
		original( 'div', 0, { attrs : { style : 'background:url(/site/bg.jpg)' } } ),
		original( 'script', 0 ),
	];
	const copies = [
		copy( 'img', { src : '/site/hero-400.jpg', srcset : 'a 400w', loading : 'lazy' } ), copy( 'img', { src : '/site/below.jpg' } ), copy( 'img', { src : 'http://elsewhere.test/x.jpg' } ),
		copy( 'iframe', { class : 'embed' } ), copy( 'canvas', { class : 'chart' } ), copy( 'div', { style : 'background:url(/site/bg.jpg)' } ), copy( 'script' ),
	];
	const styles = [];
	const head = { appendChild : function( node ) { styles.push( node ) } };
	const clone = Object.assign( copy( 'html' ), { style : {}, firstChild : null, insertBefore : function() {}, querySelectorAll : function() { return copies }, querySelector : function() { return head } } );
	const html = Object.assign( original( 'html', 0 ), {
		querySelectorAll : function( selector ) { return selector === 'img' ? originals.filter( function( node ) { return node.tagName === 'IMG' } ) : originals },
		cloneNode : function() { return clone },
	} );
	const made = function( tag ) { const node = copy( tag ); node.textContent = ''; return node };

	log.copies = copies;
	log.originals = originals;
	log.clone = clone;
	log.styles = styles;

	return {
		documentElement : html,
		body : {},
		baseURI : 'http://localhost/site/',
		defaultView : { getComputedStyle : function( node ) { return { display : node.tagName === 'IFRAME' ? 'inline' : 'block' } } },
		styleSheets : [ { href : 'http://localhost/site/style.css', cssRules : [ { cssText : ':root { --a: 1 } @font-face { src: url(font.woff2) } .x { background: url(bg.png) }' } ] } ],
		createElement : made,
	};
};

// The panel at the area Details with the stand-ins of what a browser draws with, and the preview that loaded the draft
const shotWorld = function( options ) {

	options = options ?? {};

	const w = world();
	const log = { sent : [], toBlob : [], image : null, serialized : null, fetched : [] };

	w.open( FULL(), [ 'details' ] );
	w.rest();

	// The draft that the screen sent when it opened is answered, so that the loop is not out: the next send is the one of the press
	while( w.requests.some( function( request ) { return request.action === 'theme-lab/preview' } ) )
		w.reply( 'theme-lab/preview', 200, { token : 'abc', query : 'nino-preview=abc', ttl : 900 } );

	w.requests.length = 0;

	const box = w.h.box;

	Object.assign( box.location, { href : 'http://localhost/site/', origin : 'http://localhost' } );
	box.URL = URL;
	box.File = File;
	box.fetch = function( address ) { log.fetched.push( address ); return Promise.resolve( { ok : true, blob : function() { return Promise.resolve( new Blob( [ 'x' ], { type : 'image/jpeg' } ) ) } } ) };
	box.FileReader = function() {
		const reader = this;
		reader.readAsDataURL = function( blob ) { blob.arrayBuffer().then( function( buffer ) { reader.result = 'data:'+ blob.type+ ';base64,'+ Buffer.from( buffer ).toString('base64'); reader.onload() } ) };
	};
	box.XMLSerializer = function() { this.serializeToString = function( node ) { log.serialized = JSON.stringify( log.copies.map( function( one ) { return one.replacedBy === null ? { tag : one.tag, attrs : one.attrs, removed : one.removed } : { tag : one.replacedBy.tag, attrs : one.replacedBy.attrs } } ) ); return log.serialized } };
	box.Image = function() {
		const image = this;
		Object.defineProperty( image, 'src', { set : function( value ) { log.image = value; Promise.resolve().then( function() { if( options.svg === false ) image.onerror(); else image.onload() } ) } } );
	};

	const created = w.h.doc.createElement;

	w.h.doc.createElement = function( tag ) {

		const node = created.call( w.h.doc, tag );

		if( tag === 'canvas' ) {
			node.getContext = function() { return { fillRect : function() {}, drawImage : function() {} } };
			node.toBlob = function( done, type, quality ) {
				log.toBlob.push( [ type, quality ] );
				done( options.blob === null ? null : new Blob( [ options.blob ?? 'webp' ], { type : options.type ?? type } ) );
			};
		}

		return node;
	};

	const sendRequest = w.h.Nino.http.sendRequest;

	w.h.Nino.http.sendRequest = function( uri, method, callback, data ) { log.sent.push( data ); return sendRequest.apply( this, arguments ) };

	const live = w.h.admin['theme-lab'].model.state.view.split.frame;

	live.contentWindow = { location : { href : 'http://localhost/site/?nino-preview=old', replace : function() {}, reload : function() {} } };
	fire( live, 'load' );

	return {
		w : w, log : log, live : live,
		button : function() { return findAll( w.mount, function( n ) { return n.id === 'theme-lab-picture-make' } )[0] },
		hidden : function() { return findAll( w.h.doc.body, function( n ) { return n.tagName === 'IFRAME' && n.className === 'theme-lab-shot' } )[0] },
		// A press: the draft is sent so that the token is a fresh one, the preview loads it, and the capture loads the page of the preview in a frame of its own
		press : async function() {
			const button = this.button();
			button.click();
			w.reply( 'theme-lab/preview', 200, { token : 'abc', query : 'nino-preview=abc', ttl : 900 } );
			live.contentWindow.location.href = 'http://localhost/site/?nino-preview=abc';
			fire( live, 'load' );
			await until( () => this.hidden() !== undefined );
			return this.hidden();
		},
		// The page is loaded in the hidden frame
		load : async function( then ) {
			const hidden = this.hidden();
			hidden.contentDocument = shotPage( log );
			fire( hidden, 'load' );
			await until( then );
		},
		pictures : function() { return log.sent.filter( function( data ) { return data.action === 'theme-lab/picture' } ) },
	};
};

const picture = ( async function() {

	{
		// The button stands beside the field; with a draft it waits with the sentence, like Save as theme
		const s = shotWorld();
		const button = s.button();

		check( 'the area has the button that makes the picture of the preview, and it is ready where no draft stands', button !== undefined && button.textContent.trim() === T('details/picture/make') && button.disabled === false && button.title === '' );

		const typed = findAll( s.w.mount, function( n ) { return n.tagName === 'INPUT' && n.value === 'MIT' } )[0];

		typeInto( typed, 'X1' );
		check( 'with a draft the button waits, and says why', button.disabled === true && button.title === T('details/picture/make/wait') && s.w.h.admin['theme-lab'].model.isDirty() === true );

		button.click();
		check( 'a press that waits starts nothing: no frame, no request', s.hidden() === undefined && s.w.requests.length === 0 && s.log.sent.length === 0 );
		typeInto( typed, 'MIT' );
		check( 'the draft that is back to the working theme lets the button go on', button.disabled === false && button.title === '' );
	}

	{
		// A press: a frame of its own, hidden, with the address the preview shows; the page is handed to the svg and the picture is shown before anything is sent
		const s = shotWorld();
		const hidden = await s.press();

		check( 'a press makes one frame that is hidden from a screen reader and the keyboard, with the address the preview shows - and sends no picture', hidden !== undefined && hidden.getAttribute('aria-hidden') === 'true' && hidden.getAttribute('tabindex') === '-1' && hidden.getAttribute('src') === 'http://localhost/site/?nino-preview=abc' && s.pictures().length === 0 );
		check( 'the button waits while the picture is made', s.button().disabled === true );

		await s.load( function() { return s.w.dialog() !== null } );

		const dialog = s.w.dialog();
		const shown = dialog === null ? [] : findAll( dialog, function( n ) { return n.tagName === 'IMG' } );

		check( 'the page is loaded: the picture is shown in the dialog from a data address, in WebP at 0.82', dialog !== null && shown.length === 1 && /^data:image\/webp;base64,/.test( shown[0].src ) && JSON.stringify( s.log.toBlob ) === JSON.stringify( [ [ 'image/webp', 0.82 ] ] ) );
		check( '...the frame of the capture is gone, the button is ready and nothing was sent', s.hidden() === undefined && s.button().disabled === false && s.pictures().length === 0 );

		const svg = decodeURIComponent( s.log.image );
		const page = JSON.parse( s.log.serialized );

		check( 'the page that is drawn: the image in view has its data address and no srcset, the one below the fold has no address, the foreign one is an empty box, the frame a grey one, the canvas its pixels, the url() of a style is embedded, the script is gone', /^data:image\/svg\+xml/.test( s.log.image ) && svg.indexOf('foreignObject') !== -1
			&& /^data:image\/jpeg;base64,/.test( page[0].attrs.src ) && page[0].attrs.srcset === undefined && page[0].attrs.loading === undefined
			&& page[1].attrs.src === undefined
			&& page[2].tag === 'div' && page[2].attrs.style.indexOf('background') === -1 && page[2].attrs.style.indexOf('width:100px') !== -1
			&& page[3].tag === 'div' && page[3].attrs.style.indexOf('background:#c8c8c8') !== -1 && page[3].attrs.style.indexOf('display:inline-block') !== -1 && page[3].attrs.class === 'embed'
			&& page[4].tag === 'img' && page[4].attrs.src === 'data:image/png;base64,CANVAS'
			&& /^background:url\("data:image\/jpeg;base64,/.test( page[5].attrs.style ) && page[6].removed === true );

		const css = s.log.styles[0].textContent;

		check( 'the css: :root is written as :root, html, the url()s are embedded against the file of the sheet, animations are off', css.indexOf(':root, html { --a: 1 }') !== -1 && css.indexOf('url("data:image/jpeg;base64,') !== -1 && s.log.fetched.indexOf('http://localhost/site/font.woff2') !== -1 && s.log.fetched.indexOf('http://localhost/site/bg.png') !== -1 && css.indexOf('animation:none!important') !== -1 );
		check( 'an image in view that waits to be loaded (lazy) is loaded before the page is measured', s.log.originals[0].attrs.loading === 'eager' );
		check( 'an image of another origin is never asked for', s.log.fetched.every( function( address ) { return address.indexOf('elsewhere.test') === -1 } ) );

		// Save picture: the one request, with the stamp and the file as the browser made it; the answer is the one of an upload
		const model = s.w.h.admin['theme-lab'].model;

		check( 'the main answer is worded like the title', findAll( dialog, function( n ) { return n.tagName === 'BUTTON' } ).some( function( one ) { return one.textContent.trim() === T('details/picture/make/title') } ) );
		s.w.press( T('details/picture/make/title') );

		const sent = s.pictures();

		check( 'Save picture sends one request: the picture on the stamp, a WebP file', sent.length === 1 && s.w.requests.filter( function( request ) { return request.action === 'theme-lab/picture' } )[0].payload.stamp === 'stamp-1' && sent[0].file.type === 'image/webp' && sent[0].file.name === 'preview.webp' );

		const address = 'data:image/webp;base64,AAAA';

		s.w.reply( 'theme-lab/picture', 200, { stamp : 'stamp-9', picture : address } );
		check( 'the answer\'s stamp is the screen\'s, the picture is the one of the theme, nothing is in the draft', model.state.stamp === 'stamp-9' && model.isDirty() === false && findAll( s.w.mount, function( n ) { return n.tagName === 'IMG' && n.src === address } ).length === 1 );
	}

	{
		// Cancel and Escape send nothing
		const s = shotWorld();

		await s.press();
		await s.load( function() { return s.w.dialog() !== null } );
		s.w.press( CANCEL );
		check( 'Cancel closes the dialog and sends nothing', s.w.dialog() === null && s.pictures().length === 0 );

		await s.press();
		await s.load( function() { return s.w.dialog() !== null } );
		s.w.dialog().close();
		check( 'Escape is Cancel: nothing is sent', s.w.dialog() === null && s.pictures().length === 0 && s.w.requests.every( function( request ) { return request.action !== 'theme-lab/picture' } ) );
	}

	{
		// A screen that was drawn anew while the picture was made is no screen to show it on: no dialog, nothing sent
		const s = shotWorld();

		await s.press();
		s.w.h.admin['theme-lab'].model.state.gen++;
		await s.load( function() { return s.hidden() === undefined } );
		check( 'a screen that changed while the picture was made opens no dialog and sends nothing', s.w.dialog() === null && s.pictures().length === 0 && s.hidden() === undefined );
	}

	{
		// A page that does not load in time: the timer of the capture runs out, the field says so
		const s = shotWorld();

		await s.press();
		s.w.rest();
		await until( function() { return text( s.w.mount ).indexOf( T('details/picture/make/failed') ) !== -1 } );
		check( 'a frame that does not load in time fails the capture: the field says so, the frame is gone, no dialog', text( s.w.mount ).indexOf( T('details/picture/make/failed') ) !== -1 && s.hidden() === undefined && s.w.dialog() === null && s.pictures().length === 0 );
	}

	{
		// The refusals of the server are said as they are for an upload: the words of the code at the field, a stale stamp reads the panel anew
		const s = shotWorld();
		const model = s.w.h.admin['theme-lab'].model;

		await s.press();
		await s.load( function() { return s.w.dialog() !== null } );
		s.w.press( T('details/picture/make/title') );
		s.w.reply( 'theme-lab/picture', 400, { code : 'theme-lab_picture_type', params : [] } );
		check( 'a picture the server refuses is said at the field in the words of the code, and the screen keeps its stamp', model.state.stamp === 'stamp-1' && text( s.w.mount ).indexOf( own.en['/_admin/error/theme-lab_picture_type'] ) !== -1 );

		await s.press();
		await s.load( function() { return s.w.dialog() !== null } );
		s.w.press( T('details/picture/make/title') );
		s.w.reply( 'theme-lab/picture', 409, { code : 'theme-lab_changed' } );
		check( 'a picture made on a stale stamp: the panel is read anew', s.w.requests.length === 1 && s.w.requests[0].action === 'theme-lab/list' );
	}

	{
		// Where the browser gives a PNG for the WebP it was asked for, the PNG goes to the same action
		const s = shotWorld( { type : 'image/png' } );

		await s.press();
		await s.load( function() { return s.w.dialog() !== null } );

		const shown = findAll( s.w.dialog(), function( n ) { return n.tagName === 'IMG' } )[0];

		check( 'a PNG is shown as it is', /^data:image\/png;base64,/.test( shown.src ) );
		s.w.press( T('details/picture/make/title') );
		check( 'and sent to the same action as a file of its type', s.pictures().length === 1 && s.pictures()[0].file.type === 'image/png' && s.pictures()[0].file.name === 'preview.png' );
	}

	{
		// A picture that cannot be made: the field says so, there is no dialog and no request, the frame is gone and the button is ready
		for( const [ label, options, load ] of [
			[ 'the svg picture does not load', { svg : false }, true ],
			[ 'the canvas gives no picture', { blob : null }, true ],
			[ 'the page does not load', {}, false ],
		] ) {

			const s = shotWorld( options );

			await s.press();

			if( load === true )
				await s.load( function() { return text( s.w.mount ).indexOf( T('details/picture/make/failed') ) !== -1 } );
			else {
				fire( s.hidden(), 'error' );
				await until( function() { return text( s.w.mount ).indexOf( T('details/picture/make/failed') ) !== -1 } );
			}

			check( 'a picture that cannot be made - '+ label+ ' - is said at the field: no dialog, no request, the frame is gone', text( s.w.mount ).indexOf( T('details/picture/make/failed') ) !== -1 && s.w.dialog() === null && s.pictures().length === 0 && s.hidden() === undefined && s.button().disabled === false );
		}
	}
} )();

// --- the additions of a component ------------------------------------------------------------------------------------------------

const MOD_WORDS = { density : [ 'dense', 'airy', 'slim', 'tall' ], size : [ 'small', 'large' ], corner : [ 'square', 'round', 'pill' ], type : [ 'caps', 'bold', 'light', 'italic' ], colour : [ 'accent', 'quiet', 'ink' ], depth : [ 'shadow' ], layout : [ 'center', 'stacked', 'spread', 'columns' ], fill : [ 'dots', 'spotlight' ], line : [ 'divider', 'stripe', 'plain' ] };
// The axes as the list answers them: each with its words and the words an attribute of the component says already, word => attribute
const MOD_AXES = function( covered ) {
	return Object.keys( MOD_WORDS ).map( function( axis ) {
		return { axis : axis, words : MOD_WORDS[axis].slice(), covered : Object.fromEntries( MOD_WORDS[axis].filter( function( word ) { return ( covered ?? {} )[word] !== undefined } ).map( function( word ) { return [ word, covered[word] ] } ) ) };
	} );
};
const MOD_TEXT = function( word ) { return own.en['/_admin/theme-lab/mod-word/'+ word] };

// The group Section with the component Title: a look of its own, bold - a word the component has as a look is no addition - and two additions: caps, and large, which the attribute size of the component says
const MODDED = function() {

	const looks = LOOKS_TITLE();
	const held = JSON.parse( looks[0].part );

	held.looks = { 'section-title' : { bold : { label : { en_US : 'Bold' } } } };
	held.mods = { 'section-title' : { caps : { tokens : { 'section-title.transform' : 'uppercase' } }, large : { tokens : { 'section-title.size' : '3rem' } } } };
	looks[0].part = JSON.stringify( held );
	looks[0].components[0].own.push( { look : 'bold', label : { en_US : 'Bold' }, text : 'Bold', ground : '', tokens : [], css : '', source : false, colours : false } );
	looks[0].components[0].mods = [ { mod : 'large', axis : 'size', tokens : { 'section-title.size' : '3rem' } }, { mod : 'caps', axis : 'type', tokens : { 'section-title.transform' : 'uppercase' } } ];
	looks[0].components[0].axes = MOD_AXES( { small : 'size', large : 'size', quiet : 'tone' } );

	return looks;
};

// The answer of a lab whose group Section has the part of the looks: the tokens and the looks of the answer say the same part.json, as the server's do
const MODDED_ANSWER = function( looks ) {

	const tokens = TOKENS();

	tokens.find( function( one ) { return one.group === 'section' } ).part = looks[0].part;

	return STYLES( { looks : looks, tokens : tokens } );
};

{
	// The words of the axis Fill that set a gradient - gradient-1, gradient-2 and flat - are offered to a component with a token of the kind gradient; the others of the axis stay. A component that the server has no attribute for gets an empty map as a list ([]),
	// and the words flat and reverse of a list are no words the attribute says
	const build = function( withGradient ) {

		const looks = LOOKS_TITLE();

		looks[0].components[0].axes = MOD_AXES().map( function( axis ) {
			return Object.assign( {}, axis, { words : axis.words.concat( axis.axis === 'fill' ? [ 'gradient-1', 'gradient-2', 'flat' ] : axis.axis === 'layout' ? [ 'reverse' ] : [] ), covered : [] } );
		} );

		const answer = MODDED_ANSWER( looks );

		if( withGradient === true )
			answer.tokens.find( function( one ) { return one.group === 'section' } ).components[0].tokens.push( { key : 'section-title.gradient', token : '--section-title-gradient', label : 'Gradient of the title', kind : 'gradient', default : 'none', options : [ [ 'none', '' ], [ 'gradient-1', '' ], [ 'gradient-2', '' ] ] } );

		return answer;
	};
	const wordsOf = function( w, axis ) {

		const select = findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' && n.id === 'theme-lab-mod-axis' } )[0];

		select.value = axis;
		fire( select, 'change' );

		return findAll( w.dialog(), function( n ) { return n.tagName === 'OPTION' && n.parentNode.id === 'theme-lab-mod-word' } ).map( function( n ) { return n.value } ).join();
	};
	const dialogOf = function( answer ) {

		const w = world();

		w.open( answer, [ 'looks', 'section' ] );
		fire( findAll( w.mount, function( n ) { return n.id === 'theme-lab-mod-create-section-section-title' } )[0], 'click' );

		return w;
	};

	const plain = dialogOf( build( false ) );

	check( 'a component with no token of the kind gradient is offered the words of Fill that are no gradient: dots and spotlight', wordsOf( plain, 'fill' ) === 'dots,spotlight' );

	const drawn = dialogOf( build( true ) );

	check( 'a component with a token of the kind gradient is offered gradient-1, gradient-2 and flat as well, after the others of the axis', wordsOf( drawn, 'fill' ) === 'dots,spotlight,gradient-1,gradient-2,flat' );
	check( 'the words of the other axes are the same for both', wordsOf( plain, 'type' ) === wordsOf( drawn, 'type' ) );

	// An addition the theme holds: its row says no attribute where the server's map of the covered words is an empty list
	const held = build( true );
	const heldPart = JSON.parse( held.looks[0].part );

	heldPart.mods = { 'section-title' : { flat : { tokens : { 'section-title.size' : '3rem' } } } };
	held.looks[0].part = JSON.stringify( heldPart );
	held.looks[0].components[0].mods = [ { mod : 'flat', axis : 'fill', tokens : { 'section-title.size' : '3rem' } } ];
	held.tokens.find( function( one ) { return one.group === 'section' } ).part = held.looks[0].part;

	const rows = ( function() {

		const w = world();

		w.open( held, [ 'looks', 'section' ] );

		const box = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.component === 'section-title' && String( n.className ).split(' ').indexOf('theme-lab-mods') !== -1 } )[0];
		const row = findAll( box, function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'flat' } )[0];

		return row === undefined ? [] : findAll( row, function( n ) { return String( n.className ).indexOf('nino-admin-badge') !== -1 } ).map( function( n ) { return n.textContent } );
	} )();

	check( 'the row of a held addition flat, whose component has no covered word, says its values and no attribute', rows.length === 1 && rows[0].indexOf('function') === -1 );
	check( 'a component whose server list holds no covered words - an empty list, not a map - is offered reverse, which is no word of the list of an array', wordsOf( plain, 'layout' ).split(',').indexOf('reverse') !== -1 && wordsOf( drawn, 'layout' ).split(',').indexOf('reverse') !== -1 );
}

{
	const modsBoxOf = function( w ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.component === 'section-title' && String( n.className ).split(' ').indexOf('theme-lab-mods') !== -1 } )[0] };
	const modRowsOf = function( w ) { return findAll( modsBoxOf( w ), function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row !== undefined } ) };
	const modRow = function( w, word ) { return modRowsOf( w ).find( function( row ) { return row.dataset.row === word } ) };
	const modMarks = function( row ) { return findAll( row, function( n ) { return String( n.className ).indexOf('nino-admin-badge') !== -1 } ).map( function( n ) { return n.textContent } ) };
	const modButton = function( w, what, word ) { return findAll( w.mount, function( n ) { return n.id === 'theme-lab-mod-'+ what+ '-section-section-title-'+ word } )[0] };
	const createButton = function( w ) { return findAll( w.mount, function( n ) { return n.id === 'theme-lab-mod-create-section-section-title' } )[0] };
	const model = function( w ) { return w.h.admin['theme-lab'].model };
	const partOf = function( w ) { return JSON.parse( model( w ).state.files['parts/section/part.json'] ?? 'null' ) };
	const field = function( w, word, token ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === 'section/section-title.mod.'+ word+ '/section-title.'+ token } )[0] };
	const select = function( w, id ) { return findAll( w.dialog(), function( n ) { return n.tagName === 'SELECT' && n.id === id } )[0] };
	const optionsOf = function( node ) { return findAll( node, function( n ) { return n.tagName === 'OPTION' } ).map( function( n ) { return n.value } ) };
	// An option the dialog does not offer, put in by hand: a word the component has in the meantime is what the send is held against
	const dc_option = function( node, value ) {

		const option = node.ownerDocument !== undefined && node.ownerDocument !== null && typeof node.ownerDocument.createElement === 'function' ? node.ownerDocument.createElement('option') : element('option');

		option.value = value;
		option.textContent = value;
		node.appendChild( option );

		return true;
	};
	const tabsOf = function( w, word ) { return findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' && String( n.id ).indexOf( 'theme-lab-editor-section-section-title-'+ word+ '-' ) === 0 } ) };

	// The section under the table of the styles
	const w = world();

	w.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	check( 'a component has a section Additions under the table of its styles: its heading, the sentence that says what an addition is, a button that adds one and a table', modsBoxOf( w ) !== undefined && text( modsBoxOf( w ) ).indexOf( T('mods/title') ) !== -1 && text( w.mount ).indexOf( T('mods/hint') ) !== -1 && createButton( w ).textContent.trim() === T('mods/add') );
	check( 'the section stands after the box of the styles, not in it: the box of the styles is its neighbour, with its own rows and heads', ( function() { const kids = modsBoxOf( w ).parentNode.children; return String( kids[kids.indexOf( modsBoxOf( w ) ) - 1].className ).indexOf('theme-lab-looks-component') !== -1 && findAll( kids[kids.indexOf( modsBoxOf( w ) ) - 1], function( n ) { return String( n.className ).split(' ').indexOf('theme-lab-mods') !== -1 } ).length === 0 } )() );
	check( 'the rows are the additions of the theme in the order of the axes of the kernel, which is the order the drawing writes their classes in: large of the axis size, then caps of the axis type', modRowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'large,caps' );
	check( 'a row says the name of the word, the word itself in a code element, the axis and how many values it sets', ( function() {
		const cells = findAll( modRow( w, 'caps' ), function( n ) { return n.tagName === 'TD' } );
		const code = findAll( cells[1], function( n ) { return n.tagName === 'CODE' } );
		return text( cells[0] ).indexOf( MOD_TEXT('caps') ) !== -1 && code.length === 1 && code[0].textContent === 'caps' && cells[2].textContent.trim() === own.en['/_admin/theme-lab/mod-axis/type'] && modMarks( modRow( w, 'caps' ) ).join() === w.h.ui.format( T('mods/mark/values/one') );
	} )() );
	check( 'an addition of an axis that an attribute of the component says is marked with that attribute, and is there to be deleted', modMarks( modRow( w, 'large' ) ).join() === [ w.h.ui.format( T('mods/mark/values/one') ), w.h.ui.format( T('mods/mark/attribute'), 'size' ) ].join() && modButton( w, 'remove', 'large' ) !== undefined );
	check( 'the buttons of a row are Edit, the menu with the copy to the look pool and Delete', findAll( modRow( w, 'caps' ), function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('role') !== 'menuitem' } ).map( function( n ) { return n.id !== '' ? n.id.replace( /^theme-lab-mod-/, '' ).replace( /-section-.*$/, '' ) : n.getAttribute('aria-label') } ).join() === 'edit,more,remove' );

	// The dialog: the axes the lab offers - none of the axis an attribute says - and in each axis the words that are neither an addition nor a style of the component
	fire( createButton( w ), 'click' );
	check( 'the dialog that adds an addition has an axis and a word', w.dialog() !== null && select( w, 'theme-lab-mod-axis' ) !== undefined && select( w, 'theme-lab-mod-word' ) !== undefined );
	check( 'it offers the axes of the kernel that hold a word but the axis size, which the attribute size of the component says', optionsOf( select( w, 'theme-lab-mod-axis' ) ).join() === 'density,corner,type,colour,depth,layout,fill,line' );

	const axis = select( w, 'theme-lab-mod-axis' );

	axis.value = 'type';
	fire( axis, 'change' );
	check( 'the words of an axis are those the component has neither as an addition (caps) nor as a style (bold)', optionsOf( select( w, 'theme-lab-mod-word' ) ).join() === 'light,italic' );
	axis.value = 'corner';
	fire( axis, 'change' );
	check( 'and the words follow the axis', optionsOf( select( w, 'theme-lab-mod-word' ) ).join() === 'square,round,pill' );
	select( w, 'theme-lab-mod-word' ).value = 'pill';
	w.press( T('mods/create/submit') );
	check( 'the addition is in the draft with no value - not in the part.json - and its editor opens: the address names its word', w.dialog() === null && w.h.router.current().parts.join() === 'looks,section,section-title,pill' && partOf( w ) !== null && partOf( w ).mods['section-title'].pill === undefined );
	check( 'the editor of an addition is the tokens of its component and has no tabs - no css, no details - and the head names the component and the word', tabsOf( w, 'pill' ).length === 0 && field( w, 'pill', 'size' ) !== undefined && field( w, 'pill', 'tracking' ) !== undefined
		&& findAll( w.mount, function( n ) { return String( n.className ).indexOf('nino-admin-contextbar-title') !== -1 } )[0].textContent === 'Title · '+ MOD_TEXT('pill') );
	check( 'an addition with no value stops Save, in words', text( model( w ).state.view.bar.el ).indexOf( w.h.ui.format( T('mods/blocked'), MOD_TEXT('pill') ) ) !== -1 );
	check( 'its fields are those of a style: the empty field names the value of the base style', field( w, 'pill', 'size' ).placeholder === w.h.ui.format( T('token/default/ground'), '120%' ) );

	// A value goes into the part.json under mods, nothing else of the part
	typeInto( field( w, 'pill', 'size' ), '4rem' );
	check( 'a value of the editor is in the draft as the tokens of the addition, beside the additions the theme has, and nothing of the styles or the base tokens changed', partOf( w ).mods['section-title'].pill.tokens['section-title.size'] === '4rem' && partOf( w ).mods['section-title'].caps.tokens['section-title.transform'] === 'uppercase'
		&& partOf( w ).tokens['section-title.size'] === '120%' && partOf( w ).looks['section-title'].bold.label.en_US === 'Bold' );
	check( 'the sentence that stopped Save is gone', text( model( w ).state.view.bar.el ).indexOf( w.h.ui.format( T('mods/blocked'), MOD_TEXT('pill') ) ) === -1 );
	typeInto( field( w, 'pill', 'size' ), '' );
	check( 'a value taken back leaves the addition with no value: Save waits for a value once more, and the file of the draft has no entry for it', text( model( w ).state.view.bar.el ).indexOf( w.h.ui.format( T('mods/blocked'), MOD_TEXT('pill') ) ) !== -1 && ( partOf( w ) === null || partOf( w ).mods['section-title'].pill === undefined ) );
	typeInto( field( w, 'pill', 'size' ), '4rem' );

	// Save sends the file with the addition
	model( w ).state.view.bar.save.click();

	const saved = w.requests.filter( function( r ) { return r.action === 'theme-lab/save' } )[0];

	check( 'Save sends the part.json with the three additions', saved !== undefined && Object.keys( JSON.parse( saved.payload.files['parts/section/part.json'] ).mods['section-title'] ).sort().join() === 'caps,large,pill' );

	// The answer of the save has the additions of the theme as it was written: the draft is the working theme's
	const written = MODDED();
	const writtenPart = JSON.parse( written[0].part );

	writtenPart.mods['section-title'].pill = { tokens : { 'section-title.size' : '4rem' } };
	written[0].part = JSON.stringify( writtenPart );
	written[0].components[0].mods.splice( 1, 0, { mod : 'pill', axis : 'corner', tokens : { 'section-title.size' : '4rem' } } );
	w.reply( 'theme-lab/save', 200, { stamp : 'stamp-2', written : [ 'parts/section/part.json' ], parts : [], looks : written } );
	w.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'once the save is answered the list has the three additions of the theme, in the order of the axes, and no draft', model( w ).isDirty() === false && modRowsOf( w ).map( function( row ) { return row.dataset.row } ).join() === 'large,pill,caps' && modMarks( modRow( w, 'pill' ) ).join() === w.h.ui.format( T('mods/mark/values/one') ) );

	// Delete takes it from the draft: no question - it is the draft that holds it
	// An addition that only the draft has is taken out of it at once; one the theme has is a hard change like a style that nobody can be asked about: asked first, the state of the theme saved by the server first
	const d = world();

	d.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	fire( createButton( d ), 'click' );
	select( d, 'theme-lab-mod-axis' ).value = 'depth';
	fire( select( d, 'theme-lab-mod-axis' ), 'change' );
	d.press( T('mods/create/submit') );
	d.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	d.h.admin['theme-lab'].showCurrent();
	fire( modButton( d, 'remove', 'shadow' ), 'click' );
	check( 'Delete on an addition that only the draft has takes it out of the draft at once: no question, no request of its own, the row is gone and nothing is in the draft', d.dialog() === null && d.requests.every( function( r ) { return r.action === 'theme-lab/preview' } ) && modRow( d, 'shadow' ) === undefined && modRowsOf( d ).map( function( row ) { return row.dataset.row } ).join() === 'large,caps' && model( d ).isDirty() === false );

	typeInto( ( d.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', 'caps' ] ), d.h.admin['theme-lab'].showCurrent(), field( d, 'caps', 'size' ) ), '4rem' );
	d.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	d.h.admin['theme-lab'].showCurrent();
	fire( modButton( d, 'remove', 'caps' ), 'click' );
	check( 'Delete on an addition the theme has waits while a draft stands: the sentence says so, no dialog and no request of the removal', d.dialog() === null && d.requests.every( function( r ) { return r.action !== 'theme-lab/remove' } ) );
	model( d ).discard();
	check( 'a draft that is given up has the additions of the working theme back, with their values', modRowsOf( d ).map( function( row ) { return row.dataset.row } ).join() === 'large,caps' && model( d ).isDirty() === false );
	fire( modButton( d, 'remove', 'caps' ), 'click' );

	const asked = d.dialog();

	check( 'Delete on an addition the theme has asks first: the word and the component, that pages show the component without it, the state that is saved before - and no tick of the maintenance mode: an addition holds values alone', asked !== null && text( asked ).indexOf( d.h.ui.format( T('mods/remove/message'), MOD_TEXT('caps'), 'Title' ) ) !== -1 && text( asked ).indexOf( 'section-title' ) === -1 && fieldsOf( asked ).ticks.length === 0 );
	// What the pages write is counted for the question: the templates of the word, as a style says them, and the sentence that says it cannot be told where nobody answers
	const named = world();
	const namedUses = USES();

	namedUses.mods = { 'section-title' : { caps : NAMED( 2, [ 'page-home', 'page-contact' ] ) } };
	named.open( Object.assign( MODDED_ANSWER( MODDED() ), { uses : namedUses } ), [ 'looks', 'section' ] );
	fire( modButton( named, 'remove', 'caps' ), 'click' );
	check( 'Delete on an addition that pages write names them: the count and the templates, in the sentence of the many', named.dialog() !== null && text( named.dialog() ).indexOf( named.h.ui.format( T('mods/remove/used'), MOD_TEXT('caps'), 'Title', 2, 'page-home, page-contact' ) ) !== -1 && T('mods/remove/used') !== T('mods/remove/message') );

	const one = world();
	const oneUses = USES();

	oneUses.mods = { 'section-title' : { caps : NAMED( 1, [ 'page-home' ] ) } };
	one.open( Object.assign( MODDED_ANSWER( MODDED() ), { uses : oneUses } ), [ 'looks', 'section' ] );
	fire( modButton( one, 'remove', 'caps' ), 'click' );
	check( '...one page has the sentence of the one', one.dialog() !== null && text( one.dialog() ).indexOf( one.h.ui.format( T('mods/remove/used/one'), MOD_TEXT('caps'), 'Title', 1, 'page-home' ) ) !== -1 );

	const nobody = world();

	nobody.open( Object.assign( MODDED_ANSWER( MODDED() ), { uses : { known : false, looks : {}, bare : {}, mods : {} } } ), [ 'looks', 'section' ] );
	fire( modButton( nobody, 'remove', 'caps' ), 'click' );
	check( '...and where nobody answers it says that it cannot be checked, and still asks', nobody.dialog() !== null && text( nobody.dialog() ).indexOf( nobody.h.ui.format( T('mods/remove/unknown'), MOD_TEXT('caps'), 'Title' ) ) !== -1 );

	d.press( T('mods/remove/yes') );

	const sentRemove = d.requests.find( function( r ) { return r.action === 'theme-lab/remove' } );

	check( 'the answer sends the component and the word in mod with the hard flag and no tick, on the stamp the screen read - no look', sentRemove !== undefined && JSON.stringify( sentRemove.payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'section', component : 'section-title', mod : 'caps', hard : true } ) );

	const without = MODDED();
	const withoutPart = JSON.parse( without[0].part );

	delete withoutPart.mods['section-title'].caps;
	without[0].part = JSON.stringify( withoutPart );
	without[0].components[0].mods = without[0].components[0].mods.filter( function( one ) { return one.mod !== 'caps' } );
	d.reply( 'theme-lab/remove', 200, { stamp : 'stamp-2', hard : true, state : '20260101000000-1', maintenance : true, removed : { component : 'section-title', mod : 'caps' }, parts : { section : '{}' }, looks : without, uses : USES(), mode : { on : true, may : true } } );
	check( 'the answer takes the addition off the screen: the stamp is the new one, nothing is in the draft, and the sentence names the backup', modRow( d, 'caps' ) === undefined && modRowsOf( d ).map( function( row ) { return row.dataset.row } ).join() === 'large' && model( d ).state.stamp === 'stamp-2' && model( d ).isDirty() === false );

	// A refusal of the server is said, in the words of the removal of an addition
	const r = world();

	r.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	fire( modButton( r, 'remove', 'caps' ), 'click' );
	r.press( T('mods/remove/yes') );
	r.reply( 'theme-lab/remove', 409, { error : 'x', code : 'theme-lab_mod_hard', params : [ 'section-title.caps' ] } );
	check( 'a refusal is said with the words of its code and the addition stays', modRow( r, 'caps' ) !== undefined );

	// A word that the component has meanwhile - the dialog was open - is refused at the send: the word is in the field, and the addition is not made
	const race = world();

	race.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	fire( createButton( race ), 'click' );

	const taken = dc_option( select( race, 'theme-lab-mod-word' ), 'caps' );

	select( race, 'theme-lab-mod-word' ).value = 'caps';
	race.press( T('mods/create/submit') );
	check( 'a word that is an addition of the component already is refused in the dialog in its own words, and the dialog stays', taken === true && race.dialog() !== null && text( race.dialog() ).indexOf( race.h.ui.format( T('looks/error/mod'), 'caps' ) ) !== -1 && model( race ).isDirty() === false );

	// What Save waits for is read anew where the draft is given up: an addition with no value goes with it, and so does the sentence
	const gone = world();

	gone.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	fire( createButton( gone ), 'click' );
	select( gone, 'theme-lab-mod-axis' ).value = 'depth';
	fire( select( gone, 'theme-lab-mod-axis' ), 'change' );
	gone.press( T('mods/create/submit') );
	check( 'an addition with no value stops Save', text( model( gone ).state.view.bar.el ).indexOf( gone.h.ui.format( T('mods/blocked'), MOD_TEXT('shadow') ) ) !== -1 );
	model( gone ).discard();
	check( 'a draft that is given up takes the sentence with it', text( model( gone ).state.view.bar.el ).indexOf( gone.h.ui.format( T('mods/blocked'), MOD_TEXT('shadow') ) ) === -1 && modRow( gone, 'shadow' ) === undefined );

	// A draft over a working theme that moved: what the draft did with the additions is laid over the additions of the theme as it moved
	const m = world();

	m.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	fire( modButton( m, 'edit', 'large' ), 'click' );
	typeInto( field( m, 'large', 'tracking' ), '0.2em' );
	m.rest();
	m.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const moved = MODDED();
	const movedPart = JSON.parse( moved[0].part );

	movedPart.mods['section-title'].caps = { tokens : { 'section-title.transform' : 'none' } };
	movedPart.mods['section-title'].round = { tokens : { 'section-title.tracking' : '0.5em' } };
	moved[0].part = JSON.stringify( movedPart );
	moved[0].components[0].mods = [ { mod : 'large', axis : 'size', tokens : { 'section-title.size' : '3rem' } }, { mod : 'round', axis : 'corner', tokens : { 'section-title.tracking' : '0.5em' } }, { mod : 'caps', axis : 'type', tokens : { 'section-title.transform' : 'none' } } ];
	m.rest();
	m.answer( 409, { code : 'theme-lab_changed' } );
	m.press( OVERWRITE );
	m.answer( 200, MODDED_ANSWER( moved ) );

	const laidMods = partOf( m ).mods['section-title'];

	check( 'a draft over a theme that moved: the addition the draft changed has its value over the theme\'s, the one the draft left is the theme\'s as it moved, and the addition another hand made is there', laidMods.caps.tokens['section-title.transform'] === 'none' && laidMods.large.tokens['section-title.tracking'] === '0.2em' && laidMods.round.tokens['section-title.tracking'] === '0.5em' );

	// A word is a style or an addition of a component: the dialog of a style refuses the word of an addition
	const l = world();

	l.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	fire( findAll( l.mount, function( n ) { return n.id === 'theme-lab-look-create-section-section-title' } )[0], 'click' );
	typeInto( findAll( l.dialog(), function( n ) { return n.tagName === 'INPUT' && n.type === 'text' } )[0], 'caps' );
	l.press( T('looks/create/submit') );
	check( 'the dialog that adds a style says in its own words that the word is an addition of the component, and the style is not made', text( l.dialog() ).indexOf( l.h.ui.format( T('looks/error/mod'), 'caps' ) ) !== -1 && l.dialog() !== null );
}

{
	// The editor of an addition shows it on the elements of its component in the frame, and the fields measure there
	const elements = function() {
		return [ { className : 'section-title', values : { '--section-title-tracking' : '0em' } }, { className : 'section-title other', values : { '--section-title-tracking' : '0em' } } ];
	};
	const frameDoc = function( items ) {

		const doc = { body : { name : 'body' }, documentElement : { name : 'root', appendChild : function( node ) { node.parent = this } } };

		doc.createElement = function() { return { style : { setProperty : function( name, value ) { this[name] = value } }, remove : function() {} } };
		doc.querySelectorAll = function( selector ) {

			const name = selector.slice( 1 );

			return items.filter( function( node ) { return String( node.className ).split(' ').indexOf( name ) !== -1 } ).map( function( node ) {

				node.classList = node.classList ?? {
					add : function( one ) { if( String( node.className ).split(' ').indexOf( one ) === -1 ) node.className += ' '+ one },
					remove : function( one ) { node.className = String( node.className ).split(' ').filter( function( part ) { return part !== one } ).join(' ') },
				};
				node.appendChild = function( probe ) { probe.parent = node };

				return node;
			} );
		};
		// The rule of the addition: the elements that carry its class have the value of the addition
		doc.defaultView = { getComputedStyle : function( node ) {
			return {
				getPropertyValue : function( name ) { return node.values !== undefined ? ( String( node.className ).indexOf('section-title--mod-round') !== -1 && name === '--section-title-tracking' ? '0.5em' : ( node.values[name] ?? '' ) ) : ( { '--section-title-tracking' : '0em' }[name] ?? '' ) },
				fontSize : '16px',
				get letterSpacing() { const at = node.parent !== undefined && node.parent.values !== undefined ? ( String( node.parent.className ).indexOf('section-title--mod-round') !== -1 ? '0.5em' : node.parent.values['--section-title-tracking'] ) : '0em'; return String( parseFloat( at ) * 16 )+ 'px' },
			};
		} };

		return doc;
	};

	const looks = MODDED();
	const held = JSON.parse( looks[0].part );

	held.mods['section-title'].round = { tokens : { 'section-title.tracking' : '0.5em' } };
	looks[0].part = JSON.stringify( held );
	looks[0].components[0].mods.push( { mod : 'round', axis : 'corner', tokens : { 'section-title.tracking' : '0.5em' } } );
	looks[0].components[0].mods.sort( function( a, b ) { return Object.keys( MOD_WORDS ).indexOf( a.axis ) - Object.keys( MOD_WORDS ).indexOf( b.axis ) } );

	const w = world();

	w.open( MODDED_ANSWER( looks ), [ 'looks', 'section', 'section-title', 'round' ] );

	const frame = w.h.admin['theme-lab'].model.state.view.split.frame;
	const items = elements();
	const note = function() { return findAll( w.mount, function( n ) { return String( n.className ).indexOf('theme-lab-mod-preview') !== -1 } )[0].textContent };
	const measure = function() {

		const holder = findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === 'section/section-title.mod.round/section-title.tracking' } )[0];

		for( let at = holder.parentNode; at !== null && at !== undefined; at = at.parentNode ) {

			const found = findAll( at, function( n ) { return String( n.className ).indexOf('theme-lab-measure') !== -1 } );

			if( found.length > 0 )
				return found[0].textContent;
		}

		return null;
	};

	frame.contentDocument = frameDoc( items );
	fire( frame, 'load' );
	check( 'where the frame has loaded, the class of the addition is on each element of its component, and on no other class', items.every( function( node ) { return String( node.className ).split(' ').indexOf('section-title--mod-round') !== -1 } ) );
	check( 'the editor says how many elements of the frame carry the addition', note() === w.h.ui.format( T('mods/preview'), 2 ) );
	check( 'a field measures at the elements that carry the class of the addition: 0.5em at 16px is 8px, where the component itself has 0px', measure() === '8px' );

	// The frame is drawn anew with every change of the draft: the class is put on at every load, before the fields measure
	const reloaded = elements();

	frame.contentDocument = frameDoc( reloaded );
	fire( frame, 'load' );
	check( 'a frame that is loaded anew gets the class and the fields measure it', reloaded.every( function( node ) { return String( node.className ).indexOf('section-title--mod-round') !== -1 } ) && measure() === '8px' );

	// A demo that has no element of the component has nothing to show, and says so
	frame.contentDocument = frameDoc( [] );
	fire( frame, 'load' );
	check( 'a frame with no element of the component says so', note() === T('mods/preview/none') );

	// Leaving the editor takes the class away
	frame.contentDocument = frameDoc( reloaded );
	fire( frame, 'load' );
	w.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	w.h.admin['theme-lab'].showCurrent();
	check( 'the list of the styles is back and the elements of the frame do not carry the addition any more', reloaded.every( function( node ) { return String( node.className ).indexOf('--mod-') === -1 } ) );

	// The editor of a style of the component is the style, not the addition: no class
	w.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', 'bold' ] );
	w.h.admin['theme-lab'].showCurrent();
	frame.contentDocument = frameDoc( reloaded );
	fire( frame, 'load' );
	check( 'the editor of a style puts no class of an addition on the frame', reloaded.every( function( node ) { return String( node.className ).indexOf('--mod-') === -1 } ) );

	// From the editor of an addition straight to the editor of a style: the class is taken from the frame, and the style is the one the preview shows
	const direct = elements();
	const go = function( word ) { w.h.router.go( 'theme-lab', [ 'looks', 'section', 'section-title', word ] ); w.h.admin['theme-lab'].showCurrent() };
	// The preview requests that go out once the hand has rested, each answered: the part.json of the last one, null where it has none
	const previewPart = function() {

		let last = null;

		for( let turn = 0; turn < 4; turn++ ) {

			w.rest();

			if( w.requests.some( function( r ) { return r.action === 'theme-lab/preview' } ) === false )
				break;

			last = w.reply( 'theme-lab/preview', 200, { token : 'tok'+ turn, query : 'nino-preview=tok'+ turn, ttl : 900 } );
		}

		return { sent : last !== null, part : last === null || last.payload.files['parts/section/part.json'] === undefined ? null : JSON.parse( last.payload.files['parts/section/part.json'] ) };
	};

	go( 'round' );
	frame.contentDocument = frameDoc( direct );
	fire( frame, 'load' );
	check( 'the editor of an addition that is opened by its address puts its class on the frame', direct.every( function( node ) { return String( node.className ).indexOf('section-title--mod-round') !== -1 } ) );
	go( 'bold' );
	check( 'the editor of a style that is opened from the editor of an addition takes the class from the frame at once', direct.every( function( node ) { return String( node.className ).indexOf('--mod-') === -1 } ) );

	// The style the preview shows is the one of the editor that is open: an addition has none
	const shownBold = previewPart();

	check( 'the preview shows the style of the editor that is open: bold as the standard style of the title', shownBold.part !== null && shownBold.part.standard['section-title'] === 'bold' );
	go( 'round' );

	const shownNone = previewPart();

	check( 'the editor of an addition shows no style: the preview is asked for anew, and the style that was shown is not in it', shownNone.sent === true && ( shownNone.part === null || shownNone.part.standard === undefined || shownNone.part.standard['section-title'] === undefined ) );

	// The focus is back on the row of the addition that was left
	const back = findAll( findAll( w.mount, function( n ) { return String( n.className ).split(' ').indexOf('nino-admin-contextbar') !== -1 } )[0], function( n ) { return n.tagName === 'A' } )[0];

	back.click();
	check( 'Back leaves the editor of an addition: the address is that of the group and the focus is on the row of the addition that was left, in the table of the additions', w.h.router.current().parts.join() === 'looks,section' && w.h.doc.activeElement === findAll( w.mount, function( n ) { return n.tagName === 'TR' && n.dataset !== undefined && n.dataset.row === 'round' } )[0] );
}

{
	// Into the look pool: the saved addition goes by lookpool-copy with the word in mod, and a key the pool holds is asked first
	const modButton = function( w, what, word ) { return findAll( w.mount, function( n ) { return n.id === 'theme-lab-mod-'+ what+ '-section-section-title-'+ word } )[0] };
	const menuItem = function( w, word, label ) { return findAll( findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.row === word && n.tagName === 'TR' } )[0], function( n ) { return n.getAttribute && n.getAttribute('role') === 'menuitem' && n.textContent.trim() === label } )[0] };
	const w = world();
	const told = [];

	w.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section' ] );
	w.requests.length = 0;
	w.h.ui.say = function( words ) { told.push( words ) };
	modButton( w, 'more', 'caps' ).focus();
	fire( modButton( w, 'more', 'caps' ), 'click' );
	check( 'the menu of an addition has the copy to the look pool', menuItem( w, 'caps', T('mods/pool') ) !== undefined );
	fire( menuItem( w, 'caps', T('mods/pool') ), 'click' );

	const sent = w.requests.filter( function( r ) { return r.action === 'theme-lab/lookpool-copy' } )[0];

	check( 'the request names the group, the component and the word in mod, on the stamp - and no look and no key: the server writes the key', sent !== undefined && JSON.stringify( sent.payload ) === JSON.stringify( { stamp : 'stamp-1', group : 'section', component : 'section-title', mod : 'caps', over : false } ) );
	w.reply( 'theme-lab/lookpool-copy', 409, { code : 'theme-lab_pool_look_ask', key : 'mod-section-title-caps', held : { own : true, labels : {} } } );
	check( 'a key the pool holds is asked first, as a question with the addition and the component, and says of an entry of the own pool that it is replaced for good', typeof T('mods/pool/over/own') === 'string' && w.dialog() !== null && text( w.dialog() ).indexOf( w.h.ui.format( T('mods/pool/message'), MOD_TEXT('caps'), 'Title' ) ) !== -1 && text( w.dialog() ).indexOf( w.h.ui.format( T('mods/pool/over/own'), 'mod-section-title-caps' ) ) !== -1 );
	w.press( T('mods/pool/yes/over') );

	const over = w.requests.filter( function( r ) { return r.action === 'theme-lab/lookpool-copy' } )[0];

	check( 'the answer yes sends the same request with over', over !== undefined && over.payload.over === true && over.payload.mod === 'caps' );
	w.reply( 'theme-lab/lookpool-copy', 200, { key : 'mod-section-title-caps', replaced : true } );
	check( 'the answer is said in the words of an addition - with the word and the component - and the focus is on the button that was pressed', w.dialog() === null && told.length === 1 && told[0] === w.h.ui.format( T('mods/pool/done/over'), MOD_TEXT('caps'), 'Title' ) && w.h.doc.activeElement === modButton( w, 'more', 'caps' ) );

	// An entry the pool delivers is not replaced for good: the question says so
	fire( modButton( w, 'more', 'caps' ), 'click' );
	fire( menuItem( w, 'caps', T('mods/pool') ), 'click' );
	w.reply( 'theme-lab/lookpool-copy', 409, { code : 'theme-lab_pool_look_ask', key : 'mod-section-title-caps', held : { own : false, labels : {} } } );
	check( 'the question for an entry the pool delivers says that the delivered one stays as it is', typeof T('mods/pool/over/delivered') === 'string' && text( w.dialog() ).indexOf( w.h.ui.format( T('mods/pool/over/delivered'), 'mod-section-title-caps' ) ) !== -1 && text( w.dialog() ).indexOf( w.h.ui.format( T('mods/pool/over/own'), 'mod-section-title-caps' ) ) === -1 );
	w.press( Nino_cancel( w ) );

	// An addition that only the draft has, or has changed, is not copied: the server reads the saved theme
	const d = world();
	const toldD = [];

	d.open( MODDED_ANSWER( MODDED() ), [ 'looks', 'section', 'section-title', 'caps' ] );
	d.h.ui.say = function( words ) { toldD.push( words ) };
	typeInto( findAll( d.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === 'section/section-title.mod.caps/section-title.size' } )[0], '4rem' );
	d.h.router.go( 'theme-lab', [ 'looks', 'section' ] );
	d.h.admin['theme-lab'].showCurrent();
	fire( modButton( d, 'more', 'caps' ), 'click' );
	fire( menuItem( d, 'caps', T('mods/pool') ), 'click' );
	check( 'an addition that has changes of the draft is not sent: no request, and the screen says that it is not saved', d.requests.filter( function( r ) { return r.action === 'theme-lab/lookpool-copy' } ).length === 0 && toldD.length === 1 && toldD[0] === d.h.ui.format( T('mods/pool/draft'), MOD_TEXT('caps') ) );
}

picture.then( function() {

	// --- F. the words --------------------------------------------------------------------------------------------------------------

	{
		const own_ = Object.keys( own.en ).sort();
		const de = Object.keys( own.de ).sort();

		check( 'the languages have the same keys', JSON.stringify( own_ ) === JSON.stringify( de ) );

		const missing = [ ...asked ].filter( function( key ) { return /^\/_admin\/theme-lab\//.test( key ) && own.en[key] === undefined } );

		check( 'every key of the panel the script asked for is a fill of English'+ ( missing.length > 0 ? ': '+ missing.join(', ') : '' ), missing.length === 0 );

		const missingDe = [ ...asked ].filter( function( key ) { return /^\/_admin\/theme-lab\//.test( key ) && own.de[key] === undefined } );

		check( 'and of German'+ ( missingDe.length > 0 ? ': '+ missingDe.join(', ') : '' ), missingDe.length === 0 );
	}

	done();
} );

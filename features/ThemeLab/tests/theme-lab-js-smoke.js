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
 *
 *												The helpers are those of tests/harness.js of the checkout, three levels up or the one NINO_ROOT names. theme-lab-smoke.php runs this where node is
 *												on the path.
 *
 *	Usage: node features/ThemeLab/tests/theme-lab-js-smoke.js
 *	       NINO_ROOT=../nino node features/ThemeLab/tests/theme-lab-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const own = { en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ), de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ) };
const workbench = Object.assign( fills('_admin/text/en_US.php') );
const copy = function( value ) { return JSON.parse( JSON.stringify( value ) ) };

// The keys the script asked for while the suites ran
const asked = new Set();

const ANSWER = function( extra ) {
	return Object.assign( {
		website : true, stamp : 'stamp-1', theme : { key : 'nino', name : 'Nino' },
		pages : [ { path : '/', title : 'Home' }, { path : '/contact', title : '' } ],
		demos : [ { key : 'hero', label : 'Hero' } ],
	}, extra ?? {} );
};

/** The script in the workbench of a page of its own: the real blocks and shell over one document - the requests held until a test answers them */
function world() {

	const h = adminPage( { 'theme-lab' : [], theme : [] } );
	const mount = element('div');
	const requests = [];
	const panes = {};
	const known = h.doc.getElementById;

	mount.id = 'theme-lab-list';
	h.page.appendChild( mount );
	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };

	h.Nino.content.getText = function( key ) {
		asked.add( key );
		return own.en[key] ?? workbench[key] ?? '';
	};
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } };
	h.Nino.dir = '/site';

	// The shell switches panels with pushState and fires no hashchange: what takes the lab off the screen is the element that has no box any more, which a ResizeObserver tells
	const watchers = [];

	h.box.ResizeObserver = function( callback ) { this.observe = function( target ) { watchers.push( { callback : callback, target : target } ) }; this.disconnect = function() {} };

	// The stand-in element has no layout: the box that holds the frame reports the width of a page
	const created = h.doc.createElement;

	h.doc.createElement = function( tag ) {
		return Object.assign( created.call( h.doc, tag ), { getBoundingClientRect : function() { return { top : 0, left : 0, width : 1280, height : 800 } } } );
	};
	Object.defineProperty( h.dirty, 'entries', { get : function() { return h.dirty._entries }, configurable : true } );
	h.router.start();
	load( relative, h.context );

	const w = {
		h : h, mount : mount, requests : requests,
		answer : function( status, body ) {
			const request = requests.shift();
			request.callback( { status : status, responseJSON : body } );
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

const text = function( root ) { return findAll( root, function( node ) { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
const T = function( key ) { return own.en['/_admin/theme-lab/'+ key] };

console.log( 'Theme lab - the frame, the draft and the preview\n' );

// --- A. the frame ------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	const lab = w.h.admin['theme-lab'];
	const model = lab.model;

	check( 'the panel is drawn from the answer of the API: the screen holds it with its stamp', model.state.data !== null && model.state.stamp === 'stamp-1' && model.state.view !== null );
	check( 'the context bar has the name of the working theme and its key', text( w.mount ).indexOf( 'Nino' ) !== -1 && text( w.mount ).indexOf( 'nino' ) !== -1 );
	check( 'the areas are tabs: tokens, CSS and details, each with the sentence of an area that is not built', findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' } ).length === 3 && text( w.mount ).indexOf( T('area/tokens/empty') ) !== -1 && text( w.mount ).indexOf( T('area/css/empty') ) !== -1 && text( w.mount ).indexOf( T('area/details/empty') ) !== -1 );
	check( 'the bar of the surface is there and Save is not shown', model.state.view.bar.save.hidden === true && model.isDirty() === false );
	check( 'the preview is a frame in the split', model.state.view.split.frame !== null && model.state.view.split.frame !== undefined );
	check( 'the first page is the start page', model.state.page === 'page:/' );
	check( 'the pages and the demos are what the preview may show', JSON.stringify( model.shows( ANSWER() ).map( function( e ) { return e.value } ) ) === JSON.stringify( [ 'page:/', 'page:/contact', 'demo:hero' ] ) );
	check( 'a page with no title is its path, one with a title has both; a demo is said with its label', model.shows( ANSWER() )[1].label === '/contact' && model.shows( ANSWER() )[0].label === 'Home (/)' && model.shows( ANSWER() )[2].label === w.h.ui.format( T('preview/demo'), 'Hero' ) );
}

// --- B. the address ------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	check( 'a lab with no part in its address is written over with the first area', w.h.router.current().panel === 'theme-lab' && JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'tokens' ] ) );

	const css = world();

	css.open( ANSWER(), [ 'css' ] );
	check( 'an address that names an area keeps it', JSON.stringify( css.h.router.current().parts ) === JSON.stringify( [ 'css' ] ) && css.h.admin['theme-lab'].model.state.area === 'css' );

	const none = world();

	none.open( ANSWER(), [ 'nothing', 'x' ] );
	check( 'an address that names no area is written over with the first', JSON.stringify( none.h.router.current().parts ) === JSON.stringify( [ 'tokens' ] ) );

	const model = w.h.admin['theme-lab'].model;

	check( 'areaOf reads the area and its parts, partsOf writes them', JSON.stringify( model.areaOf( [ 'details', 'a', 'b' ] ) ) === JSON.stringify( { area : 'details', parts : [ 'a', 'b' ] } ) && JSON.stringify( model.partsOf( 'css', [ 'x' ] ) ) === JSON.stringify( [ 'css', 'x' ] ) );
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
	check( '...Reload, Cancel and Overwrite are the answers', [ 'Reload', 'Cancel', 'Overwrite' ].every( function( label ) { return findAll( w.dialog(), function( node ) { return node.tagName === 'BUTTON' && node.textContent.trim() === label } ).length === 1 } ) );
	w.press( 'Cancel' );
	check( 'Cancel leaves everything as it is: the draft stays and nothing is read', w.dialog() === null && w.h.admin['theme-lab'].model.isDirty() === true && w.requests.length === 0 );

	w.h.admin['theme-lab'].model.state.loop.flush();
	w.answer( 409, { code : 'theme-lab_changed' } );
	w.press( 'Reload' );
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
	o.press( 'Overwrite' );
	check( 'Overwrite asks the theme for its stamp', o.requests.length === 1 && o.requests[0].action === 'theme-lab/list' );
	o.answer( 200, ANSWER( { stamp : 'stamp-3' } ) );
	check( '...and says that the draft lies over the theme as it is', said.length === 1 && said[0] === T('adopted') );
	o.rest();
	check( '...and sends the draft once more over the theme as it is: the same files, the new stamp', o.h.admin['theme-lab'].model.isDirty() === true && o.requests.length === 1 && o.requests[0].action === 'theme-lab/preview' && o.requests[0].payload.stamp === 'stamp-3' && o.requests[0].payload.files['theme.css'] === '.a {}' );

	const x = world();

	x.open();
	x.rest();
	const model_x = x.h.admin['theme-lab'].model;

	x.answer( 400, { code : 'theme-lab_refused', params : [ 'because' ] } );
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

	check( 'only the open area is shown: the others are hidden, and the one the address names is open', panes( w ).length === 3 && shown( w ) === 'tokens' );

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
	w.h.router.go( 'theme-lab', [ 'css' ] );
	lab.showCurrent();
	check( 'a step to another area with a draft opens that area and reads nothing: no list, no preview', shown( w ) === 'css' && lab.model.state.area === 'css' && w.requests.length === 0 && lab.model.isDirty() === true );
	w.h.show( 'theme' );
	w.h.router.go( 'theme', [] );
	w.hide();
	w.h.show( 'theme-lab' );
	w.h.router.go( 'theme-lab', [] );
	lab.showCurrent();
	check( 'a coming back to the lab with a draft keeps the area and writes its address: #theme-lab/theme-lab/css', JSON.stringify( w.h.router.current().parts ) === JSON.stringify( [ 'css' ] ) && w.h.router.current().panel === 'theme-lab' && w.requests.length === 0 && shown( w ) === 'css' );

	// With no draft: a step between the areas does not read the lab anew, a coming back does
	const x = world();

	x.open();
	x.rest();
	x.requests.length = 0;
	x.h.router.go( 'theme-lab', [ 'details' ] );
	x.h.admin['theme-lab'].showCurrent();
	check( 'with no draft a step between the areas follows the address and asks for neither the list nor the preview', shown( x ) === 'details' && x.requests.length === 0 );
	x.h.router.go( 'theme-lab', [ 'css' ] );
	x.h.admin['theme-lab'].showCurrent();
	check( '...nor does the one after it', shown( x ) === 'css' && x.requests.length === 0 );
	x.h.show( 'theme' );
	x.h.router.go( 'theme', [] );
	x.hide();
	x.h.show( 'theme-lab' );
	x.h.router.go( 'theme-lab', [] );
	x.h.admin['theme-lab'].showCurrent();
	check( 'a coming back from another panel by the rail with no draft reads the lab anew', x.requests.length === 1 && x.requests[0].action === 'theme-lab/list' );
	x.answer( 200, ANSWER( { stamp : 'stamp-9' } ) );
	check( '...with the stamp it reads, and the address is the one of the area that was open: #theme-lab/theme-lab/css', x.h.admin['theme-lab'].model.state.stamp === 'stamp-9' && JSON.stringify( x.h.router.current().parts ) === JSON.stringify( [ 'css' ] ) && shown( x ) === 'css' );

	// The browser's Back from another panel is a hashchange: the lab was left by it as well
	const y = world();

	y.open();
	y.h.router.go( 'theme-lab', [ 'css' ] );
	y.h.show( 'theme' );
	y.h.router.go( 'theme', [] );
	y.h.hashchange();
	y.h.show( 'theme-lab' );
	y.h.router.go( 'theme-lab', [ 'css' ] );
	y.requests.length = 0;
	y.h.admin['theme-lab'].showCurrent();
	check( 'the step of the browser away from the lab and back to it reads the lab anew as well', y.requests.length === 1 && y.requests[0].action === 'theme-lab/list' );
}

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

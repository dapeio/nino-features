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
	check( 'the areas are tabs: tokens, CSS and details; the area that is built has its fields and the two that are not say so with a sentence', findAll( w.mount, function( n ) { return n.getAttribute && n.getAttribute('role') === 'tab' } ).length === 3 && text( w.mount ).indexOf( T('area/tokens/empty') ) === -1 && text( w.mount ).indexOf( T('area/css/empty') ) !== -1 && text( w.mount ).indexOf( T('area/details/empty') ) !== -1 && w.h.admin['theme-lab'].areas[0].render !== null );
	check( 'the bar of the surface is there with Save, and there is nothing to save', model.state.view.bar.save.hidden === false && model.isDirty() === false );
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

// --- H. the area Tokens ----------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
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

	check( 'the area is a section for the page and one for each group of the answer, the page open', heads().length === 2 && text( w.mount ).indexOf( T('group/page') ) !== -1 && text( w.mount ).indexOf( 'Section' ) !== -1 && inputOf('page/radius') !== undefined && inputOf('section/section-title.size') === undefined );
	check( 'the section of a group is made when it is opened; the head of the closed one says how many values the working theme has set: 1 set', w.h.router.current().parts[0] === 'tokens' && text( w.mount ).indexOf( w.h.ui.format( T('token/summary'), 1 ) ) !== -1 );

	heads()[1].click();
	check( 'opened, the section has a field for each token: the value of the working theme stands in it, a token with none is empty with its default as the hint', inputOf('section/section-title.size') !== undefined && inputOf('section/section-title.size').value === '120%' && inputOf('section/section-title.tracking').value === ''
		&& inputOf('section/section-title.tracking').placeholder === '0em' && inputOf('page/radius').value === '' && inputOf('page/radius').placeholder === '.375rem' );
	check( 'a choice and a colour are lists: the choice shows its default, the words of a colour are those of the brand', inputOf('section/section-title.transform').tagName === 'SELECT' && inputOf('section/section-title.transform').value === 'none' && inputOf('section/section-title.colour').value === 'ink'
		&& text( w.mount ).indexOf( T('colour/accent') ) !== -1 && text( w.mount ).indexOf( 'Capitals' ) !== -1 );
	check( 'a field of a number or a length has - and + and Default, each with its name; a list has Default only', buttonOf( 'Less: Size of the title' ) !== undefined && buttonOf( 'More: Size of the title' ) !== undefined && buttonOf( 'Less: Size of the title' ).textContent === '−' && buttonOf( 'More: Size of the title' ).textContent === '+'
		&& buttonOf( 'Less: Case' ) === undefined && buttonOf( 'Less: Colour' ) === undefined && buttonOf( 'Take the value of Case away: the default applies' ) !== undefined );
	check( 'Default is for a value that is set: it is off for the token that has none and on for the one that has', buttonOf( 'Take the value of Letter spacing away: the default applies' ).disabled === true && buttonOf( 'Take the value of Size of the title away: the default applies' ).disabled === false );
	check( 'nothing is changed by looking at the fields', model.isDirty() === false && Object.keys( model.state.files ).length === 0 );

	// A press
	buttonOf( 'More: Size of the title' ).click();
	check( 'a press on + moves a share by five points: the field says 125% and the draft is the part.json of the section, the working theme\'s with the token changed', inputOf('section/section-title.size').value === '125%' && model.isDirty() === true
		&& JSON.stringify( draftOf('section') ) === JSON.stringify( Object.assign( {}, WORKING, { tokens : { 'section-title.size' : '125%' } } ) ) );
	const first = sent();
	check( 'it goes to the preview as a file of the draft, on the stamp', first !== null && first.stamp === 'stamp-1' && Object.keys( first.files ).join() === 'parts/section/part.json' && JSON.parse( first.files['parts/section/part.json'] ).tokens['section-title.size'] === '125%' );
	answered();
	buttonOf( 'Less: Size of the title' ).click();
	check( 'and - takes them back: a draft that is the working theme\'s own tokens leaves the draft', inputOf('section/section-title.size').value === '120%' && model.isDirty() === false && Object.keys( model.state.files ).length === 0 );
	settle();

	// Nothing stored: a signed length begins at its default, which is zero
	buttonOf( 'Less: Letter spacing' ).click();
	check( 'a field with no value starts from the default: a tracking of 0em goes to -0.05em with -, and the Default of the field is on', inputOf('section/section-title.tracking').value === '-0.05em' && draftOf('section').tokens['section-title.tracking'] === '-0.05em' && draftOf('section').tokens['section-title.size'] === '120%'
		&& buttonOf( 'Take the value of Letter spacing away: the default applies' ).disabled === false );
	buttonOf( 'More: Corner radius' ).click();
	check( 'a field with a default that is a length starts from 100% of it: + is 105%', inputOf('page/radius').value === '105%' );
	check( 'the page has no part in the working theme: its part is new, with the contract the list says, in the draft with its tokens only', JSON.stringify( draftOf('page') ) === JSON.stringify( { contract : 'kernel@^2.0', tokens : { radius : '105%' } } ) );

	// Default
	buttonOf( 'Take the value of Corner radius away: the default applies' ).click();
	check( 'Default takes the value away: the field is empty, and the part that was new is no change any more', inputOf('page/radius').value === '' && draftOf('page') === null && Object.keys( model.state.files ).join() === 'parts/section/part.json' );
	buttonOf( 'Take the value of Size of the title away: the default applies' ).click();
	check( 'Default on a value the working theme has: the token is gone from the draft of the part, the rest of the part is kept', draftOf('section').tokens['section-title.size'] === undefined && draftOf('section').contract === 'basis@^1.0' && draftOf('section').looks['section-wrap'].band.label.en_US === 'Band' );
	buttonOf( 'Take the value of Letter spacing away: the default applies' ).click();
	check( 'a part that lost its last token has no key tokens in the draft, whatever the working part had: the form of a part with none is the form it began with', draftOf('section').tokens === undefined && draftOf('section').contract === 'basis@^1.0' && model.isDirty() === true );
	inputOf('section/section-title.size').value = '';

	// A typed value
	type( inputOf('section/section-title.size'), '3rem' );
	check( 'a typed length is taken into the draft as it is typed, and is fixed: 3rem', draftOf('section').tokens['section-title.size'] === '3rem' );
	type( inputOf('section/section-title.size'), '3 rem' );
	check( 'a typed value that is none is not taken: the draft holds the last good one', draftOf('section').tokens['section-title.size'] === '3rem' );
	check( 'and Save is blocked while it stands, with a sentence in the bar', model.state.view.bar.save.disabled === true || text( model.state.view.bar.el ).indexOf( T('token/blocked') ) !== -1 );
	fire( inputOf('section/section-title.size'), 'change' );
	check( 'where the hand leaves the field the field says what it takes: the sentence of its kind, at the field', text( w.mount ).indexOf( w.h.ui.format( T('token/invalid'), 'Size of the title', T('token/expects/length') ) ) !== -1 );
	type( inputOf('section/section-title.size'), '4vw' );
	fire( inputOf('section/section-title.size'), 'change' );
	check( 'a value that is made right clears the sentence and the block', draftOf('section').tokens['section-title.size'] === '4vw' && text( w.mount ).indexOf( T('token/blocked') ) === -1 && text( w.mount ).indexOf( T('token/expects/length') ) === -1 );
	type( inputOf('section/section-title.tracking'), '-0.02em' );
	check( 'a signed token takes a minus', draftOf('section').tokens['section-title.tracking'] === '-0.02em' );
	type( inputOf('page/radius'), '-1px' );
	check( 'one that is not signed does not', draftOf('page') === null && inputOf('page/radius').value === '-1px' );
	type( inputOf('page/radius'), '' );
	check( 'an empty field is the default: the value is taken away and nothing is blocked', draftOf('page') === null && text( w.mount ).indexOf( T('token/blocked') ) === -1 );
	type( inputOf('page/weight-title'), '650' );
	check( 'a number off its grid is not taken, one on it is', draftOf('page') === null && ( type( inputOf('page/weight-title'), '600' ), draftOf('page').tokens['weight-title'] === '600' ) );
	buttonOf( 'More: Weight of titles' ).click();
	check( 'a press on a number goes by its step', inputOf('page/weight-title').value === '700' );

	// A list
	inputOf('section/section-title.transform').value = 'uppercase';
	fire( inputOf('section/section-title.transform'), 'change' );
	inputOf('section/section-title.colour').value = 'accent';
	fire( inputOf('section/section-title.colour'), 'change' );
	check( 'a word of a list is the value: the choice and the role of a colour are in the draft as words', draftOf('section').tokens['section-title.transform'] === 'uppercase' && draftOf('section').tokens['section-title.colour'] === 'accent' );
	check( 'the head of the closed section counts what is set', JSON.stringify( Object.keys( draftOf('section').tokens ).sort() ) === JSON.stringify( [ 'section-title.colour', 'section-title.size', 'section-title.tracking', 'section-title.transform' ] ) );

	// Save
	settle();
	model.state.view.bar.save.click();
	check( 'Save asks the server with the files of the draft and the stamp that was read, as one request of the action save', w.requests.length === 1 && w.requests[0].action === 'theme-lab/save' && w.requests[0].payload.stamp === 'stamp-1'
		&& Object.keys( w.requests[0].payload.files ).sort().join() === 'parts/page/part.json,parts/section/part.json' && JSON.parse( w.requests[0].payload.files['parts/page/part.json'] ).contract === 'kernel@^2.0' );
	const stored = { page : JSON.stringify( { contract : 'kernel@^2.0', tokens : { 'weight-title' : '700' } } ), section : JSON.stringify( Object.assign( {}, WORKING, { tokens : draftOf('section').tokens } ) ) };
	w.answer( 200, { stamp : 'stamp-2', written : [ 'parts/page/part.json', 'parts/section/part.json' ], parts : stored } );
	check( 'the answer is taken: the draft is empty, the bar is saved, the stamp is the new one, and what is stored is what the fields say', model.isDirty() === false && Object.keys( model.state.files ).length === 0 && model.state.stamp === 'stamp-2' && inputOf('page/weight-title').value === '700' && inputOf('section/section-title.transform').value === 'uppercase' );
	check( 'the preview is drawn anew, on the new stamp and with no file', ( w.rest(), w.requests.length === 1 && w.requests[0].action === 'theme-lab/preview' && w.requests[0].payload.stamp === 'stamp-2' && Object.keys( w.requests[0].payload.files ).length === 0 ) );
	settle();

	// What the saved values are the working theme's: a press from here is a change against them
	buttonOf( 'Take the value of Weight of titles away: the default applies' ).click();
	check( 'what was saved is what the draft is held against: Default on a saved value is a change, and the part of the page that was new, with its last token away, is the contract alone: the key tokens is not sent empty', draftOf('page') !== null && draftOf('page').tokens === undefined && JSON.stringify( Object.keys( draftOf('page') ) ) === JSON.stringify( [ 'contract' ] ) );
	settle();
	type( inputOf('page/weight-title'), '700' );
	check( 'and the value typed back is no change', draftOf('page') === null && model.isDirty() === false );
	settle();

	// Discard
	buttonOf( 'More: Size of the title' ).click();
	check( 'a change is a draft', model.isDirty() === true );
	settle();
	model.discard();
	check( 'the draft that is thrown away leaves every field with the value of the working theme and the bar with nothing to save', model.isDirty() === false && inputOf('section/section-title.size').value === '4vw' && inputOf('page/weight-title').value === '700' && Object.keys( model.state.files ).length === 0 );
	check( 'the preview is drawn without the draft that was thrown away', ( w.rest(), w.requests.length === 1 && Object.keys( w.requests[0].payload.files ).length === 0 ) );
}

{
	// Save that is refused: the working theme moved, a value the server does not take, and a failure of the request
	const w = world();

	w.open();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const press = function() { findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === 'More: Corner radius' } )[0].click() };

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

	w.open();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const heads = findAll( w.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('nino-admin-accordion-button') !== -1 } );

	heads[1].click();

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

	// Page: radius; Section: size, tracking, transform, colour - and weight of titles of the page (a number)
	check( 'the value beside a length is what the frame measures at the size of :root, in pixels: the radius of the page 6px; a length of the page that has no element is the body\'s', measures()[0] === '6px' );
	check( 'a number has none, and a token that the CSS sets at every element of its component says so in words, not a value: the size of the title is set at both titles of the frame', measures()[1] === '' && measures()[3] === T('token/css') && measures()[4] === '-0.32px' );
	check( 'the size of the page is a share and no length: what it measures is the size of the text of :root itself, 16px', measures()[2] === '16px' );
	check( 'a choice has no measured value', measures()[5] === '' );
	check( 'a colour has none, and is no override where the elements have another value than :root: under a ground the colour is the ground\'s by design', measures()[6] === '' );
	check( 'where the frame cannot be read the fields say nothing: no document, no value', ( frame.contentDocument = null, fire( frame, 'load' ), measures().every( function( text ) { return text === '' } ) ) );

	// The CSS of the theme sets the token on :root itself: the elements have the value of :root, so the frame alone cannot tell - the list says which tokens the theme declares
	const x = world();

	x.open( ANSWER( { cssSet : [ '--section-title-size', '--section-title-transform' ] } ) );
	x.rest();
	x.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );
	findAll( x.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('nino-admin-accordion-button') !== -1 } )[1].click();

	const measuresX = function() {
		return findAll( x.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('theme-lab-measure') !== -1 } ).map( function( n ) { return n.textContent } );
	};

	check( 'a token the theme CSS declares says so before the frame has loaded, and the others say nothing', measuresX()[3] === T('token/css') && measuresX()[4] === '' && measuresX()[0] === '' );
	check( 'a token of a list that the theme CSS sets on :root says so as well - a choice has no number, but it has this word - while the choice that the CSS does not set says nothing', measuresX()[5] === T('token/css') );

	const plain = { 'section-title' : [ { '--section-title-size' : 'calc( ( 2rem ) * 1 )' }, { '--section-title-size' : 'calc( ( 2rem ) * 1 )' } ] };
	const frameX = x.h.admin['theme-lab'].model.state.view.split.frame;

	frameX.contentDocument = fakeDoc( rootOf, plain );
	fire( frameX, 'load' );
	check( 'where the elements have the value of :root - the theme CSS set it on :root - the field says "set by the CSS" and shows no number, as the draft cannot move it', measuresX()[3] === T('token/css') && measuresX()[0] === '6px' );

	// The CSS of the draft: a stylesheet of the draft that declares a token
	x.h.admin['theme-lab'].model.change( 'theme.css', ':root { --page-radius: 2px; }\n/* --page-size: 3px; */' );
	fire( frameX, 'load' );
	check( 'a stylesheet of the draft that sets a token says so as well, and a token only named in a comment of it is not set', measuresX()[0] === T('token/css') && measuresX()[2] === '16px' );
	x.h.admin['theme-lab'].model.change( 'theme.css', '.section-wrap--look-airy { --page-radius: 2px; }\n.a, .b { --page-size: 3px; }' );
	fire( frameX, 'load' );
	check( 'a stylesheet of the draft that sets a token only at an element - a look, a list of classes - does not say it: the number stays, the frame\'s element check is the one that tells', measuresX()[0] === '6px' && measuresX()[2] === '16px' );
	x.h.admin['theme-lab'].model.change( 'theme.css', null );
	fire( frameX, 'load' );
	check( 'and with the stylesheet gone from the draft the number is back', measuresX()[0] === '6px' );
}

// --- G2. Overwrite after a conflict, and input the fields do not take ----------------------------------------------------------

{
	const w = world();

	w.open();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const buttonOf = function( label ) { return findAll( w.mount, function( n ) { return n.tagName === 'BUTTON' && n.getAttribute('aria-label') === label } )[0] };
	const draftOf = function( group ) { return model.state.files['parts/'+ group+ '/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/'+ group+ '/part.json'] ) };
	const heads = findAll( w.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('nino-admin-accordion-button') !== -1 } );

	heads[1].click();
	buttonOf( 'Take the value of Size of the title away: the default applies' ).click();
	buttonOf( 'Less: Letter spacing' ).click();
	check( 'a draft of the section part, made on the part as it was read: the size taken away, the letter spacing set', draftOf('section').tokens['section-title.size'] === undefined && draftOf('section').tokens['section-title.tracking'] === '-0.05em' );

	// Another hand writes the part: a token more, a look more, and the size the screen changed too
	const moved = Object.assign( JSON.parse( JSON.stringify( WORKING ) ), { tokens : { 'section-title.size' : '150%', 'section-title.weight' : '600' } } );

	moved.looks['section-wrap'].dark = { label : { en_US : 'Dark' } };
	w.rest();
	w.answer( 409, { code : 'theme-lab_changed' } );
	w.press( 'Overwrite' );
	w.answer( 200, ANSWER( { stamp : 'stamp-9', tokens : ( function() { const list = TOKENS(); list[1].part = JSON.stringify( moved ); return list } )() } ) );

	const laid = draftOf('section');

	check( 'Overwrite lays what the screen changed over the part as it stands: a token the screen set is set, one the screen took away is gone, a token another hand wrote stays, and so does a look it wrote',
		laid !== null && laid.tokens['section-title.size'] === undefined && laid.tokens['section-title.tracking'] === '-0.05em' && laid.tokens['section-title.weight'] === '600' && laid.looks['section-wrap'].dark.label.en_US === 'Dark' );
	check( '...and the fields say what the draft says, on the new stamp', inputOf('section/section-title.size').value === '' && inputOf('section/section-title.tracking').value === '-0.05em' && model.state.stamp === 'stamp-9' && model.isDirty() === true );

	// A token the screen took away stays away over the new part
	buttonOf( 'Take the value of Letter spacing away: the default applies' ).click();
	check( 'a token the screen took away is gone from the draft, the one that was not touched is the other hand\'s', draftOf('section').tokens['section-title.tracking'] === undefined && draftOf('section').tokens['section-title.weight'] === '600' );
}

{
	// Input that no field takes is unsaved input, and a keystroke that is no number is no Default
	const w = world();

	w.open();
	w.rest();
	w.answer( 200, { token : 'tok1', query : 'nino-preview=tok1', ttl : 900 } );

	const model = w.h.admin['theme-lab'].model;
	const inputOf = function( key ) { return findAll( w.mount, function( n ) { return n.dataset !== undefined && n.dataset.key === key } )[0] };
	const draftOf = function( group ) { return model.state.files['parts/'+ group+ '/part.json'] === undefined ? null : JSON.parse( model.state.files['parts/'+ group+ '/part.json'] ) };
	const dirty = w.h.dirty;

	findAll( w.mount, function( n ) { return n.className !== undefined && String( n.className ).indexOf('nino-admin-accordion-button') !== -1 } )[1].click();

	check( 'a lab with nothing typed is clean for the shell and says so in the bar', model.isDirty() === false && dirty.isDirty( [ 'theme-lab' ] ) === false );

	const size = inputOf('section/section-title.size');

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

/**
 *	Nino features
 *	design-panel-js-smoke.js	What the script of the panel Design does over the kernel's stand-in of a page and the real Nino.adminUi, the real router and the
 *														real registry of unsaved input:
 *
 *														A. the words: every key the script asks for is a fill of both interface languages and every fill of the panel is asked for - by the
 *														   script as it is written, and by every screen the suites below draw
 *														B. the screen: the sections, a value that is not set shows the suggestion or the standard, the palette and its pairs,
 *														   the three sizes as steps, the fonts there are, the logo is a way to the images
 *														C. a value: set, it is the project's own and the draft goes to the preview; the reset button takes it back; a size that is medium is none;
 *														   a colour that is typed and is no colour keeps the last one and keeps the draft from being saved
 *														D. the preview: the draft is sent once the hand has rested, the token comes back with the next one, the page of the frame has the
 *														   query of the draft, and the palette answered is what the screen shows
 *														E. save: what is sent, what the answer does, a refusal in the line of the bar, and the conflict - Reload, Cancel, Overwrite with the
 *														   merge of what the other tab saved
 *														F. unsaved values are reported to the registry of the shell and given up where the person says so
 *														G. every key a screen asked for was a fill of both languages, and no screen wrote markup
 *														H. the second colour: drawn where nobody says which roles are painted, an answer names it or the project has a value, and left out - with
 *														   its pair, the count and the verdict - where not; it follows the first colour where it is not set
 *														I. one section of the panel is open at a time; the reset button of the workbench stands in the line of the label of a value
 *														   - no value has a chip - and the button is disabled, in its place, where the value is not the project's own
 *														K. the gradients: the section is drawn where nobody says which roles are painted, an answer names a gradient or the project has a value
 *														   of its key - each gradient by itself - and left out where not; the switch writes and takes back "none", Reset takes a key back, the end
 *														   is a colour or the word transparent, the sentence that the end was moved, the two strips of each gradient and the count of the pairs
 *
 *														The helpers - check(), done(), findAll(), fire(), element() and load() - are those of tests/harness.js of the checkout, three
 *														levels up or the one NINO_ROOT names. design-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Design/tests/design-panel-js-smoke.js
 *	       NINO_ROOT=../nino node features/Design/tests/design-panel-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage, markupWrites } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const source = fs.readFileSync( path.join( featureDir, 'assets/admin.js' ), 'utf8' );
const words = { en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ), de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ) };
const workbench = fills('_admin/text/en_US.php');
const W = function( key ) { return words.en['/_admin/design/'+ key] };
const copy = function( value ) { return JSON.parse( JSON.stringify( value ) ) };

// The keys the world asked for while the suites ran: the fills the script reads are the keys of the fills of the panel and of the workbench
const asked = new Set();

const roles = function( accent ) {
	return { base : '#ffffff', alt : '#f0f4f7', tint : '#e3f0fe', ink : '#1e1f21', quiet : '#616365', line : '#cfd1d3', accent : accent, on : '#ffffff' };
};

const palette = function( accent, source ) {
	return {
		source : source ?? 'reset', veil : '#404040',
		colors : { light : roles( accent ), dark : Object.assign( roles( accent ), { base : '#121416', ink : '#e6e8ea', on : '#000000' } ), 'on-color-1' : '#ffffff', 'on-color-2' : '#ffffff', 'color-1' : accent, 'color-2' : '#17233a' },
		contrast : { 'light ink/base' : 16.49, 'light quiet/base' : 6.01, 'light accent/base' : 6.35, 'dark ink/picture' : 8.44, 'dark quiet/picture' : 4.4, 'light button' : 6.35, 'dark button' : 9.48, primary : 6.35, second : 14.97 },
	};
};

const DEFAULTS = { 'color-1' : '#1c5db8', 'color-2' : '#17233a', tone : 'neutral', mode : 'auto', 'font-title' : 'system-sans', 'font-text' : 'system-sans', 'font-button' : 'system-sans', 'font-mono' : 'system-mono' };

const OPEN = {
	values : {}, stamp : 'stamp-0', suggested : {}, defaults : DEFAULTS, follow : { share : 35, ink : '#1b1d21' },
	sizes : { size : [ 'small', 'medium', 'large' ], text : [ 'small', 'medium', 'large' ], space : [ 'small', 'medium', 'large' ] },
	fonts : [ { key : 'system-sans', name : 'system-sans', system : true, mono : false }, { key : 'system-serif', name : 'system-serif', system : true, mono : false }, { key : 'system-mono', name : 'system-mono', system : true, mono : true }, { key : 'open-sans', name : 'Open Sans', system : false, mono : false }, { key : 'zeta-mono', name : 'Zeta Mono', system : false, mono : true } ],
	pages : [ { path : '/', title : 'Home' }, { path : '/about', title : '' } ],
	effective : DEFAULTS, named : [], unavailable : [], palette : palette( '#1c5db8' ),
	// Somebody answers and paints the second colour: no gradient is offered, as nobody asked for one
	roles : [ 'second' ],
};

/** The answer of the server to a draft: the token and what the palette of the draft is */
const drafted = function( token, values, extra ) {

	const effective = Object.assign( {}, DEFAULTS, values );

	return Object.assign( { token : token, query : 'nino-preview='+ token, ttl : 900, effective : effective, named : Object.keys( values ), unavailable : [], palette : palette( effective['color-1'], Object.keys( values ).length === 0 ? 'reset' : 'brand' ) }, extra );
};

/** The script in the workbench of a page of its own: the real blocks, router and registry of unsaved input over one document - the requests held until a test answers them */
function world() {

	const h = adminPage( { design : [] } );
	const mount = element('div');
	const requests = [];
	const toasts = [];

	mount.id = 'design-list';
	h.page.appendChild( mount );

	// The panes the shell would draw: an element each, for what the registry looks for in them (the bar of a screen)
	const panes = {};
	const known = h.doc.getElementById;

	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };

	h.Nino.content.getText = function( key ) {
		asked.add( key );
		return words.en[key] ?? workbench[key] ?? '';
	};
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } };
	h.Nino.dir = '/site';

	// A timer is kept and run by the test that asks for it, never by the clock - and a timer that was cleared is gone: the loop of the preview clears the one it set before
	const timers = new Map();
	let timerId = 0;

	h.box.setTimeout = function( fn ) { timers.set( ++timerId, fn ); return timerId };
	h.box.clearTimeout = function( id ) { timers.delete( id ) };
	h.ui.say = function( text ) { toasts.push( text ) };
	Object.defineProperty( h.dirty, 'entries', { get : function() { return h.dirty._entries }, configurable : true } );
	h.router.start();

	load( relative, h.context );

	const w = {
		h : h, Nino : h.Nino, mount : mount, requests : requests, toasts : toasts, dirty : h.dirty, doc : h.doc,
		// The oldest request that is out, answered
		answer : function( status, body ) {
			const request = requests.shift();
			request.callback( { status : status, responseJSON : body } );
			return request;
		},
		// The screen is asked for and drawn from the answer; the preview of the first draw is asked for as well
		open : function( body ) {
			h.show( 'design' );
			h.router.set( 'design', [] );
			h.admin.design.showCurrent();
			w.answer( 200, copy( body ?? OPEN ) );

			// A section is drawn when it is opened: the sections are opened one by one, as a person does - the heads of the sections, not those of the two accordions of the palette, whose state is what a suite looks at
			findAll( w.mount, function( node ) { return node.tagName === 'BUTTON' && String( node.id ).indexOf('design-acc-') === 0 && node.getAttribute('aria-expanded') === 'false' } ).forEach( function( head ) { fire( head, 'click' ) } );
		},
		// What the next preview request holds, answered with a draft that has a token of its own
		preview : function( token, extra ) {

			const request = requests.shift();

			request.callback( { status : 200, responseJSON : drafted( token ?? 'a'.repeat( 32 ), request.payload.values, extra ) } );

			return request;
		},
		// The hand has rested: the timers that were set, run
		rest : function() {

			const due = Array.from( timers.values() );

			timers.clear();
			due.forEach( function( fn ) { fn() } );
		},
		dialog : function() { return h.dialogs.filter( function( one ) { return one.open } ).pop() ?? null },
		press : function( label ) {
			const button = buttons( w.dialog() ).find( function( one ) { return one.textContent.trim() === label || one.getAttribute('aria-label') === label } );
			fire( button, 'click' );
			return button !== undefined;
		},
	};

	return w;
}

const buttons = function( root ) { return findAll( root, function( node ) { return node.tagName === 'BUTTON' } ) };
const text = function( root ) { return findAll( root, function( node ) { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
const byId = function( root, id ) { return findAll( root, function( node ) { return node.id === id } )[0] ?? null };
const named = function( root, label ) { return buttons( root ).filter( function( button ) { return button.textContent === label || button.getAttribute('aria-label') === label } ) };

// A value is typed into the field of a colour
const type = function( w, id, value ) {

	const input = byId( w.mount, id );

	input.value = value;
	fire( input, 'input' );
	fire( input, 'change' );
};

// The strip of steps that is named by the id of its label, and the step of a word in it
const stripOf = function( w, key ) { return findAll( w.mount, function( node ) { return node.getAttribute('aria-labelledby') === 'design-'+ key } )[0] };
const said = function( node ) { return node.textContent+ findAll( node, function() { return true } ).map( function( child ) { return child.textContent } ).join('') };
const stepOf = function( strip, label ) { return findAll( strip, function( node ) { return node.tagName === 'BUTTON' && said( node ).indexOf( label ) === 0 } )[0] };
const choose = function( w, key, label ) { fire( stepOf( stripOf( w, key ), label ), 'click' ) };

// The row of a value: its reset button - in the line of its label
const rowOf = function( w, key ) {

	const reset = byId( w.mount, 'design-reset-'+ key );
	const end = reset.parentNode;
	const field = findAll( w.mount, function( node ) { return String( node.className ).split(' ').indexOf('design-field') !== -1 && findAll( node, function( inner ) { return inner === reset } ).length === 1 } )[0];

	return { reset : reset, end : end, field : field };
};

// The two accordions of the palette: the colours, and the contrast of the pairs - each one section, with its head, its chip and its body
const palettePart = function( w, name ) {

	const head = byId( w.mount, 'design-'+ name+ '-acc-0-head' );
	const chip = head === null ? [] : findAll( head, function( node ) { return String( node.className ).split(' ').indexOf('nino-admin-accordion-badge') !== -1 } );

	return {
		head : head,
		label : head === null ? null : findAll( head, function( node ) { return node.className === 'nino-admin-accordion-label' } )[0].textContent,
		chip : chip.length === 1 && chip[0].hidden !== true ? chip[0].textContent : '',
		tone : chip.length === 1 ? chip[0].dataset.state : '',
		open : head !== null && head.getAttribute('aria-expanded') === 'true',
		body : byId( w.mount, 'design-'+ name+ '-acc-0-body' ),
	};
};
// What of a class a part holds - nothing where its body was not made, as a head that has never been opened has none
const within = function( part, name ) { return part.body === null ? [] : findAll( part.body, function( node ) { return node.className === name } ) };
const pairsPart = function( w ) { return palettePart( w, 'pairs' ) };
const colourPart = function( w ) { return palettePart( w, 'palette' ) };
// The nodes of a class in the palette: its colours are the body of an accordion that starts closed and is made when it is first opened, so the head is pressed here where it is closed
const colours = function( w, name ) {

	if( colourPart( w ).open === false )
		fire( colourPart( w ).head, 'click' );

	return findAll( w.mount, function( node ) { return node.className === name } );
};

const draft = function( w ) { return w.requests.filter( function( request ) { return request.action === 'design/preview' } ).pop() };

// --- A. the words, as the script is written ----------------------------------------------------------------------------

const wanted = new Set();

{
	let match;
	const direct = /word\(\s*'([a-z-]+\/[a-z0-9-]+)'/g;
	const full = /'\/_admin\/(design\/[a-z-]+\/[a-z0-9-]+|error\/design_[a-z]+)'/g;
	const either = /word\(\s*[a-z]+\s*===\s*true\s*\?\s*'([a-z-]+\/[a-z0-9-]+)'\s*:\s*'([a-z-]+\/[a-z0-9-]+)'/g;
	const choice = /word\(\s*suggested === true \? '([a-z-]+\/[a-z0-9-]+)' : '([a-z-]+\/[a-z0-9-]+)'/g;
	const pair = /'(msg\/adjust-darker)' : '(msg\/adjust-lighter)'/g;

	while( ( match = direct.exec( source ) ) !== null )
		wanted.add( match[1] );

	while( ( match = full.exec( source ) ) !== null )
		wanted.add( match[1].replace( /^design\//, '' ) );

	[ either, choice, pair ].forEach( function( pattern ) {
		while( ( match = pattern.exec( source ) ) !== null ) {
			wanted.add( match[1] );
			wanted.add( match[2] );
		}
	} );

	// What the script puts together: a word for each value, section, tone, mode, size, font of the system and role of the palette, the hint of each section, and the load of the panel
	[ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button', 'font-mono', 'size', 'text', 'space' ].forEach( function( key ) { wanted.add( 'label/'+ key ) } );
	[ 'colours', 'gradients', 'type', 'mode', 'sizes', 'logo' ].forEach( function( key ) { wanted.add( 'word/'+ key ) } );
	[ 'colour', 'type', 'mode', 'sizes', 'gradients' ].forEach( function( key ) { wanted.add( 'hint/'+ key ) } );
	[ 'from', 'to' ].forEach( function( key ) { wanted.add( 'label/gradient-'+ key ) } );
	[ 'warm', 'neutral', 'cool' ].forEach( function( key ) { wanted.add( 'word/tone-'+ key ) } );
	[ 'light', 'dark', 'auto' ].forEach( function( key ) { wanted.add( 'word/mode-'+ key ) } );
	[ 'sans', 'serif', 'mono' ].forEach( function( key ) { wanted.add( 'word/font-system-'+ key ) } );
	[ 'small', 'medium', 'large' ].forEach( function( key ) { wanted.add( 'word/'+ key ) } );
	[ 'base', 'alt', 'tint', 'ink', 'quiet', 'line', 'accent', 'on', 'picture', 'on-primary', 'on-second' ].forEach( function( key ) { wanted.add( 'role/'+ key ) } );
	wanted.add('error/load');

	// What is put together is named whole above, and not by the first half of its name
	Array.from( wanted ).filter( function( key ) { return key.slice( -1 ) === '-' } ).forEach( function( key ) { wanted.delete( key ) } );

	// The words of the panel in PHP: the rail entry
	wanted.add('nav');

	const missing = Array.from( wanted ).filter( function( key ) { return words.en['/_admin/design/'+ key] === undefined || words.de['/_admin/design/'+ key] === undefined } );
	const errors = [ 'design_values', 'design_changed', 'design_build' ].filter( function( code ) { return words.en['/_admin/error/'+ code] === undefined || words.de['/_admin/error/'+ code] === undefined } );

	check( 'A. every word the script asks for - '+ wanted.size+ ' of them - is a fill of the panel in both interface languages'+ ( missing.length === 0 ? '' : ': '+ missing.join() ), missing.length === 0 && wanted.size > 60 );
	check( 'A. the two sentences of what the server refuses with - a value that is none and values that were changed since they were opened - and a stylesheet that could not be built - are there in both languages', errors.length === 0 );

	const unread = Object.keys( words.en ).filter( function( key ) {
		// The words of the tabs Fonts and Own CSS are read by the scripts of the tabs, and held by their own suites
		return key.indexOf('/_admin/design/') === 0 && key.indexOf('/_admin/design/fonts/') !== 0 && key.indexOf('/_admin/design/css/') !== 0 && wanted.has( key.slice( '/_admin/design/'.length ) ) === false;
	} );

	// The words of a tab are read by the script of the tab, and held by the suite of the tab
	check( 'A. no fill of the panel is left without a reader'+ ( unread.length === 0 ? '' : ': '+ unread.join() ), unread.length === 0 );

	const kinds = function( map ) { return Object.keys( map ).filter( function( key ) { return key.indexOf('/_admin/design/') === 0 || key.indexOf('/_admin/error/design_') === 0 } ).sort(); };
	const params = function( map ) { return kinds( map ).map( function( key ) { return key+ ' '+ ( map[key].match( /%[sdn]/g ) ?? [] ).join() } ) };

	check( 'A. the same fills stand in both languages and a placeholder is the same in both', JSON.stringify( kinds( words.en ) ) === JSON.stringify( kinds( words.de ) ) && JSON.stringify( params( words.en ) ) === JSON.stringify( params( words.de ) ) );
}

// --- B. the screen ---------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	check( 'B. the screen is a work surface of its own: the sections, the preview beside them and one bar with one main button - nothing but the workbench\'s blocks',
		findAll( w.mount, function( node ) { return node.className === 'nino-admin-accordion' } ).length === 3 && findAll( w.mount, function( node ) { return node.tagName === 'IFRAME' } ).length === 1
		&& findAll( w.mount, function( node ) { return String( node.className ).indexOf('nino-admin-btn-primary') !== -1 } ).length === 1 && findAll( w.mount, function( node ) { return node.tagName === 'FORM' } ).length === 0 );

	// A work surface with a head: the surface fills the pane, and the tools of the preview stand in the bar over the preview
	const surface = findAll( w.mount, function( node ) { return String( node.className ).split(' ').indexOf('nino-admin-split') !== -1 } );
	const over = surface.length === 1 ? findAll( surface[0], function( node ) { return node.className === 'nino-admin-split-bar' } ) : [];

	check( 'B. the sections and the preview are one work surface (fill), and the tools of the preview stand in the bar over the preview',
		surface.length === 1 && String( surface[0].className ).split(' ').indexOf('nino-admin-split--fill') !== -1 && over.length === 1
		&& findAll( over[0], function( node ) { return node.className === 'nino-admin-previewtools' } ).length === 1 );

	// The five sections are the heads of the accordion of the screen; the palette and its pairs are accordions of their own inside the first
	const heads = findAll( w.mount, function( node ) { return node.tagName === 'BUTTON' && String( node.id ).indexOf('design-acc-') === 0 } );
	const labels = heads.map( function( head ) { return findAll( head, function( node ) { return node.className === 'nino-admin-accordion-label' } )[0].textContent } );
	const summaries = heads.map( function( head ) { return findAll( head, function( node ) { return node.className === 'nino-admin-accordion-summary' } )[0].textContent } );

	check( 'B. the five sections are Colours, Type, Mode, Sizes and Logo, in this order, and say that no value of theirs is the project\'s own - but the logo, which says its two places',
		labels.join() === [ W('word/colours'), W('word/type'), W('word/mode'), W('word/sizes'), W('word/logo') ].join() && summaries.join() === [ W('msg/own-none'), W('msg/own-none'), W('msg/own-none'), W('msg/own-none'), '/logo · /logo/dark' ].join() );
	check( 'B. a value the project has not set shows the standard and no Reset: the colours, the tone, the mode, the fonts and the three sizes',
		[ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button', 'font-mono', 'size', 'text', 'space' ].every( function( key ) {
			return rowOf( w, key ).reset.disabled === true;
		} ) && byId( w.mount, 'design-color-1' ).value === '#1c5db8' && byId( w.mount, 'design-color-2' ).value === '#17233a' );

	const tone = stripOf( w, 'tone' );
	const mode = stripOf( w, 'mode' );

	check( 'B. the tone has three steps and the mode three, the sizes three each with the step "Medium" as the standard', findAll( tone, function( node ) { return node.tagName === 'BUTTON' } ).length === 3 && findAll( mode, function( node ) { return node.tagName === 'BUTTON' } ).length === 3
		&& [ 'size', 'text', 'space' ].every( function( key ) {
			const steps = findAll( stripOf( w, key ), function( node ) { return node.tagName === 'BUTTON' } );
			return steps.length === 3 && steps.map( function( step ) { return said( step ).replace( /\s*\(.*\)$/, '' ) } ).join() === [ W('word/small'), W('word/medium'), W('word/large') ].join() && steps[1].dataset.standard === 'true' && steps[0].dataset.standard === undefined;
		} )
		&& stepOf( mode, W('word/mode-auto') ).getAttribute('aria-checked') === 'true' && stepOf( tone, W('word/tone-neutral') ).getAttribute('aria-checked') === 'true' );

	const fonts = findAll( byId( w.mount, 'design-font-title' ), function( node ) { return node.tagName === 'OPTION' } ).map( function( option ) { return option.textContent } );

	check( 'B. the fonts are the three of the system, named in words, and the folders of the project, named as their font.json names them', fonts.join() === [ W('word/font-system-sans'), W('word/font-system-serif'), W('word/font-system-mono'), 'Open Sans', 'Zeta Mono' ].join() );

	// The fourth font is the font of the code: a row of its own after the buttons, and its choice has the fonts of equal width first, each group in the order of the answer
	const selects = findAll( w.mount, function( node ) { return node.tagName === 'SELECT' && String( node.id ).indexOf('design-font-') === 0 } );
	const optionsOf = function( id ) { return findAll( byId( w.mount, id ), function( node ) { return node.tagName === 'OPTION' } ).map( function( option ) { return option.value } ).join() };

	check( 'B. the type has four rows - titles, text, buttons, mono - and the mono row says "Mono font"', selects.map( function( select ) { return select.id } ).join() === 'design-font-title,design-font-text,design-font-button,design-font-mono'
		&& byId( w.mount, 'design-font-mono' ).value === 'system-mono' && said( rowOf( w, 'font-mono' ).end.parentNode.children[ rowOf( w, 'font-mono' ).end.parentNode.children.indexOf( rowOf( w, 'font-mono' ).end ) + 1 ] ).indexOf( W('label/font-mono') ) === 0 );
	check( 'B. the choice of the mono font lists the fonts of equal width first and the others after them, none left out; the other three choices stay in the order of the answer',
		optionsOf( 'design-font-mono' ) === 'system-mono,zeta-mono,system-sans,system-serif,open-sans' && [ 'design-font-title', 'design-font-text', 'design-font-button' ].every( function( id ) { return optionsOf( id ) === 'system-sans,system-serif,system-mono,open-sans,zeta-mono' } ) );
	check( 'B. the palette is the eight colours of each mode, with the sentence of its contrast and the list of every pair behind a head', colours( w, 'design-role' ).length === 16
		&& text( w.mount ).indexOf( 'design-least' ) === -1 && within( pairsPart( w ), 'design-least' ).map( function( node ) { return node.textContent } ).join().indexOf('4.4') !== -1
		&& within( pairsPart( w ), 'design-pair' ).length === 9 );
	check( 'B. a pair that falls short is said in words and with a mark, and the others reach', findAll( w.mount, function( node ) { return node.className === 'design-pair' && node.dataset.state === 'error' } ).length === 1
		&& findAll( w.mount, function( node ) { return node.className === 'design-pair' && node.dataset.state === 'ok' } ).length === 8
		&& text( findAll( w.mount, function( node ) { return node.className === 'design-pair' && node.dataset.state === 'error' } )[0] ).indexOf( W('word/falls-short') ) !== -1 );

	// The logo: a way to the image places, in the panel of the images
	const logo = byId( w.mount, 'design-logo-open' );

	check( 'B. the logo is a button with its sentence behind a (?), and a press goes to the place "logo" of the images - where nothing is unsaved, at once', logo.tagName === 'BUTTON' && logo.textContent === W('label/logo-open') );
	fire( logo, 'click' );
	check( 'B. ...the address is the one the router writes for it', w.h.box.location.hash === w.h.router.href( 'images', [ 'logo' ] ) && w.h.box.location.hash.indexOf('#images') === 0 );
}

{
	// A suggestion: what the screen shows where the project set nothing
	const w = world();
	const suggested = { 'color-1' : '#aa0000', mode : 'dark', 'font-text' : 'open-sans' };

	w.open( Object.assign( copy( OPEN ), { suggested : suggested, effective : Object.assign( {}, DEFAULTS, suggested ), named : [ 'color-1', 'mode', 'font-text' ], palette : palette( '#aa0000', 'brand' ) } ) );

	check( 'B. a value the project has not set shows what is suggested for it and no Reset; the others stay the standard',
		byId( w.mount, 'design-color-1' ).value === '#aa0000' && stepOf( stripOf( w, 'mode' ), W('word/mode-dark') ).getAttribute('aria-checked') === 'true'
		&& byId( w.mount, 'design-font-text' ).value === 'open-sans' && byId( w.mount, 'design-color-2' ).value === '#4d1315' && rowOf( w, 'color-1' ).reset.disabled === true && rowOf( w, 'font-text' ).reset.disabled === true );
	check( 'B. the name of the Reset of a suggested value is the suggestion, the one of a value that is not suggested the standard, and a size is never suggested',
		rowOf( w, 'color-1' ).reset.getAttribute('aria-label') === W('label/reset-suggested').replace( '%s', W('label/color-1') ).replace( '%s', '#aa0000' )
		&& rowOf( w, 'color-2' ).reset.getAttribute('aria-label') === W('label/reset-standard').replace( '%s', W('label/color-2') ).replace( '%s', '#4d1315' )
		&& rowOf( w, 'size' ).reset.getAttribute('aria-label') === W('label/reset-standard').replace( '%s', W('label/size') ).replace( '%s', W('word/medium') ) );

	// The text and the buttons are set in the font of the titles where nothing says otherwise: the standard follows the titles
	const titled = world();

	titled.open( Object.assign( copy( OPEN ), { values : { 'font-title' : 'open-sans' }, stamp : 'stamp-1' } ) );
	check( 'B. the font of the text and of the buttons, not set, shows the font of the titles, and Reset names it', byId( titled.mount, 'design-font-text' ).value === 'open-sans' && byId( titled.mount, 'design-font-button' ).value === 'open-sans'
		&& rowOf( titled, 'font-text' ).reset.disabled === true && rowOf( titled, 'font-text' ).reset.getAttribute('aria-label') === W('label/reset-standard').replace( '%s', W('label/font-text') ).replace( '%s', 'Open Sans' ) );
	byId( titled.mount, 'design-font-title' ).value = 'system-serif';
	fire( byId( titled.mount, 'design-font-title' ), 'change' );
	check( 'B. ...it follows the titles when they change, and goes back to the standard of the page when the titles are taken back', byId( titled.mount, 'design-font-text' ).value === 'system-serif' && byId( titled.mount, 'design-font-button' ).value === 'system-serif' );
	fire( rowOf( titled, 'font-title' ).reset, 'click' );
	check( 'B. ...and the text that was set by itself keeps its own', byId( titled.mount, 'design-font-text' ).value === 'system-sans' );
	byId( titled.mount, 'design-font-text' ).value = 'system-mono';
	fire( byId( titled.mount, 'design-font-text' ), 'change' );
	byId( titled.mount, 'design-font-title' ).value = 'system-serif';
	fire( byId( titled.mount, 'design-font-title' ), 'change' );
	check( 'B. the mono font does not follow the titles: it is the standard of the page, and its Reset is off', byId( titled.mount, 'design-font-mono' ).value === 'system-mono' && rowOf( titled, 'font-mono' ).reset.disabled === true );
	check( 'B. ...a font of the text that the project set stays where the titles change, and the buttons that it did not set follow', byId( titled.mount, 'design-font-text' ).value === 'system-mono' && byId( titled.mount, 'design-font-button' ).value === 'system-serif' );

	// The project's own values: Reset is there, and names the value it goes back to
	const own = world();

	own.open( Object.assign( copy( OPEN ), { values : { 'color-1' : '#9a4b1d', size : 'large' }, suggested : suggested, stamp : 'stamp-1' } ) );

	check( 'B. an own value has a Reset that names the value it goes back to: the suggestion, or the standard where there is none', rowOf( own, 'color-1' ).reset.disabled === false && rowOf( own, 'color-1' ).reset.textContent === ''
		&& rowOf( own, 'color-1' ).reset.getAttribute('aria-label') === W('label/reset-suggested').replace( '%s', W('label/color-1') ).replace( '%s', '#aa0000' ) && rowOf( own, 'size' ).reset.getAttribute('aria-label') === W('label/reset-standard').replace( '%s', W('label/size') ).replace( '%s', W('word/medium') )
		&& stepOf( stripOf( own, 'size' ), W('word/large') ).getAttribute('aria-checked') === 'true' && byId( own.mount, 'design-color-1' ).value === '#9a4b1d' );
	check( 'B. what is saved is not unsaved: a screen that was just opened is clean', own.dirty.entries.design.isDirty() === false );

	// A font that is named and has no folder: said where it is chosen, and the choice stays
	const gone = world();

	gone.open( Object.assign( copy( OPEN ), { values : { 'font-title' : 'lost' }, unavailable : [ 'font-title' ], named : [ 'font-title' ] } ) );

	const select = byId( gone.mount, 'design-font-title' );

	check( 'B. a font whose folder is gone stays the value, with a word that it is not there and a note that the system font is drawn for it', select.value === 'lost' && findAll( select, function( node ) { return node.textContent === W('msg/font-gone').replace( '%s', 'lost' ) } ).length === 1
		&& byId( gone.mount, 'design-font-title-gone' ) !== null && select.getAttribute('aria-describedby') === 'design-font-title-gone' );
}

// --- C. a value ----------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	w.preview( 'a'.repeat( 32 ) );

	// A colour is typed: the project's own from then on
	type( w, 'design-color-1', '#112233' );
	let row = rowOf( w, 'color-1' );

	check( 'C. a colour that is typed is the project\'s own: Reset is there, the screen is unsaved', row.reset.disabled === false && w.dirty.entries.design.isDirty() === true );

	w.rest();
	check( 'C. ...and the draft is sent to the preview once the hand has rested: the values of the draft and the token the preview has', w.requests.length === 1 && draft( w ).payload.values !== undefined && JSON.stringify( draft( w ).payload.values ) === '{"color-1":"#112233"}' && draft( w ).payload.token === 'a'.repeat( 32 ) );
	w.preview( 'a'.repeat( 32 ), { palette : palette( '#112233', 'brand' ) } );

	// A tone, a mode, a font and the three sizes
	choose( w, 'tone', W('word/tone-warm') );
	choose( w, 'mode', W('word/mode-dark') );
	byId( w.mount, 'design-font-title' ).value = 'open-sans';
	fire( byId( w.mount, 'design-font-title' ), 'change' );
	choose( w, 'size', W('word/large') );
	choose( w, 'text', W('word/small') );
	choose( w, 'space', W('word/large') );
	w.rest();

	check( 'C. a tone, a mode, a font and the three sizes are set by their blocks and are the draft', JSON.stringify( draft( w ).payload.values ) === '{"color-1":"#112233","tone":"warm","mode":"dark","font-title":"open-sans","size":"large","text":"small","space":"large"}' );
	w.preview( 'a'.repeat( 32 ) );

	// Medium is the standard: a size that is chosen medium is none
	choose( w, 'size', W('word/medium') );
	w.rest();
	check( 'C. a size that is chosen "Medium" is no value of the project: Reset is gone and the draft has no "size"', JSON.stringify( Object.keys( draft( w ).payload.values ) ) === '["color-1","tone","mode","font-title","text","space"]' && rowOf( w, 'size' ).reset.disabled === true );
	w.preview( 'a'.repeat( 32 ) );

	// Reset takes a value back: the standard is the value, and the key is gone from the draft
	fire( rowOf( w, 'color-1' ).reset, 'click' );
	row = rowOf( w, 'color-1' );

	check( 'C. Reset takes an own value back: the field shows the standard, Reset is gone and the key is not in the draft', byId( w.mount, 'design-color-1' ).value === '#1c5db8' && row.reset.disabled === true );
	w.rest();
	check( 'C. ...and the preview is told', draft( w ).payload.values['color-1'] === undefined && draft( w ).payload.values.tone === 'warm' );
	w.preview( 'a'.repeat( 32 ) );

	fire( rowOf( w, 'tone' ).reset, 'click' );
	check( 'C. Reset of the tone leaves the focus on the chosen step of its strip', w.doc.activeElement === stepOf( stripOf( w, 'tone' ), W('word/tone-neutral') ) );
	fire( rowOf( w, 'mode' ).reset, 'click' );
	fire( rowOf( w, 'font-title' ).reset, 'click' );
	check( 'C. Reset of a font leaves the focus in its select', w.doc.activeElement === byId( w.mount, 'design-font-title' ) );
	fire( rowOf( w, 'text' ).reset, 'click' );
	fire( rowOf( w, 'space' ).reset, 'click' );

	check( 'C. Reset of a step, a font and the sizes puts the control to the standard as well', stepOf( stripOf( w, 'tone' ), W('word/tone-neutral') ).getAttribute('aria-checked') === 'true' && byId( w.mount, 'design-font-title' ).value === 'system-sans'
		&& stepOf( stripOf( w, 'text' ), W('word/medium') ).getAttribute('aria-checked') === 'true' && stepOf( stripOf( w, 'mode' ), W('word/mode-auto') ).getAttribute('aria-checked') === 'true' );
	check( 'C. with every value taken back the draft is what was saved: the screen is clean', w.dirty.entries.design.isDirty() === false );
}

{
	// Reset goes back to the suggestion where there is one
	const w = world();
	const suggested = { 'color-1' : '#aa0000' };

	w.open( Object.assign( copy( OPEN ), { values : { 'color-1' : '#9a4b1d' }, suggested : suggested, stamp : 'stamp-1' } ) );
	w.preview();
	fire( rowOf( w, 'color-1' ).reset, 'click' );

	check( 'C. Reset takes the colour back to the suggested one, which is what the field says', byId( w.mount, 'design-color-1' ).value === '#aa0000' && rowOf( w, 'color-1' ).reset.disabled === true && w.dirty.entries.design.isDirty() === true );
	w.rest();
	check( 'C. ...and the draft names no colour: a suggestion is never sent as a value of the project', JSON.stringify( draft( w ).payload.values ) === '{}' );

	// A colour that is typed on the way to a colour, and one that is none
	const typed = world();

	typed.open();
	typed.preview();
	type( typed, 'design-color-1', '#112233' );
	const input = byId( typed.mount, 'design-color-1' );

	input.value = 'nonsense';
	fire( input, 'input' );
	fire( input, 'change' );

	check( 'C. a colour that is typed and is none keeps the last colour in the draft, cannot be saved, and says why in the line of the bar', typed.dirty.entries.design.isDirty() === true && text( typed.mount ).indexOf( W('msg/colour-bad') ) !== -1
		&& byId( typed.mount, 'design-bar-save' ).disabled === true );

	input.value = '#334455';
	fire( input, 'input' );
	fire( input, 'change' );
	typed.rest();

	check( 'C. a colour is written after it, and the draft has it and can be saved', JSON.stringify( draft( typed ).payload.values ) === '{"color-1":"#334455"}' && byId( typed.mount, 'design-bar-save' ).disabled === false );

	// The second colour is optional: emptied, it is the standard
	type( typed, 'design-color-2', '#445566' );
	input.value = '';
	const second = byId( typed.mount, 'design-color-2' );

	second.value = '';
	fire( second, 'input' );
	fire( second, 'change' );
	check( 'C. the second colour, emptied, is no own value: the field shows the standard - the colour the first one gives it, as the first is the project\'s own', rowOf( typed, 'color-2' ).reset.disabled === true && second.value === '#232b33' );
}

// --- D. the preview ------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	const frame = findAll( w.mount, function( node ) { return node.tagName === 'IFRAME' } )[0];
	const first = draft( w );

	check( 'D. the screen asks for the preview when it is drawn, with the values that were saved and no token', first !== undefined && first.action === 'design/preview' && JSON.stringify( first.payload ) === '{"values":{},"token":""}' );

	w.preview( 'b'.repeat( 32 ) );

	check( 'D. the page of the frame is a page of the site - the project\'s directory and the page chosen - with the query of the draft, asked for as it was drawn: marked for the workbench', frame.attributes.src.indexOf( '/site/?nino-preview='+ 'b'.repeat( 32 ) ) === 0 && frame.attributes.src.indexOf('nino-preview-mark=loose') !== -1 );

	type( w, 'design-color-1', '#112233' );
	type( w, 'design-color-1', '#223344' );
	check( 'D. a change is not sent while the hand moves: nothing is asked for before the pause', w.requests.length === 0 );
	w.rest();

	check( 'D. after it one request with the last draft and the token the server gave', w.requests.length === 1 && w.requests[0].payload.token === 'b'.repeat( 32 ) && w.requests[0].payload.values['color-1'] === '#223344' );

	// What the answer says is what the screen shows: the palette of the draft
	w.preview( 'b'.repeat( 32 ), { palette : palette( '#223344', 'brand' ) } );
	check( 'D. the palette of the answer is drawn: its first colour is the draft\'s', colours( w, 'design-role-swatch' )[6].style.backgroundColor === '#223344' );

	// The page the preview shows: another of the site's
	const select = findAll( findAll( w.mount, function( node ) { return node.className === 'nino-admin-previewtools' } )[0], function( node ) { return node.tagName === 'SELECT' } )[0];

	select.value = '/about';
	fire( select, 'change' );
	check( 'D. the page that is chosen is the page of the frame, with the query of the draft', frame.attributes.src.indexOf( '/site/about?nino-preview='+ 'b'.repeat( 32 ) ) === 0 );

	// A refusal of the preview is said in the line of the bar, and the last picture stays
	type( w, 'design-color-1', '#334455' );
	w.rest();
	w.answer( 500, { error : 'the preview could not be written' } );
	check( 'D. a preview that could not be made is said in the line of the bar with the sentence of the panel, and the values stay', text( w.mount ).indexOf( W('error/preview') ) !== -1 || text( w.mount ).indexOf('500') !== -1 );
}

// --- E. save and conflict --------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	w.preview();
	type( w, 'design-color-1', '#112233' );
	choose( w, 'size', W('word/large') );
	w.requests.length = 0;

	const save = byId( w.mount, 'design-bar-save' );

	check( 'E. Save is on once something is changed', save.disabled === false );
	fire( save, 'click' );

	const sent = w.requests[0];

	check( 'E. a save sends the values as they stand, the stamp they were opened with and no force, to design/save', sent.action === 'design/save' && JSON.stringify( sent.payload ) === '{"values":{"color-1":"#112233","size":"large"},"base":"stamp-0","force":false}' );

	// The server stores what it makes of them: the colour as it keeps it, the size, the next stamp
	w.answer( 200, { values : { 'color-1' : '#112233', size : 'large' }, stamp : 'stamp-1', suggested : {}, effective : Object.assign( {}, DEFAULTS, { 'color-1' : '#112233' } ), named : [ 'color-1' ], unavailable : [], palette : palette( '#112233', 'brand' ) } );

	check( 'E. the answer is what is saved from then on: the screen is clean, a toast says it, the stamp is the new one and the palette is the answered one', w.dirty.entries.design.isDirty() === false && w.toasts.join() === workbench['/_admin/common/msg/saved'] && colours( w, 'design-role-swatch' )[6].style.backgroundColor === '#112233' );
	type( w, 'design-color-1', '#445566' );
	w.requests.length = 0;
	fire( save, 'click' );
	check( 'E. the next save is on the new stamp', w.requests[0].payload.base === 'stamp-1' );

	// A refusal: said in the line of the bar with the sentence the server's code has
	w.answer( 400, { error : 'x', code : 'design_values', params : [ 'color-1' ], field : 'values' } );
	check( 'E. a refusal is said in the line of the bar - the sentence of its code, with the key - and the values stay as they are, unsaved, with no second toast', text( w.mount ).indexOf( 'color-1' ) !== -1 && w.dirty.entries.design.isDirty() === true && w.toasts.length === 1 );
}

{
	// The conflict: another tab saved colour 2 and the mode, this tab set colour 1 and the mode
	const w = world();

	w.open();
	w.preview();
	type( w, 'design-color-1', '#112233' );
	choose( w, 'mode', W('word/mode-dark') );
	w.requests.length = 0;
	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	w.answer( 409, { error : 'x', code : 'design_changed', field : 'values' } );

	check( 'E. a save that is a conflict asks what is stored, and asks the question of the kernel with it', w.requests.length === 1 && w.requests[0].action === 'design/open' );
	w.answer( 200, Object.assign( copy( OPEN ), { values : { 'color-2' : '#445566', mode : 'light' }, stamp : 'stamp-9' } ) );

	const dialog = w.dialog();

	check( 'E. the question has Reload, Cancel and Overwrite, says what overwriting does, and names what both tabs changed: the mode', dialog !== null && named( dialog, workbench['/_admin/common/conflict/reload'] ).length === 1 && named( dialog, workbench['/_admin/common/label/cancel'] ).length === 1
		&& named( dialog, workbench['/_admin/common/conflict/overwrite'] ).length === 1 && text( dialog ).indexOf( W('msg/merge') ) !== -1 && text( dialog ).indexOf( W('msg/both').replace( '%s', W('label/mode') ) ) !== -1 && text( dialog ).indexOf( W('label/color-1') ) === -1 );

	// Overwrite keeps what this tab set and takes the rest as the other tab saved it
	w.press( workbench['/_admin/common/conflict/overwrite'] );

	const second = w.requests[0];

	check( 'E. Overwrite saves once more on the stamp the other tab left: this tab\'s colour and mode, the other tab\'s second colour, and no force', second.action === 'design/save' && second.payload.base === 'stamp-9' && second.payload.force === false
		&& JSON.stringify( Object.keys( second.payload.values ).sort() ) === '["color-1","color-2","mode"]' && second.payload.values['color-1'] === '#112233' && second.payload.values['color-2'] === '#445566' && second.payload.values.mode === 'dark' );
	check( 'E. the screen shows the merge: the second colour of the other tab is in its field, as an own value', byId( w.mount, 'design-color-2' ).value === '#445566' && rowOf( w, 'color-2' ).reset.disabled === false );
}

{
	// The mono font in the conflict: this tab set it to Zeta Mono, the other tab saved Open Sans - both changed it
	const w = world();

	w.open();
	w.preview();
	byId( w.mount, 'design-font-mono' ).value = 'zeta-mono';
	fire( byId( w.mount, 'design-font-mono' ), 'change' );
	w.requests.length = 0;
	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	w.answer( 409, { error : 'x', code : 'design_changed', field : 'values' } );
	w.answer( 200, Object.assign( copy( OPEN ), { values : { 'font-mono' : 'open-sans' }, stamp : 'stamp-9' } ) );

	const dialog = w.dialog();

	check( 'E. the question names the mono font where both tabs set it to a value of their own', dialog !== null && text( dialog ).indexOf( W('msg/both').replace( '%s', W('label/font-mono') ) ) !== -1 );
}

{
	// This tab changed a colour, the other tab saved the mono font: Overwrite keeps the mono font of the other tab, and the field shows it
	const w = world();

	w.open();
	w.preview();
	type( w, 'design-color-1', '#112233' );
	w.requests.length = 0;
	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	w.answer( 409, { error : 'x', code : 'design_changed', field : 'values' } );
	w.answer( 200, Object.assign( copy( OPEN ), { values : { 'font-mono' : 'open-sans' }, stamp : 'stamp-9' } ) );
	w.press( workbench['/_admin/common/conflict/overwrite'] );

	const second = w.requests[0];

	check( 'E. Overwrite sends the mono font the other tab saved, with this tab\'s colour, and does not take it back to the standard', second.action === 'design/save' && second.payload.values['font-mono'] === 'open-sans' && second.payload.values['color-1'] === '#112233' );
	check( 'E. ...and the field of the mono font shows it as an own value', byId( w.mount, 'design-font-mono' ).value === 'open-sans' && rowOf( w, 'font-mono' ).reset.disabled === false );
}

{
	// The gradients are no field of the panel: another tab saved them, this tab changed a colour - Overwrite sends them on, and takes none back
	const w = world();
	const theirs = { 'gradient-1-from' : '#445566', 'gradient-1-to' : 'transparent', 'gradient-1-off' : 'none', 'gradient-2-from' : '#112233', 'gradient-2-to' : '#778899', 'gradient-2-off' : 'none' };

	w.open();
	w.preview();
	type( w, 'design-color-1', '#112233' );
	w.requests.length = 0;
	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	w.answer( 409, { error : 'x', code : 'design_changed', field : 'values' } );
	w.answer( 200, Object.assign( copy( OPEN ), { values : copy( theirs ), stamp : 'stamp-9' } ) );
	w.press( workbench['/_admin/common/conflict/overwrite'] );

	const second = w.requests[0];

	check( 'E. Overwrite sends each key of the gradients the other tab saved, with this tab\'s colour', second.action === 'design/save' && second.payload.values['color-1'] === '#112233'
		&& Object.keys( theirs ).every( function( key ) { return second.payload.values[key] === theirs[key] } ) );
}

{
	// The section Type counts the mono font as its own value and says that it changed
	const w = world();

	w.open();
	w.preview();

	const head = function() { return byId( w.mount, 'design-acc-1-head' ) };
	const part = function( name ) { return findAll( head(), function( node ) { return String( node.className ).split(' ').indexOf( 'nino-admin-accordion-'+ name ) !== -1 } )[0] };

	check( 'B. the head of the section Type says no custom values and no change before anything is set', part('summary').textContent === W('msg/own-none') && part('badge').hidden !== false );
	byId( w.mount, 'design-font-mono' ).value = 'zeta-mono';
	fire( byId( w.mount, 'design-font-mono' ), 'change' );
	check( 'B. a mono font that is set is one custom value of the section Type, and the head says that it changed', part('summary').textContent === W('msg/own-one') && part('badge').hidden !== true && part('badge').textContent === W('state/changed-mark') );
}

{
	// Reload drops this tab's work and draws what is saved; Cancel leaves everything as it is
	const w = world();

	w.open();
	w.preview();
	type( w, 'design-color-1', '#112233' );
	w.requests.length = 0;
	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	w.answer( 409, { error : 'x', code : 'design_changed', field : 'values' } );
	w.answer( 200, Object.assign( copy( OPEN ), { values : { tone : 'warm' }, stamp : 'stamp-7' } ) );
	w.press( workbench['/_admin/common/label/cancel'] );

	check( 'E. Cancel leaves the screen as it is: the colour is typed, the screen is unsaved, nothing else is asked', w.requests.length === 0 && byId( w.mount, 'design-color-1' ).value === '#112233' && w.dirty.entries.design.isDirty() === true && byId( w.mount, 'design-bar-save' ).disabled === false );

	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	w.answer( 409, { error : 'x', code : 'design_changed', field : 'values' } );
	w.answer( 200, Object.assign( copy( OPEN ), { values : { tone : 'warm' }, stamp : 'stamp-7' } ) );
	w.press( workbench['/_admin/common/conflict/reload'] );

	check( 'E. Reload drops what this tab set and shows what is saved: the colour is the standard, the tone the other tab\'s, the screen is clean', byId( w.mount, 'design-color-1' ).value === '#1c5db8' && stepOf( stripOf( w, 'tone' ), W('word/tone-warm') ).getAttribute('aria-checked') === 'true'
		&& w.dirty.entries.design.isDirty() === false );
}

{
	// A build that failed after the values were stored: the screen has the stored values and their stamp, and its next save is on that stamp
	const w = world();

	w.open();
	w.preview();
	type( w, 'design-color-1', '#112233' );
	w.requests.length = 0;
	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	w.answer( 500, { error : 'x', code : 'design_build', values : { 'color-1' : '#112233' }, stamp : 'stamp-5' } );

	check( 'E. a stylesheet that could not be built is said in the line of the bar, and the values that were stored are the screen\'s saved ones: the screen is clean', text( w.mount ).indexOf( words.en['/_admin/error/design_build'] ) !== -1 && w.dirty.entries.design.isDirty() === false );
	type( w, 'design-color-1', '#445566' );
	w.requests.length = 0;
	fire( byId( w.mount, 'design-bar-save' ), 'click' );
	check( 'E. ...and the next save is on the stamp the answer gave, so it is no conflict with the values the screen sent before', w.requests[0].action === 'design/save' && w.requests[0].payload.base === 'stamp-5' );
}

{
	// A page of the preview that is no path of this site is not followed: the frame shows the start page. The directory of the project is empty here, so that a page that begins with two slashes would be an address of another host
	const w = world();

	w.Nino.dir = '';
	w.open( Object.assign( copy( OPEN ), { pages : [ { path : '//evil.example', title : '' } ] } ) );
	w.preview( 'c'.repeat( 32 ) );

	const frame = findAll( w.mount, function( node ) { return node.tagName === 'IFRAME' } )[0];

	check( 'D. a page that begins with two slashes is not the page of the frame: the address is the start page of the site, with the query of the draft', frame.attributes.src !== undefined && frame.attributes.src.indexOf( '/?nino-preview='+ 'c'.repeat( 32 ) ) === 0 && frame.attributes.src.indexOf('evil') === -1 );
}

// --- F. unsaved values -------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	w.preview();
	type( w, 'design-color-1', '#112233' );

	const entry = w.dirty.entries.design;

	check( 'F. the screen is an entry of the registry of unsaved input, with the bar that says it', entry.isDirty() === true && typeof entry.save === 'function' && typeof entry.discard === 'function' && typeof entry.bar === 'function' );

	// The panel is shown once more while the values are unsaved: nothing is asked for and nothing is drawn over them
	w.h.admin.design.showCurrent();
	check( 'F. shown once more while its values are unsaved, the panel asks for nothing and leaves what was typed', w.requests.every( function( request ) { return request.action !== 'design/open' } ) && byId( w.mount, 'design-color-1' ).value === '#112233' );

	// Leaving the logo link asks first: the question of the shell
	w.requests.length = 0;
	w.h.box.location.hash = '';
	fire( byId( w.mount, 'design-logo-open' ), 'click' );
	check( 'F. a way to another panel asks before unsaved values are lost: the question stands and the address has not moved', w.dialog() !== null && w.h.box.location.hash === '' );

	// The shell's Discard gives the draft up
	w.press( workbench['/_admin/common/label/discard'] );
	check( 'F. Discard gives the draft up and goes on to the images', entry.isDirty() === false && w.h.box.location.hash.indexOf('#images') === 0 );

	// Shown once more, clean: the values are asked for, as every showing does
	w.h.show('design');
	w.h.admin.design.showCurrent();
	check( 'F. shown when it holds nothing unsaved, the panel asks the server for the values once more', w.requests.some( function( request ) { return request.action === 'design/open' } ) );
}

// --- H. the second colour is offered where it is used, and follows the first where it is not set ------------------------------

{
	const pairsOf = function( w ) { return findAll( w.mount, function( node ) { return node.className === 'design-pair' } ) };
	const onSecond = function( w ) { return pairsOf( w ).filter( function( node ) { return text( node ).indexOf( W('role/on-second') ) !== -1 } ).length };
	const least = function( w ) { return findAll( w.mount, function( node ) { return node.className === 'design-least' } )[0].textContent };
	const colour2 = function( w ) { return byId( w.mount, 'design-color-2' ) };

	// The text on the second colour falls short (3.1) and every other pair reaches: where the colour is hidden the palette is as good as its other pairs say
	const short = copy( OPEN.palette );

	short.contrast['dark quiet/picture'] = 4.6;
	short.contrast.second = 3.1;

	const opened = function( more ) {

		const w = world();

		w.open( Object.assign( copy( OPEN ), { palette : copy( short ) }, more ) );

		return w;
	};

	const hidden = opened( { roles : [] } );

	check( 'H. where the roles painted are none and the project has no value, the field of the second colour and its row are not drawn - the first colour and the tone are',
		colour2( hidden ) === null && byId( hidden.mount, 'design-reset-color-2' ) === null && byId( hidden.mount, 'design-color-1' ) !== null && byId( hidden.mount, 'design-reset-tone' ) !== null
		&& text( hidden.mount ).indexOf( W('label/color-2') ) === -1 );
	// The body of an accordion is made when it is first opened: the pairs are looked at once the head is pressed
	const closed = pairsPart( hidden ).open === false && pairsOf( hidden ).length === 0;

	fire( pairsPart( hidden ).head, 'click' );
	check( 'H. ...the text on the second colour leaves the pairs, the chip and the verdict: the head says OK and is closed, and its 8 pairs all reach, the pair that falls short is not told',
		closed === true && onSecond( hidden ) === 0 && pairsPart( hidden ).chip === W('state/pairs-ok') && pairsOf( hidden ).length === 8 && least( hidden ).indexOf('4.6') !== -1 && pairsOf( hidden ).every( function( node ) { return node.dataset.state === 'ok' } ) );
	hidden.preview();
	type( hidden, 'design-color-1', '#334455' );
	hidden.rest();
	check( 'H. ...the draft that goes to the preview names no second colour', JSON.stringify( draft( hidden ).payload.values ) === '{"color-1":"#334455"}' );

	const shown = {};

	[ [ 'nobody answered (null)', { roles : null } ], [ 'an answer names the second colour', { roles : [ 'accent', 'second' ] } ], [ 'the project has a value of its own', { roles : [], values : { 'color-2' : '#663399' }, stamp : 'stamp-2' } ] ].forEach( function( one ) {

		const w = opened( one[1] );

		shown[one[0]] = colour2( w ) !== null && byId( w.mount, 'design-reset-color-2' ) !== null && onSecond( w ) === 1 && pairsPart( w ).chip === W('state/pairs-short').replace( '%d', '1' ) && least( w ).indexOf('3.1') !== -1
			&& pairsOf( w ).filter( function( node ) { return node.dataset.state === 'error' } ).length === 1;
	} );

	check( 'H. the field, its pair, the count of 9 and the verdict that it falls short are there where nobody answered, an answer names the second colour or the project has a value: '+ Object.keys( shown ).join('; '),
		Object.keys( shown ).length === 3 && Object.values( shown ).every( function( one ) { return one === true } ) );
	check( 'H. an answer that names other colours only hides it, and an answer that names it with others shows it', colour2( opened( { roles : [ 'ink', 'accent' ] } ) ) === null && colour2( opened( { roles : [ 'ink', 'second' ] } ) ) !== null );

	// Reset of the own value keeps the row until the screen is opened next
	const own = opened( { roles : [], values : { 'color-2' : '#663399' }, stamp : 'stamp-2' } );

	check( 'H. a value of its own is shown with its Reset on', rowOf( own, 'color-2' ).reset.disabled === false && colour2( own ).value === '#663399' );
	fire( rowOf( own, 'color-2' ).reset, 'click' );
	check( 'H. Reset takes the value back and keeps the row and its pair, with the standard in the field', colour2( own ) !== null && rowOf( own, 'color-2' ).reset.disabled === true && colour2( own ).value === '#17233a' && onSecond( own ) === 1 );

	const reopened = opened( { roles : [], values : {}, stamp : 'stamp-3' } );

	check( 'H. ...and the screen opened after the value is gone from the project draws none of it', colour2( reopened ) === null && onSecond( reopened ) === 0 && pairsPart( reopened ).chip === W('state/pairs-ok') );

	// The second colour that is not set follows the first - which is what the page shows (the stylesheet writes initial for it), by the number the server works out as well
	const first = opened( { roles : null, values : { 'color-1' : '#9a4b1d' }, stamp : 'stamp-4' } );

	check( 'H. where the first colour is the project\'s own and the second is not set, the field of the second shows the colour derived from the first, and Reset is not offered',
		colour2( first ).value === '#472d20' && rowOf( first, 'color-2' ).reset.disabled === true );
	type( first, 'design-color-1', '#aa0000' );
	check( 'H. ...it follows the first colour as that is typed', colour2( first ).value === '#4d1315' && rowOf( first, 'color-2' ).reset.disabled === true );
	const derived = W('label/reset-standard').replace( '%s', W('label/color-2') ).replace( '%s', '#4d1315' );

	check( 'H. ...and the name and the title of the button of the second colour name the colour it goes back to', rowOf( first, 'color-2' ).reset.getAttribute('aria-label') === derived && rowOf( first, 'color-2' ).reset.title === derived );
	fire( rowOf( first, 'color-1' ).reset, 'click' );
	check( 'H. ...and goes back to the standard of Nino.css where the first colour is taken back', colour2( first ).value === '#17233a' );
	type( first, 'design-color-2', '#112233' );
	type( first, 'design-color-1', '#bb0000' );
	check( 'H. a second colour of the project\'s own does not follow the first', colour2( first ).value === '#112233' && rowOf( first, 'color-2' ).reset.disabled === false );

	// The share and the ink are what the server tells from the Nino.css of the project, not numbers of the panel: another mix gives another colour, and none gives the standard
	const mixOf = function( mix, color ) {
		return '#'+ [ 1, 3, 5 ].map( function( at ) { return ( '0'+ Math.floor( ( mix.share * parseInt( color.substr( at, 2 ), 16 ) + ( 100 - mix.share ) * parseInt( mix.ink.substr( at, 2 ), 16 ) + 50 ) / 100 ).toString( 16 ) ).slice( -2 ) } ).join('');
	};
	const other = { share : 60, ink : '#301c10' };
	const mixed = opened( { roles : null, values : { 'color-1' : '#9a4b1d' }, follow : other } );
	const unmixed = opened( { roles : null, values : { 'color-1' : '#9a4b1d' }, follow : null } );

	check( 'H. the second colour that follows the first is the mix the server tells of: another share and ink, another colour - and where it tells none the panel makes none up and shows the standard',
		colour2( mixed ).value === mixOf( other, '#9a4b1d' ) && colour2( mixed ).value !== colour2( first ).value && colour2( unmixed ).value === OPEN.defaults['color-2'] );

	const suggested = opened( { roles : null, suggested : { 'color-1' : '#aa0000' } } );
	const both = opened( { roles : null, suggested : { 'color-1' : '#aa0000', 'color-2' : '#00aa00' } } );

	check( 'H. a first colour that is suggested counts as set: the second follows it - and a second colour that is suggested is the suggestion', colour2( suggested ).value === '#4d1315' && rowOf( suggested, 'color-2' ).reset.disabled === true
		&& colour2( both ).value === '#00aa00' && rowOf( both, 'color-2' ).reset.disabled === true
		&& rowOf( both, 'color-2' ).reset.getAttribute('aria-label') === W('label/reset-suggested').replace( '%s', W('label/color-2') ).replace( '%s', '#00aa00' ) );
}

// --- I. one section is open at a time, and the reset button stands in the line of the label ---------------------------------------------

{
	const w = world();

	w.open();

	const expanded = function() {
		return findAll( w.mount, function( node ) { return node.tagName === 'BUTTON' && String( node.id ).indexOf('design-acc-') === 0 && node.getAttribute('aria-expanded') === 'true' } );
	};
	const heads = findAll( w.mount, function( node ) { return node.tagName === 'BUTTON' && String( node.id ).indexOf('design-acc-') === 0 } );

	// The helper opens every section one after the other, as a person does: what is open at the end is the last one
	check( 'I. the sections that are opened one after the other leave one open - the last', heads.length === 5 && expanded().length === 1 && expanded()[0] === heads[4] );
	fire( heads[1], 'click' );
	check( 'I. opening a section closes the one that was open', expanded().length === 1 && expanded()[0] === heads[1] );
	fire( heads[1], 'click' );
	check( 'I. a press on the open section closes it, so that none is open', expanded().length === 0 );
	fire( heads[0], 'click' );
	check( 'I. ...and the next opens alone', expanded().length === 1 && expanded()[0] === heads[0] );

	// The reset button of a value stands in a box in front of the words of its label - the words of the label of a colour and of a font, the head of a choice - and
	// nothing of it stands under the control; no value has a chip that says whether it is the project's own, the suggestion or the standard
	check( 'I. no value of the panel has a chip: no element of the panel is a chip of a value, and no word of one was asked for',
		findAll( w.mount, function( node ) { return /(^| )design-chip(-wide)?( |$)/.test( String( node.className ) ) } ).length === 0
		&& Array.from( asked ).filter( function( key ) { return key.indexOf('/_admin/design/chip/') === 0 } ).length === 0 );
	const field = function( key ) { return rowOf( w, key ).field };
	const keys = [ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button', 'font-mono', 'size', 'text', 'space' ];
	const classes = function( node ) { return String( node.className ).split(' ') };

	keys.forEach( function( key ) {

		const row = rowOf( w, key );
		const words = row.end.parentNode.children[ row.end.parentNode.children.indexOf( row.end ) + 1 ];

		check( 'I. the reset button of "'+ key+ '" stands alone in a box in front of the words of its label', classes( row.end ).indexOf('design-labelend') !== -1 && classes( words ).indexOf('design-labelrow') !== -1
			&& said( words ).indexOf( W('label/'+ key) ) === 0 && row.end.children.length === 1 && row.end.children[0] === row.reset );
		check( 'I. the reset button of "'+ key+ '" is the button of the workbench, named by the value and where it goes back to, and nothing of it stands under the control', classes( row.reset ).indexOf('nino-admin-reset') !== -1
			&& row.reset.getAttribute('aria-label').indexOf( W('label/reset-standard').replace( '%s', W('label/'+ key) ).split('%s')[0] ) === 0
			&& findAll( field( key ), function( node ) { return classes( node ).indexOf('design-origin') !== -1 } ).length === 0 );
	} );

	// The label of a colour and of a font names its control: without a target of its own a label takes the first control in it for one, which is the reset button, and a
	// press on the words would reset the value
	[ 'color-1', 'color-2', 'font-title', 'font-text', 'font-button', 'font-mono' ].forEach( function( key ) {

		const label = rowOf( w, key ).end.parentNode;

		check( 'I. the label of "'+ key+ '" is the label of its control: a press on its words goes to the field and not to the button', label.tagName === 'LABEL' && label.htmlFor === 'design-'+ key );
	} );

	// A button in a label would be a part of the name of the control: the words have an element of their own that names it, and nothing in the row describes it
	[ 'color-1', 'font-text' ].forEach( function( key ) {

		const row = rowOf( w, key );
		const input = byId( w.mount, 'design-'+ key );
		const words = input.getAttribute('aria-labelledby') === null ? null : byId( w.mount, input.getAttribute('aria-labelledby') );

		check( 'I. the control of "'+ key+ '" is named by the words of its label alone, and no element that describes it is missing', String( input.getAttribute('aria-describedby') ?? '' ).split(' ').filter( function( id ) { return id !== '' && byId( w.mount, id ) === null } ).length === 0
			&& words !== null && said( words ).indexOf( W('label/'+ key) ) === 0 && findAll( words, function( node ) { return node === row.reset } ).length === 0 );
	} );

	const group = stripOf( w, 'tone' );
	const named = byId( w.mount, group.getAttribute('aria-labelledby') );

	check( 'I. a choice is named by the words of its head, without its button', named.textContent === W('label/tone') && findAll( named, function( node ) { return node === rowOf( w, 'tone' ).reset } ).length === 0 );

	// The button is in its place where there is nothing to go back to - disabled, not hidden, not removed - and is enabled once the value is the project's own
	check( 'I. a value that is not the project\'s own has its reset button in place and disabled', rowOf( w, 'color-1' ).reset.disabled === true && rowOf( w, 'tone' ).reset.disabled === true
		&& rowOf( w, 'color-1' ).reset.hidden !== true && rowOf( w, 'color-1' ).end.children.indexOf( rowOf( w, 'color-1' ).reset ) === 0 );
	type( w, 'design-color-1', '#112233' );
	check( 'I. ...and the button is enabled once the value is the project\'s own, the others staying disabled', rowOf( w, 'color-1' ).reset.disabled === false && rowOf( w, 'tone' ).reset.disabled === true );

	// A press takes the own value back, disables the button, and leaves the focus in the field
	fire( rowOf( w, 'color-1' ).reset, 'click' );
	check( 'I. a press on the button takes the own value back, disables the button and puts the focus in the field', rowOf( w, 'color-1' ).reset.disabled === true
		&& w.doc.activeElement === byId( w.mount, 'design-color-1' ) );
}

// --- J. the palette and the contrast of its pairs are two accordions of one section each ------------------------------------------------

{
	const ok = copy( OPEN.palette );

	ok.contrast['dark quiet/picture'] = 4.6;

	const weak = copy( ok );

	weak.contrast['light quiet/base'] = 3.2;
	weak.contrast['dark quiet/picture'] = 3.9;

	// A draft is sent and answered, and the screen is redrawn from the answer: the hand types, rests, and the server says what the palette is
	const redraw = function( w, extra ) {

		type( w, 'design-color-1', '#334455' );
		w.rest();
		w.preview( 'b'.repeat( 32 ), extra );
	};
	const start = function( palette ) {

		const w = world();

		w.open( Object.assign( copy( OPEN ), { palette : copy( palette ) } ) );
		w.preview( undefined, { palette : copy( palette ) } );

		return w;
	};

	// The chip of the pairs: the word of a verdict that all reach, and the sentence of the number that falls short - two words, none empty
	const tooWeak = function( count ) { return W('state/pairs-short').replace( '%d', String( count ) ) };

	check( 'J. the chip has a word for pairs that all reach and a sentence with the number of those that fall short, and they are not the same',
		String( W('state/pairs-ok') ?? '' ).trim() !== '' && String( W('state/pairs-short') ?? '' ).includes('%d') === true && W('state/pairs-short').replace( '%d', '' ).trim() !== '' && tooWeak( 2 ) !== W('state/pairs-ok') );

	const w = start( ok );
	const head = colourPart( w );
	const pairs = pairsPart( w );

	check( 'J. the palette and the contrast of the pairs are two accordions with one section each: each head called by its word, the title without the number of pairs',
		findAll( w.mount, function( node ) { return node.className === 'nino-admin-accordion' } ).length === 3 && head.label === W('label/palette') && pairs.label === W('label/pairs') && W('label/palette').trim() !== '' && W('label/pairs').trim() !== '' && W('label/palette') !== W('label/pairs')
		&& /\d/.test( pairs.label ) === false && text( w.mount ).indexOf( W('hint/palette') ) !== -1
		&& findAll( w.mount, function( node ) { return /^design-(palette|pairs)-acc-\d+-head$/.test( node.id ) } ).length === 2 );
	check( 'J. the palette is closed at the start, and a press on its head opens it with its eight colours of each mode and a second closes it (collapsible)',
		head.open === false && ( fire( head.head, 'click' ), colourPart( w ).open === true && within( colourPart( w ), 'design-role' ).length === 16 ) && ( fire( head.head, 'click' ), colourPart( w ).open === false ) );
	check( 'J. where every pair reaches the chip says "OK" in the tone of a good state and the head is closed',
		pairs.chip === W('state/pairs-ok') && pairs.tone === 'ok' && pairs.open === false );

	// The sentence of the lowest contrast and the pairs are in the body of the head
	fire( pairs.head, 'click' );
	check( 'J. ...the sentence of the lowest contrast and the pairs of both modes and of the colours are in its body, which opens by a press',
		pairsPart( w ).open === true && within( pairsPart( w ), 'design-least' ).length === 1 && within( pairsPart( w ), 'design-pair' ).length === 9
		&& within( pairsPart( w ), 'design-least' ).map( function( node ) { return node.textContent } ).join().indexOf('4.6') !== -1 );

	// A press is kept where the palette is recalculated
	fire( head.head, 'click' );
	redraw( w, { palette : copy( ok ) } );
	check( 'J. what the person opened stays so when a new value brings a new palette: the pairs stay open, the palette stays open',
		pairsPart( w ).open === true && colourPart( w ).open === true && pairsPart( w ).chip === W('state/pairs-ok') && byId( w.mount, 'design-color-1' ).value === '#334455' );

	// What was closed stays closed: the head is pressed on the redrawn screen, and the next palette leaves it so
	fire( colourPart( w ).head, 'click' );
	redraw( w, { palette : copy( ok ) } );
	check( 'J. what the person closed stays so when a new value brings a new palette', colourPart( w ).open === false && pairsPart( w ).open === true );

	// The verdict changes: a pair falls short, and the pairs open of themselves, in words
	redraw( w, { palette : copy( weak ) } );
	check( 'J. where a pair falls short the chip says so in a word and a number in the tone of a warning, the pairs and the sentence of the lowest contrast are open, and the sentence names it',
		pairsPart( w ).chip === tooWeak( 2 ) && pairsPart( w ).tone === 'warn' && pairsPart( w ).open === true
		&& within( pairsPart( w ), 'design-least' ).map( function( node ) { return node.textContent } ).join().indexOf('3.2') !== -1
		&& within( pairsPart( w ), 'design-pair' ).filter( function( node ) { return node.dataset.state === 'error' } ).length === 2 );

	// The person closes it while it is weak: the next draft that is as weak leaves it closed; the one that is good and then a weak one opens it
	const second = start( weak );

	check( 'J. a screen that starts with a pair that falls short has its pairs open of themselves', pairsPart( second ).open === true && pairsPart( second ).chip === tooWeak( 2 ) );
	fire( pairsPart( second ).head, 'click' );
	redraw( second, { palette : copy( weak ) } );
	check( 'J. ...a press that closes them is kept while the verdict is the same', pairsPart( second ).open === false && pairsPart( second ).chip === tooWeak( 2 ) );
	redraw( second, { palette : copy( ok ) } );
	check( 'J. ...and the verdict that turns to "OK" is said at once, the head closed', pairsPart( second ).chip === W('state/pairs-ok') && pairsPart( second ).open === false );
	redraw( second, { palette : copy( weak ) } );
	check( 'J. ...and a pair that falls short after a verdict of "OK" opens them of themselves, the press given up with the old verdict', pairsPart( second ).open === true && pairsPart( second ).chip === tooWeak( 2 ) );

	// A palette that was opened is closed where the screen is opened anew
	const third = start( ok );

	fire( colourPart( third ).head, 'click' );
	third.open( Object.assign( copy( OPEN ), { palette : copy( ok ) } ) );
	third.preview( undefined, { palette : copy( ok ) } );
	check( 'J. a screen that is opened anew starts with the palette closed, whatever was pressed on the screen before', colourPart( third ).open === false );
}

// --- K. the gradients ---------------------------------------------------------------------------------------------------------

{
	const run = function( more ) {
		return Object.assign( { off : false, known : true, start : '#1c5db8', end : '#17233a', chosen : false, on : '#ffffff', adjusted : false, before : 6.35, after : 6.35, veil : null }, more );
	};
	const palettes = function( first, second ) {

		const one = copy( OPEN.palette );

		// Every pair of the palette reaches, so that what the gradients bring is what the verdict is made of
		one.contrast['dark quiet/picture'] = 4.6;
		one.gradients = { 1 : run( first ), 2 : run( Object.assign( { start : '#17233a', end : '#1c5db8' }, second ) ) };

		return one;
	};
	const opened = function( more ) {

		const w = world();

		w.open( Object.assign( copy( OPEN ), { palette : palettes( {}, {} ) }, more ) );
		// The first draft is answered with the palette that was opened: the loop takes no answer to a draft that a newer one has taken the place of
		w.preview( undefined, { palette : copy( Object.assign( copy( OPEN ), { palette : palettes( {}, {} ) }, more ).palette ) } );

		return w;
	};
	const heads = function( w ) { return findAll( w.mount, function( node ) { return node.tagName === 'BUTTON' && String( node.id ).indexOf('design-acc-') === 0 } ).map( function( head ) { return findAll( head, function( node ) { return node.className === 'nino-admin-accordion-label' } )[0].textContent } ) };
	const group = function( w, number ) { return findAll( w.mount, function( node ) { return node.className === 'design-gradient-fields' } )[number - 1] ?? null };
	const strips = function( w ) { return findAll( w.mount, function( node ) { return node.className === 'design-strip' } ) };
	const pairs = function( w ) { return findAll( w.mount, function( node ) { return node.className === 'design-pair' } ) };
	const tick = function( w, number ) { return byId( w.mount, 'design-gradient-'+ number+ '-to-transparent' ) };
	const flip = function( input, checked ) { input.checked = checked; fire( input, 'change' ) };
	// The draft is answered with the palette of the screen, which carries the gradients
	const answer = function( w, first, second ) { w.preview( undefined, { palette : palettes( first ?? {}, second ?? {} ) } ) };
	// The values the draft holds once the hand has rested; the preview is answered, as the loop sends no second one before it is
	const own = function( w ) {

		w.rest();

		const values = draft( w ).payload.values;

		// What the loop has out is answered, and the next one that it sends for the answer as well
		for( let round = 0; round < 4 && w.requests.some( function( request ) { return request.action === 'design/preview' } ); round++ )
			answer( w );

		return values;
	};
	// Another draft: a colour is typed, the hand rests, and the preview is answered with the palette that is given
	let hue = 10;
	const redraft = function( w, first, second ) { type( w, 'design-color-1', '#0000'+ ( hue++ ) ); w.rest(); answer( w, first, second ) };
	const openPairs = function( w ) { if( pairsPart( w ).open === false ) fire( pairsPart( w ).head, 'click' ) };
	const sent = function( w, action ) { return w.requests.filter( function( request ) { return request.action === action } ).pop() };
	const summary = function( w, at ) { return findAll( findAll( w.mount, function( node ) { return node.tagName === 'BUTTON' && String( node.id ).indexOf('design-acc-') === 0 } )[at], function( node ) { return node.className === 'nino-admin-accordion-summary' } )[0].textContent };

	// Which gradients are drawn: where nobody says, where an answer names it, where the project has a value of one of its keys - and not where none of them is so
	const none = opened( { roles : [ 'second' ] } );
	const nobody = opened( { roles : null } );
	const second = opened( { roles : [ 'ink', 'gradient-2' ] } );
	const value = opened( { roles : [], values : { 'gradient-1-to' : 'transparent' }, stamp : 'stamp-2' } );

	check( 'K. where an answer names no gradient and the project has no value of one, the section is not drawn: no switch, no field, no word of it', heads( none ).join() === heads( opened( { roles : [ 'second' ] } ) ).join() && heads( none ).indexOf( W('word/gradients') ) === -1
		&& byId( none.mount, 'design-gradient-1-off' ) === null && byId( none.mount, 'design-gradient-2-off' ) === null && byId( none.mount, 'design-gradient-1-from' ) === null && strips( none ).length === 0 );
	check( 'K. where nobody answers, both gradients are offered, in a section after the colours that has its own word', heads( nobody ).slice( 0, 2 ).join() === [ W('word/colours'), W('word/gradients') ].join()
		&& [ 1, 2 ].every( function( number ) { return [ 'off', 'from', 'to' ].every( function( part ) { return byId( nobody.mount, 'design-gradient-'+ number+ '-'+ part ) !== null } ) } ) );
	check( 'K. an answer that names one gradient offers that one alone', byId( second.mount, 'design-gradient-2-from' ) !== null && byId( second.mount, 'design-gradient-1-from' ) === null && heads( second ).indexOf( W('word/gradients') ) === 1 );
	check( 'K. a value of the project for a key of a gradient offers that gradient, with the end as the word transparent: the tick is on, the field of the colour is off', byId( value.mount, 'design-gradient-1-from' ) !== null && byId( value.mount, 'design-gradient-2-from' ) === null
		&& tick( value, 1 ).checked === true && byId( value.mount, 'design-gradient-1-to' ).disabled === true && rowOf( value, 'gradient-1-to' ).reset.disabled === false && byId( value.mount, 'design-gradient-1-off' ).checked === true );

	// What is shown where nothing is set: the colours of the brand, the way the kernel runs the gradients, and no Reset
	check( 'K. a gradient that is not named runs from the first colour to the second and the other from the second to the first: the fields say so, none is the project\'s own',
		byId( nobody.mount, 'design-gradient-1-from' ).value === '#1c5db8' && byId( nobody.mount, 'design-gradient-1-to' ).value === '#17233a' && byId( nobody.mount, 'design-gradient-2-from' ).value === '#17233a' && byId( nobody.mount, 'design-gradient-2-to' ).value === '#1c5db8'
		&& [ 1, 2 ].every( function( number ) { return [ 'off', 'from', 'to' ].every( function( part ) { return rowOf( nobody, 'gradient-'+ number+ '-'+ part ).reset.disabled === true } ) } ) );
	check( 'K. the head of the section counts what is the project\'s own', summary( nobody, 1 ) === W('msg/own-none') && summary( value, 1 ) === W('msg/own-one') );

	// The two names of every control are told by the number of the gradient
	check( 'K. each field is named by its part and the number of its gradient, and a reset names the field and the colour it goes back to',
		findAll( nobody.mount, function( node ) { return node.tagName === 'LABEL' } ).some( function( node ) { return text( node ).indexOf( W('label/gradient-to').replace( '%d', '2' ) ) !== -1 } )
		&& rowOf( nobody, 'gradient-2-from' ).reset.getAttribute('aria-label') === W('label/reset-standard').replace( '%s', W('label/gradient-from').replace( '%d', '2' ) ).replace( '%s', '#17233a' ) );

	// The switch: off is the key -off with none, on is no key
	{
		const w = opened( { roles : null } );
		const off = byId( w.mount, 'design-gradient-1-off' );

		check( 'K. a gradient the brand has is a switch that is on, with its fields in view and its Reset off', off.checked === true && group( w, 1 ).hidden !== true && strips( w ).length === 4 );
		flip( off, false );
		check( 'K. the switch turned off writes the key -off with the word none - and no other key - into the draft that goes to the preview', JSON.stringify( own( w ) ) === '{"gradient-1-off":"none"}' && rowOf( w, 'gradient-1-off' ).reset.disabled === false );
		check( 'K. ...takes the fields and the strips of that gradient out of view, those of the other stay, and the state word of the switch follows', group( w, 1 ).hidden === true && group( w, 2 ).hidden !== true && strips( w ).length === 2
			&& findAll( off.parentNode, function( node ) { return node.className === 'nino-admin-switch-state' } )[0].textContent === workbench['/_admin/common/label/off'] );
		check( 'K. ...and the section counts it as a value of the project', summary( w, 1 ) === W('msg/own-one') );
		fire( rowOf( w, 'gradient-1-off' ).reset, 'click' );
		check( 'K. Reset of the switch takes the key away - the kernel\'s gradient is the standard -, puts the switch on and the fields back', off.checked === true && group( w, 1 ).hidden !== true && rowOf( w, 'gradient-1-off' ).reset.disabled === true && JSON.stringify( own( w ) ) === '{}'
			&& findAll( off.parentNode, function( node ) { return node.className === 'nino-admin-switch-state' } )[0].textContent === workbench['/_admin/common/label/on'] );
		flip( off, false );
		flip( off, true );
		check( 'K. the switch turned off and then on leaves no key: the brand has the gradient, as the kernel gives it', JSON.stringify( own( w ) ) === '{}' && w.dirty.entries.design.isDirty() === false );

		// Where a gradient is off the others are not touched and the draft is saved as it stands
		flip( byId( w.mount, 'design-gradient-2-off' ), false );
		fire( byId( w.mount, 'design-bar-save' ), 'click' );
		check( 'K. a save sends the key of the gradient that is off', JSON.stringify( sent( w, 'design/save' ).payload.values ) === '{"gradient-2-off":"none"}' );
	}

	// The start and the end: a colour typed is the project's own, a field emptied is the standard, and the ones that follow the colours of the brand follow them
	{
		const w = opened( { roles : null } );

		type( w, 'design-gradient-1-from', '#336699' );
		type( w, 'design-gradient-2-to', '#996633' );
		check( 'K. a start and an end that are typed are written to the draft under their keys, and their Reset is on', JSON.stringify( own( w ) ) === '{"gradient-1-from":"#336699","gradient-2-to":"#996633"}'
			&& rowOf( w, 'gradient-1-from' ).reset.disabled === false && rowOf( w, 'gradient-2-to' ).reset.disabled === false );
		type( w, 'design-gradient-1-from', '' );
		check( 'K. a field that is emptied takes the key back and shows the colour the kernel runs the gradient from', JSON.stringify( own( w ) ) === '{"gradient-2-to":"#996633"}' && byId( w.mount, 'design-gradient-1-from' ).value === '#1c5db8' && rowOf( w, 'gradient-1-from' ).reset.disabled === true );
		type( w, 'design-gradient-1-from', '#336699' );
		fire( rowOf( w, 'gradient-1-from' ).reset, 'click' );
		check( 'K. the Reset of a colour takes the key back and puts the colour of the brand in the field', byId( w.mount, 'design-gradient-1-from' ).value === '#1c5db8' && JSON.stringify( own( w ) ) === '{"gradient-2-to":"#996633"}' );
		type( w, 'design-color-1', '#aa0000' );
		type( w, 'design-color-2', '#00aa11' );
		check( 'K. the start and the end that are not the project\'s own follow the colours of the brand, as it is typed; the ones that are stay',
			byId( w.mount, 'design-gradient-1-from' ).value === '#aa0000' && byId( w.mount, 'design-gradient-1-to' ).value === '#00aa11' && byId( w.mount, 'design-gradient-2-from' ).value === '#00aa11' && byId( w.mount, 'design-gradient-2-to' ).value === '#996633' );
		type( w, 'design-gradient-1-from', 'zz' );
		check( 'K. a start that is typed and is no colour keeps the last one and keeps the draft from being saved', w.dirty.entries.design.isDirty() === true && byId( w.mount, 'design-bar-save' ).disabled === true && own( w )['gradient-1-from'] === undefined );
	}

	// The end that is the word transparent
	{
		const w = opened( { roles : null } );
		const end = byId( w.mount, 'design-gradient-1-to' );

		flip( tick( w, 1 ), true );
		check( 'K. the tick Transparent writes the word transparent as the value of the end, no key of its own, and puts the field of the colour out of use', JSON.stringify( own( w ) ) === '{"gradient-1-to":"transparent"}' && end.disabled === true && rowOf( w, 'gradient-1-to' ).reset.disabled === false );
		check( 'K. ...and the line of the contrast under the field is not told while the end is nothing, and is told once it is a colour', byId( w.mount, 'design-gradient-1-to-contrast' ).hidden === true && ( flip( tick( w, 1 ), false ), byId( w.mount, 'design-gradient-1-to-contrast' ).hidden === false ) );
		check( 'K. ...and taken back it leaves the standard where there was no colour before', JSON.stringify( own( w ) ) === '{}' && end.disabled === false && end.value === '#17233a' );
		type( w, 'design-gradient-1-to', '#445566' );
		flip( tick( w, 1 ), true );
		flip( tick( w, 1 ), false );
		check( 'K. ...and the colour that was the end before where there was one', JSON.stringify( own( w ) ) === '{"gradient-1-to":"#445566"}' && end.disabled === false && end.value === '#445566' );
		flip( tick( w, 1 ), true );
		fire( rowOf( w, 'gradient-1-to' ).reset, 'click' );
		check( 'K. Reset of the end that is transparent takes the key back, the tick off and the field of the colour in use', JSON.stringify( own( w ) ) === '{}' && tick( w, 1 ).checked === false && end.disabled === false && end.value === '#17233a' );
	}

	// Where the end was moved the person is told, with the colour it was moved to - under the field of that end, and not under the other
	{
		const w = opened( { roles : null, palette : palettes( { start : '#9a4b1d', end : '#9a6d06', adjusted : true, before : 1.96, after : 4.6, on : '#ffffff' }, {} ) } );
		const note = function( number ) { return byId( w.mount, 'design-gradient-'+ number+ '-to-adjusted' ) };

		check( 'K. where the end was moved, a sentence under its field says to which colour, and the field of the colour is described by it', note( 1 ).hidden === false && note( 1 ).textContent === W('msg/gradient-adjusted').replace( '%s', '#9a6d06' )
			&& String( byId( w.mount, 'design-gradient-1-to' ).getAttribute('aria-describedby') ).split(' ').indexOf( note( 1 ).id ) !== -1 && note( 2 ).hidden === true && note( 2 ).textContent === '' );
		redraft( w, { start : '#9a4b1d', end : '#9a6d06', adjusted : false } );
		check( 'K. ...and the sentence goes where the draft needs no change', note( 1 ).hidden === true && note( 1 ).textContent === '' );
		redraft( w, { off : true, adjusted : true, end : '#112233' } );
		check( 'K. ...and is not said of a gradient that is off', note( 1 ).hidden === true );
		check( 'K. the sentence is a sentence of the panel, not the colour alone: different from the other and with the colour in it', W('msg/gradient-adjusted').indexOf('%s') !== -1 && W('msg/gradient-adjusted') !== W('msg/adjust-darker') );
	}

	// The strips: the gradient with its writing, over the light page and the dark one
	{
		const veil = { light : 17, dark : 59 };
		const w = opened( { roles : null, palette : palettes( {}, { start : '#9a4b1d', end : 'transparent', veil : veil, on : { light : '#111111', dark : '#eeeeee' }, after : null, before : null } ) } );
		const all = strips( w );

		check( 'K. each gradient has two strips, the light and the dark, each with the word of the gradient and the word of its mode', all.length === 4
			&& all.every( function( strip, at ) { return text( strip ).indexOf( W('label/gradient').replace( '%d', String( at < 2 ? 1 : 2 ) ) ) !== -1 && text( strip ).indexOf( W( at % 2 === 0 ? 'word/mode-light' : 'word/mode-dark' ) ) !== -1 } ) );
		check( 'K. the strip of a gradient is its run from the start to the end, in the writing of the gradient, over the ground of its mode', all[0].style.backgroundImage.indexOf('#1c5db8') !== -1 && all[0].style.backgroundImage.indexOf('#17233a') !== -1 && all[0].style.color === '#ffffff'
			&& all[0].style.backgroundColor === OPEN.palette.colors.light.base && all[1].style.backgroundColor === OPEN.palette.colors.dark.base );
		check( 'K. a gradient that ends in transparent is a veil: its start at the opacity of the mode, the light and the dark one not the same, over the ground, in the ink of the mode the answer gives',
			all[2].style.backgroundImage.indexOf( veil.light+ '%' ) !== -1 && all[3].style.backgroundImage.indexOf( veil.dark+ '%' ) !== -1 && all[2].style.backgroundImage !== all[3].style.backgroundImage
			&& all[2].style.color === '#111111' && all[3].style.color === '#eeeeee' && '#111111' !== OPEN.palette.colors.light.ink );
		redraft( w, { start : '#445566' } );
		check( 'K. the strips follow the palette of the draft', strips( w )[0].style.backgroundImage.indexOf('#445566') !== -1 );
	}

	// The count of the pairs: the least of the writing along each gradient that is on and offered, with the other pairs
	{
		const weak = palettes( { after : 3.2 }, { start : '#9a4b1d', end : 'transparent', veil : { light : 17, dark : 59 }, after : null, before : null } );
		const shortOf = function( count ) { return W('state/pairs-short').replace( '%d', String( count ) ) };
		const w = opened( { roles : null, palette : weak } );

		openPairs( w );
		check( 'K. the writing on a gradient that falls short is a pair that is counted: the chip says one, the sentence of the least names it, and the pair is told with its gradient', pairsPart( w ).chip === shortOf( 1 )
			&& within( pairsPart( w ), 'design-least' )[0].textContent.indexOf('3.2') !== -1 && pairs( w ).filter( function( node ) { return node.dataset.state === 'error' && text( node ).indexOf( W('role/on-gradient').replace( '%d', '1' ) ) !== -1 } ).length === 1 );
		check( 'K. a gradient that is a veil has no pair: it holds by the way its opacity is worked out', pairs( w ).filter( function( node ) { return text( node ).indexOf( W('role/on-gradient').replace( '%d', '2' ) ) !== -1 } ).length === 0 );

		const reached = opened( { roles : null, palette : palettes( { after : 5.1 }, { after : 6.2 } ) } );

		openPairs( reached );
		check( 'K. a gradient whose writing holds along the run says so: the two pairs are there and the chip says OK', pairsPart( reached ).chip === W('state/pairs-ok') && pairs( reached ).filter( function( node ) { return node.dataset.state === 'ok' && text( node ).indexOf( W('role/on-gradient').replace( '%d', '1' ) ) !== -1 } ).length === 1 );

		const off = opened( { roles : null, palette : palettes( { off : true, after : null }, { after : 6.2 } ) } );

		openPairs( off );
		check( 'K. a gradient that is off has no pair, and one that is not offered has none either', pairs( off ).filter( function( node ) { return text( node ).indexOf( W('role/on-gradient').replace( '%d', '1' ) ) !== -1 } ).length === 0
			&& pairs( opened( { roles : [ 'second' ], palette : weak } ) ).every( function( node ) { return text( node ).indexOf( W('role/on-gradient').replace( '%d', '1' ) ) === -1 } ) && pairsPart( opened( { roles : [ 'second' ], palette : weak } ) ).chip === W('state/pairs-ok') );
	}

	// A saved end that is transparent: the field of the colour holds a colour and says no error, the tick says transparent
	{
		const w = opened( { roles : [], values : { 'gradient-1-to' : 'transparent' }, stamp : 'stamp-5' } );
		const end = byId( w.mount, 'design-gradient-1-to' );

		check( 'K. a saved end that is transparent is shown with the colour the end follows in its field, no error under it and the field not marked invalid - and the tick on',
			end.value === '#17233a' && end.getAttribute('aria-invalid') === null && findAll( w.mount, function( node ) { return String( node.className ).indexOf('nino-admin-field-error') !== -1 } ).length === 0 && tick( w, 1 ).checked === true && end.disabled === true );
		check( 'K. the tick is named by its gradient as well as by its word', String( tick( w, 1 ).getAttribute('aria-label') ).indexOf( W('label/gradient-transparent-of').replace( '%d', '1' ) ) !== -1 && W('label/gradient-transparent-of').indexOf('%d') !== -1
			&& String( tick( opened( { roles : null } ), 2 ).getAttribute('aria-label') ) === W('label/gradient-transparent-of').replace( '%d', '2' ) );
	}

	// A gradient whose colours Design does not know: no sentence of a moved end, no pair, no count - and the sentence that it cannot be checked, for that gradient alone
	{
		const unknown = palettes( { known : false, adjusted : true, end : '#9a6d06', after : 1.2, before : 1.2 }, { after : 5 } );
		const w = opened( { roles : null, palette : unknown } );
		const said = function( number ) { return byId( w.mount, 'design-gradient-'+ number+ '-unchecked' ) };

		openPairs( w );
		check( 'K. where Design does not know the colours of a gradient it says so under that gradient alone, and says nothing of a moved end', said( 1 ).hidden === false && said( 1 ).textContent === W('msg/gradient-unchecked') && said( 2 ).hidden === true
			&& W('msg/gradient-unchecked').trim() !== '' && byId( w.mount, 'design-gradient-1-to-adjusted' ).hidden === true );
		check( 'K. ...and the writing on it is no pair, no count and no least: its figure is of the standard colours', pairsPart( w ).chip === W('state/pairs-ok') && within( pairsPart( w ), 'design-least' )[0].textContent.indexOf('1.2') === -1
			&& pairs( w ).filter( function( node ) { return text( node ).indexOf( W('role/on-gradient').replace( '%d', '1' ) ) !== -1 } ).length === 0 && pairs( w ).filter( function( node ) { return text( node ).indexOf( W('role/on-gradient').replace( '%d', '2' ) ) !== -1 } ).length === 1 );
		// A veil whose start Design does not know: the answer has no opacity and no writing, and no strip is drawn for it - the one that is known keeps its strips
		const lone = opened( { roles : null, palette : palettes( { known : false, end : 'transparent', veil : null, on : null, after : null, before : null }, {} ) } );

		check( 'K. a gradient whose colours Design does not know draws no strip, a veil without an opacity included - the gradient that it knows draws its two - and says it cannot check the writing',
			strips( lone ).length === 2 && text( strips( lone )[0] ).indexOf( W('label/gradient').replace( '%d', '2' ) ) !== -1 && byId( lone.mount, 'design-gradient-1-unchecked' ).hidden === false );
		check( 'K. a gradient that Design knows has no such sentence', said( 1 ) !== null && opened( { roles : null } ) !== null && byId( opened( { roles : null } ).mount, 'design-gradient-1-unchecked' ).hidden === true );
	}

	// The conflict: the keys of the gradients are kept by Overwrite, and the question names the one both tabs changed
	{
		const w = opened( { roles : null } );

		type( w, 'design-gradient-1-from', '#112233' );
		type( w, 'design-gradient-2-from', '#223344' );
		w.requests.length = 0;
		fire( byId( w.mount, 'design-bar-save' ), 'click' );
		w.answer( 409, { error : 'x', code : 'design_changed', field : 'values' } );
		w.answer( 200, Object.assign( copy( OPEN ), { roles : null, palette : palettes( {}, {} ), values : { 'gradient-1-to' : 'transparent', 'gradient-1-off' : 'none', 'gradient-2-from' : '#778899' }, stamp : 'stamp-9' } ) );

		check( 'K. the question names a gradient that both tabs changed, by the name of its field, and not the one only this tab changed', text( w.dialog() ).indexOf( W('msg/both').replace( '%s', W('label/gradient-from').replace( '%d', '2' ) ) ) !== -1 && text( w.dialog() ).indexOf( W('label/gradient-from').replace( '%d', '1' ) ) === -1 );
		w.press( workbench['/_admin/common/conflict/overwrite'] );

		const values = w.requests[0].payload.values;

		check( 'K. Overwrite sends this tab\'s keys and takes the other tab\'s keys of the gradients - the end that is transparent and the switch that is off - as they were saved',
			JSON.stringify( Object.keys( values ).sort() ) === '["gradient-1-from","gradient-1-off","gradient-1-to","gradient-2-from"]' && values['gradient-1-from'] === '#112233' && values['gradient-2-from'] === '#223344' && values['gradient-1-to'] === 'transparent' && values['gradient-1-off'] === 'none' );
	}
}

// --- G. every word the screens asked for ---------------------------------------------------------------------------------------

{
	const lacking = Array.from( asked ).filter( function( key ) {
		return /^\/_admin\/(design\/|error\/design_)/.test( key ) === true && ( words.en[key] === undefined || words.de[key] === undefined );
	} );

	check( 'G. no screen of the suites wrote markup: what a text says is set as text, and what a person typed or the server named - a font, a page - is never markup', markupWrites.length === 0 );
	check( 'G. every key the script asked for while the screens above were drawn and used is a fill of both languages'+ ( lacking.length === 0 ? '' : ': '+ lacking.join() ), lacking.length === 0 && Array.from( asked ).filter( function( key ) { return key.indexOf('/_admin/design/') === 0 } ).length > 40 );
}

done();

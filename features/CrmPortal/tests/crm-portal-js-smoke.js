/**
 *	Nino features
 *	crm-portal-js-smoke.js	What portal.js of the feature CrmPortal does over a stand-in of a page: that the pills over the list of projects show the group of their
 *							state and say how many are shown, that the tabs of the page of a project switch the panels, write the open one into the address and go
 *							through the row with the arrow keys, Home and End, that the lightbox of the first visit shows one slide at a time, goes through them with its
 *							buttons and keys and ends with the post of its form, that the card of the home screen is put away for good, and that the field of the form of the data
 *							that the server refused takes the focus. What the stylesheet makes of it
 *							is seen in a browser, not here.
 *
 *							No jsdom, no dependency: the element stand-in of the kernel's harness.
 *
 *	Usage: node features/CrmPortal/tests/crm-portal-js-smoke.js
 *				 NINO_ROOT=../nino node features/CrmPortal/tests/crm-portal-js-smoke.js
 */

/* global require, process, __dirname */

'use strict';

const fs = require('fs');
const path = require('path');
const vm = require('vm');
let checkout = process.env.NINO_ROOT || path.join( __dirname, '../../..' );

try {
	checkout = fs.realpathSync( checkout );
}
catch( error ) {
	checkout = path.resolve( checkout );
}

if( fs.existsSync( path.join( checkout, '_nino/Nino.php' ) ) === false || fs.existsSync( path.join( checkout, 'tests/harness.js' ) ) === false ) {
	console.error( 'No Nino checkout at '+ checkout+ ' - set NINO_ROOT to one, or run the suite from features/CrmPortal/tests/ of a checkout' );
	process.exit( 2 );
}

const { check, done, element } = require( path.join( checkout, 'tests/harness.js' ) );
const source = fs.readFileSync( path.join( __dirname, '../assets/portal.js' ), 'utf8' );

/**
 *	An element with a class, attributes and children
 */
function make( tag, className, attributes, children ) {

	const el = element( tag );
	el.className = className || '';
	Object.keys( attributes || {} ).forEach( function( name ) { el.setAttribute( name, attributes[name] ) } );
	if( attributes && 'value' in attributes )
		el.value = attributes.value;

	( children || [] ).forEach( function( child ) { el.appendChild( child ) } );
	el.getBoundingClientRect = function() { return { left : 0, right : 0 } };
	el.scrollLeft = 0;
	el.scrollTop = 0;
	el.focus = function() { el.document.activeElement = el };
	el.closest = function( selector ) { return el.matches( selector ) ? el : ( el.parentNode === null ? null : el.parentNode.closest !== undefined ? el.parentNode.closest( selector ) : null ) };

	return el;
}

/**
 *	A page over the elements, the script run in it, and what it wrote to the address, the form posts and the storage
 */
function page( build, options ) {

	options = options || {};
	const main = make( 'main', '', {}, build() );
	const log = { replaced : [], posts : [], stored : {}, observed : null };
	const documentStand = {
		readyState : 'complete',
		activeElement : null,
		getElementById : function( id ) { return main.id === id ? main : ( main.querySelectorAll( '#'+ id )[0] ?? null ) },
		querySelector : function( selector ) { return main.querySelector( selector ) },
		querySelectorAll : function( selector ) { return main.querySelectorAll( selector ) },
		addEventListener : function() {},
		documentElement : make( 'html' ),
	};

	( function walk( node ) {
		node.document = documentStand;
		node.children.forEach( walk );
	} )( main );

	const window = {
		addEventListener : function() {},
		matchMedia : function( query ) { return { matches : ( options.standalone === true && query.indexOf( 'standalone' ) !== -1 ) || ( options.wide === true && query.indexOf( 'min-width' ) !== -1 ), addEventListener : function() {} } },
		navigator : { standalone : false },
	};
	const context = vm.createContext( {
		document : documentStand,
		window : window,
		location : { pathname : '/portal/projekte', search : options.search || '', hash : '', origin : 'http://localhost', href : 'http://localhost/portal/projekte' },
		history : { state : null, replaceState : function( state, title, address ) { log.replaced.push( address ) } },
		localStorage : { setItem : function( key, value ) { log.stored[key] = value }, getItem : function( key ) { return key in log.stored ? log.stored[key] : null } },
		fetch : function( address, init ) { log.posts.push( [ address, String( init.body ) ] ); return Promise.resolve( { ok : true, url : address } ) },
		URL : URL,
		URLSearchParams : URLSearchParams,
		MutationObserver : function( fn ) { this.observe = function() { log.observed = fn }; },
		getComputedStyle : function() { return { getPropertyValue : function() { return options.scheme || '' } } },
		console : console,
	} );

	vm.runInContext( source, context, { filename : 'portal.js' } );

	return { main : main, log : log, document : documentStand };
}

// --- the pills over the list of projects ----------------------------------

function projects() {

	const row = function() { return make( 'li', 'crm-projects__row' ) };
	const pill = function( state, pressed ) { return make( 'button', 'crm-filter__pill', { 'data-state' : state, 'aria-pressed' : pressed } ) };

	return [
		make( 'div', 'crm-filter', {}, [ pill( '', 'true' ), pill( 'active', 'false' ), pill( 'done', 'false' ) ] ),
		make( 'p', 'crm-projects__total', { 'data-all': '3 projects', 'data-shown': '{shown} of {total}' } ),
		make( 'ul', 'crm-projects__group', { 'data-group' : 'active' }, [ row(), row() ] ),
		make( 'ul', 'crm-projects__group', { 'data-group' : 'done' }, [ row() ] ),
	];
}

const list = page( projects );
const filter = list.main.querySelector( '.crm-filter' );
const pills = list.main.querySelectorAll( '.crm-filter__pill' );
const groups = list.main.querySelectorAll( '.crm-projects__group' );
const total = list.main.querySelector( '.crm-projects__total' );
filter.hidden = true;

check( 'the pills show the group of their state: all of them shows every group and the number the markup has', groups[0].hidden === false && groups[1].hidden === false && total.textContent === '3 projects' );
pills[1].listeners.click[0]();
check( 'a pill of a state hides the other groups, takes the pressed state itself and the number says how many are shown', groups[0].hidden === false && groups[1].hidden === true && pills[1].getAttribute( 'aria-pressed' ) === 'true' && pills[0].getAttribute( 'aria-pressed' ) === 'false' && total.textContent === '2 of 3' );
pills[2].listeners.click[0]();
check( '...another pill shows the other group', groups[0].hidden === true && groups[1].hidden === false && total.textContent === '1 of 3' );
pills[0].listeners.click[0]();
check( '...and the first pill shows every group once more', groups[0].hidden === false && groups[1].hidden === false && total.textContent === '3 projects' );

// --- the field the server refused ---------------------------------------------

function refused( invalid ) {

	const field = function( marked ) { return make( 'input', 'crm-field__input', marked ? { 'aria-invalid' : 'true' } : {} ) };
	const card = make( 'div', 'crm-data__card crm-card', {}, [ field( false ), field( invalid ), field( false ) ] );

	return [ make( 'div', 'crm-login', {}, [ field( true ) ] ), make( 'form', '', {}, [ card ] ) ];
}

const marked = page( function() { return refused( true ) } );
check( 'the field of the form of the data that the server refused takes the focus, and a field marked anywhere else on the page does not', marked.document.activeElement !== null && marked.document.activeElement === marked.main.querySelector( '.crm-data__card' ).querySelector( '[aria-invalid="true"]' ) );
const clean = page( function() { return refused( false ) } );
check( '...and where the form has no refused field nothing takes the focus', clean.document.activeElement === null );

// --- the tabs of the page of a project --------------------------------------

function project() {

	const tab = function( name, active ) { return make( 'a', 'crm-project__tab'+ ( active ? ' crm-is-active' : '' ), { 'data-tab' : name, id : 'tab-'+ name, href : '/portal/projekte?project=1&tab='+ name } ) };
	const panel = function( name, open ) { const el = make( 'div', 'crm-project__panel', { id : 'crm-project-'+ name } ); el.hidden = open === false; return el };

	return [ make( 'div', 'crm-project__nav', {}, [ tab( 'overview', true ), tab( 'files', false ), tab( 'notes', false ) ] ), panel( 'overview', true ), panel( 'files', false ), panel( 'notes', false ) ];
}

const one = page( project, { search : '?project=1' } );
const tabs = one.main.querySelectorAll( '.crm-project__tab' );
const panels = [ 'overview', 'files', 'notes' ].map( function( name ) { return one.document.getElementById( 'crm-project-'+ name ) } );
const key = function( tab, name ) { let stopped = false; tab.listeners.keydown.forEach( function( fn ) { fn( { key : name, preventDefault : function() { stopped = true } } ) } ); return stopped };

check( 'the tabs become a row of tabs with their panels: the roles, the open one selected, the others out of the order of the keyboard', one.main.querySelector( '.crm-project__nav' ).getAttribute( 'role' ) === 'tablist' && tabs[0].getAttribute( 'role' ) === 'tab' && tabs[0].getAttribute( 'aria-selected' ) === 'true' && tabs[1].getAttribute( 'tabindex' ) === '-1' && panels[1].getAttribute( 'role' ) === 'tabpanel' && panels[0].hidden === false && panels[1].hidden === true );
tabs[1].listeners.click[0]( { button : 0, preventDefault : function() {}, defaultPrevented : false } );
check( 'a click on a tab opens its panel and closes the other, and writes the tab into the address without leaving the page', panels[1].hidden === false && panels[0].hidden === true && tabs[1].getAttribute( 'aria-selected' ) === 'true' && one.log.replaced.at( -1 ) === '/portal/projekte?project=1&tab=files' );
tabs[2].listeners.click[0]( { button : 0, metaKey : true, preventDefault : function() {}, defaultPrevented : false } );
check( 'a click with a modifier key follows the link and changes nothing', panels[2].hidden === true && one.log.replaced.length === 1 );
check( 'the arrow keys go through the row and come round at its ends, Home and End go to its first and last tab, each taking the focus and the panel', key( tabs[1], 'ArrowRight' ) === true && panels[2].hidden === false && one.document.activeElement === tabs[2] && key( tabs[2], 'ArrowRight' ) === true && panels[0].hidden === false && key( tabs[0], 'ArrowLeft' ) === true && panels[2].hidden === false && key( tabs[2], 'Home' ) === true && panels[0].hidden === false && key( tabs[0], 'End' ) === true && panels[2].hidden === false );
check( '...and a key the row does not know is left to the browser', key( tabs[2], 'a' ) === false );

// --- the lightbox of the first visit ---------------------------------------

function welcome( mode ) {

	const button = function( name, tag ) { return make( tag || 'button', '', { [ name ] : '' } ) };
	const slide = function() { return make( 'div', '', { 'data-welcome-slide' : '' } ) };
	const dot = function() { return make( 'button', '', { 'data-welcome-dot' : '' } ) };
	const form = make( 'form', '', { id : 'crm-welcome-form', action : '/.crm/portal/welcome' }, [ make( 'input', '', { name : 'page', value : '/portal' } ), make( 'input', '', { name : 'token', value : 'abc' } ) ] );
	form.action = '/.crm/portal/welcome';
	const dialog = make( 'dialog', 'crm-welcome', { 'data-crm-welcome' : mode }, [
		make( 'div', '', { 'data-welcome-body' : '' }, [ slide(), slide(), slide() ] ),
		make( 'div', '', { 'data-welcome-dots' : '' }, [ dot(), dot(), dot() ] ),
		button( 'data-welcome-prev' ), button( 'data-welcome-next' ), button( 'data-welcome-done' ), button( 'data-welcome-skip' ), form,
	] );
	dialog.hidden = false;
	dialog.close = function() { dialog.open = false };
	dialog.showModal = function() { dialog.open = true };

	return [ make( 'h1', 'crm-head__title' ), dialog ];
}

const first = page( function() { return welcome( 'first' ) } );
const box = first.main.querySelector( 'dialog' );
const slides = first.main.querySelectorAll( '[data-welcome-slide]' );
const prev = first.main.querySelector( '[data-welcome-prev]' );
const next = first.main.querySelector( '[data-welcome-next]' );
const finish = first.main.querySelector( '[data-welcome-done]' );
const visible = function() { return slides.map( function( slide ) { return slide.hidden === false } ).join() };

check( 'the lightbox shows the first slide alone, with Next and without Back and the button to finish', visible() === 'true,false,false' && prev.hidden === true && next.hidden === false && finish.hidden === true );
next.listeners.click[0]();
check( 'Next shows the second slide, and Back is there', visible() === 'false,true,false' && prev.hidden === false && next.hidden === false && box.getAttribute( 'data-direction' ) === 'next' );
box.listeners.keydown.forEach( function( fn ) { fn( { key : 'ArrowRight', preventDefault : function() {} } ) } );
check( 'the arrow key goes on to the last slide, which has the button to finish and no Next', visible() === 'false,false,true' && next.hidden === true && finish.hidden === false );
box.listeners.keydown.forEach( function( fn ) { fn( { key : 'ArrowLeft', preventDefault : function() {} } ) } );
check( 'the other arrow key goes back', visible() === 'false,true,false' );
box.listeners.keydown.forEach( function( fn ) { fn( { key : 'ArrowRight', ctrlKey : true, preventDefault : function() {} } ) } );
check( 'a key with a modifier is no turn of the slide', visible() === 'false,true,false' );
first.main.querySelector( '#crm-welcome-form' ).listeners.submit[0]( { preventDefault : function() {} } );
check( 'finishing posts the form in the background to the address of the form with its fields, closes the window and takes it out of the page', first.log.posts.length === 1 && first.log.posts[0][0] === '/.crm/portal/welcome' && first.log.posts[0][1] === 'page=%2Fportal&token=abc' && box.parentNode === null && first.document.activeElement === first.main.querySelector( '.crm-head__title' ) );

const look = page( function() { return welcome( 'repeat' ) }, { search : '?welcome=1&x=2' } );
const lookSkip = look.main.querySelector( '[data-welcome-skip]' );
lookSkip.listeners.click[0]( { button : 0, preventDefault : function() {}, defaultPrevented : false } );
check( 'the look that keeps nothing posts nothing: Skip ends it, takes the query welcome out of the address and keeps the rest of it', look.log.posts.length === 0 && look.log.replaced.at( -1 ) === '/portal/projekte?x=2' && look.main.querySelector( 'dialog' ) === null );

// --- the card of the home screen -------------------------------------------

function home() {

	const card = make( 'div', '', { 'data-crm-home' : '' }, [ make( 'button', '', { 'data-crm-dismiss' : '' } ) ] );
	card.hidden = true;

	return [ card ];
}

const card = page( home );
const homeCard = card.main.querySelector( '[data-crm-home]' );
check( 'the card of the home screen is shown where the page is no app, the window is under 1024px and the device has not put it away', homeCard.hidden === false );
card.main.querySelector( '[data-crm-dismiss]' ).listeners.click[0]();
check( 'the button that puts it away hides it and writes crm-homescreen to the storage of the device, and nothing is sent', homeCard.hidden === true && card.log.stored['crm-homescreen'] === '1' && card.log.posts.length === 0 );

const away = page( home, { standalone : true } );
check( 'where the page is an app already the card stays hidden', away.main.querySelector( '[data-crm-home]' ).hidden === true );

// Escape is Skip: the key and the cancel of the browser finish the lightbox with its post
const escaped = page( function() { return welcome( 'first' ) } );
escaped.main.querySelector( 'dialog' ).listeners.keydown.forEach( function( fn ) { fn( { key : 'Escape', preventDefault : function() {} } ) } );
check( 'Escape ends the lightbox like Skip: the form is posted and the window is gone', escaped.log.posts.length === 1 && escaped.main.querySelector( 'dialog' ) === null );
const cancelled = page( function() { return welcome( 'first' ) } );
cancelled.main.querySelector( 'dialog' ).listeners.cancel.forEach( function( fn ) { fn( { preventDefault : function() {} } ) } );
check( '...and so does the cancel the browser asks for', cancelled.log.posts.length === 1 && cancelled.main.querySelector( 'dialog' ) === null );

// A swipe of a finger goes through the slides: far enough and more across than down, not with a mouse
const swiped = page( function() { return welcome( 'first' ) } );
const swipeBody = swiped.main.querySelector( '[data-welcome-body]' );
const swipeSlides = swiped.main.querySelectorAll( '[data-welcome-slide]' );
const swipe = function( type, from, to, fromY, toY ) {
	swipeBody.listeners.pointerdown.forEach( function( fn ) { fn( { pointerType : type, clientX : from, clientY : fromY || 0 } ) } );
	swipeBody.listeners.pointerup.forEach( function( fn ) { fn( { clientX : to, clientY : toY || 0 } ) } );
};
const shown = function() { return swipeSlides.map( function( slide ) { return slide.hidden === false } ).join() };
swipe( 'touch', 200, 100 );
check( 'a swipe to the left of a finger shows the next slide', shown() === 'false,true,false' );
swipe( 'touch', 100, 200 );
check( '...a swipe to the right the one before', shown() === 'true,false,false' );
swipe( 'touch', 100, 130 );
swipe( 'touch', 200, 100, 0, 200 );
swipe( 'mouse', 200, 100 );
check( '...and a move that is short, more down than across, or made with a mouse turns nothing', shown() === 'true,false,false' );

// The bar of the browser follows the switch between light and dark
function meta() {

	return [ make( 'meta', '', { name : 'theme-color', media : '(prefers-color-scheme: light)' } ), make( 'meta', '', { name : 'theme-color', media : '(prefers-color-scheme: dark)' } ) ];
}

const dark = page( meta, { scheme : 'dark' } );
const lines = dark.main.querySelectorAll( 'meta' );
check( 'where the page has a theme-color for each scheme and the root says the mode is dark, the line of dark is in force and the line of light is not', dark.log.observed !== null && lines[0].getAttribute( 'media' ) === 'not all' && lines[1].getAttribute( 'media' ) === 'all' );
const free = page( meta, { scheme : '' } );
const freeLines = free.main.querySelectorAll( 'meta' );
check( '...and where the root says nothing the lines are the ones of the page', freeLines[0].getAttribute( 'media' ) === '(prefers-color-scheme: light)' && freeLines[1].getAttribute( 'media' ) === '(prefers-color-scheme: dark)' );

// The card of the home screen is not shown in a window that is wide
const wide = page( home, { wide : true } );
check( 'where the window is 1024px wide or more the card of the home screen stays hidden', wide.main.querySelector( '[data-crm-home]' ).hidden === true );

done();

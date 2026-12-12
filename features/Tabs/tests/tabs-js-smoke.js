/**
 *	Nino
 *	tabs-js-smoke.js		What tabs.js does over a dom stand-in: the roles and the
 *											state it puts on the bar the server wrote, the keys of a
 *											tab list with their wrap at both ends, the id of a field
 *											in the address (when the page opens and when it changes),
 *											that a second run changes nothing and that a page with no
 *											set is left alone.
 *
 *											No jsdom, no dependency: the same element stand-in the
 *											other feature tests build, so this runs with nothing but
 *											node - and the kernel's own Nino.js, which the script
 *											starts through (Nino.events): NINO_ROOT names the
 *											checkout, else it is three levels up, where a project
 *											keeps it.
 *
 *	Usage: node features/Tabs/tests/tabs-js-smoke.js
 *	       NINO_ROOT=../nino node features/Tabs/tests/tabs-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

let checks = 0;
let failures = 0;

function check( label, condition ) {
	checks++;
	if( condition === true ) {
		console.log( '  ok  - '+ label );
		return;
	}
	failures++;
	console.log( 'FAIL  - '+ label );
}

const source = fs.readFileSync( path.join( __dirname, '../assets/tabs.js' ), 'utf8' );
const checkout = process.env.NINO_ROOT || path.join( __dirname, '../../..' );
const kernel = fs.readFileSync( path.join( checkout, '_nino/Nino.js' ), 'utf8' );

/**
 *	One element, with just enough of the interface tabs.js reaches for
 */
function element( classes, attributes ) {

	const el = {
		attributes	: Object.assign( {}, attributes || {} ),
		classes			: ( classes || '' ).split( ' ' ).filter( function( c ) { return c !== '' } ),
		children		: [],
		parentNode	: null,
		hidden			: false,
		focused			: 0,
		scrolled		: 0,
		listeners		: {},
		getAttribute		: function( name ) { return Object.prototype.hasOwnProperty.call( this.attributes, name ) ? this.attributes[name] : null },
		setAttribute		: function( name, value ) { this.attributes[name] = String( value ) },
		focus						: function( options ) { this.focused++; visited.active = this; if( ( options || {} ).preventScroll !== true ) visited.rolling++ },
		scrollIntoView	: function() { this.scrolled++ },
		addEventListener: function( type, fn ) { ( this.listeners[type] = this.listeners[type] || [] ).push( fn ) },
		contains				: function( other ) {
			for( let n = other; n !== null; n = n.parentNode )
				if( n === this ) return true;
			return false;
		},
		append					: function( child ) { child.parentNode = this; this.children.push( child ); return this },
		// What the browser does with a click or a key: the listeners run, in the order they were added
		fire						: function( type, event ) {
			event = Object.assign( { type : type, prevented : false, preventDefault : function() { this.prevented = true } }, event || {} );
			( this.listeners[type] || [] ).forEach( function( fn ) { fn( event ) } );
			return event;
		},
	};

	Object.defineProperty( el, 'id', { get : function() { return el.getAttribute( 'id' ) || '' } } );

	el.classList = {
		add				: function( name ) { if( el.classes.indexOf( name ) === -1 ) el.classes.push( name ) },
		remove		: function( name ) { el.classes = el.classes.filter( function( c ) { return c !== name } ) },
		contains	: function( name ) { return el.classes.indexOf( name ) !== -1 },
	};

	return el;
}

// Where the focus is: the last element that took it
const visited = { active : null, rolling : 0 };

/**
 *	One set as the server writes it: the bar of links, then the fields, each under its title. A label may be given as
 *	{ id, title, inner } - inner is a set standing in that field
 */
function set( labels ) {

	const root = element( 'tabs' );
	const bar = element( 'tabs-bar' );
	const holder = element( 'tabs-panels' );

	labels.forEach( function( label ) {
		bar.append( element( 'tabs-tab', { href : '#'+ label.id, id : label.id+ '-tab' } ) );
		const panel = element( 'tab', { id : label.id, 'aria-labelledby' : label.id+ '-tab' } );
		panel.append( element( 'tab-title' ) );
		const body = element( 'tab-body' );
		panel.append( body );
		if( label.inner ) body.append( label.inner );
		holder.append( panel );
	} );

	root.append( bar ).append( holder );
	return root;
}

/** Every descendant, in the order of the page */
function all( root ) {
	let found = [ root ];
	root.children.forEach( function( child ) { found = found.concat( all( child ) ) } );
	return found;
}

/**
 *	A page of the given roots, the script loaded over it (as often as options.runs says) and the hooks a test needs back
 *
 *	@param		{Array}		roots
 *	@param		{Object}	options		{ hash, runs, noReplace }
 */
function page( roots, options ) {

	options = options || {};

	const body = element( 'body' );
	roots.forEach( function( root ) { body.append( root ) } );

	const listeners = {};
	const timeouts = [];
	const addresses = [];

	const dc = {
		readyState : 'complete',
		querySelector : function() { return null },
		querySelectorAll : function( selector ) {
			return selector === '.tabs' ? all( body ).filter( function( el ) { return el.classList.contains( 'tabs' ) } ) : [];
		},
		getElementById : function( id ) {
			return all( body ).filter( function( el ) { return el.getAttribute( 'id' ) === id } )[0] || null;
		},
		addEventListener : function( type, fn ) { ( listeners[type] = listeners[type] || [] ).push( fn ) },
	};

	const location = { hash : options.hash || '' };
	const history = {
		replaceState : function( state, title, url ) {
			if( options.noReplace === true )
				throw new Error( 'SecurityError' );
			addresses.push( url );
			location.hash = url;
		},
	};
	const windowListeners = {};

	const sandbox = {
		console : console,
		document : dc,
		location : location,
		history : history,
		navigator : { userAgent : 'node' },
		Event : function( type ) { this.type = type },
		addEventListener : function( type, fn ) { ( windowListeners[type] = windowListeners[type] || [] ).push( fn ) },
		dispatchEvent : function() {},
		setTimeout : function( fn ) { timeouts.push( fn ); return timeouts.length },
		setInterval : function() { return 1 },
		clearInterval : function() {},
	};
	sandbox.window = sandbox;

	const context = vm.createContext( sandbox );
	vm.runInContext( kernel, context, { filename : 'Nino.js' } );

	// A script that is loaded twice: each file starts its own callbacks from Nino.js's own ready run, the way the bundle does on a page that carries it twice
	for( let run = 0; run < ( options.runs || 1 ); run++ )
		vm.runInContext( source, context, { filename : 'tabs.js' } );

	// What a callback throws is thrown from a timer a second time, and that one is run here too - a script that fails fails the run
	while( timeouts.length > 0 )
		timeouts.shift()();

	return {
		body : body, addresses : addresses, location : location, document : dc,
		listening : function() { return ( windowListeners['hashchange'] || [] ).length },
		hashchange : function( hash ) {
			location.hash = hash;
			( windowListeners['hashchange'] || [] ).forEach( function( fn ) { fn( { type : 'hashchange' } ) } );
		},
	};
}

function labelsOf( root ) { return root.children[0].children }
function panelsOf( root ) { return root.children[1].children }
/** Which field shows, as a string of O and - in the order of the page: O-- is the first */
function shown( root ) { return panelsOf( root ).map( function( panel ) { return panel.hidden === true ? '-' : 'O' } ).join( '' ) }
function key( root, at, name ) { return labelsOf( root )[at].fire( 'keydown', { key : name } ) }
function threeFields( prefix ) {
	return set( [ { id : prefix+ '-a', title : 'A' }, { id : prefix+ '-b', title : 'B' }, { id : prefix+ '-c', title : 'C' } ] );
}


// --- What the script adds to the markup of the server --------------------------

const one = threeFields( 'x' );
page( [ one ] );

check( 'the bar becomes a tab list, every label a tab and every field a tab panel',
	one.children[0].getAttribute( 'role' ) === 'tablist' && labelsOf( one ).every( function( l ) { return l.getAttribute( 'role' ) === 'tab' } )
	&& panelsOf( one ).every( function( p ) { return p.getAttribute( 'role' ) === 'tabpanel' } ) );
check( 'every tab says which panel it controls', labelsOf( one ).map( function( l ) { return l.getAttribute( 'aria-controls' ) } ).join( ',' ) === 'x-a,x-b,x-c' );
check( 'the first tab is the chosen one: selected, in the tab order, with the class of the state, and the others are none of that',
	labelsOf( one ).map( function( l ) { return l.getAttribute( 'aria-selected' )+ l.getAttribute( 'tabindex' ) } ).join( ',' ) === 'true0,false-1,false-1'
	&& labelsOf( one )[0].classList.contains( 'tabs-tab-is-selected' ) === true && labelsOf( one )[1].classList.contains( 'tabs-tab-is-selected' ) === false );
check( 'only the first field shows', shown( one ) === 'O--' );
check( 'the title of a field is hidden from a reader, the label says it', panelsOf( one ).every( function( p ) { return p.children[0].getAttribute( 'aria-hidden' ) === 'true' } ) );
check( 'the set says it is taken over', one.classList.contains( 'tabs-is-ready' ) === true );
check( 'nothing is rolled where the page is opened on no id', all( one ).every( function( el ) { return el.scrolled === 0 } ) );


// --- The keys -------------------------------------------------------------------

const keys = threeFields( 'k' );
const keysPage = page( [ keys ] );
const states = [];
const focused = [];

// The key goes to the label that has the focus, as it does in a browser, and after each key the focus is on the label that is the chosen one
labelsOf( keys )[0].focus();
visited.rolling = 0;
for( const name of [ 'ArrowRight', 'ArrowRight', 'ArrowRight', 'ArrowLeft', 'End', 'Home' ] ) {
	key( keys, labelsOf( keys ).indexOf( visited.active ), name );
	states.push( shown( keys ) );
	focused.push( visited.active === labelsOf( keys ).filter( function( l ) { return l.getAttribute( 'aria-selected' ) === 'true' } )[0] );
}

check( 'right moves on and wraps from the last to the first, left goes back, End goes to the last and Home to the first',
	states.join( ' ' ) === '-O- --O O-- --O --O O--' );
check( 'every key that moves the choice puts the id of the new field in the address, so that a link to a field opens it whatever was chosen since', keysPage.addresses.join( ',' ) === '#k-b,#k-c,#k-a,#k-c,#k-c,#k-a' );
check( 'the focus follows the choice: after every key it is on the tab that was chosen', focused.join() === 'true,true,true,true,true,true' && visited.active === labelsOf( keys )[0] );
// A focus that rolls stops the smooth roll of the bar the script has just begun: the chosen label stays cut off at the edge (measured in Chromium)
check( 'a key gives the focus to the chosen label without rolling, so that the bar rolls it into view', visited.rolling === 0 );
check( 'a key of the list is not left to the browser, and another key is', key( keys, 0, 'ArrowRight' ).prevented === true && key( keys, 0, 'a' ).prevented === false && key( keys, 0, 'Tab' ).prevented === false );
check( 'the tab order travels with the choice: exactly one tab has tabindex 0', labelsOf( keys ).filter( function( l ) { return l.getAttribute( 'tabindex' ) === '0' } ).length === 1 );

const chosen = threeFields( 'c' );
page( [ chosen ] );
const click = labelsOf( chosen )[2].fire( 'click' );

check( 'a click on a label shows its field and the label is the selected one', shown( chosen ) === '--O' && labelsOf( chosen )[2].getAttribute( 'aria-selected' ) === 'true' && labelsOf( chosen )[0].getAttribute( 'aria-selected' ) === 'false' );
check( 'the link is not followed, because the browser would roll to the field: the page stays where it is', click.prevented === true && panelsOf( chosen )[2].scrolled === 0 );

const quiet = threeFields( 'q' );
const quietPage = page( [ quiet ] );
labelsOf( quiet )[1].fire( 'click' );
check( 'a click puts the id of the field in the address without a jump, and the address is what a reload opens', quietPage.addresses.join( ',' ) === '#q-b' );

const locked = threeFields( 'l' );
page( [ locked ], { noReplace : true } );
check( 'a page that may not change its address still shows the field', labelsOf( locked )[1].fire( 'click' ).prevented === true && shown( locked ) === '-O-' );


// --- The address ----------------------------------------------------------------

const opened = threeFields( 'o' );
page( [ opened ], { hash : '#o-c' } );
check( 'a page opened on the id of a field shows that field', shown( opened ) === '--O' && labelsOf( opened )[2].getAttribute( 'aria-selected' ) === 'true' && labelsOf( opened )[2].getAttribute( 'tabindex' ) === '0' );
check( '...and rolls to it, because the field was hidden when the browser looked for it', panelsOf( opened )[2].scrolled === 1 );

const unknown = threeFields( 'u' );
page( [ unknown ], { hash : '#nothing-here' } );
check( 'an id that is no field leaves the first one showing and rolls nowhere', shown( unknown ) === 'O--' && all( unknown ).every( function( el ) { return el.scrolled === 0 } ) );

const later = threeFields( 'h' );
const laterPage = page( [ later ] );
laterPage.hashchange( '#h-b' );
check( 'an address that changes to the id of a field opens it and rolls to it', shown( later ) === '-O-' && panelsOf( later )[1].scrolled === 1 );
laterPage.hashchange( '#h-a' );
check( '...and the same for another field', shown( later ) === 'O--' && labelsOf( later )[0].getAttribute( 'aria-selected' ) === 'true' );
laterPage.hashchange( '#' );
check( '...and an address with no id changes nothing', shown( later ) === 'O--' );

const outer = set( [ { id : 'n-a' }, { id : 'n-b', inner : threeFields( 'm' ) } ] );
const inner = outer.children[1].children[1].children[1].children[0];
page( [ outer ], { hash : '#m-c' } );
check( 'a field inside a field of another set opens both, the outer one too', shown( outer ) === '-O' && shown( inner ) === '--O' );

const second = set( [ { id : 'p-a' }, { id : 'p-b' } ] );
const pair = page( [ threeFields( 'w' ), second ], { hash : '#p-b' } );
check( 'two sets on a page each keep their own choice', shown( pair.body.children[0] ) === 'O--' && shown( second ) === '-O' );


// --- A second run ---------------------------------------------------------------

const twice = threeFields( 't' );
const twicePage = page( [ twice ], { runs : 2 } );
const before = shown( twice );
labelsOf( twice )[2].fire( 'click' );

check( 'a script that is loaded twice takes a set over once: one run of the click, one listener on the address',
	before === 'O--' && shown( twice ) === '--O' && twicePage.listening() === 1 && twicePage.addresses.length === 1 );
check( '...and a key moves one step, not two', ( key( twice, 2, 'ArrowLeft' ), shown( twice ) === '-O-' ) );


// --- A page with no set, and a set the server did not write whole ----------------

const none = page( [ element( 'div' ) ] );
check( 'a page with no set is left alone: no listener on the address, no error', none.listening() === 0 );

const broken = threeFields( 'b' );
broken.children[1].children[1].attributes.id = 'somewhere-else';
page( [ broken ] );
check( 'a set whose label names no field of it is left as the server wrote it',
	broken.classList.contains( 'tabs-is-ready' ) === false && broken.children[0].getAttribute( 'role' ) === null && shown( broken ) === 'OOO' );


console.log( '\n'+ checks+ ' checks, '+ failures+ ' failed' );
process.exit( failures === 0 ? 0 : 1 );

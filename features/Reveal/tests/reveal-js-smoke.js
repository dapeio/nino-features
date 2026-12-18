/**
 *	Nino
 *	reveal-js-smoke.js		What reveal.js does over a dom stand-in: which images,
 *												columns and section titles it marks and which it never
 *												does, that it reads before it writes, that it marks
 *												nothing for a visitor who asked for less motion, for a
 *												theme that stopped the motion, for the preview of the
 *												workbench, for the first screen and for what a jump,
 *												the way back, a print or a focus brings into view, and
 *												that a failure while marking leaves the page unmarked.
 *
 *												No jsdom, no dependency: the element stand-in the other
 *												feature tests build, with the layout of the page, the
 *												window and the observer in the hands of the test, and
 *												the kernel's own Nino.js, which the script starts
 *												through (Nino.events): NINO_ROOT names the checkout,
 *												else it is three levels up, where a project keeps it.
 *
 *	Usage: node features/Reveal/tests/reveal-js-smoke.js
 *	       NINO_ROOT=../nino node features/Reveal/tests/reveal-js-smoke.js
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

const source = fs.readFileSync( path.join( __dirname, '../assets/reveal.js' ), 'utf8' );
const checkout = process.env.NINO_ROOT || path.join( __dirname, '../../..' );
const kernel = fs.readFileSync( path.join( checkout, '_nino/Nino.js' ), 'utf8' );

/** The compound selectors the script asks with: a tag, classes, one :not( .class ), a list of them */
function matches( el, selector ) {
	return selector.split( ',' ).some( function( one ) {
		const m = /^([a-z]*)((?:\.[\w-]+)*)(?::not\(\.([\w-]+)\))?$/.exec( one.trim() );
		return m !== null && ( m[1] === '' || m[1] === el.tag ) && m[2].split( '.' ).filter( Boolean ).every( function( c ) { return el.classes.indexOf( c ) !== -1 } ) && ( m[3] === undefined || el.classes.indexOf( m[3] ) === -1 );
	} );
}

/** Every descendant, in the order of the page, the element first */
function all( root ) {
	let found = [ root ];
	root.children.forEach( function( child ) { found = found.concat( all( child ) ) } );
	return found;
}

/**
 *	One element. top is where it stands on the page (px from its top), the window decides what the rect says
 *	options: { id, name, top, attributes }
 */
function make( world, tag, classes, options, kids ) {

	const o = options || {};
	const el = {
		tag : tag, name : o.name || tag, id : o.id, top : o.top || 0, parentNode : null, children : [],
		classes : ( classes || '' ).split( ' ' ).filter( Boolean ),
		attributes : Object.assign( {}, o.attributes || {} ),
		style : { props : {}, setProperty : function( name, value ) { world.log.push( 'write' ); el.style.props[name] = value } },
		getAttribute : function( name ) { return Object.prototype.hasOwnProperty.call( el.attributes, name ) ? el.attributes[name] : null },
		hasAttribute : function( name ) { return Object.prototype.hasOwnProperty.call( el.attributes, name ) },
		contains : function( other ) { return all( el ).indexOf( other ) !== -1 },
		closest : function( selector ) {
			for( let at = el; at !== null && at.tag !== undefined; at = at.parentNode )
				if( matches( at, selector ) === true )
					return at;
			return null;
		},
		getBoundingClientRect : function() {
			world.log.push( 'read' );
			if( world.rectFails === true )
				throw new Error( 'layout failed' );
			const top = el.top - world.window.scrollY;
			return { top : top, bottom : top + 100, height : 100, width : 300 };
		},
	};

	el.classList = {
		add : function() {
			for( const name of arguments ) {
				if( world.addFails !== undefined && world.addFails( el, name ) === true )
					throw new Error( 'class failed' );
				world.log.push( name === 'reveal-item' ? 'mark:'+ el.name : 'write' );
				if( el.classes.indexOf( name ) === -1 )
					el.classes.push( name );
			}
		},
		remove : function() {
			for( const name of arguments )
				el.classes = el.classes.filter( function( c ) { return c !== name } );
		},
		contains : function( name ) { return el.classes.indexOf( name ) !== -1 },
	};

	( kids || [] ).forEach( function( kid ) { kid.parentNode = el; el.children.push( kid ) } );
	return el;
}

/**
 *	The page: a header, a first screen, a row of three columns with an image and a title in each, a section with a single column that has a title, an image and a
 *	button, a window, a section the page jumps to (#goal, and #mid in the one before it), and a footer. tops are px from the top of the page, the window is 800 px high
 */
function build( world ) {

	const e = function( tag, classes, name, top, kids, id ) { return make( world, tag, classes, { name : name, top : top, id : id }, kids ) };
	const col = function( name, top, kids ) { return e( 'div', 'section-col', name, top, kids ) };
	const row = function( name, top, kids ) { return e( 'div', 'section-row', name, top, kids ) };
	const image = function( name, top ) { return e( 'figure', 'image', name, top ) };
	const title = function( name, top ) { return e( 'h2', 'section-title', name, top ) };

	const link = e( 'a', 'link', 'link', 1500 );
	const spread = [ 1, 2, 3 ].map( function( n ) { return col( 'spread'+ n, 1000, n === 3 ? [ image( 'spread-image'+ n, 1010 ), title( 'spread-title'+ n, 1300 ), link ] : [ image( 'spread-image'+ n, 1010 ), title( 'spread-title'+ n, 1300 ) ] ) } );

	const parts = {
		header : e( 'header', 'header-wrap', 'header', 0, [ row( 'header-row', 0, [ col( 'header-col1', 0, [ title( 'header-title', 10 ) ] ), col( 'header-col2', 0, [ image( 'header-image', 10 ) ] ) ] ) ] ),
		hero : e( 'section', 'section-wrap', 'hero', 0, [
			row( 'hero-row', 100, [ col( 'hero-col', 100, [ title( 'hero-title', 120 ), image( 'hero-image', 300 ) ] ) ] ),
			row( 'hero-pair', 400, [ col( 'hero-pair1', 400 ), col( 'hero-pair2', 400 ) ] ),
		] ),
		spread : e( 'section', 'section-wrap', 'spread-section', 1000, [ row( 'spread-row', 1000, spread ) ] ),
		single : e( 'section', 'section-wrap', 'single', 2000, [
			row( 'single-row', 2000, [ col( 'single-col', 2000, [ title( 'single-title', 2000 ), image( 'single-image', 2100 ), e( 'a', 'button', 'button', 2300 ) ] ) ] ),
		], 'mid' ),
		window : e( 'section', 'section-wrap section-wrap--look-window', 'window', 3000, [
			row( 'window-row', 3000, [ col( 'window-col1', 3000, [ image( 'window-image', 3010 ) ] ), col( 'window-col2', 3000, [ title( 'window-title', 3100 ) ] ) ] ),
		] ),
		goal : e( 'section', 'section-wrap', 'goal', 4000, [ row( 'goal-row', 4000, [ col( 'goal-col', 4000, [ title( 'goal-title', 4050 ), image( 'goal-image', 4100 ) ] ) ] ) ], 'goal' ),
		// A header and a ticker that stand below the first screen: the header of a page is above it, so only these can show that they are never marked
		late : e( 'header', 'header-wrap', 'late-header', 5500, [ row( 'late-row', 5500, [ col( 'late-col1', 5500, [ image( 'late-image', 5510 ) ] ), col( 'late-col2', 5500, [ title( 'late-title', 5600 ) ] ) ] ) ] ),
		ticker : e( 'div', 'ticker', 'ticker', 5800, [ row( 'ticker-row', 5800, [ col( 'ticker-col1', 5800, [ image( 'ticker-image1', 5810 ) ] ), col( 'ticker-col2', 5800, [ title( 'ticker-title', 5900 ) ] ) ] ), image( 'ticker-image2', 5950 ), title( 'ticker-title2', 5960 ) ] ),
		footer : e( 'footer', 'footer-wrap', 'footer', 5000, [ row( 'footer-row', 5000, [ col( 'footer-col1', 5000, [ image( 'footer-image', 5010 ) ] ), col( 'footer-col2', 5000, [ title( 'footer-title', 5100 ) ] ) ] ) ] ),
	};

	const body = make( world, 'body', '', {}, Object.values( parts ) );
	return { body : body, link : link, spread : spread, parts : parts };
}

const WORDS = { 'reveal-image' : 'rise', 'reveal-column' : 'rise', 'reveal-title' : 'fade', 'reveal-pace' : '4', 'reveal-stagger' : '1', 'motion' : '.15s' };

/**
 *	The page with the script loaded over it, the window, the observer and the values of the tokens in the hands of the test.
 *	options: { words, reduced, noObserver, attributes, scroll, height, hash, allowErrors, rectFails, addFails }
 */
function page( options ) {

	const o = options || {};
	const world = { log : [], rectFails : o.rectFails, addFails : o.addFails, window : null };
	const tree = build( world );
	const listeners = {};
	const observers = [];
	const timeouts = [];
	const errors = [];
	const computed = [];
	const words = Object.assign( {}, WORDS, o.words || {} );

	const html = make( world, 'html', '', { attributes : o.attributes || {} }, [ tree.body ] );
	const ids = all( html ).filter( function( el ) { return el.id !== undefined } );

	const dc = {
		readyState : 'complete', documentElement : html,
		querySelector : function() { return null },
		querySelectorAll : function( selector ) { return all( tree.body ).filter( function( el ) { return matches( el, selector ) } ) },
		getElementById : function( id ) { return ids.filter( function( el ) { return el.id === id } )[0] || null },
		addEventListener : function() {},
	};

	const sandbox = {
		console : console, document : dc, navigator : { userAgent : 'node' },
		Event : function( type ) { this.type = type },
		scrollY : o.scroll || 0, innerHeight : o.height || 800,
		location : { hash : o.hash || '' },
		addEventListener : function( type, fn ) { ( listeners[type] = listeners[type] || [] ).push( fn ) },
		dispatchEvent : function() {},
		setTimeout : function( fn ) { timeouts.push( fn ); return timeouts.length },
		setInterval : function() { return 1 },
		clearInterval : function() {},
		matchMedia : function( query ) { return { matches : o.reduced === true && query === '(prefers-reduced-motion: reduce)' } },
		getComputedStyle : function( el ) {
			computed.push( el );
			return { getPropertyValue : function( name ) { return name.indexOf( '--page-' ) === 0 && words[name.slice( 7 )] !== undefined ? '  '+ words[name.slice( 7 )]+ ' ' : '' } };
		},
	};

	if( o.noObserver !== true )
		sandbox.IntersectionObserver = function( callback ) {
			const observer = { callback : callback, observed : [], disconnected : false };
			observer.observe = function( el ) { world.log.push( 'observe:'+ el.name ); observer.observed.push( el ) };
			observer.unobserve = function( el ) { observer.observed = observer.observed.filter( function( one ) { return one !== el } ) };
			observer.disconnect = function() { observer.disconnected = true; observer.observed = [] };
			observers.push( observer );
			return observer;
		};

	sandbox.window = sandbox;
	world.window = sandbox;

	const context = vm.createContext( sandbox );
	vm.runInContext( kernel, context, { filename : 'Nino.js' } );
	vm.runInContext( source, context, { filename : 'reveal.js' } );

	// What the script throws comes out of a timer of Nino.js a second time, and that one is run here: a failed check with the message, unless the test asked for the failure
	const guarded = function( fn ) {
		try {
			return fn();
		}
		catch( e ) {
			errors.push( e.message );
			if( o.allowErrors !== true )
				check( 'the script raises no error - it raised: '+ e.message, false );
			return undefined;
		}
	};
	while( timeouts.length > 0 )
		guarded( timeouts.shift() );

	const p = {
		world : world, window : sandbox, html : html, tree : tree, observers : observers, errors : errors, computed : computed, listeners : listeners,
		// The events of the page the script listens for, which Nino.js does not
		listening : function() { return [ 'hashchange', 'pageshow', 'beforeprint', 'focusin' ].filter( function( type ) { return ( listeners[type] || [] ).length > 0 } ) },
		items : function() { return all( tree.body ).filter( function( el ) { return el.classes.indexOf( 'reveal-item' ) !== -1 } ) },
		names : function() { return p.items().map( function( el ) { return el.name } ) },
		has : function( el, name ) { return el.classes.indexOf( name ) !== -1 },
		by : function( name ) { return all( tree.body ).filter( function( el ) { return el.name === name } )[0] },
		fire : function( type, event ) { ( listeners[type] || [] ).forEach( function( fn ) { guarded( function() { fn( Object.assign( { type : type }, event || {} ) ) } ) } ) },
		// The observer says that an element is in view
		see : function( el, intersecting ) {
			observers.filter( function( ob ) { return ob.observed.indexOf( el ) !== -1 } ).forEach( function( ob ) { guarded( function() { ob.callback( [ { target : el, isIntersecting : intersecting !== false } ] ) } ) } );
		},
		// Hidden is what the stylesheet hides: marked and not shown
		hidden : function() { return p.items().filter( function( el ) { return p.has( el, 'reveal-in' ) === false } ).map( function( el ) { return el.name } ) },
	};
	return p;
}

const SPREAD = [ 'spread1', 'spread2', 'spread3' ];
const ALONE = [ 'single-title', 'single-image', 'goal-title', 'goal-image' ];

// --- What is marked --------------------------------------------------------------

const main = page();

check( 'the three columns of a row, and the image and the title that stand in no moved column, are marked - and nothing else', main.names().join() === SPREAD.concat( ALONE ).join() );
check( 'each carries the class of its kind besides reveal-item, which the stylesheet moves by', main.items().every( function( el ) {
	return main.has( el, el.tag === 'figure' ? 'reveal-image' : ( el.tag === 'h2' ? 'reveal-title' : 'reveal-column' ) ) === true } ) );
check( 'a column says its place in the row, counted from 0, for the delay of the next one', SPREAD.every( function( n, i ) { return main.by( n ).style.props['--reveal-step'] === String( i ) } ) && main.by( 'single-image' ).style.props['--reveal-step'] === undefined );
check( 'the page listens for the jump, the way back, the print and the focus, which show what is marked', main.listening().length === 4 );
check( 'a marked element is watched and not yet shown: nothing carries reveal-in or reveal-now before the observer says so', main.hidden().length === 7 && main.items().every( function( el ) { return main.has( el, 'reveal-now' ) === false } ) );
check( 'one observer watches exactly the marked elements', main.observers.length === 1 && main.observers[0].observed.length === 7 && main.items().every( function( el ) { return main.observers[0].observed.indexOf( el ) !== -1 } ) );
check( 'the image and the title inside a moved column are not marked a second time', [ 'spread-image1', 'spread-title1', 'spread-image3', 'spread-title3' ].every( function( n ) { return main.has( main.by( n ), 'reveal-item' ) === false } ) );
check( 'a section, a button, the header, the footer and the picture of a window section are never marked, nor anything inside them', main.items().every( function( el ) {
	return el.tag !== 'section' && el.classes.indexOf( 'button' ) === -1 && el.closest( '.header-wrap, .footer-wrap, .section-wrap--look-window' ) === null } )
	&& [ 'late-col1', 'late-image', 'late-title', 'footer-col1', 'footer-image', 'footer-title', 'window-col1', 'window-image' ].every( function( n ) { return main.has( main.by( n ), 'reveal-item' ) === false } ) );
check( 'a ticker copies what it holds, so nothing in it is marked: not a column, an image nor a title, whatever the words say', [ 'ticker-col1', 'ticker-image1', 'ticker-title', 'ticker-image2', 'ticker-title2' ].every( function( n ) { return main.has( main.by( n ), 'reveal-item' ) === false } )
	&& page( { words : { 'reveal-column' : 'none' } } ).names().every( function( n ) { return n.indexOf( 'ticker' ) === -1 } ) );
check( 'a column alone in its row is no column: it does not move, and what it holds moves for itself', main.has( main.by( 'single-col' ), 'reveal-item' ) === false && main.has( main.by( 'goal-col' ), 'reveal-item' ) === false && main.has( main.by( 'single-image' ), 'reveal-item' ) === true );
check( 'the five tokens are read from the page once, at the root', main.computed.length === 1 && main.computed[0] === main.html );

main.see( main.by( 'spread2' ), false );
check( 'an observation that says an element is not in view shows nothing', main.hidden().length === 7 );
main.see( main.by( 'spread2' ) );
check( 'an element that comes into view gets reveal-in, not reveal-now, and is let go of by the observer', main.has( main.by( 'spread2' ), 'reveal-in' ) === true && main.has( main.by( 'spread2' ), 'reveal-now' ) === false
	&& main.observers[0].observed.indexOf( main.by( 'spread2' ) ) === -1 && main.hidden().length === 6 );


// --- Reading before writing --------------------------------------------------------

const firstWrite = main.world.log.indexOf( main.world.log.find( function( entry ) { return entry !== 'read' && entry.indexOf( 'observe:' ) !== 0 } ) );
check( 'every measure of the layout comes before the first change of the page: the reads and the writes are not mixed', main.world.log.lastIndexOf( 'read' ) < firstWrite && main.world.log.indexOf( 'read' ) !== -1 );
check( 'an element is watched before it is marked, so that a marked element is always one that will be shown', main.items().every( function( el ) {
	return main.world.log.indexOf( 'observe:'+ el.name ) < main.world.log.indexOf( 'mark:'+ el.name ) && main.world.log.indexOf( 'observe:'+ el.name ) !== -1 } ) );


// --- The words of the tokens -------------------------------------------------------

check( 'no word, none and an empty value mark nothing of that kind', page( { words : { 'reveal-column' : 'none' } } ).names().indexOf( 'spread1' ) === -1 && page( { words : { 'reveal-image' : '' } } ).names().indexOf( 'single-image' ) === -1
	&& page( { words : { 'reveal-title' : 'none' } } ).names().indexOf( 'single-title' ) === -1 );
const noColumns = page( { words : { 'reveal-column' : 'none' } } );
check( 'with the columns off the image and the title in a column move for themselves', [ 'spread-image1', 'spread-title2', 'spread-image3' ].every( function( n ) { return noColumns.has( noColumns.by( n ), 'reveal-item' ) === true } ) && noColumns.names().length === 10 );
const onlyColumns = page( { words : { 'reveal-image' : 'none', 'reveal-title' : 'none' } } );
check( 'with images and titles off only the columns are marked', onlyColumns.names().join() === SPREAD.join() );
check( 'with all three off nothing is marked and nothing is watched', page( { words : { 'reveal-image' : 'none', 'reveal-column' : 'none', 'reveal-title' : 'none' } } ).items().length === 0 );


// --- The visitor and the page decide that nothing moves ------------------------------

const reduced = page( { reduced : true } );
check( 'a visitor who asked for less motion: nothing is marked, and nothing is listened for', reduced.items().length === 0 && reduced.listening().length === 0 );
check( 'a theme that stopped the motion marks nothing: 0s, 0 and 0ms', [ '0s', '0', '0ms' ].every( function( zero ) { return page( { words : { motion : zero } } ).items().length === 0 } ) );
check( 'any motion above 0 marks, so the check above is a check of the value', page( { words : { motion : '.01s' } } ).items().length === 7 );
check( 'a browser that has no observer marks nothing', page( { noObserver : true } ).items().length === 0 );
check( 'the preview of the workbench marks nothing, whatever it is called', [ '', 'loose', 'lab', 'builder' ].every( function( word ) { return page( { attributes : { 'data-nino-preview' : word } } ).items().length === 0 } ) );


// --- A failure leaves the page unmarked --------------------------------------------

let adds = 0;
const failing = page( { addFails : function( el, name ) { return name === 'reveal-item' && ++adds === 3 } } );
check( 'an error while marking takes every mark back: no element is marked, none is hidden and the observer is let go', failing.items().length === 0 && failing.hidden().length === 0 && failing.observers[0].disconnected === true && failing.errors.length === 0 && failing.listening().length === 0 );
const noLayout = page( { rectFails : true, allowErrors : true } );
check( 'an error while measuring marks nothing', noLayout.errors.length === 1 && noLayout.items().length === 0 );


// --- The first screen ----------------------------------------------------------------

const fold = function( p ) { return p.window.scrollY + p.window.innerHeight };
const lowest = function( p ) { return all( p.tree.body ).filter( function( el ) { return el.top < fold( p ) && matches( el, 'figure.image, .section-title, .section-col' ) } ) };
const small = page( { height : 500 } );
check( 'nothing that starts above the bottom of the window is marked, at 800 px and at 500 px', lowest( main ).every( function( el ) { return main.has( el, 'reveal-item' ) === false } ) && lowest( small ).every( function( el ) { return small.has( el, 'reveal-item' ) === false } ) );
check( 'the marked ones start below it: with the window at 500 px the first screen is smaller, and the same page has the same ones marked', small.items().every( function( el ) { return el.top >= 500 } ) && small.names().length === 7 );
const tall = page( { height : 1400 } );
check( 'a window that is taller covers more: the row of columns at 1000 px is in the first screen and stands still', tall.names().indexOf( 'spread1' ) === -1 && tall.names().length === 4 );


// --- A page that is loaded part way down, or with an anchor -------------------------------

const middle = page( { scroll : 2000 } );
check( 'a page loaded part way down marks nothing in the window and above it', middle.items().every( function( el ) { return el.top >= 2800 } ) && middle.names().join() === 'goal-title,goal-image' );
const toGoal = page( { hash : '#goal' } );
check( 'a page loaded with an anchor counts the target as the first screen: nothing above it and nothing in its screen is marked', toGoal.items().length === 0 );
check( 'an anchor that is written with percent signs is found', page( { hash : '#%67oal' } ).items().length === 0 );
check( 'an anchor that is no id leaves the first screen where it is', page( { hash : '#nowhere' } ).items().length === 7 );
const toMid = page( { hash : '#mid' } );
check( 'the screen of the target and all above it are not marked, what lies below stays marked', toMid.names().join() === 'goal-title,goal-image' );

const jump = page();
jump.window.location.hash = '#mid';
jump.fire( 'hashchange' );
check( 'a jump to an anchor shows the target, its screen and all above it at once, with reveal-now, and what lies below stays hidden',
	[ 'spread1', 'spread2', 'spread3', 'single-title', 'single-image' ].every( function( n ) { return jump.has( jump.by( n ), 'reveal-now' ) && jump.has( jump.by( n ), 'reveal-in' ) } ) && jump.hidden().join() === 'goal-title,goal-image' );
check( '...and the observer lets go of what was shown', jump.observers[0].observed.map( function( el ) { return el.name } ).sort().join() === 'goal-image,goal-title' );
jump.window.location.hash = '#nowhere';
jump.fire( 'hashchange' );
check( 'a hash that is no id shows nothing more than the window', jump.hidden().join() === 'goal-title,goal-image' );
jump.window.location.hash = '#goal';
jump.fire( 'hashchange' );
check( 'a jump to the last target shows everything above it and its own screen', jump.hidden().length === 0 );


// --- The way back and a print ---------------------------------------------------------------

const back = page();
back.window.scrollY = 2000;
back.fire( 'pageshow', { persisted : false } );
check( 'a page that is shown for the first time shows nothing at once', back.hidden().length === 7 );
back.fire( 'pageshow', { persisted : true } );
check( 'a page that the way back brings out of the cache shows what is in the window and above it, and keeps the rest hidden', back.hidden().join() === 'goal-title,goal-image' && back.has( back.by( 'single-title' ), 'reveal-now' ) === true );

const printed = page();
printed.fire( 'beforeprint' );
check( 'a page that is printed shows every marked element', printed.hidden().length === 0 && printed.items().length === 7 && printed.observers[0].observed.length === 0 );


// --- Focus ------------------------------------------------------------------------------------

const focus = page();
focus.fire( 'focusin', { target : focus.tree.link } );
check( 'focus in a hidden element, here on a link inside a column, shows that column at once, with reveal-now', focus.has( focus.by( 'spread3' ), 'reveal-now' ) === true && focus.has( focus.by( 'spread3' ), 'reveal-in' ) === true && focus.hidden().length === 6 );
focus.fire( 'focusin', { target : focus.by( 'single-title' ) } );
focus.fire( 'focusin', { target : focus.by( 'hero-title' ) } );
focus.fire( 'focusin', { target : {} } );
check( 'focus in a marked element shows it, focus in an element that is not marked or has no closest() changes nothing', focus.has( focus.by( 'single-title' ), 'reveal-now' ) === true && focus.hidden().length === 5 && focus.errors.length === 0 );


console.log( '\n'+ checks+ ' checks, '+ failures+ ' failed' );

process.exit( failures === 0 ? 0 : 1 );

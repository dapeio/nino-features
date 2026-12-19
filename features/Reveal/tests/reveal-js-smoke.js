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
 *												In the preview of the Theme lab a load that finds
 *												other values than the last one in the tab plays the
 *												movement once for what is in the window. The button
 *												of the token reveal-top: made for the word button and
 *												for no other, shown below the first screen, and on a
 *												click it scrolls to the top, smoothly unless the
 *												visitor asked for less motion, with the focus on the
 *												start of the page. The arrow of reveal-next: shown with the
 *												address of the next section, rolling there on a click
 *												where that section has no id, hidden in the last section,
 *												shown in a preview. The veil of reveal-preload: the script
 *												puts reveal-loaded on the root at the load and, in the Theme
 *												lab, reveal-play for a changed value, and never for the word
 *												none, a preview that plays nothing or the way back. The word
 *												pulse hands the picture of the logo of the head, the one that
 *												fits the scheme of the page, to the stylesheet, and no other
 *												word does.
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
// The name of the button as the unit of the feature brings it: the suite holds the key, the word is the file's
const unitText = fs.readFileSync( path.join( __dirname, '../install/text/en_US.php' ), 'utf8' );
const TOP_KEY = '/feature/reveal/top/label';
const TOP_LABEL = ( new RegExp( "'\\[\\["+ TOP_KEY+ "\\]\\]'\\s*=>\\s*'([^']*)'" ).exec( unitText ) || [ '', '' ] )[1];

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
		// What the button of reveal-top is made with: the stand-in keeps the attributes, the listeners and the focus for the test to read
		setAttribute : function( name, value ) { el.attributes[name] = String( value ) },
		listeners : {},
		addEventListener : function( type, fn ) { ( el.listeners[type] = el.listeners[type] || [] ).push( fn ) },
		appendChild : function( kid ) { world.log.push( 'write' ); kid.parentNode = el; el.children.push( kid ); return kid },
		// What the arrow of reveal-next is shown and aimed with: the next element of the parent and the roll to an element
		hidden : o.hidden === true,
		get nextElementSibling() { return el.parentNode === null ? null : ( el.parentNode.children[el.parentNode.children.indexOf( el ) + 1] || null ) },
		scrollIntoView : function( options ) { world.rolled.push( { el : el, options : options } ) },
		focus : function( options ) { world.focused.push( { el : el, options : options } ); world.log.push( 'focus' ) },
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

	// The arrow of reveal-next is drawn hidden, with no address: in the first section (the next one has no id), the one before the jump target and the last one
	const arrow = function( name ) { return world.noArrows === true ? make( world, 'span', '', { name : name } ) : make( world, 'a', 'reveal-next', { name : name, hidden : true } ) };

	const parts = {
		header : e( 'header', 'header-wrap', 'header', 0, [ row( 'header-row', 0, [ col( 'header-col1', 0, [ title( 'header-title', 10 ) ] ), col( 'header-col2', 0, [ image( 'header-image', 10 ) ] ) ] ) ] ),
		hero : e( 'section', 'section-wrap', 'hero', 0, [
			row( 'hero-row', 100, [ col( 'hero-col', 100, [ title( 'hero-title', 120 ), image( 'hero-image', 300 ) ] ) ] ),
			row( 'hero-pair', 400, [ col( 'hero-pair1', 400 ), col( 'hero-pair2', 400 ) ] ),
			arrow( 'hero-arrow' ),
		] ),
		spread : e( 'section', 'section-wrap', 'spread-section', 1000, [ row( 'spread-row', 1000, spread ) ] ),
		single : e( 'section', 'section-wrap', 'single', 2000, [
			row( 'single-row', 2000, [ col( 'single-col', 2000, [ title( 'single-title', 2000 ), image( 'single-image', 2100 ), e( 'a', 'button', 'button', 2300 ) ] ) ] ),
		], 'mid' ),
		window : e( 'section', 'section-wrap section-wrap--look-window', 'window', 3000, [
			row( 'window-row', 3000, [ col( 'window-col1', 3000, [ image( 'window-image', 3010 ) ] ), col( 'window-col2', 3000, [ title( 'window-title', 3100 ) ] ) ] ),
			arrow( 'window-arrow' ),
		] ),
		// The jump target of the page, where the focus goes
		main : e( 'main', '', 'main', 0, [], 'nino-main' ),
		goal : e( 'section', 'section-wrap', 'goal', 4000, [ row( 'goal-row', 4000, [ col( 'goal-col', 4000, [ title( 'goal-title', 4050 ), image( 'goal-image', 4100 ) ] ) ] ), arrow( 'goal-arrow' ) ], 'goal' ),
		// A header and a ticker that stand below the first screen: the header of a page is above it, so only these can show that they are never marked
		late : e( 'header', 'header-wrap', 'late-header', 5500, [ row( 'late-row', 5500, [ col( 'late-col1', 5500, [ image( 'late-image', 5510 ) ] ), col( 'late-col2', 5500, [ title( 'late-title', 5600 ) ] ) ] ) ] ),
		ticker : e( 'div', 'ticker', 'ticker', 5800, [ row( 'ticker-row', 5800, [ col( 'ticker-col1', 5800, [ image( 'ticker-image1', 5810 ) ] ), col( 'ticker-col2', 5800, [ title( 'ticker-title', 5900 ) ] ) ] ), image( 'ticker-image2', 5950 ), title( 'ticker-title2', 5960 ) ] ),
		footer : e( 'footer', 'footer-wrap', 'footer', 5000, [ row( 'footer-row', 5000, [ col( 'footer-col1', 5000, [ image( 'footer-image', 5010 ) ] ), col( 'footer-col2', 5000, [ title( 'footer-title', 5100 ) ] ) ] ) ] ),
	};

	const body = make( world, 'body', '', {}, Object.values( parts ) );
	return { body : body, link : link, spread : spread, parts : parts };
}

const WORDS = { 'reveal-image' : 'rise', 'reveal-column' : 'rise', 'reveal-title' : 'fade', 'reveal-pace' : '4', 'reveal-stagger' : '1', 'reveal-preload' : 'none', 'motion' : '.15s' };

/**
 *	The page with the script loaded over it, the window, the observer and the values of the tokens in the hands of the test.
 *	options: { loading, arrows, words, reduced, noObserver, attributes, scroll, height, hash, allowErrors, rectFails, addFails, stored, storage, label, noMain }
 *	stored is what the tab kept of the last load (the six values as the script writes them), storage 'none', 'get', 'set' or 'access' makes the tab's storage absent or refuse
 */
function page( options ) {

	const o = options || {};
	const world = { log : [], focused : [], rolled : [], noArrows : o.arrows === false, rectFails : o.rectFails, addFails : o.addFails, window : null };
	const tree = build( world );
	const listeners = {};
	const observers = [];
	const timeouts = [];
	const errors = [];
	const computed = [];
	const words = Object.assign( {}, WORDS, o.words || {} );

	// The storage of the tab, which the preview of the Theme lab keeps the values of the last load in
	const kept = o.stored === undefined ? {} : { 'nino-reveal' : o.stored };
	const storage = {
		getItem : function( key ) { if( o.storage === 'get' ) throw new Error( 'no storage' ); return Object.prototype.hasOwnProperty.call( kept, key ) ? kept[key] : null },
		setItem : function( key, value ) { if( o.storage === 'set' ) throw new Error( 'no storage' ); kept[key] = String( value ) },
	};

	const html = make( world, 'html', '', { attributes : o.attributes || {} }, [ tree.body ] );
	const ids = all( html ).filter( function( el ) { return el.id !== undefined && ( o.noMain !== true || el.id !== 'nino-main' ) } );
	const scrolls = [];
	const heard = [];

	const dc = {
		readyState : o.loading === true ? 'interactive' : 'complete', documentElement : html,
		body : tree.body,
		// The stand-in has what the button is made with: the class is a name that the element keeps as a list
		createElement : function( tag ) {
			const el = make( world, tag, '', { name : tag } );
			Object.defineProperty( el, 'className', { set : function( value ) { el.classes = String( value ).split( ' ' ) } } );
			return el;
		},
		// The logo of the head: the pictures the test gives (o.logos by the ground they are for), asked for by the one selector shape the script uses
		querySelector : function( selector ) {
			const logos = o.logos || {}, one = /^a\.header-logo img(?:\.header-logo-(\w+))?$/.exec( selector );
			return one === null ? null : ( Object.keys( logos ).filter( function( ground ) { return one[1] === undefined || one[1] === ground } ).map( function( ground ) { return { currentSrc : logos[ground], src : logos[ground] } } )[0] || null );
		},
		querySelectorAll : function( selector ) { return all( tree.body ).filter( function( el ) { return matches( el, selector ) } ) },
		getElementById : function( id ) { return ids.filter( function( el ) { return el.id === id } )[0] || null },
		addEventListener : function() {},
	};

	const sandbox = {
		console : console, document : dc, navigator : { userAgent : 'node' },
		Event : function( type ) { this.type = type },
		scrollY : o.scroll || 0, innerHeight : o.height || 800,
		// Nino.js asks for a frame at every scroll, which the stand-in lets go
		requestAnimationFrame : function() { return 0 },
		scrollTo : function( options ) { scrolls.push( options ); world.log.push( 'scroll' ) },
		NinoJstext : o.label === null ? {} : { [TOP_KEY] : o.label === undefined ? TOP_LABEL : o.label },
		location : { hash : o.hash || '' },
		addEventListener : function( type, fn, options ) { ( listeners[type] = listeners[type] || [] ).push( fn ); heard.push( { type : type, fn : fn, options : options } ) },
		dispatchEvent : function() {},
		setTimeout : function( fn ) { timeouts.push( fn ); return timeouts.length },
		setInterval : function() { return 1 },
		clearInterval : function() {},
		matchMedia : function( query ) { return { matches : ( o.reduced === true && query === '(prefers-reduced-motion: reduce)' ) || ( o.osDark === true && query === '(prefers-color-scheme: dark)' ) } },
		getComputedStyle : function( el ) {
			computed.push( el );
			return { colorScheme : o.scheme || 'light dark', getPropertyValue : function( name ) { return name.indexOf( '--page-' ) === 0 && words[name.slice( 7 )] !== undefined ? '  '+ words[name.slice( 7 )]+ ' ' : '' } };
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

	// The frame the page stands in and the page that holds it are no business of the script: a read of them is noted (a getter of the stand-in cannot throw, the window swallows it)
	const reached = [];
	[ 'frameElement', 'parent', 'top' ].forEach( function( name ) { Object.defineProperty( sandbox, name, { enumerable : true, configurable : true, get : function() { reached.push( name ) } } ) } );

	if( o.storage === 'access' )
		Object.defineProperty( sandbox, 'sessionStorage', { get : function() { throw new Error( 'no storage' ) } } );
	else if( o.storage !== 'none' )
		sandbox.sessionStorage = storage;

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
		world : world, window : sandbox, scrolls : scrolls, heard : heard,
		// The button of reveal-top, as the script made it: the buttons of the body
		buttons : function() { return tree.body.children.filter( function( el ) { return el.tag === 'button' && el.name === 'button' && el.classes.indexOf( 'reveal-top' ) !== -1 } ) }, kept : kept, reached : reached, html : html, tree : tree, observers : observers, errors : errors, computed : computed, listeners : listeners,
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
check( 'the tokens are read from the page once, at the root', main.computed.length === 1 && main.computed[0] === main.html );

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



// --- The preview of the Theme lab plays the movement once, when a value has changed ---------------

// What the script keeps of the six values: the words and the numbers as the page has them, in the order of the tokens, trimmed
const SIGN = [ 'reveal-image', 'reveal-column', 'reveal-title', 'reveal-pace', 'reveal-stagger', 'reveal-preload' ].map( function( name ) { return WORDS[name] } ).join( '|' );
const loose = { 'data-nino-preview' : 'loose' };
const CHANGED = { 'reveal-image' : 'slide', 'reveal-column' : 'unfold', 'reveal-title' : 'rise', 'reveal-pace' : '2.5', 'reveal-stagger' : '2', 'reveal-preload' : 'veil' };
const keptOf = function( p ) { return p.kept['nino-reveal'] };

const first = page( { attributes : loose } );
check( 'the first load of the preview in a tab marks nothing, and the tab keeps the six values for the next load', first.items().length === 0 && keptOf( first ) === SIGN );
const same = page( { attributes : loose, stored : SIGN } );
check( 'a load with the values of the last one marks nothing: the preview of the Builder and any other change in the Theme lab stay still', same.items().length === 0 && keptOf( same ) === SIGN );

const played = page( { attributes : loose, stored : SIGN.replace( 'rise|rise|fade', 'fade|rise|fade' ) } );
check( 'a load that finds another value plays the movement once for what is in the window: the columns, images and titles that are in view, marked and shown at once, the rest left as it is',
	played.names().join() === 'hero-title,hero-image,hero-pair1,hero-pair2' && played.hidden().length === 0 && played.items().every( function( el ) { return el.top < 800 } ) );
check( '...the columns carry their place in the row, so that the movement of the second starts later than the first', played.by( 'hero-pair1' ).style.props['--reveal-step'] === '0' && played.by( 'hero-pair2' ).style.props['--reveal-step'] === '1'
	&& played.items().every( function( el ) { return played.has( el, 'reveal-now' ) === false && played.has( el, 'reveal-in' ) === true } ) );
check( '...and the tab keeps the new values, so that the next load of the same ones is still', keptOf( played ) === SIGN );
check( '...nothing is left that waits to be shown: the observer holds no element', played.observers[0].observed.length === 0 );
check( 'a window scrolled down plays what is in it, and what the window does not show is not marked', page( { attributes : loose, stored : SIGN.replace( '|4|', '|3|' ), scroll : 2000 } ).names().join() === 'single-title,single-image' );
check( 'any one of the six values, changed, plays the movement', Object.keys( CHANGED ).every( function( name ) {
	const words = Object.assign( {}, WORDS ); words[name] = CHANGED[name];
	return page( { attributes : loose, words : words, stored : SIGN } ).items().length === 4 && page( { attributes : loose, words : words, stored : SIGN } ).hidden().length === 0 } ) );
check( 'a tab that kept something that is no list of the six values plays too', page( { attributes : loose, stored : 'x' } ).items().length === 4 );
check( 'the words of the kinds that are off are not played: a kind that is none stays still', page( { attributes : loose, stored : SIGN.replace( 'rise|rise|fade', 'fade|rise|fade' ), words : { 'reveal-column' : 'none' } } ).names().join() === 'hero-title,hero-image' );
check( 'a tab that has no storage, one that refuses to read, one that refuses to write and one that raises an error on the way in all stay still',
	[ 'none', 'get', 'set', 'access' ].every( function( how ) { const p = page( { attributes : loose, stored : SIGN.replace( '|4|', '|3|' ), storage : how } ); return p.items().length === 0 && p.errors.length === 0 } ) );
check( 'less motion and a theme that stopped the motion play nothing in the preview either, however the values have changed', page( { attributes : loose, stored : 'x', reduced : true } ).items().length === 0
	&& page( { attributes : loose, stored : 'x', words : { motion : '0s' } } ).items().length === 0 );
check( 'a preview that is not the loose one, from the Builder and the Theme lab or any other, never plays, whatever the tab kept', [ '', 'lab', 'builder' ].every( function( word ) { return page( { attributes : { 'data-nino-preview' : word }, stored : 'x' } ).items().length === 0 } ) );
check( 'a page that is no preview keeps nothing in the tab and plays nothing: a changed value changes nothing there', page( { stored : 'x' } ).kept['nino-reveal'] === 'x' && page( { stored : 'x' } ).items().length === 7 );
check( 'the script reads nothing of the frame the preview stands in or of the page that holds it, in any of the loads above', [ first, same, played, main ].every( function( p ) { return p.reached.length === 0 } )
	&& ( function() { const p = page(); return p.window.frameElement === undefined && p.reached.join() === 'frameElement' } )() );
check( 'an error while marking the played movement takes the marks back too', ( function() {
	let adds = 0;
	const p = page( { attributes : loose, stored : 'x', addFails : function( el, name ) { return name === 'reveal-item' && ++adds === 2 } } );
	return p.items().length === 0 && p.errors.length === 0;
} )() );

// --- The button of reveal-top ---------------------------------------------------------------------

const TOP = { 'reveal-top' : 'button' };
const withButton = page( { words : TOP } );
const button = withButton.buttons()[0];
const clicked = function( p ) { if( p.buttons().length === 0 ) return; p.buttons()[0].listeners.click.forEach( function( fn ) { fn( { type : 'click' } ) } ) };
check( 'the word button makes one real button, of type button, with the class the stylesheet knows, at the end of the body, with a name of its own: the word the unit brings, as the page publishes it',
	withButton.buttons().length === 1 && button.type === 'button' && TOP_LABEL !== '' && button.attributes['aria-label'] === TOP_LABEL && withButton.tree.body.children[withButton.tree.body.children.length - 1] === button );
check( 'it carries an icon the visitor sees and the screen reader does not, drawn by the script', button.innerHTML.indexOf( '<svg' ) === 0 && button.innerHTML.indexOf( 'aria-hidden="true"' ) !== -1 );
check( 'the word none, no word and a word of no meaning make no button, and the page does not listen to the scroll for one',
	[ 'none', '', 'fade' ].every( function( word ) { const p = page( { words : { 'reveal-top' : word } } ); return p.buttons().length === 0 && ( p.listeners.scroll || [] ).length === ( main.listeners.scroll || [] ).length } ) && main.buttons().length === 0 );
check( 'a page that has not published the name of the button gets none: a button without a name is of no use to anyone', page( { words : TOP, label : null } ).buttons().length === 0 && page( { words : TOP, label : '' } ).buttons().length === 0 );
check( 'the button stays hidden within the first screen and is shown below it, and hidden when the page is back near the top: the script sets the attribute, nothing else hides it',
	button.hidden === true && ( function() {
		const p = page( { words : TOP, height : 800 } ), b = p.buttons()[0], at = function( y ) { p.window.scrollY = y; p.fire( 'scroll' ); return b.hidden };
		return at( 800 ) === true && at( 801 ) === false && at( 5000 ) === false && at( 300 ) === true && at( 0 ) === true;
	} )() );
check( 'a window of another height moves the line: the button shows when the page has scrolled by more than the window is high', ( function() {
	const p = page( { words : TOP, height : 500, scroll : 600 } );
	return p.buttons()[0].hidden === false && page( { words : TOP, height : 500, scroll : 400 } ).buttons()[0].hidden === true;
} )() );
check( 'the scroll is heard by the script with a listener that cannot hold it back, and the button is written to the document after every measure of the layout, so that the page is not laid out twice', withButton.listeners.scroll.length === ( main.listeners.scroll || [] ).length + 1
	&& withButton.heard.filter( function( one ) { return one.type === 'scroll' && one.options !== undefined && one.options.passive === true } ).length === main.heard.filter( function( one ) { return one.type === 'scroll' && one.options !== undefined && one.options.passive === true } ).length + 1 && withButton.world.log.lastIndexOf( 'read' ) < withButton.world.log.indexOf( 'write' ) && withButton.computed.length === 1 );

clicked( withButton );
check( 'a click scrolls to the top, smoothly, and moves the focus to the start of the page without scrolling: the focus first, since the button is gone when a smooth scroll ends',
	withButton.scrolls.length === 1 && ( withButton.scrolls[0] || {} ).top === 0 && ( withButton.scrolls[0] || {} ).behavior === 'smooth' && withButton.world.focused.length === 1 && withButton.world.focused[0].el === withButton.by( 'main' )
	&& ( withButton.world.focused[0].options || {} ).preventScroll === true && withButton.by( 'main' ).attributes.tabindex === '-1' && withButton.world.log.indexOf( 'focus' ) < withButton.world.log.indexOf( 'scroll' ) );
const stillTop = page( { words : TOP, reduced : true } );
clicked( stillTop );
check( 'a visitor who asked for less motion has the button and is taken to the top at once, not smoothly', stillTop.buttons().length === 1 && stillTop.scrolls.length === 1 && ( stillTop.scrolls[0] || {} ).top === 0 && ( stillTop.scrolls[0] || {} ).behavior === 'instant' );
const stopped = page( { words : Object.assign( { motion : '0s' }, TOP ) } );
clicked( stopped );
check( 'a theme that stopped the motion gets the same: at once', ( stopped.scrolls[0] || {} ).behavior === 'instant' && ( function() { const p = page( { words : Object.assign( { motion : '.01s' }, TOP ) } ); clicked( p ); return ( p.scrolls[0] || {} ).behavior === 'smooth' } )() );
const noMain = page( { words : TOP, noMain : true } );
let noMainError = null;
try { clicked( noMain ) } catch( e ) { noMainError = e.message }
check( 'a page whose template has no #nino-main gets the focus on its body, which the script makes a place focus can go', noMainError === null && noMain.world.focused.length === 1 && noMain.world.focused[0].el === noMain.tree.body && noMain.tree.body.attributes.tabindex === '-1' && noMain.scrolls.length === 1 );
check( 'the preview has the button too and marks nothing: nothing scrolls until it is clicked', [ 'loose', 'lab', 'builder' ].every( function( word ) {
	const p = page( { words : TOP, attributes : { 'data-nino-preview' : word } } ); return p.buttons().length === 1 && p.items().length === 0 && p.scrolls.length === 0 && p.world.focused.length === 0 } ) );
check( 'a browser without an observer and the page of a visitor who asked for less motion have the button as well: it does not depend on the movement', page( { words : TOP, noObserver : true } ).buttons().length === 1 && stillTop.items().length === 0 );
check( 'the button changes nothing about what is marked: the same ones as without it', withButton.names().join() === main.names().join() );

// --- The arrow of reveal-next ---------------------------------------------------------------------

const arrows = page();
const clickArrow = function( p, name, prevented ) { const heard = p.by( name ).listeners.click; check( 'the arrow '+ name+ ' listens to the click', heard !== undefined ); ( heard || [] ).forEach( function( fn ) { fn( { type : 'click', preventDefault : function() { prevented.push( name ) } } ) } ) };
check( 'an arrow whose section has another one after it is drawn hidden and is shown by the script, the one in the last section of the page stays hidden',
	arrows.by( 'hero-arrow' ).hidden === false && arrows.by( 'window-arrow' ).hidden === false && arrows.by( 'goal-arrow' ).hidden === true );
check( 'it leads to the next section: with an id the address of it, which the browser follows with no script of ours, and the arrow of the last section has none',
	arrows.by( 'window-arrow' ).attributes.href === '#goal' && ( arrows.by( 'window-arrow' ).listeners.click || [] ).length === 0 && arrows.by( 'goal-arrow' ).hasAttribute( 'href' ) === false );
const noId = [];
clickArrow( arrows, 'hero-arrow', noId );
check( 'a next section with no id gets a link that rolls there on a click: the click does not follow the link, and the section is rolled into view, smoothly',
	arrows.by( 'hero-arrow' ).hasAttribute( 'href' ) === true && noId.join() === 'hero-arrow' && arrows.world.rolled.length === 1 && arrows.world.rolled[0].el === arrows.by( 'spread-section' ) && arrows.world.rolled[0].options.behavior === 'smooth' );
const calmArrows = [ page( { reduced : true } ), page( { words : { motion : '0s' } } ) ];
calmArrows.forEach( function( p ) { clickArrow( p, 'hero-arrow', [] ) } );
check( 'for a visitor who asked for less motion and for a theme that stopped the motion the roll is at once', calmArrows.every( function( p ) { return p.world.rolled.length === 1 && p.world.rolled[0].options.behavior === 'instant' } ) );
check( 'the arrows do not depend on the movement: they are shown with no observer, for less motion and with the three entrances off', [ { noObserver : true }, { reduced : true }, { words : { 'reveal-image' : 'none', 'reveal-column' : 'none', 'reveal-title' : 'none' } } ].every( function( o ) {
	const p = page( o ); return p.by( 'hero-arrow' ).hidden === false && p.by( 'window-arrow' ).attributes.href === '#goal' } ) );
check( 'in a preview every arrow is shown, the last one too, though it leads nowhere: the editor finds it there, and it is still - it has an address only where there is a section to go to',
	[ 'loose', 'lab', 'builder' ].every( function( word ) { const p = page( { attributes : { 'data-nino-preview' : word } } ); return p.by( 'goal-arrow' ).hidden === false && p.by( 'goal-arrow' ).hasAttribute( 'href' ) === false && p.by( 'window-arrow' ).attributes.href === '#goal' && p.world.rolled.length === 0 } ) );
const bare = page( { arrows : false } );
check( 'the arrow is no mark of the movement and adds no listener of its own: the page with arrows listens to the same events as the page without them, and marks the same elements', arrows.items().indexOf( arrows.by( 'hero-arrow' ) ) === -1 && arrows.listening().join() === bare.listening().join()
	&& arrows.listening().length === 4 && ( arrows.listeners.scroll || [] ).length === ( bare.listeners.scroll || [] ).length && arrows.names().join() === bare.names().join() );
check( 'a shown arrow is reachable by the keyboard: a link with an address, no tabindex, and it is not hidden - in the page and in a preview', [ arrows, page( { attributes : loose } ) ].every( function( p ) {
	return [ 'hero-arrow', 'window-arrow' ].every( function( n ) { const a = p.by( n ); return a.tag === 'a' && a.hidden === false && a.hasAttribute( 'href' ) === true && a.hasAttribute( 'tabindex' ) === false } ) } ) );

// --- The veil of reveal-preload ---------------------------------------------------------------------

// The stylesheet draws the veil and takes it away within its own time; the script only ends it at the load, and in the lab plays it once for a changed value. What it writes is two classes on the root
const VEIL = { 'reveal-preload' : 'veil' };
const classesOf = function( p ) { return p.html.classes.filter( function( name ) { return name.indexOf( 'reveal-' ) === 0 } ).sort().join() };
const waiting = page( { words : VEIL, loading : true } );
check( 'with the word none, no word and a value that is no word the script writes nothing to the root and waits for no load', [ 'none', '' ].every( function( word ) { const p = page( { words : { 'reveal-preload' : word }, loading : true } ); p.fire( 'load' ); return classesOf( p ) === '' && ( p.listeners.load || [] ).length === 0 } )
	&& classesOf( main ) === '' && ( main.listeners.load || [] ).length === 0 );
check( 'with a word the script waits for the load, and until it comes the root has no class: the veil ends by itself', classesOf( waiting ) === '' && ( waiting.listeners.load || [] ).length === 1 );
waiting.fire( 'load' );
check( 'the load puts reveal-loaded on the root and nothing else, which makes the stylesheet fade the veil out at once', classesOf( waiting ) === 'reveal-loaded' );
check( 'a page that has loaded before the script runs gets the class at once, with no listener', ( function() { const p = page( { words : VEIL } ); return classesOf( p ) === 'reveal-loaded' && ( p.listeners.load || [] ).length === 0 } )() );
check( 'the way back brings the page out of the cache without a second veil: the script adds no class and listens for no second load', ( function() {
	const p = page( { words : VEIL, loading : true } );
	p.fire( 'load' );
	p.fire( 'pageshow', { persisted : true } );
	return classesOf( p ) === 'reveal-loaded' && ( p.listeners.load || [] ).length === 1 && p.listening().join() === 'hashchange,pageshow,beforeprint,focusin';
} )() );
const stays = function( o ) { const p = page( Object.assign( { words : VEIL, loading : true }, o ) ); p.fire( 'load' ); return classesOf( p ) === '' && ( p.listeners.load || [] ).length === 0 };
check( 'in a preview that plays nothing the root is left alone, load or no load: the loose one with the values of the last load, and the others whatever the tab kept', stays( { attributes : loose, stored : SIGN.replace( 'none', 'veil' ) } )
	&& [ '', 'lab', 'builder' ].every( function( word ) { return stays( { attributes : { 'data-nino-preview' : word }, stored : 'x' } ) } ) );
const lab = page( { words : VEIL, attributes : loose, stored : SIGN, loading : true } );
check( 'in the lab a changed value, here the word of the veil itself, plays the veil once: reveal-play at once, reveal-loaded at the load, and the tab keeps the new value',
	classesOf( lab ) === 'reveal-play' && keptOf( lab ) === SIGN.replace( /none$/, 'veil' ) && ( lab.fire( 'load' ), classesOf( lab ) === 'reveal-loaded,reveal-play' ) );
check( 'in the lab a visitor who asked for less motion and a theme that stopped it get no reveal-play, which would make the veil last 1.5 s for them', [ { reduced : true }, { words : Object.assign( { motion : '0s' }, VEIL ) } ].every( function( o ) {
	const p = page( Object.assign( { words : VEIL, attributes : loose, stored : 'x', loading : true }, o ) ); return classesOf( p ).indexOf( 'reveal-play' ) === -1 } ) );
check( 'the veil changes what is marked in no way: the same elements with it as without it', page( { words : VEIL } ).names().join() === main.names().join() && waiting.names().join() === main.names().join() );

// pulse: the sign of the veil is the logo of the head, handed over as the one custom property the stylesheet reads. Only the word pulse looks for it, the picture fits the scheme of the page, and without a picture nothing is written
const LOGOS = { light : 'https://x.test/l.svg', dark : 'https://x.test/d.svg' };
const logoOf = function( o ) { const p = page( Object.assign( { words : { 'reveal-preload' : 'pulse' }, loading : true, logos : LOGOS }, o ) ); return p.html.style.props['--reveal-logo']; };
check( 'the word pulse sets the custom property of the logo on the root, as the address of the picture in a url() of its own', logoOf( { scheme : 'light' } ) === 'url("'+ LOGOS.light+ '")' );
check( 'no other word looks for the logo: veil and the words of a theme leave the root without it, and so does none', [ 'veil', 'sweep', 'dots', 'none', 'own' ].every( function( word ) { return logoOf( { words : { 'reveal-preload' : word } } ) === undefined } ) );
check( 'the picture fits the scheme of the page: the one for a light ground in a light page, the one for a dark ground in a dark page, and for a page of both the scheme of the visitor decides',
	logoOf( { scheme : 'dark' } ) === 'url("'+ LOGOS.dark+ '")' && logoOf( { scheme : 'light dark', osDark : true } ) === 'url("'+ LOGOS.dark+ '")' && logoOf( { scheme : 'light dark', osDark : false } ) === 'url("'+ LOGOS.light+ '")' && logoOf( { scheme : 'dark light', osDark : true } ) === 'url("'+ LOGOS.dark+ '")' );
check( 'a logo of one picture stands on every ground, and a head without a logo picture writes nothing, which leaves the veil bare', logoOf( { scheme : 'dark', logos : { light : LOGOS.light } } ) === 'url("'+ LOGOS.light+ '")'
	&& logoOf( { scheme : 'light', logos : { dark : LOGOS.dark } } ) === 'url("'+ LOGOS.dark+ '")' && logoOf( { logos : {} } ) === undefined && ( function() { const p = page( { words : { 'reveal-preload' : 'pulse' }, loading : true } ); return Object.keys( p.html.style.props ).length === 0 } )() );
check( 'an address with a quote or a backslash cannot end the string of the url()', logoOf( { logos : { light : 'https://x.test/a"b\\c.svg' } } ) === 'url("https://x.test/a\\"b\\\\c.svg")' );
check( 'in a preview that plays nothing the logo is not looked for, and in the lab a changed value plays pulse with it', logoOf( { attributes : loose, stored : SIGN.replace( 'none', 'pulse' ) } ) === undefined && logoOf( { attributes : loose, stored : SIGN, scheme : 'light' } ) === 'url("'+ LOGOS.light+ '")' );

check( 'a visitor who asked for less motion and a theme that stopped it get no logo property, for the veil is not drawn for them', logoOf( { reduced : true } ) === undefined && logoOf( { words : { 'reveal-preload' : 'pulse', motion : '0s' } } ) === undefined );

console.log( '\n'+ checks+ ' checks, '+ failures+ ' failed' );

process.exit( failures === 0 ? 0 : 1 );

/**
 *	Nino
 *	counter-js-smoke.js		What counter.js does over a dom stand-in: the number
 *												starts at nothing and counts up once when its counter
 *												comes into view, in the signs the server wrote, to
 *												exactly the text the server wrote; what stands round the
 *												number is never touched; a visitor who asked for less
 *												motion sees the final value and nothing counts; a second
 *												run counts nothing twice; a page with no counter, and a
 *												counter the server did not write whole, are left alone.
 *
 *												No jsdom, no dependency: the same element stand-in the
 *												other feature tests build, with the clock, the frames and
 *												the observer of the window in the hands of the test, so
 *												this runs with nothing but node - and the kernel's own
 *												Nino.js, which the script starts through (Nino.events):
 *												NINO_ROOT names the checkout, else it is three levels up,
 *												where a project keeps it.
 *
 *	Usage: node features/Counter/tests/counter-js-smoke.js
 *	       NINO_ROOT=../nino node features/Counter/tests/counter-js-smoke.js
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

const source = fs.readFileSync( path.join( __dirname, '../assets/counter.js' ), 'utf8' );
const checkout = process.env.NINO_ROOT || path.join( __dirname, '../../..' );
const kernel = fs.readFileSync( path.join( checkout, '_nino/Nino.js' ), 'utf8' );

/**
 *	One element, with just enough of the interface counter.js reaches for
 */
function element( classes, attributes, text ) {

	const el = {
		attributes	: Object.assign( {}, attributes || {} ),
		classes			: ( classes || '' ).split( ' ' ).filter( function( c ) { return c !== '' } ),
		children		: [],
		textContent	: text === undefined ? '' : text,
		style				: { minWidth : '' },
		width				: 0,
		getAttribute		: function( name ) { return Object.prototype.hasOwnProperty.call( this.attributes, name ) ? this.attributes[name] : null },
		getBoundingClientRect : function() { return { width : this.width } },
		append					: function( child ) { this.children.push( child ); return this },
		querySelector		: function( selector ) {
			const name = selector.replace( /^\./, '' );
			for( const child of all( this ).slice( 1 ) )
				if( child.classList.contains( name ) === true )
					return child;
			return null;
		},
	};

	el.classList = {
		add				: function( name ) { if( el.classes.indexOf( name ) === -1 ) el.classes.push( name ) },
		remove		: function( name ) { el.classes = el.classes.filter( function( c ) { return c !== name } ) },
		contains	: function( name ) { return el.classes.indexOf( name ) !== -1 },
	};

	return el;
}

/** Every descendant, in the order of the page, the element first */
function all( root ) {
	let found = [ root ];
	root.children.forEach( function( child ) { found = found.concat( all( child ) ) } );
	return found;
}

/**
 *	One counter as the server writes it. options: { to, duration, decimal, thousands, number, prefix, suffix, label, width }
 */
function counter( options ) {

	const o = Object.assign( { to : '1250.5', duration : 'regular', decimal : ',', thousands : '.', number : '1.250,5', prefix : 'ca. ', suffix : ' m²', label : 'Fläche', width : 80 }, options || {} );
	const root = element( 'counter', { 'data-counter-to' : o.to, 'data-counter-duration' : o.duration, 'data-counter-decimal' : o.decimal, 'data-counter-thousands' : o.thousands } );
	const value = element( 'counter-value', { 'aria-hidden' : 'true' } );
	const number = element( 'counter-number', {}, o.number );
	number.width = o.width;
	value.append( element( 'counter-prefix', {}, o.prefix ) ).append( number ).append( element( 'counter-suffix', {}, o.suffix ) );
	root.append( value ).append( element( 'counter-said', {}, o.prefix+ o.number+ o.suffix ) ).append( element( 'counter-label', {}, o.label ) );
	root.number = number;
	root.said = root.children[1];
	root.label = root.children[2];
	root.prefix = value.children[0];
	root.suffix = value.children[2];
	return root;
}

/** What stands round the number, as one string: the text before and after it, the copy a screen reader hears and the label */
function around( root ) {
	return [ root.prefix.textContent, root.suffix.textContent, root.said.textContent, root.label.textContent ].join( '|' );
}

/**
 *	A page of the given roots, the script loaded over it (as often as options.runs says) and the clock, the frames and the
 *	observer in the hands of the test. options: { reduced, noObserver, noFrames, runs }
 */
function page( roots, options ) {

	options = options || {};

	const body = element( 'body' );
	roots.forEach( function( root ) { body.append( root ) } );

	const timeouts = [];
	const observers = [];
	const frames = [];
	const clock = { now : 1000 };
	const listeners = {};

	const dc = {
		readyState : 'complete',
		querySelector : function() { return null },
		querySelectorAll : function( selector ) {
			return selector === '.counter' ? all( body ).filter( function( el ) { return el.classList.contains( 'counter' ) } ) : [];
		},
		addEventListener : function() {},
	};

	const sandbox = {
		console : console,
		document : dc,
		navigator : { userAgent : 'node' },
		Event : function( type ) { this.type = type },
		addEventListener : function( type, fn ) { ( listeners[type] = listeners[type] || [] ).push( fn ) },
		dispatchEvent : function() {},
		setTimeout : function( fn ) { timeouts.push( fn ); return timeouts.length },
		setInterval : function() { return 1 },
		clearInterval : function() {},
		matchMedia : function( query ) { return { matches : options.reduced === true && query === '(prefers-reduced-motion: reduce)' } },
		performance : { now : function() { return clock.now } },
	};

	if( options.noObserver !== true )
		sandbox.IntersectionObserver = function( callback, settings ) {
			const observer = { callback : callback, settings : settings || {}, observed : [], disconnected : false };
			observer.observe = function( el ) { observer.observed.push( el ) };
			observer.disconnect = function() { observer.disconnected = true };
			observers.push( observer );
			return observer;
		};

	if( options.noFrames !== true )
		sandbox.requestAnimationFrame = function( fn ) { frames.push( fn ); return frames.length };

	sandbox.window = sandbox;

	const context = vm.createContext( sandbox );
	vm.runInContext( kernel, context, { filename : 'Nino.js' } );

	// What the script throws is a failed check with the message, not only a crashed run
	const guarded = function( fn ) {
		try {
			return fn();
		}
		catch( e ) {
			check( 'the script raises no error - it raised: '+ e.message, false );
			return undefined;
		}
	};

	// A script that is loaded twice: each file starts its own callbacks from Nino.js's own ready run, the way the bundle does on a page that carries it twice
	for( let run = 0; run < ( options.runs || 1 ); run++ )
		guarded( function() { vm.runInContext( source, context, { filename : 'counter.js' } ) } );

	// What a callback throws is thrown from a timer a second time, and that one is run here too - a script that fails fails the run
	while( timeouts.length > 0 )
		guarded( timeouts.shift() );

	return {
		// The visitor prints the page or saves it as a PDF: the window tells so
		print : function() { ( listeners.beforeprint || [] ).forEach( function( fn ) { guarded( function() { fn( { type : 'beforeprint' } ) } ) } ) },
		body : body, observers : observers, frames : frames, clock : clock,
		// The counter comes into view: the observer that watches it tells so
		see : function( root, intersecting ) {
			observers.filter( function( o ) { return o.observed.indexOf( root ) !== -1 && o.disconnected === false } ).forEach( function( o ) {
				guarded( function() { o.callback( [ { target : root, isIntersecting : intersecting !== false } ] ) } );
			} );
		},
		// A frame of the window: the clock moves on by so many milliseconds and every frame that was asked for runs
		advance : function( ms ) {
			clock.now += ms;
			const run = frames.splice( 0, frames.length );
			run.forEach( function( fn ) { guarded( function() { fn( clock.now ) } ) } );
			return run.length;
		},
	};
}

/** The number of every frame of a count, from the first to the end: what the number said after each step of the clock */
function counted( root, p, step, until ) {
	const seen = [];
	// The first frame is the start of the clock of the count: the number says nothing yet
	p.advance( 0 );
	for( let at = 0; at < until; at += step ) {
		if( p.advance( step ) === 0 )
			break;
		seen.push( root.number.textContent );
	}
	return seen;
}

/** A figure written in the signs of a counter, read back as a number */
function read( text, decimal, thousands ) {
	return parseFloat( text.split( thousands ).join( '' ).replace( decimal, '.' ) );
}


// --- Before it is seen ----------------------------------------------------------

const one = counter();
const waiting = page( [ one ] );

check( 'the counter says it is taken over, and the number starts at nothing in the digits of the final value: 0,0', one.classList.contains( 'counter-is-ready' ) === true && one.number.textContent === '0,0' );
check( 'the number is held at the width of its final value until the count is done, so that what stands round it does not move', one.number.style.minWidth === '80px' );
check( 'it is watched by one observer, and half of the counter has to be in view before the count starts', waiting.observers.length === 1 && waiting.observers[0].observed[0] === one && waiting.observers[0].settings.threshold === 0.5 );
check( 'nothing is counted while nobody has seen it: no frame is asked for', waiting.frames.length === 0 && waiting.advance( 5000 ) === 0 && one.number.textContent === '0,0' );
waiting.see( one, false );
check( 'an observation that says the counter is not in view starts nothing', waiting.frames.length === 0 );


// --- The count ------------------------------------------------------------------

waiting.see( one );
const steps = counted( one, waiting, 200, 3000 );

check( 'it counts when it is seen: every step is a figure written with the signs of the page and the digits of the call, from 0,0 up', steps.length === 8 && steps[0] === '156,3' && steps[3] === '625,3' && steps[6] === '1.094,2' );
check( 'the figures only rise, and none is above the final value', steps.every( function( s, i ) { return i === 0 || read( s, ',', '.' ) >= read( steps[i - 1], ',', '.' ) } ) && steps.every( function( s ) { return read( s, ',', '.' ) <= 1250.5 } ) );
check( 'it ends exactly on the text the server wrote, after the regular 1600 milliseconds', steps[7] === '1.250,5' && one.number.textContent === '1.250,5' );
check( 'the width held for the count is let go of at the end', one.number.style.minWidth === '' );
check( 'no frame is left, and the count does not start a second time', waiting.frames.length === 0 && waiting.advance( 5000 ) === 0 && one.number.textContent === '1.250,5' );
check( 'the observer let go of the counter once it had started the count', waiting.observers[0].disconnected === true );
check( 'the text before and after, the copy for the screen reader and the label are what the server wrote, at the end', around( one ) === 'ca. | m²|ca. 1.250,5 m²|Fläche' );

const mid = counter();
const midPage = page( [ mid ] );
midPage.see( mid );
midPage.advance( 1 );
const seenMid = [];
for( let i = 0; i < 4; i++ ) {
	midPage.advance( 300 );
	seenMid.push( around( mid ) === 'ca. | m²|ca. 1.250,5 m²|Fläche' && mid.said.textContent === 'ca. 1.250,5 m²' );
}
check( 'in the middle of the count nothing but the number changes: the copy a screen reader hears says the final value at every step', seenMid.every( function( ok ) { return ok === true } ) && mid.number.textContent !== '1.250,5' && mid.number.textContent !== '0,0' );
// An observer that tells twice, as a batch with two records of the one counter does
const batch = counter();
const batchPage = page( [ batch ] );
batchPage.observers[0].callback( [ { target : batch, isIntersecting : true }, { target : batch, isIntersecting : true } ] );
batchPage.observers[0].callback( [ { target : batch, isIntersecting : true } ] );
check( 'a counter that the observer reports twice is counted once: one frame is asked for', batchPage.frames.length === 1 );


// --- The decimals, the signs, the sign of the number, the duration ----------------

const whole = counter( { to : '1250', number : '1.250' } );
const wholePage = page( [ whole ] );
check( 'a number with no point is counted in whole figures: it starts at 0', whole.number.textContent === '0' );
wholePage.see( whole );
const wholeSteps = counted( whole, wholePage, 400, 3000 );
check( 'and every step is a whole figure, in groups of three, and the end is the written 1.250', wholeSteps.every( function( s ) { return /^\d{1,3}(\.\d{3})*$/.test( s ) } ) && wholeSteps.join( ' ' ) === '313 625 938 1.250' );

const cents = counter( { to : '3.25', number : '3,25', width : 30 } );
const centsPage = page( [ cents ] );
centsPage.see( cents );
const centsSteps = counted( cents, centsPage, 160, 3000 );
check( 'the digits after the point are as many as the call wrote: two for 3.25, at every step and at the end, 0,00 where it starts',
	centsSteps.length === 10 && centsSteps.every( function( s ) { return /^\d,\d\d$/.test( s ) } ) && centsSteps[9] === '3,25' && cents.number.textContent === '3,25' );
const trailing = counter( { to : '12.50', number : '12,50', width : 30 } );
const trailingPage = page( [ trailing ] );
check( 'a trailing zero is a digit that was written: 12.50 starts at 0,00 and ends on 12,50', trailing.number.textContent === '0,00' && ( trailingPage.see( trailing ), counted( trailing, trailingPage, 1700, 1700 ).pop() === '12,50' ) );

const english = counter( { number : '1,250.5', decimal : '.', thousands : ',' } );
const englishPage = page( [ english ] );
check( 'the signs are the counter\'s own: English starts at 0.0 and the figures in the middle are written with them', english.number.textContent === '0.0' );
englishPage.see( english );
englishPage.advance( 1 );
check( '...and the middle of the count has the point and the comma of English', ( englishPage.advance( 1200 ), /^\d{1,3}(,\d{3})*\.\d$/.test( english.number.textContent ) && english.number.textContent !== '1,250.5' ) );
englishPage.advance( 2000 );
check( '...and the end is the text of the server', english.number.textContent === '1,250.5' );

const swiss = counter( { to : '1234567', number : '1’234’567', decimal : '.', thousands : '’' } );
const swissPage = page( [ swiss ] );
swissPage.see( swiss );
swissPage.advance( 1 );
swissPage.advance( 700 );
check( 'a sign of more than the usual kind is written as it stands on the counter', /^\d{1,3}(’\d{3})+$/.test( swiss.number.textContent ) === true );

const apostrophe = counter( { to : '1234567.5', number : "1'234'567.5", decimal : '.', thousands : "'" } );
const apostrophePage = page( [ apostrophe ] );
apostrophePage.see( apostrophe );
apostrophePage.advance( 1 );
apostrophePage.advance( 700 );
const apostropheMiddle = apostrophe.number.textContent;
apostrophePage.advance( 3000 );
check( 'a thousands sign that is an apostrophe, a quote or an ampersand is the one character: it is in the middle of the count and the end is the text of the server, with it', /^\d{1,3}('\d{3})+\.\d$/.test( apostropheMiddle ) === true && apostropheMiddle !== "1'234'567.5" && apostrophe.number.textContent === "1'234'567.5" );

const printed = [ counter( { to : '777', number : '777' } ), counter( { to : '777', number : '777' } ), counter( { to : '1234567.5', number : '1.234.567,5', width : 90 } ) ];
const printedPage = page( printed );
printedPage.see( printed[1] );
printedPage.advance( 1 );
printedPage.advance( 500 );
const midCount = printed[1].number.textContent;
check( 'before the print the numbers stand at 0 or in the middle of a count', printed[0].number.textContent === '0' && midCount !== '777' && midCount !== '0' );
printedPage.print();
check( 'at the print every counter has the text of the server: the one that was not seen, the one in the middle of its count and the one that was not seen with decimals, and no minimum width is left',
	printed[0].number.textContent === '777' && printed[1].number.textContent === '777' && printed[2].number.textContent === '1.234.567,5' && printed.every( function( c ) { return c.number.style.minWidth === '' } ) );
printedPage.advance( 100 );
const afterFrame = printed[1].number.textContent;
printedPage.advance( 3000 );
printedPage.see( printed[0] );
printedPage.advance( 3000 );
check( 'after the print nothing counts: the frames that were asked for and a counter that comes into view later leave the text of the server', afterFrame === '777' && printed.map( function( c ) { return c.number.textContent } ).join( ' ' ) === '777 777 1.234.567,5' );

const below = counter( { to : '-1250', number : '-1.250' } );
const belowPage = page( [ below ] );
belowPage.see( below );
const belowSteps = counted( below, belowPage, 400, 3000 );
check( 'a number below nothing counts down from 0, with its minus at every step, and ends on the text of the server', below.number.textContent === '-1.250' && belowSteps.join( ' ' ) === '-313 -625 -938 -1.250' );

const tiny = counter( { to : '-0.004', number : '-0,004', width : 30 } );
const tinyPage = page( [ tiny ] );
tinyPage.see( tiny );
tinyPage.advance( 1 );
tinyPage.advance( 100 );
check( 'a figure that rounds to nothing in the middle of the count has no minus', tiny.number.textContent === '0,000' );

const durations = {};
for( const name of [ 'short', 'regular', 'long' ] ) {
	const c = counter( { duration : name } );
	const p = page( [ c ] );
	p.see( c );
	p.advance( 0 );
	let ends = 0;
	let t = 0;
	while( p.frames.length > 0 && t < 10000 ) {
		p.advance( 100 );
		t += 100;
		if( c.number.textContent === '1.250,5' && ends === 0 )
			ends = t;
	}
	durations[name] = ends;
}
check( 'the three durations are 800, 1600 and 2800 milliseconds, counted from the first frame', durations.short === 800 && durations.regular === 1600 && durations.long === 2800 );
const unknown = counter( { duration : 'fast' } );
const unknownPage = page( [ unknown ] );
unknownPage.see( unknown );
unknownPage.advance( 1 );
unknownPage.advance( 1000 );
check( 'a duration the script does not know is the regular one', unknown.number.textContent !== '1.250,5' && ( unknownPage.advance( 700 ), unknown.number.textContent === '1.250,5' ) );

const hidden = counter( { width : 0 } );
page( [ hidden ] );
check( 'a number that is not drawn (a closed field) has no width, and none is held for it', hidden.number.style.minWidth === '' );


// --- Less motion ------------------------------------------------------------------

const calm = counter();
const calmPage = page( [ calm ], { reduced : true } );
check( 'a visitor who asked for less motion sees the final value at once: the number is what the server wrote, nothing is watched and no frame is asked for',
	calm.number.textContent === '1.250,5' && calmPage.observers.length === 0 && calmPage.frames.length === 0 && calm.number.style.minWidth === '' && calm.classList.contains( 'counter-is-ready' ) === true );
check( 'and nothing counts later either', calmPage.advance( 5000 ) === 0 && calm.number.textContent === '1.250,5' && around( calm ) === 'ca. | m²|ca. 1.250,5 m²|Fläche' );


// --- A browser without an observer or without frames -------------------------------

const noObserver = counter();
const noObserverPage = page( [ noObserver ], { noObserver : true } );
check( 'where there is no observer the count starts at once', noObserverPage.frames.length === 1 && noObserver.number.textContent === '0,0' );
noObserverPage.advance( 1 );
noObserverPage.advance( 2000 );
check( '...and ends on the final value', noObserver.number.textContent === '1.250,5' && noObserver.number.style.minWidth === '' );

const noFrames = counter();
const noFramesPage = page( [ noFrames ], { noFrames : true } );
check( 'where the window has no frames the number waits on nothing until it is seen', noFrames.number.textContent === '0,0' );
noFramesPage.see( noFrames );
check( '...and is the final value as soon as it is seen, not left on nothing', noFrames.number.textContent === '1.250,5' && noFrames.number.style.minWidth === '' );


// --- Once ---------------------------------------------------------------------------

const twice = counter();
const twicePage = page( [ twice ], { runs : 2 } );
check( 'a script that is loaded twice takes a counter over once: one observer, one count', twicePage.observers.length === 1 && twicePage.observers[0].observed.length === 1 );
twicePage.see( twice );
check( '...and one frame is asked for, and the count ends once', twicePage.frames.length === 1 && ( twicePage.advance( 1 ), twicePage.advance( 2000 ), twice.number.textContent === '1.250,5' ) );

const two = [ counter( { to : '5', number : '5', width : 10 } ), counter( { to : '98', number : '98', width : 20 } ) ];
const pair = page( two );
pair.see( two[1] );
pair.advance( 1 );
pair.advance( 800 );
check( 'two counters on a page count each when it is seen: the one that is not in view stays on nothing', two[0].number.textContent === '0' && two[1].number.textContent !== '98' && two[1].number.textContent !== '0' );
pair.see( two[0] );
pair.advance( 1 );
pair.advance( 2000 );
check( '...and each ends on its own text', two[0].number.textContent === '5' && two[1].number.textContent === '98' );


// --- A page with no counter, and a counter the server did not write whole ---------------

const none = page( [ element( 'div' ) ] );
check( 'a page with no counter is left alone: nothing is watched, no frame is asked for, no error', none.observers.length === 0 && none.frames.length === 0 );

const noNumber = counter();
noNumber.children[0].children.splice( 1, 1 );
const noNumberPage = page( [ noNumber ] );
check( 'a counter with no number to write into is left as the server wrote it', noNumber.classList.contains( 'counter-is-ready' ) === false && noNumberPage.observers.length === 0 );

const noTarget = counter( { to : '1,250' } );
const noTargetPage = page( [ noTarget ] );
check( 'a counter whose target is no number is left as the server wrote it: the final value stays', noTarget.classList.contains( 'counter-is-ready' ) === false && noTarget.number.textContent === '1.250,5' && noTargetPage.observers.length === 0 );

const empty = counter( { to : '' } );
page( [ empty ] );
check( 'a counter with no target at all is left as the server wrote it', empty.classList.contains( 'counter-is-ready' ) === false && empty.number.textContent === '1.250,5' );

const unread = counter( { number : '1.250,5x', to : '' } );
delete unread.attributes['data-counter-to'];
const unreadPage = page( [ unread ] );
check( 'a counter the server drew with the text as written and no number on it (the number was not one) is left as it is: it is not counted, not marked and not watched',
	unread.classList.contains( 'counter-is-ready' ) === false && unread.number.textContent === '1.250,5x' && unreadPage.observers.length === 0 && around( unread ) === 'ca. | m²|ca. 1.250,5x m²|Fläche' );

const missing = counter( { duration : '', decimal : '', thousands : '' } );
delete missing.attributes['data-counter-duration'];
delete missing.attributes['data-counter-decimal'];
delete missing.attributes['data-counter-thousands'];
const missingPage = page( [ missing ] );
missingPage.see( missing );
missingPage.advance( 1 );
missingPage.advance( 700 );
check( 'a counter that carries no signs and no duration counts with a point, no thousands sign and the regular time', /^\d+\.\d$/.test( missing.number.textContent ) && missing.number.textContent !== '1.250,5' );


console.log( '\n'+ checks+ ' checks, '+ failures+ ' failed' );
process.exit( failures === 0 ? 0 : 1 );

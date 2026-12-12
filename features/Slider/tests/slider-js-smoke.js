/**
 *	Nino
 *	slider-js-smoke.js		What slider.js does over a dom stand-in: the buttons and
 *											the points it shows (and where it shows none), the roll
 *											by one page, the end of the row with and without a loop,
 *											that the focus is never left on a button that stops
 *											working, the points that follow the row, the resize that
 *											changes how many slides are in view, that a second run
 *											changes nothing and that a page with no slider is left
 *											alone.
 *
 *											No jsdom, no dependency: the same element stand-in the
 *											other feature tests build, with a row that has a width, a
 *											gap and a scroll position and snaps to a slide, and a
 *											focus that is lost where it stands on a button that
 *											becomes disabled, as it is in a browser. It runs with
 *											nothing but node - and the kernel's own Nino.js, which
 *											the script starts through (Nino.events): NINO_ROOT names
 *											the checkout, else it is three levels up, where a project
 *											keeps it.
 *
 *	Usage: node features/Slider/tests/slider-js-smoke.js
 *	       NINO_ROOT=../nino node features/Slider/tests/slider-js-smoke.js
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

// A script that throws fails the run with a line of its own
process.on( 'uncaughtException', function( error ) {
	console.log( 'FAIL  - the script threw: '+ error.message );
	process.exit( 1 );
} );

const source = fs.readFileSync( path.join( __dirname, '../assets/slider.js' ), 'utf8' );
const checkout = process.env.NINO_ROOT || path.join( __dirname, '../../..' );
const kernel = fs.readFileSync( path.join( checkout, '_nino/Nino.js' ), 'utf8' );

// Where the focus is; every page starts with it on nothing
let active = null;

/**
 *	One element, with just enough of the interface slider.js reaches for
 */
function element( classes, attributes ) {

	const el = {
		attributes	: Object.assign( {}, attributes || {} ),
		classes			: ( classes || '' ).split( ' ' ).filter( function( c ) { return c !== '' } ),
		children		: [],
		parentNode	: null,
		hidden			: false,
		focused			: 0,
		listeners		: {},
		getAttribute		: function( name ) { return Object.prototype.hasOwnProperty.call( this.attributes, name ) ? this.attributes[name] : null },
		setAttribute		: function( name, value ) { this.attributes[name] = String( value ) },
		removeAttribute	: function( name ) { delete this.attributes[name] },
		addEventListener: function( type, fn ) { ( this.listeners[type] = this.listeners[type] || [] ).push( fn ) },
		// A disabled element takes no focus
		focus						: function() { if( this.disabled !== true ) { this.focused++; active = this } },
		contains				: function( other ) {
			for( let n = other; n !== null && n !== undefined; n = n.parentNode )
				if( n === this ) return true;
			return false;
		},
		appendChild			: function( child ) { child.parentNode = this; this.children.push( child ); return child },
		removeChild			: function( child ) {
			this.children = this.children.filter( function( c ) { return c !== child } );
			child.parentNode = null;
			if( active === child ) active = null;
			return child;
		},
		// What the browser does with a click: the listeners run, in the order they were added
		fire						: function( type, event ) {
			event = Object.assign( { type : type, prevented : false, preventDefault : function() { this.prevented = true } }, event || {} );
			( this.listeners[type] || [] ).forEach( function( fn ) { fn( event ) } );
			return event;
		},
	};

	let off = false;

	// A button that becomes disabled while it has the focus loses it, as it does in a browser: the focus is on nothing
	Object.defineProperty( el, 'disabled', {
		get : function() { return off },
		set : function( value ) { off = value === true; if( off === true && active === el ) active = null },
	} );
	Object.defineProperty( el, 'className', {
		get : function() { return el.classes.join( ' ' ) },
		set : function( value ) { el.classes = String( value ).split( ' ' ).filter( function( c ) { return c !== '' } ) },
	} );

	el.classList = {
		add				: function( name ) { if( el.classes.indexOf( name ) === -1 ) el.classes.push( name ) },
		remove		: function( name ) { el.classes = el.classes.filter( function( c ) { return c !== name } ) },
		contains	: function( name ) { return el.classes.indexOf( name ) !== -1 },
	};

	return el;
}

/**
 *	One slider as the server writes it, with a row that lays its slides out: the width of the row, how many slides are in view and the gap
 *	between them decide where each slide stands, and a roll snaps to the start of a slide, as far as the row can go
 *
 *	@param		{Object}		options		{ slides, shown, width, gap, arrows, points, loop, rolls }
 */
function slider( options ) {

	const root = element( 'slider', {
		'data-slider-arrows' : options.arrows === false ? '0' : '1',
		'data-slider-points' : options.points === false ? '0' : '1',
		'data-slider-loop' : options.loop === true ? '1' : '0',
		'data-slider-point' : 'Slide %d of %d',
	} );
	const track = element( 'slider-track', { tabindex : '0' } );
	const controls = element( 'slider-controls' );
	const previous = element( 'slider-arrow slider-arrow-previous' );
	const next = element( 'slider-arrow slider-arrow-next' );
	const holder = element( 'slider-points' );
	const slides = [];

	controls.hidden = true;
	controls.appendChild( previous );
	controls.appendChild( next );
	controls.appendChild( holder );

	for( let i = 0; i < options.slides; i++ )
		slides.push( track.appendChild( element( 'slide' ) ) );

	root.appendChild( track );
	root.appendChild( controls );

	const model = { shown : options.shown, width : options.width || 300, gap : options.gap === undefined ? 10 : options.gap };

	track.scrollLeft = 0;
	track.rolls = [];
	track.layout = function() {
		const slide = ( model.width - ( model.shown - 1 ) * model.gap ) / model.shown;
		return { slide : slide, far : Math.max( 0, options.slides * slide + ( options.slides - 1 ) * model.gap - model.width ) };
	};
	Object.defineProperty( track, 'clientWidth', { get : function() { return model.width } } );
	Object.defineProperty( track, 'scrollWidth', { get : function() { const l = track.layout(); return l.far + model.width } } );
	// The roll is what the browser does with it: it ends on the start of a slide, or on the end of the row; and says it has rolled
	track.scrollTo = function( to ) {
		track.rolls.push( to );
		const l = track.layout();
		const pitch = l.slide + model.gap;
		track.scrollLeft = Math.min( l.far, Math.round( to.left / pitch ) * pitch );
		track.fire( 'scroll' );
	};
	slides.forEach( function( slide, i ) {
		slide.getBoundingClientRect = function() {
			const l = track.layout();
			// A row that is not shown has no layout: every slide is at the same place
			const left = model.width === 0 ? 0 : i * ( l.slide + model.gap ) - track.scrollLeft;
			return { left : left, right : left + l.slide, width : l.slide };
		};
	} );

	return { root : root, track : track, controls : controls, previous : previous, next : next, holder : holder, slides : slides, model : model };
}

/**
 *	A page of the given roots, the script loaded over it (as often as options.runs says) and the hooks a test needs back
 *
 *	@param		{Array}		roots
 *	@param		{Object}	options		{ runs }
 */
function page( roots, options ) {

	options = options || {};

	const body = element( 'body' );
	roots.forEach( function( root ) { body.appendChild( root ) } );

	const listeners = {};
	const windowListeners = {};
	const timeouts = [];
	const frames = [];

	function all( root ) {
		let found = [ root ];
		root.children.forEach( function( child ) { found = found.concat( all( child ) ) } );
		return found;
	}

	const dc = {
		readyState : 'complete',
		createElement : function() { return element() },
		querySelector : function() { return null },
		querySelectorAll : function( selector ) {
			return selector === '.slider' ? all( body ).filter( function( el ) { return el.classList.contains( 'slider' ) } ) : [];
		},
		addEventListener : function( type, fn ) { ( listeners[type] = listeners[type] || [] ).push( fn ) },
	};
	Object.defineProperty( dc, 'activeElement', { get : function() { return active } } );

	active = null;

	const sandbox = {
		console : console,
		document : dc,
		location : { hash : '' },
		navigator : { userAgent : 'node' },
		Event : function( type ) { this.type = type },
		addEventListener : function( type, fn ) { ( windowListeners[type] = windowListeners[type] || [] ).push( fn ) },
		dispatchEvent : function() {},
		requestAnimationFrame : function( fn ) { frames.push( fn ); return frames.length },
		setTimeout : function( fn ) { timeouts.push( fn ); return timeouts.length },
		setInterval : function() { return 1 },
		clearInterval : function() {},
	};
	// A browser that observes sizes: the callbacks of the observers are run by resized()
	const observed = [];
	if( options.observer === true )
		sandbox.ResizeObserver = function( callback ) { this.observe = function( target ) { observed.push( { callback : callback, target : target } ) } };
	sandbox.window = sandbox;

	const context = vm.createContext( sandbox );
	vm.runInContext( kernel, context, { filename : 'Nino.js' } );

	// What the kernel's own script listens to on the window: the slider script's share is what comes on top
	const base = ( windowListeners['resize'] || [] ).length;

	// A script that is loaded twice: each file starts its own callbacks from Nino.js's own ready run, the way the bundle does on a page that carries it twice
	for( let run = 0; run < ( options.runs || 1 ); run++ )
		vm.runInContext( source, context, { filename : 'slider.js' } );

	// What a callback throws is thrown from a timer a second time, and that one is run here too - a script that fails fails the run
	while( timeouts.length > 0 )
		timeouts.shift()();

	return {
		body : body,
		// The script run once more over the page as it stands, the way a second copy of the bundle does
		rerun : function() {
			vm.runInContext( source, context, { filename : 'slider.js' } );
			while( timeouts.length > 0 )
				timeouts.shift()();
		},
		// The next frame of the browser: what the script asked to be done then
		frame : function() { while( frames.length > 0 ) frames.shift()() },
		frames : function() { return frames.length },
		resized : function() { observed.forEach( function( o ) { o.callback( [ { target : o.target } ] ) } ) },
		observing : function() { return observed.length },
		resize : function() { ( windowListeners['resize'] || [] ).forEach( function( fn ) { fn( { type : 'resize' } ) } ) },
		listening : function() { return ( windowListeners['resize'] || [] ).length - base },
	};
}

/** The points of a slider, as the string of what each one says: O for the one that is current, - for the others */
function dots( s ) { return s.holder.children.map( function( d ) { return d.getAttribute( 'aria-current' ) === 'true' ? 'O' : '-' } ).join( '' ) }
/** The row where a roll left it, in slides: 0 is the start */
function at( s ) { const l = s.track.layout(); return Math.round( s.track.scrollLeft / ( l.slide + s.model.gap ) * 100 ) / 100 }
function click( s, button ) { const event = button.fire( 'click' ); s.p.frame(); return event }
/** One slider on a page of its own; where options.focus names a button of it, the focus is there */
function one( options ) {
	const s = slider( options );
	s.p = page( [ s.root ], { runs : options.runs, observer : options.observer } );
	return s;
}


// --- What the script shows ------------------------------------------------------

const row = one( { slides: 4, shown: 1 } );

check( 'the controls are shown where a slide is out of view, the buttons and the points with them', row.controls.hidden === false && row.previous.hidden === false && row.next.hidden === false && row.holder.hidden === false );
check( 'the slider says it is taken over', row.root.classList.contains( 'slider-is-ready' ) === true );
check( 'there is a point for every place the row stops at, and each has a name made of the words of the page with its number and the count of the slides', row.holder.children.length === 4
	&& row.holder.children.map( function( d ) { return d.getAttribute( 'aria-label' ) } ).join( ',' ) === 'Slide 1 of 4,Slide 2 of 4,Slide 3 of 4,Slide 4 of 4'
	&& row.holder.children.every( function( d ) { return d.getAttribute( 'type' ) === 'button' && d.classList.contains( 'slider-point' ) === true } ) );
check( 'the first point is the current one: aria-current and the class of the state, and no other point has either', dots( row ) === 'O---'
	&& row.holder.children[0].classList.contains( 'slider-point-is-current' ) === true && row.holder.children.slice( 1 ).every( function( d ) { return d.classList.contains( 'slider-point-is-current' ) === false } ) );
check( 'at the start the button back is disabled and the other one is not', row.previous.disabled === true && row.next.disabled === false );

// Three slides in view of six: one page is three slides, and the row can stop at four places
const three = one( { slides: 6, shown: 3 } );
check( 'with three slides in view of six the row stops at four places, and every point names the slide that starts there', three.holder.children.length === 4
	&& three.holder.children.map( function( d ) { return d.getAttribute( 'aria-label' ) } ).join( ',' ) === 'Slide 1 of 6,Slide 2 of 6,Slide 3 of 6,Slide 4 of 6' );


// Slides of a width that does not divide the row: the last slide that can start is not where the row ends, so the end of the row is a place of its own
const uneven = one( { slides: 5, shown: 2.5, gap: 0 } );
check( 'where the row ends between two slides, the end is a place of its own after the last slide that can start: four places for five slides of which two and a half are in view', uneven.holder.children.length === 4
	&& uneven.holder.children[3].getAttribute( 'aria-label' ) === 'Slide 5 of 5' );
uneven.holder.children[3].fire( 'click' );
uneven.p.frame();
check( '...and a point rolls the row to it, to the very end', uneven.track.scrollLeft === uneven.track.layout().far && uneven.next.disabled === true && dots( uneven ) === '---O' );


// --- The buttons roll by one page -----------------------------------------------

const walk = one( { slides: 4, shown: 1 } );
const places = [];

for( let i = 0; i < 3; i++ ) {
	click( walk, walk.next );
	places.push( at( walk )+ ':'+ dots( walk ) );
}

check( 'the button on rolls the row by a slide where one is in view, and the point that is current moves with it', places.join( ' ' ) === '1:-O-- 2:--O- 3:---O' );
click( walk, walk.previous );
check( 'the button back rolls it back by one', at( walk ) === 2 && dots( walk ) === '--O-' );

const pages = one( { slides: 9, shown: 3 } );
click( pages, pages.next );
check( 'where three slides are in view a button rolls by three', at( pages ) === 3 && dots( pages ) === '---O---' );
click( pages, pages.next );
click( pages, pages.next );
check( 'and it stops where the row ends, which is the last place and not a slide beyond it', at( pages ) === 6 && dots( pages ) === '------O' && pages.next.disabled === true && pages.previous.disabled === false );

check( 'a roll names no behaviour, so that the style sheet decides whether it is smooth and a visitor who asked for less motion gets none', walk.track.rolls.length > 0 && walk.track.rolls.every( function( roll ) { return Object.keys( roll ).join() === 'left' } ) );


// --- The end of the row without a loop, and the focus ---------------------------

const end = one( { slides: 3, shown: 1 } );
end.next.focus();
click( end, end.next );
click( end, end.next );

check( 'at the end of the row the button on is disabled and the button back is not', end.next.disabled === true && end.previous.disabled === false && at( end ) === 2 );
check( 'the button that is disabled while it has the focus hands it on to the other one: the focus is not lost', active === end.previous );

click( end, end.previous );
active = end.previous;
click( end, end.previous );

check( 'at the start the button back is disabled with the focus on it, and the focus goes to the button on', end.previous.disabled === true && end.next.disabled === false && active === end.next && at( end ) === 0 );

// A click on a point that has the focus is no loss either: the point stays, it is the same button
end.holder.children[2].focus();
end.holder.children[2].fire( 'click' );
end.p.frame();
check( 'a point rolls the row to its place and keeps the focus', at( end ) === 2 && active === end.holder.children[2] && dots( end ) === '--O' );


// The focus after each click, where the button that is clicked stops working at the start of the row and the other one starts to work in that moment: two places, then two slides
const pairRow = one( { slides: 4, shown: 3 } );
pairRow.next.focus();
click( pairRow, pairRow.next );
check( 'with two places the button on that reaches the end hands the focus to the button back', pairRow.next.disabled === true && active === pairRow.previous );
click( pairRow, pairRow.previous );
check( 'and the button back that reaches the start hands it on to the button on, which works at that moment: the focus is not on the page', pairRow.previous.disabled === true && pairRow.next.disabled === false && active === pairRow.next );
const twoRow = one( { slides: 2, shown: 1, points: false } );
twoRow.next.focus();
click( twoRow, twoRow.next );
click( twoRow, twoRow.previous );
check( 'two slides and only the arrows: on, back - the focus is on the button on after each click', twoRow.next.disabled === false && twoRow.previous.disabled === true && active === twoRow.next );
const soon = one( { slides: 5, shown: 2 } );
soon.next.focus();
for( let i = 0; i < 4; i++ ) { soon.next.fire( 'click' ); soon.p.frame(); }
soon.previous.focus();
for( let i = 0; i < 4; i++ ) { soon.previous.fire( 'click' ); soon.p.frame(); }
check( 'the roll that ends in the same frame (a visitor who asked for less motion) leaves the focus on a button that works all along the row and back', soon.previous.disabled === true && active === soon.next );
// --- The loop ---------------------------------------------------------------------

const loop = one( { slides: 3, shown: 1, loop: true } );

check( 'with a loop no button is disabled, at the start either', loop.previous.disabled === false && loop.next.disabled === false );
click( loop, loop.next );
click( loop, loop.next );
click( loop, loop.next );
check( 'the button on at the end rolls the row to the start', at( loop ) === 0 && dots( loop ) === 'O--' && loop.next.disabled === false );
click( loop, loop.previous );
check( 'the button back at the start rolls the row to the end', at( loop ) === 2 && dots( loop ) === '--O' && loop.previous.disabled === false );

const loopPages = one( { slides: 9, shown: 3, loop: true } );
click( loopPages, loopPages.next );
click( loopPages, loopPages.next );
click( loopPages, loopPages.next );
check( 'a loop with three slides in view goes on by pages and starts over once the end is reached', at( loopPages ) === 0 );


// --- The points follow the row ---------------------------------------------------

const swipe = one( { slides: 4, shown: 1 } );
swipe.track.scrollLeft = 2 * ( swipe.track.layout().slide + swipe.model.gap );
swipe.track.fire( 'scroll' );
swipe.track.fire( 'scroll' );
const waiting = swipe.p.frames();
swipe.p.frame();

check( 'a row that is rolled by something else - a swipe, a key, the focus - moves the current point and the buttons', dots( swipe ) === '--O-' && swipe.previous.disabled === false && swipe.next.disabled === false );
check( 'however often the row says it has rolled, the script updates once a frame', waiting === 1 );

swipe.track.scrollLeft = 3 * ( swipe.track.layout().slide + swipe.model.gap );
swipe.track.fire( 'scroll' );
swipe.p.frame();
check( 'at the last slide the button on is disabled whoever rolled the row', swipe.next.disabled === true && dots( swipe ) === '---O' );

// Halfway between two slides the nearest place is the current one
const half = one( { slides: 4, shown: 1 } );
half.track.scrollLeft = 1.6 * ( half.track.layout().slide + half.model.gap );
half.track.fire( 'scroll' );
half.p.frame();
check( 'a row that is on its way between two slides has the nearer one as the current place', dots( half ) === '--O-' );


// --- What is shown depends on what is in view ------------------------------------

const whole = one( { slides: 2, shown: 3 } );
check( 'where every slide is in view the controls stay hidden: no buttons, no points', whole.controls.hidden === true && whole.holder.children.length === 0 );

const single = one( { slides: 1, shown: 1 } );
check( 'a slider with one slide has no controls either', single.controls.hidden === true );

const bare = one( { slides: 4, shown: 1, arrows: false } );
check( 'a slider without arrows shows its points and no buttons', bare.controls.hidden === false && bare.previous.hidden === true && bare.next.hidden === true && bare.holder.hidden === false );

const dotless = one( { slides: 4, shown: 1, points: false } );
check( 'a slider without points shows its buttons and no points', dotless.controls.hidden === false && dotless.previous.hidden === false && dotless.holder.hidden === true );

const none = one( { slides: 4, shown: 1, arrows: false, points: false } );
check( 'a slider with neither shows no controls at all', none.controls.hidden === true );

// The window gets wider: more slides are in view, so the places change; where all are in view the controls go, and a focus that was in them goes to the row
const wide = one( { slides: 4, shown: 1 } );
wide.next.focus();
wide.model.shown = 2;
wide.p.resize();
wide.p.frame();
check( 'a window that changes how many slides are in view changes the points: three places for four slides of which two show', wide.holder.children.length === 3 && wide.controls.hidden === false );
wide.model.shown = 4;
wide.p.resize();
wide.p.frame();
check( 'a window that shows every slide hides the controls and the focus that was in them is on the row', wide.controls.hidden === true && active === wide.track );

const tall = one( { slides: 4, shown: 1 } );
tall.holder.children[1].focus();
tall.model.shown = 2;
tall.p.resize();
tall.p.frame();
check( 'a point that goes with the change of the places and had the focus hands it to the row', active === tall.track && tall.holder.children.length === 3 );


// --- A second run, no slider, a slider the server did not write ----------------------

const twice = one( { slides: 4, shown: 1, runs: 2 } );
click( twice, twice.next );

check( 'a script that is loaded twice takes a slider over once: one set of points, one step for one click, one listener on the window',
	twice.holder.children.length === 4 && at( twice ) === 1 && twice.p.listening() === 1 );

// A slider that came to the page after the first run: the second run takes that one over and no other, and listens to the window once
const late = slider( { slides: 4, shown: 1 } );
const first = slider( { slides: 4, shown: 1 } );
const later = page( [ first.root ] );
later.body.appendChild( late.root );
const taken = first.holder.children.length;
later.rerun();
first.next.fire( 'click' );
later.frame();
check( 'a second run that finds a slider that was added since takes that one over and leaves the first as it is: the same points, and one step for one click',
	late.root.classList.contains( 'slider-is-ready' ) === true && late.holder.children.length === 4 && first.holder.children.length === taken && first.track.scrollLeft === first.track.layout().slide + first.model.gap );

const bareOne = element( 'div' );
// A script that throws is a failure with a line of its own, not a crash of the test
function quietly( roots ) {
	try {
		return { p : page( roots ), error : null };
	} catch( e ) {
		return { p : null, error : e };
	}
}

const empty = quietly( [ bareOne ] );
check( 'a page with no slider is left alone: no listener on the window, no error', empty.error === null && empty.p.listening() === 0 );

const broken = slider( { slides: 4, shown: 1 } );
broken.root.children = broken.root.children.filter( function( c ) { return c !== broken.controls } );
const brokenRun = quietly( [ broken.root ] );
check( 'a slider with no controls is left as the server wrote it', brokenRun.error === null && broken.root.classList.contains( 'slider-is-ready' ) === false );

const noSlides = slider( { slides: 0, shown: 1 } );
const noSlidesRun = quietly( [ noSlides.root ] );
check( 'a slider with no slide is left as the server wrote it', noSlidesRun.error === null && noSlides.root.classList.contains( 'slider-is-ready' ) === false && noSlides.controls.hidden === true );

const pair = [ slider( { slides: 4, shown: 1 } ), slider( { slides: 3, shown: 1, loop: true } ) ];
const both = page( [ pair[0].root, pair[1].root ] );
pair[0].next.fire( 'click' );
both.frame();
check( 'two sliders on a page each keep their own place', pair[0].track.scrollLeft > 0 && pair[1].track.scrollLeft === 0 && both.listening() === 1 );


// A slider inside a slide of another one: each counts its own slides and none of the slides inside its slides
const inner = slider( { slides: 2, shown: 1 } );
const outer = slider( { slides: 3, shown: 1 } );
outer.slides[0].appendChild( inner.root );
const nestedRun = quietly( [ outer.root ] );
check( 'a slider inside a slide of another one counts its own slides: three points on the outer row and two on the inner one, and the outer controls are not the inner ones',
	nestedRun.error === null && outer.holder.children.length === 3 && inner.holder.children.length === 2 && outer.root.classList.contains( 'slider-is-ready' ) === true && inner.root.classList.contains( 'slider-is-ready' ) === true
	&& outer.holder.children.map( function( d ) { return d.getAttribute( 'aria-label' ) } ).join( ',' ) === 'Slide 1 of 3,Slide 2 of 3,Slide 3 of 3' );

// A slider in a panel that is closed when the page loads: the row has no width, and the places are counted when it has one
const closed = slider( { slides: 4, shown: 3 } );
closed.model.width = 0;
const closedPage = page( [ closed.root ], { observer : true } );
check( 'a row that has no width shows nothing wrong: the controls stay hidden and there are no points yet, and the row is observed', closed.controls.hidden === true && closed.holder.children.length === 0 && closedPage.observing() === 1 );
closed.model.width = 300;
closedPage.resized();
closedPage.frame();
check( 'when the panel opens the observer says so and the points and the buttons are right: two places for four slides of which three show, the controls shown, the first current', closed.controls.hidden === false && closed.holder.children.length === 2 && closed.previous.disabled === true && closed.next.disabled === false );
closed.next.fire( 'click' );
closedPage.frame();
check( 'and a click rolls the row to the end', closed.track.scrollLeft > 0 && closed.next.disabled === true && closed.holder.children[1].classList.contains( 'slider-point-is-current' ) === true );
const noObserver = slider( { slides: 4, shown: 3 } );
noObserver.model.width = 0;
const noObserverPage = page( [ noObserver.root ] );
noObserver.model.width = 300;
noObserverPage.resize();
noObserverPage.frame();
check( 'a browser without the observer has the resize of the window: the points are right after it', noObserver.holder.children.length === 2 && noObserverPage.observing() === 0 );

console.log( '\n'+ checks+ ' checks, '+ failures+ ' failed' );
process.exit( failures === 0 ? 0 : 1 );

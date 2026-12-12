/**
 *	Nino - Slider
 *	slider.js		Adds the buttons and the points to the sliders the server
 *					wrote and keeps them true while the row rolls. It needs
 *					Nino.js, which every site loads (Nino.events.bindCallback()
 *					starts it), and no build step: the manifest's assets bundle
 *					it into the project's own /.cache/script.js, behind the
 *					kernel's scripts.
 *
 *					The rolling is the browser's: the slides stand in a row that
 *					scrolls sideways and snaps to a slide, so a swipe, a
 *					trackpad and the arrow keys roll it where this file never
 *					runs. What this file adds is what needs a script: the two
 *					buttons, which roll the row by one page of slides (the slides
 *					in view), and the points, one for every place the row can
 *					stop at, the one of the slide in view marked with aria-current.
 *					Both are in the markup, hidden, and are shown here - and only
 *					where not every slide is in view already. The button that has
 *					nowhere to go is disabled, unless the slider asked for a
 *					loop, in which case the row starts over at its end and goes
 *					to its end from its start. The focus is never left on
 *					something that stops being there: a button that is disabled
 *					hands it on.
 *
 *					The roll is smooth where the part.css says so, and the
 *					calls here ask for no behaviour of their own, so a visitor who
 *					asked for less motion gets a roll with no transition. Nothing
 *					moves on its own.
 *
 *					A slider that carries slider-is-ready is taken over already
 *					and is left alone, so a second run of this file changes
 *					nothing. A page with no slider is not touched.
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
'use strict';

( function() {

	var READY		= 'slider-is-ready';
	var CURRENT	= 'slider-point-is-current';

	// Every slider this file has taken over
	var sliders = [];
	var listening = false;

	/**
	 *	The direct children of an element that carry a class
	 *
	 *	@param		{Element}		parent
	 *	@param		{string}		name
	 *
	 *	@return		{Array}
	 */
	function childrenWith( parent, name ) {

		var found = [];

		for( var i = 0; i < parent.children.length; i++ )
			if( parent.children[i].classList.contains( name ) === true )
				found.push( parent.children[i] );

		return found;
	}

	/**
	 *	The places the row can stop at: where each slide starts, as far as the row can roll, and the end of the row where the
	 *	last slide that can start there is not the one that ends it. The distances are those between slides, which do not change
	 *	while the row rolls
	 *
	 *	@param		{Object}		set
	 *
	 *	@return		{Array}										{ at, slide } for every place: the distance from the start of the row and the number of the slide that starts there
	 */
	function stops( set ) {

		var track = set.track;
		var first = set.slides[0].getBoundingClientRect().left;
		var far = track.scrollWidth - track.clientWidth;
		var list = [];

		for( var i = 0; i < set.slides.length; i++ ) {

			var at = set.slides[i].getBoundingClientRect().left - first;

			if( at <= far + 1 )
				list.push( { at : Math.min( at, far ), slide : i } );
		}

		if( list.length > 0 && far > 0 && list[list.length - 1].at < far - 1 )
			list.push( { at : far, slide : set.slides.length - 1 } );

		return list;
	}

	/**
	 *	The place the row is at, or on its way to: the nearest one
	 *
	 *	@param		{Object}		set
	 *	@param		{Array}			list
	 *
	 *	@return		{number}
	 */
	function nearest( set, list ) {

		var best = 0;

		for( var i = 1; i < list.length; i++ )
			if( Math.abs( list[i].at - set.track.scrollLeft ) < Math.abs( list[best].at - set.track.scrollLeft ) )
				best = i;

		return best;
	}

	/**
	 *	How many places make a page: the slides in view, which is what a button rolls by
	 *
	 *	@param		{Object}		set
	 *
	 *	@return		{number}
	 */
	function page( set ) {

		if( set.slides.length < 2 )
			return 1;

		var one = set.slides[0].getBoundingClientRect();
		var pitch = set.slides[1].getBoundingClientRect().left - one.left;

		// The pitch is a slide and the gap after it, the room of the row is that and one gap less
		return pitch > 0 ? Math.max( 1, Math.round( ( set.track.clientWidth + pitch - one.width ) / pitch ) ) : 1;
	}

	/**
	 *	Roll the row to a distance. The call names no behaviour: the style sheet decides whether the roll is smooth
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		at
	 *
	 *	@return		{void}
	 */
	function roll( set, at ) {

		if( typeof set.track.scrollTo === 'function' )
			set.track.scrollTo( { left : at } );
		else
			set.track.scrollLeft = at;
	}

	/**
	 *	The label of a point: the words of the page with the number of the slide and the count of the slides put in for %d
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		number
	 *
	 *	@return		{string}
	 */
	function name( set, number ) {

		var values = [ number, set.slides.length ];

		return set.word.replace( /%d/g, function() { return String( values.shift() ) } );
	}

	/**
	 *	Make as many points as there are places, each a button that rolls the row to its place
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		count
	 *
	 *	@return		{void}
	 */
	function points( set, count ) {

		// A point that holds the focus and goes takes it to the row
		if( set.holder.contains( document.activeElement ) === true )
			set.track.focus();

		while( set.dots.length > 0 )
			set.holder.removeChild( set.dots.pop() );

		for( var i = 0; i < count; i++ ) {

			var dot = document.createElement( 'button' );

			dot.setAttribute( 'type', 'button' );
			dot.className = 'slider-point';
			dot.addEventListener( 'click', ( function( index ) {
				return function() { go( set, index ) };
			} )( i ) );
			set.holder.appendChild( dot );
			set.dots.push( dot );
		}
	}

	/**
	 *	Roll to the nth place of the row
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		index
	 *
	 *	@return		{void}
	 */
	function go( set, index ) {

		var list = stops( set );

		if( index >= 0 && index < list.length )
			roll( set, list[index].at );
	}

	/**
	 *	A button of the pair that has been clicked: one page on, or one page back. At the end of the row a loop goes to the
	 *	other end
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		direction			1 or -1
	 *
	 *	@return		{void}
	 */
	function step( set, direction ) {

		var list = stops( set );
		var here = nearest( set, list );
		var to = here + direction * page( set );

		if( set.loop === true && ( here === list.length - 1 && direction > 0 ) )
			to = 0;
		else if( set.loop === true && ( here === 0 && direction < 0 ) )
			to = list.length - 1;

		go( set, Math.max( 0, Math.min( list.length - 1, to ) ) );
	}

	/**
	 *	Set the state of both buttons, then hand on the focus. A button that is disabled does not keep the focus: it goes to the other
	 *	button where that one works, and to the row where it does not. Both buttons have their new state when the focus is handed on,
	 *	so that it never goes to a button that is about to be disabled itself
	 *
	 *	@param		{Object}		set
	 *	@param		{boolean}		back					Whether the previous button stops working
	 *	@param		{boolean}		on						Whether the next button stops working
	 *
	 *	@return		{void}
	 */
	function enable( set, back, on ) {

		var held = document.activeElement;
		var target = null;

		if( ( held === set.previous && back === true ) || ( held === set.next && on === true ) ) {

			var other = held === set.previous ? set.next : set.previous;
			var off = held === set.previous ? on : back;

			target = off === false && set.arrows === true ? other : set.track;
		}

		set.previous.disabled = back;
		set.next.disabled = on;

		if( target !== null )
			target.focus();
	}

	/**
	 *	Show what a slider has to show for where its row is: the controls, only where some slide is out of view, the point of the
	 *	slide in view marked, and the buttons that have somewhere to go
	 *
	 *	@param		{Object}		set
	 *
	 *	@return		{void}
	 */
	function update( set ) {

		// A row that has no width - in a panel that is closed, say - has nothing to measure: it is measured when its size changes
		if( set.track.clientWidth === 0 )
			return;

		var list = stops( set );
		var many = list.length > 1;
		var shown = many === true && ( set.arrows === true || set.dotted === true );

		// The controls go and the focus was in them: the row has it
		if( shown === false && set.controls.contains( document.activeElement ) === true )
			set.track.focus();

		set.controls.hidden = shown === false;

		if( many === false )
			return;

		set.previous.hidden = set.arrows === false;
		set.next.hidden = set.arrows === false;
		set.holder.hidden = set.dotted === false;

		if( set.dots.length !== list.length )
			points( set, list.length );

		var here = nearest( set, list );

		for( var i = 0; i < set.dots.length; i++ ) {

			set.dots[i].setAttribute( 'aria-label', name( set, list[i].slide + 1 ) );

			if( i === here ) {
				set.dots[i].setAttribute( 'aria-current', 'true' );
				set.dots[i].classList.add( CURRENT );
			} else {
				set.dots[i].removeAttribute( 'aria-current' );
				set.dots[i].classList.remove( CURRENT );
			}
		}

		var back = set.loop === false && here === 0;
		var on = set.loop === false && here === list.length - 1;

		enable( set, back, on );
	}

	/**
	 *	Update a slider at the next frame at most, however often the row says it has rolled
	 *
	 *	@param		{Object}		set
	 *
	 *	@return		{void}
	 */
	function schedule( set ) {

		if( typeof window.requestAnimationFrame !== 'function' ) {
			update( set );
			return;
		}

		if( set.waiting === true )
			return;

		set.waiting = true;
		window.requestAnimationFrame( function() {
			set.waiting = false;
			update( set );
		} );
	}

	/**
	 *	Take one slider over. A slider the server did not write whole - no row, no buttons, no slide - is left as it is
	 *
	 *	@param		{Element}		root
	 *
	 *	@return		{?Object}									The slider, or null where it is taken over already or is no slider
	 */
	function take( root ) {

		if( root.classList.contains( READY ) === true )
			return null;

		var tracks = childrenWith( root, 'slider-track' );
		var bars = childrenWith( root, 'slider-controls' );

		if( tracks.length !== 1 || bars.length !== 1 )
			return null;

		var previous = childrenWith( bars[0], 'slider-arrow-previous' )[0];
		var next = childrenWith( bars[0], 'slider-arrow-next' )[0];
		var holder = childrenWith( bars[0], 'slider-points' )[0];
		var slides = childrenWith( tracks[0], 'slide' );

		if( previous === undefined || next === undefined || holder === undefined || slides.length === 0 )
			return null;

		var set = {
			root : root, track : tracks[0], controls : bars[0], previous : previous, next : next, holder : holder, slides : slides, dots : [],
			arrows : root.getAttribute( 'data-slider-arrows' ) !== '0',
			dotted : root.getAttribute( 'data-slider-points' ) !== '0',
			loop : root.getAttribute( 'data-slider-loop' ) === '1',
			word : root.getAttribute( 'data-slider-point' ) || '',
			waiting : false
		};

		previous.addEventListener( 'click', function() { step( set, -1 ) } );
		next.addEventListener( 'click', function() { step( set, 1 ) } );
		set.track.addEventListener( 'scroll', function() { schedule( set ) }, { passive : true } );

		// The size of the row changes where a panel opens, a font loads or a column is resized, and no event of the window says so
		if( typeof window.ResizeObserver === 'function' )
			new window.ResizeObserver( function() { schedule( set ) } ).observe( set.track );

		root.classList.add( READY );

		return set;
	}

	/**
	 *	Take every slider of the page over. Where none stands, nothing is touched and nothing is listened to
	 *
	 *	@return		{void}
	 */
	function init() {

		var roots = document.querySelectorAll( '.slider' );
		var fresh = [];

		for( var i = 0; i < roots.length; i++ ) {

			var set = take( roots[i] );

			if( set !== null ) {
				sliders.push( set );
				fresh.push( set );
			}
		}

		if( fresh.length === 0 )
			return;

		for( var f = 0; f < fresh.length; f++ )
			update( fresh[f] );

		// A window that changes its width changes how many slides are in view, and with it the places the row stops at
		if( listening === false ) {
			listening = true;
			window.addEventListener( 'resize', function() {
				for( var s = 0; s < sliders.length; s++ )
					schedule( sliders[s] );
			}, { passive : true } );
		}
	}

	Nino.events.bindCallback( 'ready', init );

} )();

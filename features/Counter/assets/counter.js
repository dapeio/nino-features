/**
 *	Nino - Counter
 *	counter.js		Counts the numbers of the page up once, when they come into
 *				view. It needs Nino.js, which every site loads
 *				(Nino.events.bindCallback() starts it), and no build step: the
 *				manifest's assets bundle it into the project's own
 *				/.cache/script.js, behind the kernel's scripts.
 *
 *				The server has written the final value already, in the words
 *				of the page, and the signs it used stand on the counter
 *				(data-counter-decimal, data-counter-thousands): so a page where
 *				this file never runs shows the final value, and the figures in
 *				the middle of the count are written with the very signs the end
 *				is. The count is the number only: the text before and after it,
 *				the label and the copy a screen reader hears are never touched,
 *				and when the count is done the number gets back the exact text
 *				the server wrote, not one this file worked out.
 *
 *				A counter that carries counter-is-ready is taken over already
 *				and is left alone, so a second run of this file counts nothing
 *				twice. A page with no counter is not touched. A visitor who
 *				asked for less motion sees the final value and nothing counts.
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
'use strict';

( function() {

	var READY = 'counter-is-ready';

	/*	How long a count takes, in milliseconds. Regular is the second and a half the counter of Nino 1 took, and about as long
		as the eye needs to follow a figure up to its end; short is half of that, which still reads as a count where a counter
		sits among many; long is the longest a visitor waits for a figure before the page feels slow. Every count is linear:
		the digits at the right move at a steady pace, and none of them is hurried at the end	*/
	var DURATIONS = { short : 800, regular : 1600, long : 2800 };

	/**
	 *	Whether the visitor asked for less motion
	 *
	 *	@return		{boolean}
	 */
	function reducedMotion() {
		return typeof window.matchMedia === 'function' && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches === true;
	}

	/**
	 *	Call back once the element has been in view; at once where the browser has no IntersectionObserver. Half of it is in view
	 *	when the count starts, so that a number at the edge of the window is not counted before anybody can see it
	 *
	 *	@param		{Element}		el
	 *	@param		{Function}	callback
	 *
	 *	@return		{void}
	 */
	function whenVisible( el, callback ) {

		if( typeof window.IntersectionObserver !== 'function' ) {
			callback();
			return;
		}

		var observer = new window.IntersectionObserver( function( entries ) {

			for( var i = 0; i < entries.length; i++ )
				if( entries[i].isIntersecting === true ) {
					observer.disconnect();
					callback();
					return;
				}
		}, { threshold : 0.5 } );

		observer.observe( el );
	}

	/**
	 *	The milliseconds of the page's clock
	 *
	 *	@return		{number}
	 */
	function clock() {
		return typeof window.performance === 'object' && window.performance !== null && typeof window.performance.now === 'function' ? window.performance.now() : Date.now();
	}

	/**
	 *	A number written the way the server wrote its final value: the whole part in groups of three, the digits after the point
	 *	as many as the call has
	 *
	 *	@param		{number}		value
	 *	@param		{Object}		counter			{ decimals, decimal, thousands }
	 *
	 *	@return		{string}
	 */
	function write( value, counter ) {

		var parts = Math.abs( value ).toFixed( counter.decimals ).split( '.' );
		var groups = [];

		for( var end = parts[0].length; end > 0; end -= 3 )
			groups.unshift( parts[0].substring( Math.max( 0, end - 3 ), end ) );

		// A figure that rounds to nothing has no sign
		var sign = value < 0 && /[1-9]/.test( parts.join( '' ) ) === true ? '-' : '';

		return sign + groups.join( counter.thousands ) + ( parts.length > 1 ? counter.decimal + parts[1] : '' );
	}

	/**
	 *	What the script needs of one counter, or null where the server did not write it whole: no number to write into, or
	 *	no number to count to
	 *
	 *	@param		{Element}		root
	 *
	 *	@return		{Object|null}
	 */
	function take( root ) {

		var number = root.querySelector( '.counter-number' );
		var to = root.getAttribute( 'data-counter-to' ) || '';

		if( number === null || /^-?\d+(\.\d+)?$/.test( to ) === false )
			return null;

		var point = to.indexOf( '.' );
		var duration = DURATIONS[root.getAttribute( 'data-counter-duration' )];

		return {
			root		: root,
			number	: number,
			target	: parseFloat( to ),
			// The final value is what the server wrote: it is the text the count ends on
			written	: number.textContent,
			decimals	: point === -1 ? 0 : to.length - point - 1,
			decimal		: root.getAttribute( 'data-counter-decimal' ) || '.',
			thousands	: root.getAttribute( 'data-counter-thousands' ) || '',
			duration	: typeof duration === 'number' ? duration : DURATIONS.regular,
			started		: false
		};
	}

	/**
	 *	Count one number from nothing to its final value, a frame at a time, and end on the text the server wrote
	 *
	 *	@param		{Object}		counter
	 *
	 *	@return		{void}
	 */
	function count( counter ) {

		// An observer that tells twice (a batch with two records of the same counter) starts one count
		if( counter.started === true )
			return;

		counter.started = true;

		if( typeof window.requestAnimationFrame !== 'function' ) {
			finish( counter );
			return;
		}

		var begin = null;

		function frame( now ) {

			// A count that print ended is over
			if( counter.finished === true )
				return;

			begin = begin === null ? now : begin;

			var done = Math.min( ( now - begin ) / counter.duration, 1 );

			if( done >= 1 ) {
				finish( counter );
				return;
			}

			counter.number.textContent = write( counter.target * done, counter );
			window.requestAnimationFrame( frame );
		}

		window.requestAnimationFrame( function( now ) {
			frame( typeof now === 'number' ? now : clock() );
		} );
	}

	/**
	 *	The number as the server wrote it, released from the width it was given for the count
	 *
	 *	@param		{Object}		counter
	 *
	 *	@return		{void}
	 */
	function finish( counter ) {
		counter.finished = true;
		counter.number.textContent = counter.written;
		counter.number.style.minWidth = '';
	}

	/**
	 *	Take every counter of the page over: the number starts at nothing, as wide as its final value so that nothing around
	 *	it moves, and counts when it comes into view. Where no counter stands, nothing is touched
	 *
	 *	@return		{void}
	 */
	function init() {

		var roots = document.querySelectorAll( '.counter' );
		var fresh = [];

		for( var i = 0; i < roots.length; i++ ) {

			if( roots[i].classList.contains( READY ) === true )
				continue;

			var counter = take( roots[i] );

			if( counter === null )
				continue;

			roots[i].classList.add( READY );
			fresh.push( counter );
		}

		// Less motion: the final value stands there already and nothing counts
		if( reducedMotion() === true )
			return;

		for( var f = 0; f < fresh.length; f++ ) {

			var width = typeof fresh[f].number.getBoundingClientRect === 'function' ? fresh[f].number.getBoundingClientRect().width : 0;

			// The final value is the widest the number gets (the groups and the sign of the end are all there), and a number that is not drawn - in a closed field - has no width to hold
			if( width > 0 )
				fresh[f].number.style.minWidth = width + 'px';

			fresh[f].number.textContent = write( 0, fresh[f] );
			whenVisible( fresh[f].root, count.bind( null, fresh[f] ) );
		}

		// A page that is printed or saved as a PDF has the final values, also where the count has not begun or is under way, and nothing counts after that
		window.addEventListener( 'beforeprint', function() {
			for( var p = 0; p < fresh.length; p++ ) {
				fresh[p].started = true;
				finish( fresh[p] );
			}
		} );
	}

	Nino.events.bindCallback( 'ready', init );

} )();

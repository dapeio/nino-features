/**
 *	Nino - Reveal
 *	reveal.js		Marks the images, columns and section titles below the first screen, so that reveal.css moves them in.
 *					It only sets classes, and only on what it already watches: a page where it fails shows everything.
 */
'use strict';

( function() {

	// Columns first: what stands in a column that moves is not marked a second time
	var KINDS = [ [ 'reveal-column', '.section-col' ], [ 'reveal-image', 'figure.image' ], [ 'reveal-title', '.section-title' ] ];
	// The ticker copies its children (ticker.js), and a copy of a marked element would carry the mark with no observer: it stays out
	var SKIP = '.header-wrap, .footer-wrap, .section-wrap--look-window, .ticker';

	function init() {

		var style = getComputedStyle( document.documentElement ), observer, found = [], moved = [];
		var value = function( name ) { return style.getPropertyValue( '--page-' + name ).trim() };
		var fold = function() {
			var to = document.getElementById( decodeURIComponent( location.hash.slice( 1 ) ) );
			return window.scrollY + window.innerHeight + ( to === null ? 0 : Math.max( 0, to.getBoundingClientRect().top ) );
		};
		var show = function( el, now ) {
			observer.unobserve( el );
			el.classList.add( 'reveal-in' );
			if( now === true )
				el.classList.add( 'reveal-now' );
		};
		// A jump, the way back and a print show what lies above the limit at once
		var flush = function( limit ) {
			[].filter.call( document.querySelectorAll( '.reveal-item:not(.reveal-in)' ), function( el ) { return el.getBoundingClientRect().top + window.scrollY < limit } ).forEach( function( el ) { show( el, true ) } );
		};

		if( typeof IntersectionObserver !== 'function' || matchMedia( '(prefers-reduced-motion: reduce)' ).matches || parseFloat( value( 'motion' ) ) === 0 || document.documentElement.hasAttribute( 'data-nino-preview' ) )
			return;

		observer = new IntersectionObserver( function( entries ) {
			entries.forEach( function( entry ) { if( entry.isIntersecting === true ) show( entry.target ) } );
		} );

		// All reads come before the first write: measured on 132 elements, 78-161 ms read and write by turns, 2-11 ms apart
		var limit = fold();
		KINDS.forEach( function( kind ) {
			var word = value( kind[0] );
			if( word === '' || word === 'none' )
				return;
			document.querySelectorAll( kind[1] ).forEach( function( el ) {
				var step, cols;
				if( el.closest( SKIP ) !== null )
					return;
				if( kind[1] === '.section-col' ) {
					cols = [].filter.call( el.parentNode.children, function( c ) { return c.classList.contains( 'section-col' ) } );
					if( cols.length < 2 )
						return;
					moved.push( el );
					step = String( cols.indexOf( el ) );
				}
				else if( moved.some( function( col ) { return col.contains( el ) } ) )
					return;
				if( el.getBoundingClientRect().top + window.scrollY >= limit )
					found.push( [ el, kind[0], step ] );
			} );
		} );

		found.forEach( function( one ) { observer.observe( one[0] ) } );

		// A failure while marking takes the marks back
		try {
			found.forEach( function( one ) {
				if( one[2] !== undefined )
					one[0].style.setProperty( '--reveal-step', one[2] );
				one[0].classList.add( 'reveal-item', one[1] );
			} );
		}
		catch( e ) {
			observer.disconnect();
			found.forEach( function( one ) { one[0].classList.remove( 'reveal-item', one[1] ) } );
			return;
		}

		window.addEventListener( 'hashchange', function() { flush( fold() ) } );
		window.addEventListener( 'pageshow', function( e ) { if( e.persisted === true ) flush( fold() ) } );
		window.addEventListener( 'beforeprint', function() { flush( Infinity ) } );
		window.addEventListener( 'focusin', function( e ) {
			var item = e.target.closest ? e.target.closest( '.reveal-item' ) : null;
			if( item !== null )
				show( item, true );
		} );
	}

	Nino.events.bindCallback( 'ready', init );

} )();

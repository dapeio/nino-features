/**
 *	Nino - Reveal: marks what reveal.css moves in, classes only, on what it watches
 */
'use strict';

( function() {

	// Columns first: what stands in a moved column is not marked a second time
	var KINDS = [ [ 'reveal-column', '.section-col' ], [ 'reveal-image', 'figure.image' ], [ 'reveal-title', '.section-title' ] ];
	// The ticker copies its children: a copy of a mark has no observer
	var SKIP = '.header-wrap, .footer-wrap, .section-wrap--look-window, .ticker';
	var KEY = 'nino-reveal';

	function init() {

		var root = document.documentElement, style = getComputedStyle( root ), preview = root.getAttribute( 'data-nino-preview' ), io, found = [], moved = [], play = false;
		var value = function( name ) { return style.getPropertyValue( '--page-' + name ).trim() };
		var fold = function() {
			var to = document.getElementById( decodeURIComponent( location.hash.slice( 1 ) ) );
			return window.scrollY + window.innerHeight + ( to === null ? 0 : Math.max( 0, to.getBoundingClientRect().top ) );
		};
		var show = function( el, now ) {
			io.unobserve( el );
			el.classList.add( 'reveal-in' );
			if( now )
				el.classList.add( 'reveal-now' );
		};
		var flush = function( limit ) {
			[].filter.call( document.querySelectorAll( '.reveal-item:not(.reveal-in)' ), function( el ) { return el.getBoundingClientRect().top + window.scrollY < limit } ).forEach( function( el ) { show( el, true ) } );
		};

		// The lab loads the preview at each change: other values than the last load play once
		if( preview === 'loose' )
			try {
				var last = sessionStorage.getItem( KEY ), sign = [ 'image', 'column', 'title', 'pace', 'stagger' ].map( function( name ) { return value( 'reveal-' + name ) } ).join( '|' );
				sessionStorage.setItem( KEY, sign );
				play = last !== null && last !== sign;
			}
			catch( e ) {}

		if( typeof IntersectionObserver !== 'function' || matchMedia( '(prefers-reduced-motion: reduce)' ).matches || parseFloat( value( 'motion' ) ) === 0 || ( preview !== null && play === false ) )
			return;

		io = new IntersectionObserver( function( entries ) {
			entries.forEach( function( entry ) { if( entry.isIntersecting === true ) show( entry.target ) } );
		} );

		// Reads before writes: 132 elements took 78-161 ms by turns, 2-11 ms apart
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
				var rect = el.getBoundingClientRect();
				if( play ? rect.bottom > 0 && rect.top < window.innerHeight : rect.top + window.scrollY >= limit )
					found.push( [ el, kind[0], step ] );
			} );
		} );

		found.forEach( function( it ) { io.observe( it[0] ) } );

		// A failure takes the marks back
		try {
			found.forEach( function( it ) {
				if( it[2] !== undefined )
					it[0].style.setProperty( '--reveal-step', it[2] );
				it[0].classList.add( 'reveal-item', it[1] );
				if( play )
					show( it[0] );
			} );
		}
		catch( e ) {
			io.disconnect();
			found.forEach( function( it ) { it[0].classList.remove( 'reveal-item', it[1] ) } );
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

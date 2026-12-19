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

		var root = document.documentElement, style = getComputedStyle( root ), preview = root.getAttribute( 'data-nino-preview' );
		var value = function( name ) { return style.getPropertyValue( '--page-' + name ).trim() };
		var play = false, last, sign;

		// The lab loads the preview at each change: other values than the last load play once
		if( preview === 'loose' )
			try {
				last = sessionStorage.getItem( KEY );
				sign = [ 'image', 'column', 'title', 'pace', 'stagger', 'preload' ].map( function( name ) { return value( 'reveal-' + name ) } ).join( '|' );
				sessionStorage.setItem( KEY, sign );
				play = last !== null && last !== sign;
			}
			catch( e ) {}

		// The button comes after the measures of the movement: a read after its write would lay the page out twice
		movement( root, value, preview, play );
		if( value( 'reveal-top' ) === 'button' )
			toTop( value );
		[].forEach.call( document.querySelectorAll( '.reveal-next' ), function( arrow ) { toNext( arrow, preview !== null, value ) } );
		var word = value( 'reveal-preload' );
		if( [ '', 'none' ].indexOf( word ) === -1 && ( preview === null || play ) ) {
			veil( root, play && calm( value ) === false );
			if( word === 'pulse' && calm( value ) === false )
				logo( root );
		}
	}

	// pulse: the logo of the head that fits the scheme is the image of a layer of the veil; with none it stays bare
	function logo( root ) {

		var scheme = getComputedStyle( root ).colorScheme, dark = /dark/.test( scheme ) && ( !/light/.test( scheme ) || matchMedia( '(prefers-color-scheme: dark)' ).matches );
		var img = document.querySelector( 'a.header-logo img.header-logo-'+ ( dark ? 'dark' : 'light' ) ) || document.querySelector( 'a.header-logo img' ), src = img && ( img.currentSrc || img.src );

		if( src )
			root.style.setProperty( '--reveal-logo', 'url("'+ src.replace( /["\\]/g, '\\$&' ) +'")' );
	}

	function calm( value ) {

		return matchMedia( '(prefers-reduced-motion: reduce)' ).matches || parseFloat( value( 'motion' ) ) === 0;
	}

	// The stylesheet draws the veil from the first frame and ends it by itself; the load ends it sooner, and a changed value in the lab plays it once
	function veil( root, play ) {

		var end = function() { root.classList.add( 'reveal-loaded' ) };

		if( play )
			root.classList.add( 'reveal-play' );
		if( document.readyState === 'complete' )
			end();
		else
			window.addEventListener( 'load', end );
	}

	// Drawn hidden, for the renderer does not know the next section: it gets its target here. With none it stays hidden, but not in a preview, where the editor has to find it
	function toNext( arrow, preview, value ) {

		var next = arrow.closest( '.section-wrap' );

		do
			next = next === null ? null : next.nextElementSibling;
		while( next !== null && next.classList.contains( 'section-wrap' ) === false );

		if( next === null && preview === false )
			return;

		if( next !== null ) {
			arrow.setAttribute( 'href', '#'+ next.id );
			// No id, no address: the click rolls there, smoothly unless the visitor asked for less motion
			if( !next.id )
				arrow.addEventListener( 'click', function( e ) {
					e.preventDefault();
					next.scrollIntoView( { behavior: calm( value ) ? 'instant' : 'smooth' } );
				} );
		}
		arrow.hidden = false;
	}

	// A button below the first screen, in a preview too (nothing moves until it is clicked); with no published word it would have no name, so there is none
	function toTop( value ) {

		var label = Nino.content.getText( '/feature/reveal/top/label' ), button = document.createElement( 'button' ), main = document.getElementById( 'nino-main' ) || document.body;
		var sync = function() { var off = window.scrollY <= window.innerHeight; if( button.hidden !== off ) button.hidden = off };

		if( label === '' )
			return;

		button.type = 'button';
		button.className = 'reveal-top';
		button.hidden = true;
		button.title = label;
		button.setAttribute( 'aria-label', label );
		// The attributes are the style of the chevron, so that no selector of the stylesheet reaches into it
		button.innerHTML = '<svg viewBox="0 0 24 24" width="100%" height="100%" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 15 6-6 6 6"/></svg>';
		button.addEventListener( 'click', function() {
			// The focus goes first, for the button is gone when a smooth scroll ends; the body stands in for a template that has no #nino-main
			main.setAttribute( 'tabindex', '-1' );
			main.focus( { preventScroll: true } );
			window.scrollTo( { top: 0, behavior: calm( value ) ? 'instant' : 'smooth' } );
		} );
		document.body.appendChild( button );
		window.addEventListener( 'scroll', sync, { passive: true } );
		sync();
	}

	function movement( root, value, preview, play ) {

		var io, found = [], moved = [];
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

		if( typeof IntersectionObserver !== 'function' || calm( value ) || ( preview !== null && play === false ) )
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

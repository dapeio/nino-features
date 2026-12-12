/**
 *	Nino - Tabs
 *	tabs.js		Takes the sets of tabs the server wrote over: the labels of the
 *				bar become the tabs of a tab list, the fields become its panels,
 *				and one field shows at a time. It needs Nino.js, which every
 *				site loads (Nino.events.bindCallback() starts it), and no build
 *				step: the manifest's assets bundle it into the project's own
 *				/.cache/script.js, behind the kernel's scripts.
 *
 *				The bar and the fields are the server's: every label is a link
 *				to the id of its field, so a page where this file never runs is
 *				a list of links above fields that stand one under the other,
 *				each under its title. What this file adds is the roles, the
 *				state of the labels (aria-selected, a tabindex that travels with
 *				the choice), the keys of a tab list (left and right with a wrap
 *				at both ends, Home, End; the focus follows, so the field changes
 *				with it) and the address: the id of a field in it opens that
 *				field and rolls to it, whether the page is opened on it or the
 *				address changes later.
 *
 *				A set that carries tabs-is-ready is taken over already and is
 *				left alone, so a second run of this file changes nothing. A page
 *				with no set is not touched. Nothing here moves: the fields do
 *				not fade, and the bar rolls smoothly only where the visitor has
 *				not asked for less motion (the part.css says so).
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
'use strict';

( function() {

	var READY		= 'tabs-is-ready';
	var SELECTED	= 'tabs-tab-is-selected';

	// Every set this file has taken over: { bar, tabs, panels, titles }
	var sets = [];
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
	 *	Roll the bar sideways until a label is in it. Only the bar moves: scrollIntoView() would roll the page as well,
	 *	and a label that is chosen by a click is in view already
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		index
	 *
	 *	@return		{void}
	 */
	function reveal( set, index ) {

		var bar = set.bar;
		var tab = set.tabs[index];

		if( typeof bar.getBoundingClientRect !== 'function' || bar.scrollWidth <= bar.clientWidth )
			return;

		var room = bar.getBoundingClientRect();
		var at = tab.getBoundingClientRect();

		if( at.left < room.left )
			bar.scrollLeft -= room.left - at.left;
		else if( at.right > room.right )
			bar.scrollLeft += at.right - room.right;
	}

	/**
	 *	Show one field of a set and mark its label
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		index
	 *	@param		{boolean}		focus			Whether the label takes the focus
	 *
	 *	@return		{void}
	 */
	function select( set, index, focus ) {

		for( var i = 0; i < set.tabs.length; i++ ) {

			var on = i === index;

			set.tabs[i].setAttribute( 'aria-selected', on === true ? 'true' : 'false' );
			set.tabs[i].setAttribute( 'tabindex', on === true ? '0' : '-1' );

			if( on === true )
				set.tabs[i].classList.add( SELECTED );
			else
				set.tabs[i].classList.remove( SELECTED );

			set.panels[i].hidden = on === false;
		}

		// The focus comes first and does not roll: a focus() after the roll of the bar has begun stops that smooth roll
		// half way and leaves the chosen label cut off at the edge (measured in Chromium, 1280 and 375 px)
		if( focus === true )
			set.tabs[index].focus( { preventScroll: true } );

		reveal( set, index );
	}

	/**
	 *	Open what an id names: the field with that id, or the field that holds the element, and every field around that one
	 *	where sets stand in the fields of other sets. A field that was hidden cannot be rolled to by the browser, which is
	 *	why the roll is done here once it shows
	 *
	 *	@param		{string}		id
	 *
	 *	@return		{boolean}										Whether the id named a field or something in one
	 */
	function open( id ) {

		var target = id === '' ? null : document.getElementById( id );
		var opened = false;

		if( target === null )
			return false;

		for( var s = 0; s < sets.length; s++ )
			for( var p = 0; p < sets[s].panels.length; p++ )
				if( sets[s].panels[p] === target || sets[s].panels[p].contains( target ) === true ) {
					select( sets[s], p, false );
					opened = true;
				}

		if( opened === true && typeof target.scrollIntoView === 'function' )
			target.scrollIntoView();

		return opened;
	}

	/**
	 *	The id the address names, undecoded as the browser keeps it for getElementById()
	 *
	 *	@return		{string}
	 */
	function hash() {

		var raw = location.hash.slice( 1 );

		try {
			return decodeURIComponent( raw );
		} catch( e ) {
			return raw;
		}
	}

	/**
	 *	Take one set over. A set whose labels do not each name a field of it is left as the server wrote it
	 *
	 *	@param		{Element}		root
	 *
	 *	@return		{?Object}									The set, or null where it is taken over already or is no set
	 */
	function take( root ) {

		if( root.classList.contains( READY ) === true )
			return null;

		var bars = childrenWith( root, 'tabs-bar' );
		var holders = childrenWith( root, 'tabs-panels' );

		if( bars.length !== 1 || holders.length !== 1 )
			return null;

		var set = { bar : bars[0], tabs : childrenWith( bars[0], 'tabs-tab' ), panels : [], titles : [] };

		if( set.tabs.length === 0 )
			return null;

		for( var i = 0; i < set.tabs.length; i++ ) {

			var link = set.tabs[i].getAttribute( 'href' );
			var panel = typeof link === 'string' && link.charAt( 0 ) === '#' ? document.getElementById( link.slice( 1 ) ) : null;

			if( panel === null || panel.parentNode !== holders[0] )
				return null;

			set.panels.push( panel );
		}

		set.bar.setAttribute( 'role', 'tablist' );

		for( var t = 0; t < set.tabs.length; t++ ) {

			set.tabs[t].setAttribute( 'role', 'tab' );
			set.tabs[t].setAttribute( 'aria-controls', set.panels[t].id );
			set.panels[t].setAttribute( 'role', 'tabpanel' );

			// The title of a field is the name of its label: for the eye it is hidden, for a reader it would say the name twice
			var titles = childrenWith( set.panels[t], 'tab-title' );

			if( titles.length > 0 )
				titles[0].setAttribute( 'aria-hidden', 'true' );

			listen( set, t );
		}

		root.classList.add( READY );

		return set;
	}

	/**
	 *	A choice of the visitor: the field shows and the address names it, so that a link to that field opens it whatever was chosen since, and a reload
	 *	comes back to it. replaceState() puts the id in the address without a roll and without an entry of its own in the history
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		index
	 *	@param		{boolean}		focus			Whether the label takes the focus
	 *
	 *	@return		{void}
	 */
	function choose( set, index, focus ) {

		select( set, index, focus );

		try {
			history.replaceState( null, '', '#'+ set.panels[index].id );
		} catch( e ) {
			// A page that may not change its address keeps the one it has
		}
	}

	/**
	 *	The click and the keys of one label
	 *
	 *	@param		{Object}		set
	 *	@param		{number}		index
	 *
	 *	@return		{void}
	 */
	function listen( set, index ) {

		set.tabs[index].addEventListener( 'click', function( event ) {

			// The browser would roll to the field, which is shown already: the address takes the id without a roll, and the labels stay where they are
			event.preventDefault();
			choose( set, index, false );
		} );

		set.tabs[index].addEventListener( 'keydown', function( event ) {

			var count = set.tabs.length;
			var to = -1;

			if( event.key === 'ArrowRight' )
				to = ( index + 1 ) % count;
			else if( event.key === 'ArrowLeft' )
				to = ( index - 1 + count ) % count;
			else if( event.key === 'Home' )
				to = 0;
			else if( event.key === 'End' )
				to = count - 1;

			if( to < 0 )
				return;

			event.preventDefault();
			choose( set, to, true );
		} );
	}

	/**
	 *	Take every set of the page over and open the field the address names. Where no set stands, nothing is touched and
	 *	nothing is listened to
	 *
	 *	@return		{void}
	 */
	function init() {

		var roots = document.querySelectorAll( '.tabs' );
		var fresh = [];

		for( var i = 0; i < roots.length; i++ ) {

			var set = take( roots[i] );

			if( set !== null ) {
				sets.push( set );
				fresh.push( set );
			}
		}

		if( fresh.length === 0 )
			return;

		// The first field is shown, unless the address names another one; the order is that of the page, so a set inside a field is taken after the field
		for( var f = 0; f < fresh.length; f++ )
			select( fresh[f], 0, false );

		open( hash() );

		if( listening === false ) {
			listening = true;
			window.addEventListener( 'hashchange', function() { open( hash() ) } );
		}
	}

	Nino.events.bindCallback( 'ready', init );

} )();

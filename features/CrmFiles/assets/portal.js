/**
 *	Crm - Files in the portal
 *	portal.js		The script of the files for the portal, in the bundle /.cache/crm-portal.js. The page where a customer sends files works without it; with it the drop zone says that a file hangs over it (the class crm-upload--over on the
 *							form of Files). The tab of the preview works without it as well - a title and a version are links to the page -; with it the player of a title or version is read from the fragment of the portal and put in its place
 *							(the page keeps its place), the address says the file and a link that cannot be followed this way is followed as a link.
 */
( function() {

	'use strict';

	// The drop zone of the upload says that a file hangs over it: the events of the children of the form come in pairs, so what is counted is how deep the pointer is
	document.querySelectorAll( '.files-upload.crm-upload' ).forEach( function( form ) {
		let depth = 0;
		form.addEventListener( 'dragenter', function() {
			depth++;
			form.classList.add( 'crm-upload--over' );
		} );
		form.addEventListener( 'dragleave', function() {
			depth = Math.max( 0, depth - 1 );
			if( depth === 0 )
				form.classList.remove( 'crm-upload--over' );
		} );
		form.addEventListener( 'drop', function() {
			depth = 0;
			form.classList.remove( 'crm-upload--over' );
		} );
	} );

	// The player beside the titles: a click on a title or a version asks the portal for the pane of that file and swaps it in; any failure is the link
	document.querySelectorAll( '.crm-fp[data-fp-fragment]' ).forEach( function( box ) {
		const pane = box.querySelector( '.crm-fp__pane' );
		let asking = 0;

		if( pane === null )
			return;

		box.addEventListener( 'click', function( event ) {

			const link = event.target instanceof Element ? event.target.closest( 'a[data-fp-file]' ) : null;

			if( link === null || event.defaultPrevented === true || event.button !== 0 || event.metaKey === true || event.ctrlKey === true || event.shiftKey === true || event.altKey === true )
				return;

			event.preventDefault();

			const file = link.getAttribute( 'data-fp-file' ) || '';
			const query = new URLSearchParams( { key: 'files-player', project: box.getAttribute( 'data-fp-project' ) || '', file: file } );
			const mine = ++asking;

			fetch( ( box.getAttribute( 'data-fp-fragment' ) || '' ) + '?' + query.toString(), { credentials: 'same-origin', headers: { Accept: 'text/html' } } )
				.then( function( answer ) {
					return answer.ok === true ? answer.text() : Promise.reject( new Error( 'status' ) );
				} )
				.then( function( html ) {

					// The answer of an older click is no answer to the last one
					if( mine !== asking )
						return;

					pane.querySelectorAll( 'audio, video' ).forEach( function( media ) {
						media.pause();
					} );
					pane.innerHTML = html;

					// A title is the open one when it was clicked; a version of the open title leaves the titles as they are
					if( link.classList.contains( 'crm-fp__title' ) === true )
						box.querySelectorAll( '.crm-fp__title' ).forEach( function( title ) {
							if( title === link )
								title.setAttribute( 'aria-current', 'true' );
							else
								title.removeAttribute( 'aria-current' );
						} );

					window.history.replaceState( null, '', link.href );
				} )
				.catch( function() {
					window.location.href = link.href;
				} );
		} );
	} );
}() );

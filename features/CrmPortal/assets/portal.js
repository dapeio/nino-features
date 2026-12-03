/**
 *	Crm - Portal
 *	portal.js		The script of the portal, the bundle /.cache/crm-portal.js, linked by the frame of the portal alone. It adds nothing a page needs: every page works without it. With it the address loses the message a form
 *							said once, the field of Meine Daten that the server refused gets the focus, the message of the owner is put away by posting its form in the background, and the red button of the bar opens the
 *							dialog of the report of a problem as a window, with the focus in its field and back on the button when it closes. No markup is made here, and nothing is sent but the form of a message (a post to the
 *							same site).
 */
( function() {

	'use strict';

	const dc = document;

	// A message the address carries is shown once: the page has it, the address loses it
	function forgetState() {
		const params = new URLSearchParams( location.search );
		if( params.has( 'state' ) === false && params.has( 'consent' ) === false && params.has( 'language' ) === false )
			return;
		[ 'state', 'field', 'why', 'consent', 'language' ].forEach( function( name ) { params.delete( name ); } );
		const query = params.toString();
		history.replaceState( history.state, '', location.pathname + ( query === '' ? '' : '?' + query ) + location.hash );
	}

	// A field the server refused is where the person goes on: the form of Meine Daten marks it, and the focus is put there
	function focusRefused() {
		const field = dc.querySelector( '.crm-data__form [aria-invalid="true"]' );
		if( field !== null )
			field.focus();
	}


	// The form on the card of a message: posted in the background, and the card goes once the server has answered; where the post fails (the answer is no page, or it
	// says the token ran out) the card stays and the button is free again. A form that posts to another site is left to the browser
	function watchMessages() {
		dc.querySelectorAll( 'form.crm-message__dismiss' ).forEach( function( form ) {
			form.addEventListener( 'submit', function( event ) {
				let own = false;
				try { own = new URL( form.action, location.href ).origin === location.origin; } catch( e ) { own = false; }
				if( own === false || typeof fetch !== 'function' )
					return;
				event.preventDefault();
				const card = form.closest( '.crm-message' );
				const button = form.querySelector( 'button' );
				const body = new URLSearchParams();
				form.querySelectorAll( 'input[name]' ).forEach( function( input ) { body.append( input.getAttribute( 'name' ), input.value ); } );
				if( button !== null )
					button.disabled = true;
				const failed = function() {
					if( button !== null )
						button.disabled = false;
				};
				fetch( form.action, { method : 'POST', body : body, credentials : 'same-origin' } ).then( function( response ) {
					let refused = true;
					try {
						const answer = new URL( response.url, location.href );
						refused = answer.origin !== location.origin || answer.searchParams.get( 'state' ) === 'expired';
					} catch( e ) { refused = true; }
					if( response.ok !== true || refused === true ) {
						failed();
						return;
					}
					if( card !== null )
						card.remove();
					const title = dc.querySelector( '.crm-head__title' );
					if( title !== null ) {
						title.setAttribute( 'tabindex', '-1' );
						title.focus( { preventScroll: true } );
					}
				} ).catch( failed );
			} );
		} );
	}


	// The report of a problem (Portal\Problem): the red button in the bar is a link to the dialog on the page; with this script it opens the window of the form (the dialog, closed in the markup) instead. The
	// focus goes to the field when the window opens and back to the button when it closes (Abbrechen closes it by the form's own method, Escape by the browser, a click on the ground by the script); the form posts
	// the plain way, so that the answer is the page with ?state=problem-sent. A page without the dialog leaves the link as it is
	function watchProblem() {
		const dialog = dc.querySelector( 'dialog[data-crm-problem-dialog]' );
		const buttons = dc.querySelectorAll( 'a[data-crm-problem]' );
		if( dialog === null || buttons.length === 0 || typeof dialog.showModal !== 'function' )
			return;
		const field = dialog.querySelector( '[data-problem-text]' );
		let opener = null;
		buttons.forEach( function( button ) {
			button.setAttribute( 'aria-haspopup', 'dialog' );
			button.addEventListener( 'click', function( event ) {
				if( event.defaultPrevented === true || event.button > 0 || event.metaKey === true || event.ctrlKey === true || event.shiftKey === true || event.altKey === true )
					return;
				event.preventDefault();
				opener = button;
				if( dialog.open === false )
					dialog.showModal();
				if( field !== null )
					field.focus();
			} );
		} );
		dialog.addEventListener( 'close', function() {
			if( opener !== null )
				opener.focus();
			opener = null;
		} );
		dialog.addEventListener( 'click', function( event ) {
			if( event.target === dialog )
				dialog.close();
		} );
	}


	function init() {
		focusRefused();
		watchMessages();
		watchProblem();
		forgetState();
	}

	if( dc.readyState === 'loading' )
		dc.addEventListener( 'DOMContentLoaded', init );
	else
		init();

} )();

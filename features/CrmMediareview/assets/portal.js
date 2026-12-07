/**
 *	Crm - Mediareview in the portal
 *	portal.js		The script of the player of the portal, in the bundle /.cache/crm-portal.js. What stands under the player works without it: the time of a comment is a link to the file at that second, the form is a post that loads the page
 *							once more, the button of the approval is a link to the page with the dialog open. With it a click on the time of a comment takes the player there and plays from it, the field of the time says where the player is while a comment is
 *							written (the switch beside it turns that off, and a time typed turns it off as well), a button on a comment prepares the answer to it, the dialog of the approval is the modal one of the browser, and the form is sent without leaving the
 *							page, so that the player plays on: the thread and the sentence come from the page the post is answered with, and the token of the form is the one that page holds.
 *
 *							CRM files puts the player of a file in its place with innerHTML where a title or a version is chosen, so nothing is bound to an element: every event is taken at the document and looked up from its target. Every word the script
 *							shows comes with the page, in a data attribute of the form; every value that comes from the page is set as text.
 */
( function() {

	'use strict';

	/**
	 *	A position of the player the way the field of the time is written: m:ss, and the tenth of a second after a point where there is one - the data holds one decimal
	 *
	 *	@param		{number}	value						Seconds
	 *
	 *	@return		{string}									'0:00' for anything that is no time
	 */
	const position = function( value ) {

		const tenths = Number.isFinite( value ) === true ? Math.floor( Math.max( 0, value ) * 10 ) : 0;
		const whole = Math.floor( tenths / 10 );

		return Math.floor( whole / 60 ) + ':' + String( whole % 60 ).padStart( 2, '0' ) + ( tenths % 10 === 0 ? '' : '.' + ( tenths % 10 ) );
	};

	/**
	 *	Take the player to a second and play from there; a browser that does not play without a gesture has moved all the same
	 *
	 *	@param		{Element}	media
	 *	@param		{number}	at							Seconds
	 *
	 *	@return		{boolean}									Whether the player was moved
	 */
	const seek = function( media, at ) {

		if( Number.isFinite( at ) === false || at < 0 )
			return false;

		media.currentTime = at;
		play( media );

		return true;
	};

	/**
	 *	@param		{Element}	media
	 *
	 *	@return		{void}
	 */
	const play = function( media ) {

		const played = typeof media.play === 'function' ? media.play() : null;

		if( played !== null && played !== undefined && typeof played.catch === 'function' )
			played.catch( function() {} );
	};

	/**
	 *	The audio or video element of the player a node belongs to: the nearest piece of the page that holds one
	 *
	 *	@param		{Element}	node
	 *
	 *	@return		{Element|null}
	 */
	const mediaOf = function( node ) {

		for( let up = node.parentNode; up !== null && up !== undefined; up = up.parentNode ) {

			const found = typeof up.querySelector === 'function' ? up.querySelector( '[data-mr-media]' ) : null;

			if( found !== null )
				return found;
		}

		return null;
	};

	/**
	 *	The parts of a form of a comment
	 *
	 *	@param		{Element}	form
	 *
	 *	@return		{Object|null}
	 */
	const partsOf = function( form ) {

		const parts = {
			form : form,
			at : form.querySelector( 'input[name="at"]' ),
			parent : form.querySelector( 'input[name="parent"]' ),
			text : form.querySelector( 'textarea' ),
			follow : form.querySelector( '[data-mr-follow]' ),
			line : form.querySelector( '[data-mr-answering-line]' ),
			label : form.querySelector( '[data-mr-answering-label]' ),
		};

		return parts.at === null || parts.parent === null || parts.text === null || parts.follow === null || parts.line === null || parts.label === null ? null : parts;
	};

	/**
	 *	Let the field of the time say where the player is, where the switch is on
	 *
	 *	@param		{Object}	parts
	 *	@param		{Element}	media
	 *
	 *	@return		{void}
	 */
	const update = function( parts, media ) {

		if( parts.follow.checked === true )
			parts.at.value = position( media.currentTime );
	};

	/**
	 *	Give up the answer: the comment is one of its own
	 *
	 *	@param		{Object}	parts
	 *	@param		{Element|null}	media
	 *
	 *	@return		{void}
	 */
	const cancel = function( parts, media ) {

		parts.parent.value = '';
		parts.follow.checked = parts.at.value.trim() === '';
		parts.line.hidden = true;

		if( media !== null )
			update( parts, media );
	};

	/**
	 *	Prepare the answer to a comment or an answer
	 *
	 *	@param		{Element}	item						The element with the data-mr-id
	 *	@param		{Object}	parts
	 *
	 *	@return		{void}
	 */
	const answer = function( item, parts ) {

		const who = item.querySelector( '.crm-mr__who' );

		parts.parent.value = item.getAttribute( 'data-mr-id' ) || '';
		parts.label.textContent = ( parts.form.getAttribute( 'data-mr-answering' ) || '%s' ).split( '%s' ).join( who !== null ? who.textContent : '' );
		parts.line.hidden = false;
		parts.at.value = '';
		parts.follow.checked = false;
		parts.text.focus();
	};

	/**
	 *	The block of this file in a page that a post was answered with
	 *
	 *	@param		{Document}	page
	 *	@param		{string}		file
	 *
	 *	@return		{Element|null}
	 */
	const blockOf = function( page, file ) {

		return Array.from( page.querySelectorAll( '.crm-mr' ) ).find( function( block ) {
			return block.getAttribute( 'data-mr-file' ) === file;
		} ) || null;
	};

	/**
	 *	Put what the answer says into the page: the sentence, the thread, and the token the page holds after the post; a comment that was saved empties the form
	 *
	 *	@param		{Element}	root						The .crm-mr of the page
	 *	@param		{Element}	fresh						The .crm-mr of the answer
	 *	@param		{boolean}	saved
	 *
	 *	@return		{void}
	 */
	const settle = function( root, fresh, saved ) {

		const form = root.querySelector( '[data-mr-form]' );
		const parts = form === null ? null : partsOf( form );

		[ '.crm-mr__states', '.crm-mr__thread' ].forEach( function( selector ) {

			const old = root.querySelector( selector );
			const next = fresh.querySelector( selector );

			if( old !== null && next !== null )
				old.replaceWith( next );
		} );

		if( form === null || parts === null )
			return;

		const token = form.querySelector( 'input[name="_csrf"]' );
		const issued = fresh.querySelector( 'input[name="_csrf"]' );

		if( token !== null && issued !== null )
			token.value = issued.value;

		if( saved === true ) {
			parts.text.value = '';
			parts.at.value = '';
			cancel( parts, mediaOf( form ) );
		}
		else
			parts.text.focus();
	};

	/**
	 *	Send the form of a comment with fetch: where that fails the page is loaded the plain way, and where the answer is a page that has no thread the page of the answer is shown - a saved comment is never posted twice
	 *
	 *	@param		{Element}	form
	 *
	 *	@return		{void}
	 */
	const send = function( form ) {

		const file = ( form.querySelector( 'input[name="file"]' ) || { value : '' } ).value;
		const root = form.closest( '.crm-mr' );
		const button = form.querySelector( 'button[type="submit"]' );
		const body = new window.FormData( form );

		body.append( 'script', '1' );

		if( button !== null )
			button.disabled = true;

		const free = function() {

			form.removeAttribute( 'data-mr-sending' );

			if( button !== null )
				button.disabled = false;
		};

		window.fetch( form.getAttribute( 'action' ), { method : 'POST', body : body, credentials : 'same-origin', redirect : 'follow' } ).then( function( response ) {

			// The version was approved while the form stood open: the page says so where the form was
			if( response.status === 409 ) {
				window.location.reload();

				return null;
			}

			// Nothing was saved: the post is made the plain way and the page says what is wrong
			if( response.ok !== true ) {
				free();
				form.submit();

				return null;
			}

			return response.text().then( function( html ) {

				const fresh = blockOf( new window.DOMParser().parseFromString( html, 'text/html' ), file );
				const said = /[?&]review-state=([a-z]+)(?:[&#]|$)/.exec( String( response.url ) );

				// Too many comments: the page of the answer is the list of the projects, with the sentence. The sentence is put in the page that stands, where the typed text stays, and the form can be sent when the hour is over
				if( fresh === null && root !== null && said !== null && said[1] === 'limit' ) {

					const lost = new window.DOMParser().parseFromString( html, 'text/html' ).querySelector( '[data-mr-lost]' );
					const states = root.querySelector( '.crm-mr__states' );

					if( lost !== null && states !== null ) {
						states.innerHTML = '';
						states.appendChild( lost );
						free();

						return null;
					}
				}

				if( fresh === null || root === null ) {
					window.location.href = String( response.url || window.location.href );

					return null;
				}

				settle( root, fresh, said !== null && said[1] === 'sent' );
				free();

				return null;
			} );
		} ).catch( function() {
			free();
			form.submit();
		} );
	};

	// The controls that do nothing without the script are drawn hidden, and shown by this mark
	document.documentElement.classList.add( 'crm-mr-js' );

	// A player that plays while a comment is written is paused, and plays on when the person is done: only if it played before
	let paused = null;

	document.addEventListener( 'click', function( event ) {

		const target = event.target instanceof Element ? event.target : null;

		if( target === null || event.defaultPrevented === true )
			return;

		const time = target.closest( '[data-mr-seek]' );

		if( time !== null ) {

			const item = time.closest( '[data-mr-at]' );
			const media = mediaOf( time );

			if( item !== null && media !== null && seek( media, Number( item.getAttribute( 'data-mr-at' ) ) ) === true )
				event.preventDefault();

			return;
		}

		const reply = target.closest( '[data-mr-reply]' );

		if( reply !== null ) {

			const item = reply.closest( '[data-mr-id]' );
			const root = reply.closest( '.crm-mr' );
			const form = root === null ? null : root.querySelector( '[data-mr-form]' );
			const parts = form === null ? null : partsOf( form );

			if( item !== null && parts !== null )
				answer( item, parts );

			return;
		}

		const cancelling = target.closest( '[data-mr-cancel]' );

		if( cancelling !== null ) {

			const form = cancelling.closest( '[data-mr-form]' );
			const parts = form === null ? null : partsOf( form );

			if( parts !== null )
				cancel( parts, mediaOf( form ) );

			return;
		}

		const open = target.closest( '[data-mr-open]' );

		if( open !== null ) {

			const box = open.closest( '[data-mr-approve]' );
			const dialog = box === null ? null : box.querySelector( 'dialog' );

			if( dialog !== null && typeof dialog.showModal === 'function' ) {
				event.preventDefault();
				dialog.showModal();
			}

			return;
		}

		const close = target.closest( '[data-mr-close]' );

		if( close !== null ) {

			const dialog = close.closest( 'dialog' );

			if( dialog !== null && typeof dialog.close === 'function' ) {
				event.preventDefault();
				dialog.close();
			}
		}
	} );

	document.addEventListener( 'focusin', function( event ) {

		const target = event.target instanceof Element ? event.target : null;
		const form = target === null || target.tagName !== 'TEXTAREA' ? null : target.closest( '[data-mr-form]' );
		const parts = form === null ? null : partsOf( form );
		const media = form === null ? null : mediaOf( form );

		if( parts === null || media === null )
			return;

		update( parts, media );

		if( media.paused === false ) {
			paused = media;
			media.pause();
		}
	} );

	document.addEventListener( 'focusout', function( event ) {

		const target = event.target instanceof Element ? event.target : null;

		if( paused === null || target === null || target.tagName !== 'TEXTAREA' || target.closest( '[data-mr-form]' ) === null )
			return;

		const media = paused;

		paused = null;
		play( media );
	} );

	// A time typed is the person's own; the switch turned on once more takes the player's at once
	document.addEventListener( 'input', function( event ) {

		const target = event.target instanceof Element ? event.target : null;
		const form = target === null || target.getAttribute( 'name' ) !== 'at' ? null : target.closest( '[data-mr-form]' );
		const parts = form === null ? null : partsOf( form );

		if( parts !== null )
			parts.follow.checked = false;
	} );

	document.addEventListener( 'change', function( event ) {

		const target = event.target instanceof Element ? event.target : null;

		if( target === null || target.hasAttribute( 'data-mr-follow' ) === false )
			return;

		const form = target.closest( '[data-mr-form]' );
		const parts = form === null ? null : partsOf( form );
		const media = form === null ? null : mediaOf( form );

		if( parts !== null && media !== null )
			update( parts, media );
	} );

	document.addEventListener( 'submit', function( event ) {

		const form = event.target instanceof Element ? event.target.closest( '[data-mr-form]' ) : null;

		// A browser that cannot do it posts the form as it always did
		if( form === null || event.defaultPrevented === true || typeof window.fetch !== 'function' || typeof window.FormData !== 'function' || typeof window.DOMParser !== 'function' )
			return;

		event.preventDefault();

		if( form.getAttribute( 'data-mr-sending' ) === '1' )
			return;

		form.setAttribute( 'data-mr-sending', '1' );
		send( form );
	} );
}() );

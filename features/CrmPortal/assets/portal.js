/**
 *	Crm - Portal
 *	portal.js		The script of the portal, the bundle /.cache/crm-portal.js, linked by the frame of the portal alone. It adds nothing a page needs: every page works without it. With it the address loses the message a form
 *							said once, the field of Meine Daten that the server refused gets the focus, the message of the owner is put away by posting its form in the background, and the red button of the bar opens the
 *							dialog of the report of a problem as a window, with the focus in its field and back on the button when it closes. The tabs of the page of a project (links to the page with ?tab=) switch the panels
 *							of the page - the open one is written into the address (replaceState), the arrow keys, Home and End go through the row - and the pills over the list of projects show the group of projects of their state, with
 *							the number over the list saying how many are shown. The lightbox that greets an account at its first sign-in (dialog[data-crm-welcome], drawn open in the page with all its slides) becomes a window with one slide at
 *							a time: Back, Next and the dots are shown, the arrow keys and a swipe of a finger go through the slides, the last slide has the button to finish, and Skip, that button and Escape close it and post its form in the
 *							background (the look the member asked for with ?welcome=1 keeps nothing and loses the query). The card that tells how to put the portal on the home screen (data-crm-home, drawn hidden by the server) is shown where
 *							the page is no app yet (not display-mode standalone), the window is under 1024px wide and the device has not put it away; the button that puts it away does so for good by writing crm-homescreen to the
 *							localStorage of the device (the one thing the script stores, and nothing is sent to the server); where the browser offers the install itself (beforeinstallprompt) the button to install is shown in place of the
 *							sentence for Android and asks the browser for it. The colour of the bar of the browser follows the switch between light and dark where the page has a theme-color for each scheme. No markup is made here, and nothing is
 *							sent but the form of a message and the form of the lightbox (a post to the same site).
 */
( function() {

	'use strict';

	const dc = document;

	// The horizontal move, in pixels, of a finger that turns a slide of the lightbox
	const SWIPE = 48;

	// The address with the query changed: the page stays
	function replaceAddress( params, hash ) {
		const query = params.toString();
		history.replaceState( history.state, '', location.pathname + ( query === '' ? '' : '?' + query ) + hash );
	}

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
		const card = dc.querySelector( '.crm-data__card' );
		const field = card === null ? null : card.querySelector( '[aria-invalid="true"]' );
		if( field !== null )
			field.focus();
	}


	// The form on the card of a message: posted in the background, and the card goes once the server has answered; where the post fails (the answer is no page, or it
	// says the token ran out) the card stays and the button is free once more. A form that posts to another site is left to the browser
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


	// The tabs of the page of a project: the server draws every panel, the one that is not open hidden, and the tabs as links to the page with ?tab=; here they become tabs of the page, and a click switches the
	// panel and writes the tab into the address (a reload and the back button keep it). A click with a modifier key and a middle click follow the link
	function watchTabs() {
		const nav = dc.querySelector( '.crm-project__nav' );
		if( nav === null )
			return;
		const tabs = Array.from( nav.querySelectorAll( '.crm-project__tab[data-tab]' ) );
		const panel = function( tab ) { return dc.getElementById( 'crm-project-' + tab.getAttribute( 'data-tab' ) ); };
		nav.setAttribute( 'role', 'tablist' );
		tabs.forEach( function( tab ) {
			tab.setAttribute( 'role', 'tab' );
			tab.removeAttribute( 'aria-current' );
			tab.setAttribute( 'aria-controls', 'crm-project-' + tab.getAttribute( 'data-tab' ) );
			const own = panel( tab );
			if( own !== null ) {
				own.setAttribute( 'role', 'tabpanel' );
				own.setAttribute( 'aria-labelledby', tab.id );
			}
		} );
		const show = function( tab, write ) {
			tabs.forEach( function( other ) {
				const open = other === tab;
				other.classList.toggle( 'crm-is-active', open );
				other.setAttribute( 'aria-selected', open ? 'true' : 'false' );
				other.setAttribute( 'tabindex', open ? '0' : '-1' );
				const own = panel( other );
				if( own !== null )
					own.hidden = open === false;
			} );
			if( write === true ) {
				const params = new URLSearchParams( location.search );
				params.set( 'tab', tab.getAttribute( 'data-tab' ) );
				replaceAddress( params, '' );
			}
			// The open tab is brought into the row where the row is wider than the window (the row scrolls, the page does not)
			const box = nav.getBoundingClientRect();
			const at = tab.getBoundingClientRect();
			if( at.right > box.right )
				nav.scrollLeft += at.right - box.right;
			else if( at.left < box.left )
				nav.scrollLeft -= box.left - at.left;
		};
		tabs.forEach( function( tab, index ) {
			tab.addEventListener( 'click', function( event ) {
				if( event.defaultPrevented === true || event.button > 0 || event.metaKey === true || event.ctrlKey === true || event.shiftKey === true || event.altKey === true )
					return;
				event.preventDefault();
				show( tab, true );
			} );
			tab.addEventListener( 'keydown', function( event ) {
				const to = { ArrowRight : index + 1, ArrowLeft : index - 1, Home : 0, End : tabs.length - 1 }[event.key];
				if( to === undefined || event.altKey === true || event.ctrlKey === true || event.metaKey === true )
					return;
				event.preventDefault();
				const next = tabs[( to + tabs.length ) % tabs.length];
				show( next, true );
				next.focus();
			} );
		} );
		const current = tabs.find( function( tab ) { return tab.classList.contains( 'crm-is-active' ); } ) || tabs[0];
		show( current, false );
	}

	// The pills over the list of projects (All, Active, Completed): the group of the state is shown and the number over the list says how many are shown. The row is hidden in the markup: the address is the filter where there is no script
	function watchProjectFilter() {
		const group = dc.querySelector( '.crm-filter' );
		if( group === null )
			return;
		const pills = Array.from( group.querySelectorAll( '.crm-filter__pill' ) );
		const groups = Array.from( dc.querySelectorAll( '.crm-projects__group' ) );
		const count = dc.querySelector( '.crm-projects__total' );
		const whole = count === null ? '' : ( count.getAttribute( 'data-all' ) || count.textContent );
		const rows = dc.querySelectorAll( '.crm-projects__row' ).length;
		const apply = function() {
			const pill = pills.find( function( other ) { return other.getAttribute( 'aria-pressed' ) === 'true'; } );
			const state = pill === undefined ? '' : ( pill.getAttribute( 'data-state' ) || '' );
			let shown = 0;
			groups.forEach( function( one ) {
				const fits = state === '' || one.getAttribute( 'data-group' ) === state;
				one.hidden = fits === false;
				shown += fits ? one.querySelectorAll( '.crm-projects__row' ).length : 0;
			} );
			if( count !== null )
				count.textContent = shown === rows ? whole : ( count.getAttribute( 'data-shown' ) || '' ).replace( '{shown}', String( shown ) ).replace( '{total}', String( rows ) );
		};
		pills.forEach( function( pill ) {
			pill.addEventListener( 'click', function() {
				pills.forEach( function( other ) { other.setAttribute( 'aria-pressed', other === pill ? 'true' : 'false' ); } );
				apply();
			} );
		} );
		apply();
		group.hidden = false;
	}

	// The lightbox of the first visit: a window with one slide at a time (see the head of the file)
	function watchWelcome() {
		const dialog = dc.querySelector( 'dialog[data-crm-welcome]' );
		if( dialog === null )
			return;
		const keep = dialog.getAttribute( 'data-crm-welcome' ) === 'first';
		const slides = dialog.querySelectorAll( '[data-welcome-slide]' );
		const dots = dialog.querySelectorAll( '[data-welcome-dot]' );
		const body = dialog.querySelector( '[data-welcome-body]' );
		const title = dialog.querySelector( '#crm-welcome-title' );
		const prev = dialog.querySelector( '[data-welcome-prev]' );
		const next = dialog.querySelector( '[data-welcome-next]' );
		const done = dialog.querySelector( '[data-welcome-done]' );
		const skip = dialog.querySelector( '[data-welcome-skip]' );
		const form = dc.getElementById( 'crm-welcome-form' );
		let at = 0;
		let finished = false;

		const show = function( to, direction ) {
			const last = slides.length - 1;
			at = Math.max( 0, Math.min( last, to ) );
			slides.forEach( function( slide, index ) { slide.hidden = index !== at; } );
			dots.forEach( function( dot, index ) { dot.setAttribute( 'aria-current', index === at ? 'true' : 'false' ); } );
			const focused = dc.activeElement;
			prev.hidden = at === 0;
			next.hidden = at === last;
			done.hidden = at !== last;
			// A button that goes away does not take the focus with it
			if( focused === next && at === last )
				done.focus();
			else if( focused === prev && at === 0 )
				next.focus();
			if( direction !== undefined )
				dialog.setAttribute( 'data-direction', direction );
			if( body !== null ) {
				body.scrollTop = 0;
				if( direction !== undefined )
					body.setAttribute( 'aria-live', 'polite' );
			}
		};

		const finish = function() {
			if( finished === true )
				return;
			finished = true;
			if( keep === true && form !== null && typeof fetch === 'function' ) {
				const data = new URLSearchParams();
				form.querySelectorAll( 'input[name]' ).forEach( function( input ) { data.append( input.getAttribute( 'name' ), input.value ); } );
				fetch( form.action, { method : 'POST', body : data, credentials : 'same-origin' } ).catch( function() {} );
			}
			else if( keep === false ) {
				const params = new URLSearchParams( location.search );
				if( params.has( 'welcome' ) === true ) {
					params.delete( 'welcome' );
					replaceAddress( params, location.hash );
				}
			}
			if( typeof dialog.close === 'function' && dialog.open === true )
				dialog.close();
			dialog.remove();
			// The focus goes to the title of the page; the page of a project has the path with a heading of its own there, and a page with neither has main
			const path = dc.querySelector( '.crm-head--path' );
			const heading = dc.querySelector( '.crm-head__title' ) || ( path === null ? null : path.querySelector( 'h1' ) ) || dc.querySelector( 'main' );
			if( heading !== null ) {
				heading.setAttribute( 'tabindex', '-1' );
				heading.focus( { preventScroll : true } );
			}
		};

		// A form that posts to another site is left to the browser, and so is a browser that cannot fetch: the buttons submit it and the page is loaded anew
		let own = false;
		if( form !== null ) {
			try { own = new URL( form.action, location.href ).origin === location.origin; } catch( e ) { own = false; }
			form.addEventListener( 'submit', function( event ) {
				if( own === false || typeof fetch !== 'function' )
					return;
				event.preventDefault();
				finish();
			} );
		}
		// The look that keeps nothing: its buttons are links to the page, and the script ends it without leaving the page
		[ skip, done ].forEach( function( link ) {
			if( link === null || keep === true )
				return;
			link.addEventListener( 'click', function( event ) {
				if( event.defaultPrevented === true || event.button > 0 || event.metaKey === true || event.ctrlKey === true || event.shiftKey === true || event.altKey === true )
					return;
				event.preventDefault();
				finish();
			} );
		} );

		if( slides.length > 1 && prev !== null && next !== null && done !== null ) {
			const dotRow = dialog.querySelector( '[data-welcome-dots]' );
			if( dotRow !== null )
				dotRow.hidden = false;
			show( 0 );
			prev.addEventListener( 'click', function() { show( at - 1, 'prev' ); } );
			next.addEventListener( 'click', function() { show( at + 1, 'next' ); } );
			dots.forEach( function( dot, index ) {
				dot.addEventListener( 'click', function() { if( index !== at ) show( index, index > at ? 'next' : 'prev' ); } );
			} );
			dialog.addEventListener( 'keydown', function( event ) {
				if( event.altKey === true || event.ctrlKey === true || event.metaKey === true || event.shiftKey === true )
					return;
				if( event.key === 'ArrowRight' && at < slides.length - 1 ) {
					event.preventDefault();
					show( at + 1, 'next' );
				}
				else if( event.key === 'ArrowLeft' && at > 0 ) {
					event.preventDefault();
					show( at - 1, 'prev' );
				}
			} );
			if( body !== null ) {
				let start = null;
				body.addEventListener( 'pointerdown', function( event ) {
					start = event.pointerType === 'mouse' ? null : { x : event.clientX, y : event.clientY };
				} );
				body.addEventListener( 'pointercancel', function() { start = null; } );
				body.addEventListener( 'pointerup', function( event ) {
					if( start === null )
						return;
					const dx = event.clientX - start.x;
					const dy = event.clientY - start.y;
					start = null;
					if( Math.abs( dx ) < SWIPE || Math.abs( dx ) < Math.abs( dy ) * 1.5 )
						return;
					if( dx < 0 && at < slides.length - 1 )
						show( at + 1, 'next' );
					else if( dx > 0 && at > 0 )
						show( at - 1, 'prev' );
				} );
			}
		}

		// Escape is Skip, whether the browser asks the window to close or the key is seen first
		dialog.addEventListener( 'cancel', function( event ) {
			event.preventDefault();
			finish();
		} );
		dialog.addEventListener( 'keydown', function( event ) {
			if( event.key === 'Escape' ) {
				event.preventDefault();
				finish();
			}
		} );

		// Open as a window; a browser without it leaves the dialog in the page, which works too
		if( typeof dialog.showModal === 'function' ) {
			dialog.close();
			dialog.showModal();
		}
		if( title !== null )
			title.focus( { preventScroll : true } );
	}

	// The install the browser offers: kept from the moment it comes, for the button to ask for it. The event may come before the page is ready
	let offered = null;
	let homeCard = null;

	function showInstall() {
		if( offered === null || homeCard === null )
			return;
		const button = homeCard.querySelector( '[data-crm-install]' );
		const android = homeCard.querySelector( '[data-crm-system="android"]' );
		if( button !== null )
			button.hidden = false;
		if( android !== null )
			android.hidden = true;
	}

	if( typeof window !== 'undefined' && typeof window.addEventListener === 'function' ) {
		window.addEventListener( 'beforeinstallprompt', function( event ) {
			// The browser's own offer is stopped only where the card takes it over: on every other page it stays
			if( homeCard === null )
				return;
			event.preventDefault();
			offered = event;
			showInstall();
		} );
	}

	// The device has put the card away: kept in the browser of the device, where the browser lets a page keep anything
	function homePutAway( write ) {
		try {
			if( write === true )
				localStorage.setItem( 'crm-homescreen', '1' );
			return localStorage.getItem( 'crm-homescreen' ) !== null;
		} catch( e ) {
			return false;
		}
	}

	// The card that says how to put the portal on the home screen: shown where the page is no app yet, the window is under 1024px wide and the device has not put it away
	function watchHome() {
		const card = dc.querySelector( '[data-crm-home]' );
		if( card === null )
			return;
		let app = false;
		let wide = false;
		try {
			app = window.matchMedia( '(display-mode: standalone)' ).matches === true || window.navigator.standalone === true;
			wide = window.matchMedia( '(min-width: 1024px)' ).matches === true;
		} catch( e ) { app = false; }
		if( app === true || wide === true || homePutAway( false ) === true )
			return;
		const away = function() {
			homePutAway( true );
			card.hidden = true;
		};
		const dismiss = card.querySelector( '[data-crm-dismiss]' );
		const install = card.querySelector( '[data-crm-install]' );
		if( dismiss !== null )
			dismiss.addEventListener( 'click', away );
		if( install !== null )
			install.addEventListener( 'click', function() {
				if( offered === null )
					return;
				const asked = offered;
				offered = null;
				// A refused offer is spent: the button goes and the sentence for Android is back
				const refused = function() {
					install.hidden = true;
					const android = card.querySelector( '[data-crm-system="android"]' );
					if( android !== null )
						android.hidden = false;
				};
				try { asked.prompt(); } catch( e ) { refused(); return; }
				if( asked.userChoice !== undefined && typeof asked.userChoice.then === 'function' )
					asked.userChoice.then( function( choice ) {
						if( choice !== undefined && choice.outcome === 'accepted' )
							away();
						else
							refused();
					} ).catch( refused );
				else
					refused();
			} );
		window.addEventListener( 'appinstalled', away );
		homeCard = card;
		card.hidden = false;
		showInstall();
	}

	// The colour of the bar of the browser follows the switch between light and dark (the feature Modeswitch sets the token --brand-scheme on the root: light, dark, or both for the visitor's own): the head has a theme-color for each
	// scheme, each for the media query of the system's scheme. Where a mode is forced the line of that mode counts and the other does not, and where none is (the token says both) the lines keep their own queries
	function followMode() {
		if( typeof MutationObserver === 'undefined' )
			return;
		const lines = Array.from( dc.querySelectorAll( 'meta[name="theme-color"][media]' ) ).filter( function( line ) {
			return /prefers-color-scheme:\s*(?:light|dark)/.test( line.getAttribute( 'media' ) );
		} );
		if( lines.length !== 2 )
			return;
		lines.forEach( function( line ) { line.setAttribute( 'data-crm-media', line.getAttribute( 'media' ) ); } );
		const apply = function() {
			const mode = getComputedStyle( dc.documentElement ).getPropertyValue( '--brand-scheme' ).replace( /\s+/g, ' ' ).trim();
			lines.forEach( function( line ) {
				const own = line.getAttribute( 'data-crm-media' );
				if( mode !== 'light' && mode !== 'dark' )
					line.setAttribute( 'media', own );
				else
					line.setAttribute( 'media', own.indexOf( mode ) !== -1 ? 'all' : 'not all' );
			} );
		};
		new MutationObserver( apply ).observe( dc.documentElement, { attributes : true, attributeFilter : [ 'style' ] } );
		apply();
	}

	function init() {
		followMode();
		watchHome();
		focusRefused();
		watchTabs();
		watchProjectFilter();
		watchMessages();
		watchWelcome();
		watchProblem();
		forgetState();
	}

	if( dc.readyState === 'loading' )
		dc.addEventListener( 'DOMContentLoaded', init );
	else
		init();

} )();

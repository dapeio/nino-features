/**
 *	Checkin		The check-in of an event on the day, the second script of the package crm-workshops: a screen of the app at /crm/workshops (#checkin-<uid>) that the first script hands the page to. The people of the event
 *						are a list to tick off on a tablet, with a search that filters at once and in the page, and the way in for a person who joins. The words and the numbers come from the words of the surface and from the part of
 *						the package in the data block, the people from the actions of the package (crm-workshops/checkin-*, POST /crm/api). Nothing a person typed is ever written as markup: every text goes in with textContent or
 *						as the value of a control.
 *
 *						A tap sets the state a row is to have (the action says true or false, never "toggle"), is shown at once and is taken back with a word if the server refuses it. A second device is followed by asking for the
 *						state again every few seconds and when the page comes back to the front; an answer that a tap has overtaken is dropped. The way in for a person who joins is a view of its own that covers the screen: the
 *						list is hidden and inert behind it, so that the person who holds the device sees nothing of anyone else, and the search, the list and the other people are not reachable by the keyboard either.
 *						Every way out of the view ends in the step that only the owner's button leaves: the welcome after the person joined, and after Cancel, Escape or a reload the step that says the check-in was stopped. The list comes
 *						back when the owner taps the button, and not by tapping Cancel, by pressing Escape, by the back button, by waiting or by reloading the page.
 */

( function( wn, dc ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-workshops' );
	const KEY = 'crm-workshops';

	// The tab remembers that the view of a person who joins is open (the uid of the event), so that a reloaded page shows the step of the owner and not the list
	const OPEN = 'crm-workshops-checkin-join';

	/**
	 *	The start of every screen: what the check-in holds is made again
	 *
	 *	@return		{Object}
	 */
	const fresh = function() {
		return {
			base : '', uid : '', poll : 15, lang : 'de', countries : [], view : 0,
			event : null, counts : null, people : [], server : new Map(), rows : new Map(), query : '',
			inflight : 0, seq : 0, busy : {}, wanted : {}, joining : false, stopped : false, leaving : false, pushed : false, timer : 0,
			app : null, mount : null, join : null, ui : null, last : null, page : null,
		};
	};

	const state = fresh();

	// What the document holds for the screen while it is shown: the way in for a person who joins, and the listeners that ask the page's state
	const held = { join : null, listeners : [] };

	// --- the words and the helpers -----------------------------------------------------------------------------------------------

	/**
	 *	A word of the page, with %s replaced by the parameters in order: the words of the package are workshops.<key>, and the sentences of its refusals are error.crm_workshops_<code>
	 *
	 *	@param		{string}	key
	 *	@param		{...*}		params
	 *
	 *	@return		{string}
	 */
	const t = function( key, ...params ) {
		return kit.t( key.startsWith( 'error.' ) === true ? key : 'workshops.'+ key, ...params );
	};

	/**
	 *	Whether the screen that asked is the one that is shown still
	 *
	 *	@param		{number}	mine						state.view at the time of the question
	 *
	 *	@return		{boolean}
	 */
	const screen = function( mine ) {
		return state.page !== null && state.page.alive() === true && state.view === mine;
	};

	const never = new Promise( function() {} );

	/**
	 *	Say something in the toast
	 *
	 *	@param		{string}	message
	 *	@param		{boolean}	[bad]
	 *
	 *	@return		{void}
	 */
	const toast = function( message, bad ) {
		kit.toast( message, bad );
	};

	/**
	 *	The sentence for an answer that failed: the one of its code, with its params; else the word for what was being done
	 *
	 *	@param		{Object}	answer
	 *	@param		{string}	[fallback]
	 *
	 *	@return		{string}
	 */
	const errorText = function( answer, fallback ) {
		return kit.errorText( answer, fallback === undefined ? undefined : ( fallback.startsWith( 'error.' ) === true ? fallback : 'workshops.'+ fallback ) );
	};

	/**
	 *	Post an action of the package to the endpoint of the CRM; nothing comes back to a screen that was left
	 *
	 *	@param		{string}	action
	 *	@param		{Object}	data
	 *
	 *	@return		{Promise}									{ ok, status, body, handled }
	 */
	const api = function( action, data ) {

		const mine = state.view;

		return kit.api( 'crm-'+ action, data ).then( function( answer ) { return screen( mine ) === true ? answer : never } );
	};


	/**
	 *	An element with its attributes and children. A string child is text; nothing is ever parsed as markup
	 *
	 *	@param		{string}	tag
	 *	@param		{Object}	[spec]					class, text, on ({ event : handler }), value, checked, disabled and hidden (properties), any other key as an attribute; false or null leaves one out
	 *	@param		{...*}		children
	 *
	 *	@return		{Object}
	 */
	const el = function( tag, spec, ...children ) {

		const node = dc.createElement( tag );

		Object.keys( spec || {} ).forEach( function( key ) {

			const value = spec[key];

			if( value === false || value === null || value === undefined )
				return;

			if( key === 'class' )
				node.className = value;
			else if( key === 'text' )
				node.textContent = value;
			else if( key === 'on' )
				Object.keys( value ).forEach( function( name ) { node.addEventListener( name, value[name] ) } );
			else if( key === 'value' )
				node.value = String( value );
			else if( key === 'checked' || key === 'disabled' || key === 'hidden' )
				node[key] = value === true;
			else
				node.setAttribute( key, value === true ? '' : String( value ) );
		} );

		children.flat( Infinity ).forEach( function( child ) {
			if( child !== null && child !== undefined && child !== false )
				node.appendChild( typeof child === 'string' ? dc.createTextNode( child ) : child );
		} );

		return node;
	};


	/**
	 *	Empty an element
	 *
	 *	@param		{Object}	node
	 *
	 *	@return		{void}
	 */
	const clear = function( node ) {

		while( node.firstChild !== null )
			node.removeChild( node.firstChild );
	};


	/**
	 *	A text as the search compares it: lower case, no accents, the sharp s as ss
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{string}
	 */
	const norm = function( text ) {
		return String( text ).toLowerCase().replace( /ß/g, 'ss' ).normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );
	};


	/**
	 *	Whether a person answers a search: every word of it is in the name, the company or the address
	 *
	 *	@param		{Object}	person
	 *	@param		{string}	query
	 *
	 *	@return		{boolean}
	 */
	const matches = function( person, query ) {

		const words = norm( query ).split( /\s+/ ).filter( function( word ) { return word !== '' } );
		const hay = norm( [ person.name, person.company, person.email ].join( ' ' ) );

		return words.every( function( word ) { return hay.indexOf( word ) !== -1 } );
	};


	/**
	 *	What a person is called on the list: the name, else the address
	 *
	 *	@param		{Object}	person
	 *
	 *	@return		{string}
	 */
	const shown = function( person ) {
		return person.name !== '' ? person.name : person.email;
	};


	// --- the list ---------------------------------------------------------------------------------------------------------------------------

	/**
	 *	The row of a person: made once, and changed in place by paint()
	 *
	 *	@param		{Object}	person
	 *
	 *	@return		{Object}
	 */
	const rowOf = function( person ) {

		const name = el( 'span', { class : 'ci-name' } );
		const company = el( 'span', { class : 'ci-company' } );
		const mail = el( 'span', { class : 'ci-mail' } );
		const marks = el( 'span', { class : 'ci-marks' } );
		const box = el( 'span', { class : 'ci-box', 'aria-hidden' : 'true' } );
		const button = el( 'button', { type : 'button', class : 'ci-toggle', 'aria-pressed' : 'false', 'data-id' : person.id, on : { click : function() { toggle( person.id ) } } }, box, el( 'span', { text : t( 'checkin.toggle' ) } ) );
		const row = el( 'li', { class : 'ci-row', 'data-id' : person.id }, el( 'span', { class : 'ci-who' }, name, company, mail, marks ), button );

		row.refs = { name : name, company : company, mail : mail, marks : marks, box : box, button : button };

		return row;
	};


	/**
	 *	Put a person into its row
	 *
	 *	@param		{Object}	row
	 *	@param		{Object}	person
	 *
	 *	@return		{void}
	 */
	const paint = function( row, person ) {

		const refs = row.refs;
		const flags = [];

		refs.name.textContent = shown( person );
		refs.company.textContent = person.company;
		refs.company.hidden = person.company === '';
		refs.mail.textContent = person.name !== '' ? person.email : '';
		refs.mail.hidden = person.name === '';
		row.className = 'ci-row'+ ( person.attended === true ? ' on' : '' )+ ( person.state === 'waiting' ? ' waiting' : '' );
		refs.button.setAttribute( 'aria-pressed', person.attended === true ? 'true' : 'false' );
		refs.button.setAttribute( 'aria-label', t( 'checkin.toggle-label', shown( person ) ) );
		refs.box.textContent = person.attended === true ? '✓' : '';

		if( person.state === 'waiting' )
			flags.push( el( 'span', { class: 'badge', text : t( 'checkin.waiting-badge', person.position ) } ) );

		if( person.onsite === true )
			flags.push( el( 'span', { class : 'badge', text : t( 'checkin.onsite' ) } ) );

		if( person.incomplete === true )
			flags.push( el( 'span', { class : 'badge flag', text : t( 'person.client-incomplete' ) } ) );

		if( person.inactive === true )
			flags.push( el( 'span', { class : 'badge flag', text : t( 'person.client-inactive' ) } ) );

		clear( refs.marks );
		flags.forEach( function( flag ) { refs.marks.appendChild( flag ) } );
		refs.marks.hidden = flags.length === 0;
		row.hidden = state.query.trim() !== '' && matches( person, state.query ) === false;
	};


	/**
	 *	The numbers of the head: there, confirmed, waiting
	 *
	 *	@return		{void}
	 */
	const count = function() {

		const present = state.people.filter( function( person ) { return person.attended === true } ).length;
		const confirmed = state.people.filter( function( person ) { return person.state === 'confirmed' } ).length;
		const waiting = state.people.length - confirmed;
		const ui = state.ui;

		ui.count.textContent = present+ ' / '+ confirmed;
		ui.counter.setAttribute( 'aria-label', t( 'checkin.counter-aria', present, confirmed ) );
		ui.waiting.textContent = waiting > 0 ? t( 'checkin.waiting', waiting ) : '';
		ui.waiting.hidden = waiting === 0;
	};


	/**
	 *	Draw the list from the people there are: rows are kept, changed and put in order; the one in focus keeps it
	 *
	 *	@return		{void}
	 */
	const render = function() {

		const ui = state.ui;
		const active = dc.activeElement !== null && dc.activeElement !== undefined ? String( ( dc.activeElement.dataset || {} ).id || '' ) : '';
		const seen = new Set();

		state.people.forEach( function( person, at ) {

			let row = state.rows.get( person.id );

			if( row === undefined ) {
				row = rowOf( person );
				state.rows.set( person.id, row );
			}

			paint( row, person );
			seen.add( person.id );

			if( ui.list.children[at] !== row )
				ui.list.insertBefore( row, ui.list.children[at] ?? null );
		} );

		Array.from( state.rows.keys() ).forEach( function( id ) {
			if( seen.has( id ) === false ) {
				state.rows.get( id ).remove();
				state.rows.delete( id );
			}
		} );

		if( active !== '' && state.rows.has( active ) === true && dc.activeElement !== state.rows.get( active ).refs.button )
			state.rows.get( active ).refs.button.focus();

		count();
		filter();
	};


	/**
	 *	Hide the rows the search does not answer, and say so when none does
	 *
	 *	@return		{void}
	 */
	const filter = function() {

		const ui = state.ui;
		let shownRows = 0;

		state.people.forEach( function( person ) {

			const row = state.rows.get( person.id );
			const visible = matches( person, state.query );

			if( row !== undefined ) {
				row.hidden = visible === false;
				shownRows += visible === true ? 1 : 0;
			}
		} );

		ui.none.textContent = state.people.length === 0 ? t( 'checkin.none' ) : ( shownRows === 0 ? t( 'checkin.no-match' ) : '' );
		ui.none.hidden = ui.none.textContent === '';
	};


	/**
	 *	Take what the server answered as the state: the people, the numbers, the head
	 *
	 *	@param		{Object}	body			event, counts and people
	 *
	 *	@return		{void}
	 */
	const apply = function( body ) {

		const ui = state.ui;

		state.event = body.event;
		state.server = new Map();
		state.people = body.people.map( function( person ) {

			const own = Object.assign( {}, person, { attended : person.attended_at !== null } );

			state.server.set( own.id, { attended : own.attended, state : own.state, position : own.position } );

			return own;
		} );

		ui.title.textContent = body.event.title;
		ui.when.textContent = [ body.event.when, body.event.location ].filter( function( bit ) { return bit !== '' } ).join( ' · ' );
		ui.status.textContent = '';
		render();

		try {
			ui.stamp.textContent = t( 'checkin.updated', new Date().toLocaleTimeString( state.lang, { hour : '2-digit', minute : '2-digit' } ) );
		}
		catch( e ) {
			ui.stamp.textContent = '';
		}
	};


	/**
	 *	Ask for the state again, unless a tap or the way in for a person is under way (their answers are the state); an answer that something overtook is dropped
	 *
	 *	@param		{boolean}	[quiet]			Say nothing where the list cannot be read (a refusal has just been said)
	 *
	 *	@return		{Promise}
	 */
	const refresh = function( quiet ) {

		if( state.joining === true || state.inflight > 0 || state.uid === '' )
			return Promise.resolve();

		const seq = ++state.seq;

		return api( 'workshops/checkin-list', { uid : state.uid } ).then( function( answer ) {

			if( seq !== state.seq || state.inflight > 0 || state.joining === true )
				return;

			if( answer.ok === true )
				apply( answer.body );
			else if( state.event === null )
				state.ui.status.textContent = answer.body !== null && answer.body.code === 'crm_workshops_unknown' ? t( 'checkin.gone-unknown' ) : ( answer.body !== null && answer.body.code === 'crm_workshops_checkin_closed' ? t( 'checkin.gone-cancelled' ) : errorText( answer, 'checkin.error' ) );
			else if( answer.handled !== true && quiet !== true )
				toast( t( 'checkin.refresh-failed' ), true );
		} );
	};


	/**
	 *	Tick a person off or take the tick back: shown at once, sent as the state to reach; a refusal puts the row back and says so
	 *
	 *	@param		{string}	id
	 *
	 *	@return		{void}
	 */
	const toggle = function( id ) {

		const person = state.people.find( function( each ) { return each.id === id } );

		if( person === undefined )
			return;

		person.attended = person.attended !== true;

		if( person.attended === true && person.state === 'waiting' ) {
			person.state = 'confirmed';
			person.position = null;
		}

		state.seq++;
		paint( state.rows.get( id ), person );
		count();
		send( id, person.attended );
	};


	/**
	 *	Send the state a row is to have; a tap that comes while the row's request is under way is sent when that answers (the last one counts)
	 *
	 *	@param		{string}	id
	 *	@param		{boolean}	target
	 *
	 *	@return		{void}
	 */
	const send = function( id, target ) {

		if( state.busy[id] === true ) {
			state.wanted[id] = target;
			return;
		}

		state.busy[id] = true;
		state.inflight++;

		api( 'workshops/checkin-set', { uid : state.uid, id : id, attended : target } ).then( function( answer ) {

			const person = state.people.find( function( each ) { return each.id === id } );
			const name = person === undefined ? '' : shown( person );

			state.busy[id] = false;
			state.inflight--;
			state.seq++;

			if( answer.ok === true ) {

				if( person !== undefined )
					state.server.set( id, { attended : target, state : 'confirmed', position : null } );

				// A tick that is taken back leaves the invoice the person has: the draft or the fixed invoice stays, and the toast says it
				toast( answer.body.moved === true ? t( 'checkin.set-moved', name ) : ( target === false && ( answer.body.invoice === 'draft' || answer.body.invoice === 'fixed' ) ? t( 'checkin.set-off-'+ answer.body.invoice, name ) : t( target === true ? 'checkin.set-on' : 'checkin.set-off', name ) ) );
			}
			else {

				// The row goes back to what the server last said, and the person is told
				delete state.wanted[id];

				if( person !== undefined ) {
					const was = state.server.get( id ) || { attended : false, state : person.state, position : person.position };
					Object.assign( person, was );
					paint( state.rows.get( id ), person );
					count();
				}

				toast( t( 'checkin.failed', name )+ ( answer.handled === true ? '' : ' '+ errorText( answer ) ), true );
			}

			if( state.wanted[id] !== undefined ) {

				const next = state.wanted[id];

				delete state.wanted[id];

				if( next !== target || answer.ok !== true ) {
					send( id, next );
					return;
				}
			}

			if( state.inflight === 0 && answer.ok === true )
				apply( answer.body );
			else if( state.inflight === 0 )
				refresh( true );
		} );
	};


	// --- the way in for a person who joins ---------------------------------------------------------------------------------------

	/**
	 *	Keep or forget in the tab that the view of the person who joins is open
	 *
	 *	@param		{string}	mode		'open' while the person is asked, 'welcome' once the person is entered, '' to forget
	 *
	 *	@return		{void}
	 */
	const remember = function( mode ) {

		try {

			if( mode !== '' )
				wn.sessionStorage.setItem( OPEN, state.uid+ '|'+ mode );
			else
				wn.sessionStorage.removeItem( OPEN );
		}
		catch( e ) {}
	};

	/**
	 *	What the tab had of the view of a person who joins for this event when the page was loaded
	 *
	 *	@return		{string}					'open', 'welcome' or ''
	 */
	const remembered = function() {

		try {
			const kept = String( wn.sessionStorage.getItem( OPEN ) );

			return kept.startsWith( state.uid+ '|' ) === true ? kept.slice( state.uid.length + 1 ) : '';
		}
		catch( e ) {
			return '';
		}
	};

	/**
	 *	Leave the view of the person who joins, by the button of the owner: it is emptied, the list is shown and asked for. Nothing else leaves it
	 *
	 *	@param		{string}	[added]		The person who was entered on the device: the owner is told in the words of the list
	 *
	 *	@return		{void}
	 */
	const closeJoin = function( added ) {

		clear( state.join );
		state.join.hidden = true;
		state.app.hidden = false;
		state.app.removeAttribute( 'inert' );
		state.app.removeAttribute( 'aria-hidden' );
		state.joining = false;
		state.stopped = false;
		state.seq++;
		remember( '' );

		// The entry the view put into the history of the browser goes with it
		if( state.pushed === true ) {

			state.pushed = false;
			state.leaving = true;

			try {
				wn.history.back();
			}
			catch( e ) {
				state.leaving = false;
			}
		}

		// The list is asked for here and not taken from the answer of the sign-up: that answer, which the device of the person who joined gets, holds no list
		refresh().then( function() {

			const person = added === undefined ? undefined : state.people.find( function( each ) { return each.id === added } );

			if( person !== undefined )
				toast( t( 'checkin.joined', shown( person ) ) );
		} );

		state.ui.add.focus();
	};

	/**
	 *	Stop the view of the person who joins (Cancel, Escape, a page loaded while it was open): the step of the owner, which the list does not follow until the owner taps its button
	 *
	 *	@return		{void}
	 */
	const stop = function() {

		state.stopped = true;

		step( t( 'checkin.join-stopped' ), el( 'p', { class : 'ci-sub', text : t( 'checkin.join-stopped-hint' ) } ),
			el( 'button', { type : 'button', class : 'btn', text : t( 'checkin.join-close' ), on : { click : function() { closeJoin() } } } ) );

		state.join.firstChild.className = 'ci-join-box ci-welcome';
	};


	/**
	 *	A field of the form of the person who joins: label, control and the place for what is wrong with it
	 *
	 *	@param		{string}	name
	 *	@param		{string}	label
	 *	@param		{Object}	control
	 *	@param		{string}	[cls]
	 *
	 *	@return		{Object}
	 */
	const field = function( name, label, control, cls ) {

		control.id = 'ci-j-'+ name;
		control.setAttribute( 'aria-describedby', 'ci-e-'+ name );
		control.addEventListener( 'input', function() { mark( name, '' ) } );

		return el( 'div', { class : 'ci-field'+ ( cls ? ' '+ cls : '' ) }, el( 'label', { for : 'ci-j-'+ name, text : label } ), control, el( 'span', { class : 'ci-err', id : 'ci-e-'+ name, role : 'alert' } ) );
	};


	/**
	 *	Say what is wrong at a field, or take the mark away
	 *
	 *	@param		{string}	name
	 *	@param		{string}	message		'' takes it away
	 *
	 *	@return		{void}
	 */
	const mark = function( name, message ) {

		const control = dc.getElementById( 'ci-j-'+ name );
		const place = dc.getElementById( 'ci-e-'+ name );

		if( place !== null && place !== undefined )
			place.textContent = message;

		if( control === null || control === undefined )
			return;

		if( message === '' )
			control.removeAttribute( 'aria-invalid' );
		else
			control.setAttribute( 'aria-invalid', 'true' );
	};


	/**
	 *	Put a step into the view of the person who joins and move the focus to its heading
	 *
	 *	@param		{...Object}	nodes
	 *
	 *	@return		{Object}									The heading
	 */
	const step = function( title, ...nodes ) {

		const heading = el( 'h2', { tabindex : '-1', text : title } );

		clear( state.join );
		state.join.appendChild( el( 'div', { class : 'ci-join-box', role : 'group', 'aria-labelledby' : 'ci-join-h' }, heading, nodes ) );
		heading.id = 'ci-join-h';
		heading.focus();

		return heading;
	};


	/**
	 *	Open the view of the person who joins: the list is hidden and inert, the first step asks for the address. A page that is loaded while the tab has the view open starts in the step of the owner
	 *
	 *	@param		{string|boolean}	[resumed]		What the tab remembered: 'welcome' starts in the welcome, 'open' in the step of the owner
	 *
	 *	@return		{void}
	 */
	const openJoin = function( resumed ) {

		state.joining = true;
		state.stopped = false;
		state.seq++;
		remember( resumed === 'welcome' ? 'welcome' : 'open' );
		state.app.hidden = true;
		state.app.setAttribute( 'inert', '' );
		state.app.setAttribute( 'aria-hidden', 'true' );
		state.join.hidden = false;

		// The back button of the browser must not lead out of the view to the card of the owner, with every address on it: it stays in the view
		try {
			wn.history.pushState( { checkin : true }, '' );
			state.pushed = true;
		}
		catch( e ) {
			state.pushed = false;
		}

		if( resumed === 'welcome' )
			welcome( undefined );
		else if( resumed === 'open' )
			stop();
		else
			askAddress( '' );
	};


	/**
	 *	The first step: the address
	 *
	 *	@param		{string}	typed		What was typed before
	 *
	 *	@return		{void}
	 */
	const askAddress = function( typed ) {

		const input = el( 'input', { type : 'email', name : 'email', value : typed, autocomplete : 'off', autocapitalize : 'none', autocorrect : 'off', spellcheck : 'false', inputmode : 'email', maxlength : '160' } );
		const next = el( 'button', { type : 'submit', class : 'btn primary', text : t( 'checkin.join-next' ) } );
		const form = el( 'form', { class : 'ci-form', novalidate : true }, field( 'email', t( 'people.email' ), input ), el( 'div', { class : 'ci-actions' },
			el( 'button', { type : 'button', class : 'btn', text : t( 'checkin.join-cancel' ), on : { click : stop } } ), next ) );

		form.addEventListener( 'submit', function( event ) {

			event.preventDefault();
			mark( 'email', '' );

			const email = input.value.trim();

			if( email === '' ) {
				mark( 'email', t( 'checkin.join-email-missing' ) );
				input.focus();
				return;
			}

			next.disabled = true;

			api( 'workshops/checkin-lookup', { uid : state.uid, email : email } ).then( function( answer ) {

				next.disabled = false;

				// The person stopped while the question was on its way
				if( state.stopped === true )
					return;

				if( answer.ok !== true ) {

					if( answer.body !== null && typeof answer.body === 'object' && answer.body.field === 'email' ) {
						mark( 'email', errorText( answer ) );
						input.focus();
					}
					else if( answer.handled !== true )
						toast( errorText( answer ), true );

					return;
				}

				if( answer.body.kind === 'listed' )
					askMe( answer.body );
				else if( answer.body.kind === 'ambiguous' )
					askOrganiser();
				else
					askDetails( answer.body, {} );
			} );
		} );

		step( t( 'checkin.join-title' ), el( 'p', { class : 'ci-sub', text : t( 'checkin.join-intro' ) } ), form );
		input.focus();
	};


	/**
	 *	An address that is in the list already: the person sees the name cut short and the title of the event, and ticks themself off with one button
	 *
	 *	@param		{Object}	seen			The answer of checkin-lookup
	 *
	 *	@return		{void}
	 */
	const askMe = function( seen ) {

		const me = el( 'button', { type : 'button', class : 'btn primary', text : t( 'checkin.join-me' ) } );

		me.addEventListener( 'click', function() {
			me.disabled = true;
			submit( seen, { email : seen.email }, {}, function() { me.disabled = false } );
		} );

		step( t( 'checkin.join-hello', seen.label ), el( 'p', { text : t( 'checkin.join-for', seen.title ) } ), el( 'div', { class : 'ci-actions' },
			el( 'button', { type : 'button', class : 'btn', text : t( 'checkin.join-cancel' ), on : { click : stop } } ), me ) );
	};


	/**
	 *	An address that belongs to several clients: the device names none of them and chooses none. The person is told that the address is not clear and to turn to the organiser, who settles it on the card of the event
	 *
	 *	@return		{void}
	 */
	const askOrganiser = function() {

		step( t( 'checkin.join-title' ), el( 'p', { class : 'ci-sub', id : 'ci-ambiguous', role : 'status', text : t( 'checkin.join-ambiguous' ) } ),
			el( 'div', { class : 'ci-actions' }, el( 'button', { type : 'button', class : 'btn primary', text : t( 'checkin.join-cancel' ), on : { click : stop } } ) ) );
	};


	/**
	 *	The second step: the title and the price of the event, for a new client the fields of a client, and the texts to agree to
	 *
	 *	@param		{Object}	seen			The answer of checkin-lookup
	 *	@param		{Object}	typed			What was typed, kept across a refusal
	 *
	 *	@return		{void}
	 */
	const askDetails = function( seen, typed ) {

		const isNew = seen.kind === 'new';
		const controls = {};
		const form = el( 'form', { class : 'ci-form', novalidate : true } );
		const make = function( name, label, cls, type ) {
			controls[name] = el( 'input', { type : type || 'text', name : name, value : typed[name] || '', autocomplete : 'off', maxlength : '120' } );
			return field( name, label, controls[name], cls );
		};
		const agree = function( name, text, title, body ) {

			const box = el( 'input', { type : 'checkbox', name : name, checked : typed[name] === true } );

			controls[name] = box;
			box.id = 'ci-j-'+ name;
			box.setAttribute( 'aria-describedby', 'ci-e-'+ name );
			box.addEventListener( 'change', function() { mark( name, '' ) } );

			return el( 'div', { class : 'ci-field' }, el( 'h3', { class : 'ws-h', text : title } ), el( 'div', { class : 'ci-text', tabindex : '0', text : body } ),
				el( 'label', { class : 'ci-agree', for : 'ci-j-'+ name }, box, el( 'span', { text : text } ) ), el( 'span', { class : 'ci-err', id : 'ci-e-'+ name, role : 'alert' } ) );
		};

		if( isNew === true ) {

			controls.country = el( 'select', { name : 'country' } );
			state.countries.forEach( function( code ) {

				let name = code;

				try { name = new Intl.DisplayNames( [ state.lang ], { type : 'region' } ).of( code ) || code } catch( e ) { name = code }

				controls.country.appendChild( el( 'option', { value : code, text : name, selected : code === ( typed.country || 'DE' ) } ) );
			} );

			form.appendChild( el( 'div', { class : 'ci-fields' }, make( 'name', t( 'people.name' ), 'wide' ), make( 'company', t( 'people.company' ), 'wide' ), make( 'street', t( 'people.street' ), 'wide' ),
				make( 'zip', t( 'people.zip' ) ), make( 'city', t( 'people.city' ) ), field( 'country', t( 'people.country' ), controls.country, 'wide' ) ) );
		}

		if( seen.terms !== '' )
			form.appendChild( agree( 'terms', t( 'checkin.join-terms' ), t( 'checkin.join-terms-title' ), seen.terms ) );

		const go = el( 'button', { type : 'submit', class : 'btn primary', text : t( 'checkin.join-send' ) } );

		form.appendChild( el( 'div', { class : 'ci-actions' }, el( 'button', { type : 'button', class : 'btn', text : t( 'checkin.join-cancel' ), on : { click : stop } } ), go ) );

		form.addEventListener( 'submit', function( event ) {

			event.preventDefault();
			Object.keys( controls ).forEach( function( name ) { mark( name, '' ) } );

			const data = { email : seen.email, terms_shown : seen.terms_hash };
			const kept = {};

			Object.keys( controls ).forEach( function( name ) {

				const control = controls[name];

				if( name === 'terms' ) {
					data[name] = control.checked === true;
					kept[name] = control.checked === true;
				}
				else {
					data[name] = control.value.trim();
					kept[name] = control.value;
				}
			} );

			go.disabled = true;
			submit( seen, data, kept, function() { go.disabled = false } );
		} );

		const lines = [ isNew === true ? el( 'p', { class : 'ci-sub', text : t( 'checkin.join-new' ) } ) : null, el( 'p', { text : t( 'checkin.join-for', seen.title ) } ), el( 'p', { text : t( 'checkin.join-price', seen.price ) } ) ];

		step( isNew === true ? t( 'checkin.join-title' ) : t( 'checkin.join-hello', seen.label ), lines, form );
	};


	/**
	 *	Send the person who joins: the fields that are wrong are marked where they are, what was typed stays; a person who is in the list already is ticked off
	 *
	 *	@param		{Object}		seen
	 *	@param		{Object}		data
	 *	@param		{Object}		[kept]
	 *	@param		{Function}	[again]		Called when the answer is in
	 *
	 *	@return		{void}
	 */
	const submit = function( seen, data, kept, again ) {

		api( 'workshops/checkin-add', Object.assign( { uid : state.uid }, data ) ).then( function( answer ) {

			if( again !== undefined )
				again();

			// The person stopped while the question was on its way: a refusal says nothing on the stopped step, a person who was entered is welcomed all the same
			if( state.stopped === true && answer.ok !== true )
				return;

			if( answer.ok !== true ) {

				if( answer.status === 409 && answer.body !== null && answer.body.code === 'crm_workshops_text_changed' ) {
					toast( t( 'checkin.join-changed' ), true );
					api( 'workshops/checkin-lookup', { uid : state.uid, email : seen.email } ).then( function( fresh ) { if( fresh.ok === true && state.stopped !== true ) askDetails( fresh.body, kept || {} ) } );
					return;
				}

				// The clients of the address changed while the person was asked: the address is not clear now, and the person is told so
				if( answer.status === 409 && answer.body !== null && answer.body.code === 'crm_workshops_client_ambiguous' ) {
					askOrganiser();
					return;
				}

				// A client that was made for the person whose seat was then refused: the owner is told, with the number
				if( answer.body !== null && typeof answer.body === 'object' && answer.body.client_made !== undefined && answer.body.client_made !== null ) {

					toast( t( 'checkin.client-made', String( answer.body.client_made.number ) ), true );
					return;
				}

				if( answer.handled !== true )
					toast( errorText( answer ), true );

				return;
			}

			if( answer.body.errors !== undefined ) {

				let first = '';

				Object.keys( answer.body.errors ).forEach( function( name ) {

					mark( name, t( 'error.'+ answer.body.errors[name] ) );
					first = first === '' ? name : first;
				} );

				const control = dc.getElementById( 'ci-j-'+ first );

				if( control !== null && control !== undefined )
					control.focus();

				return;
			}

			welcome( answer.body.added );
		} );
	};


	/**
	 *	The end: a short welcome. It stays until the owner takes the device back and taps the button, whose word is written to the owner: the person who joined
	 *	does not get the list by tapping or by waiting
	 *
	 *	@param		{string}	[added]			The person who was entered, as the answer of the sign-up names them; a page that is reloaded after the sign-up has none
	 *
	 *	@return		{void}
	 */
	const welcome = function( added ) {

		remember( 'welcome' );

		const heading = step( t( 'checkin.join-done' ), el( 'p', { class : 'ci-mark', 'aria-hidden' : 'true', text : '✓' } ),
			el( 'button', { type : 'button', class : 'btn', text : t( 'checkin.join-close' ), on : { click : function() { closeJoin( added ) } } } ) );

		state.join.firstChild.className = 'ci-join-box ci-welcome';
		heading.focus();
	};


	// --- the page --------------------------------------------------------------------------------------------------------------------------

	/**
	 *	The page drawn: the head, the search, the list
	 *
	 *	@return		{void}
	 */
	const build = function() {

		const title = el( 'h1', { tabindex : '-1' } );
		const when = el( 'p', { class : 'ci-when' } );
		const count = el( 'span', { class : 'ci-count' } );
		const waiting = el( 'span', { class : 'ci-waiting', hidden : true } );
		const counter = el( 'p', { class : 'ci-counter', role : 'group' }, count, el( 'span', { class : 'ci-counter-label', text : t( 'checkin.counter' ) } ), waiting );
		const input = el( 'input', { type : 'search', id : 'ci-search', autocomplete : 'off', autocapitalize : 'none', spellcheck : 'false', enterkeyhint : 'search', placeholder : t( 'checkin.search-hint' ) } );
		const add = el( 'button', { type : 'button', class : 'btn primary', id : 'ci-add', text : t( 'checkin.add' ), on : { click : function() { openJoin( false ) } } } );
		const status = el( 'p', { class : 'ci-note', role : 'status', text : t( 'checkin.loading' ) } );
		const stamp = el( 'p', { class : 'ci-stamp' } );
		const none = el( 'p', { class : 'ci-note', hidden : true } );
		const list = el( 'ul', { class : 'ci-list', id : 'ci-list', 'aria-label' : t( 'checkin.list' ) } );

		input.addEventListener( 'input', function() {
			state.query = input.value;
			filter();
		} );

		state.ui = { title : title, when : when, count : count, counter : counter, waiting : waiting, status : status, stamp : stamp, none : none, list : list, search : input, add : add };

		const box = el( 'div', { class : 'ci-app' } );

		state.page.reveal();
		[ el( 'a', { class : 'ws-back', href : '#event-'+ state.uid, text : t( 'checkin.back' ) } ),
			el( 'header', { class : 'ci-head' }, el( 'div', {}, title, when ), counter ),
			el( 'div', { class : 'ci-tools' }, el( 'div', { class : 'ci-find' }, el( 'label', { for : 'ci-search', text : t( 'checkin.search' ) } ), input ), add ),
			status, stamp, none, list ].forEach( function( node ) { box.appendChild( node ) } );

		state.mount.appendChild( box );
	};


	// --- the screen ----------------------------------------------------------------------------------------------------------------------

	/**
	 *	Let go of what the last screen held in the document: the timer, the listeners and the way in for a person who joins
	 *
	 *	@return		{void}
	 */
	const leave = function() {

		wn.clearInterval( state.timer );
		state.timer = 0;
		held.listeners.forEach( function( one ) { one[0].removeEventListener( one[1], one[2] ) } );
		held.listeners = [];

		if( held.join !== null && held.join.parentNode !== null )
			held.join.parentNode.removeChild( held.join );

		held.join = null;

		if( state.app !== null ) {
			state.app.removeAttribute( 'inert' );
			state.app.removeAttribute( 'aria-hidden' );
		}
	};

	/**
	 *	Listen for as long as the screen is shown
	 *
	 *	@param		{Object}		target
	 *	@param		{string}		name
	 *	@param		{Function}	run
	 *
	 *	@return		{void}
	 */
	const hear = function( target, name, run ) {
		target.addEventListener( name, run );
		held.listeners.push( [ target, name, run ] );
	};

	/**
	 *	Draw the check-in of an event into the main region of the page
	 *
	 *	@param		{Object}	page						The kit of the page: main and alive
	 *	@param		{string}	uid							The event
	 *	@param		{Object}	shared					The state of the first script: the base, the languages, the countries
	 *
	 *	@return		{void}
	 */
	const draw = function( page, uid, shared ) {

		const mine = state.view + 1;
		const data = kit.data( KEY );

		leave();
		Object.assign( state, fresh(), { view : mine, base : shared.base, uid : uid, poll : data.poll, lang : shared.lang, countries : shared.countries, page : page, mount : page.main, app : page.main.parentNode } );
		state.join = el( 'div', { id : 'ci-join', class : 'ci-join', hidden : true } );
		held.join = state.join;
		dc.body.appendChild( state.join );

		build();

		// The state again in a quiet rhythm, and when the page comes back to the front
		state.timer = wn.setInterval( function() {

			if( screen( mine ) === false )
				leave();
			else if( dc.visibilityState !== 'hidden' )
				refresh();
		}, state.poll * 1000 );

		hear( dc, 'visibilitychange', function() { if( screen( mine ) === true && dc.visibilityState !== 'hidden' ) refresh() } );

		// Escape stops the way in for a person who joins - but not the welcome and the stopped step, which only the owner's button leaves
		hear( dc, 'keydown', function( event ) {
			if( screen( mine ) === true && event.key === 'Escape' && state.joining === true && ( state.join.firstChild === null || state.join.firstChild.className.includes( 'ci-welcome' ) === false ) )
				stop();
		} );

		// The back button of the browser, while the view is open, leaves nothing: the entry that was put there is put back
		hear( wn, 'popstate', function() {

			if( screen( mine ) === false )
				return;

			if( state.leaving === true ) {
				state.leaving = false;
				return;
			}

			if( state.joining === true ) {

				try {
					wn.history.pushState( { checkin : true }, '' );
				}
				catch( e ) {
					state.pushed = false;
				}
			}
		} );

		if( remembered() !== '' )
			openJoin( remembered() );

		refresh();
	};

	crm.workshops.screens.checkin = draw;
	crm.workshops.screens.leave = leave;

} )( window, document );

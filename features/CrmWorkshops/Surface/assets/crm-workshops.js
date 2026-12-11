/**
 *	Workshops		The page of the owner at /crm/workshops, the script of the package crm-workshops: an app of the surface of the CRM (Nino.crm.apps.add) that draws the events as a list and as a card each, the people of an
 *								event and the messages to them, and - in the second script of the package - the check-in on the day. What is drawn is the answer of the actions of the package (crm-workshops/*, POST /crm/api), the words and
 *								the numbers come from the words of the surface and from the part of the package in the data block (kit.data( 'crm-workshops' )). Nothing the owner typed is ever written as markup: every text goes in with
 *								textContent or as the value of a control.
 *
 *								The screens are the hash: #events (the list), #event-<uid> (the card of an event), #new (a card for an event that is not made yet) and #checkin-<uid> (the check-in, see crm-workshops-checkin.js). A card
 *								holds what was typed until it is saved: the page asks before it lets go of it (inner.arm()), and Ctrl+S or Cmd+S saves it. The rules of the fields are the server's (Rules.php) and mirrored here to say what
 *								is wrong before the post: the server's answer is the last word and is shown at its field.
 *
 *								The price is typed in the way the CRM writes an amount (1.234,56, kit.format) and posted as cents. A message to the people of an event is mails of the owner through the outbox of the kernel: the page says
 *								what became of each mail as the outbox says it, and how long the rest needs at the pace the outbox delivers at.
 */

( function( wn, dc ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-workshops' );
	const KEY = 'crm-workshops';
	const MOMENT = /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/;
	const STATES = [ 'draft', 'open', 'full', 'cancelled', 'closed' ];
	const Rules = { editable : [ 'draft', 'open', 'full' ] };

	// The states of an event that has a closing with its invoices
	const INVOICE_STATES = [ 'open', 'full', 'closed' ];
	const FIELDS = [ 'title', 'description', 'location', 'starts_at', 'ends_at', 'capacity', 'signup_until', 'cancel_until', 'price', 'terms', 'image_alt' ];
	const NBSP = ' ';

	// Why a mail of the owner was not queued, as the codes of the answers say it: each has a word, people.reason-<code>
	const REASONS = [ 'session', 'method', 'full', 'invalid', 'conflict', 'unwritable', 'template', 'word', 'address', 'kind', 'busy', 'locks' ];

	// How often the messages of an open card ask the outbox again while mails wait, in seconds
	const WATCH = 15;

	const state = {
		base : '', lang : 'de', countries : [], locales : [], locale : '', rules : { limits : {}, maxPrice : 0, maxCapacity : 0 }, messages : { subject : 120, text : 4000 }, written : {}, said : {}, banner : { bytes : 0, types : [], width : 0, height : 0 },
		events : null, now : '', timezone : '', event : null, draft : null, saved : '', file : null, preview : '', current : '#events', busy : false, mount : null, view : 0, timers : [],
	};

	// The kit of the page that is drawn now: its main region, whether it is still the one shown, the guard of what was not saved
	let inner = null;

	// --- the words and the helpers of the page -----------------------------------------------------------------------------------

	/**
	 *	A word of the page, with %s replaced by the parameters in order: the words of the package are workshops.<key>, and the sentences of its refusals are error.crm_workshops_<code> (the old name of a code is
	 *	workshops_<code> in the scripts of the card)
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
	 *	An element with its attributes and children. A string child is text; nothing is ever parsed as markup
	 *
	 *	@param		{string}	tag
	 *	@param		{Object}	[spec]					class, text, on ({ event : handler }), value, checked and disabled (properties), and any other key as an attribute; false or null leaves one out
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
			else if( key === 'value' || key === 'checked' || key === 'disabled' )
				node[key] = key === 'value' ? String( value ) : value === true;
			else
				node.setAttribute( key, value === true ? '' : String( value ) );
		} );

		children.flat().forEach( function( child ) {
			if( child !== null && child !== undefined && child !== false )
				node.appendChild( typeof child === 'string' ? dc.createTextNode( child ) : child );
		} );

		return node;
	};


	/**
	 *	The characters of a text as a person counts them (a pair of surrogates is one), as the server counts them
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{number}
	 */
	const chars = function( text ) {
		return Array.from( text ).length;
	};


	/**
	 *	A text of one line, as the server keeps it: a line break or a tab a space, the ends trimmed
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{string}
	 */
	const lineOf = function( text ) {
		return String( text ).replace( /[\r\n\t]+/g, ' ' ).trim();
	};


	/**
	 *	A text with paragraphs, as the server keeps it: the line ends made \n, a blank line at most once, the ends trimmed
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{string}
	 */
	const paragraphsOf = function( text ) {
		return String( text ).replace( /\r\n?/g, '\n' ).replace( /\t/g, ' ' ).replace( / +\n/g, '\n' ).replace( /\n{3,}/g, '\n\n' ).trim();
	};

	const money = function() {
		return { format : wn.Nino.crm.format.money, parse : wn.Nino.crm.format.parseMoney };
	};


	/**
	 *	The key of an action of the package in the endpoint: workshops/save is crm-workshops/save
	 *
	 *	@param		{string}	action
	 *
	 *	@return		{string}
	 */
	const named = function( action ) {
		return 'crm-'+ action;
	};

	/**
	 *	Whether the screen that asked is the one that is shown still: the page was not left, and no other screen was drawn since
	 *
	 *	@param		{number}	mine						state.view at the time of the question
	 *
	 *	@return		{boolean}
	 */
	const shown = function( mine ) {
		return inner !== null && inner.alive() === true && state.view === mine;
	};

	/**
	 *	The answer to a question of a screen that was left meanwhile is none: nothing is drawn into a page that shows something else
	 */
	const never = new Promise( function() {} );

	/**
	 *	Say something in the toast
	 *
	 *	@param		{string}	message
	 *	@param		{boolean}	[bad]						A refusal stays longer
	 *
	 *	@return		{void}
	 */
	const toast = function( message, bad ) {
		kit.toast( message, bad );
	};

	/**
	 *	A question with two buttons in a dialog; a screen reader reads its title and the text
	 *
	 *	@param		{Object}	spec						title, text, yes (the word of the button), danger (the yes is a deletion)
	 *
	 *	@return		{Promise}									true for the yes
	 */
	const ask = function( spec ) {
		return kit.ask( Object.assign( { no : t( 'dialog.cancel' ) }, spec ) );
	};

	/**
	 *	The sentence for an answer that failed: the one of its code, with its params; else the word for what was being done
	 *
	 *	@param		{Object}	answer
	 *	@param		{string}	[fallback]			A key of the words of the package, or one of the surface (error.*)
	 *
	 *	@return		{string}
	 */
	const errorText = function( answer, fallback ) {
		return kit.errorText( answer, fallback === undefined ? undefined : ( fallback.startsWith( 'error.' ) === true ? fallback : 'workshops.'+ fallback ) );
	};

	/**
	 *	Tell a person a request failed, unless the page has said already why (the session)
	 *
	 *	@param		{Object}	answer
	 *	@param		{string}	[fallback]
	 *
	 *	@return		{string}									The sentence
	 */
	const failed = function( answer, fallback ) {

		const text = errorText( answer, fallback );

		if( answer.handled !== true )
			toast( text, true );

		return text;
	};

	/**
	 *	Post an action of the package to the endpoint of the CRM
	 *
	 *	@param		{string}	action					eg. workshops/save
	 *	@param		{Object}	[data]
	 *
	 *	@return		{Promise}									{ ok, status, body, handled }; nothing for a screen that was left
	 */
	const api = function( action, data ) {

		const mine = state.view;

		return kit.api( named( action ), data ).then( function( answer ) { return shown( mine ) === true ? answer : never } );
	};

	/**
	 *	The token of the session: the page says it in its data block, and the kit keeps it for its own posts
	 *
	 *	@return		{string}
	 */
	const token = function() {

		const block = dc.getElementById( 'crm-data' );

		try {
			return block === null ? '' : String( JSON.parse( block.textContent ).csrf || '' );
		}
		catch( e ) {
			return '';
		}
	};

	/**
	 *	Post an action with a file: a form with the action, the data (as JSON) and the file in the part file. The kit posts JSON; the picture is the one request of the page that is a form
	 *
	 *	@param		{string}	action
	 *	@param		{Object}	data
	 *	@param		{Object}	file						A File
	 *
	 *	@return		{Promise}									{ ok, status, body, handled }; nothing for a screen that was left
	 */
	const upload = function( action, data, file ) {

		const mine = state.view;
		const form = new wn.FormData();

		form.append( 'action', named( action ) );
		form.append( 'data', JSON.stringify( data || {} ) );
		form.append( 'file', file );

		return wn.fetch( state.base+ '/crm/api', { method : 'POST', credentials : 'same-origin', headers : { 'X-CSRF-Token' : token() }, body : form } ).then( function( response ) {

			return response.json().then( function( body ) { return body }, function() { return null } ).then( function( body ) {
				return { ok : response.status >= 200 && response.status < 300, status : response.status, body : body, handled : false };
			} );
		}, function() {
			return { ok : false, status : 0, body : { code : 'offline' }, handled : false };
		} ).then( function( answer ) { return shown( mine ) === true ? answer : never } );
	};


	// --- the model: pure functions of what they are given ---------------------------------------------------------------------------

	// --- the model: pure functions of what they are given ---------------------------------------------------------------------------

	/**
	 *	The control of the card a field of the endpoint belongs to: the price is typed in a control of its own name and posted as cents
	 *
	 *	@param		{string}	field					A field of a failure of the endpoint
	 *
	 *	@return		{string}
	 */
	const controlOf = function( field ) {
		return field === 'price_cents' ? 'price' : field;
	};


	/**
	 *	Whether a text is a moment as the server reads one: 2026-12-10T18:30, a day that exists, a year from 1970 to 2100
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{boolean}
	 */
	const isMoment = function( text ) {

		const found = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec( String( text ) );

		if( found === null )
			return false;

		const [ year, month, day, hour, minute ] = found.slice( 1 ).map( Number );
		const date = new Date( Date.UTC( year, month - 1, day ) );

		return year >= 1970 && year <= 2100 && date.getUTCMonth() === month - 1 && date.getUTCDate() === day && hour < 24 && minute < 60;
	};


	/**
	 *	The date and the time of a moment, the day written the way the language of the surface writes it: 10.12.2026, 18:30 in German, 12/10/2026, 18:30 in English
	 *
	 *	@param		{string}	moment				2026-12-10T18:30
	 *
	 *	@return		{string}									'' for anything else
	 */
	const momentText = function( moment ) {

		if( typeof moment !== 'string' || MOMENT.test( moment ) === false )
			return '';

		return wn.Nino.crm.format.day( moment.slice( 0, 10 ) )+ ', '+ moment.slice( 11 );
	};


	/**
	 *	When an event is: the begin, and the end behind it - only the time where it is the same day
	 *
	 *	@param		{Object}	event					starts_at and ends_at
	 *
	 *	@return		{string}									The words for an event without a begin
	 */
	const whenText = function( event ) {

		if( typeof event.starts_at !== 'string' || event.starts_at === '' )
			return t( 'list.nodate' );

		if( typeof event.ends_at !== 'string' || event.ends_at === '' )
			return momentText( event.starts_at );

		if( event.ends_at.slice( 0, 10 ) === event.starts_at.slice( 0, 10 ) )
			return momentText( event.starts_at )+ '–'+ event.ends_at.slice( 11 );

		return momentText( event.starts_at )+ ' – '+ momentText( event.ends_at );
	};


	/**
	 *	The people of an event in a line: how many are confirmed against the seats, and how many wait
	 *
	 *	@param		{Object}	event						capacity, confirmed and waiting
	 *
	 *	@return		{string}
	 */
	const seatsLine = function( event ) {

		const confirmed = event.confirmed || 0;
		const waiting = event.waiting || 0;
		const seats = event.capacity === null || event.capacity === undefined ? t( 'people.line-open', confirmed ) : t( 'people.line', confirmed, event.capacity );

		return waiting > 0 ? seats+ ' · '+ t( 'people.line-waiting', waiting ) : seats;
	};


	/**
	 *	A moment given in seconds, in the zone of the event and the language of the page
	 *
	 *	@param		{number|null}	seconds
	 *	@param		{string}			zone
	 *
	 *	@return		{string}
	 */
	const stampText = function( seconds, zone ) {

		if( seconds === null || seconds === undefined )
			return '';

		try {
			return new Intl.DateTimeFormat( state.lang, { dateStyle : 'short', timeStyle : 'short', timeZone : zone } ).format( new Date( seconds * 1000 ) );
		}
		catch( e ) {
			return new Date( seconds * 1000 ).toISOString().slice( 0, 16 ).replace( 'T', ' ' );
		}
	};


	/**
	 *	A price in words: the amount in the way the CRM writes one and the euro sign, or the word for no price
	 *
	 *	@param		{number}	cents
	 *
	 *	@return		{string}
	 */
	const priceText = function( cents ) {
		return cents === 0 ? t( 'price.free' ) : money().format( cents, '' )+ NBSP+ '€';
	};


	/**
	 *	The route of a hash
	 *
	 *	@param		{string}	hash
	 *
	 *	@return		{Object}									view: list, event, new or checkin; uid for an event
	 */
	const routeOf = function( hash ) {

		const found = /^#event-([a-z2-7]{16})$/.exec( String( hash ) );

		if( found !== null )
			return { view : 'event', uid : found[1] };

		const checkin = /^#checkin-([a-z2-7]{16})$/.exec( String( hash ) );

		if( checkin !== null )
			return { view : 'checkin', uid : checkin[1] };

		return String( hash ) === '#new' ? { view : 'new', uid : '' } : { view : 'list', uid : '' };
	};


	/**
	 *	The card of an event as the strings of its controls
	 *
	 *	@param		{Object}	[event]				An event as the endpoint answers it; none for a new one
	 *
	 *	@return		{Object}
	 */
	const draftOf = function( event ) {

		const e = event || {};

		return {
			uid            : e.uid || '',
			title          : e.title || '',
			description    : e.description || '',
			location       : e.location || '',
			starts_at      : e.starts_at || '',
			ends_at        : e.ends_at || '',
			capacity       : e.capacity === null || e.capacity === undefined ? '' : String( e.capacity ),
			signup_until   : e.signup_until || '',
			cancel_until   : e.cancel_until || '',
			price          : money().format( e.price_cents || 0, '' ),
			terms          : e.terms || '',
			image_alt      : e.image_alt || '',
		};
	};


	/**
	 *	What a card posts, and the first thing wrong with it: the rules of Rules.php, in the order of the card
	 *
	 *	@param		{Object}	draft
	 *
	 *	@return		{Object}									data (what to post) and error (null, or field, key and params of the word that says what is wrong)
	 */
	const payloadOf = function( draft ) {

		const limits = state.rules.limits;
		const fail = function( field, key, ...params ) { return { data : null, error : { field : field, key : key, params : params } } };
		const data = { uid : draft.uid };

		data.title = lineOf( draft.title );

		if( data.title === '' )
			return fail( 'title', 'error.crm_workshops_title_missing' );

		if( chars( data.title ) > limits.title )
			return fail( 'title', 'error.crm_workshops_text_long', limits.title );

		data.description = paragraphsOf( draft.description );

		if( chars( data.description ) > limits.description )
			return fail( 'description', 'error.crm_workshops_text_long', limits.description );

		data.location = lineOf( draft.location );

		if( chars( data.location ) > limits.location )
			return fail( 'location', 'error.crm_workshops_text_long', limits.location );

		for( const field of [ 'starts_at', 'ends_at' ] ) {

			if( draft[field] !== '' && isMoment( draft[field] ) === false )
				return fail( field, 'error.crm_workshops_moment_invalid' );

			data[field] = draft[field] === '' ? null : draft[field];
		}

		const seats = String( draft.capacity ).trim();

		if( seats !== '' && ( /^\d{1,12}$/.test( seats ) === false || Number( seats ) < 1 || Number( seats ) > state.rules.maxCapacity ) )
			return fail( 'capacity', 'error.crm_workshops_capacity_invalid', state.rules.maxCapacity );

		data.capacity = seats === '' ? null : Number( seats );

		for( const field of [ 'signup_until', 'cancel_until' ] ) {

			if( draft[field] !== '' && isMoment( draft[field] ) === false )
				return fail( field, 'error.crm_workshops_moment_invalid' );

			data[field] = draft[field] === '' ? null : draft[field];
		}

		const text = String( draft.price ).trim();
		const cents = text === '' ? 0 : money().parse( text );

		if( cents === null || cents < 0 || cents > state.rules.maxPrice )
			return fail( 'price', 'error.crm_workshops_price_invalid' );

		data.price_cents = cents;

		data.terms = paragraphsOf( draft.terms );

		if( chars( data.terms ) > limits.terms )
			return fail( 'terms', 'error.crm_workshops_text_long', limits.terms );

		data.image_alt = lineOf( draft.image_alt );

		if( chars( data.image_alt ) > limits.image_alt )
			return fail( 'image_alt', 'error.crm_workshops_text_long', limits.image_alt );

		for( const field of [ 'ends_at', 'signup_until', 'cancel_until' ] )
			if( data[field] !== null && data.starts_at === null )
				return fail( field, 'error.crm_workshops_moment_needs_start' );

		if( data.ends_at !== null && data.ends_at < data.starts_at )
			return fail( 'ends_at', 'error.crm_workshops_end_before_start' );

		if( data.signup_until !== null && data.signup_until > data.starts_at )
			return fail( 'signup_until', 'error.crm_workshops_signup_after_start' );

		if( data.cancel_until !== null && data.cancel_until > data.starts_at )
			return fail( 'cancel_until', 'error.crm_workshops_cancel_after_start' );

		if( data.uid === '' )
			delete data.uid;

		return { data : data, error : null };
	};


	/**
	 *	Whether a card was changed since it was read or saved
	 *
	 *	@param		{Object}	draft
	 *	@param		{string}	saved					JSON of the draft then
	 *	@param		{*}				file					A picture chosen for an event that is not made yet
	 *
	 *	@return		{boolean}
	 */
	const changed = function( draft, saved, file ) {
		return draft !== null && ( JSON.stringify( draft ) !== saved || file !== null );
	};


	/**
	 *	The events of the list, in the two groups the endpoint ordered them in
	 *
	 *	@param		{Array}		events
	 *
	 *	@return		{Object}									upcoming and past, each in the order given
	 */
	const groupsOf = function( events ) {
		return { upcoming : events.filter( function( event ) { return event.past !== true } ), past : events.filter( function( event ) { return event.past === true } ) };
	};


	/**
	 *	The word of the action that moves an event to a state
	 *
	 *	@param		{string}	from
	 *	@param		{string}	to
	 *
	 *	@return		{string}									The key of the word
	 */
	const actionKey = function( from, to ) {
		return 'action.'+ to;
	};


	// --- the views --------------------------------------------------------------------------------------------------------------------

	// --- the views --------------------------------------------------------------------------------------------------------------------

	/**
	 *	Put a view into the page: its nodes replace the old ones and the focus goes to its heading
	 *
	 *	@param		{Array}		nodes
	 *	@param		{Object}	[focus]					The node that takes the focus; the first h1 by default
	 *
	 *	@return		{void}
	 */
	const show = function( nodes, focus ) {

		// The main region is emptied and shown as ready: the page said it was loading
		inner.reveal();

		// Everything of the package is in one box, which its style sheet scopes its rules to: the page is the surface's, shared with the other apps
		const box = el( 'div', { class : 'ws-app' } );

		nodes.forEach( function( node ) { box.appendChild( node ) } );
		state.mount.appendChild( box );

		const target = focus || state.mount.querySelector( 'h1' );

		if( target !== null && target !== undefined )
			target.focus( { preventScroll : true } );
	};


	/**
	 *	The head of a view: the way back, the heading and what stands beside it
	 *
	 *	@param		{string}	title
	 *	@param		{Object|null}	back				href and text of the way back to the list; null where the view is the list: the way back is the one to the CRM
	 *	@param		{Array}		[beside]				Nodes
	 *
	 *	@return		{Object}
	 */
	const head = function( title, back, beside ) {

		return el( 'header', { class : 'ws-top' },
			el( 'a', { class : 'ws-back', href : back === null ? state.base+ '/crm' : back.href, text : back === null ? t( 'nav.back' ) : back.text } ),
			el( 'h1', { tabindex : '-1', text : title } ),
			el( 'div', { class : 'ws-beside' }, beside || [] )
		);
	};


	/**
	 *	The chip of a state
	 *
	 *	@param		{string}	value
	 *
	 *	@return		{Object}
	 */
	const stateChip = function( value ) {
		return el( 'span', { class : 'badge ws-state ws-state-'+ ( STATES.includes( value ) ? value : 'draft' ), text : t( 'state.'+ value ) } );
	};


	/**
	 *	The row of an event in the list
	 *
	 *	@param		{Object}	event
	 *
	 *	@return		{Object}
	 */
	const itemOf = function( event ) {

		const where = event.location === '' ? [] : [ event.location ];
		const thumb = event.thumb === '' ? el( 'span', { class : 'ws-thumb ws-thumb-none', 'aria-hidden' : 'true' } ) : el( 'img', { class : 'ws-thumb', src : event.thumb, alt : '', loading : 'lazy' } );

		return el( 'li', null, el( 'a', { class : 'ws-item', href : '#event-'+ event.uid },
			thumb,
			el( 'span', { class : 'ws-main' },
				el( 'span', { class : 'ws-title', text : event.title } ),
				el( 'span', { class : 'ws-meta', text : [ whenText( event ) + ( event.timezone !== undefined && event.timezone !== state.timezone ? ' ('+ event.timezone+ ')' : '' ) ].concat( where ).join( ' · ' ) } ),
				el( 'span', { class : 'ws-meta', text : seatsLine( event )+ ' · '+ priceText( event.price_cents ) } )
			),
			stateChip( event.state )
		) );
	};


	/**
	 *	The list of the events: the upcoming, then the past
	 *
	 *	@return		{void}
	 */
	const renderList = function() {

		state.current = '#events';
		state.draft = null;
		state.event = null;
		state.file = null;

		const groups = groupsOf( state.events || [] );
		const sections = [];

		const group = function( key, events ) {
			return events.length === 0 ? null : el( 'section', { class : 'ws-group', 'aria-labelledby' : 'ws-h-'+ key },
				el( 'h2', { id : 'ws-h-'+ key, class : 'ws-h', text : t( 'list.'+ key ) } ),
				el( 'ul', { class : 'ws-list' }, events.map( itemOf ) )
			);
		};

		sections.push( group( 'upcoming', groups.upcoming ), group( 'past', groups.past ) );

		if( state.events !== null && state.events.length === 0 )
			sections.push( el( 'p', { class : 'ws-empty card pad', text : t( 'list.empty' ) } ) );

		show( [
			head( t( 'list.title' ), null, [ el( 'a', { class : 'btn primary ws-new', href : '#new', text : t( 'list.new' ) } ) ] ),
			el( 'p', { class : 'state-note ws-status', id : 'ws-status', role : 'status', text : state.events === null ? t( 'list.loading' ) : '' } ),
		].concat( sections.filter( function( node ) { return node !== null } ) ) );
	};


	/**
	 *	A labelled control with its hint and the place for what is wrong with it
	 *
	 *	@param		{string}	name						The field: also the id of the control (ws-<name>)
	 *	@param		{Object}	control
	 *	@param		{Object}	[options]				hint, count (the longest text), label (a word of its own)
	 *
	 *	@return		{Object}
	 */
	const fieldOf = function( name, control, options ) {

		const opts = options || {};
		const describedBy = [ 'ws-err-'+ name ];
		const nodes = [ el( 'label', { for : 'ws-'+ name, text : t( 'field.'+ name ) } ), control ];

		if( opts.hint !== undefined ) {
			describedBy.unshift( 'ws-hint-'+ name );
			nodes.splice( 1, 0, el( 'span', { class : 'state-note ws-hint', id : 'ws-hint-'+ name, text : opts.hint } ) );
		}

		if( opts.count !== undefined ) {

			const count = el( 'span', { class : 'state-note ws-count', id : 'ws-count-'+ name } );
			const show = function() {
				const length = chars( control.value );

				count.textContent = t( 'field.count', length, opts.count );
				count.classList.toggle( 'bad', length > opts.count );
			};

			control.addEventListener( 'input', show );
			show();
			describedBy.push( 'ws-count-'+ name );
			nodes.push( count );
		}

		control.setAttribute( 'aria-describedby', describedBy.join( ' ' ) );
		nodes.push( el( 'span', { class : 'state-note bad ws-err', id : 'ws-err-'+ name, role : 'alert' } ) );

		return el( 'div', { class : 'ws-field ws-field-'+ name }, nodes );
	};


	/**
	 *	Say what is wrong with a field: the sentence at the field, the field marked and the focus on it
	 *
	 *	@param		{Object}	form
	 *	@param		{string}	field
	 *	@param		{string}	text
	 *
	 *	@return		{void}
	 */
	const flag = function( form, field, text ) {

		const control = form.querySelector( '#ws-'+ field );
		const note = form.querySelector( '#ws-err-'+ field );

		if( control === null || note === null )
			return;

		note.textContent = text;
		control.classList.add( 'err' );
		control.setAttribute( 'aria-invalid', 'true' );
		control.focus();
	};


	/**
	 *	Take every sentence of what was wrong off the card
	 *
	 *	@param		{Object}	form
	 *
	 *	@return		{void}
	 */
	const unflag = function( form ) {

		form.querySelectorAll( '.ws-err' ).forEach( function( note ) { note.textContent = '' } );
		form.querySelectorAll( '.err' ).forEach( function( control ) {
			control.classList.remove( 'err' );
			control.removeAttribute( 'aria-invalid' );
		} );
	};


	/**
	 *	Read the controls of the card into the draft
	 *
	 *	@param		{Object}	form
	 *
	 *	@return		{Object}									The draft
	 */
	const read = function( form ) {

		const draft = Object.assign( {}, state.draft );

		FIELDS.forEach( function( name ) {

			const control = form.querySelector( '#ws-'+ name );

			if( control !== null )
				draft[name] = control.value;
		} );

		return draft;
	};


	/**
	 *	The size of a picture as the browser shows it (a photograph that was taken on its side is measured upright), and its data address for a preview
	 *
	 *	@param		{Object}	file					A File
	 *
	 *	@return		{Promise}									{ url, width, height }; the size is 0 where the browser cannot read the picture - the server then decides
	 */
	const measure = function( file ) {

		return new Promise( function( resolve ) {

			const reader = new wn.FileReader();

			reader.addEventListener( 'load', function() {

				const url = String( reader.result );
				const image = new wn.Image();

				image.addEventListener( 'load', function() { resolve( { url : url, width : image.naturalWidth, height : image.naturalHeight } ) } );
				image.addEventListener( 'error', function() { resolve( { url : url, width : 0, height : 0 } ) } );
				image.src = url;
			} );
			reader.addEventListener( 'error', function() { resolve( { url : '', width : 0, height : 0 } ) } );
			reader.readAsDataURL( file );
		} );
	};


	/**
	 *	The banner block of a card: the picture, the buttons that choose or take it away, what is allowed
	 *
	 *	@param		{Object|null}	event			The event; none for a card that is new
	 *	@param		{Object}			form
	 *
	 *	@return		{Object}
	 */
	const bannerOf = function( event, form ) {

		const images = event === null ? [] : event.images;
		const medium = images.find( function( image ) { return image.width === 840 } ) || images[0];
		const url = state.preview !== '' ? state.preview : ( medium === undefined ? '' : medium.url );
		const has = url !== '';
		const note = el( 'p', { class : 'state-note', id : 'ws-banner-state', role : 'status' } );
		const input = el( 'input', { type : 'file', class : 'file', id : 'ws-file', accept : state.banner.types.join( ',' ), 'aria-describedby' : 'ws-banner-hint ws-banner-state' } );

		const choose = function() {

			const file = input.files !== null && input.files.length > 0 ? input.files[0] : null;

			input.value = '';

			if( file === null )
				return;

			if( state.banner.types.includes( file.type ) === false ) {
				note.textContent = t( 'error.crm_workshops_image_type' );
				return;
			}

			if( state.banner.bytes > 0 && file.size > state.banner.bytes ) {
				note.textContent = t( 'error.crm_workshops_image_large', Math.floor( state.banner.bytes / 1048576 ) );
				return;
			}

			note.textContent = '';

			// The size is checked here as the server checks it: a picture that is too small is said at the field and not sent
			measure( file ).then( function( found ) {

				if( found.width > 0 && ( found.width < state.banner.width || found.height < state.banner.height ) ) {
					note.textContent = t( 'error.crm_workshops_image_small', state.banner.width, state.banner.height );
					return;
				}

				// An event that is not made yet keeps the picture until it is saved; the card shows it
				if( event === null ) {
					state.file = file;
					state.preview = found.url;
					renderEvent( null, true );
					return;
				}

				note.textContent = t( 'banner.saving' );
				upload( 'workshops/image', { uid : event.uid }, file ).then( function( answer ) {

					if( answer.ok !== true ) {
						note.textContent = failed( answer, 'error.request' );
						return;
					}

					replaceInList( answer.body.event );
					toast( t( 'banner.saved' ) );
					renderEvent( answer.body.event, true );
				} );
			} );
		};

		input.addEventListener( 'change', choose );

		const actions = el( 'div', { class : 'actions' }, el( 'label', { class : 'btn', text : t( has === true ? 'banner.replace' : 'banner.choose' ) }, input ) );

		if( has === true )
			actions.appendChild( el( 'button', { type : 'button', class : 'btn danger', id : 'ws-banner-remove', text : t( 'banner.remove' ), on : { click : function() {

				if( event === null || images.length === 0 ) {
					state.file = null;
					state.preview = '';
					renderEvent( event, true );
					return;
				}

				api( 'workshops/image-remove', { uid : event.uid } ).then( function( answer ) {

					if( answer.ok !== true ) {
						note.textContent = failed( answer, 'error.request' );
						return;
					}

					replaceInList( answer.body.event );
					toast( t( 'banner.removed' ) );
					renderEvent( answer.body.event, true );
				} );
			} } } ) );

		return el( 'div', { class : 'ws-banner-block' },
			el( 'div', { class : 'ws-frame' }, has === true ? el( 'img', { class : 'ws-banner', src : url, alt : state.draft.image_alt } ) : el( 'span', { class : 'ws-frame-none', text : t( 'banner.none' ) } ) ),
			el( 'p', { class : 'state-note', id : 'ws-banner-hint', text : t( 'banner.hint', state.banner.width, state.banner.height, Math.floor( state.banner.bytes / 1048576 ) ) } ),
			actions,
			note
		);
	};


	/**
	 *	The actions of a card that exists: the state it may go to, a copy, the deletion of a draft
	 *
	 *	@param		{Object}	event
	 *	@param		{Object}	form
	 *
	 *	@return		{Object}
	 */
	const stateBar = function( event, form ) {

		const bar = el( 'section', { id : 'ws-state-card', class : 'card pad', 'aria-labelledby' : 'ws-h-state' },
			el( 'h2', { id : 'ws-h-state', class : 'ws-h', text : t( 'card.state' ) } ),
			el( 'p', { class : 'ws-state-now' }, stateChip( event.state ), ' ', el( 'span', { class : 'state-note ws-state-hint', text : t( 'state.hint-'+ event.state ) } ) )
		);
		const actions = el( 'div', { class : 'actions ws-actions' } );

		event.next.forEach( function( to ) {

			const heavy = to === 'cancelled';

			actions.appendChild( el( 'button', { type : 'button', class : 'btn'+ ( to === 'open' ? ' primary' : ( to === 'cancelled' ? ' danger' : '' ) ), 'data-to' : to, text : t( actionKey( event.state, to ) ), on : { click : function() {

				const go = function() { move( event, to, form ) };

				if( heavy === true )
					ask( { title : t( 'confirm.'+ to+ '-title' ), text : t( 'confirm.'+ to ), yes : t( actionKey( event.state, to ) ), danger : true } ).then( function( yes ) { if( yes === true ) go() } );
				else
					go();
			} } } ) );
		} );

		if( [ 'open', 'full', 'closed' ].includes( event.state ) === true )
			actions.appendChild( el( 'a', { class : 'btn', id : 'ws-checkin-open', href : '#checkin-'+ event.uid, text : t( 'checkin.open' ) } ) );

		actions.appendChild( el( 'button', { type : 'button', class : 'btn', id : 'ws-duplicate', text : t( 'action.duplicate' ), on : { click : function() { duplicate( event, form ) } } } ) );

		if( event.state === 'draft' )
			actions.appendChild( el( 'button', { type : 'button', class : 'btn danger', id : 'ws-delete', text : t( 'action.delete' ), on : { click : function() {
				ask( { title : t( 'confirm.delete-title' ), text : t( 'confirm.delete' ), yes : t( 'action.delete' ), danger : true } ).then( function( yes ) { if( yes === true ) remove( event ) } );
			} } } ) );

		bar.appendChild( actions );

		return bar;
	};


	/**
	 *	The chip of the state of a participant, with the place on the waiting list
	 *
	 *	@param		{Object}	person
	 *
	 *	@return		{Object}
	 */
	const personChip = function( person ) {
		return el( 'span', { class : 'badge ws-person-state ws-person-'+ person.state, text : t( 'person.'+ person.state )+ ( person.position === null ? '' : ' '+ person.position ) } );
	};


	/**
	 *	The name of a country in the language of the page
	 *
	 *	@param		{string}	code
	 *
	 *	@return		{string}
	 */
	const countryText = function( code ) {

		try {
			return new Intl.DisplayNames( [ state.lang ], { type : 'region' } ).of( code ) || code;
		}
		catch( e ) {
			return code;
		}
	};


	/**
	 *	What a participant adds to the line under the name: the time, who made the sign-up, the client in the CRM and what the form said besides
	 *
	 *	@param		{Object}	person
	 *	@param		{Object}	event
	 *
	 *	@return		{Array}										Nodes
	 */
	const personMeta = function( person, event ) {

		const bits = [];
		const at = person.state === 'cancelled' ? person.cancelled_at : ( person.completed_at === null ? person.created_at : person.completed_at );

		bits.push( el( 'span', { text : t( 'person.at-'+ person.state, stampText( at, event.timezone ) ) } ) );

		if( person.by === 'owner' )
			bits.push( el( 'span', { text : t( 'person.by-owner' ) } ) );

		if( person.by === 'onsite' )
			bits.push( el( 'span', { text : t( 'person.by-onsite' ) } ) );

		if( person.attended_at !== null && person.attended_at !== undefined )
			bits.push( el( 'span', { class : 'badge ws-person-attended', text : t( 'person.attended' ) } ) );

		if( person.state === 'cancelled' && person.cancelled_by !== null )
			bits.push( el( 'span', { text : t( 'person.cancelled-by-'+ person.cancelled_by ) } ) );

		if( person.client !== null )
			bits.push( person.client.found === true && person.client.id !== null
				? el( 'a', { class : 'ws-person-client', href : state.base+ '/crm#client-'+ person.client.id, text : t( 'person.client', person.client.number ) } )
				: el( 'span', { class : 'ws-person-client', text : t( 'person.client-gone', person.client.number ) } ) );

		if( person.client !== null && person.client.found === true && person.client.active === false )
			bits.push( el( 'span', { class : 'badge ws-person-flag', text : t( 'person.client-inactive' ) } ) );

		if( person.client !== null && person.client.found === true && person.client.ready === false )
			bits.push( el( 'span', { class : 'badge ws-person-flag', text : t( 'person.client-incomplete' ) } ) );

		const fields = Object.keys( person.form );

		if( fields.length > 0 )
			bits.push( el( 'span', { class : 'ws-person-form' }, t( 'person.form' ), ' ', fields.map( function( field ) {
				return t( 'person.field-'+ field )+ ': '+ ( field === 'country' ? countryText( person.form[field] ) : person.form[field] );
			} ).join( ' · ' ) ) );

		return bits;
	};


	/**
	 *	The people of an event as a card: the numbers, the list - the confirmed, the waiting list, the people that have not finished, the cancelled - and the form that gives a seat.
	 *	The list comes from the endpoint when the card is drawn and again after each thing done here; the mail checkbox says whether the person is told of what is done to them
	 *
	 *	@param		{Object}	event
	 *
	 *	@return		{Object}									The section
	 */
	const peopleOf = function( event ) {

		const section = el( 'section', { id : 'ws-people', class : 'card pad ws-people', 'aria-labelledby' : 'ws-h-people' } );
		const sum = el( 'p', { class : 'ws-people-sum', id : 'ws-people-sum', role : 'status', text : t( 'people.loading' ) } );
		const list = el( 'ul', { class : 'ws-people-list', id : 'ws-people-list' } );
		const mail = el( 'input', { type : 'checkbox', id : 'ws-people-mail', checked : true } );
		// The box is on by default, so that the reset of the form after an add puts it back on (the property alone would be taken back to the attribute, which is off)
		mail.defaultChecked = true;
		const add = el( 'form', { id : 'ws-people-add', class : 'ws-people-add', novalidate : true } );
		const open = event.state === 'open' || event.state === 'full';

		const pfield = function( name, control, extra ) {
			control.setAttribute( 'aria-describedby', 'ws-err-p-'+ name );
			return el( 'div', { class : 'ws-field ws-field-p-'+ name }, el( 'label', { for : 'ws-p-'+ name, text : t( 'people.'+ name ) } ), control, el( 'span', { class : 'state-note bad ws-err', id : 'ws-err-p-'+ name, role : 'alert' } ), extra || null );
		};
		const input = function( name, type, extra ) {
			return el( 'input', Object.assign( { type : type || 'text', id : 'ws-p-'+ name, name : name, autocomplete : 'off', disabled : open === false }, extra || {} ) );
		};
		const country = el( 'select', { id : 'ws-p-country', name : 'country', disabled : open === false } );
		const language = el( 'select', { id : 'ws-p-locale', name : 'locale', disabled : open === false } );

		state.locales.forEach( function( code ) {
			let name = code;
			try { name = new Intl.DisplayNames( [ state.lang ], { type : 'language' } ).of( code.replace( '_', '-' ) ) || code } catch( e ) { name = code }
			language.appendChild( el( 'option', { value : code, text : name, selected : code === state.locale } ) );
		} );

		state.countries.forEach( function( code ) { country.appendChild( el( 'option', { value : code, text : countryText( code ), selected : code === 'DE' } ) ) } );

		const apply = function( body ) {

			if( body === null || typeof body !== 'object' || Array.isArray( body.participants ) === false ) {
				sum.textContent = t( 'people.error' );
				return;
			}

			section.dataset.count = String( body.participants.length );
			sum.textContent = t( 'people.sum', body.counts.confirmed, body.capacity === null ? t( 'people.no-limit' ) : body.capacity, body.counts.waiting, body.counts.pending );

			while( list.firstChild !== null )
				list.removeChild( list.firstChild );

			if( body.participants.length === 0 )
				list.appendChild( el( 'li', { class : 'ws-people-none', text : t( 'people.none' ) } ) );

			body.participants.forEach( function( person ) { list.appendChild( rowOf( person, body ) ) } );

			// The state of an open event follows the seats - full with the last one, open again with a free one: the chips of the card say what it is now
			if( body.state !== event.state && ( body.state === 'open' || body.state === 'full' ) && ( event.state === 'open' || event.state === 'full' ) ) {

				event.state = body.state;

				state.mount.querySelectorAll( '.ws-state' ).forEach( function( chip ) {
					chip.className = 'badge ws-state ws-state-'+ body.state;
					chip.textContent = t( 'state.'+ body.state );
				} );

				const hint = state.mount.querySelector( '.ws-state-hint' );

				if( hint !== null )
					hint.textContent = t( 'state.hint-'+ body.state );
			}

			if( state.events !== null ) {
				const at = state.events.findIndex( function( each ) { return each.uid === event.uid } );

				if( at >= 0 )
					Object.assign( state.events[at], { state : body.state, confirmed : body.counts.confirmed, waiting : body.counts.waiting } );
			}
		};

		// One request at a time from this card: a second click or key while one runs would post the same form again
		let busy = false;

		const hold = function( on ) {

			busy = on;
			section.setAttribute( 'aria-busy', on === true ? 'true' : 'false' );
			section.querySelectorAll( 'button' ).forEach( function( one ) { one.disabled = on === true || ( one.id === 'ws-people-submit' && open === false ) } );
		};

		const run = function( action, extra, done ) {

			if( busy === true )
				return Promise.resolve( { ok : false, status : 0, body : null, handled : true } );

			hold( true );

			return api( action, Object.assign( { uid : event.uid, mail : mail.checked }, extra || {} ) ).then( function( answer ) {

				hold( false );

				if( answer.ok !== true ) {

					// The address belongs to several clients: the card asks which, in the form - no toast, nothing went wrong
					if( answer.body !== null && typeof answer.body === 'object' && answer.body.code === 'crm_workshops_client_ambiguous' )
						return answer;

					failed( answer );
					madeNote( answer );

					return answer;
				}

				apply( answer.body );

				// The toast says what happened: a person that was to be told and was not, is said with the reason
				// The reason comes as a code and is said in the words of the surface
				const why = t( REASONS.includes( answer.body.reason_code ) === true ? 'people.reason-'+ answer.body.reason_code : 'people.reason-invalid' );

				if( mail.checked === true && answer.body.mailed === 0 && answer.body.reason_code !== '' )
					toast( t( 'people.not-mailed', t( done, answer.body.moved || 0 ), why ), true );
				else
					toast( t( done, answer.body.moved || 0 ) );

				return answer;
			} );
		};

		// A client that was made for a person whose seat was then refused is a client of the CRM with no registration: the card says so, with the link to it
		const made = el( 'p', { class : 'state-note ws-people-made', id : 'ws-people-made', role : 'status', hidden : true } );

		const madeNote = function( answer ) {

			const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};

			if( body.client_made === null || typeof body.client_made !== 'object' )
				return;

			while( made.firstChild !== null )
				made.removeChild( made.firstChild );

			made.appendChild( dc.createTextNode( t( 'people.client-made' )+ ' ' ) );
			made.appendChild( el( 'a', { class : 'ws-person-client', href : state.base+ '/crm#client-'+ Number( body.client_made.id ), text : t( 'person.client', String( body.client_made.number ) ) } ) );
			made.hidden = false;
		};

		// Which client a person is where the address belongs to several: the owner chooses one of them or a new one, and the next post carries the word
		const choice = el( 'fieldset', { class : 'ws-people-choice', id : 'ws-people-choice', hidden : true } );

		const choose = function( clients ) {

			while( choice.firstChild !== null )
				choice.removeChild( choice.firstChild );

			choice.appendChild( el( 'legend', { text : t( 'people.choose' ) } ) );

			clients.forEach( function( one, at ) {

				const label = [ String( one.number ), String( one.name ), String( one.company ) ].filter( function( bit ) { return bit !== '' } ).join( ' · ' );

				choice.appendChild( el( 'label', { class : 'ws-radio', for : 'ws-p-client-'+ at }, el( 'input', { type : 'radio', name : 'client', value : String( Number( one.id ) ), id : 'ws-p-client-'+ at } ), el( 'span', { text : label } ) ) );
			} );

			choice.appendChild( el( 'label', { class : 'ws-radio', for : 'ws-p-client-new' }, el( 'input', { type : 'radio', name : 'client', value : 'new', id : 'ws-p-client-new' } ), el( 'span', { text : t( 'people.choose-new' ) } ) ) );
			choice.appendChild( el( 'span', { class : 'state-note bad ws-err', id : 'ws-err-p-client', role : 'alert' } ) );
			choice.hidden = false;

			const first = choice.querySelector( 'input' );

			if( first !== null )
				first.focus();
		};

		const unchoose = function() {

			while( choice.firstChild !== null )
				choice.removeChild( choice.firstChild );

			choice.hidden = true;
		};

		const button = function( text, name, person, handler, danger ) {
			return el( 'button', { type : 'button', class : 'btn'+ ( danger === true ? ' danger' : '' ), 'data-do' : name, 'aria-label' : text+ ': '+ ( person.name === '' ? person.email : person.name ), text : text, on : { click : handler } } );
		};

		const rowOf = function( person ) {

			const actions = el( 'span', { class : 'ws-person-actions' } );

			if( open === true && person.state !== 'cancelled' ) {

				if( person.state === 'waiting' )
					actions.appendChild( button( t( 'people.promote' ), 'promote', person, function() { run( 'workshops/participant-promote', { id : person.id }, 'people.promoted' ) } ) );


				actions.appendChild( button( t( 'people.cancel' ), 'cancel', person, function() {
					ask( { title : t( 'people.cancel-title' ), text : t( 'people.cancel-text' ), yes : t( 'people.cancel' ), danger : true } ).then( function( yes ) {
						if( yes === true )
							run( 'workshops/participant-cancel', { id : person.id }, 'people.cancelled' );
					} );
				}, true ) );
			}

			return el( 'li', { class : 'ws-person ws-person-row-'+ person.state, 'data-id' : person.id },
				el( 'span', { class : 'ws-person-main' },
					el( 'span', { class : 'ws-title', text : person.name === '' ? t( 'people.no-name' ) : person.name } ),
					el( 'span', { class : 'ws-meta ws-person-mail', text : person.email } )
				),
				personChip( person ),
				el( 'span', { class : 'ws-meta ws-person-meta' }, personMeta( person, event ) ),
				actions
			);
		};

		add.appendChild( el( 'h3', { class : 'ws-h', text : t( 'people.add' ) } ) );
		add.appendChild( el( 'div', { class : 'ws-people-fields' }, pfield( 'email', input( 'email', 'email', { autocomplete : 'off', maxlength : String( 160 ) } ) ), pfield( 'name', input( 'name', 'text', { maxlength : String( 120 ) } ) ) ) );
		add.appendChild( el( 'details', { class : 'ws-people-more' },
			el( 'summary', { text : t( 'people.more' ) } ),
			el( 'div', { class : 'ws-people-fields' },
				pfield( 'company', input( 'company', 'text', { maxlength : '120' } ) ),
				pfield( 'street', input( 'street', 'text', { maxlength : '120' } ) ),
				pfield( 'zip', input( 'zip', 'text', { maxlength : '12' } ) ),
				pfield( 'city', input( 'city', 'text', { maxlength : '80' } ) ),
				pfield( 'country', country )
			)
		) );
		if( state.locales.length > 1 )
			add.appendChild( pfield( 'locale', language ) );

		add.appendChild( choice );
		add.appendChild( el( 'div', { class : 'actions ws-people-bar' },
			el( 'label', { class : 'ws-radio', for : 'ws-people-mail' }, mail, el( 'span', { text : t( 'people.mail' ) } ) ),
			el( 'button', { type : 'submit', class : 'btn primary', id : 'ws-people-submit', text : t( 'people.add-do' ), disabled : open === false } )
		) );

		add.addEventListener( 'submit', function( submit ) {

			submit.preventDefault();

			if( busy === true )
				return;

			unflag( add );
			made.hidden = true;

			const data = {};

			[ 'email', 'name', 'company', 'street', 'zip', 'city', 'country', 'locale' ].forEach( function( name ) { const control = add.querySelector( '#ws-p-'+ name ); if( control !== null ) data[name] = control.value.trim() } );

			if( data.email === '' ) {
				flag( add, 'p-email', t( 'people.email-missing' ) );
				return;
			}

			// The word of the owner where the address belongs to several clients: one of them, or new
			if( choice.hidden === false ) {

				const picked = Array.from( choice.querySelectorAll( 'input' ) ).find( function( one ) { return one.checked === true } ) ?? null;

				if( picked === null ) {
					choice.querySelector( '#ws-err-p-client' ).textContent = t( 'people.choose-missing' );
					return;
				}

				data.client = picked.value;
			}

			run( 'workshops/participant-add', data, 'people.added' ).then( function( answer ) {

				if( answer.ok === true ) {
					add.reset();
					unchoose();
					return;
				}

				const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};

				if( body.code === 'crm_workshops_client_ambiguous' && Array.isArray( body.clients ) === true ) {
					choose( body.clients );
					return;
				}

				if( typeof body.field === 'string' && body.field !== '' )
					flag( add, 'p-'+ body.field, errorText( answer ) );
			} );
		} );

		// A new address is a new question: what was chosen for the one before is not chosen for it
		add.querySelector( '#ws-p-email' ).addEventListener( 'input', unchoose );

		section.appendChild( el( 'h2', { id : 'ws-h-people', class : 'ws-h', text : t( 'people.title' ) } ) );
		section.appendChild( sum );
		section.appendChild( list );
		section.appendChild( made );
		section.appendChild( add );

		if( open === false )
			section.appendChild( el( 'p', { class : 'state-note', text : t( 'people.closed' ) } ) );

		api( 'workshops/participants', { uid : event.uid } ).then( function( answer ) {

			if( answer.ok !== true ) {
				sum.textContent = failed( answer, 'people.error' );
				return;
			}

			apply( answer.body );
		} );

		return section;
	};


	/**
	 *	A key for one form of a message: a second post with the same key is the same message, so a double click or a repeated post makes one
	 *
	 *	@return		{string}
	 */
	const newKey = function() {

		const alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
		let key = '';

		try {
			wn.crypto.getRandomValues( new Uint8Array( 24 ) ).forEach( function( byte ) { key += alphabet[byte % alphabet.length] } );
		}
		catch( e ) {
			while( key.length < 24 )
				key += alphabet[Math.floor( Math.random() * alphabet.length )];
		}

		return key;
	};



	/**
	 *	How far a message has come, in words: the people whose mail was sent of all of them, and what became of the rest as the outbox says it - waiting for delivery, given up on, no longer known - and what was never handed over
	 *
	 *	@param		{Object}	message				total and the number of people in each word: open, skipped, waiting, sent, failed, unknown, unreadable
	 *
	 *	@return		{string}
	 */
	const progressText = function( message ) {

		const bits = [ message.sent === message.total - message.skipped ? t( 'message.progress-done', message.sent, message.total ) : t( 'message.progress', message.sent, message.total ) ];

		[ 'waiting', 'open', 'failed', 'unknown', 'unreadable', 'skipped' ].forEach( function( word ) {

			if( message[word] > 0 )
				bits.push( t( 'message.count-'+ word, message[word] ) );
		} );

		return bits.join( ' · ' );
	};

	/**
	 *	Why a hand-over ended before everything was queued, in words; '' where it ended because nothing was left
	 *
	 *	@param		{string}	stopped					budget, full, session, method, unwritable, invalid, conflict, template, word or address
	 *
	 *	@return		{string}
	 */
	const stoppedText = function( stopped ) {

		if( stopped === 'budget' )
			return t( 'message.stopped-budget' );

		return stopped === '' ? '' : t( REASONS.includes( stopped ) === true ? 'message.stopped-'+ stopped : 'message.stopped-invalid' );
	};

	/**
	 *	What the page says of the pace: how long the mails that wait need at the pace the outbox delivers the mails of the owner at, and - where the cron job of the outbox has not run in time, or never - that they are not delivered regularly.
	 *	The kernel notes each run of the command of the outbox, so this is what is known: the sentence names the last run
	 *
	 *	@param		{Object}	outbox					state, last, stale, waiting, minutes
	 *	@param		{number}	pace						Mails a minute
	 *
	 *	@return		{Object}									text and bad
	 */
	const paceText = function( outbox, pace ) {

		if( outbox.waiting > 0 && outbox.state === 'stalled' )
			return { text : t( 'message.pace-stalled', outbox.waiting, outbox.last, outbox.stale, pace ), bad : true };

		if( outbox.waiting > 0 && outbox.state === 'ahead' )
			return { text : t( 'message.pace-ahead', outbox.waiting, pace ), bad : false };

		if( outbox.waiting > 0 && outbox.state === 'unread' )
			return { text : t( 'message.pace-unread', outbox.waiting, pace ), bad : true };

		if( outbox.waiting > 0 && outbox.state === 'never' )
			return { text : t( 'message.pace-never', outbox.waiting, pace ), bad : true };

		if( outbox.waiting > 0 )
			return { text : t( 'message.pace', outbox.waiting, pace, outbox.minutes ), bad : false };

		return { text : '', bad : false };
	};

	/**
	 *	The messages of an event as a card: the form that writes one, the progress of what was delivered, and the list of the messages - each opens to its text and its people with what became of the mail of each. A
	 *	message is handed to the outbox as far as one request comes: the server says how far it came and why it stopped, a message with people left open has the button that goes on, and a message with mails the
	 *	outbox gave up on has the button that tries them again. While mails wait the card asks the outbox again every few seconds and says how long the rest needs. The question before a send names the number of
	 *	people as the server counts them just then
	 *
	 *	@param		{Object}	event
	 *
	 *	@return		{Object}									The section
	 */
	const messagesOf = function( event ) {

		const limits = state.messages;
		const mine = state.view;
		const section = el( 'section', { id : 'ws-messages', class : 'card pad ws-messages', 'aria-labelledby' : 'ws-h-messages' } );
		const form = el( 'form', { id : 'ws-msg-form', class : 'ws-msg-form', novalidate : true } );
		const status = el( 'p', { class : 'state-note ws-msg-status', id : 'ws-msg-status', role : 'status', tabindex : '-1' } );
		const pace = el( 'p', { class : 'state-note ws-msg-pace', id : 'ws-msg-pace', role : 'status' } );
		const list = el( 'ul', { class : 'ws-msg-list', id : 'ws-msg-list' } );
		const subject = el( 'input', { type : 'text', id : 'ws-msg-subject', name : 'subject', autocomplete : 'off' } );
		const text = el( 'textarea', { id : 'ws-msg-text', name : 'text', rows : '7', class : 'area' } );
		const send = el( 'button', { type : 'submit', class : 'btn primary', id : 'ws-msg-send', text : t( 'message.send' ) } );
		const audience = el( 'fieldset', { class : 'ws-msg-audience' }, el( 'legend', { text : t( 'message.audience' ) } ) );
		const radios = {};
		const labels = {};

		// What was typed stays when the card is drawn anew (a save, a step, a picture) until the message is sent
		const kept = state.written[event.uid];

		if( kept !== undefined ) {
			subject.value = kept.subject;
			text.value = kept.text;
		}

		const remember = function() { state.written[event.uid] = { subject : subject.value, text : text.value } };
		subject.addEventListener( 'input', remember );
		text.addEventListener( 'input', remember );

		const opened = new Set();
		const details = {};
		// What each item of the list shows, as the outbox said it: the poll leaves an item that the outbox says nothing new of
		const signs = new Map();
		let key = newKey();
		let busy = false;
		let counts = { confirmed : 0, 'with-waiting' : 0, attended : 0 };
		let messages = [];
		let watching = 0;

		[ 'confirmed', 'with-waiting', 'attended' ].forEach( function( name ) {

			radios[name] = el( 'input', { type : 'radio', name : 'audience', value : name, id : 'ws-msg-to-'+ name, checked : name === 'confirmed' } );
			labels[name] = el( 'span' );
			audience.appendChild( el( 'label', { class : 'ws-radio ws-msg-to-'+ name, for : 'ws-msg-to-'+ name }, radios[name], labels[name] ) );
		} );

		audience.appendChild( el( 'span', { class: 'state-note ws-hint', text : t( 'message.audience-note' ) } ) );

		const chosen = function() {
			return Object.keys( radios ).find( function( name ) { return radios[name].checked === true } ) || 'confirmed';
		};

		const lock = function( on ) {

			busy = on;
			send.disabled = on;
			list.querySelectorAll( 'button' ).forEach( function( button ) { button.disabled = on } );
		};

		const fill = function( message, body ) {

			while( body.firstChild !== null )
				body.removeChild( body.firstChild );

			const detail = details[message.uid];

			if( detail === undefined ) {
				body.appendChild( el( 'p', { class : 'state-note', text : t( 'message.loading' ) } ) );
				return;
			}

			if( detail === null ) {
				body.appendChild( el( 'p', { class : 'state-note bad', text : t( 'message.error' ) } ) );
				return;
			}

			body.appendChild( el( 'h4', { class : 'ws-msg-sub', text : t( 'field.msg-text' ) } ) );
			body.appendChild( el( 'p', { class : 'ws-msg-text', text : detail.text } ) );
			body.appendChild( el( 'h4', { class : 'ws-msg-sub', text : t( 'message.recipients' ) } ) );
			body.appendChild( el( 'ul', { class : 'ws-msg-people' }, detail.recipients.map( function( person ) {
				return el( 'li', { class : 'ws-msg-person ws-msg-person-'+ person.state },
					el( 'span', { class : 'ws-msg-who', text : person.name === '' ? person.email : person.name+ ' <'+ person.email+ '>' } ),
					el( 'span', { class : 'badge ws-msg-state', text : t( 'message.state-'+ person.state ) } )
				);
			} ) ) );
		};

		const load = function( message, body ) {

			fill( message, body );

			return api( 'workshops/message', { uid : event.uid, id : message.uid } ).then( function( answer ) {
				details[message.uid] = answer.ok === true && answer.body !== null && typeof answer.body === 'object' && answer.body.message ? answer.body.message : null;
				fill( message, body );
			} );
		};

		// The messages that stand on a mail the outbox holds already with other content: the owner may go on over it (resume) or let go of the rest (discard)
		const conflicts = new Set();

		// The button that was pressed is disabled while the request runs and gone where the list is drawn anew, and a focus on a node that is gone falls to the page: it goes to the sentence that says what happened (a status that takes the focus, tabindex -1). A focus that the owner moved on to another node meanwhile stays where it is
		const ground = function() {

			const on = dc.activeElement;

			if( on === null || on === undefined || on === dc.body || on.isConnected === false )
				status.focus();
		};

		const proceed = function( message, retry, how ) {

			if( busy === true )
				return Promise.resolve();

			lock( true );
			status.textContent = t( 'message.sending' );

			return api( 'workshops/message-continue', { uid : event.uid, id : message.uid, retry : retry, resume : how === 'resume', discard : how === 'discard' } ).then( function( answer ) {

				lock( false );

				if( answer.ok !== true ) {
					status.textContent = failed( answer );
					ground();
					return;
				}

				if( answer.body.stopped === 'conflict' )
					conflicts.add( message.uid );
				else
					conflicts.delete( message.uid );

				apply( answer.body, true );

				ground();

				if( how === 'discard' )
					toast( t( 'message.discarded', answer.body.discarded || 0 ) );
			} );
		};

		const itemOf = function( message ) {

			const body = el( 'div', { class : 'ws-msg-body' } );
			const more = el( 'details', { class : 'ws-msg-details' },
				el( 'summary', {},
					el( 'span', { class : 'ws-msg-head' },
						el( 'span', { class : 'ws-title', text : message.subject } ),
						el( 'span', { class : 'ws-meta ws-msg-meta', text : [ stampText( message.created_at, event.timezone ), t( 'message.item-audience-'+ message.audience ), t( 'message.item-total', message.total ) ].join( ' · ' ) } ),
						el( 'span', { class : 'ws-meta ws-msg-progress', text : progressText( message ) } )
					)
				),
				body
			);
			const actions = el( 'div', { class : 'ws-msg-actions' } );

			if( opened.has( message.uid ) === true ) {
				more.open = true;
				load( message, body );
			}

			more.addEventListener( 'toggle', function() {

				if( more.open === true ) {
					opened.add( message.uid );
					load( message, body );
				}
				else
					opened.delete( message.uid );
			} );

			if( message.open > 0 )
				actions.appendChild( el( 'button', { type : 'button', class : 'btn primary', 'data-do' : 'continue', 'aria-label' : t( 'message.continue' )+ ': '+ message.subject, text : t( 'message.continue' ), on : { click : function() { proceed( message, false ) } } } ) );

			// A wave that stands on a conflict: go on with the mail that is in the outbox - as it was written then - or let go of what is not handed over
			if( message.open > 0 && conflicts.has( message.uid ) === true ) {

				actions.appendChild( el( 'button', { type : 'button', class : 'btn', 'data-do' : 'resume', 'aria-label' : t( 'message.resume' )+ ': '+ message.subject, text : t( 'message.resume' ), on : { click : function() { proceed( message, false, 'resume' ) } } } ) );
				actions.appendChild( el( 'button', { type : 'button', class : 'btn danger', 'data-do' : 'discard', 'aria-label' : t( 'message.discard' )+ ': '+ message.subject, text : t( 'message.discard' ), on : { click : function() {
					ask( { title : t( 'message.discard-title' ), text : t( 'message.discard-text' ), yes : t( 'message.discard' ), danger : true } ).then( function( yes ) { if( yes === true ) proceed( message, false, 'discard' ) } );
				} } } ) );
			}

			// The mails the outbox gave up on are tried again under the keys they had: the same mail, handed over once more
			if( message.failed > 0 )
				actions.appendChild( el( 'button', { type : 'button', class : 'btn', 'data-do' : 'retry', 'aria-label' : t( 'message.retry' )+ ': '+ message.subject, text : t( 'message.retry' ), on : { click : function() { proceed( message, true ) } } } ) );

			return el( 'li', { class : 'ws-msg', 'data-uid' : message.uid }, more, actions );
		};

		// While mails wait the card asks the outbox again: what the page says of the progress is what the outbox says now
		const watch = function() {

			if( watching !== 0 || shown( mine ) === false )
				return;

			watching = wn.setTimeout( function() {

				watching = 0;

				if( shown( mine ) === false || section.isConnected === false || busy === true )
					return;

				api( 'workshops/messages', { uid : event.uid } ).then( function( answer ) {

					if( answer.ok === true )
						apply( answer.body, false );
				} );
			}, WATCH * 1000 );
		};

		// The list of the messages made new: every item is made over
		const redraw = function() {

			signs.clear();

			while( list.firstChild !== null )
				list.removeChild( list.firstChild );

			if( messages.length === 0 )
				list.appendChild( el( 'li', { class : 'ws-msg-none', text : t( 'message.none' ) } ) );

			messages.forEach( function( message ) {
				signs.set( message.uid, JSON.stringify( message ) );
				list.appendChild( itemOf( message ) );
			} );
		};

		// The list of the messages after a poll: an item whose message the outbox says nothing new of is left as it is - with its focus, its open details and where they are scrolled to -, an item that changed is replaced
		// where it stands, with the focus put on the same control of the new one, and what is not there any more goes. A node that is taken out and put back in loses its focus, so nothing is moved that need not be
		const refresh = function() {

			const on = dc.activeElement;
			const inside = on !== null && on !== undefined && list.contains( on ) === true ? Array.from( list.children ).find( function( item ) { return item.contains( on ) } ) : undefined;
			const wanted = new Set( messages.map( function( message ) { return message.uid } ) );
			let put = null;

			Array.from( list.children ).forEach( function( item ) {

				if( item.classList.contains( 'ws-msg-none' ) === true || wanted.has( item.getAttribute( 'data-uid' ) ) === false )
					item.remove();
			} );

			if( messages.length === 0 )
				list.appendChild( el( 'li', { class : 'ws-msg-none', text : t( 'message.none' ) } ) );

			messages.forEach( function( message, at ) {

				const sign = JSON.stringify( message );
				const there = Array.from( list.children ).find( function( item ) { return item.getAttribute( 'data-uid' ) === message.uid } );

				if( there !== undefined && signs.get( message.uid ) === sign )
					return;

				const fresh = itemOf( message );
				signs.set( message.uid, sign );

				if( there !== undefined ) {
					there.replaceWith( fresh );

					if( there === inside )
						put = { item : fresh, was : on };
				}
				else
					list.insertBefore( fresh, list.children[at] || null );
			} );

			// The focus was on a control of an item that was replaced: it goes to the same control, else to the summary of the item; on an item that is gone it goes to the sentence that says what the page shows
			if( put !== null ) {

				const same = put.was.getAttribute( 'data-do' ) === null ? null : put.item.querySelector( '[data-do="'+ put.was.getAttribute( 'data-do' ) + '"]' );
				( same || put.item.querySelector( 'summary' ) ).focus( { preventScroll : true } );
			}
			else if( inside !== undefined && inside.isConnected === false )
				ground();
		};

		const apply = function( body, say ) {

			if( body === null || typeof body !== 'object' || Array.isArray( body.messages ) === false ) {
				status.textContent = t( 'message.error' );
				return;
			}

			counts = body.audiences;
			messages = body.messages;

			// The details of a message that is open are read anew: its people have moved on. A poll keeps what an item shows until its own reading is there
			if( say === true )
				Object.keys( details ).forEach( function( uid ) { delete details[uid] } );

			[ 'confirmed', 'with-waiting', 'attended' ].forEach( function( name ) { labels[name].textContent = t( 'message.to-'+ name, counts[name] ) } );

			// Who were there is a choice only where the check-in has ticked somebody off
			const there = audience.querySelector( '.ws-msg-to-attended' );
			there.hidden = counts.attended === 0;

			if( counts.attended === 0 && radios.attended.checked === true )
				radios.confirmed.checked = true;

			if( say === true || signs.size === 0 )
				redraw();
			else
				refresh();

			const said = paceText( body.outbox, body.pace );

			// The sentence is written where it differs: a line that is a status is read out each time it is written
			if( pace.textContent !== said.text )
				pace.textContent = said.text;

			pace.classList.toggle( 'bad', said.bad );

			if( messages.some( function( message ) { return message.waiting > 0 } ) === true )
				watch();

			if( say === true ) {

				const mine = messages.find( function( message ) { return message.uid === body.message_uid } );
				const why = stoppedText( body.stopped || '' );

				status.textContent = mine === undefined ? '' : [ progressText( mine ), why !== '' ? why : ( mine.open + mine.failed === 0 ? t( 'message.done' ) : '' ) ].filter( function( bit ) { return bit !== '' } ).join( '. ' );
			}
		};

		form.appendChild( el( 'p', { class : 'state-note', text : t( 'message.lead' ) } ) );
		form.appendChild( fieldOf( 'msg-subject', subject, { hint : t( 'message.hint-subject' ), count : limits.subject } ) );
		form.appendChild( fieldOf( 'msg-text', text, { hint : t( 'message.hint-text' ), count : limits.text } ) );
		form.appendChild( audience );
		form.appendChild( el( 'div', { class : 'actions ws-msg-bar' }, send ) );

		form.addEventListener( 'submit', function( submit ) {

			submit.preventDefault();

			if( busy === true )
				return;

			unflag( form );

			const data = { uid : event.uid, key : key, subject : lineOf( subject.value ), text : paragraphsOf( text.value ), audience : chosen() };

			if( data.subject === '' ) {
				flag( form, 'msg-subject', t( 'error.crm_workshops_message_subject_missing' ) );
				return;
			}

			if( chars( data.subject ) > limits.subject ) {
				flag( form, 'msg-subject', t( 'error.crm_workshops_text_long', limits.subject ) );
				return;
			}

			if( data.text === '' ) {
				flag( form, 'msg-text', t( 'error.crm_workshops_message_text_missing' ) );
				return;
			}

			if( chars( data.text ) > limits.text ) {
				flag( form, 'msg-text', t( 'error.crm_workshops_text_long', limits.text ) );
				return;
			}

			lock( true );

			// The number in the question is the server's count of that moment
			api( 'workshops/messages', { uid : event.uid } ).then( function( answer ) {

				if( answer.ok !== true ) {
					lock( false );
					status.textContent = failed( answer, 'message.error' );
					return null;
				}

				apply( answer.body, false );

				const count = counts[data.audience];

				if( count === 0 ) {
					lock( false );
					status.textContent = t( 'message.nobody' );
					return null;
				}

				// The form stays locked while the question is open and while the post is on its way: one press makes one post
				return ask( { title : t( 'message.ask-title' ), text : ( count === 1 ? t( 'message.ask-one' ) : t( 'message.ask-many', count ) )+ ' '+ t( 'message.ask-pace', answer.body.pace ), yes : t( 'message.ask-yes' ) } ).then( function( yes ) {

					if( yes !== true ) {
						lock( false );
						send.focus();
						return null;
					}

					status.textContent = t( 'message.sending' );

					return api( 'workshops/message-send', data ).then( function( sent ) {

						lock( false );

						if( sent.ok !== true ) {

							const body = sent.body !== null && typeof sent.body === 'object' ? sent.body : {};
							const field = { subject : 'msg-subject', text : 'msg-text' }[body.field];
							const said = failed( sent );

							status.textContent = said;

							if( field !== undefined )
								flag( form, field, said );

							return null;
						}

						// The form is written off: the next message is another form with a key of its own
						key = newKey();
						subject.value = '';
						text.value = '';
						delete state.written[event.uid];

						if( typeof wn.Event === 'function' ) {
							subject.dispatchEvent( new wn.Event( 'input' ) );
							text.dispatchEvent( new wn.Event( 'input' ) );
						}

						apply( sent.body, true );

						return null;
					} );
				} );
			} );
		} );

		section.appendChild( el( 'h2', { id : 'ws-h-messages', class : 'ws-h', text : t( 'message.title' ) } ) );
		section.appendChild( form );
		section.appendChild( status );
		section.appendChild( pace );
		section.appendChild( el( 'h3', { class : 'ws-h ws-msg-history', text : t( 'message.history' ) } ) );
		section.appendChild( list );

		list.appendChild( el( 'li', { class : 'ws-msg-none', text : t( 'message.loading' ) } ) );
		Object.keys( labels ).forEach( function( name ) { labels[name].textContent = t( 'message.to-'+ name, 0 ) } );
		audience.querySelector( '.ws-msg-to-attended' ).hidden = true;

		api( 'workshops/messages', { uid : event.uid } ).then( function( answer ) {

			if( answer.ok !== true ) {
				status.textContent = failed( answer, 'message.error' );
				return;
			}

			apply( answer.body, false );
		} );

		return section;
	};


	// --- the closing: the invoices of an event ---------------------------------------------------------------------------------------

	/**
	 *	The address of the document of a person in the surface of the CRM: the editor for a draft, the card for the rest (the hashes of the documents of the surface)
	 *
	 *	@param		{Object}	person					document (the id) and stand
	 *
	 *	@return		{string}
	 */
	const documentHash = function( person ) {
		return '/crm#'+ ( person.stand === 'draft' ? 'draft-' : 'document-' )+ person.document;
	};

	/**
	 *	The people who were there and lack a draft that can be made for them: the ones the closing makes a draft for
	 *
	 *	@param		{Object}	standing				The answer of workshops/invoices
	 *
	 *	@return		{Array}
	 */
	const invoiceWanted = function( standing ) {
		return standing.people.filter( function( person ) {
			return person.group === 'there' && ( person.stand === 'ready' || person.stand === 'missing' ) && person.why === '' && person.refused !== 'fixed';
		} );
	};

	/**
	 *	The people who were there and have a draft: the ones "fix all" fixes
	 *
	 *	@param		{Object}	standing
	 *
	 *	@return		{Array}
	 */
	const invoiceFixable = function( standing ) {
		return standing.people.filter( function( person ) { return person.group === 'there' && person.stand === 'draft' } );
	};

	/**
	 *	How many of the people who were there lack a draft, the ones who cannot get one among them: the event is closed when nobody does
	 *
	 *	@param		{Object}	standing
	 *
	 *	@return		{number}
	 */
	const invoiceLacking = function( standing ) {
		return standing.people.filter( function( person ) {
			return person.group === 'there' && ( person.stand === 'ready' || person.stand === 'blocked' || person.stand === 'missing' );
		} ).length;
	};

	/**
	 *	The sentence over some invoices: how many, for how much
	 *
	 *	@param		{number}	count
	 *	@param		{number}	cents
	 *
	 *	@return		{string}
	 */
	const invoiceSummary = function( count, cents ) {
		return count === 0 ? t( 'invoice.summary-none' ) : ( count === 1 ? t( 'invoice.summary-one', priceText( cents ) ) : t( 'invoice.summary-many', count, priceText( cents ) ) );
	};

	/**
	 *	The sentence for a code the CRM refused to fix a draft with (or to make it, fixed): its kind (the part before the colon, the underscore written as a hyphen) says what, the rest is what it names
	 *
	 *	@param		{string}	code
	 *
	 *	@return		{string}
	 */
	const refusedText = function( code ) {

		const at = code.indexOf( ':' );
		const kind = ( at < 0 ? code : code.slice( 0, at ) ).replace( '_', '-' );

		return /^[a-z-]+$/.test( kind ) === true && kit.has( 'workshops.invoice.refused-'+ kind ) === true ? t( 'invoice.refused-'+ kind, at < 0 ? '' : code.slice( at + 1 ) ) : t( 'invoice.refused-other', code );
	};

	/**
	 *	The closing of an event as a card: who gets an invoice and for how much, who was there and cannot get one and why, who was not there, the stand of each person (draft, fixed with its
	 *	number, missing) with a link to the document in the CRM, and the two buttons - close (make the drafts, in portions, and close the event when nobody lacks one) and fix all. Each asks
	 *	first, with the numbers as the server counts them just then
	 *
	 *	@param		{Object}	event
	 *
	 *	@return		{Object}									The section
	 */
	const invoicesOf = function( event ) {

		const section = el( 'section', { id : 'ws-invoices', class : 'card pad ws-invoices', 'aria-labelledby' : 'ws-h-invoices' } );
		const lead = el( 'p', { class : 'state-note', id : 'ws-inv-lead' } );
		const notice = el( 'p', { class : 'state-note ws-inv-notice', id : 'ws-inv-notice' } );
		const summary = el( 'p', { class : 'ws-inv-summary', id : 'ws-inv-summary', text : t( 'invoice.loading' ) } );
		const groups = el( 'div', { class : 'ws-inv-groups', id : 'ws-inv-groups' } );
		const close = el( 'button', { type : 'button', class : 'btn primary', id : 'ws-inv-close', hidden : true } );
		const fix = el( 'button', { type : 'button', class : 'btn', id : 'ws-inv-fix', hidden : true } );
		const bar = el( 'div', { class : 'actions ws-inv-bar' }, close, fix );
		const status = el( 'p', { class : 'state-note ws-inv-status', id : 'ws-inv-status', role : 'status', text : state.said[event.uid] || '' } );
		let standing = null;
		let busy = false;
		let closing = false;
		let fixing = false;

		delete state.said[event.uid];

		const lock = function( on ) {

			busy = on;
			close.disabled = on || close.dataset.blocked === 'true';
			fix.disabled = on;
		};

		const rowOf = function( person ) {

			// Where the documents are off a person who was there has no state: the name alone
			const chip = person.group === 'absent' ? 'absent' : person.stand;
			const cents = person.stand === 'draft' || person.stand === 'fixed' || person.stand === 'cancelled' ? person.amount : standing.price_cents;
			const notes = [];

			if( person.why !== '' )
				notes.push( t( 'invoice.why-'+ person.why ) );

			if( person.refused !== '' )
				notes.push( refusedText( person.refused ) );

			if( person.to !== '' )
				notes.push( t( 'invoice.to', person.to ) );

			if( person.credit !== '' )
				notes.push( t( 'invoice.credit', person.credit ) );

			if( person.stand === 'draft' && standing.price_cents > 0 && person.amount !== standing.price_cents )
				notes.push( t( 'invoice.price-now', priceText( person.amount ), priceText( standing.price_cents ) ) );

			return el( 'li', { class : 'ws-inv-person ws-inv-'+ chip, 'data-id' : person.id },
				el( 'span', { class : 'ws-inv-name ws-title', text : person.name } ),
				chip === '' ? null : el( 'span', { class : 'badge ws-inv-chip', text : person.stand === 'fixed' && person.group !== 'absent' ? t( 'invoice.stand-fixed', person.number ) : t( 'invoice.stand-'+ chip ) } ),
				chip === '' || person.group === 'absent' || person.stand === 'free' || cents === 0 || person.why !== '' ? null : el( 'span', { class : 'ws-inv-amount', text : priceText( cents ) } ),
				person.document === 0 ? null : el( 'a', { class : 'ws-inv-link', href : state.base+ documentHash( person ), 'aria-label' : t( 'invoice.link-aria', person.name ), text : t( 'invoice.link' ) } ),
				notes.length === 0 ? null : el( 'span', { class : 'ws-meta ws-inv-why', text : notes.join( ' · ' ) } )
			);
		};

		const paint = function( body ) {

			standing = body;

			const wanted = invoiceWanted( body );
			const lacking = invoiceLacking( body );
			const there = body.people.filter( function( person ) { return person.group === 'there' } );
			const free = body.price_cents === 0;
			const open = event.state === 'open' || event.state === 'full';
			const parts = [];

			lead.textContent = free === true ? t( 'invoice.free' ) : ( body.documents === true ? t( 'invoice.lead' ) : t( 'invoice.off' ) );

			// Why the closing cannot be pressed: the event has not begun, or the CRM cannot make a draft at all
			notice.textContent = open === true && body.begun === false ? t( 'invoice.early' ) : ( body.setup !== '' && body.documents === true ? t( 'invoice.setup-'+ body.setup ) : '' );
			notice.classList.toggle( 'bad', body.setup !== '' );
			notice.setAttribute( 'role', body.setup !== '' ? 'alert' : 'note' );

			if( event.state === 'closed' && lacking === 0 )
				parts.push( t( 'invoice.closed' ) );

			if( event.state === 'closed' && lacking > 0 )
				parts.push( lacking === 1 ? t( 'invoice.lack-one' ) : t( 'invoice.lack-many', lacking ) );

			if( free === false && ( wanted.length > 0 || lacking === 0 ) )
				parts.push( invoiceSummary( wanted.length, body.sum ) );

			summary.textContent = parts.join( ' · ' );

			while( groups.firstChild !== null )
				groups.removeChild( groups.firstChild );

			[ 'there', 'kept', 'absent' ].forEach( function( name ) {

				const people = body.people.filter( function( person ) { return person.group === name } );

				if( people.length === 0 )
					return;

				groups.appendChild( el( 'div', { class : 'ws-inv-group ws-inv-group-'+ name },
					el( 'h3', { class : 'ws-h ws-inv-h', text : t( 'invoice.group-'+ name, people.length ) } ),
					el( 'ul', { class : 'ws-inv-list' }, people.map( rowOf ) )
				) );
			} );

			if( there.length === 0 && body.people.length === 0 )
				groups.appendChild( el( 'p', { class : 'state-note', text : t( 'invoice.nobody' ) } ) );

			// The press that closes is for an event that has begun, or for one that is closed and lacks a draft; it waits where nothing can be made
			const pressable = ( open === true ? body.begun === true : ( event.state === 'closed' && lacking > 0 ) ) && ( body.documents === true || free === true );
			const stuck = free === false && body.setup !== '';

			close.hidden = pressable === false;
			close.dataset.blocked = stuck === true ? 'true' : 'false';
			close.disabled = busy === true || stuck === true;
			close.textContent = closing === true || event.state === 'closed' || body.counts.draft + body.counts.fixed > 0 ? t( 'invoice.continue' ) : t( 'invoice.close' );
			fix.hidden = body.drafts === 0;
			fix.disabled = busy === true;
			fix.textContent = fixing === true ? t( 'invoice.fix-continue' ) : t( 'invoice.fix' );
		};

		/**
		 *	The state of the event changed under the card (it is closed): the card is drawn anew, and what was said stays said
		 */
		const refresh = function( body, say ) {

			if( body.event !== undefined && body.event !== null && body.event.state !== event.state ) {
				state.said[event.uid] = say;
				replaceInList( body.event );
				renderEvent( body.event, true );
				return;
			}

			paint( body );
			status.textContent = say;
		};

		const load = function() {

			return api( 'workshops/invoices', { uid : event.uid } ).then( function( answer ) {

				if( answer.ok !== true || answer.body === null || typeof answer.body !== 'object' || Array.isArray( answer.body.people ) === false ) {
					summary.textContent = answer.ok === true ? t( 'invoice.error' ) : failed( answer, 'invoice.error' );
					return null;
				}

				paint( answer.body );

				return answer.body;
			} );
		};

		// A question is asked with the numbers of that moment and what is posted is the people it named; where the server finds the standing another since, it says so and the question is asked anew
		const attemptClose = function() {

			return load().then( function( now ) {

				if( now === null ) {
					lock( false );
					return null;
				}

				const wantedList = invoiceWanted( now );
				const wanted = wantedList.length;
				const missing = invoiceLacking( now );

				// Nobody can have a draft yet (what the CRM lacks is put right there): the standing is read anew and said, and nothing is asked
				if( now.price_cents > 0 && wanted === 0 && missing > 0 ) {
					lock( false );
					status.textContent = missing === 1 ? t( 'invoice.lack-one' ) : t( 'invoice.lack-many', missing );
					return null;
				}

				// The event is closed by this press only where nobody stays without a draft and it is not closed yet
				const staying = missing - wanted;
				const closes = event.state !== 'closed' && staying === 0;
				const matching = closes === true && now.project !== null && now.project !== undefined ? ' '+ t( 'project.closing', now.project.keep, now.project.lose, now.project.gain ) : '';
				const sentence = wanted === 0 || now.price_cents === 0 ? t( 'invoice.close-none' )+ matching
					: ( closes === true
						? ( wanted === 1 ? t( 'invoice.close-one', priceText( now.sum ) ) : t( 'invoice.close-many', wanted, priceText( now.sum ) ) )+ matching
						: ( wanted === 1 ? t( 'invoice.make-one', priceText( now.sum ) ) : t( 'invoice.make-many', wanted, priceText( now.sum ) ) ) );

				return ask( { title : closes === true || wanted === 0 ? t( 'invoice.close-title' ) : t( 'invoice.make-title' ), text : sentence+ ( staying > 0 ? ' '+ t( 'invoice.stays-open', staying ) : '' ), yes : t( 'invoice.close-yes' ) } ).then( function( yes ) {

					if( yes !== true ) {
						lock( false );
						close.focus();
						return null;
					}

					status.textContent = t( 'invoice.working' );

					return api( 'workshops/invoices-make', { uid : event.uid, ids : wantedList.map( function( person ) { return person.id } ) } ).then( function( answer ) {

						if( answer.ok !== true && answer.body !== null && typeof answer.body === 'object' && answer.body.code === 'crm_workshops_invoice_changed' ) {
							status.textContent = failed( answer );
							return attemptClose();
						}

						lock( false );

						if( answer.ok !== true ) {
							status.textContent = failed( answer );
							return null;
						}

						const ran = answer.body.ran;
						const said = [];

						if( ran.made > 0 )
							said.push( t( 'invoice.made', ran.made ) );

						if( ran.adopted > 0 )
							said.push( t( 'invoice.adopted', ran.adopted ) );

						if( ran.refused > 0 )
							said.push( t( 'invoice.refused-count', ran.refused ) );

						if( ran.closed === true )
							said.push( t( 'invoice.closed' ) );

						// The releases of the project follow the closing: what the match did is said, and a match that could not be done is said as well
						const matched = answer.body.matched;

						if( matched !== undefined && matched !== null && matched.status === 'done' && matched.added + matched.removed > 0 )
							said.push( t( 'project.synced', matched.added, matched.removed ) );

						if( matched !== undefined && matched !== null && ( matched.status === 'busy' || matched.status === 'locks' ) )
							said.push( t( 'error.crm_workshops_'+ ( matched.status === 'busy' ? 'busy' : 'locks_unusable' ) ) );

						if( ran.stopped !== '' ) {
							closing = true;
							said.push( t( 'invoice.stopped-portion' ) );
						}

						refresh( answer.body, said.join( ' · ' ) );

						return null;
					} );
				} );
			} );
		};

		const attemptFix = function() {

			return load().then( function( now ) {

				const list = now === null ? [] : invoiceFixable( now );

				if( list.length === 0 ) {
					lock( false );
					return null;
				}

				return ask( { title : t( 'invoice.fix-title' ), text : list.length === 1 ? t( 'invoice.fix-one', priceText( now.drafts_sum ) ) : t( 'invoice.fix-many', list.length, priceText( now.drafts_sum ) ), yes : t( 'invoice.fix-yes' ), danger : true } ).then( function( yes ) {

					if( yes !== true ) {
						lock( false );
						fix.focus();
						return null;
					}

					status.textContent = t( 'invoice.fixing' );

					return api( 'workshops/invoices-fix', { uid : event.uid, ids : list.map( function( person ) { return person.id } ) } ).then( function( answer ) {

						if( answer.ok !== true && answer.body !== null && typeof answer.body === 'object' && answer.body.code === 'crm_workshops_invoice_changed' ) {
							status.textContent = failed( answer );
							return attemptFix();
						}

						lock( false );

						if( answer.ok !== true ) {
							status.textContent = failed( answer );
							return null;
						}

						const ran = answer.body.ran;
						const said = [];

						if( ran.fixed > 0 )
							said.push( t( 'invoice.fixed-count', ran.fixed ) );

						if( ran.refused > 0 )
							said.push( t( 'invoice.stay-count', ran.refused ) );

						if( ran.stopped !== '' ) {
							fixing = true;
							said.push( t( 'invoice.stopped-portion' ) );
						}
						else {
							fixing = false;

							if( answer.body.drafts === 0 )
								said.push( t( 'invoice.fix-done' ) );
						}

						refresh( answer.body, said.join( ' · ' ) );

						return null;
					} );
				} );
			} );
		};

		close.addEventListener( 'click', function() {

			if( busy === false ) {
				lock( true );
				attemptClose();
			}
		} );

		fix.addEventListener( 'click', function() {

			if( busy === false ) {
				lock( true );
				attemptFix();
			}
		} );

		section.appendChild( el( 'h2', { id : 'ws-h-invoices', class : 'ws-h', text : t( 'card.invoices' ) } ) );
		section.appendChild( lead );
		section.appendChild( notice );
		section.appendChild( summary );
		section.appendChild( groups );
		section.appendChild( bar );
		section.appendChild( status );

		lead.textContent = t( 'invoice.lead' );
		load();

		return section;
	};

	/**
	 *	A client as the card writes it: its number and its title
	 *
	 *	@param		{string}	number
	 *	@param		{string}	title
	 *
	 *	@return		{string}
	 */
	const clientLabel = function( number, title ) {
		return title === '' ? number : number+ ' '+ title;
	};

	/**
	 *	The project of an event as a card: where it lies and who sees it, what the match of the releases would do, and the two presses - make the project, match the releases. A press is locked while its request is out, so a second event of the same
	 *	press makes nothing a second time (and the server makes one project however many presses arrive). The card is drawn anew in its place with the answer, and a status line says what was done
	 *
	 *	@param		{Object}	event						With the key project: the standing the server read
	 *
	 *	@return		{Object}									The section
	 */
	const projectOf = function( event ) {

		const section = el( 'section', { id : 'ws-project', class : 'card pad ws-project', 'aria-labelledby' : 'ws-h-project' } );
		const content = el( 'div', { class : 'ws-project-content', id : 'ws-project-content' } );
		const make = el( 'button', { type : 'button', class : 'btn primary', id : 'ws-project-make', hidden : true, text : t( 'project.make' ) } );
		const match = el( 'button', { type : 'button', class : 'btn', id : 'ws-project-match', hidden : true, text : t( 'project.sync' ) } );
		const status = el( 'p', { class : 'state-note ws-project-status', id : 'ws-project-status', role : 'status', text : state.said[ 'project-'+ event.uid ] || '' } );
		let busy = false;

		delete state.said[ 'project-'+ event.uid ];

		const note = function( id, text, bad ) {
			return el( 'p', { class : 'state-note ws-project-note'+ ( bad === true ? ' bad' : '' ), id : id, text : text } );
		};

		const fact = function( text ) {
			return text === '' ? null : el( 'li', { text : text } );
		};

		const paint = function() {

			const info = event.project;
			const setting = info.setting;
			const project = info.project;
			const label = clientLabel( setting.client, setting.title );

			while( content.firstChild !== null )
				content.removeChild( content.firstChild );

			make.hidden = info.can !== true;
			match.hidden = project === null;

			if( project === null ) {

				const why = info.can === true ? t( 'project.lead', label )
					: ( setting.client === '' ? t( 'project.cannot-off' ) : ( setting.active === false ? t( 'project.cannot-inactive', label ) : t( 'project.cannot-state' ) ) );

				content.appendChild( note( 'ws-project-lead', why ) );

				if( info.lost === true )
					content.appendChild( note( 'ws-project-lost', t( 'project.lost' ), true ) );

				if( info.can === true && info.files_on === false )
					content.appendChild( note( 'ws-project-files-off', t( 'project.files-off' ) ) );

				return;
			}

			const sees = project.files === false ? t( 'project.reach-none' ) : ( info.shares === 0 ? t( 'project.sees-none' ) : ( info.shares === 1 ? t( 'project.sees-one' ) : t( 'project.sees-many', info.shares ) ) );
			const pending = info.to_add + info.to_remove;

			content.appendChild( el( 'p', { class : 'ws-project-title' },
				el( 'a', { class : 'ws-project-link', id : 'ws-project-link', href : state.base+ project.link, 'aria-label' : t( 'project.open-aria', project.title ), text : project.title } ),
				' ', el( 'span', { class : 'ws-meta', text : t( 'project.lies-with', clientLabel( project.client, project.client_title ) ) } )
			) );

			if( info.differs === true )
				content.appendChild( note( 'ws-project-differs', t( 'project.differs', label ) ) );

			if( info.cancelled === true )
				content.appendChild( note( 'ws-project-cancelled', t( 'project.cancelled' ) ) );

			content.appendChild( el( 'p', { class : 'ws-project-sees', id : 'ws-project-sees', text : sees } ) );
			content.appendChild( el( 'ul', { class : 'ws-project-facts', id : 'ws-project-facts' },
				fact( info.no_account > 0 ? t( 'project.no-account', info.no_account ) : '' ),
				fact( info.idle > 0 ? t( 'project.idle', info.idle ) : '' ),
				fact( info.others > 0 ? t( 'project.others', info.others ) : '' ),
				fact( info.owner > 0 ? t( 'project.owner', info.owner ) : '' ),
				fact( info.gone > 0 ? t( 'project.gone', info.gone ) : '' )
			) );
			content.appendChild( note( 'ws-project-basis', t( info.cancelled === true ? 'project.basis-cancelled' : 'project.basis-'+ info.basis )+ ' '+ ( pending === 0 ? t( 'project.in-sync' ) : t( 'project.pending', info.to_add, info.to_remove ) ) ) );
		};

		const lock = function( on ) {

			busy = on;
			make.disabled = on;
			match.disabled = on;
		};

		/**
		 *	One of the two presses: the card is drawn from the answer and the status line says what was done. A project that is there already or an event that is not what it was is read anew from the server
		 */
		const press = function( action, working, said, button ) {

			if( busy === true )
				return;

			lock( true );
			status.textContent = working;

			api( action, { uid : event.uid } ).then( function( answer ) {

				lock( false );

				if( answer.ok !== true ) {

					status.textContent = failed( answer );

					api( 'workshops/get', { uid : event.uid } ).then( function( fresh ) {

						if( fresh.ok === true && fresh.body.event !== undefined && fresh.body.event.project !== undefined && state.event !== null && state.event.uid === event.uid ) {
							event.project = fresh.body.event.project;
							paint();
						}
					} );

					return;
				}

				event.project = answer.body.event.project;
				paint();
				status.textContent = said( answer.body );
				button.focus();
			} );
		};

		const outcome = function( ran ) {

			if( ran.status === 'busy' || ran.status === 'locks' )
				return t( 'error.crm_workshops_'+ ( ran.status === 'busy' ? 'busy' : 'locks_unusable' ) );

			return ran.refused > 0 ? t( 'project.refused', ran.refused ) : '';
		};

		make.addEventListener( 'click', function() {
			press( 'workshops/project-make', t( 'project.making' ), function( body ) {

				const count = body.ran.added;
				const first = body.made === 'adopted' ? t( 'project.taken' ) : ( count === 0 ? t( 'project.made-none' ) : ( count === 1 ? t( 'project.made-one' ) : t( 'project.made-many', count ) ) );

				return [ first, outcome( body.ran ) ].filter( function( text ) { return text !== '' } ).join( ' ' );
			}, match );
		} );
		match.addEventListener( 'click', function() {
			press( 'workshops/project-match', t( 'project.syncing' ), function( body ) {

				const first = body.ran.added + body.ran.removed === 0 ? t( 'project.synced-none' ) : t( 'project.synced', body.ran.added, body.ran.removed );

				return [ first, outcome( body.ran ) ].filter( function( text ) { return text !== '' } ).join( ' ' );
			}, match );
		} );

		paint();
		section.appendChild( el( 'h2', { id : 'ws-h-project', class : 'ws-h', text : t( 'project.title' ) } ) );
		section.appendChild( content );
		section.appendChild( el( 'div', { class : 'actions ws-project-bar' }, make, match ) );
		section.appendChild( status );

		return section;
	};

	/**
	 *	The card of an event, or of an event that is to be made
	 *
	 *	@param		{Object|null}	event			The event as the endpoint answers it; null for a new one
	 *	@param		{boolean}			[keep]		Keep what was typed in the card (the picture was changed, the rest is not saved)
	 *
	 *	@return		{void}
	 */
	const renderEvent = function( event, keep ) {

		const old = state.mount.querySelector( '#ws-form' );
		const typed = keep === true && state.draft !== null && old !== null ? read( old ) : null;
		const same = event !== null && state.event !== null && state.event.uid === event.uid;
		const active = same === true && dc.activeElement !== null && dc.activeElement !== undefined ? String( dc.activeElement.id || '' ) : '';
		const limits = state.rules.limits;
		const locked = event !== null && Rules.editable.includes( event.state ) === false;

		state.event = event;
		state.current = event === null ? '#new' : '#event-'+ event.uid;

		if( typed === null ) {
			state.draft = draftOf( event );
			state.saved = JSON.stringify( state.draft );
			state.file = keep === true ? state.file : null;
			state.preview = keep === true ? state.preview : '';
		}
		else
			state.draft = typed;

		const draft = state.draft;
		const form = el( 'form', { id : 'ws-form', novalidate : true, class : 'ws-form' } );

		const text = function( name, extra ) {
			return el( 'input', Object.assign( { type : 'text', id : 'ws-'+ name, name : name, value : draft[name], disabled : locked, autocomplete : 'off' }, extra || {} ) );
		};
		const area = function( name, rows ) {
			const node = el( 'textarea', { id : 'ws-'+ name, name : name, rows : rows, disabled : locked, class : 'area' } );
			node.value = draft[name];
			return node;
		};
		const moment = function( name ) {
			return el( 'input', { type : 'datetime-local', id : 'ws-'+ name, name : name, value : draft[name], disabled : locked, step : '60' } );
		};

		const main = el( 'div', { class : 'ws-col' },
			el( 'section', { class : 'card pad ws-card', 'aria-labelledby' : 'ws-h-event' },
				el( 'h2', { id : 'ws-h-event', class : 'ws-h', text : t( 'card.event' ) } ),
				fieldOf( 'title', text( 'title' ), { count : limits.title } ),
				fieldOf( 'description', area( 'description', 9 ), { hint : t( 'field.hint-text' ), count : limits.description } ),
				fieldOf( 'location', text( 'location' ), { count : limits.location } )
			),
			el( 'section', { class : 'card pad ws-card', 'aria-labelledby' : 'ws-h-terms' },
				el( 'h2', { id : 'ws-h-terms', class : 'ws-h', text : t( 'card.terms' ) } ),
				fieldOf( 'terms', area( 'terms', 7 ), { hint : t( 'field.hint-terms' ), count : limits.terms } )
			)
		);

		const bannerBlock = bannerOf( event, form );

		if( locked === true )
			bannerBlock.querySelectorAll( 'button, input' ).forEach( function( node ) { node.disabled = true } );

		const side = el( 'div', { class : 'ws-col' },
			event === null ? null : stateBar( event, form ),
			el( 'section', { class : 'card pad ws-card', 'aria-labelledby' : 'ws-h-banner' },
				el( 'h2', { id : 'ws-h-banner', class : 'ws-h', text : t( 'card.banner' ) } ),
				bannerBlock,
				fieldOf( 'image_alt', text( 'image_alt' ), { hint : t( 'field.hint-alt' ), count : limits.image_alt } )
			),
			el( 'section', { class : 'card pad ws-card', 'aria-labelledby' : 'ws-h-when' },
				el( 'h2', { id : 'ws-h-when', class : 'ws-h', text : t( 'card.when' ) } ),
				fieldOf( 'starts_at', moment( 'starts_at' ) ),
				fieldOf( 'ends_at', moment( 'ends_at' ) ),
				el( 'p', { class : 'state-note', text : t( 'field.zone', event === null ? state.timezone : event.timezone ) } )
			),
			el( 'section', { class : 'card pad ws-card', 'aria-labelledby' : 'ws-h-signup' },
				el( 'h2', { id : 'ws-h-signup', class : 'ws-h', text : t( 'card.signup' ) } ),
				fieldOf( 'capacity', el( 'input', { type : 'number', id : 'ws-capacity', name : 'capacity', min : '1', max : String( state.rules.maxCapacity ), step : '1', inputmode : 'numeric', value : draft.capacity, disabled : locked } ), { hint : t( 'field.hint-capacity' ) } ),
				fieldOf( 'signup_until', moment( 'signup_until' ), { hint : t( 'field.hint-signup' ) } ),
				fieldOf( 'cancel_until', moment( 'cancel_until' ), { hint : t( 'field.hint-cancel' ) } )
			),
			el( 'section', { class : 'card pad ws-card', 'aria-labelledby' : 'ws-h-price' },
				el( 'h2', { id : 'ws-h-price', class : 'ws-h', text : t( 'card.price' ) } ),
				fieldOf( 'price', text( 'price', { inputmode : 'decimal', class : 'ws-price' } ), { hint : t( 'field.hint-price' ) } )
			)
		);

		const status = el( 'span', { class : 'state-note ws-saved', id : 'ws-saved', role : 'status' } );
		const save = el( 'button', { type : 'submit', class : 'btn primary', id : 'ws-save', 'aria-keyshortcuts' : 'Control+S Meta+S', text : t( 'card.save' ), disabled : locked } );
		const bar = el( 'div', { class : 'ws-bar' }, status, save );

		form.appendChild( el( 'div', { class : 'ws-grid' }, main, side ) );
		form.appendChild( bar );

		form.addEventListener( 'submit', function( submit ) { submit.preventDefault(); persist( form ) } );
		form.addEventListener( 'input', function() { refreshBar( form ) } );
		form.addEventListener( 'change', function() { refreshBar( form ) } );

		// Ctrl+S and Cmd+S save the card, and the page asks before it lets go of one that holds what was not saved
		inner.submitter( 'card', form, save, dirty );

		// The price is written in the way the CRM writes it once it has been typed
		const price = form.querySelector( '#ws-price' );
		price.addEventListener( 'blur', function() {

			const cents = price.value.trim() === '' ? null : kit.format.parseMoney( price.value.trim() );

			if( cents !== null && cents >= 0 )
				price.value = kit.format.money( cents, '' );
		} );

		// A card drawn again for the same event (a save, a picture, a step) keeps the focus where it was; a card that is opened takes it at its heading, a new one at the title
		const back = /^ws-[a-z_-]+$/.test( active ) === true ? active : '';

		show( [
			head( event === null ? t( 'card.new' ) : ( draft.title === '' ? t( 'card.untitled' ) : draft.title ), { href : '#events', text : t( 'card.back' ) }, event === null ? [] : [ stateChip( event.state ) ] ),
			locked === true ? el( 'p', { class : 'note', text : t( 'card.locked' ) } ) : null,
			form,
			event === null ? null : peopleOf( event ),
			event === null || event.state === 'draft' ? null : messagesOf( event ),
			event === null || INVOICE_STATES.includes( event.state ) === false ? null : invoicesOf( event ),
			event === null || event.project === undefined ? null : projectOf( event ),
		].filter( function( node ) { return node !== null } ), back !== '' && form.querySelector( '#'+ back ) !== null ? form.querySelector( '#'+ back ) : ( event === null && keep !== true ? form.querySelector( '#ws-title' ) : undefined ) );

		refreshBar( form );
	};


	/**
	 *	Tell what the card is: saved, changed or new
	 *
	 *	@param		{Object}	form
	 *
	 *	@return		{void}
	 */
	const refreshBar = function( form ) {

		const note = form.querySelector( '#ws-saved' );

		if( note === null )
			return;

		const dirty = changed( read( form ), state.saved, state.file );

		note.textContent = dirty === true ? t( 'card.changed' ) : ( state.event === null ? '' : t( 'card.saved' ) );

		// What is not saved is held by the page: a link, a key or the back button asks before it lets go
		form.dirty = dirty;

		if( dirty === true )
			inner.arm( form );
		else
			inner.release( form );
	};


	/**
	 *	Whether what the card shows is not saved
	 *
	 *	@return		{boolean}
	 */
	const dirty = function() {

		const form = state.mount === null ? null : state.mount.querySelector( '#ws-form' );

		return state.draft !== null && form !== null && changed( read( form ), state.saved, state.file );
	};


	// --- the steps --------------------------------------------------------------------------------------------------------------------

	/**
	 *	Put an event into the list the page holds, where it is, or at the top
	 *
	 *	@param		{Object}	event
	 *
	 *	@return		{void}
	 */
	const replaceInList = function( event ) {

		if( state.events === null )
			return;

		const summary = {
			uid : event.uid, title : event.title, state : event.state, starts_at : event.starts_at, ends_at : event.ends_at, timezone : event.timezone, location : event.location, capacity : event.capacity, price_cents : event.price_cents,
			thumb : event.images.length === 0 ? '' : event.images[event.images.length - 1].url, past : false,
		};
		const at = state.events.findIndex( function( each ) { return each.uid === event.uid } );

		if( at < 0 )
			state.events.unshift( summary );
		else
			state.events[at] = Object.assign( {}, state.events[at], summary );
	};


	/**
	 *	Save the card: the rules first, then the endpoint. A new event is made, then its picture is sent
	 *
	 *	@param		{Object}	form
	 *
	 *	@return		{Promise}									true where the card is saved
	 */
	const persist = function( form ) {

		if( state.busy === true )
			return Promise.resolve( false );

		unflag( form );

		const draft = read( form );
		const checked = payloadOf( draft );

		if( checked.error !== null ) {
			flag( form, checked.error.field, t( checked.error.key, ...checked.error.params ) );
			return Promise.resolve( false );
		}

		const wasNew = state.event === null;
		const file = state.file;
		const button = form.querySelector( '#ws-save' );

		state.busy = true;
		button.disabled = true;
		form.querySelector( '#ws-saved' ).textContent = t( 'card.saving' );

		return api( 'workshops/save', checked.data ).then( function( answer ) {

			if( answer.ok !== true ) {

				state.busy = false;
				button.disabled = false;

				const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};
				const text = errorText( answer, 'error.request' );

				if( typeof body.field === 'string' && form.querySelector( '#ws-'+ controlOf( body.field ) ) !== null )
					flag( form, controlOf( body.field ), text );
				else if( answer.handled !== true )
					toast( text, true );

				refreshBar( form );
				return false;
			}

			const event = answer.body.event;

			// The picture of a card that was new goes to the event the answer names
			const picture = wasNew === true && file !== null ? upload( 'workshops/image', { uid : event.uid }, file ) : Promise.resolve( null );

			return picture.then( function( sent ) {

				let made = event;

				if( sent !== null && sent.ok === true )
					made = sent.body.event;
				else if( sent !== null )
					toast( failed( sent, 'error.request' ), true );

				state.busy = false;
				state.file = null;
				replaceInList( made );

				if( wasNew === true ) {
					state.draft = null;
					state.current = '#event-'+ made.uid;
					inner.release( form );
					wn.location.hash = state.current;
					toast( t( 'card.made' ) );
				}
				else {
					renderEvent( made, false );
					toast( t( 'card.done' ) );
				}

				return true;
			} );
		} );
	};


	/**
	 *	Save the card first where it was changed, then go on
	 *
	 *	@param		{Object}	form
	 *
	 *	@return		{Promise}									true where the card is saved and there is nothing to lose
	 */
	const saved = function( form ) {
		return changed( read( form ), state.saved, state.file ) === true ? persist( form ) : Promise.resolve( true );
	};


	/**
	 *	Move an event to a state
	 *
	 *	@param		{Object}	event
	 *	@param		{string}	to
	 *	@param		{Object}	form
	 *
	 *	@return		{void}
	 */
	const move = function( event, to, form ) {

		saved( form ).then( function( ok ) {

			if( ok !== true )
				return;

			api( 'workshops/state', { uid: event.uid, state : to } ).then( function( answer ) {

				if( answer.ok !== true ) {

					const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};
					const field = typeof body.field === 'string' && state.mount.querySelector( '#ws-'+ controlOf( body.field ) ) !== null ? controlOf( body.field ) : '';

					if( field !== '' )
						flag( state.mount, field, errorText( answer ) );

					failed( answer, 'error.request' );
					return;
				}

				replaceInList( answer.body.event );
				renderEvent( answer.body.event, false );
				toast( t( 'state.moved', t( 'state.'+ to ) ) );
			} );
		} );
	};


	/**
	 *	Duplicate an event: a draft with everything but the dates; the card of the copy opens
	 *
	 *	@param		{Object}	event
	 *	@param		{Object}	form
	 *
	 *	@return		{void}
	 */
	const duplicate = function( event, form ) {

		saved( form ).then( function( ok ) {

			if( ok !== true )
				return;

			api( 'workshops/duplicate', { uid : event.uid } ).then( function( answer ) {

				if( answer.ok !== true ) {
					failed( answer, 'error.request' );
					return;
				}

				replaceInList( answer.body.event );
				state.draft = null;
				inner.release( form );
				toast( t( 'action.duplicated' ) );
				wn.location.hash = '#event-'+ answer.body.event.uid;
			} );
		} );
	};


	/**
	 *	Delete a draft
	 *
	 *	@param		{Object}	event
	 *
	 *	@return		{void}
	 */
	const remove = function( event ) {

		api( 'workshops/delete', { uid : event.uid } ).then( function( answer ) {

			if( answer.ok !== true ) {
				failed( answer, 'error.request' );
				return;
			}

			state.events = ( state.events || [] ).filter( function( each ) { return each.uid !== event.uid } );
			state.draft = null;
			state.file = null;
			inner.release( state.mount.querySelector( '#ws-form' ) );
			toast( t( 'action.deleted' ) );
			wn.location.hash = '#events';
		} );
	};



	// --- the router -------------------------------------------------------------------------------------------------------------------

	/**
	 *	Read the events of the endpoint into the page
	 *
	 *	@return		{Promise}									true where they are there
	 */
	const load = function() {

		return api( 'workshops/list' ).then( function( answer ) {

			if( answer.ok !== true ) {
				failed( answer, 'list.error' );
				return false;
			}

			state.events = answer.body.events;
			state.now = answer.body.now;
			state.timezone = answer.body.timezone;

			return true;
		} );
	};

	/**
	 *	The screen a hash names: the surface asks it of the app at every change of the hash
	 *
	 *	@param		{string}	hash
	 *
	 *	@return		{Object}									view (list, event, new or checkin) and uid
	 */
	const whereOf = function( hash ) {
		return routeOf( '#'+ String( hash || '' ).replace( /^#/, '' ) );
	};

	/**
	 *	Read what the package gave the page into the state: the part of the data block, and the base the page is served from
	 *
	 *	@return		{void}
	 */
	const configure = function() {

		const data = kit.data( KEY );
		const block = dc.getElementById( 'crm-data' );
		let base = '';

		try {
			base = block === null ? '' : String( JSON.parse( block.textContent ).base || '' );
		}
		catch( e ) {
			base = '';
		}

		state.base = base;
		state.lang = kit.format.locale().slice( 0, 2 );
		state.timezone = data.timezone;
		state.rules = data.rules;
		state.messages = data.messages;
		state.banner = data.banner;
		state.countries = Array.isArray( data.countries ) === true ? data.countries : [];
		state.locales = Array.isArray( data.locales ) === true ? data.locales : [];
		state.locale = data.locale || '';
	};

	/**
	 *	Draw the screen the hash names into the main region of the page
	 *
	 *	@param		{Object}	page						The kit of the page: main, alive, arm and release
	 *	@param		{Object}	where						view and uid
	 *
	 *	@return		{void}
	 */
	const draw = function( page, where ) {

		if( typeof crm.workshops.screens.leave === 'function' )
			crm.workshops.screens.leave();

		inner = page;
		state.view++;
		state.mount = page.main;
		state.busy = false;
		state.timers.forEach( function( id ) { wn.clearTimeout( id ) } );
		state.timers = [];
		configure();

		if( where.view === 'checkin' ) {
			state.current = '#checkin-'+ where.uid;
			crm.workshops.screens.checkin( page, where.uid, state );
			return;
		}

		if( where.view === 'new' ) {
			state.draft = null;
			renderEvent( null, false );
			return;
		}

		if( where.view === 'event' ) {

			show( [ el( 'p', { class : 'state-note', role : 'status', text : t( 'list.loading' ) } ) ] );

			api( 'workshops/get', { uid : where.uid } ).then( function( answer ) {

				if( answer.ok !== true || answer.body === null || typeof answer.body.event !== 'object' ) {
					failed( answer, 'error.request' );
					state.events = state.events === null ? [] : state.events;
					wn.location.hash = '#events';
					return;
				}

				renderEvent( answer.body.event, false );
			} );

			return;
		}

		renderList();

		load().then( function( ok ) {

			renderList();

			if( ok === false )
				state.mount.querySelector( '#ws-status' ).textContent = t( 'list.error' );
		} );
	};

	// The package offers the check-in its place to draw in: the second script of the package registers it with crm.workshops.screens
	crm.kit.publish( 'workshops', { screens : {}, model : { stampText : stampText, countryText : countryText } } );

	crm.apps.add( { key : 'workshops', route : '/crm/workshops', home : 'workshops.home-', where : whereOf, draw : draw } );

} )( window, document );

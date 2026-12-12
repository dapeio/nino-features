/**
 *	CrmExercisesPlan		The tab Exercises of the card of a client, the second script of the package crm-exercises. It docks to the one place the surface offers for it, Nino.crm.cards.addTab( 'client' ), and draws the plan of the client as the
 *						actions crm-exercises/plan, plan-save, item-add, item-save, item-move and item-remove of the endpoint give it: the view of the page (list or calendar) and its text, and the assignments in their order - each with its exercise,
 *						its text, its day, its rhythm, its number of times ("endless" is an empty field), its kind (to check off or permanent) and the stand of each account of the client - with the ways to put one up or down, to take it out of
 *						the plan and to add exercises at the end. Everything of the plan that is typed is one form: one Save (Ctrl+S) writes the page and each assignment that was changed, one after the other, each with the state the answer before
 *						it gave. Adding, moving and taking out are steps of their own and write at once.
 *
 *						The day is the server's: `today` of the answer, never the clock of the browser. The short name of an exercise is text wherever the script has it ('00002' and '2' are two exercises): it is never turned into a number and
 *						never the key of a plain object. Every value that came from the server or from a person - titles, texts, names of accounts - enters the page as text or as the value of a control, never as markup.
 *
 *						THE TWO WINDOWS. Each write sends `was`, the state of the plan as the window read it. Another window that wrote first makes the answer the 409 crm_exercises_changed with the plan as it stands: nothing was written, what the
 *						person typed stays in the fields (the drafts are kept apart from the stored plan), and a box says what differs, with the two ways on - keep what was typed, which the next Save writes over the stored version, or take the
 *						stored one. A type of exercises that cannot be read is a sentence and no plan, and a client that is gone is another: never an empty list in their place.
 */

( function( wn, dc ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-exercises' );
	const KEY = 'crm-exercises';
	const TYPE = 'crm-exercises';

	// The fields of an assignment that the form holds, in the order a conflict lists them
	const FIELDS = [ 'text', 'day', 'rhythm', 'times', 'mode' ];
	const RHYTHMS = [ 'once', 'daily', 'weekly' ];
	const MODES = [ 'check', 'permanent' ];
	const VIEWS = [ 'list', 'calendar' ];

	// The days the server takes (Schedule::FIRST and LAST)
	const FIRST = '2000-01-01';
	const LAST = '2100-12-31';

	// The icon the surface has no drawing of (Lucide, as the workbench draws it)
	const PLUS = [ 'M5 12h14', 'M12 5v14' ];

	// --- Small helpers -------------------------------------------------------------------------------------------------

	/**
	 *	The plus of the button that adds: the surface has no such icon, so the package draws it the way the surface draws its own
	 *
	 *	@return		{Object}									The svg
	 */
	const plusIcon = function() {

		const space = 'http://www.w3.org/2000/svg';
		const svg = dc.createElementNS( space, 'svg' );

		[ [ 'class', 'crm-icon' ], [ 'width', '16' ], [ 'height', '16' ], [ 'viewBox', '0 0 24 24' ], [ 'fill', 'none' ], [ 'stroke', 'currentColor' ], [ 'stroke-width', '2' ], [ 'stroke-linecap', 'round' ], [ 'stroke-linejoin', 'round' ], [ 'aria-hidden', 'true' ], [ 'focusable', 'false' ] ].forEach( function( pair ) { svg.setAttribute( pair[0], pair[1] ) } );

		PLUS.forEach( function( path ) {

			const shape = dc.createElementNS( space, 'path' );

			shape.setAttribute( 'd', path );
			svg.appendChild( shape );
		} );

		return svg;
	};

	/**
	 *	@param		{string}	uri							As elements/list has it: /crm-exercises/00001
	 *
	 *	@return		{string}									The short name, as text
	 */
	const idOf = function( uri ) {
		return String( uri ).split( '/' ).pop();
	};

	/**
	 *	The part of the package in the data block: what the account may do, and the language the exercises are written in
	 *
	 *	@return		{Object}									elements and native
	 */
	const setup = function() {

		const data = kit.data( KEY );
		const given = data !== null && typeof data === 'object' ? data : {};

		return { elements : given.elements === true, native : typeof given.native === 'string' ? given.native : '' };
	};

	/**
	 *	The title an assignment is shown by: the exercise's, else its short name; an exercise that is gone is said so
	 *
	 *	@param		{Object}	item
	 *
	 *	@return		{string}
	 */
	const titleOf = function( item ) {

		if( item.missing === true )
			return kit.t( 'exercises.missing-title', item.exercise );

		return item.title !== '' ? item.title : item.exercise;
	};

	/**
	 *	The assignment as it is stored, in the shape of the form's fields: the number of times is text, an empty one is endless
	 *
	 *	@param		{Object}	item
	 *
	 *	@return		{Object}									text, day, rhythm, times, mode
	 */
	const savedOf = function( item ) {
		return { text : item.text, day : item.day, rhythm : item.rhythm, times : item.times === 0 ? '' : String( item.times ), mode : item.mode };
	};

	/**
	 *	The name an account is shown by: its name, else its address, else its id
	 *
	 *	@param		{Object|undefined}	account
	 *	@param		{string}			member
	 *
	 *	@return		{string}
	 */
	const nameOf = function( account, member ) {

		if( account === undefined )
			return member;

		return account.name !== '' ? account.name : ( account.email !== '' ? account.email : member );
	};

	/**
	 *	The stand of one account at one assignment in a short sentence: done on a day, or open; for an assignment with a day, how many of the occurrences up to today it has ticked, and when it ticked the last
	 *
	 *	@param		{Object}	item
	 *	@param		{Object}	stand						One entry of the stand of the answer
	 *	@param		{string}	who
	 *
	 *	@return		{string}
	 */
	const standText = function( item, stand, who ) {

		if( item.day === '' )
			return stand.whole === true ? kit.t( 'exercises.plan-stand-done', who, kit.dmy( stand.whole_at ) ) : kit.t( 'exercises.plan-stand-open', who );

		if( stand.due === 0 )
			return kit.t( 'exercises.plan-stand-none-due', who );

		return stand.done > 0 && stand.last_day !== '' ? kit.t( 'exercises.plan-stand-last', who, stand.done, stand.due, kit.dmy( stand.last_day ) ) : kit.t( 'exercises.plan-stand-count', who, stand.done, stand.due );
	};

	/**
	 *	Whether an answer is the refusal of a write that another window made: 409 with the plan as it stands
	 *
	 *	@param		{Object}	answer
	 *
	 *	@return		{boolean}
	 */
	const changedBy = function( answer ) {

		const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : null;

		return answer.ok !== true && answer.status === 409 && body !== null && body.code === 'crm_exercises_changed' && body.plan !== null && typeof body.plan === 'object' && Array.isArray( body.items ) === true;
	};

	// --- The tab -------------------------------------------------------------------------------------------------------

	/**
	 *	The tab of one client
	 *
	 *	@param		{Object}	inner						The kit of the card
	 *	@param		{Object}	record					The data of the card: record.client
	 *
	 *	@return		{Object}									The node the tab is drawn in
	 */
	const planTab = function( inner, record ) {

		const client = String( record.client.id );
		const box = kit.el( 'div', { id : 'client-exercises' }, kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		// The plan as the server gave it last, and what the person typed beside it: a field that is not in the drafts is the stored one
		let plan = null;
		const drafts = { view : null, text : null, items : new Map() };
		let conflict = null;
		let busy = false;
		let problem = '';
		// What a Save that stopped says of the assignment it stopped at and of what was not sent after it
		let stopped = '';
		const controls = new Map();

		const savedPlan = function() {
			return { view : plan.plan.view, text : plan.plan.text };
		};

		const heldPlan = function() {
			return { view : drafts.view ?? plan.plan.view, text : drafts.text ?? plan.plan.text };
		};

		// An assignment as the page holds it: what is stored, with the fields the person typed over it. A field that was not typed is the stored one, whatever another window made of it
		const heldItem = function( item ) {
			return Object.assign( {}, savedOf( item ), drafts.items.get( item.id ) ?? {} );
		};

		const itemDirty = function( item ) {

			const typed = drafts.items.get( item.id );

			return typed !== undefined && Object.keys( typed ).some( function( key ) { return typed[key] !== savedOf( item )[key] } );
		};

		// The draft of an assignment holds the typed fields only; one that is the stored value is no draft
		const prune = function( item ) {

			const typed = drafts.items.get( item.id );

			if( typed === undefined )
				return;

			Object.keys( typed ).forEach( function( key ) {
				if( typed[key] === savedOf( item )[key] )
					delete typed[key];
			} );

			if( Object.keys( typed ).length === 0 )
				drafts.items.delete( item.id );
		};

		const planDirty = function() {
			return plan !== null && ( heldPlan().view !== plan.plan.view || heldPlan().text !== plan.plan.text );
		};

		const dirty = function() {
			return plan !== null && ( planDirty() === true || plan.items.some( itemDirty ) === true );
		};

		/**
		 *	Take an answer of the server as the stored plan: the drafts that are the stored version now are dropped, and so are those of an assignment that is gone
		 *
		 *	@param		{Object}	body
		 *
		 *	@return		{void}
		 */
		const take = function( body ) {

			plan = body;

			const there = new Set( plan.items.map( function( item ) { return item.id } ) );

			Array.from( drafts.items.keys() ).forEach( function( id ) {
				if( there.has( id ) === false )
					drafts.items.delete( id );
			} );

			plan.items.forEach( prune );

			if( drafts.view === plan.plan.view )
				drafts.view = null;

			if( drafts.text === plan.plan.text )
				drafts.text = null;
		};

		const edit = function( item, key, value ) {

			const typed = drafts.items.get( item.id ) ?? {};

			typed[key] = value;
			drafts.items.set( item.id, typed );
			prune( item );
		};

		// --- What the person is told, and where ---

		const say = function( text ) {

			problem = text;

			const line = box.querySelector( '#plan-problem' );

			if( line !== null )
				line.textContent = text;
		};

		/**
		 *	A plan that cannot be shown: the sentence of why, and a button to read it again. Nothing is drawn in its place that looks like a plan
		 *
		 *	@param		{Object}	answer
		 *	@param		{string}	fallback
		 *
		 *	@return		{void}
		 */
		const failedAt = function( answer, fallback ) {

			const code = answer.body !== null && typeof answer.body === 'object' ? answer.body.code : '';
			const kind = code === 'crm_exercises_type' || code === 'crm_exercises_type_saved' ? 'type' : ( code === 'crm_exercises_client' ? 'client-gone' : null );

			plan = null;
			kit.clear( box );
			box.appendChild( kit.note( 'bad', kit.el( 'span', { id : 'plan-state', dataset : { state : kind === null ? 'failed' : kind }, text : kind === null ? kit.failed( answer, fallback ) : kit.t( kind === 'type' ? 'exercises.plan-type' : 'exercises.plan-client-gone' ) } ),
				kit.el( 'button', { type : 'button', class : 'btn sm', id : 'plan-retry', text : kit.t( 'page.retry' ), on : { click : function() { load() } } } ) ) );
		};

		// --- The head: the view and the text of the page ---

		const headCard = function() {

			const held = heldPlan();
			const view = kit.el( 'select', { id : 'plan-view', 'aria-describedby' : 'plan-view-hint' }, VIEWS.map( function( one ) { return kit.el( 'option', { value : one, selected : held.view === one, text : kit.t( 'exercises.plan-view-'+ one ) } ) } ) );
			const text = kit.el( 'textarea', { id : 'plan-text', rows : 3, maxlength : '2000', 'aria-describedby' : 'plan-text-hint', value : held.text } );

			view.addEventListener( 'change', function() {
				drafts.view = view.value === plan.plan.view ? null : view.value;
			} );
			text.addEventListener( 'input', function() {
				drafts.text = text.value === plan.plan.text ? null : text.value;
			} );

			return kit.el( 'section', { class : 'card pad', id : 'plan-head' }, kit.el( 'h3', { text : kit.t( 'exercises.plan-title' ) } ),
				kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : kit.t( 'exercises.plan-view' ) } ), view, kit.el( 'span', { class : 'state-note', id : 'plan-view-hint', text : kit.t( 'exercises.plan-view-hint' ) } ) ),
				kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : kit.t( 'exercises.plan-text' ) } ), text, kit.el( 'span', { class : 'state-note', id : 'plan-text-hint', text : kit.t( 'exercises.plan-text-hint' ) } ) ) );
		};

		// --- The assignments ---

		/**
		 *	Make the controls of a row agree with what it holds: without a day there is no rhythm and no number of times, and a permanent assignment has no stand
		 *
		 *	@param		{Object}	item
		 *	@param		{Object}	row							The controls of the row
		 *
		 *	@return		{void}
		 */
		const sync = function( item, row ) {

			const held = heldItem( item );
			const dated = held.day !== '';

			row.rhythm.disabled = dated === false;
			row.times.disabled = dated === false;
			row.rhythm.value = held.rhythm;
			row.times.value = held.times;

			if( row.stand !== null )
				row.stand.hidden = held.mode === 'permanent';
		};

		const move = function( at, step ) {

			const ids = plan.items.map( function( item ) { return item.id } );
			const mine = ids[at];

			ids.splice( at, 1 );
			ids.splice( at + step, 0, mine );

			write( 'crm-exercises/item-move', { ids : ids }, 'exercises.plan-error-move' ).then( function( answer ) {

				if( answer === null )
					return;

				take( answer.body );
				conflict = null;
				draw();
				kit.toast( kit.t( 'exercises.moved' ) );

				// The button that was pressed, or - where it is off, as the up of the first - the other way, or the first button of the row: the focus is never left on nothing
				const row = box.querySelector( '[data-id="'+ String( mine )+ '"]' );

				if( row !== null ) {

					const act = step < 0 ? 'up' : 'down';
					const wanted = [ act, act === 'up' ? 'down' : 'up' ].map( function( name ) { return row.querySelector( '[data-act="'+ name+ '"]' ) } );
					const target = wanted.find( function( one ) { return one !== null && one.disabled !== true } ) ?? Array.from( row.querySelectorAll( 'button' ) ).find( function( one ) { return one.disabled !== true } );

					if( target !== undefined )
						target.focus();
				}
			} );
		};

		const remove = function( item ) {

			const run = function() {

				write( 'crm-exercises/item-remove', { id : item.id }, 'exercises.plan-error-remove' ).then( function( answer ) {

					if( answer === null )
						return;

					drafts.items.delete( item.id );
					take( answer.body );
					conflict = null;
					draw();
					kit.toast( kit.t( 'exercises.plan-removed' ) );

					const next = box.querySelector( plan.items.length === 0 ? '#plan-add' : '#plan-items-title' );

					if( next !== null )
						next.focus();
				} );
			};

			// The ticks of the accounts go with the assignment: the person is asked before they do
			if( item.ticks === 0 ) {
				run();
				return;
			}

			kit.ask( { title : kit.t( 'exercises.plan-remove-title' ), text : kit.t( item.ticks === 1 ? 'exercises.plan-remove-ticks-one' : 'exercises.plan-remove-ticks-many', titleOf( item ), item.ticks ), yes : kit.t( 'exercises.plan-remove' ), danger : true } ).then( function( yes ) {

				if( yes === true && inner.alive() === true )
					run();
			} );
		};

		const row = function( item, at ) {

			const held = heldItem( item );
			const id = String( item.id );
			const label = function( word ) { return kit.t( 'exercises.plan-f-'+ word ) };
			const mine = { stand : null };
			const state = item.missing === true ? 'missing' : ( item.hidden === true ? 'hidden' : 'ok' );
			const heading = 'plan-title-'+ id;

			mine.text = kit.el( 'textarea', { id : 'plan-text-'+ id, rows : 2, maxlength : '1000', 'aria-describedby' : heading, value : held.text, on : { input : function( event ) { edit( item, 'text', event.target.value ) } } } );
			mine.day = kit.el( 'input', { id : 'plan-day-'+ id, type : 'date', min : FIRST, max : LAST, 'aria-describedby' : heading, value : held.day, on : { input : function( event ) {

				edit( item, 'day', event.target.value );

				// An assignment with no day does not repeat: the server refuses a rhythm without one
				if( event.target.value === '' ) {
					edit( item, 'rhythm', 'once' );
					edit( item, 'times', '' );
				}

				sync( item, mine );
			} } } );
			mine.rhythm = kit.el( 'select', { id : 'plan-rhythm-'+ id, 'aria-describedby' : heading, disabled : held.day === '', on : { change : function( event ) { edit( item, 'rhythm', event.target.value ) } } },
				RHYTHMS.map( function( one ) { return kit.el( 'option', { value : one, selected : held.rhythm === one, text : kit.t( 'exercises.plan-rhythm-'+ one ) } ) } ) );
			mine.times = kit.el( 'input', { id : 'plan-times-'+ id, type : 'text', inputmode : 'numeric', autocomplete : 'off', maxlength : '3', placeholder : kit.t( 'exercises.plan-endless' ), 'aria-describedby' : heading, disabled : held.day === '', value : held.times, on : { input : function( event ) { edit( item, 'times', event.target.value.trim() ) } } } );
			mine.mode = kit.el( 'select', { id : 'plan-mode-'+ id, 'aria-describedby' : heading, on : { change : function( event ) {

				edit( item, 'mode', event.target.value );
				sync( item, mine );
			} } }, MODES.map( function( one ) { return kit.el( 'option', { value : one, selected : held.mode === one, text : kit.t( 'exercises.plan-mode-'+ one ) } ) } ) );

			controls.set( item.id, mine );

			// The stand of each account at the assignment as it is stored: the sentence of an account without a name says its address
			const accounts = new Map( plan.accounts.map( function( account ) { return [ account.id, account ] } ) );

			if( item.stand !== null ) {

				mine.stand = kit.el( 'ul', { class : 'plan-stand', id : 'plan-stand-'+ id, 'aria-label' : kit.t( 'exercises.plan-stand' ), hidden : held.mode === 'permanent' },
					item.stand.map( function( stand ) { return kit.el( 'li', { dataset : { member : stand.member }, text : standText( item, stand, nameOf( accounts.get( stand.member ), stand.member ) ) } ) } ) );
			}

			return kit.el( 'li', { class : 'plan-item', dataset : { id : id, exercise : item.exercise, state : state } },
				kit.el( 'div', { class : 'plan-top' },
					kit.el( 'span', { class : 'plan-no', 'aria-hidden' : 'true', text : String( at + 1 )+ '.' } ),
					kit.el( 'strong', { class : 'plan-title', id : heading, text : titleOf( item ) } ),
					item.hidden === true ? kit.badge( 'muted', kit.t( 'exercises.f-hidden' ) ) : null,
					kit.el( 'span', { class : 'grow' } ),
					kit.el( 'div', { class : 'plan-actions actions' },
						kit.iconButton( 'arrow-up', kit.t( 'exercises.action-of', kit.t( 'exercises.media-up' ), titleOf( item ) ), { dataset : { act : 'up' }, disabled : at === 0, on : { click : function() { move( at, -1 ) } } } ),
						kit.iconButton( 'arrow-down', kit.t( 'exercises.action-of', kit.t( 'exercises.media-down' ), titleOf( item ) ), { dataset : { act : 'down' }, disabled : at === plan.items.length - 1, on : { click : function() { move( at, 1 ) } } } ),
						kit.iconButton( 'trash-2', kit.t( 'exercises.action-of', kit.t( 'exercises.plan-remove' ), titleOf( item ) ), { danger : true, dataset : { act : 'remove' }, on : { click : function() { remove( item ) } } } ) ) ),
				item.missing === true ? kit.el( 'p', { class : 'state-note bad', dataset : { note : 'missing' }, text : kit.t( 'exercises.exercise-gone' ) } ) : null,
				kit.el( 'div', { class : 'plan-fields' },
					kit.el( 'label', { class : 'field plan-wide' }, kit.el( 'span', { text : label( 'text' ) } ), mine.text ),
					kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : label( 'day' ) } ), mine.day ),
					kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : label( 'rhythm' ) } ), mine.rhythm ),
					kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : label( 'times' ) } ), mine.times ),
					kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : label( 'mode' ) } ), mine.mode ) ),
				mine.stand );
		};

		const itemsCard = function() {

			controls.clear();

			const rights = setup();
			const add = rights.elements === true
				? kit.el( 'button', { type : 'button', class : 'btn', id : 'plan-add', on : { click : function() { choose() } } }, plusIcon(), kit.el( 'span', { text : kit.t( 'exercises.plan-add' ) } ) )
				: null;

			return kit.el( 'section', { class : 'card pad', id : 'plan-items' },
				kit.el( 'div', { class : 'plan-bar' },
					kit.el( 'h3', { id : 'plan-items-title', tabindex : '-1', text : kit.t( 'exercises.plan-items' ) } ),
					kit.el( 'span', { class: 'state-note', id : 'plan-today', text : kit.t( 'exercises.plan-today', kit.dmy( plan.today ) ) } ),
					kit.el( 'span', { class : 'grow' } ),
					add ),
				add === null ? kit.el( 'p', { class : 'state-note', id : 'plan-denied', text : kit.t( 'exercises.denied-elements' ) } ) : null,
				plan.accounts.length === 0 ? kit.el( 'p', { class : 'state-note', id : 'plan-no-accounts', text : kit.t( 'exercises.plan-no-accounts' ) } ) : null,
				plan.items.length === 0
					? kit.el( 'p', { class : 'state-note', id : 'plan-empty', text : kit.t( 'exercises.plan-empty' ) } )
					: kit.el( 'ol', { class : 'plan-list', id : 'plan-list', 'aria-label' : kit.t( 'exercises.plan-list' ) }, plan.items.map( function( item, at ) { return row( item, at ) } ) ) );
		};

		// --- Two windows ---

		/**
		 *	The words a field is said in when a conflict lists it
		 *
		 *	@param		{string}	key
		 *	@param		{string}	value
		 *
		 *	@return		{string}
		 */
		const said = function( key, value ) {

			if( value === '' )
				return kit.t( key === 'times' ? 'exercises.plan-endless' : 'exercises.conflict-empty' );

			if( key === 'rhythm' || key === 'mode' )
				return kit.t( 'exercises.plan-'+ key+ '-'+ value );

			if( key === 'view' )
				return kit.t( 'exercises.plan-view-'+ value );

			return key === 'day' ? kit.dmy( value ) : value;
		};

		/**
		 *	The fields where what was typed differs from what is stored
		 *
		 *	@return		{Array}										[ label, stored, typed ] for each
		 */
		const differences = function() {

			const lines = [];
			const held = heldPlan();
			const saved = savedPlan();

			[ 'view', 'text' ].forEach( function( key ) {
				if( held[key] !== saved[key] )
					lines.push( [ kit.t( 'exercises.plan-title' )+ ' – '+ kit.t( 'exercises.plan-'+ key ), said( key, saved[key] ), said( key, held[key] ) ] );
			} );

			plan.items.forEach( function( item ) {
				if( drafts.items.has( item.id ) === true )
					FIELDS.forEach( function( key ) {
						if( Object.hasOwn( drafts.items.get( item.id ), key ) === true && heldItem( item )[key] !== savedOf( item )[key] )
							lines.push( [ titleOf( item )+ ' – '+ kit.t( 'exercises.plan-f-'+ key ), said( key, savedOf( item )[key] ), said( key, heldItem( item )[key] ) ] );
					} );
			} );

			return lines;
		};

		const conflictBox = function() {

			const holder = kit.el( 'div', { id : 'plan-conflict' } );

			if( conflict === null )
				return holder;

			const title = kit.el( 'h4', { id : 'plan-conflict-title', tabindex : '-1', text : kit.t( 'exercises.plan-conflict-title' ) } );
			const lines = differences();
			const kept = dirty();

			holder.appendChild( kit.el( 'section', { class : 'card pad', role : 'group', 'aria-labelledby' : 'plan-conflict-title' }, title,
				kit.note( 'bad', kit.el( 'span', { id : 'plan-conflict-text', text : kit.t( kept === true ? 'exercises.plan-conflict-kept' : 'exercises.plan-conflict-text' ) } ) ),
				lines.length === 0 ? null : kit.kv( lines.map( function( line ) {
					return [ line[0], kit.el( 'div', {},
						kit.el( 'div', {}, kit.el( 'span', { class : 'state-note', text : kit.t( 'exercises.conflict-theirs' ) } ), ' ', kit.el( 'span', { class : 'pre', text : line[1] } ) ),
						kit.el( 'div', {}, kit.el( 'span', { class : 'state-note', text : kit.t( 'exercises.conflict-yours' ) } ), ' ', kit.el( 'span', { class : 'pre', text : line[2] } ) ) ) ];
				} ) ),
				stopped === '' ? null : kit.el( 'p', { class : 'state-note', id : 'plan-conflict-stopped', text : stopped } ),
				kept === false ? null : kit.el( 'div', { class : 'actions top' },
					kit.el( 'button', { type : 'button', class : 'btn', id : 'plan-conflict-mine', text : kit.t( 'exercises.plan-conflict-mine' ), on : { click : function() {
						conflict = null;
						draw();
						box.querySelector( '#plan-save' ).focus();
					} } } ),
					kit.el( 'button', { type : 'button', class : 'btn', id : 'plan-conflict-take', text : kit.t( 'exercises.plan-conflict-take' ), on : { click : function() {
						drafts.view = null;
						drafts.text = null;
						drafts.items.clear();
						conflict = null;
						draw();
						kit.toast( kit.t( 'exercises.plan-conflict-taken' ) );
						box.querySelector( '#plan-items-title' ).focus();
					} } } ) ) ) );

			return holder;
		};

		/**
		 *	The stored plan after another window changed it: shown, with what was typed kept
		 *
		 *	@param		{Object}	answer					The 409
		 *
		 *	@return		{void}
		 */
		const conflicted = function( answer ) {

			take( answer.body );
			conflict = { at : plan.plan.changed };
			draw();

			const title = box.querySelector( '#plan-conflict-title' );

			if( title !== null )
				title.focus();
		};

		// --- Writing ---

		/**
		 *	One request that writes the plan: one at a time, with the state the window read. What is not a success is dealt with here: the answer is null then and the person has been told
		 *
		 *	@param		{string}	action
		 *	@param		{Object}	data
		 *	@param		{string}	fallback				The word for what failed
		 *
		 *	@return		{Promise}									The answer, or null
		 */
		const write = function( action, data, fallback ) {

			if( busy === true || plan === null )
				return Promise.resolve( null );

			busy = true;

			return inner.api( action, Object.assign( { client : client, was : plan.plan.changed }, data ) ).then( function( answer ) {

				busy = false;

				if( inner.alive() !== true )
					return null;

				if( answer.ok === true ) {
					problem = '';
					return answer;
				}

				refused( answer, fallback );

				return null;
			} );
		};

		/**
		 *	What a refusal of a write says and does
		 *
		 *	@param		{Object}	answer
		 *	@param		{string}	fallback
		 *
		 *	@return		{void}
		 */
		const refused = function( answer, fallback ) {

			const code = answer.body !== null && typeof answer.body === 'object' ? answer.body.code : '';

			if( changedBy( answer ) === true ) {
				conflicted( answer );
				return;
			}

			// The plan is saved and cannot be read, or the client is gone: there is no plan to show
			if( code === 'crm_exercises_type_saved' || code === 'crm_exercises_client' ) {
				failedAt( answer, fallback );
				return;
			}

			say( kit.failed( answer, fallback )+ ( stopped === '' ? '' : ' '+ stopped ) );

			// An assignment that another window took out: the plan as it stands is read again, and what was typed is kept for the ones that are left
			if( code === 'crm_exercises_item' )
				reread();
		};

		const reread = function() {

			inner.api( 'crm-exercises/plan', { client : client } ).then( function( answer ) {

				if( inner.alive() !== true || answer.ok !== true )
					return;

				take( answer.body );
				draw();
			} );
		};

		/**
		 *	The fields of the assignments as they are sent, checked: the problem is the control and the sentence
		 *
		 *	@param		{Object}	item
		 *
		 *	@return		{Object|null}							The fields, or null after the problem was said
		 */
		const checked = function( item ) {

			const held = heldItem( item );
			const mine = controls.get( item.id );

			// A day half typed is no day: the field says '' then, which would drop the day without a word
			if( mine !== undefined && mine.day.validity !== undefined && mine.day.validity.badInput === true ) {
				problemAt( mine.day, kit.t( 'exercises.plan-problem-day' ) );
				return null;
			}

			if( held.day !== '' && ( held.day < FIRST || held.day > LAST ) ) {
				problemAt( mine === undefined ? null : mine.day, kit.t( 'exercises.plan-problem-day' ) );
				return null;
			}

			if( /^[0-9]{0,3}$/.test( held.times ) === false ) {
				problemAt( mine === undefined ? null : mine.times, kit.t( 'exercises.plan-problem-times' ) );
				return null;
			}

			// The exercise is named as it is stored, as text: the server holds an assignment to the one it has
			return { id : item.id, exercise : item.exercise, text : held.text, day : held.day, rhythm : held.day === '' ? 'once' : held.rhythm, times : held.times === '' ? 0 : Number( held.times ), mode : held.mode };
		};

		const problemAt = function( control, text ) {

			say( text );
			kit.toast( text, true );

			if( control !== null )
				control.focus();
		};

		const save = function() {

			if( busy === true || plan === null )
				return;

			say( '' );

			if( dirty() === false ) {
				kit.toast( kit.t( 'exercises.no-changes' ) );
				return;
			}

			// What is sent is checked before the first request: a plan is not half saved for a field that was wrong
			const steps = [];

			if( planDirty() === true )
				steps.push( [ 'crm-exercises/plan-save', heldPlan() ] );

			for( const item of plan.items ) {

				if( itemDirty( item ) === false )
					continue;

				const fields = checked( item );

				if( fields === null )
					return;

				steps.push( [ 'crm-exercises/item-save', fields ] );
			}

			const button = box.querySelector( '#plan-save' );
			const wasId = dc.activeElement !== null && dc.activeElement !== undefined && typeof dc.activeElement.id === 'string' ? dc.activeElement.id : '';

			stopped = '';
			button.disabled = true;

			/**
			 *	What a Save that stops at a step says: which assignment it stopped at, what was saved before it is saved, and the steps after it were not sent
			 */
			const stopNote = function( at ) {

				const item = steps[at][0] === 'crm-exercises/item-save' ? plan.items.find( function( one ) { return one.id === steps[at][1].id } ) : undefined;
				const parts = [ item === undefined ? kit.t( 'exercises.plan-stopped-page' ) : kit.t( 'exercises.plan-stopped', plan.items.indexOf( item ) + 1, titleOf( item ) ) ];

				if( at > 0 )
					parts.push( kit.t( 'exercises.plan-stopped-saved' ) );

				if( at < steps.length - 1 )
					parts.push( kit.t( 'exercises.plan-stopped-rest' ) );

				return parts.join( ' ' );
			};

			// One after the other, each with the state the one before it gave; the first that is refused stops the run, and what was saved stays saved
			const run = function( at ) {

				if( at === steps.length ) {
					conflict = null;
					draw();
					kit.toast( kit.t( 'exercises.plan-saved' ) );
					return Promise.resolve();
				}

				stopped = stopNote( at );

				return write( steps[at][0], steps[at][1], 'exercises.plan-error-save' ).then( function( answer ) {

					// Refused: what was saved before is shown and what was not is still in the fields (a 409 has drawn the plan already)
					if( answer === null ) {

						if( inner.alive() === true && plan !== null && conflict === null )
							draw();

						return Promise.resolve();
					}

					stopped = '';

					if( steps[at][0] === 'crm-exercises/plan-save' ) {
						drafts.view = null;
						drafts.text = null;
					}
					else
						drafts.items.delete( steps[at][1].id );

					take( answer.body );

					return run( at + 1 );
				} );
			};

			run( 0 ).then( function() {

				if( inner.alive() !== true )
					return;

				const again = box.querySelector( '#plan-save' );

				if( again !== null )
					again.disabled = false;

				// The plan is drawn anew: the focus goes back to the field the Save was pressed in, or to the Save, unless a box of a conflict has taken it
				const back = wasId === '' || conflict !== null ? null : box.querySelector( '#'+ wasId );

				if( back !== null )
					back.focus();
			} );
		};

		// --- Adding ---

		const choose = function() {

			const rights = setup();

			if( busy === true || rights.elements !== true )
				return;

			inner.api( 'elements/list', { type : TYPE, locale : rights.native } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					say( kit.failed( answer, 'exercises.plan-error-add' ) );
					return;
				}

				// The exercises that are offered: the ones that are not hidden, by name. A name is text
				const rows = answer.body.elements.map( function( one ) {

					const values = one.values !== null && typeof one.values === 'object' ? one.values : {};

					return { id : idOf( one.uri ), title : typeof values.title === 'string' ? values.title : '', hidden : values.hidden === true };
				} ).filter( function( one ) { return one.hidden === false } ).sort( function( a, b ) {
					return ( a.title || a.id ).toLowerCase().localeCompare( ( b.title || b.id ).toLowerCase(), kit.format.locale() === 'de_DE' ? 'de' : 'en', { numeric : true } ) || ( a.id < b.id ? -1 : ( a.id > b.id ? 1 : 0 ) );
				} );

				pick( rows );
			} );
		};

		/**
		 *	The dialog that adds exercises: a search, a box for each exercise that is not hidden, and the ones that are ticked go to the end of the plan in the order they were ticked
		 *
		 *	@param		{Array}		rows
		 *
		 *	@return		{void}
		 */
		const pick = function( rows ) {

			const chosen = [];
			let added = -1;
			const count = kit.el( 'p', { class : 'state-note', id : 'plan-picker-count', role : 'status', text : kit.t( 'exercises.plan-picker-count', 0 ) } );
			const none = kit.el( 'p', { class : 'state-note', id : 'plan-picker-none', hidden : true, text : kit.t( 'exercises.none' ) } );
			const items = rows.map( function( one ) {

				const name = one.title !== '' ? one.title : one.id;
				const input = kit.el( 'input', { type : 'checkbox', id : 'plan-pick-'+ one.id, value : one.id, on : { change : function() {

					const at = chosen.indexOf( one.id );

					if( input.checked === true && at === -1 )
						chosen.push( one.id );

					if( input.checked !== true && at !== -1 )
						chosen.splice( at, 1 );

					count.textContent = kit.t( 'exercises.plan-picker-count', chosen.length );
				} } } );

				return { id : one.id, name : name, node : kit.el( 'li', { dataset : { id : one.id } }, kit.el( 'label', { class : 'check' }, input, kit.el( 'span', { text : name } ) ) ) };
			} );
			const search = kit.el( 'input', { type : 'search', id : 'plan-picker-search', autocomplete : 'off', 'aria-controls' : 'plan-picker-list', on : {
				input : function( event ) {

					const query = event.target.value.trim().toLowerCase();
					let shown = 0;

					items.forEach( function( one ) {

						const hit = query === '' || ( one.name+ ' '+ one.id ).toLowerCase().includes( query );

						one.node.hidden = hit === false;
						shown += hit === true ? 1 : 0;
					} );

					none.hidden = shown > 0;
				},
				// Enter in the search is no answer of the dialog
				keydown : function( event ) { if( event.key === 'Enter' ) event.preventDefault() },
			} } );
			const body = items.length === 0
				? kit.el( 'p', { class : 'state-note', id : 'plan-picker-empty' }, kit.t( 'exercises.plan-picker-empty' ), ' ', kit.link( '#exercises', kit.t( 'exercises.plan-picker-library' ) ) )
				: kit.el( 'div', { class : 'plan-picker' }, kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : kit.t( 'exercises.search' ) } ), search ), count, none,
					kit.el( 'ul', { class : 'plan-picker-list', id : 'plan-picker-list' }, items.map( function( one ) { return one.node } ) ) );

			if( items.length === 0 ) {
				kit.dialog( { title : kit.t( 'exercises.plan-picker-title' ), body : body, yes : kit.t( 'dialog.close' ), no : kit.t( 'form.cancel' ) } );
				return;
			}

			kit.dialog( { title : kit.t( 'exercises.plan-picker-title' ), body : body, yes : kit.t( 'exercises.plan-picker-yes' ), shortcut : true, wide : true, run : function() {

				if( chosen.length === 0 )
					return Promise.resolve( kit.t( 'exercises.plan-picker-choose' ) );

				return write( 'crm-exercises/item-add', { exercises : chosen.slice() }, 'exercises.plan-error-add' ).then( function( answer ) {

					// A refusal of the write has been said; the dialog is closed after a 409 (the plan on the page is the new one) and stays open for the others, with the sentence
					if( answer === null )
						return conflict !== null ? true : ( problem !== '' ? problem : kit.t( 'exercises.plan-error-add' ) );

					added = plan.items.length;

					take( answer.body );
					conflict = null;
					draw();
					kit.toast( kit.t( chosen.length === 1 ? 'exercises.plan-added-one' : 'exercises.plan-added-many', chosen.length ) );

					return true;
				} );
			} } ).then( function( values ) {

				// The dialog gives the focus back to the button that opened it, which the plan has drawn anew: the focus goes to the text of the first assignment that was added, once the dialog is shut
				if( values === null || added === -1 || inner.alive() !== true )
					return;

				const first = box.querySelectorAll( '.plan-item' )[added];

				if( first !== undefined )
					first.querySelector( 'textarea' ).focus();
			} );
		};

		// --- The whole tab ---

		const draw = function() {

			kit.clear( box );

			const button = kit.el( 'button', { type : 'button', class : 'btn primary', id : 'plan-save', title : kit.t( 'save.shortcut' ), text : kit.t( 'form.save' ), on : { click : function() { submit() } } } );

			box.appendChild( conflictBox() );
			box.appendChild( headCard() );
			box.appendChild( itemsCard() );
			box.appendChild( kit.el( 'div', { class : 'actions top plan-save' }, button, kit.el( 'span', { class : 'state-note bad', id : 'plan-problem', role : 'alert', text : problem } ) ) );
		};

		// The save the button and Ctrl+S both run
		const submit = function() {
			save();
		};

		const load = function() {

			kit.clear( box );
			box.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

			inner.api( 'crm-exercises/plan', { client : client } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					failedAt( answer, 'exercises.plan-error-load' );
					return;
				}

				take( answer.body );
				draw();
				inner.saver( 'tab', box, submit, dirty, function() { return busy === true }, true );
			} );
		};

		load();

		return box;
	};

	crm.cards.addTab( 'client', { key : 'exercises', word : function() { return kit.t( 'exercises.plan-tab' ) }, rank : 400, draw : planTab } );

}( window, document ) );

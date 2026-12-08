/**
 *	Workshops settings		The tab "Workshops" of the settings of the CRM, the third script of the package crm-workshops: one section, the outbox. A message to the people of an event is a wave of mails of the owner that the outbox of
 *												the kernel delivers at a pace - 20 a minute for a cron job that runs every minute, so that 200 mails need ten runs -, and the section says when the cron job of the outbox last ran, what waits in it, and gives the
 *												entry of the crontab that does it, made of what the server knows of this installation (crm-workshops/cron). It also tells the logbook how to say what the package wrote there, in the words of the page.
 *												What is typed is nothing: the section has no field to save, and the entry is text. Nothing that is read is written as markup.
 */

( function( wn ) {

	'use strict';

	const crm = wn.Nino.crm;
	const KEY = 'crm-workshops';

	/**
	 *	What the logbook says of an entry the package wrote: the sentence of what happened with the title of the event and its day - which the line carries as values and the words of the page say in the language of the reader
	 *
	 *	@param		{Object}	page						The kit of the page
	 *	@param		{Object}	entry						An entry of the logbook: data holds what, event, title, day and, for a message, its subject; an entry that has no what (a line another install wrote, with its sentence finished) says its own text
	 *
	 *	@return		{string}
	 */
	const sentence = function( page, entry ) {

		const data = entry.data !== null && typeof entry.data === 'object' ? entry.data : {};
		const what = typeof data.what === 'string' ? data.what : '';

		// A line that carries its sentence and no thing that happened is said with that sentence, as it is
		if( what === '' && typeof entry.text === 'string' && entry.text !== '' )
			return entry.text;

		if( /^[a-z-]{1,40}$/.test( what ) === false || page.has( 'workshops.logbook.'+ what ) === false )
			return page.t( 'workshops.logbook.other' );

		const day = typeof data.day === 'string' && /^\d{4}-\d{2}-\d{2}$/.test( data.day ) === true ? page.dmy( data.day ) : page.t( 'workshops.logbook.nodate' );

		return what === 'message' ? page.t( 'workshops.logbook.message', String( data.title || '' ), String( data.subject || '' ) ) : page.t( 'workshops.logbook.'+ what, String( data.title || '' ), day );
	};

	[ 'signed-up', 'added', 'moved-up', 'cancelled', 'attended', 'attended-undone', 'checked-in', 'invoice-draft', 'message' ].forEach( function( kind ) {
		crm.logbook.addKind( { kind : kind, source : KEY, sentence : sentence } );
	} );

	crm.settings.addTab( { key : 'workshops', word : function( page ) { return page.t( 'workshops.settings.tab' ) } } );

	crm.settings.addSection( { key : 'workshops-outbox', tab : 'workshops', word : function( page ) { return page.t( 'workshops.settings.outbox' ) }, rank : 10, build : function( page ) {

		const t = function( key, ...params ) { return page.t( 'workshops.'+ key, ...params ) };
		const state = page.el( 'p', { class : 'state-note', id : 'workshops-outbox-state', role : 'status', text : t( 'settings.loading' ) } );
		const field = page.el( 'input', { type : 'text', id : 'workshops-cron-line', readonly : 'readonly', 'aria-label' : t( 'settings.cron-label' ), spellcheck : 'false' } );
		const copy = page.el( 'button', { type : 'button', class : 'btn sm', id : 'workshops-cron-copy', text : t( 'settings.cron-copy' ), disabled : true } );
		const said = page.el( 'span', { class : 'state-note', id : 'workshops-cron-copied', role : 'status' } );
		const check = page.el( 'p', { class : 'state-note', id : 'workshops-cron-php' } );
		const lead = page.el( 'p', { class: 'state-note', id : 'workshops-outbox-lead' } );
		const lines = page.el( 'div', { class : 'card pad gap', id : 'workshops-outbox' },
			page.el( 'h3', { text : t( 'settings.outbox' ) } ),
			lead,
			state,
			page.el( 'label', { class : 'field' }, page.el( 'span', { text : t( 'settings.cron-label' ) } ), field ),
			page.el( 'div', { class : 'actions' }, copy, said ),
			check,
			page.el( 'p', { class : 'state-note', text : t( 'settings.cron-user' ) } )
		);

		copy.addEventListener( 'click', function() {

			field.focus();
			field.select();

			page.copyText( field.value ).then( function( ok ) { said.textContent = ok === true ? t( 'settings.cron-copied' ) : t( 'settings.cron-selected' ) } );
		} );

		page.call( 'crm-workshops/cron', {}, 'workshops.settings.error' ).then( function( answer ) {

			if( page.alive() === false )
				return;

			if( answer.ok !== true ) {
				state.textContent = t( 'settings.error' );
				state.classList.add( 'bad' );
				return;
			}

			const outbox = answer.body.outbox;
			const entry = answer.body.entry;
			const pace = Math.max( 1, Number( outbox.pace ) || 1 );

			lead.textContent = t( 'settings.lead', pace, Math.ceil( 200 / pace ), Math.ceil( 500 / pace ) );

			// What is known, in the order the status line of the CRM names it: when the cron job last ran, what waits, what was given up on. A run says nothing of the mails and the mails say nothing of the run
			const oldest = outbox.oldest === null ? '' : outbox.oldest;
			const last = outbox.last === null ? '' : outbox.last;
			const bits = [ outbox.state === 'never' ? t( 'cron.never', Math.ceil( 200 / pace ), pace ) : ( outbox.state === 'ahead' ? t( 'cron.ahead', last ) : t( 'cron.'+ outbox.state, last, outbox.stale ) ) ];

			if( outbox.waiting > 0 )
				bits.push( t( 'cron.waiting', outbox.waiting, oldest ) );

			if( outbox.waiting > 0 && outbox.state === 'running' )
				bits.push( t( 'cron.pace', pace, outbox.minutes ) );

			// What cannot be read is not empty
			if( outbox.waiting === 0 && outbox.state === 'running' && outbox.unreadable === false )
				bits.push( t( 'cron.empty' ) );

			if( outbox.failed > 0 )
				bits.push( t( 'cron.failed', outbox.failed ) );

			if( outbox.unreadable === true )
				bits.push( t( 'cron.unreadable' ) );

			state.textContent = bits.join( ' ' );
			state.classList.toggle( 'bad', outbox.state === 'stalled' || outbox.state === 'unread' || ( outbox.state === 'never' && outbox.waiting > 0 ) || outbox.failed > 0 || outbox.unreadable === true );

			// A path with a control character has no entry: the sentence says why, and nothing is offered to copy
			if( entry.line === null ) {
				field.value = '';
				check.textContent = t( 'settings.cron-control' );
				return;
			}

			field.value = entry.line;
			copy.disabled = false;
			check.textContent = entry.sure === true ? t( 'settings.php-sure' ) : t( 'settings.php-check', entry.version );
		} );

		return lines;
	} } );

} )( window );

/**
 *	CrmExercisesSettings		The tab Exercises of the settings of the CRM, the third script of the package crm-exercises: one section with one Save (and Ctrl+S) for the settings the package keeps - how many tries an hour one network address has
 *								at the form that marks an exercise as done, how many fetches an hour one address has at a link to a file, and whether a mark is written into the logbook of the client. The script is on the page of the CRM
 *								whether Files is on or not; the fields are the settings the server entered (crm/settings-get lists only those), so the fetches of the links are asked for only where Files is on and the package has the links.
 *
 *								What is typed is nothing the script judges: the server checks every number (a whole number from 1 to the greatest, no sign, no leading zero) and the answer is said at the field it names, with the typed
 *								text kept. The greatest numbers are the server's (Done::MAX_ATTEMPTS, Share::MAX_HITS); the script knows them only to say them in the sentence of a refusal.
 */

( function( wn ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-exercises' );

	// The settings with a number: the key, the greatest number the server takes (for the sentence of a refusal) and the default (for the sentence under the field)
	const NUMBERS = [
		{ key : 'exercises_done_attempts', label : 'exercises.settings-attempts', hint : 'exercises.settings-attempts-hint', max : 10000, standard : 300 },
		{ key : 'exercises_share_hits', label : 'exercises.settings-hits', hint : 'exercises.settings-hits-hint', max : 100000, standard : 600 },
	];
	const LOGGED = { key : 'exercises_done_logged', label : 'exercises.settings-logged', hint : 'exercises.settings-logged-hint' };

	crm.settings.addTab( { key : 'exercises', word : function() { return kit.t( 'exercises.settings-tab' ) }, rank : 530 } );

	crm.settings.addSection( { key : 'exercises-settings', tab : 'exercises', word : function() { return kit.t( 'exercises.settings-title' ) }, rank : 10, build : function( page ) {

		const settings = page.settings;
		const mine = page.mine;
		const has = function( key ) { return Object.prototype.hasOwnProperty.call( settings, key ) };
		const fields = NUMBERS.concat( [ LOGGED ] ).filter( function( field ) { return has( field.key ) } );
		const withLinks = has( 'exercises_share_hits' );

		if( fields.length === 0 )
			return null;

		const form = { controls : {}, notes : {}, dirty : false, form : true };
		const stored = {};
		const inputs = {};
		const save = page.el( 'button', { type : 'submit', class : 'btn primary', id : 'exercises-settings-save', title : page.t( 'save.shortcut' ), text : page.t( 'settings.save' ) } );

		fields.forEach( function( field ) {

			stored[field.key] = String( settings[field.key] ?? '' );

			if( field === LOGGED )
				inputs[field.key] = page.el( 'input', { id : 'f-'+ field.key, type : 'checkbox', role : 'switch', checked : stored[field.key] !== '0' } );
			else
				inputs[field.key] = page.el( 'input', { id : 'f-'+ field.key, type : 'text', inputmode : 'numeric', maxlength : '6', autocomplete : 'off', spellcheck : 'false', value : stored[field.key] } );
		} );

		// A switch is 1 or 0 as the server takes it; the setting is on for everything but a stored 0
		const valueOf = function( field ) { return field === LOGGED ? ( inputs[field.key].checked === true ? '1' : '0' ) : inputs[field.key].value };
		const storedOf = function( field ) { return field === LOGGED ? ( stored[field.key] === '0' ? '0' : '1' ) : stored[field.key] };
		const changed = function() { return fields.some( function( field ) { return valueOf( field ) !== storedOf( field ) } ) };

		const list = page.formList( fields.map( function( field ) {
			return { name : field.key, label : page.t( field.label ), control : inputs[field.key], hint : field === LOGGED ? page.t( field.hint ) : page.t( field.hint, field.max, field.standard ) };
		} ), form );

		fields.forEach( function( field ) {
			[ 'input', 'change' ].forEach( function( name ) {
				inputs[field.key].addEventListener( name, function() {

					form.dirty = changed();

					if( form.dirty === true )
						page.arm( form );
					else
						page.release( form );
				} );
			} );
		} );

		/**
		 *	A refusal at its field. The server says "a setting has a wrong value" for every key; for a number the field says what is expected, with the greatest number of that key
		 *
		 *	@param		{Object}	answer
		 *
		 *	@return		{void}
		 */
		const refuse = function( answer ) {

			const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};
			const field = NUMBERS.find( function( one ) { return one.key === body.field } );

			if( answer.status === 400 && body.code === 'crm_setting' && field !== undefined && has( field.key ) === true )
				page.refuseAt( form, Object.assign( {}, answer, { body : Object.assign( {}, body, { code : 'crm_exercises_setting', params : [ 1, field.max ] } ) } ), 'error.settings' );
			else
				page.refuseAt( form, answer, 'error.settings' );
		};

		const box = page.el( 'form', { class : 'card pad gap', id : 'exercises-settings', novalidate : 'novalidate', on : { submit : function( event ) {

			event.preventDefault();

			if( changed() === false ) {
				page.toast( page.t( 'exercises.settings-same' ) );
				return;
			}

			// Only what was changed is posted: a setting that stays is not written again
			const posted = {};

			fields.forEach( function( field ) {
				if( valueOf( field ) !== storedOf( field ) )
					posted[field.key] = valueOf( field );
			} );

			save.disabled = true;

			page.api( 'crm/settings-save', posted ).then( function( answer ) {

				save.disabled = false;

				if( page.mine !== mine || page.alive() === false )
					return;

				if( answer.ok !== true ) {
					refuse( answer );
					return;
				}

				fields.forEach( function( field ) {

					stored[field.key] = String( answer.body.settings[field.key] ?? '' );
					settings[field.key] = stored[field.key];

					if( field === LOGGED )
						inputs[field.key].checked = stored[field.key] !== '0';
					else
						inputs[field.key].value = stored[field.key];

					form.notes[field.key].textContent = '';
					inputs[field.key].classList.remove( 'err' );
					inputs[field.key].removeAttribute( 'aria-invalid' );
				} );

				form.dirty = false;
				page.release( form );
				page.toast( page.t( 'exercises.settings-saved' ) );
			} );
		} } },
			page.el( 'h3', { text : page.t( 'exercises.settings-title' ) } ), page.el( 'p', { class : 'state-note', text : page.t( withLinks === true ? 'exercises.settings-note-links' : 'exercises.settings-note' ) } ), list,
			page.el( 'div', { class : 'actions top' }, save, page.el( 'span', { class : 'state-note save-what', text : page.t( 'exercises.settings-saves' ) } ) ) );

		page.submitter( 'exercises-settings', box, save, changed );

		return box;
	} } );

} )( window );

/**
 *	CrmFiles		The section of the settings of the package: whether the customers are told by mail when a file is shown or uploaded, which is the default of the box in the folders. The script is on the page where the portal
 *					is on and on no other page, since without the portal there is no customer to tell and no box this default is for.
 */

( function( wn ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-files' );

	crm.settings.addTab( { key : 'files', word : function() { return kit.t( 'files.settings-tab' ) }, rank : 520 } );

	crm.settings.addSection( { key : 'files-notify', tab : 'files', word : function() { return kit.t( 'files.settings-notify' ) }, rank : 10, build : function( page ) {

		const input = page.el( 'input', { type : 'checkbox', id : 'files-notify-default' } );
		const save = page.el( 'button', { type : 'submit', class : 'btn primary', id : 'files-notify-save', text : page.t( 'form.save' ), disabled : true } );
		const form = page.formOf();
		let stored = null;

		const box = page.el( 'form', { class : 'card pad gap', id : 'files-notify', novalidate : 'novalidate', on : { submit : function( event ) {

			event.preventDefault();
			save.disabled = true;

			page.api( 'crm/settings-save', { notify_files : input.checked === true ? '1' : '0' } ).then( function( answer ) {

				if( page.alive() !== true )
					return;

				save.disabled = false;

				if( answer.ok !== true ) {
					page.refuseAt( form, answer, 'files.error-settings' );
					return;
				}

				stored = answer.body.settings.notify_files === '1';
				input.checked = stored;
				form.dirty = false;
				page.toast( page.t( 'files.settings-saved' ) );
			} );
		} } }, page.el( 'h3', { text : page.t( 'files.settings-notify' ) } ), page.el( 'p', { class : 'state-note', text : page.t( 'files.settings-notify-note' ) } ),
			page.el( 'label', { class : 'check' }, input, ' ', page.t( 'files.settings-notify-label' ) ), page.el( 'div', { class : 'actions' }, save ) );

		input.addEventListener( 'change', function() { form.dirty = stored !== null && input.checked !== stored; save.disabled = form.dirty !== true } );

		page.api( 'crm/settings-get' ).then( function( answer ) {

			if( page.alive() !== true )
				return;

			if( answer.ok !== true ) {
				page.failed( answer, 'error.load' );
				return;
			}

			stored = answer.body.settings.notify_files === '1';
			input.checked = stored;
		} );

		return box;
	} } );

} )( window );

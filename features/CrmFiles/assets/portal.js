/**
 *	Crm - Files in the portal
 *	portal.js		The script of the files for the portal, in the bundle /.cache/crm-portal.js. The page where a customer sends files works without it; with it the drop zone says that a file hangs over it (the class crm-upload--over on the
 *							form of Files). Nothing is read or sent.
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
}() );

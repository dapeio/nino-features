/**
 *	A probe package for the points of crm-files with a column whose head throws, and one whose head is no text: the list of files has to stand, with the sentence of the core in the place of each head.
 */

( function( wn ) {

	'use strict';

	const files = wn.Nino.crm.files;

	files.addColumn( { key : 'probe-head-throws', head : function() { throw new Error( 'probe head' ) }, cell : function( page ) { return page.el( 'span', { class : 'probe-head-cell', text : 'x' } ) } } );
	files.addColumn( { key : 'probe-head-node', head : function() { return { not : 'text' } }, cell : function() { return null } } );

}( window ) );

/**
 *	A probe package for the points of crm-files: it adds a column, two lines and a mark to the lists of files the way crm-mediareview does, and three entries that go wrong - a column that throws, a line that draws a text and a mark that
 *	draws nothing - so that a test sees that one entry that fails leaves the others and the list as they are.
 */

( function( wn ) {

	'use strict';

	const files = wn.Nino.crm.files;

	files.addColumn( { key : 'probe-count', head : 'Probe', rank : 10, align : 'r', cell : function( page, file ) {
		return page.el( 'span', { class : 'probe-cell', text : String( file.packages !== undefined && file.packages['crm-probe'] !== undefined ? file.packages['crm-probe'].n : '' ) } );
	} } );

	files.addColumn( { key : 'probe-broken', head : function() { return 'Broken' }, cell : function() { throw new Error( 'probe column' ) } } );

	files.addRow( { key : 'probe-line', draw : function( page, file ) {
		return file.ext === 'png' ? page.el( 'span', { class : 'probe-line', text : 'line of '+ file.id } ) : null;
	} } );

	files.addRow( { key : 'probe-text', rank : 900, draw : function() { return 'a text is no node' } } );

	files.addTitleMark( { key : 'probe-mark', draw : function( page, title, list ) {
		return page.el( 'span', { class : 'probe-mark', text : title+ ':'+ list.length } );
	} } );

	files.addTitleMark( { key : 'probe-none', rank : 900, draw : function() { return null } } );

}( window ) );

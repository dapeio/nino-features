/**
 *	Nino features
 *	transfer-js-smoke.js	What the script of the panel Import & export does, over the kernel's stand-in of a page, the real
 *												Nino.adminUi and the real csvCell() and exportCsv() of the workbench, a few pins:
 *
 *												A. a cell goes through csvCell() as the text it is: an '&' of the value is written as '&amp;', which
 *												   csvCell() decodes to the value, so 'R&amp;D' and '<p>a &amp; b &lt;c&gt;</p>' stand in the file as they are
 *												   stored; without that csvCell() writes another text (the control that shows why the script does it)
 *												B. a text that a spreadsheet takes for a formula gets csvCell()'s apostrophe and nothing else is changed
 *												C. a type without elements downloads its head, with the same bytes as the head of a file that has rows
 *												D. the table lists the types, "Export" asks the server for the type, writes the file and says so once;
 *												   a failure is said above the table and the button can be pressed a second time
 *
 *												csvCell() asks the browser to decode the entities (a textarea): the stand-in of the page decodes the
 *												same ones, the way the browser's parser does for the text of a textarea. The helpers - check(), done(),
 *												fills(), load(), element(), findAll(), fire() and adminPage() - are those of tests/harness.js of the
 *												checkout, three levels up or the one NINO_ROOT names. transfer-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Transfer/tests/transfer-js-smoke.js
 *	       NINO_ROOT=../nino node features/Transfer/tests/transfer-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const words = fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) );

// What the browser's parser makes of the text of a textarea: the named entities the cells can hold and every number
const decode = function( text ) {

	const named = { amp : '&', lt : '<', gt : '>', quot : '"', apos : "'", nbsp : ' ' };

	return text.replace( /&(?:#(\d+)|#[xX]([0-9a-fA-F]+)|([a-zA-Z]+));/g, function( whole, dec, hex, name ) {
		if( dec !== undefined )
			return String.fromCodePoint( Number( dec ) );
		if( hex !== undefined )
			return String.fromCodePoint( parseInt( hex, 16 ) );
		return named[name] ?? whole;
	} );
};

// The cells of a file as the spreadsheet reads them: quotes, commas and line breaks inside quotes
const parse = function( text ) {

	const rows = [];
	let row = [];
	let cell = '';
	let quoted = false;

	for( let at = 0; at < text.length; at++ ) {

		const c = text[at];

		if( quoted === true ) {
			if( c === '"' && text[at + 1] === '"' ) { cell += '"'; at++ }
			else if( c === '"' ) quoted = false;
			else cell += c;
		}
		else if( c === '"' ) quoted = true;
		else if( c === ',' ) { row.push( cell ); cell = '' }
		else if( c === '\r' && text[at + 1] === '\n' ) { row.push( cell ); rows.push( row ); row = []; cell = ''; at++ }
		else cell += c;
	}

	row.push( cell );
	rows.push( row );

	return rows;
};

/** The workbench page with the downloads it makes kept, and the script of the panel loaded into it */
function world() {

	const h = adminPage();
	const files = [];
	const said = [];
	const requests = [];
	const mount = element('div');

	mount.id = 'transfer-list';
	h.page.appendChild( mount );

	h.box.Blob = Blob;
	h.box.URL = { createObjectURL : function( blob ) { files.push( { blob : blob, name : '' } ); return 'blob:'+ files.length }, revokeObjectURL : function() {} };

	const make = h.doc.createElement;

	h.doc.createElement = function( tag ) {

		const created = make( tag );

		if( tag === 'a' )
			created.click = function() { files[files.length - 1].name = created.download };

		return created;
	};

	h.admin.decodeEntities = decode;
	h.ui.say = function( text ) { said.push( text ) };
	h.ui.api.call = function( action, payload, done ) { requests.push( { action : action, payload : payload, done : done } ) };
	h.Nino.content.getText = function( key ) { return words[key] ?? key };

	load( relative, h.context );

	return { h : h, files : files, said : said, requests : requests, mount : mount, panel : h.admin.transfer };
}

/** The text of the file that was downloaded last */
const lastFile = async function( w ) { return new TextDecoder( 'utf-8', { ignoreBOM : true } ).decode( await w.files[w.files.length - 1].blob.arrayBuffer() ) };

( async function() {

	// A, B: the cells the server sends, through the script and the real csvCell() and exportCsv()
	const w = world();
	const columns = [ 'uri', 'title[de_DE]', 'body[de_DE]', 'note' ];
	const rows = [
		[ 'one', 'R&amp;D', '<p>a &amp; b &lt;c&gt;</p>', '+49 30 1' ],
		[ 'two', 'a & b', '<p>&lt;script&gt;x&lt;/script&gt;</p>', '=1+1' ],
		[ 'three', "'Zitat", 'Zeile 1\nZeile 2', 'a,"b"' ],
		[ 'four', '', '&#39;', '@name' ],
	];

	w.panel.download( 'probe.csv', columns, rows );

	const text = await lastFile( w );
	const cells = parse( text );

	check( 'the file is named, starts with the byte order mark and has CRLF between the lines', w.files[0].name === 'probe.csv' && text.charCodeAt( 0 ) === 0xFEFF && text.split( '\r\n' ).length === 5 );
	check( 'the head is the names of the columns', cells[0].join('|').replace( '\uFEFF', '' ) === columns.join('|') );
	check( 'a text with an entity in it stands in the file as it is stored: "R&amp;D", the source of a html field with &amp; and &lt;, a lone "&" and "&#39;"',
		cells[1][1] === 'R&amp;D' && cells[1][2] === '<p>a &amp; b &lt;c&gt;</p>' && cells[2][1] === 'a & b' && cells[2][2] === '<p>&lt;script&gt;x&lt;/script&gt;</p>' && cells[4][2] === '&#39;' );
	check( 'a cell is the stored text, with its line break and its quotes', cells[3][2] === 'Zeile 1\nZeile 2' && cells[3][3] === 'a,"b"' );
	check( 'a cell a spreadsheet takes for a formula gets the apostrophe of csvCell() and nothing else is changed: "+49 30 1", "=1+1", "@name" - and a text with an apostrophe has no second',
		cells[1][3] === "'+49 30 1" && cells[2][3] === "'=1+1" && cells[4][3] === "'@name" && cells[3][1] === "'Zitat" && cells[4][1] === '' );
	check( 'the control: csvCell() alone decodes the entities, so without the script "R&amp;D" would be written as "R&D" and the html as another text',
		w.h.admin.csvCell( 'R&amp;D' ) === 'R&D' && w.h.admin.csvCell( '<p>a &amp; b &lt;c&gt;</p>' ) === '<p>a & b <c></p>' && w.h.admin.csvCell( literalOf( 'R&amp;D' ) ) === 'R&amp;D' );

	// C: a type without elements
	w.panel.download( 'empty.csv', [ 'uri', 'title', 'note[de_DE]', 'note[en_US]' ], [] );

	const head = await lastFile( w );

	check( 'a type without elements downloads its head: the byte order mark, the names through csvCell(), no row', head === '\uFEFFuri,title,note[de_DE],note[en_US]' && w.files.length === 2 && w.files[1].name === 'empty.csv' );
	w.panel.download( 'full.csv', [ 'uri', 'title', 'note[de_DE]', 'note[en_US]' ], [ [ 'a', 'b', 'c', 'd' ] ] );
	check( 'that head has the bytes of the head of a file that has rows', ( await lastFile( w ) ).split( '\r\n' )[0] === head );

	// D: the panel
	const view = world();
	view.panel.init();
	check( 'the panel asks the server for the types', view.requests.length === 1 && view.requests[0].action === 'transfer/types' );
	view.requests[0].done( 200, { types : [ { type : 'probe', title : 'Probe', count : 2 }, { type : 'empty', title : 'Empty', count : 0 } ] } );

	const buttons = findAll( view.mount, function( el ) { return el.tagName === 'BUTTON' && ( el.attributes['aria-label'] ?? '' ).startsWith( 'Export' ) } );

	check( 'the table has one "Export" button for each type, named by it for a screen reader', buttons.length === 2 && buttons[0].attributes['aria-label'] === 'Export "Probe"' && buttons[1].attributes['aria-label'] === 'Export "Empty"' );

	fire( buttons[0], 'click' );
	check( 'it asks for the type, and the button waits for the answer', view.requests.length === 2 && view.requests[1].action === 'transfer/export' && view.requests[1].payload.type === 'probe' && buttons[0].disabled === true );
	view.requests[1].done( 200, { type : 'probe', columns : [ 'uri', 'title' ], rows : [ [ 'one', 'R&amp;D' ] ] } );
	check( 'the answer is written as probe.csv, said once with the name of the file, and the button is free',
		view.files.length === 1 && view.files[0].name === 'probe.csv' && ( await lastFile( view ) ).split( '\r\n' )[1] === 'one,R&amp;D' && view.said.length === 1 && view.said[0] === 'The file probe.csv is downloading.' && buttons[0].disabled === false );

	fire( buttons[1], 'click' );
	view.requests[2].done( 404, { code : 'transfer_type', error : 'unknown type' } );
	check( 'a failure is said where the table is, with the sentence of its code, and nothing is downloaded or said', view.files.length === 1 && view.said.length === 1 && buttons[1].disabled === false
		&& JSON.stringify( findAll( view.mount, function() { return true } ).map( function( el ) { return el.textContent } ) ).includes( words['/_admin/error/transfer_type'] ) === true );

	fire( buttons[1], 'click' );
	view.requests[3].done( 200, { type : 'empty', columns : [ 'uri', 'title' ], rows : [] } );
	check( 'the type without elements downloads its head from the button', view.files.length === 2 && view.files[1].name === 'empty.csv' && await lastFile( view ) === '\uFEFFuri,title' && view.said.length === 2 );

	// A website without a type says what is missing and where to make one
	const bare = world();

	bare.panel.init();
	bare.requests[0].done( 200, { types : [] } );
	check( 'no element types: the sentence says what is missing and where to add one, and no button is drawn', JSON.stringify( findAll( bare.mount, function() { return true } ).map( function( el ) { return el.textContent } ) ).includes( words['/_admin/transfer/empty/types'] ) === true
		&& findAll( bare.mount, function( el ) { return el.tagName === 'BUTTON' && ( el.attributes['aria-label'] ?? '' ).startsWith( 'Export' ) } ).length === 0 );

	done();

	// What the script does to a cell, written once more here as the control's input
	function literalOf( cell ) { return cell.replace( /&/g, '&amp;' ) }
} )();

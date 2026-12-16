/**
 *	Nino features
 *	transfer-js-smoke.js	What the script of the panel Import & export does, over the kernel's stand-in of a page, the real
 *												Nino.adminUi and the real csvCell() and exportCsv() of the workbench, a few pins:
 *
 *												A. a cell is written with decode : false: 'R&amp;D' and '<p>a &amp; b &lt;c&gt;</p>' stand in the file as they are
 *												   stored; with the default csvCell() would decode them to another text (the control)
 *												B. a text that a spreadsheet takes for a formula gets csvCell()'s apostrophe and nothing else is changed
 *												C. a type without elements downloads its head, with the same bytes as the head of a file that has rows
 *												D. the table lists the types, "Export" asks the server for the type, writes the file and says so once;
 *												   a failure is said above the table and the button can be pressed a second time
 *												E. the reader of a file (assets/reader.js, in node on its own): the separator at the head, quotation
 *												   marks, line breaks in cells and the line numbers over them, the byte order mark, CRLF, LF and CR alone,
 *												   empty lines, a row with too many or too few cells, bytes that are no UTF-8, 2 000 and 2 001 rows, a
 *												   name twice - and the file the export writes read back as the cells it was written from
 *												F. the view of an import over a server that answers as the real one does: "Import" only for a type the
 *												   account may import into, the file chosen and read, the check in bundles with its progress block, the
 *												   preview (four numbers, a table with its filter, the columns that are skipped), the question with the
 *												   numbers, the import in bundles with the values of the check, a stop between two bundles, the report,
 *												   the rejected rows as a file with the head of the file they came from, a second file, the way back
 *
 *												G. the bytes of the file are those the export wrote before the workbench wrote it
 *
 *												csvCell() asks the browser to decode the entities (a textarea): the stand-in of the page decodes the
 *												same ones and reads line breaks the way the browser's parser does for the text of a textarea. The helpers - check(), done(),
 *												fills(), load(), element(), findAll(), fire() and adminPage() - are those of tests/harness.js of the
 *												checkout, three levels up or the one NINO_ROOT names. transfer-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Transfer/tests/transfer-js-smoke.js
 *	       NINO_ROOT=../nino node features/Transfer/tests/transfer-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
// The words of the workbench (the buttons and the file field) and the sentences of the codes of the panel Elements, which are in the words of every panel: the preview and the report say them
const words = Object.assign( fills( '_admin/text/en_US.php' ), fills( '_admin/Nino/Modules/Elements/text/en_US.php' ), fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ) );
const reader = require( path.join( featureDir, 'assets/reader.js' ) );
// A sentence of the words with its places filled in order, as Nino.adminUi.format() fills them, and the part of a name before its place
const say = function( key, ...values ) { return values.reduce( function( sentence, value ) { return sentence.replace( /%[sdn]/, String( value ) ) }, words[key] ?? '' ) };
const before = function( key ) { return ( words[key] ?? '' ).split('%s')[0] };

// What the browser's parser makes of the text of a textarea: the named entities the cells can hold and every number
const decode = function( text ) {

	const named = { amp : '&', lt : '<', gt : '>', quot : '"', apos : "'", nbsp : ' ' };

	return text.replace( /\r\n?/g, '\n' ).replace( /\u0000/g, '' ).replace( /&(?:#(\d+)|#[xX]([0-9a-fA-F]+)|([a-zA-Z]+));/g, function( whole, dec, hex, name ) {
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

	const h = adminPage( { transfer : [], backups : [] }, { screen : 'transfer' } );
	const files = [];
	const said = [];
	const requests = [];
	const mount = element('div');

	const importing = element('div');

	mount.id = 'transfer-list';
	importing.id = 'transfer-import';
	h.page.appendChild( mount );
	h.page.appendChild( importing );

	// What the page was told to listen to: the question of the browser when the tab is closed
	const listen = h.box.addEventListener;

	h.box.handlers = {};
	h.box.addEventListener = function( name, fn ) { ( h.box.handlers[name] ??= [] ).push( fn ); listen( name, fn ) };
	h.box.Blob = Blob;
	h.box.TextDecoder = TextDecoder;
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

	load( path.relative( root, path.join( featureDir, 'assets/reader.js' ) ), h.context );
	load( relative, h.context );

	return { h : h, files : files, said : said, requests : requests, mount : mount, importing : importing, panel : h.admin.transfer };
}

/** The text of the file that was downloaded last */
const lastFile = async function( w ) { return new TextDecoder( 'utf-8', { ignoreBOM : true } ).decode( await w.files[w.files.length - 1].blob.arrayBuffer() ) };

/**
 *	The file the export writes for one answer of the server: the panel is asked for the export of a type and the server is made to answer
 *	with the head and the rows. Returns the world, with the file in files[0]
 */
const exported = function( columns, rows, type ) {

	const w = world();

	w.panel.init();
	w.requests[0].done( 200, { types : [ { type : type ?? 'probe', title : 'Probe', count : rows.length } ] } );
	fire( findAll( w.mount, function( el ) { return el.tagName === 'BUTTON' && ( el.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/export-of') ) } )[0], 'click' );
	w.requests[1].done( 200, { type : type ?? 'probe', columns : columns, rows : rows } );

	return w;
};

( async function() {

	// A, B: the cells the server sends, through the script and the real csvCell() and exportCsv()
	const columns = [ 'uri', 'title[de_DE]', 'body[de_DE]', 'note' ];
	const rows = [
		[ 'one', 'R&amp;D', '<p>a &amp; b &lt;c&gt;</p>', '+49 30 1' ],
		[ 'two', 'a & b', '<p>&lt;script&gt;x&lt;/script&gt;</p>', '=1+1' ],
		[ 'three', "'Zitat", 'Zeile 1\nZeile 2', 'a,"b"' ],
		[ 'four', '', '&#39;', '@name' ],
	];

	const w = exported( columns, rows );

	const text = await lastFile( w );
	const cells = parse( text );

	check( 'the file is named, starts with the byte order mark and has CRLF between the lines', w.files[0].name === 'probe.csv' && text.charCodeAt( 0 ) === 0xFEFF && text.split( '\r\n' ).length === 5 );
	check( 'the head is the names of the columns', cells[0].join('|').replace( '\uFEFF', '' ) === columns.join('|') );
	check( 'a text with an entity in it stands in the file as it is stored: "R&amp;D", the source of a html field with &amp; and &lt;, a lone "&" and "&#39;"',
		cells[1][1] === 'R&amp;D' && cells[1][2] === '<p>a &amp; b &lt;c&gt;</p>' && cells[2][1] === 'a & b' && cells[2][2] === '<p>&lt;script&gt;x&lt;/script&gt;</p>' && cells[4][2] === '&#39;' );
	check( 'a cell is the stored text, with its line break and its quotes', cells[3][2] === 'Zeile 1\nZeile 2' && cells[3][3] === 'a,"b"' );
	check( 'a cell a spreadsheet takes for a formula gets the apostrophe of csvCell() and nothing else is changed: "+49 30 1", "=1+1", "@name" - and a text with an apostrophe has no second',
		cells[1][3] === "'+49 30 1" && cells[2][3] === "'=1+1" && cells[4][3] === "'@name" && cells[3][1] === "'Zitat" && cells[4][1] === '' );
	check( 'the control: csvCell() with its default decodes the entities, so "R&amp;D" would be written as "R&D" and the html as another text; the export asks for decode : false',
		w.h.admin.csvCell( 'R&amp;D' ) === 'R&D' && w.h.admin.csvCell( '<p>a &amp; b &lt;c&gt;</p>' ) === '<p>a & b <c></p>' && w.h.admin.csvCell( 'R&amp;D', { decode : false } ) === 'R&amp;D' );

	// C: a type without elements
	const emptied = exported( [ 'uri', 'title', 'note[de_DE]', 'note[en_US]' ], [], 'empty' );
	const head = await lastFile( emptied );

	check( 'a type without elements downloads its head: the byte order mark, the names through csvCell(), no row', head === '\uFEFFuri,title,note[de_DE],note[en_US]' && emptied.files.length === 1 && emptied.files[0].name === 'empty.csv' );
	check( 'that head has the bytes of the head of a file that has rows', ( await lastFile( exported( [ 'uri', 'title', 'note[de_DE]', 'note[en_US]' ], [ [ 'a', 'b', 'c', 'd' ] ] ) ) ).split( '\r\n' )[0] === head );

	// The bytes of a file are the bytes the export wrote when the script of the panel had its own writer: recorded with that script
	// and the workbench of that time, for cells that are stored as they are and for heads and rows of odd shapes (two columns with
	// no name, a name twice, a row with more and one with fewer cells than the head, no cell at all). A line break in a cell is
	// a line feed: the browser's parser reads CRLF and CR as one, and a NUL is dropped
	const pinned = exported( [ 'uri', 'a&amp;b', '', '', 't[de_DE]', 't[de_DE]', '=h', 'q"t', 'c,d' ], [
		[ 'amp', '&', '&amp;', '<p>a &amp; b</p>', 'say "hi"', 'x,y', '=1', "'=x", '+49' ],
		[ 'crlf', 'l1\r\nl2', 'l1\nl2', 'l1\rl2', 'x\u0000y', ' =x', '-5', '@n', '' ],
		[ 'null', null, '&#39;', '&lt;', '&unknown;', 'a & b &', 'ä ö €', "''", '' ],
		[ 'more', 'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j' ],
		[ 'fewer', 'a' ],
		[],
	] );

	check( 'the bytes of the file are the bytes of the export that had its own writer: "&" and entities as stored, quotes, commas, line breaks, formulas, null, a head with two empty names and a name twice, rows with more and with fewer cells than the head, an empty row',
		await lastFile( pinned ) === "\uFEFFuri,a&amp;b,,,t[de_DE],t[de_DE],'=h,\"q\"\"t\",\"c,d\"\r\namp,&,&amp;,<p>a &amp; b</p>,\"say \"\"hi\"\"\",\"x,y\",'=1,'=x,'+49\r\ncrlf,\"l1\nl2\",\"l1\nl2\",\"l1\nl2\",xy,' =x,'-5,'@n,\r\nnull,,&#39;,&lt;,&unknown;,a & b &,ä ö €,'',\r\nmore,a,b,c,d,e,f,g,h,i,j\r\nfewer,a\r\n" );

	// D: the panel
	const view = world();
	view.panel.init();
	check( 'the panel asks the server for the types', view.requests.length === 1 && view.requests[0].action === 'transfer/types' );
	view.requests[0].done( 200, { types : [ { type : 'probe', title : 'Probe', count : 2 }, { type : 'empty', title : 'Empty', count : 0 } ] } );

	const buttons = findAll( view.mount, function( el ) { return el.tagName === 'BUTTON' && ( el.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/export-of') ) } );

	check( 'the table has one "Export" button for each type, named by it for a screen reader', buttons.length === 2 && buttons[0].attributes['aria-label'] === say( '/_admin/transfer/label/export-of', 'Probe' ) && buttons[1].attributes['aria-label'] === say( '/_admin/transfer/label/export-of', 'Empty' )
		&& before('/_admin/transfer/label/export-of') !== '' && before('/_admin/transfer/label/export-of') !== before('/_admin/transfer/label/import-of') );

	fire( buttons[0], 'click' );
	check( 'it asks for the type, and the button waits for the answer', view.requests.length === 2 && view.requests[1].action === 'transfer/export' && view.requests[1].payload.type === 'probe' && buttons[0].disabled === true );
	view.requests[1].done( 200, { type : 'probe', columns : [ 'uri', 'title' ], rows : [ [ 'one', 'R&amp;D' ] ] } );
	check( 'the answer is written as probe.csv, said once with the name of the file, and the button is free',
		view.files.length === 1 && view.files[0].name === 'probe.csv' && ( await lastFile( view ) ).split( '\r\n' )[1] === 'one,R&amp;D' && view.said.length === 1 && view.said[0] === say( '/_admin/transfer/msg/exported', 'probe.csv' ) && words['/_admin/transfer/msg/exported'].includes('%s') && buttons[0].disabled === false );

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
		&& findAll( bare.mount, function( el ) { return el.tagName === 'BUTTON' && ( el.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/export-of') ) } ).length === 0 );

	// --- E: the reader of a file ---------------------------------------------------------------------------------------------------
	const encode = function( text ) { return new TextEncoder().encode( text ) };
	const cellsOf = function( result ) { return ( result.rows ?? [] ).map( function( row ) { return row.cells } ) };
	const linesOf = function( result ) { return ( result.rows ?? [] ).map( function( row ) { return row.line } ) };
	const ok = function( text ) { return reader.parse( text ) };

	const comma = ok( 'uri,title\r\na,b\r\n' );
	const semicolon = ok( 'uri;title;note\na;b;c\n' );
	const tab = ok( 'uri\ttitle\na\tb\n' );
	check( 'the separator is the comma, the semicolon or the tab of the head, and the cells are split by it', comma.ok === true && comma.delimiter === ',' && JSON.stringify( cellsOf( comma ) ) === '[["a","b"]]'
		&& semicolon.delimiter === ';' && JSON.stringify( semicolon.columns ) === '["uri","title","note"]' && JSON.stringify( cellsOf( semicolon ) ) === '[["a","b","c"]]'
		&& tab.delimiter === '\t' && JSON.stringify( cellsOf( tab ) ) === '[["a","b"]]' );
	check( 'the separator that stands most often outside of quotation marks wins; a tie or none is the comma', ok( 'uri;title,x;y\na;b,c;d\n' ).delimiter === ';' && ok( 'uri,t;u\na,b;c\n' ).delimiter === ','
		&& ok( 'uri\na\n' ).delimiter === ',' && ok( '"uri","a;b;c;d",x\n"a","b",c\n' ).delimiter === ',' && ok( 'uri\ta\tb;c\n' ).delimiter === '\t' && ok( 'uri;a\tb\nx;y\tz\n' ).code === 'uri' );
	check( 'a semicolon in a cell of a comma file is a character of the cell, and the head decides: the same rows are read from the file with every separator',
		JSON.stringify( cellsOf( ok( 'uri,t\na,"x;y"\n' ) ) ) === '[["a","x;y"]]' && JSON.stringify( cellsOf( ok( 'uri;t\na;"x,y"\n' ) ) ) === '[["a","x,y"]]' && JSON.stringify( cellsOf( ok( 'uri\tt\na\t"x;y,z"\n' ) ) ) === '[["a","x;y,z"]]' );

	const quoted = ok( 'uri,t\n"a","b ""q"" c"\n"b","a,b"\n' );
	check( 'quotation marks as RFC 4180 has them: a doubled one inside of a quoted cell is one, a comma inside of one is no separator', JSON.stringify( cellsOf( quoted ) ) === '[["a","b \\"q\\" c"],["b","a,b"]]' );
	check( 'a quotation mark inside of an unquoted cell is a character of it', JSON.stringify( cellsOf( ok( 'uri,t\na,b"c\n' ) ) ) === '[["a","b\\"c"]]' );

	const lined = ok( 'uri,t\n"a","l1\nl2"\nb,c\r\n"c","x\r\ny\rz"\nd,e\n' );
	check( 'a line break inside of a quoted cell stays in the cell, whichever it is, and the line of a row is the line of the file it begins on, counted over those line breaks',
		JSON.stringify( cellsOf( lined ) ) === '[["a","l1\\nl2"],["b","c"],["c","x\\r\\ny\\rz"],["d","e"]]' && JSON.stringify( linesOf( lined ) ) === '[2,4,5,8]' );

	check( 'the byte order mark is not part of the first name, whether the text or the bytes have it', ( ok( '﻿uri,t\na,b\n' ).columns ?? [] )[0] === 'uri' && ( reader.read( new Uint8Array( [ 0xEF, 0xBB, 0xBF, ...encode( 'uri,t\na,b\n' ) ] ) ).columns ?? [] )[0] === 'uri' );

	const crlf = ok( 'uri,t\r\na,b\r\nc,d' );
	const lf = ok( 'uri,t\na,b\nc,d' );
	const cr = ok( 'uri,t\ra,b\rc,d\r' );
	check( 'a line ends with CRLF, LF or CR alone, and the last one needs no end: the same rows and the same lines', JSON.stringify( cellsOf( crlf ) ) === JSON.stringify( cellsOf( lf ) ) && JSON.stringify( cellsOf( cr ) ) === JSON.stringify( cellsOf( lf ) )
		&& JSON.stringify( linesOf( crlf ) ) === '[2,3]' && JSON.stringify( linesOf( lf ) ) === '[2,3]' && JSON.stringify( linesOf( cr ) ) === '[2,3]' );

	const gaps = ok( '\n\nuri,t\n\na,b\n\n\n,\nc,d\n\n' );
	check( 'an empty line is no row, whether it stands before the head, between rows or at the end, and neither is a line of nothing but empty cells; the lines of the rows are those of the file',
		JSON.stringify( cellsOf( gaps ) ) === '[["a","b"],["c","d"]]' && JSON.stringify( linesOf( gaps ) ) === '[5,9]' && gaps.blank === 7 );

	const ragged = ok( 'uri,t,u\na,b,c\nd,e\nf,g,h,i\nj,k,l\n' );
	check( 'a row with fewer or more cells than the head is not fitted to it: it is a row with the problem "cells" and the number it has, and its own cells as they are',
		JSON.stringify( ragged.rows.map( function( row ) { return row.problem } ) ) === '[null,"cells","cells",null]' && ragged.rows[1].found === 2 && ragged.rows[2].found === 4
		&& JSON.stringify( ragged.rows[1].cells ) === '["d","e"]' && JSON.stringify( ragged.rows[2].cells ) === '["f","g","h","i"]' && ragged.rows[1].uri === 'd' );

	check( 'a file that is no UTF-8 is refused, never read: a byte of Windows-1252 (0xE4, "ä") says so, and a UTF-8 "ä" does not', JSON.stringify( reader.read( new Uint8Array( [ ...encode( 'uri,t\na,K' ), 0xE4, ...encode( 'se\n' ) ] ) ) ) === '{"ok":false,"code":"utf8"}'
		&& reader.read( encode( 'uri,t\na,Käse\n' ) ).rows[0].cells[1] === 'Käse' && reader.read( new Uint8Array( [ 0xFF, 0xFE, 0x75, 0x00 ] ) ).code === 'utf8' );

	const many = function( n ) { return 'uri,t\n'+ Array.from( { length : n }, function( _, at ) { return 'u'+ at+ ',x' } ).join('\n')+ '\n\n\n' };
	check( 'the file has at most 2 000 rows: 2 000 are read, 2 001 are refused whole, and empty lines are no rows', ok( many( 2000 ) ).ok === true && ok( many( 2000 ) ).rows.length === 2000 && reader.MAX_ROWS === 2000
		&& JSON.stringify( ok( many( 2001 ) ) ) === '{"ok":false,"code":"rows","max":2000}' );

	const twice = ok( 'uri,t\na,1\nb,2\na,3\n ,4\n,5\n,6\n b ,7\nc\na,8\n' );
	check( 'the name of a row that an earlier row of the file has is refused with the line of the first: the later row only, with the blanks of the name taken off',
		JSON.stringify( twice.rows.map( function( row ) { return row.problem } ) ) === '[null,null,"duplicate",null,null,null,"duplicate","cells","duplicate"]' && twice.rows[2].first === 2 && twice.rows[6].first === 3 && twice.rows[8].first === 2 );
	check( 'a row without a name is no copy of another one, and a row that is not read at all (too few cells) is not the first of its name', twice.rows[3].problem === null && twice.rows[4].problem === null && twice.rows[5].problem === null
		&& ok( 'uri,t\na\na,x\n' ).rows[1].problem === null );

	check( 'a head that names a column twice cannot be read, and the sentence knows which; a column without a name is no second one', JSON.stringify( ok( 'uri,t,t\na,b,c\n' ) ) === '{"ok":false,"code":"columns","column":"t"}'
		&& ok( 'uri,t,,\na,b,c,d\n' ).ok === true );
	check( 'a head without the column "uri", an empty file, a file with a byte order mark alone and a quotation mark that is never closed are refused, each with its own code', ok( 'name,t\na,b\n' ).code === 'uri' && ok( '' ).code === 'empty' && ok( '﻿' ).code === 'empty' && ok( '\n\n' ).code === 'empty'
		&& ok( 'uri,t\n"a,b\n' ).code === 'quote' );
	check( 'a file with a head and no row is read, with no row', ok( 'uri,t\n' ).ok === true && ok( 'uri,t\n' ).rows.length === 0 );

	// The file the export writes, read back: the cells the server sent, as the file holds them
	const risky = [ 'R&amp;D', '<p>a &amp; b &lt;c&gt;</p>', 'a & b', '"quoted" and, comma', 'Zeile 1\nZeile 2', "'Zitat", "it's", 'ä ö ü ß €', '00123', '1,5', 'ends with "', '', ' padded ', '&#39;' ];
	const formulas = [ '+49 30 1', '-5', '=1+1', '@name', ' =x' ];
	const back = exported( [ 'uri', 'c' ], risky.concat( formulas ).map( function( cell, at ) { return [ 'r'+ at, cell ] } ) );

	const written = reader.read( encode( await lastFile( back ) ) );
	const asWritten = function( cell ) { return /^[\t\r\n ]*[=+\-@]/.test( cell ) === true ? "'"+ cell : cell };
	check( 'the file the export writes is read back as the cells it was written from: "&", quotation marks, commas, a line break, an apostrophe, umlauts, empty cells, blanks and entities - the cell that a spreadsheet would take for a formula has the apostrophe of the export, and nothing else is changed',
		written.ok === true && written.rows.length === risky.length + formulas.length && JSON.stringify( written.rows.map( function( row ) { return row.cells[1] } ) ) === JSON.stringify( risky.concat( formulas ).map( asWritten ) )
		&& written.rows.map( function( row ) { return row.uri } ).join() === risky.concat( formulas ).map( function( _, at ) { return 'r'+ at } ).join() );

	// --- F: the view of an import --------------------------------------------------------------------------------------------------

	const server = { rows : { one : 'Eins', two : 'Zwei', late : 'Spät' }, log : [] };

	// The check and the import as the real server answers them, over a store of titles: the shape of the answers is pinned by transfer-smoke.php
	const handle = function( action, payload ) {

		const out = [];
		const ignored = [ { column : 'pic', reason : 'image' }, { column : 'junk', reason : 'field' }, { column : '', reason : 'field' }, { column : 'title[xx_XX]', reason : 'locale' } ];
		const at = payload.columns.indexOf( 'title' );

		payload.rows.forEach( function( row ) {

			const uri = row.cells[payload.columns.indexOf( 'uri' )];
			const title = row.cells[at];
			const exists = Object.hasOwn( server.rows, uri );

			if( action === 'transfer/check' ) {

				if( title === 'bad' )
					out.push( { line : row.line, uri : uri, state : 'refused', changes : [], errors : [ { field : 'title', locale : 'de_DE', code : 'transfer_value', params : [ 'title[de_DE]', 'not "bad"' ] } ], was : { global : {}, locales : {} } } );
				else if( exists === true && server.rows[uri] === title )
					out.push( { line : row.line, uri : uri, state : 'same', changes : [], errors : [], was : { global : {}, locales : {} } } );
				else
					out.push( { line : row.line, uri : uri, state : exists ? 'changed' : 'new', changes : [ { field : 'title', locale : 'de_DE', old : exists ? server.rows[uri] : '', new : title } ], errors : [],
						was : exists ? { global : {}, locales : { de_DE : { title : server.rows[uri] } } } : { global : {}, locales : {} } } );

				return;
			}

			server.log.push( uri );

			// What a callback of a type and the second language of a row do at the write: the check cannot say it
			if( uri === 'veto' )
				out.push( { line : row.line, state : 'refused', uri : uri, errors : [ { field : 'title', locale : 'de_DE', code : 'elements_vetoed', params : [], error : 'The title "Veto" is not allowed here.' } ], saved : [] } );
			else if( uri === 'half' )
				out.push( { line : row.line, state : 'partial', uri : uri, errors : [ { field : 'title', locale : 'en_US', code : 'elements_missing_key', params : [ 'title' ] } ], saved : [ 'de_DE' ] } );
			else if( uri === '' )
				out.push( { line : row.line, state : 'created', uri : '00007', errors : [], saved : [ 'de_DE' ] } );
			else if( uri === 'late' )
				out.push( { line : row.line, state : 'changed_since', uri : uri, errors : [ { field : '', locale : 'de_DE', code : 'elements_changed', params : [ 'title' ] } ], saved : [] } );
			else if( exists === true && server.rows[uri] === title )
				out.push( { line : row.line, state : 'same', uri : uri, errors : [], saved : [] } );
			else {
				out.push( { line : row.line, state : exists ? 'updated' : 'created', uri : uri, errors : [], saved : [ 'de_DE' ] } );
				server.rows[uri] = title;
			}
		} );

		return { type : payload.type, ignored : ignored, rows : out, counts : {} };
	};

	/** A sentence of the panel with its number: the words the person reads, in the language of the test	*/
	const said = function( key, n ) { return words['/_admin/transfer/'+ key].replace( '%s', n ) };
	const tick = function() { return new Promise( function( resolve ) { setImmediate( resolve ) } ) };
	const textOf = function( root ) { return findAll( root, function() { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
	/** The line of the action bar (its status), and the block of the progress, each on its own */
	const barLine = function( root ) { return findAll( root, function( node ) { return String( node.className ).split(' ').includes('nino-admin-status') } ).map( function( node ) { return node.textContent } ).join('\n') };
	const progressOf = function( root ) { return findAll( root, function( node ) { return node.className === 'nino-admin-progress' } )[0] };
	const buttonsOf = function( root, label ) { return findAll( root, function( node ) { return node.tagName === 'BUTTON' && node.textContent === label } ) };

	/** Answer every request that is out and every one that the answer brings out, until none is: the browser's loop over a server that answers at once	*/
	const pump = function( w, after ) {

		for( let at = w.requests.findIndex( function( request ) { return request.answered !== true } ); at !== -1; at = w.requests.findIndex( function( request ) { return request.answered !== true } ) ) {

			const request = w.requests[at];

			request.answered = true;

			if( after !== undefined && after( request ) === false )
				return request;

			request.done( 200, request.action === 'transfer/types' ? w.types : handle( request.action, request.payload ) );
		}

		return null;
	};

	/** The file as the browser holds it: a name, a size and its bytes	*/
	const fileOf = function( name, bytes ) {
		return { name : name, size : bytes.length, type : 'text/csv', lastModified : 0, arrayBuffer : function() { return Promise.resolve( bytes.buffer.slice( bytes.byteOffset, bytes.byteOffset + bytes.byteLength ) ) } };
	};

	const choose = async function( w, name, bytes ) {

		const input = findAll( w.importing, function( node ) { return node.tagName === 'INPUT' && node.type === 'file' } )[0];

		input.files = [ fileOf( name, bytes ) ];
		input.value = 'C:\\fakepath\\'+ name;
		fire( input, 'change' );
		await tick();
		await tick();
	};

	const fileHead = 'uri,title,pic,junk';
	const rowsOfFile = [ 'one,Eins,,x', 'two,Zwei!,,x' ].concat( Array.from( { length : 18 }, function( _, at ) { return 'n'+ String( at + 1 ).padStart( 2, '0' )+ ',Neu '+ ( at + 1 )+ ',,x' } ), [ 'bad,bad,,x', 'short,Oops', 'n01,Dup,,x', '', 'late,Später,,x' ] );
	const csv = fileHead+ '\n'+ rowsOfFile.join('\n')+ '\n';
	const imp = world();

	imp.panel.init();
	imp.requests[0].answered = true;
	imp.requests[0].done( 200, { batch : 10, types : [ { type : 'probe', title : 'Probe', count : 2, importable : true }, { type : 'locked', title : 'Locked', count : 5, importable : false } ] } );

	const importButtons = findAll( imp.mount, function( node ) { return node.tagName === 'BUTTON' && ( node.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/import-of') ) } );

	check( 'the list offers an import for the type that the account may import into and for no other: one "Import" button, named by its type, next to the two "Export" buttons',
		importButtons.length === 1 && importButtons[0].attributes['aria-label'] === say( '/_admin/transfer/label/import-of', 'Probe' ) && importButtons[0].textContent === words['/_admin/transfer/label/import'] && before('/_admin/transfer/label/import-of') !== ''
		&& findAll( imp.mount, function( node ) { return node.tagName === 'BUTTON' && ( node.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/export-of') ) } ).length === 2 );

	fire( importButtons[0], 'click' );

	check( 'the import opens as a view of its own that asks nothing of the server: its name is the type, the way back is the one back link, and the address says it',
		imp.requests.length === 1 && imp.importing.classList.contains('admin-hidden') === false && imp.mount.classList.contains('admin-hidden') === true
		&& findAll( imp.importing, function( node ) { return node.tagName === 'H3' } )[0].textContent === say( '/_admin/transfer/label/import-of', 'Probe' ) && imp.h.hash().includes('@import') === true && imp.h.hash().includes('probe') === true
		&& findAll( imp.importing, function( node ) { return node.tagName === 'A' && node.className === 'nino-admin-back-link' } ).length === 1 );

	const checkButton = function() { return buttonsOf( imp.importing, words['/_admin/transfer/import/button-check'] )[0] };

	check( 'nothing can be checked before a file is read: "Check" is the one main button and is disabled', checkButton().disabled === true && findAll( imp.importing, function( node ) { return node.className.includes('nino-admin-btn-primary') } ).length === 1 );

	await choose( imp, 'old.csv', new Uint8Array( [ ...encode( 'uri,title\na,K' ), 0xE4, ...encode( 'se\n' ) ] ) );
	check( 'a file that is no UTF-8 is refused at the field with the sentence that says how to save it, and nothing is read or sent', textOf( imp.importing ).includes( words['/_admin/transfer/read/error-encoding'] ) === true && words['/_admin/transfer/read/error-encoding'].includes('CSV UTF-8') === true
		&& checkButton().disabled === true && imp.requests.length === 1 );

	await choose( imp, 'big.csv', encode( many( 2001 ) ) );
	check( 'a file of 2 001 rows is refused whole, with the sentence and the number', textOf( imp.importing ).includes( say( '/_admin/transfer/read/error-rows', 2000 ) ) === true && checkButton().disabled === true );

	await choose( imp, 'quote.csv', encode( 'uri,title\n"a,b\n' ) );
	await choose( imp, 'noname.csv', encode( 'name,title\na,b\n' ) );
	check( 'a file that cannot be read says why each time: an unclosed quotation mark, no column "uri"', textOf( imp.importing ).includes( words['/_admin/transfer/read/error-uri'] ) === true && textOf( imp.importing ).includes( words['/_admin/transfer/read/error-quote'] ) === false );

	await choose( imp, 'rows.csv', encode( csv ) );
	check( 'the input of the file field is emptied once the file is read, so that the same path chosen once more - the file corrected in the spreadsheet - is a change the browser tells of, and the file field still shows the name',
		findAll( imp.importing, function( node ) { return node.tagName === 'INPUT' && node.type === 'file' } )[0].value === '' && textOf( imp.importing ).includes( 'rows.csv' ) === true );
	check( 'the file is read in the browser: the number of rows and columns and the separator are said, the empty line is said, and "Check" is free; nothing is sent',
		textOf( imp.importing ).includes( say( '/_admin/transfer/read/summary', say( '/_admin/transfer/read/rows-many', 24 ), say( '/_admin/transfer/read/columns-many', 4 ), words['/_admin/transfer/read/delimiter-comma'] ) ) === true && textOf( imp.importing ).includes( say( '/_admin/transfer/read/blank', 1 ) ) === true
		&& checkButton().disabled === false && imp.requests.length === 1 );

	// The check
	fire( checkButton(), 'click' );

	const first = imp.requests[1];
	const lineOf = function( fileRow ) { return rowsOfFile.indexOf( fileRow ) + 2 };

	check( 'the check goes out in bundles of the size the server named, one request at a time, with the head and each row as { line, cells } - the line of the file - and nothing else; the rows the reader refused are not sent',
		imp.requests.length === 2 && first.action === 'transfer/check' && first.payload.type === 'probe' && JSON.stringify( first.payload.columns ) === JSON.stringify( fileHead.split(',') ) && first.payload.rows.length === 10
		&& JSON.stringify( Object.keys( first.payload.rows[0] ) ) === '["line","cells"]' && first.payload.rows[0].line === 2 && first.payload.rows[1].line === 3 && JSON.stringify( first.payload.rows[1].cells ) === '["two","Zwei!","","x"]' );
	check( 'while it runs the progress block says how many rows are checked of how many and the line of the bar says nothing of it, the file cannot be changed and "Cancel" stands beside the main button',
		textOf( progressOf( imp.importing ) ).includes( say( '/_admin/common/progress/of', 0, 22 ) ) === true && barLine( imp.importing ).includes( say( '/_admin/common/progress/of', 0, 22 ) ) === false && findAll( imp.importing, function( node ) { return node.tagName === 'INPUT' && node.type === 'file' } ).length === 1
		&& buttonsOf( imp.importing, words['/_admin/common/label/file-choose'] ).concat( buttonsOf( imp.importing, words['/_admin/transfer/import/button-new'] ) ).every( function( node ) { return node.disabled === true } ) && buttonsOf( imp.importing, words['/_admin/common/label/cancel'] ).length === 1 && checkButton().disabled === true );

	first.answered = true;
	first.done( 200, handle( first.action, first.payload ) );
	check( 'the next bundle goes out when the answer is in, and the progress block counts, not the line of the bar', imp.requests.length === 3 && imp.requests[2].payload.rows.length === 10 && textOf( progressOf( imp.importing ) ).includes( say( '/_admin/common/progress/of', 10, 22 ) ) === true && barLine( imp.importing ).includes( say( '/_admin/common/progress/of', 10, 22 ) ) === false );

	pump( imp );
	check( 'the last bundle holds what is left: 22 rows were sent in three requests of 10, 10 and 2', imp.requests.filter( function( request ) { return request.action === 'transfer/check' } ).map( function( request ) { return request.payload.rows.length } ).join() === '10,10,2' );

	// The preview
	const previewText = textOf( imp.importing );

	check( 'the preview says the four numbers: 18 new, 2 changed, 1 equal, 3 rejected - the two rows the reader refused among them', [ said( 'preview/n-new', 18 ), said( 'preview/n-changed', 2 ), said( 'preview/n-same', 1 ), said( 'preview/n-refused', 3 ) ].every( function( word ) { return previewText.includes( word ) } ) );
	check( 'the columns that are skipped are said, each with its reason, the one of an image on its own, and a column without a name has a word',
		previewText.includes( say( '/_admin/transfer/ignored/field', 'junk, '+ words['/_admin/transfer/ignored/unnamed'] ) ) && previewText.includes( say( '/_admin/transfer/ignored/image', 'pic' ) )
		&& previewText.includes( say( '/_admin/transfer/ignored/locale', 'title[xx_XX]' ) ) && new Set( [ 'field', 'image', 'locale' ].map( function( reason ) { return words['/_admin/transfer/ignored/'+ reason] } ) ).size === 3 );

	const tableRows = function() { return findAll( imp.importing, function( node ) { return node.tagName === 'TR' && node.dataset.row !== undefined } ) };

	check( 'the table has a row for each row of the file, in the order of the file, by its line, with its name', tableRows().length === 24 && tableRows()[0].dataset.row === '2' && tableRows()[23].dataset.row === String( lineOf( 'late,Später,,x' ) ) );

	const rowText = function( line ) { return textOf( tableRows().find( function( row ) { return row.dataset.row === String( line ) } ) ) };

	check( 'a row that changes a field shows the field with the old text and the new, a new row shows the new one with an empty old, one that is equal shows nothing',
		rowText( lineOf( 'two,Zwei!,,x' ) ).includes( say( '/_admin/transfer/preview/change', 'title[de_DE]', 'Zwei', 'Zwei!' ) ) && rowText( lineOf( 'n05,Neu 5,,x' ) ).includes( say( '/_admin/transfer/preview/change', 'title[de_DE]', words['/_admin/transfer/preview/empty-value'], 'Neu 5' ) ) && rowText( 2 ).includes( 'title[de_DE]' ) === false && rowText( 2 ).includes( words['/_admin/transfer/state/same'] ) );
	check( 'a row the server refuses shows the column and the sentence of its code, a row the reader refused shows its own sentence with the numbers and the line of the first row of a name',
		rowText( lineOf( 'bad,bad,,x' ) ).includes( say( '/_admin/transfer/preview/field-reason', 'title[de_DE]', say( '/_admin/error/transfer_value', 'title[de_DE]', 'not "bad"' ) ) ) && rowText( lineOf( 'short,Oops' ) ).includes( say( '/_admin/transfer/problem/cells', 2, 4 ) )
		&& rowText( lineOf( 'n01,Dup,,x' ) ).includes( say( '/_admin/transfer/problem/duplicate', 'n01', 4 ) ) && rowText( lineOf( 'n01,Dup,,x' ) ).includes( words['/_admin/transfer/state/refused'] ) );

	const select = findAll( imp.importing, function( node ) { return node.tagName === 'SELECT' } )[0];

	check( 'the table has a filter by state with the number of each state: all, new, changed, equal, rejected', select !== undefined && findAll( select, function( node ) { return node.tagName === 'OPTION' } ).map( function( node ) { return node.textContent } ).join('|') === [ say( '/_admin/transfer/preview/all', 24 ), words['/_admin/transfer/state/new']+ ' (18)', words['/_admin/transfer/state/changed']+ ' (2)', words['/_admin/transfer/state/same']+ ' (1)', words['/_admin/transfer/state/refused']+ ' (3)' ].join('|') );

	select.value = 'refused';
	fire( select, 'change' );
	check( 'the filter narrows the table to the rows in that state', tableRows().length === 3 );
	select.value = '';
	fire( select, 'change' );

	check( 'the preview carries no advice of its own: the advice and its link are in the question', findAll( imp.importing, function( node ) { return node.tagName === 'A' && node.textContent === words['/_admin/transfer/import/backup-link'] } ).length === 0 && textOf( imp.importing ).includes( words['/_admin/transfer/import/backup'] ) === false );

	// The question, and what it does
	const importButton = function() { return buttonsOf( imp.importing, words['/_admin/transfer/import/button-import'] )[0] };

	check( 'the main button is "Import" after the check, free because rows are new or changed, and the check has been said', importButton().disabled === false && importButton().className.includes('nino-admin-btn-primary') === true && buttonsOf( imp.importing, words['/_admin/transfer/import/button-check'] ).length === 0 && textOf( imp.importing ).includes( say( '/_admin/common/progress/done', 22, 22 ) ) === true && findAll( imp.importing, function( node ) { return node.className === 'nino-admin-progress' } )[0]?.dataset.state === 'done' );

	const sentBefore = imp.requests.length;

	fire( importButton(), 'click' );

	const question = imp.h.dialogs[imp.h.dialogs.length - 1];

	check( 'the question names the type and the number of elements that are made and the number that are changed, and that it cannot be undone; nothing is sent before it is answered',
		question !== undefined && question.open === true && textOf( question ).includes( [ say( '/_admin/transfer/confirm/question', 'Probe' ), say( '/_admin/transfer/confirm/new-many', 18 ), say( '/_admin/transfer/confirm/changed-many', 2 ), words['/_admin/transfer/import/backup'] ].join(' ') ) === true && imp.requests.length === sentBefore );

	const advice = findAll( question, function( node ) { return node.tagName === 'A' && node.textContent === words['/_admin/transfer/import/backup-link'] } );

	check( 'the question has the advice in its message and one link to the Backups panel', advice.length === 1 && advice[0].href.startsWith('#backups') === true && textOf( question ).includes( words['/_admin/transfer/import/backup'] ) === true );

	fire( advice[0], 'click' );
	check( 'a click on the link answers No: the question is closed and nothing is sent', question.open === false && imp.requests.length === sentBefore && importButton().disabled === false );

	fire( importButton(), 'click' );
	fire( buttonsOf( imp.h.dialogs[imp.h.dialogs.length - 1], words['/_admin/common/label/cancel'] )[0], 'click' );
	check( 'Cancel sends nothing and leaves the preview where it is', imp.requests.length === sentBefore && importButton().disabled === false && tableRows().length === 24 );

	fire( importButton(), 'click' );
	fire( buttonsOf( imp.h.dialogs[imp.h.dialogs.length - 1], words['/_admin/transfer/confirm/title'] )[0], 'click' );

	const apply = imp.requests[imp.requests.length - 1];

	check( 'the import sends the rows that are new or changed - not the one that is equal, not the ones refused - in bundles of ten, each with the values the check read for it', apply.action === 'transfer/apply' && apply.payload.rows.length === 10
		&& apply.payload.rows.map( function( row ) { return row.cells[0] } ).join() === 'two,n01,n02,n03,n04,n05,n06,n07,n08,n09'
		&& JSON.stringify( apply.payload.rows[0].was ) === '{"global":{},"locales":{"de_DE":{"title":"Zwei"}}}' && JSON.stringify( apply.payload.rows[1].was ) === '{"global":{},"locales":{}}' );
	check( 'while the import runs the main button is disabled: a second import cannot be started from the same view', buttonsOf( imp.importing, words['/_admin/transfer/import/button-import'] )[0]?.disabled === true );
	check( 'the progress block says how many rows are imported of how many, the line of the bar nothing of it, and the file is held while it runs', textOf( progressOf( imp.importing ) ).includes( say( '/_admin/common/progress/of', 0, 20 ) ) === true && barLine( imp.importing ).includes( say( '/_admin/common/progress/of', 0, 20 ) ) === false && buttonsOf( imp.importing, words['/_admin/common/label/cancel'] ).length === 1 );

	// A stop between two bundles
	fire( buttonsOf( imp.importing, words['/_admin/common/label/cancel'] )[0], 'click' );
	apply.answered = true;
	apply.done( 200, handle( apply.action, apply.payload ) );

	check( 'a stop is made when the running bundle is done: nothing more goes out, and what is written is written', imp.requests.filter( function( request ) { return request.action === 'transfer/apply' } ).length === 1 && server.rows.n09 === 'Neu 9' && server.rows.n10 === undefined && server.log.length === 10 );

	const reportText = textOf( imp.importing );

	check( 'the report says it was stopped and how many rows were not processed, and the second run with the same file imports the rest', reportText.includes( say( '/_admin/transfer/report/stopped-many', 10 ) ) === true && words['/_admin/transfer/report/stopped-many'].includes('%s') );
	check( 'a stopped import ends its progress as stopped, with the rows that were done', reportText.includes( say( '/_admin/common/progress/stopped', 10, 20 ) ) === true );
	check( 'a stopped import is said as stopped, with the type and its numbers', String( imp.said[imp.said.length - 1] ).startsWith( say( '/_admin/transfer/report/ended-stopped', 'Probe' ).split('%s')[0] ) === true && say( '/_admin/transfer/report/ended-stopped', 'Probe' ).split('%s')[0].includes('Probe') );
	check( 'the report has the numbers: created, changed, equal, changed since the check, rejected, partly saved',
		[ said( 'report/created', 9 ), said( 'report/updated', 1 ), said( 'report/same', 1 ), said( 'report/changed-since', 0 ), said( 'report/refused', 3 ), said( 'report/partial', 0 ) ].every( function( word ) { return reportText.includes( word ) } ) );
	check( 'the rows that were not saved are listed with the reason - the ones rejected by the check and by the reader, with the sentences they had', reportText.includes( words['/_admin/transfer/report/unsaved'] ) === true && tableRows().length === 3
		&& rowText( lineOf( 'bad,bad,,x' ) ).includes( 'not "bad"' ) && rowText( lineOf( 'short,Oops' ) ).includes( say( '/_admin/transfer/problem/cells', 2, 4 ) ) );

	// The rejected rows as a file
	const filesBefore = imp.files.length;

	fire( buttonsOf( imp.importing, words['/_admin/transfer/import/button-rejected'] )[0], 'click' );

	const rejected = await lastFile( imp );

	check( 'the rejected rows are a file with exactly the head of the file and these rows, as they stood in it - the row with too few cells with its two cells -, written as the export writes: the byte order mark, CRLF',
		imp.files.length === filesBefore + 1 && imp.files[imp.files.length - 1].name === 'probe-rejected.csv' && rejected === '﻿'+ [ fileHead, 'bad,bad,,x', 'short,Oops', 'n01,Dup,,x' ].join('\r\n') );
	check( 'that file is read by the reader as the file it came from: the same head, and the rows it was given', ( function() {
		const reread = reader.parse( rejected );
		return reread.ok === true && JSON.stringify( reread.columns ) === JSON.stringify( fileHead.split(',') ) && reread.rows.length === 3 && reread.rows[1].problem === 'cells';
	} )() );

	// A new file: the second run of the same file imports the rest
	fire( buttonsOf( imp.importing, words['/_admin/transfer/import/button-new'] )[0], 'click' );
	check( 'a new file starts the view from its first step: no report, no preview, "Check" disabled', tableRows().length === 0 && checkButton().disabled === true && textOf( imp.importing ).includes( words['/_admin/transfer/report/title'] ) === false );

	await choose( imp, 'rows.csv', encode( csv ) );
	fire( checkButton(), 'click' );
	pump( imp );
	check( 'the second check finds what the first run wrote: the rows of the first bundle are equal to the file and only the rest is new', [ said( 'preview/n-new', 9 ), said( 'preview/n-changed', 1 ), said( 'preview/n-same', 11 ), said( 'preview/n-refused', 3 ) ].every( function( word ) { return textOf( imp.importing ).includes( word ) } ) );

	fire( importButton(), 'click' );
	fire( buttonsOf( imp.h.dialogs[imp.h.dialogs.length - 1], words['/_admin/transfer/confirm/title'] )[0], 'click' );

	const second = imp.requests[imp.requests.length - 1];

	check( 'its question names 9 elements that are made and 1 that is changed', textOf( imp.h.dialogs[imp.h.dialogs.length - 1] ).includes( say( '/_admin/transfer/confirm/new-many', 9 )+ ' '+ words['/_admin/transfer/confirm/changed-one'] ) === true
		&& second.payload.rows.map( function( row ) { return row.cells[0] } ).join() === 'n10,n11,n12,n13,n14,n15,n16,n17,n18,late' );

	pump( imp );

	const finished = textOf( imp.importing );

	check( 'the report of the second run: 9 created, 1 held back because somebody changed it since the check - with the sentence of the server, the field in it - and the rows rejected before are listed once more',
		[ said( 'report/created', 9 ), said( 'report/updated', 0 ), said( 'report/same', 11 ), said( 'report/changed-since', 1 ), said( 'report/refused', 3 ) ].every( function( word ) { return finished.includes( word ) } ) && tableRows().length === 4
		&& rowText( lineOf( 'late,Später,,x' ) ).includes( say( '/_admin/error/elements_changed', 'title' ) ) && finished.includes( 'The import is finished.' ) === false
		&& imp.said[imp.said.length - 1] === say( '/_admin/transfer/report/done', 'Probe', 9, 0, 3 ) );

	// The way back: the list is asked for once more, with the numbers of the elements after the import
	fire( findAll( imp.importing, function( node ) { return node.tagName === 'A' && node.className === 'nino-admin-back-link' } )[0], 'click' );

	const reload = imp.requests[imp.requests.length - 1];

	check( 'the way back asks for the list once more, and the view stays where it is until the answer is in', reload.action === 'transfer/types' && imp.importing.classList.contains('admin-hidden') === false );
	reload.answered = true;
	reload.done( 200, { batch : 10, types : [ { type : 'probe', title : 'Probe', count : 21, importable : true } ] } );
	check( 'the answer shows the list, with the number of elements the import made, and the view is gone', imp.mount.classList.contains('admin-hidden') === false && imp.importing.classList.contains('admin-hidden') === true && textOf( imp.mount ).includes( '21' ) === true );

	// A stop in the middle of a check, and a request that fails
	server.rows = { one : 'Eins', two : 'Zwei', late : 'Spät' };

	const stop = world();

	stop.panel.init();
	stop.requests[0].answered = true;
	stop.requests[0].done( 200, { batch : 10, types : [ { type : 'probe', title : 'Probe', count : 2, importable : true } ] } );
	fire( findAll( stop.mount, function( node ) { return node.tagName === 'BUTTON' && ( node.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/import-of') ) } )[0], 'click' );
	await choose( stop, 'rows.csv', encode( csv ) );
	fire( buttonsOf( stop.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	fire( buttonsOf( stop.importing, words['/_admin/common/label/cancel'] )[0], 'click' );
	stop.requests[1].answered = true;
	stop.requests[1].done( 200, handle( stop.requests[1].action, stop.requests[1].payload ) );
	check( 'a check that is cancelled stops after the running bundle, says so, and can be run a second time; no preview is drawn from half of the rows', stop.requests.length === 2 && textOf( stop.importing ).includes( words['/_admin/transfer/check/cancelled'] ) === true
		&& buttonsOf( stop.importing, words['/_admin/transfer/import/button-check'] )[0]?.disabled === false && textOf( stop.importing ).includes( words['/_admin/transfer/preview/title'] ) === false );

	fire( buttonsOf( stop.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	stop.requests[2].answered = true;
	stop.requests[2].done( 500, { error : 'boom' } );
	check( 'a check whose request fails says it in the line of the bar and in the progress block, with the sentence of the panel, and can be pressed a second time',
		barLine( stop.importing ).includes( '(500) boom' ) === true && textOf( progressOf( stop.importing ) ).includes( '(500) boom' ) === true && progressOf( stop.importing ).dataset.state === 'error' && buttonsOf( stop.importing, words['/_admin/transfer/import/button-check'] )[0]?.disabled === false
		&& textOf( stop.importing ).includes( words['/_admin/transfer/preview/title'] ) === false );

	fire( buttonsOf( stop.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	pump( stop );
	fire( buttonsOf( stop.importing, words['/_admin/transfer/import/button-import'] )[0], 'click' );
	fire( buttonsOf( stop.h.dialogs[stop.h.dialogs.length - 1], words['/_admin/transfer/confirm/title'] )[0], 'click' );

	const failed = stop.requests[stop.requests.length - 1];

	failed.answered = true;
	failed.done( 503, { error : 'down' } );

	const interrupted = textOf( stop.importing );

	check( 'an import whose request fails says it in the line of the bar and in the progress block, with the sentence of the panel',
		barLine( stop.importing ).includes( '(503) down' ) === true && textOf( progressOf( stop.importing ) ).includes( '(503) down' ) === true && progressOf( stop.importing ).dataset.state === 'error' );

	check( 'an import whose request fails stops at once and the report says from which row on it is unclear whether anything was saved; the rows that no request reached are not in the numbers of rejected rows',
		stop.requests.filter( function( request ) { return request.action === 'transfer/apply' } ).length === 1 && interrupted.includes( say( '/_admin/transfer/report/interrupted', 3 ) ) === true && interrupted.includes( '(503) down' ) === true && interrupted.includes( say( '/_admin/transfer/report/refused', 3 ) ) === true );

	// What a type's own rules do at the write, a row without a name, and a file with nothing to import
	const rules = world();

	rules.panel.init();
	rules.requests[0].answered = true;
	rules.requests[0].done( 200, { batch : 10, types : [ { type : 'probe', title : 'Probe', count : 2, importable : true } ] } );
	fire( findAll( rules.mount, function( node ) { return node.tagName === 'BUTTON' && ( node.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/import-of') ) } )[0], 'click' );
	await choose( rules, 'rules.csv', encode( 'uri,title\nveto,Veto\nhalf,Half\n,Nameless\n' ) );
	fire( buttonsOf( rules.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	pump( rules );
	check( 'a row without a name is new, and the preview names it by a word and not by nothing; the rules of a type are said to be asked only at the write',
		[ 'veto', 'half', words['/_admin/transfer/preview/unnamed'] ].every( function( name ) { return textOf( rules.importing ).includes( name ) } ) && textOf( rules.importing ).includes( words['/_admin/transfer/preview/rules'] ) === true );
	fire( buttonsOf( rules.importing, words['/_admin/transfer/import/button-import'] )[0], 'click' );
	fire( buttonsOf( rules.h.dialogs[rules.h.dialogs.length - 1], words['/_admin/transfer/confirm/title'] )[0], 'click' );
	pump( rules );

	const ruled = textOf( rules.importing );
	const unsavedRows = findAll( rules.importing, function( node ) { return node.tagName === 'TR' && node.dataset.row !== undefined } ).map( textOf );

	check( 'the report says what a callback refused with the sentence of the callback - the sentence of the code would only say that the change was rejected - and for a row whose second language failed which language was saved and which field was not',
		[ said( 'report/created', 1 ), said( 'report/refused', 1 ), said( 'report/partial', 1 ) ].every( function( word ) { return ruled.includes( word ) } ) && unsavedRows.length === 2
		&& unsavedRows[0].includes( say( '/_admin/transfer/preview/field-reason', 'title[de_DE]', 'The title "Veto" is not allowed here.' ) ) === true && unsavedRows[0].includes( words['/_admin/error/elements_vetoed'] ) === false
		&& unsavedRows[1].includes( say( '/_admin/transfer/report/partial-saved', 'de_DE' ) ) === true && unsavedRows[1].includes( say( '/_admin/transfer/preview/field-reason', 'title[en_US]', say( '/_admin/error/elements_missing_key', 'title' ) ) ) === true );

	fire( buttonsOf( rules.importing, words['/_admin/transfer/import/button-rejected'] )[0], 'click' );
	check( 'only the row that was refused is in the file of rejected rows: a row that was saved in part is not to be corrected, and the file imported a second time writes the rest', rules.files.length === 1 && await lastFile( rules ) === '﻿uri,title\r\nveto,Veto' );

	const nothing = world();

	nothing.panel.init();
	nothing.requests[0].answered = true;
	nothing.requests[0].done( 200, { batch : 10, types : [ { type : 'probe', title : 'Probe', count : 2, importable : true } ] } );
	fire( findAll( nothing.mount, function( node ) { return node.tagName === 'BUTTON' && ( node.attributes['aria-label'] ?? '' ).startsWith( before('/_admin/transfer/label/import-of') ) } )[0], 'click' );
	await choose( nothing, 'nothing.csv', encode( 'uri,title\none,Eins\n' ) );
	fire( buttonsOf( nothing.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	pump( nothing );
	check( 'a file with nothing new or changed says so, gives no advice to make a backup and has no import to press: the main button is disabled', textOf( nothing.importing ).includes( words['/_admin/transfer/preview/nothing'] ) === true
		&& textOf( nothing.importing ).includes( words['/_admin/transfer/import/backup'] ) === false && buttonsOf( nothing.importing, words['/_admin/transfer/import/button-import'] )[0]?.disabled === true );

	// The view is left while the run is out: the run goes on to its end, says so, and the view shows it when it is opened once more
	const types = { batch : 10, types : [ { type : 'probe', title : 'Probe', count : 2, importable : true }, { type : 'other', title : 'Other', count : 1, importable : true }, { type : 'locked', title : 'Locked', count : 5, importable : false } ] };
	const away = world();
	const importOf = function( w, title ) { return findAll( w.mount, function( node ) { return node.tagName === 'BUTTON' && node.attributes['aria-label'] === say( '/_admin/transfer/label/import-of', title ) } )[0] };
	const rowsOf25 = Array.from( { length : 25 }, function( _, at ) { return 'l'+ String( at + 1 ).padStart( 2, '0' )+ ',Title '+ ( at + 1 ) } ).join('\n');

	away.types = types;
	away.panel.init();
	away.requests[0].answered = true;
	away.requests[0].done( 200, types );
	fire( importOf( away, 'Probe' ), 'click' );
	await choose( away, 'long.csv', encode( 'uri,title\n'+ rowsOf25+ '\n' ) );
	fire( buttonsOf( away.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	pump( away );
	fire( buttonsOf( away.importing, words['/_admin/transfer/import/button-import'] )[0], 'click' );
	fire( buttonsOf( away.h.dialogs[away.h.dialogs.length - 1], words['/_admin/transfer/confirm/title'] )[0], 'click' );

	const logged = server.log.length;
	const unload = function() {
		const event = { prevented : false, preventDefault : function() { this.prevented = true } };
		( away.h.box.handlers.beforeunload ?? [] ).forEach( function( fn ) { fn( event ) } );
		return event.prevented;
	};

	check( 'while the run is out, closing or reloading the tab asks the browser\'s question', unload() === true );

	// The first bundle is answered: the import counts in the progress block, never in the line of the bar
	const firstApply = away.requests.filter( function( request ) { return request.action === 'transfer/apply' } )[0];

	firstApply.answered = true;
	firstApply.done( 200, handle( firstApply.action, firstApply.payload ) );
	check( 'an import that runs counts its rows in the progress block and the line of the bar says nothing of it', textOf( progressOf( away.importing ) ).includes( say( '/_admin/common/progress/of', 10, 25 ) ) === true && barLine( away.importing ).includes( say( '/_admin/common/progress/of', 10, 25 ) ) === false );

	// The second bundle is out; the person goes back to the list through the way back of the view
	fire( findAll( away.importing, function( node ) { return node.tagName === 'A' && node.className === 'nino-admin-back-link' } )[0], 'click' );
	away.requests.filter( function( request ) { return request.action === 'transfer/types' && request.answered !== true } ).forEach( function( request ) { request.answered = true; request.done( 200, types ) } );
	check( 'the view can be left while a run is out: the list shows, the import of another type says why it is not offered, and the type of the run can be opened',
		away.mount.classList.contains('admin-hidden') === false && importOf( away, 'Other' ).disabled === true && importOf( away, 'Other' ).title === words['/_admin/transfer/import/busy'] && importOf( away, 'Probe' ).disabled === false );

	pump( away );
	check( 'the run goes on to its end although its view is gone: all three bundles were sent and every row is written', away.requests.filter( function( request ) { return request.action === 'transfer/apply' } ).map( function( request ) { return request.payload.rows.length } ).join() === '10,10,5'
		&& server.log.length === logged + 25 );
	check( 'its end is said wherever the person is, with the numbers, the list is asked for once more and the question of the tab is gone', away.said[away.said.length - 1] === say( '/_admin/transfer/report/done', 'Probe', 25, 0, 0 )
		&& unload() === false && importOf( away, 'Other' ).disabled === false );

	const asks = away.requests.length;

	fire( importOf( away, 'Probe' ), 'click' );
	check( 'the view of that type shows the run once more, with its report, and sends nothing', away.importing.classList.contains('admin-hidden') === false && textOf( away.importing ).includes( said( 'report/created', 25 ) ) === true && away.requests.length === asks );

	// A second type is not started beside a run, by the address either
	const solo = world();

	solo.types = types;
	solo.panel.init();
	solo.requests[0].answered = true;
	solo.requests[0].done( 200, types );
	fire( importOf( solo, 'Probe' ), 'click' );
	await choose( solo, 'long.csv', encode( 'uri,title\n'+ rowsOf25+ '\n' ) );
	fire( buttonsOf( solo.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	solo.requests[solo.requests.length - 1].answered = true;
	solo.h.admin.router.go( 'transfer', [ solo.h.admin.router.word('import'), 'other' ] );
	solo.panel.follow();
	check( 'the address of the import of another type, while a run is out, does not open it: the list is shown', textOf( solo.importing ).includes( say( '/_admin/transfer/label/import-of', 'Other' ) ) === false && solo.mount.classList.contains('admin-hidden') === false );

	// By the address: only a type the account may import into
	const deep = world();

	deep.panel.init();
	deep.requests[0].answered = true;
	deep.requests[0].done( 200, types );
	deep.h.admin.router.go( 'transfer', [ deep.h.admin.router.word('import'), 'locked' ] );
	deep.panel.follow();
	check( 'the address of the import into a type the account may not import into shows the list', deep.importing.classList.contains('admin-hidden') === true && deep.mount.classList.contains('admin-hidden') === false );
	deep.h.admin.router.go( 'transfer', [ deep.h.admin.router.word('import'), 'probe' ] );
	deep.panel.follow();
	check( 'and the address of one it may opens the import', deep.importing.classList.contains('admin-hidden') === false && textOf( deep.importing ).includes( say( '/_admin/transfer/label/import-of', 'Probe' ) ) === true );

	// A file in which no row can be read has nothing to check
	await choose( nothing, 'short.csv', encode( 'uri,title\nx\ny\n' ) );
	check( 'a file whose rows all have the wrong number of cells has nothing to check: "Check" is disabled and nothing is sent', buttonsOf( nothing.importing, words['/_admin/transfer/import/button-check'] )[0]?.disabled === true && nothing.requests.filter( function( request ) { return request.action === 'transfer/check' } ).length === 1 );

	// The head of a file with columns without a name is written as it stood
	const named = world();

	named.panel.init();
	named.requests[0].answered = true;
	named.requests[0].done( 200, types );
	fire( importOf( named, 'Probe' ), 'click' );
	await choose( named, 'blank.csv', encode( 'uri,title,,\nveto,Veto,x,y\nbad2,bad,&amp;,&lt;b&gt;\nbad3,bad,"<p>a &amp; b</p>","l1\r\nl2"\nbad4,bad,"l1\rl2","q""t"\n' ) );
	fire( buttonsOf( named.importing, words['/_admin/transfer/import/button-check'] )[0], 'click' );
	pump( named );
	fire( buttonsOf( named.importing, words['/_admin/transfer/import/button-import'] )[0], 'click' );
	fire( buttonsOf( named.h.dialogs[named.h.dialogs.length - 1], words['/_admin/transfer/confirm/title'] )[0], 'click' );
	pump( named );
	fire( buttonsOf( named.importing, words['/_admin/transfer/import/button-rejected'] )[0], 'click' );
	check( 'the file of rejected rows keeps the columns without a name of the head, and the cells of the rows as they stood: entities and html source as stored, a line break as a line feed, quotes doubled', await lastFile( named ) === '\uFEFFuri,title,,\r\nveto,Veto,x,y\r\nbad2,bad,&amp;,&lt;b&gt;\r\nbad3,bad,<p>a &amp; b</p>,"l1\nl2"\r\nbad4,bad,"l1\nl2","q""t"' );

	done();
} )();

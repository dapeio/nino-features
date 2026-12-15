/**
 *	Nino features
 *	reader.js		The CSV reader of the Transfer feature: the bytes of a file become its head and its rows, in the browser, so that the
 *							server never reads a file. It guesses nothing that could put a value into the wrong field - the most expensive mistake of an
 *							import - and says why where it cannot read:
 *
 *							- the bytes are UTF-8 or the file is refused ('utf8'); a codepage is never tried (Excel's "CSV" is Windows-1252, whose
 *							  umlauts are no UTF-8, and would otherwise be read as other letters)
 *							- the separator is the one that occurs most in the first line outside of quotation marks: comma, semicolon or tab;
 *							  a tie or none is the comma
 *							- quotation marks as RFC 4180 has them: a doubled one inside a quoted cell is one, and a quoted cell may hold line
 *							  breaks. A line ends with CRLF, LF or CR alone. A line of nothing but empty cells is dropped
 *							- a row with more or fewer cells than the head is never fitted to it ('cells'), and a name (the column "uri") that
 *							  an earlier row of the file has is refused ('duplicate'): the server sees one bundle at a time and could not tell
 *							- at most MAX_ROWS rows; one more and the file is refused ('rows')
 *
 *							It owns no word: the codes are the caller's to say. A row is { line, cells, uri, problem }; the line is the line of the
 *							file the row begins on, counted over the line breaks inside of cells as well (the head is the first line that holds
 *							anything). Loaded as a script of the panel, it stands in Nino.admin.transferReader; node's require() answers it
 *
 *	Usage: node features/Transfer/tests/transfer-js-smoke.js
 */

/* global module */

( function( root ) {

	/**	The most rows of data a file may hold, the head not counted	*/
	const MAX_ROWS = 2000;

	/** The separators the head is searched for, in the order a tie falls back to the first	*/
	const SEPARATORS = [ ',', ';', '\t' ];

	/**
	 *	The text of a file: its bytes as UTF-8, and a refusal where they are none. The fatal decoder throws at the first byte that is
	 *	no UTF-8 (the single byte 0xE4 is an a-umlaut in Windows-1252), and a byte order mark is taken off by it
	 *
	 *	@param		{ArrayBuffer|Uint8Array}	bytes
	 *
	 *	@return		{Object}				{ ok : true, text } or { ok : false, code : 'utf8' }
	 */
	const decode = function( bytes ) {

		try {
			return { ok : true, text : new TextDecoder( 'utf-8', { fatal : true } ).decode( bytes ) };
		}
		catch( error ) {
			return { ok : false, code : 'utf8' };
		}
	};

	/**
	 *	The separator of a file: the one that stands most often outside of quotation marks in its first line. A quotation mark
	 *	toggles the state, so a doubled one inside of a quoted cell toggles twice and changes nothing
	 *
	 *	@param		{string}		text
	 *
	 *	@return		{string}
	 */
	const separator = function( text ) {

		const count = { ',' : 0, ';' : 0, '\t' : 0 };
		let quoted = false;
		let at = 0;

		// Line breaks before the head are no head; a line break inside of a quoted cell does not end it
		while( text[at] === '\n' || text[at] === '\r' )
			at++;

		for( ; at < text.length; at++ ) {

			const c = text[at];

			if( c === '"' )
				quoted = quoted === false;
			else if( quoted === false && ( c === '\n' || c === '\r' ) )
				break;
			else if( quoted === false && Object.hasOwn( count, c ) === true )
				count[c]++;
		}

		const top = Math.max( ...SEPARATORS.map( function( one ) { return count[one] } ) );
		const lead = SEPARATORS.filter( function( one ) { return count[one] === top } );

		return top === 0 || lead.length !== 1 ? ',' : lead[0];
	};

	/**
	 *	The records of a text: a list of { line, cells }, with the lines that are all empty left out
	 *
	 *	@param		{string}		text
	 *	@param		{string}		delimiter
	 *
	 *	@return		{Object}				{ ok : true, records, blank } or { ok : false, code : 'quote' } where a quotation mark is never closed
	 */
	const records = function( text, delimiter ) {

		const list = [];
		let cells = [];
		let cell = '';
		let quoted = false;
		let begun = false;
		let line = 1;
		let from = 1;
		let blank = 0;

		const finish = function() {

			cells.push( cell );

			if( cells.every( function( one ) { return one === '' } ) === true )
				blank++;
			else
				list.push( { line : from, cells : cells } );

			cells = [];
			cell = '';
			begun = false;
		};

		for( let at = 0; at < text.length; at++ ) {

			const c = text[at];

			if( quoted === true ) {

				if( c === '"' && text[at + 1] === '"' ) {
					cell += '"';
					at++;
				}
				else if( c === '"' )
					quoted = false;
				else {
					cell += c;

					// A line break inside of a cell is a line of the file: CRLF is one
					if( c === '\r' && text[at + 1] === '\n' ) {
						cell += '\n';
						at++;
					}

					if( c === '\n' || c === '\r' )
						line++;
				}

				continue;
			}

			if( c === '"' && begun === false && cell === '' ) {
				quoted = true;
				begun = true;
			}
			else if( c === delimiter ) {
				cells.push( cell );
				cell = '';
				begun = false;
			}
			else if( c === '\n' || c === '\r' ) {

				if( c === '\r' && text[at + 1] === '\n' )
					at++;

				finish();
				line++;
				from = line;
			}
			else {
				cell += c;
				begun = true;
			}
		}

		if( quoted === true )
			return { ok : false, code : 'quote' };

		// A last line without a line break ends the file; a line break at its end leaves nothing behind it
		if( cells.length > 0 || cell !== '' || begun === true )
			finish();

		return { ok : true, records : list, blank : blank };
	};

	/**
	 *	Read a text: the head, the rows and what is wrong with a row
	 *
	 *	@param		{string}		text			The text of a file, with or without the byte order mark
	 *
	 *	@return		{Object}				{ ok : true, delimiter, columns, uriAt, rows : [ { line, cells, uri, problem, found?, first? } ], blank } where a problem is null, 'cells' (found is the number of cells the row has) or 'duplicate' (first is the line of the row that has the name before it);
	 *													{ ok : false, code } with code 'empty' (nothing in the file), 'quote' (a quotation mark that is never closed), 'columns' (a column name twice, column says which), 'uri' (no column "uri") or 'rows' (more than MAX_ROWS)
	 */
	const parse = function( text ) {

		const plain = text.charCodeAt( 0 ) === 0xFEFF ? text.slice( 1 ) : text;
		const delimiter = separator( plain );
		const read = records( plain, delimiter );

		if( read.ok !== true )
			return read;

		if( read.records.length === 0 )
			return { ok : false, code : 'empty' };

		const columns = read.records[0].cells;
		const named = columns.filter( function( name ) { return name !== '' } );
		const twice = named.find( function( name, at ) { return named.indexOf( name ) !== at } );

		// An empty name is a column a spreadsheet adds at the end of a row, and is no second column of the same name
		if( twice !== undefined )
			return { ok : false, code : 'columns', column : twice };

		const uriAt = columns.indexOf( 'uri' );

		if( uriAt === -1 )
			return { ok : false, code : 'uri' };

		if( read.records.length - 1 > MAX_ROWS )
			return { ok : false, code : 'rows', max : MAX_ROWS };

		const seen = new Map();
		const rows = read.records.slice( 1 ).map( function( record ) {

			const row = { line : record.line, cells : record.cells, uri : '', problem : null };

			if( record.cells.length !== columns.length ) {
				row.problem = 'cells';
				row.found = record.cells.length;
				row.uri = ( record.cells[uriAt] ?? '' ).trim();
				return row;
			}

			row.uri = record.cells[uriAt].trim();

			if( row.uri !== '' && seen.has( row.uri ) === true ) {
				row.problem = 'duplicate';
				row.first = seen.get( row.uri );
			}
			else if( row.uri !== '' )
				seen.set( row.uri, row.line );

			return row;
		} );

		return { ok : true, delimiter : delimiter, columns : columns, uriAt : uriAt, rows : rows, blank : read.blank };
	};

	/**
	 *	Read the bytes of a file: decode(), then parse()
	 *
	 *	@param		{ArrayBuffer|Uint8Array}	bytes
	 *
	 *	@return		{Object}				parse() or the refusal of decode()
	 */
	const read = function( bytes ) {

		const decoded = decode( bytes );

		return decoded.ok === true ? parse( decoded.text ) : decoded;
	};

	const reader = { MAX_ROWS : MAX_ROWS, decode : decode, parse : parse, read : read };

	if( typeof module === 'object' && module !== null && typeof module.exports === 'object' )
		module.exports = reader;
	else {
		root.Nino = root.Nino || {};
		root.Nino.admin = root.Nino.admin || {};
		root.Nino.admin.transferReader = reader;
	}

} )( typeof window === 'object' ? window : globalThis );

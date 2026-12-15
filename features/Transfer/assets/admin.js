/**
 *	Nino features
 *	admin.js		The panel of the Transfer feature: the element types in a directory with the number of their elements and the
 *							actions "Export" and "Import". An export downloads the elements of one type as a CSV file; the server answers the
 *							head and the text of every cell (see Modules\Transfer\Admin beside this file) and this script writes the file.
 *
 *							An import is one view of its own, which replaces the list: the person chooses a file (it is read in the browser by
 *							reader.js, nothing is uploaded), "Check" sends its rows in bundles to transfer/check and shows what saving each of
 *							them would do - the four numbers and a table of every row with its fields, old and new - and "Import" asks, then
 *							sends the rows that are new or changed in bundles to transfer/apply with the values the check read. The report says
 *							what was saved and lists what was not, with the reason, and offers the rejected rows as a file with the head of the
 *							file they came from. Nothing is deleted anywhere and no row is guessed: a row with another number of cells than the
 *							head is refused here, before it is sent
 *
 *							Built from the blocks of the workbench: panel(), directory(), contextBar(), fileField(), actionBar(), confirm(),
 *							notice(), button(), showError(), say(). The workbench has no block for a progress, so the line of the bar
 *							(a live region) says "n of m rows"
 */

( function( wn, dc ) {

	wn.Nino.admin = wn.Nino.admin || {};

	const t = function( key ) { return Nino.content.getText( key ) };
	const el = function( tag, className, text ) { return Nino.adminUi.el( tag, className, text ) };

	/**
	 *	A cell as the file must hold it. Nino.admin.csvCell() decodes the entities of every cell before it writes it
	 *	(measured in Chromium: '<p>a &amp; b &lt;c&gt;</p>' came out as '<p>a & b <c></p>' and 'R&amp;D' as 'R&D'), so
	 *	a value that holds an '&' - the source of a html field, a text with an entity in it - would be written as
	 *	another text than the one the element has. The '&' of the value is written as '&amp;', which csvCell()
	 *	decodes to the value itself: the cell is the stored text
	 *
	 *	@param		{*}				text
	 *
	 *	@return		{string}
	 */
	const literal = function( text ) {
		return String( text ).replace( /&/g, '&amp;' );
	};

	/**
	 *	Hand a file to the browser as a download: the blob of the text, a link that is clicked once and then taken away
	 *
	 *	@param		{string}		filename
	 *	@param		{string}		text
	 *
	 *	@return		void
	 */
	const save = function( filename, text ) {

		const url = URL.createObjectURL( new Blob( [ text ], { type : 'text/csv;charset=utf-8;' } ) );
		const link = dc.createElement('a');

		link.href = url;
		link.download = filename;
		dc.body.appendChild( link );
		link.click();
		link.remove();
		URL.revokeObjectURL( url );
	};

	/**
	 *	Write a file the way the export of the workbench writes one - the byte order mark, a comma, CRLF between the lines, every
	 *	cell through csvCell() - and hand it to the browser. The lines are written here and not by Nino.admin.exportCsv(), which
	 *	downloads nothing for no rows (a type without elements has its head written, the form to fill in for a first load) and keeps
	 *	one column for each name of an object: a head that has two columns without a name, or a row with more cells than the head,
	 *	would lose cells. The rows of a file that was read stand as they were in it, whatever number of cells they have
	 *
	 *	@param		{string}		filename
	 *	@param		{string[]}	columns			The head: 'uri', then the fields
	 *	@param		{string[][]}	rows			One list of strings for each line, in the order of the columns
	 *
	 *	@return		void
	 */
	const download = function( filename, columns, rows ) {

		const line = function( cells ) { return cells.map( function( cell ) { return Nino.admin.csvCell( literal( cell ?? '' ) ) } ).join(',') };

		save( filename, '﻿'+ [ line( columns ) ].concat( rows.map( line ) ).join('\r\n') );
	};

	// Where the failure of the last export stands: above the table, in the place the person is looking at
	let failure = null;

	/**
	 *	The import the person worked on last, or null. A run that has started (the check or the import is out) is not tied to the
	 *	view: leaving it by the rail, by the Back button or by an address does not stop it - measured with the answers of apply held
	 *	back for 1.5 s, a run bound to the view stopped after the running bundle (30 of 60 rows through the rail, 20 of 60 through Back)
	 *	and left no report. It goes on to its end or to "Cancel", announces its end wherever the person is, and the view of the same
	 *	type shows it once more. Only one run is out at a time. It is replaced (dead) only by a new file or an import of another type
	 */
	let current = null;

	// Closing or reloading the browser tab while a run is out: the browser's own question
	wn.addEventListener( 'beforeunload', function( event ) {

		if( current !== null && current.busy === true && current.dead !== true ) {
			event.preventDefault();
			event.returnValue = '';
		}
	} );

	const exportType = function( type, button ) {

		failure.innerHTML = '';
		button.disabled = true;

		Nino.admin.transfer.call( 'export', { type : type.type }, function( status, response ) {

			button.disabled = false;

			if( status !== 200 ) {
				Nino.adminUi.showError( failure, status, response, '/_admin/transfer/error/export' );
				return;
			}

			const filename = type.type+ '.csv';

			download( filename, response.columns, response.rows );
			Nino.adminUi.say( Nino.adminUi.format( t('/_admin/transfer/msg/exported'), filename ) );
		} );
	};

	// --- the words -----------------------------------------------------------------------------------------------------------------

	/**	The name of a state of a row of the preview: new, changed, same, refused, and the state of the badge it is drawn in	*/
	const stateWord = function( state ) {
		return { new : t('/_admin/transfer/state/new'), changed : t('/_admin/transfer/state/changed'), same : t('/_admin/transfer/state/same'), refused : t('/_admin/transfer/state/refused') }[state];
	};

	const STATE_BADGE = { new : 'ok', changed : 'warn', same : 'muted', refused : 'error' };

	/**	The refusal of a file the reader gave: the sentence for its code	*/
	const readerWord = function( refusal, reader ) {

		switch( refusal.code ) {

			case 'utf8':
				return t('/_admin/transfer/read/error-encoding');

			case 'empty':
				return t('/_admin/transfer/read/error-empty');

			case 'quote':
				return t('/_admin/transfer/read/error-quote');

			case 'columns':
				return Nino.adminUi.format( t('/_admin/transfer/read/error-columns'), refusal.column );

			case 'uri':
				return t('/_admin/transfer/read/error-uri');

			case 'rows':
				return Nino.adminUi.format( t('/_admin/transfer/read/error-rows'), reader.MAX_ROWS );
		}

		return t('/_admin/transfer/read/error-read');
	};

	/**
	 *	A number of things and their word, in the singular or the plural: "1 row", "12 rows"
	 *
	 *	@param		{number}		n
	 *	@param		{string}		one				The sentence for one
	 *	@param		{string}		many			The sentence for any other number, with the number in it
	 *
	 *	@return		{string}
	 */
	const counted = function( n, one, many ) {
		return n === 1 ? one : Nino.adminUi.format( many, n );
	};

	/**	The name of a column as the head of the file writes it: a field, and for a field with a language the language in brackets	*/
	const columnOf = function( field, locale ) {
		return locale === '' || locale === null || locale === undefined ? field : field+ '['+ locale+ ']';
	};

	/**
	 *	What the server said of a row, as a sentence: the word of the workbench for the code (the codes of the panel Elements are in
	 *	every panel's words), the sentence of a callback where a callback refused it, and the column in front where there is one
	 *
	 *	@param		{Object}		entry		{ field, locale, code, params, error? }
	 *
	 *	@return		{string}
	 */
	const reasonOf = function( entry ) {

		const own = entry.code === 'elements_vetoed' && typeof entry.error === 'string' && entry.error !== ''
			? entry.error
			: Nino.adminUi.api.errorText( 400, { code : entry.code, params : entry.params }, '/_admin/transfer/error/row' );

		return typeof entry.field === 'string' && entry.field !== '' ? Nino.adminUi.format( t('/_admin/transfer/preview/field-reason'), columnOf( entry.field, entry.locale ), own ) : own;
	};

	/**	A value of a cell as the preview shows it: empty is a word, a long text is cut and has its whole text as a tooltip	*/
	const shown = function( value ) {

		const text = String( value ?? '' );

		if( text === '' )
			return t('/_admin/transfer/preview/empty-value');

		return text.length > 80 ? text.slice( 0, 80 )+ '…' : text;
	};

	// --- one import ----------------------------------------------------------------------------------------------------------------

	/**
	 *	The view of one import: the file, what was read, the check and its preview, the import and its report. Every request it
	 *	makes is the answer to the one before, in bundles of the size the server says: it never has two out
	 *
	 *	@param		{Object}		type			A row of transfer/types
	 *	@param		{number}		batch			The rows one request takes
	 *
	 *	@return		void
	 */
	const openImport = function( type, batch, fresh ) {

		const held = current;

		// A run that is out belongs to its type: no other import starts beside it, and the same type shows it
		if( held !== null && held.dead !== true && held.busy === true && held.type.type !== type.type )
			return;

		if( fresh !== true && held !== null && held.dead !== true && held.type.type === type.type ) {
			held.attach();
			return;
		}

		if( held !== null )
			held.dead = true;

		const mount = dc.getElementById('transfer-import');
		const reader = Nino.admin.transferReader;
		const view = el( 'div' );
		const run = { type : type, phase : 'file', file : null, read : null, items : [], ignored : [], cancel : false, busy : false, failed : null, stopped : false, line : '', fail : '' };
		const sections = { read : el( 'div' ), preview : el( 'div' ), report : el( 'div' ), bar : el( 'div' ) };
		let picker = null;
		let bar = null;

		current = run;

		// Whether this import is still wanted: an answer that comes after a new file or another type was opened is nobody's
		const alive = function() { return run.dead !== true };

		// Whether the view is on the screen: the focus is moved only there
		const onScreen = function() { return mount.classList.contains('admin-hidden') === false };

		// --- the bar -----------------------------------------------------------------------------------------------------------------

		/**
		 *	The line of the bar, which a screen reader reads out where it changes: progress, and what stopped a run
		 *
		 *	@param		{string}		text
		 *	@param		{Object}		[failed]		{ status, response, key } for a request that failed
		 *
		 *	@return		void
		 */
		const say = function( text, failed ) {

			run.line = text;
			run.fail = failed === undefined ? '' : Nino.adminUi.api.errorText( failed.status, failed.response, failed.key );

			if( bar === null )
				return;

			if( failed === undefined )
				bar.line.idle( text );
			else
				bar.line.fail( run.fail );
		};

		/** Where the file field and its buttons stand while a request is out: a file is chosen between runs, never during one	*/
		const hold = function( held ) {

			run.busy = held;

			Array.from( picker.el.querySelectorAll('button') ).forEach( function( button ) { button.disabled = held } );
		};

		/** What the check said of every row, in the four states of the preview: a row the reader refused is refused	*/
		const counts = function() {

			const n = { new : 0, changed : 0, same : 0, refused : 0 };

			run.items.forEach( function( item ) { n[previewState( item )]++ } );

			return n;
		};

		/**
		 *	The bar at the foot of the view, drawn anew for every step: one main button at the right and what goes beside it, the
		 *	line with the progress or the failure above it. There is no badge of changes - nothing here is a form that is saved
		 *
		 *	@return		void
		 */
		const drawBar = function() {

			const secondary = [];
			let primary;

			if( run.phase === 'file' || run.phase === 'read' || run.phase === 'checking' ) {

				primary = Nino.adminUi.button( t('/_admin/transfer/import/button-check'), check, { kind : 'primary' } );
				primary.disabled = run.phase !== 'read' || run.read === null || run.items.some( function( item ) { return item.row.problem === null } ) === false;
			}
			else if( run.phase === 'checked' || run.phase === 'importing' ) {

				const n = counts();

				primary = Nino.adminUi.button( t('/_admin/transfer/import/button-import'), ask, { kind : 'primary' } );
				primary.disabled = run.phase === 'importing' || n.new + n.changed === 0;
			}
			else {

				primary = Nino.adminUi.button( t('/_admin/transfer/import/button-new'), function() { openImport( type, batch, true ) }, { kind : 'primary' } );

				if( run.items.some( function( item ) { return outcome( item ) === 'refused' } ) === true )
					secondary.push( Nino.adminUi.button( t('/_admin/transfer/import/button-rejected'), downloadRejected, { kind : 'secondary' } ) );
			}

			if( run.phase === 'checking' || run.phase === 'importing' )
				secondary.push( Nino.adminUi.button( t('/_admin/common/label/cancel'), function() {
					run.cancel = true;
					this.disabled = true;
				}, { kind : 'secondary' } ) );

			bar = Nino.adminUi.actionBar( { status : { fresh : true }, secondary : secondary, primary : primary } );
			sections.bar.innerHTML = '';
			sections.bar.appendChild( bar.el );

			if( run.fail !== '' )
				bar.line.fail( run.fail );
			else if( run.line !== '' )
				bar.line.idle( run.line );
		};

		/** A section of the view: a fieldset with its title, which the focus goes to when its content is new	*/
		const section = function( title ) {

			const set = el( 'fieldset', 'nino-admin-card' );
			const legend = el( 'legend', '', title );

			legend.tabIndex = -1;
			set.appendChild( legend );

			return { el : set, legend : legend };
		};

		/** The numbers of a preview or a report, one badge each: the word says what it counts, the colour only helps	*/
		const badges = function( list ) {

			const line = el( 'p' );

			list.forEach( function( entry, at ) {

				const badge = el( 'span', 'nino-admin-badge', entry.text );

				badge.dataset.state = entry.state;
				line.appendChild( badge );

				if( at < list.length - 1 )
					line.appendChild( dc.createTextNode(' ') );
			} );

			return line;
		};

		/**
		 *	The rows of a directory of rows: the line of the file, the element, the state and what it says (the fields with the old and
		 *	the new text, or why the row is refused). One table for the preview and one for the report
		 *
		 *	@param		{Element}		host
		 *	@param		{Array}			rows
		 *	@param		{boolean}		withStates		Whether the table has the state and the filter by it
		 *	@param		{string}		last					The head of the last column
		 *
		 *	@return		{Object}									The directory
		 */
		const table = function( host, rows, withStates, last ) {

			const columns = [
				{ key : 'line', label : t('/_admin/transfer/preview/line'), type : 'integer' },
				{ key : 'name', label : t('/_admin/transfer/preview/element'), type : 'string', primary : true },
			];

			if( withStates === true )
				columns.push( { key : 'badge', label : t('/_admin/transfer/preview/state'), type : 'string', cell : 'badge', sortable : false } );

			columns.push( { key : 'what', label : last, type : 'string', sortable : false, wrap : true, render : function( value, row ) {

				const box = el( 'div' );

				row.changes.forEach( function( change ) {

					const line = el( 'div', '', Nino.adminUi.format( t('/_admin/transfer/preview/change'), change.name, shown( change.old ), shown( change.new ) ) );

					line.title = change.old+ ' → '+ change.new;
					box.appendChild( line );
				} );

				row.reasons.forEach( function( reason ) { box.appendChild( el( 'div', 'nino-admin-error', reason ) ) } );

				return box;
			} } );

			const options = {
				mount		: host,
				rowKey	: 'key',
				labels	: { search : t('/_admin/transfer/preview/search'), empty : t('/_admin/transfer/preview/empty'), noMatch : t('/_admin/transfer/preview/nomatch') },
				columns	: columns,
			};

			if( withStates === true ) {

				const n = { new : 0, changed : 0, same : 0, refused : 0 };

				rows.forEach( function( row ) { n[row.state]++ } );

				options.category = {
					id			: 'transfer-state',
					label		: t('/_admin/transfer/preview/filter'),
					value		: '',
					options	: [ { value : '', label : Nino.adminUi.format( t('/_admin/transfer/preview/all'), rows.length ) } ].concat(
						[ 'new', 'changed', 'same', 'refused' ].map( function( state ) { return { value : state, label : Nino.adminUi.format( '%s (%s)', stateWord( state ), n[state] ) } } )
					),
					match		: function( row, value ) { return value === '' || row.state === value },
				};
			}

			const directory = Nino.adminUi.directory( options );

			directory.setRows( rows );

			return directory;
		};

		/** The row of a table for an item: what the preview and the report show of it. A row that was not saved shows why, not the fields it would have written	*/
		const rowOf = function( item, report ) {

			const state = previewState( item );
			const check = item.check;
			const result = item.result;
			const changes = report === true || check === null || state === 'refused' ? [] : check.changes.map( function( change ) {
				return { name : columnOf( change.field, change.locale ), old : change.old, new : change.new };
			} );

			let reasons = [];

			if( item.row.problem === 'cells' )
				reasons = [ Nino.adminUi.format( t('/_admin/transfer/problem/cells'), item.row.found, run.read.columns.length ) ];
			else if( item.row.problem === 'duplicate' )
				reasons = [ Nino.adminUi.format( t('/_admin/transfer/problem/duplicate'), item.row.uri, item.row.first ) ];
			else if( result !== null && result.errors.length > 0 )
				reasons = result.errors.map( reasonOf );
			else if( check !== null && check.state === 'refused' )
				reasons = check.errors.map( reasonOf );

			if( result !== null && result.state === 'partial' )
				reasons.unshift( Nino.adminUi.format( t('/_admin/transfer/report/partial-saved'), result.saved.join(', ') ) );

			const name = result !== null && result.uri !== '' ? result.uri : item.row.uri;

			return {
				key		: String( item.row.line ),
				line	: item.row.line,
				name	: name === '' ? t('/_admin/transfer/preview/unnamed') : name,
				state	: state,
				badge	: { text : stateWord( state ), state : STATE_BADGE[state] },
				changes	: changes,
				reasons	: reasons,
				what	: changes.map( function( change ) { return change.name+ ' '+ change.old+ ' '+ change.new } ).concat( reasons ).join(' '),
			};
		};

		// --- the file ----------------------------------------------------------------------------------------------------------------

		/** Everything below the file field is gone: what was read, checked or imported belongs to a file that is gone	*/
		const forget = function() {

			run.read = null;
			run.items = [];
			run.ignored = [];
			run.cancel = false;
			run.failed = null;
			run.stopped = false;
			sections.read.innerHTML = '';
			sections.preview.innerHTML = '';
			sections.report.innerHTML = '';
			say( '' );
		};

		/** One row of the file as the view keeps it: the row of the reader, what the check said of it and what the import did of it	*/
		const itemOf = function( row ) {
			return { row : row, check : null, result : null };
		};

		/** The state of a row in the preview: new, changed, same or refused - a row the reader refused is refused, and so is one the check refused	*/
		const previewState = function( item ) {
			return item.row.problem !== null ? 'refused' : ( item.check === null ? 'new' : item.check.state );
		};

		/**
		 *	What became of a row at the end: 'refused' (the reader, the check or the import refused it), 'same' (nothing to save), 'created',
		 *	'updated', 'changed_since' (somebody changed the element after the check), 'partial' (a language was saved, a later one was not)
		 *	and 'open' for a row that no request reached - the import was stopped, or a request failed
		 */
		const outcome = function( item ) {

			if( item.row.problem !== null || ( item.check !== null && item.check.state === 'refused' ) )
				return 'refused';

			if( item.check !== null && item.check.state === 'same' )
				return 'same';

			return item.result === null ? 'open' : item.result.state;
		};

		const readFile = function( file ) {

			forget();
			run.file = file;
			run.phase = 'file';
			picker.clearError();

			if( file === null ) {
				drawBar();
				return;
			}

			// The browser tells of a change only when another file than the last one is chosen: the same path chosen a second time - the
			// file corrected in the spreadsheet and chosen anew - would say nothing and leave the old rows. The input is emptied once
			// the bytes are read; the person's choice stays where the file field shows it
			const release = function() { picker.input.value = '' };

			file.arrayBuffer().then( function( bytes ) {

				release();

				if( alive() === false || run.file !== file )
					return;

				const result = reader.read( bytes );

				if( result.ok !== true ) {
					picker.error( readerWord( result, reader ) );
					drawBar();
					return;
				}

				run.read = result;
				run.items = result.rows.map( itemOf );
				run.phase = 'read';

				const delimiter = { ',' : t('/_admin/transfer/read/delimiter-comma'), ';' : t('/_admin/transfer/read/delimiter-semicolon'), '\t' : t('/_admin/transfer/read/delimiter-tab') }[result.delimiter];
				const rows = counted( result.rows.length, t('/_admin/transfer/read/rows-one'), t('/_admin/transfer/read/rows-many') );
				const columns = counted( result.columns.length, t('/_admin/transfer/read/columns-one'), t('/_admin/transfer/read/columns-many') );

				sections.read.appendChild( Nino.adminUi.hint( Nino.adminUi.format( t('/_admin/transfer/read/summary'), rows, columns, delimiter ) ) );

				if( result.blank > 0 )
					sections.read.appendChild( Nino.adminUi.hint( Nino.adminUi.format( t('/_admin/transfer/read/blank'), result.blank ) ) );

				if( result.rows.length === 0 )
					sections.read.appendChild( Nino.adminUi.hint( t('/_admin/transfer/read/none') ) );

				drawBar();
			} ).catch( function() {

				release();

				if( alive() === true && run.file === file ) {
					picker.error( t('/_admin/transfer/read/error-read') );
					drawBar();
				}
			} );
		};

		// --- the check ---------------------------------------------------------------------------------------------------------------

		/**
		 *	Send rows in bundles, one request after the other, and hand each answer to a function. The run stops at the end of a bundle
		 *	when the person cancelled, and at a request that failed
		 *
		 *	@param		{string}		action			'check' or 'apply'
		 *	@param		{Array}			items				The items to send
		 *	@param		{Function}	payload			payload( item ) is the row as the server takes it
		 *	@param		{Function}	answer			answer( response, chunk ) takes the answer of one request and the items it was sent for
		 *	@param		{Function}	progress		progress( done ) is told after every bundle
		 *	@param		{Function}	end					end( outcome ) with 'done', 'cancelled' or { status, response, line } of a failed request
		 *
		 *	@return		void
		 */
		const send = function( action, items, payload, answer, progress, end ) {

			let at = 0;

			const next = function() {

				if( alive() === false )
					return;

				if( at >= items.length ) {
					end( 'done' );
					return;
				}

				if( run.cancel === true ) {
					end( 'cancelled' );
					return;
				}

				const chunk = items.slice( at, at + batch );

				Nino.admin.transfer.call( action, { type : type.type, columns : run.read.columns, rows : chunk.map( payload ) }, function( status, response ) {

					if( alive() === false )
						return;

					if( status !== 200 ) {
						end( { status : status, response : response, line : chunk[0].row.line } );
						return;
					}

					answer( response, chunk );
					at += chunk.length;
					progress( at );
					next();
				} );
			};

			next();
		};

		function check() {

			const items = run.items.filter( function( item ) { return item.row.problem === null } );

			run.phase = 'checking';
			run.cancel = false;
			run.ignored = [];
			run.items.forEach( function( item ) { item.check = null } );
			hold( true );
			sections.preview.innerHTML = '';
			say( Nino.adminUi.format( t('/_admin/transfer/check/progress'), 0, items.length ) );
			drawBar();

			send( 'check', items, function( item ) { return { line : item.row.line, cells : item.row.cells } }, function( response ) {

				if( run.ignored.length === 0 )
					run.ignored = response.ignored ?? [];

				response.rows.forEach( function( row ) {

					const item = run.items.find( function( one ) { return one.row.line === row.line } );

					if( item !== undefined )
						item.check = row;
				} );
			}, function( done ) {
				say( Nino.adminUi.format( t('/_admin/transfer/check/progress'), done, items.length ) );
			}, function( outcome ) {

				hold( false );

				if( outcome === 'done' ) {
					run.phase = 'checked';
					say( t('/_admin/transfer/check/done') );
					drawBar();
					showPreview();
					return;
				}

				run.phase = 'read';
				run.items.forEach( function( item ) { item.check = null } );

				if( outcome === 'cancelled' )
					say( t('/_admin/transfer/check/cancelled') );
				else
					say( '', { status : outcome.status, response : outcome.response, key : '/_admin/transfer/error/check' } );

				drawBar();
			} );
		}

		function showPreview() {

			const n = counts();
			const set = section( t('/_admin/transfer/preview/title') );
			const ignored = run.ignored;

			sections.preview.innerHTML = '';

			if( ignored.length > 0 ) {

				const skipped = section( t('/_admin/transfer/ignored/title') );
				const group = function( reason, key ) {

					const names = ignored.filter( function( entry ) { return entry.reason === reason } ).map( function( entry ) { return entry.column === '' ? t('/_admin/transfer/ignored/unnamed') : entry.column } );

					if( names.length > 0 )
						skipped.el.appendChild( Nino.adminUi.hint( Nino.adminUi.format( key, names.join(', ') ) ) );
				};

				group( 'field', t('/_admin/transfer/ignored/field') );
				group( 'locale', t('/_admin/transfer/ignored/locale') );
				group( 'image', t('/_admin/transfer/ignored/image') );
				sections.preview.appendChild( skipped.el );
			}

			set.el.appendChild( badges( [
				{ text : Nino.adminUi.format( t('/_admin/transfer/preview/n-new'), n.new ), state : STATE_BADGE.new },
				{ text : Nino.adminUi.format( t('/_admin/transfer/preview/n-changed'), n.changed ), state : STATE_BADGE.changed },
				{ text : Nino.adminUi.format( t('/_admin/transfer/preview/n-same'), n.same ), state : STATE_BADGE.same },
				{ text : Nino.adminUi.format( t('/_admin/transfer/preview/n-refused'), n.refused ), state : STATE_BADGE.refused },
			] ) );

			if( n.new + n.changed > 0 ) {

				set.el.appendChild( Nino.adminUi.notice( t('/_admin/transfer/import/backup'), { href : Nino.admin.router.href( 'backups', [] ), label : t('/_admin/transfer/import/backup-link') } ) );
				// A rule that a type has of its own is asked when the element is saved, not before: the check cannot say it
				set.el.appendChild( Nino.adminUi.hint( t('/_admin/transfer/preview/rules') ) );
			}
			else
				set.el.appendChild( Nino.adminUi.hint( t('/_admin/transfer/preview/nothing') ) );

			const host = el( 'div' );

			set.el.appendChild( host );
			sections.preview.appendChild( set.el );
			table( host, run.items.map( function( item ) { return rowOf( item, false ) } ), true, t('/_admin/transfer/preview/changes') );

			if( onScreen() === true )
				set.legend.focus();
		}

		// --- the import --------------------------------------------------------------------------------------------------------------

		/** The question before the import: the number of elements that are made and the number that are changed, and that nothing takes it back	*/
		function ask() {

			const n = counts();
			const parts = [ Nino.adminUi.format( t('/_admin/transfer/confirm/question'), type.title ) ];

			if( n.new > 0 )
				parts.push( counted( n.new, t('/_admin/transfer/confirm/new-one'), t('/_admin/transfer/confirm/new-many') ) );

			if( n.changed > 0 )
				parts.push( counted( n.changed, t('/_admin/transfer/confirm/changed-one'), t('/_admin/transfer/confirm/changed-many') ) );

			parts.push( t('/_admin/transfer/confirm/tail') );

			Nino.adminUi.confirm( 'destructive', {
				title		: t('/_admin/transfer/confirm/title'),
				message	: parts.join(' '),
				yes			: t('/_admin/transfer/confirm/title'),
				no			: t('/_admin/common/label/cancel'),
				onChoose	: function( ok ) {
					if( ok === true && alive() === true )
						apply();
				},
			} );
		}

		function apply() {

			const items = run.items.filter( function( item ) { return item.row.problem === null && ( item.check.state === 'new' || item.check.state === 'changed' ) } );

			run.phase = 'importing';
			run.cancel = false;
			run.failed = null;
			run.stopped = false;
			hold( true );
			say( Nino.adminUi.format( t('/_admin/transfer/import/progress'), 0, items.length ) );
			drawBar();

			send( 'apply', items, function( item ) { return { line : item.row.line, cells : item.row.cells, was : item.check.was } }, function( response ) {

				response.rows.forEach( function( row ) {

					const item = run.items.find( function( one ) { return one.row.line === row.line } );

					if( item !== undefined )
						item.result = row;
				} );
			}, function( done ) {
				say( Nino.adminUi.format( t('/_admin/transfer/import/progress'), done, items.length ) );
			}, function( outcome ) {

				hold( false );
				run.phase = 'done';
				run.stopped = outcome === 'cancelled';

				if( outcome !== 'done' && outcome !== 'cancelled' )
					run.failed = outcome;

				say( '', run.failed === null ? undefined : { status : run.failed.status, response : run.failed.response, key : '/_admin/transfer/error/import' } );
				drawBar();

				const n = showReport( items );

				// Said wherever the person is: the view may have been left while the run went on
				if( run.failed !== null )
					Nino.adminUi.say( Nino.adminUi.format( t('/_admin/transfer/report/ended-failed'), type.title ), { kind : 'info' } );
				else if( run.stopped === true )
					Nino.adminUi.say( Nino.adminUi.format( t('/_admin/transfer/report/ended-stopped'), type.title, n.created, n.updated ) );
				else
					Nino.adminUi.say( Nino.adminUi.format( t('/_admin/transfer/report/done'), type.title, n.created, n.updated, n.refused ) );

				// The list behind the view has the numbers of before the run
				if( onScreen() === false )
					Nino.admin.transfer.reload();
			} );
		}

		/** The rows that are refused, as the file had them: what the person corrects and imports once more	*/
		function downloadRejected() {

			const rows = run.items.filter( function( item ) { return outcome( item ) === 'refused' } ).map( function( item ) { return item.row.cells } );
			const filename = Nino.adminUi.format( t('/_admin/transfer/report/filename'), type.type );

			download( filename, run.read.columns, rows );
			Nino.adminUi.say( Nino.adminUi.format( t('/_admin/transfer/msg/exported'), filename ) );
		}

		function showReport( sent ) {

			const n = { created : 0, updated : 0, same : 0, changed_since : 0, refused : 0, partial : 0, open : 0 };
			const unsaved = [];

			run.items.forEach( function( item ) {

				const result = outcome( item );

				n[result]++;

				if( [ 'refused', 'changed_since', 'partial' ].indexOf( result ) !== -1 )
					unsaved.push( item );
			} );

			const set = section( t('/_admin/transfer/report/title') );

			sections.report.innerHTML = '';
			sections.preview.innerHTML = '';

			set.el.appendChild( badges( [
				{ text : Nino.adminUi.format( t('/_admin/transfer/report/created'), n.created ), state : 'ok' },
				{ text : Nino.adminUi.format( t('/_admin/transfer/report/updated'), n.updated ), state : 'ok' },
				{ text : Nino.adminUi.format( t('/_admin/transfer/report/same'), n.same ), state : 'muted' },
				{ text : Nino.adminUi.format( t('/_admin/transfer/report/changed-since'), n.changed_since ), state : 'warn' },
				{ text : Nino.adminUi.format( t('/_admin/transfer/report/refused'), n.refused ), state : 'error' },
				{ text : Nino.adminUi.format( t('/_admin/transfer/report/partial'), n.partial ), state : 'warn' },
			] ) );

			if( run.failed !== null )
				set.el.appendChild( Nino.adminUi.notice( Nino.adminUi.format( t('/_admin/transfer/report/interrupted'), run.failed.line ) ) );
			else if( run.stopped === true )
				set.el.appendChild( Nino.adminUi.notice( counted( n.open, t('/_admin/transfer/report/stopped-one'), t('/_admin/transfer/report/stopped-many') ) ) );

			sections.report.appendChild( set.el );

			if( unsaved.length > 0 ) {

				const rows = section( t('/_admin/transfer/report/unsaved') );
				const host = el( 'div' );

				rows.el.appendChild( host );
				sections.report.appendChild( rows.el );
				table( host, unsaved.map( function( item ) { return rowOf( item, true ) } ), false, t('/_admin/transfer/report/reason') );
			}
			else if( run.failed === null && run.stopped === false )
				set.el.appendChild( Nino.adminUi.hint( t('/_admin/transfer/report/clean') ) );

			if( onScreen() === true )
				set.legend.focus();

			return n;
		}

		// --- the view ----------------------------------------------------------------------------------------------------------------

		const leave = function() {

			Nino.admin.router.go( 'transfer', [] );
			Nino.admin.transfer.reload( function() { Nino.adminUi.backTo( 'transfer-list' ) } );
		};

		view.appendChild( Nino.adminUi.contextBar( {
			back	: { to : mount, href : Nino.admin.router.href( 'transfer', [] ), onClick : leave },
			title	: Nino.adminUi.format( t('/_admin/transfer/label/import-of'), type.title ),
		} ) );

		const file = section( t('/_admin/transfer/import/file') );

		picker = Nino.adminUi.fileField( {
			key			: 'file',
			label		: t('/_admin/transfer/import/file-label'),
			help		: t('/_admin/transfer/import/file-help'),
			note		: Nino.adminUi.format( t('/_admin/transfer/import/file-note'), reader.MAX_ROWS ),
			accept	: '.csv,.tsv,.txt',
			maxBytes: 52428800,
			onChange: readFile,
		} );

		file.el.appendChild( picker.el );
		file.el.appendChild( sections.read );
		view.appendChild( file.el );
		view.appendChild( sections.preview );
		view.appendChild( sections.report );
		view.appendChild( sections.bar );

		// The view of a run that is out or done, put back on the screen
		run.attach = function() {

			if( view.parentNode !== mount ) {
				mount.innerHTML = '';
				mount.appendChild( view );
			}

			Nino.adminUi.showLevel( mount );
			Nino.admin.router.set( 'transfer', [ Nino.admin.router.word('import'), type.type ] );
		};

		mount.innerHTML = '';
		mount.appendChild( view );
		drawBar();
		run.attach();
	};

	Nino.admin.transfer = Nino.adminUi.panel( {
		uri		: 'transfer',
		mount	: 'transfer-list',
		action	: 'types',
		show	: 'always',
		render	: function( data, panel ) {

			const mount = panel.mount();
			const table = Nino.adminUi.el( 'div' );

			failure = Nino.adminUi.el( 'div' );
			mount.innerHTML = '';
			mount.appendChild( failure );
			mount.appendChild( table );

			// The standard directory of the workbench: a table, and cards under 40 rem where a table with its columns would scroll sideways
			Nino.adminUi.directory( {
				mount		: table,
				rowKey	: 'type',
				labels	: { search : t('/_admin/transfer/label/search'), empty : t('/_admin/transfer/empty/types'), noMatch : t('/_admin/transfer/empty/nomatch') },
				columns	: [
					{ key : 'title', label : t('/_admin/transfer/label/type'), type : 'string', primary : true },
					{ key : 'count', label : t('/_admin/transfer/label/count'), type : 'integer' },
				],
				actions	: function( row ) {

					const buttons = [];
					const exporting = Nino.adminUi.button( t('/_admin/transfer/label/export'), function() { exportType( row, exporting ) }, { small : true } );

					// The word of the action is the title; the label also names the type, so that equal rows differ for a screen reader
					exporting.setAttribute( 'aria-label', Nino.adminUi.format( t('/_admin/transfer/label/export-of'), row.title ) );
					buttons.push( exporting );

					// An import is offered where the account may add an element or change a field of the type
					if( row.importable === true ) {

						const importing = Nino.adminUi.button( t('/_admin/transfer/label/import'), function() {
							Nino.admin.router.go( 'transfer', [ Nino.admin.router.word('import'), row.type ] );
							openImport( row, data.batch );
						}, { small : true } );

						importing.setAttribute( 'aria-label', Nino.adminUi.format( t('/_admin/transfer/label/import-of'), row.title ) );

						// Only one run at a time: while one is out, the import of another type says why it is not offered
						if( current !== null && current.busy === true && current.dead !== true && current.type.type !== row.type ) {
							importing.disabled = true;
							importing.title = t('/_admin/transfer/import/busy');
						}
						buttons.push( importing );
					}

					return buttons;
				},
			} ).setRows( data.types );

			Nino.admin.transfer.follow();
		},
	} );

	Object.assign( Nino.admin.transfer, {

		/**
		 *	Show what the address names: the import of a type, where the type is there and the account may import into it, else the list
		 *
		 *	@return		void
		 */
		follow : function() {

			const at = Nino.admin.router.current();
			const parts = at.panel === 'transfer' ? at.parts : [];
			const data = Nino.admin.transfer.data;

			if( Nino.admin.router.isWord( parts, 0, 'import' ) === true && data !== null ) {

				const type = data.types.find( function( row ) { return row.type === parts[1] && row.importable === true } );
				const other = current !== null && current.busy === true && current.type.type !== parts[1];

				if( type !== undefined && other === false ) {
					openImport( type, data.batch );
					return;
				}
			}

			Nino.adminUi.showLevel( 'transfer-list', { focus : false } );
			Nino.admin.router.set( 'transfer', [] );
		},
	} );

	// What a test of the script reads
	Nino.admin.transfer.download = download;

} )( window, document );

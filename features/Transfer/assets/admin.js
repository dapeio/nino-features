/**
 *	Nino features
 *	admin.js		The panel of the Transfer feature: the element types in a directory with the number of their
 *							elements and the action "Export", which downloads the elements of one type as a CSV file.
 *							The server answers the head and the text of every cell (see Modules\Transfer\Admin beside
 *							this file); this script writes the file with the workbench's own Nino.admin.exportCsv().
 *							Built from the blocks of the workbench: panel(), directory(), button(), showError(), say().
 */

( function(wn) {

	wn.Nino.admin = wn.Nino.admin || {};

	const t = function( key ) { return Nino.content.getText( key ) };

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
		const link = document.createElement('a');

		link.href = url;
		link.download = filename;
		document.body.appendChild( link );
		link.click();
		link.remove();
		URL.revokeObjectURL( url );
	};

	/**
	 *	Write the file of one type. Nino.admin.exportCsv() writes the head from the keys of the rows and downloads nothing
	 *	for no rows, so a type without elements has its head written here, with the same bytes as the head of a file with
	 *	rows: the byte order mark, each name through csvCell(). That file is the form to fill in for a first load
	 *
	 *	@param		{string}		filename
	 *	@param		{string[]}	columns			The head: 'uri', then the fields
	 *	@param		{string[][]}	rows			One list of strings for each element, in the order of the columns
	 *
	 *	@return		void
	 */
	const download = function( filename, columns, rows ) {

		if( rows.length === 0 ) {
			save( filename, '\uFEFF'+ columns.map( function( name ) { return Nino.admin.csvCell( literal( name ) ) } ).join(',') );
			return;
		}

		Nino.admin.exportCsv( filename, rows.map( function( row ) {

			const line = {};

			columns.forEach( function( name, at ) { line[name] = literal( row[at] ?? '' ) } );

			return line;
		} ) );
	};

	// Where the failure of the last export stands: above the table, in the place the person is looking at
	let failure = null;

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

	Nino.admin.transfer = Nino.adminUi.panel( {
		uri		: 'transfer',
		mount	: 'transfer-list',
		action	: 'types',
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

					const button = Nino.adminUi.button( t('/_admin/transfer/label/export'), function() { exportType( row, button ) }, { small : true } );

					// The word of the action is the title; the label also names the type, so that equal rows differ for a screen reader
					button.setAttribute( 'aria-label', Nino.adminUi.format( t('/_admin/transfer/label/export-of'), row.title ) );

					return [ button ];
				},
			} ).setRows( data.types );
		},
	} );

	// What a test of the script reads
	Nino.admin.transfer.download = download;

} )(window);

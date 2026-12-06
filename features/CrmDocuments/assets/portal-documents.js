/**
 *	Crm - Documents in the portal
 *	portal-documents.js		The script of the documents for the portal, in the bundle /.cache/crm-portal.js. The page works without it: every document is there, the filter is not drawn (it is hidden in the markup), the bank details can be marked and copied by hand.
 *												With it the filter is shown - the pills of the kind and the select of the project - and sorts the rows in place by what they say of themselves (data-kind, data-due, data-project), says how many are shown, and keeps the choice in the address
 *												(art and project, as the page reads them); the button beside the IBAN copies it and says so in a status line, and says it too where the browser does not let it.
 */
( function() {

	'use strict';

	document.querySelectorAll( '[data-crm-documents]' ).forEach( function( box ) {

		const filter = box.querySelector( '.crm-filter' );
		const rows = Array.from( box.querySelectorAll( '.crm-documents__row' ) );
		const count = box.querySelector( '.crm-documents__count' );
		const select = box.querySelector( '[data-filter-project]' );
		const pills = Array.from( box.querySelectorAll( '.crm-filter__pill[data-filter]' ) );

		if( filter === null || count === null || pills.length === 0 )
			return;

		/**
		 *	@return	{string}	The name of the pill that is pressed
		 */
		const current = function() {

			const on = pills.find( function( pill ) { return pill.getAttribute( 'aria-pressed' ) === 'true' } );

			return on === undefined ? 'all' : on.getAttribute( 'data-filter' ) || 'all';
		};

		/**
		 *	Show the rows the pill and the project let through, and say how many
		 */
		const apply = function() {

			const name = current();
			const pill = pills.find( function( one ) { return one.getAttribute( 'data-filter' ) === name } );
			const kinds = pill === undefined ? [] : ( pill.getAttribute( 'data-kinds' ) || '' ).split( ' ' ).filter( function( kind ) { return kind !== '' } );
			const project = select === null ? '' : select.value;
			let shown = 0;

			rows.forEach( function( row ) {

				const fits = ( name === 'all' || ( name === 'due' ? row.hasAttribute( 'data-due' ) : kinds.includes( row.getAttribute( 'data-kind' ) || '' ) ) ) && ( project === '' || row.getAttribute( 'data-project' ) === project );

				row.hidden = fits === false;
				shown += fits === true ? 1 : 0;
			} );

			const one = count.getAttribute( 'data-count-one' );
			const many = count.getAttribute( 'data-count-many' );
			const part = count.getAttribute( 'data-count-shown' );

			if( one !== null && many !== null && part !== null )
				count.textContent = shown === rows.length ? ( rows.length === 1 ? one : many ).replace( '{count}', String( rows.length ) ) : part.replace( '{shown}', String( shown ) ).replace( '{total}', String( rows.length ) );

			// The address keeps the choice, so that a reload and a link say the same
			try {
				const address = new URL( window.location.href );

				[ [ 'art', name === 'all' ? '' : name ], [ 'project', project ] ].forEach( function( pair ) {
					if( pair[1] === '' )
						address.searchParams.delete( pair[0] );
					else
						address.searchParams.set( pair[0], pair[1] );
				} );

				window.history.replaceState( window.history.state, '', address.pathname + address.search + address.hash );
			}
			catch( error ) {
				// An address that cannot be changed is left as it is
			}
		};

		pills.forEach( function( pill ) {
			pill.addEventListener( 'click', function() {
				pills.forEach( function( one ) { one.setAttribute( 'aria-pressed', one === pill ? 'true' : 'false' ) } );
				apply();
			} );
		} );

		if( select !== null )
			select.addEventListener( 'change', apply );

		filter.hidden = false;
		apply();
	} );

	// The IBAN is copied by a button that is there only where a script can make it work
	document.querySelectorAll( '[data-crm-copy]' ).forEach( function( button ) {

		const status = button.parentElement === null ? null : button.parentElement.querySelector( '.crm-pay__copied' );
		let timer = 0;

		if( navigator.clipboard === undefined || typeof navigator.clipboard.writeText !== 'function' )
			return;

		button.hidden = false;
		button.addEventListener( 'click', function() {

			const say = function( word ) {

				if( status === null )
					return;

				status.textContent = word || '';
				window.clearTimeout( timer );
				timer = window.setTimeout( function() { status.textContent = '' }, 4000 );
			};

			navigator.clipboard.writeText( button.getAttribute( 'data-crm-copy' ) || '' ).then( function() {
				say( button.getAttribute( 'data-copied' ) );
			}, function() {
				say( button.getAttribute( 'data-failed' ) );
			} );
		} );
	} );
}() );

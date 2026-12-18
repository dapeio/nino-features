/**
 *	CrmExpenses		The expenses and the income without an invoice on the surface of the CRM, the script of the package crm-expenses. It docks to the places the surface offers and to no other: an entry of the rail, the page Expenses behind it
 *					- the list of a year (#expenses), the form of a new expense (#expense-new) or income (#expense-new-income) and one entry (#expense-<id>) - and the line of the test phase. What is drawn is the answer of the actions of
 *					the package (crm-expenses/list, get, save, delete, restore, duplicate, suggest).
 *
 *					The finances of the owner are shown to an account that has the permission of the CRM and the one of the package, and to no other: the page data of the package say it (allowed). The data are read when the page starts, after
 *					this script has loaded, so that the entry of the rail asks for them each time it is drawn (visible) and the address #expenses is no page for an account that is not allowed - it is the overview.
 *
 *					Under the list stands the card of the income statement of the year (#expenses-euer): the income, the expenses and the surplus of the ledger (crm-expenses/year), the categories and the notes behind a fold, the state of the handover with the button
 *					that records it, and the files of the year for the adviser - the package (a link to /crm/euer/<year>.zip, first, where php has the zip extension and a sentence that it is missing where it has not), the journal (a link to /crm/euer/<year>.csv) and the overview (/crm/euer/<year>.pdf, a link where the package of the PDF is on and a sentence that it is missing where it is not, and that the package has no overview then). The card follows the year of the list and never the division of the rail; it adds nothing up: every figure is one the server gave. A button that records a handover asks first what holds afterwards, and what it records cannot be taken back.
 *
 *					The list of a year has three tabs: the expenses, the income and the cancelled entries. Each tab is a request of its own, so that its sum is the one the server counts and the script adds nothing up; the three answers are
 *					read together, so that a tab says how many entries it holds before it is opened. The list follows the division of the switch of the rail (Nino.crm.division).
 *
 *					The form is a screen of its own. It makes one mark for each new entry (32 hexadecimal digits), so that a save that is sent twice is one entry, and sends the version of the entry it read where it changes one, so
 *					that a second window cannot be overwritten without a word: the answer 409 shows what is stored and the person chooses. The amount is read by the script as the server reads it (money): no floating point number, no
 *					parseFloat, the same cases as the PHP suite (tests/money-cases.json).
 */

( function( wn ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-expenses' );
	const KEY = 'crm-expenses';
	const own = crm.state.own( KEY, { year : 0, tab : 'expense', q : '', page : 1, files : false, since : false } );

	// The addresses: #expenses, #expense-new, #expense-new-income, #expense-<id>
	const NEW = /^expense-new(?:-(income))?$/;
	const ONE = /^expense-([1-9][0-9]{0,9})$/;

	// The tabs of the list and what each asks of the server
	const TABS = [ 'expense', 'income', 'void' ];
	const FILTERS = { expense : { kind : 'expense', state : 'active' }, income : { kind : 'income', state : 'active' }, void : { state : 'void' } };

	// The rules of the entries the page checks before it sends (Entries::read()): the first day, the longest texts, how many categories are called recent
	const FIRST = '2000-01-01';
	const LENGTHS = { party : 120, subject : 200, reference : 60, note : 2000 };
	const RECENT = 5;
	const CURRENCY = '€';
	// How long the button Duplicate of a view that a copy has just opened takes no tap: the answer of a first tap opens the copy under the second finger, whose tap would meet the button of the copy in the same place and make a copy of the copy
	const COPY_QUIET = 1000;
	const MAX = 1000000000;

	// The categories of the expenses in the groups the list of the form has, in the order of the list of the server; a category that no group names stands in the last group
	const GROUPS = [
		[ 'purchase', [ 'goods', 'services', 'staff' ] ],
		[ 'assets', [ 'assets', 'depreciation', 'low-value' ] ],
		[ 'premises', [ 'rent', 'premises', 'home-office' ] ],
		[ 'office', [ 'telecom', 'travel', 'meals-allowance', 'training', 'advice' ] ],
		[ 'running', [ 'leasing', 'repairs', 'insurance', 'it', 'supplies', 'shipping', 'advertising' ] ],
		[ 'charges', [ 'interest', 'vat-paid', 'gifts', 'hospitality' ] ],
		[ 'vehicle', [ 'vehicle', 'transport', 'mileage' ] ],
		[ 'more', [ 'other' ] ],
	];

	// The list that is open, for a change of the division of the rail: it is read anew
	const shown = { inner : null };

	// What this page has learned since the data of the page were made: the years of the entries it saved and the categories it used last
	// Whether a copy was made a moment ago: the view that it opened takes no tap on Duplicate (COPY_QUIET)
	const copied = { quiet : false };

	const learned = { years : [], recent : { expense : null, income : null } };

	// The figures of the year the list shows (crm-expenses/year): the answer, null where it was not got, and the year it is of
	const figures = { year : 0, data : null };

	// --- the money: the reading of the server, in the browser --------------------------------------------------------

	/**
	 *	A dividend by a divisor, rounded half away from zero
	 *
	 *	@param		{bigint}	dividend
	 *	@param		{bigint}	divisor
	 *
	 *	@return		{number}
	 */
	const divide = function( dividend, divisor ) {

		const magnitude = dividend < 0n ? -dividend : dividend;
		const quotient = ( magnitude + divisor / 2n ) / divisor;

		return Number( dividend < 0n ? -quotient : quotient );
	};

	/**
	 *	A number with up to `decimals` decimals as a whole number of its smallest part: the forms of Money::parseNumber()
	 *
	 *	@param		{string}	text
	 *	@param		{number}	decimals
	 *
	 *	@return		{bigint|null}
	 */
	const parseNumber = function( text, decimals ) {

		// 1.000 is a thousand where it is German and one where it is English: a number of one to three digits, a dot and three more is neither
		if( /^-?\d{1,3}\.\d{3}$/.test( text ) === true )
			return null;

		const german = new RegExp( '^(-?)(\\d{1,3}(?:\\.\\d{3})+),(\\d{1,'+ decimals+ '})$' );
		const plain = new RegExp( '^(-?)(\\d{1,15})(?:[.,](\\d{1,'+ decimals+ '}))?$' );
		let found = german.exec( text );

		if( found !== null )
			found[2] = found[2].replace( /\./g, '' );
		else {
			found = plain.exec( text );

			if( found === null )
				return null;
		}

		const value = BigInt( found[2]+ ( found[3] ?? '' ).padEnd( decimals, '0' ) );

		return found[1] === '-' ? -value : value;
	};

	/**
	 *	What PHP trim() takes off both ends - a space, a tab, a line feed, a carriage return, a NUL and a vertical tab, and no other character: the server is the measure of what is blank, so that a field the server would
	 *	refuse is red here, and one it takes is taken
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{string}
	 */
	const phpTrim = function( text ) {
		return String( text ).replace( /^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '' );
	};

	/**
	 *	@return		{string}									The decimal sign of the language of the page
	 */
	const sign = function() {
		return kit.format.locale() === 'de_DE' ? ',' : '.';
	};

	const money = {

		/**
		 *	@param		{string}	text					1.234,56 and 1234,56 and 1234.56 and -12,5, as Money::parse() reads them
		 *
		 *	@return		{number|null}						Cents; null for any other text and for one past the highest amount
		 */
		parse : function( text ) {

			const value = parseNumber( text, 2 );

			return value === null || value > BigInt( MAX ) || value < -BigInt( MAX ) ? null : Number( value );
		},

		/**
		 *	What a person typed in the field of the amount, read as the server reads it: the text without what PHP trim() takes off, then the amount
		 *
		 *	@param		{string}	text
		 *
		 *	@return		{number|null}
		 */
		typed : function( text ) { return money.parse( phpTrim( text ) ) },

		/**
		 *	The part of an amount that counts: amount x percent / 100 in whole numbers, half away from zero - also for a refund
		 *
		 *	@param		{number}	amount					Cents
		 *	@param		{number}	percent					0 to 100
		 *
		 *	@return		{number}									Cents
		 */
		share : function( amount, percent ) { return divide( BigInt( amount ) * BigInt( percent ), 100n ) },

		/**
		 *	@param		{number}	cents
		 *	@param		{string}	[currency]
		 *
		 *	@return		{string}									The amount as the language of the page writes it, with the currency
		 */
		show : function( cents, currency ) { return kit.format.money( cents, currency ?? CURRENCY ) },

		/**
		 *	An amount as it stands in a field: no sign for the groups, the decimal sign of the language of the page - what the server reads back as the same amount
		 *
		 *	@param		{number}	cents
		 *
		 *	@return		{string}
		 */
		field : function( cents ) {

			const magnitude = Math.abs( cents );

			return ( cents < 0 ? '-' : '' )+ Math.floor( magnitude / 100 )+ sign()+ String( magnitude % 100 ).padStart( 2, '0' );
		},
	};

	// --- what the page data say ----------------------------------------------------------------------------------------

	/**
	 *	@return		{Object|null}							The page data of the package; null before the page has started
	 */
	const part = function() {

		const data = kit.data( KEY );

		return data !== null && typeof data === 'object' ? data : null;
	};

	/**
	 *	@return		{boolean}									Whether the account holds both permissions: the page data of the package say it
	 */
	const allowed = function() {

		const data = part();

		return data !== null && data.allowed === true;
	};

	/**
	 *	@return		{Array}										The categories as the server lists them (key, kind, share, counts)
	 */
	const categories = function() {

		const data = part();

		return data !== null && Array.isArray( data.categories ) === true ? data.categories : [];
	};

	/**
	 *	@param		{string}	key
	 *
	 *	@return		{Object|null}
	 */
	const categoryOf = function( key ) {
		return categories().find( function( one ) { return one.key === key } ) ?? null;
	};

	/**
	 *	@param		{string}	key
	 *
	 *	@return		{string}									The title of the category in the language of the page
	 */
	const titleOf = function( key ) {
		return kit.has( 'cat.'+ key ) === true ? kit.t( 'cat.'+ key ) : key;
	};

	/**
	 *	@return		{string}									The day of the server, Y-m-d
	 */
	const serverDay = function() {

		const data = part();

		return data !== null && typeof data.today === 'string' && /^\d{4}-\d{2}-\d{2}$/.test( data.today ) === true ? data.today : kit.today( new Date() );
	};

	/**
	 *	@param		{string}	day							Y-m-d
	 *	@param		{number}	days
	 *
	 *	@return		{string}									The day that is the given number of days after it
	 */
	const after = function( day, days ) {
		return new Date( Date.UTC( Number( day.slice( 0, 4 ) ), Number( day.slice( 5, 7 ) ) - 1, Number( day.slice( 8, 10 ) ) + days ) ).toISOString().slice( 0, 10 );
	};

	/**
	 *	@return		{number[]}								The years the list offers, the newest first: the years of the entries, this year and the one that is open
	 */
	const years = function() {

		const data = part();
		const list = [ Number( serverDay().slice( 0, 4 ) ), own.year ].concat( learned.years, data !== null && Array.isArray( data.years ) === true ? data.years : [] );

		return list.filter( function( year, at ) { return Number.isInteger( year ) === true && year > 0 && list.indexOf( year ) === at } ).sort( function( a, b ) { return b - a } );
	};

	/**
	 *	@param		{string}	kind
	 *
	 *	@return		{string[]}								The categories used last for the kind, the one used last first
	 */
	const recent = function( kind ) {

		if( learned.recent[kind] !== null )
			return learned.recent[kind];

		const data = part();

		return data !== null && data.recent !== null && typeof data.recent === 'object' && Array.isArray( data.recent[kind] ) === true ? data.recent[kind] : [];
	};

	/**
	 *	The mark of a new entry: 32 hexadecimal digits that a save is known by. A browser that has no source of random numbers makes it from the one it has - the mark is no secret, it only tells two saves of one form
	 *	from two forms
	 *
	 *	@return		{string}
	 */
	const newMark = function() {

		const bytes = new Uint8Array( 16 );

		if( wn.crypto !== undefined && wn.crypto !== null && typeof wn.crypto.getRandomValues === 'function' )
			wn.crypto.getRandomValues( bytes );
		else
			bytes.forEach( function( ignored, at ) { bytes[at] = Math.floor( Math.random() * 256 ) } );

		return Array.from( bytes ).map( function( byte ) { return ( byte < 16 ? '0' : '' )+ byte.toString( 16 ) } ).join( '' );
	};

	/**
	 *	@param		{string}	kind
	 *
	 *	@return		{string}									The address of the form of a new entry of the kind
	 */
	const newHash = function( kind ) {
		return kind === 'income' ? '#expense-new-income' : '#expense-new';
	};

	/**
	 *	What the page remembers of an entry that was saved: its year is one of the years of the list and its category the one used last
	 *
	 *	@param		{Object}	entry						As the server has it
	 *
	 *	@return		{void}
	 */
	const learn = function( entry ) {

		if( learned.years.includes( entry.year ) === false )
			learned.years.push( entry.year );

		learned.recent[entry.kind] = [ entry.category ].concat( recent( entry.kind ).filter( function( key ) { return key !== entry.category } ) ).slice( 0, RECENT );
	};

	/**
	 *	Go to the list of the year of an entry, on the tab of its kind
	 *
	 *	@param		{Object}	entry
	 *
	 *	@return		{void}
	 */
	const toList = function( entry ) {

		own.year = entry.year;
		own.tab = entry.kind;
		own.page = 1;
		wn.location.hash = '#expenses';
	};

	// --- the divisions ---------------------------------------------------------------------------------------------------

	/**
	 *	@param		{string}	key							'' for none
	 *
	 *	@return		{string}									The title of the division, the word for none, the word that says it is unknown for a key no division has
	 */
	const divisionWord = function( key ) {

		if( key === '' )
			return kit.t( 'division.none' );

		const found = crm.division.list().find( function( one ) { return one.key === key } );

		return found === undefined ? kit.t( 'division.unknown', key ) : found.title;
	};

	// --- the list ------------------------------------------------------------------------------------------------------

	let sequence = 0;
	let waiting = 0;

	/**
	 *	What a list is asked for: the year, the tab, the search and the division of the rail
	 *
	 *	@param		{string}	tab
	 *
	 *	@return		{Object}
	 */
	const asked = function( tab ) {

		const data = Object.assign( { year : own.year }, FILTERS[tab] );
		const division = crm.division.get();

		if( own.q.trim() !== '' )
			data.q = own.q.trim();

		if( division !== null )
			data.division = division;

		// The entries that expect a file and have none
		if( own.files === true )
			data.files = 'none';

		// The entries that stand as new, changed or cancelled against the latest handover of the year
		if( own.since === true )
			data.since = 'any';

		return data;
	};

	/**
	 *	Read the three tabs of the year: the answers, or the first that failed
	 *
	 *	@param		{Object}	inner
	 *
	 *	@return		{Promise}									{ answers } for the answers; { failed } for the first that is none; { stale } for a reading another one has overtaken
	 */
	const read = function( inner ) {

		const mine = ++sequence;

		return Promise.all( TABS.map( function( tab ) { return inner.api( 'crm-expenses/list', asked( tab ) ) } ) ).then( function( answers ) {

			if( mine !== sequence )
				return { stale : true };

			const bad = answers.find( function( answer ) { return answer.ok !== true } );

			return bad === undefined ? { answers : { expense : answers[0].body, income : answers[1].body, void : answers[2].body } } : { failed : bad };
		} );
	};

	/**
	 *	@param		{Object}	inner
	 *
	 *	@return		{void}
	 */
	const list = function( inner ) {

		if( own.year === 0 )
			own.year = Number( serverDay().slice( 0, 4 ) );

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		// The figures of the year are asked with the list: the card under it is drawn from them, and a year that cannot be read leaves the list as it is
		Promise.all( [ read( inner ), inner.api( 'crm-expenses/year', { year : own.year } ) ] ).then( function( both ) {

			const result = both[0];

			if( inner.alive() !== true || result.stale === true )
				return;

			if( result.failed !== undefined ) {
				inner.loadFailed( result.failed, 'error.load', function() { inner.route() } );
				return;
			}

			figures.year = own.year;
			figures.data = both[1].ok === true && both[1].body !== null && typeof both[1].body === 'object' ? both[1].body : null;

			shown.inner = inner;
			drawList( inner, result.answers );
		} );
	};

	/**
	 *	The mark of an entry that has files: a paperclip that a reader of the screen hears as the words (Lucide, the notice of the licence is in the kernel's THIRD-PARTY-NOTICES.md)
	 *
	 *	@param		{number}	count
	 *
	 *	@return		{Object}
	 */
	const clipMark = function( count ) {

		const space = 'http://www.w3.org/2000/svg';
		const svg = wn.document.createElementNS( space, 'svg' );
		const path = wn.document.createElementNS( space, 'path' );
		const label = kit.t( count === 1 ? 'exp.has-file' : 'exp.has-files', count );

		[ [ 'width', '14' ], [ 'height', '14' ], [ 'viewBox', '0 0 24 24' ], [ 'fill', 'none' ], [ 'stroke', 'currentColor' ], [ 'stroke-width', '2' ], [ 'stroke-linecap', 'round' ], [ 'stroke-linejoin', 'round' ], [ 'aria-hidden', 'true' ], [ 'focusable', 'false' ] ].forEach( function( pair ) { svg.setAttribute( pair[0], pair[1] ) } );
		path.setAttribute( 'd', 'm21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48' );
		svg.appendChild( path );

		return kit.el( 'span', { class : 'clip', role : 'img', title : label, 'aria-label' : label }, svg );
	};

	/**
	 *	@param		{Object}	row							As crm-expenses/list has it
	 *	@param		{string}	text
	 *
	 *	@return		{Object}									The link to the entry
	 */
	const linkTo = function( row, text ) {
		return kit.link( '#expense-'+ row.id, text );
	};

	/**
	 *	The mark of an entry that stands as new, changed or cancelled against the latest handover of its year
	 *
	 *	@param		{string}	since						As crm-expenses/list has it: '', new, changed or voided
	 *
	 *	@return		{Object|null}							null for an entry as it was handed over
	 */
	const sinceMark = function( since ) {

		if( typeof since !== 'string' || ( since !== 'new' && since !== 'changed' && since !== 'voided' ) )
			return null;

		return kit.el( 'span', { class : 'badge b-warn since', title : kit.t( 'exp.since-'+ since+ '-title' ), 'aria-label' : kit.t( 'exp.since-'+ since+ '-title' ), text : kit.t( 'exp.since-'+ since ) } );
	};

	// --- the income statement of the year ----------------------------------------------------------------------------------

	/**
	 *	A table of the card: the categories of one side with what each counts for, and the sum
	 *
	 *	@param		{string}	title
	 *	@param		{Object[]}	lines						[ { title, count, amount, counted } ]
	 *	@param		{Object}	total						{ count, amount, counted }
	 *	@param		{string}	id
	 *
	 *	@return		{Object}
	 */
	const euerTable = function( title, lines, total, id ) {

		const heading = function( word, right ) { return kit.el( 'th', { scope : 'col', class : right === true ? 'r' : null, text : kit.t( word ) } ) };

		return kit.el( 'div', { class : 'wrap-x' }, kit.el( 'table', { class : 'tbl euer', id : id, 'aria-label' : title },
			kit.el( 'thead', {}, kit.el( 'tr', {}, heading( 'exp.col-category' ), heading( 'exp.euer-col-count', true ), heading( 'exp.euer-col-counted', true ) ) ),
			kit.el( 'tbody', {}, lines.length === 0 ? kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : '3', class : 'muted', text : kit.t( 'exp.euer-none' ) } ) ) : lines.map( function( line ) {
				return kit.el( 'tr', {}, kit.el( 'td', { class : 'wrap', text : line.title } ), kit.el( 'td', { class : 'r num', text : String( line.count ) } ), kit.el( 'td', { class : 'r num', text : money.show( line.counted ) } ) );
			} ) ),
			kit.el( 'tfoot', {}, kit.el( 'tr', {}, kit.el( 'td', { class : 'wrap', text : kit.t( 'exp.euer-total' ) } ), kit.el( 'td', { class : 'r num', text : String( total.count ) } ), kit.el( 'td', { class : 'r num', text : money.show( total.counted ) } ) ) ) ) );
	};

	/**
	 *	The numbers of entries as a line: the numbers of the notes the ledger names, one after the other
	 *
	 *	@param		{Object[]}	list						Each with number
	 *
	 *	@return		{string}
	 */
	const numbersOf = function( list ) {
		return list.map( function( one ) { return one.number } ).join( ', ' );
	};

	/**
	 *	The notes of the card: what the figures leave out or count in another way than a reader would think
	 *
	 *	@param		{Object}	data						The answer of crm-expenses/year
	 *
	 *	@return		{string[]}
	 */
	const euerNotes = function( data ) {

		const notes = [];

		if( data.invoices === null )
			notes.push( kit.t( 'exp.euer-no-invoices' ) );

		if( data.missing.length > 0 )
			notes.push( kit.t( 'exp.euer-missing', data.missing.length, numbersOf( data.missing ) ) );

		if( data.foreign.count > 0 )
			notes.push( kit.t( 'exp.euer-foreign', data.foreign.count, money.show( data.foreign.sum ) ) );

		if( data.assets.list.length > 0 )
			notes.push( kit.t( 'exp.euer-assets', data.assets.list.length, money.show( data.assets.sum ) ) );

		if( data.shifted.length > 0 )
			notes.push( kit.t( 'exp.euer-shifted', data.shifted.length, numbersOf( data.shifted ) ) );

		if( Array.isArray( data.credits ) === true && data.credits.length > 0 )
			notes.push( kit.t( 'exp.euer-credits', data.credits.length ) );

		if( data.handover !== null && ( data.since.new > 0 || data.since.changed > 0 || data.since.voided > 0 ) )
			notes.push( kit.t( 'exp.euer-since', data.since.new, data.since.changed, data.since.voided ) );

		return notes;
	};

	/**
	 *	Record the handover of the year after the question that says what holds afterwards: the entries of the year are not deleted any more, their tax year stays, and it cannot be taken back
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	button
	 *
	 *	@return		{void}
	 */
	const handOver = function( inner, button ) {

		const year = own.year;

		kit.ask( { title : kit.t( 'exp.handover-title', year ), text : kit.t( 'exp.handover-text' ), yes : kit.t( 'exp.handover' ), danger : true } ).then( function( yes ) {

			if( yes !== true )
				return;

			button.disabled = true;

			inner.api( 'crm-expenses/handover', { year : year } ).then( function( answer ) {

				if( answer.ok !== true ) {
					button.disabled = false;
					kit.failed( answer, 'exp.error-handover' );
					return;
				}

				kit.toast( kit.t( 'exp.handed', year ) );

				if( inner.alive() === true )
					inner.route();
			} );
		} );
	};

	/**
	 *	The card of the income statement of the year under the list
	 *
	 *	@param		{Object}	inner
	 *
	 *	@return		{Object}
	 */
	const euerCard = function( inner ) {

		const data = figures.data;
		const box = kit.el( 'div', { class : 'card pad', id : 'expenses-euer' }, kit.el( 'h3', { text : kit.t( 'exp.euer-title', own.year ) } ) );

		if( data === null ) {
			box.appendChild( kit.el( 'p', { class : 'state-note', id : 'expenses-euer-failed', text : kit.t( 'exp.euer-failed', own.year ) } ) );
			return box;
		}

		const tile = function( label, value, hint ) {
			return kit.el( 'div', { class : 'card tile' }, kit.el( 'div', { class : 'l', text : label } ), kit.el( 'div', { class : 'v', text : value } ), kit.el( 'div', { class : 'h', text : hint } ) );
		};
		const lines = function( side ) {
			return Object.keys( data[side].categories ).map( function( key ) { return Object.assign( { title : titleOf( key ) }, data[side].categories[key] ) } );
		};
		const income = lines( 'income' );

		if( data.income.invoices !== null )
			income.unshift( { title : kit.t( 'exp.euer-invoices' ), count : data.income.invoices.count, amount : data.income.invoices.amount, counted : data.income.invoices.amount } );

		const expenses = lines( 'expenses' );
		const shared = income.concat( expenses ).some( function( line ) { return line.amount !== line.counted } );
		const handover = data.handover;
		const open = data.count > 0 || ( data.income.invoices !== null && data.income.invoices.count > 0 );
		const thisYear = Number( serverDay().slice( 0, 4 ) );
		const notes = euerNotes( data );

		// A year that is not the one of the clock yet has no handover to make, and a year with nothing in it has nothing to hand over
		const button = open === true && own.year <= thisYear ? kit.el( 'button', { type : 'button', class : 'btn', id : 'expenses-handover', text : kit.t( 'exp.handover' ) } ) : null;

		if( button !== null )
			button.addEventListener( 'click', function() { handOver( inner, button ) } );

		// The income statement counts every division, whatever the list above is narrowed to
		if( crm.division.get() !== null )
			box.appendChild( kit.el( 'p', { class : 'state-note', id : 'expenses-euer-division', text : kit.t( 'exp.euer-division' ) } ) );

		box.appendChild( kit.el( 'div', { class : 'tiles' },
			tile( kit.t( 'exp.euer-income' ), money.show( data.income.total.counted ), data.income.invoices === null ? '' : kit.t( 'exp.euer-income-invoices', data.income.invoices.count ) ),
			tile( kit.t( 'exp.euer-expenses' ), money.show( data.expenses.total.counted ), kit.t( 'exp.euer-expenses-count', data.expenses.total.count ) ),
			tile( kit.t( 'exp.euer-result' ), money.show( data.result ), kit.t( 'exp.euer-result-hint' ) ) ) );

		box.appendChild( kit.el( 'details', { class : 'fold', id : 'expenses-euer-more' }, kit.el( 'summary', { text : kit.t( 'exp.euer-more' ) } ),
			kit.el( 'h4', { text : kit.t( 'exp.euer-income' ) } ), euerTable( kit.t( 'exp.euer-income' ), income, data.income.total, 'expenses-euer-income' ),
			kit.el( 'h4', { text : kit.t( 'exp.euer-expenses' ) } ), euerTable( kit.t( 'exp.euer-expenses' ), expenses, data.expenses.total, 'expenses-euer-expenses' ),
			shared === true ? kit.el( 'p', { class : 'state-note', text : kit.t( 'exp.note-share' ) } ) : null,
			kit.el( 'h4', { text : kit.t( 'exp.euer-notes' ) } ),
			notes.length === 0 ? kit.el( 'p', { class : 'state-note', id : 'expenses-euer-notes', text : kit.t( 'exp.euer-notes-none' ) } ) : kit.el( 'ul', { class : 'euer-notes', id : 'expenses-euer-notes' }, notes.map( function( note ) { return kit.el( 'li', { text : note } ) } ) ),
			kit.el( 'h4', { text : kit.t( 'exp.euer-handover' ) } ),
			kit.el( 'p', { id : 'expenses-euer-handover', text : handover === null ? kit.t( 'exp.euer-handover-none' ) : kit.t( 'exp.euer-handover-done', kit.stamp( handover.at ), handover.by, handover.entries, money.show( handover.income ), money.show( handover.expenses ) ) } ),
			kit.el( 'p', { class : 'state-note', text : kit.t( 'exp.euer-disclaimer' ) } ) ) );

		// The files of the year are links to the route that hands them out: the browser saves them, and the page stays where it is
		const files = open === true ? [
			part().zip === true ? kit.el( 'a', { class : 'btn', id : 'expenses-zip', href : channel().base+ EUER+ own.year+ '.zip', text : kit.t( 'exp.out-zip' ) } ) : null,
			kit.el( 'a', { class : 'btn', id : 'expenses-journal', href : channel().base+ EUER+ own.year+ '.csv', text : kit.t( 'exp.out-csv' ) } ),
			part().pdf === true ? kit.el( 'a', { class : 'btn', id : 'expenses-overview', href : channel().base+ EUER+ own.year+ '.pdf', text : kit.t( 'exp.out-pdf' ) } ) : null
		] : [];

		if( button !== null || files.length > 0 )
			box.appendChild( kit.el( 'div', { class : 'actions' }, files, button ) );

		if( open === true && part().zip !== true )
			box.appendChild( kit.el( 'p', { class : 'state-note', id : 'expenses-zip-off', text : kit.t( 'exp.out-zip-off' ) } ) );

		if( open === true && part().pdf !== true )
			box.appendChild( kit.el( 'p', { class : 'state-note', id : 'expenses-overview-off', text : kit.t( part().zip === true ? 'exp.out-pdf-off-zip' : 'exp.out-pdf-off' ) } ) );

		return box;
	};

	/**
	 *	@param		{Object}	row
	 *	@param		{string}	tab
	 *
	 *	@return		{Object}									The row of the table
	 */
	const drawRow = function( row, tab ) {

		const category = categoryOf( row.category );
		const share = category !== null && category.share < 100 ? kit.el( 'span', { class : 'part', text : kit.t( 'exp.part', row.share ) } ) : null;

		return kit.el( 'tr', { class : row.state === 'void' ? 'cancelled' : null, dataset : { id : row.id }, on : { click : function() { wn.location.hash = '#expense-'+ row.id } } },
			kit.el( 'td', { class : 'num' }, kit.dmy( row.paid_on ) ),
			kit.el( 'td', { class : 'wrap' }, row.party === '' ? '' : linkTo( row, row.party ) ),
			kit.el( 'td', { class : 'wrap' }, row.party === '' ? linkTo( row, row.subject ) : row.subject ),
			kit.el( 'td', { class : 'wrap' }, tab === 'void' ? kit.t( 'exp.kind-'+ row.kind )+ ' · ' : '', titleOf( row.category ) ),
			kit.el( 'td', { class : 'r num' }, kit.el( 'span', { class : 'amt', text : money.show( row.amount ) } ), share, kit.el( 'span', { class : 'no' }, row.number, row.files > 0 ? clipMark( row.files ) : null, sinceMark( row.since ) ) ) );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Object}	answers					tab => the body of crm-expenses/list
	 *
	 *	@return		{void}
	 */
	const drawList = function( inner, answers ) {

		const tab = TABS.includes( own.tab ) === true ? own.tab : 'expense';
		const body = answers[tab];
		const pages = Math.max( 1, Math.ceil( body.rows.length / kit.PAGE_SIZE ) );
		const redraw = function( typing ) { inner.keepSearch( function() { drawList( inner, answers ) }, typing ) };
		const division = crm.division.get();
		let timer = 0;

		if( own.page > pages )
			own.page = pages;

		const rows = body.rows.slice( ( own.page - 1 ) * kit.PAGE_SIZE, own.page * kit.PAGE_SIZE );
		const what = tab === 'income' ? 'income' : 'expense';
		const heading = function( word, right ) { return kit.el( 'th', { scope : 'col', class : right === true ? 'r' : null, text : kit.t( word ) } ) };
		const empty = kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : '5', class : 'muted', text : own.q.trim() !== '' ? kit.t( 'exp.none' ) : kit.t( own.since === true ? ( figures.data !== null && figures.data.handover === null ? 'exp.empty-since-none' : 'exp.empty-since' ) : ( own.files === true ? 'exp.empty-nofile' : 'exp.empty-'+ tab ), own.year ) } ) );

		inner.reveal();

		const tabs = kit.el( 'div', { class : 'tabs top', role : 'tablist', id : 'expenses-tabs' }, TABS.map( function( one ) {
			return kit.el( 'button', { type : 'button', role : 'tab', 'aria-selected' : one === tab ? 'true' : 'false', class : one === tab ? 'on' : '', dataset : { tab : one }, on : { click : function() {
				own.tab = one;
				own.page = 1;
				redraw( false );
			} } }, kit.t( 'exp.tab-'+ one ), kit.el( 'span', { class : 'n', text : String( answers[one].sums.count ) } ) );
		} ) );

		const year = kit.el( 'select', { id : 'year', 'aria-label' : kit.t( 'exp.year' ), value : String( own.year ), on : { change : function( event ) {
			own.year = Number( event.target.value );
			own.page = 1;
			inner.route();
		} } }, years().map( function( one ) { return kit.el( 'option', { value : String( one ), text : String( one ) } ) } ) );

		inner.main.appendChild( inner.head( kit.t( 'exp.title' ), kit.el( 'span', { class : 'sub', text : kit.t( body.sums.count === 1 ? 'exp.count-one' : 'exp.count', body.sums.count, own.year ) } ), kit.el( 'span', { class : 'grow' } ),
			inner.search( kit.t( 'exp.search' ), own.q, { input : function( event ) {

				own.q = event.target.value;
				own.page = 1;
				wn.clearTimeout( timer );
				timer = wn.setTimeout( function() {

					const wait = ++waiting;

					read( inner ).then( function( result ) {

						if( wait !== waiting || inner.alive() !== true || result.stale === true )
							return;

						if( result.failed !== undefined ) {
							kit.failed( result.failed, 'error.load' );
							return;
						}

						inner.keepSearch( function() { drawList( inner, result.answers ) }, true );
					} );
				}, 250 );
			} } ),
			kit.link( newHash( what ), kit.t( 'exp.new-'+ what ), { class : 'btn primary', id : 'expense-new' } ) ) );
		// The entries that expect a file and have none: the filter is the server's, and the button says whether it is on
		const nofile = kit.el( 'button', { type : 'button', class : 'btn sm chip', id : 'expenses-nofile', 'aria-pressed' : own.files === true ? 'true' : 'false', text : kit.t( 'exp.filter-nofile' ), on : { click : function() {
			own.files = own.files !== true;
			own.page = 1;
			inner.route();
		} } } );

		// The entries that stand as new, changed or cancelled since the latest handover of the year: the filter is the server's as well
		const since = kit.el( 'button', { type : 'button', class : 'btn sm chip', id : 'expenses-since', 'aria-pressed' : own.since === true ? 'true' : 'false', text : kit.t( 'exp.filter-since' ), on : { click : function() {
			own.since = own.since !== true;
			own.page = 1;
			inner.route();
		} } } );

		inner.main.appendChild( kit.el( 'div', { class : 'toolbar' }, tabs, year, nofile, since ) );

		// What the list is narrowed to is said: a list that is short for no reason a person can see is a list that is wrong
		if( division !== null )
			inner.main.appendChild( kit.el( 'p', { class : 'state-note', id : 'expenses-division', text : kit.t( division === '' ? 'exp.division-none' : 'exp.division-some' ) } ) );

		const table = kit.el( 'table', { class : 'tbl', id : 'expenses-list' },
			kit.el( 'thead', {}, kit.el( 'tr', {}, heading( 'exp.col-paid' ), heading( tab === 'void' ? 'exp.col-party-both' : 'exp.col-party-'+ tab ), heading( 'exp.col-subject' ), heading( 'exp.col-category' ), heading( 'exp.col-amount', true ) ) ),
			kit.el( 'tbody', {}, rows.length === 0 ? empty : rows.map( function( row ) { return drawRow( row, tab ) } ) ),
			// A cancelled entry counts for nothing: its tab has no sum
			tab === 'void' || body.rows.length === 0 ? null : kit.el( 'tfoot', {}, kit.el( 'tr', {}, kit.el( 'td', { colspan : '4', text : kit.t( 'exp.sum-'+ tab ) } ), kit.el( 'td', { class : 'r num', id : 'sum', text : money.show( tab === 'income' ? body.sums.income : body.sums.expenses ) } ) ) ) );

		kit.append( inner.main, [ kit.cardList( kit.el( 'div', { class : 'card wrap-x' }, table ), 'expenses', [ 'paid', 'party', 'subject', 'category', 'amount' ] ), kit.pagerOf( own, pages, redraw ) ] );

		// What the sum leaves out is said under the list, where a row of the list is one of it
		const counted = body.rows.map( function( row ) { return categoryOf( row.category ) } ).filter( function( one ) { return one !== null } );
		const notes = [];

		if( tab === 'void' )
			notes.push( kit.t( 'exp.note-void' ) );
		else {
			if( counted.some( function( one ) { return one.counts === false } ) === true )
				notes.push( kit.t( 'exp.note-assets' ) );

			if( counted.some( function( one ) { return one.counts === true && one.share < 100 } ) === true )
				notes.push( kit.t( 'exp.note-share' ) );
		}

		if( notes.length > 0 )
			inner.main.appendChild( kit.el( 'p', { class : 'state-note', id : 'expenses-notes', text : notes.join( ' ' ) } ) );

		// The card of the year follows the year of the list: the figures that were read with it
		if( figures.year === own.year )
			inner.main.appendChild( euerCard( inner ) );

		const on = tabs.querySelector( 'button.on' );

		if( on !== null && typeof on.scrollIntoView === 'function' )
			on.scrollIntoView( { block : 'nearest', inline : 'nearest' } );
	};

	// A change of the division of the rail reads the list that is open anew: the filter is the server's
	crm.division.listen( function() {
		if( shown.inner !== null && shown.inner.alive() === true )
			kit.route();
	} );

	// --- the attachments ----------------------------------------------------------------------------------------------------

	// The files an entry takes: a photograph, a PDF and an XML invoice. No capture: a phone then offers its camera, its library and its files
	const ACCEPT = 'image/jpeg,image/png,application/pdf,text/xml,application/xml,.xml';
	const ROUTE = '/crm/receipt/';
	// The route that hands out the journal (<year>.csv), the overview (<year>.pdf) and the package (<year>.zip) of a tax year
	const EUER = '/crm/euer/';
	const RELOAD_KEY = 'crm-expenses-csrf-reload';
	const FIVE = 5;

	// What the rules of the files say to do with a file (crm-expenses-files.js, which the page loads before this script)
	const rules = crm['crm-expenses'];

	// The files of a new entry that did not all arrive: the entry stands, and the screen of the entry that is opened next takes what is left
	const carried = { id : 0, items : [] };

	/**
	 *	@return		{Object}									bytes (the most the page sends of one file; 0 where the server told none) and max (how many files an entry takes), as the page data of the package say
	 */
	const receipts = function() {

		const data = part();
		const held = data !== null && data.receipts !== null && typeof data.receipts === 'object' ? data.receipts : {};

		return { bytes : Number.isInteger( held.bytes ) === true && held.bytes > 0 ? held.bytes : 0, max : Number.isInteger( held.max ) === true && held.max > 0 ? held.max : FIVE };
	};

	/**
	 *	@param		{number}	bytes
	 *
	 *	@return		{string}									Megabytes with one decimal, rounded down, so that a limit is never named larger than it is; the decimal sign of the language of the page
	 */
	const megabytes = function( bytes ) {
		return String( Math.floor( bytes / 104857.6 ) / 10 ).replace( '.', sign() );
	};

	/**
	 *	@param		{number}	bytes
	 *
	 *	@return		{string}									The size of a file as a person reads it: kilobytes below a megabyte
	 */
	const sizeText = function( bytes ) {

		const mb = bytes / 1048576;

		return mb >= 1 ? kit.t( 'exp.size-mb', String( Math.round( mb * 10 ) / 10 ).replace( '.', sign() ) ) : kit.t( 'exp.size-kb', String( Math.max( 1, Math.round( bytes / 1024 ) ) ) );
	};

	/**
	 *	@param		{string}	type						The kind the server found in the bytes of a stored file: pdf, jpg, png or xml
	 *
	 *	@return		{string}									pdf, image or xml
	 */
	const kindWord = function( type ) {
		return type === 'pdf' ? 'pdf' : ( type === 'jpg' || type === 'png' ? 'image' : 'xml' );
	};

	/**
	 *	What the server put in the data block of the page: the address the site is served from and the token of the session
	 *
	 *	@return		{Object}									base and csrf; empty texts where the block cannot be read
	 */
	const channel = function() {

		try {
			const data = JSON.parse( wn.document.getElementById( 'crm-data' ).textContent );

			return { base : typeof data.base === 'string' ? data.base : '', csrf : typeof data.csrf === 'string' ? data.csrf : '' };
		}
		catch( e ) {
			return { base : '', csrf : '' };
		}
	};

	/**
	 *	A file is the one request of the page that is a form, and the kit posts JSON only: the post is made here, with the token of the session, and a request object says how far the file is. A session that ended and a token that is stale are
	 *	handled as the core handles them for every other action - the dialog of the session, and the page reloaded once
	 *
	 *	@param		{Object}		data						The fields of the action: id and version
	 *	@param		{Blob}			blob
	 *	@param		{string}		name						The name the browser sends the file under; the server shows it and keeps no path of it
	 *	@param		{Function}	progress				Called with the percent of the file that has gone
	 *
	 *	@return		{Promise}									{ ok, status, body, handled }; a request that did not arrive has status 0
	 */
	const upload = function( data, blob, name, progress ) {

		return new Promise( function( resolve ) {

			const page = channel();
			const form = new wn.FormData();
			const request = new wn.XMLHttpRequest();
			const lost = function() { resolve( { ok : false, status : 0, body : { code : 'offline' }, handled : false } ) };

			form.append( 'action', 'crm-expenses/file-add' );
			form.append( 'data', JSON.stringify( data ) );
			form.append( 'file', blob, name );

			request.open( 'POST', page.base+ '/crm/api' );
			request.setRequestHeader( 'X-CSRF-Token', page.csrf );
			request.upload.addEventListener( 'progress', function( event ) {

				if( event.lengthComputable === true && event.total > 0 )
					progress( Math.round( event.loaded * 100 / event.total ) );
			} );
			[ 'error', 'abort', 'timeout' ].forEach( function( name ) { request.addEventListener( name, lost ) } );
			request.addEventListener( 'load', function() {

				let body = null;

				try {
					body = JSON.parse( request.responseText );
				}
				catch( e ) {
					body = null;
				}

				const answer = { ok : request.status >= 200 && request.status < 300, status : request.status, body : body, handled : false };
				const code = body !== null && typeof body === 'object' ? body.code : '';

				if( answer.status === 401 && code === 'session' ) {
					answer.handled = true;
					kit.dialog( { title : kit.t( 'session.title' ), text : kit.t( 'session.text' ), link : { href : wn.location.pathname+ wn.location.hash, text : kit.t( 'session.link' ), reload : true } } );
				}

				if( answer.status === 403 && code === 'csrf' ) {

					try {
						if( wn.sessionStorage.getItem( RELOAD_KEY ) !== '1' ) {
							wn.sessionStorage.setItem( RELOAD_KEY, '1' );
							wn.location.reload();
							answer.handled = true;
						}
					}
					catch( e ) {
						answer.handled = false;
					}
				}

				if( answer.ok === true ) {
					try {
						wn.sessionStorage.removeItem( RELOAD_KEY );
					}
					catch( e ) {
						// No storage, no flag was set
					}
				}

				resolve( answer );
			} );
			request.send( form );
		} );
	};

	/**
	 *	@param		{Blob}		file
	 *
	 *	@return		{Promise}									The picture as the person sees it - upright, whatever the camera wrote in its EXIF -, or null where the browser cannot read it
	 */
	const decode = function( file ) {

		if( typeof wn.createImageBitmap !== 'function' )
			return Promise.resolve( null );

		const plain = function() {

			try {
				return wn.createImageBitmap( file ).then( function( bitmap ) { return bitmap }, function() { return null } );
			}
			catch( e ) {
				return Promise.resolve( null );
			}
		};

		// A browser that does not know the option reads the picture without it: what it does then is its own default, which is the orientation the picture says
		try {
			return wn.createImageBitmap( file, { imageOrientation : 'from-image' } ).then( function( bitmap ) { return bitmap }, plain );
		}
		catch( e ) {
			return plain();
		}
	};

	/**
	 *	A picture drawn on white ground at the size a step of the rules says, as the type and quality it says
	 *
	 *	@param		{Object}	bitmap
	 *	@param		{Object}	step						edge, type and quality
	 *
	 *	@return		{Promise}									The Blob, or null where the browser made none
	 */
	const draw = function( bitmap, step ) {

		return new Promise( function( resolve ) {

			try {
				const scale = Math.min( 1, step.edge / Math.max( bitmap.width, bitmap.height ) );
				const canvas = wn.document.createElement( 'canvas' );

				canvas.width = Math.max( 1, Math.round( bitmap.width * scale ) );
				canvas.height = Math.max( 1, Math.round( bitmap.height * scale ) );

				const paint = canvas.getContext( '2d' );

				if( paint === null ) {
					resolve( null );
					return;
				}

				// A PNG with a transparent ground would be black as a JPEG
				paint.fillStyle = '#ffffff';
				paint.fillRect( 0, 0, canvas.width, canvas.height );
				paint.imageSmoothingQuality = 'high';
				paint.drawImage( bitmap, 0, 0, canvas.width, canvas.height );
				canvas.toBlob( function( blob ) { resolve( blob ) }, step.type, step.quality );
			}
			catch( e ) {
				resolve( null );
			}
		} );
	};

	/**
	 *	What goes out for a file the person chose: the file itself, a copy that is drawn smaller, or nothing - the rules decide (crm-expenses-files.js), this function reads the picture and draws the copy. A picture the browser cannot read goes as it is
	 *	where it fits: the server decides what it is, and an empty copy is never sent
	 *
	 *	@param		{File}		file
	 *	@param		{number}	limit						The most bytes the page sends; 0 where there is no limit known
	 *
	 *	@return		{Promise}									{ blob, name } for what to send, or { refuse } with the reason (empty, type or size)
	 */
	const prepare = function( file, limit ) {

		const base = { type : file.type, name : file.name, bytes : file.size, limit : limit };
		const first = rules.plan( base );
		const kind = rules.kindOf( file.type, file.name );
		const asIs = function( step ) { return step.action === 'send' ? { blob : file, name : file.name } : { refuse : step.reason } };

		if( ( kind !== 'jpeg' && kind !== 'png' ) || ( first.action === 'refuse' && first.reason !== 'size' ) )
			return Promise.resolve( asIs( first ) );

		return decode( file ).then( function( bitmap ) {

			if( bitmap === null )
				return asIs( first );

			const step = rules.plan( Object.assign( { width : bitmap.width, height : bitmap.height }, base ) );
			const close = function() {

				if( typeof bitmap.close === 'function' )
					bitmap.close();
			};

			if( step.action !== 'shrink' ) {
				close();
				return asIs( step );
			}

			return draw( bitmap, step ).then( function( copy ) {

				close();

				const after = rules.fitted( copy === null ? 0 : copy.size, limit );

				if( after.action === 'send' )
					return { blob : copy, name : ( String( file.name ).replace( /\.[A-Za-z0-9]{1,5}$/, '' ) || 'photo' )+ '.jpg' };

				return after.action === 'refuse' ? { refuse : after.reason } : asIs( first );
			} );
		} );
	};

	/**
	 *	A line of the files an entry has: the name as text, what kind and how large it is, the link that opens it in a tab of its own and, for a picture, a small view of it - the route, as the policy of the page allows only its own address for a picture
	 *
	 *	@param		{Object}		one							id, type, bytes and name, as crm-expenses/get has them
	 *	@param		{Function}	[remove]				Called to take the file out of the entry; no button where there is none
	 *
	 *	@return		{Object}
	 */
	const fileRow = function( one, remove ) {

		const href = channel().base+ ROUTE+ one.id;
		const word = kindWord( one.type );
		const name = one.name === '' ? kit.t( 'exp.file-type-'+ word ) : one.name;

		return kit.el( 'div', { class : 'attach-row', role : 'listitem', dataset : { file : one.id } },
			word === 'image' ? kit.el( 'img', { class : 'attach-thumb', src : href, alt : '', loading : 'lazy' } ) : null,
			kit.el( 'span', { class : 'attach-name', text : name } ),
			kit.el( 'span', { class : 'attach-meta', text : kit.t( 'exp.file-type-'+ word )+ ' · '+ sizeText( one.bytes ) } ),
			kit.el( 'a', { class : 'attach-view', href : href, target : '_blank', rel : 'noopener', 'aria-label' : kit.t( 'exp.file-view-label', name ), text : kit.t( 'exp.file-view' ) } ),
			remove === undefined ? null : kit.el( 'button', { type : 'button', class : 'btn sm', 'aria-label' : kit.t( 'exp.file-remove-label', name ), text : kit.t( 'exp.file-remove' ), on : { click : function() { remove( one ) } } } ) );
	};

	/**
	 *	The field Attachment of the form of an entry: the control that takes the files (and the drop of files on it), what the entry has, what waits to be sent and how it goes. A new entry sends its files after it is saved; an entry that exists sends them as they are chosen
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object|null}	entry					The entry as the server has it, with its files; null for a new one
	 *
	 *	@return		{Object}									input, row (for kit.formList), bind( hooks ), lock( on ), pending(), busy(), left(), flush( saved ) and restore( items, number )
	 */
	const attachments = function( inner, entry ) {

		const limit = receipts();
		const input = kit.el( 'input', { id : 'f-files', type : 'file', accept : ACCEPT, multiple : 'multiple' } );
		const zone = kit.el( 'div', { class : 'attach-drop' }, input );
		const say = kit.el( 'div', { id : 'f-files-note', role : 'alert' } );
		const list = kit.el( 'div', { id : 'f-files-list', class : 'attach-list', role : 'list', 'aria-label' : kit.t( 'exp.files-list' ) } );
		const room = kit.el( 'span', { class : 'state-note', id : 'f-files-left', 'aria-live' : 'polite' } );
		let stored = entry !== null && Array.isArray( entry.files ) === true ? entry.files.slice() : [];
		let items = [];
		let target = entry === null ? null : { id : entry.id, number : entry.number };
		let running = false;
		let flushing = false;
		let hooks = null;

		let locked = false;

		const live = function() { return items.filter( function( one ) { return one.state === 'wait' || one.state === 'prepare' || one.state === 'send' } ) };
		const left = function() { return rules.room( limit.max, stored.length + live().length ) };
		const reasonText = function( reason ) {

			if( reason === 'size' )
				return kit.t( 'error.crm_expenses_file_too_large', megabytes( limit.bytes ) );

			return reason === 'empty' ? kit.t( 'exp.file-refuse-empty' ) : kit.t( 'exp.file-refuse-type' );
		};

		const row = function( item ) {

			const node = kit.el( 'div', { class : 'attach-row', role : 'listitem', dataset : { state : item.state } }, kit.el( 'span', { class : 'attach-name', text : item.name } ) );

			if( item.state === 'wait' )
				node.appendChild( kit.el( 'span', { class : 'attach-meta', text : kit.t( target === null ? 'exp.file-wait-save' : 'exp.file-wait' ) } ) );
			else if( item.state === 'prepare' )
				node.appendChild( kit.el( 'span', { class : 'attach-meta', text : kit.t( 'exp.file-prepare' ) } ) );
			else if( item.state === 'send' ) {
				item.bar = kit.el( 'progress', { max : 100, value : item.percent, 'aria-label' : item.name } );
				item.said = kit.el( 'span', { class : 'attach-meta', text : kit.t( 'exp.file-sending', item.percent ) } );
				node.appendChild( item.said );
				node.appendChild( item.bar );
			}
			else
				node.appendChild( kit.el( 'span', { class : 'attach-meta attach-bad', text : item.message } ) );

			if( item.state === 'failed' )
				node.appendChild( kit.el( 'button', { type : 'button', class : 'btn sm', text : kit.t( 'exp.file-retry' ), on : { click : function() {
					item.state = 'wait';
					draw();
					pump();
				} } } ) );

			if( item.state === 'failed' || item.state === 'refused' || item.state === 'wait' )
				node.appendChild( kit.el( 'button', { type : 'button', class : 'btn sm', 'aria-label' : kit.t( 'exp.file-drop' )+ ': '+ item.name, text : kit.t( 'exp.file-drop' ), on : { click : function() {
					items = items.filter( function( one ) { return one !== item } );
					draw();

					if( hooks !== null )
						hooks.changed();
				} } } ) );

			return node;
		};

		const draw = function() {

			const free = left();

			kit.clear( list );
			stored.forEach( function( one ) { list.appendChild( fileRow( one, target === null ? undefined : remove ) ) } );
			items.forEach( function( one ) { list.appendChild( row( one ) ) } );
			room.textContent = free === 0 ? kit.t( 'exp.files-full', limit.max ) : kit.t( free === 1 ? 'exp.files-left-one' : 'exp.files-left', free );
			input.disabled = free === 0 || locked === true;
			zone.dataset.full = free === 0 ? 'true' : 'false';
		};

		// A file the person took out of the entry: asked first, as the file is deleted with it
		const remove = function( one ) {

			kit.ask( { title : kit.t( 'exp.file-remove-title', one.name ), text : kit.t( 'exp.file-remove-text' ), yes : kit.t( 'exp.file-remove' ), danger : true } ).then( function( yes ) {

				if( yes !== true || inner.alive() !== true )
					return;

				inner.api( 'crm-expenses/file-remove', { id : target.id, file : one.id, version : hooks.version() } ).then( function( answer ) {

					if( answer.ok !== true ) {
						refused( answer );
						return;
					}

					hooks.adopt( rules.versionAfter( answer, hooks.version() ) );
					stored = Array.isArray( answer.body.entry.files ) === true ? answer.body.entry.files : stored.filter( function( kept ) { return kept.id !== one.id } );
					kit.toast( kit.t( 'exp.file-removed' ) );

					if( inner.alive() === true )
						draw();
				} );
			} );
		};

		// An entry that was changed in another window is the form's to settle: it shows what is stored and the two ways on
		const conflicted = function( answer ) {

			const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};

			if( answer.status !== 409 || body.code !== 'crm_expenses_changed' || body.entry === null || typeof body.entry !== 'object' )
				return false;

			hooks.conflict( body.entry );

			return true;
		};

		// The refusal of a step on the files: the conflict is settled by the form, any other refusal is said
		const refused = function( answer ) {

			if( conflicted( answer ) === false )
				kit.failed( answer, 'exp.file-error' );
		};

		/**
		 *	The next file that waits: made ready, sent, and its answer taken into the entry - one at a time, as each answer carries the version the next one names
		 *
		 *	@param		{Object}	item
		 *
		 *	@return		{Promise}
		 */
		const send = function( item ) {

			item.state = 'prepare';
			draw();

			return prepare( item.file, limit.bytes ).then( function( made ) {

				if( made.refuse !== undefined ) {
					item.state = 'refused';
					item.message = reasonText( made.refuse );
					return null;
				}

				item.state = 'send';
				item.percent = 0;
				draw();

				return upload( { id : target.id, version : hooks.version() }, made.blob, made.name, function( percent ) {

					item.percent = percent;

					if( item.bar !== undefined && item.bar !== null ) {
						item.bar.value = percent;
						item.said.textContent = kit.t( 'exp.file-sending', percent );
					}
				} ).then( function( answer ) {

					const big = rules.tooLarge( answer, Number( megabytes( limit.bytes ).replace( ',', '.' ) ) );

					if( answer.ok === true ) {
						hooks.adopt( rules.versionAfter( answer, hooks.version() ) );
						stored = Array.isArray( answer.body.entry.files ) === true ? answer.body.entry.files : stored.concat( [ answer.body.file ] );
						items = items.filter( function( one ) { return one !== item } );
						item.state = 'done';
						kit.toast( kit.t( 'exp.file-sent' ) );
						return null;
					}

					// A file over a limit says so with the limit, whichever of the three answers it was; it is not a lost session and it is not offered for a new try
					if( big !== null ) {
						item.state = 'refused';
						item.message = kit.t( 'error.crm_expenses_file_too_large', String( big ).replace( '.', sign() ) );
						return null;
					}

					item.state = 'failed';
					item.message = answer.handled === true ? kit.t( 'exp.file-error' ) : kit.errorText( answer, 'exp.file-error' );
					conflicted( answer );

					return null;
				} );
			} );
		};

		// The files that wait are sent one after the other; the promise is the end of the whole queue
		const pump = function() {

			if( running === true || target === null || hooks === null || hooks.saving() === true )
				return Promise.resolve();

			const next = items.find( function( one ) { return one.state === 'wait' } );

			if( next === undefined )
				return Promise.resolve();

			running = true;
			hooks.changed();

			return send( next ).then( function() {

				running = false;

				if( inner.alive() === true )
					draw();

				hooks.changed();

				return pump();
			} );
		};

		/**
		 *	What the person chose or dropped: each file is looked at - the kind, the size - and put in the list; the ones beyond what the entry takes, and the ones the rules refuse at once, say why
		 *
		 *	@param		{Array|FileList}	chosen
		 *
		 *	@return		{void}
		 */
		const take = function( chosen ) {

			Array.from( chosen ).forEach( function( file ) {

				const item = { file : file, name : String( file.name ), state : 'wait', percent : 0, message : '' };
				const step = rules.plan( { type : file.type, name : file.name, bytes : file.size, limit : limit.bytes } );
				const kind = rules.kindOf( file.type, file.name );

				if( left() === 0 ) {
					item.state = 'refused';
					item.message = kit.t( 'exp.file-refuse-count', limit.max );
				}
				// A picture that is over the limit is drawn smaller first: it is refused only where the copy is
				else if( step.action === 'refuse' && ( step.reason !== 'size' || ( kind !== 'jpeg' && kind !== 'png' ) ) ) {
					item.state = 'refused';
					item.message = reasonText( step.reason );
				}

				items.push( item );
			} );

			draw();

			if( hooks !== null )
				hooks.changed();

			pump();
		};

		input.addEventListener( 'change', function() {
			take( input.files );
			input.value = '';
		} );
		zone.addEventListener( 'dragover', function( event ) {

			if( input.disabled === true )
				return;

			event.preventDefault();
			zone.classList.add( 'over' );
		} );
		zone.addEventListener( 'dragleave', function() { zone.classList.remove( 'over' ) } );
		zone.addEventListener( 'drop', function( event ) {

			event.preventDefault();
			zone.classList.remove( 'over' );

			if( input.disabled !== true && event.dataTransfer !== undefined && event.dataTransfer !== null )
				take( event.dataTransfer.files );
		} );

		draw();

		return {
			input : input,
			row : { name : 'files', label : kit.t( 'exp.f-files' ), control : input, node : zone, hint : limit.bytes > 0 ? kit.t( 'exp.hint-files', megabytes( limit.bytes ) ) : undefined, extra : kit.el( 'div', {}, say, list, room ) },
			bind : function( given ) { hooks = given },

			// While the entry is being saved no file is taken: a file chosen then would go to an entry that the page is about to leave
			lock : function( on ) {

				locked = on === true;
				draw();
			},
			pending : function() { return items.filter( function( one ) { return one.state === 'wait' } ).length },
			busy : function() { return running === true || flushing === true },
			left : function() { return items.filter( function( one ) { return one.state === 'failed' || one.state === 'refused' } ) },

			// The entry was saved: the files that wait are sent to it, and the answer says how many did not arrive
			flush : function( saved ) {

				target = { id : saved.id, number : saved.number };
				flushing = true;
				draw();
				hooks.changed();

				return pump().then( function() {

					flushing = false;
					hooks.changed();

					return items.length;
				} );
			},

			// The files a new entry could not send, on the screen of the entry that was saved: each with its reason, to be sent once more or left out
			restore : function( kept, number ) {

				items = kept;
				say.textContent = kit.t( 'exp.files-missing', number );
				draw();
			},
		};
	};

	// --- the form ---------------------------------------------------------------------------------------------------------

	/**
	 *	The options of the select of the categories: the ones used last for the kind first, then every category of the kind - the expenses in groups in the order of the list
	 *
	 *	@param		{string}	kind
	 *
	 *	@return		{Array}										The nodes
	 */
	const categoryOptions = function( kind ) {

		const mine = categories().filter( function( one ) { return one.kind === kind } );
		const option = function( one ) { return kit.el( 'option', { value : one.key, text : titleOf( one.key ) } ) };
		const nodes = [ kit.el( 'option', { value : '', text : kit.t( 'exp.pick-category' ) } ) ];
		const last = recent( kind ).map( function( key ) { return mine.find( function( one ) { return one.key === key } ) } ).filter( function( one ) { return one !== undefined } );

		if( last.length > 0 )
			nodes.push( kit.el( 'optgroup', { label : kit.t( 'exp.recent' ) }, last.map( option ) ) );

		if( kind === 'income' )
			return nodes.concat( mine.map( option ) );

		const named = [];

		GROUPS.forEach( function( group ) {

			const members = mine.filter( function( one ) { return group[1].includes( one.key ) } );

			members.forEach( function( one ) { named.push( one.key ) } );

			if( members.length > 0 )
				nodes.push( kit.el( 'optgroup', { label : kit.t( 'exp.group-'+ group[0] ) }, members.map( option ) ) );
		} );

		// A category the groups do not name is not lost
		const rest = mine.filter( function( one ) { return named.includes( one.key ) === false } );

		if( rest.length > 0 )
			nodes.push( kit.el( 'optgroup', { label : kit.t( 'exp.group-more' ) }, rest.map( option ) ) );

		return nodes;
	};

	/**
	 *	@param		{string}	kind
	 *	@param		{Object|null}	entry				As crm-expenses/get has it; null for a new one
	 *	@param		{Object}	attach					The field Attachment (attachments())
	 *
	 *	@return		{Object}									form, first (the list of the main fields), fold (the details with the rest), names (the datalist of the name field) and hint (the node of the hint at the category)
	 */
	const makeForm = function( kind, entry, attach ) {

		const form = kit.formOf();
		const field = function( name ) { return 'f-'+ name };
		const text = function( name, extra ) {
			return kit.el( 'input', Object.assign( { id : field( name ), type : 'text', autocomplete : 'off', value : entry === null ? '' : entry[name] }, extra || {} ) );
		};
		const divisions = crm.division.list();
		const kept = entry === null ? '' : entry.division;
		const rail = crm.division.get();
		const names = kit.el( 'datalist', { id : 'f-party-names' } );
		const hint = kit.el( 'span', { class : 'state-note', id : 'f-category-hint', 'aria-live' : 'polite' } );
		const division = divisions.length === 0 && kept === '' ? null : kit.el( 'select', { id : field( 'division' ), value : entry === null ? ( rail === null ? '' : rail ) : kept },
			kit.el( 'option', { value : '', text : kit.t( 'division.none' ) } ), divisions.map( function( one ) { return kit.el( 'option', { value : one.key, text : one.title } ) } ),
			kept !== '' && divisions.some( function( one ) { return one.key === kept } ) === false ? kit.el( 'option', { value : kept, text : divisionWord( kept ) } ) : null );
		const rows = [
			attach.row,
			{ name : 'amount', label : kit.t( 'exp.f-amount' ), control : kit.el( 'input', { id : field( 'amount' ), type : 'text', inputmode : 'decimal', autocomplete : 'off', value : entry === null ? '' : money.field( entry.amount ) } ), hint : kit.t( 'exp.hint-amount' ) },
			{ name : 'paid_on', label : kit.t( 'exp.f-paid_on' ), control : kit.el( 'input', { id : field( 'paid_on' ), type : 'date', value : entry === null ? kit.today( new Date() ) : entry.paid_on } ) },
			{ name : 'party', label : kit.t( 'exp.f-party-'+ kind ), control : text( 'party', { list : 'f-party-names' } ), extra : names, hint : kit.t( 'form.optional' ) },
			{ name : 'subject', label : kit.t( 'exp.f-subject' ), control : text( 'subject' ) },
			{ name : 'category', label : kit.t( 'exp.f-category' ), control : kit.el( 'select', { id : field( 'category' ), value : entry === null ? '' : entry.category }, categoryOptions( kind ) ), extra : hint },
		];
		const more = [
			{ name : 'receipt_date', label : kit.t( 'exp.f-receipt_date' ), control : kit.el( 'input', { id : field( 'receipt_date' ), type : 'date', value : entry === null ? '' : entry.receipt_date } ), hint : kit.t( 'exp.hint-receipt_date' ) },
			{ name : 'reference', label : kit.t( 'exp.f-reference' ), control : text( 'reference' ), hint : kit.t( 'form.optional' ) },
			{ name : 'year', label : kit.t( 'exp.f-year' ), control : kit.el( 'input', { id : field( 'year' ), type : 'text', inputmode : 'numeric', autocomplete : 'off', value : entry === null || entry.year === Number( entry.paid_on.slice( 0, 4 ) ) ? '' : String( entry.year ) } ), hint : kit.t( 'exp.hint-year' ) },
		];

		if( kind === 'expense' )
			more.push( { name : 'foreign_service', label : kit.t( 'exp.f-foreign_service' ), control : kit.el( 'input', { id : field( 'foreign_service' ), type : 'checkbox', role : 'switch', checked : entry !== null && entry.foreign_service === 1 } ), hint : kit.t( 'exp.hint-foreign_service' ) } );

		if( division !== null )
			more.push( { name : 'division', label : kit.t( 'exp.f-division' ), control : division } );

		more.push( { name : 'note', label : kit.t( 'exp.f-note' ), control : kit.el( 'textarea', { id : field( 'note' ), rows : 3, value : entry === null ? '' : entry.note } ), hint : kit.t( 'form.optional' ) } );

		const first = kit.formList( rows, form );
		const second = kit.formList( more, form );
		const fold = kit.el( 'details', { id : 'f-more', class : 'fold' }, kit.el( 'summary', { text : kit.t( 'exp.more' ) } ), second );

		// What an entry that is changed already says in the folded part is not hidden from the person who changes it
		if( entry !== null && ( entry.receipt_date !== '' || entry.reference !== '' || entry.note !== '' || entry.foreign_service === 1 || entry.division !== '' || entry.year !== Number( entry.paid_on.slice( 0, 4 ) ) ) )
			fold.open = true;

		return { form : form, first : first, fold : fold, names : names, hint : hint };
	};

	/**
	 *	The hint at the category: the limit of 800 euros of the assets and of the low value goods, and the share of a category that counts for a part of its amount, with that part where an amount is typed
	 *
	 *	@param		{Object}	form
	 *	@param		{Object}	node						The node of the hint
	 *
	 *	@return		{void}
	 */
	const hintAt = function( form, node ) {

		const key = form.controls.category.value;
		const category = categoryOf( key );
		const lines = [];

		if( key === 'assets' )
			lines.push( kit.t( 'exp.hint-assets', titleOf( 'depreciation' ) ) );

		if( key === 'low-value' )
			lines.push( kit.t( 'exp.hint-low-value' ) );

		if( category !== null && category.share < 100 ) {

			const cents = money.typed( form.controls.amount.value );

			lines.push( cents === null || cents === 0 ? kit.t( 'exp.hint-share', category.share ) : kit.t( 'exp.hint-share-part', category.share, money.show( money.share( cents, category.share ) ) ) );
		}

		node.textContent = lines.join( ' ' );
	};

	/**
	 *	Open the folded part where the control that is named lies in it, so that a field that is refused can be seen and be put the focus on
	 *
	 *	@param		{Object}	form
	 *	@param		{Object}	fold
	 *	@param		{string}	name
	 *
	 *	@return		{void}
	 */
	const unfold = function( form, fold, name ) {

		if( form.controls[name] !== undefined && fold.contains( form.controls[name] ) === true )
			fold.open = true;
	};

	/**
	 *	What a form says, checked as far as the page can with the rules of the server: the first field that is none, as [ name, sentence ]
	 *
	 *	@param		{Object}	values					valuesOfForm()
	 *	@param		{string}	kind
	 *
	 *	@return		{Array|null}
	 */
	const problemOf = function( values, kind ) {

		const missing = function( name ) { return kit.t( 'exp.missing', kit.t( 'exp.f-'+ name ) ) };
		const longest = Object.keys( LENGTHS ).find( function( name ) {
			const typed = phpTrim( values[name] );
			return Array.from( typed ).length > LENGTHS[name] || /[\u0000-\u001F\u007F-\u009F]/.test( name === 'note' ? typed.replace( /\r\n|\r|\n/g, '' ) : typed ) === true;
		} );
		const last = after( serverDay(), 1 );
		const day = function( value ) { return /^\d{4}-\d{2}-\d{2}$/.test( value ) === true && value >= FIRST && value <= last };
		const cents = money.typed( values.amount );

		if( phpTrim( values.amount ) === '' )
			return [ 'amount', missing( 'amount' ) ];

		if( cents === null || cents === 0 )
			return [ 'amount', kit.t( 'error.crm_expenses_amount' ) ];

		if( values.paid_on === '' )
			return [ 'paid_on', missing( 'paid_on' ) ];

		if( day( values.paid_on ) === false )
			return [ 'paid_on', kit.t( 'error.crm_expenses_paid_on' ) ];

		if( phpTrim( values.subject ) === '' )
			return [ 'subject', missing( 'subject' ) ];

		if( categoryOf( values.category ) === null || categoryOf( values.category ).kind !== kind )
			return [ 'category', values.category === '' ? missing( 'category' ) : kit.t( 'error.crm_expenses_category' ) ];

		if( values.receipt_date !== '' && day( values.receipt_date ) === false )
			return [ 'receipt_date', kit.t( 'error.crm_expenses_receipt_date' ) ];

		const typedYear = phpTrim( values.year );

		if( typedYear !== '' && ( /^\d{4}$/.test( typedYear ) === false || Math.abs( Number( typedYear ) - Number( values.paid_on.slice( 0, 4 ) ) ) > 1 ) )
			return [ 'year', kit.t( 'error.crm_expenses_year' ) ];

		return longest === undefined ? null : [ longest, kit.t( 'error.crm_expenses_text', LENGTHS[longest] ) ];
	};

	/**
	 *	What the form posts: the fields of the entry as the action reads them
	 *
	 *	@param		{Object}	values
	 *	@param		{string}	kind
	 *
	 *	@return		{Object}
	 */
	const postOf = function( values, kind ) {
		return {
			kind : kind, paid_on : values.paid_on, amount : values.amount, category : values.category, subject : values.subject, party : values.party, receipt_date : values.receipt_date, reference : values.reference, year : phpTrim( values.year ),
			foreign_service : values.foreign_service === true ? 1 : 0, division : values.division ?? '', note : values.note,
		};
	};

	/**
	 *	@param		{Object}	entry						As the server has it
	 *
	 *	@return		{string}									A line that says what is stored: the amount, the day, the category and the description
	 */
	const lineOf = function( entry ) {
		return kit.t( 'exp.line', money.show( entry.amount ), kit.dmy( entry.paid_on ), titleOf( entry.category ), entry.subject );
	};

	/**
	 *	The screen of a new entry and of one that is changed: the form with its buttons
	 *
	 *	@param		{Object}	inner
	 *	@param		{string}	kind
	 *	@param		{Object|null}	entry				The entry that is changed; null for a new one
	 *
	 *	@return		{void}
	 */
	const drawForm = function( inner, kind, entry ) {

		const attach = attachments( inner, entry );
		const made = makeForm( kind, entry, attach );
		const form = made.form;
		const title = entry === null ? kit.t( 'exp.new-'+ kind ) : kit.t( 'exp.edit-'+ kind, entry.number );
		const mark = newMark();
		const save = kit.el( 'button', { type : 'submit', class : 'btn primary', id : 'expense-save', title : kit.t( 'save.shortcut' ), text : kit.t( 'form.save' ) } );
		const next = kit.el( 'button', { type : 'button', class : 'btn', id : 'expense-next', text : kit.t( 'exp.save-next' ) } );
		const conflict = kit.el( 'div', { id : 'expense-conflict', role : 'alert' } );
		let version = entry === null ? 0 : entry.version;
		const copyMark = newMark();
		let copying = false;
		let saving = false;
		let andNext = false;
		let typing = 0;
		let timer = 0;

		// The buttons of the save wait while a save runs and while a file is on its way: the version a save names is the one the last file answered
		const sync = function() {

			const off = saving === true || attach.busy() === true;

			save.disabled = off;
			next.disabled = off;
			attach.lock( saving );
		};

		attach.bind( { version : function() { return version }, adopt : function( value ) { version = value }, saving : function() { return saving }, changed : sync, conflict : function( stored ) { conflicted( stored ) } } );

		// What is chosen for an entry that exists is sent at once: the choice is no change of the form that is not saved
		if( entry !== null ) {

			let before = false;

			attach.input.addEventListener( 'click', function() { before = form.dirty } );
			attach.input.addEventListener( 'change', function() { form.dirty = before } );

			if( carried.id === entry.id && carried.items.length > 0 ) {
				attach.restore( carried.items, entry.number );
				carried.id = 0;
				carried.items = [];
			}
		}

		const unmark = function() {

			Object.keys( form.controls ).forEach( function( name ) {
				form.controls[name].classList.remove( 'err' );
				form.controls[name].removeAttribute( 'aria-invalid' );
				form.notes[name].textContent = '';
			} );
		};

		const refuse = function( name, sentence ) {

			unfold( form, made.fold, name );
			form.controls[name].classList.add( 'err' );
			form.controls[name].setAttribute( 'aria-invalid', 'true' );
			form.notes[name].textContent = sentence;
			form.controls[name].focus();
			kit.toast( sentence, true );
		};

		/**
		 *	What a name that was typed says of the entries that have it: the names that begin so for the list of the field and, where the name is one of them, the category, the description and the division of its last entry - in the
		 *	fields that are still empty, never over what a person wrote
		 *
		 *	@param		{boolean}	commit				The name is final: it was chosen or the field was left
		 *
		 *	@return		{void}
		 */
		const suggest = function( commit ) {

			const name = form.controls.party.value.trim();
			const ask = ++typing;

			if( name === '' ) {
				kit.clear( made.names );
				return;
			}

			inner.api( 'crm-expenses/suggest', { party : name } ).then( function( answer ) {

				if( ask !== typing || inner.alive() !== true || answer.ok !== true || answer.body === null || typeof answer.body !== 'object' )
					return;

				kit.clear( made.names );
				( Array.isArray( answer.body.names ) === true ? answer.body.names : [] ).forEach( function( one ) { made.names.appendChild( kit.el( 'option', { value : one } ) ) } );

				const match = answer.body.match;

				if( commit !== true || match === null || typeof match !== 'object' || match.kind !== kind || form.controls.party.value.trim() !== name )
					return;

				const has = function( control, value ) { return Array.from( control.querySelectorAll( 'option' ) ).some( function( one ) { return one.value === value } ) };

				if( form.controls.category.value === '' && has( form.controls.category, match.category ) === true )
					form.controls.category.value = match.category;

				if( form.controls.subject.value.trim() === '' )
					form.controls.subject.value = match.subject;

				if( form.controls.division !== undefined && form.controls.division.value === '' && has( form.controls.division, match.division ) === true )
					form.controls.division.value = match.division;

				hintAt( form, made.hint );
				form.dirty = true;
			} );
		};

		/**
		 *	Show what is stored where the entry was changed in another window: the line of it and the two ways on - take the stored one, or keep what was typed and save it over the stored one
		 *
		 *	@param		{Object}	stored
		 *
		 *	@return		{void}
		 */
		const conflicted = function( stored ) {

			kit.clear( conflict );
			kit.append( conflict, [ kit.note( 'bad', kit.t( 'exp.conflict', lineOf( stored ) ) ), kit.el( 'div', { class : 'actions' },
				kit.el( 'button', { type : 'button', class : 'btn', id : 'expense-take', text : kit.t( 'exp.conflict-take' ), on : { click : function() {
					form.dirty = false;
					inner.route();
				} } } ),
				kit.el( 'button', { type : 'button', class : 'btn', id : 'expense-keep', text : kit.t( 'exp.conflict-keep' ), on : { click : function() {
					version = stored.version;
					kit.clear( conflict );
					andNext = false;
					box.requestSubmit();
				} } } ) ) ] );
			if( typeof conflict.scrollIntoView === 'function' )
				conflict.scrollIntoView( { block : 'nearest' } );
		};

		const submit = function( event ) {

			event.preventDefault();

			const following = andNext;

			andNext = false;

			if( saving === true || attach.busy() === true )
				return;

			unmark();
			kit.clear( conflict );

			const values = kit.valuesOfForm( form );
			const problem = problemOf( values, kind );

			if( problem !== null ) {
				refuse( problem[0], problem[1] );
				return;
			}

			const post = postOf( values, kind );

			if( entry === null )
				post.mark = mark;
			else {
				post.id = entry.id;
				post.version = version;
			}

			saving = true;
			sync();

			inner.api( 'crm-expenses/save', post ).then( function( answer ) {

				saving = false;
				sync();

				if( answer.ok !== true ) {

					const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};

					// The entry was changed in another window: what is stored is shown, and nothing is written over it without a choice
					if( answer.status === 409 && body.code === 'crm_expenses_changed' && body.entry !== null && typeof body.entry === 'object' ) {
						conflicted( body.entry );
						return;
					}

					// A field in the folded part is shown before the refusal puts the focus on it
					if( typeof body.field === 'string' )
						unfold( form, made.fold, body.field );

					inner.refuseAt( form, answer, 'exp.error-save' );
					return;
				}

				const saved = answer.body.entry;

				learn( saved );
				kit.toast( kit.t( entry === null ? 'exp.made' : 'exp.saved', saved.number ) );
				form.dirty = false;

				const advance = function() {

					if( inner.alive() !== true )
						return;

					if( following === false )
						toList( saved );
					else if( wn.location.hash === newHash( kind ) )
						inner.route();
					else
						wn.location.hash = newHash( kind );
				};

				// A file the page turned away at the choice (a format it does not take, a file over the limit) is not attached; the entry is saved all the same and its screen says which file is missing, as for a file that did not arrive
				const missed = function() {

					carried.id = saved.id;
					carried.items = attach.left();
					kit.toast( kit.t( 'exp.files-missing', saved.number ), true );

					if( inner.alive() !== true )
						return;

					if( wn.location.hash === '#expense-'+ saved.id )
						inner.route();
					else
						wn.location.hash = '#expense-'+ saved.id;
				};

				// The files of a new entry go after it is saved, one at a time. Where one does not arrive the entry stands, and the screen of the entry says which is missing
				if( entry === null && attach.pending() > 0 ) {

					version = saved.version;

					attach.flush( saved ).then( function( missing ) {

						if( missing === 0 )
							advance();
						else
							missed();
					} );

					return;
				}

				if( attach.left().length > 0 ) {
					missed();
					return;
				}

				advance();
			} );
		};

		const box = kit.el( 'form', { id : 'expense-form', novalidate : 'novalidate', on : { submit : submit } } );
		const actions = [ next ];

		next.addEventListener( 'click', function() {
			andNext = true;
			box.requestSubmit();
		} );

		if( entry !== null ) {

			// One copy for one intention: the button waits for its answer, and a copy that is asked for once more after a failure carries the mark of the first ask, so that a copy that did arrive is not made twice
			actions.push( kit.el( 'button', { type : 'button', class : 'btn', id : 'expense-copy', text : kit.t( 'exp.duplicate' ), on : { click : function( event ) {

				if( copying === true || copied.quiet === true )
					return;

				copying = true;
				event.target.disabled = true;

				inner.api( 'crm-expenses/duplicate', { id : entry.id, mark : copyMark } ).then( function( answer ) {

					copying = false;
					event.target.disabled = false;

					if( answer.ok !== true ) {
						changedOrFailed( inner, form, answer );
						return;
					}

					learn( answer.body.entry );
					kit.toast( kit.t( 'exp.duplicated', answer.body.entry.number, entry.number ) );

					copied.quiet = true;
					wn.setTimeout( function() { copied.quiet = false }, COPY_QUIET );

					if( inner.alive() === true )
						wn.location.hash = '#expense-'+ answer.body.entry.id;
				} );
			} } } ) );

			actions.push( kit.el( 'button', { type : 'button', class : 'btn danger', id : 'expense-delete', text : kit.t( 'exp.delete' ), on : { click : function() {

				kit.ask( { title : kit.t( 'exp.delete-title', entry.number ), text : kit.t( 'exp.delete-text' ), yes : kit.t( 'exp.delete' ), danger : true } ).then( function( yes ) {

					if( yes !== true )
						return;

					inner.api( 'crm-expenses/delete', { id : entry.id, version : version } ).then( function( answer ) {

						if( answer.ok !== true ) {
							changedOrFailed( inner, form, answer );
							return;
						}

						kit.toast( kit.t( answer.body.voided === true ? 'exp.voided' : 'exp.deleted', entry.number ) );
						form.dirty = false;

						if( inner.alive() !== true )
							return;

						if( answer.body.voided === true )
							inner.route();
						else
							toList( entry );
					} );
				} );
			} } } ) );
		}

		kit.append( box, [
			inner.head( title, kit.el( 'span', { class : 'grow' } ), kit.link( '#expenses', kit.t( 'form.cancel' ), { class : 'btn', id : 'expense-abort' } ), save ),
			conflict,
			kit.el( 'div', { class : 'card pad' }, made.first, made.fold ),
			kit.el( 'div', { class : 'actions bottom' }, actions ) ] );

		inner.reveal();
		inner.main.appendChild( inner.crumb( '#expenses', kit.t( 'exp.title' ), title ) );
		inner.main.appendChild( box );
		kit.submitter( 'expense', box, save, function() { return form.dirty === true } );

		// The hints follow the category and the amount; a name that is typed asks for the names that begin so, and one that is final fills what is empty
		form.controls.category.addEventListener( 'change', function() { hintAt( form, made.hint ) } );
		form.controls.amount.addEventListener( 'input', function() { hintAt( form, made.hint ) } );
		form.controls.party.addEventListener( 'input', function( event ) {

			wn.clearTimeout( timer );

			// A name that is picked from the list of the field arrives as an input that replaces the text: it is final
			if( event.inputType === 'insertReplacementText' )
				suggest( true );
			else
				timer = wn.setTimeout( function() { suggest( false ) }, 200 );
		} );
		form.controls.party.addEventListener( 'change', function() {
			wn.clearTimeout( timer );
			suggest( true );
		} );

		hintAt( form, made.hint );
		form.controls.amount.focus();
	};

	/**
	 *	The refusal of a step on an entry: where the entry was changed in the meantime the page reads it anew - the sentence says the current state is loaded -, else the sentence of the code
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	form
	 *	@param		{Object}	answer
	 *
	 *	@return		{void}
	 */
	const changedOrFailed = function( inner, form, answer ) {

		kit.failed( answer, 'exp.error-save' );

		if( answer.status === 409 && answer.body !== null && typeof answer.body === 'object' && ( answer.body.code === 'crm_expenses_changed' || answer.body.code === 'crm_expenses_void' || answer.body.code === 'crm_expenses_active' ) && inner.alive() === true ) {
			form.dirty = false;
			inner.route();
		}
	};

	/**
	 *	A cancelled entry: what it says and the one step it has, to take the cancellation back
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	entry
	 *
	 *	@return		{void}
	 */
	const drawVoid = function( inner, entry ) {

		const form = kit.formOf();
		const title = kit.t( 'exp.edit-'+ entry.kind, entry.number );
		const category = categoryOf( entry.category );

		inner.reveal();
		inner.main.appendChild( inner.head( title, kit.badge( 'muted', kit.t( 'exp.tab-void' ) ), kit.el( 'span', { class : 'grow' } ), kit.link( '#expenses', kit.t( 'form.cancel' ), { class : 'btn', id : 'expense-abort' } ),
			kit.el( 'button', { type : 'button', class : 'btn primary', id : 'expense-restore', text : kit.t( 'exp.restore' ), on : { click : function() {

				inner.api( 'crm-expenses/restore', { id : entry.id, version : entry.version } ).then( function( answer ) {

					if( answer.ok !== true ) {
						changedOrFailed( inner, form, answer );
						return;
					}

					kit.toast( kit.t( 'exp.restored', entry.number ) );

					if( inner.alive() === true )
						inner.route();
				} );
			} } } ) ) );
		inner.main.appendChild( inner.crumb( '#expenses', kit.t( 'exp.title' ), title ) );
		inner.main.appendChild( kit.note( 'info', kit.t( 'exp.void-note' ) ) );
		inner.main.appendChild( kit.el( 'div', { class : 'card pad', id : 'expense-void' }, kit.kv( [
			[ kit.t( 'exp.f-amount' ), money.show( entry.amount ) ],
			[ kit.t( 'exp.f-paid_on' ), kit.dmy( entry.paid_on ) ],
			[ kit.t( 'exp.f-party-'+ entry.kind ), entry.party ],
			[ kit.t( 'exp.f-subject' ), entry.subject ],
			[ kit.t( 'exp.f-category' ), category === null ? entry.category : titleOf( entry.category ) ],
			[ kit.t( 'exp.f-receipt_date' ), entry.receipt_date === '' ? '' : kit.dmy( entry.receipt_date ) ],
			[ kit.t( 'exp.f-reference' ), entry.reference ],
			[ kit.t( 'exp.f-year' ), String( entry.year ) ],
			[ kit.t( 'exp.f-foreign_service' ), entry.foreign_service === 1 ? kit.t( 'exp.yes' ) : '' ],
			[ kit.t( 'exp.f-division' ), entry.division === '' ? '' : divisionWord( entry.division ) ],
			[ kit.t( 'exp.f-note' ), entry.note ],
			[ kit.t( 'exp.f-files' ), Array.isArray( entry.files ) === true && entry.files.length > 0 ? kit.el( 'div', { class : 'attach-list', role : 'list', 'aria-label' : kit.t( 'exp.files-list' ) }, entry.files.map( function( one ) { return fileRow( one ) } ) ) : '' ],
		] ) ) );
	};

	/**
	 *	One entry: read it, then the form - or, for a cancelled one, what it holds
	 *
	 *	@param		{Object}	inner
	 *	@param		{string}	id
	 *
	 *	@return		{void}
	 */
	const one = function( inner, id ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		inner.api( 'crm-expenses/get', { id : Number( id ) } ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'error.load', function() { inner.route() } );
				return;
			}

			if( answer.body.entry.state === 'void' )
				drawVoid( inner, answer.body.entry );
			else
				drawForm( inner, answer.body.entry.kind, answer.body.entry );
		} );
	};

	// --- the page, the rail and the test phase ----------------------------------------------------------------------------

	crm.pages.add( { key : 'expenses', hash : [ 'expenses', 'expense' ], title : function() { return kit.t( 'exp.title' ) }, parse : function( text ) {

		// An account that is not allowed has no page: its address is none and the page is the overview
		if( allowed() !== true )
			return null;

		if( text === 'expenses' )
			return { screen : 'list' };

		let found = NEW.exec( text );

		if( found !== null )
			return { screen : 'new', kind : found[1] === 'income' ? 'income' : 'expense' };

		found = ONE.exec( text );

		return found === null ? null : { screen : 'one', id : found[1] };
	}, draw : function( inner, where ) {

		shown.inner = null;

		if( where.screen === 'new' )
			drawForm( inner, where.kind, null );
		else if( where.screen === 'one' )
			one( inner, where.id );
		else
			list( inner );

		return null;
	} } );

	// The data of the package are not read before the page starts, so the entry is registered for everybody and is hidden (visible) for an account that is not allowed; the page itself is refused by parse() above
	crm.menu.add( { key : 'expenses', word : function() { return kit.t( 'exp.nav' ) }, rank : 25, page : 'expenses', visible : allowed } );

	// The dialog of the test phase says every step the server runs; a step with no line of its own is shown with its key. The key is the one of the step of the package (Erasure::KEY)
	crm.wipe.addCount( { key : 'expenses', rank : 25, goes : function() { return kit.t( 'exp.wipe-goes' ) }, count : function( page, number ) { return page.t( 'exp.wipe-count', number ) } } );

}( window ) );

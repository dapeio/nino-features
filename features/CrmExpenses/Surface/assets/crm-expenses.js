/**
 *	CrmExpenses		The expenses and the income without an invoice on the surface of the CRM, the script of the package crm-expenses. It docks to the places the surface offers and to no other: an entry of the rail, the page Expenses behind it
 *					- the list of a year (#expenses), the form of a new expense (#expense-new) or income (#expense-new-income) and one entry (#expense-<id>) - and the line of the test phase. What is drawn is the answer of the actions of
 *					the package (crm-expenses/list, get, save, delete, restore, duplicate, suggest).
 *
 *					The finances of the owner are shown to an account that has the permission of the CRM and the one of the package, and to no other: the page data of the package say it (allowed). The data are read when the page starts, after
 *					this script has loaded, so that the entry of the rail asks for them each time it is drawn (visible) and the address #expenses is no page for an account that is not allowed - it is the overview.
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
	const own = crm.state.own( KEY, { year : 0, tab : 'expense', q : '', page : 1 } );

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

		read( inner ).then( function( result ) {

			if( inner.alive() !== true || result.stale === true )
				return;

			if( result.failed !== undefined ) {
				inner.loadFailed( result.failed, 'error.load', function() { inner.route() } );
				return;
			}

			shown.inner = inner;
			drawList( inner, result.answers );
		} );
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
			kit.el( 'td', { class : 'r num' }, kit.el( 'span', { class : 'amt', text : money.show( row.amount ) } ), share, kit.el( 'span', { class : 'no', text : row.number } ) ) );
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
		const empty = kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : '5', class : 'muted', text : own.q.trim() !== '' ? kit.t( 'exp.none' ) : kit.t( 'exp.empty-'+ tab, own.year ) } ) );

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
		inner.main.appendChild( kit.el( 'div', { class : 'toolbar' }, tabs, year ) );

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

		const on = tabs.querySelector( 'button.on' );

		if( on !== null && typeof on.scrollIntoView === 'function' )
			on.scrollIntoView( { block : 'nearest', inline : 'nearest' } );
	};

	// A change of the division of the rail reads the list that is open anew: the filter is the server's
	crm.division.listen( function() {
		if( shown.inner !== null && shown.inner.alive() === true )
			kit.route();
	} );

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
	 *
	 *	@return		{Object}									form, first (the list of the main fields), fold (the details with the rest), names (the datalist of the name field) and hint (the node of the hint at the category)
	 */
	const makeForm = function( kind, entry ) {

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

		const made = makeForm( kind, entry );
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

			if( saving === true )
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
			save.disabled = true;
			next.disabled = true;

			inner.api( 'crm-expenses/save', post ).then( function( answer ) {

				saving = false;
				save.disabled = false;
				next.disabled = false;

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

				if( inner.alive() !== true )
					return;

				if( following === false )
					toList( saved );
				else if( wn.location.hash === newHash( kind ) )
					inner.route();
				else
					wn.location.hash = newHash( kind );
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

/**
 *	CrmDocuments		The documents on the surface of the CRM, the script of the package crm-documents. It docks to the places the core declares for a package and to no other (Crm: THE NAMES A SCRIPT OF A PACKAGE CALLS):
 *						the page Documents with its addresses - the list (#documents, #documents/<chip>), the figures (#documents/figures), the settings of the documents (#documents/settings), one document (#document-<id>),
 *						the editor of a draft (#draft-<id>) and of a new one (#new-<category>, with the offer a contract hangs on, the client and the project it is for) -, its entry of the rail, the tab Documents of the
 *						card of a client and of a project, what a client owes and what a project holds as facts of those cards, five tiles of the overview, a key and the line of the test phase. What is drawn is the answer of the
 *						actions of the package (crm-documents/list, get, save, remove, finalise, state, from-offer, credit, copy, project, figures, templates, restore-file) and of the settings of the core.
 *
 *						What is not here, because the core names no place for it: the lines of what needs the owner and the block of the figures of the overview, the sentences of the logbook, the columns of the list of the clients,
 *						the tabs of the settings and the search over the documents. The figures are a view of the page Documents, the settings of the documents a page of it, and what needs the owner the chip Overdue of the list.
 *						Where the portal is on (the page data say so: portal) a finalised document is released to the accounts of its client, with the mail that tells them, a sentence of the owner and - for an invoice of a project -
 *						the download of the files of the project, and the release is taken back (crm-documents/release and unrelease); the payment reminder goes out by mail (crm-documents/remind with notify), and the card of a
 *						document says what the customers did with it - the order, the decline with its reason, the report of a payment - and when it was released. Without the portal none of it is drawn and the script is
 *						as it was. The order, the decline and the report of a payment are made in the portal, never here.
 *
 *						Where the page data also say that signatures are on (sign.on), a contract and a privacy notice have the tab Signature: the request of a signature from an account of the client with the days the link is good for, the
 *						link sent once more, the request taken back, and - for the owner whom the page data allow it (sign.link) - the link shown and not mailed (crm-documents/sign, sign-remind and sign-cancel). What the owner has to look at
 *						- a request that was seen and not signed, a link that ran out - is a line of the overview. The signing itself is made on the page of the signature, never here.
 *
 *						Where the business has divisions (Nino.crm.division.list(); where it has none none of this is drawn or asked for) a draft has the field Sparte - a draft that is told none follows its project and its client by the rule of the
 *						server, and the field shows the division the server answers; what the person chose is posted with every save - and the list has a column and a filter of it, which starts from the switch of the surface and is read by the
 *						server (the request names the division), the figures follow the switch, the card of a finalised document corrects the division after a question (crm-documents/division), and the logbook says the correction (document-division).
 *						The picker of the catalogue in the editor of a draft offers the items that fit the division the draft has at the moment - those of its division and those for every division, all of them where the draft has none - and is drawn
 *						anew where the division changes; a line that is in the draft is not touched by it.
 *
 *						The sums of a draft are made here with the rules of the server (Money.php): cents, thousandths and hundredths of a percent, every rounding half away from zero, in integers (BigInt, since a product can pass
 *						2^53). tests/money-cases.json and the answers of the server in tests/fixtures/server-sums.json are run against both. What is typed is read with the rules of the server as well - 1.234,56, 1234,56 and 1234.56
 *						are the same price, and the quantity 1,000 is one, since the comma is the decimal sign of the server and a dot with three digits is none - and what stands in a field is written without a sign for the groups,
 *						so that it can be sent back as it stands. Nothing that is typed or read is written as markup.
 */

( function( wn, dc ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-documents' );
	const KEY = 'crm-documents';

	// What the page keeps while it is on: the list as it is filtered, sorted and chosen, the year it shows, the months and the sentence of the last choice
	const own = crm.state.own( KEY, { filter : { chip : 'all', q : '', sort : 'date', dir : -1, page : 1, year : 0, division : null }, divided : false, picks : [], pending : 0, saving : false, queued : false, currency : '€', refocus : '', lost : [] } );

	// The kinds of document a new one can be of, in the order of the menu: the contract hangs on an offer, so a client's own menu has none
	const NEW_KINDS = [ 'invoice', 'offer', 'contract', 'privacy', 'information' ];
	const PLAIN = [ 'contract', 'privacy', 'information' ];
	// The kinds that are signed, and the states of a request that waits for the signature
	const SIGNABLE = [ 'contract', 'privacy' ];
	const WAITING = [ 'requested', 'viewed' ];
	const REFERENCING = [ 'invoice', 'credit' ];
	const UNIT_CODES = [ 'H87', 'HUR', 'MIN', 'DAY', 'WEE', 'MON', 'LS', 'C62', 'KMT' ];
	const AUTOSAVE_MS = 800;
	// The chips a tile leads to with the list of every year: the tile counts what the chip counts
	const TILED = [ 'open', 'overdue', 'drafts', 'offersopen' ];

	const CHIPS = [ 'all', 'open', 'overdue', 'drafts', 'offers', 'offersopen', 'accepted', 'declined', 'invoices', 'plain', 'paid' ];

	// The addresses: #documents, #documents/<chip|figures|settings>, #documents/<chip>/all (the list of every year), #documents/<chip>/<year> (the list of that year), #document-<id>, #draft-<id>, #new-<category>[-<offer id>][-k<client id>[-p<project>]]
	const ONE = /^document-([1-9][0-9]{0,9})$/;
	const DRAFT = /^draft-([1-9][0-9]{0,9})$/;
	const NEW = /^new-(invoice|offer|contract|privacy|information)(?:-([1-9][0-9]{0,9}))?(?:-k([1-9][0-9]{0,9})(?:-p([A-Za-z0-9][A-Za-z0-9_-]{0,99}))?)?$/;

	// --- the divisions: the list the surface keeps, the title of a key, the choices of a field ---------------------

	// The choice of the field of a draft that has no division of its own yet: the server gives the draft the one of its project or of its client when it is stored first
	const FOLLOW = '*';
	// The choice of the filter of the list that is all the divisions: a key never has the character
	const DIVISION_ALL = '*';

	/**
	 *	@return		{Array}										The divisions of the business as the surface has them (key, title, order); none where the business has none, and then no field, no column and no filter of a division is drawn
	 */
	const divisionList = function() {
		return crm.division.list();
	};

	/**
	 *	@param		{string}	key							'' for none
	 *
	 *	@return		{string}									The title of the division; the word for none; the word that says it is unknown for a key no division has
	 */
	const divisionWord = function( key ) {

		if( key === '' )
			return kit.t( 'division.none' );

		const found = divisionList().find( function( one ) { return one.key === key } );

		return found === undefined ? kit.t( 'division.unknown', key ) : found.title;
	};

	/**
	 *	@param		{string}	key
	 *
	 *	@return		{boolean}									Whether the key is one of a division that is gone: a key that is no division and is not none
	 */
	const divisionLost = function( key ) {
		return typeof key === 'string' && key !== '' && divisionList().some( function( one ) { return one.key === key } ) === false;
	};

	/**
	 *	The options of a choice of a division: none, the divisions in their order, then the keys that no division has but the document or the filter holds
	 *
	 *	@param		{Array}		[kept]						Keys that stay a choice
	 *
	 *	@return		{Array}										[ value, text ] each
	 */
	const divisionChoices = function( kept ) {

		const lost = [];

		( kept || [] ).forEach( function( key ) {
			if( divisionLost( key ) === true && lost.includes( key ) === false )
				lost.push( key );
		} );

		return [ [ '', kit.t( 'division.none' ) ] ].concat( divisionList().map( function( one ) { return [ one.key, one.title ] } ), lost.map( function( key ) { return [ key, divisionWord( key ) ] } ) );
	};

	/**
	 *	Whether an item of the catalogue is offered to a draft of a division: the item is for every division, the draft has none (or is not told one yet) or both name the same key. The same rule as Items::fits() of the server
	 *
	 *	@param		{string}	item						The division of the item
	 *	@param		{string|null}	division		The division of the draft; '' and null are none
	 *
	 *	@return		{boolean}
	 */
	const itemFits = function( item, division ) {
		return item === '' || division === null || division === '' || item === division;
	};

	/**
	 *	What the list and the figures post of the division they are narrowed to
	 *
	 *	@param		{string|null}	key						null for all of them
	 *
	 *	@return		{Object}									{ division } for a key and for none; nothing for all, and nothing where the business has no division
	 */
	const divisionData = function( key ) {
		return key === null || key === undefined || divisionList().length === 0 ? {} : { division : key };
	};

	// --- the money: the arithmetic of the server, in the browser -------------------------------------------------

	const MAX_PRICE = 1000000000;
	const MAX_QTY = 10000000;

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

	// What is invisible and means nothing on paper, which the server takes out of a text when it is saved (Lines::normal()): a text that is nothing else is blank
	const INVISIBLE = /[\u00AD\u200B-\u200D\u2060\uFEFF]/g;

	const blank = function( text ) {
		return phpTrim( String( text ).replace( INVISIBLE, '' ) ) === '';
	};

	const limited = function( value, max ) {
		return value === null || value > BigInt( max ) || value < -BigInt( max ) ? null : Number( value );
	};

	const money = {

		lineAmount : function( qty, price ) { return divide( BigInt( qty ) * BigInt( price ), 1000n ) },
		vat : function( net, rate ) { return divide( BigInt( net ) * BigInt( rate ), 10000n ) },

		/**
		 *	The totals of the lines of a document: net per rate, the VAT of each rate's net and the sums; in small_business and in a reverse charge every rate counts as 0
		 *
		 *	@param		{Array}			lines				Each with qty, price_net and vat_rate
		 *	@param		{string}		vatMode			small_business or regular
		 *	@param		{boolean}		[reverse]
		 *	@param		{Object|null}	[before]			A credit note: the net its invoice has given back before it, per rate - its tax is rounded on that, as the server does it (Finalise::creditVat): the tax of the rate on what was given back
		 *														with it and before it, less the tax of the rate on what was given back before it
		 *
		 *	@return		{Object}									net, vat, gross, rates ([ { rate, net, vat } ], the highest rate first), amounts
		 */
		totals : function( lines, vatMode, reverse, before ) {

			const zero = vatMode === 'small_business' || reverse === true;
			const sums = new Map();
			const amounts = [];

			lines.forEach( function( line ) {

				const amount = money.lineAmount( line.qty, line.price_net );
				const rate = zero === true ? 0 : line.vat_rate;

				amounts.push( amount );
				sums.set( rate, ( sums.get( rate ) ?? 0 ) + amount );
			} );

			const rates = [ ...sums.keys() ].sort( function( a, b ) { return b - a } ).map( function( rate ) {
				const given = before !== undefined && before !== null ? ( before[rate] ?? 0 ) : null;

				return { rate : rate, net : sums.get( rate ), vat : zero === true ? 0 : ( given === null ? money.vat( sums.get( rate ), rate ) : money.vat( given+ sums.get( rate ), rate ) - money.vat( given, rate ) ) };
			} );

			const net = rates.reduce( function( sum, entry ) { return sum+ entry.net }, 0 );
			const vat = rates.reduce( function( sum, entry ) { return sum+ entry.vat }, 0 );

			return { net : net, vat : vat, gross : net+ vat, rates : rates, amounts : amounts };
		},

		/**
		 *	@param		{string}	text					1.234,56 and 1234,56 and 1234.56 and -12,5
		 *
		 *	@return		{number|null}						Cents; null for any other text and for one past the highest price
		 */
		parse : function( text ) { return limited( parseNumber( text, 2 ), MAX_PRICE ) },

		/**
		 *	@param		{string}	text
		 *
		 *	@return		{number|null}						Thousandths; null for any other text and for one past the highest quantity
		 */
		parseQty : function( text ) { return limited( parseNumber( text, 3 ), MAX_QTY ) },

		/**
		 *	What a person typed in a field of a line, read as Lines::amount() reads it: the text without what PHP trim() takes off, then the price or the quantity
		 *
		 *	@param		{string}	text
		 *	@param		{string}	kind					price or qty
		 *
		 *	@return		{number|null}
		 */
		amount : function( text, kind ) { return kind === 'qty' ? money.parseQty( phpTrim( text ) ) : money.parse( phpTrim( text ) ) },

		/**
		 *	A price as it stands in a field: no sign for the groups, the decimal sign of the language of the page - what the server reads back as the same price
		 *
		 *	@param		{number}	cents
		 *
		 *	@return		{string}
		 */
		field : function( cents ) {

			const magnitude = Math.abs( cents );

			return ( cents < 0 ? '-' : '' )+ Math.floor( magnitude / 100 )+ sign()+ String( magnitude % 100 ).padStart( 2, '0' );
		},

		/**
		 *	A quantity as it stands in a field: 1,5 or 2 (1.5 in English), the trailing zeros cut; three decimals are written with a comma, since a dot with three digits is none for the server
		 *
		 *	@param		{number}	thousandths
		 *
		 *	@return		{string}
		 */
		fieldQty : function( thousandths ) {

			const magnitude = Math.abs( thousandths );
			const fraction = String( magnitude % 1000 ).padStart( 3, '0' ).replace( /0+$/, '' );

			// Three decimals behind a dot (0.001) are what the server takes for none: a quantity with them is written with the comma, which is its decimal sign in every language
			return ( thousandths < 0 ? '-' : '' )+ Math.floor( magnitude / 1000 )+ ( fraction === '' ? '' : ( fraction.length === 3 ? ',' : sign() )+ fraction );
		},

		/**
		 *	A quantity as the page says it: the groups and the decimal sign of the language
		 *
		 *	@param		{number}	thousandths
		 *
		 *	@return		{string}
		 */
		qty : function( thousandths ) {

			const magnitude = Math.abs( thousandths );
			const whole = String( Math.floor( magnitude / 1000 ) ).replace( /\B(?=(\d{3})+(?!\d))/g, sign() === ',' ? '.' : ',' );
			const fraction = String( magnitude % 1000 ).padStart( 3, '0' ).replace( /0+$/, '' );

			return ( thousandths < 0 ? '-' : '' )+ whole+ ( fraction === '' ? '' : sign()+ fraction );
		},
	};

	/**
	 *	@return		{string}									The decimal sign of the language of the page
	 */
	const sign = function() {
		return kit.format.locale() === 'de_DE' ? ',' : '.';
	};

	/**
	 *	@param		{number}	cents
	 *
	 *	@return		{string}									The amount with the currency of the settings, as the language of the page writes it
	 */
	const cash = function( cents ) {
		return kit.format.money( cents, own.currency ?? '€' );
	};

	/**
	 *	Take over the currency a part of the package that came with a client names, so that an amount of the part is written in it before the settings are read
	 *
	 *	@param		{Object|null}	part					The part of the documents of a client
	 *
	 *	@return		{void}
	 */
	const adoptPart = function( part ) {

		if( part !== null && typeof part.currency === 'string' )
			own.currency = part.currency;
	};

	/**
	 *	A rate of hundredths of a percent as the page says it
	 *
	 *	@param		{number}	rate
	 *
	 *	@return		{string}
	 */
	const rateOf = function( rate ) {
		return kit.format.rate( rate );
	};

	// --- what a document is called, what it is, what the next step of it is -----------------------------------

	/**
	 *	@return		{number}									The year of the day of the server
	 */
	const thisYear = function() {
		return Number( kit.today().slice( 0, 4 ) );
	};

	/**
	 *	@param		{Object}	doc
	 *
	 *	@return		{string}									Its number; a document without one its title; a draft without either the word for it
	 */
	const docName = function( doc ) {
		return doc.number || doc.title || kit.t( 'state.draft' );
	};

	const isPlain = function( doc ) {
		return PLAIN.includes( doc.category );
	};

	/**
	 *	@param		{Object}	doc
	 *
	 *	@return		{string}									The address of its screen: the editor for a draft, the card for the rest
	 */
	const hashOf = function( doc ) {
		return ( doc.state === 'draft' ? '#draft-' : '#document-' )+ doc.id;
	};

	/**
	 *	@return		{string}									The folder of the site below which /.crm/pdf and /crm/export lie
	 */
	const base = function() {

		const data = kit.data( KEY );

		return data !== null && typeof data.base === 'string' ? data.base : '';
	};

	const pdfUrl = function( doc, saved ) {
		return base()+ '/.crm/pdf/'+ doc.id+ ( saved === true ? '?download=1' : '' );
	};

	const xmlUrl = function( doc ) {
		return base()+ '/.crm/xml/'+ doc.id;
	};

	/**
	 *	@param		{Object}	doc
	 *
	 *	@return		{string}									The name of the stored PDF as the person sees it
	 */
	const docFile = function( doc ) {
		return ( doc.number || doc.category+ '-'+ doc.id )+ '.pdf';
	};

	/**
	 *	@param		{Object}	doc
	 *
	 *	@return		{boolean}									Whether it is an invoice that is asked for and was not paid yet
	 */
	const openInvoice = function( doc ) {
		return doc.category === 'invoice' && [ 'open', 'sent' ].includes( doc.state ) === true;
	};

	/**
	 *	The day of the last payment reminder of an invoice that is still asked for, as the list has it
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{string}									The day (YYYY-MM-DD); '' for an invoice nobody reminded or that is settled
	 */
	const remindedDay = function( doc ) {
		return openInvoice( doc ) === true && typeof doc.reminded_at === 'string' ? doc.reminded_at.slice( 0, 10 ) : '';
	};

	/**
	 *	The state of a document as a badge: an offer past its day or an invoice past its due day says so
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{Object}
	 */
	const stateBadge = function( doc ) {

		if( doc.overdue === true )
			return kit.badge( 'overdue', kit.t( 'state.overdue' ) );

		if( doc.expired === true )
			return kit.badge( 'expired', kit.t( 'state.expired' ) );

		return kit.badge( doc.state, kit.has( 'state.'+ doc.state ) === true ? kit.t( 'state.'+ doc.state ) : doc.state );
	};

	/**
	 *	The small mark that says a reminder went out and the one that says the customer reported a payment
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{Array}
	 */
	const marksOf = function( doc ) {

		const marks = [];

		if( remindedDay( doc ) !== '' )
			marks.push( kit.el( 'span', { class : 'clock', role : 'img', title : kit.t( 'doc.reminded-mark', kit.dmy( remindedDay( doc ) ) ), 'aria-label' : kit.t( 'doc.reminded-mark', kit.dmy( remindedDay( doc ) ) ) } ) );

		if( openInvoice( doc ) === true && typeof doc.paid_notice === 'string' && doc.paid_notice !== '' )
			marks.push( kit.el( 'span', { class : 'pay-icon', role : 'img', title : kit.t( 'doc.payment-mark', kit.dmy( doc.paid_notice ) ), 'aria-label' : kit.t( 'doc.payment-mark', kit.dmy( doc.paid_notice ) ) } ) );

		return marks;
	};

	/**
	 *	The state of a document and its marks, one space between each
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{Array}
	 */
	const badges = function( doc ) {
		return [ stateBadge( doc ) ].concat( marksOf( doc ) ).flatMap( function( one, index ) { return index === 0 ? [ one ] : [ ' ', one ] } );
	};

	const external = function( href, text ) {
		return kit.link( href, text, { target : '_blank', rel : 'noopener' } );
	};

	/**
	 *	@param		{Object}	doc
	 *
	 *	@return		{boolean}									Whether an offer, an invoice or a credit note is finalised: a document with a number and an amount, which can be chosen in the list
	 */
	const selectable = function( doc ) {
		return [ 'offer', 'invoice', 'credit' ].includes( doc.category ) === true && doc.state !== 'draft';
	};

	/**
	 *	@param		{Object}	doc
	 *
	 *	@return		{boolean}									Whether the choice can mark it as paid: an invoice that was sent
	 */
	const payable = function( doc ) {
		return doc.category === 'invoice' && doc.state === 'sent';
	};

	// --- the list: the chips, the search, the order ---------------------------------------------------------------

	const chips = [
		{ key : 'all', test : function() { return true } },
		{ key : 'open', test : function( doc ) { return openInvoice( doc ) === true } },
		{ key : 'overdue', test : function( doc ) { return doc.overdue === true } },
		{ key : 'drafts', test : function( doc ) { return doc.state === 'draft' } },
		{ key : 'offers', test : function( doc ) { return doc.category === 'offer' } },
		{ key : 'offersopen', sparse : true, test : function( doc ) { return doc.category === 'offer' && [ 'open', 'sent' ].includes( doc.state ) === true } },
		{ key : 'accepted', test : function( doc ) { return doc.state === 'accepted' } },
		{ key : 'declined', sparse : true, test : function( doc ) { return doc.state === 'declined' } },
		{ key : 'invoices', test : function( doc ) { return doc.category === 'invoice' || doc.category === 'credit' } },
		{ key : 'plain', test : function( doc ) { return isPlain( doc ) } },
		{ key : 'paid', test : function( doc ) { return doc.state === 'paid' } },
	];

	const sortKeys = {
		number : function( doc ) { return docName( doc ).toLowerCase() },
		client : function( doc ) { return String( doc.client_title ).toLowerCase() },
		project : function( doc ) { return kit.projectText( doc.project, doc.project_title ).toLowerCase() },
		division : function( doc ) { return doc.division === '' ? '' : divisionWord( doc.division ).toLowerCase() },
		date : function( doc ) { return doc.date },
		due : function( doc ) { return doc.due_date || doc.valid_until || '' },
		gross : function( doc ) { return doc.gross },
	};

	/**
	 *	The rows the list shows: the chip, then the search, then the order
	 *
	 *	@param		{Array}		docs
	 *	@param		{Object}	filter					chip, q, sort, dir
	 *
	 *	@return		{Array}
	 */
	const visible = function( docs, filter ) {

		const chip = chips.find( function( one ) { return one.key === filter.chip } ) || chips[0];
		const query = filter.q.trim().toLowerCase();
		const key = sortKeys[filter.sort] || sortKeys.date;

		const rows = docs.filter( chip.test ).filter( function( doc ) {
			return query === '' || ( docName( doc )+ ' '+ doc.title+ ' '+ doc.client_title+ ' '+ doc.project_title+ ' '+ kit.projectLabel( doc.project )+ ' '+ kit.t( 'category.'+ doc.category ) ).toLowerCase().includes( query );
		} );

		rows.sort( function( a, b ) {

			const left = key( a );
			const right = key( b );
			// The name of a project is sorted by its number, so that P-9999 comes before P-10000
			const order = typeof left === 'string' ? left.localeCompare( right, 'de', filter.sort === 'project' ? { numeric : true } : undefined ) : left - right;

			return order !== 0 ? order * filter.dir : b.id - a.id;
		} );

		return rows;
	};

	// --- the draft: the lines as they are typed, the sums, what is posted ---------------------------------------

	/**
	 *	@param		{number}	[days]
	 *	@param		{string}	day							Y-m-d
	 *
	 *	@return		{string}									The day a number of days after it, Y-m-d; '' where the setting is none
	 */
	const daysAfter = function( day, days ) {

		if( Number( days ) > 0 !== true )
			return '';

		const at = new Date( day+ 'T12:00:00' );

		at.setDate( at.getDate()+ Number( days ) );

		return kit.today( at );
	};

	/**
	 *	The item of the catalogue the Enter of the search field takes: the one whose title is the text, else the first whose title begins with it, else the first that holds it
	 *
	 *	@param		{Array}		items						The active items of the catalogue
	 *	@param		{string}	typed
	 *
	 *	@return		{Object|undefined}
	 */
	const firstItem = function( items, typed ) {

		const wanted = String( typed ).trim().toLowerCase();

		if( wanted === '' )
			return undefined;

		const lower = function( item ) { return String( item.title ).toLowerCase() };

		return items.find( function( one ) { return lower( one ) === wanted } )
			?? items.find( function( one ) { return lower( one ).startsWith( wanted ) } )
			?? items.find( function( one ) { return lower( one ).includes( wanted ) } );
	};

	/**
	 *	One line of the editor, as the person types it: the quantity and the price are the text of the fields
	 *
	 *	@param		{Object}	[line]					A line of a document
	 *	@param		{number}	[rate]
	 *
	 *	@return		{Object}
	 */
	const lineOf = function( line, rate ) {

		if( line === undefined )
			return { title : '', description : '', unit : '', unit_code : '', qty : '1', price : '', vat_rate : rate || 0 };

		return { title : line.title, description : line.description, unit : line.unit, unit_code : line.unit_code, qty : money.fieldQty( line.qty ), price : money.field( line.price_net ), vat_rate : line.vat_rate };
	};

	/**
	 *	What a line is worth for the sums: a field that is no number counts 0 and says so
	 *
	 *	@param		{Object}	line
	 *
	 *	@return		{Object}									qty, price_net, vat_rate and valid
	 */
	const valuesOf = function( line ) {

		const qty = money.amount( line.qty, 'qty' );
		const price = money.amount( line.price, 'price' );

		return { qty : qty === null ? 0 : qty, price_net : price === null ? 0 : price, vat_rate : line.vat_rate, valid : qty !== null && price !== null };
	};

	/**
	 *	@param		{Object}	draft
	 *
	 *	@return		{Object}									The totals of its lines, as Money has them
	 */
	const totalsOf = function( draft ) {
		return money.totals( draft.lines.map( valuesOf ), draft.vat_mode, draft.reverse_charge === true && draft.vat_mode === 'regular', draft.category === 'credit' ? draft.before ?? null : null );
	};

	/**
	 *	@param		{Array|Object|null|undefined}	given		What the server says its invoice has given back: an object per rate, an empty list for none, null for a document that is no credit note
	 *
	 *	@return		{Object|null}
	 */
	const beforeOf = function( given ) {
		return given === undefined || given === null ? null : ( Array.isArray( given ) === true ? {} : given );
	};

	/**
	 *	A draft of the editor for a document that is a draft
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{Object}
	 */
	const draftOf = function( doc ) {

		return {
			id : doc.id, category : doc.category, vat_mode : doc.vat_mode, client_id : String( doc.client_id ), parent_id : doc.parent_id === null ? '' : String( doc.parent_id ),
			date : doc.date, due_date : doc.due_date || '', valid_until : doc.valid_until || '', period_from : doc.period_from || '', period_to : doc.period_to || '',
			template_key : doc.template_key, inputs : Object.assign( {}, doc.inputs ), reverse_charge : doc.reverse_charge === true, title : doc.title, notes : doc.notes, project : doc.project || '',
			buyer_reference : doc.buyer_reference || '', erechnung : doc.erechnung || null, division : typeof doc.division === 'string' ? doc.division : '', divisionChosen : false,
			lines : doc.lines.map( function( line ) { return lineOf( line ) } ), updated : doc.updated, version : doc.version ?? 0, dirty : false, rev : 0, before : null, templates : [],
		};
	};

	/**
	 *	The mark of a new draft: 32 hexadecimal characters that are made once, when the editor of the draft is opened, and posted with every save of the draft until an answer has said which document it is. A save whose answer was lost is stored all the same;
	 *	the server makes a draft once for a mark, so that the save that follows meets it and makes no second one. A browser without a source of random numbers has no mark: the draft is saved, as it is saved by a server that does not know the mark, and what was lost is made twice
	 *
	 *	@return		{string}
	 */
	const newMark = function() {

		if( wn.crypto === undefined || wn.crypto === null || typeof wn.crypto.getRandomValues !== 'function' )
			return '';

		let mark = '';

		Array.from( wn.crypto.getRandomValues( new Uint8Array( 16 ) ) ).forEach( function( byte ) { mark += ( byte < 16 ? '0' : '' )+ byte.toString( 16 ) } );

		return mark;
	};

	/**
	 *	A draft of the editor for a document that is not made yet
	 *
	 *	@param		{string}	category
	 *	@param		{Object}	settings
	 *	@param		{string}	[offer]					For a contract: the offer it hangs on
	 *
	 *	@return		{Object}
	 */
	const draftNew = function( category, settings, offer ) {

		const day = kit.today();

		return {
			id : 0, category : category, vat_mode : settings.vat_mode, client_id : '', parent_id : offer || '', date : day,
			due_date : category === 'invoice' ? daysAfter( day, settings.payment_days ) : '', valid_until : category === 'offer' ? daysAfter( day, settings.offer_days ) : '',
			period_from : '', period_to : '', template_key : '', inputs : {}, reverse_charge : false, title : '', notes : '', project : '', buyer_reference : '', erechnung : null, division : null, divisionChosen : false,
			lines : [], updated : '', version : 0, dirty : false, rev : 0, before : null, templates : [], mark : newMark(),
		};
	};

	/**
	 *	The template a draft starts with, so that the field is not left empty for the person to fill: the only template of the kind; else the one the newest document of the same kind (an invoice and a credit note
	 *	are two) and the same client was made with, of the division of the draft first where it has one, as long as it is one of the templates; else the template the setup made for the kind; else none
	 *
	 *	@param		{Object}	draft						category, client_id, division (null where the draft has none yet: the division is the server's to give)
	 *	@param		{Array}		templates				The templates of the kind, each with its key
	 *	@param		{Array}		documents				The documents of the list, each with id, category, client_id and template_key
	 *	@param		{string}	standard				The key of the template the setup made for the kind; '' for none
	 *
	 *	@return		{string}									The key; '' for none
	 */
	const templateFor = function( draft, templates, documents, standard ) {

		if( templates.length === 1 )
			return templates[0].key;

		const keys = templates.map( function( one ) { return one.key } );
		const mine = draft.client_id === '' ? [] : documents.filter( function( row ) {
			return row.category === draft.category && String( row.client_id ) === draft.client_id && typeof row.template_key === 'string' && keys.includes( row.template_key );
		} ).sort( function( a, b ) { return b.id - a.id } );

		// The newest of the same division is looked at before the others
		const alike = typeof draft.division === 'string' ? mine.filter( function( row ) { return ( row.division ?? '' ) === draft.division } ) : [];

		if( alike.length > 0 )
			return alike[0].template_key;

		if( mine.length > 0 )
			return mine[0].template_key;

		return keys.includes( standard ) ? standard : '';
	};

	/**
	 *	What the endpoint is posted to save a draft
	 *
	 *	@param		{Object}	draft
	 *
	 *	@return		{Object}
	 */
	const payloadOf = function( draft ) {

		const names = ( draft.templates.find( function( one ) { return one.key === draft.template_key } ) || { inputs : [] } ).inputs.map( function( input ) { return input.name } );
		const inputs = {};

		names.forEach( function( name ) { inputs[name] = draft.inputs[name] ?? '' } );

		const data = { date : draft.date, template_key : draft.template_key, inputs : inputs, project : draft.project };

		// A draft is written from the version that was read: the server refuses the write of one that was written since
		if( draft.id !== 0 ) {
			data.id = String( draft.id );
			data.version = String( draft.version );
		}
		else {
			data.category = draft.category;

			if( typeof draft.mark === 'string' && draft.mark !== '' )
				data.mark = draft.mark;
		}

		if( draft.category === 'contract' )
			data.parent_id = draft.parent_id;
		else
			data.client_id = draft.client_id;

		// The division is posted where the person chose it: a draft that is not told one follows its project and its client, which is the server's rule; a credit note has its invoice's
		if( draft.divisionChosen === true && draft.category !== 'credit' && typeof draft.division === 'string' )
			data.division = draft.division;

		if( isPlain( draft ) === true ) {
			data.title = draft.title;
			return data;
		}

		data.period_from = draft.period_from;
		data.period_to = draft.period_to;
		data.reverse_charge = draft.reverse_charge === true && draft.vat_mode === 'regular';

		if( draft.category === 'invoice' )
			data.due_date = draft.due_date;

		if( draft.category === 'offer' )
			data.valid_until = draft.valid_until;

		data.lines = draft.lines.map( function( line ) {
			return { title : line.title, description : line.description, unit : line.unit, unit_code : line.unit_code, qty : line.qty, price : line.price, vat_rate : line.vat_rate };
		} );

		if( REFERENCING.includes( draft.category ) === true )
			data.buyer_reference = draft.buyer_reference;

		return data;
	};

	/**
	 *	Whether a document as the server stores it is what a save posted: the same fields, each taken as the server takes it - a text without the characters that show nothing and in the normal form C, a title, a line text and a buyer reference trimmed as well, an input
	 *	not (the server keeps the blanks at the ends of an input), a number by what it is worth. A save whose answer was lost is stored all the same, and the next save meets it as if it were the write of another window; this tells the one from the other. Where it cannot say that they are the same, they are not
	 *
	 *	@param		{Object}	stored					The document of the answer of the server
	 *	@param		{Object|null}	sent				What payloadOf() gave for the save
	 *	@param		{Array}		templates				The templates of the draft, which say its inputs
	 *
	 *	@return		{boolean}
	 */
	const holds = function( stored, sent, templates ) {

		if( sent === null || stored === null || typeof stored !== 'object' || Array.isArray( stored.lines ) === false || ( stored.inputs !== null && typeof stored.inputs !== 'object' ) )
			return false;

		const mine = Object.assign( draftOf( stored ), { templates : templates, divisionChosen : true } );
		const theirs = payloadOf( mine );
		const kept = function( value ) { return String( value ?? '' ).replace( INVISIBLE, '' ).normalize( 'NFC' ) };
		const plain = function( value ) { return phpTrim( kept( value ) ) };

		return Object.keys( sent ).every( function( key ) {

			if( key === 'id' || key === 'version' || key === 'mark' )
				return true;

			// The kind of a draft is what it was made with
			if( key === 'category' )
				return stored.category === sent.category;

			if( key === 'lines' )
				return Array.isArray( theirs.lines ) === true && theirs.lines.length === sent.lines.length && sent.lines.every( function( line, at ) {

					const other = theirs.lines[at];
					const a = valuesOf( line );
					const b = valuesOf( other );

					// A reverse charge takes the rate of every line to nothing, whatever the line says
					return a.valid === true && b.valid === true && a.qty === b.qty && a.price_net === b.price_net && ( sent.reverse_charge === true || line.vat_rate === other.vat_rate )
						&& [ 'title', 'description', 'unit', 'unit_code' ].every( function( field ) { return plain( line[field] ) === plain( other[field] ) } );
				} );

			if( key === 'inputs' )
				return Object.keys( sent.inputs ).every( function( name ) { return kept( sent.inputs[name] ) === kept( ( theirs.inputs || {} )[name] ) } );

			if( typeof sent[key] === 'boolean' )
				return sent[key] === theirs[key];

			return plain( sent[key] ) === plain( theirs[key] );
		} );
	};

	/**
	 *	Whether a draft is whole enough to be saved without a word of the server: a client (or the offer), a title or lines whose fields are filled and are numbers. It decides whether the editor saves by itself
	 *	when a field is left
	 *
	 *	@param		{Object}	draft
	 *
	 *	@return		{boolean}
	 */
	const ready = function( draft ) {

		if( draft.category === 'contract' ? draft.parent_id === '' : draft.client_id === '' )
			return false;

		if( isPlain( draft ) === true )
			return blank( draft.title ) === false;

		return draft.lines.every( function( line ) { return blank( line.title ) === false && valuesOf( line ).valid === true && valuesOf( line ).qty !== 0 } );
	};

	/**
	 *	The year of a date that lies in a year that is over: the year the person is asked to confirm before the document is written into it
	 *
	 *	@param		{string}	date						Y-m-d
	 *	@param		{string}	today						Y-m-d
	 *
	 *	@return		{number}									0 for a date of this year or a later one
	 */
	const overYear = function( date, today ) {

		const year = Number( String( date ).slice( 0, 4 ) );

		return Number.isInteger( year ) === true && year >= 2000 && year < Number( String( today ).slice( 0, 4 ) ) ? year : 0;
	};

	// --- the page: loading, the data that comes with a list -----------------------------------------------------

	/**
	 *	Take over what an answer of the package says of the settings the amounts are written by
	 *
	 *	@param		{Object}	body						An answer with settings
	 *
	 *	@return		{void}
	 */
	const adopt = function( body ) {

		if( body !== null && typeof body === 'object' && body.settings !== null && typeof body.settings === 'object' && typeof body.settings.currency === 'string' )
			own.currency = body.settings.currency;
	};

	/**
	 *	The sentence of a refusal for a failure the page has no field for
	 *
	 *	@param		{Object}	inner
	 *
	 *	@return		{Object}
	 */
	const crumbOf = function( inner, text ) {
		return inner.crumb( '#documents', kit.t( 'doc.title' ), text );
	};

	/**
	 *	The menu that makes a new document
	 *
	 *	@param		{string}	label
	 *	@param		{number}	[client]				The client the document is for: it is chosen in the editor, and a contract - which follows its offer - is not offered
	 *	@param		{string}	[project]				The project the document is for, which the editor starts with
	 *
	 *	@return		{Object}
	 */
	const newMenu = function( label, client, project ) {

		const items = [];

		NEW_KINDS.forEach( function( kind ) {

			if( client !== undefined && kind === 'contract' )
				return;

			if( client === undefined && kind === 'contract' )
				items.push( 'sep' );

			items.push( { label : kit.t( 'doc.new-'+ kind ), run : function() { wn.location.hash = '#new-'+ kind+ ( client === undefined ? '' : '-k'+ client+ ( project === undefined || project === '' ? '' : '-p'+ project ) ) } } );
		} );

		return kit.menu( { label : label, button : 'primary', items : items } );
	};

	/**
	 *	The row of the pages of the documents: the list, the figures and the settings
	 *
	 *	@param		{string}	current					list, figures or settings
	 *
	 *	@return		{Object}
	 */
	const strip = function( current ) {

		return kit.el( 'div', { class : 'tabs top', role : 'tablist', id : 'documents-views' }, [ [ 'list', '#documents' ], [ 'figures', '#documents/figures' ], [ 'settings', '#documents/settings' ] ].map( function( one ) {
			return kit.el( 'a', { href : one[1], role : 'tab', class : current === one[0] ? 'on' : '', 'aria-selected' : current === one[0] ? 'true' : 'false', dataset : { view : one[0] }, text : kit.t( 'doc.view-'+ one[0] ) } );
		} ) );
	};

	// --- the list ------------------------------------------------------------------------------------------------------

	/**
	 *	Bring the chosen pill of a row that scrolls into the middle of the row, so that the phone shows where the filter stands
	 *
	 *	@param		{Object}	row
	 *
	 *	@return		{void}
	 */
	const showChosen = function( row ) {

		const on = row.querySelector( '.on' );

		if( on !== null && typeof on.offsetLeft === 'number' )
			row.scrollLeft = Math.max( 0, on.offsetLeft - ( row.clientWidth - on.offsetWidth ) / 2 );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Object}	where						chip: the chip the address names, '' for none
	 *
	 *	@return		{void}
	 */
	// The list of every year is the year -1 of the filter; the server is asked with no year then
	const ALL_YEARS = -1;

	const yearOf = function( filter ) {
		return filter.year === ALL_YEARS ? {} : { year : String( filter.year ) };
	};

	/**
	 *	The list and the figures start from the division the switch of the surface stands on: the first time one of them is drawn the filter takes it, and after that a choice of the switch puts it there (see the listener at the end).
	 *	A filter that a person set on the list is the list's own until the next choice of the switch
	 *
	 *	@return		{void}
	 */
	const seedDivision = function() {

		if( own.divided !== true ) {
			own.divided = true;
			own.filter.division = crm.division.get();
		}
	};

	const list = function( inner, where ) {

		const filter = own.filter;

		if( where.chip !== '' ) {
			filter.chip = where.chip;
			filter.page = 1;
		}

		if( where.all === true )
			filter.year = ALL_YEARS;

		if( where.year !== undefined )
			filter.year = where.year;

		if( filter.year === 0 )
			filter.year = thisYear();

		seedDivision();
		inner.loading();

		inner.api( 'crm-documents/list', Object.assign( yearOf( filter ), divisionData( filter.division ) ) ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'doc.error-load', function() { inner.route() } );
				return;
			}

			adopt( answer.body );
			own.picks = [];
			drawList( inner, answer.body );
		} );
	};

	/**
	 *	Run one of the single steps on each document of a choice, one after the other, and say how far it is in the toast. A session that ended or a token that went stale stops the run (the page says so itself);
	 *	a document the server refuses is named with the sentence of its refusal and the run goes on
	 *
	 *	@param		{Object}	inner
	 *	@param		{Array}		docs
	 *	@param		{string}	action
	 *	@param		{Object}	data						The fields beside the id
	 *	@param		{string}	fallback				The word for what failed
	 *
	 *	@return		{Promise}									done, refused ([ name, sentence ]), skipped (the names of those that were not tried because the run stopped)
	 */
	const runChosen = function( inner, docs, action, data, fallback ) {

		const result = { done : [], refused : [], skipped : [] };
		let halted = false;

		return docs.reduce( function( chain, doc, at ) {
			return chain.then( function() {

				if( halted === true ) {
					result.skipped.push( docName( doc ) );
					return null;
				}

				kit.toast( kit.t( 'doc.select-progress', at + 1, docs.length ) );

				return inner.api( action, Object.assign( { id : String( doc.id ) }, data ) ).then( function( answer ) {

					if( answer.ok === true )
						result.done.push( doc );
					else
						result.refused.push( [ docName( doc ), kit.errorText( answer, fallback ) ] );

					if( answer.handled === true )
						halted = true;
				} );
			} );
		}, Promise.resolve() ).then( function() { return result } );
	};

	/**
	 *	The list read again after a run: the choice keeps the documents that were refused, the others are done with
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	result					As runChosen() has it
	 *	@param		{string}	said						The sentence for the toast
	 *
	 *	@return		{Promise}
	 */
	const afterChosen = function( inner, result, said ) {

		own.picks = own.picks.filter( function( id ) { return result.done.some( function( doc ) { return doc.id === id } ) === false } );

		const skipped = result.skipped.length === 0 ? '' : kit.t( 'doc.select-skipped', result.skipped.length > 3 ? kit.t( 'doc.select-more', result.skipped.slice( 0, 3 ).join( ', ' ), result.skipped.length - 3 ) : result.skipped.join( ', ' ) );

		kit.toast( ( said+ ' '+ kit.refusedText( result.refused )+ ' '+ skipped ).replace( /\s+/g, ' ' ).trim(), result.refused.length > 0 || result.skipped.length > 0 );

		// More than the toast names: the whole list, in a dialog of its own
		if( result.refused.length > 3 )
			kit.dialog( { title : kit.t( 'doc.select-failed-title' ), text : kit.t( 'doc.select-failed-text' ), facts : result.refused, close : true } );

		kit.refresh();

		return inner.api( 'crm-documents/list', Object.assign( yearOf( own.filter ), divisionData( own.filter.division ) ) ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok === true ) {
				adopt( answer.body );
				drawList( inner, answer.body );
			}
			else
				inner.failed( answer, 'doc.error-load' );
		} );
	};

	/**
	 *	The bar over the list while documents are chosen: how many and what they come to, and the three things that can be done with them - each runs the single steps of the documents it fits one after the
	 *	other - and the way to let go of the choice
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						The answer of the list
	 *	@param		{Function}	chosen					The documents that are chosen
	 *	@param		{Function}	again						Draws the list again
	 *
	 *	@return		{Object}									bar, sync() and release
	 */
	const selectionBar = function( inner, body, chosen, again ) {

		const status = kit.el( 'span', { class : 'state-note', id : 'selection-status', role : 'status' } );

		const paid = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'selection-paid', on : { click : function() {

			const docs = chosen().filter( payable );
			const left = chosen().length - docs.length;

			kit.dialog( { title : kit.t( 'doc.select-paid-title' ), text : ( docs.length === 1 ? kit.t( 'doc.select-paid-text-one' ) : kit.t( 'doc.select-paid-text', docs.length ) )+ ( left > 0 ? ' '+ ( left === 1 ? kit.t( 'doc.select-paid-skipped-one' ) : kit.t( 'doc.select-paid-skipped', left ) ) : '' ), yes : kit.t( 'doc.select-paid-yes' ),
				fields : [ { name : 'date', label : kit.t( 'doc.select-paid-date' ), type : 'date', value : kit.today() } ] } ).then( function( values ) {

				if( values === null || inner.alive() !== true )
					return null;

				return runChosen( inner, docs, 'crm-documents/state', Object.assign( { state : 'paid' }, values.date === '' ? {} : { date : values.date } ), 'doc.error-state' ).then( function( result ) {
					return afterChosen( inner, result, kit.t( docs.length === 1 ? 'doc.select-paid-done-one' : 'doc.select-paid-done', result.done.length, docs.length ) );
				} );
			} );
		} } } );

		const remind = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'selection-remind', on : { click : function() {

			const docs = chosen().filter( function( doc ) { return doc.overdue === true } );

			kit.ask( { title : kit.t( 'doc.remind-title' ), text : docs.length === 1 ? kit.t( 'doc.select-remind-text-one' ) : kit.t( 'doc.select-remind-text', docs.length ), yes : kit.t( 'doc.remind-yes' ) } ).then( function( yes ) {

				if( yes !== true || inner.alive() !== true )
					return null;

				return runChosen( inner, docs, 'crm-documents/remind', { notify : false }, 'doc.error-remind' ).then( function( result ) {
					return afterChosen( inner, result, kit.t( docs.length === 1 ? 'doc.select-remind-done-one' : 'doc.select-remind-done', result.done.length, docs.length ) );
				} );
			} );
		} } } );

		const pdfs = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'selection-pdfs', on : { click : function() {

			const docs = chosen();

			if( docs.length > body.export.limit ) {
				kit.toast( kit.t( 'doc.export-zip-many', body.export.limit ), true );
				return;
			}

			kit.saveFrom( base()+ '/crm/export/documents.zip?ids='+ docs.map( function( doc ) { return doc.id } ).join( ',' ) );
		} } } );

		const release = kit.el( 'button', { type : 'button', class : 'btn sm quiet', id : 'selection-clear', text : kit.t( 'doc.select-clear' ), on : { click : function() {
			own.picks = [];
			again();
		} } } );
		const bar = kit.el( 'div', { class : 'actions selection', id : 'selection', hidden : true }, status, paid, remind, pdfs, release );

		const sync = function() {

			const docs = chosen();
			const toPay = docs.filter( payable ).length;
			const toChase = docs.filter( function( doc ) { return doc.overdue === true } ).length;

			bar.hidden = docs.length === 0;
			status.textContent = kit.t( 'doc.select-status', docs.length, cash( docs.reduce( function( sum, doc ) { return sum+ doc.open }, 0 ) ) );
			paid.textContent = kit.t( 'doc.select-paid', toPay );
			paid.disabled = toPay === 0;
			remind.textContent = kit.t( 'doc.select-remind', toChase );
			remind.disabled = toChase === 0;
			pdfs.textContent = kit.t( 'doc.select-pdfs', docs.length );
			pdfs.disabled = body.export.zip !== true;
		};

		return { bar : bar, sync : sync };
	};

	/**
	 *	The links to what the accountant takes: the documents of the year as a CSV, the PDF files as a ZIP - without the extension of PHP the ZIP says why it is not there
	 *
	 *	@param		{Object}	body
	 *	@param		{number}	year
	 *
	 *	@return		{Array}
	 */
	const handedOver = function( body, year ) {

		// The accountant takes a year at a time: the list of every year says so
		if( year === ALL_YEARS )
			return [ kit.el( 'span', { class : 'state-note', id : 'export-all-years', text : kit.t( 'doc.export-all-years' ) } ) ];

		return [
			kit.el( 'a', { class : 'btn sm', id : 'export-csv', href : base()+ '/crm/export/documents.csv?year='+ year, download : '', text : kit.t( 'doc.export-csv' ) } ),
			body.export.zip !== true ? kit.el( 'span', { class : 'state-note', id : 'export-zip-off', text : kit.t( 'doc.export-zip-off' ) } )
				: ( body.export.files > 0 ? kit.el( 'a', { class : 'btn sm', id : 'export-zip', href : base()+ '/crm/export/documents-'+ year+ '.zip', download : '', text : kit.t( 'doc.export-zip' ) } ) : kit.el( 'span', { class : 'state-note', id : 'export-zip-empty', text : kit.t( 'doc.export-zip-empty' ) } ) ),
		];
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-documents/list has it
	 *
	 *	@return		{void}
	 */
	const drawList = function( inner, body ) {

		const filter = own.filter;
		const docs = body.documents;
		const rows = visible( docs, filter );
		const pages = Math.max( 1, Math.ceil( rows.length / kit.PAGE_SIZE ) );

		filter.page = Math.min( Math.max( 1, filter.page ), pages );

		const shown = rows.slice( ( filter.page - 1 ) * kit.PAGE_SIZE, filter.page * kit.PAGE_SIZE );
		// What is open is the figure of the server - the gross less the credit notes, never below nothing - in the chips that are about what is owed; the other lists add up what the documents amount to
		const owing = filter.chip === 'open' || filter.chip === 'overdue';
		const sum = rows.reduce( function( total, doc ) { return total+ ( owing === true ? doc.open : ( isPlain( doc ) === true ? 0 : doc.gross ) ) }, 0 );
		const years = body.years.slice();
		const redraw = function( typing ) { inner.keepSearch( function() { drawList( inner, body ) }, typing ) };
		// The column and the filter of the division are there where the business has divisions. The keys that documents hold and no division has are choices of the filter as well: the list is read for one division, so the keys the page has
		// seen stay choices - a list that was narrowed to another division does not hold the documents of that key
		const divided = divisionList().length > 0 ? 1 : 0;

		docs.forEach( function( doc ) {
			if( divisionLost( doc.division ) === true && own.lost.includes( doc.division ) === false )
				own.lost.push( doc.division );
		} );

		const orphans = divided === 0 ? [] : own.lost.concat( filter.division === null ? [] : [ filter.division ] );

		if( filter.year !== ALL_YEARS && years.includes( filter.year ) === false )
			years.push( filter.year );

		years.sort( function( a, b ) { return b - a } );

		const heading = function( key, label, right ) { return inner.sortHead( filter, key, label, right, redraw, key === 'date' ? -1 : 1 ) };

		// What can be chosen is a document with a number and an amount; the choice is held over the search, the chips and the pages, and counts for the documents it names
		const known = new Map( docs.map( function( doc ) { return [ doc.id, doc ] } ) );

		own.picks = own.picks.filter( function( id ) { return known.has( id ) === true && selectable( known.get( id ) ) === true } );

		const chosen = function() { return own.picks.map( function( id ) { return known.get( id ) } ); };
		const takeable = rows.filter( selectable );
		const selection = selectionBar( inner, body, chosen, function() { redraw( false ) } );
		const boxes = [];
		const stop = function( event ) { event.stopPropagation() };

		const allChecked = function() { return takeable.length > 0 && takeable.every( function( one ) { return own.picks.includes( one.id ) } ) };

		const pick = function( id, on ) {
			own.picks = own.picks.filter( function( one ) { return one !== id } ).concat( on === true ? [ id ] : [] );
		};

		const all = kit.el( 'input', { type : 'checkbox', id : 'pick-all', 'aria-label' : kit.t( 'doc.select-pick-all' ), on : { change : function( event ) {

			takeable.forEach( function( doc ) { pick( doc.id, event.target.checked === true ) } );
			boxes.forEach( function( box ) { box.checked = own.picks.includes( Number( box.dataset.pick ) ) } );
			all.checked = allChecked();
			selection.sync();
		} } } );

		const body_ = kit.el( 'tbody', {}, shown.length === 0
			? kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : String( 10 + divided ), class : 'muted', text : docs.length === 0 ? kit.t( 'doc.list-empty' ) : kit.t( 'doc.list-none' ) } ) )
			: shown.map( function( doc ) {

				const file = doc.state === 'draft' ? base()+ '/crm/preview/'+ doc.id : pdfUrl( doc );
				let box = null;

				if( selectable( doc ) === true ) {

					box = kit.el( 'input', { type : 'checkbox', checked : own.picks.includes( doc.id ), 'aria-label' : kit.t( 'doc.select-pick', docName( doc ) ), dataset : { pick : doc.id }, on : { change : function( event ) {
						pick( doc.id, event.target.checked === true );
						all.checked = allChecked();
						selection.sync();
					} } } );

					boxes.push( box );
				}

				return kit.el( 'tr', { dataset : { id : doc.id }, on : { click : function() { wn.location.hash = hashOf( doc ) } } },
					kit.el( 'td', { class : 'pick', on : { click : stop } }, box === null ? null : kit.el( 'label', { class : 'hit' }, box ) ),
					kit.el( 'td', { class : 'num', title : docName( doc ) }, kit.link( hashOf( doc ), docName( doc ) ) ),
					kit.el( 'td', { text : kit.t( 'category.'+ doc.category ) } ),
					kit.el( 'td', { title : doc.client_title, text : doc.client_title } ),
					kit.el( 'td', { title : kit.projectText( doc.project, doc.project_title ) }, doc.project === '' ? kit.el( 'span', { class : 'muted', text : '–' } ) : [ doc.project_title === '' ? null : [ kit.projectNo( doc.project ), ' ' ], kit.link( '#project-'+ doc.project, doc.project_title !== '' ? doc.project_title : kit.projectLabel( doc.project ), { on : { click : stop } } ) ] ),
					divided === 0 ? null : kit.el( 'td', { class : doc.division === '' ? 'muted' : null, text : doc.division === '' ? '–' : divisionWord( doc.division ) } ),
					kit.el( 'td', { text : kit.dmy( doc.date ) } ),
					kit.el( 'td', { class : doc.overdue === true ? 'bad' : 'muted', dataset : { label : kit.t( doc.due_date ? 'doc.field-due' : 'doc.field-valid' ) }, text : kit.dmy( doc.due_date || doc.valid_until ) } ),
					kit.el( 'td', { class : 'r num' }, isPlain( doc ) === true ? kit.el( 'span', { class : 'muted', text : '–' } ) : [ cash( doc.gross ), doc.credited > 0 && doc.open !== doc.gross ? kit.el( 'span', { class : 'open-left', title : kit.t( 'doc.open-after-credit' ), text : kit.t( 'doc.open-left', cash( doc.open ) ) } ) : null ] ),
					kit.el( 'td', {}, badges( doc ) ),
					kit.el( 'td', { class : 'r' }, kit.el( 'a', { class : 'btn sm quiet', href : file, target : '_blank', rel : 'noopener', text : kit.t( 'doc.list-pdf' ), on : { click : stop } } ) ) );
			} ) );

		const table = kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl' },
			kit.el( 'thead', {}, kit.el( 'tr', {}, kit.el( 'th', { scope : 'col', class : 'pick' }, kit.el( 'label', { class : 'hit' }, all, kit.el( 'span', { class : 'pick-word', 'aria-hidden' : 'true', text : kit.t( 'doc.select-all' ) } ) ) ), heading( 'number', kit.t( 'column.number' ) ), kit.el( 'th', { scope : 'col', text : kit.t( 'doc.column-category' ) } ), heading( 'client', kit.t( 'column.client' ) ), heading( 'project', kit.t( 'doc.column-project' ) ), divided === 0 ? null : heading( 'division', kit.t( 'column.division' ) ), heading( 'date', kit.t( 'doc.column-date' ) ), heading( 'due', kit.t( 'doc.column-due' ) ), heading( 'gross', kit.t( 'doc.column-gross' ), true ), kit.el( 'th', { scope : 'col', text : kit.t( 'column.state' ) } ), kit.el( 'th', { scope : 'col' } ) ) ),
			body_,
			kit.el( 'tfoot', {}, kit.el( 'tr', {}, kit.el( 'td', { colspan : String( 7 + divided ), text : kit.t( owing === true ? 'doc.list-sum-open' : 'doc.list-sum' ) } ), kit.el( 'td', { class : 'r num', id : 'sum', text : cash( sum ) } ), kit.el( 'td', { colspan : '2' } ) ) ) ) );

		const pager = inner.pagerOf( filter, pages, redraw );

		// A pill that is about what the customers did - declined offers - is there while it has a document or is the one chosen
		const tabs = kit.el( 'div', { class : 'tabs top', role : 'tablist', id : 'documents-chips' }, chips.filter( function( chip ) {
			return chip.sparse !== true || filter.chip === chip.key || docs.some( chip.test ) === true;
		} ).map( function( chip ) {
			return kit.el( 'button', { type : 'button', role : 'tab', 'aria-selected' : filter.chip === chip.key ? 'true' : 'false', class : filter.chip === chip.key ? 'on' : '', dataset : { chip : chip.key }, on : { click : function() {
				filter.chip = chip.key;
				filter.page = 1;
				redraw( false );
			} } }, kit.t( 'doc.chip-'+ chip.key ), kit.el( 'span', { class : 'n', text : String( docs.filter( chip.test ).length ) } ) );
		} ) );

		const year = kit.el( 'select', { id : 'year', 'aria-label' : kit.t( 'doc.list-year' ), value : String( filter.year ), on : { change : function( event ) {
			filter.year = Number( event.target.value );
			filter.page = 1;
			inner.route();
		} } }, [ kit.el( 'option', { value : String( ALL_YEARS ), text : kit.t( 'doc.list-year-all' ) } ) ].concat( years.filter( function( one ) { return one !== ALL_YEARS } ).map( function( one ) { return kit.el( 'option', { value : String( one ), text : String( one ) } ) } ) ) );

		// The documents of one division: the filter is the server's (a request of its own), so that a choice reads the list anew
		const division = divided === 0 ? null : kit.el( 'select', { id : 'd-division', 'aria-label' : kit.t( 'column.division' ), value : filter.division === null ? DIVISION_ALL : filter.division, on : { change : function( event ) {
			filter.division = event.target.value === DIVISION_ALL ? null : event.target.value;
			filter.page = 1;

			// The list is read and drawn anew: the choice that was made with the keyboard is still the one the focus is on
			own.refocus = 'd-division';
			inner.route();
		} } }, kit.el( 'option', { value : DIVISION_ALL, text : kit.t( 'division.all' ) } ), divisionChoices( orphans ).map( function( choice ) { return kit.el( 'option', { value : choice[0], text : choice[1] } ) } ) );

		inner.reveal();

		inner.main.appendChild( inner.head( kit.t( 'doc.title' ), kit.el( 'span', { class : 'sub', text : kit.t( 'doc.list-count', rows.length, docs.length ) } ), kit.el( 'span', { class : 'grow' } ),
			inner.search( kit.t( 'doc.search' ), filter.q, { input : function( event ) {
				filter.q = event.target.value;
				filter.page = 1;
				redraw( true );
			} } ), newMenu( kit.t( 'doc.new' ) ) ) );
		inner.main.appendChild( strip( 'list' ) );
		inner.main.appendChild( kit.el( 'div', { class : 'toolbar' }, tabs, year, division, handedOver( body, filter.year ) ) );
		inner.main.appendChild( selection.bar );

		// The pill a link of a tile chose may lie right of the visible part of the row: it is brought into view
		const onTab = tabs.querySelector( 'button.on' );

		if( onTab !== null && typeof onTab.scrollIntoView === 'function' )
			onTab.scrollIntoView( { block : 'nearest', inline : 'nearest' } );

		kit.append( inner.main, [ inner.cardList( table, 'documents', [ 'pick', 'id', 'kind', 'who', 'proj' ].concat( divided === 0 ? [] : [ 'division:l' ], [ 'date', 'due:l', 'sum', 'state', 'acts' ] ), filter, redraw ), pager, listNotes( body ) ] );
		showChosen( tabs );
		all.checked = allChecked();
		selection.sync();

		if( own.refocus === 'd-division' && division !== null ) {
			own.refocus = '';
			division.focus();
		}
	};

	/**
	 *	What stands under the list: that the amounts of the invoices that credit notes took a part of are what is left, and - where there is no portal - what that means for handing a document to a client
	 *
	 *	@param		{Object}	body
	 *
	 *	@return		{Object}
	 */
	const listNotes = function( body ) {

		const data = kit.data( KEY );

		return kit.el( 'div', { class : 'notes' },
			kit.el( 'p', { class : 'state-note', id : 'documents-credit-note', text : kit.t( 'doc.note-open' ) } ),
			data !== null && data.portal === false ? kit.el( 'p', { class : 'state-note', id : 'documents-portal-note', text : kit.t( 'doc.note-no-portal' ) } ) : null,
			body.export.zip === true && body.export.files > 0 ? null : null );
	};

	// --- the figures: the last twelve months, the clients that were billed most, the offers of the year ----------

	/**
	 *	@param		{string}	month						Y-m
	 *
	 *	@return		{string}									November 2026
	 */
	const monthName = function( month ) {
		return new Date( Number( month.slice( 0, 4 ) ), Number( month.slice( 5, 7 ) ) - 1, 1 ).toLocaleDateString( kit.format.locale() === 'de_DE' ? 'de-DE' : 'en-US', { month : 'long', year : 'numeric' } );
	};

	/**
	 *	A table of the figures: a caption, the heads, the rows and - where it is given - a foot
	 *
	 *	@param		{string}	id
	 *	@param		{string}	caption
	 *	@param		{Array}		heads						Texts
	 *	@param		{Array}		rows						Each a list of cells: a text or a node
	 *	@param		{Array}		[foot]
	 *
	 *	@return		{Object}									The card with the table in it
	 */
	const figureTable = function( id, caption, heads, rows, foot ) {

		const lines = function( cells ) {
			return kit.el( 'tr', {}, cells.map( function( one, at ) { return kit.el( 'td', { class : at === 0 ? null : 'r num' }, one ) } ) );
		};

		return kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl static figs', id : id },
			kit.el( 'caption', { text : caption } ),
			kit.el( 'thead', {}, kit.el( 'tr', {}, heads.map( function( head, at ) { return kit.el( 'th', { scope : 'col', class : at === 0 ? null : 'r', text : head } ) } ) ) ),
			kit.el( 'tbody', {}, rows.map( lines ) ),
			foot === undefined ? null : kit.el( 'tfoot', {}, lines( foot ) ) ) );
	};

	/**
	 *	The figures of the division the switch of the surface stands on: the sums of the documents of that division, of the ones that have none, or of all
	 *
	 *	@param		{Object}	inner
	 *
	 *	@return		{void}
	 */
	const figures = function( inner ) {

		const narrowed = divisionList().length === 0 ? null : crm.division.get();

		inner.loading();

		inner.api( 'crm-documents/figures', divisionData( narrowed ) ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'doc.figures-error', function() { inner.route() } );
				return;
			}

			adopt( answer.body );

			const body = answer.body;
			const total = function( key ) { return body.months.reduce( function( sum, one ) { return sum+ one[key] }, 0 ) };
			const offers = [ [ 'accepted', kit.t( 'state.accepted' ) ], [ 'declined', kit.t( 'state.declined' ) ], [ 'expired', kit.t( 'state.expired' ) ], [ 'open', kit.t( 'doc.figures-offer-open' ) ] ];

			inner.reveal();
			inner.main.appendChild( inner.head( kit.t( 'doc.title' ), kit.el( 'span', { class : 'grow' } ), newMenu( kit.t( 'doc.new' ) ) ) );
			inner.main.appendChild( strip( 'figures' ) );
			kit.append( inner.main, [
				narrowed === null ? null : kit.el( 'p', { class : 'state-note', id : 'figures-division', text : narrowed === '' ? kit.t( 'doc.figures-division-none' ) : kit.t( 'doc.figures-division', divisionWord( narrowed ) ) } ),
				figureTable( 'figures-months', kit.t( 'doc.figures-months' ), [ kit.t( 'doc.figures-month' ), kit.t( 'doc.figures-billed' ), kit.t( 'doc.figures-paid' ), kit.t( 'doc.figures-open' ) ],
					body.months.map( function( one ) { return [ monthName( one.month ), cash( one.billed ), cash( one.paid ), cash( one.open ) ] } ),
					[ kit.t( 'doc.figures-sum' ), cash( total( 'billed' ) ), cash( total( 'paid' ) ), cash( total( 'open' ) ) ] ),
				kit.el( 'p', { class : 'state-note', text : kit.t( 'doc.figures-months-note' ) } ),
				kit.el( 'div', { class : 'cols' },
					figureTable( 'figures-clients', kit.t( 'doc.figures-clients', body.year ), [ kit.t( 'column.client' ), kit.t( 'doc.figures-billed' ) ],
						body.clients.length === 0 ? [ [ kit.t( 'doc.figures-clients-none' ), '' ] ] : body.clients.map( function( one ) { return [ kit.link( '#client-'+ one.client_id, one.client_title ), cash( one.billed ) ] } ) ),
					figureTable( 'figures-offers', kit.t( 'doc.figures-offers', body.year ), [ kit.t( 'doc.figures-offer-state' ), kit.t( 'doc.figures-offer-count' ), kit.t( 'doc.figures-offer-sum' ) ],
						offers.map( function( one ) { return [ one[1], String( body.offers[one[0]].count ), cash( body.offers[one[0]].gross ) ] } ) ) ) ] );
		} );
	};

	// --- one document: the card ----------------------------------------------------------------------------------

	/**
	 *	The primary action of a document by its state, or null
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{Object|null}							{ action }
	 */
	const primaryOf = function( doc ) {

		// A finalised document that is open and is more than text is marked as sent; an invoice that was sent is paid when the money is there; an offer that is sent or accepted becomes an invoice
		if( doc.state === 'open' && isPlain( doc ) === false )
			return { action : 'sent' };

		if( doc.state === 'sent' && doc.category === 'invoice' )
			return { action : 'paid' };

		if( doc.category === 'offer' && [ 'sent', 'accepted' ].includes( doc.state ) === true )
			return { action : 'invoice' };

		// A released contract or privacy notice that waits for no signature is asked for one
		if( signable( doc ) === true && [ 'open', 'sent' ].includes( doc.state ) === true && doc.released === true && WAITING.includes( doc.sign_state ) === false )
			return { action : 'sign' };

		return null;
	};

	/**
	 *	The tabs of the card of a document: the lines of a document that has them, the text of the others, the signature of a contract and of a privacy notice where signatures are on, the notes and the history
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{Array}
	 */
	const tabsOf = function( doc ) {

		if( isPlain( doc ) === false )
			return [ 'lines', 'notes', 'history' ];

		return signable( doc ) === true ? [ 'document', 'sign', 'notes', 'history' ] : [ 'document', 'notes', 'history' ];
	};

	/**
	 *	Post a step on a document and draw the answer: the document is read again with everything it brings
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view						The answer of get, which the screen was drawn from
	 *	@param		{string}	action
	 *	@param		{Object}	data
	 *	@param		{string}	fallback
	 *	@param		{Function}	[say]						The toast for the answer
	 *
	 *	@return		{Promise}
	 */
	const move = function( inner, view, action, data, fallback, say ) {

		return kit.step( action, Object.assign( { id : String( view.document.id ) }, data ), fallback ).then( function( answer ) {

			if( answer.ok !== true )
				return answer;

			if( say !== undefined )
				kit.toast( say( answer.body ) );

			return reload( inner, view ).then( function() { return answer } );
		} );
	};

	/**
	 *	Read a document again and draw its card, unless the person has gone on to another screen
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Promise}
	 */
	const reload = function( inner, view ) {

		return inner.api( 'crm-documents/get', { id : String( view.document.id ) } ).then( function( again ) {

			if( inner.alive() !== true )
				return null;

			if( again.ok === true ) {
				again.body.tab = view.tab;
				again.body.lost = view.lost;

				// What was typed in the notes and not stored is in the document that is drawn: typed on the tab of the notes, or held while another tab is open. It is saved from the version it was typed on, so that a write of another window since
				// is met with the question which text stands and nothing is overwritten
				const typed = view.tab === 'notes' && typeof view.typed === 'function' ? view.typed() : view.kept;

				if( typeof typed === 'string' && typed !== String( view.document.notes ?? '' ) ) {
					again.body.kept = typed;
					again.body.document.version = view.document.version;
				}

				inner.clear( inner.main );
				drawOne( inner, again.body );
			}
			else
				inner.failed( again, 'doc.error-load' );

			return null;
		} );
	};

	/**
	 *	A draft the step made: its editor is opened
	 *
	 *	@param		{Object}	view
	 *	@param		{string}	action
	 *	@param		{string}	fallback
	 *	@param		{string}	said
	 *
	 *	@return		{Promise}
	 */
	const derive = function( view, action, fallback, said ) {

		return kit.step( action, { id : String( view.document.id ) }, fallback ).then( function( answer ) {

			if( answer.ok === true ) {
				kit.toast( kit.t( said, docName( view.document ) ) );
				wn.location.hash = '#draft-'+ answer.body.document.id;
			}

			return answer;
		} );
	};

	/**
	 *	Ask on which day a document was sent, then say so
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const markSent = function( inner, view ) {

		kit.dialog( { title : kit.t( 'doc.menu-mark-sent' ), text : kit.t( 'doc.sent-text' ), yes : kit.t( 'doc.sent-yes' ), fields : [ { name : 'date', label : kit.t( 'doc.sent-date' ), type : 'date', value : kit.today() } ] } ).then( function( values ) {

			if( values !== null && inner.alive() === true )
				move( inner, view, 'crm-documents/state', { state : 'sent', date : values.date }, 'doc.error-state', function() { return kit.t( 'doc.sent-done' ) } );
		} );
	};

	/**
	 *	Ask on which day the money came, then say so
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const markPaid = function( inner, view ) {

		kit.dialog( { title : kit.t( 'doc.menu-mark-paid' ), text : kit.t( 'doc.paid-text' ), yes : kit.t( 'doc.paid-yes' ), fields : [ { name : 'date', label : kit.t( 'doc.paid-date' ), type : 'date', value : kit.today() } ] } ).then( function( values ) {

			if( values !== null && inner.alive() === true )
				move( inner, view, 'crm-documents/state', Object.assign( { state : 'paid' }, values.date === '' ? {} : { date : values.date } ), 'doc.error-state', function() { return kit.t( 'doc.paid-done' ) } );
		} );
	};

	/**
	 *	The project of a document of any state, a finalised one included: the question with the projects of its client, and the step
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const changeProject = function( inner, view ) {

		const doc = view.document;
		const options = [ { value : '', label : kit.t( 'doc.field-project-none' ) } ].concat( ( view.projects || [] ).filter( function( one ) { return one.done !== true || one.id === doc.project } ).map( function( one ) { return { value : one.id, label : kit.projectLabel( one.id )+ ' · '+ one.title } } ) );

		kit.dialog( { title : kit.t( 'doc.menu-project' ), text : kit.t( 'doc.project-text' ), yes : kit.t( 'doc.project-yes' ), fields : [ { name : 'project', label : kit.t( 'doc.field-project' ), options : options, value : doc.project } ] } ).then( function( values ) {

			if( values === null || values.project === doc.project || inner.alive() !== true )
				return;

			move( inner, view, 'crm-documents/project', { project : values.project }, 'doc.error-project', function() { return kit.t( 'doc.project-done' ) } );
		} );
	};

	/**
	 *	The division of a document that is finalised, corrected: the person is asked first, with what follows from it - the credit notes of the invoice move with it, the PDF and the amounts do not, a line is written into the logbook -,
	 *	and the step is posted. The field stands on what the document has until the card is drawn anew; a refusal or a no leaves it there
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *	@param		{Object}	select					The field of the card
	 *
	 *	@return		{void}
	 */
	const changeDivision = function( inner, view, select ) {

		const doc = view.document;
		const key = select.value;
		const credits = Array.isArray( doc.children ) === true ? doc.children.filter( function( child ) { return child.category === 'credit' } ).length : 0;
		const text = kit.t( 'doc.division-text', docName( doc ), divisionWord( doc.division ), divisionWord( key ) )+ ( credits === 0 ? '' : ' '+ ( credits === 1 ? kit.t( 'doc.division-text-credit' ) : kit.t( 'doc.division-text-credits', credits ) ) );

		kit.ask( { title : kit.t( 'doc.division-title', docName( doc ) ), text : text, yes : kit.t( 'doc.division-yes' ) } ).then( function( yes ) {

			if( yes !== true || inner.alive() !== true ) {
				select.value = doc.division;
				return null;
			}

			return move( inner, view, 'crm-documents/division', { division : key }, 'doc.error-division', function() { return kit.t( 'doc.division-done' ) } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer !== null && answer.ok !== true )
					select.value = doc.division;

				// The card was drawn anew with the division it has: the focus is on its field, where the question was asked
				const next = dc.getElementById( 'document-division' );

				if( next !== null && next !== undefined )
					next.focus();
			} );
		} );
	};

	/**
	 *	The row of the card of a finalised document for its division: a choice that corrects it, or - for a credit note, which has the division of its invoice - the division and the sentence that says so. Nothing where the business has no division
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Object|string}							The node; '' where there is none to show
	 */
	const divisionRow = function( inner, view ) {

		const doc = view.document;

		if( divisionList().length === 0 )
			return '';

		if( doc.category === 'credit' )
			return kit.el( 'span', { id : 'document-division-credit' }, doc.division === '' ? kit.t( 'division.none' ) : divisionWord( doc.division ), kit.el( 'span', { class : 'state-note', text : kit.t( 'doc.field-division-credit' ) } ) );

		const select = kit.el( 'select', { id : 'document-division', 'aria-label' : kit.t( 'doc.document-division' ), value : doc.division }, divisionChoices( [ doc.division ] ).map( function( choice ) { return kit.el( 'option', { value : choice[0], text : choice[1] } ) } ) );

		select.value = doc.division;
		select.addEventListener( 'change', function() { changeDivision( inner, view, select ) } );

		return select;
	};

	// What the customers did, in the words of the card of the document and of its history, by the kind of the record
	const ANSWERS = { order : 'doc.answer-order', decline : 'doc.answer-decline', payment : 'doc.answer-payment' };
	const HISTORY = { order : 'doc.history-order', decline : 'doc.history-decline', payment : 'doc.history-payment' };

	/**
	 *	Whether the portal is on: the release, the mail of a reminder and what the customers did are there only then
	 *
	 *	@return		{boolean}
	 */
	const portalOn = function() {

		const data = kit.data( KEY );

		return data !== null && data.portal === true;
	};

	/**
	 *	Whether a document can be released or taken back: it is finalised and has its PDF
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{boolean}
	 */
	const releasable = function( doc ) {

		return portalOn() === true && doc.state !== 'draft' && typeof doc.pdf_path === 'string' && doc.pdf_path !== '';
	};

	/**
	 *	The payment reminder: where the portal is on the owner chooses whether the accounts of the client get it by mail, and it is noted either way; without the portal it is only noted, and a mail does not exist
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const remind = function( inner, view ) {

		const mailed = portalOn() === true && view.document.released === true;
		const ask = mailed === true
			? kit.dialog( { title : kit.t( 'doc.remind-title-mail' ), text : kit.t( 'doc.remind-text-mail' ), yes : kit.t( 'doc.remind-yes-mail' ), fields : [ { name : 'notify', label : kit.t( 'doc.remind-mail' ), type : 'checkbox', value : true } ] } )
			: kit.ask( { title : kit.t( 'doc.remind-title' ), text : kit.t( 'doc.remind-text' ), yes : kit.t( 'doc.remind-yes' ) } ).then( function( yes ) { return yes === true ? { notify : false } : null } );

		ask.then( function( values ) {

			if( values === null || inner.alive() !== true )
				return;

			move( inner, view, 'crm-documents/remind', { notify : values.notify === true }, 'doc.error-remind', function( body ) { return kit.t( values.notify === true ? ( body.mailed > 0 ? 'doc.remind-mailed' : 'doc.remind-nomail' ) : 'doc.remind-noted' ) } );
		} );
	};

	/**
	 *	Release a document to the accounts of its client: with the mail that tells them, a sentence of the owner and, for an invoice of a project, the download of the files of the project
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const release = function( inner, view ) {

		const doc = view.document;
		const fields = [ { name : 'mail', label : kit.t( 'doc.release-mail' ), type : 'checkbox', value : true } ];

		if( doc.category === 'invoice' && doc.project !== '' )
			fields.push( { name : 'download', label : kit.t( 'doc.release-download' ), type : 'checkbox', value : false } );

		fields.push( { name : 'note', label : kit.t( 'doc.release-note' ), type : 'textarea', rows : 3, maxlength : 500, value : '' } );

		kit.dialog( { title : kit.t( 'doc.release-title' ), text : kit.t( 'doc.release-text' ), yes : kit.t( 'doc.release-yes' ), fields : fields } ).then( function( values ) {

			if( values === null || inner.alive() !== true )
				return;

			const note = String( values.note ?? '' ).trim();

			// A sentence goes with the mail: without the mail it is not kept, and the server refuses it
			move( inner, view, 'crm-documents/release', { mail : values.mail === true, download : values.download === true, note : values.mail === true ? note : '' }, 'doc.error-release', function( body ) {
				return kit.t( body.mail !== true ? 'doc.release-done' : ( body.mailed > 0 ? 'doc.release-done-mail' : 'doc.release-done-nomail' ) );
			} );
		} );
	};

	/**
	 *	Take the release of a document back: the file stays, the customers' records and the sentence of the owner stay with the document
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const unrelease = function( inner, view ) {

		kit.ask( { title : kit.t( 'doc.unrelease-title' ), text : kit.t( 'doc.unrelease-text' ), yes : kit.t( 'doc.unrelease-yes' ) } ).then( function( yes ) {

			if( yes === true && inner.alive() === true )
				move( inner, view, 'crm-documents/unrelease', {}, 'doc.error-unrelease', function() { return kit.t( 'doc.unrelease-done' ) } );
		} );
	};

	/**
	 *	Whether signatures are on: the portal is on, and so is Sign (the page data say so: sign.on)
	 *
	 *	@return		{boolean}
	 */
	const signingOn = function() {

		const data = kit.data( KEY );

		return portalOn() === true && data.sign !== undefined && data.sign !== null && data.sign.on === true;
	};

	/**
	 *	@param		{Object}	doc
	 *
	 *	@return		{boolean}									Whether a signature can be asked for the document: a contract or a privacy notice, where signatures are on
	 */
	const signable = function( doc ) {
		return SIGNABLE.includes( doc.category ) === true && signingOn() === true;
	};

	/**
	 *	Whether the owner may have a link shown and not mailed: a link that is shown signs as the account of the customer, so the page data give it to the owners who may manage signatures only (sign.link)
	 *
	 *	@return		{boolean}
	 */
	const mayLink = function() {

		const data = kit.data( KEY );

		return signingOn() === true && data.sign.link === true;
	};

	/**
	 *	The box of a link that may be shown and not mailed
	 *
	 *	@return		{Array}										The fields of a dialog: the box, or none
	 */
	const quietField = function() {
		return mayLink() === true ? [ { name : 'notify', label : kit.t( 'doc.sign-notify' ), type : 'checkbox', value : true } ] : [];
	};

	/**
	 *	The sentence of a dialog: its own where there is a box, and where there is none the sentence without the word of the box and the one that says why the link goes by mail only
	 *
	 *	@param		{string}	key									The key of the sentence
	 *	@param		{string}	plain								The key of the sentence without the word of the box
	 *
	 *	@return		{string}
	 */
	const quietText = function( key, plain ) {
		return mayLink() === true ? kit.t( key ) : kit.t( plain )+ ' '+ kit.t( 'doc.sign-noperm' );
	};

	/**
	 *	Ask which account is asked for the signature, and for how long, then ask
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const askSignature = function( inner, view ) {

		const accounts = ( Array.isArray( view.accounts ) === true ? view.accounts : [] ).filter( function( account ) { return account.active === true } );

		if( accounts.length === 0 ) {
			kit.toast( kit.t( 'doc.sign-no-account' ), true );
			return;
		}

		kit.dialog( { title : kit.t( 'doc.sign-ask-title' ), text : quietText( 'doc.sign-ask-text', 'doc.sign-ask-text-plain' ), yes : kit.t( 'doc.sign-ask' ), fields : [
			{ name : 'account', label : kit.t( 'doc.sign-account' ), options : accounts.map( function( account ) { return { value : account.id, label : account.name !== '' ? account.name+ ' <'+ account.email+ '>' : account.email } } ), value : accounts[0].id },
			{ name : 'days', label : kit.t( 'doc.sign-days' ), type : 'number', value : String( view.sign_days ), min : '1', max : '90' },
		].concat( quietField() ) } ).then( function( values ) {

			if( values === null || inner.alive() !== true )
				return;

			move( inner, view, 'crm-documents/sign', { account : values.account, days : values.days, notify : values.notify !== false }, 'doc.error-sign', function( body ) {

				if( typeof body.link === 'string' ) {
					kit.showLink( 'sign', body.link );
					return kit.t( 'doc.sign-asked-quiet' );
				}

				return kit.t( body.mailed === true ? 'doc.sign-asked' : 'doc.sign-asked-unmailed' );
			} );
		} );
	};

	/**
	 *	The link of a signature request, sent once more with a new token: the old link is dead. The box says whether the account is mailed; without the mail the new link is shown, once
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const signRemind = function( inner, view ) {

		kit.dialog( { title : kit.t( 'doc.sign-remind-title' ), text : quietText( 'doc.sign-remind-text', 'doc.sign-remind-text-plain' ), yes : kit.t( 'doc.sign-remind-yes' ), fields : quietField() } ).then( function( values ) {

			if( values === null || inner.alive() !== true )
				return;

			move( inner, view, 'crm-documents/sign-remind', { notify : values.notify !== false }, 'doc.error-sign-remind', function( body ) {

				if( typeof body.link === 'string' ) {
					kit.showLink( 'sign', body.link );
					return kit.t( 'doc.sign-reminded-quiet' );
				}

				return kit.t( 'doc.sign-reminded' );
			} );
		} );
	};

	/**
	 *	Take a signature request back, after the question
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const signCancel = function( inner, view ) {

		kit.ask( { title : kit.t( 'doc.sign-cancel-title' ), text : kit.t( 'doc.sign-cancel-text' ), yes : kit.t( 'doc.sign-cancel-yes' ), danger : true } ).then( function( yes ) {

			if( yes === true && inner.alive() === true )
				move( inner, view, 'crm-documents/sign-cancel', {}, 'doc.error-sign-cancel', function() { return kit.t( 'doc.sign-cancelled' ) } );
		} );
	};

	/**
	 *	The tab Signature of a contract and of a privacy notice: where the request stands, the files of Sign where the owner may open them, and the buttons of the request
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Object}
	 */
	const tabSign = function( inner, view ) {

		const doc = view.document;
		const waiting = WAITING.includes( doc.sign_state );
		const actions = [];

		if( doc.state === 'signed' ) {

			if( typeof doc.sign_signed_url === 'string' && doc.sign_signed_url !== '' )
				actions.push( external( doc.sign_signed_url, kit.t( 'doc.sign-signed-pdf' ) ) );

			if( typeof doc.sign_shown_url === 'string' && doc.sign_shown_url !== '' )
				actions.push( external( doc.sign_shown_url, kit.t( 'doc.sign-shown-pdf' ) ) );
		}
		else if( [ 'open', 'sent' ].includes( doc.state ) === true ) {

			if( waiting === true || doc.sign_state === 'expired' )
				actions.push( kit.el( 'button', { type : 'button', class : 'btn sm', id : 'sign-remind', text : kit.t( 'doc.sign-remind' ), on : { click : function() { signRemind( inner, view ) } } } ) );

			if( waiting === true )
				actions.push( kit.el( 'button', { type : 'button', class : 'btn sm danger', id : 'sign-cancel', text : kit.t( 'doc.sign-cancel' ), on : { click : function() { signCancel( inner, view ) } } } ) );
			else
				actions.push( kit.el( 'button', { type : 'button', class : 'btn sm', id : 'sign-ask', text : kit.t( 'doc.sign-ask' ), on : { click : function() { askSignature( inner, view ) } } } ) );
		}

		const said = kit.has( 'doc.sign-state-'+ doc.sign_state ) === true ? kit.t( 'doc.sign-state-'+ doc.sign_state ) : doc.sign_state;

		return kit.el( 'div', { class : 'cols-3' }, kit.card( kit.t( 'doc.sign-heading' ),
			kit.el( 'p', { class : 'state-note', id : 'sign-state', dataset : { state : doc.sign_state } }, doc.sign_state === '' ? kit.t( 'doc.sign-none' ) : [ kit.badge( doc.sign_state === 'signed' ? 'signed' : 'portal', said ), doc.signed_at ? ' '+ kit.t( 'doc.sign-signed-on', kit.dmy( doc.signed_at ) ) : '' ] ),
			kit.el( 'div', { class : 'actions' }, actions ) ) );
	};

	/**
	 *	What the customers did with a document, and the release: a note on the card of the document
	 *
	 *	@param		{Object}	view
	 *
	 *	@return		{Object|null}
	 */
	const portalNote = function( view ) {

		const doc = view.document;

		if( releasable( doc ) !== true )
			return null;

		const lines = [ kit.el( 'p', { id : 'portal-state', text : doc.released === true ? kit.t( 'doc.portal-released', kit.dmy( String( doc.released_at ).slice( 0, 10 ) ) ) : kit.t( 'doc.portal-not-released' ) } ) ];

		if( doc.released === true && typeof doc.release_note === 'string' && doc.release_note !== '' )
			lines.push( kit.el( 'p', { class : 'pre', id : 'portal-note', text : kit.t( 'doc.portal-note', doc.release_note ) } ) );

		( Array.isArray( view.answers ) === true ? view.answers : [] ).forEach( function( answer ) {

			const who = answer.name !== '' ? answer.name+ ' <'+ answer.email+ '>' : answer.email;
			const when = kit.dmy( answer.at.slice( 0, 10 ) );

			lines.push( kit.el( 'p', { class : 'portal-answer portal-answer-'+ answer.kind, text : kit.t( ANSWERS[answer.kind], when, who ) } ) );

			if( answer.kind === 'decline' && answer.reason !== '' )
				lines.push( kit.el( 'p', { class : 'pre portal-reason', text : kit.t( 'doc.answer-reason', answer.reason ) } ) );
		} );

		return kit.el( 'div', { class : 'state-note', id : 'portal-block' }, lines );
	};

	/**
	 *	The file of a document that is gone is made again from the document, which does not change: it is written only if it comes out as it was
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const restoreFiles = function( inner, view ) {

		kit.ask( { title : kit.t( 'doc.restore-title' ), text : kit.t( 'doc.restore-text' ), yes : kit.t( 'doc.restore-yes' ) } ).then( function( yes ) {

			if( yes !== true || inner.alive() !== true )
				return;

			inner.api( 'crm-documents/restore-file', { id : String( view.document.id ) } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					inner.failed( answer, 'doc.error-restore' );
					return;
				}

				// A file that would not have come out as it was is not written, and the other one is: the sentence says which was made and which was not
				kit.toast( kit.t( 'doc.restore-done', answer.body.restored.length ) + ( answer.body.differs.length > 0 ? ' '+ kit.t( 'doc.restore-differs-some', answer.body.differs.length ) : '' ), answer.body.differs.length > 0 );
				reload( inner, view );
			} );
		} );
	};

	/**
	 *	The sentence about the files of a finalised document where one is not there: missing, which the owner can have made again, or something else at its name, which nobody touches
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Object|null}
	 */
	const filesNote = function( inner, view ) {

		const files = view.files ?? { pdf : 'none', xml : 'none' };
		const parts = [];

		[ [ 'pdf', 'doc.file-pdf' ], [ 'xml', 'doc.file-xml' ] ].forEach( function( one ) {

			if( files[one[0]] === 'missing' )
				parts.push( kit.el( 'p', { dataset : { file : one[0], state : 'missing' } }, kit.t( 'doc.file-missing', kit.t( one[1] ) ) ) );
			else if( files[one[0]] === 'foreign' )
				parts.push( kit.el( 'p', { dataset : { file : one[0], state : 'foreign' } }, kit.t( 'doc.file-foreign', kit.t( one[1] ) ) ) );
		} );

		if( parts.length === 0 )
			return null;

		const again = [ files.pdf, files.xml ].includes( 'missing' ) === true && [ files.pdf, files.xml ].includes( 'foreign' ) === false;

		return kit.note( 'bad', kit.el( 'div', { id : 'files-note' }, parts,
			again === true ? kit.el( 'button', { type : 'button', class : 'btn sm', id : 'restore-file', text : kit.t( 'doc.restore-button' ), on : { click : function() { restoreFiles( inner, view ) } } } ) : kit.el( 'p', { class : 'state-note', text : kit.t( 'doc.file-foreign-note' ) } ) ) );
	};

	/**
	 *	The menu of a card
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Object}
	 */
	const menuOf = function( inner, view ) {

		const doc = view.document;
		const items = [
			{ label : kit.t( 'doc.menu-pdf' ), href : pdfUrl( doc ) },
			{ label : kit.t( 'doc.menu-download' ), href : pdfUrl( doc, true ) },
		];

		if( doc.xml_url !== undefined && doc.xml_url !== '' )
			items.push( { label : kit.t( 'doc.menu-xml' ), href : xmlUrl( doc ) } );

		items.push( 'sep' );

		if( doc.state === 'open' )
			items.push( { label : kit.t( 'doc.menu-mark-sent' ), run : function() { markSent( inner, view ) } } );

		if( doc.category === 'invoice' && doc.state === 'sent' )
			items.push( { label : kit.t( 'doc.menu-mark-paid' ), run : function() { markPaid( inner, view ) } } );

		if( doc.category === 'offer' && [ 'open', 'sent' ].includes( doc.state ) === true )
			items.push(
				{ label : kit.t( 'doc.menu-accept' ), run : function() { move( inner, view, 'crm-documents/state', { state : 'accepted' }, 'doc.error-state', function() { return kit.t( 'doc.accept-done' ) } ) } },
				{ label : kit.t( 'doc.menu-decline' ), run : function() { move( inner, view, 'crm-documents/state', { state : 'declined' }, 'doc.error-state', function() { return kit.t( 'doc.decline-done' ) } ) } } );

		if( doc.category === 'offer' && [ 'open', 'sent', 'accepted' ].includes( doc.state ) === true )
			items.push( { label : kit.t( 'doc.menu-invoice' ), run : function() { derive( view, 'crm-documents/from-offer', 'doc.error-from-offer', 'doc.invoice-done' ) } } );

		if( doc.category === 'offer' && doc.state !== 'draft' )
			items.push( { label : kit.t( 'doc.menu-contract' ), run : function() { wn.location.hash = '#new-contract-'+ doc.id } } );

		if( doc.category === 'invoice' && [ 'open', 'sent', 'paid' ].includes( doc.state ) === true )
			items.push( { label : kit.t( 'doc.menu-credit' ), run : function() { derive( view, 'crm-documents/credit', 'doc.error-credit', 'doc.credit-done' ) } } );

		// A credit note takes back an invoice: there is no copy of it
		if( doc.category !== 'credit' )
			items.push( { label : kit.t( 'doc.menu-copy' ), run : function() { derive( view, 'crm-documents/copy', 'doc.error-copy', 'doc.copy-done' ) } } );

		if( signable( doc ) === true && [ 'open', 'sent' ].includes( doc.state ) === true ) {

			items.push( 'sep' );

			if( [ 'requested', 'viewed', 'expired' ].includes( doc.sign_state ) === true )
				items.push( { label : kit.t( 'doc.menu-sign-remind' ), run : function() { signRemind( inner, view ) } } );

			if( WAITING.includes( doc.sign_state ) === true )
				items.push( { label : kit.t( 'doc.menu-sign-cancel' ), run : function() { signCancel( inner, view ) } } );
			else
				items.push( { label : kit.t( 'doc.menu-sign' ), run : function() { askSignature( inner, view ) } } );
		}

		if( releasable( doc ) === true )
			items.push( doc.released === true ? { label : kit.t( 'doc.menu-unrelease' ), run : function() { unrelease( inner, view ) } } : { label : kit.t( 'doc.menu-release' ), run : function() { release( inner, view ) } } );

		if( openInvoice( doc ) === true )
			items.push( { label : kit.t( doc.released === true && portalOn() === true ? 'doc.menu-remind-mail' : 'doc.menu-remind' ), run : function() { remind( inner, view ) } } );

		items.push( 'sep', { label : kit.t( 'doc.menu-project' ), run : function() { changeProject( inner, view ) } }, { label : kit.t( 'doc.menu-notes' ), run : function() { view.tab = 'notes'; reload( inner, view ) } } );

		return kit.menu( { label : '⋯', aria : kit.t( 'menu.more' ), items : items } );
	};

	/**
	 *	The totals box of a finalised document: the sums the server stored, the VAT by rate from the lines
	 *
	 *	@param		{Object}	doc
	 *
	 *	@return		{Object}
	 */
	const totalsBox = function( doc ) {

		const regular = doc.vat_mode === 'regular';
		const totals = money.totals( doc.lines.map( function( line ) { return { qty : line.qty, price_net : line.price_net, vat_rate : line.vat_rate } } ), doc.vat_mode, doc.reverse_charge );
		const days = doc.due_date ? Math.round( ( new Date( doc.due_date+ 'T12:00:00' ) - new Date( doc.date+ 'T12:00:00' ) ) / 86400000 ) : null;

		return kit.el( 'div', { class : 'card totals' },
			kit.el( 'div', { class : 'row' }, kit.el( 'span', { text : kit.t( 'doc.totals-net' ) } ), kit.el( 'span', { class : 'num', text : cash( doc.net ) } ) ),
			regular && doc.reverse_charge === false ? ( Array.isArray( doc.rates ) === true && doc.rates.length > 0 ? doc.rates : totals.rates ).map( function( entry ) {
				return kit.el( 'div', { class : 'row' }, kit.el( 'span', { text : kit.t( 'doc.totals-vat', rateOf( entry.rate ), cash( entry.net ) ) } ), kit.el( 'span', { class : 'num', text : cash( entry.vat ) } ) );
			} ) : null,
			kit.el( 'div', { class : 'row sum' }, kit.el( 'span', { text : kit.t( 'doc.totals-gross' ) } ), kit.el( 'span', { class : 'num', text : cash( doc.gross ) } ) ),
			kit.el( 'p', { class : 'state-note', text : [ kit.t( 'doc.vat-'+ doc.vat_mode ), doc.reverse_charge === true ? kit.t( 'doc.vat-reverse' ) : '', days === null ? '' : kit.t( days === 1 ? 'doc.totals-terms-one' : 'doc.totals-terms', days ) ].filter( function( part ) { return part !== '' } ).join( ' · ' ) } ) );
	};

	const linesTable = function( inner, doc ) {

		const regular = doc.vat_mode === 'regular';

		return inner.cardList( kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl static' },
			kit.el( 'thead', {}, kit.el( 'tr', {}, kit.el( 'th', { text : '#' } ), kit.el( 'th', { text : kit.t( 'doc.column-title' ) } ), kit.el( 'th', { class : 'r', text : kit.t( 'doc.column-qty' ) } ), kit.el( 'th', { text : kit.t( 'doc.column-unit' ) } ), kit.el( 'th', { class : 'r', text : kit.t( 'doc.column-price' ) } ), regular ? kit.el( 'th', { class : 'r', text : kit.t( 'doc.column-rate' ) } ) : null, kit.el( 'th', { class : 'r', text : kit.t( 'doc.column-amount' ) } ) ) ),
			kit.el( 'tbody', {}, doc.lines.map( function( line, index ) {
				return kit.el( 'tr', {},
					kit.el( 'td', { class : 'muted', text : String( index + 1 ) } ),
					kit.el( 'td', { class : 'wrap' }, line.title, line.description !== '' ? kit.el( 'div', { class : 'muted small pre', text : line.description } ) : null ),
					kit.el( 'td', { class : 'r num', text : money.qty( line.qty ) } ),
					kit.el( 'td', { text : line.unit } ),
					kit.el( 'td', { class : 'r num', text : cash( line.price_net ) } ),
					regular ? kit.el( 'td', { class : 'r num', text : doc.reverse_charge === true ? rateOf( 0 ) : rateOf( line.vat_rate ) } ) : null,
					kit.el( 'td', { class : 'r num', text : cash( line.amount_net ) } ) );
			} ) ) ) ), 'lines', regular ? [ 'num', 'title', 'qty:l', 'unit', 'price:l', 'rate:l', 'amount:l' ] : [ 'num', 'title', 'qty:l', 'unit', 'price:l', 'amount:l' ] );
	};

	/**
	 *	What is missing of the electronic invoice of a document, as the sums box of the editor and the card of a finalised document say it
	 *
	 *	@param		{Object}	info						The document's erechnung: xml and lacks ( [ { key, text } ] )
	 *
	 *	@return		{Object}
	 */
	const checklist = function( info ) {

		if( info.lacks.length === 0 )
			return kit.el( 'p', { class : 'state-note erechnung', id : 'erechnung', dataset : { state : 'complete' }, text : kit.t( 'doc.erechnung-complete' ) } );

		return kit.el( 'div', { class : 'erechnung', id : 'erechnung', dataset : { state : 'lacks' } },
			kit.el( 'p', { class : 'state-note bad', text : kit.t( 'doc.erechnung-lacks' ) } ),
			kit.el( 'ul', { class : 'list-mini' }, info.lacks.map( function( one ) { return kit.el( 'li', { dataset : { key : one.key }, text : one.text } ) } ) ) );
	};

	/**
	 *	@param		{Object}	doc							A finalised document
	 *
	 *	@return		{Object|string}							The button that saves its electronic invoice; the words and the list of what was missing where it has none; '' where it gets none
	 */
	const electronicOf = function( doc ) {

		if( doc.erechnung === null || doc.erechnung === undefined )
			return '';

		if( doc.erechnung.xml === true )
			return kit.link( xmlUrl( doc ), kit.t( 'doc.erechnung-button' ), { class : 'btn sm', id : 'xml-download' } );

		return kit.el( 'div', { id : 'xml-none' }, kit.el( 'span', { text : kit.t( 'doc.erechnung-none' ) } ),
			kit.el( 'ul', { class : 'list-mini' }, doc.erechnung.lacks.map( function( one ) { return kit.el( 'li', { dataset : { key : one.key }, text : one.text } ) } ) ) );
	};

	/**
	 *	@param		{Object}	view						The answer of get
	 *
	 *	@return		{string}									The name of the template of the document; its key where the template is gone; '' for none
	 */
	const templateName = function( view ) {

		const template = view.templates.find( function( one ) { return one.key === view.document.template_key } );

		return template === undefined ? view.document.template_key : template.name;
	};

	const tabDocument = function( view ) {

		const doc = view.document;
		const template = view.templates.find( function( one ) { return one.key === doc.template_key } );
		const inputs = ( template === undefined ? [] : template.inputs ).filter( function( input ) { return ( doc.inputs[input.name] ?? '' ) !== '' } );
		const pairs = [
			[ kit.t( 'doc.document-template' ), templateName( view ) ],
			[ kit.t( 'doc.document-offer' ), doc.parent === null ? '' : kit.link( '#document-'+ doc.parent.id, doc.parent.number || doc.parent.title ) ],
		].concat( inputs.map( function( input ) { return [ input.label, kit.el( 'span', { class : 'pre', text : doc.inputs[input.name] } ) ] } ), [
			[ kit.t( 'doc.document-pdf' ), external( pdfUrl( doc ), docFile( doc ) ) ],
			[ kit.t( 'doc.document-hash' ), kit.el( 'span', { class : 'num', text : doc.pdf_sha256.slice( 0, 16 ) } ) ],
		] );

		return kit.el( 'div', { class : 'cols-3' }, kit.card( kit.t( 'doc.document-title' ), kit.kv( pairs ) ) );
	};

	/**
	 *	The notes of a finalised document. They are written from the version that was read, as a draft is: where they were written in another window since, the server answers with what it stores and nothing is overwritten. A save whose answer
	 *	was lost is stored all the same, and the next save meets it: what the server stores being the text that was sent, that is no write of another window and the save goes on. Where the text is another one, both versions are on the screen and the
	 *	person says which stands - what was typed is dropped by one of the two buttons only. A click on another tab does not drop it: the text stands in the field when the tab is opened a second time, and it is saved or decided from there
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Object}
	 */
	const tabNotes = function( inner, view ) {

		// What was typed before another tab was opened stands in the field; where the text was saved it is the notes
		const typed = typeof view.kept === 'string' ? view.kept : view.document.notes;
		const area = kit.el( 'textarea', { id : 'notes', rows : 5, class : 'area', 'aria-label' : kit.t( 'doc.notes-title' ), value : typed } );
		const between = kit.el( 'div', { id : 'notes-between' } );
		let running = false;
		let held = false;

		view.kept = null;
		view.typed = function() { return area.value };

		// The texts of the saves whose answer did not say they were stored: where the server stores one of them, it was stored by this window. The list stays with the document that is open, over a change of tab and over a second reading of the document
		if( Array.isArray( view.lost ) === false )
			view.lost = [];

		const take = function( stored ) {
			view.document.notes = stored.notes;
			view.document.version = stored.version ?? view.document.version;
			view.document.updated = stored.updated ?? view.document.updated;
		};

		const decide = function( stored, answer ) {

			held = true;
			kit.clear( between );

			const theirs = kit.el( 'pre', { class : 'pre', id : 'notes-theirs', text : stored.notes } );
			const mine = kit.el( 'button', { type : 'button', class : 'btn primary sm', id : 'notes-mine', text : kit.t( 'doc.notes-mine' ), on : { click : function() {
				held = false;
				kit.clear( between );
				view.document.version = stored.version;
				area.focus();
				save();
			} } } );
			const dropped = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'notes-take', text : kit.t( 'doc.notes-take' ), on : { click : function() {
				held = false;
				kit.clear( between );
				take( stored );
				area.value = stored.notes;
				area.focus();
			} } } );

			between.appendChild( kit.note( 'bad', kit.errorText( answer, 'doc.error-save' ) ) );
			between.appendChild( kit.el( 'p', { class : 'state-note', text : kit.t( 'doc.notes-theirs' ) } ) );
			between.appendChild( theirs );
			between.appendChild( kit.el( 'div', { class : 'actions top' }, mine, dropped ) );
		};

		const save = function() {

			// A save is on its way, or the person has not said yet which of the two versions stands
			if( running === true || held === true )
				return;

			running = true;

			const text = area.value;

			inner.api( 'crm-documents/save', { id : String( view.document.id ), notes : text, version : String( view.document.version ?? 0 ) } ).then( function( answer ) {

				running = false;

				if( answer.ok === true ) {
					view.lost = [];
					take( answer.body.document );
					kit.clear( between );
					kit.refresh();
					kit.toast( kit.t( 'doc.notes-done' ) );
					return;
				}

				const stored = answer.body !== null && typeof answer.body === 'object' && answer.body.document !== null && typeof answer.body.document === 'object' && typeof answer.body.document.notes === 'string' ? answer.body.document : null;

				if( answer.status === 409 && stored !== null && answer.body.code === 'crm_documents_notes_changed' ) {

					// What is stored is what this window sent: nothing was written elsewhere, and nothing is lost
					if( stored.notes === text || view.lost.includes( stored.notes ) === true ) {
						view.lost = [];
						take( stored );
						kit.clear( between );

						if( area.value !== stored.notes )
							save();
						else
							kit.toast( kit.t( 'doc.notes-done' ) );

						return;
					}

					decide( stored, answer );
					return;
				}

				if( view.lost.includes( text ) === false )
					view.lost.push( text );

				inner.failed( answer, 'doc.error-save' );
			} );
		};

		// Another tab of the document saves what was typed here by it
		view.saveNotes = save;
		view.focusNotes = function() { area.focus() };
		view.notesRunning = function() { return running };

		const box = kit.card( kit.t( 'doc.notes-title' ), area, between, kit.el( 'div', { class : 'actions top' }, kit.el( 'button', { type : 'button', class : 'btn sm', id : 'notes-save', title : kit.t( 'save.shortcut' ), text : kit.t( 'doc.notes-save' ), on : { click : save } } ) ) );

		kit.saver( 'notes', box, save, function() { return area.value !== String( view.document.notes ?? '' ) }, function() { return running }, true );

		return box;
	};

	const tabHistory = function( view ) {

		const doc = view.document;
		const entries = [
			[ doc.created, kit.t( 'doc.history-created' ) ],
			[ doc.finalised, doc.number !== '' ? kit.t( 'doc.history-finalised', doc.number ) : kit.t( 'doc.history-finalised-plain' ) ],
			[ doc.sent_at, kit.t( 'doc.history-sent' ) ],
			[ portalOn() === true && doc.released === true ? doc.released_at : '', kit.t( 'doc.history-released' ) ],
			[ doc.reminded_at, kit.t( 'doc.history-reminded' ) ],
			[ doc.paid_at, kit.t( 'doc.history-paid' ) ],
			[ doc.signed_at, kit.t( 'doc.history-signed' ) ],
		].concat( ( portalOn() === true && Array.isArray( view.answers ) === true ? view.answers : [] ).map( function( answer ) {
			return [ answer.at, kit.t( HISTORY[answer.kind], answer.name !== '' ? answer.name : answer.email ) ];
		} ) ).filter( function( entry ) { return typeof entry[0] === 'string' && entry[0] !== '' } );

		entries.sort( function( a, b ) { return a[0] < b[0] ? -1 : a[0] > b[0] ? 1 : 0 } );

		return kit.card( kit.t( 'doc.history-title' ), kit.el( 'ul', { class : 'log list-mini' }, entries.map( function( entry ) {
			return kit.el( 'li', {}, kit.el( 'span', { class : 't', text : kit.stamp( entry[0] ) } ), kit.el( 'span', { class : 'pre', text : entry[1] } ) );
		} ) ) );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{number}	id
	 *
	 *	@return		{void}
	 */
	const one = function( inner, id ) {

		inner.loading();

		inner.api( 'crm-documents/get', { id : String( id ) } ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'doc.error-load', function() { inner.route() } );
				return;
			}

			adopt( answer.body );

			// A draft is edited, not looked at
			if( answer.body.document.state === 'draft' ) {
				wn.history.replaceState( null, '', '#draft-'+ id );
				editorOf( inner, answer.body );
				return;
			}

			drawOne( inner, answer.body );
		} );
	};

	/**
	 *	Whether the notes of a document hold what was typed and not stored, which the tab of the notes took with it when another tab was opened
	 *
	 *	@param		{Object}	view
	 *
	 *	@return		{boolean}
	 */
	const heldNotes = function( view ) {
		return typeof view.kept === 'string' && view.kept !== String( view.document.notes ?? '' );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Object}	view						The answer of get (tab: the tab that was open)
	 *
	 *	@return		{void}
	 */
	const drawOne = function( inner, view ) {

		const doc = view.document;
		const client = doc.client;
		const tabs = tabsOf( doc );
		const primary = primaryOf( doc );
		const start = view.tab !== undefined && tabs.includes( view.tab ) === true ? view.tab : tabs[0];

		view.tab = start;
		view.mine = inner.mine;
		inner.reveal();

		const primaryButton = primary === null ? null : kit.el( 'button', { type : 'button', class : 'btn primary', id : 'primary', dataset : { action : primary.action }, text : kit.t( 'doc.primary-'+ primary.action ), on : { click : function() {
			if( primary.action === 'sent' )
				markSent( inner, view );
			else if( primary.action === 'paid' )
				markPaid( inner, view );
			else if( primary.action === 'sign' )
				askSignature( inner, view );
			else
				derive( view, 'crm-documents/from-offer', 'doc.error-from-offer', 'doc.invoice-done' );
		} } } );

		inner.main.appendChild( crumbOf( inner, kit.t( 'category.'+ doc.category ) ) );
		inner.main.appendChild( inner.head( docName( doc ), stateBadge( doc ), marksOf( doc ),
			kit.el( 'span', { class : 'sub' }, kit.link( '#client-'+ doc.client_id, kit.clientTitle( client ) ), ' · '+ kit.dmy( doc.date )+ ( doc.due_date ? ' · '+ kit.t( 'doc.head-due', kit.dmy( doc.due_date ) ) : doc.valid_until ? ' · '+ kit.t( 'doc.head-valid', kit.dmy( doc.valid_until ) ) : '' ), doc.project === '' ? null : [ ' · ', kit.link( '#project-'+ doc.project, kit.projectText( doc.project, doc.project_title ), { id : 'doc-project' } ) ] ),
			kit.el( 'span', { class : 'grow' } ), isPlain( doc ) ? null : kit.el( 'span', { class : 'big num', id : 'gross', text : cash( doc.gross ) } ), primaryButton, menuOf( inner, view ) ) );

		const files = filesNote( inner, view );

		if( files !== null )
			inner.main.appendChild( files );

		const portal = portalNote( view );

		if( portal !== null )
			inner.main.appendChild( portal );

		// The reminder that went out stays said: the owner looks here before the next call
		if( remindedDay( doc ) !== '' )
			inner.main.appendChild( kit.el( 'p', { class : 'state-note', id : 'reminded-head' }, marksOf( doc )[0], ' '+ kit.t( 'doc.reminded-head', kit.dmy( doc.reminded_at ) ) ) );

		if( doc.overdue === true )
			inner.main.appendChild( kit.note( '', kit.t( 'doc.overdue-note', kit.dmy( doc.due_date ) ), ' ', kit.el( 'button', { type : 'button', class : 'btn sm', id : 'remind', text : kit.t( 'doc.menu-remind' ), on : { click : function() { remind( inner, view ) } } } ) ) );

		if( doc.credited > 0 )
			inner.main.appendChild( kit.note( '', kit.t( 'doc.credited-note', cash( doc.credited ), cash( doc.open ) ) ) );

		if( doc.expired === true )
			inner.main.appendChild( kit.note( '', kit.t( 'doc.expired-note', kit.dmy( doc.valid_until ) ) ) );

		const address = [ client.street, ( client.zip+ ' '+ client.city ).trim(), client.country !== '' && client.country !== 'DE' ? client.country : '' ].filter( function( part ) { return part !== '' } );

		inner.main.appendChild( kit.el( 'div', { class : 'cols-3 gap' },
			kit.card( kit.t( 'doc.block-client' ), kit.kv( [
				[ client.company ? kit.t( 'doc.client-company' ) : ( client.name ? kit.t( 'doc.client-name' ) : kit.t( 'doc.client-email' ) ), kit.el( 'span', {}, kit.el( 'b', { text : kit.clientTitle( client ) } ), client.company && client.name ? [ kit.el( 'br' ), client.name ] : null ) ],
				[ kit.t( 'doc.client-address' ), address.length === 0 ? '' : kit.el( 'span', {}, address.map( function( part, index ) { return [ index === 0 ? null : kit.el( 'br' ), part ] } ) ) ],
				[ kit.t( 'doc.client-email' ), client.company || client.name ? client.email : '' ],
				[ kit.t( 'doc.client-vat' ), client.vat_id ],
				[ kit.t( 'doc.client-number' ), client.number ],
			] ) ),
			kit.card( kit.t( 'doc.block-document' ), kit.kv( [
				[ kit.t( 'doc.document-kind' ), kit.t( 'category.'+ doc.category ) ],
				[ kit.t( 'doc.document-template' ), templateName( view ) ],
				[ kit.t( 'doc.document-date' ), kit.dmy( doc.date ) ],
				[ kit.t( 'doc.document-due' ), kit.dmy( doc.due_date ) ],
				[ kit.t( 'doc.document-valid' ), kit.dmy( doc.valid_until ) ],
				[ kit.t( 'doc.document-period' ), doc.period_from && doc.period_to ? kit.dmy( doc.period_from )+ ' – '+ kit.dmy( doc.period_to ) : '' ],
				[ kit.t( 'doc.document-project' ), doc.project === '' ? '' : kit.link( '#project-'+ doc.project, kit.projectText( doc.project, doc.project_title ) ) ],
				[ kit.t( 'doc.document-division' ), divisionRow( inner, view ) ],
				[ kit.t( 'doc.document-from' ), doc.parent === null ? '' : kit.link( '#document-'+ doc.parent.id, doc.parent.number || doc.parent.title ) ],
				[ kit.t( 'doc.document-children' ), doc.children.length === 0 ? '' : kit.el( 'span', {}, doc.children.map( function( child, index ) { return [ index === 0 ? null : ', ', kit.link( hashOf( child ), docName( child ) ) ] } ) ) ],
				[ kit.t( 'doc.document-pdf' ), doc.pdf_path === '' ? '' : external( pdfUrl( doc ), docFile( doc ) ) ],
				[ kit.t( 'doc.document-xml' ), electronicOf( doc ) ],
			] ) ) ) );

		const body = kit.el( 'div', { id : 'tab' } );

		inner.main.appendChild( kit.el( 'div', { class : 'tabs', role : 'tablist' }, tabs.map( function( key ) {
			return kit.el( 'button', { type : 'button', role : 'tab', 'aria-selected' : key === start ? 'true' : 'false', class : key === start ? 'on' : '', dataset : { tab : key }, text : kit.t( 'doc.tab-'+ key ), on : { click : function() {

				if( inner.alive() !== true )
					return;

				// The notes that were typed and not saved stand when the tab is opened a second time
				if( view.tab === 'notes' && typeof view.typed === 'function' )
					view.kept = view.typed();

				view.tab = key;
				inner.clear( inner.main );
				drawOne( inner, view );
			} } } );
		} ) ) );
		inner.main.appendChild( body );
		kit.unsaver( 'notes' );

		// What was typed in the notes and is held while another tab is open is not stored: the page asks before it lets go of it, and Ctrl+S opens the notes and saves it
		if( start !== 'notes' && heldNotes( view ) === true )
			kit.saver( 'notes', body, function() {
				view.tab = 'notes';
				inner.clear( inner.main );
				drawOne( inner, view );
				view.saveNotes();
				view.focusNotes();
			}, function() { return heldNotes( view ) }, function() { return typeof view.notesRunning === 'function' && view.notesRunning() === true }, true );

		body.appendChild( { lines : function() { return kit.el( 'div', { class : 'docline' }, linesTable( inner, doc ), totalsBox( doc ) ) }, document : function() { return tabDocument( view ) }, sign : function() { return tabSign( inner, view ) }, notes : function() { return tabNotes( inner, view ) }, history : function() { return tabHistory( view ) } }[start]() );
	};

	// --- the editor of a draft ------------------------------------------------------------------------------------

	/**
	 *	The cells of a line of the draft in the order of the window: on a wide one the columns of the table, on the phone the order in which the line is stacked - the title, quantity, price and amount, the unit and
	 *	the rate, the description, the button - so that the focus walks the card the way the eye does. The description goes into a cell of its own there, which the wide table does not show
	 *
	 *	@param		{Object}	row
	 *	@param		{boolean}	narrow
	 *
	 *	@return		{void}
	 */
	const arrange = function( row, narrow ) {

		const by = {};

		Array.from( row.children ).forEach( function( cell ) { if( cell.dataset.col !== undefined ) by[cell.dataset.col] = cell } );

		if( by.title === undefined )
			return;

		const more = by.title.querySelector( 'details' ) || by.desc.querySelector( 'details' );

		( narrow === true ? by.desc : by.title ).appendChild( more );
		( narrow === true ? [ 'num', 'title', 'qty', 'price', 'amount', 'unit', 'rate', 'desc', 'del' ] : [ 'num', 'title', 'qty', 'unit', 'price', 'rate', 'amount', 'del', 'desc' ] ).forEach( function( col ) {
			if( by[col] !== undefined )
				row.appendChild( by[col] );
		} );
	};

	/**
	 *	The editor of a draft; for a new one the data it needs comes with a list and the templates of its kind
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	where						id, or category (and offer, client, project) for a new one
	 *
	 *	@return		{void}
	 */
	const editor = function( inner, where ) {

		inner.loading();

		if( where.id !== undefined ) {

			inner.api( 'crm-documents/get', { id : String( where.id ) } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					inner.loadFailed( answer, 'doc.error-load', function() { inner.route() } );
					return;
				}

				adopt( answer.body );

				if( answer.body.document.state !== 'draft' ) {
					wn.history.replaceState( null, '', '#document-'+ where.id );
					drawOne( inner, answer.body );
					return;
				}

				if( answer.body.document.template_key !== '' ) {
					editorOf( inner, answer.body );
					return;
				}

				// A draft made from another document has no template yet: the documents of the year and the template of the kind are looked up, to start it with one
				Promise.all( [ inner.api( 'crm-documents/list', { year : String( thisYear() ) } ), inner.api( 'crm-documents/templates', { category : answer.body.document.category } ) ] ).then( function( looked ) {

					if( inner.alive() !== true )
						return;

					if( looked.every( function( one ) { return one.ok === true } ) === true ) {
						answer.body.history = looked[0].body.documents;
						answer.body.standard = looked[1].body.standard ?? '';
					}

					editorOf( inner, answer.body );
				} );
			} );

			return;
		}

		Promise.all( [ inner.api( 'crm-documents/list', { year : String( thisYear() ) } ), inner.api( 'crm-documents/templates', { category : where.category } ) ] ).then( function( answers ) {

			if( inner.alive() !== true )
				return;

			const failure = answers.find( function( answer ) { return answer.ok !== true } );

			if( failure !== undefined ) {
				inner.loadFailed( failure, 'doc.error-load', function() { inner.route() } );
				return;
			}

			adopt( answers[0].body );

			const draft = draftNew( where.category, answers[0].body.settings, where.offer );

			const chosen = where.client === '' ? undefined : answers[0].body.clients.find( function( one ) { return String( one.id ) === where.client && one.active === true } );

			if( chosen !== undefined ) {
				draft.client_id = where.client;
				draft.project = where.project || '';

				// The buyer reference of the client is the one of the draft until the person types another
				if( REFERENCING.includes( where.category ) === true )
					draft.buyer_reference = chosen.buyer_reference;
			}

			draft.templates = answers[1].body.templates;

			// The division the server will give the draft: the one of its project, else the default of its client. The template starts from it where the business has divisions
			const expected = function( projects ) {

				if( chosen === undefined || divisionList().length === 0 )
					return null;

				if( draft.project === '' )
					return typeof chosen.division === 'string' ? chosen.division : null;

				const found = projects === null ? undefined : projects.find( function( one ) { return one.id === draft.project } );

				return found !== undefined && typeof found.division === 'string' ? found.division : null;
			};

			return ( chosen !== undefined && draft.project !== '' && divisionList().length > 0 ? inner.api( 'crm-projects/list', { client : where.client } ) : Promise.resolve( null ) ).then( function( looked ) {

				if( inner.alive() !== true )
					return;

				const projects = looked !== null && looked.ok === true && Array.isArray( looked.body.projects ) === true ? looked.body.projects : null;

				draft.template_key = templateFor( Object.assign( {}, draft, { division : expected( projects ) } ), draft.templates, answers[0].body.documents, answers[1].body.standard ?? '' );

				editorOf( inner, { document : null, draft : draft, clients : answers[0].body.clients, settings : answers[0].body.settings, items : answers[0].body.items, offers : answers[1].body.offers, projects : [] } );
			} );
		} );
	};

	/**
	 *	Draw the editor. A document that is a draft comes as the answer of get; a new draft as { document: null, draft, clients, settings, items, offers }
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const editorOf = function( inner, view ) {

		const draft = view.document === null ? view.draft : draftOf( view.document );
		const fields = {};
		const plain = isPlain( draft );
		const regular = draft.vat_mode === 'regular';
		const settings = view.settings;
		const clients = view.clients;
		const items = view.items;
		const offers = view.offers;
		const pdfData = kit.data( KEY );
		const form = inner.form;

		if( view.document !== null )
			draft.templates = view.templates;

		// A credit note is given what its invoice has given back before it, which its sums are rounded on
		draft.before = beforeOf( view.credit_before );

		// A draft that was made from another document has none yet where the kinds differ: it starts with the template a new one of its kind does, and is saved with it
		if( view.document !== null && draft.template_key === '' && templateFor( draft, draft.templates, view.history ?? [], view.standard ?? '' ) !== '' ) {
			draft.template_key = templateFor( draft, draft.templates, view.history ?? [], view.standard ?? '' );
			draft.dirty = true;
			draft.rev++;
			form.dirty = true;
		}

		own.saving = false;
		own.stale = false;
		own.before = null;
		own.queued = false;
		own.loud = false;
		own.running = Promise.resolve( false );
		own.pending = 0;
		inner.reveal();

		// --- what the person types goes into the draft; a field that matters for a sum draws the sums again
		// Every change is a state of the draft that is counted: a save knows which one it carries, so that an answer that comes after the person typed on never says the draft is stored
		const touch = function() {
			draft.dirty = true;
			draft.rev++;
			form.dirty = true;
			showSaved();
		};

		const mark = function( name, on ) {
			if( fields[name] !== undefined ) {
				fields[name].classList.toggle( 'err', on );

				if( on === true )
					fields[name].setAttribute( 'aria-invalid', 'true' );
				else
					fields[name].removeAttribute( 'aria-invalid' );
			}
		};

		const bind = function( name, key, node ) {
			fields[name] = node;
			node.addEventListener( 'input', function() {
				draft[key] = node.value;
				touch();
				mark( name, false );
			} );
			watch( node );
			return node;
		};

		// What a save does with the division the server stored: the field shows it where the person chose none (set where the field is made)
		let adoptDivision = function() {};

		// The items the picker offers are those that fit the division the draft has at the moment (the items of a line that is in the draft stay as they are: a line holds its own words and numbers); the list of the picker is drawn
		// anew where the division changes (set where the picker is made)
		let redrawItems = function() {};
		const offered = function() { return items.filter( function( one ) { return itemFits( one.division ?? '', draft.division ) } ) };

		// --- the head
		const gross = kit.el( 'span', { class : 'big num', id : 'gross' } );
		const savedAt = kit.el( 'span', { class : 'sub', id : 'saved' } );
		const message = kit.el( 'div', { id : 'message' } );
		const heading = kit.el( 'h1' );
		const showSaved = function() {
			heading.textContent = draft.id === 0 ? kit.t( 'doc.editor-new', kit.t( 'category.'+ draft.category ) ) : kit.t( 'doc.editor-title', kit.t( 'category.'+ draft.category ) );
			savedAt.textContent = draft.id === 0 ? kit.t( 'doc.editor-unsaved' ) : ( draft.dirty === true ? kit.t( 'doc.editor-changed' ) : kit.t( 'doc.editor-saved', kit.hm( draft.updated ) ) );
		};

		const refuse = function( answer, fallback ) {

			const sentence = inner.failed( answer, fallback );
			const field = answer.body !== null && typeof answer.body === 'object' && typeof answer.body.field === 'string' ? answer.body.field : '';

			kit.clear( message );
			message.appendChild( kit.note( 'bad', sentence ) );

			// A line that is refused for something no field of it holds (a rate the line does not show, a wrong format) is marked at its title
			const named = fields[field] !== undefined ? field : ( /^lines\.[0-9]+/.test( field ) === true ? field.replace( /^(lines\.[0-9]+).*$/, '$1.title' ) : '' );

			if( named !== '' && fields[named] !== undefined ) {
				mark( named, true );
				fields[named].focus();
			}
		};

		const codeOf = function( answer ) {
			return answer.body !== null && typeof answer.body === 'object' && typeof answer.body.code === 'string' ? answer.body.code : '';
		};

		/**
		 *	The draft was written in another window since this one read it: nothing is saved from here any more, the sentence says so, and the button reloads the draft from the server. What was typed here stays on the screen
		 *	(and the page still asks before it is left) until the person reloads
		 *
		 *	@param		{Object}	answer
		 *
		 *	@return		{void}
		 */
		const conflict = function( answer ) {

			own.stale = true;
			own.queued = false;
			form.dirty = true;

			kit.clear( message );
			message.appendChild( kit.note( 'bad', kit.errorText( answer, 'doc.error-save' ) ) );
			message.appendChild( kit.el( 'button', { type : 'button', class : 'btn', id : 'reload', text : kit.t( 'doc.reload' ), on : { click : function() {

				// What was typed here since the last save is dropped by a yes and by nothing else
				( draft.dirty === true ? kit.ask( { title : kit.t( 'doc.reload-title' ), text : kit.t( 'doc.reload-text' ), yes : kit.t( 'doc.reload-yes' ), danger : true } ) : Promise.resolve( true ) ).then( function( yes ) {

					if( yes !== true || inner.alive() !== true )
						return;

					own.stale = false;
					form.dirty = false;
					inner.route();
				} );
			} } } ) );
			savedAt.textContent = kit.t( 'doc.editor-stale' );
		};

		/**
		 *	Save the draft: made on the first save, changed on the others. The answer is the document; the address follows the id. One save is on its way at a time; a save asked for meanwhile waits for it and is the one the caller hears of.
		 *	What the answer says is said of the state that was sent: where the person typed on since, the draft is still unsaved, nothing says "saved", the leave guard stays and the next save follows at once
		 *
		 *	@param		{boolean}	quiet						A save the person did not ask for says nothing of a refusal
		 *
		 *	@return		{Promise}									true when the draft is stored as it stands
		 */
		const save = function( quiet ) {

			wn.clearTimeout( own.pending );
			own.pending = 0;

			// A draft that was written elsewhere is not written from here any more: what is typed here stays on the screen until the person reloads
			if( own.stale === true )
				return Promise.resolve( false );

			if( own.saving === true ) {
				own.queued = true;
				own.loud = own.loud === true || quiet !== true;
				return own.running;
			}

			own.saving = true;

			const sent = draft.rev;
			const posted = payloadOf( draft );

			own.running = inner.api( 'crm-documents/save', posted ).then( function( answer ) {

				own.saving = false;

				if( inner.alive() !== true )
					return false;

				const loud = own.loud === true || quiet !== true;
				const stored = codeOf( answer ) === 'crm_documents_draft_changed' && answer.body.document !== null && typeof answer.body.document === 'object' ? answer.body.document : null;
				let saved = answer.ok === true ? answer.body.document : null;

				// A save whose answer was lost is stored all the same, and the next one names the version it had before: it meets its own write. The server says what is stored, and where that is what was posted - by this save, or by the save before
				// whose answer did not come - nothing was written elsewhere and nothing is lost. What is stored being another text is the write of another window
				if( stored !== null && holds( stored, posted, draft.templates ) === true )
					saved = stored;
				else if( stored !== null && holds( stored, own.before, draft.templates ) === true ) {

					own.before = null;
					own.queued = false;
					own.loud = false;
					draft.version = stored.version ?? draft.version;
					draft.updated = stored.updated;
					draft.erechnung = stored.erechnung || null;

					if( answer.body.credit_before !== undefined )
						draft.before = beforeOf( answer.body.credit_before );

					return save( loud === false );
				}

				if( saved === null ) {

					own.queued = false;
					own.loud = false;

					if( codeOf( answer ) === 'crm_documents_draft_changed' ) {
						conflict( answer );
						return false;
					}

					// The answer did not say whether it was stored
					own.before = posted;

					// What was refused is the state that was sent. The person typed on since - a position was taken out, a text was cut - and the sentence would name a position that is no longer there: the state that stands is sent instead
					if( sent !== draft.rev )
						return save( loud === false );

					if( loud === true )
						refuse( answer, 'doc.error-save' );

					// The head says why, whether or not the person asked for the save
					showSaved();
					savedAt.textContent = kit.t( 'doc.editor-changed' )+ ' - '+ kit.errorText( answer, 'doc.error-save' );

					return false;
				}

				const lostSend = own.before;

				own.before = null;

				// A new draft that met a draft which holds neither what was sent nor the save whose answer was lost was written by another window since: nothing is saved over it from here, the draft that is stored is the address,
				// and the person decides in the view of a conflict
				if( answer.body.replayed === true && holds( saved, posted, draft.templates ) !== true && ( lostSend === null || holds( saved, lostSend, draft.templates ) !== true ) ) {

					draft.id = saved.id;
					draft.version = saved.version ?? draft.version;
					wn.history.replaceState( null, '', '#draft-'+ saved.id );
					conflict( { ok : false, status : 409, handled : false, body : { error : 'the draft was written in another window', code : 'crm_documents_draft_changed' } } );

					return false;
				}

				kit.clear( message );
				Object.keys( fields ).forEach( function( name ) { mark( name, false ) } );

				if( draft.id === 0 ) {
					draft.id = saved.id;
					wn.history.replaceState( null, '', '#draft-'+ saved.id );
				}

				draft.updated = saved.updated;
				draft.version = saved.version ?? draft.version;
				draft.erechnung = saved.erechnung || null;

				// The division the server stored is the one the field shows: the one of the project or of the client where the person chose none
				adoptDivision( saved.division );

				// What the invoice of a credit note has given back is read again with every save, so that the sums do not rest on what was read when the editor opened
				if( answer.body.credit_before !== undefined )
					draft.before = beforeOf( answer.body.credit_before );

				// The state that was sent is stored; a later one is not. A new draft that met the draft of a save whose answer was lost holds what that save wrote: where that is not what was sent, what was sent is not stored and follows
				// as a save of the draft by its id
				const current = sent === draft.rev && ( answer.body.replayed !== true || holds( saved, posted, draft.templates ) === true );

				draft.dirty = current === false;
				form.dirty = current === false;
				showSaved();
				kit.refresh();

				if( plain === false )
					refreshSums();

				if( current === false && ( ready( draft ) === true || own.queued === true ) ) {
					own.queued = false;
					own.loud = false;
					return save( loud === false );
				}

				return true;
			} );

			return own.running;
		};

		/**
		 *	The draft changed: store it when it is whole enough to be stored - not at once, but when nothing has changed for a moment, so that a row of changes is one save. A field that is left stores it at once
		 *
		 *	@param		{boolean}	[now]						true where a field was left
		 *
		 *	@return		{void}
		 */
		const autosave = function( now ) {

			wn.clearTimeout( own.pending );
			own.pending = 0;

			if( draft.dirty !== true || ready( draft ) !== true || own.stale === true )
				return;

			if( now === true ) {
				save( true );
				return;
			}

			own.pending = wn.setTimeout( function() {
				own.pending = 0;

				if( inner.alive() === true )
					autosave( true );
			}, AUTOSAVE_MS );
		};

		/**
		 *	A control of the draft: a change stores it after a moment, leaving it at once
		 *
		 *	@param		{Object}	node
		 *
		 *	@return		{void}
		 */
		const watch = function( node ) {
			node.addEventListener( 'change', function() { autosave() } );
			node.addEventListener( 'blur', function() { autosave( true ) } );
		};

		/**
		 *	Save what is unsaved before a step that needs the draft as it stands
		 *
		 *	@return		{Promise}									true when the draft is stored
		 */
		const stored = function() {
			return draft.id !== 0 && draft.dirty === false ? Promise.resolve( true ) : save( false );
		};

		const askYear = function( year ) {
			return kit.ask( { title : kit.t( 'doc.year-title' ), text : kit.t( 'doc.year-text', year ), yes : kit.t( 'doc.year-yes', year ), danger : true } ).then( function( yes ) { return yes === true ? year : null } );
		};

		const closedYear = function() {

			const year = overYear( draft.date, kit.today() );

			return year === 0 ? Promise.resolve( 0 ) : askYear( year );
		};

		/**
		 *	Post the finalising. A page that has been open over the turn of the year does not know the year that is over: the server says so - 409 with the year - and the question is asked then, and the finalising posted once more
		 *
		 *	@param		{number}	year						The year that was confirmed, 0 for none
		 *
		 *	@return		{Promise}									The answer that is the last one
		 */
		const post = function( year ) {

			return inner.api( 'crm-documents/finalise', Object.assign( { id : String( draft.id ), version : String( draft.version ) }, year === 0 ? {} : { closed_year : String( year ) } ) ).then( function( answer ) {

				const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};

				if( answer.ok === true || inner.alive() !== true || body.code !== 'crm_documents_year_closed' || Array.isArray( body.params ) === false || Number.isInteger( body.params[0] ) === false || body.params[0] === year )
					return answer;

				return askYear( body.params[0] ).then( function( confirmed ) { return confirmed === null ? { ok : false, handled : true, status : 0, body : null, cancelled : true } : post( confirmed ) } );
			} );
		};

		// The finalising takes the click once: the button is shut, with its state said, from the click to the answer - and what is being saved is waited for, then what is unsaved is saved, and then the draft is written
		let finalising = false;
		let unfit = false;

		const busy = function( on ) {
			finalising = on;
			finaliseButton.disabled = on || unfit;
			finaliseButton.setAttribute( 'aria-busy', on ? 'true' : 'false' );
			finaliseButton.textContent = on ? kit.t( 'doc.editor-finalising' ) : kit.t( 'doc.editor-finalise' );
		};

		const finalise = function() {

			if( finalising === true || unfit === true )
				return;

			busy( true );

			stored().then( function( yes ) {

				if( yes !== true )
					return null;

				return kit.ask( { title : kit.t( 'doc.finalise-title' ), text : plain ? kit.t( 'doc.finalise-text-plain' ) : kit.t( 'doc.finalise-text' ), yes : kit.t( 'doc.finalise-yes' ) } );
			} ).then( function( yes ) {

				if( yes !== true )
					return null;

				return closedYear();
			} ).then( function( year ) {

				if( year === null || year === undefined )
					return null;

				return post( year ).then( function( answer ) {

					if( inner.alive() !== true || answer.cancelled === true )
						return;

					if( answer.ok !== true ) {

						if( codeOf( answer ) === 'crm_documents_draft_changed' )
							conflict( answer );
						else
							refuse( answer, 'doc.error-finalise' );

						return;
					}

					const made = answer.body.document;

					kit.refresh();
					kit.toast( made.number !== '' ? kit.t( 'doc.finalise-done', made.number ) : kit.t( 'doc.finalise-done-plain' ) );
					draft.dirty = false;
					form.dirty = false;
					wn.location.hash = '#document-'+ made.id;
				} );
			} ).then( function() { busy( false ) }, function( error ) { busy( false ); throw error } );
		};

		const remove = function() {

			// The first save of the draft is on its way: what it makes is what is deleted, and is asked about by its answer
			if( draft.id === 0 && own.saving === true ) {

				own.running.then( function() {

					if( inner.alive() === true )
						remove();
				} );

				return;
			}

			if( draft.id === 0 ) {

				const discard = function() {
					draft.dirty = false;
					form.dirty = false;
					wn.location.hash = '#documents';
				};

				// A draft that was never stored is dropped with what was typed: it is asked, as when the page is left with what was not stored, and where nothing was typed there is nothing to ask
				if( draft.dirty !== true ) {
					discard();
					return;
				}

				kit.ask( { title : kit.t( 'leave.title' ), text : kit.t( 'leave.text-form' ), yes : kit.t( 'leave.yes' ), danger : true } ).then( function( yes ) {

					if( yes === true && inner.alive() === true )
						discard();
				} );

				return;
			}

			kit.ask( { title : kit.t( 'doc.delete-title' ), text : kit.t( 'doc.delete-text' ), yes : kit.t( 'doc.delete-yes' ), danger : true } ).then( function( yes ) {

				if( yes !== true )
					return;

				kit.step( 'crm-documents/remove', { id : String( draft.id ), version : String( draft.version ) }, 'doc.error-remove' ).then( function( answer ) {

					if( answer.ok === true ) {
						kit.toast( kit.t( 'doc.delete-done' ) );
						draft.dirty = false;
						form.dirty = false;
						wn.location.hash = '#documents';
					}
				} );
			} );
		};

		const preview = function() {

			stored().then( function( yes ) {
				if( yes === true )
					wn.open( base()+ '/crm/preview/'+ draft.id, '_blank', 'noopener' );
			} );
		};

		// An offer, an invoice and a credit note name the client with its address: while the client has not entered it the draft can be written and seen, not finalised
		const finaliseButton = kit.el( 'button', { type : 'button', class : 'btn primary', id : 'finalise', text : kit.t( 'doc.editor-finalise' ), on : { click : finalise } } );
		const unready = kit.el( 'p', { class : 'state-note', id : 'finalise-unready', hidden : true, text : kit.t( 'doc.finalise-unready' ) } );

		// A template with a box for the owner's signature, over a layout that has none: said before the draft is finalised, which it may be all the same
		const unsigned = kit.el( 'p', { class : 'state-note', id : 'finalise-signature', hidden : true }, kit.t( 'doc.finalise-signature' ), pdfData !== null && pdfData.pdf !== undefined && pdfData.pdf.allowed === true ? kit.link( '#pdf-layout', kit.t( 'doc.finalise-signature-link' ) ) : kit.t( 'doc.finalise-signature-link' ), kit.t( 'doc.finalise-signature-end' ) );

		const showSigned = function() {

			const template = draft.templates.find( function( one ) { return one.key === draft.template_key } );

			unsigned.hidden = template === undefined || template.unsigned !== true;
		};

		inner.main.appendChild( crumbOf( inner, kit.t( 'category.'+ draft.category )+ ' · '+ kit.t( 'state.draft' ) ) );
		inner.main.appendChild( inner.head( heading, kit.badge( 'draft', kit.t( 'state.draft' ) ), savedAt, kit.el( 'span', { class : 'grow' } ), plain ? null : gross,
			kit.el( 'button', { type : 'button', class : 'btn', id : 'save', title : kit.t( 'save.shortcut' ), text : kit.t( 'doc.editor-save' ), on : { click : function() { save( false ) } } } ),
			finaliseButton,
			kit.menu( { label : '⋯', aria : kit.t( 'menu.more' ), items : [ { label : kit.t( 'doc.editor-preview' ), run : preview }, 'sep', { label : kit.t( 'doc.editor-delete' ), danger : true, run : remove } ] } ) ) );
		inner.main.appendChild( unready );
		inner.main.appendChild( unsigned );
		inner.main.appendChild( message );

		// Ctrl+S is the button Save; the autosave that is running is a save that is running
		kit.saver( 'draft', inner.main, function() { save( false ) }, undefined, function() { return own.saving === true } );

		// --- the block of the document
		const clientOptions = clients.filter( function( one ) { return one.active === true || String( one.id ) === draft.client_id } );
		const projectSelect = kit.el( 'select', { id : 'f-project', value : draft.project } );
		// The picker of the surface chooses a client by its number: the draft keeps the id, as the server has it
		const numberOf = function( id ) {
			const found = clients.find( function( one ) { return String( one.id ) === id } );
			return found === undefined ? '' : found.number;
		};
		const idOf = function( number ) {
			const found = clients.find( function( one ) { return one.number === number } );
			return found === undefined ? '' : String( found.id );
		};
		const clientPick = inner.clientField( { id : 'f-client_id', label : kit.t( 'doc.field-client' ), placeholder : kit.t( 'doc.field-client-choose' ) }, clientOptions, numberOf( draft.client_id ) );
		const offerSelect = kit.el( 'select', { id : 'f-parent_id', value : draft.parent_id }, kit.el( 'option', { value : '', text : kit.t( 'doc.field-offer-choose' ) } ), offers.map( function( one ) { return kit.el( 'option', { value : String( one.id ), text : one.number+ ' · '+ one.client_title } ) } ) );
		const templateSelect = kit.el( 'select', { id : 'f-template_key', value : draft.template_key }, kit.el( 'option', { value : '', text : kit.t( 'doc.field-template-choose' ) } ), draft.templates.map( function( one ) { return kit.el( 'option', { value : one.key, text : one.name } ) } ) );
		const inputsBox = kit.el( 'div', { class : 'inputs' } );
		const clientBox = kit.el( 'div', { class : 'card pad', id : 'client-box' } );

		const drawInputs = function() {

			kit.clear( inputsBox );

			const template = draft.templates.find( function( one ) { return one.key === draft.template_key } );

			( template === undefined ? [] : template.inputs ).forEach( function( input ) {

				const name = 'inputs.'+ input.name;
				const control = input.multiline === true ? kit.el( 'textarea', { id : 'f-'+ name, rows : 4, class : 'area', value : draft.inputs[input.name] ?? '' } ) : kit.el( 'input', { id : 'f-'+ name, type : 'text', value : draft.inputs[input.name] ?? '' } );

				fields[name] = control;
				control.addEventListener( 'input', function() {
					draft.inputs[input.name] = control.value;
					touch();
					mark( name, false );
				} );
				watch( control );
				inputsBox.appendChild( kit.el( 'label', { class : 'field' }, kit.el( 'span', { text : input.label+ ( input.required === true ? ' *' : '' ) } ), control ) );
			} );
		};

		/**
		 *	The projects the select offers: the client's open ones and the one the draft names. A list that came from the server is the last word - a project that is not in it is no project of this client, and the
		 *	draft names none
		 *
		 *	@param		{Array}			projects
		 *	@param		{boolean}		[settled]
		 *
		 *	@return		{void}
		 */
		const fillProjects = function( projects, settled ) {

			const found = projects.some( function( one ) { return one.id === draft.project } );

			if( settled === true && found === false )
				draft.project = '';

			kit.clear( projectSelect );
			projectSelect.appendChild( kit.el( 'option', { value : '', text : kit.t( 'doc.field-project-none' ) } ) );
			projects.filter( function( one ) { return one.done !== true || one.id === draft.project } ).forEach( function( one ) { projectSelect.appendChild( kit.el( 'option', { value : one.id, text : kit.projectLabel( one.id )+ ' · '+ one.title } ) ) } );
			projectSelect.value = draft.project;
		};

		fillProjects( view.document === null ? [] : ( view.projects || [] ) );
		fields.client_id = clientPick.input;
		watch( clientPick.input );
		bind( 'project', 'project', projectSelect );
		bind( 'parent_id', 'parent_id', offerSelect );
		bind( 'template_key', 'template_key', templateSelect );
		templateSelect.addEventListener( 'change', drawInputs );
		templateSelect.addEventListener( 'change', showSigned );
		showSigned();

		/**
		 *	The client the draft is for now: the chosen one, for a contract the one of its offer
		 *
		 *	@return		{string}									Its id; '' for none
		 */
		const chosenClient = function() {

			const chosen = draft.category === 'contract' ? offers.find( function( one ) { return String( one.id ) === draft.parent_id } ) : null;

			return chosen === undefined || chosen === null ? draft.client_id : String( chosen.client_id );
		};

		/**
		 *	The sentence over the draft and the state of the button Festschreiben: off while the client of an offer, an invoice or a credit note is not ready for an invoice
		 *
		 *	@return		{void}
		 */
		const showReady = function() {

			const known = clients.find( function( one ) { return String( one.id ) === chosenClient() } );
			const blocked = plain === false && known !== undefined && known.ready === false;

			unfit = blocked;
			finaliseButton.disabled = blocked || finalising;
			unready.hidden = blocked === false;
		};

		const drawClient = function() {

			kit.clear( clientBox );

			const id = chosenClient();
			const known = clients.find( function( one ) { return String( one.id ) === id } );

			showReady();

			const owed = kit.el( 'span', { id : 'client-open', text : '…' } );
			const where = kit.el( 'span', { id : 'client-address', text : '…' } );

			clientBox.appendChild( kit.el( 'h3', { text : kit.t( 'doc.block-client' ) } ) );

			if( known === undefined ) {
				fillProjects( [], true );
				clientBox.appendChild( kit.el( 'p', { class : 'state-note', text : kit.t( 'doc.client-none' ) } ) );
				return;
			}

			// The projects of the client are the field Project's options
			inner.api( 'crm-projects/list', { client : id } ).then( function( answer ) {
				// The answer of a client that was left again, before it came, is for nobody: the list of the client chosen now is the one that is drawn
				if( answer.ok === true && inner.alive() === true && projectSelect.parentNode !== null && chosenClient() === id )
					fillProjects( answer.body.projects, true );
			} );

			clientBox.appendChild( kit.kv( [
				[ known.bare === true ? kit.t( 'doc.client-email' ) : kit.t( 'doc.client-name' ), known.title ],
				[ kit.t( 'doc.client-number' ), known.number ],
				[ kit.t( 'doc.client-address' ), where ],
				[ kit.t( 'doc.client-open' ), owed ],
			] ) );

			// The address and what the client still owes are the client's own: asked for when the client is chosen, and in no list
			inner.api( 'crm-clients/get', { id : id } ).then( function( answer ) {

				if( answer.ok !== true || inner.alive() !== true || where.parentNode === null )
					return;

				const card = answer.body.client;

				const lines = [ card.street, ( card.zip+ ' '+ card.city ).trim(), card.country !== '' && card.country !== 'DE' ? card.country : '' ].filter( function( part ) { return part !== '' } );
				const part = card.packages !== null && typeof card.packages === 'object' && card.packages[KEY] !== undefined ? card.packages[KEY] : null;

				kit.clear( where );
				kit.append( where, lines.length === 0 ? [ '–' ] : lines.map( function( line, index ) { return [ index === 0 ? null : kit.el( 'br' ), line ] } ) );
				adoptPart( part );
				owed.textContent = part === null ? '–' : cash( part.open );
			} );
		};

		// The buyer reference the field was last filled with by the client (or held when the editor opened): the field follows the client as long as the person has typed no other
		let prefilled = draft.buyer_reference;

		/**
		 *	Another client is chosen: the buyer reference of the draft follows it where the person has typed none of their own - the field is empty or holds the reference of the client before
		 *
		 *	@return		{void}
		 */
		const prefillReference = function() {

			const known = clients.find( function( one ) { return String( one.id ) === chosenClient() } );

			if( REFERENCING.includes( draft.category ) === false || known === undefined || fields.buyer_reference === undefined || draft.buyer_reference !== prefilled )
				return;

			prefilled = known.buyer_reference;
			draft.buyer_reference = prefilled;
			fields.buyer_reference.value = prefilled;
			touch();
		};

		// Another client has other projects: the draft names none until one is chosen
		const clientChanged = function() {
			draft.project = '';
			drawClient();
			prefillReference();

			if( plain === false )
				drawLines();
		};

		// The client is chosen or let go: the draft follows it, and then what hangs on the client
		clientPick.listen( function( chosen ) {
			draft.client_id = chosen === null ? '' : idOf( chosen.value );
			touch();
			mark( 'client_id', false );
			autosave();
			clientChanged();
		} );
		offerSelect.addEventListener( 'change', clientChanged );

		// --- the division: a choice where the business has divisions. A draft that is told none follows its project and its client - the server's rule, and the field shows the one the server answers; a choice of the person
		// is posted with every save and is not put back. A credit note has the division of its invoice
		const divisionSelect = kit.el( 'select', { id : 'f-division', disabled : draft.category === 'credit' } );
		const divisionKept = [];
		let followOption = null;

		const keepDivision = function( key ) {
			if( divisionLost( key ) === true && divisionKept.includes( key ) === false )
				divisionKept.push( key );
		};

		const drawDivision = function() {

			kit.clear( divisionSelect );
			followOption = null;

			if( draft.division === null ) {
				followOption = kit.el( 'option', { value : FOLLOW, text : kit.t( 'doc.field-division-follow' ) } );
				divisionSelect.appendChild( followOption );
			}

			divisionChoices( divisionKept ).forEach( function( choice ) { divisionSelect.appendChild( kit.el( 'option', { value : choice[0], text : choice[1] } ) ) } );
			divisionSelect.value = draft.division === null ? FOLLOW : draft.division;
		};

		adoptDivision = function( stored ) {

			if( draft.divisionChosen === true || typeof stored !== 'string' || divisionList().length === 0 )
				return;

			keepDivision( stored );

			// A field that shows what the server stored is left as it is: nothing is drawn anew under the hand that is on it
			if( stored !== draft.division || followOption !== null ) {
				draft.division = stored;
				drawDivision();
				redrawItems();
			}
		};

		keepDivision( draft.division );
		drawDivision();
		fields.division = divisionSelect;

		// The choice is the draft's before the field is watched: the save that the change of the field asks for after a moment finds a draft that was changed
		divisionSelect.addEventListener( 'change', function() {

			// The choice that says the draft follows its project and its client is no division: nothing is posted for it
			draft.division = divisionSelect.value === FOLLOW ? null : divisionSelect.value;
			draft.divisionChosen = draft.division !== null;

			// The choice that says the draft follows its project and its client is made of nothing the person can choose a second time
			if( draft.division !== null && followOption !== null && followOption.parentNode === divisionSelect ) {
				divisionSelect.removeChild( followOption );
				followOption = null;
			}

			redrawItems();
			touch();
			mark( 'division', false );
		} );
		watch( divisionSelect );

		const rows = [
			[ kit.t( 'doc.document-kind' ), kit.t( 'category.'+ draft.category ) ],
			draft.category === 'contract' ? [ kit.t( 'doc.field-offer' ), kit.el( 'span', {}, offerSelect, kit.el( 'span', { class : 'state-note', text : kit.t( 'doc.field-offer-follow' ) } ) ) ]
				// A credit note is the client's of its invoice: the client is told, not chosen
				: ( draft.category === 'credit' ? [ kit.t( 'doc.field-client' ), kit.el( 'span', { id : 'f-client_text' }, clientOptions.filter( function( one ) { return String( one.id ) === draft.client_id } ).map( function( one ) { return one.number+ ' · '+ one.title } ).join( '' ) ) ] : [ kit.t( 'doc.field-client' ), clientPick.node ] ),
			[ kit.t( 'doc.field-project' ), projectSelect ],
		];

		const dl = kit.el( 'dl', { class : 'kv stacked' }, rows.map( function( row ) { return [ kit.el( 'dt', { text : row[0] } ), kit.el( 'dd', {}, row[1] ) ] } ) );
		const field = function( label, node, id ) {
			dl.appendChild( kit.el( 'dt', {}, kit.el( 'label', { for : id, text : label } ) ) );
			dl.appendChild( kit.el( 'dd', {}, node ) );
		};
		const optional = function( key ) { return kit.t( key )+ ' ('+ kit.t( 'form.optional' )+ ')' };

		if( divisionList().length > 0 )
			field( kit.t( 'doc.field-division' ), draft.category === 'credit' ? [ divisionSelect, kit.el( 'span', { class : 'state-note', id : 'f-division-credit', text : kit.t( 'doc.field-division-credit' ) } ) ] : divisionSelect, 'f-division' );

		field( kit.t( 'doc.field-date' ), bind( 'date', 'date', kit.el( 'input', { id : 'f-date', type : 'date', value : draft.date } ) ), 'f-date' );

		if( plain === true )
			field( kit.t( 'doc.field-title' ), bind( 'title', 'title', kit.el( 'input', { id : 'f-title', type : 'text', value : draft.title, maxlength : '120' } ) ), 'f-title' );
		else {
			if( draft.category === 'invoice' )
				field( optional( 'doc.field-due' ), bind( 'due_date', 'due_date', kit.el( 'input', { id : 'f-due_date', type : 'date', value : draft.due_date } ) ), 'f-due_date' );

			if( draft.category === 'offer' )
				field( optional( 'doc.field-valid' ), bind( 'valid_until', 'valid_until', kit.el( 'input', { id : 'f-valid_until', type : 'date', value : draft.valid_until } ) ), 'f-valid_until' );

			dl.appendChild( kit.el( 'dt', { text : optional( 'doc.field-period' ) } ) );
			dl.appendChild( kit.el( 'dd', { class : 'pair' },
				bind( 'period_from', 'period_from', kit.el( 'input', { id : 'f-period_from', type : 'date', value : draft.period_from, 'aria-label' : kit.t( 'doc.field-period-from' ) } ) ),
				bind( 'period_to', 'period_to', kit.el( 'input', { id : 'f-period_to', type : 'date', value : draft.period_to, 'aria-label' : kit.t( 'doc.field-period-to' ) } ) ) ) );

			if( REFERENCING.includes( draft.category ) === true )
				field( optional( 'doc.field-buyer-reference' ), bind( 'buyer_reference', 'buyer_reference', kit.el( 'input', { id : 'f-buyer_reference', type : 'text', value : draft.buyer_reference, maxlength : '100', autocomplete : 'off' } ) ), 'f-buyer_reference' );
		}

		field( kit.t( 'doc.field-template' ), templateSelect, 'f-template_key' );

		const reverse = plain === false && regular === true && draft.category !== 'credit'
			? kit.el( 'label', { class : 'check' }, kit.el( 'input', { type : 'checkbox', id : 'f-reverse_charge', checked : draft.reverse_charge, on : { change : function( event ) {
				draft.reverse_charge = event.target.checked;
				touch();
				drawLines();
				autosave();
			} } } ), ' '+ kit.t( 'doc.field-reverse' ) )
			: null;

		inner.main.appendChild( kit.el( 'div', { class : 'cols-3' }, kit.el( 'div', { class : 'card pad' }, kit.el( 'h3', { text : kit.t( 'doc.block-document' ) } ), dl, inputsBox, reverse ), clientBox ) );

		drawInputs();
		drawClient();
		showSaved();

		// --- the lines
		const lineBox = kit.el( 'div', { class : 'docline gap', id : 'lines' } );
		let totalsNode = null;
		let adder = null;

		const refreshSums = function() {

			const totals = totalsOf( draft );

			gross.textContent = cash( totals.gross );
			lineBox.querySelectorAll( '.amount' ).forEach( function( cell, index ) { cell.textContent = cash( totals.amounts[index] ) } );

			const box = totalsNode;

			if( box === null )
				return;

			kit.clear( box );
			box.appendChild( kit.el( 'div', { class : 'row' }, kit.el( 'span', { text : kit.t( 'doc.totals-net' ) } ), kit.el( 'span', { class : 'num', text : cash( totals.net ) } ) ) );

			if( regular === true && draft.reverse_charge === false )
				totals.rates.forEach( function( entry ) {
					box.appendChild( kit.el( 'div', { class : 'row' }, kit.el( 'span', { text : kit.t( 'doc.totals-vat', rateOf( entry.rate ), cash( entry.net ) ) } ), kit.el( 'span', { class : 'num', text : cash( entry.vat ) } ) ) );
				} );

			box.appendChild( kit.el( 'div', { class : 'row sum' }, kit.el( 'span', { text : kit.t( 'doc.totals-gross' ) } ), kit.el( 'span', { class : 'num', text : cash( totals.gross ) } ) ) );
			box.appendChild( kit.el( 'p', { class : 'state-note', text : draft.reverse_charge === true && regular === true ? kit.t( 'doc.vat-regular' )+ ' · '+ kit.t( 'doc.vat-reverse' ) : kit.t( 'doc.vat-'+ draft.vat_mode ) } ) );

			if( draft.erechnung !== null )
				box.appendChild( checklist( draft.erechnung ) );
		};

		const lineField = function( index, key, props, cls ) {

			const name = 'lines.'+ index+ '.'+ key;
			const line = draft.lines[index];
			const control = key === 'description'
				? kit.el( 'textarea', Object.assign( { id : 'f-'+ name, rows : Math.min( 4, Math.max( 1, line[key].split( '\n' ).length ) ), class : 'desc', value : line[key] }, props ) )
				: kit.el( 'input', Object.assign( { id : 'f-'+ name, type : 'text', class : cls || '', value : line[key] }, props ) );

			fields[name] = control;
			control.addEventListener( 'input', function() {
				line[key] = control.value;
				touch();
				mark( name, false );

				if( key === 'qty' || key === 'price' )
					control.classList.toggle( 'err', key === 'qty' ? money.amount( control.value, 'qty' ) === null : money.amount( control.value, 'price' ) === null );

				refreshSums();
			} );
			watch( control );

			return control;
		};

		// The second unit is the one of the electronic invoice, which only a business customer is sent: for any other the line keeps the unit code of its position, and the field is not shown
		const forBusiness = function() {

			const known = clients.find( function( one ) { return String( one.id ) === chosenClient() } );

			return known !== undefined && known.business === true;
		};

		const drawLines = function() {

			const electronic = forBusiness();

			kit.clear( lineBox );

			Object.keys( fields ).filter( function( name ) { return name.indexOf( 'lines.' ) === 0 } ).forEach( function( name ) { delete fields[name] } );

			const rates = settings.rates;
			const table = kit.el( 'table', { class : 'tbl ed' },
				kit.el( 'thead', {}, kit.el( 'tr', {}, kit.el( 'th', { text : '#' } ), kit.el( 'th', { class : 'wide', text : kit.t( 'doc.column-title' ) } ), kit.el( 'th', { class : 'r qty', text : kit.t( 'doc.column-qty' ) } ), kit.el( 'th', { class : 'unit', text : kit.t( 'doc.column-unit' ) } ), kit.el( 'th', { class : 'r price', text : kit.t( 'doc.column-price' ) } ), regular ? kit.el( 'th', { class : 'r rate', text : kit.t( 'doc.column-rate' ) } ) : null, kit.el( 'th', { class : 'r amount-head', text : kit.t( 'doc.column-amount' ) } ), kit.el( 'th', {} ) ) ),
				kit.el( 'tbody', {}, draft.lines.map( function( line, index ) {

					const rate = regular === true
						? kit.el( 'select', { id : 'f-lines.'+ index+ '.vat_rate', 'aria-label' : kit.t( 'doc.column-rate' ), class : 'rate', value : String( draft.reverse_charge === true ? 0 : line.vat_rate ), disabled : draft.reverse_charge === true, on : { change : function( event ) {
							line.vat_rate = Number( event.target.value );
							touch();
							refreshSums();
							autosave();
						} } }, ( rates.includes( line.vat_rate ) ? rates : rates.concat( [ line.vat_rate ] ) ).map( function( one ) { return kit.el( 'option', { value : String( one ), text : rateOf( one ) } ) } ) )
						: null;

					if( rate !== null )
						fields['lines.'+ index+ '.vat_rate'] = rate;

					// The unit of the electronic invoice: the code of the position, which the line may change
					const unitCode = kit.el( 'select', { id : 'f-lines.'+ index+ '.unit_code', 'aria-label' : kit.t( 'doc.column-unit-code' ), class : 'unit-code', value : line.unit_code, on : { change : function( event ) {
						line.unit_code = event.target.value;
						touch();
					} } }, kit.el( 'option', { value : '', text : kit.t( 'doc.unitcode-none' ) } ), UNIT_CODES.map( function( code ) { return kit.el( 'option', { value : code, text : kit.t( 'doc.unitcode-'+ code.toLowerCase() ) } ) } ) );

					fields['lines.'+ index+ '.unit_code'] = unitCode;
					watch( unitCode );

					// The description is a disclosure: open on a wide window, where the table has the room, and on the phone where the line has one
					const more = kit.el( 'details', { class : 'desc-box' }, kit.el( 'summary', { text : kit.t( 'doc.column-description' ) } ), lineField( index, 'description', { placeholder : kit.t( 'doc.line-description' ), 'aria-label' : kit.t( 'doc.column-description' ) } ) );

					more.open = kit.phone() === false || line.description !== '';

					const lineRow = kit.el( 'tr', { class : 'plain' },
						kit.el( 'td', { class : 'muted', dataset : { col : 'num' }, text : String( index + 1 ) } ),
						kit.el( 'td', { dataset : { col : 'title' } }, lineField( index, 'title', { 'aria-label' : kit.t( 'doc.column-title' ) } ), more ),
						kit.el( 'td', { dataset : { col : 'desc' } } ),
						kit.el( 'td', { dataset : { col : 'qty', label : kit.t( 'doc.column-qty' ) } }, lineField( index, 'qty', { 'aria-label' : kit.t( 'doc.column-qty' ), inputmode : 'decimal' }, 'r' ) ),
						kit.el( 'td', { dataset : { col : 'unit', label : kit.t( 'doc.column-unit' ) } }, lineField( index, 'unit', { 'aria-label' : kit.t( 'doc.column-unit' ) } ), electronic === true ? unitCode : null ),
						kit.el( 'td', { dataset : { col : 'price', label : kit.t( 'doc.column-price' ) } }, lineField( index, 'price', { 'aria-label' : kit.t( 'doc.column-price' ), inputmode : 'decimal' }, 'r' ) ),
						rate === null ? null : kit.el( 'td', { dataset : { col : 'rate', label : kit.t( 'doc.column-rate' ) } }, rate ),
						kit.el( 'td', { class : 'r num amount', dataset : { col : 'amount', label : kit.t( 'doc.column-amount' ) }, text : '' } ),
						kit.el( 'td', { dataset : { col : 'del' } }, kit.iconButton( 'trash-2', kit.t( 'doc.line-remove' ), { class : 'del', danger : true, dataset : { del : index }, on : { click : function() {
							draft.lines.splice( index, 1 );
							touch();
							drawLines();
							autosave();
						} } } ) ) );

					arrange( lineRow, kit.phone() );

					return lineRow;
				} ),
				kit.el( 'tr', { class : 'plain', dataset : { picker : '1' } }, kit.el( 'td' ), kit.el( 'td', { colspan : regular ? '7' : '6' }, picker() ) ) ) );

			inner.keepRoles( table );
			totalsNode = kit.el( 'div', { class : 'card totals', id : 'totals' } );
			lineBox.appendChild( kit.el( 'div', { class : 'card wrap-x' }, table ) );
			lineBox.appendChild( totalsNode );
			lineBox.appendChild( kit.el( 'p', { class : 'state-note', id : 'lines-hint', text : kit.t( 'doc.lines-hint' ) } ) );
			refreshSums();
		};

		/**
		 *	The row that finds an item of the catalogue and inserts it as a line
		 *
		 *	@return		{Object}
		 */
		const picker = function() {

			const input = kit.el( 'input', { id : 'additem', type : 'text', list : 'items', placeholder : kit.t( 'doc.line-find' ), autocomplete : 'off', 'aria-label' : kit.t( 'doc.line-find' ) } );

			adder = input;

			/**
			 *	Insert a line: the item of the catalogue the field names; with free true - the Enter - the first item the text finds (firstItem()), and where it finds none the text is a line of its own, one piece, empty
			 *	unit and price, and the cursor goes to its price
			 *
			 *	@param		{boolean}	free
			 *
			 *	@return		{void}
			 */
			const insert = function( free ) {

				const typed = input.value.trim();
				const wanted = typed.toLowerCase();

				// The change a browser reports takes the item that was chosen from the list, the title as it is; the Enter takes the first item the list offers for the text
				const item = free === true ? firstItem( offered(), typed ) : ( wanted === '' ? undefined : offered().find( function( one ) { return one.title.toLowerCase() === wanted } ) );

				if( item === undefined && ( free !== true || typed === '' ) )
					return;

				// The field is empty from here on: the change a browser reports after the Enter finds nothing to insert
				input.value = '';

				const line = lineOf( undefined, regular === true ? ( item !== undefined && settings.rates.includes( item.vat_rate ) ? item.vat_rate : ( settings.rates[0] ?? 0 ) ) : 0 );

				line.title = item === undefined ? typed : item.title;

				if( item !== undefined ) {
					line.description = item.description;
					line.unit = item.unit;
					line.unit_code = item.unit_code;
					line.price = money.field( item.price_net );
				}

				draft.lines.push( line );
				touch();
				drawLines();

				if( item === undefined )
					fields['lines.'+ ( draft.lines.length - 1 )+ '.price'].focus();
				else
					adder.focus();

				autosave();
			};

			input.addEventListener( 'change', function() { insert( false ) } );
			input.addEventListener( 'keydown', function( event ) {
				if( event.key === 'Enter' ) {
					event.preventDefault();
					insert( true );
				}
			} );

			const itemList = kit.el( 'datalist', { id : 'items' } );

			redrawItems = function() {
				kit.clear( itemList );
				offered().forEach( function( one ) { itemList.appendChild( kit.el( 'option', { value : one.title, text : one.unit+ ' · '+ cash( one.price_net ) } ) ) } );
			};
			redrawItems();

			return kit.el( 'span', { class : 'picker' }, input,
				itemList,
				kit.el( 'button', { type : 'button', class : 'btn sm', id : 'addline', text : kit.t( 'doc.line-add' ), on : { click : function() {
					draft.lines.push( lineOf( undefined, regular === true ? ( settings.rates[0] ?? 0 ) : 0 ) );
					touch();
					drawLines();
					fields['lines.'+ ( draft.lines.length - 1 )+ '.title'].focus();
				} } } ) );
		};

		if( plain === false ) {
			inner.main.appendChild( lineBox );
			drawLines();
		}
	};

	// --- the settings of the documents ----------------------------------------------------------------------------

	const VAT_MODES = [ 'small_business', 'regular' ];

	// The fields of the form: the section they stand in, the key of the setting, the kind of the control and how wide its text may be
	const SETTING_FIELDS = [
		[ 'invoices', 'vat_mode', 'select', 0 ], [ 'invoices', 'vat_rates_percent', 'text', 80 ], [ 'invoices', 'payment_days', 'short', 3 ], [ 'invoices', 'offer_days', 'short', 3 ], [ 'invoices', 'currency', 'short', 5 ],
		[ 'numbers', 'number_offer', 'text', 40 ], [ 'numbers', 'start_offer', 'short', 9 ], [ 'numbers', 'number_invoice', 'text', 40 ], [ 'numbers', 'start_invoice', 'short', 9 ], [ 'numbers', 'number_credit', 'text', 40 ], [ 'numbers', 'start_credit', 'short', 9 ],
		[ 'seller', 'seller_street', 'text', 120 ], [ 'seller', 'seller_zip', 'short', 12 ], [ 'seller', 'seller_city', 'text', 80 ], [ 'seller', 'seller_country', 'short', 2 ], [ 'seller', 'seller_contact', 'text', 120 ], [ 'seller', 'seller_phone', 'text', 40 ],
		[ 'seller', 'seller_email', 'text', 160 ], [ 'seller', 'vat_id', 'text', 22 ], [ 'seller', 'tax_id', 'text', 40 ], [ 'seller', 'vat_exempt_text', 'text', 200 ],
		[ 'bank', 'bank_name', 'text', 80 ], [ 'bank', 'iban', 'text', 42 ], [ 'bank', 'bic', 'text', 11 ], [ 'bank', 'paypal', 'text', 80 ],
	];

	/**
	 *	The rates of the setting as a person writes them: hundredths of a percent as 19; 7; 5,5
	 *
	 *	@param		{string}	list						1900,700,550
	 *
	 *	@return		{string}
	 */
	const ratesText = function( list ) {
		return String( list ).split( ',' ).filter( function( part ) { return /^[0-9]+$/.test( part ) } ).map( function( part ) {
			const rate = Number( part );
			const fraction = String( rate % 100 ).padStart( 2, '0' ).replace( /0+$/, '' );

			return Math.floor( rate / 100 )+ ( fraction === '' ? '' : sign()+ fraction );
		} ).join( '; ' );
	};

	/**
	 *	@param		{Object}	inner
	 *
	 *	@return		{void}
	 */
	const settingsPage = function( inner ) {

		inner.loading();

		inner.api( 'crm/settings-get' ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'doc.error-load', function() { inner.route() } );
				return;
			}

			drawSettings( inner, answer.body );
		} );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm/settings-get has it
	 *
	 *	@return		{void}
	 */
	const drawSettings = function( inner, body ) {

		const form = inner.form;
		const settings = body.settings;
		const part = body.packages !== null && typeof body.packages === 'object' && body.packages[KEY] !== undefined ? body.packages[KEY] : { next : {}, templates : {}, pdf : { on : false, allowed : false } };
		const sections = {};
		const save = kit.el( 'button', { type : 'submit', class : 'btn primary', id : 'settings-save', title : kit.t( 'save.shortcut' ), text : kit.t( 'form.save' ) } );

		const control = function( key, kind, width ) {

			if( key === 'vat_mode' )
				return kit.el( 'select', { id : 'f-'+ key, value : settings.vat_mode }, VAT_MODES.map( function( mode ) { return kit.el( 'option', { value : mode, text : kit.t( 'doc.vat-'+ mode ) } ) } ) );

			const value = key === 'vat_rates_percent' ? ratesText( settings.vat_rates ) : String( settings[key] ?? '' );

			return kit.el( 'input', { id : 'f-'+ key, type : 'text', value : value, maxlength : String( width ), autocomplete : 'off', class : kind === 'short' ? 'short' : '' } );
		};

		const rowsOf = function( name ) {
			return SETTING_FIELDS.filter( function( one ) { return one[0] === name } ).map( function( one ) {
				return { name : one[1], label : kit.t( 'doc.setting-'+ one[1] ), control : control( one[1], one[2], one[3] ), hint : kit.has( 'doc.setting-'+ one[1]+ '-hint' ) === true ? kit.t( 'doc.setting-'+ one[1]+ '-hint' ) : undefined };
			} );
		};

		[ 'invoices', 'numbers', 'seller', 'bank' ].forEach( function( name ) {
			sections[name] = kit.el( 'div', { class : 'card pad', id : 'settings-'+ name }, kit.el( 'h3', { text : kit.t( 'doc.settings-'+ name ) } ), kit.formList( rowsOf( name ), form ) );
		} );

		const next = [ 'offer', 'invoice', 'credit' ].filter( function( category ) { return typeof part.next[category] === 'string' && part.next[category] !== '' } ).map( function( category ) { return kit.t( 'category.'+ category )+ ' '+ part.next[category] } );

		sections.numbers.appendChild( kit.el( 'p', { class : 'state-note' }, kit.el( 'b', { text : kit.t( 'doc.settings-next' )+ ': ' } ), kit.el( 'span', { class : 'num', id : 'next-numbers', text : next.join( ' · ' ) } ) ) );
		sections.numbers.appendChild( kit.el( 'p', { class : 'state-note', text : kit.t( 'doc.settings-numbers-note' ) } ) );
		sections.seller.appendChild( kit.el( 'p', { class : 'state-note' }, kit.t( 'doc.settings-seller-note' ), ' ', kit.link( '#settings', kit.t( 'doc.settings-seller-link' ) ) ) );

		const submit = function( event ) {

			event.preventDefault();

			const values = kit.valuesOfForm( form );
			const post = {};

			SETTING_FIELDS.forEach( function( one ) { post[one[1]] = String( values[one[1]] ) } );

			// The rates go as the person wrote them, in percent: the server turns them into the hundredths it keeps - and only the regular mode has any
			if( post.vat_mode !== 'regular' )
				delete post.vat_rates_percent;

			save.disabled = true;

			inner.api( 'crm/settings-save', post ).then( function( answer ) {

				save.disabled = false;

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					kit.refuseAt( form, answer, 'doc.settings-error' );
					return;
				}

				form.dirty = false;
				kit.toast( kit.t( 'doc.settings-saved' ) );
				inner.route();
			} );
		};

		inner.reveal();

		const box = kit.el( 'form', { id : 'settings-form', novalidate : 'novalidate', on : { submit : submit } },
			inner.head( kit.t( 'doc.title' ), kit.el( 'span', { class : 'grow' } ), kit.el( 'span', { class : 'state-note', text : kit.t( 'doc.settings-saves' ) } ), save ),
			strip( 'settings' ),
			kit.el( 'div', { class : 'cols' }, sections.invoices, sections.numbers ),
			kit.el( 'div', { class : 'cols' }, sections.seller, sections.bank ),
			part.pdf.on === true && part.pdf.allowed === true ? kit.el( 'p', { class : 'state-note' }, kit.t( 'doc.settings-templates' ), ' ', kit.link( '#pdf', kit.t( 'doc.settings-templates-link' ) ) ) : null );

		inner.main.appendChild( box );
		kit.submitter( 'documents-settings', box, save, function() { return form.dirty === true } );
	};

	// --- the places of the surface the documents dock to ---------------------------------------------------------

	/**
	 *	What the page does with an address
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{Object|null}
	 */
	const parse = function( text ) {

		if( text === 'documents' )
			return { screen : 'list', chip : '' };

		// The tiles of the first screen count every year: #documents/open/all, #documents/overdue/all, #documents/drafts/all and #documents/offersopen/all lead to the list of every year with that chip; the tile of what was paid
		// counts one year, and #documents/paid/<year> leads to the list of that year
		let found = /^documents\/(figures|settings|[a-z]+)(?:\/(all|[0-9]{4}))?$/.exec( text );

		if( found !== null && found[2] === 'all' )
			return TILED.includes( found[1] ) === true ? { screen : 'list', chip : found[1], all : true } : null;

		if( found !== null && found[2] !== undefined )
			return found[1] === 'paid' && Number( found[2] ) >= 2000 ? { screen : 'list', chip : found[1], year : Number( found[2] ) } : null;

		if( found !== null )
			return found[1] === 'figures' || found[1] === 'settings' ? { screen : found[1] } : ( CHIPS.includes( found[1] ) === true ? { screen : 'list', chip : found[1] } : null );

		found = ONE.exec( text );

		if( found !== null )
			return { screen : 'one', id : Number( found[1] ) };

		found = DRAFT.exec( text );

		if( found !== null )
			return { screen : 'draft', id : Number( found[1] ) };

		found = NEW.exec( text );

		return found === null ? null : { screen : 'draft', category : found[1], offer : found[2] === undefined ? '' : found[2], client : found[3] === undefined ? '' : found[3], project : found[4] === undefined ? '' : found[4] };
	};

	crm.pages.add( { key : 'documents', hash : [ 'documents', 'document', 'draft', 'new' ], title : function() { return kit.t( 'doc.title' ) }, parse : parse, draw : function( inner, where ) {

		if( where.screen === 'one' )
			one( inner, where.id );
		else if( where.screen === 'draft' )
			editor( inner, where );
		else if( where.screen === 'figures' )
			figures( inner );
		else if( where.screen === 'settings' )
			settingsPage( inner );
		else
			list( inner, where );

		return null;
	} } );

	crm.menu.add( { key : 'documents', word : function() { return kit.t( 'doc.nav' ) }, rank : 20, page : 'documents' } );

	// --- the tab Documents of the card of a client and of a project -------------------------------------------------

	/**
	 *	A short table of documents, as the tabs of a card draw them
	 *
	 *	@param		{Object}	inner
	 *	@param		{Array}		docs
	 *	@param		{string}	empty						The sentence of an empty list
	 *	@param		{string}	id
	 *
	 *	@return		{Object}
	 */
	const shortTable = function( inner, docs, empty, id ) {

		return inner.cardList( kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl', id : id },
			kit.el( 'thead', {}, kit.el( 'tr', {}, kit.el( 'th', { scope : 'col', text : kit.t( 'column.number' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'doc.column-category' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'doc.column-date' ) } ), kit.el( 'th', { scope : 'col', class : 'r', text : kit.t( 'doc.column-gross' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'column.state' ) } ) ) ),
			kit.el( 'tbody', {}, docs.length === 0
				? kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : '5', class : 'muted', text : empty } ) )
				: docs.map( function( doc ) {
					return kit.el( 'tr', { dataset : { id : doc.id }, on : { click : function() { wn.location.hash = hashOf( doc ) } } },
						kit.el( 'td', { class : 'num' }, kit.link( hashOf( doc ), docName( doc ) ) ),
						kit.el( 'td', { text : kit.t( 'category.'+ doc.category ) } ),
						kit.el( 'td', { text : kit.dmy( doc.date ) } ),
						kit.el( 'td', { class : 'r num' }, isPlain( doc ) === true ? kit.el( 'span', { class : 'muted', text : '–' } ) : cash( doc.gross ) ),
						kit.el( 'td', {}, badges( doc ) ) );
				} ) ) ) ), 'client-documents', [ 'id', 'kind', 'date', 'sum', 'state' ] );
	};

	/**
	 *	What the tab of a client and of a project loads: the documents of the client - or of the project - with what is open of them
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	filter					client_id or project, as crm-documents/list takes them
	 *	@param		{boolean}	active					Whether a new document can be made for the client
	 *	@param		{number}	client					The id of the client
	 *	@param		{string}	[project]				The id of the project
	 *
	 *	@return		{Object}
	 */
	const documentsTab = function( inner, filter, active, client, project ) {

		const box = kit.el( 'div', { id : 'client-documents-tab' }, kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		inner.api( 'crm-documents/list', filter ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			kit.clear( box );

			if( answer.ok !== true ) {
				box.appendChild( kit.note( 'bad', inner.failed( answer, 'doc.error-load' ) ) );
				return;
			}

			adopt( answer.body );

			const docs = answer.body.documents;
			const owed = docs.filter( openInvoice ).reduce( function( sum, doc ) { return sum+ doc.open }, 0 );
			const late = docs.filter( function( doc ) { return doc.overdue === true } ).length;

			kit.append( box, [
				kit.el( 'div', { class : 'actions top' }, active === true ? newMenu( kit.t( 'doc.new' ), client, project ) : null, kit.link( '#documents', kit.t( 'doc.tab-all' ), { class : 'btn', id : 'client-documents-all' } ) ),
				owed === 0 ? null : kit.el( 'p', { class : 'state-note'+ ( late > 0 ? ' bad' : '' ), id : 'client-owed', text : late > 0 ? kit.t( 'doc.owed-late', cash( owed ), late ) : kit.t( 'doc.owed', cash( owed ) ) } ),
				shortTable( inner, docs, kit.t( 'doc.client-empty' ), 'client-documents-list' ) ] );
		} );

		return box;
	};

	crm.cards.addTab( 'client', { key : 'documents', word : function() { return kit.t( 'doc.tab-documents' ) }, rank : 100, draw : function( inner, record ) {
		return documentsTab( inner, { client : String( record.client.id ) }, record.client.active === true, record.client.id );
	} } );

	crm.cards.addTab( 'project', { key : 'documents', word : function() { return kit.t( 'doc.tab-documents' ) }, rank : 200, draw : function( inner, record ) {

		if( record.client === null || record.client === undefined )
			return null;

		return documentsTab( inner, { project : String( record.project.id ) }, record.client.active === true, record.client.id, String( record.project.id ) );
	} } );

	// What a client owes and what a project holds, as facts of the cards: the numbers are the server's, read with the card (a client) and with the documents of the project
	crm.cards.addFact( 'client', { key : 'owed', rank : 300, word : function() { return kit.t( 'doc.fact-owed' ) }, draw : function( inner, record ) {

		const part = record.client.packages !== null && typeof record.client.packages === 'object' && record.client.packages[KEY] !== undefined ? record.client.packages[KEY] : null;

		if( part === null )
			return null;

		adoptPart( part );

		return kit.el( 'span', { id : 'client-owed-fact', class : part.late > 0 ? 'bad' : null, text : part.open_count === 0 ? kit.t( 'doc.fact-owed-none' ) : ( part.late > 0 ? kit.t( 'doc.owed-late', cash( part.open ), part.late ) : kit.t( 'doc.owed', cash( part.open ) ) ) } );
	} } );

	crm.cards.addFact( 'project', { key : 'documents', rank : 300, word : function() { return kit.t( 'doc.fact-documents' ) }, draw : function( inner, record ) {

		const value = kit.el( 'span', { id : 'project-documents-fact', text : kit.t( 'page.loading' ) } );

		inner.api( 'crm-documents/list', { project : String( record.project.id ) } ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			kit.clear( value );

			if( answer.ok !== true ) {
				value.textContent = kit.t( 'doc.fact-documents-unread' );
				return;
			}

			const docs = answer.body.documents;
			const offers = docs.filter( function( doc ) { return doc.category === 'offer' && [ 'open', 'sent' ].includes( doc.state ) === true } ).length;

			kit.append( value, [ kit.link( '#documents', kit.t( docs.length === 1 ? 'doc.fact-documents-count-one' : 'doc.fact-documents-count', docs.length ) ), offers === 0 ? '' : ' · '+ kit.t( offers === 1 ? 'doc.fact-offers-open-one' : 'doc.fact-offers-open', offers ) ] );
		} );

		return value;
	} } );

	// --- the tiles of the overview: what is open, what is overdue, the offers, what was paid this year, the drafts ----

	/**
	 *	@param		{Object}	overview
	 *
	 *	@return		{Object|null}							The part of the documents of the answer of the overview
	 */
	const partOf = function( overview ) {

		const part = overview.packages !== null && typeof overview.packages === 'object' && overview.packages[KEY] !== undefined ? overview.packages[KEY] : null;

		adoptPart( part );

		return part;
	};

	/**
	 *	@param		{string}	key
	 *	@param		{string}	chip						The chip of the list the tile leads to
	 *	@param		{number}	rank
	 *	@param		{Function}	make						( summary ) => [ label, value, hint, tone ]
	 *	@param		{Function}	[year]						( summary ) => the year the tile counts, where it counts one: the list it leads to is the list of that year
	 *
	 *	@return		{void}
	 */
	const tile = function( key, chip, rank, make, year ) {

		crm.overview.addTile( { key : 'documents-'+ key, rank : rank, draw : function( inner, overview ) {

			const part = partOf( overview );

			if( part === null || part.summary === null || typeof part.summary !== 'object' )
				return null;

			const made = make( part.summary );

			return kit.el( 'a', { class : 'card tile', id : 'tile-'+ key, href : '#documents/'+ chip+ ( TILED.includes( chip ) === true ? '/all' : ( year === undefined ? '' : '/'+ year( part.summary ) ) ) },
				kit.el( 'div', { class : 'l', text : made[0] } ), kit.el( 'div', { class : 'v'+ ( made[3] === '' ? '' : ' '+ made[3] ), text : made[1] } ), kit.el( 'div', { class : 'h', text : made[2] } ) );
		} } );
	};

	tile( 'open', 'open', 30, function( sum ) { return [ kit.t( 'doc.tile-open' ), cash( sum.gross ), kit.t( sum.count === 1 ? 'doc.tile-open-count-one' : 'doc.tile-open-count', sum.count ), '' ] } );
	tile( 'overdue', 'overdue', 31, function( sum ) { return [ kit.t( 'doc.tile-overdue' ), cash( sum.overdue_gross ), sum.overdue_count === 0 ? kit.t( 'doc.tile-overdue-none' ) : kit.t( sum.overdue_count === 1 ? 'doc.tile-overdue-count-one' : 'doc.tile-overdue-count', sum.overdue_count, kit.dmy( sum.overdue_oldest ) ), sum.overdue_count > 0 ? 'bad' : '' ] } );
	tile( 'offers', 'offersopen', 32, function( sum ) { return [ kit.t( 'doc.tile-offers' ), cash( sum.offers_gross ), kit.t( sum.offers_count === 1 ? 'doc.tile-offers-count-one' : 'doc.tile-offers-count', sum.offers_count ), '' ] } );
	tile( 'paid', 'paid', 33, function( sum ) { return [ kit.t( 'doc.tile-paid', sum.paid_year ), cash( sum.paid_gross ), kit.t( sum.paid_count === 1 ? 'doc.tile-paid-count-one' : 'doc.tile-paid-count', sum.paid_count ), 'good' ] }, function( sum ) { return String( sum.paid_year ) } );
	tile( 'drafts', 'drafts', 34, function( sum ) { return [ kit.t( 'doc.tile-drafts' ), String( sum.drafts_count ), sum.drafts_last === '' ? kit.t( 'doc.tile-drafts-none' ) : kit.t( 'doc.tile-drafts-last', kit.dmy( sum.drafts_last ) ), '' ] } );

	// What waits for the owner in a request of a signature: the customer looked at the document and did not sign, or the link ran out
	crm.overview.addNeed( { key : 'sign', draw : function( page, need ) {
		return page.el( 'li', { dataset : { document : String( need.id ) } }, page.el( 'span', {}, page.el( 'span', { class : 'dot warn' } ), page.link( '#document-'+ need.id, ( need.number !== '' ? need.number : need.title )+ ' · '+ need.client_title ), ' · '+ page.t( need.sign_state === 'expired' ? 'doc.need-sign-expired' : 'doc.need-sign-viewed' ) ) );
	} } );

	// The sentence of the logbook for the correction of the division of a document: the division it had and the one it has, and the credit notes that moved with it, as the server set them down in the entry
	crm.logbook.addKind( { kind : 'document-division', source : KEY, sentence : function( page, entry ) {

		const data = entry.data !== null && typeof entry.data === 'object' ? entry.data : {};
		const credits = Number.isInteger( data.credits ) === true ? data.credits : 0;
		const word = credits === 0 ? 'logbook.kind-document-division' : ( credits === 1 ? 'logbook.kind-document-division-credit' : 'logbook.kind-document-division-credits' );

		return page.t( word, divisionWord( typeof data.from === 'string' ? data.from : '' ), divisionWord( typeof data.to === 'string' ? data.to : '' ), credits );
	}, link : function( page, entry ) {

		const data = entry.data !== null && typeof entry.data === 'object' ? entry.data : {};

		return Number.isInteger( data.document ) === true && typeof data.label === 'string' && data.label !== '' ? { href : '#document-'+ data.document, text : data.label } : null;
	} } );

	// A choice of the switch of the divisions narrows the list of the documents and their figures: the list takes it as its filter, and what is open on the screen is drawn anew
	crm.division.listen( function( division ) {

		own.divided = true;
		own.filter.division = division;
		own.filter.page = 1;

		const where = parse( String( wn.location.hash ).replace( /^#/, '' ) );

		if( where !== null && ( where.screen === 'list' || where.screen === 'figures' ) )
			kit.route();
	} );

	crm.keys.add( { key : function() { return kit.t( 'doc.key' ) }, href : '#documents', word : kit.t( 'doc.key-word' ) } );

	crm.wipe.addCount( { key : 'documents', rank : 20, goes : function() { return kit.t( 'doc.wipe-goes' ) }, count : function( inner, number ) { return kit.t( 'doc.wipe-count', number ) } } );

	// A line of the draft shows its description where it has one, or where the window has room; the window that changes its width changes that
	if( typeof wn.matchMedia === 'function' )
		wn.matchMedia( kit.PHONE ).addEventListener( 'change', function() {

			// The cells are put in their new places: the field that has the focus keeps it, and the caret in it
			const held = dc.activeElement;
			const from = held === null || held === undefined || typeof held.selectionStart !== 'number' ? null : [ held.selectionStart, held.selectionEnd ];

			dc.querySelectorAll( 'table.ed' ).forEach( function( table ) { table.querySelectorAll( 'tr' ).forEach( function( row ) { arrange( row, kit.phone() ) } ) } );
			dc.querySelectorAll( 'details.desc-box' ).forEach( function( box ) { box.open = kit.phone() === false || box.querySelector( 'textarea' ).value !== '' } );

			if( held !== null && held !== undefined && dc.activeElement !== held && typeof held.focus === 'function' ) {
				held.focus();

				if( from !== null && typeof held.setSelectionRange === 'function' )
					held.setSelectionRange( from[0], from[1] );
			}
		} );

} )( window, document );

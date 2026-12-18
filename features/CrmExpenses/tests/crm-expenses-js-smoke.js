/**
 *	Nino features
 *	crm-expenses-js-smoke.js		What the script of the package crm-expenses does on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script of the
 *									package, the real words of both, the answers of the actions as the server of the package gives them (their shapes are those the PHP suite pins).
 *
 *									A. the script: it compiles, builds no markup from data and names only what the core declares for a package
 *									B. the money: the rules of the server in the browser - tests/money-cases.json
 *									C. the places it docks to: the page and the rail for an account that is allowed and none for one that is not, the line of the test phase
 *									D. the list: the three tabs and their requests, the sums of the server, the division of the rail, the search, the year, the pages, the rows
 *									E. the form: the fields, the mark of a new entry, what is checked before it is sent and what the server refuses at the field, the suggestions, the two windows, the copy, the deletion and the cancelled entry
 *									F. both languages: no key is shown as it is
 *
 *	Usage: node features/CrmExpenses/tests/crm-expenses-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmExpenses/tests/crm-expenses-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

// The browser of the person is in a zone of its own, and the days of the page are those it computes itself: the suite runs in a zone that is neither UTC nor the site's
process.env.TZ = 'America/Los_Angeles';

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, fire, element, documentOf, matches, findAll } = require( path.join( root, 'tests/harness.js' ) );

// A promise that is rejected and that no test waits for is a failed check with its own line - not the end of the run
process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message )+ ( process.env.CRM_EXPENSES_TRACE === '1' ? '\n'+ error.stack : '' ), false );
	process.exitCode = 1;
} );

const featureDir = path.join( __dirname, '..' );
const coreDir = path.join( featureDir, '../Crm' );
const OWN = path.relative( root, path.join( coreDir, 'Surface' ) )+ '/';
const SCRIPTS = [ 'crm-format.js', 'crm-kit.js', 'crm-points.js', 'crm-screens.js', 'crm-boot.js' ];
const PACKAGE = path.relative( root, path.join( featureDir, 'Surface/assets/crm-expenses.js' ) );

/**
 *	@param		{string}	file
 *
 *	@return		{Object}									The flat words of a file of words, as the page gets them
 */
function wordsIn( file ) {

	const map = {};
	const re = /^\t'([a-z0-9._-]+)' => '((?:[^'\\]|\\.)*)',$/gm;
	const text = fs.readFileSync( file, 'utf8' );
	let found;

	while( ( found = re.exec( text ) ) )
		map[found[1]] = found[2].replace( /\\(['\\])/g, '$1' );

	return map;
}

/**
 *	@param		{string}	locale
 *
 *	@return		{Object}									The sentences of the refusals of the endpoint that the server of the surface puts among the words of the page: error.<code>
 */
function serverWordsOf( locale ) {

	const map = {};
	const re = /^\t'\[\[\/_admin\/error\/([a-z0-9_]+)\]\]' => '((?:[^'\\]|\\.)*)',$/gm;
	const text = fs.readFileSync( path.join( coreDir, 'text/'+ locale+ '.php' ), 'utf8' );
	let found;

	while( ( found = re.exec( text ) ) )
		map['error.'+ found[1]] = found[2].replace( /\\(['\\])/g, '$1' );

	return map;
}

const own = { de_DE : wordsIn( path.join( featureDir, 'Surface/text/de_DE.php' ) ), en_US : wordsIn( path.join( featureDir, 'Surface/text/en_US.php' ) ) };
const texts = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/de_DE.php' ) ), own.de_DE );
const textsEn = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/en_US.php' ) ), own.en_US );
const serverWords = { de_DE : serverWordsOf( 'de_DE' ), en_US : serverWordsOf( 'en_US' ) };
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-expenses.js' ), 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-expenses.css' ), 'utf8' );

// --- the world: the page, the browser and the endpoint as stand-ins ------------------------------------------------

function world( options ) {

	const opts = Object.assign( { hash : '', answers : {}, perms : undefined, pdfAvailable : undefined, blocked : false }, options || {} );
	const calls = [];
	const timers = [];
	const hashListeners = [];
	const documentListeners = {};
	const windowListeners = {};
	const scrolled = [];
	const scrolls = [];
	const dialogs = [];
	const opened = [];
	const downloads = [];
	const storage = {};
	const local = opts.store === undefined ? new Map() : opts.store;
	const reloads = [];
	const tabs = [];
	const queries = [];
	const mediaListeners = [];
	let narrow = opts.phone === true;

	const mount = element('div');
	mount.id = 'root';

	// The place of the switch of the divisions, as the page has it in the rail: empty, hidden until the script draws the switch
	const divisionHost = element('div');
	divisionHost.id = 'division-switch';
	divisionHost.hidden = true;

	// The rail is empty: the script draws it from the entries of the core, of the features and of the page
	const nav = element('nav');
	nav.id = 'nav';
	const main = element('main');
	main.id = 'main';
	const toast = element('div');
	toast.id = 'toast';
	const dialogRoot = element('div');
	dialogRoot.id = 'dialogs';
	const signout = element('button');
	signout.id = 'signout';
	[ divisionHost, nav, main, toast, dialogRoot, signout ].forEach( function( node ) { mount.appendChild( node ) } );

	const block = element('script');
	block.id = 'crm-data';
	block.textContent = JSON.stringify( { base : '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', user : { name : 'crm@example.com' }, app : opts.app, perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'] ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? {}, divisions : opts.divisions ?? [] } );
	mount.appendChild( block );

	const page = documentOf( mount );

	// The page has a body, which a link that is clicked to save a file is put into for the moment
	if( page.body === undefined || page.body === null )
		page.body = mount;
	const make = page.createElement;

	// The page as it loads: still parsing, so the script waits for DOMContentLoaded (the world fires it after the scripts of the packages have run, unless a test starts it itself)
	page.readyState = 'loading';

	page.createElement = function( tag ) {
		const el = make( tag );

		// A form submits as the browser's requestSubmit() does: its listeners of submit hear it
		if( tag === 'form' )
			el.requestSubmit = function() { fire( el, 'submit', { target : el, preventDefault : function() {} } ) };

		// A link that is clicked is a download the page asked for: its address is kept, and nothing is loaded
		if( tag === 'a' ) {
			const press = el.click;
			el.click = function() { downloads.push( el.getAttribute( 'href' ) ); return press === undefined ? undefined : press.call( el ) };
		}

		// A select takes its options from the groups too, as a browser's does: the first option with the value is the chosen one; a value no option has chooses none
		if( tag === 'select' ) {

			let none = false;
			const options = function() { return findAll( el, function( node ) { return node.tagName === 'OPTION' } ) };

			Object.defineProperty( el, 'value', { enumerable : true, configurable : true,
				get : function() {
					const chosen = options().filter( function( option ) { return option.selected === true } ).pop() ?? ( none === true ? undefined : options()[0] );
					return chosen === undefined ? '' : chosen.value;
				},
				set : function( next ) {
					let found = false;
					options().forEach( function( option ) {
						option.selected = found === false && option.value === String( next );
						found = found || option.selected;
					} );
					none = found === false;
				},
			} );
		}

		// A node that is appended where it already stands elsewhere moves, as in a browser
		const attach = el.appendChild;

		el.appendChild = function( child ) {
			const old = child.parentNode === null || child.parentNode === undefined ? -1 : child.parentNode.children.indexOf( child );

			if( old !== -1 )
				child.parentNode.children.splice( old, 1 );

			// A browser takes the focus from a field that is taken out of the page
			const holds = function( node, target ) { return node === target || ( node.children || [] ).some( function( kid ) { return holds( kid, target ) } ) };

			if( old !== -1 && page.activeElement !== null && page.activeElement !== undefined && holds( child, page.activeElement ) ) {
				page.activeElement.focused = false;

				if( typeof page.activeElement.selectionStart === 'number' ) {
					page.activeElement.selectionStart = 0;
					page.activeElement.selectionEnd = 0;
				}
				page.activeElement = null;
			}

			return attach( child );
		};

		// Where a test asks for a layout the nodes have one: a box of 90 in steps of 100 in a row of 300, as the pills of a strip need it
		if( opts.geometry === true ) {
			Object.defineProperty( el, 'offsetLeft', { get : function() { return el.parentNode === null || el.parentNode === undefined ? 0 : el.parentNode.children.indexOf( el ) * 100 } } );
			el.offsetWidth = 90;
			el.clientWidth = 300;
			el.scrollLeft = 0;
		}

		// A node that is scrolled to says so; the browser's own box of a node is none here
		el.scrollIntoView = function( options ) { scrolled.push( [ el.id, options, el ] ) };

		if( tag === 'dialog' ) {
			el.open = false;
			el.showModal = function() { el.open = true; dialogs.push( el ) };
			el.close = function() {
				if( el.open === true ) {
					el.open = false;
					fire( el, 'close' );
				}
			};
		}

		return el;
	};

	page.addEventListener = function( name, fn ) { ( documentListeners[name] = documentListeners[name] || [] ).push( fn ) };
	page.removeEventListener = function( name, fn ) { documentListeners[name] = ( documentListeners[name] || [] ).filter( function( one ) { return one !== fn } ) };

	const location = {
		_hash : opts.hash,
		get hash() { return this._hash },
		set hash( value ) {
			this._hash = value;
			hashListeners.forEach( function( fn ) { fn() } );
		},
		reload : function() { reloads.push( 1 ) },
	};

	const win = {
		location : location,
		history : { replaceState : function( a, b, hash ) { location._hash = hash } },
		addEventListener : function( name, fn ) {
			if( name === 'hashchange' )
				hashListeners.push( fn );
			else
				( windowListeners[name] = windowListeners[name] || [] ).push( fn );
		},
		removeEventListener : function( name, fn ) { windowListeners[name] = ( windowListeners[name] || [] ).filter( function( one ) { return one !== fn } ) },
		// The width the script asks about: a phone where the test says so, and the change of it that a test makes
		matchMedia : function( query ) { queries.push( query ); return { media : query, get matches() { return query === '(display-mode: standalone)' ? opts.standalone === true : narrow }, addEventListener : function( name, fn ) { if( name === 'change' ) mediaListeners.push( fn ) } } },
		scrollY : 0,
		scrollTo : function( x, y ) { scrolls.push( [ x, y ] ) },
		setTimeout : function( fn, ms ) { timers.push( { fn : fn, ms : ms } ); return timers.length },
		clearTimeout : function( id ) { if( id > 0 && timers[id - 1] ) timers[id - 1].cleared = true },
		sessionStorage : { getItem : function( key ) { return storage[key] ?? null }, setItem : function( key, value ) { storage[key] = value }, removeItem : function( key ) { delete storage[key] } },
		// The storage of the device: a map the test can hold on to, or one that throws as a browser with the storage shut does
		localStorage : { getItem : function( key ) { if( opts.brokenStore === true ) throw new Error('shut'); return local.has( key ) ? local.get( key ) : null }, setItem : function( key, value ) { if( opts.brokenStore === true ) throw new Error('shut'); local.set( key, String( value ) ) } },
		open : function( url, target, features ) { opened.push( [ url, target, features ] ); if( opts.blocked === true ) return null; const tab = { opener : 'window' }; tabs.push( tab ); return tab; },
		// A picture is posted as a form: the action, the data and the file as its fields
		navigator : opts.clipboard === undefined && opts.iosStandalone !== true ? undefined : Object.assign( opts.clipboard === undefined ? {} : { clipboard : opts.clipboard }, opts.iosStandalone === true ? { standalone : true } : {} ),
		Event : function Event( type ) { this.type = type },
		// The source of random numbers of the browser, which the page makes the mark of a new draft with; a test says it is not there
		crypto : opts.crypto === false ? undefined : ( opts.crypto === 'fixed' ? { getRandomValues : function( bytes ) { for( let at = 0; at < bytes.length; at++ ) bytes[at] = at; return bytes } } : require( 'crypto' ).webcrypto ),
		FormData : function FormData() {
			const fields = [];
			this.fields = fields;
			this.append = function( name, value ) { fields.push( [ name, value ] ) };
			this.get = function( name ) { const one = fields.find( function( field ) { return field[0] === name } ); return one === undefined ? null : one[1] };
		},
		fetch : function( url, init ) {

			const form = init.body instanceof win.FormData;
			const request = form ? { action : init.body.get( 'action' ), data : JSON.parse( init.body.get( 'data' ) ), file : init.body.get( 'file' ) ?? init.body.get( 'chunk' ), part : init.body.get( 'chunk' ) === null ? 'file' : 'chunk' } : ( url.endsWith( '/crm/api' ) === true ? JSON.parse( init.body ) : { action : url, data : JSON.parse( init.body ) } );
			const answer = typeof opts.answers[request.action] === 'function' ? opts.answers[request.action]( request.data, request.file ) : [ 404, { error : 'no answer in the test for '+ request.action, code : 'action' } ];

			calls.push( { url : url, init : init, action : request.action, data : request.data, file : request.file, part : request.part, form : form } );

			// An answer may be a promise of one, which the test keeps back until it lets it go
			return Promise.resolve( answer ).then( function( given ) {

				if( given === 'offline' )
					throw new Error('offline');

				return { status : given[0], json : function() { return Promise.resolve( given[1] ) } };
			} );
		},
	};

	const errors = [];
	const quiet = { error : function( error ) { errors.push( error ) }, warn : function( error ) { errors.push( error ) }, log : console.log };
	const context = vm.createContext( { window : win, document : page, console : quiet } );

	// A test that pins the day gives the moment it takes: the page draws that moment, not the one the clock shows when it draws, so that the test cannot fall on either side of midnight
	if( typeof opts.today === 'number' )
		vm.runInContext( 'Date = class extends Date { constructor( ...given ) { given.length === 0 ? super( '+ opts.today+ ' ) : super( ...given ) } }', context );

	SCRIPTS.forEach( function( name ) { load( OWN+ 'assets/'+ name, context ) } );

	// A test that plays a script of a package gives it here, to run after the core and before the page starts
	// A test that pins the arithmetic and the model of the script reaches them where the script hands them over at its end: the file as it is, with one line more
	if( opts.expose === true )
		vm.runInContext( script.replace( /\n\}\( window \) \);\s*$/, '\nwindow.__expenses = { money : money };\n}( window ) );' ), context, { filename : 'crm-expenses.js' } );
	else
		load( PACKAGE, context );

	if( typeof opts.package === 'function' )
		opts.package( win, context );

	const app = win.Nino.crm.app;

	const made = {
		errors : errors, app : app, win : win, page : page, divisionHost : divisionHost, calls : calls, tabs : tabs, main : main, toast : toast, dialogRoot : dialogRoot, nav : nav, timers : timers, dialogs : dialogs, opened : opened, downloads : downloads, reloads : reloads, storage : storage, answers : opts.answers,
		location : location, documentListeners : documentListeners, windowListeners : windowListeners, scrolled : scrolled, scrolls : scrolls,
		queries : queries, local : local,
		send : function( name, event ) { ( windowListeners[name] || [] ).forEach( function( fn ) { fn( event ) } ) },
		setPhone : function( on ) { narrow = on; mediaListeners.forEach( function( fn ) { fn() } ) },
		loaded : function() { ( documentListeners.DOMContentLoaded || [] ).slice().forEach( function( fn ) { fn() } ) },
		last : function( action ) { return calls.filter( function( call ) { return call.action === action } ).pop() },
		all : function( action ) { return calls.filter( function( call ) { return call.action === action } ) },
		sent : function() { return calls.map( function( call ) { return call.action } ) },
	};

	// A test that plays a script of a feature gives it here, to run before the page starts
	if( typeof opts.before === 'function' )
		opts.before( made );

	if( opts.start !== false )
		made.loaded();

	return made;
}

/**
 *	Let the promises of the script settle
 *
 *	@return		{Promise}
 */
async function settle() {
	for( let n = 0; n < 8; n++ )
		await new Promise( function( resolve ) { setImmediate( resolve ) } );
}

/**
 *	@param		{Object}	node
 *
 *	@return		{string}									The text of a node and of everything under it
 */
function textOf( node ) {

	// What is not there says nothing: the check that asked for it fails on its own line
	if( node === undefined || node === null )
		return '';

	return String( node.textContent ?? '' )+ ( node.children || [] ).map( textOf ).join('');
}

/**
 *	@param		{Object}	root
 *	@param		{string}	selector				A tag, #id, .class or [data-x="y"], alone or one after the other
 *
 *	@return		{Object[]}
 */
function all( root, selector ) {

	const parts = selector.trim().split( /\s+/ );
	const last = parts.pop();

	// A screen that was not drawn has no node to look in: nothing is found, and the check that asked fails on its own line
	if( root === undefined || root === null )
		return [];

	return root.querySelectorAll( last ).filter( function( node ) {

		let from = node.parentNode;

		return parts.slice().reverse().every( function( part ) {
			while( from !== null && from !== undefined && from !== root.parentNode ) {
				const hit = matches( from, part );
				from = from.parentNode;
				if( hit === true )
					return true;
			}
			return false;
		} );
	} );
}

/**
 *	A click: the listeners of the element and of the ones above it, as far as it is not stopped, then the document's
 *
 *	@param		{Object}	w
 *	@param		{Object}	el
 *
 *	@return		{void}
 */
function click( w, el ) {

	let stopped = false;
	let prevented = false;
	const event = { type : 'click', target : el, preventDefault : function() { prevented = true }, stopPropagation : function() { stopped = true } };

	for( let node = el; node !== null && stopped === false; node = node.parentNode )
		fire( node, 'click', event );

	( w.documentListeners.click || [] ).forEach( function( fn ) { fn( event ) } );

	return prevented;
}

/**
 *	A person types into a field: the value, then input; the change and the blur follow where the field is left
 *
 *	@param		{Object}	el
 *	@param		{string}	value
 *	@param		{boolean}	[leave]					false to type without leaving
 *
 *	@return		{void}
 */
function type( el, value, leave ) {
	el.value = value;
	fire( el, 'input', { target : el } );

	if( leave !== false ) {
		fire( el, 'change', { target : el } );
		fire( el, 'blur', { target : el } );
	}
}


// --- fixtures: what the server answers ---------------------------------------------------------------------------------

const DAY = '2026-11-24';

const STATUS_LINES = [
	{ key : 'database', hint : false, fixable : true, state : 'ok' },
	{ key : 'writable', hint : false, fixable : false, state : 'ok' },
	{ key : 'schema', hint : false, fixable : true, state : 'ok', version : 1, stored : 1, lacks : [] },
	{ key : 'addresses', hint : true, fixable : false, state : 'default', crm : '', app : '' },
	{ key : 'mail', hint : false, fixable : true, state : 'ok' },
];

// Some of the categories the server lists: key, kind, share, whether it counts and whether an entry of it expects a file (the titles are words of the surface)
const CATEGORIES = [
	{ key : 'goods', kind : 'expense', share : 100, counts : true, receipt : true }, { key : 'assets', kind : 'expense', share : 100, counts : false, receipt : true }, { key : 'depreciation', kind : 'expense', share : 100, counts : true, receipt : false },
	{ key : 'low-value', kind : 'expense', share : 100, counts : true, receipt : true }, { key : 'it', kind : 'expense', share : 100, counts : true, receipt : true }, { key : 'supplies', kind : 'expense', share : 100, counts : true, receipt : true },
	{ key : 'hospitality', kind : 'expense', share : 70, counts : true, receipt : true }, { key : 'other', kind : 'expense', share : 100, counts : true, receipt : true },
	{ key : 'income', kind : 'income', share : 100, counts : true, receipt : true }, { key : 'vat-refund', kind : 'income', share : 100, counts : true, receipt : true },
];

const PART = { allowed : true, today : DAY, categories : CATEGORIES, years : [ 2026, 2025 ], recent : { expense : [ 'it', 'supplies' ], income : [] } };
const DIVS = [ { key : 'alpha', title : 'Alpha Title', order : 10 }, { key : 'beta', title : 'Beta Title', order : 20 } ];

const entry = function( id, over ) {
	return Object.assign( { id : id, number : 'B2026-'+ String( id ).padStart( 4, '0' ), kind : 'expense', paid_on : '2026-11-20', receipt_date : '', year : 2026, amount : 1250, category : 'supplies', share : 100, party : 'Büroland GmbH', subject : 'Paper',
		reference : '', foreign_service : 0, division : '', note : '', state : 'active', version : 1, created : '2026-11-20T10:00:00Z', updated : '2026-11-20T10:00:00Z' }, over || {} );
};

const LISTED = [ 'id', 'number', 'kind', 'paid_on', 'year', 'amount', 'category', 'share', 'party', 'subject', 'division', 'state', 'version' ];
const rowOf = function( one ) {
	const row = {};
	LISTED.forEach( function( name ) { row[name] = one[name] } );
	return row;
};

const STORE = [
	entry( 1 ),
	entry( 2, { kind : 'income', category : 'income', amount : 25000, party : 'Max Muster', subject : 'Advice' } ),
	entry( 3, { state : 'void', version : 4, party : 'Void Shop', subject : 'Cancelled' } ),
	entry( 4, { category : 'hospitality', share : 70, amount : 8740, party : 'Gasthaus', subject : 'Lunch', division : 'alpha' } ),
	entry( 5, { category : 'assets', amount : 129900, party : 'Notebook Shop', subject : 'Notebook', paid_on : '2026-10-02', division : 'beta' } ),
];

/**
 *	The answers of the endpoint: action => ( data ) => [ status, body ]. The sums are not the sums of the rows: a script that adds up would show what the server did not say
 *
 *	@param		{Object}	[over]
 *	@param		{Array}		[store]
 *
 *	@return		{Object}
 */
function answers( over, store ) {

	const ok = function( body ) { return [ 200, body ] };
	const kept = store || STORE;

	return Object.assign( {
		'crm/overview' : function() { return ok( { summary : { clients : 0 }, needs : [], packages : {} } ) },
		'crm/status' : function() { return ok( { lines : STATUS_LINES, whole : true, open : { address : '/crm' }, orphans : [] } ) },
		'crm-expenses/list' : function( data ) {

			const rows = kept.filter( function( one ) {
				return one.year === Number( data.year ) && ( data.kind === undefined || one.kind === data.kind ) && ( data.state === undefined || one.state === data.state ) && ( data.division === undefined || one.division === data.division )
					&& ( data.q === undefined || ( one.party+ ' '+ one.subject+ ' '+ one.number ).toLowerCase().includes( data.q.toLowerCase() ) );
			} ).map( rowOf );

			return ok( { rows : rows, sums : { expenses : 7777, income : 3333, count : rows.length } } );
		},
		'crm-expenses/get' : function( data ) {
			const one = kept.find( function( stored ) { return stored.id === Number( data.id ) } );
			return one === undefined ? [ 404, { error : 'x', code : 'crm_expenses_unknown', field : 'id' } ] : ok( { entry : one } );
		},
		'crm-expenses/save' : function( data ) { return ok( { entry : entry( data.id === undefined ? 9 : data.id, Object.assign( { kind : data.kind, paid_on : data.paid_on, category : data.category, subject : data.subject, party : data.party }, data.id === undefined ? {} : { version : data.version + 1 } ) ), created : data.id === undefined } ) },
		'crm-expenses/duplicate' : function() { return ok( { entry : entry( 10, { version : 1 } ), created : true } ) },
		'crm-expenses/delete' : function( data ) { return ok( { deleted : true, id : data.id } ) },
		'crm-expenses/restore' : function( data ) { return ok( { entry : entry( data.id, { version : data.version + 1 } ) } ) },
		'crm-expenses/suggest' : function( data ) {
			return ok( { match : data.party === 'Hosting' ? { category : 'it', subject : 'Server', division : 'beta', kind : 'expense' } : null, names : data.party.startsWith( 'Ho' ) ? [ 'Hosting', 'Hotel Rose' ] : [] } );
		},
	}, over || {} );
}

const open = function( options ) { return world( Object.assign( { answers : answers(), packages : { 'crm-expenses' : PART }, today : DAY, hash : '#expenses' }, options || {} ) ) };
const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const say = function( key, ...given ) { return given.reduce( function( text, value ) { return text.replace( '%s', String( value ) ) }, texts[key] ) };
const money = function( cents ) { return ( cents < 0 ? '-' : '' )+ String( Math.floor( Math.abs( cents ) / 100 ) ).replace( /\B(?=(\d{3})+(?!\d))/g, '.' )+ ','+ String( Math.abs( cents ) % 100 ).padStart( 2, '0' )+ '\u00a0€' };

/**
 *	The day of the browser, as the form takes it for Paid on
 *
 *	@return		{string}									Y-m-d
 */
function browserDay() {
	const at = new Date();
	return at.getFullYear()+ '-'+ String( at.getMonth() + 1 ).padStart( 2, '0' )+ '-'+ String( at.getDate() ).padStart( 2, '0' );
}

/**
 *	Let the timers of the page that are not cleared run once: the wait of the search and of the names
 *
 *	@param		{Object}	w
 *
 *	@return		{Promise}
 */
async function runTimers( w ) {

	w.timers.filter( function( timer ) { return timer.cleared !== true } ).forEach( function( timer ) {
		timer.cleared = true;
		timer.fn();
	} );
	await settle();
}

/**
 *	A choice of a select
 *
 *	@param		{Object}	node
 *	@param		{string}	value
 *
 *	@return		{void}
 */
function select( node, value ) {
	node.value = value;
	fire( node, 'change', { target : node } );
}

/**
 *	Submit the form that is open
 *
 *	@param		{Object}	w
 *
 *	@return		{void}
 */
function submit( w ) {
	fire( inMain( w, '#expense-form' )[0], 'submit', { preventDefault : function() {} } );
}

/**
 *	Press the yes of the dialog that is open
 *
 *	@param		{Object}	w
 *
 *	@return		{boolean}									Whether there was a dialog
 */
function yes( w ) {

	const dialog = w.dialogs[w.dialogs.length - 1];

	if( dialog === undefined || dialog.open !== true )
		return false;

	const button = all( dialog, '.btn.primary' ).concat( all( dialog, '.btn.danger' ) ).pop();

	return button !== undefined && click( w, button ) !== undefined;
}

/**
 *	Everything a person can read on a screen, one text at a time: the text of every node of its own - a column head, a count, a label - and the attributes that are read out
 *
 *	@param		{Object}	root
 *
 *	@return		{string[]}
 */
function shown( root ) {

	const out = [];

	findAll( root, function( node ) {

		if( String( node.textContent ?? '' ).trim() !== '' && ( node.children || [] ).length === 0 )
			out.push( String( node.textContent ) );

		[ 'placeholder', 'aria-label', 'title', 'label' ].forEach( function( name ) {
			const value = typeof node.getAttribute === 'function' ? node.getAttribute( name ) : null;

			if( typeof value === 'string' && value !== '' )
				out.push( value );
		} );

		return false;
	} );

	return out;
}

/**
 *	Fill the form of an expense with what a save needs
 *
 *	@param		{Object}	w
 *	@param		{Object}	[over]
 *
 *	@return		{void}
 */
function fillIn( w, over ) {

	const given = Object.assign( { amount : '12,5', paid_on : '2026-11-20', party : 'Shop', subject : 'Paper', category : 'supplies' }, over || {} );

	Object.keys( given ).forEach( function( name ) {

		const control = inMain( w, '#f-'+ name )[0];

		if( control.tagName.toLowerCase() === 'select' )
			select( control, given[name] );
		else
			type( control, given[name] );
	} );
}

( async function() {

	try {

	// === A. the script
	check( 'the script compiles and the style sheet is there', ( function() { try { new vm.Script( script, { filename : 'crm-expenses.js' } ); return sheet.length > 0; } catch( error ) { return false; } }() ) );
	check( 'it builds no markup from data, sets no style and no handler of an attribute, and runs no text as code: no innerHTML, no style, no on-attribute, no eval', /innerHTML|insertAdjacentHTML|outerHTML|document\.write|\beval\(|new Function|\.style\b|setAttribute\( 'on/.test( script.replace( /\/\/[^\n]*|\/\*[\s\S]*?\*\//g, '' ) ) === false );

	// what the core declares for a script of a package: the names under Nino.crm, the members of the kit and of the object of a page
	const declared = fs.readFileSync( path.join( coreDir, 'Crm.php' ), 'utf8' );
	const docblock = function( start, end ) {
		const from = declared.indexOf( start );
		return from === -1 ? '' : declared.slice( from + start.length, declared.indexOf( end, from + start.length ) );
	};
	const names = new Set( ( docblock( 'THE NAMES A SCRIPT OF A PACKAGE CALLS under Nino.crm', 'and the members of the kit' ).match( /Nino\.crm\.[a-z]+\.[A-Za-z]+\(/g ) || [] ).map( function( one ) { return one.replace( /\($/, '' ) } ) );
	const kitMembers = new Set( docblock( '(THE MEMBERS OF THE KIT):', 'The object a page' ).trim().replace( /\.\s*$/, '' ).split( /\s+/ ).filter( function( one ) { return /^kit\./.test( one ) } ).map( function( one ) { return one.slice( 4 ) } ) );
	const pageMembers = new Set( docblock( '(THE MEMBERS OF THE OBJECT OF A PAGE):', '- inner.alive' ).trim().split( /\s+/ ).filter( function( one ) { return /^inner\./.test( one ) } ).map( function( one ) { return one.slice( 6 ) } ) );
	const code = script.replace( /\/\/[^\n]*/g, '' ).replace( /\/\*[\s\S]*?\*\//g, '' );
	const usedNames = new Set( ( code.match( /\bcrm\.[a-z]+\.[A-Za-z]+\(/g ) || [] ).map( function( one ) { return 'Nino.'+ one.replace( /\($/, '' ) } ) );
	const usedKit = new Set( ( code.match( /(?<![.\w])kit\.[A-Za-z_]+/g ) || [] ).map( function( one ) { return one.slice( 4 ) } ) );
	const usedPage = new Set( ( code.match( /\binner\.[A-Za-z]+/g ) || [] ).map( function( one ) { return one.slice( 6 ) } ) );

	check( 'the core declares what a package calls (names, kit, page): the lists are read from the docblock of Crm.php', names.size >= 9 && kitMembers.size > 60 && pageMembers.size > 60 );
	check( 'every name the script calls under Nino.crm is declared by the core: '+ [ ...usedNames ].filter( function( one ) { return names.has( one ) === false } ).join( ', ' ), usedNames.size > 5 && [ ...usedNames ].every( function( one ) { return names.has( one ) } ) );
	check( 'every member of the kit the script uses is declared by the core: '+ [ ...usedKit ].filter( function( one ) { return kitMembers.has( one ) === false } ).join( ', ' ), usedKit.size > 20 && [ ...usedKit ].every( function( one ) { return kitMembers.has( one ) } ) );
	check( 'every member of the object of a page the script uses is declared by the core: '+ [ ...usedPage ].filter( function( one ) { return pageMembers.has( one ) === false } ).join( ', ' ), usedPage.size > 5 && [ ...usedPage ].every( function( one ) { return pageMembers.has( one ) } ) );
	check( 'it posts to the actions of the package and to no other', ( code.match( /'(crm|crm-[a-z]+)\/[a-z-]+'/g ) || [] ).every( function( name ) { return /^'crm-expenses\/(list|get|save|delete|restore|duplicate|suggest)'$/.test( name ) } ) );
	// A key that the script puts together from a part and a kind ('exp.tab-' + kind) is asked for by its part: some word begins with it, in both languages
	check( 'the words are all in the files of the package or of the core: every key the script asks for is a word in both languages', ( code.match( /kit\.t\( '[a-z0-9._-]+'/g ) || [] ).map( function( call ) { return call.slice( 8, -1 ) } ).every( function( key ) {
		const has = function( map ) { return /[-.]$/.test( key ) === true ? Object.keys( map ).some( function( word ) { return word.indexOf( key ) === 0 } ) : map[key] !== undefined };
		return has( texts ) === true && has( textsEn ) === true;
	} ) );

	// === B. the money
	const probe = open( { start : false, expose : true } );
	probe.loaded();
	const M = probe.win.__expenses.money;
	const cases = JSON.parse( fs.readFileSync( path.join( __dirname, 'money-cases.json' ), 'utf8' ) );

	check( 'what a person writes is read as cents as the server reads it: the cases of the PHP suite, 0 and -0 included', cases.parse.length > 30 && cases.parse.every( function( one ) { return M.parse( one[0] ) === one[1] } ) );
	check( 'what is typed is trimmed as PHP trim() does and nothing else: a space, a tab, a line feed, a NUL and a vertical tab go; a non-breaking space and a space of the Unicode kinds are no number', cases.typed.length > 15 && cases.typed.every( function( one ) { return M.typed( one[0] ) === one[1] } )
		&& M.typed( '12\u00a0' ) === null && M.typed( '12\u2003' ) === null );
	check( 'the part of an amount that counts is amount x share / 100 in whole numbers, half away from zero, also for a refund: the cases of the PHP suite', cases.share.length > 20 && cases.share.every( function( one ) { return M.share( one[0], one[1] ) === one[2] } ) && M.share( -1001, 70 ) === -701 );
	check( 'an amount is written as the language of the page writes it: the cases of the PHP suite, German with the comma, English with the point', cases.format.every( function( one ) { return M.show( one[0], one[1] ) === one[2] } )
		&& ( function() {
			const english = open( { start : false, expose : true, locale : 'en_US' } );
			english.loaded();
			return cases.formatEnglish.every( function( one ) { return english.win.__expenses.money.show( one[0], one[1] ) === one[2] } );
		}() ) );
	check( 'an amount in a field is written without a sign for the groups and with the decimal sign of the language, and is read back as it was', [ 123456, -5, 1, 100, -1001, 1000000000 ].every( function( cents ) { return M.parse( M.field( cents ) ) === cents } ) && M.field( -1001 ) === '-10,01' );
	check( 'an amount near the largest is computed in whole numbers: no rounding of a float', M.share( 1000000000, 70 ) === 700000000 && M.parse( '9999999,99' ) === 999999999 && M.parse( '10000000,01' ) === null );

	// === C. what it docks to
	const boot = open();
	await settle();
	const crm = boot.win.Nino.crm;

	check( 'it registers the page with the addresses #expenses and #expense-<id>, an entry of the rail between the documents (20) and the clients (30), and a line of the test phase', boot.errors.length === 0
		&& crm.pages.list().some( function( page ) { return page.key === 'expenses' && page.hash.join() === 'expenses,expense' } ) && crm.menu.entries().some( function( one ) { return one.key === 'expenses' && one.page === 'expenses' && one.rank > 20 && one.rank < 30 } )
		&& crm.wipe.lines().some( function( line ) { return line.key === 'expenses' } ) );
	check( 'an account that is allowed has the entry of the rail, and the page is the list: it asks for the entries of the year', all( boot.nav, 'a' ).some( function( node ) { return textOf( node ) === texts['exp.nav'] && node.hidden !== true } ) && boot.all( 'crm-expenses/list' ).length === 3 );

	for( const part of [ { allowed : false }, undefined ] ) {

		const refused = open( { packages : part === undefined ? {} : { 'crm-expenses' : part } } );
		await settle();

		check( 'an account that is not allowed - the data say allowed: false, or say nothing - has no entry in the rail (the entry is hidden), and the address #expenses is no page: it is the overview, nothing is asked for', all( refused.nav, 'a' ).every( function( node ) { return textOf( node ) !== texts['exp.nav'] || node.hidden === true } )
			&& refused.all( 'crm-expenses/list' ).length === 0 && refused.sent().includes( 'crm/overview' ) && inMain( refused, '#expenses-list' ).length === 0 );
		refused.location.hash = '#expense-new';
		refused.send( 'hashchange', {} );
		await settle();
		refused.location.hash = '#expense-1';
		refused.send( 'hashchange', {} );
		await settle();
		check( 'the addresses of the form and of an entry are none for it either: no form, no request of the package', inMain( refused, '#expense-form' ).length === 0 && refused.calls.every( function( call ) { return call.action.startsWith( 'crm-expenses/' ) === false } ) );
	}

	// === D. the list
	const w = open();
	await settle();
	const lists = w.all( 'crm-expenses/list' );

	check( 'the page asks for the three tabs of the year of the page data, each as a request of its own: the expenses, the income and the cancelled entries - no division, no search', lists.length === 3
		&& JSON.stringify( lists.map( function( call ) { return call.data } ) ) === JSON.stringify( [ { year : 2026, kind : 'expense', state : 'active' }, { year : 2026, kind : 'income', state : 'active' }, { year : 2026, state : 'void' } ] ) );
	check( 'the tabs are the expenses, the income and the cancelled, each with the number of its entries, and the expenses are open', inMain( w, '#expenses-tabs button' ).map( textOf ).join( '|' ) === [ 'exp.tab-expense|3', 'exp.tab-income|1', 'exp.tab-void|1' ].map( function( one ) { return texts[one.split( '|' )[0]]+ one.split( '|' )[1] } ).join( '|' )
		&& inMain( w, '#expenses-tabs button.on' )[0].dataset.tab === 'expense' && inMain( w, '#expenses-tabs button' ).every( function( node ) { return node.getAttribute( 'role' ) === 'tab' } ) );
	check( 'the list has a row for each entry of the tab, the newest as the server sends it, each with a link to its entry', inMain( w, 'tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '1,4,5' && inMain( w, 'tbody tr' ).every( function( node ) { return node.querySelectorAll( 'a' ).length === 1 } )
		&& inMain( w, 'tr[data-id="1"] a' )[0].getAttribute( 'href' ) === '#expense-1' );
	check( 'a row is a table that is cards on the phone: the cells carry the names the style sheet places by', inMain( w, 'table.cards' )[0].dataset.cards === 'expenses' && inMain( w, 'tr[data-id="1"] td' ).map( function( node ) { return node.dataset.col } ).join() === 'paid,party,subject,category,amount' );
	check( 'the style sheet has a rule for the kind of card the list sets and for the id of the list: the places the script and the sheet meet', sheet.indexOf( 'data-cards="'+ inMain( w, 'table.cards' )[0].dataset.cards+ '"' ) !== -1 && sheet.indexOf( '#'+ inMain( w, 'table.cards' )[0].id ) !== -1 );
	check( 'the amount is written with the currency and the number of the entry stands small beside it; an entry that counts for a part says so, one that counts at all does not', hasText( inMain( w, 'tr[data-id="1"]' )[0], money( 1250 ) ) && hasText( inMain( w, 'tr[data-id="1"]' )[0], 'B2026-0001' )
		&& inMain( w, 'tr[data-id="4"] .part' ).length === 1 && inMain( w, 'tr[data-id="1"] .part' ).length === 0 );
	check( 'the sum is the one of the server: the rows add up to another figure, the page shows what the server said and counts nothing itself', textOf( inMain( w, '#sum' )[0] ) === money( 7777 ) && textOf( inMain( w, 'tfoot' )[0] ).indexOf( texts['exp.sum-expense'] ) !== -1 );
	check( 'a line under the list says what the sum leaves out - the acquisitions - and what it counts for a part', hasText( inMain( w, '#expenses-notes' )[0], texts['exp.note-assets'] ) && hasText( inMain( w, '#expenses-notes' )[0], texts['exp.note-share'] ) );
	check( 'the year is a choice of this year, the years of the entries and the one that is open, the newest first, standing on the year of the page', inMain( w, '#year option' ).map( function( node ) { return node.value } ).join() === '2026,2025' && inMain( w, '#year' )[0].value === '2026' );

	click( w, inMain( w, '#expenses-tabs button' )[1] );
	await settle();

	check( 'a tab is opened with no request: the rows and the sum are the ones of its answer, and the number of an income is its sum of the server', w.all( 'crm-expenses/list' ).length === 3 && inMain( w, 'tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '2'
		&& textOf( inMain( w, '#sum' )[0] ) === money( 3333 ) && hasText( inMain( w, 'tfoot' )[0], texts['exp.sum-income'] ) && inMain( w, '.btn.primary' )[0].getAttribute( 'href' ) === '#expense-new-income' );

	click( w, inMain( w, '#expenses-tabs button' )[2] );
	await settle();

	check( 'the cancelled entries have no sum - they count for nothing -, say what a cancelled entry is, and show of which kind each is', inMain( w, '#sum' ).length === 0 && inMain( w, 'tfoot' ).length === 0 && hasText( inMain( w, '#expenses-notes' )[0], texts['exp.note-void'] )
		&& hasText( inMain( w, 'tr[data-id="3"]' )[0], texts['exp.kind-expense'] ) && inMain( w, 'tr[data-id="3"]' )[0].className.indexOf( 'cancelled' ) !== -1 );

	click( w, inMain( w, 'tr[data-id="3"]' )[0] );
	check( 'a click on a row goes to the entry', w.location.hash === '#expense-3' );

	// the search is a request of its own, after the wait of the typing
	const w2 = open();
	await settle();
	type( inMain( w2, '#q' )[0], 'Büro ', false );
	check( 'the search asks nothing while it is typed', w2.all( 'crm-expenses/list' ).length === 3 );
	await runTimers( w2 );

	check( 'what is typed is the search of all three tabs, after the wait: the text is asked for as it is, and the list is drawn with the rows that were found', w2.all( 'crm-expenses/list' ).length === 6 && w2.all( 'crm-expenses/list' ).slice( 3 ).every( function( call ) { return call.data.q === 'Büro' } )
		&& inMain( w2, 'tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '1' && inMain( w2, '#q' )[0].value === 'Büro ' );

	type( inMain( w2, '#q' )[0], 'nothing', false );
	await runTimers( w2 );
	check( 'a search that finds nothing says so, and says it is the search - not that the year has none', hasText( inMain( w2, 'tbody' )[0], texts['exp.none'] ) );

	select( inMain( w2, '#year' )[0], '2025' );
	await settle();
	check( 'the year that was chosen stays the one the select stands on, with all the years still on offer', inMain( w2, '#year' )[0].value === '2025' && inMain( w2, '#year option' ).map( function( node ) { return node.value } ).join() === '2026,2025' );
	check( 'a year that is chosen is asked for in all three tabs, with the search that stands', w2.all( 'crm-expenses/list' ).length === 12 && w2.all( 'crm-expenses/list' ).slice( 9 ).every( function( call ) { return call.data.year === 2025 && call.data.q === 'nothing' } )
		&& hasText( inMain( w2, 'tbody' )[0], texts['exp.none'] ) );

	// the division of the rail is the filter
	const d = open( { divisions : DIVS } );
	await settle();
	const sw = all( d.divisionHost, 'select' )[0];

	check( 'with no choice of the switch no division is asked for', d.all( 'crm-expenses/list' ).length === 3 && d.all( 'crm-expenses/list' ).every( function( call ) { return 'division' in call.data === false } ) );
	select( sw, 'alpha' );
	await settle();
	check( 'a choice of the switch is the filter: asked for anew with that division in every tab, drawn with its rows, and said under the tabs', d.all( 'crm-expenses/list' ).length === 6 && d.all( 'crm-expenses/list' ).slice( 3 ).every( function( call ) { return call.data.division === 'alpha' } )
		&& inMain( d, 'tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '4' && hasText( inMain( d, '#expenses-division' )[0], texts['exp.division-some'] ) );
	select( sw, '' );
	await settle();
	check( 'none is asked for with the empty text, which is the entries that have none - never all of them', d.last( 'crm-expenses/list' ).data.division === '' && 'division' in d.last( 'crm-expenses/list' ).data && inMain( d, 'tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '1'
		&& hasText( inMain( d, '#expenses-division' )[0], texts['exp.division-none'] ) );
	select( sw, '*' );
	await settle();
	check( 'all divisions is a list that is asked for with no division', 'division' in d.last( 'crm-expenses/list' ).data === false && inMain( d, '#expenses-division' ).length === 0 );

	// an empty year, many entries and a list that cannot be read
	const empty = open( { answers : answers( {}, [] ) } );
	await settle();
	check( 'a tab with no entry says what is missing and what comes next, with the year, and has no sum', hasText( inMain( empty, 'tbody' )[0], say( 'exp.empty-expense', 2026 ) ) && inMain( empty, '#sum' ).length === 0 );
	click( empty, inMain( empty, '#expenses-tabs button' )[1] );
	click( empty, inMain( empty, '#expenses-tabs button' )[2] );
	check( 'and the same for the income and for the cancelled', hasText( inMain( empty, 'tbody' )[0], say( 'exp.empty-void', 2026 ) ) );

	const many = [];

	for( let at = 1; at <= 51; at++ )
		many.push( entry( at, { number : 'B2026-'+ String( at ).padStart( 4, '0' ) } ) );

	const long = open( { answers : answers( {}, many ) } );
	await settle();
	check( 'a long list is in pages of the surface: fifty rows and a button for the next, which shows the rest', inMain( long, 'tbody tr' ).length === 50 && inMain( long, '#next' ).length === 1 );
	click( long, inMain( long, '#next' )[0] );
	await settle();
	check( '...the next page is the last row and no other request', inMain( long, 'tbody tr' ).length === 1 && long.all( 'crm-expenses/list' ).length === 3 );

	const failing = open( { answers : answers( { 'crm-expenses/list' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } ) } );
	await settle();
	check( 'a list that cannot be read says so, with a button to retry, and no empty list in its place', inMain( failing, '.note.bad' ).length === 1 && inMain( failing, 'table' ).length === 0 );

	// === E. the form
	const f = open( { hash : '#expense-new', divisions : DIVS } );
	await settle();
	const order = [ 'amount', 'paid_on', 'party', 'subject', 'category' ];

	check( 'a new expense is a form of its own with the amount first and the focus on it, and the paid day is the day of the browser - not the day of the server', f.all( 'crm-expenses/list' ).length === 0 && inMain( f, '#expense-form' ).length === 1 && inMain( f, '#f-amount' )[0].focused === true
		&& inMain( f, '#f-amount' )[0].getAttribute( 'inputmode' ) === 'decimal' && inMain( f, '#f-paid_on' )[0].type === 'date' && inMain( f, '#f-paid_on' )[0].value === browserDay() );
	check( 'the fields are in the order of use: the amount, the day, the name, the description, the category - and the rest is folded', inMain( f, '#expense-form dt label' ).map( function( node ) { return node.getAttribute( 'for' ) } ).slice( 0, 5 ).join() === order.map( function( name ) { return 'f-'+ name } ).join()
		&& inMain( f, 'details#f-more' ).length === 1 && inMain( f, 'details#f-more' )[0].open !== true && [ 'receipt_date', 'reference', 'year', 'foreign_service', 'division', 'note' ].every( function( name ) { return inMain( f, 'details#f-more #f-'+ name ).length === 1 } ) );
	check( 'the share is no field of the form: it is the category\'s', inMain( f, '#f-share' ).length === 0 && inMain( f, '[name="share"]' ).length === 0 );
	check( 'the category is a choice with a group of the ones used last on top, then the groups in the order of the list; every category of the kind is there once in its group', ( function() {
		const groups = inMain( f, '#f-category optgroup' );
		const options = inMain( f, '#f-category option' ).filter( function( node ) { return node.parentNode.tagName.toLowerCase() !== 'optgroup' } );
		const all_ = inMain( f, '#f-category optgroup' ).slice( 1 ).reduce( function( list, group ) { return list.concat( group.querySelectorAll( 'option' ).map( function( node ) { return node.value } ) ) }, [] );

		return options.length === 1 && options[0].value === '' && groups[0].getAttribute( 'label' ) === texts['exp.recent'] && groups[0].querySelectorAll( 'option' ).map( function( node ) { return node.value } ).join() === 'it,supplies'
			&& all_.join() === 'goods,assets,depreciation,low-value,it,supplies,hospitality,other' && groups.slice( 1 ).every( function( group ) { return group.getAttribute( 'label' ) !== '' && group.getAttribute( 'label' ).indexOf( 'exp.' ) !== 0 } );
	}() ) );
	check( 'the choices carry the titles of the surface, not the keys', inMain( f, '#f-category option' ).every( function( node ) { return node.value === '' || node.textContent === texts['cat.'+ node.value] } ) );

	const income = open( { hash : '#expense-new-income' } );
	await settle();
	check( 'a new income has the categories of the income - the ones used last are none, so there is no group - and the label of the payer, and no field for a service from abroad', inMain( income, '#f-category option' ).map( function( node ) { return node.value } ).join() === ',income,vat-refund'
		&& inMain( income, '#f-category optgroup' ).length === 0 && hasText( inMain( income, '#expense-form dt' )[2], texts['exp.f-party-income'] ) && inMain( income, '#f-foreign_service' ).length === 0 );
	const nodiv = open( { hash : '#expense-new' } );
	await settle();
	check( 'the form of an expense has the field for a service from abroad as a switch and the division as a choice with none first, where the business has divisions, and none where it has none', inMain( f, '#f-foreign_service' )[0].getAttribute( 'role' ) === 'switch' && inMain( f, '#f-division option' ).map( function( node ) { return node.value } ).join() === ',alpha,beta'
		&& inMain( nodiv, '#expense-form' ).length === 1 && inMain( nodiv, '#f-division' ).length === 0 );

	select( inMain( f, '#f-category' )[0], 'assets' );
	check( 'the category of an acquisition says the limit and where the depreciation is entered, and no sentence says what is right or deductible', hasText( inMain( f, '#f-category-hint' )[0], texts['exp.hint-assets'].split( '%s' )[0] ) && hasText( inMain( f, '#f-category-hint' )[0], texts['cat.depreciation'] ) );
	check( 'no word of the package says what is deductible, right, a receipt or a proof: the words of both files', Object.keys( own.de_DE ).concat( Object.keys( own.en_US ) ).length > 100 && Object.keys( own.de_DE ).every( function( key ) { return /abziehbar|absetzbar|richtig|Beleg|Nachweis/.test( own.de_DE[key] ) === false } )
		&& Object.keys( own.en_US ).every( function( key ) { return /deductible|\bcorrect\b|\bright\b|receipt|\bproof\b/i.test( own.en_US[key] ) === false } ) );
	select( inMain( f, '#f-category' )[0], 'low-value' );
	check( 'the category of the low value goods says the limit', textOf( inMain( f, '#f-category-hint' )[0] ) === texts['exp.hint-low-value'] );
	select( inMain( f, '#f-category' )[0], 'hospitality' );
	check( 'the category with a share says it, and where an amount is typed what part of it counts, in whole numbers', textOf( inMain( f, '#f-category-hint' )[0] ) === say( 'exp.hint-share', 70 ) );
	type( inMain( f, '#f-amount' )[0], '100,01', false );
	check( '...the part follows the amount that is typed: 70 percent of 100,01 is 70,01', textOf( inMain( f, '#f-category-hint' )[0] ) === say( 'exp.hint-share-part', 70, money( 7001 ) ) );
	select( inMain( f, '#f-category' )[0], 'it' );
	check( 'a category with no hint has no hint', textOf( inMain( f, '#f-category-hint' )[0] ) === '' );

	// what is checked before it is sent
	const c = open( { hash : '#expense-new' } );
	await settle();
	submit( c );
	check( 'nothing is sent that the page can refuse: an empty form says the amount is missing, at the amount, and asks nothing', c.all( 'crm-expenses/save' ).length === 0 && inMain( c, '#f-amount' )[0].classList.contains( 'err' ) && inMain( c, '#f-amount' )[0].getAttribute( 'aria-invalid' ) === 'true'
		&& hasText( inMain( c, '#expense-form dd' )[0], say( 'exp.missing', texts['exp.f-amount'] ) ) && inMain( c, '#f-amount' )[0].focused === true );

	const problems = [
		[ { amount : '12,345' }, 'f-amount', 'error.crm_expenses_amount' ], [ { amount : '0' }, 'f-amount', 'error.crm_expenses_amount' ], [ { amount : '12 €' }, 'f-amount', 'error.crm_expenses_amount' ], [ { amount : '12\u00a0' }, 'f-amount', 'error.crm_expenses_amount' ],
		[ { paid_on : '' }, 'f-paid_on', 'exp.missing' ], [ { paid_on : '1999-12-31' }, 'f-paid_on', 'error.crm_expenses_paid_on' ], [ { paid_on : '2026-11-26' }, 'f-paid_on', 'error.crm_expenses_paid_on' ],
		[ { subject : '   ' }, 'f-subject', 'exp.missing' ], [ { category : '' }, 'f-category', 'exp.missing' ],
		[ { subject : 'x'.repeat( 201 ) }, 'f-subject', 'error.crm_expenses_text' ], [ { party : 'x'.repeat( 121 ) }, 'f-party', 'error.crm_expenses_text' ], [ { year : '2028' }, 'f-year', 'error.crm_expenses_year' ], [ { year : 'abc' }, 'f-year', 'error.crm_expenses_year' ],
		[ { receipt_date : '2026-12-30' }, 'f-receipt_date', 'error.crm_expenses_receipt_date' ], [ { subject : 'a\u0007b' }, 'f-subject', 'error.crm_expenses_text' ],
	];

	for( const one of problems ) {

		const p = open( { hash : '#expense-new' } );
		await settle();
		fillIn( p, one[0] );
		submit( p );
		await settle();

		check( 'the form is red at the field the server would refuse, with its sentence, and sends nothing: '+ JSON.stringify( one[0] ).slice( 0, 40 ), p.all( 'crm-expenses/save' ).length === 0 && inMain( p, '#'+ one[1] )[0].classList.contains( 'err' ) && hasText( inMain( p, '#expense-form' )[0], one[2] === 'exp.missing' ? say( 'exp.missing', texts['exp.f-'+ one[1].slice( 2 )] ) : texts[one[2]].replace( /%s.*/, '' ) ) );
	}

	const fold = open( { hash : '#expense-new' } );
	await settle();
	fillIn( fold, { year : '2031' } );
	inMain( fold, '#f-year' )[0].value = '2031';
	submit( fold );
	check( 'a field in the folded part that is refused unfolds it, so that it can be seen', inMain( fold, 'details#f-more' )[0].open === true );

	// a save
	const s = open( { hash : '#expense-new' } );
	await settle();
	fillIn( s );
	submit( s );
	submit( s );
	check( 'a second submit while the first is running sends nothing: one save', s.all( 'crm-expenses/save' ).length === 1 );
	await settle();
	const first = s.last( 'crm-expenses/save' ).data;

	check( 'a save posts the fields of the entry and a mark of 32 hexadecimal digits - the amount as it was typed, no id, no version, no share -, and the empty ones as empty', /^[0-9a-f]{32}$/.test( first.mark ) && first.kind === 'expense' && first.amount === '12,5' && first.paid_on === '2026-11-20'
		&& first.category === 'supplies' && first.party === 'Shop' && first.subject === 'Paper' && first.receipt_date === '' && first.reference === '' && first.year === '' && first.foreign_service === 0 && first.division === '' && first.note === ''
		&& 'id' in first === false && 'version' in first === false && 'share' in first === false );
	check( 'after a save the page is the list of the year of the entry, on the tab of its kind, and says what was saved', s.location.hash === '#expenses' && textOf( s.toast ).indexOf( 'B2026-0009' ) !== -1 && s.all( 'crm-expenses/list' ).length === 3 && s.last( 'crm-expenses/list' ).data.year === 2026 );

	check( 'the list that opens after a save of an expense is on the tab of the expenses', inMain( s, '#expenses-tabs button.on' )[0].dataset.tab === 'expense' );
	const si = open( { hash : '#expense-new-income' } );
	await settle();
	fillIn( si, { category : 'income' } );
	submit( si );
	await settle();
	check( 'after a save of an income the list is open on the tab of the income, in the year of the entry', si.location.hash === '#expenses' && inMain( si, '#expenses-tabs button.on' )[0].dataset.tab === 'income' && si.last( 'crm-expenses/save' ).data.kind === 'income' && si.last( 'crm-expenses/list' ).data.year === 2026 );

	const n = open( { hash : '#expense-new' } );
	await settle();
	fillIn( n );
	click( n, inMain( n, '#expense-next' )[0] );
	await settle();
	const marks = [ n.last( 'crm-expenses/save' ).data.mark ];

	check( 'Save and next saves and stays: the form is a new one of the same kind, empty, with the day of the browser', n.location.hash === '#expense-new' && n.all( 'crm-expenses/list' ).length === 0 && inMain( n, '#f-amount' )[0].value === '' && inMain( n, '#f-subject' )[0].value === '' && inMain( n, '#f-category' )[0].value === ''
		&& inMain( n, '#f-paid_on' )[0].value === browserDay() && inMain( n, '#f-amount' )[0].focused === true );
	fillIn( n );
	click( n, inMain( n, '#expense-next' )[0] );
	await settle();
	marks.push( n.last( 'crm-expenses/save' ).data.mark );
	check( 'each new form has a mark of its own: the second save is not the first', n.all( 'crm-expenses/save' ).length === 2 && marks[0] !== marks[1] && /^[0-9a-f]{32}$/.test( marks[1] ) );

	let tries = 0;
	const o = open( { hash : '#expense-new', answers : answers( { 'crm-expenses/save' : function( data ) { return tries++ === 0 ? 'offline' : [ 200, { entry : entry( 9, { category : data.category } ), created : true, replayed : true } ] } } ) } );
	await settle();
	fillIn( o );
	submit( o );
	await settle();
	check( 'a save that did not arrive keeps what was typed and says so, and the form stays', o.location.hash === '#expense-new' && inMain( o, '#f-amount' )[0].value === '12,5' && inMain( o, '#expense-save' )[0].disabled !== true && textOf( o.toast ) !== '' );
	submit( o );
	await settle();
	check( 'the second try sends the same mark, so that a first save that did arrive is not made twice', o.all( 'crm-expenses/save' ).length === 2 && o.all( 'crm-expenses/save' )[0].data.mark === o.all( 'crm-expenses/save' )[1].data.mark && o.location.hash === '#expenses' );

	const r = open( { hash : '#expense-new', answers : answers( { 'crm-expenses/save' : function() { return [ 400, { error : 'x', code : 'crm_expenses_amount', field : 'amount' } ] } } ) } );
	await settle();
	fillIn( r );
	submit( r );
	await settle();
	check( 'a refusal of the server is said at the field it names, with its sentence, and the form stays with what was typed', inMain( r, '#f-amount' )[0].classList.contains( 'err' ) && hasText( inMain( r, '#expense-form dd' )[0], texts['error.crm_expenses_amount'] ) && r.location.hash === '#expense-new'
		&& inMain( r, '#f-amount' )[0].focused === true && inMain( r, '#f-subject' )[0].value === 'Paper' );

	const u = open( { hash : '#expense-new', answers : answers( { 'crm-expenses/save' : function() { return [ 400, { error : 'x', code : 'crm_expenses_text', field : 'reference', params : [ 60 ] } ] } } ) } );
	await settle();
	fillIn( u );
	submit( u );
	await settle();
	check( 'a refusal at a field of the folded part unfolds it and says the sentence with its number', inMain( u, 'details#f-more' )[0].open === true && inMain( u, '#f-reference' )[0].classList.contains( 'err' ) && hasText( inMain( u, '#expense-form' )[0], say( 'error.crm_expenses_text', 60 ) ) );

	// the names
	const g = open( { hash : '#expense-new', divisions : DIVS } );
	await settle();
	type( inMain( g, '#f-party' )[0], 'Ho', false );
	check( 'a name that is typed asks nothing before the wait, and one that is typed asks for the names that begin so', g.all( 'crm-expenses/suggest' ).length === 0 );
	await runTimers( g );
	check( '...and the names are the choices of the field', g.all( 'crm-expenses/suggest' ).length === 1 && g.last( 'crm-expenses/suggest' ).data.party === 'Ho' && inMain( g, '#f-party-names option' ).map( function( node ) { return node.value } ).join() === 'Hosting,Hotel Rose'
		&& inMain( g, '#f-party' )[0].getAttribute( 'list' ) === 'f-party-names' );
	type( inMain( g, '#f-subject' )[0], 'My own words', false );
	type( inMain( g, '#f-party' )[0], 'Hosting' );
	await settle();
	check( 'a name that is known fills what is empty - the category, the division - and never what was written: the description stays', inMain( g, '#f-category' )[0].value === 'it' && inMain( g, '#f-division' )[0].value === 'beta' && inMain( g, '#f-subject' )[0].value === 'My own words' );

	const g2 = open( { hash : '#expense-new', divisions : DIVS } );
	await settle();
	type( inMain( g2, '#f-party' )[0], 'Hosting' );
	await settle();
	check( 'and where nothing was written it fills the description and the division too', inMain( g2, '#f-subject' )[0].value === 'Server' && inMain( g2, '#f-category' )[0].value === 'it' && inMain( g2, '#f-division' )[0].value === 'beta' );
	select( inMain( g2, '#f-category' )[0], 'supplies' );
	type( inMain( g2, '#f-party' )[0], 'Hosting' );
	await settle();
	check( 'a category that was chosen is not overwritten by a name', inMain( g2, '#f-category' )[0].value === 'supplies' );

	const g3 = open( { hash : '#expense-new-income' } );
	await settle();
	type( inMain( g3, '#f-party' )[0], 'Hosting' );
	await settle();
	check( 'the last entry of a name that is of another kind fills nothing: an income is not given the category of an expense', inMain( g3, '#f-category' )[0].value === '' && inMain( g3, '#f-subject' )[0].value === '' );

	// one entry
	const e = open( { hash : '#expense-4', divisions : DIVS } );
	await settle();

	check( 'an entry is read, then the form with what it holds: the amount as a field takes it, the day, the name, the category, the division, and the folded part open where it holds something', e.all( 'crm-expenses/get' ).length === 1 && e.last( 'crm-expenses/get' ).data.id === 4
		&& inMain( e, '#f-amount' )[0].value === '87,40' && inMain( e, '#f-paid_on' )[0].value === '2026-11-20' && inMain( e, '#f-party' )[0].value === 'Gasthaus' && inMain( e, '#f-category' )[0].value === 'hospitality' && inMain( e, '#f-division' )[0].value === 'alpha'
		&& inMain( e, 'details#f-more' )[0].open === true && hasText( inMain( e, 'h1' )[0], 'B2026-0004' ) );
	check( 'the form of an entry has Save and next, Duplicate and Delete', [ 'expense-next', 'expense-copy', 'expense-delete' ].every( function( id ) { return inMain( e, '#'+ id ).length === 1 } ) && inMain( e, '#expense-restore' ).length === 0 );
	type( inMain( e, '#f-amount' )[0], '90,00' );
	submit( e );
	await settle();
	const changed = e.last( 'crm-expenses/save' ).data;

	check( 'a change posts the id and the version it read, and no mark; after it the list of the year of the entry is open', changed.id === 4 && changed.version === 1 && 'mark' in changed === false && changed.amount === '90,00' && e.location.hash === '#expenses' );

	const en = open( { hash : '#expense-4', locale : 'en_US' } );
	await settle();
	check( 'in English the amount of a field is written with the point', inMain( en, '#f-amount' )[0].value === '87.40' );

	// two windows
	const stored = entry( 1, { version : 5, amount : 9900, subject : 'Changed elsewhere' } );
	const two = open( { hash : '#expense-1', answers : answers( { 'crm-expenses/save' : function() { return [ 409, { error : 'x', code : 'crm_expenses_changed', field : '', entry : stored } ] } } ) } );
	await settle();
	type( inMain( two, '#f-subject' )[0], 'Mine' );
	submit( two );
	await settle();

	check( 'an entry that was changed in another window is not written over: the page says what is stored - the amount, the day, the category, the description - and keeps what was typed', two.location.hash === '#expense-1' && hasText( inMain( two, '#expense-conflict' )[0], money( 9900 ) ) && hasText( inMain( two, '#expense-conflict' )[0], 'Changed elsewhere' )
		&& inMain( two, '#f-subject' )[0].value === 'Mine' && inMain( two, '#expense-take' ).length === 1 && inMain( two, '#expense-keep' ).length === 1 );
	click( two, inMain( two, '#expense-keep' )[0] );
	await settle();
	check( 'to save what was typed anyway is a choice: it is sent with the version that is stored', two.all( 'crm-expenses/save' ).length === 2 && two.last( 'crm-expenses/save' ).data.version === 5 && two.last( 'crm-expenses/save' ).data.subject === 'Mine' );
	await settle();
	click( two, inMain( two, '#expense-take' )[0] );

	const three = open( { hash : '#expense-1', answers : answers( { 'crm-expenses/save' : function() { return [ 409, { error : 'x', code : 'crm_expenses_changed', field : '', entry : stored } ] } } ) } );
	await settle();
	type( inMain( three, '#f-subject' )[0], 'Mine' );
	submit( three );
	await settle();
	click( three, inMain( three, '#expense-take' )[0] );
	await settle();
	check( 'to take the stored entry is a new reading of it', three.all( 'crm-expenses/get' ).length === 2 );

	// the copy, the deletion, the cancelled one
	const k = open( { hash : '#expense-1', answers : answers( {}, STORE.concat( [ entry( 10 ) ] ) ) } );
	await settle();
	click( k, inMain( k, '#expense-copy' )[0] );
	await settle();
	check( 'Duplicate asks for a copy of the entry with a mark of its own, and the copy is the entry that opens', k.last( 'crm-expenses/duplicate' ).data.id === 1 && /^[0-9a-f]{32}$/.test( k.last( 'crm-expenses/duplicate' ).data.mark ) && k.location.hash === '#expense-10' && textOf( k.toast ).indexOf( 'B2026-0010' ) !== -1 );

	const k2 = open( { hash : '#expense-1', answers : answers( {}, STORE.concat( [ entry( 10 ) ] ) ) } );
	await settle();
	click( k2, inMain( k2, '#expense-copy' )[0] );
	click( k2, inMain( k2, '#expense-copy' )[0] );
	await settle();
	check( 'a second tap on Duplicate while the first is running asks for no second copy, and the button waits for the answer', k2.all( 'crm-expenses/duplicate' ).length === 1 );

	// the answer of the first tap opens the copy, and a second tap in the same place meets Duplicate of the copy
	const k4 = open( { hash : '#expense-1', answers : answers( {}, STORE.concat( [ entry( 10 ), entry( 11 ) ] ) ) } );
	await settle();
	click( k4, inMain( k4, '#expense-copy' )[0] );
	await settle();
	click( k4, inMain( k4, '#expense-copy' )[0] );
	await settle();
	check( 'a tap on Duplicate in the view that a copy has just opened asks for nothing: one copy, not a copy of the copy', k4.all( 'crm-expenses/duplicate' ).length === 1 && k4.location.hash === '#expense-10' );
	await runTimers( k4 );
	click( k4, inMain( k4, '#expense-copy' )[0] );
	await settle();
	check( '...and after the quiet time the button copies as it does for any entry', k4.all( 'crm-expenses/duplicate' ).length === 2 );

	let copies = 0;
	const k3 = open( { hash : '#expense-1', answers : answers( { 'crm-expenses/duplicate' : function() { return copies++ === 0 ? 'offline' : [ 200, { entry : entry( 10 ), created : true, replayed : true } ] } }, STORE.concat( [ entry( 10 ) ] ) ) } );
	await settle();
	click( k3, inMain( k3, '#expense-copy' )[0] );
	await settle();
	check( 'a copy that did not arrive is asked for once more with the same mark - the button is free - so that a copy that did arrive is not made twice', k3.location.hash === '#expense-1' && inMain( k3, '#expense-copy' )[0].disabled !== true );
	click( k3, inMain( k3, '#expense-copy' )[0] );
	await settle();
	check( '...and the second ask names the mark of the first', k3.all( 'crm-expenses/duplicate' ).length === 2 && k3.all( 'crm-expenses/duplicate' )[0].data.mark === k3.all( 'crm-expenses/duplicate' )[1].data.mark && k3.location.hash === '#expense-10' );

	const x = open( { hash : '#expense-1' } );
	await settle();
	click( x, inMain( x, '#expense-delete' )[0] );
	check( 'Delete asks first, with the number of the entry and what the answer can be: nothing is sent before the yes', x.dialogs.length === 1 && x.all( 'crm-expenses/delete' ).length === 0 && hasText( x.dialogs[0], 'B2026-0001' ) );
	yes( x );
	await settle();
	check( 'the yes sends the id and the version; an entry that is deleted leaves the page for the list of its year', x.last( 'crm-expenses/delete' ).data.id === 1 && x.last( 'crm-expenses/delete' ).data.version === 1 && x.location.hash === '#expenses' && textOf( x.toast ).indexOf( 'B2026-0001' ) !== -1 );

	const v = open( { hash : '#expense-1', answers : answers( { 'crm-expenses/delete' : function( data ) { return [ 200, { voided : true, entry : entry( data.id, { state : 'void', version : 2 } ) } ] } } ) } );
	await settle();
	const text = textOf( v.toast );
	click( v, inMain( v, '#expense-delete' )[0] );
	yes( v );
	await settle();
	check( 'an entry that is cancelled and not deleted says so, and stays - the page reads it anew', textOf( v.toast ) !== text && textOf( v.toast ).indexOf( 'B2026-0001' ) !== -1 && v.location.hash === '#expense-1' && v.all( 'crm-expenses/get' ).length === 2 );

	const b = open( { hash : '#expense-3' } );
	await settle();
	check( 'a cancelled entry is not a form: it says what it holds and that it is cancelled, and has one step - to take the cancellation back', inMain( b, '#expense-form' ).length === 0 && inMain( b, '#expense-void' ).length === 1 && hasText( inMain( b, '#expense-void' )[0], money( 1250 ) ) && hasText( inMain( b, '#expense-void' )[0], 'Void Shop' )
		&& inMain( b, '#expense-restore' ).length === 1 && inMain( b, '#expense-copy' ).length === 0 && inMain( b, '#expense-delete' ).length === 0 && inMain( b, '#expense-save' ).length === 0 );
	click( b, inMain( b, '#expense-restore' )[0] );
	await settle();
	check( 'the step sends the id and the version, and the entry that is back is a form', b.last( 'crm-expenses/restore' ).data.id === 3 && b.last( 'crm-expenses/restore' ).data.version === 4 && b.all( 'crm-expenses/get' ).length === 2 );

	const gone = open( { hash : '#expense-77' } );
	await settle();
	check( 'an entry that is not there is said as a page that cannot be read, with the way to retry', inMain( gone, '.note.bad' ).length === 1 && inMain( gone, '#expense-form' ).length === 0 );

	const nocrypto = open( { hash : '#expense-new', crypto : false } );
	await settle();
	fillIn( nocrypto );
	submit( nocrypto );
	await settle();
	check( 'a browser with no source of random numbers still makes a mark of 32 hexadecimal digits', /^[0-9a-f]{32}$/.test( nocrypto.last( 'crm-expenses/save' ).data.mark ) );

	// a form that holds what was not saved is asked about before the page lets go of it; one that was saved is not
	const guard = open( { hash : '#expense-new' } );
	await settle();
	type( inMain( guard, '#f-amount' )[0], '5', false );
	guard.location.hash = '#expenses';
	guard.send( 'hashchange', {} );
	await settle();
	check( 'what is typed is asked about before the page lets go of the form: a question, and the form stays', guard.dialogs.length === 1 && guard.location.hash === '#expense-new' && inMain( guard, '#expense-form' ).length === 1 );
	check( 'a form that was saved is left with no question', s.dialogs.length === 0 && n.dialogs.length === 0 );

	// === F. both languages: no key is shown as it is
	const raw = /(?:^|[^A-Za-z0-9])(?:exp|cat|error|division|form|page)\.[a-z0-9_-]+/;
	const screens = [ '#expenses', '#expense-new', '#expense-new-income', '#expense-4', '#expense-3' ];

	for( const locale of [ 'de_DE', 'en_US' ] ) {

		for( const hash of screens ) {

			const l = open( { hash : hash, locale : locale, divisions : DIVS } );
			await settle();
			let said = shown( l.main );

			// The list has three tabs, each with its own heads, rows and notes
			if( hash === '#expenses' )
				for( const tab of [ 1, 2 ] ) {
					click( l, inMain( l, '#expenses-tabs button' )[tab] );
					await settle();
					said = said.concat( shown( l.main ) );
				}

			check( 'the screen '+ hash+ ' in '+ locale+ ' shows no key as it is, has a head and says something: every text of it, one at a time', said.length > 8 && said.filter( function( one ) { return raw.test( one ) } ).length === 0 && inMain( l, 'h1' ).length === 1 && l.errors.length === 0 );
		}
	}

	const lang = open( { hash : '#expenses', locale : 'en_US' } );
	await settle();
	check( 'in English the sum is written with the point, and the head and the tabs are the English words, which are not the German ones', textOf( inMain( lang, '#sum' )[0] ) === '77.77\u00a0€' && inMain( lang, 'h1' )[0].textContent === textsEn['exp.title'] && textsEn['exp.title'] !== texts['exp.title']
		&& inMain( lang, '#expenses-tabs button' ).every( function( node, at ) { return textOf( node ).indexOf( textsEn['exp.tab-'+ [ 'expense', 'income', 'void' ][at]] ) === 0 && textsEn['exp.tab-'+ [ 'expense', 'income', 'void' ][at]] !== texts['exp.tab-'+ [ 'expense', 'income', 'void' ][at]] } ) );

	check( 'the same keys in both languages for the words of the surface of the package', Object.keys( own.de_DE ).join() === Object.keys( own.en_US ).join() && Object.keys( own.de_DE ).filter( function( key ) { return key.indexOf( 'exp.' ) === 0 } ).length > 50 );

	} finally {
		done();
	}

} )();

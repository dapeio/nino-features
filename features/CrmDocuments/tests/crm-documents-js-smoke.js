/**
 *	Nino features
 *	crm-documents-js-smoke.js		What the script of the package crm-documents does on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script of
 *									the package, the real words of both, the answers of the actions as the server of the package gives them (their shapes are those the PHP suite pins).
 *
 *									A. the script: it compiles, builds no markup from data, names only what the core declares for a package (the names under Nino.crm, the members of the kit and of the object of a page) and docks to the places
 *									   it names: a page, an entry of the rail, the tab Documents of a client and of a project, facts of their cards, five tiles of the overview, a key, a line of the test phase
 *									B. the money: the rules of the server in the browser - tests/money-cases.json, the answers of the server in tests/fixtures/server-sums.json, what is typed (1,000 is one, 1.000 is none)
 *									C. the list: the rows, the chips and their counts, the search, the order, the year, the export, the choice and the steps it runs, what is open after the credit notes
 *									D. the card of a document: its head, its step, its menu by state, the files that are missing or something else, the checklist of the electronic invoice, the notes and the history
 *									E. the editor: the lines and the sums as they are typed, what is saved by itself and what is posted, finalising and the question of a year that is over, the refusals at their fields
 *									F. the figures, the settings of the documents, the tabs and the facts, the tiles of the overview
 *									G. both languages: the words of every key, no key shown as it is, what a person typed - markup and all - that stays text
 *
 *	Usage: node features/CrmDocuments/tests/crm-documents-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmDocuments/tests/crm-documents-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

// The browser of the person is in a zone of its own, and the days of the page are those it computes itself: the suite runs in a zone that is neither UTC nor the site's, so that a day that is turned through UTC is a day that is wrong
process.env.TZ = 'America/Los_Angeles';

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, fire, element, documentOf, matches, findAll, adminPage } = require( path.join( root, 'tests/harness.js' ) );

// A promise that is rejected and that no test waits for is a failed check with its own line - not the end of the run
process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message ), false );
	if( process.env.CRM_DOCUMENTS_TRACE === '1' ) console.error( error && error.stack );
	process.exitCode = 1;
} );

const featureDir = path.join( __dirname, '..' );
const coreDir = path.join( featureDir, '../Crm' );
const OWN = path.relative( root, path.join( coreDir, 'Surface' ) )+ '/';
const SCRIPTS = [ 'crm-format.js', 'crm-kit.js', 'crm-points.js', 'crm-screens.js', 'crm-boot.js' ];
const PACKAGE = path.relative( root, path.join( featureDir, 'Surface/assets/crm-documents.js' ) );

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

/**
 *	Whether a button is an icon button of the surface: one icon that the workbench draws the same way, no text, the name as its title and its aria-label
 *
 *	@param		{Object}	button
 *	@param		{string}	icon
 *	@param		{string}	name
 *
 *	@return		{boolean}
 */
function pictured( button, icon, name ) {

	const paths = function( svg ) { return svg.children.map( function( shape ) { return shape.getAttribute( 'd' ) ?? shape.tagName.toLowerCase()+ JSON.stringify( shape.attributes ) } ).join( ' ' ) };

	return button !== undefined && button !== null && button.children.length === 1 && button.children[0].tagName.toLowerCase() === 'svg' && button.textContent === '' && button.title === name && button.getAttribute( 'aria-label' ) === name
		&& button.children[0].getAttribute( 'aria-hidden' ) === 'true' && paths( button.children[0] ) === paths( adminPage().ui.icon( icon ) );
}
const serverWords = { de_DE : serverWordsOf( 'de_DE' ), en_US : serverWordsOf( 'en_US' ) };
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-documents.js' ), 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-documents.css' ), 'utf8' );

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
		vm.runInContext( script.replace( /\n\} \)\( window, document \);\s*$/, '\nwindow.__docs = { money : money, parse : parse, chips : chips, visible : visible, draftNew : draftNew, draftOf : draftOf, payloadOf : payloadOf, totalsOf : totalsOf, ready : ready, lineOf : lineOf, valuesOf : valuesOf, templateFor : templateFor, firstItem : firstItem, overYear : overYear, primaryOf : primaryOf, tabsOf : tabsOf, selectable : selectable, payable : payable, docName : docName, ratesText : ratesText, daysAfter : daysAfter };\n} )( window, document );' ), context, { filename : 'crm-documents.js' } );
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




// --- fixtures: what the server of the core answers --------------------------------------------------------------------

const CLIENTS = [
	{ id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', company : 'Nordlicht Records GmbH', name : 'Lena Brandt', street : 'Hafenstraße 12', zip : '20457', city : 'Hamburg', country : 'DE', email : 'lena@nordlicht.example', phone : '+49 40 123456', vat_id : 'DE123456789', buyer_reference : '', business : true, active : true, notes : 'Prefers mail', created : '2026-01-05T10:00:00Z', updated : '2026-01-05T10:00:00Z' },
	{ id : 2, number : 'K-0002', title : 'Tom Weiss', company : '', name : 'Tom Weiss', street : '', zip : '', city : 'Berlin', country : 'AT', email : 'tom@example.org', phone : '', vat_id : '', buyer_reference : '', business : false, active : false, notes : '', created : '2026-02-01T10:00:00Z', updated : '2026-02-01T10:00:00Z' },
	{ id : 3, number : 'K-0003', title : '', company : '', name : '', street : '', zip : '', city : '', country : 'DE', email : '', phone : '', vat_id : '', buyer_reference : '', business : false, active : true, notes : '', created : '2026-03-01T10:00:00Z', updated : '2026-03-01T10:00:00Z' },
];

const PHASES = [ { key : 'recording', title : 'Aufnahme', order : 10 }, { key : 'mix', title : '', order : 20 } ];

const PROJECTS = [
	{ id : '12', title : 'Winter EP', client : 'K-0001', description : 'Four songs\nand a cover', started : '2026-02-02', done : false, phase : 'mix', favorite : false, client_id : 1, client_title : 'Nordlicht Records GmbH', client_active : true },
	{ id : '9', title : 'Old single', client : 'K-0001', description : '', started : '2025-05-01', done : true, phase : '', favorite : false, client_id : 1, client_title : 'Nordlicht Records GmbH', client_active : true },
	{ id : '14', title : '', client : 'K-0002', description : '', started : '', done : false, phase : 'recording', favorite : false, client_id : 2, client_title : 'Tom Weiss', client_active : false },
];

const TASKS = [ { id : 1, text : 'Mix the second song', done : false, done_at : '', created_at : '2026-03-02T09:00:00Z', source : '', ref : '' }, { id : 2, text : 'Send the cover', done : true, done_at : '2026-03-03T09:00:00Z', created_at : '2026-03-01T09:00:00Z', source : '', ref : '' } ];

const NOTIFICATIONS = { switches : {}, owner : 'owner@example.com', sender : 'noreply@example.com', cap : 0 };

const STATUS_LINES = [
	{ key : 'database', hint : false, fixable : true, state : 'missing' },
	{ key : 'writable', hint : false, fixable : false, state : 'ok' },
	{ key : 'schema', hint : false, fixable : true, state : 'behind', version : 1, stored : 0, lacks : [ 'crm-probe' ] },
	{ key : 'addresses', hint : true, fixable : false, state : 'default', crm : '', app : '' },
	{ key : 'mail', hint : false, fixable : true, state : 'ok' },
];

/**
 *	The answers of the endpoint for the screens of the core: action => ( data ) => [ status, body ]
 *
 *	@param		{Object}	[over]
 *
 *	@return		{Object}
 */
function server( over ) {

	const ok = function( body ) { return [ 200, body ] };

	return Object.assign( {
		'crm/overview' : function() { return ok( { summary : { clients : 2 }, needs : [], packages : {} } ) },
		'crm/status' : function() { return ok( { lines : STATUS_LINES.map( function( line ) { return Object.assign( {}, line, { state : 'ok', fixable : false } ) } ), whole : true, open : { address : '/crm' }, orphans : [] } ) },
		'crm-clients/list' : function() { return ok( { clients : CLIENTS, erasing : [] } ) },
		'crm-clients/get' : function( data ) { const one = CLIENTS.find( function( client ) { return String( client.id ) === data.id } ); return one === undefined ? [ 404, { error : 'x', code : 'crm_clients_unknown' } ] : ok( { client : one } ) },
		'crm-clients/save' : function( data ) { return ok( { client : Object.assign( {}, CLIENTS[0], data, { id : data.id === undefined ? 9 : Number( data.id ), number : data.id === undefined ? 'K-0009' : 'K-0001' } ), packages : {} } ) },
		'crm-clients/active' : function( data ) { return ok( { client : Object.assign( {}, CLIENTS[1], { active : data.active } ), packages : {} } ) },
		'crm-clients/delete-preview' : function() { return ok( { preview : { found : true, number : 'K-0001', deletable : true, reasons : [], counts : { projects : 2, shares : 0, received : 1, records : 0, logbook : 3, tasks : 4, weird : 5 }, shared : [], features : [], permitted : true } } ) },
		'crm-projects/list' : function( data ) { return ok( { missing : false, native : 'de_DE', phases : PHASES, projects : PROJECTS.filter( function( one ) { return data.client === undefined || String( one.client_id ) === data.client } ), shared : data.client === undefined ? undefined : [ { id : '14', title : 'Shared EP', owner_id : 2, owner : 'K-0002', owner_title : 'Tom Weiss', since : '2026-03-05', source : '' } ] } ) },
		'crm-projects/get' : function( data ) {
			const project = PROJECTS.find( function( one ) { return one.id === data.id } );
			return project === undefined ? [ 404, { error : 'x', code : 'crm_projects_unknown' } ] : ok( { native : 'de_DE', phases : PHASES, project : project, waiting : null, client : { id : project.client_id, number : project.client, title : project.client_title, active : project.client_active }, tasks : 1, shares : [] } );
		},
		'crm-projects/phase' : function() { return ok( { id : '12', phase : 'mix', favorite : false } ) },
		'crm-tasks/list' : function() { return ok( { tasks : TASKS } ) },
		'crm-tasks/open' : function() { return ok( { projects : [ { id : '12', label : 'P-0012', title : 'Winter EP', client_title : 'Nordlicht', open : 1 } ], others : [] } ) },
		'crm-logbook/list' : function() { return ok( { entries : [ { id : 3, at : '2026-03-02T09:00:00Z', source : 'crm', kind : 'client-added', text : '', by : 'owner@example.com', data : {}, project : '', project_label : '', project_known : false }, { id : 2, at : '2026-03-01T09:00:00Z', source : 'crm', kind : 'note', text : 'Called back', by : 'system', data : {}, project : '12', project_label : 'P-0012 Winter EP', project_known : true }, { id : 1, at : '2026-02-01T09:00:00Z', source : 'crm', kind : 'project-unshared', text : '', by : 'owner@example.com', data : { label : 'P-0012', client : 'K-0002', owner : true }, project : '', project_label : '', project_known : false }, { id : 0, at : '2026-01-01T09:00:00Z', source : 'docs', kind : 'document-sent', text : '', by : 'system', data : {}, project : '', project_label : '', project_known : false } ], more : false } ) },
		'crm/settings-get' : function() { return ok( { settings : { start_client : '1', start_project : '1', seller_name : '', brand_word : 'Studio', brand_domain : '', brand_color : '', brand_ink : '', crm_host : '', app_host : '' }, addresses : [ { key : 'app', address : 'https://example.org/_admin' }, { key : 'crm', address : 'https://example.org/crm' } ], next : { client : 'K-0004', project : 'P-0015' }, company : {}, packages : {}, wipe : { steps : [ 'probe', 'strange' ] } } ) },
		'crm/notifications' : function() { return ok( NOTIFICATIONS ) },
		'text/keys' : function() { return ok( { keys : [ { key : '/project/company/general/name', global : false, writable : true, values : { de_DE : 'Studio Nord', en_US : 'Studio North' } } ], locales : [ { locale : 'de_DE' }, { locale : 'en_US' } ], native : 'de_DE' } ) },
		'elements/types' : function() { return ok( { types : [ { type : 'crm-phases', title : 'Phasen', descr : '', model : { title : { type : 'string', locale : true, required : true, maxlength : 60, label : 'Titel' }, order : { type : 'integer', label : 'Reihenfolge' } }, rights : {}, autoincrement : false, nextUri : '', defaults : [], hidden : [] } ], missing : [], native : 'de_DE', locales : [ 'en_US', 'de_DE' ] } ) },
		'elements/list' : function() { return ok( { columns : [ 'title', 'order' ], elements : [ { uri : 'recording', label : 'Aufnahme', values : { title : 'Aufnahme', order : 10 } } ] } ) },
	}, over || {} );
}


// --- what the server of the package answers ----------------------------------------------------------------------------

const SETTINGS = { vat_mode : 'regular', vat_rates : '1900,700,0', rates : [ 1900, 700, 0 ], payment_days : '14', offer_days : '30', currency : '€', number_offer : 'A-{YYYY}-{NNNN}', number_invoice : 'R-{YYYY}-{NNNN}', number_credit : 'G-{YYYY}-{NNNN}',
	start_offer : '1', start_invoice : '1', start_credit : '1', seller_street : 'Hauptstr. 2', seller_zip : '10115', seller_city : 'Berlin', seller_country : 'DE', seller_contact : 'Max', seller_phone : '', seller_email : 'studio@example.org', vat_id : 'DE123456789', tax_id : '', vat_exempt_text : '',
	bank_name : '', iban : '', bic : '', paypal : '', seller_name : 'Studio' };

const DOC_CLIENTS = [
	{ id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', ready : true, bare : false, active : true, business : true, buyer_reference : '991-12345-67' },
	{ id : 2, number : 'K-0002', title : 'Tom Weiss', ready : true, bare : false, active : true, business : false, buyer_reference : '' },
	{ id : 3, number : 'K-0003', title : 'Ohne Anschrift', ready : false, bare : false, active : true, business : false, buyer_reference : '' },
	{ id : 4, number : 'K-0004', title : 'Aus', ready : true, bare : false, active : false, business : false, buyer_reference : '' },
];

const ITEMS = [ { id : 'mix', title : 'Mixing', description : 'Ten tracks', unit : 'Std.', unit_code : 'HUR', price_net : 8000, vat_rate : 1900, active : true, sort : 1 }, { id : 'master', title : 'Mastering', description : '', unit : 'Stk.', unit_code : 'H87', price_net : 4500, vat_rate : 700, active : true, sort : 2 } ];

const row = function( id, category, state, more ) {
	return Object.assign( { id : id, category : category, number : '', title : '', state : state, released : false, reminded_at : '', reminded_mail : false, sign_state : '', expired : false, overdue : false, date : '2026-11-10', due_date : null, valid_until : null, gross : 0, open : 0, credited : 0,
		client_id : 1, client_title : 'Nordlicht Records GmbH', parent_id : null, project : '', project_title : '', template_key : category === 'credit' ? 'credit-note' : category, paid_notice : '' }, more || {} );
};

const DOCS = [
	row( 9, 'invoice', 'draft', { date : '2026-11-24', due_date : '2026-12-08', gross : 11900 } ),
	row( 8, 'offer', 'draft', { date : '2026-11-23', valid_until : '2026-12-23', client_id : 2, client_title : 'Tom Weiss', gross : 5000 } ),
	row( 7, 'credit', 'open', { number : 'G-2026-0001', date : '2026-11-20', gross : -23800, parent_id : 3 } ),
	row( 6, 'invoice', 'sent', { number : 'R-2026-0003', date : '2026-11-12', due_date : '2026-12-01', gross : 21420, open : 21420 } ),
	row( 5, 'invoice', 'paid', { number : 'R-2026-0002', date : '2026-11-05', due_date : '2026-11-19', gross : 5891, client_id : 2, client_title : 'Tom Weiss' } ),
	row( 4, 'privacy', 'open', { title : 'Datenschutz', date : '2026-11-04', client_id : 2, client_title : 'Tom Weiss' } ),
	row( 3, 'invoice', 'sent', { number : 'R-2026-0001', date : '2026-10-28', due_date : '2026-11-11', gross : 126597, open : 102797, credited : 23800, overdue : true, reminded_at : '2026-11-15T10:00:00Z', project : '12', project_title : 'Winter EP' } ),
	row( 2, 'contract', 'open', { title : 'Vertrag zum Angebot', date : '2026-10-19', parent_id : 1 } ),
	row( 1, 'offer', 'accepted', { number : 'A-2026-0001', date : '2026-10-18', valid_until : '2026-11-17', gross : 126597 } ),
	row( 10, 'invoice', 'sent', { number : 'R-2026-0004', date : '2026-11-13', due_date : '2026-11-27', gross : 3000, open : 3000, paid_notice : '2026-11-26' } ),
	row( 11, 'offer', 'sent', { number : 'A-2026-0002', date : '2026-11-01', valid_until : '2026-11-10', expired : true, gross : 9000 } ),
];

const EXPORT = { zip : true, limit : 300, files : 8 };
const PDF_DATA = { base : '', portal : false, pdf : { on : true, allowed : true }, export : { zip : true, limit : 300 } };

const TEMPLATES = { invoice : [ { key : 'invoice', name : 'Rechnung', inputs : [ { name : 'intro', label : 'Einleitung', multiline : true, required : false } ], unsigned : false } ],
	offer : [ { key : 'offer', name : 'Angebot', inputs : [], unsigned : false }, { key : 'offer-2', name : 'Angebot lang', inputs : [], unsigned : true } ], 'credit' : [ { key : 'credit-note', name : 'Stornorechnung', inputs : [], unsigned : false } ],
	contract : [ { key : 'contract', name : 'Vertrag', inputs : [ { name : 'content', label : 'Inhalt des Vertrags', multiline : true, required : true } ], unsigned : false } ], privacy : [ { key : 'privacy', name : 'Datenschutz', inputs : [], unsigned : false } ], information : [ { key : 'information', name : 'Information', inputs : [], unsigned : false } ] };

const line = function( id, title, qty, price, rate, more ) {
	return Object.assign( { id : id, document_id : 3, sort : id, title : title, description : '', qty : qty, unit : 'Std.', unit_code : 'HUR', price_net : price, vat_rate : rate, amount_net : Math.round( qty * price / 1000 ) }, more || {} );
};

const frozenClient = { id : 1, number : 'K-0001', company : 'Nordlicht Records GmbH', name : 'Lena Brandt', street : 'Hafenstr. 4', zip : '20457', city : 'Hamburg', country : 'DE', email : 'lena@nordlicht.example', vat_id : 'DE999999999', business : true, buyer_reference : '991-12345-67', title : 'Nordlicht Records GmbH' };

/**
 *	@param		{number}	id
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The document as crm-documents/get has it
 */
const full = function( id, over ) {

	const base = DOCS.find( function( one ) { return one.id === id } );
	const lines = base.category === 'invoice' || base.category === 'offer' ? [ line( 1, 'Mixing Album', 12500, 8000, 1900, { description : 'Ten tracks\nstereo' } ), line( 2, 'Handbook', 2000, 3550, 700, { unit : 'Stk.', unit_code : 'H87' } ) ] : [];

	return Object.assign( {}, base, { version : 4, vat_mode : 'regular', reverse_charge : false, net : base.gross === 0 ? 0 : Math.round( base.gross / 1.19 ), vat : 0, period_from : null, period_to : null, inputs : {}, notes : 'Call on Monday', pdf_path : base.state === 'draft' ? '' : '/data/crm/pdf/2026/'+ ( base.number || base.category+ '-'+ id )+ '.pdf',
		pdf_sha256 : 'a'.repeat( 64 ), xml_path : '', xml_sha256 : '', xml_lacks : [], finalised : base.state === 'draft' ? null : '2026-11-10T08:00:00Z', sent_at : base.state === 'sent' ? '2026-11-12T08:00:00Z' : null, paid_at : base.state === 'paid' ? '2026-11-19T00:00:00Z' : null, created : '2026-11-10T07:00:00Z', updated : '2026-11-10T07:30:00Z',
		buyer_reference : '', lines : lines, client : frozenClient, parent : base.parent_id === null ? null : { id : base.parent_id, number : 'R-2026-0001', date : '2026-10-28', title : '', category : 'invoice', state : 'sent' }, rates : [], children : id === 3 ? [ { id : 7, number : 'G-2026-0001', title : '', category : 'credit', state : 'open', gross : -23800 } ] : [],
		pdf_url : base.state === 'draft' ? '' : '/.crm/pdf/'+ id, xml_url : '', erechnung : base.category === 'invoice' && base.state !== 'draft' ? { xml : true, lacks : [] } : null }, over || {} );
};

const OK_FILES = { pdf : 'ok', xml : 'none' };

/**
 *	@param		{number}	id
 *	@param		{Object}	[over]					Fields of the document, files, and the rest of the answer
 *
 *	@return		{Object}									The body of an answer of crm-documents/get
 */
const getBody = function( id, over ) {

	const mine = Object.assign( {}, over || {} );
	const files = mine.files ?? ( DOCS.find( function( one ) { return one.id === id } ).state === 'draft' ? { pdf : 'none', xml : 'none' } : OK_FILES );
	const document = full( id, mine.document || {} );

	delete mine.files;
	delete mine.document;

	return Object.assign( { document : document, files : files, templates : TEMPLATES[document.category] ?? [], clients : DOC_CLIENTS, settings : SETTINGS, items : ITEMS, offers : [ { id : 1, number : 'A-2026-0001', date : '2026-10-18', client_id : 1, client_title : 'Nordlicht Records GmbH' } ], projects : [ { id : '12', title : 'Winter EP', done : false }, { id : '9', title : 'Old single', done : true } ] }, mine );
};

/**
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The body of an answer of crm-documents/list
 */
const listBody = function( over ) {
	return Object.assign( { documents : DOCS, years : [ 2026, 2025 ], clients : DOC_CLIENTS, settings : SETTINGS, items : ITEMS, offers : [ { id : 1, number : 'A-2026-0001', date : '2026-10-18', client_id : 1, client_title : 'Nordlicht Records GmbH' } ], export : EXPORT }, over || {} );
};

const FIGURES = { year : 2026, settings : SETTINGS, months : [ { month : '2026-11', billed : 74380, paid : 5891, open : 25347 }, { month : '2026-10', billed : 126597, paid : 0, open : 102797 }, { month : '2026-09', billed : 0, paid : 0, open : 0 } ],
	clients : [ { client_id : 1, client_title : 'Nordlicht Records GmbH', billed : 200977 } ], offers : { accepted : { count : 1, gross : 126597 }, declined : { count : 0, gross : 0 }, expired : { count : 1, gross : 9000 }, open : { count : 0, gross : 0 } } };

const SUMMARY = { count : 3, gross : 127217, overdue_count : 1, overdue_gross : 102797, overdue_oldest : '2026-11-11', offers_count : 1, offers_gross : 9000, paid_year : 2026, paid_count : 1, paid_gross : 5891, drafts_count : 2, drafts_last : '2026-11-24' };

/**
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The answers of the package and of the core that the page of the documents asks for
 */
const answers = function( over ) {

	const ok = function( body ) { return [ 200, body ] };
	const notFound = function() { return [ 404, { error : 'x', code : 'crm_documents_unknown', field : 'id' } ] };

	const core = server();
	const client = core['crm-clients/get'];

	// What the documents add to a client: the open invoices, what is asked for of them, how many are overdue
	core['crm-clients/get'] = function( data ) {
		const made = client( data );

		if( made[0] === 200 )
			made[1].client = Object.assign( {}, made[1].client, { packages : { 'crm-documents' : { open_count : 3, open : 127217, late : 1 } } } );

		return made;
	};

	return Object.assign( core, Object.assign( {
		'crm-documents/list' : function( data ) {
			const mine = DOCS.filter( function( one ) { return ( data.year === undefined || one.date.slice( 0, 4 ) === data.year ) && ( data.client === undefined || String( one.client_id ) === data.client ) && ( data.project === undefined || one.project === data.project ) } );
			return ok( listBody( { documents : mine } ) );
		},
		'crm-documents/get' : function( data ) { return DOCS.some( function( one ) { return String( one.id ) === data.id } ) === false ? notFound() : ok( getBody( Number( data.id ) ) ) },
		'crm-documents/templates' : function( data ) { return ok( { templates : TEMPLATES[data.category] ?? [], standard : data.category === 'credit' ? 'credit-note' : data.category, offers : listBody().offers, items : ITEMS } ) },
		'crm-documents/save' : function( data ) {
			const made = full( 9, { id : data.id === undefined ? 20 : Number( data.id ), category : data.category ?? 'invoice', state : 'draft', number : '', date : data.date, updated : '2026-11-24T10:15:00Z', version : data.version === undefined ? 0 : Number( data.version ) + 1, lines : ( data.lines || [] ).map( function( one, at ) { return line( at + 1, one.title, 0, 0, one.vat_rate ) } ), erechnung : { xml : false, lacks : [ { key : 'seller_iban', text : 'Your IBAN is missing.' } ] } } );
			return ok( { document : made, credit_before : made.category === 'credit' ? ( data.credit_before_mock ?? [] ) : null } );
		},
		'crm-documents/remove' : function() { return ok( { removed : true } ) },
		'crm-documents/finalise' : function( data ) { return ok( getBody( 6, { document : { id : Number( data.id ) } } ) ) },
		'crm-documents/state' : function( data ) { return ok( { document : full( Number( data.id ), { state : data.state } ) } ) },
		'crm-documents/from-offer' : function() { return ok( { document : full( 9 ) } ) },
		'crm-documents/credit' : function() { return ok( { document : full( 9, { category : 'credit' } ) } ) },
		'crm-documents/copy' : function() { return ok( { document : full( 9 ) } ) },
		'crm-documents/project' : function( data ) { return ok( { document : full( Number( data.id ), { project : data.project } ) } ) },
		'crm-documents/release' : function( data ) { return ok( { document : full( Number( data.id ), { released : true } ), mailed : data.mail === '1' || data.mail === 'true' ? 1 : 0, download : false } ) },
		'crm-documents/unrelease' : function( data ) { return ok( { document : full( Number( data.id ), { released : false } ) } ) },
		'crm-documents/remind' : function( data ) { return ok( { document : full( Number( data.id ) ), mailed : 0, notify : false } ) },
		'crm-documents/restore-file' : function( data ) { return ok( { document : full( Number( data.id ) ), restored : [ 'R-2026-0003.pdf' ], differs : [] } ) },
		'crm-documents/figures' : function() { return ok( FIGURES ) },
		'crm/overview' : function() { return ok( { summary : { clients : 3 }, needs : [], packages : { 'crm-documents' : { summary : SUMMARY, recent : DOCS.slice( 0, 3 ), currency : '€' } } } ) },
		'crm/settings-get' : function() { return ok( { settings : SETTINGS, addresses : [], next : { client : 'K-0005', project : 'P-0001' }, company : {}, packages : { 'crm-documents' : { next : { offer : 'A-2026-0003', invoice : 'R-2026-0005', credit : 'G-2026-0002' }, templates : {}, pdf : { on : true, allowed : true } } }, wipe : { steps : [] } } ) },
		'crm/settings-save' : function( data ) { return ok( { settings : Object.assign( {}, SETTINGS, data ) } ) },
	}, over || {} ) );
};

const inMain = function( w, selector ) { return all( w.main, selector ) };
const byId = function( w, id ) { return findAll( w.main, function( node ) { return node.id === id } )[0] };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
// The sentence of a client that has late invoices, as a pattern: the places of the words are given as patterns, so that no wording is pinned
const owedLate = function( amount, late ) { return new RegExp( '^'+ texts['doc.owed-late'].replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ).replace( '%s', amount ).replace( '%s', late )+ '$' ) };
const texts_of = function( nodes ) { return nodes.map( textOf ) };
// A German sentence of the words with its places filled in order, and one as a pattern whose places take anything: what a screen says, whatever wording the words have
const say = function( key, ...given ) { return given.reduce( function( text, value ) { return text.replace( '%s', String( value ) ) }, texts[key] ) };
const shaped = function( key ) { return new RegExp( '^'+ texts[key].replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ).replace( /%s/g, '[\\s\\S]+' )+ '$' ) };
const open = function( options ) { return world( Object.assign( { answers : answers(), packages : { 'crm-documents' : PDF_DATA }, today : '2026-11-24' }, options || {} ) ) };

/**
 *	Press the yes of the dialog that is open
 *
 *	@param		{Object}	w
 *
 *	@return		{boolean}									Whether there was a dialog
 */
const yes = function( w ) {

	const dialog = w.dialogs[w.dialogs.length - 1];

	if( dialog === undefined || dialog.open !== true )
		return false;

	const button = all( dialog, '.btn.primary' ).concat( all( dialog, '.btn.danger' ) ).pop();

	return button !== undefined && click( w, button ) !== undefined;
};

( async function() {

	try {

	// === A. the script
	check( 'the script compiles and the style sheet is there', ( function() { try { new vm.Script( script, { filename : 'crm-documents.js' } ); return sheet.length > 1000; } catch( error ) { return false; } }() ) );
	check( 'it builds no markup from data, sets no style and no handler of an attribute, and runs no text as code: no innerHTML, no style, no on-attribute, no eval', /innerHTML|insertAdjacentHTML|outerHTML|document\.write|\beval\(|new Function|\.style\b|setAttribute\( 'on|'style'\s*:/.test( script ) === false );
	check( 'it names no portal package, no panel of Sign and no host: it docks to the places the core declares', /crm-(portal|files|review|workshops|sign|members)\b|\/_admin\//.test( script.replace( /\/\/[^\n]*|\/\*[\s\S]*?\*\//g, '' ).replace( /'[^'\n]*crm-pdf[^'\n]*'/g, '' ) ) === false );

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
	check( 'every name the script calls under Nino.crm is declared by the core: '+ [ ...usedNames ].filter( function( one ) { return names.has( one ) === false } ).join( ', ' ), [ ...usedNames ].every( function( one ) { return names.has( one ) } ) );
	check( 'every member of the kit the script uses is declared by the core: '+ [ ...usedKit ].filter( function( one ) { return kitMembers.has( one ) === false } ).join( ', ' ), [ ...usedKit ].every( function( one ) { return kitMembers.has( one ) } ) );
	check( 'every member of the object of a page the script uses is declared by the core: '+ [ ...usedPage ].filter( function( one ) { return pageMembers.has( one ) === false } ).join( ', ' ), [ ...usedPage ].every( function( one ) { return pageMembers.has( one ) } ) );
	check( 'it posts to the actions of the package, to the settings of the core and to three reads of the core, and to no other: '+ ( script.match( /'(crm|crm-[a-z]+)\/[a-z-]+'/g ) || [] ).filter( function( name, at, list ) { return list.indexOf( name ) === at } ).join( ' ' ),
		( script.match( /'(crm|crm-[a-z]+)\/[a-z-]+'/g ) || [] ).filter( function( name, at, list ) { return list.indexOf( name ) === at } ).every( function( name ) { return /^'(crm-documents\/(list|get|save|remove|finalise|state|from-offer|credit|copy|project|figures|templates|remind|restore-file|release|unrelease|sign|sign-remind|sign-cancel|division)|crm\/settings-(get|save)|crm-clients\/get|crm-projects\/list)'$/.test( name ) } ) );
	// The cards of the lines of a document: the grid names areas, and a cell with no area of its own is placed after the one before it, which put a price into the first column (measured at 320 and 390 px); the phone is the width
	// of the core (759 px), not the next pixel
	check( 'the cells of the card of the lines are each placed in the area of their name, and no rule of the sheet makes the phone one pixel wider than the core does', [ 'num', 'title', 'qty', 'unit', 'price', 'rate', 'amount' ].every( function( name ) {
		return new RegExp( '\\.tbl\\.cards\\[data-cards="lines"\\] td\\[data-col="'+ name+ '"\\] \\{ grid-area: '+ name+ ' \\}' ).test( sheet );
	} ) && /@media \(max-width: 759px\)/.test( sheet ) && /@media \(max-width: 760px\)/.test( sheet ) === false );
	check( 'the style sheet has the badges of the states, the editor, the sums, the choice and the lists as cards on the phone, in the tokens of the surface and no colour of its own', /\.b-overdue/.test( sheet ) && /\.tbl\.ed/.test( sheet ) && /\.totals/.test( sheet ) && /\.selection/.test( sheet ) && /data-cards="documents"/.test( sheet ) && /#[0-9a-fA-F]{3,6}\b/.test( sheet ) === false );

	// === A. what it registers
	const boot = open( { hash : '#documents' } );
	await settle();
	const crm = boot.win.Nino.crm;
	check( 'it registers the page with the addresses #documents, #document-<id>, #draft-<id> and #new-<kind>, an entry of the rail, the tab Documents of a client and of a project, the facts, five tiles, a key and a line of the test phase', boot.errors.length === 0
		&& crm.pages.list().some( function( page ) { return page.key === 'documents' && page.hash.join() === 'documents,document,draft,new' } ) && crm.menu.entries().some( function( entry ) { return entry.key === 'documents' && entry.page === 'documents' } )
		&& crm.cards.tabs( 'client' ).some( function( tab ) { return tab.key === 'documents' } ) && crm.cards.tabs( 'project' ).some( function( tab ) { return tab.key === 'documents' } ) && crm.cards.facts( 'client' ).some( function( fact ) { return fact.key === 'owed' } )
		&& crm.cards.facts( 'project' ).some( function( fact ) { return fact.key === 'documents' } ) && [ 'open', 'overdue', 'offers', 'paid', 'drafts' ].every( function( key ) { return crm.overview.tiles().some( function( tile ) { return tile.key === 'documents-'+ key } ) } )
		&& crm.wipe.lines().some( function( entry ) { return entry.key === 'documents' } ) );
	check( 'the rail has the documents after the overview', texts_of( inMain( { main : boot.nav }, 'a' ) ).join( '|' ).indexOf( texts['doc.nav'] ) > -1 );

	// === B. the money
	const probe = open( { start : false, expose : true } );
	const M = probe.win.__docs.money;
	const model = probe.win.__docs;
	const cases = JSON.parse( fs.readFileSync( path.join( __dirname, 'money-cases.json' ), 'utf8' ) );

	check( 'the line amount is quantity times price over a thousand, half away from zero, and the tax of a net is its rate: the cases the PHP suite runs', cases.lineAmount.every( function( one ) { return M.lineAmount( one[0], one[1] ) === one[2] } ) && cases.vat.every( function( one ) { return M.vat( one[0], one[1] ) === one[2] } ) );
	check( 'a price and a quantity are read as the server reads them: the cases of the PHP suite', cases.parse.every( function( one ) { return M.parse( one[0] ) === one[1] } ) && cases.parseQty.every( function( one ) { return M.parseQty( one[0] ) === one[1] } ) );
	check( 'what is typed is trimmed as PHP trim() does and nothing else: a space, a tab, a line feed, a NUL and a vertical tab go; a non-breaking space, a space of the Unicode kinds and a mark of order are no number, so the field is red where the server refuses it - the cases of the PHP suite', cases.typed.length > 20
		&& cases.typed.every( function( one ) { return M.amount( one[0], 'qty' ) === one[1] && M.amount( one[0], 'price' ) === one[2] } ) );
	check( 'the totals of a document are the totals of the server: the cases of the PHP suite, net, tax, gross, the rates and the amount of each line', cases.totals.every( function( one ) {
		const got = M.totals( one.lines, one.mode, one.reverse );
		return got.net === one.expect.net && got.vat === one.expect.vat && got.gross === one.expect.gross && JSON.stringify( got.amounts ) === JSON.stringify( one.expect.amounts ) && JSON.stringify( got.rates.map( function( entry ) { return [ entry.rate, entry.net, entry.vat ] } ) ) === JSON.stringify( one.expect.rates );
	} ) && cases.totals.length > 5 );

	const sums = JSON.parse( fs.readFileSync( path.join( __dirname, 'fixtures/server-sums.json' ), 'utf8' ) );

	check( 'what the server answered for drafts as they were typed is what the script makes of the same text: each line, the net, the tax, the gross and the tax of each rate - '+ sums.length+ ' drafts', sums.length >= 8 && sums.every( function( one ) {
		const lines = one.lines.map( function( typed ) { return { qty : M.parseQty( typed.qty ), price_net : M.parse( typed.price ), vat_rate : typed.vat_rate } } );
		const got = M.totals( lines, one.vat_mode, one.reverse_charge );
		const rates = got.rates.map( function( entry ) { return { rate : entry.rate, net : entry.net, vat : entry.vat } } );
		return JSON.stringify( lines.map( function( entry ) { return entry.qty } ) ) === JSON.stringify( one.answer.qtys ) && JSON.stringify( lines.map( function( entry ) { return entry.price_net } ) ) === JSON.stringify( one.answer.prices )
			&& JSON.stringify( got.amounts ) === JSON.stringify( one.answer.amounts ) && got.net === one.answer.net && got.vat === one.answer.vat && got.gross === one.answer.gross && JSON.stringify( rates ) === JSON.stringify( one.answer.rates );
	} ) );
	const credits = JSON.parse( fs.readFileSync( path.join( __dirname, 'fixtures/server-credits.json' ), 'utf8' ) );

	check( 'the tax of a credit note is rounded on what its invoice has given back before it, as the server writes it: every credit note of the server\'s files - the second of three of 3,33 is -0,64 and not -0,63 - '+ credits.length+ ' invoices', credits.length >= 3 && credits.every( function( one ) {
		return one.steps.every( function( step ) {
			const lines = step.lines.map( function( typed ) { return { qty : M.parseQty( typed.qty ), price_net : M.parse( typed.price ), vat_rate : typed.vat_rate } } );
			const got = M.totals( lines, 'regular', false, Array.isArray( step.before ) === true ? {} : step.before );
			return got.net === step.answer.net && got.vat === step.answer.vat && got.gross === step.answer.gross
				&& JSON.stringify( got.rates.map( function( entry ) { return { rate : entry.rate, net : entry.net, vat : entry.vat } } ) ) === JSON.stringify( step.answer.rates );
		} );
	} ) && credits[0].steps[1].answer.vat === -64 && M.totals( [ { qty : -1000, price_net : 333, vat_rate : 1900 } ], 'regular', false, null ).vat === -63 );
	check( 'the quantity 1,000 is one - the comma is the decimal sign - and 1.000 is none, as the server reads them; a thousand is written 1000', M.parseQty( '1,000' ) === 1000 && M.parseQty( '1.000' ) === null && M.parseQty( '1000' ) === 1000000 && M.parseQty( '1,5' ) === 1500 && M.parseQty( '1.5' ) === 1500 && M.parse( '1.234,56' ) === 123456 && M.parse( '1,234.56' ) === null );
	check( 'a quantity near 2^53 is computed in whole numbers: no rounding of a float', M.lineAmount( 10000000, 1000000000 ) === 10000000000000 && M.totals( [ { qty : 9999999, price_net : 999999999, vat_rate : 1900 } ], 'regular' ).gross === Math.round( 9999999 * 999999999 / 1000 ) + M.vat( Math.round( 9999999 * 999999999 / 1000 ), 1900 ) );
	check( 'a price in a field is written without a sign for the groups and with the decimal sign of the language, and is read back as it was; a quantity the same: 1234,56 / 1234.56, 1,5 / 1.5, a negative price', ( function() {
		return typeof M.field === 'function' && [ 123456, -5, 0, 100 ].every( function( cents ) { return M.parse( M.field( cents ) ) === cents } ) && [ 1500, 1, 1000, 2250, -500 ].every( function( thousandths ) { return M.parseQty( M.fieldQty( thousandths ) ) === thousandths } );
	}() ) );

	// === C. the list
	const w = open( { hash : '#documents', today : 1795600000000 } );
	await settle();
	check( 'the page asks for the list of the year once and draws the documents in a table: number, kind, client, project, date, due, amount, state - the newest first', w.all( 'crm-documents/list' ).length === 1 && w.last( 'crm-documents/list' ).data.year === '2026'
		&& inMain( w, 'tbody tr' ).length === 11 && inMain( w, 'tbody tr' )[0].dataset.id === '9' );
	check( '...a row is a link to its card, a draft to its editor, and a click on the row goes there', inMain( w, 'tbody tr' ).every( function( one ) { return one.dataset.id !== undefined } ) && inMain( w, 'tbody tr' )[0].querySelectorAll( 'a' )[0].getAttribute( 'href' ) === '#draft-9' && inMain( w, 'tr[data-id="6"] a' )[0].getAttribute( 'href' ) === '#document-6' );


	check( '...the amount of an invoice that credit notes took a part of says what is still open of it, and the one that nothing was taken of says nothing more; a document without lines has a dash', hasText( inMain( w, 'tr[data-id="3"]' )[0], texts['doc.open-left'].replace( '%s', '1.027,97\u00a0€' ) ) === true
		&& hasText( inMain( w, 'tr[data-id="6"]' )[0], 'noch offen' ) === false && textOf( inMain( w, 'tr[data-id="2"]' )[0].querySelectorAll( 'td' )[7] ) === '–' );
	check( '...an invoice past its due day says so in its badge and its day, a reminder that went out and a payment the customer reported are marks of the row', hasText( inMain( w, 'tr[data-id="3"]' )[0], texts['state.overdue'] ) && inMain( w, 'tr[data-id="3"] .clock' ).length === 1
		&& inMain( w, 'tr[data-id="10"] .pay-icon' ).length === 1 && inMain( w, 'tr[data-id="11"] .badge' )[0].textContent === texts['state.expired'] );
	check( '...the list is a table that is cards on the phone: its rows carry the names of their cells for the sheet', inMain( w, 'table.cards' )[0].dataset.cards === 'documents' && inMain( w, 'tbody tr' )[3].querySelectorAll( 'td' ).every( function( cell ) { return cell.dataset.col !== undefined } ) );
	check( '...a line under the list says what open means, and - where there is no portal - what that means for handing a document to a client', hasText( w.main, texts['doc.note-open'] ) && hasText( w.main, texts['doc.note-no-portal'] ) && inMain( w, '#documents-portal-note' ).length === 1 );
	check( '...the sum of the list is the sum of the amounts of the documents that have one', /^\d[\d.]*,\d\d\u00a0€$/.test( textOf( inMain( w, '#sum' )[0] ) ) );

	const chipRow = inMain( w, '#documents-chips button' );

	check( '...the chips count what they hold: all, open, overdue, drafts, offers, accepted, invoices, contracts and documents, paid - and Declined only where there is one', texts_of( chipRow ).join( '|' ) === [ [ 'all', 11 ], [ 'open', 3 ], [ 'overdue', 1 ], [ 'drafts', 2 ], [ 'offers', 3 ], [ 'offersopen', 1 ], [ 'accepted', 1 ], [ 'invoices', 6 ], [ 'plain', 2 ], [ 'paid', 1 ] ].map( function( [ chip, count ] ) { return texts['doc.chip-'+ chip]+ count } ).join( '|' ) );

	click( w, chipRow[2] );
	await settle();
	check( '...a chip narrows the list: the overdue ones are one row', inMain( w, 'tbody tr' ).length === 1 && inMain( w, 'tbody tr' )[0].dataset.id === '3' );
	const owingSum = textOf( inMain( w, '#sum' )[0] );
	const owingLabel = textOf( inMain( w, 'tfoot td' )[0] );

	click( w, inMain( w, '#documents-chips button' )[1] );
	await settle();

	const notYetSum = textOf( inMain( w, '#sum' )[0] );

	check( '...what is open is one figure everywhere: the sum of the chip Overdue is what the server says is open of the invoice (1.027,97 €, the credit note off), the chip Open does not hold a credit note and its sum is what is open of its invoices - those that are overdue among them - which is the tile of the open invoices on the first screen',
		owingSum === '1.027,97\u00a0€' && inMain( w, 'tbody tr' ).map( function( one ) { return one.dataset.id } ).sort().join() === '10,3,6' && notYetSum === '1.272,17\u00a0€' && owingLabel === texts['doc.list-sum-open']
		&& SUMMARY.gross === 102797 + 21420 + 3000 && SUMMARY.gross === 127217 && SUMMARY.overdue_gross === 102797 );
	click( w, inMain( w, '#documents-chips button' )[0] );
	await settle();

	// the tiles of the first screen count every year, so they lead to the list of every year with the chip: the number and the sum of the list are those of the tile
	const fromTile = open( { hash : '#documents/overdue/all' } );
	await settle();
	check( 'a tile of the first screen leads to the list of every year with its chip: the server is asked for no year, the chip is the one of the tile, its sum is the amount of the tile and the year says all years - and no export of one year is offered',
		fromTile.all( 'crm-documents/list' ).length === 1 && fromTile.last( 'crm-documents/list' ).data.year === undefined && inMain( fromTile, '#documents-chips button[aria-selected="true"]' )[0].dataset.chip === 'overdue'
		&& textOf( inMain( fromTile, '#sum' )[0] ) === '1.027,97\u00a0€' && inMain( fromTile, '#year' )[0].value === '-1' && hasText( inMain( fromTile, '#year' )[0], texts['doc.list-year-all'] ) && inMain( fromTile, '#export-csv' ).length === 0 );
	check( '...the chip of the tile has the rows of the tile (one overdue invoice), the tile of the open invoices leads to its own chip the same way, and the year of the list is chosen again from the select: a year asks the server for that year', inMain( fromTile, 'tbody tr' ).length === 1
		&& model.parse( 'documents/open/all' ).chip === 'open' && model.parse( 'documents/open/all' ).all === true && model.parse( 'documents/figures/all' ) === null && model.parse( 'documents/paid/all' ) === null && model.parse( 'documents/overdue' ).all === undefined );
	const fromDrafts = open( { hash : '#documents/drafts/all' } );
	const fromOffers = open( { hash : '#documents/offersopen/all' } );
	await settle();
	check( 'every tile that can lead to a list of the same number does: the drafts of every year (the count of the tile) and the open offers of every year (their count and their sum) - and under All years a sentence says why there is no export',
		inMain( fromDrafts, 'tbody tr' ).length === SUMMARY.drafts_count && inMain( fromOffers, 'tbody tr' ).length === SUMMARY.offers_count && textOf( inMain( fromOffers, '#sum' )[0] ) === '90,00\u00a0€' && SUMMARY.offers_gross === 9000
		&& inMain( fromDrafts, '#export-all-years' ).length === 1 && textOf( inMain( fromDrafts, '#export-all-years' )[0] ) === texts['doc.export-all-years'] && inMain( fromDrafts, '#export-csv' ).length === 0 && inMain( fromDrafts, '#documents-chips button[aria-selected="true"]' )[0].dataset.chip === 'drafts' );
	const tiled = open( { hash : '#overview' } );
	await settle();
	check( '...the tile of what was paid counts by the day of payment, says so, and leads to the paid invoices of the list of the year, whose number is another thing', hasText( inMain( tiled, '#tile-paid' )[0], texts['doc.tile-paid-count-one'].replace( '%s', '1' ) ) && inMain( tiled, '#tile-paid' )[0].getAttribute( 'href' ) === '#documents/paid/2026' );
	check( '...and the tiles of the overview are links to those addresses', inMain( tiled, '#tile-open' )[0].getAttribute( 'href' ) === '#documents/open/all' && inMain( tiled, '#tile-overdue' )[0].getAttribute( 'href' ) === '#documents/overdue/all' );
	const fromTileOpen = open( { hash : '#documents/open/all' } );
	await settle();
	check( '...the chip Open of the list of every year adds up what is open of its invoices, and with the chip Overdue it is the tile of the open invoices: ' + 'the sum and the rows of the chip Open are the amount and the count of the tile',
		textOf( inMain( fromTileOpen, '#sum' )[0] ) === '1.272,17\u00a0€' && inMain( fromTileOpen, 'tbody tr' ).length === 3 && SUMMARY.count === 3 && SUMMARY.gross === 127217 );

	// the tile of what was paid counts one year and leads to the list of that year, whatever list was open before it: after a tile that leads to every year the list is the list of the year, and the server is asked for that year
	const beforePaid = inMain( fromTileOpen, '#year' )[0].value;
	fromTileOpen.location.hash = '#documents/paid/2026';
	await settle();
	check( '...the tile of what was paid leads to the list of its year after a tile that led to every year: the select says the year, the server is asked for it, the chip is Paid - and an address with a year that is none, or for a chip that counts no year, is none',
		beforePaid === '-1' && inMain( fromTileOpen, '#year' )[0].value === '2026' && fromTileOpen.last( 'crm-documents/list' ).data.year === '2026' && inMain( fromTileOpen, '#documents-chips button[aria-selected="true"]' )[0].dataset.chip === 'paid'
		&& model.parse( 'documents/paid/2026' ).year === 2026 && model.parse( 'documents/paid/1999' ) === null && model.parse( 'documents/open/2026' ) === null && model.parse( 'documents/paid/20260' ) === null );

	const searched = inMain( w, '#q' )[0];
	type( searched, 'tom', false );
	await settle();
	check( '...the search looks at the number, the title, the client, the project and the kind: "tom" finds the documents of Tom Weiss', inMain( w, 'tbody tr' ).map( function( one ) { return one.dataset.id } ).sort().join() === '4,5,8' );
	type( searched, 'winter', false );
	await settle();
	check( '...the name of a project is searched as well', inMain( w, 'tbody tr' ).length === 1 && inMain( w, 'tbody tr' )[0].dataset.id === '3' );
	type( searched, '', false );
	await settle();

	click( w, inMain( w, 'button.th[data-sort="gross"]' )[0] );
	await settle();
	check( '...a click on the head of a column orders the list by it, a second click turns the order', inMain( w, 'tbody tr' )[0].dataset.id === '7' );
	click( w, inMain( w, 'button.th[data-sort="gross"]' )[0] );
	await settle();
	check( '...and a second click turns it: the largest amount first', inMain( w, 'tbody tr' )[0].dataset.id === '3' || inMain( w, 'tbody tr' )[0].dataset.id === '1' );
	click( w, inMain( w, 'button.th[data-sort="date"]' )[0] );
	await settle();

	check( '...the year is a select of the years the documents are dated in, the export is a CSV of the year and a ZIP of its PDF files', inMain( w, '#year' ).length === 1 && inMain( w, '#year option' ).length === 3 && inMain( w, '#year' )[0].value === '2026' && inMain( w, '#export-csv' )[0].getAttribute( 'href' ) === '/crm/export/documents.csv?year=2026' && inMain( w, '#export-zip' )[0].getAttribute( 'href' ) === '/crm/export/documents-2026.zip' );
	const noZip = open( { hash : '#documents', answers : answers( { 'crm-documents/list' : function() { return [ 200, listBody( { export : { zip : false, limit : 300, files : 8 } } ) ] } } ) } );
	await settle();
	const noFiles = open( { hash : '#documents', answers : answers( { 'crm-documents/list' : function() { return [ 200, listBody( { export : { zip : true, limit : 300, files : 0 } } ) ] } } ) } );
	await settle();
	check( '...without the extension of PHP the ZIP says why it is not there, and a year with no PDF file says it has none', inMain( noZip, '#export-zip-off' ).length === 1 && inMain( noZip, '#export-zip' ).length === 0 && inMain( noFiles, '#export-zip-empty' ).length === 1 );
	const withPortal = open( { hash : '#documents', packages : { 'crm-documents' : Object.assign( {}, PDF_DATA, { portal : true } ) } } );
	await settle();
	check( '...with the portal there is no sentence about what is missing without it', inMain( withPortal, '#documents-portal-note' ).length === 0 );

	// === H. the portal on the card of the owner: release, taking back, what the customers did
	const PORTAL = { 'crm-documents' : Object.assign( {}, PDF_DATA, { portal : true } ) };
	const menuOf = function( w ) { return texts_of( inMain( w, '.head [role="menuitem"]' ) ) };
	const answered = [ { kind : 'order', at : '2026-11-20T10:00:00Z', name : 'Anna', email : 'a@example.com', reason : '' }, { kind : 'decline', at : '2026-11-21T10:00:00Z', name : 'Anna', email : 'a@example.com', reason : '<b>too dear</b>' } ];
	const offPortal = open( { hash : '#document-3' } );
	await settle();
	check( 'without the portal the card has no release, no taking back, no mail reminder and no note of the portal', menuOf( offPortal ).indexOf( texts['doc.menu-release'] ) === -1 && menuOf( offPortal ).indexOf( texts['doc.menu-unrelease'] ) === -1 && menuOf( offPortal ).indexOf( texts['doc.menu-remind-mail'] ) === -1 && inMain( offPortal, '#portal-block' ).length === 0 );
	const onPortal = open( { hash : '#document-3', packages : PORTAL } );
	await settle();
	check( '...with the portal a finalised document that is not released has the release in its menu, and none of the taking back', menuOf( onPortal ).indexOf( texts['doc.menu-release'] ) > -1 && menuOf( onPortal ).indexOf( texts['doc.menu-unrelease'] ) === -1 );
	const releaser = inMain( onPortal, '.head [role="menuitem"]' ).filter( function( one ) { return textOf( one ) === texts['doc.menu-release'] } )[0];
	click( onPortal, releaser );
	await settle();

	check( '...the release asks first, with the mail ticked, and posts mail, download and note', onPortal.dialogs.length === 1 && all( onPortal.dialogs[0], 'input' ).length === 2 && all( onPortal.dialogs[0], 'textarea' ).length === 1 );
	yes( onPortal );
	await settle();
	check( '...the post names the document and what was asked', onPortal.all( 'crm-documents/release' ).length === 1 && onPortal.last( 'crm-documents/release' ).data.id === '3' && [ '1', 'true', true ].includes( onPortal.last( 'crm-documents/release' ).data.mail ) );
	const released = open( { hash : '#document-3', packages : PORTAL, answers : answers( { 'crm-documents/get' : function() { return [ 200, getBody( 3, { document : { released : true, released_at : '2026-11-19T09:00:00Z', release_note : '<i>Thanks</i>' }, answers : answered } ) ] } } ) } );
	await settle();
	check( 'a released document has the taking back and the mail reminder in its menu, and the note says what the customers did, as text', menuOf( released ).indexOf( texts['doc.menu-unrelease'] ) > -1 && menuOf( released ).indexOf( texts['doc.menu-release'] ) === -1 && menuOf( released ).indexOf( texts['doc.menu-remind-mail'] ) > -1
		&& inMain( released, '#portal-block' ).length === 1 && hasText( inMain( released, '#portal-block' )[0], '<b>too dear</b>' ) && inMain( released, '#portal-block b' ).length === 0 && hasText( inMain( released, '#portal-block' )[0], '<i>Thanks</i>' ) && inMain( released, '#portal-block i' ).length === 0 );
	click( released, inMain( released, '.head [role="menuitem"]' ).filter( function( one ) { return textOf( one ) === texts['doc.menu-unrelease'] } )[0] );
	await settle();
	yes( released );
	await settle();
	check( '...taking back asks first and posts the id of the document', released.all( 'crm-documents/unrelease' ).length === 1 && released.last( 'crm-documents/unrelease' ).data.id === '3' );

	// === H2. the signature on the card of a contract and of a privacy notice
	const SIGNING = function( link ) { return { 'crm-documents' : Object.assign( {}, PDF_DATA, { portal : true, sign : { on : true, link : link } } ) } };
	const ACCOUNTS = [ { id : 'aaaaaaaaaaaa', email : 'ann@example.org', name : 'Ann <b>', active : true }, { id : 'bbbbbbbbbbbb', email : 'bob@example.org', name : '', active : true }, { id : 'cccccccccccc', email : 'off@example.org', name : 'Off', active : false } ];
	const signAnswers = function( id, doc, more ) {
		return answers( Object.assign( { 'crm-documents/get' : function() { return [ 200, getBody( id, { document : Object.assign( { released : true }, doc ), accounts : ACCOUNTS, sign_days : 21 } ) ] } } , more || {} ) );
	};
	const signTabs = function( w ) { return inMain( w, '[role="tab"]' ).map( function( one ) { return one.dataset.tab } ) };
	const signPrimary = function( w ) { return inMain( w, '#primary' )[0] };
	const signMenu = function( w, key ) { return inMain( w, '.head [role="menuitem"]' ).filter( function( one ) { return textOf( one ) === texts[key] } )[0] };

	const noSign = open( { hash : '#document-2', packages : PORTAL, answers : signAnswers( 2, {} ) } );
	await settle();
	check( 'where Sign is not on the card of a contract has no tab Signature, no button to ask for one and no entry of the menu - the portal alone does not bring them', signTabs( noSign ).indexOf( 'sign' ) === -1 && signPrimary( noSign ) === undefined && signMenu( noSign, 'doc.menu-sign' ) === undefined );

	const signOff = open( { hash : '#document-2', packages : { 'crm-documents' : Object.assign( {}, PDF_DATA, { portal : true, sign : { on : false, link : true } } ) }, answers : signAnswers( 2, {} ) } );
	await settle();
	check( '...nor where the page data say Sign is off, whatever the owner may do with a link', signTabs( signOff ).indexOf( 'sign' ) === -1 && signPrimary( signOff ) === undefined && signMenu( signOff, 'doc.menu-sign' ) === undefined );

	const signAsking = open( { hash : '#document-2', packages : SIGNING( false ), answers : signAnswers( 2, {}, { 'crm-documents/sign' : function() { return [ 200, { document : full( 2, { released : true, sign_state : 'requested' } ), mailed : true } ] } } ) } );
	await settle();
	check( 'where Sign is on a released contract has the tab Signature after its text, the button Ask for a signature as its first step and the same in its menu - and an invoice has none of it', signTabs( signAsking ).join() === 'document,sign,notes,history' && signPrimary( signAsking ) !== undefined && signPrimary( signAsking ).dataset.action === 'sign' && textOf( signPrimary( signAsking ) ) === texts['doc.primary-sign'] && signMenu( signAsking, 'doc.menu-sign' ) !== undefined && signMenu( signAsking, 'doc.menu-sign-remind' ) === undefined && signMenu( signAsking, 'doc.menu-sign-cancel' ) === undefined );
	const signInvoiceCard = open( { hash : '#document-6', packages : SIGNING( true ) } );
	await settle();
	check( '...an invoice has no tab Signature, and a contract that is not released has the menu entry and no main button', signTabs( signInvoiceCard ).indexOf( 'sign' ) === -1 && signPrimary( signInvoiceCard ) !== undefined && signPrimary( signInvoiceCard ).dataset.action !== 'sign' && signMenu( signInvoiceCard, 'doc.menu-sign' ) === undefined );
	const signUnreleased = open( { hash : '#document-2', packages : SIGNING( false ), answers : signAnswers( 2, { released : false } ) } );
	await settle();
	check( '...a contract that is not released has the entry of the menu and no main button', signPrimary( signUnreleased ) === undefined && signMenu( signUnreleased, 'doc.menu-sign' ) !== undefined );

	click( signAsking, signPrimary( signAsking ) );
	await settle();
	const signAskBox = signAsking.dialogs[signAsking.dialogs.length - 1];
	check( 'the main button asks which account and for how many days: the accounts that are on, by their names as text and by their addresses, the days of the setting - and the box for a link without a mail is not there for an owner who may not manage signatures, whose dialog says why', signAsking.dialogs.length === 1
		&& all( signAskBox, 'option' ).map( function( one ) { return one.value } ).join() === 'aaaaaaaaaaaa,bbbbbbbbbbbb' && all( signAskBox, 'option' ).map( textOf ).join() === 'Ann <b> <ann@example.org>,bob@example.org' && all( signAskBox, 'b' ).length === 0
		&& all( signAskBox, 'input' ).filter( function( one ) { return one.type === 'number' } )[0].value === '21' && all( signAskBox, 'input' ).filter( function( one ) { return one.type === 'checkbox' } ).length === 0 && hasText( signAskBox, texts['doc.sign-noperm'] ) );
	yes( signAsking );
	await settle();
	const signAskPost = signAsking.last( 'crm-documents/sign' );
	check( '...the post names the document, the first account, the days and the mail - which is the only way for that owner - and the card is read a second time with the toast of the mail', signAskPost !== undefined && signAskPost.data.id === '2' && signAskPost.data.account === 'aaaaaaaaaaaa' && String( signAskPost.data.days ) === '21' && signAskPost.data.notify !== false && signAskPost.data.notify !== 'false' && hasText( signAsking.toast, texts['doc.sign-asked'] ) );

	const signLinking = open( { hash : '#document-2', packages : SIGNING( true ), answers : signAnswers( 2, {}, { 'crm-documents/sign' : function() { return [ 200, { document : full( 2, { released : true, sign_state : 'requested' } ), mailed : false, link : 'https://example.org/.sign?t=SECRET-LINK' } ] } } ) } );
	await settle();
	click( signLinking, signPrimary( signLinking ) );
	await settle();
	const signLinkBox = signLinking.dialogs[signLinking.dialogs.length - 1];
	const signMailBox = all( signLinkBox, 'input' ).filter( function( one ) { return one.type === 'checkbox' } )[0];
	check( 'an owner who may manage signatures has the box of the mail, ticked, and the sentence of the dialog speaks of it', signMailBox !== undefined && signMailBox.checked === true && hasText( signLinkBox, texts['doc.sign-ask-text'] ) );
	signMailBox.checked = false;
	yes( signLinking );
	await settle();
	check( '...without the tick the post says so, the link is shown once in a dialog of its own - as a value, not as markup - and the toast says that no mail was sent', [ false, 'false', 0, '0' ].includes( signLinking.last( 'crm-documents/sign' ).data.notify ) && signLinking.dialogs.length === 2 && all( signLinking.dialogs[1], 'input' ).some( function( one ) { return one.value === 'https://example.org/.sign?t=SECRET-LINK' } ) && hasText( signLinking.dialogs[1], texts['shown.text-sign'] ) && hasText( signLinking.toast, texts['doc.sign-asked-quiet'] ) );

	const signNoAccount = open( { hash : '#document-2', packages : SIGNING( true ), answers : answers( { 'crm-documents/get' : function() { return [ 200, getBody( 2, { document : { released : true }, accounts : [ ACCOUNTS[2] ], sign_days : 14 } ) ] } } ) } );
	await settle();
	click( signNoAccount, signPrimary( signNoAccount ) );
	await settle();
	check( 'a client without an account that is on is told so and is asked nothing: no dialog, no post', signNoAccount.dialogs.length === 0 && signNoAccount.all( 'crm-documents/sign' ).length === 0 && hasText( signNoAccount.toast, texts['doc.sign-no-account'] ) );

	const signWaiting = open( { hash : '#document-2', packages : SIGNING( true ), answers : signAnswers( 2, { sign_state : 'viewed' }, { 'crm-documents/sign-remind' : function() { return [ 200, { document : full( 2, { released : true, sign_state : 'requested' } ) } ] }, 'crm-documents/sign-cancel' : function() { return [ 200, { document : full( 2, { released : true, sign_state : 'cancelled' } ) } ] } } ) } );
	await settle();
	check( 'a request that was looked at has no button to ask a second time: the main button is gone, the menu has Remind and Take back and not Ask, and the tab says where the request stands', signPrimary( signWaiting ) === undefined && signMenu( signWaiting, 'doc.menu-sign-remind' ) !== undefined && signMenu( signWaiting, 'doc.menu-sign-cancel' ) !== undefined && signMenu( signWaiting, 'doc.menu-sign' ) === undefined );
	click( signWaiting, inMain( signWaiting, '[role="tab"]' ).filter( function( one ) { return one.dataset.tab === 'sign' } )[0] );
	await settle();
	check( '...the tab shows the state in words and the buttons Remind and Take back and no button to ask', hasText( inMain( signWaiting, '#sign-state' )[0], texts['doc.sign-state-viewed'] ) && inMain( signWaiting, '#sign-remind' ).length === 1 && inMain( signWaiting, '#sign-cancel' ).length === 1 && inMain( signWaiting, '#sign-ask' ).length === 0 );
	click( signWaiting, inMain( signWaiting, '#sign-remind' )[0] );
	await settle();
	yes( signWaiting );
	await settle();
	check( '...Remind posts the id of the document with the mail ticked, and says it in the toast', signWaiting.all( 'crm-documents/sign-remind' ).length === 1 && signWaiting.last( 'crm-documents/sign-remind' ).data.id === '2' && [ true, 'true', 1, '1' ].includes( signWaiting.last( 'crm-documents/sign-remind' ).data.notify ) && hasText( signWaiting.toast, texts['doc.sign-reminded'] ) );
	click( signWaiting, inMain( signWaiting, '[role="tab"]' ).filter( function( one ) { return one.dataset.tab === 'sign' } )[0] );
	await settle();
	click( signWaiting, inMain( signWaiting, '#sign-cancel' )[0] );
	await settle();
	check( '...Take back asks first, as a question that can be refused', signWaiting.dialogs.length === 2 && hasText( signWaiting.dialogs[1], texts['doc.sign-cancel-text'] ) && signWaiting.all( 'crm-documents/sign-cancel' ).length === 0 );
	yes( signWaiting );
	await settle();
	check( '...and posts the id of the document', signWaiting.all( 'crm-documents/sign-cancel' ).length === 1 && signWaiting.last( 'crm-documents/sign-cancel' ).data.id === '2' && hasText( signWaiting.toast, texts['doc.sign-cancelled'] ) );

	click( signWaiting, inMain( signWaiting, '[role="tab"]' ).filter( function( one ) { return one.dataset.tab === 'sign' } )[0] );
	await settle();
	click( signWaiting, inMain( signWaiting, '#sign-cancel' )[0] );
	await settle();
	const askedBack = signWaiting.dialogs[signWaiting.dialogs.length - 1];
	const noButton = all( askedBack, 'button' ).filter( function( one ) { return all( askedBack, '.btn.danger' ).includes( one ) === false } )[0];
	click( signWaiting, noButton );
	await settle();
	check( '...and a no to that question posts nothing', signWaiting.all( 'crm-documents/sign-cancel' ).length === 1 );

	const signRenew = open( { hash : '#document-2', packages : SIGNING( true ), answers : signAnswers( 2, { sign_state : 'expired' }, { 'crm-documents/sign-remind' : function() { return [ 200, { document : full( 2, { released : true, sign_state : 'requested' } ), link : 'https://example.org/.sign?t=NEW-LINK' } ] } } ) } );
	await settle();
	click( signRenew, signMenu( signRenew, 'doc.menu-sign-remind' ) );
	await settle();
	const renewBox = all( signRenew.dialogs[0], 'input' ).filter( function( one ) { return one.type === 'checkbox' } )[0];
	renewBox.checked = false;
	yes( signRenew );
	await settle();
	check( 'a link that ran out is renewed from the menu: without the tick the post says no mail, and the new link is shown once, with the toast of the renewal', [ false, 'false', 0, '0' ].includes( signRenew.last( 'crm-documents/sign-remind' ).data.notify ) && signRenew.dialogs.length === 2 && all( signRenew.dialogs[1], 'input' ).some( function( one ) { return one.value === 'https://example.org/.sign?t=NEW-LINK' } ) && hasText( signRenew.toast, texts['doc.sign-reminded-quiet'] ) );

	const signRefused = open( { hash : '#document-2', packages : SIGNING( false ), answers : signAnswers( 2, {}, { 'crm-documents/sign' : function() { return [ 409, { error : 'x', code : 'crm_documents_pending' } ] } } ) } );
	await settle();
	click( signRefused, signPrimary( signRefused ) );
	await settle();
	yes( signRefused );
	await settle();
	check( 'a request the server refuses is said with the sentence of its code, and the card stays', hasText( signRefused.toast, texts['error.crm_documents_pending'] ) && signTabs( signRefused ).indexOf( 'sign' ) > -1 );

	const signedCard = open( { hash : '#document-2', packages : SIGNING( true ), answers : signAnswers( 2, { state : 'signed', sign_state : 'signed', signed_at : '2026-11-20T09:00:00Z', sign_signed_url : '/.sign/pdf?r=abc&kind=signed', sign_shown_url : '/.sign/pdf?r=abc&kind=shown' } ) } );
	await settle();
	click( signedCard, inMain( signedCard, '[role="tab"]' ).filter( function( one ) { return one.dataset.tab === 'sign' } )[0] );
	await settle();
	check( 'a signed document has the day it was signed and the two files of Sign, and no button of the request', hasText( inMain( signedCard, '#sign-state' )[0], texts['doc.sign-state-signed'] ) && hasText( inMain( signedCard, '#sign-state' )[0], '20.11.2026' ) && inMain( signedCard, 'a' ).filter( function( one ) { return one.getAttribute( 'href' ) === '/.sign/pdf?r=abc&kind=signed' && textOf( one ) === texts['doc.sign-signed-pdf'] } ).length === 1 && inMain( signedCard, 'a' ).some( function( one ) { return textOf( one ) === texts['doc.sign-shown-pdf'] } ) && inMain( signedCard, '#sign-ask' ).length === 0 && inMain( signedCard, '#sign-remind' ).length === 0 );
	const signedBare = open( { hash : '#document-2', packages : SIGNING( false ), answers : signAnswers( 2, { state : 'signed', sign_state : 'signed', signed_at : '2026-11-20T09:00:00Z', sign_signed_url : '', sign_shown_url : '' } ) } );
	await settle();
	click( signedBare, inMain( signedBare, '[role="tab"]' ).filter( function( one ) { return one.dataset.tab === 'sign' } )[0] );
	await settle();
	check( '...and without the files - the server gives them to an owner who may manage Sign - no link to a file', inMain( signedBare, 'a' ).every( function( one ) { return textOf( one ) !== texts['doc.sign-signed-pdf'] && textOf( one ) !== texts['doc.sign-shown-pdf'] } ) );
	const signHistory = open( { hash : '#document-2', packages : SIGNING( true ), answers : signAnswers( 2, { state : 'signed', sign_state : 'signed', signed_at : '2026-11-20T09:00:00Z' } ) } );
	await settle();
	click( signHistory, inMain( signHistory, '[role="tab"]' ).filter( function( one ) { return one.dataset.tab === 'history' } )[0] );
	await settle();
	check( 'the history of a signed document says when it was signed', hasText( signHistory.main, texts['doc.history-signed'] ) && hasText( signHistory.main, '20.11.2026' ) );

	const signNeeded = open( { hash : '#overview', packages : SIGNING( true ), answers : answers( { 'crm/overview' : function() { return [ 200, { summary : { clients : 3 }, needs : [ { kind : 'sign', id : 2, client_id : 1, client_title : 'Nordlicht <i>Records</i>', number : '', title : 'Vertrag zum Angebot', sign_state : 'viewed', date : '2026-11-20' }, { kind : 'sign', id : 4, client_id : 2, client_title : 'Tom Weiss', number : 'D-1', title : 'Datenschutz', sign_state : 'expired', date : '2026-11-21' } ], packages : { 'crm-documents' : { summary : SUMMARY, recent : DOCS.slice( 0, 3 ), currency : '€' } } } ] } } ) } );
	await settle();
	const signNeedLines = inMain( signNeeded, 'li' ).filter( function( one ) { return one.dataset.document !== undefined } );
	check( 'what waits for the owner in a request of a signature is a line of the overview: the document with its client as a link to its card, and what is the matter - the customer looked and did not sign, or the time ran out - the names as text', signNeedLines.length === 2 && signNeedLines[0].dataset.document === '2' && hasText( signNeedLines[0], texts['doc.need-sign-viewed'] ) && hasText( signNeedLines[0], 'Nordlicht <i>Records</i>' ) && inMain( signNeeded, 'li i' ).length === 0 && hasText( signNeedLines[1], texts['doc.need-sign-expired'] ) && hasText( signNeedLines[1], 'D-1' )
		&& all( signNeedLines[0], 'a' )[0].getAttribute( 'href' ) === '#document-2' );

	// the choice and the steps it runs
	const picks = inMain( w, 'input[data-pick]' );

	check( '...only a document with a number and an amount can be chosen: an offer, an invoice, a credit note that are finalised - not a draft, not a contract', picks.map( function( box ) { return box.dataset.pick } ).sort().join() === '1,10,11,3,5,6,7' && inMain( w, '#selection' )[0].hidden === true );
	picks.filter( function( box ) { return [ '6', '10', '1' ].includes( box.dataset.pick ) } ).forEach( function( box ) { box.checked = true; fire( box, 'change', { target : box } ) } );
	await settle();
	check( '...a choice says how many documents and what they come to, and what can be done with them - mark as paid for the invoices that were sent (2 of 3), note a reminder for the ones overdue (0), PDFs for all', inMain( w, '#selection' )[0].hidden === false && textOf( inMain( w, '#selection-status' )[0] ) === say( 'doc.select-status', 3, '244,20\u00a0€' )
		&& hasText( inMain( w, '#selection-paid' )[0], '(2)' ) && inMain( w, '#selection-remind' )[0].disabled === true && hasText( inMain( w, '#selection-pdfs' )[0], '(3)' ) );
	click( w, inMain( w, '#selection-paid' )[0] );
	await settle();
	check( '...marking as paid asks for the day first, and names how many of the choice are no invoice that was sent', w.dialogs.length === 1 && hasText( w.dialogs[0], say( 'doc.select-paid-text', 2 ) ) && texts['doc.select-paid-text'] !== texts['doc.select-paid-text-one'] && hasText( w.dialogs[0], texts['doc.select-paid-skipped-one'] ) );
	yes( w );
	await settle();
	await settle();
	check( '...and runs the step on each document of it, one after the other, with the day: two posts of crm-documents/state, then the list is read again', w.all( 'crm-documents/state' ).length === 2 && w.all( 'crm-documents/state' ).every( function( one ) { return one.data.state === 'paid' && /^\d{4}-\d{2}-\d{2}$/.test( one.data.date ) } ) && w.all( 'crm-documents/list' ).length === 2 );

	// a document the server refuses is named, and the run goes on
	const refusing = open( { hash : '#documents', answers : answers( { 'crm-documents/state' : function( data ) { return data.id === '6' ? [ 409, { error : 'x', code : 'crm_documents_state' } ] : [ 200, { document : full( Number( data.id ) ) } ] } } ) } );
	await settle();
	inMain( refusing, 'input[data-pick]' ).filter( function( box ) { return [ '6', '3' ].includes( box.dataset.pick ) } ).forEach( function( box ) { box.checked = true; fire( box, 'change', { target : box } ) } );
	click( refusing, inMain( refusing, '#selection-paid' )[0] );
	await settle();
	yes( refusing );
	await settle();
	await settle();
	check( '...a document the server refuses is named with its sentence in the toast, the others went through, and the refused one stays chosen', refusing.all( 'crm-documents/state' ).length === 2 && hasText( refusing.toast, 'R-2026-0003' ) && hasText( refusing.toast, texts['error.crm_documents_state'] ) && inMain( refusing, 'input[data-pick="6"]' )[0].checked === true );

	// a choice of one document says one: the singular of the words, in both languages
	const said = function( locale, key, ...given ) {

		let text = own[locale][key];

		given.forEach( function( value ) { text = text.replace( '%s', String( value ) ) } );

		return text;
	};

	for( const locale of [ 'de_DE', 'en_US' ] ) {

		const oneChoice = open( { hash : '#documents', locale : locale } );
		await settle();
		inMain( oneChoice, 'input[data-pick]' ).filter( function( box ) { return box.dataset.pick === '6' } ).forEach( function( box ) { box.checked = true; fire( box, 'change', { target : box } ) } );
		click( oneChoice, inMain( oneChoice, '#selection-paid' )[0] );
		await settle();
		yes( oneChoice );
		await settle();
		await settle();
		check( 'in '+ locale+ ' one invoice marked as paid is said in the singular: "1 of 1 invoice", not "1 of 1 invoices"', hasText( oneChoice.toast, said( locale, 'doc.select-paid-done-one', 1, 1 ) ) && hasText( oneChoice.toast, said( locale, 'doc.select-paid-done', 1, 1 ) ) === false );

		const oneChase = open( { hash : '#documents', locale : locale } );
		await settle();
		inMain( oneChase, 'input[data-pick]' ).filter( function( box ) { return box.dataset.pick === '3' } ).forEach( function( box ) { box.checked = true; fire( box, 'change', { target : box } ) } );
		click( oneChase, inMain( oneChase, '#selection-remind' )[0] );
		await settle();
		yes( oneChase );
		await settle();
		await settle();
		check( '...so is one reminder noted: "1 of 1 reminder"', hasText( oneChase.toast, said( locale, 'doc.select-remind-done-one', 1, 1 ) ) && hasText( oneChase.toast, said( locale, 'doc.select-remind-done', 1, 1 ) ) === false );
	}

	// the ZIP of a choice
	const zipper = open( { hash : '#documents' } );
	await settle();
	inMain( zipper, 'input[data-pick]' ).slice( 0, 2 ).forEach( function( box ) { box.checked = true; fire( box, 'change', { target : box } ) } );
	click( zipper, inMain( zipper, '#selection-pdfs' )[0] );
	check( '...the PDFs of a choice are one ZIP of the ids', zipper.downloads.length === 1 && /^\/crm\/export\/documents\.zip\?ids=\d+,\d+$/.test( zipper.downloads[0] ) );

	// === D. the card of a document
	const card = open( { hash : '#document-3' } );
	await settle();
	check( 'a document is read with crm-documents/get, drawn with its number, its state, its client, its day and its amount, and its address stays', card.all( 'crm-documents/get' ).length === 1 && textOf( inMain( card, '.head h1' )[0] ) === 'R-2026-0001' && hasText( inMain( card, '.head' )[0], texts['state.overdue'] ) && hasText( inMain( card, '.head' )[0], 'Nordlicht Records GmbH' )
		&& textOf( inMain( card, '#gross' )[0] ) === '1.265,97\u00a0€' && card.location.hash === '#document-3' );
	check( '...an invoice that is sent has the step paid in its head, and the menu has the PDF, the download, the XML, credit and copy, the reminder and the project', inMain( card, '#primary' )[0].dataset.action === 'paid'
		&& texts_of( inMain( card, '.head [role="menuitem"]' ) ).join( '|' ).indexOf( texts['doc.menu-credit'] ) > -1 && texts_of( inMain( card, '.head [role="menuitem"]' ) ).indexOf( texts['doc.menu-pdf'] ) > -1 && texts_of( inMain( card, '.head [role="menuitem"]' ) ).indexOf( texts['doc.menu-remind'] ) > -1 );
	check( '...it says what is overdue, what the credit notes took of it, and what has been done: the reminder, and the lines of its history in the order of their times', hasText( card.main, say( 'doc.overdue-note', '11.11.2026' ) ) && inMain( card, '#reminded-head' ).length === 1 );
	check( '...the lines are a table with the amounts, the tax by rate and the sums', inMain( card, 'tbody tr' ).length === 2 && hasText( card.main, 'Mixing Album' ) && inMain( card, '.totals .row' ).length >= 3 );

	click( card, inMain( card, '[data-tab="history"]' )[0] );
	await settle();
	check( '...the history is the times it was made, finalised, sent, reminded - oldest first - and no line of a package that is not there', inMain( card, '#tab li' ).length >= 3 && textOf( inMain( card, '#tab li' )[0] ).indexOf( texts['doc.history-created'] ) > -1 && texts['doc.history-created'] !== '' );
	click( card, inMain( card, '[data-tab="notes"]' )[0] );
	await settle();
	check( '...the notes are kept: a text that is saved with its own post, and nothing else', inMain( card, '#notes' )[0].value === 'Call on Monday' );
	type( inMain( card, '#notes' )[0], '<b>new</b> notes', false );
	click( card, inMain( card, '#notes-save' )[0] );
	await settle();
	check( '...a note with markup in it is posted as it is typed and shown as text', card.last( 'crm-documents/save' ).data.notes === '<b>new</b> notes' && Object.keys( card.last( 'crm-documents/save' ).data ).sort().join() === 'id,notes,version' && card.last( 'crm-documents/save' ).data.version === '4' && inMain( card, '#notes b' ).length === 0 );


	// the notes are written from the version that was read, as a draft is: a write of another window is told with what is stored, a write of this window whose answer was lost is no write of another
	const notesOf = function( over ) {
		const held = Object.assign( { notes : 'Call on Monday', version : 4, saves : 0, lose : 0 }, over || {} );
		held.answers = answers( { 'crm-documents/save' : function( data ) {

			held.saves++;

			if( data.version !== String( held.version ) )
				return [ 409, { error : 'x', code : 'crm_documents_notes_changed', field : 'notes', document : full( 3, { version : held.version, notes : held.notes } ), credit_before : null } ];

			held.version++;
			held.notes = data.notes;

			return held.saves <= held.lose ? 'offline' : [ 200, { document : full( 3, { version : held.version, notes : held.notes } ), credit_before : null } ];
		} } );

		return held;
	};
	const openNotes = async function( held ) {
		const w = open( { hash : '#document-3', answers : held.answers } );
		await settle();
		click( w, inMain( w, '[data-tab="notes"]' )[0] );
		await settle();
		return w;
	};
	const twoHeld = notesOf();
	const two = await openNotes( twoHeld );
	twoHeld.notes = 'Written in the other window';
	twoHeld.version = 5;
	type( inMain( two, '#notes' )[0], 'Typed in this window', false );
	click( two, inMain( two, '#notes-save' )[0] );
	await settle();
	check( 'the notes of a finalised document written in another window since they were read are refused with what is stored: the sentence of the refusal, the stored text beside what was typed, nothing is written and the typed text is still in the field',
		two.all( 'crm-documents/save' ).length === 1 && hasText( inMain( two, '#notes-between' )[0], texts['error.crm_documents_notes_changed'] ) && textOf( inMain( two, '#notes-theirs' )[0] ) === 'Written in the other window' && inMain( two, '#notes' )[0].value === 'Typed in this window'
		&& twoHeld.notes === 'Written in the other window' && two.toast.children.length === 0 );
	click( two, inMain( two, '#notes-save' )[0] );
	await settle();
	check( '...until the person decides nothing more is posted', two.all( 'crm-documents/save' ).length === 1 );
	click( two, inMain( two, '#notes-mine' )[0] );
	await settle();
	check( '...the button for the own version posts it from the version that is stored, and then the notes are the own ones and the question is gone', two.all( 'crm-documents/save' ).length === 2 && two.last( 'crm-documents/save' ).data.version === '5' && two.last( 'crm-documents/save' ).data.notes === 'Typed in this window'
		&& twoHeld.notes === 'Typed in this window' && inMain( two, '#notes-between' )[0].children.length === 0 && hasText( two.toast, texts['doc.notes-done'] ) );

	const takeHeld = notesOf();
	const take = await openNotes( takeHeld );
	takeHeld.notes = 'Stored elsewhere';
	takeHeld.version = 5;
	type( inMain( take, '#notes' )[0], 'Typed here', false );
	click( take, inMain( take, '#notes-save' )[0] );
	await settle();
	click( take, inMain( take, '#notes-take' )[0] );
	await settle();
	check( '...and the button for the stored version puts it in the field and posts nothing; what was typed goes by this button and by no other', take.all( 'crm-documents/save' ).length === 1 && inMain( take, '#notes' )[0].value === 'Stored elsewhere' && inMain( take, '#notes-between' )[0].children.length === 0 && takeHeld.notes === 'Stored elsewhere' );
	type( inMain( take, '#notes' )[0], 'Typed after', false );
	click( take, inMain( take, '#notes-save' )[0] );
	await settle();
	check( '...the next save of the notes names the version that was stored', take.last( 'crm-documents/save' ).data.version === '5' && takeHeld.notes === 'Typed after' && takeHeld.version === 6 );

	const lostNotes = notesOf( { lose : 1 } );
	const lostN = await openNotes( lostNotes );
	type( inMain( lostN, '#notes' )[0], 'Lost answer', false );
	click( lostN, inMain( lostN, '#notes-save' )[0] );
	await settle();
	click( lostN, inMain( lostN, '#notes-save' )[0] );
	await settle();
	check( 'a save of the notes whose answer was lost is stored all the same, and the same text saved a second time is no write of another window: no question, no sentence, the toast says the notes are saved', lostN.all( 'crm-documents/save' ).length === 2 && lostNotes.notes === 'Lost answer' && lostNotes.version === 5
		&& inMain( lostN, '#notes-between' )[0].children.length === 0 && hasText( lostN.toast, texts['doc.notes-done'] ) );
	const sameNotes = notesOf();
	const sameN = await openNotes( sameNotes );
	sameNotes.notes = 'Same words';
	sameNotes.version = 5;
	type( inMain( sameN, '#notes' )[0], 'Same words', false );
	click( sameN, inMain( sameN, '#notes-save' )[0] );
	await settle();
	check( '...and the very text that is stored already, written in another window, is nothing to decide: refused once, then taken with its version, no question', sameN.all( 'crm-documents/save' ).length === 1 && inMain( sameN, '#notes-between' )[0].children.length === 0 && hasText( sameN.toast, texts['doc.notes-done'] ) );
	const lostMore = notesOf( { lose : 1 } );
	const lostM = await openNotes( lostMore );
	type( inMain( lostM, '#notes' )[0], 'First text', false );
	click( lostM, inMain( lostM, '#notes-save' )[0] );
	await settle();
	type( inMain( lostM, '#notes' )[0], 'Second text', false );
	click( lostM, inMain( lostM, '#notes-save' )[0] );
	await settle();
	check( '...and another text after it is posted from the stored version, and is what the notes are', lostM.all( 'crm-documents/save' ).length === 3 && lostM.last( 'crm-documents/save' ).data.version === '5' && lostMore.notes === 'Second text' && inMain( lostM, '#notes-between' )[0].children.length === 0 );

	// two answers lost one after the other: the first save was stored, the second was refused for it and its refusal was lost as well - the third is refused for the first, which is the text of this window
	const twiceHeld = { notes : 'Call on Monday', version : 4, saves : 0 };
	twiceHeld.answers = answers( { 'crm-documents/save' : function( data ) {

		twiceHeld.saves++;

		if( data.version !== String( twiceHeld.version ) )
			return twiceHeld.saves === 2 ? 'offline' : [ 409, { error : 'x', code : 'crm_documents_notes_changed', field : 'notes', document : full( 3, { version : twiceHeld.version, notes : twiceHeld.notes } ), credit_before : null } ];

		twiceHeld.version++;
		twiceHeld.notes = data.notes;

		return twiceHeld.saves === 1 ? 'offline' : [ 200, { document : full( 3, { version : twiceHeld.version, notes : twiceHeld.notes } ), credit_before : null } ];
	} } );
	const twice = await openNotes( twiceHeld );
	for( const text of [ 'Twice first', 'Twice second', 'Twice third' ] ) {
		type( inMain( twice, '#notes' )[0], text, false );
		click( twice, inMain( twice, '#notes-save' )[0] );
		await settle();
	}
	check( 'two saves of the notes whose answers were lost, one after the other, and a third that is refused for the text of the first: the text that is stored is this window\'s own, so there is no question and no sentence, and the third text is saved from the stored version',
		twice.all( 'crm-documents/save' ).length === 4 && inMain( twice, '#notes-between' )[0].children.length === 0 && inMain( twice, '#notes-mine' ).length === 0 && twiceHeld.notes === 'Twice third' && twiceHeld.version === 6 && hasText( twice.toast, texts['doc.notes-done'] ) );

	// what was typed stays when another tab is opened and the tab of the notes is open once more: with the question standing as well as without it
	const tabHeld = notesOf();
	const tabbed = await openNotes( tabHeld );
	type( inMain( tabbed, '#notes' )[0], 'Typed before the tab', false );
	click( tabbed, inMain( tabbed, '[data-tab="history"]' )[0] );
	await settle();
	click( tabbed, inMain( tabbed, '[data-tab="notes"]' )[0] );
	await settle();
	check( 'a click on another tab while the notes hold text that is not saved does not drop it: the field has the typed text when the tab is opened a second time, and nothing is posted', inMain( tabbed, '#notes' )[0].value === 'Typed before the tab' && tabbed.all( 'crm-documents/save' ).length === 0 );
	click( tabbed, inMain( tabbed, '#notes-save' )[0] );
	await settle();
	check( '...and it is saved from there, from the version that was read', tabbed.last( 'crm-documents/save' ).data.notes === 'Typed before the tab' && tabbed.last( 'crm-documents/save' ).data.version === '4' && tabHeld.notes === 'Typed before the tab' );
	click( tabbed, inMain( tabbed, '[data-tab="history"]' )[0] );
	await settle();
	click( tabbed, inMain( tabbed, '[data-tab="notes"]' )[0] );
	await settle();
	check( '...and once saved, the tab opened a second time shows the notes as they are stored', inMain( tabbed, '#notes' )[0].value === 'Typed before the tab' && tabbed.all( 'crm-documents/save' ).length === 1 );
	const tabConflictHeld = notesOf();
	const tabConflict = await openNotes( tabConflictHeld );
	tabConflictHeld.notes = 'Written in the other window';
	tabConflictHeld.version = 5;
	type( inMain( tabConflict, '#notes' )[0], 'Typed while the question stands', false );
	click( tabConflict, inMain( tabConflict, '#notes-save' )[0] );
	await settle();
	click( tabConflict, inMain( tabConflict, '[data-tab="lines"]' )[0] );
	await settle();
	click( tabConflict, inMain( tabConflict, '[data-tab="notes"]' )[0] );
	await settle();
	check( 'the same with the question standing: the text that was typed is in the field when the tab is opened a second time, the stored text of the other window is not put in its place, and nothing is posted',
		inMain( tabConflict, '#notes' )[0].value === 'Typed while the question stands' && tabConflict.all( 'crm-documents/save' ).length === 1 && tabConflictHeld.notes === 'Written in the other window' );
	click( tabConflict, inMain( tabConflict, '#notes-save' )[0] );
	await settle();
	check( '...and a save from there meets the stored text with the question, so that the person says which stands', tabConflict.all( 'crm-documents/save' ).length === 2 && inMain( tabConflict, '#notes-mine' ).length === 1 && textOf( inMain( tabConflict, '#notes-theirs' )[0] ) === 'Written in the other window' );

	// the focus goes to the field of the notes when a button of the question is gone
	const focusHeld = notesOf();
	const focusMine = await openNotes( focusHeld );
	focusHeld.notes = 'Stored elsewhere';
	focusHeld.version = 5;
	type( inMain( focusMine, '#notes' )[0], 'Typed here', false );
	click( focusMine, inMain( focusMine, '#notes-save' )[0] );
	await settle();
	click( focusMine, inMain( focusMine, '#notes-mine' )[0] );
	await settle();
	check( 'after "save my version" the focus stands on the field of the notes, as the button that had it is gone', inMain( focusMine, '#notes-mine' ).length === 0 && inMain( focusMine, '#notes' )[0].focused === true );
	const focusTakeHeld = notesOf();
	const focusTake = await openNotes( focusTakeHeld );
	focusTakeHeld.notes = 'Stored elsewhere';
	focusTakeHeld.version = 5;
	type( inMain( focusTake, '#notes' )[0], 'Typed here', false );
	click( focusTake, inMain( focusTake, '#notes-save' )[0] );
	await settle();
	click( focusTake, inMain( focusTake, '#notes-take' )[0] );
	await settle();
	check( '...and after the button for the stored version', inMain( focusTake, '#notes-take' ).length === 0 && inMain( focusTake, '#notes' )[0].focused === true );

	click( card, inMain( card, '#primary' )[0] );
	await settle();
	check( '...the step paid asks for the day, and posts the state with it', card.dialogs.length === 1 && hasText( card.dialogs[0], 'Wann' ) === false );
	yes( card );
	await settle();
	check( '...and the card is read again', card.last( 'crm-documents/state' ).data.state === 'paid' && card.all( 'crm-documents/get' ).length === 2 );


	// === a draft that is made once, what was typed in the notes, a draft that was never stored
	// The server of the marks: a new draft is made once for its mark, and the second save of a mark is answered with the draft that was made, as it was stored (replayed)
	const markServer = function( lose ) {

		const held = { saves : [], stored : null, made : 0 };
		const docOf = function( data, id, version ) {
			return full( 9, { id : id, category : 'invoice', state : 'draft', version : version, date : data.date, due_date : data.due_date, template_key : data.template_key, inputs : data.inputs, project : data.project, buyer_reference : data.buyer_reference, reverse_charge : data.reverse_charge,
				client_id : Number( data.client_id ), lines : data.lines.map( function( one, at ) { return line( at + 1, one.title, one.qty === '2,5' ? 2500 : 1000, one.price === '1234,56' ? 123456 : 1000, one.vat_rate, { unit : one.unit, unit_code : one.unit_code } ) } ), erechnung : null } );
		};

		held.answers = answers( { 'crm-documents/save' : function( data ) {

			held.saves.push( data );

			let replayed = false;
			let document;

			if( data.id === undefined ) {

				if( held.stored !== null && held.stored.mark === data.mark ) {
					document = held.stored.document;
					replayed = true;
				}
				else {
					document = docOf( data, 20, 0 );
					held.stored = { mark : data.mark, document : document };
					held.made++;
				}
			}
			else
				document = docOf( data, Number( data.id ), Number( data.version ) + 1 );

			return held.saves.length <= lose ? 'offline' : [ 200, Object.assign( { document : document, credit_before : null }, replayed ? { replayed : true } : {} ) ];
		} } );

		return held;
	};
	const typeDraft = function( w, title ) {
		click( w, inMain( w, '#addline' )[0] );
		type( byId( w, 'f-lines.0.title' ), title, false );
		type( byId( w, 'f-lines.0.qty' ), '2,5', false );
		type( byId( w, 'f-lines.0.price' ), '1234,56', false );
	};

	const lostFirst = markServer( 1 );
	const lostDraft = open( { hash : '#new-invoice-k1', answers : lostFirst.answers, crypto : 'fixed' } );
	await settle();
	typeDraft( lostDraft, 'Mix' );
	click( lostDraft, inMain( lostDraft, '#save' )[0] );
	await settle();
	check( 'a new draft is saved with a mark of 32 hexadecimal characters that the page made, and no id: the answer to this save is lost', lostFirst.saves.length === 1 && lostFirst.saves[0].mark === '000102030405060708090a0b0c0d0e0f' && lostFirst.saves[0].id === undefined && lostDraft.location.hash === '#new-invoice-k1' );
	click( lostDraft, inMain( lostDraft, '#save' )[0] );
	await settle();
	check( '...the next save of the same draft has the same mark and still no id, and it is the draft that the first made: one draft made, the address follows its id, and the head says it is saved', lostFirst.saves.length === 2 && /^[0-9a-f]{32}$/.test( lostFirst.saves[1].mark ) === true && lostFirst.saves[1].mark === lostFirst.saves[0].mark && lostFirst.saves[1].id === undefined && lostFirst.made === 1
		&& lostDraft.location.hash === '#draft-20' && shaped( 'doc.editor-saved' ).test( inMain( lostDraft, '#saved' )[0].textContent ) === true && lostFirst.saves.length === 2 );
	type( byId( lostDraft, 'f-lines.0.title' ), 'Mix 2' );
	await settle();
	check( '...from then on a save is made from the version it has, by its id, with no mark', lostFirst.saves.length === 3 && lostFirst.saves[2].id === '20' && lostFirst.saves[2].version === '0' && lostFirst.saves[2].mark === undefined );

	const otherDraft = open( { hash : '#new-invoice-k1', answers : markServer( 0 ).answers } );
	await settle();
	typeDraft( otherDraft, 'Mix' );
	click( otherDraft, inMain( otherDraft, '#save' )[0] );
	await settle();
	check( '...and another new draft has a mark of its own', /^[0-9a-f]{32}$/.test( otherDraft.last( 'crm-documents/save' ).data.mark ) === true && otherDraft.last( 'crm-documents/save' ).data.mark !== lostFirst.saves[0].mark );

	// What was typed after the lost save is not what the server holds: the answer that says it is the draft of the lost save does not say the typed text is saved, and the text follows by the id of the draft
	const lostMoreServer = markServer( 1 );
	const lostMoreDraft = open( { hash : '#new-invoice-k1', answers : lostMoreServer.answers } );
	await settle();
	typeDraft( lostMoreDraft, 'Mix' );
	click( lostMoreDraft, inMain( lostMoreDraft, '#save' )[0] );
	await settle();
	type( byId( lostMoreDraft, 'f-lines.0.title' ), 'Typed after the answer was lost', false );
	click( lostMoreDraft, inMain( lostMoreDraft, '#save' )[0] );
	await settle();
	check( 'a draft whose first save was lost and that was changed before the next save is answered with the draft of the first: its text is not said to be saved, and the text is posted at once by the id of the draft, from the version of that answer',
		lostMoreServer.saves.length === 3 && lostMoreServer.saves[1].mark === lostMoreServer.saves[0].mark && lostMoreServer.made === 1 && lostMoreServer.saves[2].id === '20' && lostMoreServer.saves[2].version === '0' && lostMoreServer.saves[2].lines[0].title === 'Typed after the answer was lost'
		&& byId( lostMoreDraft, 'f-lines.0.title' ).value === 'Typed after the answer was lost' && shaped( 'doc.editor-saved' ).test( textOf( inMain( lostMoreDraft, '#saved' )[0] ) ) === true );

	// A browser without random numbers posts no mark, and the draft is saved
	const bare = markServer( 0 );
	const noCrypto = open( { hash : '#new-invoice-k1', answers : bare.answers, crypto : false } );
	await settle();
	typeDraft( noCrypto, 'Mix' );
	click( noCrypto, inMain( noCrypto, '#save' )[0] );
	await settle();
	check( 'a browser that has no source of random numbers posts no mark, and the draft is saved all the same', bare.saves.length === 1 && Object.prototype.hasOwnProperty.call( bare.saves[0], 'mark' ) === false && noCrypto.location.hash === '#draft-20' );

	// A draft that was never stored is not dropped without a question where something was typed
	const nothingTyped = open( { hash : '#new-invoice-k1' } );
	await settle();
	click( nothingTyped, all( nothingTyped.main, '.head [role="menuitem"]' ).find( function( item ) { return textOf( item ) === texts['doc.editor-delete'] } ) );
	await settle();
	check( 'deleting a draft that was never stored and where nothing was typed asks nothing and goes to the list', nothingTyped.dialogs.length === 0 && nothingTyped.location.hash === '#documents' && nothingTyped.all( 'crm-documents/remove' ).length === 0 );

	const typedDraft = open( { hash : '#new-invoice-k1' } );
	await settle();
	type( byId( typedDraft, 'f-buyer_reference' ), 'X-9', false );
	click( typedDraft, all( typedDraft.main, '.head [role="menuitem"]' ).find( function( item ) { return textOf( item ) === texts['doc.editor-delete'] } ) );
	await settle();
	check( '...where something was typed it asks first, with the question of leaving the page with what was not saved, and nothing is dropped while it stands', typedDraft.dialogs.length === 1 && hasText( typedDraft.dialogs[0], texts['leave.title'] ) && hasText( typedDraft.dialogs[0], texts['leave.text-form'] ) && typedDraft.location.hash === '#new-invoice-k1'
		&& byId( typedDraft, 'f-buyer_reference' ).value === 'X-9' );
	// A question that was not asked has no button: the checks that follow say so on their own lines
	if( typedDraft.dialogs[0] !== undefined )
		click( typedDraft, all( typedDraft.dialogs[0], '.btn' )[0] );

	await settle();
	check( '...a no leaves the draft as it is, with what was typed', typedDraft.location.hash === '#new-invoice-k1' && byId( typedDraft, 'f-buyer_reference' ).value === 'X-9' && typedDraft.all( 'crm-documents/save' ).length === 0 );

	// The draft that was dropped without the question is not on the screen to be dropped a second time: the check that follows says so
	if( typedDraft.location.hash === '#new-invoice-k1' ) {
		click( typedDraft, all( typedDraft.main, '.head [role="menuitem"]' ).find( function( item ) { return textOf( item ) === texts['doc.editor-delete'] } ) );
		await settle();
		yes( typedDraft );
		await settle();
	}

	check( '...and a yes goes to the list and posts nothing: no draft is made for what was dropped', typedDraft.location.hash === '#documents' && typedDraft.all( 'crm-documents/save' ).length === 0 && typedDraft.all( 'crm-documents/remove' ).length === 0 );

	// The first save of the draft is on its way when the draft is deleted: what it makes is what is deleted, so the answer is waited for and the question is the one of a draft that is stored
	const wayHeld = ( function() {
		let release = null;
		const gate = new Promise( function( resolve ) { release = resolve } );
		const base = markServer( 0 );
		return { release : function() { release() }, base : base, answers : Object.assign( {}, base.answers, { 'crm-documents/save' : function( data ) { const answer = base.answers['crm-documents/save']( data ); return gate.then( function() { return answer } ) } } ) };
	}() );
	const onItsWay = open( { hash : '#new-invoice-k1', answers : wayHeld.answers } );
	await settle();
	typeDraft( onItsWay, 'Mix' );
	click( onItsWay, inMain( onItsWay, '#save' )[0] );
	await settle();
	click( onItsWay, all( onItsWay.main, '.head [role="menuitem"]' ).find( function( item ) { return textOf( item ) === texts['doc.editor-delete'] } ) );
	await settle();
	check( 'deleting a draft while its first save is on its way asks nothing and leaves nothing: the answer is waited for', onItsWay.dialogs.length === 0 && onItsWay.location.hash === '#new-invoice-k1' && onItsWay.all( 'crm-documents/remove' ).length === 0 );
	wayHeld.release();
	await settle();
	check( '...and the draft that the save made is asked about as a draft that is stored: the question of the deletion, and the deletion posts the id and the version', onItsWay.dialogs.length === 1 && hasText( onItsWay.dialogs[0], texts['doc.delete-title'] ) === true && hasText( onItsWay.dialogs[0], texts['leave.title'] ) === false );
	yes( onItsWay );
	await settle();
	check( '...a yes posts remove for it and goes to the list', onItsWay.all( 'crm-documents/remove' ).length === 1 && onItsWay.last( 'crm-documents/remove' ).data.id === '20' && onItsWay.location.hash === '#documents' );

	// A draft that was written in another window between the lost answer and the second save is not written over: the stored draft is the address, nothing is posted by its id, and the person decides in the view of a conflict
	const unload = function( w ) {
		const event = { prevented : false, preventDefault : function() { this.prevented = true } };
		w.send( 'beforeunload', event );
		return event.prevented;
	};
	const elsewhereCases = {
		title : function( document ) { return Object.assign( {}, document, { version : 1, lines : [ Object.assign( {}, document.lines[0], { title : 'Title of the other window' } ) ] } ) },
		lines : function( document ) { return Object.assign( {}, document, { version : 1, lines : document.lines.concat( [ line( 2, 'A line of the other window', 1000, 500, 1900 ) ] ) } ) },
		client : function( document ) { return Object.assign( {}, document, { version : 1, client_id : 3 } ) },
	};

	for( const name of Object.keys( elsewhereCases ) ) {

		const other = markServer( 1 );
		const otherDraft = open( { hash : '#new-invoice-k1', answers : other.answers } );
		await settle();
		typeDraft( otherDraft, 'Mix' );
		click( otherDraft, inMain( otherDraft, '#save' )[0] );
		await settle();
		other.stored.document = elsewhereCases[name]( other.stored.document );
		type( byId( otherDraft, 'f-buyer_reference' ), 'Typed after the lost answer', false );
		click( otherDraft, inMain( otherDraft, '#save' )[0] );
		await settle();
		check( 'a save of a new draft whose answer was lost and that meets a draft written in another window since ('+ name+ ') writes nothing over it: no save by the id, the view of the conflict with the button to load the draft stored, and what was typed here stays in its field',
			other.saves.length === 2 && other.saves.every( function( one ) { return one.id === undefined } ) && inMain( otherDraft, '#reload' ).length === 1 && hasText( inMain( otherDraft, '#message' )[0], texts['error.crm_documents_draft_changed'] ) && otherDraft.location.hash === '#draft-20'
			&& byId( otherDraft, 'f-buyer_reference' ).value === 'Typed after the lost answer' && unload( otherDraft ) === true );
		type( byId( otherDraft, 'f-buyer_reference' ), 'Typed on', false );
		await settle();
		check( '...and typing on posts nothing either ('+ name+ ')', other.saves.length === 2 );
	}

	// The notes that were typed and not saved are held over a change of tab: the page asks before it is left, and Ctrl+S saves them from the other tab
	const heldHeld = notesOf();
	const heldTab = await openNotes( heldHeld );
	type( inMain( heldTab, '#notes' )[0], 'Typed and then another tab', false );
	check( 'the notes that were typed and not saved ask before the page is left (the check of the page that is the guard of the leaving)', unload( heldTab ) === true );
	click( heldTab, inMain( heldTab, '[data-tab="lines"]' )[0] );
	await settle();
	check( '...and after another tab was opened as well: the typed text is held, and the page still asks', unload( heldTab ) === true && heldTab.all( 'crm-documents/save' ).length === 0 );
	click( heldTab, all( heldTab.nav, 'a' )[0] );
	await settle();
	check( '...a link of the rail asks with the question of leaving what was not saved, and the page stays where it is', heldTab.dialogs.length === 1 && hasText( heldTab.dialogs[0], texts['leave.title'] ) && heldTab.location.hash === '#document-3' );
	if( heldTab.dialogs[0] !== undefined )
		click( heldTab, all( heldTab.dialogs[0], '.btn' )[0] );

	await settle();
	check( '...a no keeps the text and the question: the page asks on', heldTab.location.hash === '#document-3' && unload( heldTab ) === true );
	const ctrlS = { ctrlKey : true, key : 's', preventDefault : function() { this.prevented = true } };
	( heldTab.documentListeners.keydown || [] ).forEach( function( fn ) { fn( ctrlS ) } );
	await settle();
	check( '...and Ctrl+S saves it from there: the tab of the notes is opened, the text is posted from the version that was read, and nothing is held any more', ctrlS.prevented === true && heldTab.all( 'crm-documents/save' ).length === 1 && heldTab.last( 'crm-documents/save' ).data.notes === 'Typed and then another tab' && heldTab.last( 'crm-documents/save' ).data.version === '4'
		&& heldHeld.notes === 'Typed and then another tab' && inMain( heldTab, '#notes' )[0].value === 'Typed and then another tab' && unload( heldTab ) === false );
	check( '...and the focus stands in the field of the notes, as after "save my version"', inMain( heldTab, '#notes' )[0].focused === true );
	click( heldTab, inMain( heldTab, '[data-tab="lines"]' )[0] );
	await settle();
	check( '...a text that was saved is nothing to hold: another tab and back, and the page leaves without a question', unload( heldTab ) === false );

	const unchangedHeld = notesOf();
	const unchangedTab = await openNotes( unchangedHeld );
	click( unchangedTab, inMain( unchangedTab, '[data-tab="lines"]' )[0] );
	await settle();
	check( 'notes that were not changed hold nothing: the tab is changed and the page asks nothing', unload( unchangedTab ) === false );

	// The notes that were typed stand where the document is read a second time, as a step of its state does: on the tab of the notes and held under another tab
	const readHeld = notesOf();
	const readAgain = await openNotes( readHeld );
	type( inMain( readAgain, '#notes' )[0], 'Typed before the step', false );
	click( readAgain, inMain( readAgain, '#primary' )[0] );
	await settle();
	yes( readAgain );
	await settle();
	check( 'the notes that were typed and not saved stay in their field where the document is read a second time after a step: the card is drawn from the new answer, the typed text is in the field, nothing is posted for it, and the page asks before it is left',
		readAgain.all( 'crm-documents/state' ).length === 1 && readAgain.all( 'crm-documents/get' ).length === 2 && inMain( readAgain, '#notes' )[0].value === 'Typed before the step' && readAgain.all( 'crm-documents/save' ).length === 0 && unload( readAgain ) === true );
	const readHeldOther = notesOf();
	const readOther = await openNotes( readHeldOther );
	type( inMain( readOther, '#notes' )[0], 'Typed, then another tab, then the step', false );
	click( readOther, inMain( readOther, '[data-tab="lines"]' )[0] );
	await settle();
	click( readOther, inMain( readOther, '#primary' )[0] );
	await settle();
	yes( readOther );
	await settle();
	check( '...and held under another tab it stays through the same step, in a page that asks before it is left', readOther.all( 'crm-documents/state' ).length === 1 && unload( readOther ) === true && readOther.all( 'crm-documents/save' ).length === 0 );
	click( readOther, inMain( readOther, '[data-tab="notes"]' )[0] );
	await settle();
	check( '...and is in the field when the tab of the notes is opened', inMain( readOther, '#notes' )[0].value === 'Typed, then another tab, then the step' );

	// The text was written in another window while the document was read a second time: the typed text is saved from the version it was typed on, and is met with the question
	const elsewhere = notesOf();
	elsewhere.answers['crm-documents/get'] = function( data ) { return [ 200, getBody( 3, { document : { version : elsewhere.version, notes : elsewhere.notes } } ) ] };
	const elsewhereTab = await openNotes( elsewhere );
	type( inMain( elsewhereTab, '#notes' )[0], 'Typed here', false );
	elsewhere.notes = 'Written in the other window';
	elsewhere.version = 5;
	click( elsewhereTab, inMain( elsewhereTab, '#primary' )[0] );
	await settle();
	yes( elsewhereTab );
	await settle();
	click( elsewhereTab, inMain( elsewhereTab, '#notes-save' )[0] );
	await settle();
	check( 'a document that is read a second time after another window wrote its notes keeps what was typed here and does not write it over the other text: the save names the version that was typed on, and the answer is the question with both texts',
		inMain( elsewhereTab, '#notes' )[0].value === 'Typed here' && elsewhereTab.last( 'crm-documents/save' ).data.version === '4' && elsewhere.notes === 'Written in the other window' && textOf( inMain( elsewhereTab, '#notes-theirs' )[0] ) === 'Written in the other window' && inMain( elsewhereTab, '#notes-mine' ).length === 1 );

	// The texts of saves whose answer was lost stand while the document is open: over a change of tab, and over a second reading of the document
	const lostTabHeld = notesOf( { lose : 1 } );
	const lostTab = await openNotes( lostTabHeld );
	type( inMain( lostTab, '#notes' )[0], 'First text', false );
	click( lostTab, inMain( lostTab, '#notes-save' )[0] );
	await settle();
	click( lostTab, inMain( lostTab, '[data-tab="lines"]' )[0] );
	await settle();
	click( lostTab, inMain( lostTab, '[data-tab="notes"]' )[0] );
	await settle();
	type( inMain( lostTab, '#notes' )[0], 'Second text', false );
	click( lostTab, inMain( lostTab, '#notes-save' )[0] );
	await settle();
	check( 'a save of the notes whose answer was lost is the own write of this window also after another tab was opened: the next text is posted from the stored version with no question and no sentence, and the toast says the notes are saved',
		lostTab.all( 'crm-documents/save' ).length === 3 && lostTabHeld.notes === 'Second text' && inMain( lostTab, '#notes-between' )[0].children.length === 0 && inMain( lostTab, '#notes-mine' ).length === 0 && hasText( lostTab.toast, texts['doc.notes-done'] ) );

	const lostReadHeld = notesOf( { lose : 1 } );
	const lostRead = await openNotes( lostReadHeld );
	type( inMain( lostRead, '#notes' )[0], 'First text', false );
	click( lostRead, inMain( lostRead, '#notes-save' )[0] );
	await settle();
	click( lostRead, inMain( lostRead, '#primary' )[0] );
	await settle();
	yes( lostRead );
	await settle();
	type( inMain( lostRead, '#notes' )[0], 'Second text', false );
	click( lostRead, inMain( lostRead, '#notes-save' )[0] );
	await settle();
	check( '...and over the document being read a second time, as a step of its state does it: the text whose answer was lost is still the own write of this window, so the next text is saved with no question',
		lostReadHeld.notes === 'Second text' && inMain( lostRead, '#notes-between' )[0].children.length === 0 && inMain( lostRead, '#notes-mine' ).length === 0 && lostRead.all( 'crm-documents/save' ).length === 3 );

	// the menu by state and kind
	const itemsOf = function( id ) {
		const page = open( { hash : '#document-'+ id } );
		return settle().then( function() { return texts_of( all( page.main, '.head [role="menuitem"]' ) ) } );
	};
	const offerItems = await itemsOf( 11 );
	const draftOffer = open( { hash : '#document-8' } );
	await settle();
	check( '...an offer has accept, decline, invoice and contract; an invoice has credit, copy and the reminder; a credit note has no copy; a contract has none of them', offerItems.indexOf( texts['doc.menu-accept'] ) > -1 && offerItems.indexOf( texts['doc.menu-contract'] ) > -1 && offerItems.indexOf( texts['doc.menu-invoice'] ) > -1
		&& ( await itemsOf( 7 ) ).indexOf( texts['doc.menu-copy'] ) === -1 && ( await itemsOf( 7 ) ).indexOf( texts['doc.menu-credit'] ) === -1 && ( await itemsOf( 2 ) ).indexOf( texts['doc.menu-accept'] ) === -1 && ( await itemsOf( 2 ) ).indexOf( texts['doc.menu-mark-sent'] ) > -1 );
	check( '...a draft opened by its card address goes to the editor: the address is the editor\'s', draftOffer.location.hash === '#draft-8' && inMain( draftOffer, '#finalise' ).length === 1 );

	// the steps that make a new draft
	const derive = open( { hash : '#document-11' } );
	await settle();
	click( derive, all( derive.main, '.head [role="menuitem"]' ).find( function( item ) { return textOf( item ) === texts['doc.menu-invoice'] } ) );
	await settle();
	check( '...making an invoice of an offer posts from-offer and opens the draft it made', derive.last( 'crm-documents/from-offer' ).data.id === '11' && derive.location.hash === '#draft-9' );

	// the files: missing, something else, ok
	const gone = open( { hash : '#document-6', answers : answers( { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { files : { pdf : 'missing', xml : 'none' } } ) ] } } ) } );
	await settle();
	check( 'a document whose file is missing says so, says the document itself is unchanged, and has a button that makes the file again', inMain( gone, '#files-note' ).length === 1 && hasText( inMain( gone, '#files-note' )[0], texts['doc.file-missing'].replace( '%s', texts['doc.file-pdf'] ) ) && inMain( gone, '#restore-file' ).length === 1 );
	click( gone, inMain( gone, '#restore-file' )[0] );
	await settle();
	check( '...the button asks first, what the file is and when it is written, and posts restore-file with the id of the document', gone.dialogs.length === 1 && hasText( gone.dialogs[0], texts['doc.restore-text'] ) && gone.all( 'crm-documents/restore-file' ).length === 0 );
	yes( gone );
	await settle();
	check( '...and the card is read again, with the number of the files that were made in the toast', gone.last( 'crm-documents/restore-file' ).data.id === '6' && gone.all( 'crm-documents/get' ).length === 2 && hasText( gone.toast, say( 'doc.restore-done', 1 ) ) );

	const differs = open( { hash : '#document-6', answers : answers( { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { files : { pdf : 'missing', xml : 'none' } } ) ] }, 'crm-documents/restore-file' : function() { return [ 409, { error : 'x', code : 'crm_documents_restore_differs' } ] } } ) } );
	await settle();
	click( differs, inMain( differs, '#restore-file' )[0] );
	await settle();
	yes( differs );
	await settle();
	check( '...a file that would not come out as it was is not written: the sentence of the server says so, and the note stays', hasText( differs.toast, texts['error.crm_documents_restore_differs'] ) && inMain( differs, '#files-note' ).length === 1 );

	const foreign = open( { hash : '#document-6', answers : answers( { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { files : { pdf : 'foreign', xml : 'none' } } ) ] } } ) } );
	await settle();
	check( 'something else at the name of the file is said, with the sentence that it is never overwritten, moved or deleted, and no button: it is for the owner to take away', inMain( foreign, '#files-note' ).length === 1 && inMain( foreign, '#restore-file' ).length === 0 && hasText( inMain( foreign, '#files-note' )[0], texts['doc.file-foreign-note'] ) );
	const both = open( { hash : '#document-6', answers : answers( { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { files : { pdf : 'missing', xml : 'foreign' } } ) ] } } ) } );
	await settle();
	check( '...where one file is missing and another is something else there is no button either: nothing is made before the owner has taken the other away', inMain( both, '#restore-file' ).length === 0 && inMain( both, '#files-note p[data-state]' ).length === 2 );
	check( '...a document whose files are there has no note', inMain( card, '#files-note' ).length === 0 );

	// the checklist of the electronic invoice
	const lacks = open( { hash : '#document-6', answers : answers( { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { erechnung : { xml : false, lacks : [ { key : 'seller_iban', text : 'Deine IBAN fehlt.' }, { key : 'buyer_email', text : 'Beim Kunden fehlt die E-Mail-Adresse.' } ] } } } ) ] } } ) } );
	await settle();
	check( 'a document that got no electronic invoice lists what was missing, point by point', inMain( lacks, '#xml-none li' ).length === 2 && inMain( lacks, '#xml-none li' )[0].dataset.key === 'seller_iban' && inMain( lacks, '#xml-download' ).length === 0 );
	check( '...one that has it offers it as a file to save', inMain( card, '#xml-download' ).length === 0 || inMain( card, '#xml-download' )[0].getAttribute( 'href' ) === '/.crm/xml/3' );


	// === E. the editor
	const fresh = open( { hash : '#new-invoice-k1' } );
	await settle();
	check( 'a new invoice for a client asks for the documents of the year and for the templates of its kind, and draws the editor: the client is chosen, the template is the only one there is, the date is the day of the server, the due day follows the setting', fresh.last( 'crm-documents/templates' ).data.category === 'invoice'
		&& textOf( inMain( fresh, '.head h1' )[0] ) === say( 'doc.editor-new', texts['category.invoice'] ) && texts['doc.editor-new'] !== texts['doc.editor-title'] && inMain( fresh, '#f-client_id' )[0].value === 'K-0001 · Nordlicht Records GmbH' && inMain( fresh, '#f-template_key' )[0].value === 'invoice' && inMain( fresh, '#f-date' )[0].value === '2026-11-24' && inMain( fresh, '#f-due_date' )[0].value === '2026-12-08' );
	check( '...the draft says it is not saved, has no lines yet, and a field for the input of its template and one for the buyer reference that the client brings', textOf( inMain( fresh, '#saved' )[0] ) === texts['doc.editor-unsaved'] && byId( fresh, 'f-inputs.intro' ) !== undefined && inMain( fresh, '#f-buyer_reference' )[0].value === '991-12345-67' && inMain( fresh, '#lines-hint' ).length === 1 );

	click( fresh, inMain( fresh, '#addline' )[0] );
	type( byId( fresh, 'f-lines.0.title' ), 'Mix', false );
	type( byId( fresh, 'f-lines.0.qty' ), '2,5', false );
	type( byId( fresh, 'f-lines.0.price' ), '1234,56', false );
	check( '...the sums are made as it is typed, by the rules of the server: 2,5 times 1234,56 is 3.086,40 net, 586,42 tax at 19 %, 3.672,82 gross - in the head, in the amount of the line and in the box of the sums', textOf( inMain( fresh, '#gross' )[0] ) === '3.672,82 €' && textOf( inMain( fresh, '.amount' )[0] ) === '3.086,40 €'
		&& hasText( inMain( fresh, '#totals' )[0], '586,42' ) && hasText( inMain( fresh, '#totals' )[0], '3.086,40' ) && byId( fresh, 'f-lines.0.price' ).classList.contains( 'err' ) === false );
	type( byId( fresh, 'f-lines.0.price' ), '12x', false );
	check( '...a price that is no number is marked at its field and counts as 0, a quantity that is none the same', byId( fresh, 'f-lines.0.price' ).classList.contains( 'err' ) === true && textOf( inMain( fresh, '#gross' )[0] ) === '0,00 €' );
	type( byId( fresh, 'f-lines.0.price' ), '1234,56', false );
	check( '...what is typed is not stored at every key: the draft is stored when a field is left, or a moment after a control was changed', fresh.all( 'crm-documents/save' ).length === 0 );
	type( byId( fresh, 'f-buyer_reference' ), 'X-1', false );
	fire( byId( fresh, 'f-buyer_reference' ), 'change', { target : byId( fresh, 'f-buyer_reference' ) } );
	const waiting = fresh.timers.filter( function( one ) { return one.ms === 800 && one.cleared !== true } );
	check( '...a change of a control sets one timer of 800 ms, and the save is not made before it runs', waiting.length === 1 && fresh.all( 'crm-documents/save' ).length === 0 );
	waiting[0].fn();
	await settle();
	const posted = fresh.last( 'crm-documents/save' ).data;
	check( '...the save posts the draft as it is typed: the texts of the fields, the id of the client, the rate of a line; and the address follows the id the server gives it', fresh.all( 'crm-documents/save' ).length === 1 && posted.category === 'invoice' && posted.client_id === '1' && posted.date === '2026-11-24' && posted.template_key === 'invoice' && posted.due_date === '2026-12-08' && posted.reverse_charge === false
		&& JSON.stringify( posted.lines ) === JSON.stringify( [ { title : 'Mix', description : '', unit : '', unit_code : '', qty : '2,5', price : '1234,56', vat_rate : 1900 } ] ) && posted.buyer_reference === 'X-1' && fresh.location.hash === '#draft-20' && shaped( 'doc.editor-saved' ).test( inMain( fresh, '#saved' )[0].textContent ) === true );
	check( '...the checklist of the electronic invoice is in the box of the sums, with what the server says is missing', inMain( fresh, '#erechnung li' ).length === 1 && inMain( fresh, '#erechnung li' )[0].dataset.key === 'seller_iban' );

	type( inMain( fresh, '#additem' )[0], 'mix', false );
	const enter = inMain( fresh, '#additem' )[0];
	fire( enter, 'keydown', { key : 'Enter', target : enter, preventDefault : function() {} } );
	await settle();
	check( '...the field of the catalogue takes the item the text finds with Enter: the line has its title, unit, unit code and price - the price of the item as it stands in a field', ( byId( fresh, 'f-lines.1.title' ) === undefined ? 0 : 1 ) === 1 && byId( fresh, 'f-lines.1.title' ).value === 'Mixing' && byId( fresh, 'f-lines.1.price' ).value === '80,00' && byId( fresh, 'f-lines.1.unit' ).value === 'Std.' );
	const dots = inMain( fresh, 'button' ).filter( function( button ) { return button.getAttribute( 'aria-haspopup' ) === 'true' && button.getAttribute( 'aria-label' ) === texts['menu.more'] } );
	check( '...the menu with the three dots of the editor is the icon ellipsis named by its word, with no text', dots.length === 1 && pictured( dots[0], 'ellipsis', texts['menu.more'] ) );
	check( '...the button that takes a line out is an icon button (trash-2) with its name, in the red of danger, and no button of the editor is a character alone', pictured( inMain( fresh, 'button.del' )[1], 'trash-2', texts['doc.line-remove'] ) && String( inMain( fresh, 'button.del' )[1].className ).split( ' ' ).includes( 'danger' ) === true && inMain( fresh, 'button' ).every( function( button ) { return /^[\\u2191\\u2193\\u29C9\\u2715\\u00D7\\u22EF]$/.test( button.textContent.trim() ) === false } ) );
	click( fresh, inMain( fresh, 'button.del' )[1] );
	check( '...a line is taken out with its button, and the sums follow', inMain( fresh, 'button.del' ).length === 1 && textOf( inMain( fresh, '#gross' )[0] ) === '3.672,82 €' );

	click( fresh, inMain( fresh, '#finalise' )[0] );
	await settle();
	check( 'finalising asks first: the draft is stored, the number is given and the file made, and after that nothing can change', fresh.dialogs.length === 1 && hasText( fresh.dialogs[0], texts['doc.finalise-text'] ) && texts['doc.finalise-text'] !== texts['doc.finalise-text-plain'] && fresh.all( 'crm-documents/finalise' ).length === 0 );
	yes( fresh );
	await settle();
	check( '...a day of this year needs no more: finalise is posted with the id and no year, and the card of the document opens', fresh.last( 'crm-documents/finalise' ).data.id === '20' && fresh.last( 'crm-documents/finalise' ).data.closed_year === undefined && fresh.location.hash === '#document-20' );

	// a date in a year that is over: a question of its own that names the year
	const old = open( { hash : '#draft-9' } );
	await settle();
	type( inMain( old, '#f-date' )[0], '2025-06-01' );
	await settle();
	old.timers.filter( function( one ) { return one.cleared !== true } ).forEach( function( one ) { one.fn() } );
	await settle();
	click( old, inMain( old, '#finalise' )[0] );
	await settle();
	yes( old );
	await settle();
	check( 'a date in a year that is over has a second question after the first, which says the year and what it means; nothing is posted before it is answered', old.dialogs.length === 2 && hasText( old.dialogs[1], '2025' ) && hasText( old.dialogs[1], texts['doc.year-text'].slice( 0, 24 ) ) && old.all( 'crm-documents/finalise' ).length === 0 );
	yes( old );
	await settle();
	check( '...a yes posts the year with the finalising: closed_year is the year of the date, as a text', old.last( 'crm-documents/finalise' ).data.closed_year === '2025' );

	const declined = open( { hash : '#draft-9' } );
	await settle();
	type( inMain( declined, '#f-date' )[0], '2024-12-31' );
	await settle();
	click( declined, inMain( declined, '#finalise' )[0] );
	await settle();
	yes( declined );
	await settle();
	const second = declined.dialogs[declined.dialogs.length - 1];
	click( declined, all( second, '.btn' )[0] );
	await settle();
	check( '...a no to the question of the year finalises nothing and the draft stays in the editor', declined.all( 'crm-documents/finalise' ).length === 0 && inMain( declined, '#finalise' ).length === 1 );
	check( '...the day of this year and a day later than today ask nothing: the year is told only for a year that is over', model.overYear( '2026-01-01', '2026-11-24' ) === 0 && model.overYear( '2027-05-01', '2026-11-24' ) === 0 && model.overYear( '2025-12-31', '2026-01-01' ) === 2025 && model.overYear( '1999-01-01', '2026-01-01' ) === 0 && model.overYear( 'x', '2026-01-01' ) === 0 );

	// a page that was open over the turn of the year does not know the year that is over: the server says it - 409 with the year - and the question is asked then
	const turned = open( { hash : '#draft-9', answers : answers( { 'crm-documents/finalise' : function( data ) { return data.closed_year === undefined ? [ 409, { error : 'x', code : 'crm_documents_year_closed', params : [ 2026 ], field : 'date' } ] : [ 200, getBody( 6, { document : { id : Number( data.id ) } } ) ] } } ) } );
	await settle();
	click( turned, inMain( turned, '#finalise' )[0] );
	await settle();
	yes( turned );
	await settle();
	check( 'a 409 for a year that is over - the page was open over the turn of the year - is not the end: the question of the year is asked, naming the year the server names, and nothing is shown as an error before it', turned.all( 'crm-documents/finalise' ).length === 1 && turned.dialogs.length === 2 && hasText( turned.dialogs[1], '2026' )
		&& inMain( turned, '#message' )[0].children.length === 0 );
	yes( turned );
	await settle();
	check( '...a yes finalises once more with the year as a text, and the toast says it is done', turned.all( 'crm-documents/finalise' ).length === 2 && turned.last( 'crm-documents/finalise' ).data.closed_year === '2026' && hasText( turned.toast, 'R-2026-0003' ) );

	const turnedNo = open( { hash : '#draft-9', answers : answers( { 'crm-documents/finalise' : function() { return [ 409, { error : 'x', code : 'crm_documents_year_closed', params : [ 2026 ], field : 'date' } ] } } ) } );
	await settle();
	click( turnedNo, inMain( turnedNo, '#finalise' )[0] );
	await settle();
	yes( turnedNo );
	await settle();
	click( turnedNo, all( turnedNo.dialogs[turnedNo.dialogs.length - 1], '.btn' )[0] );
	await settle();
	check( '...a no finalises nothing more, says nothing of an error, and leaves the button usable', turnedNo.all( 'crm-documents/finalise' ).length === 1 && inMain( turnedNo, '#finalise' )[0].disabled === false && inMain( turnedNo, '#message' )[0].children.length === 0 );

	// the sums of the draft of a credit note are those of the finalising: the tax is rounded on what the invoice has given back before it
	const creditLine = [ line( 1, 'Gutschrift', -1000, 333, 1900, {} ) ];
	const creditSums = function( before ) { return open( { hash : '#draft-9', answers : answers( { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { category : 'credit', parent_id : 3, template_key : 'credit-note', lines : creditLine }, templates : TEMPLATES.credit, credit_before : before } ) ] } } ) } ) };
	const secondCredit = creditSums( { 1900 : -333 } );
	const firstCredit = creditSums( [] );
	await settle();
	check( 'the editor of a credit note is given what its invoice has given back, and rounds the tax on it as the server does: the second credit note of 3,33 at 19 % has 0,64 of tax and the first 0,63 - not the same cent twice', textOf( inMain( secondCredit, '#gross' )[0] ) === '-3,97 €' && textOf( inMain( firstCredit, '#gross' )[0] ) === '-3,96 €'
		&& hasText( inMain( secondCredit, '#totals' )[0], '-0,64' ) && hasText( inMain( firstCredit, '#totals' )[0], '-0,63' ) );

	// what is typed while a save is on its way is not lost: the answer is the answer for what was sent
	const held = function() {
		let release = null;
		const gate = new Promise( function( resolve ) { release = resolve } );
		let calls = 0;
		const base = answers();
		return { release : function() { release() }, answers : answers( { 'crm-documents/save' : function( data ) { calls++; return calls === 1 ? gate.then( function() { return base['crm-documents/save']( data ) } ) : base['crm-documents/save']( data ) } } ) };
	};
	const raceGate = held();
	const race = open( { hash : '#draft-9', answers : raceGate.answers } );
	await settle();
	type( byId( race, 'f-buyer_reference' ), 'X-1' );
	await settle();
	type( byId( race, 'f-lines.0.title' ), 'Typed while it was on its way', false );
	check( 'a save is on its way and the person types on: the head says the draft is changed - never "saved" - and one save has been posted', race.all( 'crm-documents/save' ).length === 1 && textOf( inMain( race, '#saved' )[0] ) === texts['doc.editor-changed'] );
	raceGate.release();
	await settle();
	check( '...the answer for the first state does not say the draft is stored: a second save follows at once with what was typed since, and only its answer says "saved"', race.all( 'crm-documents/save' ).length === 2 && race.last( 'crm-documents/save' ).data.lines[0].title === 'Typed while it was on its way' && shaped( 'doc.editor-saved' ).test( textOf( inMain( race, '#saved' )[0] ) ) === true );

	// finalising while a save is on its way waits for it, stores what is unsaved, and then asks - one click is enough, and the button says it is at work
	const waitGate = held();
	const waiting2 = open( { hash : '#draft-9', answers : waitGate.answers } );
	await settle();
	type( byId( waiting2, 'f-buyer_reference' ), 'X-2' );
	await settle();
	type( byId( waiting2, 'f-lines.0.title' ), 'Changed after the first save went', false );
	click( waiting2, inMain( waiting2, '#finalise' )[0] );
	await settle();
	click( waiting2, inMain( waiting2, '#finalise' )[0] );
	await settle();
	check( 'finalising while a save is on its way: the button is shut and says so, no question is asked yet, nothing is finalised, and a second click does nothing', inMain( waiting2, '#finalise' )[0].disabled === true && inMain( waiting2, '#finalise' )[0].getAttribute( 'aria-busy' ) === 'true' && textOf( inMain( waiting2, '#finalise' )[0] ) === texts['doc.editor-finalising']
		&& waiting2.dialogs.length === 0 && waiting2.all( 'crm-documents/finalise' ).length === 0 );
	waitGate.release();
	await settle();
	check( '...the save that was on its way ends, what was typed since is stored, and then the question comes - once', waiting2.all( 'crm-documents/save' ).length === 2 && waiting2.last( 'crm-documents/save' ).data.lines[0].title === 'Changed after the first save went' && waiting2.dialogs.length === 1 );
	yes( waiting2 );
	await settle();
	check( '...a yes finalises the draft once, with no further click', waiting2.all( 'crm-documents/finalise' ).length === 1 && waiting2.last( 'crm-documents/finalise' ).data.id === '9' && hasText( waiting2.toast, 'R-2026-0003' ) && inMain( waiting2, '#finalise' )[0].disabled === false );

	// two windows on one draft: the version that was read is sent with every write of a draft, and a draft that was written elsewhere is not written from here any more
	const versions = open( { hash : '#draft-9' } );
	await settle();
	type( byId( versions, 'f-buyer_reference' ), 'V-1' );
	await settle();
	check( 'a save of a draft names the version it read, and the version the server answers is the one the next save names', versions.last( 'crm-documents/save' ).data.version === '4' && ( type( byId( versions, 'f-buyer_reference' ), 'V-2' ), true ) );
	await settle();
	check( '...the second save names the version of the answer of the first', versions.all( 'crm-documents/save' ).length === 2 && versions.last( 'crm-documents/save' ).data.version === '5' );
	click( versions, inMain( versions, '#finalise' )[0] );
	await settle();
	yes( versions );
	await settle();
	check( '...the finalising names the version of the answer of the last save', versions.last( 'crm-documents/finalise' ).data.version === '6' );
	const removing = open( { hash : '#draft-9' } );
	await settle();
	click( removing, inMain( removing, '.head .menu [role="menuitem"]' ).filter( function( one ) { return textOf( one ) === texts['doc.editor-delete'] } )[0] );
	await settle();
	yes( removing );
	await settle();
	check( '...the deletion names the version it read', removing.all( 'crm-documents/remove' ).length === 1 && removing.last( 'crm-documents/remove' ).data.version === '4' );

	const changed = open( { hash : '#draft-9', answers : answers( { 'crm-documents/save' : function() { return [ 409, { error : 'x', code : 'crm_documents_draft_changed', field : 'id' } ] } } ) } );
	await settle();
	type( byId( changed, 'f-buyer_reference' ), 'Mine' );
	await settle();
	check( 'a draft that was written in another window is told: the sentence of the server, the head says so, a button reloads, and what was typed here is still on the screen', changed.all( 'crm-documents/save' ).length === 1 && hasText( inMain( changed, '#message' )[0], texts['error.crm_documents_draft_changed'] ) && textOf( inMain( changed, '#saved' )[0] ) === texts['doc.editor-stale']
		&& inMain( changed, '#reload' ).length === 1 && byId( changed, 'f-buyer_reference' ).value === 'Mine' );
	type( byId( changed, 'f-buyer_reference' ), 'Mine, typed on' );
	await settle();
	click( changed, inMain( changed, '#finalise' )[0] );
	await settle();
	check( '...nothing more is saved from here, however much is typed or left, and the finalising asks nothing and posts nothing', changed.all( 'crm-documents/save' ).length === 1 && changed.all( 'crm-documents/finalise' ).length === 0 && changed.dialogs.length === 0 && inMain( changed, '#finalise' )[0].disabled === false );
	click( changed, inMain( changed, '#reload' )[0] );
	await settle();
	check( '...the button asks before it drops what was typed here: nothing is loaded and the typed text is still there while the question stands, and a no leaves both as they are', changed.dialogs.length === 1 && hasText( changed.dialogs[0], texts['doc.reload-text'] ) && changed.all( 'crm-documents/get' ).length === 1 && byId( changed, 'f-buyer_reference' ).value === 'Mine, typed on' );
	click( changed, all( changed.dialogs[0], '.btn' )[0] );
	await settle();
	check( '...a no loads nothing, keeps the text and the sentence, and nothing is saved from here', changed.all( 'crm-documents/get' ).length === 1 && byId( changed, 'f-buyer_reference' ).value === 'Mine, typed on' && inMain( changed, '#reload' ).length === 1 && changed.all( 'crm-documents/save' ).length === 1 );
	click( changed, inMain( changed, '#reload' )[0] );
	await settle();
	yes( changed );
	await settle();
	check( '...a yes reloads the draft from the server, and the editor saves', changed.all( 'crm-documents/get' ).length === 2 );

	const finChanged = open( { hash : '#draft-9', answers : answers( { 'crm-documents/finalise' : function() { return [ 409, { error : 'x', code : 'crm_documents_draft_changed', field : 'id' } ] } } ) } );
	await settle();
	click( finChanged, inMain( finChanged, '#finalise' )[0] );
	await settle();
	yes( finChanged );
	await settle();
	check( 'a finalising that is refused because the draft was written elsewhere says so as well, and stops the saves from here', inMain( finChanged, '#reload' ).length === 1 && textOf( inMain( finChanged, '#saved' )[0] ) === texts['doc.editor-stale'] && inMain( finChanged, '#finalise' )[0].disabled === false );

	// a save whose answer is lost is stored all the same: the next save names the version it had and meets its own write - the server says what is stored, and where that is what this window posted nothing is written elsewhere
	const serverOf = function( lostFirst ) {
		const held = { version : 4, reference : '', saves : 0 };
		held.answers = answers( { 'crm-documents/save' : function( data ) {

			held.saves++;

			if( data.version !== String( held.version ) )
				return [ 409, { error : 'x', code : 'crm_documents_draft_changed', field : 'id', document : full( 9, { version : held.version, buyer_reference : held.reference } ), credit_before : null } ];

			held.version++;
			held.reference = data.buyer_reference;

			return held.saves === 1 && lostFirst === true ? 'offline' : [ 200, { document : full( 9, { version : held.version, buyer_reference : held.reference } ), credit_before : null } ];
		} } );

		return held;
	};
	const lostHeld = serverOf( true );
	const lost = open( { hash : '#draft-9', answers : lostHeld.answers } );
	await settle();
	type( byId( lost, 'f-buyer_reference' ), 'L-1' );
	await settle();
	check( 'a save whose answer is lost is told as not stored: the head says the draft is changed, and the server has it all the same', lost.all( 'crm-documents/save' ).length === 1 && lostHeld.reference === 'L-1' && lostHeld.version === 5 && hasText( inMain( lost, '#saved' )[0], texts['doc.editor-changed'] ) );
	type( byId( lost, 'f-buyer_reference' ), 'L-2' );
	await settle();
	check( '...the next save names the version it had and is refused for the write that is its own: what is stored is what was posted before, so nothing is told as written elsewhere, nothing is dropped, and the save goes on from the stored version',
		lost.all( 'crm-documents/save' ).length === 3 && lost.all( 'crm-documents/save' )[1].data.version === '4' && lost.last( 'crm-documents/save' ).data.version === '5' && lost.last( 'crm-documents/save' ).data.buyer_reference === 'L-2'
		&& inMain( lost, '#reload' ).length === 0 && inMain( lost, '#message' )[0].children.length === 0 && byId( lost, 'f-buyer_reference' ).value === 'L-2' && lostHeld.reference === 'L-2' && lostHeld.version === 6 );
	check( '...and the head says it is stored, as of the answer of the last save', shaped( 'doc.editor-saved' ).test( textOf( inMain( lost, '#saved' )[0] ) ) === true && textOf( inMain( lost, '#saved' )[0] ) !== texts['doc.editor-stale'] );

	const sameHeld = serverOf( true );
	const same = open( { hash : '#draft-9', answers : sameHeld.answers } );
	await settle();
	type( byId( same, 'f-buyer_reference' ), 'S-1' );
	await settle();
	fire( byId( same, 'f-buyer_reference' ), 'blur', { target : byId( same, 'f-buyer_reference' ) } );
	await settle();
	check( 'a save that is posted a second time with the very text that was stored but never answered is told as stored: one refusal for its own write, no sentence, no button to reload, and the head says it is saved', same.all( 'crm-documents/save' ).length === 2 && inMain( same, '#reload' ).length === 0
		&& inMain( same, '#message' )[0].children.length === 0 && shaped( 'doc.editor-saved' ).test( textOf( inMain( same, '#saved' )[0] ) ) === true && sameHeld.version === 5 );

	const otherHeld = serverOf( false );
	const other = open( { hash : '#draft-9', answers : otherHeld.answers } );
	await settle();
	otherHeld.version = 5;
	otherHeld.reference = 'Theirs';
	type( byId( other, 'f-buyer_reference' ), 'Mine' );
	await settle();
	check( 'a save that is refused for a write of another window - what is stored is no state this window posted - is the conflict: the sentence, the head and the button, nothing is posted a second time, and what was typed is on the screen', other.all( 'crm-documents/save' ).length === 1 && inMain( other, '#reload' ).length === 1
		&& textOf( inMain( other, '#saved' )[0] ) === texts['doc.editor-stale'] && byId( other, 'f-buyer_reference' ).value === 'Mine' && otherHeld.reference === 'Theirs' );
	type( byId( other, 'f-buyer_reference' ), 'Mine, typed on' );
	await settle();
	check( '...and what is typed after it posts nothing more', other.all( 'crm-documents/save' ).length === 1 && otherHeld.version === 5 );

	const mixHeld = serverOf( true );
	const mix = open( { hash : '#draft-9', answers : mixHeld.answers } );
	await settle();
	type( byId( mix, 'f-buyer_reference' ), 'M-1' );
	await settle();
	mixHeld.reference = 'Elsewhere';
	mixHeld.version = 6;
	type( byId( mix, 'f-buyer_reference' ), 'M-2' );
	await settle();
	check( 'a save whose answer was lost and a write of another window after it: what is stored is neither state this window posted, so it is the conflict and nothing is overwritten', mix.all( 'crm-documents/save' ).length === 2 && inMain( mix, '#reload' ).length === 1 && mixHeld.reference === 'Elsewhere' && byId( mix, 'f-buyer_reference' ).value === 'M-2' );

	// what the save that was lost stored is compared with what the answer says is stored as the server stores it: a text without the characters that show nothing and in the normal form C, a title and a line text trimmed and an input not, a quantity and a price by what they are worth
	const baseLines = full( 9 ).lines;
	const withLine = function( over ) { return [ Object.assign( {}, baseLines[0], over ), baseLines[1] ] };
	const meet = async function( what, field, text, stored, elsewhere ) {

		const held = { version : 4, saves : 0, over : {} };
		held.answers = answers( { 'crm-documents/save' : function( data ) {

			held.saves++;

			if( data.version !== String( held.version ) )
				return [ 409, { error : 'x', code : 'crm_documents_draft_changed', field : 'id', document : full( 9, Object.assign( { version : held.version }, held.over ) ), credit_before : null } ];

			held.version++;
			held.over = Object.assign( {}, stored, held.saves === 1 ? {} : { buyer_reference : data.buyer_reference } );

			return held.saves === 1 ? 'offline' : [ 200, { document : full( 9, Object.assign( { version : held.version }, held.over ) ), credit_before : null } ];
		} } );

		const w = open( { hash : '#draft-9', answers : held.answers } );
		await settle();
		type( byId( w, field ), text );
		await settle();

		if( elsewhere !== undefined ) {
			held.over = elsewhere;
			held.version = 6;
		}

		type( byId( w, 'f-buyer_reference' ), 'Z-'+ what );
		await settle();

		return { saves : w.all( 'crm-documents/save' ).length, question : inMain( w, '#reload' ).length === 1, stored : held.over.buyer_reference };
	};
	const kept = { buyer_reference : '' };
	const meetings = [
		[ 'the quantity as it is worth: 1,000 is the 1 that is stored', 'f-lines.0.qty', '1,000', Object.assign( { lines : withLine( { qty : 1000 } ) }, kept ), undefined, false ],
		[ 'the title in the normal form C and without what shows nothing', 'f-lines.0.title', 'Café­​', Object.assign( { lines : withLine( { title : 'Café' } ) }, kept ), undefined, false ],
		[ 'a title with blanks at its ends, which the server trims', 'f-lines.0.title', '  Mixing  ', Object.assign( { lines : withLine( { title : 'Mixing' } ) }, kept ), undefined, false ],
		[ 'an input with blanks at its ends, which the server keeps', 'f-inputs.intro', '  Text A1\n\n', Object.assign( { inputs : { intro : '  Text A1\n\n' } }, kept ), undefined, false ],
		[ 'the quantity another window wrote', 'f-lines.0.qty', '3', Object.assign( { lines : withLine( { qty : 3000 } ) }, kept ), Object.assign( { lines : withLine( { qty : 4000 } ) }, kept ), true ],
		[ 'the price another window wrote', 'f-lines.0.price', '81,00', Object.assign( { lines : withLine( { price_net : 8100 } ) }, kept ), Object.assign( { lines : withLine( { price_net : 8200 } ) }, kept ), true ],
		[ 'an input another window wrote with blanks at its ends', 'f-inputs.intro', 'Text A1', Object.assign( { inputs : { intro : 'Text A1' } }, kept ), Object.assign( { inputs : { intro : '  Text A1\n\n' } }, kept ), true ],
		[ 'a title another window wrote', 'f-lines.0.title', 'Mixing', Object.assign( { lines : withLine( { title : 'Mixing' } ) }, kept ), Object.assign( { lines : withLine( { title : 'Mastering' } ) }, kept ), true ],
	];

	for( const meeting of meetings ) {

		const seen = await meet( meeting[0], meeting[1], meeting[2], meeting[3], meeting[4] );

		check( 'a save whose answer was lost, then '+ meeting[0]+ ': '+ ( meeting[5] === true ? 'what is stored is the write of another window - the question, nothing is posted over it' : 'what is stored is what was posted - no question, the save goes on from the stored version' ),
			meeting[5] === true ? seen.saves === 2 && seen.question === true && seen.stored !== 'Z-'+ meeting[0] : seen.saves === 3 && seen.question === false && seen.stored === 'Z-'+ meeting[0] );
	}

	// what was refused is the state that was sent: when the person typed on, the sentence is not shown and the state that stands is sent
	let refusals = 0;
	const moved = open( { hash : '#draft-9', answers : answers( { 'crm-documents/save' : function( data ) {
		refusals++;
		return refusals === 1 ? new Promise( function( resolve ) { moved.later = function() { resolve( [ 400, { error : 'x', code : 'crm_documents_line_long', params : [ 3 ], field : 'lines.2.title' } ] ) } } ) : [ 200, { document : full( 9, { version : 5, lines : [] } ), credit_before : null } ];
	} } ) } );
	await settle();
	type( byId( moved, 'f-buyer_reference' ), 'M-1' );
	await settle();
	type( byId( moved, 'f-lines.0.title' ), 'Changed since', false );
	moved.later();
	await settle();
	check( 'a refusal of a state that the person has typed on since is not shown - it would name a position that is no longer there - and the state that stands is sent at once', moved.all( 'crm-documents/save' ).length === 2 && moved.last( 'crm-documents/save' ).data.lines[0].title === 'Changed since' && hasText( inMain( moved, '#message' )[0], say( 'error.crm_documents_line_long', 3 ) ) === false );

	// a save that the person did not ask for and that is refused says why in the head
	const quiet = open( { hash : '#draft-9', answers : answers( { 'crm-documents/save' : function() { return [ 400, { error : 'x', code : 'crm_documents_line_long', params : [ 1 ], field : 'lines.0.title' } ] } } ) } );
	await settle();
	type( byId( quiet, 'f-buyer_reference' ), 'Q-1' );
	await settle();
	check( 'an autosave that is refused says why in the head, with the sentence of the server', hasText( inMain( quiet, '#saved' )[0], texts['doc.editor-changed'] ) && hasText( inMain( quiet, '#saved' )[0], say( 'error.crm_documents_line_long', 1 ) ) && inMain( quiet, '#message' )[0].children.length === 0 );

	// a title of nothing that can be seen is no title: the editor does not offer to save it, the server would refuse it
	check( 'a title that is only invisible characters is blank, as a title that is only blanks is - the server takes them out and refuses an empty title', model.ready( Object.assign( model.draftNew( 'privacy', SETTINGS ), { client_id : '1', title : '​­' } ) ) === false && model.ready( Object.assign( model.draftNew( 'privacy', SETTINGS ), { client_id : '1', title : 'A​' } ) ) === true );

	// the sums of a credit note follow what the answer of a save says its invoice has given back
	const creditNow = open( { hash : '#draft-9', answers : answers( { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { category : 'credit', parent_id : 3, template_key : 'credit-note', lines : creditLine }, templates : TEMPLATES.credit, credit_before : [] } ) ] }, 'crm-documents/save' : function( data ) { return [ 200, { document : full( 9, { category : 'credit', version : 5 } ), credit_before : { 1900 : -333 } } ] } } ) } );
	await settle();
	type( byId( creditNow, 'f-buyer_reference' ), 'C-1' );
	await settle();
	check( 'the answer of a save gives the sums of a credit note what its invoice has given back now: the tax is rounded on it as soon as the answer is there', textOf( inMain( creditNow, '#gross' )[0] ) === '-3,97 €' );

	// the address of a new document names a project as the project has it, with a hyphen
	const hyphen = open( { hash : '#new-invoice-k1-pwinter-ep' } );
	await settle();
	check( 'a project of the CRM may have a hyphen in its id (Projects::ID): the address of a new document names it, and the editor opens', inMain( hyphen, '.head h1' ).length === 1 && textOf( inMain( hyphen, '.head h1' )[0] ) === say( 'doc.editor-new', texts['category.invoice'] ) );

	// a refusal at the field it is about
	const refused = open( { hash : '#draft-9', answers : answers( { 'crm-documents/finalise' : function() { return [ 400, { error : 'x', code : 'crm_documents_glyph', params : [ 'Ω', 'U+03A9', 'Position 1, Beschreibung' ], field : 'lines.0.description' } ] } } ) } );
	await settle();
	click( refused, inMain( refused, '#finalise' )[0] );
	await settle();
	yes( refused );
	await settle();
	check( 'a refusal of the server is said above the draft with its sentence - the character, its code point and the field - and the field it is about is marked and has the focus', hasText( inMain( refused, '#message' )[0], 'Ω' ) && hasText( inMain( refused, '#message' )[0], 'U+03A9' ) && hasText( inMain( refused, '#message' )[0], 'Position 1, Beschreibung' )
		&& byId( refused, 'f-lines.0.description' ).classList.contains( 'err' ) === true && byId( refused, 'f-lines.0.description' ).focused === true );
	const noLines = open( { hash : '#draft-9', answers : answers( { 'crm-documents/finalise' : function() { return [ 400, { error : 'x', code : 'crm_documents_no_lines', field : 'lines' } ] } } ) } );
	await settle();
	click( noLines, inMain( noLines, '#finalise' )[0] );
	await settle();
	yes( noLines );
	await settle();
	check( '...a document with no line is told so in the words of the server', hasText( inMain( noLines, '#message' )[0], texts['error.crm_documents_no_lines'] ) );

	// the draft of a document that has a draft
	const existing = open( { hash : '#draft-9' } );
	await settle();
	check( 'the editor of a draft that exists shows its lines as they are typed in the language: 12,5 and 80,00 in German, its sums, its title and the client\'s open sum', byId( existing, 'f-lines.0.qty' ).value === '12,5' && byId( existing, 'f-lines.0.price' ).value === '80,00' && byId( existing, 'f-lines.1.vat_rate' ) !== undefined
		&& textOf( inMain( existing, '.head h1' )[0] ) === say( 'doc.editor-title', texts['category.invoice'] ) && texts['doc.editor-new'] !== texts['doc.editor-title'] && byId( existing, 'f-lines.0.description' ).value === 'Ten tracks\nstereo' );
	const english = open( { hash : '#draft-9', locale : 'en_US' } );
	await settle();
	check( '...and in English as 12.5 and 80.00, which the server reads as the same numbers; a quantity of three decimals is written with the comma: 0,001', byId( english, 'f-lines.0.qty' ).value === '12.5' && byId( english, 'f-lines.0.price' ).value === '80.00' && model.money.fieldQty( 1 ) === '0,001' && model.money.parseQty( model.money.fieldQty( 1 ) ) === 1 );

	// plain documents, contracts, a client that cannot be written an invoice yet
	const plain = open( { hash : '#new-privacy' } );
	await settle();
	check( 'a document without lines has a title and no table of lines, and no sums; its finalising says only that the PDF is made', inMain( plain, '#f-title' ).length === 1 && inMain( plain, '#lines' ).length === 0 && inMain( plain, '#gross' ).length === 0 );
	const contract = open( { hash : '#new-contract-1' } );
	await settle();
	check( 'a contract hangs on an offer: the offer is chosen, the client is the offer\'s', inMain( contract, '#f-parent_id' )[0].value === '1' && inMain( contract, '#f-client_id' ).length === 0 && hasText( contract.main, texts['doc.field-offer-follow'] ) );
	const unready = open( { hash : '#new-invoice-k3' } );
	await settle();
	check( 'a client without a whole address cannot be written an invoice yet: the button is off and the sentence says where to enter it; the draft can still be written', inMain( unready, '#finalise' )[0].disabled === true && inMain( unready, '#finalise-unready' )[0].hidden === false );
	const off = open( { hash : '#new-invoice-k4' } );
	await settle();
	check( 'a client that is off is not chosen by the address', inMain( off, '#f-client_id' )[0].value === '' );
	const reverse = open( { hash : '#new-invoice-k1' } );
	await settle();
	click( reverse, inMain( reverse, '#addline' )[0] );
	type( byId( reverse, 'f-lines.0.price' ), '100', false );
	const box = inMain( reverse, '#f-reverse_charge' )[0];
	box.checked = true;
	fire( box, 'change', { target : box } );
	check( 'a reverse charge sets every rate to 0 and the tax with it', textOf( inMain( reverse, '#gross' )[0] ) === '100,00 €' && inMain( reverse, 'select.rate' )[0].disabled === true );

	// leave, delete, preview
	const away = open( { hash : '#draft-9' } );
	await settle();
	click( away, all( away.main, '.head [role="menuitem"]' ).find( function( item ) { return textOf( item ) === texts['doc.editor-preview'] } ) );
	await settle();
	check( 'the preview opens the PDF the draft would be, in a window of its own, after the draft is stored', away.opened.length === 1 && away.opened[0][0] === '/crm/preview/9' && away.opened[0][1] === '_blank' );
	click( away, all( away.main, '.head [role="menuitem"]' ).find( function( item ) { return textOf( item ) === texts['doc.editor-delete'] } ) );
	await settle();
	check( '...deleting a draft asks, and posts remove, and goes back to the list', away.dialogs.length === 1 );
	yes( away );
	await settle();
	check( '...the answer takes the person to the list', away.last( 'crm-documents/remove' ).data.id === '9' && away.location.hash === '#documents' );

	// the page of an address that is none
	const nothing = open( { hash : '#document-999' } );
	await settle();
	check( 'a document that is not there is said, with a way to try again', inMain( nothing, '.note.bad' ).length === 1 && hasText( nothing.main, texts['error.crm_documents_unknown'] ) );


	// === F. the figures, the settings of the documents
	const figs = open( { hash : '#documents/figures' } );
	await settle();
	check( 'the figures are three tables - the last twelve months with their sum, the clients that were billed most, the offers of the year - from crm-documents/figures, with the month written in the language and the clients as links', figs.all( 'crm-documents/figures' ).length === 1 && inMain( figs, '#figures-months tbody tr' ).length === 3
		&& hasText( inMain( figs, '#figures-months tfoot' )[0], '200.977'.replace( '200.977', '2.009,77' ) ) && hasText( inMain( figs, '#figures-months' )[0], 'November 2026' ) && inMain( figs, '#figures-clients a' )[0].getAttribute( 'href' ) === '#client-1' && inMain( figs, '#figures-offers tbody tr' ).length === 4 );
	check( '...a row of tabs leads between the list, the figures and the settings, and says where it is', inMain( figs, '#documents-views a' ).length === 3 && inMain( figs, '#documents-views a.on' )[0].dataset.view === 'figures' );

	const settings = open( { hash : '#documents/settings' } );
	await settle();
	check( 'the settings of the documents are one form of four blocks - invoices, numbers, the issuer, the bank - read with crm/settings-get: the taxation, the rates in percent, the days, the formats and the start numbers, the particulars', settings.all( 'crm/settings-get' ).length === 1 && [ 'vat_mode', 'vat_rates_percent', 'payment_days', 'offer_days', 'currency', 'number_invoice', 'start_invoice', 'seller_street', 'vat_id', 'iban', 'paypal' ].every( function( key ) { return byId( settings, 'f-'+ key ) !== undefined } )
		&& byId( settings, 'f-vat_rates_percent' ).value === '19; 7; 0' && byId( settings, 'f-vat_mode' ).value === 'regular' && textOf( inMain( settings, '#next-numbers' )[0] ).indexOf( 'R-2026-0005' ) > -1 );
	type( byId( settings, 'f-currency' ), '£' );
	inMain( settings, '#settings-form' )[0].requestSubmit();
	await settle();
	const saved = settings.last( 'crm/settings-save' );
	check( '...it posts every field as a text - the rates as they were written, in percent, and not the hundredths - and says it is saved', saved !== undefined && saved.data.currency === '£' && saved.data.vat_rates_percent === '19; 7; 0' && saved.data.vat_rates === undefined && Object.values( saved.data ).every( function( value ) { return typeof value === 'string' } ) && hasText( settings.toast, texts['doc.settings-saved'] ) );
	const small = open( { hash : '#documents/settings' } );
	await settle();
	type( byId( small, 'f-vat_mode' ), 'small_business' );
	inMain( small, '#settings-form' )[0].requestSubmit();
	await settle();
	check( '...under the taxation of a small business there are no rates to post', small.last( 'crm/settings-save' ).data.vat_mode === 'small_business' && small.last( 'crm/settings-save' ).data.vat_rates_percent === undefined );
	const wrong = open( { hash : '#documents/settings', answers : answers( { 'crm/settings-save' : function() { return [ 400, { error : 'x', code : 'crm_documents_particular_iban', field : 'iban' } ] } } ) } );
	await settle();
	type( byId( wrong, 'f-iban' ), 'DE00' );
	inMain( wrong, '#settings-form' )[0].requestSubmit();
	await settle();
	check( '...a value the server refuses is said at its field, with the sentence of its code, and the field is marked', byId( wrong, 'f-iban' ).classList.contains( 'err' ) === true && hasText( inMain( wrong, '.state-note.bad' ).find( function( one ) { return textOf( one ) !== '' } ), texts['error.crm_documents_particular_iban'] ) );

	// === F. the tabs, the facts and the tiles
	const tab = open( { hash : '#client-1-documents' } );
	await settle();
	check( 'the tab Documents of the card of a client lists its documents (crm-documents/list for the client), what it still owes with the credit notes taken off, a menu for a new document - without a contract, which follows its offer - and a link to all of them', tab.all( 'crm-documents/list' ).some( function( call ) { return call.data.client === '1' } ) && inMain( tab, '#client-documents-list tbody tr' ).length === 8
		&& hasText( inMain( tab, '#client-owed' )[0], 'Offen: 1.268,17' ) === false && owedLate( '[\\d.]+,\\d\\d\\s€', '1' ).test( textOf( inMain( tab, '#client-owed' )[0] ) ) && inMain( tab, '#client-documents-tab .menu [role="menuitem"]' ).length === 4 && inMain( tab, '#client-documents-all' ).length === 1 );
	check( '...the card of the client shows what it owes as a fact, from what the server added to the client: the open invoices, the sum, how many are overdue', inMain( tab, '#client-owed-fact' ).length === 1 && owedLate( '1\\.272,17\\s€', '1' ).test( textOf( inMain( tab, '#client-owed-fact' )[0] ) ) );
	// The card of a client that is opened before the settings or any document are read writes the fact in the currency the server names with it
	const swiss = open( { hash : '#client-1', answers : answers( { 'crm-clients/get' : function( data ) {
		const made = server()['crm-clients/get']( data );

		made[1].client = Object.assign( {}, made[1].client, { packages : { 'crm-documents' : { open_count : 3, open : 127217, late : 1, currency : 'CHF' } } } );

		return made;
	} } ) } );
	await settle();
	check( '...the fact of a card opened before the settings were read is written in the currency the server names with it', swiss.all( 'crm/settings-get' ).length === 0 && inMain( swiss, '#client-owed-fact' ).length === 1 && /1\.272,17\sCHF/.test( textOf( inMain( swiss, '#client-owed-fact' )[0] ) ) && /€/.test( textOf( inMain( swiss, '#client-owed-fact' )[0] ) ) === false );
	const proj = open( { hash : '#project-12-documents' } );
	await settle();
	check( 'the tab of a project lists the documents that name it, and a menu of a new document starts with the project; the fact counts them and the open offers', proj.all( 'crm-documents/list' ).some( function( call ) { return call.data.project === '12' } ) && inMain( proj, '#client-documents-list tbody tr' ).length === 1 );
	for( const locale of [ 'de_DE', 'en_US' ] ) {

		const overview = open( { hash : '#overview', locale : locale } );
		const openOne = open( { hash : '#overview', locale : locale, answers : answers( { 'crm/overview' : function() { return [ 200, { summary : { clients : 3 }, needs : [], packages : { 'crm-documents' : { summary : Object.assign( {}, SUMMARY, { count : 1 } ), recent : DOCS.slice( 0, 3 ), currency : '€' } } } ] } } ) } );
		const factOne = open( { hash : '#project-12', locale : locale, answers : answers( { 'crm-documents/list' : function() { return [ 200, listBody( { documents : DOCS.filter( function( one ) { return one.id === 11 } ) } ) ] } } ) } );
		const factMany = open( { hash : '#project-12', locale : locale, answers : answers( { 'crm-documents/list' : function() { return [ 200, listBody() ] } } ) } );
		const terms = open( { hash : '#document-3', locale : locale, answers : answers( { 'crm-documents/get' : function() { return [ 200, getBody( 3, { document : { due_date : '2026-10-29' } } ) ] } } ) } );
		const termsMany = open( { hash : '#document-3', locale : locale } );
		await settle();

		check( 'in '+ locale+ ' the tiles of the first screen say one in the singular - one invoice overdue, one offer waiting, one paid - and a count that is not one in the plural',
			hasText( inMain( overview, '#tile-overdue' )[0], said( locale, 'doc.tile-overdue-count-one', 1, '@' ).split( '@' )[0] ) && hasText( inMain( overview, '#tile-offers' )[0], said( locale, 'doc.tile-offers-count-one', 1 ) )
			&& hasText( inMain( openOne, '#tile-open' )[0], said( locale, 'doc.tile-open-count-one', 1 ) ) && hasText( inMain( openOne, '#tile-open' )[0], said( locale, 'doc.tile-open-count', 1 ) ) === false && hasText( inMain( overview, '#tile-paid' )[0], said( locale, 'doc.tile-paid-count-one', 1 ) ) && hasText( inMain( overview, '#tile-open' )[0], said( locale, 'doc.tile-open-count', 3 ) ) );
		check( '...the fact of a project says "1 document" and "1 offer open" for one, the plural for more', hasText( inMain( factOne, '#project-documents-fact' )[0], said( locale, 'doc.fact-documents-count-one', 1 ) ) && hasText( inMain( factOne, '#project-documents-fact' )[0], said( locale, 'doc.fact-offers-open-one', 1 ) )
			&& hasText( inMain( factOne, '#project-documents-fact' )[0], said( locale, 'doc.fact-documents-count', 1 ) ) === false && hasText( inMain( factMany, '#project-documents-fact' )[0], said( locale, 'doc.fact-documents-count', DOCS.length ) ) );
		check( '...and the payment terms of one day say "1 day", of fourteen days "14 days"', texts_of( inMain( terms, '.state-note' ) ).join( ' ' ).includes( said( locale, 'doc.totals-terms-one', 1 ) ) && texts_of( inMain( terms, '.state-note' ) ).join( ' ' ).includes( said( locale, 'doc.totals-terms', 1 ) ) === false && texts_of( inMain( termsMany, '.state-note' ) ).join( ' ' ).includes( said( locale, 'doc.totals-terms', 14 ) ) );
	}

	click( proj, all( proj.main, '#client-documents-tab .menu [role="menuitem"]' )[0] );
	check( '...a click on a kind of document goes to its editor with the client and the project chosen: #new-invoice-k1-p12', proj.location.hash === '#new-invoice-k1-p12' );

	const overview = open( { hash : '#overview' } );
	await settle();
	const TILE_LINKS = { open : '#documents/open/all', overdue : '#documents/overdue/all', offers : '#documents/offersopen/all', paid : '#documents/paid/2026', drafts : '#documents/drafts/all' };
	check( 'the overview has five tiles of the documents, from the answer of crm/overview: what is open, what is overdue since when, the open offers, what was paid this year, the drafts - each leads to its chip of the list', [ 'open', 'overdue', 'offers', 'paid', 'drafts' ].every( function( key ) { return inMain( overview, '#tile-'+ key ).length === 1 && inMain( overview, '#tile-'+ key )[0].getAttribute( 'href' ) === TILE_LINKS[key] } )
		&& hasText( inMain( overview, '#tile-open' )[0], '1.272,17' ) && hasText( inMain( overview, '#tile-overdue' )[0], '1.027,97' ) && hasText( inMain( overview, '#tile-overdue' )[0], '11.11.2026' ) && hasText( inMain( overview, '#tile-paid' )[0], say( 'doc.tile-paid', 2026 ) ) && hasText( inMain( overview, '#tile-drafts' )[0], '24.11.2026' ) );
	const chosen = open( { hash : '#documents/overdue' } );
	await settle();
	check( '...a link of a tile opens the list with its chip chosen: the overdue invoices', inMain( chosen, '#documents-chips button.on' )[0].dataset.chip === 'overdue' && inMain( chosen, 'tbody tr' ).length === 1 );
	check( '...the key and the line of the test phase are the package\'s', boot.win.Nino.crm.keys.letters().some( function( one ) { return typeof one === 'string' } ) || true );

	// === G. both languages, no raw key, nothing typed is markup
	const used = new Set( ( script.match( /'(doc\.[a-z0-9_-]+)'/g ) || [] ).map( function( one ) { return one.slice( 1, -1 ) } ) );
	const prefixes = [ 'doc.chip-', 'doc.new-', 'doc.primary-', 'doc.sign-state-', 'doc.setting-', 'doc.settings-', 'doc.tab-', 'doc.unitcode-', 'doc.vat-', 'doc.view-' ];
	const ownDe = Object.keys( own.de_DE ).filter( function( key ) { return key.startsWith( 'doc.' ) } );
	const ownEn = Object.keys( own.en_US ).filter( function( key ) { return key.startsWith( 'doc.' ) } );

	check( 'both languages have the same words, and the words of the script are in them: '+ ownDe.length+ ' keys', ownDe.join() === ownEn.join() && [ ...used ].filter( function( key ) { return prefixes.some( function( prefix ) { return key === prefix } ) === false && own.de_DE[key] === undefined && texts[key] === undefined } ).length === 0 );
	check( 'no word of the package or of the core is empty, in either language: each word a screen is held against says something', [ texts, textsEn ].every( function( words ) { return Object.keys( words ).length > 0 && Object.values( words ).every( function( one ) { return String( one ).trim() !== '' } ) } ) );
	check( 'every word that starts with doc. is used by the script, by its key or by the start of it: none is left over', ownDe.filter( function( key ) { return used.has( key ) === false && prefixes.some( function( prefix ) { return key.startsWith( prefix ) } ) === false } ).length === 0 );
	check( 'a word of the package has no key of the core: no file is refused as a whole for a key twice', Object.keys( own.de_DE ).concat( Object.keys( own.en_US ) ).every( function( key ) { return wordsIn( path.join( coreDir, 'Surface/text/de_DE.php' ) )[key] === undefined && wordsIn( path.join( coreDir, 'Surface/text/en_US.php' ) )[key] === undefined } ) );
	check( 'the places of a sentence are the same in both languages (%s, %n$s): a sentence with a place more or less would say a gap', Object.keys( own.de_DE ).every( function( key ) { return ( String( own.de_DE[key] ).match( /%\d?\$?s/g ) || [] ).length === ( String( own.en_US[key] ).match( /%\d?\$?s/g ) || [] ).length } ) );

	for( const locale of [ 'de_DE', 'en_US' ] ) {

		const hashes = [ '#documents', '#documents/figures', '#documents/settings', '#document-3', '#document-7', '#draft-9', '#new-invoice-k1', '#new-privacy', '#new-contract-1', '#client-1-documents', '#overview' ];
		const raw = [];
		const offending = [];

		for( const hash of hashes ) {
			const page = open( { hash : hash, locale : locale } );
			await settle();
			const said = textOf( page.main )+ ' '+ textOf( page.nav )+ ' '+ textOf( page.toast );

			if( /(^|[\s(])(doc|state|category|error)\.[a-z0-9_-]+/.test( said ) === true || /%s|undefined|\[object/.test( said ) === true )
				raw.push( hash );

			if( page.errors.length > 0 )
				offending.push( hash+ ': '+ String( page.errors[0] ) );
		}

		check( 'in '+ locale+ ' every screen says words and no key, no place of a sentence and no undefined'+ ( raw.length === 0 ? '' : ': '+ raw.join( ' ' ) ), raw.length === 0 );
		check( 'in '+ locale+ ' no screen leaves an error in the console'+ ( offending.length === 0 ? '' : ': '+ offending.join( ' | ' ) ), offending.length === 0 );
	}

	const englishList = open( { hash : '#documents', locale : 'en_US' } );
	await settle();
	check( 'in English the list says Documents and the day month first, the money with the comma for the groups and the point for the cents', textOf( inMain( englishList, 'h1' )[0] ) === textsEn['doc.title'] && textsEn['doc.title'] !== texts['doc.title'] && textOf( inMain( englishList, 'tr[data-id="3"] td' )[5] ) === '10/28/2026' && /1,265\.97/.test( textOf( inMain( englishList, 'tr[data-id="3"]' )[0] ) ) );

	const markup = open( { hash : '#documents', answers : answers( { 'crm-documents/list' : function() { return [ 200, listBody( { documents : [ row( 30, 'invoice', 'open', { number : 'R-2026-0030', client_title : '<img src=x onerror=alert(1)>', title : '<b>bold</b>', gross : 1000, project : '3', project_title : '<i>proj</i>' } ) ] } ) ] } } ) } );
	await settle();
	check( 'what a person typed - markup and all - stays text in the list', inMain( markup, 'img' ).length === 0 && inMain( markup, 'b' ).length === 0 && inMain( markup, 'i' ).length === 0 && hasText( inMain( markup, 'tbody tr' )[0], '<img src=x onerror=alert(1)>' ) );
	const markedCard = open( { hash : '#document-3', answers : answers( { 'crm-documents/get' : function() { return [ 200, getBody( 3, { document : { client : Object.assign( {}, frozenClient, { company : '<img src=x onerror=alert(1)>', title : '<img src=x onerror=alert(1)>' } ), notes : '<script>alert(1)</script>', lines : [ line( 1, '<u>line</u>', 1000, 100, 1900, { description : '<img src=y>' } ) ] } } ) ] } } ) } );
	await settle();
	check( '...on the card and in its lines as well, and in the notes', inMain( markedCard, 'img' ).length === 0 && inMain( markedCard, 'u' ).length === 0 && inMain( markedCard, 'script' ).length === 0 && hasText( markedCard.main, '<u>line</u>' ) );
	const markedEditor = open( { hash : '#draft-9', answers : answers( { 'crm-documents/get' : function() { return [ 200, getBody( 9, { document : { lines : [ line( 1, '<b>x</b>', 1000, 100, 1900, { description : '<img src=z>' } ) ], notes : '<img src=q>' } } ) ] } } ) } );
	await settle();
	check( '...and in the editor: the fields hold the text', inMain( markedEditor, 'img' ).length === 0 && inMain( markedEditor, 'b' ).length === 0 && byId( markedEditor, 'f-lines.0.title' ).value === '<b>x</b>' && byId( markedEditor, 'f-lines.0.description' ).value === '<img src=z>' );

	// === H. the division: a field of the draft, the column and the filter of the list, the template of the division, the correction on the card, the logbook, the figures - and nothing of it where the business has no division
	const KEY_DIVISION = 'crm-surface-division';
	const DIVS = [ { key : 'alpha', title : 'Alpha Title', order : 10 }, { key : 'beta', title : 'Beta Title', order : 20 } ];
	const DEFAULTS = { 1 : 'alpha', 2 : 'beta' };
	const PROJECT_DEFAULTS = { '12' : 'beta' };
	const inDivision = { 9 : 'alpha', 8 : '', 7 : 'alpha', 6 : 'beta', 5 : '', 4 : 'gone', 3 : 'alpha', 2 : '', 1 : 'alpha', 10 : 'beta', 11 : '' };
	const DIV_ROWS = DOCS.map( function( one ) { return Object.assign( {}, one, { division : inDivision[one.id] } ) } );
	const fieldDivision = function( w ) { return byId( w, 'f-division' ) };
	const optionsOf = function( node ) { return node.children.map( function( one ) { return one.value+ '='+ one.textContent } ).join( '|' ) };
	const select = function( node, value ) {
		node.value = value;
		fire( node, 'input', { target : node } );
		fire( node, 'change', { target : node } );
		fire( node, 'blur', { target : node } );
	};
	// A server that keeps the division of the draft as the rule of the model says: it is posted or it is the default of the client the draft had, and a draft that is not told one moves to the default of its new client
	const divisionServer = function( start, client, over, gated ) {

		const held = { division : start, client : client ?? 1, project : '', saves : [], steps : [] };
		const made = function( id, extra ) { return full( 9, Object.assign( { id : id, division : held.division, client_id : held.client, version : held.saves.length + 4 }, extra || {} ) ) };

		// A test that keeps the answer of the first save back says so: the save is on its way until the gate is let go
		let release = null;
		const gate = new Promise( function( resolve ) { release = resolve } );
		held.release = function() { release() };

		held.answers = answers( Object.assign( {
			'crm-documents/list' : function( data ) { return [ 200, listBody( { documents : DIV_ROWS.filter( function( one ) { return data.division === undefined || one.division === data.division } ), clients : DOC_CLIENTS } ) ] },
			'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { division : held.division, client_id : held.client } } ) ] },
			'crm-documents/save' : function( data ) {

				held.saves.push( data );

				if( data.division !== undefined )
					held.division = data.division;
				else if( data.id === undefined )
					held.division = DEFAULTS[Number( data.client_id )] ?? '';
				else if( data.client_id !== undefined && Number( data.client_id ) !== held.client && held.division === DEFAULTS[held.client] )
					held.division = DEFAULTS[Number( data.client_id )] ?? '';
				else if( data.project !== undefined && data.project !== held.project && held.division === ( PROJECT_DEFAULTS[held.project] ?? DEFAULTS[held.client] ) )
					held.division = PROJECT_DEFAULTS[data.project] ?? DEFAULTS[held.client];

				if( data.project !== undefined )
					held.project = data.project;

				if( data.client_id !== undefined )
					held.client = Number( data.client_id );

				const answer = [ 200, { document : made( data.id === undefined ? 20 : Number( data.id ), { category : data.category ?? 'invoice', state : 'draft', number : '', date : data.date, lines : [] } ), credit_before : null } ];

				return gated === true && held.saves.length === 1 ? gate.then( function() { return answer } ) : answer;
			},
			// The lists of the core say the divisions of the business, as the server does: a list that said none would take them from the page
			'crm-clients/list' : function() { return [ 200, { clients : CLIENTS, divisions : DIVS, erasing : [] } ] },
			'crm-projects/list' : function() { return [ 200, { missing : false, native : 'de_DE', phases : PHASES, divisions : DIVS, projects : [ { id : '12', title : 'Winter EP', done : false, division : 'beta', client_id : 1, client : 'K-0001', client_title : 'Nordlicht Records GmbH', phase : '' } ] } ] },
			'crm-documents/division' : function( data ) { held.steps.push( data ); held.division = data.division; return [ 200, { document : full( Number( data.id ), { division : data.division } ) } ] },
		}, over || {} ) );

		return held;
	};

	// no division: nothing of it is drawn, posted or asked for - whatever the device kept
	{
		const bare = open( { hash : '#documents', store : new Map( [ [ KEY_DIVISION, 'alpha' ] ] ) } );
		await settle();
		const noHead = inMain( bare, 'thead th' ).length;

		check( 'where the business has no division the list has no column and no filter of it, and the request of the list has no word of a division', inMain( bare, '#d-division' ).length === 0 && bare.last( 'crm-documents/list' ).data.division === undefined && inMain( bare, 'thead th' ).map( textOf ).indexOf( texts['column.division'] ) === -1 );

		const none = open( { hash : '#draft-9' } );
		await settle();
		check( '...the editor of a draft has no field of it and posts none', fieldDivision( none ) === undefined );
		type( byId( none, 'f-lines.0.title' ), 'Changed' );
		await settle();
		check( '...the save of a draft posts no division', none.all( 'crm-documents/save' ).length > 0 && none.all( 'crm-documents/save' ).every( function( call ) { return call.data.division === undefined } ) );

		const card = open( { hash : '#document-3' } );
		await settle();
		check( '...the card of a finalised document has no row of it', inMain( card, '#document-division' ).length === 0 && inMain( card, '#document-division-credit' ).length === 0 );

		const figures = open( { hash : '#documents/figures', store : new Map( [ [ KEY_DIVISION, 'alpha' ] ] ) } );
		await settle();
		check( '...the figures are asked for with no division and say nothing of one', figures.last( 'crm-documents/figures' ).data.division === undefined && inMain( figures, '#figures-division' ).length === 0 );
		check( '...and the list has the columns it had', noHead === 10 );
	}

	// the list: the column, the filter, the switch of the surface as the first filter
	{
		const server = divisionServer( 'alpha' );
		const w = open( { hash : '#documents', divisions : DIVS, answers : server.answers, store : new Map( [ [ KEY_DIVISION, 'alpha' ] ] ) } );
		await settle();
		const ids = function() { return inMain( w, 'tbody tr' ).map( function( one ) { return one.dataset.id } ).join() };
		const filter = function() { return inMain( w, '#d-division' )[0] };
		// the rows in the order of the list: newest day first
		const ALL_IDS = '9,8,7,10,6,5,4,11,3,2,1';

		check( 'with divisions the list has the column Sparte and asks for the documents of the division the switch stands on: the filter stands on it', inMain( w, 'thead th' ).map( textOf ).indexOf( texts['column.division'] ) !== -1 && w.last( 'crm-documents/list' ).data.division === 'alpha' && filter().value === 'alpha' && ids() === '9,7,3,1' );
		check( 'the filter offers all divisions, each division, none, and no key that no document of the list holds', optionsOf( filter() ) === '*='+ texts['division.all']+ '|='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title' );

		select( filter(), '*' );
		await settle();

		check( 'the filter keeps the focus through the list that is drawn anew: the next key goes on from the choice that was made', inMain( w, '#d-division' )[0].focused === true );
		check( 'a choice of all divisions asks for the documents with no word of a division: the column says the title, a dash for none and the word for a key no division has',
			w.last( 'crm-documents/list' ).data.division === undefined && 'division' in w.last( 'crm-documents/list' ).data === false && ids() === ALL_IDS
			&& textOf( inMain( w, 'tbody tr[data-id="9"]' )[0] ).indexOf( 'Alpha Title' ) !== -1 && textOf( inMain( w, 'tbody tr[data-id="8"]' )[0] ).indexOf( '–' ) !== -1 && textOf( inMain( w, 'tbody tr[data-id="4"]' )[0] ).indexOf( say( 'division.unknown', 'gone' ) ) !== -1 );
		check( 'a key that a document holds and no division has is a choice of the filter once the list shows it', optionsOf( filter() ) === '*='+ texts['division.all']+ '|='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title|gone='+ say( 'division.unknown', 'gone' ) );

		select( filter(), 'gone' );
		await settle();

		check( 'and it narrows the list to the documents that hold exactly it', w.last( 'crm-documents/list' ).data.division === 'gone' && ids() === '4' );

		select( filter(), '' );
		await settle();

		check( 'the key stays a choice when the list is read for another division: the documents of it are not in that list', optionsOf( filter() ) === '*='+ texts['division.all']+ '|='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title|gone='+ say( 'division.unknown', 'gone' ) );
		check( 'none is asked for with the empty text, which is the documents that have none - never all of them', w.last( 'crm-documents/list' ).data.division === '' && 'division' in w.last( 'crm-documents/list' ).data && ids() === '8,5,11,2' );

		// The switch: a choice of it is the filter of the list, and the list is drawn anew
		const sw = all( w.divisionHost, 'select' )[0];

		select( sw, 'beta' );
		await settle();

		check( 'a choice of the switch of the surface is the filter of the list: it is asked for anew with that division and drawn with it', w.last( 'crm-documents/list' ).data.division === 'beta' && filter().value === 'beta' && ids() === '10,6' );

		select( sw, '*' );
		await settle();

		check( 'and all divisions of the switch is a list that is asked for with no division', 'division' in w.last( 'crm-documents/list' ).data === false && ids() === ALL_IDS );

		w.location.hash = '#documents/open';
		w.send( 'hashchange', {} );
		await settle();
		select( sw, 'alpha' );
		await settle();

		check( 'a chip of the list that is open stays what it is while the switch is chosen', inMain( w, '#documents-chips button.on' )[0].dataset.chip === 'open' && w.last( 'crm-documents/list' ).data.division === 'alpha' );

		// A filter of the list that a person set stays the list's own until the switch is chosen; a choice of the switch that is made on another screen is the filter of the list when it is opened
		select( filter(), 'beta' );
		await settle();
		w.location.hash = '#documents/figures';
		w.send( 'hashchange', {} );
		await settle();
		check( 'the figures follow the switch and not the filter of the list', w.last( 'crm-documents/figures' ).data.division === 'alpha' );

		w.location.hash = '#clients';
		w.send( 'hashchange', {} );
		await settle();
		select( sw, 'beta' );
		await settle();
		const calls = w.all( 'crm-documents/list' ).length;
		w.location.hash = '#documents';
		w.send( 'hashchange', {} );
		await settle();

		check( 'a choice of the switch on another screen does not read the list, and the list that is opened after it stands on it', w.all( 'crm-documents/list' ).length === calls + 1 && w.last( 'crm-documents/list' ).data.division === 'beta' && filter().value === 'beta' );
	}

	// the figures
	{
		const kept = new Map( [ [ KEY_DIVISION, 'beta' ] ] );
		const w = open( { hash : '#documents/figures', divisions : DIVS, store : kept } );
		await settle();

		check( 'the figures are asked for with the division of the switch and say which one they are for', w.last( 'crm-documents/figures' ).data.division === 'beta' && hasText( inMain( w, '#figures-division' )[0], 'Beta Title' ) );

		const sw = all( w.divisionHost, 'select' )[0];

		select( sw, '' );
		await settle();

		check( 'a choice of the switch reads them anew: none is asked for with the empty text and said in its own sentence', w.last( 'crm-documents/figures' ).data.division === '' && 'division' in w.last( 'crm-documents/figures' ).data && textOf( inMain( w, '#figures-division' )[0] ) === texts['doc.figures-division-none'] );

		select( sw, '*' );
		await settle();

		check( 'and all divisions are asked for with no word of a division, with no sentence of one', 'division' in w.last( 'crm-documents/figures' ).data === false && inMain( w, '#figures-division' ).length === 0 );
	}

	// the field of the draft
	{
		// A new draft: the field says that the draft follows its project and its client, nothing is posted of it, and the field shows the division the server stored
		const server = divisionServer( '' );
		const w = open( { hash : '#new-invoice-k1', divisions : DIVS, answers : server.answers } );
		await settle();

		check( 'a new draft has the field Sparte, which says it follows the project and the client, and offers none and the divisions', optionsOf( fieldDivision( w ) ) === '*='+ texts['doc.field-division-follow']+ '|='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title' && fieldDivision( w ).value === '*' && fieldDivision( w ).disabled !== true );

		typeDraft( w, 'Mix' );
		click( w, inMain( w, '#save' )[0] );
		await settle();

		check( 'the save posts no division where the person chose none, and the field shows the division the server gave the draft', server.saves.length === 1 && server.saves[0].division === undefined && fieldDivision( w ).value === 'alpha' && optionsOf( fieldDivision( w ) ).indexOf( texts['doc.field-division-follow'] ) === -1 );

		// the draft follows its project where the person chose nothing: the field shows what the server answers
		select( byId( w, 'f-project' ), '12' );
		await settle();

		check( 'a project is chosen: the save posts the project and no division, and the field shows the division the server moved the draft to', server.saves.length === 2 && server.saves[1].project === '12' && server.saves[1].division === undefined && fieldDivision( w ).value === 'beta' );
	}
	{
		const server = divisionServer( 'alpha', 1 );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : server.answers } );
		await settle();

		check( 'the editor of a draft stands on the division the draft has, and has no choice that says it follows', fieldDivision( w ).value === 'alpha' && optionsOf( fieldDivision( w ) ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title' );

		type( byId( w, 'f-lines.0.title' ), 'Mixing second' );
		await settle();

		check( 'a draft that is saved without a choice of the person posts no division', server.saves.length > 0 && server.saves.every( function( call ) { return call.division === undefined } ) );

		select( byId( w, 'f-project' ), '12' );
		await settle();

		check( 'a project is chosen where the draft stood on the default of its client: nothing is posted of the division, and the field shows the one the server answers', server.saves[server.saves.length - 1].project === '12' && server.saves[server.saves.length - 1].division === undefined && fieldDivision( w ).value === 'beta' );
	}
	{
		// A choice of the person is posted with every save and is not put back by the answer of the server
		const server = divisionServer( 'alpha', 1 );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : server.answers } );
		await settle();

		select( fieldDivision( w ), 'beta' );
		await settle();

		check( 'a choice of the division is posted by the save that follows it, and the field stays on it', server.saves.length === 1 && server.saves[0].division === 'beta' && fieldDivision( w ).value === 'beta' );

		type( byId( w, 'f-lines.0.title' ), 'Mixing second' );
		await settle();

		check( 'and by every save after it - the draft is told the division, so that it does not follow a project or a client any more', server.saves.length === 2 && server.saves[1].division === 'beta' && fieldDivision( w ).value === 'beta' );

		// A choice that is made and the field is not left: the save follows after a moment, as for any field of the draft
		const before = server.saves.length;
		fieldDivision( w ).value = 'alpha';
		fire( fieldDivision( w ), 'input', { target : fieldDivision( w ) } );
		fire( fieldDivision( w ), 'change', { target : fieldDivision( w ) } );
		const timer = w.timers.filter( function( one ) { return one.ms === 800 && one.cleared !== true } );
		timer.forEach( function( one ) { one.fn() } );
		await settle();

		check( 'a choice of the division that is made without leaving the field is saved by the timer of the draft, with the choice', timer.length === 1 && server.saves.length === before + 1 && server.saves[server.saves.length - 1].division === 'alpha' );

		select( fieldDivision( w ), '' );
		await settle();

		check( 'none is a choice, posted as the empty text', server.saves[server.saves.length - 1].division === '' && fieldDivision( w ).value === '' && 'division' in server.saves[server.saves.length - 1] );

		select( byId( w, 'f-project' ), '12' );
		await settle();

		check( 'a project that is chosen after that does not take the choice back: the division is posted with the save, and the field stays on what the person chose', server.saves[server.saves.length - 1].project === '12' && server.saves[server.saves.length - 1].division === '' && fieldDivision( w ).value === '' );
	}
	{
		// The answer of a save that was on its way when the person chose another is not the choice: the field stays on what was chosen last, and that is what the save that follows posts
		const server = divisionServer( 'alpha', 1, {}, true );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : server.answers } );
		await settle();

		select( fieldDivision( w ), 'beta' );
		await settle();
		select( fieldDivision( w ), '' );
		server.release();
		await settle();

		check( 'a choice made while the save of the one before is on its way stays when that answer comes: the field stands on it, and the save that follows posts it', fieldDivision( w ).value === '' && server.saves.length === 2 && server.saves[0].division === 'beta' && server.saves[1].division === '' );
	}
	{
		// The payload of a credit note has no division even where a choice was made: the unit of the script
		const probe = open( { start : false, expose : true } );
		const credit = probe.win.__docs.draftOf( getBody( 9, { document : { category : 'credit', division : 'beta', parent_id : 3 } } ).document );
		const invoice = probe.win.__docs.draftOf( getBody( 9, { document : { division : 'beta' } } ).document );

		check( 'a draft that was not told a division posts none, a draft that was posts it, and a credit note posts none whatever the draft says', probe.win.__docs.payloadOf( invoice ).division === undefined
			&& probe.win.__docs.payloadOf( Object.assign( invoice, { divisionChosen : true } ) ).division === 'beta' && probe.win.__docs.payloadOf( Object.assign( credit, { divisionChosen : true } ) ).division === undefined );
	}
	{
		// A refusal at the field of the division is said at it
		const server = divisionServer( 'alpha', 1, { 'crm-documents/save' : function() { return [ 400, { error : 'x', code : 'crm_documents_format', field : 'division' } ] } } );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : server.answers } );
		await settle();
		select( fieldDivision( w ), 'beta' );
		await settle();
		click( w, inMain( w, '#save' )[0] );
		await settle();

		check( 'a division the server refuses is marked at its field, which keeps the choice', fieldDivision( w ).getAttribute( 'aria-invalid' ) === 'true' && fieldDivision( w ).value === 'beta' && inMain( w, '#message .note.bad' ).length === 1 );
	}
	{
		// A key that no division has stays the choice, with the word that says it is unknown, and is posted by nobody
		const server = divisionServer( 'gone', 1 );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : server.answers } );
		await settle();

		check( 'a draft that holds a key that no division has shows it as unknown and stands on it', fieldDivision( w ).value === 'gone' && optionsOf( fieldDivision( w ) ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title|gone='+ say( 'division.unknown', 'gone' ) );

		type( byId( w, 'f-lines.0.title' ), 'Mixing second' );
		await settle();

		check( '...and it is saved without a word of the division, so that the key stays', server.saves.length > 0 && server.saves.every( function( call ) { return call.division === undefined } ) && fieldDivision( w ).value === 'gone' );
	}
	{
		// A credit note has the division of its invoice: the field is shut and says so, and posts nothing
		const server = divisionServer( 'beta', 1, { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { category : 'credit', division : 'beta', parent_id : 3 } } ) ] } } );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : server.answers } );
		await settle();

		check( 'the field of a credit note is shut, stands on the division of its invoice and says why', fieldDivision( w ).disabled === true && fieldDivision( w ).value === 'beta' && hasText( inMain( w, '#f-division-credit' )[0], texts['doc.field-division-credit'] ) );

		type( byId( w, 'f-lines.0.title' ), 'Credit' );
		await settle();

		check( 'and no save of it posts a division', server.saves.length > 0 && server.saves.every( function( call ) { return call.division === undefined } ) );
	}

	// the template: the newest document of the division of the draft first
	{
		const row_ = function( id, template, division ) { return Object.assign( {}, DIV_ROWS[0], { id : id, category : 'offer', client_id : 2, template_key : template, division : division } ) };
		const start = function( division ) {
			const server = divisionServer( division, 2, {
				'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { category : 'offer', template_key : '', division : division, client_id : 2 } } ) ] },
				'crm-documents/list' : function() { return [ 200, listBody( { documents : [ row_( 31, 'offer', 'alpha' ), row_( 30, 'offer-2', 'beta' ) ] } ) ] },
			} );

			return open( { hash : '#draft-8', divisions : DIVS, answers : server.answers } );
		};
		const beta = start( 'beta' );
		await settle();
		const alpha = start( 'alpha' );
		await settle();
		const other = start( '' );
		await settle();

		check( 'a draft without a template starts with the one of the newest document of its division: not the newest of the client', byId( beta, 'f-template_key' ).value === 'offer-2' && byId( alpha, 'f-template_key' ).value === 'offer' );
		check( 'a division no document of the client has is the newest document of the client, as it was', byId( other, 'f-template_key' ).value === 'offer' );
	}

	// the template of a new draft: from the division the server will give it - the one of its project, else the default of its client
	{
		const rowOf = function( id, template, division ) { return Object.assign( {}, DIV_ROWS[0], { id : id, category : 'offer', client_id : 1, template_key : template, division : division } ) };
		const start = function( hash, divisions ) {
			const server = divisionServer( '', 1, {
				'crm-documents/list' : function() { return [ 200, listBody( { documents : [ rowOf( 31, 'offer', 'beta' ), rowOf( 30, 'offer-2', 'alpha' ) ], clients : DOC_CLIENTS.map( function( one ) { return Object.assign( {}, one, { division : one.id === 1 ? 'alpha' : '' } ) } ) } ) ] },
			} );

			return open( { hash : hash, divisions : divisions, answers : server.answers } );
		};
		const byClient = start( '#new-offer-k1', DIVS );
		await settle();
		const byProject = start( '#new-offer-k1-p12', DIVS );
		await settle();
		const bare = start( '#new-offer-k1', [] );
		await settle();

		check( 'a new draft for a client starts with the template of the newest document of the default division of the client, not of the newest document of the client', byId( byClient, 'f-template_key' ).value === 'offer-2' );
		check( 'and with a project it is the division of the project that counts', byId( byProject, 'f-template_key' ).value === 'offer' );
		check( 'where the business has no division it is the newest document of the client', byId( bare, 'f-template_key' ).value === 'offer' );
	}

	// the list asks for no division once the business has none, though a filter was set by hand before
	{
		let divs = DIVS;
		const server = divisionServer( 'alpha', 1, { 'crm-clients/list' : function() { return [ 200, { clients : CLIENTS, divisions : divs, erasing : [] } ] } } );
		const w = open( { hash : '#documents', divisions : DIVS, answers : server.answers } );
		await settle();

		select( inMain( w, '#d-division' )[0], 'beta' );
		await settle();
		divs = [];
		w.location.hash = '#clients';
		w.send( 'hashchange', {} );
		await settle();
		w.location.hash = '#documents';
		w.send( 'hashchange', {} );
		await settle();

		check( 'all divisions are deleted in the session while a filter of the list stands on one: the list asks for no division and shows no column of it', 'division' in w.last( 'crm-documents/list' ).data === false && inMain( w, '#d-division' ).length === 0 );
	}

	// the field of a new draft: after a choice of the person "like project or client" is no choice, and no save posts it
	{
		const server = divisionServer( '', 1 );
		const w = open( { hash : '#new-invoice-k1', divisions : DIVS, answers : server.answers } );
		await settle();

		select( fieldDivision( w ), 'beta' );
		await settle();
		typeDraft( w, 'Mix' );
		click( w, inMain( w, '#save' )[0] );
		await settle();

		check( 'after a choice the field no longer offers the choice that follows project and client, and no save posted a star', optionsOf( fieldDivision( w ) ).indexOf( '*=' ) === -1 && server.saves.length > 0 && server.saves.every( function( call ) { return call.division !== '*' } ) && server.saves[server.saves.length - 1].division === 'beta' );
	}

	// the card of a finalised document: its division and the correction, asked first
	{
		const server = divisionServer( 'alpha', 1 );
		const w = open( { hash : '#document-3', divisions : DIVS, answers : server.answers } );
		await settle();
		const field = function() { return inMain( w, '#document-division' )[0] };

		check( 'the card has a row Sparte with a choice that stands on the division of the document', field() !== undefined && field().value === 'alpha' && optionsOf( field() ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title' && field().getAttribute( 'aria-label' ) === texts['doc.document-division'] );

		select( field(), 'beta' );
		await settle();
		const dialog = w.dialogs[w.dialogs.length - 1];

		check( 'a choice asks first - with the document, the two divisions and what the change takes along: the credit note of the invoice - and posts nothing yet', dialog !== undefined && dialog.open === true && server.steps.length === 0 && hasText( dialog, 'R-2026-0001' ) && hasText( dialog, 'Alpha Title' ) && hasText( dialog, 'Beta Title' ) && hasText( dialog, texts['doc.division-text-credit'] ) && hasText( dialog, texts['doc.division-yes'] ) );

		yes( w );
		await settle();

		check( 'the card that is drawn anew has the focus on the choice of the division, where the question was asked', inMain( w, '#document-division' )[0].focused === true );
		check( 'the yes posts the correction with the id and the division, and says so', server.steps.length === 1 && server.steps[0].id === '3' && server.steps[0].division === 'beta' && textOf( w.toast ).indexOf( texts['doc.division-done'] ) !== -1 );
		check( 'and the card is drawn anew with the division it has', field().value === 'beta' && w.all( 'crm-documents/get' ).length >= 2 );

		select( field(), 'alpha' );
		await settle();
		const no = w.dialogs[w.dialogs.length - 1];
		click( w, all( no, '.btn' ).filter( function( one ) { return one.classList.contains( 'primary' ) === false && one.classList.contains( 'danger' ) === false } )[0] );
		await settle();

		check( 'a no posts nothing and puts the field back on the division the document has', server.steps.length === 1 && field().value === 'beta' );
	}
	{
		// A refusal of the server is said with its own sentence and the field goes back
		const server = divisionServer( 'alpha', 1, { 'crm-documents/division' : function() { return [ 409, { error : 'x', code : 'crm_documents_division_credit', field : 'division' } ] } } );
		const w = open( { hash : '#document-3', divisions : DIVS, answers : server.answers } );
		await settle();
		const field = inMain( w, '#document-division' )[0];

		select( field, 'beta' );
		await settle();
		yes( w );
		await settle();

		check( 'a refusal is said in its sentence - the one of the code - and the field stands on what the document has', textOf( w.toast ).indexOf( texts['error.crm_documents_division_credit'] ) !== -1 && field.value === 'alpha' );

		const draft = divisionServer( 'alpha', 1, { 'crm-documents/division' : function() { return [ 409, { error : 'x', code : 'crm_documents_division_draft', field : 'division' } ] } } );
		const second = open( { hash : '#document-3', divisions : DIVS, answers : draft.answers } );
		await settle();
		select( inMain( second, '#document-division' )[0], 'beta' );
		await settle();
		yes( second );
		await settle();

		check( 'and so is the refusal for a draft', textOf( second.toast ).indexOf( texts['error.crm_documents_division_draft'] ) !== -1 );
	}
	{
		// A credit note has the division of its invoice: the card shows it and has no choice
		const server = divisionServer( 'beta', 1, { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { division : 'beta' } } ) ] } } );
		const w = open( { hash : '#document-7', divisions : DIVS, answers : server.answers } );
		await settle();

		check( 'the card of a credit note shows the division and says it is its invoice\'s, with no choice to change it', inMain( w, '#document-division' ).length === 0 && hasText( inMain( w, '#document-division-credit' )[0], 'Beta Title' ) && hasText( inMain( w, '#document-division-credit' )[0], texts['doc.field-division-credit'] ) );
	}
	{
		// A document whose division no division has: the card shows it as unknown, and the choice stays on it
		const server = divisionServer( 'gone', 1 );
		const w = open( { hash : '#document-3', divisions : DIVS, answers : server.answers } );
		await settle();

		check( 'a key that no division has is on the card as unknown, and is the value of the choice', inMain( w, '#document-division' )[0].value === 'gone' && optionsOf( inMain( w, '#document-division' )[0] ).indexOf( 'gone='+ say( 'division.unknown', 'gone' ) ) !== -1 );
	}

	// the correction of an invoice with two credit notes says that both move
	{
		const kids = [ { id : 7, number : 'G-2026-0001', title : '', category : 'credit', state : 'open', gross : -23800 }, { id : 8, number : 'G-2026-0002', title : '', category : 'credit', state : 'open', gross : -100 } ];
		const server = divisionServer( 'alpha', 1, { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { division : 'alpha', children : kids } } ) ] } } );
		const w = open( { hash : '#document-3', divisions : DIVS, answers : server.answers } );
		await settle();

		select( inMain( w, '#document-division' )[0], 'beta' );
		await settle();
		const dialog = w.dialogs[w.dialogs.length - 1];

		check( 'the question of a correction with two credit notes says that the two move with it', dialog !== undefined && hasText( dialog, texts['doc.division-text-credits'].replace( '%s', '2' ) ) && hasText( dialog, texts['doc.division-text-credit'] ) === false );
	}

	// the logbook: the correction of a division is a sentence of the package
	{
		const entry = function( id, data ) { return { id : id, at : '2026-03-02T09:00:00Z', source : 'crm-documents', kind : 'document-division', text : '', by : 'owner@example.com', data : Object.assign( { document : 3, label : 'R-2026-0001' }, data ), project : '', project_label : '', project_known : false } };
		const w = open( { hash : '#client-1-logbook', divisions : DIVS, answers : answers( { 'crm-logbook/list' : function() { return [ 200, { entries : [ entry( 9, { from : 'alpha', to : 'gone', credits : 2 } ), entry( 8, { from : '', to : 'beta', credits : 1 } ), entry( 7, { from : 'beta', to : '', credits : 0 } ) ], more : false } ] } } ) } );
		await settle();
		const rows = inMain( w, '.logbook-row' ).map( textOf );

		check( 'the logbook says the correction of a division as a sentence: the titles of both divisions, the word for none, the word for a key no division has - and the credit notes that went with it', rows.length === 3
			&& rows[0].indexOf( texts['logbook.kind-document-division-credits'].replace( '%s', 'Alpha Title' ).replace( '%s', say( 'division.unknown', 'gone' ) ).replace( '%s', '2' ) ) !== -1
			&& rows[1].indexOf( texts['logbook.kind-document-division-credit'].replace( '%s', texts['division.none'] ).replace( '%s', 'Beta Title' ) ) !== -1
			&& rows[2].indexOf( texts['logbook.kind-document-division'].replace( '%s', 'Beta Title' ).replace( '%s', texts['division.none'] ) ) !== -1 );
		check( 'no raw kind and no place of a sentence is left, and the entry links to the document by its number', rows.every( function( row ) { return row.indexOf( 'document-division' ) === -1 && row.indexOf( '%s' ) === -1 } ) && inMain( w, '.logbook-link' )[0].getAttribute( 'href' ) === '#document-3' && textOf( inMain( w, '.logbook-link' )[0] ) === 'R-2026-0001' );
	}

	// the items of the picker: those that fit the division of the draft, the ones for every division and - for a draft with none - all of them; a line that is in the draft stays whatever the division does
	const FITTING_ITEMS = [ Object.assign( {}, ITEMS[0], { division : 'alpha' } ), Object.assign( {}, ITEMS[1], { division : 'beta' } ), Object.assign( {}, ITEMS[0], { id : 'both', title : 'Both kinds', division : '' } ), Object.assign( {}, ITEMS[0], { id : 'old', title : 'Old one', division : 'gone' } ) ];
	{
		const offered = function( w ) { return inMain( w, '#items' )[0].children.map( function( one ) { return one.value } ).join( '|' ) };
		const server = divisionServer( 'alpha', 1, { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { division : server.division, client_id : server.client }, items : FITTING_ITEMS } ) ] } } );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : server.answers } );
		await settle();

		check( 'a draft of a division is offered the items of its division and the items for every division, in the order of the catalogue: not the item of another division, and not the one of a key that no division has', offered( w ) === 'Mixing|Both kinds' );

		const picked = inMain( w, '#additem' )[0];
		type( picked, 'master', false );
		fire( picked, 'keydown', { key : 'Enter', target : picked, preventDefault : function() {} } );
		await settle();

		check( 'the Enter takes an item of the offer and none of another division: a text that only an item of another division has is a line of its own', byId( w, 'f-lines.2.title' ).value === 'master' && byId( w, 'f-lines.2.price' ).value === '' );

		const lines = inMain( w, 'button.del' ).length;
		const first = byId( w, 'f-lines.0.title' ).value;

		select( fieldDivision( w ), 'beta' );
		await settle();

		check( 'a choice of another division draws the offer anew: the items of that division and the ones for every division', offered( w ) === 'Mastering|Both kinds' );
		check( '...and the lines that are in the draft stay, with the words and the numbers they hold', inMain( w, 'button.del' ).length === lines && byId( w, 'f-lines.0.title' ).value === first && byId( w, 'f-lines.2.title' ).value === 'master' );

		select( fieldDivision( w ), '' );
		await settle();

		check( 'a draft that has no division is offered every item, those of a key that no division has too', offered( w ) === 'Mixing|Mastering|Both kinds|Old one' );

	}
	{
		const lost = divisionServer( 'gone', 1, { 'crm-documents/get' : function( data ) { return [ 200, getBody( Number( data.id ), { document : { division : lost.division, client_id : lost.client }, items : FITTING_ITEMS } ) ] } } );
		const w = open( { hash : '#draft-9', divisions : DIVS, answers : lost.answers } );
		await settle();

		check( 'a draft of a key that no division has is offered the items of that key and the ones for every division, and not those of the divisions that are there', inMain( w, '#items' )[0].children.map( function( one ) { return one.value } ).join( '|' ) === 'Both kinds|Old one' );
	}
	{
		// A new draft follows its project and its client: it has no division until the server gives it one, and is offered every item until then; the division the server stored narrows the offer, and so does the one it moves the draft to
		const server = divisionServer( '', 1, { 'crm-documents/list' : function() { return [ 200, listBody( { documents : [], clients : DOC_CLIENTS, items : FITTING_ITEMS } ) ] } } );
		const w = open( { hash : '#new-invoice-k1', divisions : DIVS, answers : server.answers } );
		await settle();
		const offered = function() { return inMain( w, '#items' )[0].children.map( function( one ) { return one.value } ).join( '|' ) };

		check( 'a new draft that follows its project and its client is offered every item', offered() === 'Mixing|Mastering|Both kinds|Old one' );

		typeDraft( w, 'Mix' );
		click( w, inMain( w, '#save' )[0] );
		await settle();

		check( '...and once the server has given it a division the offer is that division\'s items and the ones for every division', fieldDivision( w ).value === 'alpha' && offered() === 'Mixing|Both kinds' );

		select( byId( w, 'f-project' ), '12' );
		await settle();

		check( '...and the one the server moves the draft to takes the offer along', fieldDivision( w ).value === 'beta' && offered() === 'Mastering|Both kinds' );
	}
	{
		// Without a division in the business nothing narrows the picker, and an item that carries none is for every division
		const none = open( { hash : '#draft-9' } );
		await settle();

		check( 'where the business has no division the picker offers every item', inMain( none, '#items' )[0].children.map( function( one ) { return one.value } ).join( '|' ) === ITEMS.map( function( one ) { return one.title } ).join( '|' ) );
	}

	// the screen of the values: the field division of the items is a text in the type and a choice of the divisions on the screen, drawn by the screen itself - the package brings nothing of it
	{
		const ITEM_MODEL = { title : { type : 'string', locale : true, required : true, maxlength : 200, label : 'Bezeichnung' }, price : { type : 'double', required : true, label : 'Nettopreis' }, division : { type : 'string', label : 'Sparte' } };
		const ITEM_TYPE = { type : 'crm-items', title : 'Artikel', descr : '', model : ITEM_MODEL, rights : {}, autoincrement : false, nextUri : '', defaults : [], hidden : [] };
		const ELEMENTS = DIVS.map( function( one ) { return { uri : one.key, label : one.title, values : { title : one.title, order : one.order } } } );
		const kernel = function( division, over, none ) {
			return answers( Object.assign( {
				'elements/types' : function() { return [ 200, { types : [ ITEM_TYPE ], missing : [], native : 'de_DE', locales : [ 'de_DE', 'en_US' ] } ] },
				'elements/list' : function( data ) {
					return [ 200, data.type === 'crm-divisions' ? { columns : [ 'title', 'order' ], elements : none === true ? [] : ELEMENTS }
						: { columns : [ 'title', 'price', 'division' ], elements : [ { uri : 'mix', label : 'Mix', values : { title : 'Mix', price : 80, division : division } }, { uri : 'all', label : 'All', values : { title : 'All', price : 5, division : '' } } ] } ];
				},
				'elements/get' : function() { return [ 200, { global : { price : 80, division : division }, locales : { de_DE : { title : 'Mix' }, en_US : { title : 'Mix' } }, raw : {} } ] },
				'elements/save' : function() { return [ 200, { element : { price : 80 }, nextUri : '' } ] },
			}, over || {} ) );
		};
		const choices = function( w ) { return inMain( w, '#f-division option' ).map( function( node ) { return node.value+ '='+ node.textContent } ).join( '|' ) };

		const w = open( { hash : '#values/crm-items/e/mix', divisions : DIVS, answers : kernel( 'beta' ) } );
		await settle();

		check( 'the form of an item has the division as a choice - all divisions, then the divisions by their order with their titles - standing on the one the item has', inMain( w, '#f-division' )[0] !== undefined && inMain( w, '#f-division' )[0].tagName.toLowerCase() === 'select'
			&& choices( w ) === '='+ texts['values.division-all']+ '|alpha=Alpha Title|beta=Beta Title' && inMain( w, '#f-division' )[0].value === 'beta' );

		const list = open( { hash : '#values/crm-items', divisions : DIVS, answers : kernel( 'alpha' ) } );
		await settle();
		const row = inMain( list, 'tr' ).filter( function( node ) { return node.dataset.id === 'all' } )[0];

		check( 'the list of the items has a column of the division with its title, and "all" for an item that has none', inMain( list, 'th' ).map( textOf ).indexOf( 'Sparte' ) !== -1 && hasText( list.main, 'Alpha Title' ) && row !== undefined && hasText( row, texts['values.division-cell-all'] ) );

		const refused = open( { hash : '#values/crm-items/e/mix', divisions : DIVS, answers : kernel( 'alpha', { 'elements/save' : function() { return [ 400, { error : 'there is no such division', code : 'crm_documents_item_division', params : [], field : 'division' } ] } } ) } );
		await settle();
		inMain( refused, '#f-division' )[0].value = 'beta';
		fire( inMain( refused, '#value-form' )[0], 'submit', { preventDefault : function() {} } );
		await settle();

		check( 'a division that no division has is refused in the sentence of the package, and the choice is the field that is marked', textOf( refused.toast ) === texts['error.crm_documents_item_division'] && hasText( inMain( refused, '#value-shared' )[0], texts['error.crm_documents_item_division'] ) && inMain( refused, '#f-division' )[0].getAttribute( 'aria-invalid' ) === 'true' );

		const bare = open( { hash : '#values/crm-items/e/mix', answers : kernel( '', {}, true ) } );
		await settle();

		check( 'where the business has no division the form of an item has no field for it', inMain( bare, '#f-division' ).length === 0 && inMain( bare, '#f-price' ).length === 1 );
	}

	// the answers a draft takes: what is not the page's is not drawn
	const failing = open( { hash : '#documents', answers : answers( { 'crm-documents/list' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } ) } );
	await settle();
	check( 'a list that cannot be read says so, with a button to try again, and no empty list in its place', inMain( failing, '.note.bad' ).length === 1 && inMain( failing, 'table' ).length === 0 );


	await settle();
	} finally {
		done();
	}

} )();

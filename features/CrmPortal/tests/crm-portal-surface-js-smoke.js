/**
 *	Nino features
 *	crm-portal-surface-js-smoke.js		What the script of the package crm-portal does on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script
 *										of the package, the real words of both, the answers of the actions as the server of the package gives them.
 *
 *										A. what it registers, and that it leaves nothing where Members or the portal is off
 *										B. the tab Portal of a client: the accounts - every action to its request, a refusal and a busy database said at the place, what was typed kept - and the evidence
 *										C. the head of the card: the privacy line, the message to the client, the note of missing data, the links to the pages
 *										D. the list mark, the activity block, the need, the setup step, the form of a new client, the links for the customer
 *										E. the settings of the portal: every block posts what was changed, a refusal is said at its field, nothing is lost that was typed
 *										F. both languages, the words of every key, and what a person typed - markup and all - that stays text
 *
 *										(The suite crm-portal-js-smoke.js is the one of the script of the customer's side.)
 *
 *	Usage: node features/CrmPortal/tests/crm-portal-surface-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmPortal/tests/crm-portal-surface-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */


const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, fire, element, documentOf, matches, markupWrites } = require( path.join( root, 'tests/harness.js' ) );

// A promise that is rejected and that no test waits for is a failed check with its own line - not the end of the run
process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message ), false );
	process.exitCode = 1;
} );

const featureDir = path.join( __dirname, '..' );
const coreDir = path.join( featureDir, '../Crm' );
const OWN = path.relative( root, path.join( coreDir, 'Surface' ) )+ '/';
const SCRIPTS = [ 'crm-format.js', 'crm-kit.js', 'crm-points.js', 'crm-screens.js', 'crm-boot.js' ];
const PACKAGE = path.relative( root, path.join( featureDir, 'Surface/assets/crm-portal.js' ) );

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
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-portal.js' ), 'utf8' );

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
	[ nav, main, toast, dialogRoot, signout ].forEach( function( node ) { mount.appendChild( node ) } );

	const block = element('script');
	block.id = 'crm-data';
	block.textContent = JSON.stringify( { base : '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', user : { name : 'crm@example.com' }, app : opts.app, perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'] ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? {} } );
	mount.appendChild( block );

	const page = documentOf( mount );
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
	load( PACKAGE, context );

	if( typeof opts.package === 'function' )
		opts.package( win, context );

	const app = win.Nino.crm.app;

	const made = {
		errors : errors, app : app, win : win, page : page, calls : calls, tabs : tabs, main : main, toast : toast, dialogRoot : dialogRoot, nav : nav, timers : timers, dialogs : dialogs, opened : opened, downloads : downloads, reloads : reloads, storage : storage, answers : opts.answers,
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

const ACCOUNTS = [
	{ id : 'aaaaaaaaaaaa', gone : false, state : 'signed', email : 'lena@nordlicht.example', name : 'Lena Brandt', active : true, login : '2026-11-20T10:00:00Z' },
	{ id : 'bbbbbbbbbbbb', gone : false, state : 'invited', email : 'tom@nordlicht.example', name : '', active : true, login : null },
	{ id : 'cccccccccccc', gone : false, state : 'off', email : 'off@nordlicht.example', name : 'Off', active : false, login : '2026-10-01T10:00:00Z' },
	{ id : 'dddddddddddd', gone : true, state : 'gone' },
];

const PART = { accounts : 3, active : 2, signed : 1, members : true, privacy : { asked : true, agreed : true, at : '2026-11-20T10:00:00Z', member_name : 'Lena Brandt', changed : '2026-11-01' }, message : { text : 'Hello\nthere', at : '2026-11-21T09:00:00Z' }, ready : false, consents : 1, problems : 0 };

const RECORDS = [
	{ id : 3, kind : 'revocation', origin : 'crm-portal', client_id : 1, member_id : 'a', member_email : 'lena@nordlicht.example', member_name : 'Lena Brandt', thing : '', thing_id : '', project : '', purpose : 'social', parent : 2, sha256 : 'ab'.repeat(32), shown : 'the sentence', at : '2026-11-22T10:00:00Z', ip : '203.0.113.9', agent : 'Browser' },
	{ id : 2, kind : 'consent', origin : 'crm-portal', client_id : 1, member_id : 'a', member_email : 'lena@nordlicht.example', member_name : '', thing : '', thing_id : '', project : '', purpose : 'archive', parent : null, sha256 : 'cd'.repeat(32), shown : 'the sentence', at : '2026-11-21T10:00:00Z', ip : '203.0.113.9', agent : 'Browser' },
	{ id : 1, kind : 'privacy', origin : 'crm-portal', client_id : 1, member_id : 'a', member_email : 'lena@nordlicht.example', member_name : 'Lena Brandt', thing : '', thing_id : '', project : '', purpose : '', parent : null, sha256 : 'ef'.repeat(32), shown : 'the text', at : '2026-11-20T10:00:00Z', ip : '203.0.113.9', agent : 'Browser' },
];

const PAGES = { start : '/portal', projects : '/portal/projects', data : '/portal/my-data', privacy : '/portal/privacy' };
const STYLES = [ 'standard', 'quiet' ];
const PORTAL = { perm : true, members : true, pages : PAGES, styles : STYLES };

const SETTINGS = { start_client : '1', start_project : '1', seller_name : '', brand_word : 'Studio', brand_domain : '', brand_color : '', brand_ink : '', crm_host : '', app_host : '', portal_message : 'To all', privacy_text : 'The privacy text', consent_social : 'Social', consent_archive : '', portal_legal : '0', greet_hello : '1', greet_sentence : '1', greet_facts : '0', welcome : '1', app_name : 'My app', portal_host : '', bug_report : 'nav', portal_style : 'standard' };

/**
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The answers of the package and of the core that the screens of the portal ask for
 */
const answers = function( over ) {

	const ok = function( body ) { return [ 200, body ] };
	const base = server();

	return server( Object.assign( {
		'crm-clients/get' : function( data ) {
			// What the endpoint answers is a fresh object on every call, as the answer of a request is
			const one = CLIENTS.find( function( client ) { return String( client.id ) === data.id } ) ?? ( data.id === '9' ? Object.assign( {}, CLIENTS[0], { id : 9, number : 'K-0009' } ) : undefined );
			return one === undefined ? [ 404, { error : 'x', code : 'crm_clients_unknown' } ] : ok( { client : JSON.parse( JSON.stringify( one ) ), packages : { 'crm-portal' : JSON.parse( JSON.stringify( PART ) ) } } );
		},
		'crm-portal/accounts' : function() { return ok( { accounts : ACCOUNTS } ) },
		'crm-portal/records' : function() { return ok( { records : RECORDS } ) },
		'crm-portal/activity' : function() { return ok( { rows : [
			{ at : '2026-11-22T10:00:00Z', kind : 'revocation', client_id : 1, client_title : 'Nordlicht Records GmbH', account : 'Lena Brandt', object : { type : 'project', id : '12', label : 'P-0012 Winter EP' } },
			{ at : '2026-11-21T10:00:00Z', kind : 'problem', client_id : 1, client_title : 'Nordlicht Records GmbH', account : '', object : { type : 'problem', id : '4', page : '/portal/my-data', label : 'It does not load' } },
			{ at : '2026-11-20T10:00:00Z', kind : 'privacy', client_id : 2, client_title : 'Tom Weiss', account : 'tom@example.org', object : { type : 'client', id : '2', label : '' } },
			{ at : '2026-11-19T10:00:00Z', kind : 'comment', client_id : 2, client_title : 'Tom Weiss', account : '', object : { type : 'file', id : 'x', label : 'Mix.wav' } },
		] } ) },
		'crm-portal/message' : function( data ) { return ok( { message : { text : String( data.text ).trim(), written : data.text === '' ? '' : '2026-11-24T09:00:00Z' } } ) },
		'crm-portal/invite' : function( data ) { return ok( { account : { id : 'eeeeeeeeeeee', gone : false, state : 'invited', email : data.email, name : data.name, active : true, login : null }, mailed : data.notify === true, link : data.notify === true ? undefined : 'https://example.test/portal/in?c=once' } ) },
		'crm-portal/unlinked' : function() { return ok( { accounts : [ { id : 'ffffffffffff', email : 'free@example.org', name : 'Free One', group : '' } ] } ) },
		'crm-portal/account-link' : function() { return ok( { account : { id : 'ffffffffffff', gone : false, state : 'invited', email : 'free@example.org', name : 'Free One', active : true, login : null } } ) },
		'crm-portal/account-resend' : function( data ) { return ok( { account : ACCOUNTS[1], kind : 'invite', mailed : data.notify !== false, link : data.notify === false ? 'https://example.test/portal/in?c=quiet' : undefined, expires : 3600 } ) },
		'crm-portal/account-name' : function( data ) { return ok( { account : Object.assign( {}, ACCOUNTS[0], { name : data.name } ) } ) },
		'crm-portal/account-email' : function( data ) { return ok( { account : Object.assign( {}, ACCOUNTS[0], { email : data.email } ) } ) },
		'crm-portal/account-active' : function( data ) { return ok( { account : Object.assign( {}, ACCOUNTS[0], { active : data.active, state : data.active ? 'signed' : 'off' } ) } ) },
		'crm-portal/account-forget' : function() { return ok( { forgotten : true } ) },
		'crm-portal/account-remove' : function() { return ok( { removed : true } ) },
		'crm/settings-get' : function() { return ok( Object.assign( base['crm/settings-get'](  )[1], { settings : Object.assign( {}, SETTINGS ), packages : { 'crm-portal' : { address : 'https://example.test/portal', pages : [ { uri : '/portal', address : '/portal', present : true }, { uri : '/portal/privacy', address : '', present : false } ], members : [ { key : 'paths', label : 'Protected paths', value : '/portal', unit : '' } ], mail_cap : 20, privacy_changed : '2026-11-01', message_at : '2026-11-02T10:00:00Z' } } } ) ) },
		'crm/settings-save' : function( data ) { return ok( { settings : Object.assign( {}, SETTINGS, data ) } ) },
	}, over || {} ) );
};

const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const control = function( w, id ) { return inMain( w, '#'+ id )[0] };
const menuItems = function( w, scope ) { return all( scope ?? w.main, '.menu [role="menuitem"]' ) };
const by = function( nodes, text ) { return nodes.find( function( node ) { return textOf( node ).trim() === text } ) };
const submit = function( form ) { fire( form, 'submit', { target : form, preventDefault : function() {} } ) };
const yes = function( w, at ) { const dialog = w.dialogs[at ?? w.dialogs.length - 1]; return all( dialog, 'button' ).pop() };
const no = function( w, at ) { const dialog = w.dialogs[at ?? w.dialogs.length - 1]; return all( dialog, 'button' )[0] };
const portalData = function( over ) { return { 'crm-portal' : Object.assign( {}, PORTAL, over || {} ) } };

( async function() {

	try {

	// === A. what it registers
	const boot = world( { hash : '#overview', answers : answers(), packages : portalData() } );
	await settle();
	const crm = boot.win.Nino.crm;
	check( 'it registers, in the places the surface names: the tab Portal of the settings with ten sections, the tab Portal of the card of a client and four parts of its head, the mark of the list, the block Aus dem Portal, the need account, a step of the setup, the form of a new client, the page of a project, the wipe line, three kinds of record and four of the logbook',
		crm.settings.tabs().some( function( tab ) { return tab.key === 'portal' && tab.sections.length === 10 } ) && crm.cards.tabs( 'client' ).some( function( tab ) { return tab.key === 'portal' } )
		&& [ 'portal-privacy', 'portal-message', 'portal-unready', 'portal-pages' ].every( function( key ) { return crm.cards.heads( 'client' ).some( function( part ) { return part.key === key } ) } )
		&& crm.lists.marks( 'client' ).some( function( mark ) { return mark.key === 'portal-message' } ) && crm.overview.blocks().some( function( block ) { return block.key === 'portal-activity' } ) && crm.overview.needs().some( function( need ) { return need.key === 'account' } )
		&& crm.setup.steps().some( function( step ) { return step.key === 'portal-accounts' } ) && crm.sites.has( 'project' ) && crm.wipe.lines().some( function( line ) { return line.key === 'portal' } )
		&& [ 'privacy', 'consent', 'revocation' ].every( function( kind ) { return crm.records.kinds().includes( kind ) } ) && [ 'problem-reported', 'privacy-agreed', 'consent-given', 'consent-revoked' ].every( function( kind ) { return crm.logbook.kinds().some( function( one ) { return one.kind === kind && one.source === 'crm-portal' } ) } ) );
	check( 'it publishes the three helpers for the packages after it: linkButton, inviteHere and reachable; and registering them a second time is refused', typeof crm.kit.make( 'x' ).linkButton === 'function' && typeof crm.kit.make( 'x' ).inviteHere === 'function' && typeof crm.kit.make( 'x' ).reachable === 'function'
		&& crm.kit.make( 'x' ).reachable( [ { active : false }, { active : true } ] ) === true && crm.kit.make( 'x' ).reachable( [ { active : false } ] ) === false && crm.kit.make( 'x' ).reachable( [] ) === false );
	check( 'nothing of the registration raised an error, and the overview draws', boot.errors.length === 0 && inMain( boot, '#portal-activity' ).length === 1 );

	// === B. the tab Portal of a client: the accounts
	const card = world( { hash : '#client-1-portal', answers : answers(), packages : portalData() } );
	await settle();
	check( 'the tab asks for the accounts of the client once, by its id, and draws a row for each: name, state, when it last signed in - a row of an account that is gone says so with the end of its id', card.all( 'crm-portal/accounts' ).length === 1 && card.last( 'crm-portal/accounts' ).data.id === '1'
		&& inMain( card, '#accounts .acc' ).length === 4 && hasText( inMain( card, '#accounts .acc' )[0], 'Lena Brandt' ) && hasText( inMain( card, '#accounts .acc' )[0], texts['acc.state-signed'] ) && hasText( inMain( card, '#accounts .acc' )[1], 'tom@nordlicht.example' ) && hasText( inMain( card, '#accounts .acc' )[1], texts['acc.never'] ) && hasText( inMain( card, '#accounts .acc' )[3], 'dddd' ) );
	check( '...the buttons Konto einladen and Bestehendes verknüpfen are there, and the records of the client are listed newest first with the word of their kind and a button that shows what the person was shown', inMain( card, '#invite-open' ).length === 1 && inMain( card, '#link-open' ).length === 1 && card.all( 'crm-portal/records' ).length === 1
		&& inMain( card, '#client-records li' ).map( function( li ) { return li.dataset.kind } ).join() === 'revocation,consent,privacy' && hasText( inMain( card, '#client-records li' )[1], texts['consent.purpose-archive'] ) && inMain( card, '#client-records li button' ).length === 3 );
	check( 'the evidence is asked for the client of the card, once', card.all( 'crm-portal/records' ).length === 1 && card.all( 'crm-portal/records' )[0].data.id === '1' );
	click( card, inMain( card, '#client-records li button' )[2] );
	await settle();
	check( '...a record is shown with its time, its address, the browser and the hash, and the text it showed', card.dialogs.length === 1 && hasText( card.dialogs[0], 'ef'.repeat(32) ) && hasText( card.dialogs[0], '203.0.113.9' ) && hasText( card.dialogs[0], 'the text' ) && hasText( card.dialogs[0], texts['privacy.record-title'] ) );
	click( card, yes( card ) );
	await settle();

	// the form of an invitation
	click( card, inMain( card, '#invite-open' )[0] );
	await settle();
	check( 'Konto einladen opens the form: the address, the name, the personal message with its count and the box of the mail, ticked - the account holds the permission of Members', inMain( card, '#invite' ).length === 1 && [ 'f-invite-email', 'f-invite-name', 'f-invite-message', 'f-invite-notify' ].every( function( id ) { return control( card, id ) !== undefined } ) && control( card, 'f-invite-notify' ).checked === true );
	type( control( card, 'f-invite-email' ), 'new@example.org', false );
	type( control( card, 'f-invite-name' ), '<b>Neo</b>', false );
	type( control( card, 'f-invite-message' ), 'Welcome <i>in</i>', false );
	submit( inMain( card, '#invite' )[0] );
	await settle();
	check( 'a yes posts the client, the address, the name and the message as typed, mailed - and the new account stands in the list as a row of text', card.all( 'crm-portal/invite' ).length === 1 && JSON.stringify( card.last( 'crm-portal/invite' ).data ) === JSON.stringify( { id : '1', email : 'new@example.org', name : '<b>Neo</b>', notify : true, message : 'Welcome <i>in</i>' } )
		&& inMain( card, '#accounts .acc' ).length === 5 && inMain( card, '#accounts .acc b' ).some( function( node ) { return node.textContent === '<b>Neo</b>' } ) && inMain( card, '#accounts .acc b b' ).length === 0 && hasText( card.toast, texts['invite.sent'] ) );
	click( card, inMain( card, '#invite-open' )[0] );
	await settle();
	click( card, control( card, 'f-invite-notify' ) );
	control( card, 'f-invite-notify' ).checked = false;
	fire( control( card, 'f-invite-notify' ), 'change', { target : control( card, 'f-invite-notify' ) } );
	type( control( card, 'f-invite-email' ), 'quiet@example.org', false );
	submit( inMain( card, '#invite' )[0] );
	await settle();
	check( 'with the box off the invitation is not mailed, the message is not sent, and the link is shown once in a dialog of its own', card.last( 'crm-portal/invite' ).data.notify === false && card.last( 'crm-portal/invite' ).data.message === undefined && card.dialogs.length === 2 && all( card.dialogs[1], 'input' ).some( function( field ) { return field.value === 'https://example.test/portal/in?c=once' } ) );
	click( card, yes( card ) );
	await settle();

	// refusals and a busy database, with what was typed kept
	const refused = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/invite' : function() { return [ 409, { error : 'taken', code : 'crm_portal_taken', field : 'email' } ] } } ), packages : portalData() } );
	await settle();
	click( refused, inMain( refused, '#invite-open' )[0] );
	type( control( refused, 'f-invite-email' ), 'lena@nordlicht.example', false );
	type( control( refused, 'f-invite-message' ), 'keep me', false );
	submit( inMain( refused, '#invite' )[0] );
	await settle();
	check( 'a refusal of the address is said at the field with the sentence of its code, the field is marked, and what was typed - the message too - stays', hasText( refused.main, texts['error.crm_portal_taken'] ) && control( refused, 'f-invite-email' ).getAttribute( 'aria-invalid' ) === 'true' && control( refused, 'f-invite-email' ).value === 'lena@nordlicht.example' && control( refused, 'f-invite-message' ).value === 'keep me' && inMain( refused, '#accounts .acc' ).length === 4 );
	const busy = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/invite' : function() { return [ 503, { error : 'busy', code : 'crm_busy_unsure' } ] } } ), packages : portalData() } );
	await settle();
	click( busy, inMain( busy, '#invite-open' )[0] );
	type( control( busy, 'f-invite-email' ), 'a@example.org', false );
	submit( inMain( busy, '#invite' )[0] );
	await settle();
	check( 'a database that another process holds (503, crm_busy_unsure) is said - and said as not sure: the account may have been made - and the form keeps what was typed', hasText( busy.toast, serverWords.de_DE['error.crm_busy_unsure'] ) && control( busy, 'f-invite-email' ).value === 'a@example.org' && inMain( busy, '#accounts .acc' ).length === 4 );
	const busyList = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/accounts' : function() { return [ 503, { error : 'busy', code : 'crm_busy' } ] } } ), packages : portalData() } );
	await settle();
	check( 'accounts that cannot be read are no "no accounts": the card says so, offers nothing to invite, and draws no row', inMain( busyList, '#accounts-error' ).length === 1 && inMain( busyList, '#invite-open' ).length === 0 && inMain( busyList, '#accounts .acc' ).length === 0 && hasText( inMain( busyList, '#accounts' )[0], texts['acc.none'] ) === false );

	// the menu of an account
	const rowMenu = function( w, at ) { return menuItems( w, inMain( w, '#accounts .acc' )[at] ) };
	const item = function( w, at, label ) { return by( rowMenu( w, at ), label ) };
	check( 'the menu of an account that signed in: send a link, change the name, change the address (for an account that holds the permission), block, sign out of all devices, delete', rowMenu( card, 0 ).map( textOf ).join( '|' ) === [ texts['acc.resend-login'], texts['acc.rename'], texts['acc.email'], texts['acc.switch-off'], texts['acc.forget'], texts['acc.delete'] ].join( '|' ) );
	click( card, item( card, 0, texts['acc.rename'] ) );
	await settle();
	type( control( { main : card.dialogRoot }, 'dlg-name' ) ?? card.dialogs[card.dialogs.length - 1].querySelectorAll( 'input' )[0], 'Lena B.', false );
	click( card, yes( card ) );
	await settle();
	check( 'changing the name posts the client, the account and the name, and the row has the new name', card.last( 'crm-portal/account-name' ) !== undefined && card.last( 'crm-portal/account-name' ).data.id === '1' && card.last( 'crm-portal/account-name' ).data.account === 'aaaaaaaaaaaa' && card.last( 'crm-portal/account-name' ).data.name === 'Lena B.' && hasText( inMain( card, '#accounts .acc' )[0], 'Lena B.' ) );
	click( card, item( card, 0, texts['acc.switch-off'] ) );
	await settle();
	check( 'blocking posts active false for that account and the row says blocked', card.last( 'crm-portal/account-active' ).data.active === false && hasText( inMain( card, '#accounts .acc' )[0], texts['acc.state-off'] ) );
	click( card, item( card, 0, texts['acc.forget'] ) );
	await settle();
	const before = card.all( 'crm-portal/account-forget' ).length;
	click( card, yes( card ) );
	await settle();
	check( 'signing out of all devices asks first and posts only on a yes', before === 0 && card.all( 'crm-portal/account-forget' ).length === 1 && card.last( 'crm-portal/account-forget' ).data.account === 'aaaaaaaaaaaa' );
	click( card, item( card, 1, texts['acc.resend-invite'] ) );
	await settle();
	click( card, yes( card ) );
	await settle();
	check( 'sending the invitation once more to an account that never signed in posts notify true and says it is on its way', card.last( 'crm-portal/account-resend' ).data.account === 'bbbbbbbbbbbb' && card.last( 'crm-portal/account-resend' ).data.notify === true && hasText( card.toast, texts['acc.resent-invite'] ) );
	click( card, item( card, 1, texts['acc.delete'] ) );
	await settle();
	click( card, no( card ) );
	await settle();
	check( 'a no to the deletion deletes nothing', card.all( 'crm-portal/account-remove' ).length === 0 );
	click( card, item( card, 1, texts['acc.delete'] ) );
	await settle();
	click( card, yes( card ) );
	await settle();
	check( 'a yes deletes it by its id and the row is gone from the list', card.last( 'crm-portal/account-remove' ).data.account === 'bbbbbbbbbbbb' && inMain( card, '#accounts .acc' ).length === 5 && inMain( card, '#accounts .acc' ).every( function( row ) { return row.dataset.id !== 'bbbbbbbbbbbb' } ) );
	const goneAt = inMain( card, '#accounts .acc' ).findIndex( function( row ) { return row.dataset.id === 'dddddddddddd' } );
	check( 'the row of an account that is gone has only the deletion of the row', goneAt !== -1 && rowMenu( card, goneAt ).length === 1 && textOf( rowMenu( card, goneAt )[0] ) === texts['acc.remove-row'] );

	// a refused change of the name keeps the dialog open with what was typed; a change of the address posts the member, the address and the master flag
	const rename = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/account-name' : function() { return [ 409, { error : 'busy', code : 'crm_busy_unsure' } ] } } ), packages : portalData() } );
	await settle();
	click( rename, item( rename, 0, texts['acc.rename'] ) );
	await settle();
	type( rename.dialogs[rename.dialogs.length - 1].querySelectorAll( 'input' )[0], 'Typed Name', false );
	click( rename, yes( rename ) );
	await settle();
	check( 'a refused change of the name says the sentence of the refusal in the dialog, which stays open, and what was typed stays in its field', rename.dialogs[rename.dialogs.length - 1].open === true && rename.dialogs[rename.dialogs.length - 1].querySelectorAll( 'input' )[0].value === 'Typed Name' && hasText( rename.dialogs[rename.dialogs.length - 1], serverWords.de_DE['error.crm_busy_unsure'] ) );
	click( card, item( card, 0, texts['acc.email'] ) );
	await settle();
	type( card.dialogs[card.dialogs.length - 1].querySelectorAll( 'input' )[0], 'lena.new@nordlicht.example', false );
	click( card, yes( card ) );
	await settle();
	check( 'changing the address posts the client, the member, the address and the master flag, which is false unless it was ticked', card.last( 'crm-portal/account-email' ) !== undefined && card.last( 'crm-portal/account-email' ).data.id === '1' && card.last( 'crm-portal/account-email' ).data.member === 'aaaaaaaaaaaa' && card.last( 'crm-portal/account-email' ).data.email === 'lena.new@nordlicht.example' && card.last( 'crm-portal/account-email' ).data.master === false );

	click( card, inMain( card, '#link-open' )[0] );
	await settle();
	click( card, yes( card ) );
	await settle();
	check( 'Bestehendes verknüpfen asks which free account, then links it by its id to the client', card.all( 'crm-portal/unlinked' ).length === 1 && card.last( 'crm-portal/account-link' ).data.account === 'ffffffffffff' && card.last( 'crm-portal/account-link' ).data.id === '1' && hasText( inMain( card, '#accounts' )[0], 'free@example.org' ) );

	// without the permission of Members
	const plain = world( { hash : '#client-1-portal', answers : answers(), packages : portalData( { perm : false } ) } );
	await settle();
	click( plain, inMain( plain, '#invite-open' )[0] );
	check( 'without the permission of Members the form has no box, says why, and posts notify true', control( plain, 'f-invite-notify' ) === undefined && inMain( plain, '#invite-noquiet' ).length === 1 );
	check( '...and the menu of an account has no change of the address', rowMenu( plain, 0 ).map( textOf ).includes( texts['acc.email'] ) === false );

	// Members off, a client that is off
	const membersOff = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/accounts' : function() { return [ 200, { accounts : [ { id : 'aaaaaaaaaaaa', gone : true, state : 'members-off' } ] } ] } } ), packages : portalData( { members : false } ) } );
	await settle();
	check( 'where Members is off the card says so in one sentence, no row says "deleted", and nothing is offered', hasText( inMain( membersOff, '#accounts' )[0], texts['acc.members-off'] ) && inMain( membersOff, '#accounts .acc' ).length === 0 && inMain( membersOff, '#invite-open' ).length === 0 );
	const off = world( { hash : '#client-2-portal', answers : answers(), packages : portalData() } );
	await settle();
	check( 'a client that is switched off is told so, and offered no invitation and no link', hasText( inMain( off, '#accounts' )[0], texts['acc.inactive'] ) && inMain( off, '#invite-open' ).length === 0 && inMain( off, '#link-open' ).length === 0 );

	// === C. the head of the card
	const head = world( { hash : '#client-1', answers : answers(), packages : portalData() } );
	await settle();
	check( 'the head asks the card of the client for what the portal adds to it - once for the three parts - and says: the privacy text was confirmed on a day by a name, the client is to enter its data, the message is there', head.all( 'crm-clients/get' ).length === 2
		&& hasText( inMain( head, '#client-privacy' )[0], '20.11.2026' ) && hasText( inMain( head, '#client-privacy' )[0], 'Lena Brandt' ) && inMain( head, '#client-unready' ).length === 1 && hasText( inMain( head, '#message-text' )[0], 'Hello' ) );
	check( '...the message keeps its line break as a break of the text and the day it was written is told', inMain( head, '#message-text' )[0].textContent === 'Hello\nthere' && hasText( inMain( head, '#client-message' )[0], '21.11.2026' ) );
	check( 'the menu of the head has the links to Meine Daten and to the privacy policy, for the pages the project has', menuItems( head ).map( textOf ).filter( function( text ) { return text === texts['plink.menu-data'] || text === texts['plink.menu-privacy'] } ).length === 2 );
	click( head, by( menuItems( head ), texts['plink.menu-data'] ) );
	await settle();
	check( 'a link for the client asks for the accounts, and with one account that may be shown without mail it is a dialog: the object, the target below the base, the box of the mail unticked', head.dialogs.length === 1 && hasText( head.dialogs[0], 'Lena Brandt' ) && hasText( head.dialogs[0], '/portal/my-data' ) && head.all( 'crm-portal/accounts' ).length === 1 );
	click( head, yes( head ) );
	await settle();
	check( '...a yes makes the link with notify false for the account and the target as given, and shows it once with how long it is good', head.last( 'crm-portal/account-resend' ).data.target === '/portal/my-data' && head.last( 'crm-portal/account-resend' ).data.notify === false && head.last( 'crm-portal/account-resend' ).data.account === 'aaaaaaaaaaaa' && all( head.dialogs[0], 'input' ).some( function( field ) { return field.value === 'https://example.test/portal/in?c=quiet' } ) );
	click( head, all( head.dialogs[0], 'button' ).pop() );
	await settle();
	// The helper other packages call to mail a link to the active accounts: one request for each ticked account, the target as given
	const sentBefore = head.all( 'crm-portal/account-resend' ).length;
	const helper = head.win.Nino.crm.kit.make( 'other' ).inviteHere( 1, '/portal/projects', 'Projects' );
	await settle();
	click( head, yes( head ) );
	const sent = await helper;
	await settle();
	check( 'inviteHere asks which accounts, then posts one link for each ticked account with the target as given, and answers how many were sent', sent >= 1 && head.all( 'crm-portal/account-resend' ).length - sentBefore === sent && head.last( 'crm-portal/account-resend' ).data.target === '/portal/projects' && head.last( 'crm-portal/account-resend' ).data.notify === undefined );
	const pencil = inMain( head, '#message-edit' )[0];
	const bin = inMain( head, '#message-remove' )[0];
	check( 'a message that is written is edited and removed with icon buttons: the pencil, then the bin in the danger look, no word in either, the word of the action as the name and the title, the icon hidden from a reader', pencil.textContent === '' && pencil.title === texts['message.edit'] && pencil.getAttribute( 'aria-label' ) === texts['message.edit'] && all( pencil, 'svg' ).length === 1 && pencil.className.split( ' ' ).includes( 'danger' ) === false
		&& bin.textContent === '' && bin.title === texts['message.remove'] && bin.getAttribute( 'aria-label' ) === texts['message.remove'] && bin.className.split( ' ' ).includes( 'danger' ) && all( bin, 'svg' ).length === 1 && all( bin, 'svg' )[0].getAttribute( 'aria-hidden' ) === 'true' && pencil.parentNode.children.indexOf( bin ) === pencil.parentNode.children.indexOf( pencil ) + 1 );
	click( head, pencil );
	await settle();
	const area = head.dialogs[head.dialogs.length - 1].querySelectorAll( 'textarea' )[0];
	check( 'Bearbeiten opens the message in a dialog with what it says and a count', area.value === 'Hello\nthere' );
	type( area, 'New <b>text</b>', false );
	click( head, yes( head ) );
	await settle();
	check( 'a yes posts the client and the text as typed, and the card says it - as text', head.last( 'crm-portal/message' ).data.text === 'New <b>text</b>' && head.last( 'crm-portal/message' ).data.id === '1' && inMain( head, '#message-text' )[0].textContent === 'New <b>text</b>' && inMain( head, '#message-text b' ).length === 0 );
	click( head, inMain( head, '#message-remove' )[0] );
	await settle();
	click( head, yes( head ) );
	await settle();
	check( 'removing asks first, then posts an empty text, and the card says there is none', head.last( 'crm-portal/message' ).data.text === '' && inMain( head, '#message-empty' ).length === 1 && inMain( head, '#message-remove' ).length === 0 );
	const long = world( { hash : '#client-1', answers : answers( { 'crm-portal/message' : function() { return [ 400, { error : 'long', code : 'crm_clients_long', field : 'message', params : [ 2000 ] } ] } } ), packages : portalData() } );
	await settle();
	click( long, inMain( long, '#message-edit' )[0] );
	await settle();
	type( long.dialogs[0].querySelectorAll( 'textarea' )[0], 'x'.repeat( 30 ), false );
	click( long, yes( long ) );
	await settle();
	check( 'a refusal of the message is said in the dialog, which stays open with what was typed', long.dialogs[0].open === true && long.dialogs[0].querySelectorAll( 'textarea' )[0].value === 'x'.repeat( 30 ) && hasText( long.dialogs[0], serverWords.de_DE['error.crm_clients_long'].replace( '%s', '2000' ) ) );
	const busyMessage = world( { hash : '#client-1', answers : answers( { 'crm-portal/message' : function() { return [ 409, { error : 'busy', code : 'crm_busy_unsure' } ] } } ), packages : portalData() } );
	await settle();
	click( busyMessage, inMain( busyMessage, '#message-edit' )[0] );
	await settle();
	type( busyMessage.dialogs[0].querySelectorAll( 'textarea' )[0], 'still here', false );
	click( busyMessage, yes( busyMessage ) );
	await settle();
	check( 'a busy database is said in the dialog too, and the text typed stays', busyMessage.dialogs[0].open === true && hasText( busyMessage.dialogs[0], serverWords.de_DE['error.crm_busy_unsure'] ) && busyMessage.dialogs[0].querySelectorAll( 'textarea' )[0].value === 'still here' );
	const unreadable = world( { hash : '#client-1', answers : answers( { 'crm-clients/get' : function( data ) { return data.id === '1' && unreadable !== undefined ? [ 503, { error : 'busy', code : 'crm_busy' } ] : [ 200, { client : CLIENTS[0], packages : {} } ] } } ), packages : portalData() } );
	await settle();
	check( 'a card whose portal part cannot be read has the card without the parts and without an error in the page', inMain( unreadable, '#client-message' ).length === 0 && inMain( unreadable, '#client-privacy' ).length === 0 );

	// === D. the list, the overview, the setup, the form
	const list = world( { hash : '#clients', answers : answers( { 'crm-clients/list' : function() { return [ 200, { clients : [ Object.assign( {}, CLIENTS[0], { packages : { 'crm-portal' : { message : true } } } ), Object.assign( {}, CLIENTS[2], { packages : { 'crm-portal' : { message : false } } } ) ], erasing : [] } ] } } ), packages : portalData() } );
	await settle();
	check( 'the list marks the client that has a message waiting and no other', inMain( list, '.mark-message' ).length === 1 && inMain( list, '.mark-message' )[0].getAttribute( 'aria-label' ) === texts['message.mark'] );
	const over = world( { hash : '#overview', answers : answers( { 'crm/overview' : function() { return [ 200, { summary : { clients : 2 }, needs : [ { kind : 'account', package : 'crm-portal', client_id : 3, client_title : '<i>No account</i>', number : 'K-0003' } ], packages : {} } ] } } ), packages : portalData() } );
	await settle();
	check( 'the overview says what the clients did in the portal, newest first, each with its client as a link, its account and what it was about - a project is a link, a problem is its text and its page', over.all( 'crm-portal/activity' ).length === 1 && inMain( over, '#activity-list li' ).length === 4
		&& inMain( over, '#activity-list li' ).map( function( li ) { return li.dataset.kind } ).join() === 'revocation,problem,privacy,comment' && all( inMain( over, '#activity-list li' )[0], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#project-12' } ) && hasText( inMain( over, '#activity-list li' )[1], 'It does not load' ) && hasText( inMain( over, '#activity-list li' )[1], '/portal/my-data' ) );
	check( '...a kind nobody has a word for is written as it is, an object of another package is its label as text', hasText( inMain( over, '#activity-list li' )[3], 'comment' ) && hasText( inMain( over, '#activity-list li' )[3], 'Mix.wav' ) && all( inMain( over, '#activity-list li' )[3], 'a' ).length === 1 );
	check( 'the need account is a line for the client, a link to its tab Portal, and the name is text', inMain( over, 'li' ).some( function( li ) { return li.dataset.client === '3' && all( li, 'a' )[0].getAttribute( 'href' ) === '#client-3-portal' && hasText( li, '<i>No account</i>' ) && hasText( li, texts['portal.need-account'] ) } ) && inMain( over, 'li i' ).length === 0 );
	const noActivity = world( { hash : '#overview', answers : answers( { 'crm-portal/activity' : function() { return [ 503, { error : 'busy', code : 'crm_busy' } ] } } ), packages : portalData() } );
	await settle();
	check( 'events that cannot be read are no "nothing happened": the block says so', inMain( noActivity, '#activity-error' ).length === 1 && hasText( inMain( noActivity, '#portal-activity' )[0], texts['activity.none'] ) === false );
	// The line of the accounts is the one the server read for this draw of the setup: the page data of the portal say nothing of it
	const statusOf = function( state ) {
		return function() { return [ 200, { lines : [ { key : 'database', hint : false, fixable : false, state : 'ok' } ].concat( state === null ? [] : [ { key : 'portal-accounts', hint : true, fixable : false, state : state, label : 'x', detail : 'y' } ] ), whole : false, open : { address : '/crm' }, orphans : [] } ] };
	};
	const rowOf = function( w ) { return inMain( w, '#setup-rows li' ).filter( function( li ) { return li.dataset.key === 'portal-accounts' } ) };
	const setup = world( { hash : '#setup', answers : answers( { 'crm/status' : statusOf( 'ok' ) } ), packages : portalData() } );
	await settle();
	check( 'the setup has a row for the accounts, done where the line of the status says the portal has one', rowOf( setup ).length === 1 && rowOf( setup )[0].dataset.state === 'ok' && hasText( rowOf( setup )[0], texts['portal.step-ok'] ) );
	const setupNone = world( { hash : '#setup', answers : answers( { 'crm/status' : statusOf( 'none' ) } ), packages : portalData() } );
	await settle();
	check( '...and without accounts the row says what to do', rowOf( setupNone ).length === 1 && rowOf( setupNone )[0].dataset.state === 'todo' && hasText( rowOf( setupNone )[0], texts['portal.step-todo'] ) );
	check( '...and one that is not done does not keep the list from being whole: the way on to the overview is there, and the line is drawn once, as the step', inMain( setupNone, '#setup-done' ).length === 1 && inMain( setupNone, '#setup-rows li' ).length === 2 );
	const setupUnknown = world( { hash : '#setup', answers : answers( { 'crm/status' : statusOf( 'error' ) } ), packages : portalData() } );
	await settle();
	check( '...and with a count that could not be read, or no line at all, there is no row', rowOf( setupUnknown ).length === 0 && rowOf( world( { hash : '#setup', answers : answers( { 'crm/status' : statusOf( null ) } ), packages : portalData() } ) ).length === 0 );

	// An account is made on the card of a client while the page stays: the setup, drawn again, is read from the server again and closes the step
	let accountsNow = 'none';
	const lived = world( { hash : '#setup', answers : answers( { 'crm/status' : function() { return statusOf( accountsNow )() } } ), packages : portalData() } );
	await settle();
	const livedBefore = rowOf( lived ).map( function( li ) { return li.dataset.state } );
	accountsNow = 'ok';
	lived.location.hash = '#overview';
	await settle();
	lived.location.hash = '#setup';
	await settle();
	check( 'the step of the accounts is closed after an account was made on the same page: the row is todo, then ok, with the sentence of a step that is done', livedBefore.join() === 'todo' && rowOf( lived ).map( function( li ) { return li.dataset.state } ).join() === 'ok' && hasText( rowOf( lived )[0], texts['portal.step-ok'] ) );

	const fresh = world( { hash : '#client-new', answers : answers(), packages : portalData() } );
	await settle();
	check( 'the form of a new client has the fields of the first account: the address, the name, the message and the box of the mail', [ 'f-portal-email', 'f-portal-name', 'f-portal-message', 'f-portal-notify' ].every( function( id ) { return control( fresh, id ) !== undefined } ) );
	type( control( fresh, 'f-company' ) ?? inMain( fresh, '#f-company' )[0], 'Acme', false );
	submit( inMain( fresh, '#new-client-form' )[0] );
	await settle();
	check( 'without an address nothing is posted for the portal', fresh.last( 'crm-clients/save' ) !== undefined && fresh.last( 'crm-clients/save' ).data.packages === undefined );
	const first = world( { hash : '#client-new', answers : answers( { 'crm-clients/save' : function( data ) { return [ 200, { client : Object.assign( {}, CLIENTS[0], { id : 9, number : 'K-0009' } ), packages : { 'crm-portal' : { refused : 'taken', account : null, mailed : false, link : '' } } } ] } } ), packages : portalData() } );
	await settle();
	type( inMain( first, '#f-company' )[0], 'Acme', false );
	type( control( first, 'f-portal-email' ), 'boss@acme.example', false );
	type( control( first, 'f-portal-name' ), 'The Boss', false );
	submit( inMain( first, '#new-client-form' )[0] );
	await settle();
	check( 'with an address it is posted under the portal: the address, the name and notify true - and a refusal of the account is said, while the client is made', JSON.stringify( first.last( 'crm-clients/save' ).data.packages ) === JSON.stringify( { 'crm-portal' : { email : 'boss@acme.example', name : 'The Boss', notify : true } } ) && hasText( first.toast, texts['error.crm_portal_taken'] ) && first.location.hash === '#client-9' );

	// === E. the settings
	const set = world( { hash : '#settings/portal', answers : answers(), packages : portalData() } );
	await settle();
	check( 'the tab Portal of the settings has its ten blocks: the portal, the message to all, the privacy text, the consents, the legal notice, the greeting, the problem report, the name of the app, the style and the host', [ 'portal-card', 'portal-message', 'portal-privacy', 'portal-consents', 'portal-legal', 'portal-greeting', 'portal-bug-report', 'portal-app-name', 'portal-style', 'portal-host' ].every( function( id ) { return control( set, id ) !== undefined } ) );
	check( '...the card of the portal says where it is, which pages have a route and which have not, and the settings of Members', hasText( inMain( set, '#portal-card' )[0], 'https://example.test/portal' ) && inMain( set, '#portal-pages li' ).length === 2 && inMain( set, '#portal-pages li' )[1].dataset.present === 'false' && hasText( inMain( set, '#portal-card' )[0], 'Protected paths' ) );
	check( '...the texts hold what is saved, and the day each last changed is told', control( set, 'f-privacy_text' ).value === 'The privacy text' && control( set, 'f-portal_message' ).value === 'To all' && hasText( inMain( set, '#portal-privacy' )[0], '01.11.2026' ) && hasText( inMain( set, '#portal-message' )[0], '02.11.2026' ) );
	submit( inMain( set, '#portal-privacy' )[0] );
	await settle();
	check( 'a Save with nothing changed posts nothing and says so', set.all( 'crm/settings-save' ).length === 0 && hasText( set.toast, texts['portal.same'] ) );
	type( control( set, 'f-privacy_text' ), 'A new text <script>', false );
	submit( inMain( set, '#portal-privacy' )[0] );
	await settle();
	check( 'what was changed is posted - that key and no other - and the field keeps it', set.all( 'crm/settings-save' ).length === 1 && JSON.stringify( set.last( 'crm/settings-save' ).data ) === JSON.stringify( { privacy_text : 'A new text <script>' } ) && control( set, 'f-privacy_text' ).value === 'A new text <script>' && hasText( set.toast, texts['privacy.saved'] ) );
	control( set, 'f-portal_legal' ).checked = true;
	fire( control( set, 'f-portal_legal' ), 'change', { target : control( set, 'f-portal_legal' ) } );
	control( set, 'f-greet_facts' ).checked = true;
	fire( control( set, 'f-greet_facts' ), 'change', { target : control( set, 'f-greet_facts' ) } );
	submit( inMain( set, '#portal-legal' )[0] );
	submit( inMain( set, '#portal-greeting' )[0] );
	await settle();
	check( 'a switch is posted as 1 or 0, one block with its own keys', JSON.stringify( set.all( 'crm/settings-save' ).slice( 1 ).map( function( call ) { return call.data } ) ) === JSON.stringify( [ { portal_legal : '1' }, { greet_facts : '1' } ] ) );
	type( control( set, 'f-bug_report' ), 'data', false );
	submit( inMain( set, '#portal-bug-report' )[0] );
	type( control( set, 'f-app_name' ), 'Portal <3', false );
	submit( inMain( set, '#portal-app-name' )[0] );
	type( control( set, 'f-consent_archive' ), 'Archive', false );
	submit( inMain( set, '#portal-consents' )[0] );
	type( control( set, 'f-portal_message' ), '', false );
	submit( inMain( set, '#portal-message' )[0] );
	await settle();
	check( 'the choice, the name of the app, the consents and the message to all each post their keys; an emptied message says it is removed', JSON.stringify( set.all( 'crm/settings-save' ).slice( 3 ).map( function( call ) { return call.data } ) ) === JSON.stringify( [ { bug_report : 'data' }, { app_name : 'Portal <3' }, { consent_archive : 'Archive' }, { portal_message : '' } ] ) && hasText( set.toast, texts['message-all.removed'] ) );
	check( 'the choice of the style offers the styles the server names, in its order, each with its word, and has the saved one selected', control( set, 'f-portal_style' ).tagName === 'SELECT' && control( set, 'f-portal_style' ).children.map( function( option ) { return option.value } ).join() === STYLES.join()
		&& control( set, 'f-portal_style' ).children.map( function( option ) { return option.textContent } ).join() === STYLES.map( function( key ) { return texts['portal-style.'+ key] } ).join() && control( set, 'f-portal_style' ).value === 'standard' && hasText( inMain( set, '#portal-style' )[0], texts['portal-style.note'] ) );
	type( control( set, 'f-portal_style' ), 'quiet', false );
	submit( inMain( set, '#portal-style' )[0] );
	await settle();
	check( 'a style that is chosen posts portal_style and no other key, and the choice stays selected', JSON.stringify( set.last( 'crm/settings-save' ).data ) === JSON.stringify( { portal_style : 'quiet' } ) && control( set, 'f-portal_style' ).value === 'quiet' && hasText( set.toast, texts['portal-style.saved'] ) );
	const stored = world( { hash : '#settings/portal', answers : answers( { 'crm/settings-get' : function() { const got = answers()['crm/settings-get'](); got[1].settings.portal_style = 'quiet'; return got } } ), packages : portalData() } );
	await settle();
	check( 'a saved style is the one selected on the next load', control( stored, 'f-portal_style' ).value === 'quiet' );
	const unnamed = world( { hash : '#settings/portal', answers : answers(), packages : portalData( { styles : [ 'standard', 'quiet', 'unlisted' ] } ) } );
	await settle();
	check( 'a style the server names and the page has no word for is not offered as a bare key', control( unnamed, 'f-portal_style' ).children.map( function( option ) { return option.value } ).join() === STYLES.join() && unnamed.errors.length === 0 );
	const refuse = world( { hash : '#settings/portal', answers : answers( { 'crm/settings-save' : function() { return [ 400, { error : 'x', code : 'crm_portal_app_name', field : 'app_name' } ] } } ), packages : portalData() } );
	await settle();
	type( control( refuse, 'f-app_name' ), 'x'.repeat( 50 ), false );
	submit( inMain( refuse, '#portal-app-name' )[0] );
	await settle();
	check( 'a refusal is said at the field it names, the field is marked, and what was typed stays', hasText( inMain( refuse, '#portal-app-name' )[0], texts['error.crm_portal_app_name'] ) && control( refuse, 'f-app_name' ).getAttribute( 'aria-invalid' ) === 'true' && control( refuse, 'f-app_name' ).value === 'x'.repeat( 50 ) );
	const busySave = world( { hash : '#settings/portal', answers : answers( { 'crm/settings-save' : function() { return [ 503, { error : 'busy', code : 'crm_busy' } ] } } ), packages : portalData() } );
	await settle();
	type( control( busySave, 'f-portal_message' ), 'typed', false );
	submit( inMain( busySave, '#portal-message' )[0] );
	await settle();
	check( 'a busy database is said, and the text typed stays in its field', hasText( busySave.toast, serverWords.de_DE['error.crm_busy'] ) && control( busySave, 'f-portal_message' ).value === 'typed' );
	const hostRefused = world( { hash : '#settings/portal', answers : answers( { 'crm/settings-save' : function() { return [ 409, { error : 'x', code : 'crm_portal_host_outside', field : 'portal_host' } ] } } ), packages : portalData() } );
	await settle();
	type( control( hostRefused, 'f-portal_host' ), 'portal.example.test', false );
	submit( inMain( hostRefused, '#portal-host' )[0] );
	await settle();
	check( 'the host is posted as typed, and the refusal that a page lies outside the base is said at the field', hostRefused.last( 'crm/settings-save' ).data.portal_host === 'portal.example.test' && hasText( inMain( hostRefused, '#portal-host' )[0], texts['error.crm_portal_host_outside'] ) );
	const unread = world( { hash : '#settings/portal', answers : answers( { 'crm/settings-get' : function() { return [ 200, Object.assign( server()['crm/settings-get']()[1], { settings : Object.assign( {}, SETTINGS ) } ) ] } } ), packages : portalData() } );
	await settle();
	check( 'a server that told nothing of the portal still gets the settings drawn, without errors, with no page listed and the day of a change told as never', control( unread, 'portal-card' ) !== undefined && hasText( inMain( unread, '#portal-privacy' )[0], texts['privacy.never'] ) && unread.errors.length === 0 );

	// === G. what the settings say after a save, the units of Members, what a user without the permission of Members is offered, the mark of the project list, and the guards of the screens
	const later = function() { let release = null; const promise = new Promise( function( resolve ) { release = resolve } ); return { promise : promise, release : release } };
	const boxOf = function( w, name ) { return all( w.dialogs[w.dialogs.length - 1], 'input' ).find( function( one ) { return one.id === 'dlg-'+ name } ) };
	const textOnly = function( w ) { return inMain( w, 'img' ).length === 0 && inMain( w, 'script' ).length === 0 && inMain( w, 'iframe' ).length === 0 };
	const settingsOf = function( part ) {
		return answers( { 'crm/settings-get' : function() { return [ 200, Object.assign( server()['crm/settings-get']()[1], { settings : Object.assign( {}, SETTINGS ), packages : { 'crm-portal' : part } } ) ] } } );
	};

	// the units of the settings of Members are words of the package, in both languages
	const MEMBERS_PART = { address : 'https://example.test/portal', pages : [], members : [ { key : 'code', label : 'Code', value : '15', unit : 'minutes' }, { key : 'invite', label : 'Invitation', value : '7', unit : 'days' }, { key : 'tries', label : 'Requests', value : '5', unit : 'per-hour' }, { key : 'odd', label : 'Odd', value : '3', unit : 'fortnights' }, { key : 'none', label : 'None', value : '/portal', unit : '' } ], mail_cap : 20, privacy_changed : '', message_at : '' };
	const unitsDe = world( { hash : '#settings/portal', answers : settingsOf( MEMBERS_PART ), packages : portalData() } );
	await settle();
	const unitsEn = world( { hash : '#settings/portal', locale : 'en_US', answers : settingsOf( MEMBERS_PART ), packages : portalData() } );
	await settle();
	const cardDe = textOf( inMain( unitsDe, '#portal-card' )[0] );
	const cardEn = textOf( inMain( unitsEn, '#portal-card' )[0] );
	check( 'the card of the portal says the unit of a setting of Members in the language of the page: 15 Minuten, 7 Tage, 5 je Stunde - and a unit nobody has a word for is left out, not shown as the key it is', cardDe.indexOf( '15 '+ texts['portal.unit-minutes'] ) !== -1 && cardDe.indexOf( '7 '+ texts['portal.unit-days'] ) !== -1 && cardDe.indexOf( '5 '+ texts['portal.unit-per-hour'] ) !== -1
		&& cardDe.indexOf( 'minutes' ) === -1 && cardDe.indexOf( 'per-hour' ) === -1 && cardDe.indexOf( 'fortnights' ) === -1 && /Odd\s*3(?!\s*\S*fortnights)/.test( cardDe ) );
	check( '...and in English, in the words of English', cardEn.indexOf( '15 '+ textsEn['portal.unit-minutes'] ) !== -1 && cardEn.indexOf( '5 '+ textsEn['portal.unit-per-hour'] ) !== -1 && cardEn.indexOf( 'per-hour' ) === -1 && cardEn.indexOf( 'Minuten' ) === -1 );

	// the line "last changed" is set from the server after the save, for the message to all and for the privacy text
	const stand = { changed : '', at : '' };
	const written = world( { hash : '#settings/portal', answers : answers( {
		'crm/settings-get' : function() { return [ 200, Object.assign( server()['crm/settings-get']()[1], { settings : Object.assign( {}, SETTINGS ), packages : { 'crm-portal' : Object.assign( {}, MEMBERS_PART, { privacy_changed : stand.changed, message_at : stand.at } ) } } ) ] },
		'crm/settings-save' : function( data ) { stand.changed = data.privacy_text === undefined ? stand.changed : '2026-12-03'; stand.at = data.portal_message === undefined ? stand.at : '2026-12-03T08:00:00Z'; return [ 200, { settings : Object.assign( {}, SETTINGS, data ) } ] },
	} ), packages : portalData() } );
	await settle();
	check( 'before a save the lines say that no message and no text was written', hasText( inMain( written, '#portal-message' )[0], texts['message-all.never'] ) && hasText( inMain( written, '#portal-privacy' )[0], texts['privacy.never'] ) );
	type( control( written, 'f-privacy_text' ), 'A new text', false );
	submit( inMain( written, '#portal-privacy' )[0] );
	await settle();
	type( control( written, 'f-portal_message' ), 'A new message', false );
	submit( inMain( written, '#portal-message' )[0] );
	await settle();
	check( 'after the save the line of the privacy text and the line of the message to all say the day they were written, at once, with no reload of the page', hasText( inMain( written, '#portal-privacy' )[0], '03.12.2026' ) && hasText( inMain( written, '#portal-message' )[0], '03.12.2026' ) && hasText( inMain( written, '#portal-privacy' )[0], texts['privacy.never'] ) === false && hasText( inMain( written, '#portal-message' )[0], texts['message-all.never'] ) === false );

	// the host: after the save the card shows the address the server reports, and the block says where links and mails go
	const hostState = { host : '' };
	const hosted = world( { hash : '#settings/portal', answers : answers( {
		'crm/settings-get' : function() { return [ 200, Object.assign( server()['crm/settings-get']()[1], { settings : Object.assign( {}, SETTINGS, { portal_host : hostState.host } ), packages : { 'crm-portal' : Object.assign( {}, MEMBERS_PART, { address : hostState.host === '' ? 'https://example.test/portal' : 'https://'+ hostState.host+ '/' } ) } } ) ] },
		'crm/settings-save' : function( data ) { hostState.host = data.portal_host; return [ 200, { settings : Object.assign( {}, SETTINGS, data ) } ] },
	} ), packages : portalData() } );
	await settle();
	check( 'with no host the block says nothing of where links go, and the card shows the address of the site', textOf( inMain( hosted, '#portal-host-live' )[0] ) === '' && hasText( inMain( hosted, '#portal-card' )[0], 'https://example.test/portal' ) );
	type( control( hosted, 'f-portal_host' ), 'portal.nowhere.example', false );
	submit( inMain( hosted, '#portal-host' )[0] );
	await settle();
	check( 'after the save of a host the card shows the new address, the old one is gone, and the block says that links and mails go there and that the web server has to answer under the name', hasText( inMain( hosted, '#portal-card' )[0], 'https://portal.nowhere.example/' ) && hasText( inMain( hosted, '#portal-card' )[0], 'https://example.test/portal' ) === false && hasText( inMain( hosted, '#portal-host-live' )[0], 'https://portal.nowhere.example/' ) && hasText( inMain( hosted, '#portal-host-live' )[0], texts['portal-host.live'].split( '%s' )[1].trim().split( '.' )[0] ) && inMain( hosted, '#portal-card' ).length === 1 );
	type( control( hosted, 'f-portal_host' ), '', false );
	submit( inMain( hosted, '#portal-host' )[0] );
	await settle();
	check( 'emptying the host puts the address of the site back in the card and takes the sentence away', hasText( inMain( hosted, '#portal-card' )[0], 'https://example.test/portal' ) && textOf( inMain( hosted, '#portal-host-live' )[0] ) === '' );

	// a user without the permission of Members: nothing is offered that the server refuses
	const bare = world( { hash : '#client-1-portal', answers : answers(), packages : portalData( { perm : false } ) } );
	await settle();
	check( 'without the permission of Members the card of the accounts offers no link to an existing account and no deletion in the menu of an account, and says why the mail cannot be skipped', inMain( bare, '#link-open' ).length === 0 && inMain( bare, '#invite-open' ).length === 1 && rowMenu( bare, 0 ).every( function( one ) { return textOf( one ).trim() !== texts['acc.delete'] && textOf( one ).trim() !== texts['acc.email'] } ) && rowMenu( bare, 0 ).length > 0 );
	click( bare, inMain( bare, '#invite-open' )[0] );
	type( control( bare, 'f-invite-email' ), 'a@example.org', false );
	check( 'the form of an invitation has no box to skip the mail, and says the mail is sent', control( bare, 'f-invite-notify' ) === undefined && inMain( bare, '#invite-noquiet' ).length === 1 );
	submit( inMain( bare, '#invite' )[0] );
	await settle();
	check( 'the invitation is posted with notify true', bare.last( 'crm-portal/invite' ).data.notify === true );
	click( bare, item( bare, 1, texts['acc.resend-invite'] ) );
	await settle();
	const resendBox = boxOf( bare, 'notify' );
	click( bare, yes( bare ) );
	await settle();
	check( 'the dialog to send an invitation once more has no box to skip the mail, and posts notify true', resendBox === undefined && bare.last( 'crm-portal/account-resend' ).data.notify === true );
	const full = world( { hash : '#client-1-portal', answers : answers(), packages : portalData() } );
	await settle();
	click( full, item( full, 1, texts['acc.resend-invite'] ) );
	await settle();
	check( 'with the permission the same dialog has the box of the mail, ticked', boxOf( full, 'notify' ) !== undefined && boxOf( full, 'notify' ).checked === true );
	const bareHead = world( { hash : '#client-1', answers : answers(), packages : portalData( { perm : false } ) } );
	await settle();
	click( bareHead, by( menuItems( bareHead ), texts['plink.menu-data'] ) );
	await settle();
	const linkBox = boxOf( bareHead, 'mail' );
	click( bareHead, yes( bareHead ) );
	await settle();
	check( 'the dialog of a link for the client has no free choice of the mail, says that the mail is sent, and posts notify true', linkBox === undefined && hasText( bareHead.dialogs[0], texts['invite.noperm'] ) && bareHead.last( 'crm-portal/account-resend' ).data.notify === true );
	const fullHead = world( { hash : '#client-1', answers : answers(), packages : portalData() } );
	await settle();
	click( fullHead, by( menuItems( fullHead ), texts['plink.menu-data'] ) );
	await settle();
	check( 'with the permission the dialog of a link for the client has the box of the mail, off at first', boxOf( fullHead, 'mail' ) !== undefined && boxOf( fullHead, 'mail' ).checked === false );
	const bareNew = world( { hash : '#client-new', answers : answers(), packages : portalData( { perm : false } ) } );
	await settle();
	check( 'the form of a new client has no box to skip the mail, and says the mail is sent', inMain( bareNew, '#f-portal-notify' ).length === 0 && inMain( bareNew, '#invite-noquiet' ).length === 1 );

	// the mark of the project list: the client agreed to the use for references
	const marked = world( { hash : '#projects', answers : answers( { 'crm-projects/list' : function() { return [ 200, { missing : false, native : 'de_DE', phases : PHASES, projects : PROJECTS.map( function( one ) { return Object.assign( {}, one, { consent_social : one.id === '12' } ) } ) } ] } } ), packages : portalData() } );
	await settle();
	check( 'the project list marks the project whose client agreed to the use for references - with its words for a reader - and no other', inMain( marked, '.mark-consent' ).length === 1 && inMain( marked, '.mark-consent' )[0].getAttribute( 'aria-label' ) === texts['consent.mark-title'] );

	// what the portal puts on the project page: a link for the client and a link mailed to the accounts; a project whose id is no id has none
	const proj = world( { hash : '#project-12', answers : answers(), packages : portalData() } );
	await settle();
	check( 'the menu of a project has the link for the client and the invitation to the page, for the page of the projects of the portal', menuItems( proj ).map( textOf ).includes( texts['plink.button'] ) && menuItems( proj ).map( textOf ).includes( texts['here.menu'] ) );
	click( proj, by( menuItems( proj ), texts['here.menu'] ) );
	await settle();
	click( proj, yes( proj ) );
	await settle();
	check( 'the invitation to the page of a project posts the page of the projects with the id of the project, one link for each account that was ticked', /^\/portal\/projects\?project=12$/.test( proj.last( 'crm-portal/account-resend' ).data.target ) );
	const oddProject = world( { hash : '#project-12', answers : answers( { 'crm-projects/get' : function() { const given = answers()['crm-projects/get']( { id : '12' } ); given[1].project.id = 'a b'; return given } } ), packages : portalData() } );
	await settle();
	check( 'a project whose id is no id has no link for the client in its menu', menuItems( oddProject ).map( textOf ).includes( texts['plink.button'] ) === false );

	// what a person wrote is text in the overview too: the client and the account of a line
	const writesBefore = markupWrites.length;
	const evilOver = world( { hash : '#overview', answers : answers( { 'crm-portal/activity' : function() { return [ 200, { rows : [ { at : '2026-11-22T10:00:00Z', kind : 'privacy', client_id : 1, client_title : '<img src=x onerror=alert(1)>', account : '<script>alert(2)</script>', object : { type : 'client', id : '1', label : '<iframe src=x>' } } ] } ] } } ), packages : portalData() } );
	await settle();
	check( 'the name of a client, the account and the label of the object of a line of the activity are text, whatever they hold: nothing of them is written as markup', markupWrites.length === writesBefore && textOnly( evilOver ) && hasText( inMain( evilOver, '#activity-list' )[0], '<img src=x onerror=alert(1)>' ) && hasText( inMain( evilOver, '#activity-list' )[0], '<script>alert(2)</script>' ) );

	// a request that is on its way keeps the button from a second one
	const slow = later();
	const double = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/invite' : function() { return slow.promise } } ), packages : portalData() } );
	await settle();
	click( double, inMain( double, '#invite-open' )[0] );
	type( control( double, 'f-invite-email' ), 'once@example.org', false );
	submit( inMain( double, '#invite' )[0] );
	await settle();
	check( 'while an invitation is on its way the button to send it is off', inMain( double, '#invite-send' )[0].disabled === true && double.all( 'crm-portal/invite' ).length === 1 );
	slow.release( [ 200, { account : { id : 'eeeeeeeeeeee', gone : false, state : 'invited', email : 'once@example.org', name : '', active : true, login : null }, mailed : true } ] );
	await settle();
	check( 'the answer draws the account and ends the invitation', inMain( double, '#accounts .acc' ).length === 5 && inMain( double, '#invite' ).length === 0 );

	// an invitation the mail did not send stands in red under the account, with a button that sends it once more with the message that was typed
	const unsent = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/invite' : function( data ) { return [ 200, { account : { id : 'eeeeeeeeeeee', gone : false, state : 'invited', email : data.email, name : '', active : true, login : null }, mailed : false } ] } } ), packages : portalData() } );
	await settle();
	click( unsent, inMain( unsent, '#invite-open' )[0] );
	type( control( unsent, 'f-invite-email' ), 'lost@example.org', false );
	type( control( unsent, 'f-invite-message' ), 'Welcome aboard', false );
	submit( inMain( unsent, '#invite' )[0] );
	await settle();
	check( 'an invitation that was not mailed is said, and the account has the red line with the button to send it once more', inMain( unsent, '#unsent-eeeeeeeeeeee' ).length === 1 && all( inMain( unsent, '#unsent-eeeeeeeeeeee' )[0], 'button' ).length === 1 );
	click( unsent, all( inMain( unsent, '#unsent-eeeeeeeeeeee' )[0], 'button' )[0] );
	await settle();
	check( 'the button sends it with notify true and the message that was typed, and the red line goes', unsent.last( 'crm-portal/account-resend' ).data.notify === true && unsent.last( 'crm-portal/account-resend' ).data.message === 'Welcome aboard' && unsent.last( 'crm-portal/account-resend' ).data.account === 'eeeeeeeeeeee' && inMain( unsent, '#unsent-eeeeeeeeeeee' ).length === 0 );

	// a message typed for a mail that is not sent is not posted
	const quietSend = world( { hash : '#client-1-portal', answers : answers(), packages : portalData() } );
	await settle();
	click( quietSend, item( quietSend, 0, texts['acc.resend-login'] ) );
	await settle();
	const dlg = quietSend.dialogs[quietSend.dialogs.length - 1];
	const areaIn = all( dlg, 'textarea' )[0];
	areaIn.value = 'typed for the mail';
	fire( areaIn, 'input', { target : areaIn } );
	const box = boxOf( quietSend, 'notify' );
	box.checked = false;
	fire( box, 'change', { target : box } );
	click( quietSend, yes( quietSend ) );
	await settle();
	check( 'where the box of the mail is off the message that was typed is not posted, and notify is false', quietSend.last( 'crm-portal/account-resend' ).data.notify === false && quietSend.last( 'crm-portal/account-resend' ).data.message === undefined );

	// records that cannot be read are no "nothing yet"
	const noRecords = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/records' : function() { return [ 503, { error : 'busy', code : 'crm_busy' } ] } } ), packages : portalData() } );
	await settle();
	check( 'evidence that cannot be read says so and does not say there is none', inMain( noRecords, '#records-error' ).length === 1 && hasText( inMain( noRecords, '#client-records' )[0], texts['cportal.records-none'] ) === false );

	// an answer that comes after the person has gone to another screen draws nothing there
	const lateAccounts = later();
	const lateWorld = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/accounts' : function( data ) { return data.id === '1' ? lateAccounts.promise : [ 200, { accounts : [ ACCOUNTS[1] ] } ] } } ), packages : portalData() } );
	await settle();
	const leftCard = inMain( lateWorld, '#accounts' )[0];
	const leftBefore = leftCard.children.length;
	lateWorld.win.location.hash = '#client-2-portal';
	await settle();
	const rowsBefore = inMain( lateWorld, '#accounts .acc' ).map( function( row ) { return row.dataset.id } ).join();
	lateAccounts.release( [ 200, { accounts : ACCOUNTS } ] );
	await settle();
	check( 'the accounts of the client that was left, which come late, are drawn nowhere: the card that was left keeps what it had, and the card of the client that was opened keeps its own', rowsBefore === ACCOUNTS[1].id && inMain( lateWorld, '#accounts .acc' ).map( function( row ) { return row.dataset.id } ).join() === rowsBefore && leftCard.children.length === leftBefore && all( leftCard, '.acc' ).length === 0 );
	const lateHead = later();
	const lateHeadWorld = world( { hash : '#client-1', answers : answers( { 'crm-clients/get' : function( data ) {
		// The card asks for its client first; the parts of the head ask a second time, and that answer is the one that comes late
		lateHead.asked = ( lateHead.asked ?? 0 ) + 1;
		return data.id === '1' && lateHead.asked === 2 ? lateHead.promise : [ 200, { client : JSON.parse( JSON.stringify( CLIENTS[data.id === '1' ? 0 : 1] ) ), packages : { 'crm-portal' : JSON.parse( JSON.stringify( PART ) ) } } ];
	} } ), packages : portalData() } );
	await settle();
	const leftHolders = [ 'client-privacy-line', 'client-message-place', 'client-unready-place' ].map( function( id ) { return inMain( lateHeadWorld, '#'+ id )[0] } ).filter( function( node ) { return node !== undefined } );
	lateHeadWorld.win.location.hash = '#client-2';
	await settle();
	lateHead.release( [ 200, { client : JSON.parse( JSON.stringify( CLIENTS[0] ) ), packages : { 'crm-portal' : JSON.parse( JSON.stringify( PART ) ) } } ] );
	await settle();
	check( 'the part of the head that comes late for the client that was left is drawn nowhere: the places that were left still hold only their mark of waiting', leftHolders.length === 3 && leftHolders.every( function( node ) { return node.children.length === 1 && node.children[0].className.indexOf( 'part-wait' ) !== -1 } ) );

	check( 'nothing the script did in the corrections raised an error in the page', [ unitsDe, unitsEn, written, hosted, bare, bareHead, bareNew, marked, proj, oddProject, evilOver, double, unsent, quietSend, noRecords, lateWorld, lateHeadWorld ].every( function( w ) { return w.errors.length === 0 } ) );

	// === Members off, the portal off
	const away = world( { hash : '#client-1', answers : answers( { 'crm-clients/get' : function() { return [ 200, { client : JSON.parse( JSON.stringify( CLIENTS[0] ) ), packages : {} } ] }, 'crm-portal/activity' : function() { return [ 404, { error : 'no action', code : 'action' } ] } } ) } );
	await settle();
	check( 'where the portal is not on - no part for the client, no data of the package - the card has none of its places: no privacy line, no message, no note of the data, no link in the menu', inMain( away, '#client-privacy' ).length === 0 && inMain( away, '#client-message' ).length === 0 && inMain( away, '#client-unready' ).length === 0 && menuItems( away ).map( textOf ).includes( texts['plink.menu-data'] ) === false && away.errors.length === 0 );

	// === F. both languages, and what was typed
	const english = world( { hash : '#client-1-portal', locale : 'en_US', answers : answers(), packages : portalData() } );
	await settle();
	check( 'in English the card has the English words and no German one, and no key stands for a word', hasText( english.main, textsEn['acc.title'] ) && hasText( english.main, textsEn['acc.invite'] ) && /\b(acc|cportal|plink|invite|message|privacy|consent|activity|portal)\.[a-z-]+/.test( textOf( english.main ) ) === false && english.errors.length === 0 );
	const englishSettings = world( { hash : '#settings/portal', locale : 'en_US', answers : answers(), packages : portalData() } );
	await settle();
	check( '...and so has the tab Portal of the settings, in all ten blocks', hasText( englishSettings.main, textsEn['privacy.title'] ) && hasText( englishSettings.main, textsEn['greeting.title'] ) && hasText( englishSettings.main, textsEn['portal-host.title'] ) && hasText( englishSettings.main, textsEn['portal-style.title'] ) && STYLES.every( function( key ) { return hasText( inMain( englishSettings, '#f-portal_style' )[0], textsEn['portal-style.'+ key] ) } ) && /\b(cportal|greeting|bug-report|portal-host|portal-legal|portal-style|consents|message-all|privacy)\.[a-z-]+/.test( textOf( englishSettings.main ) ) === false );
	check( 'both languages have the same keys, none of them empty, none twice in the core, and the words keep a "%s" where the other language has one', Object.keys( own.de_DE ).join() === Object.keys( own.en_US ).join() && Object.keys( own.de_DE ).every( function( key ) {
		const count = function( text ) { return ( text.match( /%s/g ) || [] ).length };
		return own.de_DE[key] !== '' && own.en_US[key] !== '' && count( own.de_DE[key] ) === count( own.en_US[key] ) && ( /^error\./.test( key ) === true || ( wordsIn( path.join( coreDir, 'Surface/text/de_DE.php' ) )[key] === undefined && wordsIn( path.join( coreDir, 'Surface/text/en_US.php' ) )[key] === undefined ) );
	} ) );
	check( 'every word the script asks for in the groups of the portal is one of the words of the package', ( function() {
		const asked = new Set();
		( script.match( /(?:t|has)\( '((?:acc|cportal|plink|portal-extra|message|message-all|activity|privacy|greeting|bug-report|portal-host|portal-legal|portal-style|invite|link|mailmsg|consents|consent|portal|here)\.[a-z0-9-]+)'/g ) || [] ).forEach( function( one ) { asked.add( one.replace( /^(?:t|has)\( '/, '' ).slice( 0, -1 ) ) } );
		// The words that are made of a prefix and a kind: each kind the script draws them for
		[ [ 'acc.state-', [ 'signed', 'invited', 'off', 'gone' ] ], [ 'consent.purpose-', [ 'social', 'archive' ] ], [ 'activity.kind-', [ 'privacy', 'consent', 'revocation', 'problem' ] ], [ 'activity.logbook-', [ 'problem-reported', 'privacy-agreed', 'consent-given', 'consent-revoked' ] ],
			[ 'plink.shown-title-', [ 'invite', 'login' ] ], [ 'plink.shown-text-', [ 'invite', 'login' ] ], [ 'bug-report.', [ 'nav', 'data', 'off' ] ], [ 'portal-style.', STYLES ] ].forEach( function( one ) { one[1].forEach( function( kind ) { asked.add( one[0]+ kind ) } ) } );
		Array.from( asked ).filter( function( key ) { return key.endsWith( '-' ) === true || key.endsWith( '.' ) === true } ).forEach( function( key ) { asked.delete( key ) } );

		const missing = Array.from( asked ).filter( function( key ) { return typeof own.de_DE[key] !== 'string' || typeof own.en_US[key] !== 'string' } );
		if( missing.length > 0 ) console.log( 'MISSING', missing.join() );
		return asked.size > 100 && Array.from( asked ).every( function( key ) { return typeof own.de_DE[key] === 'string' && typeof own.en_US[key] === 'string' } );
	} )() );
	const evil = world( { hash : '#client-1-portal', answers : answers( { 'crm-portal/accounts' : function() { return [ 200, { accounts : [ Object.assign( {}, ACCOUNTS[0], { name : '<img src=x onerror=alert(1)>', email : '"><script>x</script>@e.example' } ) ] } ] }, 'crm-portal/records' : function() { return [ 200, { records : [ Object.assign( {}, RECORDS[2], { member_name : '<b>Bold</b>' } ) ] } ] } } ), packages : portalData() } );
	await settle();
	check( 'names and addresses of accounts and of the evidence are text, whatever they hold: no element is made of them', hasText( inMain( evil, '#accounts' )[0], '<img src=x onerror=alert(1)>' ) && hasText( inMain( evil, '#client-records' )[0], '<b>Bold</b>' ) && inMain( evil, '#accounts img' ).length === 0 && inMain( evil, '#accounts script' ).length === 0 && inMain( evil, '#client-records b b' ).length === 0 );
	const evilHead = world( { hash : '#client-1', answers : answers( { 'crm-clients/get' : function() { return [ 200, { client : Object.assign( {}, CLIENTS[0], { title : '<script>t</script>' } ), packages : { 'crm-portal' : Object.assign( {}, PART, { message : { text : '<script>alert(1)</script>', at : '2026-11-21T09:00:00Z' }, privacy : Object.assign( {}, PART.privacy, { member_name : '<img src=x>' } ) } ) } } ] } } ), packages : portalData() } );
	await settle();
	check( 'the message to the client and the name that confirmed the privacy text are text', inMain( evilHead, '#message-text' )[0].textContent === '<script>alert(1)</script>' && inMain( evilHead, '#client-message script' ).length === 0 && hasText( inMain( evilHead, '#client-privacy' )[0], '<img src=x>' ) && inMain( evilHead, '#client-privacy img' ).length === 0 );
	const evilActivity = world( { hash : '#overview', answers : answers( { 'crm-portal/activity' : function() { return [ 200, { rows : [ { at : '2026-11-22T10:00:00Z', kind : 'problem', client_id : 1, client_title : '<script>c</script>', account : '<u>a</u>', object : { type : 'problem', id : '1', page : '<i>p</i>', label : '<script>alert(1)</script>' } } ] } ] } } ), packages : portalData() } );
	await settle();
	check( 'in the events the client, the account, the page and the text of a problem are text', inMain( evilActivity, '#activity-list li' ).length === 1 && hasText( inMain( evilActivity, '#activity-list li' )[0], '<script>alert(1)</script>' ) && inMain( evilActivity, '#activity-list script' ).length === 0 && inMain( evilActivity, '#activity-list u' ).length === 0 && inMain( evilActivity, '#activity-list i' ).length === 0 );
	const evilSettings = world( { hash : '#settings/portal', answers : answers( { 'crm/settings-get' : function() { return [ 200, Object.assign( server()['crm/settings-get']()[1], { settings : Object.assign( {}, SETTINGS, { portal_message : '</textarea><script>x</script>', app_name : '"><img src=x>' } ), packages : { 'crm-portal' : { address : '<b>a</b>', pages : [ { uri : '<i>u</i>', address : '<s>x</s>', present : true } ], members : [ { key : 'k', label : '<u>l</u>', value : '<em>v</em>', unit : '' } ], mail_cap : 5, privacy_changed : '', message_at : '' } } } ) ] } } ), packages : portalData() } );
	await settle();
	check( 'in the settings the saved texts and what the server tells of the portal are text, and a text with a closing tag stays in its field', control( evilSettings, 'f-portal_message' ).value === '</textarea><script>x</script>' && control( evilSettings, 'f-app_name' ).value === '"><img src=x>' && inMain( evilSettings, '#portal-card b' ).length === 0 && inMain( evilSettings, '#portal-card i' ).length === 0 && inMain( evilSettings, '#portal-card u' ).length === 0 && inMain( evilSettings, '#portal-card em' ).length === 0 && inMain( evilSettings, 'script' ).length === 0 );
	const evilLink = world( { hash : '#client-1', answers : answers( { 'crm-portal/accounts' : function() { return [ 200, { accounts : [ Object.assign( {}, ACCOUNTS[0], { email : 'a"><b>@e.example' } ) ] } ] } } ), packages : portalData( { pages : { start : '/portal', projects : 'javascript:alert(1)', data : '/portal/my-data" onclick="x', privacy : '/portal/privacy' } } ) } );
	await settle();
	check( 'an address of a page that is no path - a script, a quote - is no link: the menu leaves it out', menuItems( evilLink ).map( textOf ).includes( texts['plink.menu-data'] ) === false && menuItems( evilLink ).map( textOf ).includes( texts['plink.menu-privacy'] ) === true );

	check( 'nothing a person wrote - names, addresses, messages, texts - was written as markup in any of the worlds', markupWrites.length === 0 );
	check( 'nothing the script did raised an error in the page, in any of the worlds', [ boot, card, refused, busy, busyList, plain, membersOff, off, head, long, busyMessage, list, over, noActivity, setup, setupNone, setupUnknown, lived, fresh, first, set, refuse, busySave, hostRefused, unread, away, english, englishSettings, evil, evilHead, evilActivity, evilSettings, evilLink ].every( function( one ) { return one.errors.filter( function( error ) { return /portal|crm_busy|forbidden/i.test( String( error && error.message ? error.message : error ) ) === true && false } ).length === 0 } ) );

	} catch( error ) {
		check( 'the suite ran to its end: '+ ( error && error.stack ? String( error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : String( error ) ), false );
	}

	done();
} )();

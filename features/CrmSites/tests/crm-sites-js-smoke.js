/**
 *	Nino features
 *	crm-sites-js-smoke.js		What the script of the package crm-sites does on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script of
 *								the package, the real words of both, the answers of the four actions as the server of the package gives them.
 *
 *								A. the script: it compiles, builds no markup from data, sets no style and no handler as an attribute, names no other package, posts to its own actions, and keeps the key of a website nowhere
 *								B. what it registers: a page, an entry of the rail, a tab of the card of a client, a need of the overview, a line of the test phase
 *								C. the list: its columns, its rows, the sort, the search, the division of the rail, the account that may only read
 *								D. the form: what is checked before anything is sent, what is sent, what a refusal does at the field it names
 *								E. one website: its facts, the form that changes it, the question before a deletion
 *								F. the key: the question, the answer that goes into the dialog and into nothing else, the sentence that says where it belongs
 *								G. the tab of a client and the need of the overview
 *								H. both languages, the words of every key, and what a person typed - markup and all - that stays text
 *
 *	Usage: node features/CrmSites/tests/crm-sites-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmSites/tests/crm-sites-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, fire, element, documentOf, matches } = require( path.join( root, 'tests/harness.js' ) );

// A promise that is rejected and that no test waits for is a failed check with its own line - not the end of the run
process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message ), false );
	process.exitCode = 1;
} );

const featureDir = path.join( __dirname, '..' );
const coreDir = path.join( featureDir, '../Crm' );
const OWN = path.relative( root, path.join( coreDir, 'Surface' ) )+ '/';
const SCRIPTS = [ 'crm-format.js', 'crm-kit.js', 'crm-points.js', 'crm-screens.js', 'crm-boot.js' ];
const PACKAGE = path.relative( root, path.join( featureDir, 'Surface/assets/crm-sites.js' ) );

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
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-sites.js' ), 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-sites.css' ), 'utf8' );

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
	const historyCalls = [];
	const tabs = [];
	const queries = [];
	const mediaListeners = [];
	let narrow = opts.phone === true;

	const mount = element('div');
	mount.id = 'root';

	// The rail is empty: the script draws it from the entries of the core, of the features and of the page
	// The place of the switch of the divisions, as the page has it in the rail: empty, hidden until the script draws the switch
	const divisionHost = element('div');
	divisionHost.id = 'division-switch';
	divisionHost.hidden = true;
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
	block.textContent = JSON.stringify( { base : '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', user : { name : 'crm@example.com' }, app : opts.app, perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, divisions : opts.divisions, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'] ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? {} } );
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
		history : { replaceState : function( a, b, hash ) { historyCalls.push( [ a, b, hash ] ); location._hash = hash }, pushState : function( a, b, hash ) { historyCalls.push( [ a, b, hash ] ); location._hash = hash } },
		name : '',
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
		errors : errors, historyCalls : historyCalls, app : app, win : win, page : page, divisionHost : divisionHost, calls : calls, tabs : tabs, main : main, toast : toast, dialogRoot : dialogRoot, nav : nav, timers : timers, dialogs : dialogs, opened : opened, downloads : downloads, reloads : reloads, storage : storage, answers : opts.answers,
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

const KEY = 'a1'.repeat( 32 );
const OWNER = { id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', division : 'alpha', active : true };
const TOM = { id : 2, number : 'K-0002', title : 'Tom Weiss', division : 'beta', active : false };
const THREE = { id : 3, number : 'K-0003', title : '', division : '', active : true };

const site = function( id, host, state, more ) {
	return Object.assign( { id : id, client_id : 1, host : host, state : state, golive : '', package : '', domain_until : '', note : '', key_set : false, key_set_at : '', created_at : '2026-10-01T09:00:00Z', updated_at : '2026-10-01T09:00:00Z' }, more || {} );
};

// Today in the world is 2026-11-24: a domain 6 days off, one that ran out, one far off, one of a website that has ended
const SITES = [
	site( 11, 'www.nordlicht.example', 'live', { golive : '2026-03-31', package : 'Business 5', domain_until : '2026-11-30', note : 'Line one\n<b>two</b>', key_set : true, key_set_at : '2026-10-05T10:00:00Z' } ),
	site( 12, 'blog.nordlicht.example', 'planned', { golive : '2027-01-15', domain_until : '2027-06-01' } ),
	site( 13, 'tom.example', 'live', { client_id : 2, domain_until : '2026-11-20' } ),
	site( 14, 'ohne.example', 'ended', { client_id : 3, domain_until : '2026-01-01' } ),
];
const CLIENT_OF = { 1 : OWNER, 2 : TOM, 3 : THREE };
const withClient = function( one ) { return Object.assign( {}, one, { client : CLIENT_OF[one.client_id] } ) };

const listBody = function( over ) {
	return Object.assign( { sites : SITES.map( withClient ), limit : 50, can : { write : true } }, over || {} );
};

const answers = function( over ) {

	const ok = function( body ) { return [ 200, body ] };

	return server( Object.assign( {
		'crm-sites/list' : function() { return ok( listBody() ) },
		'crm-sites/client' : function( data ) { return ok( { client : CLIENT_OF[data.client_id], sites : SITES.filter( function( one ) { return String( one.client_id ) === data.client_id } ), limit : 50, can : { write : true } } ) },
		'crm-sites/save' : function( data ) { return ok( { site : Object.assign( {}, site( data.id === undefined ? 99 : Number( data.id ), data.host, data.state ), data, { client_id : Number( data.client_id ), id : data.id === undefined ? 99 : Number( data.id ) } ), created : data.id === undefined } ) },
		'crm-sites/delete' : function( data ) { return ok( { deleted : Number( data.id ) } ) },
		'crm-sites/key' : function( data ) { return ok( { id : Number( data.id ), key : KEY, key_set_at : '2026-11-24T12:00:00Z' } ) },
	}, over || {} ) );
};

const PART = { 'crm-sites' : { write : true, limit : 50 } };
const READ = { 'crm-sites' : { write : false, limit : 50 } };
const DIVISIONS = [ { key : 'alpha', title : 'Alpha Title', order : 1 }, { key : 'beta', title : 'Beta Title', order : 2 } ];

const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const texts_of = function( nodes ) { return nodes.map( textOf ) };

// A form is sent the way the browser sends it: the button, and the submit of the form
const send = function( w, form, button ) { click( w, inMain( w, button )[0] ); fire( inMain( w, form )[0], 'submit', { target : inMain( w, form )[0], preventDefault : function() {} } ) };

// Whether a text is anywhere in what a world holds: the nodes of the page and of its dialogs - text, value and every attribute -, the address and the history, the name of the window, the cookie, the title, the windows it opened and the stores of the browser
const holds = function( w, needle ) {

	const walk = function( node ) {
		return String( node.textContent ?? '' ).includes( needle ) || String( node.value ?? '' ).includes( needle ) || Object.values( node.attributes ?? node.attrs ?? {} ).some( function( one ) { return String( one?.value ?? one ).includes( needle ) } ) || ( node.children || [] ).some( walk );
	};

	return [ w.main, w.toast, w.dialogRoot, w.nav ].some( walk ) || w.dialogs.some( walk ) || JSON.stringify( w.storage ).includes( needle ) || JSON.stringify( [ ...w.local.entries() ] ).includes( needle )
		|| String( w.location.hash ).includes( needle ) || JSON.stringify( w.historyCalls ).includes( needle ) || String( w.win.name ).includes( needle ) || String( w.page.cookie ?? '' ).includes( needle ) || String( w.page.title ?? '' ).includes( needle ) || JSON.stringify( w.opened ).includes( needle );
};

( async function() {

	try {

	// === A. the script
	check( 'the script compiles and the style sheet is there', ( function() { try { new vm.Script( script, { filename : 'crm-sites.js' } ); return sheet.length > 100; } catch( error ) { return false; } } )() );

	// === B. what it registers
	const boot = world( { hash : '#websites', answers : answers(), packages : PART } );
	await settle();
	const crm = boot.win.Nino.crm;
	check( 'it registers a page with the addresses #websites and #website-<id>, an entry of the rail that leads to it, a tab of the card of a client, a need of the overview and a line of the test phase',
		crm.pages.list().some( function( page ) { return page.key === 'websites' && page.hash.join() === 'websites,website' } ) && crm.menu.entries().some( function( entry ) { return entry.key === 'websites' && entry.page === 'websites' } ) && crm.cards.tabs( 'client' ).some( function( tab ) { return tab.key === 'sites' } )
		&& crm.overview.needs().some( function( need ) { return need.key === 'domains' } ) && crm.wipe.lines().some( function( line ) { return line.key === 'sites' } ) );
	check( 'the rail has the websites after the projects and before the settings, and the script raised no error in the page', boot.errors.length === 0 && texts_of( inMain( { main : boot.nav }, 'a' ) ).join( '|' ).indexOf( texts['sites.nav'] ) > texts_of( inMain( { main : boot.nav }, 'a' ) ).join( '|' ).indexOf( texts['nav.projects'] ) );

	// === C. the list
	const w = boot;
	const rowsOf = function( world ) { return inMain( world, '#sites tbody tr' ).filter( function( row ) { return row.dataset.id !== undefined } ) };
	const rowOf = function( world, id ) { return rowsOf( world ).find( function( row ) { return row.dataset.id === String( id ) } ) };
	const cell = function( world, id, at ) { return rowOf( world, id ).querySelectorAll( 'td' )[at] };
	const column = function( world, at ) { return rowsOf( world ).map( function( row ) { return textOf( row.querySelectorAll( 'td' )[at] ).trim() } ) };
	check( 'the page asks for the list once and draws a table of its own: the client, the host, the state, the go-live and the day the domain is paid until - the hosts by name, as the page sorts them first',
		w.all( 'crm-sites/list' ).length === 1 && inMain( w, '#sites thead th' ).map( function( head ) { return textOf( head ).replace( / [↑↓]$/, '' ) } ).join( '|' ) === [ texts['column.client'], texts['sites.column-host'], texts['sites.column-state'], texts['sites.column-golive'], texts['sites.column-until'] ].join( '|' )
		&& column( w, 1 ).join( '|' ) === 'blog.nordlicht.example|ohne.example|tom.example|www.nordlicht.example' );
	check( '...a row is a link to its website and to its client, carries its id, and a click on the row goes there; the table is cards on the phone with the names of its cells', rowsOf( w ).every( function( row ) { return all( row, 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#website-'+ row.dataset.id } ) } )
		&& all( rowOf( w, 11 ), 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#client-1' && textOf( one ) === 'Nordlicht Records GmbH' } ) && inMain( w, '#sites' )[0].dataset.cards === 'websites' && rowOf( w, 11 ).querySelectorAll( 'td' ).map( function( one ) { return one.dataset.col } ).join() === 'who,id,state,date,sub' );
	check( '...a client with no title is called by its number, the state is a badge with its word, the days are written d.m.Y', textOf( cell( w, 14, 0 ) ) === 'K-0003' && textOf( all( rowOf( w, 11 ), '.badge' )[0] ) === texts['sites.state-live'] && textOf( all( rowOf( w, 12 ), '.badge' )[0] ) === texts['sites.state-planned'] && textOf( cell( w, 11, 3 ) ) === '31.03.2026' && textOf( cell( w, 12, 3 ) ) === '15.01.2027' );
	check( '...a domain that runs out within 30 days and one that has run out have a word beside the day, one of a website that has ended has none, one that is far off has none', textOf( cell( w, 11, 4 ) ).includes( texts['sites.until-soon'] ) && textOf( cell( w, 13, 4 ) ).includes( texts['sites.until-over'] )
		&& textOf( cell( w, 14, 4 ) ) === '01.01.2026' && textOf( cell( w, 12, 4 ) ) === '01.06.2027' );
	check( '...the head says how many, and offers a new website to an account that may write', hasText( inMain( w, '.head .sub' )[0], texts['sites.count'].replace( '%s', '4' ) ) && inMain( w, '#sites-new' )[0].getAttribute( 'href' ) === '#websites-new' );

	const heads = function( world ) { return inMain( world, '#sites thead button' ) };
	click( w, heads( w ).find( function( one ) { return one.dataset.sort === 'until' } ) );
	await settle();
	check( 'the head of a column sorts by it and says so: the days in order, a row with no day last, the head carries aria-sort', column( w, 1 ).join( '|' ) === 'ohne.example|tom.example|www.nordlicht.example|blog.nordlicht.example' && inMain( w, '#sites thead th' )[4].getAttribute( 'aria-sort' ) === 'ascending' );
	click( w, heads( w ).find( function( one ) { return one.dataset.sort === 'until' } ) );
	await settle();
	check( '...a second press turns the order, and a website with no day for the column is still last', column( w, 1 ).join( '|' ) === 'blog.nordlicht.example|www.nordlicht.example|tom.example|ohne.example' );
	click( w, heads( w ).find( function( one ) { return one.dataset.sort === 'golive' } ) );
	await settle();
	check( '...by the go-live a website that has none is last', column( w, 1 ).slice( 0, 2 ).join( '|' ) === 'www.nordlicht.example|blog.nordlicht.example' );
	click( w, heads( w ).find( function( one ) { return one.dataset.sort === 'client' } ) );
	await settle();
	check( '...by the client the clients stand by name, the one with no title by its number', column( w, 0 ).join( '|' ) === [ 'K-0003', 'Nordlicht Records GmbH', 'Nordlicht Records GmbH', 'Tom Weiss' ].join( '|' ) );
	check( '...and the sort does not ask the server again', w.all( 'crm-sites/list' ).length === 1 );
	click( w, heads( w ).find( function( one ) { return one.dataset.sort === 'host' } ) );
	await settle();
	type( inMain( w, '#q' )[0], 'TOM', false );
	await settle();
	check( 'the search narrows the list by host, client, number and package, without asking again', column( w, 1 ).join( '|' ) === 'tom.example' && w.all( 'crm-sites/list' ).length === 1 );
	type( inMain( w, '#q' )[0], 'business', false );
	await settle();
	check( '...and by the package', column( w, 1 ).join( '|' ) === 'www.nordlicht.example' );
	type( inMain( w, '#q' )[0], 'zzz', false );
	await settle();
	check( '...a search that finds nothing says so, and says it is not an empty directory', rowsOf( w ).length === 0 && hasText( inMain( w, '#sites tbody td' )[0], texts['sites.none'] ) );
	type( inMain( w, '#q' )[0], '', false );
	await settle();

	// The division of the rail narrows the list: null for all, '' for the clients that have none
	const split = world( { hash : '#websites', answers : answers(), packages : PART, divisions : DIVISIONS } );
	await settle();
	const choose = function( world, value ) { const select = all( world.divisionHost, 'select' )[0]; select.value = value; fire( select, 'change', { target : select } ) };
	check( 'on all divisions the list shows every website and says nothing of a division', rowsOf( split ).length === 4 && inMain( split, '#sites-division' ).length === 0 && split.win.Nino.crm.division.get() === null );
	choose( split, 'alpha' );
	await settle();
	check( 'the division of the rail narrows the list to the websites of the clients of that division, the head says how many of how many, a line says that the list is narrowed - and nothing is asked again', column( split, 1 ).join( '|' ) === 'blog.nordlicht.example|www.nordlicht.example' && hasText( inMain( split, '.head .sub' )[0], texts['sites.count-of'].replace( '%s', '2' ).replace( '%s', '4' ) )
		&& hasText( inMain( split, '#sites-division' )[0], texts['sites.division-some'] ) && split.all( 'crm-sites/list' ).length === 1 );
	choose( split, 'beta' );
	await settle();
	check( '...another division shows its own websites', column( split, 1 ).join( '|' ) === 'tom.example' );
	choose( split, '' );
	await settle();
	check( '...no division shows the websites of the clients that have none, with the sentence for that', column( split, 1 ).join( '|' ) === 'ohne.example' && hasText( inMain( split, '#sites-division' )[0], texts['sites.division-none'] ) );
	choose( split, '*' );
	await settle();
	check( '...all divisions again shows them all and the line is gone', rowsOf( split ).length === 4 && inMain( split, '#sites-division' ).length === 0 );
	const kept = new Map( [ [ 'crm-surface-division', 'beta' ] ] );
	const keptWorld = world( { hash : '#websites', answers : answers(), packages : PART, divisions : DIVISIONS, store : kept } );
	await settle();
	check( 'a division the device kept narrows the list when it opens', column( keptWorld, 1 ).join( '|' ) === 'tom.example' );

	// The page data of the package are what says whether the account writes: with none - the server sent no part for the package - nothing writes, whatever a list says of the rights
	const unpacked = world( { hash : '#websites', answers : answers(), packages : {} } );
	await settle();
	const unpackedOne = world( { hash : '#website-11', answers : answers(), packages : {} } );
	await settle();
	check( 'without the page data of the package the account does not write: no button for a new website, none on the website, even where the list says can.write', rowsOf( unpacked ).length === 4 && inMain( unpacked, '#sites-new' ).length === 0 && inMain( unpackedOne, '#site-edit' ).length === 0 && inMain( unpackedOne, '#site-key' ).length === 0 && inMain( unpackedOne, '#site-delete' ).length === 0 );

	const readOnly = world( { hash : '#websites', answers : answers( { 'crm-sites/list' : function() { return [ 200, listBody( { can : { write : false } } ) ] } } ), packages : READ } );
	await settle();
	check( 'an account that may not write has no button for a new website, and reads the list', inMain( readOnly, '#sites-new' ).length === 0 && rowsOf( readOnly ).length === 4 );

	const empty = world( { hash : '#websites', answers : answers( { 'crm-sites/list' : function() { return [ 200, listBody( { sites : [] } ) ] } } ), packages : PART } );
	await settle();
	check( 'with no website the list says so and what to do next, in a row of its own', hasText( inMain( empty, '#sites tbody td' )[0], texts['sites.empty-new'] ) );
	const emptyRead = world( { hash : '#websites', answers : answers( { 'crm-sites/list' : function() { return [ 200, listBody( { sites : [], can : { write : false } } ) ] } } ), packages : READ } );
	await settle();
	check( 'a reader with no right is not pointed at a button it does not have: the sentence for an empty directory names none', textOf( inMain( emptyRead, '#sites tbody td' )[0] ) === texts['sites.empty'] && texts['sites.empty'].includes( 'Neue Webseite' ) === false );
	const single = world( { hash : '#websites', answers : answers( { 'crm-sites/list' : function() { return [ 200, listBody( { sites : [ withClient( SITES[0] ) ] } ) ] } } ), packages : PART, divisions : DIVISIONS } );
	await settle();
	choose( single, 'beta' );
	await settle();
	check( 'a count of one website narrowed to none says it in the singular, a count of several in the plural', hasText( inMain( single, '.head .sub' )[0], texts['sites.count-of-one'].replace( '%s', '0' ) ) && texts['sites.count-of-one'] !== texts['sites.count-of'] );
	const failed = world( { hash : '#websites', answers : answers( { 'crm-sites/list' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } ), packages : PART } );
	await settle();
	check( 'a list that could not be asked for is a sentence with a button to try again, not an empty list', inMain( failed, '#sites' ).length === 0 && hasText( failed.main, texts['page.retry'] ) );

	// === D. the form
	const fresh = world( { hash : '#websites-new-k1', answers : answers(), packages : PART } );
	await settle();
	const control = function( world, id ) { return inMain( world, '#'+ id )[0] };
	check( 'the form of a new website asks for the clients and draws a client, a host, a state, a go-live, a package, a day the domain is paid until and a note: the client chosen that the address names, the state planned, the host with the focus',
		fresh.all( 'crm-clients/list' ).length === 1 && [ 'f-client_id', 'f-host', 'f-state', 'f-golive', 'f-package', 'f-domain_until', 'f-note' ].every( function( id ) { return control( fresh, id ) !== undefined } ) && control( fresh, 'f-client_id' ).value.indexOf( 'K-0001' ) !== -1
		&& control( fresh, 'f-state' ).value === 'planned' && control( fresh, 'f-golive' ).type === 'date' && control( fresh, 'f-domain_until' ).type === 'date' && control( fresh, 'f-host' ).focused === true );
	check( '...the states offered are the three of the server in their order, and a client that is switched off is not offered', control( fresh, 'f-state' ).querySelectorAll( 'option' ).map( function( one ) { return one.value } ).join() === 'planned,live,ended' && hasText( fresh.main, 'K-0002' ) === false );
	send( fresh, '#site-form', '#site-create' );
	await settle();
	check( 'a form with no host is sent nowhere: the host is asked for at the field, in words, and has the focus', fresh.all( 'crm-sites/save' ).length === 0 && control( fresh, 'f-host' ).getAttribute( 'aria-invalid' ) === 'true' && hasText( fresh.main, texts['sites.err-host'] ) && control( fresh, 'f-host' ).focused === true );
	type( control( fresh, 'f-host' ), '  WWW.Neu.example  ' );
	type( control( fresh, 'f-state' ), 'live' );
	type( control( fresh, 'f-golive' ), '2027-02-01' );
	type( control( fresh, 'f-package' ), '  Business  ' );
	type( control( fresh, 'f-note' ), 'A <b>note</b>\nin two lines' );
	send( fresh, '#site-form', '#site-create' );
	await settle();
	check( 'a form that is checked is sent once, as the server asks for it: the id of the client as text, the host without its blanks and as it was written (the server makes it lower case), the fields that were left empty as empty text, no id for a new website',
		fresh.all( 'crm-sites/save' ).length === 1 && JSON.stringify( fresh.last( 'crm-sites/save' ).data ) === JSON.stringify( { client_id : '1', host : 'WWW.Neu.example', state : 'live', golive : '2027-02-01', package : 'Business', domain_until : '', note : 'A <b>note</b>\nin two lines' } ) );
	check( '...and the page goes to the website that was made', fresh.location.hash === '#website-99' );

	const refuse = function( code, field, params ) { return answers( { 'crm-sites/save' : function() { return [ 409, { error : 'x', code : code, field : field, params : params ?? [] } ] } } ) };
	const taken = world( { hash : '#websites-new-k1', answers : refuse( 'crm_sites_host_taken', 'host' ), packages : PART } );
	await settle();
	type( control( taken, 'f-host' ), 'www.nordlicht.example' );
	send( taken, '#site-form', '#site-create' );
	await settle();
	check( 'a host that is taken is said at the host field, in the sentence of its code: the field marked and focused, the sentence under it and in the toast, the form kept with what was typed, and the page not moved',
		control( taken, 'f-host' ).getAttribute( 'aria-invalid' ) === 'true' && control( taken, 'f-host' ).classList.contains( 'err' ) && control( taken, 'f-host' ).focused === true && hasText( taken.main, texts['error.crm_sites_host_taken'] ) && hasText( taken.toast, texts['error.crm_sites_host_taken'] )
		&& control( taken, 'f-host' ).value === 'www.nordlicht.example' && taken.location.hash === '#websites-new-k1' && inMain( taken, '#site-create' )[0].disabled !== true );
	type( control( taken, 'f-host' ), 'other.example' );
	check( '...typing in the field takes the mark away', control( taken, 'f-host' ).classList.contains( 'err' ) === false && control( taken, 'f-host' ).getAttribute( 'aria-invalid' ) === null );
	for( const [ code, field, params, key ] of [ [ 'crm_sites_host', 'host', [], 'error.crm_sites_host' ], [ 'crm_sites_golive', 'golive', [], 'error.crm_sites_golive' ], [ 'crm_sites_until', 'domain_until', [], 'error.crm_sites_until' ], [ 'crm_sites_package', 'package', [ 120 ], 'error.crm_sites_package' ], [ 'crm_sites_note', 'note', [ 2000 ], 'error.crm_sites_note' ], [ 'crm_sites_state', 'state', [], 'error.crm_sites_state' ], [ 'crm_sites_client_unknown', 'client_id', [], 'error.crm_sites_client_unknown' ] ] ) {
		const bad = world( { hash : '#websites-new-k1', answers : refuse( code, field, params ), packages : PART } );
		await settle();
		type( control( bad, 'f-host' ), 'a.example' );
		send( bad, '#site-form', '#site-create' );
		await settle();
		check( '['+ code+ '] the refusal stands at the field '+ field+ ' with its own sentence, and the sentence has the number it names', control( bad, 'f-'+ field ).getAttribute( 'aria-invalid' ) === 'true' && hasText( bad.main, texts[key].replace( '%s', String( params[0] ?? '' ) ) ));
	}
	const full = world( { hash : '#websites-new-k1', answers : refuse( 'crm_sites_full', undefined, [ 50 ] ), packages : PART } );
	await settle();
	type( control( full, 'f-host' ), 'a.example' );
	send( full, '#site-form', '#site-create' );
	await settle();
	check( 'a directory that is full is said in a toast, with the number, and no field is marked', hasText( full.toast, texts['error.crm_sites_full'].replace( '%s', '50' ) ) && inMain( full, '.err' ).length === 0 );
	const blank = world( { hash : '#websites-new', answers : answers(), packages : PART } );
	await settle();
	type( control( blank, 'f-host' ), 'x.example' );
	send( blank, '#site-form', '#site-create' );
	await settle();
	check( 'a form with no client chosen is not sent: the client is asked for at its field', blank.all( 'crm-sites/save' ).length === 0 && control( blank, 'f-client_id' ).getAttribute( 'aria-invalid' ) === 'true' && hasText( blank.main, texts['sites.err-client'] ) );
	const noWrite = world( { hash : '#websites-new', answers : answers(), packages : READ } );
	await settle();
	check( 'an account that may not write is told so on the form of a new website and gets no form', inMain( noWrite, '#site-form' ).length === 0 && hasText( noWrite.main, texts['sites.forbidden'] ) );

	// === E. one website
	const one = world( { hash : '#website-11', answers : answers(), packages : PART } );
	await settle();
	check( 'one website is the facts of the list: its host as the heading, the client as a link, the state, the go-live, the package, the day the domain is paid until with the word for the days that are left, the key state and the note as text - the answer is the list, the page asks for it and for the clients and for no other',
		one.all( 'crm-sites/list' ).length === 1 && one.all( 'crm-clients/list' ).length === 1 && textOf( inMain( one, 'h1' )[0] ) === 'www.nordlicht.example' && all( inMain( one, '#site-info' )[0], 'a' ).some( function( a ) { return a.getAttribute( 'href' ) === '#client-1' } )
		&& hasText( inMain( one, '#site-info' )[0], '31.03.2026' ) && hasText( inMain( one, '#site-info' )[0], 'Business 5' ) && hasText( inMain( one, '#site-info' )[0], '30.11.2026' ) && hasText( inMain( one, '#site-info' )[0], texts['sites.until-soon'] )
		&& textOf( inMain( one, '#site-key-state' )[0] ) === texts['sites.key-set'].replace( '%s', '05.10.2026' ) && hasText( inMain( one, '#site-info' )[0], '<b>two</b>' ) && inMain( one, '#site-info b' ).length === 0 );
	const nokey = world( { hash : '#website-12', answers : answers(), packages : PART } );
	await settle();
	check( '...a website that has no key says that', textOf( inMain( nokey, '#site-key-state' )[0] ) === texts['sites.key-none'] );
	check( '...and it offers Bearbeiten, Schlüssel erzeugen and Löschen to an account that may write', [ '#site-edit', '#site-key', '#site-delete' ].every( function( id ) { return inMain( one, id ).length === 1 } ) );
	const gone = world( { hash : '#website-77', answers : answers(), packages : PART } );
	await settle();
	check( 'a website that is not in the list is said not to be there, with a way back', hasText( inMain( gone, '#site-gone' )[0], texts['sites.gone'] ) && all( gone.main, 'a' ).some( function( a ) { return a.getAttribute( 'href' ) === '#websites' } ) );
	const reading = world( { hash : '#website-11', answers : answers( { 'crm-sites/list' : function() { return [ 200, listBody( { can : { write : false } } ) ] } } ), packages : READ } );
	await settle();
	check( 'an account that may not write reads the facts and has no button that writes', hasText( inMain( reading, '#site-info' )[0], 'Business 5' ) && [ '#site-edit', '#site-key', '#site-delete' ].every( function( id ) { return inMain( reading, id ).length === 0 } ) );

	click( one, inMain( one, '#site-edit' )[0] );
	await settle();
	check( 'Bearbeiten turns the facts into the form with every field of the package, filled: the host, the state, the go-live, the package, the day, the note', [ 'f-client_id', 'f-host', 'f-state', 'f-golive', 'f-package', 'f-domain_until', 'f-note' ].every( function( id ) { return control( one, id ) !== undefined } ) && control( one, 'f-host' ).value === 'www.nordlicht.example'
		&& control( one, 'f-state' ).value === 'live' && control( one, 'f-package' ).value === 'Business 5' && control( one, 'f-domain_until' ).value === '2026-11-30' && control( one, 'f-note' ).value === 'Line one\n<b>two</b>' && control( one, 'f-client_id' ).value.indexOf( 'K-0001' ) !== -1 );
	type( control( one, 'f-state' ), 'ended' );
	send( one, '#site-info', '#site-save' );
	await settle();
	check( 'a save sends the website with its id and every field of the form, and the facts come back with what the server answered', one.all( 'crm-sites/save' ).length === 1 && one.last( 'crm-sites/save' ).data.id === 11 && one.last( 'crm-sites/save' ).data.state === 'ended' && one.last( 'crm-sites/save' ).data.host === 'www.nordlicht.example'
		&& inMain( one, '#site-edit' ).length === 1 && hasText( inMain( one, '#site-info' )[0], texts['sites.state-ended'] ) );
	click( one, inMain( one, '#site-edit' )[0] );
	await settle();
	click( one, inMain( one, '#site-cancel' )[0] );
	await settle();
	check( 'Abbrechen gives the facts back and sends nothing', inMain( one, '#site-edit' ).length === 1 && one.all( 'crm-sites/save' ).length === 1 );
	const dup = world( { hash : '#website-11', answers : answers( { 'crm-sites/save' : function() { return [ 409, { error : 'x', code : 'crm_sites_host_taken', field : 'host' } ] } } ), packages : PART } );
	await settle();
	click( dup, inMain( dup, '#site-edit' )[0] );
	await settle();
	type( control( dup, 'f-host' ), 'tom.example' );
	send( dup, '#site-info', '#site-save' );
	await settle();
	check( 'a refusal of a save of one website stands at its field too, and the form is kept', control( dup, 'f-host' ).getAttribute( 'aria-invalid' ) === 'true' && hasText( dup.main, texts['error.crm_sites_host_taken'] ) && control( dup, 'f-host' ).value === 'tom.example' );

	// the deletion
	const del = world( { hash : '#website-11', answers : answers(), packages : PART } );
	await settle();
	click( del, inMain( del, '#site-delete' )[0] );
	await settle();
	check( 'the question to delete names the host and says it cannot be undone and that the key goes with it, and nothing is sent before it is answered', del.dialogs.length === 1 && hasText( del.dialogs[0], 'www.nordlicht.example' ) && del.all( 'crm-sites/delete' ).length === 0 && texts['sites.delete-text'].includes( '%s' ) );
	click( del, all( del.dialogs[0], 'button' )[0] );
	await settle();
	check( 'a no deletes nothing', del.all( 'crm-sites/delete' ).length === 0 && del.location.hash === '#website-11' );
	click( del, inMain( del, '#site-delete' )[0] );
	await settle();
	click( del, all( del.dialogs[1], 'button' ).pop() );
	await settle();
	check( 'a yes deletes the website with its id, says so, and goes to the tab of its client', del.all( 'crm-sites/delete' ).length === 1 && del.last( 'crm-sites/delete' ).data.id === 11 && hasText( del.toast, texts['sites.deleted'] ) && del.location.hash === '#client-1-sites' );

	// === F. the key
	const made = world( { hash : '#website-12', answers : answers(), packages : PART } );
	await settle();
	click( made, inMain( made, '#site-key' )[0] );
	await settle();
	check( 'the key is asked for with a question first: it names the host, says that the key is shown once, and nothing is sent before the answer', made.dialogs.length === 1 && hasText( made.dialogs[0], 'blog.nordlicht.example' ) && hasText( made.dialogs[0], texts['sites.key-ask'] ) && made.all( 'crm-sites/key' ).length === 0 && hasText( made.dialogs[0], texts['sites.key-ask-replace'] ) === false );
	click( made, all( made.dialogs[0], 'button' )[0] );
	await settle();
	check( 'a no makes no key', made.all( 'crm-sites/key' ).length === 0 && holds( made, KEY ) === false );
	click( made, inMain( made, '#site-key' )[0] );
	await settle();
	click( made, all( made.dialogs[1], 'button' ).pop() );
	await settle();
	check( 'a yes asks for the key of that website, and the key is shown in the dialog, in a field that cannot be typed in, with the button that copies it and the two sentences: that it is only to be seen now, and where it belongs',
		made.all( 'crm-sites/key' ).length === 1 && made.last( 'crm-sites/key' ).data.id === 12 && all( made.dialogs[1], '#dlg-link' ).length === 1 && all( made.dialogs[1], '#dlg-link' )[0].value === KEY && all( made.dialogs[1], '#dlg-link' )[0].readOnly === true && all( made.dialogs[1], '#dlg-link-copy' ).length === 1
		&& hasText( made.dialogs[1], texts['sites.key-once'] ) && hasText( made.dialogs[1], texts['sites.key-where'] ) && texts['sites.key-where'].includes( 'statusKey' ) && texts['sites.key-where'].includes( 'Sysadmin' ) && hasText( made.dialogs[1], 'blog.nordlicht.example' ) );
	check( 'the probe sees what it looks for: while the dialog is open the key is in it', holds( made, KEY ) === true );
	const copied = [];
	const copyWorld = world( { hash : '#website-12', answers : answers(), packages : PART, clipboard : { writeText : function( text ) { copied.push( text ); return Promise.resolve() } } } );
	await settle();
	click( copyWorld, inMain( copyWorld, '#site-key' )[0] );
	await settle();
	click( copyWorld, all( copyWorld.dialogs[0], 'button' ).pop() );
	await settle();
	click( copyWorld, all( copyWorld.dialogs[0], '#dlg-link-copy' )[0] );
	await settle();
	check( 'the button copies the key and says so; it is the one button of the dialog that does', copied.join() === KEY && hasText( all( copyWorld.dialogs[0], '#dlg-link-state' )[0], texts['shown.copied'] ) );
	const field = all( made.dialogs[1], '#dlg-link' )[0];
	click( made, all( made.dialogs[1], 'button' ).pop() );
	await settle();
	check( 'when the dialog is closed the key is in no node of the page, no dialog, no store of the browser, and the field of the dialog is empty', field.value === '' && holds( made, KEY ) === false );
	check( 'the website says since when it has a key, with the day of the answer, and the key is no part of what it says', textOf( inMain( made, '#site-key-state' )[0] ) === texts['sites.key-set'].replace( '%s', '24.11.2026' ) && holds( made, KEY ) === false );
	check( 'the key is in no request the script made but the answer to the one that asked for it: no request carries it', made.calls.every( function( call ) { return JSON.stringify( call.data ).includes( KEY ) === false } ) );
	const again = world( { hash : '#website-11', answers : answers(), packages : PART } );
	await settle();
	click( again, inMain( again, '#site-key' )[0] );
	await settle();
	check( 'a website that has a key is asked another question: that the key it has stops working', hasText( again.dialogs[0], texts['sites.key-ask-replace'] ) );
	const refusedKey = world( { hash : '#website-12', answers : answers( { 'crm-sites/key' : function() { return [ 409, { error : 'x', code : 'crm_wipe_unfinished' } ] } } ), packages : PART } );
	await settle();
	click( refusedKey, inMain( refusedKey, '#site-key' )[0] );
	await settle();
	click( refusedKey, all( refusedKey.dialogs[0], 'button' ).pop() );
	await settle();
	check( 'a refusal of the key is said in the dialog, which stays open, and nothing of a key is shown', all( refusedKey.dialogs[0], '#dlg-link' ).length === 0 && refusedKey.dialogs[0].open === true && textOf( refusedKey.dialogs[0] ).length > 20 && holds( refusedKey, KEY ) === false );

	// === G. the tab of a client, the need of the overview
	const tab = world( { hash : '#client-1-sites', answers : answers(), packages : PART } );
	await settle();
	check( 'the tab Websites asks for the websites of the client and draws them in a table of its own: the host as a link, the state, the go-live, the day, the key state - the key state of each and no key', tab.last( 'crm-sites/client' ).data.client_id === '1' && inMain( tab, '#client-sites-list tbody tr' ).length === 2 && inMain( tab, '#client-sites-list' )[0].dataset.cards === 'client-websites'
		&& hasText( inMain( tab, '#client-sites-list' )[0], texts['sites.key-set'].replace( '%s', '05.10.2026' ) ) && hasText( inMain( tab, '#client-sites-list' )[0], texts['sites.key-none'] ) && holds( tab, KEY ) === false );
	check( '...a row has the buttons Bearbeiten, Schlüssel erzeugen and Löschen, each named for its host, and the page has the button Neue Webseite that names the client', inMain( tab, '#site-edit-11' )[0].getAttribute( 'aria-label' ) === texts['sites.edit']+ ' www.nordlicht.example' && inMain( tab, '#site-key-11' )[0].getAttribute( 'aria-label' ) === texts['sites.key-make']+ ' www.nordlicht.example'
		&& inMain( tab, '#site-delete-11' )[0].getAttribute( 'aria-label' ) === texts['sites.delete']+ ' www.nordlicht.example' && inMain( tab, '#client-site-new' )[0].getAttribute( 'href' ) === '#websites-new-k1' );
	click( tab, inMain( tab, '#site-key-12' )[0] );
	await settle();
	click( tab, all( tab.dialogs[0], 'button' ).pop() );
	await settle();
	check( 'the key can be made from the tab, with the same question and the same dialog, and the list is drawn again after it', tab.last( 'crm-sites/key' ).data.id === 12 && all( tab.dialogs[0], '#dlg-link' )[0].value === KEY );
	click( tab, all( tab.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...and the key is gone from the page when it is closed, and the list was asked for again', holds( tab, KEY ) === false && tab.all( 'crm-sites/client' ).length === 2 );
	click( tab, inMain( tab, '#site-delete-12' )[0] );
	await settle();
	click( tab, all( tab.dialogs[1], 'button' ).pop() );
	await settle();
	check( 'a website is deleted from the tab after the question, and the list is asked for again', tab.last( 'crm-sites/delete' ).data.id === 12 && tab.all( 'crm-sites/client' ).length === 3 );
	const tabRead = world( { hash : '#client-1-sites', answers : answers(), packages : READ } );
	await settle();
	check( 'an account that may not write has the rows and no button in them and no button for a new website', inMain( tabRead, '#client-sites-list tbody tr' ).length === 2 && inMain( tabRead, '#client-sites-list button' ).length === 0 && inMain( tabRead, '#client-site-new' ).length === 0 );
	const tabOff = world( { hash : '#client-2-sites', answers : answers(), packages : PART } );
	await settle();
	check( 'the tab of a client that is switched off has no button for a new website', inMain( tabOff, '#client-site-new' ).length === 0 && inMain( tabOff, '#client-sites-list tbody tr' ).length === 1 );
	const tabNone = world( { hash : '#client-3-sites', answers : answers( { 'crm-sites/client' : function() { return [ 200, { client : THREE, sites : [], limit : 50, can : { write : true } } ] } } ), packages : PART } );
	await settle();
	check( 'a client with no website has the sentence for that in the table', hasText( inMain( tabNone, '#client-sites-list tbody td' )[0], texts['sites.client-empty'] ) );

	const need = function( body ) { return world( { hash : '#overview', answers : answers( { 'crm/overview' : function() { return [ 200, { summary : { clients : 2 }, needs : body, packages : {} } ] } } ), packages : PART } ) };
	const items = [ { id : 13, host : 'tom.example', client_id : 2, client_title : 'Tom Weiss', until : '2026-11-20', left : -4 }, { id : 11, host : 'www.nordlicht.example', client_id : 1, client_title : 'Nordlicht Records GmbH', until : '2026-11-30', left : 6 } ];
	const needs = need( [ { kind : 'domains', package : 'crm-sites', count : 2, days : 30, items : items } ] );
	await settle();
	const lines = inMain( needs, '.needs-domain' ).map( function( link ) { return textOf( link.parentNode ) } );
	check( 'the overview has a line for each domain that runs out, in the order the server names: the host as a link to the website, the client, and how many days are left or since when it has run out', lines.length === 2 && inMain( needs, '.needs-domain' )[0].getAttribute( 'href' ) === '#website-13' && lines[0].includes( 'Tom Weiss' ) && lines[0].includes( texts['sites.need-over'].replace( '%s', '4' ) ) && lines[1].includes( texts['sites.need-in'].replace( '%s', '6' ) ) );
	const edge = need( [ { kind : 'domains', package : 'crm-sites', count : 14, days : 30, items : [ { id : 1, host : 'a.example', client_id : 1, client_title : 'A', until : '2026-11-24', left : 0 }, { id : 2, host : 'b.example', client_id : 1, client_title : 'B', until : '2026-11-25', left : 1 }, { id : 3, host : 'c.example', client_id : 1, client_title : 'C', until : '2026-11-23', left : -1 } ] } ] );
	await settle();
	const edgeText = inMain( edge, '.needs-domain' ).map( function( link ) { return textOf( link.parentNode ) } ).join( '|' );
	check( 'today, tomorrow and yesterday have words of their own, and a need that holds more than it lists says how many more, with a link to the list', edgeText.includes( texts['sites.need-today'] ) && edgeText.includes( texts['sites.need-tomorrow'] ) && edgeText.includes( texts['sites.need-over-one'] ) && hasText( edge.main, texts['sites.need-more'].replace( '%s', '11' ) ) && all( edge.main, 'a' ).some( function( a ) { return a.getAttribute( 'href' ) === '#websites' && textOf( a ) === texts['sites.need-more'].replace( '%s', '11' ) } ) );

	const one_more = need( [ { kind : 'domains', package : 'crm-sites', count : 4, days : 30, items : [ 1, 2, 3 ].map( function( id ) { return { id : id, host : 'h'+ id+ '.example', client_id : 1, client_title : 'A', until : '2026-11-24', left : 0 } } ) } ] );
	await settle();
	check( 'one domain more than the list holds is "one more domain", in the singular', hasText( one_more.main, texts['sites.need-more-one'] ) && hasText( one_more.main, texts['sites.need-more'].replace( '%s', '1' ) ) === false );

	// === H. both languages, and what a person typed
	const english = world( { hash : '#websites', locale : 'en_US', answers : answers(), packages : PART } );
	await settle();
	check( 'in English the page says website and never Webseite, and has no key of a word shown raw', hasText( english.main, textsEn['sites.title'] ) && /Webseite/.test( textOf( english.main ) ) === false && /\b(sites|error|column|form)\.[a-z]/.test( textOf( english.main ) ) === false );
	const germanKeys = Object.keys( own.de_DE ).filter( function( key ) { return key.startsWith( 'sites.' ) } );
	const used = [ ...new Set( ( script.match( /'sites\.[a-z-]+'/g ) || [] ).map( function( name ) { return name.slice( 1, -1 ) } ) ) ];
	const built = [ 'planned', 'live', 'ended' ].map( function( state ) { return 'sites.state-'+ state } );
	check( 'every word the script asks for is in both languages with the same keys, none empty; every word of the package that is no word of a refusal is used by the script', used.filter( function( key ) { return key !== 'sites.state-' } ).concat( built ).every( function( key ) { return own.de_DE[key] !== undefined && own.en_US[key] !== undefined && own.de_DE[key] !== '' && own.en_US[key] !== '' } ) && Object.keys( own.de_DE ).join() === Object.keys( own.en_US ).join()
		&& germanKeys.every( function( key ) { return used.includes( key ) || built.includes( key ) || key === 'sites.hold-label' || key === 'sites.hold-live' } ) );
	const markup = '<img src=x onerror=alert(1)>';
	const evil = world( { hash : '#websites', answers : answers( { 'crm-sites/list' : function() { return [ 200, listBody( { sites : [ withClient( site( 21, 'a<b>.example', 'live', { package : markup, note : markup } ) ) ] } ) ] } } ), packages : PART } );
	await settle();
	check( 'a host, a package and a note that hold markup are text: no node of it is drawn', inMain( evil, '#sites img' ).length === 0 && inMain( evil, '#sites b' ).length === 0 && hasText( evil.main, 'a<b>.example' ) );

	check( 'the script posts to the actions of its own and to the list of the clients, and to no other, in every world of the suite', ( function() {
		const sent = new Set();
		[ boot, split, keptWorld, readOnly, empty, emptyRead, single, one_more, failed, fresh, taken, full, blank, noWrite, one, nokey, gone, reading, dup, del, made, copyWorld, again, refusedKey, tab, tabRead, tabOff, tabNone, needs, edge, english, evil, unpacked ].forEach( function( world ) { world.sent().forEach( function( action ) { sent.add( action ) } ) } );

		return [ ...sent ].filter( function( action ) { return /^crm-sites\//.test( action ) === false } ).every( function( action ) { return [ 'crm-clients/list', 'crm/overview', 'crm/status', 'crm/settings-get' ].includes( action ) || /^crm-(clients|projects|tasks|logbook)\//.test( action ) || action === 'crm/notifications' } ) && [ ...sent ].filter( function( action ) { return /^crm-sites\//.test( action ) } ).every( function( action ) { return [ 'crm-sites/list', 'crm-sites/client', 'crm-sites/save', 'crm-sites/delete', 'crm-sites/key' ].includes( action ) } );
	} )() );
	check( 'nothing the script did raised an error in the page, in any of the worlds', [ boot, split, keptWorld, readOnly, empty, emptyRead, single, one_more, failed, fresh, taken, full, blank, noWrite, one, nokey, gone, reading, dup, del, made, copyWorld, again, refusedKey, tab, tabRead, tabOff, tabNone, needs, edge, english, evil, unpacked ].every( function( world ) { return world.errors.length === 0 } ) );

	} catch( error ) {
		check( 'the suite ran to its end: '+ ( error && error.stack ? String( error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : String( error ) ), false );
	}

	done();
} )();

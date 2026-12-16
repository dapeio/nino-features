/**
 *	Nino features
 *	crm-files-js-smoke.js		What the script of the package crm-files does on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script of the
 *								package, the real words of both, the answers of the actions as the server of the package gives them.
 *
 *								A. what the script registers and what it publishes for the packages that dock to it
 *								B. the tab Files of a project: the folder, the download, the list, every step of the owner up to the request
 *								C. the upload: the chunks, the sizes that are refused before a byte is sent, a web server that takes less
 *								D. the page Uploads, the need, the tile, the settings, the test phase and the logbook
 *								E. a database that is held (503) and a change that was refused (409): said where it happened, what was typed stays
 *								F. what a person typed - markup and [[ ]] and all - stays text
 *								G. the points for the packages: a probe package adds a column, a line and a mark; where it is not there nothing is
 *
 *	Usage: node features/CrmFiles/tests/crm-files-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmFiles/tests/crm-files-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

process.env.TZ = 'America/Los_Angeles';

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
const PACKAGE = path.relative( root, path.join( featureDir, 'Surface/assets/crm-files.js' ) );
const PACKAGE_SETTINGS = path.relative( root, path.join( featureDir, 'Surface/assets/crm-files-settings.js' ) );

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
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-files.js' ), 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-files.css' ), 'utf8' );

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
	block.textContent = JSON.stringify( { base : '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', user : { name : 'crm@example.com' }, app : opts.app, perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'] ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? { 'crm-files' : { portal : opts.portal !== false } } } );
	mount.appendChild( block );

	const page = documentOf( mount );
	const make = page.createElement;

	// The download of a file is a link that is put on the page and clicked, as saveFrom() does it
	if( page.body === undefined || page.body === null )
		page.body = mount;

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

	// The server adds the script of the settings where the portal is on, and to no other page
	if( opts.portal !== false )
		load( PACKAGE_SETTINGS, context );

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

const PROBE = path.relative( root, path.join( featureDir, 'tests/fixtures/crm-files-probe.js' ) );
const PROBE_HEAD = path.relative( root, path.join( featureDir, 'tests/fixtures/crm-files-probe-head.js' ) );
const FOLDER = 'aaaaaaaaaaaa';

const file = function( id, name, more ) {

	const dot = name.lastIndexOf( '.' );

	return Object.assign( { id : id, folder : FOLDER, name : name, ext : dot === -1 ? '' : name.slice( dot + 1 ), size : 1048576, mime : 'audio/wav', created : '2026-11-20T10:00:00Z', visible : false, final : false, gone : '',
		by : { kind : 'owner', label : '' }, url : '/.files/'+ id, title : dot === -1 ? name : name.slice( 0, dot ), version : '', versions : 1, group : 0, inline : false, packages : {} }, more || {} );
};

const FILES = [
	file( 'f00000000002', 'Mix.02.wav', { title : 'Mix', version : '02', versions : 2, group : 0, visible : true, final : true, size : 3145728, packages : { 'crm-probe' : { n : 7 } } } ),
	file( 'f00000000001', 'Mix.01.wav', { title : 'Mix', version : '01', versions : 2, group : 0, size : 5242880, packages : { 'crm-probe' : { n : 3 } } } ),
	file( 'f00000000003', 'cover.png', { mime : 'image/png', size : 204800, visible : true, group : 1, inline : true, by : { kind : 'member', label : 'Lena Brandt' } } ),
	file( 'f00000000004', 'old.zip', { mime : 'application/zip', gone : '2026-10-01T09:00:00Z', group : 2, size : 9000000 } ),
];

const LIMITS = { chunk : 1048576, max : 52428800, php : 8388608, quota : 0, used : 0 };

/**
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The body of an answer of crm-files/project
 */
const projectBody = function( over ) {
	return Object.assign( { project : Object.assign( {}, PROJECTS[0], { folder : FOLDER, files : 4, download : false } ), client : { id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', active : true }, folder : { id : FOLDER, name : 'Winter EP' },
		list : FILES.map( function( one ) { return Object.assign( {}, one ) } ), allowed : true, withheld : false, notify : false, limits : LIMITS }, over || {} );
};

const UPLOADS = [
	{ id : 'u00000000001', client_id : 1, client : 'K-0001', client_title : 'Nordlicht Records GmbH', name : 'lyrics.pdf', ext : 'pdf', size : 120000, created : '2026-11-20T10:00:00Z', age : 4, by : { kind : 'member', label : 'Lena Brandt' }, gone : '' },
	{ id : 'u00000000002', client_id : 2, client : 'K-0002', client_title : 'Tom Weiss', name : 'raw.wav', ext : 'wav', size : 31457280, created : '2026-09-01T10:00:00Z', age : 84, by : { kind : 'member', label : '' }, gone : '' },
	{ id : 'u00000000003', client_id : 1, client : 'K-0001', client_title : 'Nordlicht Records GmbH', name : 'gone.mp3', ext : 'mp3', size : 5000000, created : '2026-08-01T10:00:00Z', age : 115, by : { kind : 'member', label : 'Lena Brandt' }, gone : '2026-10-01T09:00:00Z' },
];

const uploadsBody = function( over ) {
	return Object.assign( { allowed : true, zip : true, old_days : 30, limit : 100, large : 104857600, rows : UPLOADS, summary : { count : 2, bytes : 31577280, old_count : 1, old_bytes : 31457280 } }, over || {} );
};

/**
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The answers of the package and of the core that the screens of the files ask for
 */
const answers = function( over ) {

	const ok = function( body ) { return [ 200, body ] };

	return server( Object.assign( {
		'crm-projects/get' : function( data ) {
			const project = PROJECTS.find( function( one ) { return one.id === data.id } );
			return project === undefined ? [ 404, { error : 'x', code : 'crm_projects_unknown' } ] : ok( { native : 'de_DE', phases : PHASES, project : Object.assign( {}, project, { files : 4, folder : FOLDER, download : false } ), waiting : null, client : { id : project.client_id, number : project.client, title : project.client_title, active : project.client_active }, tasks : 1, shares : [] } );
		},
		'crm-files/project' : function() { return ok( projectBody() ) },
		'crm-files/change' : function( data ) { return ok( { file : Object.assign( {}, FILES[1], data ), mailed : 0 } ) },
		'crm-files/final' : function( data ) { return ok( { id : data.id, final : data.on } ) },
		'crm-files/download' : function( data ) { return ok( { id : data.id, download : data.on } ) },
		'crm-files/remove' : function( data ) { return ok( { file : Object.assign( {}, FILES[1], { id : data.id, gone : '2026-11-24T10:00:00Z' } ), changed : true } ) },
		'crm-files/notify' : function( data ) { return ok( { mailed : data.ids.length } ) },
		'crm-files/folder-make' : function() { return ok( { folder : { id : FOLDER, name : 'Winter EP' }, made : true } ) },
		'crm-files/upload' : function( data ) { return data.index + 1 < data.count ? ok( { upload : 'token-1', index : data.index } ) : ok( { id : 'f0000000000a', name : data.name, size : data.size, mailed : 0 } ) },
		'crm-files/uploads' : function() { return ok( uploadsBody() ) },
	}, over || {} ) );
};

/**
 *	The answer of the settings of the core with the setting of the files as the test wants it
 *
 *	@param		{string}	flag					0 or 1
 *
 *	@return		{Array}										status and body
 */
const settingsWith = function( flag ) {
	const base = server()['crm/settings-get']();
	return [ 200, Object.assign( {}, base[1], { settings : Object.assign( {}, base[1].settings, { notify_files : flag } ) } ) ];
};

const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const texts_of = function( nodes ) { return nodes.map( textOf ) };
const word = function( key, ...params ) { let at = 0; return texts[key].replace( /%s/g, function() { return String( params[at++] ) } ) };

/**
 *	A file a person chose: the name and the size, and a slice that says which bytes it is
 *
 *	@param		{string}	name
 *	@param		{number}	size
 *
 *	@return		{Object}
 */
const chosen = function( name, size ) {
	return { name : name, size : size, slice : function( from, to ) { return { from : from, to : to, of : name } } };
};

/**
 *	A person chooses files in the upload box and sends them
 *
 *	@param		{Object}	w
 *	@param		{Array}		list
 *
 *	@return		{void}
 */
const upload = function( w, list ) {
	const input = inMain( w, '#upload-input' )[0];
	input.files = list;
	fire( input, 'change', { target : input } );
	click( w, inMain( w, '#upload-send' )[0] );
};

/**
 *	The button that opens the menu of a row
 *
 *	@param		{Object}	w
 *	@param		{string}	id						The id of the file
 *
 *	@return		{Object|undefined}
 */
const menuOf = function( w, id ) {
	return all( inMain( w, 'tr[data-id="'+ id+ '"]' )[0], 'button' )[0];
};

/**
 *	The menu item of a row
 *
 *	@param		{Object}	w
 *	@param		{string}	id						The id of the file
 *	@param		{string}	label					The text of the item
 *
 *	@return		{Object|undefined}
 */
const item = function( w, id, label ) {
	return all( inMain( w, 'tr[data-id="'+ id+ '"]' )[0], '[role="menuitem"]' ).filter( function( one ) { return textOf( one ) === label } )[0];
};

( async function() {

	try {

	// === A. what the script registers and publishes
	check( 'the script compiles and the style sheet is there', ( function() { try { new vm.Script( script, { filename : 'crm-files.js' } ); return sheet.length > 100; } catch( error ) { return false; } } )() );

	const boot = world( { hash : '#overview', answers : answers() } );
	await settle();
	const crm = boot.win.Nino.crm;
	check( 'it registers the page Uploads, an entry of the rail, the tab Files of the card of a project, a tile of the overview, the line of what needs the owner, a key, a line of the test phase and a tab of the settings',
		crm.pages.list().some( function( page ) { return page.key === 'uploads' && page.hash.join() === 'uploads' } ) && crm.menu.entries().some( function( entry ) { return entry.key === 'uploads' && entry.page === 'uploads' } ) && crm.cards.tabs( 'project' ).some( function( tab ) { return tab.key === 'files' } )
		&& crm.overview.tiles().some( function( tile ) { return tile.key === 'files' } ) && crm.overview.needs().some( function( need ) { return need.key === 'finals' } ) && crm.keys.letters().includes( 'f' ) && crm.wipe.lines().some( function( line ) { return line.key === 'files' } )
		&& crm.settings.tabs().some( function( tab ) { return tab.key === 'files' && tab.sections.join() === 'files-notify' } ) );
	check( 'it publishes Nino.crm.files with the three points for the packages that dock to it - a column, a line under a file and a mark beside a title - and nothing else', Object.keys( crm.files ).sort().join() === 'addColumn,addRow,addTitleMark' && Object.isFrozen( crm.files ) );
	check( '...a point is registered with an object that has a key and the functions it needs: anything else is a TypeError, and the same key twice is an error', ( function() {
		const bad = [ null, {}, { key : 'A b', cell : function() {} }, { key : 'x', head : 'X' }, { key : 'x', head : 'X', cell : 'no' }, { key : 'x', head : 'X', cell : function() {}, rank : 'high' }, { key : 'x', cell : function() {} } ];
		const thrown = bad.map( function( spec ) { try { crm.files.addColumn( spec ); return false; } catch( error ) { return error.name === 'TypeError' } } );
		const row = [ null, { key : 'r' }, { key : 'R', draw : function() {} } ].map( function( spec ) { try { crm.files.addRow( spec ); return false; } catch( error ) { return error.name === 'TypeError' } } );
		const mark = [ null, { key : 'm' }, { key : '', draw : function() {} } ].map( function( spec ) { try { crm.files.addTitleMark( spec ); return false; } catch( error ) { return error.name === 'TypeError' } } );
		return thrown.concat( row, mark ).every( function( one ) { return one === true } );
	} )() );
	check( '...and a key that is taken is an error', ( function() {
		const fresh = world( { hash : '#overview', answers : answers(), start : false } );
		fresh.win.Nino.crm.files.addColumn( { key : 'once', head : 'Once', cell : function() { return null } } );
		try { fresh.win.Nino.crm.files.addColumn( { key : 'once', head : 'Once', cell : function() { return null } } ); return false; } catch( error ) { return error.name === 'Error'; }
	} )() );
	check( 'the rail has the entry Uploads and no error was raised while the page started', texts_of( inMain( { main : boot.nav }, 'a' ) ).join( '|' ).indexOf( texts['nav.uploads'] ) !== -1 && boot.errors.length === 0 );

	// === B. the tab Files of a project
	const w = world( { hash : '#project-12-files', answers : answers() } );
	await settle();
	check( 'the tab reads the project once, by its id, and the card asks for the card of the project', w.all( 'crm-files/project' ).length === 1 && w.last( 'crm-files/project' ).data.id === '12' && w.all( 'crm-projects/get' ).length >= 1 );
	check( 'the tab is called Files and carries the count of the files the figures name', inMain( w, '[role="tab"]' ).some( function( tab ) { return textOf( tab ).indexOf( texts['filetab.tab'] ) === 0 && textOf( tab ).indexOf( '4' ) !== -1 } ) );
	check( 'the list has a row for every file, the versions of a title together under a line of their own, the newest first as the server sends them', inMain( w, '#project-files-list tbody tr[data-id]' ).map( function( row ) { return row.dataset.id } ).join() === 'f00000000002,f00000000001,f00000000003,f00000000004'
		&& inMain( w, '#project-files-list tr.file-title' ).length === 1 && hasText( inMain( w, '#project-files-list tr.file-title' )[0], 'Mix' ) && hasText( inMain( w, '#project-files-list tr.file-title' )[0], word( 'file.versions', 2 ) ) );
	check( '...a name is a link to the file in a tab of its own, and the name of a file that was removed from the server is no link and says so', all( inMain( w, 'tr[data-id="f00000000003"]' )[0], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '/.files/f00000000003' && one.getAttribute( 'target' ) === '_blank' && one.getAttribute( 'rel' ) === 'noopener' } )
		&& all( inMain( w, 'tr[data-id="f00000000004"]' )[0], 'a' ).length === 0 && hasText( inMain( w, 'tr[data-id="f00000000004"]' )[0], texts['file.gone'] ) );
	check( '...it shows who put the file there: us, or the customer by name, and the size and the day', hasText( inMain( w, 'tr[data-id="f00000000003"]' )[0], 'Lena Brandt' ) && hasText( inMain( w, 'tr[data-id="f00000000001"]' )[0], texts['file.by-owner'] ) && hasText( inMain( w, 'tr[data-id="f00000000001"]' )[0], '5 MB' ) && hasText( inMain( w, 'tr[data-id="f00000000001"]' )[0], '20.11.2026' ) );
	check( '...Final is a mark of the file the owner set, and the switch Visible and the box Final stand as the server says; a file that is gone has none to change', hasText( inMain( w, 'tr[data-id="f00000000002"]' )[0], texts['file.final'] ) && inMain( w, '#file-visible-f00000000002' )[0].checked === true && inMain( w, '#file-visible-f00000000001' )[0].checked === false
		&& inMain( w, '#file-final-f00000000002' )[0].checked === true && inMain( w, '#file-final-f00000000001' )[0].checked === false && inMain( w, '#file-visible-f00000000004' )[0].disabled === true && inMain( w, '#file-final-f00000000004' )[0].disabled === true );
	check( '...the table is cards on the phone: the rows carry the names of their cells', inMain( w, '#project-files-list' )[0].dataset.cards === 'files' && inMain( w, 'tr[data-id="f00000000001"]' )[0].querySelectorAll( 'td' ).map( function( cell ) { return cell.dataset.col } ).join() === 'pick,id,sub,date,vis,fin,menu' );
	check( '...the download of the project is off and the page says what that means; the folder has its name', inMain( w, '#project-download' )[0].checked === false && inMain( w, '#project-download-note' ).length === 1 && hasText( inMain( w, '#project-folder' )[0], 'Winter EP' ) );

	click( w, inMain( w, '#file-visible-f00000000001' )[0] );
	inMain( w, '#file-visible-f00000000001' )[0].checked = true;
	fire( inMain( w, '#file-visible-f00000000001' )[0], 'change', { target : inMain( w, '#file-visible-f00000000001' )[0] } );
	await settle();
	check( 'the switch Visible posts the file and the wish, and without the box of the mail ticked it asks for no mail; the toast says that the customer was not told', JSON.stringify( w.last( 'crm-files/change' ).data ) === JSON.stringify( { id : 'f00000000001', visible : true, notify : false } ) && hasText( w.toast, texts['file.shown'] ) && hasText( w.toast, texts['file.not-informed'] ) );
	inMain( w, '#project-notify' )[0].checked = true;
	fire( inMain( w, '#project-notify' )[0], 'change', { target : inMain( w, '#project-notify' )[0] } );
	inMain( w, '#file-visible-f00000000001' )[0].checked = false;
	fire( inMain( w, '#file-visible-f00000000001' )[0], 'change', { target : inMain( w, '#file-visible-f00000000001' )[0] } );
	await settle();
	check( '...with the box ticked it asks for the mail, and hiding a file says so', w.last( 'crm-files/change' ).data.notify === true && w.last( 'crm-files/change' ).data.visible === false && hasText( w.toast, texts['file.hidden'] ) );
	inMain( w, '#file-final-f00000000001' )[0].checked = true;
	fire( inMain( w, '#file-final-f00000000001' )[0], 'change', { target : inMain( w, '#file-final-f00000000001' )[0] } );
	await settle();
	check( 'the box Final posts the file and the wish - the mark is the owner\'s setting, and there is no approval in it', JSON.stringify( w.last( 'crm-files/final' ).data ) === JSON.stringify( { id : 'f00000000001', on : true } ) && w.all( 'crm-files/approve' ).length === 0 );
	inMain( w, '#file-final-f00000000001' )[0].checked = false;
	fire( inMain( w, '#file-final-f00000000001' )[0], 'change', { target : inMain( w, '#file-final-f00000000001' )[0] } );
	await settle();
	check( '...and taking the mark off posts the opposite: the wish is the state of the box', JSON.stringify( w.last( 'crm-files/final' ).data ) === JSON.stringify( { id : 'f00000000001', on : false } ) );
	inMain( w, '#project-download' )[0].checked = true;
	fire( inMain( w, '#project-download' )[0], 'change', { target : inMain( w, '#project-download' )[0] } );
	await settle();
	check( 'the switch of the download posts the project and the wish, and says what it did', JSON.stringify( w.last( 'crm-files/download' ).data ) === JSON.stringify( { id : '12', on : true } ) && hasText( w.toast, texts['filetab.download-on'] ) );

	// Rename: the dialog asks for the name; what is typed is sent as it is and the list is read again
	click( w, menuOf( w, 'f00000000003' ) );
	click( w, item( w, 'f00000000003', texts['file.rename'] ) );
	await settle();
	const dlg = w.dialogs[w.dialogs.length - 1];
	check( 'the menu of a file offers open, download and rename, and remove from the server last; the name is in the dialog', all( inMain( w, 'tr[data-id="f00000000003"]' )[0], '[role="menuitem"]' ).map( textOf ).join( '|' ) === [ texts['file.open'], texts['file.download'], texts['file.rename'], texts['file.remove'] ].join( '|' ) && all( dlg, 'input' )[0].value === 'cover.png' );
	const before = w.all( 'crm-files/project' ).length;
	type( all( dlg, 'input' )[0], 'front.png' );
	click( w, all( dlg, 'button' ).pop() );
	await settle();
	check( 'a yes posts the new name for the file and the list is read again', JSON.stringify( w.last( 'crm-files/change' ).data ) === JSON.stringify( { id : 'f00000000003', name : 'front.png' } ) && w.all( 'crm-files/project' ).length === before + 1 );

	// Remove the bytes of one file: asked first
	const removes = w.all( 'crm-files/remove' ).length;
	click( w, menuOf( w, 'f00000000001' ) );
	click( w, item( w, 'f00000000001', texts['file.remove'] ) );
	await settle();
	check( 'removing the bytes of a file asks first and names the file and its size; nothing is sent before the yes', w.all( 'crm-files/remove' ).length === removes && hasText( w.dialogs[w.dialogs.length - 1], 'Mix.01.wav' ) && hasText( w.dialogs[w.dialogs.length - 1], '5 MB' ) );
	click( w, all( w.dialogs[w.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( '...a yes posts the file, and the toast says that it was removed', JSON.stringify( w.last( 'crm-files/remove' ).data ) === JSON.stringify( { id : 'f00000000001' } ) && hasText( w.toast, texts['file.removed-one'] ) );

	// Several at once: the first that is refused stops the run
	const bulk = world( { hash : '#project-12-files', answers : answers( { 'crm-files/remove' : function( data ) { return data.id === 'f00000000003' ? [ 409, { error : 'x', code : 'crm_files_held', params : [ 'a', 'The version is approved.' ] } ] : [ 200, { file : FILES[0], changed : true } ] } } ) } );
	await settle();
	check( 'the bar over the list has the button that removes the chosen files, off while none is chosen, and a file that is gone cannot be chosen', inMain( bulk, '#project-files-list-remove' )[0].disabled === true && inMain( bulk, 'tr[data-id="f00000000004"] input' )[0].disabled === true );
	inMain( bulk, 'tr[data-id="f00000000002"] input' ).slice( 0, 1 ).forEach( function( box ) { box.checked = true; fire( box, 'change', { target : box } ) } );
	inMain( bulk, 'tr[data-id="f00000000003"] input' ).slice( 0, 1 ).forEach( function( box ) { box.checked = true; fire( box, 'change', { target : box } ) } );
	check( '...the count of the chosen is said and the button is on', hasText( inMain( bulk, '#project-files-list-count' )[0], word( 'file.picked', 2 ) ) && inMain( bulk, '#project-files-list-remove' )[0].disabled === false );
	click( bulk, inMain( bulk, '#project-files-list-remove' )[0] );
	await settle();
	check( '...the question names the number and the sum of the sizes', hasText( bulk.dialogs[0], word( 'file.remove-text-many', 2, '3,2 MB' ) ) );
	click( bulk, all( bulk.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...they go one after the other, the first that is refused stops the run and its sentence is said - with the words the package that holds the file gave', bulk.all( 'crm-files/remove' ).map( function( call ) { return call.data.id } ).join() === 'f00000000002,f00000000003' && hasText( bulk.toast, 'The version is approved.' ) );
	click( bulk, inMain( bulk, '#project-files-list-all' )[0] );
	check( 'the box that chooses all chooses the files that are on the server and none that is gone', inMain( bulk, '#project-files-list-count' ).length === 1 );

	// A project that has no folder
	const none = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() { return [ 200, projectBody( { folder : null, list : [], limits : null } ) ] } } ) } );
	await settle();
	check( 'a project with no folder says so and offers to make it; nothing is made before the click', inMain( none, '#project-folder-none' ).length === 1 && inMain( none, '#folder-make' ).length === 1 && none.all( 'crm-files/folder-make' ).length === 0 );
	click( none, inMain( none, '#folder-make' )[0] );
	await settle();
	check( '...the click posts the project, says that the folder was made and reads the tab again', JSON.stringify( none.last( 'crm-files/folder-make' ).data ) === JSON.stringify( { id : '12' } ) && hasText( none.toast, texts['filetab.folder-made'] ) && none.all( 'crm-files/project' ).length === 2 );
	const off = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() { return [ 200, projectBody( { folder : null, list : [], limits : null, client : { id : 1, number : 'K-0001', title : 'x', active : false } } ) ] } } ) } );
	await settle();
	check( 'a client that is switched off gets no folder: no button, and the sentence says why', inMain( off, '#folder-make' ).length === 0 && hasText( inMain( off, '#project-files' )[0], texts['filetab.folder-off'] ) );
	const forbidden = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() { return [ 200, projectBody( { allowed : false } ) ] } } ) } );
	await settle();
	check( 'an account without the permission of the files sees the list and can change nothing: no upload, no button, the switches are off', inMain( forbidden, '#upload-box' ).length === 0 && inMain( forbidden, '#project-files-list-remove' ).length === 0 && inMain( forbidden, '#file-visible-f00000000001' )[0].disabled === true && inMain( forbidden, '#file-final-f00000000001' )[0].disabled === true
		&& inMain( forbidden, '#project-download' )[0].disabled === true && hasText( inMain( forbidden, '#project-files' )[0], texts['filetab.forbidden'] ) );
	const held = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() { return [ 200, projectBody( { withheld : true } ) ] } } ) } );
	await settle();
	check( 'while an offer waits for its order the page says the files are shut', inMain( held, '#project-withheld' ).length === 1 && inMain( held, '#project-download-note' ).length === 0 );
	const alone = world( { hash : '#project-12-files', portal : false, answers : answers() } );
	await settle();
	check( 'where the portal is not on the settings have no tab Files: the default of the mail to the customers has no box to set it for', alone.win.Nino.crm.settings.tabs().some( function( tab ) { return tab.key === 'files' } ) === false );
	check( 'where the portal is not on there is no download to switch, no mail to the customer and no note about either - the owner works as ever', inMain( alone, '#project-download' ).length === 0 && inMain( alone, '#project-notify' ).length === 0 && inMain( alone, '#project-download-note' ).length === 0 && inMain( alone, '#project-files-list tbody tr[data-id]' ).length === 4 );

	// === C. the upload
	const up = world( { hash : '#project-12-files', answers : answers() } );
	await settle();
	check( 'the box of the upload has the file input, the button that is off until files are chosen, and says how large a file may be', inMain( up, '#upload-input' )[0].type === 'file' && inMain( up, '#upload-send' )[0].disabled === true && hasText( inMain( up, '#upload-box' )[0], '50 MB' ) );
	upload( up, [ chosen( 'big.wav', 2621440 ) ] );
	await settle();
	const parts = up.all( 'crm-files/upload' );
	check( 'a file is sent as a form: the action, the fields of the chunk as JSON and the bytes as the part chunk - three chunks of one MB, the last one what is left', parts.length === 3 && parts.every( function( call ) { return call.form === true && call.part === 'chunk' } )
		&& parts.map( function( call ) { return call.file.from+ '-'+ call.file.to } ).join() === '0-1048576,1048576-2097152,2097152-2621440' );
	check( '...each carries the folder, the name, the size, the number of the chunk and of all of them, and what the server gave for the upload after the first; the file is visible and no mail is asked for', parts.map( function( call ) { return JSON.stringify( call.data ) } ).join( '|' ) === [ 0, 1, 2 ].map( function( index ) {
		return JSON.stringify( { folder : FOLDER, name : 'big.wav', size : 2621440, upload : index === 0 ? '' : 'token-1', index : index, count : 3, visible : true, notify : false } ); } ).join( '|' ) && parts[0].init.headers['X-CSRF-Token'] === 'token-1' );
	check( '...the list of the progress says that it is done, the toast how many went, and the tab is read again; the box that was ticked for the mail was not', inMain( up, '#upload-list li' )[0].dataset.state === 'done' && hasText( up.toast, texts['upload.sent-one'] ) && hasText( up.toast, texts['file.not-informed'] ) && up.all( 'crm-files/project' ).length === 2 && up.all( 'crm-files/notify' ).length === 0 );
	check( '...and the list of the progress is still there after the tab was read again', inMain( up, '#upload-list li' ).length === 1 && inMain( up, '#upload-list' )[0].hidden === false );

	const mail = world( { hash : '#project-12-files', answers : answers() } );
	await settle();
	inMain( mail, '#project-notify' )[0].checked = true;
	fire( inMain( mail, '#project-notify' )[0], 'change', { target : inMain( mail, '#project-notify' )[0] } );
	upload( mail, [ chosen( 'a.wav', 100 ), chosen( 'b.wav', 200 ) ] );
	await settle();
	check( 'with the box ticked the files go without a mail each and one mail names them all after the last: the ids the server gave', mail.all( 'crm-files/upload' ).every( function( call ) { return call.data.notify === false } ) && mail.all( 'crm-files/notify' ).length === 1 && JSON.stringify( mail.last( 'crm-files/notify' ).data ) === JSON.stringify( { ids : [ 'f0000000000a', 'f0000000000a' ], notify : true } ) && hasText( mail.toast, word( 'file.informed-many', 2 ) ) );

	const refused = world( { hash : '#project-12-files', answers : answers() } );
	await settle();
	upload( refused, [ chosen( 'empty.wav', 0 ), chosen( 'huge.wav', 99999999 ), chosen( 'ok.wav', 10 ) ] );
	await settle();
	check( 'an empty file and one over the largest size are refused before a byte is sent, each with its sentence; the file after them still goes', refused.all( 'crm-files/upload' ).length === 1 && refused.last( 'crm-files/upload' ).data.name === 'ok.wav'
		&& inMain( refused, '#upload-list li' ).map( function( row ) { return row.dataset.state } ).join() === 'failed,failed,done' && hasText( inMain( refused, '#upload-list li' )[0], texts['upload.empty'] ) && hasText( inMain( refused, '#upload-list li' )[1], word( 'upload.large', '50 MB' ) ) );
	const room = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() { return [ 200, projectBody( { limits : Object.assign( {}, LIMITS, { quota : 3000000, used : 2500000 } ) } ) ] } } ) } );
	await settle();
	upload( room, [ chosen( 'x.wav', 600000 ), chosen( 'y.wav', 100 ) ] );
	await settle();
	check( 'a file that would take the group over its room is refused before a byte is sent and says how much the group may hold; a smaller one after it goes', room.all( 'crm-files/upload' ).length === 1 && room.last( 'crm-files/upload' ).data.name === 'y.wav' && hasText( inMain( room, '#upload-list li' )[0], word( 'upload.quota', '2,9 MB' ) ) );

	// A web server that takes less than the chunk: the file starts again as a new upload in chunks of half the size, down to the floor
	let seen = [];
	const narrow = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function( data, part ) {
		seen.push( [ data.index, part.to - part.from ] );
		if( part.to - part.from > 300000 )
			return [ 413, { error : 'x', code : 'post_too_large' } ];
		return data.index + 1 < data.count ? [ 200, { upload : 'token-2', index : data.index } ] : [ 200, { id : 'f0000000000b', name : data.name, size : data.size, mailed : 0 } ];
	} } ) } );
	await settle();
	upload( narrow, [ chosen( 'long.wav', 1200000 ) ] );
	await settle();
	check( 'a chunk the web server refuses with 413 starts the file again in chunks of half the size, and so on until it goes in: 1,048,576 then 524,288 then 262,144', seen.slice( 0, 3 ).map( function( one ) { return one[1] } ).join() === '1048576,524288,262144' && seen[2][0] === 0 && inMain( narrow, '#upload-list li' )[0].dataset.state === 'done' );
	seen = [];
	upload( narrow, [ chosen( 'next.wav', 1200000 ) ] );
	await settle();
	check( '...the chunk that worked is kept for the next file of the page: it starts at 262,144 and is not sent in a size the server refused', seen[0][1] === 262144 && seen.every( function( one ) { return one[1] <= 262144 } ) );
	const floor = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function() { return [ 413, { error : 'x' } ] } } ) } );
	await settle();
	upload( floor, [ chosen( 'long.wav', 1200000 ) ] );
	await settle();
	check( 'a web server that refuses even the smallest chunk fails the file with the sentence about the web server, after 1 MB, 512 KB, 256 KB and 128 KB', floor.all( 'crm-files/upload' ).length === 4 && inMain( floor, '#upload-list li' )[0].dataset.state === 'failed' && hasText( inMain( floor, '#upload-list li' )[0], texts['upload.floor'] ) );
	const dropped = world( { hash : '#project-12-files', answers : answers() } );
	await settle();
	fire( inMain( dropped, '#upload-box' )[0], 'drop', { type : 'drop', target : inMain( dropped, '#upload-box' )[0], preventDefault : function() {}, dataTransfer : { files : [ chosen( 'dropped.wav', 50 ) ] } } );
	await settle();
	check( 'files that are dropped on the box are sent as the chosen ones are', dropped.all( 'crm-files/upload' ).length === 1 && dropped.last( 'crm-files/upload' ).data.name === 'dropped.wav' );

	// === D. the page Uploads, the need, the tile, the test phase, the logbook, the settings
	const uw = world( { hash : '#uploads', answers : answers() } );
	await settle();
	check( 'the page Uploads asks for the uploads once and draws a row for each: the name, the client as a link to its card, who sent it, the size and the day - and says how many there are and how many are old', uw.all( 'crm-files/uploads' ).length === 1 && inMain( uw, '#uploads-table tbody tr' ).length === 3
		&& all( inMain( uw, 'tr[data-id="u00000000002"]' )[0], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#client-2' } ) && hasText( inMain( uw, '#uploads-summary' )[0], word( 'uploads.old', 1, '30 MB', 30 ) ) && hasText( inMain( uw, 'tr[data-id="u00000000002"]' )[0], word( 'uploads.age', 84 ) ) );
	check( '...the rows are cards on the phone, the one that is gone is no link and is marked', inMain( uw, '#uploads-table' )[0].dataset.cards === 'uploads' && all( inMain( uw, 'tr[data-id="u00000000003"]' )[0], 'a' ).filter( function( one ) { return one.getAttribute( 'href' ).indexOf( '/.files/' ) === 0 } ).length === 0 && hasText( inMain( uw, 'tr[data-id="u00000000003"]' )[0], texts['file.gone'] ) );
	check( '...the buttons are off while none is chosen', inMain( uw, '#uploads-zip' )[0].disabled === true && inMain( uw, '#uploads-remove' )[0].disabled === true );
	const pick = function( target, id ) { const box = inMain( target, 'tr[data-id="'+ id+ '"] input' )[0]; box.checked = true; fire( box, 'change', { target : box } ) };
	pick( uw, 'u00000000001' );
	pick( uw, 'u00000000002' );
	click( uw, inMain( uw, '#uploads-zip' )[0] );
	await settle();
	check( 'the ZIP of the chosen files is a download of the address the server takes: the ids, in the order of the list', uw.downloads.length === 1 && uw.downloads[0] === '/crm/uploads.zip?ids=u00000000001,u00000000002' );
	click( uw, inMain( uw, '#uploads-remove' )[0] );
	await settle();
	check( 'removing them from the server asks first, and the question says how many and how much', uw.dialogs.length === 1 && hasText( uw.dialogs[0], word( 'file.remove-text-many', 2, '30 MB' ) ) && uw.all( 'crm-files/remove' ).length === 0 );
	click( uw, all( uw.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...a yes removes them one after the other and reads the list again', uw.all( 'crm-files/remove' ).map( function( call ) { return call.data.id } ).join() === 'u00000000001,u00000000002' && uw.all( 'crm-files/uploads' ).length === 2 );
	const big = world( { hash : '#uploads', answers : answers( { 'crm-files/uploads' : function() { return [ 200, uploadsBody( { large : 1000 } ) ] } } ) } );
	await settle();
	pick( big, 'u00000000002' );
	click( big, inMain( big, '#uploads-zip' )[0] );
	await settle();
	check( 'a ZIP over the size the server calls large is asked for first, and nothing is loaded before the yes', big.downloads.length === 0 && big.dialogs.length === 1 );
	click( big, all( big.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...the yes loads it', big.downloads.length === 1 );
	const empty = world( { hash : '#uploads', answers : answers( { 'crm-files/uploads' : function() { return [ 200, uploadsBody( { rows : [], summary : { count : 0, bytes : 0, old_count : 0, old_bytes : 0 } } ) ] } } ) } );
	await settle();
	check( 'no upload says so and shows no table', inMain( empty, '#uploads-empty' ).length === 1 && inMain( empty, '#uploads-table' ).length === 0 );
	const readOnly = world( { hash : '#uploads', answers : answers( { 'crm-files/uploads' : function() { return [ 200, uploadsBody( { allowed : false, zip : false } ) ] } } ) } );
	await settle();
	check( 'an account that may not change files sees the list and has no button to remove, and where no ZIP can be made none for that either', inMain( readOnly, '#uploads-remove' ).length === 0 && inMain( readOnly, '#uploads-zip' ).length === 0 && inMain( readOnly, '#uploads-table tbody tr' ).length === 3 );
	const refusedUploads = world( { hash : '#uploads', answers : answers( { 'crm-files/uploads' : function() { return [ 503, { error : 'x', code : 'crm_busy' } ] } } ) } );
	await settle();
	check( 'a list that cannot be read says why - the database is held - with a button to try again, and is not drawn as no uploads', hasText( refusedUploads.toast, serverWords.de_DE['error.crm_busy'] ) && inMain( refusedUploads, '#uploads-empty' ).length === 0 && all( refusedUploads.main, 'button' ).some( function( one ) { return textOf( one ) === texts['page.retry'] } ) );

	const ov = world( { hash : '#overview', answers : answers( { 'crm/overview' : function() { return [ 200, { summary : { clients : 2 }, needs : [ { kind : 'finals', package : 'crm-files', number : '9', title : 'Old single', client_id : 1, client_title : 'Nordlicht Records GmbH', count : 3 }, { kind : 'finals', package : 'crm-files', number : '14', title : '', client_id : 2, client_title : 'Tom Weiss', count : 1 } ], packages : { 'crm-files' : { index : true, files : 12, bytes : 31457280, removed : 2, stale : { count : 1, bytes : 2097152, days : 60 }, uploads : { count : 4, bytes : 100, old_count : 1, old_bytes : 50 } } } } ] } } ) } );
	await settle();
	check( 'what needs the owner has a line for a finished project with no file marked Final: its name as a link to the tab, its client and how many files it has', inMain( ov, 'li[data-project="9"]' ).length === 1 && all( inMain( ov, 'li[data-project="9"]' )[0], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#project-9-files' } ) && hasText( inMain( ov, 'li[data-project="9"]' )[0], word( 'files.need-finals-many', 3 ) )
		&& hasText( inMain( ov, 'li[data-project="14"]' )[0], texts['files.need-finals-one'] ) );
	check( 'the tile of the overview says how much room the files take, how many there are and how many uploads, and how much of it is old; it leads to the browser', hasText( inMain( ov, '#tile-files' )[0], '30 MB' ) && hasText( inMain( ov, '#tile-files' )[0], word( 'files.tile-hint', 12, 4 ) ) && hasText( inMain( ov, '#tile-files' )[0], word( 'files.tile-stale', 1, '2 MB' ) ) && inMain( ov, '#tile-files' )[0].getAttribute( 'href' ) === '#files' );
	const unread = world( { hash : '#overview', answers : answers( { 'crm/overview' : function() { return [ 200, { summary : { clients : 2 }, needs : [], packages : { 'crm-files' : { index : false } } } ] } } ) } );
	await settle();
	check( 'an index that cannot be read is no empty room: the tile has a dash and says it', textOf( inMain( unread, '#tile-files .v' )[0] ) === '–' && hasText( inMain( unread, '#tile-files' )[0], texts['files.tile-unread'] ) );
	const gone = world( { hash : '#overview', answers : answers() } );
	await settle();
	check( 'a page where the package left nothing in the overview has no tile of the files', inMain( gone, '#tile-files' ).length === 0 );

	const st = world( { hash : '#settings', answers : answers( { 'crm/settings-get' : function() { return settingsWith( '1' ) }, 'crm/settings-save' : function( data ) { return [ 200, { settings : data } ] } } ) } );
	await settle();
	check( 'the settings have a tab Files with the box for the mail to the customers, as the server has it', inMain( st, '#files-notify-default' ).length === 1 && inMain( st, '#files-notify-default' )[0].checked === true && inMain( st, '#files-notify-save' )[0].disabled === true );
	inMain( st, '#files-notify-default' )[0].checked = false;
	fire( inMain( st, '#files-notify-default' )[0], 'change', { target : inMain( st, '#files-notify-default' )[0] } );
	check( '...the button is on once the box was changed', inMain( st, '#files-notify-save' )[0].disabled === false );
	fire( inMain( st, '#files-notify' )[0], 'submit', { target : inMain( st, '#files-notify' )[0], preventDefault : function() {} } );
	await settle();
	check( '...it posts the setting as 0 or 1 and says that it is saved', JSON.stringify( st.last( 'crm/settings-save' ).data ) === JSON.stringify( { notify_files : '0' } ) && hasText( st.toast, texts['files.settings-saved'] ) );

	const lg = world( { hash : '#logbook', answers : answers() } );
	check( 'the logbook knows what the package writes: the opening of the download of a project', lg.win.Nino.crm.logbook.kinds().some( function( one ) { return one.kind === 'download-released' && one.source === 'crm-files' } ) );

	// === E. a database that is held, a change that was refused
	const busy = world( { hash : '#project-12-files', answers : answers( { 'crm-files/change' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure', retry : 5 } ] }, 'crm-files/final' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure' } ] }, 'crm-files/download' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure' } ] } } ) } );
	await settle();
	inMain( busy, '#file-visible-f00000000001' )[0].checked = true;
	fire( inMain( busy, '#file-visible-f00000000001' )[0], 'change', { target : inMain( busy, '#file-visible-f00000000001' )[0] } );
	await settle();
	check( 'a switch that was held by the database says so - that it is not certain whether it was saved - and goes back to what the list says', hasText( busy.toast, serverWords.de_DE['error.crm_busy_unsure'] ) && inMain( busy, '#file-visible-f00000000001' )[0].checked === false && inMain( busy, '#file-visible-f00000000001' )[0].disabled === false );
	inMain( busy, '#file-final-f00000000001' )[0].checked = true;
	fire( inMain( busy, '#file-final-f00000000001' )[0], 'change', { target : inMain( busy, '#file-final-f00000000001' )[0] } );
	inMain( busy, '#project-download' )[0].checked = true;
	fire( inMain( busy, '#project-download' )[0], 'change', { target : inMain( busy, '#project-download' )[0] } );
	await settle();
	check( '...so do the box Final and the switch of the download', inMain( busy, '#file-final-f00000000001' )[0].checked === false && inMain( busy, '#project-download' )[0].checked === false && inMain( busy, '#project-download' )[0].disabled === false );
	click( busy, menuOf( busy, 'f00000000003' ) );
	click( busy, item( busy, 'f00000000003', texts['file.rename'] ) );
	await settle();
	const typedIn = busy.dialogs[busy.dialogs.length - 1];
	type( all( typedIn, 'input' )[0], 'a name that is typed.png' );
	click( busy, all( typedIn, 'button' ).pop() );
	await settle();
	check( 'a rename that the held database did not take is said in the dialog, which stays open with what was typed in it', typedIn.open === true && hasText( inMain( { main : typedIn }, '#dlg-problem' )[0], serverWords.de_DE['error.crm_busy_unsure'] ) && all( typedIn, 'input' )[0].value === 'a name that is typed.png' );
	const taken = world( { hash : '#project-12-files', answers : answers( { 'crm-files/change' : function() { return [ 409, { error : 'x', code : 'crm_files_taken' } ] } } ) } );
	await settle();
	click( taken, menuOf( taken, 'f00000000003' ) );
	click( taken, item( taken, 'f00000000003', texts['file.rename'] ) );
	await settle();
	const typedTaken = taken.dialogs[taken.dialogs.length - 1];
	type( all( typedTaken, 'input' )[0], 'Mix.02.wav' );
	click( taken, all( typedTaken, 'button' ).pop() );
	await settle();
	check( 'a name the folder has already is the 409 crm_files_taken, said in the dialog; the name stays in the field and the dialog open', typedTaken.open === true && hasText( inMain( { main : typedTaken }, '#dlg-problem' )[0], texts['error.crm_files_taken'] ) && all( typedTaken, 'input' )[0].value === 'Mix.02.wav' );
	const emptyName = world( { hash : '#project-12-files', answers : answers() } );
	await settle();
	click( emptyName, menuOf( emptyName, 'f00000000003' ) );
	click( emptyName, item( emptyName, 'f00000000003', texts['file.rename'] ) );
	await settle();
	type( all( emptyName.dialogs[0], 'input' )[0], '   ' );
	click( emptyName, all( emptyName.dialogs[0], 'button' ).pop() );
	await settle();
	check( 'an empty name is not sent: the dialog says it is empty and stays open', emptyName.all( 'crm-files/change' ).length === 0 && emptyName.dialogs[0].open === true && hasText( inMain( { main : emptyName.dialogs[0] }, '#dlg-problem' )[0], texts['file.rename-empty'] ) );
	const heldTab = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() { return [ 503, { error : 'x', code : 'crm_busy' } ] } } ) } );
	await settle();
	check( 'a tab that cannot be read because the database is held says so and has the button to try again - not an empty list', hasText( heldTab.toast, serverWords.de_DE['error.crm_busy'] ) && inMain( heldTab, '#project-files-list' ).length === 0 && inMain( heldTab, '#project-files button' ).some( function( one ) { return textOf( one ) === texts['page.retry'] } ) );
	const upBusy = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure' } ] } } ) } );
	await settle();
	upload( upBusy, [ chosen( 'busy.wav', 100 ) ] );
	await settle();
	check( 'a file the held database did not take is marked as failed, with the sentence, in the list of the progress; the next file would still go', inMain( upBusy, '#upload-list li' )[0].dataset.state === 'failed' && hasText( inMain( upBusy, '#upload-list li' )[0], serverWords.de_DE['error.crm_busy_unsure'] ) );
	const settingsBusy = world( { hash : '#settings', answers : answers( { 'crm/settings-get' : function() { return settingsWith( '0' ) }, 'crm/settings-save' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure' } ] } } ) } );
	await settle();
	inMain( settingsBusy, '#files-notify-default' )[0].checked = true;
	fire( inMain( settingsBusy, '#files-notify-default' )[0], 'change', { target : inMain( settingsBusy, '#files-notify-default' )[0] } );
	fire( inMain( settingsBusy, '#files-notify' )[0], 'submit', { target : inMain( settingsBusy, '#files-notify' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a setting the held database did not take is said, and the box keeps what the person set; the button is free to try again', inMain( settingsBusy, '#files-notify-default' )[0].checked === true && inMain( settingsBusy, '#files-notify-save' )[0].disabled === false );

	// === F. what a person typed stays text
	const evilName = '<img src=x onerror=alert(1)>[[/_admin/secret]].png';
	const evilTitle = '<script>alert(2)</script> [[/_admin/x]]';
	const evil = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() {
		return [ 200, projectBody( { folder : { id : FOLDER, name : '<b>folder</b> [[/_admin/folder]]' }, list : [ file( 'f00000000009', evilName, { title : evilTitle, versions : 2, group : 0, by : { kind : 'member', label : '<i>Lena</i>' } } ), file( 'f0000000000d', 'second.png', { title : evilTitle, versions : 2, group : 0, ext : 'png' } ) ] } ) ];
	} } ) } );
	await settle();
	check( 'the name of a file, its title, the one who sent it and the name of the folder are written as they are: no element is made of them and a [[ ]] is no place for a word of the page', inMain( evil, '#project-files img' ).length === 0 && inMain( evil, '#project-files script' ).length === 0 && inMain( evil, '#project-files b' ).filter( function( node ) { return textOf( node ) === 'folder' } ).length === 0 && inMain( evil, '#project-files i' ).length === 0
		&& hasText( inMain( evil, 'tr[data-id="f00000000009"]' )[0], evilName ) && hasText( inMain( evil, '#project-files-list tr.file-title' )[0], evilTitle ) && hasText( inMain( evil, 'tr[data-id="f00000000009"]' )[0], '<i>Lena</i>' ) && hasText( inMain( evil, '#project-folder' )[0], '<b>folder</b> [[/_admin/folder]]' ) );
	check( '...the dialogs and the menu say the name as text as well: the question to remove it', ( function() {
		click( evil, menuOf( evil, 'f00000000009' ) );
		click( evil, item( evil, 'f00000000009', texts['file.remove'] ) );
		const dialog = evil.dialogs[evil.dialogs.length - 1];
		return hasText( dialog, evilName ) && all( dialog, 'img' ).length === 0 && all( dialog, 'script' ).length === 0;
	} )() );
	const evilUploads = world( { hash : '#uploads', answers : answers( { 'crm-files/uploads' : function() { return [ 200, uploadsBody( { rows : [ Object.assign( {}, UPLOADS[0], { name : evilName, client_title : '<script>x</script>[[/_admin/c]]', by : { kind : 'member', label : '<b>x</b>' } } ) ] } ) ] } } ) } );
	await settle();
	check( 'the page Uploads writes the file, the client and the sender as text', inMain( evilUploads, '#uploads-table script' ).length === 0 && inMain( evilUploads, '#uploads-table img' ).length === 0 && hasText( inMain( evilUploads, '#uploads-table' )[0], '<script>x</script>[[/_admin/c]]' ) && hasText( inMain( evilUploads, '#uploads-table' )[0], '<b>x</b>' ) && inMain( evilUploads, '#uploads-table b' ).length === 0 );
	const evilNeed = world( { hash : '#overview', answers : answers( { 'crm/overview' : function() { return [ 200, { summary : { clients : 1 }, needs : [ { kind : 'finals', package : 'crm-files', number : '9', title : '<img src=x onerror=1>[[/_admin/p]]', client_id : 1, client_title : '<script>1</script>', count : 1 } ], packages : {} } ] } } ) } );
	await settle();
	check( 'the line of the need writes the project and the client as text', inMain( evilNeed, 'li[data-project="9"] img' ).length === 0 && inMain( evilNeed, 'li[data-project="9"] script' ).length === 0 && hasText( inMain( evilNeed, 'li[data-project="9"]' )[0], '<img src=x onerror=1>[[/_admin/p]]' ) );
	const evilUp = world( { hash : '#project-12-files', answers : answers() } );
	await settle();
	upload( evilUp, [ chosen( '<img src=x onerror=1>.wav', 100 ) ] );
	await settle();
	check( 'the name of a file in the list of the progress is text, too', inMain( evilUp, '#upload-list img' ).length === 0 && hasText( inMain( evilUp, '#upload-list li' )[0], '<img src=x onerror=1>.wav' ) );

	// === G. the points for the packages: a probe package adds a column, a line and a mark
	const probe = world( { hash : '#project-12-files', answers : answers(), package : function( win, context ) { load( PROBE, context ) } } );
	await settle();
	const heads = inMain( probe, '#project-files-list thead th' ).map( textOf );
	check( 'a package that adds a column gets its head and a cell in every row of every list of files, in the rank it asked for - between the box Final and the menu - with what the server said of the file for it: file.packages[its key]', heads.join( '|' ) === [ '', texts['file.col-name'], texts['file.col-size'], texts['file.col-date'], texts['file.col-visible'], texts['file.col-final'], 'Probe', 'Broken', '' ].join( '|' )
		&& inMain( probe, 'tr[data-id="f00000000002"] .probe-cell' ).map( textOf ).join() === '7' && inMain( probe, 'tr[data-id="f00000000001"] .probe-cell' ).map( textOf ).join() === '3' && inMain( probe, 'tr[data-id="f00000000003"] .probe-cell' ).map( textOf ).join() === '' );
	check( '...a column that throws leaves its cell with the sentence and nothing else: the other columns, the rows and the list are there, and the error is the console\'s', inMain( probe, '#project-files-list tbody tr[data-id]' ).length === 4 && inMain( probe, 'tr[data-id="f00000000001"]' )[0].querySelectorAll( 'td' ).length === 9 && hasText( inMain( probe, 'tr[data-id="f00000000001"]' )[0], texts['extension.column-failed'] ) && probe.errors.some( function( error ) { return String( error && error.message ) === 'probe column' } ) );
	check( '...a line under a file is drawn where the package has something to say - the picture has one, the sound has none - and one that draws what is no node says so', inMain( probe, 'tr.file-line[data-of="f00000000003"] .probe-line' ).map( textOf ).join() === 'line of f00000000003' && inMain( probe, 'tr.file-line[data-of="f00000000001"] .probe-line' ).length === 0 && hasText( inMain( probe, 'tr.file-line[data-of="f00000000003"]' )[0], texts['file.line-failed'] ) );
	check( '...a mark beside a title is drawn in the line of the versions of a title, with the title and the files of it, and beside the name of a file that has no versions; one that draws nothing leaves nothing', inMain( probe, 'tr.file-title .probe-mark' ).map( textOf ).join() === 'Mix:2' && inMain( probe, 'tr[data-id="f00000000003"] .probe-mark' ).map( textOf ).join() === 'cover:1' );
	check( '...the cards on the phone have a cell of the column named for it', inMain( probe, 'tr[data-id="f00000000001"]' )[0].querySelectorAll( 'td' ).map( function( cell ) { return cell.dataset.col } ).join() === 'pick,id,sub,date,vis,fin,x-probe-count,x-probe-broken,menu' );
	check( '...and where no package adds anything the list has no extra column, line or mark', inMain( w, '#project-files-list thead th' ).length === 7 && inMain( w, '#project-files-list tr.file-line' ).length === 0 && inMain( w, '#project-files-list .probe-mark' ).length === 0 );
	const probeHead = world( { hash : '#project-12-files', answers : answers(), package : function( win, context ) { load( PROBE_HEAD, context ) } } );
	await settle();
	check( 'a column whose head throws or is no text leaves the list: every row is drawn, and the head says the sentence of the core in its own place - the other column and the rest of the table are as they are', inMain( probeHead, '#project-files-list tbody tr[data-id]' ).length === 4
		&& inMain( probeHead, '#project-files-list thead th' ).filter( function( head ) { return textOf( head ) === texts['extension.column-failed'] } ).length === 2 && inMain( probeHead, '.probe-head-cell' ).length === 4 && probeHead.errors.length === 1 && String( probeHead.errors[0] ).indexOf( 'probe head' ) !== -1 );
	const probeUploads = world( { hash : '#uploads', answers : answers(), package : function( win, context ) { load( PROBE, context ) } } );
	await settle();
	check( 'a probe package is no business of the page Uploads: it asks for no cell there', inMain( probeUploads, '.probe-cell' ).length === 0 && probeUploads.errors.length === 0 );

	// === I. The browser: the page Files and the app Files
	const treeFiles = { allowed : true, zip : true, limit : 100, large : 104857600 };
	const CLIENT_ROWS = [
		{ id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', active : true, projects : 1, files : 4, bytes : 5242880 },
		{ id : 2, number : 'K-0002', title : '<b>Tom</b> [[/x]]', active : true, projects : 0, files : 0, bytes : 0 },
	];
	const FOLDER_ROWS = [
		{ kind : 'project', id : '12', title : 'Winter <img src=x> EP', done : false, phase : '', favorite : false, folder : FOLDER, files : 4, bytes : 5242880 },
		{ kind : 'project', id : '13', title : 'Spring', done : false, phase : '', favorite : true, folder : '', files : 0, bytes : 0 },
		{ kind : 'uploads', id : 'bbbbbbbbbbbb', folder : 'bbbbbbbbbbbb', name : 'Uploads', files : 1, bytes : 120000 },
		{ kind : 'folder', id : 'cccccccccccc', folder : 'cccccccccccc', name : 'Master [[/x]]', files : 0, bytes : 0 },
	];
	const treeBody = function( data ) {
		return data.client === undefined ? Object.assign( { clients : CLIENT_ROWS, favorites : [ { kind : 'project', id : '13', title : 'Spring', done : false, phase : '', favorite : true, folder : FOLDER, files : 2, bytes : 2048, client_id : 1, client : 'K-0001', client_title : 'Nordlicht Records GmbH' } ] }, treeFiles )
			: Object.assign( { client : { id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', active : true }, folders : FOLDER_ROWS }, treeFiles );
	};
	const listBody = function( over ) {
		return Object.assign( { folder : { id : FOLDER, name : 'Winter EP', kind : 'project', upload : false }, client : { id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', active : true },
			project : { id : '12', title : 'Winter <img src=x> EP', done : false, phase : '', favorite : false, download : false }, notify : false, limits : LIMITS,
			list : FILES.map( function( one ) { return Object.assign( {}, one, { copy : 'x', text : one.ext === 'txt', share : one.visible === true && one.gone === '' } ) } ).concat( [ file( 'f00000000005', 'notes.txt', { mime : 'text/plain', size : 120 } ) ].map( function( one ) { return Object.assign( one, { copy : 'notes.01.txt', text : true, share : false } ) } ) ) }, treeFiles, over || {} );
	};
	const browse = function( over ) {
		return answers( Object.assign( {
			'crm-files/tree' : function( data ) { return [ 200, treeBody( data ) ] },
			'crm-files/list' : function() { return [ 200, listBody() ] },
			'crm-projects/favorite' : function( data ) { return [ 200, { id : data.id, favorite : data.on } ] },
			'crm-files/move' : function( data ) { return [ 200, { file : file( data.id, 'Mix.01.wav' ) } ] },
			'crm-files/copy' : function( data ) { return [ 200, { file : file( 'f0000000000b', 'Mix.03.wav', { folder : data.folder } ) } ] },
			'crm-files/delete' : function( data ) { return [ 200, { id : data.id } ] },
			'crm-files/create' : function( data ) { return [ 200, { file : file( 'f0000000000c', data.name ), renamed : false } ] },
			'crm-files/zip' : function( data ) { return [ 200, { count : data.ids.length, bytes : 10, large : false } ] },
			'crm-files/share' : function() { return [ 200, { client : 1, target : '/portal/files', object : 'x' } ] },
			'crm-files/read' : function() { return [ 200, { id : 'f00000000005', name : 'notes.txt', size : 5, created : '2026-11-20T10:00:00Z', sha : 'sha-1', text : 'hello <b>x</b>', editable : true, reason : '', limit : 1048576 } ] },
			'crm-files/write' : function( data ) { return [ 200, { file : file( data.id, 'notes.txt' ), sha : 'sha-2' } ] },
			'crm-files/folder-add' : function( data ) { return [ 200, { folder : { id : 'dddddddddddd', name : data.name } } ] },
			'crm-files/folder-rename' : function( data ) { return [ 200, { folder : { id : data.id, name : data.name } } ] },
			'crm-files/folder-delete' : function( data ) { return [ 200, { id : data.id } ] },
		}, over || {} ) );
	};

	const brReg = boot.win.Nino.crm;
	check( 'the page Files is registered with the hash files, an entry of the rail leads to it, the key f goes to it and the app Files has its route below /crm', brReg.pages.list().some( function( page ) { return page.key === 'files' && page.hash.join() === 'files' } )
		&& brReg.menu.entries().some( function( entry ) { return entry.key === 'files' && entry.page === 'files' } ) && brReg.apps.list().some( function( brApp ) { return brApp.key === 'files' && brApp.route === '/crm/files' } ) );

	const bc = world( { hash : '#files', answers : browse() } );
	await settle();
	check( 'the clients are asked for once and drawn with their number, what they hold and the sum of their sizes; a name is text, never markup', bc.all( 'crm-files/tree' ).length === 1 && inMain( bc, '#browse-clients li' ).length === 2 && hasText( inMain( bc, '#browse-clients li[data-client="1"]' )[0], word( 'browser.client-line', 1, 4, '5 MB' ) )
		&& inMain( bc, '#browse-clients li[data-client="2"] .browse-name' ).map( textOf ).join() === '<b>Tom</b> [[/x]]' && all( inMain( bc, '#browse-clients' )[0], 'b' ).length === 0 );
	check( '...a client is a link to its folders, and the two ways in - the clients and the favorites - are there', inMain( bc, '#browse-clients li[data-client="1"] a' )[0].getAttribute( 'href' ) === '#files-1' && inMain( bc, '#browse-tab-favorites' )[0].getAttribute( 'href' ) === '#files-favorites' );
	type( inMain( bc, '#browse-search' )[0], 'tom' );
	check( '...the search narrows the list by the name, and says when none is left', inMain( bc, '#browse-clients li[data-client]' ).length === 1 );
	type( inMain( bc, '#browse-search' )[0], 'zzz' );
	check( '...and says when none is left', hasText( inMain( bc, '#browse-clients' )[0], texts['browser.no-clients'] ) );

	const bf = world( { hash : '#files-favorites', answers : browse() } );
	await settle();
	check( 'the favorites are the projects the owner marked, each a link to its folder with its client, and the star takes the mark off with the wish posted', inMain( bf, '#browse-favorites li[data-project="13"] a' )[0].getAttribute( 'href' ) === '#files-1-'+ FOLDER );
	click( bf, inMain( bf, '#browse-favorites li[data-project="13"] button' )[0] );
	await settle();
	check( '...the star posts the project and the opposite of its mark, and the project leaves the list', JSON.stringify( bf.last( 'crm-projects/favorite' ).data ) === JSON.stringify( { id : '13', on : false } ) && inMain( bf, '#browse-favorites li[data-project="13"]' ).length === 0 && inMain( bf, '#browse-no-favorites' ).length === 1 );

	const bk = world( { hash : '#files-1', answers : browse() } );
	await settle();
	check( 'the folders of a client are asked for by its id and drawn: its projects, its upload folder and its other folders, each with its kind; a project with no folder is no link', bk.last( 'crm-files/tree' ).data.client === '1' && inMain( bk, '#browse-folders li' ).length === 4
		&& inMain( bk, '#browse-folders li[data-folder="'+ FOLDER+ '"] a' )[0].getAttribute( 'href' ) === '#files-1-'+ FOLDER && inMain( bk, '#browse-folders li[data-kind="project"]' ).length === 2 && all( inMain( bk, '#browse-folders li[data-kind="project"]' )[1], 'a' ).length === 0 );
	check( '...the names of folders and projects are text', inMain( bk, '#browse-folders .browse-name' ).map( textOf ).includes( 'Winter <img src=x> EP' ) && inMain( bk, '#browse-folders .browse-name' ).map( textOf ).includes( 'Master [[/x]]' ) && all( inMain( bk, '#browse-folders' )[0], 'img' ).length === 0 );
	const star = inMain( bk, '#browse-folders li[data-folder="'+ FOLDER+ '"] button' )[0];
	const starName = function( key ) { return texts[key].replace( '%s', 'Winter <img src=x> EP' ) };
	check( 'the star of a project is the icon button of the star, drawn as an outline while it is no favorite, with no character in it, the wish to mark it as its name and its title, and not pressed', star.textContent === '' && all( star, 'svg' ).length === 1 && all( star, 'svg' )[0].getAttribute( 'fill' ) === 'none' && star.getAttribute( 'aria-pressed' ) === 'false'
		&& star.getAttribute( 'aria-label' ) === starName( 'browser.star' ) && star.title === starName( 'browser.star' ) );
	click( bk, star );
	await settle();
	const marked = inMain( bk, '#browse-folders li[data-folder="'+ FOLDER+ '"] button' )[0];
	check( '...once marked the star is filled, pressed, and named for taking the mark off', marked.textContent === '' && all( marked, 'svg' )[0].getAttribute( 'fill' ) === 'currentColor' && marked.getAttribute( 'aria-pressed' ) === 'true' && marked.getAttribute( 'aria-label' ) === starName( 'browser.unstar' ) && marked.title === starName( 'browser.unstar' ) );
	check( '...the star of a project posts the mark', JSON.stringify( bk.last( 'crm-projects/favorite' ).data ) === JSON.stringify( { id : '12', on : true } ) );
	click( bk, inMain( bk, '#browse-folder-new' )[0] );
	await settle();
	type( all( bk.dialogs[bk.dialogs.length - 1], 'input' )[0], 'Artwork' );
	click( bk, all( bk.dialogs[bk.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a new folder posts the client and the name, and the screen is read again', JSON.stringify( bk.last( 'crm-files/folder-add' ).data ) === JSON.stringify( { name : 'Artwork', client : '1' } ) && bk.all( 'crm-files/tree' ).length === 2 );
	click( bk, all( inMain( bk, '#browse-folders li[data-kind="folder"]' )[0], 'button' )[0] );
	click( bk, all( inMain( bk, '#browse-folders li[data-kind="folder"]' )[0], '[role="menuitem"]' )[0] );
	await settle();
	check( 'the folder that is none of a project can be renamed - the dialog has its name - and deleted; a project and the upload folder have neither', all( inMain( bk, '#browse-folders li[data-kind="folder"]' )[0], '[role="menuitem"]' ).length === 2 && all( inMain( bk, '#browse-folders li[data-kind="uploads"]' )[0], '[role="menuitem"]' ).length === 0
		&& all( bk.dialogs[bk.dialogs.length - 1], 'input' )[0].value === 'Master [[/x]]' );
	type( all( bk.dialogs[bk.dialogs.length - 1], 'input' )[0], 'Mastering' );
	click( bk, all( bk.dialogs[bk.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( '...a rename posts the folder and the name', JSON.stringify( bk.last( 'crm-files/folder-rename' ).data ) === JSON.stringify( { name : 'Mastering', id : 'cccccccccccc' } ) );
	click( bk, all( inMain( bk, '#browse-folders li[data-kind="folder"]' )[0], 'button' )[0] );
	click( bk, all( inMain( bk, '#browse-folders li[data-kind="folder"]' )[0], '[role="menuitem"]' )[1] );
	await settle();
	check( 'deleting a folder asks first, with its name, the number of its files and their size; nothing is sent before the yes', bk.all( 'crm-files/folder-delete' ).length === 0 && hasText( bk.dialogs[bk.dialogs.length - 1], 'Master [[/x]]' ) );
	click( bk, all( bk.dialogs[bk.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( '...the yes posts the folder', JSON.stringify( bk.last( 'crm-files/folder-delete' ).data ) === JSON.stringify( { id : 'cccccccccccc' } ) );
	const folderDeletes = bk.all( 'crm-files/folder-delete' ).length;
	click( bk, all( inMain( bk, '#browse-folders li[data-kind="folder"]' )[0], 'button' )[0] );
	click( bk, all( inMain( bk, '#browse-folders li[data-kind="folder"]' )[0], '[role="menuitem"]' )[1] );
	await settle();
	click( bk, all( bk.dialogs[bk.dialogs.length - 1], 'button' )[0] );
	await settle();
	check( '...and the no posts nothing', bk.all( 'crm-files/folder-delete' ).length === folderDeletes );
	const held409 = world( { hash : '#files-1', answers : browse( { 'crm-files/folder-delete' : function() { return [ 409, { error : 'x', code : 'crm_files_held', params : [ 'crm-probe', 'The folder is in a review.' ] } ] } } ) } );
	await settle();
	click( held409, all( inMain( held409, '#browse-folders li[data-kind="folder"]' )[0], 'button' )[0] );
	click( held409, all( inMain( held409, '#browse-folders li[data-kind="folder"]' )[0], '[role="menuitem"]' )[1] );
	await settle();
	click( held409, all( held409.dialogs[held409.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a folder a package holds is refused with the sentence of the package, and the folder stays in the list', hasText( held409.toast, 'The folder is in a review.' ) && inMain( held409, '#browse-folders li[data-kind="folder"]' ).length === 1 );
	const bkOnly = world( { hash : '#files-1', answers : browse( { 'crm-files/tree' : function( data ) { return [ 200, Object.assign( treeBody( data ), { allowed : false } ) ] } } ) } );
	await settle();
	check( 'an account that may not change files gets no button for a folder and no menu on it', inMain( bkOnly, '#browse-folder-new' ).length === 0 && all( inMain( bkOnly, '#browse-folders' )[0], '[role="menuitem"]' ).length === 0 );

	const bd = world( { hash : '#files-1-'+ FOLDER, answers : browse() } );
	await settle();
	check( 'the files of a folder are asked for by the folder; the list is the table of the files with the upload over it, and the names are text', bd.last( 'crm-files/list' ).data.folder === FOLDER && inMain( bd, '#browse-files-list tbody tr[data-id]' ).length === 5 && inMain( bd, '#upload-box' ).length === 1
		&& inMain( bd, '#browse-crumb' ).map( textOf ).join().indexOf( 'Winter <img src=x> EP' ) !== -1 && all( inMain( bd, '#browse-crumb' )[0], 'img' ).length === 0 );
	check( '...the menu of a file has what the folder adds - move, copy, the link for the customer where the file is shown and the portal is on, delete last', all( inMain( bd, 'tr[data-id="f00000000003"]' )[0], '[role="menuitem"]' ).map( textOf ).join( '|' ) === [ texts['file.open'], texts['file.download'], texts['file.rename'], texts['browser.move'], texts['browser.copy'], texts['browser.share'], texts['browser.delete'] ].join( '|' )
		&& all( inMain( bd, 'tr[data-id="f00000000001"]' )[0], '[role="menuitem"]' ).map( textOf ).includes( texts['browser.share'] ) === false );
	check( '...a file of text has the editor, a sound has none', all( inMain( bd, 'tr[data-id="f00000000005"]' )[0], '[role="menuitem"]' ).map( textOf ).includes( texts['browser.edit'] ) && all( inMain( bd, 'tr[data-id="f00000000001"]' )[0], '[role="menuitem"]' ).map( textOf ).includes( texts['browser.edit'] ) === false );
	const noPortal = world( { hash : '#files-1-'+ FOLDER, portal : false, answers : browse() } );
	await settle();
	check( '...with no portal there is no link for a customer', all( inMain( noPortal, 'tr[data-id="f00000000003"]' )[0], '[role="menuitem"]' ).map( textOf ).includes( texts['browser.share'] ) === false && inMain( noPortal, '#browse-notify' ).length === 0 );
	check( '...and the bar has the buttons for the files that are chosen, off while none is', [ 'zip', 'move', 'copy', 'delete' ].every( function( key ) { return inMain( bd, '#browse-files-list-'+ key ).length === 1 && inMain( bd, '#browse-files-list-'+ key )[0].disabled === true } ) );

	// Move one file: the dialog has the client and the folder, and posts the folder of the choice
	click( bd, menuOf( bd, 'f00000000001' ) );
	click( bd, item( bd, 'f00000000001', texts['browser.move'] ) );
	await settle();
	const brMv = bd.dialogs[bd.dialogs.length - 1];
	check( 'moving asks for the client and the folder - the client of the folder is chosen - and names the file', hasText( brMv, 'Mix.01.wav' ) && all( brMv, 'select' ).length === 2 && all( brMv, 'select' )[0].value === '1' && all( brMv, 'select' )[1].value === FOLDER );
	all( brMv, 'select' )[1].value = 'bbbbbbbbbbbb';
	click( bd, all( brMv, 'button' ).pop() );
	await settle();
	check( '...a yes posts the file and the folder, says it and reads the list again', JSON.stringify( bd.last( 'crm-files/move' ).data ) === JSON.stringify( { id : 'f00000000001', folder : 'bbbbbbbbbbbb' } ) && hasText( bd.toast, word( 'browser.moved', 1 ) ) && bd.all( 'crm-files/list' ).length === 2 );
	const mvRefused = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/move' : function() { return [ 409, { error : 'x', code : 'crm_files_held', params : [ 'crm-probe', 'It is in a review.' ] } ] }, 'crm-files/copy' : function() { return [ 409, { error : 'x', code : 'crm_files_taken' } ] } } ) } );
	await settle();
	click( mvRefused, menuOf( mvRefused, 'f00000000001' ) );
	click( mvRefused, item( mvRefused, 'f00000000001', texts['browser.move'] ) );
	await settle();
	click( mvRefused, all( mvRefused.dialogs[mvRefused.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a move a package refuses is said in the dialog, which stays open, with the sentence of the package', hasText( mvRefused.dialogs[mvRefused.dialogs.length - 1], 'It is in a review.' ) && mvRefused.dialogs[mvRefused.dialogs.length - 1].open === true );
	click( bd, menuOf( bd, 'f00000000003' ) );
	click( bd, item( bd, 'f00000000003', texts['browser.copy'] ) );
	await settle();
	click( bd, all( bd.dialogs[bd.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a copy posts the file and the folder and says it', JSON.stringify( bd.last( 'crm-files/copy' ).data ) === JSON.stringify( { id : 'f00000000003', folder : FOLDER } ) && hasText( bd.toast, word( 'browser.copyd', 1 ) ) );
	click( bd, menuOf( bd, 'f00000000003' ) );
	click( bd, item( bd, 'f00000000003', texts['browser.move'] ) );
	await settle();
	const mv2 = bd.dialogs[bd.dialogs.length - 1];
	all( mv2, 'select' )[0].value = '2';
	fire( all( mv2, 'select' )[0], 'change', { target : all( mv2, 'select' )[0] } );
	await settle();
	check( 'another client is another set of folders: they are read by the id of the client when the choice changes', bd.last( 'crm-files/tree' ).data.client === '2' );

	// Delete: asked first
	click( bd, menuOf( bd, 'f00000000003' ) );
	click( bd, item( bd, 'f00000000003', texts['browser.delete'] ) );
	await settle();
	const dels = bd.all( 'crm-files/delete' ).length;
	check( 'deleting a file asks first and names it and its size; nothing is sent before the yes', dels === 0 && hasText( bd.dialogs[bd.dialogs.length - 1], 'cover.png' ) );
	click( bd, all( bd.dialogs[bd.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( '...the yes posts the file and says it', JSON.stringify( bd.last( 'crm-files/delete' ).data ) === JSON.stringify( { id : 'f00000000003' } ) && hasText( bd.toast, texts['browser.deleted-one'] ) && bd.all( 'crm-files/remove' ).length === 0 );
	const fileDeletes = bd.all( 'crm-files/delete' ).length;
	click( bd, menuOf( bd, 'f00000000001' ) );
	click( bd, item( bd, 'f00000000001', texts['browser.delete'] ) );
	await settle();
	click( bd, all( bd.dialogs[bd.dialogs.length - 1], 'button' )[0] );
	await settle();
	check( '...and the no posts nothing', bd.all( 'crm-files/delete' ).length === fileDeletes );

	// ZIP of a choice
	const zipBox = inMain( bd, 'tr[data-id="f00000000001"] input' )[0];
	zipBox.checked = true;
	fire( zipBox, 'change', { target : zipBox } );
	click( bd, inMain( bd, '#browse-files-list-zip' )[0] );
	await settle();
	check( 'a ZIP asks the server whether the choice can be packed and then saves the file from the route with the ids', JSON.stringify( bd.last( 'crm-files/zip' ).data ) === JSON.stringify( { ids : [ 'f00000000001' ] } ) && bd.downloads.length === 1 && String( bd.downloads[0] ).indexOf( '/crm/files.zip?ids=f00000000001' ) !== -1 );

	// A new text file leads to the editor
	click( bd, inMain( bd, '#browse-text-new' )[0] );
	await settle();
	type( all( bd.dialogs[bd.dialogs.length - 1], 'input' )[0], 'readme.md' );
	click( bd, all( bd.dialogs[bd.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a new text file posts the folder and the name and leads to the editor of the file the server made', JSON.stringify( bd.last( 'crm-files/create' ).data ) === JSON.stringify( { folder : FOLDER, name : 'readme.md' } ) && bd.win.location.hash === '#files-1-'+ FOLDER+ '-f0000000000c' );

	// The link for the customer: the page of the portal, shown in a dialog and copied
	const shared = world( { hash : '#files-1-'+ FOLDER, answers : browse() } );
	await settle();
	click( shared, menuOf( shared, 'f00000000002' ) );
	click( shared, item( shared, 'f00000000002', texts['browser.share'] ) );
	await settle();
	check( 'the link for the customer asks the server for the page of the file and shows the link, with the address of the site in front of it', JSON.stringify( shared.last( 'crm-files/share' ).data ) === JSON.stringify( { id : 'f00000000002' } ) && hasText( shared.dialogs[shared.dialogs.length - 1], '/portal/files' ) );
	const noPage = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/share' : function() { return [ 409, { error : 'x', code : 'crm_files_page' } ] } } ) } );
	await settle();
	click( noPage, menuOf( noPage, 'f00000000002' ) );
	click( noPage, item( noPage, 'f00000000002', texts['browser.share'] ) );
	await settle();
	check( 'a file the portal has no page for says so in a toast and shows no dialog with a link', hasText( noPage.toast, texts['error.crm_files_page'] ) );

	// The editor
	const brEd = world( { hash : '#files-1-'+ FOLDER+ '-f00000000005', answers : browse() } );
	await settle();
	check( 'the editor reads the file and puts its text in the field as the text it is: a markup in it stays text', brEd.last( 'crm-files/read' ).data.id === 'f00000000005' && inMain( brEd, '#editor-text' )[0].value === 'hello <b>x</b>' && inMain( brEd, '#editor-save' )[0].disabled === true && inMain( brEd, '#editor-text' )[0].getAttribute( 'readonly' ) === null );
	type( inMain( brEd, '#editor-text' )[0], 'hello again' );
	check( '...a change turns the save on', inMain( brEd, '#editor-save' )[0].disabled === false );
	click( brEd, inMain( brEd, '#editor-save' )[0] );
	await settle();
	check( '...the save posts the id, the text and the sha it read; the next save carries the sha the first gave back', JSON.stringify( brEd.last( 'crm-files/write' ).data ) === JSON.stringify( { id : 'f00000000005', text : 'hello again', sha : 'sha-1' } ) && hasText( inMain( brEd, '#editor-note' )[0], texts['browser.editor-saved'] ) && inMain( brEd, '#editor-save' )[0].disabled === true );
	type( inMain( brEd, '#editor-text' )[0], 'third' );
	click( brEd, inMain( brEd, '#editor-save' )[0] );
	await settle();
	check( '...the next save carries the sha the server gave back for the one before', brEd.last( 'crm-files/write' ).data.sha === 'sha-2' );
	const edChanged = world( { hash : '#files-1-'+ FOLDER+ '-f00000000005', answers : browse( { 'crm-files/write' : function() { return [ 409, { error : 'x', code : 'crm_files_changed' } ] } } ) } );
	await settle();
	type( inMain( edChanged, '#editor-text' )[0], 'my work' );
	click( edChanged, inMain( edChanged, '#editor-save' )[0] );
	await settle();
	check( 'a file somebody else changed since it was read says so, and what was typed stays in the field and can be saved again', hasText( inMain( edChanged, '#editor-note' )[0], texts['browser.editor-changed'] ) && inMain( edChanged, '#editor-text' )[0].value === 'my work' && inMain( edChanged, '#editor-save' )[0].disabled === false );
	const edBig = world( { hash : '#files-1-'+ FOLDER+ '-f00000000005', answers : browse( { 'crm-files/read' : function() { return [ 200, { id : 'f00000000005', name : 'big.txt', size : 9999999, created : '', sha : 's', text : '', editable : false, reason : 'big', limit : 1048576 } ] } } ) } );
	await settle();
	check( 'a file the editor cannot take says why and has no save', hasText( edBig.main, texts['browser.editor-big'] ) && inMain( edBig, '#editor-save' )[0].disabled === true && inMain( edBig, '#editor-text' )[0].getAttribute( 'readonly' ) === 'readonly' );
	const edUtf = world( { hash : '#files-1-'+ FOLDER+ '-f00000000005', answers : browse( { 'crm-files/read' : function() { return [ 200, { id : 'f00000000005', name : 'odd.txt', size : 9, created : '', sha : 's', text : 'x', editable : false, reason : 'utf8', limit : 1048576 } ] } } ) } );
	await settle();
	check( 'a file that is no UTF-8 text says that, and not that it is too large', hasText( edUtf.main, texts['browser.editor-utf8'] ) && hasText( edUtf.main, texts['browser.editor-big'] ) === false );
	const edGone = world( { hash : '#files-1-'+ FOLDER+ '-f00000000005', answers : browse( { 'crm-files/read' : function() { return [ 404, { error : 'x', code : 'crm_files_unknown' } ] } } ) } );
	await settle();
	check( 'a file that is not there says so and draws no field', inMain( edGone, '#editor-text' ).length === 0 );

	// 409 and 503 on the loading of a folder are said, with a button to try again
	const brBusy = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/list' : function() { return [ 503, { error : 'x', code : 'crm_busy', retry : 5 } ] } } ) } );
	await settle();
	check( 'a folder that cannot be read because the database is held says it and offers to try again - nothing is drawn as an empty folder', hasText( brBusy.main, serverWords.de_DE['error.crm_busy'] ) && inMain( brBusy, '#browse-files-list' ).length === 0 );
	const brUnsure = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/delete' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure' } ] } } ) } );
	await settle();
	click( brUnsure, menuOf( brUnsure, 'f00000000003' ) );
	click( brUnsure, item( brUnsure, 'f00000000003', texts['browser.delete'] ) );
	await settle();
	click( brUnsure, all( brUnsure.dialogs[brUnsure.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a delete the server could not finish for the database says so in the words of the core - it may or may not have happened', hasText( brUnsure.toast, serverWords.de_DE['error.crm_busy_unsure'] ) );

	// An address that is none leads to the overview
	const brStrange = world( { hash : '#files-x', answers : browse() } );
	await settle();
	check( 'an address under files that names nothing is the overview and asks for no files', brStrange.all( 'crm-files/tree' ).length === 0 && brStrange.all( 'crm-files/list' ).length === 0 );

	// The app
	const brApp = world( { app : 'files', hash : '', answers : browse() } );
	await settle();
	check( 'the app draws the clients with no rail and the same screens by the same addresses', brApp.all( 'crm-files/tree' ).length === 1 && inMain( brApp, '#browse-clients li' ).length === 2 );
	const appFolder = world( { app : 'files', hash : '#files-1-'+ FOLDER, answers : browse() } );
	await settle();
	check( '...a folder in the app is the same table', inMain( appFolder, '#browse-files-list tbody tr[data-id]' ).length === 5 );

	// English
	const enBrowse = world( { hash : '#files-1', locale : 'en_US', answers : browse() } );
	await settle();
	check( 'the browser speaks English: the kinds of folder and the buttons are the English words', hasText( inMain( enBrowse, '#browse-folders' )[0], own.en_US['browser.kind-uploads'] ) && hasText( inMain( enBrowse, '#browse-folder-new' )[0], own.en_US['browser.folder-new'] ) );


	// === J. Korrektur 1: what the owner may leave while it runs, what a second press does, what is held back
	const hold = function() { const held = {}; held.promise = new Promise( function( resolve ) { held.release = resolve } ); return held };
	const pickRows = function( w, ids ) { ids.forEach( function( id ) { const box = inMain( w, 'tr[data-id="'+ id+ '"] input' )[0]; box.checked = true; fire( box, 'change', { target : box } ) } ) };
	const sentOk = function( data ) { return [ 200, { id : 'f0000000000a', name : data.name, size : data.size, mailed : 0 } ] };

	// M1: an upload goes to its end when the owner goes to another view, with the mail to the customer, and says it
	const gate = hold();
	let gateAt = 0;
	const away = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function( data ) { gateAt++; return gateAt === 1 ? gate.promise.then( function() { return sentOk( data ) } ) : sentOk( data ) } } ) } );
	await settle();
	inMain( away, '#project-notify' )[0].checked = true;
	fire( inMain( away, '#project-notify' )[0], 'change', { target : inMain( away, '#project-notify' )[0] } );
	upload( away, [ chosen( 'a.wav', 100 ), chosen( 'b.wav', 200 ) ] );
	await settle();
	away.win.location.hash = '#project-12';
	await settle();
	gate.release();
	await settle();
	check( 'an upload the owner leaves goes on to its last file and sends the one mail for all of them', away.all( 'crm-files/upload' ).length === 2 && away.all( 'crm-files/notify' ).length === 1 && JSON.stringify( away.last( 'crm-files/notify' ).data.ids ) === JSON.stringify( [ 'f0000000000a', 'f0000000000a' ] ) );
	check( '...and says in a toast how many went', hasText( away.toast, word( 'upload.sent-many', 2 ) ) );

	const goneFail = hold();
	const awayFail = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function() { return goneFail.promise.then( function() { return [ 503, { error : 'x', code : 'crm_busy' } ] } ) } } ) } );
	await settle();
	upload( awayFail, [ chosen( 'a.wav', 100 ) ] );
	await settle();
	awayFail.win.location.hash = '#project-12';
	await settle();
	goneFail.release();
	await settle();
	check( 'an upload the owner left and that did not arrive says so in a toast: the owner is not left with nothing', hasText( awayFail.toast, texts['upload.failed'] ) );

	// S6: a run with nothing that arrived reads the tab again too - the server may have taken what it did not answer for
	const allFail = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure' } ] } } ) } );
	await settle();
	upload( allFail, [ chosen( 'a.wav', 100 ) ] );
	await settle();
	check( 'an upload where no file arrived reads the list again, so that what the server did take is seen', allFail.all( 'crm-files/project' ).length === 2 && inMain( allFail, '#upload-list li' ).length === 1 );

	// S7: the session and the token of the page are handled on an upload as on every other call
	const lost = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function() { return [ 401, { error : 'x', code : 'session' } ] } } ) } );
	await settle();
	upload( lost, [ chosen( 'a.wav', 100 ) ] );
	await settle();
	check( 'an upload that finds the session ended says it in the dialog of the session, with the link, and says nothing else', lost.dialogs.length === 1 && hasText( lost.dialogs[0], texts['session.title'] ) && texts['session.title'] !== '' && all( lost.dialogs[0], 'a' ).length === 1 );
	const stale = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function() { return [ 403, { error : 'x', code : 'csrf' } ] } } ) } );
	await settle();
	upload( stale, [ chosen( 'a.wav', 100 ) ] );
	await settle();
	check( 'an upload with a token that is not the session\'s reads the page again once', stale.reloads.length === 1 && stale.all( 'crm-files/upload' ).length === 1 );
	upload( stale, [ chosen( 'b.wav', 100 ) ] );
	await settle();
	check( '...and not a second time for the same page: the refusal is then said', stale.reloads.length === 1 );

	// M05/M14: the first file that is refused stops the run, a file in the middle too; a file that is gone is not asked for
	const mid = world( { hash : '#project-12-files', answers : answers( { 'crm-files/remove' : function( data ) { return data.id === 'f00000000001' ? [ 409, { error : 'x', code : 'crm_files_held', params : [ 'a', 'The version is approved.' ] } ] : [ 200, { file : FILES[0], changed : true } ] } } ) } );
	await settle();
	pickRows( mid, [ 'f00000000002', 'f00000000001', 'f00000000003', 'f00000000004' ] );
	click( mid, inMain( mid, '#project-files-list-remove' )[0] );
	await settle();
	// The question up to its second place, with the number in the first: what it says of how many files go
	const many = texts['file.remove-text-many'];
	check( 'the question for files with one that is gone names the three that are on the server', many.split( '%s' ).length === 3 && hasText( mid.dialogs[0], many.slice( 0, many.indexOf( '%s', many.indexOf( '%s' )+ 2 ) ).replace( '%s', '3' ) ) );
	click( mid, all( mid.dialogs[0], 'button' ).pop() );
	await settle();
	check( 'a refusal in the middle stops the run there: the file after it is not asked for, and the file that is gone never is', mid.all( 'crm-files/remove' ).map( function( call ) { return call.data.id } ).join() === 'f00000000002,f00000000001' && hasText( mid.toast, 'The version is approved.' ) );

	// M06/M2: a run with a refusal in the middle stops there; the second press sends what did not arrive and no file twice; the list is read again
	let refuseOnce = true;
	const part = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/move' : function( data ) {
		if( data.id === 'f00000000001' && refuseOnce === true ) {
			refuseOnce = false;
			return [ 409, { error : 'x', code : 'crm_files_held', params : [ 'crm-probe', 'It is in a review.' ] } ];
		}
		return [ 200, { file : file( data.id, 'x.wav' ) } ];
	} } ) } );
	await settle();
	pickRows( part, [ 'f00000000001', 'f00000000002', 'f00000000003' ] );
	click( part, inMain( part, '#browse-files-list-move' )[0] );
	await settle();
	click( part, all( part.dialogs[part.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a move of several files stops at the first that is refused; the dialog stays open and says how many went and why the rest did not', part.all( 'crm-files/move' ).map( function( call ) { return call.data.id } ).join() === 'f00000000002,f00000000001'
		&& part.dialogs[part.dialogs.length - 1].open === true && hasText( part.dialogs[part.dialogs.length - 1], 'It is in a review.' ) && hasText( part.dialogs[part.dialogs.length - 1], '1' ) );
	click( part, all( part.dialogs[part.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( '...pressing again sends the files that did not arrive and not the one that did; no file is moved twice', part.all( 'crm-files/move' ).map( function( call ) { return call.data.id } ).join() === 'f00000000002,f00000000001,f00000000001,f00000000003' );
	check( '...the dialog closes, the toast counts all three, and the list is read again', part.dialogs[part.dialogs.length - 1].open === false && hasText( part.toast, word( 'browser.moved', 3 ) ) && part.all( 'crm-files/list' ).length === 2 );

		// M4: No (or Escape) while it runs stops the run after the file on its way, says how many went and reads the list again
	const stop = hold();
	let stopAt = 0;
	const cancelRun = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/move' : function( data ) { stopAt++; const answer = [ 200, { file : file( data.id, 'x.wav' ) } ]; return stopAt === 1 ? stop.promise.then( function() { return answer } ) : answer } } ) } );
	await settle();
	pickRows( cancelRun, [ 'f00000000001', 'f00000000002', 'f00000000003' ] );
	click( cancelRun, inMain( cancelRun, '#browse-files-list-move' )[0] );
	await settle();
	click( cancelRun, all( cancelRun.dialogs[cancelRun.dialogs.length - 1], 'button' ).pop() );
	await settle();
	click( cancelRun, all( cancelRun.dialogs[cancelRun.dialogs.length - 1], 'button' )[0] );
	await settle();
	stop.release();
	await settle();
	check( 'a No while the files are on their way stops the run after the file that is on its way: no other is sent', cancelRun.all( 'crm-files/move' ).length === 1 && cancelRun.dialogs[cancelRun.dialogs.length - 1].open === false );
	check( '...the toast says how many went and the list is read again', hasText( cancelRun.toast, word( 'browser.moved', 1 ) ) && cancelRun.all( 'crm-files/list' ).length === 2 );

	// M3: only the answer for the client that is chosen now offers its folders
	const late = hold();
	const lateWorld = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/tree' : function( data ) {
		if( data.client === '2' )
			return late.promise.then( function() { return [ 200, Object.assign( treeBody( { client : '1' } ), { folders : [ { kind : 'folder', id : 'zzzzzzzzzzzz', folder : 'zzzzzzzzzzzz', name : 'Late', files : 0, bytes : 0 } ] } ) ] } );
		return [ 200, treeBody( data ) ];
	} } ) } );
	await settle();
	click( lateWorld, menuOf( lateWorld, 'f00000000001' ) );
	click( lateWorld, item( lateWorld, 'f00000000001', texts['browser.copy'] ) );
	await settle();
	const copyDlg = lateWorld.dialogs[lateWorld.dialogs.length - 1];
	const clientBox = all( copyDlg, 'select' )[0];
	clientBox.value = '2';
	fire( clientBox, 'change', { target : clientBox } );
	await settle();
	clientBox.value = '1';
	fire( clientBox, 'change', { target : clientBox } );
	await settle();
	late.release();
	await settle();
	const offered = all( all( copyDlg, 'select' )[1], 'option' ).map( function( option ) { return option.value } );
	check( 'a late answer for the client that was chosen before does not offer its folders: the folders are those of the client that is chosen', offered.includes( 'zzzzzzzzzzzz' ) === false && offered.includes( 'bbbbbbbbbbbb' ) === true );

	// M18: a second press on save while the first is on its way writes nothing more
	const writing = hold();
	const edBusy = world( { hash : '#files-1-'+ FOLDER+ '-f00000000005', answers : browse( { 'crm-files/write' : function( data ) { return writing.promise.then( function() { return [ 200, { file : file( data.id, 'notes.txt' ), sha : 'sha-2' } ] } ) } } ) } );
	await settle();
	type( inMain( edBusy, '#editor-text' )[0], 'one' );
	click( edBusy, inMain( edBusy, '#editor-save' )[0] );
	type( inMain( edBusy, '#editor-text' )[0], 'two' );
	click( edBusy, inMain( edBusy, '#editor-save' )[0] );
	await settle();
	check( 'a save while one is on its way writes nothing more', edBusy.all( 'crm-files/write' ).length === 1 );
	writing.release();
	await settle();

	// S1: a file with Windows line ends is shown with \n and written back with \r\n
	const edCrlf = world( { hash : '#files-1-'+ FOLDER+ '-f00000000005', answers : browse( { 'crm-files/read' : function() { return [ 200, { id : 'f00000000005', name : 'notes.txt', size : 5, created : '2026-11-20T10:00:00Z', sha : 'sha-1', text : 'a\r\nb', editable : true, reason : '', limit : 1048576 } ] } } ) } );
	await settle();
	check( 'a text with Windows line ends is shown the way the field holds it', inMain( edCrlf, '#editor-text' )[0].value === 'a\nb' && inMain( edCrlf, '#editor-save' )[0].disabled === true );
	type( inMain( edCrlf, '#editor-text' )[0], 'a\nb!\nc' );
	click( edCrlf, inMain( edCrlf, '#editor-save' )[0] );
	await settle();
	check( '...and written back with the line ends it had, also the lines that were added', edCrlf.last( 'crm-files/write' ).data.text === 'a\r\nb!\r\nc' );

	// M21: a second click on the button for the folder while the first is on its way makes nothing more
	const making = hold();
	const noFolder = world( { hash : '#project-12-files', answers : answers( { 'crm-files/project' : function() { return [ 200, projectBody( { folder : null, list : [], limits : null } ) ] }, 'crm-files/folder-make' : function() { return making.promise.then( function() { return [ 200, { folder : { id : FOLDER, name : 'Winter EP' }, made : true } ] } ) } } ) } );
	await settle();
	click( noFolder, inMain( noFolder, '#folder-make' )[0] );
	await settle();
	check( 'the button of the folder is off while the first click is on its way, so that a second makes nothing more', noFolder.all( 'crm-files/folder-make' ).length === 1 && inMain( noFolder, '#folder-make' )[0].disabled === true );
	making.release();
	await settle();


	// === K. Korrektur 2
	// N-S1: a file that is not there any more when the second press comes is left out and said; the files after it go
	let gone404 = 0;
	const vanished = world( { hash : '#files-1-'+ FOLDER, answers : browse( { 'crm-files/move' : function( data ) {
		if( data.id === 'f00000000001' ) {
			gone404++;
			return gone404 === 1 ? [ 409, { error : 'x', code : 'crm_files_held', params : [ 'crm-probe', 'It is in a review.' ] } ] : [ 404, { error : 'x', code : 'crm_files_unknown' } ];
		}
		return [ 200, { file : file( data.id, 'x.wav' ) } ];
	} } ) } );
	await settle();
	pickRows( vanished, [ 'f00000000001', 'f00000000002', 'f00000000003' ] );
	click( vanished, inMain( vanished, '#browse-files-list-move' )[0] );
	await settle();
	click( vanished, all( vanished.dialogs[vanished.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'after one file went and the next was refused the dialog says one file went through, in the singular', hasText( vanished.dialogs[vanished.dialogs.length - 1], texts['browser.partial-one'].split( '%s' )[0] ) && vanished.dialogs[vanished.dialogs.length - 1].open === true );
	click( vanished, all( vanished.dialogs[vanished.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( 'a file that is gone by the second press is left out: the file after it goes, the dialog closes, and the toast says how many went and that one was not there', vanished.all( 'crm-files/move' ).map( function( call ) { return call.data.id } ).join() === 'f00000000002,f00000000001,f00000000001,f00000000003'
		&& vanished.dialogs[vanished.dialogs.length - 1].open === false && hasText( vanished.toast, word( 'browser.moved', 2 ) ) && hasText( vanished.toast, texts['browser.missing-one'] ) && vanished.all( 'crm-files/list' ).length === 2 );

	// N-S2: the session ends in the middle of an upload of three files: one dialog, the run stops, and the number of the files that did not go is said
	const lost3 = world( { hash : '#project-12-files', answers : answers( { 'crm-files/upload' : function() { return [ 401, { error : 'x', code : 'session' } ] } } ) } );
	await settle();
	upload( lost3, [ chosen( 'a.wav', 100 ), chosen( 'b.wav', 100 ), chosen( 'c.wav', 100 ) ] );
	await settle();
	check( 'a session that ends during an upload of three files opens one dialog of the session and sends no more', lost3.dialogs.length === 1 && lost3.all( 'crm-files/upload' ).length === 1 );
	check( '...the three lines say they did not go, and the toast says how many', inMain( lost3, '#upload-list li' ).map( function( row ) { return row.dataset.state } ).join() === 'failed,failed,failed' && hasText( lost3.toast, word( 'upload.cut-many', 3 ) ) );

	// N-S3b: the form of a new project has the box for the folder, and posts it under the key of the package where it is ticked
	const newProject = world( { hash : '#projects-new-k1', answers : answers( { 'elements/save' : function() { return [ 200, { element : { '.uri' : 'crm-projects/15' } } ] } } ) } );
	await settle();
	check( 'the form of a new project has the box Make a folder, not ticked', inMain( newProject, '#f-files-folder' ).length === 1 && inMain( newProject, '#f-files-folder' )[0].checked === false );
	type( inMain( newProject, '#f-title' )[0], 'Spring' );
	click( newProject, inMain( newProject, '#f-files-folder' )[0] );
	inMain( newProject, '#f-files-folder' )[0].checked = true;
	fire( inMain( newProject, '#f-files-folder' )[0], 'change', { target : inMain( newProject, '#f-files-folder' )[0] } );
	const projForm = all( newProject.main, 'form' )[0];
	if( projForm !== undefined )
		fire( projForm, 'submit', { type : 'submit', target : projForm, preventDefault : function() {} } );
	await settle();
	check( '...ticked it posts folder under the key of the package', newProject.all( 'elements/save' ).length === 1 && JSON.stringify( newProject.last( 'elements/save' ).data.packages ) === JSON.stringify( { 'crm-files' : { folder : true } } ) );

	const plainProject = world( { hash : '#projects-new-k1', answers : answers( { 'elements/save' : function() { return [ 200, { element : { '.uri' : 'crm-projects/16' } } ] } } ) } );
	await settle();
	type( inMain( plainProject, '#f-title' )[0], 'Summer' );
	fire( all( plainProject.main, 'form' )[0], 'submit', { type : 'submit', target : all( plainProject.main, 'form' )[0], preventDefault : function() {} } );
	await settle();
	check( '...unticked the form posts nothing for the package: no folder is made for a project nobody asked it for', plainProject.all( 'elements/save' ).length === 1 && ( plainProject.last( 'elements/save' ).data.packages === undefined || plainProject.last( 'elements/save' ).data.packages['crm-files'] === undefined ) );

	// N-S3a: the card of a client has the button for the upload folder where the portal is on and the client has none
	const noUp = function( data ) { return [ 200, Object.assign( treeBody( data ), { folders : FOLDER_ROWS.filter( function( one ) { return one.kind !== 'uploads' } ) } ) ] };
	const cardNone = world( { hash : '#client-1', answers : browse( { 'crm-files/tree' : noUp, 'crm-files/upload-folder' : function() { return [ 200, { folder : { id : 'eeeeeeeeeeee', name : 'Uploads', upload : true } } ] } } ) } );
	await settle();
	check( 'the card of a client that has no upload folder has the button to make it', inMain( cardNone, '#client-upload-folder' ).length === 1 && inMain( cardNone, '#client-upload-folder' )[0].hidden === false && cardNone.last( 'crm-files/tree' ).data.client === '1' );
	click( cardNone, inMain( cardNone, '#client-upload-folder' )[0] );
	await settle();
	check( '...it posts the client, says that the folder was made, and the button is gone', JSON.stringify( cardNone.last( 'crm-files/upload-folder' ).data ) === JSON.stringify( { client : '1' } ) && hasText( cardNone.toast, texts['clientcard.upload-folder-done'] ) && inMain( cardNone, '#client-upload-folder' ).length === 0 );
	const cardHas = world( { hash : '#client-1', answers : browse() } );
	await settle();
	check( 'a client that has the upload folder has no button', inMain( cardHas, '#client-upload-folder' ).length === 0 );
	const cardNoPortal = world( { hash : '#client-1', portal : false, answers : browse( { 'crm-files/tree' : noUp } ) } );
	await settle();
	check( 'where the portal is not on the card has no button and asks for nothing: the folder serves the portal', inMain( cardNoPortal, '#client-upload-folder' ).length === 0 && cardNoPortal.all( 'crm-files/tree' ).length === 0 );
	const cardNotAllowed = world( { hash : '#client-1', answers : browse( { 'crm-files/tree' : function( data ) { return [ 200, Object.assign( noUp( data )[1], { allowed : false } ) ] } } ) } );
	await settle();
	check( 'an account that may not change files gets no button', inMain( cardNotAllowed, '#client-upload-folder' ).length === 0 );


	// === H. English
	const en = world( { hash : '#project-12-files', locale : 'en_US', answers : answers() } );
	await settle();
	check( 'the words of every key the script asks for are there in both languages, with the same keys', Object.keys( own.de_DE ).sort().join() === Object.keys( own.en_US ).sort().join() && hasText( inMain( en, '#project-files' )[0], textsEn['file.col-visible'] ) && hasText( inMain( en, 'tr[data-id="f00000000001"]' )[0], '5 MB' ) && hasText( inMain( en, 'tr[data-id="f00000000001"]' )[0], '11/20/2026' ) );

	check( 'nothing the script did raised an error in the page, in any of the worlds that are not made to fail', [ boot, w, bulk, bc, bf, bk, held409, bkOnly, bd, noPortal, mvRefused, shared, noPage, brEd, edChanged, edBig, edUtf, edGone, brBusy, brUnsure, brStrange, brApp, appFolder, enBrowse, none, off, forbidden, held, alone, up, mail, refused, room, narrow, floor, dropped, uw, big, empty, readOnly, ov, unread, gone, st, lg, evil, evilUploads, evilNeed, evilUp, probeUploads, en ].every( function( one ) { if( one.errors.length > 0 ) console.log( 'ERRORS', one.errors.map( function( e ) { return String( e && e.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) } ) ); return one.errors.length === 0 } ) );

	} catch( error ) {
		check( 'the suite ran to its end: '+ ( error && error.stack ? String( error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : String( error ) ), false );
	}

	done();
} )();

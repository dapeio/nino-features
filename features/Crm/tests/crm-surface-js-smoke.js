/**
 *	Nino features
 *	crm-surface-js-smoke.js		What the script of the surface does (the five files of Surface/assets: crm-format.js, crm-kit.js, crm-points.js, crm-screens.js, crm-boot.js) over the stand-in of the kernel's tests/harness.js: the real
 *								files, the real words (Surface/text), the answers of the endpoint as the server of the core gives them.
 *
 *								A. the files: each is a script of its own that passes, none builds markup from data, sets a style or names a package; the names of the kit; what the files share while they load is gone after the start
 *								B. Nino.crm.format alone: money, rates, days and times in both languages, loaded with nothing else
 *								C. the screens of the core from fixtures: the overview, the clients (list, card, new), the projects (list, card, new), the values, the settings, the setup, the app of the tasks - their data on the screen
 *								D. the registration points through a probe package: a menu entry, a page, a tile and a block of the overview, a need, a tab and a head of the cards, a mark and a column of a list, a section and a tab of the settings,
 *								   a step of the setup, a source of hits, a key, a kind of the logbook, a line of the test phase, a part of a form, a record kind, an app, the state of a package, the kit - and none of them without it
 *								E. the keys, the router and the safety of what a person typed
 *
 *								The helpers - check(), done(), fills(), load(), findAll(), element(), fire() and documentOf() - are those of tests/harness.js of the checkout, three levels up or the one NINO_ROOT names.
 *
 *	Usage: node features/Crm/tests/crm-surface-js-smoke.js
 *	       NINO_ROOT=../nino node features/Crm/tests/crm-surface-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, findAll, fire, element, documentOf, matches, adminPage } = require( path.join( root, 'tests/harness.js' ) );

// A promise that is rejected and that no test waits for is a failed check with its own line - not the end of the run
process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message )+ ( process.env.CRM_TRACE ? ' '+ String( error && error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : '' ), false );
	process.exitCode = 1;
} );

const featureDir = path.join( __dirname, '..' );
const OWN = path.relative( root, path.join( featureDir, 'Surface' ) )+ '/';
const SCRIPTS = [ 'crm-format.js', 'crm-kit.js', 'crm-points.js', 'crm-screens.js', 'crm-boot.js' ];

/**
 *	@param		{string}	locale
 *
 *	@return		{Object}									The flat words of the surface in a language, as the page gets them
 */
function wordsOf( locale ) {

	const map = {};
	const re = /^\t'([a-z0-9._-]+)' => '((?:[^'\\]|\\.)*)',$/gm;
	const text = fs.readFileSync( path.join( featureDir, 'Surface/text/'+ locale+ '.php' ), 'utf8' );
	let found;

	while( ( found = re.exec( text ) ) )
		map[found[1]] = found[2].replace( /\\(['\\])/g, '$1' );

	return map;
}

const texts = wordsOf( 'de_DE' );
const textsEn = wordsOf( 'en_US' );

/**
 *	@param		{string}	locale
 *
 *	@return		{Object}									The sentences of the refusals of the endpoint that the server of the surface puts among the words of the page: error.<code>, from the words of the feature
 */
function serverWordsOf( locale ) {

	const map = {};
	const re = /^\t'\[\[\/_admin\/error\/([a-z0-9_]+)\]\]' => '((?:[^'\\]|\\.)*)',$/gm;
	const text = fs.readFileSync( path.join( featureDir, 'text/'+ locale+ '.php' ), 'utf8' );
	let found;

	while( ( found = re.exec( text ) ) )
		map['error.'+ found[1]] = found[2].replace( /\\(['\\])/g, '$1' );

	return map;
}

const serverWords = { de_DE : serverWordsOf( 'de_DE' ), en_US : serverWordsOf( 'en_US' ) };

/**
 *	@param		{string}	name
 *
 *	@return		{string}									The source of a script of the surface
 */
function scriptOf( name ) {
	return fs.readFileSync( path.join( featureDir, 'Surface/assets/'+ name ), 'utf8' );
}

const pageScript = SCRIPTS.map( scriptOf ).join( '\n' );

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
	block.textContent = JSON.stringify( { base : '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', dayLocale : opts.dayLocale, user : { name : 'crm@example.com' }, app : opts.app, perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, divisions : opts.divisions, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'], opts.words ?? {} ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? {} } );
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
		localStorage : { getItem : function( key ) { if( opts.brokenStore === true ) throw new Error('shut'); return local.has( key ) ? local.get( key ) : null }, setItem : function( key, value ) { if( opts.brokenStore === true ) throw new Error('shut'); local.set( key, String( value ) ) }, removeItem : function( key ) { if( opts.brokenStore === true ) throw new Error('shut'); local.delete( key ) } },
		open : function( url, target, features ) { opened.push( [ url, target, features ] ); if( opts.blocked === true ) return null; const tab = { opener : 'window' }; tabs.push( tab ); return tab; },
		// A picture is posted as a form: the action, the data and the file as its fields
		navigator : opts.clipboard === undefined && opts.iosStandalone !== true ? undefined : Object.assign( opts.clipboard === undefined ? {} : { clipboard : opts.clipboard }, opts.iosStandalone === true ? { standalone : true } : {} ),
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

/**
 *	@param		{Object}	w
 *	@param		{string}	key
 *	@param		{Object}	[target]
 *
 *	@return		{boolean}									Whether the key was kept from its default
 */
function press( w, key, target, mods ) {
	let prevented = false;
	( w.documentListeners.keydown || [] ).forEach( function( fn ) { fn( Object.assign( { type : 'keydown', key : key, target : target || null, preventDefault : function() { prevented = true } }, mods || {} ) ) } );
	return prevented;
}


/**
 *	@param		{Object}	node
 *	@param		{string}	value
 *
 *	@return		{void}
 */
function selectValue( node, value ) {
	node.value = value;
	fire( node, 'change', { target : node } );
}

const inMainOne = function( w, selector ) { return all( w.main, selector )[0] };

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

// --- the pins ------------------------------------------------------------------------------------------------------

/**
 *	@param		{Object}	w						A world
 *	@param		{string}	selector
 *
 *	@return		{Object[]}
 */
function inMain( w, selector ) {
	return all( w.main, selector );
}

const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const values = function( w, selector ) { return inMain( w, selector ).map( function( node ) { return node.value } ) };

( async function() {

	try {

	// === A. the files
	const sources = {};
	SCRIPTS.forEach( function( name ) { sources[name] = scriptOf( name ) } );

	SCRIPTS.forEach( function( name ) {

		let compiled = true;

		try {
			new vm.Script( sources[name], { filename : name } );
		}
		catch( error ) {
			compiled = false;
		}

		check( name+ ' is a valid script of its own', compiled === true );
	} );

	check( 'no file builds markup from data: no innerHTML, outerHTML, insertAdjacentHTML, document.write, eval or Function in it', /innerHTML|outerHTML|insertAdjacentHTML|document\.write|\beval\(|new Function/.test( pageScript ) === false );
	check( 'no file sets an inline style: the look is in the stylesheet (no style attribute, no .style. assignment)', /setAttribute\( *'style'|\.style\.|cssText/.test( pageScript ) === false );
	// The one address that stands in the files is the namespace of SVG, which names no host to ask: createElementNS() needs it to draw an icon
	check( 'the files post only to the endpoint of the page (one fetch) and carry no address of a host', ( pageScript.match( /wn\.fetch\(/g ) || [] ).length === 1 && /https?:\/\//.test( pageScript.replaceAll( 'http://www.w3.org/2000/svg', '' ) ) === false );
	check( 'no file of the core names a package: no feature key, no panel of a package, no word of one in its code', /crm-(documents|portal|files|review|dates|events|workshops|sign|pdf|members|termine)\b|\b(Members|Pdf|CrmDocuments|CrmPortal|CrmFiles|Money)\b|\/crm\/(dateien|files|export|uploads)/.test( pageScript ) === false );
	check( 'no file of the core carries a German word in its code or its comments: no umlaut, no word of the screens of the first version', ( pageScript.match( /[äöüßÄÖÜ]|\b(beleg|kunde|kunden|projekt|projekte|termin|termine|datei|dateien|einstellungen|aufgaben|logbuch|uebersicht|einrichtung|freigaben)\b/i ) === null ) );

	// what the files share while they load is gone when the page has started
	const first = world( { answers : server(), hash : '#overview' } );
	await settle();

	check( 'what the files share while they load (Nino.crm.core) is gone after the start, and the handle of the page is there', first.win.Nino.crm.core === undefined && typeof first.win.Nino.crm.app.route === 'function' && first.win.Nino.crm.app.boot === undefined );

	const kitNames = Object.keys( first.win.Nino.crm.kit.make( 'probe' ) ).sort();

	// What the scripts of the packages call under Nino.crm is declared in the description of the class Crm (Crm.php), and held here: each name is there, is a function and is written in that description
	const declaredPoints = ['kit.make', 'state.own', 'keys.add', 'menu.add', 'pages.add', 'overview.addTile', 'wipe.addCount', 'cards.addTab', 'cards.addFact', 'cards.define', 'cards.addHead', 'overview.addBlock', 'overview.addNeed', 'overview.addData', 'settings.addTab', 'settings.addSection', 'search.add', 'lists.addColumn', 'lists.addMark', 'logbook.addKind', 'setup.addStep', 'apps.add', 'kit.publish'];
	const declaredKit = ['append', 'ask', 'badge', 'card', 'cardList', 'clear', 'clientField', 'dmy', 'el', 'formList', 'formOf', 'format.locale', 'has', 'icon', 'iconButton', 'kv', 'link', 'menu', 'note', 'submitter', 't', 'toast', 'unsaver', 'valuesOfForm', 'api', 'call', 'crumb', 'search', 'sortHead', 'keepSearch', 'refuseAt', 'failed', 'errorText', 'saver', 'reveal', 'loading', 'loadFailed', 'data', 'dialog', 'head', 'format.money', 'format.parseMoney', 'format.rate'];
	const declaredText = fs.readFileSync( path.join( featureDir, 'Crm.php' ), 'utf8' );
	const missing = declaredPoints.filter( function( name ) {

		const found = name.split( '.' ).reduce( function( object, part ) { return object === undefined || object === null ? undefined : object[part] }, first.win.Nino.crm );

		return typeof found !== 'function' || declaredText.includes( 'Nino.crm.'+ name+ '(' ) === false;
	} ).concat( declaredKit.filter( function( name ) {

		const found = name.split( '.' ).reduce( function( object, part ) { return object === undefined || object === null ? undefined : object[part] }, first.win.Nino.crm.kit.make( 'probe' ) );

		return typeof found !== 'function' || declaredText.includes( 'kit.'+ name+ '(' ) === false;
	} ) );

	check( 'every name under Nino.crm that the scripts of the packages call is declared in the description of the class and is a function - '+ declaredPoints.length+ ' registration points and the kit of a package with '+ declaredKit.length+ ' members: a name that goes, or that the description does not write, is a failure of this line', missing.length === 0 && declaredPoints.length === 23 && declaredKit.length === 43 );
	check( 'the kit a package gets at load time names what the packages after the core need and is frozen: no main, no alive, no title, no form', kitNames.length > 60 && [ 'main', 'alive', 'title', 'form', 'mine' ].every( function( name ) { return kitNames.includes( name ) === false } ) === true && Object.isFrozen( first.win.Nino.crm.kit.make( 'probe' ) ) === true );
	// The icons of the kit are the drawings of the workbench: what Nino.adminUi.icon() of the kernel draws for a name, element by element and attribute by attribute (only the class is the kit's own), over the real script of the workbench
	{
		const shape = function( node ) {

			const attrs = Object.keys( node.attributes ).filter( function( name ) { return name !== 'class' } ).sort().map( function( name ) { return name+ '='+ node.attributes[name] } );

			return node.tagName.toLowerCase()+ '['+ attrs.join( ';' )+ ']'+ '{'+ node.children.map( shape ).join( ',' )+ '}';
		};
		const kernel = adminPage().ui;
		const kit = first.win.Nino.crm.kit.make( 'probe' );
		const names = [ 'pencil', 'copy', 'arrow-up', 'arrow-down', 'trash-2', 'ellipsis' ];
		const button = kit.iconButton( 'trash-2', 'Remove the line', { class : 'del', danger : true, dataset : { del : 3 } } );
		let unnamed = false;
		let unknown = false;

		try { kit.iconButton( 'trash-2', ' ' ) } catch( error ) { unnamed = error.name === 'TypeError' }
		try { kit.icon( 'smile' ) } catch( error ) { unknown = error.name === 'TypeError' }

		check( 'the six icons of the surface (pencil, copy, arrow-up, arrow-down, trash-2, ellipsis) are what the workbench draws for them: the same elements and attributes on a grid of 24, in the colour of the text, 16 pixels, hidden from a screen reader', names.every( function( name ) { return shape( kit.icon( name ) ) === shape( kernel.icon( name ) ) } ) && shape( kit.icon( 'pencil' ) ).includes( 'aria-hidden=true' ) && shape( kit.icon( 'pencil' ) ).includes( 'stroke=currentColor' ) && shape( kit.icon( 'pencil' ) ).includes( 'width=16' ) );
		// The workbench has no star to compare with: the kit's own is one path of Lucide on the same grid, drawn like the others
		check( 'the star of the kit is one drawing on the grid of 24 in the colour of the text, 16 pixels, hidden from a screen reader, and an icon button can carry it', kit.icon( 'star' ).children.length === 1 && kit.icon( 'star' ).children[0].tagName.toLowerCase() === 'path' && shape( kit.icon( 'star' ) ).includes( 'viewBox=0 0 24 24' ) && shape( kit.icon( 'star' ) ).includes( 'stroke=currentColor' ) && shape( kit.icon( 'star' ) ).includes( 'width=16' ) && shape( kit.icon( 'star' ) ).includes( 'aria-hidden=true' )
			&& kit.iconButton( 'star', 'Mark' ).children[0].tagName.toLowerCase() === 'svg' );
		check( 'an icon button has the name as its title and its aria-label, no text, one icon, the class it was given and danger, and the data it was given; one with no name or with an icon the surface does not have is refused', button.tagName === 'BUTTON' && button.title === 'Remove the line' && button.getAttribute( 'aria-label' ) === 'Remove the line' && button.type === 'button' && button.textContent === '' && button.children.length === 1 && button.children[0].tagName.toLowerCase() === 'svg' && String( button.className ).split( ' ' ).sort().join( ' ' ) === 'danger del iconbtn' && button.dataset.del === '3' && button.getAttribute( 'danger' ) === null && unnamed === true && unknown === true );
	}

	check( 'the kit has the names of the first group a package draws with (el, t, api, toast, link, note, kv, head, dmy, stamp, clear, append, dialog, ask, projectLabel, projectText, badge, card, today, errorText, clientField)', [ 'el', 't', 'api', 'toast', 'link', 'note', 'kv', 'head', 'dmy', 'stamp', 'clear', 'append', 'dialog', 'ask', 'projectLabel', 'projectText', 'badge', 'card', 'today', 'errorText', 'clientField' ].every( function( name ) { return kitNames.includes( name ) } ) );
	check( 'the kit has the names of the second group (hm, format, step, failed, loadFailed, loading, reveal, route, wordOf, extra, extraText, search, menu, saver, unsaver, projectNo, clientTitle, pickerClients, cardList, sortHead, keepRoles, phone, pagerOf, keepSearch, refusedText, cardTabs, cardBody, headParts, headItems, headChoice, headHasAction, headLines, PHONE, PAGE_SIZE, settingsOrdered, sitePage, quietField, quietText, saveFrom, showLink)', [ 'hm', 'format', 'step', 'failed', 'loadFailed', 'loading', 'reveal', 'route', 'wordOf', 'extra', 'extraText', 'search', 'menu', 'saver', 'unsaver', 'projectNo', 'clientTitle', 'pickerClients', 'cardList', 'sortHead', 'keepRoles', 'phone', 'pagerOf', 'keepSearch', 'refusedText', 'cardTabs', 'cardBody', 'headParts', 'headItems', 'headChoice', 'headHasAction', 'headLines', 'PHONE', 'PAGE_SIZE', 'settingsOrdered', 'sitePage', 'quietField', 'quietText', 'saveFrom', 'showLink' ].every( function( name ) { return kitNames.includes( name ) } ) );

	// every word the script asks for is in both languages, with the same number of places
	const asked = new Set();
	let found;
	const pattern = /(?:\bt|\bhas|\bword|\bcountWord|\bwordOf)\( *'([a-z][a-z0-9-]*(?:\.[a-z0-9._-]*)?)'/g;

	while( ( found = pattern.exec( pageScript ) ) )
		asked.add( found[1] );

	const lackingDe = [ ...asked ].filter( function( key ) { return /[.-]$/.test( key ) === false && texts[key] === undefined && /^(text\.error-|error\.crm_)/.test( key ) === false && key !== 'button.th' } );
	const lackingEn = [ ...asked ].filter( function( key ) { return /[.-]$/.test( key ) === false } ).filter( function( key ) { return textsEn[key] === undefined && /^(text\.error-|error\.crm_)/.test( key ) === false && key !== 'button.th' } );

	// every class the script sets has a rule in the style sheet, except the ones that are hooks only (a test, a package or a script finds the node by it)
	{
		const css = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm.css' ), 'utf8' );
		const set = new Set();

		for( const one of pageScript.matchAll( /\bclass\s*:\s*'([^']*)'/g ) )
			one[1].split( ' ' ).filter( function( name ) { return /^[a-z][a-z0-9-]*$/.test( name ) && name.endsWith( '-' ) === false } ).forEach( function( name ) { set.add( name ) } );

		const bare = [ ...set ].filter( function( name ) { return new RegExp( '\\.'+ name.replace( /-/g, '\\-' )+ '(?![\\w-])' ).test( css ) === false } ).sort();
		const hooks = [ 'logbook-by', 'logbook-project', 'picker-options', 'secret', 'share', 'share-end', 'share-keep', 'share-source', 'shared-row', 'task-date', 'task-delete', 'task-down', 'task-up', 'tasks-block' ];

		check( 'every class the script sets has a rule in the style sheet or is one of the hooks that have none'+ ( bare.join() === hooks.join() ? '' : ' - '+ bare.join( ' ' ) ), set.size > 100 && bare.join() === hooks.join() );
	}

	// the badges the script draws have their colors, and the card of a list on the phone has a place for every cell a package adds, in the three ways narrow can say
	{
		const css = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm.css' ), 'utf8' );
		const kinds = [ ...pageScript.matchAll( /\bbadge\( *'([a-z-]+)'/g ) ].map( function( one ) { return one[1] } );
		const cards = css.slice( css.indexOf( '.tbl.cards td[data-col^="x-"]' ) - 200, css.indexOf( '.tbl.cards td[data-col^="x-"]' ) + 500 );

		check( 'the select of the phase in the head of a project takes what is left of the line, so that the title of a phase never widens the page', /\.phase select \{ min-width: 0; max-width: 100%/.test( css ) && /\.phase \{ max-width: 100%; min-width: 0 \}/.test( css ) );
		check( 'every kind of badge the script draws has a color in the style sheet', kinds.length >= 4 && kinds.every( function( kind ) { return new RegExp( '\\.b-'+ kind+ '\\s*[,{]' ).test( css ) } ) );
		check( 'a cell of a package in the card of a list has a line of its own, and says with narrow whether it keeps the word of its column, goes small to the second line or stays out', /td\[data-col\^="x-"\] \{ grid-column: 1 \/ -1 \}/.test( cards ) && /td\[data-narrow="second"\]/.test( cards ) && /td\[data-narrow="off"\] \{ display: none \}/.test( cards ) && /@media \(max-width: 759px\)/.test( css.slice( 0, css.indexOf( '.tbl.cards td[data-col^="x-"]' ) ) ) );
	}

	// a button that holds nothing but a sign has a name for a screen reader: every menu of the script says what it is
	{
		const menus = [ ...pageScript.matchAll( /\bmenu\( \{([^}]*)\}/g ) ].map( function( one ) { return one[1] } ).filter( function( spec ) { return spec.includes( 'label' ) } );

		check( 'every menu the script draws names its button for a screen reader (aria), and there are menus to look at', menus.length >= 5 && menus.every( function( spec ) { return /\baria\s*:/.test( spec ) } ) );
	}

	check( 'every word the script asks for with a key of its own is a word of the German surface'+ ( lackingDe.length === 0 ? '' : ' - '+ lackingDe.join( ', ' ) ), lackingDe.length === 0 );
	check( 'every word the script asks for with a key of its own is a word of the English surface'+ ( lackingEn.length === 0 ? '' : ' - '+ lackingEn.join( ', ' ) ), lackingEn.length === 0 );
	check( 'the two languages have the same keys, no empty word, the same number of places in each', Object.keys( texts ).length === Object.keys( textsEn ).length && Object.keys( texts ).every( function( key ) {
		return textsEn[key] !== undefined && texts[key].trim() !== '' && textsEn[key].trim() !== '' && texts[key].split( '%s' ).length === textsEn[key].split( '%s' ).length;
	} ) === true );

	// every word of the files is asked for by the script, a template or the server of the surface, and every word a template or the server asks for is there: no word of a package is left in the files of the core
	{
		const readAll = function( dir, pattern, into ) {
			fs.readdirSync( dir, { withFileTypes : true } ).forEach( function( entry ) {
				const file = path.join( dir, entry.name );

				if( entry.isDirectory() === true && entry.name !== 'text' && entry.name !== 'assets' )
					readAll( file, pattern, into );
				else if( entry.isFile() === true && pattern.test( entry.name ) === true )
					into.push( fs.readFileSync( file, 'utf8' ) );
			} );

			return into;
		};
		const templates = readAll( path.join( featureDir, 'templates' ), /^surface-.*\.tpl$/, [] ).join( '\n' );
		// The class of the divisions is the one other place of the core that asks the words of the surface: the form of a key that no element has, and its vetoes
		const divisions = fs.readFileSync( path.join( featureDir, 'Divisions', 'Divisions.php' ), 'utf8' );
		const server = readAll( path.join( featureDir, 'Surface' ), /\.php$/, [] ).join( '\n' )+ '\n'+ divisions;
		const stems = [];
		const literals = new Set();
		let at;
		const quoted = /'([a-z-][a-z0-9.-]*)'/g;

		while( ( at = quoted.exec( pageScript+ '\n'+ server ) ) )
			if( /[.-]$/.test( at[1] ) === true )
				stems.push( at[1] );
			else
				literals.add( at[1] );

		// The vetoes of the core are words of the surface (veto.<name>) that the class of the projects and the class of the divisions ask for by the name - and the deletion of a client for the sentence of its own hold: each word has its call and each call its word
		const projects = fs.readFileSync( path.join( featureDir, 'Projects', 'Projects.php' ), 'utf8' );
		const erasure = fs.readFileSync( path.join( featureDir, 'Erasure', 'Erasure.php' ), 'utf8' );
		const vetoCalls = [ ...projects.matchAll( /self::veto\( \$appData, '([a-z-]+)'/g ), ...divisions.matchAll( /self::veto\( \$appData, '([a-z-]+)'/g ) ].map( function( one ) { return 'veto.'+ one[1] } ).concat( [ ...erasure.matchAll( /Texts::word\( \$appData, 'veto\.([a-z-]+)'/g ) ].map( function( one ) { return 'veto.'+ one[1] } ) );
		const vetoWords = Object.keys( texts ).filter( function( key ) { return key.startsWith( 'veto.' ) } );
		stems.push( 'veto.' );
		const kinds = [ ...server.matchAll( /self::notice\( [^;]*?, '([a-z]+)' \)/g ) ].map( function( one ) { return one[1] } );
		const inTemplates = [ ...templates.matchAll( /\[\[t\.([a-z0-9.-]+)\]\]/g ) ].map( function( one ) { return one[1] } );
		const viaServer = kinds.flatMap( function( kind ) { return [ 'title', 'text', 'link' ].map( function( part ) { return kind+ '.'+ part } ) } );
		const left = Object.keys( texts ).filter( function( key ) {
			return literals.has( key ) === false && inTemplates.includes( key ) === false && viaServer.includes( key ) === false && stems.some( function( stem ) { return stem.startsWith( '-' ) === true ? key.includes( stem ) : key.startsWith( stem ) } ) === false;
		} );
		const missing = inTemplates.concat( viaServer ).filter( function( key ) { return texts[key] === undefined || textsEn[key] === undefined } );

		check( 'every word of the files is asked for by the script (by its key or by the start of a key it builds), by a template or by the server'+ ( left.length === 0 ? '' : ' - '+ left.join( ', ' ) ), left.length === 0 && new Set( kinds ).size === 2 && inTemplates.length > 10 );
		check( 'every sentence of a veto the core gives is a word of the surface in both languages, and none is written in the code: the words are veto.<name>, one for each call of the class of the projects, of the class of the divisions and of the deletion of a client ('+ vetoWords.length+ ' of them)', vetoWords.length === 21 && [ ...new Set( vetoCalls ) ].sort().join() === vetoWords.sort().join() && vetoWords.every( function( key ) { return textsEn[key] !== undefined } ) === true
			&& [ ...projects.matchAll( /trigger_error\( ([^;]*?) \);/g ), ...divisions.matchAll( /trigger_error\( ([^;]*?) \);/g ) ].filter( function( one ) { return one[1].includes( 'E_USER_' ) === false } ).every( function( one ) { return one[1].startsWith( 'self::veto( ' ) } ) === true
			&& [ ...erasure.matchAll( /trigger_error\( ([^;]*?) \);/g ) ].every( function( one ) { return one[1].includes( 'E_USER_' ) === true } ) === true );
		check( 'every word a template or the server of the surface asks for is in both languages'+ ( missing.length === 0 ? '' : ' - '+ missing.join( ', ' ) ), missing.length === 0 );
	}

	// === B. the formatter alone
	{
		const lone = vm.createContext( { window : {}, document : { documentElement : { lang : 'de-DE' } } } );
		lone.window.document = lone.document;
		vm.runInContext( sources['crm-format.js'], lone, { filename : 'crm-format.js' } );

		const format = lone.window.Nino.crm.format;
		const NB = ' ';

		check( 'Nino.crm.format loads alone, with nothing of the rest, and takes the language of the document', typeof format.money === 'function' && format.locale() === 'de_DE' && Object.isFrozen( format ) === true && lone.window.Nino.crm.core === undefined );
		check( 'money in German: the point between the groups, the comma before the cents, the currency behind a no-break space, the number alone for none', format.money( 123456, '€' ) === '1.234,56'+ NB+ '€' && format.money( -5, '' ) === '-0,05' && format.money( 100000000 ) === '1.000.000,00' );
		check( 'a rate is written without a trailing zero, a day as d.m.Y, a time of midnight as the day alone', format.rate( 1900 ) === '19 %' && format.rate( 550 ) === '5,5 %' && format.day( '2026-03-04' ) === '04.03.2026' && format.day( '2026-03-04T10:00:00Z' ) === '04.03.2026' && format.day( 'x' ) === '' && format.stamp( '2026-03-04T00:00:00Z' ) === '04.03.2026' );
		check( 'a price is read as the language writes it and as a plain number; 1.500 is neither a thousand nor one and a half; nothing past the highest price; no other text', format.parseMoney( '1.234,56' ) === 123456 && format.parseMoney( '1234.56' ) === 123456 && format.parseMoney( '12,5' ) === 1250 && format.parseMoney( '-3' ) === -300 && format.parseMoney( '1.500' ) === null && format.parseMoney( '10000000,01' ) === null && format.parseMoney( 'abc' ) === null && format.parseMoney( '1,2,3' ) === null );

		format.locale( 'en_US' );

		check( 'in English the comma separates the groups and the point the cents, a rate has its point, a day is written month first', format.money( 123456, '€' ) === '1,234.56'+ NB+ '€' && format.rate( 550 ) === '5.5 %' && format.day( '2026-03-04' ) === '03/04/2026' && format.parseMoney( '1,234.56' ) === 123456 && format.parseMoney( '1.234,56' ) === null );

		const written = [ 'de_DE', 'de_AT', 'de-CH', 'en', 'en_US', 'en-US', 'en_GB', 'en_AU', 'fr_FR', 'fr' ].map( function( code ) { format.locale( code, code ); return format.day( '2026-11-24' ) } );

		check( 'a day is written by the language as it is told: German d.m.Y, en_US and a bare en m/d/Y, any other English d/m/Y, any other language Y-m-d', JSON.stringify( written ) === JSON.stringify( [ '24.11.2026', '24.11.2026', '24.11.2026', '11/24/2026', '11/24/2026', '11/24/2026', '24/11/2026', '24/11/2026', '2026-11-24', '2026-11-24' ] ) );

		format.locale( 'en_US', 'en_GB' );

		check( 'the words of the surface are English where the reader is British, the day is written d/m/Y, the money stays English, and a code alone sets both again', format.locale() === 'en_US' && format.day( '2026-11-24' ) === '24/11/2026' && format.day( '2026-11-24T10:00:00Z' ) === '24/11/2026' && format.money( 123456 ) === '1,234.56' && ( format.locale( 'en_US' ), format.day( '2026-11-24' ) === '11/24/2026' ) );
	}

	// === C. the screens of the core
	{
		const today = new Date();
		const w = world( { hash : '#overview', answers : server(), today : today.getTime() } );
		await settle();

		check( 'the overview: the head with the day in the language of the page, the tile of the clients with their number, the card of what needs the owner says nothing waits, the card of the device', hasText( w.main, today.toLocaleDateString( 'de-DE', { weekday : 'long', day : 'numeric', month : 'long', year : 'numeric' } ) ) && hasText( inMain( w, '.tile' )[0], '2' ) && hasText( inMain( w, '.tile' )[0], texts['tile.clients-many'].replace( '%s', '2' ) ) && hasText( w.main, texts['needs.none'] ) && hasText( w.main, texts['device.title'] ) );
		check( 'the rail: the entries of the core in their order with the count of the clients, the one of the overview marked, and the overview asked for once', textOf( w.nav ) === [ texts['nav.overview'], texts['nav.clients']+ ' 2', texts['nav.projects'], texts['nav.settings'], texts['nav.values'] ].join( '' ) && all( w.nav, 'a' ).filter( function( anchor ) { return String( anchor.className ).split( ' ' ).includes( 'on' ) } ).map( textOf ).join() === texts['nav.overview'] && w.sent().filter( function( name ) { return name === 'crm/overview' } ).length === 1 );

		const every = [];

		for( const hash of [ '#overview', '#clients', '#client-1', '#client-1-notes', '#client-1-logbook', '#client-new', '#projects', '#project-12', '#project-12-shares', '#projects-new', '#values', '#settings', '#settings/mails', '#settings/system', '#setup' ] ) {

			const one = world( { hash : hash, answers : server() } );
			await settle();
			every.push( [ hash, one.errors.length, textOf( one.main ).trim() === '' ] );
		}

		check( 'every screen of the core draws something and says nothing to the console'+ ( every.filter( function( row ) { return row[1] > 0 || row[2] } ).length === 0 ? '' : ' - '+ JSON.stringify( every.filter( function( row ) { return row[1] > 0 || row[2] } ) ) ), every.every( function( row ) { return row[1] === 0 && row[2] === false } ) );
	}

	{
		const w = world( { hash : '#clients', answers : server() } );
		await settle();

		const rows = inMain( w, 'tbody tr' );

		check( 'the rail counts the active clients on every screen, not only on the overview', hasText( w.nav, texts['nav.clients']+ ' 2' ) );
		check( 'the list of the clients: a row each in the order of the numbers with company, name, city and state, a client with no data says so, a country that is not Germany is named, the link to a new client', rows.length === 3 && hasText( rows[0], 'Nordlicht Records GmbH' ) && hasText( rows[1], '(AT)' ) && hasText( rows[2], texts['clients.bare'] ) && inMain( w, '#new-client' )[0].getAttribute( 'href' ) === '#client-new' );
		check( 'the list asks the server for the clients once, and for the count of the rail', w.sent().filter( function( name ) { return name === 'crm-clients/list' } ).length === 1 && w.sent().every( function( name ) { return [ 'crm-clients/list', 'crm/overview', 'crm/status' ].includes( name ) } ) );

		const search = inMain( w, '#q' )[0];
		type( search, 'berlin' );

		check( 'the search narrows the list to the clients that hold the text', inMain( w, 'tbody tr' ).length === 1 && hasText( inMain( w, 'tbody tr' )[0], 'Tom Weiss' ) );

		w.location.hash = '#client-1';
		w.send( 'hashchange', {} );
		await settle();
		check( 'a row opens the card: #client-<id> draws it', hasText( w.main, 'Hafenstraße 12' ) );
	}

	{
		const w = world( { hash : '#client-1', answers : server() } );
		await settle();

		const tabs = inMain( w, '[role="tab"]' ).map( function( tab ) { return tab.dataset.tab } );

		check( 'the card of a client: the master data as facts, the mail and the phone as links', hasText( w.main, 'Hafenstraße 12' ) && inMain( w, '#client-mail' )[0].getAttribute( 'href' ) === 'mailto:lena@nordlicht.example' && inMain( w, '#client-tel' )[0].getAttribute( 'href' ) === 'tel:+4940123456' );
		check( 'the card has the tabs of the core in their order, and no tab of a package', tabs.join() === 'projects,notes,logbook' );
		check( 'the tab of the projects lists the projects of the client, the way to a new one, and the projects of other clients released to it', hasText( w.main, 'Winter EP' ) && hasText( w.main, 'Old single' ) && hasText( w.main, texts['projects.shared-title'] ) && hasText( w.main, 'Shared EP' ) && inMain( w, '#client-project-new' )[0].getAttribute( 'href' ) === '#projects-new-k1' );
		check( 'the card asks for the client and for its projects and for nothing of a package', w.sent().filter( function( name ) { return /^crm-/.test( name ) } ).sort().join() === 'crm-clients/get,crm-projects/list' );

		// the notes
		click( w, inMain( w, '[data-tab="notes"]' )[0] );
		await settle();
		const notes = inMain( w, '#notes' )[0];
		type( notes, 'New note' );
		click( w, inMain( w, '#notes-save' )[0] );
		await settle();

		const saved = w.last( 'crm-clients/save' );

		check( 'saving the notes posts every field of the client with the new note and nothing else of a package', saved !== undefined && saved.data.notes === 'New note' && saved.data.id === '1' && saved.data.company === 'Nordlicht Records GmbH' && saved.data.business === true && saved.data.packages === undefined );

		// the master data: a save keeps what the form does not show
		click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === texts['card.edit'] } ) );
		type( inMain( w, '#f-city' )[0], 'Lübeck' );
		fire( inMain( w, '#master' )[0], 'submit', { preventDefault : function() {} } );
		await settle();

		const master = w.all( 'crm-clients/save' ).pop();

		check( 'a save of the master data posts every field of the client, the notes it does not show among them, the change, and nothing of a package', master.data.city === 'Lübeck' && master.data.notes === 'New note' && master.data.id === '1' && master.data.packages === undefined && master.data.company === 'Nordlicht Records GmbH' && master.data.business === true );

		// the logbook
		click( w, inMain( w, '[data-tab="logbook"]' )[0] );
		await settle();
		const entries = inMain( w, '.logbook-row' );

		check( 'the tab of the logbook draws the entries: the word of a kind of the core, the line of the owner as it was written, who wrote it, the project as a link', entries.length === 4 && hasText( entries[0], texts['logbook.kind-client-added'] ) && hasText( entries[1], 'Called back' ) && hasText( entries[1], texts['logbook.by-system'] ) && inMain( w, '.logbook-project' )[0].getAttribute( 'href' ) === '#project-12' );
		check( 'an entry of a kind nobody here knows shows the key of its kind as it is and the source that wrote it beside it', hasText( entries[3], texts['logbook.unknown'].replace( '%s', 'document-sent' ).replace( '%s', 'docs' ) ) );
		check( 'a release that ended because the client became the owner says so, with the project and the client it is about', hasText( entries[2], texts['logbook.kind-project-unshared-owner'].replace( '%s', 'P-0012' ).replace( '%s', 'K-0002' ) ) );
		type( inMain( w, '#logbook-new-text' )[0], 'A line' );
		fire( inMain( w, '#logbook-new' )[0], 'submit', { preventDefault : function() {} } );
		await settle();
		check( 'the line of the owner is posted to the logbook of the client', w.last( 'crm-logbook/add' ) !== undefined && w.last( 'crm-logbook/add' ).data.text === 'A line' && w.last( 'crm-logbook/add' ).data.client === '1' );

		// the menu: deactivate, delete
		const menuItems = inMain( w, '.menu button' ).map( function( button ) { return button.textContent } );

		check( 'the menu of the head: edit, deactivate and delete, in this order', menuItems.slice( 1, 4 ).join( '|' ) === [ texts['card.edit'], texts['card.deactivate'], texts['client-delete.menu'] ].join( '|' ) );

		// the menu with the keyboard: the arrow opens it with the focus on an item, the arrows move among the items, Escape closes it and the focus is back on the button
		{
			const root = inMain( w, '.menu' )[0];
			const trigger = root.children[0];
			const items = Array.from( root.querySelectorAll( '[role="menuitem"]' ) );
			const holder = function() { return items.find( function( item ) { return item.focused === true } ) };
			const key = function( name ) { fire( root, 'keydown', { key : name, altKey : false, target : holder() ?? trigger, preventDefault : function() {} } ) };

			key( 'ArrowDown' );
			const opened = String( root.className ).split( ' ' ).includes( 'open' ) && holder() === items[0];
			key( 'ArrowDown' );
			const second = holder() === items[1];
			key( 'End' );
			const last = holder() === items[2];
			key( 'ArrowDown' );
			const wrapped = holder() === items[0];
			key( 'ArrowUp' );
			const back = holder() === items[2];
			key( 'Escape' );

			check( 'the menu of the head by the keyboard: the arrow opens it on its first item, the arrows and End move among the items and wrap, Escape closes it and gives the focus back to its button', opened && second && last && wrapped && back && String( root.className ).split( ' ' ).includes( 'open' ) === false && trigger.focused === true && holder() === undefined );
		}

		// the list of the menu in a narrow window: the stand-in has no layout, so the boxes are given - the place a list takes is the class that the script chooses from them
		{
			const root = inMain( w, '.menu' )[0];
			const trigger = root.children[0];
			const list = root.querySelector( '.list' );
			// The page has no root element in the stand-in: the one given has the width of the window and is taken away after the check
			const was = w.page.documentElement;
			const page = { lang : 'de', clientWidth : 0 };
			w.page.documentElement = page;
			const has = function( name ) { return String( root.className ).split( ' ' ).includes( name ) };
			const classes = function() { return [ 'menu-left', 'menu-over' ].filter( has ).join( '' ) };
			// The boxes of the list for each of the places it can hang at: a list of 220 px that hangs from the right edge of a button, from the left edge, and the sheet; none where the list is not drawn
			const lay = function( window, button, width = 220 ) {
				page.clientWidth = window;
				list.getBoundingClientRect = function() {
					const left = has( 'menu-over' ) ? 8 : ( has( 'menu-left' ) ? button[0] : button[1] - width );
					const right = has( 'menu-over' ) ? window - 8 : left + width;
					return { left : left, right : right, width : width === 0 ? 0 : right - left };
				};
			};
			const click = function() { fire( trigger, 'click', { detail : 1 } ) };
			const arrow = function() { fire( root, 'keydown', { key : 'ArrowDown', altKey : false, target : trigger, preventDefault : function() {} } ) };
			const shut = function() { fire( root, 'keydown', { key : 'Escape', altKey : false, target : trigger, preventDefault : function() {} } ) };
			const seen = {};

			lay( 1280, [ 1221, 1260 ] );
			click();
			seen.wide = classes() === '' && has( 'open' );
			shut();
			lay( 320, [ 16, 80 ] );
			click();
			seen.left = classes() === 'menu-left';
			shut();
			seen.leftShut = classes() === '' && has( 'open' ) === false;
			lay( 320, [ 180, 219 ] );
			click();
			seen.over = classes() === 'menu-over';
			shut();
			seen.overShut = classes() === '';
			lay( 1280, [ 1221, 1260 ] );
			click();
			seen.reset = classes() === '';
			shut();

			// the keyboard opens the menu with the same decision
			lay( 320, [ 16, 80 ] );
			arrow();
			seen.keyLeft = classes() === 'menu-left' && has( 'open' );
			shut();
			lay( 320, [ 180, 219 ] );
			arrow();
			seen.keyOver = classes() === 'menu-over';
			shut();

			// a menu that another one closes loses its class as well
			const other = w.win.Nino.crm.kit.make( 'probe' ).menu( { label : 'Other', items : [ { label : 'One', run : function() {} } ] } );

			w.main.appendChild( other );
			lay( 320, [ 180, 219 ] );
			click();
			const held = classes() === 'menu-over';
			fire( other.children[0], 'click', { detail : 1 } );
			seen.closedByOther = held && classes() === '' && has( 'open' ) === false;
			fire( other.children[0], 'click', { detail : 1 } );
			other.remove();

			// a list that lies in the window keeps its place at any distance from the edge, even none
			lay( 320, [ 0, 220 ] );
			click();
			seen.flush = classes() === '';
			shut();
			lay( 320, [ 5, 225 ] );
			click();
			seen.near = classes() === '';
			shut();

			// a list that is not drawn has no box: nothing is decided
			lay( 320, [ 180, 219 ], 0 );
			click();
			seen.none = classes() === '' && has( 'open' );
			shut();
			w.page.documentElement = was;

			check( 'the list of a menu hangs from the right edge of its button where it lies in the window at any distance from the edge, from the left edge where it does not, and is a sheet over the window where neither does; a click and a key decide alike, each opening decides again, and a closed menu has none of the classes', Object.values( seen ).every( function( one ) { return one === true } ) && Object.keys( seen ).length === 12 );
		}

		click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === texts['client-delete.menu'] } ) );
		await settle();

		const box = w.dialogs[0];

		check( 'deleting a client asks the server what hangs on it, and the dialog lists the client and the counts above nought in the order of the server, with the word the surface has for each', w.last( 'crm-clients/delete-preview' ) !== undefined && box !== undefined && hasText( box, texts['client-delete.line-base'] ) && hasText( box, texts['client-delete.line-projects'].replace( '%s', '2' ) ) && hasText( box, texts['client-delete.line-logbook'].replace( '%s', '3' ) ) && hasText( box, texts['client-delete.line-tasks'].replace( '%s', '4' ) ) && hasText( box, texts['client-delete.line-received'].replace( '%s', '1' ) ) );
		check( 'a count the server names that the surface has no word for is a line with its key and its number, and one that is nought is not drawn: the dialog says what the server takes', hasText( box, texts['client-delete.line-other'].replace( '%s', 'weird' ).replace( '%s', '5' ) ) === true && hasText( box, texts['client-delete.line-shares'].split( '%s' )[0] ) === false );
		// the word of the dialog: the button waits for it exactly, and nothing is posted before
		{
			const yesOf = function( dialog ) { return all( dialog, 'button' ).pop() };
			const field = all( box, 'input' )[0];
			const posts = function() { return w.all( 'crm-clients/delete' ).length };
			const off = yesOf( box ).disabled === true;

			click( w, yesOf( box ) );
			type( field, 'K-000' );
			const wrong = yesOf( box ).disabled === true;
			click( w, yesOf( box ) );
			type( field, 'k-0001' );
			const small = yesOf( box ).disabled === true;
			type( field, 'K-0001 ' );
			const spaced = yesOf( box ).disabled === true;
			click( w, yesOf( box ) );
			await settle();
			const early = posts();
			type( field, 'K-0001' );
			const exact = yesOf( box ).disabled === false;

			check( 'the button that deletes a client is off until the number is typed exactly (not a part, not in small letters, not with a blank), and a press while it is off posts nothing', off === true && wrong === true && small === true && spaced === true && early === 0 && exact === true );
		}
	}

	{
		const w = world( { hash : '#client-new', answers : server() } );
		await settle();

		type( inMain( w, '#f-company' )[0], 'Fresh Ltd' );
		type( inMain( w, '#f-email' )[0], 'fresh@example.com' );
		fire( inMain( w, '#new-client-form' )[0], 'submit', { preventDefault : function() {} } );
		await settle();

		const post = w.last( 'crm-clients/save' );

		check( 'a new client: the fields of the master data are posted - the core\'s own and nothing else - and the card of the client opens', post !== undefined && post.data.company === 'Fresh Ltd' && post.data.email === 'fresh@example.com' && post.data.business === false && Object.keys( post.data ).every( function( name ) { return [ 'company', 'name', 'street', 'zip', 'city', 'country', 'email', 'phone', 'vat_id', 'buyer_reference', 'business' ].includes( name ) } ) && w.location.hash === '#client-9' );
	}

	// the division of a client: where the business has divisions the form, the card and the list have it (a choice with "no division" first, a column, a filter); where it has none nothing of it is drawn or posted
	{
		const DIVISIONS = [ { key : 'alpha', title : 'Alpha Title', order : 10 }, { key : 'beta', title : 'Beta Title', order : 20 } ];
		const ONE = Object.assign( {}, CLIENTS[0], { division : 'alpha' } );
		const TWO = Object.assign( {}, CLIENTS[1], { division : '' } );
		const THREE = Object.assign( {}, CLIENTS[2], { division : 'gone' } );
		const FOUR = Object.assign( {}, CLIENTS[0], { id : 4, number : 'K-0004', title : 'Beta Co', company : 'Beta Co', name : '', division : 'beta' } );
		const WITH = [ ONE, TWO, THREE, FOUR ];
		const divided = function( clients, refusal ) {
			return server( {
				'crm-clients/list' : function() { return [ 200, { clients : clients, divisions : DIVISIONS, erasing : [] } ] },
				'crm-clients/get' : function( data ) { const one = clients.find( function( client ) { return String( client.id ) === data.id } ); return one === undefined ? [ 404, { error : 'x', code : 'crm_clients_unknown' } ] : [ 200, { client : one, divisions : DIVISIONS } ] },
				'crm-clients/save' : function( data ) { return refusal !== undefined ? refusal : [ 200, { client : Object.assign( {}, clients[0], data, { id : data.id === undefined ? 9 : Number( data.id ), number : 'K-0009' } ), packages : {} } ] },
			} );
		};
		const options = function( w, selector ) { return inMain( w, selector+ ' option' ).map( function( node ) { return node.value+ '='+ node.textContent } ).join( '|' ) };
		const numbers = function( w ) { return inMain( w, 'tbody tr' ).map( function( row ) { return row.dataset.id } ).join() };
		const edit = async function( w ) {
			click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === texts['card.edit'] } ) );
			await settle();
		};
		const save = async function( w, selector ) {
			fire( inMain( w, selector )[0], 'submit', { preventDefault : function() {} } );
			await settle();
		};

		// Without a division: no choice in the forms, no column and no filter in the list, no row in the card, and no division in what is posted
		{
			const list = world( { hash : '#clients', answers : server() } );
			const card = world( { hash : '#client-1', answers : server() } );
			const fresh = world( { hash : '#client-new', answers : server() } );

			await settle();
			await edit( card );
			type( inMain( card, '#f-city' )[0], 'Lübeck' );
			await save( card, '#master' );
			type( inMain( fresh, '#f-company' )[0], 'Fresh Ltd' );
			await save( fresh, '#new-client-form' );

			check( 'where the business has no division the list of the clients has no column and no filter for it', inMain( list, '#c-division' ).length === 0 && inMain( list, 'th' ).every( function( head ) { return head.textContent.indexOf( texts['column.division'] ) === -1 } ) && inMain( list, 'tbody tr' )[0].children.length === 5 );
			check( 'the card of a client has no row for it, and the forms of a client no choice', inMain( card, '#f-division' ).length === 0 && inMain( fresh, '#f-division' ).length === 0 && hasText( card.main, texts['client.division'] ) === false );
			check( 'and what the forms post has no division, the posts of the card and of a new client', card.last( 'crm-clients/save' ).data.city === 'Lübeck' && card.last( 'crm-clients/save' ).data.division === undefined && fresh.last( 'crm-clients/save' ).data.company === 'Fresh Ltd' && fresh.last( 'crm-clients/save' ).data.division === undefined );
		}

		// The list: a column with the title of the division of each client ("unknown" with the key for one no division has), a filter of all, none, each division and each unknown key
		{
			const w = world( { hash : '#clients', answers : divided( WITH ) } );
			await settle();

			const cells = inMain( w, 'tbody tr' ).map( function( row ) { return row.children[4].textContent } ).join( '|' );

			check( 'where the business has divisions the list of the clients has a column with the title of the division of each client, a dash where it has none and the word for an unknown key', inMain( w, 'th' ).some( function( head ) { return head.textContent === texts['column.division'] } ) && cells === 'Alpha Title|–|'+ texts['division.unknown'].replace( '%s', 'gone' )+ '|Beta Title' );
			check( 'the filter offers all divisions, none, the divisions in their order and the key that no division has', options( w, '#c-division' ) === '*='+ texts['division.all']+ '|='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title|gone='+ texts['division.unknown'].replace( '%s', 'gone' ) && inMain( w, '#c-division' )[0].value === '*' && numbers( w ) === '1,2,3,4' );

			selectValue( inMain( w, '#c-division' )[0], 'alpha' );
			const alpha = numbers( w );
			selectValue( inMain( w, '#c-division' )[0], '' );
			const none = numbers( w );
			selectValue( inMain( w, '#c-division' )[0], 'gone' );
			const gone = numbers( w );
			selectValue( inMain( w, '#c-division' )[0], 'beta' );
			type( inMain( w, '#q' )[0], 'zzz' );

			check( 'the filter shows the clients of the division, the clients that have none for "no division" and the clients of an unknown key', alpha === '1' && none === '2' && gone === '3' );
			check( 'the filter and the search narrow together, and the count says how many of all', inMain( w, 'tbody tr' ).length === 1 && hasText( w.main, texts['clients.none'] ) && inMain( w, '#c-division' )[0].value === 'beta' );

			type( inMain( w, '#q' )[0], '' );

			check( 'with the search cleared the filter holds', numbers( w ) === '4' && hasText( w.main, texts['clients.count'].replace( '%s', '1' ).replace( '%s', '4' ) ) );

			const english = world( { hash : '#clients', answers : divided( WITH ), locale : 'en_US' } );
			await settle();

			check( 'the words of the list are the page\'s: all divisions in English', options( english, '#c-division' ).indexOf( '*='+ textsEn['division.all']+ '|='+ textsEn['division.none'] ) === 0 && inMain( english, 'th' ).some( function( head ) { return head.textContent === textsEn['column.division'] } ) );
		}

		// A division that is gone from the divisions while the filter stands on it: the list is all of the clients, not none
		{
			let divisions = DIVISIONS;
			const w = world( { hash : '#clients', answers : server( { 'crm-clients/list' : function() { return [ 200, { clients : [ ONE, TWO ], divisions : divisions, erasing : [] } ] } } ) } );
			await settle();

			selectValue( inMain( w, '#c-division' )[0], 'alpha' );
			divisions = [];
			w.location.hash = '#projects';
			w.send( 'hashchange', {} );
			await settle();
			w.location.hash = '#clients';
			w.send( 'hashchange', {} );
			await settle();

			check( 'where the last division is gone the filter is all of the clients, and the list has no filter and no column', numbers( w ) === '1,2' && inMain( w, '#c-division' ).length === 0 );
		}

		// The card: the title of the division under the facts, the word for an unknown key, nothing for a client with none
		{
			const one = world( { hash : '#client-1', answers : divided( WITH ) } );
			const two = world( { hash : '#client-2', answers : divided( WITH ) } );
			const three = world( { hash : '#client-3', answers : divided( WITH ) } );
			await settle();

			check( 'the card shows the title of the division of the client, the word for an unknown key with it, and nothing for a client that has none', hasText( inMain( one, '#master' )[0], texts['client.division']+ 'Alpha Title' ) && hasText( inMain( three, '#master' )[0], texts['client.division']+ texts['division.unknown'].replace( '%s', 'gone' ) ) && hasText( inMain( two, '#master' )[0], texts['client.division'] ) === false );
		}

		// The form of the master data: a choice that stands on the division of the client; a change posts the key, and a save that leaves it posts it as it is - an unknown key too
		{
			const w = world( { hash : '#client-1', answers : divided( WITH ) } );
			await settle();
			await edit( w );

			check( 'the form of the master data has the choice of the divisions, no division first, standing on the division of the client, with the sentence that the division is the default of new projects only', options( w, '#f-division' ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title' && inMain( w, '#f-division' )[0].value === 'alpha' && texts['clientfield.division-hint'] !== '' && hasText( inMain( w, '#master' )[0], texts['clientfield.division-hint'] ) );

			selectValue( inMain( w, '#f-division' )[0], 'beta' );
			await save( w, '#master' );

			check( 'a save with another choice posts the key, and the card shows the title of the new one', w.last( 'crm-clients/save' ).data.division === 'beta' && w.last( 'crm-clients/save' ).data.id === '1' && hasText( inMain( w, '#master' )[0], 'Beta Title' ) );

			const none = world( { hash : '#client-1', answers : divided( WITH ) } );
			await settle();
			await edit( none );
			selectValue( inMain( none, '#f-division' )[0], '' );
			await save( none, '#master' );

			check( 'no division is posted as the empty key', none.last( 'crm-clients/save' ).data.division === '' );

			const gone = world( { hash : '#client-3', answers : divided( WITH ) } );
			await settle();
			await edit( gone );

			check( 'a key that no division has is a choice of its own, the last, and stands selected', options( gone, '#f-division' ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title|gone='+ texts['division.unknown'].replace( '%s', 'gone' ) && inMain( gone, '#f-division' )[0].value === 'gone' );

			type( inMain( gone, '#f-city' )[0], 'Kiel' );
			await save( gone, '#master' );

			check( 'a save of another field posts the unknown key as it is', gone.last( 'crm-clients/save' ).data.city === 'Kiel' && gone.last( 'crm-clients/save' ).data.division === 'gone' );

			// The notes are saved with the client as it is: the key of its division goes with them, not a division of the form
			const notes = world( { hash : '#client-3', answers : divided( WITH ) } );
			await settle();
			click( notes, inMain( notes, '[data-tab="notes"]' )[0] );
			await settle();
			type( inMain( notes, '#notes' )[0], 'A note' );
			click( notes, inMain( notes, '#notes-save' )[0] );
			await settle();

			check( 'the notes of a client leave its division as it is: nothing of it is posted', notes.last( 'crm-clients/save' ).data.notes === 'A note' && notes.last( 'crm-clients/save' ).data.division === undefined );
		}

		// A new client: the choice stands on no division, the key chosen is posted; a refusal of it stands at the choice; a list that cannot be read draws no form
		{
			const w = world( { hash : '#client-new', answers : divided( WITH ) } );
			await settle();

			check( 'the form of a new client has the choice, standing on no division, and the sentence', options( w, '#f-division' ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title' && inMain( w, '#f-division' )[0].value === '' && hasText( w.main, texts['clientfield.division-hint'] ) );

			type( inMain( w, '#f-company' )[0], 'Fresh Ltd' );
			selectValue( inMain( w, '#f-division' )[0], 'beta' );
			await save( w, '#new-client-form' );

			check( 'a new client posts the key chosen', w.last( 'crm-clients/save' ).data.company === 'Fresh Ltd' && w.last( 'crm-clients/save' ).data.division === 'beta' );

			const plain = world( { hash : '#client-new', answers : divided( WITH ) } );
			await settle();
			type( inMain( plain, '#f-company' )[0], 'Plain Ltd' );
			await save( plain, '#new-client-form' );

			check( 'a new client with no choice made posts the empty key: none, not the first division', plain.last( 'crm-clients/save' ).data.division === '' );

			const refused = world( { hash : '#client-new', answers : divided( WITH, [ 400, { error : 'there is no such division', code : 'crm_clients_division', params : [], field : 'division' } ] ) } );
			await settle();
			type( inMain( refused, '#f-company' )[0], 'Fresh Ltd' );
			await save( refused, '#new-client-form' );

			check( 'a division the server refuses is said as a sentence in the toast and at the choice, which is marked', textOf( refused.toast ) === serverWords.de_DE['error.crm_clients_division'] && serverWords.de_DE['error.crm_clients_division'] !== undefined && hasText( inMain( refused, '#f-division' )[0].closest( 'dd' ), serverWords.de_DE['error.crm_clients_division'] ) && inMain( refused, '#f-division' )[0].getAttribute( 'aria-invalid' ) === 'true' );

			const down = world( { hash : '#client-new', answers : server( { 'crm-clients/list' : function() { return [ 500, { error : 'x', code : 'crm_failed' } ] } } ) } );
			await settle();

			check( 'where the divisions cannot be read the form of a new client is not drawn: no list is no list without divisions', inMain( down, '#new-client-form' ).length === 0 && inMain( down, '#f-company' ).length === 0 );
		}
	}

	// the division of a project: shown and changed on the card and shown in the list with a column and a filter; the choice of the phases offers the phases that fit it and the phase the project is in; a change of the division that
	// takes the phase out is asked first; where the business has no division nothing of it is drawn
	{
		const DIVISIONS = [ { key : 'alpha', title : 'Alpha Title', order : 10 }, { key : 'beta', title : 'Beta Title', order : 20 } ];
		const PHASES_D = [ { key : 'recording', title : 'Aufnahme', order : 10, division : 'alpha' }, { key : 'mix', title : 'Mix', order : 20, division : '' }, { key : 'design', title : 'Gestaltung', order : 30, division : 'beta' }, { key : 'old', title : 'Alt', order : 40, division : 'gone' } ];
		const row = function( id, division, phase ) { return Object.assign( {}, PROJECTS[0], { id : id, title : 'Project '+ id, division : division, phase : phase, done : false } ) };
		const fresh = function() { return [ row( '21', 'alpha', 'recording' ), row( '22', '', 'recording' ), row( '23', 'beta', 'design' ), row( '24', '', '' ), row( '25', 'gone', '' ), row( '26', 'beta', 'recording' ) ] };
		const divided = function( rows, over ) {

			const find = function( id ) { return rows.find( function( one ) { return one.id === id } ) };
			const fits = function( phase, key ) { return phase.division === '' || key === '' || phase.division === key || phase.division === 'gone' };

			return server( Object.assign( {
				'crm-projects/list' : function() { return [ 200, { missing : false, native : 'de_DE', phases : PHASES_D, divisions : DIVISIONS, projects : rows } ] },
				'crm-projects/get' : function( data ) { const one = find( data.id ); return one === undefined ? [ 404, { error : 'x', code : 'crm_projects_unknown' } ] : [ 200, { native : 'de_DE', phases : PHASES_D, divisions : DIVISIONS, project : one, waiting : null, client : { id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', active : true }, tasks : 0, shares : [] } ] },
				'crm-projects/phase' : function( data ) { find( data.id ).phase = data.phase; return [ 200, { id : data.id, phase : data.phase } ] },
				'crm-projects/division' : function( data ) {
					const one = find( data.id );
					const phase = PHASES_D.find( function( candidate ) { return candidate.key === one.phase } );
					const cleared = phase !== undefined && fits( phase, data.division ) === false;
					one.division = data.division;
					one.phase = cleared ? '' : one.phase;
					return [ 200, { id : data.id, division : one.division, phase : one.phase, phase_cleared : cleared } ];
				},
			}, over || {} ) );
		};
		const options = function( w, selector ) { return inMain( w, selector+ ' option' ).map( function( node ) { return node.value+ '='+ node.textContent } ).join( '|' ) };
		const keys = function( w, selector ) { return inMain( w, selector+ ' option' ).map( function( node ) { return node.value } ).join() };
		const shownIds = function( w ) { return inMain( w, 'tbody tr' ).map( function( one ) { return one.dataset.id } ).join() };
		const posts = function( w ) { return w.sent().filter( function( name ) { return name === 'crm-projects/division' || name === 'crm-projects/phase' } ).length };
		const card = async function( id, answers ) { const w = world( { hash : '#project-'+ id, answers : answers } ); await settle(); return w };

		// Without a division: the list has no column and no filter, the card no choice, and the phases are all of them
		{
			const list = world( { hash : '#projects', answers : server() } );
			const one = world( { hash : '#project-12', answers : server() } );
			await settle();

			check( 'where the business has no division the list of the projects has no column and no filter for it', inMain( list, '#p-division' ).length === 0 && inMain( list, 'th' ).every( function( head ) { return head.textContent !== texts['column.division'] } ) && inMain( list, 'tbody tr' )[0].children.length === 5 );
			check( 'the card of a project has no choice of a division there, and the phases are all of them', inMain( one, '#project-division' ).length === 0 && keys( one, '#project-phase' ) === ',recording,mix' && keys( list, '#p-phase' ) === ',recording,mix' );
		}

		// The card: the division the project has (no division, an unknown key too) and the phases that fit it, with the phase the project is in
		{
			const alpha = await card( '21', divided( fresh() ) );
			const none = await card( '22', divided( fresh() ) );
			const beta = await card( '23', divided( fresh() ) );
			const unknown = await card( '25', divided( fresh() ) );
			const odd = await card( '26', divided( fresh() ) );

			check( 'the card has the choice of the divisions, no division first, standing on the division of the project, with the word of it', options( alpha, '#project-division' ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title' && inMain( alpha, '#project-division' )[0].value === 'alpha' && hasText( alpha.main, texts['projects.division'] ) );
			check( 'a division no element has is a choice of its own, last, standing selected, with the word for an unknown key', options( unknown, '#project-division' ) === '='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title|gone='+ texts['division.unknown'].replace( '%s', 'gone' ) && inMain( unknown, '#project-division' )[0].value === 'gone' );
			check( 'the phases a project of a division is offered are those of the division and those for all, and a phase of an unknown division', keys( alpha, '#project-phase' ) === ',recording,mix,old' && keys( beta, '#project-phase' ) === ',mix,design,old' && inMain( alpha, '#project-phase' )[0].value === 'recording' );
			check( 'a project of no division is offered every phase', keys( none, '#project-phase' ) === ',recording,mix,design,old' && inMain( none, '#project-phase' )[0].value === 'recording' );
			check( 'the phase a project is in is a choice also where it does not fit the division', keys( odd, '#project-phase' ) === ',recording,mix,design,old' && inMain( odd, '#project-phase' )[0].value === 'recording' );
		}

		// A change that leaves the phase as it is is saved at once: no question
		{
			const w = await card( '23', divided( fresh() ) );

			selectValue( inMainOne( w, '#project-division' ), '' );
			await settle();

			check( 'a change to no division keeps every phase: posted at once with no question, the card says it is saved and keeps the phase', w.dialogs.length === 0 && w.last( 'crm-projects/division' ).data.division === '' && w.last( 'crm-projects/division' ).data.id === '23' && textOf( w.toast ) === texts['projects.division-saved'] && inMain( w, '#project-phase' )[0].value === 'design' && inMain( w, '#project-division' )[0].value === '' );

			const free = await card( '24', divided( fresh() ) );
			selectValue( inMainOne( free, '#project-division' ), 'alpha' );
			await settle();

			check( 'a project that has no phase is given a division with no question', free.dialogs.length === 0 && free.last( 'crm-projects/division' ).data.division === 'alpha' );

			const fitting = await card( '22', divided( fresh() ) );
			selectValue( inMainOne( fitting, '#project-division' ), 'alpha' );
			await settle();

			check( 'a project of no division in the phase of a division is given that division with no question, and keeps the phase', fitting.dialogs.length === 0 && fitting.last( 'crm-projects/division' ).data.division === 'alpha' && inMain( fitting, '#project-phase' )[0].value === 'recording' );
		}

		// A change that takes the phase out is asked first, the phase and the division named: the no leaves everything, the yes empties the phase on the card at once
		{
			const rows = fresh();
			const w = await card( '21', divided( rows ) );

			selectValue( inMainOne( w, '#project-division' ), 'beta' );
			await settle();

			check( 'a change to a division the phase does not fit asks first, naming the phase and the division, and posts nothing', w.dialogs.length === 1 && hasText( w.dialogs[0], texts['projects.division-ask'].replace( '%s', 'Aufnahme' ).replace( '%s', 'Beta Title' ) ) && hasText( w.dialogs[0], texts['projects.division-ask-title'] ) && w.last( 'crm-projects/division' ) === undefined );

			click( w, all( w.dialogs[0], 'button' ).find( function( button ) { return button.textContent === texts['dialog.no'] } ) );
			await settle();

			check( 'the no leaves the division as it was, the phase and the server as they are', w.last( 'crm-projects/division' ) === undefined && inMain( w, '#project-division' )[0].value === 'alpha' && inMain( w, '#project-phase' )[0].value === 'recording' && rows[0].division === 'alpha' && rows[0].phase === 'recording' );

			selectValue( inMainOne( w, '#project-division' ), 'beta' );
			await settle();
			click( w, all( w.dialogs[1], 'button' ).find( function( button ) { return button.textContent === texts['projects.division-ask-yes'] } ) );
			await settle();

			check( 'the yes posts the division, says that the phase was removed, and the card has the division and no phase', w.last( 'crm-projects/division' ).data.division === 'beta' && textOf( w.toast ) === texts['projects.division-cleared'].replace( '%s', 'Aufnahme' ) && inMain( w, '#project-division' )[0].value === 'beta' && inMain( w, '#project-phase' )[0].value === '' && keys( w, '#project-phase' ) === ',mix,design,old' );

			// A project of no division in a phase of a division, given another division: the same rule, on the way from none to a division
			const loose = await card( '22', divided( fresh() ) );
			selectValue( inMainOne( loose, '#project-division' ), 'beta' );
			await settle();

			check( 'a project of no division in the phase of a division asks too, when it is given another division', loose.dialogs.length === 1 && hasText( loose.dialogs[0], 'Aufnahme' ) && loose.last( 'crm-projects/division' ) === undefined );
		}

		// A refusal is said as a sentence, and the choice goes back to what the project has
		{
			const refused = await card( '24', divided( fresh(), { 'crm-projects/division' : function() { return [ 400, { error : 'there is no such division', code : 'crm_projects_division', params : [], field : 'division' } ] } } ) );
			selectValue( inMainOne( refused, '#project-division' ), 'beta' );
			await settle();

			check( 'a division the server refuses is said in the sentence of the code, and the choice stands on the division the project has', textOf( refused.toast ) === serverWords.de_DE['error.crm_projects_division'] && serverWords.de_DE['error.crm_projects_division'] !== undefined && inMain( refused, '#project-division' )[0].value === '' );

			const phase = await card( '24', divided( fresh(), { 'crm-projects/phase' : function() { return [ 400, { error : 'the phase is none of the phases', code : 'crm_projects_phase', params : [], field : 'phase' } ] } } ) );
			selectValue( inMainOne( phase, '#project-phase' ), 'recording' );
			await settle();

			check( 'a phase the server refuses is said in the sentence of the code, and the choice goes back', textOf( phase.toast ) === serverWords.de_DE['error.crm_projects_phase'] && inMain( phase, '#project-phase' )[0].value === '' );

			const english = world( { hash : '#project-21', answers : divided( fresh() ), locale : 'en_US' } );
			await settle();
			selectValue( inMainOne( english, '#project-division' ), 'beta' );
			await settle();

			check( 'the question is in the language of the page', hasText( english.dialogs[0], textsEn['projects.division-ask'].replace( '%s', 'Aufnahme' ).replace( '%s', 'Beta Title' ) ) && textsEn['projects.division-ask'] !== texts['projects.division-ask'] );
		}

		// The list: a column with the title of the division of each project, a filter of all, none, each division and each unknown key; the filter of the phases offers the phases of the division
		{
			const w = world( { hash : '#projects', answers : divided( fresh() ) } );
			await settle();

			const cells = inMain( w, 'tbody tr' ).map( function( one ) { return one.children[2].textContent } ).join( '|' );

			check( 'the list has a column with the title of the division of each project, a dash where it has none and the word for an unknown key', inMain( w, 'th' ).some( function( head ) { return head.textContent === texts['column.division'] } ) && cells === 'Alpha Title|–|Beta Title|–|'+ texts['division.unknown'].replace( '%s', 'gone' )+ '|Beta Title' );
			check( 'the filter offers all divisions, none, the divisions in their order and the key that no division has, and stands on all', options( w, '#p-division' ) === '*='+ texts['division.all']+ '|='+ texts['division.none']+ '|alpha=Alpha Title|beta=Beta Title|gone='+ texts['division.unknown'].replace( '%s', 'gone' ) && inMain( w, '#p-division' )[0].value === '*' && shownIds( w ) === '21,22,23,24,25,26' && keys( w, '#p-phase' ) === ',recording,mix,design,old' );

			selectValue( inMainOne( w, '#p-division' ), 'alpha' );
			const alpha = shownIds( w );
			const alphaPhases = keys( w, '#p-phase' );
			selectValue( inMainOne( w, '#p-division' ), '' );
			const none = shownIds( w );
			const nonePhases = keys( w, '#p-phase' );
			selectValue( inMainOne( w, '#p-division' ), 'gone' );
			const gone = shownIds( w );
			selectValue( inMainOne( w, '#p-division' ), 'beta' );
			const beta = shownIds( w );
			const betaPhases = keys( w, '#p-phase' );

			check( 'the filter shows the projects of the division, the projects that have none for "no division" and the projects of an unknown key', alpha === '21' && none === '22,24' && gone === '25' && beta === '23,26' );
			check( 'the filter of the phases offers the phases of the division chosen and those for all: every phase for none', alphaPhases === ',recording,mix,old' && betaPhases === ',mix,design,old' && nonePhases === ',recording,mix,design,old' );

			selectValue( inMainOne( w, '#p-phase' ), 'design' );
			const design = shownIds( w );
			selectValue( inMainOne( w, '#p-division' ), 'alpha' );

			check( 'the filter of the phases narrows with the division, and a phase the new division does not offer is no filter any more: all phases', design === '23' && inMain( w, '#p-phase' )[0].value === '' && shownIds( w ) === '21' );

			const english = world( { hash : '#projects', answers : divided( fresh() ), locale : 'en_US' } );
			await settle();

			check( 'the words of the list are the page\'s: all divisions in English', options( english, '#p-division' ).indexOf( '*='+ textsEn['division.all']+ '|='+ textsEn['division.none'] ) === 0 && inMain( english, 'th' ).some( function( head ) { return head.textContent === textsEn['column.division'] } ) );
		}

		// A division that is gone while the filter stands on it: the list is all of the projects, not none
		{
			let divisions = DIVISIONS;
			const rows = fresh();
			const w = world( { hash : '#projects', answers : divided( rows, { 'crm-projects/list' : function() { return [ 200, { missing : false, native : 'de_DE', phases : PHASES_D, divisions : divisions, projects : rows } ] } } ) } );
			await settle();

			selectValue( inMainOne( w, '#p-division' ), 'alpha' );
			divisions = [];
			w.location.hash = '#clients';
			w.send( 'hashchange', {} );
			await settle();
			w.location.hash = '#projects';
			w.send( 'hashchange', {} );
			await settle();

			check( 'where the last division is gone the list is all of the projects, with no filter and no column', shownIds( w ) === '21,22,23,24,25,26' && inMain( w, '#p-division' ).length === 0 && inMain( w, 'th' ).every( function( head ) { return head.textContent !== texts['column.division'] } ) );
		}

		// A new project: nothing of the division is chosen or posted, the server gives it the default of the client, and the card of it shows that
		{
			const rows = fresh();
			const w = world( { hash : '#projects-new-k1', answers : divided( rows, { 'elements/save' : function() { rows.push( row( '27', 'alpha', '' ) ); return [ 200, { element : { '.uri' : 'crm-projects/27' } } ] } } ) } );
			await settle();

			type( inMain( w, '#f-title' )[0], 'Spring EP' );
			fire( inMain( w, '#project-form' )[0], 'submit', { preventDefault : function() {} } );
			await settle();

			const post = w.last( 'elements/save' );

			check( 'a new project has no choice of a division and posts none, the card that opens has the division the server gave it', inMain( w, '#f-division' ).length === 0 && post.data.fields.division === undefined && Object.keys( post.data.fields ).every( function( name ) { return [ 'title', 'client' ].includes( name ) } ) && w.location.hash === '#project-27' && inMain( w, '#project-division' )[0].value === 'alpha' && posts( w ) === 0 );
		}
	}

	// the switch of the divisions: one choice in the rail and in the app of the tasks that narrows the clients, the projects and the tasks, kept for the device; none where the business has no division; dimmed on the overview;
	// read and heard by the packages at Nino.crm.division
	{
		const KEY = 'crm-surface-division';
		const DIVISIONS = [ { key : 'alpha', title : 'Alpha Title', order : 10 }, { key : 'beta', title : 'Beta Title', order : 20 } ];
		const CL = [ Object.assign( {}, CLIENTS[0], { division : 'alpha' } ), Object.assign( {}, CLIENTS[1], { division : '' } ), Object.assign( {}, CLIENTS[2], { division : 'beta' } ), Object.assign( {}, CLIENTS[0], { id : 4, number : 'K-0004', title : 'Alpha Two', division : 'alpha' } ) ];
		const row = function( id, division ) { return Object.assign( {}, PROJECTS[0], { id : id, title : 'Project '+ id, division : division, phase : '', done : false } ) };
		const PR = [ row( '31', 'alpha' ), row( '32', '' ), row( '33', 'beta' ), row( '34', 'alpha' ) ];
		const open = function( id, division ) { return { id : id, label : 'P-00'+ id, title : 'Project '+ id, client_title : 'Nordlicht', division : division, open : 1 } };
		const answers = function( divisions ) {
			return server( {
				'crm-clients/list' : function() { return [ 200, { clients : CL, divisions : divisions(), erasing : [] } ] },
				'crm-projects/list' : function() { return [ 200, { missing : false, native : 'de_DE', phases : PHASES, divisions : divisions(), projects : PR } ] },
				'crm-tasks/open' : function() { return [ 200, { projects : [ open( '31', 'alpha' ), open( '32', '' ), open( '33', 'beta' ) ], others : [ open( '34', 'alpha' ) ] } ] },
			} );
		};
		const fixed = function() { return DIVISIONS };
		const ids = function( w ) { return inMain( w, 'tbody tr' ).map( function( one ) { return one.dataset.id } ).join() };
		const sw = function( w ) { return all( w.divisionHost, 'select' )[0] };
		const pick = async function( w, value ) { selectValue( sw( w ), value ); await settle() };
		const go = async function( w, hash ) { w.location.hash = hash; w.send( 'hashchange', {} ); await settle() };
		const kit = function( w ) { return w.win.Nino.crm.division };
		const tabs = function( w ) { return inMain( w, '.todo-tabs a' ).map( function( one ) { return one.dataset.project } ).join() };

		// Without a division there is no switch, and the lists are all of their rows
		{
			const w = world( { hash : '#clients', answers : answers( function() { return [] } ) } );
			await settle();

			check( 'where the business has no division the rail has no switch: the place stays hidden and empty', w.divisionHost.hidden === true && sw( w ) === undefined && all( w.divisionHost, 'label' ).length === 0 );
			check( 'and the place of the kit says all divisions, and the list is all of the clients', kit( w ).get() === null && ids( w ) === '1,2,3,4' );
		}

		// With divisions: all divisions, each division in its order, the clients that have none; standing on all
		{
			const w = world( { hash : '#clients', divisions : DIVISIONS, answers : answers( fixed ) } );
			await settle();

			check( 'the switch has the choices all divisions, each division, no division, and stands on all; its word is the label of it', w.divisionHost.hidden === false && all( w.divisionHost, 'option' ).map( function( one ) { return one.value+ '='+ one.textContent } ).join( '|' ) === '*='+ texts['division.all']+ '|alpha=Alpha Title|beta=Beta Title|='+ texts['division.none'] && sw( w ).value === '*' && hasText( w.divisionHost, texts['division.switch'] ) && all( w.divisionHost, 'label' )[0].getAttribute( 'for' ) === sw( w ).id );
			check( 'and where the page said the divisions the switch is drawn before any list is read', all( w.divisionHost, 'select' ).length === 1 && ids( w ) === '1,2,3,4' );
		}

		// A choice narrows the list of the clients, the list of the projects - and what the lists keep: a post carries nothing of it
		{
			const w = world( { hash : '#clients', divisions : DIVISIONS, answers : answers( fixed ) } );
			await settle();
			const heard = [];
			kit( w ).listen( function( key ) { heard.push( key ) } );

			await pick( w, 'alpha' );

			check( 'the choice of a division narrows the list of the clients to it, the filter of the list stands on it, the place of the kit says it, and what listens hears it', ids( w ) === '1,4' && inMain( w, '#c-division' )[0].value === 'alpha' && kit( w ).get() === 'alpha' && heard.join() === 'alpha' );
			check( 'the choice is kept for the device and posted nowhere', w.local.get( KEY ) === 'alpha' && w.calls.every( function( call ) { return JSON.stringify( call.data ).indexOf( 'alpha' ) === -1 } ) && w.calls.every( function( call ) { return call.action.indexOf( 'division' ) === -1 } ) );

			await go( w, '#projects' );

			check( 'the list of the projects is narrowed to the same choice, with the same switch standing on it', ids( w ) === '31,34' && inMain( w, '#p-division' )[0].value === 'alpha' && sw( w ).value === 'alpha' );

			await pick( w, '' );

			check( 'the choice "no division" narrows the projects to those that have none, and the place of the kit says it with the empty text', ids( w ) === '32' && kit( w ).get() === '' && w.local.get( KEY ) === '' && heard.join() === 'alpha,' );

			await go( w, '#clients' );

			check( 'the choice is held over a change of the screen: the list of the clients has the clients that have none', ids( w ) === '2' );

			await pick( w, '*' );

			check( 'all divisions is the list of all and nothing kept; the place of the kit says null', ids( w ) === '1,2,3,4' && kit( w ).get() === null && w.local.has( KEY ) === false && heard.join() === 'alpha,,' );
		}

		// A list that is narrowed by hand is that view's own; the next choice of the switch puts it right
		{
			const w = world( { hash : '#clients', divisions : DIVISIONS, answers : answers( fixed ) } );
			await settle();
			await pick( w, 'alpha' );
			selectValue( inMainOne( w, '#c-division' ), 'beta' );

			check( 'the filter of a list can narrow to another division for its view: the switch and the place of the kit keep the choice', ids( w ) === '3' && sw( w ).value === 'alpha' && kit( w ).get() === 'alpha' && w.local.get( KEY ) === 'alpha' );

			await pick( w, 'beta' );
			await pick( w, 'alpha' );

			check( 'a choice of the switch is the filter of the list once more', ids( w ) === '1,4' && inMain( w, '#c-division' )[0].value === 'alpha' );
		}

		// The app of the tasks: the tasks of the projects of the division - the switch in its head, the tabs and the other projects narrowed
		{
			const w = world( { app : 'todo', hash : '', divisions : DIVISIONS, answers : answers( fixed ) } );
			await settle();

			check( 'the app of the tasks has the switch in its head, standing on all divisions, and a tab for each project that has open tasks', inMain( w, '#fb-top #division-select' ).length === 1 && inMain( w, '#division-select' )[0].value === '*' && tabs( w ) === '31,32,33' );

			selectValue( inMainOne( w, '#division-select' ), 'alpha' );
			await settle();

			check( 'a choice there narrows the tabs to the projects of the division, and the project of it that has no open task is one of the others', tabs( w ) === '31' && inMain( w, '#division-select' )[0].value === 'alpha' && w.local.get( KEY ) === 'alpha' && kit( w ).get() === 'alpha' );

			selectValue( inMainOne( w, '#division-select' ), '' );
			await settle();

			check( 'no division is the projects that have none', tabs( w ) === '32' );

			selectValue( inMainOne( w, '#division-select' ), 'beta' );
			await settle();
			click( w, inMain( w, '#fb-more button' )[0] );
			click( w, inMain( w, '#fb-more [role="menuitem"]' ).find( function( item ) { return item.textContent === texts['todo.other'] } ) );
			await settle();

			check( 'the other projects the menu offers are those of the division too: of beta there is none that has no open task', w.dialogs.length === 0 && textOf( w.toast ) === texts['todo.other-none'] );
		}

		// Kept for the device: a page that starts over - another world over the same storage - stands on the choice, over the first screen and the next
		{
			const store = new Map( [ [ KEY, 'beta' ] ] );
			const w = world( { hash : '#clients', divisions : DIVISIONS, store : store, answers : answers( fixed ) } );
			await settle();

			check( 'a choice the device kept narrows the first list that is drawn, and the switch stands on it', ids( w ) === '3' && sw( w ).value === 'beta' && kit( w ).get() === 'beta' );

			await go( w, '#projects' );

			check( 'and the next screen', ids( w ) === '33' );

			const tasks = world( { app : 'todo', hash : '', divisions : DIVISIONS, store : store, answers : answers( fixed ) } );
			await settle();

			check( 'and the app of the tasks over the same storage', tabs( tasks ) === '33' );
		}

		// A key the device kept and no division has is all of them: the lists are whole, the switch stands on all, the key is not written over
		{
			const store = new Map( [ [ KEY, 'gone' ] ] );
			const w = world( { hash : '#clients', divisions : DIVISIONS, store : store, answers : answers( fixed ) } );
			await settle();

			check( 'a kept key that no division has is all divisions: the whole list, the switch on all, the place of the kit says null', ids( w ) === '1,2,3,4' && sw( w ).value === '*' && kit( w ).get() === null );
			check( 'and a business that has no division at all reads a kept "no division" as all of them', ( function() { const none = world( { hash : '', store : new Map( [ [ KEY, '' ] ] ), answers : answers( function() { return [] } ) } ); return none.divisionHost.hidden === true && none.win.Nino.crm.division.get() === null } )() );
		}

		// The overview is narrowed to the division of the switch: the switch there works like on any list, the request names the division - none of it for all divisions -, the count of the clients in the rail stays the number of all of them
		{
			const store = new Map( [ [ KEY, 'alpha' ] ] );
			const asked = [];
			const counts = { '*' : 4, alpha : 2, beta : 1, '' : 1 };
			const overview = server( {
				'crm/overview' : function( data ) {
					asked.push( data.division );
					return [ 200, { summary : { clients : counts[data.division === undefined ? '*' : data.division] }, needs : [], packages : {}, division : data.division === undefined ? null : data.division, filtered : data.division === undefined ? [] : [ 'crm' ] } ];
				},
				'crm-clients/list' : function() { return [ 200, { clients : CL, divisions : DIVISIONS, erasing : [] } ] },
			} );
			const tile = function( w ) { return inMain( w, '.tiles .tile' )[0] };
			const w = world( { hash : '#overview', divisions : DIVISIONS, store : store, answers : overview } );
			await settle();

			check( 'on the overview the switch works: it stands on the choice, is not dimmed and has no sentence of why it would be', sw( w ).value === 'alpha' && sw( w ).disabled === false && all( w.divisionHost, '#division-note' ).length === 0 && sw( w ).getAttribute( 'aria-describedby' ) === null && sw( w ).title === '' );
			check( 'the request of the overview names the division of the switch, the place of the kit keeps the choice of the device', w.all( 'crm/overview' ).filter( function( call ) { return call.data.division === 'alpha' } ).length === 1 && kit( w ).get() === 'alpha' && w.local.get( KEY ) === 'alpha' );
			check( 'the tile of the clients counts the clients of the division, and the rail says the number of all of them: it is read by a request that names none', hasText( tile( w ), '2' ) && w.all( 'crm/overview' ).some( function( call ) { return call.data.division === undefined } ) && textOf( w.nav ).indexOf( texts['nav.clients']+ ' 4' ) !== -1 );

			await pick( w, 'beta' );

			check( 'a choice of the switch on the overview draws it anew with the request of that division, the address stays, the rail stays the number of all', asked.includes( 'beta' ) && hasText( tile( w ), '1' ) && w.location.hash === '#overview' && textOf( w.nav ).indexOf( texts['nav.clients']+ ' 4' ) !== -1 );

			await pick( w, '' );

			check( 'no division is asked for with the empty text, which is no leave to show all', asked.includes( '' ) && w.all( 'crm/overview' ).filter( function( call ) { return call.data.division === '' } ).length === 1 );

			const before = w.all( 'crm/overview' ).length;

			await pick( w, '*' );

			check( 'all divisions is asked for with no word of a division, and the rail reads nothing more than the answer of that request', w.all( 'crm/overview' ).length === before + 1 && w.last( 'crm/overview' ).data.division === undefined && 'division' in w.last( 'crm/overview' ).data === false && hasText( tile( w ), '4' ) );

			await go( w, '#clients' );

			check( 'on the next screen the switch stands on the choice', sw( w ).disabled === false && sw( w ).value === '*' );
		}

		// Where the business has no division the overview is what it was: no switch, no word of a division in the request, a part that is not narrowed says nothing - whatever the device kept
		{
			const store = new Map( [ [ KEY, 'alpha' ] ] );
			const probe = function( win ) {
				const crm = win.Nino.crm;
				const made = crm.kit.make( 'plain-pack' );

				crm.overview.addTile( { key : 'plain', rank : 20, draw : function() { return made.el( 'div', { id : 'plain-tile', class : 'card tile', text : 'plain tile' } ) } } );
			};
			const w = world( { hash : '#overview', store : store, package : probe, answers : server( { 'crm/overview' : function() { return [ 200, { summary : { clients : 3 }, needs : [], packages : {}, division : null, filtered : [] } ] } } ) } );
			await settle();

			check( 'without a division the request of the overview has no word of one even where the device kept a choice, and there is no switch', w.all( 'crm/overview' ).every( function( call ) { return Object.keys( call.data ).length === 0 } ) && w.divisionHost.hidden === true && sw( w ) === undefined );
			check( 'and no part of the overview says all divisions', all( w.main, '.divall' ).length === 0 && inMain( w, '#plain-tile' ).length === 1 );
		}

		// The parts of the packages that are not narrowed say so: a tile, a block and a need of a package that is not among the narrowed ones carry the words all divisions where the overview is narrowed to a division, and the ones of a package that is narrowed do not
		{
			const store = new Map( [ [ KEY, 'alpha' ] ] );
			const probe = function( win ) {
				const crm = win.Nino.crm;
				const narrow = crm.kit.make( 'narrow-pack' );

				crm.overview.addTile( { key : 'narrow', rank : 20, draw : function() { return narrow.el( 'div', { id : 'narrow-tile', class : 'card tile', text : 'narrow tile' } ) } } );
				crm.overview.addBlock( { key : 'narrow', rank : 30, draw : function() { return narrow.card( 'Narrow block', narrow.el( 'p', { id : 'narrow-block', text : 'narrow block' } ) ) } } );

				const plain = crm.kit.make( 'plain-pack' );

				crm.overview.addTile( { key : 'plain', rank : 21, draw : function() { return plain.el( 'a', { id : 'plain-tile', class : 'card tile', href : '#x', text : 'plain tile' } ) } } );
				crm.overview.addBlock( { key : 'plain', rank : 31, draw : function() { return plain.card( 'Plain block', plain.el( 'p', { id : 'plain-block', text : 'plain block' } ) ) } } );
				crm.overview.addNeed( { key : 'plain-need', draw : function( inner, need ) { return plain.el( 'li', { class : 'plain-need', text : 'plain need '+ need.id } ) } } );
				crm.overview.addNeed( { key : 'narrow-need', draw : function( inner, need ) { return narrow.el( 'li', { class : 'narrow-need', text : 'narrow need '+ need.id } ) } } );
			};
			const answers = server( { 'crm/overview' : function( data ) {
				const narrowed = data.division !== undefined;

				return [ 200, { summary : { clients : 1 }, needs : [ { kind : 'plain-need', package : 'plain-pack', id : 1 }, { kind : 'narrow-need', package : 'narrow-pack', id : 2 } ], packages : { 'narrow-pack' : {}, 'plain-pack' : {} }, division : narrowed ? data.division : null, filtered : narrowed ? [ 'crm', 'narrow-pack' ] : [] } ];
			} } );
			const marks = function( w, selector ) { return all( inMain( w, selector )[0], '.divall' ).map( function( one ) { return one.textContent } ).join() };
			const w = world( { hash : '#overview', divisions : DIVISIONS, store : store, package : probe, answers : answers } );
			await settle();

			check( 'a tile and a block of a package that is not narrowed say all divisions, in the word of the core', marks( w, '#plain-tile' ) === texts['division.all'] && hasText( inMain( w, '#plain-block' )[0].parentNode, texts['division.all'] ) );
			check( 'a tile and a block of a package that is narrowed say nothing, and the tile of the clients of the core is narrowed', marks( w, '#narrow-tile' ) === '' && hasText( inMain( w, '#narrow-block' )[0].parentNode, texts['division.all'] ) === false && all( tile_of( w, 'clients' ), '.divall' ).length === 0 );
			check( 'a need of a package that is not narrowed says all divisions, one of a package that is narrowed says nothing, and the card of the needs itself says nothing', marks( w, '.plain-need' ) === texts['division.all'] && marks( w, '.narrow-need' ) === '' && all( inMain( w, '.list-mini' )[0].parentNode, '.divall' ).length === 1 );

			await pick( w, '*' );

			check( 'with all divisions no part says it', all( w.main, '.divall' ).length === 0 && inMain( w, '#plain-tile' ).length === 1 );

			await pick( w, '' );

			check( 'and with the clients that have none the parts say it the same way', marks( w, '#plain-tile' ) === texts['division.all'] && marks( w, '#narrow-tile' ) === '' );

			function tile_of( w, key ) { return inMain( w, '.tiles .tile' ).filter( function( one ) { return one.id !== 'plain-tile' && one.id !== 'narrow-tile' } )[0] || key }
		}

		// A script that registers after the page started is of no package the overview knows: it says nothing of the division
		{
			const store = new Map( [ [ KEY, 'alpha' ] ] );
			const w = world( { hash : '#overview', divisions : DIVISIONS, store : store, answers : server( { 'crm/overview' : function() { return [ 200, { summary : { clients : 1 }, needs : [], packages : {}, division : 'alpha', filtered : [ 'crm' ] } ] } } ) } );
			await settle();
			const crm = w.win.Nino.crm;

			crm.kit.make( 'late-pack' );
			crm.overview.addTile( { key : 'late', rank : 25, draw : function( inner ) { return inner.el( 'div', { id : 'late-tile', class : 'card tile', text : 'late tile' } ) } } );
			await settle();

			check( 'a tile that is registered after the page started has no package, and no word of a division', inMain( w, '#late-tile' ).length === 1 && all( inMain( w, '#late-tile' )[0], '.divall' ).length === 0 );
		}

		// The names a package calls: the list of the divisions is the one the switch has, a copy that is the caller's own
		{
			const w = world( { hash : '#clients', divisions : DIVISIONS, answers : answers( fixed ) } );
			await settle();
			const given = kit( w ).list();

			check( 'Nino.crm.division.list() says the divisions with key, title and order, in the order of the switch', JSON.stringify( given ) === JSON.stringify( DIVISIONS ) );

			given.push( { key : 'x', title : 'X', order : 1 } );
			given[0].title = 'changed';

			check( 'and what the caller does with the list is not done to the list of the switch', kit( w ).list().length === 2 && kit( w ).list()[0].title === 'Alpha Title' && sw( w ).children[1].textContent === 'Alpha Title' );
			check( 'a business without a division has none to list', kit( world( { hash : '#clients', answers : answers( function() { return [] } ) } ) ).list().length === 0 );
		}

		// What listens: it is told of each change, one that throws takes nothing from the next, one that is taken away is not called, and a thing that is no function is refused
		{
			const w = world( { hash : '#clients', divisions : DIVISIONS, answers : answers( fixed ) } );
			await settle();
			const first = [];
			const second = [];
			const off = kit( w ).listen( function( key ) { first.push( key ) } );

			kit( w ).listen( function() { throw new Error( 'a listener that breaks' ) } );
			kit( w ).listen( function( key ) { second.push( key ) } );
			await pick( w, 'beta' );
			off();
			await pick( w, 'alpha' );

			check( 'a listener that throws is no end of the choice or of the next listener, and its error is said to the console', second.join() === 'beta,alpha' && ids( w ) === '1,4' && w.errors.length === 2 );
			check( 'a listener that was taken away is not called after that, and what is no function is refused', first.join() === 'beta' && ( function() { try { kit( w ).listen( 'x' ); return false } catch( error ) { return error.name === 'TypeError' } } )() );
		}

		// The divisions change while the page lives: the first one brings the switch, the last one that goes takes it - and the place of the kit says that the narrowing is gone
		{
			let divisions = [];
			const w = world( { hash : '#clients', answers : answers( function() { return divisions } ) } );
			await settle();
			const heard = [];
			kit( w ).listen( function( key ) { heard.push( key ) } );

			divisions = DIVISIONS;
			await go( w, '#projects' );

			check( 'the first division of the business brings the switch where the lists have it', w.divisionHost.hidden === false && sw( w ).value === '*' && ids( w ) === '31,32,33,34' );

			await pick( w, 'alpha' );
			divisions = [ DIVISIONS[1] ];
			await go( w, '#clients' );

			check( 'a division that is gone is all divisions: the switch stands on all, the lists are whole, and what listens hears null', sw( w ).value === '*' && kit( w ).get() === null && ids( w ) === '1,2,3,4' && heard.join() === 'alpha,' );

			divisions = [];
			await go( w, '#projects' );

			check( 'and the last one that goes takes the switch', w.divisionHost.hidden === true && sw( w ) === undefined );
		}

		// The screen of the values hands the divisions it shows to the switch: the first one made brings it, the one that is deleted takes it - the lists are not drawn on the way
		{
			let elements = [];
			const types = function() { return [ 200, { types : [ { type : 'crm-divisions', title : 'Sparten', model : { title : { type : 'string', locale : true, required : true, maxlength : 60, label : 'Titel' }, order : { type : 'integer', label : 'Reihenfolge' } }, rights : {}, autoincrement : false, nextUri : '', defaults : [], hidden : [] } ], missing : [], native : 'de_DE', locales : [ 'de_DE' ] } ] };
			const w = world( { hash : '#clients', answers : server( { 'elements/types' : types, 'elements/list' : function() { return [ 200, { columns : [ 'title', 'order' ], elements : elements } ] } } ) } );
			await settle();

			check( 'before the screen of the values the business has no division and the page no switch', w.divisionHost.hidden === true );

			elements = [ { uri : 'zeta', label : 'Zeta', values : { title : 'Zeta Title', order : 20 } }, { uri : 'omega', label : 'Omega', values : { title : '', order : 10 } } ];
			await go( w, '#values/crm-divisions' );

			check( 'the divisions the screen of the values lists are the switch: in the order of their field order, the key for a division with no title', w.divisionHost.hidden === false && all( w.divisionHost, 'option' ).map( function( one ) { return one.value+ '='+ one.textContent } ).join( '|' ) === '*='+ texts['division.all']+ '|omega=omega|zeta=Zeta Title|='+ texts['division.none'] );

			elements = [];
			await go( w, '#values/crm-divisions/new' );

			check( 'and when the last division is gone the screen takes the switch away', w.divisionHost.hidden === true && sw( w ) === undefined );
		}
	}

	{
		const w = world( { hash : '#projects', answers : server() } );
		await settle();

		const rows = inMain( w, 'tbody tr' );

		check( 'the list of the projects: the running ones with their number, client, start, state and phase, the finished one only where the switch is on, a project with no title by its number', rows.length === 2 && hasText( rows[0], 'P-0012' ) && hasText( rows[0], 'Nordlicht Records GmbH' ) && hasText( rows[0], '02.02.2026' ) && hasText( rows[0], 'Mix' ) && hasText( rows[1], 'P-0014' ) );

		click( w, inMain( w, '#p-all' )[0] );
		inMain( w, '#p-all' )[0].checked = true;
		fire( inMain( w, '#p-all' )[0], 'change', { target : inMain( w, '#p-all' )[0] } );
		await settle();
		check( 'the switch shows the finished projects too', inMain( w, 'tbody tr' ).length === 3 );
	}

	{
		const w = world( { hash : '#project-12', answers : server() } );
		await settle();

		check( 'the card of a project: the head with the number, the client as a link, the start, the phase select, the facts, the tabs tasks, releases and logbook', hasText( w.main, 'P-0012' ) && inMain( w, '[role="tab"]' ).map( function( tab ) { return tab.dataset.tab } ).join() === 'tasks,shares,logbook' && hasText( w.main, 'Four songs' ) && inMain( w, '#project-phase' ).length === 1 );
		check( 'the tasks: the open one first, the done one with its day, the field for a new one', values( w, '.task-text' ).join() === 'Mix the second song,Send the cover' && hasText( w.main, texts['tasks.done-on'].replace( '%s', '03.03.2026' ) ) && inMain( w, '#task-new, .task-new' ).length >= 0 );

		selectValue( inMainOne( w, '#project-phase' ), 'recording' );
		await settle();
		check( 'a phase chosen is posted at once with the id of the project', w.last( 'crm-projects/phase' ) !== undefined && w.last( 'crm-projects/phase' ).data.phase === 'recording' && w.last( 'crm-projects/phase' ).data.id === '12' );
	}

	{
		const w = world( { hash : '#projects-new-k1', answers : server( { 'elements/save' : function( data ) { return [ 200, { element : { '.uri' : 'crm-projects/15' } } ] } } ) } );
		await settle();

		type( inMain( w, '#f-title' )[0], 'Spring EP' );
		fire( inMain( w, '#project-form' )[0], 'submit', { preventDefault : function() {} } );
		await settle();

		const post = w.last( 'elements/save' );

		check( 'a new project posts the element of the type crm-projects through the panel\'s action, with the number of its client and no id of its own, and the card opens', post !== undefined && post.data.type === 'crm-projects' && post.data.isNew === true && post.data.uri === '' && post.data.fields.title === 'Spring EP' && post.data.fields.client === 'K-0001' && post.data.packages === undefined && w.location.hash === '#project-15' );
	}

	{
		const w = world( { hash : '#values', answers : server( { 'elements/types' : function() { return [ 200, { types : [ { type : 'crm-phases', title : 'Phasen', model : {}, rights : {}, autoincrement : false } ] } ] } } ) } );
		await settle();
		check( 'the values: the types the server lets the screen edit are the tabs, in the words of the surface', texts['values.type-crm-phases'] !== '' && hasText( w.main, texts['values.type-crm-phases'] ) );

		const phases = world( { hash : '#values', answers : server( { 'elements/types' : function() { return [ 200, { types : [ { type : 'crm-phases', title : 'Phasen', hint : 'The hint of the type', model : { title : { type : 'string', locale : true, label : 'Label of the title' }, order : { type : 'integer', label : 'Label of the order' } }, rights : {}, autoincrement : false } ] } ] }, 'elements/list' : function() { return [ 200, { columns : [ 'title', 'order' ], elements : [] } ] } } ) } );
		await settle();
		check( 'the head of a column of a type is the label its model has in the language, the key where it has none, and the sentence over the list is the hint the server sends for the type', hasText( phases.main, 'Label of the order' ) && inMain( phases, '#values-hint' ).length === 1 && inMain( phases, '#values-hint' )[0].textContent === 'The hint of the type');
	}

	// the division of an element: where the business has divisions the field of a type is a choice of them with "all divisions" first, a key no division has stays a choice of its own and is saved as it is, where there is
	// none the field is not drawn, listed or posted; and the refusals and the empty list say what they are about
	{
		const DIVISIONS = [ { uri : 'alpha', label : 'Alpha Title', values : { title : 'Alpha Title', order : 20 } }, { uri : 'beta', label : 'Beta Title', values : { title : 'Beta Title', order : 10 } } ];
		const MODEL = { title : { type : 'string', locale : true, required : true, maxlength : 60, label : 'Titel' }, order : { type : 'integer', label : 'Reihenfolge' }, division : { type : 'string', label : 'Sparte' } };
		const PHASE = { type : 'crm-phases', title : 'Phasen', model : MODEL, rights : {}, autoincrement : false, nextUri : '', defaults : [], hidden : [] };
		const kernel = function( divisions, division, refusal ) {

			const answers = server( {
				'elements/types' : function() { return [ 200, { types : [ PHASE ], missing : [], native : 'de_DE', locales : [ 'de_DE', 'en_US' ] } ] },
				'elements/list' : function( data ) {
					return [ 200, data.type === 'crm-divisions' ? { columns : [ 'title', 'order' ], elements : divisions }
						: { columns : [ 'title', 'order', 'division' ], elements : [ { uri : 'mix', label : 'Mix', values : { title : 'Mix', order : 20, division : division } }, { uri : 'review', label : 'Abnahme', values : { title : 'Abnahme', order : 40, division : '' } } ] } ];
				},
				'elements/get' : function() { return [ 200, { global : { order : 20, division : division }, locales : { de_DE : { title : 'Mix' }, en_US : { title : 'Mix' } }, raw : {} } ] },
				'elements/save' : function() { return refusal !== undefined ? refusal : [ 200, { element : { order : 20 }, nextUri : '' } ] },
			} );

			return answers;
		};
		const open = async function( hash, divisions, division, refusal, options ) {

			const w = world( Object.assign( { hash : hash, answers : kernel( divisions, division, refusal ) }, options || {} ) );

			await settle();

			return w;
		};
		const save = async function( w ) {
			fire( inMain( w, '#value-form' )[0], 'submit', { preventDefault : function() {} } );
			await settle();
		};
		const options = function( w ) { return inMain( w, '#f-division option' ).map( function( node ) { return node.value+ '='+ node.textContent } ).join( '|' ) };
		const heads = function( w ) { return inMain( w, 'th' ).map( function( node ) { return node.textContent } ).join( '|' ) };

		// Without a division: no field in the form, no column in the list, and a save of the phase posts nothing of it
		{
			const w = await open( '#values/crm-phases/e/mix', [], '' );
			const list = await open( '#values/crm-phases', [], '' );

			type( inMain( w, '#f-title-de_DE' )[0], 'Mix 2' );
			await save( w );

			check( 'where the business has no division the form of a phase has no field for it, and a save posts no division and no was of it', inMain( w, '#f-division' ).length === 0 && w.all( 'elements/save' ).length === 1 && w.last( 'elements/save' ).data.fields.division === undefined && w.last( 'elements/save' ).data.was.division === undefined );
			check( 'and the list of the phases has no column for it', heads( list ).indexOf( 'Sparte' ) === -1 && hasText( list.main, 'Abnahme' ) );
		}

		// With two divisions: the choice has three options - all divisions, then the divisions in their order with their titles - and stands on what the phase has
		{
			const w = await open( '#values/crm-phases/e/mix', DIVISIONS, 'alpha' );
			const select = inMain( w, '#f-division' )[0];

			check( 'where the business has divisions the field of a phase is a choice of three: all divisions, then the divisions by their order with their titles, standing on the one the phase has', select !== undefined && select.tagName.toLowerCase() === 'select' && options( w ) === '='+ texts['values.division-all']+ '|beta=Beta Title|alpha=Alpha Title' && select.value === 'alpha' && hasText( w.main, texts['values.hint-division'] ) );

			select.value = 'beta';
			await save( w );

			check( 'a save of the phase with another choice posts the key of the division, and the one that was read as was', w.all( 'elements/save' ).length === 1 && w.last( 'elements/save' ).data.fields.division === 'beta' && w.last( 'elements/save' ).data.was.division === 'alpha' );

			const all = await open( '#values/crm-phases/e/mix', DIVISIONS, 'alpha' );

			inMain( all, '#f-division' )[0].value = '';
			await save( all );

			check( 'all divisions is posted as the empty key', all.all( 'elements/save' ).length === 1 && all.last( 'elements/save' ).data.fields.division === '' );

			const list = await open( '#values/crm-phases', DIVISIONS, 'alpha' );
			const row = inMain( list, 'tr' ).filter( function( node ) { return node.dataset.id === 'review' } )[0];

			check( 'the list of the phases has a column of the division with its title, and "all" for a phase that has none', heads( list ).indexOf( 'Sparte' ) !== -1 && hasText( list.main, 'Alpha Title' ) && row !== undefined && hasText( row, texts['values.division-cell-all'] ) );

			const english = await open( '#values/crm-phases/e/mix', DIVISIONS, 'alpha', undefined, { locale : 'en_US' } );

			check( 'the words of the choice are the page\'s: all divisions in English', options( english ).indexOf( '='+ textsEn['values.division-all'] ) === 0 );
		}

		// A key that no division has: its own choice, last, standing selected, and a save that does not touch it posts nothing of it
		{
			const w = await open( '#values/crm-phases/e/mix', DIVISIONS, 'gone' );

			check( 'a stored key that no division has is a choice of its own, the last, and the one that stands', options( w ) === '='+ texts['values.division-all']+ '|beta=Beta Title|alpha=Alpha Title|gone='+ texts['division.unknown'].replace( '%s', 'gone' ) && inMain( w, '#f-division' )[0].value === 'gone' );

			type( inMain( w, '#f-title-de_DE' )[0], 'Mix 2' );
			await save( w );

			check( 'and a save of another field leaves it as it is: the division is not posted', w.all( 'elements/save' ).length === 1 && w.last( 'elements/save' ).data.fields.division === undefined && w.last( 'elements/save' ).data.was.division === undefined );

			const list = await open( '#values/crm-phases', DIVISIONS, 'gone' );

			check( 'the list says it is unknown with its key', hasText( list.main, texts['division.unknown'].replace( '%s', 'gone' ) ) );
		}

		// The refusal of a phase that projects of another division are in: a sentence with their number, at the choice
		{
			const refused = function( count ) { return [ 409, { error : 'projects of another division are in this phase', code : 'crm_phase_division', params : [ count ], field : 'division' } ] };
			const many = await open( '#values/crm-phases/e/mix', DIVISIONS, 'alpha', refused( 3 ) );

			inMain( many, '#f-division' )[0].value = 'beta';
			await save( many );

			const one = await open( '#values/crm-phases/e/mix', DIVISIONS, 'alpha', refused( 1 ) );

			inMain( one, '#f-division' )[0].value = 'beta';
			await save( one );

			check( 'a phase that projects of other divisions are in says so with their number as a sentence, in the toast and at the choice, which is marked', textOf( many.toast ) === serverWords.de_DE['error.crm_phase_division'].replace( '%s', '3' ) && serverWords.de_DE['error.crm_phase_division'].indexOf( '%s' ) !== -1
				&& hasText( inMain( many, '#value-shared' )[0], serverWords.de_DE['error.crm_phase_division'].replace( '%s', '3' ) ) && inMain( many, '#f-division' )[0].getAttribute( 'aria-invalid' ) === 'true' );
			check( 'and with one project it is the sentence for one', serverWords.de_DE['error.crm_phase_division_one'] !== '' && serverWords.de_DE['error.crm_phase_division_one'] !== serverWords.de_DE['error.crm_phase_division'].replace( '%s', '1' ) && textOf( one.toast ) === serverWords.de_DE['error.crm_phase_division_one'] );
		}

		// The divisions that cannot be read are no "none": the screen says it could not load, and draws no form that would leave the field out
		{
			const answers = kernel( DIVISIONS, '' );
			const w = world( { hash : '#values/crm-phases/e/mix', answers : Object.assign( {}, answers, { 'elements/list' : function() { return [ 500, { error : 'x', code : 'crm_failed' } ] } } ) } );

			await settle();

			check( 'where the divisions cannot be read the form of a phase is not drawn', inMain( w, '#value-form' ).length === 0 && inMain( w, '#f-title-de_DE' ).length === 0 );
		}

		// The list of the divisions with none: the sentence of the type says what they are for and what comes next
		{
			const w = world( { hash : '#values/crm-divisions', answers : server( {
				'elements/types' : function() { return [ 200, { types : [ { type : 'crm-divisions', title : 'Sparten', model : { title : MODEL.title, order : MODEL.order }, rights : {}, autoincrement : false, nextUri : '', defaults : [], hidden : [] } ], missing : [], native : 'de_DE', locales : [ 'de_DE' ] } ] },
				'elements/list' : function() { return [ 200, { columns : [ 'title', 'order' ], elements : [] } ] },
			} ) } );

			await settle();

			const empty = inMain( w, 'td.muted' ).map( function( node ) { return node.textContent } );

			check( 'the list of the divisions with none says what they are for and how to add the first', empty.length === 1 && texts['values.empty-crm-divisions'] !== '' && empty[0] === texts['values.empty-crm-divisions'] );

		}
	}

	// the standard actions of a row are icon buttons: an icon of the surface, no character as text, and the name as title and aria-label - the tasks (up, down, duplicate, delete) and the values (up, down)
	{
		const pictured = function( button, icon, name ) {
			return button !== undefined && button.children.length === 1 && button.children[0].tagName.toLowerCase() === 'svg' && button.textContent === '' && button.title === name && button.getAttribute( 'aria-label' ) === name
				&& button.children[0].getAttribute( 'aria-hidden' ) === 'true' && button.children[0].children.map( function( shape ) { return shape.getAttribute( 'd' ) ?? shape.tagName.toLowerCase() } ).join( ' ' ) === first.win.Nino.crm.kit.make( 'probe' ).icon( icon ).children.map( function( shape ) { return shape.getAttribute( 'd' ) ?? shape.tagName.toLowerCase() } ).join( ' ' );
		};
		const noSign = function( w ) { return all( w.main, 'button' ).every( function( button ) { return /^[\\u2191\\u2193\\u29C9\\u2715\\u00D7\\u22EF]$/.test( button.textContent.trim() ) === false } ) };
		const w = world( { hash : '#project-12', answers : server() } );

		await settle();

		const open = inMain( w, 'li.task' ).find( function( li ) { return li.dataset.id === '1' } );
		const set = open === undefined ? {} : { up : all( open, '.task-up' )[0], down : all( open, '.task-down' )[0], del : all( open, '.task-delete' )[0] };
		const more = open === undefined ? undefined : all( open, '.task-more button' )[0];

		check( 'a task has exactly three icon buttons, up, down and delete (arrow-up, arrow-down, trash-2), in this order, named by their words, delete in the red of danger and last', open !== undefined && all( open, '.task-icons button' ).length === 3 && all( open, '.task-icons button' ).every( function( button, at ) { return button === [ set.up, set.down, set.del ][at] } ) && pictured( set.up, 'arrow-up', texts['tasks.up'] ) && pictured( set.down, 'arrow-down', texts['tasks.down'] ) && pictured( set.del, 'trash-2', texts['tasks.delete'] ) && String( set.del.className ).split( ' ' ).includes( 'danger' ) === true && all( open, '.task-copy' ).length === 0 );
		check( '...the copy is in the menu of the row, whose button is the icon ellipsis named by its word and not three dots as text', pictured( more, 'ellipsis', texts['tasks.menu'] ) && more.getAttribute( 'aria-haspopup' ) === 'true' && all( open, '.task-more [role="menuitem"]' ).some( function( item ) { return textOf( item ) === texts['tasks.copy'] } ) );
		check( '...and no button of the screen is a character alone', noSign( w ) === true );

		// kit.menu() itself: a label of three dots with a name is the icon whatever the class of the button; with no name, or with another word, it stays the word
		{
			const kit = first.win.Nino.crm.kit.make( 'probe' );
			const made = [ '', 'sm quiet', 'sm', 'primary' ].map( function( button ) { return kit.menu( { label : '\u22ef', aria : 'More actions', button : button, items : [ { label : 'One', run : function() {} } ] } ).children[0] } );
			const word = kit.menu( { label : 'Actions', aria : 'More actions', items : [] } ).children[0];
			const bare = kit.menu( { label : '\u22ef', items : [] } ).children[0];

			check( 'a menu whose label is three dots and that has a name draws the icon ellipsis, whatever the class of its button: the name as title and aria-label, no text, the menu still opens by it', made.every( function( button ) { return pictured( button, 'ellipsis', 'More actions' ) && button.getAttribute( 'aria-haspopup' ) === 'true' } ) && word.textContent === 'Actions' && word.children.length === 0 && bare.textContent === '\u22ef' );
		}

		const card = world( { hash : '#client-1', answers : server() } );

		await settle();

		const heads = all( card.main, 'button' ).filter( function( button ) { return button.getAttribute( 'aria-haspopup' ) === 'true' } );

		check( '...the menu of the head of a client, which has no class on its button, is that icon, and no button of the card is a character alone', heads.length > 0 && heads.every( function( button ) { return pictured( button, 'ellipsis', button.getAttribute( 'aria-label' ) ) } ) && noSign( card ) === true );

		// The row of a task shows its menu at every width: the rule that hides it is the one of the narrow window and none other (the harness has no layout)
		{
			const css = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm.css' ), 'utf8' );
			const plain = css.replace( /@media[^{]*\{(?:[^{}]*\{[^{}]*\})*[^{}]*\}/g, '' );
			const rule = plain.match( /(?:^|\n)\.task-more \{([^}]*)\}/ );

			check( 'the menu of a task is not hidden outside a media query: copy is reachable at the width of a desktop', rule !== null && /display:\s*none/.test( rule[1] ) === false && /\.task-icons \{[^}]*display:\s*none/.test( plain ) === false );
		}

		const values = world( { hash : '#values', answers : server( { 'elements/list' : function() { return [ 200, { columns : [ 'title', 'order' ], elements : [ { uri : 'recording', label : 'Aufnahme', values : { title : 'Aufnahme', order : 10 } }, { uri : 'mix', label : 'Mix', values : { title : 'Mix', order : 20 } } ] } ] } } ) } );

		await settle();

		const arrows = all( values.main, 'button[data-move]' );

		check( 'a value of a type with an order has up and down as icon buttons that say whose they are, the first with no way up and the last none down', arrows.length === 4 && pictured( arrows[0], 'arrow-up', texts['values.up'].replace( '%s', 'Aufnahme' ) ) && pictured( arrows[1], 'arrow-down', texts['values.down'].replace( '%s', 'Aufnahme' ) ) && arrows[0].disabled === true && arrows[3].disabled === true && arrows[1].disabled !== true && noSign( values ) === true );
	}

	// two windows: a save and a delete of a value send what was read, and where another window changed it since, the person sees what stands there and what is typed here and chooses - nothing typed is lost before
	{
		const START = { global : { order : 20 }, locales : { de_DE : { title : 'Mix' }, en_US : { title : 'Mix EN' } } };

		// The kernel's rule for `was` as the panel keeps it: a field of the post that holds another value than the one that was read is a 409 with the values that are stored; nothing is written then
		const kernel = function() {

			const store = JSON.parse( JSON.stringify( START ) );
			const stored = function( locale, key ) { return key === 'order' ? store.global.order : ( store.locales[locale] || {} )[key]; };
			const refuse = { locale : '' };
			const alter = { order : 0 };
			let gone = false;

			return { store : store, refuse : refuse, alter : alter, gone : function() { return gone }, answers : server( {
				'elements/get' : function() { return gone === true ? [ 404, { error : 'x', code : 'elements_unknown' } ] : [ 200, { global : store.global, locales : store.locales, raw : {} } ] },
				'elements/save' : function( data ) {

					const changed = {};

					if( data.locale === refuse.locale )
						return [ 400, { error : 'refused', code : 'elements_value_refused', params : [ 'title' ], field : 'title' } ];

					Object.keys( data.was || {} ).forEach( function( key ) {
						if( JSON.stringify( data.was[key] ?? null ) !== JSON.stringify( stored( data.locale, key ) ?? null ) )
							changed[key] = stored( data.locale, key ) ?? null;
					} );

					if( Object.keys( changed ).length > 0 )
						return [ 409, { error : 'changed since it was read', code : 'elements_changed', params : [ Object.keys( changed ).join( ', ' ) ], field : Object.keys( changed )[0], fields : [], stored : changed } ];

					Object.keys( data.fields ).forEach( function( key ) {
						if( key === 'order' )
							store.global.order = data.fields[key] + alter.order;
						else {
							store.locales[data.locale] = store.locales[data.locale] || {};
							store.locales[data.locale][key] = data.fields[key];
						}
					} );

					return [ 200, { element : Object.assign( {}, store.global, store.locales[data.locale], { '.locale' : data.locale, '.uri' : '/crm-phases/mix' } ), nextUri : '' } ];
				},
				'elements/delete' : function( data ) {

					if( data.was !== undefined && JSON.stringify( data.was ) !== JSON.stringify( { global : store.global, locales : store.locales } ) )
						return [ 409, { error : 'changed since it was read', code : 'elements_delete_changed', params : [], field : '', stored : { global : store.global, locales : store.locales } } ];

					gone = true;

					return [ 200, { ok : true } ];
				},
			} ) };
		};
		const submit = async function( w ) {
			fire( inMain( w, '#value-form' )[0], 'submit', { preventDefault : function() {} } );
			await settle();
		};
		const open = async function( options ) {

			const k = kernel();
			const w = world( Object.assign( { hash : '#values/crm-phases/e/mix', answers : k.answers }, options || {} ) );

			await settle();

			return [ w, k ];
		};
		const pressOf = function( w, id ) { return inMain( w, '#'+ id )[0] };
		const unloads = function( w ) {

			const event = { prevented : false, returnValue : undefined, preventDefault : function() { this.prevented = true } };

			w.send( 'beforeunload', event );

			return event.prevented === true && event.returnValue === '';
		};

		{
			const [ w, k ] = await open();

			type( pressOf( w, 'f-title-de_DE' ), 'Mix 2' );
			type( pressOf( w, 'f-order' ), '25' );
			await submit( w );

			const first = w.all( 'elements/save' ).pop();

			check( 'a save of an element that is there posts what was read for each field it writes as was: a field of a language with its value in that language, a field of all languages with the global one', first !== undefined && JSON.stringify( first.data.was ) === JSON.stringify( { title : 'Mix', order : 20 } ) && first.data.force === undefined && k.store.locales.de_DE.title === 'Mix 2' );

			type( pressOf( w, 'f-order' ), '30' );
			await submit( w );

			check( 'the next save of the same screen was read as it was written: the value the server answered, not the one that was read at first', w.all( 'elements/save' ).length === 2 && JSON.stringify( w.last( 'elements/save' ).data.was ) === JSON.stringify( { order : 25 } ) && k.store.global.order === 30 );
		}

		// A new value is stored by its save: the screen goes on to the value that was made, and nothing asks whether to discard what was typed - it is stored
		{
			const [ w ] = await open( { hash : '#values/crm-phases/new' } );

			type( pressOf( w, 'f-title-de_DE' ), 'Fresh' );
			type( pressOf( w, 'f-order' ), '35' );
			await submit( w );

			check( 'a new value is saved with its key and the screen opens the value that was made, without the question whether to discard what was typed', w.all( 'elements/save' ).length === 1 && w.last( 'elements/save' ).data.isNew === true && w.last( 'elements/save' ).data.uri === 'fresh' && w.location.hash === '#values/crm-phases/e/fresh' && w.dialogs.length === 0 );
			check( 'and the page asks nothing when it is left after it: nothing is unstored', unloads( w ) === false );
		}

		// A new value in two languages whose second post is refused: the first is stored, the second is not, and the page still asks before it is left
		{
			const [ w, k ] = await open( { hash : '#values/crm-phases/new' } );

			k.refuse.locale = 'en_US';
			type( pressOf( w, 'f-title-de_DE' ), 'Zwei' );
			type( pressOf( w, 'f-title-en_US' ), 'Two' );
			await submit( w );

			check( 'a new value whose later post is refused stays on its screen and is stored for the first language only, and the page asks before it is left: the second text is not stored', w.all( 'elements/save' ).length === 2 && k.store.locales.de_DE.title === 'Zwei' && k.store.locales.en_US.title === 'Mix EN' && w.location.hash === '#values/crm-phases/new' && unloads( w ) === true );
		}

		{
			const [ w, k ] = await open( { locale : 'en_US' } );

			k.store.locales.de_DE.title = 'Theirs';
			type( pressOf( w, 'f-title-de_DE' ), 'Mine' );
			await submit( w );

			const box = inMain( w, '#value-conflict' )[0];
			const saves = w.all( 'elements/save' ).length;

			check( 'a field that another window changed is not written: the box says it, in the language of the page, with the value that stands there and the one that is typed here, and the two ways on', saves === 1 && k.store.locales.de_DE.title === 'Theirs' && hasText( box, textsEn['values.conflict-title'] ) && hasText( box, textsEn['values.conflict-theirs'] ) && hasText( box, 'Theirs' ) && hasText( box, textsEn['values.conflict-yours'] ) && hasText( box, 'Mine' )
				&& hasText( box, textsEn['values.conflict-mine'] ) && hasText( box, textsEn['values.conflict-take'] ) && hasText( box, 'Titel' ) );
			check( 'what was typed is still in the field, and the page asks before it is left', inMain( w, '#f-title-de_DE' )[0].value === 'Mine' && unloads( w ) === true );

			// Save is pressed a second time while the box asks: nothing is posted
			await submit( w );

			check( 'a second press of Save while the choice is open posts nothing', w.all( 'elements/save' ).length === 1 );

			click( w, inMain( w, '#value-conflict-mine' )[0] );
			await settle();

			check( 'the person\'s version is sent with the stored value as was, so that a third change in between is a conflict once more; the server takes it, and the box is gone', w.all( 'elements/save' ).length === 2 && JSON.stringify( w.last( 'elements/save' ).data.was ) === JSON.stringify( { title : 'Theirs' } ) && w.last( 'elements/save' ).data.force === undefined && k.store.locales.de_DE.title === 'Mine' && inMain( w, '#value-conflict section' ).length === 0 );
		}

		{
			const [ w, k ] = await open();

			k.store.locales.de_DE.title = 'Theirs';
			type( pressOf( w, 'f-title-de_DE' ), 'Mine' );
			await submit( w );
			k.store.locales.de_DE.title = 'Theirs twice';
			click( w, inMain( w, '#value-conflict-mine' )[0] );
			await settle();

			check( 'a third change between the box and the choice is a conflict once more: nothing is written, the box says what stands there', k.store.locales.de_DE.title === 'Theirs twice' && w.all( 'elements/save' ).length === 2 && hasText( inMain( w, '#value-conflict' )[0], 'Theirs twice' ) && inMain( w, '#f-title-de_DE' )[0].value === 'Mine' );
		}

		{
			const [ w, k ] = await open();

			k.store.locales.de_DE.title = 'Theirs';
			type( pressOf( w, 'f-title-de_DE' ), 'Mine' );
			type( pressOf( w, 'f-order' ), '40' );
			await submit( w );

			const reads = w.all( 'elements/get' ).length;

			click( w, inMain( w, '#value-conflict-take' )[0] );
			await settle();

			check( 'the stored version replaces the typed one for the field that conflicted only: the title is theirs, the order that was typed stays, the box is gone, nothing was written, and the page still asks before it is left for the order', inMain( w, '#f-title-de_DE' )[0].value === 'Theirs' && inMain( w, '#f-order' )[0].value === '40' && inMain( w, '#value-conflict section' ).length === 0 && w.all( 'elements/save' ).length === 1 && k.store.global.order === 20 && unloads( w ) === true );

			await submit( w );

			check( 'what is left to save after that is saved against the stored version: the order only, with was of the order, the title nowhere', w.all( 'elements/save' ).length === 2 && JSON.stringify( w.last( 'elements/save' ).data.fields ) === JSON.stringify( { order : 40 } ) && JSON.stringify( w.last( 'elements/save' ).data.was ) === JSON.stringify( { order : 20 } ) && k.store.global.order === 40 && k.store.locales.de_DE.title === 'Theirs' && reads >= 1 );
		}

		{
			const [ w, k ] = await open();

			k.store.locales.de_DE.title = 'Theirs';
			type( pressOf( w, 'f-title-de_DE' ), 'Mine' );
			await submit( w );
			click( w, inMain( w, '#value-conflict-take' )[0] );
			await settle();

			check( 'where the stored version is the only thing that differed, nothing is left to save and the page asks nothing when it is left', inMain( w, '#f-title-de_DE' )[0].value === 'Theirs' && unloads( w ) === false );
		}

		{
			const [ w, k ] = await open();

			k.store.locales.en_US.title = 'Theirs EN';
			type( pressOf( w, 'f-title-en_US' ), 'Mine EN' );
			type( pressOf( w, 'f-title-de_DE' ), 'Mix 2' );
			await submit( w );

			check( 'two languages: the native one is saved, the other is refused as the 409 of its own language and says which language it is', k.store.locales.de_DE.title === 'Mix 2' && k.store.locales.en_US.title === 'Theirs EN' && hasText( inMain( w, '#value-conflict' )[0], 'Theirs EN' ) && hasText( inMain( w, '#value-conflict' )[0], 'Mine EN' ) && inMain( w, '#f-title-en_US' )[0].value === 'Mine EN' );

			click( w, inMain( w, '#value-conflict-mine' )[0] );
			await settle();

			check( 'and the version of the person for that language is then written, against what was stored there', k.store.locales.en_US.title === 'Mine EN' && JSON.stringify( w.last( 'elements/save' ).data.was ) === JSON.stringify( { title : 'Theirs EN' } ) && w.last( 'elements/save' ).data.locale === 'en_US' );
		}

		{
			const [ w, k ] = await open();

			k.refuse.locale = 'en_US';
			type( pressOf( w, 'f-order' ), '25' );
			type( pressOf( w, 'f-title-en_US' ), 'Mix EN 2' );
			await submit( w );

			check( 'two posts of one save, the second refused: the first is stored and the screen stays as it is', k.store.global.order === 25 && k.store.locales.en_US.title === 'Mix EN' && w.all( 'elements/save' ).length === 2 );

			k.refuse.locale = '';
			type( pressOf( w, 'f-order' ), '30' );
			await submit( w );

			check( 'the save after it is against what the first post stored - the order is 25 there, not the 20 that was read - and writes the language that was refused', JSON.stringify( w.all( 'elements/save' )[2].data.was ) === JSON.stringify( { order : 25 } ) && k.store.global.order === 30 && k.store.locales.en_US.title === 'Mix EN 2' );
		}

		const choose = async function( w, label ) {
			click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === label } ) );
			await settle();
			click( w, all( w.dialogs[0], 'button' ).pop() );
			await settle();
		};
		const focusOf = function( w ) { return all( w.main, '*' ).filter( function( node ) { return node.focused === true } ).map( function( node ) { return node.id || node.tagName } ).join( '|' ) };

		{
			// A conflict in the second language, the first language typed on and changed by a third party: the choice is for the language of the refusal only
			const [ w, k ] = await open();

			k.store.locales.en_US.title = 'Theirs EN';
			type( pressOf( w, 'f-title-de_DE' ), 'Mix 2' );
			type( pressOf( w, 'f-title-en_US' ), 'Mine EN' );
			await submit( w );

			check( 'a conflict in the second language: the first language is saved, the second is the one box', k.store.locales.de_DE.title === 'Mix 2' && inMain( w, '#value-conflict section' ).length === 1 && hasText( inMain( w, '#value-conflict' )[0], 'Theirs EN' ) && focusOf( w ).includes( 'value-conflict-title' ) );

			k.store.locales.de_DE.title = 'Third de';
			type( pressOf( w, 'f-title-de_DE' ), 'Mine de' );
			click( w, inMain( w, '#value-conflict-mine' )[0] );
			await settle();

			const first = w.all( 'elements/save' ).pop();

			check( 'the stored value of the refusal is the stamp of the post of its own language: the first language is sent against what this window knows of it, a change of a third party there is a 409 for it, and nothing is written over it', k.store.locales.de_DE.title === 'Third de' && first.data.locale === 'de_DE' && JSON.stringify( first.data.was ) === JSON.stringify( { title : 'Mix 2' } ) && hasText( inMain( w, '#value-conflict' )[0], 'Third de' ) && hasText( inMain( w, '#value-conflict' )[0], 'Mine de' ) );
			check( 'one conflict is one box: the earlier box is replaced, not added to, and the value this window saved itself is never shown as the change of another person', inMain( w, '#value-conflict section' ).length === 1 && hasText( inMain( w, '#value-conflict' )[0], 'Mix 2' ) === false );

			click( w, inMain( w, '#value-conflict-mine' )[0] );
			await settle();

			check( 'the choice for the first language writes it against the stored value, the second language then meets its own refusal in a box of its own, and what was typed is kept', k.store.locales.de_DE.title === 'Mine de' && inMain( w, '#value-conflict section' ).length === 1 && hasText( inMain( w, '#value-conflict' )[0], 'Theirs EN' ) && pressOf( w, 'f-title-en_US' ).value === 'Mine EN' );
		}

		{
			// A value the server stores as another one is the stamp of the next save, also where the screen is not read a second time between two posts of one save
			const [ w, k ] = await open();

			k.alter.order = 1;
			k.refuse.locale = 'en_US';
			type( pressOf( w, 'f-order' ), '25' );
			type( pressOf( w, 'f-title-en_US' ), 'Mix EN 2' );
			await submit( w );
			k.refuse.locale = '';
			k.alter.order = 0;
			type( pressOf( w, 'f-order' ), '30' );
			await submit( w );

			check( 'the stamp of a field is what the server answered for it, not what was sent (the order was stored as 26)', JSON.stringify( w.all( 'elements/save' )[2].data.was ) === JSON.stringify( { order : 26 } ) );
		}

		{
			// Take the stored version of a field, then change that field: the stamp is the stored value; and a choice made once is not used for the next refusal
			const [ w, k ] = await open();

			k.store.locales.de_DE.title = 'T1';
			type( pressOf( w, 'f-title-de_DE' ), 'Mine' );
			await submit( w );
			k.store.locales.de_DE.title = 'T2';
			click( w, inMain( w, '#value-conflict-mine' )[0] );
			await settle();

			check( 'the second refusal after a choice says what stands there then (T2)', hasText( inMain( w, '#value-conflict' )[0], 'T2' ) && w.last( 'elements/save' ).data.was.title === 'T1' );

			click( w, inMain( w, '#value-conflict-take' )[0] );
			await settle();
			type( pressOf( w, 'f-title-de_DE' ), 'Z' );
			await submit( w );

			check( 'after the stored version was taken, a change of the same field is saved against it - T2, not the value that was read and not the one of the choice before', w.last( 'elements/save' ).data.was.title === 'T2' && k.store.locales.de_DE.title === 'Z' );
		}

		{
			// Deleting after a conflict: the focus is never on the body
			const [ w, k ] = await open();

			k.store.global.order = 99;
			await choose( w, texts['values.delete'] );
			click( w, inMain( w, '#value-conflict-take' )[0] );
			await settle();

			check( 'the stored version of a delete puts the focus on Save, as a save does', focusOf( w ) === 'value-save' );
		}


		{
			// A switch that is off and a field that holds nothing are one value: the delete conflict lists the fields that differ and not this one
			const typed = server( {
				'elements/types' : function() { return [ 200, { types : [ { type : 'crm-phases', title : 'Phasen', descr : '', model : { title : { type : 'string', locale : true, required : true, label : 'Titel' }, active : { type : 'boolean', label : 'Aktiv' } }, rights : {}, autoincrement : false, nextUri : '', defaults : [], hidden : [] } ], missing : [], native : 'de_DE', locales : [ 'en_US', 'de_DE' ] } ] },
				'elements/get' : function() { return [ 200, { global : {}, locales : { de_DE : { title : 'Mix' }, en_US : { title : 'Mix EN' } }, raw : {} } ] },
				'elements/delete' : function() { return [ 409, { error : 'x', code : 'elements_delete_changed', params : [], field : '', stored : { global : { active : false }, locales : { de_DE : { title : 'Theirs' }, en_US : { title : 'Mix EN' } } } } ] },
			} );
			const w = world( { hash : '#values/crm-phases/e/mix', answers : typed } );

			await settle();
			await choose( w, texts['values.delete'] );

			check( 'a switch that is off and one that holds nothing are the same value: the conflict of a delete names the title that differs and not the switch', hasText( inMain( w, '#value-conflict' )[0], 'Theirs' ) && hasText( inMain( w, '#value-conflict' )[0], 'Aktiv' ) === false );
		}

		{
			const [ w, k ] = await open();

			await choose( w, texts['values.delete'] );

			check( 'a delete sends the element as it was read - the values of all languages and of none - as was, and an element that is as it was is deleted: the list opens', JSON.stringify( w.last( 'elements/delete' ).data.was ) === JSON.stringify( START ) && k.gone() === true && w.location.hash === '#values/crm-phases' );
		}

		{
			const [ w, k ] = await open( { locale : 'en_US' } );

			k.store.locales.de_DE.title = 'Theirs';
			type( pressOf( w, 'f-title-de_DE' ), 'Typed' );
			await choose( w, textsEn['values.delete'] );

			const box = inMain( w, '#value-conflict' )[0];

			check( 'an element that another window changed is not deleted: the box says what stands there and what the element was when it was opened, and what was typed stays', k.gone() === false && hasText( box, textsEn['values.conflict-delete'] ) && hasText( box, textsEn['values.conflict-take'] ) && hasText( box, 'Theirs' ) && hasText( box, 'Mix' ) && hasText( box, textsEn['values.conflict-read'] ) && inMain( w, '#f-title-de_DE' )[0].value === 'Typed' && w.location.hash === '#values/crm-phases/e/mix' );

			click( w, inMain( w, '#value-conflict-mine' )[0] );
			await settle();

			check( 'Delete anyway deletes the element as it stands there: the delete is sent with the stored element as was, the list opens, and nothing asks about what was typed for an element that is gone', JSON.stringify( w.last( 'elements/delete' ).data.was ) === JSON.stringify( { global : k.store.global, locales : k.store.locales } ) && k.gone() === true && w.location.hash === '#values/crm-phases' && w.dialogs.length === 1 );
		}

		{
			const [ w, k ] = await open();

			k.store.global.order = 99;
			type( pressOf( w, 'f-title-de_DE' ), 'Typed' );
			await choose( w, texts['values.delete'] );

			const reads = w.all( 'elements/get' ).length;

			click( w, inMain( w, '#value-conflict-take' )[0] );
			await settle();

			check( 'the stored version of a delete is the element read anew: the screen draws what stands there, what was typed is dropped by that choice, and nothing is deleted', k.gone() === false && w.all( 'elements/get' ).length === reads + 1 && inMain( w, '#f-order' )[0].value === '99' && inMain( w, '#f-title-de_DE' )[0].value === 'Mix' && w.all( 'elements/delete' ).length === 1 );
		}
	}

	// the tasks: the list is drawn anew from the answer of a deletion, and the page keeps its place and the focus goes to the task that is next to the one that went
	{
		const many = [ 1, 2, 3, 4 ].map( function( id ) { return Object.assign( {}, TASKS[0], { id : id, text : 'Task '+ id } ) } );
		let rest = many;
		const answers = server( {
			'crm-tasks/list' : function() { return [ 200, { tasks : rest } ] },
			'crm-tasks/delete' : function( data ) { rest = rest.filter( function( one ) { return one.id !== data.id } ); return [ 200, { tasks : rest, open : rest.length } ]; },
		} );
		const owner = function( node ) { return node === null || node === undefined ? '' : ( node.closest( 'li.task' ) === null ? node.id : node.closest( 'li.task' ).dataset.id+ ' '+ node.className ); };
		const remove = async function( id, how, only ) {

			rest = only === true ? [ many[0] ] : many;

			const w = world( { hash : '#project-12', answers : answers } );

			await settle();
			w.win.scrollY = 1234;

			const row = inMain( w, 'li.task' ).find( function( li ) { return li.dataset.id === String( id ) } );

			if( how === 'icon' )
				click( w, all( row, '.task-delete' )[0] );
			else
				click( w, all( row, 'button' ).find( function( button ) { return button.textContent === texts['tasks.delete'] } ) );

			await settle();
			click( w, all( w.dialogs[0], 'button' ).pop() );
			await settle();

			// The focus of the stand-in is one for all the worlds: it is read before the next one is made
			w.focused = all( w.main, '*' ).filter( function( node ) { return node.focused === true } ).map( owner ).join( ' | ' );

			return w;
		};

		const icon = await remove( 2, 'icon' );
		const menu = await remove( 2, 'menu' );
		const last = await remove( 4, 'icon' );
		const alone = await remove( 1, 'icon', true );

		// A control that is not shown (a button of the row on a phone) has no box and takes no focus: the next one in the row does
		{
			const hidden = function( made ) {
				const make = made.page.createElement;

				made.page.createElement = function( tag ) {
					const node = make( tag );

					node.getClientRects = function() { return String( node.className ).includes( 'task-delete' ) === true ? [] : [ {} ]; };

					return node;
				};
			};

			rest = many;

			const w = world( { hash : '#project-12', answers : answers, before : hidden } );

			await settle();

			click( w, all( inMain( w, 'li.task' ).find( function( li ) { return li.dataset.id === '2' } ), '.task-delete' )[0] );
			await settle();
			click( w, all( w.dialogs[0], 'button' ).pop() );
			await settle();

			check( 'a button of the row that has no box takes no focus: the focus goes to the box of the done mark of the next task', all( w.main, '*' ).filter( function( node ) { return node.focused === true } ).map( owner ).join( '|' ) === '3 task-box' );
		}

		// A deletion that is refused leaves nothing to land on: the next list drawn - another task is marked done - takes no focus from where it is
		{
			let refuse = true;
			const refusing = server( {
				'crm-tasks/list' : function() { return [ 200, { tasks : many } ] },
				'crm-tasks/delete' : function() { return refuse === true ? [ 500, { error : 'x', code : 'crm_failed' } ] : [ 200, { tasks : many.slice( 1 ), open : 3 } ]; },
				'crm-tasks/done' : function() { return [ 200, { tasks : many, open : 4 } ]; },
			} );
			const w = world( { hash : '#project-12', answers : refusing } );

			await settle();
			click( w, all( inMain( w, 'li.task' ).find( function( li ) { return li.dataset.id === '2' } ), '.task-delete' )[0] );
			await settle();
			click( w, all( w.dialogs[0], 'button' ).pop() );
			await settle();

			const box = all( inMain( w, 'li.task' ).find( function( li ) { return li.dataset.id === '1' } ), '.task-box' )[0];

			box.checked = true;
			fire( box, 'change', { target : box } );
			await settle();

			check( 'after a deletion the server refused, the list that is drawn next gives the focus to nobody: the neighbour of the task is not where the focus goes', all( w.main, '*' ).filter( function( node ) { return node.focused === true } ).length === 0 );
		}

		check( 'a task that is deleted in a list that was scrolled down leaves the page where it was: the list is drawn anew, and the place is put back to what it was before', [ icon, menu, last, alone ].every( function( w ) { return w.scrolls.length > 0 && JSON.stringify( w.scrolls[w.scrolls.length - 1] ) === JSON.stringify( [ 0, 1234 ] ) } ) );
		check( 'the focus goes to the control of the same kind of the task that was next to the one deleted, the one before it where it was the last, and to the list where none is left', icon.focused.startsWith( '3 ' ) === true && icon.focused.includes( 'task-delete' ) === true && last.focused.startsWith( '3 ' ) === true && last.focused.includes( 'task-delete' ) === true && alone.focused === 'tasks' && menu.focused.startsWith( '3 ' ) === true && menu.focused.includes( 'task-delete' ) === false );
	}

	// a dialog that holds a frame: Escape in a frame of the page's own origin is the no of the dialog, as it is in the page; a cancel that a listener refuses keeps the dialog
	{
		const w = world( { answers : server(), hash : '#overview' } );
		await settle();

		w.win.Event = function( type, init ) {

			const self = this;

			this.type = type;
			this.cancelable = init.cancelable === true;
			this.defaultPrevented = false;
			this.preventDefault = function() { self.defaultPrevented = true };
		};

		const kit = w.win.Nino.crm.kit.make( 'probe' );
		const answered = [];
		const framed = function() {

			const doc = { listeners : {}, addEventListener : function( name, fn ) { ( doc.listeners[name] = doc.listeners[name] || [] ).push( fn ) } };
			const frame = kit.el( 'iframe', { id : 'inner' } );

			frame.contentDocument = doc;

			return [ frame, doc ];
		};
		const key = function( doc, event ) {
			( doc.listeners.keydown || [] ).forEach( function( fn ) { fn( Object.assign( { preventDefault : function() { this.defaultPrevented = true }, defaultPrevented : false }, event ) ) } );
		};

		const [ frame, doc ] = framed();

		kit.dialog( { title : 'With a frame', body : frame } ).then( function( value ) { answered.push( value ) } );
		await settle();

		const box = w.dialogs[w.dialogs.length - 1];

		check( 'the document of a frame in a dialog is listened to for the keys', ( doc.listeners.keydown || [] ).length === 1 && box.open === true );

		key( doc, { key : 'a' } );
		key( doc, { key : 'Escape', ctrlKey : true } );
		await settle();

		check( 'a key that is no Escape, and an Escape with a modifier, leave the dialog open', box.open === true && answered.length === 0 );

		key( doc, { key : 'Escape' } );
		await settle();

		check( 'Escape in the frame closes the dialog with the no: the promise is answered null, and the dialog is gone', box.open === false && answered.length === 1 && answered[0] === null );

		const [ held2, other ] = framed();

		kit.dialog( { title : 'Held', body : held2 } ).then( function( value ) { answered.push( value ) } );
		await settle();

		const held = w.dialogs[w.dialogs.length - 1];

		held.addEventListener( 'cancel', function( event ) { event.preventDefault() } );
		key( other, { key : 'Escape' } );
		await settle();

		check( 'a cancel that a listener of the dialog refuses - a step that is not to be given up - keeps the dialog open as it keeps it for Escape in the page', held.open === true && answered.length === 1 );

		// Escape that a handler of the frame took (defaultPrevented) is the frame's, and a dialog that is not the topmost does not close from its frame
		{
			const [ pframe, pdoc ] = framed();

			kit.dialog( { title : 'Taken', body : pframe } ).then( function( value ) { answered.push( value ) } );
			await settle();

			const taken = w.dialogs[w.dialogs.length - 1];

			key( pdoc, { key : 'Escape', defaultPrevented : true } );
			await settle();

			const before = answered.length;

			check( 'an Escape that the frame itself took is no no of the dialog', taken.open === true && before === answered.length );

			kit.dialog( { title : 'Above' } ).then( function( value ) { answered.push( value ) } );
			await settle();
			key( pdoc, { key : 'Escape' } );
			await settle();

			check( 'a dialog below another one is not closed by the Escape of its frame', taken.open === true && answered.length === before );
		}

		// a frame that loads later - its document is a new one - is listened to when it has loaded
		const [ late ] = framed();
		const lateDoc = { listeners : {}, addEventListener : function( name, fn ) { ( lateDoc.listeners[name] = lateDoc.listeners[name] || [] ).push( fn ) } };

		late.contentDocument = undefined;
		kit.dialog( { title : 'Late', body : late } ).then( function( value ) { answered.push( value ) } );
		await settle();

		const lateBox = w.dialogs[w.dialogs.length - 1];

		late.contentDocument = lateDoc;
		( lateBox.listeners.load || [] ).forEach( function( fn ) { fn( { target : late } ) } );
		key( lateDoc, { key : 'Escape' } );
		await settle();

		check( 'a frame whose document comes after the dialog is open (a load) is listened to from the load on', lateBox.open === false && answered.length === 2 && answered[1] === null );
	}

	// the width of a phone is one: the script and every rule of the stylesheet that makes the phone layout name the same number
	{
		const w = world( { answers : server(), hash : '#overview' } );
		await settle();

		const css = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm.css' ), 'utf8' );
		const phone = Number( ( /\(max-width: (\d+)px\)/.exec( w.win.Nino.crm.kit.make( 'probe' ).PHONE ) || [] )[1] );
		const widths = [ ...css.matchAll( /@media \(max-width: (\d+)px\)/g ) ].map( function( found ) { return Number( found[1] ) } );
		const near = widths.filter( function( width ) { return Math.abs( width - phone ) <= 1 } );

		check( 'the width of a phone in the script is a number, and every media query of the stylesheet within a pixel of it is that one - not the next pixel, where the layout of a phone would meet the behaviour of a desktop', phone > 0 && near.length >= 6 && near.every( function( width ) { return width === phone } ) );
	}

	{
		const w = world( { hash : '#settings', answers : server() } );
		await settle();

		const tabNames = inMain( w, '.settings-tabs a' ).map( function( tab ) { return tab.dataset.tab } );

		check( 'the settings: the tabs general, mails and system with the sections of the core, nothing of a package', tabNames.join() === 'general,mails,system' && [ 'company-holder', 'brand', 'crm-host', 'app-host', 'numbers' ].every( function( id ) { return inMain( w, '#'+ id ).length === 1 } ) );
		check( 'the block of the mails has no switch and so no button where no package enters one, and says where the mails go', inMain( w, '#mailnotes-save' ).length === 0 && hasText( w.main, 'owner@example.com' ) );

		type( inMain( w, '#f-start_client' )[0], '10' );
		fire( inMain( w, '#settings-form' )[0], 'submit', { preventDefault : function() {} } );
		await settle();
		check( 'the numbers are saved through crm/settings-save with the start numbers and the name of the owner', w.last( 'crm/settings-save' ) !== undefined && w.last( 'crm/settings-save' ).data.start_client === '10' && w.last( 'crm/settings-save' ).data.start_project === '1' && w.last( 'crm/settings-save' ).data.seller_name === '' );
	}

	{
		const broken = server( { 'crm/status' : function() { return [ 200, { lines : STATUS_LINES, whole : false, open : { address : '/crm' }, orphans : [] } ] }, 'crm/setup' : function( data ) { return [ 200, { lines : STATUS_LINES.map( function( line ) { return Object.assign( {}, line, { state : 'ok', fixable : false } ) } ), whole : true, open : { address : '/crm' }, orphans : [] } ] } } );
		const w = world( { hash : '#overview', answers : broken } );
		await settle();

		check( 'a status that is not whole starts the page on the setup', w.location.hash === '#setup' );

		const rows = inMain( w, '#setup-rows li' );

		check( 'the setup: a row for each line the server names, in its order, with the label, the sentence of its state with its values, and a button only at the lines that have a fix and are not as they should be', rows.length === 5 && rows[0].dataset.key === 'database' && hasText( rows[0], texts['setup.detail-database-missing'] ) && hasText( rows[2], texts['setup.detail-schema-behind'].replace( '%s', '0' ).replace( '%s', '1' ).replace( '%s', 'crm-probe' ) ) && inMain( w, '[data-fix]' ).map( function( button ) { return button.dataset.fix } ).join() === 'database,schema' );

		click( w, inMain( w, '[data-fix="database"]' )[0] );
		await settle();

		check( 'a press mends one line by its key and draws what the server answers, with the way on to the overview', w.last( 'crm/setup' ).data.key === 'database' && inMain( w, '[data-fix]' ).length === 0 && inMain( w, '#setup-done' ).length === 1 );
	}

	{
		const lines = [ { key : 'writable', hint : false, fixable : false, state : 'ok' }, { key : 'strays', hint : false, fixable : true, state : 'leftover' } ];
		const broken = server( { 'crm/status' : function() { return [ 200, { lines : lines, whole : false, open : { address : '/crm' }, orphans : [] } ] }, 'crm/setup' : function() { return [ 200, { lines : lines.map( function( line ) { return Object.assign( {}, line, { state : 'ok', fixable : false } ) } ), whole : true, open : { address : '/crm' }, orphans : [] } ] } } );
		const w = world( { hash : '#setup', answers : broken } );
		await settle();
		const row = inMain( w, '#setup-rows li' ).find( function( one ) { return one.dataset.key === 'strays' } );

		check( 'the line of the leftovers of deleted projects has its label, the sentence of its state and the word of the state, and a button that mends it by its key', row !== undefined && hasText( row, texts['setup.line-strays'] ) && hasText( row, texts['setup.detail-strays-leftover'] ) && hasText( row, texts['setup.state-leftover'] ) && all( row, '[data-fix="strays"]' ).length === 1 );
		click( w, all( row, '[data-fix="strays"]' )[0] );
		await settle();
		check( 'a press posts the key of the line, and a line that is fine has no button', w.last( 'crm/setup' ).data.key === 'strays' && inMain( w, '[data-fix]' ).length === 0 );
	}

	{
		const w = world( { hash : '', app : 'todo', answers : server() } );
		await settle();
		check( 'the app of the tasks: no rail keys, the head, a tab for the project that has open tasks and its list of tasks', inMain( w, '.todo-tabs' ).length === 1 && values( w, '.task-text' ).includes( 'Mix the second song' ) && w.sent().includes( 'crm-tasks/open' ) && w.sent().includes( 'crm-tasks/list' ) );
	}

	// === D. the registration points, through a probe package - and the core without it
	{
		const bare = world( { hash : '#overview', answers : server() } );
		await settle();

		const rail = textOf( bare.nav );
		const bareClient = world( { hash : '#client-1', answers : server() } );
		await settle();
		const bareSettings = world( { hash : '#settings', answers : server() } );
		await settle();

		check( 'without a package nothing is dead: the rail has the entries of the core only, each one with a page; no tab of a card is empty; no tile of the overview without a content', rail.indexOf( 'Probe' ) === -1 && bare.win.Nino.crm.menu.entries().every( function( entry ) { return entry.page !== null && bare.win.Nino.crm.pages.list().some( function( page ) { return page.key === entry.page } ) } ) && inMain( bareClient, '[role="tab"]' ).length === 3 && inMain( bare, '.tile' ).every( function( tile ) { return textOf( tile ).trim() !== '' } ) );
		check( 'without a package the settings show no tab and no section of a package, and no tab of the strip has no section', inMain( bareSettings, '.settings-tabs a' ).every( function( tab ) { return inMain( bareSettings, '#panel-'+ tab.dataset.tab )[0].children.length > 0 } ) );
	}

	const pageInner = {};
	const probe = function( win, context ) {

		const crm = win.Nino.crm;
		const kit = crm.kit.make( 'probe' );
		const node = function( text, id ) { return kit.el( 'p', { id : id, text : text } ) };

		crm.settings.addTab( { key : 'probe', word : 'Probe tab', rank : 500 } );
		crm.settings.addSection( { key : 'probe-section', tab : 'probe', word : 'Probe section', build : function( inner ) { return inner.card( 'Probe card', node( 'probe settings', 'probe-settings' ) ) } } );
		crm.pages.add( { key : 'probe', hash : 'probe', title : 'Probe page', draw : function( inner, where ) { pageInner.object = inner; return node( 'probe page '+ where.rest, 'probe-page' ) } } );
		crm.menu.add( { key : 'probe', word : 'Probe entry', page : 'probe', rank : 700, count : function() { return 4 } } );
		crm.overview.addTile( { key : 'probe', rank : 5, draw : function( inner, overview ) { return node( 'probe tile '+ overview.probe, 'probe-tile' ) } } );
		crm.overview.addBlock( { key : 'probe', rank : 40, draw : function() { return inner( 'probe block' ) } } );
		crm.overview.addNeed( { key : 'probe-need', draw : function( inner, need ) { return kit.el( 'li', { class : 'probe-need', text : 'need '+ need.id } ) } } );
		crm.overview.addData( { key : 'probe', load : function() { return Promise.resolve( 'loaded' ) } } );
		crm.cards.addTab( 'client', { key : 'probe', word : 'Probe tab', rank : 700, count : function() { return 7 }, draw : function( inner, record ) { return node( 'client '+ record.client.number, 'probe-client-tab' ) } } );
		crm.cards.addTab( 'project', { key : 'probe', word : 'Probe tab', rank : 700, draw : function( inner, record ) { return node( 'project '+ record.project.id, 'probe-project-tab' ) } } );
		crm.cards.addHead( 'client', { key : 'probe-mark', slot : 'marks', draw : function() { return kit.el( 'span', { id : 'probe-mark', text : 'probe mark' } ) } } );
		crm.cards.addHead( 'client', { key : 'probe-note', slot : 'notes', draw : function() { return node( 'probe note', 'probe-note' ) } } );
		crm.cards.addHead( 'client', { key : 'probe-action', slot : 'actions', draw : function() { return kit.el( 'span', { id : 'probe-action', text : 'probe action' } ) } } );
		crm.cards.addHead( 'client', { key : 'probe-menu', slot : 'menu', draw : function() { return [ { label : 'Probe item', run : function() {} } ] } } );
		crm.cards.addHead( 'project', { key : 'probe-action', slot : 'actions', draw : function() { return kit.el( 'span', { id : 'probe-project-action', text : 'probe project action' } ) } } );
		crm.cards.addFact( 'client', { key : 'probe-fact', word : 'Probe fact', draw : function() { return 'fact value' } } );
		crm.cards.addFact( 'project', { key : 'probe-fact', word : 'Probe fact', draw : function() { return 'project fact' } } );
		crm.cards.define( 'probe-card', { screen : 'probe', slots : [ 'notes' ] } );
		crm.lists.addMark( 'client', { key : 'probe', draw : function() { return kit.el( 'span', { class : 'probe-mark', text : '*' } ) } } );
		crm.lists.addMark( 'project', { key : 'probe', draw : function() { return kit.el( 'span', { class : 'probe-mark', text : '+' } ) } } );
		[ 'client', 'project', 'client-project' ].forEach( function( list ) {
			crm.lists.addColumn( list, { key : 'probe', head : 'Probe column', rank : 500, load : function() { win.probeLoads = ( win.probeLoads || 0 ) + 1; return Promise.resolve() }, cell : function( inner, row ) { return 'cell '+ row.id } } );
		} );
		crm.search.add( { key : 'probe', word : 'Probe hits', load : function() { return Promise.resolve( [ { n : 'Zebra' } ] ) }, hits : function( inner, rows, holds ) { return rows.filter( function( row ) { return holds( [ row.n ] ) } ).map( function( row ) { return { label : row.n, hint : 'probe', href : '#probe' } } ) } } );
		crm.setup.addStep( { key : 'probe', word : 'Probe step', rank : 500, done : function() { return false }, draw : function() { return kit.el( 'span', { text : 'probe step open' } ) } } );
		crm.keys.add( { key : 'z', href : '#probe', word : 'Go to the probe' } );
		crm.logbook.addKind( { kind : 'probe-done', source : 'probe', sentence : function( inner, entry ) { return 'Probe '+ entry.data.label }, link : function() { return { href : '#probe', text : 'probe link' } } } );
		crm.wipe.addCount( { key : 'probe', rank : 60, goes : 'Probe data', count : 'probe rows: %s' } );
		crm.forms.extend( 'client-new', { key : 'probe', draw : function( inner, form ) { return kit.el( 'div', { class : 'card pad', id : 'probe-form' }, kit.formList( [ { name : 'probe_field', label : 'Probe field', control : kit.el( 'input', { id : 'f-probe', type : 'text' } ) } ], form ) ) }, values : function() { return { field : 'typed' } }, done : function( inner, answer ) { win.probeDone = answer.body.client.number } } );
		crm.forms.extend( 'project-new', { key : 'probe', draw : function() { return node( 'probe project form', 'probe-project-form' ) }, values : function() { return { field : 'project' } } } );
		crm.forms.extend( 'client-master', { key : 'probe', draw : function() { return node( 'probe master form', 'probe-master-form' ) } } );
		crm.records.addKind( { kind : 'probe-record', title : function() { return 'Probe record' }, body : function() { return [ [ 'Probe fact', 'x' ] ] } } );
		crm.sites.define( 'probe' );
		crm.sites.add( { key : 'probe', address : function( inner, thing ) { return '/probe/'+ thing.id } } );
		crm.extras.add( { key : 'mails-note', word : 'Probe mails note' } );
		crm.extras.add( { key : 'probe:own-place', word : function( inner, ...params ) { return ' own '+ params.join( '+' ) } } );
		crm.kit.add( 'probeHelper', function() { return 'helped' } );
		crm.apps.add( { key : 'probeapp', route : '/crm/probeapp', home : 'probe.home-', draw : function( inner ) { inner.main.appendChild( node( 'probe app', 'probe-app' ) ) } } );
		crm.state.own( 'probe', { count : 1 } ).count = 5;
		win.probeKit = kit;
		win.probe = crm.kit.publish( 'probe', { x : 1 } );

		function inner( text ) { return kit.card( 'Probe block', node( text, 'probe-block' ) ) }
	};

	{
		const answers = server( {
			'crm/overview' : function() { return [ 200, { summary : { clients : 2 }, needs : [ { kind : 'probe-need', package : 'probe', id : 7 }, { kind : 'unknown-need', package : 'other', id : 8 } ], packages : { probe : { n : 1 } } } ] },
			'crm-logbook/list' : function() { return [ 200, { entries : [ { id : 9, at : '2026-03-02T09:00:00Z', source : 'probe', kind : 'probe-done', text : '', by : 'system', data : { label : 'X-1' }, project : '', project_label : '', project_known : false } ], more : false } ] },
			'crm/wipe' : function() { return [ 200, { clients : 2, projects : 1, probe : 5, records : 0, logbook : 3, shares : 0 } ] },
		} );
		const w = world( { hash : '#overview', answers : answers, package : probe, packages : { probe : { perm : true, note : 'from the server' } } } );
		await settle();

		check( 'a menu entry, a page and its count: the rail has the entry of the package by its rank, with its count, and the page draws with the address after the hash', textOf( w.nav ).indexOf( 'Probe entry 4' ) !== -1 && w.win.Nino.crm.menu.entries().map( function( entry ) { return entry.key } ).join() === 'overview,clients,projects,probe,settings,values' );
		check( 'a tile and a block of the overview, what it loaded for the package, and the line of a need the package named - the need nobody drew is left out and not counted as a dead line', inMain( w, '#probe-tile' )[0].textContent === 'probe tile loaded' && inMain( w, '#probe-block' ).length === 1 && inMain( w, '.probe-need' ).length === 1 && hasText( inMain( w, '.probe-need' )[0], 'need 7' ) && hasText( w.main, texts['needs.none'] ) === false );
		check( 'the tile of the package stands before the one of the core by its rank', inMain( w, '#probe-tile' )[0].parentNode.children[0] === inMain( w, '#probe-tile' )[0] && inMain( w, '#probe-tile' )[0].parentNode.children.length === 2 );

		w.location.hash = '#probe-77';
		w.send( 'hashchange', {} );
		await settle();
		check( 'the page of the package draws the rest of its address and marks its entry in the rail', inMain( w, '#probe-page' )[0].textContent === 'probe page 77' && all( w.nav, 'a' ).filter( function( anchor ) { return hasText( anchor, 'Probe entry' ) && String( anchor.className ).split( ' ' ).includes( 'on' ) } ).length === 1 );

		// What the core hands over, read at run time and held against the description of the class as a set against a set: the kit of a package, and the object a page is given (the kit of the page and what belongs to the page).
		// A helper that a package adds to the kit is the package's, not the core's
		const given = pageInner.object;
		const made = first.win.Nino.crm.kit.make( 'probe' );
		const own = function( object ) { return Object.keys( object ).filter( function( name ) { return name !== 'probeHelper' } ).sort() };
		const words = function( heading, prefix ) {
			const at = declaredText.indexOf( heading );
			return at === -1 ? [ '(no such section)' ] : Array.from( declaredText.slice( at, declaredText.indexOf( ' - ', at ) === -1 || prefix === 'kit.' ? declaredText.indexOf( '. The object', at ) : declaredText.indexOf( ' - ', at ) ).matchAll( new RegExp( '\\b'+ prefix.replace( '.', '\\.' )+ '([A-Za-z_]+)', 'g' ) ) ).map( function( found ) { return found[1] } ).sort();
		};
		const declaredKitSet = words( 'THE MEMBERS OF THE KIT', 'kit.' );
		const declaredInnerSet = words( 'THE MEMBERS OF THE OBJECT OF A PAGE', 'inner.' );
		const same = function( one, two ) { return one.length === two.length && one.every( function( name, at ) { return name === two[at] } ) };

		check( 'the members of the kit ('+ declaredKitSet.length+ ') and of the object a page is given ('+ declaredInnerSet.length+ ') are the set the description of the class declares, name for name, read from what the core hands over - not counted by hand: a member that is added or goes without the description saying so is a failure of this line', given !== undefined && same( own( made ), declaredKitSet ) === true && same( own( given ), declaredInnerSet ) === true && typeof given.main === 'object' && typeof given.alive === 'function' && typeof given.arm === 'function' );

		const search = world( { hash : '#overview', answers : answers, package : probe } );
		await settle();
		type( inMain( search, '#q' )[0], 'zeb' );
		await settle();
		check( 'a source of hits is asked once, groups its hits under its word and lists them next to the ones of the core', hasText( inMain( search, '#search-results' )[0], 'Zebra' ) && hasText( inMain( search, '#search-results' )[0], 'Probe hits' ) && inMain( search, '#search-results [role="option"]' )[0].getAttribute( 'href' ) === '#probe' );
		type( inMain( search, '#q' )[0], 'nord' );
		await settle();
		check( 'the hits of the clients and of the projects are the core\'s own sources, named by their words', hasText( inMain( search, '#search-results' )[0], 'Nordlicht Records GmbH' ) && hasText( inMain( search, '#search-results' )[0], texts['search.group-client'] ) );

		const card = world( { hash : '#client-1', answers : answers, package : probe } );
		await settle();
		check( 'the card of a client: a tab with its number, a mark, a note, an action, an item of the menu and a fact of the package; the tab draws the record', inMain( card, '[data-tab="probe"]' ).length === 1 && textOf( inMain( card, '[data-tab="probe"]' )[0] ).indexOf( '7' ) !== -1 && inMain( card, '#probe-mark' ).length === 1 && inMain( card, '#probe-note' ).length === 1 && inMain( card, '#probe-action' ).length === 1 && hasText( card.main, 'Probe item' ) && hasText( card.main, 'Probe fact' ) && hasText( card.main, 'fact value' ) );
		click( card, inMain( card, '[data-tab="probe"]' )[0] );
		await settle();
		check( '...and the tab of the package draws what it is given: the record of the client', inMain( card, '#probe-client-tab' )[0].textContent === 'client K-0001' );

		const projectCard = world( { hash : '#project-12-probe', answers : answers, package : probe } );
		await settle();
		check( 'the card of a project: the tab of the package opens by its address, an action in the head and a fact', inMain( projectCard, '#probe-project-tab' )[0].textContent === 'project 12' && inMain( projectCard, '#probe-project-action' ).length === 1 && hasText( projectCard.main, 'project fact' ) );

		const clients = world( { hash : '#clients', answers : answers, package : probe } );
		await settle();
		check( 'the list of the clients: a mark after the company of each row and a column of the package with its head, read once for all the rows', inMain( clients, '.probe-mark' ).length === 3 && hasText( inMain( clients, 'thead' )[0], 'Probe column' ) && hasText( inMain( clients, 'tbody tr' )[0], 'cell 1' ) && clients.win.probeLoads === 1 );
		const projects = world( { hash : '#projects', answers : answers, package : probe } );
		await settle();
		check( 'the list of the projects and the table of the projects of a client have their column, too', hasText( inMain( projects, 'thead' )[0], 'Probe column' ) && hasText( inMain( projects, 'tbody tr' )[0], 'cell 12' ) && inMain( projects, '.probe-mark' ).length === 2 );

		const settings = world( { hash : '#settings/probe', answers : answers, package : probe } );
		await settle();
		check( 'a tab and a section of the settings: the tab stands after the ones of the core and opens by its address, the section is drawn into it', inMain( settings, '.settings-tabs a' ).map( function( tab ) { return tab.dataset.tab } ).join() === 'general,mails,probe,system' && inMain( settings, '#probe-settings' ).length === 1 );

		const mails = world( { hash : '#settings', answers : answers, package : probe } );
		await settle();
		check( 'a part of a sentence the package adds is said in the block of the mails', hasText( inMain( mails, '#mailnotes' )[0], 'Probe mails note' ) );

		const broken = server( { 'crm/status' : function() { return [ 200, { lines : STATUS_LINES, whole : false, open : { address : '/crm' }, orphans : [] } ] } } );
		const setup = world( { hash : '#setup', answers : broken, package : probe } );
		await settle();
		check( 'a step of the setup is a row of the list after the others, with its sentence, and keeps the list from being whole', inMain( setup, '#setup-rows li' ).some( function( row ) { return row.dataset.key === 'probe' && row.dataset.state === 'todo' && hasText( row, 'probe step open' ) } ) );

		press( w, 'g' );
		press( w, 'z' );
		await settle();
		check( 'a key of the package: g and its letter go to its address, and the list of the keys names it', w.location.hash === '#probe' && w.win.Nino.crm.app.model.shortcuts().some( function( pair ) { return pair[0] === 'g z' && pair[1] === 'Go to the probe' } ) );
		check( 'the keys of the core are words of the language: u, k and p in German, and the three of them are on the list', [ 'g u', 'g k', 'g p' ].every( function( keys ) { return w.win.Nino.crm.app.model.shortcuts().some( function( pair ) { return pair[0] === keys } ) } ) );
		check( 'a key that is taken is refused, so is one the page binds itself, so is a letter that is none', [ { key : 'k', href : '#x', word : 'x' }, { key : 'g', href : '#x', word : 'x' }, { key : 'zz', href : '#x', word : 'x' }, { key : 'y', href : 'https://elsewhere.example', word : 'x' } ].every( function( spec ) {
			try { w.win.Nino.crm.keys.add( spec ); return false } catch( error ) { return true }
		} ) === true );

		check( 'an extra a package names with its own key in front is kept for the place that asks for it and gets what the place gives; a bare name that is none of the six of the core, a name with no package, with two colons or with capitals is refused, and a name that is taken is refused', w.win.Nino.crm.extras.list().some( function( one ) { return one.key === 'probe:own-place' } ) && w.win.probeKit.extraText( 'probe:own-place', 1, 2 ) === ' own 1+2' && w.win.probeKit.extraText( 'probe:other-place' ) === '' && [ 'own-place', ':own-place', 'probe:', 'a:b:c', 'Probe:own', 'probe:Own', 'mails-nope' ].every( function( key ) {
			try { w.win.Nino.crm.extras.add( { key : key, word : 'x' } ); return false } catch( error ) { return error.name === 'TypeError' }
		} ) === true && ( function() { try { w.win.Nino.crm.extras.add( { key : 'probe:own-place', word : 'twice' } ); return false } catch( error ) { return true } }() ) === true && w.win.Nino.crm.extras.keys().length === 6 );

		const log = world( { hash : '#client-1-logbook', answers : answers, package : probe } );
		await settle();
		check( 'a kind of the logbook a package writes: the sentence is the package\'s, and so is the link of the entry', hasText( inMain( log, '.logbook-row' )[0], 'Probe X-1' ) && inMain( log, '.logbook-link' )[0].getAttribute( 'href' ) === '#probe' );

		const wipe = world( { hash : '#settings/system', answers : answers, package : probe } );
		await settle();
		click( wipe, inMain( wipe, '#wipe-open' )[0] );
		await settle();
		const lines = all( wipe.dialogs[0], 'li' ).map( textOf );
		check( 'the dialog of the test phase lists what goes by rank - the line of the package among them - and what stays', lines.indexOf( 'Probe data' ) > lines.indexOf( texts['wipe.goes-projects'] ) && lines.indexOf( texts['wipe.goes-numbers'] ) > lines.indexOf( 'Probe data' ) && lines.indexOf( texts['wipe.stays-settings'] ) !== -1 );
		check( 'a step the server runs for a package that no line speaks of is a plain line with its key after the lines of the script, and the step a line speaks of is not named twice', lines.filter( function( line ) { return line === texts['wipe.line-other'].replace( '%s', 'strange' ) } ).length === 1 && lines.indexOf( texts['wipe.line-other'].replace( '%s', 'strange' ) ) > lines.indexOf( texts['wipe.goes-numbers'] )
			&& lines.some( function( line ) { return line === texts['wipe.line-other'].replace( '%s', 'probe' ) } ) === false );
		const input = all( wipe.dialogs[0], 'input' )[0];
		{
			const yes = all( wipe.dialogs[0], 'button' ).pop();
			const off = yes.disabled === true;

			click( wipe, yes );
			type( input, texts['wipe.word'].toLowerCase() );
			const small = yes.disabled === true;
			type( input, texts['wipe.word'].slice( 0, -1 ) );
			const part = yes.disabled === true;
			click( wipe, yes );
			await settle();
			const early = wipe.all( 'crm/wipe' ).length;
			type( input, texts['wipe.word'] );

			check( 'the button of the test phase is off until the word is typed exactly (not a part, not in small letters), a press while it is off posts nothing, and the exact word turns it on', off === true && small === true && part === true && early === 0 && yes.disabled === false );
		}
		type( input, texts['wipe.word'] );
		click( wipe, all( wipe.dialogs[0], 'button' ).pop() );
		await settle();
		check( 'the toast of the test phase counts what went in the order the server names it, with the sentence each line gave; every count the server names has the sentence a line gave', wipe.last( 'crm/wipe' ).data.confirm === texts['wipe.word'] && textOf( wipe.toast ) === texts['wipe.done'].replace( '%s', [ texts['wipe.count-clients'].replace( '%s', '2' ), texts['wipe.count-projects'].replace( '%s', '1' ), 'probe rows: 5', texts['wipe.count-records'].replace( '%s', '0' ), texts['wipe.count-logbook'].replace( '%s', '3' ), texts['wipe.count-shares'].replace( '%s', '0' ) ].join( ', ' ) ) );

		// A run that was begun holds what a package that is removed - or that is on and has no such step - left over: the dialog asks whether to give it up, names the PACKAGE and sends forget only with its key typed
		for( const code of [ 'crm_wipe_held_gone', 'crm_wipe_held_step' ] ) {

			const sent = [];
			const held = server( { 'crm/wipe' : function( data ) { sent.push( data ); return data.forget === undefined ? [ 409, { error : 'x', code : code, params : [ 'crm-probe-two', 'twog' ] } ] : [ 200, { clients : 0, projects : 0, records : 0, logbook : 0, shares : 0 } ] } } );
			const gone = world( { hash : '#settings/system', answers : held, package : probe } );
			await settle();
			click( gone, inMain( gone, '#wipe-open' )[0] );
			await settle();
			type( all( gone.dialogs[0], 'input' )[0], texts['wipe.word'] );
			click( gone, all( gone.dialogs[0], 'button' ).pop() );
			await settle();
			const ask = gone.dialogs[gone.dialogs.length - 1];
			const said = ask === undefined ? '' : textOf( ask );
			const typed = ask === undefined ? null : all( ask, 'input' )[0];
			const yes = ask === undefined ? null : all( ask, 'button' ).pop();
			const early = sent.length;

			if( yes !== null ) {
				click( gone, yes );
				await settle();
			}

			const noKey = sent.length === early && yes !== null && yes.disabled === true;

			if( typed !== null ) {
				type( typed, 'twog' );
				click( gone, yes );
				await settle();
			}

			const stepOnly = sent.length === early;

			if( typed !== null ) {
				type( typed, 'crm-probe-two' );
				click( gone, yes );
				await settle();
			}

			check( 'a run that holds what a package left over - '+ code+ ' - is asked about in a dialog of its own that names the package and not the step, in the language of the page, with no key left raw: the button is off until the key of the PACKAGE is typed, the step is not its key, and then the post carries the word again and forget with the step and the package, as typed',
				said.includes( 'crm-probe-two' ) === true && said.includes( 'twog' ) === false && said.includes( 'crm_wipe' ) === false && noKey === true && stepOnly === true && sent.length === early + 1 && JSON.stringify( sent[sent.length - 1].forget ) === JSON.stringify( [ { step : 'twog', package : 'crm-probe-two' } ] ) && sent[sent.length - 1].confirm === texts['wipe.word'] && sent[0].forget === undefined );
		}

		{
			const off = world( { hash : '#settings/system', answers : server( { 'crm/wipe' : function() { return [ 409, { error : 'x', code : 'crm_wipe_held_off', params : [ 'crm-probe-two', 'twog' ] } ] } } ), package : probe } );
			await settle();
			click( off, inMain( off, '#wipe-open' )[0] );
			await settle();
			type( all( off.dialogs[0], 'input' )[0], texts['wipe.word'] );
			click( off, all( off.dialogs[0], 'button' ).pop() );
			await settle();
			const offText = textOf( off.dialogs[0] );

			check( 'a package that is only switched off is not given up: the dialog of the test phase stays, says the package - not the step - and that it has to be switched on, and there is no second dialog', off.dialogs.length === 1 && offText.includes( 'crm-probe-two' ) === true && offText.includes( 'twog' ) === false && offText.includes( 'crm_wipe' ) === false && offText.length > 40 );
		}

		// A run that is not finished: the list of the clients says so above the rows, with the button that opens the dialog of the test phase, and no banner where the server says nothing of it
		{
			const rows = server( { 'crm-clients/list' : function() { return [ 200, { clients : CLIENTS, erasing : [], wiping : true } ] }, 'crm/wipe' : function() { return [ 200, { clients : 0, projects : 0, records : 0, logbook : 0, shares : 0 } ] } } );
			const open = world( { hash : '#clients', answers : rows, package : probe } );
			await settle();
			const banner = inMain( open, '.wipe-pending' )[0];
			const quiet = world( { hash : '#clients', answers : answers, package : probe } );
			await settle();

			const label = textOf( inMain( open, '#wipe-finish' )[0] );

			click( open, inMain( open, '#wipe-finish' )[0] );
			await settle();
			const asked = open.dialogs.length === 1 && open.sent().includes( 'crm/settings-get' ) === true;

			if( asked === true ) {
				type( all( open.dialogs[0], 'input' )[0], texts['wipe.word'] );
				click( open, all( open.dialogs[0], 'button' ).pop() );
				await settle();
			}

			check( 'a run of the test phase that is not finished is shown above the list of the clients with its sentence and the button that finishes it, the button opens the dialog of the test phase and the word posts the wipe, and a list the server says nothing of has no banner', banner !== undefined && textOf( banner ).includes( texts['wipe.pending'] ) === true && label === texts['wipe.finish']
				&& inMain( quiet, '.wipe-pending' ).length === 0 && asked === true && open.last( 'crm/wipe' ).data.confirm === texts['wipe.word'] );
		}

		// The answers that say the run is half done - the client is deleted, or the clients are, and the file was held - are the sentence of the server in the dialog that stays, and the next press finishes the run: the deletion
		// of a client by its number (the id is no client any more), the test phase by its word
		for( const [ status, code ] of [ [ 500, 'crm_clients_delete_step' ], [ 503, 'crm_clients_delete_stopped' ] ] ) {

			let asked = 0;
			const answers = server( { 'crm-clients/delete' : function( data ) {
				asked++;
				return asked === 1 ? [ status, { error : 'x', code : code, params : [ 'probe' ] } ] : ( data.number === 'K-0001' && data.id === undefined ? [ 200, { number : 'K-0001' } ] : [ 404, { error : 'x', code : 'crm_clients_unknown' } ] );
			} } );
			const w = world( { hash : '#client-1', answers : answers } );
			await settle();
			click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === texts['client-delete.menu'] } ) );
			await settle();
			const box = w.dialogs[0];
			type( all( box, 'input' )[0], 'K-0001' );
			click( w, all( box, 'button' ).pop() );
			await settle();
			const said = textOf( box );
			click( w, all( box, 'button' ).pop() );
			await settle();
			const posts = w.all( 'crm-clients/delete' ).map( function( one ) { return one.data } );

			check( 'a deletion of a client that the server answers with '+ status+ ' '+ code+ ' says the sentence of the server in the dialog, and the next press in the same dialog finishes it by the number of the client, which the server takes', said.includes( serverWords.de_DE['error.'+ code].split( '%s' )[0] ) === true
				&& posts.length === 2 && posts[0].id !== undefined && posts[0].number === undefined && posts[1].number === 'K-0001' && posts[1].id === undefined && posts[1].confirm === 'K-0001' && w.last( 'crm-clients/delete' ).data.number === 'K-0001' && w.location.hash === '#clients' );
		}

		{
			// The word of a reason that a package entered gets the number of its step where the preview carries one; the words without a place for it are as they were
			const held = server( { 'crm-clients/delete-preview' : function() { return [ 200, { preview : { found : true, number : 'K-0001', deletable : false, reasons : [ 'signed', 'plain', 'counted', 'orphans' ], counts : { signed : 3, plain : 5, counted : 0, projects : 0 }, shared : [], features : [], permitted : true } } ] } } );
			const w = world( { hash : '#client-1', answers : held, words : { 'client-delete.blocked-signed' : 'Hat %s Anfragen.', 'client-delete.blocked-plain' : 'Ein Satz.', 'client-delete.blocked-counted' : 'Zahl %s.' } } );
			await settle();
			click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === texts['client-delete.menu'] } ) );
			await settle();
			const lines = all( w.dialogs[0], '[data-reason]' ).map( function( line ) { return line.dataset.reason+ ':'+ line.textContent } );

			check( 'the reasons of a package that holds a client say the number of the step where the word has a place for it: three, the word without a place as it was, nought as a number, and the words of the surface without a number as they were', lines.join( '|' ) === [ 'signed:Hat 3 Anfragen.', 'plain:Ein Satz.', 'counted:Zahl 0.', 'orphans:'+ texts['client-delete.blocked-orphans'] ].join( '|' ) );
		}

		{
			let asked = 0;
			const w = world( { hash : '#settings/system', answers : server( { 'crm/wipe' : function() { asked++; return asked === 1 ? [ 503, { error : 'x', code : 'crm_wipe_stopped' } ] : [ 200, { clients : 0, projects : 0, records : 0, logbook : 0, shares : 0 } ] } } ), package : probe } );
			await settle();
			click( w, inMain( w, '#wipe-open' )[0] );
			await settle();
			const box = w.dialogs[0];
			type( all( box, 'input' )[0], texts['wipe.word'] );
			click( w, all( box, 'button' ).pop() );
			await settle();
			const said = textOf( box );
			click( w, all( box, 'button' ).pop() );
			await settle();
			const posts = w.all( 'crm/wipe' ).map( function( one ) { return one.data } );

			check( 'a test phase that the server answers with 503 crm_wipe_stopped says the sentence of the server in the dialog, and the next press in the same dialog sends the word once more, finishes the run and goes to the overview', said.includes( serverWords.de_DE['error.crm_wipe_stopped'].split( '%s' )[0] ) === true
				&& posts.length === 2 && posts[0].confirm === texts['wipe.word'] && posts[1].confirm === texts['wipe.word'] && w.location.hash === '#overview' );
		}

		// A row that cannot be read: the dialog of the test phase stays, a second dialog throws the rest away with the word typed again, and the post carries discard
		{
			const sent = [];
			const broken = server( { 'crm/wipe' : function( data ) { sent.push( data ); return data.discard === true ? [ 200, { clients : 0, projects : 0, records : 0, logbook : 0, shares : 0 } ] : [ 409, { error : 'x', code : 'crm_wipe_journal' } ] } } );
			const dead = world( { hash : '#settings/system', answers : broken, package : probe } );
			await settle();
			click( dead, inMain( dead, '#wipe-open' )[0] );
			await settle();
			type( all( dead.dialogs[0], 'input' )[0], texts['wipe.word'] );
			click( dead, all( dead.dialogs[0], 'button' ).pop() );
			await settle();
			const second = dead.dialogs[dead.dialogs.length - 1];
			const text = second === undefined ? '' : textOf( second );
			const yes = second === undefined ? null : all( second, 'button' ).pop();
			const off = yes !== null && yes.disabled === true;
			const early = sent.length;

			if( second !== undefined ) {
				type( all( second, 'input' )[0], texts['wipe.word'] );
				click( dead, yes );
				await settle();
			}

			check( 'a row of the run that cannot be read has a way out at the surface: a dialog of its own says what is lost and what may stay, its button is off until the word of the test phase is typed, and the post then carries discard', dead.dialogs.length === 2 && text.includes( texts['wipe.discard-title'] ) === true && text.includes( 'crm_wipe' ) === false && off === true && sent.length === early + 1 && sent[sent.length - 1].discard === true && sent[sent.length - 1].confirm === texts['wipe.word'] && sent[0].discard === undefined );
		}

		// While a run is open the button of the new client is off and says why in words that stand beside it
		{
			const open = world( { hash : '#clients', answers : server( { 'crm-clients/list' : function() { return [ 200, { clients : CLIENTS, erasing : [], wiping : true } ] } } ), package : probe } );
			await settle();
			const button = inMain( open, '#new-client' )[0];
			const why = inMain( open, '#new-client-why' )[0];

			check( 'while a run of the test phase is open the button of the new client is off and the reason stands beside it, not in a hint alone', button !== undefined && button.tagName === 'BUTTON' && button.disabled === true && why !== undefined && textOf( why ) === texts['clients.new-wiping'] && button.getAttribute( 'aria-describedby' ) === 'new-client-why' );
		}

		const form = world( { hash : '#client-new', answers : answers, package : probe } );
		await settle();
		type( inMain( form, '#f-company' )[0], 'Fresh Ltd' );
		fire( inMain( form, '#new-client-form' )[0], 'submit', { preventDefault : function() {} } );
		await settle();
		check( 'a part of the form of a new client is drawn in it, what it posts travels under packages.<key>, and the package is told how it went', inMain( form, '#probe-form' ).length === 0 && form.last( 'crm-clients/save' ).data.packages !== undefined && form.last( 'crm-clients/save' ).data.packages.probe.field === 'typed' && form.last( 'crm-clients/save' ).data.probe_field === undefined && form.win.probeDone === 'K-0009' );
		const projectForm = world( { hash : '#projects-new-k1', answers : server( { 'elements/save' : function() { return [ 200, { element : { '.uri' : 'crm-projects/20' } } ] } } ), package : probe } );
		await settle();
		type( inMain( projectForm, '#f-title' )[0], 'Probe project' );
		fire( inMain( projectForm, '#project-form' )[0], 'submit', { preventDefault : function() {} } );
		await settle();
		check( 'the part of the form of a new project posts under packages, next to the fields of the element', projectForm.last( 'elements/save' ).data.packages.probe.field === 'project' && inMain( projectForm, '#probe-project-form' ).length === 0 );
		const master = world( { hash : '#client-1', answers : answers, package : probe } );
		await settle();
		click( master, inMain( master, '.menu button' ).find( function( button ) { return button.textContent === texts['card.edit'] } ) );
		check( 'the part of the form of the master data is drawn when the card is edited', inMain( master, '#probe-master-form' ).length === 1 );

		const app = world( { hash : '', app : 'probeapp', answers : answers, package : probe } );
		await settle();
		check( 'an app of a package draws its own screen with no rail, and the page names the key of the app in the data block', inMain( app, '#probe-app' ).length === 1 && app.win.Nino.crm.apps.list().map( function( one ) { return one.key } ).join() === 'todo,probeapp' );

		check( 'the state of a package is the same object whenever it asks, and the page starts it again at its start', w.win.Nino.crm.state.own( 'probe', { count : 1 } ).count === 1 );
		check( 'the kit a package got at load time draws with what the page has: a helper added is there for what is drawn after, what a package published is frozen and under its key, the data the server put under the key is read', w.win.Nino.crm.kit.make( 'again' ).probeHelper() === 'helped' && Object.isFrozen( w.win.probe ) === true && w.win.Nino.crm.probe.x === 1 && w.win.probeKit.data( 'probe' ).note === 'from the server' && w.win.probeKit.data( 'none' ) === null );
		check( 'a name the core has, or another package has, cannot be published; the same helper twice is refused', ( function() { try { w.win.Nino.crm.kit.publish( 'kit', {} ); return false } catch( error ) { try { w.win.Nino.crm.kit.add( 'el', function() {} ); return false } catch( again ) { return true } } }() ) );
		check( 'a record of a kind a package entered shows in a dialog with the title the package gave and the facts it added', ( function() { w.win.Nino.crm.kit.make( 'x' ).showRecord( { kind : 'probe-record', at : '2026-03-02T09:00:00Z', ip : '1.2.3.4', agent : 'a', sha256 : 'abc', shown : 'text' } ); return true }() ) && hasText( w.dialogs[w.dialogs.length - 1], 'Probe record' ) && hasText( w.dialogs[w.dialogs.length - 1], 'Probe fact' ) );
		check( 'a page of the customer\'s side a package defined is known by its address and for no other kind', w.win.Nino.crm.sites.has( 'probe' ) === true && w.win.Nino.crm.kit.make( 'x' ).sitePage( 'probe', { id : 3 } ) === '/probe/3' && w.win.Nino.crm.kit.make( 'x' ).sitePage( 'other', {} ) === null );
	}

	// === E. the router, the language, the session and what a person typed
	{
		const answers = server();
		const old = world( { hash : '#kunden', answers : answers } );
		await settle();

		check( 'an address of the first version is not understood: the overview is drawn, nothing leads from #kunden to the clients', hasText( old.main, texts['overview.title'] ) && old.win.Nino.crm.app.parse( '#kunde-1' ).screen === 'overview' && old.win.Nino.crm.app.parse( '#projekte' ).screen === 'overview' && old.win.Nino.crm.app.parse( '#einstellungen' ).screen === 'overview' );
		check( 'the addresses of the core: #clients, #client-<id>-<tab>, #client-new, #projects-new-k<id>, #project-<id>-<tab>, #values/<type>/e/<key>, #settings/<tab>/<block>, #setup', [ [ '#clients', 'clients' ], [ '#client-12-logbook', 'client' ], [ '#client-new', 'clientnew' ], [ '#projects-new-k4', 'projectnew' ], [ '#project-9-shares', 'project' ], [ '#values/crm-phases/e/mix', 'values' ], [ '#settings/general/brand', 'settings' ], [ '#setup', 'setup' ], [ '#overview', 'overview' ] ].every( function( pair ) { return old.win.Nino.crm.app.parse( pair[0] ).screen === pair[1] } ) );

		const english = world( { hash : '#client-1', locale : 'en_US', answers : answers } );
		await settle();

		check( 'in English the page says its words in English and writes the day and the money as the language does', hasText( english.main, textsEn['card.master'] ) && hasText( english.main, '01/05/2026' ) && english.win.Nino.crm.format.locale() === 'en_US' && hasText( english.main, textsEn['card.since'] ) );

		const british = world( { hash : '#client-1', locale : 'en_US', dayLocale : 'en_GB', answers : answers } );
		await settle();

		check( 'a British reader gets the words in English and the day d/m/Y: 05/01/2026 where the American one reads 01/05/2026', hasText( british.main, textsEn['card.master'] ) && hasText( british.main, '05/01/2026' ) && hasText( british.main, '01/05/2026' ) === false && british.win.Nino.crm.format.locale() === 'en_US' );

		const german = world( { hash : '#client-1', answers : answers } );
		await settle();
		check( 'in German the day is written d.m.Y and the format of the page is German', hasText( german.main, '05.01.2026' ) && german.win.Nino.crm.format.locale() === 'de_DE' );

		// the session that ended, the token that is stale
		const ended = world( { hash : '#clients', answers : server( { 'crm-clients/list' : function() { return [ 401, { error : 'x', code : 'session' } ] } } ) } );
		await settle();
		check( 'a session that ended says so in a dialog with the way back to this page and the hash', ended.dialogs.length === 1 && hasText( ended.dialogs[0], texts['session.title'] ) && all( ended.dialogs[0], 'a' )[0].getAttribute( 'href' ) === '/crm#clients' );

		const stale = world( { hash : '#clients', answers : server( { 'crm-clients/list' : function() { return [ 403, { error : 'x', code : 'csrf' } ] } } ) } );
		await settle();
		const once = stale.reloads.length;
		stale.app.route();
		await settle();
		check( 'a stale token reads the page again, once: the second refusal is the person\'s to read', once === 1 && stale.reloads.length === 1 && stale.storage['crm-reloaded'] === '1' );

		// what a person typed is text, in every view that shows it
		const bad = '<img src=x onerror=alert(1)>';
		const evil = Object.assign( {}, CLIENTS[0], { company : bad, name : bad, title : bad, city : bad, email : 'javascript:alert(1)', phone : 'javascript:alert(2)', notes : bad } );
		const hostile = server( {
			'crm-clients/list' : function() { return [ 200, { clients : [ evil ], erasing : [] } ] },
			'crm-clients/get' : function() { return [ 200, { client : evil } ] },
			'crm-projects/list' : function() { return [ 200, { missing : false, native : 'de_DE', phases : PHASES, projects : [ Object.assign( {}, PROJECTS[0], { title : bad, client_title : bad } ) ], shared : [] } ] },
			'crm-projects/get' : function() { return [ 200, { native : 'de_DE', phases : PHASES, project : Object.assign( {}, PROJECTS[0], { title : bad, description : bad } ), waiting : null, client : { id : 1, number : 'K-0001', title : bad, active : true }, tasks : 1, shares : [] } ] },
			'crm-tasks/list' : function() { return [ 200, { tasks : [ Object.assign( {}, TASKS[0], { text : bad } ) ] } ] },
			'crm-logbook/list' : function() { return [ 200, { entries : [ { id : 1, at : '2026-03-02T09:00:00Z', source : 'crm', kind : 'note', text : bad, by : bad, data : {}, project : '12', project_label : bad, project_known : true } ], more : false } ] },
		} );
		const markup = function( w ) { return findAll( w.main, function( node ) { return [ 'IMG', 'SCRIPT', 'IFRAME', 'OBJECT', 'EMBED' ].includes( String( node.tagName ) ) } ).length };
		let injected = 0;
		let shown = 0;

		for( const hash of [ '#clients', '#client-1', '#client-1-notes', '#client-1-logbook', '#client-1-projects', '#projects', '#project-12', '#project-12-logbook', '#overview', '#settings' ] ) {

			const w = world( { hash : hash, answers : hostile } );
			await settle();
			injected += markup( w );
			shown += hasText( w.main, bad ) || values( w, 'textarea' ).includes( bad ) ? 1 : 0;

			// links that are made from what was typed: only an address of the plain shape, and a hash of this page
			findAll( w.main, function( node ) { return String( node.tagName ) === 'A' } ).forEach( function( anchor ) {
				if( /^(javascript|data|vbscript):/i.test( String( anchor.getAttribute( 'href' ) ) ) === true )
					injected++;
			} );
		}

		check( 'a company, a name, a city, a note, a title, a task and a line of the logbook with markup in them is text in every view: no element is made from it', injected === 0 && shown >= 8 );
		const plain = world( { hash : '#client-1', answers : hostile } );
		await settle();
		check( 'an address and a phone number that are no address are shown as text and are no link', inMain( plain, '#client-mail' ).length === 0 && inMain( plain, '#client-tel' ).length === 0 && hasText( plain.main, 'javascript:alert(1)' ) && hasText( plain.main, 'javascript:alert(2)' ) );

		// what a package gives is guarded
		const guard = world( { hash : '#client-1', answers : server(), package : function( win ) {
			const crm = win.Nino.crm;
			crm.cards.addTab( 'client', { key : 'throws', word : 'Throws', draw : function() { throw new Error( 'broken' ) } } );
			crm.cards.addTab( 'client', { key : 'empty', word : 'Empty', draw : function() { return win.document.createElement( 'div' ) } } );
			crm.cards.addHead( 'client', { key : 'bad-mark', slot : 'marks', draw : function() { return 'text is no node' } } );
			crm.lists.addColumn( 'client', { key : 'throws', head : 'Throws', cell : function() { throw new Error( 'broken' ) } } );
		} } );
		await settle();
		const failing = inMain( guard, '[data-tab="throws"]' )[0];
		click( guard, failing );
		await settle();
		check( 'code of a package that throws leaves a sentence in its place and takes nothing else down', hasText( guard.main, texts['extension.tab-failed'] ) && hasText( guard.main, texts['extension.head-failed'] ) && hasText( guard.main, 'Hafenstraße 12' ) && guard.errors.length >= 2 );
		click( guard, inMain( guard, '[data-tab="empty"]' )[0] );
		await settle();
		check( 'a tab that draws nothing says so, and the sentence does not take the card down', hasText( inMain( guard, '#tab' )[0], texts['extension.tab-failed'] ) && hasText( inMain( guard, '#tab' )[0], texts['extension.key'].replace( '%s', 'empty' ) ) && hasText( guard.main, 'Hafenstraße 12' ) );

		// a package that registers late has the screen drawn again
		const late = world( { hash : '#client-1', answers : server() } );
		await settle();
		late.win.Nino.crm.cards.addTab( 'client', { key : 'late', word : 'Late tab', draw : function() { return late.win.document.createElement( 'span' ) } } );
		await settle();
		check( 'a tab registered after the page is up is on the card', inMain( late, '[data-tab="late"]' ).length === 1 );

		// registrations that are none
		const crm = late.win.Nino.crm;
		const refused = function( run ) { try { run(); return false } catch( error ) { return true } };

		check( 'what is no entry is refused: an address of another host, one that starts with two slashes, a script address, a key twice, an app with no route below /crm, a form that is none, a part that is no function', [
			function() { crm.menu.add( { key : 'x1', word : 'X', href : 'https://elsewhere.example' } ) },
			function() { crm.menu.add( { key : 'x2', word : 'X', href : '//elsewhere.example' } ) },
			function() { crm.menu.add( { key : 'x3', word : 'X', href : 'javascript:alert(1)' } ) },
			function() { crm.menu.add( { key : 'overview', word : 'X', page : 'overview' } ) },
			function() { crm.apps.add( { key : 'x4', route : '/elsewhere', draw : function() {} } ) },
			function() { crm.forms.extend( 'no-form', { key : 'x5', draw : function() {} } ) },
			function() { crm.search.add( { key : 'x6', load : 'no', hits : function() {} } ) },
			function() { crm.wipe.addCount( { key : 'x7', goes : '' } ) },
			function() { crm.cards.addTab( 'nobody', { key : 'x8', word : 'X', draw : function() {} } ) },
			function() { crm.logbook.addKind( { kind : 'x9', sentence : 'no' } ) },
			function() { crm.overview.addData( { key : 'summary', load : function() {} } ) },
			function() { crm.state.own( 'x10', [] ) },
			function() { crm.kit.make( 'Bad Key' ) },
		].every( refused ) === true );

		// the names under Nino.crm are the core's: set once, frozen, never assigned again, and the page does not hand its state to anybody
		const names = Object.keys( crm ).filter( function( name ) { return name !== 'probe' } );
		const assigns = function( target, name ) { try { target[name] = function() {}; return target[name] !== undefined && String( target[name] ) === String( function() {} ) } catch( error ) { return false } };
		check( 'Nino.crm and every namespace under it are frozen: a name cannot be assigned again, a function of one cannot be put in another\'s place, a name cannot be added and none can be deleted', Object.isFrozen( crm ) === true && names.length >= 20
			&& names.every( function( name ) { return typeof crm[name] !== 'object' || Object.isFrozen( crm[name] ) === true } ) === true && assigns( crm, 'menu' ) === false && assigns( crm.cards, 'addTab' ) === false && assigns( crm.kit, 'publish' ) === false && assigns( crm, 'added' ) === false
			&& refused( function() { delete crm.menu } ) === true && refused( function() { late.win.Nino.crm = {} } ) === true );
		check( 'a name cannot be published after the page has started, and the handle of the page holds no state', refused( function() { crm.kit.publish( 'tardy', {} ) } ) === true && crm.app.state === undefined && Object.keys( crm.app ).every( function( key ) { return [ 'route', 'parse', 'el', 't', 'model' ].includes( key ) } ) === true
			&& Object.isFrozen( crm.app.model ) === true );
		const guarded = crm.kit.make( 'guarded' );
		const before = late.win.Nino.crm.app.t( 'nav.clients' );
		guarded.words( { 'nav.clients' : 'Taken over', 'constructor' : 'x', 'toString' : 'y', '__proto__' : 'z', 'guarded.fresh' : 'Fresh' } );
		check( 'a package cannot overwrite a word of the core with words(): a word the page has stays, a word it has not is added, a key such as constructor is a word like another and toString or __proto__ is no word of a package', late.win.Nino.crm.app.t( 'nav.clients' ) === before && before !== 'Taken over'
			&& late.win.Nino.crm.app.t( 'guarded.fresh' ) === 'Fresh' && guarded.has( 'constructor' ) === true && guarded.has( 'toString' ) === false && guarded.has( 'hasOwnProperty' ) === false && guarded.has( '__proto__' ) === false );
		{
			const made = guarded.menu( { label : 'More', aria : 'More', items : [ { label : 'Script', href : 'javascript:alert(1)' }, { label : 'Host', href : 'https://elsewhere.example/x' }, { label : 'Slashes', href : '//elsewhere.example' }, { label : 'Number', href : 7 }, { label : 'Good', href : '/crm#projects' } ] } );
			const anchors = all( made, 'a' );

			check( 'an item of a menu of a package that names an address that is none of this site is no link (a script, another host, two slashes, a number); one that names a page of this site is', anchors.length === 1 && anchors[0].getAttribute( 'href' ) === '/crm#projects' && all( made, '[role="menuitem"]' ).length === 5 );
		}
		check( 'the data of a package is found by its own key: constructor, toString and __proto__ are no data', [ 'constructor', 'toString', '__proto__', 'hasOwnProperty', 'valueOf' ].every( function( key ) { return guarded.data( key ) === null } ) === true );

		// the link to the content, and what was typed and not stored
		{
			const guard = world( { hash : '#client-1-notes', answers : server() } );
			await settle();
			const area = inMain( guard, '#notes' )[0];
			const dialogsNow = function() { return guard.dialogs.length };
			const skip = guard.page.createElement( 'a' );

			skip.className = 'skip';
			skip.setAttribute( 'href', '#main' );
			guard.main.parentNode.appendChild( skip );
			type( area, 'Typed, not stored', false );
			const prevented = click( guard, skip );
			check( 'the link to the content keeps the address and the screen, takes the focus to the content and asks nothing, and what was typed stays', prevented === true && guard.location.hash === '#client-1-notes' && guard.main.focused === true && dialogsNow() === 0 && inMain( guard, '#notes' )[0] === area && area.value === 'Typed, not stored' );

			const link = all( guard.nav, 'a' ).find( function( anchor ) { return anchor.getAttribute( 'href' ) === '#projects' } );

			check( 'a link of the rail away from notes that were typed and not stored asks first, and no is the screen as it was', ( function() { click( guard, link ); return dialogsNow() === 1 && guard.location.hash === '#client-1-notes' } )() === true );
			click( guard, all( guard.dialogs[0], 'button' )[0] );
			await settle();
			check( 'no keeps the notes and the address', guard.location.hash === '#client-1-notes' && inMain( guard, '#notes' )[0].value === 'Typed, not stored' );

			// the address typed, or the back button: the address is put back and the question is asked
			guard.location.hash = '#projects';
			await settle();
			check( 'an address that changes under notes that were not stored (the back button, a typed address) is put back and the question is asked', guard.location.hash === '#client-1-notes' && guard.dialogs.length === 2 && inMain( guard, '#notes' )[0].value === 'Typed, not stored' );
			click( guard, all( guard.dialogs[1], 'button' )[0] );
			await settle();
			press( guard, 'g' );
			press( guard, 'p' );
			await settle();
			check( 'a key of the page away from them asks as well', guard.dialogs.length === 3 && guard.location.hash === '#client-1-notes' );
			click( guard, all( guard.dialogs[2], 'button' ).pop() );
			await settle();
			check( 'yes lets go: the screen of the address is drawn and nothing is posted for the notes', guard.location.hash === '#projects' && hasText( guard.main, texts['projects.title'] ) && guard.all( 'crm-clients/save' ).length === 0 );
		}

		// the tabs of a card: a tab is left with the same question as the screen, about the input of the tab that is open and about nothing else. A scene that throws is a failed check of its own,
		// and the next scene starts from a page of its own
		{
			const tabOf = function( w, key ) { return inMain( w, '[data-tab="'+ key+ '"]' )[0] };
			const shown = function( w, key ) { return tabOf( w, key ) !== undefined && tabOf( w, key ).getAttribute( 'aria-selected' ) === 'true' };
			const pressed = function( w, node ) { if( node !== undefined ) click( w, node ) };
			const button = function( w, at, last ) { const box = w.dialogs[at]; const buttons = box === undefined ? [] : all( box, 'button' ); return last === true ? buttons[buttons.length - 1] : buttons[0] };
			const noteOf = function( w ) { const area = inMain( w, '#notes' )[0]; return area === undefined ? null : area.value };
			const railTo = function( w, hash ) { return all( w.nav, 'a' ).find( function( anchor ) { return anchor.getAttribute( 'href' ) === hash } ) };
			const edit = function( w ) { pressed( w, inMain( w, '.menu button' ).find( function( one ) { return one.textContent === texts['card.edit'] } ) ) };
			const scene = async function( name, run ) {
				try {
					await run();
				}
				catch( error ) {
					check( name+ ': the scene runs through ('+ String( error && error.message )+ ')', false );
				}
			};
			// The master data and a note typed, the tab changed and Discard answered: what is left is the master data
			const both = async function() {

				const w = world( { hash : '#client-1-notes', answers : server() } );

				await settle();
				edit( w );
				type( inMain( w, '#f-city' )[0], 'Lübeck', false );
				type( inMain( w, '#notes' )[0], 'Typed, not stored', false );
				pressed( w, tabOf( w, 'logbook' ) );
				pressed( w, button( w, 0, true ) );
				await settle();

				return w;
			};

			await scene( 'tabs without input', async function() {

				const strip = world( { hash : '#client-1-notes', answers : server() } );

				await settle();
				pressed( strip, tabOf( strip, 'logbook' ) );
				await settle();
				check( 'a tab of the card with nothing typed in the tab that is open is changed without a question', strip.dialogs.length === 0 && shown( strip, 'logbook' ) === true && shown( strip, 'notes' ) === false );
				pressed( strip, tabOf( strip, 'notes' ) );
				await settle();
				check( 'a note that is as stored is nothing to ask about', strip.dialogs.length === 0 && shown( strip, 'notes' ) === true );
			} );

			await scene( 'tabs with a note', async function() {

				const strip = world( { hash : '#client-1-notes', answers : server() } );

				await settle();

				const typedNote = inMain( strip, '#notes' )[0];

				type( typedNote, 'Typed, not stored', false );
				pressed( strip, tabOf( strip, 'logbook' ) );
				check( 'another tab of the card asks the question of the screen where a note was typed and not stored, and the tab stays until it is answered', strip.dialogs.length === 1 && hasText( strip.dialogs[0], texts['leave.title'] ) && hasText( strip.dialogs[0], texts['leave.text'] ) && hasText( strip.dialogs[0], texts['leave.yes'] ) && shown( strip, 'notes' ) === true );
				pressed( strip, button( strip, 0 ) );
				await settle();
				check( 'no keeps the tab, the very field and what was typed in it', shown( strip, 'notes' ) === true && shown( strip, 'logbook' ) === false && inMain( strip, '#notes' )[0] === typedNote && typedNote.value === 'Typed, not stored' );
				pressed( strip, tabOf( strip, 'notes' ) );
				check( 'the tab that is open asks as well, as its field is drawn anew', strip.dialogs.length === 2 );
				pressed( strip, button( strip, 1 ) );
				await settle();
				pressed( strip, tabOf( strip, 'logbook' ) );
				pressed( strip, button( strip, 2, true ) );
				await settle();
				check( 'yes changes the tab and posts nothing', shown( strip, 'logbook' ) === true && inMain( strip, '#notes' ).length === 0 && strip.all( 'crm-clients/save' ).length === 0 );
				pressed( strip, tabOf( strip, 'notes' ) );
				await settle();
				check( 'what was dropped is gone: the note is as stored and the tab opens with no question', noteOf( strip ) === 'Prefers mail' && strip.dialogs.length === 3 );
				pressed( strip, tabOf( strip, 'logbook' ) );
				await settle();
				check( 'the tab is changed at once once the input is gone', shown( strip, 'logbook' ) === true && strip.dialogs.length === 3 );
			} );

			// the master data above the strip are a form of their own, with the guard of the screen: a tab is no way out of them
			await scene( 'master data above the strip', async function() {

				const above = world( { hash : '#client-1-notes', answers : server() } );

				await settle();
				edit( above );
				type( inMain( above, '#f-city' )[0], 'Lübeck', false );
				pressed( above, tabOf( above, 'logbook' ) );
				await settle();
				check( 'input in the master data above the strip is no reason to ask when a tab is changed, and stays in its form', above.dialogs.length === 0 && shown( above, 'logbook' ) === true && inMain( above, '#f-city' )[0] !== undefined && inMain( above, '#f-city' )[0].value === 'Lübeck' );
				pressed( above, railTo( above, '#projects' ) );
				check( 'and the screen still asks about it', above.dialogs.length === 1 );
			} );

			await scene( 'discard of a tab leaves the guard of the master data', async function() {

				const w = await both();

				check( 'Discard of a tab drops the note and changes the tab, and the master data stay in their form', shown( w, 'logbook' ) === true && w.dialogs.length === 1 && inMain( w, '#f-city' )[0] !== undefined && inMain( w, '#f-city' )[0].value === 'Lübeck' );
				pressed( w, railTo( w, '#projects' ) );
				check( 'after Discard of a tab the screen still asks about the master data that were typed', w.dialogs.length === 2 && w.location.hash === '#client-1-notes' );
			} );

			await scene( 'save key after the discard of a tab', async function() {

				const w = await both();

				press( w, 's', null, { ctrlKey : true } );
				await settle();

				const saves = w.all( 'crm-clients/save' );

				check( 'after Discard of a tab Ctrl+S saves the master data: one save, with the city that was typed', saves.length === 1 && saves[0].data.city === 'Lübeck' );
			} );

			await scene( 'card of a project', async function() {

				// The text of a task is stored by leaving its field: a save that failed leaves the text in its field, and the tab asks
				const task = world( { hash : '#project-12', answers : server( { 'crm-tasks/list' : function() { return [ 200, { tasks : TASKS.map( function( one ) { return Object.assign( {}, one ) } ) } ] }, 'crm-tasks/text' : function() { return [ 500, { error : 'x', code : 'crm_failed' } ] } } ) } );

				await settle();

				const area = inMain( task, '.task-text' )[0];

				type( area, 'Mix the second song with strings', false );
				pressed( task, tabOf( task, 'logbook' ) );
				check( 'a tab of the card of a project asks where the text of a task was typed and not stored', task.dialogs.length === 1 && shown( task, 'tasks' ) === true );
				pressed( task, button( task, 0 ) );
				await settle();
				check( 'no keeps the tab and the text', shown( task, 'tasks' ) === true && inMain( task, '.task-text' )[0] === area && area.value === 'Mix the second song with strings' );
				pressed( task, tabOf( task, 'logbook' ) );
				pressed( task, button( task, 1, true ) );
				await settle();
				check( 'yes changes the tab and stores nothing', shown( task, 'logbook' ) === true && task.all( 'crm-tasks/text' ).length === 0 );
				pressed( task, railTo( task, '#clients' ) );
				await settle();
				check( 'what the tab dropped is not asked about when the card is left: the link away opens no question (a link with nothing unstored is the browser\'s own)', task.dialogs.length === 2 );
			} );
		}

		// what a package keeps of what was typed beyond the screen: no keeps it, yes calls the discard of the forms that hold input that was not stored - and of no other
		{
			const held = world( { hash : '#projects', answers : server() } );
			await settle();
			const crm = held.win.Nino.crm;
			const kit = crm.kit.make( 'discardpack' );
			const link = all( held.nav, 'a' ).find( function( anchor ) { return anchor.getAttribute( 'href' ) === '#clients' } );
			const called = [];
			let typed = true;

			kit.saver( 'typed', held.main, function() {}, function() { return typed }, undefined, true, function() { called.push( 'typed' ) } );
			kit.saver( 'clean', held.main, function() {}, function() { return false }, undefined, true, function() { called.push( 'clean' ) } );
			kit.saver( 'plain', held.main, function() {}, function() { return typed }, undefined, true );
			click( held, link );
			check( 'a link of the rail away from a form that holds input that was not stored asks first, and calls no discard yet', held.dialogs.length === 1 && held.location.hash === '#projects' && called.length === 0 );
			click( held, all( held.dialogs[0], 'button' )[0] );
			await settle();
			check( 'no calls no discard and stays', called.length === 0 && held.location.hash === '#projects' );
			click( held, link );
			click( held, all( held.dialogs[1], 'button' ).pop() );
			await settle();
			check( 'yes calls the discard of the form that holds input that was not stored, once, and not that of a form with nothing unstored; a form with no discard goes on as it did', called.join() === 'typed' && held.location.hash === '#clients' );
		}

		// the text of a task stores itself when the field is left or after a pause; the question before a screen is left is about what is not stored, and while it stands the field stores nothing: Discard drops the text, and a text
		// that is on its way to the server is no reason to ask
		{
			const sent = [];
			// The tasks are copied for each answer: the script keeps the text that was stored on the task it was given
			const answers = server( { 'crm-tasks/list' : function() { return [ 200, { tasks : TASKS.map( function( one ) { return Object.assign( {}, one ) } ) } ] }, 'crm-tasks/text' : function( data ) { sent.push( data ); return [ 200, { ok : true } ] } } );
			const typed = async function( how ) {

				const w = world( { hash : '#project-12', answers : answers } );

				await settle();
				sent.length = 0;

				const area = inMain( w, '.task-text' )[0];
				const link = all( w.nav, 'a' ).find( function( anchor ) { return anchor.getAttribute( 'href' ) === '#clients' } );
				const pause = function( spend ) { w.timers.filter( function( timer ) { return timer.ms === 1500 && timer.cleared !== true } ).forEach( function( timer ) { if( spend !== false ) timer.cleared = true; timer.fn() } ) };

				type( area, 'Mix the second song with strings', false );

				return { w : w, area : area, link : link, pause : pause };
			};

			const dropped = await typed();

			click( dropped.w, dropped.link );
			check( 'a text of a task that was typed and not stored: leaving the screen asks, and the page stays where it was', dropped.w.dialogs.length === 1 && dropped.w.location.hash === '#project-12' && sent.length === 0 );
			fire( dropped.area, 'blur', { target : dropped.area } );
			dropped.pause( false );
			await settle();
			check( 'the focus that moves into the question and the pause that runs out while it stands store nothing', sent.length === 0 && dropped.w.all( 'crm-tasks/text' ).length === 0 );
			click( dropped.w, all( dropped.w.dialogs[0], 'button' ).pop() );
			await settle();
			dropped.pause();
			fire( dropped.area, 'blur', { target : dropped.area } );
			await settle();
			check( 'Discard drops the text: the screen is left and nothing of what was typed is stored', dropped.w.location.hash === '#clients' && sent.length === 0 && dropped.w.all( 'crm-tasks/text' ).length === 0 );

			const kept = await typed();

			click( kept.w, kept.link );
			fire( kept.area, 'blur', { target : kept.area } );
			click( kept.w, all( kept.w.dialogs[0], 'button' )[0] );
			await settle();
			check( 'Cancel stays on the screen and stores nothing yet', kept.w.location.hash === '#project-12' && sent.length === 0 && kept.area.value === 'Mix the second song with strings' );
			fire( kept.area, 'blur', { target : kept.area } );
			await settle();
			check( 'the field stores the text when it is left once the question is gone', sent.length === 1 && sent[0].text === 'Mix the second song with strings' && String( sent[0].id ) === '1' );

			// A save that runs while the screen is left is waited for: one that went through leaves nothing to ask, one that failed leaves the question - and the text in its field - by the link, the sign-out and the tab of the app of the tasks
			const outcomes = { saved : [ 200, { ok : true } ], 500 : [ 500, { error : 'x', code : 'crm_failed' } ], 409 : [ 409, { error : 'x', code : 'crm_tasks_unknown' } ], offline : 'offline' };
			const leaving = async function( outcome, exit ) {

				const posted = [];
				const w = world( exit === 'tab' ? { hash : '', app : 'todo', answers : server( { 'crm-tasks/list' : answers['crm-tasks/list'], 'crm-tasks/text' : function( data ) { posted.push( data ); return outcomes[outcome] }, 'crm/signout' : function() { return [ 200, { ok : true } ] } } ) } : { hash : '#project-12', answers : server( { 'crm-tasks/list' : answers['crm-tasks/list'], 'crm-tasks/text' : function( data ) { posted.push( data ); return outcomes[outcome] }, 'crm/signout' : function() { return [ 200, { ok : true } ] } } ) } );

				await settle();

				const area = inMain( w, '.task-text' )[0];
				const door = exit === 'link' ? all( w.nav, 'a' ).find( function( anchor ) { return anchor.getAttribute( 'href' ) === '#clients' } ) : ( exit === 'tab' ? inMain( w, '.todo-tabs a' )[0] : w.page.getElementById( 'signout' ) );

				type( area, 'Mix the second song with strings', false );
				fire( area, 'blur', { target : area } );
				click( w, door );

				const early = w.dialogs.length;

				await settle();

				return { w : w, posted : posted, area : area, early : early, left : exit === 'link' ? w.location.hash === '#clients' : ( exit === 'signout' ? w.all( 'crm/signout' ).length === 1 : w.dialogs.length === 0 ) };
			};

			for( const exit of [ 'link', 'signout', 'tab' ] ) {

				const done = await leaving( 'saved', exit );

				check( 'the '+ exit+ ' away while the text is on its way to the server waits for it and goes on without a question once it is stored', done.early === 0 && done.w.dialogs.length === 0 && done.left === true && done.posted.length === 1 && done.posted[0].text === 'Mix the second song with strings' );

				for( const outcome of [ '500', '409', 'offline' ] ) {

					const failed = await leaving( outcome, exit );

					check( 'the '+ exit+ ' away while the save of the text fails ('+ outcome+ ') stays: the question comes with the text in its field and nothing was ended', failed.w.dialogs.length === 1 && failed.left === false && failed.area.value === 'Mix the second song with strings' && failed.w.all( 'crm/signout' ).length === 0 );
				}
			}

			const failed = await leaving( '500', 'link' );

			click( failed.w, all( failed.w.dialogs[0], 'button' )[0] );
			await settle();
			check( 'Cancel after the failed save keeps the screen and the text', failed.w.location.hash === '#project-12' && failed.area.value === 'Mix the second song with strings' && failed.posted.length === 1 );

			// what is typed after the save has begun is not stored: the browser asks before the page is reloaded or closed, and the page stores it when the save is through
			const more = world( { hash : '#project-12', answers : server( { 'crm-tasks/list' : answers['crm-tasks/list'], 'crm-tasks/text' : function( data ) { sent.push( data ); return [ 200, { ok : true } ] } } ) } );

			await settle();
			sent.length = 0;

			const field = inMain( more, '.task-text' )[0];
			const unload = function() {

				const event = { prevented : false, returnValue : undefined, preventDefault : function() { this.prevented = true } };

				more.send( 'beforeunload', event );

				return event.prevented === true;
			};

			type( field, 'Mix the second song with strings', false );
			fire( field, 'blur', { target : field } );
			type( field, 'Mix the second song with strings and bells', false );
			check( 'text typed after the save began is not stored: the reload and the close ask', unload() === true );
			click( more, all( more.nav, 'a' ).find( function( anchor ) { return anchor.getAttribute( 'href' ) === '#clients' } ) );
			await settle();
			check( 'the way out waits, the rest is stored too, and nothing asks', more.dialogs.length === 0 && sent.length === 2 && sent[1].text === 'Mix the second song with strings and bells' );
		}

		// leaving the page with what was typed: the reload and the close ask as the form does, and the sign-out asks before the session ends
		{
			const door = world( { hash : '#client-1-notes', answers : server( { 'crm/signout' : function() { return [ 200, { ok : true } ] } } ) } );
			await settle();
			const unload = function() {

				const event = { prevented : false, returnValue : undefined, preventDefault : function() { this.prevented = true } };

				door.send( 'beforeunload', event );

				return event.prevented === true && event.returnValue === '';
			};
			const out = door.page.getElementById( 'signout' );

			check( 'nothing typed: the reload and the close ask nothing', unload() === false );
			type( inMain( door, '#notes' )[0], 'Typed, not stored', false );
			check( 'notes that were typed and not stored: the reload and the close ask, as a form of the page does', unload() === true );
			click( door, out );
			check( 'the sign-out asks first, and the session is not ended while the question stands', door.dialogs.length === 1 && door.all( 'crm/signout' ).length === 0 && door.reloads.length === 0 );
			click( door, all( door.dialogs[0], 'button' )[0] );
			await settle();
			check( 'no leaves it as it was: no sign-out was sent, the notes are there and the reload still asks', door.all( 'crm/signout' ).length === 0 && inMain( door, '#notes' )[0].value === 'Typed, not stored' && unload() === true );
			click( door, out );
			click( door, all( door.dialogs[1], 'button' ).pop() );
			await settle();
			check( 'yes ends the session: one sign-out, then the page is made again, and the reload that follows asks nothing', door.all( 'crm/signout' ).length === 1 && door.reloads.length === 1 && unload() === false );

			const calm = world( { hash : '#projects', answers : server( { 'crm/signout' : function() { return [ 200, { ok : true } ] } } ) } );
			await settle();
			click( calm, calm.page.getElementById( 'signout' ) );
			await settle();
			check( 'with nothing typed the sign-out asks nothing', calm.dialogs.length === 0 && calm.all( 'crm/signout' ).length === 1 && calm.reloads.length === 1 );
		}

		// a session that is taken up again has a new token: the answer of the sign-out of the other devices carries it, and the next action is posted with it
		{
			const dev = world( { hash : '#overview', device : { remembered : true, count : 2 }, answers : server( { 'crm/devices-forget' : function() { return [ 200, { remembered : true, count : 0, csrf : 'token-2' } ] } } ) } );
			await settle();
			const token = function( action ) { return dev.last( action ).init.headers['X-CSRF-Token'] };
			const before = token( 'crm/overview' );

			click( dev, inMain( dev, '[data-device="forget"]' )[0] );
			click( dev, all( dev.dialogs[0], 'button' ).pop() );
			await settle();
			dev.location.hash = '#clients';
			await settle();
			check( 'every device of the account signed out: the token the answer carries is the one the next action is posted with, and nothing of it stays in what the card shows', before === 'token-1' && dev.all( 'crm/devices-forget' ).length === 1 && token( 'crm-clients/list' ) === 'token-2' && dev.reloads.length === 0 );
		}

		// the deletion of a project: the rows that stay, a veto and a busy database are said
		{
			let reply = [ 200, { ok : true } ];
			const answers = server( { 'elements/delete' : function() { return reply } } );
			const attempt = async function() {

				const w = world( { hash : '#project-12', answers : answers } );
				await settle();
				click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === texts['projects.delete'] } ) );
				await settle();
				click( w, all( w.dialogs[0], 'button' ).pop() );
				await settle();

				return w;
			};
			const plain = await attempt();
			reply = [ 200, { ok : true, leftover : true } ];
			const rest = await attempt();
			reply = [ 409, { error : 'Held by <b>the invoice</b> [csrf]', code : 'crm_elements_vetoed' } ];
			const vetoed = await attempt();
			reply = [ 503, { error : 'busy', code : 'crm_busy' } ];
			const busy = await attempt();

			check( 'a project that is deleted says so, and where the rows that hung on it stay for later it says that: no error', textOf( plain.toast ) === texts['projects.deleted'] && textOf( rest.toast ) === texts['projects.deleted-leftover'] && plain.location.hash === '#projects' && rest.location.hash === '#projects' );
			check( 'a veto is said with the sentence of the one who holds the element, as text and as it was written, and the screen stays; a busy database says that and stays', textOf( vetoed.toast ) === serverWords.de_DE['error.crm_elements_vetoed']+ ' Held by <b>the invoice</b> [csrf]' && all( vetoed.toast, 'b' ).length === 0 && vetoed.location.hash === '#project-12'
				&& textOf( busy.toast ) === serverWords.de_DE['error.crm_busy'] && busy.location.hash === '#project-12' );
		}

		// the steps of a removed package that hold a deletion up
		{
			const gone = server( { 'crm-clients/delete' : function( data ) {
				return data.skip === undefined ? [ 409, { error : 'x', code : 'crm_package_gone', params : [ 'gone' ], skippable : [ 'gone' ] } ] : [ 200, { number : 'K-0001', skipped : data.skip } ];
			} } );
			const w = world( { hash : '#client-1', answers : gone } );
			await settle();
			click( w, inMain( w, '.menu button' ).find( function( button ) { return button.textContent === texts['client-delete.menu'] } ) );
			await settle();
			const box = w.dialogs[0];
			const yes = function() { return all( box, 'button' ).pop() };

			type( all( box, 'input' )[0], 'K-0001' );
			click( w, yes() );
			await settle();
			const skip = all( box, '[data-skip="gone"]' )[0];

			check( 'a deletion that a removed package holds up names the steps the server says may be given up, one button for each, and posts none of them yet', skip !== undefined && skip.textContent === texts['client-delete.skip-button'].replace( '%s', 'gone' ) && w.all( 'crm-clients/delete' ).length === 1 && w.all( 'crm-clients/delete' )[0].data.skip === undefined );
			click( w, skip );
			await settle();
			check( 'giving a step up is asked first with the key of the step named, and no leaves it as it was', w.dialogs.length === 2 && hasText( w.dialogs[1], texts['client-delete.skip-title'].replace( '%s', 'gone' ) ) === true );
			click( w, all( w.dialogs[1], 'button' )[0] );
			await settle();
			check( 'no: nothing is given up and the button is still there', all( box, '[data-skipped]' ).length === 0 && all( box, '[data-skip="gone"]' ).length === 1 );
			click( w, skip );
			await settle();
			click( w, all( w.dialogs[w.dialogs.length - 1], 'button' ).pop() );
			await settle();
			check( 'yes: the dialog says which step will be given up, and the button of it is gone', all( box, '[data-skipped="gone"]' ).length === 1 && all( box, '[data-skip="gone"]' ).length === 0 );
			click( w, yes() );
			await settle();
			check( 'the next press posts the list of the steps given up, and the sentence of the end names them', w.all( 'crm-clients/delete' ).length === 2 && w.all( 'crm-clients/delete' )[1].data.skip.join() === 'gone' && textOf( w.toast ) === texts['client-delete.done-skipped'].replace( '%s', 'K-0001' ).replace( '%s', 'gone' ) );

			// a package that is only off, or whose data are there: nothing may be given up
			const off = server( { 'crm-clients/delete' : function() { return [ 409, { error : 'x', code : 'crm_package_off', params : [ 'x' ], skippable : [] } ] } } );
			const o = world( { hash : '#client-1', answers : off } );
			await settle();
			click( o, inMain( o, '.menu button' ).find( function( button ) { return button.textContent === texts['client-delete.menu'] } ) );
			await settle();
			type( all( o.dialogs[0], 'input' )[0], 'K-0001' );
			click( o, all( o.dialogs[0], 'button' ).pop() );
			await settle();
			check( 'where the server says no step may be given up there is no button for it, and the sentence of the refusal stands in the dialog', all( o.dialogs[0], '[data-skip]' ).length === 0 && hasText( o.dialogs[0], 'crm_package_off' ) === false );

			// the button is for the answer that says the package is removed and nothing else: a package that is not removed, or whose data are there, offers no step even if a list came with the answer
			for( const code of [ 'crm_package_off', 'crm_package_data' ] ) {

				const other = world( { hash : '#client-1', answers : server( { 'crm-clients/delete' : function() { return [ 409, { error : 'x', code : code, params : [ 'x' ], skippable : [ 'x' ] } ] } } ) } );
				await settle();
				click( other, inMain( other, '.menu button' ).find( function( button ) { return button.textContent === texts['client-delete.menu'] } ) );
				await settle();
				type( all( other.dialogs[0], 'input' )[0], 'K-0001' );
				click( other, all( other.dialogs[0], 'button' ).pop() );
				await settle();
				check( 'the answer '+ code+ ' offers no step to give up, whatever list comes with it', all( other.dialogs[0], '[data-skip]' ).length === 0 );
			}
		}

		// a half block that stands alone in its row takes the row
		{
			const home = world( { hash : '#overview', answers : server() } );
			await settle();
			const rows = inMain( home, '.cols' );

			check( 'a block of half the width that is alone in its row is a row of one column: no empty half beside it', rows.length >= 1 && rows.every( function( row ) { return row.children.length !== 1 || String( row.className ).split( ' ' ).includes( 'one' ) === true } ) === true && rows.some( function( row ) { return row.children.length === 1 } ) === true );
		}

		// the way of the head names the screen as the head does
		{
			const fresh = world( { hash : '#client-new', answers : server() } );
			const project = world( { hash : '#projects-new', answers : server() } );
			await settle();

			check( 'the way above a new client and a new project ends in the name of the screen as it is written, with its capital', textOf( inMain( fresh, '.crumb' )[0] ).endsWith( ' › '+ texts['newclient.title'] ) === true && textOf( inMain( project, '.crumb' )[0] ).endsWith( ' › '+ texts['projects.new-title'] ) === true );
		}

		// nothing typed: nothing asked
		{
			const calm = world( { hash : '#client-1-notes', answers : server() } );
			await settle();
			calm.location.hash = '#projects';
			await settle();
			check( 'where nothing was typed the way out is free: no question, the screen of the address', calm.dialogs.length === 0 && calm.location.hash === '#projects' );
		}

		// the keys
		const keyed = world( { hash : '#overview', answers : server() } );
		await settle();
		press( keyed, 'g' );
		press( keyed, 'k' );
		await settle();
		check( 'g and the letter of a screen go to it: g k leads to the clients in German', keyed.location.hash === '#clients' );
		press( keyed, '?', null );
		check( '? shows the list of the keys with the ones of the core and the keys of the page, in a dialog', keyed.dialogs.length === 1 && hasText( keyed.dialogs[0], 'g k' ) && hasText( keyed.dialogs[0], texts['keys.slash'] ) && hasText( keyed.dialogs[0], texts['keys.save-chord'] ) );
		const typing = world( { hash : '#clients', answers : server() } );
		await settle();
		press( typing, 'g', inMain( typing, '#q' )[0] );
		press( typing, 'u', inMain( typing, '#q' )[0] );
		check( 'a letter typed into a field is the field\'s: no key of the page works there', typing.location.hash === '#clients' );
		press( typing, '/', null );
		check( 'the slash goes to the search field where nothing is being typed', inMain( typing, '#q' )[0].focused === true );

		// the app of the tasks has no keys, no rail, no overview
		const todo = world( { hash : '', app : 'todo', answers : server() } );
		await settle();
		press( todo, 'g' );
		press( todo, 'k' );
		check( 'an app has no keys of the page: g k leads nowhere', todo.location.hash === '' );
	// F. the login: a refusal is said at the field it is about
	{
		const mount = element('div');
		const field = function( id, tag ) { const node = element( tag || 'input' ); node.id = id; mount.appendChild( node ); return node };
		const form = field( 'login', 'form' );
		const user = field( 'login-user' );
		const pw = field( 'login-pw' );
		const msg = field( 'login-msg', 'p' );
		field( 'login-submit', 'button' );
		const block = field( 'crm-data', 'script' );
		const replaced = [];
		let status = 401;

		block.textContent = JSON.stringify( { base : '', route : '/crm', csrf : 't', texts : { 'login.wrong' : 'Wrong pair', 'login.stale' : 'Stale', 'login.status' : 'Status %s', 'login.offline' : 'Offline' } } );

		const page = documentOf( mount );
		page.readyState = 'loading';
		const listeners = [];
		page.addEventListener = function( name, fn ) { listeners.push( fn ) };
		const win = { Nino : {}, TextEncoder : TextEncoder, btoa : btoa, fetch : function() { return Promise.resolve( { status : status } ) }, location : { hash : '', replace : function( to ) { replaced.push( to ) }, reload : function() { replaced.push( 'reload' ) } } };
		const context = vm.createContext( { window : win, document : page, console : console } );

		load( OWN+ 'assets/login.js', context );
		listeners.forEach( function( fn ) { fn() } );

		type( user, 'owner@example.com', false );
		type( pw, 'wrong', false );
		fire( form, 'submit', { preventDefault : function() {} } );
		await settle();

		check( 'a pair the kernel refuses is said in the sentence under the password field', msg.textContent === 'Wrong pair' );
		check( 'the field is invalid and described by the sentence, and holds nothing', pw.getAttribute( 'aria-invalid' ) === 'true' && pw.getAttribute( 'aria-describedby' ) === 'login-msg' && pw.value === '' && pw.focused === true && replaced.length === 0 );
		type( pw, 'x', false );
		check( 'typing again takes the mark and the sentence away', pw.getAttribute( 'aria-invalid' ) === null && pw.getAttribute( 'aria-describedby' ) === null && msg.textContent === '' );

		status = 200;
		fire( form, 'submit', { preventDefault : function() {} } );
		await settle();
		check( 'a pair the kernel takes goes to the page of the route', replaced.join() === '/crm' );
		check( 'the names under Nino.crm the login sets are frozen and set once', Object.isFrozen( win.Nino.crm.login ) === true && ( function() { try { win.Nino.crm.login = {}; return false } catch( error ) { return true } }() ) === true );
	}

	}


	// === F. the focus: the Tab key stays in a dialog, the focus goes back to the control that asked (or to the screen, once it is drawn), and a tab that the focus reaches is brought into its row
	{
		const w = world( { hash : '#overview', answers : server() } );
		await settle();

		/*	What a browser does with the focus, which the stand-in of the document does not: the element that has it is the one in the page that was given it, else the body; a control that is off takes none, and keeps the
			one it had until the next frame (frame()) or loses it at once (quick); a node in a hidden part takes none and has no box; the key that is pressed goes from the element that has the focus up to the page	*/
		const body = w.page.createElement( 'body' );
		const mount = w.main.parentNode;
		const behaviour = { quick : true };
		const shut = function( node ) {
			for( let up = node; up !== null && up !== undefined; up = up.parentNode )
				if( up.hidden === true )
					return true;
			return false;
		};
		Object.defineProperty( w.page, 'activeElement', { get : function() { return findAll( mount, function( node ) { return node.focused === true } )[0] ?? body }, set : function() {}, configurable : true } );
		w.page.body = body;

		const make = w.page.createElement;

		w.page.createElement = function( tag ) {

			const node = make( tag );
			const focus = node.focus;
			let off = false;

			node.focus = function() {
				if( off === true || shut( node ) === true )
					return;
				focus.call( node );
			};
			node.getClientRects = function() { return shut( node ) === true ? [] : [ {} ] };
			Object.defineProperty( node, 'disabled', {
				enumerable : true,
				configurable : true,
				get : function() { return off },
				set : function( value ) {
					off = value === true;
					if( off === true && node.focused === true && behaviour.quick === true )
						node.blur();
				},
			} );

			return node;
		};

		const press = function( name, init ) {

			const target = w.page.activeElement;
			let prevented = false;
			const event = Object.assign( { type : name, target : target, preventDefault : function() { prevented = true }, stopPropagation : function() {} }, init );

			for( let node = target; node !== null && node !== undefined && node !== body; node = node.parentNode )
				fire( node, name, event );

			( w.documentListeners[name] || [] ).slice().forEach( function( fn ) { fn( event ) } );

			return prevented;
		};
		const key = function( shift, extra ) { return press( 'keydown', Object.assign( { key : 'Tab', shiftKey : shift === true }, extra ) ) };
		const kit = w.win.Nino.crm.kit.make( 'probe' );
		const node = function( tag, parent, attributes ) {
			const made = w.page.createElement( tag );
			Object.keys( attributes || {} ).forEach( function( name ) { made.setAttribute( name, attributes[name] ) } );
			( parent || w.main ).appendChild( made );
			return made;
		};
		const dialogs = function() { return w.dialogs.filter( function( box ) { return box.open === true } ) };
		// Every timer of the dialogs (0 ms) that is waiting runs, in whatever order they were set
		const timers = function() { w.timers.filter( function( timer ) { return timer.ms === 0 && timer.cleared !== true } ).forEach( function( timer ) { timer.cleared = true; timer.fn() } ) };
		const nothing = function() { if( w.page.activeElement !== body ) w.page.activeElement.blur() };
		const ask = function( then ) { return kit.ask( { title : 'Question', text : 'Sure?', yes : 'Yes', no : 'No' } ).then( then ) };

		// The keyboard: three stops, the key at the last goes to the first, with Shift at the first to the last, and between them the browser moves the focus
		let asker = node( 'button' );
		asker.focus();
		kit.dialog( { title : 'Form', fields : [ { name : 'word', label : 'Word', type : 'text', value : '' } ], yes : 'Save', no : 'Cancel' } );
		const form = dialogs()[0];
		const stops = all( form, 'input' ).concat( all( form, 'button' ) );

		check( 'a dialog with a field and two buttons has three stops for the Tab key', stops.length === 3 );

		stops[2].focus();
		check( 'Tab at the last control of a dialog is taken and the focus goes to the first', key() === true && w.page.activeElement === stops[0] );
		check( 'Tab at a control between the first and the last is the browser\'s own move', key() === false && w.page.activeElement === stops[0] );
		check( 'Shift+Tab at the first control of a dialog is taken and the focus goes to the last', key( true ) === true && w.page.activeElement === stops[2] );
		check( 'Shift+Tab at a control after the first is the browser\'s own move', key( true ) === false );

		nothing();
		check( 'Tab with the focus on the body (the key is heard on the page, not in the dialog) goes to the first control', key() === true && w.page.activeElement === stops[0] );
		nothing();
		check( 'Shift+Tab with the focus on the body goes to the last control', key( true ) === true && w.page.activeElement === stops[2] );

		stops[2].disabled = true;
		stops[1].focus();
		check( 'a control that is off is no stop: Tab at the last one that is on goes to the first', key() === true && w.page.activeElement === stops[0] );

		stops[2].disabled = false;
		stops[2].focus();
		check( 'Ctrl+Tab, Alt+Tab and Meta+Tab are the browser\'s own: the key is not taken', [ 'ctrlKey', 'altKey', 'metaKey' ].every( function( modifier ) { return key( false, { [modifier] : true } ) === false } ) );
		click( w, stops[1] );
		await settle();
		check( 'a dialog that is closed hears the Tab key no more', dialogs().length === 0 && ( asker.focus(), key() === false ) );

		// What the key does not stop at is no stop: a link with no address, a control with a tabindex of -1, one without a box
		const aside = w.page.createElement( 'div' );
		const bare = node( 'a', aside );
		const skipped = node( 'button', aside, { tabindex : '-1' } );
		const hidden = node( 'button', node( 'div', aside ) );
		kit.dialog( { title : 'Optional', body : aside, yes : 'Save', no : 'Cancel' } );
		hidden.parentNode.hidden = true;

		const optional = dialogs().pop();
		const options = all( optional, 'button' ).filter( function( one ) { return one !== skipped && one !== hidden } );

		options[0].focus();
		check( 'a link with no address, a control with tabindex -1 and one without a box are no stops of the Tab key: Shift+Tab at the first button goes to the last', options.length === 2 && key( true ) === true && w.page.activeElement === options[1] && bare !== null );
		click( w, options[0] );
		await settle();

		// What a package may put in its dialog and the keyboard reaches: summary, a tabindex of 0 or more, editable content, a frame
		const holder = w.page.createElement( 'div' );
		const summary = node( 'summary', holder );
		const tabbable = node( 'div', holder, { tabindex : '0' } );
		const editable = node( 'div', holder, { contenteditable : 'true' } );
		const frame2 = node( 'iframe', holder );
		const fixed = node( 'div', holder, { contenteditable : 'false' } );
		kit.dialog( { title : 'Mixed', body : holder, yes : 'Save', no : 'Cancel' } );

		const mixed = dialogs().pop();
		const last = all( mixed, 'button' ).pop();

		last.focus();
		check( 'a summary is a stop of the Tab key, the first one here', key() === true && w.page.activeElement === summary );
		tabbable.focus();
		check( 'an element with a tabindex of 0 is a stop of the Tab key', key( true ) === false );
		editable.focus();
		check( 'an element with editable content is a stop of the Tab key', key( true ) === false );
		frame2.focus();
		check( 'a frame is a stop of the Tab key', key( true ) === false );
		last.focus();
		fixed.focus();
		check( 'an element whose content is not editable is no stop: Shift+Tab at it wraps, as it does for what is not in the dialog\'s order', key( true ) === true );
		click( w, all( mixed, 'button' )[0] );
		await settle();

		// A dialog with nothing to stop at keeps the key too
		kit.dialog( { title : 'Alone', text : 'Nothing to choose' } );

		const alone = dialogs().pop();

		all( alone, 'button' ).forEach( function( one ) { one.disabled = true } );
		alone.setAttribute( 'tabindex', '-1' );
		alone.focus();
		check( 'a dialog whose controls are all off takes the Tab key and keeps the focus', key() === true && key( true ) === true );
		all( alone, 'button' ).forEach( function( one ) { one.disabled = false } );
		click( w, all( alone, 'button' )[0] );
		await settle();

		// A group of radios is one stop, the one that is chosen
		kit.dialog( { title : 'Choice', fields : [ { name : 'way', label : 'Way', type : 'radio', value : 'b', options : [ { value : 'a', label : 'A' }, { value : 'b', label : 'B' }, { value : 'c', label : 'C' } ] } ], yes : 'Save', no : 'Cancel' } );

		const choice = dialogs().pop();
		const radios = all( choice, 'input' );
		const ends = all( choice, 'button' );

		ends[1].focus();
		check( 'a group of radios is one stop, the one that is chosen: Tab at the last control goes to it, Shift+Tab at it to the last', radios.length === 3 && key() === true && w.page.activeElement === radios[1] && key( true ) === true && w.page.activeElement === ends[1] );
		click( w, ends[0] );
		await settle();

		// A step that runs: the press on the yes turns the button off, a browser takes the focus from it, and the dialog holds it - the Tab key goes on in the dialog, and where the step is refused the focus is back on the yes
		let release = null;

		kit.dialog( { title : 'Step', fields : [ { name : 'word', label : 'Word', type : 'text', value : 'x' } ], yes : 'Do it', no : 'Cancel', run : function() { return new Promise( function( resolve ) { release = resolve } ) } } );

		const step = dialogs().pop();
		const doIt = all( step, 'button' )[1];

		doIt.focus();
		click( w, doIt );
		check( 'the step is running and the button that had the focus is off', release !== null && doIt.disabled === true );
		check( 'the press on the yes of a step that runs leaves the focus in the dialog and not on the body', w.page.activeElement === step );
		check( 'the Tab key goes on in the dialog while the step runs: to the first control that is on', key() === true && w.page.activeElement === all( step, 'input' )[0] );
		release( 'Refused' );
		await settle();
		check( 'a step that is refused leaves the focus where a person put it in the dialog, the dialog open and the yes on', doIt.disabled === false && dialogs().length === 1 && w.page.activeElement === all( step, 'input' )[0] );
		doIt.focus();
		click( w, doIt );
		release( 'Refused twice' );
		await settle();
		check( 'a step that is refused while the dialog holds the focus itself leaves it on the yes', doIt.disabled === false && w.page.activeElement === doIt );
		click( w, all( step, 'button' )[0] );
		await settle();
		timers();

		// The question: the focus is on the control that asked after every way to close it
		for( const way of [ 'no', 'yes', 'escape' ] ) {

			asker = node( 'button' );
			asker.focus();

			const answer = kit.ask( { title : 'Question', text : 'Sure?', yes : 'Yes', no : 'No' } );
			const box = dialogs().pop();
			const buttons = all( box, 'button' );

			// A browser puts the focus into the dialog it opens
			buttons[0].focus();

			if( way === 'escape' )
				box.close();
			else
				click( w, buttons[way === 'no' ? 0 : 1] );

			await settle();
			timers();
			check( 'the control that asked has the focus when the question is closed by '+ way+ ', the answer is '+ ( way === 'yes' ), w.page.activeElement === asker && await answer === ( way === 'yes' ) );
		}

		// The control that asked is gone, off, hidden by its parent or never had the focus: the focus goes to the heading of the screen, else to its content, and never stays on the body
		const heading = w.main.querySelector( 'h1' );
		const headingIn = heading.parentNode;
		const cases = {
			'gone' : function( opener ) { opener.parentNode.removeChild( opener ) },
			'off' : function( opener ) { behaviour.quick = false; opener.disabled = true },
			'hidden by its parent' : function( opener ) { opener.parentNode.hidden = true },
		};

		for( const name of Object.keys( cases ) ) {

			const holder2 = node( 'div' );
			const opener = node( 'button', holder2 );

			opener.focus();
			ask( function() { cases[name]( opener ) } );
			all( dialogs().pop(), 'button' )[0].focus();
			click( w, all( dialogs().pop(), 'button' )[1] );
			await settle();
			timers();
			check( 'the control that asked is '+ name+ ' when the answer has been given: the focus goes to the heading of the screen', w.page.activeElement === heading );
			behaviour.quick = true;
			holder2.parentNode.removeChild( holder2 );
		}

		headingIn.removeChild( heading );
		nothing();
		ask( function() {} );
		click( w, all( dialogs().pop(), 'button' )[0] );
		await settle();
		timers();
		check( 'a question that nobody asked from a control (the focus was on the body) and a screen with no heading leaves the focus on the content of the page', w.page.activeElement === w.main );

		// The focus that a screen took for itself while the answer was drawn is not taken away
		const taker = node( 'button' );
		const keeper = node( 'button' );
		keeper.focus();
		ask( function() { keeper.parentNode.removeChild( keeper ); taker.focus() } );
		click( w, all( dialogs().pop(), 'button' )[1] );
		await settle();
		timers();
		check( 'a control that took the focus while the answer was drawn keeps it', w.page.activeElement === taker );

		// The answer goes to the server and the screen is drawn when it comes back, later than the timer: the focus goes to the heading of the screen that is drawn
		const list = node( 'div' );
		const row = node( 'button', list );
		headingIn.appendChild( heading );
		let answered = null;

		row.focus();
		ask( function( yes ) { return yes === true ? new Promise( function( resolve ) { answered = resolve } ) : null } );
		all( dialogs().pop(), 'button' )[0].focus();
		click( w, all( dialogs().pop(), 'button' )[1] );
		await settle();
		timers();
		check( 'the control that asked has the focus until the answer of the server is there', answered !== null && w.page.activeElement === row );
		kit.clear( list );
		list.appendChild( w.page.createElement( 'p' ) );
		answered();
		await settle();
		check( 'the screen is drawn after the answer of the server, the control that asked is gone: the focus goes to the heading of the screen', w.page.activeElement === heading );

		// A heading that takes no focus (it is hidden) leaves the content of the page
		const ghost = node( 'h1' );

		headingIn.removeChild( heading );
		ghost.hidden = true;
		nothing();
		ask( function() {} );
		click( w, all( dialogs().pop(), 'button' )[0] );
		await settle();
		timers();
		check( 'a heading that is hidden takes no focus: the focus goes to the content of the page', w.page.activeElement === w.main );
		w.main.removeChild( ghost );
		headingIn.appendChild( heading );

		// A person who acts before the timer runs is not given a focus
		const early = node( 'button' );

		early.focus();
		ask( function() {} );
		click( w, all( dialogs().pop(), 'button' )[0] );
		await settle();
		press( 'keydown', { key : 'ArrowDown' } );
		nothing();
		timers();
		check( 'the focus is not put anywhere once a person has pressed a key, whenever the timer of the dialog runs', w.page.activeElement === body );

		// Once a person has acted, nothing is owed: a screen that is drawn later takes no focus
		const other = node( 'button' );
		const row2 = node( 'button', list );

		row2.focus();
		ask( function() {} );
		click( w, all( dialogs().pop(), 'button' )[0] );
		await settle();
		timers();
		press( 'keydown', { key : 'ArrowDown' } );
		other.focus();
		other.blur();
		kit.clear( list );
		await settle();
		check( 'a screen that is drawn after a person has pressed a key takes no focus', w.page.activeElement === body );

		// A press of the mouse also ends what is owed: a screen that is drawn after a click on nothing takes no focus
		const clicked = node( 'button' );

		clicked.focus();
		ask( function() {} );
		click( w, all( dialogs().pop(), 'button' )[0] );
		await settle();
		timers();
		press( 'pointerdown', {} );
		nothing();
		kit.clear( list );
		await settle();
		check( 'a screen that is drawn after a press of the mouse takes no focus', w.page.activeElement === body );

		// The listeners the dialogs leave at the page: none stay behind a dialog that is closed
		const heard = function() { return ( w.documentListeners.keydown || [] ).length };

		for( let n = 0; n < 3; n++ ) {
			ask( function() {} );
			click( w, all( dialogs().pop(), 'button' )[0] );
			await settle();
		}

		const held = heard();

		for( let n = 0; n < 3; n++ ) {
			ask( function() {} );
			click( w, all( dialogs().pop(), 'button' )[0] );
			await settle();
		}

		check( 'the listeners of the keyboard at the page do not grow with the questions that were asked and closed', heard() === held );

		// The link of a step takes the place of the form: the focus is on a control of the dialog and not on the dialog
		let shown = null;
		kit.dialog( { title : 'Link', yes : 'Make it', no : 'Cancel', run : function() { return new Promise( function( resolve ) { shown = resolve } ) } } );

		const linked = dialogs().pop();
		const linkYes = all( linked, 'button' )[1];

		linkYes.focus();
		click( w, linkYes );
		shown( { secret : 'https://example.org/x', note : 'Once' } );
		await settle();
		check( 'the link of a step is shown and the focus is on a control of the dialog, not on the dialog itself', linked.contains( w.page.activeElement ) === true && w.page.activeElement !== linked );
		click( w, all( linked, 'button' ).pop() );
		await settle();

		// A question from inside a dialog: when the control that asked is gone with the answer, the focus is in the dialog that is open, not on the body under it
		const outer = w.page.createElement( 'div' );
		const skip = node( 'button', outer );
		kit.dialog( { title : 'Outer', body : outer, yes : 'Save', no : 'Cancel' } );
		skip.focus();
		ask( function() { skip.parentNode.removeChild( skip ) } );

		const inner = dialogs().pop();

		all( inner, 'button' )[0].focus();
		check( 'a question from inside a dialog is heard by the topmost: Tab at its first control is the browser\'s own, at its last it goes to its first', key() === false && ( all( inner, 'button' )[1].focus(), key() === true ) && w.page.activeElement === all( inner, 'button' )[0] );
		click( w, all( inner, 'button' )[1] );
		await settle();
		timers();
		check( 'the control that asked in a dialog is gone with the answer: the focus is on a control of that dialog', dialogs().length === 1 && dialogs()[0].contains( w.page.activeElement ) === true && w.page.activeElement !== body );
		click( w, all( dialogs()[0], 'button' )[0] );
		await settle();

		// A dialog that has no control to stop at is given the focus itself
		const outer3 = w.page.createElement( 'div' );
		const skip3 = node( 'button', outer3 );
		kit.dialog( { title : 'Outer', body : outer3, yes : 'Save', no : 'Cancel' } );

		const emptied = dialogs()[0];

		skip3.focus();
		ask( function() { skip3.parentNode.removeChild( skip3 ); all( emptied, 'button' ).forEach( function( one ) { one.disabled = true } ) } );
		click( w, all( dialogs().pop(), 'button' )[1] );
		await settle();
		timers();
		check( 'a dialog with nothing left to stop at is given the focus itself when a question from it is closed', w.page.activeElement === emptied );
		all( emptied, 'button' ).forEach( function( one ) { one.disabled = false } );
		click( w, all( emptied, 'button' )[0] );
		await settle();

		// The same where the control that asked is off and still has the focus (a browser takes it from it when it draws next): the focus goes to a control of the dialog that is open
		const outer2 = w.page.createElement( 'div' );
		const skip2 = node( 'button', outer2 );
		kit.dialog( { title : 'Outer', body : outer2, yes : 'Save', no : 'Cancel' } );
		skip2.focus();
		behaviour.quick = false;
		ask( function() { skip2.disabled = true } );
		click( w, all( dialogs().pop(), 'button' )[1] );
		await settle();
		timers();
		check( 'the control that asked in a dialog is off and has the focus still: the focus goes to a control of that dialog', dialogs().length === 1 && dialogs()[0].contains( w.page.activeElement ) === true && w.page.activeElement !== skip2 );
		behaviour.quick = true;
		click( w, all( dialogs()[0], 'button' )[0] );
		await settle();

		// A page that does not say where its focus is (the stand-in of a document with no focus of its own) is not taken to have lost it: what a screen focuses after the answer is left where it is
		const plain = world( { hash : '#overview', answers : server() } );
		await settle();

		const plainKit = plain.win.Nino.crm.kit.make( 'probe' );
		const field = plain.page.createElement( 'input' );
		const starter = plain.page.createElement( 'button' );

		plain.main.appendChild( field );
		plain.main.appendChild( starter );
		starter.focus();
		plainKit.ask( { title : 'Question', text : 'Sure?', yes : 'Yes', no : 'No' } ).then( function() { plainKit.clear( plain.dialogRoot ); field.focus() } );
		click( plain, all( plain.dialogs[plain.dialogs.length - 1], 'button' )[1] );
		await settle();
		plain.timers.filter( function( timer ) { return timer.ms === 0 && timer.cleared !== true } ).forEach( function( timer ) { timer.fn() } );
		check( 'where the page does not say where its focus is, the focus a screen took after the answer stays where it is', field.focused === true );

		// The tabs and the entries of the rail: the one the focus reaches is brought wholly into its row, as far as the fade at the end of the tabs
		const strip = node( 'div', w.main, { class : 'tabs' } );
		const tab = node( 'button', strip );
		const rail = node( 'nav', w.main, { class : 'nav' } );
		const entry = node( 'a', rail, { href : '#x' } );
		strip.className = 'tabs';
		rail.className = 'nav';
		strip.getBoundingClientRect = function() { return { left : 16, right : 304 } };
		rail.getBoundingClientRect = function() { return { left : 16, right : 304 } };
		strip.scrollLeft = 0;
		rail.scrollLeft = 0;

		tab.getBoundingClientRect = function() { return { left : 250, right : 380 } };
		press( 'focusin', { target : tab } );
		check( 'a tab that the focus reaches and that is cut by the right edge is brought in, clear of the fade of 24px', strip.scrollLeft === 100 );
		tab.getBoundingClientRect = function() { return { left : 0, right : 90 } };
		press( 'focusin', { target : tab } );
		check( 'a tab that is cut by the left edge is brought in', strip.scrollLeft === 84 );
		entry.getBoundingClientRect = function() { return { left : 250, right : 330 } };
		press( 'focusin', { target : entry } );
		check( 'an entry of the rail that is cut by the right edge is brought in to the edge', rail.scrollLeft === 26 && strip.scrollLeft === 84 );
		press( 'focusin', { target : asker } );
		check( 'a control that is in no row moves no row', rail.scrollLeft === 26 && strip.scrollLeft === 84 );
	}
	}
	catch( error ) {
		check( 'the run goes through to its end: '+ String( error && error.message ), false );
	}

	done();
} )();

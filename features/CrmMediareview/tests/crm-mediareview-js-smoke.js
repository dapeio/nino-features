'use strict';

/* global require, __dirname, process, setImmediate */

process.env.TZ = 'America/Los_Angeles';

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, fire, element, documentOf, matches, adminPage } = require( path.join( root, 'tests/harness.js' ) );

// A promise that is rejected and that no test waits for is a failed check with its own line - not the end of the run
process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message ), false );
	process.exitCode = 1;
} );

const featureDir = path.join( __dirname, '..' );
const coreDir = path.join( featureDir, '../Crm' );
const OWN = path.relative( root, path.join( coreDir, 'Surface' ) )+ '/';
const SCRIPTS = [ 'crm-format.js', 'crm-kit.js', 'crm-points.js', 'crm-screens.js', 'crm-boot.js' ];
const filesDir = path.join( featureDir, '../CrmFiles' );
const FILES_SCRIPT = path.relative( root, path.join( filesDir, 'Surface/assets/crm-files.js' ) );
const MEDIA_SCRIPT = path.relative( root, path.join( featureDir, 'Surface/assets/crm-mediareview.js' ) );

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
const filesWords = { de_DE : wordsIn( path.join( filesDir, 'Surface/text/de_DE.php' ) ), en_US : wordsIn( path.join( filesDir, 'Surface/text/en_US.php' ) ) };
const texts = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/de_DE.php' ) ), filesWords.de_DE, own.de_DE );
const textsEn = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/en_US.php' ) ), filesWords.en_US, own.en_US );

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
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-mediareview.js' ), 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-mediareview.css' ), 'utf8' );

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
	const plays = [];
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
	block.textContent = JSON.stringify( { base : '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', user : { name : 'crm@example.com' }, app : opts.app, perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'] ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? Object.assign( { 'crm-files' : { portal : opts.portal !== false } }, opts.mediareview === false ? {} : { 'crm-mediareview' : { portal : opts.portal !== false, length : 2000, notify : opts.notify !== false } } ) } );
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

		// The player of a thread: play() is kept, and a browser that does not let the page play answers with a promise that is rejected
		if( tag === 'audio' || tag === 'video' )
			el.play = function() { plays.push( [ el.src, el.currentTime ] ); return opts.playRefused === true ? Promise.reject( new Error('blocked') ) : Promise.resolve(); };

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

	// The scripts of the packages as the server serves them: CRM files first, the package that docks to it after it - and, where a test says so, one of them not at all
	if( opts.files !== false )
		load( FILES_SCRIPT, context );

	if( opts.script !== false )
		load( MEDIA_SCRIPT, context );

	if( typeof opts.package === 'function' )
		opts.package( win, context );

	const app = win.Nino.crm.app;

	const made = {
		errors : errors, plays : plays, app : app, win : win, page : page, calls : calls, tabs : tabs, main : main, toast : toast, dialogRoot : dialogRoot, nav : nav, timers : timers, dialogs : dialogs, opened : opened, downloads : downloads, reloads : reloads, storage : storage, answers : opts.answers,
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

const FOLDER = 'aaaaaaaaaaaa';
const MEDIA = 'crm-mediareview';

const file = function( id, name, more ) {

	const dot = name.lastIndexOf( '.' );

	return Object.assign( { id : id, folder : FOLDER, name : name, ext : dot === -1 ? '' : name.slice( dot + 1 ), size : 1048576, mime : 'audio/wav', created : '2026-11-20T10:00:00Z', visible : false, final : false, gone : '',
		by : { kind : 'owner', label : '' }, url : '/.files/'+ id, title : dot === -1 ? name : name.slice( 0, dot ), version : '', versions : 1, group : 0, inline : false, packages : {} }, more || {} );
};

const APPROVED = { at : '2026-11-22T09:30:00Z', by : 'Lena Brandt' };

/**
 *	The files of the project as the list of crm-files has them, each with the part of the package the hook of the rows gave: the second version of a title is approved and has comments, the first has one that is done, a video has none, an image and a zip are no media,
 *	and a track whose bytes were taken from the server still has its conversation
 *
 *	@return		{Array}
 */
const filesOf = function() {
	return [
		file( 'f00000000002', 'Mix.02.wav', { title : 'Mix', version : '02', versions : 2, group : 0, visible : true, final : true, size : 3145728, packages : { [MEDIA] : { total : 4, open : 2, approved : APPROVED } } } ),
		file( 'f00000000001', 'Mix.01.wav', { title : 'Mix', version : '01', versions : 2, group : 0, size : 5242880, packages : { [MEDIA] : { total : 1, open : 0 } } } ),
		file( 'f00000000005', 'Clip.mp4', { mime : 'video/mp4', title : 'Clip', group : 1, size : 9000000 } ),
		file( 'f00000000003', 'cover.png', { mime : 'image/png', size : 204800, visible : true, group : 2, inline : true, by : { kind : 'member', label : 'Lena Brandt' } } ),
		file( 'f00000000006', 'Demo.mp3', { mime : 'audio/mpeg', gone : '2026-10-01T09:00:00Z', group : 3, size : 2000000, packages : { [MEDIA] : { total : 1, open : 1 } } } ),
		file( 'f00000000004', 'old.zip', { mime : 'application/zip', gone : '2026-10-01T09:00:00Z', group : 4, size : 9000000 } ),
	];
};

const LIMITS = { chunk : 1048576, max : 52428800, php : 8388608, quota : 0, used : 0 };

const projectBody = function( list ) {
	return { project : Object.assign( {}, PROJECTS[0], { folder : FOLDER, files : list.length, download : false } ), client : { id : 1, number : 'K-0001', title : 'Nordlicht Records GmbH', active : true }, folder : { id : FOLDER, name : 'Winter EP' },
		list : list, allowed : true, withheld : false, notify : false, limits : LIMITS };
};

const comment = function( id, over ) {
	return Object.assign( { id : id, file : 'f00000000002', parent : '', by : { kind : 'member', id : 'a1b2c3d4e5f6', label : 'Lena Brandt' }, at : null, text : '', done : false, created : '2026-11-21T10:00:00Z', page : '/portal/projects', answers : [] }, over || {} );
};

const NOTE = 'Passt so <b>sehr</b> gut [[/project/company/general/name]]';

/**
 *	The server of the comments of one file: what it answers to the five actions of the package, over a thread that the actions change as the real ones do
 *
 *	@param		{Object}	[over]					fileId, approval ( null for none ), playable, notify, comments (the thread) and answers (the answers the test takes in place of its own: action => ( data ) => [ status, body ])
 *
 *	@return		{Object}									thread, answers
 */
const media = function( over ) {

	const opts = Object.assign( { fileId : 'f00000000002', playable : true, notify : true, approval : { id : 7, file : 'f00000000002', project : '12', title : 'Mix', version : '02', name : 'Mix.02.wav', sha256 : 'x', note : NOTE, at : '2026-11-22T09:30:00Z', member : { id : 'a1b2c3d4e5f6', email : 'lena@nordlicht.example', name : 'Lena Brandt' }, client_id : 1 } }, over || {} );
	const thread = opts.comments !== undefined ? opts.comments : [
		comment( 'c00000000001', { at : 12.4, text : 'Zu laut hier', answers : [ comment( 'c00000000002', { by : { kind : 'owner', id : '', label : '' }, text : 'Ich schaue es mir an' } ) ] } ),
		comment( 'c00000000003', { at : 3725, text : 'Das Ende', done : true, by : { kind : 'member', id : '', label : '' } } ),
		comment( 'c00000000004', { text : 'Ohne Zeit', by : { kind : 'member', id : 'b1b2c3d4e5f6', label : 'Tom Weiss' } } ),
	];
	let serial = 9;
	const find = function( id ) {
		let found = null;
		thread.forEach( function( top ) {
			if( top.id === id ) found = [ thread, top ];
			top.answers.forEach( function( one ) { if( one.id === id ) found = [ top.answers, one ] } );
		} );
		return found;
	};
	const answers = {
		'crm-mediareview/comments' : function( data ) {
			return data.file === opts.fileId ? [ 200, { file : { id : opts.fileId, name : 'Mix.02.wav', kind : 'audio', url : '/.files/'+ opts.fileId, playable : opts.playable, gone : '' }, comments : JSON.parse( JSON.stringify( thread ) ), approval : opts.approval, length : 2000, notify : opts.notify } ]
				: [ 404, { error : 'x', code : 'crm_mediareview_unknown' } ];
		},
		'crm-mediareview/done' : function( data ) {
			const one = find( data.id );
			if( one === null ) return [ 404, { error : 'x', code : 'crm_mediareview_unknown' } ];
			one[1].done = one[1].done === false;
			return [ 200, { comment : { id : one[1].id, done : one[1].done } } ];
		},
		'crm-mediareview/answer' : function( data ) {
			const parent = find( data.parent );
			if( parent === null ) return [ 404, { error : 'x', code : 'crm_mediareview_unknown' } ];
			const top = thread.find( function( one ) { return one.id === data.parent || one.answers.some( function( answer ) { return answer.id === data.parent } ) } );
			const made = comment( 'c0000000'+ String( ++serial ).padStart( 4, '0' ), { parent : top.id, by : { kind : 'owner', id : '', label : '' }, text : data.text, created : '2026-11-24T10:00:00Z' } );
			delete made.answers;
			top.answers.push( Object.assign( {}, made, { answers : [] } ) );
			return [ 200, { comment : made, mailed : data.notify === true ? 1 : 0 } ];
		},
		'crm-mediareview/delete' : function( data ) {
			const one = find( data.id );
			if( one === null ) return [ 404, { error : 'x', code : 'crm_mediareview_unknown' } ];
			one[0].splice( one[0].indexOf( one[1] ), 1 );
			return [ 200, { deleted : 1 + ( one[1].answers || [] ).length } ];
		},
	};

	return { thread : thread, answers : Object.assign( answers, opts.answers || {} ) };
};

/**
 *	The answers of the core and of CRM files for the project, and of the package for the thread
 *
 *	@param		{Object}	[opts]					list (the files), media (what media() takes) and more (answers that take the place of any of them)
 *
 *	@return		{Object}									thread (the thread the actions change) and answers
 */
const answers = function( opts ) {

	const set = Object.assign( { list : filesOf() }, opts || {} );
	const made = media( set.media );
	const ok = function( body ) { return [ 200, body ] };

	return { thread : made.thread, answers : server( Object.assign( {
		'crm-projects/get' : function( data ) {
			const project = PROJECTS.find( function( one ) { return one.id === data.id } );
			return project === undefined ? [ 404, { error : 'x', code : 'crm_projects_unknown' } ] : ok( { native : 'de_DE', phases : PHASES, project : Object.assign( {}, project, { files : set.list.length, folder : FOLDER, download : false } ), waiting : null, client : { id : project.client_id, number : project.client, title : project.client_title, active : project.client_active }, tasks : 1, shares : [] } );
		},
		'crm-files/project' : function() { return ok( projectBody( set.list.map( function( one ) { return JSON.parse( JSON.stringify( one ) ) } ) ) ) },
	}, made.answers, set.more || {} ) ) };
};

const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const word = function( key, ...params ) { let at = 0; return texts[key].replace( /%s/g, function() { return String( params[at++] ) } ) };
const wordEn = function( key, ...params ) { let at = 0; return textsEn[key].replace( /%s/g, function() { return String( params[at++] ) } ) };
const sentence = function( code ) { return serverWords.de_DE['error.'+ code] ?? texts['error.'+ code] };

/**
 *	A world with the tab Files of the project open, the answers of the server and the thread that the actions change
 *
 *	@param		{Object}	[opts]					What answers() and world() take
 *
 *	@return		{Promise}									The world, with the thread in thread
 */
const tab = async function( opts ) {

	const given = Object.assign( {}, opts || {} );
	const served = answers( given );
	const w = world( Object.assign( { hash : '#project-12-files', answers : served.answers }, given.world || {} ) );

	await settle();
	w.thread = served.thread;

	return w;
};

const line = function( w, id ) { return inMain( w, 'tr.file-line[data-of="'+ id+ '"]' )[0] };
const opener = function( w, id ) { return inMain( w, 'button[data-comments="'+ id+ '"]' )[0] };
const holderOf = function( w, id ) { return inMain( w, 'div[data-thread="'+ id+ '"]' )[0] };
const commentOf = function( w, id ) { return inMain( w, 'li[data-comment="'+ id+ '"]' )[0] };

/**
 *	A person presses the opener of the thread of a file
 *
 *	@param		{Object}	w
 *	@param		{string}	id
 *
 *	@return		{Promise}
 */
const open = async function( w, id ) {
	click( w, opener( w, id ) );
	await settle();
};

/**
 *	A person ticks or unticks a box
 *
 *	@param		{Object}	w
 *	@param		{Object}	box
 *	@param		{boolean}	on
 *
 *	@return		{void}
 */
const tick = function( w, box, on ) {
	box.checked = on;
	fire( box, 'change', { target : box } );
};

/**
 *	@param		{Object}	w
 *
 *	@return		{Object}									The dialog that was opened last
 */
const lastDialog = function( w ) { return w.dialogs[w.dialogs.length - 1] };

/**
 *	@param		{Object}	node
 *	@param		{string}	text
 *
 *	@return		{Object|undefined}				The button of the node with the text
 */
const buttonWith = function( node, text ) { return all( node, 'button' ).filter( function( one ) { return textOf( one ) === text } )[0] };

( async function() {

	try {

	// === A. what the script registers, and what it leaves alone
	check( 'the script compiles and the style sheet is there', ( function() { try { new vm.Script( script, { filename : 'crm-mediareview.js' } ); return sheet.length > 100; } catch( error ) { return false; } } )() );
	check( 'the style sheet names no colour of its own: the tokens of the surface only', /#[0-9a-fA-F]{3,8}\b|\brgba?\(|\bhsla?\(/.test( sheet ) === false );

	const boot = world( { hash : '#overview', answers : answers().answers } );
	await settle();
	const crm = boot.win.Nino.crm;
	check( 'it registers a column of the list of the projects, a block of the overview and the line of the need approved, and nothing else of the page: no entry of the rail, no page, no card tab',
		crm.lists.columns( 'project' ).some( function( column ) { return column.key === 'comments' } ) && crm.overview.blocks().some( function( block ) { return block.key === 'mediareview-comments' } ) && crm.overview.needs().some( function( need ) { return need.key === 'approved' } )
		&& crm.menu.entries().every( function( entry ) { return entry.key.indexOf( 'mediareview' ) === -1 } ) && crm.pages.list().every( function( page ) { return page.key.indexOf( 'mediareview' ) === -1 } ) && crm.cards.tabs( 'project' ).every( function( one ) { return one.key.indexOf( 'mediareview' ) === -1 } ) );
	check( 'it publishes nothing under Nino.crm: the names it docks to are the ones of crm-files', Object.keys( crm.files ).sort().join() === 'addColumn,addRow,addTitleMark' && crm.mediareview === undefined );
	check( 'no error was raised while the page started', boot.errors.length === 0 );

	// === B. the list of the files: a counter for each medium, a mark beside a title, a line under a file with its approval
	const w = await tab();
	const heads = inMain( w, '#project-files-list thead th' ).map( textOf );
	check( 'the list has a column with the word Comments, and the page raised no error', heads.includes( texts['mediareview.col-head'] ) && w.errors.length === 0 );
	const counter = function( id ) { return inMain( w, 'tr[data-id="'+ id+ '"] .cm-count' )[0] };
	check( 'the counter of a file is its open and all comments, as the hook of the rows said them, and says it in its title; open ones are marked open', textOf( counter( 'f00000000002' ) ) === word( 'mediareview.count', 2, 4 ) && counter( 'f00000000002' ).title === word( 'mediareview.count-title', 2, 4 )
		&& counter( 'f00000000002' ).classList.contains( 'open' ) === true && textOf( counter( 'f00000000001' ) ) === word( 'mediareview.count', 0, 1 ) && counter( 'f00000000001' ).classList.contains( 'open' ) === false );
	check( '...a medium nobody commented on has a counter of zeros that says so by its colour, a gone file keeps its counter, and an image and a ZIP have none', textOf( counter( 'f00000000005' ) ) === word( 'mediareview.count', 0, 0 ) && counter( 'f00000000005' ).classList.contains( 'muted' ) === true
		&& textOf( counter( 'f00000000006' ) ) === word( 'mediareview.count', 1, 1 ) && counter( 'f00000000003' ) === undefined && counter( 'f00000000004' ) === undefined );
	const marks = inMain( w, '#project-files-list .cm-mark' );
	check( 'beside the title of the versions of Mix stands the mark with the open comments of both - 2 -, and the title Clip has its mark out of sight', marks.length === 3 && textOf( marks[0] ) === word( 'mediareview.mark-open', 2 ) && marks[0].hidden === false
		&& inMain( w, 'tr.file-title' ).some( function( row ) { return hasText( row, 'Mix' ) && hasText( row, word( 'mediareview.mark-open', 2 ) ) } ) && marks.filter( function( one ) { return one.hidden === true } ).length === 1 );
	check( 'a file that has comments or was approved has a line under it, and no other has one: no line for a video nobody spoke of, an image and a ZIP', line( w, 'f00000000002' ) !== undefined && line( w, 'f00000000001' ) !== undefined && line( w, 'f00000000006' ) !== undefined
		&& line( w, 'f00000000005' ) === undefined && line( w, 'f00000000003' ) === undefined && line( w, 'f00000000004' ) === undefined );
	check( 'the version that was approved says so on its line with the day and the name of the customer', hasText( line( w, 'f00000000002' ), word( 'mediareview.approved' ) ) && hasText( line( w, 'f00000000002' ), crm.format.stamp( APPROVED.at ) ) && hasText( line( w, 'f00000000002' ), 'Lena Brandt' )
		&& hasText( line( w, 'f00000000001' ), word( 'mediareview.approved' ) ) === false );
	check( 'the button of a line says how many comments there are and is closed; the thread is out of sight and nothing was asked of the server', textOf( opener( w, 'f00000000002' ) ) === word( 'mediareview.thread-comments', 4 ) && opener( w, 'f00000000002' ).getAttribute( 'aria-expanded' ) === 'false'
		&& holderOf( w, 'f00000000002' ).hidden === true && w.all( 'crm-mediareview/comments' ).length === 0 );

	// === C. the thread of a file: what the comments say, the player and the place a comment names
	await open( w, 'f00000000002' );
	check( 'opening the thread asks the server for the comments of that file and nothing else, and the button says it is open', w.all( 'crm-mediareview/comments' ).length === 1 && JSON.stringify( w.last( 'crm-mediareview/comments' ).data ) === JSON.stringify( { file : 'f00000000002' } )
		&& opener( w, 'f00000000002' ).getAttribute( 'aria-expanded' ) === 'true' && holderOf( w, 'f00000000002' ).hidden === false );
	check( 'it draws the comments in the order of the server with their answers under them, who wrote them and when, the text as it was written: the owner as You, a member by name, one whose name is not known as a former member', inMain( w, 'li.cm[data-comment]' ).map( function( one ) { return one.dataset.comment } ).join() === 'c00000000001,c00000000002,c00000000003,c00000000004'
		&& hasText( commentOf( w, 'c00000000001' ), 'Zu laut hier' ) && hasText( commentOf( w, 'c00000000001' ), 'Lena Brandt' ) && hasText( commentOf( w, 'c00000000002' ), word( 'mediareview.by-owner' ) ) && hasText( commentOf( w, 'c00000000003' ), word( 'mediareview.by-former' ) ) && hasText( commentOf( w, 'c00000000004' ), 'Tom Weiss' )
		&& all( commentOf( w, 'c00000000001' ), 'ul.cm-answers li.cm' ).length === 1 && all( commentOf( w, 'c00000000001' ), 'ul.cm-answers li.cm' )[0].dataset.comment === 'c00000000002' );
	const player = inMain( w, 'audio[data-player="f00000000002"]' )[0];
	check( 'the thread carries the audio element of the browser with the address of the file that crm-files gave, with controls, loading no more than what it needs to know the length', player !== undefined && player.src === '/.files/f00000000002' && player.getAttribute( 'controls' ) === '' && player.getAttribute( 'preload' ) === 'metadata'
		&& player.getAttribute( 'aria-label' ) === word( 'mediareview.player', 'Mix.02.wav' ) );
	const seeks = inMain( w, 'button[data-seek]' );
	check( 'a comment with a time has a button with the time - m:ss, h:mm:ss from an hour on - and one without a time has none', seeks.map( textOf ).join() === '0:12,1:02:05' && seeks[0].getAttribute( 'aria-label' ) === word( 'mediareview.seek', '0:12' ) && all( commentOf( w, 'c00000000004' ), '[data-seek]' ).length === 0 );
	click( w, seeks[0] );
	check( 'a click on a time takes the player to that second and plays from there', player.currentTime === 12.4 && w.plays.length === 1 && w.plays[0][0] === '/.files/f00000000002' && w.plays[0][1] === 12.4 );
	click( w, seeks[1] );
	check( '...and on another time to the other second, the same player and no second one', player.currentTime === 3725 && w.plays.length === 2 && inMain( w, '[data-player]' ).length === 1 );
	check( 'the approval is on top of the thread: who, when and the note the customer wrote as text, and the sentence that customers write no more on this version', hasText( holderOf( w, 'f00000000002' ), word( 'mediareview.approved-note' ) ) && hasText( holderOf( w, 'f00000000002' ), NOTE ) && all( holderOf( w, 'f00000000002' ), '.cm-approval' ).length === 1
		&& hasText( all( holderOf( w, 'f00000000002' ), '.cm-approval' )[0], word( 'mediareview.approved-closed' ) ) && all( holderOf( w, 'f00000000002' ), '.cm-approval b' ).length === 0 );
	check( 'the box Done is on the comments of members and on no comment of the owner, and stands as the server says', all( commentOf( w, 'c00000000001' ), 'input[data-done]' ).length === 1 && inMain( w, 'input[data-done="c00000000003"]' )[0].checked === true && inMain( w, 'input[data-done="c00000000001"]' )[0].checked === false
		&& inMain( w, 'input[data-done="c00000000002"]' ).length === 0 );
	check( 'the portal that is on gives no sentence about a portal that is off', hasText( holderOf( w, 'f00000000002' ), word( 'mediareview.portal-off' ) ) === false );

	// === D. Done: the box posts the file and the comment, and what it says is what is counted
	const box = inMain( w, 'input[data-done="c00000000001"]' )[0];
	tick( w, box, true );
	check( 'the box is off while the request runs', box.disabled === true );
	await settle();
	check( 'a tick posts the file and the comment, the box stays as the answer says, and the counter, the button and the mark of the title follow: one comment is open', JSON.stringify( w.last( 'crm-mediareview/done' ).data ) === JSON.stringify( { file : 'f00000000002', id : 'c00000000001' } )
		&& box.disabled === false && box.checked === true && textOf( counter( 'f00000000002' ) ) === word( 'mediareview.count', 1, 4 ) && textOf( marks[0] ) === word( 'mediareview.mark-open', 1 ) && counter( 'f00000000002' ).classList.contains( 'open' ) === true );
	tick( w, box, false );
	await settle();
	check( '...and the tick taken away posts the same and counts back', w.all( 'crm-mediareview/done' ).length === 2 && box.checked === false && textOf( counter( 'f00000000002' ) ) === word( 'mediareview.count', 2, 4 ) && textOf( marks[0] ) === word( 'mediareview.mark-open', 2 ) );
	tick( w, inMain( w, 'input[data-done="c00000000004"]' )[0], true );
	await settle();
	tick( w, inMain( w, 'input[data-done="c00000000004"]' )[0], false );
	await settle();

	// === E. Answer: the text, the box of the mail, the member who spoke last
	const reply = function( id ) { return inMain( w, 'textarea[data-reply="'+ id+ '"]' )[0] };
	const mailBox = function( id ) { return inMain( w, 'input[data-reply-mail="'+ id+ '"]' )[0] };
	const send = function( id ) { return inMain( w, 'button[data-reply-send="'+ id+ '"]' )[0] };
	check( 'each comment has the field of its answer, with its label and the count of the characters against the longest the server said, and the box of the mail: on for a member the owner can mail where the settings say so, off and out of reach for one whose account is gone',
		inMain( w, 'textarea[data-reply]' ).length === 3 && reply( 'c00000000001' ).getAttribute( 'aria-label' ) === word( 'mediareview.reply-text' ) && mailBox( 'c00000000001' ).checked === true && mailBox( 'c00000000004' ).checked === true
		&& mailBox( 'c00000000003' ).checked === false && mailBox( 'c00000000003' ).disabled === true && hasText( commentOf( w, 'c00000000001' ), texts['form.count'].replace( '%s', '0' ).replace( '%s', '2000' ) ) );
	click( w, send( 'c00000000001' ) );
	await settle();
	check( 'an answer with no text posts nothing', w.all( 'crm-mediareview/answer' ).length === 0 );
	type( reply( 'c00000000004' ), 'Noch offen: [[x]] <i>so</i>' );
	type( reply( 'c00000000001' ), 'Danke, ich ändere es.' );
	click( w, send( 'c00000000001' ) );
	check( 'the button is off while the request runs', send( 'c00000000001' ).disabled === true );
	await settle();
	check( 'the answer goes to the comment with its text and the wish for the mail as the boolean true - the member who spoke last is the one the comment itself is - and nothing else', w.all( 'crm-mediareview/answer' ).length === 1
		&& JSON.stringify( w.last( 'crm-mediareview/answer' ).data ) === JSON.stringify( { file : 'f00000000002', parent : 'c00000000001', text : 'Danke, ich ändere es.', notify : true } ) );
	check( '...the answer stands under the comment, the field is empty, the counter counts it, and the toast says the member was informed', all( commentOf( w, 'c00000000001' ), 'ul.cm-answers li.cm' ).length === 2 && hasText( all( commentOf( w, 'c00000000001' ), 'ul.cm-answers li.cm' )[1], 'Danke, ich ändere es.' )
		&& reply( 'c00000000001' ).value === '' && textOf( counter( 'f00000000002' ) ) === word( 'mediareview.count', 2, 5 ) && hasText( w.toast, texts['mediareview.reply-mailed'] ) );
	check( '...what was typed under another comment is still there: only the comment that was answered is drawn anew', reply( 'c00000000004' ).value === 'Noch offen: [[x]] <i>so</i>' );
	mailBox( 'c00000000004' ).checked = false;
	click( w, send( 'c00000000004' ) );
	await settle();
	check( 'a box that is not ticked posts the boolean false, and the toast says no mail was meant', w.last( 'crm-mediareview/answer' ).data.notify === false && w.last( 'crm-mediareview/answer' ).data.parent === 'c00000000004' && hasText( w.toast, texts['mediareview.reply-sent'] ) );
	type( reply( 'c00000000003' ), 'Gesehen.' );
	click( w, send( 'c00000000003' ) );
	await settle();
	check( 'the answer to a member whose account is gone goes to the comment and mails nobody: the wish is the boolean false', w.last( 'crm-mediareview/answer' ).data.parent === 'c00000000003' && w.last( 'crm-mediareview/answer' ).data.notify === false );
	type( reply( 'c00000000001' ), 'Und noch etwas.' );
	mailBox( 'c00000000001' ).checked = true;
	click( w, send( 'c00000000001' ) );
	await settle();
	check( 'the comment that the owner answered last is answered at the member who spoke last: the answer of the owner is no member, so the parent is the comment itself - with the mail asked for', w.last( 'crm-mediareview/answer' ).data.parent === 'c00000000001' && w.last( 'crm-mediareview/answer' ).data.notify === true );

	// === F. Delete: the question first, then the request; a comment goes with its answers
	const typed = function() { return w.win.Nino.crm.state.own( MEDIA, {} ).replies };
	const ids = function() { return inMain( w, 'li.cm[data-comment]' ).map( function( one ) { return one.dataset.comment } ).join() };
	type( reply( 'c00000000001' ), 'not sent' );
	check( 'the button that deletes a comment is an icon button (trash-2) named by who wrote it, in the red of danger, and carries no word of its own', pictured( inMain( w, 'button[data-delete="c00000000001"]' )[0], 'trash-2', word( 'mediareview.delete-of', 'Lena Brandt' ) ) && String( inMain( w, 'button[data-delete="c00000000001"]' )[0].className ).split( ' ' ).includes( 'danger' ) === true );
	const deletes = w.all( 'crm-mediareview/delete' ).length;
	click( w, inMain( w, 'button[data-delete="c00000000001"]' )[0] );
	await settle();
	const ask = lastDialog( w );
	check( 'the button Delete asks first: the dialog names who wrote the comment and how many answers go with it, and nothing is sent', w.all( 'crm-mediareview/delete' ).length === deletes && hasText( ask, word( 'mediareview.delete-text-many', 'Lena Brandt', 3 ) ) );
	click( w, buttonWith( ask, texts['dialog.no'] ) );
	await settle();
	check( '...a no sends nothing and leaves the thread as it is', w.all( 'crm-mediareview/delete' ).length === deletes && commentOf( w, 'c00000000001' ) !== undefined && all( commentOf( w, 'c00000000001' ), 'ul.cm-answers li.cm' ).length === 3 );
	click( w, inMain( w, 'button[data-delete="c00000000001"]' )[0] );
	await settle();
	click( w, buttonWith( lastDialog( w ), texts['mediareview.delete'] ) );
	await settle();
	check( 'a yes posts the file and the comment, and the comment is gone from the thread with its answers', JSON.stringify( w.last( 'crm-mediareview/delete' ).data ) === JSON.stringify( { file : 'f00000000002', id : 'c00000000001' } ) && w.all( 'crm-mediareview/delete' ).length === deletes + 1
		&& ids() === 'c00000000003,c00000000012,c00000000004,c00000000011' );
	check( '...the counter and the mark count what is left, the toast says it, and what was typed under the comment is gone with it', textOf( counter( 'f00000000002' ) ) === word( 'mediareview.count', 1, 4 ) && textOf( marks[0] ) === word( 'mediareview.mark-open', 1 ) && hasText( w.toast, texts['mediareview.deleted'] ) && typed()['c00000000001'] === undefined );
	check( '...the player is the element it was, and it was not asked to play', inMain( w, 'audio[data-player="f00000000002"]' )[0] === player && w.plays.length === 2 );
	click( w, inMain( w, 'button[data-delete="c00000000011"]' )[0] );
	await settle();
	check( 'the question for an answer names the answer and no others', hasText( lastDialog( w ), word( 'mediareview.delete-text-answer', word( 'mediareview.by-owner' ) ) ) );
	click( w, buttonWith( lastDialog( w ), texts['mediareview.delete'] ) );
	await settle();
	check( '...and a yes takes that answer alone: the comment it was under stays', ids() === 'c00000000003,c00000000012,c00000000004' && textOf( counter( 'f00000000002' ) ) === word( 'mediareview.count', 1, 3 ) );

	// === G. A request that is refused or does not arrive: said where it happened, nothing typed is lost
	const failing = async function( action, answer, opts ) {

		const given = Object.assign( { media : { answers : { [action] : function() { return typeof answer === 'function' ? answer.apply( null, arguments ) : answer } } } }, opts || {} );
		const v = await tab( given );

		click( v, opener( v, 'f00000000002' ) );
		await settle();

		return v;
	};
	const status = function( v ) { return inMain( v, 'p[data-status="f00000000002"]' )[0] };
	const busy = [ 503, { error : 'x', code : 'crm_busy' } ];
	const unsure = [ 503, { error : 'x', code : 'crm_busy_unsure' } ];

	let held = true;
	const real = media();
	const readBusy = await failing( 'crm-mediareview/comments', function( data ) { return held === true ? busy : real.answers['crm-mediareview/comments']( data ) } );
	check( 'a database that is held when the thread is read: the line of the thread says that nothing was changed, in the words of the server, and so does the toast; no thread is drawn', hasText( status( readBusy ), sentence( 'crm_busy' ) ) && status( readBusy ).getAttribute( 'role' ) === 'alert'
		&& hasText( readBusy.toast, sentence( 'crm_busy' ) ) && inMain( readBusy, 'li.cm' ).length === 0 && readBusy.all( 'crm-mediareview/comments' ).length === 1 );
	held = false;
	click( readBusy, opener( readBusy, 'f00000000002' ) );
	click( readBusy, opener( readBusy, 'f00000000002' ) );
	await settle();
	check( '...closed and opened a second time it reads once more, and the thread is there with the line that says what went wrong empty and out of sight', readBusy.all( 'crm-mediareview/comments' ).length === 2 && inMain( readBusy, 'li.cm' ).length === 4 && status( readBusy ).hidden === true );
	const readOver = await failing( 'crm-mediareview/comments', [ 200, { comments : 'no list' } ] );
	check( 'an answer of the server that is not a thread is no thread: the sentence for what was being done is said and nothing is drawn', hasText( status( readOver ), texts['mediareview.error-comments'] ) && inMain( readOver, 'li.cm' ).length === 0 );
	const readOffline = await failing( 'crm-mediareview/comments', 'offline' );
	check( 'a request that does not arrive says that there is no connection', hasText( status( readOffline ), texts['error.offline'] ) );

	// The request goes through and the answer is lost: the server holds the box ticked, and the page shows what the server holds
	const doneModel = media();
	const doneBusy = await failing( 'crm-mediareview/done', function( data ) { doneModel.answers['crm-mediareview/done']( data ); return unsure }, { media : { comments : doneModel.thread, answers : { 'crm-mediareview/done' : function( data ) { doneModel.answers['crm-mediareview/done']( data ); return unsure } } } } );
	tick( doneBusy, inMain( doneBusy, 'input[data-done="c00000000001"]' )[0], true );
	await settle();
	check( 'an answer that does not say whether a comment was marked: the thread is read from the server and the box shows what the server holds - ticked, as the request went through -, the counter follows, and the line says that the thread was read', doneBusy.all( 'crm-mediareview/comments' ).length === 2
		&& inMain( doneBusy, 'input[data-done="c00000000001"]' )[0].checked === true && inMain( doneBusy, 'input[data-done="c00000000001"]' )[0].disabled === false && hasText( status( doneBusy ), texts['mediareview.reread'] ) && hasText( doneBusy.toast, sentence( 'crm_busy_unsure' ) )
		&& textOf( inMain( doneBusy, 'tr[data-id="f00000000002"] .cm-count' )[0] ) === word( 'mediareview.count', 1, 4 ) );
	tick( doneBusy, inMain( doneBusy, 'input[data-done="c00000000001"]' )[0], false );
	await settle();
	check( '...the next press goes by what the server holds: the box is unticked, as the server has it', inMain( doneBusy, 'input[data-done="c00000000001"]' )[0].checked === false && doneModel.thread[0].done === false );
	const doneLost = await failing( 'crm-mediareview/done', unsure );
	tick( doneLost, inMain( doneLost, 'input[data-done="c00000000001"]' )[0], true );
	await settle();
	check( 'the same where the request did not go through: the box shows the server, which has it open, and the counter does not move', inMain( doneLost, 'input[data-done="c00000000001"]' )[0].checked === false && textOf( inMain( doneLost, 'tr[data-id="f00000000002"] .cm-count' )[0] ) === word( 'mediareview.count', 2, 4 ) && doneLost.all( 'crm-mediareview/comments' ).length === 2 );
	const doneStale = await failing( 'crm-mediareview/done', unsure, {} );
	let doneHeld = true;
	const staleModel = media();
	doneStale.answers['crm-mediareview/comments'] = function( data ) { return doneHeld === true ? [ 503, { error : 'x', code : 'crm_busy' } ] : staleModel.answers['crm-mediareview/comments']( data ) };
	tick( doneStale, inMain( doneStale, 'input[data-done="c00000000001"]' )[0], true );
	await settle();
	const doneAsks = doneStale.all( 'crm-mediareview/done' ).length;
	doneHeld = false;
	tick( doneStale, inMain( doneStale, 'input[data-done="c00000000001"]' )[0], true );
	await settle();
	check( 'a thread that could not be read after an answer that does not say: the next press on a box reads it first and posts nothing', doneStale.all( 'crm-mediareview/done' ).length === doneAsks && doneStale.all( 'crm-mediareview/comments' ).length === 3 );

	// An answer that is discarded where the page asks before the screen is left is gone with the question; an answer left on another screen and the threads that are open stay
	{
		const away = await tab();
		const kept = away.win.Nino.crm.state.own( MEDIA, {} );
		const link = all( away.nav, 'a' ).find( function( anchor ) { return anchor.getAttribute( 'href' ) === '#projects' } );

		await open( away, 'f00000000002' );
		kept.replies.c00000000099 = 'Left on another screen';
		type( inMain( away, 'textarea[data-reply="c00000000001"]' )[0], 'Discard me', false );
		click( away, link );
		check( 'a link of the rail away from an answer that was typed asks first, and the answer stays until it is answered', away.dialogs.length === 1 && kept.replies.c00000000001 === 'Discard me' );
		click( away, all( away.dialogs[0], 'button' )[0] );
		await settle();
		check( 'no keeps the answer', kept.replies.c00000000001 === 'Discard me' && away.location.hash === '#project-12-files' );
		click( away, link );
		click( away, all( away.dialogs[1], 'button' ).pop() );
		await settle();
		check( 'yes drops the answer of this thread from the state of the package, the answer of another screen and the open threads stay', kept.replies.c00000000001 === undefined && kept.replies.c00000000099 === 'Left on another screen' && kept.shown.f00000000002 === true && away.location.hash === '#projects' );
	}

	const fieldOf = function( v ) { return inMain( v, 'textarea[data-reply="c00000000001"]' )[0] };
	const sendOf = function( v ) { return inMain( v, 'button[data-reply-send="c00000000001"]' )[0] };
	const replyBusy = await failing( 'crm-mediareview/answer', unsure );
	type( fieldOf( replyBusy ), 'Das wollte ich sagen' );
	click( replyBusy, sendOf( replyBusy ) );
	await settle();
	check( 'an answer that does not say whether it was saved - and was not: the thread is read first, the text stays in its field, the button is free, no answer was drawn, and the line says that the thread was read', fieldOf( replyBusy ).value === 'Das wollte ich sagen' && sendOf( replyBusy ).disabled === false
		&& all( commentOf( replyBusy, 'c00000000001' ), 'ul.cm-answers li.cm' ).length === 1 && hasText( status( replyBusy ), texts['mediareview.reread'] ) && hasText( replyBusy.toast, sentence( 'crm_busy_unsure' ) ) && replyBusy.all( 'crm-mediareview/comments' ).length === 2 );
	replyBusy.answers['crm-mediareview/answer'] = function() { return [ 409, { error : 'x', code : 'crm_mediareview_closed' } ] };
	click( replyBusy, sendOf( replyBusy ) );
	await settle();
	check( 'a refusal with a code of the package says its own sentence, and the text is still there', hasText( status( replyBusy ), sentence( 'crm_mediareview_closed' ) ) && status( replyBusy ).hidden === false && status( replyBusy ).getAttribute( 'role' ) === 'alert' && fieldOf( replyBusy ).value === 'Das wollte ich sagen' );
	replyBusy.answers['crm-mediareview/answer'] = function( data ) { return [ 200, { comment : comment( 'c00000000099', { parent : 'c00000000001', by : { kind : 'owner', id : '', label : '' }, text : data.text } ), mailed : 0 } ] };
	click( replyBusy, sendOf( replyBusy ) );
	await settle();
	check( 'the same text sent once more is saved: the line that said what went wrong is empty and out of sight, and the answer stands', status( replyBusy ).hidden === true && textOf( status( replyBusy ) ) === '' && all( commentOf( replyBusy, 'c00000000001' ), 'ul.cm-answers li.cm' ).length === 2 && hasText( commentOf( replyBusy, 'c00000000099' ), 'Das wollte ich sagen' )
		&& replyBusy.last( 'crm-mediareview/answer' ).data.text === 'Das wollte ich sagen' );

	// The request goes through and the answer is lost: the answer stands once, the field is empty, and no second press sends it
	const answerModel = media();
	const sentOnce = await failing( 'crm-mediareview/answer', function( data ) { answerModel.answers['crm-mediareview/answer']( data ); return unsure }, { media : { comments : answerModel.thread, answers : { 'crm-mediareview/answer' : function( data ) { return answerModel.answers['crm-mediareview/answer']( Object.assign( data ) ) && unsure } } } } );
	type( fieldOf( sentOnce ), 'Doppelt?' );
	inMain( sentOnce, 'input[data-reply-mail="c00000000001"]' )[0].checked = true;
	click( sentOnce, sendOf( sentOnce ) );
	await settle();
	click( sentOnce, sendOf( sentOnce ) );
	await settle();
	check( 'an answer that went through and whose answer was lost: after the read it stands once under its comment, the field is empty, and a second press posts nothing - one answer and one mail', answerModel.thread[0].answers.filter( function( one ) { return one.text === 'Doppelt?' } ).length === 1
		&& all( commentOf( sentOnce, 'c00000000001' ), 'ul.cm-answers li.cm' ).length === 2 && fieldOf( sentOnce ).value === '' && sentOnce.all( 'crm-mediareview/answer' ).length === 1 && hasText( status( sentOnce ), texts['mediareview.reread'] ) );
	const offlineReply = await failing( 'crm-mediareview/answer', 'offline' );
	type( fieldOf( offlineReply ), 'Wer weiss' );
	click( offlineReply, sendOf( offlineReply ) );
	await settle();
	check( 'no answer at all counts as not certain as well: the thread is read, and the text is still there', offlineReply.all( 'crm-mediareview/comments' ).length === 2 && fieldOf( offlineReply ).value === 'Wer weiss' );
	// The thread cannot be read after the answer that does not say: the next press reads first and sends nothing
	const staleAnswer = await failing( 'crm-mediareview/answer', unsure );
	const staleReal = media();
	let staleHeld = true;
	staleAnswer.answers['crm-mediareview/comments'] = function( data ) { return staleHeld === true ? busy : staleReal.answers['crm-mediareview/comments']( data ) };
	type( fieldOf( staleAnswer ), 'Erst lesen' );
	click( staleAnswer, sendOf( staleAnswer ) );
	await settle();
	const posts = staleAnswer.all( 'crm-mediareview/answer' ).length;
	staleHeld = false;
	click( staleAnswer, sendOf( staleAnswer ) );
	await settle();
	check( 'a thread that could not be read after an answer that does not say: the next press on Answer reads it and posts nothing, and the text stays', staleAnswer.all( 'crm-mediareview/answer' ).length === posts && staleAnswer.all( 'crm-mediareview/comments' ).length === 3 && fieldOf( staleAnswer ).value === 'Erst lesen' && sendOf( staleAnswer ).disabled === false );
	staleAnswer.answers['crm-mediareview/answer'] = function( data ) { return staleReal.answers['crm-mediareview/answer']( data ) };
	click( staleAnswer, sendOf( staleAnswer ) );
	await settle();
	check( '...and the press after that sends it', staleAnswer.all( 'crm-mediareview/answer' ).length === posts + 1 && hasText( commentOf( staleAnswer, 'c00000000001' ), 'Erst lesen' ) );
	const noMail = await failing( 'crm-mediareview/answer', [ 200, { comment : comment( 'c00000000098', { parent : 'c00000000001', by : { kind : 'owner', id : '', label : '' }, text : 'x' } ), mailed : 0 } ] );
	type( inMain( noMail, 'textarea[data-reply="c00000000001"]' )[0], 'x' );
	click( noMail, inMain( noMail, 'button[data-reply-send="c00000000001"]' )[0] );
	await settle();
	check( 'a mail that was asked for and did not go out says so in the toast: the answer is saved all the same', hasText( noMail.toast, texts['mediareview.reply-not-mailed'] ) && noMail.toast.classList.contains( 'bad' ) === true && commentOf( noMail, 'c00000000098' ) !== undefined );

	const delBusy = await failing( 'crm-mediareview/delete', busy );
	click( delBusy, inMain( delBusy, 'button[data-delete="c00000000004"]' )[0] );
	await settle();
	click( delBusy, buttonWith( lastDialog( delBusy ), texts['mediareview.delete'] ) );
	await settle();
	check( 'a database that is held when a comment is deleted: the dialog stays and says so in its own line, the comment is still there, and nothing was removed from the thread', lastDialog( delBusy ).open === true && hasText( all( lastDialog( delBusy ), '#dlg-problem' )[0], sentence( 'crm_busy' ) )
		&& commentOf( delBusy, 'c00000000004' ) !== undefined );
	delBusy.answers['crm-mediareview/delete'] = function() { return [ 200, { deleted : 1 } ] };
	click( delBusy, buttonWith( lastDialog( delBusy ), texts['mediareview.delete'] ) );
	await settle();
	check( '...the yes pressed once more goes through: the dialog closes and the comment is gone', lastDialog( delBusy ).open === false && commentOf( delBusy, 'c00000000004' ) === undefined );

	// === G2. A player that cannot load its bytes; the page that is left with an answer not sent; where the focus goes; whom an answer is meant for
	const broken = await tab();
	click( broken, opener( broken, 'f00000000002' ) );
	await settle();
	check( 'before the player says anything, the times are buttons', inMain( broken, 'button[data-seek]' ).length === 2 );
	fire( inMain( broken, 'audio[data-player]' )[0], 'error', { type : 'error' } );
	check( 'a player whose bytes do not load - the account may not read them, or the file is damaged - is replaced by a sentence, and the times of the comments are text and no buttons', inMain( broken, 'audio' ).length === 0 && hasText( holderOf( broken, 'f00000000002' ), texts['mediareview.player-error'] )
		&& inMain( broken, 'button[data-seek]' ).length === 0 && hasText( commentOf( broken, 'c00000000001' ), '0:12' ) && inMain( broken, 'span.cm-at' ).length === 2 );
	click( broken, inMain( broken, 'button[data-delete="c00000000004"]' )[0] );
	await settle();
	click( broken, buttonWith( lastDialog( broken ), texts['mediareview.delete'] ) );
	await settle();
	check( '...a list that is drawn anew after a deletion draws the times as text as well, and no player comes back', inMain( broken, 'button[data-seek]' ).length === 0 && inMain( broken, 'audio' ).length === 0 && inMain( broken, 'span.cm-at' ).length === 2 );

	const leaving = await tab();
	click( leaving, opener( leaving, 'f00000000002' ) );
	await settle();
	const unloads = function( v ) {

		const event = { prevented : false, returnValue : undefined, preventDefault : function() { this.prevented = true } };

		v.send( 'beforeunload', event );

		return event.prevented === true && event.returnValue === '';
	};
	check( 'with nothing typed the page is left without a question', unloads( leaving ) === false );
	type( inMain( leaving, 'textarea[data-reply="c00000000001"]' )[0], 'Noch nicht gesendet' );
	const link = all( leaving.nav, 'a' ).filter( function( one ) { return one.getAttribute( 'href' ) === '#overview' } )[0];
	const dialogs = leaving.dialogs.length;
	const stopped = click( leaving, link );
	await settle();
	check( 'an answer that was typed and not sent is asked about where the page is left: a link to another screen opens the question, and the address stays', stopped === true && leaving.dialogs.length === dialogs + 1 && leaving.location.hash === '#project-12-files' );
	check( '...and so does the reload or the closing of the page', unloads( leaving ) === true );
	click( leaving, buttonWith( lastDialog( leaving ), texts['leave.yes'] ) );
	await settle();
	check( '...a yes goes on to the other screen', leaving.location.hash === '#overview' );
	const sentAway = await tab();
	click( sentAway, opener( sentAway, 'f00000000002' ) );
	await settle();
	type( inMain( sentAway, 'textarea[data-reply="c00000000001"]' )[0], 'Gesendet' );
	click( sentAway, inMain( sentAway, 'button[data-reply-send="c00000000001"]' )[0] );
	await settle();
	const focusedAfterSend = inMain( sentAway, 'textarea[data-reply="c00000000001"]' )[0].focused === true;
	check( 'an answer that was sent is nothing to ask about: the page is left at once', unloads( sentAway ) === false );
	type( inMain( sentAway, 'textarea[data-reply="c00000000004"]' )[0], 'x' );
	type( inMain( sentAway, 'textarea[data-reply="c00000000004"]' )[0], '   ' );
	check( 'a field with nothing but blanks is nothing to ask about', unloads( sentAway ) === false );
	type( inMain( sentAway, 'textarea[data-reply="c00000000004"]' )[0], 'Wieder da' );
	click( sentAway, inMain( sentAway, 'button[data-delete="c00000000004"]' )[0] );
	await settle();
	click( sentAway, buttonWith( lastDialog( sentAway ), texts['mediareview.delete'] ) );
	await settle();
	check( 'a comment that is deleted takes its unsent answer with it: the page is left at once', unloads( sentAway ) === false );

	// The focus after an answer and after a deletion
	check( 'after an answer was sent the focus is on the field of the comment, ready for the next', focusedAfterSend === true );
	const focusing = await tab();
	click( focusing, opener( focusing, 'f00000000002' ) );
	await settle();
	const remove = async function( id ) {
		click( focusing, inMain( focusing, 'button[data-delete="'+ id+ '"]' )[0] );
		await settle();
		click( focusing, buttonWith( lastDialog( focusing ), texts['mediareview.delete'] ) );
		await settle();
	};
	await remove( 'c00000000003' );
	check( 'after the deletion of a comment the focus is on the next one', commentOf( focusing, 'c00000000004' ).focused === true );
	await remove( 'c00000000004' );
	check( '...where there is no next one, on the previous', commentOf( focusing, 'c00000000001' ).focused === true );
	await remove( 'c00000000002' );
	check( '...after the only answer of a comment, on the comment', commentOf( focusing, 'c00000000001' ).focused === true && commentOf( focusing, 'c00000000002' ) === undefined );
	await remove( 'c00000000001' );
	check( '...after the last comment, on the line that there are none', inMain( focusing, 'p.state-note[tabindex="-1"]' ).length === 1 && inMain( focusing, 'p.state-note[tabindex="-1"]' )[0].focused === true && hasText( inMain( focusing, 'p.state-note[tabindex="-1"]' )[0], texts['mediareview.thread-none'] ) );

	// The member an answer is meant for is the one who spoke last, in the comment or in one of its answers
	const lastWord = [ comment( 'c00000000001', { at : 1, text : 'Erst', by : { kind : 'member', id : 'a1b2c3d4e5f6', label : 'Lena Brandt' }, answers : [
		comment( 'c00000000002', { parent : 'c00000000001', text : 'Ich auch', by : { kind : 'member', id : 'b1b2c3d4e5f6', label : 'Tom Weiss' } } ),
		comment( 'c00000000003', { parent : 'c00000000001', text : 'Ich schaue', by : { kind : 'owner', id : '', label : '' } } ),
		comment( 'c00000000005', { parent : 'c00000000001', text : 'Danke', by : { kind : 'member', id : 'c1b2c3d4e5f6', label : 'Eva Roth' } } ),
		comment( 'c00000000006', { parent : 'c00000000001', text : 'Bitte', by : { kind : 'owner', id : '', label : '' } } ) ] } ) ];
	const spoken = await tab( { media : { comments : lastWord } } );
	click( spoken, opener( spoken, 'f00000000002' ) );
	await settle();
	type( inMain( spoken, 'textarea[data-reply="c00000000001"]' )[0], 'Antwort' );
	click( spoken, inMain( spoken, 'button[data-reply-send="c00000000001"]' )[0] );
	await settle();
	check( 'a comment whose last member spoke in an answer is answered at that answer, the mail goes to that member, and not to the first or to the comment', spoken.last( 'crm-mediareview/answer' ).data.parent === 'c00000000005' && spoken.last( 'crm-mediareview/answer' ).data.notify === true );
	const noOne = [ comment( 'c00000000001', { at : 1, text : 'Erst', by : { kind : 'member', id : 'a1b2c3d4e5f6', label : 'Lena Brandt' }, answers : [ comment( 'c00000000002', { parent : 'c00000000001', text : 'Weg', by : { kind : 'member', id : '', label : '' } } ) ] } ) ];
	const noAccount = await tab( { media : { comments : noOne } } );
	click( noAccount, opener( noAccount, 'f00000000002' ) );
	await settle();
	type( inMain( noAccount, 'textarea[data-reply="c00000000001"]' )[0], 'Antwort' );
	click( noAccount, inMain( noAccount, 'button[data-reply-send="c00000000001"]' )[0] );
	await settle();
	check( 'where the last member has no account any more nobody is mailed, and the answer goes to the comment itself', noAccount.last( 'crm-mediareview/answer' ).data.parent === 'c00000000001' && noAccount.last( 'crm-mediareview/answer' ).data.notify === false && inMain( noAccount, 'input[data-reply-mail="c00000000001"]' )[0].disabled === true );

	// === H. What is typed and what is open stays where a list is drawn anew
	const keep = await tab();
	click( keep, opener( keep, 'f00000000002' ) );
	await settle();
	type( inMain( keep, 'textarea[data-reply="c00000000004"]' )[0], 'halb getippt' );
	keep.location.hash = '#overview';
	await settle();
	keep.location.hash = '#project-12-files';
	await settle();
	check( 'a person who leaves the tab and comes back finds the thread open as it was and the answer that was not sent in its field; the thread was read for it', opener( keep, 'f00000000002' ).getAttribute( 'aria-expanded' ) === 'true' && keep.all( 'crm-mediareview/comments' ).length === 2
		&& inMain( keep, 'textarea[data-reply="c00000000004"]' )[0] !== undefined && inMain( keep, 'textarea[data-reply="c00000000004"]' )[0].value === 'halb getippt' && inMain( keep, 'audio[data-player]' ).length === 1 );
	click( keep, opener( keep, 'f00000000002' ) );
	keep.location.hash = '#overview';
	await settle();
	keep.location.hash = '#project-12-files';
	await settle();
	check( 'a thread that was closed stays closed, and the field keeps what was typed for the time it is opened', opener( keep, 'f00000000002' ).getAttribute( 'aria-expanded' ) === 'false' && holderOf( keep, 'f00000000002' ).hidden === true && keep.all( 'crm-mediareview/comments' ).length === 2 );
	click( keep, opener( keep, 'f00000000002' ) );
	await settle();
	check( '...and opened it shows the text', inMain( keep, 'textarea[data-reply="c00000000004"]' )[0].value === 'halb getippt' );

	// === I. What a person typed - markup, [[ ]] and all - stays text, wherever it is shown
	const BAD = '<img src=x onerror=alert(1)>[[/project/company/general/name]][csrf]';
	const hostile = [ file( 'f00000000002', BAD+ '.wav', { title : BAD, version : '02', versions : 2, group : 0, packages : { [MEDIA] : { total : 2, open : 1, approved : { at : '2026-11-22T09:30:00Z', by : BAD } } } } ), file( 'f00000000001', 'Mix.01.wav', { title : BAD, version : '01', versions : 2, group : 0 } ) ];
	const evil = await tab( { list : hostile, media : { approval : { id : 1, file : 'f00000000002', project : '12', title : BAD, version : '02', name : BAD, sha256 : 'x', note : '<script>1</script>'+ BAD, at : '2026-11-22T09:30:00Z', member : { id : 'a1b2c3d4e5f6', email : BAD, name : '' }, client_id : 1 },
		comments : [ comment( 'c00000000001', { at : 1, text : '<script>1</script>'+ BAD+ '\n<b>second line</b>', by : { kind : 'member', id : 'a1b2c3d4e5f6', label : '<b>'+ BAD+ '</b>' }, answers : [ comment( 'c00000000002', { by : { kind : 'member', id : 'a1b2c3d4e5f6', label : BAD }, text : BAD } ) ] } ) ] } } );
	const markup = function( v ) { return inMain( v, 'img' ).length + inMain( v, 'script' ).length + inMain( v, 'i' ).length + inMain( v, 'b' ).filter( function( one ) { return one.parentNode.parentNode.classList.contains( 'file-title' ) === false } ).length };
	check( 'the name of a file, a title and the name of the one who approved it, as the list shows them, are text: no element was made of them', markup( evil ) === 0 && hasText( line( evil, 'f00000000002' ), BAD ) && hasText( inMain( evil, 'tr.file-title' )[0], BAD ) );
	click( evil, opener( evil, 'f00000000002' ) );
	await settle();
	const evilThread = holderOf( evil, 'f00000000002' );
	check( 'the thread shows the text of a comment, the names of the members, the note and the name of the file in the label of the player as text: no element was made of them, and the break of a line stays one', markup( evil ) === 0 && hasText( commentOf( evil, 'c00000000001' ), '<script>1</script>'+ BAD+ '\n<b>second line</b>' )
		&& hasText( commentOf( evil, 'c00000000001' ), '<b>'+ BAD+ '</b>' ) && hasText( commentOf( evil, 'c00000000002' ), BAD ) && hasText( all( evilThread, '.cm-approval' )[0], '<script>1</script>'+ BAD ) && inMain( evil, 'audio[data-player]' )[0].getAttribute( 'aria-label' ) === word( 'mediareview.player', BAD+ '.wav' )
		&& all( commentOf( evil, 'c00000000001' ), 'p.cm-text' )[0].textContent === '<script>1</script>'+ BAD+ '\n<b>second line</b>' );
	type( inMain( evil, 'textarea[data-reply="c00000000001"]' )[0], BAD );
	click( evil, inMain( evil, 'button[data-reply-send="c00000000001"]' )[0] );
	await settle();
	check( 'what the owner types is posted as it is, with every character, and what comes back is shown as text', evil.last( 'crm-mediareview/answer' ).data.text === BAD && markup( evil ) === 0 && hasText( inMain( evil, 'li.cm' ).pop(), BAD ) );
	check( 'the dialog that asks before a deletion shows the name of the member as text', ( function() { click( evil, inMain( evil, 'button[data-delete="c00000000001"]' )[0] ); return true } )() && ( await settle(), all( lastDialog( evil ), 'img' ).length === 0 && hasText( lastDialog( evil ), '<b>'+ BAD+ '</b>' ) ) );

	const hostileOverview = await ( async function() {
		const v = world( { hash : '#overview', answers : server( { 'crm/overview' : function() { return [ 200, { summary : { clients : 2 }, needs : [ { kind : 'approved', package : MEDIA, count : 2, days : 14, items : [ { file : 'f1', name : BAD, project : '12', project_title : BAD, client_id : 1, client_title : BAD, at : '2026-11-22T09:30:00Z' }, { file : 'f2', name : 'x', project : '"><img src=x>', project_title : '', client_id : 1, client_title : '', at : '2026-11-22T09:30:00Z' } ] } ],
			packages : { [MEDIA] : { index : true, count : 2, files : 2, list : [ { file : 'f1', name : BAD, count : 1, project : '12', project_title : BAD }, { file : 'f2', name : '<b>x</b>', count : 1, project : '"><img src=x>', project_title : '' } ] } } } ] } } ) } );
		await settle();
		return v;
	} )();
	check( 'the block of the overview and the line of the approvals show names of files, titles of projects and names of clients as text; an id of a project that is no id is no link', markup( hostileOverview ) === 0 && hasText( inMain( hostileOverview, '#mediareview-comments' )[0], BAD ) && hasText( inMain( hostileOverview, '#needs-approved' )[0].parentNode, BAD )
		&& inMain( hostileOverview, '#mediareview-comments a' ).length === 1 && inMain( hostileOverview, '#mediareview-comments a' )[0].getAttribute( 'href' ) === '#project-12-files' );

	// === J. A file that cannot be played, an address that is no address of the site
	const gone = await tab( { media : { fileId : 'f00000000006' } } );
	click( gone, opener( gone, 'f00000000006' ) );
	await settle();
	check( 'a file whose bytes were taken from the server has its thread, and no player: the thread says that it cannot be played', gone.all( 'crm-mediareview/comments' ).length === 1 );
	const unplayable = await tab( { media : { playable : false } } );
	click( unplayable, opener( unplayable, 'f00000000002' ) );
	await settle();
	check( 'a file the server says cannot be played has no player and says so; the times are no buttons and the owner can still answer', inMain( unplayable, 'audio' ).length === 0 && inMain( unplayable, 'video' ).length === 0 && hasText( holderOf( unplayable, 'f00000000002' ), texts['mediareview.unplayable'] ) && inMain( unplayable, 'button[data-seek]' ).length === 0
		&& hasText( commentOf( unplayable, 'c00000000001' ), '0:12' ) && inMain( unplayable, 'button[data-reply-send]' ).length === 3 );
	const wrong = filesOf();
	wrong[0].url = 'javascript:alert(1)';
	wrong[1].url = '//evil.example/x.wav';
	const unsafe = await tab( { list : wrong } );
	click( unsafe, opener( unsafe, 'f00000000002' ) );
	await settle();
	check( 'an address that is no path of the site and no https address is not given to a player', inMain( unsafe, 'audio' ).length === 0 && hasText( holderOf( unsafe, 'f00000000002' ), texts['mediareview.unplayable'] ) );
	const video = filesOf();
	video[0].mime = 'video/mp4';
	const watch = await tab( { list : video, world : { playRefused : true } } );
	click( watch, opener( watch, 'f00000000002' ) );
	await settle();
	click( watch, inMain( watch, 'button[data-seek]' )[0] );
	await settle();
	check( 'a video file has a video element; a browser that does not let the page play leaves the element where the click took it, and the suite has no promise left rejected', inMain( watch, 'video[data-player="f00000000002"]' ).length === 1 && inMain( watch, 'video' )[0].currentTime === 12.4 && inMain( watch, 'audio' ).length === 0 );
	const portalOff = await tab( { world : { portal : false } } );
	click( portalOff, opener( portalOff, 'f00000000002' ) );
	await settle();
	check( 'where the portal is off the thread says that customers cannot write, and the owner can answer', hasText( holderOf( portalOff, 'f00000000002' ), texts['mediareview.portal-off'] ) && inMain( portalOff, 'button[data-reply-send]' ).length === 3 );
	const noApproval = await tab( { media : { approval : null }, list : filesOf().map( function( one ) { delete one.packages[MEDIA]; return one } ) } );
	check( 'a list the hook of the rows said nothing of has no counter that counts, no line and no mark that is seen', inMain( noApproval, '.cm-line' ).length === 0 && inMain( noApproval, '.cm-mark' ).filter( function( one ) { return one.hidden !== true } ).length === 0 && textOf( inMain( noApproval, 'tr[data-id="f00000000002"] .cm-count' )[0] ) === word( 'mediareview.count', 0, 0 ) );
	const odd = filesOf();
	odd[0].packages[MEDIA] = { total : 'many', open : -3, approved : { at : 5 } };
	odd[1].packages = null;
	const oddWorld = await tab( { list : odd } );
	check( 'what the hook of the rows said in a form that is none is read as nothing: zeros, no mark of approval, and the list is there', textOf( inMain( oddWorld, 'tr[data-id="f00000000002"] .cm-count' )[0] ) === word( 'mediareview.count', 0, 0 ) && line( oddWorld, 'f00000000002' ) === undefined && inMain( oddWorld, '#project-files-list tbody tr[data-id]' ).length === 6 && oddWorld.errors.length === 0 );

	// === K. The overview: the block, the line of the approvals
	const overviewBody = function( more ) { return [ 200, Object.assign( { summary : { clients : 2 }, needs : [], packages : { [MEDIA] : { index : true, count : 3, files : 2, list : [ { file : 'f2', name : 'Mix.02.wav', count : 2, project : '12', project_title : 'Winter EP' }, { file : 'f6', name : 'Demo.mp3', count : 1, project : '', project_title : '' } ] } } }, more || {} ) ] };
	const ovw = world( { hash : '#overview', answers : server( { 'crm/overview' : function() { return overviewBody( { needs : [ { kind : 'approved', package : MEDIA, count : 1, days : 14, items : [ { file : 'f2', name : 'Mix.02.wav', project : '12', project_title : 'Winter EP', client_id : 1, client_title : 'Nordlicht Records GmbH', at : '2026-11-22T09:30:00Z' } ] } ] } ) } } ) } );
	await settle();
	const block = inMain( ovw, '#mediareview-comments' )[0];
	check( 'the block of the overview counts the open comments and the files they are on, and names each file with its project as a link to the tab of the files', block !== undefined && hasText( block, word( 'mediareview.block-many', 3, 2 ) ) && all( block, 'li' ).length === 2 && all( block, 'a' ).length === 1 && all( block, 'a' )[0].getAttribute( 'href' ) === '#project-12-files'
		&& hasText( all( block, 'li' )[0], word( 'mediareview.mark-open', 2 ) ) );
	check( 'the line of the need approved counts the approvals of the days, and a line under it names the version, its project, the client and the time', hasText( inMain( ovw, '#needs-approved' )[0], word( 'mediareview.need-approved-one', 1 ) ) && hasText( inMain( ovw, '#needs-approved' )[0], word( 'mediareview.need-days', 14 ) )
		&& inMain( ovw, 'li.sub[data-file="f2"]' ).length === 1 && hasText( inMain( ovw, 'li.sub[data-file="f2"]' )[0], 'Nordlicht Records GmbH' ) );
	const ovZero = world( { hash : '#overview', answers : server( { 'crm/overview' : function() { return overviewBody( { packages : { [MEDIA] : { index : true, count : 0, files : 0, list : [] } } } ) } } ) } );
	await settle();
	check( 'no open comment: no block', inMain( ovZero, '#mediareview-comments' ).length === 0 );
	const ovUnread = world( { hash : '#overview', answers : server( { 'crm/overview' : function() { return overviewBody( { packages : { [MEDIA] : { index : false } } } ) } } ) } );
	await settle();
	check( 'an index of files that could not be read: the block says so and gives no number that would be a guess', hasText( inMain( ovUnread, '#mediareview-comments' )[0], texts['mediareview.block-unread'] ) && inMain( ovUnread, '#mediareview-comments li' ).length === 0 );

	// === L. The list of the projects
	const prj = world( { hash : '#projects', answers : server( { 'crm-projects/list' : function() { return [ 200, { missing : false, native : 'de_DE', phases : PHASES, projects : [ Object.assign( {}, PROJECTS[0], { comments_open : 3 } ), Object.assign( {}, PROJECTS[1], { done : false, comments_open : 0 } ), PROJECTS[2] ] } ] } } ) } );
	await settle();
	check( 'the list of the projects has the column Comments: the number of open ones, a zero that is muted, and a dash where the server did not say', inMain( prj, 'th' ).some( function( th ) { return textOf( th ) === texts['mediareview.col-head'] } ) && inMain( prj, '.cm-count.open' ).length === 1 && textOf( inMain( prj, '.cm-count.open' )[0] ) === '3'
		&& inMain( prj, '.cm-count.muted' ).length === 1 && textOf( inMain( prj, '.cm-count.muted' )[0] ) === '0' && textOf( inMain( prj, 'tr[data-id="14"]' )[0] ).indexOf( '–' ) !== -1 );

	// === M. Where the package is off, and where crm-files is not there
	const off = world( { hash : '#project-12-files', mediareview : false, answers : answers().answers } );
	await settle();
	check( 'the package off: no counter, no line, no mark, no column in the list of the projects, nothing asked of the server', inMain( off, '.cm-count' ).length === 0 && inMain( off, '.cm-line' ).length === 0 && inMain( off, '.cm-mark' ).length === 0 && off.all( 'crm-mediareview/comments' ).length === 0 && off.errors.length === 0 );
	const offOv = world( { hash : '#overview', mediareview : false, answers : server( { 'crm/overview' : function() { return overviewBody( { needs : [ { kind : 'approved', package : MEDIA, count : 1, days : 14, items : [] } ] } ) } } ) } );
	await settle();
	check( 'the package off: the overview has no block and no line of approvals', inMain( offOv, '#mediareview-comments' ).length === 0 && inMain( offOv, '#needs-approved' ).length === 0 && offOv.errors.length === 0 );
	const offProj = world( { hash : '#projects', mediareview : false, answers : server() } );
	await settle();
	check( 'the package off: the list of the projects has no number in the cells of the column and no request', inMain( offProj, '.cm-count' ).length === 0 && offProj.all( 'crm-mediareview/comments' ).length === 0 && offProj.errors.length === 0 );
	const noFiles = world( { hash : '#project-12-files', files : false, answers : answers().answers } );
	await settle();
	check( 'the script of crm-files not there: the script docks to nothing, raises no error and leaves no dead surface', inMain( noFiles, '.cm-count' ).length === 0 && inMain( noFiles, '.cm-line' ).length === 0 && noFiles.errors.length === 0 );
	const noMedia = world( { hash : '#project-12-files', script : false, answers : answers().answers } );
	await settle();
	check( 'crm-files without the script of the package: the list is as it is, no column, no line, and no request for comments', inMain( noMedia, '#project-files-list tbody tr[data-id]' ).length === 6 && inMain( noMedia, '.cm-count' ).length === 0 && noMedia.all( 'crm-mediareview/comments' ).length === 0 && noMedia.errors.length === 0 );

	// === N. English
	const en = world( { hash : '#project-12-files', locale : 'en_US', answers : answers().answers } );
	await settle();
	click( en, opener( en, 'f00000000002' ) );
	await settle();
	check( 'the words are there in both languages with the same keys, and the English page uses the English ones', Object.keys( texts ).filter( function( key ) { return key.indexOf( 'mediareview.' ) === 0 } ).sort().join() === Object.keys( textsEn ).filter( function( key ) { return key.indexOf( 'mediareview.' ) === 0 } ).sort().join()
		&& textOf( inMain( en, 'tr[data-id="f00000000002"] .cm-count' )[0] ) === wordEn( 'mediareview.count', 2, 4 ) && hasText( holderOf( en, 'f00000000002' ), textsEn['mediareview.reply-send'] ) );

	check( 'nothing the script did raised an error in the page, in any of the worlds that are not made to fail', [ boot, w, broken, leaving, sentAway, focusing, spoken, noAccount, doneBusy, replyBusy, sentOnce, staleAnswer, evil, hostileOverview, gone, unplayable, unsafe, watch, portalOff, noApproval, oddWorld, ovw, ovZero, ovUnread, prj, en, keep ].every( function( one ) { if( one.errors.length > 0 ) console.log( 'ERRORS', one.errors.map( function( e ) { return String( e && e.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) } ) ); return one.errors.length === 0 } ) );

	} catch( error ) {
		check( 'the suite ran to its end: '+ ( error && error.stack ? String( error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : String( error ) ), false );
	}

	done();
} )();

/**
 *	Nino features
 *	crm-exercises-settings-js-smoke.js		What the script of the settings of the package crm-exercises does on the page of the settings of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script
 *											of the settings and the real words of the package, the answers of crm/settings-get and crm/settings-save as the server of the core gives them - with the settings the package enters where Files is on and where it is off.
 *
 *											A. the tab and its section: there with Files on and with Files off, the fields of the settings the server entered and no others, the sentence under the title
 *											B. reading: the stored numbers and the switch as the server has them, a switch that is off, the button that is off until something changed
 *											C. saving: only what changed is posted, the switch as 1 or 0, the answer of the server is what the fields hold, Ctrl+S, the toast, the button during the request
 *											D. refusals: a number the server refuses is said at its field in the sentence with the greatest number of its key, the typed text stays, the field is marked and has the focus; a refusal that is none of the numbers, a lost connection
 *											E. the page that asks before it is left with what was typed, both languages, and what the script is made of (no markup from data)
 *
 *	Usage: node features/CrmExercises/tests/crm-exercises-settings-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmExercises/tests/crm-exercises-settings-js-smoke.js
 */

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
const PACKAGES = [ 'crm-exercises-settings.js' ].map( function( name ) { return path.relative( root, path.join( featureDir, 'Surface/assets/'+ name ) ) } );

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
	const re = /^\t'\[\[\/_admin\/error\/([a-z0-9_]+)\]\]'\s*=>\s*'((?:[^'\\]|\\.)*)',$/gm;

	// The sentences of the core, and those of the Elements panel, which the page takes besides them (elements_changed and elements_delete_changed)
	[ path.join( coreDir, 'text/'+ locale+ '.php' ), path.join( root, '_admin/Nino/Modules/Elements/text/'+ locale+ '.php' ) ].forEach( function( file ) {

		const text = fs.readFileSync( file, 'utf8' );
		let found;

		while( ( found = re.exec( text ) ) )
			map['error.'+ found[1]] = found[2].replace( /\\(['\\])/g, '$1' );
	} );

	return map;
}

const own = { de_DE : wordsIn( path.join( featureDir, 'Surface/text/de_DE.php' ) ), en_US : wordsIn( path.join( featureDir, 'Surface/text/en_US.php' ) ) };
const texts = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/de_DE.php' ) ), own.de_DE );
const textsEn = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/en_US.php' ) ), own.en_US );
const serverWords = { de_DE : serverWordsOf( 'de_DE' ), en_US : serverWordsOf( 'en_US' ) };
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-exercises-settings.js' ), 'utf8' );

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
	block.textContent = JSON.stringify( { base : opts.base ?? '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', user : { name : 'crm@example.com' }, app : opts.app, perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'] ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? {} } );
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

		// The node that takes the focus is the one the page names as its active element, as in a browser
		const take = el.focus;

		el.focus = function() {
			take();
			page.activeElement = el;
		};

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
		origin : opts.origin ?? 'https://example.org',
		pathname : '/crm',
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
	PACKAGES.forEach( function( name ) { load( name, context ) } );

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

const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const yes = function( dialog ) { return all( dialog, 'button' ).pop() };
const no = function( dialog ) { return all( dialog, 'button' )[0] };

// --- what the server of the core answers for the settings of the package --------------------------------------------------

const ATTEMPTS = 'exercises_done_attempts';
const LOGGED = 'exercises_done_logged';
const HITS = 'exercises_share_hits';
const LIMITS = { [ATTEMPTS] : 10000, [HITS] : 100000 };

/**
 *	@param		{Object}	state						The settings of the package as the server holds them
 *
 *	@return		{Array}										crm/settings-get as the core answers it: the keys of the core and the keys the packages entered
 */
const settingsAnswer = function( state ) {

	const base = server()['crm/settings-get']();

	return [ 200, Object.assign( {}, base[1], { settings : Object.assign( {}, base[1].settings, state ) } ) ];
};

/**
 *	The two actions of the settings with the rules of the keys of the package (Done::cleanAttempts, Done::cleanLogged, Share::cleanHits) and the answer of the core for a value that fails: 400 crm_setting with the key as the field
 *
 *	@param		{Object}	start						The settings of the package the server enters: with the fetches of the links where Files is on
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									answers, state
 */
const settingsServer = function( start, over ) {

	const state = Object.assign( {}, start );

	return { state : state, answers : server( Object.assign( {
		'crm/settings-get' : function() { return settingsAnswer( state ) },
		'crm/settings-save' : function( data ) {

			const clean = {};

			for( const key of Object.keys( data ) ) {

				if( Object.prototype.hasOwnProperty.call( state, key ) === false )
					return [ 404, { error : 'there is no such setting', code : 'crm_setting_unknown', params : [], field : '' } ];

				const value = String( data[key] ).trim();
				const good = key === LOGGED ? ( value === '0' || value === '1' ) : ( /^[1-9][0-9]{0,5}$/.test( value ) === true && Number( value ) <= LIMITS[key] );

				if( good === false )
					return [ 400, { error : 'the setting has a wrong value', code : 'crm_setting', params : [], field : key } ];

				clean[key] = value;
			}

			Object.assign( state, clean );

			return [ 200, { settings : settingsAnswer( state )[1].settings } ];
		},
	}, over || {} ) ) };
};

const WITH_FILES = { [ATTEMPTS] : '300', [LOGGED] : '1', [HITS] : '600' };
const WITHOUT_FILES = { [ATTEMPTS] : '300', [LOGGED] : '1' };

const submit = function( w ) { fire( inMain( w, '#exercises-settings' )[0], 'submit', { target : inMain( w, '#exercises-settings' )[0], preventDefault : function() {} } ) };
const input = function( w, key ) { return inMain( w, '#f-'+ key )[0] };
const tick = function( w, key, on ) { input( w, key ).checked = on; fire( input( w, key ), 'change', { target : input( w, key ) } ) };
const said = function( w, key ) { return textOf( input( w, key ).parentNode ) };

( async function() {

	try {

	// === A. the script, the tab and its section
	check( 'the script compiles', ( function() { try { new vm.Script( script, { filename : 'crm-exercises-settings.js' } ); return true; } catch( error ) { return false; } } )() );
	check( 'it builds no markup from data, sets no style and no handler of an attribute, and runs no text as code: no innerHTML, no style, no on-attribute, no eval', /innerHTML|insertAdjacentHTML|outerHTML|document\.write|\beval\s*\(|new Function|setAttribute\( *'(style|on[a-z]+)'|\.style\b/.test( script ) === false );

	const files = settingsServer( WITH_FILES );
	const on = world( { hash : '#settings/exercises', answers : files.answers } );
	await settle();
	const tabs = on.win.Nino.crm.settings.tabs();
	check( 'the settings have the tab Exercises with the one section of the package, whether the portal is on or not: the script registers both and nothing else', tabs.some( function( tab ) { return tab.key === 'exercises' && tab.sections.join() === 'exercises-settings' } ) && on.errors.length === 0 );
	check( 'the tab is called as the words say and is the one that is open', inMain( on, '#tab-exercises' ).length === 1 && textOf( inMain( on, '#tab-exercises' )[0] ) === texts['exercises.settings-tab'] && inMain( on, '#tab-exercises' )[0].getAttribute( 'aria-selected' ) === 'true' );
	check( 'with Files on the section has the three fields, each with its label and its sentence of what it does: the tries, the fetches of the links and the switch of the logbook', inMain( on, '#exercises-settings' ).length === 1 && [ ATTEMPTS, HITS, LOGGED ].every( function( key ) { return input( on, key ) !== undefined } )
		&& hasText( inMain( on, '#exercises-settings' )[0], texts['exercises.settings-attempts'] ) && hasText( inMain( on, '#exercises-settings' )[0], texts['exercises.settings-hits'] ) && hasText( inMain( on, '#exercises-settings' )[0], texts['exercises.settings-logged'] )
		&& hasText( inMain( on, '#exercises-settings' )[0], texts['exercises.settings-logged-hint'] ) );
	check( '...the sentence under each number says what is allowed and the default, with the numbers of its own key', said( on, ATTEMPTS ).indexOf( texts['exercises.settings-attempts-hint'].replace( '%s', '10000' ).replace( '%s', '300' ) ) !== -1 && said( on, HITS ).indexOf( texts['exercises.settings-hits-hint'].replace( '%s', '100000' ).replace( '%s', '600' ) ) !== -1 );
	check( '...and the sentence under the title names the links', hasText( inMain( on, '#exercises-settings' )[0], texts['exercises.settings-note-links'] ) );
	check( 'a number is a field of text for a whole number, with the keyboard of numbers on a phone, and the switch is a box that can be ticked; each has a label that belongs to it and the sentence it is described by', input( on, ATTEMPTS ).getAttribute( 'inputmode' ) === 'numeric' && input( on, ATTEMPTS ).type === 'text' && input( on, LOGGED ).type === 'checkbox' && input( on, LOGGED ).getAttribute( 'role' ) === 'switch'
		&& [ ATTEMPTS, HITS, LOGGED ].every( function( key ) { return inMain( on, 'label' ).some( function( label ) { return label.getAttribute( 'for' ) === 'f-'+ key } ) && String( input( on, key ).getAttribute( 'aria-describedby' ) ).length > 0 } ) );

	const off = settingsServer( WITHOUT_FILES );
	const none = world( { hash : '#settings/exercises', answers : off.answers } );
	await settle();
	check( 'where Files is off the section has the two fields of the portal and no field for the links: the server entered no such setting', input( none, ATTEMPTS ) !== undefined && input( none, LOGGED ) !== undefined && inMain( none, '#f-'+ HITS ).length === 0 && hasText( inMain( none, '#exercises-settings' )[0], texts['exercises.settings-hits'] ) === false );
	check( '...and the sentence under the title does not name the links', hasText( inMain( none, '#exercises-settings' )[0], texts['exercises.settings-note'] ) && hasText( inMain( none, '#exercises-settings' )[0], texts['exercises.settings-note-links'] ) === false && none.errors.length === 0 );

	const bare = world( { hash : '#settings/exercises', answers : server() } );
	await settle();
	check( 'a server that entered none of the three keys leaves the tab with no section and no field, and the page says nothing is wrong', inMain( bare, '#exercises-settings' ).length === 0 && bare.errors.length === 0 );

	// === B. reading
	const stored = settingsServer( { [ATTEMPTS] : '450', [LOGGED] : '0', [HITS] : '1200' } );
	const read = world( { hash : '#settings/exercises', answers : stored.answers } );
	await settle();
	check( 'the fields hold what the server has: the numbers as they are and a switch that is off as off', input( read, ATTEMPTS ).value === '450' && input( read, HITS ).value === '1200' && input( read, LOGGED ).checked === false );
	check( 'the page of the settings asks the server once and for no key of its own: the values are the ones it has read for the screen', read.all( 'crm/settings-get' ).length === 1 && read.sent().every( function( action ) { return action !== 'crm/settings-save' } ) );
	check( 'a stored 1 is a ticked switch', input( on, LOGGED ).checked === true );
	submit( read );
	await settle();
	check( 'a save with nothing changed writes nothing and says so', read.all( 'crm/settings-save' ).length === 0 && hasText( read.toast, texts['exercises.settings-same'] ) );

	// === C. saving
	const save = settingsServer( WITH_FILES );
	const w = world( { hash : '#settings/exercises', answers : save.answers } );
	await settle();
	type( input( w, ATTEMPTS ), '500', false );
	w.location.hash = '#clients';
	await settle();
	check( 'typing in a field marks the form as not saved: leaving asks the question, and the address stays where it was', w.dialogs.length === 1 && hasText( w.dialogs[0], texts['leave.title'] ) && hasText( w.dialogs[0], texts['leave.text-form'] ) && w.location.hash === '#settings/exercises' );
	click( w, no( w.dialogs[0] ) );
	await settle();
	check( '...a no keeps the form with what was typed', input( w, ATTEMPTS ).value === '500' && w.location.hash === '#settings/exercises' );
	submit( w );
	await settle();
	check( 'a save posts what was changed and only that: the number, with no other key of the package', JSON.stringify( w.last( 'crm/settings-save' ).data ) === JSON.stringify( { [ATTEMPTS] : '500' } ) );
	check( '...the server keeps it, the toast says so and the button is free', save.state[ATTEMPTS] === '500' && hasText( w.toast, texts['exercises.settings-saved'] ) && inMain( w, '#exercises-settings-save' )[0].disabled !== true );
	w.location.hash = '#clients';
	await settle();
	check( 'a form that was saved is left with no question', w.dialogs.length === 1 && w.location.hash === '#clients' );

	const second = world( { hash : '#settings/exercises', answers : save.answers } );
	await settle();
	tick( second, LOGGED, false );
	type( input( second, HITS ), '2500', false );
	submit( second );
	await settle();
	check( 'a switch is posted as 0 or 1 beside the number that was changed with it', JSON.stringify( second.last( 'crm/settings-save' ).data ) === JSON.stringify( { [HITS] : '2500', [LOGGED] : '0' } ) && save.state[LOGGED] === '0' && save.state[HITS] === '2500' );
	submit( second );
	await settle();
	check( 'what was saved is the new state: a second save with nothing changed since posts nothing', second.all( 'crm/settings-save' ).length === 1 );
	tick( second, LOGGED, true );
	submit( second );
	await settle();
	check( 'the switch is put on again with a post of its own: the one that was saved before is not posted with it', JSON.stringify( second.last( 'crm/settings-save' ).data ) === JSON.stringify( { [LOGGED] : '1' } ) && save.state[LOGGED] === '1' );

	// The server's answer is what the fields hold: a value it writes in another form (a leading blank) comes back as it keeps it
	const keeps = settingsServer( WITH_FILES );
	const sp = world( { hash : '#settings/exercises', answers : keeps.answers } );
	await settle();
	type( input( sp, ATTEMPTS ), ' 700 ', false );
	submit( sp );
	await settle();
	check( 'the field shows what the server answered, and not what was typed', input( sp, ATTEMPTS ).value === '700' && keeps.state[ATTEMPTS] === '700' );

	// Ctrl+S saves the form that holds the focus, and the button is off while the request runs
	let release = null;
	const held = settingsServer( WITH_FILES );
	const inner = held.answers['crm/settings-save'];
	held.answers['crm/settings-save'] = function( data ) { return new Promise( function( resolve ) { release = function() { resolve( inner( data ) ) } } ) };
	const keyed = world( { hash : '#settings/exercises', answers : held.answers } );
	await settle();
	type( input( keyed, ATTEMPTS ), '900', false );
	input( keyed, ATTEMPTS ).focus();
	const kept = press( keyed, 's', input( keyed, ATTEMPTS ), { ctrlKey : true } );
	await settle();
	check( 'Ctrl+S is the Save of the section: it posts, and the browser is kept from saving the page', kept === true && keyed.all( 'crm/settings-save' ).length === 1 && JSON.stringify( keyed.last( 'crm/settings-save' ).data ) === JSON.stringify( { [ATTEMPTS] : '900' } ) );
	check( '...the button is off while the request runs', inMain( keyed, '#exercises-settings-save' )[0].disabled === true );
	press( keyed, 's', input( keyed, ATTEMPTS ), { ctrlKey : true } );
	await settle();
	check( '...and a second Ctrl+S while it runs does not post it twice', keyed.all( 'crm/settings-save' ).length === 1 );
	release();
	await settle();
	check( '...the answer frees the button and the toast says it is saved', inMain( keyed, '#exercises-settings-save' )[0].disabled !== true && hasText( keyed.toast, texts['exercises.settings-saved'] ) && held.state[ATTEMPTS] === '900' );

	// Enter in a number field is the Save of the form: the submit of the browser
	check( 'the form is a form with a button of type submit, so that Enter in a field saves it, and the button says Save', inMain( keyed, '#exercises-settings-save' )[0].type === 'submit' && textOf( inMain( keyed, '#exercises-settings-save' )[0] ) === texts['settings.save'] );

	// === D. refusals
	for( const [ key, typed, top ] of [ [ ATTEMPTS, '0', 10000 ], [ ATTEMPTS, '10001', 10000 ], [ ATTEMPTS, '0300', 10000 ], [ ATTEMPTS, '-5', 10000 ], [ ATTEMPTS, '', 10000 ], [ ATTEMPTS, 'many', 10000 ], [ HITS, '100001', 100000 ], [ HITS, '1e3', 100000 ] ] ) {

		const bad = settingsServer( WITH_FILES );
		const r = world( { hash : '#settings/exercises', answers : bad.answers } );
		await settle();
		type( input( r, key ), typed, false );
		submit( r );
		await settle();

		const sentence = texts['error.crm_exercises_setting'].replace( '%s', '1' ).replace( '%s', String( top ) );

		check( 'the number '+ JSON.stringify( typed )+ ' of '+ key+ ' is refused by the server and said at its field: a whole number from 1 to '+ top+ ', the typed text kept, the field marked and focused, the sentence in the toast',
			bad.state[key] === WITH_FILES[key] && input( r, key ).value === typed && hasText( input( r, key ).parentNode, sentence ) && input( r, key ).classList.contains( 'err' ) && input( r, key ).getAttribute( 'aria-invalid' ) === 'true' && r.page.activeElement === input( r, key ) && hasText( r.toast, sentence ) );
	}

	const other = settingsServer( WITH_FILES );
	const o = world( { hash : '#settings/exercises', answers : other.answers } );
	await settle();
	type( input( o, ATTEMPTS ), '0', false );
	type( input( o, HITS ), '700', false );
	submit( o );
	await settle();
	check( 'a refusal at one field marks that field only: the field of the other number has no mark and is not written either', input( o, ATTEMPTS ).classList.contains( 'err' ) && input( o, HITS ).classList.contains( 'err' ) === false && other.state[HITS] === '600' && textOf( input( o, HITS ).parentNode ).indexOf( texts['error.crm_exercises_setting'].slice( 0, 12 ) ) === -1 );
	type( input( o, ATTEMPTS ), '250', false );
	check( 'typing in the marked field takes its mark and its sentence away', input( o, ATTEMPTS ).classList.contains( 'err' ) === false && input( o, ATTEMPTS ).getAttribute( 'aria-invalid' ) === null && hasText( input( o, ATTEMPTS ).parentNode, texts['error.crm_exercises_setting'].slice( 0, 12 ) ) === false );
	submit( o );
	await settle();
	check( '...and the next save writes both numbers', JSON.stringify( o.last( 'crm/settings-save' ).data ) === JSON.stringify( { [ATTEMPTS] : '250', [HITS] : '700' } ) && other.state[ATTEMPTS] === '250' && other.state[HITS] === '700' && input( o, ATTEMPTS ).classList.contains( 'err' ) === false );

	// A refusal that is none of the numbers is said in the words of its code, and one that has no words in the words of the page
	const gone = settingsServer( WITH_FILES, { 'crm/settings-save' : function() { return [ 404, { error : 'x', code : 'crm_setting_unknown', params : [], field : '' } ] } } );
	const g = world( { hash : '#settings/exercises', answers : gone.answers } );
	await settle();
	type( input( g, ATTEMPTS ), '10', false );
	submit( g );
	await settle();
	check( 'a setting that the server does not know is said in the words of its code, and the typed text stays', hasText( g.toast, serverWords.de_DE['error.crm_setting_unknown'] ) && input( g, ATTEMPTS ).value === '10' && input( g, ATTEMPTS ).classList.contains( 'err' ) === false && inMain( g, '#exercises-settings-save' )[0].disabled !== true );

	const busy = settingsServer( WITH_FILES, { 'crm/settings-save' : function() { return [ 503, { error : 'x', code : 'crm_busy_unsure' } ] } } );
	const b = world( { hash : '#settings/exercises', answers : busy.answers } );
	await settle();
	tick( b, LOGGED, false );
	submit( b );
	await settle();
	check( 'a database that is held is a sentence in the toast, the switch keeps what the person set and the button is free to try again', b.toast.classList.contains( 'bad' ) && input( b, LOGGED ).checked === false && inMain( b, '#exercises-settings-save' )[0].disabled !== true && b.dialogs.length === 0 );

	const lost = settingsServer( WITH_FILES, { 'crm/settings-save' : function() { return 'offline' } } );
	const l = world( { hash : '#settings/exercises', answers : lost.answers } );
	await settle();
	type( input( l, ATTEMPTS ), '12', false );
	submit( l );
	await settle();
	check( 'a request that does not arrive is the sentence of a lost connection, and nothing typed is lost', hasText( l.toast, texts['error.offline'] ) && input( l, ATTEMPTS ).value === '12' && inMain( l, '#exercises-settings-save' )[0].disabled !== true );
	l.location.hash = '#clients';
	await settle();
	check( '...it is still not saved, so leaving asks', l.dialogs.length === 1 && l.location.hash === '#settings/exercises' );

	// A refusal that comes after the person left the page is not said on the page that is there then
	let late = null;
	const slow = settingsServer( WITH_FILES );
	const slowInner = slow.answers['crm/settings-save'];
	slow.answers['crm/settings-save'] = function( data ) { return new Promise( function( resolve ) { late = function() { resolve( slowInner( data ) ) } } ) };
	const s = world( { hash : '#settings/exercises', answers : slow.answers } );
	await settle();
	type( input( s, ATTEMPTS ), '0', false );
	submit( s );
	await settle();
	s.location.hash = '#clients';
	await settle();
	click( s, yes( s.dialogs[0] ) );
	await settle();
	late();
	await settle();
	check( 'an answer that comes when the page of the settings is not there says nothing on the page that is', s.location.hash === '#clients' && hasText( s.toast, texts['error.crm_exercises_setting'].slice( 0, 12 ) ) === false && s.errors.length === 0 );

	// === E. both languages
	const en = world( { hash : '#settings/exercises', locale : 'en_US', answers : settingsServer( WITH_FILES ).answers } );
	await settle();
	check( 'in English the section has the English words and no German one, and no key stands for a word', hasText( inMain( en, '#exercises-settings' )[0], textsEn['exercises.settings-attempts'] ) && hasText( inMain( en, '#exercises-settings' )[0], textsEn['exercises.settings-hits'] ) && hasText( inMain( en, '#exercises-settings' )[0], textsEn['exercises.settings-logged'] )
		&& hasText( inMain( en, '#exercises-settings' )[0], texts['exercises.settings-attempts'] ) === false && /\bexercises\.[a-z-]+/.test( textOf( inMain( en, '#exercises-settings' )[0] ) ) === false && textOf( inMain( en, '#tab-exercises' )[0] ) === textsEn['exercises.settings-tab'] );
	type( input( en, ATTEMPTS ), '0', false );
	submit( en );
	await settle();
	check( 'a refusal is said in English with the greatest number of its key', hasText( input( en, ATTEMPTS ).parentNode, textsEn['error.crm_exercises_setting'].replace( '%s', '1' ).replace( '%s', '10000' ) ) );
	check( 'both languages have the same words for the section, each with the same places for a value, none empty, and every word the script asks for is one of them', ( function() {

		const keys = Object.keys( own.de_DE ).filter( function( key ) { return key.indexOf( 'exercises.settings-' ) === 0 || key === 'error.crm_exercises_setting' } );
		const asked = new Set( ( script.match( /'(exercises\.settings-[a-z-]+)'/g ) || [] ).map( function( one ) { return one.slice( 1, -1 ) } ) );

		return keys.length === 14 && keys.every( function( key ) { return typeof own.en_US[key] === 'string' && own.de_DE[key] !== '' && own.en_US[key] !== '' && own.de_DE[key].split( '%s' ).length === own.en_US[key].split( '%s' ).length } )
			&& Array.from( asked ).every( function( key ) { return keys.includes( key ) } ) && keys.filter( function( key ) { return key !== 'error.crm_exercises_setting' } ).every( function( key ) { return asked.has( key ) } );
	} )() );
	check( 'the sentences say Workbench, as the terms of the surface have it, and never Werkstatt', Object.keys( own.de_DE ).filter( function( key ) { return key.indexOf( 'exercises.settings-' ) === 0 } ).every( function( key ) { return own.de_DE[key].indexOf( 'Werkstatt' ) === -1 } ) );

	// What a person typed - markup, brackets and all - stays text: a refusal that comes with such text in the sentence does not make markup of it
	const evil = '<img src=x onerror=alert(1)> [[/project/company/general/name]]';
	const text = settingsServer( WITH_FILES );
	const t = world( { hash : '#settings/exercises', answers : text.answers } );
	await settle();
	type( input( t, ATTEMPTS ), evil, false );
	submit( t );
	await settle();
	check( 'what is typed stays text: a number that is markup is refused as any other, in the field as it was typed, and the page has no image of it', input( t, ATTEMPTS ).value === evil && all( t.main, 'img' ).length === 0 && text.state[ATTEMPTS] === '300' );

	check( 'nothing the script did raised an error in the page, in any of the worlds', [ on, none, bare, read, w, second, sp, keyed, o, g, b, l, s, en, t ].every( function( one ) { return one.errors.length === 0 } ) );

	} catch( error ) {
		check( 'the suite ran to its end: '+ ( error && error.stack ? String( error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : String( error ) ), false );
	}

	done();
} )();

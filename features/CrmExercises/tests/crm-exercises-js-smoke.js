/**
 *	Nino features
 *	crm-exercises-js-smoke.js		What the script of the package crm-exercises does on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script
 *									of the package and the one of its tab, the real words of both, the answers of the actions as the server of the package gives them - the library, the media, the actions elements/* of the endpoint, the upload.
 *
 *									A. the script and what it registers: a page with its addresses, an entry of the rail
 *									B. the list: the exercises with their media and assignments, the switch for the hidden ones, the search, a name that the tables have and the type has not, the states of a library that cannot be read
 *									C. a new exercise: what is checked, what is sent, where the refusal stands
 *									D. one exercise: its form, the two windows (save and delete), the question before a deletion and the sentence of a veto, what an account without the permission of the Elements panel sees
 *									E. the media: the row of each kind, what is looked at and played, the label, the order, the link to share and its copy, the way to delete, what an account without the permission of Files sees
 *									F. the upload: the chunks, the progress, each refusal of Files in the sentence of the package, the web server that takes no large request, the session that ended
 *									G. the short names 00002 and 2, both languages, and what a person typed - markup, brackets and all - that stays text
 *									H. the tab Exercises of the card of a client, with the real script of the tab: the plan with its rows, the stand of each account, the fields that are off without a day, the one Save and its writes in order, up and down,
 *									   taking out with and without a question, adding with a search and more than one choice, the two windows (409), a type that cannot be read, a client that is gone, both languages, and text that stays text
 *
 *									I. the tab Standard plans of the page: the list, a new plan, one plan with its lines (distance in days, no rhythm without one), the Save in its order with the state of each answer, the two windows (409), adding, moving,
 *									   taking out, deleting with a question, input that is not left without one, what an exercise says of the standard plans it is in, the sentence of the logbook
 *									J. adding a standard plan to the plan of a client: the dialog with the choice and the start day, with and without a distance, the lines that are left out, the state of the plan and of the standard plan,
 *									   input that was not saved is asked about first, every refusal in its sentence
 *
 *	Usage: node features/CrmExercises/tests/crm-exercises-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmExercises/tests/crm-exercises-js-smoke.js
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
const PACKAGES = [ 'crm-exercises.js', 'crm-exercises-plan.js' ].map( function( name ) { return path.relative( root, path.join( featureDir, 'Surface/assets/'+ name ) ) } );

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
const script = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-exercises.js' ), 'utf8' );
const planScript = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-exercises-plan.js' ), 'utf8' );
const settingsScript = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-exercises-settings.js' ), 'utf8' );
const sheet = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-exercises.css' ), 'utf8' );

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
 *	@param		{string}	sentence				A word of the package with its places, %s
 *	@param		{...*}		values						What goes into them, in order
 *
 *	@return		{string}									The sentence as the script fills it: each %s by the next value, in one pass
 */
function filled( sentence, ...values ) {

	let n = 0;

	return sentence.replace( /%s/g, function() { return String( values[n++] ) } );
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


// --- what the server of the package answers ----------------------------------------------------------------------------

const DATA = { elements : true, files : true, native : 'de_DE', chunk : 1000 };
const packages_ = function( over ) { return { 'crm-exercises' : Object.assign( {}, DATA, over || {} ) } };
const LINK = 'https://example.org/.crm/exercises/shared/Tok3nTok3nTok3nTok3nTok3nTok3nTok3nTok3nTok';

const clone = function( value ) { return JSON.parse( JSON.stringify( value ) ) };

/**
 *	@param		{number}	id
 *	@param		{string}	kind
 *	@param		{Object}	[more]
 *
 *	@return		{Object}									A medium as crm-exercises/media has it
 */
const medium = function( id, kind, more ) {

	const ext = { image : 'png', pdf : 'pdf', video : 'mp4', audio : 'mp3', link : '' }[kind];

	return Object.assign( { id : id, exercise : '00001', kind : kind, label : '', url : '', file : kind === 'link' ? '' : 'f'+ id, name : kind === 'link' ? '' : 'file-'+ id+ '.'+ ext, ext : ext, size : kind === 'link' ? 0 : 2048, mime : '', width : 0, height : 0, position : id - 11, created : '2026-12-01T10:00:00Z', state : 'ok', share : null }, more || {} );
};

const MEDIA = [
	medium( 11, 'image', { label : 'Notenblatt', name : 'tone.png', size : 3145728, width : 640, height : 480 } ),
	medium( 12, 'pdf', { name : 'exercises.plan-pdf', share : { path : '/.crm/exercises/shared/'+ LINK.split( '/' ).pop(), url : LINK } } ),
	medium( 13, 'video', { label : 'Vorspiel', name : 'clip.mp4', size : 52428800 } ),
	medium( 14, 'audio', { name : 'take.mp3' } ),
	medium( 15, 'link', { url : 'https://example.org/a?b=[c]', label : '' } ),
	medium( 16, 'video', { name : 'lost.mp4', state : 'gone' } ),
	medium( 17, 'pdf', { name : 'away.pdf', state : 'missing' } ),
];

const LIBRARY = [
	{ id : '00001', exists : true, media : 7, assignments : 2, templates : 1, plans : [ { id : 1, title : 'Aufbau [[x]] <b>fett</b>' } ] },
	{ id : '00002', exists : true, media : 0, assignments : 0, templates : 0 },
	{ id : '00003', exists : true, media : 0, assignments : 0, templates : 0 },
	{ id : '2', exists : true, media : 1, assignments : 0, templates : 0 },
	{ id : '00009', exists : false, media : 1, assignments : 4, templates : 0 },
];

const ELEMENTS = [
	{ uri : '00001', label : 'Tonleitern', values : { title : 'Tonleitern', description : 'Rauf und runter\nin Dur', hidden : false } },
	{ uri : '00002', label : 'Atmung', values : { title : 'Atmung', description : '', hidden : false } },
	{ uri : '00003', label : 'Alte Übung', values : { title : 'Alte Übung', description : '', hidden : true } },
	{ uri : '2', label : 'Zwei', values : { title : 'Zwei', description : '', hidden : false } },
];

/**
 *	The answers of the endpoint for the library, with the state they change: what is posted is kept and what is read afterwards is what was posted
 *
 *	@param		{Object}	[over]						Answers that take the place of the ones below
 *	@param		{Object}	[start]						media, library, elements: what the server holds at the start
 *
 *	@return		{Object}									answers and state
 */
const library = function( over, start ) {

	// What is answered is a copy: the page holds what it was told, and what the server holds afterwards is another thing
	const ok = function( body ) { return [ 200, clone( body ) ] };
	const state = Object.assign( { media : clone( MEDIA ), library : clone( LIBRARY ), elements : clone( ELEMENTS ), made : 3, uploads : [], dropped : [] }, start || {} );
	const rowOf = function( uri ) { return state.elements.find( function( row ) { return row.uri === uri } ) };
	const find = function( id ) { return state.media.find( function( one ) { return one.id === Number( id ) } ) };
	const listing = function( exercise ) { return state.media.filter( function( one ) { return exercise === undefined || one.exercise === exercise } ).map( function( one, at ) { return Object.assign( {}, one, { position : at } ) } ) };
	const answers = {
		'crm-exercises/library' : function() { return ok( { exercises : state.library } ) },
		'elements/list' : function() { return ok( { columns : [ 'title', 'description', 'hidden' ], elements : state.elements } ) },
		'elements/get' : function( data ) {
			const row = rowOf( data.uri );
			return row === undefined ? [ 404, { error : 'x', code : 'crm_elements_unknown', field : 'uri' } ] : ok( { global : clone( row.values ), locales : {}, raw : {} } );
		},
		'elements/save' : function( data ) {

			if( data.isNew === true ) {

				const uri = String( ++state.made ).padStart( 5, '0' );

				state.elements.push( { uri : uri, label : data.fields.title, values : clone( data.fields ) } );
				state.library.push( { id : uri, exists : true, media : 0, assignments : 0, templates : 0 } );

				return ok( { element : Object.assign( { '.uri' : '/crm-exercises/'+ uri }, data.fields ), nextUri : '' } );
			}

			const row = rowOf( data.uri );

			if( row === undefined )
				return [ 404, { error : 'x', code : 'crm_elements_unknown', field : 'uri' } ];

			const clash = Object.keys( data.was || {} ).filter( function( key ) { return row.values[key] !== data.was[key] } );

			if( clash.length > 0 )
				return [ 409, { error : 'x', code : 'elements_changed', params : [ clash.join( ', ' ), clash[0] ], stored : clone( row.values ) } ];

			Object.assign( row.values, data.fields );
			row.label = row.values.title;

			return ok( { element : Object.assign( { '.uri' : '/crm-exercises/'+ data.uri }, row.values ), nextUri : '' } );
		},
		'elements/delete' : function( data ) {

			const at = state.elements.findIndex( function( row ) { return row.uri === data.uri } );
			const entry = state.library.find( function( one ) { return one.id === data.uri } );

			if( at === -1 )
				return [ 404, { error : 'x', code : 'crm_elements_unknown', field : 'uri' } ];

			if( JSON.stringify( data.was.global ) !== JSON.stringify( state.elements[at].values ) )
				return [ 409, { error : 'x', code : 'elements_delete_changed', stored : { global : clone( state.elements[at].values ), locales : {} } } ];

			if( entry.assignments > 0 || entry.templates > 0 )
				return [ 409, { error : 'Diese Übung ist einem Kunden zugewiesen.', code : 'crm_elements_vetoed' } ];

			state.elements.splice( at, 1 );
			state.library.splice( state.library.indexOf( entry ), 1 );

			return ok( {} );
		},
		'crm-exercises/media' : function( data ) { return ok( { exercise : data.exercise, media : listing( data.exercise ) } ) },
		'crm-exercises/media-move' : function( data ) {

			const ids = data.ids.map( Number );

			// The set of the media and the order they were read in are the server's to compare
			if( ids.slice().sort().join() !== state.media.map( function( one ) { return one.id } ).sort().join() || data.was.join() !== state.media.map( function( one ) { return one.id } ).join() )
				return [ 409, { error : 'x', code : 'crm_exercises_media_changed', media : listing() } ];

			state.media = ids.map( find );

			return ok( { exercise : data.exercise, media : listing() } );
		},
		'crm-exercises/media-label' : function( data ) {

			const one = find( data.id );

			if( one === undefined )
				return [ 404, { error : 'x', code : 'crm_exercises_media' } ];

			if( one.label !== data.was )
				return [ 409, { error : 'x', code : 'crm_exercises_media_changed', media : listing() } ];

			one.label = data.label.trim();

			return ok( { media : Object.assign( {}, one ) } );
		},
		'crm-exercises/media-delete' : function( data ) {

			const one = find( data.id );

			if( one === undefined )
				return [ 404, { error : 'x', code : 'crm_exercises_media' } ];

			state.media = state.media.filter( function( other ) { return other !== one } );
			state.dropped.push( one.id );

			return ok( { id : one.id, file : one.file === '' ? 'none' : ( one.size === 1 ? 'kept' : 'deleted' ) } );
		},
		'crm-exercises/media-link' : function( data ) {

			if( /^https:\/\/[^\s]+$/.test( data.url ) === false )
				return [ 400, { error : 'x', code : 'crm_exercises_url', field : 'url' } ];

			const one = medium( 20 + state.media.length, 'link', { exercise : data.exercise, url : data.url, label : data.label } );

			state.media.push( one );

			return ok( { media : Object.assign( {}, one ) } );
		},
		'crm-exercises/share-make' : function( data ) {

			const one = find( data.id );

			if( one === undefined )
				return [ 404, { error : 'x', code : 'crm_exercises_media' } ];

			one.share = one.share ?? { path : '/.crm/exercises/shared/NewToken', url : state.noUrl === true ? '' : 'https://example.org/.crm/exercises/shared/NewToken' };

			return ok( { id : one.id, made : true, path : one.share.path, url : one.share.url } );
		},
		'crm-exercises/share-revoke' : function( data ) {

			const one = find( data.id );

			one.share = null;

			return ok( { id : one.id, revoked : true } );
		},
		'crm-exercises/media-upload' : function( data, chunk ) {

			state.uploads.push( { data : data, chunk : chunk } );

			if( data.index + 1 < data.count )
				return ok( { upload : 'u1', index : data.index } );

			const one = medium( 30 + state.uploads.length, /\.(png|jpg)$/.test( data.name ) ? 'image' : 'pdf', { exercise : data.exercise, name : data.name, size : data.size } );

			state.media.push( one );

			return ok( { media : Object.assign( {}, one ) } );
		},
	};

	return { answers : server( Object.assign( answers, over || {} ) ), state : state };
};

const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };
const texts_of = function( nodes ) { return nodes.map( textOf ) };
const rowsOf = function( w ) { return inMain( w, '#exercises tbody tr' ).filter( function( row ) { return row.dataset.id !== undefined } ) };
const buttonOf = function( w, id, act ) { return all( inMain( w, '#media-list li' ).find( function( row ) { return row.dataset.id === String( id ) } ), 'button' ).find( function( one ) { return one.dataset.act === act } ) };
const yes = function( dialog ) { return all( dialog, 'button' ).pop() };
const no = function( dialog ) { return all( dialog, 'button' )[0] };
const clip = function( copied ) { return { writeText : function( text ) { copied.push( text ); return Promise.resolve() } } };


// --- what the server of the package answers for the plan of a client ----------------------------------------------------

const ACCOUNTS = [ { id : 'm1', name : 'Anna', email : 'anna@example.org', state : 'signed' }, { id : 'm2', name : '', email : 'ben@example.org', state : 'signed' } ];

const TITLES = { '00001' : 'Tonleitern', '00002' : 'Atmung', '00003' : 'Alte Übung', '2' : 'Zwei', '00007' : '<b>[[x]]</b> [y]' };
const HIDDEN = [ '00003' ];

const standOf = function( accounts, over ) {
	return accounts.map( function( account ) { return Object.assign( { member : account.id, whole : false, whole_at : '', done : 0, due : 0, last_day : '', last_at : '' }, ( over || {} )[account.id] || {} ) } );
};

/**
 *	@param		{number}	id
 *	@param		{string}	exercise
 *	@param		{Object}	[more]
 *
 *	@return		{Object}									An assignment as the server keeps it (the stand is what the server worked out)
 */
const assignment = function( id, exercise, more ) {
	return Object.assign( { id : id, exercise : exercise, text : '', day : '', rhythm : 'once', times : 0, mode : 'check', ticks : 0, stand : standOf( ACCOUNTS ) }, more || {} );
};

const PLAN_ITEMS = [
	assignment( 1, '00001', { text : 'Langsam [[x]] <b>fett</b>', day : '2026-12-01', rhythm : 'daily', times : 7, ticks : 4, stand : standOf( ACCOUNTS, { m1 : { done : 3, due : 7, last_day : '2026-12-10', last_at : '2026-12-10T18:00:00Z' }, m2 : { due : 7 } } ) } ),
	assignment( 2, '00002', { ticks : 1, stand : standOf( ACCOUNTS, { m1 : { whole : true, whole_at : '2026-12-03T09:00:00Z' } } ) } ),
	assignment( 3, '2', { day : '2026-12-20', rhythm : 'weekly', mode : 'permanent', stand : null } ),
	assignment( 4, '00009', { text : 'Rest' } ),
	assignment( 5, '00003' ),
];

/**
 *	The plan of client 1 as the actions of the plan answer it, with the state they change. A write that does not carry the state of the plan as it is gets the 409 with the plan; what is posted is kept in `calls` of the world
 *
 *	@param		{Object}	[start]					Parts of the state: today, view, text, items, accounts, type (false: the exercises cannot be read), client (false: no such client)
 *
 *	@return		{Object}									answers and state
 */
const plan = function( start ) {

	const state = Object.assign( { today : '2031-05-17', view : 'list', text : 'Hallo [[x]] <b>Anna</b>', stamp : 0, changed : 'S0', next : 6, type : true, client : true, accounts : clone( ACCOUNTS ), items : clone( PLAN_ITEMS ), saved : [] }, start || {} );
	const stamp = function() { return 'S'+ ( ++state.stamp ) };
	const body = function() {

		return {
			client : 1, today : state.today, plan : { view : state.view, text : state.text, changed : state.changed },
			items : state.items.map( function( item ) {
				const missing = TITLES[item.exercise] === undefined;
				return { id : item.id, exercise : item.exercise, title : TITLES[item.exercise] ?? '', missing : missing, hidden : HIDDEN.includes( item.exercise ), text : item.text, day : item.day, rhythm : item.rhythm, times : item.times, mode : item.mode, ticks : item.ticks, stand : item.stand };
			} ),
			accounts : state.accounts,
		};
	};
	const ok = function() { return [ 200, clone( body() ) ] };
	const guarded = function( data, run ) {

		if( state.client === false )
			return [ 404, { error : 'x', code : 'crm_exercises_client', field : 'client' } ];

		if( state.type === false )
			return [ 503, { error : 'x', code : 'crm_exercises_type' } ];

		if( data.was !== state.changed )
			return [ 409, Object.assign( { error : 'x', code : 'crm_exercises_changed' }, clone( body() ) ) ];

		const refused = run();

		if( refused !== undefined )
			return refused;

		state.changed = stamp();

		return ok();
	};
	const find = function( id ) { return state.items.find( function( item ) { return item.id === id } ) };
	const answers = {
		'crm-exercises/plan' : function() {
			return state.client === false ? [ 404, { error : 'x', code : 'crm_exercises_client', field : 'client' } ] : ( state.type === false ? [ 503, { error : 'x', code : 'crm_exercises_type' } ] : ok() );
		},
		'crm-exercises/plan-save' : function( data ) {
			return guarded( data, function() {
				state.saved.push( 'plan' );
				state.view = data.view;
				state.text = data.text;
			} );
		},
		'crm-exercises/item-save' : function( data ) {
			return guarded( data, function() {

				const item = find( data.id );

				if( item === undefined )
					return [ 404, { error : 'x', code : 'crm_exercises_item', field : 'id' } ];

				if( data.rhythm !== 'once' && data.day === '' )
					return [ 400, { error : 'x', code : 'crm_exercises_rhythm_day', field : 'rhythm' } ];

				state.saved.push( data.id );
				Object.assign( item, { text : data.text, day : data.day, rhythm : data.rhythm, times : data.times, mode : data.mode } );
				item.stand = data.mode === 'permanent' ? null : ( item.stand ?? standOf( state.accounts ) );
			} );
		},
		'crm-exercises/item-move' : function( data ) {
			return guarded( data, function() {

				if( data.ids.slice().sort().join() !== state.items.map( function( item ) { return item.id } ).sort().join() )
					return [ 400, { error : 'x', code : 'crm_exercises_order', field : 'ids' } ];

				state.items = data.ids.map( find );
			} );
		},
		'crm-exercises/item-add' : function( data ) {
			return guarded( data, function() {

				for( const name of data.exercises ) {

					if( TITLES[name] === undefined )
						return [ 404, { error : 'x', code : 'crm_exercises_unknown', field : 'exercises' } ];

					if( HIDDEN.includes( name ) === true )
						return [ 409, { error : 'x', code : 'crm_exercises_hidden', field : 'exercises' } ];
				}

				data.exercises.forEach( function( name ) { state.items.push( assignment( state.next++, name, { stand : standOf( state.accounts ) } ) ) } );
			} );
		},
		'crm-exercises/item-remove' : function( data ) {
			return guarded( data, function() {

				if( find( data.id ) === undefined )
					return [ 404, { error : 'x', code : 'crm_exercises_item', field : 'id' } ];

				state.items = state.items.filter( function( item ) { return item.id !== data.id } );
			} );
		},
	};

	return { answers : answers, state : state, body : body };
};

/**
 *	A world on the card of client 1 at its tab Exercises, with the plan and the library of the tests
 *
 *	@param		{Object}	[start]					The state of the plan
 *	@param		{Object}	[over]					Answers that take the place of the ones of the plan
 *	@param		{Object}	[options]				Options of the world
 *
 *	@return		{Object}									The world, and plan: the server of the plan
 */
const planned = function( start, over, options ) {

	const server_ = plan( start );
	const lib = library( Object.assign( {}, server_.answers, over || {} ), { elements : clone( ELEMENTS ).concat( [ { uri : '00007', label : 'x', values : { title : TITLES['00007'], description : '', hidden : false } } ] ) } );
	const w = world( Object.assign( { hash : '#client-1-exercises', answers : lib.answers, packages : packages_() }, options || {} ) );

	w.plan = server_;

	return w;
};

const rowsOfPlan = function( w ) { return inMain( w, '.plan-item' ) };
const rowOf = function( w, id ) { return rowsOfPlan( w ).find( function( one ) { return one.dataset.id === String( id ) } ) };
const rowButton = function( w, id, act ) { return all( rowOf( w, id ), 'button' ).find( function( one ) { return one.dataset.act === act } ) };
const field = function( w, name, id ) { return inMain( w, '#plan-'+ name+ '-'+ id )[0] };

/**
 *	A file the person chose: what the script reads of it - its name, its size and the bytes of a part
 *
 *	@param		{string}	name
 *	@param		{number}	size
 *
 *	@return		{Object}
 */
const file = function( name, size ) {
	return { name : name, size : size, slice : function( from, to ) { return { name : name, from : from, to : to } } };
};


// --- what the server of the package answers for the standard plans -------------------------------------------------------

const tline = function( id, exercise, more ) {
	return Object.assign( { id : id, exercise : exercise, text : '', day_offset : null, rhythm : 'once', times : 0, mode : 'check' }, more || {} );
};

const TEMPLATE_LIST = [
	{ id : 1, title : 'Aufbau [[x]] <b>fett</b>', changed : 'T0', items : [ tline( 1, '00001', { text : 'Langsam', day_offset : 0, rhythm : 'daily', times : 7 } ), tline( 2, '00002', { day_offset : 3 } ), tline( 3, '00009', { text : 'Rest' } ) ] },
	{ id : 2, title : 'Leer', changed : 'L0', items : [] },
	{ id : 3, title : 'Ohne Abstand', changed : 'N0', items : [ tline( 4, '2' ) ] },
];

/**
 *	The standard plans as the actions of the package answer them, with the state they change. A write that does not carry the state of the plan as it is gets the 409 with the plan
 *
 *	@param		{Object}	[start]					Parts of the state: list, type (false: the exercises cannot be read)
 *
 *	@return		{Object}									answers, state and body( id )
 */
const templates = function( start ) {

	const state = Object.assign( { list : clone( TEMPLATE_LIST ), next : 4, stamp : 0, type : true, saved : [], deleted : [] }, start || {} );
	const stamp = function() { return 'T'+ ( ++state.stamp ) + 'x' };
	const find = function( id ) { return state.list.find( function( one ) { return one.id === Number( id ) } ) };
	const listed = function() { return state.list.map( function( one ) { return { id : one.id, title : one.title, changed : one.changed, rows : one.items.length } } ) };
	const body = function( id ) {

		const one = find( id );

		return Object.assign( { templates : listed() }, id === undefined ? {} : { template : one === undefined ? null : { id : one.id, title : one.title, changed : one.changed, rows : one.items.length }, items : one === undefined ? [] : one.items.map( function( line ) {
			const missing = TITLES[line.exercise] === undefined;
			return Object.assign( {}, line, { title : TITLES[line.exercise] ?? '', missing : missing, hidden : HIDDEN.includes( line.exercise ) } );
		} ) } );
	};
	const ok = function( id ) { return [ 200, clone( body( id ) ) ] };
	const guarded = function( data, run ) {

		if( state.type === false )
			return [ 503, { error : 'x', code : 'crm_exercises_type' } ];

		const one = find( data.template );

		if( one === undefined )
			return [ 404, { error : 'x', code : 'crm_exercises_template', field : 'template' } ];

		if( data.was !== one.changed )
			return [ 409, Object.assign( { error : 'x', code : 'crm_exercises_template_changed' }, clone( body( one.id ) ) ) ];

		const refused = run( one );

		if( refused !== undefined )
			return refused;

		one.changed = stamp();

		return ok( one.id );
	};
	const answers = {
		'crm-exercises/templates' : function( data ) {

			if( state.type === false && data.template !== undefined )
				return [ 503, { error : 'x', code : 'crm_exercises_type' } ];

			if( data.template === undefined )
				return ok();

			return find( data.template ) === undefined ? [ 404, { error : 'x', code : 'crm_exercises_template', field : 'template' } ] : ok( data.template );
		},
		'crm-exercises/template-save' : function( data ) {

			if( data.template === undefined ) {

				if( String( data.title ).trim() === '' )
					return [ 400, { error : 'x', code : 'crm_exercises_title', field : 'title' } ];

				const made = { id : state.next++, title : data.title, changed : stamp(), items : [] };

				state.list.push( made );
				state.saved.push( 'make' );

				return ok( made.id );
			}

			return guarded( data, function( one ) {
				state.saved.push( 'title' );
				one.title = data.title;
			} );
		},
		'crm-exercises/template-delete' : function( data ) {

			const one = find( data.template );

			if( one === undefined )
				return [ 404, { error : 'x', code : 'crm_exercises_template', field : 'template' } ];

			if( data.was !== one.changed )
				return [ 409, Object.assign( { error : 'x', code : 'crm_exercises_template_changed' }, clone( body( one.id ) ) ) ];

			state.list = state.list.filter( function( other ) { return other !== one } );
			state.deleted.push( one.id );

			return ok();
		},
		'crm-exercises/template-item-add' : function( data ) {
			return guarded( data, function( one ) {
				data.exercises.forEach( function( name ) { one.items.push( tline( 100 + one.items.length + state.stamp, name ) ) } );
			} );
		},
		'crm-exercises/template-item-save' : function( data ) {
			return guarded( data, function( one ) {

				const line = one.items.find( function( item ) { return item.id === data.id } );

				if( line === undefined )
					return [ 404, { error : 'x', code : 'crm_exercises_template_item', field : 'id' } ];

				if( data.rhythm !== 'once' && data.day_offset === null )
					return [ 400, { error : 'x', code : 'crm_exercises_rhythm_day', field : 'rhythm' } ];

				state.saved.push( data.id );
				Object.assign( line, { text : data.text, day_offset : data.day_offset, rhythm : data.rhythm, times : data.times, mode : data.mode } );
			} );
		},
		'crm-exercises/template-item-move' : function( data ) {
			return guarded( data, function( one ) { one.items = data.ids.map( function( id ) { return one.items.find( function( item ) { return item.id === id } ) } ) } );
		},
		'crm-exercises/template-item-remove' : function( data ) {
			return guarded( data, function( one ) {

				if( one.items.some( function( item ) { return item.id === data.id } ) === false )
					return [ 404, { error : 'x', code : 'crm_exercises_template_item', field : 'id' } ];

				one.items = one.items.filter( function( item ) { return item.id !== data.id } );
			} );
		},
	};

	return { answers : answers, state : state, body : body, find : find };
};

/**
 *	The adding of a standard plan to the plan of client 1, as the server does it: the lines of exercises that are gone are left out and named, the days are the start day and the distance
 *
 *	@param		{Object}	server_						The plan( ) of the test
 *	@param		{Object}	tpl								The templates( ) of the test
 *	@param		{Object}	data
 *
 *	@return		{Array}										[ status, body ]
 */
const applying = function( server_, tpl, data ) {

	const state = server_.state;
	const one = tpl.find( data.template );

	if( one === undefined )
		return [ 404, { error : 'x', code : 'crm_exercises_template', field : 'template' } ];

	if( data.template_was !== one.changed )
		return [ 409, { error : 'x', code : 'crm_exercises_template_changed', standard : clone( { template : tpl.body( one.id ).template, items : tpl.body( one.id ).items } ) } ];

	if( data.was !== state.changed )
		return [ 409, Object.assign( { error : 'x', code : 'crm_exercises_changed' }, clone( server_.body() ) ) ];

	if( one.items.length === 0 )
		return [ 400, { error : 'x', code : 'crm_exercises_template_empty' } ];

	const dated = one.items.some( function( line ) { return line.day_offset !== null } );

	if( dated === true && ( /^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test( data.start ) === false || data.start < '2000-01-01' || data.start > '2100-12-31' ) )
		return [ 400, { error : 'x', code : 'crm_exercises_start', field : 'start' } ];

	const skipped = [];
	let made = 0;

	one.items.forEach( function( line ) {

		if( TITLES[line.exercise] === undefined ) {
			skipped.push( { exercise : line.exercise, text : line.text } );
			return;
		}

		const day = line.day_offset === null ? '' : new Date( Date.parse( data.start+ 'T00:00:00Z' ) + line.day_offset * 86400000 ).toISOString().slice( 0, 10 );

		state.items.push( assignment( state.next++, line.exercise, { text : line.text, day : day, rhythm : line.rhythm, times : line.times, mode : line.mode, stand : line.mode === 'permanent' ? null : standOf( state.accounts ) } ) );
		made++;
	} );

	if( made > 0 )
		state.changed = 'S'+ ( ++state.stamp );

	return [ 200, Object.assign( clone( server_.body() ), { skipped : skipped } ) ];
};

/**
 *	A world on the card of client 1 with the plan and the standard plans of the tests
 *
 *	@param		{Object}	[start]					The state of the plan
 *	@param		{Object}	[tstart]				The state of the standard plans
 *	@param		{Object}	[over]					Answers that take the place of the others
 *	@param		{Object}	[options]				Options of the world
 *
 *	@return		{Object}									The world, with plan and tpl
 */
const standard = function( start, tstart, over, options ) {

	const tpl = templates( tstart );
	let made = null;
	const w = planned( start, Object.assign( {}, tpl.answers, { 'crm-exercises/plan-apply' : function( data ) { return applying( made.plan, tpl, data ) } }, over || {} ), options );

	made = w;
	w.tpl = tpl;

	return w;
};

const tfield = function( w, name, id ) { return inMain( w, '#template-'+ name+ '-'+ id )[0] };
const trow = function( w, id ) { return inMain( w, '.plan-item' ).find( function( one ) { return one.dataset.id === String( id ) } ) };
const tbutton = function( w, id, act ) { return all( trow( w, id ), 'button' ).find( function( one ) { return one.dataset.act === act } ) };
const rowsOfTemplates = function( w ) { return inMain( w, '#templates tbody tr' ).filter( function( row ) { return row.dataset.id !== undefined } ) };

( async function() {

	try {

	// === A. the script and what it registers
	check( 'the script compiles and the style sheet is there', ( function() { try { new vm.Script( script, { filename : 'crm-exercises.js' } ); return sheet.length > 100; } catch( error ) { return false; } } )() );
	check( 'it builds no markup from data, sets no style and no handler of an attribute, and runs no text as code: no innerHTML, no style, no on-attribute, no eval', /innerHTML|insertAdjacentHTML|outerHTML|document\.write|\beval\(|new Function|setAttribute\( *'style'|\.style\.|cssText|setAttribute\( *'on/.test( script ) === false );
	check( 'the style sheet lays the list out as cards on the phone in the tokens of the surface and names no colour of its own', /data-cards="exercises"/.test( sheet ) && /#[0-9a-fA-F]{3,6}\b|rgb\(/.test( sheet ) === false );

	const ex = library();
	const boot = world( { hash : '#exercises', answers : ex.answers, packages : packages_() } );
	await settle();
	const crm = boot.win.Nino.crm;
	check( 'it registers a page with the addresses #exercises and #exercise-<name> and an entry of the rail that leads to it', crm.pages.list().some( function( page ) { return page.key === 'exercises' && page.hash.join() === 'exercises,exercise' } ) && crm.menu.entries().some( function( entry ) { return entry.key === 'exercises' && entry.page === 'exercises' } ) );
	check( 'the rail has the entry with its word', texts_of( inMain( { main : boot.nav }, 'a' ) ).includes( texts['nav.exercises'] ) );

	// === B. the list
	check( 'the page asks for the library and for the exercises of the type once each, with the type and the language of the site', boot.all( 'crm-exercises/library' ).length === 1 && boot.all( 'elements/list' ).length === 1 && boot.last( 'elements/list' ).data.type === 'crm-exercises' && boot.last( 'elements/list' ).data.locale === 'de_DE' );
	check( 'it draws the head with the title and the strip of the tabs, which has the two tabs Exercises and Standard plans, and the first is the one that is open', inMain( boot, 'h1' )[0].textContent === texts['exercises.title'] && inMain( boot, '#exercises-tabs a' ).length === 2 && inMain( boot, '#exercises-tabs a' )[1].getAttribute( 'aria-selected' ) === 'false' && inMain( boot, '#exercises-tabs a' )[1].getAttribute( 'href' ) === '#exercises-templates' && inMain( boot, '#exercises-tabs a' )[0].getAttribute( 'aria-selected' ) === 'true' && inMain( boot, '#exercises-tabs a' )[0].getAttribute( 'href' ) === '#exercises' && inMain( boot, '#exercises-tabs' )[0].getAttribute( 'role' ) === 'tablist' );
	check( 'the table has the three columns Name, Media, Assignments, and a row for each exercise that is not hidden - by name, the one that is there and hidden left out - and for the name the tables have and the type has not', texts_of( inMain( boot, '#exercises thead th' ) ).join( '|' ) === [ texts['exercises.column-name'], texts['exercises.column-media'], texts['exercises.column-assigned'] ].join( '|' )
		&& rowsOf( boot ).map( function( row ) { return row.dataset.id } ).join() === '00002,00001,2,00009' );
	check( 'the names of digits are two exercises: 00002 and 2 each have their row, their link and their counts - the number is text and is never made a number', rowsOf( boot ).filter( function( row ) { return row.dataset.id === '00002' || row.dataset.id === '2' } ).length === 2
		&& all( rowsOf( boot )[0], 'a' )[0].getAttribute( 'href' ) === '#exercise-00002' && all( rowsOf( boot )[2], 'a' )[0].getAttribute( 'href' ) === '#exercise-2' && textOf( rowsOf( boot )[2].querySelectorAll( 'td' )[1] ) === '1' );
	check( '...the counts are the numbers of media and of assignments, and a standard plan is said beside the assignments', textOf( rowsOf( boot )[1].querySelectorAll( 'td' )[1] ) === '7' && hasText( rowsOf( boot )[1].querySelectorAll( 'td' )[2], '2' ) && hasText( rowsOf( boot )[1].querySelectorAll( 'td' )[2], texts['exercises.cell-templates-one'] ) );
	check( '...the row of a name the type has not is a state and no link: it says the exercise is missing, with its name, and that its assignments and media are still there', rowsOf( boot )[3].dataset.state === 'missing' && all( rowsOf( boot )[3], 'a' ).length === 0 && hasText( rowsOf( boot )[3], texts['exercises.missing-title'].replace( '%s', '00009' ) ) && hasText( rowsOf( boot )[3], texts['exercises.missing-note'] ) && textOf( rowsOf( boot )[3].querySelectorAll( 'td' )[2] ) === '4' );
	check( '...the head says how many exercises there are, the type has - not those that are missing - and offers a new one, and a click on a row goes to it', hasText( inMain( boot, '.head' )[0], texts['exercises.count-many'].replace( '%s', '4' ) ) && inMain( boot, '#exercises-new' )[0].getAttribute( 'href' ) === '#exercises-new' && ( function() { click( boot, rowsOf( boot )[1] ); return boot.location.hash === '#exercise-00001'; } )() );
	boot.location.hash = '#exercises';
	await settle();
	check( 'the table is a table that is cards on the phone: the rows carry the names of their cells for the sheet', inMain( boot, '#exercises' )[0].dataset.cards === 'exercises' && rowsOf( boot )[0].querySelectorAll( 'td' ).map( function( cell ) { return cell.dataset.col } ).join() === 'id,sub,who' );

	// The switch shows the hidden ones as well
	const all_ = inMain( boot, '#exercises-all' )[0];
	const asked = boot.all( 'crm-exercises/library' ).length;
	check( 'the hidden ones are left out until the switch is on, and the switch is a switch with its word', all_.getAttribute( 'role' ) === 'switch' && all_.checked !== true && hasText( inMain( boot, '#exercises-all-label' )[0], texts['exercises.all'] ) );
	all_.checked = true;
	fire( all_, 'change', { target : all_ } );
	await settle();
	check( '...on, the exercise that is hidden is in the list, marked as hidden, and nothing is asked of the server a second time', rowsOf( boot ).map( function( row ) { return row.dataset.id } ).join() === '00003,00002,00001,2,00009' && hasText( rowsOf( boot )[0], texts['exercises.f-hidden'] ) && boot.all( 'crm-exercises/library' ).length === asked && inMain( boot, '#exercises-all' )[0].checked === true && inMain( boot, '#exercises-all' )[0].focused === true );

	type( inMain( boot, '#q' )[0], 'atm', false );
	await settle();
	check( 'the search narrows the list by name without a new request', rowsOf( boot ).length === 1 && rowsOf( boot )[0].dataset.id === '00002' && boot.all( 'crm-exercises/library' ).length === asked );
	type( inMain( boot, '#q' )[0], '00001', false );
	await settle();
	check( '...and by the short name - and 1 is not 00001: the short name is found as text', rowsOf( boot ).length === 1 && rowsOf( boot )[0].dataset.id === '00001' );
	type( inMain( boot, '#q' )[0], 'zzz', false );
	await settle();
	check( '...what finds nothing says so in a sentence, and the sentence is not the one of a library with no exercise', rowsOf( boot ).length === 0 && textOf( inMain( boot, '#exercises-empty' )[0] ) === texts['exercises.none'] );
	type( inMain( boot, '#q' )[0], '', false );

	// A library with nothing in it, a library that cannot be read, an account without the permission of the elements
	const nothing = library( {}, { library : [], elements : [] } );
	const empty = world( { hash : '#exercises', answers : nothing.answers, packages : packages_() } );
	await settle();
	check( 'a library with no exercise says so and what to do next, and the head has no count that lies', textOf( inMain( empty, '#exercises-empty' )[0] ) === texts['exercises.empty'] && inMain( empty, '#exercises-new' ).length === 1 );
	const hiddenOnly = library( {}, { library : [ LIBRARY[2] ], elements : [ ELEMENTS[2] ] } );
	const onlyHidden = world( { hash : '#exercises', answers : hiddenOnly.answers, packages : packages_() } );
	await settle();
	check( 'a library with hidden exercises only does not say it is empty: it says where they are', textOf( inMain( onlyHidden, '#exercises-empty' )[0] ) === texts['exercises.none-hidden'] );
	const unreadable = library( { 'crm-exercises/library' : function() { return [ 503, { error : 'x', code : 'crm_exercises_type' } ] } } );
	const broken = world( { hash : '#exercises', answers : unreadable.answers, packages : packages_() } );
	await settle();
	check( 'a type that cannot be read is a sentence of its own with a button to retry - never an empty list, never "no exercises" - and no table and no new exercise stands there', inMain( broken, '#exercises-state' ).length === 1 && textOf( inMain( broken, '#exercises-state' )[0] ) === texts['error.crm_exercises_type'] && inMain( broken, '#exercises' ).length === 0 && inMain( broken, '#exercises-empty' ).length === 0 && inMain( broken, '#exercises-retry' ).length === 1 );
	click( broken, inMain( broken, '#exercises-retry' )[0] );
	await settle();
	check( '...the button asks for the list a second time', broken.all( 'crm-exercises/library' ).length === 2 );
	const noRight = world( { hash : '#exercises', answers : library().answers, packages : packages_( { elements : false } ) } );
	await settle();
	check( 'an account without the permission of the Elements panel is told what is missing, in a sentence: no list, no button, and nothing was asked of the server', textOf( inMain( noRight, '#exercises-denied' )[0] ) === texts['exercises.denied-elements'] && inMain( noRight, '#exercises' ).length === 0 && inMain( noRight, '#exercises-new' ).length === 0 && noRight.sent().filter( function( name ) { return name.startsWith( 'elements/' ) || name.startsWith( 'crm-exercises/' ) } ).length === 0 );

	// === C. a new exercise
	const made = library();
	const fresh = world( { hash : '#exercises-new', answers : made.answers, packages : packages_() } );
	await settle();
	check( 'a new exercise has a form with its name, its description and the switch Hidden, a crumb back to the list and a button that makes it - and the focus is in the name', inMain( fresh, '#f-title' ).length === 1 && inMain( fresh, '#f-description' ).length === 1 && inMain( fresh, '#f-hidden' )[0].type === 'checkbox' && inMain( fresh, '.crumb a' )[0].getAttribute( 'href' ) === '#exercises' && inMain( fresh, '#exercise-create' ).length === 1 && inMain( fresh, '#f-title' )[0].focused === true && fresh.sent().includes( 'crm-exercises/library' ) === false );
	inMain( fresh, '#exercise-form' )[0].requestSubmit();
	await settle();
	check( 'a name that is empty is refused before anything is sent: the sentence stands at the field, which is marked and has the focus', fresh.all( 'elements/save' ).length === 0 && inMain( fresh, '#f-title' )[0].getAttribute( 'aria-invalid' ) === 'true' && inMain( fresh, '#f-title' )[0].focused === true && hasText( inMain( fresh, '#exercise-form' )[0], texts['exercises.err-title'] ) );
	type( inMain( fresh, '#f-title' )[0], '  Neue Übung [[x]] <b>fett</b>  ', false );
	type( inMain( fresh, '#f-description' )[0], 'Zeile eins\nZeile [zwei]', false );
	inMain( fresh, '#f-hidden' )[0].checked = true;
	fire( inMain( fresh, '#f-hidden' )[0], 'change', { target : inMain( fresh, '#f-hidden' )[0] } );
	inMain( fresh, '#exercise-form' )[0].requestSubmit();
	await settle();
	const sentNew = fresh.last( 'elements/save' );
	check( 'it posts the element as the Elements panel takes it: the type, no name (the type numbers it), the language of the site, isNew, and the three fields as they were typed - the name trimmed, the description kept as it is, no was', sentNew !== undefined && JSON.stringify( sentNew.data ) === JSON.stringify( { type : 'crm-exercises', uri : '', locale : 'de_DE', isNew : true, fields : { title : 'Neue Übung [[x]] <b>fett</b>', description : 'Zeile eins\nZeile [zwei]', hidden : true } } ) );
	check( 'and goes to the exercise it made, by the number the type gave it, as text', fresh.location.hash === '#exercise-00004' && hasText( fresh.toast, 'Neue Übung [[x]] <b>fett</b>' ) );
	const refusing = library( { 'elements/save' : function() { return [ 400, { error : 'x', code : 'crm_elements_failed' } ] } } );
	const refused = world( { hash : '#exercises-new', answers : refusing.answers, packages : packages_() } );
	await settle();
	type( inMain( refused, '#f-title' )[0], 'Kaputt', false );
	inMain( refused, '#exercise-form' )[0].requestSubmit();
	await settle();
	check( 'a refusal of the server is a sentence in the toast, the form keeps what was typed, and the button is free', hasText( refused.toast, serverWords.de_DE['error.crm_elements_failed'] ) && inMain( refused, '#f-title' )[0].value === 'Kaputt' && inMain( refused, '#exercise-create' )[0].disabled !== true && refused.location.hash === '#exercises-new' );
	refused.location.hash = '#exercises';
	await settle();
	check( 'a form with input that was not saved is not left without a question: the address is put back, the question is asked, and a no keeps the form as it is', refused.dialogs.length === 1 && hasText( refused.dialogs[0], texts['leave.title'] ) && refused.location.hash === '#exercises-new' && inMain( refused, '#f-title' )[0].value === 'Kaputt' );
	click( refused, no( refused.dialogs[0] ) );
	await settle();
	refused.location.hash = '#exercises';
	await settle();
	click( refused, yes( refused.dialogs[1] ) );
	await settle();
	check( '...and a yes goes on to the list', refused.location.hash === '#exercises' && inMain( refused, '#exercises' ).length === 1 );

	// === D. one exercise
	const one = library();
	const w = world( { hash : '#exercise-00001', answers : one.answers, packages : packages_() } );
	await settle();
	check( 'the page of an exercise asks for the exercise, the library and its media, each once, by its short name as text', w.all( 'elements/get' ).length === 1 && w.last( 'elements/get' ).data.uri === '00001' && w.last( 'elements/get' ).data.type === 'crm-exercises' && w.all( 'crm-exercises/media' ).length === 1 && w.last( 'crm-exercises/media' ).data.exercise === '00001' && w.all( 'crm-exercises/library' ).length === 1 );
	check( 'it has the crumb back to the list, the name as the heading, the form with the name, the description and Hidden as the server holds them, and the cards of the media and of the assignments', inMain( w, '.crumb a' )[0].getAttribute( 'href' ) === '#exercises' && inMain( w, 'h1' )[0].textContent === 'Tonleitern' && inMain( w, '#f-title' )[0].value === 'Tonleitern' && inMain( w, '#f-description' )[0].value === 'Rauf und runter\nin Dur' && inMain( w, '#f-hidden' )[0].checked !== true && inMain( w, '#exercise-media' ).length === 1 && inMain( w, '#exercise-assigned' ).length === 1 );
	check( 'where the exercise is assigned the card says to how many plans of clients and standard plans, so that a refused deletion is understood', hasText( inMain( w, '#exercise-assigned' )[0], texts['exercises.assigned-items-many'].replace( '%s', '2' ) ) && hasText( inMain( w, '#exercise-assigned' )[0], texts['exercises.assigned-templates'] ) && hasText( inMain( w, '#exercise-assigned' )[0], texts['exercises.assigned-note'] ) );
	const free = world( { hash : '#exercise-00002', answers : one.answers, packages : packages_() } );
	await settle();
	const two = world( { hash : '#exercise-2', answers : one.answers, packages : packages_() } );
	await settle();
	check( 'the exercise 2 is not the exercise 00002: its address asks for the short name 2, as text, from the type, the library and the media - and what comes back is the exercise 2', two.last( 'elements/get' ).data.uri === '2' && two.last( 'crm-exercises/media' ).data.exercise === '2' && inMain( two, 'h1' )[0].textContent === 'Zwei' && inMain( two, '#media-list li' ).length === 0 && hasText( inMain( two, '.card' ).pop(), texts['exercises.assigned-none'] ) );
	two.location.hash = '#exercise-00002';
	await settle();
	check( '...and the address of 00002 the other one', two.last( 'elements/get' ).data.uri === '00002' && inMain( two, 'h1' )[0].textContent === 'Atmung' );
	check( '...where it is assigned nowhere the card says that', textOf( inMain( free, '#exercise-assigned-none' )[0] ) === texts['exercises.assigned-none'] && inMain( free, '#exercise-assigned-list' ).length === 0 );
	check( '...and the media of an exercise that has none say that they are none, with what to do', textOf( inMain( free, '#media-empty' )[0] ) === texts['exercises.media-empty'] && inMain( free, '#media-list' ).length === 0 );

	// Save: only what was changed, against what was read - with the button or with Ctrl+S
	type( inMain( w, '#f-title' )[0], 'Tonleitern II', false );
	press( w, 's', inMain( w, '#f-title' )[0], { ctrlKey : true } );
	await settle();
	check( 'a save posts the fields that were changed and no other, with the value each had when it was read as `was`, and the language of the site', JSON.stringify( w.last( 'elements/save' ).data ) === JSON.stringify( { type : 'crm-exercises', uri : '00001', locale : 'de_DE', isNew : false, fields : { title : 'Tonleitern II' }, was : { title : 'Tonleitern' } } ) );
	check( '...the heading is the name that was saved, and the form is clean: a second save without a change sends nothing and says so', inMain( w, 'h1' )[0].textContent === 'Tonleitern II' && ( function() { inMain( w, '#exercise-form' )[0].requestSubmit(); return w.all( 'elements/save' ).length === 1; } )() );
	await settle();
	check( '...and the save after it sends the new value as `was`', ( function() { type( inMain( w, '#f-title' )[0], 'Tonleitern III', false ); inMain( w, '#exercise-form' )[0].requestSubmit(); return true; } )() );
	await settle();
	check( '...so the second window does not see a conflict with itself', w.all( 'elements/save' ).length === 2 && w.last( 'elements/save' ).data.was.title === 'Tonleitern II' && inMain( w, '#exercise-conflict-title' ).length === 0 );

	// Two windows: another window changed the name since this one read it
	one.state.elements[0].values.title = 'Anderswo';
	type( inMain( w, '#f-title' )[0], 'Hier getippt', false );
	inMain( w, '#exercise-form' )[0].requestSubmit();
	await settle();
	check( 'a save of a field another window changed is refused by the server: nothing is written, and the person sees what stands there and what was typed, and decides - the form keeps what was typed', w.all( 'elements/save' ).length === 3 && inMain( w, '#exercise-conflict-title' ).length === 1 && inMain( w, '#exercise-conflict-title' )[0].focused === true
		&& hasText( inMain( w, '#exercise-conflict' )[0], 'Anderswo' ) && hasText( inMain( w, '#exercise-conflict' )[0], 'Hier getippt' ) && inMain( w, '#f-title' )[0].value === 'Hier getippt' && one.state.elements[0].values.title === 'Anderswo' );
	check( '...the sentence of the refusal names the field as the form does - the label of the field, not its key', hasText( inMain( w, '#exercise-conflict' )[0], serverWords.de_DE['error.elements_changed'].replace( '%s', texts['exercises.f-title'] ) ) && hasText( inMain( w, '#exercise-conflict' )[0], 'title' ) === false );
	inMain( w, '#exercise-form' )[0].requestSubmit();
	await settle();
	check( '...a save before the decision does not go out: the focus goes to the question', w.all( 'elements/save' ).length === 3 );
	click( w, inMain( w, '#exercise-conflict-take' )[0] );
	await settle();
	check( 'taking the stored version puts it into the field, drops what was typed there and says so - and the next save sends nothing for it', inMain( w, '#f-title' )[0].value === 'Anderswo' && inMain( w, '#exercise-conflict-title' ).length === 0 && hasText( w.toast, texts['exercises.conflict-taken'] ) && w.all( 'elements/save' ).length === 3 );
	w.location.hash = '#exercises';
	await settle();
	check( '...and the form holds nothing unstored after it: leaving the page asks no question', w.dialogs.length === 0 && w.location.hash === '#exercises' );
	w.location.hash = '#exercise-00001';
	await settle();
	one.state.elements[0].values.title = 'Wieder anderswo';
	type( inMain( w, '#f-title' )[0], 'Meine Fassung', false );
	inMain( w, '#exercise-form' )[0].requestSubmit();
	await settle();
	click( w, inMain( w, '#exercise-conflict-mine' )[0] );
	await settle();
	check( 'keeping the own version sends it once more, with what is stored as `was` - so a third change in between is a conflict once more', w.all( 'elements/save' ).length === 5 && JSON.stringify( w.last( 'elements/save' ).data.was ) === JSON.stringify( { title : 'Wieder anderswo' } ) && one.state.elements[0].values.title === 'Meine Fassung' && inMain( w, '#exercise-conflict-title' ).length === 0 );

	// Delete: the veto is a sentence and nothing is asked, the free one is asked and gone
	click( w, inMain( w, '#exercise-delete' )[0] );
	await settle();
	check( 'the exercise that is assigned is not deleted: the sentence of the veto stands on the page, with no question and no request', w.dialogs.length === 0 && w.all( 'elements/delete' ).length === 0 && textOf( inMain( w, '#exercise-veto' )[0] ) === texts['exercises.veto-used'] );
	check( 'the button that deletes is the bin: an icon button in the danger look, with its word as its name', inMain( w, '#exercise-delete' )[0].getAttribute( 'aria-label' ) === texts['exercises.delete'] && inMain( w, '#exercise-delete' )[0].className.split( ' ' ).includes( 'danger' ) && inMain( w, '#exercise-delete' )[0].textContent === '' );
	const veto = library( {}, {} );
	veto.state.library[1].assignments = 0;
	const gone = world( { hash : '#exercise-00002', answers : veto.answers, packages : packages_() } );
	await settle();
	// A veto the server pronounces where the page had no sign of it: the sentence of the package
	veto.state.library.find( function( entry ) { return entry.id === '00002' } ).assignments = 1;
	click( gone, inMain( gone, '#exercise-delete' )[0] );
	await settle();
	check( 'the exercise nobody holds is asked about first: the question names it and says the media and links go with it and that it cannot be undone', gone.dialogs.length === 1 && hasText( gone.dialogs[0], 'Atmung' ) && hasText( gone.dialogs[0], texts['exercises.delete-text'].replace( '„%s“', '„Atmung“' ) ) && gone.all( 'elements/delete' ).length === 0 );
	click( gone, no( gone.dialogs[0] ) );
	await settle();
	check( 'a no sends nothing', gone.all( 'elements/delete' ).length === 0 && gone.location.hash === '#exercise-00002' );
	click( gone, inMain( gone, '#exercise-delete' )[0] );
	await settle();
	click( gone, yes( gone.dialogs[1] ) );
	await settle();
	check( 'a yes where the server holds it back says the sentence of the veto, as the package wrote it, on the page and in the toast, and the exercise stays', gone.all( 'elements/delete' ).length === 1 && hasText( inMain( gone, '#exercise-veto' )[0], serverWords.de_DE['error.crm_elements_vetoed'] ) && hasText( inMain( gone, '#exercise-veto' )[0], 'Diese Übung ist einem Kunden zugewiesen.' ) && gone.location.hash === '#exercise-00002' && one.answers !== veto.answers );
	veto.state.library.find( function( entry ) { return entry.id === '00002' } ).assignments = 0;
	click( gone, inMain( gone, '#exercise-delete' )[0] );
	await settle();
	click( gone, yes( gone.dialogs[2] ) );
	await settle();
	check( 'a yes sends the type, the short name and the exercise as it was read as `was`, and goes back to the list', JSON.stringify( gone.last( 'elements/delete' ).data ) === JSON.stringify( { type : 'crm-exercises', uri : '00002', was : { global : { title : 'Atmung', description : '', hidden : false }, locales : {} } } ) && gone.location.hash === '#exercises' && veto.state.elements.length === 3 );

	// Delete: another window changed the exercise since it was read
	const rival = library();
	rival.state.library[1].assignments = 0;
	const del = world( { hash : '#exercise-00002', answers : rival.answers, packages : packages_() } );
	await settle();
	rival.state.elements[1].values.description = 'Von nebenan';
	click( del, inMain( del, '#exercise-delete' )[0] );
	await settle();
	click( del, yes( del.dialogs[0] ) );
	await settle();
	check( 'a delete of an exercise another window changed is refused: nothing is deleted, the box says what stands there and what this window read, and offers to delete it anyway or to keep it', del.all( 'elements/delete' ).length === 1 && rival.state.elements.length === 4 && inMain( del, '#exercise-conflict-title' ).length === 1 && hasText( inMain( del, '#exercise-conflict' )[0], 'Von nebenan' )
		&& textOf( inMain( del, '#exercise-conflict-mine' )[0] ) === texts['exercises.conflict-delete'] && textOf( inMain( del, '#exercise-conflict-take' )[0] ) === texts['exercises.conflict-keep'] );
	click( del, inMain( del, '#exercise-conflict-mine' )[0] );
	await settle();
	check( '...deleting it anyway sends what is stored as `was`, and then it is gone', del.all( 'elements/delete' ).length === 2 && rival.state.elements.length === 3 && del.location.hash === '#exercises' );

	// An exercise that is not there, and one that cannot be read
	const lost = world( { hash : '#exercise-00077', answers : library().answers, packages : packages_() } );
	await settle();
	check( 'an exercise that is not there is said so, in its own sentence with the way back - no form, no media', textOf( inMain( lost, '#exercise-gone' )[0] ) === texts['exercises.exercise-gone'] && all( inMain( lost, '.note' )[0], 'a' )[0].getAttribute( 'href' ) === '#exercises' && inMain( lost, '#exercise-form' ).length === 0 );
	const dark = library( { 'elements/get' : function() { return [ 503, { error : 'x', code : 'crm_exercises_type' } ] } } );
	const unread = world( { hash : '#exercise-00001', answers : dark.answers, packages : packages_() } );
	await settle();
	check( 'an exercise that cannot be read is another sentence, with the button to retry, and no form', textOf( inMain( unread, '#exercises-state' )[0] ) === texts['error.crm_exercises_type'] && inMain( unread, '#exercise-form' ).length === 0 && inMain( unread, '#exercise-gone' ).length === 0 );
	const noElements = world( { hash : '#exercise-00001', answers : library().answers, packages : packages_( { elements : false } ) } );
	await settle();
	check( 'an account without the permission of the Elements panel is told what is missing at the exercise as well, and nothing was asked', textOf( inMain( noElements, '#exercises-denied' )[0] ) === texts['exercises.denied-elements'] && inMain( noElements, '#exercise-form' ).length === 0 && noElements.sent().filter( function( name ) { return name.startsWith( 'elements/' ) || name.startsWith( 'crm-exercises/' ) } ).length === 0 );

	// === E. the media
	const rows = function( world_ ) { return inMain( world_, '#media-list li' ) };
	check( 'each medium is a row of the list, in the order the server gave them, with its kind in a word and its name: the label, else the name of the file, else the address', rows( w ).map( function( row ) { return row.dataset.id+ ':'+ row.dataset.kind } ).join() === '11:image,12:pdf,13:video,14:audio,15:link,16:video,17:pdf'
		&& texts_of( inMain( w, '.media-name' ) ).join( '|' ) === [ 'Notenblatt', 'exercises.plan-pdf', 'Vorspiel', 'take.mp3', 'https://example.org/a?b=[c]', 'lost.mp4', 'away.pdf' ].join( '|' ) && hasText( rows( w )[0], texts['exercises.kind-image'] ) && hasText( rows( w )[1], texts['exercises.kind-pdf'] ) && hasText( rows( w )[2], texts['exercises.kind-video'] ) );
	check( '...a medium with a label says the name of its file and its size beside it', hasText( rows( w )[0], 'tone.png · 3 MB' ) && hasText( rows( w )[2], 'clip.mp4 · 50 MB' ) );
	const image = all( rows( w )[0], 'img' )[0];
	check( 'an image is shown where it is: from the route of the package for the owner, lazy, with the size the server measured - so that the page does not jump - and its name as the text for a reader', image.getAttribute( 'src' ) === '/.crm/exercises/file/11' || image.src === '/.crm/exercises/file/11' );
	check( '...with its size as the server measured it, loaded when it is near, and named for a reader', image.getAttribute( 'loading' ) === 'lazy' && image.getAttribute( 'width' ) === '640' && image.getAttribute( 'height' ) === '480' && image.getAttribute( 'alt' ) === 'Notenblatt' );
	const video = all( rows( w )[2], 'video' )[0];
	const audio = all( rows( w )[3], 'audio' )[0];
	check( 'a video and an audio are players with controls that load nothing until the person asks, named for a reader, and the way to save the file stands beside each', video !== undefined && audio !== undefined && video.getAttribute( 'controls' ) !== null && audio.getAttribute( 'controls' ) !== null && video.getAttribute( 'preload' ) === 'none' && audio.getAttribute( 'preload' ) === 'none'
		&& ( video.src === '/.crm/exercises/file/13' || video.getAttribute( 'src' ) === '/.crm/exercises/file/13' ) && video.getAttribute( 'aria-label' ) === 'Vorspiel'
		&& all( rows( w )[2], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '/.crm/exercises/file/13?download=1' } ) && all( rows( w )[3], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '/.crm/exercises/file/14?download=1' } ) );
	const open = all( rows( w )[1], 'a' ).find( function( one ) { return one.getAttribute( 'href' ) === '/.crm/exercises/file/12' } );
	check( 'a PDF is a link to the file that opens in a new tab and takes no reference of this page along - it is not embedded', open !== undefined && open.getAttribute( 'target' ) === '_blank' && /\bnoopener\b/.test( open.getAttribute( 'rel' ) ) && /\bnoreferrer\b/.test( open.getAttribute( 'rel' ) ) && all( rows( w )[1], 'iframe' ).length === 0 && all( rows( w )[1], 'embed' ).length === 0 && all( rows( w )[1], 'object' ).length === 0 );
	const page = all( rows( w )[4], 'a' )[0];
	check( 'a link is a link to its address in a new tab, as text - the brackets in it are brackets - and is not embedded', page.getAttribute( 'href' ) === 'https://example.org/a?b=[c]' && page.textContent === 'https://example.org/a?b=[c]' && page.getAttribute( 'target' ) === '_blank' && /\bnoopener\b/.test( page.getAttribute( 'rel' ) ) && all( rows( w )[4], 'iframe' ).length === 0 );
	check( 'a file that Files says was removed is said so in the sentence of the package and has no player and no link; a file that is not on the server is another sentence, which says to upload it anew', rows( w )[5].dataset.state === 'gone' && textOf( all( rows( w )[5], '[data-state="gone"]' )[0] ) === texts['exercises.gone'] && all( rows( w )[5], 'video' ).length === 0 && all( rows( w )[5], 'a' ).length === 0
		&& textOf( all( rows( w )[6], '[data-state="missing"]' )[0] ) === texts['exercises.file-missing'] && all( rows( w )[6], 'a' ).length === 0 );
	const strange = library( {}, { media : [ medium( 11, 'image', { state : 'unreadable' } ), medium( 12, 'doc', { name : 'x.doc' } ) ] } );
	const odd = world( { hash : '#exercise-00001', answers : strange.answers, packages : packages_() } );
	await settle();
	check( 'a file the server cannot check, and a kind of medium the page does not know, are sentences of their own: nothing is shown as if it were there, and nothing is embedded', textOf( all( rows( odd )[0], '[data-state="unreadable"]' )[0] ) === texts['exercises.file-unreadable'] && all( rows( odd )[0], 'img' ).length === 0 && textOf( all( rows( odd )[1], '[data-state="kind"]' )[0] ) === texts['exercises.kind-unknown'] && hasText( rows( odd )[1], texts['exercises.kind-other'] ) );
	const risky = library( {}, { media : [ medium( 11, 'link', { url : 'javascript:alert(1)' } ), medium( 12, 'link', { url : 'http://example.org/plain' } ), medium( 13, 'link', { url : '//example.org/x' } ) ] } );
	const hostileLinks = world( { hash : '#exercise-00001', answers : risky.answers, packages : packages_() } );
	await settle();
	check( 'an address that is not an https address is never a link, whatever the server holds: it is text, with no anchor and no frame - javascript:, http:, and one with no scheme', all( inMain( hostileLinks, '#media-list' )[0], 'a' ).length === 0 && hasText( inMain( hostileLinks, '#media-list' )[0], 'javascript:alert(1)' ) && hasText( inMain( hostileLinks, '#media-list' )[0], 'http://example.org/plain' ) && all( inMain( hostileLinks, '#media-list' )[0], 'iframe' ).length === 0 );
	const failing = library( { 'crm-exercises/media' : function() { return [ 503, { error : 'x', code : 'crm_exercises_index' } ] } } );
	const nomedia = world( { hash : '#exercise-00001', answers : failing.answers, packages : packages_() } );
	await settle();
	check( 'media that cannot be read - the index of Files - are a sentence, not an empty list: the form of the exercise is there, the sentence says the index cannot be read', textOf( inMain( nomedia, '#media-state' )[0] ) === texts['error.crm_exercises_index'] && inMain( nomedia, '#media-empty' ).length === 0 && inMain( nomedia, '#exercise-form' ).length === 1 );

	// The actions of a row
	const names = all( rows( w )[0], 'button' ).map( function( one ) { return one.dataset.act } ).join();
	check( 'a row has its actions as icon buttons in the order of the guide - edit, then the link, up, down, and the bin last - each named by its word and the medium, none a character', names === 'label,share,up,down,delete' && all( rows( w )[0], 'button' ).every( function( one ) { return one.className.split( ' ' ).includes( 'iconbtn' ) && one.textContent === '' && all( one, 'svg' ).length === 1 && one.getAttribute( 'aria-label' ) === one.title } ) && all( rows( w )[0], 'button' )[0].getAttribute( 'aria-label' ) === filled( texts['exercises.action-of'], texts['exercises.label-change'], 'Notenblatt' ) && texts['exercises.action-of'].split( '%s' ).length === 3
		&& all( rows( w )[0], 'button' ).pop().className.split( ' ' ).includes( 'danger' ) && all( rows( w )[0], 'button' ).pop().getAttribute( 'aria-label' ) === filled( texts['exercises.action-of'], texts['exercises.media-delete'], 'Notenblatt' ) );
	check( '...a medium that has its link has the copy and the revoke in place of the create, and says that the link is on; a link to a page has no link to share; a file that is gone has none to create', all( rows( w )[1], 'button' ).map( function( one ) { return one.dataset.act } ).join() === 'label,copy,unshare,up,down,delete' && hasText( rows( w )[1], texts['exercises.link-on'] )
		&& all( rows( w )[4], 'button' ).map( function( one ) { return one.dataset.act } ).join() === 'label,up,down,delete' && all( rows( w )[5], 'button' ).map( function( one ) { return one.dataset.act } ).join() === 'label,up,down,delete' );
	check( '...the first row cannot go up and the last cannot go down: those buttons are off', buttonOf( w, 11, 'up' ).disabled === true && buttonOf( w, 17, 'down' ).disabled === true && buttonOf( w, 12, 'up' ).disabled !== true );

	// Order
	click( w, buttonOf( w, 12, 'up' ) );
	await settle();
	check( 'up sends the whole order - the ids of every medium - with the medium one place up, and the order it was read in as `was`, and the list is as the server says it is - with the focus on the row: the up button is off at the first place, so the focus is on the down button of the same medium', JSON.stringify( w.last( 'crm-exercises/media-move' ).data ) === JSON.stringify( { exercise : '00001', ids : [ 12, 11, 13, 14, 15, 16, 17 ], was : [ 11, 12, 13, 14, 15, 16, 17 ] } ) && rows( w ).map( function( row ) { return row.dataset.id } ).join() === '12,11,13,14,15,16,17' && buttonOf( w, 12, 'up' ).disabled === true && buttonOf( w, 12, 'down' ).focused === true );
	click( w, buttonOf( w, 11, 'down' ) );
	await settle();
	check( 'down moves it one place down, and the focus stays with the medium that was moved', JSON.stringify( w.last( 'crm-exercises/media-move' ).data.ids ) === JSON.stringify( [ 12, 13, 11, 14, 15, 16, 17 ] ) && buttonOf( w, 11, 'down' ).focused === true && hasText( w.toast, texts['exercises.moved'] ) );
	one.state.media.push( medium( 40, 'link', { url : 'https://example.org/other' } ) );
	click( w, buttonOf( w, 11, 'up' ) );
	await settle();
	check( 'where another window added a medium meanwhile the server refuses the order and sends the list as it is: nothing is written, the page shows that list and says why', rows( w ).length === 8 && rows( w )[7].dataset.id === '40' && hasText( w.toast, texts['error.crm_exercises_media_changed'] ) );

	// Another window put the same media in another order: this window read the older one, and its order is not written over the other
	one.state.media = [ 13, 12, 11, 14, 15, 16, 17, 40 ].map( function( id ) { return one.state.media.find( function( one_ ) { return one_.id === id } ) } );
	click( w, buttonOf( w, 12, 'down' ) );
	await settle();
	check( 'where another window put the same media in another order the server refuses this order, though the set is the same: the page shows the order that stands, says why, and what the other window did is not written over', JSON.stringify( w.last( 'crm-exercises/media-move' ).data.was ) === JSON.stringify( [ 12, 13, 11, 14, 15, 16, 17, 40 ] ) && rows( w ).map( function( row ) { return row.dataset.id } ).join() === '13,12,11,14,15,16,17,40' && hasText( w.toast, texts['error.crm_exercises_media_changed'] ) && one.state.media.map( function( one_ ) { return one_.id } ).join() === '13,12,11,14,15,16,17,40' );
	click( w, buttonOf( w, 12, 'down' ) );
	await settle();
	check( '...and the next move of the list that is shown is a move of that order, which is taken', JSON.stringify( w.last( 'crm-exercises/media-move' ).data.was ) === JSON.stringify( [ 13, 12, 11, 14, 15, 16, 17, 40 ] ) && rows( w ).map( function( row ) { return row.dataset.id } ).join() === '13,11,12,14,15,16,17,40' );

	// The label
	click( w, buttonOf( w, 14, 'label' ) );
	await settle();
	const labelBox = w.dialogs[w.dialogs.length - 1];
	check( 'the label is changed in a dialog with the label as it is in its field, and its one line of hint', all( labelBox, 'input' )[0].value === '' && hasText( labelBox, texts['exercises.label-change'] ) && hasText( labelBox, texts['exercises.label-hint'] ) );
	type( all( labelBox, 'input' )[0], 'Aufwärmen [[x]] <i>', false );
	click( w, yes( labelBox ) );
	await settle();
	check( 'it posts the id, the new label and the label as it was read as `was`, and the row has the new label as text', JSON.stringify( w.last( 'crm-exercises/media-label' ).data ) === JSON.stringify( { id : 14, label : 'Aufwärmen [[x]] <i>', was : '' } ) && hasText( rows( w ).find( function( row ) { return row.dataset.id === '14' } ), 'Aufwärmen [[x]] <i>' ) && all( rows( w ).find( function( row ) { return row.dataset.id === '14' } ), 'i' ).length === 0 );
	one.state.media.find( function( one_ ) { return one_.id === 14 } ).label = 'Anderswo';
	click( w, buttonOf( w, 14, 'label' ) );
	await settle();
	type( all( w.dialogs[w.dialogs.length - 1], 'input' )[0], 'Nochmal', false );
	click( w, yes( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	check( 'a label that another window changed is refused: the dialog stays open with what was typed in its field and says what is stored, and that Save writes this one over it - the row shows what stands there', hasText( w.dialogs[w.dialogs.length - 1], texts['exercises.label-conflict'].replace( '%s', 'Anderswo' ) ) && w.dialogs[w.dialogs.length - 1].open === true && all( w.dialogs[w.dialogs.length - 1], 'input' )[0].value === 'Nochmal' && hasText( rows( w ).find( function( row ) { return row.dataset.id === '14' } ), 'Anderswo' ) );
	click( w, yes( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	check( '...Save once more sends the label that is stored as `was` and is taken: the typed label stands, the dialog is closed - not the old `was` again', JSON.stringify( w.last( 'crm-exercises/media-label' ).data ) === JSON.stringify( { id : 14, label : 'Nochmal', was : 'Anderswo' } ) && w.dialogs[w.dialogs.length - 1].open === false && hasText( rows( w ).find( function( row ) { return row.dataset.id === '14' } ), 'Nochmal' ) );
	one.state.media.find( function( one_ ) { return one_.id === 14 } ).label = 'Wieder anderswo';
	click( w, buttonOf( w, 14, 'label' ) );
	await settle();
	type( all( w.dialogs[w.dialogs.length - 1], 'input' )[0], 'Dritte', false );
	click( w, yes( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	click( w, no( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	check( 'Cancel after the refusal keeps the stored label: nothing more was sent and the row shows it', w.all( 'crm-exercises/media-label' ).length === 4 && hasText( rows( w ).find( function( row ) { return row.dataset.id === '14' } ), 'Wieder anderswo' ) );

	// The link to share
	click( w, buttonOf( w, 11, 'share' ) );
	await settle();
	check( 'a link is created for a file: the id is posted, the row has the copy and the revoke and says the link is on - and the focus is on the copy', JSON.stringify( w.last( 'crm-exercises/share-make' ).data ) === JSON.stringify( { id : 11 } ) && buttonOf( w, 11, 'copy' ) !== undefined && buttonOf( w, 11, 'unshare' ) !== undefined && buttonOf( w, 11, 'share' ) === undefined && buttonOf( w, 11, 'copy' ).focused === true );
	const copied = [];
	const board = world( { hash : '#exercise-00001', answers : library().answers, packages : packages_(), clipboard : clip( copied ) } );
	await settle();
	click( board, buttonOf( board, 12, 'copy' ) );
	await settle();
	check( 'copy puts the address the server gave on the clipboard and says so, in the row and in the toast', copied.length === 1 && copied[0] === LINK && hasText( all( inMain( board, '#media-list li' )[1], '.media-copy' )[0], texts['exercises.link-copied'] ) && hasText( board.toast, texts['exercises.link-copied'] ) && all( inMain( board, '#media-list li' )[1], 'input' ).length === 0 );
	const bare = library( {}, { noUrl : true, media : [ medium( 11, 'pdf', { name : 'a.pdf', share : { path : '/.crm/exercises/shared/PathOnly', url : '' } } ) ] } );
	const origin = world( { hash : '#exercise-00001', answers : bare.answers, packages : packages_(), clipboard : clip( copied ), app : undefined } );
	await settle();
	click( origin, buttonOf( origin, 11, 'copy' ) );
	await settle();
	check( 'where the site has no address of its own the page builds the link from where it is - its origin and the path of the server - and the link is that', copied.length === 2 && copied[1] === 'https://example.org/.crm/exercises/shared/PathOnly' );
	// A project in a directory of the server: every address the page writes has the directory in front
	const club = world( { hash : '#exercise-00001', base : '/club', answers : library().answers, packages : packages_(), clipboard : clip( copied ) } );
	await settle();
	check( 'in a project that is served from a directory the files are asked for below it - the picture, the players, the files to save, the PDF - and the page asks the endpoint below it as well', all( inMain( club, '#media-list li' )[0], 'img' )[0].src === '/club/.crm/exercises/file/11' && all( inMain( club, '#media-list li' )[2], 'video' )[0].src === '/club/.crm/exercises/file/13' && all( inMain( club, '#media-list li' )[1], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '/club/.crm/exercises/file/12' } ) && club.all( 'elements/get' )[0].url === '/club/crm/api' );
	const clubBare = world( { hash : '#exercise-00001', base : '/club', answers : bare.answers, packages : packages_(), clipboard : clip( copied ) } );
	await settle();
	click( clubBare, buttonOf( clubBare, 11, 'copy' ) );
	await settle();
	check( '...and a link the site has no address for is built with the directory in it: the origin, the directory and the path', copied[copied.length - 1] === 'https://example.org/club/.crm/exercises/shared/PathOnly' );

	const noClip = world( { hash : '#exercise-00001', answers : library().answers, packages : packages_() } );
	await settle();
	click( noClip, buttonOf( noClip, 12, 'copy' ) );
	await settle();
	const shown = all( inMain( noClip, '#media-list li' )[1], 'input' );
	check( 'where the browser has no clipboard the link is shown selected to be copied by hand, read-only, and the sentence says so: no success is claimed', shown.length === 1 && shown[0].value === LINK && shown[0].getAttribute( 'readonly' ) !== null && shown[0].focused === true && hasText( all( inMain( noClip, '#media-list li' )[1], '.media-copy' )[0], texts['exercises.copy-selected'] ) && hasText( all( inMain( noClip, '#media-list li' )[1], '.media-copy' )[0], texts['exercises.link-copied'] ) === false );
	const refusedClip = world( { hash : '#exercise-00001', answers : library().answers, packages : packages_(), clipboard : { writeText : function() { return Promise.reject( new Error( 'no' ) ) } } } );
	await settle();
	click( refusedClip, buttonOf( refusedClip, 12, 'copy' ) );
	await settle();
	check( '...as where the browser refuses it', all( inMain( refusedClip, '#media-list li' )[1], 'input' ).length === 1 );
	click( w, buttonOf( w, 12, 'unshare' ) );
	await settle();
	check( 'taking a link back asks first and says what it does - the people who have it cannot fetch the file, a new link is another address - and sends nothing before the yes', w.dialogs.length > 0 && hasText( w.dialogs[w.dialogs.length - 1], texts['exercises.link-revoke-text'] ) && w.all( 'crm-exercises/share-revoke' ).length === 0 );
	click( w, no( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	check( '...a no keeps the link', w.all( 'crm-exercises/share-revoke' ).length === 0 && buttonOf( w, 12, 'copy' ) !== undefined );
	click( w, buttonOf( w, 12, 'unshare' ) );
	await settle();
	click( w, yes( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	check( '...a yes sends the id; the row has the button that creates a link, which has the focus, and does not say that the link is on', JSON.stringify( w.last( 'crm-exercises/share-revoke' ).data ) === JSON.stringify( { id : 12 } ) && buttonOf( w, 12, 'copy' ) === undefined && buttonOf( w, 12, 'share' ) !== undefined && buttonOf( w, 12, 'share' ).focused === true && hasText( rows( w ).find( function( row ) { return row.dataset.id === '12' } ), texts['exercises.link-on'] ) === false );

	// Add a link
	click( w, inMain( w, '#media-link-add' )[0] );
	await settle();
	const addBox = w.dialogs[w.dialogs.length - 1];
	type( all( addBox, 'input' )[0], 'ftp://example.org/x', false );
	click( w, yes( addBox ) );
	await settle();
	check( 'an address that is no https address is refused by the server in the sentence of the package, in the dialog, which stays open with what was typed', w.last( 'crm-exercises/media-link' ).data.url === 'ftp://example.org/x' && hasText( addBox, texts['error.crm_exercises_url'] ) && all( addBox, 'input' )[0].value === 'ftp://example.org/x' && addBox.open === true );
	type( all( addBox, 'input' )[0], 'https://example.org/video?v=[1]&x=<b>', false );
	type( all( addBox, 'input' )[1], 'Hör [[mal]] rein', false );
	click( w, yes( addBox ) );
	await settle();
	check( 'a link that is good is posted with the exercise, the address and the label, the dialog closes, and the row is there at the end of the list - both as text', JSON.stringify( w.last( 'crm-exercises/media-link' ).data ) === JSON.stringify( { exercise : '00001', url : 'https://example.org/video?v=[1]&x=<b>', label : 'Hör [[mal]] rein' } ) && addBox.open === false && rows( w ).pop().dataset.kind === 'link' && hasText( rows( w ).pop(), 'Hör [[mal]] rein' ) && all( rows( w ).pop(), 'b' ).length === 0 );

	// Delete a medium
	const before = rows( w ).length;
	click( w, buttonOf( w, 13, 'delete' ) );
	await settle();
	check( 'a medium is deleted after a question that names it and says its file and its link go too and that it cannot be undone - and nothing is sent before the yes', hasText( w.dialogs[w.dialogs.length - 1], texts['exercises.media-delete-file'].replace( '„%s“', '„Vorspiel“' ) ) && w.all( 'crm-exercises/media-delete' ).length === 0 );
	click( w, no( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	click( w, buttonOf( w, 13, 'delete' ) );
	await settle();
	click( w, yes( w.dialogs[w.dialogs.length - 1] ) );
	await settle();
	check( '...a yes sends the id, and the row is gone', JSON.stringify( w.last( 'crm-exercises/media-delete' ).data ) === JSON.stringify( { id : 13 } ) && rows( w ).length === before - 1 && rows( w ).every( function( row ) { return row.dataset.id !== '13' } ) && hasText( w.toast, texts['exercises.media-deleted'] ) );
	const kept = library( {}, { media : [ medium( 11, 'image', { name : 'a.png', size : 1 } ) ] } );
	const keeps = world( { hash : '#exercise-00001', answers : kept.answers, packages : packages_() } );
	await settle();
	click( keeps, buttonOf( keeps, 11, 'delete' ) );
	await settle();
	click( keeps, yes( keeps.dialogs[0] ) );
	await settle();
	check( 'where the file stayed in Files after the row was gone the sentence says so - the status of the CRM counts it - and does not say the file is deleted', hasText( keeps.toast, texts['exercises.media-kept'] ) && hasText( keeps.toast, texts['exercises.media-deleted'] ) === false && inMain( keeps, '#media-empty' ).length === 1 );
	const linkOut = library( {}, { media : [ medium( 15, 'link', { url : 'https://example.org/z' } ) ] } );
	const linkRow = world( { hash : '#exercise-00001', answers : linkOut.answers, packages : packages_() } );
	await settle();
	click( linkRow, buttonOf( linkRow, 15, 'delete' ) );
	await settle();
	check( 'the question for a link to a page does not speak of a file', hasText( linkRow.dialogs[0], texts['exercises.media-delete-link'].replace( '„%s“', '„https://example.org/z“' ) ) && hasText( linkRow.dialogs[0], texts['exercises.media-delete-file'].slice( 0, 10 ) ) === false );

	// What an account without the permission of Files sees
	const noFiles = world( { hash : '#exercise-00001', answers : library().answers, packages : packages_( { files : false } ) } );
	await settle();
	check( 'an account without the permission of the panel of Files is told what is missing in a sentence at the media: no upload, no link to add, and in the rows no edit, no order, no create, no revoke and no bin - the media can be looked at, and a link that is there can be copied', textOf( inMain( noFiles, '#media-denied' )[0] ) === texts['exercises.denied-files'] && inMain( noFiles, '#upload-input' ).length === 0 && inMain( noFiles, '#media-link-add' ).length === 0
		&& all( noFiles.main, '#media-list button' ).map( function( one ) { return one.dataset.act } ).join() === 'copy' && inMain( noFiles, '#media-list li' ).length === 7 && inMain( noFiles, '#exercise-form' ).length === 1 );

	// === F. the upload
	const up = library();
	const sender = world( { hash : '#exercise-00002', answers : up.answers, packages : packages_( { chunk : 1000 } ), clipboard : clip( [] ) } );
	await settle();
	const input = inMain( sender, '#upload-input' )[0];
	check( 'the upload has a field for files, which takes several, a button that is off until files are chosen, and a list for the progress that is not there yet', input.getAttribute( 'multiple' ) !== null && input.type === 'file' && inMain( sender, '#upload-send' )[0].disabled === true && inMain( sender, '#upload-list' )[0].hidden === true && inMain( sender, '#upload-input' )[0].getAttribute( 'aria-label' ) === texts['exercises.upload-choose'] );
	input.files = [ file( 'tone.png', 2500 ), file( 'notes.pdf', 400 ) ];
	fire( input, 'change', { target : input } );
	check( '...and on once there are', inMain( sender, '#upload-send' )[0].disabled !== true );
	click( sender, inMain( sender, '#upload-send' )[0] );
	await settle();
	const parts = sender.all( 'crm-exercises/media-upload' );
	check( 'each file goes in chunks of the size Files wants: 2500 bytes in three, 400 in one - as a form with the action, the fields as JSON and the chunk as a file part', parts.length === 4 && parts.every( function( part ) { return part.form === true && part.part === 'chunk' } ) && parts.map( function( part ) { return part.file.from+ '-'+ part.file.to } ).join() === '0-1000,1000-2000,2000-2500,0-400' );
	check( '...the fields are the exercise as text, the name, the size, the upload id the server gave, the index and the count - and an empty label', JSON.stringify( parts[0].data ) === JSON.stringify( { exercise : '00002', name : 'tone.png', size : 2500, upload : '', index : 0, count : 3, label : '' } ) && parts[1].data.upload === 'u1' && parts[2].data.index === 2 && parts[3].data.name === 'notes.pdf' && parts[3].data.upload === '' && parts.every( function( part ) { return typeof part.data.exercise === 'string' } ) );
	check( '...the token of the session goes along, and the request goes to the endpoint of the CRM', parts.every( function( part ) { return part.init.headers['X-CSRF-Token'] === 'token-1' && part.url.endsWith( '/crm/api' ) && part.init.method === 'POST' } ) );
	check( '...each file has its line with its name, its state and its progress, and the media list has both, and the person is told how many went', inMain( sender, '#upload-list li' ).length === 2 && inMain( sender, '#upload-list li' ).every( function( row ) { return row.dataset.state === 'done' } ) && hasText( sender.toast, texts['exercises.upload-sent-many'].replace( '%s', '2' ) ) && inMain( sender, '#media-list li' ).length === 2 && sender.all( 'crm-exercises/media' ).length === 2 );
	check( '...the field and the button are free for the next files', inMain( sender, '#upload-send' )[0].disabled === true && input.value === '' );

	// What Files refuses is said in the sentences of the package
	const refusals = [
		[ 'crm_exercises_files_quota', 'exercises: the quota', 400, [ 200 ], texts['error.crm_exercises_files_quota'].replace( '%s', '200' ) ],
		[ 'crm_exercises_files_type', '', 400, [], texts['error.crm_exercises_files_type'] ],
		[ 'crm_exercises_files_size', '', 400, [ 500 ], texts['error.crm_exercises_files_size'].replace( '%s', '500' ) ],
		[ 'crm_exercises_folder', '', 409, [], texts['error.crm_exercises_folder'] ],
		[ 'crm_exercises_index', '', 503, [], texts['error.crm_exercises_index'] ],
		[ 'crm_exercises_kind', '', 400, [], texts['error.crm_exercises_kind'] ],
		[ 'crm_exercises_image_size', '', 400, [ 8 ], texts['error.crm_exercises_image_size'].replace( '%s', '8' ) ],
		[ 'crm_exercises_files_denied', '', 403, [], texts['error.crm_exercises_files_denied'] ],
	];

	for( const refusal of refusals ) {

		const refusing_ = library( { 'crm-exercises/media-upload' : function() { return [ refusal[2], { error : 'x', code : refusal[0], params : refusal[3] } ] } } );
		const v = world( { hash : '#exercise-00002', answers : refusing_.answers, packages : packages_() } );
		await settle();
		const field_ = inMain( v, '#upload-input' )[0];
		field_.files = [ file( 'big.mp4', 3000 ), file( 'ok.pdf', 100 ) ];
		fire( field_, 'change', { target : field_ } );
		click( v, inMain( v, '#upload-send' )[0] );
		await settle();
		check( 'the refusal '+ refusal[0]+ ' is the sentence of the package in the line of the file - the next file is tried all the same - and the line says it failed', inMain( v, '#upload-list li' ).length === 2 && inMain( v, '#upload-list li' )[0].dataset.state === 'failed' && hasText( inMain( v, '#upload-list li' )[0], refusal[4] ) && v.all( 'crm-exercises/media-upload' ).length === 2 && inMain( v, '#upload-list li' )[1].dataset.state === 'failed' );
	}

	const empty0 = world( { hash : '#exercise-00002', answers : library().answers, packages : packages_() } );
	await settle();
	inMain( empty0, '#upload-input' )[0].files = [ file( 'none.png', 0 ) ];
	fire( inMain( empty0, '#upload-input' )[0], 'change', { target : inMain( empty0, '#upload-input' )[0] } );
	click( empty0, inMain( empty0, '#upload-send' )[0] );
	await settle();
	check( 'a file with no bytes is said so in its line and nothing is sent for it', empty0.all( 'crm-exercises/media-upload' ).length === 0 && hasText( inMain( empty0, '#upload-list li' )[0], texts['exercises.upload-empty'] ) );

	// The web server that takes no large request: smaller parts, down to the floor
	let sizes = [];
	const tight = library( { 'crm-exercises/media-upload' : function( data, chunk ) {
		sizes.push( chunk.to - chunk.from );
		return chunk.to - chunk.from > 300000 ? [ 413, 'x' ] : [ 200, data.index + 1 < data.count ? { upload : 'u1', index : data.index } : { media : medium( 50, 'pdf', { name : data.name } ) } ];
	} } );
	const small = world( { hash : '#exercise-00002', answers : tight.answers, packages : packages_( { chunk : 1048576 } ) } );
	await settle();
	inMain( small, '#upload-input' )[0].files = [ file( 'long.pdf', 900000 ) ];
	fire( inMain( small, '#upload-input' )[0], 'change', { target : inMain( small, '#upload-input' )[0] } );
	click( small, inMain( small, '#upload-send' )[0] );
	await settle();
	check( 'a web server that answers 413 is met with parts half as large, from the beginning, until it takes them - and the file arrives whole', sizes[0] === 900000 && sizes[1] === 450000 && sizes[2] === 225000 && inMain( small, '#upload-list li' )[0].dataset.state === 'done' && sizes.slice( 2 ).reduce( function( sum, size ) { return sum + size }, 0 ) === 900000 );
	const floor = library( { 'crm-exercises/media-upload' : function() { return [ 413, '<html>Request Entity Too Large</html>' ] } } );
	const nothing_ = world( { hash : '#exercise-00002', answers : floor.answers, packages : packages_( { chunk : 400000 } ) } );
	await settle();
	inMain( nothing_, '#upload-input' )[0].files = [ file( 'long.pdf', 900000 ) ];
	fire( inMain( nothing_, '#upload-input' )[0], 'change', { target : inMain( nothing_, '#upload-input' )[0] } );
	click( nothing_, inMain( nothing_, '#upload-send' )[0] );
	await settle();
	check( 'a web server that takes no part even at the floor is said so in the sentence of the package: it names the limit of the server, and the page does not loop', hasText( inMain( nothing_, '#upload-list li' )[0], texts['exercises.upload-floor'] ) && nothing_.all( 'crm-exercises/media-upload' ).length < 6 );

	// The session ends in the middle of a run
	const ended = library( { 'crm-exercises/media-upload' : function() { return [ 401, { error : 'x', code : 'session' } ] } } );
	const out = world( { hash : '#exercise-00002', answers : ended.answers, packages : packages_() } );
	await settle();
	inMain( out, '#upload-input' )[0].files = [ file( 'a.png', 100 ), file( 'b.png', 100 ), file( 'c.png', 100 ) ];
	fire( inMain( out, '#upload-input' )[0], 'change', { target : inMain( out, '#upload-input' )[0] } );
	click( out, inMain( out, '#upload-send' )[0] );
	await settle();
	check( 'a session that ended stops the run once: the dialog of the session is open, the files that did not go are said with their number and are not dropped, and no more chunks are sent', out.all( 'crm-exercises/media-upload' ).length === 1 && out.dialogs.length === 1 && inMain( out, '#upload-list li' ).every( function( row ) { return row.dataset.state === 'failed' } ) && hasText( inMain( out, '#upload-list li' )[1], texts['exercises.upload-not-sent'] ) && hasText( out.toast, texts['exercises.upload-cut-many'].replace( '%s', '3' ) ) );
	const offline = library( { 'crm-exercises/media-upload' : function() { return 'offline' } } );
	const lost_ = world( { hash : '#exercise-00002', answers : offline.answers, packages : packages_() } );
	await settle();
	inMain( lost_, '#upload-input' )[0].files = [ file( 'a.png', 100 ) ];
	fire( inMain( lost_, '#upload-input' )[0], 'change', { target : inMain( lost_, '#upload-input' )[0] } );
	click( lost_, inMain( lost_, '#upload-send' )[0] );
	await settle();
	check( 'a request that does not arrive is the sentence of a lost connection in the line of the file', hasText( inMain( lost_, '#upload-list li' )[0], texts['error.offline'] ) );

	// A drop on the box is an upload as well
	const drop = world( { hash : '#exercise-00002', answers : library().answers, packages : packages_() } );
	await settle();
	fire( inMain( drop, '#upload-box' )[0], 'drop', { preventDefault : function() {}, dataTransfer : { files : [ file( 'dropped.png', 10 ) ] } } );
	await settle();
	check( 'files dropped on the box are sent as the files of the field are', drop.all( 'crm-exercises/media-upload' ).length === 1 && drop.last( 'crm-exercises/media-upload' ).data.name === 'dropped.png' );

	// === G. both languages, and what was typed
	const english = world( { hash : '#exercises', locale : 'en_US', answers : library().answers, packages : packages_() } );
	await settle();
	check( 'in English the list has the English words and no German one, and no key stands for a word', hasText( english.main, textsEn['exercises.column-media'] ) && hasText( english.main, textsEn['exercises.all'] ) && hasText( english.main, texts['exercises.column-media'] ) === false && /\bexercises\.[a-z-]+/.test( textOf( english.main ) ) === false );
	const englishOne = world( { hash : '#exercise-00001', locale : 'en_US', answers : library().answers, packages : packages_() } );
	await settle();
	check( '...and at an exercise with its media, its sentences and its buttons', hasText( englishOne.main, textsEn['exercises.media'] ) && hasText( englishOne.main, textsEn['exercises.gone'] ) && hasText( englishOne.main, textsEn['exercises.file-missing'] ) && /\bexercises\.[a-z-]+/.test( textOf( englishOne.main ) ) === false && buttonOf( englishOne, 11, 'delete' ).getAttribute( 'aria-label' ) === filled( textsEn['exercises.action-of'], textsEn['exercises.media-delete'], 'Notenblatt' ) && textsEn['exercises.media-delete'] !== texts['exercises.media-delete'] && hasText( englishOne.main, 'Heads' ) === false );
	check( 'the sentences say Workbench, as the terms of the surface have it, and never Werkstatt', Object.keys( own.de_DE ).every( function( key ) { return own.de_DE[key].indexOf( 'Werkstatt' ) === -1 } ) );
	check( 'both languages have the same keys, none of them empty, and every word the script asks for is one of them', Object.keys( own.de_DE ).join() === Object.keys( own.en_US ).join() && Object.keys( own.de_DE ).every( function( key ) { return own.de_DE[key] !== '' && own.en_US[key] !== '' } ) && ( function() {
		const asked = new Set();
		( ( script+ planScript+ settingsScript ).match( /\bt\( '([a-z0-9.-]+)'/g ) || [] ).forEach( function( one ) { asked.add( one.slice( 4, -1 ) ) } );
		( ( script+ planScript+ settingsScript ).match( /'(exercises\.[a-z0-9-]+|nav\.exercises)'/g ) || [] ).forEach( function( one ) { asked.add( one.slice( 1, -1 ) ) } );
		return Array.from( asked ).filter( function( key ) { return key.endsWith( '-' ) === false } ).every( function( key ) { return typeof texts[key] === 'string' && typeof textsEn[key] === 'string' } );
	} )() );
	check( 'every word of the package for the page - those of the status and of the refusals aside - is read by the script: by its name, or by the beginning of a name it puts together', Object.keys( own.de_DE ).filter( function( key ) { return /^(exercises\.(?!files-|folder-|held-|library-|lost-|type-|veto-|gone$)|nav\.exercises)/.test( key ) } ).every( function( key ) { return ( script+ planScript+ settingsScript ).indexOf( "'"+ key+ "'" ) !== -1 || ( script+ planScript+ settingsScript ).indexOf( "'"+ key.replace( /[a-z0-9]+$/, '' ) ) !== -1 } ) );

	// Brackets, tags and shortcodes in every field a person types stay what they are
	const evil = [ 'x [[/project/company/general/name]] [elementvalues] <img src=x onerror=alert(1)> <b>b</b>', '[', '<' ];
	for( const word of evil ) {

		const hostile = library( {}, {
			elements : [ { uri : '00001', label : word, values : { title : word, description : word, hidden : false } } ],
			library : [ { id : '00001', exists : true, media : 3, assignments : 0, templates : 0 } ],
			media : [ medium( 11, 'image', { label : word, name : word+ '.png' } ), medium( 12, 'pdf', { name : word+ '.pdf', share : { path : '/.crm/exercises/shared/T', url : 'https://example.org/'+ word } } ), medium( 13, 'link', { label : word, url : 'https://example.org/'+ word } ) ],
		} );
		const list_ = world( { hash : '#exercises', answers : hostile.answers, packages : packages_() } );
		await settle();
		const form_ = world( { hash : '#exercise-00001', answers : hostile.answers, packages : packages_() } );
		await settle();
		const texts_ = textOf( inMain( form_, '#media-list' )[0] );
		check( 'a name and a description and a label and a file name and an address of '+ JSON.stringify( word ).slice( 0, 24 )+ ': text in the list, in the form, in the heading and in the rows of the media - no element is made of it, no shortcode is read, and the form holds it as it is',
			textOf( rowsOf( list_ )[0] ).indexOf( word ) !== -1 && all( rowsOf( list_ )[0], 'img' ).length === 0 && all( rowsOf( list_ )[0], 'b' ).length === 0 && inMain( form_, '#f-title' )[0].value === word && inMain( form_, '#f-description' )[0].value === word && inMain( form_, 'h1' )[0].textContent === word
			&& texts_.indexOf( word ) !== -1 && all( inMain( form_, '#media-list' )[0], 'b' ).length === 0 && all( inMain( form_, '#media-list' )[0], 'script' ).length === 0 && all( inMain( form_, '#media-list' )[0], 'img' ).length === 1 && texts_.indexOf( 'Heads' ) === -1 && textOf( inMain( form_, '.crumb' )[0] ).indexOf( word ) !== -1 );
	}

	// Text that looks like markup or a shortcode arrives as text at each place a name, a label or an address is written: the person sees the characters, and no element is made of them
	const W = '[[/x]] [x] <b>b</b> <img src=x onerror=alert(1)>';
	const asText = function( node, word ) { return textOf( node ).indexOf( word ) !== -1 && all( node, 'b' ).length === 0 && all( node, 'i' ).length === 0 && all( node, 'script' ).length === 0 && all( node, 'img' ).length === 0 };
	const wild = library( {}, { library : [ { id : '00001', exists : true, media : 2, assignments : 0, templates : 0 } ], elements : [ { uri : '00001', label : W, values : { title : W, description : '', hidden : false } } ],
		media : [ medium( 11, 'pdf', { label : W, name : W+ '.pdf' } ), medium( 12, 'link', { url : 'https://example.org/'+ W } ) ] } );
	const wildPage = world( { hash : '#exercise-00001', answers : wild.answers, packages : packages_() } );
	await settle();
	const wildInput = inMain( wildPage, '#upload-input' )[0];
	wildInput.files = [ file( W+ '.png', 10 ) ];
	fire( wildInput, 'change', { target : wildInput } );
	click( wildPage, inMain( wildPage, '#upload-send' )[0] );
	await settle();
	check( 'the name of a file in the line of the upload is text: the characters of a tag and of a shortcode are seen, as typed, and nothing of it is an element', asText( inMain( wildPage, '#upload-list li' )[0], W+ '.png' ) && textOf( all( inMain( wildPage, '#upload-list li' )[0], 'strong' )[0] ) === W+ '.png' );
	check( 'the name of the file beside the label of a medium is text', asText( all( inMain( wildPage, '#media-list li' )[0], '.state-note' )[0], W+ '.pdf' ) );
	check( 'the address of a link is text, as the anchor shows it and as the row names it', asText( inMain( wildPage, '#media-list li' )[1], 'https://example.org/'+ W ) && textOf( all( inMain( wildPage, '#media-list li' )[1], 'a' )[0] ) === 'https://example.org/'+ W );
	click( wildPage, buttonOf( wildPage, 11, 'label' ) );
	await settle();
	const wildDialog = wildPage.dialogs[wildPage.dialogs.length - 1];
	check( 'the label of a medium is the value of the field of its dialog, as it was typed, and the dialog has no element made of it', all( wildDialog, 'input' )[0].value === W && all( wildDialog, 'b' ).length === 0 && all( wildDialog, 'img' ).length === 0 );
	click( wildPage, no( wildDialog ) );
	await settle();
	click( wildPage, buttonOf( wildPage, 11, 'delete' ) );
	await settle();
	const wildAsk = wildPage.dialogs[wildPage.dialogs.length - 1];
	check( 'the question before a medium is deleted names it as text: its label, characters and all', asText( wildAsk, W ) );
	click( wildPage, no( wildAsk ) );
	await settle();
	click( wildPage, inMain( wildPage, '#exercise-delete' )[0] );
	await settle();
	check( 'the question before an exercise is deleted names it as text', asText( wildPage.dialogs[wildPage.dialogs.length - 1], W ) );
	const wildImage = library( {}, { media : [ medium( 11, 'image', { label : W, name : 'a.png' } ) ] } );
	const wildImagePage = world( { hash : '#exercise-00001', answers : wildImage.answers, packages : packages_() } );
	await settle();
	check( 'the text of an image for a reader is the label as it is, with its characters', all( inMain( wildImagePage, '#media-list li' )[0], 'img' )[0].getAttribute( 'alt' ) === W );

	// The logbook: the two kinds the package writes are said in its own words, in both languages, and the title the server set down in an entry is text whatever it holds
	const entry = function( id, kind, data ) { return { id : id, at : '2026-03-02T09:00:00Z', source : 'crm-exercises', kind : kind, text : '', by : 'owner@example.com', data : data, project : '', project_label : '', project_known : false } };
	const journal = function() { return [ 200, { entries : [ entry( 4, 'exercise-assigned', { title : W, day : '' } ), entry( 3, 'exercise-removed', { title : W, day : '2026-12-14' } ), entry( 2, 'exercise-assigned', { title : '', day : '' } ), entry( 1, 'exercise-removed', {} ) ], more : false } ] };
	const logs = library( { 'crm-logbook/list' : journal } );
	const logPage = world( { hash : '#client-1-logbook', answers : logs.answers, packages : packages_() } );
	await settle();
	const lines = inMain( logPage, '.logbook-row' );
	check( 'the logbook of a client says the kinds of the package in its own words: the title of the exercise in the sentence, and a sentence with no title where the entry has none - the title with a shortcode and markup in it is text, as typed', lines.length === 4 && asText( lines[0], own.de_DE['exercises.log-assigned'].replace( '%s', W ) ) && asText( lines[1], own.de_DE['exercises.log-removed'].replace( '%s', W ) ) && hasText( lines[2], own.de_DE['exercises.log-assigned-plain'] ) && hasText( lines[3], own.de_DE['exercises.log-removed-plain'] ) );
	const logEn = world( { hash : '#client-1-logbook', locale : 'en_US', answers : library( { 'crm-logbook/list' : journal } ).answers, packages : packages_() } );
	await settle();
	const linesEn = inMain( logEn, '.logbook-row' );
	check( 'the same in English', linesEn.length === 4 && asText( linesEn[0], own.en_US['exercises.log-assigned'].replace( '%s', W ) ) && hasText( linesEn[3], own.en_US['exercises.log-removed-plain'] ) );
	check( 'the logbook knows the five kinds under the key of the package and no other: the two of the owner, the two of the client and the standard plan that was added', crm.logbook.kinds().filter( function( one ) { return one.source === 'crm-exercises' } ).map( function( one ) { return one.kind } ).join() === 'exercise-assigned,exercise-removed,exercise-done,exercise-undone,plan-applied' );
	const ticks = function() { return [ 200, { entries : [ entry( 4, 'exercise-done', { title : W, day : '' } ), entry( 3, 'exercise-undone', { title : W, day : '' } ), entry( 2, 'exercise-done', { title : '', day : '' } ), entry( 1, 'exercise-undone', {} ) ], more : false } ] };
	const tickPage = world( { hash : '#client-1-logbook', answers : library( { 'crm-logbook/list' : ticks } ).answers, packages : packages_() } );
	await settle();
	const tickLines = inMain( tickPage, '.logbook-row' );
	check( 'the logbook says the marks of a client and the marks taken back in the words of the package: the title of the exercise in the sentence - as text, with its shortcode and markup as typed - and a sentence with no title where the entry has none', tickLines.length === 4 && asText( tickLines[0], own.de_DE['exercises.log-done'].replace( '%s', W ) ) && asText( tickLines[1], own.de_DE['exercises.log-undone'].replace( '%s', W ) ) && hasText( tickLines[2], own.de_DE['exercises.log-done-plain'] ) && hasText( tickLines[3], own.de_DE['exercises.log-undone-plain'] ) );
	const tickEn = world( { hash : '#client-1-logbook', locale : 'en_US', answers : library( { 'crm-logbook/list' : ticks } ).answers, packages : packages_() } );
	await settle();
	const tickLinesEn = inMain( tickEn, '.logbook-row' );
	check( 'the same in English', tickLinesEn.length === 4 && asText( tickLinesEn[0], own.en_US['exercises.log-done'].replace( '%s', W ) ) && asText( tickLinesEn[1], own.en_US['exercises.log-undone'].replace( '%s', W ) ) && hasText( tickLinesEn[2], own.en_US['exercises.log-done-plain'] ) && hasText( tickLinesEn[3], own.en_US['exercises.log-undone-plain'] ) );

	const clash = library();
	const hostileConflict = world( { hash : '#exercise-00001', answers : clash.answers, packages : packages_() } );
	await settle();
	clash.state.elements[0].values.title = '<b>[[x]]</b>';
	type( inMain( hostileConflict, '#f-title' )[0], '<i>[[y]]</i>', false );
	inMain( hostileConflict, '#exercise-form' )[0].requestSubmit();
	await settle();
	check( 'the box of a conflict shows what is stored and what was typed as text: tags and brackets are what they are, no element is made of them', hasText( inMain( hostileConflict, '#exercise-conflict' )[0], '<b>[[x]]</b>' ) && hasText( inMain( hostileConflict, '#exercise-conflict' )[0], '<i>[[y]]</i>' ) && all( inMain( hostileConflict, '#exercise-conflict' )[0], 'b' ).length === 0 && all( inMain( hostileConflict, '#exercise-conflict' )[0], 'i' ).length === 0 );
	const word = library( { 'elements/delete' : function() { return [ 409, { error : 'Die Übung <b>[[x]]</b> wird gebraucht.', code : 'crm_elements_vetoed' } ] } } );
	const vetoed = world( { hash : '#exercise-00002', answers : word.answers, packages : packages_() } );
	await settle();
	click( vetoed, inMain( vetoed, '#exercise-delete' )[0] );
	await settle();
	click( vetoed, yes( vetoed.dialogs[0] ) );
	await settle();
	check( 'the sentence of a veto is text, whatever the package wrote in it', hasText( inMain( vetoed, '#exercise-veto' )[0], 'Die Übung <b>[[x]]</b> wird gebraucht.' ) && all( inMain( vetoed, '#exercise-note' )[0], 'b' ).length === 0 );

	// === H. the tab Exercises of the card of a client
	check( 'the script of the tab compiles, builds no markup from data and runs no text as code', ( function() { try { new vm.Script( planScript, { filename : 'crm-exercises-plan.js' } ); return true; } catch( error ) { return false; } } )() && /innerHTML|insertAdjacentHTML|outerHTML|document\.write|\beval\(|new Function|setAttribute\( *'style'|\.style\.|cssText|setAttribute\( *'on|Number\( *item\.exercise|Number\( *one\.id/.test( planScript ) === false );
	check( 'the style sheet names no colour of its own in the rules of the tab', /#[0-9a-fA-F]{3,6}\b|rgb\(/.test( sheet ) === false );

	const tabbed = planned();
	await settle();
	const clientTabs = tabbed.win.Nino.crm.cards.tabs( 'client' );
	check( 'the card of a client has the tab Exercises once, with its word, and no other tab has its rank', clientTabs.filter( function( tab ) { return tab.key === 'exercises' } ).length === 1 && clientTabs.filter( function( tab ) { return tab.key === 'exercises' } )[0].rank === 400 && clientTabs.filter( function( tab ) { return tab.rank === 400 } ).length === 1 && texts_of( inMain( tabbed, '.tabs button' ) ).some( function( word ) { return word === texts['exercises.plan-tab'] } ) );
	check( 'the tab asks for the plan of that client once, the id of the client as text, and nothing else of the plan', tabbed.all( 'crm-exercises/plan' ).length === 1 && tabbed.last( 'crm-exercises/plan' ).data.client === '1' && tabbed.sent().filter( function( name ) { return name.startsWith( 'crm-exercises/' ) } ).length === 1 );
	check( 'it draws a row for each assignment in the order of the plan: the title of the exercise, a number, and the exercise that is hidden marked as hidden', rowsOfPlan( tabbed ).map( function( row ) { return row.dataset.id } ).join() === '1,2,3,4,5' && rowsOfPlan( tabbed ).map( function( row ) { return all( row, '.plan-title' )[0].textContent } ).join( '|' ) === [ 'Tonleitern', 'Atmung', 'Zwei', texts['exercises.missing-title'].replace( '%s', '00009' ), 'Alte Übung' ].join( '|' )
		&& rowOf( tabbed, 5 ).dataset.state === 'hidden' && hasText( rowOf( tabbed, 5 ), texts['exercises.f-hidden'] ) && rowOf( tabbed, 1 ).dataset.state === 'ok' && all( rowOf( tabbed, 2 ), '.plan-no' )[0].textContent === '2.' );
	check( 'the exercise 2 and the exercise 00002 are two exercises in the plan: each row keeps the short name as text', rowOf( tabbed, 3 ).dataset.exercise === '2' && rowOf( tabbed, 2 ).dataset.exercise === '00002' && rowOf( tabbed, 3 ).querySelectorAll( '.plan-title' )[0].textContent === 'Zwei' );
	check( 'the day is the server\'s: "today" is the day of the answer, in the form of the surface - not the one of the clock of the browser', textOf( inMain( tabbed, '#plan-today' )[0] ) === texts['exercises.plan-today'].replace( '%s', '17.05.2031' ) );
	check( 'the page of the plan has its view and its text as the server holds them: the text is the value of a field - markup and brackets in it are what they are', inMain( tabbed, '#plan-view' )[0].value === 'list' && inMain( tabbed, '#plan-text' )[0].value === 'Hallo [[x]] <b>Anna</b>' && all( inMain( tabbed, '#plan-head' )[0], 'b' ).length === 0 );
	check( 'a row holds the text, the day, the rhythm, the number of times (empty is endless, and says so) and the kind as the server holds them', field( tabbed, 'text', 1 ).value === 'Langsam [[x]] <b>fett</b>' && field( tabbed, 'day', 1 ).value === '2026-12-01' && field( tabbed, 'rhythm', 1 ).value === 'daily' && field( tabbed, 'times', 1 ).value === '7' && field( tabbed, 'mode', 1 ).value === 'check'
		&& field( tabbed, 'times', 2 ).value === '' && field( tabbed, 'times', 2 ).placeholder === texts['exercises.plan-endless'] && field( tabbed, 'mode', 3 ).value === 'permanent' && field( tabbed, 'rhythm', 3 ).value === 'weekly' );
	check( 'a text with a shortcode, brackets and a tag in it is text in the row: no element is made of it', all( rowOf( tabbed, 1 ), 'b' ).length === 0 && all( inMain( tabbed, '#plan-items' )[0], 'b' ).length === 0 );
	check( 'rhythm and number of times are off where the assignment has no day, and on where it has one', field( tabbed, 'rhythm', 2 ).disabled === true && field( tabbed, 'times', 2 ).disabled === true && field( tabbed, 'rhythm', 1 ).disabled !== true && field( tabbed, 'times', 1 ).disabled !== true && field( tabbed, 'day', 2 ).disabled !== true );
	check( 'each account of the client has its stand at each assignment that is to be checked off: its name, or its address where it has none - "3 of 7, last on" with a day, "done on" or "open" without', textOf( inMain( tabbed, '#plan-stand-1' )[0] ) === texts['exercises.plan-stand-last'].replace( '%s', 'Anna' ).replace( '%s', '3' ).replace( '%s', '7' ).replace( '%s', '10.12.2026' ) + texts['exercises.plan-stand-count'].replace( '%s', 'ben@example.org' ).replace( '%s', '0' ).replace( '%s', '7' )
		&& textOf( inMain( tabbed, '#plan-stand-2' )[0] ) === texts['exercises.plan-stand-done'].replace( '%s', 'Anna' ).replace( '%s', '03.12.2026' ) + texts['exercises.plan-stand-open'].replace( '%s', 'ben@example.org' ) );
	check( 'an assignment that is permanent has no stand', inMain( tabbed, '#plan-stand-3' ).length === 0 );
	check( 'the number at the row says nothing of an account the client has no more: the stand has the accounts the server named, and no sentence of "no account" stands where there are some', inMain( tabbed, '#plan-no-accounts' ).length === 0 && all( inMain( tabbed, '#plan-stand-1' )[0], 'li' ).length === 2 );
	check( 'the row of an exercise that is gone says so, with the short name, and can be taken out like any other', rowOf( tabbed, 4 ).dataset.state === 'missing' && hasText( rowOf( tabbed, 4 ), texts['exercises.exercise-gone'] ) && rowButton( tabbed, 4, 'remove' ) !== undefined && field( tabbed, 'text', 4 ).value === 'Rest' );
	check( 'each row has its actions as buttons with an icon and a name that says what they do and for which exercise - up, down and, last, the bin in red - and the first row cannot go up, the last cannot go down', all( rowOf( tabbed, 2 ), 'button' ).map( function( b ) { return b.dataset.act } ).join() === 'up,down,remove' && all( rowOf( tabbed, 2 ), 'button' ).every( function( b ) { return all( b, 'svg' ).length === 1 && b.getAttribute( 'aria-label' ) === b.title && b.textContent === '' } )
		&& rowButton( tabbed, 2, 'up' ).getAttribute( 'aria-label' ) === texts['exercises.action-of'].replace( '%s', texts['exercises.media-up'] ).replace( '%s', 'Atmung' ) && rowButton( tabbed, 2, 'remove' ).classList.contains( 'danger' ) === true && rowButton( tabbed, 1, 'up' ).disabled === true && rowButton( tabbed, 5, 'down' ).disabled === true && rowButton( tabbed, 1, 'down' ).disabled !== true );
	check( 'the controls of a row are named by their label and described by the title of the exercise', field( tabbed, 'day', 2 ).getAttribute( 'aria-describedby' ) === 'plan-title-2' && inMain( tabbed, '#plan-title-2' )[0].textContent === 'Atmung' && all( rowOf( tabbed, 2 ), 'label' ).length === 5 );
	check( 'the button that adds is there, with an icon and its word', textOf( inMain( tabbed, '#plan-add' )[0] ) === texts['exercises.plan-add'] && all( inMain( tabbed, '#plan-add' )[0], 'svg' ).length === 1 && inMain( tabbed, '#plan-save' )[0].classList.contains( 'primary' ) === true );

	// What is typed in a row changes the row and nothing else
	const asked_ = tabbed.sent().length;
	type( field( tabbed, 'day', 2 ), '2026-12-14' );
	check( 'a day typed in a row turns rhythm and number of times on, and asks nothing of the server', field( tabbed, 'rhythm', 2 ).disabled !== true && field( tabbed, 'times', 2 ).disabled !== true && tabbed.sent().length === asked_ );
	type( field( tabbed, 'day', 1 ), '' );
	check( 'a day taken away turns them off again and puts the rhythm to once and the number to endless: a plan that repeats has a day', field( tabbed, 'rhythm', 1 ).disabled === true && field( tabbed, 'times', 1 ).disabled === true && field( tabbed, 'rhythm', 1 ).value === 'once' && field( tabbed, 'times', 1 ).value === '' );
	type( field( tabbed, 'mode', 1 ), 'permanent' );
	check( 'the kind permanent takes the stand of the row away at once, check brings it back', inMain( tabbed, '#plan-stand-1' )[0].hidden === true && ( function() { type( field( tabbed, 'mode', 1 ), 'check' ); return inMain( tabbed, '#plan-stand-1' )[0].hidden !== true; } )() );

	// Save: the page and each assignment that was changed, one after the other, each with the state the answer before gave
	const saving = planned();
	await settle();
	check( 'a Save with nothing changed sends nothing and says so', ( function() { click( saving, inMain( saving, '#plan-save' )[0] ); return saving.sent().filter( function( name ) { return name.startsWith( 'crm-exercises/' ) && name !== 'crm-exercises/plan' } ).length === 0 && hasText( saving.toast, texts['exercises.no-changes'] ); } )() );
	type( inMain( saving, '#plan-view' )[0], 'calendar' );
	type( inMain( saving, '#plan-text' )[0], 'Neu <i>[[y]]</i>\nzweite Zeile', false );
	type( field( saving, 'text', 2 ), 'Ruhig [[a]]', false );
	type( field( saving, 'day', 2 ), '2026-12-14' );
	type( field( saving, 'rhythm', 2 ), 'weekly' );
	type( field( saving, 'times', 2 ), '4' );
	type( field( saving, 'mode', 3 ), 'check' );
	click( saving, inMain( saving, '#plan-save' )[0] );
	await settle();
	const saves = saving.calls.filter( function( call ) { return call.action === 'crm-exercises/plan-save' || call.action === 'crm-exercises/item-save' } );
	check( 'it writes the page first and then each assignment that was changed, in the order of the plan, and no assignment that was not', saves.map( function( call ) { return call.action+ ':'+ ( call.data.id ?? '' ) } ).join() === 'crm-exercises/plan-save:,crm-exercises/item-save:2,crm-exercises/item-save:3' );
	check( 'the page is sent with its view and its text as typed, the client as text and the state it was read in', JSON.stringify( saves[0].data ) === JSON.stringify( { client : '1', was : 'S0', view : 'calendar', text : 'Neu <i>[[y]]</i>\nzweite Zeile' } ) );
	check( 'an assignment is sent as a whole - the five fields, the exercise as it is stored (text), the number of times a number - and each write carries the state the answer before it gave, never the one the page was read in', JSON.stringify( saves[1].data ) === JSON.stringify( { client : '1', was : 'S1', id : 2, exercise : '00002', text : 'Ruhig [[a]]', day : '2026-12-14', rhythm : 'weekly', times : 4, mode : 'check' } )
		&& JSON.stringify( saves[2].data ) === JSON.stringify( { client : '1', was : 'S2', id : 3, exercise : '2', text : '', day : '2026-12-20', rhythm : 'weekly', times : 0, mode : 'check' } ) );
	check( 'what the server holds afterwards is what was typed, the page says it is saved, the Save is free, and the form is clean: a second Save sends nothing', saving.plan.state.view === 'calendar' && saving.plan.state.items[1].times === 4 && saving.plan.state.items[2].mode === 'check' && hasText( saving.toast, texts['exercises.plan-saved'] ) && inMain( saving, '#plan-save' )[0].disabled !== true && ( function() { click( saving, inMain( saving, '#plan-save' )[0] ); return saving.calls.filter( function( call ) { return call.action === 'crm-exercises/item-save' } ).length === 2; } )() );
	check( 'the row of the assignment that became one to check off has its stand now', inMain( saving, '#plan-stand-3' ).length === 1 );
	check( 'Ctrl+S is the Save of the tab: with a change it writes, and nothing is written twice', ( function() { type( field( saving, 'text', 1 ), 'Mit Strg+S', false ); press( saving, 's', field( saving, 'text', 1 ), { ctrlKey : true } ); return true; } )() );
	await settle();
	check( '...the change is stored', saving.plan.state.items[0].text === 'Mit Strg+S' && saving.calls.filter( function( call ) { return call.action === 'crm-exercises/item-save' } ).length === 3 );

	// A field that is wrong is said before anything is sent
	const wrong = planned();
	await settle();
	type( field( wrong, 'times', 1 ), '12x', false );
	click( wrong, inMain( wrong, '#plan-save' )[0] );
	await settle();
	check( 'a number of times that is no number is said at the field and in the line of the Save, nothing is sent, and the field has the focus and keeps what was typed', wrong.all( 'crm-exercises/item-save' ).length === 0 && textOf( inMain( wrong, '#plan-problem' )[0] ) === texts['exercises.plan-problem-times'] && field( wrong, 'times', 1 ).value === '12x' && field( wrong, 'times', 1 ).focused === true );
	type( field( wrong, 'times', 1 ), '', false );
	type( field( wrong, 'day', 1 ), '2026-12-04' );
	field( wrong, 'day', 1 ).validity = { badInput : true };
	click( wrong, inMain( wrong, '#plan-save' )[0] );
	await settle();
	check( 'a day that is half typed is no day, and is not sent as none', wrong.all( 'crm-exercises/item-save' ).length === 0 && textOf( inMain( wrong, '#plan-problem' )[0] ) === texts['exercises.plan-problem-day'] );

	// The server refuses a field: the sentence is said, and what was typed stays
	const refusing_ = planned( {}, { 'crm-exercises/item-save' : function() { return [ 400, { error : 'x', code : 'crm_exercises_text_long', params : [ 1000 ], field : 'text' } ] } } );
	await settle();
	type( field( refusing_, 'text', 2 ), 'zu lang', false );
	click( refusing_, inMain( refusing_, '#plan-save' )[0] );
	await settle();
	check( 'a refusal of the server is a sentence in the line of the Save and in the toast, the field keeps what was typed, and the Save is free', textOf( inMain( refusing_, '#plan-problem' )[0] ) === texts['error.crm_exercises_text_long'].replace( '%s', '1000' )+ ' '+ texts['exercises.plan-stopped'].replace( '%s', '2' ).replace( '%s', 'Atmung' ) && hasText( refusing_.toast, texts['error.crm_exercises_text_long'].replace( '%s', '1000' ) ) );
	check( '...the text stays in the field, and the Save is free', field( refusing_, 'text', 2 ).value === 'zu lang' && inMain( refusing_, '#plan-save' )[0].disabled !== true );

	// The tab is the one a page leaves with a question where something was typed
	const leaving = planned();
	await settle();
	type( field( leaving, 'text', 1 ), 'nicht gespeichert', false );
	leaving.location.hash = '#clients';
	await settle();
	check( 'a plan with input that was not saved is not left without a question: the address is put back and the question is asked', leaving.dialogs.length === 1 && hasText( leaving.dialogs[0], texts['leave.title'] ) && leaving.location.hash === '#client-1-exercises' && field( leaving, 'text', 1 ).value === 'nicht gespeichert' );
	click( leaving, no( leaving.dialogs[0] ) );
	await settle();
	const quiet_ = planned();
	await settle();
	quiet_.location.hash = '#clients';
	await settle();
	check( 'and a plan with nothing typed is left without one', quiet_.dialogs.length === 0 && quiet_.location.hash === '#clients' );

	// Moving: the whole order, with the state
	const moving = planned();
	await settle();
	click( moving, rowButton( moving, 3, 'up' ) );
	await settle();
	check( 'up sends the ids of all the assignments in the new order and the state the page was read in, the client as text', JSON.stringify( moving.last( 'crm-exercises/item-move' ).data ) === JSON.stringify( { client : '1', was : 'S0', ids : [ 1, 3, 2, 4, 5 ] } ) );
	check( '...the page shows the order the server has, says so, and the focus stays on the button that was pressed', rowsOfPlan( moving ).map( function( row ) { return row.dataset.id } ).join() === '1,3,2,4,5' && hasText( moving.toast, texts['exercises.moved'] ) && rowButton( moving, 3, 'up' ).focused === true );
	click( moving, rowButton( moving, 3, 'up' ) );
	await settle();
	check( 'a second step goes on from the state the first gave, and the assignment that is first cannot go up - the focus is on the other way then, never on nothing', JSON.stringify( moving.last( 'crm-exercises/item-move' ).data.ids ) === JSON.stringify( [ 3, 1, 2, 4, 5 ] ) && moving.last( 'crm-exercises/item-move' ).data.was === 'S1' && rowButton( moving, 3, 'up' ).disabled === true && rowButton( moving, 3, 'down' ).focused === true );
	click( moving, rowButton( moving, 5, 'up' ) );
	await settle();
	click( moving, rowButton( moving, 5, 'down' ) );
	await settle();
	check( 'up sends the order with the assignment one place earlier, and down with it one place later', JSON.stringify( moving.all( 'crm-exercises/item-move' )[2].data.ids ) === JSON.stringify( [ 3, 1, 2, 5, 4 ] ) && JSON.stringify( moving.last( 'crm-exercises/item-move' ).data.ids ) === JSON.stringify( [ 3, 1, 2, 4, 5 ] ) );
	type( field( moving, 'text', 2 ), 'während des Verschiebens getippt', false );
	click( moving, rowButton( moving, 2, 'down' ) );
	await settle();
	check( 'what was typed in a row is still in it after a move: moving writes the order and nothing else', field( moving, 'text', 2 ).value === 'während des Verschiebens getippt' && moving.plan.state.items.find( function( item ) { return item.id === 2 } ).text === '' );

	// Taking out: with no tick at once, with ticks after a question
	const taking = planned();
	await settle();
	click( taking, rowButton( taking, 5, 'remove' ) );
	await settle();
	check( 'an assignment with no tick is taken out at once: the id and the state are sent, the row is gone, and the focus is on the list', taking.dialogs.length === 0 && JSON.stringify( taking.last( 'crm-exercises/item-remove' ).data ) === JSON.stringify( { client : '1', was : 'S0', id : 5 } ) && rowOf( taking, 5 ) === undefined && rowsOfPlan( taking ).length === 4 && hasText( taking.toast, texts['exercises.plan-removed'] ) && inMain( taking, '#plan-items-title' )[0].focused === true );
	click( taking, rowButton( taking, 1, 'remove' ) );
	await settle();
	check( 'an assignment with ticks is asked about first, with its title and the number of ticks that go with it, and nothing is sent before the answer', taking.dialogs.length === 1 && hasText( taking.dialogs[0], texts['exercises.plan-remove-ticks-many'].replace( '%s', 'Tonleitern' ).replace( '%s', '4' ) ) && taking.all( 'crm-exercises/item-remove' ).length === 1 );
	click( taking, no( taking.dialogs[0] ) );
	await settle();
	check( '...a no takes nothing out', taking.all( 'crm-exercises/item-remove' ).length === 1 && rowOf( taking, 1 ) !== undefined );
	click( taking, rowButton( taking, 2, 'remove' ) );
	await settle();
	check( '...one tick says it in the singular', hasText( taking.dialogs[1], texts['exercises.plan-remove-ticks-one'].replace( '%s', 'Atmung' ) ) );
	click( taking, no( taking.dialogs[1] ) );
	await settle();
	click( taking, rowButton( taking, 1, 'remove' ) );
	await settle();
	click( taking, yes( taking.dialogs[2] ) );
	await settle();
	check( '...a yes takes it out, with the state of the plan as it is now', taking.all( 'crm-exercises/item-remove' ).length === 2 && taking.last( 'crm-exercises/item-remove' ).data.id === 1 && taking.last( 'crm-exercises/item-remove' ).data.was === 'S1' && rowOf( taking, 1 ) === undefined );
	click( taking, rowButton( taking, 4, 'remove' ) );
	await settle();
	check( 'the assignment whose exercise is gone is taken out like another: no question where it has no tick', rowOf( taking, 4 ) === undefined && taking.all( 'crm-exercises/item-remove' ).length === 3 );
	type( field( taking, 'text', 3 ), 'bleibt', false );
	click( taking, rowButton( taking, 2, 'remove' ) );
	await settle();
	click( taking, yes( taking.dialogs[taking.dialogs.length - 1] ) );
	await settle();
	check( 'the input of the other rows stays where an assignment was taken out', field( taking, 'text', 3 ).value === 'bleibt' && rowsOfPlan( taking ).map( function( row ) { return row.dataset.id } ).join() === '3' );
	click( taking, rowButton( taking, 3, 'remove' ) );
	await settle();
	check( 'with the last one gone the plan says it has none, and the focus is on the button that adds', rowsOfPlan( taking ).length === 0 && textOf( inMain( taking, '#plan-empty' )[0] ) === texts['exercises.plan-empty'] && inMain( taking, '#plan-add' )[0].focused === true );

	// Adding: the exercises that are not hidden, a search, more than one
	const adding = planned();
	await settle();
	click( adding, inMain( adding, '#plan-add' )[0] );
	await settle();
	check( 'the button that adds asks the type for its exercises, the language of the site, and opens a dialog', adding.last( 'elements/list' ).data.type === 'crm-exercises' && adding.last( 'elements/list' ).data.locale === 'de_DE' && adding.dialogs.length === 1 && hasText( adding.dialogs[0], texts['exercises.plan-picker-title'] ) );
	const picked = function() { return all( adding.dialogs[0], 'input' ).filter( function( one ) { return one.type === 'checkbox' } ) };
	check( 'it offers each exercise that is not hidden, by name, with a box - the one that is hidden is not there - and the short names 2 and 00002 are two boxes', picked().map( function( one ) { return one.value } ).join() === '00007,00002,00001,2' && all( adding.dialogs[0], '.plan-picker-list li' ).length === 4 && all( adding.dialogs[0], '.plan-picker-list li' ).every( function( one ) { return one.hidden !== true } ) );
	check( 'a title with markup and brackets is text in the list', all( adding.dialogs[0], 'b' ).length === 0 && hasText( adding.dialogs[0], '<b>[[x]]</b> [y]' ) );
	type( all( adding.dialogs[0], 'input' ).find( function( one ) { return one.id === 'plan-picker-search' } ), 'ton', false );
	check( 'the search narrows the list to what it finds, by name, and says nothing was found where nothing is', all( adding.dialogs[0], '.plan-picker-list li' ).filter( function( one ) { return one.hidden !== true } ).map( function( one ) { return one.dataset.id } ).join() === '00001' && all( adding.dialogs[0], '#plan-picker-none' )[0].hidden === true );
	type( all( adding.dialogs[0], 'input' ).find( function( one ) { return one.id === 'plan-picker-search' } ), 'zzz', false );
	check( '...and says it where nothing is found', all( adding.dialogs[0], '#plan-picker-none' )[0].hidden !== true && textOf( all( adding.dialogs[0], '#plan-picker-none' )[0] ) === texts['exercises.none'] );
	type( all( adding.dialogs[0], 'input' ).find( function( one ) { return one.id === 'plan-picker-search' } ), '', false );
	click( adding, yes( adding.dialogs[0] ) );
	await settle();
	check( 'the choice of none is a sentence in the dialog, which stays open, and nothing is sent', adding.all( 'crm-exercises/item-add' ).length === 0 && adding.dialogs[0].open === true && textOf( all( adding.dialogs[0], '#dlg-problem' )[0] ) === texts['exercises.plan-picker-choose'] );
	const choose_ = function( id ) { const box = picked().find( function( one ) { return one.value === id } ); box.checked = true; fire( box, 'change', { target : box } ); };
	choose_( '2' );
	choose_( '00002' );
	choose_( '00001' );
	check( 'the dialog counts what is chosen', textOf( all( adding.dialogs[0], '#plan-picker-count' )[0] ) === texts['exercises.plan-picker-count'].replace( '%s', '3' ) );
	click( adding, yes( adding.dialogs[0] ) );
	await settle();
	check( 'the exercises that were chosen are sent as text in the order they were chosen, with the client and the state of the plan: 2 and 00002 are not the same', JSON.stringify( adding.last( 'crm-exercises/item-add' ).data ) === JSON.stringify( { client : '1', was : 'S0', exercises : [ '2', '00002', '00001' ] } ) );
	check( '...they stand at the end of the plan, in that order, with their default fields, the dialog is closed, and the page says how many were added', rowsOfPlan( adding ).map( function( row ) { return row.dataset.exercise } ).join() === '00001,00002,2,00009,00003,2,00002,00001' && adding.dialogs[0].open !== true && hasText( adding.toast, texts['exercises.plan-added-many'].replace( '%s', '3' ) ) && field( adding, 'mode', 6 ).value === 'check' && field( adding, 'day', 6 ).value === '' && field( adding, 'text', 6 ).focused === true );
	type( field( adding, 'text', 1 ), 'noch nicht gespeichert', false );
	click( adding, inMain( adding, '#plan-add' )[0] );
	await settle();
	const picked2 = all( adding.dialogs[1], 'input' ).filter( function( one ) { return one.type === 'checkbox' } );
	picked2[0].checked = true;
	fire( picked2[0], 'change', { target : picked2[0] } );
	click( adding, yes( adding.dialogs[1] ) );
	await settle();
	check( 'one exercise is said in the singular, and what was typed in a row stays where exercises are added', hasText( adding.toast, texts['exercises.plan-added-one'] ) && field( adding, 'text', 1 ).value === 'noch nicht gespeichert' && rowsOfPlan( adding ).length === 9 );
	const noList = planned( {}, { 'elements/list' : function() { return [ 200, { columns : [], elements : [ { uri : '00003', label : 'x', values : { title : 'Alte Übung', hidden : true } } ] } ] } } );
	await settle();
	click( noList, inMain( noList, '#plan-add' )[0] );
	await settle();
	check( 'with nothing to offer the dialog says so and where the exercises are made - it does not offer an empty list', noList.dialogs.length === 1 && hasText( noList.dialogs[0], texts['exercises.plan-picker-empty'] ) && all( noList.dialogs[0], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#exercises' } ) && all( noList.dialogs[0], 'input' ).length === 0 );
	const noPermission = planned( {}, {}, { packages : packages_( { elements : false } ) } );
	await settle();
	check( 'an account without the permission of the Elements panel has the plan - the titles come with it - but no button that adds, and is told what is missing', rowsOfPlan( noPermission ).length === 5 && inMain( noPermission, '#plan-add' ).length === 0 && textOf( inMain( noPermission, '#plan-denied' )[0] ) === texts['exercises.denied-elements'] );
	const listFails = planned( {}, { 'elements/list' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } );
	await settle();
	click( listFails, inMain( listFails, '#plan-add' )[0] );
	await settle();
	check( 'exercises that cannot be read are a sentence at the plan and no dialog with an empty list', listFails.dialogs.length === 0 && textOf( inMain( listFails, '#plan-problem' )[0] ) !== '' );
	const refusedAdd = planned( {}, { 'crm-exercises/item-add' : function() { return [ 409, { error : 'x', code : 'crm_exercises_hidden', field : 'exercises' } ] } } );
	await settle();
	click( refusedAdd, inMain( refusedAdd, '#plan-add' )[0] );
	await settle();
	{
		const boxes = all( refusedAdd.dialogs[0], 'input' ).filter( function( one ) { return one.type === 'checkbox' } );
		boxes[0].checked = true;
		fire( boxes[0], 'change', { target : boxes[0] } );
		click( refusedAdd, yes( refusedAdd.dialogs[0] ) );
		await settle();
	}
	check( 'a refusal of the add is a sentence in the dialog, which stays open with its choice', refusedAdd.dialogs[0].open === true && textOf( all( refusedAdd.dialogs[0], '#dlg-problem' )[0] ) === texts['error.crm_exercises_hidden'] && rowsOfPlan( refusedAdd ).length === 5 );

	// Two windows
	const first = planned();
	await settle();
	type( field( first, 'text', 2 ), 'meine Fassung <i>[[m]]</i>', false );
	type( inMain( first, '#plan-text' )[0], 'mein Seitentext', false );
	first.plan.state.items[1].text = 'ihre Fassung <b>[[t]]</b>';
	first.plan.state.items[0].text = 'in der anderen Sitzung geändert';
	first.plan.state.changed = 'S9';
	click( first, inMain( first, '#plan-save' )[0] );
	await settle();
	check( 'a save that finds the plan changed by another window writes nothing and says so in one sentence, in a box with a title', first.plan.state.saved.length === 0 && inMain( first, '#plan-conflict-text' ).length === 1 && textOf( inMain( first, '#plan-conflict-text' )[0] ) === texts['exercises.plan-conflict-kept'] && textOf( inMain( first, '#plan-conflict-title' )[0] ) === texts['exercises.plan-conflict-title'] && inMain( first, '#plan-conflict-title' )[0].focused === true );
	check( '...the plan shows what is stored now, the input is not dropped - it stays in the fields it was typed in', field( first, 'text', 1 ).value === 'in der anderen Sitzung geändert' && field( first, 'text', 2 ).value === 'meine Fassung <i>[[m]]</i>' && inMain( first, '#plan-text' )[0].value === 'mein Seitentext' );
	check( '...and the box says for each field that differs what is stored and what was typed - as text', hasText( inMain( first, '#plan-conflict' )[0], 'ihre Fassung <b>[[t]]</b>' ) && hasText( inMain( first, '#plan-conflict' )[0], 'meine Fassung <i>[[m]]</i>' ) && all( inMain( first, '#plan-conflict' )[0], 'b' ).length === 0 && all( inMain( first, '#plan-conflict' )[0], 'i' ).length === 0 && hasText( inMain( first, '#plan-conflict' )[0], 'mein Seitentext' ) );
	click( first, inMain( first, '#plan-conflict-mine' )[0] );
	await settle();
	check( 'keeping the input closes the box and leaves everything as it is', inMain( first, '#plan-conflict-text' ).length === 0 && field( first, 'text', 2 ).value === 'meine Fassung <i>[[m]]</i>' && first.plan.state.saved.length === 0 );
	click( first, inMain( first, '#plan-save' )[0] );
	await settle();
	check( '...and the next save is a decision about the stored version: it carries its state, and writes the input over it', first.plan.state.saved.join() === 'plan,2' && first.plan.state.items[1].text === 'meine Fassung <i>[[m]]</i>' && first.plan.state.text === 'mein Seitentext' && first.last( 'crm-exercises/plan-save' ).data.was === 'S9' && first.last( 'crm-exercises/item-save' ).data.was === 'S1' );
	const taken = planned();
	await settle();
	type( field( taken, 'text', 2 ), 'verwerfen', false );
	taken.plan.state.items[1].text = 'gespeichert';
	taken.plan.state.changed = 'S9';
	click( taken, inMain( taken, '#plan-save' )[0] );
	await settle();
	click( taken, inMain( taken, '#plan-conflict-take' )[0] );
	await settle();
	check( 'taking the stored version drops what was typed, closes the box, and the plan is clean: a Save sends nothing', field( taken, 'text', 2 ).value === 'gespeichert' && inMain( taken, '#plan-conflict-text' ).length === 0 && ( function() { const n = taken.calls.length; click( taken, inMain( taken, '#plan-save' )[0] ); return taken.calls.length === n; } )() );
	const moveClash = planned();
	await settle();
	moveClash.plan.state.changed = 'S9';
	moveClash.plan.state.items.reverse();
	click( moveClash, rowButton( moveClash, 2, 'down' ) );
	await settle();
	check( 'a move that finds the plan changed writes nothing, shows the stored order and says the one sentence - with no input there is nothing to keep, so the box has no buttons', moveClash.plan.state.changed === 'S9' && rowsOfPlan( moveClash ).map( function( row ) { return row.dataset.id } ).join() === '5,4,3,2,1' && textOf( inMain( moveClash, '#plan-conflict-text' )[0] ) === texts['exercises.plan-conflict-text'] && inMain( moveClash, '#plan-conflict-mine' ).length === 0 );
	click( moveClash, rowButton( moveClash, 2, 'up' ) );
	await settle();
	check( '...the person asks again, with the state they have now, and it goes through, and the box is gone', moveClash.plan.state.items.map( function( item ) { return item.id } ).join() === '5,4,2,3,1' && inMain( moveClash, '#plan-conflict-text' ).length === 0 );
	const goneItem = planned();
	await settle();
	goneItem.plan.state.items = goneItem.plan.state.items.filter( function( item ) { return item.id !== 2 } );
	goneItem.plan.state.changed = 'S9';
	type( field( goneItem, 'text', 2 ), 'für nichts', false );
	type( field( goneItem, 'text', 1 ), 'bleibt', false );
	click( goneItem, inMain( goneItem, '#plan-save' )[0] );
	await settle();
	check( 'an assignment another window took out is not in the plan after a conflict, and what was typed in the others stays', rowOf( goneItem, 2 ) === undefined && field( goneItem, 'text', 1 ).value === 'bleibt' );

	// An assignment that is gone where the save finds it, a plan that cannot be read, a client that is gone
	const vanished = planned( {}, { 'crm-exercises/item-save' : function( data ) { vanished.plan.state.items = vanished.plan.state.items.filter( function( item ) { return item.id !== 2 } ); return [ 404, { error : 'x', code : 'crm_exercises_item', field : 'id' } ] } } );
	await settle();
	type( field( vanished, 'text', 2 ), 'weg', false );
	type( field( vanished, 'text', 1 ), 'bleibt', false );
	click( vanished, inMain( vanished, '#plan-save' )[0] );
	await settle();
	check( 'an assignment that is gone where it is saved is a sentence, the plan is read again, and what was typed in the other rows stays', textOf( inMain( vanished, '#plan-problem' )[0] ) === texts['error.crm_exercises_item']+ ' '+ texts['exercises.plan-stopped'].replace( '%s', '1' ).replace( '%s', 'Tonleitern' ) + ' '+ texts['exercises.plan-stopped-rest'] && rowOf( vanished, 2 ) === undefined && field( vanished, 'text', 1 ).value === 'bleibt' && vanished.all( 'crm-exercises/plan' ).length === 2 );
	const unreadable_ = planned( { type : false } );
	await settle();
	check( 'a type that cannot be read is a sentence of its own and a button to try again: no plan, no rows, no "no exercises"', textOf( inMain( unreadable_, '#plan-state' )[0] ) === texts['exercises.plan-type'] && inMain( unreadable_, '#plan-state' )[0].dataset.state === 'type' && rowsOfPlan( unreadable_ ).length === 0 && inMain( unreadable_, '#plan-empty' ).length === 0 && inMain( unreadable_, '#plan-save' ).length === 0 && inMain( unreadable_, '#plan-retry' ).length === 1 );
	unreadable_.plan.state.type = true;
	click( unreadable_, inMain( unreadable_, '#plan-retry' )[0] );
	await settle();
	check( '...the button reads the plan again and it is there', unreadable_.all( 'crm-exercises/plan' ).length === 2 && rowsOfPlan( unreadable_ ).length === 5 && inMain( unreadable_, '#plan-state' ).length === 0 );
	const noClient = planned( { client : false } );
	await settle();
	check( 'a client that is gone is another sentence, and no plan', textOf( inMain( noClient, '#plan-state' )[0] ) === texts['exercises.plan-client-gone'] && inMain( noClient, '#plan-state' )[0].dataset.state === 'client-gone' && rowsOfPlan( noClient ).length === 0 );
	const hurt = planned( {}, { 'crm-exercises/item-move' : function() { return [ 503, { error : 'x', code : 'crm_exercises_type_saved' } ] } } );
	await settle();
	click( hurt, rowButton( hurt, 1, 'down' ) );
	await settle();
	check( 'a plan that was written and cannot be read is the sentence that it cannot be read, and no plan stands in its place', textOf( inMain( hurt, '#plan-state' )[0] ) === texts['exercises.plan-type'] && rowsOfPlan( hurt ).length === 0 );
	const notRead = planned( {}, { 'crm-exercises/item-move' : function() { return [ 503, { error : 'x', code : 'crm_exercises_type' } ] } } );
	await settle();
	type( field( notRead, 'text', 2 ), 'bleibt', false );
	click( notRead, rowButton( notRead, 1, 'down' ) );
	await settle();
	check( 'a write that was refused because the type cannot be read changes nothing on the page and keeps what was typed', rowsOfPlan( notRead ).length === 5 && field( notRead, 'text', 2 ).value === 'bleibt' && textOf( inMain( notRead, '#plan-problem' )[0] ) === texts['error.crm_exercises_type'] );

	// Nobody: a client with no account in the portal
	const alone = planned( { accounts : [], items : clone( PLAN_ITEMS ).map( function( item ) { return Object.assign( item, { stand : item.stand === null ? null : [] } ) } ) } );
	await settle();
	check( 'a client with no account in the portal gets one sentence that says so, and no stand at any assignment', textOf( inMain( alone, '#plan-no-accounts' )[0] ) === texts['exercises.plan-no-accounts'] && all( inMain( alone, '#plan-items' )[0], 'li' ).filter( function( one ) { return one.dataset.member !== undefined } ).length === 0 );
	const nameless = planned( { accounts : [ { id : 'm9', name : '', email : '', state : 'signed' } ], items : [ assignment( 1, '00001', { stand : standOf( [ { id : 'm9' } ] ) } ) ] } );
	await settle();
	check( 'an account with neither name nor address is shown by its id: a stand is never a sentence with nobody in it', hasText( inMain( nameless, '#plan-stand-1' )[0], 'm9' ) );

	// Both languages, the names of digits, and hostile text
	const planEnglish = planned( {}, {}, { locale : 'en_US' } );
	await settle();
	check( 'in English the tab, the plan and the stand are in English, and the day is written the way that language writes it', texts_of( inMain( planEnglish, '.tabs button' ) ).includes( own.en_US['exercises.plan-tab'] ) && textOf( inMain( planEnglish, '#plan-today' )[0] ) === own.en_US['exercises.plan-today'].replace( '%s', '05/17/2031' ) && textOf( inMain( planEnglish, '#plan-stand-1' )[0] ).startsWith( filled( own.en_US['exercises.plan-stand-last'], 'Anna', 3, 7, '12/10/2026' ) ) && own.en_US['exercises.plan-stand-last'].split( '%s' ).length === 5 );
	check( '...the labels, the rhythms and the kinds are the words of that language', hasText( rowOf( planEnglish, 1 ), own.en_US['exercises.plan-f-rhythm'] ) && hasText( rowOf( planEnglish, 1 ), own.en_US['exercises.plan-rhythm-weekly'] ) && hasText( rowOf( planEnglish, 1 ), own.en_US['exercises.plan-mode-permanent'] ) && hasText( inMain( planEnglish, '#plan-stand-2' )[0], own.en_US['exercises.plan-stand-open'].replace( '%s', 'ben@example.org' ) ) );
	const wildest = '<img src=x onerror=1>[[/x]] [b]';
	const planWild = planned( { text : wildest, items : [ assignment( 1, '00007', { text : wildest } ), assignment( 2, '00001', { text : wildest } ) ], accounts : [ { id : 'm1', name : wildest, email : '', state : 'signed' } ] } );
	await settle();
	check( 'a title, a text and a name of an account with markup and brackets in them are text: nothing but what the script made is in the tab', all( planWild.main, 'img' ).length === 0 && hasText( rowOf( planWild, 1 ), '<b>[[x]]</b> [y]' ) && field( planWild, 'text', 1 ).value === wildest && inMain( planWild, '#plan-text' )[0].value === wildest && hasText( rowOf( planWild, 2 ), wildest ) );
	// Two windows that change different fields of one assignment: what the other window changed stays
	const fields_ = planned();
	await settle();
	type( field( fields_, 'text', 2 ), 'mein Text', false );
	fields_.plan.state.items[1].day = '2026-12-14';
	fields_.plan.state.items[1].rhythm = 'weekly';
	fields_.plan.state.items[1].times = 3;
	fields_.plan.state.changed = 'S9';
	click( fields_, inMain( fields_, '#plan-save' )[0] );
	await settle();
	check( 'after a 409 an assignment is the stored one with the fields that were typed: the fields the other window changed show its day, rhythm and times, the typed text stays', field( fields_, 'day', 2 ).value === '2026-12-14' && field( fields_, 'rhythm', 2 ).value === 'weekly' && field( fields_, 'times', 2 ).value === '3' && field( fields_, 'text', 2 ).value === 'mein Text' && field( fields_, 'rhythm', 2 ).disabled !== true );
	check( '...the box names the text only: a field that was not typed is not "your version"', inMain( fields_, '#plan-conflict .kv dt' ).length === 1 && hasText( inMain( fields_, '#plan-conflict .kv' )[0], texts['exercises.plan-f-text'] ) && hasText( inMain( fields_, '#plan-conflict .kv' )[0], 'mein Text' ) && hasText( inMain( fields_, '#plan-conflict' )[0], texts['exercises.plan-f-day'] ) === false );
	click( fields_, inMain( fields_, '#plan-conflict-mine' )[0] );
	click( fields_, inMain( fields_, '#plan-save' )[0] );
	await settle();
	check( 'keeping the input and saving writes the typed text and leaves the day, the rhythm and the times of the other window as they are', JSON.stringify( fields_.last( 'crm-exercises/item-save' ).data ) === JSON.stringify( { client : '1', was : 'S9' === fields_.last( 'crm-exercises/item-save' ).data.was ? 'S9' : fields_.last( 'crm-exercises/item-save' ).data.was, id : 2, exercise : '00002', text : 'mein Text', day : '2026-12-14', rhythm : 'weekly', times : 3, mode : 'check' } ) && fields_.plan.state.items[1].day === '2026-12-14' && fields_.plan.state.items[1].rhythm === 'weekly' && fields_.plan.state.items[1].text === 'mein Text' );
	const sameField = planned();
	await settle();
	type( field( sameField, 'text', 2 ), 'meiner', false );
	sameField.plan.state.items[1].text = 'ihrer';
	sameField.plan.state.changed = 'S9';
	click( sameField, inMain( sameField, '#plan-save' )[0] );
	await settle();
	check( 'a field both windows changed is listed with the stored text and the typed one', hasText( inMain( sameField, '#plan-conflict .kv' )[0], 'ihrer' ) && hasText( inMain( sameField, '#plan-conflict .kv' )[0], 'meiner' ) );

	const equal_ = planned();
	await settle();
	type( field( equal_, 'text', 2 ), 'gleich', false );
	equal_.plan.state.items[1].text = 'gleich';
	equal_.plan.state.changed = 'S9';
	click( equal_, inMain( equal_, '#plan-save' )[0] );
	await settle();
	check( 'a field the other window made the very text that was typed is no input of the person any more: the box has nothing to keep, and a Save sends nothing', inMain( equal_, '#plan-conflict-mine' ).length === 0 && inMain( equal_, '#plan-conflict .kv' ).length === 0 && ( function() { const n = equal_.all( 'crm-exercises/item-save' ).length; click( equal_, inMain( equal_, '#plan-save' )[0] ); return equal_.all( 'crm-exercises/item-save' ).length === n; } )() );

	// A Save of several assignments that is refused from the second step on
	const stop400 = planned( {}, { 'crm-exercises/item-save' : function( data ) { return data.id === 2 ? [ 400, { error : 'x', code : 'crm_exercises_text_long', params : [ 1000 ], field : 'text' } ] : stop400.plan.answers['crm-exercises/item-save']( data ) } } );
	await settle();
	type( inMain( stop400, '#plan-text' )[0], 'Seitentext neu', false );
	type( field( stop400, 'text', 1 ), 'eins', false );
	type( field( stop400, 'text', 2 ), 'zwei', false );
	type( field( stop400, 'text', 3 ), 'drei', false );
	click( stop400, inMain( stop400, '#plan-save' )[0] );
	await settle();
	check( 'a Save that is refused at the third step has written the page and the first assignment and sent nothing after the one that was refused', stop400.plan.state.saved.join() === 'plan,1' && stop400.all( 'crm-exercises/item-save' ).map( function( call ) { return call.data.id } ).join() === '1,2' );
	check( '...it says which assignment was not saved - its place and its title - that what was saved before is saved, and that the rest is not', textOf( inMain( stop400, '#plan-problem' )[0] ) === texts['error.crm_exercises_text_long'].replace( '%s', '1000' )+ ' '+ [ texts['exercises.plan-stopped'].replace( '%s', '2' ).replace( '%s', 'Atmung' ), texts['exercises.plan-stopped-saved'], texts['exercises.plan-stopped-rest'] ].join( ' ' ) );
	check( '...what was saved shows as saved and what was not is still typed in the fields', field( stop400, 'text', 1 ).value === 'eins' && field( stop400, 'text', 2 ).value === 'zwei' && field( stop400, 'text', 3 ).value === 'drei' && inMain( stop400, '#plan-text' )[0].value === 'Seitentext neu' );
	click( stop400, inMain( stop400, '#plan-save' )[0] );
	await settle();
	check( 'the next Save does not send again what was saved: the page and the first assignment are not in it, and the state it carries is the one the last write gave', stop400.all( 'crm-exercises/plan-save' ).length === 1 && stop400.all( 'crm-exercises/item-save' ).map( function( call ) { return call.data.id } ).join() === '1,2,2' && stop400.all( 'crm-exercises/item-save' )[2].data.was === 'S2' );
	let tripped = false;
	const stop409 = planned( {}, { 'crm-exercises/item-save' : function( data ) { if( data.id === 2 && tripped === false ) { tripped = true; stop409.plan.state.changed = 'S9'; } return stop409.plan.answers['crm-exercises/item-save']( data ) } } );
	await settle();
	type( field( stop409, 'text', 1 ), 'eins', false );
	type( field( stop409, 'text', 2 ), 'zwei', false );
	type( field( stop409, 'text', 3 ), 'drei', false );
	click( stop409, inMain( stop409, '#plan-save' )[0] );
	await settle();
	check( 'a 409 at the second step stops there: the first is written, the third is not sent, the box says which assignment it was and that the rest is not saved, and the typed fields are kept', stop409.plan.state.saved.join() === '1' && stop409.all( 'crm-exercises/item-save' ).length === 2 && hasText( inMain( stop409, '#plan-conflict-stopped' )[0], texts['exercises.plan-stopped'].replace( '%s', '2' ).replace( '%s', 'Atmung' ) ) && hasText( inMain( stop409, '#plan-conflict-stopped' )[0], texts['exercises.plan-stopped-saved'] ) && hasText( inMain( stop409, '#plan-conflict-stopped' )[0], texts['exercises.plan-stopped-rest'] ) && field( stop409, 'text', 2 ).value === 'zwei' && field( stop409, 'text', 3 ).value === 'drei' && field( stop409, 'text', 1 ).value === 'eins' );

	// The focus stays where the person was
	const focus_ = planned();
	await settle();
	type( field( focus_, 'text', 2 ), 'Strg+S im Feld', false );
	field( focus_, 'text', 2 ).focus();
	press( focus_, 's', field( focus_, 'text', 2 ), { ctrlKey : true } );
	await settle();
	check( 'after Ctrl+S in a field the plan is drawn anew and the focus is in the same field, not on the page', focus_.plan.state.items[1].text === 'Strg+S im Feld' && field( focus_, 'text', 2 ).focused === true );
	click( focus_, inMain( focus_, '#plan-save' )[0] );
	type( field( focus_, 'text', 1 ), 'noch mal', false );
	inMain( focus_, '#plan-save' )[0].focus();
	click( focus_, inMain( focus_, '#plan-save' )[0] );
	await settle();
	check( 'after the button the focus is on the button', inMain( focus_, '#plan-save' )[0].focused === true );

	// === I. the tab Standard plans of the page
	check( 'the style sheet lays the list of the standard plans out as cards on the phone, and the script builds no markup from data', /data-cards="exercise-templates"/.test( sheet ) && /innerHTML|insertAdjacentHTML|outerHTML|document\.write|\beval\(|new Function/.test( script ) === false );

	const ts = templates();
	const tlist = world( { hash : '#exercises-templates', answers : library( ts.answers ).answers, packages : packages_() } );
	await settle();
	check( 'the second tab is the address #exercises-templates: it asks for the standard plans once, and neither the library nor the exercises', tlist.all( 'crm-exercises/templates' ).length === 1 && tlist.last( 'crm-exercises/templates' ).data.template === undefined && tlist.all( 'crm-exercises/library' ).length === 0 && tlist.all( 'elements/get' ).length === 0 );
	check( 'the strip has the two tabs - Exercises and Standard plans - and the second is the one that is open', inMain( tlist, '#exercises-tabs a' ).map( function( one ) { return one.getAttribute( 'href' )+ ':'+ one.getAttribute( 'aria-selected' )+ ':'+ textOf( one ) } ).join() === '#exercises:false:'+ texts['exercises.tab-exercises']+ ',#exercises-templates:true:'+ texts['exercises.tab-templates'] );
	check( 'the list has a row for each standard plan with its title as text - markup and brackets as typed - and the number of its lines, a count in the head and the button for a new one', rowsOfTemplates( tlist ).map( function( row ) { return row.dataset.id } ).join() === '1,2,3' && textOf( rowsOfTemplates( tlist )[0] ).indexOf( 'Aufbau [[x]] <b>fett</b>' ) !== -1 && all( tlist.main, 'b' ).length === 0 && textOf( all( rowsOfTemplates( tlist )[0], 'td.num' )[0] ) === '3' && hasText( inMain( tlist, '.sub' )[0], texts['exercises.templates-count-many'].replace( '%s', '3' ) ) && textOf( inMain( tlist, '#templates-new' )[0] ) === texts['exercises.templates-new'] && all( rowsOfTemplates( tlist )[0], 'a' )[0].getAttribute( 'href' ) === '#exercises-template-1' );
	click( tlist, rowsOfTemplates( tlist )[1] );
	check( 'a click on a row opens the plan', tlist.location.hash === '#exercises-template-2' );
	const none = world( { hash : '#exercises-templates', answers : library( templates( { list : [] } ).answers ).answers, packages : packages_() } );
	await settle();
	check( 'with no standard plan the list says so and what to do', textOf( inMain( none, '#templates-empty' )[0] ) === texts['exercises.templates-empty'] && hasText( inMain( none, '.sub' )[0], texts['exercises.templates-count-many'].replace( '%s', '0' ) ) );
	const typeless = world( { hash : '#exercises-templates', answers : library( { 'crm-exercises/templates' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } ).answers, packages : packages_() } );
	await settle();
	check( 'standard plans that cannot be read are a sentence with a button to retry and the strip of the tabs - not an empty list', inMain( typeless, '#exercises-state' ).length === 1 && inMain( typeless, '#templates' ).length === 0 && inMain( typeless, '#exercises-retry' ).length === 1 && inMain( typeless, '#exercises-tabs a' )[1].getAttribute( 'aria-selected' ) === 'true' );
	const oddName = world( { hash : '#exercise-templates', answers : library( ts.answers ).answers, packages : packages_() } );
	await settle();
	check( 'an exercise that is named "templates" is an exercise: its address is not the one of the tab', oddName.all( 'elements/get' ).length === 1 && oddName.last( 'elements/get' ).data.uri === 'templates' && oddName.all( 'crm-exercises/templates' ).length === 0 );
	check( 'the addresses of the page are the same two words as before', crm.pages.list().some( function( page ) { return page.key === 'exercises' && page.hash.join() === 'exercises,exercise' } ) );

	// A new standard plan
	const newer = world( { hash : '#exercises-templates', answers : library( ts.answers ).answers, packages : packages_() } );
	await settle();
	click( newer, inMain( newer, '#templates-new' )[0] );
	await settle();
	check( 'the button opens a dialog with the title', newer.dialogs.length === 1 && hasText( newer.dialogs[0], texts['exercises.template-create'] ) && all( newer.dialogs[0], '#dlg-title' ).length === 1 );
	click( newer, yes( newer.dialogs[0] ) );
	await settle();
	check( 'a title that is empty is a sentence in the dialog, which stays open, and nothing is sent', newer.all( 'crm-exercises/template-save' ).length === 0 && newer.dialogs[0].open === true && textOf( all( newer.dialogs[0], '#dlg-problem' )[0] ) === texts['exercises.template-err-title'] );
	type( all( newer.dialogs[0], '#dlg-title' )[0], 'Neu <b>[[x]]</b>', false );
	click( newer, yes( newer.dialogs[0] ) );
	await settle();
	check( 'the title is sent as it was typed, with no plan named (it is made), and the plan that was made opens', JSON.stringify( newer.last( 'crm-exercises/template-save' ).data ) === JSON.stringify( { title : 'Neu <b>[[x]]</b>' } ) && newer.location.hash === '#exercises-template-4' && ts.state.list.length === 4 );
	await settle();
	check( '...and it is there with its title as the heading and no lines, with the sentence that says what to do', inMain( newer, 'h1' )[0].textContent === 'Neu <b>[[x]]</b>' && textOf( inMain( newer, '#template-empty' )[0] ) === texts['exercises.template-empty'] && all( newer.main, 'b' ).length === 0 );
	const refusedMake = world( { hash : '#exercises-templates', answers : library( Object.assign( templates().answers, { 'crm-exercises/template-save' : function() { return [ 400, { error : 'x', code : 'crm_exercises_title_long', params : [ 200 ], field : 'title' } ] } } ) ).answers, packages : packages_() } );
	await settle();
	click( refusedMake, inMain( refusedMake, '#templates-new' )[0] );
	await settle();
	type( all( refusedMake.dialogs[0], '#dlg-title' )[0], 'x', false );
	click( refusedMake, yes( refusedMake.dialogs[0] ) );
	await settle();
	check( 'a refusal of the server is a sentence in the dialog, which stays open with the title, and the address stays', refusedMake.dialogs[0].open === true && textOf( all( refusedMake.dialogs[0], '#dlg-problem' )[0] ) !== '' && all( refusedMake.dialogs[0], '#dlg-title' )[0].value === 'x' && refusedMake.location.hash === '#exercises-templates' );

	// One standard plan
	const edit_ = world( { hash : '#exercises-template-1', answers : library( templates().answers ).answers, packages : packages_() } );
	await settle();
	check( 'a standard plan is read by its number: the plan with its lines, once, and the exercises for the titles come with it', edit_.all( 'crm-exercises/templates' ).length === 1 && edit_.last( 'crm-exercises/templates' ).data.template === '1' );
	check( 'it has the crumb back to the tab, the title as the heading, the title field and the lines in their order, each with the title of its exercise - the one that is gone is said so', inMain( edit_, '.crumb a' )[0].getAttribute( 'href' ) === '#exercises-templates' && inMain( edit_, 'h1' )[0].textContent === 'Aufbau [[x]] <b>fett</b>' && inMain( edit_, '#template-title' )[0].value === 'Aufbau [[x]] <b>fett</b>' && inMain( edit_, '.plan-item' ).map( function( row ) { return row.dataset.exercise } ).join() === '00001,00002,00009' && hasText( trow( edit_, 3 ), texts['exercises.missing-title'].replace( '%s', '00009' ) ) && all( edit_.main, 'b' ).length === 0 );
	check( 'a line has the distance in days, the rhythm, the times and the mode as the server holds them: a line without distance has an empty field with its sentence, and its rhythm and times are off', tfield( edit_, 'offset', 1 ).value === '0' && tfield( edit_, 'offset', 2 ).value === '3' && tfield( edit_, 'offset', 3 ).value === '' && tfield( edit_, 'offset', 3 ).placeholder === texts['exercises.template-offset-none'] && tfield( edit_, 'rhythm', 1 ).value === 'daily' && tfield( edit_, 'times', 1 ).value === '7' && tfield( edit_, 'rhythm', 3 ).disabled === true && tfield( edit_, 'times', 3 ).disabled === true && tfield( edit_, 'rhythm', 1 ).disabled !== true && tfield( edit_, 'text', 1 ).value === 'Langsam' );
	check( 'the help sentence says that the distance counts from the start day and that day 0 is the start day', hasText( inMain( edit_, '#template-items' )[0], texts['exercises.template-items-hint'] ) && /Tag 0/.test( texts['exercises.template-items-hint'] ) );
	check( 'it has the buttons of the lines - up, down, remove - with the name of the exercise in their label, the first has no up and the last no down, and the plan has the button that adds and the one that deletes', tbutton( edit_, 1, 'up' ).disabled === true && tbutton( edit_, 3, 'down' ).disabled === true && tbutton( edit_, 2, 'remove' ).getAttribute( 'aria-label' ).indexOf( 'Atmung' ) !== -1 && textOf( inMain( edit_, '#template-add' )[0] ) === texts['exercises.plan-add'] && inMain( edit_, '#template-delete' ).length === 1 );
	type( tfield( edit_, 'offset', 3 ), '5', false );
	check( 'a distance typed in a line without one makes its rhythm and times work', tfield( edit_, 'rhythm', 3 ).disabled !== true && tfield( edit_, 'times', 3 ).disabled !== true );
	type( tfield( edit_, 'offset', 3 ), '', false );
	check( '...and taking it away makes them off again', tfield( edit_, 'rhythm', 3 ).disabled === true );
	const gone_ = world( { hash : '#exercises-template-99', answers : library( templates().answers ).answers, packages : packages_() } );
	await settle();
	check( 'a standard plan that is gone is said so, with the way back', textOf( inMain( gone_, '#template-gone' )[0] ) === texts['exercises.template-gone'] && all( gone_.main, 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#exercises-templates' } ) );
	const noType = world( { hash : '#exercises-template-1', answers : library( templates( { type : false } ).answers ).answers, packages : packages_() } );
	await settle();
	check( 'exercises that cannot be read are a sentence of their own, not a plan that is empty', textOf( inMain( noType, '#template-type' )[0] ) === texts['exercises.template-type'] && inMain( noType, '.plan-item' ).length === 0 );

	// The save: the title first, then each line that was changed, each with the state the answer before gave
	const sv = templates();
	const save_ = world( { hash : '#exercises-template-1', answers : library( sv.answers ).answers, packages : packages_() } );
	await settle();
	type( inMain( save_, '#template-title' )[0], 'Neuer Titel', false );
	type( tfield( save_, 'text', 1 ), 'Schneller', false );
	type( tfield( save_, 'offset', 2 ), '10', false );
	type( tfield( save_, 'offset', 1 ), '', false );
	click( save_, inMain( save_, '#template-save' )[0] );
	await settle();
	check( 'the Save writes the title, then each line that was changed in the order of the plan - not the line that was not touched', save_.sent().filter( function( name ) { return name.indexOf( 'crm-exercises/template-' ) === 0 } ).join() === 'crm-exercises/template-save,crm-exercises/template-item-save,crm-exercises/template-item-save' && sv.state.saved.join() === 'title,1,2' );
	check( '...each with the plan and the state the answer of the one before it gave: the first with the state it read', save_.all( 'crm-exercises/template-save' )[0].data.template === '1' && save_.all( 'crm-exercises/template-save' )[0].data.was === 'T0' && save_.all( 'crm-exercises/template-item-save' )[0].data.was === 'T1x' && save_.all( 'crm-exercises/template-item-save' )[1].data.was === 'T2x' );
	check( '...a line is sent whole as the server takes it: the exercise as text, the distance a number or null where it is empty - and then no rhythm and no times', JSON.stringify( save_.all( 'crm-exercises/template-item-save' )[0].data ) === JSON.stringify( { template : '1', was : 'T1x', id : 1, exercise : '00001', text : 'Schneller', day_offset : null, rhythm : 'once', times : 0, mode : 'check' } ) && save_.all( 'crm-exercises/template-item-save' )[1].data.day_offset === 10 && save_.all( 'crm-exercises/template-item-save' )[1].data.exercise === '00002' );
	check( '...the page says it is saved, the heading is the new title, the fields are the stored values, and a second Save has nothing to send', hasText( save_.toast, texts['exercises.template-saved'] ) && inMain( save_, 'h1' )[0].textContent === 'Neuer Titel' && tfield( save_, 'offset', 2 ).value === '10' && tfield( save_, 'rhythm', 1 ).disabled === true );
	click( save_, inMain( save_, '#template-save' )[0] );
	await settle();
	check( '...and says that there is nothing to save', save_.all( 'crm-exercises/template-save' ).length === 1 && save_.all( 'crm-exercises/template-item-save' ).length === 2 && hasText( save_.toast, texts['exercises.no-changes'] ) );

	const bad = world( { hash : '#exercises-template-1', answers : library( templates().answers ).answers, packages : packages_() } );
	await settle();
	type( tfield( bad, 'offset', 1 ), '3651', false );
	click( bad, inMain( bad, '#template-save' )[0] );
	await settle();
	check( 'a distance above 3650 is a sentence at the field, which has the focus, and nothing is sent', bad.sent().filter( function( name ) { return name.indexOf( 'template-' ) !== -1 } ).length === 0 && textOf( inMain( bad, '#template-problem' )[0] ) === texts['exercises.template-problem-offset'].replace( '%s', '3650' ) && tfield( bad, 'offset', 1 ).focused === true );
	type( tfield( bad, 'offset', 1 ), '1x', false );
	click( bad, inMain( bad, '#template-save' )[0] );
	await settle();
	check( '...so is a distance that is no whole number, and a number of times that is none', bad.all( 'crm-exercises/template-item-save' ).length === 0 && textOf( inMain( bad, '#template-problem' )[0] ) !== '' );
	type( tfield( bad, 'offset', 1 ), '2', false );
	type( tfield( bad, 'times', 1 ), 'zz', false );
	click( bad, inMain( bad, '#template-save' )[0] );
	await settle();
	check( '...a number of times that is none is refused as in the plan of a client', bad.all( 'crm-exercises/template-item-save' ).length === 0 && textOf( inMain( bad, '#template-problem' )[0] ) === texts['exercises.plan-problem-times'] );
	const blank = world( { hash : '#exercises-template-1', answers : library( templates().answers ).answers, packages : packages_() } );
	await settle();
	type( inMain( blank, '#template-title' )[0], '  ', false );
	click( blank, inMain( blank, '#template-save' )[0] );
	await settle();
	check( 'a title that is empty is a sentence and nothing is sent', blank.all( 'crm-exercises/template-save' ).length === 0 && textOf( inMain( blank, '#template-problem' )[0] ) === texts['exercises.template-err-title'] );

	// A refusal in the middle stops the run
	const mid = templates();
	const midSave = mid.answers['crm-exercises/template-item-save'];
	mid.answers['crm-exercises/template-item-save'] = function( data ) { return data.id === 2 ? [ 400, { error : 'x', code : 'crm_exercises_text_long', params : [ 1000 ], field : 'text' } ] : midSave( data ) };
	const stopping = world( { hash : '#exercises-template-1', answers : library( mid.answers ).answers, packages : packages_() } );
	await settle();
	type( inMain( stopping, '#template-title' )[0], 'T2', false );
	type( tfield( stopping, 'text', 1 ), 'eins', false );
	type( tfield( stopping, 'text', 2 ), 'zwei', false );
	type( tfield( stopping, 'text', 3 ), 'drei', false );
	click( stopping, inMain( stopping, '#template-save' )[0] );
	await settle();
	check( 'a refusal at the third step stops there: the title and the first line are written, the last is not sent, and the sentence says which line it was, that the first is saved and that the rest is not', mid.state.saved.join() === 'title,1' && stopping.all( 'crm-exercises/template-item-save' ).length === 2 && textOf( inMain( stopping, '#template-problem' )[0] ) === [ texts['error.crm_exercises_text_long'].replace( '%s', '1000' ), texts['exercises.template-stopped'].replace( '%s', '2' ).replace( '%s', 'Atmung' ), texts['exercises.plan-stopped-saved'], texts['exercises.plan-stopped-rest'] ].join( ' ' ) );
	check( '...what was saved shows as saved, and what was not is still typed in the fields', tfield( stopping, 'text', 1 ).value === 'eins' && tfield( stopping, 'text', 2 ).value === 'zwei' && tfield( stopping, 'text', 3 ).value === 'drei' && inMain( stopping, 'h1' )[0].textContent === 'T2' );
	click( stopping, inMain( stopping, '#template-save' )[0] );
	await settle();
	check( 'the next Save does not send again what was saved, and carries the state the last write gave', mid.state.saved.filter( function( one ) { return one === 'title' } ).length === 1 && stopping.all( 'crm-exercises/template-item-save' ).map( function( call ) { return call.data.id } ).join() === '1,2,2' && stopping.all( 'crm-exercises/template-item-save' )[2].data.was === 'T2x' );

	// Two windows
	const twoT = templates();
	const win2 = world( { hash : '#exercises-template-1', answers : library( twoT.answers ).answers, packages : packages_() } );
	await settle();
	type( inMain( win2, '#template-title' )[0], 'Mein Titel', false );
	type( tfield( win2, 'text', 1 ), 'mein Text', false );
	twoT.find( 1 ).title = 'Fremder Titel';
	twoT.find( 1 ).changed = 'T9';
	click( win2, inMain( win2, '#template-save' )[0] );
	await settle();
	check( 'a plan that another window changed is not overwritten: the 409 is a box that says so, the stored title is on the page and the typed input is still in the fields', win2.sent().filter( function( name ) { return name === 'crm-exercises/template-item-save' } ).length === 0 && twoT.find( 1 ).title === 'Fremder Titel' && textOf( inMain( win2, '#template-conflict-text' )[0] ) === texts['exercises.template-conflict-kept'] && inMain( win2, '#template-title' )[0].value === 'Mein Titel' && tfield( win2, 'text', 1 ).value === 'mein Text' && inMain( win2, 'h1' )[0].textContent === 'Fremder Titel' );
	check( '...it lists what the stored plan says and what was typed, and the focus is on its head', hasText( inMain( win2, '#template-conflict' )[0], 'Fremder Titel' ) && hasText( inMain( win2, '#template-conflict' )[0], 'Mein Titel' ) && inMain( win2, '#template-conflict-title' )[0].focused === true );
	click( win2, inMain( win2, '#template-conflict-mine' )[0] );
	click( win2, inMain( win2, '#template-save' )[0] );
	await settle();
	check( 'keeping what was typed and saving again writes it with the state of the stored plan', twoT.find( 1 ).title === 'Mein Titel' && twoT.find( 1 ).items[0].text === 'mein Text' && win2.last( 'crm-exercises/template-save' ).data.was === 'T9' && inMain( win2, '#template-conflict-title' ).length === 0 );
	const win3 = world( { hash : '#exercises-template-1', answers : library( twoT.answers ).answers, packages : packages_() } );
	await settle();
	type( inMain( win3, '#template-title' )[0], 'Verworfen', false );
	twoT.find( 1 ).changed = 'T10';
	click( win3, inMain( win3, '#template-save' )[0] );
	await settle();
	click( win3, inMain( win3, '#template-conflict-take' )[0] );
	check( 'taking the stored plan drops what was typed - only by that button - and the fields are the stored values', inMain( win3, '#template-title' )[0].value === 'Mein Titel' && inMain( win3, '#template-conflict-title' ).length === 0 );
	const goneLine = templates();
	const win4 = world( { hash : '#exercises-template-1', answers : library( goneLine.answers ).answers, packages : packages_() } );
	await settle();
	type( tfield( win4, 'text', 2 ), 'bleibt', false );
	type( tfield( win4, 'text', 1 ), 'weg', false );
	goneLine.find( 1 ).items = goneLine.find( 1 ).items.filter( function( item ) { return item.id !== 1 } );
	goneLine.find( 1 ).changed = 'T8';
	click( win4, inMain( win4, '#template-save' )[0] );
	await settle();
	click( win4, inMain( win4, '#template-conflict-mine' )[0] );
	check( 'a line that another window took out is gone from the page, and what was typed in the others is kept', trow( win4, 1 ) === undefined && tfield( win4, 'text', 2 ).value === 'bleibt' );
	const goneItem_t = templates();
	const win4b = world( { hash : '#exercises-template-1', answers : library( goneItem_t.answers ).answers, packages : packages_() } );
	await settle();
	type( tfield( win4b, 'text', 2 ), 'bleibt auch', false );
	type( tfield( win4b, 'text', 1 ), 'weg', false );
	goneItem_t.find( 1 ).items = goneItem_t.find( 1 ).items.filter( function( item ) { return item.id !== 1 } );
	const readsBefore = win4b.all( 'crm-exercises/templates' ).length;
	click( win4b, inMain( win4b, '#template-save' )[0] );
	await settle();
	check( 'a line that is gone (404 of the line, the plan unchanged) is read again: the plan is asked for once more, the line is gone from the page and what was typed in the others is kept', win4b.all( 'crm-exercises/templates' ).length === readsBefore + 1 && trow( win4b, 1 ) === undefined && tfield( win4b, 'text', 2 ).value === 'bleibt auch' );
	const gone404 = templates();
	const win5 = world( { hash : '#exercises-template-1', answers : library( gone404.answers ).answers, packages : packages_() } );
	await settle();
	type( inMain( win5, '#template-title' )[0], 'x', false );
	gone404.state.list = [];
	click( win5, inMain( win5, '#template-save' )[0] );
	await settle();
	check( 'a plan that another window deleted is said so with the way back', textOf( inMain( win5, '#template-gone' )[0] ) === texts['exercises.template-gone'] );

	// Adding, moving, taking out
	const add_ = templates();
	const adding_ = world( { hash : '#exercises-template-2', answers : library( add_.answers ).answers, packages : packages_() } );
	await settle();
	click( adding_, inMain( adding_, '#template-add' )[0] );
	await settle();
	const boxesT = function() { return all( adding_.dialogs[0], 'input' ).filter( function( one ) { return one.type === 'checkbox' } ) };
	check( 'the button that adds is the picker of the plan of a client: the exercises that are not hidden, by name, as text - 2 and 00002 are two boxesT', adding_.last( 'elements/list' ).data.type === 'crm-exercises' && boxesT().map( function( one ) { return one.value } ).join() === '00002,00001,2' );
	boxesT().forEach( function( box ) { if( box.value !== '00001' ) { box.checked = true; fire( box, 'change', { target : box } ); } } );
	click( adding_, yes( adding_.dialogs[0] ) );
	await settle();
	check( 'the exercises that were chosen are sent as text, with the plan and its state, and stand at the end of the plan with their defaults', JSON.stringify( adding_.last( 'crm-exercises/template-item-add' ).data ) === JSON.stringify( { template : '2', was : 'L0', exercises : [ '00002', '2' ] } ) && inMain( adding_, '.plan-item' ).map( function( row ) { return row.dataset.exercise } ).join() === '00002,2' && tfield( adding_, 'offset', inMain( adding_, '.plan-item' )[0].dataset.id ).value === '' && adding_.dialogs[0].open !== true && hasText( adding_.toast, texts['exercises.template-added-many'].replace( '%s', '2' ) ) );
	const firstId = inMain( adding_, '.plan-item' )[0].dataset.id;
	const lastId = inMain( adding_, '.plan-item' )[1].dataset.id;
	click( adding_, tbutton( adding_, lastId, 'up' ) );
	await settle();
	check( 'up posts the whole order of the lines with the plan and its state, and the line moves', JSON.stringify( adding_.last( 'crm-exercises/template-item-move' ).data.ids ) === JSON.stringify( [ Number( lastId ), Number( firstId ) ] ) && adding_.last( 'crm-exercises/template-item-move' ).data.template === '2' && inMain( adding_, '.plan-item' )[0].dataset.id === lastId && hasText( adding_.toast, texts['exercises.moved'] ) );
	click( adding_, tbutton( adding_, lastId, 'remove' ) );
	await settle();
	check( 'taking a line out is sent at once with its id, with no question, and the line is gone', adding_.dialogs.length === 1 && adding_.last( 'crm-exercises/template-item-remove' ).data.id === Number( lastId ) && inMain( adding_, '.plan-item' ).length === 1 && hasText( adding_.toast, texts['exercises.template-removed'] ) );
	const noElementsT = world( { hash : '#exercises-template-1', answers : library( templates().answers ).answers, packages : packages_( { elements : false } ) } );
	await settle();
	check( 'an account without the permission of the Elements panel has the plan and no button that adds, and is told what is missing', inMain( noElementsT, '.plan-item' ).length === 3 && inMain( noElementsT, '#template-add' ).length === 0 && textOf( inMain( noElementsT, '#template-denied' )[0] ) === texts['exercises.denied-elements'] );

	// Deleting
	const del_ = templates();
	const deleting = world( { hash : '#exercises-template-2', answers : library( del_.answers ).answers, packages : packages_() } );
	await settle();
	click( deleting, inMain( deleting, '#template-delete' )[0] );
	await settle();
	check( 'the delete asks first, with the title of the plan, and a no sends nothing', deleting.dialogs.length === 1 && hasText( deleting.dialogs[0], texts['exercises.template-delete-text'].replace( '%s', 'Leer' ) ) );
	click( deleting, no( deleting.dialogs[0] ) );
	await settle();
	check( '...nothing was sent and the plan is still there', deleting.all( 'crm-exercises/template-delete' ).length === 0 && del_.state.list.length === 3 );
	click( deleting, inMain( deleting, '#template-delete' )[0] );
	await settle();
	click( deleting, yes( deleting.dialogs[1] ) );
	await settle();
	check( 'a yes deletes the plan with the state it was read in, says so and goes to the list - which has one plan fewer', JSON.stringify( deleting.last( 'crm-exercises/template-delete' ).data ) === JSON.stringify( { template : '2', was : 'L0' } ) && deleting.location.hash === '#exercises-templates' && hasText( deleting.toast, texts['exercises.template-deleted'] ) && rowsOfTemplates( deleting ).map( function( row ) { return row.dataset.id } ).join() === '1,3' );
	const delClash = templates();
	const deleting2 = world( { hash : '#exercises-template-2', answers : library( delClash.answers ).answers, packages : packages_() } );
	await settle();
	delClash.find( 2 ).changed = 'L7';
	click( deleting2, inMain( deleting2, '#template-delete' )[0] );
	await settle();
	click( deleting2, yes( deleting2.dialogs[0] ) );
	await settle();
	check( 'a plan that another window changed is not deleted: the box of the conflict is there and the plan stays', delClash.state.list.length === 3 && delClash.state.deleted.length === 0 && inMain( deleting2, '#template-conflict-title' ).length === 1 && deleting2.location.hash === '#exercises-template-2' );

	// Input that was not saved is not dropped without a question
	const leaving_ = world( { hash : '#exercises-template-1', answers : library( templates().answers ).answers, packages : packages_() } );
	await settle();
	type( tfield( leaving_, 'text', 1 ), 'nicht gespeichert', false );
	leaving_.location.hash = '#exercises-templates';
	await settle();
	check( 'a plan with input that was not saved is not left without a question: the address is put back, the question is asked, and a no keeps what was typed', leaving_.dialogs.length === 1 && hasText( leaving_.dialogs[0], texts['leave.title'] ) && leaving_.location.hash === '#exercises-template-1' && tfield( leaving_, 'text', 1 ).value === 'nicht gespeichert' );
	click( leaving_, no( leaving_.dialogs[0] ) );
	await settle();
	leaving_.location.hash = '#exercises-templates';
	await settle();
	click( leaving_, yes( leaving_.dialogs[1] ) );
	await settle();
	check( '...and a yes goes on to the list', leaving_.location.hash === '#exercises-templates' && inMain( leaving_, '#templates' ).length === 1 );
	const clean = world( { hash : '#exercises-template-1', answers : library( templates().answers ).answers, packages : packages_() } );
	await settle();
	clean.location.hash = '#exercises-templates';
	await settle();
	check( 'a plan with nothing unsaved is left with no question', clean.dialogs.length === 0 && inMain( clean, '#templates' ).length === 1 );
	const back = world( { hash : '#exercises-templates', answers : library( templates().answers ).answers, packages : packages_() } );
	await settle();
	back.location.hash = '#exercises-template-3';
	await settle();
	back.location.hash = '#exercises-templates';
	await settle();
	back.location.hash = '#exercises';
	await settle();
	check( 'the tabs and the plan are addresses: going on and back leaves the screen the address names', inMain( back, '#exercises' ).length === 1 && inMain( back, '#exercises-tabs a' )[0].getAttribute( 'aria-selected' ) === 'true' );

	// What the exercise says it is assigned to, and the logbook
	const assigned = world( { hash : '#exercise-00001', answers : library().answers, packages : packages_() } );
	await settle();
	const planLinks = all( inMain( assigned, '#exercise-assigned' )[0], 'a' );
	check( 'the card of an exercise names the standard plans it is in and links each to its plan', planLinks.length === 1 && planLinks[0].getAttribute( 'href' ) === '#exercises-template-1' && textOf( planLinks[0] ) === 'Aufbau [[x]] <b>fett</b>' && hasText( inMain( assigned, '#exercise-assigned-templates' )[0], texts['exercises.assigned-templates'] ) );
	const logApplied = function( data ) { return [ 200, { entries : [ entry( 7, 'plan-applied', data ) ], more : false } ] };
	const appliedPage = world( { hash : '#client-1-logbook', answers : library( { 'crm-logbook/list' : function() { return logApplied( { title : W, rows : 3 } ) } } ).answers, packages : packages_() } );
	await settle();
	check( 'the logbook says that a standard plan was added, with its title as text and the number of lines', hasText( inMain( appliedPage, '.logbook-row' )[0], own.de_DE['exercises.log-applied-many'].replace( '%s', W ).replace( '%s', '3' ) ) );
	const appliedOne = world( { hash : '#client-1-logbook', answers : library( { 'crm-logbook/list' : function() { return logApplied( { title : 'Eins', rows : 1 } ) } } ).answers, packages : packages_() } );
	const appliedEn = world( { hash : '#client-1-logbook', locale : 'en_US', answers : library( { 'crm-logbook/list' : function() { return logApplied( { title : 'Eins', rows : 4 } ) } } ).answers, packages : packages_() } );
	const appliedNone = world( { hash : '#client-1-logbook', answers : library( { 'crm-logbook/list' : function() { return logApplied( {} ) } } ).answers, packages : packages_() } );
	await settle();
	check( '...in the singular for one, in English, and with a plain sentence where the entry has no title', hasText( inMain( appliedOne, '.logbook-row' )[0], own.de_DE['exercises.log-applied-one'].replace( '%s', 'Eins' ) ) && hasText( inMain( appliedEn, '.logbook-row' )[0], own.en_US['exercises.log-applied-many'].replace( '%s', 'Eins' ).replace( '%s', '4' ) ) && hasText( inMain( appliedNone, '.logbook-row' )[0], own.de_DE['exercises.log-applied-plain'] ) );
	check( 'the logbook knows the five kinds under the key of the package and no other', crm.logbook.kinds().filter( function( one ) { return one.source === 'crm-exercises' } ).map( function( one ) { return one.kind } ).join() === 'exercise-assigned,exercise-removed,exercise-done,exercise-undone,plan-applied' );
	check( 'the words of the tab are in both languages under the same keys', Object.keys( own.de_DE ).sort().join() === Object.keys( own.en_US ).sort().join() && [ 'exercises.apply', 'exercises.tab-templates', 'exercises.template-saved', 'exercises.apply-skipped-many', 'exercises.log-applied-many' ].every( function( key ) { return own.de_DE[key] !== undefined && own.en_US[key] !== undefined } ) );

	// === J. adding a standard plan to the plan of a client
	const ap = standard();
	await settle();
	check( 'the tab of a client has the button that adds a standard plan, beside the one that adds an exercise', textOf( inMain( ap, '#plan-apply' )[0] ) === texts['exercises.apply'] && inMain( ap, '#plan-add' ).length === 1 );
	click( ap, inMain( ap, '#plan-apply' )[0] );
	await settle();
	check( 'it asks for the standard plans and opens a dialog with a choice - title and number of lines of each, one line in the singular - and the start day, which is today as the server said', ap.all( 'crm-exercises/templates' ).length >= 1 && ap.dialogs.length === 1 && all( ap.dialogs[0], 'option' ).map( textOf ).join( '|' ) === [ texts['exercises.apply-option-many'].replace( '%s', 'Aufbau [[x]] <b>fett</b>' ).replace( '%s', '3' ), texts['exercises.apply-option-many'].replace( '%s', 'Leer' ).replace( '%s', '0' ), texts['exercises.apply-option-one'].replace( '%s', 'Ohne Abstand' ) ].join( '|' ) && all( ap.dialogs[0], '#apply-start' )[0].value === '2031-05-17' && all( ap.dialogs[0], 'b' ).length === 0 );
	check( 'the plan that is chosen is read whole: its lines say that a start day is needed, so the day is open and has its sentence', ap.last( 'crm-exercises/templates' ).data.template === '1' && all( ap.dialogs[0], '#apply-start' )[0].disabled !== true && textOf( all( ap.dialogs[0], '#apply-start-hint' )[0] ) === texts['exercises.apply-start-hint'] );
	const choice = all( ap.dialogs[0], '#apply-template' )[0];
	choice.value = '3';
	fire( choice, 'change', { target : choice } );
	await settle();
	check( 'a plan with no distance in any line needs no start day: the field is off and the dialog says why', all( ap.dialogs[0], '#apply-start' )[0].disabled === true && textOf( all( ap.dialogs[0], '#apply-start-hint' )[0] ) === texts['exercises.apply-start-none'] );
	click( ap, yes( ap.dialogs[0] ) );
	await settle();
	check( 'it is added with the plan, the state of the plan as the dialog read it, the state of the client plan, and no start', JSON.stringify( ap.last( 'crm-exercises/plan-apply' ).data ) === JSON.stringify( { client : '1', was : 'S0', template : '3', template_was : 'N0', start : '' } ) );
	check( '...the plan on the page is the one of the answer: the line stands at the end with no date, the dialog is closed and the page says one assignment was added', rowsOfPlan( ap ).map( function( row ) { return row.dataset.exercise } ).join() === '00001,00002,2,00009,00003,2' && ap.dialogs[0].open !== true && hasText( ap.toast, texts['exercises.apply-done-one'] ) && inMain( ap, '#plan-notice' ).length === 0 );
	check( '...and the next write of the plan carries the state of the answer', ap.plan.state.changed === 'S1' );
	click( ap, inMain( ap, '#plan-apply' )[0] );
	await settle();
	const startField = all( ap.dialogs[1], '#apply-start' )[0];
	startField.value = '';
	click( ap, yes( ap.dialogs[1] ) );
	await settle();
	check( 'a plan with a distance and no start day is a sentence in the dialog, which stays open, and nothing is sent', ap.all( 'crm-exercises/plan-apply' ).length === 1 && ap.dialogs[1].open === true && textOf( all( ap.dialogs[1], '#dlg-problem' )[0] ) === texts['exercises.apply-problem-start'] );
	startField.value = '2101-01-01';
	click( ap, yes( ap.dialogs[1] ) );
	await settle();
	check( '...so is a day out of range', ap.all( 'crm-exercises/plan-apply' ).length === 1 && textOf( all( ap.dialogs[1], '#dlg-problem' )[0] ) === texts['exercises.plan-problem-day'] );
	startField.value = '2031-06-01';
	click( ap, yes( ap.dialogs[1] ) );
	await settle();
	check( 'with the start day the lines get the day of the start plus their distance, the line of an exercise that is gone is left out, and the plan says it - the title of the exercise as the server named it', JSON.stringify( ap.last( 'crm-exercises/plan-apply' ).data ) === JSON.stringify( { client : '1', was : 'S1', template : '1', template_was : 'T0', start : '2031-06-01' } ) && field( ap, 'day', 7 ).value === '2031-06-01' && field( ap, 'day', 8 ).value === '2031-06-04' && field( ap, 'rhythm', 7 ).value === 'daily' && field( ap, 'times', 7 ).value === '7' && rowsOfPlan( ap ).length === 8 );
	check( '...that sentence is a note on the tab: the number of lines that were left out, and the short name of the exercise', textOf( inMain( ap, '#plan-notice' )[0] ) === texts['exercises.apply-skipped-one'].replace( '%s', '00009' ) && hasText( ap.toast, texts['exercises.apply-done-many'].replace( '%s', '2' ) ) );
	click( ap, rowButton( ap, 1, 'down' ) );
	await settle();
	check( 'the sentence of the lines that were left out stands only until the next write: after a move it is gone', ap.all( 'crm-exercises/item-move' ).length === 1 && inMain( ap, '#plan-notice' ).length === 0 );
	click( ap, rowButton( ap, 1, 'up' ) );
	await settle();
	type( field( ap, 'text', 1 ), 'noch nicht gespeichert', false );
	const askedBefore = ap.all( 'crm-exercises/templates' ).length;
	click( ap, inMain( ap, '#plan-apply' )[0] );
	await settle();
	check( 'a card with input that was not saved is asked first: the question comes before the choice of the plan, and nothing is dropped', ap.dialogs.length === 3 && hasText( ap.dialogs[2], texts['exercises.apply-unsaved-title'] ) && ap.all( 'crm-exercises/templates' ).length === askedBefore && field( ap, 'text', 1 ).value === 'noch nicht gespeichert' );
	click( ap, no( ap.dialogs[2] ) );
	await settle();
	check( '...a no sends nothing and keeps the input', ap.all( 'crm-exercises/item-save' ).length === 0 && ap.dialogs.length === 3 && field( ap, 'text', 1 ).value === 'noch nicht gespeichert' );
	click( ap, inMain( ap, '#plan-apply' )[0] );
	await settle();
	click( ap, yes( ap.dialogs[3] ) );
	await settle();
	check( '...a yes saves it first - the plan is written before the plan is chosen - and then opens the choice', ap.plan.state.items[0].text === 'noch nicht gespeichert' && ap.dialogs.length === 5 && hasText( ap.dialogs[4], texts['exercises.apply-template'] ) && ap.all( 'crm-exercises/templates' ).length >= 4 );
	click( ap, no( ap.dialogs[4] ) );
	await settle();
	const keepOpen = standard( {}, {}, { 'crm-exercises/item-save' : function() { return [ 400, { error : 'x', code : 'crm_exercises_text_long', params : [ 1000 ], field : 'text' } ] } } );
	await settle();
	type( field( keepOpen, 'text', 1 ), 'zu lang', false );
	click( keepOpen, inMain( keepOpen, '#plan-apply' )[0] );
	await settle();
	click( keepOpen, yes( keepOpen.dialogs[0] ) );
	await settle();
	check( 'where the save of the input is refused the choice of the plan is not opened: the input stays and the sentence of the refusal is on the tab', keepOpen.dialogs.length === 1 && field( keepOpen, 'text', 1 ).value === 'zu lang' && textOf( inMain( keepOpen, '#plan-problem' )[0] ) !== '' );

	// The plan of the client changed in another window, and the standard plan
	const stale = standard();
	await settle();
	click( stale, inMain( stale, '#plan-apply' )[0] );
	await settle();
	stale.plan.state.changed = 'S5';
	click( stale, yes( stale.dialogs[0] ) );
	await settle();
	check( 'a client plan that another window changed is not written to: the dialog is closed, the plan on the page is the stored one and the box of the conflict says so', stale.dialogs[0].open !== true && inMain( stale, '#plan-conflict-title' ).length === 1 && rowsOfPlan( stale ).length === 5 && stale.plan.state.items.length === 5 );
	const tstale = standard();
	await settle();
	click( tstale, inMain( tstale, '#plan-apply' )[0] );
	await settle();
	tstale.tpl.find( 1 ).changed = 'T7';
	tstale.tpl.find( 1 ).items.push( tline( 9, '00002', { day_offset : 9 } ) );
	all( tstale.dialogs[0], '#apply-start' )[0].value = '2031-06-01';
	click( tstale, yes( tstale.dialogs[0] ) );
	await settle();
	check( 'a standard plan that was changed since the dialog read it is not added: nothing is written, the dialog stays open and says so, and the plan keeps its lines', tstale.plan.state.items.length === 5 && tstale.dialogs[0].open === true && textOf( all( tstale.dialogs[0], '#dlg-problem' )[0] ) === texts['error.crm_exercises_template_changed'] && all( tstale.dialogs[0], 'option' )[0].textContent.indexOf( ' (4 ' ) !== -1 );
	click( tstale, yes( tstale.dialogs[0] ) );
	await settle();
	check( '...the next press adds the plan as it stands now, with the state the refusal gave', tstale.last( 'crm-exercises/plan-apply' ).data.template_was === 'T7' && tstale.plan.state.items.length === 8 && tstale.dialogs[0].open !== true );
	const empty_ = standard();
	await settle();
	click( empty_, inMain( empty_, '#plan-apply' )[0] );
	await settle();
	const emptyChoice = all( empty_.dialogs[0], '#apply-template' )[0];
	emptyChoice.value = '2';
	fire( emptyChoice, 'change', { target : emptyChoice } );
	await settle();
	click( empty_, yes( empty_.dialogs[0] ) );
	await settle();
	check( 'a standard plan with no line is refused by the server and the sentence stands in the dialog, which stays open', empty_.plan.state.items.length === 5 && empty_.dialogs[0].open === true && textOf( all( empty_.dialogs[0], '#dlg-problem' )[0] ) === texts['error.crm_exercises_template_empty'] );
	const allGone = standard( {}, { list : [ { id : 5, title : 'Nur weg', changed : 'W0', items : [ tline( 20, '00009', { text : 'a' } ), tline( 21, '00008', { text : 'b' } ) ] } ] } );
	await settle();
	click( allGone, inMain( allGone, '#plan-apply' )[0] );
	await settle();
	all( allGone.dialogs[0], '#apply-start' )[0].disabled === true || ( all( allGone.dialogs[0], '#apply-start' )[0].value = '2031-06-01' );
	click( allGone, yes( allGone.dialogs[0] ) );
	await settle();
	check( 'where every line is left out nothing is written, and the page says so - it does not say that something was added', allGone.plan.state.items.length === 5 && allGone.plan.state.changed === 'S0' && hasText( allGone.toast, texts['exercises.apply-nothing'] ) && hasText( inMain( allGone, '#plan-notice' )[0], texts['exercises.apply-skipped-many'].replace( '%s', '2' ).replace( '%s', '00009, 00008' ) ) );
	const noTemplates = standard( {}, { list : [] } );
	await settle();
	click( noTemplates, inMain( noTemplates, '#plan-apply' )[0] );
	await settle();
	check( 'with no standard plan the dialog says so and links to the tab where they are made', noTemplates.dialogs.length === 1 && hasText( noTemplates.dialogs[0], texts['exercises.apply-none'] ) && all( noTemplates.dialogs[0], 'a' ).some( function( one ) { return one.getAttribute( 'href' ) === '#exercises-templates' } ) && all( noTemplates.dialogs[0], 'select' ).length === 0 );
	const failedList = standard( {}, {}, { 'crm-exercises/templates' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } );
	await settle();
	click( failedList, inMain( failedList, '#plan-apply' )[0] );
	await settle();
	check( 'standard plans that cannot be read are a sentence on the tab and no dialog with an empty choice', failedList.dialogs.length === 0 && textOf( inMain( failedList, '#plan-problem' )[0] ) !== '' );
	const englishT = standard( {}, {}, {}, { locale : 'en_US' } );
	await settle();
	click( englishT, inMain( englishT, '#plan-apply' )[0] );
	await settle();
	check( 'in English the button and the dialog are in English', textOf( inMain( englishT, '#plan-apply' )[0] ) === textsEn['exercises.apply'] && hasText( englishT.dialogs[0], textsEn['exercises.apply-template'] ) );
	const noRightsPlan = standard( {}, {}, {}, { packages : packages_( { elements : false } ) } );
	await settle();
	check( 'the account without the permission of the Elements panel can add a standard plan all the same: its lines name their exercises', inMain( noRightsPlan, '#plan-apply' ).length === 1 );

	check( 'nothing the script did raised an error in the page, in the worlds of the standard plans', [ win4b, tlist, newer, none, typeless, oddName, refusedMake, edit_, gone_, noType, save_, bad, blank, stopping, win2, win3, win4, win5, adding_, noElementsT, deleting, deleting2, leaving_, clean, back, assigned, appliedPage, appliedOne, appliedEn, appliedNone, ap, keepOpen, stale, tstale, empty_, allGone, noTemplates, failedList, englishT, noRightsPlan ].every( function( one ) { return one.errors.length === 0 } ) );

	check( 'nothing the script of the tab did raised an error in the page, in any of the worlds', [ fields_, sameField, stop400, stop409, focus_, tabbed, saving, wrong, refusing_, leaving, quiet_, moving, taking, adding, noList, noPermission, listFails, refusedAdd, first, taken, moveClash, goneItem, vanished, unreadable_, noClient, hurt, notRead, alone, nameless, planEnglish, planWild ].every( function( one ) { return one.errors.length === 0 } ) );

	check( 'nothing the script did raised an error in the page, in any of the worlds', [ logPage, logEn, boot, empty, onlyHidden, broken, noRight, fresh, refused, w, free, gone, del, lost, unread, noPermission, odd, nomedia, board, origin, noClip, refusedClip, noFiles, sender, small, nothing_, out, lost_, drop, planEnglish, englishOne, hostileConflict, vetoed ].every( function( one ) { return one.errors.length === 0 } ) );

	} catch( error ) {
		check( 'the suite ran to its end: '+ ( error && error.stack ? String( error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : String( error ) ), false );
	}

	done();
} )();

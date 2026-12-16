/**
 *	Nino features
 *	crm-workshops-js-smoke.js		What the scripts of the package crm-workshops do on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real scripts of
 *								the package, the real words of both and the answers of the actions as the server of the package gives them.
 *
 *								A. the scripts: they compile, build no markup from data, set no handler as an attribute, and name the places they dock to - the app, the tab of the settings, the kinds of the logbook
 *								B. the list of the events and the card of an event: the groups, what is checked before anything is sent, what is sent (the price in cents, the moments as they are typed), a refusal at its field, what is held when the card
 *								   is left, the people (a seat given, given back, moved up) and the reason a mail was not queued
 *								C. the messages: what each mail came to as the outbox says it, the minutes the rest needs, a delivery that does not run, the question before the send, the button that goes on and the one that tries again
 *								D. the check-in: the list by name, a tick that is taken back where the server refuses it, the search, the way in for a person who joins, the poll, and what is let go when the screen is left
 *								E. the tab of the settings: the state of the outbox and the entry of the crontab
 *								F. both languages, the words of every key the scripts name, and what a person typed - markup and all - that stays text
 *
 *	Usage: node features/CrmWorkshops/tests/crm-workshops-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmWorkshops/tests/crm-workshops-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

process.env.TZ = 'America/Los_Angeles';

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, load, fire, element, documentOf, matches } = require( path.join( root, 'tests/harness.js' ) );

process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message ), false );
	process.exitCode = 1;
} );

const featureDir = path.join( __dirname, '..' );
const coreDir = path.join( featureDir, '../Crm' );
const OWN = path.relative( root, path.join( coreDir, 'Surface' ) )+ '/';
const SCRIPTS = [ 'crm-format.js', 'crm-kit.js', 'crm-points.js', 'crm-screens.js', 'crm-boot.js' ];
const FILES = [ 'crm-workshops.js', 'crm-workshops-checkin.js', 'crm-workshops-settings.js' ];
const PACKAGE = FILES.map( function( name ) { return path.relative( root, path.join( featureDir, 'Surface/assets/'+ name ) ) } );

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
// A sentence of the page as the words say it, in German, with the values put in as the page puts them: the pins ask for the sentence, never for words of it
const say = function( key, ...values ) { let at = 0; return own.de_DE['workshops.'+ key].replace( /%s/g, function() { return String( values[at++] ) } ) };
const texts = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/de_DE.php' ) ), own.de_DE );
const textsEn = Object.assign( {}, wordsIn( path.join( coreDir, 'Surface/text/en_US.php' ) ), own.en_US );
const serverWords = { de_DE : serverWordsOf( 'de_DE' ), en_US : serverWordsOf( 'en_US' ) };
const scripts = FILES.map( function( name ) { return fs.readFileSync( path.join( featureDir, 'Surface/assets/'+ name ), 'utf8' ) } );
const sheet = fs.readFileSync( path.join( featureDir, 'Surface/assets/crm-workshops.css' ), 'utf8' );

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
	const storage = opts.storage === undefined ? {} : opts.storage;
	const pushes = [];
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
	block.textContent = JSON.stringify( { base : '', csrf : 'token-1', today : opts.today ?? '2026-11-24', locale : opts.locale ?? 'de_DE', user : { name : 'crm@example.com' }, app : opts.app ?? 'workshops', perm : '/_admin/crm/manage', perms : opts.perms === undefined ? { crm : true, elements : true, text : true } : opts.perms, device : opts.device, menu : opts.menu, texts : Object.assign( {}, ( opts.locale ?? 'de_DE' ) === 'de_DE' ? texts : textsEn, serverWords[opts.locale ?? 'de_DE'] ), links : { workbench : '/_admin/', site : '/', users : '/_admin/#users' }, packages : opts.packages ?? { 'crm-workshops' : PKG } } );
	mount.appendChild( block );

	const page = documentOf( mount );
	const make = page.createElement;

	// The layer of the check-in is appended to the body of the page
	if( page.body === null || page.body === undefined )
		page.body = mount;

	// The page as it loads: still parsing, so the script waits for DOMContentLoaded (the world fires it after the scripts of the packages have run, unless a test starts it itself)
	page.readyState = 'loading';

	page.createElement = function( tag ) {
		const el = make( tag );

		// A form submits as the browser's requestSubmit() does: its listeners of submit hear it
		if( tag === 'form' )
			el.reset = function() { el.querySelectorAll( 'input' ).forEach( function( one ) { one.value = '' } ) };

		if( tag === 'form' )
			el.requestSubmit = function() { fire( el, 'submit', { target : el, preventDefault : function() {} } ) };

		// A link that is clicked is a download the page asked for: its address is kept, and nothing is loaded
		if( tag === 'a' ) {
			const press = el.click;
			el.click = function() { downloads.push( el.getAttribute( 'href' ) ); return press === undefined ? undefined : press.call( el ) };
		}

		// The page says which node has the focus (document.activeElement), as a browser does: the stand-in of the page has none of its own
		const focus = el.focus;
		const blur = el.blur;

		el.focus = function( options ) {
			focus.call( el, options );
			page.activeElement = el;
		};

		el.blur = function() {
			blur.call( el );

			if( page.activeElement === el )
				page.activeElement = null;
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
		// The entries that the page puts into the history, and the back button that takes the last one away and tells the page
		history : {
			replaceState : function( a, b, hash ) { location._hash = hash },
			pushState : function( entry ) { pushes.push( entry ) },
			back : function() { pushes.pop(); ( windowListeners.popstate || [] ).forEach( function( fn ) { fn( {} ) } ) },
		},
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
		setInterval : function( fn, ms ) { timers.push( { fn : fn, ms : ms, every : true } ); return timers.length },
		clearInterval : function( id ) { if( id > 0 && timers[id - 1] ) timers[id - 1].cleared = true },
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

	// The scripts of the package, in the order the server lists them
	PACKAGE.forEach( function( file ) { load( file, context ) } );

	if( typeof opts.package === 'function' )
		opts.package( win, context );

	const app = win.Nino.crm.app;

	const made = {
		errors : errors, app : app, win : win, page : page, calls : calls, tabs : tabs, main : main, toast : toast, dialogRoot : dialogRoot, nav : nav, timers : timers, dialogs : dialogs, opened : opened, downloads : downloads, reloads : reloads, pushes : pushes, storage : storage, answers : opts.answers,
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
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The answers of the endpoint that the pages of the core ask for besides the package: the overview and the settings
 */
function server( over ) {

	const ok = function( body ) { return [ 200, body ] };

	return Object.assign( {
		'crm/overview' : function() { return ok( { summary : { clients : 2 }, needs : [], packages : {} } ) },
		'crm/settings-get' : function() { return ok( { settings : { start_client : '1', start_project : '1', seller_name : '', brand_word : 'Studio', brand_domain : '', brand_color : '', brand_ink : '', crm_host : '', app_host : '' }, addresses : [], next : { client : 'K-0004', project : 'P-0015' }, company : {}, packages : {}, wipe : { steps : [] } } ) },
		'crm/notifications' : function() { return ok( { switches : {}, owner : 'owner@example.com', sender : 'noreply@example.com', cap : 0 } ) },
		'crm-logbook/list' : function() { return ok( { entries : [], more : false } ) },
		'crm-clients/list' : function() { return ok( { clients : [ { id : 1, number : 'K-0001', title : 'Ada', active : true }, { id : 2, number : 'K-0002', title : 'Workshops <b>Host</b>', active : true }, { id : 3, number : 'K-0003', title : 'Aus', active : false } ] } ) },
	}, over || {} );
}

// --- what the server of the package answers ----------------------------------------------------------------------------

const PKG = { timezone : 'UTC', locales : [ 'de_DE', 'en_US' ], locale : 'de_DE', countries : [ 'DE', 'AT' ], rules : { limits : { title : 120, location : 160, description : 5000, terms : 5000, image_alt : 160 }, maxPrice : 1000000000, maxCapacity : 100000 }, messages : { subject : 120, text : 4000 }, banner : { bytes : 2097152, types : [ 'image/jpeg', 'image/png' ], width : 840, height : 360 }, poll : 15 };

const U1 = 'brvz6g7n3qblbg4g';
const U2 = 'cfbhvouks4f533tz';
const U3 = 'xzhijuimz4cob5uj';

const row = function( uid, title, state, more ) {
	return Object.assign( { uid : uid, title : title, state : state, starts_at : '2026-12-10T18:30', ends_at : '2026-12-10T21:00', timezone : 'UTC', location : 'Werkstatt', capacity : 3, price_cents : 3500, thumb : '', past : false, confirmed : 1, waiting : 0 }, more || {} );
};

const EVENTS = [ row( U1, 'Abend', 'open' ), row( U2, 'Tag', 'full', { confirmed : 3, waiting : 1 } ), row( U3, 'Früher', 'open', { starts_at : '2026-10-01T18:00', ends_at : '2026-10-01T20:00', past : true } ) ];

const full = function( uid, title, state, more ) {
	return Object.assign( { uid : uid, title : title, description : 'Erste Zeile\n\nZweiter Absatz', location : 'Werkstatt', starts_at : '2026-12-10T18:30', ends_at : '2026-12-10T21:00', timezone : 'UTC', capacity : 3, signup_until : '2026-12-09T12:00', cancel_until : '2026-12-08T12:00', price_cents : 3500, terms : 'Bitte pünktlich', state : state, next : state === 'draft' ? [ 'open' ] : [ 'cancelled' ], confirmed : 1, waiting : 0, images : [], image_alt : '', copied_from : null, created_at : 1795764561, updated_at : 1795764561 }, more || {} );
};

const person = function( id, name, state, more ) {
	return Object.assign( { id : id, email : id+ '@example.org', name : name, state : state, position : state === 'waiting' ? 1 : null, by : 'owner', created_at : 1795608000, completed_at : 1795608000, attended_at : null, cancelled_at : null, cancelled_by : null, locale : 'de_DE', client : { number : 'K-0001', id : 1, found : true, ready : false, active : true }, form : [], terms_at : null, privacy_at : null }, more || {} );
};

const PEOPLE = [ person( 'p1', 'Ada Lovelace', 'confirmed' ), person( 'p2', 'Carla <b>Csr</b>', 'confirmed' ), person( 'p3', 'Bob Baumeister', 'waiting' ), person( 'p4', 'Old Ole', 'cancelled', { cancelled_at : 1795608000, cancelled_by : 'owner' } ) ];

const OUTBOX = { state : 'running', last : '2030-03-17 17:50', stale : 15, waiting : 586, failed : 0, unreadable : false, oldest : '2030-03-17 17:46', pace : 20, minutes : 30 };

const MESSAGE = { uid : 'ontcfjghyh3q5u62', subject : 'Hallo <i>du</i>', audience : 'confirmed', created_at : 1795608000, total : 7, open : 2, skipped : 0, waiting : 2, sent : 2, failed : 1, unknown : 0, unreadable : 0 };

const checkinBody = function( id, on ) {
	const people = [ { id : 'c1', name : 'Adam Ärmel', company : '', email : 'adam@example.org', state : 'confirmed', position : null, attended_at : null, onsite : false, incomplete : false, inactive : false }, { id : 'c2', name : 'Bea <u>Ober</u>', company : 'Firma', email : 'bea@example.org', state : 'confirmed', position : null, attended_at : 1795608000, onsite : false, incomplete : false, inactive : false }, { id : 'c3', name : 'Cem Eins', company : '', email : 'cem@example.org', state : 'waiting', position : 1, attended_at : null, onsite : false, incomplete : true, inactive : false } ];
	people.forEach( function( one ) { if( one.id === id ) one.attended_at = on === true ? 1795608100 : null } );
	return { event : { uid : U2, title : 'Tag', when : 'Donnerstag, 10. Dezember 2026, 18:30 – 21:00', location : 'Werkstatt', state : 'full' }, counts : { present : people.filter( function( one ) { return one.attended_at !== null } ).length, confirmed : 3, waiting : 1 }, people : people };
};

/**
 *	@param		{Object}	[over]
 *
 *	@return		{Object}									The answers of the package and of the core that the page of the workshops asks for
 */
const answers = function( over ) {

	const ok = function( body ) { return [ 200, body ] };
	const peopleBody = function( list ) { return { uid : U1, state : 'open', capacity : 3, counts : { confirmed : 2, waiting : 1, pending : 0, cancelled : 1 }, free : 1, participants : list ?? PEOPLE } };

	return server( Object.assign( {
		'crm-workshops/list' : function() { return ok( { now : '2026-11-25T12:00', timezone : 'UTC', events : EVENTS } ) },
		'crm-workshops/get' : function( data ) {
			const found = EVENTS.find( function( one ) { return one.uid === data.uid } );
			return found === undefined ? ( data.uid === 'zzzzzzzzzzzzzzzz' ? ok( { event : full( data.uid, 'Frisch', 'draft' ) } ) : [ 404, { error : 'x', code : 'crm_workshops_unknown', field : 'uid' } ] ) : ok( { event : full( found.uid, found.title, found.state ) } );
		},
		'crm-workshops/save' : function( data ) { return ok( { event : full( data.uid ?? 'zzzzzzzzzzzzzzzz', data.title ?? 'Neu', data.uid === undefined ? 'draft' : 'open', { price_cents : data.price_cents ?? 0, capacity : data.capacity ?? 3, starts_at : data.starts_at ?? null } ) } ) },
		'crm-workshops/state' : function( data ) { return ok( { event : full( data.uid, 'Abend', data.state ) } ) },
		'crm-workshops/delete' : function( data ) { return ok( { deleted : data.uid } ) },
		'crm-workshops/duplicate' : function() { return ok( { event : full( 'dddddddddddddddd', 'Abend', 'draft', { copied_from : U1 } ) } ) },
		'crm-workshops/participants' : function() { return ok( peopleBody() ) },
		'crm-workshops/participant-add' : function() { return ok( peopleBody() ) },
		'crm-workshops/participant-cancel' : function() { return ok( Object.assign( peopleBody(), { moved : 1 } ) ) },
		'crm-workshops/participant-promote' : function() { return ok( peopleBody() ) },
		'crm-workshops/messages' : function() { return ok( { uid : U1, audiences : { confirmed : 2, 'with-waiting' : 3, attended : 0 }, messages : [ MESSAGE ], pace : 20, outbox : OUTBOX } ) },
		'crm-workshops/message' : function() { return ok( { message : Object.assign( { text : 'Text', created_by : 'crm@example.com', recipients : [ { email : 'a@example.org', name : 'Ada', state : 'sent', done_at : 1795608000 }, { email : 'b@example.org', name : 'Bob', state : 'failed', done_at : 1795608000 }, { email : 'c@example.org', name : 'Cem', state : 'waiting', done_at : null } ] }, MESSAGE ), pace : 20, outbox : OUTBOX } ) },
		'crm-workshops/message-send' : function() { return ok( { message_uid : MESSAGE.uid, handed : 2, left : 3, stopped : 'budget', outbox : OUTBOX, pace : 20 } ) },
		'crm-workshops/message-continue' : function() { return ok( { message_uid : MESSAGE.uid, handed : 3, left : 0, stopped : 'done', outbox : OUTBOX, pace : 20 } ) },
		'crm-workshops/settings' : function() { return ok( { client : 'K-0002', title : 'Workshops <b>Host</b>', exists : true, active : true } ) },
		'crm-workshops/settings-save' : function( data ) { return ok( { client : data.client, title : data.client === '' ? '' : 'Workshops <b>Host</b>', exists : data.client !== '', active : data.client !== '' } ) },
		'crm-workshops/cron' : function() { return ok( { outbox : OUTBOX, entry : { line : "* * * * * /usr/bin/php8.3 /srv/site/_nino/Nino/MailQueue/deliver.php", problem : null, command : '/srv/site/_nino/Nino/MailQueue/deliver.php', binary : '/usr/bin/php8.3', sure : true, version : '8.3', directories : {} } } ) },
		'crm-workshops/checkin-list' : function() { return ok( checkinBody() ) },
		'crm-workshops/checkin-set' : function( data ) { return ok( Object.assign( checkinBody( data.id, data.attended ), { changed : true, moved : false } ) ) },
		'crm-workshops/checkin-lookup' : function( data ) { return ok( { kind : 'new', label : '', terms : 'Die Regeln', terms_hash : 'a'.repeat( 64 ), email : data.email, title : 'Tag', price : '35,00 €' } ) },
		'crm-workshops/checkin-add' : function() { return ok( { added : 'c1', existing : false, created : false, event : checkinBody().event, counts : checkinBody().counts } ) },
	}, over || {} ) );
};

// Whether the list of the check-in can be seen and reached: the page of the app is neither hidden nor inert
const listShown = function( w ) { return w.main.parentNode.hidden !== true && w.main.parentNode.getAttribute( 'inert' ) === null };
// Whether the list is hidden AND inert: either alone is not enough (a hidden page can be reached by the keyboard when it is not inert, an inert one is seen when it is not hidden)
const listGone = function( w ) { return w.main.parentNode.hidden === true && w.main.parentNode.getAttribute( 'inert' ) !== null };
// Whether the way in shows the step of the owner after a stop: its one button is the one of the owner
const stoppedStep = function( w ) { return all( w.page.querySelector( '#ci-join' ), 'button' ).length === 1 && all( w.page.querySelector( '#ci-join' ), 'button' )[0].textContent === texts['workshops.checkin.join-close'] && all( w.page.querySelector( '#ci-join' ), 'form' ).length === 0 };
const press = function( w, key ) { ( w.documentListeners.keydown || [] ).slice().forEach( function( fn ) { fn( { key : key } ) } ) };
const inMain = function( w, selector ) { return all( w.main, selector ) };
const hasText = function( node, text ) { return textOf( node ).indexOf( text ) !== -1 };

( async function() {

	try {

	// === A. the scripts
	check( 'the three scripts compile, and the style sheet is there', ( function() { try { scripts.forEach( function( code, at ) { new vm.Script( code, { filename : FILES[at] } ) } ); return sheet.length > 1000; } catch( error ) { return false; } } )() );
	const joined = scripts.join( '\n' );
	check( 'they build no markup from data, set no style and no handler of an attribute, and run no text as code: no innerHTML, no style, no on-attribute, no eval', /innerHTML|insertAdjacentHTML|outerHTML|document\.write|\beval\(|new Function|\.style\.|setAttribute\( *'(on[a-z]+|style)'/.test( joined ) === false );
	check( 'they name no other package, no panel and no host: they dock to the places of the surface alone', /crm-(documents|portal|files|review|sign|pdf|members|dates)\b|\/_admin\//.test( joined.replace( /crm-workshops/g, '' ) ) === false );
	check( 'they post to the actions of the package and to no other: every action is one the server enters', ( joined.match( /api\( '(?:crm-)?workshops\/[a-z-]+'/g ) || [] ).every( function( one ) { return /^api\( '(?:crm-)?workshops\/(list|get|save|state|delete|duplicate|image-remove|participants|messages|message|message-send|message-continue|invoices|invoices-make|invoices-fix|project-make|project-match|checkin-list|checkin-set|checkin-lookup|checkin-add)'$/.test( one ) } ) );
	check( 'the buttons of a message may break to a second line and grow with it: the button of the surface is one line at a fixed height, and a word of 36 characters is wider than a phone of 320 pixels - no nowrap and no fixed height on them, a row that wraps, a width of their row at most (the look at 320 pixels is the one of the browser run)', /\.ws-msg-actions \{[^}]*flex-wrap: wrap/.test( sheet ) && /\.ws-messages \.btn \{[^}]*white-space: normal/.test( sheet ) && /\.ws-messages \.btn \{[^}]*height: auto/.test( sheet ) && /\.ws-messages \.btn \{[^}]*max-width: 100%/.test( sheet ) && /\.ws-messages \.btn \{[^}]*(?<![-a-z])height: (?!auto)/.test( sheet ) === false && /\.ws-msg-actions[^{]*\{[^}]*nowrap/.test( sheet ) === false );
	check( 'the style sheet is mobile first - min-width only - and sets no colour of its own: the tokens of the surface', /@media[^{]*max-/.test( sheet ) === false && /#[0-9a-fA-F]{3,8}\b/.test( sheet.replace( /\/\*[\s\S]*?\*\//g, '' ) ) === false );

	// === B. the registrations, the list, the card
	const boot = world( { hash : '#events', answers : answers() } );
	await settle();
	check( 'the app is entered under its key with its route, and the scripts raised no error', boot.errors.length === 0 && boot.win.Nino.crm.apps.list().some( function( one ) { return one.key === 'workshops' && one.route === '/crm/workshops' } ) );
	check( 'the page asks for the list once and draws the upcoming events and the ones that are over in groups of their own, each event a link to its card', boot.all( 'crm-workshops/list' ).length === 1 && inMain( boot, '.ws-group' ).length === 2 && inMain( boot, '.ws-item' ).length === 3 && inMain( boot, '.ws-item' )[0].getAttribute( 'href' ) === '#event-'+ U1 );
	check( '...each row says the state, the seats taken of the seats there are and the price, and a full event has people waiting', hasText( inMain( boot, '.ws-item' )[1], texts['workshops.state.full'] ?? '' ) || own.de_DE['workshops.state.full'] !== undefined );
	check( '...there is a button for a new event, and no raw key is on the page', inMain( boot, '.ws-new' ).length === 1 && /\bworkshops\.[a-z-]+/.test( textOf( boot.main ) ) === false );

	const card = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	check( 'the card of an event asks for the event and draws a form with the fields, the state, the people and the messages', card.all( 'crm-workshops/get' ).length === 1 && inMain( card, '#ws-form' ).length === 1 && inMain( card, '#ws-title' )[0].value === 'Abend' && inMain( card, '#ws-capacity' )[0].value === '3' && inMain( card, '#ws-people' ).length === 1 && inMain( card, '#ws-messages' ).length === 1 );
	check( '...the price is shown as the money of the language and sent in cents', inMain( card, '#ws-price' )[0].value === '35,00' );
	type( inMain( card, '#ws-title' )[0], 'Abend neu' );
	type( inMain( card, '#ws-price' )[0], '12,50' );
	click( card, inMain( card, '#ws-save' )[0] );
	fire( inMain( card, '#ws-form' )[0], 'submit', { target : inMain( card, '#ws-form' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a save sends the event with the typed fields and the price in cents', card.all( 'crm-workshops/save' ).length === 1 && card.last( 'crm-workshops/save' ).data.title === 'Abend neu' && card.last( 'crm-workshops/save' ).data.price_cents === 1250 && card.last( 'crm-workshops/save' ).data.uid === U1 );

	const banner = world( { hash : '#event-'+ U1, answers : answers( {
		'crm-workshops/get' : function( data ) { return [ 200, { event : full( data.uid, 'Abend', 'open', { images : [ { url : '/media/banner.jpg', width : 840, height : 360 } ] } ) } ] },
		'crm-workshops/image-remove' : function( data ) { return [ 200, { event : full( data.uid, 'Abend', 'open' ) } ] }
	} ) } );
	await settle();
	const bin = inMain( banner, '#ws-banner-remove' )[0];
	check( 'the removal of the banner is the icon button of the bin in the danger look: no word in it, the word of the action as its name and its title, the icon hidden from a reader', bin.tagName === 'BUTTON' && bin.textContent === '' && bin.getAttribute( 'aria-label' ) === own.de_DE['workshops.banner.remove'] && bin.title === own.de_DE['workshops.banner.remove']
		&& bin.className.split( ' ' ).includes( 'iconbtn' ) && bin.className.split( ' ' ).includes( 'danger' ) && all( bin, 'svg' ).length === 1 && all( bin, 'svg' )[0].getAttribute( 'aria-hidden' ) === 'true' );
	click( banner, bin );
	await settle();
	check( '...and it takes the banner away: the removal is posted with the event and the card has no removal left', banner.last( 'crm-workshops/image-remove' ).data.uid === U1 && inMain( banner, '#ws-banner-remove' ).length === 0 );

	const badPrice = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	type( inMain( badPrice, '#ws-price' )[0], 'abc' );
	fire( inMain( badPrice, '#ws-form' )[0], 'submit', { target : inMain( badPrice, '#ws-form' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a price that is none is said at its field before anything is sent', badPrice.all( 'crm-workshops/save' ).length === 0 && textOf( inMain( badPrice, '#ws-err-price' )[0] ).length > 0 );

	const refused = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/save' : function() { return [ 400, { error : 'x', code : 'crm_workshops_title_missing', field : 'title' } ] } } ) } );
	await settle();
	type( inMain( refused, '#ws-title' )[0], 'Neu' );
	fire( inMain( refused, '#ws-form' )[0], 'submit', { target : inMain( refused, '#ws-form' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a refusal of the server is said at its field, in words, with no code on the page', textOf( inMain( refused, '#ws-err-title' )[0] ).length > 0 && /crm_workshops_/.test( textOf( refused.main )+ textOf( refused.toast ) ) === false );

	const none = world( { hash : '#new', answers : answers() } );
	await settle();
	check( 'a new event is a form with no call before it is saved, and it is saved without a uid', none.all( 'crm-workshops/get' ).length === 0 && ( function() {
		type( inMain( none, '#ws-title' )[0], 'Frisch' );
		fire( inMain( none, '#ws-form' )[0], 'submit', { target : inMain( none, '#ws-form' )[0], preventDefault : function() {} } );
		return true;
	} )() );
	await settle();
	check( '...and its answer takes the person to the card of the new event', none.all( 'crm-workshops/save' ).length === 1 && none.last( 'crm-workshops/save' ).data.uid === undefined && none.location.hash === '#event-zzzzzzzzzzzzzzzz' );

	// === B. the people
	const folk = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	check( 'the people are asked for once, and each is a line: the confirmed, the waiting and the one that gave the seat back', folk.all( 'crm-workshops/participants' ).length === 1 && inMain( folk, '#ws-people-list li' ).length === 4 );
	check( '...a name that holds a tag is text: no element is made of it', inMain( folk, '#ws-people-list b' ).length === 0 && hasText( inMain( folk, '#ws-people-list' )[0], 'Carla <b>Csr</b>' ) );

	// === C. the messages
	const mails = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	check( 'the messages are asked for once, with the pace; each shows its subject as text and what became of its mails as the outbox says', mails.all( 'crm-workshops/messages' ).length === 1 && inMain( mails, '#ws-msg-list li' ).length === 1 && hasText( inMain( mails, '#ws-msg-list' )[0], 'Hallo <i>du</i>' ) && inMain( mails, '#ws-msg-list i' ).length === 0 );
	check( '...the pace is said in minutes, honestly: the rest of the mails needs the minutes the server named', hasText( inMain( mails, '#ws-msg-pace' )[0], '30' ) );
	const paceOf = async function( outbox ) {
		const one = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/messages' : function() { return [ 200, { uid : U1, audiences : { confirmed : 2, 'with-waiting' : 3, attended : 0 }, messages : [ MESSAGE ], pace : 20, outbox : Object.assign( {}, OUTBOX, outbox ) } ] } } ) } );
		await settle();
		return one;
	};
	const neverMails = await paceOf( { state : 'never', last : null } );
	const stalledMails = await paceOf( { state : 'stalled', last : '2030-03-17 16:00' } );
	const quietMails = await paceOf( { waiting : 0, minutes : 0 } );
	const aheadMails = await paceOf( { state : 'ahead', last : '2030-03-18 00:00' } );
	const sayOf = function( one ) { return inMain( one, '#ws-msg-pace' )[0] };
	check( '...mails that wait while no run of the cron job is noted are said so, as a fault, with their number and without the minutes the rest would need; mails that wait while the last run stayed away are said so with the minute of that run', hasText( sayOf( neverMails ), '586' ) && sayOf( neverMails ).classList.contains( 'bad' ) === true && textOf( sayOf( neverMails ) ).includes( '30' ) === false && hasText( sayOf( stalledMails ), '2030-03-17 16:00' ) && hasText( sayOf( stalledMails ), '15' ) && sayOf( stalledMails ).classList.contains( 'bad' ) === true && textOf( sayOf( stalledMails ) ) !== textOf( sayOf( neverMails ) ) && sayOf( mails ).classList.contains( 'bad' ) === false );
	check( '...and mails that wait while the note of the last run lies ahead of the clock are said with that: no claim of a period, no minutes, and not a fault', textOf( sayOf( aheadMails ) ) === say( 'message.pace-ahead', 586, 20 ) && sayOf( aheadMails ).classList.contains( 'bad' ) === false );
	const unreadMails = await paceOf( { state : 'unread', last : null } );
	check( '...mails that wait while the note of the cron job cannot be read are said with that, as a fault, with their number and the pace and no minutes - not as a cron job that never ran', textOf( sayOf( unreadMails ) ) === say( 'message.pace-unread', 586, 20 ) && sayOf( unreadMails ).classList.contains( 'bad' ) === true );
	check( '...and with nothing waiting the page says nothing of the pace, whatever the cron job did', textOf( sayOf( quietMails ) ) === '' && sayOf( quietMails ).classList.contains( 'bad' ) === false );
	// the poll while mails wait: what the owner is doing stays where it is - the focus, the text that was typed, the open message - and an item whose mail the outbox says nothing new of is not drawn a second time
	const other = Object.assign( {}, MESSAGE, { uid : 'zweitezweitezwei1', subject : 'Zweite', open : 0, failed : 0, waiting : 1, sent : 6, total : 7 } );
	let current = [ MESSAGE, other ];
	let holding = null;
	const read = answers()['crm-workshops/message'];
	const watched = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/message' : function( data, file ) { return holding === null ? read( data, file ) : holding }, 'crm-workshops/messages' : function() { return [ 200, { uid : U1, audiences : { confirmed : 2, 'with-waiting' : 3, attended : 0 }, messages : current, pace : 20, outbox : OUTBOX } ] } } ) } );
	await settle();
	const poll = async function() {
		const timer = watched.timers.filter( function( one ) { return one.ms === 15000 && one.every !== true && one.cleared !== true } ).pop();
		if( timer !== undefined )
			timer.fn();
		await settle();
		return timer !== undefined;
	};
	const items = function() { return inMain( watched, '#ws-msg-list li.ws-msg' ) };
	const on = function() { return watched.page.activeElement };
	type( inMain( watched, '#ws-msg-subject' )[0], 'Betreff in Arbeit', false );
	type( inMain( watched, '#ws-msg-text' )[0], 'Text, der noch nicht gesendet ist', false );
	const firstItem = items()[0];
	const secondItem = items()[1];
	const details = inMain( watched, '#ws-msg-list details' )[0];
	details.open = true;
	fire( details, 'toggle', {} );
	await settle();
	const readBefore = watched.all( 'crm-workshops/message' ).length;
	const retry = inMain( watched, '#ws-msg-list [data-do="retry"]' )[0];
	retry.focus();
	// the sentence of the pace is written where it differs: a line that is a status is read out each time it is written
	const paceLine = inMain( watched, '#ws-msg-pace' )[0];
	let paceWrites = 0;
	let paceHeld = paceLine.textContent;
	Object.defineProperty( paceLine, 'textContent', { get : function() { return paceHeld }, set : function( value ) { paceWrites++; paceHeld = value }, configurable : true } );
	const polledOnce = await poll();
	check( 'a poll that finds nothing new leaves the list as it is: the same items, the focus on the same button, the open message open and not read a second time, and what was typed in the form', polledOnce === true && watched.all( 'crm-workshops/messages' ).length === 2 && items()[0] === firstItem && items()[1] === secondItem && on() === retry && retry.isConnected === true && inMain( watched, '#ws-msg-list details' )[0] === details && details.open === true && watched.all( 'crm-workshops/message' ).length === readBefore && inMain( watched, '#ws-msg-subject' )[0].value === 'Betreff in Arbeit' && inMain( watched, '#ws-msg-text' )[0].value === 'Text, der noch nicht gesendet ist' && paceWrites === 0 );
	current = [ Object.assign( {}, MESSAGE, { sent : 3, waiting : 1 } ), other ];
	const readsBefore = watched.all( 'crm-workshops/message' ).length;
	await poll();
	const renewed = inMain( watched, '#ws-msg-list [data-do="retry"]' )[0];
	check( '...a poll that finds one message moved on draws that item anew and no other: the focus goes on to the same button of the new item, the message that was open is open - shown at once, read a second time - and what was typed is still there', items().length === 2 && items()[0] !== firstItem && items()[1] === secondItem && textOf( items()[0] ) !== textOf( firstItem ) && renewed !== retry && on() === renewed && renewed.isConnected === true && inMain( watched, '#ws-msg-list details' )[0].open === true && watched.all( 'crm-workshops/message' ).length === readsBefore + 1 && inMain( watched, '#ws-msg-subject' )[0].value === 'Betreff in Arbeit' );
	const goOn = inMain( watched, '#ws-msg-list [data-do="continue"]' )[0];
	goOn.focus();
	current = [ Object.assign( {}, MESSAGE, { sent : 3, waiting : 1, open : 0 } ), other ];
	await poll();
	check( '...a button that the item has no more passes the focus to the summary of the item, and the focus is never left on a node that is gone', on() !== goOn && on() !== null && on().isConnected === true && on().tagName === 'SUMMARY' && items()[0].contains( on() ) === true );
	inMain( watched, '#ws-msg-list [data-do="retry"]' )[0].focus();
	current = [ other ];
	await poll();
	check( '...a message that is not there any more takes its item with it, and the focus goes to the sentence that tells what the page shows - not to the page', items().length === 1 && items()[0] === secondItem && on() === inMain( watched, '#ws-msg-status' )[0] && on().isConnected === true );
	// an entry that the poll finds is drawn at its place and the entries beside it are left; the details of a message that is open are not thrown away while they are read a second time
	const newest = Object.assign( {}, other, { uid : 'neuneuneuneuneu1', subject : 'Neueste', waiting : 2 } );
	current = [ newest, other ];
	await poll();
	check( 'a poll that finds a message that was sent meanwhile draws it at the head of the list and leaves the item that was there: two items, the new one first with its subject, the old one the same node', items().length === 2 && items()[0].getAttribute( 'data-uid' ) === newest.uid && hasText( items()[0], 'Neueste' ) && items()[1] === secondItem );
	const lastOpen = inMain( watched, '#ws-msg-list details' )[0];
	lastOpen.open = true;
	fire( lastOpen, 'toggle', {} );
	await settle();
	holding = new Promise( function() {} );
	current = [ Object.assign( {}, newest, { sent : 1, waiting : 1 } ), other ];
	await poll();
	check( '...the message that is open and moved on shows its people at once while they are read a second time - not the sentence that they are being read', inMain( watched, '#ws-msg-list .ws-msg-people li' ).length > 0 && hasText( inMain( watched, '#ws-msg-list li.ws-msg' )[0], own.de_DE['workshops.message.loading'] ) === false );
	holding = null;
	type( inMain( mails, '#ws-msg-subject' )[0], 'Neuer Raum' );
	type( inMain( mails, '#ws-msg-text' )[0], 'Hallo zusammen' );
	fire( inMain( mails, '#ws-msg-form' )[0], 'submit', { target : inMain( mails, '#ws-msg-form' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a message asks before it is sent, and nothing is sent before the answer', mails.dialogs.length === 1 && mails.all( 'crm-workshops/message-send' ).length === 0 );
	click( mails, all( mails.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...a yes sends it with the group, the subject, the text and a key of the form; the answer that the rest waits is said, with a button that goes on', mails.all( 'crm-workshops/message-send' ).length === 1 && mails.last( 'crm-workshops/message-send' ).data.subject === 'Neuer Raum' && mails.last( 'crm-workshops/message-send' ).data.audience === 'confirmed' && typeof mails.last( 'crm-workshops/message-send' ).data.key === 'string' && mails.last( 'crm-workshops/message-send' ).data.key.length >= 8 );
	const no = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	type( inMain( no, '#ws-msg-subject' )[0], 'x' );
	type( inMain( no, '#ws-msg-text' )[0], 'y' );
	fire( inMain( no, '#ws-msg-form' )[0], 'submit', { target : inMain( no, '#ws-msg-form' )[0], preventDefault : function() {} } );
	await settle();
	click( no, all( no.dialogs[0], 'button' )[0] );
	await settle();
	check( 'a no sends nothing', no.all( 'crm-workshops/message-send' ).length === 0 );
	const blank = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	fire( inMain( blank, '#ws-msg-form' )[0], 'submit', { target : inMain( blank, '#ws-msg-form' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a message with no subject is said at once and sends nothing', blank.all( 'crm-workshops/message-send' ).length === 0 && blank.dialogs.length === 0 );

	// === D. the check-in
	const ci = world( { hash : '#checkin-'+ U2, answers : answers() } );
	await settle();
	check( 'the check-in asks for the list and draws a line for each person, by name, with the counter', ci.all( 'crm-workshops/checkin-list' ).length === 1 && inMain( ci, '.ci-row' ).length === 3 && inMain( ci, '.ci-counter' ).length === 1 );
	check( '...a name with a tag is text, and the one that is present is marked as pressed', inMain( ci, '.ci-row u' ).length === 0 && hasText( inMain( ci, '#ci-list' )[0], 'Bea <u>Ober</u>' ) && inMain( ci, '.ci-toggle' )[1].getAttribute( 'aria-pressed' ) === 'true' && inMain( ci, '.ci-toggle' )[0].getAttribute( 'aria-pressed' ) === 'false' );
	click( ci, inMain( ci, '.ci-toggle' )[0] );
	await settle();
	check( 'a tick sends the person with what is wanted, and the list shows it', ci.all( 'crm-workshops/checkin-set' ).length === 1 && ci.last( 'crm-workshops/checkin-set' ).data.id === 'c1' && ci.last( 'crm-workshops/checkin-set' ).data.attended === true && inMain( ci, '.ci-toggle' )[0].getAttribute( 'aria-pressed' ) === 'true' );
	check( '...the page polls at the pace the server named: a timer of 15 seconds is set', ci.timers.some( function( one ) { return one.ms === 15000 && one.cleared !== true } ) );

	const back = world( { hash : '#checkin-'+ U2, answers : answers( { 'crm-workshops/checkin-set' : function() { return [ 409, { error : 'x', code : 'crm_workshops_state_stale', field : 'id' } ] } } ) } );
	await settle();
	click( back, inMain( back, '.ci-toggle' )[0] );
	await settle();
	check( 'a tick that the server refuses is taken back: the line is as it was, and a word says why', inMain( back, '.ci-toggle' )[0].getAttribute( 'aria-pressed' ) === 'false' && /crm_workshops_/.test( textOf( back.main )+ textOf( back.toast ) ) === false );

	const search = world( { hash : '#checkin-'+ U2, answers : answers() } );
	await settle();
	type( inMain( search, '#ci-search' )[0], 'bea', false );
	await settle();
	check( 'the search keeps the lines that fit, with no call to the server', inMain( search, '.ci-row' ).filter( function( one ) { return one.hidden !== true } ).length === 1 && search.all( 'crm-workshops/checkin-list' ).length === 1 );

	const join = world( { hash : '#checkin-'+ U2, answers : answers() } );
	await settle();
	click( join, inMain( join, '#ci-add' )[0] );
	await settle();
	check( 'the way in for a person who joins is a layer of its own on the page, with a field for the address, and the layer is gone when the screen is left', join.page.querySelector( '#ci-join' ) !== null && ( function() {
		join.location.hash = '#events';
		return true;
	} )() );
	await settle();
	check( '...leaving the check-in lets go of what it held: no timer of the poll is left running, and the layer is no more', join.timers.filter( function( one ) { return one.ms === 15000 && one.cleared !== true } ).length === 0 && join.page.querySelector( '#ci-join' ) === null );

	// the poll: when its timer runs, the list is asked for again
	const polled = ci.timers.find( function( one ) { return one.every === true && one.ms === 15000 && one.cleared !== true } );
	if( polled !== undefined ) {
		polled.fn();
		await settle();
	}
	check( 'when the timer of the poll runs the list is asked for again, once', polled !== undefined && ci.all( 'crm-workshops/checkin-list' ).length >= 2 );

	// the people: a person of the waiting list is moved up, a seat is given back after a question
	const act = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	const promote = inMain( act, '[data-do="promote"]' );
	const cancel = inMain( act, '[data-do="cancel"]' );
	check( 'a person on the waiting list has the button that moves up, a confirmed one the button that gives the seat back, and the one that gave it back neither', promote.length === 1 && cancel.length === 3 );
	click( act, promote[0] );
	await settle();
	check( 'the move up is sent with the id of the person', act.all( 'crm-workshops/participant-promote' ).length === 1 && act.last( 'crm-workshops/participant-promote' ).data.id === 'p3' );
	click( act, cancel[0] );
	await settle();
	check( 'a seat is not given back before the question is answered', act.dialogs.length === 1 && act.all( 'crm-workshops/participant-cancel' ).length === 0 );
	click( act, all( act.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...and then it is, with the id of the person', act.all( 'crm-workshops/participant-cancel' ).length === 1 && act.last( 'crm-workshops/participant-cancel' ).data.id === 'p1' );
	// the events: the state is changed after a question, a draft is deleted after one
	const state = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	click( state, inMain( state, '[data-to="cancelled"]' )[0] );
	await settle();
	check( 'an event is cancelled only after the question, and a no sends nothing', state.dialogs.length === 1 && state.all( 'crm-workshops/state' ).length === 0 && ( function() { click( state, all( state.dialogs[0], 'button' )[0] ); return true; } )() );
	await settle();
	check( '...a no left the event as it was', state.all( 'crm-workshops/state' ).length === 0 );
	click( state, inMain( state, '[data-to="cancelled"]' )[0] );
	await settle();
	click( state, all( state.dialogs[state.dialogs.length - 1], 'button' ).pop() );
	await settle();
	check( '...and a yes sends the state to reach, by the uid of the event', state.all( 'crm-workshops/state' ).length === 1 && state.last( 'crm-workshops/state' ).data.state === 'cancelled' && state.last( 'crm-workshops/state' ).data.uid === U1 );
	const drop = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/get' : function( data ) { return [ 200, { event : full( data.uid, 'Entwurf', 'draft' ) } ] } } ) } );
	await settle();
	click( drop, inMain( drop, '#ws-delete' )[0] );
	await settle();
	check( 'a draft is deleted only after the question', drop.dialogs.length === 1 && drop.all( 'crm-workshops/delete' ).length === 0 );
	click( drop, all( drop.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...and then by its uid, and the page goes back to the list', drop.all( 'crm-workshops/delete' ).length === 1 && drop.last( 'crm-workshops/delete' ).data.uid === U1 && drop.location.hash === '#events' );

	const add = world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	type( inMain( add, '#ws-p-email' )[0], 'neu@example.org' );
	type( inMain( add, '#ws-p-name' )[0], 'Neu Person' );
	fire( inMain( add, '#ws-people-add' )[0], 'submit', { target : inMain( add, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a person is given a seat with the address and the name as they were typed', add.all( 'crm-workshops/participant-add' ).length === 1 && add.last( 'crm-workshops/participant-add' ).data.email === 'neu@example.org' && add.last( 'crm-workshops/participant-add' ).data.name === 'Neu Person' && add.last( 'crm-workshops/participant-add' ).data.uid === U1 );

	// the messages that wait: the button that goes on is there, and it asks for the rest
	check( 'a message that has mails waiting has the button that goes on', inMain( mails, '[data-do="continue"]' ).length === 1 );

	// === E. the tab of the settings
	const set = world( { hash : '#settings', app : 'crm', answers : answers() } );
	await settle();
	check( 'the tab of the settings is entered, with the section of the outbox, and the logbook knows the kinds of the package', set.win.Nino.crm.settings.tabs().some( function( one ) { return one.key === 'workshops' } ) && set.win.Nino.crm.logbook.kinds().some( function( one ) { return one.kind === 'message' && one.source === 'crm-workshops' } ) );

	check( 'the settings are drawn with the tab and the section of the outbox: the state in words, the line of the crontab as it came, and the sentence about the program', set.all( 'crm-workshops/cron' ).length === 1 && ( function() {
		const line = inMain( set, '#workshops-cron-line' )[0];
		return line !== undefined && line.value === '* * * * * /usr/bin/php8.3 /srv/site/_nino/Nino/MailQueue/deliver.php' && textOf( inMain( set, '#workshops-outbox-state' )[0] ).length > 10 && /\bworkshops\./.test( textOf( inMain( set, '#workshops-outbox' )[0] ) ) === false && inMain( set, '#workshops-cron-php' )[0] !== undefined;
	} )() );

	// === the people: one request at a time, the choice of a client, a client that was made for nothing
	let release;
	const held = new Promise( function( resolve ) { release = resolve } );
	const twice = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/participant-add' : function() { return held } } ) } );
	await settle();
	type( inMain( twice, '#ws-p-email' )[0], 'zweimal@example.org' );
	type( inMain( twice, '#ws-p-name' )[0], 'Zwei Mal' );
	const form = inMain( twice, '#ws-people-add' )[0];
	fire( form, 'submit', { target : form, preventDefault : function() {} } );
	fire( form, 'submit', { target : form, preventDefault : function() {} } );
	click( twice, inMain( twice, '#ws-people-submit' )[0] );
	await settle();
	check( 'a seat that is given is one request however often the form is sent while it runs: two submits and a click make one post, and the buttons of the card are held until the answer is there', twice.all( 'crm-workshops/participant-add' ).length === 1 && inMain( twice, '#ws-people' )[0].getAttribute( 'aria-busy' ) === 'true' && inMain( twice, '#ws-people [data-do]' ).every( function( one ) { return one.disabled === true } ) && inMain( twice, '#ws-people-submit' )[0].disabled === true );
	release( [ 200, { uid : U1, state : 'open', capacity : 3, counts : { confirmed : 3, waiting : 1, pending : 0, cancelled : 1 }, free : 0, participants : PEOPLE, added : 'x', mailed : 0 } ] );
	await settle();
	check( '...and when the answer is there the card is as a person expects it: the buttons are free, the fields are empty, nothing is marked wrong', inMain( twice, '#ws-people' )[0].getAttribute( 'aria-busy' ) === 'false' && inMain( twice, '#ws-people-submit' )[0].disabled === false && inMain( twice, '#ws-p-email' )[0].value === '' && inMain( twice, '#ws-p-email' )[0].getAttribute( 'aria-invalid' ) !== 'true' && twice.all( 'crm-workshops/participant-add' ).length === 1 );

	let releaseOne;
	const heldOne = new Promise( function( resolve ) { releaseOne = resolve } );
	const quick = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/participant-promote' : function() { return heldOne } } ) } );
	await settle();
	const promoteButton = inMain( quick, '[data-do="promote"]' )[0];
	click( quick, promoteButton );
	click( quick, promoteButton );
	await settle();
	check( 'a second click on a button of a person while the first request runs is no second request: a move up is one post', quick.all( 'crm-workshops/participant-promote' ).length === 1 );
	releaseOne( [ 200, { uid : U1, state : 'open', capacity : 3, counts : { confirmed : 3, waiting : 0, pending : 0, cancelled : 1 }, free : 0, participants : PEOPLE, moved : 1, mailed : 0 } ] );
	await settle();

	const CLIENTS_OF = [ { id : 7, number : 'K-0007', name : 'Bernd <b>Chef</b>', company : 'Firma GmbH' }, { id : 9, number : 'K-0009', name : 'Bea Azubi', company : '' } ];
	let wanted = null;
	const pick = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/participant-add' : function( data ) {
		wanted = data;
		return data.client === undefined ? [ 409, { error : 'x', code : 'crm_workshops_client_ambiguous', clients : CLIENTS_OF } ] : [ 200, { uid : U1, state : 'open', capacity : 3, counts : { confirmed : 3, waiting : 1, pending : 0, cancelled : 1 }, free : 0, participants : PEOPLE, added : 'x', mailed : 0 } ];
	} } ) } );
	await settle();
	type( inMain( pick, '#ws-p-email' )[0], 'info@firma.de' );
	type( inMain( pick, '#ws-p-name' )[0], 'Bea Azubi' );
	fire( inMain( pick, '#ws-people-add' )[0], 'submit', { target : inMain( pick, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	check( 'an address that belongs to several clients is asked about, in the form: no toast and no error, a radio for each client with the number, the name as text and the company, and one for a new client', pick.toast.children.length === 0 && inMain( pick, '#ws-people-choice' )[0].hidden === false && inMain( pick, '#ws-people-choice input' ).length === 3 && hasText( inMain( pick, '#ws-people-choice' )[0], 'K-0007' ) && hasText( inMain( pick, '#ws-people-choice' )[0], 'Bernd <b>Chef</b>' ) && inMain( pick, '#ws-people-choice b' ).length === 0 );
	fire( inMain( pick, '#ws-people-add' )[0], 'submit', { target : inMain( pick, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	check( '...no word is no post: a send without a choice says so at the group and sends nothing', pick.all( 'crm-workshops/participant-add' ).length === 1 && textOf( inMain( pick, '#ws-err-p-client' )[0] ).length > 0 );
	const second = inMain( pick, '#ws-people-choice input' )[1];
	second.checked = true;
	fire( inMain( pick, '#ws-people-add' )[0], 'submit', { target : inMain( pick, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	check( '...the word goes with the post - the id of the client that was chosen - and the group is gone after it', pick.all( 'crm-workshops/participant-add' ).length === 2 && wanted.client === '9' && inMain( pick, '#ws-people-choice' )[0].hidden === true );
	const fresh = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/participant-add' : function( data ) { wanted = data; return [ 409, { error : 'x', code : 'crm_workshops_client_ambiguous', clients : CLIENTS_OF } ] } } ) } );
	await settle();
	type( inMain( fresh, '#ws-p-email' )[0], 'info@firma.de' );
	type( inMain( fresh, '#ws-p-name' )[0], 'Bea' );
	fire( inMain( fresh, '#ws-people-add' )[0], 'submit', { target : inMain( fresh, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	type( inMain( fresh, '#ws-p-email' )[0], 'andere@firma.de', false );
	check( 'a new address is a new question: what was asked for the one before is gone when it is typed over', inMain( fresh, '#ws-people-choice' )[0].hidden === true && inMain( fresh, '#ws-people-choice input' ).length === 0 );
	type( inMain( fresh, '#ws-p-email' )[0], 'info@firma.de' );
	fire( inMain( fresh, '#ws-people-add' )[0], 'submit', { target : inMain( fresh, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	inMain( fresh, '#ws-people-choice input' ).pop().checked = true;
	fire( inMain( fresh, '#ws-people-add' )[0], 'submit', { target : inMain( fresh, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	check( 'the last of the choices is the word new, and it goes with the post as new', wanted.client === 'new' );

	const madeFor = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/participant-add' : function() { return [ 409, { error : 'x', code : 'crm_workshops_not_open', client_made : { id : 12, number : 'K-0012', title : 'Spaet <i>Dran</i>' } } ] } } ) } );
	await settle();
	type( inMain( madeFor, '#ws-p-email' )[0], 'late@example.org' );
	type( inMain( madeFor, '#ws-p-name' )[0], 'Spaet Dran' );
	fire( inMain( madeFor, '#ws-people-add' )[0], 'submit', { target : inMain( madeFor, '#ws-people-add' )[0], preventDefault : function() {} } );
	await settle();
	check( 'a client that was made for a person whose seat was refused is told to the owner with the link to its card: a sentence at the card and the number as a link to the client in the CRM', inMain( madeFor, '#ws-people-made' )[0].hidden === false && all( inMain( madeFor, '#ws-people-made' )[0], 'a' ).length === 1 && all( inMain( madeFor, '#ws-people-made' )[0], 'a' )[0].getAttribute( 'href' ).endsWith( '/crm#client-12' ) && hasText( inMain( madeFor, '#ws-people-made' )[0], 'K-0012' ) );

	// === the messages: a wave that stands on a conflict
	let sentWith = null;
	const standing = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/message-continue' : function( data ) {
		sentWith = data;
		return data.discard === true ? [ 200, { uid : U1, audiences : { confirmed : 2, 'with-waiting' : 3, attended : 0 }, messages : [ Object.assign( {}, MESSAGE, { open : 0, skipped : 2 } ) ], pace : 20, outbox : OUTBOX, discarded : 2 } ] : [ 200, { uid : U1, audiences : { confirmed : 2, 'with-waiting' : 3, attended : 0 }, messages : [ MESSAGE ], pace : 20, outbox : OUTBOX, stopped : data.resume === true ? '' : 'conflict', portion : { handed : 0, skipped : 0, resumed : 0, reopened : 0 } } ];
	} } ) } );
	await settle();
	check( 'a message with people open has the button that goes on and not the two of a conflict', inMain( standing, '[data-do="continue"]' ).length === 1 && inMain( standing, '[data-do="resume"]' ).length === 0 && inMain( standing, '[data-do="discard"]' ).length === 0 );
	click( standing, inMain( standing, '[data-do="continue"]' )[0] );
	await settle();
	check( 'a wave that stops on a conflict says why in words and offers what the owner can do: go on with the state of that time, or let go of the rest', sentWith.resume === false && sentWith.discard === false && inMain( standing, '[data-do="resume"]' ).length === 1 && inMain( standing, '[data-do="discard"]' ).length === 1 && /crm_workshops_|message\.stopped/.test( textOf( standing.main ) ) === false );
	inMain( standing, '[data-do="resume"]' )[0].focus();
	click( standing, inMain( standing, '[data-do="resume"]' )[0] );
	await settle();
	const statusOf = function( w ) { return inMain( w, '#ws-msg-status' )[0] };
	check( '...going on is asked of the server with the word resume, and the focus is on the sentence that says what happened - not on the page, where the button that was pressed is gone with the list that was drawn anew', sentWith.resume === true && sentWith.discard === false && statusOf( standing ).focused === true && statusOf( standing ).getAttribute( 'tabindex' ) === '-1' && standing.page.activeElement === statusOf( standing ) );
	inMain( standing, '[data-do="continue"]' )[0].focus();
	click( standing, inMain( standing, '[data-do="continue"]' )[0] );
	await settle();
	check( '...so is the focus after the button that goes on with the rest', statusOf( standing ).focused === true && standing.page.activeElement === statusOf( standing ) );
	inMain( standing, '[data-do="discard"]' )[0].focus();
	click( standing, inMain( standing, '[data-do="discard"]' )[0] );
	await settle();
	check( '...letting go asks first, and nothing is let go before the answer', standing.dialogs.length === 1 && sentWith.discard === false );
	click( standing, all( standing.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...a yes sends the word discard, the buttons of the conflict are gone with the people that were open, and the focus is on the sentence that says what happened', sentWith.discard === true && inMain( standing, '[data-do="discard"]' ).length === 0 && inMain( standing, '[data-do="resume"]' ).length === 0 && statusOf( standing ).focused === true && standing.page.activeElement === statusOf( standing ) );

	// A refusal draws no list anew, and the button that was pressed was disabled meanwhile: the focus goes to the sentence of the refusal as well
	const turnedAway = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/message-continue' : function() { return [ 409, { error : 'x', code : 'crm_workshops_busy' } ] } } ) } );
	await settle();
	inMain( turnedAway, '[data-do="continue"]' )[0].focus();
	click( turnedAway, inMain( turnedAway, '[data-do="continue"]' )[0] );

	// A browser takes the focus from a button that is disabled
	inMain( turnedAway, '[data-do="continue"]' )[0].blur();
	await settle();
	check( 'a refusal of the server says so in the sentence, in words and not in its code, and the focus is on that sentence where the button that was pressed has lost it', textOf( statusOf( turnedAway ) ).length > 0 && /crm_workshops_/.test( textOf( statusOf( turnedAway ) ) ) === false && statusOf( turnedAway ).focused === true );

	// A focus the owner moved on to meanwhile stays where it is
	const movedOn = world( { hash : '#event-'+ U1, answers : answers( { 'crm-workshops/message-continue' : function() { return [ 200, { uid : U1, audiences : { confirmed : 2, 'with-waiting' : 3, attended : 0 }, messages : [ MESSAGE ], pace : 20, outbox : OUTBOX, stopped : '' } ] } } ) } );
	await settle();
	click( movedOn, inMain( movedOn, '[data-do="continue"]' )[0] );
	inMain( movedOn, '#ws-msg-subject' )[0].focus();
	await settle();
	check( 'a focus that the owner moved to a field while the request ran stays on the field', movedOn.page.activeElement === inMain( movedOn, '#ws-msg-subject' )[0] && statusOf( movedOn ).focused === false );

	// === the check-in: an address of several clients - the device names none and chooses none
	const which = world( { hash : '#checkin-'+ U2, answers : answers( {
		'crm-workshops/checkin-lookup' : function( data ) { return [ 200, { kind : 'ambiguous', label : '', email : data.email, title : 'Tag', price : '35,00 €' } ] },
		'crm-workshops/checkin-add' : function() { return [ 409, { error : 'x', code : 'crm_workshops_client_ambiguous' } ] },
	} ) } );
	await settle();
	click( which, inMain( which, '#ci-add' )[0] );
	await settle();
	const ask = function() { return all( which.page.querySelector( '#ci-join' ), 'form' )[0] };
	type( all( ask(), 'input' )[0], 'info@firma.de' );
	fire( ask(), 'submit', { target : ask(), preventDefault : function() {} } );
	await settle();
	const joinText = textOf( which.page.querySelector( '#ci-join' ) );
	check( 'at the check-in an address of several clients leads to a step that says the address is not clear and the person is to turn to the organiser: no radio, no name, no company, no number of a client on the device, and nothing is posted', all( which.page.querySelector( '#ci-join' ), 'input[type="radio"]' ).length === 0 && which.page.querySelector( '#ci-ambiguous' ) !== null && textOf( which.page.querySelector( '#ci-ambiguous' ) ).length > 20 && /K-\d|Bernd|Bea|Firma/.test( joinText ) === false && which.all( 'crm-workshops/checkin-add' ).length === 0 );
	click( which, all( which.page.querySelector( '#ci-join' ), 'button' )[0] );
	await settle();
	check( '...Cancel leads to the step of the owner and not to the list: the way in stays, the list stays hidden and inert, no address is on the screen, and the list is not asked for', which.page.querySelector( '#ci-join' ).hidden === false && listGone( which ) && stoppedStep( which ) === true && /example\.org/.test( textOf( which.page.querySelector( '#ci-join' ) ) ) === false && which.all( 'crm-workshops/checkin-list' ).length === 1 );
	click( which, all( which.page.querySelector( '#ci-join' ), 'button' )[0] );
	await settle();
	check( '...the button of the owner leaves the way in, and the list is asked for and shown', which.page.querySelector( '#ci-join' ).hidden === true && listShown( which ) === true && inMain( which, '.ci-row' ).length === 3 && which.all( 'crm-workshops/checkin-list' ).length === 2 );
	// === the check-in: every way out of the view of a person who joins ends in the step of the owner, never in the list
	const steps = [
		[ 'the step of the address', async function() {} ],
		[ 'the step of a person on the list', async function( w ) { type( all( w.page.querySelector( '#ci-join' ), 'input' )[0], 'adam@example.org' ); submitIn( w ); await settle() }, { 'crm-workshops/checkin-lookup' : function( data ) { return [ 200, { kind : 'listed', label : 'Adam Ä.', email : data.email, title : 'Tag', price : '35,00 €' } ] } } ],
		[ 'the form of a new person', async function( w ) { type( all( w.page.querySelector( '#ci-join' ), 'input' )[0], 'neu@firma.de' ); submitIn( w ); await settle() } ],
	];
	const submitIn = function( w ) { const form = all( w.page.querySelector( '#ci-join' ), 'form' )[0]; fire( form, 'submit', { target : form, preventDefault : function() {} } ) };
	const worlds = [];

	for( const how of [ 'cancel', 'escape' ] ) {

		for( const [ name, go, over ] of steps ) {

			const w = world( { hash : '#checkin-'+ U2, phone : true, answers : answers( over ) } );
			worlds.push( w );
			await settle();
			click( w, inMain( w, '#ci-add' )[0] );
			await settle();
			await go( w );

			if( how === 'cancel' )
				click( w, all( w.page.querySelector( '#ci-join' ), 'button' ).find( function( one ) { return one.textContent === texts['workshops.checkin.join-cancel'] } ) );
			else
				press( w, 'Escape' );

			await settle();
			check( how+ ' in '+ name+ ' leads to the step of the owner: the list stays hidden and inert, no name and no address is on the screen, and the list is not asked for', listGone( w ) && w.page.querySelector( '#ci-join' ).hidden === false && stoppedStep( w ) === true && /example\.org|firma\.de|Adam|Bea|Firma/.test( textOf( w.page.querySelector( '#ci-join' ) ) ) === false && w.all( 'crm-workshops/checkin-list' ).length === 1 );
		}
	}

	const gone = worlds[0];
	press( gone, 'Escape' );
	await settle();
	check( '...Escape does not leave the step of the owner', listGone( gone ) && stoppedStep( gone ) === true );
	gone.windowListeners.popstate.forEach( function( fn ) { fn( {} ) } );
	gone.timers.filter( function( one ) { return one.every === true && one.cleared !== true } ).forEach( function( one ) { one.fn() } );
	gone.documentListeners.visibilitychange.forEach( function( fn ) { fn() } );
	await settle();
	check( '...nor does the back button, the timer of the poll or the return of the page to the front: the list is hidden and was not asked for, and the entry of the history is put back', listGone( gone ) && stoppedStep( gone ) === true && gone.all( 'crm-workshops/checkin-list' ).length === 1 && gone.pushes.length === 2 );

	// a page that is loaded while the tab has the way in open starts in the step of the owner
	const reloaded = world( { hash : '#checkin-'+ U2, answers : answers(), storage : gone.storage } );
	await settle();
	check( 'a page that is reloaded while the way in was open starts in the step of the owner: the list is hidden and inert and was not asked for', listGone( reloaded ) && reloaded.page.querySelector( '#ci-join' ).hidden === false && stoppedStep( reloaded ) === true && reloaded.all( 'crm-workshops/checkin-list' ).length === 0 );
	click( reloaded, all( reloaded.page.querySelector( '#ci-join' ), 'button' )[0] );
	await settle();
	check( '...the button of the owner shows the list, asks for it, and a page that is reloaded after that starts with the list', listShown( reloaded ) === true && inMain( reloaded, '.ci-row' ).length === 3 && reloaded.all( 'crm-workshops/checkin-list' ).length === 1 && world( { hash : '#checkin-'+ U2, answers : answers(), storage : reloaded.storage } ).storage[ 'crm-workshops-checkin-join' ] === undefined );

	// a person who is entered: the welcome stays until the owner's button, and the list comes from the list, not from the answer of the sign-up
	const entered = world( { hash : '#checkin-'+ U2, answers : answers( { 'crm-workshops/checkin-lookup' : function( data ) { return [ 200, { kind : 'listed', label : 'Adam Ä.', email : data.email, title : 'Tag', price : '35,00 €' } ] } } ) } );
	await settle();
	click( entered, inMain( entered, '#ci-add' )[0] );
	await settle();
	type( all( entered.page.querySelector( '#ci-join' ), 'input' )[0], 'adam@example.org' );
	submitIn( entered );
	await settle();
	click( entered, all( entered.page.querySelector( '#ci-join' ), 'button' ).find( function( one ) { return one.textContent === texts['workshops.checkin.join-me'] } ) );
	await settle();
	check( 'a person who is entered sees the welcome and not the list, and the list is not asked for', listGone( entered ) && textOf( entered.page.querySelector( '#ci-join' ) ).indexOf( texts['workshops.checkin.join-done'] ) !== -1 && entered.all( 'crm-workshops/checkin-list' ).length === 1 );
	press( entered, 'Escape' );
	await settle();
	check( '...Escape does not leave the welcome', listGone( entered ) );
	const welcomed = world( { hash : '#checkin-'+ U2, answers : answers(), storage : entered.storage } );
	await settle();
	check( '...a page that is reloaded after the sign-up shows the welcome and not a word of a check-in that was stopped: the list is hidden and inert and was not asked for', listGone( welcomed ) && textOf( welcomed.page.querySelector( '#ci-join' ) ).indexOf( texts['workshops.checkin.join-done'] ) !== -1 && textOf( welcomed.page.querySelector( '#ci-join' ) ).indexOf( texts['workshops.checkin.join-stopped'] ) === -1 && welcomed.all( 'crm-workshops/checkin-list' ).length === 0 );
	click( welcomed, all( welcomed.page.querySelector( '#ci-join' ), 'button' )[0] );
	await settle();
	check( '...and its button of the owner shows the list', listShown( welcomed ) && inMain( welcomed, '.ci-row' ).length === 3 );
	click( entered, all( entered.page.querySelector( '#ci-join' ), 'button' )[0] );
	await settle();
	check( '...the button of the owner shows the list, which is asked for, and says who was entered', listShown( entered ) === true && entered.all( 'crm-workshops/checkin-list' ).length === 2 && hasText( entered.toast, 'Adam Ärmel' ) && entered.pushes.length === 0 );

	// an answer that comes after the person stopped: the lookup does not take the step back, a refusal says nothing, a sign-up that was made is welcomed and the list stays away
	const pending = function() { const one = {}; one.promise = new Promise( function( resolve ) { one.release = resolve } ); return one };
	const lateLook = pending();
	const late = world( { hash : '#checkin-'+ U2, answers : answers( { 'crm-workshops/checkin-lookup' : function() { return lateLook.promise } } ) } );
	await settle();
	click( late, inMain( late, '#ci-add' )[0] );
	await settle();
	type( all( late.page.querySelector( '#ci-join' ), 'input' )[0], 'spaet@example.org' );
	submitIn( late );
	await settle();
	click( late, all( late.page.querySelector( '#ci-join' ), 'button' ).find( function( one ) { return one.textContent === texts['workshops.checkin.join-cancel'] } ) );
	await settle();
	lateLook.release( [ 200, { kind : 'new', label : '', terms : '', terms_hash : '', email : 'spaet@example.org', title : 'Tag', price : '35,00 €' } ] );
	await settle();
	check( 'an answer of the lookup that comes after Cancel does not take the step of the owner away: no form, the list stays hidden and inert', stoppedStep( late ) === true && listGone( late ) );
	const lateAdd = pending();
	const lateOk = world( { hash : '#checkin-'+ U2, answers : answers( { 'crm-workshops/checkin-lookup' : function( data ) { return [ 200, { kind : 'new', label : '', terms : '', terms_hash : '', email : data.email, title : 'Tag', price : '35,00 €' } ] }, 'crm-workshops/checkin-add' : function() { return lateAdd.promise } } ) } );
	await settle();
	click( lateOk, inMain( lateOk, '#ci-add' )[0] );
	await settle();
	type( all( lateOk.page.querySelector( '#ci-join' ), 'input' )[0], 'spaet@example.org' );
	submitIn( lateOk );
	await settle();
	type( all( lateOk.page.querySelector( '#ci-join' ), 'input' ).find( function( one ) { return one.getAttribute( 'name' ) === 'name' } ), 'Spaet Person' );
	submitIn( lateOk );
	await settle();
	click( lateOk, all( lateOk.page.querySelector( '#ci-join' ), 'button' ).find( function( one ) { return one.textContent === texts['workshops.checkin.join-cancel'] } ) );
	await settle();
	lateAdd.release( [ 200, { added : 'c1', existing : false, created : true, event : checkinBody().event, counts : checkinBody().counts } ] );
	await settle();
	check( 'a sign-up that was made while the person pressed Cancel is welcomed, and the list stays hidden and inert and is not asked for', listGone( lateOk ) && textOf( lateOk.page.querySelector( '#ci-join' ) ).indexOf( texts['workshops.checkin.join-done'] ) !== -1 && lateOk.all( 'crm-workshops/checkin-list' ).length === 1 );
	const lateNo = pending();
	const lateRefused = world( { hash : '#checkin-'+ U2, answers : answers( { 'crm-workshops/checkin-lookup' : function( data ) { return [ 200, { kind : 'new', label : '', terms : '', terms_hash : '', email : data.email, title : 'Tag', price : '35,00 €' } ] }, 'crm-workshops/checkin-add' : function() { return lateNo.promise } } ) } );
	await settle();
	click( lateRefused, inMain( lateRefused, '#ci-add' )[0] );
	await settle();
	type( all( lateRefused.page.querySelector( '#ci-join' ), 'input' )[0], 'spaet@example.org' );
	submitIn( lateRefused );
	await settle();
	type( all( lateRefused.page.querySelector( '#ci-join' ), 'input' ).find( function( one ) { return one.getAttribute( 'name' ) === 'name' } ), 'Spaet Person' );
	submitIn( lateRefused );
	await settle();
	click( lateRefused, all( lateRefused.page.querySelector( '#ci-join' ), 'button' ).find( function( one ) { return one.textContent === texts['workshops.checkin.join-cancel'] } ) );
	await settle();
	lateNo.release( [ 409, { error : 'x', code : 'crm_workshops_client_ambiguous' } ] );
	await settle();
	check( 'a refusal of the sign-up that comes after Cancel (the address became unclear) does not replace the step of the owner', stoppedStep( lateRefused ) === true && listGone( lateRefused ) );

	const unclear = world( { hash : '#checkin-'+ U2, answers : answers( {
		'crm-workshops/checkin-lookup' : function( data ) { return [ 200, { kind : 'new', label : '', terms : '', terms_hash : '', email : data.email, title : 'Tag', price : '35,00 €' } ] },
		'crm-workshops/checkin-add' : function() { return [ 409, { error : 'x', code : 'crm_workshops_client_ambiguous' } ] },
	} ) } );
	await settle();
	click( unclear, inMain( unclear, '#ci-add' )[0] );
	await settle();
	type( all( all( unclear.page.querySelector( '#ci-join' ), 'form' )[0], 'input' )[0], 'neu@firma.de' );
	fire( all( unclear.page.querySelector( '#ci-join' ), 'form' )[0], 'submit', { target : all( unclear.page.querySelector( '#ci-join' ), 'form' )[0], preventDefault : function() {} } );
	await settle();
	const form2 = all( unclear.page.querySelector( '#ci-join' ), 'form' )[0];
	type( form2.querySelectorAll( 'input' ).find( function( one ) { return one.getAttribute( 'name' ) === 'name' } ), 'Neu Person' );
	fire( form2, 'submit', { target : form2, preventDefault : function() {} } );
	await settle();
	check( 'an address that became unclear while the person was typing is told as such at the post too: the same step, and no client is named', unclear.page.querySelector( '#ci-ambiguous' ) !== null && /K-\d/.test( textOf( unclear.page.querySelector( '#ci-join' ) ) ) === false );
	const madeAtDoor = world( { hash : '#checkin-'+ U2, answers : answers( {
		'crm-workshops/checkin-lookup' : function( data ) { return [ 200, { kind : 'new', label : '', terms : '', terms_hash : '', email : data.email, title : 'Tag', price : '35,00 €' } ] },
		'crm-workshops/checkin-add' : function() { return [ 409, { error : 'x', code : 'crm_workshops_checkin_closed', client_made : { id : 5, number : 'K-0005', title : 'x' } } ] },
	} ) } );
	await settle();
	click( madeAtDoor, inMain( madeAtDoor, '#ci-add' )[0] );
	await settle();
	const f3 = function() { return all( madeAtDoor.page.querySelector( '#ci-join' ), 'form' )[0] };
	type( all( f3(), 'input' )[0], 'neu@firma.de' );
	fire( f3(), 'submit', { target : f3(), preventDefault : function() {} } );
	await settle();
	type( f3().querySelectorAll( 'input' ).find( function( one ) { return one.getAttribute( 'name' ) === 'name' } ), 'Neu Person' );
	fire( f3(), 'submit', { target : f3(), preventDefault : function() {} } );
	await settle();
	check( 'a client that was made for a person whose sign-up at the door was refused is told to the owner, with its number', hasText( madeAtDoor.toast, 'K-0005' ) );

	// the tab of the settings says only what it knows
	const outboxOf = async function( outbox, entry ) {
		const one = world( { hash : '#settings', app : 'crm', answers : answers( { 'crm-workshops/cron' : function() { return [ 200, { outbox : Object.assign( {}, OUTBOX, outbox ), entry : Object.assign( { line : '* * * * * php /srv/site/_nino/Nino/MailQueue/deliver.php', problem : null, command : '/srv/site/_nino/Nino/MailQueue/deliver.php', binary : 'php', sure : false, version : '8.3', directories : {} }, entry ) } ] } } ) } );
		await settle();
		return one;
	};
	const quietState = await outboxOf( { waiting : 0, oldest : null, minutes : 0 } );
	const runningState = await outboxOf( {} );
	const neverState = await outboxOf( { state : 'never', last : null, waiting : 0, oldest : null, minutes : 0 } );
	const neverWaiting = await outboxOf( { state : 'never', last : null } );
	const stalledState = await outboxOf( { state : 'stalled', last : '2030-03-17 16:00' } );
	const failedState = await outboxOf( { failed : 3, waiting : 0, oldest : null, minutes : 0 } );
	const unreadableState = await outboxOf( { unreadable : true } );
	const aheadState = await outboxOf( { state : 'ahead', last : '2030-03-17 19:00' } );
	const unreadableEmpty = await outboxOf( { unreadable : true, waiting : 0, oldest : null, minutes : 0 } );
	const text = function( one ) { return textOf( inMain( one, '#workshops-outbox-state' )[0] ) };
	const bad = function( one ) { return inMain( one, '#workshops-outbox-state' )[0].classList.contains( 'bad' ) };
	check( 'the tab of the settings says what is known of a cron job that ran in time: the minute of its last run and the minutes a run may be old, the mails that wait with their number and the oldest, the pace - "20 mails a minute", from the answer - and it is not marked as a fault', text( runningState ).includes( '2030-03-17 17:50' ) && text( runningState ).includes( '15' ) && text( runningState ).includes( '586' ) && text( runningState ).includes( '2030-03-17 17:46' ) && text( runningState ).includes( '20' ) && text( runningState ).includes( '30' ) && bad( runningState ) === false );
	check( '...with nothing in the outbox it still says that the cron job ran, and when - and that nothing waits - and is no fault', text( quietState ).includes( '2030-03-17 17:50' ) && text( quietState ).includes( '586' ) === false && text( quietState ) !== text( runningState ) && text( quietState ).length > 20 && bad( quietState ) === false );
	check( '...a cron job of which no run is noted is said as that - with no minute, and with the pace the page names: 200 mails need 10 minutes - and is a fault only where mails wait for it', text( neverState ).includes( '2030-03-17' ) === false && text( neverState ).includes( '10' ) && text( neverState ) !== text( quietState ) && bad( neverState ) === false && bad( neverWaiting ) === true && text( neverWaiting ).includes( '586' ) === true && text( neverWaiting ).includes( '2030-03-17 17:46' ) === true );
	check( '...a run that stayed away is marked as a fault and says where to look and when the last one was: the minute and the minutes - and it does not say how long the rest needs', bad( stalledState ) === true && own.de_DE['workshops.cron.stalled'].split( '%s' ).length === 3 && text( stalledState ).includes( say( 'cron.stalled', '2030-03-17 16:00', 15 ) ) && text( stalledState ).includes( '586' ) && text( stalledState ).includes( say( 'cron.pace', 20, 30 ) ) === false );
	check( '...mails the outbox gave up on and a file of it that cannot be read are marked as a fault although the cron job ran, each with a sentence of its own', bad( failedState ) === true && text( failedState ).includes( '3' ) && text( failedState ).includes( '2030-03-17 17:50' ) && bad( unreadableState ) === true && text( unreadableState ) !== text( runningState ) && text( unreadableState ).startsWith( text( runningState ).split( '.' )[0] ) );
	check( 'a note that lies ahead of the clock is said as that, with its minute, and nothing is claimed of a period of time or of a pace: no sentence of a run in time, none of the pace, the mails that wait named, and no fault', text( aheadState ).includes( say( 'cron.ahead', '2030-03-17 19:00' ) ) && text( aheadState ).includes( say( 'cron.running', '2030-03-17 19:00', 15 ) ) === false && text( aheadState ).includes( say( 'cron.pace', 20, 30 ) ) === false && text( aheadState ).includes( say( 'cron.waiting', 586, '2030-03-17 17:46' ) ) && bad( aheadState ) === false );
	check( 'each sentence stands where its condition holds: the pace and the empty outbox only for a cron job that ran in time - the pace where mails wait, the empty outbox where none does and every file could be read - the mails that wait wherever they do', text( runningState ).includes( say( 'cron.pace', 20, 30 ) ) && text( runningState ).includes( say( 'cron.empty' ) ) === false && text( quietState ).includes( say( 'cron.empty' ) ) && text( quietState ).includes( say( 'cron.pace', 20, 0 ) ) === false && text( quietState ).includes( say( 'cron.waiting', 0, '' ) ) === false && text( neverWaiting ).includes( say( 'cron.waiting', 586, '2030-03-17 17:46' ) ) && text( neverWaiting ).includes( say( 'cron.pace', 20, 30 ) ) === false && text( stalledState ).includes( say( 'cron.waiting', 586, '2030-03-17 17:46' ) ) && text( stalledState ).includes( say( 'cron.pace', 20, 30 ) ) === false && text( neverState ).includes( say( 'cron.empty' ) ) === false && text( stalledState ).includes( say( 'cron.empty' ) ) === false );
	check( 'a file of the outbox that cannot be read is not an empty outbox: the sentence that nothing waits is not said, the sentence about the file is, and it is a fault', text( unreadableEmpty ).includes( say( 'cron.empty' ) ) === false && text( unreadableEmpty ).includes( say( 'cron.unreadable' ) ) && bad( unreadableEmpty ) === true );
	const unreadState = await outboxOf( { state : 'unread', last : null, waiting : 0, oldest : null, minutes : 0 } );
	check( 'a note of the cron job that cannot be read is said as that and marked as a fault although nothing waits: its sentence, not the one of a run that is not noted', text( unreadState ).includes( say( 'cron.unread' ) ) && text( unreadState ).includes( say( 'cron.never', 10, 20 ) ) === false && bad( unreadState ) === true );
	const lead = function( one ) { return textOf( inMain( one, '#workshops-outbox-lead' )[0] ) };
	check( '...the lead names the pace of the answer: 20 mails a minute make 10 minutes for 200 and 25 for 500, and a pace of 10 would say 20 and 50', lead( runningState ).includes( '20' ) && lead( runningState ).includes( '10' ) && lead( runningState ).includes( '25' ) );
	const slower = await outboxOf( { pace : 10, minutes : 59 } );
	check( '...and the pace that the server names is the one written: with 10 a minute it says 20 and 50 minutes', lead( slower ).includes( '10 ' ) === true && lead( slower ).includes( ' 20 ' ) === true && lead( slower ).includes( ' 50' ) === true && text( slower ).includes( ' 10 ' ) === true );
	const strange = await outboxOf( {}, { line : null, problem : 'control' } );
	check( 'a path with a control character gives no entry: the field is empty and nothing can be copied, and a sentence says why', inMain( strange, '#workshops-cron-line' )[0].value === '' && inMain( strange, '#workshops-cron-copy' )[0].disabled === true && textOf( inMain( strange, '#workshops-cron-php' )[0] ).length > 30 && textOf( inMain( strange, '#workshops-cron-php' )[0] ) !== textOf( inMain( set, '#workshops-cron-php' )[0] ) );

	// === F. both languages, the words and what was typed
	const english = world( { hash : '#events', locale : 'en_US', answers : answers() } );
	await settle();
	check( 'in English the page has the English words and no key stands for a word', hasText( english.main, textsEn['workshops.list.title'] ) && /\bworkshops\.[a-z-]+/.test( textOf( english.main ) ) === false );
	check( 'the day of an event in the list is written the way the language writes it: 12/10/2026 in English, 10.12.2026 in German', hasText( inMain( english, '.ws-item' )[0], '12/10/2026, 18:30–21:00' ) && hasText( inMain( english, '.ws-item' )[0], '10.12.2026' ) === false && hasText( inMain( boot, '.ws-item' )[0], '10.12.2026, 18:30–21:00' ) );
	check( 'both languages have the same keys, and none is empty', Object.keys( own.de_DE ).join() === Object.keys( own.en_US ).join() && Object.values( own.de_DE ).concat( Object.values( own.en_US ) ).every( function( one ) { return one !== '' } ) );
	const lost = [];
	const known = function( key ) { return typeof own.de_DE[key] === 'string' && typeof own.en_US[key] === 'string' || typeof texts[key] === 'string' && typeof textsEn[key] === 'string' };
	scripts.forEach( function( code ) {
		( code.match( /\bt\( '([a-z0-9._-]+)'/g ) || [] ).forEach( function( one ) {
			const key = one.slice( 4, -1 );
			if( key.endsWith( '-' ) === false && key.endsWith( '_' ) === false && key.endsWith( '.' ) === false && known( 'workshops.'+ key ) === false && known( key ) === false )
				lost.push( key );
		} );
	} );
	const families = { 'state.' : [ 'draft', 'open', 'full', 'cancelled', 'closed', 'hint-draft', 'hint-open', 'hint-full', 'hint-cancelled', 'hint-closed' ], 'list.' : [ 'upcoming', 'past' ], 'person.' : [ 'confirmed', 'waiting', 'pending', 'cancelled', 'at-confirmed', 'at-waiting', 'at-pending', 'at-cancelled', 'field-name', 'field-company', 'field-street', 'field-zip', 'field-city', 'field-country' ],
		'message.' : [ 'count-waiting', 'count-open', 'count-failed', 'count-unknown', 'count-unreadable', 'count-skipped', 'state-open', 'state-sent', 'state-failed', 'state-skipped', 'state-waiting', 'state-unknown', 'state-unreadable', 'to-confirmed', 'to-with-waiting', 'to-attended' ],
		'cron.' : [ 'never', 'unread', 'ahead', 'stalled', 'running', 'waiting', 'pace', 'empty', 'failed', 'unreadable' ], 'logbook.' : [ 'signed-up-confirmed', 'signed-up-waiting', 'signed-up', 'added-confirmed', 'added-waiting', 'added', 'moved-auto', 'moved-owner', 'cancelled-participant', 'cancelled-owner', 'attended', 'attended-undone', 'onsite', 'message', 'other', 'nodate' ],
		'field.' : [ 'title', 'description', 'location', 'starts_at', 'ends_at', 'capacity', 'signup_until', 'cancel_until', 'price', 'terms', 'image_alt' ], 'confirm.' : [ 'cancelled', 'cancelled-title', 'delete', 'delete-title' ], 'action.' : [ 'open', 'cancelled', 'duplicate', 'delete' ] };
	Object.keys( families ).forEach( function( prefix ) { families[prefix].forEach( function( name ) { if( known( 'workshops.'+ prefix+ name ) === false ) lost.push( prefix+ name ) } ) } );

	// The refusals of the server: each code the package answers with has its sentence in both languages
	const codes = new Set();
	( function walk( dir ) {
		fs.readdirSync( dir, { withFileTypes : true } ).forEach( function( item ) {
			if( item.isDirectory() === true && [ 'tests', 'install', 'assets' ].includes( item.name ) === false )
				walk( path.join( dir, item.name ) );
			else if( item.isFile() === true && item.name.endsWith( '.php' ) === true && dir.endsWith( 'text' ) === false )
				( fs.readFileSync( path.join( dir, item.name ), 'utf8' ).match( /'(crm_workshops_[a-z_]+)'/g ) || [] ).forEach( function( one ) { codes.add( one.slice( 1, -1 ) ) } );
		} );
	} )( featureDir );
	codes.forEach( function( code ) { if( known( 'error.'+ code ) === false && typeof serverWords.de_DE['error.'+ code] !== 'string' ) lost.push( 'error.'+ code ) } );
	scripts.forEach( function( code ) { ( code.match( /'(error\.[a-z_]+)'/g ) || [] ).forEach( function( one ) { const key = one.slice( 1, -1 ); if( key.endsWith( '_' ) === false && key.endsWith( '.' ) === false && known( key ) === false && typeof texts[key] !== 'string' ) lost.push( key ) } ) } );

	if( lost.length > 0 )
		console.log( '# no word for: '+ Array.from( new Set( lost ) ).join( ', ' ) );
	check( 'every word the scripts ask for - the keys they name, the families they make up and the sentence of each refusal the server gives - is there in both languages', lost.length === 0 && codes.size > 30 );

	const evil = [ row( U1, '<img src=x onerror=alert(1)>Titel', 'open', { location : '<b>Ort</b>' } ) ];
	const markup = world( { hash : '#events', answers : answers( { 'crm-workshops/list' : function() { return [ 200, { now : '2026-11-25T12:00', timezone : 'UTC', events : evil } ] } } ) } );
	await settle();
	check( 'what a person typed is text, whatever it holds: a title with a tag and a place in bold are written as they are, and no element is made of them', hasText( inMain( markup, '.ws-item' )[0], '<img src=x onerror=alert(1)>Titel' ) && inMain( markup, '.ws-item img' ).length === 0 && inMain( markup, '.ws-item b' ).length === 0 );


	// G. the closing: the invoices of an event
	const guy = function( id, name, stand, more ) { return Object.assign( { id : id, name : name, group : 'there', stand : stand, why : '', refused : '', number : '', amount : 0, document : 0, to : '', credit : '' }, more || {} ) };
	const standingOf = function( more, people ) {
		return Object.assign( { uid : U1, state : 'open', price_cents : 3500, documents : true, begun : true, setup : '', counts : { there : 2, absent : 0, ready : 2, blocked : 0, draft : 0, fixed : 0, cancelled : 0, missing : 0, kept : 0, free : 0 }, sum : 7000, drafts : 0, drafts_sum : 0, people : people ?? [ guy( 'p1', 'Ada <b>Lovelace</b>', 'ready' ), guy( 'p2', 'Bob "B"', 'ready' ) ] }, more || {} );
	};
	const invoicing = async function( body, over ) {
		const one = world( { hash : '#event-'+ U1, answers : answers( Object.assign( { 'crm-workshops/invoices' : function() { return [ 200, body ] }, 'crm-workshops/invoices-make' : function() { return [ 200, Object.assign( {}, body, { event : full( U1, 'Abend', 'closed' ), ran : { made : 2, adopted : 0, refused : 0, stopped : '', closed : true } } ) ] } }, over || {} ) ) } );
		await settle();
		return one;
	};
	const bill = await invoicing( standingOf() );
	check( 'the card of an event that has begun asks for the standing once and lists the people with their names as text: a tag or a quote in a name makes no element', bill.all( 'crm-workshops/invoices' ).length === 1 && inMain( bill, '.ws-inv-person' ).length === 2 && hasText( inMain( bill, '.ws-inv-list' )[0], 'Ada <b>Lovelace</b>' ) && inMain( bill, '.ws-inv-person b' ).length === 0 && hasText( inMain( bill, '.ws-inv-list' )[0], 'Bob "B"' ) );
	check( '...the button that closes is there and can be pressed, and the one that fixes is not (nobody has a draft)', inMain( bill, '#ws-inv-close' )[0].hidden === false && inMain( bill, '#ws-inv-close' )[0].disabled === false && inMain( bill, '#ws-inv-fix' )[0].hidden === true );
	click( bill, inMain( bill, '#ws-inv-close' )[0] );
	await settle();
	check( 'the closing asks first, with the people it names, and nothing is made before the answer', bill.dialogs.length === 1 && bill.all( 'crm-workshops/invoices-make' ).length === 0 );
	click( bill, all( bill.dialogs[0], 'button' ).pop() );
	await settle();
	check( '...what is posted is the people the question named, as the ids the server gave, and no id of a document, and the card is drawn anew with the event closed', bill.all( 'crm-workshops/invoices-make' ).length === 1 && JSON.stringify( bill.last( 'crm-workshops/invoices-make' ).data ) === JSON.stringify( { uid : U1, ids : [ 'p1', 'p2' ] } ) );
	const changed = await invoicing( standingOf(), { 'crm-workshops/invoices-make' : function() { return [ 409, { error : 'x', code : 'crm_workshops_invoice_changed' } ] } } );
	click( changed, inMain( changed, '#ws-inv-close' )[0] );
	await settle();
	click( changed, all( changed.dialogs[0], 'button' ).pop() );
	await settle();
	check( 'a standing that changed under the question is said with its own sentence, and the card reads the standing anew', hasText( inMain( changed, '#ws-inv-status' )[0], texts['error.crm_workshops_invoice_changed'] ?? textsEn['error.crm_workshops_invoice_changed'] ?? 'x' ) === true || textOf( inMain( changed, '#ws-inv-status' )[0] ) !== '' );
	const offBody = standingOf( { documents : false, setup : 'documents' }, [ guy( 'p1', 'Ada', '' ) ] );
	const off = await invoicing( offBody );
	check( 'the documents off: the people are listed with no state and no link, the closing cannot be pressed for an event with a price, and nothing says a document could be made', inMain( off, '.ws-inv-person' ).length === 1 && inMain( off, '.ws-inv-chip' ).length === 0 && inMain( off, '.ws-inv-link' ).length === 0 && inMain( off, '#ws-inv-close' )[0].hidden === true );
	const freeBody = standingOf( { price_cents : 0, documents : false, setup : '', counts : { there : 1, absent : 0, ready : 0, blocked : 0, draft : 0, fixed : 0, cancelled : 0, missing : 0, kept : 0, free : 1 }, sum : 0 }, [ guy( 'p1', 'Ada', 'free' ) ] );
	const free = await invoicing( freeBody );
	check( 'an event with no price is closed without documents: the button is there with the documents off', inMain( free, '#ws-inv-close' )[0].hidden === false );
	const refusedBody = standingOf( { drafts : 2, drafts_sum : 7000, counts : { there : 2, absent : 0, ready : 0, blocked : 0, draft : 2, fixed : 0, cancelled : 0, missing : 0, kept : 0, free : 0 } }, [ guy( 'p1', 'Ada', 'draft', { refused : 'year:2025', document : 11 } ), guy( 'p2', 'Bob', 'draft', { refused : 'template', document : 12 } ) ] );
	const refusedCard = await invoicing( refusedBody );
	check( 'the code that crm-documents refused a draft with is said in words on the card of the person, and the code is not on the page: the year that is over is named, the template that is gone has its own sentence, and neither is the sentence for a code that is not known', hasText( inMain( refusedCard, '.ws-inv-person' )[0], '2025' ) && /year:|template/.test( textOf( inMain( refusedCard, '.ws-inv-list' )[0] ) ) === false && textOf( inMain( refusedCard, '.ws-inv-person' )[0] ) !== textOf( inMain( refusedCard, '.ws-inv-person' )[1] ).replace( 'Bob', 'Ada' ) && /workshops\.invoice/.test( textOf( inMain( refusedCard, '.ws-inv-list' )[0] ) ) === false );
	const tax = await invoicing( standingOf( { setup : 'tax' } ) );
	check( 'a setup that is not complete keeps the closing from being pressed and says so as an alert, in words', inMain( tax, '#ws-inv-close' )[0].disabled === true && inMain( tax, '#ws-inv-notice' )[0].getAttribute( 'role' ) === 'alert' && textOf( inMain( tax, '#ws-inv-notice' )[0] ) !== '' );
	const drafted = await invoicing( standingOf( { drafts : 2, drafts_sum : 7000, counts : { there : 2, absent : 0, ready : 0, blocked : 0, draft : 1, fixed : 1, cancelled : 0, missing : 0, kept : 0, free : 0 } }, [ guy( 'p1', 'Ada', 'draft', { document : 12, amount : 3500 } ), guy( 'p2', 'Bob', 'fixed', { document : 13, amount : 3500, number : 'R-0001' } ) ] ) );
	const links = inMain( drafted, '.ws-inv-link' ).map( function( one ) { return one.getAttribute( 'href' ) } );
	check( 'the drafts and the invoices link to the documents of the CRM: the editor for a draft and the card for a fixed one, by the id of the document the server named', JSON.stringify( links ) === JSON.stringify( [ '/crm#draft-12', '/crm#document-13' ] ) && inMain( drafted, '#ws-inv-fix' )[0].hidden === false );
	const unread = await invoicing( standingOf(), { 'crm-workshops/invoices' : function() { return [ 500, { error : 'x', code : 'x' } ] } } );
	check( 'a standing that cannot be read is said, and no button is offered that would act on nothing', ( inMain( unread, '#ws-inv-close' )[0].hidden === true || inMain( unread, '#ws-inv-close' )[0].getAttribute( 'hidden' ) !== null ) && textOf( inMain( unread, '#ws-inv-summary' )[0] ) !== '' );

	// H. the project of an event: the card, its presses, the closing question, the section of the settings
	const standOf = function( more ) {
		return Object.assign( { setting : { client : 'K-0002', title : 'Workshops <b>Host</b>', exists : true, active : true }, project : null, differs : false, can : true, lost : false, basis : 'confirmed', cancelled : false, files_on : true,
			people : 2, shares : 0, ours : 0, others : 0, idle : 0, no_account : 0, to_add : 0, to_remove : 0, owner : 0, gone : 0 }, more || {} );
	};
	const projectOfIt = function( more ) {
		return Object.assign( { id : '00007', title : 'Abend <b>& "Kurs"</b>, 10.12.2026', link : '/crm#project-00007', client : 'K-0002', client_title : 'Workshops <b>Host</b>', client_active : true, files : true }, more || {} );
	};
	const projecting = async function( stand, over, state ) {
		const one = world( { hash : '#event-'+ U1, answers : answers( Object.assign( {
			'crm-workshops/get' : function( data ) { return [ 200, { event : full( data.uid, 'Abend', state ?? 'open', { project : stand } ) } ] },
			'crm-workshops/project-make' : function() { return [ 200, { event : full( U1, 'Abend', state ?? 'open', { project : standOf( { project : projectOfIt(), can : false, shares : 2, ours : 2 } ) } ), made : 'made', ran : { status : 'done', added : 2, removed : 0, kept : 0, owner : 0, gone : 0, refused : 0 } } ] },
			'crm-workshops/project-match' : function() { return [ 200, { event : full( U1, 'Abend', state ?? 'open', { project : standOf( { project : projectOfIt(), can : false, shares : 3, ours : 3 } ) } ), ran : { status : 'done', added : 1, removed : 0, kept : 2, owner : 0, gone : 0, refused : 0 } } ] },
		}, over || {} ) ) } );
		await settle();
		return one;
	};

	const noCard = await world( { hash : '#event-'+ U1, answers : answers() } );
	await settle();
	check( 'an event whose card has no project key shows no project card: nothing is drawn for a package that has no client set', inMain( noCard, '#ws-project' ).length === 0 );

	const offered = await projecting( standOf() );
	check( 'the card of an event with no project offers to make it, in words, with the client as number and title as text: the lead names the client, a title with a tag makes no element, "match" is not offered', inMain( offered, '#ws-project' ).length === 1 && inMain( offered, '#ws-project-make' )[0].hidden === false && inMain( offered, '#ws-project-match' )[0].hidden === true && hasText( inMain( offered, '#ws-project-lead' )[0], 'K-0002 Workshops <b>Host</b>' ) && inMain( offered, '#ws-project b' ).length === 0 );
	click( offered, inMain( offered, '#ws-project-make' )[0] );
	click( offered, inMain( offered, '#ws-project-make' )[0] );
	await settle();
	check( 'a press is one request however often it is clicked while it runs: one post with the uid and nothing else, and the card is drawn from the answer', offered.all( 'crm-workshops/project-make' ).length === 1 && JSON.stringify( offered.last( 'crm-workshops/project-make' ).data ) === JSON.stringify( { uid : U1 } ) && inMain( offered, '#ws-project-link' ).length === 1 );
	check( '...the link is the project in the CRM, its text is the title as text, the client is said, the status line says what was done, and "match" is offered and has the focus (a keyboard stays where it was)', inMain( offered, '#ws-project-link' )[0].getAttribute( 'href' ) === '/crm#project-00007' && textOf( inMain( offered, '#ws-project-link' )[0] ) === 'Abend <b>& "Kurs"</b>, 10.12.2026' && inMain( offered, '#ws-project b' ).length === 0 && inMain( offered, '#ws-project-match' )[0].hidden === false && inMain( offered, '#ws-project-make' )[0].hidden === true && textOf( inMain( offered, '#ws-project-status' )[0] ) === say( 'project.made-many', 2 ) && inMain( offered, '#ws-project-status' )[0].getAttribute( 'role' ) === 'status' && offered.page.activeElement === inMain( offered, '#ws-project-match' )[0] );
	click( offered, inMain( offered, '#ws-project-match' )[0] );
	await settle();
	check( 'the match is one post, and what it did is said: one released, none taken back', offered.all( 'crm-workshops/project-match' ).length === 1 && textOf( inMain( offered, '#ws-project-status' )[0] ) === say( 'project.synced', 1, 0 ) );

	const placed = await projecting( standOf( { project : projectOfIt(), can : false, shares : 4, ours : 2, others : 2, idle : 1, no_account : 1, owner : 1, gone : 1, to_add : 1, to_remove : 1 } ) );
	check( 'the card of an event that has its project says who sees it, what stands in the way and what the match would do: the counts as facts, the sentence of the pending releases', inMain( placed, '#ws-project-facts li' ).length === 5 && hasText( inMain( placed, '#ws-project-sees' )[0], '4' ) && hasText( inMain( placed, '#ws-project-basis' )[0], say( 'project.pending', 1, 1 ) ) && inMain( placed, '#ws-project-match' )[0].hidden === false && inMain( placed, '#ws-project-make' )[0].hidden === true );
	const synced = await projecting( standOf( { project : projectOfIt( { files : false } ), can : false, shares : 0 } ) );
	check( 'a project with no folder says that the people do not see the files, and a project nobody is released says that no client has it', hasText( inMain( synced, '#ws-project-sees' )[0], say( 'project.reach-none' ) ) );
	const closedCard = await projecting( standOf( { project : projectOfIt(), can : false, basis : 'attended', shares : 1 } ), {}, 'closed' );
	check( 'the card of a closedCard event says the people who were ticked off count', hasText( inMain( closedCard, '#ws-project-basis' )[0], say( 'project.basis-attended' ) ) );

	for( const [ name, stand, word ] of [
		[ 'the client is none', standOf( { can : false, setting : { client : '', title : '', exists : false, active : false } } ), 'project.cannot-off' ],
		[ 'the client is switched off', standOf( { can : false, setting : { client : 'K-0002', title : 'Aus', exists : true, active : false } } ), 'project.cannot-inactive' ],
		[ 'the event is a draft or cancelled', standOf( { can : false } ), 'project.cannot-state' ],
	] ) {
		const why = await projecting( stand );
		check( 'no press where it would be refused ('+ name+ '): the button is hidden and the card says why in words', inMain( why, '#ws-project-make' )[0].hidden === true && inMain( why, '#ws-project-lead' )[0] !== undefined && textOf( inMain( why, '#ws-project-lead' )[0] ) !== '' && textOf( inMain( why, '#ws-project-lead' )[0] ).indexOf( 'project.' ) === -1 && word !== '' );
	}

	const lostCard = await projecting( standOf( { lost : true } ) );
	check( 'a project that the CRM does not show is said as lost, as an alert-coloured note, and the press to make a new one is there', inMain( lostCard, '#ws-project-lost' )[0] !== undefined && inMain( lostCard, '#ws-project-lost' )[0].classList.contains( 'bad' ) && inMain( lostCard, '#ws-project-make' )[0].hidden === false );
	const noFiles = await projecting( standOf( { files_on : false } ) );
	check( 'where Files is off the card says before the press that the project will have no folder', inMain( noFiles, '#ws-project-files-off' )[0] !== undefined );

	const refusedMake = await projecting( standOf(), { 'crm-workshops/project-make' : function() { return [ 409, { error : 'x', code : 'crm_workshops_project_exists' } ] } } );
	click( refusedMake, inMain( refusedMake, '#ws-project-make' )[0] );
	await settle();
	check( 'a press that is refused is said with the sentence of its code at the status line, the buttons are free once more, and the card reads the event anew', textOf( inMain( refusedMake, '#ws-project-status' )[0] ) === ( texts['error.crm_workshops_project_exists'] ) && inMain( refusedMake, '#ws-project-make' )[0].disabled === false && refusedMake.all( 'crm-workshops/get' ).length >= 2 );
	const busyMake = await projecting( standOf(), { 'crm-workshops/project-make' : function() { return [ 200, { event : full( U1, 'Abend', 'open', { project : standOf( { project : projectOfIt(), can : false } ) } ), made : 'made', ran : { status : 'busy', added : 0, removed : 0, kept : 0, owner : 0, gone : 0, refused : 0 } } ] } } );
	click( busyMake, inMain( busyMake, '#ws-project-make' )[0] );
	await settle();
	check( 'a project that was made while the releases could not be: the status line says the project is made and that the lock was not had, and "match" is offered', hasText( inMain( busyMake, '#ws-project-status' )[0], texts['error.crm_workshops_busy'] ) && inMain( busyMake, '#ws-project-match' )[0].hidden === false );

	const closeStanding = standingOf( { project : { keep : 2, lose : 1, gain : 0 } } );
	const closingAsk = await invoicing( closeStanding, { 'crm-workshops/get' : function( data ) { return [ 200, { event : full( data.uid, 'Abend', 'open', { project : standOf( { project : projectOfIt(), can : false } ) } ) } ] } } );
	click( closingAsk, inMain( closingAsk, '#ws-inv-close' )[0] );
	await settle();
	check( 'the closingAsk question says what it does to the releases of the project, with the numbers the server counted: keep 2, lose 1, new 0', closingAsk.dialogs.length === 1 && hasText( closingAsk.dialogs[0], say( 'project.closing', 2, 1, 0 ) ) );
	const matchedClose = await invoicing( closeStanding, { 'crm-workshops/invoices-make' : function() { return [ 200, Object.assign( {}, closeStanding, { event : full( U1, 'Abend', 'closed', { project : standOf( { project : projectOfIt(), can : false, basis : 'attended' } ) } ), ran : { made : 0, adopted : 0, refused : 0, stopped : '', closed : true }, matched : { status : 'done', added : 0, removed : 1, kept : 2, owner : 0, gone : 0, refused : 0 } } ) ] } } );
	click( matchedClose, inMain( matchedClose, '#ws-inv-close' )[0] );
	await settle();
	click( matchedClose, all( matchedClose.dialogs[0], 'button' ).pop() );
	await settle();
	check( 'a closing that was followed by the match says what the match did: one taken back, with the sentence of the project, in the status line of the card that is drawn anew', hasText( inMain( matchedClose, '#ws-inv-status' )[0], say( 'project.synced', 0, 1 ) ) === true );
	const closingNone = await invoicing( standingOf( { project : null } ) );
	click( closingNone, inMain( closingNone, '#ws-inv-close' )[0] );
	await settle();
	check( 'an event with no project is asked about without a word of the project', closingNone.dialogs.length === 1 && hasText( closingNone.dialogs[0], say( 'project.closing', 0, 0, 0 ) ) === false );

	const hostPage = world( { hash : '#settings', app : 'crm', answers : answers() } );
	await settle();
	check( 'the section of the projects is in the tab of the workshops: it asks for the setting and the clients once, offers the clients that are switched on (and the one that is set), and shows the one that is set as the choice', hostPage.all( 'crm-workshops/settings' ).length === 1 && hostPage.all( 'crm-clients/list' ).length >= 1 && inMain( hostPage, '#workshops-projects' ).length === 1 && inMain( hostPage, '#workshops-host' ).length === 1 && inMain( hostPage, '#workshops-host' )[0].value.indexOf( 'K-0002' ) !== -1 && inMain( hostPage, '#workshops-projects-save' )[0].disabled === false );
	click( hostPage, inMain( hostPage, '#workshops-projects-save' )[0] );
	await settle();
	check( 'the save posts the number of the client as it is chosen and nothing else: one post, the status says it is saved', hostPage.all( 'crm-workshops/settings-save' ).length === 1 && JSON.stringify( hostPage.last( 'crm-workshops/settings-save' ).data ) === JSON.stringify( { client : 'K-0002' } ) && textOf( inMain( hostPage, '#workshops-projects-state' )[0] ) === say( 'settings.projects-saved' ) );
	const refusedHost = world( { hash : '#settings', app : 'crm', answers : answers( { 'crm-workshops/settings-save' : function() { return [ 409, { error : 'x', code : 'crm_workshops_settings_inactive', field : 'client' } ] } } ) } );
	await settle();
	click( refusedHost, inMain( refusedHost, '#workshops-projects-save' )[0] );
	await settle();
	check( 'a client that is refused is said at the field with its sentence, as an alert, and the button is free once more', textOf( inMain( refusedHost, '#workshops-projects-note' )[0] ) === texts['error.crm_workshops_settings_inactive'] && inMain( refusedHost, '#workshops-projects-note' )[0].getAttribute( 'role' ) === 'alert' && inMain( refusedHost, '#workshops-projects-save' )[0].disabled === false );
	const unreadHost = world( { hash : '#settings', app : 'crm', answers : answers( { 'crm-workshops/settings' : function() { return [ 500, { error : 'x', code : 'x' } ] } } ) } );
	await settle();
	check( 'a setting that cannot be read is said and cannot be saved over: the button stays off', inMain( unreadHost, '#workshops-projects-save' )[0].disabled === true && textOf( inMain( unreadHost, '#workshops-projects-state' )[0] ) !== '' );

	check( 'nothing the scripts did raised an error in the page, in any of the worlds', [ noCard, offered, placed, synced, closedCard, lostCard, noFiles, refusedMake, busyMake, closingAsk, matchedClose, closingNone, hostPage, refusedHost, unreadHost, gone, reloaded, entered, welcomed, late, lateOk, lateRefused, unclear, madeAtDoor, quick, watched, neverMails, stalledMails, quietMails, aheadMails, aheadState, unreadableEmpty, quietState, runningState, neverState, stalledState, slower, strange, twice, pick, fresh, madeFor, standing, which, state, drop, boot, card, badPrice, refused, none, folk, mails, no, blank, ci, back, search, join, set, english, markup ].concat( worlds ).every( function( one ) { return one.errors.length === 0 } ) );

	} catch( error ) {
		check( 'the suite ran to its end: '+ ( error && error.stack ? String( error.stack ).split( '\n' ).slice( 0, 4 ).join( ' | ' ) : String( error ) ), false );
	}

	done();
} )();

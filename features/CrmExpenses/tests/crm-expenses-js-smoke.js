/**
 *	Nino features
 *	crm-expenses-js-smoke.js		What the script of the package crm-expenses does on the surface of the CRM, over the stand-in of the kernel's tests/harness.js: the real files of the surface (Crm/Surface/assets), the real script of the
 *									package, the real words of both, the answers of the actions as the server of the package gives them (their shapes are those the PHP suite pins).
 *
 *									A. the script: it compiles, builds no markup from data and names only what the core declares for a package
 *									B. the money: the rules of the server in the browser - tests/money-cases.json
 *									C. the places it docks to: the page and the rail for an account that is allowed and none for one that is not, the line of the test phase
 *									D. the list: the three tabs and their requests, the sums of the server, the division of the rail, the search, the year, the pages, the rows - and the card of the income statement of the year under it: the figures of the server, the fold,
 *									   the notes, the state of the handover, the question before a handover is recorded and the chip of what changed since it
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
const RULES = path.relative( root, path.join( featureDir, 'Surface/assets/crm-expenses-files.js' ) );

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
	const uploads = [];
	const drawn = [];
	const decoded = [];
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

		// A canvas draws nothing here and says what it was asked: its size, the ground, the picture and, at toBlob, the type and the quality; the copy it makes is the size the test gives
		if( tag === 'canvas' ) {
			const record = { size : null, calls : [] };
			el.getContext = function() {
				return {
					fillRect : function() { record.calls.push( 'fillRect' ) },
					drawImage : function() { record.calls.push( 'drawImage' ) },
					set fillStyle( value ) { record.ground = value },
					set imageSmoothingQuality( value ) { record.smoothing = value },
				};
			};
			el.toBlob = function( done, type, quality ) {
				drawn.push( Object.assign( record, { width : el.width, height : el.height, type : type, quality : quality } ) );
				done( opts.copy === null ? null : { size : opts.copy ?? 150000, type : type, copy : true } );
			};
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
		document : page,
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
			this.append = function( name, value, filename ) { fields.push( [ name, value, filename ] ) };
			this.filename = function( name ) { const one = fields.find( function( field ) { return field[0] === name } ); return one === undefined ? null : one[2] };
			this.get = function( name ) { const one = fields.find( function( field ) { return field[0] === name } ); return one === undefined ? null : one[1] };
		},
		// The request of a file: one object that keeps what the page sent (the url, the token, the fields) and answers as the test says - an answer may be a promise the test keeps back; progress is said once, halfway, before the answer
		XMLHttpRequest : function XMLHttpRequest() {

			const request = this;
			const heard = {};
			const upload = {};

			request.headers = {};
			request.upload = { addEventListener : function( name, fn ) { ( upload[name] = upload[name] || [] ).push( fn ) } };
			request.addEventListener = function( name, fn ) { ( heard[name] = heard[name] || [] ).push( fn ) };
			request.open = function( method, url ) { request.method = method; request.url = url };
			request.setRequestHeader = function( name, value ) { request.headers[name] = value };
			request.send = function( form ) {

				const action = form.get( 'action' );
				const data = JSON.parse( form.get( 'data' ) );
				const file = form.get( 'file' );
				const answer = typeof opts.answers[action] === 'function' ? opts.answers[action]( data, file ) : [ 404, { error : 'no answer in the test for '+ action, code : 'action' } ];
				const call = { method : request.method, url : request.url, headers : request.headers, action : action, data : data, file : file, name : form.filename( 'file' ), request : request };

				uploads.push( call );

				// The file is half way while the answer is awaited
				Promise.resolve().then( function() { ( upload.progress || [] ).forEach( function( fn ) { fn( { lengthComputable : true, loaded : 50, total : 100 } ) } ) } );

				Promise.resolve( answer ).then( function( given ) {

					if( given === 'offline' ) {
						( heard.error || [] ).forEach( function( fn ) { fn() } );
						return;
					}

					request.status = given[0];
					request.responseText = typeof given[1] === 'string' ? given[1] : JSON.stringify( given[1] );
					( heard.load || [] ).forEach( function( fn ) { fn() } );
				} );
			};
		},
		createImageBitmap : opts.bitmap === undefined ? undefined : function( file, options ) {

			decoded.push( [ file, options ] );

			// A browser that does not know the option refuses a call that names it
			if( opts.strictOption === true && options !== undefined )
				return Promise.reject( new TypeError( 'unknown option' ) );

			return opts.bitmap === null ? Promise.reject( new Error( 'cannot decode' ) ) : Promise.resolve( Object.assign( { close : function() {} }, opts.bitmap ) );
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

	// The rules of the files are the second script of the package and load before the page's one, as the package registers them
	load( RULES, context );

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
		queries : queries, local : local, uploads : uploads, drawn : drawn, decoded : decoded,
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

const LIMIT = 2031616;
const PART = { allowed : true, today : DAY, categories : CATEGORIES, years : [ 2026, 2025 ], recent : { expense : [ 'it', 'supplies' ], income : [] }, pdf : true, zip : true, receipts : { bytes : LIMIT, max : 5 } };
const DIVS = [ { key : 'alpha', title : 'Alpha Title', order : 10 }, { key : 'beta', title : 'Beta Title', order : 20 } ];

const entry = function( id, over ) {
	return Object.assign( { id : id, number : 'B2026-'+ String( id ).padStart( 4, '0' ), kind : 'expense', paid_on : '2026-11-20', receipt_date : '', year : 2026, amount : 1250, category : 'supplies', share : 100, party : 'Büroland GmbH', subject : 'Paper',
		reference : '', foreign_service : 0, division : '', note : '', state : 'active', version : 1, files : [], created : '2026-11-20T10:00:00Z', updated : '2026-11-20T10:00:00Z' }, over || {} );
};

const LISTED = [ 'id', 'number', 'kind', 'paid_on', 'year', 'amount', 'category', 'share', 'party', 'subject', 'division', 'state', 'version' ];
const rowOf = function( one ) {
	const row = {};
	LISTED.forEach( function( name ) { row[name] = one[name] } );
	row.files = one.files.length;
	row.since = one.since ?? '';
	return row;
};

// The figures of the year as crm-expenses/year gives them: worked out by hand, and not the sums of the rows of the list - 119000 + 25000 of income, 1250 + 70 % of 8740 = 6118 of expenses
const FIGURES = {
	year : 2026,
	invoices : [ { number : 'INV-2026-001', paid_at : '2026-01-20', date : '2026-01-15', client_title : 'Kunde A', gross : 119000, state : 'paid', division : '' } ],
	credits : [ { number : 'CR-2026-001', date : '2026-05-06', client_title : 'Kunde A', gross : -35700, state : 'sent', division : '' } ],
	income : { invoices : { count : 1, amount : 119000 }, categories : { income : { count : 1, amount : 25000, counted : 25000 } }, total : { count : 2, amount : 144000, counted : 144000 } },
	expenses : { categories : { supplies : { count : 1, amount : 1250, counted : 1250 }, hospitality : { count : 1, amount : 8740, counted : 6118 } }, total : { count : 2, amount : 9990, counted : 7368 } },
	result : 136632,
	assets : { list : [ { id : 5, number : 'B2026-0005', paid_on : '2026-10-02', party : 'Notebook Shop', subject : 'Notebook', amount : 129900 } ], sum : 129900 },
	foreign : { count : 1, sum : 4000 },
	missing : [ { id : 1, number : 'B2026-0001' }, { id : 4, number : 'B2026-0004' } ],
	shifted : [ { id : 3, number : 'B2026-0003', paid_on : '2027-01-03', year : 2026 } ],
	handover : null,
	count : 5,
	since : { new : 0, changed : 0, voided : 0 },
};
const HANDOVER = { id : 7, year : 2026, at : '2026-12-20T10:00:00Z', by : 'books@example.org', entries : 31, income : 144000, expenses : 7368 };
const figuresOf = function( over ) { return JSON.parse( JSON.stringify( Object.assign( {}, FIGURES, over || {} ) ) ) };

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
				return one.year === Number( data.year ) && ( data.kind === undefined || one.kind === data.kind ) && ( data.state === undefined || one.state === data.state ) && ( data.division === undefined || one.division === data.division ) && ( data.since === undefined || ( one.since ?? '' ) !== '' )
					&& ( data.q === undefined || ( one.party+ ' '+ one.subject+ ' '+ one.number ).toLowerCase().includes( data.q.toLowerCase() ) );
			} ).map( rowOf );

			return ok( { rows : rows, sums : { expenses : 7777, income : 3333, count : rows.length } } );
		},
		'crm-expenses/year' : function( data ) { return ok( figuresOf( { year : Number( data.year ), count : kept.filter( function( one ) { return one.year === Number( data.year ) } ).length } ) ) },
		'crm-expenses/handover' : function( data ) { return ok( { handover : Object.assign( {}, HANDOVER, { year : Number( data.year ) } ) } ) },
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
	check( 'it posts to the actions of the package and to no other', ( code.match( /'(crm|crm-[a-z]+)\/[a-z-]+'/g ) || [] ).every( function( name ) { return /^'crm-expenses\/(list|get|save|delete|restore|duplicate|suggest|file-add|file-remove|year|handover)'$/.test( name ) } ) );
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
	check( 'the list has a row for each entry of the tab, the newest as the server sends it, each with a link to its entry', inMain( w, '#expenses-list tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '1,4,5' && inMain( w, '#expenses-list tbody tr' ).every( function( node ) { return node.querySelectorAll( 'a' ).length === 1 } )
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

	check( 'a tab is opened with no request: the rows and the sum are the ones of its answer, and the number of an income is its sum of the server', w.all( 'crm-expenses/list' ).length === 3 && inMain( w, '#expenses-list tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '2'
		&& textOf( inMain( w, '#sum' )[0] ) === money( 3333 ) && hasText( inMain( w, 'tfoot' )[0], texts['exp.sum-income'] ) && inMain( w, '.btn.primary' )[0].getAttribute( 'href' ) === '#expense-new-income' );

	click( w, inMain( w, '#expenses-tabs button' )[2] );
	await settle();

	check( 'the cancelled entries have no sum - they count for nothing -, say what a cancelled entry is, and show of which kind each is', inMain( w, '#sum' ).length === 0 && inMain( w, '#expenses-list tfoot' ).length === 0 && hasText( inMain( w, '#expenses-notes' )[0], texts['exp.note-void'] )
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
		&& inMain( w2, '#expenses-list tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '1' && inMain( w2, '#q' )[0].value === 'Büro ' );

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
		&& inMain( d, '#expenses-list tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '4' && hasText( inMain( d, '#expenses-division' )[0], texts['exp.division-some'] ) );
	select( sw, '' );
	await settle();
	check( 'none is asked for with the empty text, which is the entries that have none - never all of them', d.last( 'crm-expenses/list' ).data.division === '' && 'division' in d.last( 'crm-expenses/list' ).data && inMain( d, '#expenses-list tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '1'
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
	check( 'a long list is in pages of the surface: fifty rows and a button for the next, which shows the rest', inMain( long, '#expenses-list tbody tr' ).length === 50 && inMain( long, '#next' ).length === 1 );
	click( long, inMain( long, '#next' )[0] );
	await settle();
	check( '...the next page is the last row and no other request', inMain( long, '#expenses-list tbody tr' ).length === 1 && long.all( 'crm-expenses/list' ).length === 3 );

	const failing = open( { answers : answers( { 'crm-expenses/list' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } ) } );
	await settle();
	check( 'a list that cannot be read says so, with a button to retry, and no empty list in its place', inMain( failing, '.note.bad' ).length === 1 && inMain( failing, 'table' ).length === 0 );

	// === D2. the card of the income statement of the year
	const y = open();
	await settle();
	const card = inMain( y, '#expenses-euer' )[0];

	check( 'the page asks for the figures of the year of the list once, with the lists, and the card is the last thing on the page, after the notes under the list', y.all( 'crm-expenses/year' ).length === 1 && y.all( 'crm-expenses/year' )[0].data.year === 2026 && card !== undefined && y.main.children[y.main.children.length - 1] === card
		&& y.main.children.indexOf( inMain( y, '#expenses-notes' )[0] ) === y.main.children.indexOf( card ) - 1 && hasText( card, say( 'exp.euer-title', 2026 ) ) );
	check( 'the card has the three figures of the server as tiles - income, expenses and the surplus - and none is the sum of the rows of the list or of the lines under the fold', all( card, '.tile' ).map( function( node ) { return textOf( node.children[0] )+ '|'+ textOf( node.children[1] ) } ).join( ';' )
		=== [ say( 'exp.euer-income' )+ '|'+ money( 144000 ), say( 'exp.euer-expenses' )+ '|'+ money( 7368 ), say( 'exp.euer-result' )+ '|'+ money( 136632 ) ].join( ';' ) && all( card, '.tiles' ).length === 1 );
	const more = inMain( y, 'details#expenses-euer-more' )[0];
	check( 'the categories, the notes and the handover are behind a fold that is closed', more !== undefined && more.open !== true && more.className.indexOf( 'fold' ) !== -1 && more.children[0].tagName === 'SUMMARY' && card.children.indexOf( more ) !== -1 );
	check( 'the fold has a table of the income - the invoices of the CRM, then the categories - and one of the expenses, each category with its count and what it counts for, and the sum: 70 % of 87,40 is 61,18',
		all( more, '#expenses-euer-income tbody tr' ).map( function( node ) { return node.children.map( textOf ).join( '|' ) } ).join( ';' ) === [ [ say( 'exp.euer-invoices' ), '1', money( 119000 ) ], [ texts['cat.income'], '1', money( 25000 ) ] ].map( function( one ) { return one.join( '|' ) } ).join( ';' )
		&& all( more, '#expenses-euer-expenses tbody tr' ).map( function( node ) { return node.children.map( textOf ).join( '|' ) } ).join( ';' ) === [ [ texts['cat.supplies'], '1', money( 1250 ) ], [ texts['cat.hospitality'], '1', money( 6118 ) ] ].map( function( one ) { return one.join( '|' ) } ).join( ';' )
		&& textOf( all( more, '#expenses-euer-expenses tfoot' )[0] ) === say( 'exp.euer-total' )+ '2'+ money( 7368 ) && hasText( more, texts['exp.note-share'] ) );
	const notes = textOf( inMain( y, '#expenses-euer-notes' )[0] );
	check( 'the notes say what has no attachment - with the numbers -, what was bought from abroad, the acquisitions, the entries counted in another year and the credit notes with the sentence of the refund, and nothing of a handover that was not made',
		notes.indexOf( say( 'exp.euer-missing', 2, 'B2026-0001, B2026-0004' ) ) !== -1 && notes.indexOf( say( 'exp.euer-foreign', 1, money( 4000 ) ) ) !== -1 && notes.indexOf( say( 'exp.euer-assets', 1, money( 129900 ) ) ) !== -1 && notes.indexOf( say( 'exp.euer-shifted', 1, 'B2026-0003' ) ) !== -1
		&& notes.indexOf( say( 'exp.euer-credits', 1 ) ) !== -1 && notes.indexOf( texts['exp.euer-no-invoices'] ) === -1 && notes.indexOf( say( 'exp.euer-since', 0, 0, 0 ) ) === -1 );
	check( 'the state of the handover says there is none, and the card says what it is not: no tax review', textOf( inMain( y, '#expenses-euer-handover' )[0] ) === texts['exp.euer-handover-none'] && hasText( more, texts['exp.euer-disclaimer'] ) );
	check( 'a year that has entries has the button that records the handover, and the card says nothing of a division where none is chosen', inMain( y, '#expenses-euer #expenses-handover' ).length === 1 && textOf( inMain( y, '#expenses-handover' )[0] ) === texts['exp.handover'] && inMain( y, '#expenses-euer-division' ).length === 0 );
	check( 'the files of the year are links in the card to the route that hands them out, for the year of the card: the journal and, where the PDF is on, the overview - and the card has no sentence that the overview is missing', ( function() {
		const journal = inMain( y, '#expenses-euer a#expenses-journal' )[0];
		const overview = inMain( y, '#expenses-euer a#expenses-overview' )[0];

		return journal !== undefined && overview !== undefined && journal.getAttribute( 'href' ) === '/crm/euer/2026.csv' && overview.getAttribute( 'href' ) === '/crm/euer/2026.pdf' && textOf( journal ) === texts['exp.out-csv'] && textOf( overview ) === texts['exp.out-pdf']
			&& texts['exp.out-csv'] !== texts['exp.out-pdf'] && inMain( y, '#expenses-overview-off' ).length === 0;
	} )() );
	check( 'the package for the adviser is a link in the card, the first of the files, to the route for the year of the card, and the card has no sentence that it is missing', ( function() {
		const zip = inMain( y, '#expenses-euer a#expenses-zip' )[0];
		const names = Array.from( zip === undefined ? [] : zip.parentNode.children ).map( function( one ) { return one.id } );

		return zip !== undefined && zip.getAttribute( 'href' ) === '/crm/euer/2026.zip' && textOf( zip ) === texts['exp.out-zip'] && texts['exp.out-zip'] !== '' && names.indexOf( 'expenses-zip' ) === 0 && names.indexOf( 'expenses-journal' ) === 1 && names.indexOf( 'expenses-overview' ) === 2 && inMain( y, '#expenses-zip-off' ).length === 0;
	} )() );
	const noPdf = open( { packages : { 'crm-expenses' : Object.assign( {}, PART, { pdf : false } ) } } );
	await settle();
	check( 'where the PDF is off the card has the journal and the package and says the overview is missing - and that the package has none: no link to it', inMain( noPdf, '#expenses-journal' ).length === 1 && inMain( noPdf, '#expenses-zip' ).length === 1 && inMain( noPdf, '#expenses-overview' ).length === 0
		&& textOf( inMain( noPdf, '#expenses-overview-off' )[0] ) === texts['exp.out-pdf-off-zip'] && texts['exp.out-pdf-off-zip'] !== texts['exp.out-pdf-off'] && inMain( noPdf, '#expenses-zip-off' ).length === 0 );
	const noZip = open( { packages : { 'crm-expenses' : Object.assign( {}, PART, { zip : false } ) } } );
	await settle();
	check( 'where php has no zip extension the card has the journal and the overview, no link to the package, and says the package is missing', inMain( noZip, '#expenses-journal' ).length === 1 && inMain( noZip, '#expenses-overview' ).length === 1 && inMain( noZip, '#expenses-zip' ).length === 0 && textOf( inMain( noZip, '#expenses-zip-off' )[0] ) === texts['exp.out-zip-off'] && texts['exp.out-zip-off'] !== '' );
	const neither = open( { packages : { 'crm-expenses' : Object.assign( {}, PART, { zip : false, pdf : false } ) } } );
	await settle();
	check( 'where there is neither the extension nor the PDF the card says both are missing, the sentence of the overview as it is where there is no package', inMain( neither, '#expenses-journal' ).length === 1 && textOf( inMain( neither, '#expenses-overview-off' )[0] ) === texts['exp.out-pdf-off'] && inMain( neither, '#expenses-zip-off' ).length === 1 );

	// The question: what holds afterwards - nothing is sent before the yes, and a no sends nothing
	click( y, inMain( y, '#expenses-handover' )[0] );
	const asked = y.dialogs[y.dialogs.length - 1];
	check( 'the button asks first, with the year and what holds afterwards - the entries are cancelled and not deleted, the tax year stays, the next export shows the changes, it cannot be taken back - and sends nothing',
		y.dialogs.length === 1 && asked.open === true && hasText( asked, say( 'exp.handover-title', 2026 ) ) && hasText( asked, texts['exp.handover-text'] ) && all( asked, '.btn.danger' ).length === 1 && y.all( 'crm-expenses/handover' ).length === 0 );
	const no = all( asked, '.btn' ).filter( function( node ) { return node.className.indexOf( 'danger' ) === -1 && node.className.indexOf( 'primary' ) === -1 } )[0];
	click( y, no );
	await settle();
	check( 'a no records nothing and leaves the card as it is', y.all( 'crm-expenses/handover' ).length === 0 && y.all( 'crm-expenses/year' ).length === 1 && inMain( y, '#expenses-handover' )[0].disabled !== true );
	click( y, inMain( y, '#expenses-handover' )[0] );
	yes( y );
	await settle();
	check( 'the yes sends the year and nothing more, says it in a toast and reads the page anew - the lists and the figures - so that the state of the handover is the server\'s', y.all( 'crm-expenses/handover' ).length === 1 && JSON.stringify( y.last( 'crm-expenses/handover' ).data ) === '{"year":2026}'
		&& textOf( y.toast ).indexOf( say( 'exp.handed', 2026 ) ) !== -1 && y.all( 'crm-expenses/year' ).length === 2 && y.all( 'crm-expenses/list' ).length === 6 );

	// A year that was handed over: the state with the time, the account, the entries and the two sums, and what stands since it
	const handed = open( { answers : answers( { 'crm-expenses/year' : function() { return [ 200, figuresOf( { handover : HANDOVER, since : { new : 2, changed : 1, voided : 3 } } ) ] } } ) } );
	await settle();
	const state = textOf( inMain( handed, '#expenses-euer-handover' )[0] );
	check( 'the state of a handover says when, by whom, how many entries and the income and the expenses it was made with; the notes say how many are new, changed or cancelled since it',
		state.indexOf( 'books@example.org' ) !== -1 && state.indexOf( '31' ) !== -1 && state.indexOf( money( 144000 ) ) !== -1 && state.indexOf( money( 7368 ) ) !== -1 && state.indexOf( String( 2026 ) ) !== -1 && state !== texts['exp.euer-handover-none']
		&& textOf( inMain( handed, '#expenses-euer-notes' )[0] ).indexOf( say( 'exp.euer-since', 2, 1, 3 ) ) !== -1 );

	// Without the documents the invoices are not there: no line of them, no sum of them, and the note that says so
	const bare = open( { answers : answers( { 'crm-expenses/year' : function() { return [ 200, figuresOf( { invoices : null, credits : null, income : { invoices : null, categories : FIGURES.income.categories, total : { count : 1, amount : 25000, counted : 25000 } } } ) ] } } ) } );
	await settle();
	check( 'where the invoices of the CRM are not there the note says so, the income has no line for them and no tile says they were none', textOf( inMain( bare, '#expenses-euer-notes' )[0] ).indexOf( texts['exp.euer-no-invoices'] ) !== -1 && all( inMain( bare, '#expenses-euer-income' )[0], 'tbody tr' ).length === 1
		&& textOf( all( inMain( bare, '#expenses-euer' )[0], '.tile' )[0] ).indexOf( say( 'exp.euer-income-invoices', 0 ) ) === -1 && all( inMain( bare, '#expenses-euer' )[0], '.tile .h' )[0].textContent === ''
		&& textOf( inMain( bare, '#expenses-euer-notes' )[0] ).indexOf( texts['exp.euer-credits'].split( '%s' )[0] ) === -1 );

	// A year with nothing in it has nothing to hand over
	const nothing = open( { answers : answers( { 'crm-expenses/year' : function() { return [ 200, figuresOf( { count : 0, invoices : [], credits : [], income : { invoices : { count : 0, amount : 0 }, categories : {}, total : { count : 0, amount : 0, counted : 0 } }, expenses : { categories : {}, total : { count : 0, amount : 0, counted : 0 } }, result : 0, assets : { list : [], sum : 0 }, foreign : { count : 0, sum : 0 }, missing : [], shifted : [] } ) ] } } ) } );
	await settle();
	check( 'a year that has no entry and no invoice has no button for the handover and no file to hand over, and notes that say there are none', inMain( nothing, '#expenses-handover' ).length === 0 && inMain( nothing, '#expenses-journal' ).length === 0 && inMain( nothing, '#expenses-overview' ).length === 0 && inMain( nothing, '#expenses-zip' ).length === 0 && inMain( nothing, '#expenses-euer' ).length === 1 && textOf( inMain( nothing, '#expenses-euer-notes' )[0] ) === texts['exp.euer-notes-none']
		&& textOf( all( inMain( nothing, '#expenses-euer' )[0], '.tile' )[2] ).indexOf( money( 0 ) ) !== -1 );

	// The refusal of the server is said in its words, and the button can be used for another try
	const refusedOnce = open( { answers : answers( { 'crm-expenses/handover' : function() { return [ 409, { error : 'x', code : 'crm_expenses_handover_empty', field : 'year' } ] } } ) } );
	await settle();
	click( refusedOnce, inMain( refusedOnce, '#expenses-handover' )[0] );
	yes( refusedOnce );
	await settle();
	check( 'a handover the server refuses is said with the words of its code, and nothing is read anew; the button is there for another try', textOf( refusedOnce.toast ).indexOf( own.de_DE['error.crm_expenses_handover_empty'] ) !== -1 && inMain( refusedOnce, '#expenses-handover' )[0].disabled !== true && refusedOnce.all( 'crm-expenses/year' ).length === 1 );

	// The figures that cannot be read leave the list and say so
	const unreadable = open( { answers : answers( { 'crm-expenses/year' : function() { return [ 500, { error : 'x', code : 'crm_database' } ] } } ) } );
	await settle();
	check( 'figures that cannot be read leave the list as it is: the card says it could not load them, and has no tile and no button', inMain( unreadable, '#expenses-journal' ).length === 0 && inMain( unreadable, '#expenses-overview' ).length === 0 && inMain( unreadable, '#expenses-zip' ).length === 0 && inMain( unreadable, '#expenses-list' ).length === 1 && textOf( inMain( unreadable, '#expenses-euer-failed' )[0] ) === say( 'exp.euer-failed', 2026 )
		&& inMain( unreadable, '#expenses-euer .tile' ).length === 0 && inMain( unreadable, '#expenses-handover' ).length === 0 );

	// The year of the card is the year of the list
	select( inMain( y, '#year' )[0], '2025' );
	await settle();
	check( 'a year chosen in the list is the year of the card: the figures are asked for it, and the two files are those of that year', y.last( 'crm-expenses/year' ).data.year === 2025 && hasText( inMain( y, '#expenses-euer' )[0], say( 'exp.euer-title', 2025 ) )
		&& inMain( y, '#expenses-journal' )[0].getAttribute( 'href' ) === '/crm/euer/2025.csv' && inMain( y, '#expenses-overview' )[0].getAttribute( 'href' ) === '/crm/euer/2025.pdf' && inMain( y, '#expenses-zip' )[0].getAttribute( 'href' ) === '/crm/euer/2025.zip' );

	// A year after the day of the server has the card and its figures, and no button: the server would refuse the handover
	const ahead = open( { packages : { 'crm-expenses' : Object.assign( {}, PART, { years : [ 2028, 2026, 2025 ] } ) }, answers : answers( { 'crm-expenses/year' : function( data ) { return [ 200, figuresOf( { year : Number( data.year ), count : 4 } ) ] } } ) } );
	await settle();
	const before = inMain( ahead, '#expenses-handover' ).length;
	select( inMain( ahead, '#year' )[0], '2028' );
	await settle();
	check( 'for a year after the day of the server the card is there with its figures and has no button for a handover, where the year of the day has one', before === 1 && ahead.last( 'crm-expenses/year' ).data.year === 2028 && inMain( ahead, '#expenses-euer .tile' ).length === 3 && inMain( ahead, '#expenses-handover' ).length === 0 );

	// The card counts every division: where the list is narrowed, the card says it is not
	const dd = open( { divisions : DIVS } );
	await settle();
	check( 'with no division chosen the card says nothing of one', inMain( dd, '#expenses-euer-division' ).length === 0 );
	select( all( dd.divisionHost, 'select' )[0], 'alpha' );
	await settle();
	check( 'a division chosen narrows the list and not the card: the figures are asked for with the year alone and the card says it counts all divisions', 'division' in dd.last( 'crm-expenses/year' ).data === false && textOf( inMain( dd, '#expenses-euer-division' )[0] ) === texts['exp.euer-division'] && hasText( inMain( dd, '#expenses-euer' )[0], money( 136632 ) ) );
	select( all( dd.divisionHost, 'select' )[0], '' );
	await settle();
	check( 'none chosen says it the same: the card counts all of them', 'division' in dd.last( 'crm-expenses/year' ).data === false && inMain( dd, '#expenses-euer-division' ).length === 1 );

	// The chip: what changed since the handover is a filter of the server, and the rows say it with a mark
	const store = [ entry( 1, { since : 'new' } ), entry( 2, { since : 'changed', kind : 'income', category : 'income' } ), entry( 3, { state : 'void', since : 'voided' } ), entry( 4 ) ];
	const sc = open( { answers : answers( { 'crm-expenses/year' : function() { return [ 200, figuresOf( { handover : HANDOVER } ) ] } }, store ) } );
	await settle();
	const chip = inMain( sc, '#expenses-since' )[0];
	check( 'the chip is a button of the toolbar, off at first, and the list is asked for with no since', chip !== undefined && chip.tagName === 'BUTTON' && chip.className.indexOf( 'chip' ) !== -1 && chip.className.indexOf( 'sm' ) !== -1 && chip.getAttribute( 'aria-pressed' ) === 'false' && textOf( chip ) === texts['exp.filter-since']
		&& sc.all( 'crm-expenses/list' ).every( function( call ) { return 'since' in call.data === false } ) && chip.parentNode === inMain( sc, '.toolbar' )[0] );
	check( 'a row that stands as new, changed or cancelled since the handover has the mark with its words and an entry as it was handed over has none', textOf( inMain( sc, 'tr[data-id="1"] .since' )[0] ) === texts['exp.since-new'] && inMain( sc, 'tr[data-id="1"] .since' )[0].title === texts['exp.since-new-title']
		&& inMain( sc, 'tr[data-id="4"] .since' ).length === 0 );
	click( sc, chip );
	await settle();
	const chipAgain = inMain( sc, '#expenses-since' )[0];
	check( 'the chip is on after a press, and asks the server for the entries since the handover in every tab; the rows are those that answer', chipAgain.getAttribute( 'aria-pressed' ) === 'true' && sc.all( 'crm-expenses/list' ).slice( -3 ).every( function( call ) { return call.data.since === 'any' } )
		&& inMain( sc, '#expenses-list tbody tr' ).map( function( node ) { return node.dataset.id } ).join() === '1' );
	click( sc, inMain( sc, '#expenses-tabs button' )[2] );
	check( 'a cancelled entry since the handover has its mark, and one that was changed has another word than one that is new', textOf( inMain( sc, 'tr[data-id="3"] .since' )[0] ) === texts['exp.since-voided'] && texts['exp.since-voided'] !== texts['exp.since-new'] && texts['exp.since-changed'] !== texts['exp.since-new'] );
	click( sc, inMain( sc, '#expenses-since' )[0] );
	await settle();
	check( 'a second press turns it off, and the list is asked for with no since', inMain( sc, '#expenses-since' )[0].getAttribute( 'aria-pressed' ) === 'false' && 'since' in sc.last( 'crm-expenses/list' ).data === false );
	const emptied = open( { answers : answers( { 'crm-expenses/year' : function() { return [ 200, figuresOf( { handover : HANDOVER } ) ] } }, [ entry( 1 ) ] ) } );
	await settle();
	click( emptied, inMain( emptied, '#expenses-since' )[0] );
	await settle();
	check( 'a year with a handover and nothing since says so in the list', hasText( inMain( emptied, 'tbody' )[0], say( 'exp.empty-since', 2026 ) ) );
	const never = open( { answers : answers( {}, [ entry( 1 ) ] ) } );
	await settle();
	click( never, inMain( never, '#expenses-since' )[0] );
	await settle();
	check( 'a year with no handover says that in the list, and not that nothing changed', hasText( inMain( never, 'tbody' )[0], say( 'exp.empty-since-none', 2026 ) ) && hasText( inMain( never, 'tbody' )[0], say( 'exp.empty-since', 2026 ) ) === false );
	check( 'the style sheet has the rules for the ids the card and the chip carry', sheet.indexOf( '#expenses-euer' ) !== -1 && sheet.indexOf( '#expenses-since' ) !== -1 && /#expenses-euer details\.fold\s*>\s*summary/.test( sheet ) === true );

	// === E. the form
	const f = open( { hash : '#expense-new', divisions : DIVS } );
	await settle();
	const order = [ 'amount', 'paid_on', 'party', 'subject', 'category' ];

	check( 'a new expense is a form of its own with the amount first and the focus on it, and the paid day is the day of the browser - not the day of the server', f.all( 'crm-expenses/list' ).length === 0 && inMain( f, '#expense-form' ).length === 1 && inMain( f, '#f-amount' )[0].focused === true
		&& inMain( f, '#f-amount' )[0].getAttribute( 'inputmode' ) === 'decimal' && inMain( f, '#f-paid_on' )[0].type === 'date' && inMain( f, '#f-paid_on' )[0].value === browserDay() );
	check( 'the fields are in the order of use: the attachment, the amount, the day, the name, the description, the category - and the rest is folded', inMain( f, '#expense-form dt label' ).map( function( node ) { return node.getAttribute( 'for' ) } ).slice( 0, 6 ).join() === [ 'files' ].concat( order ).map( function( name ) { return 'f-'+ name } ).join()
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
		&& inMain( income, '#f-category optgroup' ).length === 0 && hasText( inMain( income, '#expense-form dt' )[3], texts['exp.f-party-income'] ) && inMain( income, '#f-foreign_service' ).length === 0 );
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
		&& hasText( inMain( c, '#expense-form dd' )[1], say( 'exp.missing', texts['exp.f-amount'] ) ) && inMain( c, '#f-amount' )[0].focused === true );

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
	check( 'a refusal of the server is said at the field it names, with its sentence, and the form stays with what was typed', inMain( r, '#f-amount' )[0].classList.contains( 'err' ) && hasText( inMain( r, '#expense-form dd' )[1], texts['error.crm_expenses_amount'] ) && r.location.hash === '#expense-new'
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

	// === G. the files: the rules without a browser, then the screen with the request, the picture and the canvas as stand-ins
	{
	const R = boot.win.Nino.crm['crm-expenses'];
	const same = function( a, b ) { return JSON.stringify( a ) === JSON.stringify( b ) };
	const plan = function( over ) { return R.plan( Object.assign( { type : 'image/jpeg', name : 'a.jpg', bytes : 100000, limit : LIMIT, width : 1000, height : 800 }, over ) ) };
	const SHRINK = function( edge, type ) { return { action : 'shrink', edge : edge, type : 'image/jpeg', quality : R.QUALITY } };
	const REFUSE = function( reason ) { return { action : 'refuse', reason : reason } };

	check( 'the rules are published once, frozen, under the key of the package', Object.isFrozen( R ) === true && R.EDGE === 2000 && R.QUALITY === 0.8 && R.PIXELS === 20000000 );
	check( 'a file is known by its type, and by the ending of its name where the browser gave none or the plain stream; any other type is none, and so is no ending', R.kindOf( 'image/jpeg', 'x' ) === 'jpeg' && R.kindOf( 'IMAGE/PNG', 'x' ) === 'png' && R.kindOf( 'application/pdf', '' ) === 'pdf'
		&& R.kindOf( 'text/xml', '' ) === 'xml' && R.kindOf( 'application/xml', '' ) === 'xml' && R.kindOf( '', 'Scan.JPG' ) === 'jpeg' && R.kindOf( 'application/octet-stream', 'r.xml' ) === 'xml' && R.kindOf( '', 'r.jpeg' ) === 'jpeg'
		&& R.kindOf( 'image/heic', 'x.jpg' ) === '' && R.kindOf( 'image/svg+xml', 'x.svg' ) === '' && R.kindOf( '', 'x.heic' ) === '' && R.kindOf( '', 'noending' ) === '' && R.kindOf( 'application/zip', 'x.pdf' ) === '' );

	check( 'a PDF and an XML invoice are never touched: they go as they are up to the limit - the limit itself too - and are refused above it, whatever dimensions they are given',
		[ 'application/pdf', 'text/xml' ].every( function( type ) {
			return same( plan( { type : type, bytes : LIMIT, width : undefined, height : undefined } ), { action : 'send' } ) && same( plan( { type : type, bytes : LIMIT + 1, width : undefined, height : undefined } ), REFUSE( 'size' ) )
				&& same( plan( { type : type, bytes : 5000, width : 9000, height : 9000 } ), { action : 'send' } );
		} ) );
	check( 'a JPEG that fits in bytes and has a longer side of at most 2000 goes as it is: at 2000 and at the limit, in either position', same( plan( { width : 2000, height : 1500, bytes : LIMIT } ), { action : 'send' } ) && same( plan( { width : 1500, height : 2000 } ), { action : 'send' } ) );
	check( 'a JPEG with a longer side over 2000 is drawn at 2000, as a JPEG of the measured quality, also when the portrait is the long one; one that is over the limit is drawn too, and never larger than it is', same( plan( { width : 2001, height : 1000 } ), SHRINK( 2000 ) ) && same( plan( { width : 3000, height : 4000, bytes : 5043169 } ), SHRINK( 2000 ) )
		&& same( plan( { width : 1000, height : 3000 } ), SHRINK( 2000 ) ) && same( plan( { width : 1500, height : 1000, bytes : LIMIT + 1 } ), SHRINK( 1500 ) ) && same( plan( { width : 2000, height : 1000, bytes : LIMIT + 1 } ), SHRINK( 2000 ) ) );
	check( 'a PNG that fits in bytes and has at most 20 megapixels goes as it is - also with a long side far over 2000, the text of a screenshot stays sharp -, any other becomes a JPEG at the size of the rules',
		same( plan( { type : 'image/png', name : 'a.png', width : 1170, height : 2532, bytes : 1488840 } ), { action : 'send' } ) && same( plan( { type : 'image/png', name : 'a.png', width : 5000, height : 4000 } ), { action : 'send' } )
		&& same( plan( { type : 'image/png', name : 'a.png', width : 5000, height : 4001 } ), SHRINK( 2000 ) ) && same( plan( { type : 'image/png', name : 'a.png', width : 1170, height : 2532, bytes : LIMIT + 1 } ), SHRINK( 2000 ) ) && same( plan( { type : 'image/png', name : 'a.png', width : 800, height : 600, bytes : LIMIT + 1 } ), SHRINK( 800 ) ) );
	check( 'a picture the browser could not read has no size to draw by: it goes as it is where it fits - at the limit too - and is refused where it does not, and neither a zero nor a word is a size', [ 'image/jpeg', 'image/png' ].every( function( type ) {
		return same( plan( { type : type, width : undefined, height : undefined } ), { action : 'send' } ) && same( plan( { type : type, width : 0, height : 100, bytes : LIMIT } ), { action : 'send' } ) && same( plan( { type : type, width : 'x', height : 'y', bytes : LIMIT + 1 } ), REFUSE( 'size' ) ) && same( plan( { type : type, width : 100, height : NaN, bytes : LIMIT + 1 } ), REFUSE( 'size' ) );
	} ) );
	check( 'any other kind of file is refused with the reason type - HEIC, SVG, GIF, a file with no kind - and a file with no bytes with the reason empty, before the size is asked', same( plan( { type : 'image/heic', name : 'a.heic' } ), REFUSE( 'type' ) ) && same( plan( { type : 'image/svg+xml', name : 'a.svg' } ), REFUSE( 'type' ) )
		&& same( plan( { type : '', name : 'a.gif' } ), REFUSE( 'type' ) ) && same( plan( { type : 'image/gif', name : 'a', bytes : LIMIT + 1 } ), REFUSE( 'type' ) ) && same( plan( { bytes : 0 } ), REFUSE( 'empty' ) ) && same( plan( { type : 'application/pdf', bytes : 0 } ), REFUSE( 'empty' ) ) && same( plan( { bytes : 'x' } ), REFUSE( 'empty' ) ) );
	check( 'where the page has no limit to name (0) nothing is over it', same( plan( { limit : 0, bytes : 999999999, type : 'application/pdf' } ), { action : 'send' } ) && same( plan( { limit : 0, bytes : 999999999, width : 3000, height : 1000 } ), SHRINK( 2000 ) ) );
	check( 'a copy that was drawn is sent where it fits - at the limit - and refused where it is over it, with no second pass; no copy (none made, none bytes) is the original\'s to decide', same( R.fitted( LIMIT, LIMIT ), { action : 'send' } ) && same( R.fitted( LIMIT + 1, LIMIT ), REFUSE( 'size' ) )
		&& same( R.fitted( 0, LIMIT ), { action : 'original' } ) && same( R.fitted( -5, LIMIT ), { action : 'original' } ) && same( R.fitted( null, LIMIT ), { action : 'original' } ) && same( R.fitted( 'x', LIMIT ), { action : 'original' } ) && same( R.fitted( 999999999, 0 ), { action : 'send' } ) );

	const refusal = function( status, code, params ) { return { ok : false, status : status, body : { code : code, params : params } } };
	check( 'a 413 of a file over a limit is read as "too large" with the megabytes of the answer, whichever of the three it is: the post over post_max_size, the file over upload_max_filesize and the file over the limit of the package',
		R.tooLarge( refusal( 413, 'post_too_large', [ 2 ] ) ) === 2 && R.tooLarge( refusal( 413, 'upload_too_large', [ 8 ] ) ) === 8 && R.tooLarge( refusal( 413, 'crm_expenses_file_too_large', [ 1.9 ] ) ) === 1.9 && R.tooLarge( refusal( 413, 'post_too_large', [ '2' ] ) ) === 2 );
	check( 'it names the fallback where the answer names none, and 0 where there is neither', R.tooLarge( refusal( 413, 'post_too_large', [] ), 1.9 ) === 1.9 && R.tooLarge( { status : 413, body : { code : 'upload_too_large' } }, 3 ) === 3 && R.tooLarge( refusal( 413, 'post_too_large', [ 0 ] ) ) === 0 && R.tooLarge( refusal( 413, 'post_too_large', [ 'a' ] ), 'b' ) === 0 );
	check( 'no other answer is "too large": not the lost session, not the stale token, not another 413 or the code of another status, not a request that did not arrive, not no answer', R.tooLarge( refusal( 401, 'session', [] ) ) === null && R.tooLarge( refusal( 403, 'csrf', [] ) ) === null && R.tooLarge( refusal( 413, 'crm_expenses_file_xml', [ 2 ] ) ) === null
		&& R.tooLarge( refusal( 400, 'post_too_large', [ 2 ] ) ) === null && R.tooLarge( refusal( 0, 'offline', [] ) ) === null && R.tooLarge( { status : 413, body : null } ) === null && R.tooLarge( null ) === null && R.tooLarge( { status : 413 } ) === null );

	check( 'the form goes on with the version the answer of a file names, and with the one it had where the answer names none or is none', R.versionAfter( { ok : true, body : { entry : { version : 7 } } }, 3 ) === 7 && R.versionAfter( { ok : false, body : { entry : { version : 7 } } }, 3 ) === 3 && R.versionAfter( { ok : true, body : {} }, 3 ) === 3
		&& R.versionAfter( { ok : true, body : { entry : { version : '7' } } }, 3 ) === 3 && R.versionAfter( { ok : true, body : { entry : { version : 0 } } }, 3 ) === 3 && R.versionAfter( { ok : true, body : null }, 3 ) === 3 && R.versionAfter( null, 3 ) === 3 );
	check( 'an entry takes as many files as it has room for and never fewer than none', R.room( 5, 0 ) === 5 && R.room( 5, 4 ) === 1 && R.room( 5, 5 ) === 0 && R.room( 5, 7 ) === 0 );

	// the screen
	const PDF = function( name, size ) { return { name : name ?? 'invoice.pdf', type : 'application/pdf', size : size ?? 120000 } };
	const JPEG = function( name, size ) { return { name : name ?? 'photo.jpg', type : 'image/jpeg', size : size ?? 5043169 } };
	const STORED = function( id, over ) { return Object.assign( { id : id, type : 'pdf', bytes : 120000, name : 'stored-'+ id+ '.pdf' }, over || {} ) };
	const pick = function( w, files ) {
		const input = inMain( w, '#f-files' )[0];
		fire( input, 'click', { target : input } );
		input.files = files;
		input.value = 'C:\\fakepath\\'+ ( files[0] === undefined ? '' : files[0].name );
		fire( input, 'change', { target : input } );
	};
	const rowsOf = function( w ) { return inMain( w, '#f-files-list .attach-row' ) };
	const hold = function() { let release; const promise = new Promise( function( resolve ) { release = resolve } ); return { promise : promise, release : release } };

	// The entries of these tests: the server's file-add moves the version of the entry and answers the files it holds after the call
	const FILED = function( over ) {
		const store = { entry : entry( 1, { files : [ STORED( 21 ) ], version : 3 } ), next : 30 };
		return {
			store : store,
			answers : answers( Object.assign( {
				'crm-expenses/get' : function() { return [ 200, { entry : store.entry } ] },
				'crm-expenses/file-add' : function( data, file ) {
					store.entry = Object.assign( {}, store.entry, { version : store.entry.version + 1, files : store.entry.files.concat( [ STORED( store.next++, { name : file.name, type : { 'application/pdf' : 'pdf', 'image/jpeg' : 'jpg', 'image/png' : 'png' }[file.type] ?? 'xml', bytes : file.size } ) ] ) } );
					return [ 200, { entry : store.entry, file : store.entry.files[store.entry.files.length - 1] } ];
				},
				'crm-expenses/file-remove' : function( data ) {
					store.entry = Object.assign( {}, store.entry, { version : store.entry.version + 1, files : store.entry.files.filter( function( one ) { return one.id !== data.file } ) } );
					return [ 200, { entry : store.entry, removed : true } ];
				},
			}, over || {} ), [ entry( 1, { files : [ STORED( 21 ) ] } ), entry( 2, { files : [] } ) ] ),
		};
	};

	const fresh = open( { hash : '#expense-new' } );
	await settle();
	const field = inMain( fresh, '#f-files' )[0];
	check( 'the form has the field Attachment: a file field with the types the package takes, for several files, labelled, with the limit in its hint - and no capture, so that a phone offers its camera, its library and its files', field.type === 'file'
		&& field.getAttribute( 'accept' ) === 'image/jpeg,image/png,application/pdf,text/xml,application/xml,.xml' && field.getAttribute( 'multiple' ) !== null && field.getAttribute( 'capture' ) === null && field.hasAttribute( 'capture' ) === false
		&& inMain( fresh, '#expense-form dt label' )[0].getAttribute( 'for' ) === 'f-files' && textOf( inMain( fresh, '#expense-form dt label' )[0] ) === texts['exp.f-files'] && hasText( inMain( fresh, '#hint-f-files' )[0], '1,9' ) && textOf( inMain( fresh, '#f-files-left' )[0] ) === say( 'exp.files-left', 5 ) );
	check( 'the field is the control itself - it takes the keyboard - and the drop of files lands on it: a file dropped on the field is taken as a chosen one', ( function() {
		const zone = inMain( fresh, '.attach-drop' )[0];
		let prevented = false;
		fire( zone, 'dragover', { preventDefault : function() { prevented = true } } );
		const over = zone.classList.contains( 'over' ) && prevented;
		fire( zone, 'drop', { preventDefault : function() {}, dataTransfer : { files : [ PDF( 'dropped.pdf' ) ] } } );
		return over === true && zone.classList.contains( 'over' ) === false && rowsOf( fresh ).length === 1 && textOf( rowsOf( fresh )[0] ).indexOf( 'dropped.pdf' ) !== -1 && field.tabIndex !== -1;
	}() ) );

	// an entry that exists sends what is chosen at once, one file at a time, each with the version the answer before it gave
	const a = FILED();
	const held = hold();
	let first = true;
	a.answers['crm-expenses/file-add'] = ( function( inner ) { return function( data, file ) { return first === true ? ( first = false, held.promise.then( function() { return inner( data, file ) } ) ) : inner( data, file ) } }( a.answers['crm-expenses/file-add'] ) );
	const w = open( { hash : '#expense-1', answers : a.answers } );
	await settle();
	check( 'an entry that exists lists its files: the name as text, the kind and the size, the link that opens it in a tab of its own, a button to remove it, and says how many more it takes', rowsOf( w ).length === 1 && rowsOf( w )[0].dataset.file === '21' && hasText( rowsOf( w )[0], 'stored-21.pdf' )
		&& hasText( rowsOf( w )[0], texts['exp.file-type-pdf'] ) && hasText( rowsOf( w )[0], '117 KB' ) && textOf( inMain( w, '#f-files-left' )[0] ) === say( 'exp.files-left', 4 ) );
	const link = inMain( w, '#f-files-list a' )[0];
	check( 'the link goes to the route of the file in a tab of its own, with no opener, and is named for the file', link.getAttribute( 'href' ) === '/crm/receipt/21' && link.getAttribute( 'target' ) === '_blank' && link.getAttribute( 'rel' ) === 'noopener' && link.getAttribute( 'aria-label' ) === say( 'exp.file-view-label', 'stored-21.pdf' ) );

	pick( w, [ PDF( 'one.pdf', 4000 ), PDF( 'two.pdf', 5000 ) ] );
	await settle();
	check( 'a file that is chosen is sent at once with the token of the session: one request, the action, the id and the version of the entry, the file itself - a PDF is not touched - and the sending is shown while it goes', w.uploads.length === 1 && w.uploads[0].method === 'POST' && w.uploads[0].url === '/crm/api'
		&& w.uploads[0].headers['X-CSRF-Token'] === 'token-1' && w.uploads[0].action === 'crm-expenses/file-add' && same( w.uploads[0].data, { id : 1, version : 3 } ) && w.uploads[0].file.name === 'one.pdf' && w.uploads[0].file.size === 4000
		&& inMain( w, '#f-files-list progress' ).length === 1 && Number( inMain( w, '#f-files-list progress' )[0].value ) === 50 && hasText( rowsOf( w )[1], say( 'exp.file-sending', 50 ) ) && hasText( rowsOf( w )[2], texts['exp.file-wait'] ) );
	check( 'the buttons of the save wait while a file is on its way', inMain( w, '#expense-save' )[0].disabled === true && inMain( w, '#expense-next' )[0].disabled === true );
	held.release();
	await settle();
	check( 'the second file is sent after the first and names the version the first answered - 4, not 3 -, and the screen has both files', w.uploads.length === 2 && same( w.uploads[1].data, { id : 1, version : 4 } ) && w.uploads[1].file.name === 'two.pdf' && rowsOf( w ).length === 3
		&& rowsOf( w ).every( function( node ) { return node.dataset.file !== null } ) && textOf( inMain( w, '#f-files-left' )[0] ) === say( 'exp.files-left', 2 ) && inMain( w, '#f-files-list progress' ).length === 0 );
	check( 'the buttons of the save are free once more, and a file that was chosen is no change of the form that is not saved', inMain( w, '#expense-save' )[0].disabled === false && inMain( w, '#expense-next' )[0].disabled === false );
	// the files that were sent are no change of the form that is not saved: leaving the entry asks nothing; a text typed as well is one, and asks
	w.location.hash = '#expenses';
	await settle();
	check( 'files that were sent for an entry that exists are no change that is not saved: the page leaves the entry with no question', w.dialogs.length === 0 && w.location.hash === '#expenses' );
	const typed = FILED();
	const tw = open( { hash : '#expense-1', answers : typed.answers } );
	await settle();
	type( inMain( tw, '#f-subject' )[0], 'Changed' );
	pick( tw, [ PDF( 'one.pdf', 4000 ) ] );
	await settle();
	tw.location.hash = '#expenses';
	await settle();
	check( 'a text typed before a file was chosen is still a change that is not saved: leaving the entry asks', tw.dialogs.length === 1 && tw.location.hash !== '#expenses' );
	w.location.hash = '#expense-1';
	await settle();
	submit( w );
	await settle();
	check( 'a save after the files names the version the last file answered, so that the entry is not refused as one that was changed elsewhere', w.all( 'crm-expenses/save' ).length === 1 && w.last( 'crm-expenses/save' ).data.version === 5 && w.last( 'crm-expenses/save' ).data.id === 1 );

	// a file the page can refuse is refused before it is sent
	const rf = FILED();
	rf.store.entry = entry( 1, { files : [], version : 3 } );
	const r = open( { hash : '#expense-1', answers : rf.answers } );
	await settle();
	pick( r, [ { name : 'photo.heic', type : 'image/heic', size : 3000 }, PDF( 'big.pdf', LIMIT + 1 ), PDF( 'empty.pdf', 0 ), { name : 'drawing.svg', type : 'image/svg+xml', size : 800 } ] );
	await settle();
	check( 'a format the package does not take, a file over the limit and a file with no bytes are refused where they are chosen: nothing is sent, each says why - the limit in megabytes at the file that is too large - and can be left out', r.uploads.length === 0 && rowsOf( r ).length === 4
		&& hasText( rowsOf( r )[0], texts['exp.file-refuse-type'] ) && hasText( rowsOf( r )[1], say( 'error.crm_expenses_file_too_large', '1,9' ) ) && hasText( rowsOf( r )[2], texts['exp.file-refuse-empty'] ) && hasText( rowsOf( r )[3], texts['exp.file-refuse-type'] )
		&& rowsOf( r ).every( function( node ) { return all( node, 'button' ).length === 1 } ) && textOf( inMain( r, '#f-files-left' )[0] ) === say( 'exp.files-left', 5 ) );
	click( r, all( rowsOf( r )[0], 'button' )[0] );
	check( 'a refused file leaves the list with its button', rowsOf( r ).length === 3 );

	const many = FILED();
	many.store.entry = entry( 1, { files : [ STORED( 21 ), STORED( 22 ), STORED( 23 ), STORED( 24 ) ], version : 3 } );
	const m = open( { hash : '#expense-1', answers : many.answers } );
	await settle();
	pick( m, [ PDF( 'a.pdf' ), PDF( 'b.pdf' ) ] );
	await settle();
	check( 'an entry takes five: the file that is one too many is refused with the number, the other is sent, and the field says there is no room left', m.uploads.length === 1 && m.uploads[0].file.name === 'a.pdf' && hasText( rowsOf( m )[5], say( 'exp.file-refuse-count', 5 ) )
		&& textOf( inMain( m, '#f-files-left' )[0] ) === say( 'exp.files-full', 5 ) && inMain( m, '#f-files' )[0].disabled === true );

	// the three answers of a file that is too large are one sentence with the limit - never the session -, and the session is the session
	const big = [ [ 'post_too_large', [ 2 ], '2' ], [ 'upload_too_large', [ 8 ], '8' ], [ 'crm_expenses_file_too_large', [ 1.9 ], '1,9' ] ];

	for( const one of big ) {

		const t = FILED( { 'crm-expenses/file-add' : function() { return [ 413, { error : 'x', code : one[0], params : one[1] } ] } } );
		const lw = open( { hash : '#expense-1', answers : t.answers } );
		await settle();
		pick( lw, [ PDF( 'a.pdf', 1000 ) ] );
		await settle();
		check( 'a 413 "'+ one[0]+ '" is said as a file that is too large, with its limit, at the file, with no dialog of the session and no new reading of the page, and the file is not offered once more', hasText( rowsOf( lw )[1], say( 'error.crm_expenses_file_too_large', one[2] ) ) && lw.dialogs.length === 0 && lw.reloads.length === 0
			&& rowsOf( lw )[1].dataset.state === 'refused' && all( rowsOf( lw )[1], 'button' ).length === 1 );
	}

	const lost = open( { hash : '#expense-1', answers : FILED( { 'crm-expenses/file-add' : function() { return [ 401, { error : 'x', code : 'session' } ] } } ).answers } );
	await settle();
	pick( lost, [ PDF( 'a.pdf', 1000 ) ] );
	await settle();
	check( 'a session that ended says so in the dialog of the page, and the file stays to be sent once more', lost.dialogs.length === 1 && rowsOf( lost )[1].dataset.state === 'failed' && all( rowsOf( lost )[1], 'button' ).length === 2 );
	const stale = open( { hash : '#expense-1', answers : FILED( { 'crm-expenses/file-add' : function() { return [ 403, { error : 'x', code : 'csrf' } ] } } ).answers } );
	await settle();
	pick( stale, [ PDF( 'a.pdf', 1000 ) ] );
	await settle();
	check( 'a token that is stale reads the page anew once', stale.reloads.length === 1 && stale.storage['crm-expenses-csrf-reload'] === '1' );
	const down = open( { hash : '#expense-1', answers : FILED( { 'crm-expenses/file-add' : function() { return 'offline' } } ).answers } );
	await settle();
	pick( down, [ PDF( 'a.pdf', 1000 ) ] );
	await settle();
	check( 'a request that did not arrive says there is no connection, and the file can be sent once more - and goes, with the version the entry has', hasText( rowsOf( down )[1], texts['error.offline'] ) );

	const retry = FILED();
	let failing = true;
	retry.answers['crm-expenses/file-add'] = ( function( inner ) { return function( data, file ) { return failing === true ? [ 500, { error : 'x', code : 'crm_expenses_file_write' } ] : inner( data, file ) } }( retry.answers['crm-expenses/file-add'] ) );
	const rt = open( { hash : '#expense-1', answers : retry.answers } );
	await settle();
	pick( rt, [ PDF( 'a.pdf', 1000 ) ] );
	await settle();
	check( 'a file that did not arrive says why in the words of the server\'s code and offers to be sent once more', hasText( rowsOf( rt )[1], texts['error.crm_expenses_file_write'] ) && all( rowsOf( rt )[1], 'button' ).map( function( node ) { return textOf( node ) } ).join() === [ texts['exp.file-retry'], texts['exp.file-drop'] ].join() );
	failing = false;
	click( rt, all( rowsOf( rt )[1], 'button' )[0] );
	await settle();
	check( 'sent once more, it arrives and takes its place among the files', rt.uploads.length === 2 && same( rt.uploads[1].data, { id : 1, version : 3 } ) && rowsOf( rt ).length === 2 && rowsOf( rt )[1].dataset.file !== null );

	// the entry that was changed elsewhere: the form says what is stored, and the file is left to be sent once more
	const clash = open( { hash : '#expense-1', answers : FILED( { 'crm-expenses/file-add' : function() { return [ 409, { error : 'x', code : 'crm_expenses_changed', entry : entry( 1, { version : 9, subject : 'Elsewhere' } ) } ] } } ).answers } );
	await settle();
	pick( clash, [ PDF( 'a.pdf', 1000 ) ] );
	await settle();
	check( 'an entry that was changed elsewhere shows what is stored and the two ways on, as a save does; the file waits to be sent once more', inMain( clash, '#expense-conflict .btn' ).length === 2 && hasText( inMain( clash, '#expense-conflict' )[0], 'Elsewhere' ) && rowsOf( clash )[1].dataset.state === 'failed' );

	// removing a file
	const removal = FILED();
	let handed = true;
	removal.answers['crm-expenses/file-remove'] = ( function( inner ) { return function( data ) { return handed === true ? [ 409, { error : 'x', code : 'crm_expenses_handed_over' } ] : inner( data ) } }( removal.answers['crm-expenses/file-remove'] ) );
	const rm = open( { hash : '#expense-1', answers : removal.answers } );
	await settle();
	click( rm, all( rowsOf( rm )[0], 'button' )[0] );
	check( 'a file is not removed without a question: the title names it, the sentence says it cannot be undone', rm.dialogs.length === 1 && hasText( rm.dialogs[0], say( 'exp.file-remove-title', 'stored-21.pdf' ) ) && hasText( rm.dialogs[0], texts['exp.file-remove-text'] ) && rm.all( 'crm-expenses/file-remove' ).length === 0 );
	yes( rm );
	await settle();
	check( 'a file of a year that was handed over stays, and the sentence says why; the entry keeps its version', rm.all( 'crm-expenses/file-remove' ).length === 1 && same( rm.last( 'crm-expenses/file-remove' ).data, { id : 1, file : 21, version : 3 } ) && rowsOf( rm ).length === 1 && textOf( rm.toast ) === texts['error.crm_expenses_handed_over'] );
	handed = false;
	click( rm, all( rowsOf( rm )[0], 'button' )[0] );
	yes( rm );
	await settle();
	check( 'a file that is removed leaves the list, the entry has room for it once more and the form goes on with the version of the answer', rowsOf( rm ).length === 0 && textOf( inMain( rm, '#f-files-left' )[0] ) === say( 'exp.files-left', 5 ) && textOf( rm.toast ) === texts['exp.file-removed'] );
	submit( rm );
	await settle();
	check( 'the save after the removal names the new version', rm.last( 'crm-expenses/save' ).data.version === 4 );

	// the name of a file is text; a picture has its small view on the route; a PDF has none
	const names = FILED();
	names.store.entry = entry( 1, { files : [ STORED( 21, { name : '<img src=x onerror=alert(1)>.pdf' } ), STORED( 22, { type : 'jpg', name : 'photo.jpg' } ), STORED( 23, { type : 'xml', name : 'invoice.xml' } ) ], version : 3 } );
	const nw = open( { hash : '#expense-1', answers : names.answers } );
	await settle();
	check( 'the name of a file is shown as text, never as markup; a picture has a small view that is the route of the file and a PDF and an XML invoice have none; every kind is named', rowsOf( nw ).length === 3 && all( rowsOf( nw )[0], '.attach-name' )[0].children.length === 0 && all( rowsOf( nw )[0], '.attach-name' )[0].textContent === '<img src=x onerror=alert(1)>.pdf'
		&& inMain( nw, '#f-files-list img' ).length === 1 && inMain( nw, '#f-files-list img' )[0].src === '/crm/receipt/22' && inMain( nw, '#f-files-list img' )[0].getAttribute( 'alt' ) === '' && inMain( nw, '#f-files-list img.attach-thumb' ).length === 1
		&& hasText( rowsOf( nw )[1], texts['exp.file-type-image'] ) && hasText( rowsOf( nw )[2], texts['exp.file-type-xml'] ) );

	// a new entry: saved first, then each file with the id and the version of the saved entry
	const flow = function( over ) {

		const filed = FILED( Object.assign( {
			'crm-expenses/save' : function( data ) { return [ 200, { entry : entry( 9, { version : 1, kind : data.kind, paid_on : data.paid_on, category : data.category, subject : data.subject, party : data.party, files : [] } ), created : true } ] },
			'crm-expenses/get' : function( data ) { return [ 200, { entry : filed.store.entry } ] },
		}, over || {} ) );

		filed.store.entry = entry( 9, { version : 1, files : [] } );

		return filed;
	};
	const n = flow();
	const nr = open( { hash : '#expense-new', answers : n.answers } );
	await settle();
	fillIn( nr );
	pick( nr, [ PDF( 'one.pdf', 4000 ), PDF( 'two.pdf', 5000 ) ] );
	await settle();
	check( 'on a new entry nothing is sent before the save: the files wait in the list and say so', nr.uploads.length === 0 && rowsOf( nr ).length === 2 && hasText( rowsOf( nr )[0], texts['exp.file-wait-save'] ) );
	submit( nr );
	await settle();
	check( 'the entry is saved first - the same save as without files, with no file in it - and then each file goes to it, one at a time, with the id of the entry and the version the answer before gave; then the page goes to the list', nr.all( 'crm-expenses/save' ).length === 1 && Object.keys( nr.last( 'crm-expenses/save' ).data ).indexOf( 'files' ) === -1
		&& nr.uploads.length === 2 && same( nr.uploads[0].data, { id : 9, version : 1 } ) && same( nr.uploads[1].data, { id : 9, version : 2 } ) && nr.sent().indexOf( 'crm-expenses/save' ) < nr.sent().length && nr.location.hash === '#expenses' );

	const half = flow();
	let count = 0;
	half.answers['crm-expenses/file-add'] = ( function( inner ) { return function( data, file ) { return ++count === 2 ? [ 500, { error : 'x', code : 'crm_expenses_file_write' } ] : inner( data, file ) } }( half.answers['crm-expenses/file-add'] ) );
	const hw = open( { hash : '#expense-new', answers : half.answers } );
	await settle();
	fillIn( hw );
	pick( hw, [ PDF( 'one.pdf', 4000 ), PDF( 'two.pdf', 5000 ) ] );
	submit( hw );
	await settle();
	check( 'where a file does not arrive the entry stands and its screen opens: it says which file is missing and why, the one that arrived is attached, and the missing one can be sent once more', hw.location.hash === '#expense-9' && hw.all( 'crm-expenses/save' ).length === 1 && rowsOf( hw ).length === 2
		&& rowsOf( hw )[0].dataset.file !== null && rowsOf( hw )[1].dataset.state === 'failed' && hasText( rowsOf( hw )[1], 'two.pdf' ) && hasText( rowsOf( hw )[1], texts['error.crm_expenses_file_write'] )
		&& hasText( inMain( hw, '#f-files-note' )[0], say( 'exp.files-missing', 'B2026-0009' ) ) );
	click( hw, all( rowsOf( hw )[1], 'button' )[0] );
	await settle();
	check( 'the file that was missing is sent from there, to the entry that was saved, and arrives', hw.uploads.length === 3 && same( hw.uploads[2].data, { id : 9, version : 2 } ) && rowsOf( hw ).every( function( node ) { return node.dataset.file !== null } ) );

	const next = flow();
	const nx = open( { hash : '#expense-new', answers : next.answers } );
	await settle();
	fillIn( nx );
	pick( nx, [ PDF( 'one.pdf', 4000 ) ] );
	click( nx, inMain( nx, '#expense-next' )[0] );
	await settle();
	check( 'Save and next keeps the flow: the entry is saved, the file goes, and the form is a new one with the field empty', nx.uploads.length === 1 && nx.location.hash === '#expense-new' && rowsOf( nx ).length === 0 && inMain( nx, '#f-amount' )[0].value === '' );

	const none = flow();
	const nn = open( { hash : '#expense-new', answers : none.answers } );
	await settle();
	fillIn( nn );
	submit( nn );
	await settle();
	check( 'an entry with no file is saved as it was: no request for a file', nn.uploads.length === 0 && nn.location.hash === '#expenses' );

	// a file that is chosen while another is on its way waits for it; a file is not taken while the entry is being saved
	const slow = FILED();
	const gate = hold();
	let gated = true;
	slow.answers['crm-expenses/file-add'] = ( function( inner ) { return function( data, file ) { return gated === true ? ( gated = false, gate.promise.then( function() { return inner( data, file ) } ) ) : inner( data, file ) } }( slow.answers['crm-expenses/file-add'] ) );
	const sw = open( { hash : '#expense-1', answers : slow.answers } );
	await settle();
	pick( sw, [ PDF( 'one.pdf', 4000 ) ] );
	await settle();
	pick( sw, [ PDF( 'two.pdf', 5000 ) ] );
	await settle();
	check( 'a file chosen while another is on its way waits for it: one request is out, the second is not sent in parallel', sw.uploads.length === 1 && hasText( rowsOf( sw )[2], texts['exp.file-wait'] ) );
	gate.release();
	await settle();
	check( 'and goes after it, with the version the first answered', sw.uploads.length === 2 && same( sw.uploads[1].data, { id : 1, version : 4 } ) );

	const lockedSave = hold();
	const ls = open( { hash : '#expense-1', answers : answers( { 'crm-expenses/get' : function() { return [ 200, { entry : entry( 1, { files : [ STORED( 21 ) ], version : 3 } ) } ] }, 'crm-expenses/save' : function() { return lockedSave.promise.then( function() { return [ 400, { error : 'x', code : 'crm_expenses_text', field : 'subject', params : [ 200 ] } ] } ) } } ) } );
	await settle();
	submit( ls );
	await settle();
	check( 'while the entry is being saved the field takes no file: a file chosen then would go to an entry that the page is about to leave', inMain( ls, '#f-files' )[0].disabled === true );
	lockedSave.release();
	await settle();
	check( 'a save that is refused leaves the entry open and the field takes files once more', inMain( ls, '#f-files' )[0].disabled === false && inMain( ls, '#expense-form' ).length === 1 );

	// a new entry: a file that cannot go is refused where it is chosen, before any save
	const early = open( { hash : '#expense-new', answers : flow().answers } );
	await settle();
	pick( early, [ { name : 'photo.heic', type : 'image/heic', size : 3000 }, PDF( 'big.pdf', LIMIT + 1 ) ] );
	check( 'on a new entry a file that cannot go is refused at the choice and says why: it does not wait for the save to be told', rowsOf( early ).length === 2 && rowsOf( early ).every( function( node ) { return node.dataset.state === 'refused' } ) && hasText( rowsOf( early )[0], texts['exp.file-refuse-type'] ) && early.uploads.length === 0 && early.all( 'crm-expenses/save' ).length === 0 );

	// a file that is turned away before the save: the entry is saved all the same and its screen names the file that is not attached
	const turned = flow();
	const tr = open( { hash : '#expense-new', answers : turned.answers } );
	await settle();
	fillIn( tr );
	pick( tr, [ { name : 'photo.heic', type : 'image/heic', size : 3000 } ] );
	submit( tr );
	await settle();
	check( 'an entry whose only file was turned away at the choice is saved and its screen opens: it names the file that is not attached and why, and says the entry is saved', tr.all( 'crm-expenses/save' ).length === 1 && tr.uploads.length === 0 && tr.location.hash === '#expense-9'
		&& rowsOf( tr ).length === 1 && rowsOf( tr )[0].dataset.state === 'refused' && hasText( rowsOf( tr )[0], 'photo.heic' ) && hasText( rowsOf( tr )[0], texts['exp.file-refuse-type'] ) && hasText( inMain( tr, '#f-files-note' )[0], say( 'exp.files-missing', 'B2026-0009' ) ) && textOf( tr.toast ) === say( 'exp.files-missing', 'B2026-0009' ) );
	const turnedNext = flow();
	const tn = open( { hash : '#expense-new', answers : turnedNext.answers } );
	await settle();
	fillIn( tn );
	pick( tn, [ PDF( 'big.pdf', LIMIT + 1 ) ] );
	click( tn, inMain( tn, '#expense-next' )[0] );
	await settle();
	check( 'Save and next stays on the entry where a file was turned away, so that the attachment can be sent later: the file is listed, and the form is not a new one', tn.location.hash === '#expense-9' && rowsOf( tn ).length === 1 && hasText( rowsOf( tn )[0], say( 'error.crm_expenses_file_too_large', '1,9' ) ) && inMain( tn, '#f-amount' )[0].value !== '' );
	const turnedOne = FILED();
	const to = open( { hash : '#expense-1', answers : turnedOne.answers } );
	await settle();
	pick( to, [ { name : 'photo.heic', type : 'image/heic', size : 3000 } ] );
	submit( to );
	await settle();
	check( 'the same for an entry that exists: saved, and its screen names the file that was turned away', to.all( 'crm-expenses/save' ).length === 1 && to.location.hash === '#expense-1' && rowsOf( to ).some( function( node ) { return node.dataset.state === 'refused' && hasText( node, 'photo.heic' ) } ) );

	// the field is emptied after a choice, so that the same file can be chosen once more
	const second = open( { hash : '#expense-new', answers : flow().answers } );
	await settle();
	pick( second, [ PDF( 'one.pdf', 4000 ) ] );
	check( 'the file field is emptied after a choice: the same file chosen once more is a new choice', inMain( second, '#f-files' )[0].value === '' );

	// a failed file offered for another try, and a drop, while the entry is being saved
	const busy = FILED( { 'crm-expenses/file-add' : function() { return [ 500, { error : 'x', code : 'crm_expenses_file_write' } ] } } );
	const pause = hold();
	busy.answers['crm-expenses/save'] = function() { return pause.promise.then( function() { return [ 400, { error : 'x', code : 'crm_expenses_text', field : 'subject', params : [ 200 ] } ] } ) };
	const bw = open( { hash : '#expense-1', answers : busy.answers } );
	await settle();
	pick( bw, [ PDF( 'a.pdf', 1000 ) ] );
	await settle();
	check( 'a file that did not arrive waits as failed', rowsOf( bw )[1].dataset.state === 'failed' && bw.uploads.length === 1 );
	submit( bw );
	await settle();
	click( bw, all( rowsOf( bw )[1], 'button' )[0] );
	await settle();
	check( 'a file offered for another try while the entry is being saved is not sent before the save is over', bw.uploads.length === 1 );
	let stopped = false;
	fire( inMain( bw, '.attach-drop' )[0], 'dragover', { preventDefault : function() { stopped = true } } );
	fire( inMain( bw, '.attach-drop' )[0], 'drop', { preventDefault : function() {}, dataTransfer : { files : [ PDF( 'dropped.pdf', 1000 ) ] } } );
	await settle();
	check( 'a file dropped on the field while it is shut is not taken, and the drag is not accepted', stopped === false && rowsOf( bw ).length === 2 && bw.uploads.length === 1 );
	pause.release();
	await settle();

	// the list: the mark, the chip
	const withFiles = [ entry( 1, { files : [ STORED( 21 ) ] } ), entry( 2, { kind : 'income', category : 'income', files : [ STORED( 22 ), STORED( 23 ) ] } ), entry( 4, { category : 'hospitality', share : 70 } ) ];
	const lst = open( { hash : '#expenses', answers : answers( {}, withFiles ) } );
	await settle();
	check( 'a row of the list that has a file carries the mark, which a reader of the screen hears as the words for one file or for several; a row with none carries none', inMain( lst, '#expenses-list .clip' ).length === 1 && inMain( lst, '#expenses-list .clip' )[0].getAttribute( 'aria-label' ) === texts['exp.has-file'] && inMain( lst, '#expenses-list .clip' )[0].getAttribute( 'role' ) === 'img' );
	click( lst, inMain( lst, '#expenses-tabs button' )[1] );
	await settle();
	check( 'the mark of several files says how many', inMain( lst, '#expenses-list .clip' ).length === 1 && inMain( lst, '#expenses-list .clip' )[0].getAttribute( 'aria-label' ) === say( 'exp.has-files', 2 ) );
	const chip = inMain( lst, '#expenses-nofile' )[0];
	check( 'the chip Without attachment is a button that is off, and the list asks for no filter', chip.getAttribute( 'aria-pressed' ) === 'false' && textOf( chip ) === texts['exp.filter-nofile'] && lst.all( 'crm-expenses/list' ).every( function( call ) { return call.data.files === undefined } ) );
	const before = lst.all( 'crm-expenses/list' ).length;
	click( lst, chip );
	await settle();
	check( 'the chip asks the server for the entries that have no file, in all three tabs, and says it is on', lst.all( 'crm-expenses/list' ).length === before + 3 && lst.all( 'crm-expenses/list' ).slice( before ).every( function( call ) { return call.data.files === 'none' } ) && inMain( lst, '#expenses-nofile' )[0].getAttribute( 'aria-pressed' ) === 'true' );
	click( lst, inMain( lst, '#expenses-nofile' )[0] );
	await settle();
	check( 'a second press turns it off once more', inMain( lst, '#expenses-nofile' )[0].getAttribute( 'aria-pressed' ) === 'false' && lst.all( 'crm-expenses/list' ).slice( -3 ).every( function( call ) { return call.data.files === undefined } ) );

	// a cancelled entry keeps its files in view and offers no way to change them
	const voided = open( { hash : '#expense-3', answers : answers( {}, [ entry( 3, { state : 'void', version : 4, files : [ STORED( 31 ) ] } ) ] ) } );
	await settle();
	check( 'a cancelled entry lists its files with the link and no button to remove or to add', hasText( inMain( voided, '#expense-void' )[0], 'stored-31.pdf' ) && inMain( voided, '#expense-void a.attach-view' ).length === 1 && inMain( voided, '#expense-void button' ).length === 0 && inMain( voided, '#f-files' ).length === 0 );

	// the picture is made smaller in the browser: the wiring, with the picture and the canvas as stand-ins (the real ones are measured in Chromium by the probe of the package)
	const photo = function( over, file ) {
		const filed = FILED();
		const world_ = open( Object.assign( { hash : '#expense-2', answers : filed.answers, bitmap : { width : 4000, height : 3000 } }, over || {} ) );
		return settle().then( function() { pick( world_, [ file ?? JPEG() ] ); return settle() } ).then( function() { return world_ } );
	};
	const big_ = await photo();
	check( 'a photograph over the edge is read upright - the orientation of the picture is asked for - drawn on white ground at 2000 pixels on the long side as a JPEG of the quality of the rules, and the copy is what is sent, under the name of a JPEG',
		big_.decoded.length === 1 && big_.decoded[0][1].imageOrientation === 'from-image' && big_.drawn.length === 1 && big_.drawn[0].width === 2000 && big_.drawn[0].height === 1500 && big_.drawn[0].type === 'image/jpeg' && big_.drawn[0].quality === 0.8
		&& big_.drawn[0].ground === '#ffffff' && big_.drawn[0].calls.join() === 'fillRect,drawImage' && big_.uploads.length === 1 && big_.uploads[0].file.copy === true && big_.uploads[0].name === 'photo.jpg' );
	const upright = await photo( { bitmap : { width : 3000, height : 4000 } } );
	check( 'a picture that is upright after the orientation is drawn upright: the long side is the height', upright.drawn[0].width === 1500 && upright.drawn[0].height === 2000 );
	const small = await photo( { bitmap : { width : 1000, height : 800 } }, JPEG( 'small.jpg', 100000 ) );
	check( 'a picture that fits goes as it is: it is read, and not drawn a second time', small.drawn.length === 0 && small.uploads.length === 1 && small.uploads[0].file.name === 'small.jpg' && small.uploads[0].file.copy === undefined );
	const shot = await photo( { bitmap : { width : 1170, height : 2532 } }, { name : 'shot.png', type : 'image/png', size : 1488840 } );
	check( 'a screenshot that fits goes as it is, a PNG', shot.drawn.length === 0 && shot.uploads[0].file.name === 'shot.png' );
	const wide = await photo( { bitmap : { width : 6000, height : 4000 } }, { name : 'shot.png', type : 'image/png', size : 3000000 } );
	check( 'a PNG that does not fit becomes a JPEG on white ground at 2000 pixels', wide.drawn.length === 1 && wide.drawn[0].type === 'image/jpeg' && wide.drawn[0].width === 2000 && wide.drawn[0].ground === '#ffffff' && wide.uploads[0].name === 'shot.jpg' );
	const over = await photo( { copy : LIMIT + 1 } );
	check( 'a copy that is still over the limit is refused with the limit, and nothing is sent - there is no second pass', over.uploads.length === 0 && hasText( rowsOf( over )[1], say( 'error.crm_expenses_file_too_large', '1,9' ) ) );
	const fitsButCopyNot = await photo( { copy : LIMIT + 1 }, JPEG( 'fits.jpg', 1000000 ) );
	check( 'a copy that is over the limit is refused by the rule, there is no second pass - also where the original would have fitted', fitsButCopyNot.uploads.length === 0 && fitsButCopyNot.drawn.length === 1 && hasText( rowsOf( fitsButCopyNot )[1], say( 'error.crm_expenses_file_too_large', '1,9' ) ) );
	const strict = await photo( { strictOption : true } );
	check( 'a browser that refuses the orientation option reads the picture without it and the copy is drawn as before', strict.decoded.length === 2 && strict.decoded[1][1] === undefined && strict.drawn.length === 1 && strict.drawn[0].width === 2000 && strict.uploads.length === 1 && strict.uploads[0].file.copy === true );
	const undecodable = await photo( { bitmap : null }, JPEG( 'odd.jpg', 900000 ) );
	check( 'a picture the browser cannot read goes as it is where it fits: the server decides what it is', undecodable.drawn.length === 0 && undecodable.uploads.length === 1 && undecodable.uploads[0].file.name === 'odd.jpg' );
	const undecodableBig = await photo( { bitmap : null } );
	check( 'a picture the browser cannot read and that is over the limit is refused with the limit: no copy of nothing, nothing sent', undecodableBig.uploads.length === 0 && undecodableBig.drawn.length === 0 && hasText( rowsOf( undecodableBig )[1], say( 'error.crm_expenses_file_too_large', '1,9' ) ) );
	const nothing = await photo( { copy : null }, JPEG( 'odd.jpg', 900000 ) );
	check( 'a canvas that makes no copy leaves the original, never an empty one', nothing.uploads.length === 1 && nothing.uploads[0].file.name === 'odd.jpg' && nothing.uploads[0].file.copy === undefined );
	const nobrowser = await photo( { bitmap : undefined }, JPEG( 'old.jpg', 900000 ) );
	check( 'a browser that has no way to read a picture sends the original where it fits', nobrowser.uploads.length === 1 && nobrowser.uploads[0].file.name === 'old.jpg' );

	// both languages: the screens of the files say no key as they are
	for( const locale of [ 'de_DE', 'en_US' ] ) {

		const lw = open( { hash : '#expense-1', locale : locale, answers : FILED( { 'crm-expenses/file-add' : function() { return [ 413, { error : 'x', code : 'post_too_large', params : [ 2 ] } ] } } ).answers } );
		await settle();
		pick( lw, [ PDF( 'a.pdf', 1000 ), { name : 'x.heic', type : 'image/heic', size : 5 } ] );
		await settle();
		check( 'the screen of the files in '+ locale+ ' shows no key as it is', shown( lw.main ).filter( function( one ) { return /(?:^|[^A-Za-z0-9])(?:exp|error)\.[a-z0-9_-]+/.test( one ) } ).length === 0 && shown( lw.main ).length > 12 );
	}
	}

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

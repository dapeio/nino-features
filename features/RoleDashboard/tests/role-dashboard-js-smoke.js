/**
 *	Nino
 *	role-dashboard-js-smoke.js	What the script of the Role Dashboard feature does over the kernel's own
 *															Nino.admin.js and the Dashboard's script: it registers the page as a view
 *															of the Dashboard and draws the blocks the server sent in the order they came,
 *															each tile by the Dashboard's own tile() - a large action as one - and leaves
 *															out what it does not know; a Dashboard without views is left alone. Its panel
 *															runs over the real shell (the router, the registry of unsaved input, the
 *															dialogs); only the server is a stand-in: the roles and their counts, a block
 *															opened and set up, Add block grouped by where a block comes from, the order
 *															and the focus, a removal that asks nothing, an address read by the router, the
 *															list as it is sent (with the stamp, no address of the display, "big" only
 *															where it is on), the question about unsaved input at a change of the role, a
 *															conflict answered with Reload or Overwrite, a refusal that names a field, and
 *															the words in both languages.
 *
 *	Usage: node features/RoleDashboard/tests/role-dashboard-js-smoke.js
 *	       NINO_ROOT=../nino node features/RoleDashboard/tests/role-dashboard-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, findAll, element, documentOf, shellRouter, fire } = require( path.join( root, 'tests/harness.js' ) );

/** A file of the feature the way load() and fills() want it: from the root of the checkout */
function own( relative ) {
	return path.relative( root, fs.realpathSync( path.join( __dirname, '..', relative ) ) );
}

const words = Object.assign( fills( '_admin/text/en_US.php' ), fills( own('text/en_US.php') ) );
const requests = [];

const mount = element('div');
mount.id = 'role-dashboard-list';
const page = documentOf( mount );

// The links that were made and followed: a button of an action follows its address as a link is followed, and the stand-in page has no navigation to show it
const followed = [];
const makeElement = page.createElement;
page.createElement = function( tag ) {
	const el = makeElement( tag );
	if( String( tag ).toLowerCase() === 'a' )
		el.addEventListener( 'click', function() { followed.push( el.href ) } );
	return el;
};

const codec = shellRouter( { 'role-dashboard' : [ [ 'role-dashboard', 'role-dashboard' ] ], 'elements' : [ [ 'elements', 'elements' ], [ 'types', 'types' ] ] } );

/** A Nino as the workbench has it: its words, the router that writes the addresses, the requests kept */
function nino() {
	return {
		content : { getText : function( key ) { return words[key] ?? '' } },
		events : { bindCallback : function() {} },
		admin : { router : codec.stub( { set : function() {}, exists : codec.router.exists } ) },
	};
}

const stub = nino();
const context = vm.createContext( { console : console, document : page, Nino : stub, window : { Nino : stub, location : { hash : '' } } } );

load( '_admin/assets/Nino.admin.js', context );
stub.adminUi.api.call = function( action, payload, callback ) { requests.push( { action : action, callback : callback } ) };
load( '_admin/Nino/Modules/Dashboard/assets/admin.js', context );
load( own('assets/admin.js'), context, 'admin.js' );

const view = stub.admin.dashboard.views;
const block = ( name, extra ) => ( { art : 'tile', tile : Object.assign( { name : name, label : 'Title '+ name, count : '3', kind : 'stock', action : null, more : null, figures : [], rows : [], series : [], options : [], perm : '' }, extra ?? {} ) } );
const names = ( drawn ) => drawn === null ? null : drawn.children.map( el => el.dataset.tile );

console.log('Role Dashboard - the page as a view of the Dashboard\n');

check( 'the script registers the page under the name the server answers with', Object.hasOwn( view._renders, 'redaktion' ) === true );

const drawn = view.render( 'redaktion', { blocks : [ block( 'events:dates' ), block( 'posts:blog' ), block( 'submissions:latest' ) ] } );
check( 'the Dashboard draws the page: a grid with one card for each tile in the order of the list, the card the Dashboard\'s own tile()',
	drawn !== null && drawn.id === 'admin-dashboard-role' && names( drawn ).join() === 'events:dates,posts:blog,submissions:latest' && drawn.children.every( el => el.className.includes('admin-dashboard-tile') ) );
// The class the script sets has a rule in the feature's stylesheet, and the stylesheet has a rule for it under a query on the width that sets the columns
const sheet = fs.readFileSync( path.join( root, own('assets/admin.css') ), 'utf8' ).replace( /\/\*[\s\S]*?\*\//g, '' );
const gridClass = drawn.className.trim();
const escaped = gridClass.replace( /[.*+?^${}()|[\]\\-]/g, '\\$&' );
const media = [ ...sheet.matchAll( /@media\s*\(\s*min-width\s*:[^)]*\)\s*\{([\s\S]*?\})\s*\}/g ) ].map( m => m[1] );
check( 'the grid has one class, and the stylesheet has a rule for it', gridClass !== '' && gridClass.includes(' ') === false && new RegExp( '(^|[\\s,}])\\.'+ escaped+ '\\s*[,{]' ).test( sheet ) === true );
check( 'the stylesheet sets the columns of that class under a query on the width, from a width up', media.some( body => new RegExp( '\\.'+ escaped+ '\\s*\\{[^}]*grid-template-columns' ).test( body ) === true ) );

check( 'the order is the one of the list, not the one of the names', names( view.render( 'redaktion', { blocks : [ block( 'posts:blog' ), block( 'events:dates' ) ] } ) ).join() === 'posts:blog,events:dates' );

// The script's own render, not the Dashboard's, which catches what a view throws and shows it as empty all the same
const drawOwn = function( data ) { try { return stub.admin['role-dashboard'].page.render( data ) } catch( error ) { return error } };
const kept = ( blocks ) => { const drawn = drawOwn( { blocks : blocks } ); return drawn === null || drawn.children === undefined ? String( drawn ) : names( drawn ).join() };
const good = block( 'events:dates' );
check( 'a kind named like a property of every object is no kind of block: it is left out and the rest stays', kept( [ { art : 'toString' }, good, { art : '__proto__' }, { art : 'constructor' }, { art : 'valueOf', tile : good.tile } ] ) === 'events:dates' );
check( 'a block that is no object - null, a number, a text, a list - is left out and the rest stays', kept( [ null, good, 5, 'x', [ good ], undefined, true ] ) === 'events:dates' );
const unknown = kept( [ { art : 'html', text : 'later' }, block( 'events:dates' ), { art : 'actions' }, { art : 'note' }, null, 'x', { tile : block( 'a:b' ).tile }, { art : 'tile', tile : null }, { art : 'hasOwnProperty' } ] );
check( 'a block of a kind the script does not know, a block that is no object, a block with no kind, a block of a known kind with no data and a tile with no data are left out, and the rest stays', unknown === 'events:dates' );
check( 'actions with no list of items, or with one that is none, are left out and throw nothing: the rest stays', [ undefined, null, 'x', {}, 5 ].every( items => kept( [ { art : 'actions', items : items }, good ] ) === 'events:dates' ) );

check( 'a page with nothing to draw is no page: null, which the Dashboard shows as an empty state', view.render( 'redaktion', { blocks : [] } ) === null && view.render( 'redaktion', { blocks : [ { art : 'note' }, { art : 'actions', items : [] } ] } ) === null );
check( 'data that is no list of blocks is no page and throws nothing', [ null, undefined, 'x', 5, {}, { blocks : 'x' }, { blocks : {} } ].every( data => drawOwn( data ) === null ) );

console.log('\nRole Dashboard - actions and notes\n');

const act = ( word, address ) => ( { word : word, address : address } );
const row = ( ...items ) => ( { art : 'actions', items : items } );
const note = ( text ) => ( { art : 'note', text : text } );
const kind = ( el ) => el.dataset.tile !== undefined ? 'tile' : el.dataset.art;
const buttonsOf = ( card ) => findAll( card, el => el.tagName === 'BUTTON' );
const types = codec.router.href( 'types', [] );
const created = codec.router.href( 'elements', [ 'events', codec.router.word( 'new' ) ] );

const mixed = view.render( 'redaktion', { blocks : [ block( 'events:dates' ), row( act( 'Types', types ) ), note( 'A note' ), block( 'posts:blog' ), note( 'Last' ) ] } );
check( 'the blocks of every kind stand in the order of the list, the cards of actions and of notes between the tiles', mixed.children.map( kind ).join() === 'tile,actions,note,tile,note' );
check( 'a card of actions and a card of a note are cards of the design system, as the tiles are', mixed.children.every( el => el.className.split(' ').includes('nino-admin-card') ) );

const actions = view.render( 'redaktion', { blocks : [ row( act( 'Open <b>types</b>', types ), act( 'New event', created ) ) ] } ).children[0];
const buttons = buttonsOf( actions );
check( 'a card of actions has one button of the workbench for each action, in the order of the list, with the word of the administrator as its text',
	buttons.length === 2 && buttons.every( el => el.type === 'button' && el.className.includes('nino-admin-btn-secondary') ) && buttons[0].textContent === 'Open <b>types</b>' && buttons[1].textContent === 'New event' );
check( 'the word is text: markup in it is no element', findAll( actions, el => el.tagName === 'B' ).length === 0 );
check( 'the buttons carry no address of their own, so that nothing but the router wrote one', buttons.every( el => el.href === '' && el.attributes.href === undefined ) );

followed.length = 0;
buttons[0].click();
buttons[1].click();
check( 'a button follows the address as the router writes it, as a link is followed', followed.join() === [ types, created ].join() && types !== created );

const rawActions = [ act( 'Wrong', 'javascript:alert(1)' ), act( 'Other screen', '#nosuch' ), act( 'No tab', '#elements/nosuch' ), act( 'Stray', '#elements/types/%zz' ), act( 'No address', null ), act( 'Not text', 7 ), act( '', types ), act( 7, types ), null, 'x' ];
const mixedUp = view.render( 'redaktion', { blocks : [ row( ...rawActions, act( 'Kept', types ) ) ] } );
check( 'an address that the router does not read - a screen it has not, a tab it has not, a form of no address - has no button, and the actions beside it stay', mixedUp !== null && buttonsOf( mixedUp ).map( el => el.textContent ).join() === 'Kept' );
check( 'a card of which no action is left is no card, and the page has none either', view.render( 'redaktion', { blocks : [ row( ...rawActions ) ] } ) === null
	&& names( view.render( 'redaktion', { blocks : [ row( ...rawActions ), block( 'events:dates' ) ] } ) ).filter( name => name !== undefined ).join() === 'events:dates'
	&& view.render( 'redaktion', { blocks : [ row( ...rawActions ), block( 'events:dates' ) ] } ).children.length === 1 );
check( 'actions that are no list draw nothing and throw nothing', [ undefined, null, 'x', {}, 5 ].every( items => drawOwn( { blocks : [ { art : 'actions', items : items } ] } ) === null ) );

const text = 'Photos in landscape, please. <b>Questions</b>: [[/nino/dir]] call us.';
const noted = view.render( 'redaktion', { blocks : [ note( text ) ] } ).children[0];
check( 'a note is a card with the text of the administrator as its text: markup and keys in it stay what they are, no element is made of them', noted.dataset.art === 'note'
	&& findAll( noted, el => el.tagName === 'P' )[0].textContent === text && findAll( noted, el => el.tagName === 'B' ).length === 0 && buttonsOf( noted ).length === 0 );
check( 'a note with no text, or with text that is none, is no card', [ '', undefined, null, 7, [ 'x' ], {} ].every( value => view.render( 'redaktion', { blocks : [ note( value ), block( 'events:dates' ) ] } ).children.length === 1 ) );

console.log('\nRole Dashboard - a Dashboard without views\n');

// A workbench of an older kernel: no script of the Dashboard, so no views to register at
const old = nino();
const oldPage = documentOf( element('div') );
const oldContext = vm.createContext( { console : console, document : oldPage, Nino : old, window : { Nino : old, location : { hash : '' } } } );
load( '_admin/assets/Nino.admin.js', oldContext );
let thrown = null;
try {
	load( own('assets/admin.js'), oldContext, 'admin.js' );
} catch( error ) {
	thrown = error;
}
check( 'the script of a feature loaded where the Dashboard has no views throws nothing, registers nothing and leaves its panel', thrown === null && old.admin.dashboard === undefined && typeof old.admin['role-dashboard'].showCurrent === 'function' );

// A Dashboard that has views and no tile() would break the page at the first block: it is not registered at either
const half = nino();
const halfContext = vm.createContext( { console : console, document : oldPage, Nino : half, window : { Nino : half, location : { hash : '' } } } );
load( '_admin/assets/Nino.admin.js', halfContext );
half.admin.dashboard = { views : { _renders : {}, add : function( name, render ) { this._renders[name] = render } } };
load( own('assets/admin.js'), halfContext, 'admin.js' );
check( 'a Dashboard with views and no tile() is given no page', Object.keys( half.admin.dashboard.views._renders ).length === 0 );

// A tile whose action is large is drawn by the Dashboard's tile() with the option for it, and only that one
{
	const tile = stub.admin.dashboard.tile;
	const calls = [];
	stub.admin.dashboard.tile = function( data, options ) { calls.push( options ); return tile.apply( this, arguments ) };
	const large = block( 'events:dates' );
	large.big = true;
	view.render( 'redaktion', { blocks : [ large, block( 'posts:blog' ) ] } );
	stub.admin.dashboard.tile = tile;
	check( 'a tile of a large action is drawn as one, the one beside it as it is', calls.length === 2 && calls[0] !== undefined && calls[0].big === true && ( calls[1] === undefined || calls[1].big !== true ) );
}

// What the panel asks with weight: what the shell asks (unsaved input), the workbench's question for a changed list, and one question of its own - the one before a
// template replaces a list that holds blocks. Its weight is the one that is asked on every website, those that are being built too: the draft that is typed and not saved
// is what goes, and nothing brings it back. The workbench's scan of the weights reaches the kernel's modules only, so it is pinned here: one question, the level
// 'destructive', the words from the text files
{
	const src = fs.readFileSync( path.join( root, own('assets/admin.js') ), 'utf8' );
	const asks = [ ...src.matchAll( /adminUi\.confirm\(\s*'([a-z]+)'\s*,\s*\{([\s\S]*?)\n\t\t\t\t\t\}/g ) ];
	check( 'the panel has one question of its own with weight, at the level that is asked on every website, and no more than one', ( src.match( /adminUi\.confirm\(/g ) ?? [] ).length === 1 && asks.length === 1 && asks[0][1] === 'destructive' );
	check( 'that question says what it is about in words of the feature, a title among them, and that visitors see nothing of it', asks.length === 1 && /title\s*:\s*word\(/.test( asks[0][2] ) && /message\s*:\s*word\(/.test( asks[0][2] ) && /visitors\s*:\s*false/.test( asks[0][2] ) );
}

console.log('\nRole Dashboard - the panel\n');

// The panel runs over the real shell (the router, the registry of unsaved input, the dialogs): only the server is a stand-in
const { adminPage } = require( path.join( root, 'tests/harness.js' ) );

const wordsDe = Object.assign( fills( '_admin/text/de_DE.php' ), fills( own('text/de_DE.php') ) );
const hasClass = ( el, name ) => String( el.className ).split(/\s+/).indexOf( name ) !== -1;
const byClass = ( top, name ) => findAll( top, el => hasClass( el, name ) );
const tags = ( top, name ) => findAll( top, el => el.tagName === name.toUpperCase() );
const flat = el => el.children.length === 0 ? String( el.textContent ) : el.children.map( flat ).join('');
// An element's own text and that of what it holds
const whole = el => String( el.textContent ?? '' ) + ( el.children ?? [] ).map( whole ).join('');
const say = ( key ) => words['/_admin/role-dashboard/'+ key];
const fmt = ( key, ...values ) => values.reduce( ( text, value ) => text.replace( '%s', value ), say( key ) );
const SAVE = words['/_admin/common/savebar/save'];
const SAVED = words['/_admin/common/savebar/saved'];
const ACTIONS = say('art/actions');

const CATALOGUE = [
	{ name : 'events:dates', label : 'Dates', kind : 'stock', options : { limit : { kind : 'int', label : 'Limit', default : 5, min : 1, max : 20 }, past : { kind : 'bool', label : 'Past', default : false } }, panel : 'events', replaces : '' },
	{ name : 'posts:blog', label : 'Blog', kind : 'stock', options : [], panel : 'posts', replaces : '' },
	{ name : 'posts:drafts', label : 'Blog', kind : 'todo', options : [], panel : 'posts', replaces : '' },
	{ name : 'elements:types', label : 'Types', kind : 'stock', options : [], panel : '', replaces : '' },
];
const SOURCES = { events : 'events', posts : 'Posts', '' : '' };
const LIMITS = { blocks : 12, actions : 6, word : 40, note : 500 };
const ROLES = [ { id : 'editor', label : 'Editor', blocks : 2 }, { id : 'team', label : 'Team', blocks : 0 } ];
const STORED = {
	editor : [ { art : 'tile', tile : 'events:dates', words : { action : 'Next' }, options : { limit : 3 } }, { art : 'actions', items : [ { word : 'Types', panel : 'elements', tab : 'types', parts : [], address : '#elements/types' } ] } ],
	team : [],
};

const TEMPLATES = [
	{ id : 'blog', blocks : [ { art : 'tile', tile : 'posts:blog', options : [], words : [], big : true }, { art : 'tile', tile : 'submissions:latest', options : [], words : [] } ] },
	{ id : 'website', blocks : [ { art : 'tile', tile : 'submissions:latest', options : [], words : [] }, { art : 'actions', items : [ { word : 'Hours', panel : 'elements', tab : null, parts : [ 'locations' ], address : '#elements/locations' }, { word : 'Pages', panel : 'builder', tab : null, parts : [], address : '#builder' } ] } ] },
];

function world() {

	const h = adminPage( { 'role-dashboard' : [ [ 'role-dashboard', 'role-dashboard' ] ], 'elements' : [ [ 'elements', 'elements' ], [ 'types', 'types' ] ], 'users' : [ [ 'users', 'users' ], [ 'roles', 'roles' ] ] } );
	const mount = element('div');
	const requests = [];
	const stored = JSON.parse( JSON.stringify( STORED ) );
	const stamps = { editor : 's1', team : 't1' };

	mount.id = 'role-dashboard-list';
	h.page.appendChild( mount );
	h.show('role-dashboard');
	h.router.start();
	h.router.set( 'role-dashboard', [] );
	h.Nino.content.getText = key => words[key] ?? '';
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } };

	load( '_admin/Nino/Modules/Dashboard/assets/admin.js', h.context );
	load( own('assets/admin.js'), h.context, 'admin.js' );

	const panel = h.admin['role-dashboard'];
	const w = { h, panel, mount, requests, stored, stamps, templates : JSON.parse( JSON.stringify( TEMPLATES ) ), catalogue : CATALOGUE, limits : LIMITS };

	w.answer = ( status, body ) => { const r = requests.filter( q => q.callback !== null ).pop(); r.callback( { status : status, responseJSON : body } ); return r };
	w.opened = ( role ) => ( { role : role, label : role, blocks : JSON.parse( JSON.stringify( stored[role] ) ), stamp : stamps[role], catalogue : w.catalogue, sources : SOURCES, limits : w.limits, templates : w.templates } );
	w.start = () => { panel.showCurrent(); w.answer( 200, { roles : ROLES } ); w.answer( 200, w.opened('editor') ) };
	w.last = ( action ) => requests.filter( q => q.action === action ).pop();
	w.reply = ( request, status, body ) => request.callback( { status : status, responseJSON : body } );
	w.rows = () => byClass( mount, 'nino-admin-list-row' );
	w.titles = () => w.rows().map( r => r.dataset.row );
	w.dialog = () => h.dialogs.filter( d => d.open ).pop() ?? null;
	w.select = () => tags( mount, 'select' ).find( s => s.id === 'role-dashboard-role' );
	w.button = ( top, text ) => tags( top, 'button' ).find( b => flat( b ) === text || b.attributes['aria-label'] === text );
	w.save = () => byClass( mount, 'nino-admin-savebar' ).length === 1 ? tags( mount, 'button' ).find( b => hasClass( b, 'nino-admin-savebar-save' ) ) ?? w.button( mount, words['/_admin/common/save'] ) : null;

	return w;
}

{
	const w = world();

	check( 'the panel stands under its uri and shows with no question to the server but the list', typeof w.panel.showCurrent === 'function' );
	w.panel.showCurrent();
	check( 'showing it asks for the roles, and for nothing else', w.requests.length === 1 && w.requests[0].action === 'role-dashboard/list' );
	w.answer( 200, { roles : ROLES } );
	check( 'the role that has blocks is opened with one question for its list', w.requests.length === 2 && w.requests[1].action === 'role-dashboard/open' && w.requests[1].payload.role === 'editor' );
	w.answer( 200, w.opened('editor') );
	check( 'a row for each block, in the order of the list', w.rows().length === 2 );
	check( 'the choice of roles has one option for each role, with the number of its blocks', w.select() !== undefined && tags( w.select(), 'option' ).length === 2 && tags( w.select(), 'option' )[0].textContent.includes('2') );
}

{
	// Unknown answers: no roles is an empty state, and a failed load says so
	const w = world();
	w.panel.showCurrent();
	w.answer( 200, { roles : [] } );
	check( 'no role at all: an empty state, no choice of roles', byClass( w.mount, 'nino-admin-empty' ).length === 1 && w.select() === undefined );
}

{
	// The save: the list as typed, with the stamp, and nothing that is only for the display
	const w = world();
	w.start();
	const save = w.button( w.mount, SAVE );
	const rowOf = ( at ) => w.rows()[at];
	const open = ( at ) => fire( byClass( rowOf( at ), 'nino-admin-row-open' )[0], 'click' );
	const field = ( top, key ) => findAll( top, el => ( el.dataset.key === key || el.attributes['data-key'] === key ) && [ 'INPUT', 'TEXTAREA', 'SELECT' ].includes( el.tagName ) )[0];

	check( 'a list as it was opened is saved: the bar says so', byClass( w.mount, 'nino-admin-savebar-state' )[0].textContent.includes( SAVED ) );

	open( 0 );
	check( 'a row opens to set the block up: aria-expanded says so', byClass( rowOf( 0 ), 'nino-admin-row-open' )[0].attributes['aria-expanded'] === 'true' && field( rowOf( 0 ), 'action' ).value === 'Next' );
	check( 'a tile has its options as the kind they are: a number and a switch', field( rowOf( 0 ), 'limit' ).value === '3' && findAll( rowOf( 0 ), el => el.dataset.key === 'past' ).length > 0 && findAll( rowOf( 0 ), el => el.dataset.key === 'big' ).length > 0 );

	const word = field( rowOf( 0 ), 'action' );
	word.value = '  Soon  ';
	fire( word, 'input' );
	check( 'a change makes the bar say unsaved', byClass( w.mount, 'nino-admin-savebar-state' )[0].textContent.includes( SAVED ) === false );

	fire( save, 'click' );
	let sent = w.requests[ w.requests.length - 1 ];
	check( 'Save sends the role, the list as typed and the stamp it was opened with - no force', sent.action === 'role-dashboard/save' && sent.payload.role === 'editor' && sent.payload.stamp === 's1' && sent.payload.force === false );
	check( 'the word is trimmed, a tile with no switch stays no big one: "big" is not sent', sent.payload.blocks[0].words.action === 'Soon' && Object.hasOwn( sent.payload.blocks[0], 'big' ) === false );
	check( 'the address of the display is not sent: an action is its panel, tab and parts', JSON.stringify( sent.payload.blocks[1] ) === JSON.stringify( { art : 'actions', items : [ { word : 'Types', panel : 'elements', tab : 'types', parts : [] } ] } ) );
	check( 'while it is under way Save is off', save.disabled === true );
	w.answer( 200, { role : 'editor', blocks : [], stamp : 's2' } );
	check( 'once saved the bar says so', byClass( w.mount, 'nino-admin-savebar-state' )[0].textContent.includes( SAVED ) );

	// The next save is on the stamp the last one answered with

	// "big" is sent where it is on, and only then
	const bigRoot = findAll( rowOf( 0 ), el => el.dataset.key === 'big' )[0];
	const big = bigRoot.tagName === 'INPUT' ? bigRoot : tags( bigRoot, 'input' )[0];
	big.checked = true;
	fire( big, 'change' );
	fire( w.button( w.mount, SAVE ), 'click' );
	sent = w.requests[ w.requests.length - 1 ];
	check( 'a tile whose action is large is saved with "big" true, on the stamp the last save answered with', sent.payload.blocks[0].big === true && sent.payload.stamp === 's2' );
	w.answer( 200, { role : 'editor', blocks : [], stamp : 's3' } );

	// The order
	fire( w.button( w.mount, fmt( 'label/move-down', 'Dates' ) ), 'click' );
	check( 'the arrow moves the block one place, and the focus stays on the row that moved', byClass( w.mount, 'nino-admin-row-open' ).map( b => b.querySelector('strong').textContent ).join() === ACTIONS+ ',Dates' && w.h.doc.activeElement !== null && byClass( rowOf( 1 ), 'nino-admin-row-actions' )[0].children.includes( w.h.doc.activeElement ) );
	// The first of the list cannot go up, the last cannot go down
	check( 'the first block cannot be moved up and the last cannot be moved down', w.button( w.mount, fmt( 'label/move-up', ACTIONS ) ).disabled === true && w.button( w.mount, fmt( 'label/move-down', 'Dates' ) ).disabled === true );

	// Removing asks nothing: the list is a draft until Save
	fire( w.button( w.mount, fmt( 'label/remove', ACTIONS ) ), 'click' );
	check( 'a block is removed with no question, the list has the rest', w.dialog() === null && w.rows().length === 1 );
	fire( w.button( w.mount, SAVE ), 'click' );
	check( 'the saved list is the one without it', w.requests[ w.requests.length - 1 ].payload.blocks.length === 1 && w.requests[ w.requests.length - 1 ].payload.blocks[0].tile === 'events:dates' );
	w.answer( 200, { role : 'editor', blocks : [], stamp : 's4' } );

	fire( w.button( w.mount, say('label/add') ), 'click' );
	const dlg = w.dialog();
	const groups = byClass( dlg, 'nino-admin-pick-group' ).map( g => [ flat( byClass( g, 'nino-admin-pick-group-title' )[0] ), byClass( g, 'nino-admin-pick-name' ).map( flat ) ] );
	check( 'Add block is a choice grouped by where a block comes from: the blocks of the administrator first, then the feature or panel, the types of elements as one', JSON.stringify( groups.map( g => g[0] ) ) === JSON.stringify( [ say('group/own'), 'Posts', say('group/elements') ] ) );
	check( 'a tile that the list holds already is not offered a second time, two of one title are told apart by their kind', groups[1][1].join() === 'Blog,Blog' && flat( byClass( dlg, 'nino-admin-pick-line' )[2] ) !== flat( byClass( dlg, 'nino-admin-pick-line' )[3] ) && byClass( dlg, 'nino-admin-pick-name' ).map( flat ).includes('Dates') === false );
	fire( byClass( dlg, 'nino-admin-pick-item' )[1], 'click' );
	check( 'a chosen note is a new block at the end, open, with the focus in its text', w.rows().length === 2 && tags( rowOf( 1 ), 'input' ).length === 1 && w.h.doc.activeElement === tags( rowOf( 1 ), 'input' )[0] );
	fire( w.button( w.mount, SAVE ), 'click' );
	check( 'a note with no text is left to the server: it is sent, and the refusal puts the focus in the text', w.requests[ w.requests.length - 1 ].action === 'role-dashboard/save' );
	w.answer( 400, { code : 'role_dashboard_note', field : 'blocks.1.text', message : 'x', params : [ 280 ] } );
	check( 'the field the server named has the focus', w.h.doc.activeElement === tags( rowOf( 1 ), 'input' )[0] );
}

{
	// A list that is wrong on the screen is not sent; an address is read by the router of the workbench
	const w = world();
	w.start();
	const rowOf = ( at ) => w.rows()[at];
	const input = ( top, key ) => findAll( top, el => el.dataset.key === key && el.tagName === 'INPUT' )[0];
	fire( byClass( rowOf( 1 ), 'nino-admin-row-open' )[0], 'click' );
	const before = w.requests.length;
	const addr = input( rowOf( 1 ), 'address' );
	addr.value = 'javascript:alert(1)';
	fire( addr, 'input' );
	const testLink = tags( rowOf( 1 ), 'a' ).find( a => flat( a ) === say('label/test') );
	check( 'an address the router does not read has no "Test" link', testLink.hidden === true );
	fire( w.button( w.mount, SAVE ), 'click' );
	check( 'a list with such an address is not sent: nothing is asked, the field is marked and has the focus', w.requests.length === before && w.h.doc.activeElement === addr && flat( rowOf( 1 ) ).includes( words['/_admin/role-dashboard/error/address'] ) );
	addr.value = '#elements/types';
	fire( addr, 'input' );
	check( 'an address the router reads has a "Test" link that opens a new tab at it', testLink.hidden === false && testLink.target === '_blank' && testLink.href === '#elements/types' );
	addr.value = 'https://example.org/_admin/#elements';
	fire( addr, 'input' );
	check( 'an address pasted whole from the address bar is read from its hash', testLink.hidden === false && testLink.href === '#elements' );
	fire( w.button( w.mount, SAVE ), 'click' );
	const sent = w.requests[ w.requests.length - 1 ].payload.blocks[1].items[0];
	check( 'it is saved as the panel and tab the router read', sent.panel === 'elements' && sent.tab === null && Array.isArray( sent.parts ) );
	w.answer( 200, { role : 'editor', blocks : [], stamp : 's2' } );

	// An action with no word
	fire( w.button( w.mount, say('label/action-add') ), 'click' );
	const stay = w.requests.length;
	fire( w.button( w.mount, SAVE ), 'click' );
	check( 'an action with no word and no address is not sent either', w.requests.length === stay );
}

{
	// The role is changed with unsaved input: the shell asks; Cancel puts the choice back
	const w = world();
	w.start();
	fire( w.button( w.mount, fmt( 'label/remove', 'Dates' ) ), 'click' );
	const select = w.select();
	select.value = 'team';
	fire( select, 'change' );
	const asked = w.dialog();
	check( 'a change of the role with unsaved input is asked about by the shell, nothing is requested', asked !== null && w.requests.filter( r => r.action === 'role-dashboard/open' ).length === 1 );
	const cancel = tags( asked, 'button' ).find( b => flat( b ) === words['/_admin/common/label/cancel'] );
	fire( cancel, 'click' );
	check( 'Cancel puts the role back and keeps the list as it is typed', select.value === 'editor' && w.rows().length === 1 );

	select.value = 'team';
	fire( select, 'change' );
	const discard = tags( w.dialog(), 'button' ).find( b => b !== cancel && b.className.includes('nino-admin-btn-danger' ) ) ?? tags( w.dialog(), 'button' )[0];
	fire( discard, 'click' );
	check( 'the other answer leaves the list and asks for the role chosen', w.requests[ w.requests.length - 1 ].action === 'role-dashboard/open' && w.requests[ w.requests.length - 1 ].payload.role === 'team' );
}

{
	// A conflict: the workbench asks; Overwrite saves over what is there
	const w = world();
	w.start();
	fire( w.button( w.mount, fmt( 'label/remove', 'Dates' ) ), 'click' );
	fire( w.button( w.mount, SAVE ), 'click' );
	w.answer( 409, { code : 'role_dashboard_changed', field : 'blocks', message : 'x' } );
	const q = w.dialog();
	check( 'a changed list is a question with Reload, Overwrite and Cancel', q !== null && [ 'reload', 'overwrite' ].every( k => w.button( q, words['/_admin/common/conflict/'+ k] ) !== undefined ) );
	check( 'the question says what happened in the words of the code', flat( q ).includes( words['/_admin/error/role_dashboard_changed'] ) );
	fire( w.button( q, words['/_admin/common/conflict/overwrite'] ), 'click' );
	const resent = w.requests[ w.requests.length - 1 ];
	check( 'Overwrite sends the same list with force', resent.action === 'role-dashboard/save' && resent.payload.force === true && resent.payload.blocks.length === 1 );
	w.answer( 200, { role : 'editor', blocks : [], stamp : 'new' } );
	check( 'it is saved after that: the bar says so, the next save is on the new stamp', flat( byClass( w.mount, 'nino-admin-savebar-state' )[0] ).includes( SAVED ) );

	fire( w.button( w.mount, fmt( 'label/remove', ACTIONS ) ), 'click' );
	fire( w.button( w.mount, SAVE ), 'click' );
	check( 'the next save is not forced and carries the new stamp', w.requests[ w.requests.length - 1 ].payload.force === false && w.requests[ w.requests.length - 1 ].payload.stamp === 'new' );
	w.answer( 409, { code : 'role_dashboard_changed', field : 'blocks', message : 'x' } );
	fire( w.button( w.dialog(), words['/_admin/common/conflict/reload'] ), 'click' );
	check( 'Reload asks for the list of the role as it is stored', w.requests[ w.requests.length - 1 ].action === 'role-dashboard/open' );
	w.answer( 200, w.opened('editor') );
	check( 'and shows it: the rows are the stored ones', w.rows().length === 2 );
}

{
	// A refusal of the server names a block and a field: the block opens and the field has the focus
	const w = world();
	w.start();
	fire( w.button( w.mount, fmt( 'label/remove', ACTIONS ) ), 'click' );
	fire( w.button( w.mount, SAVE ), 'click' );
	w.answer( 400, { code : 'role_dashboard_word', field : 'blocks.0.words.action', message : 'x', params : [ 40 ] } );
	const field = findAll( w.rows()[0], el => el.dataset.key === 'action' )[0];
	check( 'a field the server names is opened, marked and has the focus', field !== undefined && w.h.doc.activeElement === field && flat( w.rows()[0] ).includes('40') );
	// A failed save keeps the list: the bar is not saved
	check( 'the list stays as it is: the bar does not say saved, and Save is on', flat( byClass( w.mount, 'nino-admin-savebar-state' )[0] ).includes( SAVED ) === false && w.button( w.mount, SAVE ).disabled === false && w.rows().length === 1 );
}

{
	// The preview: asked for when the hand rests, one request at a time, drawn as the account sees it
	const w = world();
	w.start();
	const rowOf = ( at ) => w.rows()[at];
	const first = w.last('role-dashboard/preview');
	check( 'the list is shown with one question for its preview at once: the role and the draft as the save sends it', first !== undefined && first.payload.role === 'editor' && first.payload.blocks.length === 2
		&& JSON.stringify( first.payload.blocks[1] ) === JSON.stringify( { art : 'actions', items : [ { word : 'Types', panel : 'elements', tab : 'types', parts : [] } ] } ) );
	const entries = [
		{ art : 'tile', state : 'hidden', label : 'Dates', lack : [ { item : null, area : 'Posts' } ] },
		{ art : 'actions', state : 'shown', block : { art : 'actions', items : [ { word : 'Types', address : '#elements/types' } ] }, lack : [ { item : 0, area : 'Posts' } ] },
	];
	w.reply( first, 200, { role : 'editor', blocks : entries, rolesLink : true } );
	const preview = byClass( w.mount, 'role-dashboard-preview' )[0];
	check( 'the head of the preview says whose rights it shows', flat( preview ).includes( say('preview/head') ) && say('preview/head') !== '' );
	const hidden = byClass( preview, 'role-dashboard-hidden' );
	check( 'a tile the account may not see is a card with the title and the sentence that says so - nothing else of it', hidden.length === 1 && flat( hidden[0] ) === 'Dates'+ say('preview/hidden') );
	const grid = byClass( preview, 'role-dashboard-grid' )[0];
	check( 'the page of the preview cannot be used: the buttons of its cards lead nowhere', grid.inert === true && grid.attributes.inert !== undefined );
	check( 'the blocks the account sees are drawn as the page draws them', byClass( grid, 'role-dashboard-actions' ).length === 1 );
	const notes = ( at ) => byClass( rowOf( at ), 'role-dashboard-lack' ).map( whole );
	check( 'under the row of a tile the account may not see stands why, and what the role lacks, with the way to the roles', notes( 0 )[0] === say('msg/hidden') && notes( 0 )[1].startsWith( fmt( 'msg/lacks', 'Editor', 'Posts' ) ) && tags( rowOf( 0 ), 'a' )[0].href === '#users/roles/editor' );
	check( 'under the row of actions stands which action the role lacks the right to', notes( 1 )[0].startsWith( fmt( 'msg/lacks-action', 'Editor', 'Types', 'Posts' ) ) );

	// The hand rests: one question; while it is on its way a second change waits and asks once more when it is answered
	const count = () => w.requests.filter( q => q.action === 'role-dashboard/preview' ).length;
	fire( w.button( w.mount, fmt( 'label/remove', 'Dates' ) ), 'click' );
	check( 'a change asks for nothing at once: the page is drawn from the last answer without the block, and the question waits for the hand to rest', count() === 1 && byClass( preview, 'role-dashboard-hidden' ).length === 0 );
	w.h.runTimers();
	check( 'when the hand rests one question goes out, with the draft as it stands', count() === 2 && w.last('role-dashboard/preview').payload.blocks.length === 1 );
	const pending = w.last('role-dashboard/preview');
	fire( w.button( w.mount, fmt( 'label/remove', ACTIONS ) ), 'click' );
	w.h.runTimers();
	check( 'while a question is on its way no second goes out', count() === 2 );
	w.reply( pending, 200, { role : 'editor', blocks : [ entries[1] ], rolesLink : false } );
	check( 'once it is answered the draft that changed meanwhile is asked for, once', count() === 3 && w.last('role-dashboard/preview').payload.blocks.length === 0 );
	w.reply( w.last('role-dashboard/preview'), 200, { role : 'editor', blocks : [], rolesLink : false } );
	check( 'a draft with no block is the empty state, and no question is left', count() === 3 && byClass( w.mount, 'role-dashboard-preview' )[0].children.some( el => hasClass( el, 'nino-admin-empty' ) ) );
}

{
	// A draft that is not finished is left out of the question, a refusal keeps the last page and says so, an answer for another role is not drawn
	const w = world();
	w.start();
	const first = w.last('role-dashboard/preview');
	w.reply( first, 200, { role : 'editor', blocks : [ { art : 'tile', state : 'shown', block : { art : 'tile', tile : null }, lack : [] }, { art : 'actions', state : 'shown', block : { art : 'actions', items : [ { word : 'Types', address : '#elements/types' } ] }, lack : [ { item : 0, area : 'Posts' } ] } ], rolesLink : false } );
	check( 'the sentence of a lack stands, and no link to the roles where the account may not open them', byClass( w.mount, 'role-dashboard-lack' ).length === 1 && tags( w.mount, 'a' ).filter( a => flat( a ) === say('label/roles') ).length === 0 );
	fire( w.button( w.mount, say('label/add') ), 'click' );
	fire( byClass( w.dialog(), 'nino-admin-pick-item' )[0], 'click' );
	fire( w.button( w.mount, say('label/add') ), 'click' );
	fire( byClass( w.dialog(), 'nino-admin-pick-item' )[1], 'click' );
	w.h.runTimers();
	const blank = w.last('role-dashboard/preview');
	check( 'a row of actions with no word and no address, and a note with no text, are not asked about', blank.payload.blocks.length === 2 );
	w.reply( blank, 500, { code : 'x' } );
	check( 'where the server refuses the question the last page stays and the preview says it is not current', flat( byClass( w.mount, 'role-dashboard-preview' )[0] ).includes( say('preview/failed') ) && byClass( w.mount, 'role-dashboard-actions' ).length === 1 );

}

{
	// The role is changed while a question is on its way: what it answers is not drawn, and the role that is open is asked for
	const w = world();
	w.start();
	const stale = w.last('role-dashboard/preview');
	const select = w.select();
	select.value = 'team';
	fire( select, 'change' );
	w.reply( w.last('role-dashboard/open'), 200, w.opened('team') );
	w.reply( stale, 500, { code : 'x' } );
	check( 'the answer for a role that is not open any more - even a refusal - is not drawn', flat( w.mount ).includes( say('preview/failed') ) === false );
	const next = w.last('role-dashboard/preview');
	check( 'the role that is open is asked for as soon as the answer is in', next !== stale && next.payload.role === 'team' );
}

{
	// Fill from template: the button is there where the server offers a template, and not where it offers none
	const w = world();
	w.templates = [];
	w.start();
	const hidden = tags( w.mount, 'button' ).find( b => b.id === 'role-dashboard-template' );
	check( 'a website with no template has no button for it', hidden !== undefined && hidden.hidden === true );
	const v = world();
	v.templates = [ { id : 'nosuch', blocks : TEMPLATES[0].blocks }, { id : 'blog', blocks : [] }, { id : 'blog', blocks : TEMPLATES[0].blocks } ];
	v.start();
	fire( v.button( v.mount, say('label/template') ), 'click' );
	check( 'a template the script has no words for, and one with no block, is not offered', byClass( v.dialog(), 'nino-admin-pick-item' ).length === 1 );
}

{
	// A list that has blocks is replaced after one question, and only if the answer is the one that goes on; nothing is written before Save
	const w = world();
	w.start();
	const before = w.requests.length;
	const button = w.button( w.mount, say('label/template') );
	check( 'the button is there, next to Add block', button !== undefined && button.hidden !== true );
	fire( button, 'click' );
	const pick = w.dialog();
	check( 'it opens a choice of the templates of the server, with their words', byClass( pick, 'nino-admin-pick-item' ).length === 2 && flat( pick ).includes( say('template/blog') ) && flat( pick ).includes( say('template/website-desc') ) );
	fire( byClass( pick, 'nino-admin-pick-item' )[0], 'click' );
	const ask = w.dialog();
	check( 'a list with blocks is asked about, once, in the words of the feature - and nothing is changed or sent yet', ask !== null && ask !== pick && flat( ask ).includes( fmt( 'confirm/template', say('template/blog') ) ) && w.rows().length === 2 && w.requests.length === before );
	const cancel = tags( ask, 'button' ).find( b => flat( b ) === words['/_admin/common/label/cancel'] );
	fire( cancel, 'click' );
	check( 'Cancel keeps the list as it is, and the bar says it is not changed', w.dialog() === null && w.rows().length === 2 && byClass( w.mount, 'nino-admin-savebar-state' )[0].textContent.includes( SAVED ) && w.requests.length === before );

	fire( w.button( w.mount, say('label/template') ), 'click' );
	fire( byClass( w.dialog(), 'nino-admin-pick-item' )[1], 'click' );
	fire( w.button( w.dialog(), say('confirm/template-title') ), 'click' );
	check( 'the answer that goes on replaces the list with the blocks of the template, in its order - still nothing sent', w.dialog() === null && w.rows().length === 2 && w.titles().length === 2 && flat( w.rows()[1] ).includes( ACTIONS ) && w.requests.length === before );
	check( 'the bar says the list is changed, as it does for every change', byClass( w.mount, 'nino-admin-savebar-state' )[0].textContent.includes( SAVED ) === false );
	fire( w.button( w.mount, SAVE ), 'click' );
	const sent = w.requests[ w.requests.length - 1 ];
	check( 'Save writes the list of the template: its blocks, the stamp the list was opened with, and no address of the display', sent.action === 'role-dashboard/save' && sent.payload.stamp === 's1' && sent.payload.blocks.length === 2
		&& sent.payload.blocks[0].tile === 'submissions:latest' && sent.payload.blocks[1].items.map( i => i.word ).join() === 'Hours,Pages' && sent.payload.blocks[1].items.every( i => Object.hasOwn( i, 'address' ) === false ) && sent.payload.blocks[1].items[0].parts[0] === 'locations' );
}

{
	// An empty list is filled with no question at all, and a template that was applied can be changed like any list
	const w = world();
	w.start();
	const select = w.select();
	select.value = 'team';
	fire( select, 'change' );
	w.reply( w.last('role-dashboard/open'), 200, w.opened('team') );
	fire( w.button( w.mount, say('label/template') ), 'click' );
	fire( byClass( w.dialog(), 'nino-admin-pick-item' )[0], 'click' );
	check( 'a list with no block is filled at once: no question, the blocks of the template stand in it', w.dialog() === null && w.rows().length === 2 );
	check( 'the tile of the template whose action is large keeps it', ( () => { const open = byClass( w.rows()[0], 'nino-admin-row-open' )[0]; fire( open, 'click' ); const big = findAll( w.rows()[0], el => el.dataset.key === 'big' )[0]; const input = big.tagName === 'INPUT' ? big : tags( big, 'input' )[0]; return input.checked === true } )() );
	fire( w.button( w.mount, fmt( 'label/remove', flat( byClass( w.rows()[1], 'nino-admin-row-open' )[0].querySelector('strong') ) ) ), 'click' );
	check( 'a block of the template is removed like any other', w.rows().length === 1 );
}

{
	// A tile that the list holds and the catalogue of this account has not: the account does not see it, and it stays as it is saved. The row says so, with the name as its title
	const w = world();
	w.stored.editor.push( { art : 'tile', tile : 'users:summary', words : {}, options : [] } );
	w.start();
	const row = w.rows()[2];
	check( 'a tile the catalogue of the account does not have is a row with its name as the title and the sentence that the account does not see it, not that the website has none', whole( row ).includes( 'users:summary' ) && whole( row ).includes( say('row/unseen') ) && words['/_admin/role-dashboard/row/unseen'] !== undefined && Object.hasOwn( words, '/_admin/role-dashboard/row/unknown' ) === false );
	fire( byClass( row, 'nino-admin-row-open' )[0], 'click' );
	check( 'its editor says it as well', ( whole( row ).match( new RegExp( say('row/unseen').replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ), 'g' ) ) ?? [] ).length === 2 );
	fire( w.button( w.mount, SAVE ), 'click' );
	check( 'it is saved with the list as it is', w.requests[ w.requests.length - 1 ].payload.blocks[2].tile === 'users:summary' );
}

{
	// The note is one line: its field is an input, which takes no line break
	const w = world();
	w.start();
	fire( w.button( w.mount, say('label/add') ), 'click' );
	fire( byClass( w.dialog(), 'nino-admin-pick-item' )[1], 'click' );
	const input = findAll( w.rows()[2], el => el.dataset.key === 'text' )[0];
	check( 'the field of a note is one line: an input of the type text, no textarea', input !== undefined && input.tagName === 'INPUT' && input.type === 'text' && tags( w.rows()[2], 'textarea' ).length === 0 );
}

{
	// A full list: Add block is off and says why, one less is not off
	const w = world();
	w.limits = Object.assign( {}, LIMITS, { blocks : 3 } );
	w.start();
	const add = w.button( w.mount, say('label/add') );
	check( 'a list below its limit can be added to', add.disabled !== true );
	fire( add, 'click' );
	fire( byClass( w.dialog(), 'nino-admin-pick-item' )[1], 'click' );
	check( 'a list at its limit has Add block off, and says how many blocks there are room for', w.button( w.mount, say('label/add') ).disabled === true && flat( w.mount ).includes( fmt( 'msg/full', 3 ) ) );
	fire( w.button( w.mount, fmt( 'label/remove', 'Dates' ) ), 'click' );
	check( 'a block less and the button adds one', w.button( w.mount, say('label/add') ).disabled !== true && flat( w.mount ).includes( fmt( 'msg/full', 3 ) ) === false );
}

{
	// A tile that another stands in for is not offered; the one that stands in is
	const w = world();
	w.catalogue = CATALOGUE.concat( [ { name : 'posts:new', label : 'New posts', kind : 'stock', options : [], panel : 'posts', replaces : 'posts:blog' } ] );
	w.start();
	fire( w.button( w.mount, say('label/add') ), 'click' );
	const offered = byClass( w.dialog(), 'nino-admin-pick-name' ).map( flat );
	check( 'a tile another tile stands in for is not offered, the tile that stands in for it is', offered.includes( 'New posts' ) && offered.filter( name => name === 'Blog' ).length === 1 && offered.length === 5 );
}

{
	// An action that was just added has no screen yet: it is never asked about, whatever has been typed, and the rest of the draft is asked about all the same
	const w = world();
	w.start();
	w.reply( w.last('role-dashboard/preview'), 200, { role : 'editor', blocks : [ { art : 'tile', state : 'hidden', label : 'Dates', lack : [] }, { art : 'actions', state : 'shown', block : { art : 'actions', items : [ { word : 'Types', address : '#elements/types' } ] }, lack : [] } ], rolesLink : false } );
	fire( w.button( w.mount, say('label/add') ), 'click' );
	fire( byClass( w.dialog(), 'nino-admin-pick-item' )[0], 'click' );
	const word = findAll( w.rows()[2], el => el.dataset.key === 'word' )[0];
	word.value = 'Soon';
	fire( word, 'input' );
	w.h.runTimers();
	const asked = w.last('role-dashboard/preview').payload.blocks;
	check( 'an action with a word and no screen is left out of the question, the blocks beside it are asked about', asked.length === 2 && asked.every( block => block.art !== 'actions' || block.items.every( item => item.panel !== '' ) ) );
}

{
	// What the server says of an action is said of the action it means: the server counts the actions that were asked about, the screen counts the same
	const w = world();
	w.stored.editor[1] = { art : 'actions', items : [ { word : 'One', panel : 'elements', tab : 'types', parts : [], address : '#elements/types' }, { word : '', panel : 'elements', tab : 'types', parts : [], address : '#elements/types' }, { word : 'Three', panel : 'elements', tab : 'types', parts : [], address : '#elements/types' } ] };
	w.start();
	const asked = w.last('role-dashboard/preview');
	check( 'the action with no word is not asked about', asked.payload.blocks[1].items.map( item => item.word ).join() === 'One,Three' );
	w.reply( asked, 200, { role : 'editor', blocks : [ { art : 'tile', state : 'hidden', label : 'Dates', lack : [] }, { art : 'actions', state : 'shown', block : { art : 'actions', items : [ { word : 'One', address : '#elements/types' }, { word : 'Three', address : '#elements/types' } ] }, lack : [ { item : 1, area : 'Posts' } ] } ], rolesLink : false } );
	const lines = byClass( w.rows()[1], 'role-dashboard-lack' ).map( whole );
	check( 'the sentence of a lack names the action the server meant, though an action with no word stands before it', lines.length === 1 && lines[0] === fmt( 'msg/lacks-action', 'Editor', 'Three', 'Posts' ) );
}

{
	// Every key the script asks for is a fill in both languages, and they differ
	const src = fs.readFileSync( path.join( root, own('assets/admin.js') ), 'utf8' );
	const keys = new Set( [ ...src.matchAll( /word\(\s*'([^']+)'/g ) ].map( m => m[1] ) );
	const missing = [ ...keys ].filter( k => !( ( '/_admin/role-dashboard/'+ k ) in words ) || !( ( '/_admin/role-dashboard/'+ k ) in wordsDe ) || words['/_admin/role-dashboard/'+ k] === '' || wordsDe['/_admin/role-dashboard/'+ k] === '' );
	check( 'every key the panel asks for has a fill in both languages', keys.size > 20 && missing.length === 0 );
	const codes = [ 'role', 'blocks', 'block', 'tile', 'option', 'word', 'note', 'items', 'address', 'changed', 'stored', 'write' ];
	check( 'every code the server answers with has a sentence in both languages, the two differ', codes.every( c => { const k = '/_admin/error/role_dashboard_'+ c; return words[k] !== undefined && wordsDe[k] !== undefined && words[k] !== '' && wordsDe[k] !== '' && words[k] !== wordsDe[k] } ) );
	const own_ = Object.keys( words ).filter( k => k.startsWith('/_admin/role-dashboard/') ).sort().join();
	check( 'both languages have the same keys', own_ === Object.keys( wordsDe ).filter( k => k.startsWith('/_admin/role-dashboard/') ).sort().join() );
}

done();

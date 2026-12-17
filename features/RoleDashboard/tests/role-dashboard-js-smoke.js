/**
 *	Nino
 *	role-dashboard-js-smoke.js	What the script of the Role Dashboard feature does over the kernel's own
 *															Nino.admin.js and the Dashboard's script: it registers the page as a view
 *															of the Dashboard and draws the blocks the server sent in the order they came,
 *															each tile by the Dashboard's own tile(), and leaves out what it does not know;
 *															a Dashboard without views is left alone; and its panel lists the roles that
 *															have a list. Only Nino itself is a stand-in: the requests are kept for the
 *															test to answer, and the words are the ones of the text files.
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
const { check, done, fills, load, findAll, element, documentOf, shellRouter } = require( path.join( root, 'tests/harness.js' ) );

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

console.log('\nRole Dashboard - the panel\n');

// The shell shows a panel by calling Nino.admin[ <uri of the panel> ].showCurrent(): the panel stands under its uri, hyphen and all
const standing = Object.keys( stub.admin ).filter( key => stub.admin[key] !== null && typeof stub.admin[key] === 'object' && stub.admin[key].uri !== undefined );
check( 'the panel stands under its own uri in Nino.admin, which is where the workbench looks for it', standing.length === 1 && stub.admin[standing[0]].uri === standing[0] && typeof stub.admin[standing[0]].showCurrent === 'function' );

const answer = ( status, body ) => requests.filter( r => r.action === 'role-dashboard/list' ).pop().callback( status, body );
stub.admin['role-dashboard'].showCurrent();
answer( 200, { roles : [ { id : 'editor', label : 'Editor', blocks : 3 }, { id : 'team', label : '<i>Team</i>', blocks : 1 } ] } );
const rows = findAll( mount, el => el.className.includes('nino-admin-list-row') );
check( 'the panel lists the roles that have a list, one row each, the label as text and the number of blocks under it; one block has its own word',
	rows.length === 2 && rows[0].dataset.row === 'editor' && findAll( rows[0], el => el.tagName === 'STRONG' )[0].textContent === 'Editor' && findAll( rows[0], el => el.tagName === 'SMALL' )[0].textContent === words['/_admin/role-dashboard/count/many'].replace( '%s', '3' )
	&& findAll( rows[1], el => el.tagName === 'SMALL' )[0].textContent === words['/_admin/role-dashboard/count/one'] && findAll( rows[1], el => el.tagName === 'I' ).length === 0 );
check( 'the words of a count are different for one and for more, and neither is empty', words['/_admin/role-dashboard/count/one'] !== '' && words['/_admin/role-dashboard/count/many'] !== '' && words['/_admin/role-dashboard/count/one'] !== words['/_admin/role-dashboard/count/many']
	&& words['/_admin/role-dashboard/count/many'].includes('%s') === true );

stub.admin['role-dashboard'].showCurrent();
answer( 200, { roles : [] } );
const empty = findAll( mount, el => el.className.includes('nino-admin-empty') );
check( 'with no role that has a list it says so in an empty state and lists nothing', empty.length === 1 && words['/_admin/role-dashboard/empty'] !== '' && findAll( mount, el => el.className.includes('nino-admin-list-row') ).length === 0 );

done();

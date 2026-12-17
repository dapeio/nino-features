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

const codec = shellRouter( { 'role-dashboard' : [ [ 'role-dashboard', 'role-dashboard' ] ] } );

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
const unknown = view.render( 'redaktion', { blocks : [ { art : 'note', text : 'later' }, block( 'events:dates' ), { art : 'actions' }, null, 'x', { tile : block( 'a:b' ).tile }, { art : 'tile', tile : null }, { art : 'hasOwnProperty' } ] } );
check( 'a block of a kind the script does not know, a block that is no object, a block with no kind and a tile with no data are left out, and the rest stays', names( unknown ).join() === 'events:dates' );

check( 'a page with nothing to draw is no page: null, which the Dashboard shows as an empty state', view.render( 'redaktion', { blocks : [] } ) === null && view.render( 'redaktion', { blocks : [ { art : 'note' } ] } ) === null );
check( 'data that is no list of blocks is no page and throws nothing', [ null, undefined, 'x', 5, {}, { blocks : 'x' }, { blocks : {} } ].every( data => drawOwn( data ) === null ) );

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

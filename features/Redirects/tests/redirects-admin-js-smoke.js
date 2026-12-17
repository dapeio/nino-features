/**
 *	Nino features
 *	redirects-admin-js-smoke.js	What the script of the panel does with the address, over the kernel's stand-in of a page, the real Nino.adminUi and the
 *											real router of the workbench, a few pins:
 *
 *											A. the tabs and the probe are words: @missing and @probe, written as they are, and the rules are the screen as it starts
 *											B. what the panel writes into the address is read back by the router as the same screen and the same parts
 *											C. an address the panel does not know - a key where a word stands, a word it has not - is the rules
 *											D. the standard actions of a row of the rules and of the addresses nothing answered are icon buttons that carry their name
 *											E. the chosen rules are deleted with one question (the number and up to ten addresses), one request each, one after the other; a run that
 *											   a refusal or a failure keeps from the end says the number that really went, leaves the rest chosen, and reads the table once
 *											F. the chosen addresses nothing answered are removed the same way with no question, and an address that is no path is never sent
 *
 *											The helpers - check(), done(), findAll(), fire(), element(), documentOf(), load() and shellRouter() - are those of tests/harness.js
 *											of the checkout, three levels up or the one NINO_ROOT names. redirects-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Redirects/tests/redirects-admin-js-smoke.js
 *	       NINO_ROOT=../nino node features/Redirects/tests/redirects-admin-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, documentOf, shellRouter } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const words = fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) );
const workbench = fills('_admin/text/en_US.php');

const LIST = {
	rules : [], routes : [], misses : [ { path : '/old', count : 2, last : '2026-01-01 10:00:00' } ], statuses : [ 301, 302 ], recording : true, limit : 500, notes : [],
};

/** The script in a page of its own, over the router of the workbench: the address is a hash, the requests are answered by the test */
function world( hash ) {

	const page = element('div');
	const list = element('div');
	const probe = element('div');
	const requests = [];
	const state = { hash : hash ?? '#redirects' };

	list.id = 'redirects-list';
	probe.id = 'redirects-probe';
	page.appendChild( list );
	page.appendChild( probe );

	const doc = documentOf( page );
	const dialogs = [];

	doc.documentElement = { lang : 'en-US' };
	doc.body = element('body');
	doc.activeElement = null;
	doc.createElement = function( tag ) {

		const created = element( tag );

		// A dialog opens and closes the way a browser's does
		if( tag === 'dialog' ) {
			created.open = false;
			created.showModal = function() { created.open = true; created.modal = true };
			created.close = function() { created.open = false; fire( created, 'close' ) };
			dialogs.push( created );
		}

		return created;
	};

	// The router of the workbench itself, over the panes this panel has: what the panel writes is read back by it
	const codec = shellRouter( { redirects : [ [ 'redirects', 'redirects' ], [ 'redirects-settings', 'settings' ] ] } );
	const router = codec.stub( {
		current : function() { return codec.read( state.hash ) },
		isActive : function() { return true },
		go : function( panel, parts ) { state.hash = codec.check( panel, parts ) },
		set : function( panel, parts ) { state.hash = codec.check( panel, parts ) },
	} );

	const Nino = {
		dir : '/site',
		events : { bindCallback : function() {} },
		content : { getText : function( key ) { return words[key] ?? workbench[key] ?? '' } },
		http : { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } },
		admin : { router : router, dirty : { register : function() {}, isDirty : function() { return false }, refresh : function() {}, guard : function( names, proceed ) { proceed() } }, workLocale : { current : 'en_US', native : 'en_US' } },
	};

	const sandbox = { console : console, document : doc, Nino : Nino, URL : URL, encodeURIComponent : encodeURIComponent, CSS : { escape : function( value ) { return String( value ) } } };

	sandbox.window = { Nino : Nino, location : { hash : '', href : 'http://workbench.test/_admin/' }, setTimeout : function() { return 0 }, clearTimeout : function() {} };

	const context = vm.createContext( sandbox );

	load( '_admin/assets/Nino.admin.js', context );
	load( relative, context );

	const w = {
		Nino : Nino, doc : doc, list : list, probe : probe, state : state, codec : codec, panel : Nino.admin.redirects, requests : requests, dialogs : dialogs,
		// The answer of the server to the request that was sent last
		answer : function( status, body ) { requests.shift().callback( { status : status, responseJSON : body } ) },
		// The shell shows the panel at an address, and the server answers the list
		at : function( where, extra ) {
			state.hash = where;
			w.panel.showCurrent();
			requests.shift().callback( { status : 200, responseJSON : Object.assign( JSON.parse( JSON.stringify( LIST ) ), extra ?? {} ) } );
		},
	};

	return w;
}

const hidden = function( node ) { return node.classList.contains('admin-hidden') };
// The tab of the strip that is active
const open = function( w ) { return findAll( w.list, function( node ) { return String( node.className ).indexOf('nino-admin-tab is-active') !== -1 } ).map( function( node ) { return node.textContent } ).join() };

// --- A. the words ------------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.at('#redirects');
	check( 'A. the rules are the screen as it starts: the tab of the rules is active and the address is the panel', open( w ) === words['/_admin/redirects/tab/rules'] && w.state.hash === '#redirects' && hidden( w.probe ) === true );

	w.at('#redirects/redirects/@missing');
	check( 'A. the word @missing is the tab of the addresses nothing answered, and the address keeps it', open( w ).indexOf( words['/_admin/redirects/tab/missing'] ) === 0 && w.state.hash === '#redirects/redirects/@missing' );

	w.at('#redirects/redirects/@probe');
	check( 'A. the word @probe is the probe, a level of its own: the list is behind it', hidden( w.probe ) === false && hidden( w.list ) === true && w.state.hash === '#redirects/redirects/@probe' );

	check( 'A. every address the panel wrote or drew was read back by the router as the same screen and the same parts, the words as words', w.codec.mismatches.length === 0 && w.codec.written.some( function( written ) { return typeof written.parts[0] === 'object' && String( written.parts[0] ) === '@probe' } )
		&& w.codec.written.some( function( written ) { return typeof written.parts[0] === 'object' && String( written.parts[0] ) === '@missing' } ) );
}

// --- the way to the settings is an address the router writes -----------------------------------------------------------------------

{
	const w = world();

	w.at( '#redirects/redirects/@missing', { recording : false } );

	const links = findAll( w.list, function( node ) { return node.tagName === 'A' && node.href !== undefined && String( node.href ).indexOf('#redirects') === 0 } );

	check( 'A. where remembering is off the second tab says so, with a link to the tab of the settings: the address the router writes for it, #redirects/settings, which it reads back as that tab', links.length === 1 && links[0].href === '#redirects/settings' && w.codec.read( links[0].href ).panel === 'redirects-settings' );
}

// --- C. what the panel does not know -------------------------------------------------------------------------------------------

{
	[ [ '#redirects/redirects/probe', 'a key' ], [ '#redirects/redirects/%40probe', 'a key written as the word' ], [ '#redirects/redirects/@zzz', 'a word it has not' ], [ '#redirects/redirects/missing', 'a key' ] ].forEach( function( pair ) {

		const w = world();

		w.at( pair[0] );
		check( 'C. '+ pair[0]+ ' ('+ pair[1]+ ') is no tab of the panel: the rules stand and the address is written over by the one of the rules', open( w ) === words['/_admin/redirects/tab/rules'] && w.state.hash === '#redirects' && hidden( w.probe ) === true );
	} );
}

// --- D. the standard actions of a row -----------------------------------------------------------------------------------------------

{
	const w = world();

	w.at( '#redirects', {
		rules : [ { from : '/a', to : '/b', status : 301, subtree : false, hits : 0, last : '' }, { from : '/c', to : '/d', status : 301, subtree : false, hits : 0, last : '' } ],
		misses : [ { path : '/old', count : 2, last : '2026-01-01 10:00:00' }, { path : '/gone', count : 1, last : '2026-01-01 10:00:00' } ],
	} );

	const dump = function( node ) { return node.tagName+ JSON.stringify( node.attributes ?? {} )+ ( node.children ?? [] ).map( dump ).join('') };
	const drawn = function( button, icon ) { const svg = findAll( button, function( node ) { return node.tagName === 'SVG' } )[0]; return svg !== undefined && dump( svg ) === dump( w.Nino.adminUi.icon( icon ) ) };
	// The title is the word of the action, the aria-label names the word and the address of the row
	const iconOf = function( row, word, label, icon ) {
		return findAll( row, function( node ) {
			return node.tagName === 'BUTTON' && drawn( node, icon ) && node.getAttribute('aria-label') === label && node.title === word && node.textContent === '' && String( node.className ).indexOf('nino-admin-btn-icon') !== -1;
		} );
	};
	const rowOf = function( uri ) { return findAll( w.list, function( node ) { return node.tagName === 'TR' && node.dataset.row === uri } )[0] };
	const buttonsOf = function( row ) { return findAll( row, function( node ) { return node.tagName === 'BUTTON' } ) };
	const of = function( key, uri ) { return words['/_admin/redirects/label/'+ key].replace( '%s', uri ) };

	[ '/a', '/c' ].forEach( function( uri ) {

		const rule = rowOf( uri );
		const ruleButtons = buttonsOf( rule );

		check( 'D. the rule of '+ uri+ ' has Edit and Delete as icon buttons, the title the word and the label naming its address, Delete red and last', ruleButtons.length === 2
			&& iconOf( rule, words['/_admin/redirects/label/edit'], of( 'edit-of', uri ), 'pencil' ).length === 1 && iconOf( rule, workbench['/_admin/common/label/delete'], of( 'delete-of', uri ), 'trash-2' ).length === 1
			&& ruleButtons[1] === iconOf( rule, workbench['/_admin/common/label/delete'], of( 'delete-of', uri ), 'trash-2' )[0] && String( ruleButtons[1].className ).indexOf('nino-admin-btn-danger') !== -1 );
	} );

	[ '/old', '/gone' ].forEach( function( uri ) {

		const miss = rowOf( uri );
		const missButtons = buttonsOf( miss );

		check( 'D. the address '+ uri+ ' nothing answered keeps its word button to make a rule, and Remove is an icon button naming the address, red and last', missButtons.length === 2 && missButtons[0].textContent === words['/_admin/redirects/label/make']
			&& iconOf( miss, workbench['/_admin/common/label/remove'], of( 'remove-of', uri ), 'trash-2' ).length === 1 && missButtons[1] === iconOf( miss, workbench['/_admin/common/label/remove'], of( 'remove-of', uri ), 'trash-2' )[0] && String( missButtons[1].className ).indexOf('nino-admin-btn-danger') !== -1 );
	} );

	check( 'D. the six Edit, Delete and Remove buttons of the rows say six different labels', new Set( buttonsOf( w.list ).filter( function( node ) { return [ words['/_admin/redirects/label/edit'], workbench['/_admin/common/label/delete'], workbench['/_admin/common/label/remove'] ].indexOf( node.title ) !== -1 } ).map( function( node ) { return node.getAttribute('aria-label') } ) ).size === 6 );
}

// --- E, F. several rows at once ------------------------------------------------------------------------------------------------

const classOf = function( node, name ) { return String( node.className ).split(/\s+/).indexOf( name ) !== -1 };
const sentence = function( key, ...values ) { let at = 0; return words[key].replace( /%[sdn]/g, function( token ) { return at < values.length ? values[at++] : token } ) };
// A refusal the server words with a code of its own, and the sentence the panel makes of it
const REFUSED = { code : 'redirects_taken', params : [ '/x' ] };
const REASON = sentence( '/_admin/error/redirects_taken', '/x' );
// The text of an element and of all it holds: the stand-in keeps textContent as a field of its own beside the children
const everyText = function( root ) { return findAll( root, function() { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
// A note is a paragraph of text
const noteText = function( note ) { return note.textContent };

/** The page with the table of the rules and the addresses nothing answered, and a spy on what is drawn: how often the tables were made, and how often rows were set */
function many( rules, misses ) {

	const w = world();
	const spy = { tables : 0, setRows : 0, by : {} };
	const table = w.Nino.adminUi.table;

	w.Nino.adminUi.table = function( options ) {

		const handle = table.call( w.Nino.adminUi, options );
		const setRows = handle.setRows;

		spy.tables++;
		handle.setRows = function( ...args ) { spy.setRows++; return setRows.apply( handle, args ) };
		spy.by[ options.rowKey === 'from' ? 'redirects-rules' : 'redirects-missing' ] = handle;

		return handle;
	};

	w.at( '#redirects', {
		rules : rules.map( function( from ) { return { from : from, to : '/to', status : 301, subtree : false, hits : 0, last : '' } } ),
		misses : misses.map( function( path ) { return { path : path, count : 1, last : '2026-01-01 10:00:00' } } ),
	} );

	const pane = function( id ) { return findAll( w.list, function( node ) { return node.id === id } )[0] };
	const tags = function( root, tag ) { return findAll( root, function( node ) { return node.tagName === tag } ) };
	const bar = function( id ) { return findAll( pane( id ), function( node ) { return classOf( node, 'nino-admin-table-selection' ) } )[0] };

	return Object.assign( w, { spy : spy, pane : pane, tags : tags, bar : bar,
		rows : function( id ) { return tags( pane( id ), 'TR' ).filter( function( row ) { return row.dataset.row !== undefined } ).map( function( row ) { return row.dataset.row } ) },
		choose : function( id, uri ) {
			const row = tags( pane( id ), 'TR' ).filter( function( node ) { return node.dataset.row === uri } )[0];
			const box = tags( row, 'INPUT' )[0];
			box.checked = true;
			fire( box, 'click' );
		},
		// The keys the table of that pane holds chosen: what it keeps, in the rows the search hides as well
		chosen : function( id ) { return spy.by[id].selected().length },
		press : function( id, at ) { fire( tags( bar( id ), 'BUTTON' )[at], 'click' ) },
		open : function() { return w.dialogs.filter( function( dialog ) { return dialog.open } ).pop() ?? null },
		notes : function( id ) { return findAll( pane( id ), function( node ) { return classOf( node, 'redirects-bulk-note' ) } ) },
	} );
}

{
	const addresses = Array.from( { length : 14 }, function( _, at ) { return '/alt/seite-'+ ( at + 1 ) } );
	const w = many( addresses, [] );
	const delay = words['/_admin/redirects/select/rules-page'];

	check( 'E. the table of the rules has a box in every row, one in the head, and a bar over it with Delete as its first button, red', w.rows('redirects-rules').length === 14 && w.bar('redirects-rules') !== undefined
		&& w.tags( w.bar('redirects-rules'), 'BUTTON' )[0].textContent === workbench['/_admin/common/label/delete'] && classOf( w.tags( w.bar('redirects-rules'), 'BUTTON' )[0], 'nino-admin-btn-danger' ) );
	check( 'E. the box of the head is named by the word of the panel', w.tags( w.pane('redirects-rules'), 'INPUT' ).some( function( box ) { return box.getAttribute('aria-label') === delay } ) );

	addresses.slice( 0, 12 ).forEach( function( uri ) { w.choose( 'redirects-rules', uri ) } );

	const tables = w.spy.tables;

	w.press( 'redirects-rules', 0 );

	const dialog = w.open();

	check( 'E. Delete asks once, with the number, and sends nothing yet', dialog !== null && w.requests.length === 0 && everyText( dialog ).indexOf( sentence( '/_admin/redirects/confirm/delete-many', 12 ) ) !== -1
		&& everyText( dialog ).indexOf( words['/_admin/redirects/confirm/delete-many-title'] ) !== -1 );

	const lines = w.tags( dialog, 'LI' ).map( function( item ) { return item.textContent } );

	check( 'E. under the question stand ten addresses and the line that says how many more', lines.length === 11 && lines[0] === '/alt/seite-1' && lines[9] === '/alt/seite-10' && lines[10] === sentence( '/_admin/redirects/confirm/more', 2 ) );

	// Cancel: nothing is sent and the choice stays
	fire( w.tags( dialog, 'BUTTON' )[0], 'click' );
	check( 'E. Cancel sends nothing and keeps the 12 chosen', w.requests.length === 0 && w.chosen('redirects-rules') === 12 );

	w.press( 'redirects-rules', 0 );
	fire( w.tags( w.open(), 'BUTTON' )[1], 'click' );

	check( 'E. the answer Yes sends the delete of the first rule, with its address - and only that one', w.requests.length === 1 && w.requests[0].action === 'redirects/delete' && w.requests[0].payload.from === '/alt/seite-1' );
	check( 'E. while the run is out the buttons of the bar are locked', w.tags( w.bar('redirects-rules'), 'BUTTON' ).every( function( button ) { return button.disabled === true } ) );

	let left = addresses.slice();

	for( let at = 0; at < 12; at++ ) {

		check( 'E. request '+ ( at + 1 )+ ' is for '+ addresses[at]+ ', the next one only when it is answered', w.requests.length === 1 && w.requests[0].payload.from === addresses[at] );
		left = left.filter( function( uri ) { return uri !== addresses[at] } );
		w.answer( 200, { rules : left.map( function( from ) { return { from : from, to : '/to', status : 301, subtree : false, hits : 0, last : '' } } ) } );
	}

	check( 'E. all twelve gone: the table was read once - the same table, rows set once, no draw - and shows the two that are left', w.requests.length === 0 && w.spy.tables === tables && w.spy.setRows === 1 && w.rows('redirects-rules').join() === '/alt/seite-13,/alt/seite-14' );
	check( 'E. nothing is chosen any more, the bar is open for use and no note is over the table', w.chosen('redirects-rules') === 0 && w.tags( w.bar('redirects-rules'), 'BUTTON' ).every( function( button ) { return button.disabled !== true } ) && w.notes('redirects-rules').length === 0 );
}

// A search gives the choice up in both tables: a delete never gets a row the search hides
{
	const w = many( [ '/a', '/b' ], [ '/m1', '/m2' ] );

	[ 'redirects-rules', 'redirects-missing' ].forEach( function( id ) {

		const box = w.tags( w.pane( id ), 'INPUT' ).filter( function( node ) { return node.type === 'search' } )[0];

		w.choose( id, id === 'redirects-rules' ? '/a' : '/m1' );
		box.value = id === 'redirects-rules' ? '/b' : '/m2';
		fire( box, 'input' );
		check( 'E. a search in the table "'+ id+ '" gives the choice up', w.chosen( id ) === 0 );
	} );
}

// A rule that was gone already counts as deleted; a refused one stays chosen and the run goes on; a failure ends it
{
	const addresses = [ '/a', '/b', '/c', '/d', '/e', '/f' ];
	const w = many( addresses, [] );
	const tables = w.spy.tables;
	const rulesOf = function( list ) { return list.map( function( from ) { return { from : from, to : '/to', status : 301, subtree : false, hits : 0, last : '' } } ) };

	addresses.forEach( function( uri ) { w.choose( 'redirects-rules', uri ) } );
	w.press( 'redirects-rules', 0 );

	check( 'E. six chosen: the question lists all six addresses and no line of more', w.tags( w.open(), 'LI' ).map( function( item ) { return item.textContent } ).join() === addresses.join() );
	fire( w.tags( w.open(), 'BUTTON' )[1], 'click' );

	w.answer( 404, { code : 'redirects_unknown', params : [ '/a' ] } );
	check( 'E. a rule that is gone already (404 redirects_unknown) is no reason to stop: the next one is sent', w.requests.length === 1 && w.requests[0].payload.from === '/b' );
	w.answer( 403, REFUSED );
	check( 'E. a refusal (403) keeps that rule and the run goes on with the next', w.requests.length === 1 && w.requests[0].payload.from === '/c' );
	w.answer( 200, { rules : rulesOf( [ '/b', '/d', '/e', '/f' ] ) } );
	w.answer( 500, null );
	check( 'E. a failure (500) ends the run: nothing more is sent', w.requests.length === 0 );

	const note = w.notes('redirects-rules');

	check( 'E. the note says 2 of 6 - the one gone already and the one deleted - not 6 and not 3, with the reason of the first refusal, not the one of the failure', note.length === 1 && noteText( note[0] ) === sentence( '/_admin/redirects/bulk/partial-rules', 2, 6, REASON ) );
	check( 'E. the table shows the list of the server, read once, and keeps chosen exactly the four that are left', w.spy.setRows === 1 && w.spy.tables === tables && w.rows('redirects-rules').join() === '/b,/d,/e,/f' && w.chosen('redirects-rules') === 4 );
	check( 'E. the bar is open for use for the rest', w.tags( w.bar('redirects-rules'), 'BUTTON' ).every( function( button ) { return button.disabled !== true } ) );
}

// One rule: the question of the row, no list of names; a run that stops at once says the reason alone
{
	const w = many( [ '/a', '/b' ], [] );

	w.choose( 'redirects-rules', '/b' );
	w.press( 'redirects-rules', 0 );
	check( 'E. one chosen rule is asked with the sentence of one rule and no list', everyText( w.open() ).indexOf( sentence( '/_admin/redirects/confirm/delete', '/b' ) ) !== -1 && w.tags( w.open(), 'LI' ).length === 0 );
	fire( w.tags( w.open(), 'BUTTON' )[1], 'click' );
	w.answer( 500, null );
	check( 'E. a failure at the first of one says its reason only, and the rule stays chosen', w.notes('redirects-rules').length === 1 && noteText( w.notes('redirects-rules')[0] ) === '(500) '+ words['/_admin/redirects/error/delete'] && w.chosen('redirects-rules') === 1 );
}

// F. the addresses nothing answered
{
	const paths = [ '/m1', '/m2', '/m3', '/m4' ];
	const w = many( [], paths );

	paths.slice( 0, 3 ).forEach( function( uri ) { w.choose( 'redirects-missing', uri ) } );

	check( 'F. the table of the addresses has a bar whose button is Remove, red', w.bar('redirects-missing') !== undefined && w.tags( w.bar('redirects-missing'), 'BUTTON' )[0].textContent === workbench['/_admin/common/label/remove']
		&& classOf( w.tags( w.bar('redirects-missing'), 'BUTTON' )[0], 'nino-admin-btn-danger' ) );

	w.press( 'redirects-missing', 0 );
	check( 'F. Remove asks nothing - as the button of a row asks nothing - and sends the first forget with its path', w.open() === null && w.requests.length === 1 && w.requests[0].action === 'redirects/forget' && w.requests[0].payload.path === '/m1' );
	w.answer( 200, {} );
	check( 'F. one after the other', w.requests.length === 1 && w.requests[0].payload.path === '/m2' );
	w.answer( 200, {} );
	w.answer( 200, {} );
	check( 'F. the number that went is said, the table read once, the address that was not chosen is left, and the count at the tab follows', w.requests.length === 0 && w.spy.setRows === 1 && w.rows('redirects-missing').join() === '/m4'
		&& findAll( w.list, function( node ) { return classOf( node, 'nino-admin-tab-badge' ) } ).every( function( badge ) { return badge.textContent === '1' } ) );
}

// F. an address that is no path is never sent: a forget with an empty path empties the whole list
{
	const paths = [ '/ok', '/', 'no-slash', '/a b', '/dir/', '//host' ];
	const w = many( [], paths );

	paths.forEach( function( uri ) { w.choose( 'redirects-missing', uri ) } );
	w.press( 'redirects-missing', 0 );

	check( 'F. only the one address the server reads as a path is sent', w.requests.length === 1 && w.requests[0].payload.path === '/ok' );
	w.answer( 200, {} );

	const note = w.notes('redirects-missing');

	check( 'F. no request of the run has an empty path, and the rest is said: 1 of 6, with the reason of the first row that was not sent', w.requests.length === 0 && note.length === 1 && noteText( note[0] ) === sentence( '/_admin/redirects/bulk/partial-missing', 1, 6, sentence( '/_admin/redirects/bulk/not-a-path', '/' ) ) );
	check( 'F. the five that were not sent stay in the table and chosen', w.rows('redirects-missing').join() === paths.slice( 1 ).join() && w.chosen('redirects-missing') === 5 );
}

// F. a refusal keeps the address and the run goes on; a failure ends it
{
	const paths = [ '/m1', '/m2', '/m3', '/m4' ];
	const w = many( [], paths );

	paths.forEach( function( uri ) { w.choose( 'redirects-missing', uri ) } );
	w.press( 'redirects-missing', 0 );
	w.answer( 403, REFUSED );
	check( 'F. a refusal keeps the address and the next is sent', w.requests.length === 1 && w.requests[0].payload.path === '/m2' );
	w.answer( 200, {} );
	w.answer( 500, null );
	check( 'F. a failure ends the run: nothing more is sent, 1 of 4 is said, the three others stay chosen', w.requests.length === 0 && noteText( w.notes('redirects-missing')[0] ) === sentence( '/_admin/redirects/bulk/partial-missing', 1, 4, REASON ) && w.rows('redirects-missing').join() === '/m1,/m3,/m4' && w.chosen('redirects-missing') === 3 );
}

// --- G. what a run leaves behind ---------------------------------------------------------------------------------------------------

{
	const rulesOf = function( list ) { return list.map( function( from ) { return { from : from, to : '/to', status : 301, subtree : false, hits : 0, last : '' } } ) };
	// The row of a key holds the focus: the row itself or a part of it
	const focusIn = function( w, id, key ) {
		const row = w.tags( w.pane( id ), 'TR' ).filter( function( node ) { return node.dataset.row === key } )[0];
		return row !== undefined && ( row.focused === true || findAll( row, function( node ) { return node.focused === true } ).length > 0 );
	};
	const confirmYes = function( w ) { fire( w.tags( w.open(), 'BUTTON' )[1], 'click' ) };

	// The table shows the list the server answered with, not the one the screen filtered: a rule that was not chosen is gone at the server meanwhile
	{
		const w = many( [ '/a', '/b', '/c', '/d', '/e' ], [] );

		w.choose( 'redirects-rules', '/a' );
		w.choose( 'redirects-rules', '/b' );
		w.press( 'redirects-rules', 0 );
		confirmYes( w );
		w.answer( 200, { rules : rulesOf( [ '/b', '/c', '/e' ] ) } );
		w.answer( 200, { rules : rulesOf( [ '/c', '/e' ] ) } );
		check( 'G. after a run the table shows the list the server answered with, also where a rule that was not chosen is gone there', w.rows('redirects-rules').join() === '/c,/e' );
		check( 'G. the focus is on the row that follows the first that went', focusIn( w, 'redirects-rules', '/c' ) );
	}

	{
		const w = many( [], [ '/m1', '/m2', '/m3', '/m4' ] );

		w.choose( 'redirects-missing', '/m1' );
		w.choose( 'redirects-missing', '/m2' );
		w.press( 'redirects-missing', 0 );
		w.answer( 200, {} );
		w.answer( 200, {} );
		check( 'G. after the addresses went the focus is on the address that follows the first that went', w.rows('redirects-missing').join() === '/m3,/m4' && focusIn( w, 'redirects-missing', '/m3' ) );
	}

	// The note of a run that kept a rule is gone with the next run; one rule that went is said with the word of one, not with a number
	{
		const w = many( [ '/a', '/b', '/c' ], [] );

		w.choose( 'redirects-rules', '/a' );
		w.choose( 'redirects-rules', '/b' );
		w.press( 'redirects-rules', 0 );
		confirmYes( w );
		w.answer( 403, REFUSED );
		w.answer( 200, { rules : rulesOf( [ '/a', '/c' ] ) } );
		check( 'G. a run that kept a rule leaves its note over the table, the kept rule chosen', w.notes('redirects-rules').length === 1 && w.chosen('redirects-rules') === 1 );

		w.press( 'redirects-rules', 0 );
		confirmYes( w );
		w.answer( 200, { rules : rulesOf( [ '/c' ] ) } );
		check( 'G. the next run takes the note away', w.notes('redirects-rules').length === 0 && w.rows('redirects-rules').join() === '/c' );
		check( 'G. one rule that went is said as "Deleted.", not as a number of rules', everyText( w.doc.body ).indexOf( workbench['/_admin/common/msg/deleted'] ) !== -1 && everyText( w.doc.body ).indexOf( sentence( '/_admin/redirects/msg/deleted-many', 1 ) ) === -1 );
	}

	{
		const w = many( [], [ '/m1', '/m2', '/m3' ] );

		w.choose( 'redirects-missing', '/m1' );
		w.press( 'redirects-missing', 0 );
		w.answer( 200, {} );
		check( 'G. one address that went is said as "Removed.", not as a number of addresses', everyText( w.doc.body ).indexOf( words['/_admin/redirects/msg/removed'] ) !== -1 && everyText( w.doc.body ).indexOf( sentence( '/_admin/redirects/msg/removed-many', 1 ) ) === -1 );
	}

	// While a run is out nothing else starts: not a second run, not the delete or the remove of a row, not "Remove all"
	{
		const w = many( [ '/a', '/b' ], [ '/m1' ] );
		const label = function( key, uri ) { return words['/_admin/redirects/label/'+ key].replace( '%s', uri ) };
		const button = function( id, name ) { return w.tags( w.pane( id ), 'BUTTON' ).filter( function( node ) { return node.getAttribute('aria-label') === name || node.textContent === name } )[0] };

		w.choose( 'redirects-rules', '/a' );
		w.choose( 'redirects-rules', '/b' );
		w.press( 'redirects-rules', 0 );
		confirmYes( w );
		check( 'G. the run is out', w.requests.length === 1 && w.open() === null );

		w.press( 'redirects-rules', 0 );
		check( 'G. a second start while the run is out asks nothing', w.open() === null );
		fire( button( 'redirects-rules', label( 'delete-of', '/b' ) ), 'click' );
		check( 'G. the delete of a row while the run is out asks nothing', w.open() === null );
		fire( button( 'redirects-missing', words['/_admin/redirects/label/forget'] ), 'click' );
		check( 'G. "Remove all" while the run is out asks nothing', w.open() === null );
		fire( button( 'redirects-missing', label( 'remove-of', '/m1' ) ), 'click' );
		check( 'G. the remove of a row while the run is out sends nothing', w.requests.length === 1 );
	}
}

done();

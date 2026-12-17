/**
 *	Nino features
 *	sysadmin-errors-js-smoke.js	What the script of the Errors tab draws of the log (assets/admin.js), over the kernel's stand-in of a page and the real
 *															Nino.adminUi: the tab asks for its list once, and draws a row for each entry with its time, its kind as a word, its message and
 *															its place; a log with no entry says so in the language of the interface; a message with markup is text and no element; the
 *															line over the list says that the log holds more than it shows. sysadmin-errors-smoke.php runs the action itself; this suite is
 *															what the script makes of its answer.
 *
 *	Usage: node features/Sysadmin/tests/sysadmin-errors-js-smoke.js
 *	       NINO_ROOT=../nino node features/Sysadmin/tests/sysadmin-errors-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, adminPage, markupWrites } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const words = {
	en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ),
	de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ),
};
const workbench = fills('_admin/text/en_US.php');

// A word of the panel in a language, as its file holds it
const say = function( language, key ) { return words[language]['/_admin/sysadmin/'+ key] ?? '' };

const MARKUP = '<script>alert(1)</script><b>bold</b>';

const entries = [
	{ date : '2026-12-17 11:00:00', level : 'error', message : MARKUP, place : '/private/code.php:12' },
	{ date : '2026-12-17 10:00:00', level : 'warning', message : 'a warning', place : '' },
	{ date : '2026-12-17 09:00:00', level : 'notice', message : 'a notice', place : '/x.php' },
];

/** The tab as the workbench draws it from an answer of its action, in a language: the mount, the requests it made and the nodes of it */
const draw = function( language, answer ) {

	const h = adminPage( { sysadmin : [ [ 'sysadmin', 'sysadmin' ], [ 'sysadmin-errors', 'errors' ] ] } );
	const mount = element('div');
	const requests = [];

	mount.id = 'sysadmin-errors-list';
	h.page.appendChild( mount );

	const panes = {};
	const known = h.doc.getElementById;

	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };
	h.Nino.content.getText = function( key ) { return words[language][key] ?? workbench[key] ?? ''; };
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, callback : callback } ) } };
	h.Nino.dir = '/site';
	h.router.start();

	load( relative, h.context );

	h.show( 'sysadmin-errors' );
	h.router.set( 'sysadmin-errors', [] );
	h.admin['sysadmin-errors'].showCurrent();

	const asked = requests.map( function( request ) { return request.action } );

	requests.shift().callback( { status : 200, responseJSON : answer } );

	return { mount : mount, asked : asked, h : h };
};

// What a node shows: the stand-in keeps the text of a node beside its children, so the text of a row is the text of everything in it
const textOf = function( node ) { return String( node.textContent ?? '' )+ ( node.children ?? [] ).map( textOf ).join(' ') };
const ownText = function( node ) { return String( node.textContent ?? '' ) };
const holding = function( mount, text ) { return findAll( mount, function( node ) { return ownText( node ) === text } ) };

const answer = { entries : entries, total : entries.length };

for( const language of [ 'en', 'de' ] ) {

	const page = draw( language, answer );

	check( 'the tab asks for its one action, once ('+ language+ ')', page.asked.length === 1 && page.asked[0] === 'sysadmin-errors/list' );

	const rows = findAll( page.mount, function( node ) { return node.tagName === 'TR' && findAll( node, function( cell ) { return cell.tagName === 'TD' } ).length > 0 } );

	check( 'each entry is a row, in the order the server sent them ('+ language+ ')', rows.length === entries.length
		&& entries.every( function( entry, at ) { return textOf( rows[at] ).includes( entry.message ) } ) );
	check( 'a row says its kind as a word of the interface ('+ language+ ')', entries.every( function( entry, at ) { return textOf( rows[at] ).includes( say( language, 'rank/'+ entry.level ) ) } )
		&& [ 'error', 'warning', 'notice' ].every( function( level ) { return say( language, 'rank/'+ level ) !== '' } ) );
	check( 'a row says its place ('+ language+ ')', textOf( rows[0] ).includes( entries[0].place ) && textOf( rows[2] ).includes( entries[2].place ) );
	check( 'the columns are named in the language ('+ language+ ')', [ 'when', 'kind', 'message', 'place' ].every( function( key ) {
		return say( language, 'errors/'+ key ) !== '' && findAll( page.mount, function( node ) { return node.tagName === 'TH' && textOf( node ).includes( say( language, 'errors/'+ key ) ) } ).length > 0;
	} ) );
	check( 'a message with markup is text: no script and no bold element is made of it ('+ language+ ')', holding( page.mount, MARKUP ).length > 0
		&& findAll( page.mount, function( node ) { return node.tagName === 'SCRIPT' || node.tagName === 'B' } ).length === 0
		&& markupWrites.filter( function( write ) { return write.html.includes( MARKUP ) || write.html.includes( 'alert(1)' ) } ).length === 0 );
	check( 'a log that holds what the list shows has no line about more ('+ language+ ')', findAll( page.mount, function( node ) { return ownText( node ).startsWith( say( language, 'errors/more' ).split( '%s' )[0] ) } ).length === 0 );
}

check( 'the two languages say the kind differently', say( 'en', 'rank/error' ) !== say( 'de', 'rank/error' ) && say( 'en', 'errors/empty' ) !== say( 'de', 'errors/empty' ) );

for( const language of [ 'en', 'de' ] ) {

	const empty = draw( language, { entries : [], total : 0 } );

	check( 'an empty log says so, and draws no row ('+ language+ ')', say( language, 'errors/empty' ) !== '' && holding( empty.mount, say( language, 'errors/empty' ) ).length > 0
		&& findAll( empty.mount, function( node ) { return node.tagName === 'TD' } ).length === 0 );
}

const more = draw( 'en', { entries : entries, total : 1000 } );
const line = say( 'en', 'errors/more' ).replace( '%s', String( entries.length ) ).replace( '%s', '1000' );

check( 'a log that holds more than the list shows says how many it shows of how many', say( 'en', 'errors/more' ).split( '%s' ).length === 3 && holding( more.mount, line ).length > 0 );

done();

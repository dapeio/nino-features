/**
 *	Nino features
 *	sysadmin-panel-js-smoke.js	What the script of the panel Sysadmin draws of the status, over the kernel's stand-in of a page and the real
 *															Nino.adminUi: the row Status says whether a key is set and, where the status has been read, when it was
 *															last - in both interface languages, from the answer the action gives. sysadmin-smoke.php runs the action
 *															itself; this suite is what the script makes of its answer.
 *
 *	Usage: node features/Sysadmin/tests/sysadmin-panel-js-smoke.js
 *	       NINO_ROOT=../nino node features/Sysadmin/tests/sysadmin-panel-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const words = {
	en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ),
	de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ),
};
const workbench = fills('_admin/text/en_US.php');

const ANSWER = {
	recipients : [ 'a@example.org' ], beat : 'weekly', gap : 24, lastProblem : null, lastBeat : null, nextBeat : null, failed : null,
	aborted : 0, testWait : 0, findings : [],
};

/** The screen as the workbench draws it from an answer of the action, in a language: the rows of the list as [ name, value ] */
const rows = function( language, status ) {

	const h = adminPage( { sysadmin : [] } );
	const mount = element('div');
	const requests = [];

	mount.id = 'sysadmin-list';
	h.page.appendChild( mount );

	const panes = {};
	const known = h.doc.getElementById;

	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };
	h.Nino.content.getText = function( key ) { return words[language][key] ?? workbench[key] ?? ''; };
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, callback : callback } ) } };
	h.Nino.dir = '/site';
	h.router.start();

	load( relative, h.context );

	h.show( 'sysadmin' );
	h.router.set( 'sysadmin', [] );
	h.admin.sysadmin.showCurrent();
	requests.shift().callback( { status : 200, responseJSON : Object.assign( {}, ANSWER, { status : status } ) } );

	return findAll( mount, function( node ) { return String( node.className ).split(' ').indexOf('sysadmin-fact') !== -1 } ).map( function( item ) {
		return findAll( item, function( node ) { return node.tagName === 'SPAN' } ).map( function( span ) { return span.textContent } );
	} );
};

// A word of the panel in a language, as its file holds it
const say = function( language, key ) { return words[language]['/_admin/sysadmin/'+ key] ?? '' };

const statusOf = function( language, status ) {
	return ( rows( language, status ).find( function( row ) { return row[0] === say( language, 'label/status' ) } ) ?? [] )[1];
};
// The status of a key that is set or not, with the time it was last read
const said = function( language, key, asked ) { return say( language, key )+ ' \u00b7 '+ say( language, 'label/status-asked' ).replace( '%s', asked ) };

const set = { key : true, asked : null };
const read = { key : true, asked : '14.12.2026, 09:30' };
const off = { key : false, asked : null };

check( 'a key that is set is said so, and a status that was never read says no time', statusOf( 'en', set ) === say( 'en', 'status/set' ) && statusOf( 'de', set ) === say( 'de', 'status/set' )
	&& [ 'en', 'de' ].every( function( language ) { return [ 'label/status', 'status/set', 'status/off' ].every( function( key ) { return say( language, key ) !== '' } ) && say( language, 'status/set' ) !== say( language, 'status/off' ) && say( language, 'label/status-asked' ).includes('%s') } )
	&& say( 'en', 'status/set' ) !== say( 'de', 'status/set' ) );
check( 'no key says that the status is off', statusOf( 'en', off ) === say( 'en', 'status/off' ) && statusOf( 'de', off ) === say( 'de', 'status/off' ) );
check( 'a status that was read says when, beside the key', statusOf( 'en', read ) === said( 'en', 'status/set', '14.12.2026, 09:30' ) && statusOf( 'de', read ) === said( 'de', 'status/set', '14.12.2026, 09:30' ) );
check( '...also where the key has been taken away since', statusOf( 'en', { key : false, asked : '14.12.2026, 09:30' } ) === said( 'en', 'status/off', '14.12.2026, 09:30' ) );
check( 'the status is one row among the clocks', rows( 'en', set ).filter( function( row ) { return row[0] === say( 'en', 'label/status' ) } ).length === 1 && rows( 'en', set ).length >= 7 );

done();

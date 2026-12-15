/**
 *	Nino features
 *	media-js-smoke.js	What the script of the panel does over the real shell of the workbench (adminPage() of tests/harness.js: the router, the registry of
 *										unsaved input, dialogs that open modally) and the real blocks - the directory of the folders, the folder as a view of its own with the
 *										directory of its files, the record of one file - one pin for each thing:
 *
 *										A. the directory: a row for each folder by its key, in the order the server keeps, names that are text and never markup, the buttons of a
 *										   row (a first folder goes no higher, a last no lower) and the one bar
 *										B. the limits: read from media/limits after the list - the real size of the largest file, never the image limit of the workbench
 *										C. a folder is made, renamed, ordered and deleted - the refusals said at their field, the question of a deletion says the links go
 *										D. the address: #media/media/<folder> is the folder with its files, #media/media/<folder>/<file> the record over it, a folder that is
 *										   not there is the directory and the address says so
 *										E. the folder: the limits stand over the field before a file is chosen, the files are rows with their title in the working language, the
 *										   buttons of a row, no upload where finfo is missing - and the panel says so
 *										F. the upload: one file in a request, several one after the other, what the limits refuse never sent, the first refusal stops the rest
 *										   and says so with the name of the file
 *										G. the record of a file: the form, only what changed is sent, a rename asks first and says that links go nowhere, a move, the deletion
 *										H. replace, order and copy the address - and the dialog that shows the address where the browser has no clipboard
 *										I. the data and the actions apart from the screen, and every word the script reads in both languages
 *
 *										The helpers - check(), done(), findAll(), fire(), element(), load(), adminPage() and fills() - are those of tests/harness.js of the
 *										checkout, three levels up or the one NINO_ROOT names. media-smoke.php may run this where node is on the path.
 *
 *	Usage: node features/Media/tests/media-js-smoke.js
 *	       NINO_ROOT=../nino node features/Media/tests/media-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, adminPage, element, findAll, fire, markupWrites } = require( path.join( root, 'tests/harness.js' ) );

// A suite that is stopped by an error says so as a failed check and ends with its count, as every other failure does - it is no crash that the run would have to read
let ended = false;
const stopped = function( error ) {

	if( ended === true )
		return;

	ended = true;
	check( 'the suite ran to its end - it was stopped by: '+ String( error && error.message ? error.message : error ).slice( 0, 160 ), false );
	done();
};

process.on( 'uncaughtException', stopped );
process.on( 'unhandledRejection', stopped );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const own = function( locale ) { return fills( path.relative( root, path.join( featureDir, 'text/'+ locale+ '.php' ) ) ) };
const english = Object.assign( {}, fills('_admin/text/en_US.php'), own('en_US') );
const german = Object.assign( {}, fills('_admin/text/de_DE.php'), own('de_DE') );
const W = function( key ) { return english['/_admin/media/'+ key] };
const E = function( code ) { return english['/_admin/error/'+ code] };

function fmt( pattern ) { const rest = Array.prototype.slice.call( arguments, 1 ); let at = 0; return pattern.replace( /%s/g, function() { return String( rest[at++] ) } ) }

const hasClass = function( node, name ) { return String( node.className ).split(/\s+/).indexOf( name ) !== -1 };
const byClass = function( root, name ) { return findAll( root, function( node ) { return hasClass( node, name ) } ) };
const buttons = function( root ) { return findAll( root, function( node ) { return node.tagName === 'BUTTON' } ) };
const named = function( root, label ) { return buttons( root ).filter( function( button ) { return button.textContent === label || button.attributes['aria-label'] === label } ) };
const clone = function( value ) { return JSON.parse( JSON.stringify( value ) ) };
const text = function( root ) { return findAll( root, function() { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
const rowsOf = function( root ) { return findAll( root, function( node ) { return node.tagName === 'TR' && node.dataset.row !== undefined } ) };
const idsOf = function( root ) { return rowsOf( root ).map( function( row ) { return row.dataset.row } ).join() };
const inputs = function( root, type ) { return findAll( root, function( node ) { return node.tagName === 'INPUT' && node.type === type } ) };
const shape = function( node ) { return JSON.stringify( [ node.tagName, node.attributes, ( node.children ?? [] ).map( shape ) ] ) };
const iconOf = function( button ) { return findAll( button, function( node ) { return node.tagName === 'SVG' } ).map( shape ).join() };
const drawn = function( ui, name ) { return shape( ui.icon( name ) ) };
const atFolder = function( key ) { return function( h ) { return h.router.href( 'media', [ key ] ) } };
const atFile = function( key, id ) { return function( h ) { return h.router.href( 'media', [ key, id ] ) } };

const F1 = '111111111111', F2 = '222222222222', F3 = '333333333333';

const file = function( id, name, extra ) {
	const ext = name.split('.').pop();

	return Object.assign( { id : id, name : name, title : '', ext : ext, mime : 'application/pdf', kind : ext === 'mp3' ? 'audio' : 'document', size : 193, sha256 : 'a'.repeat( 64 ), rev : '', created : '2026-11-02T10:15:00Z', modified : '2026-11-02T10:15:00Z', url : '/site/.media/'+ id+ '/'+ name }, extra ?? {} );
};

// What the server answers: the folders with their files and what they take up
const STATE = function() {
	return { used : 7200, folders : [
		{ key : 'preise', name : 'Preislisten', files : [
			file( F1, 'preisliste.pdf' ),
			file( F2, 'speisekarte.txt', { title : { de_DE : 'Speisekarte', en_US : 'Menu' }, size : 22, ext : 'txt' } ),
			file( F3, 'daten.csv', { title : '<b>fett</b> [csrf]', size : 1536, ext : 'csv' } ),
		] },
		{ key : 'markup', name : '<img src=x onerror=alert(1)>', files : [] },
		{ key : 'leer', name : '', files : [] },
	] };
};

const LIMITS = function() {
	return { maxBytes : 2097152, setting : 33554432, php : 2097152, quota : 262144000, used : 7200, types : [ 'pdf', 'txt', 'csv' ], kinds : { pdf : 'document', txt : 'document', csv : 'document' }, finfo : true, maxFolders : 50, maxFiles : 200, maxKey : 64, maxName : 160, maxTitle : 300 };
};

/** The script over the real shell: the address is the shell's, the requests are answered by the test, the dialogs are the blocks' */
function world( options, hash ) {

	options = options ?? {};

	const h = adminPage( { media : [ [ 'media', 'media' ] ] } );
	const requests = [];
	const seen = [];
	const toasts = [];
	const forms = [];
	const questions = [];
	const copied = [];
	const shownDialogs = [];
	const base = element('div');
	const folders = element('div');
	const view = element('div');

	folders.id = 'media-list';
	view.id = 'media-folder';
	base.appendChild( folders );
	base.appendChild( view );
	h.page.appendChild( base );
	h.show('media');
	h.router.start();
	h.router.set( 'media', [] );
	h.Nino.content.getText = function( key ) { return english[key] ?? key };
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { const request = { action : data.action, payload : JSON.parse( data.data ), extra : data, callback : callback }; requests.push( request ); seen.push( request ) } };
	h.Nino.clipboard = function( words ) { copied.push( words ); return Promise.resolve( options.clipboard !== false ) };
	h.ui.say = function( words ) { toasts.push( words ) };
	h.ui.formDialog = function( dialog ) { forms.push( dialog ); return true };
	h.ui.confirm = function( level, question ) { questions.push( { level : level, options : question } ); return true };
	// The image limit of the workbench is a fact of the page, and it is not the one of a file of Media: the panel must not read it
	h.ui.limits = function() { return { bytes : 8388608, pixels : 20000000 } };

	const choice = h.ui.choiceDialog;

	h.ui.choiceDialog = function( dialog ) { shownDialogs.push( dialog ); return choice.call( h.ui, dialog ) };

	if( hash !== undefined )
		h.box.location.hash = typeof hash === 'function' ? hash( h ) : hash;

	const levels = [];
	const shown = h.ui.showLevel;

	h.ui.showLevel = function( name, level ) { levels.push( name ); return shown.call( h.ui, name, level ) };
	h.doc.createElement = ( function( create ) {
		return function( tag ) {
			const made = create.call( h.doc, tag );
			made.scrollIntoView = function() {};
			return made;
		};
	} )( h.doc.createElement );
	// The language the workbench edits content in; the native one is what the list answers
	if( options.work !== undefined ) {
		h.admin.workLocale.current = options.work;
		h.admin.workLocale.native = 'en_US';
	}

	load( relative, h.context );

	const w = {
		h : h, panel : h.admin.media, requests : requests, seen : seen, levels : levels, toasts : toasts, forms : forms, questions : questions, copied : copied, dialogs : shownDialogs, folders : folders, view : view,
		answer : function( status, body ) {
			const request = requests.shift();
			request.callback( { status : status, responseJSON : body } );
			return request;
		},
		// The shell shows the panel; the server answers the list and then the limits
		open : function() {
			w.panel.showCurrent();
			w.answer( 200, Object.assign( clone( options.state ?? STATE() ), { limits : { maxBytes : 1 }, native : 'en_US' } ) );
			w.answer( 200, clone( options.limits ?? LIMITS() ) );
		},
		controller : function() {
			const said = { closed : 0, failed : [], idle : 0 };
			return { said : said, ctl : { close : function() { said.closed++ }, fail : function( key, words ) { said.failed.push( [ key, words ] ) }, idle : function() { said.idle++ } } };
		},
		openDialog : function() { return w.h.dialogs.filter( function( d ) { return d.open } ).pop() },
	};

	return w;
}

// --- A. the directory ---------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	check( 'A. the first showing asks for the list and then for the limits, and for nothing else', w.seen.length === 2 && w.seen[0].action === 'media/list' && w.seen[1].action === 'media/limits' );
	check( 'A. a row for each folder by its key, in the order the server keeps them', idsOf( w.folders ) === 'preise,markup,leer' );
	check( 'A. a name is text and never markup, and a folder without a name is shown by its key', findAll( w.folders, function( node ) { return node.tagName === 'IMG' } ).length === 0 && text( w.folders ).indexOf('<img src=x onerror=alert(1)>') !== -1 && markupWrites.filter( function( write ) { return write.html.indexOf('<img') !== -1 } ).length === 0
		&& text( rowsOf( w.folders )[2] ).indexOf('leer') !== -1 );
	check( 'A. the row of a folder shows its number of files and what they take up', text( rowsOf( w.folders )[0] ).indexOf('3') !== -1 && text( rowsOf( w.folders )[0] ).indexOf( '1.7 '+ W('unit/kilobyte') ) !== -1 );
	check( 'A. the row of the first folder has Open and Rename in view, and behind the menu of the row the move down - never one up - and the deletion last, in red and named for the folder; of the last one the move up and no move down', ( function() {
		const row = function( at ) { return rowsOf( w.folders )[at] };
		const items = function( at ) { return byClass( row( at ), 'nino-admin-menu-item' ).map( function( item ) { return item.textContent } ) };
		const drop = function( at, name ) { const last = byClass( row( at ), 'nino-admin-menu-item' ).pop(); return last.textContent === fmt( W('label/delete-folder-of'), name ) && hasClass( last, 'nino-admin-menu-item--danger' ) };

		return items( 0 ).join('|') === [ fmt( W('label/down-of'), 'Preislisten' ), fmt( W('label/delete-folder-of'), 'Preislisten' ) ].join('|') && items( 2 ).join('|') === [ fmt( W('label/up-of'), 'leer' ), fmt( W('label/delete-folder-of'), 'leer' ) ].join('|')
			&& items( 1 ).length === 3 && named( row( 0 ), fmt( W('label/open-folder'), 'Preislisten' ) ).length === 1 && named( row( 0 ), fmt( W('label/rename-folder-of'), 'Preislisten' ) ).length === 1 && drop( 0, 'Preislisten' ) && drop( 2, 'leer' );
	} )() );
	check( 'A. the one bar of the list has the one main button, New folder', named( w.folders, W('label/new') ).length === 1 && byClass( w.folders, 'nino-admin-btn-primary' ).length === 1 );
}

{
	const w = world( { state : { used : 0, folders : [] } } );

	w.open();
	check( 'A. no folder is a box with the next step as a button - and no table with nothing in it', byClass( w.folders, 'nino-admin-empty' ).length === 1 && byClass( w.folders, 'nino-admin-directory' ).length === 0 && text( w.folders ).indexOf( W('empty/folders') ) !== -1 && named( w.folders, W('label/new') ).length >= 1 );
}

// --- B. the limits --------------------------------------------------------------------------------------------------------------

{
	const w = world( null, atFolder('preise') );

	w.open();

	const note = byClass( w.view, 'nino-admin-field-note' )[0].textContent;

	check( 'B. the largest file the panel names is the one media/limits says - 2 MB, the smaller of the setting and php - and not the 8 MB of the image limit of the workbench', note.indexOf( fmt( W('note/upload'), 'pdf, txt, csv', '2 '+ W('unit/megabyte') ) ) !== -1 && note.indexOf('8') === -1 );
	check( 'B. the note names, before a file is chosen, the film format that plays in every browser, in the words of the language', note.indexOf( W('note/film') ) !== -1 && [ english, german ].every( function( words ) { const film = words['/_admin/media/note/film']; return typeof film === 'string' && film.indexOf('MP4') !== -1 && film.indexOf('H.264') !== -1 && film.indexOf('AAC') !== -1 && film.indexOf('WebM') !== -1 } ) && note.indexOf( W('note/upload') .split('%s')[0] ) < note.indexOf( W('note/film') ) );
	check( 'B. the note names the types, what is used of the quota and the room the folder has - before a file is chosen, as a note that stays', note.indexOf('pdf, txt, csv') !== -1 && note.indexOf( fmt( W('note/room'), '7 '+ W('unit/kilobyte'), '250 '+ W('unit/megabyte'), 3, 200 ) ) !== -1 );
}

// --- C. a folder is made, renamed, ordered, deleted ------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	named( w.folders, W('label/new') )[0].listeners.click[0]();

	const dialog = w.forms[0];

	check( 'C. the dialog of a new folder has the key (required) and the name', dialog.title === W('label/create') && dialog.fields.map( function( field ) { return field.key } ).join() === 'key,name' && dialog.fields[0].required === true && dialog.fields[0].maxLength === 64 );

	let made = w.controller();

	dialog.onSubmit( { key : 'Not A Key', name : 'x' }, made.ctl );
	check( 'C. a key that is no key is said at the key before anything is sent', w.requests.length === 0 && made.said.failed[0][0] === 'key' && made.said.failed[0][1] === E('media_key') );

	made = w.controller();
	dialog.onSubmit( { key : 'preise', name : ' Preise ' }, made.ctl );
	check( 'C. a folder posts its key, its trimmed name and that it is new', w.requests[0].action === 'media/folder-save' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { folder : 'preise', name : 'Preise', isNew : true } ) );
	w.answer( 400, { error : 'x', code : 'media_taken' } );
	check( 'C. a key that is taken is said at the key, the dialog stays open and no toast says it is done', made.said.failed[0][0] === 'key' && made.said.failed[0][1] === E('media_taken') && made.said.closed === 0 && w.toasts.length === 0 );

	made = w.controller();
	dialog.onSubmit( { key : 'neu', name : 'Neu' }, made.ctl );

	const state = STATE();

	state.folders.push( { key : 'neu', name : 'Neu', files : [] } );
	w.answer( 200, state );
	check( 'C. a made folder closes the dialog, says so in a toast and shows the folder: its address, its view', made.said.closed === 1 && w.toasts.join() === W('msg/created') && w.h.hash() === atFolder('neu')( w.h ) && w.levels[w.levels.length - 1] === 'media-folder' );
}

{
	const w = world();

	w.open();
	named( rowsOf( w.folders )[0], fmt( W('label/rename-folder-of'), 'Preislisten' ) )[0].listeners.click[0]( { currentTarget : null } );

	const dialog = w.forms[0];
	let made = w.controller();

	check( 'C. the dialog of a rename holds the name the folder has and names the key above it', dialog.title === W('label/rename-folder') && dialog.message === 'preise' && dialog.fields[0].value === 'Preislisten' );
	dialog.onSubmit( { name : 'Preislisten' }, made.ctl );
	check( 'C. a name that did not change posts nothing and closes', w.requests.length === 0 && made.said.closed === 1 );
	made = w.controller();
	dialog.onSubmit( { name : 'Preise 2027' }, made.ctl );
	check( 'C. a new name posts the key and the name - without isNew, so that it is a rename and never a creation', JSON.stringify( w.requests[0].payload ) === JSON.stringify( { folder : 'preise', name : 'Preise 2027' } ) );
	const renamed = STATE();

	renamed.folders[0].name = 'Preise 2027';
	w.answer( 200, renamed );
	check( 'C. the row shows the new name and the toast says Saved', made.said.closed === 1 && text( rowsOf( w.folders )[0] ).indexOf('Preise 2027') !== -1 && w.toasts.join() === english['/_admin/common/msg/saved'] );
}

{
	const w = world();

	w.open();

	const down = named( rowsOf( w.folders )[0], fmt( W('label/down-of'), 'Preislisten' ) )[0];

	down.listeners.click[0]();
	check( 'C. the move down posts the whole order of the folders with this one a place lower', w.requests[0].action === 'media/folder-reorder' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { order : [ 'markup', 'preise', 'leer' ] } ) );

	const ordered = STATE();

	ordered.folders = [ ordered.folders[1], ordered.folders[0], ordered.folders[2] ];
	w.answer( 200, ordered );
	check( 'C. the rows follow the answer and the toast says the order is saved', idsOf( w.folders ) === 'markup,preise,leer' && w.toasts.join() === W('msg/ordered') );
}

{
	const w = world();

	w.open();

	const drop = named( rowsOf( w.folders )[0], fmt( W('label/delete-folder-of'), 'Preislisten' ) )[0];

	drop.listeners.click[0]();

	const question = w.questions[0];

	check( 'C. a folder is deleted after a question of the highest weight, which names the folder, how many files go with it and that links to them lead nowhere', question.level === 'destructive' && question.options.message === fmt( W('confirm/delete-folder'), 'Preislisten' )
		&& /links/i.test( question.options.message ) && question.options.details[0] === fmt( W('label/count'), 3 ) && question.options.yes === W('confirm/delete-folder-title') && w.requests.length === 0 );
	question.options.onChoose( false );
	check( 'C. a no posts nothing', w.requests.length === 0 );
	question.options.onChoose( true );
	check( 'C. a yes posts the key', w.requests[0].action === 'media/folder-delete' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { folder : 'preise' } ) );

	const rest = STATE();

	rest.folders.shift();
	w.answer( 200, rest );
	check( 'C. the folder goes from the directory and the toast says it is deleted', idsOf( w.folders ) === 'markup,leer' && w.toasts.join() === english['/_admin/common/msg/deleted'] );
}

// --- D. the address ---------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	buttons( rowsOf( w.folders )[0] )[0].listeners.click[0]();

	check( 'D. opening a folder writes #media/media/<folder> as a new entry of the history and shows its view, reading nothing', w.h.hash() === atFolder('preise')( w.h ) && w.requests.length === 0 && w.levels[w.levels.length - 1] === 'media-folder' );
	check( 'D. ... the files are the rows of the directory of the folder, by their ids, in the order the folder keeps them', idsOf( w.view ) === [ F1, F2, F3 ].join() );
	check( 'D. ... its name is the title with its key beside it, and the one way back goes to the folders, an address that is a real link', byClass( w.view, 'nino-admin-contextbar-title' )[0].textContent === 'Preislisten' && byClass( w.view, 'nino-admin-contextbar-code' )[0].textContent === 'preise'
		&& byClass( w.view, 'nino-admin-back-link' ).length === 1 && byClass( w.view, 'nino-admin-back-link' )[0].href === w.h.router.href( 'media', [] ) );
}

{
	const w = world( null, atFolder('preise') );

	w.open();
	check( 'D. a reload at the address of a folder draws it', idsOf( w.view ) === [ F1, F2, F3 ].join() && w.levels[w.levels.length - 1] === 'media-folder' );
}

{
	const w = world( null, atFile( 'preise', F2 ) );

	w.open();
	check( 'D. a reload at the address of a file opens the record of it over its folder, with its title in the head', w.h.dialogs.filter( function( d ) { return d.open } ).length === 1 && idsOf( w.view ) === [ F1, F2, F3 ].join()
		&& byClass( w.openDialog(), 'nino-admin-dialog-title' )[0].textContent === 'Menu' );
}

{
	const w = world( null, atFolder('gibtsnicht') );

	w.open();
	check( 'D. a folder the server does not have is the directory of the folders, and the address says so', idsOf( w.folders ) === 'preise,markup,leer' && w.h.hash() === w.h.router.href( 'media', [] ) && text( w.folders ).indexOf( W('error/missing-folder') ) !== -1 );
}

{
	const w = world( null, atFile( 'preise', 'ffffffffffff' ) );

	w.open();
	check( 'D. a file the folder does not have is the folder, and says so', idsOf( w.view ) === [ F1, F2, F3 ].join() && w.h.hash() === atFolder('preise')( w.h ) && w.h.dialogs.filter( function( d ) { return d.open } ).length === 0 && text( w.view ).indexOf( W('error/missing-file') ) !== -1 );
}

// --- E. the folder ------------------------------------------------------------------------------------------------------------------

{
	const w = world( null, atFolder('preise') );

	w.open();

	const rows = rowsOf( w.view );

	check( 'E. a file is listed by its title in the working language, else its name - the title in another language is the one of the native language when the working one has none', text( rows[0] ).indexOf('preisliste.pdf') !== -1 && text( rows[1] ).indexOf('Menu') !== -1 && text( rows[1] ).indexOf('speisekarte.txt') !== -1 );
	check( 'E. a title is text and never markup: it is shown as typed and nothing a person typed is ever written as markup', text( rows[2] ).indexOf('<b>fett</b> [csrf]') !== -1 && findAll( w.view, function( node ) { return node.tagName === 'B' } ).length === 0
		&& markupWrites.filter( function( write ) { return write.html.indexOf('<b>') !== -1 || write.html.indexOf('<img') !== -1 } ).length === 0 );
	check( 'E. a row has its title, its file name, its kind with the extension, its size and the day it changed', text( rows[1] ).indexOf( fmt( W('label/kind-of'), W('kind/document'), 'TXT' ) ) !== -1 && text( rows[1] ).indexOf( '22 '+ W('unit/byte') ) !== -1 && text( rows[2] ).indexOf( '1.5 '+ W('unit/kilobyte') ) !== -1 );
	check( 'E. a row has the pencil with the name of the file and the address as a button in view; behind the menu of the row stand the replacement, the move down and the deletion last, in red and named for the file', ( function() {
		const row = rows[0];
		const all = buttons( row );
		const items = byClass( row, 'nino-admin-menu-item' );

		return all[0].attributes['aria-label'] === fmt( W('label/edit-file'), 'preisliste.pdf' ) && iconOf( all[0] ) === drawn( w.h.ui, 'pencil' ) && all[1].textContent === W('label/copy-address')
			&& items.map( function( item ) { return item.textContent } ).join('|') === [ fmt( W('label/replace-of'), 'preisliste.pdf' ), fmt( W('label/down-of'), 'preisliste.pdf' ), fmt( W('label/delete-file-of'), 'preisliste.pdf' ) ].join('|')
			&& hasClass( items[2], 'nino-admin-menu-item--danger' );
	} )() );
	check( 'E. the first file has no move up and the last none down: a button with no effect is not drawn', named( rows[0], fmt( W('label/up-of'), 'preisliste.pdf' ) ).length === 0 && named( rows[0], fmt( W('label/down-of'), 'preisliste.pdf' ) ).length === 1
		&& named( rows[2], fmt( W('label/down-of'), '<b>fett</b> [csrf]' ) ).length === 0 && named( rows[2], fmt( W('label/up-of'), '<b>fett</b> [csrf]' ) ).length === 1 );
	check( 'E. the bar of the folder has the deletion of the folder at the left and the rename beside it - no main button: nothing is saved here', ( function() {
		const bar = byClass( w.view, 'nino-admin-actionbar' )[0];
		const labels = buttons( bar ).map( function( button ) { return button.textContent } );

		return labels[0] === W('label/delete-folder') && labels.indexOf( W('label/rename-folder') ) !== -1 && byClass( bar, 'nino-admin-btn-primary' ).length === 0 && byClass( bar, 'nino-admin-btn-danger' ).length === 1;
	} )() );
	check( 'E. the field takes several files and the picker is narrowed to what the project takes', ( function() {
		const input = inputs( w.view, 'file' )[0];

		return inputs( w.view, 'file' ).length === 1 && input.multiple === true && input.accept === '.pdf,.txt,.csv';
	} )() );
}

{
	const limits = LIMITS();

	limits.finfo = false;

	const w = world( { limits : limits }, atFolder('preise') );

	w.open();
	check( 'E. where this server cannot look at the bytes of a file there is no upload - no field, no button to choose - and the panel says so in the words of the server, never "then without the check"',
		inputs( w.view, 'file' ).length === 0 && text( w.view ).indexOf( E('media_finfo') ) !== -1 && named( w.view, W('label/choose') ).length === 0 );
	check( 'E. ... and a file cannot be replaced: the button has no effect and is not drawn', named( rowsOf( w.view )[0], fmt( W('label/replace-of'), 'preisliste.pdf' ) ).length === 0 && byClass( rowsOf( w.view )[0], 'nino-admin-menu-item' ).length === 2 );
}

// --- F. the upload -------------------------------------------------------------------------------------------------------------------

{
	const w = world( null, atFolder('preise') );

	w.open();

	const pick = function( files ) { const input = inputs( w.view, 'file' )[0]; input.files = files; fire( input, 'change' ) };
	const blob = function( name, size ) { return { name : name, size : size } };
	const field = function() { return byClass( w.view, 'media-admin-upload' )[0] };

	pick( [ blob( 'a.pdf', 100 ), blob( 'b.txt', 200 ), blob( 'c.csv', 300 ) ] );
	check( 'F. several files are sent one after the other: the first is on its way, and only it', w.requests.length === 1 && w.requests[0].action === 'media/upload' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { folder : 'preise' } ) && w.requests[0].extra.file.name === 'a.pdf' );
	check( 'F. the line says which file is on its way and how many there are', text( field() ).indexOf( fmt( W('msg/uploading'), 'a.pdf', 1, 3 ) ) !== -1 && byClass( field(), 'nino-admin-hint' ).some( function( node ) { return node.attributes.role === 'status' } ) );

	const grown = function( names ) {
		const state = STATE();

		names.forEach( function( name, at ) { state.folders[0].files.push( file( 'aaaaaaaaaa0'+ at, name, { ext : name.split('.').pop() } ) ) } );

		return state;
	};

	w.answer( 200, grown( [ 'a.pdf' ] ) );
	check( 'F. the next file goes when the answer of the one before is in - never two in flight', w.requests.length === 1 && w.requests[0].extra.file.name === 'b.txt' );
	w.answer( 200, grown( [ 'a.pdf', 'b.txt' ] ) );
	w.answer( 200, grown( [ 'a.pdf', 'b.txt', 'c.csv' ] ) );
	check( 'F. the last answer draws the rows once, and the toast says how many went in', w.requests.length === 0 && idsOf( w.view ).split(',').length === 6 && w.toasts.join() === fmt( W('msg/uploaded'), 3 ) );
	check( 'F. the field is free for the next files and its note says the room that is left', inputs( w.view, 'file' )[0] !== undefined && byClass( w.view, 'nino-admin-field-note' )[0].textContent.indexOf( fmt( W('note/room'), '7 '+ W('unit/kilobyte'), '250 '+ W('unit/megabyte'), 6, 200 ) ) !== -1 );
}

{
	const w = world( null, atFolder('preise') );

	w.open();

	const pick = function( files ) { const input = inputs( w.view, 'file' )[0]; input.files = files; fire( input, 'change' ) };

	pick( [ { name : 'bild.png', size : 100 } ] );
	check( 'F. a file of a type the project does not take is never sent: the field says so in the words of the server, with the name of the file and the types', w.requests.length === 0
		&& text( w.view ).indexOf( 'bild.png: '+ fmt( E('media_ext'), 'pdf, txt, csv' ) ) !== -1 );
	pick( [ { name : 'gross.pdf', size : 3145728 } ] );
	check( 'F. a file over the largest one is never sent: the field says what the limit is', w.requests.length === 0 && text( w.view ).indexOf( 'gross.pdf: '+ fmt( E('media_size'), '2 '+ W('unit/megabyte') ) ) !== -1 );
	pick( [ { name : 'ohne-endung', size : 100 } ] );
	check( 'F. a file with no extension is never sent', w.requests.length === 0 );
}

{
	const w = world( null, atFolder('preise') );

	w.open();

	const pick = function( files ) { const input = inputs( w.view, 'file' )[0]; input.files = files; fire( input, 'change' ) };

	pick( [ { name : 'ok.pdf', size : 100 }, { name : 'falsch.pdf', size : 100 }, { name : 'x.txt', size : 100 }, { name : 'y.txt', size : 100 } ] );

	const state = STATE();

	state.folders[0].files.push( file( 'aaaaaaaaaaa0', 'ok.pdf' ) );
	w.answer( 200, state );
	check( 'F. the second file is on its way after the first was taken', w.requests.length === 1 && w.requests[0].extra.file.name === 'falsch.pdf' );
	w.answer( 400, { error : 'x', code : 'media_type', params : [ 'pdf' ], field : 'file' } );
	check( 'F. the first refusal stops the files that are left: nothing more is sent', w.requests.length === 0 );
	check( 'F. ... and the field says which file was refused, why - in the words of the server - and that the two that were left were not uploaded', text( w.view ).indexOf( 'falsch.pdf: '+ fmt( E('media_type'), 'pdf' )+ ' '+ fmt( W('error/rest'), 2 ) ) !== -1 );
	check( 'F. ... the file that was taken is in the list and the toast says one file was uploaded', idsOf( w.view ).split(',').length === 4 && w.toasts.join() === W('msg/uploaded-one') );
	check( 'F. ... the field is free for another try: its button can be pressed and it holds no busy mark', named( w.view, W('label/choose') )[0] !== undefined && named( w.view, W('label/choose') )[0].disabled !== true && byClass( w.view, 'media-admin-upload' )[0].attributes['aria-busy'] === undefined
		&& byClass( w.view, 'nino-admin-filefield' ).every( function( node ) { return node.attributes['aria-busy'] === undefined } ) );
}

{
	const w = world( null, atFolder('preise') );

	w.open();

	const input = inputs( w.view, 'file' )[0];

	input.files = [ { name : 'a.pdf', size : 100 }, { name : 'b.pdf', size : 100 } ];
	fire( input, 'change' );
	w.answer( 413, { error : 'x', code : 'post_too_large', params : [ 8 ] } );
	check( 'F. a request the server refuses as too large ends the upload with the words of that code - the last one that is left is said as one', text( w.view ).indexOf( fmt( E('post_too_large'), 8 ) ) !== -1 && text( w.view ).indexOf( W('error/rest-one') ) !== -1 && w.requests.length === 0 );
}

{
	const state = STATE();

	for( let at = 3; at < 199; at++ )
		state.folders[0].files.push( file( String( at ).padStart( 12, '0' ), 'f'+ at+ '.pdf' ) );

	const w = world( { state : state }, atFolder('preise') );

	w.open();

	const input = inputs( w.view, 'file' )[0];

	input.files = [ { name : 'a.pdf', size : 1 }, { name : 'b.pdf', size : 1 }, { name : 'c.pdf', size : 1 } ];
	fire( input, 'change' );
	check( 'F. more files than the folder has room for are not sent at all - the field says the folder is full, with the number', w.requests.length === 0 && text( w.view ).indexOf( fmt( E('media_files_full'), 200 ) ) !== -1 );
}

// --- G. the record of a file ---------------------------------------------------------------------------------------------------------

{
	const w = world( null, atFolder('preise') );

	w.open();

	const rows = rowsOf( w.view );

	fire( rows[1], 'click', { target : rows[1] } );

	const dialog = w.openDialog();

	check( 'G. a click on a row opens the record of the file at #media/media/<folder>/<file>, with its title in its head and its name under it', dialog !== undefined && w.h.hash() === atFile( 'preise', F2 )( w.h )
		&& byClass( dialog, 'nino-admin-dialog-title' )[0].textContent === 'Menu' && byClass( dialog, 'nino-admin-dialog-subtitle' )[0].textContent === 'speisekarte.txt' );

	const fields = inputs( dialog, 'text' );
	const selects = findAll( dialog, function( node ) { return node.tagName === 'SELECT' } );

	check( 'G. its form holds the title in the working language, the name and the folder - and reads the address, the kind, the size and the day', fields.length === 2 && fields[0].value === 'Menu' && fields[1].value === 'speisekarte.txt' && selects.length === 1 && selects[0].children.length === 3
		&& byClass( dialog, 'nino-admin-readline' ).length === 4 && text( dialog ).indexOf('/site/.media/'+ F2+ '/speisekarte.txt') !== -1 );
	check( 'G. the label of the title names the language it is for', text( dialog ).indexOf( fmt( W('label/title-in'), 'en_US' ) ) !== -1 );
	check( 'G. the bar has the deletion at the left, the address and the replacement beside the one main button Save - and no more', ( function() {
		const bar = byClass( dialog, 'nino-admin-actionbar' )[0];
		const labels = buttons( bar ).filter( function( button ) { return button.hidden !== true } ).map( function( button ) { return button.textContent } );

		return labels[0] === W('label/delete-file') && labels.indexOf( W('label/copy-address') ) !== -1 && labels.indexOf( W('label/replace') ) !== -1 && labels[labels.length - 1] === english['/_admin/common/label/save'] && labels.length === 4 && byClass( bar, 'nino-admin-btn-primary' ).length === 1;
	} )() );

	const save = named( dialog, english['/_admin/common/label/save'] )[0];

	fire( save, 'click' );
	check( 'G. a save with nothing changed sends nothing', w.requests.length === 0 );

	fields[0].value = '  Karte  ';
	fire( fields[0], 'input' );
	fire( save, 'click' );
	check( 'G. a new title posts the id, the working language and the title - and only that', w.requests.length === 1 && w.requests[0].action === 'media/file-title' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : F2, locale : 'en_US', title : 'Karte' } ) );

	const titled = STATE();

	titled.folders[0].files[1].title = { de_DE : 'Speisekarte', en_US : 'Karte' };
	w.answer( 200, titled );
	check( 'G. the row shows the new title and the record stays open', text( rowsOf( w.view )[1] ).indexOf('Karte') !== -1 && w.openDialog() === dialog );
}

{
	const w = world( null, atFile( 'preise', F2 ) );

	w.open();

	const dialog = w.openDialog();
	const fields = inputs( dialog, 'text' );
	const save = named( dialog, english['/_admin/common/label/save'] )[0];

	fields[1].value = 'karte.txt';
	fire( fields[1], 'input' );
	fire( save, 'click' );

	const question = w.questions[w.questions.length - 1];

	check( 'G. a new name is asked about before anything is sent: nested over the record, and it says that the address changes with the name and that links to the old address lead nowhere', question !== undefined && question.level === 'big' && question.options.nested === true
		&& question.options.message === fmt( W('confirm/rename'), 'speisekarte.txt', 'karte.txt' ) && /links/i.test( question.options.message ) && question.options.title === W('confirm/rename-title') && question.options.yes === W('confirm/rename-title') && w.requests.length === 0 );
	question.options.onChoose( false );
	check( 'G. a no sends nothing, the record stays open with what was typed', w.requests.length === 0 && w.openDialog() === dialog && fields[1].value === 'karte.txt' );
	fire( save, 'click' );
	w.questions[w.questions.length - 1].options.onChoose( true );
	check( 'G. a yes posts the id and the name', w.requests.length === 1 && w.requests[0].action === 'media/file-rename' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : F2, name : 'karte.txt' } ) );
	w.answer( 400, { error : 'x', code : 'media_name_taken', field : 'name' } );
	check( 'G. a name that is taken is said in the record, which stays open with the input as typed', fields[1].value === 'karte.txt' && w.openDialog() === dialog && text( dialog ).indexOf( E('media_name_taken') ) !== -1 );

	fire( save, 'click' );
	w.questions[w.questions.length - 1].options.onChoose( true );

	const renamed = STATE();

	renamed.folders[0].files[1].name = 'karte.txt';
	renamed.folders[0].files[1].url = '/site/.media/'+ F2+ '/karte.txt';
	w.answer( 200, renamed );
	check( 'G. after a rename the record reads the new address - what it only reads is not left as it was - and its head the new name', text( dialog ).indexOf('/site/.media/'+ F2+ '/karte.txt') !== -1 && text( dialog ).indexOf('/site/.media/'+ F2+ '/speisekarte.txt') === -1
		&& byClass( dialog, 'nino-admin-dialog-subtitle' )[0].textContent === 'karte.txt' );
}

{
	const limits = LIMITS();

	limits.finfo = false;

	const w = world( { limits : limits }, atFile( 'preise', F2 ) );

	w.open();

	const labels = buttons( byClass( w.openDialog(), 'nino-admin-actionbar' )[0] ).filter( function( button ) { return button.hidden !== true } ).map( function( button ) { return button.textContent } );

	check( 'G. where this server cannot look at the bytes of a file the record offers no replacement - a button with no effect is not drawn - and still the address', labels.indexOf( W('label/replace') ) === -1 && labels.indexOf( W('label/copy-address') ) !== -1 );
}

{
	const w = world( null, atFile( 'preise', F2 ) );

	w.open();

	const dialog = w.openDialog();
	const select = findAll( dialog, function( node ) { return node.tagName === 'SELECT' } )[0];
	const save = named( dialog, english['/_admin/common/label/save'] )[0];

	select.value = 'leer';
	fire( select, 'change' );
	fire( save, 'click' );
	check( 'G. a move posts the id and the folder, and asks nothing: the address of the file stays', w.questions.length === 0 && w.requests[0].action === 'media/file-move' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : F2, folder : 'leer' } ) );

	const moved = STATE();

	moved.folders[2].files.push( moved.folders[0].files.splice( 1, 1 )[0] );
	w.answer( 200, moved );
	check( 'G. the record follows the file into the other folder: the address names it there, the view is that folder, the file is no row of the first', w.h.hash() === atFile( 'leer', F2 )( w.h ) && idsOf( w.view ) === F2 && w.openDialog() === dialog );
}

{
	const w = world( null, atFile( 'preise', F2 ) );

	w.open();

	const dialog = w.openDialog();
	const fields = inputs( dialog, 'text' );
	const select = findAll( dialog, function( node ) { return node.tagName === 'SELECT' } )[0];
	const save = named( dialog, english['/_admin/common/label/save'] )[0];

	fields[0].value = 'Neu';
	fire( fields[0], 'input' );
	fields[1].value = 'neu.txt';
	fire( fields[1], 'input' );
	select.value = 'markup';
	fire( select, 'change' );
	fire( save, 'click' );
	w.questions[w.questions.length - 1].options.onChoose( true );

	const written = STATE();

	written.folders[0].files[1].title = { de_DE : 'Speisekarte', en_US : 'Neu' };
	w.answer( 200, written );
	check( 'G. a save of three changes sends them one after the other: the title first, then - after the question - the name', w.requests.length === 1 && w.requests[0].action === 'media/file-rename' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : F2, name : 'neu.txt' } ) );

	const renamed = clone( written );

	renamed.folders[0].files[1].name = 'neu.txt';
	renamed.folders[0].files[1].url = '/site/.media/'+ F2+ '/neu.txt';
	w.answer( 200, renamed );
	w.answer( 400, { error : 'x', code : 'media_files_full', params : [ 200 ] } );
	check( 'G. where the last is refused the first two stay saved: the record says why, reads the address and the name the file has at that moment - and the row shows the new title', w.requests.length === 0 && text( dialog ).indexOf( fmt( E('media_files_full'), 200 ) ) !== -1
		&& text( dialog ).indexOf('/site/.media/'+ F2+ '/neu.txt') !== -1 && byClass( dialog, 'nino-admin-dialog-subtitle' )[0].textContent === 'neu.txt' && text( rowsOf( w.view )[1] ).indexOf('Neu') !== -1 && w.openDialog() === dialog );
}

{
	const w = world( null, atFile( 'preise', F2 ) );

	w.open();

	const dialog = w.openDialog();
	const drop = named( dialog, W('label/delete-file') )[0];

	fire( drop, 'click' );

	const question = w.questions[0];

	check( 'G. the deletion from the record asks - nested, naming the file, the highest weight - and says that links to the address lead nowhere and that Replace is the way that breaks none', question.level === 'destructive' && question.options.nested === true && question.options.details[0] === 'speisekarte.txt'
		&& question.options.message === fmt( W('confirm/delete-file'), 'Menu' ) && /links/i.test( question.options.message ) && question.options.message.indexOf( W('label/replace') ) !== -1 && w.requests.length === 0 );
	question.options.onChoose( true );
	check( 'G. a yes posts the one action for this id', w.requests.length === 1 && w.requests[0].action === 'media/file-delete' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : F2 } ) );

	const gone = STATE();

	gone.folders[0].files.splice( 1, 1 );
	w.answer( 200, gone );
	check( 'G. the file goes from the directory and the record is closed', idsOf( w.view ) === [ F1, F3 ].join() && w.h.dialogs.filter( function( d ) { return d.open } ).length === 0 );
}

{
	const w = world( null, atFolder('preise') );

	w.open();

	const row = rowsOf( w.view )[0];
	const drop = byClass( row, 'nino-admin-menu-item--danger' )[0];

	drop.listeners.click[0]();
	w.questions[0].options.onChoose( true );

	const gone = STATE();

	gone.folders[0].files.shift();
	w.answer( 200, gone );
	check( 'G. the deletion from a row asks the same, posts the id and redraws the rows, saying it is deleted', w.questions[0].options.nested === false && w.requests.length === 0 && idsOf( w.view ) === [ F2, F3 ].join() && w.toasts.join() === english['/_admin/common/msg/deleted'] );
}

// --- H. replace, order, copy the address ------------------------------------------------------------------------------------------------

{
	const w = world( null, atFolder('preise') );

	w.open();
	named( rowsOf( w.view )[0], fmt( W('label/replace-of'), 'preisliste.pdf' ) )[0].listeners.click[0]( { currentTarget : null } );

	const dialog = w.forms[0];

	check( 'H. replacing is a dialog with the one file field of the extension the file has - the name and the address stay, and the dialog says so', dialog.title === W('dialog/replace') && dialog.message === fmt( W('msg/replace-of'), 'preisliste.pdf' ) && dialog.submit === W('dialog/replace')
		&& dialog.body !== undefined && inputs( dialog.body, 'file' ).length === 1 && inputs( dialog.body, 'file' )[0].accept === '.pdf' && text( dialog.body ).indexOf( fmt( W('note/replace'), 'PDF', '2 '+ W('unit/megabyte') ) ) !== -1 );

	let made = w.controller();

	dialog.onSubmit( {}, made.ctl );
	check( 'H. no file chosen sends nothing and says at the field that the file is missing', w.requests.length === 0 && made.said.idle === 1 && text( dialog.body ).indexOf( fmt( english['/_admin/common/error/missing'], W('label/file') ) ) !== -1 );

	const input = inputs( dialog.body, 'file' )[0];

	input.files = [ { name : 'neu.txt', size : 10 } ];
	fire( input, 'change' );
	const said = text( dialog.body );

	made = w.controller();
	dialog.onSubmit( {}, made.ctl );
	check( 'H. a file of another extension is not taken by the field - it says so, in the words of the workbench - and nothing is sent', said.indexOf( english['/_admin/common/error/file-type'].split('%s')[0] ) !== -1 && w.requests.length === 0 && made.said.idle === 1 );

	input.files = [ { name : 'neu.PDF', size : 10 } ];
	fire( input, 'change' );
	made = w.controller();
	dialog.onSubmit( {}, made.ctl );
	check( 'H. a file of the extension goes with the id, in one request', w.requests.length === 1 && w.requests[0].action === 'media/replace' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : F1 } ) && w.requests[0].extra.file.name === 'neu.PDF' );
	w.answer( 413, { error : 'x', code : 'media_size', params : [ '2 MB' ] } );
	check( 'H. a refusal of the server is said at the field and the dialog stays', made.said.closed === 0 && made.said.idle === 1 && text( dialog.body ).indexOf( fmt( E('media_size'), '2 MB' ) ) !== -1 );

	made = w.controller();
	dialog.onSubmit( {}, made.ctl );

	const replaced = STATE();

	replaced.folders[0].files[0].size = 999;
	w.answer( 200, replaced );
	check( 'H. a replaced file closes the dialog, shows the new size and says so', made.said.closed === 1 && text( rowsOf( w.view )[0] ).indexOf( '999 '+ W('unit/byte') ) !== -1 && w.toasts.join() === W('msg/replaced') );
}

{
	const limits = LIMITS();

	limits.types = [ 'txt', 'csv' ];

	const w = world( { limits : limits }, atFolder('preise') );

	w.open();
	named( rowsOf( w.view )[0], fmt( W('label/replace-of'), 'preisliste.pdf' ) )[0].listeners.click[0]( { currentTarget : null } );

	const dialog = w.forms[0];
	const input = inputs( dialog.body, 'file' )[0];
	const made = w.controller();

	input.files = [ { name : 'neu.pdf', size : 10 } ];
	fire( input, 'change' );
	dialog.onSubmit( {}, made.ctl );
	check( 'H. a file whose extension is taken off the list of the project is not sent as a replacement: the field says which extensions are taken', w.requests.length === 0 && made.said.idle === 1 && text( dialog.body ).indexOf( fmt( E('media_ext'), 'txt, csv' ) ) !== -1 );
}

{
	const w = world( null, atFolder('preise') );

	w.open();

	const row = rowsOf( w.view )[1];

	named( row, fmt( W('label/up-of'), 'Menu' ) )[0].listeners.click[0]();
	check( 'H. the move up of a file posts the folder and the whole order of its files with this one a place higher', w.requests[0].action === 'media/file-reorder' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { folder : 'preise', order : [ F2, F1, F3 ] } ) );

	const ordered = STATE();

	ordered.folders[0].files = [ ordered.folders[0].files[1], ordered.folders[0].files[0], ordered.folders[0].files[2] ];
	w.answer( 200, ordered );
	check( 'H. the rows follow the answer and the toast says the order is saved', idsOf( w.view ) === [ F2, F1, F3 ].join() && w.toasts.join() === W('msg/ordered') );
}

// The clipboard answers with a promise: the checks that follow run when it has
const settled = function() { return Promise.resolve().then( function() { return Promise.resolve() } ).then( function() { return Promise.resolve() } ) };

const copying = ( function() {
	const w = world( null, atFolder('preise') );

	w.open();
	named( rowsOf( w.view )[0], W('label/copy-address') )[0].listeners.click[0]( { currentTarget : null } );

	return settled().then( function() {

		check( 'H. the address is copied as the path below the website that a button takes, and the toast says so', w.copied.join() === '/site/.media/'+ F1+ '/preisliste.pdf' && w.toasts.join() === W('msg/copied') && w.dialogs.length === 0 );

		const without = world( { clipboard : false }, atFolder('preise') );

		without.open();
		named( rowsOf( without.view )[0], W('label/copy-address') )[0].listeners.click[0]( { currentTarget : null } );

		return settled().then( function() {

			const shown = without.dialogs[0];

			check( 'H. where the browser has no clipboard the address is shown, as text, in a dialog with a sentence that says to copy it by hand - and no toast says it was copied', shown !== undefined && shown.title === W('label/copy-address') && shown.message === W('msg/copy-by-hand')
				&& text( shown.content ).indexOf('/site/.media/'+ F1+ '/preisliste.pdf') !== -1 && text( shown.content ).indexOf( W('msg/copy-by-hand') ) !== -1 && without.toasts.length === 0 );
		} );
	} );
} )();

// --- J. the working language, the focus, a name that is markup ---------------------------------------------------------------------------

// A file with a title in the native language only, one with both, and the working language another than the native one
const TWO = function() {
	const state = STATE();

	state.folders[0].files[0].title = { en_US : 'Price' };
	state.folders[0].files[1].title = { en_US : 'Menu', de_DE : 'Speisekarte' };

	return state;
};

// What has the focus, and the row it is in
const rowFocused = function( w ) {
	for( let node = w.h.doc.activeElement; node !== null && node !== undefined; node = node.parentNode )
		if( node.dataset !== undefined && node.dataset.row !== undefined )
			return node.dataset.row;

	return '';
};

{
	const w = world( { state : TWO(), work : 'de_DE' }, atFile( 'preise', F1 ) );

	w.open();

	const dialog = w.openDialog();
	const fields = inputs( dialog, 'text' );

	check( 'J. a title that has words in the native language only: the field of another working language starts empty - never another language\'s words - and says which language it is for', fields[0].value === '' && text( dialog ).indexOf( fmt( W('label/title-in'), 'de_DE' ) ) !== -1 );
	check( 'J. ... while the row shows the title of the native language, since the working one has none', text( rowsOf( w.view )[0] ).indexOf('Price') !== -1 && text( rowsOf( w.view )[1] ).indexOf('Speisekarte') !== -1 );

	fields[0].value = 'Preis';
	fire( fields[0], 'input' );
	fire( named( dialog, english['/_admin/common/label/save'] )[0], 'click' );
	check( 'J. a title typed is posted for the working language, not for the native one', w.requests.length === 1 && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : F1, locale : 'de_DE', title : 'Preis' } ) );
}

{
	const w = world( { state : TWO(), work : 'en_US' }, atFolder('preise') );

	w.open();
	check( 'J. in the native language the rows show its titles', text( rowsOf( w.view )[1] ).indexOf('Menu') !== -1 && text( rowsOf( w.view )[1] ).indexOf('Speisekarte') === -1 );

	w.h.admin.workLocale.current = 'de_DE';
	w.h.admin.workLocale._followers.forEach( function( follower ) { follower.handler( 'de_DE' ) } );
	check( 'J. when the working language changes the rows are drawn in the new one', text( rowsOf( w.view )[1] ).indexOf('Speisekarte') !== -1 && text( rowsOf( w.view )[1] ).indexOf('Menu') === -1 );
}

{
	const w = world( null, atFolder('preise') );

	w.open();

	const drop = byClass( rowsOf( w.view )[0], 'nino-admin-menu-item--danger' )[0];

	drop.listeners.click[0]();
	w.questions[0].options.onChoose( true );

	const gone = STATE();

	gone.folders[0].files.shift();
	w.answer( 200, gone );
	check( 'J. after a deletion from a row the focus goes to the next row', rowFocused( w ) === F2, rowFocused( w ) );
}

{
	const w = world( null, atFolder('preise') );

	w.open();

	const input = inputs( w.view, 'file' )[0];

	input.files = [ { name : 'bild.png', size : 100 } ];
	fire( input, 'change' );
	check( 'J. after a refusal the focus is on the button that chooses files', w.requests.length === 0 && w.h.doc.activeElement === named( w.view, W('label/choose') )[0] );
}

{
	const w = world( null, atFolder('preise') );

	w.open();
	named( w.view, W('label/rename-folder') )[0].listeners.click[0]();

	const markup = '<img src=x onerror=alert(2)>';
	const made = w.controller();

	w.forms[0].onSubmit( { name : markup }, made.ctl );

	const renamed = STATE();

	renamed.folders[0].name = markup;
	w.answer( 200, renamed );
	check( 'J. the title of the folder view after a rename to a name that is markup is that name as text - nothing of it is written as markup', byClass( w.view, 'nino-admin-contextbar-title' )[0].textContent === markup
		&& findAll( w.view, function( node ) { return node.tagName === 'IMG' } ).length === 0 && markupWrites.filter( function( write ) { return write.html.indexOf('alert(2)') !== -1 } ).length === 0 );
}

// --- I. the data and the actions, apart from the screen -------------------------------------------------------------------------------------

copying.then( function() {

	const w = world();
	const data = w.panel.model;
	const limits = LIMITS();

	check( 'I. the size, the day and the title are pure: they answer without a page', data.size( 1536 ) === '1.5 '+ W('unit/kilobyte') && data.size( 1792 ) === '1.8 '+ W('unit/kilobyte') && data.size( 33554432 ) === '32 '+ W('unit/megabyte') && data.size( 5 ) === '5 '+ W('unit/byte') && data.day( '2026-11-02T10:15:00Z' ) === '2026-11-02' && data.day( 'x' ) === ''
		&& data.textIn( { en_US : 'a' }, 'en_US' ) === 'a' && data.textIn( { en_US : 'a' }, 'de_DE' ) === '' && data.textIn( 'b', 'de_DE' ) === 'b' );
	check( 'I. the title that names a file is the working language, else the native one, else any that has words, else the file name - and a title that is one string is the title of every language', data.shown( { title : { de_DE : 'D', en_US : 'E' }, name : 'x.pdf' }, 'en_US', 'de_DE' ) === 'E' && data.shown( { title : { fr_FR : 'F', de_DE : 'D' }, name : 'x.pdf' }, 'en_US', 'de_DE' ) === 'D'
		&& data.shown( { title : 'Plain', name : 'x.pdf' }, 'en_US', 'de_DE' ) === 'Plain'
		&& data.shown( { title : { fr_FR : 'F' }, name : 'x.pdf' }, 'en_US', 'de_DE' ) === 'F' && data.shown( { title : '', name : 'x.pdf' }, 'en_US', 'de_DE' ) === 'x.pdf' && data.shown( { title : {}, name : 'x.pdf' }, 'en_US', 'de_DE' ) === 'x.pdf' );
	check( 'I. what is wrong with a file before it is sent: an extension that is not taken, one that is not the extension of the file replaced, a file over the largest one - and nothing for a file that may go', ( data.problem( { name : 'a.exe', size : 1 }, limits ) ?? {} ).code === 'media_ext'
		&& ( data.problem( { name : 'a.pdf', size : 1 }, limits, 'txt' ) ?? {} ).code === 'media_ext_changed' && ( data.problem( { name : 'a.pdf', size : 2097153 }, limits ) ?? {} ).code === 'media_size' && data.problem( { name : 'A.PDF', size : 2097152 }, limits ) === null
		&& ( data.problem( { name : '.pdf', size : 1 }, limits ) ?? {} ).code === 'media_ext' );
	check( 'I. the actions are the twelve of the server', Object.keys( w.panel.actions ).sort().join() === 'dropFile,dropFolder,limits,list,move,orderFiles,orderFolders,rename,replace,saveFolder,title,upload' );

	// every word the script reads is in both languages
	const source = fs.readFileSync( path.join( featureDir, 'assets/admin.js' ), 'utf8' );
	const keys = new Set();
	const missing = [];

	( source.match( /\bw\(\s*'([a-z0-9/-]+)'\s*\)/g ) ?? [] ).forEach( function( call ) { keys.add( '/_admin/media/'+ /'([^']+)'/.exec( call )[1] ) } );
	( source.match( /'(?:label|msg|hint|confirm|dialog|empty|error|note|kind|unit)\/[a-z0-9-]+'/g ) ?? [] ).forEach( function( literal ) { keys.add( '/_admin/media/'+ literal.slice( 1, -1 ) ) } );
	( source.match( /'\/_admin\/media\/[a-z0-9/-]+'/g ) ?? [] ).forEach( function( literal ) { keys.add( literal.slice( 1, -1 ) ) } );
	( source.match( /code : '(media_[a-z_]+)'/g ) ?? [] ).forEach( function( literal ) { keys.add( '/_admin/error/'+ /'([^']+)'/.exec( literal )[1] ) } );

	keys.forEach( function( key ) {
		if( ( english[key] ?? '' ) === '' || ( german[key] ?? '' ) === '' )
			missing.push( key );
	} );

	check( 'I. every word the script reads is in both languages of the panel'+ ( missing.length === 0 ? '' : ' - missing: '+ missing.join(', ') ), keys.size > 60 && missing.length === 0 );
	check( 'I. the two files of words declare the same keys', Object.keys( own('en_US') ).join('|') === Object.keys( own('de_DE') ).join('|') );
	check( 'I. the words that say a number have a form for one and a form for the others in both languages, and the plural is no "(n)"', [ 'label/count', 'msg/uploaded', 'error/rest' ].every( function( key ) {
		return [ german, english ].every( function( set ) { return typeof set['/_admin/media/'+ key] === 'string' && typeof set['/_admin/media/'+ key+ '-one'] === 'string' && set['/_admin/media/'+ key].indexOf('(') === -1 } );
	} ) );

	done();
} );

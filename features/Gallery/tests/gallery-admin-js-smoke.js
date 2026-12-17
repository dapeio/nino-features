/**
 *	Nino features
 *	gallery-admin-js-smoke.js	What the script of the panel does with the address, over the kernel's stand-in of a page, the real Nino.adminUi and the
 *											real router of the workbench, a few pins:
 *
 *											A. an album is a key and its settings are a word: the key settings is an album, @settings the part of any album
 *											B. what the panel writes into the address is read back by the router as the same screen and the same parts
 *											C. an address the panel does not know - an album that is not there, a word it has not, a key written as a word - is the albums
 *											D. saving the name and the sizes of an album says "Saved." once
 *											E. an address that moves inside the album that is open keeps what was typed and asks nothing; one that leaves the album asks first
 *											F. the standard actions of a row and of a card are icon buttons that carry their name: Delete of an album, Edit and Delete of a picture
 *											G. an upload is made smaller in the browser for the sizes of the album, and what is sent is what that makes
 *											H. the word @new is the dialog of a new album over the albums, and the address is the albums' own once it is open
 *
 *											The helpers - check(), done(), findAll(), fire(), element(), documentOf(), load() and shellRouter() - are those of tests/harness.js
 *											of the checkout, three levels up or the one NINO_ROOT names. gallery-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Gallery/tests/gallery-admin-js-smoke.js
 *	       NINO_ROOT=../nino node features/Gallery/tests/gallery-admin-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, fire, load, element, findAll, documentOf, shellRouter } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const words = fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) );
const workbench = fills('_admin/text/en_US.php');

const album = function( key ) {
	return { key : key, name : 'Album '+ key, images : [], settings : { thumbWidth : 500, thumbHeight : 500, largeWidth : 1600, largeHeight : 1600, columns : 3, keepRatio : false } };
};

const LIMIT_BYTES = 2097152;

const LIST = {
	albums : [ album( 'summer' ), album( 'settings' ), album( 'new' ) ],
	ranges : { thumbWidth : [ 50, 2000 ], thumbHeight : [ 50, 2000 ], largeWidth : [ 100, 4000 ], largeHeight : [ 100, 4000 ], columns : [ 1, 6 ] },
	native : 'en_US', maxText : 300, maxKey : 64, maxImages : 200,
};

/** The script in a page of its own, over the router of the workbench: the address is a hash, the requests are answered by the test */
function world( hash ) {

	const page = element('div');
	const list = element('div');
	const view = element('div');
	const requests = [];
	const toasts = [];
	const asked = [];
	const hold = { on : false };
	const state = { hash : hash ?? '#gallery' };

	list.id = 'gallery-list';
	view.id = 'gallery-album';
	page.appendChild( list );
	page.appendChild( view );

	const doc = documentOf( page );

	doc.documentElement = { lang : 'en-US' };
	doc.body = element('body');
	doc.activeElement = null;
	doc.createElement = function( tag ) { return element( tag ) };

	// The limits the page carries for an upload: the field of the pictures has to be one that a large photo can pass
	const wrap = element('div');

	wrap.dataset = { uploadBytes : String( LIMIT_BYTES ), uploadPixels : '20000000' };
	doc.getElementById = function( id ) { return id === 'admin-page-wrap' ? wrap : ( id === list.id ? list : ( id === view.id ? view : null ) ) };

	// The router of the workbench itself, over the panes this panel has: what the panel writes is read back by it
	const codec = shellRouter( { gallery : [ [ 'gallery', 'gallery' ], [ 'gallery-settings', 'settings' ] ] } );
	const router = codec.stub( {
		current : function() { return codec.read( state.hash ) },
		isActive : function() { return true },
		go : function( panel, parts ) { state.hash = codec.check( panel, parts ) },
		set : function( panel, parts ) { state.hash = codec.check( panel, parts ) },
		// The real one: it asks the registry only for a move that leaves the album, and runs what it is given in every other case
		leave : function() { return codec.router.leave.apply( codec.router, arguments ) },
	} );

	// What the shell is asked before an album is left: kept for the test, and let through unless it holds the answer back
	const dirty = {
		register : function() {},
		isDirty : function() { return false },
		refresh : function() {},
		guard : function( names, proceed, cancel ) { asked.push( { names : names, proceed : proceed, cancel : cancel } ); if( hold.on !== true ) proceed() },
	};

	codec.box.Nino.admin.dirty = dirty;

	const Nino = {
		dir : '/site',
		events : { bindCallback : function() {} },
		content : { getText : function( key ) { return words[key] ?? workbench[key] ?? '' } },
		http : { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, file : data.file, callback : callback } ) } },
		admin : { router : router, dirty : dirty, workLocale : { current : 'en_US', native : 'en_US' } },
	};

	const sandbox = { console : console, document : doc, Nino : Nino, URL : URL, encodeURIComponent : encodeURIComponent, CSS : { escape : function( value ) { return String( value ) } } };

	sandbox.window = { Nino : Nino, location : { hash : '', href : 'http://workbench.test/_admin/' }, setTimeout : function() { return 0 }, clearTimeout : function() {} };

	const context = vm.createContext( sandbox );

	load( '_admin/assets/Nino.admin.js', context );
	Nino.adminUi.say = function( text ) { toasts.push( text ) };
	load( relative, context );

	const w = {
		Nino : Nino, list : list, view : view, state : state, codec : codec, panel : Nino.admin.gallery, requests : requests, toasts : toasts, asked : asked, hold : hold,
		// The shell shows the panel at an address, and the server answers the list where the panel asks for it - a move inside the album that is open asks for nothing
		at : function( where ) {
			state.hash = where;
			w.panel.showCurrent();

			if( requests.length > 0 )
				requests.shift().callback( { status : 200, responseJSON : JSON.parse( JSON.stringify( LIST ) ) } );
		},
	};

	return w;
}

// The server's answer to the oldest request that is waiting
const answer = function( w, body ) { w.requests.shift().callback( { status : 200, responseJSON : body } ) };
const hidden = function( node ) { return node.classList.contains('admin-hidden') };
// The key of the album on screen, and the part of it that is open: the tab that is active
const title = function( root ) { return findAll( root, function( node ) { return node.className === 'nino-admin-contextbar-code' } ).map( function( node ) { return node.textContent } ).join() };
const open = function( w ) { return findAll( w.view, function( node ) { return String( node.className ).indexOf('nino-admin-tab is-active') !== -1 } ).map( function( node ) { return node.textContent } ).join() };
// The names of the two tabs as the feature's file holds them
const IMAGES = words['/_admin/gallery/tab/images'] ?? '';
const SETTINGS = words['/_admin/gallery/tab/settings'] ?? '';

// --- A. a key or a word ---------------------------------------------------------------------------------------------------------

{
	check( 'A. the two tabs have names of their own, neither of them empty', IMAGES !== '' && SETTINGS !== '' && IMAGES !== SETTINGS );

	const w = world();

	w.at('#gallery/gallery/summer');
	check( 'A. an album is opened by its key, at its pictures: the address stays what it is', hidden( w.view ) === false && title( w.view ) === 'summer' && w.state.hash === '#gallery/gallery/summer' && open( w ) === IMAGES );

	w.at('#gallery/gallery/summer/@settings');
	check( 'A. the word @settings is the part of the album with its name and its sizes, and the address keeps it', open( w ) === SETTINGS && w.state.hash === '#gallery/gallery/summer/@settings' );

	const called = world();

	called.at('#gallery/gallery/settings');
	check( 'A. an album called settings is an album: its key is no word, and it opens at its pictures', hidden( called.view ) === false && title( called.view ) === 'settings' && open( called ) === IMAGES && called.state.hash === '#gallery/gallery/settings' );

	called.at('#gallery/gallery/settings/@settings');
	check( 'A. the album called settings has the part @settings, and the two are told apart by the segment as it is written', open( called ) === SETTINGS && title( called.view ) === 'settings' && called.state.hash === '#gallery/gallery/settings/@settings' );

	called.at('#gallery/gallery/settings/settings');
	check( 'A. the key settings behind an album is no word, and no part: the pictures of the album stand, written without it', open( called ) === IMAGES && called.state.hash === '#gallery/gallery/settings' );

	check( 'A. every address the panel wrote or drew was read back by the router as the same screen and the same parts, the word as a word and the key as a key', [ w, called ].every( function( one ) { return one.codec.mismatches.length === 0 } )
		&& w.codec.written.some( function( written ) { return written.parts.length === 2 && typeof written.parts[1] === 'object' } ) && called.codec.written.some( function( written ) { return written.parts[0] === 'settings' && typeof written.parts[1] === 'object' } ) );
}

// --- C. what the panel does not know ---------------------------------------------------------------------------------------------

{
	[ '#gallery/gallery/nosuch', '#gallery/gallery/%40settings', '#gallery/gallery/@settings', '#gallery/gallery/@zzz/summer' ].forEach( function( hash ) {

		const w = world();

		w.at( hash );
		check( 'C. '+ hash+ ' is no album of the panel: the albums stand, and the address is written over by the one of the albums', w.state.hash === '#gallery' && hidden( w.list ) === false );
	} );

	const w = world();

	w.at('#gallery/gallery/summer/@zzz');
	check( 'C. a word of the part that the panel has not is the pictures of the album', w.state.hash === '#gallery/gallery/summer' );
}

// --- D. saving ----------------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.at('#gallery/gallery/summer/@settings');
	findAll( w.view, function( node ) { return node.tagName === 'FORM' } )[0].listeners.submit[0]( { preventDefault : function() {} } );

	const sent = w.requests[0];

	check( 'D. the form of an album is sent as album-save, and nothing is said before the server has answered', sent !== undefined && sent.action === 'gallery/album-save' && w.toasts.length === 0 );

	answer( w, { albums : JSON.parse( JSON.stringify( LIST.albums ) ) } );

	check( 'D. a saved album says so once: the bar of the form says it, and the panel adds nothing', w.requests.length === 0 && w.toasts.length === 1 && w.toasts[0] === workbench['/_admin/common/msg/saved'] && workbench['/_admin/common/msg/saved'] !== '' );
}

// --- E. the address moves --------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.at('#gallery/gallery/summer/@settings');

	const name = findAll( w.view, function( node ) { return node.tagName === 'INPUT' && node.dataset.key === 'name' } )[0];

	name.value = 'A draft';
	w.requests.length = 0;
	w.state.hash = '#gallery/gallery/summer';
	w.panel.showCurrent();

	check( 'E. an address that names the pictures of the album that is open shows them and asks nothing, and the form is not drawn again: the name that was typed is in it, and the list is not read from the server again',
		open( w ) === IMAGES && w.asked.length === 0 && w.requests.length === 0 && findAll( w.view, function( node ) { return node.tagName === 'INPUT' && node.dataset.key === 'name' } )[0] === name && name.value === 'A draft' );

	w.hold.on = true;
	w.state.hash = '#gallery';
	w.panel.showCurrent();

	check( 'E. an address that leaves the album asks the shell first, and until it answers the album stays as it is, with the draft', w.asked.length === 1 && JSON.stringify( w.asked[0].names ) === '["gallery"]' && hidden( w.view ) === false && name.value === 'A draft' && w.requests.length === 0 );

	w.asked[0].proceed();
	answer( w, JSON.parse( JSON.stringify( LIST ) ) );

	check( 'E. and where the answer lets it go the albums are shown', hidden( w.list ) === false && w.state.hash === '#gallery' );
}

// --- F. the standard actions are icon buttons ---------------------------------------------------------------------------------------

{
	const w = world();
	const buttons = function( root ) { return findAll( root, function( node ) { return node.tagName === 'BUTTON' } ) };
	const dump = function( node ) { return node.tagName+ JSON.stringify( node.attributes ?? {} )+ ( node.children ?? [] ).map( dump ).join('') };
	const drawn = function( button, icon ) { const svg = findAll( button, function( node ) { return node.tagName === 'SVG' } )[0]; return svg !== undefined && dump( svg ) === dump( w.Nino.adminUi.icon( icon ) ) };
	// An icon button draws the icon, has no text, says the word of the action as title and the word with the entry as aria-label, and is the red one where it takes something away
	const iconOf = function( root, word, label, danger, icon ) {
		return buttons( root ).filter( function( node ) {
			return node.getAttribute('aria-label') === label && node.title === word && node.textContent === '' && String( node.className ).indexOf('nino-admin-btn-icon') !== -1 && String( node.className ).indexOf('nino-admin-btn-danger') !== -1 === danger && drawn( node, icon );
		} );
	};

	w.at('#gallery');
	const deleteWord = workbench['/_admin/common/label/delete'];
	const nameOfAlbum = function( key ) { return LIST.albums.find( function( one ) { return one.key === key } ).name };
	const rowOf = function( key ) { return findAll( w.list, function( node ) { return node.tagName === 'TR' && node.dataset.row === key } )[0] };

	check( 'F. a row of the albums has Open as a word and Delete as an icon button, the title is the word and the label names the album', LIST.albums.every( function( one ) {
		return iconOf( rowOf( one.key ), deleteWord, words['/_admin/gallery/label/delete-of'].replace( '%s', nameOfAlbum( one.key ) ), true, 'trash-2' ).length === 1;
	} ) && iconOf( w.list, deleteWord, workbench['/_admin/common/label/delete'], true, 'trash-2' ).length === 0
		&& buttons( w.list ).filter( function( node ) { return node.textContent === words['/_admin/gallery/label/open'] } ).length === 3 );

	check( 'F. the Delete buttons of the albums say three different labels', new Set( buttons( w.list ).filter( function( node ) { return node.title === deleteWord } ).map( function( node ) { return node.getAttribute('aria-label') } ) ).size === 3 );

	// The album the server answers holds two pictures for as long as the album is opened
	LIST.albums[0].images = [ { id : 'a1', caption : {}, alt : {}, thumbUrl : '/a1.jpg' }, { id : 'a2', caption : {}, alt : {}, thumbUrl : '/a2.jpg' } ];
	w.at('#gallery/gallery/summer');
	LIST.albums[0].images = [];

	const cards = findAll( w.view, function( node ) { return node.tagName === 'ARTICLE' } );

	check( 'F. a card of a picture has Edit and Delete as icon buttons, Delete last and red, and the labels name the picture of the card', cards.length === 2 && cards.every( function( card, index ) {
		const own = buttons( card );
		const picture = words['/_admin/gallery/label/picture'].replace( '%s', String( index + 1 ) );
		return own.length === 2 && iconOf( card, words['/_admin/gallery/label/edit'], words['/_admin/gallery/label/edit-of'].replace( '%s', picture ), false, 'pencil' ).length === 1 && iconOf( card, deleteWord, words['/_admin/gallery/label/delete-of'].replace( '%s', picture ), true, 'trash-2' ).length === 1 && own[1].title === deleteWord;
	} ) && new Set( buttons( w.view ).filter( function( node ) { return node.title === deleteWord } ).map( function( node ) { return node.getAttribute('aria-label') } ) ).size === 2 );
}

// --- H. @new: the dialog of a new album ---------------------------------------------------------------------------------------------

{
	// The dialog is the workbench's own formDialog(): what the panel asks of it is what the test keeps
	const opened = function( hash ) {

		const w = world();
		const dialogs = [];

		w.Nino.adminUi.formDialog = function( options ) { dialogs.push( options ); return true };
		w.at( hash );

		return { w : w, dialogs : dialogs };
	};

	const made = opened('#gallery/gallery/@new');

	check( 'H. the word @new opens the dialog of a new album once, over the albums', made.dialogs.length === 1 && hidden( made.w.list ) === false && hidden( made.w.view ) === true );
	check( 'H. the dialog asks for the key and the name of the album, as the button of the panel does', made.dialogs[0] !== undefined && made.dialogs[0].fields.map( function( field ) { return field.key } ).join() === 'key,name' && made.dialogs[0].title === words['/_admin/gallery/dialog/create'] && words['/_admin/gallery/dialog/create'] !== '' );
	check( 'H. the address is written over by the albums\' own, so that a reload leaves the dialog shut', made.w.state.hash === '#gallery' );

	// What the dialog sends is a new album, and the album that is made is opened
	made.dialogs[0].onSubmit( { key : 'autumn', name : 'Autumn' }, { fail : function() {}, close : function() {} } );

	check( 'H. what the dialog sends is the creation of the album', made.w.requests.length === 1 && made.w.requests[0].action === 'gallery/album-save' );

	check( 'H. the albums as such open no dialog', opened('#gallery').dialogs.length === 0 );
	check( 'H. a key that reads @new is an album and no dialog: it is written %40new', opened('#gallery/gallery/%40new').dialogs.length === 0 && opened('#gallery/gallery/new').dialogs.length === 0 );
	check( 'H. the word with a part behind it is no dialog', opened('#gallery/gallery/@new/summer').dialogs.length === 0 );
}

// --- G. the upload: the photo is made smaller in the browser, and what it makes is what is sent ----------------------------------

{
	// The files of an input as a person chose them, the answer of fitImage as the test gives it, and what fitImage was asked
	const run = function( chosen, fit, sizes ) {

		const w = world();
		const asks = [];

		w.Nino.adminUi.fitImage = function( file, want, done ) { asks.push( { file : file, want : want } ); fit( file, done, asks.length ) };

		if( sizes !== undefined )
			Object.assign( LIST.albums[0].settings, sizes );

		w.at('#gallery/gallery/summer');
		Object.assign( LIST.albums[0].settings, { thumbWidth : 500, thumbHeight : 500, largeWidth : 1600, largeHeight : 1600 } );

		const input = findAll( w.view, function( node ) { return node.tagName === 'INPUT' && node.type === 'file' } )[0];

		// As in a page: setting the value to nothing empties the files the input holds
		input.files = chosen;
		Object.defineProperty( input, 'value', { configurable : true, get : function() { return '' }, set : function() { input.files = [] } } );
		fire( input, 'change' );

		return { w : w, asks : asks, input : input };
	};

	const photo = function( name, size ) { return { name : name, size : size, type : 'image/jpeg' } };
	const made = function( name ) { return { name : name, size : 1000, type : 'image/jpeg' } };

	// (a) and (b): a photo above what the server takes reaches fitImage, and what fitImage hands back is what goes out
	{
		const big = photo( 'big.jpg', LIMIT_BYTES * 6 );
		const copy = made( 'big-copy.jpg' );
		const r = run( [ big ], function( file, done ) { done( copy, null ) } );

		check( 'G. a photo above the limit of the server is not refused by the field: fitImage is asked for it', r.asks.length === 1 && r.asks[0].file === big && r.w.requests.length === 1 );
		check( 'G. what is sent is the file fitImage handed back, not the one chosen', r.w.requests[0].action === 'gallery/upload' && r.w.requests[0].file === copy && r.w.requests[0].file !== big );
	}

	// (c): a refusal that brings its own sentence shows exactly that, after the name of the file and without a status
	{
		const sentence = 'The sentence of the refusal.';
		const r = run( [ photo( 'odd.jpg', 1000 ) ], function( file, done ) { done( null, { code : 'image_heic', params : [], error : sentence } ) } );
		const errors = findAll( r.w.view, function( node ) { return typeof node.textContent === 'string' && node.textContent.indexOf( sentence ) !== -1 && node.children.length === 0 } );

		check( 'G. a refusal with its own sentence says that sentence at the field, with the name of the file and nothing else in front, and sends nothing', r.w.requests.length === 0 && errors.length > 0 && errors.every( function( node ) { return node.textContent === 'odd.jpg: '+ sentence } ) );
	}

	// (d): the size asked for is the bigger of the large picture and the thumbnail, side by side, of the album as it is
	{
		const r = run( [ photo( 'one.jpg', 1000 ) ], function( file, done ) { done( file, null ) }, { thumbWidth : 1400, thumbHeight : 200, largeWidth : 1200, largeHeight : 900 } );

		check( 'G. the size asked of fitImage is the bigger width and the bigger height of the thumbnail and the large picture of the album', r.asks.length === 1 && r.asks[0].want !== null && r.asks[0].want !== undefined && r.asks[0].want.width === 1400 && r.asks[0].want.height === 900 && Object.keys( r.asks[0].want ).length === 2 );
	}

	// The note of the field says that large photos are scaled down, in the words the workbench ships
	{
		const r = run( [], function() {} );
		const hint = workbench['/_admin/common/hint/upload-scaled'] ?? '';
		const rest = ( words['/_admin/gallery/note/upload'] ?? '' ).replace( '%s', '0' ).replace( '%s', String( LIST.maxImages ) );
		const whole = hint+ ' '+ rest;

		check( 'G. the note of the field is the sentence that large photos are scaled down, then the types and the count of the album, and nothing else', hint !== '' && rest !== '' && rest.indexOf('%s') === -1 && findAll( r.w.view, function( node ) { return node.children.length === 0 && node.textContent === whole } ).length === 1 );
	}

	// A refusal stops the rest: the files behind it are neither made nor sent
	{
		const r = run( [ photo( 'bad.jpg', 1000 ), photo( 'next.jpg', 1000 ) ], function( file, done ) { done( null, { code : 'image_heic', params : [], error : 'No.' } ) } );

		check( 'G. after a refusal the files that follow are not given to fitImage and not sent', r.asks.length === 1 && r.asks[0].file.name === 'bad.jpg' && r.w.requests.length === 0 );
	}

	// The size is read from the album for every file: the answer to an upload can bring other sizes
	{
		const r = run( [ photo( 'a.jpg', 1000 ), photo( 'b.jpg', 1000 ) ], function( file, done ) { done( file, null ) } );
		const body = JSON.parse( JSON.stringify( LIST ) );

		Object.assign( body.albums[0].settings, { thumbWidth : 300, thumbHeight : 300, largeWidth : 2000, largeHeight : 1900 } );
		answer( r.w, body );

		check( 'G. the first file is asked for with the sizes the album had, the second with those the answer to the first brought', r.asks.length === 2 && r.asks[0].want.width === 1600 && r.asks[0].want.height === 1600 && r.asks[1].want.width === 2000 && r.asks[1].want.height === 1900 );
	}

	// Several files: one after the other, the one that is sent is the one that was made, in the order they were chosen
	{
		const first = photo( 'a.jpg', 1000 ), second = photo( 'b.jpg', LIMIT_BYTES * 3 );
		const copies = [ made( 'a2.jpg' ), made( 'b2.jpg' ) ];
		const r = run( [ first, second ], function( file, done, n ) { done( copies[n - 1], null ) } );

		check( 'G. the second file waits for the answer to the first: one request in flight, fitImage asked once so far', r.asks.length === 1 && r.w.requests.length === 1 && r.w.requests[0].file === copies[0] );

		answer( r.w, { albums : JSON.parse( JSON.stringify( LIST.albums ) ) } );

		check( 'G. then the second is made and sent, a large one among the files included', r.asks.length === 2 && r.asks[1].file === second && r.w.requests.length === 1 && r.w.requests[0].file === copies[1] );
	}
}

done();

/**
 *	Nino features
 *	theme-catalogue-js-smoke.js		What the script of the panel Theme catalogue does over the kernel's stand-in of a page and the real Nino.adminUi, with the script of
 *																the panel Theme beside it - the dialog of an activation is its own:
 *
 *																A. the cards: one for each theme, the name and the key, the origin ("Catalogue" for an installed one), the version and the licence; a picture
 *																   on the card of a theme that has one - asked for one after the other, a card without one and a card whose picture has not come
 *																   is the name on a neutral surface; the working theme says so and has no button
 *																B. an activation: the dialog is the one of Theme's hard change, got from Nino.admin.theme.hard; what it asks, what is sent, what is said
 *																   afterwards - the state, what rests, what the pages name that the theme lacks - and the list drawn anew
 *																C. what goes wrong: a theme that vanished, a working theme that moved, and the list drawn anew with the sentence of the server
 *																D. a website that is no theme website: the list over the hint with the link to the conversion, and Activate leads there and sends nothing
 *																E. a picture that is no WebP data address is not put into a card
 *																F. every key the script asked for is a fill of both languages and the languages have the same keys under the panel
 *																G. a theme file: chosen above the list, sent to the check with its date, shown in a dialog, and the two questions of its key - Replace or Keep both for a key
 *																   of the own themes, the free key for a delivered or an installed one; Cancel lets go of the held file; what goes wrong is said
 *																N. the working theme of the own themes has Download and no other button
 *																H. Delete: a destructive question with the weight of one, what it sends, the list drawn anew; a theme that is gone or the working theme says why
 *																I. Download: a post into a hidden frame with the token, and a refusal that the frame shows is said in the words of its code
 *
 *																The helpers - check(), done(), findAll(), fire(), element() and load() - are those of tests/harness.js of the checkout, three
 *																levels up or the one NINO_ROOT names. theme-catalogue-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/ThemeCatalogue/tests/theme-catalogue-js-smoke.js
 *	       NINO_ROOT=../nino node features/ThemeCatalogue/tests/theme-catalogue-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const themeDir = path.join( featureDir, '../Theme' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const relativeTheme = path.relative( root, path.join( themeDir, 'assets/admin.js' ) );
const words = {
	en : Object.assign( fills( path.relative( root, path.join( themeDir, 'text/en_US.php' ) ) ), fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ) ),
	de : Object.assign( fills( path.relative( root, path.join( themeDir, 'text/de_DE.php' ) ) ), fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ) ),
};
const own = { en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ), de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ) };
const workbench = Object.assign( fills('_admin/text/en_US.php'), fills('_admin/Nino/Modules/Backups/text/en_US.php') );
const copy = function( value ) { return JSON.parse( JSON.stringify( value ) ) };

// The keys the script asked for while the suites ran
const asked = new Set();

const PICTURE = 'data:image/webp;base64,UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==';

const theme = function( kind, key, extra ) {
	return Object.assign( { kind : kind, key : key, name : 'Name of '+ key, version : '1.0.0', license : '', picture : false, working : false }, extra ?? {} );
};

const LIST = function( extra ) {
	return Object.assign( {
		website : true, stamp : 'stamp-1', keep : 10, limit : 16 * 1024 * 1024, mode : { on : false, may : true },
		stock : [
			theme( 'shipped', 'nino', { name : 'Nino', working : true } ),
			theme( 'installed', 'from-catalogue', { license : 'CC-BY-4.0', version : '3.1.0' } ),
			theme( 'own', 'mine', { picture : true, license : 'MIT' } ),
			theme( 'own', 'bare', { name : '' } ),
		],
	}, extra ?? {} );
};

/** The scripts in the workbench of a page of its own: the real blocks and shell over one document - the requests held until a test answers them */
function world( shellMode ) {

	const h = adminPage( { 'theme-catalogue' : [], theme : [] } );
	const mount = element('div');
	const requests = [];
	const toasts = [];
	const told = [];
	const wrap = h.doc.getElementById( 'admin-page-wrap' );

	mount.id = 'theme-catalogue-list';
	h.page.appendChild( mount );

	const panes = {};
	const known = h.doc.getElementById;

	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };

	h.Nino.content.getText = function( key ) {
		asked.add( key );
		return words.en[key] ?? workbench[key] ?? '';
	};
	const posts = [];

	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), file : data.file, callback : callback } ) } };

	// A form that posts into a frame: what it would have sent is kept
	const created = h.doc.createElement;

	h.doc.createElement = function( tag ) {

		const made = created.call( h.doc, tag );

		if( tag === 'form' )
			made.submit = function() {

				const fields = {};

				made.children.forEach( function( input ) { fields[input.name] = input.value } );
				posts.push( { action : made.action, target : made.target, method : made.method, fields : fields } );
			};

		return made;
	};
	h.Nino.dir = '/site';
	h.ui.say = function( text ) { toasts.push( text ) };
	Object.defineProperty( h.dirty, 'entries', { get : function() { return h.dirty._entries }, configurable : true } );

	if( wrap.dataset === undefined )
		wrap.dataset = {};

	wrap.dataset.mode = shellMode ?? 'production';

	const maintenance = h.admin.mode.maintenance;

	h.admin.mode.maintenance = function( on ) { told.push( on ); maintenance( on ) };

	h.router.start();

	// Theme's script first: the dialog of an activation is its own, and what it exports is what the script of the catalogue reads when it is asked
	load( relativeTheme, h.context );
	load( relative, h.context );

	const w = {
		h : h, mount : mount, requests : requests, toasts : toasts, told : told, posts : posts,
		answer : function( status, body ) {
			const request = requests.shift();
			request.callback( { status : status, responseJSON : body } );
			return request;
		},
		// The screen is asked for and drawn; the pictures follow one after the other
		open : function( list ) {
			h.show( 'theme-catalogue' );
			h.router.set( 'theme-catalogue', [] );
			h.admin['theme-catalogue'].showCurrent();
			w.answer( 200, copy( list ?? LIST() ) );
		},
		dialog : function() { return h.dialogs.filter( function( one ) { return one.open } ).pop() ?? null },
		press : function( label ) {
			const button = buttons( w.dialog() ).find( function( one ) { return one.textContent.trim() === label || one.getAttribute('aria-label') === label } );
			fire( button, 'click' );
			return button !== undefined;
		},
	};

	return w;
}

const buttons = function( root ) { return findAll( root, function( node ) { return node.tagName === 'BUTTON' } ) };
const text = function( root ) { return findAll( root, function( node ) { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
const named = function( root, label ) { return buttons( root ).filter( function( button ) { return button.textContent.trim() === label || button.getAttribute('aria-label') === label } ) };
const ticks = function( root ) { return findAll( root, function( node ) { return node.tagName === 'INPUT' && node.type === 'checkbox' } ) };
const images = function( root ) { return findAll( root, function( node ) { return node.tagName === 'IMG' } ) };
const T = function( key ) { return words.en['/_admin/theme-catalogue/'+ key] };
const TT = function( key ) { return words.en['/_admin/theme/'+ key] };

// The card of a theme: the list item whose card is written with the key of the theme (data-key is the kind and the key)
const card = function( w, key ) {
	return findAll( w.mount, function( node ) { return node.tagName === 'LI' } ).find( function( node ) { return findAll( node, function( inner ) { return inner.tagName === 'ARTICLE' && /^[a-z]+:/.test( inner.dataset.key ?? '' ) && inner.dataset.key.split(':')[1] === key } ).length === 1 } );
};
const titleOf = function( node ) { return findAll( node, function( inner ) { return inner.tagName === 'H3' } )[0].textContent };
const metaOf = function( node ) { return findAll( node, function( inner ) { return /theme-catalogue-meta/.test( inner.className ?? '' ) } )[0].textContent };
const badgesOf = function( node ) { return findAll( node, function( inner ) { return /nino-admin-badge/.test( inner.className ?? '' ) } ).map( function( one ) { return one.textContent } ) };
const neutrals = function( root ) { return findAll( root, function( node ) { return /theme-catalogue-neutral/.test( node.className ?? '' ) } ) };

// --- A. the cards -----------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	const nino = card( w, 'nino' );
	const catalogue = card( w, 'from-catalogue' );
	const mine = card( w, 'mine' );
	const bare = card( w, 'bare' );

	check( 'a card for each theme, in the order of the answer', nino !== undefined && catalogue !== undefined && mine !== undefined && bare !== undefined );
	check( 'a card has the name of the theme and its key next to it, as its title; a theme with no name has its key', titleOf( catalogue ) === 'Name of from-catalogue \u00b7 from-catalogue' );
	check( 'the origin is said: the delivered theme, an installed one as Catalogue, one of the project as Own', text( nino ).indexOf( T('origin/shipped') ) !== -1 && text( catalogue ).indexOf( T('origin/installed') ) !== -1 && text( mine ).indexOf( T('origin/own') ) !== -1 && T('origin/installed') === 'Catalogue' );
	check( 'the version and the licence are the text of the card, not badges; the licence only where there is one', metaOf( catalogue ) === w.h.ui.format( T('version'), '3.1.0' )+ ' \u00b7 '+ w.h.ui.format( T('license'), 'CC-BY-4.0' ) && metaOf( nino ) === w.h.ui.format( T('version'), '1.0.0' ) && badgesOf( catalogue ).every( function( one ) { return one.indexOf( 'Version' ) === -1 && one.indexOf( 'CC-BY' ) === -1 } ) );
	check( 'a theme with no name is its key', titleOf( bare ) === 'bare' );
	check( 'the badges are the working mark and the origin and no more, so that they are read whole beside the name', JSON.stringify( badgesOf( nino ) ) === JSON.stringify( [ T('working'), T('origin/shipped') ] ) && JSON.stringify( badgesOf( mine ) ) === JSON.stringify( [ T('origin/own') ] ) );
	check( 'the working theme says so and has no button; an installed theme has one, Activate; a theme of the own themes has three at most - Activate, Download and Delete', text( nino ).indexOf( T('working') ) !== -1 && buttons( nino ).length === 0 && buttons( catalogue ).length === 1 && named( catalogue, T('activate') ).length === 1
		&& buttons( mine ).length === 3 && buttons( bare ).length === 3 && named( mine, T('download') ).length === 1 && named( mine, 'Delete' ).length === 1 && named( catalogue, T('download') ).length === 0 && named( catalogue, 'Delete' ).length === 0 );
	check( 'no card is the working one but that', [ catalogue, mine, bare ].every( function( one ) { return text( one ).indexOf( T('working') ) === -1 } ) );

	// The pictures: only one card has one; it is asked for, and until it has come the card is the name on a neutral surface
	check( 'only the theme that says it has a picture is asked for it, with its kind and its key', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/picture' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { kind : 'own', key : 'mine' } ) );
	check( 'until it has come every card is a neutral surface with the name and no picture', neutrals( w.mount ).length === 4 && images( w.mount ).length === 0 && neutrals( mine )[0].textContent.indexOf( 'Name of mine' ) !== -1 );

	w.answer( 200, { picture : PICTURE } );

	check( 'the picture that came is on its card, in place of the surface, and no other card has one', images( mine ).length === 1 && images( mine )[0].src === PICTURE && neutrals( mine ).length === 0 && images( w.mount ).length === 1 && neutrals( w.mount ).length === 3 );
	check( 'the surface of a card with no picture carries the name, or the key where there is none', neutrals( bare )[0].textContent.indexOf( 'bare' ) !== -1 && neutrals( catalogue )[0].textContent.indexOf( 'Name of from-catalogue' ) !== -1 );
	check( 'nothing else is asked for, and nothing is sent that changes the website', w.requests.length === 0 );

	// The pictures one after the other: a second request goes out when the first has come
	const two = world();

	two.open( LIST( { stock : [ theme( 'own', 'one', { picture : true } ), theme( 'own', 'two', { picture : true } ), theme( 'own', 'three', { picture : true } ) ] } ) );
	check( 'the pictures are asked for one after the other: one request is out at a time', two.requests.length === 1 && two.requests[0].payload.key === 'one' );
	two.answer( 200, { picture : PICTURE } );
	check( '...the next goes out when the one before is answered', two.requests.length === 1 && two.requests[0].payload.key === 'two' );
	two.answer( 200, { picture : null } );
	two.answer( 500, { code : 'x' } );
	check( '...a picture that is none or a failure leaves the surface and the rest is asked for', two.requests.length === 0 && images( two.mount ).length === 1 && neutrals( two.mount ).length === 2 );

	// The list redrawn by a call of the panel keeps what came, and the screen shown a second time asks for the pictures once more
	const redrawn = world();

	redrawn.open( LIST() );
	redrawn.answer( 200, { picture : PICTURE } );
	redrawn.h.admin['theme-catalogue'].reload();
	redrawn.answer( 200, copy( LIST() ) );
	check( 'a list that is redrawn by what the panel does itself keeps the picture and asks for none', redrawn.requests.length === 0 && images( redrawn.mount ).length === 1 );
	redrawn.h.admin['theme-catalogue'].showCurrent();
	redrawn.answer( 200, copy( LIST() ) );
	check( 'shown a second time it asks for the pictures once more: a theme of the project may have another one', redrawn.requests.length === 1 && redrawn.requests[0].action === 'theme-catalogue/picture' );

	const empty = world();

	empty.open( LIST( { stock : [] } ) );
	check( 'a list with no theme says so', text( empty.mount ).indexOf( T('empty') ) !== -1 && empty.requests.length === 0 );
}

// --- E. what is put into a card ---------------------------------------------------------------------------------------------

{
	const w = world();

	w.open( LIST( { stock : [ theme( 'own', 'x', { picture : true } ), theme( 'own', 'y', { picture : true } ), theme( 'own', 'z', { picture : true } ) ] } ) );
	w.answer( 200, { picture : 'javascript:alert(1)' } );
	w.answer( 200, { picture : 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=' } );
	w.answer( 200, { picture : 'data:image/webp;base64,AAAA" onerror="x' } );
	check( 'an answer that is no data address of a WebP is not put into a card: the surface stays', images( w.mount ).length === 0 && neutrals( w.mount ).length === 3 );

	const named_ = world();

	named_.open( LIST( { stock : [ theme( 'own', 'k', { name : '<img src=x onerror=alert(1)>' } ) ] } ) );
	check( 'a name the project gave is set as text: no element comes of it', images( named_.mount ).length === 0 && text( named_.mount ).indexOf( '<img src=x onerror=alert(1)>' ) !== -1 );
}

// --- B. an activation ----------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'own', 'mine' ) ] } ) );

	check( 'the dialog is the one of Theme: the script of the catalogue reads Nino.admin.theme.hard, which Theme exports', typeof w.h.admin.theme.hard === 'object' && typeof w.h.admin.theme.hard.dialog === 'function' && typeof w.h.admin.theme.hard.activated === 'function' );

	const used = [];
	const hard = w.h.admin.theme.hard;
	const dialog = hard.dialog;

	hard.dialog = function( options ) { used.push( options ); return dialog( options ) };
	fire( named( card( w, 'mine' ), T('activate') )[0], 'click' );

	const open = w.dialog();
	const boxes = ticks( open );

	check( 'Activate asks through the dialog that was exported, with the title and the words of Theme', used.length === 1 && used[0].title === TT('activate/title') && open !== null && text( open ).indexOf( TT('activate/title') ) !== -1 );
	check( '...the message names the theme and how many states stay', text( open ).indexOf( w.h.ui.format( TT('activate/message'), 'Name of mine', 10 ) ) !== -1 );
	check( '...one tick, the maintenance mode, ticked: the ticks of the colours is not there, as the catalogue changes no colours', boxes.length === 1 && boxes[0].checked === true && text( open ).indexOf( TT('restore/design') ) === -1 && text( open ).indexOf( TT('maintenance/label') ) !== -1 );
	check( 'Cancel sends nothing', w.press( 'Cancel' ) === true && w.requests.length === 0 && w.dialog() === null );

	fire( named( card( w, 'mine' ), T('activate') )[0], 'click' );
	w.press( TT('activate/title') );
	check( 'the question answered as it stands sends the kind, the key, the stamp and the maintenance tick', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/activate'
		&& JSON.stringify( w.requests[0].payload ) === JSON.stringify( { kind : 'own', key : 'mine', stamp : 'stamp-1', maintenance : true } ) );

	const done_ = {
		activated : { key : 'mine', name : 'Name of mine', version : '1.0.0' }, state : '20231114221500-3', maintenance : true, built : true, rejected : [ { block : 'hero-odd', why : 'a file the kernel does not know' } ], resting : [ { part : 'header', contract : 'basis@^2.0', why : 'version', have : '1.0.0' } ],
		unmet : { blocks : [ { block : 'hero-band', variant : '', pages : 1, frames : 1 }, { block : 'hero-probe', variant : 'plain', pages : 2, frames : 0 } ], looks : [ { component : 'section-wrap', look : 'fancy', pages : 2, frames : 1 } ] },
		more : { resting : 0, rejected : 1, blocks : 0, looks : 0 }, mode : { on : true, may : true },
	};
	const after = LIST( { stamp : 'stamp-2', mode : { on : true, may : true }, stock : [ theme( 'shipped', 'nino' ), theme( 'own', 'mine', { working : true } ) ] } );

	w.answer( 200, copy( done_ ) );
	check( 'the workbench is told the mode of the answer', w.told[w.told.length - 1] === true );
	w.answer( 200, copy( after ) );

	const taken = card( w, 'mine' );

	check( 'the list is redrawn: the theme of the card is the working one, with Download only, and the delivered theme has the button', text( taken ).indexOf( T('working') ) !== -1 && buttons( taken ).length === 1 && named( taken, T('download') ).length === 1 && named( card( w, 'nino' ), T('activate') ).length === 1 );
	check( 'what was done is said over the list: the state, what rests, and what the pages name that the theme lacks - blocks and looks with how many pages and frames', text( w.mount ).indexOf( 'hero-band' ) !== -1 && text( w.mount ).indexOf( 'hero-probe' ) !== -1 && text( w.mount ).indexOf( 'section-wrap' ) !== -1 && text( w.mount ).indexOf( 'fancy' ) !== -1 && text( w.mount ).indexOf( 'header (basis@^2.0)' ) !== -1 && text( w.mount ).indexOf( 'hero-odd (a file the kernel does not know)' ) !== -1 );
	check( '...and the sentence of the state, with the theme it holds', text( w.mount ).indexOf( TT('activated/state').split( '%s' )[0] ) !== -1 );
	check( '...and the toast says the theme is activated', w.toasts.length > 0 && w.toasts[w.toasts.length - 1].indexOf( 'Name of mine' ) !== -1 );

	// Without the tick of the maintenance mode, for an account that may not
	const cannot = world();

	cannot.open( LIST( { mode : { on : false, may : false }, stock : [ theme( 'own', 'mine' ) ] } ) );
	fire( named( card( cannot, 'mine' ), T('activate') )[0], 'click' );
	check( 'for an account that may not switch the mode the tick is not there, and nothing of it is sent', ticks( cannot.dialog() ).length === 0 );
	cannot.press( TT('activate/title') );
	check( '...maintenance false', cannot.requests[0].payload.maintenance === false );
}

// --- C. what goes wrong -------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'own', 'mine' ) ] } ) );
	fire( named( card( w, 'mine' ), T('activate') )[0], 'click' );
	w.press( TT('activate/title') );
	w.answer( 409, { error : 'the theme mine is gone', code : 'theme_source', params : [ 'mine' ], state : '', mode : { on : false, may : true } } );

	check( 'a theme that vanished is said with the words of the server, and the list is drawn anew to see it is gone', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/list' );
	w.answer( 200, copy( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) ) );
	check( '...the card of it is gone, and the sentence stays over the list', card( w, 'mine' ) === undefined && text( w.mount ).indexOf( w.h.ui.format( words.en['/_admin/error/theme_source'], 'mine' ) ) !== -1 );

	const moved = world();

	moved.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	fire( named( card( moved, 'mine' ), T('activate') )[0], 'click' );
	moved.press( TT('activate/title') );
	moved.answer( 409, { error : 'moved', code : 'theme_changed', params : [], state : '', mode : { on : false, may : true } } );
	check( 'a working theme that moved is drawn anew as well', moved.requests.length === 1 && moved.requests[0].action === 'theme-catalogue/list' );
}

// --- D. a website that is no theme website ---------------------------------------------------------------------------------------

{
	const w = world();

	w.open( LIST( { website : false, stock : [ theme( 'shipped', 'nino' ), theme( 'own', 'mine' ) ] } ) );

	const link = findAll( w.mount, function( node ) { return node.tagName === 'A' } );

	check( 'the list shows, and over it the sentence that the website is no theme website, with the link to the conversion in the Theme panel', card( w, 'nino' ) !== undefined && card( w, 'mine' ) !== undefined && text( w.mount ).indexOf( T('no-theme') ) !== -1 && link.length === 1
		&& link[0].textContent.indexOf( T('no-theme/link') ) !== -1 && /#theme/.test( link[0].href ?? link[0].getAttribute('href') ?? '' ) );
	check( 'no card has the mark of a working theme', text( w.mount ).indexOf( T('working') ) === -1 );
	fire( named( card( w, 'mine' ), T('activate') )[0], 'click' );
	check( 'Activate asks no question and sends nothing: it leads the eye to the link and says so', w.dialog() === null && w.requests.length === 0 && w.toasts.indexOf( T('no-theme') ) !== -1 );
}

// --- G. a theme file ---------------------------------------------------------------------------------------------------------

const CHECKED = function( extra ) {
	return { id : 'a'.repeat( 32 ), seconds : 900, theme : Object.assign( {
		key : 'probe', name : 'Probe', description : 'A theme to try.', version : '2.0.0', license : 'MIT', picture : PICTURE, files : 9, parts : 3, styles : 2, blocks : 1, groups : [ 'nowhere' ],
		taken : null, other : false, as : '', modified : 1700000000,
	}, extra ?? {} ) };
};
const fileInput = function( w ) { return findAll( w.mount, function( node ) { return node.tagName === 'INPUT' && node.type === 'file' } )[0] };
const choose = function( w, name, size, modified, type ) {

	const input = fileInput( w );

	input.files = [ { name : name ?? 'probe-2.0.0.tar.gz', size : size ?? 1234, type : type ?? 'application/gzip', lastModified : modified ?? 1700000000000 } ];
	fire( input, 'change' );

	return input.files[0];
};
const U = function( key ) { return words.en['/_admin/theme-catalogue/upload/'+ key] };
const when = function( w, time ) { return w.h.ui.dateText( new Date( time * 1000 ) ) };

{
	const w = world();

	w.open( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'own', 'mine' ) ] } ) );

	const input = fileInput( w );

	check( 'above the list a theme file is chosen: a file input that takes a .tar.gz, the limit of the server said in megabytes where it stays in view, the button the words of the upload', input !== undefined && input.accept === '.tar.gz,.tgz,application/gzip'
		&& text( w.mount ).indexOf( w.h.ui.format( U('note'), 16 ) ) !== -1 && named( w.mount, U('button') ).length === 1 );

	const file = choose( w );

	check( 'a chosen file goes to the check with the time the browser says the file was changed, in seconds, and the file itself; nothing is kept', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/upload-check' && w.requests[0].payload.modified === 1700000000 && w.requests[0].file === file );
	w.answer( 200, CHECKED() );

	const open = w.dialog();

	check( 'the answer is shown in a dialog before anything is kept: the title, the name with the key, the version and licence, the description, what the file holds, the picture', open !== null && text( open ).indexOf( U('title') ) !== -1 && text( open ).indexOf( 'Probe \u00b7 probe' ) !== -1
		&& text( open ).indexOf( w.h.ui.format( T('version'), '2.0.0' )+ ' \u00b7 '+ w.h.ui.format( T('license'), 'MIT' ) ) !== -1 && text( open ).indexOf( 'A theme to try.' ) !== -1 && text( open ).indexOf( w.h.ui.format( U('counts'), 9, 3, 2, 1 ) ) !== -1 && images( open ).length === 1 && images( open )[0].src === PICTURE );
	check( '...the parts for groups the project has not are named', text( open ).indexOf( w.h.ui.format( U('groups'), 'nowhere' ) ) !== -1 );
	check( 'a free key asks no question of the key: Keep theme and Cancel, no Replace and no Keep both', named( open, U('keep') ).length === 1 && named( open, 'Cancel' ).length === 1 && named( open, U('replace') ).length === 0 && named( open, U('both') ).length === 0 && w.requests.length === 0 );

	w.press( U('keep') );
	check( 'Keep theme sends the held file by its name and no answer to a question of the key', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/upload' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : 'a'.repeat( 32 ), how : '' } ) && w.dialog() === null );
	w.answer( 200, { key : 'probe', asked : 'probe', version : '2.0.0', replaced : false } );
	check( 'the list is drawn anew, and the toast says the theme is kept', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/list' );
	w.answer( 200, copy( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'own', 'probe', { name : 'Probe' } ) ] } ) ) );
	check( '...with the new theme on a card', card( w, 'probe' ) !== undefined && w.toasts[w.toasts.length - 1] === w.h.ui.format( U('kept'), 'probe' ) );
}

{
	// Cancel lets go of the held file
	const w = world();

	w.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( w );
	w.answer( 200, CHECKED() );
	w.press( 'Cancel' );
	check( 'Cancel lets go of the held file by its name and keeps nothing', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/upload-drop' && w.requests[0].payload.id === 'a'.repeat( 32 ) && w.dialog() === null );

	// Escape is Cancel
	const esc = world();

	esc.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( esc );
	esc.answer( 200, CHECKED() );
	esc.dialog().close();
	check( 'Escape is Cancel: the held file is let go of', esc.requests.length === 1 && esc.requests[0].action === 'theme-catalogue/upload-drop' );
}

{
	// The first question of the key: a theme of the own themes has it
	const taken = CHECKED( { key : 'mine', taken : { version : '1.0.0', time : 1600000000 }, as : 'mine-2', modified : 1700000000 } );
	const ask = function() {

		const w = world();

		w.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
		choose( w );
		w.answer( 200, copy( taken ) );

		return w;
	};
	const w = ask();
	const open = w.dialog();

	check( 'a key of the own themes asks: the version and the date of both are said', text( open ).indexOf( w.h.ui.format( U('taken'), 'mine', '1.0.0', when( w, 1600000000 ), '2.0.0', when( w, 1700000000 ) ) ) !== -1 );
	check( '...the answers are Replace, Cancel and Keep both - Keep both is the main one, and says the key it keeps the file under, and Replace says what it removes', named( open, U('replace') ).length === 1 && named( open, U('both') ).length === 1 && named( open, 'Cancel' ).length === 1 && named( open, U('keep') ).length === 0
		&& text( open ).indexOf( w.h.ui.format( U('both-help'), 'mine-2' ) ) !== -1 && text( open ).indexOf( U('replace-help') ) !== -1 );

	w.press( U('replace') );
	check( 'Replace sends how = replace', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/upload' && w.requests[0].payload.how === 'replace' );
	w.answer( 200, { key : 'mine', asked : 'mine', version : '2.0.0', replaced : true } );
	w.answer( 200, copy( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) ) );
	check( '...and the toast says the theme is replaced', w.toasts[w.toasts.length - 1] === w.h.ui.format( U('replaced'), 'mine' ) );

	const both = ask();

	both.press( U('both') );
	check( 'Keep both sends how = both', both.requests.length === 1 && both.requests[0].payload.how === 'both' && both.requests[0].payload.id === 'a'.repeat( 32 ) );
	both.answer( 200, { key : 'mine-2', asked : 'mine', version : '2.0.0', replaced : false } );
	both.answer( 200, copy( LIST( { stock : [ theme( 'own', 'mine' ), theme( 'own', 'mine-2' ) ] } ) ) );
	check( '...and the toast says under which key it is kept', both.toasts[both.toasts.length - 1] === both.h.ui.format( U('kept-as'), 'mine', 'mine-2' ) );

	const none = world();

	none.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( none );
	none.answer( 200, CHECKED( { key : 'mine', taken : { version : '', time : 1600000000 }, as : 'mine-2', modified : 0, name : '' } ) );
	check( 'a version that is none and a file with no date are said as none, and a theme with no name is its key', text( none.dialog() ).indexOf( w.h.ui.format( U('taken'), 'mine', U('none'), when( w, 1600000000 ), '2.0.0', U('none') ) ) !== -1 );
}

{
	// The second question of the key: a delivered or an installed theme has it - said, and kept under the free key without asking
	const w = world();

	w.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( w );
	w.answer( 200, CHECKED( { key : 'nino', other : true, as : 'nino-2' } ) );

	const open = w.dialog();

	check( 'a key of a delivered or an installed theme is said, with the key the file is kept under, and asks nothing: Keep theme and Cancel', text( open ).indexOf( w.h.ui.format( U('other'), 'nino', 'nino-2' ) ) !== -1 && named( open, U('keep') ).length === 1 && named( open, U('replace') ).length === 0 && named( open, U('both') ).length === 0 );
	w.press( U('keep') );
	check( '...and sends no answer: the server keeps it under the free key', w.requests[0].payload.how === '' );
	w.answer( 200, { key : 'nino-2', asked : 'nino', version : '2.0.0', replaced : false } );
	w.answer( 200, copy( LIST() ) );
	check( '...the toast says under which key it is kept', w.toasts[w.toasts.length - 1] === w.h.ui.format( U('kept-as'), 'nino', 'nino-2' ) );
}

{
	// What goes wrong
	const w = world();

	w.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( w );
	w.answer( 400, { error : 'x', code : 'theme_archive_broken', params : [] } );
	check( 'a file the check refuses shows no dialog and says why in the words of the server; nothing else is sent', w.dialog() === null && w.requests.length === 0 && text( w.mount ).indexOf( words.en['/_admin/error/theme_archive_broken'] ) !== -1 && words.en['/_admin/error/theme_archive_broken'] !== undefined );

	const kept = world();

	kept.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( kept );
	kept.answer( 200, CHECKED() );
	kept.press( U('keep') );
	kept.answer( 409, { error : 'x', code : 'theme_unstaged', params : [] } );
	check( 'a file that is not held any more is said with the words of the server, and the list stays', kept.requests.length === 0 && text( kept.mount ).indexOf( words.en['/_admin/error/theme_unstaged'] ) !== -1 );

	const many = world();

	many.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( many );
	many.answer( 200, CHECKED() );
	many.press( U('keep') );
	many.answer( 409, { error : 'x', code : 'theme_many', params : [ '200' ] } );
	check( 'the most the own themes hold is said with the number', text( many.mount ).indexOf( many.h.ui.format( words.en['/_admin/error/theme_many'], '200' ) ) !== -1 );

	const odd = world();

	odd.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( odd );
	odd.answer( 500, null );
	check( 'an answer that is none is the sentence of the upload that failed', odd.dialog() === null && text( odd.mount ).indexOf( T('error/upload') ) !== -1 );

	const big = world();

	big.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( big, 'big.tar.gz', 16 * 1024 * 1024 + 1 );
	check( 'a file over the limit is turned away at the field and sent nowhere', big.requests.length === 0 && big.dialog() === null );

	const wrong = world();

	wrong.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( wrong, 'notes.txt', 100, 1700000000000, 'text/plain' );
	check( 'a file that is no .tar.gz is turned away at the field and sent nowhere', wrong.requests.length === 0 && wrong.dialog() === null );

	const name = world();

	name.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( name );
	name.answer( 200, CHECKED( { name : '<img src=x onerror=alert(1)>', description : '<b>bold</b>', groups : [ '<i>g</i>' ], picture : 'javascript:alert(1)' } ) );
	check( 'what a file says of itself is set as text: no element comes of it, and a picture that is no WebP data address is left out', images( name.dialog() ).length === 0 && text( name.dialog() ).indexOf( '<img src=x onerror=alert(1)>' ) !== -1 && text( name.dialog() ).indexOf( '<b>bold</b>' ) !== -1 );
}

{
	// The key was taken after the preview: the file is held on, so the question is asked once more, with what the preview says then
	const w = world();

	w.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( w, 'probe.tar.gz', 1234, 1700000000000 );
	w.answer( 200, CHECKED() );
	w.press( U('keep') );
	w.answer( 409, { error : 'x', code : 'theme_exists', params : [ 'probe' ], theme : CHECKED( { taken : { version : '1.0.0', time : 1600000000 }, as : 'probe-2', modified : 0 } ).theme } );

	const open = w.dialog();

	check( 'a key that was taken after the preview opens the question anew with the versions and dates of both, and says no refusal', open !== null && text( open ).indexOf( w.h.ui.format( U('taken'), 'probe', '1.0.0', when( w, 1600000000 ), '2.0.0', when( w, 1700000000 ) ) ) !== -1
		&& named( open, U('replace') ).length === 1 && named( open, U('both') ).length === 1 && text( w.mount ).indexOf( words.en['/_admin/error/theme_exists'] ) === -1 );
	w.press( U('both') );
	check( '...and the answer goes with the same name of the held file', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/upload' && w.requests[0].payload.id === 'a'.repeat( 32 ) && w.requests[0].payload.how === 'both' );

	// Another change holds the lock: the refusal is said and the question stays for the retry
	const busy = world();

	busy.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	choose( busy );
	busy.answer( 200, CHECKED() );
	busy.press( U('keep') );
	busy.answer( 409, { error : 'x', code : 'theme_busy', params : [] } );
	check( 'a keeping that finds another change running is said with the words of the server, and the dialog is open once more for the retry', text( busy.mount ).indexOf( words.en['/_admin/error/theme_busy'] ) !== -1 && busy.dialog() !== null && named( busy.dialog(), U('keep') ).length === 1 );
	busy.press( U('keep') );
	check( '...the retry sends the same name', busy.requests.length === 1 && busy.requests[0].action === 'theme-catalogue/upload' && busy.requests[0].payload.id === 'a'.repeat( 32 ) );
}

// --- N. the working theme of the own themes ----------------------------------------------------------------------------------

{
	const w = world();

	w.open( LIST( { stock : [ theme( 'shipped', 'nino' ), theme( 'own', 'mine', { working : true } ), theme( 'own', 'other' ) ] } ) );

	const mine = card( w, 'mine' );

	check( 'the working theme that is a theme of the own themes has Download, and no Activate and no Delete', buttons( mine ).length === 1 && named( mine, T('download') ).length === 1 );
	fire( named( mine, T('download') )[0], 'click' );
	check( '...it asks for the own folder of that key', w.posts.length === 1 && JSON.parse( w.posts[0].fields.data ).key === 'mine' );
	check( '...and a delivered theme that is not the working one has Activate only', buttons( card( w, 'nino' ) ).length === 1 );
}

// --- H. Delete ----------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'cat' ), theme( 'own', 'mine', { name : 'Mine' } ) ] } ) );

	const weights = [];
	const confirm = w.h.ui.confirm;

	w.h.ui.confirm = function( level, options ) { weights.push( level ); return confirm( level, options ) };
	fire( named( card( w, 'mine' ), 'Delete' )[0], 'click' );

	const open = w.dialog();

	check( 'Delete asks with the weight of a destructive question, and says what is deleted', weights.length === 1 && weights[0] === 'destructive' && open !== null && text( open ).indexOf( T('delete/title') ) !== -1 && text( open ).indexOf( w.h.ui.format( T('delete/message'), 'Mine' ) ) !== -1 );
	check( '...the answer that goes on is a danger button named Delete, and Cancel sends nothing', named( open, 'Delete' ).length === 1 && named( open, 'Cancel' ).length === 1 );
	w.press( 'Cancel' );
	check( 'Cancel sends nothing', w.requests.length === 0 && w.dialog() === null );

	fire( named( card( w, 'mine' ), 'Delete' )[0], 'click' );
	w.press( 'Delete' );

	// A destructive question may ask for a word before it goes on: it is typed where it is asked
	if( w.requests.length === 0 && w.dialog() !== null ) {

		const typed = findAll( w.dialog(), function( node ) { return node.tagName === 'INPUT' && node.type !== 'checkbox' } )[0];

		if( typed !== undefined ) {
			typed.value = ( /"([^"]+)"|\u201c([^\u201d]+)\u201d/.exec( text( w.dialog() ) ) ?? [] )[1] ?? 'Mine';
			fire( typed, 'input' );
		}

		w.press( 'Delete' );
	}

	check( 'Delete sends the key', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/delete' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { key : 'mine' } ) );
	w.answer( 200, { key : 'mine' } );
	check( 'the list is drawn anew', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/list' );
	w.answer( 200, copy( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'cat' ) ] } ) ) );
	check( '...without the card, and the toast says the theme is deleted', card( w, 'mine' ) === undefined && w.toasts[w.toasts.length - 1] === w.h.ui.format( T('delete/done'), 'Mine' ) );
}

{
	const gone = world();

	gone.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	fire( named( card( gone, 'mine' ), 'Delete' )[0], 'click' );
	gone.press( 'Delete' );

	const typed = gone.dialog() === null ? undefined : findAll( gone.dialog(), function( node ) { return node.tagName === 'INPUT' && node.type !== 'checkbox' } )[0];

	if( typed !== undefined ) {
		typed.value = 'Name of mine';
		fire( typed, 'input' );
		gone.press( 'Delete' );
	}

	gone.answer( 409, { error : 'x', code : 'theme_source', params : [ 'mine' ] } );
	check( 'a theme that is gone is said in the words of the server and the list is drawn anew to see it is gone', gone.requests.length === 1 && gone.requests[0].action === 'theme-catalogue/list' );
	gone.answer( 200, copy( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) ) );
	check( '...the sentence stays over the list', text( gone.mount ).indexOf( gone.h.ui.format( words.en['/_admin/error/theme_source'], 'mine' ) ) !== -1 );
}

// --- I. Download ----------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open( LIST( { stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'own', 'mine' ) ] } ) );

	const token = element('input');

	token.setAttribute( 'name', '_csrf' );
	token.value = 'token-of-the-page';
	w.h.page.appendChild( token );
	fire( named( card( w, 'mine' ), T('download') )[0], 'click' );

	check( 'Download posts the action and the key to the workbench, into a frame of its own, with the token of the page; no request goes through the api', w.posts.length === 1 && w.requests.length === 0 && w.posts[0].method === 'post' && w.posts[0].target === 'theme-catalogue-download'
		&& w.posts[0].fields.action === 'theme-catalogue/download' && JSON.stringify( JSON.parse( w.posts[0].fields.data ) ) === JSON.stringify( { key : 'mine' } ) && w.posts[0].fields._csrf === 'token-of-the-page' && /\/_admin\/$/.test( w.posts[0].action ) );
	check( '...the form is not left in the page', findAll( w.h.doc.body, function( node ) { return node.tagName === 'FORM' } ).length === 0 );

	const frame = findAll( w.h.doc.body, function( node ) { return node.tagName === 'IFRAME' } )[0];

	check( 'the frame is hidden and is no tab stop', frame !== undefined && frame.hidden === true && frame.id === 'theme-catalogue-download' );

	// What the frame loads when the server refuses
	frame.contentWindow = { location : { href : 'about:blank' } };
	frame.contentDocument = { body : { textContent : '' } };
	fire( frame, 'load' );
	check( 'the empty page a frame starts with is no answer', text( w.mount ).indexOf( words.en['/_admin/error/theme_source'] ) === -1 );

	frame.contentWindow = { location : { href : 'http://localhost/_admin/' } };
	frame.contentDocument = { body : { textContent : JSON.stringify( { error : 'x', code : 'theme_source', params : [ 'mine' ] } ) } };
	fire( frame, 'load' );
	check( 'a refused download is said over the list in the words of its code, with the key', text( w.mount ).indexOf( w.h.ui.format( words.en['/_admin/error/theme_source'], 'mine' ) ) !== -1 );

	const odd = world();

	odd.open( LIST( { stock : [ theme( 'own', 'mine' ) ] } ) );
	fire( named( card( odd, 'mine' ), T('download') )[0], 'click' );

	const frame2 = findAll( odd.h.doc.body, function( node ) { return node.tagName === 'IFRAME' } )[0];

	frame2.contentWindow = { location : { href : 'http://localhost/_admin/' } };
	frame2.contentDocument = { body : { textContent : JSON.stringify( { error : 'x', code : 'no_such_code_here' } ) } };
	fire( frame2, 'load' );
	check( 'a code the words do not know is the sentence of a download that failed, never the raw text', text( odd.mount ).indexOf( T('error/download') ) !== -1 && text( odd.mount ).indexOf( 'no_such_code_here' ) === -1 );

	const said = text( odd.mount );

	frame2.contentDocument = { body : { textContent : JSON.stringify( { error : 'x', code : 'theme_source', params : [ 'other' ] } ) } };
	fire( frame2, 'load' );
	check( 'a frame that loads when nothing was asked for says nothing', text( odd.mount ) === said );
}

// --- F. the words ----------------------------------------------------------------------------------------------------------------

{
	const mine = function( language ) { return Object.keys( own[language] ).filter( function( key ) { return key.indexOf('/_admin/theme-catalogue/') === 0 || /^\/_admin\/error\/theme-catalogue_/.test( key ) } ).sort() };

	check( 'both languages have the same keys under the panel and for its errors', JSON.stringify( mine('en') ) === JSON.stringify( mine('de') ) && mine('en').length > 10 );
	check( 'every key the script asked for while the screens above were drawn has its words in both languages', Array.from( asked ).filter( function( key ) { return key.indexOf('/_admin/theme-catalogue/') === 0 || key.indexOf('/_admin/theme/') === 0 } ).every( function( key ) { return typeof words.en[key] === 'string' && words.en[key] !== '' && typeof words.de[key] === 'string' && words.de[key] !== '' } ) );
	check( 'the words of the cards and of the hint are asked for', [ 'working', 'activate', 'origin/installed', 'version', 'no-theme', 'no-theme/link', 'empty' ].every( function( key ) { return asked.has( '/_admin/theme-catalogue/'+ key ) } ) );
	check( 'the title of a dialog is a statement without punctuation, as the guide has it', [ 'upload/title', 'delete/title' ].every( function( key ) { return [ 'en', 'de' ].every( function( language ) { return /[?!.:]$/.test( own[language]['/_admin/theme-catalogue/'+ key] ) === false } ) } ) );
	check( 'no fill is empty in either language', mine('en').every( function( key ) { return own.en[key] !== '' && own.de[key] !== '' } ) );
	check( 'an installed theme is shown as Catalogue and as Katalog', own.en['/_admin/theme-catalogue/origin/installed'] === 'Catalogue' && own.de['/_admin/theme-catalogue/origin/installed'] === 'Katalog' && own.de['/_admin/theme-catalogue/origin/shipped'] === 'Ausgeliefert' && own.de['/_admin/theme-catalogue/origin/own'] === 'Eigener Bestand' );
}

done();

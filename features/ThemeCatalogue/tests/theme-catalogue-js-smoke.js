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
 *																J. the catalogue on the net: the button "From the catalogue" only for an account the list says may place packages, the dialog of the offers - picture or surface,
 *																   state, what a theme comes with and what stands in its way, Install or Update only where the theme can be had -, the question of an install with the weight of
 *																   a change and the features in it, what is sent and said, a catalogue that cannot be read said as a sentence with no dialog, and Delete on an installed theme
 *																   with the weight of a destructive question, never on the working one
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
const workbench = Object.assign( fills('_admin/text/en_US.php'), fills('_admin/Nino/Modules/Backups/text/en_US.php'), fills('_admin/Nino/Modules/Features/text/en_US.php') );
const copy = function( value ) { return JSON.parse( JSON.stringify( value ) ) };

// The keys the script asked for while the suites ran
const asked = new Set();

const PICTURE = 'data:image/webp;base64,UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==';

const theme = function( kind, key, extra ) {
	return Object.assign( { kind : kind, key : key, name : 'Name of '+ key, version : '1.0.0', license : '', picture : false, working : false }, extra ?? {} );
};

const LIST = function( extra ) {
	return Object.assign( {
		website : true, stamp : 'stamp-1', keep : 10, limit : 16 * 1024 * 1024, mode : { on : false, may : true }, catalogue : false,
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
// The svg of a button against the one Nino.adminUi.icon() draws for the name
const dump = function( node ) { return node.tagName+ JSON.stringify( node.attributes ?? {} )+ ( node.children ?? [] ).map( dump ).join('') };
const drawn = function( ui, button, icon ) { const svg = findAll( button, function( node ) { return node.tagName === 'SVG' } )[0]; return svg !== undefined && dump( svg ) === dump( ui.icon( icon ) ) };
// The Delete buttons of a root: the title of each is the word, the aria-label also names the theme of its card
const drops = function( root ) { return buttons( root ).filter( function( button ) { return button.title === DELETE } ) };
// Delete is the last button of a card, since the cards of the kernel keep the order they are given
const lastIsDelete = function( one ) { return buttons( one )[buttons( one ).length - 1] === drops( one )[0] };
const deleteOf = function( name ) { return words.en['/_admin/theme-catalogue/delete-of'].replace( '%s', name ) };
const text = function( root ) { return findAll( root, function( node ) { return true } ).map( function( node ) { return node.textContent } ).join('\n') };
const named = function( root, label ) { return buttons( root ).filter( function( button ) { return button.textContent.trim() === label || button.getAttribute('aria-label') === label } ) };
const ticks = function( root ) { return findAll( root, function( node ) { return node.tagName === 'INPUT' && node.type === 'checkbox' } ) };
const images = function( root ) { return findAll( root, function( node ) { return node.tagName === 'IMG' } ) };
const T = function( key ) { return words.en['/_admin/theme-catalogue/'+ key] };
const TT = function( key ) { return words.en['/_admin/theme/'+ key] };
// The words of the workbench the buttons and the answers of the panel say
const DELETE = workbench['/_admin/common/label/delete'];
const CANCEL = workbench['/_admin/common/label/cancel'];
const CLOSE = workbench['/_admin/common/label/close'];

check( 'the workbench has the words Delete, Cancel and Close, none of them empty and no two the same', [ DELETE, CANCEL, CLOSE ].every( function( word ) { return typeof word === 'string' && word !== '' } ) && new Set( [ DELETE, CANCEL, CLOSE ] ).size === 3 );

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
	check( 'the origin is said: the delivered theme, an installed one as Catalogue, one of the project as Own', text( nino ).indexOf( T('origin/shipped') ) !== -1 && text( catalogue ).indexOf( T('origin/installed') ) !== -1 && text( mine ).indexOf( T('origin/own') ) !== -1 && new Set( [ T('origin/shipped'), T('origin/installed'), T('origin/own') ] ).size === 3 );
	check( 'the version and the licence are the text of the card, not badges; the licence only where there is one', metaOf( catalogue ) === w.h.ui.format( T('version'), '3.1.0' )+ ' \u00b7 '+ w.h.ui.format( T('license'), 'CC-BY-4.0' ) && metaOf( nino ) === w.h.ui.format( T('version'), '1.0.0' ) && badgesOf( catalogue ).every( function( one ) { return one.indexOf( '3.1.0' ) === -1 && one.indexOf( 'CC-BY' ) === -1 } ) );
	check( 'a theme with no name is its key', titleOf( bare ) === 'bare' );
	check( 'the badges are the working mark and the origin and no more, so that they are read whole beside the name', JSON.stringify( badgesOf( nino ) ) === JSON.stringify( [ T('working'), T('origin/shipped') ] ) && JSON.stringify( badgesOf( mine ) ) === JSON.stringify( [ T('origin/own') ] ) );
	check( 'the working theme says so and has no button; an installed theme has one, Activate; a theme of the own themes has three at most - Activate, Download and Delete', text( nino ).indexOf( T('working') ) !== -1 && buttons( nino ).length === 0 && buttons( catalogue ).length === 1 && named( catalogue, T('activate') ).length === 1
		&& buttons( mine ).length === 3 && buttons( bare ).length === 3 && named( mine, T('download') ).length === 1 && drops( mine ).length === 1 && named( catalogue, T('download') ).length === 0 && drops( catalogue ).length === 0 );
	check( 'Delete of a card is an icon button - the trash icon, no text, the word as title and the word with the theme as aria-label, red, last - and Activate and Download stay words', [ mine, bare ].every( function( one ) {
		return lastIsDelete( one ) && drops( one ).length === 1 && drops( one ).every( function( button ) { return drawn( w.h.ui, button, 'trash-2' ) && button.textContent === '' && button.title === DELETE && button.getAttribute('aria-label') === deleteOf( one === mine ? 'Name of mine' : 'bare' ) && String( button.className ).indexOf('nino-admin-btn-icon') !== -1 && String( button.className ).indexOf('nino-admin-btn-danger') !== -1 } )
			&& named( one, T('activate') )[0].textContent === T('activate') && named( one, T('download') )[0].textContent === T('download');
	} ) );
	check( 'the Delete buttons of two cards say two different labels, each the name of its own theme', drops( mine ).length === 1 && drops( bare ).length === 1 && drops( mine )[0].getAttribute('aria-label') !== drops( bare )[0].getAttribute('aria-label') );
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
	check( 'Cancel sends nothing', w.press( CANCEL ) === true && w.requests.length === 0 && w.dialog() === null );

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
	check( 'a free key asks no question of the key: Keep theme and Cancel, no Replace and no Keep both', named( open, U('keep') ).length === 1 && named( open, CANCEL ).length === 1 && named( open, U('replace') ).length === 0 && named( open, U('both') ).length === 0 && w.requests.length === 0 );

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
	w.press( CANCEL );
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
	check( '...the answers are Replace, Cancel and Keep both - Keep both is the main one, and says the key it keeps the file under, and Replace says what it removes', named( open, U('replace') ).length === 1 && named( open, U('both') ).length === 1 && named( open, CANCEL ).length === 1 && named( open, U('keep') ).length === 0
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
	fire( drops( card( w, 'mine' ) )[0], 'click' );

	const open = w.dialog();

	check( 'Delete asks with the weight of a destructive question, and says what is deleted', weights.length === 1 && weights[0] === 'destructive' && open !== null && text( open ).indexOf( T('delete/title') ) !== -1 && text( open ).indexOf( w.h.ui.format( T('delete/message'), 'Mine' ) ) !== -1 );
	check( '...the answer that goes on is a danger button named Delete, and Cancel sends nothing', named( open, DELETE ).length === 1 && named( open, CANCEL ).length === 1 );
	w.press( CANCEL );
	check( 'Cancel sends nothing', w.requests.length === 0 && w.dialog() === null );

	fire( drops( card( w, 'mine' ) )[0], 'click' );
	w.press( DELETE );

	// A destructive question may ask for a word before it goes on: it is typed where it is asked
	if( w.requests.length === 0 && w.dialog() !== null ) {

		const typed = findAll( w.dialog(), function( node ) { return node.tagName === 'INPUT' && node.type !== 'checkbox' } )[0];

		if( typed !== undefined ) {
			typed.value = ( /"([^"]+)"|\u201c([^\u201d]+)\u201d/.exec( text( w.dialog() ) ) ?? [] )[1] ?? 'Mine';
			fire( typed, 'input' );
		}

		w.press( DELETE );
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
	fire( drops( card( gone, 'mine' ) )[0], 'click' );
	gone.press( DELETE );

	const typed = gone.dialog() === null ? undefined : findAll( gone.dialog(), function( node ) { return node.tagName === 'INPUT' && node.type !== 'checkbox' } )[0];

	if( typed !== undefined ) {
		typed.value = 'Name of mine';
		fire( typed, 'input' );
		gone.press( DELETE );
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

// --- J. the catalogue on the net ---------------------------------------------------------------------------------------------

const N = function( key ) { return words.en['/_admin/theme-catalogue/net/'+ key] };

const offer = function( key, extra ) {
	return Object.assign( { key : key, name : 'Offer '+ key, description : '', version : '1.0.0', state : 'available', local : '', features : [], names : [], fonts : [], blocked : [], nino : '^2.0', fits : true, picture : false }, extra ?? {} );
};

// The cards of the dialog: the list items whose card is written with the key of the offer
const offerCard = function( root, key ) {
	return findAll( root, function( node ) { return node.tagName === 'LI' } ).find( function( node ) { return findAll( node, function( inner ) { return inner.tagName === 'ARTICLE' && inner.dataset.key === key } ).length === 1 } );
};
const linesOf = function( node ) { return findAll( node, function( inner ) { return /theme-catalogue-meta/.test( inner.className ?? '' ) } ).map( function( one ) { return one.textContent } ) };

{
	// The button is there for an account that may place packages, and only for it
	const without = world();

	without.open( LIST( { catalogue : false, stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'cat' ), theme( 'own', 'mine' ) ] } ) );
	check( 'without the right of the Features panel there is no button "From the catalogue", and an installed theme has Activate and nothing else', named( without.mount, N('button') ).length === 0 && buttons( card( without, 'cat' ) ).length === 1 && drops( card( without, 'cat' ) ).length === 0 );

	const w = world();

	w.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'cat' ), theme( 'installed', 'busy', { working : true } ), theme( 'own', 'mine' ) ] } ) );
	check( 'with it the button is above the list, beside the choice of a file', named( w.mount, N('button') ).length === 1 && N('button') !== '' && own.de['/_admin/theme-catalogue/net/button'] !== N('button') );
	check( 'an installed theme has Delete beside Activate, the working one of them has neither, a theme of the own themes has its three and the delivered one none', buttons( card( w, 'cat' ) ).length === 2 && drops( card( w, 'cat' ) ).length === 1 && named( card( w, 'cat' ), T('activate') ).length === 1
		&& buttons( card( w, 'busy' ) ).length === 0 && buttons( card( w, 'mine' ) ).length === 3 && buttons( card( w, 'nino' ) ).length === 0 );
	check( 'Delete of an installed theme is the trash icon, red, named, without text and the last button of its card, after Activate as a word', buttons( card( w, 'cat' ) ).length === 2 && lastIsDelete( card( w, 'cat' ) ) && drops( card( w, 'cat' ) ).every( function( button ) {
		return drawn( w.h.ui, button, 'trash-2' ) && button.textContent === '' && button.title === DELETE && button.getAttribute('aria-label') === deleteOf('Name of cat') && String( button.className ).indexOf('nino-admin-btn-icon') !== -1 && String( button.className ).indexOf('nino-admin-btn-danger') !== -1;
	} ) && named( card( w, 'cat' ), T('activate') )[0].textContent === T('activate') );
}

{
	const w = world();

	w.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) );

	const button = named( w.mount, N('button') )[0];

	fire( button, 'click' );
	check( 'the button asks the server for the offers - nothing else is sent - and says that the catalogue is being read; it is not pressed twice', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/offers' && JSON.stringify( w.requests[0].payload ) === '{}'
		&& w.toasts[w.toasts.length - 1] === N('reading') && button.disabled === true && w.dialog() === null );

	const offers = [
		offer( 'fresh', { name : 'Fresh', description : 'A new look.', version : '2.1.0', features : [ 'looks', 'bands' ], names : [ 'Looks', 'Bands' ], fonts : [ 'lora' ], picture : true } ),
		offer( 'older', { name : 'Older', version : '1.2.0', state : 'upgrade', local : '1.0.0' } ),
		offer( 'same', { name : '', state : 'current', version : '3.0.0', local : '3.0.0' } ),
		offer( 'stuck', { name : 'Stuck', state : 'incompatible', blocked : [ 'unlisted' ], version : '1.0.0' } ),
		offer( 'ancient', { name : 'Ancient', state : 'incompatible', fits : false, nino : '^0.9', picture : true } ),
	];

	w.answer( 200, { offers : copy( offers ) } );

	const open = w.dialog();

	check( 'the answer opens a dialog with the title of the catalogue, a card for each theme, and a button to close it; the button of the page can be pressed a second time', open !== null && text( open ).indexOf( N('title') ) !== -1 && button.disabled === false && named( open, CLOSE ).length === 1
		&& findAll( open, function( node ) { return node.tagName === 'ARTICLE' } ).length === 5 );

	const fresh = offerCard( open, 'fresh' );

	// The pictures come after the dialog is drawn: one request for each theme that has one, the next when the one before has come
	check( 'until the pictures have come every card is the name on a neutral surface, and the first picture is asked for by the key of its theme and nothing else', images( open ).length === 0 && neutrals( open ).length === 5 && w.requests.length === 1
		&& w.requests[0].action === 'theme-catalogue/offer-picture' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { key : 'fresh' } ) );
	w.answer( 200, { picture : PICTURE } );
	check( '...the next goes out when the first is answered, and only the themes that say they have a picture are asked for', w.requests.length === 1 && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { key : 'ancient' } ) );
	w.answer( 200, { picture : 'javascript:alert(1)' } );
	check( '...nothing else is asked for', w.requests.length === 0 );

	check( 'a card has the picture that came for it, the name with the key as its title, the state as its badge, the version, the description, and what it comes with and what it does not', images( fresh ).length === 1 && images( fresh )[0].src === PICTURE
		&& titleOf( fresh ) === 'Fresh · fresh' && badgesOf( fresh ).join() === N('state/available') && JSON.stringify( linesOf( fresh ) ) === JSON.stringify( [ w.h.ui.format( T('version'), '2.1.0' ), 'A new look.', w.h.ui.format( N('features'), 'Looks, Bands' ), w.h.ui.format( N('fonts'), 'lora' ) ] ) );
	check( 'a theme with no picture, with no name, and one whose answer is no WebP data address is the name or the key on a neutral surface', neutrals( offerCard( open, 'older' ) ).length === 1 && images( offerCard( open, 'older' ) ).length === 0 && titleOf( offerCard( open, 'same' ) ) === 'same'
		&& neutrals( offerCard( open, 'same' ) )[0].textContent === 'same' && images( offerCard( open, 'ancient' ) ).length === 0 && neutrals( offerCard( open, 'ancient' ) ).length === 1 );
	check( 'an update says the version that is installed, a current theme says it is installed, a blocked one says which features cannot be had, one for another Nino says which', linesOf( offerCard( open, 'older' ) ).indexOf( w.h.ui.format( N('local'), '1.0.0' ) ) !== -1 && badgesOf( offerCard( open, 'older' ) ).join() === N('state/upgrade')
		&& badgesOf( offerCard( open, 'same' ) ).join() === N('state/current') && linesOf( offerCard( open, 'stuck' ) ).indexOf( w.h.ui.format( N('blocked'), 'unlisted' ) ) !== -1 && linesOf( offerCard( open, 'ancient' ) ).indexOf( w.h.ui.format( N('nino'), '^0.9' ) ) !== -1
		&& badgesOf( offerCard( open, 'stuck' ) ).join() === N('state/incompatible') );
	check( 'Install is on the card of a theme that is not installed and Update on the one that has a newer version; a theme that is current, and ones that cannot be had, have no button',
		named( fresh, N('install') ).length === 1 && buttons( fresh ).length === 1 && named( offerCard( open, 'older' ), N('update') ).length === 1 && buttons( offerCard( open, 'older' ) ).length === 1
		&& buttons( offerCard( open, 'same' ) ).length === 0 && buttons( offerCard( open, 'stuck' ) ).length === 0 && buttons( offerCard( open, 'ancient' ) ).length === 0 );

	// A dialog that is closed before the pictures are all there asks for no more
	const early = world();

	early.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) );
	fire( named( early.mount, N('button') )[0], 'click' );
	early.answer( 200, { offers : [ offer( 'p1', { picture : true } ), offer( 'p2', { picture : true } ) ] } );
	early.press( CLOSE );
	early.answer( 200, { picture : PICTURE } );
	check( 'a dialog that is closed before the pictures are all there asks for no more, and puts nothing anywhere', early.requests.length === 0 && early.dialog() === null );

	// Install: the question has the weight of a change, lists the features that come with the theme, and stands on the dialog of the offers
	const weights = [];
	const confirm = w.h.ui.confirm;

	w.h.ui.confirm = function( level, options ) { weights.push( level ); return confirm( level, options ) };
	fire( named( fresh, N('install') )[0], 'click' );

	const asking = w.dialog();

	check( 'Install asks with the weight of a big change, names the theme and its version, and lists the names of the features that are installed and switched on with it, not their keys', weights.length === 1 && weights[0] === 'big' && asking !== null && asking !== open && text( asking ).indexOf( N('install/title') ) !== -1
		&& text( asking ).indexOf( w.h.ui.format( N('install/message'), 'Fresh', '2.1.0' ) ) !== -1 && text( asking ).indexOf( N('install/features') ) !== -1 && text( asking ).indexOf( 'Looks' ) !== -1 && text( asking ).indexOf( 'Bands' ) !== -1 && text( asking ).indexOf( 'looks' ) === -1 && text( asking ).indexOf( 'bands' ) === -1 );
	w.press( CANCEL );
	check( 'Cancel sends nothing and leaves the dialog of the offers open', w.requests.length === 0 && w.dialog() === open );

	fire( named( fresh, N('install') )[0], 'click' );
	w.press( N('install') );
	check( 'the answer that goes on closes the offers, and sends the key, the version that was shown and the features that were shown, and nothing else', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/install' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { key : 'fresh', version : '2.1.0', features : [ 'looks', 'bands' ] } ) && w.dialog() === null );
	w.answer( 200, { key : 'fresh', name : 'Fresh', version : '2.1.0', updated : false, switchedOn : [ { key : 'looks', name : 'Looks' }, { key : 'bands', name : 'Bands' } ] } );
	check( 'the list is drawn anew', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/list' );
	w.answer( 200, copy( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'fresh', { name : 'Fresh', version : '2.1.0' } ) ] } ) ) );
	check( '...with the theme on a card, and the toast says it is installed and which features were switched on with it', card( w, 'fresh' ) !== undefined
		&& w.toasts[w.toasts.length - 1] === w.h.ui.format( N('install/done'), 'Fresh', '2.1.0' )+ ' '+ w.h.ui.format( N('install/switched'), 'Looks, Bands' ) );

	// Update: the same question in the words of an update
	const second = world();

	second.open( LIST( { catalogue : true, stock : [ theme( 'installed', 'older', { name : 'Older' } ) ] } ) );
	fire( named( second.mount, N('button') )[0], 'click' );
	second.answer( 200, { offers : copy( offers ).map( function( one ) { return Object.assign( one, { picture : false } ) } ) } );
	fire( named( offerCard( second.dialog(), 'older' ), N('update') )[0], 'click' );
	check( 'Update asks in the words of an update: the title, the theme and the version it is updated to, and no list of features where it brings none', text( second.dialog() ).indexOf( N('update/title') ) !== -1 && text( second.dialog() ).indexOf( second.h.ui.format( N('update/message'), 'Older', '1.2.0' ) ) !== -1
		&& text( second.dialog() ).indexOf( N('install/features') ) === -1 );
	second.press( N('update') );
	second.answer( 200, { key : 'older', name : 'Older', version : '1.2.0', updated : true, switchedOn : [] } );
	second.answer( 200, copy( LIST( { catalogue : true, stock : [ theme( 'installed', 'older', { name : 'Older', version : '1.2.0' } ) ] } ) ) );
	check( 'an update is said in the words of an update, with nothing about features where none was switched on', second.toasts[second.toasts.length - 1] === second.h.ui.format( N('update/done'), 'Older', '1.2.0' ) );

	// A failure of the install: the list is drawn anew whatever it was - a theme may have been placed - and the sentence is the one of the code
	const failed = world();

	failed.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) );
	fire( named( failed.mount, N('button') )[0], 'click' );
	failed.answer( 200, { offers : copy( offers ).map( function( one ) { return Object.assign( one, { picture : false } ) } ) } );
	fire( named( offerCard( failed.dialog(), 'fresh' ), N('install') )[0], 'click' );
	failed.press( N('install') );
	failed.answer( 400, { error : 'x', code : 'features_install_inactive', params : [ 'feature "bands" cannot be activated' ] } );
	check( 'a refusal after the theme was placed draws the list anew', failed.requests.length === 1 && failed.requests[0].action === 'theme-catalogue/list' );
	failed.answer( 200, copy( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'fresh' ) ] } ) ) );
	check( '...the sentence of the code stays over the list, with the reason of the kernel, and the card is there', text( failed.mount ).indexOf( failed.h.ui.format( words.en['/_admin/error/features_install_inactive'], 'feature "bands" cannot be activated' ) ) !== -1 && card( failed, 'fresh' ) !== undefined );

	// What is set as text
	const odd = world();

	odd.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) );
	fire( named( odd.mount, N('button') )[0], 'click' );
	odd.answer( 200, { offers : [ offer( 'x', { name : '<img src=x onerror=alert(1)>', description : '<b>bold</b>', features : [ '<i>f</i>' ], names : [ '<i>f</i>' ] } ) ] } );
	check( 'what the catalogue says of a theme is set as text: no element comes of it', images( odd.dialog() ).length === 0 && text( odd.dialog() ).indexOf( '<img src=x onerror=alert(1)>' ) !== -1 && text( odd.dialog() ).indexOf( '<b>bold</b>' ) !== -1 && findAll( odd.dialog(), function( node ) { return node.tagName === 'B' || node.tagName === 'I' } ).length === 0 );
}

{
	// A catalogue that cannot be read is a sentence over the list, and no dialog
	const w = world();

	w.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) );

	const button = named( w.mount, N('button') )[0];

	fire( button, 'click' );
	w.answer( 400, { error : 'x', code : 'theme-catalogue_catalogue', params : [ 'the catalogue signature does not verify' ] } );
	check( 'a catalogue that cannot be read is said over the list with the reason of the kernel in the words of its code, no dialog opens, and the button can be pressed a second time', w.dialog() === null
		&& text( w.mount ).indexOf( w.h.ui.format( own.en['/_admin/error/theme-catalogue_catalogue'], 'the catalogue signature does not verify' ) ) !== -1 && button.disabled === false && card( w, 'nino' ) !== undefined );

	fire( button, 'click' );
	w.answer( 400, { error : 'x', code : 'theme-catalogue_catalogue_off' } );
	check( 'a catalogue that is switched off is said in its words', text( w.mount ).indexOf( own.en['/_admin/error/theme-catalogue_catalogue_off'] ) !== -1 && w.dialog() === null );

	fire( button, 'click' );
	w.answer( 500, null );
	check( 'an answer that is none is the sentence of the screen for it', text( w.mount ).indexOf( N('error/offers') ) !== -1 && w.dialog() === null );

	fire( button, 'click' );
	w.answer( 200, { offers : [] } );
	check( 'a catalogue with no theme says so in the dialog', w.dialog() !== null && text( w.dialog() ).indexOf( N('empty') ) !== -1 && findAll( w.dialog(), function( node ) { return node.tagName === 'ARTICLE' } ).length === 0 );
}

{
	// Delete on an installed theme
	const w = world();

	w.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'cat', { name : 'Cat' } ) ] } ) );

	const weights = [];
	const confirm = w.h.ui.confirm;

	w.h.ui.confirm = function( level, options ) { weights.push( level ); return confirm( level, options ) };
	fire( drops( card( w, 'cat' ) )[0], 'click' );

	const open = w.dialog();

	check( 'Delete on an installed theme asks with the weight of a destructive question, and says what is deleted and that it can be installed from the catalogue once more', weights.length === 1 && weights[0] === 'destructive' && open !== null && text( open ).indexOf( T('delete/title') ) !== -1
		&& text( open ).indexOf( w.h.ui.format( N('remove/message'), 'Cat' ) ) !== -1 && named( open, DELETE ).length === 1 && named( open, CANCEL ).length === 1 );
	w.press( CANCEL );
	check( 'Cancel sends nothing', w.requests.length === 0 && w.dialog() === null );

	fire( drops( card( w, 'cat' ) )[0], 'click' );
	w.press( DELETE );

	check( 'Delete sends the key to the action that takes an installed theme away, not the one of the own themes', w.requests.length === 1 && w.requests[0].action === 'theme-catalogue/remove' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { key : 'cat' } ) );
	w.answer( 200, { key : 'cat' } );
	w.answer( 200, copy( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ) ] } ) ) );
	check( 'the list is drawn anew without the card, and the toast says the installed theme is deleted', card( w, 'cat' ) === undefined && w.toasts[w.toasts.length - 1] === w.h.ui.format( N('remove/done'), 'Cat' ) );

	// The working theme moved to the card after the list was drawn: the server refuses, and the list is drawn anew
	const busy = world();

	busy.open( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino', { working : true } ), theme( 'installed', 'cat' ) ] } ) );
	fire( drops( card( busy, 'cat' ) )[0], 'click' );
	busy.press( DELETE );
	busy.answer( 409, { error : 'x', code : 'theme_working', params : [ 'cat' ] } );
	check( 'a theme that became the working theme is refused in the words of its code, and the list is drawn anew', busy.requests.length === 1 && busy.requests[0].action === 'theme-catalogue/list' );
	busy.answer( 200, copy( LIST( { catalogue : true, stock : [ theme( 'shipped', 'nino' ), theme( 'installed', 'cat', { working : true } ) ] } ) ) );
	check( '...and the sentence stays over the list, the card has no button', text( busy.mount ).indexOf( busy.h.ui.format( words.en['/_admin/error/theme_working'], 'cat' ) ) !== -1 && buttons( card( busy, 'cat' ) ).length === 0 );
}

// --- F. the words ----------------------------------------------------------------------------------------------------------------

{
	const mine = function( language ) { return Object.keys( own[language] ).filter( function( key ) { return key.indexOf('/_admin/theme-catalogue/') === 0 || /^\/_admin\/error\/theme-catalogue_/.test( key ) } ).sort() };

	check( 'both languages have the same keys under the panel and for its errors', JSON.stringify( mine('en') ) === JSON.stringify( mine('de') ) && mine('en').length > 10 );
	check( 'every key the script asked for while the screens above were drawn has its words in both languages', Array.from( asked ).filter( function( key ) { return key.indexOf('/_admin/theme-catalogue/') === 0 || key.indexOf('/_admin/theme/') === 0 } ).every( function( key ) { return typeof words.en[key] === 'string' && words.en[key] !== '' && typeof words.de[key] === 'string' && words.de[key] !== '' } ) );
	check( 'the words of the cards and of the hint are asked for', [ 'working', 'activate', 'origin/installed', 'version', 'no-theme', 'no-theme/link', 'empty' ].every( function( key ) { return asked.has( '/_admin/theme-catalogue/'+ key ) } ) );
	check( 'the title of a dialog is a statement without punctuation, as the guide has it', [ 'upload/title', 'delete/title' ].every( function( key ) { return [ 'en', 'de' ].every( function( language ) { return /[?!.:]$/.test( own[language]['/_admin/theme-catalogue/'+ key] ) === false } ) } ) );
	check( 'no fill is empty in either language', mine('en').every( function( key ) { return own.en[key] !== '' && own.de[key] !== '' } ) );
	check( 'the three origins are three different words in German too, none of them the English one', new Set( [ 'shipped', 'installed', 'own' ].map( function( key ) { return own.de['/_admin/theme-catalogue/origin/'+ key] } ) ).size === 3
		&& [ 'shipped', 'installed', 'own' ].every( function( key ) { return own.de['/_admin/theme-catalogue/origin/'+ key] !== own.en['/_admin/theme-catalogue/origin/'+ key] } ) );
}

done();

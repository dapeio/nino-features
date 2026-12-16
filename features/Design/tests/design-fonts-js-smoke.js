/**
 *	Nino features
 *	design-fonts-js-smoke.js	What the script of the tab of the fonts does (assets/admin-fonts.js), over the real workbench of a page - the building blocks, the router and
 *														the registry of unsaved input - and the real script of the panel Design beside it:
 *
 *														A. the tab: the name the workbench asks it by, what showing it asks, and what it hands to the panel
 *														B. the fonts: one request and never the repository's, the installed families, where the brand uses them, what a
 *														   name is drawn as
 *														C. the repository: a state that cannot be asked, the button that loads the list, the list, the search and the pages
 *														D. an install: one request, what the brand is offered then, where the focus goes, a refusal
 *														E. a delete and the licence
 *														F. the settings: the tab holds no field of them and leads to their form
 *														G. the words: every one the script asks for is a fill of both languages, and every fill of the tab is asked for
 *														H. the two lists: each half scrolls in a region of its own with its title and its tools outside, a list that is drawn once more stays
 *														   where it was scrolled to; an installed family is named in its own face, from the files of public/fonts/, and a family of the
 *														   repository, which has no file to show, is not
 *														I. the pictures of the names: a name of the list is the outline the server holds, built as an svg by the script - for the families of the
 *														   page that is shown, once each, and for none where the list says it has none
 *
 *														The helpers - check(), done(), findAll(), fire(), element(), adminPage() and load() - are those of tests/harness.js of the checkout, three
 *														levels up or the one NINO_ROOT names. design-fonts-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Design/tests/design-fonts-js-smoke.js
 *	       NINO_ROOT=../nino node features/Design/tests/design-fonts-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const panelScript = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const viewsScript = path.relative( root, path.join( featureDir, 'assets/admin-fonts.js' ) );
const script = fs.readFileSync( path.join( featureDir, 'assets/admin-fonts.js' ), 'utf8' );

const words = {
	en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ),
	de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ),
};
const workbench = fills('_admin/text/en_US.php');

// The keys the world asked for while the suites ran
const asked = new Set();

// The words of the views and of the API, by their keys: a test of what a view says asks for the fill and never writes the sentence
const W = function( key, ...params ) { return String( words.en['/_admin/design/fonts/'+ key] ).replace( /%[sdn]/g, function() { return String( params.shift() ) } ) };
const E = function( code, ...params ) { return String( words.en['/_admin/error/'+ code] ).replace( /%[sdn]/g, function() { return String( params.shift() ) } ) };

const FONTS = [ { key : 'system-sans', name : 'system-sans', system : true, mono : false }, { key : 'system-serif', name : 'system-serif', system : true, mono : false }, { key : 'system-mono', name : 'system-mono', system : true, mono : true } ];

/** An installed family as the API says it */
function installed( key, name, change ) {
	return Object.assign( { key : key, name : name, faces : [ [ 400, 'normal', '400.woff2' ], [ 700, 'normal', '700.woff2' ], [ 400, 'italic', '400-italic.woff2' ] ], size : 250000, license : 'OFL-1.1', version : '1.2', category : 'sans', source : 'https://github.com/example/'+ key, made : true, licensed : true, used : [] }, change ?? {} );
}

/** A family of the list as the API says it */
function family( slug, name, change ) {
	return Object.assign( { slug : slug, family : name, category : 'sans', version : '1.0', license : 'OFL-1.1', source : 'https://github.com/example/'+ slug, weights : [ 400, 700 ], styles : [ 'normal' ], size : 180000, problem : '', installed : null, foreign : false }, change ?? {} );
}

/** What design/fonts answers */
function view( change ) {
	return Object.assign( { installed : [], repository : { state : 'ready', host : 'fonts.example.test', ownKey : true, settings : true }, available : null, fonts : FONTS.slice() }, change ?? {} );
}

const DEFAULTS = { 'color-1' : '#1c5db8', 'color-2' : '#17233a', tone : 'neutral', mode : 'auto', 'font-title' : 'system-sans', 'font-text' : 'system-sans', 'font-button' : 'system-sans', 'font-mono' : 'system-mono' };

/** What design/open answers: the screen of the panel, with the fonts there are */
function open( change ) {

	const roles = { base : '#ffffff', alt : '#f0f4f7', tint : '#e3f0fe', ink : '#1e1f21', quiet : '#616365', line : '#cfd1d3', accent : '#1c5db8', on : '#ffffff' };

	return Object.assign( {
		values : {}, stamp : 'stamp-0', suggested : {}, defaults : DEFAULTS,
		sizes : { size : [ 'small', 'medium', 'large' ], text : [ 'small', 'medium', 'large' ], space : [ 'small', 'medium', 'large' ] },
		fonts : FONTS.slice(), pages : [ { path : '/', title : 'Home' } ],
		effective : DEFAULTS, named : [], unavailable : [],
		palette : { source : 'reset', veil : '#404040', colors : { light : roles, dark : roles, 'on-color-1' : '#ffffff', 'on-color-2' : '#ffffff', 'color-1' : '#1c5db8', 'color-2' : '#17233a' }, contrast : {} },
	}, change ?? {} );
}

/**
 *	The two scripts in the workbench of a page of its own: the real blocks, router and registry of unsaved input over one document, the requests held
 *	until a test answers them
 *
 *	@param		{Object}		[options]			{ lang, panel (false: the panel Design was never shown), values (the values the panel opens with) }
 *
 *	@return		{Object}
 */
function world( options ) {

	options = Object.assign( { lang : 'en-US', panel : true, values : {} }, options ?? {} );

	const h = adminPage( { design : [ [ 'design', 'design' ], [ 'design-fonts', 'fonts' ], [ 'design-settings', 'settings' ] ] } );
	const mount = element('div');
	const panelMount = element('div');
	const requests = [];
	const dialogs = h.dialogs;

	mount.id = 'design-fonts-list';
	panelMount.id = 'design-list';
	h.page.appendChild( panelMount );
	h.page.appendChild( mount );

	// The panes the shell would draw: an element each, for what the registry looks for in them (the bar of a screen)
	const panes = {};
	const known = h.doc.getElementById;

	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };
	h.doc.documentElement = { lang : options.lang };
	h.Nino.content.getText = function( key ) {
		asked.add( key );
		return ( options.lang === 'de-DE' ? words.de[key] : words.en[key] ) ?? workbench[key] ?? '';
	};
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { uri : uri, action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } };
	h.Nino.dir = '/site';
	h.Nino.slug = function( text ) { return String( text ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ) };
	h.box.confirm = function() { return true };
	h.ui.say = function() {};
	h.box.IntersectionObserver = function() { this.observe = function() {}; this.unobserve = function() {}; this.disconnect = function() {} };

	// The font API of the page: the faces the script hands to it are kept, to be read, and a face is taken out of the list with delete()
	const faces = [];

	h.box.FontFace = function( family, source, descriptors ) { this.family = family; this.source = source; this.descriptors = descriptors };
	h.doc.fonts = { add : function( face ) { faces.push( face ) }, delete : function( face ) { const at = faces.indexOf( face ); if( at !== -1 ) faces.splice( at, 1 ) } };
	h.doc.getElementById('admin-page-wrap').dataset.public = '/site/public';

	// An element is a stop of the keyboard in a browser where it is a control, and no stop where it is none: the stand-in gives every element 0, which would let a region
	// that never asked to be a stop pass for one
	const made = h.doc.createElement;

	h.doc.createElement = function( tag ) {

		const node = made( tag );

		if( /^(a|button|input|select|textarea)$/i.test( tag ) === false )
			node.tabIndex = -1;

		return node;
	};
	Object.defineProperty( h.dirty, 'entries', { get : function() { return h.dirty._entries }, configurable : true } );
	h.router.start();

	load( panelScript, h.context );
	load( viewsScript, h.context );

	const w = {
		h : h, Nino : h.Nino, doc : h.doc, mount : mount, panelMount : panelMount, requests : requests, dialogs : dialogs,
		panel : h.admin.design,
		tab : h.admin['design-fonts'],
		faces : faces,
		sent : [],

		/** Answer the oldest request that waits, and give back what it was */
		answer : function( status, body ) {
			const request = requests.shift();
			w.sent.push( request );
			request.callback( { status : status, responseJSON : body } );
			return request;
		},

		/** The tab is shown, as the workbench shows it: the panel first, where the test has it shown before - its fonts are those of the brand */
		show : function() {

			if( options.panel === true && w.panel.data === null ) {
				h.show( 'design' );
				h.router.set( 'design', [] );
				w.panel.showCurrent();
				w.answer( 200, open( { values : options.values } ) );

				// A section is drawn when it is opened: the sections are opened one by one, as a person does
				findAll( panelMount, function( node ) { return node.tagName === 'BUTTON' && String( node.className ).indexOf('nino-admin-accordion-button') === 0 && node.getAttribute('aria-expanded') === 'false' } ).forEach( function( head ) { fire( head, 'click' ) } );

				// What the panel asked for its preview is of no interest here
				requests.splice( 0 );
				w.sent.splice( 0 );
			}

			h.router.set( 'design-fonts', [] );
			w.tab.showCurrent();
		},

		box : function() { return mount },
		byClass : function( from, cls ) { return findAll( from, function( node ) { return String( node.className ).split(/\s+/).indexOf( cls ) !== -1 } ) },
		byTag : function( from, tag ) { return findAll( from, function( node ) { return node.tagName === tag.toUpperCase() } ) },
		text : function( node ) { return node === undefined || node === null ? '' : node.textContent + node.children.map( w.text ).join('') },
		button : function( from, label ) { return findAll( from, function( node ) { return node.tagName === 'BUTTON' && ( w.text( node ).trim() === label || node.getAttribute('aria-label') === label || node.title === label ) } )[0] },
		said : function() { return w.text( h.doc.getElementById('design-fonts-say') ) },

		/** The select of the font of a role in the panel, by the id the panel gives it */
		select : function( key ) { return findAll( panelMount, function( node ) { return node.id === 'design-'+ key } )[0] },
		optionsOf : function( key ) { return findAll( w.select( key ), function( node ) { return node.tagName === 'OPTION' } ).map( function( option ) { return option.value } ).join() },

		/** Press an answer of the question that is open */
		choose : function( label ) {
			const dialog = dialogs.filter( function( one ) { return one.open === true } ).pop();
			fire( w.button( dialog, label ), 'click' );
		},
	};

	return w;
}

// --- A. the tab ---------------------------------------------------------------------------------------------------------------

{
	const w = world();

	check( 'A. the tab is in the namespace of the workbench under its uri, design-fonts, with the function the shell calls when it is shown - and loading the scripts asks nothing', typeof w.tab === 'object' && typeof w.tab.showCurrent === 'function' && w.requests.length === 0 );
	check( 'A. the panel has no views of its own and draws no strip: the tabs of the pane are the registry\'s, in the head, and are not drawn twice - what the tab hands to the panel is the list of the fonts, which the panel takes in place', w.panel.views === undefined && typeof w.panel.fonts === 'function' && w.panel.data === null );

	w.show();
	check( 'A. showing the tab asks design/fonts through the endpoint of the workbench - one request, with no payload, and not the list of the repository', w.requests.length === 1 && w.requests[0].action === 'design/fonts' && w.requests[0].uri === '/site/_admin/' && JSON.stringify( w.requests[0].payload ) === '{}'
		&& w.doc.getElementById('design-fonts-tabs') === null );
	w.answer( 200, view() );

	w.tab.showCurrent();
	check( 'A. showing it once more asks once more: where the brand uses a family may have changed on the panel', w.requests.length === 1 && w.requests[0].action === 'design/fonts' );

	w.tab.showCurrent();

	const first = w.requests.shift();

	w.answer( 200, view( { installed : [ installed( 'inter', 'Inter' ) ] } ) );
	first.callback( { status : 200, responseJSON : view() } );
	check( 'A. of two answers for the screen the one of the later request is drawn, whichever comes last', w.byClass( w.box(), 'design-fonts-card' ).length === 1 );

	const alone = world( { panel : false } );

	alone.show();
	alone.answer( 200, view( { fonts : FONTS.concat( [ { key : 'inter', name : 'Inter', system : false, mono : true } ] ) } ) );
	check( 'A. a tab that is shown before the panel ever was draws all the same: there is no list of the brand to put the fonts into yet, and the panel asks for its own when it is shown', alone.byTag( alone.box(), 'section' ).length === 2 && alone.panel.data === null );
}

// --- B. the fonts ---------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.show();
	w.answer( 200, view() );

	const titles = w.byTag( w.box(), 'h3' ).map( function( heading ) { return [ W('installed/title'), W('available/title') ].find( function( title ) { return w.text( heading ).indexOf( title ) === 0 } ) } );

	check( 'B. the tab has two halves, Installed and Available, each a section named by its heading - and no title of its own: the head of the pane names the screen', w.byTag( w.box(), 'h2' ).length === 0 && titles.join('|') === [ W('installed/title'), W('available/title') ].join('|')
		&& w.byTag( w.box(), 'section' ).every( function( section ) { return w.doc.getElementById( section.attributes['aria-labelledby'] ) !== null } ) );
	check( 'B. with no family installed the first half says so, and how one gets there', w.text( w.byClass( w.box(), 'nino-admin-empty' )[0] ) === W('installed/empty') );
	check( 'B. the list of the repository is not asked for by showing the view: the half says that nothing is loaded, and the only request was design/fonts', w.requests.length === 0 && w.sent.map( function( one ) { return one.action } ).join() === 'design/fonts' && w.text( w.box() ).indexOf( W('available/unloaded') ) !== -1 );

	const failing = world();

	failing.show();
	failing.answer( 403, { error : 'not allowed' } );
	check( 'B. a view the server refuses says so in the place of the halves and draws none', failing.byTag( failing.box(), 'section' ).length === 0 && failing.byClass( failing.box(), 'nino-admin-error' ).length > 0 );

	const full = world();

	full.show();
	full.answer( 200, view( { installed : [
		installed( 'open-sans', 'Open Sans', { used : [ 'font-text', 'font-button' ] } ),
		installed( 'inter-var', 'Inter <b>Var</b>', { faces : [ [ '100 900', 'normal', '100-900.woff2' ] ], used : [], size : 900 } ),
		installed( 'by-hand', 'By Hand', { made : false, version : '', license : '', category : '', source : '', licensed : false } ),
	] } ) );

	const cards = full.byClass( full.box(), 'design-fonts-card' );
	const card = function( key ) { return cards.find( function( one ) { return one.dataset.font === key } ) };

	check( 'B. a card for each installed family, by name', cards.map( function( one ) { return one.dataset.font } ).join() === 'by-hand,inter-var,open-sans' );
	check( 'B. a name is text and never markup: a family called Inter <b>Var</b> draws no element of its own', full.byTag( full.box(), 'b' ).length === 0 && full.text( full.byTag( card('inter-var'), 'h4' )[0] ) === 'Inter <b>Var</b>' );
	check( 'B. a card says the faces of the family, the axis of a weight as a range, and its size', full.text( card('open-sans') ).indexOf( W( 'installed/faces', '400, 700, 400 '+ W('installed/italic') ) ) !== -1 && full.text( card('inter-var') ).indexOf( W( 'installed/variable', '100–900' ) ) !== -1
		&& full.text( card('open-sans') ).indexOf( '244 KB' ) !== -1 && full.text( card('inter-var') ).indexOf( '1 KB' ) !== -1 );
	check( 'B. ...its version, its category and its licence, and for a folder that was put there by hand that it is one', full.text( card('open-sans') ).indexOf( W( 'installed/version', '1.2' ) ) !== -1 && full.text( card('open-sans') ).indexOf( 'OFL-1.1' ) !== -1 && full.text( card('open-sans') ).indexOf( W('category/sans') ) !== -1
		&& full.text( card('by-hand') ).indexOf( W('installed/own') ) !== -1 );

	const usedLine = full.doc.getElementById('design-fonts-used-open-sans');
	const blocked = full.byTag( card('open-sans'), 'button' ).find( function( button ) { return button.disabled === true } );

	const reason = full.byClass( card('open-sans'), 'nino-admin-help-text' )[0];

	check( 'B. a family the brand uses says where - the text and the buttons - its delete cannot be pressed, and the reason is the sentence behind the (?) beside that button, which describes it',
		full.text( usedLine ) === W( 'installed/used', W('role/font-text')+ ', '+ W('role/font-button') ) && blocked.disabled === true
		&& reason !== undefined && full.text( reason ) === W('installed/used-note') && blocked.attributes['aria-describedby'] === reason.id && blocked.parentNode === reason.parentNode.parentNode );
	check( 'B. a family the brand does not use says so and can be deleted', full.text( full.doc.getElementById('design-fonts-used-inter-var') ) === W('installed/unused') && full.byClass( card('inter-var'), 'nino-admin-btn-danger' )[0].disabled === false );

	// The red button of the card, found apart from its title and its label, which the checks below read
	const dropButton = full.byClass( card('inter-var'), 'nino-admin-btn-danger' )[0];

	const dump = function( node ) { return node.tagName+ JSON.stringify( node.attributes ?? {} )+ ( node.children ?? [] ).map( dump ).join('') };
	const trash = full.byTag( dropButton, 'svg' )[0];
	const ofCard = function( slug ) { return full.byTag( card( slug ), 'button' ) };

	check( 'B. Delete of a family draws the trash icon and is the last button of its card, after the licence; where the brand uses the family it still comes after the licence, and its (?) follows it',
		trash !== undefined && dump( trash ) === dump( full.Nino.adminUi.icon('trash-2') ) && ofCard('inter-var')[ofCard('inter-var').length - 1] === dropButton
		&& ofCard('open-sans').indexOf( blocked ) > ofCard('open-sans').indexOf( full.button( card('open-sans'), W('installed/license-show') ) ) && ofCard('open-sans')[ofCard('open-sans').length - 1] !== blocked );
	check( 'B. Delete of a family has the word as its title', dropButton.title === W('installed/remove') );
	check( 'B. Delete of a family has the word with the family as its aria-label', dropButton.getAttribute('aria-label') === W( 'installed/remove-title', 'Inter <b>Var</b>' ) );
	check( 'B. Delete of a family is an icon button - no text, red - and the licence stays a word', dropButton.textContent === '' && String( dropButton.className ).indexOf('nino-admin-btn-icon') !== -1
		&& String( dropButton.className ).indexOf('nino-admin-btn-danger') !== -1 && full.button( card('inter-var'), W('installed/license-show') ) !== undefined );

	check( 'B. the Delete buttons of two families say two different labels, each the name of its own family', blocked.getAttribute('aria-label') === W( 'installed/remove-title', 'Open Sans' ) && blocked.getAttribute('aria-label') !== dropButton.getAttribute('aria-label') );

	const source = full.byTag( card('open-sans'), 'a' )[0];

	check( 'B. the source of a family is a link that opens apart from the workbench and tells the other side nothing; a family without one has no link', source.href === 'https://github.com/example/open-sans' && source.target === '_blank' && source.rel === 'noopener noreferrer' && full.byTag( card('by-hand'), 'a' ).length === 0 );
	check( 'B. a folder that was put there by hand has no button that deletes it - nothing brings back what is in it - and its card says so', full.button( card('by-hand'), W('installed/remove') ) === undefined && full.text( card('by-hand') ).indexOf( W('installed/own-note') ) !== -1 && full.button( card('inter-var'), W('installed/remove') ) !== undefined );
	check( 'B. a family without a licence text has a button for it that cannot be pressed and says why', full.button( card('by-hand'), W('installed/license-show') ).disabled === true && full.button( card('by-hand'), W('installed/license-show') ).title === W('installed/license-none') );
}

// --- B2. the two halves and what explains them -----------------------------------------------------------------------------------

{
	// What the project has and what it can get are the two halves of one grid; every explanation is the sentence behind a (?) at the title or the name it belongs to, and
	// what stays in view is a case: an error, a count, a state
	const explaining = function( w, sentences ) {

		// Every element of the tab whose text is one of the sentences is the sentence behind a (?), and no paragraph, hint or notice says it open.
		// An element that holds nothing else but such an element - the span round an icon button and its (?) - says the same text and is not counted
		return sentences.every( function( sentence ) {
			const found = findAll( w.box(), function( node ) { return node.tagName !== undefined && w.text( node ) === sentence && node.children.every( function( child ) { return w.text( child ) !== sentence } ) } );
			return found.length > 0 && found.every( function( node ) { return [ 'nino-admin-help', 'nino-admin-help-text' ].indexOf( String( node.className ) ) !== -1 } );
		} );
	};
	const w = world();

	w.show();
	w.answer( 200, view( { installed : [
		installed( 'open-sans', 'Open Sans', { used : [ 'font-text' ] } ),
		installed( 'by-hand', 'By Hand', { made : false, version : '', license : '', category : '', source : '', licensed : false } ),
	] } ) );

	const columns = w.byClass( w.box(), 'design-fonts-cols' );
	const halves = columns.length === 1 ? columns[0].children : [];
	const head = function( half ) { return w.byTag( half, 'h3' )[0] };
	const sentenceOf = function( node ) { return w.text( w.byClass( node, 'nino-admin-help-text' )[0] ) };

	check( 'B2 a. the tab is one grid of two halves, what the project has and what it can get, in that order: the installed families, then the repository - each a section whose title is named by its words alone',
		columns.length === 1 && halves.length === 2 && halves.every( function( half ) { return half.tagName === 'SECTION' } ) && w.text( head( halves[0] ) ).indexOf( W('installed/title') ) === 0 && w.text( head( halves[1] ) ).indexOf( W('available/title') ) === 0
		&& w.byClass( w.box(), 'design-fonts-half' ).length === 2 && halves.every( function( half ) { return half.attributes['aria-labelledby'] === w.byClass( head( half ), 'nino-admin-field-text' )[0].id } ) );
	check( 'B2 b. each half explains itself behind a (?) at its title: the installed ones what they are, the repository which host the button asks and that the list is fetched on the press - and the button that loads is described by that sentence',
		sentenceOf( head( halves[0] ) ) === W('installed/help') && sentenceOf( head( halves[1] ) ) === W( 'available/from-own', 'fonts.example.test' )+ ' '+ W('available/press')
		&& w.doc.getElementById('design-fonts-load').attributes['aria-describedby'] === w.byClass( head( halves[1] ), 'nino-admin-help-text' )[0].id && w.byClass( head( halves[0] ), 'nino-admin-help-button' ).length === 1 && w.byClass( head( halves[1] ), 'nino-admin-help-button' ).length === 1 );

	const hand = w.byClass( w.box(), 'design-fonts-card' ).find( function( one ) { return one.dataset.font === 'by-hand' } );
	const made = w.byClass( w.box(), 'design-fonts-card' ).find( function( one ) { return one.dataset.font === 'open-sans' } );

	check( 'B2 c. no explanation stands open as a paragraph: the sentence of a folder that was put there by hand is behind a (?) at its name - a card that was installed has none there - and the sentence of a button that is off is behind a (?) at the button',
		explaining( w, [ W('installed/own-note'), W('installed/used-note'), W('installed/help'), W( 'available/from-own', 'fonts.example.test' )+ ' '+ W('available/press') ] ) === true && w.byClass( w.byClass( hand, 'design-fonts-card-title' )[0], 'nino-admin-help-text' ).length === 1 && w.byClass( w.byClass( hand, 'design-fonts-card-title' )[0], 'nino-admin-help-text' ).every( function( node ) { return w.text( node ) === W('installed/own-note') } )
		&& w.byClass( w.byClass( made, 'design-fonts-card-title' )[0], 'nino-admin-help-text' ).length === 0 );
	check( 'B2 d. what is a state stays in view: the line of the use, the faces and the size, and where nothing is loaded the word of it beside the button', w.text( w.doc.getElementById('design-fonts-used-open-sans') ) === W( 'installed/used', W('role/font-text') ) && w.text( made ).indexOf( W( 'installed/faces', '400, 700, 400 '+ W('installed/italic') ) ) !== -1
		&& w.text( w.byClass( w.box(), 'design-fonts-bar' )[0] ).indexOf( W('available/unloaded') ) !== -1 );

	// The repository that is loaded: the count and the rows stay, and no sentence of the list is open
	fire( w.doc.getElementById('design-fonts-load'), 'click' );
	w.answer( 200, Object.assign( { loaded : 2 }, view( { available : { fetched : 1794816000, stale : false, families : [ family( 'inter', 'Inter', { foreign : true } ), family( 'lora', 'Lora' ) ] } } ) ) );

	check( 'B2 e. a loaded list keeps the explanation behind the (?) at the title, shows its count and the error of a row, and says no sentence of the repository open',
		explaining( w, [ W( 'available/from-own', 'fonts.example.test' )+ ' '+ W('available/press'), W('installed/help') ] ) === true && sentenceOf( head( w.byClass( w.box(), 'design-fonts-half' )[1] ) ) === W( 'available/from-own', 'fonts.example.test' )+ ' '+ W('available/press')
		&& w.text( w.box() ).indexOf( W( 'available/count', 2 ) ) !== -1 && w.text( w.box() ).indexOf( W('available/foreign') ) !== -1 && w.text( w.byClass( w.box(), 'design-fonts-bar' )[0] ).indexOf( W('available/unloaded') ) === -1 );

	const empty = world();

	empty.show();
	empty.answer( 200, view() );
	check( 'B2 f. with no family installed the first half is the empty box and its title keeps the (?): the empty sentence is only the case and the next step, and nothing of the explanation is in it',
		empty.text( empty.byClass( empty.box(), 'nino-admin-empty' )[0] ) === W('installed/empty') && W('installed/empty').indexOf( W('installed/help') ) === -1 && sentenceOf( head( empty.byClass( empty.box(), 'design-fonts-half' )[0] ) ) === W('installed/help') );
}

// --- C. the repository ------------------------------------------------------------------------------------------------------

{
	[ 'off', 'internal', 'unsupported', 'badkey' ].forEach( function( state ) {

		const w = world();

		w.show();
		w.answer( 200, view( { repository : { state : state, host : '', ownKey : false, settings : true } } ) );

		const notice = w.doc.getElementById('design-fonts-off');
		const link = w.doc.getElementById('design-fonts-settings');

		check( 'C. a repository that is '+ state+ ' has no button that loads and no list: the half says why, in its own sentence, and leads to the settings of the workbench', notice !== null && w.text( notice ) === W( 'available/'+ state ) && W( 'available/'+ state ) !== 'undefined'
			&& w.doc.getElementById('design-fonts-load') === null && link !== null && link.tagName === 'BUTTON' && w.text( link ) === W('available/settings') );

		fire( link, 'click' );
		check( 'C. ...and the button goes to the tab of the settings, by the address of the workbench', w.h.hash() === '#design/settings' );
	} );

	const denied = world();

	denied.show();
	denied.answer( 200, view( { repository : { state : 'off', host : '', ownKey : false, settings : false } } ) );
	check( 'C. an account that may not open the settings is not led there', denied.doc.getElementById('design-fonts-settings') === null && denied.doc.getElementById('design-fonts-off') !== null );

	const w = world();

	w.show();
	w.answer( 200, view() );

	const loadButton = w.doc.getElementById('design-fonts-load');

	check( 'C. a repository that can be asked has the button that loads the list, by its name', loadButton !== null && w.text( loadButton ) === W('available/load') && loadButton.disabled === false );
	check( 'C. ...and says which host the button asks and whose key checks the list - the address itself is the server\'s', w.text( w.box() ).indexOf( W( 'available/from-own', 'fonts.example.test' ) ) !== -1 && W( 'available/from', 'x' ) !== W( 'available/from-own', 'x' ) );

	fire( loadButton, 'click' );
	check( 'C. pressing it asks design/fonts-load - one request, no address in it: the server knows where the list is - and the button waits', w.requests.length === 1 && w.requests[0].action === 'design/fonts-load' && JSON.stringify( w.requests[0].payload ) === '{}' && loadButton.disabled === true && w.said() === W('msg/loading') );

	w.answer( 502, { error : 'the font list signature does not verify', code : 'design_fonts_signature', params : [], field : '' } );
	check( 'C. a list that is refused is said in the sentence of its failure, as a failure, the button can be pressed once more and has the focus', w.said() === E('design_fonts_signature') && w.doc.getElementById('design-fonts-say').className.indexOf('nino-admin-error') !== -1 && loadButton.disabled === false && loadButton.focused === true );

	const families = [ family( 'ibm-plex', 'Plex' ), family( 'open-sans', 'Open Sans', { installed : '1.0' } ), family( 'fraunces', 'Fraunces', { category : 'serif', weights : [ '100 900' ], installed : '0.9', version : '2.0' } ), family( 'noto', 'Noto <i>Sans</i> 2.0', { problem : 'family' } ),
		family( 'system-sans', 'System Sans', { problem : 'system' } ), family( 'inter', 'Inter', { foreign : true } ) ];

	for( let number = 1; number <= 26; number++ )
		families.push( family( 'family-'+ String( number ).padStart( 2, '0' ), 'Family '+ String( number ).padStart( 2, '0' ), { category : [ 'sans', 'serif', 'display', 'handwriting', 'mono', 'other' ][number % 6] } ) );

	fire( loadButton, 'click' );
	w.answer( 200, Object.assign( { loaded : families.length }, view( { available : { fetched : 1794816000, stale : false, families : families }, installed : [ installed( 'open-sans', 'Open Sans', { version : '1.0' } ), installed( 'fraunces', 'Fraunces', { version : '0.9' } ) ] } ) ) );

	const rowsOf = function() { return w.byClass( w.box(), 'design-fonts-row' ) };
	const row = function( slug ) { return rowsOf().find( function( one ) { return one.dataset.slug === slug } ) };
	const search = w.doc.getElementById('design-fonts-search');

	check( 'C. a list that is loaded is said, with the number of its families, and the focus goes to the search', w.said() === W( 'msg/loaded', 32 ) && search !== null && search.focused === true && w.text( w.doc.getElementById('design-fonts-load') ) === W('available/reload') );
	check( 'C. the list shows twenty-four families of a page, by name, and says how many there are and which page it is', rowsOf().length === 24 && rowsOf()[0].dataset.slug === 'family-01' && w.text( w.box() ).indexOf( W( 'available/count', 32 ) ) !== -1 && w.text( w.box() ).indexOf( W( 'page/of', 1, 2 ) ) !== -1 );

	// The tools of the list: the category and the search in the one bar of the workbench, the category first, no label to be seen, each named for a screen reader
	const bar = w.byClass( w.box(), 'nino-admin-filterbar' );
	const tools = bar.length === 1 ? bar[0] : null;
	const named = tools === null ? [] : tools.children;

	check( 'C. the category and the search stand in one bar, the category before the search, and the bar is the one of the workbench',
		tools !== null && tools.className.split(/\s+/).indexOf('design-fonts-tools') !== -1 && tools.attributes.role === 'search' && named.length === 2 && named[0].tagName === 'SELECT' && named[1] === w.doc.getElementById('design-fonts-search') && named[1].tagName === 'INPUT' );
	check( 'C. neither has a visible label: the half holds no label at all, and each is named for a screen reader by the word of its field - the search has that word for its placeholder as well',
		w.byTag( w.byClass( w.box(), 'design-fonts-half' )[1], 'label' ).length === 0 && named[0].attributes['aria-label'] === W('available/category') && named[1].attributes['aria-label'] === W('available/search') && named[1].placeholder === W('available/search') );

	// The title row of the repository: the title with its (?), and at its right the button that loads and the word of when it was loaded
	const heads = w.byClass( w.box(), 'design-fonts-head' );
	const titled = heads.length === 1 ? heads[0] : null;
	const loader = w.doc.getElementById('design-fonts-load');

	check( 'C. the button that loads the list and the word of when it was loaded stand in the title row of the half, after the title and its (?), and in no line of their own under it',
		titled !== null && titled.children[0].tagName === 'H3' && w.text( titled.children[0] ).indexOf( W('available/title') ) === 0 && findAll( titled, function( node ) { return node === loader } ).length === 1
		&& w.text( titled ).indexOf( W( 'available/loaded', '' ).replace( /\s+$/, '' ) ) !== -1 && w.text( titled ).indexOf( W('available/unloaded') ) === -1 && w.byClass( w.box(), 'design-fonts-bar' ).length === 1 && w.byClass( w.box(), 'design-fonts-bar' )[0].parentNode === titled );

	// The count stands at the left of the line of the pager, and its buttons and the page at the right
	const foot = w.byClass( w.box(), 'design-fonts-pager' );
	const steps = foot.length === 1 ? foot[0].children : [];

	check( 'C. the number of the families is the first thing of the line of the pager, a status, and the buttons of the pager and the page follow it',
		foot.length === 1 && steps.length === 2 && steps[0].tagName === 'P' && steps[0].attributes.role === 'status' && w.text( steps[0] ) === W( 'available/count', 32 ) && steps[1].className === 'design-fonts-pager-steps'
		&& steps[1].children.length === 3 && steps[1].children[0].tagName === 'BUTTON' && w.text( steps[1].children[1] ) === W( 'page/of', 1, 2 ) && steps[1].children[2].tagName === 'BUTTON' );

	fire( w.button( w.box(), W('page/next') ), 'click' );
	check( 'C. the last page holds the rest, its button for the next cannot be pressed and the focus is on the one for the page before', rowsOf().length === 8 && w.button( w.box(), W('page/next') ).disabled === true && w.button( w.box(), W('page/previous') ).focused === true && w.text( w.box() ).indexOf( W( 'page/of', 2, 2 ) ) !== -1 );

	search.value = 'SANS';
	fire( search, 'input' );
	check( 'C. the search finds by the name and by the slug, whatever the case, from the first page on - and asks nobody', rowsOf().map( function( one ) { return one.dataset.slug } ).join() === 'noto,open-sans,system-sans' && w.requests.length === 0 && w.text( w.box() ).indexOf( W( 'available/count', 3 ) ) !== -1 );
	check( 'C. a list of one page has no buttons and no page, and the number of its families stands in the line of the pager all the same', w.byClass( w.box(), 'design-fonts-pager' ).length === 1 && w.text( w.byClass( w.box(), 'design-fonts-pager' )[0].children[0] ) === W( 'available/count', 3 )
		&& w.byTag( w.byClass( w.box(), 'design-fonts-pager' )[0], 'button' ).length === 0 && w.byClass( w.box(), 'design-fonts-pager' )[0].children[0].attributes.role === 'status' );
	check( 'C. a name of the list is text and never markup', w.byTag( w.box(), 'i' ).length === 0 && w.text( row('noto') ).indexOf( 'Noto <i>Sans</i> 2.0' ) !== -1 );
	check( 'C. a family the brand cannot name and one whose slug is a stack of the system say why and have no button', w.text( row('noto') ).indexOf( W('available/problem-family') ) !== -1 && w.byTag( row('noto'), 'button' ).length === 0 && w.text( row('system-sans') ).indexOf( W('available/problem-system') ) !== -1 && w.byTag( row('system-sans'), 'button' ).length === 0 );
	check( 'C. a family that is installed in the version of the list says so and has no button', w.text( row('open-sans') ).indexOf( W('available/installed') ) !== -1 && w.byTag( row('open-sans'), 'button' ).length === 0 );

	search.value = 'ibm';
	fire( search, 'input' );
	check( 'C. a family is found by its slug where its name does not say it: ibm finds Plex', rowsOf().map( function( one ) { return one.dataset.slug } ).join() === 'ibm-plex' );

	search.value = 'zzz';
	fire( search, 'input' );
	check( 'C. a search that finds nothing says so', rowsOf().length === 0 && w.text( w.box() ).indexOf( W('available/nomatch') ) !== -1 );

	search.value = '';
	fire( search, 'input' );

	const select = w.byTag( w.box(), 'select' )[0];

	select.value = 'serif';
	fire( select, 'change' );
	check( 'C. the category narrows the list: the serifs alone', rowsOf().every( function( one ) { return w.text( one ).indexOf( W('category/serif') ) !== -1 } ) && rowsOf().length === 6 && row('fraunces') !== undefined );
	check( 'C. a family that is installed in another version offers the update to the version of the list, and says the axis of its weight as a range', w.button( row('fraunces'), W( 'available/update', '2.0' ) ) !== undefined && w.text( row('fraunces') ).indexOf( W( 'installed/variable', '100–900' ) ) !== -1 );

	select.value = 'all';
	fire( select, 'change' );
	search.value = 'inter';
	fire( search, 'input' );
	check( 'C. a family whose folder is somebody else\'s says so and has no button', w.text( row('inter') ).indexOf( W('available/foreign') ) !== -1 && w.byTag( row('inter'), 'button' ).length === 0 );

	const old = world();

	old.show();
	old.answer( 200, view( { available : { fetched : 1794816000, stale : true, families : [ family( 'inter', 'Inter' ) ] } } ) );
	check( 'C. a list that is older than a day says so above its families, and the button that installs from it cannot be pressed until it is loaded once more', old.byClass( old.box(), 'nino-admin-notice' ).some( function( notice ) { return old.text( notice ) === W('available/stale') } )
		&& old.button( old.box(), W('available/install') ).disabled === true && old.doc.getElementById('design-fonts-load').disabled === false );
}

// --- D. an install ------------------------------------------------------------------------------------------------------------

{
	const w = world();
	const list = [ family( 'inter', 'Inter' ), family( 'fraunces', 'Fraunces', { installed : '0.9', version : '2.0' } ) ];
	const available = function( change ) { return { fetched : 1794816000, stale : false, families : list.map( function( one ) { return Object.assign( {}, one, change[one.slug] ?? {} ) } ) } };

	w.show();
	w.answer( 200, view( { available : available( {} ), installed : [ installed( 'fraunces', 'Fraunces', { version : '0.9', used : [ 'font-title' ] } ) ], fonts : FONTS.concat( [ { key : 'fraunces', name : 'Fraunces', system : false, mono : false } ] ) } ) );

	const row = function( slug ) { return w.byClass( w.box(), 'design-fonts-row' ).find( function( one ) { return one.dataset.slug === slug } ) };
	const button = w.button( row('inter'), W('available/install') );

	check( 'D. the button that installs a family says which one to a screen reader', button.attributes['aria-label'] === W('available/install')+ ': Inter' );

	fire( button, 'click' );
	check( 'D. pressing it asks design/fonts-install with the slug and nothing else - no address, no digest: those are the server\'s - and the button waits', w.requests.length === 1 && w.requests[0].action === 'design/fonts-install' && JSON.stringify( w.requests[0].payload ) === '{"slug":"inter"}' && button.disabled === true && w.said() === W( 'msg/installing', 'Inter' ) );

	w.answer( 502, { error : 'the archive does not match what the list promised', code : 'design_fonts_mismatch', params : [], field : '' } );
	check( 'D. an install that is refused is said in the sentence of its failure, the button can be pressed once more and has the focus, and the list of the brand is as it was', w.said() === E('design_fonts_mismatch') && button.disabled === false && button.focused === true && w.panel.data.fonts.length === 4 );

	fire( button, 'click' );
	w.answer( 502, { error : 'the archive is refused: it holds "index.php", which the list does not name', code : 'design_fonts_archive', params : [], field : '' } );
	check( 'D. a refusal of the archive is said in the language of the interface, whole: the reason of the server, which is English, is not put into the sentence', w.said() === E('design_fonts_archive') && w.said().indexOf('index.php') === -1 && E('design_fonts_archive').indexOf('%') === -1 );

	const brandList = w.panel.data.fonts;
	const own = w.select('font-title');

	// The project chose a font for the titles on the panel and has not saved it: it is what the select shows
	own.value = 'fraunces';
	fire( own, 'change' );

	check( 'D. before the install the fonts of the panel are offered what the tab knew: the stacks of the system and the family that is installed', [ 'font-title', 'font-text', 'font-button' ].every( function( key ) { return w.optionsOf( key ) === 'system-sans,system-serif,system-mono,fraunces' } ) && w.optionsOf( 'font-mono' ) === 'system-mono,system-sans,system-serif,fraunces' && own.value === 'fraunces' );

	fire( button, 'click' );
	w.answer( 200, Object.assign( { result : { slug : 'inter', updated : false } }, view( { available : available( { inter : { installed : '1.0' } } ), installed : [ installed( 'fraunces', 'Fraunces', { version : '0.9', used : [ 'font-title' ] } ), installed( 'inter', 'Inter', { version : '1.0' } ) ],
		fonts : FONTS.concat( [ { key : 'fraunces', name : 'Fraunces', system : false, mono : false }, { key : 'inter', name : 'Inter', system : false, mono : true } ] ) } ) ) );

	check( 'D. a family that is installed is said, has its card among the installed, and the focus is on the name of that card', w.said() === W( 'msg/installed', 'Inter' ) && w.byClass( w.box(), 'design-fonts-card' ).map( function( one ) { return one.dataset.font } ).join() === 'fraunces,inter' && w.doc.getElementById('design-fonts-title-inter').focused === true );
	check( 'D. the brand is offered the family at once: the list of fonts the panel holds - the one the brand picks from - is the one of the answer, in place', w.panel.data.fonts === brandList && brandList.map( function( font ) { return font.key } ).join() === 'system-sans,system-serif,system-mono,fraunces,inter' );
	check( 'D. ...and the fonts of the panel are offered the family, whatever the person has typed there and not saved stays as it is', [ 'font-title', 'font-text', 'font-button' ].every( function( key ) { return w.optionsOf( key ) === 'system-sans,system-serif,system-mono,fraunces,inter' } ) && w.optionsOf( 'font-mono' ) === 'system-mono,inter,system-sans,system-serif,fraunces' && own.value === 'fraunces' && w.select('font-title') === own );
	check( 'D. the row of the list says that it is installed and has no button any more', w.text( row('inter') ).indexOf( W('available/installed') ) !== -1 && w.byTag( row('inter'), 'button' ).length === 0 );

	const update = w.button( row('fraunces'), W( 'available/update', '2.0' ) );

	fire( update, 'click' );
	w.answer( 200, Object.assign( { result : { slug : 'fraunces', updated : true } }, view( { available : available( { inter : { installed : '1.0' }, fraunces : { installed : '2.0' } } ), installed : [ installed( 'fraunces', 'Fraunces', { version : '2.0', used : [ 'font-title' ] } ), installed( 'inter', 'Inter', { version : '1.0' } ) ],
		fonts : FONTS.concat( [ { key : 'fraunces', name : 'Fraunces', system : false, mono : false }, { key : 'inter', name : 'Inter', system : false, mono : true } ] ) } ) ) );
	check( 'D. an answer that leaves the fonts as they were - an update - leaves the fonts of the panel as they were', [ 'font-title', 'font-text', 'font-button' ].every( function( key ) { return w.optionsOf( key ) === 'system-sans,system-serif,system-mono,fraunces,inter' } ) && w.optionsOf( 'font-mono' ) === 'system-mono,inter,system-sans,system-serif,fraunces' && own.value === 'fraunces' );
	check( 'D. an update of a family the brand uses says that the stylesheet of the website has the faces as they were until it is built once more', w.said() === W( 'msg/updated-used', 'Fraunces' ) && W( 'msg/updated-used', 'x' ) !== W( 'msg/updated', 'x' ) );
}

// --- E. a delete and the licence ----------------------------------------------------------------------------------------------

{
	const w = world();

	w.show();
	w.answer( 200, view( { installed : [ installed( 'inter', 'Inter' ), installed( 'open-sans', 'Open Sans' ) ], fonts : FONTS.concat( [ { key : 'inter', name : 'Inter', system : false, mono : true }, { key : 'open-sans', name : 'Open Sans', system : false, mono : false } ] ) } ) );

	const card = function( key ) { return w.byClass( w.box(), 'design-fonts-card' ).find( function( one ) { return one.dataset.font === key } ) };
	const remove = w.button( card('inter'), W('installed/remove') );

	fire( remove, 'click' );

	const dialog = w.dialogs.filter( function( one ) { return one.open === true } ).pop();

	check( 'E. a delete asks first, by the name of the family, and asks the server nothing before the answer', dialog !== undefined && w.text( dialog ).indexOf( W( 'installed/remove-title', 'Inter' ) ) !== -1 && w.text( dialog ).indexOf( W( 'installed/remove-message', 'Inter' ) ) !== -1 && w.requests.length === 0 );

	w.choose( workbench['/_admin/common/label/cancel'] );
	check( 'E. the answer no deletes nothing: no request, the card stays', w.requests.length === 0 && card('inter') !== undefined );

	fire( remove, 'click' );
	w.choose( W('installed/remove') );
	check( 'E. the answer yes asks design/fonts-remove with the slug', w.requests.length === 1 && w.requests[0].action === 'design/fonts-remove' && JSON.stringify( w.requests[0].payload ) === '{"slug":"inter"}' );

	w.answer( 409, { error : 'the brand uses the font "inter"', code : 'design_fonts_used', params : [], field : 'slug' } );
	check( 'E. a delete the server refuses - the brand took the family in another tab - is said in its sentence, and the card stays', w.said() === E('design_fonts_used') && card('inter') !== undefined );

	fire( w.button( card('inter'), W('installed/remove') ), 'click' );
	w.choose( W('installed/remove') );

	const brandList = w.panel.data.fonts;

	w.answer( 200, Object.assign( { result : { slug : 'inter' } }, view( { installed : [ installed( 'open-sans', 'Open Sans' ) ], fonts : FONTS.concat( [ { key : 'open-sans', name : 'Open Sans', system : false, mono : false } ] ) } ) ) );
	check( 'E. a family that is deleted is said, its card is gone, the focus is on the heading of the installed - and the brand is not offered it any more', w.said() === W( 'msg/removed', 'Inter' ) && card('inter') === undefined && card('open-sans') !== undefined
		&& w.doc.getElementById('design-fonts-installed-title').focused === true && w.panel.data.fonts === brandList && brandList.map( function( font ) { return font.key } ).join() === 'system-sans,system-serif,system-mono,open-sans'
		&& [ 'font-title', 'font-text', 'font-button' ].every( function( key ) { return w.optionsOf( key ) === 'system-sans,system-serif,system-mono,open-sans' } ) && w.optionsOf( 'font-mono' ) === 'system-mono,system-sans,system-serif,open-sans' );

	const show = w.button( card('open-sans'), W('installed/license-show') );

	check( 'E. the button of the licence says that it opens something and what', show.attributes['aria-expanded'] === 'false' && w.doc.getElementById( show.attributes['aria-controls'] ) !== null );

	fire( show, 'click' );
	check( 'E. the licence is asked for when it is shown: design/fonts-license with the slug', w.requests.length === 1 && w.requests[0].action === 'design/fonts-license' && JSON.stringify( w.requests[0].payload ) === '{"slug":"open-sans"}' );

	w.answer( 200, { slug : 'open-sans', text : 'SIL Open Font License <script>alert(1)</script>' } );

	const pre = w.byTag( card('open-sans'), 'pre' )[0];

	check( 'E. it is drawn as the text it is, in a box a keyboard reaches to scroll it, named by the family - and never as markup', pre !== undefined && w.text( pre ) === 'SIL Open Font License <script>alert(1)</script>' && w.byTag( w.box(), 'script' ).length === 0 && pre.tabIndex === 0 && pre.attributes.role === 'region'
		&& pre.attributes['aria-label'].indexOf('Open Sans') !== -1 && show.attributes['aria-expanded'] === 'true' && w.text( show ) === W('installed/license-hide') );

	fire( show, 'click' );
	check( 'E. the button hides it', w.byTag( card('open-sans'), 'pre' ).length === 0 && show.attributes['aria-expanded'] === 'false' && w.text( show ) === W('installed/license-show') );

	fire( show, 'click' );
	check( 'E. ...and shows it once more without asking: the text was kept', w.requests.length === 0 && w.byTag( card('open-sans'), 'pre' ).length === 1 );

	const other = world();

	other.show();
	other.answer( 200, view( { installed : [ installed( 'inter', 'Inter' ) ] } ) );

	const otherShow = other.button( other.box(), W('installed/license-show') );

	fire( otherShow, 'click' );
	other.answer( 404, { error : 'there is no licence of that font', code : 'design_fonts_unknown', params : [], field : 'slug' } );
	check( 'E. a licence that cannot be read is said, and nothing is shown', other.said() === E('design_fonts_unknown') && other.byTag( other.box(), 'pre' ).length === 0 );
}

// --- E2. the stylesheet that could not be built ---------------------------------------------------------------------------------

{
	const w = world();
	const list = [ family( 'inter', 'Inter' ) ];

	w.show();
	w.answer( 200, view( { available : { fetched : 1794816000, stale : false, families : list }, installed : [ installed( 'open-sans', 'Open Sans' ) ], fonts : FONTS.concat( [ { key : 'open-sans', name : 'Open Sans', system : false, mono : false } ] ) } ) );

	// An install that is done and whose stylesheet is not: the answer is a failure that holds the view as it is
	fire( w.button( w.byClass( w.box(), 'design-fonts-row' )[0], W('available/install') ), 'click' );
	w.answer( 500, Object.assign( { error : 'the stylesheet of the brand could not be written', code : 'design_fonts_build', params : [], field : '' }, view( {
		available : { fetched : 1794816000, stale : false, families : [ family( 'inter', 'Inter', { installed : '1.0' } ) ] }, installed : [ installed( 'open-sans', 'Open Sans' ), installed( 'inter', 'Inter', { version : '1.0' } ) ],
		fonts : FONTS.concat( [ { key : 'inter', name : 'Inter', system : false, mono : true }, { key : 'open-sans', name : 'Open Sans', system : false, mono : false } ] ) } ) ) );

	const card = function( key ) { return w.byClass( w.box(), 'design-fonts-card' ).find( function( one ) { return one.dataset.font === key } ) };

	check( 'E2. an install whose stylesheet could not be built is said as a failure and the screen is drawn from the view the answer holds: the family is among the installed, its row has no button, and the focus is on its card',
		w.said() === E('design_fonts_build') && card('inter') !== undefined && w.byTag( w.byClass( w.box(), 'design-fonts-row' )[0], 'button' ).length === 0 && w.doc.getElementById('design-fonts-title-inter').focused === true );
	check( 'E2. ...and the fonts of the panel are offered the family', [ 'font-title', 'font-text', 'font-button' ].every( function( key ) { return w.optionsOf( key ) === 'system-sans,system-serif,system-mono,inter,open-sans' } ) && w.optionsOf( 'font-mono' ) === 'system-mono,inter,system-sans,system-serif,open-sans' );

	// A delete that is done and whose stylesheet is not
	fire( w.button( card('inter'), W('installed/remove') ), 'click' );
	w.choose( W('installed/remove') );
	w.answer( 500, Object.assign( { error : 'the stylesheet of the brand could not be written', code : 'design_fonts_build', params : [], field : '' }, view( { installed : [ installed( 'open-sans', 'Open Sans' ) ], fonts : FONTS.concat( [ { key : 'open-sans', name : 'Open Sans', system : false, mono : false } ] ) } ) ) );

	check( 'E2. a delete whose stylesheet could not be built is said as a failure and the screen is drawn from the view the answer holds: the card is gone and the panel is offered the fonts that are left',
		w.said() === E('design_fonts_build') && card('inter') === undefined && card('open-sans') !== undefined && w.doc.getElementById('design-fonts-installed-title').focused === true
		&& [ 'font-title', 'font-text', 'font-button' ].every( function( key ) { return w.optionsOf( key ) === 'system-sans,system-serif,system-mono,open-sans' } ) && w.optionsOf( 'font-mono' ) === 'system-mono,system-sans,system-serif,open-sans' );
}

// --- F. the settings ----------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.show();
	w.answer( 200, view( { repository : { state : 'badkey', host : 'fonts.example.test', ownKey : true, settings : true }, installed : [ installed( 'inter', 'Inter' ) ] } ) );

	const link = w.doc.getElementById('design-fonts-settings');

	check( 'F. the settings stand in one place, the tab the workbench draws from the manifest: this tab leads there by its address and holds no field of them - no input, no text area, no form',
		link !== null && w.byTag( w.box(), 'input' ).length === 0 && w.byTag( w.box(), 'textarea' ).length === 0 && w.byTag( w.box(), 'form' ).length === 0 && /fontsUrl|fontsKey|features\/settings/.test( script ) === false );
	check( 'F. the script makes no request of its own: every one goes to the API of the workbench, to an action of the fonts', /\bfetch\s*\(|XMLHttpRequest|sendBeacon/.test( script ) === false && ( script.match( /Nino\.adminUi\.api\.call\(/g ) ?? [] ).length === 1 && ( script.match( /\bcall\( '(fonts[a-z-]*)'/g ) ?? [] ).length === 6 );
}

// --- H. the two lists ---------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.show();
	w.answer( 200, view( { installed : [ installed( 'open-sans', 'Open Sans', { version : '1.2' } ), installed( 'fraunces', 'Fraunces', { version : '0.9', faces : [ [ 600, 'normal', '600.woff2' ] ] } ) ], available : { fetched : 1794816000, stale : false, families : [ family( 'inter', 'Inter' ) ] } } ) );

	// The name of an installed family is set in the family itself, from its own files
	const titleOf = function( key ) { return w.doc.getElementById( 'design-fonts-title-'+ key ) };
	const face = function( family, weight, style ) { return w.faces.find( function( one ) { return one.family === family && one.descriptors.weight === weight && one.descriptors.style === style } ) };

	check( 'H. the name of an installed family is set in its own face, behind a system face that stands in while the file loads or where it is missing: the titles of the cards, and nothing else of the tab',
		/^"nino-design-open-sans", .*(system-ui|sans-serif)/.test( titleOf('open-sans').style.fontFamily ) === true && /^"nino-design-fraunces", /.test( titleOf('fraunces').style.fontFamily ) === true && /sans-serif$/.test( titleOf('open-sans').style.fontFamily ) === true
		&& w.byTag( w.box(), 'strong' ).every( function( node ) { return node.style.fontFamily === undefined } ));
	check( 'H. the face is handed to the page from the files of public/fonts/ of the family, one for each of its faces with its weight and style, under a name of its own that no font of the website has',
		w.faces.length === 3 + 1 && face( 'nino-design-open-sans', '400', 'normal' ) !== undefined && face( 'nino-design-open-sans', '700', 'normal' ) !== undefined && face( 'nino-design-open-sans', '400', 'italic' ) !== undefined && face( 'nino-design-fraunces', '600', 'normal' ) !== undefined
		&& face( 'nino-design-open-sans', '700', 'normal' ).source === 'url("/site/public/fonts/open-sans/700.woff2?v=1.2")' && face( 'nino-design-open-sans', '700', 'normal' ).descriptors.display === 'swap' );
	check( 'H. no file comes from another origin: every source is a path of the project', w.faces.length > 0 && w.faces.every( function( one ) { return /^url\("\/site\/public\/fonts\/[a-z0-9-]+\/[^"]+"\)$/.test( one.source ) === true } ) );

	// An axis of a weight is a range, and a family that stands there once is handed over once
	const axis = world();

	axis.show();
	axis.answer( 200, view( { installed : [ installed( 'inter-var', 'Inter', { faces : [ [ '100 900', 'normal', '100-900.woff2' ] ] } ) ] } ) );
	check( 'H. a file with the axis of the weight is a face of the range', axis.faces.length === 1 && axis.faces[0].descriptors.weight === '100 900' );
	const handed = axis.faces[0];

	axis.tab.showCurrent();
	axis.answer( 200, view( { installed : [ installed( 'inter-var', 'Inter', { faces : [ [ '100 900', 'normal', '100-900.woff2' ] ] } ) ] } ) );
	check( 'H. a screen that is shown once more hands over no face twice, and the face of a family that did not change stays the one object that was handed over', axis.faces.length === 1 && axis.faces[0] === handed );

	// A delete takes the faces of the family out of the page; an update takes the old ones out for the new ones
	axis.tab.showCurrent();
	axis.answer( 200, view( { installed : [ installed( 'inter-var', 'Inter', { version : '1.3', faces : [ [ '100 900', 'normal', '100-900.woff2' ], [ '100 900', 'italic', '100-900-italic.woff2' ] ] } ) ] } ) );
	check( 'H. a family that has other files than before has exactly those faces, and the earlier ones are gone', axis.faces.length === 2 && axis.faces.every( function( one ) { return /v=1\.3/.test( one.source ) === true } ) );
	const held = axis.faces.length;

	axis.tab.showCurrent();
	axis.answer( 200, view() );
	check( 'H. a family that is not installed any more has no face left on the page', held === 2 && axis.faces.length === 0 );

	// A page without the font API draws the same cards in the face of the system
	const plain = world();

	delete plain.h.box.FontFace;
	plain.show();
	plain.answer( 200, view( { installed : [ installed( 'inter-var', 'Inter' ) ] } ) );
	check( 'H. where the page has no font API the card is drawn all the same, and nothing is handed over', plain.byClass( plain.box(), 'design-fonts-card' ).length === 1 && plain.faces.length === 0 );
}

{
	const w = world();
	const families = [];

	for( let number = 1; number <= 30; number++ )
		families.push( family( 'family-'+ String( number ).padStart( 2, '0' ), 'Family '+ String( number ).padStart( 2, '0' ) ) );

	w.show();
	w.answer( 200, view( { available : { fetched : 1794816000, stale : false, families : families }, installed : [ installed( 'open-sans', 'Open Sans', { version : '1.2' } ), installed( 'fraunces', 'Fraunces', { version : '0.9', faces : [ [ 600, 'normal', '600.woff2' ] ] } ) ] } ) );

	const halves = w.byClass( w.box(), 'design-fonts-half' );
	const regions = w.byClass( w.box(), 'design-fonts-scroll' );
	const inside = function( region, node ) { return findAll( region, function( one ) { return one === node } ).length === 1 };
	const heading = function( half ) { return w.byTag( half, 'h3' )[0] };

	check( 'H. each half has one region of its own that scrolls, and the two are not the same', halves.length === 2 && regions.length === 2 && halves.every( function( half, at ) { return w.byClass( half, 'design-fonts-scroll' ).length === 1 && w.byClass( half, 'design-fonts-scroll' )[0] === regions[at] } ) );
	check( 'H. the region is a stop of the keyboard with the name of its half and a role, so that what has no control to stop at can be scrolled', regions.every( function( region, at ) { return region.tabIndex === 0 && region.attributes.role === 'region' && region.attributes['aria-label'] === W( at === 0 ? 'installed/title' : 'available/title' ) } ) );
	check( 'H. the title of a half stands outside its region, and so do the button that loads, the search, the category, the count and the pager: only the cards and the rows scroll',
		halves.every( function( half ) { return inside( regions[ halves.indexOf( half ) ], heading( half ) ) === false } )
		&& [ w.doc.getElementById('design-fonts-load'), w.doc.getElementById('design-fonts-search'), w.byTag( halves[1], 'select' )[0], w.byClass( halves[1], 'design-fonts-pager' )[0], w.byClass( halves[1], 'design-fonts-tools' )[0] ].every( function( node ) { return node !== undefined && node !== null && inside( regions[1], node ) === false && inside( halves[1], node ) === true } )
		&& w.byClass( regions[0], 'design-fonts-card' ).length === 2 && w.byClass( regions[1], 'design-fonts-row' ).length === 24 && w.byClass( regions[0], 'design-fonts-row' ).length === 0 );

	// The name of a family of the list is set as the hint of the workbench is, a strong with its class
	const names = w.byClass( w.box(), 'design-fonts-row-text' ).map( function( text ) { return text.children[0] } );

	check( 'H. the name of a family in the list of the repository is a strong of the class of the hints, and says the family', names.length === 24 && names.every( function( name ) { return name.tagName === 'STRONG' && name.className === 'nino-admin-hint' } ) && w.text( names[0] ) === 'Family 01' );

	// A list that is drawn once more - an install - stays where it was scrolled to; a page or a search starts at the top
	regions[0].scrollTop = 120;
	regions[1].scrollTop = 340;
	fire( w.button( halves[1], W('available/install') ), 'click' );
	w.answer( 200, Object.assign( { result : { slug : 'family-01', updated : false } }, view( { available : { fetched : 1794816000, stale : false, families : families.map( function( one ) { return Object.assign( {}, one, one.slug === 'family-01' ? { installed : '1.0' } : {} ) } ) },
		installed : [ installed( 'family-01', 'Family 01' ), installed( 'fraunces', 'Fraunces', { version : '0.9', faces : [ [ 600, 'normal', '600.woff2' ] ] } ), installed( 'open-sans', 'Open Sans', { version : '1.2' } ) ] } ) ) );

	const redrawn = w.byClass( w.box(), 'design-fonts-scroll' );

	check( 'H. a list that is drawn once more is scrolled to where it was: an install changes neither the place of the cards nor of the rows', redrawn.length === 2 && redrawn[0] !== regions[0] && redrawn[0].scrollTop === 120 && redrawn[1].scrollTop === 340 );
	check( 'H. ...and the focus that goes to the card of the family that was installed is in its region', redrawn[0].children.length === 1 && inside( redrawn[0], w.doc.getElementById('design-fonts-title-family-01') ) === true && w.doc.getElementById('design-fonts-title-family-01').focused === true );

	fire( w.button( w.box(), W('page/next') ), 'click' );
	check( 'H. the next page of the list starts at the top of its region', w.byClass( w.box(), 'design-fonts-scroll' )[1].scrollTop === 0 );
}

// --- K. the height of a half, where the two lists stand side by side ---------------------------------------------------------------

{
	// The root font size of the workbench, in px, as its stylesheet sets it on html: set further down, once the sheet is read
	let REM = NaN;

	// The declarations of a sheet by their selectors, the blocks of an at-rule nested: { head, decls, kids }
	const blocksOf = function( css ) {

		const root = { head : '', decls : {}, kids : [] };
		const stack = [ root ];
		let text = '';

		css = css.replace( /\/\*[\s\S]*?\*\//g, '' );

		for( const char of css ) {
			if( char === '{' ) {
				const block = { head : text.trim(), decls : {}, kids : [] };

				stack[stack.length - 1].kids.push( block );
				stack.push( block );
				text = '';
			}
			else if( char === '}' ) {
				stack.pop();
				text = '';
			}
			else if( char === ';' ) {
				const at = text.indexOf(':');

				if( at !== -1 )
					stack[stack.length - 1].decls[ text.slice( 0, at ).trim() ] = text.slice( at + 1 ).trim();

				text = '';
			}
			else
				text += char;
		}

		return root;
	};
	const flat = function( block, trail, into ) {

		block.kids.forEach( function( kid ) {
			if( Object.keys( kid.decls ).length > 0 )
				into.push( { trail : trail, selector : kid.head, decls : kid.decls } );

			flat( kid, trail.concat( [ kid.head ] ), into );
		} );

		return into;
	};

	// A length of the sheets in pixels: calc(), max(), min(), var() with its fallback, + - * /, px, rem, dvh and a number
	const lengthOf = function( source, vars, vh ) {

		let text = source.trim();

		for( let guard = 0; guard < 20 && text.indexOf('var(') !== -1; guard++ ) {
			text = text.replace( /var\(\s*(--[a-z0-9-]+)\s*(?:,\s*([^()]*|[^()]*\([^()]*\)[^()]*))?\)/, function( all, name, fallback ) {
				return vars[name] !== undefined ? '('+ vars[name]+ ')' : '('+ ( fallback ?? 'NaN' )+ ')';
			} );
		}

		const tokens = text.match( /[a-z]+\(|\)|,|[+*/-]|-?\d*\.?\d+[a-z]*|\(/g ) ?? [];
		let at = 0;

		const unit = function( token ) {
			const number = parseFloat( token );
			const name = token.replace( /^-?[\d.]+/, '' );

			return name === 'rem' ? number * REM : name === 'dvh' ? number * vh / 100 : name === 'px' || name === '' ? number : NaN;
		};
		const sum = function() {

			let value = product();

			while( tokens[at] === '+' || tokens[at] === '-' ) {
				const sign = tokens[at++];
				const next = product();

				value = sign === '+' ? value + next : value - next;
			}

			return value;
		};
		const product = function() {

			let value = atom();

			while( tokens[at] === '*' || tokens[at] === '/' ) {
				const sign = tokens[at++];
				const next = atom();

				value = sign === '*' ? value * next : value / next;
			}

			return value;
		};
		const atom = function() {

			const token = tokens[at++];

			if( token === '-' )
				return -atom();

			if( token === '(' || token === 'calc(' ) {
				const value = sum();

				at++;

				return value;
			}

			if( token === 'max(' || token === 'min(' ) {
				const list = [ sum() ];

				while( tokens[at] === ',' ) {
					at++;
					list.push( sum() );
				}

				at++;

				return token === 'max(' ? Math.max( ...list ) : Math.min( ...list );
			}

			return unit( token );
		};

		return sum();
	};

	const sheet = flat( blocksOf( fs.readFileSync( path.join( featureDir, 'assets/admin-fonts.css' ), 'utf8' ) ), [], [] );
	const kernel = fs.readFileSync( path.join( root, '_admin/assets/style.css' ), 'utf8' );
	const vars = {};

	kernel.replace( /(--nino-admin-[a-z0-9-]+)\s*:\s*([^;]+);/g, function( all, name, value ) { if( vars[name] === undefined ) vars[name] = value.trim(); return all } );

	// The workbench's own sheet: the root font size (html) and a line of the pane (the font size and the line height of body), each from a rule outside a query - in a layer
	// or none
	const ownRules = flat( blocksOf( kernel ), [], [] );
	const ownRule = function( selector, name ) {
		const rule = ownRules.find( function( one ) { return one.trail.every( function( head ) { return head.indexOf('@layer') === 0 } ) && one.selector === selector && one.decls[name] !== undefined } );

		return rule !== undefined ? rule.decls[name] : undefined;
	};

	REM = parseFloat( ownRule( 'html', 'font-size' ) ?? 'NaN' );

	const LINE = lengthOf( ownRule( 'body', 'font-size' ) ?? 'NaN', vars, 900 ) * parseFloat( ownRule( 'body', 'line-height' ) ?? 'NaN' );

	const inMedia = function( rule ) { return rule.trail.some( function( head ) { return head.indexOf('@media') === 0 } ) };
	const inContainer = function( rule ) { return rule.trail.some( function( head ) { return head.indexOf('@container') === 0 } ) };
	const rulesOf = function( ending ) { return sheet.filter( function( rule ) { return rule.selector.slice( -ending.length ) === ending } ) };

	// The frame that holds the line and the two halves: its height is the rule, in the container that holds the halves side by side and below 64rem inside the media query that makes the rail a bar
	const heights = rulesOf('.design-fonts-inner').filter( function( rule ) { return rule.decls.height !== undefined } );
	const wide = heights.find( function( rule ) { return inContainer( rule ) && inMedia( rule ) === false } );
	const narrow = heights.find( inMedia );
	const stacked = rulesOf('.design-fonts-half').find( function( rule ) { return rule.trail.length === 1 } );
	const inner = rulesOf('.design-fonts-half').find( function( rule ) { return inContainer( rule ) && inMedia( rule ) === false } );

	// The room the frame leaves below it in a window of the height vh: the window less the context bar, the space of the pane above it, the rail where it is a bar, the frame itself
	const left = function( rule, vh, rail ) {
		return vh - lengthOf( vars['--nino-admin-contextbar-height'], vars, vh ) - lengthOf( vars['--nino-admin-space-6'], vars, vh ) - rail - lengthOf( rule.decls.height, vars, vh );
	};
	// The room the pane keeps below its content: the room of a bar and the space-8, and below 64rem the space-7 (the workbench's own rules, 6036 of its sheet)
	const kept = function( space ) { return lengthOf( vars['--nino-admin-actionbar-height'], vars, 900 ) + lengthOf( vars[space], vars, 900 ) };

	check( 'K. the rules of the frame are found: the one beside another and the one below 64rem, and the halves one under the other', stacked !== undefined && wide !== undefined && narrow !== undefined && wide !== narrow );
	// The floor of a frame: the first length of its max(), a length that does not change with the window
	const floorOf = function( rule ) {
		const head = rule !== undefined ? /^max\(\s*([^,]+),/.exec( rule.decls.height ) : null;

		return head !== null && lengthOf( head[1], vars, 300 ) === lengthOf( head[1], vars, 3000 ) ? lengthOf( head[1], vars, 300 ) : NaN;
	};

	check( 'K. the root font size and a line of the pane are read from the workbench\'s stylesheet', REM > 0 && LINE > 0 );
	check( 'K. side by side the frame reaches down to the foot of the window - what it leaves below is at most a line of the pane - at the heights of a laptop, a desktop and a tall window',
		wide !== undefined && [ 700, 900, 1200 ].every( function( vh ) { return left( wide, vh, 0 ) >= 0 && left( wide, vh, 0 ) <= LINE } ) );
	// Where the rail is a bar the frame is the same frame less a room for the bar, one length at every height of the window. That the room is as high as the bar is drawn is
	// a measure of the browser
	const room = function( vh ) { return wide !== undefined && narrow !== undefined ? lengthOf( wide.decls.height, vars, vh ) - lengthOf( narrow.decls.height, vars, vh ) : NaN };
	check( 'K. ...and where the rail is a bar at the head of the page, the frame is that frame less one room for the bar, at every height of the window',
		room( 700 ) > 0 && [ 900, 1200 ].every( function( vh ) { return Math.abs( room( vh ) - room( 700 ) ) < 0.001 } ) );
	check( 'K. the frame is never lower than its floor, however short the window: a length of its own, the same side by side and where the rail is a bar',
		floorOf( wide ) > 0 && floorOf( narrow ) === floorOf( wide ) && lengthOf( wide.decls.height, vars, 300 ) === floorOf( wide ) && lengthOf( narrow.decls.height, vars, 300 ) === floorOf( narrow )
		&& lengthOf( wide.decls.height, vars, 1200 ) > floorOf( wide ) );
	check( 'K. the frame takes back the room the pane keeps below its content, the one of the workbench\'s wide pane and the one of its pane below 64rem: it does not stand out of the pane and make it scroll',
		wide !== undefined && narrow !== undefined && wide.decls['margin-block-end'] !== undefined && narrow.decls['margin-block-end'] !== undefined
		&& lengthOf( wide.decls['margin-block-end'], vars, 900 ) === -kept('--nino-admin-space-8') && lengthOf( narrow.decls['margin-block-end'], vars, 900 ) === -kept('--nino-admin-space-7') );
	check( 'K. one under the other, a half is lower than a short window, and in a tall window as high as a length of its own',
		stacked !== undefined && stacked.decls['max-height'] !== undefined && lengthOf( stacked.decls['max-height'], vars, 300 ) < 300
		&& lengthOf( stacked.decls['max-height'], vars, 2000 ) === lengthOf( stacked.decls['max-height'], vars, 3000 ) && lengthOf( stacked.decls['max-height'], vars, 2000 ) < 2000 );

	// What stands in the frame is the line that says what was done and the box of the halves, so that the line takes its height from the frame's and not from the window's: the halves are
	// what is left of it (a flex column that may shrink, and a half as high as its row at most)
	const w = world();
	const flexed = rulesOf('#design-fonts-box').find( function( rule ) { return inContainer( rule ) && inMedia( rule ) === false } );
	const cols = rulesOf('.design-fonts-cols').find( function( rule ) { return inContainer( rule ) && inMedia( rule ) === false } );

	w.show();
	w.answer( 200, view() );
	check( 'K. the line that says what was done and the box of the halves are the two children of the frame, which sits in the container that measures the tab',
		w.doc.getElementById('design-fonts-say').parentNode === w.doc.getElementById('design-fonts-box').parentNode && w.doc.getElementById('design-fonts-box').parentNode.className === 'design-fonts-inner' && w.doc.getElementById('design-fonts-box').parentNode.parentNode.className === 'design-fonts-frame'
		&& rulesOf('.design-fonts-frame').some( function( rule ) { return rule.decls.container === 'design-fonts / inline-size' } ) );
	check( 'K. ...and the halves are what the line leaves: the frame, the box and the columns are columns that may shrink, and a half is as high as its row at most',
		wide !== undefined && wide.decls.display === 'flex' && wide.decls['flex-direction'] === 'column' && flexed !== undefined && flexed.decls.display === 'flex' && flexed.decls['min-height'] === '0' && flexed.decls.flex === '1 1 auto'
		&& cols !== undefined && cols.decls['min-height'] === '0' && cols.decls.flex === '1 1 auto' && cols.decls['grid-template-rows'] === 'minmax( 0, 1fr )' && inner !== undefined && inner.decls['max-height'] === '100%' );

}

// --- I. the pictures of the names ---------------------------------------------------------------------------------------------

{
	const SPACE = 'http://www.w3.org/2000/svg';
	const SHAPE = function( change ) { return Object.assign( { width : 2136, ascent : 969, descent : 241, path : 'M0 0H500V-700H0Z' }, change ?? {} ) };
	const slugOf = function( number ) { return 'family-'+ String( number ).padStart( 2, '0' ) };
	const page = function( from, to ) { const slugs = []; for( let number = from; number <= to; number++ ) slugs.push( slugOf( number ) ); return slugs };
	const families = page( 1, 30 ).map( function( slug, at ) { return family( slug, 'Family '+ String( at + 1 ).padStart( 2, '0' ) ) } );
	const listed = function( change ) { return view( { available : Object.assign( { fetched : 1794816000, stale : false, previews : true, families : families }, change ?? {} ) } ) };
	const payload = function( w, at ) { return JSON.stringify( w.requests[at ?? 0].payload ) };

	/** A world with the list shown, the namespaces the script made its elements in noted, and what the tests ask of the rows */
	const pictured = function( change ) {

		const w = world();
		const made = w.doc.createElementNS;

		w.spaces = [];
		w.doc.createElementNS = function( space, tag ) { w.spaces.push( space+ ' '+ tag ); return made( space, tag ) };
		w.show();
		w.answer( 200, listed( change ) );
		w.row = function( slug ) { return w.byClass( w.box(), 'design-fonts-row' ).find( function( one ) { return one.dataset.slug === slug } ) };
		w.slugs = function() { return w.byClass( w.box(), 'design-fonts-row' ).map( function( one ) { return one.dataset.slug } ) };
		w.svgs = function( slug ) { return w.byClass( slug === undefined ? w.box() : w.row( slug ), 'design-fonts-preview' ) };
		w.previewRequests = function() { return w.requests.filter( function( one ) { return one.action === 'design/fonts-previews' } ) };
		w.press = function( label ) { fire( w.button( w.box(), W( label ) ), 'click' ) };
		w.type = function( value ) { const field = w.doc.getElementById('design-fonts-search'); field.value = value; fire( field, 'input' ) };

		return w;
	};

	const w = pictured();

	check( 'I. a list that says its names have pictures asks for those of the page that is shown when the list is drawn: the page holds twenty-four, the server draws twelve to a question, so two requests design/fonts-previews - the first twelve slugs in the order they stand, then the next twelve - and nothing else',
		w.requests.length === 2 && w.requests.every( function( one ) { return one.action === 'design/fonts-previews' } ) && payload( w, 0 ) === JSON.stringify( { slugs : page( 1, 12 ) } ) && payload( w, 1 ) === JSON.stringify( { slugs : page( 13, 24 ) } ) && w.slugs().join() === page( 1, 24 ).join() );
	check( 'I. until the answer is here the rows are as they were: no picture, and the name is the first thing of the text of the row, in its <strong>', w.svgs().length === 0 && w.row( slugOf(1) ).children[0].children[0].tagName === 'STRONG' );

	// The icons of the workbench are svg as well: what is noted is what the answer makes
	w.spaces.length = 0;
	w.answer( 200, { previews : { [slugOf(1)] : SHAPE(), [slugOf(3)] : SHAPE( { width : 1800, descent : 0, path : 'M5.5 0L9 -3.25Z' } ) } } );

	const one = w.svgs( slugOf(1) )[0];
	const three = w.svgs( slugOf(3) )[0];
	const text = w.row( slugOf(1) ).children[0];

	check( 'I. the answer puts a picture in the row of each family it names, above the name, and in no other: the first and the third have one, the second has none and is as it was',
		w.svgs().length === 2 && one !== undefined && three !== undefined && w.svgs( slugOf(2) ).length === 0 && text.children[0] === one && text.children[1].tagName === 'STRONG' && w.text( text.children[1] ) === 'Family 01'
		&& w.row( slugOf(2) ).children[0].children[0].tagName === 'STRONG' );
	check( 'I. the picture is an svg and its path made in the namespace of svg, with the class of the stylesheet, the viewBox from the numbers - 0, minus the ascent, the width, the ascent and the descent together - the way it is fitted, a role of img and the name of the family as its label; the outline is the d of its path',
		w.spaces.join() === [ SPACE+ ' svg', SPACE+ ' path', SPACE+ ' svg', SPACE+ ' path' ].join() && one.className === 'design-fonts-preview' && one.attributes.viewBox === '0 -969 2136 1210' && one.attributes.preserveAspectRatio === 'xMinYMid meet'
		&& one.attributes.role === 'img' && one.attributes['aria-label'] === 'Family 01' && one.children.length === 1 && one.children[0].tagName === 'PATH' && one.children[0].attributes.d === 'M0 0H500V-700H0Z'
		&& three.attributes.viewBox === '0 -969 1800 969' && three.attributes['aria-label'] === 'Family 03' && three.children[0].attributes.d === 'M5.5 0L9 -3.25Z' );
	check( 'I. its size is the stylesheet\'s alone: no style is written on the svg nor on its path, and the name stays text in the row',
		one.attributes.style === undefined && Object.keys( one.style ).join() === 'setProperty' && one.children[0].attributes.style === undefined && Object.keys( one.children[0].style ).join() === 'setProperty' && w.text( w.row( slugOf(1) ) ).indexOf( 'Family 01' ) !== -1 );

	// the second question of the page is answered for the families of its own twelve
	w.answer( 200, { previews : { [slugOf(13)] : SHAPE() } } );
	check( 'I. the answer to the second question is put in the rows of its twelve', w.svgs( slugOf(13) ).length === 1 && w.svgs().length === 3 && w.requests.length === 0 );

	// a page and back: a family is asked for once
	w.press('page/next');
	check( 'I. the next page asks for the six that are left and for no family that was asked for, and its rows are as the first were: no picture until the answer', w.previewRequests().length === 1 && payload( w ) === JSON.stringify( { slugs : page( 25, 30 ) } ) && w.svgs().length === 0 );
	w.answer( 200, { previews : { [slugOf(25)] : SHAPE() } } );
	check( 'I. ...and its answer is put in its rows', w.svgs( slugOf(25) ).length === 1 && w.svgs().length === 1 );

	w.press('page/previous');
	check( 'I. back on the first page its pictures stand at once and nothing is asked: what was answered is kept, and a family that has none is not asked for a second time - a family is asked for once, whatever the answer was',
		w.requests.length === 0 && w.svgs( slugOf(1) ).length === 1 && w.svgs( slugOf(3) ).length === 1 && w.svgs( slugOf(2) ).length === 0 && w.svgs().length === 3 );

	// a search asks for what it stands up and was not asked for
	w.type('family-1');
	check( 'I. a search that stands up families that were asked for asks nothing, and shows the pictures that were answered', w.requests.length === 0 && w.slugs().length === 10 && w.svgs( slugOf(13) ).length === 1 );
	w.type('');
	check( 'I. a search that is emptied shows the first page from what was kept, with no request', w.requests.length === 0 && w.slugs().join() === page( 1, 24 ).join() && w.svgs().length === 3 );

	// a search that stands up families that were not asked for asks for those alone
	const found = pictured();

	found.answer( 200, { previews : {} } );
	found.answer( 200, { previews : {} } );
	found.type('family-2');
	check( 'I. a search asks for the families it stands up that were not asked for - the five of the twenties that the first page did not hold, in the order they stand', found.previewRequests().length === 1 && payload( found ) === JSON.stringify( { slugs : page( 25, 29 ) } ) );
	found.type('family-2');
	check( 'I. ...and a key that changes nothing asks for nothing more', found.previewRequests().length === 1 );

	// the rows that have their picture when an answer comes keep the one they have
	const mixed = pictured();

	mixed.answer( 200, { previews : { [slugOf(12)] : SHAPE() } } );
	mixed.answer( 200, { previews : {} } );
	mixed.type('2');
	check( 'I. a search that stands up families with a picture and families that were not asked for asks for the latter alone', mixed.previewRequests().length === 1 && payload( mixed ) === JSON.stringify( { slugs : page( 25, 29 ) } ) && mixed.svgs( slugOf(12) ).length === 1 );
	mixed.answer( 200, { previews : { [slugOf(26)] : SHAPE() } } );
	check( 'I. ...and the answer that comes adds the picture of the family it brings and leaves the one a row has as it is: one picture in a row, never two', mixed.svgs( slugOf(26) ).length === 1 && mixed.svgs( slugOf(12) ).length === 1 && mixed.svgs().length === 2 );

	// a list that has no pictures asks for none, whatever is done with it
	const none = pictured( { previews : false } );

	none.press('page/next');
	none.type('family-2');
	check( 'I. a list that says it has no pictures asks for none - not when it is drawn, not on the next page, not for a search - and the rows are as before', none.requests.length === 0 && none.sent.every( function( one ) { return one.action !== 'design/fonts-previews' } ) && none.svgs().length === 0 && none.slugs().length > 0 );

	const silent = world();

	silent.show();
	silent.answer( 200, view( { available : { fetched : 1794816000, stale : false, families : families } } ) );
	check( 'I. a list that says nothing of pictures asks for none either', silent.requests.length === 0 && silent.byClass( silent.box(), 'design-fonts-row' ).length === 24 );

	// an answer that is no answer: the names stay as they are, nothing is said, and the same families are not asked for a second time
	const failed = pictured();

	failed.answer( 500, { error : 'a failure', code : 'design_fonts_unknown', params : [], field : '' } );
	failed.answer( 500, { error : 'a failure', code : 'design_fonts_unknown', params : [], field : '' } );
	check( 'I. a request that fails leaves the names as they are and says nothing: no picture, no line on the screen, no mark on a row', failed.svgs().length === 0 && failed.said() === '' && failed.byClass( failed.box(), 'nino-admin-error' ).length === 0 );
	failed.press('page/next');
	failed.answer( 200, { previews : {} } );
	failed.press('page/previous');
	check( 'I. ...and the families of the page that failed are not asked for a second time when it is back', failed.requests.length === 0 );

	const odd = pictured();

	odd.answer( 200, { previews : { [slugOf(1)] : 'x', [slugOf(2)] : null, [slugOf(3)] : SHAPE(), 'family-99' : SHAPE() } } );
	check( 'I. an answer draws a picture for what it names that was asked for and is an object - something else is none, and a slug that was not asked for is not drawn', odd.svgs().length === 1 && odd.svgs( slugOf(3) ).length === 1 );

	const empty = pictured();

	empty.answer( 200, { previews : [] } );
	empty.answer( 200, { previews : {} } );
	check( 'I. an empty answer, as a list or an object, draws nothing and is no failure', empty.svgs().length === 0 && empty.requests.length === 0 && empty.said() === '' );

	// a late answer: the rows that stand when it comes, and no others
	const late = pictured();
	const first = late.requests.shift();

	late.requests.shift();
	late.press('page/next');
	first.callback( { status : 200, responseJSON : { previews : { [slugOf(1)] : SHAPE(), [slugOf(25)] : SHAPE() } } } );
	check( 'I. an answer that comes when the page was turned draws into no row of the page that stands - what it brings for the first page, and what it brings for a family it was not asked for, are in no row of the second - and the question of the second page is still out', late.svgs().length === 0 && late.previewRequests().length === 1 );
	late.requests.shift();
	late.press('page/previous');
	check( 'I. ...and what it brought for the first page stands there when the first page is back, with no request', late.svgs( slugOf(1) ).length === 1 && late.svgs().length === 1 && late.requests.length === 0 );

	// the screen drawn once more while the question is out: the rows that stand then get the pictures
	const redrawn = pictured();
	const out = redrawn.requests.shift();

	redrawn.requests.shift();
	redrawn.tab.showCurrent();
	redrawn.answer( 200, listed() );
	check( 'I. the tab shown once more while the question is out draws the list over and asks nothing for the families that were asked for', redrawn.requests.length === 0 && redrawn.byClass( redrawn.box(), 'design-fonts-row' ).length === 24 );
	out.callback( { status : 200, responseJSON : { previews : { [slugOf(2)] : SHAPE() } } } );
	check( 'I. ...and the answer that comes after puts its picture in the row of the screen that stands, and not in the one that was drawn over', redrawn.svgs( slugOf(2) ).length === 1 && redrawn.svgs().length === 1 );

	// another list while the question is out: its answer is of no use, and the page is asked for of the list that stands
	const reload = pictured();
	const before = reload.requests.shift();

	reload.requests.shift();

	fire( reload.doc.getElementById('design-fonts-load'), 'click' );
	reload.answer( 200, Object.assign( { loaded : 30 }, listed( { fetched : 1794816999 } ) ) );
	check( 'I. a list that is loaded once more is a new list: the families of its page are asked for anew', reload.previewRequests().length === 2 && payload( reload, 0 ) === JSON.stringify( { slugs : page( 1, 12 ) } ) && payload( reload, 1 ) === JSON.stringify( { slugs : page( 13, 24 ) } ) );
	before.callback( { status : 200, responseJSON : { previews : { [slugOf(1)] : SHAPE( { path : 'M9 9Z' } ) } } } );
	check( 'I. ...and the answer to the question that was asked of the list before it is thrown away: no picture of it in a row', reload.svgs().length === 0 );
	reload.answer( 200, { previews : { [slugOf(1)] : SHAPE( { path : 'M1 1Z' } ) } } );
	check( 'I. ...and the answer for the list that stands is drawn', reload.svgs().length === 1 && reload.svgs( slugOf(1) )[0].children[0].attributes.d === 'M1 1Z' );
}

// --- G. the words -------------------------------------------------------------------------------------------------------------

{
	const wanted = new Set();
	const direct = /word\(\s*'([a-z-]+\/[a-z0-9-]+)'/g;
	const full = /'\/_admin\/(design\/fonts\/[a-z-]+\/[a-z0-9-]+|error\/design_fonts_[a-z_]+)'/g;
	let match;

	// What the script asks for by its name, and what the screens above asked for
	while( ( match = direct.exec( script ) ) !== null )
		wanted.add( '/_admin/design/fonts/'+ match[1] );

	while( ( match = full.exec( script ) ) !== null )
		wanted.add( '/_admin/'+ match[1] );

	asked.forEach( function( key ) { if( key.indexOf('/_admin/design/fonts/') === 0 || key.indexOf('/_admin/error/design_fonts_') === 0 ) wanted.add( key ) } );

	// What the script puts together: the sentence of a state of the repository, the name of a category, a role of the brand, why a family cannot be installed, and the tab
	[ 'off', 'internal', 'unsupported', 'badkey' ].forEach( function( state ) { wanted.add( '/_admin/design/fonts/available/'+ state ) } );
	[ 'all', 'sans', 'serif', 'display', 'handwriting', 'mono', 'other' ].forEach( function( category ) { wanted.add( '/_admin/design/fonts/category/'+ category ) } );
	[ 'font-title', 'font-text', 'font-button', 'font-mono' ].forEach( function( role ) { wanted.add( '/_admin/design/fonts/role/'+ role ) } );
	[ 'family', 'system' ].forEach( function( problem ) { wanted.add( '/_admin/design/fonts/available/problem-'+ problem ) } );
	[ 'msg/updated', 'msg/updated-used', 'available/from', 'available/from-own', 'tab/fonts' ].forEach( function( key ) { wanted.add( '/_admin/design/fonts/'+ key ) } );

	// What is put together is named whole above, and not by the first half of its name
	Array.from( wanted ).filter( function( key ) { return key.slice( -1 ) === '-' || key.slice( -1 ) === '/' } ).forEach( function( key ) { wanted.delete( key ) } );

	// The sentences of what the server refuses with are read by the screen of a failure: the code of the answer
	const codes = Object.keys( words.en ).filter( function( key ) { return key.indexOf('/_admin/error/design_fonts_') === 0 } );

	const missing = Array.from( wanted ).filter( function( key ) { return words.en[key] === undefined || words.de[key] === undefined } );
	const unread = Object.keys( words.en ).filter( function( key ) { return key.indexOf('/_admin/design/fonts/') === 0 && wanted.has( key ) === false } );

	check( 'G. every word the script asks for - '+ wanted.size+ ' of them - is a fill of the tab in both interface languages'+ ( missing.length === 0 ? '' : ': '+ missing.join() ), missing.length === 0 && wanted.size > 60 );
	check( 'G. no fill of the tab is left without a reader'+ ( unread.length === 0 ? '' : ': '+ unread.join() ), unread.length === 0 );
	check( 'G. the sentences of the failures of the fonts - '+ codes.length+ ' of them - are in both languages, with the same keys in both', codes.length === 21 && codes.every( function( key ) { return words.de[key] !== undefined } )
		&& Object.keys( words.en ).filter( function( key ) { return key.indexOf('design/fonts') !== -1 || key.indexOf('design_fonts_') !== -1 } ).join() === Object.keys( words.de ).filter( function( key ) { return key.indexOf('design/fonts') !== -1 || key.indexOf('design_fonts_') !== -1 } ).join() );
}

done();

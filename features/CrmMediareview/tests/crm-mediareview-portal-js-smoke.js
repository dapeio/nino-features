/**
 *	Nino features
 *	crm-mediareview-portal-js-smoke.js		What assets/portal.js of the package CrmMediareview does over the stand-in of the kernel's tests/harness.js, with the parts a page of the portal has: a click on the time of a comment takes the player there, the
 *																				field of the time says where the player is while a comment is written (and a player that plays is paused meanwhile), the button of a comment prepares the answer, the dialog of the approval is opened and
 *																				shut, and the form is sent with fetch - the thread, the sentence and the token come from the page of the answer, a version that was approved meanwhile reloads the page, and a post that failed is made the plain
 *																				way. Every event is taken at the document: the part under the player is put in its place a second time by CRM files when another version is chosen, and the script works on what is there then. What the stylesheet makes of it is seen
 *																				in a browser, not here.
 *
 *	Usage: node features/CrmMediareview/tests/crm-mediareview-portal-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmMediareview/tests/crm-mediareview-portal-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, element } = require( path.join( root, 'tests/harness.js' ) );

process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message ), false );
	process.exitCode = 1;
} );

const source = fs.readFileSync( path.join( __dirname, '../assets/portal.js' ), 'utf8' );

/**
 *	An element with a class, attributes and children
 */
function make( tag, className, attributes, children ) {

	const el = element( tag );
	el.className = className || '';
	Object.keys( attributes || {} ).forEach( function( name ) { el.setAttribute( name, attributes[name] ) } );

	if( attributes && 'value' in attributes )
		el.value = attributes.value;

	( children || [] ).forEach( function( child ) { el.appendChild( child ) } );
	el.focus = function() { el.focused = true; el.document.activeElement = el };

	return el;
}

/**
 *	The part a page has under the player of a file: the form, the thread, the sentence and the dialog
 */
function block( file, options ) {

	options = options || {};
	const media = make( 'audio', 'crm-fp__player', { 'data-mr-media' : '' } );
	media.currentTime = options.position === undefined ? 0 : options.position;
	media.paused = options.playing !== true;
	media.plays = 0;
	media.pauses = 0;
	media.play = function() { media.paused = false; media.plays++; return Promise.resolve() };
	media.pause = function() { media.paused = true; media.pauses++ };

	const at = make( 'input', 'crm-mr__at', { type : 'text', name : 'at', value : '' } );
	const parent = make( 'input', '', { type : 'hidden', name : 'parent', value : '' } );
	const token = make( 'input', '', { type : 'hidden', name : '_csrf', value : options.token || 'T1' } );
	const text = make( 'textarea', 'crm-mr__textarea', { name : 'text' } );
	const follow = make( 'input', 'crm-mr__follow-input', { type : 'checkbox', 'data-mr-follow' : '' } );
	follow.checked = true;
	const label = make( 'span', '', { 'data-mr-answering-label' : '' } );
	const line = make( 'p', 'crm-mr__answering', { 'data-mr-answering-line' : '' } );
	line.hidden = true;
	line.appendChild( label );
	const send = make( 'button', '', { type : 'submit' } );
	const form = make( 'form', 'crm-mr__form', { action : '/.crm/mediareview/comment', 'data-mr-form' : '', 'data-mr-answering' : 'Reply to %s' }, [ token, make( 'input', '', { type : 'hidden', name : 'file', value : file } ), parent, text, line, at, follow, send ] );
	form.submitted = 0;
	form.submit = function() { form.submitted++ };

	const who = make( 'strong', 'crm-mr__who' );
	who.textContent = options.who || 'Ann <b>';
	const timeLink = make( 'a', 'crm-mr__time', { href : '/f#t=12.5', 'data-mr-seek' : '' } );
	const reply = make( 'button', 'crm-mr__reply', { 'data-mr-reply' : '' } );
	const item = make( 'li', 'crm-mr__item', { 'data-mr-id' : 'c1', 'data-mr-at' : '12.5' }, [ who, timeLink, reply ] );
	const thread = make( 'div', 'crm-mr__thread', {}, [ make( 'ol', 'crm-mr__list', {}, [ item ] ) ] );
	const states = make( 'div', 'crm-mr__states' );

	const open = make( 'a', 'crm-mr-approve__open', { href : '/page?approve=x', 'data-mr-open' : '' } );
	const close = make( 'a', 'crm-mr-approve__cancel', { href : '/page', 'data-mr-close' : '' } );
	const dialog = make( 'dialog', 'crm-mr-approve__dialog', {}, [ close ] );
	dialog.shown = 0;
	dialog.closed = 0;

	if( options.modal !== false ) {
		dialog.showModal = function() { dialog.shown++ };
		dialog.close = function() { dialog.closed++ };
	}

	const approve = make( 'div', 'crm-mr-approve', { 'data-mr-approve' : '' }, [ open, dialog ] );
	const part = make( 'div', 'crm-mr', { 'data-mr-file' : file }, [ make( 'div', 'crm-mr__approve', {}, [ approve ] ), states, make( 'div', 'crm-mr__compose', {}, [ form ] ), thread ] );
	const pane = make( 'div', 'crm-fp__pane', {}, [ make( 'div', 'crm-fp__media', {}, [ media ] ), part ] );

	return { pane, part, media, at, parent, token, text, follow, label, line, send, form, who, timeLink, reply, item, thread, states, open, close, dialog, approve };
}

/**
 *	A page over a pane, the script run in it, and what it did
 */
function page( build, options ) {

	options = options || {};
	const main = make( 'main', '' );
	const listeners = {};
	const log = { fetched : [], reloaded : 0, href : null, classes : [] };
	const stand = {
		readyState : 'complete',
		activeElement : null,
		documentElement : make( 'html' ),
		addEventListener : function( name, fn ) { ( listeners[name] = listeners[name] || [] ).push( fn ) },
		querySelector : function( selector ) { return main.querySelector( selector ) },
		querySelectorAll : function( selector ) { return main.querySelectorAll( selector ) },
	};

	stand.documentElement.classList.add = function( name ) { log.classes.push( name ) };

	const Element = function() {};
	Object.defineProperty( Element, Symbol.hasInstance, { value : function( node ) { return node !== null && typeof node === 'object' && node.nodeType === 1 } } );

	const answers = [];
	const window = {
		fetch : function( address, init ) {
			log.fetched.push( { address, init } );
			const next = answers.shift();

			return next === undefined ? Promise.reject( new Error( 'no answer' ) ) : ( next instanceof Error ? Promise.reject( next ) : Promise.resolve( next ) );
		},
		FormData : function( form ) { this.form = form; this.fields = []; this.append = function( name, value ) { this.fields.push( [ name, value ] ) } },
		DOMParser : function() { this.parseFromString = function( html ) { return answers.parsed( html ) } },
		location : { href : '/page', reload : function() { log.reloaded++ } },
	};
	Object.defineProperty( window.location, 'href', { get : function() { return log.href === null ? '/page' : log.href }, set : function( value ) { log.href = value } } );

	const context = vm.createContext( { document : stand, window : window, Element : Element, console : console, Number : Number, String : String, Math : Math, Array : Array, Promise : Promise, RegExp : RegExp } );

	build( main ).forEach( function( node ) { main.appendChild( node ) } );

	( function walk( node ) {
		node.document = stand;
		node.children.forEach( walk );
	} )( main );

	vm.runInContext( source, context, { filename : 'portal.js' } );

	/**
	 *	Dispatch an event at the document the way a browser does: the target and the default that can be prevented
	 */
	const fire = function( name, target ) {

		const event = { type : name, target : target, defaultPrevented : false, preventDefault : function() { event.defaultPrevented = true } };
		( listeners[name] || [] ).forEach( function( fn ) { fn( event ) } );

		return event;
	};

	return { main, stand, log, answers, fire, window };
}

// A page the form was sent from: the answers the fetch gets, in the order the script asks
const settle = function() { return new Promise( function( resolve ) { setImmediate( resolve ) } ) };

( async function() {

	console.log( 'The script takes the document' );

	let a = block( 'aaa' );
	let p = page( function() { return [ a.pane ] } );
	check( 'the script marks the page as one that has it, so that the controls the stylesheet hides are shown', p.log.classes.indexOf( 'crm-mr-js' ) !== -1 );

	console.log( 'The time of a comment' );

	let clicked = p.fire( 'click', a.timeLink );
	check( 'a click on the time takes the player to that second, plays from it, and the link is not followed', a.media.currentTime === 12.5 && a.media.plays === 1 && clicked.defaultPrevented === true );
	a.item.setAttribute( 'data-mr-at', 'nonsense' );
	clicked = p.fire( 'click', a.timeLink );
	check( 'a second that is none moves nothing and the link is followed', a.media.currentTime === 12.5 && a.media.plays === 1 && clicked.defaultPrevented === false );
	a.item.setAttribute( 'data-mr-at', '-3' );
	clicked = p.fire( 'click', a.timeLink );
	check( 'a negative second moves nothing', a.media.currentTime === 12.5 && clicked.defaultPrevented === false );
	clicked = p.fire( 'click', a.who );
	check( 'a click elsewhere in the thread does nothing', a.media.plays === 1 && clicked.defaultPrevented === false );

	console.log( 'The field of the time' );

	a = block( 'bbb', { position : 65.37 } );
	p = page( function() { return [ a.pane ] } );
	p.fire( 'focusin', a.text );
	check( 'the field takes the position of the player where the switch is on: m:ss and the tenth of a second', a.at.value === '1:05.3' );
	a.media.currentTime = 70;
	p.fire( 'focusin', a.text );
	check( 'a whole second is written m:ss, without a tenth', a.at.value === '1:10' );
	a.at.value = '0:30';
	p.fire( 'input', a.at );
	check( 'a time that is typed is the person\'s own: the switch goes off', a.follow.checked === false );
	a.media.currentTime = 99;
	p.fire( 'focusin', a.text );
	check( 'with the switch off the field is not touched', a.at.value === '0:30' );
	a.follow.checked = true;
	p.fire( 'change', a.follow );
	check( 'the switch turned on once more writes the position at once', a.at.value === '1:39' );
	p.fire( 'input', a.text );
	check( 'what is typed in the comment is no time: the switch stays', a.follow.checked === true );

	a = block( 'ccc', { playing : true, position : 5 } );
	p = page( function() { return [ a.pane ] } );
	p.fire( 'focusin', a.text );
	check( 'a player that plays while the person writes is paused', a.media.paused === true && a.media.pauses === 1 );
	p.fire( 'focusout', a.text );
	check( 'and plays on when the person is done', a.media.paused === false && a.media.plays === 1 );
	p.fire( 'focusout', a.text );
	check( 'once: a second leaving of the field plays nothing', a.media.plays === 1 );
	a = block( 'ddd', { playing : false } );
	p = page( function() { return [ a.pane ] } );
	p.fire( 'focusin', a.text );
	p.fire( 'focusout', a.text );
	check( 'a player that did not play is left as it was', a.media.pauses === 0 && a.media.plays === 0 );

	console.log( 'The answer to a comment' );

	a = block( 'eee' );
	p = page( function() { return [ a.pane ] } );
	a.at.value = '0:10';
	p.fire( 'click', a.reply );
	check( 'the button prepares the answer: the id of the comment in the field, the line says who is answered - as text - and the time is not taken', a.parent.value === 'c1' && a.line.hidden === false && a.label.textContent === 'Reply to Ann <b>' && a.at.value === '' && a.follow.checked === false && a.text.focused === true );
	const cancelButton = make( 'button', '', { 'data-mr-cancel' : '' } );
	a.line.appendChild( cancelButton );
	cancelButton.document = p.stand;
	p.fire( 'click', cancelButton );
	check( 'giving it up empties the field, hides the line and turns the switch on once more', a.parent.value === '' && a.line.hidden === true && a.follow.checked === true );

	console.log( 'The dialog of the approval' );

	a = block( 'fff' );
	p = page( function() { return [ a.pane ] } );
	clicked = p.fire( 'click', a.open );
	check( 'the button opens the modal dialog and the link is not followed', a.dialog.shown === 1 && clicked.defaultPrevented === true );
	clicked = p.fire( 'click', a.close );
	check( 'the cancel closes it', a.dialog.closed === 1 && clicked.defaultPrevented === true );
	a = block( 'ggg', { modal : false } );
	p = page( function() { return [ a.pane ] } );
	clicked = p.fire( 'click', a.open );
	check( 'a browser without the modal dialog follows the link, which opens the dialog on the page', clicked.defaultPrevented === false && a.dialog.shown === 0 );

	console.log( 'The part is put in its place a second time' );

	a = block( 'hhh' );
	p = page( function() { return [ a.pane ] } );
	const fresh = block( 'iii', { position : 33 } );
	fresh.pane.document = p.stand;
	( function walk( node ) { node.document = p.stand; node.children.forEach( walk ) } )( fresh.pane );
	a.pane.replaceWith( fresh.pane );
	p.main.children[0] = fresh.pane;
	p.fire( 'click', fresh.timeLink );
	p.fire( 'focusin', fresh.text );
	p.fire( 'click', fresh.open );
	check( 'what CRM files puts in the pane when another version is chosen works at once: the time, the field, the dialog - and the old one is left alone', fresh.media.currentTime === 12.5 && fresh.at.value === '0:12.5' && fresh.dialog.shown === 1 && a.media.plays === 0 && a.dialog.shown === 0 );

	console.log( 'The form is sent with fetch' );

	const saved = function( thread, token ) {

		const next = block( 'jjj', { token : token } );
		next.thread.textContent = thread;
		next.states.textContent = 'saved';

		return next;
	};

	a = block( 'jjj', { token : 'OLD' } );
	p = page( function() { return [ a.pane ] } );
	let answer = saved( 'THREAD-NEW', 'NEW' );
	p.answers.parsed = function() { return { querySelectorAll : function() { return [ block( 'zzz' ).part, answer.part ] } } };
	p.answers.push( { ok : true, status : 200, url : '/page?review=jjj&review-state=sent', text : function() { return Promise.resolve( '<html>' ) } } );
	a.text.value = 'my comment';
	a.parent.value = 'c1';
	a.at.value = '0:09';
	let sent = p.fire( 'submit', a.form );
	check( 'the post is sent by the script and the form is not sent the plain way', sent.defaultPrevented === true && p.log.fetched.length === 1 && a.form.submitted === 0 );
	check( 'it goes to the address of the form with the cookies of the page, the fields of the form and the mark that the script sent it', p.log.fetched[0].address === '/.crm/mediareview/comment' && p.log.fetched[0].init.method === 'POST' && p.log.fetched[0].init.credentials === 'same-origin' && p.log.fetched[0].init.body.form === a.form && JSON.stringify( p.log.fetched[0].init.body.fields ) === '[["script","1"]]' );
	check( 'the button is off while the post is on its way', a.send.disabled === true );
	await settle();
	await settle();
	check( 'the thread and the sentence are the ones of the page the answer is - the block of this file, of whatever else the page holds', a.part.querySelector( '.crm-mr__thread' ).textContent === 'THREAD-NEW' && a.part.querySelector( '.crm-mr__states' ).textContent === 'saved' );
	check( 'the token is the one that page holds: a form that stood open past a login posts with it', a.token.value === 'NEW' );
	check( 'a comment that was saved empties the form - the text and the answer - and the field of the time says where the player is once more, and the button is on', a.text.value === '' && a.at.value === '0:00' && a.follow.checked === true && a.parent.value === '' && a.line.hidden === true && a.send.disabled === false );
	check( 'the player was not touched', a.media.plays === 0 && a.media.pauses === 0 && a.media.currentTime === 0 );

	a = block( 'kkk' );
	p = page( function() { return [ a.pane ] } );
	answer = saved( 'THREAD-LONG', 'T2' );
	answer.part.setAttribute( 'data-mr-file', 'kkk' );
	p.answers.parsed = function() { return { querySelectorAll : function() { return [ answer.part ] } } };
	p.answers.push( { ok : true, status : 200, url : '/page?review=kkk&review-state=long', text : function() { return Promise.resolve( '<html>' ) } } );
	a.text.value = 'too long';
	p.fire( 'submit', a.form );
	await settle();
	await settle();
	check( 'a comment that was not saved - the state says long - keeps what was typed and says why, and the focus is in the field', a.text.value === 'too long' && a.part.querySelector( '.crm-mr__states' ).textContent === 'saved' && a.text.focused === true && a.send.disabled === false );

	a = block( 'lll' );
	p = page( function() { return [ a.pane ] } );
	p.answers.push( { ok : false, status : 409, url : '/x', text : function() { return Promise.resolve( '' ) } } );
	p.fire( 'submit', a.form );
	await settle();
	await settle();
	check( 'a version that was approved while the form stood open is told by the page: it is loaded once more, and nothing is sent twice', p.log.reloaded === 1 && a.form.submitted === 0 );

	a = block( 'mmm' );
	p = page( function() { return [ a.pane ] } );
	p.answers.push( { ok : false, status : 500, url : '/x', text : function() { return Promise.resolve( '' ) } } );
	p.fire( 'submit', a.form );
	await settle();
	await settle();
	check( 'an answer that is an error is no saved comment: the form is posted the plain way, and the button is on once more', a.form.submitted === 1 && a.send.disabled === false );

	a = block( 'nnn' );
	p = page( function() { return [ a.pane ] } );
	p.answers.push( new Error( 'offline' ) );
	p.fire( 'submit', a.form );
	await settle();
	await settle();
	check( 'a post that did not get an answer is posted the plain way', a.form.submitted === 1 );

	a = block( 'ooo' );
	p = page( function() { return [ a.pane ] } );
	p.answers.parsed = function() { return { querySelectorAll : function() { return [] } } };
	p.answers.push( { ok : true, status : 200, url : '/elsewhere?x=1', text : function() { return Promise.resolve( '<html>' ) } } );
	p.fire( 'submit', a.form );
	await settle();
	await settle();
	check( 'an answer that is a page with no part of this file may have saved the comment: the page of the answer is shown, and the form is not posted a second time', a.form.submitted === 0 && p.log.href === '/elsewhere?x=1' );

	a = block( 'qqq' );
	p = page( function() { return [ a.pane ] } );
	const lost = make( 'div', '', { 'data-mr-lost' : '' } );
	lost.textContent = 'LIMIT-SENTENCE';
	p.answers.parsed = function() { return { querySelectorAll : function() { return [] }, querySelector : function( selector ) { return selector === '[data-mr-lost]' ? lost : null } } };
	p.answers.push( { ok : true, status : 200, url : '/portal/projects?review=qqq&review-state=limit', text : function() { return Promise.resolve( '<html>' ) } } );
	a.text.value = 'typed in vain';
	p.fire( 'submit', a.form );
	await settle();
	await settle();
	check( 'too many comments: the sentence of the list is put where the states are, the typed text stays, the page is not left and the button is on', a.part.querySelector( '.crm-mr__states' ).children[0] === lost && a.text.value === 'typed in vain' && p.log.href === null && a.form.submitted === 0 && a.send.disabled === false );

	a = block( 'ppp' );
	p = page( function() { return [ a.pane ] } );
	p.answers.push( new Error( 'offline' ) );
	p.fire( 'submit', a.form );
	const twice = p.fire( 'submit', a.form );
	check( 'a second submit while the first is on its way sends nothing', p.log.fetched.length === 1 && twice.defaultPrevented === true );
	await settle();
	await settle();

	const other = make( 'form', '', { action : '/elsewhere' } );
	other.document = p.stand;
	const left = p.fire( 'submit', other );
	check( 'the script takes no form but its own', left.defaultPrevented === false );

	done();
} )();

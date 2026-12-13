/**
 *	Nino features
 *	crm-exercises-portal-js-smoke.js		What assets/portal-exercises.js of the package CrmExercises does over the stand-in of the kernel's tests/harness.js, with the parts a page of the exercises of the portal has - the live region with the words, the list, the cards
 *																			with their forms, the days of the overview of the calendar. The form is sent with fetch (the same fields, the same token, and the mark that the script sent it) and the page changes for the answer of the server and for nothing before it:
 *																			an answer that says done or undone puts the state in the card, the line of the list, the button (its word, its icon, its tone and the field of the next state) and - in the calendar - the days (the sign and the sentence for a screen
 *																			reader), the focus stays on the button, and the live region says that it is saved; every other answer - too many tries, a day that does not fit, an exercise that is not there, a server that is not reached, an answer that is no answer
 *																			of the form - leaves the page as it was and says why in the card; a page that was open too long sends the form the plain way; a second click while the first is on its way sends nothing; every word the script shows is text. What the
 *																			stylesheet makes of it is seen in a browser, not here.
 *
 *	Usage: node features/CrmExercises/tests/crm-exercises-portal-js-smoke.js
 *	       NINO_ROOT=../nino node features/CrmExercises/tests/crm-exercises-portal-js-smoke.js
 */

'use strict';

/* global require, __dirname, process, setImmediate */

const fs = require('fs');
const path = require('path');
const vm = require('vm');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, element, findAll, markupWrites } = require( path.join( root, 'tests/harness.js' ) );

process.on( 'unhandledRejection', function( error ) {
	check( 'no promise of the script is left rejected: '+ String( error && error.message ), false );
	process.exitCode = 1;
} );

const source = fs.readFileSync( path.join( __dirname, '../assets/portal-exercises.js' ), 'utf8' );

/** The words of the page, as the live region carries them */
const WORDS = { 'data-ex-saved' : 'Gespeichert.', 'data-ex-limit' : 'Zu viele Versuche.', 'data-ex-invalid' : 'So nicht abzuhaken.', 'data-ex-missing' : 'Die Übung gibt es nicht mehr.', 'data-ex-failed' : 'Nicht gespeichert, der Server hat nicht geantwortet.' };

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

	return el;
}

/**
 *	The card of an assignment with its form: the badge in its head, a note a post left, the fields, the button with its two faces and the line for a refusal
 */
function card( id, options ) {

	options = options || {};
	const finished = options.done === true;
	const badge = make( 'span', 'crm-ex__done', { 'data-ex-badge' : '' } );
	badge.hidden = finished === false;
	const title = make( 'h3', 'crm-ex__title' );
	title.textContent = options.title || 'Scales';
	const note = make( 'p', 'crm-ex__note crm-note' );
	note.textContent = 'Old sentence';
	const fields = [
		make( 'input', '', { type : 'hidden', name : '_csrf', value : options.token || 'TOKEN' } ),
		make( 'input', '', { type : 'hidden', name : 'item', value : String( id ) } ),
		make( 'input', '', { type : 'hidden', name : 'day', value : options.day || '' } ),
		make( 'input', '', { type : 'hidden', name : 'on', value : finished === true ? '0' : '1' } ),
	];

	( options.back ? [ 'show', 'from', 'at' ] : [] ).forEach( function( name ) { fields.push( make( 'input', '', { type : 'hidden', name : name, value : options.back[name] } ) ) } );

	const open = make( 'span', 'crm-ex__mark', { 'data-ex-icon' : 'open' } );
	open.hidden = finished === true;
	const back = make( 'span', 'crm-ex__mark', { 'data-ex-icon' : 'done' } );
	back.hidden = finished === false;
	const label = make( 'span', '', { 'data-ex-label' : '' } );
	label.textContent = finished === true ? 'Markierung zurücknehmen' : 'Als erledigt markieren';
	const button = make( 'button', 'crm-btn '+ ( finished === true ? 'crm-btn--secondary' : 'crm-btn--primary' ), { type : 'submit', 'data-ex-button' : '', 'data-ex-word-open' : 'Als erledigt markieren', 'data-ex-word-done' : 'Markierung zurücknehmen' }, [ open, back, label ] );
	const text = make( 'span', '', { 'data-ex-problem-text' : '' } );
	const problem = make( 'p', 'crm-ex__problem crm-note', { role : 'alert', 'data-ex-problem' : '' }, [ text ] );
	problem.hidden = true;
	const form = make( 'form', 'crm-ex__form', { method : 'post', action : '/.crm/exercises/done', 'data-ex-form' : '' }, fields.concat( [ button, problem ] ) );
	form.submitted = 0;
	form.submit = function() { form.submitted++ };

	const article = make( 'article', 'crm-ex__card crm-card'+ ( finished === true ? ' crm-ex__card--done' : '' ), { id : 'exercise-'+ id, 'data-exercise-item' : String( id ) }, [ make( 'header', 'crm-ex__head', {}, [ title, badge ] ), note, form ] );

	return { article, form, button, badge, label, open, back, problem, text, note, on : fields[3], title, token : fields[0] };
}

/**
 *	The line of the list of an assignment
 */
function row( id, finished ) {

	const badge = make( 'span', 'crm-ex__done', { 'data-ex-badge' : '' } );
	badge.hidden = finished !== true;
	const li = make( 'li', 'crm-ex__row'+ ( finished === true ? ' crm-ex__row--done' : '' ), { 'data-exercise-row' : String( id ) }, [ make( 'a', 'crm-ex__link', { href : '/portal/exercises?item='+ id }, [ badge ] ) ] );

	return { li, badge };
}

/**
 *	A day of the overview of the calendar: its sentence for a screen reader with and without "all done", the sign, the number of what is ticked off and of what is done
 */
function day( date, check, finished ) {

	const said = make( 'span', 'crm-ex__sr', { 'data-ex-said' : date+ ', open', 'data-ex-said-all' : date+ ', all done' } );
	said.textContent = finished === check ? date+ ', all done' : date+ ', open';
	const sign = make( 'span', 'crm-ex__day-done', { 'data-ex-sign' : '' } );
	sign.hidden = finished !== check;
	const link = make( 'a', 'crm-ex__day-link', { href : '/portal/exercises?day='+ date, 'data-ex-day' : date, 'data-ex-check' : String( check ), 'data-ex-done' : String( finished ) }, [ said, sign ] );

	return { li : make( 'li', 'crm-ex__day', {}, [ link ] ), link, said, sign };
}

/**
 *	A page over parts, the script run in it, and what it did
 */
function page( build, options ) {

	options = options || {};
	const main = make( 'main', '' );
	const listeners = {};
	const log = { fetched : [] };
	const live = make( 'p', 'crm-ex__sr', Object.assign( { role : 'status', 'data-ex-live' : '' }, options.words || WORDS ) );
	const stand = {
		readyState : 'complete',
		documentElement : make( 'html' ),
		addEventListener : function( name, fn ) { ( listeners[name] = listeners[name] || [] ).push( fn ) },
		querySelector : function( selector ) { return main.querySelector( selector ) },
		querySelectorAll : function( selector ) { return main.querySelectorAll( selector ) },
	};

	const Element = function() {};
	Object.defineProperty( Element, Symbol.hasInstance, { value : function( node ) { return node !== null && typeof node === 'object' && node.nodeType === 1 } } );

	const answers = [];
	const window = {
		fetch : function( address, init ) {
			log.fetched.push( { address, init } );
			const next = answers.shift();

			return next === undefined ? Promise.reject( new Error( 'no answer' ) ) : ( next instanceof Error ? Promise.reject( next ) : Promise.resolve( next ) );
		},
		FormData : function( form ) {
			this.fields = findAll( form, function( node ) { return node.tagName === 'INPUT' } ).map( function( input ) { return [ input.getAttribute( 'name' ), input.value ] } );
			this.append = function( name, value ) { this.fields.push( [ name, value ] ) };
		},
	};

	if( options.fetch === false )
		delete window.fetch;

	const context = vm.createContext( { document : stand, window : window, Element : Element, console : console, Number : Number, String : String, Math : Math, Array : Array, Promise : Promise } );

	main.appendChild( live );
	build( main ).forEach( function( node ) { main.appendChild( node ) } );
	vm.runInContext( source, context, { filename : 'portal-exercises.js' } );

	/**
	 *	Dispatch an event at the document the way a browser does: the target and the default that can be prevented
	 */
	const fire = function( name, target ) {

		const event = { type : name, target : target, defaultPrevented : false, preventDefault : function() { event.defaultPrevented = true } };
		( listeners[name] || [] ).forEach( function( fn ) { fn( event ) } );

		return event;
	};

	return { main, stand, log, answers, fire, live, listeners };
}

/**	An answer of the server: its status and what the body says; a body that is no json where the data is undefined	*/
const reply = function( status, data ) {

	return { status : status, ok : status >= 200 && status < 300, json : function() { return data === undefined ? Promise.reject( new Error( 'no json' ) ) : Promise.resolve( data ) } };
};

/**	The answer to a form that marks an assignment, and to one that takes the mark back	*/
const marked = function( id ) { return reply( 200, { state : 'done', item : id, done : true } ) };
const unmarked = function( id ) { return reply( 200, { state : 'undone', item : id, done : false } ) };

const settle = function() { return new Promise( function( resolve ) { setImmediate( resolve ) } ) };

/**	Let the whole chain of an answer run: the answer, its body, the page that changes	*/
const answered = async function() { await settle(); await settle(); await settle() };

( async function() {

	console.log( 'The form is sent with fetch' );

	let a = card( 11 );
	const listed = row( 11, false );
	let p = page( function() { return [ make( 'ul', '', {}, [ listed.li ] ), a.article ] } );
	a.button.focus();
	p.answers.push( marked( 11 ) );
	let sent = p.fire( 'submit', a.form );
	check( 'the post is sent by the script and the form is not sent the plain way', sent.defaultPrevented === true && p.log.fetched.length === 1 && a.form.submitted === 0 );
	check( 'it goes to the address of the form with the cookies of the page, the fields of the form - the token among them - and the mark that the script sent it, and asks for json', p.log.fetched[0].address === '/.crm/exercises/done' && p.log.fetched[0].init.method === 'POST' && p.log.fetched[0].init.credentials === 'same-origin'
		&& JSON.stringify( p.log.fetched[0].init.body.fields ) === '[["_csrf","TOKEN"],["item","11"],["day",""],["on","1"],["script","1"]]' && p.log.fetched[0].init.headers.Accept === 'application/json' );
	check( 'nothing of the page changes before the server has answered: the card is not done, the button says what it said, the line of the list is open and the live region is empty', a.article.classList.contains( 'crm-ex__card--done' ) === false && a.label.textContent === 'Als erledigt markieren' && a.on.value === '1' && a.badge.hidden === true && listed.li.classList.contains( 'crm-ex__row--done' ) === false && listed.badge.hidden === true && p.live.textContent === '' );
	check( 'the form is marked as being sent', a.form.getAttribute( 'data-ex-sending' ) === '1' );
	await answered();
	check( 'the answer done puts the state in the card: the class, the badge in its head, and no sentence of an earlier post', a.article.classList.contains( 'crm-ex__card--done' ) === true && a.badge.hidden === false && a.note.hidden === true );
	check( 'the line of the list is done as well: its class and its badge', listed.li.classList.contains( 'crm-ex__row--done' ) === true && listed.badge.hidden === false );
	check( 'the button carries the other word, the other icon and the other tone, and the form asks for the other state next', a.label.textContent === 'Markierung zurücknehmen' && a.back.hidden === false && a.open.hidden === true && a.button.classList.contains( 'crm-btn--secondary' ) === true && a.button.classList.contains( 'crm-btn--primary' ) === false && a.on.value === '0' );
	check( 'the focus is on the button where it was, which is the same button, in the page and not off', a.button.focused === true && a.button.disabled === false && a.button.isConnected === true && a.form.hasAttribute( 'data-ex-sending' ) === false );
	check( 'the live region says that it is saved', p.live.textContent === 'Gespeichert.' );

	p.answers.push( unmarked( 11 ) );
	p.fire( 'submit', a.form );
	check( 'the next post asks for the other state: on is 0', JSON.stringify( p.log.fetched[1].init.body.fields.filter( function( field ) { return field[0] === 'on' } ) ) === '[["on","0"]]' );
	await answered();
	check( 'the answer undone takes it all back: the card, the badge, the line of the list, the word, the icon, the tone and the field', a.article.classList.contains( 'crm-ex__card--done' ) === false && a.badge.hidden === true && listed.li.classList.contains( 'crm-ex__row--done' ) === false && listed.badge.hidden === true
		&& a.label.textContent === 'Als erledigt markieren' && a.open.hidden === false && a.back.hidden === true && a.button.classList.contains( 'crm-btn--primary' ) === true && a.button.classList.contains( 'crm-btn--secondary' ) === false && a.on.value === '1' && a.button.focused === true );

	console.log( 'The cards are told apart' );

	a = card( 21 );
	const other = card( 22, { title : 'Arpeggios' } );
	const otherRow = row( 22, false );
	const firstRow = row( 21, false );
	p = page( function() { return [ make( 'ul', '', {}, [ firstRow.li, otherRow.li ] ), a.article, other.article ] } );
	p.answers.push( marked( 21 ) );
	p.fire( 'submit', a.form );
	await answered();
	check( 'the answer for one assignment changes its card and its line and no other: the card and the line of the second are as they were', a.article.classList.contains( 'crm-ex__card--done' ) === true && firstRow.li.classList.contains( 'crm-ex__row--done' ) === true && other.article.classList.contains( 'crm-ex__card--done' ) === false && otherRow.li.classList.contains( 'crm-ex__row--done' ) === false && other.on.value === '1' && other.label.textContent === 'Als erledigt markieren' );

	console.log( 'What the server does not confirm is not shown' );

	const refused = async function( label, answer, sentence ) {

		const c = card( 31 );
		const r = row( 31, false );
		const q = page( function() { return [ make( 'ul', '', {}, [ r.li ] ), c.article ] } );
		c.button.focus();
		q.answers.push( answer );
		q.fire( 'submit', c.form );
		await answered();
		check( label+ ': nothing is shown as done - the card, the badge, the line, the button and the field are as they were', c.article.classList.contains( 'crm-ex__card--done' ) === false && c.badge.hidden === true && r.li.classList.contains( 'crm-ex__row--done' ) === false && r.badge.hidden === true && c.label.textContent === 'Als erledigt markieren' && c.on.value === '1' && c.open.hidden === false && c.back.hidden === true );
		check( label+ ': the card says why, as the page says it, and the live region does not say that it is saved', c.problem.hidden === false && c.text.textContent === sentence && q.live.textContent !== 'Gespeichert.' );
		check( label+ ': the form is free and posts a second time, with the focus where it was', c.form.hasAttribute( 'data-ex-sending' ) === false && c.form.submitted === 0 && c.button.focused === true && c.button.disabled === false );
		q.answers.push( marked( 31 ) );
		q.fire( 'submit', c.form );
		await answered();
		check( label+ ': and what the server says the next time is what the page shows - the sentence is gone', q.log.fetched.length === 2 && c.article.classList.contains( 'crm-ex__card--done' ) === true && c.problem.hidden === true );
	};

	await refused( 'too many tries', reply( 429, { error : 'x', code : 'crm_exercises_limit' } ), WORDS['data-ex-limit'] );
	await refused( 'a day that does not fit', reply( 409, { error : 'x', code : 'crm_exercises_day' } ), WORDS['data-ex-invalid'] );
	await refused( 'a value of on that is none', reply( 400, { error : 'x', code : 'crm_exercises_on' } ), WORDS['data-ex-invalid'] );
	await refused( 'an exercise that is not there (404)', reply( 404, undefined ), WORDS['data-ex-missing'] );
	await refused( 'a server that is busy (503)', reply( 503, undefined ), WORDS['data-ex-failed'] );
	await refused( 'an error of the server (500 with json)', reply( 500, { error : 'x' } ), WORDS['data-ex-failed'] );
	await refused( 'a network that does not answer', new Error( 'offline' ), WORDS['data-ex-failed'] );
	await refused( 'an answer that is a page and no json (a redirect to a login)', reply( 200, undefined ), WORDS['data-ex-failed'] );
	await refused( 'an answer that names another assignment', reply( 200, { state : 'done', item : 99, done : true } ), WORDS['data-ex-failed'] );
	await refused( 'an answer that says done and not done at once', reply( 200, { state : 'done', item : 31, done : false } ), WORDS['data-ex-failed'] );
	await refused( 'an answer with a state that is none', reply( 200, { state : 'maybe', item : 31, done : true } ), WORDS['data-ex-failed'] );
	await refused( 'a valid body with the status 201', reply( 201, { state : 'done', item : 31, done : true } ), WORDS['data-ex-failed'] );
	await refused( 'a valid body with the status 409', reply( 409, { state : 'done', item : 31, done : true } ), WORDS['data-ex-failed'] );
	await refused( 'a valid body of undone with the status 202', reply( 202, { state : 'undone', item : 31, done : false } ), WORDS['data-ex-failed'] );
	await refused( 'an answer that is no object', reply( 200, 'done' ), WORDS['data-ex-failed'] );
	await refused( 'a 409 that is no code of the form', reply( 409, { error : 'x', code : 'something_else' } ), WORDS['data-ex-failed'] );

	console.log( 'A page that was open too long' );

	a = card( 41 );
	p = page( function() { return [ a.article ] } );
	p.answers.push( reply( 409, { error : 'x', code : 'crm_exercises_expired' } ) );
	p.fire( 'submit', a.form );
	await answered();
	check( 'the token was refused: the form is sent the plain way, once - which loads the page with a token that is good and says so - and the page was not changed', a.form.submitted === 1 && a.article.classList.contains( 'crm-ex__card--done' ) === false && a.label.textContent === 'Als erledigt markieren' && a.on.value === '1' && a.problem.hidden === true && p.live.textContent === '' );

	console.log( 'A second click' );

	a = card( 51 );
	p = page( function() { return [ a.article ] } );
	p.answers.push( marked( 51 ) );
	p.fire( 'submit', a.form );
	const twice = p.fire( 'submit', a.form );
	const thrice = p.fire( 'submit', a.form );
	check( 'a second and a third submit while the first is on its way send nothing, and the form is not posted the plain way either', p.log.fetched.length === 1 && twice.defaultPrevented === true && thrice.defaultPrevented === true && a.form.submitted === 0 );
	await answered();
	check( 'the one request is the one that is shown: the card is done', a.article.classList.contains( 'crm-ex__card--done' ) === true );
	p.answers.push( unmarked( 51 ) );
	p.fire( 'submit', a.form );
	check( 'when the first is answered the next goes out', p.log.fetched.length === 2 );
	await answered();

	console.log( 'The sentences of an earlier answer' );

	a = card( 61 );
	p = page( function() { return [ a.article ] } );
	p.answers.push( reply( 429, { error : 'x', code : 'crm_exercises_limit' } ) );
	p.fire( 'submit', a.form );
	check( 'a new post takes the sentence a post left on the page out of the card as soon as it is sent', a.note.hidden === true );
	await answered();
	check( 'the sentence of a refusal stands', a.problem.hidden === false );
	p.answers.push( marked( 61 ) );
	p.fire( 'submit', a.form );
	check( 'and a new post takes that out, too, as soon as it is sent', a.problem.hidden === true );
	await answered();

	console.log( 'The days of the calendar' );

	// Three assignments to tick off on the 16th: one with no day (done on every day), two with the day of the 16th; the 15th has the first only
	const sixteenth = day( '2026-12-16', 3, 1 );
	const fifteenth = day( '2026-12-15', 1, 0 );
	const none = make( 'li', 'crm-ex__day', {}, [ make( 'span', 'crm-ex__day-link' ) ] );
	const scales = card( 71, { day : '', back : { show : 'week', from : '2026-12-14', at : '2026-12-16' } } );
	const rhythm = card( 72, { day : '2026-12-16', done : true, back : { show : 'week', from : '2026-12-14', at : '2026-12-16' } } );
	const warm = card( 73, { day : '2026-12-16', back : { show : 'week', from : '2026-12-14', at : '2026-12-16' } } );
	p = page( function() { return [ make( 'ol', '', {}, [ fifteenth.li, sixteenth.li, none ] ), scales.article, rhythm.article, warm.article ] } );
	p.answers.push( marked( 73 ) );
	p.fire( 'submit', warm.form );
	await answered();
	check( 'the mark of an assignment with a day moves its day and no other: the 16th has 2 of 3, no sign, the sentence is the open one - the 15th is as it was', sixteenth.link.getAttribute( 'data-ex-done' ) === '2' && sixteenth.sign.hidden === true && sixteenth.said.textContent === '2026-12-16, open' && fifteenth.link.getAttribute( 'data-ex-done' ) === '0' && fifteenth.sign.hidden === true );
	check( 'the fields of the post are those of the form, the back fields among them', JSON.stringify( p.log.fetched[0].init.body.fields.filter( function( field ) { return [ 'day', 'show', 'from', 'at' ].indexOf( field[0] ) !== -1 } ) ) === '[["day","2026-12-16"],["show","week"],["from","2026-12-14"],["at","2026-12-16"]]' );
	p.answers.push( marked( 71 ) );
	p.fire( 'submit', scales.form );
	await answered();
	check( 'the mark of an assignment with no day is a mark of every day: the 16th has 3 of 3 - the sign and the sentence "all done" - and the 15th, which has only that one, has 1 of 1 and the sign too', sixteenth.link.getAttribute( 'data-ex-done' ) === '3' && sixteenth.sign.hidden === false && sixteenth.said.textContent === '2026-12-16, all done' && fifteenth.link.getAttribute( 'data-ex-done' ) === '1' && fifteenth.sign.hidden === false && fifteenth.said.textContent === '2026-12-15, all done' );
	check( 'a day of no plan, which has no count, is left alone', none.children[0].hidden === false && none.children[0].getAttribute( 'data-ex-done' ) === null );
	p.answers.push( unmarked( 72 ) );
	p.fire( 'submit', rhythm.form );
	await answered();
	check( 'taking a mark back takes the sign away and says "open" once more: the 16th has 2 of 3, the 15th still its one', sixteenth.link.getAttribute( 'data-ex-done' ) === '2' && sixteenth.sign.hidden === true && sixteenth.said.textContent === '2026-12-16, open' && fifteenth.sign.hidden === false && rhythm.article.classList.contains( 'crm-ex__card--done' ) === false );
	p.answers.push( unmarked( 71 ) );
	p.fire( 'submit', scales.form );
	await answered();
	check( 'the mark of the assignment with no day taken back is taken back on every day: the 15th has 0 of 1 and no sign, the 16th 1 of 3', fifteenth.link.getAttribute( 'data-ex-done' ) === '0' && fifteenth.sign.hidden === true && fifteenth.said.textContent === '2026-12-15, open' && sixteenth.link.getAttribute( 'data-ex-done' ) === '1' );

	// An answer that says what the page shows already changes no count: the mark that stands is not counted a second time
	check( 'the 16th has 1 of 3, which is Warm up, and the card of it is done', sixteenth.link.getAttribute( 'data-ex-done' ) === '1' && warm.article.classList.contains( 'crm-ex__card--done' ) === true );
	p.answers.push( marked( 73 ) );
	p.fire( 'submit', warm.form );
	await answered();
	check( 'the server says done for a card that is shown as done: the count of the day is the one it was, and so is the card', sixteenth.link.getAttribute( 'data-ex-done' ) === '1' && warm.article.classList.contains( 'crm-ex__card--done' ) === true && warm.on.value === '0' );

	console.log( 'Every word is text' );

	const bold = '<b>Nein</b> [[x]] {y}';
	a = card( 81 );
	p = page( function() { return [ a.article ] }, { words : Object.assign( {}, WORDS, { 'data-ex-failed' : bold, 'data-ex-saved' : '<i>Saved</i>' } ) } );
	p.answers.push( reply( 500, undefined ) );
	p.fire( 'submit', a.form );
	await answered();
	check( 'a sentence with markup in it is the characters it is, in the card', a.text.textContent === bold );
	p.answers.push( marked( 81 ) );
	p.fire( 'submit', a.form );
	await answered();
	check( '...and in the live region, and no markup was written by the script', p.live.textContent === '<i>Saved</i>' && markupWrites.length === 0 );

	console.log( 'What the script leaves alone' );

	a = card( 91 );
	p = page( function() { return [ a.article ] }, { fetch : false } );
	sent = p.fire( 'submit', a.form );
	check( 'a browser without fetch posts the form as it always did', sent.defaultPrevented === false && p.log.fetched.length === 0 );

	a = card( 92 );
	p = page( function() { return [ a.article ] } );
	const foreign = make( 'form', '', { action : '/elsewhere', method : 'post' } );
	const left = p.fire( 'submit', foreign );
	check( 'the script takes no form but its own', left.defaultPrevented === false && p.log.fetched.length === 0 );

	a = card( 93 );
	p = page( function() { return [ a.article ] } );
	a.article.removeChild( a.form );
	p.answers.push( marked( 93 ) );
	const plain = p.fire( 'submit', a.title );
	check( 'a submit whose target is no form of the page does nothing', plain.defaultPrevented === false && p.log.fetched.length === 0 );

	a = card( 94 );
	p = page( function() { return [ a.article ] }, { words : {} } );
	p.answers.push( reply( 500, undefined ) );
	p.fire( 'submit', a.form );
	await answered();
	check( 'a page whose words are empty shows no sentence and does not throw: the form is free', a.form.hasAttribute( 'data-ex-sending' ) === false );

	done();
} )();

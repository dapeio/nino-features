/**
 *	Nino features
 *	theme-panel-js-smoke.js		What the script of the panel Theme does over the kernel's stand-in of a page and the real Nino.adminUi, with the real
 *														shell's mode and policy:
 *
 *														A. the screen: the states, newest first, each with what it was for and which theme it holds; a state of the values alone
 *														   has no way to put it back and none to keep; one that was not finished says so; a project with no state says so
 *														B. the question before a hard change: what it asks, its two ticks - the colours, fonts and sizes of the state, not ticked,
 *														   and the maintenance mode, ticked and only for an account that may switch it - and what is sent
 *														C. the weight of every question: putting a state back and deleting are destructive (the danger button, the focus on Cancel; the note that
 *														   visitors see the change at once follows the maintenance tick), keeping asks only where the key is taken - Replace or Keep both -
 *														   and says the date of both
 *														D. what the answers do: the sentences of what did not happen as asked, the workbench told the mode (by the call of the panel Maintenance where
 *														   it is there, else by the mode), a failure drawn anew whatever it was, with the mode and the state it carries, the words of a refusal
 *														E. the button that ends the maintenance mode, shown while it is on, and only to an account that may
 *														G. the bare panel: it offers the conversion where the answer says it is there; its question names what is replaced, what stays and what to
 *														   look at, has the maintenance tick and no tick of the design; what it sends; what its answer and its refusals say
 *														F. every key the script asked for is a fill of both languages and the languages have the same keys under the panel
 *
 *														The helpers - check(), done(), findAll(), fire(), element() and load() - are those of tests/harness.js of the checkout, three
 *														levels up or the one NINO_ROOT names. theme-smoke.php runs this where node is on the path.
 *
 *	Usage: node features/Theme/tests/theme-panel-js-smoke.js
 *	       NINO_ROOT=../nino node features/Theme/tests/theme-panel-js-smoke.js
 */

'use strict';

/* global require, __dirname, process */

const fs = require('fs');
const path = require('path');

const root = fs.realpathSync( process.env.NINO_ROOT || path.join( __dirname, '../../..' ) );
const { check, done, fills, load, element, findAll, fire, adminPage } = require( path.join( root, 'tests/harness.js' ) );

const featureDir = path.join( __dirname, '..' );
const relative = path.relative( root, path.join( featureDir, 'assets/admin.js' ) );
const words = { en : fills( path.relative( root, path.join( featureDir, 'text/en_US.php' ) ) ), de : fills( path.relative( root, path.join( featureDir, 'text/de_DE.php' ) ) ) };
const workbench = Object.assign( fills('_admin/text/en_US.php'), fills('_admin/Nino/Modules/Backups/text/en_US.php') );
const copy = function( value ) { return JSON.parse( JSON.stringify( value ) ) };

// The keys the script asked for while the suites ran
const asked = new Set();

const REPORT = { built : 1700000000, problem : null, brand : null, foreign : false, resting : [], dropped : [], absent : [], skipped : [], rejected : [], more : { resting : 0, dropped : 0, absent : 0, skipped : 0, rejected : 0 } };
const THEME = { key : 'probe', name : 'Probe', version : '1.0.0', license : '', description : '', source : null };

const state = function( id, extra ) {
	return Object.assign( { id : id, time : 1700000100, occasion : 'activate', detail : 'other', key : 'older', name : 'Older', version : '2.1.0', account : 'a@example.com', unfinished : false, whole : true }, extra ?? {} );
};

const STATES = function( mode ) {
	return {
		states : [ state( '20231114221500-3', { time : 1700000300 } ), state( '20231114221000-2', { time : 1700000200, occasion : 'restore', detail : '20231114220000-1', unfinished : true } ), state( '20231114220000-1', { time : 1700000100, key : '', name : '', version : '', whole : false } ) ],
		keep : 10, stamp : 'stamp-1', mode : mode ?? { on : false, may : true },
	};
};

/** The script in the workbench of a page of its own: the real blocks and shell over one document - the requests held until a test answers them */
function world( shellMode ) {

	const h = adminPage( { theme : [] } );
	const mount = element('div');
	const requests = [];
	const toasts = [];
	const levels = [];
	const told = [];
	const wrap = h.doc.getElementById( 'admin-page-wrap' );

	mount.id = 'theme-list';
	h.page.appendChild( mount );

	const panes = {};
	const known = h.doc.getElementById;

	h.doc.getElementById = function( id ) { return /^admin-(content|tab)-/.test( id ) === true ? ( panes[id] = panes[id] ?? element('div') ) : known( id ) };

	h.Nino.content.getText = function( key ) {
		asked.add( key );
		return words.en[key] ?? workbench[key] ?? '';
	};
	h.Nino.http = { sendRequest : function( uri, method, callback, data ) { requests.push( { action : data.action, payload : JSON.parse( data.data ), callback : callback } ) } };
	h.Nino.dir = '/site';
	h.ui.say = function( text ) { toasts.push( text ) };
	Object.defineProperty( h.dirty, 'entries', { get : function() { return h.dirty._entries }, configurable : true } );

	// The mode of the shell is the real one; a site that is live asks before what is big, and the weight of what is asked is kept
	if( wrap.dataset === undefined )
		wrap.dataset = {};

	wrap.dataset.mode = shellMode ?? 'production';

	const policy = h.admin.mode.policy;
	const maintenance = h.admin.mode.maintenance;

	h.admin.mode.policy = function( level ) { levels.push( level ); return policy( level ) };
	h.admin.mode.maintenance = function( on ) { told.push( on ); maintenance( on ) };

	h.router.start();
	load( relative, h.context );

	const w = {
		h : h, mount : mount, requests : requests, toasts : toasts, levels : levels, told : told,
		answer : function( status, body ) {
			const request = requests.shift();
			request.callback( { status : status, responseJSON : body } );
			return request;
		},
		// The screen is asked for and drawn, and the list of the states with it
		open : function( states, theme, report ) {
			h.show( 'theme' );
			h.router.set( 'theme', [] );
			h.admin.theme.showCurrent();
			w.answer( 200, { theme : theme === undefined ? THEME : theme, report : copy( report ?? REPORT ) } );

			if( requests.length > 0 )
				w.answer( 200, copy( states ?? STATES() ) );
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
// The Delete buttons of a root: the title of each is the word, the aria-label also names the state by its time
const drops = function( root ) { return buttons( root ).filter( function( button ) { return button.title === DELETE } ) };
const ticks = function( root ) { return findAll( root, function( node ) { return node.tagName === 'INPUT' && node.type === 'checkbox' } ) };
const T = function( key ) { return words.en['/_admin/theme/'+ key] ?? workbench['/_admin/'+ key] };
// The words of the workbench the buttons of the panel say
const RESTORE = T('common/label/restore');
const DELETE = T('common/label/delete');
const CANCEL = T('common/label/cancel');

check( 'the workbench has the words Restore, Delete and Cancel, none of them empty and no two the same', [ RESTORE, DELETE, CANCEL ].every( function( word ) { return typeof word === 'string' && word !== '' } ) && new Set( [ RESTORE, DELETE, CANCEL ] ).size === 3 );

// The row of a state: the element that holds the button that was named and the time of the state
const rowsOf = function( w ) { return findAll( w.mount, function( node ) { return node.tagName === 'LI' } ) };

// --- A. the screen ------------------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open();

	const rows = rowsOf( w );

	const at = function( time ) { return w.h.ui.dateText( new Date( time * 1000 ) ) };

	check( 'the three states are rows, the youngest first, each with the time it was taken', rows.length === 3 && text( rows[0] ).indexOf( at( 1700000300 ) ) !== -1 && text( rows[1] ).indexOf( at( 1700000200 ) ) !== -1 && text( rows[2] ).indexOf( at( 1700000100 ) ) !== -1 );
	check( 'what a restore was for is a date, never the name of a state: the 14 digits of the name are read as the time in UTC', text( rows[1] ).indexOf( at( Date.UTC( 2023, 10, 14, 22, 0, 0 ) / 1000 ) ) !== -1 && text( rows[1] ).indexOf( '20231114220000' ) === -1 );
	check( 'a state of a theme says what it was for, and which theme it holds, with its version', text( rows[0] ).indexOf( 'Older 2.1.0' ) !== -1 && text( rows[0] ).indexOf( 'other' ) !== -1 );
	check( 'and has the three buttons: Restore, Keep in own themes and Delete', named( rows[0], RESTORE ).length === 1 && named( rows[0], T('state/keep') ).length === 1 && drops( rows[0] ).length === 1 );
	check( 'a state that was not finished says so', text( rows[1] ).indexOf( T('state/unfinished') ) !== -1 && text( rows[0] ).indexOf( T('state/unfinished') ) === -1 );
	const dump = function( node ) { return node.tagName+ JSON.stringify( node.attributes ?? {} )+ ( node.children ?? [] ).map( dump ).join('') };
	const drawn = function( button, icon ) { const svg = findAll( button, function( node ) { return node.tagName === 'SVG' } )[0]; return svg !== undefined && dump( svg ) === dump( w.h.ui.icon( icon ) ) };
	check( 'Delete of a state is an icon button - the trash icon, no text, the word as title and the word with the time of the state as aria-label, red, and the last button of its card - and the words Restore and Keep stay words', rows.every( function( row, index ) {
		return buttons( row )[buttons( row ).length - 1] === drops( row )[0] && drops( row ).length === 1 && drops( row ).every( function( button ) { return drawn( button, 'trash-2' ) && button.textContent === '' && button.title === DELETE && button.getAttribute('aria-label') === w.h.ui.format( T('state/delete-of'), at( [ 1700000300, 1700000200, 1700000100 ][index] ) ) && String( button.className ).indexOf('nino-admin-btn-icon') !== -1 && String( button.className ).indexOf('nino-admin-btn-danger') !== -1 } );
	} ) && buttons( rows[0] ).filter( function( button ) { return button.textContent.trim() === RESTORE || button.textContent.trim() === T('state/keep') } ).length === 2 );
	check( 'the Delete buttons of the three states say three different labels', new Set( drops( w.mount ).map( function( button ) { return button.getAttribute('aria-label') } ) ).size === 3 );
	check( 'a state that was not finished can be put back and has no button to keep it as an own theme', named( rows[1], RESTORE ).length === 1 && named( rows[1], T('state/keep') ).length === 0 && drops( rows[1] ).length === 1 );
	check( 'a state of the values alone says so, and can only be deleted', text( rows[2] ).indexOf( T('state/design-only') ) !== -1 && named( rows[2], RESTORE ).length === 0 && named( rows[2], T('state/keep') ).length === 0 && drops( rows[2] ).length === 1 );
	check( 'the hint says how many states stay', text( w.mount ).indexOf( w.h.ui.format( T('states/hint'), 10 ) ) !== -1 && T('states/hint') !== '' );
	check( 'the website is not in the maintenance mode, so there is no button to end it', named( w.mount, T('maintenance/off') ).length === 0 );

	const none = world();

	none.open();
	check( 'a theme whose blocks are all listed has no line about a block that is not shown', text( none.mount ).indexOf( T('rejected').split('%s')[0] ) === -1 );

	const told = world();

	told.open( undefined, undefined, Object.assign( copy( REPORT ), { rejected : [ { block : 'hero-band', why : 'the folder holds "notes.md": there are block.json, block.tpl, text/, images/ and variants/' }, { block : 'footer', why : 'the folder has no text' } ], more : { resting : 0, dropped : 0, absent : 0, skipped : 0, rejected : 3 } } ) );
	check( 'a block of the theme that the kernel rejects is a line with the block and the kernel\'s reason, one line for each', text( told.mount ).indexOf( told.h.ui.format( T('rejected'), 'hero-band', 'the folder holds "notes.md": there are block.json, block.tpl, text/, images/ and variants/' ) ) !== -1
		&& text( told.mount ).indexOf( told.h.ui.format( T('rejected'), 'footer', 'the folder has no text' ) ) !== -1 && text( told.mount ).indexOf( told.h.ui.format( T('more'), 1 ) ) !== -1 );
	check( 'a theme with a block that is not shown does not say that the last build left out nothing', text( told.mount ).indexOf( T('nothing') ) === -1 );

	const empty = world();

	empty.open( { states : [], keep : 10, stamp : 's', mode : { on : false, may : false } } );
	check( 'a project with no state says so and draws no list', text( empty.mount ).indexOf( T('states/empty') ) !== -1 && rowsOf( empty ).length === 0 );

	const bare = world();

	bare.open( STATES(), null );
	check( 'a project with no theme says so and still lists its states: one of them may bring a theme back', text( bare.mount ).indexOf( T('empty') ) !== -1 && rowsOf( bare ).length === 3 );

	const refused = world();

	refused.h.show( 'theme' );
	refused.h.router.set( 'theme', [] );
	refused.h.admin.theme.showCurrent();
	refused.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	refused.answer( 500, { code : 'theme_state', params : [ 'x' ] } );
	check( 'where the states cannot be read the sentence of the server is shown and no list', rowsOf( refused ).length === 0 && text( refused.mount ).length > 0 );
}

// --- B. the question before a hard change -----------------------------------------------------------------------------------

{
	const w = world();

	w.open();
	fire( named( rowsOf( w )[0], RESTORE )[0], 'click' );

	const dialog = w.dialog();
	const boxes = ticks( dialog );

	check( 'putting a state back asks in a dialog that says which state', dialog !== null && text( dialog ).indexOf( T('restore/title') ) !== -1 );
	check( '...with two ticks: the colours, fonts and sizes of the state, and the maintenance mode', boxes.length === 2 && text( dialog ).indexOf( T('restore/design') ) !== -1 && text( dialog ).indexOf( T('maintenance/label') ) !== -1 );
	check( '...the first is not ticked and the second is', boxes[0].checked === false && boxes[1].checked === true );
	check( '...and the weight of the question is asked of the shell as destructive: a restore is asked in every mode', w.levels.includes( 'destructive' ) === true );
	check( '...the way on is the danger button, and the focus is not on it: it opens on Cancel', buttons( dialog ).find( function( one ) { return one.textContent.trim() === T('restore/title') } ).className === 'nino-admin-btn-danger' && buttons( dialog ).find( function( one ) { return one.textContent.trim() === CANCEL } ).className === 'nino-admin-btn-secondary' && w.h.doc.activeElement !== buttons( dialog ).find( function( one ) { return one.textContent.trim() === T('restore/title') } ) );
	check( 'Cancel sends nothing', w.press( CANCEL ) === true && w.requests.length === 0 && w.dialog() === null );

	fire( named( rowsOf( w )[0], RESTORE )[0], 'click' );
	w.press( T('restore/title') );
	check( 'the question answered as it stands sends the state, the stamp, the design tick not ticked and the maintenance tick ticked', w.requests.length === 1 && w.requests[0].action === 'theme/restore'
		&& JSON.stringify( w.requests[0].payload ) === JSON.stringify( { id : '20231114221500-3', stamp : 'stamp-1', design : false, maintenance : true } ) );

	const second = world();

	second.open();
	fire( named( rowsOf( second )[0], RESTORE )[0], 'click' );

	const marks = ticks( second.dialog() );

	marks[0].checked = true;
	marks[1].checked = false;
	second.press( T('restore/title') );
	check( 'the ticks are what is sent: the values of the state asked for, no maintenance mode', JSON.stringify( second.requests[0].payload ) === JSON.stringify( { id : '20231114221500-3', stamp : 'stamp-1', design : true, maintenance : false } ) );

	const cannot = world();

	cannot.open( STATES( { on : false, may : false } ) );
	fire( named( rowsOf( cannot )[0], RESTORE )[0], 'click' );
	check( 'for an account that may not switch the mode the tick is not there at all, and nothing of it is sent', ticks( cannot.dialog() ).length === 1 && text( cannot.dialog() ).indexOf( T('maintenance/label') ) === -1 );
	cannot.press( T('restore/title') );
	check( '...maintenance false', cannot.requests[0].payload.maintenance === false && cannot.requests[0].payload.design === false );

	// The tick of the values of Design is offered to an account that may change Design only: the answer of the server says so with mode.design
	const plain = world();

	plain.open( STATES( { on : false, may : true, design : false } ) );
	fire( named( rowsOf( plain )[0], RESTORE )[0], 'click' );
	check( 'for an account that may not change Design the tick of its values is not there, and the maintenance tick is', ticks( plain.dialog() ).length === 1 && text( plain.dialog() ).indexOf( T('restore/design') ) === -1 && text( plain.dialog() ).indexOf( T('maintenance/label') ) !== -1 );
	plain.press( T('restore/title') );
	check( '...design false is sent', plain.requests[0].payload.design === false && plain.requests[0].payload.maintenance === true );

	const designer = world();

	designer.open( STATES( { on : false, may : true, design : true } ) );
	fire( named( rowsOf( designer )[0], RESTORE )[0], 'click' );
	check( 'for an account that may change Design both ticks are there', ticks( designer.dialog() ).length === 2 && text( designer.dialog() ).indexOf( T('restore/design') ) !== -1 );
}

// --- C. the weight of every question ------------------------------------------------------------------------------------------

{
	const live = world( 'production' );

	live.open();
	live.levels.length = 0;
	fire( named( rowsOf( live )[0], RESTORE )[0], 'click' );
	const liveNote = findAll( live.dialog(), function( node ) { return node.textContent === workbench['/_admin/mode/confirm/live'] && node.children.length === 0 } )[0];
	check( 'a live website is asked before a state is put back, with the note that visitors see the change at once, as the workbench words it - not while the tick puts the website into the maintenance mode, which says the opposite', live.dialog() !== null && liveNote !== undefined && liveNote.hidden === true );
	const liveTicks = ticks( live.dialog() );
	liveTicks[1].checked = false;
	fire( liveTicks[1], 'change' );
	check( '...it is there when the tick is taken away, and gone when it is ticked once more', liveNote.hidden === false );
	liveTicks[1].checked = true;
	fire( liveTicks[1], 'change' );
	check( '...gone', liveNote.hidden === true );
	live.press( CANCEL );

	const may = world( 'production' );

	may.open( STATES( { on : false, may : false } ) );
	fire( named( rowsOf( may )[0], RESTORE )[0], 'click' );
	check( 'where the account has no tick, nothing says the website goes into maintenance: the note stays', findAll( may.dialog(), function( node ) { return node.textContent === workbench['/_admin/mode/confirm/live'] && node.children.length === 0 } )[0].hidden === false );
	may.press( CANCEL );

	const building = world( 'development' );

	building.open();
	building.levels.length = 0;
	fire( drops( rowsOf( building )[0] )[0], 'click' );
	check( 'deleting a state is asked in every mode: its weight is destructive', building.levels.length === 1 && building.levels[0] === 'destructive' && building.dialog() !== null );
	check( '...the question says it cannot be taken back and has no note about visitors', text( building.dialog() ).indexOf( T('delete/message').split( '%s' )[0] ) !== -1 && text( building.dialog() ).indexOf( workbench['/_admin/mode/confirm/live'] ) === -1 );
	building.press( CANCEL );
	check( '...and No sends nothing', building.requests.length === 0 );

	fire( drops( rowsOf( building )[0] )[0], 'click' );
	building.press( T('delete/title') );
	check( '...Yes deletes that state', building.requests.length === 1 && building.requests[0].action === 'theme/state-delete' && building.requests[0].payload.id === '20231114221500-3' );

	const asks = world( 'development' );

	asks.open();
	asks.levels.length = 0;
	fire( named( rowsOf( asks )[0], RESTORE )[0], 'click' );
	check( 'a website that is being built is asked before a state is put back too, and has no note about visitors', asks.dialog() !== null && asks.levels.includes( 'destructive' ) === true && text( asks.dialog() ).indexOf( workbench['/_admin/mode/confirm/live'] ) === -1 );
	asks.press( CANCEL );

	const keeps = world( 'production' );

	keeps.open();
	keeps.levels.length = 0;
	fire( named( rowsOf( keeps )[0], T('state/keep') )[0], 'click' );
	check( 'keeping a state asks no question - it takes nothing away - and sends the id', keeps.dialog() === null && keeps.levels.length === 0 && keeps.requests.length === 1 && keeps.requests[0].action === 'theme/state-keep' && keeps.requests[0].payload.id === '20231114221500-3' );
	check( '...with no wish about a key: the own themes are asked to keep it as it is', keeps.requests[0].payload.how === '' );
	keeps.answer( 200, Object.assign( { key : 'older', version : '2.1.0', replaced : false }, STATES() ) );
	check( '...and says where the theme is kept', keeps.toasts.length === 1 && keeps.toasts[0] === keeps.h.ui.format( T('kept'), 'older' ) );

	// A key that the own themes hold is a question: Replace or Keep both, with the version and the date of both
	const taken = function( extra ) {

		const asks = world( 'production' );
		const list = STATES();

		list.states[0].target = Object.assign( { own : { version : '1.0.0', time : 1700000050 }, other : false, as : 'older-2' }, extra ?? {} );
		asks.open( list );
		fire( named( rowsOf( asks )[0], T('state/keep') )[0], 'click' );

		return asks;
	};
	const askedKey = taken();
	const at = function( time ) { return askedKey.h.ui.dateText( new Date( time * 1000 ) ) };

	check( 'a key that the own themes hold asks first: the question names the key and says the version and the date of the theme there and of the one of the state, and nothing is sent yet', askedKey.dialog() !== null && askedKey.requests.length === 0
		&& text( askedKey.dialog() ).indexOf( askedKey.h.ui.format( T('keep/taken'), 'older', '1.0.0', at( 1700000050 ), '2.1.0', at( 1700000300 ) ) ) !== -1 );
	check( '...with Replace, Keep both and Cancel, and says under which key both stay', named( askedKey.dialog(), T('keep/replace') ).length === 1 && named( askedKey.dialog(), T('keep/both') ).length === 1 && named( askedKey.dialog(), CANCEL ).length === 1 && text( askedKey.dialog() ).indexOf( askedKey.h.ui.format( T('keep/both-help'), 'older-2' ) ) !== -1 );
	const order = buttons( askedKey.dialog() ).filter( function( one ) { return /^nino-admin-btn-/.test( one.className ) && [ T('keep/replace'), CANCEL, T('keep/both') ].includes( one.textContent.trim() ) } );

	check( '...in the order of the workbench: Cancel at the far left, the further answer, the main answer at the far right', order.map( function( one ) { return one.textContent.trim() } ).join( '|' ) === [ CANCEL, T('keep/replace'), T('keep/both') ].join( '|' ) );
	check( '...exactly one of them is the main button - Keep both, which takes nothing away, so the focus opens there - and Cancel and Replace are secondary', order.map( function( one ) { return one.className.split( ' ' )[0] } ).join( '|' ) === 'nino-admin-btn-secondary|nino-admin-btn-secondary|nino-admin-btn-primary' );
	check( '...and the question says that Replace takes the notes and other files of the folder with it', text( askedKey.dialog() ).indexOf( T('keep/replace-help') ) !== -1 );
	askedKey.press( CANCEL );
	check( '...Cancel sends nothing', askedKey.requests.length === 0 );

	const replacing = taken();

	replacing.press( T('keep/replace') );
	check( 'Replace sends the wish', replacing.requests.length === 1 && replacing.requests[0].payload.how === 'replace' && replacing.requests[0].payload.id === '20231114221500-3' );
	replacing.answer( 200, Object.assign( { key : 'older', version : '2.1.0', replaced : true }, STATES() ) );
	check( '...and says that the theme was replaced', replacing.toasts.pop() === replacing.h.ui.format( T('kept/replaced'), 'older' ) );

	const both = taken();

	both.press( T('keep/both') );
	check( 'Keep both sends the wish', both.requests[0].payload.how === 'both' );
	const afterBoth = STATES();

	afterBoth.states[0].target = { own : { version : '1.0.0', time : 1700000050 }, other : false, as : 'older-3' };
	both.answer( 200, Object.assign( { key : 'older-2', version : '2.1.0', replaced : false }, afterBoth ) );
	check( '...and says under which key the theme is kept', both.toasts.pop() === both.h.ui.format( T('kept/as'), 'older', 'older-2' ) );
	fire( named( rowsOf( both )[0], T('state/keep') )[0], 'click' );
	check( '...the list is drawn anew from the answer: the next question names the key that is free', both.dialog() !== null && text( both.dialog() ).indexOf( both.h.ui.format( T('keep/both-help'), 'older-3' ) ) !== -1 );
	both.press( CANCEL );

	const other = taken( { own : null, other : true } );

	check( 'a key that a shipped or an installed theme has is no question: the state is kept at once, and the toast says the key it got', other.dialog() === null && other.requests.length === 1 && other.requests[0].payload.how === '' );
	other.answer( 200, Object.assign( { key : 'older-2', version : '2.1.0', replaced : false }, STATES() ) );
	check( '...as the key is not the one of the state', other.toasts.pop() === other.h.ui.format( T('kept/as'), 'older', 'older-2' ) );

	const unkept = taken();

	unkept.press( T('keep/both') );
	unkept.answer( 500, { code : 'theme_keepwrite', params : [ 'theme.json' ] } );
	check( 'a keep that failed says so with the words of the server and says no toast of success', unkept.toasts.length === 0 && text( unkept.mount ).indexOf( unkept.h.ui.format( words.en['/_admin/error/theme_keepwrite'], 'theme.json' ) ) !== -1 );
}

// --- D. what the answers do ---------------------------------------------------------------------------------------------------

{
	const send = function( w, extra ) {
		fire( named( rowsOf( w )[0], RESTORE )[0], 'click' );
		w.press( T('restore/title') );
		return w.answer( 200, Object.assign( { restored : '20231114221500-3', state : '20231114230000-1', maintenance : true, design : null, unfinished : false, built : true, kept : [], mode : { on : true, may : true } }, extra ?? {} ) );
	};

	const w = world();

	w.open();
	send( w );
	check( 'a restore that was done tells the bar of the workbench the mode, and the panel is drawn anew and says it was done', w.told.includes( true ) === true && w.requests.length === 1 && w.requests[0].action === 'theme/open' );
	w.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	w.answer( 200, STATES( { on : true, may : true } ) );
	check( '...the toast says the state was put back', w.toasts.length === 1 && w.toasts[0] === T('restored') );
	check( '...and the maintenance mode that is on is said, with the button that ends it', text( w.mount ).indexOf( T('maintenance/on') ) !== -1 && named( w.mount, T('maintenance/off') ).length === 1 );

	const notSwitched = world();

	notSwitched.open();
	send( notSwitched, { maintenance : false, design : false, unfinished : true, mode : { on : false, may : true } } );
	notSwitched.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	notSwitched.answer( 200, STATES() );

	const shown = text( notSwitched.mount );

	check( 'what did not happen as asked is said: the mode was not switched, the values of the state did not come back, the state was not finished', shown.indexOf( T('restored/maintenance') ) !== -1 && shown.indexOf( T('restored/design') ) !== -1 && shown.indexOf( T('restored/unfinished') ) !== -1 );
	check( '...and the bar is told the mode is off', notSwitched.told.pop() === false );

	const taken = world();

	taken.open();
	send( taken, { unmet : { blocks : [], looks : [], words : [ { side : 'footer', word : 'nobody', pages : 4 } ] }, more : { resting : 0, rejected : 0, blocks : 0, looks : 0, words : 1 }, frames : { adopted : [ 'header' ], backup : '2026-12-01-101500-manual' } } );
	taken.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	taken.answer( 200, STATES() );

	const takenShown = text( taken.mount );

	check( 'a restore that took the header over says it with the backup, and names the word of a frame that pages choose and the restored theme does not have', takenShown.indexOf( w.h.ui.format( T('activated/frames'), '2026-12-01-101500-manual' ) ) !== -1 && takenShown.indexOf( 'footer / nobody (4)' ) !== -1 );

	// What a restore says of the kept sides: the sentences of the sides it names, each once, and none of the other side
	const keptSaid = function( kept ) {

		const w = world();

		w.open();
		send( w, { kept : kept } );
		w.answer( 200, { theme : THEME, report : copy( REPORT ) } );
		w.answer( 200, STATES() );

		const all = text( w.mount );
		const count = function( key ) { return all.split( T( key ) ).length - 1 };

		return { header : count('restored/kept-header'), footer : count('restored/kept-footer') };
	};
	const both = keptSaid( [ 'header', 'footer' ] );
	const onlyHeader = keptSaid( [ 'header' ] );
	const onlyFooter = keptSaid( [ 'footer' ] );
	const unknown = keptSaid( [ 'sidebar' ] );

	check( 'a restore that keeps the header and the footer says each side once', both.header === 1 && both.footer === 1 );
	check( '...one that keeps the header only says the header, once, and nothing of the footer', onlyHeader.header === 1 && onlyHeader.footer === 0 );
	check( '...one that keeps the footer only says the footer, once, and nothing of the header', onlyFooter.footer === 1 && onlyFooter.header === 0 );
	check( '...a side that is not known says nothing, and a restore that keeps none says nothing of it', unknown.header === 0 && unknown.footer === 0 && shown.indexOf( T('restored/kept-header') ) === -1 && shown.indexOf( T('restored/kept-footer') ) === -1 && takenShown.indexOf( T('restored/kept-header') ) === -1 );

	const changed = world();

	changed.open();
	fire( named( rowsOf( changed )[0], RESTORE )[0], 'click' );
	changed.press( T('restore/title') );
	changed.answer( 409, { code : 'theme_changed', params : [] } );
	check( 'a folder that was changed meanwhile is drawn anew before the sentence is said', changed.requests.length === 1 && changed.requests[0].action === 'theme/open' );
	changed.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	changed.answer( 200, STATES() );
	check( '...the sentence of the server is at the top of the panel', text( changed.mount ).indexOf( words.en['/_admin/error/theme_changed'] ) !== -1 && changed.toasts.length === 0 );

	// A failure after the change began: a state was saved and the mode may be on - the answer says both, the panel is drawn anew and the workbench is told the mode
	const none = world();

	none.open();
	fire( named( rowsOf( none )[0], RESTORE )[0], 'click' );
	none.press( T('restore/title') );
	none.answer( 500, { code : 'theme_write', params : [ 'theme.css' ], state : '20231114230000-1', mode : { on : true, may : true } } );
	check( 'a failure of any kind draws the panel anew and tells the workbench the mode the answer carries', none.requests.length === 1 && none.requests[0].action === 'theme/open' && none.told.pop() === true );
	none.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	none.answer( 200, STATES( { on : true, may : true } ) );
	check( '...and the sentence with its words is at the top of it, with the button that ends the mode below', text( none.mount ).indexOf( w.h.ui.format( words.en['/_admin/error/theme_write'], 'theme.css' ) ) !== -1 && named( none.mount, T('maintenance/off') ).length === 1 );

	const kernel = world();

	kernel.open();
	fire( named( rowsOf( kernel )[0], RESTORE )[0], 'click' );
	kernel.press( T('restore/title') );
	kernel.answer( 500, { code : 'theme_state', params : [ 'states' ] } );
	check( 'a state that could not be saved says so with the words of the workbench, and the panel is drawn anew as well', kernel.requests.length === 1 && kernel.requests[0].action === 'theme/open' );

	// The workbench is told by the call of the panel Maintenance where it is there, and by the mode where it is not
	const said = [];
	const calling = world();

	calling.h.admin.maintenance = { said : function( on ) { said.push( on ) } };
	calling.open( STATES( { on : true, may : true } ) );
	check( 'where the panel Maintenance has its call, the workbench is told by it - its notice follows - and the question of the mode is not told twice', said.join() === 'true' && calling.told.length === 0 );
	fire( named( calling.mount, T('maintenance/off') )[0], 'click' );
	calling.answer( 200, { mode : { on : false, may : true } } );
	check( '...off as well', said.join() === 'true,false' && calling.told.length === 0 );

	const gone = world();

	gone.open();
	fire( drops( rowsOf( gone )[0] )[0], 'click' );
	gone.press( T('delete/title') );
	gone.answer( 200, { states : [ state( '20231114220000-1' ) ], keep : 10, stamp : 'stamp-2', mode : { on : false, may : true } } );
	check( 'a deletion is answered with the list that is left: it is drawn, and the toast says it', rowsOf( gone ).length === 1 && gone.toasts.pop() === T('deleted') );
}

// --- E. the maintenance mode ---------------------------------------------------------------------------------------------------

{
	const w = world();

	w.open( STATES( { on : true, may : true } ) );
	check( 'while the website shows its maintenance page the panel says so and the bar is told', text( w.mount ).indexOf( T('maintenance/on') ) !== -1 && w.told.pop() === true );
	fire( named( w.mount, T('maintenance/off') )[0], 'click' );
	check( 'the button sends the switch off at once: ending a mode is no question', w.requests.length === 1 && w.requests[0].action === 'theme/maintenance' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { on : false } ) && w.dialog() === null );
	w.answer( 200, { mode : { on : false, may : true } } );
	check( '...the bar is told the mode is off and the whole panel is asked for anew', w.told.pop() === false && w.requests.length === 1 && w.requests[0].action === 'theme/open' );
	w.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	w.answer( 200, STATES() );
	check( '...the toast says it, and the button is gone',  w.toasts.pop() === T('maintenance/ended') && named( w.mount, T('maintenance/off') ).length === 0 && text( w.mount ).indexOf( T('maintenance/on') ) === -1 );

	const refused = world();

	refused.open( STATES( { on : true, may : true } ) );
	fire( named( refused.mount, T('maintenance/off') )[0], 'click' );
	refused.answer( 500, { code : 'theme_maintenance', params : [] } );
	check( 'a switch that could not be done says so and leaves the notice of the mode where it is', named( refused.mount, T('maintenance/off') ).length === 1 && refused.toasts.length === 0 );

	const may = world();

	may.open( STATES( { on : true, may : false } ) );
	check( 'an account that may not switch the mode is told it is on, and has no button', text( may.mount ).indexOf( T('maintenance/on') ) !== -1 && named( may.mount, T('maintenance/off') ).length === 0 );
}

// --- G. the conversion ----------------------------------------------------------------------------------------------------------

{
	const OFFER = { replaces : [ 'frame-header', 'frame-footer', 'page-home', 'page-404' ], absent : [ 'page-contact' ], style : true };
	const bare = function( offer, mode ) { return { theme : null, report : null, convert : offer, mode : mode ?? { on : false, may : true } } };
	const DONE = function( extra ) {
		return Object.assign( { converted : true, backup : '2023-11-14-221500-manual', lacking : [], state : '20231114221500-3', maintenance : true, built : true, replaced : OFFER.replaces, absent : OFFER.absent, before : [ 'style.css' ], style : true,
			texts : 2, menus : [ { uri : '/home', menus : [ 'main', 'footer' ] } ], menusFailed : [], blocks : { moved : [ 'my-text' ], kept : [ { key : 'hero-band', why : 'shipped', detail : '' }, { key : 'broken', why : 'block', detail : 'no text' } ], left : [] },
			mode : { on : true, may : true } }, extra ?? {} );
	};

	const open = function( offer, mode ) {
		const w = world();

		w.h.show( 'theme' );
		w.h.router.set( 'theme', [] );
		w.h.admin.theme.showCurrent();
		w.answer( 200, bare( offer, mode ) );
		w.answer( 200, copy( STATES() ) );

		return w;
	};
	const button = function( w ) { return named( w.mount, T('convert/button') ) };

	const w = open( OFFER );

	check( 'a project with no working theme and pages says what it is and offers the conversion', text( w.mount ).indexOf( T('empty') ) !== -1 && text( w.mount ).indexOf( T('convert/hint') ) !== -1 && button( w ).length === 1 );
	check( '...one with nothing to offer has no button', button( open( null ) ).length === 0 );

	fire( button( w )[0], 'click' );

	const dialog = w.dialog();
	const shown = text( dialog );

	check( 'the question names the files that are replaced, says what stays, that the rules of style.css go to before/, and that the backup can push out the oldest manual one', dialog !== null && shown.indexOf( 'frame-header, frame-footer, page-home, page-404' ) !== -1 && shown.indexOf( T('convert/stays') ) !== -1
		&& shown.indexOf( T('convert/look-style') ) !== -1 && shown.indexOf( T('convert/backup') ) !== -1 && shown.indexOf( T('convert/message') ) !== -1 );
	check( '...it has one tick, the maintenance mode, ticked - none of the colours and fonts of a state - and is asked of the shell as big', ticks( dialog ).length === 1 && ticks( dialog )[0].checked === true && shown.indexOf( T('restore/design') ) === -1 && w.levels.includes( 'big' ) === true );
	check( 'Cancel sends nothing', w.press( CANCEL ) === true && w.requests.length === 0 && w.dialog() === null );

	fire( button( w )[0], 'click' );
	w.press( T('convert/title') );
	check( 'the question answered as it stands sends the conversion with the maintenance tick', w.requests.length === 1 && w.requests[0].action === 'theme/convert' && JSON.stringify( w.requests[0].payload ) === JSON.stringify( { maintenance : true } ) );

	w.answer( 200, DONE() );
	check( 'a conversion that was done tells the bar the mode and draws the panel anew', w.told.includes( true ) === true && w.requests.length === 1 && w.requests[0].action === 'theme/open' );
	w.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	w.answer( 200, STATES( { on : true, may : true } ) );

	const said = text( w.mount );

	check( '...it says the backup, what was replaced, what is not there, what went to before/, the words and menus that were laid, the blocks that moved and the ones that stayed with their reasons, and what to look at',
		said.indexOf( '2023-11-14-221500-manual' ) !== -1 && said.indexOf( 'frame-header, frame-footer, page-home, page-404' ) !== -1 && said.indexOf( 'page-contact' ) !== -1 && said.indexOf( 'style.css' ) !== -1 && said.indexOf( '/home (main, footer)' ) !== -1
		&& said.indexOf( 'my-text' ) !== -1 && said.indexOf( 'hero-band (' + T('converted/why/shipped') + ')' ) !== -1 && said.indexOf( 'broken (' ) !== -1 && said.indexOf( 'no text' ) !== -1 && said.indexOf( T('converted/look') ) !== -1 );
	check( '...and the toast says it was done', w.toasts.pop() === T('converted') );

	// One answer, one box: the sentence of what was done, the backup and what to look at stand in a single box of a success, and the particulars are folded into it; the amber notices are for what is no success
	const boxes = function( mount ) { return findAll( mount, function( node ) { return /(^|\s)theme-done(\s|$)/.test( String( node.className ) ) } ) };
	const folds = function( mount ) { return findAll( mount, function( node ) { return node.tagName === 'DETAILS' } ) };
	const notes = function( mount ) { return findAll( mount, function( node ) { return /(^|\s)nino-admin-notice(\s|$)/.test( String( node.className ) ) } ).map( function( node ) { return node.textContent } ) };
	const within = function( node, inner ) { return findAll( node, function( one ) { return one === inner } ).length === 1 };

	check( 'a finished conversion is told in one box: its sentence, the backup and what to look at', boxes( w.mount ).length === 1 && boxes( w.mount )[0].getAttribute('role') === 'status'
		&& boxes( w.mount )[0].children[0].textContent === [ T('converted'), w.h.ui.format( T('converted/backup'), '2023-11-14-221500-manual' ), T('converted/look') ].join(' ') );
	check( '...the particulars are folded into that box, closed: what was replaced, absent, set aside, laid and moved, under the word for details', folds( w.mount ).length === 1 && within( boxes( w.mount )[0], folds( w.mount )[0] ) && folds( w.mount )[0].open !== true
		&& folds( w.mount )[0].children[0].tagName === 'SUMMARY' && folds( w.mount )[0].children[0].textContent === T('converted/details')
		&& [ 'frame-header, frame-footer, page-home, page-404', 'page-contact', 'style.css', '/home (main, footer)', 'my-text', 'hero-band (' + T('converted/why/shipped') + ')' ].every( function( word ) { return text( folds( w.mount )[0] ).indexOf( word ) !== -1 } ) );
	check( '...the line that style.css is empty and where its rules are is among the particulars, and only where there were rules', text( folds( w.mount )[0] ).indexOf( T('converted/style') ) !== -1 && ( function() {
		const plain = open( OFFER );
		fire( button( plain )[0], 'click' );
		plain.press( T('convert/title') );
		plain.answer( 200, DONE( { style : false } ) );
		plain.answer( 200, { theme : THEME, report : copy( REPORT ) } );
		plain.answer( 200, STATES() );
		return text( folds( plain.mount )[0] ).indexOf( T('converted/style') ) === -1;
	}() ) );
	check( '...and the box says neither the particulars nor a thing that is no success: no notice of the panel carries them', notes( w.mount ).every( function( note ) { return note.indexOf( 'frame-header' ) === -1 && note.indexOf( T('converted/look') ) === -1 && note.indexOf( '2023-11-14-221500-manual' ) === -1 } )
		&& text( boxes( w.mount )[0] ).indexOf( T('converted/lacking').split('%s')[0] ) === -1 );

	const quiet = open( OFFER, { on : false, may : false } );

	fire( button( quiet )[0], 'click' );
	check( 'for an account that may not switch the mode the tick is not there', ticks( quiet.dialog() ).length === 0 );
	quiet.press( T('convert/title') );
	check( '...maintenance false is sent', JSON.stringify( quiet.requests[0].payload ) === JSON.stringify( { maintenance : false } ) );
	quiet.answer( 200, DONE( { maintenance : null, blocks : { moved : [], kept : [], left : [] }, menus : [], texts : 0, before : [], lacking : [ '2023-11-01-000000-manual' ] } ) );
	quiet.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	quiet.answer( 200, STATES() );
	check( 'what is not there to say is not said: no words, no menus, no blocks; what the backup lacks is said', [ 'converted/blocks', 'converted/menus', 'converted/words', 'converted/before' ].every( function( key ) { return text( quiet.mount ).indexOf( T(key).split('%s').sort( function( a, b ) { return b.length - a.length } )[0].trim() ) === -1 } ) && text( quiet.mount ).indexOf( '2023-11-01-000000-manual' ) !== -1 );

	// With the maintenance mode on and no conversion begun the button is locked, and the reason stands behind the (?) at it; a conversion that began keeps its button
	const held = open( OFFER, { on : true, may : true } );

	check( 'a first conversion with the mode on has a locked button, the reason as its title, and the sentence of the reason in the panel', button( held )[0].disabled === true && button( held )[0].title === T('convert/mode-on') && text( held.mount ).indexOf( T('convert/mode-on') ) !== -1 );

	const endsStopped = open( Object.assign( {}, OFFER, { stopped : { backup : '2023-11-14-221500-manual', there : true } } ), { on : true, may : true } );

	check( '...a conversion that began is ended whatever the mode says: its button is not locked', button( endsStopped )[0].disabled === false );
	check( '...and with the mode off the button is not locked', button( open( OFFER ) )[0].disabled === false );

	// The button that ends the mode redraws the whole panel: the button of the conversion is free when the mode is off, and the reason is gone
	const lifted = world();

	lifted.h.show( 'theme' );
	lifted.h.router.set( 'theme', [] );
	lifted.h.admin.theme.showCurrent();
	lifted.answer( 200, bare( OFFER, { on : true, may : true } ) );
	lifted.answer( 200, STATES( { on : true, may : true } ) );
	const reason = function( w ) { return button( w )[0].getAttribute('aria-describedby') };

	check( 'the locked button of the conversion is described by its reason: aria-describedby names the sentence', typeof reason( held ) === 'string' && reason( held ) !== '' && findAll( held.mount, function( node ) { return node.id === reason( held ) } ).length === 1 && findAll( held.mount, function( node ) { return node.id === reason( held ) } )[0].textContent === T('convert/mode-on') );
	check( '...and a free button has none', reason( open( OFFER ) ) === null || reason( open( OFFER ) ) === undefined );
	check( 'with the mode on the panel has the button that ends it, and the button of the conversion is locked', named( lifted.mount, T('maintenance/off') ).length === 1 && button( lifted )[0].disabled === true );
	fire( named( lifted.mount, T('maintenance/off') )[0], 'click' );
	lifted.answer( 200, { mode : { on : false, may : true } } );

	while( lifted.requests.length > 0 )
		lifted.answer( 200, lifted.requests[0].action === 'theme/open' ? bare( OFFER, { on : false, may : true } ) : copy( STATES() ) );

	check( '...after the mode is ended the button is free and its reason is gone', button( lifted )[0].disabled === false && text( lifted.mount ).indexOf( T('convert/mode-on') ) === -1 && named( lifted.mount, T('maintenance/off') ).length === 0 );

	const refused = open( OFFER );

	fire( button( refused )[0], 'click' );
	refused.press( T('convert/title') );
	refused.answer( 409, { code : 'theme_backup', params : [ 'backups_odd', 'Backups are odd' ] } );
	check( 'a backup that was refused draws the panel anew, as every refusal does, and says so at the top of it with the words of the workbench, with its code where the kernel has no words for it', refused.requests.length === 1 && refused.requests[0].action === 'theme/open' && ( refused.answer( 200, bare( OFFER ) ), refused.answer( 200, copy( STATES() ) ), true ) && text( refused.mount ).indexOf( refused.h.ui.format( words.en['/_admin/error/theme_backup'], 'backups_odd', 'Backups are odd' ) ) !== -1 );

	const stopped = open( OFFER );

	fire( button( stopped )[0], 'click' );
	stopped.press( T('convert/title') );
	stopped.answer( 500, { code : 'theme_convert_stopped', error : 'the conversion stopped: the working theme cannot be written', params : [ 'write', '2023-11-14-221500-manual', 'theme.json' ] } );
	check( 'a conversion that stopped midway draws the panel anew and says, in the words of the code that stopped it and not in the English sentence of the log, what stopped it and which backup holds the project as it was', stopped.requests.length === 1 && stopped.requests[0].action === 'theme/open' && ( stopped.answer( 200, bare( OFFER ) ), stopped.answer( 200, copy( STATES() ) ), true )
		&& text( stopped.mount ).indexOf( stopped.h.ui.format( words.en['/_admin/error/theme_convert_stopped'], stopped.h.ui.format( words.en['/_admin/error/theme_write'], 'theme.json' ), '2023-11-14-221500-manual' ) ) !== -1 && text( stopped.mount ).indexOf( 'cannot be written' ) === -1 );

	// ...in German the cause is German too: the words of the code are the ones of the language
	const german = open( OFFER );

	german.h.Nino.content.getText = function( key ) { return words.de[key] ?? workbench[key] ?? '' };
	fire( button( german )[0], 'click' );
	german.press( words.de['/_admin/theme/convert/title'] );
	german.answer( 500, { code : 'theme_convert_stopped', error : 'the conversion stopped: the working theme cannot be written', params : [ 'write', '2023-11-14-221500-manual', 'theme.json' ] } );
	german.answer( 200, bare( OFFER ) );
	german.answer( 200, copy( STATES() ) );
	check( 'a conversion that stopped says its cause in German: the words of the code, and no English sentence in them', words.de['/_admin/error/theme_write'] !== words.en['/_admin/error/theme_write']
		&& text( german.mount ).indexOf( german.h.ui.format( words.de['/_admin/error/theme_write'], 'theme.json' ) ) !== -1 && text( german.mount ).indexOf( german.h.ui.format( words.en['/_admin/error/theme_write'], 'theme.json' ) ) === -1 );
	check( '...and none of the log', text( german.mount ).indexOf( 'cannot be written' ) === -1 && text( german.mount ).indexOf( 'the conversion stopped' ) === -1 );

	// A file of the project that cannot be written is the cause of a stop after files were written: the sentence does not say that nothing was changed
	const laid = open( OFFER );

	fire( button( laid )[0], 'click' );
	laid.press( T('convert/title') );
	laid.answer( 500, { code : 'theme_convert_stopped', error : 'the conversion stopped: the file of the project cannot be written', params : [ 'laid', '2023-11-14-221500-manual', 'templates/frame-footer.tpl' ] } );
	laid.answer( 200, bare( OFFER ) );
	laid.answer( 200, copy( STATES() ) );
	check( 'a conversion that stopped at a file of the project says which file could not be written, and not that nothing was changed', text( laid.mount ).indexOf( laid.h.ui.format( words.en['/_admin/error/theme_convert_stopped'], laid.h.ui.format( words.en['/_admin/error/theme_laid_stopped'], 'templates/frame-footer.tpl' ), '2023-11-14-221500-manual' ) ) !== -1
		&& text( laid.mount ).indexOf( laid.h.ui.format( words.en['/_admin/error/theme_laid'], 'templates/frame-footer.tpl' ) ) === -1 );

	const laidDe = open( OFFER );

	laidDe.h.Nino.content.getText = function( key ) { return words.de[key] ?? workbench[key] ?? '' };
	fire( button( laidDe )[0], 'click' );
	laidDe.press( words.de['/_admin/theme/convert/title'] );
	laidDe.answer( 500, { code : 'theme_convert_stopped', error : 'the conversion stopped: the file of the project cannot be written', params : [ 'laid', '2023-11-14-221500-manual', 'templates/frame-footer.tpl' ] } );
	laidDe.answer( 200, bare( OFFER ) );
	laidDe.answer( 200, copy( STATES() ) );
	check( '...in German the same: the file is named and the sentence that nothing was changed is not said', words.de['/_admin/error/theme_laid_stopped'] !== words.en['/_admin/error/theme_laid_stopped']
		&& text( laidDe.mount ).indexOf( laidDe.h.ui.format( words.de['/_admin/error/theme_laid_stopped'], 'templates/frame-footer.tpl' ) ) !== -1 && text( laidDe.mount ).indexOf( laidDe.h.ui.format( words.de['/_admin/error/theme_laid'], 'templates/frame-footer.tpl' ) ) === -1 );

	// A refusal after the backup names the backup
	const busy = open( OFFER );

	fire( button( busy )[0], 'click' );
	busy.press( T('convert/title') );
	busy.answer( 409, { code : 'theme_busy', params : [], backup : '2023-11-14-221500-manual' } );
	busy.answer( 200, bare( OFFER ) );
	busy.answer( 200, copy( STATES() ) );
	check( 'a conversion refused after its backup says which backup was made', text( busy.mount ).indexOf( busy.h.ui.format( T('converted/refused-backup'), '2023-11-14-221500-manual' ) ) !== -1 );

	const late = open( OFFER );

	fire( button( late )[0], 'click' );
	late.press( T('convert/title') );
	late.answer( 409, { code : 'theme_busy', params : [], backup : '2023-11-14-221500-manual', backupKind : 'late' } );
	late.answer( 200, bare( OFFER ) );
	late.answer( 200, copy( STATES() ) );
	check( 'a late backup that was refused afterwards is said to hold what the stop left, not the website as it was', text( late.mount ).indexOf( late.h.ui.format( T('converted/refused-backup-late'), '2023-11-14-221500-manual' ) ) !== -1 && text( late.mount ).indexOf( busy.h.ui.format( T('converted/refused-backup'), '2023-11-14-221500-manual' ) ) === -1 );

	// A backup the kernel refused is worded with the text of the kernel's code, not with the raw code
	const off = open( OFFER );

	fire( button( off )[0], 'click' );
	off.press( T('convert/title') );
	off.answer( 409, { code : 'theme_backup', params : [ 'backups_off', 'backups are switched off' ] } );
	off.answer( 200, bare( OFFER ) );
	off.answer( 200, copy( STATES() ) );
	check( 'a backup that the kernel refused is said with the words of its code and not with the raw code', text( off.mount ).indexOf( workbench['/_admin/error/backups_off'] ) !== -1 && text( off.mount ).indexOf( 'backups_off' ) === -1 );

	// Where the project has no contact page the dialog says what the header does
	const bareOffer = open( Object.assign( {}, OFFER ) );

	fire( button( bareOffer )[0], 'click' );
	check( 'the dialog of a project without a contact page says that the contact button leads nowhere; one with the page does not', text( bareOffer.dialog() ).indexOf( T('convert/no-contact') ) !== -1
		&& ( function() { const w2 = open( Object.assign( {}, OFFER, { absent : [] } ) ); fire( button( w2 )[0], 'click' ); return text( w2.dialog() ).indexOf( T('convert/no-contact') ) === -1 }() ) );

	// A conversion that stopped is told by the offer: the notice names the first backup, the dialog says no new backup is made, and the rules are the ones of before/
	const begun = open( Object.assign( {}, OFFER, { stopped : { backup : '2023-11-14-221500-manual', there : true } } ) );

	check( 'the panel says that a conversion stopped and which backup holds the website as it was, and not the hint of a project that never began', text( begun.mount ).indexOf( begun.h.ui.format( T('convert/stopped'), '2023-11-14-221500-manual' ) ) !== -1 && text( begun.mount ).indexOf( T('convert/hint') ) === -1 );
	fire( button( begun )[0], 'click' );
	check( '...its dialog says that no new backup is made, names the first and keeps the sentence of the old style rules', text( begun.dialog() ).indexOf( begun.h.ui.format( T('convert/backup-first'), '2023-11-14-221500-manual' ) ) !== -1 && text( begun.dialog() ).indexOf( T('convert/look-style') ) !== -1 && text( begun.dialog() ).indexOf( T('convert/backup') ) === -1 );
	begun.press( T('convert/title') );
	begun.answer( 200, DONE( { backupKind : 'first', backup : '2023-11-14-221500-manual' } ) );
	begun.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	begun.answer( 200, STATES() );
	check( '...and its answer says that the backup is the one made before the conversion began', text( begun.mount ).indexOf( begun.h.ui.format( T('converted/backup'), '2023-11-14-221500-manual' ) ) !== -1 );

	const gone = open( Object.assign( {}, OFFER, { stopped : { backup : '2023-11-14-221500-manual', there : false } } ) );

	check( 'where the first backup is gone the panel says so, and the dialog says a new one is made with the mode off', text( gone.mount ).indexOf( T('convert/stopped-gone') ) !== -1 && ( fire( button( gone )[0], 'click' ), text( gone.dialog() ).indexOf( T('convert/backup-late') ) !== -1 ) );

	const kinds = open( OFFER );

	fire( button( kinds )[0], 'click' );
	kinds.press( T('convert/title') );
	kinds.answer( 200, DONE( { backupKind : 'late' } ) );
	kinds.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	kinds.answer( 200, STATES() );
	check( 'a backup that holds what the stop left says so, and a block that is a link or has no key is named with its reason', text( kinds.mount ).indexOf( kinds.h.ui.format( T('converted/backup-late'), '2023-11-14-221500-manual' ) ) !== -1 );

	check( 'a backup that holds what the stop left is a notice of its own, and the box does not say that the website can be restored as it was', notes( kinds.mount ).includes( kinds.h.ui.format( T('converted/backup-late'), '2023-11-14-221500-manual' ) ) === true && boxes( kinds.mount ).length === 1
		&& text( boxes( kinds.mount )[0] ).indexOf( '2023-11-14-221500-manual' ) === -1 );

	// What is no success stays a notice of its own, each one, beside the box
	const trouble = open( OFFER );

	fire( button( trouble )[0], 'click' );
	trouble.press( T('convert/title') );
	trouble.answer( 200, DONE( { maintenance : false, built : false, lacking : [ '2023-11-01-000000-manual' ], menusFailed : [ '/about' ], blocks : { moved : [], kept : [], left : [ 'stuck' ] }, texts : 1 } ) );
	trouble.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	trouble.answer( 200, STATES() );
	check( 'what is not a success - files the backup lacks, pages in no menu, blocks that could not be taken out, no maintenance mode, a theme that was not built - is a notice each, beside the one box and not in it',
		boxes( trouble.mount ).length === 1 && [ trouble.h.ui.format( T('converted/lacking'), '2023-11-01-000000-manual' ), trouble.h.ui.format( T('converted/menus-failed'), '/about' ), trouble.h.ui.format( T('converted/blocks-left'), 'stuck' ), T('converted/maintenance'), T('converted/built') ].every( function( sentence ) {
			return notes( trouble.mount ).includes( sentence ) === true && text( boxes( trouble.mount )[0] ).indexOf( sentence ) === -1;
		} ) );
	check( '...a count of one text is said in the singular', text( folds( trouble.mount )[0] ).indexOf( T('converted/words-one') ) !== -1 && text( folds( trouble.mount )[0] ).indexOf( trouble.h.ui.format( T('converted/words'), 1 ) ) === -1 );

	const reasons = open( OFFER );

	fire( button( reasons )[0], 'click' );
	reasons.press( T('convert/title') );
	reasons.answer( 200, DONE( { blocks : { moved : [], kept : [ { key : 'linkdir', why : 'link', detail : '' }, { key : 'Upper', why : 'key', detail : '' } ], left : [] } } ) );
	reasons.answer( 200, { theme : THEME, report : copy( REPORT ) } );
	reasons.answer( 200, STATES() );
	check( '...each with its own words', text( reasons.mount ).indexOf( 'linkdir (' + T('converted/why/link') + ')' ) !== -1 && text( reasons.mount ).indexOf( 'Upper (' + T('converted/why/key') + ')' ) !== -1 );
}

// --- H. what the panel offers the catalogue of themes -------------------------------------------------------------------------

{
	const w = world();
	const hard = w.h.admin.theme.hard;

	check( 'the helpers of the hard change are exported as Nino.admin.theme.hard: the question, the word of the mode, the failure, the notices and what an activation said', typeof hard === 'object' && hard !== null
		&& [ 'dialog', 'tell', 'failed', 'announce', 'activated', 'words' ].every( function( name ) { return typeof hard[name] === 'function' } ) );

	const said = hard.activated( {
		state : '20231114221500-3', maintenance : false, built : false, resting : [ { part : 'header', contract : 'basis@^2.0', why : 'version', have : '1.0.0' } ], rejected : [ { block : 'hero-odd', why : 'a file' } ],
		unmet : { blocks : [ { block : 'hero-band', variant : '', pages : 1, frames : 1 }, { block : 'hero-probe', variant : 'plain', pages : 2, frames : 0 } ], looks : [ { component : 'section-wrap', look : 'band', pages : 2, frames : 1 } ] },
		more : { resting : 1, rejected : 1, blocks : 5, looks : 1 },
	} ).join('\n');

	check( 'what an activation said is a sentence for each: the state, the maintenance mode that did not start, the build that did not end, the parts that rest, the blocks the kernel does not list, and the blocks and looks the pages name that the theme lacks',
		said.indexOf( T('activated/maintenance') ) !== -1 && said.indexOf( T('activated/built') ) !== -1 && said.indexOf( 'header (basis@^2.0)' ) !== -1 && said.indexOf( 'hero-odd (a file)' ) !== -1
		&& said.indexOf( 'hero-band (2), hero-probe / plain (2)' ) !== -1 && said.indexOf( 'section-wrap / band (3)' ) !== -1 );
	check( '...the number of the entries that were cut off is said where the answer holds more than it lists', said.indexOf( w.h.ui.format( T('more'), 3 ) ) !== -1 );
	const frameSaid = hard.activated( {
		state : '', maintenance : true, built : true, resting : [], rejected : [], unmet : { blocks : [], looks : [], words : [ { side : 'header', word : 'landing', pages : 2 } ] }, more : { resting : 0, rejected : 0, blocks : 0, looks : 0, words : 1 },
		frames : { adopted : [ 'header' ], backup : '2026-12-01-101500-manual' },
	} ).join('\n');

	check( 'an activation that took over the header says it, with the backup, and names the words of frames that pages choose and the theme does not have',
		frameSaid.indexOf( w.h.ui.format( T('activated/frames'), '2026-12-01-101500-manual' ) ) !== -1 && frameSaid.indexOf( 'header / landing (2)' ) !== -1 );
	check( 'an activation that did nothing to say says nothing', hard.activated( { state : '', maintenance : true, built : true, resting : [], rejected : [], unmet : { blocks : [], looks : [] }, more : { resting : 0, rejected : 0, blocks : 0, looks : 0 } } ).length === 0 );

	// The dialog of an activation: no tick of the design, the maintenance tick where the account may
	let yes = null;

	hard.dialog( { title : T('activate/title'), message : 'm', design : false, mode : { on : false, may : true }, onYes : function( ticks ) { yes = ticks } } );
	check( 'the question of an activation has one tick - the maintenance mode, ticked - and hands it to the one who asked', ticks( w.dialog() ).length === 1 && ( w.press( T('activate/title') ), yes !== null && yes.maintenance === true && yes.design === false ) );
}

// --- F. the words -----------------------------------------------------------------------------------------------------------------

{
	const own = function( language ) { return Object.keys( words[language] ).filter( function( key ) { return key.indexOf('/_admin/theme/') === 0 || /^\/_admin\/error\/theme_/.test( key ) } ).sort() };

	check( 'both languages have the same keys under the panel and for its errors', JSON.stringify( own('en') ) === JSON.stringify( own('de') ) && own('en').length > 40 );
	check( 'every key the script asked for while the screens above were drawn has its words in both languages', Array.from( asked ).filter( function( key ) { return key.indexOf('/_admin/theme/') === 0 } ).every( function( key ) { return typeof words.en[key] === 'string' && words.en[key] !== '' && typeof words.de[key] === 'string' && words.de[key] !== '' } ) );
	check( 'the words of the two ticks and of the button that ends the mode are asked for', [ '/_admin/theme/restore/design', '/_admin/theme/restore/design-help', '/_admin/theme/maintenance/label', '/_admin/theme/maintenance/help', '/_admin/theme/maintenance/off' ].every( function( key ) { return asked.has( key ) } ) );
	check( 'no fill is empty in either language', own('en').every( function( key ) { return words.en[key] !== '' && words.de[key] !== '' } ) );
}

done();

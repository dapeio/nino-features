/**
 *	CrmSites		The websites of the clients on the surface of the CRM, the script of the package crm-sites. It docks to the places the surface offers and to no other: an entry of the rail and the page Websites behind it - the
 *					list of all websites (#websites), the form of a new one (#websites-new, #websites-new-k<id> with the client chosen) and one website (#website-<id>) -, the tab Websites on the card of a client, a need of the
 *					overview (the domains that run out) and the line of the test phase. What is drawn is the answer of the actions of the package (crm-sites/list, client, save, delete, key, fetch) and of the core (crm-clients/list).
 *
 *					The status of each website - what the website reported of itself - stands in the list, in the tab of the card of a client and, with everything it reported, on the page of the website: the badge of its state (a word and a sign
 *					as well as the colour), when the website was reached last, its versions of Nino and PHP, and those that are older than the ones of this site marked. The button Jetzt abrufen asks one website at once (crm-sites/fetch) for
 *					the owner who may write and for a website that has a key. A text of the website is in none of it: its findings are keys, and a key the package has no sentence for is shown as it is.
 *
 *					The list follows the division of the switch of the rail (Nino.crm.division): a website is of the division of its client. Whether the account may change anything is the page data of the package (write):
 *					without it every screen reads and none has a button that writes.
 *
 *					The key of a website is shown once: the answer that makes it goes straight into the dialog that shows it, and the script keeps it nowhere else - not in the website it holds, not in a variable that outlives the
 *					dialog, not in a node of the page. The dialog empties its field when it closes.
 */

( function( wn ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-sites' );
	const KEY = 'crm-sites';
	const own = crm.state.own( KEY, { q : '', sort : 'host', dir : 1 } );

	// The addresses: #websites, #websites-new, #websites-new-k<id of a client>, #website-<id>
	const NEW = /^websites-new(?:-k([1-9][0-9]{0,9}))?$/;
	const ONE = /^website-([1-9][0-9]{0,9})$/;

	// The states of a website and the look of the badge of each
	const STATES = [ 'planned', 'live', 'ended' ];
	const LOOK = { planned : 'info', live : 'ok', ended : 'muted' };

	// How many days ahead a domain that runs out is called so: the days the server looks ahead for the overview
	const SOON = 30;

	// The list that is open, for a change of the division of the rail: it is drawn again from what it holds
	const shown = { inner : null, draw : null };

	/**
	 *	@return		{boolean}									Whether the account may write: what the page data of the package say
	 */
	const writes = function() {

		const part = kit.data( KEY );

		return part !== null && typeof part === 'object' && part.write === true;
	};

	/**
	 *	@param		{Object}	site						As crm-sites/list has it
	 *
	 *	@return		{Object}									The badge of its state
	 */
	const stateBadge = function( site ) {
		return kit.badge( LOOK[site.state] ?? 'muted', kit.has( 'sites.state-'+ site.state ) === true ? kit.t( 'sites.state-'+ site.state ) : site.state );
	};

	/**
	 *	The days from today to a day, both as Y-m-d
	 *
	 *	@param		{string}	day
	 *
	 *	@return		{number}
	 */
	const daysTo = function( day ) {

		const at = function( text ) { return Date.UTC( Number( text.slice( 0, 4 ) ), Number( text.slice( 5, 7 ) ) - 1, Number( text.slice( 8, 10 ) ) ) };

		return Math.round( ( at( day ) - at( kit.today() ) ) / 86400000 );
	};

	/**
	 *	The day a domain is paid until, and - for a website that is not ended - the mark that says it runs out soon or has run out: a word, so that the colour is not the only sign
	 *
	 *	@param		{Object}	site
	 *
	 *	@return		{Array|string}
	 */
	const untilOf = function( site ) {

		if( site.domain_until === '' )
			return '';

		const left = daysTo( site.domain_until );

		if( site.state === 'ended' || left > SOON )
			return kit.dmy( site.domain_until );

		return [ kit.dmy( site.domain_until ), ' ', kit.badge( left < 0 ? 'bad' : 'warn', kit.t( left < 0 ? 'sites.until-over' : 'sites.until-soon' ) ) ];
	};

	/**
	 *	@param		{Object}	site
	 *
	 *	@return		{string}									Whether and since when the website has a key, as a sentence
	 */
	const keyOf = function( site ) {
		return site.key_set === true ? kit.t( 'sites.key-set', kit.dmy( site.key_set_at ) ) : kit.t( 'sites.key-none' );
	};

	/**
	 *	@param		{Object}	client					As crm-sites/list has it: id, number, title
	 *
	 *	@return		{string}
	 */
	const clientName = function( client ) {
		return client === null || client === undefined ? '' : ( client.title !== '' ? client.title : client.number );
	};

	// --- The status a website reported ----------------------------------------------------------------------------------

	// The states of the status in the order of how bad they are, each with the look of its badge: ok is green, a notice neutral, a warning and the maintenance mode yellow, an error and every try that got no answer red. A website that was never asked is
	// grey and not in the list: it has no place in the order of the bad and is last in every sort. The word of a state is in its badge - the colour is never the only sign
	const STATUSES = [ [ 'ok', 'ok' ], [ 'notice', 'info' ], [ 'maintenance', 'warn' ], [ 'warning', 'warn' ], [ 'error', 'bad' ], [ 'not-public', 'bad' ], [ 'no-name', 'bad' ], [ 'unknown-format', 'bad' ], [ 'too-big', 'bad' ], [ 'http', 'bad' ], [ 'redirect', 'bad' ], [ 'invalid', 'bad' ], [ 'unreachable', 'bad' ] ];

	// The sign before the word of a badge, by its look: a shape each, so that a person who does not see the colours tells them apart too
	const SIGNS = { ok : '✓', info : '○', warn : '▲', bad : '✕', muted : '–' };

	// What a status that reads none is: a website that was never asked
	const NEVER = { state : 'never', since : 0, tried : 0, success : 0, detail : '', nino : null, php : null, findings : [], facts : {}, older : { nino : false, php : false } };

	// The causes of an answer that is none (invalid), the words of each
	const CAUSES = [ 'sites.cause-key', 'sites.cause-clock', 'sites.cause-nino', 'sites.cause-sysadmin' ];

	// The findings of a website that have a sentence of the package, by key; the sentence of a key that begins with one of the others is too, with the key beside it. Any other key is shown as it is, with the note that it is the website's
	const FINDINGS = { 'backup-failed' : 'sites.finding-backup-failed', 'backup-stopped' : 'sites.finding-backup-stopped', 'run-aborted' : 'sites.finding-run-aborted', disk : 'sites.finding-disk' };
	const FINDING_BEGINS = [ [ 'manifest:', 'sites.finding-manifest' ], [ 'form-cap:', 'sites.finding-form-cap' ] ];

	// The last day of the years a time can be drawn for: a unix time beyond it is no time the page writes
	const LATEST = 253402300799;

	/**
	 *	@param		{*}				at
	 *
	 *	@return		{boolean}									Whether it is a unix time the page can write
	 */
	const timed = function( at ) {
		return Number.isInteger( at ) === true && at > 0 && at < LATEST;
	};

	/**
	 *	The status of a website as the page reads it: a field that is not what it should be is as if it were not there, a website with no status (an answer that has none) was never asked
	 *
	 *	@param		{Object}	site						As crm-sites/list has it
	 *
	 *	@return		{Object}									state, since, tried, success, detail, nino, php, findings, facts, older
	 */
	const statusOf = function( site ) {

		const raw = site.status;

		if( raw === null || typeof raw !== 'object' )
			return NEVER;

		const older = raw.older !== null && typeof raw.older === 'object' ? raw.older : {};
		const text = function( value ) { return typeof value === 'string' && value !== '' ? value : null };
		const time = function( value ) { return timed( value ) === true ? value : 0 };

		return {
			state : STATUSES.some( function( one ) { return one[0] === raw.state } ) === true ? raw.state : 'never',
			since : time( raw.since ), tried : time( raw.tried ), success : time( raw.success ),
			detail : typeof raw.detail === 'string' ? raw.detail : '',
			nino : text( raw.nino ), php : text( raw.php ),
			findings : Array.isArray( raw.findings ) === true ? raw.findings.filter( function( key ) { return typeof key === 'string' && key !== '' } ) : [],
			facts : raw.facts !== null && typeof raw.facts === 'object' ? raw.facts : {},
			older : { nino : older.nino === true, php : older.php === true },
		};
	};

	/**
	 *	@param		{string}	state
	 *
	 *	@return		{string}									The look of the badge of a state of the status
	 */
	const lookOf = function( state ) {

		const found = STATUSES.find( function( one ) { return one[0] === state } );

		return found === undefined ? 'muted' : found[1];
	};

	/**
	 *	@param		{Object}	status					As statusOf() has it
	 *
	 *	@return		{Object}									The badge of its state: the sign, the word - and the state for a script that asks
	 */
	const statusBadge = function( status ) {

		const look = lookOf( status.state );

		return kit.el( 'span', { class : 'badge st b-'+ look, dataset : { status : status.state } }, kit.el( 'span', { class : 'st-sign', 'aria-hidden' : 'true', text : SIGNS[look] } ), kit.t( 'sites.status-'+ status.state ) );
	};

	/**
	 *	@param		{number}	at							A unix time
	 *
	 *	@return		{string}									Y-m-dTH:i:sZ
	 */
	const isoOf = function( at ) {
		return new Date( at * 1000 ).toISOString().replace( /\.[0-9]{3}Z$/, 'Z' );
	};

	/**
	 *	How long ago a time was, in the unit that fits: the clock is the browser's, since the answers carry no time of the server - a time that lies ahead of it counts as no time ago
	 *
	 *	@param		{number}	at							A unix time
	 *
	 *	@return		{string}
	 */
	const ago = function( at ) {

		const seconds = Math.max( 0, Math.floor( Date.now() / 1000 ) - at );
		const unit = function( size, one, many ) {

			const count = Math.floor( seconds / size );

			return count === 1 ? kit.t( one ) : kit.t( many, count );
		};

		if( seconds < 60 )
			return kit.t( 'sites.ago-moment' );

		if( seconds < 3600 )
			return unit( 60, 'sites.ago-minute', 'sites.ago-minutes' );

		return seconds < 86400 ? unit( 3600, 'sites.ago-hour', 'sites.ago-hours' ) : unit( 86400, 'sites.ago-day', 'sites.ago-days' );
	};

	/**
	 *	@param		{number}	at							A unix time, 0 for none
	 *
	 *	@return		{Object|string}						How long ago it was, with the day and the time of day as its title; '' for none
	 */
	const seenOf = function( at ) {

		if( timed( at ) !== true )
			return '';

		const iso = isoOf( at );

		return kit.el( 'time', { datetime : iso, title : kit.stamp( iso ), text : ago( at ) } );
	};

	/**
	 *	@param		{number}	at							A unix time, 0 for none
	 *
	 *	@return		{Array|string}						The day and the time of day, and how long ago; '' for none
	 */
	const timeOf = function( at ) {

		if( timed( at ) !== true )
			return '';

		const iso = isoOf( at );

		return [ kit.el( 'time', { datetime : iso, text : kit.stamp( iso ) } ), ' (', ago( at ), ')' ];
	};

	/**
	 *	A version as the status has it. One that is older than the version of this site is marked by more than its colour: a sign, and a sentence that is read where the sign is not seen
	 *
	 *	@param		{string|null}	version
	 *	@param		{boolean}		older				Whether the website runs an older version than this site
	 *	@param		{string}		own					The version of this site
	 *
	 *	@return		{Object|string}
	 */
	const versionOf = function( version, older, own ) {

		if( version === null || version === '' )
			return '';

		if( older !== true )
			return version;

		const said = kit.t( 'sites.older', own );

		return kit.el( 'span', { class : 'ver older', title : said }, version, kit.el( 'span', { class : 'ver-sign', 'aria-hidden' : 'true', text : ' ↓' } ), kit.el( 'span', { class : 'ver-note', text : said } ) );
	};

	/**
	 *	@param		{*}				body						The answer of an action that has the versions of this site
	 *
	 *	@return		{Object}									nino and php of this site, '' for one that the answer does not have
	 */
	const ownOf = function( body ) {

		const own = body !== null && typeof body === 'object' && body.own !== null && typeof body.own === 'object' ? body.own : {};

		return { nino : typeof own.nino === 'string' ? own.nino : '', php : typeof own.php === 'string' ? own.php : '' };
	};

	/**
	 *	A line of the versions in a cell that has both: the name of the version and the version - nothing for a version the website did not report
	 *
	 *	@param		{string}	word						The key of the word of the version, Nino or PHP
	 *	@param		{string|null}	version
	 *	@param		{boolean}		older
	 *	@param		{string}		own
	 *
	 *	@return		{Object|null}
	 */
	const versionLine = function( word, version, older, own ) {
		return version === null ? null : kit.el( 'div', {}, kit.el( 'span', { class : 'muted', text : kit.t( word )+ ' ' } ), versionOf( version, older, own ) );
	};

	// The ranks of the forms of a version, as the order of the versions of PHP has them: a form that is none is below them all, a number counts as the plain release
	const FORMS = { dev : 0, alpha : 1, a : 1, beta : 2, b : 2, RC : 3, rc : 3, '#' : 4, pl : 5, p : 5 };

	/**
	 *	@param		{string}	part
	 *
	 *	@return		{number}									The rank of a part that is no number
	 */
	const formOf = function( part ) {
		return /^[0-9]+$/.test( part ) === true ? FORMS['#'] : ( Object.hasOwn( FORMS, part ) === true ? FORMS[part] : -1 );
	};

	/**
	 *	The order of two versions by the sequence of their numbers, as PHP's version_compare() has it: 2.0.9 is before 2.0.10, and 2.0.0-dev before 2.0.0
	 *
	 *	@param		{string}	x
	 *	@param		{string}	y
	 *
	 *	@return		{number}									-1, 0 or 1
	 */
	const versionOrder = function( x, y ) {

		const split = function( text ) {
			return text.replace( /[-_+]/g, '.' ).replace( /([0-9])([^0-9.])/g, '$1.$2' ).replace( /([^0-9.])([0-9])/g, '$1.$2' ).split( '.' ).filter( function( part ) { return part !== '' } );
		};
		const a = split( x );
		const b = split( y );

		for( let at = 0; at < Math.max( a.length, b.length ); at++ ) {

			// One goes on and the other does not: more numbers are more, a form (2.0.0-dev) is less than the plain release and a patch level (2.0.0-pl1) more
			if( a[at] === undefined || b[at] === undefined ) {

				const rest = a[at] === undefined ? b[at] : a[at];
				const sign = /^[0-9]+$/.test( rest ) === true || formOf( rest ) >= FORMS['#'] ? 1 : -1;

				return a[at] === undefined ? -sign : sign;
			}

			const numbers = /^[0-9]+$/.test( a[at] ) === true && /^[0-9]+$/.test( b[at] ) === true;
			const diff = numbers === true ? Number( a[at] ) - Number( b[at] ) : formOf( a[at] ) - formOf( b[at] );

			if( diff !== 0 )
				return diff < 0 ? -1 : 1;
		}

		return 0;
	};

	// --- The actions: the key and the deletion ---------------------------------------------------------------------------

	/**
	 *	Make the key of a website after the question, and show it once. The answer goes into the dialog and nowhere else; what the page learns of it is the day it was made
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	site						As crm-sites/list has it
	 *
	 *	@return		{Promise}									The day the key was made, '' where none was
	 */
	const makeKey = function( inner, site ) {

		let made = '';

		return kit.dialog( {
			title : kit.t( 'sites.key-title', site.host ),
			text : kit.t( site.key_set === true ? 'sites.key-ask-replace' : 'sites.key-ask' ),
			yes : kit.t( 'sites.key-make' ),
			run : function() {
				return inner.api( 'crm-sites/key', { id : site.id } ).then( function( answer ) {

					// A refusal is said in the dialog, which stays open
					if( answer.ok !== true )
						return kit.errorText( answer, 'sites.error-key' );

					made = answer.body.key_set_at;

					return { secret : { label : kit.t( 'sites.key-label' ), value : answer.body.key, note : kit.t( 'sites.key-once' ) }, note : kit.t( 'sites.key-where' ) };
				} );
			},
		} ).then( function() { return made } );
	};

	/**
	 *	Delete a website after the question
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	site
	 *
	 *	@return		{Promise}									true where it is gone
	 */
	const erase = function( inner, site ) {

		return kit.ask( { title : kit.t( 'sites.delete' ), text : kit.t( 'sites.delete-text', site.host ), yes : kit.t( 'sites.delete' ), danger : true } ).then( function( yes ) {

			if( yes !== true || inner.alive() !== true )
				return false;

			return inner.api( 'crm-sites/delete', { id : site.id } ).then( function( answer ) {

				if( answer.ok === true ) {
					kit.toast( kit.t( 'sites.deleted' ) );
					return true;
				}

				kit.failed( answer, 'sites.error-delete' );

				// A website that is not there is gone, as the person wanted
				return answer.status === 404;
			} );
		} );
	};

	/**
	 *	Ask a website for its status at once. A refusal is said in a toast with the sentence of its code (the website was asked a moment ago, another fetch runs, the website has no key) and nothing is asked a second time: the person presses the button once more
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	site						As crm-sites/list has it
	 *
	 *	@return		{Promise}									The answer of the action (status, own); null where it was refused
	 */
	const fetchNow = function( inner, site ) {

		return inner.api( 'crm-sites/fetch', { id : site.id } ).then( function( answer ) {

			if( answer.ok !== true ) {
				kit.failed( answer, 'sites.error-fetch' );
				return null;
			}

			return answer.body;
		} );
	};

	// --- The list of all websites ---------------------------------------------------------------------------------------

	/**
	 *	@param		{string}	key
	 *
	 *	@return		{Function}								The order of the list by a column: a day, a version or a text that is empty comes last, whichever way the list runs; the status is ordered by how bad it is, the versions by the sequence of their numbers
	 */
	const order = function( key ) {

		const value = function( site ) {

			const status = statusOf( site );

			switch( key ) {
				case 'client' : return clientName( site.client ).toLowerCase();
				case 'host' : return site.host;
				case 'state' : return STATES.indexOf( site.state );
				case 'golive' : return site.golive;
				case 'status' : return status.state === 'never' ? '' : STATUSES.findIndex( function( one ) { return one[0] === status.state } );
				case 'seen' : return status.success === 0 ? '' : status.success;
				case 'nino' : return status.nino ?? '';
				case 'php' : return status.php ?? '';
				default : return site.domain_until;
			}
		};

		return function( a, b ) {

			const x = value( a );
			const y = value( b );

			if( x === '' || y === '' )
				return x === y ? 0 : ( x === '' ? 1 : -1 );

			let diff;

			if( typeof x === 'number' )
				diff = x - y;
			else
				diff = key === 'nino' || key === 'php' ? versionOrder( x, y ) : x.localeCompare( y );

			return diff * own.dir || a.host.localeCompare( b.host );
		};
	};

	/**
	 *	@param		{Object}	inner
	 *
	 *	@return		{void}
	 */
	const list = function( inner ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		inner.api( 'crm-sites/list' ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'error.load', function() { inner.route() } );
				return;
			}

			shown.inner = inner;
			shown.draw = function() { drawList( inner, answer.body ) };
			shown.draw();
		} );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-sites/list has it
	 *
	 *	@return		{void}
	 */
	const drawList = function( inner, body ) {

		const division = crm.division.get();
		const query = own.q.trim().toLowerCase();
		const rows = body.sites.filter( function( site ) {

			if( division !== null && ( site.client === null || ( site.client.division || '' ) !== division ) )
				return false;

			return query === '' || ( site.host+ ' '+ clientName( site.client )+ ' '+ ( site.client === null ? '' : site.client.number )+ ' '+ site.package ).toLowerCase().includes( query );
		} ).sort( order( own.sort ) );
		const redraw = function( typing ) { inner.keepSearch( shown.draw, typing ) };
		// The status is first sorted the worst first: what needs a look is on top
		const heading = function( key, label ) { return inner.sortHead( own, key, label, false, redraw, key === 'status' ? -1 : 1 ) };
		const mine = ownOf( body );
		const stop = function( event ) { event.stopPropagation() };

		inner.reveal();

		inner.main.appendChild( inner.head( kit.t( 'sites.title' ), kit.el( 'span', { class : 'sub', text : rows.length === body.sites.length ? kit.t( body.sites.length === 1 ? 'sites.count-one' : 'sites.count', body.sites.length ) : kit.t( body.sites.length === 1 ? 'sites.count-of-one' : 'sites.count-of', rows.length, body.sites.length ) } ), kit.el( 'span', { class : 'grow' } ),
			inner.search( kit.t( 'sites.search' ), own.q, { input : function( event ) {
				own.q = event.target.value;
				redraw( true );
			} } ),
			writes() === true ? kit.link( '#websites-new', kit.t( 'sites.new' ), { class : 'btn primary', id : 'sites-new' } ) : null ) );

		// What the list is narrowed to is said: a list that is short for no reason a person can see is a list that is wrong
		if( division !== null )
			inner.main.appendChild( kit.el( 'p', { class : 'state-note', id : 'sites-division', text : kit.t( division === '' ? 'sites.division-none' : 'sites.division-some' ) } ) );

		kit.append( inner.main, [ inner.cardList( kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl', id : 'sites' },
			kit.el( 'thead', {}, kit.el( 'tr', {}, heading( 'client', kit.t( 'column.client' ) ), heading( 'host', kit.t( 'sites.column-host' ) ), heading( 'state', kit.t( 'sites.column-state' ) ), heading( 'status', kit.t( 'sites.column-status' ) ), heading( 'seen', kit.t( 'sites.column-seen' ) ), heading( 'nino', kit.t( 'sites.column-nino' ) ), heading( 'php', kit.t( 'sites.column-php' ) ),
				heading( 'golive', kit.t( 'sites.column-golive' ) ), heading( 'until', kit.t( 'sites.column-until' ) ) ) ),
			kit.el( 'tbody', {}, rows.length === 0
				? kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : '9', class : 'muted', text : kit.t( body.sites.length === 0 ? ( writes() === true ? 'sites.empty-new' : 'sites.empty' ) : 'sites.none' ) } ) )
				: rows.map( function( site ) {

					const status = statusOf( site );

					return kit.el( 'tr', { dataset : { id : site.id }, on : { click : function() { wn.location.hash = '#website-'+ site.id } } },
						kit.el( 'td', { class : 'wrap' }, site.client === null ? '' : kit.link( '#client-'+ site.client.id, clientName( site.client ), { on : { click : stop } } ) ),
						kit.el( 'td', { class : 'wrap' }, kit.link( '#website-'+ site.id, site.host ) ),
						kit.el( 'td', {}, stateBadge( site ) ),
						kit.el( 'td', {}, statusBadge( status ) ),
						kit.el( 'td', {}, seenOf( status.success ) ),
						kit.el( 'td', { class : 'num' }, versionOf( status.nino, status.older.nino, mine.nino ) ),
						kit.el( 'td', { class : 'num' }, versionOf( status.php, status.older.php, mine.php ) ),
						kit.el( 'td', { class : 'num', text : site.golive === '' ? '' : kit.dmy( site.golive ) } ),
						kit.el( 'td', { class : 'num until' }, untilOf( site ) ) );
				} ) ) ) ), 'websites', [ 'who', 'id', 'state', 'status', 'seen', 'nino:l', 'php:l', 'date:l', 'sub:l' ], own, redraw ) ] );
	};

	// A change of the division of the rail draws the list that is open once more: the rail's switch is the filter
	crm.division.listen( function() {
		if( shown.inner !== null && shown.inner.alive() === true && shown.draw !== null )
			shown.draw();
	} );

	// --- The form -------------------------------------------------------------------------------------------------------

	/**
	 *	The form of a website: a new one, or the one that is changed. Its controls are named for the fields of the action, so that a refusal of the server stands at the field it names
	 *
	 *	@param		{Object}	spec						clients (those that can be chosen), site (as crm-sites/list has it; null for a new one), preset (the number of the client of a new one)
	 *
	 *	@return		{Object}									form, list and posts()
	 */
	const makeForm = function( spec ) {

		const form = kit.formOf();
		const site = spec.site;
		const chooser = kit.clientField( { id : 'f-client_id', placeholder : kit.t( 'sites.pick-client' ) }, spec.clients, site === null ? spec.preset : ( site.client === null ? '' : site.client.number ) );
		const rows = [
			{ name : 'client_id', label : kit.t( 'sites.f-client' ), control : chooser.input, node : chooser.node, picker : chooser },
			{ name : 'host', label : kit.t( 'sites.f-host' ), control : kit.el( 'input', { id : 'f-host', type : 'text', maxlength : '253', autocomplete : 'off', autocapitalize : 'none', spellcheck : 'false', value : site === null ? '' : site.host } ), hint : kit.t( 'sites.hint-host' ) },
			{ name : 'state', label : kit.t( 'sites.f-state' ), control : kit.el( 'select', { id : 'f-state', value : site === null ? 'planned' : site.state }, STATES.map( function( state ) { return kit.el( 'option', { value : state, text : kit.t( 'sites.state-'+ state ) } ) } ) ) },
			{ name : 'golive', label : kit.t( 'sites.f-golive' ), control : kit.el( 'input', { id : 'f-golive', type : 'date', value : site === null ? '' : site.golive } ), hint : kit.t( 'form.optional' ) },
			{ name : 'package', label : kit.t( 'sites.f-package' ), control : kit.el( 'input', { id : 'f-package', type : 'text', maxlength : '120', autocomplete : 'off', value : site === null ? '' : site.package } ), hint : kit.t( 'sites.hint-package' ) },
			{ name : 'domain_until', label : kit.t( 'sites.f-until' ), control : kit.el( 'input', { id : 'f-domain_until', type : 'date', value : site === null ? '' : site.domain_until } ), hint : kit.t( 'sites.hint-until' ) },
			{ name : 'note', label : kit.t( 'sites.f-note' ), control : kit.el( 'textarea', { id : 'f-note', rows : 4, maxlength : '2000', value : site === null ? '' : site.note } ), hint : kit.t( 'form.optional' ) },
		];
		const fields = kit.formList( rows, form );

		/**
		 *	What the form says, checked as far as only the page can: a client is chosen and the host is not empty. The rest is the server's, and it says at the field what is wrong
		 *
		 *	@return		{Object}								post, or problem ([ control, key of the sentence ])
		 */
		const posts = function() {

			const values = kit.valuesOfForm( form );
			const client = spec.clients.find( function( one ) { return one.number === chooser.value() } );

			if( client === undefined )
				return { problem : [ 'client_id', 'sites.err-client' ] };

			if( values.host.trim() === '' )
				return { problem : [ 'host', 'sites.err-host' ] };

			const post = { client_id : String( client.id ), host : values.host.trim(), state : values.state, golive : values.golive, package : values.package.trim(), domain_until : values.domain_until, note : values.note };

			if( site !== null )
				post.id = site.id;

			return { post : post };
		};

		return { form : form, list : fields, posts : posts };
	};

	/**
	 *	Say what is wrong with a form and put the person at it
	 *
	 *	@param		{Object}	form
	 *	@param		{Array}		problem					[ control, key of the sentence ]
	 *
	 *	@return		{void}
	 */
	const problemAt = function( form, problem ) {

		const control = form.controls[problem[0]];

		control.classList.add( 'err' );
		control.setAttribute( 'aria-invalid', 'true' );
		form.notes[problem[0]].textContent = kit.t( problem[1] );
		control.focus();
		kit.toast( kit.t( problem[1] ), true );
	};

	/**
	 *	Forget what the last check said at the controls of a form
	 *
	 *	@param		{Object}	form
	 *
	 *	@return		{void}
	 */
	const unmark = function( form ) {

		Object.keys( form.controls ).forEach( function( name ) {
			form.controls[name].classList.remove( 'err' );
			form.controls[name].removeAttribute( 'aria-invalid' );
			form.notes[name].textContent = '';
		} );
	};

	/**
	 *	The screen of a new website: #websites-new, or #websites-new-k<id> with the client chosen
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	where						client: the id of the client, '' for none
	 *
	 *	@return		{void}
	 */
	const draftNew = function( inner, where ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		inner.api( 'crm-clients/list' ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'error.load', function() { inner.route() } );
				return;
			}

			if( writes() !== true ) {
				inner.reveal();
				inner.main.appendChild( inner.head( kit.t( 'sites.title' ) ) );
				inner.main.appendChild( kit.note( 'bad', kit.t( 'sites.forbidden' ) ) );
				return;
			}

			const clients = answer.body.clients.filter( function( client ) { return client.active === true } );
			const chosen = clients.find( function( client ) { return String( client.id ) === where.client } );

			drawNew( inner, clients, chosen === undefined ? '' : chosen.number );
		} );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Array}		clients
	 *	@param		{string}	preset					The number of the client chosen
	 *
	 *	@return		{void}
	 */
	const drawNew = function( inner, clients, preset ) {

		const made = makeForm( { clients : clients, site : null, preset : preset } );
		const form = made.form;
		const create = kit.el( 'button', { type : 'submit', class : 'btn primary', id : 'site-create', title : kit.t( 'save.shortcut' ), text : kit.t( 'sites.create' ) } );
		let creating = false;

		const submit = function( event ) {

			event.preventDefault();

			if( creating === true )
				return;

			unmark( form );

			const result = made.posts();

			if( result.problem !== undefined ) {
				problemAt( form, result.problem );
				return;
			}

			creating = true;
			create.disabled = true;

			inner.api( 'crm-sites/save', result.post ).then( function( answer ) {

				creating = false;
				create.disabled = false;

				if( answer.ok !== true ) {
					inner.refuseAt( form, answer, 'sites.error-save' );
					return;
				}

				kit.toast( kit.t( 'sites.made', result.post.host ) );

				if( inner.alive() === true ) {
					form.dirty = false;
					wn.location.hash = '#website-'+ answer.body.site.id;
				}
			} );
		};

		inner.reveal();

		const box = kit.el( 'form', { id : 'site-form', novalidate : 'novalidate', on : { submit : submit } },
			inner.head( kit.t( 'sites.new-title' ), kit.el( 'span', { class : 'grow' } ), kit.link( '#websites', kit.t( 'form.cancel' ), { class : 'btn', id : 'site-abort' } ), create ),
			kit.el( 'div', { class : 'card pad' }, made.list ) );

		inner.main.appendChild( inner.crumb( '#websites', kit.t( 'sites.title' ), kit.t( 'sites.new-title' ).toLowerCase() ) );
		inner.main.appendChild( box );
		kit.submitter( 'new-site', box, create, function() { return form.dirty === true } );
		made.form.controls.host.focus();
	};

	// --- One website ----------------------------------------------------------------------------------------------------

	/**
	 *	@param		{Object}	inner
	 *	@param		{string}	id
	 *
	 *	@return		{void}
	 */
	const one = function( inner, id ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		Promise.all( [ inner.api( 'crm-sites/list' ), inner.api( 'crm-clients/list' ) ] ).then( function( answers ) {

			if( inner.alive() !== true )
				return;

			const failure = answers.find( function( answer ) { return answer.ok !== true } );

			if( failure !== undefined ) {
				inner.loadFailed( failure, 'error.load', function() { inner.route() } );
				return;
			}

			const site = answers[0].body.sites.find( function( found ) { return String( found.id ) === id } );

			if( site === undefined ) {
				inner.reveal();
				inner.main.appendChild( inner.head( kit.t( 'sites.title' ) ) );
				inner.main.appendChild( kit.note( 'bad', kit.el( 'span', { id : 'site-gone', text : kit.t( 'sites.gone' ) } ), ' ', kit.link( '#websites', kit.t( 'sites.back' ) ) ) );
				return;
			}

			drawOne( inner, { site : site, clients : answers[1].body.clients, own : ownOf( answers[0].body ), editing : false, info : null, status : null } );
		} );
	};

	/**
	 *	The facts of the website, or - after Edit - the form that changes it
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Object}
	 */
	const infoCard = function( inner, view ) {

		const site = view.site;

		if( view.editing === false ) {

			kit.unsaver( 'site' );

			// The button asks the website for its status at once, and is shut while the question is asked: a second press is not a second question. A website with no key cannot be asked
			const fetching = writes() !== true || site.key_set !== true ? null : kit.el( 'button', { type : 'button', class : 'btn', id : 'site-fetch', text : kit.t( 'sites.fetch' ), on : { click : function() {

				fetching.disabled = true;

				fetchNow( inner, site ).then( function( body ) {

					if( inner.alive() !== true )
						return;

					fetching.disabled = false;

					if( body === null )
						return;

					site.status = body.status;
					view.own = ownOf( body );
					view.status.replaceWith( view.status = statusCard( view ) );
					kit.toast( kit.t( 'sites.fetched' ) );
				} );
			} } } );
			const buttons = writes() !== true ? null : kit.el( 'div', { class : 'actions top' },
				kit.el( 'button', { type : 'button', class : 'btn', id : 'site-edit', text : kit.t( 'sites.edit' ), on : { click : function() {
					view.editing = true;
					view.info.replaceWith( view.info = infoCard( inner, view ) );
					view.info.querySelector( 'input' ).focus();
				} } } ),
				fetching,
				kit.el( 'button', { type : 'button', class : 'btn', id : 'site-key', text : kit.t( 'sites.key-make' ), on : { click : function() {
					makeKey( inner, site ).then( function( at ) {

						if( at === '' || inner.alive() !== true )
							return;

						site.key_set = true;
						site.key_set_at = at;
						view.info.replaceWith( view.info = infoCard( inner, view ) );
						view.info.querySelector( '#site-key' ).focus();
					} );
				} } } ),
				kit.el( 'button', { type : 'button', class : 'btn danger', id : 'site-delete', text : kit.t( 'sites.delete' ), on : { click : function() {
					erase( inner, site ).then( function( gone ) {
						if( gone === true && inner.alive() === true )
							wn.location.hash = '#client-'+ site.client_id+ '-sites';
					} );
				} } } ) );

			return kit.el( 'div', { class : 'card pad', id : 'site-info' }, kit.el( 'h3', { text : kit.t( 'sites.card' ) } ), kit.kv( [
				[ kit.t( 'sites.f-client' ), site.client === null ? '' : kit.link( '#client-'+ site.client.id, site.client.number+ ' · '+ clientName( site.client ) ) ],
				[ kit.t( 'sites.f-state' ), stateBadge( site ) ],
				[ kit.t( 'sites.f-golive' ), site.golive === '' ? '' : kit.dmy( site.golive ) ],
				[ kit.t( 'sites.f-package' ), site.package ],
				[ kit.t( 'sites.f-until' ), untilOf( site ) ],
				[ kit.t( 'sites.f-key' ), kit.el( 'span', { id : 'site-key-state', text : keyOf( site ) } ) ],
				[ kit.t( 'sites.f-note' ), site.note === '' ? '' : kit.el( 'span', { class : 'pre', text : site.note } ) ],
			] ), buttons );
		}

		const made = makeForm( { clients : view.clients.filter( function( client ) { return client.active === true || client.id === site.client_id } ), site : site, preset : '' } );
		const form = made.form;
		const save = kit.el( 'button', { type : 'submit', class : 'btn primary', id : 'site-save', title : kit.t( 'save.shortcut' ), text : kit.t( 'form.save' ) } );
		let saving = false;

		const box = kit.el( 'form', { class : 'card pad', id : 'site-info', novalidate : 'novalidate', on : { submit : function( event ) {

			event.preventDefault();

			if( saving === true )
				return;

			unmark( form );

			const result = made.posts();

			if( result.problem !== undefined ) {
				problemAt( form, result.problem );
				return;
			}

			saving = true;
			save.disabled = true;

			inner.api( 'crm-sites/save', result.post ).then( function( answer ) {

				saving = false;
				save.disabled = false;

				if( answer.ok !== true ) {
					inner.refuseAt( form, answer, 'sites.error-save' );
					return;
				}

				form.dirty = false;
				kit.toast( kit.t( 'sites.saved' ) );

				if( inner.alive() === true ) {
					view.site = answer.body.site;

					// The answer of a save is the website as the directory has it, with no status: what the website reported stays
					view.site.status = site.status;
					view.site.client = view.clients.find( function( client ) { return client.id === view.site.client_id } ) ?? site.client;
					view.editing = false;
					drawOne( inner, view );
				}
			} );
		} } }, kit.el( 'h3', { text : kit.t( 'sites.card' ) } ), made.list,
			kit.el( 'div', { class : 'actions top' }, save, kit.el( 'button', { type : 'button', class : 'btn', id : 'site-cancel', text : kit.t( 'form.cancel' ), on : { click : function() {
				form.dirty = false;
				view.editing = false;
				view.info.replaceWith( view.info = infoCard( inner, view ) );
				view.info.querySelector( '#site-edit' ).focus();
			} } } ) ) );

		kit.submitter( 'site', box, save, function() { return form.dirty === true } );

		return box;
	};

	/**
	 *	@param		{number}	bytes
	 *
	 *	@return		{string}									The size in the unit that fits, with the decimal sign of the language
	 */
	const sizeOf = function( bytes ) {

		const units = [ 'B', 'KB', 'MB', 'GB', 'TB' ];
		let value = bytes;
		let at = 0;

		while( value >= 1024 && at < units.length - 1 ) {
			value /= 1024;
			at++;
		}

		const text = at === 0 ? String( value ) : ( Math.round( value * 10 ) / 10 ).toFixed( 1 );

		return ( kit.format.locale() === 'de_DE' ? text.replace( '.', ',' ) : text )+ ' '+ units[at];
	};

	/**
	 *	One finding of a website. A sentence is the package's own, where it has one; the key stands beside it where the key says more (the directory of a manifest), and alone with a note that it is the website's where the package has no sentence - the
	 *	sentence of the website itself is never in the status, and never shown
	 *
	 *	@param		{string}	key
	 *
	 *	@return		{Object}
	 */
	const findingOf = function( key ) {

		const begun = FINDING_BEGINS.find( function( one ) { return key.startsWith( one[0] ) } );
		const word = Object.hasOwn( FINDINGS, key ) === true ? FINDINGS[key] : ( begun === undefined ? null : begun[1] );

		if( word === null )
			return kit.el( 'li', { dataset : { finding : key } }, kit.el( 'code', { text : key } ), ' ', kit.el( 'span', { class : 'muted', text : kit.t( 'sites.finding-note' ) } ) );

		return kit.el( 'li', { dataset : { finding : key } }, kit.t( word ), begun === undefined ? null : [ ' ', kit.el( 'code', { text : key } ) ] );
	};

	/**
	 *	The facts a website reported, each as a line: a number, or - where the website had none - that it is not known
	 *
	 *	@param		{Object}	facts
	 *
	 *	@return		{Array}										Pairs for kit.kv()
	 */
	const factsOf = function( facts ) {

		const known = function( value ) { return Number.isInteger( value ) === true && value >= 0 };
		const number = function( name ) { return known( facts[name] ) === true ? String( facts[name] ) : kit.t( 'sites.fact-unknown' ) };
		const age = facts.backupAge;
		const days = known( age ) === false ? kit.t( 'sites.fact-unknown' ) : ( age === 0 ? kit.t( 'sites.fact-today' ) : ( age === 1 ? kit.t( 'sites.ago-day' ) : kit.t( 'sites.ago-days', age ) ) );

		return [
			[ kit.t( 'sites.fact-backup' ), days ],
			[ kit.t( 'sites.fact-log' ), number( 'logErrors' ) ],
			[ kit.t( 'sites.fact-mail' ), known( facts.mailFailed ) === false ? kit.t( 'sites.fact-unknown' ) : kit.t( facts.mailFailed > 0 ? 'sites.fact-yes' : 'sites.fact-no' ) ],
			[ kit.t( 'sites.fact-locked' ), number( 'locked' ) ],
			[ kit.t( 'sites.fact-refused' ), number( 'refused' ) ],
			[ kit.t( 'sites.fact-disk' ), known( facts.diskFree ) === true && known( facts.diskTotal ) === true ? kit.t( 'sites.fact-disk-of', sizeOf( facts.diskFree ), sizeOf( facts.diskTotal ) ) : kit.t( 'sites.fact-unknown' ) ],
		];
	};

	/**
	 *	The key of the sentence for the state of a website. A website that was never asked has three: the run asks only websites that are live and have a key, so the sentence says what the person waits for - the key to be made, or the
	 *	website to go live, which the button of the owner does not wait for
	 *
	 *	@param		{Object}	site
	 *	@param		{Object}	status					As statusOf() has it
	 *
	 *	@return		{string}
	 */
	const aboutKey = function( site, status ) {

		if( status.state !== 'never' )
			return 'sites.about-'+ status.state;

		if( site.key_set !== true )
			return 'sites.about-never-keyless';

		return site.state === 'live' ? 'sites.about-never' : 'sites.about-never-idle';
	};

	/**
	 *	The status of one website: the state with a sentence of its own, what it comes from (an answer that is none has its causes, a redirect what to do), when it began and was tried and reached, the versions, and - of an answer that the website gave
	 *	once - the findings and the facts it reported. A text of the website is in none of it
	 *
	 *	@param		{Object}	view						site and own
	 *
	 *	@return		{Object}
	 */
	const statusCard = function( view ) {

		const status = statusOf( view.site );
		const mine = view.own ?? ownOf( null );
		const answered = status.success > 0;
		const about = [ kit.el( 'p', { class : 'status-about', id : 'site-status-about', text : kit.t( aboutKey( view.site, status ) ) } ) ];

		if( status.state === 'invalid' )
			about.push( kit.el( 'p', { class : 'status-about' }, kit.t( 'sites.causes' ) ), kit.el( 'ul', { class : 'status-list', id : 'site-status-causes' }, CAUSES.map( function( key ) { return kit.el( 'li', { text : kit.t( key ) } ) } ) ) );

		const kids = [
			kit.el( 'h3', { text : kit.t( 'sites.column-status' ) } ),
			kit.el( 'div', { id : 'site-status-head' }, statusBadge( status ), about ),
			kit.kv( [
				[ kit.t( status.state === 'unreachable' ? 'sites.s-detail' : 'sites.s-code' ), status.state === 'unreachable' || status.state === 'http' || status.state === 'redirect' ? status.detail : '' ],
				[ kit.t( 'sites.s-since' ), timeOf( status.since ) ],
				[ kit.t( 'sites.s-tried' ), timeOf( status.tried ) ],
				[ kit.t( 'sites.column-seen' ), timeOf( status.success ) ],
				[ kit.t( 'sites.column-nino' ), versionOf( status.nino, status.older.nino, mine.nino ) ],
				[ kit.t( 'sites.column-php' ), versionOf( status.php, status.older.php, mine.php ) ],
			] ),
		];

		// What a website reported is shown once it has reported: findings and facts are what it said last
		if( answered === true )
			kids.push( kit.el( 'h3', { class : 'sub', text : kit.t( 'sites.findings' ) } ), status.findings.length === 0 ? kit.el( 'p', { class : 'state-note', id : 'site-findings-none', text : kit.t( 'sites.findings-none' ) } ) : kit.el( 'ul', { class : 'status-list', id : 'site-findings' }, status.findings.map( findingOf ) ),
				kit.el( 'h3', { class : 'sub', text : kit.t( 'sites.facts' ) } ), kit.el( 'div', { id : 'site-facts' }, kit.kv( factsOf( status.facts ) ) ) );

		return kit.el( 'div', { class : 'card pad', id : 'site-status' }, kids );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const drawOne = function( inner, view ) {

		const site = view.site;

		inner.reveal();

		inner.main.appendChild( inner.crumb( '#websites', kit.t( 'sites.title' ), site.host ) );
		inner.main.appendChild( inner.head( kit.el( 'h1', { text : site.host } ), stateBadge( site ) ) );

		view.info = infoCard( inner, view );
		inner.main.appendChild( view.info );
		view.status = statusCard( view );
		inner.main.appendChild( view.status );
	};

	// --- The tab of the card of a client --------------------------------------------------------------------------------

	/**
	 *	The tab Websites: the websites of the client, each with the ways to change it, delete it and make its key
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	record					The data of the card
	 *
	 *	@return		{Object}
	 */
	const tab = function( inner, record ) {

		const box = kit.el( 'div', { id : 'client-sites' }, kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );
		const client = record.client;

		// What the person did took the button the focus was on: after the list is drawn the focus goes to the selector it is given, to the new button or, with none of them, to the box
		const fill = function( focus ) {

			inner.api( 'crm-sites/client', { client_id : String( client.id ) } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				kit.clear( box );

				if( answer.ok !== true ) {
					box.appendChild( kit.note( 'bad', inner.failed( answer, 'error.load' ) ) );
					return;
				}

				const can = writes() === true;
				const sites = answer.body.sites;
				const mine = ownOf( answer.body );
				const rows = sites.map( function( site ) {

					const status = statusOf( site );

					const name = function( word ) { return word+ ' '+ site.host };
					const edit = kit.iconButton( 'pencil', kit.t( 'sites.edit' ), { class : 'btn sm quiet', id : 'site-edit-'+ site.id, on : { click : function() { wn.location.hash = '#website-'+ site.id } } } );
					const key = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'site-key-'+ site.id, text : kit.t( 'sites.key-make' ), 'aria-label' : name( kit.t( 'sites.key-make' ) ), on : { click : function() {
						makeKey( inner, site ).then( function( at ) { if( at !== '' && inner.alive() === true ) fill( '#site-key-'+ site.id ) } );
					} } } );
					// A website with no key cannot be asked; the button is shut while the question is asked, and the list is drawn anew with the new status after it
					const get = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'site-fetch-'+ site.id, text : kit.t( 'sites.fetch' ), 'aria-label' : name( kit.t( 'sites.fetch' ) ), on : { click : function() {

						get.disabled = true;

						fetchNow( inner, site ).then( function( body ) {

							if( inner.alive() !== true )
								return;

							if( body === null )
								get.disabled = false;
							else
								fill( '#site-fetch-'+ site.id );
						} );
					} } } );
					const remove = kit.iconButton( 'trash-2', kit.t( 'sites.delete' ), { class : 'btn sm quiet', danger : true, id : 'site-delete-'+ site.id, on : { click : function() {
						erase( inner, site ).then( function( gone ) { if( gone === true && inner.alive() === true ) fill( '' ) } );
					} } } );

					edit.setAttribute( 'aria-label', name( kit.t( 'sites.edit' ) ) );
					remove.setAttribute( 'aria-label', name( kit.t( 'sites.delete' ) ) );

					return kit.el( 'tr', { dataset : { id : site.id }, on : { click : function() { wn.location.hash = '#website-'+ site.id } } },
						kit.el( 'td', { class : 'wrap' }, kit.link( '#website-'+ site.id, site.host ) ),
						kit.el( 'td', {}, stateBadge( site ) ),
						kit.el( 'td', {}, statusBadge( status ), status.success > 0 ? kit.el( 'div', { class : 'seen' }, seenOf( status.success ) ) : null ),
						kit.el( 'td', { class : 'num' }, versionLine( 'sites.column-nino', status.nino, status.older.nino, mine.nino ), versionLine( 'sites.column-php', status.php, status.older.php, mine.php ) ),
						kit.el( 'td', { class : 'num', text : site.golive === '' ? '' : kit.dmy( site.golive ) } ),
						kit.el( 'td', { class : 'num until' }, untilOf( site ) ),
						kit.el( 'td', { class : 'wrap', text : keyOf( site ) } ),
						kit.el( 'td', { class : 'acts', on : { click : function( event ) { event.stopPropagation() } } }, can === true ? [ edit, ' ', site.key_set === true ? [ get, ' ' ] : null, key, ' ', remove ] : null ) );
				} );

				kit.append( box, [
					can === true && client.active === true ? kit.el( 'div', { class : 'actions top' }, kit.link( '#websites-new-k'+ client.id, kit.t( 'sites.new' ), { class : 'btn primary', id : 'client-site-new' } ) ) : null,
					kit.cardList( kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl', id : 'client-sites-list' },
						kit.el( 'thead', {}, kit.el( 'tr', {}, kit.el( 'th', { scope : 'col', text : kit.t( 'sites.column-host' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'sites.column-state' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'sites.column-status' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'sites.column-versions' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'sites.column-golive' ) } ),
							kit.el( 'th', { scope : 'col', text : kit.t( 'sites.column-until' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'sites.column-key' ) } ), kit.el( 'th', { scope : 'col' } ) ) ),
						kit.el( 'tbody', {}, rows.length === 0
							? kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : '8', class : 'muted', text : kit.t( 'sites.client-empty' ) } ) )
							: rows ) ) ), 'client-websites', [ 'id', 'state', 'status', 'ver', 'date:l', 'sub:l', 'key', 'acts' ] ) ] );

				if( typeof focus === 'string' ) {

					const next = ( focus === '' ? null : box.querySelector( focus ) ) ?? box.querySelector( '#client-site-new' ) ?? box;

					if( next === box )
						next.setAttribute( 'tabindex', '-1' );

					next.focus();
				}
			} );
		};

		fill();

		return box;
	};

	crm.pages.add( { key : 'websites', hash : [ 'websites', 'website' ], title : function() { return kit.t( 'sites.title' ) }, parse : function( text ) {

		if( text === 'websites' )
			return { screen : 'list' };

		let found = NEW.exec( text );

		if( found !== null )
			return { screen : 'new', client : found[1] === undefined ? '' : found[1] };

		found = ONE.exec( text );

		return found === null ? null : { screen : 'one', id : found[1] };
	}, draw : function( inner, where ) {

		shown.inner = null;
		shown.draw = null;

		if( where.screen === 'new' )
			draftNew( inner, where );
		else if( where.screen === 'one' )
			one( inner, where.id );
		else
			list( inner );

		return null;
	} } );

	crm.menu.add( { key : 'websites', word : function() { return kit.t( 'sites.nav' ) }, rank : 80, page : 'websites' } );

	crm.cards.addTab( 'client', { key : 'sites', word : function() { return kit.t( 'sites.tab' ) }, rank : 350, count : function( record ) {

		const part = record.client.packages !== null && typeof record.client.packages === 'object' && record.client.packages[KEY] !== undefined ? record.client.packages[KEY] : null;

		return part !== null && Number.isInteger( part.count ) === true && part.count > 0 ? part.count : null;
	}, draw : tab } );

	// --- What needs the owner, the test phase ---------------------------------------------------------------------------

	/**
	 *	@param		{number}	left						The days from today to the day the domain is paid until: below nought for a day that has passed
	 *
	 *	@return		{string}
	 */
	const leftOf = function( left ) {

		if( left < 0 )
			return left === -1 ? kit.t( 'sites.need-over-one' ) : kit.t( 'sites.need-over', -left );

		return left === 0 ? kit.t( 'sites.need-today' ) : ( left === 1 ? kit.t( 'sites.need-tomorrow' ) : kit.t( 'sites.need-in', left ) );
	};

	crm.overview.addNeed( { key : 'domains', draw : function( page, need ) {

		const lines = need.items.map( function( item ) {
			return page.el( 'li', { dataset : { site : item.id } }, page.el( 'span', {}, page.el( 'span', { class : item.left < 0 ? 'dot bad' : 'dot warn' } ), page.link( '#website-'+ item.id, item.host, { class : 'needs-domain' } ), ' · '+ item.client_title+ ' · '+ leftOf( item.left ) ) );
		} );

		if( need.count > need.items.length )
			lines.push( page.el( 'li', { class : 'muted' }, page.link( '#websites', page.t( need.count - need.items.length === 1 ? 'sites.need-more-one' : 'sites.need-more', need.count - need.items.length ) ) ) );

		return lines;
	} } );

	crm.wipe.addCount( { key : 'sites', rank : 80, goes : function() { return kit.t( 'sites.wipe-goes' ) }, count : function( page, number ) { return page.t( 'sites.wipe-count', number ) } } );

}( window ) );

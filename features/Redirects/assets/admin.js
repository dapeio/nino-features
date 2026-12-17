/**
 *	Nino features
 *	admin.js		The panel of the Redirects feature: the rules in a table with a search and
 *							a dialog for one rule, the addresses nothing answered with the one button
 *							that makes a rule of one, and the probe as a view of its own (see
 *							Modules\Redirects\Admin beside this file). Built from the blocks of the
 *							workbench: panel(), tabs(), table(), formDialog(), confirm(), actionBar().
 *
 *							The addresses are #redirects (the rules), #redirects/redirects/@missing (the
 *							addresses nothing answered) and #redirects/redirects/@probe (the probe).
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const t = function( key ) { return Nino.content.getText( key ) };
	const el = function( tag, className, text ) { return Nino.adminUi.el( tag, className, text ) };

	// What the last answer of the server holds, and what the screen keeps of its own: the tab that is open, what each search holds, the sentences a save warned with
	const S = { rules : [], routes : [], misses : [], statuses : [], recording : true, limit : 0, notes : [], tab : 'rules', query : { rules : '', missing : '' }, warned : [] };

	let tabs = null;

	// The tables as the screen holds them - the handle that setRows() is called on, so that what a run of several deletions leaves chosen stays chosen - and the
	// elements that hold them. draw() makes new ones, so a handle that is not the one in the screen any more belongs to a screen that is gone
	const T = { rules : null, missing : null, rulesMount : null, missingMount : null };

	// True while a run of several requests is out: the bar of the chosen rows is locked, and a request of one row waits for it
	const RUN = { on : false };


	// A time the way the workbench writes a date: the German way round in German, the year first in any other language, no seconds
	const dateOf = function( value ) {

		const parts = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2})/.exec( String( value ) );

		if( parts === null )
			return String( value ) === '' ? '\u2013' : String( value );

		return ( String( dc.documentElement.lang ).slice( 0, 2 ) === 'de' ? parts[3]+ '.'+ parts[2]+ '.'+ parts[1] : parts[1]+ '-'+ parts[2]+ '-'+ parts[3] )+ ', '+ parts[4];
	};

	// The address of each tab and of the probe: the rules are the screen as it starts, the others are words
	const tabParts = function( key ) { return key === 'rules' ? [] : [ Nino.admin.router.word( key ) ] };

	// --- one rule, in a dialog ------------------------------------------------------------------------------------------------------

	// The field a refusal is about: the code of the refusal says it
	const FIELD = { redirects_from : 'from', redirects_taken : 'from', redirects_loop_self : 'from', redirects_loop_subtree : 'from', redirects_loop_chain : 'to', redirects_to : 'to', redirects_status : 'status' };

	const pagesList = function() {

		const list = el( 'datalist' );

		list.id = 'redirects-pages';

		S.routes.forEach( function( route ) {

			const option = el( 'option' );

			option.value = route.path;

			if( route.label !== route.path )
				option.label = route.label;

			list.appendChild( option );
		} );

		return list;
	};

	/**
	 *	The dialog of one rule: four fields. A new rule is made in it, an old one edited - the old address a rule had when the dialog
	 *	opened is what the save renames from
	 *
	 *	@param		{Object}		rule				{ from, to, status, subtree, was }
	 *	@param		{Element}		[opener]		What had the focus
	 */
	const openRule = function( rule, opener ) {

		const body = el( 'div', 'nino-admin-dialog-fields' );

		const from = Nino.adminUi.textField( { key : 'from', label : t('/_admin/redirects/label/from'), help : t('/_admin/redirects/help/from'), value : rule.from, placeholder : t('/_admin/redirects/placeholder/from'), required : true, maxLength : 253 } );
		const to = Nino.adminUi.textField( { key : 'to', label : t('/_admin/redirects/label/to'), help : t('/_admin/redirects/help/to'), value : rule.to, placeholder : t('/_admin/redirects/placeholder/to'), required : true, maxLength : 2000 } );
		const status = Nino.adminUi.selectField( {
			key : 'status', label : t('/_admin/redirects/label/status'), help : t('/_admin/redirects/help/status'), value : String( rule.status ),
			options : S.statuses.map( function( code ) { return { value : String( code ), label : t( '/_admin/redirects/status/'+ code ) } } ),
		} );
		const subtree = Nino.adminUi.switchField( { key : 'subtree', checked : rule.subtree === true, label : t('/_admin/redirects/label/subtree'), help : t('/_admin/redirects/help/subtree') } );

		// The pages of this site a target is picked from: the free text stays what decides, an address of another site and a page that is not made yet are as good
		to.querySelector('input').setAttribute( 'list', 'redirects-pages' );

		[ from, to, status, subtree, pagesList() ].forEach( function( part ) { body.appendChild( part ) } );

		const controls = { from : [ from, from.querySelector('input') ], to : [ to, to.querySelector('input') ], status : [ status, status.querySelector('select') ] };
		const creating = rule.was === '';
		let errors = 0;

		Nino.adminUi.formDialog( {
			title		: t( creating === true ? '/_admin/redirects/dialog/create' : '/_admin/redirects/dialog/edit' ),
			body		: body,
			submit	: creating === true ? t('/_admin/redirects/dialog/create') : t('/_admin/common/label/save'),
			cancel	: t('/_admin/common/label/cancel'),
			opener	: opener,
			onSubmit : function( values, ctl ) {

				Nino.adminUi.clearFieldErrors( body );

				const refuse = function( key, text ) {

					const field = controls[key] ?? controls.from;

					Nino.adminUi.fieldError( field[0], field[1], 'redirects-rule-error-'+ ( ++errors ), text );
					field[1].focus();
					ctl.idle();
				};

				const missing = function( key, label ) { return Nino.adminUi.format( t('/_admin/common/error/missing'), label ) };

				if( controls.from[1].value.trim() === '' )
					return refuse( 'from', missing( 'from', t('/_admin/redirects/label/from') ) );

				if( controls.to[1].value.trim() === '' )
					return refuse( 'to', missing( 'to', t('/_admin/redirects/label/to') ) );

				Nino.admin.redirects.call( 'save', {
					from : controls.from[1].value, to : controls.to[1].value, status : parseInt( controls.status[1].value, 10 ),
					subtree : subtree.querySelector('input').checked, was : rule.was,
				}, function( code, response ) {

					if( code !== 200 || response === null ) {
						refuse( FIELD[ ( response ?? {} ).code ] ?? 'from', Nino.adminUi.api.errorText( code, response, '/_admin/redirects/error/save' ) );
						return;
					}

					S.rules = response.rules || [];
					S.notes = response.notes || [];
					S.warned = response.warnings || [];
					// The address has an answer now, so it is not an address nothing answers - the server dropped it, and the screen agrees without asking again
					S.misses = S.misses.filter( function( miss ) { return miss.path !== response.saved } );
					ctl.close();
					draw();
					Nino.adminUi.say( t('/_admin/common/msg/saved') );
				} );
			},
		} );
	};

	const ruleOf = function( row ) {
		return { from : row.from, to : row.to, status : row.status, subtree : row.subtree === true, was : row.from };
	};

	// What a deletion leaves the focus on: the row that follows the first of the rows that went, else the last that is left, else the sentence that says there is none
	const focusNear = function( mount, keys, gone ) {

		const at = keys.findIndex( function( key ) { return gone.indexOf( key ) !== -1 } );
		const around = keys.filter( function( key ) { return gone.indexOf( key ) === -1 } );
		const key = around[ Math.min( at, around.length - 1 ) ];
		const target = key === undefined ? mount.querySelector('.nino-admin-empty') : mount.querySelector( '[data-row="'+ CSS.escape( key ) +'"] button, [data-row="'+ CSS.escape( key ) +'"]' );

		if( target === null )
			return;

		if( target.hasAttribute('tabindex') === false && target.tagName !== 'BUTTON' )
			target.setAttribute( 'tabindex', '-1' );

		target.focus();
	};

	const focusAround = function( mount, keys, gone ) { focusNear( mount, keys, [ gone ] ) };

	// --- several rows at once --------------------------------------------------------------------------------------------------------

	// Whether an address is one the server's forget would take for a path: an empty path there empties the whole list, so a row without one is never sent
	const isPath = function( value ) {

		if( typeof value !== 'string' || value.length < 2 || value[0] !== '/' || value[1] === '/' || value[value.length - 1] === '/' || value.indexOf('..') !== -1 || /[\s?#\\]/.test( value ) === true )
			return false;

		return Array.from( value ).every( function( char ) { return char.charCodeAt( 0 ) > 32 && char.charCodeAt( 0 ) !== 127 } );
	};

	// The buttons of the bar of the chosen rows (the opener is one of them): locked while the run is out
	const lock = function( opener, on ) {

		if( opener === null || opener === undefined || opener.parentNode === null || opener.parentNode === undefined )
			return;

		Array.prototype.forEach.call( opener.parentNode.querySelectorAll('button'), function( button ) { button.disabled = on } );
	};

	// What an answer to the request of one row means: the row is gone (200, or the one 404 that says it was gone already), the server
	// refuses this row and the run goes on (403), or the run stops - no net, no session, a failed write, an answer with no code
	const verdictOf = function( status, response, goneCode ) {

		if( status === 200 && response !== null )
			return 'gone';

		if( status === 404 && goneCode !== '' && response !== null && typeof response === 'object' && response.code === goneCode )
			return 'gone';

		return status === 403 ? 'refused' : 'stop';
	};

	/**
	 *	One request for each of the keys, one after the other. A row the server refuses stays and the run goes on, any other failure ends it.
	 *	Nothing is drawn until the end: finish( gone, why ) is told which keys went and the sentence of the first thing that kept a row
	 *
	 *	@param		{Element}		opener				The button of the bar the run was started from
	 *	@param		{Array}			keys					The keys of the chosen rows, in the order of the rows
	 *	@param		{Object}		spec					{ action, payload( key ) (null for a row that is not sent), goneCode, fallback, skipped( key ), took( key, response ), finish( gone, why ) }
	 *
	 *	@return		void
	 */
	const runMany = function( opener, keys, spec ) {

		const gone = [];
		let why = null;

		RUN.on = true;
		lock( opener, true );

		const next = function( at ) {

			if( at >= keys.length ) {
				RUN.on = false;
				lock( opener, false );
				spec.finish( gone, why );
				return;
			}

			const payload = spec.payload( keys[at] );

			if( payload === null ) {
				why = why ?? spec.skipped( keys[at] );
				next( at + 1 );
				return;
			}

			Nino.admin.redirects.call( spec.action, payload, function( status, response ) {

				const verdict = verdictOf( status, response, spec.goneCode );

				if( verdict === 'gone' ) {
					gone.push( keys[at] );
					spec.took( keys[at], response );
				}
				else
					why = why ?? Nino.adminUi.api.errorText( status, response, spec.fallback );

				next( verdict === 'stop' ? keys.length : at + 1 );
			} );
		};

		next( 0 );
	};

	// What a run says at its end: one sentence that holds the number that really went, and where a row was kept the reason, over the table as well
	const said = function( pane, mount, gone, total, whole, partial, why, single ) {

		Array.prototype.forEach.call( pane.querySelectorAll('.redirects-bulk-note'), function( old ) { old.parentNode.removeChild( old ) } );

		if( gone === total ) {
			Nino.adminUi.say( total === 1 ? single : Nino.adminUi.format( whole, total ) );
			return;
		}

		// Of one row that stayed the reason says it all - "0 of 1" adds nothing
		const text = total === 1 ? String( why ) : Nino.adminUi.format( partial, gone, total, why );
		const note = Nino.adminUi.notice( text );

		note.className = String( note.className )+ ' redirects-bulk-note';
		pane.insertBefore( note, mount );
		Nino.adminUi.say( text );
	};

	// How many names the question of several rules lists: the rest is one line that says how many more
	const NAMES = 10;

	// The one question of every deletion of rules: for one rule its address, for several the number and the addresses under it
	const askDelete = function( keys, opener, proceed ) {

		const one = keys.length === 1;
		const names = keys.slice( 0, NAMES );

		if( one === false && keys.length > NAMES )
			names.push( Nino.adminUi.format( t('/_admin/redirects/confirm/more'), keys.length - NAMES ) );

		Nino.adminUi.confirm( 'destructive', {
			title		: t( one === true ? '/_admin/redirects/confirm/delete-title' : '/_admin/redirects/confirm/delete-many-title' ),
			message	: one === true ? Nino.adminUi.format( t('/_admin/redirects/confirm/delete'), keys[0] ) : Nino.adminUi.format( t('/_admin/redirects/confirm/delete-many'), keys.length ),
			details	: one === true ? [] : names,
			yes			: t( one === true ? '/_admin/redirects/confirm/delete-title' : '/_admin/redirects/confirm/delete-many-title' ),
			no			: t('/_admin/common/label/cancel'),
			opener	: opener,
			onChoose : function( ok ) {

				if( ok === true )
					proceed();
			},
		} );
	};

	const removeRule = function( rule, opener ) {

		if( RUN.on === true )
			return;

		askDelete( [ rule.from ], opener, function() {

			Nino.admin.redirects.call( 'delete', { from : rule.from }, function( status, response ) {

				if( status !== 200 || response === null )
					return Nino.adminUi.showError( dc.getElementById('redirects-rules'), status, response, '/_admin/redirects/error/save' );

				const keys = S.rules.map( function( row ) { return row.from } );

				S.rules = response.rules || [];
				S.warned = [];
				draw();
				focusAround( dc.getElementById('redirects-rules'), keys, rule.from );
				Nino.adminUi.say( t('/_admin/common/msg/deleted') );
			} );
		} );
	};

	// The chosen rules: one question for all of them, then the delete of each - the request of one rule, as the row has it - one after the other.
	// The table is read once, at the end, with what the server says is left; a rule that stayed is still chosen
	const removeRules = function( keys, opener ) {

		if( RUN.on === true || keys.length === 0 )
			return;

		askDelete( keys, opener, function() {

			const table = T.rules;
			const before = table === null ? [] : table.rows().map( function( row ) { return row.from } );

			runMany( opener, keys, {
				action		: 'delete',
				goneCode	: 'redirects_unknown',
				fallback	: '/_admin/redirects/error/delete',
				payload		: function( key ) { return { from : key } },
				skipped		: function() { return '' },
				// The answer to a delete is the list the server holds; a rule that was gone already has no answer of that kind, and goes from the list here
				took			: function( key, response ) {
					S.rules = response !== null && Array.isArray( response.rules ) === true ? response.rules : S.rules.filter( function( rule ) { return rule.from !== key } );
				},
				finish		: function( gone, why ) {

					if( gone.length > 0 )
						S.warned = [];

					if( T.rules !== table || S.rules.length === 0 )
						draw();
					else
						table.setRows( S.rules, { keep : true } );

					const mount = dc.getElementById('redirects-rules');

					said( mount, T.rulesMount, gone.length, keys.length, t('/_admin/redirects/msg/deleted-many'), t('/_admin/redirects/bulk/partial-rules'), why, t('/_admin/common/msg/deleted') );
					focusNear( mount, before, gone );
				},
			} );
		} );
	};

	// --- the rules ----------------------------------------------------------------------------------------------------------------

	// What a rule's target leads to, said only where it leads somewhere worth a second look: nothing, a loop, a chain that is too long or another rule
	const answerCell = function( value ) {

		if( value !== 'nothing' && value !== 'loop' && value !== 'chain' && value !== 'rule' )
			return '';

		const badge = el( 'span', 'nino-admin-badge', '● '+ t( '/_admin/redirects/answer/'+ value ) );

		badge.dataset.state = value === 'rule' ? 'muted' : 'warn';

		return badge;
	};

	// The old address, and where a rule covers everything below it a badge says so; the address of a rule is code, not a word
	const fromCell = function( value, row ) {

		const cell = el( 'span', 'redirects-from' );

		cell.appendChild( el( 'code', '', value ) );

		if( row.subtree === true ) {
			cell.appendChild( el( 'br' ) );
			cell.appendChild( el( 'span', 'nino-admin-badge', t('/_admin/redirects/label/subtree-badge') ) );
		}

		return cell;
	};

	// How often a rule was followed, and when it was last: two facts in one column, so that the buttons of the row stay in sight
	const hitsCell = function( value, row ) {

		const cell = el( 'span', 'redirects-hits', String( value ) );

		if( value > 0 ) {
			cell.appendChild( el( 'br' ) );
			cell.appendChild( el( 'small', '', dateOf( row.last ) ) );
		}

		return cell;
	};

	// Where a rule sends, and under it the kind of the redirect: two facts in one column
	const toCell = function( value, row ) {

		const cell = el( 'span', 'redirects-to', value );

		cell.appendChild( el( 'br' ) );
		cell.appendChild( el( 'small', '', t( '/_admin/redirects/status/'+ row.status ) ) );

		return cell;
	};

	const rulesPane = function() {

		const pane = el( 'div', 'redirects-rules' );
		const mount = el( 'div' );

		pane.id = 'redirects-rules';

		// What the rules are is behind the (?) of the title of the section, not a paragraph over it
		const title = Nino.adminUi.sectionTitle( t('/_admin/redirects/tab/rules') );

		pane.appendChild( title );
		Nino.adminUi.sectionHelp( title, pane, t('/_admin/redirects/hint/rules') );

		S.notes.concat( S.warned ).forEach( function( note ) { pane.appendChild( Nino.adminUi.notice( note ) ) } );

		pane.appendChild( mount );

		T.rules = null;
		T.rulesMount = mount;

		if( S.rules.length === 0 )
			mount.appendChild( Nino.adminUi.emptyState( t('/_admin/redirects/empty/rules') ) );
		else
			T.rules = Nino.adminUi.table( {
				mount		: mount,
				rowKey	: 'from',
				search	: true,
				query		: S.query.rules,
				onQuery	: function( value ) { S.query.rules = value },
				rows		: S.rules,
				labels	: { search : t('/_admin/redirects/label/search'), empty : t('/_admin/redirects/empty/rules'), noMatch : t('/_admin/redirects/empty/nomatch') },
				searchText : function( row ) { return t( '/_admin/redirects/status/'+ row.status ) },
				// clearOnChange: a search gives the choice up, so that the delete never gets a rule the search hides
				select	: {
					label : t('/_admin/redirects/select/rules-page'), clearOnChange : true,
					rowLabel : function( row ) { return Nino.adminUi.format( t('/_admin/redirects/select/row'), row.from ) },
					actions : [ { key : 'delete', label : t('/_admin/common/label/delete'), danger : true, run : removeRules } ],
				},
				columns	: [
					{ key : 'from', label : t('/_admin/redirects/label/from'), type : 'string', render : fromCell },
					{ key : 'to', label : t('/_admin/redirects/label/to'), type : 'string', wrap : true, render : toCell },
					{ key : 'answer', label : t('/_admin/redirects/label/answer'), type : 'string', render : answerCell },
					{ key : 'hits', label : t('/_admin/redirects/label/hits'), type : 'integer', render : hitsCell },
				],
				actions	: function( row ) {

					const edit = Nino.adminUi.iconButton( 'pencil', t('/_admin/redirects/label/edit'), function() { openRule( ruleOf( row ), edit ) }, { small : true } );
					const drop = Nino.adminUi.iconButton( 'trash-2', t('/_admin/common/label/delete'), function() { removeRule( row, drop ) }, { small : true, danger : true } );

					// The title is the word of the action, the label also names the rule by its address: equal rows stand under each other
					edit.setAttribute( 'aria-label', Nino.adminUi.format( t('/_admin/redirects/label/edit-of'), row.from ) );
					drop.setAttribute( 'aria-label', Nino.adminUi.format( t('/_admin/redirects/label/delete-of'), row.from ) );

					return [ edit, drop ];
				},
				onRowClick : function( row ) { openRule( ruleOf( row ), mount.querySelector( '[data-row="'+ CSS.escape( row.from ) +'"]' ) ) },
			} );

		const make = Nino.adminUi.button( t('/_admin/redirects/label/new'), function() { openRule( { from : '', to : '', status : 301, subtree : false, was : '' }, make ) }, { kind : 'primary' } );
		const probe = Nino.adminUi.button( t('/_admin/redirects/label/probe'), function() { go( 'probe' ) }, { kind : 'secondary' } );

		pane.appendChild( Nino.adminUi.actionBar( { list : true, secondary : [ probe ], primary : make } ).el );

		return pane;
	};

	// --- the addresses nothing answered ------------------------------------------------------------------------------------------

	const removeMisses = function( opener ) {

		if( RUN.on === true )
			return;

		Nino.adminUi.confirm( 'destructive', {
			title		: t('/_admin/redirects/confirm/forget-title'),
			message	: t('/_admin/redirects/confirm/forget'),
			yes			: t('/_admin/redirects/confirm/forget-title'),
			no			: t('/_admin/common/label/cancel'),
			opener	: opener,
			onChoose : function( ok ) {

				if( ok !== true )
					return;

				Nino.admin.redirects.call( 'forget', {}, function( status, response ) {

					if( status !== 200 || response === null )
						return Nino.adminUi.showError( dc.getElementById('redirects-missing'), status, response, '/_admin/redirects/error/save' );

					S.misses = [];
					draw();
					Nino.adminUi.say( t('/_admin/redirects/msg/removed-all') );
				} );
			},
		} );
	};

	// The chosen addresses are taken out of the list one request after the other, with no question: the one button of a row has none either. A forget with no path
	// empties the whole list (Admin::apiForget), so a row that has no path the server would read as one is never sent
	const forgetMisses = function( keys, opener ) {

		if( RUN.on === true || keys.length === 0 )
			return;

		const table = T.missing;
		const before = table === null ? [] : table.rows().map( function( row ) { return row.path } );

		runMany( opener, keys, {
			action		: 'forget',
			goneCode	: '',
			fallback	: '/_admin/redirects/error/remove',
			payload		: function( key ) { return isPath( key ) === true ? { path : key } : null },
			skipped		: function( key ) { return Nino.adminUi.format( t('/_admin/redirects/bulk/not-a-path'), key ) },
			took			: function( key ) { S.misses = S.misses.filter( function( miss ) { return miss.path !== key } ) },
			finish		: function( gone, why ) {

				if( T.missing !== table || S.misses.length === 0 )
					draw();
				else {
					table.setRows( S.misses, { keep : true } );

					// The count at the tab is part of the strip, not of the table
					const badge = tabs === null ? null : tabs.tabs.missing.querySelector('.nino-admin-tab-badge');

					if( badge !== null )
						badge.textContent = String( S.misses.length );
				}

				const mount = dc.getElementById('redirects-missing');

				said( mount, T.missingMount, gone.length, keys.length, t('/_admin/redirects/msg/removed-many'), t('/_admin/redirects/bulk/partial-missing'), why, t('/_admin/redirects/msg/removed') );
				focusNear( mount, before, gone );
			},
		} );
	};

	const missesPane = function() {

		const pane = el( 'div', 'redirects-misses' );
		const mount = el( 'div' );

		pane.id = 'redirects-missing';

		const title = Nino.adminUi.sectionTitle( t('/_admin/redirects/tab/missing') );

		pane.appendChild( title );
		Nino.adminUi.sectionHelp( title, pane, t('/_admin/redirects/hint/missing') );

		// What it comes to and stays in view: how many are kept
		if( S.recording === true && S.limit > 0 )
			pane.appendChild( el( 'p', 'nino-admin-hint', Nino.adminUi.format( t('/_admin/redirects/note/limit'), S.limit ) ) );

		// Remembering is off, so nothing new comes in: a state that stays until the setting is turned on, with the way to it
		if( S.recording === false )
			pane.appendChild( Nino.adminUi.notice( t('/_admin/redirects/hint/off'), { href : Nino.admin.router.href( 'redirects-settings', [] ), label : t('/_admin/common/split/settings') } ) );

		pane.appendChild( mount );

		T.missing = null;
		T.missingMount = mount;

		if( S.misses.length === 0 )
			mount.appendChild( Nino.adminUi.emptyState( t('/_admin/redirects/empty/missing') ) );
		else {

			T.missing = Nino.adminUi.table( {
				mount		: mount,
				rowKey	: 'path',
				search	: true,
				query		: S.query.missing,
				onQuery	: function( value ) { S.query.missing = value },
				rows		: S.misses,
				labels	: { search : t('/_admin/redirects/label/search-missing'), empty : t('/_admin/redirects/empty/missing'), noMatch : t('/_admin/redirects/empty/nomatch-missing') },
				select	: {
					label : t('/_admin/redirects/select/missing-page'), clearOnChange : true,
					rowLabel : function( row ) { return Nino.adminUi.format( t('/_admin/redirects/select/row'), row.path ) },
					actions : [ { key : 'forget', label : t('/_admin/common/label/remove'), danger : true, run : forgetMisses } ],
				},
				columns	: [
					{ key : 'path', label : t('/_admin/redirects/label/path'), type : 'string' },
					{ key : 'count', label : t('/_admin/redirects/label/count'), type : 'integer' },
					{ key : 'last', label : t('/_admin/redirects/label/last'), type : 'string', render : dateOf },
				],
				actions	: function( row ) {

					const make = Nino.adminUi.button( t('/_admin/redirects/label/make'), function() {
						// What is missing is the target, and that is the one thing a person has to decide here
						openRule( { from : row.path, to : '', status : 301, subtree : false, was : '' }, make );
					}, { small : true } );

					const drop = Nino.adminUi.iconButton( 'trash-2', t('/_admin/common/label/remove'), function() {

						if( RUN.on === true )
							return;

						Nino.admin.redirects.call( 'forget', { path : row.path }, function( status, response ) {

							if( status !== 200 || response === null )
								return Nino.adminUi.showError( dc.getElementById('redirects-missing'), status, response, '/_admin/redirects/error/save' );

							const keys = S.misses.map( function( miss ) { return miss.path } );

							S.misses = S.misses.filter( function( miss ) { return miss.path !== row.path } );
							draw();
							focusAround( dc.getElementById('redirects-missing'), keys, row.path );
							Nino.adminUi.say( t('/_admin/redirects/msg/removed') );
						} );
					}, { small : true, danger : true } );

					// The title is the word of the action, the label also names the address: equal rows stand under each other
					drop.setAttribute( 'aria-label', Nino.adminUi.format( t('/_admin/redirects/label/remove-of'), row.path ) );

					return [ make, drop ];
				},
			} );

			// A bar of a list with the one button that is a danger: no main button of its own, so the list's bar, not actionBar()
			const all = Nino.adminUi.button( t('/_admin/redirects/label/forget'), function() { removeMisses( all ) }, { kind : 'danger' } );

			pane.appendChild( Nino.adminUi.listActions( [ all ] ) );
		}

		return pane;
	};

	// --- the probe, a view of its own ------------------------------------------------------------------------------------------

	const probeView = function() {

		const mount = dc.getElementById('redirects-probe');
		const view = el( 'div' );
		const form = el( 'form' );
		const set = el( 'fieldset' );
		const grid = el( 'div', 'nino-admin-fieldgrid' );
		const result = el( 'div' );

		form.noValidate = true;
		result.setAttribute( 'role', 'status' );
		result.setAttribute( 'aria-live', 'polite' );

		view.appendChild( Nino.adminUi.contextBar( {
			back	: { to : mount, href : Nino.admin.router.href( 'redirects', tabParts( 'rules' ) ), onClick : function() { go( 'rules' ) } },
			title	: t('/_admin/redirects/label/probe'),
		} ) );

		const path = Nino.adminUi.textField( { key : 'path', label : t('/_admin/redirects/label/path'), help : t('/_admin/redirects/help/probe'), placeholder : t('/_admin/redirects/placeholder/from'), required : true, maxLength : 253 } );
		const input = path.querySelector('input');

		set.appendChild( el( 'legend', '', t('/_admin/redirects/label/probe') ) );
		grid.appendChild( path );
		set.appendChild( grid );
		set.appendChild( result );
		form.appendChild( set );

		const run = Nino.adminUi.button( t('/_admin/redirects/label/probe-run'), null, { kind : 'primary', type : 'submit' } );

		form.appendChild( Nino.adminUi.actionBar( { primary : run } ).el );

		form.addEventListener( 'submit', function( event ) {

			event.preventDefault();
			Nino.adminUi.clearFieldErrors( form );
			result.textContent = '';

			const refuse = function( text ) {
				Nino.adminUi.fieldError( path, input, 'redirects-probe-error', text );
				input.focus();
			};

			if( input.value.trim() === '' )
				return refuse( Nino.adminUi.format( t('/_admin/common/error/missing'), t('/_admin/redirects/label/path') ) );

			Nino.admin.redirects.call( 'probe', { path : input.value }, function( status, response ) {

				if( status !== 200 || response === null )
					return refuse( Nino.adminUi.api.errorText( status, response, '/_admin/redirects/error/save' ) );

				const word = response.answer === 'route' ? [ 'ok', 'probe-route' ] : ( response.answer === 'rule' ? [ 'muted', 'probe-rule' ] : [ 'warn', 'probe-nothing' ] );
				const badge = el( 'span', 'nino-admin-badge', ( response.answer === 'nothing' ? '● ' : '✓ ' )+ t( '/_admin/redirects/probe/'+ response.answer ) );
				const text = response.answer === 'rule' ? Nino.adminUi.format( t('/_admin/redirects/msg/probe-rule'), response.from, response.to ) : t( '/_admin/redirects/msg/'+ word[1] );

				badge.dataset.state = word[0];
				result.appendChild( badge );
				result.appendChild( el( 'p', '', text ) );
			} );
		} );

		view.appendChild( form );
		mount.innerHTML = '';
		mount.appendChild( view );
	};

	// --- the screen ----------------------------------------------------------------------------------------------------------------

	const draw = function() {

		const list = dc.getElementById('redirects-list');

		if( list === null || dc.getElementById('redirects-probe') === null )
			return;

		const rules = rulesPane();
		const missing = missesPane();

		list.innerHTML = '';

		tabs = Nino.adminUi.tabs( [
			{ key : 'rules', label : t('/_admin/redirects/tab/rules'), panel : rules },
			{ key : 'missing', label : t('/_admin/redirects/tab/missing'), panel : missing },
		], {
			active	: S.tab,
			id			: 'redirects-tabs',
			label		: t('/_admin/redirects/label/title'),
			onSelect	: function( key ) { S.tab = key; Nino.admin.router.go( 'redirects', tabParts( key ) ) },
		} );

		// A count at a tab is a badge, not a part of the word
		if( S.misses.length > 0 )
			tabs.tabs.missing.appendChild( el( 'span', 'nino-admin-badge nino-admin-tab-badge', String( S.misses.length ) ) );

		list.appendChild( tabs.el );
		list.appendChild( rules );
		list.appendChild( missing );

		probeView();
	};

	// A move of the person inside the panel: the address is a new entry, and the screen follows it
	const go = function( where ) {
		Nino.admin.router.go( 'redirects', tabParts( where ) );
		Nino.admin.redirects.follow();
	};

	Nino.admin.redirects = Nino.adminUi.panel( {
		uri		: 'redirects',
		mount	: 'redirects-list',
		show	: 'always',
		render	: function( data ) {

			S.rules = data.rules || [];
			S.routes = data.routes || [];
			S.misses = data.misses || [];
			S.statuses = data.statuses || [];
			S.recording = data.recording !== false;
			S.limit = data.limit || 0;
			S.notes = data.notes || [];
			S.warned = [];

			draw();
			Nino.admin.redirects.follow();
		},
	} );

	Object.assign( Nino.admin.redirects, {

		/**
		 *	Show what the address names: the probe, or the rules or the addresses nothing answered in the tab strip
		 *
		 *	@return		void
		 */
		follow : function() {

			const at = Nino.admin.router.current();
			const parts = at.panel === 'redirects' ? at.parts : [];

			if( Nino.admin.router.isWord( parts, 0, 'probe' ) === true ) {
				Nino.adminUi.showLevel( 'redirects-probe' );
				Nino.admin.router.set( 'redirects', tabParts( 'probe' ) );
				return;
			}

			S.tab = Nino.admin.router.isWord( parts, 0, 'missing' ) === true ? 'missing' : 'rules';

			if( tabs !== null )
				tabs.select( S.tab );

			Nino.adminUi.showLevel( 'redirects-list', { focus : false } );
			Nino.admin.router.set( 'redirects', tabParts( S.tab ) );
		},
	} );

} )( window, document );

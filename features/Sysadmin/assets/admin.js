/**
 *	Nino features
 *	admin.js		The panel of the Sysadmin feature: who is told, the clocks of the two mails, whether the
 *							status has a key and when it was last read, and what the report finds as dense lists, and the test mail as an action of its own
 *							whose answer is a toast. The recipients, the distance of two problem mails and the
 *							rhythm of the sign of life are the Settings tab's - the kernel adds it beside this
 *							screen. The Errors tab lists the error log as a directory. See Modules\Sysadmin\Admin
 *							and Modules\Sysadmin\Errors beside this file.
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const word = function( name ) { return Nino.content.getText( '/_admin/sysadmin/'+ name ) };
	const el = function( tag, className, text ) { return Nino.adminUi.el( tag, className, text ) };

	// The rank of a finding as a badge: the word says it, the colour only agrees
	const RANKS = { 1 : 'notice', 2 : 'warning', 3 : 'error' };
	const STATES = { notice : 'muted', warning : 'warn', error : 'error' };

	// The status as one value: whether a key is set and, where the status has been read, when it was last
	const statusValue = function( status ) {

		const value = word( status.key === true ? 'status/set' : 'status/off' );

		return status.asked === null ? value : value+ ' \u00b7 '+ Nino.adminUi.format( word('label/status-asked'), status.asked );
	};

	// The facts of the two clocks as a dense list, each a name and its value
	const facts = function( data ) {

		const never = word('label/never');
		const rows = [
			[ word('label/recipients'), data.recipients.length === 0 ? word('label/nobody') : data.recipients.join( ', ' ) ],
			[ word('label/gap'), data.gap === 1 ? word('label/hour') : Nino.adminUi.format( word('label/hours'), String( data.gap ) ) ],
			[ word('label/last-problem'), data.lastProblem === null ? never : data.lastProblem ],
			[ word('label/beat'), word( 'beat/'+ data.beat ) ],
			[ word('label/last-beat'), data.lastBeat === null ? never : data.lastBeat ],
			[ word('label/next-beat'), data.nextBeat === null ? '-' : data.nextBeat ],
			[ word('label/status'), statusValue( data.status ) ],
		];

		if( data.aborted > 0 )
			rows.push( [ word('label/aborted'), String( data.aborted ) ] );

		if( data.failed !== null )
			rows.push( [ word('label/failed'), Nino.adminUi.format( word('label/failed-value'), data.failed.at, String( data.failed.count ) ) ] );

		const section = el( 'section', 'sysadmin-facts' );
		const list = el( 'ul', 'nino-admin-list nino-admin-list-dense' );

		const title = Nino.adminUi.sectionTitle( word('label/state') );

		section.appendChild( title );
		// What the feature does is behind the (?) of the first section, not a paragraph over the screen
		Nino.adminUi.sectionHelp( title, section, word('hint/intro') );

		rows.forEach( function( row ) {

			const item = el( 'li', 'sysadmin-fact' );

			item.appendChild( el( 'span', 'sysadmin-fact-name', row[0] ) );
			item.appendChild( el( 'span', 'sysadmin-fact-value', row[1] ) );
			list.appendChild( item );
		} );

		section.appendChild( list );

		return section;
	};

	// What the report finds right now: the rank as a badge and the sentence, or that there is nothing
	const findings = function( list ) {

		const section = el( 'section', 'sysadmin-findings' );

		section.appendChild( Nino.adminUi.sectionTitle( word('label/findings') ) );

		if( list.length === 0 ) {
			section.appendChild( Nino.adminUi.emptyState( word('hint/findings-empty') ) );
			return section;
		}

		const items = el( 'ul', 'nino-admin-list nino-admin-list-dense' );

		list.forEach( function( finding ) {

			const item = el( 'li', 'sysadmin-finding' );
			const rank = RANKS[ finding.rank ] || 'notice';
			const badge = el( 'span', 'nino-admin-badge', ( rank === 'notice' ? '● ' : '▲ ' )+ word( 'rank/'+ rank ) );

			badge.dataset.state = STATES[rank] || 'muted';
			item.appendChild( badge );
			item.appendChild( el( 'span', 'sysadmin-finding-text', finding.text ) );
			items.appendChild( item );
		} );

		section.appendChild( items );

		return section;
	};

	// The one action of the screen, in its one bar: the test mail, asked once and answered as a toast, a failure in the line of the bar
	const test = function( data, panel ) {

		const none = data.recipients.length === 0;
		const send = Nino.adminUi.button( word('label/send'), null, { kind : 'primary', id : 'sysadmin-send', disabled : none } );
		const bar = Nino.adminUi.actionBar( { status : { fresh : true }, primary : send } );

		// A locked button says why: the reason is its title, and the notice over the screen has the way to the settings
		if( none === true ) {
			send.title = word('hint/none');
			bar.el.insertBefore( Nino.adminUi.fieldHelp( word('hint/none'), { field : send, name : word('label/send') } ), send );
		}

		send.addEventListener( 'click', function() {

			Nino.adminUi.confirm( 'routine', {
				title		: word('label/send'),
				message		: Nino.adminUi.format( word('confirm/test'), data.recipients.join( ', ' ) ),
				yes			: word('label/send'),
				no			: Nino.content.getText('/_admin/common/label/cancel'),
				opener		: send,
				onChoose	: function( ok ) {

					if( ok !== true )
						return;

					send.disabled = true;
					bar.line.idle( word('msg/sending') );

					panel.call( 'test', {}, function( status, response ) {

						send.disabled = false;

						if( status !== 200 ) {
							bar.line.error( status, response, '/_admin/sysadmin/error/send' );
							return;
						}

						bar.line.idle('');
						Nino.adminUi.say( Nino.adminUi.format( word('msg/sent'), String( response.sent ) ) );
					} );
				},
			} );
		} );

		return bar.el;
	};

	Nino.admin.sysadmin = Nino.adminUi.panel( {
		uri		: 'sysadmin',
		mount	: 'sysadmin-list',
		action	: 'status',
		show	: 'always',
		render	: function( data, panel ) {

			const mount = panel.mount();

			mount.innerHTML = '';

			if( data.recipients.length === 0 )
				mount.appendChild( Nino.adminUi.notice( word('hint/none'), { href : Nino.admin.router.href( 'sysadmin-settings', [] ), label : word('label/settings') } ) );

			mount.appendChild( facts( data ) );
			mount.appendChild( findings( data.findings ) );
			mount.appendChild( test( data, panel ) );
		},
	} );

	// One entry of the error log as a row: the kind as a badge - the word says it and the sign agrees, the colour only agrees -, the rest as text
	const errorRow = function( entry, at ) {

		const level = STATES[ entry.level ] === undefined ? 'notice' : entry.level;

		return {
			key			: String( at ),
			date		: entry.date,
			kind		: { text : ( level === 'notice' ? '\u25cf ' : '\u25b2 ' )+ word( 'rank/'+ level ), state : STATES[level] },
			message	: entry.message,
			place		: entry.place,
		};
	};

	// The error log, newest first: the table of the workbench with a search, and a line over it where the log holds more than the list shows
	Nino.admin['sysadmin-errors'] = Nino.adminUi.panel( {
		uri		: 'sysadmin-errors',
		mount	: 'sysadmin-errors-list',
		action	: 'list',
		show	: 'always',
		error	: '/_admin/sysadmin/errors/error/load',
		render	: function( data, panel ) {

			const mount = panel.mount();

			mount.innerHTML = '';

			if( data.total > data.entries.length )
				mount.appendChild( Nino.adminUi.notice( Nino.adminUi.format( word('errors/more'), String( data.entries.length ), String( data.total ) ) ) );

			const holder = el( 'div' );

			mount.appendChild( holder );

			Nino.adminUi.directory( {
				mount		: holder,
				rowKey	: 'key',
				rows		: data.entries.map( errorRow ),
				columns	: [
					{ key : 'date', label : word('errors/when'), type : 'date', cell : 'date', narrow : 'second' },
					{ key : 'kind', label : word('errors/kind'), cell : 'badge' },
					{ key : 'message', label : word('errors/message'), type : 'string', primary : true },
					{ key : 'place', label : word('errors/place'), type : 'string' },
				],
				labels	: { search : word('errors/search'), empty : word('errors/empty'), noMatch : word('errors/nomatch') },
			} );
		},
	} );

} )( window, document );

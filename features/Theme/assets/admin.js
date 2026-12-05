/**
 *	Nino features
 *	admin.js		The panel of the Theme feature: which theme the website shows - its name,
 *							version, licence and the source it was taken from - and what the last
 *							build did not take: the parts that rest, the values that were passed over,
 *							the file that makes the folder no theme, the paths of the folder that no
 *							part of a theme names, a stylesheet changed by hand and a brand that
 *							Design refuses (see \Nino\Modules\Theme\Admin beside this file).
 *							Read-only, and drawn with every showing, so that it is current.
 *							Everything the server sends of the files of the project is set as text.
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const t = function( key ) { return Nino.content.getText( key ) };
	const el = function( tag, className, text ) { return Nino.adminUi.el( tag, className, text ) };

	// One line of the facts of the theme: the name of the fact and what it is
	const fact = function( label, value ) {

		const row = el( 'div', 'theme-fact' );

		row.appendChild( el( 'dt', 'theme-fact-label', label ) );
		row.appendChild( el( 'dd', 'theme-fact-value', value ) );

		return row;
	};

	// Name, version, licence, source and the time of the last build, in one list of facts
	const facts = function( theme, report ) {

		const list = el( 'dl', 'theme-facts nino-admin-card' );
		const name = theme.name !== '' ? theme.name : theme.key;
		let source = t('/_admin/theme/source/none');

		if( theme.source !== null )
			source = Nino.adminUi.format( t('/_admin/theme/source/of'), theme.source.name !== '' ? theme.source.name : theme.source.key, theme.source.version );

		list.appendChild( fact( t('/_admin/theme/label/name'), name+ ( theme.key !== '' && theme.key !== name ? ' ('+ theme.key+ ')' : '' ) ) );
		list.appendChild( fact( t('/_admin/theme/label/version'), theme.version !== '' ? theme.version : '-' ) );

		if( theme.license !== '' )
			list.appendChild( fact( t('/_admin/theme/label/license'), theme.license ) );

		list.appendChild( fact( t('/_admin/theme/label/source'), source ) );

		if( report.built !== null && report.built > 0 )
			list.appendChild( fact( t('/_admin/theme/label/built'), Nino.adminUi.dateText( new Date( report.built * 1000 ) ) ) );

		return list;
	};

	// A list of rows of the workbench under a title of its section, and the count that was cut where the answer holds less than there are
	const group = function( title, rows, total ) {

		const wrap = el( 'section', 'theme-group' );

		wrap.appendChild( Nino.adminUi.sectionTitle( title ) );
		wrap.appendChild( Nino.adminUi.list( rows ) );

		if( total > rows.length )
			wrap.appendChild( Nino.adminUi.hint( Nino.adminUi.format( t('/_admin/theme/more'), total - rows.length ) ) );

		return wrap;
	};

	// The parts that rest: the part, and what it asks of the project that is not met
	const resting = function( report ) {

		return report.resting.map( function( part ) {
			return {
				key		: part.part,
				title	: part.part,
				detail	: part.why === 'version'
					? Nino.adminUi.format( t('/_admin/theme/resting/version'), part.contract, part.have )
					: Nino.adminUi.format( t('/_admin/theme/resting/feature'), part.contract ),
			};
		} );
	};

	// The values that were passed over: the token of the part and the value, and why it was not written
	const dropped = function( report ) {

		return report.dropped.map( function( value, at ) {
			return {
				key		: String( at ),
				title	: value.part+ ' · '+ value.token+ ' = '+ value.value,
				detail	: t( '/_admin/theme/dropped/'+ value.why ),
			};
		} );
	};

	const lines = function( names ) {
		return names.map( function( name ) { return { key : name, title : name } } );
	};

	Nino.admin.theme = Nino.adminUi.panel( {
		uri		: 'theme',
		mount	: 'theme-list',
		action	: 'open',
		show	: 'always',
		render	: function( data, panel ) {

			const mount = panel.mount();

			mount.innerHTML = '';

			if( data.theme === null ) {
				mount.appendChild( Nino.adminUi.emptyState( t('/_admin/theme/empty') ) );
				return;
			}

			const report = data.report;
			const body = el( 'div', 'theme-body' );
			let told = false;

			mount.appendChild( body );
			body.appendChild( facts( data.theme, report ) );

			if( data.theme.description !== '' )
				body.appendChild( Nino.adminUi.hint( data.theme.description ) );

			// A folder that is no theme: the file, and that the website shows the last good build; a change of several files that did not end: that nothing is built until it is ended
			if( report.problem !== null ) {

				told = true;
				body.appendChild( Nino.adminUi.notice( report.problem.code === 'unfinished' ? t('/_admin/theme/problem/unfinished') : ( report.problem.path !== '' ? Nino.adminUi.format( t('/_admin/theme/problem'), report.problem.path ) : t('/_admin/theme/problem/folder') ) ) );
				body.appendChild( Nino.adminUi.hint( report.problem.own === true ? t('/_admin/theme/why/'+ report.problem.code) : ( report.problem.message !== '' ? report.problem.message : Nino.adminUi.format( t('/_admin/theme/problem/code'), report.problem.code ) ) ) );
			}

			if( report.brand !== null ) {
				told = true;
				body.appendChild( Nino.adminUi.notice( Nino.adminUi.format( t('/_admin/theme/brand'), report.brand ) ) );
			}

			if( report.foreign === true ) {
				told = true;
				body.appendChild( Nino.adminUi.notice( t('/_admin/theme/foreign') ) );
			}

			if( report.resting.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/resting'), resting( report ), report.more.resting ) );
			}

			if( report.dropped.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/dropped'), dropped( report ), report.more.dropped ) );
			}

			if( report.absent.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/absent'), lines( report.absent ), report.more.absent ) );
			}

			if( report.skipped.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/skipped'), lines( report.skipped ), report.more.skipped ) );
			}

			if( told === false )
				body.appendChild( Nino.adminUi.hint( t('/_admin/theme/nothing') ) );
		},
	} );

} )( window, document );

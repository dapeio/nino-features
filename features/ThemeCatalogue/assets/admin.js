/**
 *	Nino features
 *	admin.js		The panel of the ThemeCatalogue feature: the themes of the project as cards - a
 *							picture, the name, the key, the origin, the version and the licence - and
 *							Activate on every card but the one of the working theme (see
 *							\Nino\Modules\ThemeCatalogue\Admin beside this file). Drawn with every
 *							showing, so that it is current.
 *
 *							The list is drawn first, each card with a neutral surface that carries the
 *							name, and the pictures are asked for one after the other, one request for each
 *							theme that has one; a picture that comes puts itself on its card. A website
 *							that is no theme website says so over the list, with the link to the
 *							conversion in the Theme panel, and Activate leads the eye there.
 *
 *							Activate is the question of Theme's hard change (Nino.admin.theme.hard): the
 *							ticks of the shell's mode, the weight, the maintenance mode for the time of the
 *							change, and what it said afterwards - the state that was saved, what rests, the
 *							blocks and looks that pages name and the theme lacks - in the notices at the top
 *							of the list. Everything the server sends of the files of the project is set
 *							as text.
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const t = function( key ) { return Nino.content.getText( key ) };
	const el = function( tag, className, text ) { return Nino.adminUi.el( tag, className, text ) };

	// The picture a card may show: what the server answers for a preview.webp, as a data address. Nothing else is put into an img
	const PICTURE = /^data:image\/webp;base64,[A-Za-z0-9+/]+={0,2}$/;

	// What the last answer holds: whether the website is a theme website, the stamp of the working theme, how many states stay, the maintenance mode; the pictures that came, by theme and version;
	// the number of the drawing that is on the screen (a picture that comes for an older one is dropped); the sentence of a website with no theme
	const S = { website : true, stamp : '', keep : 0, mode : { on : false, may : false }, pictures : {}, drawn : 0, hint : null };

	// What Theme offers of its hard change: the question, the notices, the failure, what an activation said
	const hard = function() { return Nino.admin.theme.hard };

	const pictureKey = function( theme ) { return theme.kind+ '/'+ theme.key+ '/'+ theme.version };

	// A theme with no picture - and one whose picture has not come yet - is its name on a neutral surface
	const surface = function( theme ) {
		return el( 'div', 'theme-catalogue-neutral', theme.name !== '' ? theme.name : theme.key );
	};

	const place = function( holder, data ) {

		const image = dc.createElement('img');

		image.src = data;
		image.alt = '';
		holder.innerHTML = '';
		holder.appendChild( image );
	};

	// The pictures of the cards that have one and have not got it yet, asked for one after the other: a request goes out when the one before has come back
	const ask = function( panel, queue, drawn ) {

		if( drawn !== S.drawn || queue.length === 0 )
			return;

		const next = queue.shift();

		panel.call( 'picture', { kind : next.theme.kind, key : next.theme.key }, function( status, response ) {

			if( drawn !== S.drawn )
				return;

			if( status === 200 && response !== null && typeof response === 'object' && typeof response.picture === 'string' && PICTURE.test( response.picture ) === true ) {
				S.pictures[pictureKey( next.theme )] = response.picture;
				place( next.holder, response.picture );
			}

			ask( panel, queue, drawn );
		} );
	};

	// On a website that is no theme website a theme cannot be activated: the person is led to the sentence and its link to the conversion
	const lead = function() {

		const link = S.hint === null ? null : S.hint.querySelector('a');

		Nino.adminUi.say( t('/_admin/theme-catalogue/no-theme'), { kind : 'info' } );

		if( link !== null )
			link.focus();
	};

	// Activate a theme, after the question of Theme's hard change. The words of the question and of what is said afterwards are Theme's
	const activate = function( theme, panel ) {

		if( S.website === false ) {
			lead();
			return;
		}

		const name = theme.name !== '' ? theme.name : theme.key;

		const words = hard().words( name, S.keep );

		hard().dialog( {
			title		: words.title,
			message	: words.message,
			design	: false,
			mode		: S.mode,
			onYes		: function( ticks ) {

				panel.call( 'activate', { kind : theme.kind, key : theme.key, stamp : S.stamp, maintenance : ticks.maintenance }, function( status, response ) {

					// A theme that is gone, a working theme that moved, a website that is none: the list is drawn anew whatever it was, with the sentence of the server over it
					if( status !== 200 ) {
						hard().failed( panel, status, response, words.error );
						return;
					}

					hard().tell( response.mode );

					panel.reload( function() {
						hard().announce( panel, hard().activated( response ) );
						Nino.adminUi.say( hard().words( response.activated.name !== '' ? response.activated.name : response.activated.key, S.keep ).done );
					} );
				} );
			},
		} );
	};

	// The cards: each with its picture or the neutral surface, the name with the key beside it as the title, and the working mark and the origin as badges, the version and the licence as the text under them - the working theme has no button.
	// The queue is what is left to ask for: the cards that have a picture and have not got it
	const cards = function( data, panel, queue ) {

		const items = data.stock.map( function( theme ) {

			const holder = el( 'div', 'theme-catalogue-picture' );
			const known = S.pictures[pictureKey( theme )];
			const badges = [];
			const actions = [];

			if( theme.working === true )
				badges.push( { text : t('/_admin/theme-catalogue/working'), state : 'ok' } );

			badges.push( t( '/_admin/theme-catalogue/origin/'+ theme.kind ) );

			if( theme.working === false )
				actions.push( Nino.adminUi.button( t('/_admin/theme-catalogue/activate'), function() { activate( theme, panel ) }, { kind : 'secondary', small : true } ) );

			if( known !== undefined )
				place( holder, known );
			else {
				holder.appendChild( surface( theme ) );

				if( theme.picture === true )
					queue.push( { theme : theme, holder : holder } );
			}

			return { key : theme.kind+ ':'+ theme.key, title : theme.name !== '' ? theme.name+ ' \u00b7 '+ theme.key : theme.key, picture : holder, badges : badges, actions : actions };
		} );

		const list = Nino.adminUi.cards( items, { label : t('/_admin/theme-catalogue/list') } );

		// The version and the licence are the text of the card, between its name and its button: the line of the name has room for the two badges only
		data.stock.forEach( function( theme, at ) {

			const card = list.children[at].children[0];
			const meta = el( 'p', 'theme-catalogue-meta', Nino.adminUi.format( t('/_admin/theme-catalogue/version'), theme.version )+ ( theme.license !== '' ? ' \u00b7 '+ Nino.adminUi.format( t('/_admin/theme-catalogue/license'), theme.license ) : '' ) );
			const actions = card.children[card.children.length - 1];

			card.insertBefore( meta, actions.className === 'nino-admin-cards-actions' ? actions : null );
		} );

		return list;
	};

	Nino.admin['theme-catalogue'] = Nino.adminUi.panel( {
		uri		: 'theme-catalogue',
		mount	: 'theme-catalogue-list',
		action	: 'list',
		show	: 'always',
		render	: function( data, panel ) {

			const mount = panel.mount();
			const body = el( 'div', 'theme-catalogue-body' );

			S.website = data.website === true;
			S.stamp = data.stamp;
			S.keep = data.keep;
			S.mode = data.mode;
			S.drawn++;
			S.hint = null;

			mount.innerHTML = '';
			// Where the notices of Theme's hard change go: its helpers look for this mark where the screen has no body of the Theme panel
			body.dataset.notices = '';
			mount.appendChild( body );

			// The mode is told to the bar of the workbench after every answer that has it, as the Theme panel does
			hard().tell( data.mode );

			if( S.website === false ) {
				S.hint = Nino.adminUi.notice( t('/_admin/theme-catalogue/no-theme'), { href : typeof Nino.admin.router === 'object' && Nino.admin.router !== null ? Nino.admin.router.href( 'theme', [] ) : '#theme', label : t('/_admin/theme-catalogue/no-theme/link') } );
				body.appendChild( S.hint );
			}

			if( data.stock.length === 0 ) {
				body.appendChild( Nino.adminUi.emptyState( t('/_admin/theme-catalogue/empty') ) );
				return;
			}

			const queue = [];

			body.appendChild( cards( data, panel, queue ) );

			// The pictures are asked for when the list is on the screen
			ask( panel, queue, S.drawn );
		},
	} );

	// A picture is kept while the list is redrawn by what the panel does itself - an activation -, and asked for once more each time the panel is shown: a theme of the project may have another picture then
	const showing = Nino.admin['theme-catalogue'].showCurrent;

	Nino.admin['theme-catalogue'].showCurrent = function() {
		S.pictures = {};
		showing();
	};

} )( window, document );

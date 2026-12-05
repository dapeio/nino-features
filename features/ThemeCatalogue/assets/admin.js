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
 *
 *							Above the list a theme file is chosen: it is sent to the check, which holds it
 *							and answers what is in it, and the preview dialog says it - the picture, the
 *							name, what the file holds, what stands in the way of its key - before anything is
 *							kept. Where the key is a key of the own themes the question is Replace or Keep
 *							both, with the version and the date of both; where a delivered or an installed
 *							theme has it the dialog says under which key the file is kept. Cancel lets go of
 *							the held file. Download takes a theme of the own themes through a hidden frame
 *							that is read back, so that a refusal is said in words; Delete is a destructive
 *							question. The working theme has no button of these.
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

	const when = function( time ) {
		return Nino.adminUi.dateText( new Date( time * 1000 ) );
	};

	// The panel the screen was drawn for, so that the answer of the hidden frame of a download has a place to say what the server refused
	const F = { panel : null, downloading : false };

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

	// What a refusal of the upload, the download or the delete says, at the top of the list, in the words of the server
	const refused = function( panel, status, response, fallback ) {
		hard().announce( panel, [ Nino.adminUi.api.errorText( status, response, fallback ) ] );
	};

	// The lines of a theme file that was checked, as text
	const preview = function( theme ) {

		const body = el( 'div', 'theme-catalogue-preview' );
		const lines = [];

		if( typeof theme.picture === 'string' && PICTURE.test( theme.picture ) === true ) {

			const holder = el( 'div', 'theme-catalogue-picture theme-catalogue-preview-picture' );

			place( holder, theme.picture );
			body.appendChild( holder );
		}

		body.appendChild( el( 'p', 'theme-catalogue-preview-name', ( theme.name !== '' ? theme.name+ ' \u00b7 ' : '' )+ theme.key ) );
		lines.push( Nino.adminUi.format( t('/_admin/theme-catalogue/version'), theme.version )+ ( theme.license !== '' ? ' \u00b7 '+ Nino.adminUi.format( t('/_admin/theme-catalogue/license'), theme.license ) : '' ) );

		if( theme.description !== '' )
			lines.push( theme.description );

		lines.push( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/counts'), theme.files, theme.parts, theme.styles, theme.blocks ) );

		if( theme.groups.length > 0 )
			lines.push( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/groups'), theme.groups.join(', ') ) );

		lines.forEach( function( line ) { body.appendChild( el( 'p', 'theme-catalogue-preview-line', line ) ) } );

		return body;
	};

	// What was shown is kept - or not, and the held file is let go of. The question of the key is asked in the same dialog: a key of the own themes is Replace or Keep both, a key of a delivered
	// or an installed theme is said and kept under the free key beside it, a free key is kept as it is
	const decide = function( check, panel ) {

		const theme = check.theme;
		const sentence = [];
		const choices = [];
		const body = preview( theme );
		const version = function( text ) { return text !== '' ? text : t('/_admin/theme-catalogue/upload/none') };
		const modified = theme.modified > 0 ? when( theme.modified ) : t('/_admin/theme-catalogue/upload/none');

		const send = function( how ) {

			panel.call( 'upload', { id : check.id, how : how }, function( status, response ) {

				if( status !== 200 ) {

					// The file is held on: where the key was taken since the preview the question is asked once more with what the preview says then, where another change holds the lock the same question
					// is asked once more for the retry
					if( response !== null && typeof response === 'object' && response.code === 'theme_exists' && response.theme !== null && typeof response.theme === 'object' )
						decide( { id : check.id, theme : Object.assign( response.theme, { modified : theme.modified } ) }, panel );
					else {
						refused( panel, status, response, '/_admin/theme-catalogue/error/upload' );

						if( response !== null && typeof response === 'object' && ( response.code === 'theme_busy' || response.code === 'theme_unlockable' ) )
							decide( check, panel );
					}

					return;
				}

				panel.reload( function() {

					if( response.replaced === true )
						Nino.adminUi.say( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/replaced'), response.key ) );
					else if( response.key !== response.asked )
						Nino.adminUi.say( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/kept-as'), response.asked, response.key ) );
					else
						Nino.adminUi.say( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/kept'), response.key ) );
				} );
			} );
		};

		if( theme.taken !== null ) {

			sentence.push( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/taken'), theme.key, version( theme.taken.version ), when( theme.taken.time ), version( theme.version ), modified ) );
			sentence.push( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/both-help'), theme.as )+ ' '+ t('/_admin/theme-catalogue/upload/replace-help') );

			// The order of the workbench: the further answer, Cancel, the main answer at the far right; Escape is Cancel
			choices.push( { value : 'replace', label : t('/_admin/theme-catalogue/upload/replace'), kind : 'secondary' }, { value : 'no', label : t('/_admin/common/label/cancel'), kind : 'secondary' }, { value : 'both', label : t('/_admin/theme-catalogue/upload/both'), kind : 'primary' } );
		}
		else {

			if( theme.other === true )
				sentence.push( Nino.adminUi.format( t('/_admin/theme-catalogue/upload/other'), theme.key, theme.as ) );

			choices.push( { value : 'no', label : t('/_admin/common/label/cancel'), kind : 'secondary' }, { value : 'keep', label : t('/_admin/theme-catalogue/upload/keep'), kind : 'primary' } );
		}

		sentence.forEach( function( line ) { body.appendChild( el( 'p', 'theme-catalogue-preview-key', line ) ) } );

		const opened = Nino.adminUi.choiceDialog( {
			title		: t('/_admin/theme-catalogue/upload/title'),
			message	: ( theme.name !== '' ? theme.name : theme.key )+ ( sentence.length > 0 ? '\n\n'+ sentence.join('\n') : '' ),
			content	: body,
			size		: 'form',
			choices	: choices,
			escape	: 'no',
			onChoose : function( answer ) {

				if( answer === 'no' ) {
					panel.call( 'upload-drop', { id : check.id }, function() {} );
					return;
				}

				send( answer === 'keep' ? '' : answer );
			},
		} );

		// Another question is open: the held file is not wanted
		if( opened === false )
			panel.call( 'upload-drop', { id : check.id }, function() {} );
	};

	// The file that was chosen goes to the check, which holds it; nothing is kept before the dialog is answered
	const choose = function( file, panel, field ) {

		panel.call( 'upload-check', { modified : Math.floor( file.lastModified / 1000 ) }, function( status, response ) {

			field.clear();

			if( status !== 200 || response === null || typeof response !== 'object' || typeof response.id !== 'string' || typeof response.theme !== 'object' ) {
				refused( panel, status, response, '/_admin/theme-catalogue/error/upload' );
				return;
			}

			decide( response, panel );
		}, { file : file } );
	};

	// The choice of the file above the list. The limit is the one the server answers
	const chooser = function( data, panel ) {

		const field = Nino.adminUi.fileField( {
			key			: 'theme-file',
			label		: t('/_admin/theme-catalogue/upload/label'),
			note		: Nino.adminUi.format( t('/_admin/theme-catalogue/upload/note'), Nino.adminUi.megabytes( data.limit ) ),
			accept	: '.tar.gz,.tgz,application/gzip',
			maxBytes: data.limit,
			button	: t('/_admin/theme-catalogue/upload/button'),
			onChange : function( file ) {

				if( file !== null )
					choose( file, panel, field );
			},
		} );

		return field.el;
	};

	// Download: a form post into a hidden frame, so that the browser saves the file the server answers with; a refusal is a json body that loads into the frame and is read back and said
	const download = function( theme, panel ) {

		F.panel = panel;

		let frame = dc.getElementById('theme-catalogue-download');

		if( frame === null ) {
			frame = dc.createElement('iframe');
			frame.id = 'theme-catalogue-download';
			frame.name = 'theme-catalogue-download';
			frame.hidden = true;
			frame.setAttribute( 'title', t('/_admin/theme-catalogue/download') );
			frame.setAttribute( 'tabindex', '-1' );
			frame.addEventListener( 'load', function() { downloaded( frame ) } );
			dc.body.appendChild( frame );
		}

		const fields = { action : 'theme-catalogue/download', data : JSON.stringify( { key : theme.key } ) };
		const csrf = dc.querySelector( 'input[name="_csrf"]' );

		if( csrf !== null )
			fields._csrf = csrf.value;

		const form = dc.createElement('form');

		form.method = 'post';
		form.action = ( typeof Nino.dir === 'string' ? Nino.dir : '' )+ [ '', '_admin', '' ].join('/');
		form.target = 'theme-catalogue-download';
		form.hidden = true;

		Object.keys( fields ).forEach( function( name ) {

			const input = dc.createElement('input');

			input.type = 'hidden';
			input.name = name;
			input.value = fields[name];
			form.appendChild( input );
		} );

		dc.body.appendChild( form );
		F.downloading = true;
		form.submit();
		dc.body.removeChild( form );
	};

	// The frame has loaded something: a file that is saved does not load, so it is the refusal of the server, a json body, that is said at the top of the list
	const downloaded = function( frame ) {

		if( F.downloading === false || F.panel === null )
			return;

		let body = null;

		// The empty page a frame starts with loads too, in some browsers after the post was sent
		try {
			if( frame.contentWindow.location.href === 'about:blank' )
				return;
		} catch( error ) {
			return;
		}

		F.downloading = false;

		try {
			body = JSON.parse( frame.contentDocument.body.textContent );
		} catch( error ) {
			return;
		}

		if( body === null || typeof body !== 'object' )
			return;

		// A code the words know is said in them; for one they do not know the answer is the sentence of the panel and never the text of the server (the number in front is what errorText() puts before a sentence of its own)
		const said = Nino.adminUi.api.errorText( 0, { code : body.code, params : body.params } );

		hard().announce( F.panel, [ said.indexOf('(0) ') === 0 ? t('/_admin/theme-catalogue/error/download') : said ] );
	};

	// Delete a theme of the own themes: with all its files, and it cannot be taken back
	const remove = function( theme, panel ) {

		const name = theme.name !== '' ? theme.name : theme.key;

		Nino.adminUi.confirm( 'destructive', {
			title		: t('/_admin/theme-catalogue/delete/title'),
			message	: Nino.adminUi.format( t('/_admin/theme-catalogue/delete/message'), name ),
			yes			: t('/_admin/common/label/delete'),
			no			: t('/_admin/common/label/cancel'),
			kind		: 'danger',
			visitors	: false,
			onChoose : function( ok ) {

				if( ok !== true )
					return;

				panel.call( 'delete', { key : theme.key }, function( status, response ) {

					// A theme that is gone already is gone from the list too: it is drawn anew whatever the answer was
					if( status !== 200 ) {
						panel.reload( function() { refused( panel, status, response, '/_admin/theme-catalogue/error/delete' ) } );
						return;
					}

					panel.reload( function() { Nino.adminUi.say( Nino.adminUi.format( t('/_admin/theme-catalogue/delete/done'), name ) ) } );
				} );
			},
		} );
	};

	// The cards: each with its picture or the neutral surface, the name with the key beside it as the title, and the working mark and the origin as badges, the version and the licence as the text under them - the working theme has no Activate and no Delete; a theme of the own themes has Download and Delete beside Activate.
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

			// At most three buttons: Activate, and Download and Delete for a theme of the own themes. The working theme has no Activate and no Delete; where it is a theme of the own themes
			// it has Download, which takes the folder of the own themes and not the working copy
			if( theme.working === false )
				actions.push( Nino.adminUi.button( t('/_admin/theme-catalogue/activate'), function() { activate( theme, panel ) }, { kind : 'secondary', small : true } ) );

			if( theme.kind === 'own' )
				actions.push( Nino.adminUi.button( t('/_admin/theme-catalogue/download'), function() { download( theme, panel ) }, { kind : 'secondary', small : true } ) );

			if( theme.kind === 'own' && theme.working === false )
				actions.push( Nino.adminUi.button( t('/_admin/common/label/delete'), function() { remove( theme, panel ) }, { kind : 'danger', small : true } ) );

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
			body.appendChild( chooser( data, panel ) );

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

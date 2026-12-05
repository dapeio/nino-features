/**
 *	Nino features
 *	Theme lab					The panel "Theme lab" (#theme-lab, see Modules\ThemeLab\Admin beside this file): the work surface at the working theme - the context bar with the name of
 *										the theme and the tools of the preview, the areas of the lab at the left and the website at the right, the bar of a work surface under them.
 *
 *										The address is #theme-lab/theme-lab/<area>/<part>...: the area is the first part, and no theme is named - there is one working theme. The areas are
 *										the registry AREAS; an area that has nothing built yet says so with a sentence, and the one that has something has its render( body, lab ), which
 *										draws into the element it is given and changes the draft through lab.change( path, text ).
 *
 *										The draft is what the screen holds until it is saved: the text files that differ from the working theme, each by its path, and the stamp of the
 *										working theme they were made on. It is sent to the preview once the hand has rested (Nino.adminUi.previewFrame()), and the page of the website in the
 *										frame - a page of the project or the demo of a group of components - is drawn with it. A working theme that was changed since the stamp is a conflict:
 *										the screen says so and reads the theme anew. A website that is no theme website says so with the way to the conversion in the panel Theme, and shows
 *										no surface.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// The mount of the panel, the width of the page for each width of the preview and the pattern of the name of a group of components
	const MOUNT = 'theme-lab-list';
	const WIDTHS = { mobile : 390, tablet : 768, desktop : 1280 };
	const GROUP = /^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/;

	// The areas of the lab, in the order of their tabs. An area that is built has its render( body, lab ): it draws into the element it is given and says what it
	// changes of the draft through lab.change( path, text ), with null for a file that is back to what the working theme has; one that has none shows the sentence
	// of /_admin/theme-lab/area/<key>/empty
	const AREAS = [
		{ key : 'tokens', render : null },
		{ key : 'css', render : null },
		{ key : 'details', render : null },
	];

	// What the screen holds: the answer it was drawn from, the stamp of the working theme the draft was made on, the draft (the changed text files by their paths), the page
	// of the preview as 'page:<path>' or 'demo:<group>', the width of it, the area that is open and the parts of the screen
	const S = {
		data		: null,
		stamp		: '',
		files		: Object.create( null ),
		page		: '',
		width		: 'desktop',
		area		: AREAS[0].key,
		panel		: null,
		view		: null,
		loop		: null,
		// Whether the lab is the screen: set while it is shown, and taken back by a move to another panel (see the end of this file)
		on			: false,
	};

	// The element the lab is watched on to tell that it left the screen, and the function that watches it (set at the end of this file)
	let watched = null;
	let watch = function() {};

	/**
	 *	A word of the panel in the language of the interface: a fill /_admin/theme-lab/<key>
	 *
	 *	@param		{string}		key
	 *	@param		{...*}			params			What goes where the text has %s, %d or %n
	 *
	 *	@return		{string}
	 */
	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/theme-lab/'+ key ), ...params );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	const router = function() {
		return typeof Nino.admin.router === 'object' && Nino.admin.router !== null ? Nino.admin.router : null;
	};

	// --- the address ------------------------------------------------------------------------------------------------

	/**
	 *	What an address names: the area, which is the first part where it is the key of one, and the parts that are the area's. An address that names no area is the first
	 *	one - the screen writes the true address over it. No part at all is the lab as it starts
	 *
	 *	@param		{Array}			parts				The parts of the address, as Nino.admin.router.current() reads them
	 *
	 *	@return		{Object}									{ area, parts }
	 */
	const areaOf = function( parts ) {

		const list = Array.isArray( parts ) === true ? parts : [];
		const at = AREAS.findIndex( function( area ) { return area.key === list[0] } );

		return at === -1 ? { area : AREAS[0].key, parts : [] } : { area : AREAS[at].key, parts : list.slice( 1 ) };
	};

	// The parts of the address of an area
	const partsOf = function( area, rest ) {
		return [ area ].concat( rest ?? [] );
	};

	// --- the draft --------------------------------------------------------------------------------------------------

	const isDirty = function() {
		return Object.keys( S.files ).length > 0;
	};

	/**
	 *	A text file of the draft: its text, or null for a file that is back to what the working theme has. The preview is sent once the hand has rested
	 *
	 *	@param		{string}			path				The path of the file below the folder of the theme
	 *	@param		{string|null}	bytes
	 *
	 *	@return		{void}
	 */
	const change = function( path, bytes ) {

		if( bytes === null )
			delete S.files[path];
		else
			S.files[path] = String( bytes );

		if( S.view === null )
			return;

		S.view.bar.set( { dirty : isDirty() } );
		S.loop.schedule();
	};

	// The draft is given up: nothing of it is kept, and the bar is clean
	const drop = function() {

		S.files = Object.create( null );

		if( S.view !== null )
			S.view.bar.set( { dirty : false } );
	};

	// The draft is asked for with the token the screen holds, so that the server renews it: the files are the changed ones and the stamp is the one the screen read
	const send = function( token, done ) {
		S.panel.call( 'preview', { token : token, stamp : S.stamp, files : S.files }, done );
	};

	// The address of the page of the preview with the query that asks for the draft: a page of this site and no other, or the demo of a group by its name
	const addressOf = function( query ) {

		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';
		const kind = S.page.slice( 0, 5 );
		const value = S.page.slice( 5 );

		if( kind === 'demo:' && GROUP.test( value ) === true )
			return dir+ '/?nino-demo='+ value+ '&'+ query;

		return dir+ ( kind === 'page:' && /^\/(?![\/\\])/.test( value ) === true ? value : '/' )+ '?'+ query;
	};

	// What the preview may show: the pages of the project, then the demo of each group that has one
	const shows = function( data ) {

		const pages = data.pages.map( function( page ) {
			return { value : 'page:'+ page.path, label : page.title === '' ? page.path : page.title+ ' ('+ page.path+ ')' };
		} );

		return pages.concat( data.demos.map( function( demo ) {
			return { value : 'demo:'+ demo.key, label : word( 'preview/demo', demo.label === '' ? demo.key : demo.label ) };
		} ) );
	};

	// The page that is shown first: the start page where the project has one
	const firstPage = function( list ) {

		const start = list.find( function( entry ) { return entry.value === 'page:/' } );

		return start !== undefined ? start.value : ( list[0] !== undefined ? list[0].value : 'page:/' );
	};

	// --- the screen -------------------------------------------------------------------------------------------------

	/**
	 *	A website that is no theme website: the sentence with the way to the conversion in the panel Theme, and nothing to work on
	 *
	 *	@param		{Element}		mount
	 *
	 *	@return		{void}
	 */
	const noTheme = function( mount ) {

		const where = router();

		mount.appendChild( Nino.adminUi.notice( word('no-theme'), { href : where !== null ? where.href( 'theme', [] ) : '#theme', label : word('no-theme/link') } ) );
	};

	/**
	 *	The answer Overwrite of a conflict: the working theme is read for its stamp alone, and the draft - the files that differ - is laid over it as it is
	 *
	 *	@param		{Object}		panel
	 *	@param		{Object}		bar						The bar of the surface, whose line says what goes wrong
	 *
	 *	@return		{void}
	 */
	const adopt = function( panel, bar ) {

		panel.call( 'list', {}, function( status, response ) {

			if( status !== 200 || response.website !== true ) {
				bar.line.error( status, response, '/_admin/theme-lab/error/preview' );
				return;
			}

			S.stamp = response.stamp;
			Nino.adminUi.say( word('adopted'), { kind : 'info' } );
			S.loop.flush();
		} );
	};

	/**
	 *	The screen: the areas beside the preview, and the bar under them
	 *
	 *	@param		{Object}		data					What the API answered
	 *	@param		{Object}		panel
	 *
	 *	@return		{void}
	 */
	const render = function( data, panel ) {

		const mount = panel.mount();

		if( S.loop !== null )
			S.loop.stop();

		S.loop = null;
		S.view = null;
		S.on = true;
		S.panel = panel;
		S.data = data;
		S.stamp = data.stamp;
		S.files = Object.create( null );
		mount.innerHTML = '';

		if( data.website !== true ) {
			noTheme( mount );
			return;
		}

		const list = shows( data );
		const where = router();
		const named = where === null ? { panel : '', parts : [] } : where.current();
		const wanted = areaOf( named.panel === 'theme-lab' ? named.parts : [] );

		// An address that names no area is the area that was open: a coming back to the lab by the rail is #theme-lab and lands where it was left
		const named_ = named.panel === 'theme-lab' && AREAS.some( function( one ) { return one.key === named.parts[0] } ) === true;
		const at = named_ === true ? wanted : { area : S.area, parts : [] };

		S.page = firstPage( list );
		S.area = at.area;
		watch();

		const level = el( 'div', 'theme-lab-level' );

		const lab = { change : change, isDirty : isDirty, data : data, parts : at.parts, flush : function() { S.loop.flush() } };

		// The areas, each in a pane of its own: one that is not built says so in a sentence
		const items = AREAS.map( function( area ) {

			const body = el( 'div', 'theme-lab-area' );

			body.dataset.area = area.key;

			if( area.render === null )
				body.appendChild( Nino.adminUi.emptyState( word( 'area/'+ area.key+ '/empty' ) ) );
			else
				area.render( body, lab );

			return { key : area.key, label : word( 'area/'+ area.key ), panel : body };
		} );

		const strip = Nino.adminUi.tabs( items, {
			id			: 'theme-lab-areas',
			label		: word('areas'),
			active	: at.area,
			onSelect	: function( key ) {

				S.area = key;

				if( where !== null )
					where.go( 'theme-lab', partsOf( key ) );
			},
		} );

		const settings = el( 'div', 'theme-lab-settings' );

		settings.appendChild( strip.el );
		items.forEach( function( item ) { settings.appendChild( item.panel ) } );

		const tools = Nino.adminUi.previewTools( {
			icons		: true,
			pages		: list,
			page		: S.page,
			width		: S.width,
			onPage	: function( value ) {
				S.page = value;
				S.loop.reload();
			},
			onWidth	: function( name ) {
				S.width = name;
				S.loop.width( name );
			},
			// The draft is sent once more and the page loaded with it
			onReload	: function() { S.loop.flush() },
		} );

		const context = Nino.adminUi.contextBar( {
			panel		: Nino.adminUi.panelName( mount ),
			title		: data.theme.name !== '' ? data.theme.name : data.theme.key,
			code		: data.theme.name !== '' ? data.theme.key : '',
			tools		: tools.el,
			within	: mount,
		} );

		// The one bar of the panel: the state of the draft and Save. Nothing of the areas writes yet, so Save is not shown until an area that writes brings it
		const bar = Nino.adminUi.saveBar( {
			id			: 'theme-lab-bar',
			restore	: false,
			onSave	: function( done ) { done( false ) },
		} );

		bar.save.hidden = true;

		const split = Nino.adminUi.split( {
			id			: 'theme-lab-split',
			fill		: true,
			settings	: settings,
			preview	: { src : 'about:blank', title : word('preview/title'), width : WIDTHS[S.width] },
		} );

		// The loop that keeps the preview in step with the draft: it is sent once the hand has rested
		S.loop = Nino.adminUi.previewFrame( {
			split		: split,
			send		: send,
			widths	: WIDTHS,
			mark		: 'loose',
			address	: addressOf,
			onError	: function( status, response ) {

				// The working theme is not the one the draft was made on: the question of a conflict of a work surface - Reload reads the theme anew and the draft is gone,
				// Overwrite lays the draft over the theme as it is, Cancel leaves everything as it is
				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {

					Nino.adminUi.conflict( {
						message		: word('changed'),
						text			: { reloadMessage : word('changed/reload') },
						onReload	: function() { panel.reload() },
						onOverwrite	: function() { adopt( panel, bar ) },
					} );
					return;
				}

				bar.line.error( status, response, '/_admin/theme-lab/error/preview' );
			},
		} );

		// Leaving the lab with a draft that is not saved is asked about by the shell; Discard is the draft given up
		if( typeof Nino.admin.dirty === 'object' && Nino.admin.dirty !== null )
			Nino.admin.dirty.register( 'theme-lab', bar.entry( { discard : drop } ) );

		S.view = { level : level, bar : bar, split : split, tools : tools, strip : strip, context : context };

		level.appendChild( context );
		level.appendChild( split.el );
		level.appendChild( bar.el );
		mount.appendChild( level );

		// The address is the one the screen has: a part that was cut or an area that is none is written over
		if( where !== null )
			where.set( 'theme-lab', partsOf( at.area, at.parts ) );

		S.loop.flush();
	};

	// The panel, as the workbench asks for it: by its uri. The theme is asked for every time the panel is shown - but not over a draft that is not saved
	Nino.admin['theme-lab'] = Nino.adminUi.panel( {
		uri		: 'theme-lab',
		mount	: MOUNT,
		render	: render,
		show	: 'always',
	} );

	Object.assign( Nino.admin['theme-lab'], {

		// The registry of the areas and the model, for what drives the screen without a page
		areas : AREAS,
		model : { state : S, areaOf : areaOf, partsOf : partsOf, change : change, isDirty : isDirty, addressOf : addressOf, shows : shows, firstPage : firstPage, WIDTHS : WIDTHS },
	} );

	const asked = Nino.admin['theme-lab'].showCurrent;

	// The shell switches panels with pushState, which fires no hashchange: the lab is off the screen when its element has no box any more, and the next showing is
	// a coming back and not a step between its areas
	watch = function() {

		const mount = Nino.admin['theme-lab'].mount();

		if( mount === null || mount === watched || typeof wn.ResizeObserver !== 'function' )
			return;

		watched = mount;
		new wn.ResizeObserver( function( entries ) {

			entries.forEach( function( entry ) {
				if( entry.contentRect.width === 0 && entry.contentRect.height === 0 )
					S.on = false;
			} );
		} ).observe( mount );
	};

	// A step of the browser to another panel is a hashchange: that is the lab left as well
	wn.addEventListener( 'hashchange', function() {

		const where = router();

		if( where !== null && where.current().panel !== 'theme-lab' )
			S.on = false;
	} );

	Nino.admin['theme-lab'].showCurrent = function() {

		const where = router();

		watch();

		// A lab that is drawn and is shown at its own address (a step through the history between the areas) or holds a draft (a coming back to it) is not read anew: the
		// area follows the address, and the address is the one of the screen. A part that names no area is the area that is open
		if( S.view !== null && where !== null && ( S.on === true || isDirty() === true ) ) {

			const named = where.current();

			if( named.panel !== 'theme-lab' )
				return;

			const at = areaOf( named.parts );
			const named_ = AREAS.some( function( one ) { return one.key === named.parts[0] } );
			const area = named_ === true ? at.area : S.area;

			S.on = true;
			S.area = area;
			S.view.strip.select( area );
			where.set( 'theme-lab', partsOf( area, named_ === true ? at.parts : [] ) );
			return;
		}

		asked();
	};

} )(window,document);

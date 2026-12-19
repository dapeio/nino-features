/**
 *	Nino features
 *	Theme lab					The panel "Theme lab" (#theme-lab, see Modules\ThemeLab\Admin beside this file): the work surface at the working theme - the head with the title and the strip of the areas beside it,
 *										the area under it with the preview beside it - the tools of the preview stand in the bar over the preview - and the bar of a work surface at the foot.
 *
 *										The address is #theme-lab/theme-lab/<area>/<part>...: the area is the first part, and no theme is named - there is one working theme. The areas are
 *										the registry AREAS, in the order of their tabs: Page, Components, Blocks and Header & footer (admin-blocks.js), Theme CSS and Details. Each has its render( body, lab ), which draws into the element it is given and
 *										changes the draft through lab.change( path, text ). Page, Theme CSS and a component that is open stand beside the preview; Blocks, Details and the list of the components have the whole width (WHOLE): the one surface stays
 *										in the tree and a mark on the level hides the preview. An address that names no area is the first one.
 *
 *										The draft is what the screen holds until it is saved: the text files that differ from the working theme, each by its path, and the stamp of the
 *										working theme they were made on. It is sent to the preview once the hand has rested (Nino.adminUi.previewFrame()), and the page of the website in the
 *										frame - a page of the project or the demo of a group of components - is drawn with it. A working theme that was changed since the stamp is a conflict:
 *										the screen says so and reads the theme anew. A website that is no theme website says so with the way to the conversion in the panel Theme, and shows
 *										no surface.
 *
 *										The area Page lists the tokens of the page, a field for each: the value as the working theme stores it (120%, 3rem, a number, a word), - and + beside it, and
 *										the reset, which takes the value away. They stand under the headings Sizes, Spacing, Text, Shape and motion and, where there is one the lists do not know, Other. A search (the name and the
 *										custom property) and the switch "Only set" narrow them; the narrowing is applied when it changes and after a save or a discard, and never while the hand types in a field. The stepper is a block of this script: Nino.adminUi.button() and a text
 *										or a number field. What a press does is arithmetic on the text of the value (STEPPER); what the preview measures stands beside the field, from the frame's own
 *										document (:root, in pixels, at the width shown). The empty field names the default in words: the token a var() points to (a token of the page is "Page: ..." at a component), or that the
 *										default is calculated. A value goes into the draft as the part.json of its group - the one text file the part is - and Save writes
 *										the files of the draft through the action save, which the server checks against the kernel's rule for a value.
 *
 *										The area Styles is the list of the groups of components - one row each with its name, its components, its styles and its tokens, over it the search and "Take from a theme" - and, where a row was
 *										opened, the list of the styles of its components at #theme-lab/looks/<group>. A style is opened in its editor at #theme-lab/looks/<group>/<component>/<style>[/<tab>]: the tabs are Tokens, CSS and
 *										Details, and the base style has no Details. An editor is built once and held, and a field is named by its style, so that two editors never share an id. The tab is in the address unless it is the first.
 *										A field of Tokens reads and writes the tokens of its own level: the base style those of the part, any other style those of its entry in the part.json; the empty field of a style names the value of the base
 *										style. The preview shows the demo of the group with the style as the standard style of its component - in the request of the preview only, never in the draft - and goes back to the page it showed where the
 *										editor is left, unless the hand chose another. The tab CSS of the base style is the css of the whole group, one field that every component of the group has; the tab CSS of another style is the css file of
 *										that style, and typing in the tab of a built-in style makes the entry of the theme for it. The tab Details has the label in each language, the ground and where the style came from; the word is read only.
 *										The css is held to the rule of the kernel (the action css) once the hand has rested. A style is added in a dialog (the word and the label) and is opened in its editor afterwards. Taking one away is the action
 *										remove, on the stamp: a style no page names is soft, one that is named - or that nobody could be asked about - is the hard change of the panel Theme, in its dialog (Nino.admin.theme.hard), with the pages named
 *										and the tick of the maintenance mode, and the server saves a state first. A draft that stands makes the removal wait. The standard style of a component is a choice in the list.
 *										The page is a group of the list like the others: its one component, page, has the base style - its editor has the tabs Tokens and CSS, the CSS being the theme.css - and the styles of the page, which are added, duplicated,
 *										made the standard style and taken away as those of a component are. A style of the page has the tabs Tokens (the tokens of the page), CSS (every selector starts with the class of the style, checked with the word of the style)
 *										and Details, with the label, the ground and the switch Hidden - the Builder leaves a hidden style out where a page chooses its style. The preview shows the page in the style that is open - the query nino-preview-look, which names
 *										the base style as regular - and each page in its own choice where no editor of the page is open. A style of the page has no place in the style pool.
 *										Under the table of the styles of a component stands the section Additions (the words of the kernel's mod: eng, rund, fett ...): a table of the additions the draft has, in the order of the axes of the kernel, and the dialog that adds one - an
 *										axis of those the list offers (all with a word an attribute of the component does not say: ATTRIBUTE_MODS of ThemeLab.php) and a word of it that is no look and no addition of the component yet. An addition has tokens and nothing else, so its editor, at
 *										#theme-lab/looks/<group>/<component>/<word> - a word is a look or an addition, never both - is the token view of a style over the entry mods.<component>.<word> of the draft, with no tabs and no tile. The preview shows it by the class
 *										<component>--mod-<word>, which the script puts on the elements of the component in the frame (markMod()) while its editor is open: the bundle of the draft has the rule of the addition. An addition with no value is not
 *										in the file, and Save waits for one. Delete takes it from the draft - a save takes it from the theme - and the menu copies a saved addition to the look pool (lookpool-copy with the word in mod).
 *										The area Blocks (admin-blocks.js) is a list of the blocks of the pages over the whole width, the area Header & footer a tile for the header and one for the footer with the list of the forms of each place under it, and both draw their rows as a table or as tiles (admin-pool.js: tile(), views()). The forms of a block are a level under Blocks as well: under() with no strip of tabs has the context bar alone. An area may have show() and hide(), which enter() calls for the area that is shown and for the others; Blocks uses them to bring its view back after the lab is read anew.
 *
 *										"Take from a theme" stands over the list and in the tab Part: a dialog asks for the theme to take from - the delivered one, the installed ones, the own ones, not the working theme -
 *										and, once it is chosen, for a part of it or a look of it; the screen sends the kind and key of the theme and the words of what is taken (the group, the component and the word
 *										of a look), never a path. A part replaces the working theme's whole and is the hard change of the panel Theme in its dialog (Nino.admin.theme.hard) with the tick of the
 *										maintenance mode; a look is soft, and a word the theme has already is a question whether to replace it. The answer says whether the part applies, rests or is left out. A draft
 *										that stands makes taking wait.
 *
 *										The area Theme CSS is a field for the theme.css of the working theme. What is typed is held to the rule of the kernel for the css of a theme by the action css once
 *										the hand has rested: a css that keeps it goes into the draft, one that does not stays in the field with the findings - each with its line - and out of the draft, and
 *										Save is blocked while it stands. The area Details holds the name and the description in each language of the site, the version, the licence, the picture and the proposal
 *										for the brand: they go into the draft as the theme.json of the working theme with the details changed. The picture is a file that is sent at once (the action picture), on
 *										the stamp, and not a part of the draft; it is a screenshot the hand chooses or a picture the browser makes of the preview - a page of a frame of its own at 1280 by 800, drawn
 *										into a canvas - which is shown in a dialog first and sent when the hand says so, and the button waits while a draft stands. The brand is written into the draft by one button only, with the values the project holds in Design, and taken out by another; the area says that colours and fonts belong to the project and has the link to Design.
 *										Under the brand stand "Save as theme" (a name, which Theme makes a key of; a key that is taken asks whether to replace it or to give another name) and "Download as file";
 *										both are made of the saved theme and wait while a draft stands.
 *
 *										The list of the groups of components has the shapes three to a row, four to a row and the table, the table first; the picture of a tile is the demo of its group, as the working theme stores it. While the draft
 *										holds a change, a sentence over the tiles says that the pictures show the saved theme.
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

	// The areas of the lab, in the order of their tabs (admin-blocks.js adds Blocks and Header & footer before Details). An area that is built has its render( body, lab ): it draws into the element it is given and says what it
	// changes of the draft through lab.change( path, text ), with null for a file that is back to what the working theme has; one that has none shows the sentence
	// of /_admin/theme-lab/area/<key>/empty. What else an area is given: lab.parts (the parts of the address behind the area), lab.onFrame( fn ) (called with the document
	// of the frame each time the frame has loaded, and when the preview is back on the screen after an area that has the whole width), lab.onReset( fn ) (called where the draft is thrown away), lab.onSaved( fn ) (called where the draft was saved, with the parts and the
	// answer), lab.onAdopted( fn ) (called where the draft was laid over a working theme that had moved), lab.onBeforeSave( fn ) (called before the draft is sent, as fn( next ), and answers next( true ) to go on and next( false ) to stop), lab.pending( key, on ) (the area has
	// input that is not in the draft yet or is kept out of it: the draft counts as changed), lab.block( key, text ) (the sentence that says why Save waits, '' for none),
	// lab.call( action, payload, done, extra ) (a request of the panel), lab.under( options ) (a level under the area, see under()) and lab.keep and lab.file (the buttons Save as theme and Download as file, which the area Details places).
	// An area may have show() and hide() beside render(): show() is called each time the area is the one that is shown, hide() each time another one is - both are called over and over, and do nothing the second time
	const AREAS = [
		{ key : 'looks', render : function( body, lab ) { renderComponents( body, lab ) }, show : function() { showImport() }, hide : function() { hideImport() } },
		{ key : 'details', render : function( body, lab ) { renderDetails( body, lab ) } },
	];

	// The areas that have the whole width: the preview is hidden by a mark on the level, and the one surface stays in the tree
	const WHOLE = [ 'blocks', 'frames', 'details' ];

	// What the screen holds: the answer it was drawn from, the stamp of the working theme the draft was made on, the draft (the changed text files by their paths), the page
	// of the preview as 'page:<path>' or 'demo:<group>', the width of it, the area that is open and the parts of the screen
	const S = {
		data		: null,
		stamp		: '',
		files		: Object.create( null ),
		page		: '',
		// The look of the page that the preview is asked to draw: the style whose editor is open in the group Page - regular for the base style - and none where no such editor is open, where each page draws its own choice
		look		: '',
		width		: 'desktop',
		area		: AREAS[0].key,
		panel		: null,
		view		: null,
		loop		: null,
		// Whether the lab is the screen: set while it is shown, and taken back by a move to another panel (see the end of this file)
		on			: false,
		typing	: null,
		// The areas that hold input which is not in the draft (key => true), and what keeps Save from going on (key => sentence)
		pending	: Object.create( null ),
		blocks	: Object.create( null ),
		// The number of the screen as it is drawn: a question that was asked on an earlier one is no question about this one
		gen			: 0,
		// The writing requests that are out on this screen (save, keep, picture): their answer decides, a question of a conflict is not asked meanwhile
		writes	: 0,
		hooks		: { frame : [], reset : [], saved : [], before : [], adopted : [] },
	};

	// The button that makes the picture of the preview, while the area Details is drawn, and whether a picture is being made: it waits for both
	const M = { button : null, busy : false };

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

	// A sentence with a count: the key with '/one' where the count is one
	const many = function( key, count, ...params ) {
		return word( count === 1 ? key+ '/one' : key, count, ...params );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	const router = function() {
		return typeof Nino.admin.router === 'object' && Nino.admin.router !== null ? Nino.admin.router : null;
	};

	// --- the address ------------------------------------------------------------------------------------------------

	// The addresses of the areas an earlier lab had, and the place that took them over: the page and the CSS of the theme are the editor of the base style of the row Page of the area Styles - the CSS with its tab CSS -, a component with its tab is
	// the group in the area Styles with that tab. The one place that reads them: a bookmark of the lab is an address, and every reader of an address asks areaOf() or namesArea()
	const earlier = function( list ) {

		if( list[0] === 'page' )
			return Object.assign( [ 'looks', 'page', 'page', 'regular' ], { words : undefined } );

		if( list[0] === 'css' )
			return Object.assign( [ 'looks', 'page', 'page', 'regular', 'css' ], { words : undefined } );

		if( list[0] !== 'components' )
			return list;

		const moved = [ 'looks' ].concat( list.slice( 1, 3 ) );

		moved.words = Array.isArray( list.words ) === true ? [ false ].concat( list.words.slice( 1, 3 ) ) : undefined;

		return moved;
	};

	/**
	 *	What an address names: the area, which is the first part where it is the key of one, and the parts that are the area's. An address that names no area is the first
	 *	one - the screen writes the true address over it. No part at all is the lab as it starts. The addresses of the earlier areas Page, Theme CSS and Components name the place that took them over
	 *
	 *	@param		{Array}			parts				The parts of the address, as Nino.admin.router.current() reads them
	 *
	 *	@return		{Object}									{ area, parts }
	 */
	const areaOf = function( parts ) {

		const list = earlier( Array.isArray( parts ) === true ? parts : [] );
		const at = AREAS.findIndex( function( area ) { return area.key === list[0] } );

		if( at === -1 )
			return { area : AREAS[0].key, parts : [] };

		// What the address wrote as a word stays one behind the area: the kernel reads it as a key once it is written as text
		const rest = list.slice( 1 );
		rest.words = Array.isArray( list.words ) === true ? list.words.slice( 1 ) : undefined;

		return { area : AREAS[at].key, parts : rest };
	};

	// Whether the address names an area of the lab, an earlier one included
	const namesArea = function( parts ) {

		const list = earlier( Array.isArray( parts ) === true ? parts : [] );

		return AREAS.some( function( area ) { return area.key === list[0] } );
	};

	// The parts of the address of an area
	const partsOf = function( area, rest ) {

		const given = Array.isArray( rest ) === true ? rest : [];

		return [ area ].concat( given.map( function( part, at ) { return given.words !== undefined && given.words[at] === true ? { word : part } : part } ) );
	};

	// The parts of the address the screen writes for an area: the area Styles names the group that is open - and, where the editor of a style is open, its component, its word and the tab it shows unless that is
	// the first -, every other area the parts it was given
	const placed = function( area, rest ) {

		if( area !== 'looks' )
			return partsOf( area, rest );

		if( CO.group === '' )
			return partsOf( area, [] );

		if( CO.edit === null )
			return partsOf( area, [ CO.group ] );

		return partsOf( area, [ CO.group, CO.edit.component, CO.edit.look ].concat( CO.tab === SUBS[0] ? [] : [ CO.tab ] ) );
	};

	// --- the draft --------------------------------------------------------------------------------------------------

	// Unsaved input of the screen: the files of the draft, and a value that was typed and that no field takes - it is not in the draft, and it is lost with the screen
	const isDirty = function() {
		return Object.keys( S.files ).length > 0 || Object.keys( S.pending ).length > 0 || Object.keys( T.invalid ).length > 0;
	};

	// What the bar and the two buttons above the areas say of the draft: the copy and the file are made of the saved theme, so they wait while a draft stands
	const sync = function() {

		if( S.view === null )
			return;

		S.view.bar.set( { dirty : isDirty() } );

		[ S.view.keep, S.view.file ].forEach( function( button ) {
			button.disabled = isDirty();
			button.title = isDirty() === true ? word('draft/wait') : '';
		} );

		// The picture of the preview shows the draft and is made of the saved theme, so it waits like them
		if( M.button !== null ) {
			M.button.disabled = isDirty() === true || M.busy === true;
			M.button.title = isDirty() === true ? word('details/picture/make/wait') : '';
		}

		// The buttons of the list of styles that work on the saved theme wait while a draft stands, and say so
		waiting();
	};

	// An area has input that is not in the draft yet, or that is kept out of it, or has taken it back
	const pending = function( key, on ) {

		if( on === true )
			S.pending[key] = true;
		else
			delete S.pending[key];

		sync();
	};

	// The sentence that says why Save waits - one per area; the bar says the first
	const block = function( key, text ) {

		S.blocks[key] = text;

		if( S.view !== null )
			S.view.bar.set( { blocked : Object.keys( S.blocks ).map( function( one ) { return S.blocks[one] } ).find( function( one ) { return one !== '' } ) ?? '' } );
	};

	// The next picture of the screen, after the next one: where a layout that was changed has been laid out. Without a window that draws, a timer
	const later = function( fn ) {

		const frame = typeof wn.requestAnimationFrame === 'function' ? wn.requestAnimationFrame.bind( wn ) : function( run ) { return wn.setTimeout( run, 16 ) };

		frame( function() { frame( fn ) } );
	};

	/**
	 *	The level has the whole width where what is open has it: the areas Blocks and Details, the list of the components and the list of the styles of a group - the preview is hidden by a mark on the level and nothing else, so that the one surface
	 *	stays in the tree and keeps its mark as a surface. The narrow view that shows the preview hides the settings, so the settings are shown first. What stands beside the preview, after what had the
	 *	whole width, has a frame that loaded while it had no layout: what the areas measure of the page (the tokens of the width of the window) is then measured once more, once the page has been drawn
	 *
	 *	@return		{void}
	 */
	const layout = function() {

		if( S.view === null )
			return;

		const level = S.view.level;
		const had = level.dataset.whole === 'true';

		if( WHOLE.indexOf( S.area ) !== -1 || ( S.area === 'looks' && ( CO.group === '' || CO.edit === null ) ) ) {

			S.view.split.show('settings');
			level.dataset.whole = 'true';
			return;
		}

		if( had === false )
			return;

		delete level.dataset.whole;

		later( function() {

			if( S.view !== null && S.view.level === level && level.dataset.whole !== 'true' )
				S.hooks.frame.forEach( function( fn ) { fn( frameDocument() ) } );
		} );
	};

	/**
	 *	An area is shown: it is the one the screen holds. A component that is open in another area is closed with it
	 *
	 *	@param		{string}		key
	 *
	 *	@return		{void}
	 */
	const enter = function( key ) {

		S.area = key;

		if( key !== 'looks' && CO.group !== '' )
			closeComponent();

		AREAS.forEach( function( area ) {
			if( area.key !== key && typeof area.hide === 'function' )
				area.hide();
		} );

		AREAS.forEach( function( area ) {
			if( area.key === key && typeof area.show === 'function' )
				area.show();
		} );

		layout();
	};

	/**
	 *	The level under the head as it stands: with no level open nothing stands between the head - the title, the strip of the areas - and the surface; with one open the context bar of that level (the way back,
	 *	its name and its key) and the strip of its tabs, where it has one, stand under the head. The bar is built anew and put in the place of the old one. The head keeps its tabs, and the tools of the preview
	 *	stand in the bar over the preview: neither is part of the level
	 *
	 *	@return		{void}
	 */
	const redress = function() {

		const view = S.view;
		const level = view.under;

		if( view.context !== null )
			view.context.remove();

		if( view.row !== null )
			view.row.remove();

		view.context = null;
		view.row = null;

		if( level === null )
			return;

		const bar = Nino.adminUi.contextBar( {
			back		: level.back,
			title		: level.title,
			code		: level.code,
			icons		: level.icons,
			within	: view.mount,
		} );

		// The way back goes up a level and keeps the draft: the guard of the shell asks nothing of a link that says so
		const keep = function( node ) {

			if( node.tagName === 'A' && String( node.className ).split(' ').indexOf('nino-admin-back-link') !== -1 )
				node.dataset.keepDraft = '';

			Array.prototype.forEach.call( node.children ?? [], keep );
		};

		keep( bar );

		view.level.insertBefore( bar, view.split.el );
		view.context = bar;

		// A level with no strip of tabs - the variants of a block - has no row
		if( level.strip === undefined || level.strip === null )
			return;

		const row = el( 'div', 'theme-lab-level-tabs' );

		row.appendChild( level.strip.el );
		view.level.insertBefore( row, view.split.el );
		view.row = row;
	};

	/**
	 *	The level under an area: a component that is open, the variants of a block. The context bar with the way back, the name and the key of what is open stands under the head, and the strip of its tabs under
	 *	the bar; the area stays the one that is open and keeps its tab in the head. Leaving the level takes the bar and the strip away
	 *
	 *	@param		{Object}		options					{ title, code, back, icons, strip, focus } - back is { to, href, onClick } as the context bar takes it, icons the elements beside the name (a menu), strip a Nino.adminUi.tabs() (none: no row of tabs); focus puts the focus on the name
	 *
	 *	@return		{Object}										{ leave() }
	 */
	const under = function( options ) {

		const view = S.view;

		if( view === null )
			return { leave : function() {} };

		view.under = options;
		redress();

		if( options.focus === true ) {

			const title = view.context.querySelector('.nino-admin-contextbar-title');

			if( title !== null ) {
				title.tabIndex = -1;
				title.focus();
			}
		}

		return { leave : function() {

			if( S.view === view && view.under === options ) {
				view.under = null;
				redress();
			}
		} };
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

		sync();
		S.loop.schedule();
	};

	// The draft is asked for with the token the screen holds, so that the server renews it: the files are the changed ones - and the part of a group that has the preview show one of its looks, written with that look
	// as the standard of its component - and the stamp is the one the screen read
	const send = function( token, done ) {
		S.panel.call( 'preview', { token : token, stamp : S.stamp, files : previewFiles() }, done );
	};

	// The address of the page of the preview with the query that asks for the draft: a page of this site and no other, or the demo of a group by its name. Where the editor of a style of the page is open the query says the
	// style as well (nino-preview-look, which the kernel reads in a request with a draft only): the page is drawn in it, and the base style is asked for as regular - a page that chooses a style of its own would be measured in that
	const addressOf = function( query ) {

		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';
		const kind = S.page.slice( 0, 5 );
		const value = S.page.slice( 5 );

		if( kind === 'demo:' && GROUP.test( value ) === true )
			return dir+ '/?nino-demo='+ value+ '&'+ query;

		return dir+ ( kind === 'page:' && /^\/(?![\/\\])/.test( value ) === true ? value : '/' )+ '?'+ query+ ( S.look !== '' ? '&nino-preview-look='+ S.look : '' );
	};

	// The style of the page the preview is asked to draw: another one is a reload of the page, the draft is as it was
	const lookShown = function( look ) {

		if( S.look === look )
			return;

		S.look = look;

		if( S.view !== null && S.loop !== null )
			S.loop.reload();
	};

	// What the preview may show: the pages of the project - the pages of the client portal last and marked - then the demo of each group that has one
	const shows = function( data ) {

		const pages = data.pages.map( function( page ) {

			const label = page.title === '' ? page.path : page.title+ ' ('+ page.path+ ')';

			return { value : 'page:'+ page.path, label : page.portal === true ? word( 'preview/portal', label ) : label };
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

	// --- the stepper: what a token takes and what a press does to it -------------------------------------------------

	// How a value is written, as the kernel reads it (\Nino\Components): a share of the default, a length of its own, a number, a time. The browser holds a typed value to
	// them coarsely, so that a field can say it at once - the server decides, with \Nino\Components::validValue()
	const SHARE = /^(\d{1,4})(?:\.(\d{1,2}))?%$/;
	const LENGTH = /^(-?)((?:\d{1,4}(?:\.\d{1,4})?|\.\d{1,4}))(rem|px|em|ch|vw|vh)$/;
	const NUMBER = /^-?(?:\d{1,6}(?:\.\d{1,6})?|\.\d{1,6})$/;
	const TIME = /^((?:\d{1,4}(?:\.\d{1,4})?|\.\d{1,4}))(s|ms)$/;

	// What a press adds or takes: a share five points; a length by its unit - a pixel, a sixteenth of a rem (one pixel at the size of text of a browser), a twentieth
	// of an em; the units that have no word of the sheet - ch, vw, vh - by the half or the quarter of their own size, which is about what a pixel is to the others;
	// a time by a twentieth of a second or fifty milliseconds. A number goes by the step its token says
	const SHARE_STEP = 5;
	const LENGTH_STEPS = { px : 1, rem : 0.0625, em : 0.05, ch : 0.5, vw : 0.25, vh : 0.25 };
	const TIME_STEPS = { s : 0.05, ms : 50 };

	// The kinds that are a length, and the kinds whose value is a word of a list
	const LENGTHS = [ 'space', 'text', 'length' ];
	const WORDS = [ 'choice', 'colour', 'font', 'gradient' ];

	// The unit a number is written in, and by how much a press moves it. The kernel's entry of a number carries neither and the lab may not ask the workbench for a word of a unit, so
	// they come from the range the token has: a number from 0 to 360 is a turn in degrees (a press goes by fifteen; the server takes every whole degree, so valid() stays on the
	// step of the token), a number from 0 to 100 a percentage. The angle, the start and the end of a gradient of the page are the tokens of these ranges
	const UNITS = [ { min : 0, max : 360, unit : '\u00B0', jump : 15 }, { min : 0, max : 100, unit : '%', jump : null } ];

	const unitOf = function( spec ) {

		if( spec.kind !== 'number' )
			return null;

		return UNITS.find( function( entry ) { return Number( spec.min ) === entry.min && Number( spec.max ) === entry.max } ) ?? null;
	};

	// A value as it is written: no more than the places the kernel reads, and no trailing zero
	const written = function( number, places ) {

		const power = Math.pow( 10, places );
		const rounded = Math.round( number * power ) / power;

		return String( rounded === 0 ? 0 : rounded );
	};

	// The places a number has behind the point
	const placesOf = function( number ) {
		return ( String( number ).split('.')[1] ?? '' ).length;
	};

	/**
	 *	A value of a token read as what it is: a share, a length (with its unit, and the sign), a number or a time. Null for a text that is none of them for that kind
	 *
	 *	@param		{Object}		spec				The token as the answer of the list gives it
	 *	@param		{string}		text
	 *
	 *	@return		{Object|null}						{ type, n, unit } - unit '' for a zero with no unit
	 */
	const parse = function( spec, text ) {

		if( typeof text !== 'string' )
			return null;

		if( LENGTHS.indexOf( spec.kind ) !== -1 ) {

			if( text === '0' )
				return { type : 'length', n : 0, unit : '' };

			const share = SHARE.exec( text );

			if( share !== null ) {

				const n = Number( share[1]+ ( share[2] !== undefined ? '.'+ share[2] : '' ) );

				return n >= 1 && n <= 1000 ? { type : 'share', n : n, unit : '%' } : null;
			}

			const length = LENGTH.exec( text );

			return length === null ? null : { type : 'length', n : Number( length[2] ) * ( length[1] === '-' ? -1 : 1 ), unit : length[3], minus : length[1] === '-' };
		}

		if( spec.kind === 'number' )
			return NUMBER.test( text ) === true ? { type : 'number', n : Number( text ), unit : '' } : null;

		if( spec.kind === 'time' ) {

			const time = TIME.exec( text );

			return time === null ? null : { type : 'time', n : Number( time[1] ), unit : time[2] };
		}

		return null;
	};

	// Whether a token takes a share of its default: not where the default is a bare number (a share of 1.5 or of 0 is no length), as the kernel says
	const sharable = function( spec ) {

		const base = String( spec.default ?? '' ).trim();

		return base !== '' && NUMBER.test( base ) === false;
	};

	/**
	 *	The coarse check of a typed value: what the browser can say before the server does. A share from 1% to 1000% where the token takes one; a length of its own with
	 *	a unit - a minus only where the token is signed, and never for zero; a number inside its bounds and on its step; a time; a word of its list
	 *
	 *	@param		{Object}		spec
	 *	@param		{string}		text
	 *
	 *	@return		{boolean}
	 */
	const valid = function( spec, text ) {

		if( WORDS.indexOf( spec.kind ) !== -1 )
			return ( spec.options ?? [] ).some( function( option ) { return option[0] === text } );

		const read = parse( spec, text );

		if( read === null )
			return false;

		if( read.type === 'share' )
			return sharable( spec );

		if( read.type === 'length' )
			return read.minus !== true || ( spec.kind === 'length' && spec.signed === true && read.n !== 0 );

		if( read.type === 'number' ) {

			const min = Number( spec.min ), max = Number( spec.max ), by = Number( spec.step );
			const steps = ( read.n - min ) / by;

			return read.n >= min && read.n <= max && Math.abs( steps - Math.round( steps ) ) < 1e-6;
		}

		return true;
	};

	/**
	 *	What a press starts from where the theme stores no value: the default of the token. A length, a space or a text starts from 100% - the standard, which a press then
	 *	moves relative to itself - except where the standard is zero, which has no share, and a length begins; a number from its default, or from what the page measures
	 *	where the default reads another token, or from its lowest; a time from its default
	 *
	 *	@param		{Object}		spec
	 *	@param		{Object}		[context]		{ measured } - the value of the token on :root, as the frame has it
	 *
	 *	@return		{Object|null}
	 */
	const base = function( spec, context ) {

		const standard = String( spec.default ?? '' ).trim();

		if( LENGTHS.indexOf( spec.kind ) !== -1 ) {

			const zero = standard === '0' ? { type : 'length', n : 0, unit : '' } : parse( spec, standard );

			if( zero !== null && zero.type === 'length' && zero.n === 0 )
				return { type : 'length', n : 0, unit : zero.unit === '' ? 'px' : zero.unit };

			return sharable( spec ) === true ? { type : 'share', n : 100, unit : '%' } : { type : 'length', n : 0, unit : 'px' };
		}

		if( spec.kind === 'number' ) {

			const own = NUMBER.test( standard ) === true ? Number( standard ) : null;
			const measured = context !== undefined && NUMBER.test( String( context.measured ?? '' ).trim() ) === true ? Number( String( context.measured ).trim() ) : null;

			return { type : 'number', n : own ?? measured ?? Number( spec.min ), unit : '' };
		}

		if( spec.kind === 'time' ) {

			const time = parse( spec, standard );

			return time !== null ? time : { type : 'time', n : 0, unit : 's' };
		}

		return null;
	};

	/**
	 *	The value one press away: + is direction 1, - is -1. A typed length stays a length and goes by its unit, a share stays a share, a number goes by its step and stays on
	 *	its grid inside its bounds, a time by its unit. A length does not go below zero unless the token is signed. A field with no value starts from base(). Null where the
	 *	text is no value the kind reads, and for a word of a list, which no press moves
	 *
	 *	@param		{Object}		spec
	 *	@param		{string}		text						The value as the field says it, '' for none
	 *	@param		{number}		direction				1 or -1
	 *	@param		{Object}		[context]
	 *
	 *	@return		{string|null}
	 */
	const step = function( spec, text, direction, context ) {

		const read = text === '' ? base( spec, context ) : parse( spec, text );

		if( read === null )
			return null;

		if( read.type === 'share' )
			return written( Math.min( 1000, Math.max( 1, read.n + direction * SHARE_STEP ) ), 2 )+ '%';

		if( read.type === 'length' ) {

			const unit = read.unit === '' ? 'px' : read.unit;
			let n = Math.round( ( read.n + direction * LENGTH_STEPS[unit] ) * 10000 ) / 10000;

			if( n < 0 && spec.signed !== true )
				n = 0;

			return written( Math.min( 9999.9999, Math.max( -9999.9999, n ) ), 4 )+ unit;
		}

		if( read.type === 'time' ) {

			const n = Math.max( 0, Math.round( ( read.n + direction * TIME_STEPS[read.unit] ) * 10000 ) / 10000 );

			return written( Math.min( 9999.9999, n ), 4 )+ read.unit;
		}

		// A number: its grid is counted from the lowest value, and the highest is the last place of the grid below it
		const min = Number( spec.min ), max = Number( spec.max ), by = unitOf( spec )?.jump ?? Number( spec.step );
		const places = Math.max( placesOf( by ), placesOf( min ) );
		const last = Math.floor( ( max - min ) / by + 1e-6 );
		const place = ( read.n - min ) / by;
		const onGrid = Math.abs( place - Math.round( place ) ) < 1e-6;

		// A value that is on no place of the grid goes to the next place in the direction of the press, a value on a place to the one beside it
		const next = onGrid === true ? Math.round( place ) + direction : ( direction > 0 ? Math.ceil( place ) : Math.floor( place ) );
		const at = Math.min( last, Math.max( 0, next ) );

		return written( min + at * by, places );
	};

	/**
	 *	What the preview measured of a token, as it is shown: a length in pixels with two places at most
	 *
	 *	@param		{string}		computed				A length as getComputedStyle() says it ('36px'), anything else is nothing
	 *
	 *	@return		{string}									'36px', '' where it is no length
	 */
	const pixels = function( computed ) {

		const found = /^(-?\d+(?:\.\d+)?)px$/.exec( String( computed ).trim() );

		return found === null ? '' : written( Number( found[1] ), 2 )+ 'px';
	};

	/**
	 *	Whether the CSS sets a token at the places that use it: the token is a value on :root, and a style or the CSS of the theme can set it at an element of its own. Where every
	 *	element of the component the frame shows has another value than :root has, a value in the draft does nothing there - the measured value does not move with it - and the
	 *	field says so and shows no number
	 *
	 *	@param		{string}		root						The value of the token on :root
	 *	@param		{Array}			elements				The value of the token at each element of the component in the frame
	 *
	 *	@return		{boolean}									False where the frame shows no such element
	 */
	const overridden = function( root, elements ) {

		return root !== '' && elements.length > 0 && elements.every( function( value ) { return value !== root } );
	};

	// --- the tokens -------------------------------------------------------------------------------------------------

	// What the screen holds of the tokens: the groups of the answer (the page first), the values each part has in the draft - the tokens of its part.json, by the
	// key the file names them with -, the rows that are drawn, to repaint where the draft changes under them and to measure where the frame has loaded, and the search and the switch of each group that is drawn
	const T = { groups : [], values : Object.create( null ), working : Object.create( null ), rows : [], filters : Object.create( null ), open : Object.create( null ), lab : null, invalid : Object.create( null ) };

	// The text of a part as the working theme has it, read as a map; one that is no map is no part to write over
	const partOf = function( text ) {

		try {
			const json = JSON.parse( text );

			return json !== null && typeof json === 'object' && Array.isArray( json ) === false ? json : null;
		} catch( e ) {
			return null;
		}
	};

	// The tokens of a part, a copy: what the working theme says of each key
	const tokensOf = function( json ) {

		const tokens = json !== null && typeof json.tokens === 'object' && json.tokens !== null && Array.isArray( json.tokens ) === false ? json.tokens : {};

		return Object.assign( Object.create( null ), tokens );
	};

	// Two maps of tokens say the same
	const sameTokens = function( one, other ) {

		const keys = Object.keys( one ).sort();

		return JSON.stringify( keys ) === JSON.stringify( Object.keys( other ).sort() ) && keys.every( function( key ) { return one[key] === other[key] } );
	};

	// The part.json of a group is one file that two areas write: the tokens are the area Tokens', the looks and the standard of the components the area Looks'. Each draws the
	// file from the part the working theme has - as the screen last read it - with what both areas hold laid over it
	const workingPart = function( group ) {

		const tokens = T.groups.find( function( one ) { return one.group === group } );
		const looks = L.groups.find( function( one ) { return one.group === group } );

		return tokens !== undefined ? { text : tokens.part, contract : tokens.contract } : ( looks !== undefined ? { text : looks.part, contract : looks.contract } : { text : '', contract : P.groups.find( function( one ) { return one.group === group } )?.contract ?? '' } );
	};

	// The text of the part of a group with the tokens and the looks of the draft in it: the part the working theme has, or the part a group begins with - its contract and its tokens
	const draftedPart = function( group ) {

		const working = workingPart( group );
		const json = partOf( working.text ) ?? { contract : working.contract };
		const tokens = T.values[group];

		// Tokens that are all taken away leave no key: the form of a part with none is the form it began with
		if( tokens !== undefined && Object.keys( tokens ).length > 0 )
			json.tokens = Object.assign( {}, tokens );
		else if( tokens !== undefined )
			delete json.tokens;

		layLooks( json, group );

		return JSON.stringify( json, null, '\t' )+ '\n';
	};

	// The draft of one group: its part.json, or nothing where its tokens, its looks and its standard are the working theme's, and the css files of its looks that differ
	const draftPart = function( group ) {

		const tokens = T.values[group] !== undefined && sameTokens( T.values[group], T.working[group] ) === false;

		// A css that is in the draft for a group the working theme has no part of needs the part.json beside it, whatever the tokens and the looks say
		const bare = workingPart( group ).text === '' && S.files['parts/'+ group+ '/part.css'] !== undefined;

		change( 'parts/'+ group+ '/part.json', tokens === true || bare === true || looksSame( group ) === false ? draftedPart( group ) : null );
		draftLookFiles( group );
	};

	const draftGroup = function( group ) {

		const entry = T.groups.find( function( one ) { return one.group === group } );

		draftPart( group );
		badges( group );
		tokenCounts();

		// The empty fields of the styles of the group name what the base style has: they are said at once where it changed
		T.rows.forEach( function( row ) { if( row.owner.look !== null && row.owner.group === group ) row.paint() } );

		return entry;
	};

	/**
	 *	Whose values a field of a token reads and writes: the tokens of a group - the page, or the base style of a component, whose tokens are those of the group's part.json - or the tokens of a style, which are
	 *	the entry of the style in the draft (lookOwner()). A field never writes into the other: it asks its owner for everything it reads and writes
	 *
	 *	@param		{string}		group
	 *	@param		{string}		[component]				The component whose base style it is; none for the page
	 *
	 *	@return		{Object}									{ prefix, group, look, values(), working(), change( key, text|null ), placeholder( spec ), cssSet( spec ) }
	 */
	const baseOwner = function( group, component ) {

		return {
			prefix			: component === undefined ? group : group+ '/'+ component+ '.regular',
			group				: group,
			look				: null,
			values			: function() { return T.values[group] ?? {} },
			working			: function() { return T.working[group] },
			// The tokens of the base style of a component are those of that component: the others of the group are not counted at its fields
			count				: function() {

				const own = component === undefined ? undefined : T.groups.find( function( one ) { return one.group === group } )?.components.find( function( one ) { return one.component === component } );

				return component === undefined ? shownCount( this.values(), group ) : ( own === undefined ? 0 : own.tokens.filter( function( spec ) { return Object.prototype.hasOwnProperty.call( T.values[group] ?? {}, spec.key ) } ).length );
			},
			change			: function( key, text ) {

				if( text === null )
					delete T.values[group][key];
				else
					T.values[group][key] = text;

				draftGroup( group );
			},
			placeholder	: function( spec ) { return placeholderOf( group, spec ) },
			cssSet			: function( spec ) { return setByCss( spec ) },
		};
	};

	// Whether a selector is :root or html: where a token is set for every element
	const rootRule = function( selector ) {
		return [ ':root', 'html' ].indexOf( selector.trim().toLowerCase() ) !== -1;
	};

	// The custom properties a text of CSS declares in a rule whose list of selectors has one the test takes - by default :root or html, alone or in a list of selectors -, comments cut away: for :root and html the
	// same scan as the server's
	const declared = function( css, test = rootRule ) {

		const names = [];
		const open = [];
		let text = '';

		const take = function() {

			const rule = open.length === 0 ? '' : open[open.length - 1];
			const found = /^\s*(--[A-Za-z0-9_-]+)\s*:/.exec( text );

			if( rule === '' || rule[0] === '@' || found === null )
				return;

			if( rule.split( ',' ).some( test ) === true && names.indexOf( found[1] ) === -1 )
				names.push( found[1] );
		};

		String( css ).replace( /\/\*[\s\S]*?\*\//g, '' ).split( '' ).forEach( function( char ) {

			if( char === '{' ) {
				open.push( text.trim() );
				text = '';
			} else if( char === '}' ) {
				take();
				open.pop();
				text = '';
			} else if( char === ';' ) {
				take();
				text = '';
			} else
				text += char;
		} );

		take();

		return names;
	};

	/**
	 *	Whether the CSS of the theme sets a token on :root: the working theme's stylesheets declare it in a rule of :root or html (the list says which), or a stylesheet of the draft does.
	 *	Such a token is set by the CSS of the theme for every element, and a value of the lab does not move what the preview measures. A setting at an element is the frame's to tell
	 *
	 *	@param		{Object}		spec
	 *
	 *	@return		{boolean}
	 */
	const setByCss = function( spec ) {

		if( ( S.data.cssSet ?? [] ).indexOf( spec.token ) !== -1 )
			return true;

		return Object.keys( S.files ).some( function( path ) { return /\.css$/.test( path ) && declared( S.files[path] ).indexOf( spec.token ) !== -1 } );
	};

	// The value of a token on :root in the document of the frame, '' where there is none
	const rootValue = function( doc, spec ) {

		try {
			return doc.defaultView.getComputedStyle( doc.documentElement ).getPropertyValue( spec.token ).trim();
		} catch( e ) {
			return '';
		}
	};

	/**
	 *	What the frame says of a token: its value in pixels where the kind is a length, as the box of the page of the frame works it out - the value as a letter spacing, which
	 *	the browser gives as a length in pixels whatever the calculation is, and at the size of :root, which is where a token is set. The size of the page is the one value that
	 *	is a share and not a length: it is the size of the text of :root itself. Or, where the CSS sets the token at every element of the component the frame shows, that it does
	 *
	 *	@param		{Document}	doc							The document of the frame
	 *	@param		{Object}		spec
	 *	@param		{string}		component				The component the token is of, '' for the page
	 *	@param		{string|null}	look					The style whose editor the token is in: its value is measured at the elements that carry the class of the style (a value the style sets - a share of the base style - is no value of :root).
	 *																			None for the base style and the page: no element that carries the class of a style stands for them, the style of such an element sets its own values
	 *	@param		{string}		[kind]					'look' where the word is a style, 'mod' where it is an addition: the class is <component>--look-<word> or <component>--mod-<word>
	 *
	 *	@return		{Object}									{ text, css } - the measured value, '' for none; css whether the CSS sets it
	 */
	const measureOf = function( doc, spec, component, look = null, kind = 'look' ) {

		try {
			const view = doc.defaultView;
			const root = rootValue( doc, spec );

			if( root === '' )
				return { text : '', css : false };

			// Where is the token used: the elements of its component that carry no style of their own - or, in the editor of a style, those that carry its class -, the body for the page. A colour is set under every
			// ground by design: it is no override
			const styled = new RegExp( '(?:^|\\s)'+ component+ '--look-' );
			const places = component === '' ? [ doc.body ] : Array.prototype.slice.call( doc.querySelectorAll( look === null ? '.'+ component : '.'+ component+ '--'+ kind+ '-'+ look ), 0, 30 ).filter( function( place ) { return look !== null || styled.test( String( place.className ) ) === false } );
			const values = places.filter( function( place ) { return place !== null } ).map( function( place ) { return view.getComputedStyle( place ).getPropertyValue( spec.token ).trim() } );

			// A style sets its own values under its class: what is measured is the value there, and what its CSS sets is said by the scan of that CSS
			if( look !== null && places.length === 0 )
				return { text : '', css : false };

			if( look === null && spec.kind !== 'colour' && overridden( root, values ) === true )
				return { text : '', css : true };

			if( LENGTHS.indexOf( spec.kind ) === -1 )
				return { text : '', css : false };

			if( spec.token === '--page-size' )
				return { text : pixels( view.getComputedStyle( doc.documentElement ).fontSize ), css : false };

			const probe = doc.createElement('div');

			probe.style.position = 'absolute';
			probe.style.visibility = 'hidden';
			probe.style.setProperty( 'letter-spacing', 'var('+ spec.token+ ')' );
			( look === null ? doc.documentElement : places[0] ).appendChild( probe );

			const spacing = view.getComputedStyle( probe ).letterSpacing;

			probe.remove();

			return { text : pixels( spacing ), css : false };
		} catch( e ) {
			return { text : '', css : false };
		}
	};

	// What stands beside a field, from the document of the frame the draft has loaded in: the measured value, or that the CSS sets the token
	const measureRow = function( row, doc ) {

		const measured = row.owner.cssSet( row.spec ) === true ? { text : '', css : true } : ( doc === null ? { text : '', css : false } : measureOf( doc, row.spec, row.component, row.owner.look, row.owner.mod === true ? 'mod' : 'look' ) );

		row.measure.textContent = measured.css === true ? word('token/css') : measured.text;
		row.measure.dataset.state = measured.css === true ? 'css' : '';
		row.measure.title = measured.css === true ? word('token/css/hint') : ( measured.text === '' ? '' : word('token/measured') );
	};

	// What stands beside every field that is drawn
	const measureAll = function( doc ) {
		T.rows.forEach( function( row ) { measureRow( row, doc ) } );
	};

	// The document of the frame, where it has one that can be read
	const frameDocument = function() {

		try {
			const frame = S.view === null ? null : S.view.split.frame;

			return frame === null || frame === undefined || frame.getAttribute('aria-busy') === 'true' || !frame.contentDocument || !frame.contentDocument.body ? null : frame.contentDocument;
		} catch( e ) {
			return null;
		}
	};

	// What a field is blocked by: a typed value that is none the token takes, which the draft does not hold - Save says so in the bar
	const blockNote = function() {

		block( 'tokens', Object.keys( T.invalid ).length === 0 ? '' : word('token/blocked') );
		sync();
	};

	// What the default of a token is made of: a var() with nothing else in it (a custom property that is the value) - or a calc() around such a var() and nothing more, which the groups of
	// the forms write so that a style query can tell their default from a value that is set -, something the browser works out - calc(), clamp(), min(), max(), a var() with a
	// fallback, a list - or a plain value. A calc() with a sum or a factor behind the var() is worked out
	const REFERENCE = /^\s*(?:var\(\s*(--[a-z0-9-]+)\s*\)|calc\(\s*var\(\s*(--[a-z0-9-]+)\s*\)\s*\))\s*$/;
	const SPACE_STEP = /^--page-space-[2-6]$/;
	const CALCULATED = /(?:calc|clamp|min|max|var)\s*\(|,/;

	/**
	 *	How the default of a token is made, by the text the group declares
	 *
	 *	@param		{string}		text
	 *
	 *	@return		{Object}									{ type : 'token', token } for a var() that names a custom property alone, { type : 'calculated' } for what is worked out, { type : 'plain', text } for the rest
	 */
	const defaultOf = function( text ) {

		const value = String( text ?? '' );
		const found = REFERENCE.exec( value );

		if( found !== null )
			return { type : 'token', token : found[1] ?? found[2] };

		return CALCULATED.test( value ) === true ? { type : 'calculated' } : { type : 'plain', text : value };
	};

	// What the empty field of a token says of its default, in words: the name of the token a var() points to - one of the page, where the field is a component's, with "Page:" before it -, one word for
	// what is calculated, the value itself where it is plain. A custom property no token of the list has (the brand's) stays as the group wrote it. What it comes to in pixels stands beside the field
	const placeholderOf = function( group, spec ) {

		const read = defaultOf( spec.default );

		if( read.type === 'calculated' )
			return word('token/default/calculated');

		if( read.type === 'plain' )
			return read.text;

		let named = null;

		T.groups.forEach( function( entry ) {
			entry.components.forEach( function( component ) {
				component.tokens.forEach( function( one ) {
					if( named === null && one.token === read.token )
						named = { group : entry.group, spec : one };
				} );
			} );
		} );

		// Space 2 to 6 of the page are worked out by Nino.css and are no tokens of the list: the words come from the text of the lab, with the number of the step
		if( named === null && SPACE_STEP.test( read.token ) === true )
			named = { group : 'page', spec : { label : word( 'token/default/space', read.token.slice( -1 ) ), key : read.token } };

		if( named === null )
			return spec.default;

		const label = named.spec.label !== '' ? named.spec.label : named.spec.key;

		return named.group === 'page' && group !== 'page' ? word( 'token/default/page', label ) : label;
	};

	/**
	 *	A token drawn as a field: its name, the value, - and + beside it, "Default", and what the preview measures. A field of a word - a choice, a colour, a font - is a list
	 *	to choose from and has no - and +. The value goes into the draft of its group as it is typed or pressed, where it is one the token takes by the coarse check; a typed
	 *	value that is none is said at the field and kept out of the draft, and Save is blocked while one stands
	 *
	 *	@param		{string|Object}	group				A group - the page, or a group whose tokens are the group's - or the owner of the values (baseOwner(), lookOwner())
	 *	@param		{string}		component
	 *	@param		{Object}		spec				The token as the list answers it
	 *
	 *	@return		{Element}
	 */
	const stepper = function( group, component, spec ) {

		const owner = typeof group === 'string' ? baseOwner( group ) : group;
		const id = owner.prefix+ '/'+ spec.key;
		const holder = el( 'div', 'theme-lab-token nino-admin-field' );
		const isWord = WORDS.indexOf( spec.kind ) !== -1;
		const name = function( text ) { return [ 'colour', 'font', 'gradient' ].indexOf( spec.kind ) !== -1 ? word( spec.kind+ '/'+ text ) : text };

		const has = function() { return Object.prototype.hasOwnProperty.call( owner.values(), spec.key ) };

		// The word a list says where nothing is stored: the word of the default - the one a var() of the brand points to -, or none where the list has no such word
		const defaultWord = function() {

			const found = /^var\(--brand-(?:font-)?([a-z-]+)\)$/.exec( spec.default );
			const word_ = found !== null ? found[1] : spec.default;

			return spec.options.some( function( option ) { return option[0] === word_ } ) === true ? word_ : '';
		};

		// What the field says where nothing is stored: for a list, the word the default is - in the editor of a style, none: the style says the base style's word by the empty choice -; for the rest, nothing, and the default as the hint of the empty field
		const shown = function() {

			if( has() === true )
				return owner.values()[spec.key];

			return isWord === true && owner.look === null ? defaultWord() : '';
		};

		// What the empty choice of a style says: the base style's word, or the word of the default
		const groundLabel = function() {

			if( owner.look === null )
				return '';

			const base = T.values[owner.group]?.[spec.key] ?? defaultWord();
			const held = spec.options.find( function( option ) { return option[0] === base } );

			return word( 'token/default/ground', held === undefined ? base : ( spec.kind === 'choice' ? held[1] : name( held[0] ) ) );
		};

		let field;
		let input;

		// The hint a feature gives its token of the page stands behind the (?) at the name of the field, as every help of a field does; a token without one gets nothing
		const help = typeof spec.hint === 'string' && spec.hint !== '' ? spec.hint : undefined;

		if( isWord === true ) {

			const options = spec.options.map( function( option ) { return { value : option[0], label : spec.kind === 'choice' ? option[1] : name( option[0] ) } } );

			// The empty choice of a style says what the base style has: its word, or the word of the default. A style has it always: its value is taken away by it
			if( shown() === '' || owner.look !== null ) {

				options.unshift( { value : '', label : groundLabel() } );
			}

			field = Nino.adminUi.selectField( { key : id, label : spec.label, help : help, options : options, value : shown(), onChange : function( value ) { S.typing = null; setValue( value === '' ? null : value ) } } );
			input = field.querySelector('select');
		} else if( spec.kind === 'number' ) {

			// numberField() writes a unit as the word /_admin/common/unit/<unit> and, where the workbench has none, as that key: the unit is written behind the label here
			const unit = unitOf( spec )?.unit;

			field = Nino.adminUi.numberField( { key : id, label : unit === undefined ? spec.label : spec.label+ ' ('+ unit+ ')', help : help, value : shown(), min : spec.min, max : spec.max, step : spec.step } );
			input = field.querySelector('input');
			// The number field has no option for it
			input.placeholder = owner.placeholder( spec );
		} else {

			field = Nino.adminUi.textField( { key : id, label : spec.label, help : help, value : shown(), placeholder : owner.placeholder( spec ), maxLength : 40 } );
			input = field.querySelector('input');
		}

		const main = el( 'div', 'theme-lab-token-main' );
		const measure = el( 'span', 'theme-lab-measure' );
		const reset = Nino.adminUi.resetButton( Nino.adminUi.format( Nino.adminUi.text('/_admin/common/label/reset-default'), spec.label ), function() { S.typing = null; setValue( null ) }, { focus : input } );

		main.appendChild( field );

		if( isWord === false ) {

			const press = function( direction ) {

				const doc = frameDocument();
				// A press starts from the value the field has - or, for a style, the value it takes over from the base style, so that + is always bigger
				const inherited = owner.look !== null ? T.values[owner.group]?.[spec.key] ?? '' : '';
				const next = step( spec, has() === true ? owner.values()[spec.key] : inherited, direction, { measured : doc === null ? '' : rootValue( doc, spec ) } );

				// A press ends what was typed: the field says the value of the press
				S.typing = null;

				if( next !== null )
					setValue( next );
			};

			// The sign is a character of its own: the table of icons has no minus, and a hyphen is no sign of one
			main.appendChild( Nino.adminUi.button( '\u2212', function() { press( -1 ) }, { small : true, name : word( 'token/less', spec.label ), className : 'theme-lab-step' } ) );
			main.appendChild( Nino.adminUi.button( '+', function() { press( 1 ) }, { small : true, name : word( 'token/more', spec.label ), className : 'theme-lab-step' } ) );
		}

		// The line of the label spans the whole token row, over the field and its - and +: the name at the left, the measured value and the reset button at the right. The name
		// keeps a span of its own that names the field (aria-labelledby), so that the measure and the button are no part of what the field is called; a press on the name
		// goes to the field, as it does in a label
		// With a help the name holds the words and the (?): the words alone name the field and take the press that goes to it (the sentence would be read in the name otherwise, and a press on the (?) would focus the field)
		const nameBox = field.children[0];
		const words = nameBox.querySelector('.nino-admin-field-text') ?? nameBox;
		const nameLine = el( 'span', 'theme-lab-token-name' );

		if( !input.id )
			input.id = 'theme-lab-token-input-'+ T.rows.length;

		words.id = 'theme-lab-token-name-'+ T.rows.length;
		field.removeChild( nameBox );
		nameLine.appendChild( nameBox );
		nameLine.appendChild( measure );
		nameLine.appendChild( reset );
		input.setAttribute( 'aria-labelledby', words.id );
		words.addEventListener( 'click', function() { input.focus() } );
		holder.appendChild( nameLine );

		holder.appendChild( main );

		// The switch of a gradient of the page says that the brand has the last word and, where the brand has turned the gradient off, that it is not shown: the field stays as it is
		// (both sentences stand in one hint, so that the note keeps the distance of the hint and needs no rule of its own)
		const brandNote = el( 'span', '', word('page/gradient/brand-off') );

		if( owner.group === 'page' && spec.feature === undefined && GRADIENT_SWITCH.test( spec.key ) === true ) {

			const brandHint = Nino.adminUi.hint( '' );

			brandHint.appendChild( el( 'span', '', word('page/gradient/hint') ) );
			brandHint.appendChild( dc.createTextNode(' ') );
			brandHint.appendChild( brandNote );
			holder.appendChild( brandHint );
		}

		const clear = function() {

			Nino.adminUi.clearFieldErrors( holder );
			delete T.invalid[id];
			blockNote();
		};

		// Where the value of the field is the one of the draft: the field and the buttons say what the draft says
		const paint = function() {

			if( input.value !== shown() && S.typing !== input )
				input.value = shown();

			// The hint of the empty field of a style names what the base style has at this point
			if( owner.look !== null ) {
				if( isWord === true ) {

					const empty = Array.from( input.querySelectorAll('option') ).find( function( option ) { return option.value === '' } );

					if( empty !== undefined ) {
						empty.textContent = groundLabel();
						empty.label = groundLabel();
					}
				} else
					input.placeholder = owner.placeholder( spec );
			}

			brandNote.hidden = brandOff( spec.key ) === false;
			reset.disabled = has() === false;
			holder.dataset.changed = ( has() === true ? owner.values()[spec.key] : null ) !== ( owner.working()[spec.key] ?? null ) ? 'true' : 'false';
		};

		function setValue( text ) {

			clear();

			owner.change( spec.key, text );
			paint();
		}

		// Whether the field holds what its type takes for no number: the browser says so and gives an empty value for it
		const notNumber = function() {
			return spec.kind === 'number' && input.validity !== undefined && input.validity !== null && input.validity.badInput === true;
		};

		// A typed value: it goes into the draft where the browser can take it for one, an empty field is the default - and a value that is none stays out and is said when the
		// hand leaves the field
		if( isWord === false )
			input.addEventListener( 'input', function() {

				S.typing = input;

				const text = input.value.trim();

				// A number field gives '' for a keystroke that is no number: that is no empty field, and it is no Default
				if( text === '' && notNumber() === false ) {
					setValue( null );
					return;
				}

				if( text !== '' && valid( spec, text ) === true )
					setValue( text );
				else
					T.invalid[id] = true;

				blockNote();
			} );

		// What the hand leaves behind in a field is said at the field: a value no token takes, or a keystroke that is no number - the browser fires no change for that one
		const settle = function() {

			S.typing = null;

			const text = input.value.trim();

			if( ( text !== '' && valid( spec, text ) === false ) || ( text === '' && notNumber() === true ) ) {
				T.invalid[id] = true;
				Nino.adminUi.fieldError( field, input, 'theme-lab-token-error-'+ T.rows.length, word( 'token/invalid', spec.label, word( 'token/expects/'+ expects( spec ) ) ) );
				blockNote();
			} else
				paint();
		};

		if( isWord === false ) {
			input.addEventListener( 'change', settle );
			input.addEventListener( 'blur', function() { if( notNumber() === true ) settle() } );
		}

		const row = { spec : spec, component : component, owner : owner, measure : measure, paint : paint, id : id, holder : holder };

		T.rows.push( row );

		paint();

		// A section that is opened after the frame has loaded measures at once
		measureRow( row, frameDocument() );

		return holder;
	};

	// What a token takes, in the words of the sentence that says a value is wrong
	const expects = function( spec ) {

		if( spec.kind === 'number' )
			return 'number';

		if( spec.kind === 'time' )
			return 'time';

		return spec.signed === true ? 'signed' : 'length';
	};

	// The switch of a gradient of the page - the key gradient-<n> - is the choice of this website, and the label says so; the label of the kernel is not shown
	const GRADIENT_SWITCH = /^gradient-(\d)$/;

	const gradientLabels = function( groups ) {

		groups.forEach( function( entry ) {
			if( entry.group === 'page' )
				entry.components.forEach( function( component ) {
					component.tokens.forEach( function( spec ) {

						const found = spec.kind === 'choice' && spec.feature === undefined ? GRADIENT_SWITCH.exec( spec.key ) : null;

						if( found !== null )
							spec.label = word( 'page/gradient/switch', found[1] );
					} );
				} );
		} );

		return groups;
	};

	// Whether the brand of the project has turned a gradient of the page off: the list of the lab says the values of the project, and gradient-<n>-off is one of the brand
	const brandOff = function( key ) {

		const own = T.lab?.data?.project;

		return own !== null && typeof own === 'object' && Array.isArray( own ) === false && own[key+ '-off'] === 'none';
	};

	/**
	 *	What the tokens of every group are while the screen is drawn: the values of the draft by group, the ones of the working theme, and the hooks that keep them in step with a reset, a
	 *	save and a draft laid over a theme that moved. The area Page calls it first, and the tab Tokens of a component reads the same model
	 *
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const initTokens = function( lab ) {

		T.groups = gradientLabels( lab.data.tokens );
		T.values = Object.create( null );
		T.working = Object.create( null );
		T.rows = [];
		T.invalid = Object.create( null );
		T.filters = Object.create( null );
		T.open = Object.create( null );
		T.lab = lab;

		T.groups.forEach( function( entry ) {

			T.working[entry.group] = tokensOf( partOf( entry.part ) );
			T.values[entry.group] = Object.assign( Object.create( null ), T.working[entry.group] );
		} );

		// The addition that is shown gets its class in the frame before the fields measure what the frame has
		lab.onFrame( markMod );
		lab.onFrame( measureAll );

		// The draft is thrown away: every field says what the working theme says
		lab.onReset( function() {

			S.typing = null;

			T.groups.forEach( function( entry ) {
				T.values[entry.group] = Object.assign( Object.create( null ), T.working[entry.group] );
				badges( entry.group );
			} );

			T.invalid = Object.create( null );
			T.rows.forEach( function( row ) { row.paint() } );
			blockNote();
			tokenCounts();
			tokenFilters();
		} );

		// The draft is laid over a working theme that moved: what the screen changed - the tokens set, the tokens taken away - is laid over the parts as they stand, so that what
		// another hand wrote to them stays, and the files of the draft are made anew from them
		lab.onAdopted( function( groups ) {

			S.typing = null;

			const changes = Object.create( null );

			T.groups.forEach( function( entry ) {

				const was = T.working[entry.group];
				const has = T.values[entry.group];

				changes[entry.group] = {
					set		: Object.keys( has ).filter( function( key ) { return was[key] !== has[key] } ),
					drop	: Object.keys( was ).filter( function( key ) { return Object.prototype.hasOwnProperty.call( has, key ) === false } ),
					values	: Object.assign( {}, has ),
				};
			} );

			T.groups = gradientLabels( groups );

			groups.forEach( function( entry ) {

				const change = changes[entry.group] ?? { set : [], drop : [], values : {} };

				T.working[entry.group] = tokensOf( partOf( entry.part ) );
				T.values[entry.group] = Object.assign( Object.create( null ), T.working[entry.group] );
				change.set.forEach( function( key ) { T.values[entry.group][key] = change.values[key] } );
				change.drop.forEach( function( key ) { delete T.values[entry.group][key] } );
				draftGroup( entry.group );
			} );

			T.rows.forEach( function( row ) { row.paint() } );
			blockNote();
			tokenCounts();
			tokenFilters();
		} );

		// The draft is saved: what is stored is what the screen holds, and the parts are the ones the save answered
		lab.onSaved( function( parts ) {

			S.typing = null;

			T.groups.forEach( function( entry ) {

				if( typeof parts[entry.group] === 'string' )
					entry.part = parts[entry.group];

				T.working[entry.group] = tokensOf( partOf( entry.part ) );
				T.values[entry.group] = Object.assign( Object.create( null ), T.working[entry.group] );
			} );

			T.rows.forEach( function( row ) { row.paint() } );
			tokenCounts();
			tokenFilters();
		} );
	};

	// --- the fields of the tokens: the page and a component ---------------------------------------------------------------

	// The headings of the tokens - of the page and of a component - and what stands under each. A token of the page goes by its key. A token of a component goes by its kind where that is a text (a size of type,
	// a font, a colour) or a time, else by the word of its key (what follows the dot: "radius" of "button.radius"), and a space the word leaves open by its kind: the size of a text is no measure, the height of
	// an image, a space by its kind, is one. What no heading knows is "other", and a heading with no token is left out. The tokens that a feature brings to the page stand under a heading of their own
	// for each feature, behind these (boxesOf()). "page" is the pattern of the keys of the page that stand under a heading its key alone does not name: the four fields of a form, the four tokens of each gradient
	const SECTIONS = [
		{ key : 'size', kinds : [], keys : /^(?:size(?:-[a-z]+)?|height(?:-[a-z]+)?|width|gutter|narrow|wide|toggle|measure)$/, rest : [] },
		{ key : 'space', kinds : [], keys : /^(?:space(?:-[a-z0-9]+)?|gap|pad|scroll-pad)$/, rest : [ 'space' ] },
		{ key : 'text', kinds : [ 'text', 'font', 'colour' ], keys : /^(?:text-\d+|leading|weight(?:-[a-z]+)?|tracking|transform)$/, rest : [] },
		{ key : 'shape', kinds : [ 'time' ], keys : /^(?:radius|line|rule|stroke|motion)$/, page : /^field-(?:radius|line|height|fill)$/, rest : [] },
		{ key : 'gradient', kinds : [], keys : null, page : /^gradient-\d(?:-(?:angle|start|end))?$/, rest : [] },
		{ key : 'other', kinds : [], keys : null, rest : [] },
	];

	// The keys of the tokens the fields show: those of a component, or of every component of the group where none is named (the page). A value the draft holds for another key - a token of a feature that is off -
	// has no field
	const shownKeys = function( group, component ) {

		const entry = T.groups.find( function( one ) { return one.group === group } );

		return entry === undefined ? [] : entry.components.filter( function( one ) { return component === undefined || group === 'page' || one.component === component } ).reduce( function( all, one ) {
			return all.concat( one.tokens.map( function( spec ) { return spec.key } ) );
		}, [] );
	};

	// How many of the values of a map are of the tokens the fields show
	const shownCount = function( values, group, component ) {

		const keys = shownKeys( group, component );

		return Object.keys( values ).filter( function( key ) { return keys.indexOf( key ) !== -1 } ).length;
	};

	// How many tokens of a group the draft has a value for
	const setCount = function( group ) {
		return T.values[group] === undefined ? 0 : Object.keys( T.values[group] ).length;
	};

	// The count on the switch of the fields of an owner (the page, a base style, a style) follows the draft, as it is changed; which fields are shown does not (see tokenFilter())
	const tokenCount = function( stem ) {

		const filter = T.filters[stem];

		if( filter !== undefined )
			filter.chip.textContent = word( 'tokens/only', filter.owner.count() );
	};

	const tokenCounts = function() {
		Object.keys( T.filters ).forEach( function( stem ) { tokenCount( stem ) } );
	};

	/**
	 *	Narrow the fields of a group to what the search finds and, where the switch is on, to the tokens that are set. It is called where the search or the switch changes and after a save or
	 *	a discard - and never from a field: a field that is typed in has a value that is set or not set from one key to the next, and a field that went out of view while the hand is in it would
	 *	take what is typed with it.
	 *
	 *	The headings with no field left go out of view. Where the headings are an accordion, a search - and the switch - opens the headings that have a field left and closes the others; the sections
	 *	the hand had open (T.open, which a press on a head writes) come back when neither narrows, and what the hand opened and closed is not touched by a save or a discard: the sections are set
	 *	only where the headings that are in view are not the ones they were last set for
	 *
	 *	@param		{string}		stem						The stem of the ids of the fields: the owner's prefix
	 *
	 *	@return		{void}
	 */
	const tokenFilter = function( stem ) {

		const filter = T.filters[stem];

		if( filter === undefined )
			return;

		const query = filter.query.trim().toLowerCase();
		let shown = 0;

		filter.entries.forEach( function( entry ) {

			const found = query === '' || entry.spec.label.toLowerCase().indexOf( query ) !== -1 || entry.spec.token.toLowerCase().indexOf( query ) !== -1;
			const set = Object.prototype.hasOwnProperty.call( filter.owner.values(), entry.spec.key );

			entry.holder.hidden = found === false || ( filter.only === true && set === false );
			shown += entry.holder.hidden === true ? 0 : 1;
		} );

		filter.boxes.forEach( function( box ) {

			box.shown = box.entries.some( function( entry ) { return entry.holder.hidden === false } );

			// The heading of a section of an accordion is the element that holds its head's button
			if( filter.accordion === null )
				box.el.hidden = box.shown === false;
			else
				filter.accordion.head( box.section ).parentNode.hidden = box.shown === false;
		} );

		if( filter.accordion !== null ) {

			const hits = filter.boxes.filter( function( box ) { return box.shown } ).map( function( box ) { return box.section } );
			const narrowed = query !== '' || filter.only === true;
			const mark = ( narrowed ? 'hits' : 'open' )+ ':'+ hits.join();

			if( mark !== filter.mark ) {
				filter.mark = mark;
				filter.accordion.set( narrowed ? hits : ( T.open[filter.owner.prefix] ?? [] ).filter( function( key ) { return hits.indexOf( key ) !== -1 } ) );
			}
		}

		filter.none.hidden = shown > 0;
	};

	const tokenFilters = function() {
		Object.keys( T.filters ).forEach( function( stem ) { tokenFilter( stem ) } );
	};

	/**
	 *	The fields of the tokens of an owner: over them the search and the switch "Only set", the line that says nothing fits, and a box for each part of it - the headings of the page, a component - with the fields
	 *	of its tokens. Where there are several boxes they are the sections of an accordion, any number of them open, the first at the start; a single box stands as it is, with its fields and no head
	 *
	 *	@param		{string|Object}	group				A group, or the owner of the values (baseOwner(), lookOwner())
	 *	@param		{Array}			boxes						[ { title, section, badge, component, specs } ] - title the heading of the box, section its mark, badge the sign beside the heading (the feature a box of tokens comes from), component the component its tokens are of, specs the tokens
	 *	@param		{Object}		ids							{ search, only, sections } - the ids of the field of the search, of the switch and of the accordion
	 *
	 *	@return		{Object}									{ bar, none, list }
	 */
	const tokenArea = function( group, boxes, ids ) {

		const owner = typeof group === 'string' ? baseOwner( group ) : group;
		const filter = { owner : owner, query : '', only : false, entries : [], boxes : [], none : null, chip : null, accordion : null, mark : '' };
		const list = el( 'div', 'theme-lab-tokens' );
		const folded = boxes.length > 1;

		boxes.forEach( function( one ) {

			const box = el( 'div', 'theme-lab-component nino-admin-fieldgrid' );
			const entries = [];

			if( one.section !== undefined )
				box.dataset.section = one.section;

			if( one.title !== '' && folded === false )
				box.appendChild( el( 'h5', 'theme-lab-component-title', one.title ) );

			one.specs.forEach( function( spec ) {

				const holder = stepper( owner, one.component, spec );
				const entry = { spec : spec, holder : holder };

				box.appendChild( holder );
				entries.push( entry );
				filter.entries.push( entry );
			} );

			filter.boxes.push( { el : box, section : one.section, title : one.title, badge : one.badge, entries : entries, shown : true } );

			if( folded === false )
				list.appendChild( box );
		} );

		if( folded === true ) {

			// What the hand had open stays over a new drawing of the fields: the first section is open until a press says otherwise
			if( T.open[owner.prefix] === undefined )
				T.open[owner.prefix] = [ filter.boxes[0].section ];

			filter.accordion = Nino.adminUi.accordion( {
				id			: ids.sections,
				level		: 4,
				multiple	: true,
				open		: T.open[owner.prefix],
				sections	: filter.boxes.map( function( box ) { return { key : box.section, label : box.title, badge : box.badge } } ),
				onToggle	: function( open ) { T.open[owner.prefix] = open },
			} );

			// The fields are in the page whether their section is open or not: a section that was never opened has them as well, for the search and for whoever looks for a field by its id
			filter.boxes.forEach( function( box ) { filter.accordion.body( box.section ).appendChild( box.el ) } );
			list.appendChild( filter.accordion.el );
		}

		filter.chip = Nino.adminUi.chip( word( 'tokens/only', owner.count() ), {
			id				: ids.only,
			pressed		: false,
			onToggle	: function( on ) { filter.only = on; tokenFilter( owner.prefix ) },
		} );

		const bar = Nino.adminUi.filterBar( {
			className	: 'theme-lab-tokens-filter',
			search		: { label : word('tokens/search'), placeholder : word('tokens/search'), id : ids.search, onInput : function( value ) { filter.query = value; tokenFilter( owner.prefix ) } },
			items			: [ filter.chip ],
		} );

		filter.none = Nino.adminUi.hint( word('tokens/nomatch') );
		filter.none.hidden = true;
		T.filters[owner.prefix] = filter;

		return { bar : bar.el, none : filter.none, list : list };
	};

	// The heading a token stands under: a token of the page by its key alone (and the pattern of the section for the keys that name it by more); a token of a component by its kind where that is a text or a time, else by the word of its key, else by its kind
	const sectionOf = function( spec ) {

		const dot = spec.key.lastIndexOf('.');
		const name = spec.key.slice( dot + 1 );
		const named = SECTIONS.find( function( one ) { return one.keys !== null && one.keys.test( name ) } );

		if( dot === -1 )
			return SECTIONS.find( function( one ) { return one.page !== undefined && one.page.test( name ) } ) ?? named ?? SECTIONS[SECTIONS.length - 1];

		return SECTIONS.find( function( one ) { return one.kinds.indexOf( spec.kind ) !== -1 } )
			?? named
			?? SECTIONS.find( function( one ) { return one.rest.indexOf( spec.kind ) !== -1 } )
			?? SECTIONS[SECTIONS.length - 1];
	};

	// Tokens by heading, as the boxes of tokenArea() take them: the base style of the page, each style of it and each component have the same fields. The tokens of the kernel stand under the
	// headings of SECTIONS; behind them each feature that brings tokens to the page has one heading, its name, with the sign where the tokens come from, in the order the server lists them
	const boxesOf = function( specs, component ) {

		const boxes = SECTIONS.map( function( section ) {
			return { title : word( 'page/section/'+ section.key ), section : section.key, component : component, specs : specs.filter( function( spec ) { return spec.feature === undefined && sectionOf( spec ) === section } ) };
		} );

		specs.forEach( function( spec ) {

			if( spec.feature === undefined || boxes.some( function( box ) { return box.section === 'feature-'+ spec.feature.key } ) )
				return;

			const name = spec.feature.name !== '' ? spec.feature.name : spec.feature.key;

			boxes.push( { title : name, section : 'feature-'+ spec.feature.key, badge : word( 'page/section/feature', name ), component : component, specs : specs.filter( function( one ) { return one.feature !== undefined && one.feature.key === spec.feature.key } ) } );
		} );

		return boxes.filter( function( box ) { return box.specs.length > 0 } );
	};

	const pageBoxes = function() {

		const group = T.groups.find( function( entry ) { return entry.group === 'page' } );

		return boxesOf( group === undefined ? [] : group.components.reduce( function( all, component ) { return all.concat( component.tokens ) }, [] ), '' );
	};

	/**
	 *	The tokens of the page under their headings, over them the search and the switch "Only set"
	 *
	 *	@param		{Element}		body
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const renderPage = function( body, lab ) {

		const area = tokenArea( 'page', pageBoxes(), { search : 'theme-lab-page-search', only : 'theme-lab-page-only', sections : 'theme-lab-page-sections' } );

		body.appendChild( area.bar );
		body.appendChild( area.none );
		body.appendChild( area.list );
	};

	// --- the looks --------------------------------------------------------------------------------------------------

	// What the screen holds of the looks: the groups of the answer, what the working theme says of each (its own looks with their label and css, its standard looks), what the screen
	// holds of it (the draft), what the pages name (the finder), the mode of the website and the limits the server says, and the looks the preview shows by group and component
	const L = { groups : [], draft : Object.create( null ), working : Object.create( null ), uses : { known : false, looks : {}, bare : {} }, mode : null, limits : { looks : 8, label : 200 }, directions : [], shown : Object.create( null ), mod : null, lab : null };

	// The pattern of a word of a look, as the kernel has it (\Nino\Components::NAME) and its length
	const LOOK_WORD = /^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/;
	const LOOK_LENGTH = 40;
	// How many directions a style of a component has at most, as the kernel has it (\Nino\Components::directionsValid()); the words are the server's (the answer of the list)
	const DIRECTIONS_MOST = 3;

	// A value as text with its keys in order, so that two values compare by what they say
	const stable = function( value ) {

		return JSON.stringify( value ?? null, function( key, held ) {

			return held !== null && typeof held === 'object' && Array.isArray( held ) === false ? Object.keys( held ).sort().reduce( function( made, name ) { made[name] = held[name]; return made }, {} ) : held;
		} );
	};

	// The tokens of a look as a map: the server says none as an empty list
	const lookTokens = function( tokens ) {

		return tokens !== null && typeof tokens === 'object' && Array.isArray( tokens ) === false ? Object.assign( {}, tokens ) : {};
	};

	// What the working theme says of the looks of a group: component => look => { label, ground, directions, tokens, css, source } - directions is the list of words of a look, in the order of the list - component => the word of its standard look,
	// and component => addition => { tokens }: an addition has the tokens of its component and nothing else
	const stateOf = function( entry ) {

		const state = { looks : {}, standard : {}, mods : {} };

		entry.components.forEach( function( component ) {

			if( component.own.length > 0 )
				state.looks[component.component] = {};

			( component.mods ?? [] ).forEach( function( held ) {
				state.mods[component.component] = state.mods[component.component] ?? {};
				state.mods[component.component][held.mod] = { tokens : lookTokens( held.tokens ) };
			} );

			component.own.forEach( function( own ) {
				state.looks[component.component][own.look] = { label : own.label, ground : own.ground, tokens : lookTokens( own.tokens ), css : own.css, source : own.source === true };

				state.looks[component.component][own.look].directions = Array.isArray( own.directions ) === true ? own.directions.slice() : [];

				// Only a style of the page can be hidden
				if( entry.group === 'page' )
					state.looks[component.component][own.look].hidden = own.hidden === true;
			} );

			if( component.standard !== 'regular' )
				state.standard[component.component] = component.standard;
		} );

		return state;
	};

	const copyOf = function( state ) {

		return JSON.parse( JSON.stringify( state ) );
	};

	// The label of a look as a text for a list: a text, or the one of a language the page has
	const textOf = function( label ) {

		if( typeof label === 'string' )
			return label;

		const locales = Array.isArray( L.lab.data.locales ) === true ? L.lab.data.locales : [];
		const found = locales.find( function( locale ) { return label !== null && typeof label === 'object' && typeof label[locale] === 'string' && label[locale] !== '' } );

		return found !== undefined ? label[found] : Object.keys( label ?? {} ).map( function( key ) { return label[key] } ).find( function( text ) { return typeof text === 'string' && text !== '' } ) ?? '';
	};

	// Where the draft has the part.json of a group at the looks and the standard of the screen: the entries that differ from the working theme's, laid over what the file says
	const layLooks = function( json, group ) {

		const draft = L.draft[group];
		const working = L.working[group];

		if( draft === undefined || working === undefined )
			return;

		const looks = typeof json.looks === 'object' && json.looks !== null && Array.isArray( json.looks ) === false ? json.looks : {};

		Object.keys( draft.looks ).forEach( function( component ) {

			Object.keys( draft.looks[component] ).forEach( function( look ) {

				const was = working.looks[component]?.[look];

				if( was !== undefined && stable( was.label ) === stable( draft.looks[component][look].label ) && was.ground === draft.looks[component][look].ground && stable( was.directions ) === stable( draft.looks[component][look].directions ) && stable( was.tokens ) === stable( draft.looks[component][look].tokens ) && was.hidden === draft.looks[component][look].hidden )
					return;

				const held = typeof looks[component] === 'object' && looks[component] !== null ? looks[component] : {};
				const entry = typeof held[look] === 'object' && held[look] !== null ? held[look] : {};

				entry.label = draft.looks[component][look].label;

				// A look with no ground says none by leaving the key out
				if( draft.looks[component][look].ground !== '' )
					entry.ground = draft.looks[component][look].ground;
				else
					delete entry.ground;

				// The directions of a look are the draft's, in the order of the list: a look with none says none by leaving the key out
				if( ( draft.looks[component][look].directions ?? [] ).length > 0 )
					entry.directions = draft.looks[component][look].directions.slice();
				else
					delete entry.directions;

				// The tokens of a look are the draft's: a look with none says none by leaving the key out
				if( Object.keys( draft.looks[component][look].tokens ?? {} ).length > 0 )
					entry.tokens = Object.assign( {}, draft.looks[component][look].tokens );
				else
					delete entry.tokens;

				// A style of the page that is hidden says so; one that is not has no key
				if( draft.looks[component][look].hidden === true )
					entry.hidden = true;
				else
					delete entry.hidden;

				held[look] = entry;
				looks[component] = held;
			} );
		} );

		if( Object.keys( looks ).length > 0 )
			json.looks = looks;
		else
			delete json.looks;

		if( stable( draft.standard ) !== stable( working.standard ) ) {

			if( Object.keys( draft.standard ).length > 0 )
				json.standard = Object.assign( {}, draft.standard );
			else
				delete json.standard;
		}

		// The additions are the draft's: one that is gone from it is gone from the file, and one that has no value is not in the file - the kernel refuses an addition that sets nothing, so Save waits for it (modsBlocked())
		const mods = {};

		Object.keys( draft.mods ).forEach( function( component ) {
			Object.keys( draft.mods[component] ).forEach( function( mod ) {

				if( Object.keys( draft.mods[component][mod].tokens ).length === 0 )
					return;

				mods[component] = mods[component] ?? {};
				mods[component][mod] = { tokens : Object.assign( {}, draft.mods[component][mod].tokens ) };
			} );
		} );

		if( Object.keys( mods ).length > 0 )
			json.mods = mods;
		else
			delete json.mods;
	};

	// Whether the looks and the standard of a group are the working theme's: the labels, the grounds, the tokens and the words, which the part.json holds - the css is a file of its own
	const looksSame = function( group ) {

		const draft = L.draft[group];
		const working = L.working[group];

		if( draft === undefined || working === undefined )
			return true;

		const plain = function( state ) {

			const made = {};

			Object.keys( state.looks ).forEach( function( component ) {
				made[component] = {};
				Object.keys( state.looks[component] ).forEach( function( look ) { made[component][look] = [ state.looks[component][look].label, state.looks[component][look].ground, state.looks[component][look].directions ?? [], state.looks[component][look].tokens, state.looks[component][look].hidden === true ] } );
			} );

			return { looks : made, standard : state.standard, mods : state.mods };
		};

		return stable( plain( draft ) ) === stable( plain( working ) );
	};

	/**
	 *	The groups of the looks as the screen holds them. The page is a group like the others - one component, page, whose styles are the part.json of the page and the css files of its styles - and
	 *	has its entry where the answer gives none; it is named in the words of the lab, as are its grounds, which the kernel names by their words
	 *
	 *	@param		{Array}		list						The looks of an answer
	 *
	 *	@return		{Array}
	 */
	const looksModel = function( list ) {

		const groups = Array.isArray( list ) === true ? list : [];
		const page = groups.find( function( one ) { return one.group === 'page' } ) ?? { group : 'page', label : '', contract : '', part : '', components : [ { component : 'page', label : '', standard : 'regular', mods : [], axes : [], grounds : [], schema : [], own : [] } ] };

		page.components.forEach( function( component ) {

			component.label = word('components/page');
			component.grounds.forEach( function( ground ) { ground.label = word( 'page/ground/'+ ground.word ) } );
		} );

		return groups.indexOf( page ) === -1 ? groups.concat( [ page ] ) : groups;
	};

	// The css files of the looks of a group: one that says something other than the working theme's is in the draft, one that is back is not
	const draftLookFiles = function( group ) {

		const draft = L.draft[group];
		const working = L.working[group];

		if( draft === undefined || working === undefined )
			return;

		Object.keys( draft.looks ).forEach( function( component ) {

			Object.keys( draft.looks[component] ).forEach( function( look ) {

				const path = 'parts/'+ group+ '/looks/'+ component+ '.'+ look+ '.css';
				const css = draft.looks[component][look].css;

				change( path, css === ( working.looks[component]?.[look]?.css ?? '' ) ? null : css );
			} );
		} );
	};

	// The draft of a group went into the files; its tabs follow
	const lookDrafted = function( group ) {

		draftPart( group );
		badges( group );
		drawLooks( group );
	};

	// The component of a group by its word, as the looks of the answer have it
	const componentOf = function( group, component ) {

		const entry = L.groups.find( function( one ) { return one.group === group } );

		return entry === undefined ? undefined : entry.components.find( function( one ) { return one.component === component } );
	};

	// The name a style of the schema is given where the theme has no entry for it: the label of the schema, else its word
	const builtinLabel = function( group, component, look ) {

		const built = componentOf( group, component )?.schema.find( function( one ) { return one.look === look } );

		return built === undefined ? undefined : ( built.label !== '' ? built.label : look );
	};

	// What a style is called in the head of its editor: the base style by its name, any other by its label - the draft's, else the schema's - and by its word where it has none
	const lookName = function( group, component, look ) {

		if( look === 'regular' )
			return word('looks/base');

		if( isMod( group, component, look ) === true )
			return modText( look );

		const held = L.draft[group]?.looks[component]?.[look];
		const said = held !== undefined ? textOf( held.label ) : '';

		return said !== '' ? said : ( builtinLabel( group, component, look ) ?? look );
	};

	/**
	 *	The entry a style has in the draft. A style of the schema the theme has no entry for gets one where the hand writes something into it (create): it is the entry of a style that colours the built-in one - its
	 *	label the name the schema gives the style, no ground, no tokens, no css. The base style has no entry: its tokens and its css are the group's
	 *
	 *	@param		{string}		group
	 *	@param		{string}		component
	 *	@param		{string}		look
	 *	@param		{boolean}		create
	 *
	 *	@return		{Object|null}
	 */
	const lookEntry = function( group, component, look, create ) {

		const state = L.draft[group];
		const held = state?.looks[component]?.[look];

		if( held !== undefined )
			return held;

		const label = create === true && state !== undefined ? builtinLabel( group, component, look ) : undefined;

		if( label === undefined )
			return null;

		state.looks[component] = state.looks[component] ?? {};
		state.looks[component][look] = { label : label, ground : '', directions : [], tokens : {}, css : '', source : false };

		return state.looks[component][look];
	};

	// A new entry of a style: the style of the page says whether it is hidden
	const blankLook = function( group, label, source = undefined ) {

		const entry = source === undefined
			? { label : label, ground : '', directions : [], tokens : {}, css : '', source : false }
			: { label : label, ground : source.ground, directions : ( source.directions ?? [] ).slice(), tokens : copyOf( source.tokens ), css : source.css, source : false };

		// A style of the page can be hidden: a copy is not
		if( group === 'page' )
			entry.hidden = false;

		return entry;
	};

	// A style of the schema whose entry says nothing the schema does not say, and that the working theme has no entry of, is no entry: it goes from the draft, so that writing and taking back leaves no trace. True where it went
	const lookTidy = function( group, component, look ) {

		const state = L.draft[group];
		const held = state.looks[component]?.[look];
		const label = builtinLabel( group, component, look );

		if( held === undefined || label === undefined || L.working[group].looks[component]?.[look] !== undefined )
			return false;

		if( Object.keys( held.tokens ).length > 0 || held.css !== '' || held.ground !== '' || ( held.directions ?? [] ).length > 0 || stable( held.label ) !== stable( label ) )
			return false;

		delete state.looks[component][look];

		if( Object.keys( state.looks[component] ).length === 0 )
			delete state.looks[component];

		return true;
	};

	// What a style has in the draft changed - by a field of its tokens, of its css or of its details: the part.json and the css file follow, and so do what the lists and the tabs count and what the editor says of the entry
	const lookChanged = function( group, component, look ) {

		draftPart( group );

		if( lookTidy( group, component, look ) === true )
			draftPart( group );

		badges( group );
		tokenCounts();
		saidEntry( group, component, look );
		retitle();
	};

	// The head of the editor that is open names the style by its label: it follows the label where that is typed, given up or laid over another theme
	const retitle = function() {

		const title = S.view?.context?.querySelector( '.nino-admin-contextbar-title' );

		if( title === null || title === undefined || CO.edit === null )
			return;

		const group = CO.edit.group ?? CO.group;
		const component = componentOf( group, CO.edit.component );
		const said = ( component === undefined || component.label === '' ? CO.edit.component : component.label )+ ' \u00b7 '+ lookName( group, CO.edit.component, CO.edit.look );

		title.textContent = said;
		title.title = said;
	};

	// The tokens of a style: the entry of the style in the draft. A field of it reads and writes the entry's tokens and nothing of the base style's
	const lookOwner = function( group, component, look ) {

		const test = function( selector ) { return new RegExp( '\\.'+ component+ '--look-'+ look+ '(?![A-Za-z0-9_-])' ).test( selector ) };

		return {
			prefix			: group+ '/'+ component+ '.'+ look,
			group				: group,
			look				: look,
			values			: function() { return lookEntry( group, component, look, false )?.tokens ?? {} },
			working			: function() { return L.working[group]?.looks[component]?.[look]?.tokens ?? {} },
			count				: function() { return group === 'page' ? shownCount( this.values(), group ) : Object.keys( this.values() ).length },
			change			: function( key, text ) {

				const entry = lookEntry( group, component, look, text !== null );

				if( entry === null )
					return;

				if( text === null )
					delete entry.tokens[key];
				else
					entry.tokens[key] = text;

				lookChanged( group, component, look );
			},
			// The empty field names the value of the base style: what it says where it holds one, else what its empty field says
			placeholder	: function( spec ) {

				const base = T.values[group];

				return word( 'token/default/ground', base !== undefined && Object.prototype.hasOwnProperty.call( base, spec.key ) === true ? base[spec.key] : placeholderOf( group, spec ) );
			},
			// What the css of the style sets under its class is set by the style for the elements that carry it: a value of the field does not move what the preview measures there
			cssSet			: function( spec ) { return declared( lookEntry( group, component, look, false )?.css ?? '', test ).indexOf( spec.token ) !== -1 },
		};
	};

	// The addition a component has in the draft: { tokens }, or none
	const modAt = function( group, component, mod ) {
		return L.draft[group]?.mods[component]?.[mod];
	};

	// Whether a word is an addition of the component in the draft: a word is a look or an addition of a component and never both, so the address, the editor and the preview tell them by the word alone. The page has none
	const isMod = function( group, component, mod ) {
		return group !== 'page' && modAt( group, component, mod ) !== undefined;
	};

	// The name of an addition: the word the lab gives the word of the kernel
	const modText = function( mod ) {
		return word( 'mod-word/'+ mod );
	};

	// The tokens of an addition: the entry of the addition in the draft - the same fields as a style's, over the tokens of the entry alone. A field of it reads and writes the entry's tokens and nothing of the base style's
	const modOwner = function( group, component, mod ) {

		return {
			prefix			: group+ '/'+ component+ '.mod.'+ mod,
			group				: group,
			look				: mod,
			mod					: true,
			values			: function() { return modAt( group, component, mod )?.tokens ?? {} },
			working			: function() { return L.working[group]?.mods[component]?.[mod]?.tokens ?? {} },
			count				: function() { return Object.keys( this.values() ).length },
			change			: function( key, text ) {

				const entry = modAt( group, component, mod );

				if( entry === undefined )
					return;

				if( text === null )
					delete entry.tokens[key];
				else
					entry.tokens[key] = text;

				modChanged( group );
			},
			// The empty field names the value of the component: what its base style says where it holds one, else what its empty field says
			placeholder	: function( spec ) {

				const base = T.values[group];

				return word( 'token/default/ground', base !== undefined && Object.prototype.hasOwnProperty.call( base, spec.key ) === true ? base[spec.key] : placeholderOf( group, spec ) );
			},
			// An addition has no css: what the css of the theme sets is the preview's to tell, at the elements that carry the class
			cssSet			: function() { return false },
		};
	};

	// What an addition has in the draft changed - a value set or taken away: the part.json follows, and so do what the tabs count and what Save waits for
	const modChanged = function( group ) {

		draftPart( group );
		badges( group );
		tokenCounts();
		modsBlocked();
	};

	// An addition with no value is not in the file - the kernel refuses one that sets nothing - and Save says so while one is in the draft
	const modsBlocked = function() {

		let bare = '';

		L.groups.forEach( function( entry ) {

			const mods = L.draft[entry.group]?.mods ?? {};

			Object.keys( mods ).forEach( function( component ) {
				Object.keys( mods[component] ).forEach( function( mod ) {

					if( bare === '' && Object.keys( mods[component][mod].tokens ).length === 0 )
						bare = modText( mod );
				} );
			} );
		} );

		block( 'mods', bare === '' ? '' : word( 'mods/blocked', bare ) );
		sync();
	};

	// The editor of an addition says how many elements of the frame carry it: the preview shows it there, and a demo that has no element of the component has nothing to show
	const saidPlaces = function() {

		const editor = openEditor();

		if( editor === null || editor.preview === undefined || editor.preview === null )
			return;

		editor.preview.textContent = L.mod === null ? '' : ( L.mod.places === 0 ? word('mods/preview/none') : many( 'mods/preview', L.mod.places ) );
	};

	// The class the kernel writes for an addition - <component>--mod-<word> - is put at every element of the component in the frame: the demo of a group calls no addition, and the rule of the
	// addition (the bundle of the draft has it, as the part.json of the draft has the addition) sets its values at the elements that carry the class. The frame is drawn anew with every change of the
	// draft, so this runs with every load of it, and before the fields measure
	const markMod = function( doc ) {

		if( L.mod === null || doc === null || doc === undefined )
			return;

		try {
			const places = Array.prototype.slice.call( doc.querySelectorAll( '.'+ L.mod.component ) );

			places.forEach( function( place ) { place.classList.add( L.mod.component+ '--mod-'+ L.mod.mod ) } );
			L.mod.places = places.length;
		} catch( e ) {
			L.mod.places = 0;
		}

		saidPlaces();
	};

	// The editor of an addition is open: the frame shows it where it is loaded, and each load of it does
	const showMod = function( group, component, mod ) {

		hideMod();
		L.mod = { group : group, component : component, mod : mod, places : 0 };
		markMod( frameDocument() );
		T.rows.forEach( function( row ) { if( row.owner.mod === true ) measureRow( row, frameDocument() ) } );
	};

	// The editor of an addition is left: the class is taken from the frame, which is not drawn anew for it
	const hideMod = function() {

		if( L.mod === null )
			return;

		const doc = frameDocument();

		try {
			if( doc !== null )
				Array.prototype.slice.call( doc.querySelectorAll( '.'+ L.mod.component+ '--mod-'+ L.mod.mod ) ).forEach( function( place ) { place.classList.remove( L.mod.component+ '--mod-'+ L.mod.mod ) } );
		} catch( e ) {
			// A frame that cannot be read has nothing to take it from
		}

		L.mod = null;
	};

	// The preview is asked for the draft once more: what it shows of the looks has changed
	const reshow = function() {

		if( S.view !== null )
			S.loop.schedule();
	};

	/**
	 *	The preview shows a component in one of its looks - or, with an empty word, in the standard look - and no other component of the group in anything but its own standard look: the editor that is open is
	 *	the one style the preview shows. The look is not made the standard look and nothing is saved: it is written into the files of the request of the preview alone (previewFiles())
	 *
	 *	@param		{string}		group
	 *	@param		{string}		component
	 *	@param		{string}		look						The word of the look, '' to show none
	 *
	 *	@return		{void}
	 */
	const showLook = function( group, component, look ) {

		L.shown[group] = look === '' ? {} : { [component] : look };

		reshow();
	};

	// The looks of a group are not shown any more: the component was left
	const hideLooks = function( group ) {

		if( L.mod !== null && L.mod.group === group )
			hideMod();

		if( L.shown[group] === undefined || Object.keys( L.shown[group] ).length === 0 )
			return;

		L.shown[group] = {};
		reshow();
	};

	// A look that is shown has to be there: one of the schema, the built-in one, or one the draft has. One that went - a draft that was thrown away, a look that was taken away - is not shown any more
	const pruneLooks = function() {

		let gone = false;

		Object.keys( L.shown ).forEach( function( group ) {

			const entry = L.groups.find( function( one ) { return one.group === group } );

			Object.keys( L.shown[group] ).forEach( function( component ) {

				const look = L.shown[group][component];
				const held = entry !== undefined && entry.components.some( function( one ) { return one.component === component } ) && ( look === 'regular' || entry.components.find( function( one ) { return one.component === component } ).schema.some( function( one ) { return one.look === look } ) || L.draft[group]?.looks[component]?.[look] !== undefined );

				if( held === false ) {
					delete L.shown[group][component];
					gone = true;
				}
			} );
		} );

		if( gone === true )
			reshow();
	};

	/**
	 *	The files of the request of the preview: the draft, and for each group that has the preview show a look the part.json of the draft with that look as the standard look of its component - the part the
	 *	draft makes (draftedPart()) and not the one that is stored. The files of the screen (S.files) stay as they are: the look is a way of looking, no change of the theme
	 *
	 *	@return		{Object}
	 */
	const previewFiles = function() {

		const files = Object.assign( Object.create( null ), S.files );

		Object.keys( L.shown ).forEach( function( group ) {

			const shown = L.shown[group];

			if( Object.keys( shown ).length === 0 )
				return;

			const json = partOf( draftedPart( group ) );

			if( json === null )
				return;

			const standard = typeof json.standard === 'object' && json.standard !== null && Array.isArray( json.standard ) === false ? json.standard : {};
			let changed = false;

			Object.keys( shown ).forEach( function( component ) {

				// The built-in look is the standard look where the part names none
				if( shown[component] === 'regular' && standard[component] !== undefined ) {
					delete standard[component];
					changed = true;
				} else if( shown[component] !== 'regular' && standard[component] !== shown[component] ) {
					standard[component] = shown[component];
					changed = true;
				}
			} );

			// A part that has the shown look as its standard look already is sent as the draft has it, or not at all
			if( changed === false )
				return;

			if( Object.keys( standard ).length > 0 )
				json.standard = standard;
			else
				delete json.standard;

			files['parts/'+ group+ '/part.json'] = JSON.stringify( json, null, '\t' )+ '\n';
		} );

		return files;
	};

	// What the pages name of a look: the names of the templates, as a sentence
	const namesOf = function( entry ) {

		return entry.templates.join(', ')+ ( entry.more > 0 ? word( 'looks/more', entry.more ) : '' );
	};

	// How many places name a look, as the finder counts them: the templates in the working state and in the last state of the builder
	const namedBy = function( entry ) {

		return entry.pages + entry.frames + entry.last + ( entry.other ?? 0 );
	};

	// A look and what is said of it at the head of its row
	const lookRow = function( word_, text, extra ) {

		const row = el( 'li', 'theme-lab-look' );
		const name = el( 'span', 'theme-lab-look-word' );

		name.appendChild( el( 'code', '', word_ ) );
		row.appendChild( name );

		// A space between the parts: the layout spaces them by gaps, and a text that is read or copied has them run into each other
		if( text !== '' ) {
			row.appendChild( dc.createTextNode(' ') );
			row.appendChild( el( 'span', 'theme-lab-look-label', text ) );
		}

		if( extra !== '' ) {
			row.appendChild( dc.createTextNode(' ') );
			row.appendChild( el( 'span', 'theme-lab-look-note', extra ) );
		}

		return row;
	};

	// The looks the templates name that neither the component nor the theme has: such a call is drawn in the standard look as well
	const missingOf = function( component ) {

		if( L.uses.known !== true )
			return [];

		const held = component.schema.map( function( one ) { return one.look } ).concat( component.own.map( function( one ) { return one.look } ), [ 'regular' ] );
		const named = L.uses.looks[component.component] ?? {};

		return Object.keys( named ).filter( function( look ) { return held.indexOf( look ) === -1 && namedBy( named[look] ) > 0 } ).sort().map( function( look ) { return { look : look, entry : named[look] } } );
	};

	// How the places a standard look reaches are said: the calls that name no look, in the pages and the heads and foots that are known, and the templates that name a look that is none
	const hitsOf = function( component ) {

		// The page: what is said of it is the templates that name a style the theme does not have - no call of a page is "bare" in the finder, a page that names none draws the standard style
		if( component.component === 'page' ) {

			const lacking = L.uses.known !== true ? 0 : missingOf( component ).reduce( function( count, one ) { return count + namedBy( one.entry ) }, 0 );

			return L.uses.known !== true ? word('page/hits/unknown') : ( lacking === 0 ? '' : many( 'page/hits/missing', lacking ) );
		}

		if( L.uses.known !== true )
			return word('looks/hits/unknown');

		const bare = L.uses.bare[component.component] ?? { calls : 0, pages : 0, frames : 0 };
		const lacking = missingOf( component ).reduce( function( count, one ) { return count + namedBy( one.entry ) }, 0 );

		if( bare.calls === 0 && lacking === 0 )
			return word('looks/hits/none');

		return ( bare.calls === 0 ? '' : word( 'looks/hits', many( 'looks/calls', bare.calls ), many( 'looks/places', bare.pages + bare.frames + ( bare.other ?? 0 ) ) ) )
			+ ( bare.calls === 0 || lacking === 0 ? '' : ' ' )
			+ ( lacking === 0 ? '' : many( 'looks/hits/missing', lacking ) );
	};

	// A look becomes the standard look of its component, the built-in look none: the standard is the draft's and goes into the part.json with it
	const setStandard = function( group, component, look ) {

		const state = L.draft[group];

		if( look === 'regular' )
			delete state.standard[component.component];
		else
			state.standard[component.component] = look;

		lookDrafted( group );
	};

	// The css of a look copied under another word: the class of the look is the component's with the word, so --look-<word> becomes the new word - not inside a longer word, as the look pool writes it.
	// Both words match LOOK_WORD, which holds no character a pattern reads as one of its own
	const reword = function( css, from, to ) {
		return css.replace( new RegExp( '--look-'+ from+ '(?![a-z0-9-])', 'g' ), '--look-'+ to );
	};

	// The word a copy of a look is offered under: the word with the first number after it that no look of the component has - none where the word would be too long
	const copyWord = function( group, component, look ) {

		const held = L.draft[group].looks[component.component] ?? {};

		for( let number = 2; number < 100; number++ ) {

			const word_ = look+ '-'+ number;

			if( word_.length > LOOK_LENGTH )
				return '';

			if( held[word_] === undefined && component.schema.some( function( one ) { return one.look === word_ } ) === false )
				return word_;
		}

		return '';
	};

	// The fields of the dialog that adds a look: the word, the label in each language, and where the component has a look of the theme to copy, what it starts from. start is { word, label, from }: what the fields hold to begin with
	const lookFields = function( group, component, start ) {

		const locales = Array.isArray( L.lab.data.locales ) === true && L.lab.data.locales.length > 0 ? L.lab.data.locales.map( String ) : [ '' ];
		const labelled = rowsOf( start.label, locales );
		const fields = [];

		fields.push( {
			key				: 'look',
			type			: 'text',
			label			: word('looks/word'),
			help			: word( group === 'page' ? 'page/word/help' : 'looks/word/help' ),
			required	: true,
			maxLength	: LOOK_LENGTH,
			placeholder	: 'band',
			value			: start.word,
			validate	: function( value ) {

				const typed = value.trim();

				if( typed === 'regular' )
					return word('looks/error/regular');

				if( LOOK_WORD.test( typed ) === false || typed.length > LOOK_LENGTH )
					return word( 'looks/error/word', LOOK_LENGTH );

				if( ( L.draft[group].looks[component.component] ?? {} )[typed] !== undefined )
					return group === 'page' ? word( 'page/error/exists', typed ) : word( 'looks/error/exists', typed );

				// A word is a look or an addition of a component, never both: the kernel refuses the part
				if( modAt( group, component.component, typed ) !== undefined )
					return word( 'looks/error/mod', typed );

				return '';
			},
		} );

		fields.push( {
			key				: 'label',
			type			: 'locales',
			label			: word('looks/label'),
			help			: word( 'looks/label/help', L.limits.label ),
			required	: true,
			locales		: locales,
			values		: labelled.rows,
			maxLength	: L.limits.label,
			validate	: function( value ) {

				const tooLong = Object.keys( value ).some( function( locale ) { return bytesOf( String( value[locale] ) ) > L.limits.label } );

				return tooLong === true ? word( 'looks/error/label', L.limits.label ) : '';
			},
		} );

		const held = L.draft[group].looks[component.component] ?? {};
		const copies = Object.keys( held );

		// A look of the theme is what a copy is made of: the built-in looks have no entry of the theme's to copy
		if( copies.length > 0 )
			fields.push( {
				key				: 'from',
				type			: 'select',
				label			: word('looks/from'),
				help			: word('looks/from/help'),
				options		: [ { value : '', label : word('looks/from/empty') } ].concat( copies.map( function( one ) { return { value : one, label : word( 'looks/from/copy', textOf( held[one].label ), one ) } } ) ),
				value			: start.from,
			} );

		return { fields : fields, locales : locales, labelled : labelled };
	};

	// What is said where the limit of the styles is reached: a component of a group, or the page
	const limitText = function( group ) {
		return word( group === 'page' ? 'page/limit' : 'looks/limit', L.limits.looks );
	};

	// The sentence that says a word is one of the schema's: a look with it colours the built-in look
	const schemaNote = function( component, typed ) {
		return component.schema.some( function( one ) { return one.look === typed } ) ? word( 'looks/colours', typed ) : '';
	};

	/**
	 *	The dialog that adds a look to a component: a word, a label in each language, empty or as a copy of a look of the theme. The look goes into the draft - a copy with the tokens, the ground and the css of
	 *	the look it copies, the css with its class under the new word, and no source, the look is the theme's own - and its editor opens once the dialog is gone
	 *
	 *	@param		{string}		group
	 *	@param		{Object}		component					The component of the model
	 *	@param		{Object}		start							{ word, label, from } - what the fields hold to begin with; the label is a text or a map of the languages, from the word of the look to copy or ''
	 *	@param		{Element}		[opener]					The button that was pressed
	 *
	 *	@return		{void}
	 */
	// The kernel holds a part to MAX_LOOKS looks of a component; the screen says it before the save does, and the kernel stays the one that decides
	const atLimit = function( group, component ) {

		return Object.keys( L.draft[group].looks[component.component] ?? {} ).length >= L.limits.looks;
	};

	const addDialog = function( group, component, start, opener ) {

		// Every way in - the button, a missing look made, a copy - ends here: a look over the limit would be refused at the save, and the draft could only be given up
		if( atLimit( group, component ) === true ) {
			Nino.adminUi.say( limitText( group ), { kind : 'info' } );
			return;
		}

		const made = lookFields( group, component, { word : start.word ?? '', label : start.label ?? '', from : start.from ?? '' } );
		let added = null;

		Nino.adminUi.formDialog( {
			title		: word( 'looks/create/title', component.label !== '' ? component.label : component.component ),
			message	: group === 'page' ? word('page/create/message') : word( 'looks/create/message', component.component ),
			submit	: word('looks/create/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			size		: 'wide',
			fields	: made.fields,
			opener	: opener,
			onSubmit	: function( values, ctl ) {

				const typed = values.look.trim();
				const state = L.draft[group];
				const from = values.from ?? '';
				const source = from === '' ? undefined : state.looks[component.component]?.[from];
				const label = storedOf( { rows : values.label, extra : made.labelled.extra }, made.locales );

				state.looks[component.component] = state.looks[component.component] ?? {};
				state.looks[component.component][typed] = source === undefined
					? blankLook( group, label )
					: Object.assign( blankLook( group, label, source ), { css : reword( source.css, from, typed ) } );
				added = typed;
				ctl.close();
				lookDrafted( group );

				const said = schemaNote( component, typed );

				if( said !== '' )
					Nino.adminUi.say( said, { kind : 'info' } );
			},
			onClose	: function() {

				if( added !== null )
					editLook( group, component, added );
			},
		} );
	};

	// The answer of a request of this area that has the looks of the working theme in it: the screen takes them
	const lookAnswer = function( answer ) {

		if( Array.isArray( answer.looks ) === true ) {
			L.groups = looksModel( answer.looks );
			L.groups.forEach( function( entry ) {
				L.working[entry.group] = stateOf( entry );
				L.draft[entry.group] = copyOf( L.working[entry.group] );
			} );
		}

		if( answer.uses !== undefined && answer.uses !== null )
			L.uses = answer.uses;

		if( answer.mode !== undefined )
			L.mode = answer.mode;

		pruneLooks();

		L.groups.forEach( function( entry ) {
			badges( entry.group );
			drawLooks( entry.group );
		} );

		checkEdit();
	};

	// The question before a look is taken away: one that no page names is soft and asked as a removal is; one that is named - or that nobody could be asked about - is hard, with the pages
	// named, the state saved first and the maintenance tick of the panel Theme. The entry of a built-in look is taken away the same way and is a reset: the pages go on showing the look of the
	// schema, so the question and the answer say that and not the standard look
	const removeLook = function( group, component, look, reset ) {

		const kind = reset === true ? 'reset' : 'remove';

		if( isDirty() === true ) {
			Nino.adminUi.say( word( 'looks/'+ kind+ '/wait' ), { kind : 'info' } );
			return;
		}

		const name = group === 'page' ? look : component.component+ '.'+ look;
		const used = L.uses.known === true ? ( L.uses.looks[component.component]?.[look] ?? { pages : 0, frames : 0, last : 0, calls : 0, templates : [], more : 0 } ) : null;
		const hardTools = typeof Nino.admin.theme === 'object' && Nino.admin.theme !== null && typeof Nino.admin.theme.hard === 'object' ? Nino.admin.theme.hard : null;

		// The look the component is drawn in where a call names none: taking it away - unless its word is also a look of the schema, which stays - changes what those calls draw
		// (a reset takes the adjustment of a built-in look, whose word is a look of the schema: the calls that draw it as the standard look lose the adjustment as well)
		const standard = ( L.working[group].standard[component.component] ?? 'regular' ) === look && ( reset === true || component.schema.some( function( one ) { return one.look === look } ) === false );

		// The templates that draw it as the standard look: a removal that changes what they draw is hard, as one that a template names is
		const bareOf = L.uses.known === true ? ( L.uses.bare[component.component] ?? null ) : null;
		const drawn = standard === true && bareOf !== null ? namedBy( bareOf ) : 0;
		const hard = used === null || namedBy( used ) > 0 || drawn > 0;

		const send = function( ticks ) {

			const asked = { stamp : S.stamp, group : group, component : component.component, look : look, hard : hard === true, maintenance : ticks.maintenance === true };

			writing( S.panel, 'remove', asked, function( status, response ) {

				if( status === 200 ) {

					stored( response );

					if( hardTools !== null )
						hardTools.tell( response.mode );

					Nino.adminUi.say( reset === true ? word( response.hard === true ? 'looks/reset/done/hard' : 'looks/reset/done', name ) : response.hard === true ? word( 'looks/removed/hard', name ) : word( 'looks/removed', name ) );
					return;
				}

				if( response !== null && typeof response === 'object' ) {

					if( hardTools !== null )
						hardTools.tell( response.mode );

					if( response.code === 'theme-lab_changed' ) {
						moved();
						return;
					}
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/remove' ), { kind : 'error' } );

				// A look that is named after all, or a change that was refused after it began: the screen is read anew
				if( response !== null && typeof response === 'object' && ( response.code === 'theme-lab_used' || response.code === 'theme-lab_drawn' || response.state !== undefined ) )
					S.panel.reload();
			} );
		};

		const title = word( 'looks/'+ kind+ '/title' );
		const yes = word( 'looks/'+ kind+ '/yes' );
		const cancel = Nino.content.getText('/_admin/common/label/cancel');

		if( hard === false ) {

			Nino.adminUi.confirm( 'destructive', {
				title		: title,
				message	: reset === true ? word( standard === true ? 'looks/reset/message/standard' : 'looks/reset/message', name, hitsOf( component ) ) : standard === true ? ( group === 'page' ? word( 'page/remove/message/standard', name ) : word( 'looks/remove/message/standard', name, hitsOf( component ) ) ) : word( 'looks/remove/message', name ),
				yes			: yes,
				no			: cancel,
				onChoose	: function( yes_ ) { if( yes_ === true ) send( {} ) },
			} );

			return;
		}

		const said = used === null ? word( 'looks/'+ kind+ '/unknown', name ) : namedBy( used ) === 0 ? ( group === 'page' ? many( 'page/remove/drawn', drawn, name ) : word( 'looks/'+ kind+ '/drawn', name, hitsOf( component ) ) ) : word( 'looks/'+ kind+ '/used'+ ( namedBy( used ) === 1 ? '/one' : '' ), name, namedBy( used ), namesOf( used ) );
		const notes = standard === true && namedBy( used ?? { pages : 0, frames : 0, last : 0 } ) > 0 ? [ group === 'page' ? word('page/remove/standard') : word( 'looks/'+ kind+ '/standard', hitsOf( component ) ) ] : [];

		if( hardTools !== null ) {

			hardTools.dialog( { title : title, message : said, notes : notes, design : false, mode : L.mode ?? { may : false }, onYes : send } );
			return;
		}

		Nino.adminUi.confirm( 'destructive', { title : title, message : said, yes : yes, no : cancel, onChoose : function( yes_ ) { if( yes_ === true ) send( {} ) } } );
	};

	/**
	 *	A look of the working theme is copied into the own look pool (admin-pool.js asks what there is to ask). The server reads the saved theme: a look that is not saved - one that is only in the draft, or has
	 *	been changed in it - is not copied, and the screen says so instead
	 *
	 *	@param		{string}		group
	 *	@param		{Object}		component					The component of the model, with its word and its label
	 *	@param		{string}		look							The word of the look
	 *	@param		{Element}		opener						The button that was pressed: it has the focus back once the copy is done
	 *
	 *	@return		{void}
	 */
	const toLookPool = function( group, component, look, opener ) {

		const held = L.draft[group].looks[component.component]?.[look];

		if( typeof lookPool() !== 'object' )
			return;

		if( held === undefined || stable( held ) !== stable( L.working[group].looks[component.component]?.[look] ) ) {
			Nino.adminUi.say( word( 'looks/pool/draft', look ), { kind : 'info' } );
			return;
		}

		lookPool().copy( { group : group, component : component.component, look : look, name : textOf( held.label ) }, opener );
	};

	// The rows of the table of a component: its built-in look first - the base style -, then the looks of the schema, the theme's own looks, and the looks the templates name that nobody has. A row has its
	// word and name, what it is (base, built-in with whether the theme has an entry for it, own, missing), whether it is the standard look and how many places name it
	const lookRows = function( group, component ) {

		const state = L.draft[group];
		const own = state.looks[component.component] ?? {};
		const standard = state.standard[component.component] ?? 'regular';
		const schema = component.schema.filter( function( one ) { return one.look !== 'regular' } );
		const mine = Object.keys( own ).filter( function( look ) { return schema.some( function( one ) { return one.look === look } ) === false } );
		const named = function( look ) { return L.uses.known === true ? namedBy( L.uses.looks[component.component]?.[look] ?? { pages : 0, frames : 0, last : 0 } ) : 0 };

		// The base style is the standard where no other look is: a standard word that names none of the looks of the component is the base style too
		const rows = [ { look : 'regular', kind : 'base', text : word('looks/base'), standard : schema.concat( mine.map( function( look ) { return { look : look } } ) ).every( function( one ) { return one.look !== standard } ), custom : false, used : 0, names : '' } ];

		schema.forEach( function( one ) {
			rows.push( { look : one.look, kind : 'builtin', text : one.label !== '' ? one.label : one.look, standard : standard === one.look, custom : own[one.look] !== undefined, used : 0, names : '' } );
		} );

		mine.forEach( function( look ) {
			rows.push( { look : look, kind : 'own', text : textOf( own[look].label ), standard : standard === look, custom : false, used : named( look ), names : '', hidden : own[look].hidden === true } );
		} );

		missingOf( component ).forEach( function( one ) {
			rows.push( { look : one.look, kind : 'missing', text : '', standard : false, custom : false, used : namedBy( one.entry ), names : namesOf( one.entry ) } );
		} );

		// The column Slug has the word of the style as its value: a cell with no value is drawn as empty
		return rows.map( function( row ) { return Object.assign( { slug : row.look }, row ) } );
	};

	// The cell of the name of a look: what it is called
	const lookCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-look-name' );

		cell.appendChild( el( 'strong', 'theme-lab-look-label', row.text !== '' ? row.text : row.look ) );

		return cell;
	};

	// The cell of the slug of a look: its word, the one a template names it by - the base style has its own, regular
	const slugCell = function( value, row ) {
		return el( 'code', 'theme-lab-look-word', row.look );
	};

	// The cell of what is said of a look: the standard look, built in and adjusted, how many templates use an own look, a look the templates use that is none
	const marksCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-look-marks' );

		const badge = function( text, state ) {

			const mark = el( 'span', 'nino-admin-badge', text );

			if( state !== '' )
				mark.setAttribute( 'data-state', state );

			if( cell.children.length > 0 )
				cell.appendChild( dc.createTextNode(' ') );

			cell.appendChild( mark );
		};

		if( row.standard === true )
			badge( word('looks/mark/standard'), 'ok' );

		if( row.kind === 'builtin' )
			badge( word('looks/mark/builtin'), 'muted' );

		if( row.kind === 'builtin' && row.custom === true )
			badge( word('looks/mark/custom'), '' );

		if( row.hidden === true )
			badge( word('looks/mark/hidden'), 'muted' );

		if( row.kind === 'own' && row.used > 0 ) {

			if( cell.children.length > 0 )
				cell.appendChild( dc.createTextNode(' ') );

			cell.appendChild( el( 'span', 'theme-lab-look-used', many( 'looks/used', row.used ) ) );
		}

		if( row.kind === 'missing' ) {
			badge( many( 'looks/mark/missing', row.used ), 'warn' );

			if( row.names !== '' ) {
				cell.appendChild( dc.createTextNode(' ') );
				cell.appendChild( el( 'span', 'theme-lab-look-note', row.names ) );
			}
		}

		return cell;
	};

	// The look is opened: the editor of the look is the address, and the table of its group is covered by it
	const editLook = function( group, component, look ) {

		const where = router();

		openLook( group, component.component, look, { focus : true } );

		if( where !== null )
			where.go( 'theme-lab', placed( 'looks', [] ) );
	};

	/**
	 *	The buttons at the end of the row of a look. Edit is an icon for every look but a missing one, which is made (Make opens the dialog that adds a look, with its word). The base style and the built-in
	 *	looks are the standard look by a button with words; a built-in look the theme has an entry for is reset by one. An own look has Edit, a menu of More actions and Delete: the words of the menu - the standard
	 *	look, copy, copy to the look pool - and Delete, which stays in the row. Delete and Reset work on the saved theme: with a draft standing they are off and say why where the button is. A menu item
	 *	has no place for a reason - it says it where it is pressed
	 *
	 *	@param		{string}		group
	 *	@param		{Object}		component					The component of the model
	 *	@param		{Object}		row								A row of lookRows()
	 *	@param		{Object}		view							The view of the group: it is told which row to give the focus once the table is drawn anew
	 *
	 *	@return		{Array}										The elements the table puts at the end of the row
	 */
	const lookButtons = function( group, component, row, view ) {

		const id = function( what ) { return 'theme-lab-look-'+ what+ '-'+ group+ '-'+ component.component+ '-'+ row.look };
		const made = function( text, name, key, onClick ) {

			const button = Nino.adminUi.button( text, function() { onClick( button ) }, { kind : 'secondary', small : true, id : id( key ) } );

			button.setAttribute( 'aria-label', name );

			return button;
		};

		if( row.kind === 'missing' ) {

			const make = Nino.adminUi.iconButton( 'plus', word('looks/make'), function() { addDialog( group, component, { word : row.look }, make ) }, { small : true, id : id('make') } );

			make.setAttribute( 'aria-label', word( 'looks/make/of', row.look ) );

			if( atLimit( group, component ) === true ) {
				make.disabled = true;
				make.title = limitText( group );
			}

			return [ make ];
		}

		const buttons = [];
		const edit = Nino.adminUi.iconButton( 'pencil', word('looks/edit'), function() { editLook( group, component, row.look ) }, { small : true, id : id('edit') } );

		edit.setAttribute( 'aria-label', word( 'looks/edit/title', row.look ) );
		buttons.push( edit );

		const standard = function() {

			setStandard( group, component, row.look );

			// The table was drawn anew - more than once where the draft began or ended with it: the row is given the focus once all of it is drawn
			view.tables[component.component]?.focusRow( row.look );
		};

		const waits = function( button, key ) {

			if( isDirty() === true ) {
				button.disabled = true;
				button.title = word( 'looks/'+ key+ '/wait' );
			}

			return button;
		};

		if( row.kind === 'base' || row.kind === 'builtin' ) {

			if( row.standard === false )
				buttons.push( made( word('looks/standard/set'), word( 'looks/standard/of', row.look === 'regular' ? word('looks/base') : row.look ), 'standard', standard ) );

			if( row.kind === 'builtin' && row.custom === true )
				buttons.push( waits( made( word('looks/reset'), word( 'looks/reset/of', row.look ), 'reset', function() { removeLook( group, component, row.look, true ) } ), 'reset' ) );

			return buttons;
		}

		const items = [];

		if( row.standard === false )
			items.push( { label : word('looks/standard/set'), onClick : standard } );

		items.push( { label : word('looks/duplicate'), onClick : function() {

			addDialog( group, component, { word : copyWord( group, component, row.look ), label : L.draft[group].looks[component.component][row.look].label, from : row.look }, menu.button );
		} } );

		if( typeof lookPool() === 'object' )
			items.push( { label : word('looks/pool'), onClick : function() { toLookPool( group, component, row.look, menu.button ) } } );

		const menu = Nino.adminUi.menuButton( { label : Nino.adminUi.text('/_admin/common/table/more'), small : true, items : items, id : id('more') } );
		const remove = Nino.adminUi.iconButton( 'trash-2', word('looks/remove'), function() { removeLook( group, component, row.look, false ) }, { small : true, danger : true, id : id('remove') } );

		remove.setAttribute( 'aria-label', word( 'looks/remove/of', row.look ) );
		buttons.push( menu.el );
		buttons.push( waits( remove, 'remove' ) );

		return buttons;
	};

	// The attribute of the component that says a word of an axis already, or undefined: the server sends an empty map as [] - a list, which has flat and reverse of its own - so only the own words of the map count
	const coveredBy = function( axis, mod ) {
		return Object.prototype.hasOwnProperty.call( axis.covered ?? {}, mod ) === true ? axis.covered[mod] : undefined;
	};

	// The words of the axis Fill that set the gradient of a component: they mean something only to a component with a token of the kind gradient
	const GRADIENT_MODS = /^(?:gradient-\d|flat)$/;

	const hasGradient = function( group, component ) {

		const entry = T.groups.find( function( one ) { return one.group === group } );
		const own = entry?.components.find( function( one ) { return one.component === component.component } );

		return own !== undefined && own.tokens.some( function( spec ) { return spec.kind === 'gradient' } );
	};

	// The rows of the table of the additions of a component, in the order of the axes the component says - the order the drawing writes their classes in - each with its word, its axis and what it says of itself
	const modRows = function( group, component ) {

		const held = L.draft[group].mods[component.component] ?? {};
		const rows = [];

		( component.axes ?? [] ).forEach( function( axis ) {
			axis.words.forEach( function( mod ) {

				if( held[mod] !== undefined )
					rows.push( { mod : mod, slug : mod, text : modText( mod ), axis : word( 'mod-axis/'+ axis.axis ), attribute : coveredBy( axis, mod ) ?? '', values : Object.keys( held[mod].tokens ).length } );
			} );
		} );

		return rows;
	};

	// The axes the lab offers for a component that have a word left to make: in each axis the words that an attribute of the component does not say and that are neither an addition nor a look of it - a word is one or the other
	const modChoices = function( group, component ) {

		const held = L.draft[group].mods[component.component] ?? {};
		const looks = Object.keys( L.draft[group].looks[component.component] ?? {} ).concat( component.schema.map( function( one ) { return one.look } ) );

		const gradient = hasGradient( group, component );

		return ( component.axes ?? [] ).map( function( axis ) {
			return { axis : axis.axis, words : axis.words.filter( function( mod ) { return coveredBy( axis, mod ) === undefined && held[mod] === undefined && looks.indexOf( mod ) === -1 && ( gradient === true || axis.axis !== 'fill' || GRADIENT_MODS.test( mod ) === false ) } ) };
		} ).filter( function( axis ) { return axis.words.length > 0 } );
	};

	// The cell of the name of an addition: the word the lab says for it
	const modCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-look-name' );

		cell.appendChild( el( 'strong', 'theme-lab-look-label', row.text ) );

		return cell;
	};

	// The cell of the word of an addition: the one a template names it by, in mod
	const modWordCell = function( value, row ) {
		return el( 'code', 'theme-lab-look-word', row.slug );
	};

	// The cell of what is said of an addition: how many values it sets - none is a reason Save waits - and the attribute that says its axis already, where there is one
	const modMarksCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-look-marks' );

		const badge = function( text, state, title ) {

			const mark = el( 'span', 'nino-admin-badge', text );

			if( state !== '' )
				mark.setAttribute( 'data-state', state );

			if( title !== '' )
				mark.title = title;

			if( cell.children.length > 0 )
				cell.appendChild( dc.createTextNode(' ') );

			cell.appendChild( mark );
		};

		if( row.values === 0 )
			badge( word('mods/mark/empty'), 'warn', '' );
		else
			badge( many( 'mods/mark/values', row.values ), 'muted', '' );

		if( row.attribute !== '' )
			badge( word( 'mods/mark/attribute', row.attribute ), 'warn', word( 'mods/mark/attribute/hint', row.attribute ) );

		return cell;
	};

	// The draft of a group has more or fewer additions: its part.json follows, the editors of an addition that is gone are dropped, the lists and Save say what the draft is
	const modsDrafted = function( group ) {

		draftPart( group );
		pruneLooks();
		pruneEditors();
		badges( group );
		tokenCounts();
		modsBlocked();
		drawLooks( group );
	};

	/**
	 *	The dialog that adds an addition to a component: an axis of those the lab offers for it, and a word of that axis that the component has neither as an addition nor as a look. The addition goes into the
	 *	draft with no value - Save waits for one - and its editor opens once the dialog is gone
	 *
	 *	@param		{string}		group
	 *	@param		{Object}		component					The component of the model
	 *	@param		{Element}		[opener]					The button that was pressed
	 *
	 *	@return		{void}
	 */
	const addModDialog = function( group, component, opener ) {

		const choices = modChoices( group, component );

		if( choices.length === 0 ) {
			Nino.adminUi.say( word('mods/limit'), { kind : 'info' } );
			return;
		}

		const body = el( 'div', 'theme-lab-mod-form' );
		const wordField = Nino.adminUi.selectField( { key : 'theme-lab-mod-word', id : 'theme-lab-mod-word', label : word('mods/word'), help : word('mods/word/help'), options : [], value : '', required : true } );
		const wordSelect = wordField.querySelector('select');

		// The words of the axis that is chosen
		const fill = function( axis ) {

			wordSelect.innerHTML = '';

			choices.find( function( one ) { return one.axis === axis } ).words.forEach( function( mod ) {

				const option = dc.createElement('option');

				option.value = mod;
				option.textContent = modText( mod );
				wordSelect.appendChild( option );
			} );
		};

		const axisField = Nino.adminUi.selectField( { key : 'theme-lab-mod-axis', id : 'theme-lab-mod-axis', label : word('mods/axis'), help : word('mods/axis/help'), required : true,
			options : choices.map( function( one ) { return { value : one.axis, label : word( 'mod-axis/'+ one.axis ) } } ), value : choices[0].axis, onChange : fill } );

		fill( choices[0].axis );
		body.appendChild( axisField );
		body.appendChild( wordField );

		let added = null;

		Nino.adminUi.formDialog( {
			title		: word( 'mods/create/title', component.label !== '' ? component.label : component.component ),
			message	: word( 'mods/create/message', component.label !== '' ? component.label : component.component ),
			submit	: word('mods/create/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			size		: 'form',
			body		: body,
			opener	: opener,
			onSubmit	: function( values, ctl ) {

				const typed = wordSelect.value;
				const mods = L.draft[group].mods;

				// The look the component has meanwhile - the dialog was open - is the one of the two the word is
				if( modChoices( group, component ).some( function( one ) { return one.words.indexOf( typed ) !== -1 } ) === false ) {
					ctl.fail( null, word( 'looks/error/mod', typed ) );
					return;
				}

				mods[component.component] = mods[component.component] ?? {};
				mods[component.component][typed] = { tokens : {} };
				added = typed;
				ctl.close();
				modsDrafted( group );
			},
			onClose	: function() {

				if( added !== null )
					editLook( group, component, added );
			},
		} );
	};

	// An addition that only the draft has is taken out of it at once: nothing is saved of it. One the working theme has is taken away from the saved theme, as a style is: asked first, with the pages that write the word counted
	// (L.uses.mods) and the state of the theme saved before (the server does it), so a draft that stands makes it wait
	const removeMod = function( group, component, mod ) {

		const taken = function() {

			const mods = L.draft[group].mods;

			delete mods[component.component][mod];

			if( Object.keys( mods[component.component] ).length === 0 )
				delete mods[component.component];

			modsDrafted( group );
		};

		if( L.working[group].mods[component.component]?.[mod] === undefined ) {
			taken();
			return;
		}

		if( isDirty() === true ) {
			Nino.adminUi.say( word('mods/remove/wait'), { kind : 'info' } );
			return;
		}

		const hardTools = typeof Nino.admin.theme === 'object' && Nino.admin.theme !== null && typeof Nino.admin.theme.hard === 'object' ? Nino.admin.theme.hard : null;
		const name = modText( mod );
		const used = L.uses.known === true ? ( L.uses.mods?.[component.component]?.[mod] ?? { pages : 0, frames : 0, last : 0, other : 0, templates : [], more : 0 } ) : null;
		const label = component.label !== '' ? component.label : component.component;

		const send = function() {

			writing( S.panel, 'remove', { stamp : S.stamp, group : group, component : component.component, mod : mod, hard : true }, function( status, response ) {

				if( status === 200 ) {

					stored( response );

					if( hardTools !== null )
						hardTools.tell( response.mode );

					Nino.adminUi.say( word( 'mods/removed', name ) );
					return;
				}

				if( response !== null && typeof response === 'object' ) {

					if( hardTools !== null )
						hardTools.tell( response.mode );

					if( response.code === 'theme-lab_changed' ) {
						moved();
						return;
					}
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/mods/error/remove' ), { kind : 'error' } );

				if( response !== null && typeof response === 'object' && response.state !== undefined )
					S.panel.reload();
			} );
		};

		// The question of a hard change without the tick of the maintenance mode: an addition holds values alone
		Nino.adminUi.confirm( 'destructive', { title : word('mods/remove/title'), message : used === null ? word( 'mods/remove/unknown', name, label ) : namedBy( used ) === 0 ? word( 'mods/remove/message', name, label ) : word( 'mods/remove/used'+ ( namedBy( used ) === 1 ? '/one' : '' ), name, label, namedBy( used ), namesOf( used ) ), yes : word('mods/remove/yes'), no : Nino.content.getText('/_admin/common/label/cancel'), onChoose : function( yes_ ) { if( yes_ === true ) send() } } );
	};

	/**
	 *	An addition of the working theme is copied into the own look pool as the entry mod-<component>-<word> (the request names the word in mod: the server writes the key). The server reads the saved theme: an addition that is
	 *	only in the draft, or has been changed in it, is not copied, and the screen says so. A key the pool holds is asked first (409 theme-lab_pool_look_ask)
	 *
	 *	@param		{string}		group
	 *	@param		{Object}		component					The component of the model
	 *	@param		{string}		mod								The word of the addition
	 *	@param		{Element}		opener						The button that was pressed: it has the focus back once the copy is done
	 *
	 *	@return		{void}
	 */
	const modToPool = function( group, component, mod, opener ) {

		if( typeof lookPool() !== 'object' )
			return;

		if( stable( modAt( group, component.component, mod ) ) !== stable( L.working[group].mods[component.component]?.[mod] ) ) {
			Nino.adminUi.say( word( 'mods/pool/draft', modText( mod ) ), { kind : 'info' } );
			return;
		}

		const back = function() {

			const target = typeof opener === 'function' ? opener() : opener;

			if( target !== null && target !== undefined && target.isConnected === true )
				target.focus();
		};

		const send = function( over ) {

			L.lab.call( 'lookpool-copy', { stamp : L.lab.stamp(), group : group, component : component.component, mod : mod, over : over }, function( status, response ) {

				const answered = response !== null && typeof response === 'object';

				if( status === 200 && answered === true && typeof response.key === 'string' ) {

					Nino.adminUi.say( word( response.replaced === true ? 'mods/pool/done/over' : 'mods/pool/done', modText( mod ), component.label !== '' ? component.label : component.component ) );
					lookPool().stale();
					back();
					return;
				}

				if( answered === true && response.code === 'theme-lab_changed' ) {
					L.lab.moved();
					return;
				}

				if( answered === true && response.code === 'theme-lab_pool_look_ask' && over === false ) {

					const held = response.held !== null && typeof response.held === 'object' ? response.held : null;
					const content = el( 'div', 'theme-lab-pool-question' );

					content.appendChild( el( 'p', '', word( 'mods/pool/message', modText( mod ), component.label !== '' ? component.label : component.component ) ) );
					content.appendChild( el( 'p', '', word( held !== null && held.own === false ? 'mods/pool/over/delivered' : 'mods/pool/over/own', response.key ) ) );

					Nino.adminUi.choiceDialog( {
						title			: word('mods/pool/title'),
						message		: word( 'mods/pool/message', modText( mod ), component.label !== '' ? component.label : component.component ),
						content		: content,
						opener		: opener ?? undefined,
						choices		: [
							{ value : 'cancel', label : Nino.content.getText('/_admin/common/label/cancel'), kind : 'secondary' },
							{ value : 'yes', label : word('mods/pool/yes/over'), kind : held !== null && held.own === false ? 'primary' : 'danger' },
						],
						onChoose	: function( value ) {

							if( value === 'yes' )
								send( true );
						},
					} );

					return;
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/lookpool/copy' ), { kind : 'error' } );
				back();
			} );
		};

		send( false );
	};

	// The buttons at the end of the row of an addition: edit, the menu with the copy into the look pool, delete. An addition is of the draft: it is deleted from it, and Save writes the theme
	const modButtons = function( group, component, row, view ) {

		const id = function( what ) { return 'theme-lab-mod-'+ what+ '-'+ group+ '-'+ component.component+ '-'+ row.mod };
		const edit = Nino.adminUi.iconButton( 'pencil', word('mods/edit'), function() { editLook( group, component, row.mod ) }, { small : true, id : id('edit') } );
		const remove = Nino.adminUi.iconButton( 'trash-2', word('mods/remove'), function() { removeMod( group, component, row.mod ) }, { small : true, danger : true, id : id('remove') } );
		const buttons = [];

		edit.setAttribute( 'aria-label', word( 'mods/edit/title', row.mod ) );
		remove.setAttribute( 'aria-label', word( 'mods/remove/of', row.mod ) );
		buttons.push( edit );

		if( typeof lookPool() === 'object' ) {

			const menu = Nino.adminUi.menuButton( { label : Nino.adminUi.text('/_admin/common/table/more'), small : true, id : id('more'), items : [ { label : word('mods/pool'), onClick : function() { modToPool( group, component, row.mod, menu.button ) } } ] } );

			buttons.push( menu.el );
		}

		buttons.push( remove );

		return buttons;
	};

	// The section Additions of a component, under the table of its looks: the button that adds one and the table of its additions - no tile, an addition has no picture - which are the draft's
	const modsBox = function( group, entry, component, view ) {

		const box = el( 'div', 'theme-lab-mods' );
		const head = el( 'div', 'theme-lab-looks-head' );
		const create = Nino.adminUi.button( word('mods/add'), function() { addModDialog( group, component, create ) }, { kind : 'secondary', id : 'theme-lab-mod-create-'+ group+ '-'+ component.component } );
		const mount = el( 'div', 'theme-lab-mods-rows' );

		box.dataset.component = component.component;
		box.appendChild( el( 'h5', 'theme-lab-component-title', entry.components.length > 1 ? word( 'mods/of', component.label !== '' ? component.label : component.component ) : word('mods/title') ) );

		// Every axis the lab offers has its words made, or the component has them as looks: there is nothing left to add
		if( modChoices( group, component ).length === 0 ) {
			create.disabled = true;
			create.title = word('mods/limit');
		}

		head.appendChild( create );
		box.appendChild( head );
		box.appendChild( mount );

		view.mods[component.component] = Nino.adminUi.table( {
			mount			: mount,
			rows			: modRows( group, component ),
			rowKey		: 'mod',
			cards			: true,
			columns		: [
				{ key : 'text', label : word('mods/col/mod'), primary : true, sortable : false, render : modCell },
				{ key : 'slug', label : word('mods/col/word'), sortable : false, render : modWordCell },
				{ key : 'axis', label : word('mods/col/axis'), sortable : false },
				{ key : 'values', label : word('mods/col/marks'), sortable : false, render : modMarksCell },
			],
			labels		: { search : word('components/search'), empty : word('mods/none'), noMatch : word('components/nomatch') },
			actions		: function( row ) { return modButtons( group, component, row, view ) },
			actionsInline	: 3,
			onRowClick	: function( row ) { editLook( group, component, row.mod ) },
		} );

		return box;
	};

	// A component with its looks: the button that adds one and how many of the limit it has, the table of its looks and what its standard look reaches
	const looksBox = function( group, entry, component, view ) {

		const box = el( 'div', 'theme-lab-component theme-lab-looks-component' );
		const state = L.draft[group];
		const own = Object.keys( state.looks[component.component] ?? {} );
		const head = el( 'div', 'theme-lab-looks-head' );
		const create = Nino.adminUi.button( word('looks/add'), function() { addDialog( group, component, {}, create ) }, { kind : 'secondary', id : 'theme-lab-look-create-'+ group+ '-'+ component.component } );

		box.dataset.component = component.component;

		// The kernel holds a part to MAX_LOOKS looks of a component; the screen says it before the save does, and the kernel stays the one that decides
		if( atLimit( group, component ) === true ) {
			create.disabled = true;
			create.title = limitText( group );
		}

		// A group of one component has no heading over it: the head of the view says the name
		if( entry.components.length > 1 )
			box.appendChild( el( 'h5', 'theme-lab-component-title', component.label !== '' ? component.label : component.component ) );

		head.appendChild( create );
		head.appendChild( el( 'span', 'theme-lab-looks-count', word( 'looks/count', own.length, L.limits.looks ) ) );
		box.appendChild( head );

		const mount = el( 'div', 'theme-lab-looks-rows' );

		box.appendChild( mount );

		view.tables[component.component] = Nino.adminUi.table( {
			mount			: mount,
			rows			: lookRows( group, component ),
			rowKey		: 'look',
			cards			: true,
			columns		: [
				{ key : 'look', label : word('looks/col/look'), primary : true, sortable : false, render : lookCell },
				{ key : 'slug', label : word('looks/col/slug'), sortable : false, render : slugCell },
				{ key : 'kind', label : word('looks/col/marks'), sortable : false, render : marksCell },
			],
			labels		: { search : word('components/search'), empty : word('components/nomatch'), noMatch : word('components/nomatch') },
			actions		: function( row ) { return lookButtons( group, component, row, view ) },
			actionsInline	: 3,
			onRowClick	: function( row ) {

				if( row.kind === 'missing' )
					addDialog( group, component, { word : row.look }, null );
				else
					editLook( group, component, row.look );
			},
		} );

		// The page says what it has to say - a template that names a style the theme lacks - and nothing where there is none
		if( hitsOf( component ) !== '' )
			box.appendChild( el( 'p', 'theme-lab-look-hits', hitsOf( component ) ) );

		return box;
	};

	/**
	 *	The list of the styles of a group, drawn anew: the sentence that says what a style is, and for each component of the group its table. A group that was never opened has no list to draw
	 *
	 *	@param		{string}		group
	 *
	 *	@return		{void}
	 */
	const drawLooks = function( group ) {

		const view = CO.views[group];
		const entry = L.groups.find( function( one ) { return one.group === group } );

		if( view === undefined )
			return;

		const pane = view.list;

		pane.innerHTML = '';
		view.tables = Object.create( null );
		view.mods = Object.create( null );
		view.waited = isDirty();

		if( entry === undefined || entry.components.length === 0 ) {
			pane.appendChild( Nino.adminUi.emptyState( word('component/none') ) );
			return;
		}

		const list = el( 'div', 'theme-lab-tokens theme-lab-looks' );

		pane.appendChild( Nino.adminUi.hint( word( group === 'page' ? 'page/looks/intro' : 'looks/intro' ) ) );

		if( group !== 'page' )
			pane.appendChild( Nino.adminUi.hint( word('mods/hint') ) );

		entry.components.forEach( function( component ) {

			list.appendChild( looksBox( group, entry, component, view ) );

			// The additions of a component stand under the table of its styles; the page has none
			if( group !== 'page' )
				list.appendChild( modsBox( group, entry, component, view ) );
		} );
		pane.appendChild( list );

		focusBack( view );
	};

	// A row that was pressed gets the focus back: the table was drawn anew
	const focusBack = function( view ) {

		if( view.refocus === undefined )
			return;

		const back = view.refocus;
		const tables = isMod( view.group, back.component, back.look ) === true ? view.mods : view.tables;

		delete view.refocus;

		if( tables[back.component] !== undefined )
			tables[back.component].focusRow( back.look );
	};

	// The list of the group that is open says once more what waits for the draft: a button that works on the saved theme is off while a draft stands. Called where the draft changes
	const waiting = function() {

		if( CO.group === '' || CO.edit !== null || CO.views[CO.group] === undefined )
			return;

		if( CO.views[CO.group].waited !== isDirty() )
			drawLooks( CO.group );
	};

	/**
	 *	The looks of the screen: what the working theme says of them and what the draft holds, for every group - the tab of a component that was not opened yet is drawn from it when it is. The hooks follow
	 *	a discard, a draft laid over a theme that moved and a save, for all the groups at once
	 *
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const initLooks = function( lab ) {

		L.lab = lab;
		L.groups = looksModel( lab.data.looks );
		L.draft = Object.create( null );
		L.working = Object.create( null );
		L.shown = Object.create( null );
		L.mod = null;
		L.uses = lab.data.uses ?? { known : false, looks : {}, bare : {} };
		L.mode = lab.data.mode ?? null;
		L.limits = Object.assign( { looks : 8, label : 200 }, lab.data.limits ?? {} );
		L.directions = Array.isArray( lab.data.directions ) === true ? lab.data.directions.map( String ) : [];

		L.groups.forEach( function( entry ) {
			L.working[entry.group] = stateOf( entry );
			L.draft[entry.group] = copyOf( L.working[entry.group] );
		} );

		// Before Save goes out the css of a style that was typed last is asked once more: what the hand has not rested on is not left behind
		lab.onBeforeSave( function( next ) {

			const waiting = cssRows().filter( function( row ) { return row.timer !== null || S.pending[row.key] === true } );

			const go = function( at ) {

				if( at >= waiting.length ) {
					next( true );
					return;
				}

				rowCheck( waiting[at], function( ok ) {

					if( ok === true )
						go( at + 1 );
					else
						next( false );
				} );
			};

			go( 0 );
		} );

		// The draft is thrown away: the looks and the standard are what the working theme says
		lab.onReset( function() {

			L.groups.forEach( function( entry ) { L.draft[entry.group] = copyOf( L.working[entry.group] ) } );

			// What was typed in a field of css and is not in the draft goes with it
			cssRows().forEach( function( row ) {

				row.seq++;
				wn.clearTimeout( row.timer );
				row.timer = null;
				rowFindings( row, [], '' );
				pending( row.key, false );
				block( row.key, '' );
			} );

			pruneLooks();

			L.groups.forEach( function( entry ) {
				badges( entry.group );
				drawLooks( entry.group );
			} );

			checkEdit();
		} );

		// The draft is laid over a working theme that moved: what the screen changed - a look made or edited, a standard chosen - is laid over the looks as the working theme has them
		lab.onAdopted( function( tokens, answer ) {

			if( Array.isArray( answer.looks ) === false )
				return;

			const mine = L.draft;
			const was = L.working;

			L.groups = looksModel( answer.looks );
			L.working = Object.create( null );
			L.draft = Object.create( null );
			L.uses = answer.uses ?? L.uses;
			L.mode = answer.mode ?? L.mode;

			L.groups.forEach( function( entry ) {

				L.working[entry.group] = stateOf( entry );
				L.draft[entry.group] = copyOf( L.working[entry.group] );

				if( mine[entry.group] === undefined || was[entry.group] === undefined )
					return;

				Object.keys( mine[entry.group].looks ).forEach( function( component ) {

					Object.keys( mine[entry.group].looks[component] ).forEach( function( look ) {

						if( stable( mine[entry.group].looks[component][look] ) === stable( was[entry.group].looks[component]?.[look] ) )
							return;

						const kept = mine[entry.group].looks[component][look];
						const before = was[entry.group].looks[component]?.[look];
						const moved = L.working[entry.group].looks[component]?.[look];

						// The tokens of a look are the working theme's as it moved, unless the draft changed them: the screen edits the label, the ground and the css
						L.draft[entry.group].looks[component] = L.draft[entry.group].looks[component] ?? {};
						L.draft[entry.group].looks[component][look] = moved !== undefined && before !== undefined && stable( kept.tokens ) === stable( before.tokens ) ? Object.assign( {}, kept, { tokens : moved.tokens } ) : kept;
					} );
				} );

				// The additions the draft made or changed are laid over the additions of the working theme as it moved: a word the draft has is the draft's
				Object.keys( mine[entry.group].mods ).forEach( function( component ) {
					Object.keys( mine[entry.group].mods[component] ).forEach( function( mod ) {

						if( stable( mine[entry.group].mods[component][mod] ) === stable( was[entry.group].mods[component]?.[mod] ) )
							return;

						L.draft[entry.group].mods[component] = L.draft[entry.group].mods[component] ?? {};
						L.draft[entry.group].mods[component][mod] = mine[entry.group].mods[component][mod];
					} );
				} );

				Object.keys( mine[entry.group].standard ).concat( Object.keys( was[entry.group].standard ) ).forEach( function( component ) {

					if( mine[entry.group].standard[component] === was[entry.group].standard[component] )
						return;

					if( mine[entry.group].standard[component] === undefined )
						delete L.draft[entry.group].standard[component];
					else
						L.draft[entry.group].standard[component] = mine[entry.group].standard[component];
				} );

				draftPart( entry.group );
			} );

			pruneLooks();

			L.groups.forEach( function( entry ) {
				badges( entry.group );
				drawLooks( entry.group );
			} );

			checkEdit();
		} );

		// The draft is saved, or a look was taken away: the looks are those the answer has
		lab.onSaved( function( parts, answer ) {

			if( Array.isArray( answer.looks ) === true )
				lookAnswer( answer );
		} );
	};

	// --- the area Theme CSS -----------------------------------------------------------------------------------------

	// The largest theme.css the kernel holds a theme to, in bytes (the server says it too), and how long the hand rests before the rule is asked
	const CSS_BYTES = 65536;
	const CSS_WAIT = 400;

	// The bytes of a text as UTF-8 has them
	const bytesOf = function( text ) {

		let count = 0;

		for( const letter of text ) {

			const point = letter.codePointAt( 0 );

			count += point < 0x80 ? 1 : ( point < 0x800 ? 2 : ( point < 0x10000 ? 3 : 4 ) );
		}

		return count;
	};

	// What the area holds: the field, the css the working theme has, the number of the last question (an answer of an earlier one is dropped), the timer of the rest of the hand
	const C = { lab : null, field : null, area : null, box : null, working : '', seq : 0, timer : null };

	// A finding of the rule in the words of the panel by its code; for a code the words do not have, the sentence of the kernel
	const findingText = function( found ) {

		const said = found.code === '' ? '' : word( 'css/why/'+ found.code, ...found.params );
		const sentence = said !== '' ? said : found.text;

		return found.line === null ? sentence : word( 'css/line', found.line )+ ' '+ sentence;
	};

	// What stands under the field: the findings, each with its line, or nothing
	const showFindings = function( findings, sentence ) {

		Nino.adminUi.clearFieldErrors( C.field );
		C.box.innerHTML = '';

		if( sentence === '' )
			return;

		Nino.adminUi.fieldError( C.field, C.area, 'theme-lab-css-error', sentence );

		if( findings.length === 0 )
			return;

		const list = el( 'ul', 'theme-lab-findings' );

		findings.forEach( function( found ) { list.appendChild( el( 'li', '', findingText( found ) ) ) } );
		C.box.appendChild( list );
	};

	// The css is held to the rule: it goes into the draft and Save may go on
	const cssAccepted = function( text ) {

		showFindings( [], '' );
		C.lab.change( 'theme.css', text === C.working ? null : text );
		C.lab.pending( 'css', false );
		C.lab.block( 'css', '' );
	};

	// The css breaks the rule: it stays in the field, out of the draft, and Save waits
	const cssRefused = function( findings, sentence ) {

		showFindings( findings, sentence );
		C.lab.change( 'theme.css', null );
		C.lab.pending( 'css', true );
		C.lab.block( 'css', word('css/blocked') );
	};

	/**
	 *	Ask the rule about what the field holds, and put it in the draft or keep it out
	 *
	 *	@param		{Function}	done						done( ok ) - ok where the css is in the draft, or the working theme's
	 *
	 *	@return		{void}
	 */
	const cssCheck = function( done ) {

		wn.clearTimeout( C.timer );
		C.timer = null;

		const text = C.area.value;
		const seq = ++C.seq;

		if( text === C.working ) {
			cssAccepted( text );
			done( true );
			return;
		}

		if( bytesOf( text ) > CSS_BYTES ) {
			cssRefused( [], word( 'css/large', CSS_BYTES / 1024 ) );
			done( false );
			return;
		}

		C.lab.call( 'css', { css : text }, function( status, response ) {

			// Typing went on: that answer is about a css that is gone
			if( seq !== C.seq ) {
				done( false );
				return;
			}

			if( status !== 200 || response === null || typeof response !== 'object' || Array.isArray( response.findings ) === false ) {
				cssRefused( [], Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/css' ) );
				done( false );
				return;
			}

			if( response.findings.length > 0 ) {
				cssRefused( response.findings, word( 'css/found', response.findings.length ) );
				done( false );
				return;
			}

			cssAccepted( text );
			done( true );
		} );
	};

	/**
	 *	The theme.css of the working theme in a field, and under it what the rule of the kernel finds
	 *
	 *	@param		{Element}		body
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const renderCss = function( body, lab ) {

		C.lab = lab;
		C.working = lab.data.css;
		C.seq = 0;
		C.timer = null;
		C.field = Nino.adminUi.codeField( { key : 'theme-css', label : word('css/label'), help : word('css/help'), value : C.working, rows : 24 } );
		C.area = C.field.querySelector('textarea');
		C.box = el( 'div', 'theme-lab-findings-box' );

		C.area.addEventListener( 'input', function() {

			C.seq++;
			wn.clearTimeout( C.timer );
			C.timer = null;
			showFindings( [], '' );

			if( C.area.value === C.working ) {
				cssAccepted( C.working );
				return;
			}

			lab.pending( 'css', true );
			lab.block( 'css', '' );
			C.timer = wn.setTimeout( function() { cssCheck( function() {} ) }, CSS_WAIT );
		} );

		body.appendChild( C.field );
		body.appendChild( C.box );

		// Before Save goes out the css that was typed last is asked once more: what the hand has not rested on is not left behind
		lab.onBeforeSave( function( next ) {

			if( C.timer === null && S.pending.css !== true ) {
				next( true );
				return;
			}

			cssCheck( next );
		} );

		lab.onReset( function() {

			C.seq++;
			wn.clearTimeout( C.timer );
			C.timer = null;
			C.area.value = C.working;
			showFindings( [], '' );
			lab.pending( 'css', false );
			lab.block( 'css', '' );
		} );

		lab.onSaved( function( parts, answer ) {

			C.working = typeof answer.css === 'string' ? answer.css : C.working;

			// The table reads the saved css for the row Page, and its own hook of this event ran before this one
			refresh();
		} );

		// The draft was laid over a working theme that had moved: the css the theme holds is the other hand's, and what was typed stays the draft unless it says the same
		lab.onAdopted( function( tokens, answer ) {

			C.working = typeof answer.css === 'string' ? answer.css : C.working;

			if( C.area.value === C.working )
				cssAccepted( C.working );
			else if( S.files['theme.css'] === C.working )
				lab.change( 'theme.css', null );
		} );
	};

	// --- the area Parts ---------------------------------------------------------------------------------------------

	// What the area holds while it is on screen: the parts of the answer, the css the working theme has of each, the field of each with what stands under it, the mode of the website
	// and the element the accordion is drawn into
	const P = { groups : [], working : Object.create( null ), rows : Object.create( null ), mode : null, lab : null };

	// What a group is called on the screen: its label where it has one, else its key
	const partName = function( entry ) {

		return entry.label !== '' ? entry.label : entry.group;
	};

	// A sentence with a count: the key with /one where the count is one
	const counted = function( key, count, ...params ) {

		return count === 1 ? word( key+ '/one', ...params ) : word( key, count, ...params );
	};

	// How a part came about, as a sentence: a copy names its theme, a part of the theme's own names nothing, a group that has no part has no source
	const sourceText = function( entry ) {

		if( entry.exists === false )
			return word('parts/source/none');

		if( entry.source === null )
			return word('parts/source/own');

		return word( 'parts/source/from', entry.source.name !== '' ? entry.source.name : entry.source.theme, entry.source.theme, entry.source.version );
	};

	// Whether a part applies, and where it rests the reason: the report of the last build, and the register of the website for a group whose feature is off
	const appliesText = function( entry ) {

		if( entry.exists === false )
			return word( 'parts/standard', entry.contract );

		if( entry.applies === true )
			return word('parts/applies');

		if( entry.why === 'version' )
			return word( 'parts/rests/version', entry.contract, entry.have );

		return entry.why === 'feature' ? word( 'parts/rests/feature', entry.contract ) : word('parts/rests/absent');
	};

	const partLine = function( title, text ) {

		const line = el( 'p', 'theme-lab-part-line' );

		line.appendChild( el( 'strong', 'theme-lab-part-key', title+ ': ' ) );
		line.appendChild( el( 'span', 'theme-lab-part-text', text ) );

		return line;
	};

	// The names of the values a build leaves out of a part, as a list for a sentence
	const droppedText = function( entry ) {

		return entry.dropped.map( function( one ) { return one.why === 'standard' ? word( 'parts/dropped/look', one.token, one.value ) : one.token+ ' = '+ one.value } ).join(', ');
	};

	// The key a field of the part of a group is known by to the draft: pending input and the sentence that says why Save waits
	const partKey = function( group ) {

		return 'parts-css-'+ group;
	};

	// What stands under the field of a css - of a part or of a style: the findings of the rule, each with the sentence of the kernel, or nothing
	const rowFindings = function( row, findings, sentence ) {

		Nino.adminUi.clearFieldErrors( row.field );

		// The sentence of a field that is a label stands after the label, beside the field and not in it: it is taken off by its id as well
		row.field.parentNode?.querySelectorAll( '.nino-admin-field-error' ).forEach( function( found ) { if( found.id === row.errorId ) found.remove() } );
		row.box.innerHTML = '';

		if( sentence === '' )
			return;

		Nino.adminUi.fieldError( row.field, row.area, row.errorId, sentence );

		if( findings.length === 0 )
			return;

		const list = el( 'ul', 'theme-lab-findings' );

		findings.forEach( function( found ) { list.appendChild( el( 'li', '', findingText( found ) ) ) } );
		row.box.appendChild( list );
	};

	// The css of a field is held to the rule: it goes into the draft - or, where it is the working theme's, leaves it - and Save may go on
	const rowAccepted = function( row, text ) {

		rowFindings( row, [], '' );
		row.take( text, text === row.working() );
		pending( row.key, false );
		block( row.key, '' );
	};

	// The css of a field breaks the rule: it stays in the field, out of the draft - which has what the working theme has -, and Save waits
	const rowRefused = function( row, findings, sentence ) {

		rowFindings( row, findings, sentence );
		row.take( row.working(), true );
		pending( row.key, true );
		block( row.key, row.blocked );
	};

	/**
	 *	Ask the rule about what a field of css holds, and put it in the draft or keep it out
	 *
	 *	@param		{Object}		row							The row of cssRow()
	 *	@param		{Function}	done						done( ok ) - ok where the css is in the draft, or the working theme's
	 *
	 *	@return		{void}
	 */
	const rowCheck = function( row, done ) {

		wn.clearTimeout( row.timer );
		row.timer = null;

		const text = row.area.value;
		const seq = ++row.seq;

		if( text === row.working() ) {
			rowAccepted( row, text );
			done( true );
			return;
		}

		if( bytesOf( text ) > CSS_BYTES ) {
			rowRefused( row, [], word( 'css/large', CSS_BYTES / 1024 ) );
			done( false );
			return;
		}

		// The css of a style of the page is held to the rule of its style, which the request names
		S.panel.call( 'css', row.look === undefined ? { group : row.group, css : text } : { group : row.group, look : row.look, css : text }, function( status, response ) {

			// Typing went on: that answer is about a css that is gone
			if( seq !== row.seq ) {
				done( false );
				return;
			}

			if( status !== 200 || response === null || typeof response !== 'object' || Array.isArray( response.findings ) === false ) {
				rowRefused( row, [], Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/css' ) );
				done( false );
				return;
			}

			if( response.findings.length > 0 ) {
				rowRefused( row, response.findings, word( 'css/found', response.findings.length ) );
				done( false );
				return;
			}

			rowAccepted( row, text );
			done( true );
		} );
	};

	/**
	 *	A field of css with the hand's rest before the rule is asked; a group whose feature is off has no components to hold the css to, and its field is read only
	 *
	 *	@param		{Object}		options					{ group, id, key, errorId, label, help, value, rows, editable, blocked, working(), take( text, same ) } - id the key of the field, key the name of its pending input, working() the css the working theme
	 *																			has, take( text, same ) puts the css that was accepted - or the working theme's, same - into the draft
	 *
	 *	@return		{Object}									{ field, area, box, group, key, ... }
	 */
	const cssRow = function( options ) {

		const row = { group : options.group, look : options.look, key : options.key, errorId : options.errorId, blocked : options.blocked, working : options.working, take : options.take, field : null, area : null, box : el( 'div', 'theme-lab-findings-box' ), seq : 0, timer : null };

		row.field = Nino.adminUi.codeField( { key : options.id, label : options.label, help : options.help, value : options.value, rows : options.rows } );
		row.area = row.field.querySelector('textarea');

		if( options.editable !== true ) {
			row.area.readOnly = true;
			return row;
		}

		row.area.addEventListener( 'input', function() {

			row.seq++;
			wn.clearTimeout( row.timer );
			row.timer = null;
			rowFindings( row, [], '' );

			if( row.area.value === row.working() ) {
				rowAccepted( row, row.working() );
				return;
			}

			pending( row.key, true );
			block( row.key, '' );
			row.timer = wn.setTimeout( function() { rowCheck( row, function() {} ) }, CSS_WAIT );
		} );

		return row;
	};

	// The css of a part goes into the draft, or leaves it; a group that has no part brings the part.json in the same draft, so that the preview and the save see a part. The file is the one
	// of the tokens and the styles - draftPart() makes it, with the contract, the tokens and the looks that the draft holds - so that none of them is lost whichever came first
	const partDraft = function( group, text ) {

		change( 'parts/'+ group+ '/part.css', text );

		const entry = P.groups.find( function( one ) { return one.group === group } );

		if( entry !== undefined && entry.exists === false )
			draftPart( group );
	};

	// The css of a part is held to the rule: it goes into the draft, or is the working theme's and leaves it
	const partAccepted = function( group, text ) {
		rowAccepted( P.rows[group], text );
	};

	const partCheck = function( group, done ) {
		rowCheck( P.rows[group], done );
	};

	// The field of the css of a part: the css of the whole group, which every component of it has - the base style of each component shows it
	const partField = function( entry ) {

		const row = cssRow( {
			group			: entry.group,
			id				: 'part-css-'+ entry.group,
			key				: partKey( entry.group ),
			errorId		: 'theme-lab-part-css-error-'+ entry.group,
			blocked		: word('parts/css/blocked'),
			label			: word( 'parts/css', partName( entry ) ),
			help			: entry.editable === true ? word('parts/css/help') : word('parts/css/off'),
			value			: cssOf( entry.group ),
			rows			: 12,
			editable	: entry.editable === true,
			working		: function() { return P.working[entry.group] ?? '' },
			take			: function( text, same ) { partDraft( entry.group, same === true ? null : text ) },
		} );

		P.rows[entry.group] = row;

		return row;
	};

	// The question before a part is taken away: always hard - the state is saved first - with the looks that go with it, and the tick of the maintenance mode of the panel Theme
	const removePart = function( entry ) {

		if( isDirty() === true ) {
			Nino.adminUi.say( word('parts/remove/wait'), { kind : 'info' } );
			return;
		}

		const hardTools = typeof Nino.admin.theme === 'object' && Nino.admin.theme !== null && typeof Nino.admin.theme.hard === 'object' ? Nino.admin.theme.hard : null;
		const notes = [ entry.editable === true ? word('parts/remove/standard') : word('parts/remove/off') ];

		if( entry.looks.length > 0 ) {

			notes.push( word( 'parts/remove/looks', entry.looks.map( function( one ) { return one.component+ '.'+ one.look } ).join(', ') ) );

			// How many templates name them is what the finder counts; where nobody can say, nothing is said
			const named = entry.looks.reduce( function( sum, one ) { return sum + ( one.named ?? 0 ) }, 0 );

			if( named > 0 )
				notes.push( counted( 'parts/remove/named', named ) );
		}

		const send = function( ticks ) {

			writing( S.panel, 'remove-part', { stamp : S.stamp, group : entry.group, hard : true, maintenance : ticks.maintenance === true }, function( status, response ) {

				if( status === 200 ) {

					stored( response );

					if( hardTools !== null )
						hardTools.tell( response.mode );

					Nino.adminUi.say( response.removed.standard === true ? word( 'parts/removed', partName( entry ) ) : word( 'parts/removed/off', partName( entry ) ) );
					return;
				}

				if( response !== null && typeof response === 'object' ) {

					if( hardTools !== null )
						hardTools.tell( response.mode );

					if( response.code === 'theme-lab_changed' ) {
						moved();
						return;
					}
				}

				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/remove-part' ), { kind : 'error' } );

				// A change that was refused after it began has saved a state: the screen is read anew
				if( response !== null && typeof response === 'object' && response.state !== undefined )
					S.panel.reload();
			} );
		};

		const message = word( 'parts/remove/message', partName( entry ) );

		if( hardTools !== null ) {

			hardTools.dialog( { title : word('parts/remove/title'), message : message, notes : notes, design : false, mode : P.mode ?? { may : false }, onYes : send } );
			return;
		}

		Nino.adminUi.confirm( 'destructive', { title : word('parts/remove/title'), message : message+ ' '+ notes.join(' '), yes : word('parts/remove/title'), no : Nino.content.getText('/_admin/common/label/cancel'), onChoose : function( yes ) { if( yes === true ) send( {} ) } } );
	};

	// The body of a part: where it came from, its contract, whether it applies, what the build leaves out and the looks it brings
	const partBody = function( entry ) {

		const box = el( 'div', 'theme-lab-part' );

		box.dataset.group = entry.group;
		box.appendChild( partLine( word('parts/source'), sourceText( entry ) ) );
		box.appendChild( partLine( word('parts/contract'), entry.contract ) );
		box.appendChild( partLine( word('parts/status'), appliesText( entry ) ) );

		if( entry.applies === true && entry.dropped.length > 0 )
			box.appendChild( el( 'p', 'theme-lab-part-dropped', counted( 'parts/dropped', entry.dropped.length, droppedText( entry ) ) ) );

		const looks = el( 'ul', 'theme-lab-looks-list theme-lab-part-looks' );

		entry.looks.forEach( function( one ) {

			const row = lookRow( one.component+ '.'+ one.look, '', one.named !== null && one.named > 0 ? counted( 'parts/looks/named', one.named ) : '' );

			looks.appendChild( row );
		} );

		if( entry.looks.length === 0 )
			looks.appendChild( el( 'li', 'theme-lab-look-none', word('parts/looks/none') ) );

		box.appendChild( el( 'h6', 'theme-lab-looks-title', word('parts/looks') ) );
		box.appendChild( looks );

		return box;
	};

	// What is known of the part of a group, in a dialog: it opens from the menu Part at the head of the list of styles
	const partInfo = function( group, opener ) {

		const entry = P.groups.find( function( one ) { return one.group === group } );

		if( entry === undefined )
			return;

		Nino.adminUi.choiceDialog( {
			title			: word( 'parts/info/title', partName( entry ) ),
			message		: word( 'parts/info/title', partName( entry ) ),
			content		: partBody( entry ),
			size			: 'form',
			opener		: opener,
			choices		: [ { value : 'close', label : Nino.adminUi.text('/_admin/common/label/close'), kind : 'secondary' } ],
			onChoose	: function() {},
		} );
	};

	// The menu Part at the head of the list of styles of a group: what is known of its part, the import of a part or a style of another theme for this group, and taking the part away - which a group
	// that has no part has no use for
	const partMenu = function( group ) {

		const entry = P.groups.find( function( one ) { return one.group === group } );
		const items = [
			{ label : word('parts/info'), onClick : function() { partInfo( group, menu.button ) } },
			{ label : word('bar/take'), onClick : function() { takeDialog( group ) } },
		];

		if( entry !== undefined && entry.exists !== false )
			items.push( { label : word('parts/remove'), danger : true, onClick : function() { removePart( entry ) } } );

		const menu = Nino.adminUi.menuButton( { label : word('parts/menu'), items : items, icon : 'settings-2', id : 'theme-lab-part-menu-'+ group } );

		return menu.el;
	};

	// The field of the css of a group, drawn anew: the field that stood there is dropped with the timer of its rest. It is the one field of the group, whichever base style shows it: it stands in the pane of the
	// base style that has it (mountCss())
	const drawCss = function( group ) {

		const view = CO.views[group];
		const entry = P.groups.find( function( one ) { return one.group === group } );
		const old = P.rows[group];

		if( old !== undefined ) {
			old.seq++;
			wn.clearTimeout( old.timer );
			old.timer = null;
			delete P.rows[group];
		}

		if( entry !== undefined )
			partField( entry );

		if( view !== undefined && view.cssHost !== undefined )
			mountCss( view.cssHost );
	};

	// The pane CSS of the editor of a base style: the field of the css of the group - which is built on the first call - or, for a group that has no part, what says so. The field moves from one base style to the next, with what was typed in it
	const mountCss = function( editor ) {

		const view = CO.views[editor.group];
		const pane = editor.panes.css;

		if( P.rows[editor.group] === undefined )
			drawCss( editor.group );

		const row = P.rows[editor.group];

		view.cssHost = editor;
		pane.innerHTML = '';

		if( row === undefined ) {
			pane.appendChild( Nino.adminUi.emptyState( word('component/none') ) );
			return;
		}

		pane.appendChild( row.field );
		pane.appendChild( row.box );
	};

	// The parts of an answer are the screen's: what the working theme says of each css, and the tabs of the components whose part is not the one they were drawn from
	const partsAnswer = function( list ) {

		const was = Object.create( null );
		const had = P.groups.find( function( one ) { return one.group === CO.group } )?.exists !== false;

		P.groups.forEach( function( entry ) { was[entry.group] = JSON.stringify( entry ) } );
		P.groups = list;
		P.working = Object.create( null );

		list.forEach( function( entry ) { P.working[entry.group] = entry.css } );

		// What was pending of a group that is gone, or that the save has put in the working theme, is not pending any more
		Object.keys( S.pending ).concat( Object.keys( S.blocks ) ).filter( function( key ) { return key.indexOf('parts-css-') === 0 } ).forEach( function( key ) {
			P.lab.pending( key, false );
			P.lab.block( key, '' );
		} );

		// The view of the page has no part: its tabs are the tokens and the theme.css
		Object.keys( CO.views ).filter( function( group ) { return group !== 'page' && P.rows[group] !== undefined } ).forEach( function( group ) {

			const entry = list.find( function( one ) { return one.group === group } );

			if( entry !== undefined && was[group] === JSON.stringify( entry ) && P.rows[group].area.value === P.working[group] )
				return;

			drawCss( group );
		} );

		// The menu Part at the head of the list says whether there is a part to take away
		if( CO.group !== '' && CO.group !== 'page' && CO.edit === null && had !== ( list.find( function( one ) { return one.group === CO.group } )?.exists !== false ) )
			levelOf( CO.group, {} );
	};

	/**
	 *	The parts of the screen: what the working theme has of each group - where it came from, its contract, whether it applies, its css - for every group. The tabs of a component are drawn from it when the
	 *	component is opened. The hooks follow what the hand typed into a field of css, a discard, a draft laid over a theme that moved and a save
	 *
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const initParts = function( lab ) {

		P.lab = lab;
		P.mode = lab.data.mode ?? null;
		P.groups = Array.isArray( lab.data.partList ) === true ? lab.data.partList : [];
		P.working = Object.create( null );
		P.rows = Object.create( null );

		P.groups.forEach( function( entry ) { P.working[entry.group] = entry.css } );

		// Before Save goes out the css that was typed last is asked once more: what the hand has not rested on is not left behind
		lab.onBeforeSave( function( next ) {

			const waiting = Object.keys( P.rows ).filter( function( group ) { return P.rows[group].timer !== null || S.pending[partKey( group )] === true } );

			const go = function( at ) {

				if( at >= waiting.length ) {
					next( true );
					return;
				}

				partCheck( waiting[at], function( ok ) {

					if( ok === true )
						go( at + 1 );
					else
						next( false );
				} );
			};

			go( 0 );
		} );

		// The draft is thrown away: every field says what the working theme says
		lab.onReset( function() {

			Object.keys( P.rows ).forEach( function( group ) {

				const row = P.rows[group];

				row.seq++;
				wn.clearTimeout( row.timer );
				row.timer = null;
				row.area.value = P.working[group];
				rowFindings( row, [], '' );
				lab.pending( partKey( group ), false );
				lab.block( partKey( group ), '' );
			} );

			refresh();
		} );

		// The draft is saved, or a part was taken away, or a look: the parts are those the answer has
		lab.onSaved( function( parts, answer ) {

			if( answer.mode !== undefined )
				P.mode = answer.mode;

			if( Array.isArray( answer.partList ) === true )
				partsAnswer( answer.partList );

			refresh();
		} );

		// The draft is laid over a working theme that moved: the css that was typed stays the draft unless it says the same as the theme's css at that moment, and the parts are the ones of the theme
		lab.onAdopted( function( tokens, answer ) {

			if( Array.isArray( answer.partList ) === false )
				return;

			const typed = Object.create( null );

			// A field that says what the working theme said is not typed in: it takes what the theme says at that moment
			Object.keys( P.rows ).forEach( function( group ) {

				if( P.rows[group].area.value !== P.working[group] )
					typed[group] = P.rows[group].area.value;
			} );

			P.mode = answer.mode ?? P.mode;
			partsAnswer( answer.partList );

			Object.keys( typed ).forEach( function( group ) {

				if( P.rows[group] === undefined || P.groups.some( function( entry ) { return entry.group === group && entry.editable === true } ) === false )
					return;

				P.rows[group].area.value = typed[group];
				partAccepted( group, typed[group] );
			} );

			refresh();
		} );
	};

	// --- the area Styles ----------------------------------------------------------------------------------------------

	// The tabs of the editor of a style, in their order - the tab Details is the one of a style that is no base style -; the tabs of the page; and what the area holds: the lab it was given, the element it is drawn
	// into, the table of the page and the groups (its element, the table, what the person left it at), the views that are built - one for each group that was opened, held as it is - the group that is open ('' for the table) with
	// the style whose editor is open ({ component, look }, none for the list of the styles of the group) and its tab, the page the preview showed before the group made the demo of its group the page (and the demo, to tell whether
	// the hand chose another page since), the level under the area while a group is open, and whether the table is older than the draft
	const SUBS = [ 'tokens', 'css', 'details' ];
	const PAGE_SUBS = [ 'tokens', 'css' ];

	// The component of the style of the page: the word is only in the address, the label is the title of its editor
	const PAGE_STYLE = { component : 'page', get label() { return word('components/page') } };
	const CO = { lab : null, body : null, list : null, note : null, table : null, held : {}, views : Object.create( null ), group : '', edit : null, tab : SUBS[0], before : '', jumped : '', level : null, stale : false, focus : '' };

	// The components of the answer: the groups of the tokens but the page, in the order of the answer, then the groups only the looks or only the parts have - each with the name of the first list that gives one
	const componentList = function() {

		const found = [];

		[ T.groups, L.groups, P.groups ].forEach( function( list ) {

			list.forEach( function( entry ) {

				if( entry.group === 'page' )
					return;

				const known = found.find( function( one ) { return one.group === entry.group } );

				if( known === undefined )
					found.push( { group : entry.group, name : entry.label ?? '' } );
				else if( known.name === '' )
					known.name = entry.label ?? '';
			} );
		} );

		return found.map( function( one ) { return { group : one.group, name : one.name !== '' ? one.name : one.group } } );
	};

	// The css a group has in the draft: the file of the draft where it holds one, else the working theme's
	const cssOf = function( group ) {
		return S.files['parts/'+ group+ '/part.css'] ?? P.working[group] ?? '';
	};

	// The looks a group has in the draft, by component: the built-in look, those of the schema and its own
	const looksOf = function( group ) {

		const entry = L.groups.find( function( one ) { return one.group === group } );

		return ( entry === undefined ? [] : entry.components ).map( function( component ) {

			const words = [ 'regular' ].concat( component.schema.map( function( one ) { return one.look } ), Object.keys( L.draft[group]?.looks[component.component] ?? {} ) );

			return { component : component.component, count : words.filter( function( one, at ) { return words.indexOf( one ) === at } ).length, standard : L.draft[group]?.standard[component.component] ?? 'regular' };
		} );
	};

	// The Styles column of a group: how many looks its components have - with the number of the components first where the group has several, each of them a table in the list of the group -, and the standard look
	// where it is not the built-in one - by its word, with the component's where the group has several
	const looksText = function( group ) {

		const held = looksOf( group );

		if( held.length === 0 )
			return '';

		const count = held.reduce( function( sum, one ) { return sum + one.count }, 0 );

		// Every component has the base style, so a group of several has more than one style as well: both numbers are plural
		const said = [ held.length > 1 ? word( 'components/looks/groups', held.length, count ) : many( 'components/looks', count ) ];
		const standard = held.filter( function( one ) { return one.standard !== 'regular' } ).map( function( one ) { return held.length > 1 ? one.component+ '.'+ one.standard : one.standard } );

		if( standard.length > 0 )
			said.push( word( 'components/looks/standard', standard.join(', ') ) );

		return said.join(' · ');
	};

	// The Tokens column of a group: how many tokens the draft sets, and that its part has css of its own
	const tokensText = function( group, css ) {

		const said = [];
		const set = setCount( group );

		if( set > 0 )
			said.push( word( 'token/summary', set ) );

		if( css === true )
			said.push( word('components/summary/css') );

		return said.join(' · ');
	};

	// Whether the part of a group does not apply: null where it does, else the sentence that says why - empty where the part has no reason to say
	const inactiveOf = function( group ) {

		const part = P.groups.find( function( one ) { return one.group === group } );

		if( part === undefined || part.applies !== false )
			return null;

		return [ 'absent', 'version', 'feature' ].indexOf( part.why ) !== -1 ? word( 'components/why/'+ part.why, part.contract ) : '';
	};

	// The rows of the table: the page first, then a row for each group of the answer
	const tableRows = function() {

		const css = ( S.files['theme.css'] ?? C.working ?? '' ) !== '';

		return [ { key : 'page', name : word('components/page'), looks : looksText( 'page' ), tokens : tokensText( 'page', css ), inactive : null } ].concat( componentList().map( function( one ) {

			return {
				key				: one.group,
				name			: one.name,
				looks			: looksText( one.group ),
				tokens		: tokensText( one.group, cssOf( one.group ) !== '' ),
				inactive	: inactiveOf( one.group ),
			};
		} ) );
	};

	// The cell of the name: the name, and where the part of the group does not apply, the badge Inactive and what the reason is
	const nameCell = function( value, row ) {

		const cell = el( 'span', 'theme-lab-component-name' );

		cell.appendChild( el( 'strong', 'theme-lab-component-title', value ) );

		if( row.inactive !== null ) {

			const badge = el( 'span', 'nino-admin-badge', word('components/state/inactive') );

			badge.setAttribute( 'data-state', 'warn' );
			cell.appendChild( badge );

			if( row.inactive !== '' )
				cell.appendChild( el( 'span', 'theme-lab-component-why', row.inactive ) );
		}

		return cell;
	};

	// The pictures of the tiles are the demos of the saved theme: while a draft stands, the list says so - in the shapes that have pictures
	const draftNote = function() {

		if( CO.note !== null && CO.table !== null )
			CO.note.hidden = isDirty() === false || CO.table.state().view === 'table';
	};

	// The tile of a row: the picture is the demo of the group in the stylesheet of the working theme as it is stored (theme-lab/demo-tile; the page has the demo of the page), the name and under it what the table says of
	// the styles and tokens. A press on the picture opens the group, as a press on the row does. The stamp is part of the key of the picture: a theme that was saved since is another picture
	const componentTile = function( row, item ) {

		const lines = [ [ row.looks, row.tokens ].filter( function( one ) { return one !== '' } ).join(' \u00b7 ') ];

		if( row.inactive !== null && row.inactive !== '' )
			lines.push( row.inactive );

		Nino.admin['theme-lab'].tile( CO.lab, item, {
			side		: 'page',
			title		: row.name,
			lines		: lines,
			badges	: row.inactive !== null ? [ { text : word('components/state/inactive'), state : 'warn' } ] : [],
			image		: { key : [ 'demo', row.key, CO.lab.stamp() ].join('|'), action : 'demo-tile', payload : function( token ) { return { group : row.key, token : token } } },
			onOpen	: function() { openByHand( row.key ) },
			openId	: 'theme-lab-component-open-'+ row.key,
			name		: word( 'components/open/of', row.name ),
		} );
	};

	// The table, drawn anew into its place when it is there: the draft changed what it says. The search and the sort stay as the person left them
	const drawList = function() {

		CO.stale = false;

		if( CO.table !== null )
			CO.table.setRows( tableRows(), { keep : true } );

		draftNote();
	};

	// The draft changed what the table says of a group, and the tabs of its editors what they count: the tokens each style has
	const badges = function( group ) {

		const view = CO.views[group];

		CO.stale = true;

		if( view === undefined )
			return;

		Object.keys( view.editors ?? {} ).forEach( function( key ) {

			const editor = view.editors[key];
			const held = editor.owner.count();

			// The editor of an addition has no tabs, and so no badge
			if( editor.strip !== null )
				editor.strip.badge( 'tokens', held > 0 ? held : '' );
		} );
	};

	// The table is drawn anew where it is on screen; while a group is open it is drawn when that is left
	const refresh = function() {

		if( CO.table !== null && CO.group === '' )
			drawList();
	};

	// The tab Tokens of the editor of a style: the search and the switch over the tokens of its component, which stand under heads where they fall under several headings - the page always does - and with no head where they fall under one. The fields of a style read and write the tokens of that style
	const drawTokens = function( editor ) {

		const pane = editor.panes.tokens;
		const owner = editor.owner;
		const entry = T.groups.find( function( one ) { return one.group === editor.group } );

		// The tokens of the page are the one component of its group that has no word
		const component = entry === undefined ? undefined : entry.components.find( function( one ) { return one.component === ( editor.group === 'page' ? '' : editor.component ) } );

		pane.innerHTML = '';
		delete T.filters[owner.prefix];

		// The editor of an addition says what its values are for and how many elements of the preview carry it
		if( editor.mod === true ) {
			pane.appendChild( Nino.adminUi.hint( word('mods/editor/hint') ) );
			editor.preview = el( 'p', 'nino-admin-hint theme-lab-mod-preview' );
			editor.preview.setAttribute( 'role', 'status' );
			pane.appendChild( editor.preview );
		}

		if( component === undefined || component.tokens.length === 0 ) {
			pane.appendChild( Nino.adminUi.emptyState( word('component/tokens/none') ) );
			return;
		}

		const stem = editor.group+ '-'+ editor.component+ '-'+ editor.look;
		const boxes = editor.group === 'page' ? pageBoxes() : boxesOf( component.tokens, editor.component );

		// A component whose tokens stand under one heading has nothing to choose between: its fields stand with no head
		if( editor.group !== 'page' && boxes.length === 1 )
			boxes[0].title = '';

		const area = tokenArea( owner, boxes, { search : 'theme-lab-tokens-search-'+ stem, only : 'theme-lab-tokens-only-'+ stem, sections : 'theme-lab-tokens-sections-'+ stem } );

		pane.appendChild( area.bar );
		pane.appendChild( area.none );
		pane.appendChild( area.list );
	};

	/**
	 *	The view of a group: the list of its styles, and the editors of its styles, each drawn when its style is first opened and held - with the fields, the places of the dialogs, the timer that waits for the rest of the hand
	 *	in the field of a css. It is built when the group is first opened, and what an answer changes in it is drawn anew by the functions of its parts, nothing more
	 *
	 *	@param		{string}		group
	 *
	 *	@return		{Object}
	 */
	const viewOf = function( group ) {

		if( CO.views[group] !== undefined )
			return CO.views[group];

		const name = componentList().find( function( one ) { return one.group === group } ).name;
		const view = { group : group, name : name, el : el( 'div', 'theme-lab-component-view' ), list : el( 'div', 'theme-lab-looks-view' ), edit : el( 'div', 'theme-lab-look-editor' ), editors : Object.create( null ), tables : Object.create( null ), mods : Object.create( null ), waited : null, cssHost : undefined };

		view.el.dataset.group = group;
		view.el.hidden = true;
		view.edit.hidden = true;
		view.el.appendChild( view.list );
		view.el.appendChild( view.edit );
		CO.views[group] = view;

		drawLooks( group );

		CO.body.appendChild( view.el );

		return view;
	};

	// The component of a group by its word, and whether a style of it is one the editor can open: the base style, one of the schema and one the draft has
	const editable = function( group, component, look ) {

		// The page has one component, with the base style and the styles the draft has
		if( group === 'page' )
			return component === PAGE_STYLE.component && ( look === 'regular' || L.draft.page?.looks[component]?.[look] !== undefined ) ? PAGE_STYLE : null;

		const held = componentOf( group, component );

		if( held === undefined )
			return null;

		// An addition is a word of the component that is none of its looks
		if( isMod( group, component, look ) === true )
			return held;

		return look === 'regular' || held.schema.some( function( one ) { return one.look === look } ) === true || L.draft[group]?.looks[component]?.[look] !== undefined ? held : null;
	};

	// The tabs of the editor of a style, as a strip: the base style has the tokens of its component and the css of its group, any other style the details besides. A tab brings its pane: the others are hidden
	const stripOf = function( editor, active ) {

		const held = editor.owner.count();

		const items = editor.keys.map( function( key ) {
			return { key : key, label : word( 'component/tab/'+ key ), panel : editor.panes[key], badge : key === 'tokens' && held > 0 ? held : undefined };
		} );

		editor.strip = Nino.adminUi.tabs( items, {
			id			: 'theme-lab-editor-'+ editor.group+ '-'+ editor.component+ '-'+ editor.look,
			label		: word('component/tabs'),
			active	: editor.keys.indexOf( active ) === -1 ? editor.keys[0] : active,
			// The tab is the address's as well: the address names it unless it is the first
			onSelect	: function( key ) {

				CO.tab = key;

				if( router() !== null && CO.edit !== null )
					router().set( 'theme-lab', placed( 'looks', [] ) );
			},
		} );
	};

	/**
	 *	The editor of a style: its tokens, its css and - for a style that is no base style - its details, each in a tab. It is built once, when the style is first opened, and held with what was typed in it: two editors of
	 *	a group are two sets of fields with ids of their own - the id has the component and the word of the style in it
	 *
	 *	@param		{string}		group
	 *	@param		{string}		component					The word of the component
	 *	@param		{string}		look							The word of the style
	 *	@param		{string}		tab								The tab it opens on
	 *
	 *	@return		{Object}
	 */
	const editorOf = function( group, component, look, tab ) {

		const view = viewOf( group );
		const key = component+ '.'+ look;

		if( view.editors[key] !== undefined )
			return view.editors[key];

		const base = look === 'regular';
		const mod = isMod( group, component, look );
		// The editor of an addition is the tab Tokens alone: an addition has no css and no details, and so no strip of tabs
		const keys = mod ? [ SUBS[0] ] : ( base ? SUBS.filter( function( one ) { return one !== 'details' } ) : SUBS );
		const editor = { group : group, component : component, look : look, base : base, mod : mod, keys : keys, owner : mod ? modOwner( group, component, look ) : ( base ? baseOwner( group, component ) : lookOwner( group, component, look ) ), preview : null, el : el( 'div', 'theme-lab-look-editor-one' ), panes : Object.create( null ), strip : null, row : null, had : null };

		editor.el.dataset.component = component;
		editor.el.dataset.look = look;
		editor.el.hidden = true;
		view.editors[key] = editor;
		view.edit.appendChild( editor.el );

		keys.forEach( function( one ) {

			const pane = el( 'div', 'theme-lab-sub' );

			pane.dataset.part = one;
			editor.panes[one] = pane;
			editor.el.appendChild( pane );
		} );

		drawTokens( editor );

		if( base === false && mod === false ) {
			drawLookCss( editor );
			drawDetails( editor );
		}

		if( mod === false )
			stripOf( editor, tab );

		return editor;
	};

	// The editor of the style that is open
	const openEditor = function() {

		return CO.edit === null ? null : ( CO.views[CO.group]?.editors[CO.edit.component+ '.'+ CO.edit.look] ?? null );
	};

	// The editors of the styles that are gone - taken away, or never saved and thrown away with the draft - are dropped with what they hold
	const pruneEditors = function() {

		Object.keys( CO.views ).forEach( function( group ) {

			const view = CO.views[group];

			Object.keys( view.editors ?? {} ).forEach( function( key ) {

				const editor = view.editors[key];

				if( editable( group, editor.component, editor.look ) !== null )
					return;

				if( editor.row !== null ) {
					editor.row.seq++;
					wn.clearTimeout( editor.row.timer );
					pending( editor.row.key, false );
					block( editor.row.key, '' );
				}

				pending( detailsKey( editor ), false );
				block( detailsKey( editor ), '' );
				T.rows = T.rows.filter( function( row ) { return row.owner !== editor.owner } );
				delete T.filters[editor.owner.prefix];
				editor.el.remove();
				delete view.editors[key];
			} );
		} );
	};

	// The name of the pending input of the details of a style
	const detailsKey = function( editor ) {
		return 'looks-details-'+ editor.group+ '-'+ editor.component+ '-'+ editor.look;
	};

	// The tab CSS of the editor of a style that is no base style: the css of its file, held to the rule of the kernel as the css of a part is. A style of the schema the theme has no entry for gets one by the first css that is typed
	const drawLookCss = function( editor ) {

		const group = editor.group;
		const component = editor.component;
		const look = editor.look;
		const stem = group+ '-'+ component+ '-'+ look;
		const css = function() { return lookEntry( group, component, look, false )?.css ?? '' };

		editor.row = cssRow( {
			group			: group,
			id				: 'look-css-'+ stem,
			key				: 'looks-css-'+ stem,
			errorId		: 'theme-lab-look-css-error-'+ stem,
			blocked		: word('looks/css/blocked'),
			label			: word('looks/css'),
			help			: group === 'page' ? word( 'page/css/help', look ) : word('looks/css/help'),
			value			: css(),
			rows			: 12,
			look			: group === 'page' ? look : undefined,
			// The page is no group of the register: the css of its styles is always the lab's to write
			editable	: group === 'page' || P.groups.find( function( one ) { return one.group === group } )?.editable === true,
			working		: function() { return L.working[group]?.looks[component]?.[look]?.css ?? '' },
			take			: function( text ) {

				const entry = lookEntry( group, component, look, text !== '' );

				if( entry === null )
					return;

				entry.css = text;
				lookChanged( group, component, look );
			},
		} );

		editor.panes.css.appendChild( editor.row.field );
		editor.panes.css.appendChild( editor.row.box );
	};

	// How a style came about, as a sentence: a style of the schema the theme has an entry for or has none of, a style the theme took from another place, a style of its own
	const lookSource = function( component, look, held ) {

		if( component !== undefined && component.schema.some( function( one ) { return one.look === look } ) === true )
			return word( held === undefined ? 'looks/details/source/builtin' : 'looks/details/source/custom' );

		return word( held !== undefined && held.source === true ? 'looks/details/source/copy' : 'looks/details/source/own' );
	};

	// What is wrong with a label: the sentence, or '' - the languages that say something are the label, and it has to be one, at most as long as the theme holds, and no markup
	const labelProblem = function( held, locales ) {

		const said = locales.filter( function( locale ) { return held.rows[locale].trim() !== '' } );

		if( said.length === 0 && Object.keys( held.extra ).length === 0 )
			return word('looks/error/label/none');

		// The kernel refuses markup, and a control character as well
		if( locales.some( function( locale ) { return MARKUP.test( held.rows[locale] ) || Array.from( held.rows[locale] ).some( function( letter ) { return letter.charCodeAt( 0 ) < 32 || letter.charCodeAt( 0 ) === 127 } ) } ) )
			return word('details/error/markup');

		if( locales.some( function( locale ) { return bytesOf( held.rows[locale].trim() ) > L.limits.label } ) )
			return word( 'looks/error/label', L.limits.label );

		return '';
	};

	/**
	 *	The tab Details of the editor of a style that is no base style: its word and where it comes from, as they are, and the label in each language and the ground - where the component has some - as fields of the draft.
	 *	A style of the schema the theme has no entry for says that, and has no field: the entry is made by the first token or css of the style
	 *
	 *	@param		{Object}		editor
	 *
	 *	@return		{void}
	 */
	const drawDetails = function( editor ) {

		const pane = editor.panes.details;

		if( pane === undefined )
			return;

		const group = editor.group;
		const look = editor.look;
		const component = componentOf( group, editor.component );
		const held = L.draft[group]?.looks[editor.component]?.[look];
		const stem = group+ '-'+ editor.component+ '-'+ look;

		pane.innerHTML = '';
		editor.had = held !== undefined;
		pending( detailsKey( editor ), false );
		block( detailsKey( editor ), '' );

		pane.appendChild( partLine( word('looks/details/word'), look ) );
		pane.appendChild( partLine( word('looks/details/source'), lookSource( component, look, held ) ) );

		if( held === undefined || component === undefined ) {
			pane.appendChild( Nino.adminUi.hint( word( 'looks/editor/none', look ) ) );
			return;
		}

		const locales = Array.isArray( L.lab.data.locales ) === true && L.lab.data.locales.length > 0 ? L.lab.data.locales.map( String ) : [ '' ];
		const labelled = rowsOf( held.label, locales );

		const drafted = function() {

			const problem = labelProblem( labelled, locales );

			rows.clear();

			if( problem !== '' ) {
				rows.error( locales[0], problem );
				pending( detailsKey( editor ), true );
				block( detailsKey( editor ), word('looks/details/blocked') );
				return;
			}

			pending( detailsKey( editor ), false );
			block( detailsKey( editor ), '' );

			const entry = lookEntry( group, editor.component, look, true );

			if( entry === null )
				return;

			entry.label = storedOf( labelled, locales );
			lookChanged( group, editor.component, look );
		};

		const rows = Nino.adminUi.localeRows( { key : 'theme-lab-look-label-'+ stem, label : word('looks/label'), help : word( 'looks/label/help', L.limits.label ), required : true, locales : locales, values : labelled.rows,
			onChange : function( locale, text ) { labelled.rows[locale] = text; drafted() } } );

		pane.appendChild( rows.el );

		if( component.grounds.length > 0 )
			groundField( editor, pane, component, held, stem );

		if( L.directions.length > 0 )
			directionsField( editor, pane, held, stem );

		// A style of the page can be hidden: the tool that offers the styles of the page - the dialog of a page in the Builder - leaves it out, and the pages that have it keep it
		if( group === 'page' ) {

			const hidden = Nino.adminUi.switchField( { key : 'theme-lab-look-hidden-'+ stem, checked : held.hidden === true, label : word('looks/hidden'), help : word('looks/hidden/help') } );
			const input = hidden.querySelector('input');

			input.id = 'theme-lab-look-hidden-'+ stem;
			input.addEventListener( 'change', function() {

				const entry = lookEntry( group, editor.component, look, true );

				if( entry === null )
					return;

				entry.hidden = input.checked === true;
				lookChanged( group, editor.component, look );
			} );

			pane.appendChild( hidden );
		}
	};

	// The field of the ground in the tab Details of a style: the words the component offers, none, and a ground the file has that the component does not offer
	const groundField = function( editor, pane, component, held, stem ) {

		const group = editor.group;
		const look = editor.look;

		const options = [ { value : '', label : word('looks/ground/none') } ].concat( component.grounds.map( function( one ) { return { value : one.word, label : one.label !== '' ? one.label+ ' ('+ one.word+ ')' : one.word } } ) );

		// A ground the component does not offer stays a choice of its own, so that the field says what the file says
		if( options.some( function( option ) { return option.value === held.ground } ) === false )
			options.push( { value : held.ground, label : held.ground } );

		pane.appendChild( Nino.adminUi.selectField( { key : 'theme-lab-look-ground-'+ stem, label : word('looks/ground'), help : word( group === 'page' ? 'page/ground/help' : 'looks/ground/help' ), options : options, value : held.ground, onChange : function( value ) {

			const entry = lookEntry( group, editor.component, look, true );

			if( entry === null )
				return;

			entry.ground = value;
			lookChanged( group, editor.component, look );
		} } ) );
	};

	// The field of the directions in the tab Details of a style of a component: the words the kernel has, ticked up to three - the others are out of reach while three are ticked - and kept in the order of the list; no tick says none by leaving the key out of the file
	const directionsField = function( editor, pane, held, stem ) {

		const group = editor.group;
		const look = editor.look;
		const options = L.directions.map( function( one ) { return { value : one, label : word( 'direction/'+ one ) } } );

		const limit = function( ticked ) {
			check.controls.forEach( function( input ) { input.disabled = ticked.length >= DIRECTIONS_MOST && ticked.indexOf( input.value ) === -1 } );
		};

		const check = Nino.adminUi.checklist( { key : 'theme-lab-look-directions-'+ stem, label : word('looks/directions'), help : word('looks/directions/help'), note : word('looks/directions/note'), options : options, value : held.directions ?? [], onChange : function( ticked ) {

			limit( ticked );

			const entry = lookEntry( group, editor.component, look, true );

			if( entry === null )
				return;

			entry.directions = ticked;
			lookChanged( group, editor.component, look );
		} } );

		limit( check.value() );
		pane.appendChild( check.el );
	};

	// The editor of a style tells what the draft has of it where the entry of the style came or went: the tab Details has fields where there is an entry
	const saidEntry = function( group, component, look ) {

		const editor = CO.views[group]?.editors[component+ '.'+ look];

		if( editor === undefined || editor.base === true || editor.mod === true )
			return;

		if( editor.had !== ( L.draft[group]?.looks[component]?.[look] !== undefined ) )
			drawDetails( editor );
	};

	// What every editor says where the draft was thrown away, laid over another theme or saved: the fields are read from the draft anew - the tokens, the css and the details of each style
	const repaintEditors = function() {

		T.rows.forEach( function( row ) { row.paint() } );
		tokenCounts();
		tokenFilters();

		Object.keys( CO.views ).forEach( function( group ) {

			const view = CO.views[group];

			Object.keys( view.editors ?? {} ).forEach( function( key ) {

				const editor = view.editors[key];

				if( editor.base === true || editor.mod === true )
					return;

				if( editor.row !== null && editor.row.timer === null && S.pending[editor.row.key] !== true )
					editor.row.area.value = lookEntry( group, editor.component, editor.look, false )?.css ?? '';

				drawDetails( editor );
			} );

			badges( group );
		} );

		retitle();
	};

	/**
	 *	The view of the page: the list of its styles - the base style alone - and the editor of the base style, whose tabs are the tokens of the page under their headings and the theme.css of the working theme.
	 *	It is built with the area, as the fields of the css hold what was typed and the hooks of the draft belong to the screen
	 *
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{Object}
	 */
	const pageView = function( lab ) {

		const view = { group : 'page', name : word('components/page'), el : el( 'div', 'theme-lab-component-view' ), list : el( 'div', 'theme-lab-looks-view' ), edit : el( 'div', 'theme-lab-look-editor' ), editors : Object.create( null ), tables : Object.create( null ), waited : null, cssHost : undefined };

		view.el.dataset.group = 'page';
		view.el.hidden = true;
		view.edit.hidden = true;
		view.el.appendChild( view.list );
		view.el.appendChild( view.edit );

		const editor = { group : 'page', component : PAGE_STYLE.component, look : 'regular', base : true, keys : PAGE_SUBS, owner : baseOwner( 'page' ), el : el( 'div', 'theme-lab-look-editor-one' ), panes : Object.create( null ), strip : null, row : null, had : null };

		editor.el.dataset.component = PAGE_STYLE.component;
		editor.el.dataset.look = 'regular';
		editor.el.hidden = true;
		view.editors[PAGE_STYLE.component+ '.regular'] = editor;
		view.edit.appendChild( editor.el );

		PAGE_SUBS.forEach( function( key ) {

			const pane = el( 'div', 'theme-lab-sub' );

			pane.dataset.part = key;
			editor.panes[key] = pane;
			editor.el.appendChild( pane );
		} );

		renderPage( editor.panes.tokens, lab );
		renderCss( editor.panes.css, lab );
		stripOf( editor, PAGE_SUBS[0] );

		CO.views.page = view;
		CO.body.appendChild( view.el );
		drawLooks( 'page' );

		return view;
	};

	// The preview shows the demo of the group that is open, where it has one - and the page it showed before is the one it goes back to, unless the hand has chosen another page since
	const jump = function( group, options ) {

		const demo = 'demo:'+ group;

		CO.before = S.page;
		CO.jumped = '';

		if( group === 'page' || S.page === demo || ( S.data.demos ?? [] ).some( function( one ) { return one.key === group } ) === false )
			return;

		S.page = demo;
		S.view.tools.setPage( demo );
		CO.jumped = demo;

		if( options.initial !== true )
			S.loop.reload();
	};

	const unjump = function() {

		if( CO.jumped !== '' && S.page === CO.jumped && S.view !== null ) {
			S.page = CO.before;
			S.view.tools.setPage( CO.before );
			S.loop.reload();
		}

		CO.jumped = '';
	};

	/**
	 *	The level under the area for the group that is open: the way back, the name and the key, and with them what belongs to the level - for the list of the styles of a group the menu Part, for the editor of a
	 *	style its tabs, for the page its tabs. It is built anew where something it says changed
	 *
	 *	@param		{string}		group
	 *	@param		{Object}		options					{ focus } - the focus goes to the name where the hand opened the level
	 *
	 *	@return		{void}
	 */
	const levelOf = function( group, options ) {

		if( S.view === null )
			return;

		const view = CO.views[group];
		const where = router();
		const leave = function( close ) {
			return function() {

				close();

				if( where !== null )
					where.go( 'theme-lab', placed( 'looks', [] ) );
			};
		};

		if( CO.edit !== null ) {

			const component = editable( group, CO.edit.component, CO.edit.look );
			const name = component === null || component.label === '' ? CO.edit.component : component.label;

			CO.level = under( {
				title	: name+ ' \u00b7 '+ lookName( group, CO.edit.component, CO.edit.look ),
				code	: group,
				back	: {
					to			: view.name,
					href		: where === null ? undefined : where.href( 'theme-lab', [ 'looks', group ] ),
					onClick	: leave( function() { closeLook( { focus : true } ) } ),
				},
				strip	: openEditor().strip,
				focus	: options.focus === true,
			} );

			return;
		}

		CO.level = under( {
			title	: view.name,
			code	: group,
			back	: {
				to			: word('area/looks'),
				href		: where === null ? undefined : where.href( 'theme-lab', [ 'looks' ] ),
				onClick	: leave( function() { closeComponent( { focus : true } ) } ),
			},
			// A group has its menu Part, the page none
			icons	: group === 'page' ? undefined : [ partMenu( group ) ],
			focus	: options.focus === true,
		} );
	};

	/**
	 *	A group is open: its view takes the place of the table, the preview shows its demo, the context bar and the strip of the level are those of the group - the list of its styles, or the editor of the style the
	 *	target names - and the tab is the one asked for
	 *
	 *	@param		{string}		group						The key of a group of the answer, or 'page'
	 *	@param		{string}		tab
	 *	@param		{Object}		options					{ initial, focus } - initial where the screen is being drawn (the preview is loaded at its end), focus where the hand opened it
	 *	@param		{Object|null}	[target]				{ component, look } of the style whose editor is open; none for the list of the styles. The page has the one editor of its base style
	 *
	 *	@return		{void}
	 */
	const openComponent = function( group, tab, options, target = null ) {

		const entering = CO.group !== group;

		if( entering === true ) {

			if( CO.group !== '' )
				closeComponent( { keep : true } );

			CO.group = group;
			CO.list.hidden = true;
			viewOf( group ).el.hidden = false;

			if( S.view !== null )
				jump( group, options );
		}

		const view = CO.views[group];
		const was = CO.edit;

		CO.edit = target;

		if( target === null ) {

			view.edit.hidden = true;
			view.list.hidden = false;

			// What the editor of a style showed in the preview is not shown any more, and the list says what waits for the draft
			if( was !== null )
				hideLooks( group );

			drawLooks( group );
		} else {

			view.list.hidden = true;
			view.edit.hidden = false;

			const editor = editorOf( group, target.component, target.look, tab );
			const shown = editor.keys.indexOf( tab ) === -1 ? editor.keys[0] : tab;

			CO.tab = shown;

			// The editor that was open is put away and this one shown: the preview shows its style, and a base style has the field of the css of its group
			if( was === null || stable( was ) !== stable( target ) ) {

				Object.keys( view.editors ).forEach( function( key ) { view.editors[key].el.hidden = view.editors[key] !== editor } );

				// The css of the page is its own field, and the preview keeps the page it shows
				if( editor.base === true && group !== 'page' )
					mountCss( editor );

				if( editor.strip !== null )
					editor.strip.select( shown );

				if( editor.mod === true ) {

					// The preview shows no style for an addition: the elements of its component carry its class
					if( Object.keys( L.shown[group] ?? {} ).length > 0 )
						showLook( group, '', '' );

					showMod( group, target.component, target.look );
				} else if( group !== 'page' ) {
					hideMod();
					showLook( group, target.component, target.look );
				}
			} else if( editor.strip !== null )
				editor.strip.select( shown );
		}

		if( S.view !== null && ( entering === true || stable( was ) !== stable( target ) ) ) {
			levelOf( group, options );
			layout();
		}

		// The preview draws the page in the style whose editor is open - the base style as regular - and each page in its own choice where none is
		if( group === 'page' )
			lookShown( target === null ? '' : target.look );
	};

	/**
	 *	The editor of a style is open: the group is open with it, its tokens and css as they are, and the preview shows the style
	 *
	 *	@param		{string}		group
	 *	@param		{string}		component					The word of the component
	 *	@param		{string}		look							The word of the style
	 *	@param		{Object}		options					As openComponent() takes them
	 *	@param		{string}		[tab]
	 *
	 *	@return		{void}
	 */
	const openLook = function( group, component, look, options, tab = SUBS[0] ) {
		openComponent( group, tab, options, { component : component, look : look } );
	};

	// The editor of a style is left: the list of the styles of its group is back, with the focus on the row of the style that was left
	const closeLook = function( options ) {

		const left = CO.edit;

		if( left === null )
			return;

		CO.views[CO.group].refocus = options.focus === true ? left : undefined;
		openComponent( CO.group, SUBS[0], {}, null );
	};

	/**
	 *	The group that is open is left: the table is back, the preview shows the page it showed before - where the hand has not chosen another - and the looks it was asked to show are not shown any more
	 *
	 *	@param		{Object}		[options]				{ keep, focus } - keep where another group is opened at once, focus where the focus goes to the row of the group that was left
	 *
	 *	@return		{void}
	 */
	const closeComponent = function( options ) {

		const group = CO.group;

		options = options ?? {};

		if( group === '' )
			return;

		CO.views[group].el.hidden = true;
		CO.group = '';
		CO.edit = null;
		hideLooks( group );
		lookShown( '' );
		unjump();

		if( CO.level !== null ) {
			CO.level.leave();
			CO.level = null;
		}

		if( options.keep === true )
			return;

		CO.list.hidden = false;
		drawList();
		layout();

		if( options.focus === true )
			CO.table.focusRow( group );
	};

	// The fields of css of the editors of the styles that are no base styles
	const cssRows = function() {

		const rows = [];

		Object.keys( CO.views ).forEach( function( group ) {
			Object.keys( CO.views[group].editors ?? {} ).forEach( function( key ) {
				if( CO.views[group].editors[key].row !== null )
					rows.push( CO.views[group].editors[key].row );
			} );
		} );

		return rows;
	};

	// The draft changed under the editors - thrown away, laid over another theme, saved, a style taken away: an editor of a style that is gone is dropped, the others are read from the draft anew, and the style an editor shows
	// that has gone from the draft has the list of the styles of the group back
	const checkEdit = function() {

		const open = CO.edit;

		modsBlocked();
		pruneEditors();
		repaintEditors();

		if( open === null )
			return;

		if( editable( CO.group, open.component, open.look ) !== null )
			return;

		closeLook( {} );

		if( router() !== null )
			router().set( 'theme-lab', placed( 'looks', [] ) );
	};

	// What an address says of the area: no group is the table, the page or a group of the answer is open. The page is a group like the others, with the one style that is its base style (its component word is page);
	// a group is the list of its styles - or, where the address goes on to a component, a style and a tab, the editor of that style. The address of an earlier lab that names a tab of a group (the group
	// was a view of four tabs) is the list of its styles as well
	const showComponent = function( rest, options ) {

		const group = rest[0] ?? '';

		if( group !== 'page' && ( group === '' || componentList().some( function( one ) { return one.group === group } ) === false ) ) {
			closeComponent( options );
			return;
		}

		if( rest.length >= 3 && editable( group, rest[1], rest[2] ) !== null ) {
			// The base style of the page has the tabs Tokens and CSS (its css is the theme.css); a style of the page has those of a style of a component
			openLook( group, rest[1], rest[2], options ?? {}, ( group === 'page' && rest[2] === 'regular' ? PAGE_SUBS : SUBS ).indexOf( rest[3] ) !== -1 ? rest[3] : SUBS[0] );
			return;
		}

		openComponent( group, SUBS[0], options ?? {} );
	};

	// A row of the table is pressed: the group is open, and the address says so
	const openByHand = function( group ) {

		const where = router();

		showComponent( [ group ], { focus : true } );

		if( where !== null )
			where.go( 'theme-lab', placed( 'looks', [] ) );
	};

	/**
	 *	The area: over the whole width the table of the page and the groups - the search and a row for each with what it has and what is set - and, where a row was opened, the view of that row beside the preview.
	 *	The tokens, the looks and the parts are drawn for all the groups in the models of the screen; a view is built when it is opened, the view of the page is built here
	 *
	 *	@param		{Element}		body
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const renderComponents = function( body, lab ) {

		initTokens( lab );
		initLooks( lab );
		initParts( lab );

		CO.lab = lab;
		CO.body = body;
		CO.views = Object.create( null );
		CO.group = '';
		CO.edit = null;
		CO.tab = SUBS[0];
		CO.held = {};
		CO.before = '';
		CO.jumped = '';
		CO.level = null;
		CO.stale = false;
		CO.table = null;
		CO.list = el( 'div', 'theme-lab-components-list' );
		CO.note = el( 'p', 'nino-admin-hint theme-lab-components-draft', word('components/draft') );
		CO.note.hidden = true;

		const mount = el( 'div', 'theme-lab-components-rows' );

		CO.list.appendChild( CO.note );
		CO.list.appendChild( mount );
		body.appendChild( CO.list );
		CO.views.page = pageView( lab );

		// The sort is off in every column: the row Page stands first, whatever a head was pressed
		CO.table = Nino.adminUi.directory( {
			mount		: mount,
			rows		: tableRows(),
			rowKey	: 'key',
			columns	: [
				{ key : 'name', label : word('components/col/name'), primary : true, sortable : false, render : nameCell },
				{ key : 'looks', label : word('components/col/looks'), sortable : false },
				{ key : 'tokens', label : word('components/col/tokens'), sortable : false },
			],
			labels		: { search : word('components/search'), empty : word('components/nomatch'), noMatch : word('components/nomatch') },
			// The key is read by the search besides what the cells say: a group is found by its word as well
			searchText	: function( row ) { return row.key },
			views			: Nino.admin['theme-lab'].views( 'theme-lab-components', componentTile ),
			state			: CO.held,
			onState		: function( state ) {

				CO.held = state;
				draftNote();
			},
			onOpen		: function( row ) { openByHand( row.key ) },
		} );

		draftNote();

		// Import and Import from a theme in the bar open the look pool and the dialog of the themes over the lab; the pool is given the lab and reads nothing until it is opened
		if( typeof lookPool() === 'object' ) {

			lookPool().attach( lab );
			lab.onLead( 'import', importLooks, 'looks' );
		}

		lab.onLead( 'take', function() { takeDialog( scopeOf() ) }, 'looks' );
	};

	// The group the dialog of the themes offers first: the one that is open, none for the page and over the table. The window of the looks has the page chosen over the view of the page
	const scopeOf = function() {
		return CO.group === 'page' ? '' : CO.group;
	};

	// The look pool of the lab (admin-pool.js, loaded after this file): the object is there once the page is, and a page that has not loaded it has no Import in this area
	const lookPool = function() {
		return Nino.admin['theme-lab'].lookpool;
	};

	// Import in the bar of the area Styles: the window of the looks, over the table and over the view of a group - which has its group chosen in it, the page included. Where something was imported the lab is read anew
	// and the focus is on the button that opened the window
	const importLooks = function() {

		lookPool().open( CO.lab.lead('import'), function( imported ) {

			if( imported === true ) {
				CO.focus = 'import';
				S.panel.reload();
			}
		}, { category : CO.group } );
	};

	// The area is the one that is shown: Import and Import from a theme are there, and the focus is on Import where the window of the looks was closed after an import (the lab was read anew)
	const showImport = function() {

		const button = CO.lab === null ? null : CO.lab.lead('import');
		const take = CO.lab === null ? null : CO.lab.lead('take');

		if( take !== null )
			take.hidden = false;

		draftNote();

		if( button === null )
			return;

		button.hidden = false;

		if( CO.focus === 'import' ) {
			button.focus();
			CO.focus = '';
		}
	};

	// Another area is the one that is shown: Import is Blocks' there, Import from a theme is nobody's, and the window of the looks is closed
	const hideImport = function() {

		const button = CO.lab === null ? null : CO.lab.lead('import');
		const take = CO.lab === null ? null : CO.lab.lead('take');

		CO.focus = '';

		if( button !== null )
			button.hidden = true;

		if( take !== null )
			take.hidden = true;

		if( typeof lookPool() === 'object' )
			lookPool().close();
	};

	// --- taking from a theme ----------------------------------------------------------------------------------------

	// What the build says of the part that was taken, as a sentence that goes behind the one that says it is taken: it rests (its feature is off, or its contract is not met), or values are left out
	const partRest = function( part ) {

		if( part === null || typeof part !== 'object' || part.word === 'applies' )
			return '';

		if( part.word === 'absent' )
			return word('take/rests/absent');

		if( part.word === 'rests' )
			return part.why === 'version' ? word( 'take/rests/version', part.contract, part.have ) : word('take/rests/feature');

		return counted( 'take/dropped', part.dropped.length, part.dropped.map( function( one ) { return one.token+ ' = '+ one.value } ).join(', ') );
	};

	// The sentence of a part or a look that is taken
	const takenText = function( response, chosen ) {

		const taken = response.taken;
		const from = taken.source.name !== '' ? taken.source.name : taken.source.key;
		const said = taken.component === '' ? word( 'take/taken/part', chosen.groupLabel, from ) : word( 'take/taken/look', taken.component+ '.'+ taken.look, from );

		return [ said, response.hard === true ? word('take/taken/state') : '', partRest( response.part ?? null ) ].filter( function( text ) { return text !== '' } ).join(' ');
	};

	// The request that takes: the screen names the source by its kind and key and what is taken by its words - the group and, for a look, its component and word - and never a path
	const takeSend = function( chosen, how, ticks, on ) {

		const hard = chosen.component === '';
		const hardTools = typeof Nino.admin.theme === 'object' && Nino.admin.theme !== null && typeof Nino.admin.theme.hard === 'object' ? Nino.admin.theme.hard : null;
		const asked = { stamp : S.stamp, kind : chosen.kind, key : chosen.key, group : chosen.group, component : chosen.component, look : chosen.look, hard : hard, maintenance : ticks.maintenance === true, how : how };

		writing( S.panel, 'take', asked, function( status, response ) {

			if( status === 200 ) {

				stored( response );

				if( hard === true && hardTools !== null )
					hardTools.tell( response.mode );

				Nino.adminUi.say( takenText( response, chosen ) );
				on.ok();
				return;
			}

			const told = response !== null && typeof response === 'object';

			if( told === true && hardTools !== null && response.mode !== undefined )
				hardTools.tell( response.mode );

			if( told === true && response.code === 'theme-lab_changed' ) {
				on.moved();
				moved();
				return;
			}

			if( told === true && response.code === 'theme-lab_taken' ) {
				on.taken( response );
				return;
			}

			on.fail( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/take' ) );

			// A change that was refused after it began has saved a state: the screen is read anew
			if( told === true && response.state !== undefined )
				S.panel.reload();
		} );
	};

	// The question before a part is taken: always hard - the state is saved first - with what goes with the part that is replaced, and the tick of the maintenance mode of the panel Theme
	const takePart = function( chosen, mode ) {

		const hardTools = typeof Nino.admin.theme === 'object' && Nino.admin.theme !== null && typeof Nino.admin.theme.hard === 'object' ? Nino.admin.theme.hard : null;
		const notes = [ word('take/part/replaces') ];

		if( chosen.known !== true )
			notes.push( word('take/part/off') );

		if( chosen.mine.length > 0 ) {

			notes.push( word( 'take/part/looks', chosen.mine.join(', ') ) );

			// How many places name the looks that go: what the finder counts, as the removal of a part says it
			if( chosen.named > 0 )
				notes.push( counted( 'take/part/named', chosen.named ) );
		}

		// The additions of the part that goes are named like its looks: the component and the word of the lab
		if( ( chosen.mods ?? [] ).length > 0 )
			notes.push( word( 'take/part/mods', chosen.mods.map( function( one ) { return one.component+ '.'+ ( modText( one.word ) || one.word ) } ).join(', ') ) );

		const said = function( text ) { Nino.adminUi.say( text, { kind : 'error' } ) };

		const send = function( ticks ) {
			takeSend( chosen, '', ticks, { ok : function() {}, moved : function() {}, taken : function() { said( word('take/error') ) }, fail : said } );
		};

		const message = word( 'take/part/message', chosen.groupLabel, chosen.from );

		if( hardTools !== null ) {

			hardTools.dialog( { title : word('take/part/title'), message : message, notes : notes, design : false, mode : mode ?? { may : false }, onYes : send } );
			return;
		}

		Nino.adminUi.confirm( 'destructive', { title : word('take/part/title'), message : message+ ' '+ notes.join(' '), yes : word('take/part/title'), no : Nino.content.getText('/_admin/common/label/cancel'), onChoose : function( yes ) { if( yes === true ) send( {} ) } } );
	};

	// The dialog: the theme to take from, then a part of it or a look of it. What the theme has is asked of the server once it is chosen, and an answer of an earlier choice is dropped
	const takeForm = function( scope, sources ) {

		const kinds = function( kind ) { return word( 'take/kind/'+ kind ) };
		const form = { seq : 0, what : Object.create( null ), mode : null, source : null };
		const holder = el( 'div', 'theme-lab-take-form' );

		const sourceField = Nino.adminUi.selectField( {
			key			: 'source',
			label		: word('take/source'),
			required	: true,
			value		: '',
			options	: [ { value : '', label : word('take/source/choose') } ].concat( sources.map( function( one ) {
				return { value : one.kind+ ':'+ one.key, label : word( 'take/source/option', one.name !== '' ? one.name : one.key, kinds( one.kind ), one.version )+ ( one.original === true ? ' '+ word('take/source/original') : '' ) };
			} ) ),
			onChange	: function( value ) { choose( value ) },
		} );

		const whatField = Nino.adminUi.selectField( { key : 'what', label : word('take/what'), required : true, value : '', options : [ { value : '', label : word('take/what/wait') } ] } );
		const sourceSelect = sourceField.querySelector('select');
		const whatSelect = whatField.querySelector('select');

		// The choice of what is taken: what is of the group that is open first, the parts of the theme before its looks
		const offer = function( options ) {

			whatSelect.innerHTML = '';

			options.forEach( function( option ) {

				const node = dc.createElement('option');

				node.value = option.value;
				node.textContent = option.label;

				// A look the check of the kernel would refuse stays in the list, greyed out with its reason
				node.disabled = option.disabled === true;
				whatSelect.appendChild( node );
			} );

			whatSelect.value = ( options.find( function( option ) { return option.disabled !== true } ) ?? options[0] ).value;
		};

		const choose = function( value ) {

			const seq = ++form.seq;
			const at = value.indexOf(':');

			form.what = Object.create( null );
			form.source = null;
			Nino.adminUi.clearFieldErrors( sourceField );
			offer( [ { value : '', label : word('take/what/wait') } ] );

			if( at === -1 )
				return;

			const kind = value.slice( 0, at );
			const key = value.slice( at + 1 );

			S.panel.call( 'source', { kind : kind, key : key }, function( status, response ) {

				// The choice went on: that answer is about a theme that is not the one chosen
				if( seq !== form.seq )
					return;

				if( status !== 200 || response === null || typeof response !== 'object' || Array.isArray( response.parts ) === false ) {
					Nino.adminUi.fieldError( sourceField, sourceSelect, 'theme-lab-take-error', Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/source' ) );
					return;
				}

				const from = response.source.name !== '' ? response.source.name : response.source.key;
				const parts = [];
				const looks = [];

				form.mode = response.mode ?? null;
				form.source = { kind : kind, key : key };

				response.parts.forEach( function( part ) {

					const group = part.label !== '' ? part.label : part.group;
					const base = { kind : kind, key : key, from : from, group : part.group, groupLabel : group, known : part.known === true, mine : part.mine, mods : part.mods ?? [], named : part.named ?? 0 };

					// The part of the page is the area's of the page, not a part to replace: its styles are offered, and no part of it
					if( part.group !== 'page' ) {
						form.what['part:'+ part.group] = Object.assign( { component : '', look : '' }, base );
						parts.push( { group : part.group, value : 'part:'+ part.group, label : word( 'take/what/part', group )+ ( part.known === true ? '' : ' '+ word('take/what/off') ) } );
					}

					part.looks.forEach( function( look ) {

						const name = look.component+ '.'+ look.look;

						form.what['look:'+ name] = Object.assign( {}, base, { component : look.component, look : look.look } );
						looks.push( { group : part.group, value : 'look:'+ name, label : word( 'take/what/look', name )+ ( look.label !== '' ? ' ('+ look.label+ ')' : '' )+ ( look.taken === true ? ' '+ word('take/what/taken') : '' )+ ( look.refused !== undefined && look.refused !== '' ? ' - '+ word( 'take/what/refused/'+ look.refused ) : '' ), disabled : look.refused !== undefined && look.refused !== '' } );
					} );
				} );

				const own = function( one ) { return scope !== '' && one.group === scope };
				const options = parts.filter( own ).concat( looks.filter( own ), parts.filter( function( one ) { return own( one ) === false } ), looks.filter( function( one ) { return own( one ) === false } ) );

				offer( options.length > 0 ? options : [ { value : '', label : word('take/what/none') } ] );
			} );
		};

		holder.appendChild( sourceField );
		holder.appendChild( whatField );

		Nino.adminUi.formDialog( {
			title		: word('take'),
			message	: word('take/message'),
			submit	: word('take/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			size		: 'form',
			body		: holder,
			onSubmit	: function( values, ctl ) {

				const chosen = form.what[whatSelect.value];

				if( sourceSelect.value === '' || form.source === null || chosen === undefined ) {
					ctl.fail( null, sourceSelect.value === '' ? word('take/source/missing') : word('take/what/missing') );
					return;
				}

				if( chosen.component === '' ) {
					ctl.close();
					takePart( chosen, form.mode );
					return;
				}

				const send = function( how ) {

					takeSend( chosen, how, {}, {
						ok			: function() { ctl.close() },
						moved		: function() { ctl.close() },
						fail		: function( text ) { ctl.fail( null, text ) },
						taken		: function() {

							ctl.idle();

							// The question is about a look of the theme that is lost: replace it, or leave it
							Nino.adminUi.confirm( 'destructive', {
								title		: word('take/look/replace/title'),
								message	: word( 'take/look/replace', chosen.component+ '.'+ chosen.look, chosen.from ),
								yes			: word('take/look/replace/yes'),
								no			: Nino.content.getText('/_admin/common/label/cancel'),
								nested	: true,
								onChoose	: function( yes ) { if( yes === true ) send( 'replace' ) },
							} );
						},
					} );
				};

				send( '' );
			},
		} );
	};

	/**
	 *	Take a part or a look from another theme: the themes there are to take from are asked first, then the dialog is drawn. A draft that stands makes it wait: what is taken is taken into the saved theme
	 *
	 *	@param		{string}		scope						The group that is open: what is of it is offered first ('' over the table and in the page)
	 *
	 *	@return		{void}
	 */
	const takeDialog = function( scope ) {

		if( isDirty() === true ) {
			Nino.adminUi.say( word('take/wait'), { kind : 'info' } );
			return;
		}

		S.panel.call( 'sources', {}, function( status, response ) {

			if( status !== 200 || response === null || typeof response !== 'object' || Array.isArray( response.sources ) === false ) {
				Nino.adminUi.say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/sources' ), { kind : 'error' } );
				return;
			}

			if( response.sources.length === 0 ) {
				Nino.adminUi.say( word('take/none'), { kind : 'info' } );
				return;
			}

			takeForm( scope, response.sources );
		} );
	};

	// --- the area Details -------------------------------------------------------------------------------------------

	// What a version and a licence are, and what a name or a description may not hold: as the kernel reads them, held coarsely - the server decides
	const VERSION = /^\d{1,4}\.\d{1,4}\.\d{1,4}(?:-[A-Za-z0-9.]{1,20})?$/;
	const LICENCE = /^[A-Za-z0-9.+-]{1,32}$/;
	const MARKUP = /[<>]|\[\[/;

	// The pictures the screen draws: a WebP as a data address, and nothing else is put into an img
	const PICTURE = /^data:image\/webp;base64,[A-Za-z0-9+/]+={0,2}$/;

	// What the area holds: the answer it was drawn from, the theme.json of the working theme as a map, the values of the fields, and the parts of the screen
	const D = { lab : null, working : {}, locales : [], name : null, description : null, version : '', licence : '', brand : null, controls : {}, picture : null, show : null };

	// A text or a map of language => text as one row for each language of the site, and what is said in a language the site has not
	const rowsOf = function( value, locales = D.locales ) {

		const rows = {};
		const extra = {};

		locales.forEach( function( locale ) {
			rows[locale] = typeof value === 'string' ? value : ( value !== null && typeof value === 'object' && typeof value[locale] === 'string' ? value[locale] : '' );
		} );

		if( value !== null && typeof value === 'object' )
			Object.keys( value ).forEach( function( locale ) {

				if( locales.indexOf( locale ) === -1 && typeof value[locale] === 'string' )
					extra[locale] = value[locale];
			} );

		return { rows : rows, extra : extra };
	};

	// The rows as the theme stores them: a text where every language says the same and none is said besides, else a map of the languages that say something; null for nothing
	const storedOf = function( held, locales = D.locales ) {

		const said = locales.filter( function( locale ) { return held.rows[locale].trim() !== '' } );

		if( said.length === 0 && Object.keys( held.extra ).length === 0 )
			return null;

		if( Object.keys( held.extra ).length === 0 && said.length === locales.length && said.every( function( locale ) { return held.rows[locale].trim() === held.rows[said[0]].trim() } ) )
			return held.rows[said[0]].trim();

		const map = {};

		said.forEach( function( locale ) { map[locale] = held.rows[locale].trim() } );

		return Object.assign( map, held.extra );
	};

	const sameRows = function( one, other ) {

		return D.locales.every( function( locale ) { return one.rows[locale].trim() === other.rows[locale].trim() } ) && JSON.stringify( one.extra ) === JSON.stringify( other.extra );
	};

	// A map as a text with its keys in one order, so that two maps compare by what they say
	const canon = function( map ) {

		return JSON.stringify( map === null || typeof map !== 'object' ? {} : Object.keys( map ).sort().reduce( function( made, key ) { made[key] = map[key]; return made }, {} ) );
	};

	// What is wrong with the values of the fields: key => the sentence
	const problemsOf = function() {

		const wrong = {};
		const marked = function( held ) { return D.locales.some( function( locale ) { return MARKUP.test( held.rows[locale] ) } ) };

		if( storedOf( D.name ) === null )
			wrong.name = word('details/error/name');
		else if( marked( D.name ) === true )
			wrong.name = word('details/error/markup');

		if( storedOf( D.description ) === null )
			wrong.description = word('details/error/description');
		else if( marked( D.description ) === true )
			wrong.description = word('details/error/markup');

		if( VERSION.test( D.version.trim() ) === false )
			wrong.version = word('details/error/version');

		if( D.licence.trim() !== '' && LICENCE.test( D.licence.trim() ) === false )
			wrong.licence = word('details/error/licence');

		return wrong;
	};

	// The theme.json of the draft: the working theme's, with the details of the fields
	const infoText = function() {

		const next = Object.assign( {}, D.working );
		const set = function( key, value ) {

			if( value === null || value === '' )
				delete next[key];
			else
				next[key] = value;
		};

		set( 'name', storedOf( D.name ) );
		set( 'description', storedOf( D.description ) );
		set( 'version', D.version.trim() );
		set( 'license', D.licence.trim() );
		set( 'brand', D.brand === null || Object.keys( D.brand ).length === 0 ? null : D.brand );

		return JSON.stringify( next, null, '\t' )+ '\n';
	};

	// Whether the fields say what the working theme says
	const infoSame = function() {

		const was = D.working;

		return sameRows( D.name, rowsOf( was.name ) ) && sameRows( D.description, rowsOf( was.description ) ) && D.version.trim() === String( was.version ?? '' ) && D.licence.trim() === String( was.license ?? '' )
			&& canon( D.brand ) === canon( was.brand ?? null );
	};

	// The draft follows the fields: the theme.json with the details, or none where they are the working theme's or where one is wrong - which Save waits for
	const infoDraft = function() {

		const wrong = problemsOf();

		D.problems = wrong;

		if( Object.keys( wrong ).length > 0 ) {
			D.lab.change( 'theme.json', null );
			D.lab.pending( 'details', true );
			D.lab.block( 'details', word('details/blocked') );
			return;
		}

		D.lab.block( 'details', '' );
		D.lab.pending( 'details', false );
		D.lab.change( 'theme.json', infoSame() === true ? null : infoText() );
	};

	// What a field that is wrong says, where the hand leaves it
	const infoSay = function() {

		Object.keys( D.controls ).forEach( function( key ) {

			const entry = D.controls[key];

			Nino.adminUi.clearFieldErrors( entry.field );

			if( D.problems !== undefined && D.problems[key] !== undefined )
				Nino.adminUi.fieldError( entry.field, entry.input, 'theme-lab-details-error-'+ key, D.problems[key] );
		} );
	};

	// The brand as a list of its values, one line each
	const brandLines = function( map, none ) {

		const keys = map === null ? [] : Object.keys( map ).sort();

		if( keys.length === 0 )
			return el( 'p', 'theme-lab-brand-none', none );

		const list = el( 'ul', 'theme-lab-brand-list' );

		keys.forEach( function( key ) { list.appendChild( el( 'li', '', key+ ': '+ map[key] ) ) } );

		return list;
	};

	// The part of the area that says the proposal of the theme and the values of the project, with the two buttons: the values go into the draft by "take" and by nothing else
	const brandSection = function() {

		const box = el( 'div', 'theme-lab-brand' );
		const own = D.lab.data.project !== null && typeof D.lab.data.project === 'object' && Array.isArray( D.lab.data.project ) === false ? D.lab.data.project : {};
		const none = Object.keys( own ).length === 0;

		// Colours and fonts belong to the project, which sets them in the panel Design: the theme brings a suggestion and nothing more, and the way to Design is a link of the router
		const where = router();
		const link = el( 'a', 'theme-lab-brand-design', word('details/brand/design') );

		link.id = 'theme-lab-brand-design';
		link.href = where !== null ? where.href( 'design', [] ) : '#design';

		const draw = function() {

			box.innerHTML = '';

			const note = Nino.adminUi.hint( word('details/brand/note') );

			note.appendChild( dc.createTextNode(' ') );
			note.appendChild( link );
			box.appendChild( note );
			box.appendChild( el( 'h5', 'theme-lab-component-title', word('details/brand/theme') ) );
			box.appendChild( brandLines( D.brand, word('details/brand/theme/none') ) );
			box.appendChild( el( 'h5', 'theme-lab-component-title', word('details/brand/project') ) );
			box.appendChild( brandLines( none === true ? null : own, word('details/brand/project/none') ) );

			const row = el( 'div', 'theme-lab-brand-buttons' );
			const take = Nino.adminUi.button( word('details/brand/take'), function() {

				// The suggestion the theme has with the values of the project laid over it: a key the project sets wins, any other keeps the theme's value
				const keys = Array.isArray( D.lab.data.brandKeys ) ? D.lab.data.brandKeys : null;
				const theme = D.working.brand !== null && typeof D.working.brand === 'object' && Array.isArray( D.working.brand ) === false ? D.working.brand : {};
				const merged = {};

				Object.keys( theme ).filter( function( key ) { return keys === null || keys.indexOf( key ) !== -1 } ).forEach( function( key ) { merged[key] = theme[key] } );
				Object.keys( own ).filter( function( key ) { return keys === null || keys.indexOf( key ) !== -1 } ).forEach( function( key ) { merged[key] = own[key] } );
				D.brand = merged;
				draw();
				infoDraft();
			}, { kind : 'secondary', id : 'theme-lab-brand-take' } );
			const clear = Nino.adminUi.button( word('details/brand/clear'), function() {

				D.brand = null;
				draw();
				infoDraft();
			}, { kind : 'secondary', id : 'theme-lab-brand-clear' } );

			take.disabled = none;
			clear.disabled = D.brand === null || Object.keys( D.brand ).length === 0;
			row.appendChild( take );
			row.appendChild( clear );
			box.appendChild( row );
		};

		draw();
		box.redraw = draw;

		return box;
	};

	// --- the picture of the preview -----------------------------------------------------------------------------------

	// The picture of a theme is the page as a desktop shows it, and what the capture waits for (a page to load, images in view to settle) at most, in milliseconds
	const SHOT = { width : 1280, height : 800, wait : 15000, settle : 5000 };

	// The address of a file or a data address that holds it, read as the browser reads it
	const readData = function( blob ) {

		return new Promise( function( resolve, reject ) {

			const reader = new wn.FileReader();

			reader.onload = function() { resolve( reader.result ) };
			reader.onerror = function() { reject( new Error('read') ) };
			reader.readAsDataURL( blob );
		} );
	};

	// What a url() of a stylesheet or of a style attribute is made: the data address of the file, asked once for each address. A file that cannot be had (the host
	// refuses it, or it is of another origin, which the connect-src of the workbench refuses) stays the address it was
	const embedder = function() {

		const held = new Map();

		return function( url, base ) {

			let address = '';

			try {
				address = new wn.URL( url, base ).href;
			} catch( e ) {
				return Promise.resolve( url );
			}

			if( /^data:/i.test( address ) === true )
				return Promise.resolve( address );

			if( held.has( address ) === false )
				held.set( address, wn.fetch( address ).then( function( answer ) { return answer.ok === true ? answer.blob() : null } ).then( function( blob ) { return blob === null ? address : readData( blob ) } ).catch( function() { return address } ) );

			return held.get( address );
		};
	};

	// The css with every url() in it embedded; the addresses are read against the file the css comes from
	const embedCss = function( css, base, embed ) {

		const urls = /url\(\s*(['"]?)([^'")]+)\1\s*\)/g;
		const found = [];

		css.replace( urls, function( whole, quote, url ) { found.push( url ); return whole } );

		return Promise.all( found.map( function( url ) { return embed( url, base ) } ) ).then( function( data ) {

			const by = new Map();

			found.forEach( function( url, at ) { by.set( url, data[at] ) } );

			return css.replace( urls, function( whole, quote, url ) { return 'url("'+ by.get( url )+ '")' } );
		} );
	};

	/**
	 *	The page of the preview as a picture in the browser: a frame of its own, 1280 by 800, loads the address; the page - its css with the fonts and the images that are in view embedded,
	 *	no animation - is made an svg with the page in a foreignObject, which is drawn into a canvas and made a WebP picture (the browser makes a PNG where it has no WebP encoder: the
	 *	server makes the WebP of it).
	 *
	 *	Why a frame of its own and not the one the preview shows: that one is as wide as the width chosen - a narrow window has no box in it at all - and a page chooses its images (srcset,
	 *	sizes) by the width it is laid out at, so only a load at 1280 gives the picture of a desktop; the frame is a box that is not shown (not display:none, which has no boxes to measure),
	 *	out of the way of the page and of a screen reader, and it is removed whatever comes of the capture. The workbench's policy of content refuses a blob: address in an image, so
	 *	the picture is shown from a data address. What an svg picture cannot draw is filled: a frame or a video is a grey box of its size, a canvas is its own pixels, an image of
	 *	another origin an empty box of its size, so that what stands beside them does not move; a url() in a style attribute is embedded like the ones of the stylesheets. :root is
	 *	written as :root, html - the html element of the page is not the root of the picture. vh is the height of the svg, 800.
	 *
	 *	@param		{string}		address				The address of the page, the one the preview shows
	 *
	 *	@return		{Promise}								Resolves { file, address }: the picture as a file and as a data address; rejects where it could not be made
	 */
	const shoot = function( address ) {

		const frame = dc.createElement('iframe');
		let timer = 0;

		frame.className = 'theme-lab-shot';
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'tabindex', '-1' );

		const loaded = new Promise( function( resolve, reject ) {

			// A page of this origin only: it is read into the picture
			try {
				if( new wn.URL( address, wn.location.href ).origin !== wn.location.origin )
					throw new Error('origin');
			} catch( e ) {
				reject( e );
				return;
			}

			frame.addEventListener( 'load', function() { resolve() } );
			frame.addEventListener( 'error', function() { reject( new Error('load') ) } );
			timer = wn.setTimeout( function() { reject( new Error('wait') ) }, SHOT.wait );
			frame.setAttribute( 'src', address );
			dc.body.appendChild( frame );
		} );

		return loaded.then( function() {

			const doc = frame.contentDocument;

			if( !doc || !doc.documentElement || !doc.body )
				throw new Error('page');

			const html = doc.documentElement;
			const fonts = typeof doc.fonts === 'object' && doc.fonts !== null ? doc.fonts.ready : Promise.resolve();

			// An image in view that waits to be loaded (loading="lazy") is loaded: a frame that is not shown is no viewport that the browser scrolls images into
			const inView = function( node ) {

				const box = node.getBoundingClientRect();

				return box.bottom >= 0 && box.top < SHOT.height && box.right >= 0 && box.left < SHOT.width;
			};

			const waits = Array.from( html.querySelectorAll('img') ).filter( function( image ) { return inView( image ) === true } ).map( function( image ) {

				if( image.getAttribute('loading') === 'lazy' )
					image.setAttribute( 'loading', 'eager' );

				return image.complete === true ? Promise.resolve() : new Promise( function( resolve ) {
					image.addEventListener( 'load', function() { resolve() } );
					image.addEventListener( 'error', function() { resolve() } );
				} );
			} );

			return Promise.all( [ fonts, Promise.race( [ Promise.all( waits ), new Promise( function( resolve ) { wn.setTimeout( resolve, SHOT.settle ) } ) ] ) ] ).then( function() { return doc } );
		} ).then( function( doc ) {

			const html = doc.documentElement;
			const view = doc.defaultView;
			const embed = embedder();
			const jobs = [];
			const drop = [];
			const originals = Array.from( html.querySelectorAll('*') );
			const clone = html.cloneNode( true );
			const copies = Array.from( clone.querySelectorAll('*') );

			// The measures are read before anything is written, from the live page
			const seen = originals.map( function( node ) {

				const box = node.getBoundingClientRect();

				return { visible : box.bottom >= 0 && box.top < SHOT.height && box.right >= 0 && box.left < SHOT.width, width : box.width, height : box.height, display : view.getComputedStyle( node ).display };
			} );

			// A box of the size of what the svg cannot draw: the class stays, so that the rules that place it do
			const stand = function( at, tag, fill ) {

				const box = doc.createElement( tag );
				const shown = seen[at].display === 'inline' ? 'inline-block' : seen[at].display;
				const style = [ 'display:'+ shown, 'box-sizing:border-box', 'width:'+ seen[at].width+ 'px', 'height:'+ seen[at].height+ 'px' ];

				if( copies[at].getAttribute('class') !== null )
					box.setAttribute( 'class', copies[at].getAttribute('class') );

				if( fill === true )
					style.push( 'background:#c8c8c8' );

				box.setAttribute( 'style', style.join(';') );

				return box;
			};

			originals.forEach( function( node, at ) {

				const copy = copies[at];
				const tag = node.tagName.toLowerCase();

				if( tag === 'script' || tag === 'style' || tag === 'link' || ( tag === 'source' && node.parentNode !== null && node.parentNode.tagName.toLowerCase() === 'picture' ) ) {
					drop.push( copy );
					return;
				}

				if( tag === 'iframe' || tag === 'video' ) {
					copy.replaceWith( stand( at, 'div', true ) );
					return;
				}

				if( tag === 'canvas' ) {

					let data = '';

					try {
						data = node.toDataURL();
					} catch( e ) {
						data = '';
					}

					// The pixels of a canvas that no origin has tainted; the box of its size where they cannot be read
					if( data === '' )
						copy.replaceWith( stand( at, 'div', false ) );
					else {

						const image = stand( at, 'img', false );

						image.setAttribute( 'src', data );
						image.setAttribute( 'alt', '' );
						copy.replaceWith( image );
					}

					return;
				}

				if( tag === 'img' ) {

					const src = node.currentSrc || node.getAttribute('src') || '';
					let foreign = false;

					try {
						foreign = src !== '' && /^data:/i.test( src ) === false && new wn.URL( src, doc.baseURI ).origin !== wn.location.origin;
					} catch( e ) {
						foreign = true;
					}

					// An image of another origin cannot be had, and the picture would show the sign of a broken one
					if( foreign === true ) {
						copy.replaceWith( stand( at, 'div', false ) );
						return;
					}

					[ 'srcset', 'sizes', 'loading' ].forEach( function( name ) { copy.removeAttribute( name ) } );

					// Only what is in view is embedded: a page of thirty pictures below the fold would be a picture of megabytes
					if( seen[at].visible === true && src !== '' )
						jobs.push( embed( src, doc.baseURI ).then( function( data ) { copy.setAttribute( 'src', data ) } ) );
					else
						copy.removeAttribute('src');

					return;
				}

				const style = copy.getAttribute('style');

				if( seen[at].visible === true && style !== null && style.indexOf('url(') !== -1 )
					jobs.push( embedCss( style, doc.baseURI, embed ).then( function( css ) { copy.setAttribute( 'style', css ) } ) );
			} );

			drop.forEach( function( node ) { node.remove() } );

			// The stylesheets as the page has them, each read against its own address; one of another origin cannot be read and is left out
			const sheets = Array.from( doc.styleSheets ).map( function( sheet ) {

				let css = '';

				try {
					css = Array.from( sheet.cssRules ).map( function( rule ) { return rule.cssText } ).join('\n');
				} catch( e ) {
					css = '';
				}

				return embedCss( css, sheet.href || doc.baseURI, embed );
			} );

			return Promise.all( [ Promise.all( sheets ), Promise.all( jobs ) ] ).then( function( done ) {

				const style = doc.createElement('style');

				style.textContent = done[0].join('\n').replace( /:root\b/g, ':root, html' )+ '\n*,*::before,*::after{animation:none!important;transition:none!important}';

				let head = clone.querySelector('head');

				if( head === null ) {
					head = doc.createElement('head');
					clone.insertBefore( head, clone.firstChild );
				}

				head.appendChild( style );
				clone.setAttribute( 'xmlns', 'http://www.w3.org/1999/xhtml' );
				clone.style.width = SHOT.width+ 'px';

				const xml = new wn.XMLSerializer().serializeToString( clone );

				return '<svg xmlns="http://www.w3.org/2000/svg" width="'+ SHOT.width+ '" height="'+ SHOT.height+ '"><foreignObject x="0" y="0" width="100%" height="100%">'+ xml+ '</foreignObject></svg>';
			} );
		} ).then( function( svg ) {

			const image = new wn.Image();

			image.width = SHOT.width;
			image.height = SHOT.height;

			return new Promise( function( resolve, reject ) {
				image.onload = function() { resolve( image ) };
				image.onerror = function() { reject( new Error('svg') ) };
				image.src = 'data:image/svg+xml;charset=utf-8,'+ encodeURIComponent( svg );
			} );
		} ).then( function( image ) {

			const canvas = dc.createElement('canvas');

			canvas.width = SHOT.width;
			canvas.height = SHOT.height;

			// White under the page: a page with no ground of its own would be transparent, and a WebP keeps that
			const context = canvas.getContext('2d');

			context.fillStyle = '#fff';
			context.fillRect( 0, 0, SHOT.width, SHOT.height );
			context.drawImage( image, 0, 0 );

			// A canvas that an image of another origin tainted refuses its pixels: toBlob() throws or answers null
			return new Promise( function( resolve ) {

				try {
					canvas.toBlob( resolve, 'image/webp', 0.82 );
				} catch( e ) {
					resolve( null );
				}
			} );
		} ).then( function( blob ) {

			if( blob === null || blob === undefined )
				throw new Error('blob');

			return readData( blob ).then( function( data ) {
				return { file : new wn.File( [ blob ], blob.type === 'image/webp' ? 'preview.webp' : 'preview.png', { type : blob.type } ), address : data };
			} );
		} ).then( function( shot ) {

			wn.clearTimeout( timer );
			frame.remove();

			return shot;
		}, function( problem ) {

			wn.clearTimeout( timer );
			frame.remove();

			throw problem;
		} );
	};

	// The picture of the theme: what is there, the picture the browser makes of the preview and the choice of a screenshot - both are sent at once, on the stamp
	const pictureSection = function() {

		const box = el( 'div', 'theme-lab-picture' );
		const holder = el( 'div', 'theme-lab-picture-holder' );

		const show = function( address ) {

			holder.innerHTML = '';

			if( typeof address === 'string' && PICTURE.test( address ) === true ) {

				const image = dc.createElement('img');

				image.src = address;
				image.alt = '';
				holder.appendChild( image );
			} else
				holder.appendChild( el( 'p', 'theme-lab-picture-none', word('details/picture/none') ) );
		};

		// A picture the screen has - a screenshot that was chosen or the one that was made of the preview - is sent at once on the stamp, and the answer is the same for both
		const send = function( file ) {

			D.lab.call( 'picture', { stamp : S.stamp }, function( status, response ) {

				field.clear();

				if( status === 200 && response !== null && typeof response === 'object' && typeof response.stamp === 'string' ) {

					// The theme has the picture and a new stamp: the draft goes on with it
					S.stamp = response.stamp;
					show( response.picture );
					Nino.adminUi.say( word('details/picture/saved') );

					if( isDirty() === true )
						S.loop.schedule();

					return;
				}

				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
					moved();
					return;
				}

				field.error( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/picture' ) );
			}, { file : file } );
		};

		// The field sets no maxBytes: a photo larger than the server takes must reach fitImage(), which scales it down. The place is 800 x 500 because that brings a PNG
		// screenshot with photo content (1280 x 800) to 1.6 - 2.0 MB, measured; no place (null) or 1600 x 1000 leave it over the limit and the file is refused as too large
		const want = { width : 800, height : 500 };
		const hint = Nino.adminUi.uploadHint( { scaled : true } );

		const field = Nino.adminUi.fileField( {
			key			: 'theme-picture',
			label		: word('details/picture'),
			help		: word('details/picture/help'),
			note		: hint === null ? '' : hint.textContent,
			accept	: '.png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp',
			button	: word('details/picture/button'),
			onChange : function( file ) {

				if( file === null )
					return;

				Nino.adminUi.fitImage( file, want, function( sent, rejection ) {

					// The field holds what the hand chose last: an answer for another file is no news, and send() clears the field
					if( field.value() !== file )
						return;

					if( rejection !== null ) {

						// A HEIC is refused with a sentence of its own, which is no server code: said as it stands
						field.error( typeof rejection.error === 'string' ? rejection.error : Nino.adminUi.api.errorText( 0, rejection, '/_admin/theme-lab/error/picture' ) );
						return;
					}

					send( sent );
				} );
			},
		} );

		// The picture is shown before anything is sent: a picture that lacks something is cancelled, and the screenshot is chosen. choiceDialog() and not confirm(), which cannot
		// show a picture and is not asked at all where the policy of a site in development answers it
		const ask = function( shot ) {

			const content = el( 'div', 'theme-lab-picture-dialog-body' );
			const image = dc.createElement('img');

			image.src = shot.address;
			image.alt = '';
			content.appendChild( el( 'p', '', word('details/picture/make/message') ) );
			content.appendChild( image );

			Nino.adminUi.choiceDialog( {
				title			: word('details/picture/make/title'),
				message		: word('details/picture/make/message'),
				content		: content,
				size			: 'wide',
				className	: 'theme-lab-picture-dialog',
				opener		: make,
				choices		: [
					{ value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' },
					{ value : 'save', label : word('details/picture/make/title'), kind : 'primary' },
				],
				onChoose	: function( value ) {

					if( value === 'save' )
						send( shot.file );
				},
			} );
		};

		// The page of the preview is made a picture: the draft is sent first, so that the token of the address is a fresh one, and the frame of the capture loads the address the preview shows
		const made = function() {

			if( isDirty() === true || M.busy === true || S.view === null )
				return;

			const drawn = S.gen;
			const frame = S.view.split.frame;

			const failed = function() {

				M.busy = false;
				sync();

				if( drawn === S.gen )
					field.error( word('details/picture/make/failed') );
			};

			field.clear();
			M.busy = true;
			sync();

			S.loop.flush( function( ok ) {

				if( drawn !== S.gen ) {
					M.busy = false;
					return;
				}

				if( ok !== true ) {
					failed();
					return;
				}

				const capture = function() {

					let address = '';

					try {
						address = frame.contentWindow.location.href;
					} catch( e ) {
						address = '';
					}

					shoot( address ).then( function( shot ) {

						M.busy = false;
						sync();

						if( drawn === S.gen )
							ask( shot );
					}, failed );
				};

				// The preview loads the draft it was sent: the address it shows is the one with the token
				if( frame.getAttribute('aria-busy') === 'true' )
					frame.addEventListener( 'load', capture, { once : true } );
				else
					capture();
			} );
		};

		const make = Nino.adminUi.button( word('details/picture/make'), made, { kind : 'secondary', id : 'theme-lab-picture-make' } );
		const row = el( 'div', 'theme-lab-picture-row' );

		M.button = make;
		M.busy = false;
		sync();
		row.appendChild( field.el );
		row.appendChild( make );

		show( D.lab.data.picture );
		D.show = show;
		box.appendChild( holder );
		box.appendChild( row );

		return box;
	};

	/**
	 *	The area: the name and the description in each language of the site, the version, the licence, the picture and the proposal for the brand
	 *
	 *	@param		{Element}		body
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const renderDetails = function( body, lab ) {

		D.lab = lab;
		D.working = partOf( lab.data.info ) ?? {};
		D.locales = Array.isArray( lab.data.locales ) === true && lab.data.locales.length > 0 ? lab.data.locales.map( String ) : [ '' ];
		D.problems = {};
		D.controls = {};

		const load = function() {

			D.name = rowsOf( D.working.name );
			D.description = rowsOf( D.working.description );
			D.version = String( D.working.version ?? '' );
			D.licence = String( D.working.license ?? '' );
			D.brand = D.working.brand !== null && typeof D.working.brand === 'object' && Array.isArray( D.working.brand ) === false ? Object.assign( {}, D.working.brand ) : null;
		};

		load();

		const words = function( key, held, multiline ) {

			const field = Nino.adminUi.localeRows( { key : 'theme-'+ key, label : word( 'details/'+ key ), help : word( 'details/'+ key+ '/help' ), required : true, locales : D.locales, values : held.rows, multiline : multiline, rows : 3,
				onChange : function( locale, text ) { held.rows[locale] = text; infoDraft() } } );

			D.controls[key] = { field : field.el, input : field.controls[field.locales[0]], rows : field };
			Object.keys( field.controls ).forEach( function( locale ) { field.controls[locale].addEventListener( 'change', infoSay ) } );

			return field.el;
		};

		const text = function( key, label, value, set, example ) {

			const field = Nino.adminUi.textField( { key : 'theme-'+ key, label : label, help : word( 'details/'+ key+ '/help' ), value : value, placeholder : example, maxLength : 40,
				onInput : function( typed ) { set( typed ); infoDraft() } } );

			// The sentence of an error stands after the label: the field has a wrapper of its own, so that the sentences are put and taken where they stand
			const wrap = el( 'div', 'theme-lab-details-field' );

			wrap.appendChild( field );
			D.controls[key] = { field : wrap, input : field.querySelector('input') };
			D.controls[key].input.addEventListener( 'change', infoSay );

			return wrap;
		};

		const brand = brandSection();

		// The key of the working theme stands over its name
		body.appendChild( Nino.adminUi.hint( word( 'details/key', lab.data.theme.key ) ) );
		body.appendChild( words( 'name', D.name, false ) );
		body.appendChild( words( 'description', D.description, true ) );
		body.appendChild( text( 'version', word('details/version'), D.version, function( typed ) { D.version = typed }, '1.0.0' ) );
		body.appendChild( text( 'licence', word('details/licence'), D.licence, function( typed ) { D.licence = typed }, 'MIT' ) );
		body.appendChild( pictureSection() );
		body.appendChild( brand );

		// Save as theme and Download as file: the copy and the file are made of the saved theme, so the buttons wait while a draft stands (sync())
		const share = el( 'div', 'theme-lab-share' );

		[ [ lab.keep, 'details/keep/hint' ], [ lab.file, 'details/file/hint' ] ].forEach( function( one ) {

			const row = el( 'div', 'theme-lab-share-row' );

			row.appendChild( one[0] );
			row.appendChild( Nino.adminUi.hint( word( one[1] ) ) );
			share.appendChild( row );
		} );

		body.appendChild( share );

		lab.onReset( function() {

			load();
			D.problems = {};
			Object.keys( D.name.rows ).forEach( function( locale ) {
				D.controls.name.rows.set( locale, D.name.rows[locale] );
				D.controls.description.rows.set( locale, D.description.rows[locale] );
			} );
			D.controls.version.input.value = D.version;
			D.controls.licence.input.value = D.licence;
			brand.redraw();
			infoSay();
			lab.block( 'details', '' );
			lab.pending( 'details', false );
		} );

		// The draft was laid over a working theme that had moved: a field the hand did not change takes what the other hand wrote, one it changed keeps its text
		lab.onAdopted( function( tokens, answer ) {

			if( typeof answer.info !== 'string' )
				return;

			const had = { name : sameRows( D.name, rowsOf( D.working.name ) ), description : sameRows( D.description, rowsOf( D.working.description ) ), version : D.version.trim() === String( D.working.version ?? '' ),
				licence : D.licence.trim() === String( D.working.license ?? '' ), brand : canon( D.brand ) === canon( D.working.brand ?? null ) };

			if( typeof answer.picture === 'string' && D.show !== null )
				D.show( answer.picture );

			D.working = partOf( answer.info ) ?? D.working;
			D.locales = Array.isArray( answer.locales ) === true && answer.locales.length > 0 ? answer.locales.map( String ) : D.locales;

			if( had.name === true ) {
				D.name = rowsOf( D.working.name );
				Object.keys( D.name.rows ).forEach( function( locale ) { D.controls.name.rows.set( locale, D.name.rows[locale] ) } );
			}

			if( had.description === true ) {
				D.description = rowsOf( D.working.description );
				Object.keys( D.description.rows ).forEach( function( locale ) { D.controls.description.rows.set( locale, D.description.rows[locale] ) } );
			}

			if( had.version === true ) {
				D.version = String( D.working.version ?? '' );
				D.controls.version.input.value = D.version;
			}

			if( had.licence === true ) {
				D.licence = String( D.working.license ?? '' );
				D.controls.licence.input.value = D.licence;
			}

			if( had.brand === true )
				D.brand = D.working.brand !== null && typeof D.working.brand === 'object' && Array.isArray( D.working.brand ) === false ? Object.assign( {}, D.working.brand ) : null;

			brand.redraw();
			infoDraft();
		} );

		lab.onSaved( function( parts, answer ) {

			if( typeof answer.info === 'string' )
				D.working = partOf( answer.info ) ?? D.working;

			lab.pending( 'details', false );
			brand.redraw();
		} );
	};

	// --- save as theme and download as file ---------------------------------------------------------------------------

	// The working theme was changed meanwhile: the screen says so and reads it anew - the answer of every writing request that carries the stamp
	const moved = function() {

		S.gen++;
		Nino.adminUi.say( word('changed'), { kind : 'info' } );
		S.panel.reload();
	};

	// A moment as the workbench writes a date
	const when = function( time ) {
		return Nino.adminUi.dateText( new Date( time * 1000 ) );
	};

	// The name the working theme holds in its theme.json as it was saved last: the one of the first language of the site that has a text, else the one the list gave
	const heldName = function() {

		const info = partOf( S.data.info ?? '' );
		const name = info === null ? undefined : info.name;

		if( typeof name === 'string' && name !== '' )
			return name;

		if( name !== null && typeof name === 'object' ) {

			const locales = Array.isArray( S.data.locales ) === true ? S.data.locales : [];
			const found = locales.map( function( locale ) { return name[locale] } ).concat( Object.values( name ) ).find( function( text ) { return typeof text === 'string' && text !== '' } );

			if( found !== undefined )
				return found;
		}

		return S.data.theme.name !== '' ? S.data.theme.name : S.data.theme.key;
	};

	/**
	 *	Keep the working theme as a theme of its own: the name is asked for, Theme makes the key of it. A key that is taken is a question - replace it, or give another name
	 *
	 *	@return		{void}
	 */
	const keep = function() {

		const taken = function( response ) {

			const theme = response.taken !== null && typeof response.taken === 'object' ? response.taken : {};
			const version = typeof theme.version === 'string' && theme.version !== '' ? theme.version : word('keep/unknown');

			return word( 'keep/exists', theme.key ?? '', version, theme.time > 0 ? when( theme.time ) : word('keep/unknown') );
		};

		Nino.adminUi.formDialog( {
			title		: word('keep/title'),
			message	: word('keep/message'),
			submit	: word('keep/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			fields	: [ { key : 'name', type : 'text', label : word('keep/name'), required : true, maxLength : 120, value : heldName() } ],
			onSubmit	: function( values, ctl ) {

				const send = function( how ) {

					writing( S.panel, 'keep', { stamp : S.stamp, name : values.name, how : how }, function( status, response ) {

						if( status === 200 ) {
							ctl.close();
							Nino.adminUi.say( response.key !== response.asked && response.replaced !== true ? word( 'keep/kept-as', response.asked, response.key ) : word( response.replaced === true ? 'keep/replaced' : 'keep/kept', response.key ) );
							return;
						}

						if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
							ctl.close();
							moved();
							return;
						}

						if( response !== null && typeof response === 'object' && response.code === 'theme-lab_exists' ) {

							ctl.idle();

							// The question is about a theme that is lost: replace it, or give another name
							Nino.adminUi.confirm( 'destructive', {
								title		: word('keep/replace/title'),
								message	: taken( response ),
								yes			: word('keep/replace'),
								no			: word('keep/other'),
								nested	: true,
								onChoose	: function( yes ) {

									if( yes === true )
										send( 'replace' );
									else
										ctl.fail( 'name', word( 'keep/taken', response.taken.key ) );
								},
							} );
							return;
						}

						ctl.fail( response !== null && typeof response === 'object' && response.field === 'name' ? 'name' : null, Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/keep' ) );
					} );
				};

				send( '' );
			},
		} );
	};

	// A request that writes into the working theme and carries its stamp: it is counted while it is out, and not counted when the screen was drawn anew meanwhile
	const writing = function( panel, action, payload, done, extra ) {

		const drawn = S.gen;

		S.writes++;

		panel.call( action, payload, function() {

			if( drawn === S.gen && S.writes > 0 )
				S.writes--;

			done.apply( null, arguments );
		}, extra );
	};

	// The frame a download is posted into, and whether one is on its way
	const F = { downloading : false };

	/**
	 *	Download the working theme as a file: a form post into a hidden frame, so that the browser saves the file the server answers with; a refusal is a json body that loads into the
	 *	frame and is read back and said
	 *
	 *	@return		{void}
	 */
	const download = function() {

		let frame = dc.getElementById('theme-lab-download');

		if( frame === null ) {
			frame = dc.createElement('iframe');
			frame.id = 'theme-lab-download';
			frame.name = 'theme-lab-download';
			frame.hidden = true;
			frame.setAttribute( 'title', word('file') );
			frame.setAttribute( 'tabindex', '-1' );
			frame.addEventListener( 'load', function() { downloaded( frame ) } );
			dc.body.appendChild( frame );
		}

		const fields = { action : 'theme-lab/download', data : JSON.stringify( { stamp : S.stamp } ) };
		const csrf = dc.querySelector( 'input[name="_csrf"]' );

		if( csrf !== null )
			fields._csrf = csrf.value;

		const form = dc.createElement('form');

		form.method = 'post';
		form.action = ( typeof Nino.dir === 'string' ? Nino.dir : '' )+ [ '', '_admin', '' ].join('/');
		form.target = 'theme-lab-download';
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

	// The frame has loaded something: a file that is saved does not load, so it is the refusal of the server, a json body
	const downloaded = function( frame ) {

		if( F.downloading === false || S.view === null )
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

		if( body.code === 'theme-lab_changed' ) {
			moved();
			return;
		}

		S.view.bar.line.error( 0, { code : body.code, params : body.params }, '/_admin/theme-lab/error/download' );
	};

	// --- the screen -------------------------------------------------------------------------------------------------

	// --- saving and throwing away -------------------------------------------------------------------------------------

	/**
	 *	The draft is thrown away: every area says what the working theme says, and the preview is drawn without it
	 *
	 *	@return		{void}
	 */
	const discard = function() {

		S.files = Object.create( null );
		S.hooks.reset.forEach( function( fn ) { fn() } );
		S.pending = Object.create( null );

		if( S.view !== null ) {
			sync();
			S.loop.schedule();
		}
	};

	// The draft is in the working theme: the stamp is the new one, the files of the draft are gone and the areas are told what was stored
	const stored = function( response ) {

		S.stamp = response.stamp;
		S.data.info = typeof response.info === 'string' ? response.info : S.data.info;
		S.files = Object.create( null );
		S.hooks.saved.forEach( function( fn ) { fn( response.parts, response ) } );
		sync();
		S.loop.flush();
	};

	/**
	 *	Save the draft: the files that differ from the working theme are written to it, on the stamp the screen read. The change is soft - no question - and the website has it
	 *	when the answer is in. A working theme that was changed meanwhile is read anew and the screen says so; the draft is gone
	 *
	 *	@param		{Function}	done						done( ok )
	 *
	 *	@return		{void}
	 */
	const save = function( done ) {

		const bar = S.view.bar;

		bar.line.saving();

		const send = function() {

			writing( S.panel, 'save', { stamp : S.stamp, files : S.files }, function( status, response ) {

				if( status === 200 ) {

					stored( response );
					done( true );
					return;
				}

				if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
					moved();
					done( false );
					return;
				}

				bar.line.error( status, response, '/_admin/theme-lab/error/save' );
				done( false );
			} );
		};

		// What the areas have not put in the draft yet is asked for first, one after the other; where one says no the draft is not sent
		const before = function( at ) {

			if( at >= S.hooks.before.length ) {
				send();
				return;
			}

			S.hooks.before[at]( function( ok ) {

				if( ok === true )
					before( at + 1 );
				else
					done( false );
			} );
		};

		before( 0 );
	};

	/**
	 *	A website that is no theme website: the sentence with the way to the conversion in the panel Theme, and nothing to work on
	 *
	 *	@param		{Element}		mount
	 *
	 *	@return		{void}
	 */
	const noTheme = function( mount ) {

		const where = router();
		const head = Nino.adminUi.panelHead( mount );

		// The strip of the areas that an earlier drawing put beside the title has nothing to show
		if( head !== null )
			head.element.querySelectorAll(':scope > .admin-panel-tabs').forEach( function( strip ) { strip.remove() } );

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
			S.data.tokens = response.tokens ?? S.data.tokens;
			S.data.cssSet = response.cssSet ?? [];
			S.data.info = typeof response.info === 'string' ? response.info : S.data.info;
			S.hooks.adopted.forEach( function( fn ) { fn( response.tokens ?? [], response ) } );
			Nino.adminUi.say( word('adopted'), { kind : 'info' } );
			S.loop.flush();
		} );
	};

	/**
	 *	The screen: the head with the title and the strip of the areas, the areas beside the preview, the tools of the preview in the bar over it, and the bar of the draft at the foot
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
		CO.group = '';
		CO.level = null;
		M.button = null;
		M.busy = false;
		S.on = true;
		S.panel = panel;
		S.data = data;
		// A lab that is read once more has no editor open: the preview is asked for no style of the page, whatever editor the lab was left in
		S.look = '';
		S.gen++;
		S.writes = 0;
		S.stamp = data.stamp;
		S.files = Object.create( null );
		S.typing = null;
		S.pending = Object.create( null );
		S.blocks = Object.create( null );
		S.hooks = { frame : [], reset : [], saved : [], before : [], adopted : [], lead : Object.create( null ) };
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
		const named_ = named.panel === 'theme-lab' && namesArea( named.parts ) === true;
		const at = named_ === true ? wanted : { area : S.area, parts : [] };

		S.page = firstPage( list );
		S.area = at.area;
		watch();

		const level = el( 'div', 'theme-lab-level' );

		// Save as theme and Download as file: the area Details places them; the copy and the file are made of the saved theme, so they wait while a draft stands
		const keepButton = Nino.adminUi.button( word('keep'), keep, { kind : 'secondary', id : 'theme-lab-keep' } );
		const fileButton = Nino.adminUi.button( word('file'), download, { kind : 'secondary', id : 'theme-lab-file' } );

		const lab = {
			keep			: keepButton,
			file			: fileButton,
			change		: change,
			isDirty		: isDirty,
			data			: data,
			parts			: at.parts,
			flush			: function() { S.loop.flush() },
			onFrame		: function( fn ) { S.hooks.frame.push( fn ) },
			onReset		: function( fn ) { S.hooks.reset.push( fn ) },
			onSaved		: function( fn ) { S.hooks.saved.push( fn ) },
			onBeforeSave	: function( fn ) { S.hooks.before.push( fn ) },
			pending		: pending,
			block			: block,
			call			: function( action, payload, done, extra ) { if( action === 'picture' ) writing( S.panel, action, payload, done, extra ); else S.panel.call( action, payload, done, extra ) },
			onAdopted	: function( fn ) { S.hooks.adopted.push( fn ) },
			// The buttons at the left of the bar: the area that owns one gets its element (null before the bar is built) and says what a press does
			lead			: function( key ) { return S.view !== null ? ( S.view.bar.buttons[key] ?? null ) : null },
			onLead		: function( key, fn, area ) { S.hooks.lead[key] = S.hooks.lead[key] ?? Object.create( null ); S.hooks.lead[key][area] = fn },
			stamp			: function() { return S.stamp },
			moved			: moved,
			under			: under,
		};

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

				enter( key );

				if( where !== null )
					where.go( 'theme-lab', placed( key, [] ) );
			},
		} );

		const settings = el( 'div', 'theme-lab-settings' );

		items.forEach( function( item ) { settings.appendChild( item.panel ) } );

		// The strip of the areas stands in the head of the pane beside the title, as the panel Design has its tabs; where the pane has no head it stands over the surface
		const head = Nino.adminUi.panelHead( mount );

		if( head !== null )
			head.tabs( strip.el );
		else
			level.appendChild( strip.el );

		const tools = Nino.adminUi.previewTools( {
			icons		: true,
			// The one button that loads the preview once more is the one of the bar over it
			reload	: false,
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
		} );

		// The one bar of the panel: the state of the draft and Save, for every area that writes. The draft is one - the files of every area together - and Save writes all
		const bar = Nino.adminUi.saveBar( {
			id			: 'theme-lab-bar',
			restore	: false,
			// Import from pool opens the pool of the area that is shown - the block pool in Blocks, the look pool in Styles -, and no other area shows it; New block is the area Blocks' alone, beside Import from pool; Import from theme is the area Styles' alone
			lead		: [ 'import', 'make', 'take' ].map( function( key ) {
				return { key : key, label : word( 'bar/'+ key ), onPress : function() { const open = S.hooks.lead[key]?.[S.area]; if( typeof open === 'function' ) open() } };
			} ),
			onSave	: function( done ) {

				save( function( ok ) {

					done( ok );

					// Save is off while the save is under way: where it ended without a write, Save - which is on when the save has ended - has the focus
					if( ok !== true && ( dc.activeElement === null || dc.activeElement === dc.body ) && bar.save.disabled === false )
						bar.save.focus();
				} );
			},
		} );

		const split = Nino.adminUi.split( {
			id			: 'theme-lab-split',
			fill		: true,
			settingsWidth	: 'wide',
			settings	: settings,
			tools		: tools.el,
			// The button of the bar sends the draft once more and loads the page with it: a token that has run out holds no page. The loop reloads the frame through split.reload() as well, which is no press
			onReload	: function() { if( looping === false ) S.loop.flush() },
			preview	: { src : 'about:blank', title : word('preview/title'), width : WIDTHS[S.width] },
		} );

		// The loop calls split.reload() by the property, the button of the bar calls the function it holds: the property tells the two apart
		let looping = false;
		const reloaded = split.reload;

		split.reload = function( src ) {

			looping = true;

			try {
				reloaded( src );
			} finally {
				looping = false;
			}
		};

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

					// A write on the same stamp is out: its answer decides - a refusal of it is the toast and the read of the panel, and the question would be about a draft that is gone
					if( S.writes > 0 || F.downloading === true )
						return;

					// No draft, nothing to overwrite or to give up: the screen reads the theme anew and says so, and asks nothing
					if( isDirty() === false ) {
						moved();
						return;
					}

					// A question that stands while the screen is drawn anew - a save was refused meanwhile and the panel was read a second time - is about a draft that is gone: it does nothing
					const asked = S.gen;

					Nino.adminUi.conflict( {
						message		: word('changed'),
						text			: { reloadMessage : word('changed/reload') },
						onReload	: function() { panel.reload() },
						onOverwrite	: function() {

							if( asked === S.gen )
								adopt( panel, bar );
						},
					} );
					return;
				}

				bar.line.error( status, response, '/_admin/theme-lab/error/preview' );
			},
		} );

		bar.buttons.import.hidden = true;
		bar.buttons.make.hidden = true;
		bar.buttons.take.hidden = true;

		// Leaving the lab with a draft that is not saved is asked about by the shell; Discard is the draft given up
		if( typeof Nino.admin.dirty === 'object' && Nino.admin.dirty !== null )
			Nino.admin.dirty.register( 'theme-lab', bar.entry( { discard : discard } ) );

		S.view = {
			level : level, bar : bar, split : split, tools : tools, strip : strip, context : null, keep : keepButton, file : fileButton,
			mount : mount, row : null, under : null,
		};

		// The areas measure the page the frame has loaded: the draft was sent, the frame loads it, and the values beside the fields are those of that page
		split.frame.addEventListener( 'load', function() {
			S.hooks.frame.forEach( function( fn ) { fn( frameDocument() ) } );
		} );

		level.appendChild( split.el );
		level.appendChild( bar.el );
		mount.appendChild( level );

		// The area the address names has its width: the whole of it, or beside the preview
		enter( at.area );

		// A group the address names is open
		if( at.area === 'looks' )
			showComponent( at.parts, { initial : true } );

		// The address is the one the screen has: a part that was cut or an area that is none is written over
		if( where !== null )
			where.set( 'theme-lab', placed( at.area, at.parts ) );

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
		model : { state : S, areaOf : areaOf, partsOf : partsOf, change : change, isDirty : isDirty, addressOf : addressOf, shows : shows, firstPage : firstPage, save : save, discard : discard, WIDTHS : WIDTHS },

		// What a press on - or + does to a value, what the browser takes for one, and what the frame's measure says: arithmetic on text, with no page
		stepper : { parse : parse, valid : valid, step : step, base : base, overridden : overridden, pixels : pixels, sharable : sharable, defaultOf : defaultOf },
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
			const named_ = namesArea( named.parts );
			const area = named_ === true ? at.area : S.area;
			const rest = named_ === true ? at.parts : [];

			S.on = true;
			enter( area );
			S.view.strip.select( area );

			// The group of the area Styles that the address names: none is the table
			if( area === 'looks' )
				showComponent( rest, {} );

			where.set( 'theme-lab', placed( area, rest ) );
			return;
		}

		asked();
	};

} )(window,document);

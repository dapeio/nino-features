/**
 *	Nino features
 *	admin.js		The panel of the Media feature, "Media", built on the standard directory and the record of the workbench
 *							(docs/admin-ui.md, "Directory and record"): the folders are a directory - searched, in the order the project
 *							keeps them, which a person changes - and a folder is a structure (a list of rows of its own), so it is a view of
 *							its own with its way back; in it the files are a directory of their own, with the upload above them. ONE file is a form -
 *							its title in the working language, its name, the folder it is in - and opens in the record, with an address of its
 *							own. Making a folder and renaming one need a name, so they are dialogs (formDialog()). See Modules\Media\Admin
 *							beside this file.
 *
 *							Three parts, one under the other: the DATA (pure functions that know folders and files and nothing of the screen),
 *							the ACTIONS (what is asked of the server, each ending in a callback with its status and answer) and the SCREEN,
 *							which draws the first with the blocks and calls the second.
 *
 *							The addresses are #media (the folders), #media/media/<folder> (a folder with its files) and
 *							#media/media/<folder>/<file> (a file in the record over its folder): the record has the folder as its prefix, the
 *							file as its entry. An address that names none of these is written over by the one of the screen; a folder or a file
 *							that could be named and is not there is said as well.
 *
 *							A file is sent in one request, and several files one after the other (never in parts): the first refusal stops the
 *							ones that are left, and says so.
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const t = function( key ) { return Nino.content.getText( key ) };
	const w = function( name ) { return t( '/_admin/media/'+ name ) };
	const el = Nino.adminUi.el;

	// The shape of the key of a folder and of the id of a file: the only parts of an address that can name one (Media::KEY_PATTERN, Media::ID_PATTERN)
	const KEY = /^[a-z][a-z0-9-]*$/;
	const ID = /^[a-f0-9]{12}$/;

	// The field of a dialog a refusal of the server belongs to, by its code; where the code names none the first field is the one
	const FIELD = { media_key : 'key', media_long : 'key', media_taken : 'key', media_folders_full : 'key' };

	// --- the data: folders, files, and what is made of them --------------------------------------------------------------------

	const data = {

		/**
		 *	A size in the largest unit that leaves a number of one digit or more, with the unit and the separator of the language of the
		 *	workbench: 1.5 MB, 120 MB, 512 KB
		 *
		 *	@param		{number}	bytes
		 *
		 *	@return		{string}
		 */
		size : function( bytes ) {

			const word = function( name ) { return w( 'unit/'+ name ) };
			const separator = word('separator') || '.';

			for( const [ unit, factor ] of [ [ 'gigabyte', 1073741824 ], [ 'megabyte', 1048576 ], [ 'kilobyte', 1024 ] ] )
				if( bytes >= factor ) {

					const value = bytes / factor;
					const text = value < 10 ? ( Math.round( value * 10 ) / 10 ).toFixed( 1 ).replace( /\.0$/, '' ) : String( Math.round( value ) );

					return text.replace( '.', separator )+ ' '+ word( unit );
				}

			return bytes+ ' '+ word('byte');
		},

		/**
		 *	The day of a time of the server - 'Y-m-d\TH:i:s\Z', UTC
		 *
		 *	@param		{string}	time
		 *
		 *	@return		{string}									'' for none
		 */
		day : function( time ) {
			return typeof time === 'string' && /^\d{4}-\d{2}-\d{2}T/.test( time ) === true ? time.slice( 0, 10 ) : '';
		},

		/**
		 *	What a title says in one language: nothing where it has no words of it. A title is one string for every language until the
		 *	first translation is saved, then a map of the languages
		 *
		 *	@param		{string|Object}	value
		 *	@param		{string}				locale
		 *
		 *	@return		{string}
		 */
		textIn : function( value, locale ) {
			return typeof value === 'string' ? value : ( value !== null && typeof value === 'object' && typeof value[locale] === 'string' ? value[locale] : '' );
		},

		/**
		 *	What names a file where it is listed: its title in the working language, else in the native language, else in any language
		 *	that has words, else its file name
		 *
		 *	@param		{Object}	file
		 *	@param		{string}	locale
		 *	@param		{string}	native
		 *
		 *	@return		{string}
		 */
		shown : function( file, locale, native ) {

			if( typeof file.title === 'string' )
				return file.title !== '' ? file.title : file.name;

			const map = file.title !== null && typeof file.title === 'object' ? file.title : {};
			const first = Object.keys( map ).find( function( code ) { return typeof map[code] === 'string' && map[code] !== '' } );

			return data.textIn( map, locale ) || data.textIn( map, native ) || ( first === undefined ? '' : map[first] ) || file.name;
		},

		/**
		 *	What is wrong with a file before it is sent, as the body of a failed request - { code, params } - so that errorText() says it as
		 *	it says the server's: an extension the project does not take, a file over the largest one. The server stays the authority
		 *	- this spares the wait for a file that cannot work
		 *
		 *	@param		{File}		file
		 *	@param		{Object}	limits				The answer of media/limits
		 *	@param		{string}	[required]		The extension a replacing file has to have
		 *
		 *	@return		{Object|null}
		 */
		problem : function( file, limits, required ) {

			const dot = file.name.lastIndexOf('.');
			const ext = dot < 1 ? '' : file.name.slice( dot + 1 ).toLowerCase();

			if( ext === '' || limits.types.indexOf( ext ) === -1 )
				return { code : 'media_ext', params : [ limits.types.join(', ') ] };

			if( required !== undefined && ext !== required )
				return { code : 'media_ext_changed', params : [ required ] };

			if( limits.maxBytes > 0 && file.size > limits.maxBytes )
				return { code : 'media_size', params : [ data.size( limits.maxBytes ) ] };

			return null;
		},

		/**
		 *	The rows of the directory of the folders
		 *
		 *	@param		{Array}		folders
		 *
		 *	@return		{Array}
		 */
		folderRows : function( folders ) {

			return folders.map( function( folder ) {
				return {
					key		: folder.key,
					name	: folder.name !== '' ? folder.name : folder.key,
					code	: folder.key,
					count	: folder.files.length,
					bytes	: folder.files.reduce( function( sum, file ) { return sum + file.size }, 0 ),
				};
			} );
		},

		/**
		 *	The rows of the directory of the files of one folder, in the order the folder keeps them
		 *
		 *	@param		{Object}	folder
		 *	@param		{string}	locale					The working language
		 *	@param		{string}	native
		 *
		 *	@return		{Array}
		 */
		fileRows : function( folder, locale, native ) {

			return folder.files.map( function( file ) {
				return {
					key			: file.id,
					id			: file.id,
					title		: data.shown( file, locale, native ),
					name		: file.name,
					kind		: file.kind,
					ext			: file.ext,
					size		: file.size,
					day			: data.day( file.modified ),
					url			: file.url,
					folder	: folder.key,
				};
			} );
		},
	};

	// --- the actions: what is asked of the server ------------------------------------------------------------------------------------

	const call = function( action, payload, done, extra ) {
		Nino.adminUi.api.call( 'media/'+ action, payload, done, extra );
	};

	const actions = {
		list			: function( done ) { call( 'list', {}, done ) },
		limits		: function( done ) { call( 'limits', {}, done ) },
		saveFolder	: function( payload, done ) { call( 'folder-save', payload, done ) },
		dropFolder	: function( key, done ) { call( 'folder-delete', { folder : key }, done ) },
		orderFolders: function( order, done ) { call( 'folder-reorder', { order : order }, done ) },
		upload		: function( folder, file, done ) { call( 'upload', { folder : folder }, done, { file : file } ) },
		replace		: function( id, file, done ) { call( 'replace', { id : id }, done, { file : file } ) },
		rename		: function( id, name, done ) { call( 'file-rename', { id : id, name : name }, done ) },
		title			: function( id, locale, title, done ) { call( 'file-title', { id : id, locale : locale, title : title }, done ) },
		move			: function( id, folder, done ) { call( 'file-move', { id : id, folder : folder }, done ) },
		orderFiles	: function( folder, order, done ) { call( 'file-reorder', { folder : folder, order : order }, done ) },
		dropFile		: function( id, done ) { call( 'file-delete', { id : id }, done ) },
	};

	// --- the screen --------------------------------------------------------------------------------------------------------------------

	// What the panel keeps while its views are redrawn: the answer of the server (every folder with its files, and the limits), the folder that is open, the two
	// directories and the record, what the directories show (their state, taken back when they are redrawn), and where a move of the person is going
	const S = {
		folders : [], native : '', limits : { maxBytes : 0, types : [], used : 0, quota : 0, finfo : false, maxFolders : 50, maxFiles : 200, maxKey : 64, maxName : 120, maxTitle : 300 },
		ready : false, loading : false, loaded : '', filesFor : '', moved : false, busy : false,
		list : null, view : null, record : null, upload : null, listState : {}, viewState : {}, failedList : null, failedFolder : null, listShape : '',
	};

	const folderOf = function( key ) {
		return S.folders.find( function( folder ) { return folder.key === key } ) ?? null;
	};

	// A file of one folder, by its id: what the record of the open folder finds
	const fileIn = function( key, id ) {

		const folder = folderOf( key );

		return folder === null ? null : ( folder.files.find( function( file ) { return file.id === id } ) ?? null );
	};

	// The language the workbench edits content in: one for the whole workbench, chosen in its rail
	const work = function() {
		return String( ( Nino.admin.workLocale ?? {} ).current ?? S.native );
	};

	// A sentence with a number in it, in the words for one where the number is 1 and in the others where it is not
	const plural = function( one, many, count, ...params ) {
		return Nino.adminUi.format( w( count === 1 ? one : many ), ...params, count );
	};

	// The folder the address names: its own view (<folder>) or the record of a file in it (<folder>/<file>); '' for the directory
	const addressFolder = function() {

		const at = Nino.admin.router.current();

		if( at.panel !== 'media' || at.parts.length === 0 || Nino.admin.router.wordOf( at.parts, 0 ) !== '' )
			return '';

		return KEY.test( String( at.parts[0] ) ) === true ? String( at.parts[0] ) : '';
	};

	// The address of a folder's view: the folder is a key and the prefix of the record
	const viewParts = function( key ) {
		return key === '' ? [] : [ key ];
	};

	// A move of the person inside the panel: the address is a new entry of the history, and the screen follows it
	const go = function( parts ) {
		S.moved = true;
		Nino.admin.router.go( 'media', parts );
		Nino.admin.media.showCurrent();
	};

	// What an action answers: every folder with its files, and what they take up. The screen is drawn from it
	const take = function( response ) {
		S.folders = Array.isArray( response.folders ) === true ? response.folders : [];
		S.limits.used = typeof response.used === 'number' ? response.used : S.limits.used;
	};

	// The sentence of a refusal at the field it belongs to, where the dialog says it; the failure of a write is the server's and stands in the first field
	const refused = function( ctl, first, status, response, fallback ) {
		ctl.fail( FIELD[ ( response ?? {} ).code ] ?? first, Nino.adminUi.api.errorText( status, response, fallback ) );
	};

	// The place an error of an action that has no field stands: over the folders or over the folder, whichever is on screen
	const placeOf = function() {
		return S.loaded === '' ? S.failedList : S.failedFolder;
	};

	// An error of an action that has no field stands over the directory that is on screen (what the open record asks is said in the record). It is rolled into view and takes
	// the focus where the focus is on nothing: the button that asked went with the rows that were redrawn
	const said = function( status, response, fallback ) {

		const place = placeOf();

		if( place === null )
			return;

		place.innerHTML = '';
		Nino.adminUi.showError( place, status, response, fallback );

		const held = dc.activeElement;

		if( held === null || held === dc.body ) {
			place.tabIndex = -1;
			place.focus( { preventScroll : true } );
		}

		place.scrollIntoView( { block : 'nearest' } );
	};

	/**
	 *	Read the folders and the limits - the limits from media/limits, which names the real size of the largest file (the smaller of the setting and
	 *	what php takes in one request), not the image limit of the workbench - and draw what the address names
	 *
	 *	@param		{Function}	[then]
	 *
	 *	@return		void
	 */
	const load = function( then ) {

		if( S.loading === true )
			return;

		S.loading = true;

		const failed = function( status, response ) {

			S.loading = false;

			const mount = dc.getElementById('media-list');

			return S.list === null ? Nino.adminUi.showError( mount, status, response, '/_admin/media/error/load' ) : S.list.fail( status, response, '/_admin/media/error/load' );
		};

		actions.list( function( status, response ) {

			if( status !== 200 || response === null )
				return failed( status, response );

			actions.limits( function( limitStatus, limits ) {

				if( limitStatus !== 200 || limits === null )
					return failed( limitStatus, limits );

				take( response );
				S.native = typeof response.native === 'string' ? response.native : '';
				S.limits = Object.assign( {}, S.limits, limits, { types : Array.isArray( limits.types ) === true ? limits.types : [] } );
				S.loading = false;
				S.ready = true;

				const want = addressFolder();

				S.loaded = folderOf( want ) === null ? '' : want;

				// What was said of an earlier change is not true of what is read here
				[ S.failedList, S.failedFolder ].forEach( function( place ) { if( place !== null ) place.innerHTML = '' } );

				show();

				if( typeof then === 'function' )
					then();
			} );
		} );
	};

	// What the panel holds is redrawn where it stands: the folders, and the open folder with its files. The address, the level on screen and the record are left as they are -
	// this is what an action does, whether a record is open over the folder or not
	const paint = function() {

		drawList();

		if( S.loaded !== '' )
			drawFolder();
	};

	/**
	 *	What the address says is shown: the folders, or one folder with its files - and a record that the address names opens over it. Nothing is read
	 *
	 *	@return		void
	 */
	const show = function() {

		paint();

		const options = S.moved === true ? {} : { focus : false };

		S.moved = false;
		Nino.adminUi.showLevel( S.loaded === '' ? 'media-list' : 'media-folder', options );

		settle();

		if( S.record !== null )
			S.record.follow();
	};

	// The address is the one of what is on screen: one that names what is shown (the folders, a folder, a file of the folder the record opens over it) stays, any other - a part nobody
	// knows, a folder or a file that is not there, a part too many - is written over by the address of the screen. A part that could name a folder or a file and names none is said; any
	// other is only written over. What a record does with an address of its own - its entry, its directory - is the record's
	const settle = function() {

		const router = Nino.admin.router;
		const at = router.current();

		if( at.panel !== 'media' )
			return;

		const parts = at.parts.map( String );
		const keyed = at.parts.every( function( part, index ) { return router.wordOf( at.parts, index ) === '' } );
		const expected = viewParts( S.loaded );

		// The file the record is about to open over the folder: the record writes its address as it opens
		if( keyed === true && S.loaded !== '' && parts.length === 2 && parts[0] === S.loaded && fileIn( S.loaded, parts[1] ) !== null )
			return;

		// What the screen shows
		if( keyed === true && parts.join('/') === expected.join('/') && wn.location.hash === router.href( 'media', expected ) )
			return;

		const asked = keyed === false ? '' : ( S.loaded === '' && parts.length >= 1 && KEY.test( parts[0] ) === true ? 'folder' : ( S.loaded !== '' && parts.length >= 2 && parts[0] === S.loaded && ID.test( parts[1] ) === true && fileIn( S.loaded, parts[1] ) === null ? 'file' : '' ) );

		router.set( 'media', expected );

		if( asked === 'folder' && S.list !== null )
			S.list.notice( w('error/missing-folder') );

		if( asked === 'file' )
			missingFile();
	};

	// A file the address named and the folder has not: said over the directory that is on screen
	const missingFile = function() {

		const shown = S.loaded === '' ? S.list : S.view;

		if( shown !== null )
			shown.notice( w('error/missing-file') );
	};

	// The address of a file, as a button of the Builder takes it: the path below the website
	const copyAddress = function( url, opener ) {

		Promise.resolve( Nino.clipboard( url ) ).then( function( copied ) {

			if( copied === true )
				return Nino.adminUi.say( w('msg/copied') );

			// A page with no clipboard to write to (http that is no localhost): the address is shown, selected, to be copied with the keyboard
			const line = Nino.adminUi.readLine( { label : w('label/address'), value : url, mono : true } );
			const content = el( 'div' );

			content.appendChild( el( 'p', '', w('msg/copy-by-hand') ) );
			content.appendChild( line );

			Nino.adminUi.choiceDialog( {
				title		: w('label/copy-address'),
				message	: w('msg/copy-by-hand'),
				content	: content,
				size		: 'form',
				opener	: opener,
				choices	: [ { value : 'close', label : t('/_admin/common/label/close'), kind : 'secondary' } ],
				onOpen	: function() {

					const value = line.querySelector('.nino-admin-readline-value');

					if( value === null || typeof dc.createRange !== 'function' || typeof wn.getSelection !== 'function' )
						return;

					const range = dc.createRange();
					const selection = wn.getSelection();

					range.selectNodeContents( value );
					selection.removeAllRanges();
					selection.addRange( range );
				},
				onChoose	: function() {},
			} );
		} );
	};

	// --- the folders ---------------------------------------------------------------------------------------------------------------

	/**
	 *	The dialog of a new folder: its key - what the folder is called in a component, and never changes - and its name
	 *
	 *	@param		{Element}	opener
	 *
	 *	@return		void
	 */
	const addFolder = function( opener ) {

		Nino.adminUi.formDialog( {
			title		: w('label/create'),
			fields	: [
				{ key : 'key', label : w('label/key'), help : w('hint/key'), required : true, maxLength : S.limits.maxKey, autocomplete : 'off' },
				{ key : 'name', label : w('label/name'), help : w('hint/folder-name'), maxLength : 120, autocomplete : 'off' },
			],
			submit	: w('label/create'),
			cancel	: t('/_admin/common/label/cancel'),
			opener	: opener,
			onSubmit	: function( values, ctl ) {

				const key = String( values.key ).trim();

				if( KEY.test( key ) === false )
					return ctl.fail( 'key', Nino.adminUi.api.errorText( 400, { code : 'media_key' }, '/_admin/media/error/save' ) );

				actions.saveFolder( { folder : key, name : String( values.name ).trim(), isNew : true }, function( status, response ) {

					if( status !== 200 || response === null )
						return refused( ctl, 'key', status, response, '/_admin/media/error/save' );

					take( response );
					ctl.close();
					Nino.adminUi.say( w('msg/created') );
					go( viewParts( key ) );
				} );
			},
		} );
	};

	/**
	 *	The dialog of a rename: the name of a folder. Its key, which is what a component calls it, stays
	 *
	 *	@param		{Object}	folder
	 *	@param		{Element}	opener
	 *
	 *	@return		void
	 */
	const renameFolder = function( folder, opener ) {

		Nino.adminUi.formDialog( {
			title		: w('label/rename-folder'),
			message	: folder.key,
			fields	: [ { key : 'name', label : w('label/name'), value : folder.name, required : true, maxLength : 120, autocomplete : 'off' } ],
			submit	: t('/_admin/common/label/save'),
			cancel	: t('/_admin/common/label/cancel'),
			opener	: opener,
			onSubmit	: function( values, ctl ) {

				if( String( values.name ).trim() === folder.name ) {
					ctl.close();
					return;
				}

				actions.saveFolder( { folder : folder.key, name : String( values.name ).trim() }, function( status, response ) {

					if( status !== 200 || response === null )
						return refused( ctl, 'name', status, response, '/_admin/media/error/save' );

					take( response );
					ctl.close();
					paint();
					Nino.adminUi.say( t('/_admin/common/msg/saved') );
				} );
			},
		} );
	};

	/**
	 *	Delete a folder with every file in it: the question says what goes and that the links to the files go with it
	 *
	 *	@param		{Object}		folder
	 *	@param		{Element}		opener
	 *	@param		{Function}	[then]			Called once the folder is gone and the screen is drawn
	 *
	 *	@return		void
	 */
	const removeFolder = function( folder, opener, then ) {

		Nino.adminUi.confirm( 'destructive', {
			title		: w('confirm/delete-folder-title'),
			message	: Nino.adminUi.format( w('confirm/delete-folder'), folder.name !== '' ? folder.name : folder.key ),
			details	: [ plural( 'label/count-one', 'label/count', folder.files.length ) ],
			yes			: w('confirm/delete-folder-title'),
			no			: t('/_admin/common/label/cancel'),
			opener	: opener,
			onChoose	: function( ok ) {

				if( ok !== true )
					return;

				actions.dropFolder( folder.key, function( status, response ) {

					if( status !== 200 || response === null )
						return said( status, response, '/_admin/media/error/delete' );

					const keys = S.folders.map( function( one ) { return one.key } );

					take( response );

					if( typeof then === 'function' )
						then( keys );

					Nino.adminUi.say( t('/_admin/common/msg/deleted') );
				} );
			},
		} );
	};

	// The place of a folder in the order moves by one: saved at once and said as a toast
	const moveFolder = function( key, delta ) {

		const keys = S.folders.map( function( folder ) { return folder.key } );
		const at = keys.indexOf( key );

		if( at === -1 || at + delta < 0 || at + delta >= keys.length )
			return;

		keys.splice( at + delta, 0, keys.splice( at, 1 )[0] );

		actions.orderFolders( keys, function( status, response ) {

			if( status !== 200 || response === null )
				return said( status, response, '/_admin/media/error/save' );

			take( response );
			drawList();
			Nino.adminUi.say( w('msg/ordered') );

			if( S.list !== null )
				S.list.focusRow( key );
		} );
	};

	// The four words of the select that sorts the cards of a directory under 40 rem: the workbench's own, in both languages
	const sortLabels = function() {
		return { sortBy : t('/_admin/common/table/sort-by'), sortNone : t('/_admin/common/table/sort-default'), sortUp : t('/_admin/common/table/sort-up'), sortDown : t('/_admin/common/table/sort-down') };
	};

	const cells = {

		size : function( value ) {
			return el( 'span', '', data.size( value ) );
		},

		// The kind of a file in words, and what it is exactly: "Dokument (PDF)"
		kind : function( value, row ) {
			return el( 'span', '', Nino.adminUi.format( w('label/kind-of'), w( 'kind/'+ value ), String( row.ext ).toUpperCase() ) );
		},
	};

	// The directory of the folders: searched, with the buttons of a row at its end
	const drawList = function() {

		const mount = dc.getElementById('media-list');
		const shape = JSON.stringify( [ S.folders.length === 0 ] );

		// The directory is kept while it is redrawn: its rows are replaced and it stays as the person left it
		if( S.list !== null && S.listShape === shape ) {
			S.list.setRows( data.folderRows( S.folders ), { keep : true } );
			return;
		}

		mount.innerHTML = '';
		S.list = null;
		S.listShape = shape;

		// The place of an error that has no field is in every state of the directory, the empty one too
		S.failedList = el( 'div' );
		S.failedList.setAttribute( 'role', 'alert' );
		mount.appendChild( S.failedList );

		const make = Nino.adminUi.button( w('label/new'), function() { addFolder( make ) }, { kind : 'primary', id : 'media-new' } );

		if( S.folders.length === 0 ) {
			mount.appendChild( Nino.adminUi.emptyState( w('empty/folders'), Nino.adminUi.button( w('label/new'), function() { addFolder( make ) }, { kind : 'primary', id : 'media-new-first' } ) ) );
			return;
		}

		const tableMount = el( 'div' );

		mount.appendChild( tableMount );

		S.list = Nino.adminUi.directory( {
			mount		: tableMount,
			rowKey	: 'key',
			state		: S.listState,
			onState	: function( state ) { S.listState = state },
			labels	: Object.assign( { search : w('label/search-folders'), empty : w('empty/folders'), noMatch : w('empty/nomatch-folders') }, sortLabels() ),
			columns	: [
				{ key : 'name', label : w('label/name'), type : 'string', cell : 'clamp', fill : true, primary : true },
				{ key : 'code', label : w('label/key'), type : 'string', cell : 'clamp', max : '14rem', narrow : 'second' },
				{ key : 'count', label : w('label/file-count'), type : 'integer' },
				{ key : 'bytes', label : w('label/size'), type : 'integer', render : cells.size, narrow : false },
			],
			searchText : function( row ) { return row.code },
			actions	: function( row ) {

				const folder = folderOf( row.key );
				const at = S.folders.indexOf( folder );
				const open = Nino.adminUi.button( w('label/open'), function() { go( viewParts( row.key ) ) }, { small : true, name : Nino.adminUi.format( w('label/open-folder'), row.name ) } );
				const rename = Nino.adminUi.button( w('label/rename'), function( event ) { renameFolder( folder, event.currentTarget ) }, { small : true, name : Nino.adminUi.format( w('label/rename-folder-of'), row.name ) } );
				const buttons = [ open, rename ];

				// A button with no effect is not drawn: the first folder goes no higher, the last no lower
				if( at > 0 )
					buttons.push( Nino.adminUi.iconButton( 'arrow-up', Nino.adminUi.format( w('label/up-of'), row.name ), function() { moveFolder( row.key, -1 ) }, { small : true } ) );

				if( at < S.folders.length - 1 )
					buttons.push( Nino.adminUi.iconButton( 'arrow-down', Nino.adminUi.format( w('label/down-of'), row.name ), function() { moveFolder( row.key, 1 ) }, { small : true } ) );

				const drop = Nino.adminUi.iconButton( 'trash-2', Nino.adminUi.format( w('label/delete-folder-of'), row.name ), function() {

					removeFolder( folder, drop, function( keys ) {
						drawList();

						const around = keys.filter( function( key ) { return key !== row.key } );
						const next = around[ Math.min( keys.indexOf( row.key ), around.length - 1 ) ];

						if( S.list !== null && next !== undefined )
							S.list.focusRow( next );
						else if( S.list === null )
							mount.querySelector('button')?.focus();
					} );
				}, { small : true, danger : true } );

				buttons.push( drop );

				return buttons;
			},
			onOpen	: function( row ) { go( viewParts( row.key ) ) },
		} );

		S.list.setRows( data.folderRows( S.folders ) );

		mount.appendChild( Nino.adminUi.actionBar( { list : true, primary : make } ).el );
	};

	// --- the files of a folder ------------------------------------------------------------------------------------------------------

	// The size of the largest file, the types and what is left of the room, said once as the note that stays at the field of the upload - nobody has to fail an upload to learn them
	const uploadNote = function( folder ) {

		const limits = S.limits;

		return Nino.adminUi.format( w('note/upload'), limits.types.join(', '), data.size( limits.maxBytes ) )+ ' '
			+ w('note/film')+ ' '
			+ Nino.adminUi.format( w('note/room'), data.size( limits.used ), data.size( limits.quota ), folder.files.length, limits.maxFiles );
	};

	/**
	 *	The files one after the other, one request each (every answer holds the whole list, so two in flight would race over what the second one saw, and
	 *	a file is never sent in parts). The first refusal stops the ones that are left and says so, with the name of the file it is about
	 *
	 *	@param		{string}		key							The folder
	 *	@param		{Array}			files
	 *	@param		{Object}		field						The file field of the view
	 *	@param		{Element}		progress				The line that says which file is on its way
	 *
	 *	@return		void
	 */
	const send = function( key, files, field, progress ) {

		let sent = 0;
		const total = files.length;

		S.busy = true;
		field.button.disabled = true;
		field.el.setAttribute( 'aria-busy', 'true' );

		// The field that was busy goes with the block that is redrawn: a refusal and the end of the files leave a field that is free
		const end = function() {

			S.busy = false;
			paint();

			if( sent > 0 )
				Nino.adminUi.say( plural( 'msg/uploaded-one', 'msg/uploaded', sent ) );
		};

		// A refusal is said at the field with the name of the file, and says that the rest was not sent: they would meet the same wall
		const refuse = function( file, text ) {

			const rest = files.length;

			end();

			// paint() drew the field anew: the refusal stands at the field that is on screen
			const shown = S.upload;

			if( shown !== null )
				shown.error( file.name+ ': '+ text+ ( rest > 0 ? ' '+ plural( 'error/rest-one', 'error/rest', rest ) : '' ) );

			if( shown !== null )
				shown.button.focus();
		};

		const next = function() {

			if( files.length === 0 )
				return end();

			const file = files.shift();
			const problem = data.problem( file, S.limits );

			progress.textContent = Nino.adminUi.format( w('msg/uploading'), file.name, total - files.length, total );

			if( problem !== null )
				return refuse( file, Nino.adminUi.api.errorText( 400, problem, '/_admin/media/error/upload' ) );

			actions.upload( key, file, function( status, response ) {

				if( status !== 200 || response === null )
					return refuse( file, Nino.adminUi.api.errorText( status, response, '/_admin/media/error/upload' ) );

				sent++;
				take( response );
				next();
			} );
		};

		next();
	};

	// The upload of the open folder: the limits as a note that stays, the field that takes several files, the line of what is on its way. Where this server cannot look at the bytes of
	// a file there is no upload, and the panel says so - never "then without the check"
	const drawUpload = function( folder ) {

		const pane = el( 'div', 'media-admin-upload' );

		S.upload = null;

		if( S.limits.finfo !== true ) {
			pane.appendChild( Nino.adminUi.notice( Nino.adminUi.api.errorText( 400, { code : 'media_finfo' }, '/_admin/media/error/upload' ) ) );
			return pane;
		}

		const grid = el( 'div', 'nino-admin-fieldgrid' );
		const progress = el( 'p', 'nino-admin-hint' );

		progress.setAttribute( 'role', 'status' );

		// No accept and no maxBytes at the block: it would refuse the first file of several and drop the rest. The picker is narrowed by what the project takes, and what is
		// wrong with a file is said by data.problem() with the words of the server
		const field = Nino.adminUi.fileField( {
			key			: 'upload',
			id			: 'media-choose',
			label		: w('label/upload'),
			help		: w('hint/upload'),
			note		: uploadNote( folder ),
			button	: w('label/choose'),
		} );

		field.input.multiple = true;
		field.input.accept = S.limits.types.map( function( type ) { return '.'+ type } ).join();

		field.input.addEventListener( 'change', function() {

			const files = Array.from( field.input.files ?? [] );

			if( files.length === 0 || S.busy === true )
				return;

			field.clear();

			const held = folderOf( folder.key );

			if( held !== null && held.files.length + files.length > S.limits.maxFiles )
				return field.error( Nino.adminUi.api.errorText( 400, { code : 'media_files_full', params : [ S.limits.maxFiles ] }, '/_admin/media/error/upload' ) );

			send( folder.key, files, field, progress );
		} );

		S.upload = field;
		grid.appendChild( field.el );
		pane.appendChild( grid );
		pane.appendChild( progress );

		return pane;
	};

	// The title of the file in the directory, the file as the record and the buttons of a row name it
	const nameOfRow = function( row ) {
		return row.title !== '' ? row.title : row.name;
	};

	/**
	 *	The dialog of a replacement: other bytes under the same id, extension, name and so address - the way to change a file that breaks no link
	 *
	 *	@param		{Object}		row
	 *	@param		{Element}		opener
	 *	@param		{boolean}		[nested]			Opened over the record of the file
	 *
	 *	@return		void
	 */
	const replaceFile = function( row, opener, nested ) {

		// The picker is narrowed to the extension the file has, and what is wrong with a file is said by the field, in the words of the server where the field has none
		const field = Nino.adminUi.fileField( {
			key			: 'file',
			label		: w('label/file'),
			note		: Nino.adminUi.format( w('note/replace'), String( row.ext ).toUpperCase(), data.size( S.limits.maxBytes ) ),
			accept	: '.'+ row.ext,
			maxBytes	: S.limits.maxBytes,
			required	: true,
		} );
		const body = el( 'div', 'nino-admin-dialog-fields' );

		body.appendChild( field.el );

		Nino.adminUi.formDialog( {
			title		: w('dialog/replace'),
			message	: Nino.adminUi.format( w('msg/replace-of'), row.name ),
			body		: body,
			submit	: w('dialog/replace'),
			cancel	: t('/_admin/common/label/cancel'),
			opener	: opener,
			nested	: nested === true,
			onSubmit	: function( values, ctl ) {

				const file = field.value();
				const problem = file === null ? null : data.problem( file, S.limits, row.ext );

				if( file === null ) {
					field.error( Nino.adminUi.format( t('/_admin/common/error/missing'), w('label/file') ) );
					return ctl.idle();
				}

				if( problem !== null ) {
					field.error( Nino.adminUi.api.errorText( 400, problem, '/_admin/media/error/upload' ) );
					return ctl.idle();
				}

				actions.replace( row.id, file, function( status, response ) {

					if( status !== 200 || response === null ) {
						field.error( Nino.adminUi.api.errorText( status, response, '/_admin/media/error/upload' ) );
						return ctl.idle();
					}

					take( response );
					ctl.close();
					paint();

					if( S.record !== null && S.record.isOpen() === true )
						S.record.redraw( { body : true } );

					Nino.adminUi.say( w('msg/replaced') );

					if( S.view !== null && S.record !== null && S.record.isOpen() === false )
						S.view.focusRow( row.key );
				} );
			},
		} );
	};

	// The place of a file in the order of its folder moves by one: saved at once and said as a toast
	const moveFile = function( row, delta ) {

		const folder = folderOf( row.folder );

		if( folder === null )
			return;

		const ids = folder.files.map( function( file ) { return file.id } );
		const at = ids.indexOf( row.id );

		if( at === -1 || at + delta < 0 || at + delta >= ids.length )
			return;

		ids.splice( at + delta, 0, ids.splice( at, 1 )[0] );

		actions.orderFiles( folder.key, ids, function( status, response ) {

			if( status !== 200 || response === null )
				return said( status, response, '/_admin/media/error/save' );

			take( response );
			paint();
			Nino.adminUi.say( w('msg/ordered') );

			if( S.view !== null )
				S.view.focusRow( row.key );
		} );
	};

	/**
	 *	What deletes a file asks the question - on the open record it is nested - and acts. The question says that links to the address go nowhere afterwards, and which
	 *	way breaks none
	 *
	 *	@param		{Object}		row
	 *	@param		{Element}		opener
	 *	@param		{Function}	done					done( true ) where it went, done( false, { error } ) where it failed, done( null ) where the answer was no
	 *	@param		{boolean}		nested
	 *
	 *	@return		void
	 */
	const removeFile = function( row, opener, done, nested ) {

		Nino.adminUi.confirm( 'destructive', {
			title		: w('confirm/delete-file-title'),
			message	: Nino.adminUi.format( w('confirm/delete-file'), nameOfRow( row ) ),
			details	: [ row.name ],
			yes			: w('confirm/delete-file-title'),
			no			: t('/_admin/common/label/cancel'),
			nested	: nested === true,
			opener	: opener,
			onChoose	: function( ok ) {

				if( ok !== true )
					return done( null );

				actions.dropFile( row.id, function( status, response ) {

					if( status !== 200 || response === null )
						return done( false, { error : Nino.adminUi.api.errorText( status, response, '/_admin/media/error/delete' ), status : status, response : response } );

					take( response );
					paint();
					done( true );
				} );
			},
		} );
	};

	// --- one file in the record: its title, its name and its folder ---------------------------------------------------------

	const input = function( field ) {
		return field.querySelector('input, select');
	};

	/**
	 *	The content of the record of a file: its title in the working language, its name, the folder it is in - and what of it is only read
	 *
	 *	@param		{Object}	row
	 *	@param		{Object}	ctx								The record's: what is put in it is found by save() later
	 *
	 *	@return		{Element}
	 */
	const body = function( row, ctx ) {

		const fields = el( 'div', 'nino-admin-dialog-fields' );
		const file = fileIn( S.loaded, row.key );
		const locale = work();

		if( file === null )
			return fields;

		ctx.title = Nino.adminUi.textField( { key : 'title', label : Nino.adminUi.format( w('label/title-in'), Nino.adminUi.localeName( locale ) ), help : w('hint/title'), value : data.textIn( file.title, locale ), maxLength : S.limits.maxTitle, counter : true } );
		ctx.name = Nino.adminUi.textField( { key : 'name', label : w('label/filename'), help : w('hint/filename'), value : file.name, maxLength : S.limits.maxName, counter : true, required : true } );
		ctx.folder = undefined;
		fields.appendChild( ctx.title );
		fields.appendChild( ctx.name );

		if( S.folders.length > 1 ) {
			ctx.folder = Nino.adminUi.selectField( { key : 'folder', label : w('label/folder'), help : w('hint/folder'), value : S.loaded, options : S.folders.map( function( folder ) { return { value : folder.key, label : folder.name !== '' ? folder.name : folder.key } } ) } );
			fields.appendChild( ctx.folder );
		}

		ctx.lines = el( 'div' );
		drawLines( ctx.lines, file );
		fields.appendChild( ctx.lines );

		return fields;
	};

	// What of a file the record only reads - its address, its kind, its size, the day it changed - drawn into the box the body keeps for it. A save that renamed the file or
	// changed its title draws it anew: the body is not, and what was typed stays
	const drawLines = function( box, file ) {

		box.innerHTML = '';

		[ [ 'label/address', file.url, true ], [ 'label/kind', Nino.adminUi.format( w('label/kind-of'), w( 'kind/'+ file.kind ), file.ext.toUpperCase() ), false ], [ 'label/size', data.size( file.size ), false ], [ 'label/modified', data.day( file.modified ) === '' ? '' : Nino.adminUi.dateText( data.day( file.modified ) ), false ] ]
			.forEach( function( line ) {
				box.appendChild( Nino.adminUi.readLine( { label : w( line[0] ), value : line[1], mono : line[2] } ) );
			} );
	};

	/**
	 *	The question that goes before a rename: the address changes with the name, so a link to the old one goes nowhere
	 *
	 *	@param		{Object}		file
	 *	@param		{string}		name
	 *	@param		{Element}		opener
	 *	@param		{Function}	answered			answered( true | false )
	 *
	 *	@return		void
	 */
	const askRename = function( file, name, opener, answered ) {

		Nino.adminUi.confirm( 'big', {
			title		: w('confirm/rename-title'),
			message	: Nino.adminUi.format( w('confirm/rename'), file.name, name ),
			yes			: w('confirm/rename-title'),
			no			: t('/_admin/common/label/cancel'),
			kind		: 'primary',
			nested	: true,
			visitors	: true,
			opener	: opener,
			onChoose	: answered,
		} );
	};

	// The save of the record: what differs is sent, one request each - the title, the name, then the folder -, and the rows and the directory are brought to what is saved. A rename
	// is asked about first. Where one fails after another went through, the row is the one the server holds at that moment
	const save = function( row, ctx, done ) {

		const file = fileIn( S.loaded, row.key );

		if( file === null )
			return done( false, { error : w('error/missing-file') } );

		const locale = work();
		const values = { title : input( ctx.title ).value.trim(), name : input( ctx.name ).value.trim(), folder : ctx.folder === undefined ? S.loaded : input( ctx.folder ).value };
		const steps = [];
		const rowNow = function() {

			const found = fileIn( S.loaded, row.key );

			return found === null ? row : data.fileRows( folderOf( S.loaded ), locale, S.native ).find( function( each ) { return each.key === row.key } ) ?? row;
		};

		if( values.name === '' )
			return done( false, { error : Nino.adminUi.api.errorText( 400, { code : 'media_name' }, '/_admin/media/error/save' ) } );

		if( values.title !== data.textIn( file.title, locale ) )
			steps.push( function( next ) { actions.title( file.id, locale, values.title, next ) } );

		if( values.name !== file.name )
			steps.push( function( next ) { actions.rename( file.id, values.name, next ) } );

		if( values.folder !== S.loaded )
			steps.push( function( next ) { actions.move( file.id, values.folder, next ) } );

		// What the record reads of the file is what the server holds at that moment
		const reread = function() {

			const kept = fileIn( S.loaded, file.id );

			if( kept !== null && ctx.lines !== undefined && ctx.lines !== null )
				drawLines( ctx.lines, kept );
		};

		const run = function( at, wrote ) {

			if( at >= steps.length ) {

				// The file is in another folder: the record stays on it, and the address - the folder is its prefix - and the screen are the other folder's
				if( values.folder !== S.loaded ) {
					S.loaded = values.folder;
					Nino.admin.router.set( 'media', [ values.folder, file.id ] );
				}

				paint();
				reread();
				return done( true, { row : rowNow() } );
			}

			steps[at]( function( status, response ) {

				if( status !== 200 || response === null ) {

					const error = Nino.adminUi.api.errorText( status, response, '/_admin/media/error/save' );

					if( wrote === false )
						return done( false, { error : error } );

					paint();
					reread();
					return done( false, { error : error, row : rowNow() } );
				}

				take( response );
				run( at + 1, true );
			} );
		};

		// The name is asked about before anything is sent: a Cancel leaves the form as it is
		if( values.name !== file.name )
			return askRename( file, values.name, ctx.bar !== undefined && ctx.bar !== null ? ctx.bar.primary : undefined, function( ok ) {

				if( ok !== true )
					return done( false, { error : '' } );

				run( 0, false );
			} );

		run( 0, false );
	};

	// The directory of the open folder, and the record that opens a file of it - one record for the panel, over the directory that is on screen
	const proxy = {
		rows : function() { return S.view === null ? [] : S.view.rows() },
		reveal : function( key ) { if( S.view !== null ) S.view.reveal( key ) },
		focusRow : function( key ) { if( S.view !== null ) S.view.focusRow( key ) },
	};

	const rowOf = function( id ) {

		const folder = folderOf( S.loaded );

		return folder === null ? null : ( data.fileRows( folder, work(), S.native ).find( function( row ) { return row.key === id } ) ?? null );
	};

	const makeRecord = function() {

		return Nino.adminUi.record( {
			screen	: 'media',
			// The files are under a part of the screen: the folder - #media/media/<folder>/<file>
			prefix	: function() { return viewParts( S.loaded ) },
			directory	: proxy,
			keyOf		: function( row ) { return row.key },
			find		: function( key ) { return rowOf( key ) },
			title		: function( row ) { return nameOfRow( row ) },
			subtitle	: function( row ) { return row.name },
			body		: body,
			save		: save,
			danger	: { label : w('label/delete-file'), run : function( row, opener, done ) { removeFile( row, opener, done, true ) } },
			actions	: [
				{ label : w('label/copy-address'), run : function( row, ctx ) { copyAddress( row.url, ctx.opener ) } },
				{ label : w('label/replace'), hidden : function() { return S.limits.finfo !== true }, run : function( row, ctx ) { replaceFile( row, ctx.opener, true ) } },
			],
			missing	: function( key ) {

				// The record writes the address of the folder; a key that could be a file is said, any other is no file and is only written over
				if( ID.test( key ) === true )
					missingFile();
			},
		} );
	};

	// One folder: its way back, the upload with its limits, the directory of its files and the bar with what is done to the folder
	const drawFolder = function() {

		const folder = folderOf( S.loaded );
		const mount = dc.getElementById('media-folder');

		if( folder === null )
			return;

		// The same folder, redrawn: the rows are replaced, the upload says what is left of the room, and the directory stays as the person left it
		if( S.filesFor === folder.key && S.view !== null && mount.firstChild !== null ) {

			S.view.setRows( data.fileRows( folder, work(), S.native ), { keep : true } );

			if( S.busy === false ) {

				const fresh = drawUpload( folder );

				mount.querySelector('.media-admin-upload')?.replaceWith( fresh );
			}

			const title = mount.querySelector('.nino-admin-contextbar-title');

			if( title !== null )
				title.textContent = title.title = folder.name !== '' ? folder.name : folder.key;

			return;
		}

		if( S.filesFor !== folder.key )
			S.viewState = {};

		S.filesFor = folder.key;
		mount.innerHTML = '';
		S.view = null;

		const view = el( 'div' );
		const context = Nino.adminUi.contextBar( {
			back	: { to : t('/_admin/nav/media'), href : Nino.admin.router.href( 'media', [] ), onClick : function() { go( [] ) } },
			title	: folder.name !== '' ? folder.name : folder.key,
			code	: folder.key,
		} );

		view.appendChild( context );
		Nino.adminUi.localeBadge( work(), context );

		S.failedFolder = el( 'div' );
		S.failedFolder.setAttribute( 'role', 'alert' );
		view.appendChild( S.failedFolder );
		view.appendChild( drawUpload( folder ) );

		const tableMount = el( 'div' );

		view.appendChild( tableMount );

		S.view = Nino.adminUi.directory( {
			mount		: tableMount,
			rowKey	: 'key',
			state		: S.viewState,
			onState	: function( state ) { S.viewState = state },
			labels	: Object.assign( { search : w('label/search-files'), empty : w('empty/files'), noMatch : w('empty/nomatch-files') }, sortLabels() ),
			columns	: [
				{ key : 'title', label : w('label/title'), type : 'string', cell : 'clamp', fill : true, primary : true },
				{ key : 'name', label : w('label/filename'), type : 'string', cell : 'clamp', max : '16rem', narrow : 'second' },
				{ key : 'kind', label : w('label/kind'), type : 'string', render : cells.kind },
				{ key : 'size', label : w('label/size'), type : 'integer', render : cells.size },
				{ key : 'day', label : w('label/modified'), type : 'string', cell : 'date' },
			],
			searchText : function( row ) { return row.ext },
			actions	: function( row ) {

				const open = folderOf( S.loaded );
				const at = open === null ? -1 : open.files.findIndex( function( file ) { return file.id === row.key } );
				const name = nameOfRow( row );
				const buttons = [
					Nino.adminUi.iconButton( 'pencil', Nino.adminUi.format( w('label/edit-file'), name ), function( event ) { S.record.open( row.key, { opener : event.currentTarget } ) }, { small : true } ),
					Nino.adminUi.button( w('label/copy-address'), function( event ) { copyAddress( row.url, event.currentTarget ) }, { small : true, name : Nino.adminUi.format( w('label/copy-address-of'), name ) } ),
				];

				if( S.limits.finfo === true )
					buttons.push( Nino.adminUi.button( w('label/replace'), function( event ) { replaceFile( row, event.currentTarget, false ) }, { small : true, name : Nino.adminUi.format( w('label/replace-of'), name ) } ) );

				// A button with no effect is not drawn: the first file goes no higher, the last no lower
				if( at > 0 )
					buttons.push( Nino.adminUi.iconButton( 'arrow-up', Nino.adminUi.format( w('label/up-of'), name ), function() { moveFile( row, -1 ) }, { small : true } ) );

				if( open !== null && at < open.files.length - 1 )
					buttons.push( Nino.adminUi.iconButton( 'arrow-down', Nino.adminUi.format( w('label/down-of'), name ), function() { moveFile( row, 1 ) }, { small : true } ) );

				const drop = Nino.adminUi.iconButton( 'trash-2', Nino.adminUi.format( w('label/delete-file-of'), name ), function() {

					const keys = S.view.rows().map( function( each ) { return each.key } );

					removeFile( row, drop, function( ok, result ) {

						if( ok === null )
							return;

						if( ok === false )
							return said( result.status, result.response, '/_admin/media/error/delete' );

						Nino.adminUi.say( t('/_admin/common/msg/deleted') );

						const around = keys.filter( function( key ) { return key !== row.key } );
						const next = around[ Math.min( keys.indexOf( row.key ), around.length - 1 ) ];

						if( next !== undefined )
							S.view.focusRow( next );
						else if( S.upload !== null )
							S.upload.button.focus();
					}, false );
				}, { small : true, danger : true } );

				buttons.push( drop );

				return buttons;
			},
			onOpen	: function( row ) { S.record.open( row.key, {} ) },
		} );

		S.view.setRows( data.fileRows( folder, work(), S.native ) );

		const rename = Nino.adminUi.button( w('label/rename-folder'), function() { renameFolder( folderOf( S.loaded ), rename ) }, { id : 'media-rename' } );
		const drop = Nino.adminUi.button( w('label/delete-folder'), function() {

			removeFolder( folderOf( S.loaded ), drop, function() { go( [] ) } );
		}, { kind : 'danger', id : 'media-delete-folder' } );

		view.appendChild( Nino.adminUi.actionBar( { list : true, danger : drop, secondary : [ rename ], main : false } ).el );
		mount.appendChild( view );

		if( S.record === null )
			S.record = makeRecord();
	};

	// The shell shows the panel - first, on entering it a second time, and on every step of the history that it answers. The record reads the address itself and follows one of this
	// panel's; where it had nothing to say and no record is open, the address names a folder, which is shown from what the panel holds
	Nino.admin.media = {

		showCurrent : function() {

			if( S.ready === false )
				return load();

			const want = addressFolder();

			if( want !== S.loaded ) {
				S.loaded = folderOf( want ) === null ? '' : want;
				return show();
			}

			if( S.record === null || ( S.record.follow() === false && S.record.isOpen() === false ) )
				show();
		},

		// The data and the actions are the panel's own, the part a directory of the kernel takes over
		model : data,
		actions : actions,
	};

	// The files are named in the working language: the rows are redrawn when it moves, and so is the record that is open - it asks before it throws away what was typed
	if( typeof Nino.admin.workLocale === 'object' && Nino.admin.workLocale !== null && typeof Nino.admin.workLocale.follow === 'function' )
		Nino.admin.workLocale.follow( null, function( code ) {

			if( S.ready === false || S.loaded === '' || S.view === null )
				return;

			const folder = folderOf( S.loaded );

			if( folder === null )
				return;

			Nino.adminUi.localeBadge( code, dc.getElementById('media-folder').querySelector('.nino-admin-contextbar') );
			S.view.setRows( data.fileRows( folder, code, S.native ), { keep : true } );

			if( S.record !== null && S.record.isOpen() === true )
				S.record.redraw( { body : true } );
		} );

} )( window, document );

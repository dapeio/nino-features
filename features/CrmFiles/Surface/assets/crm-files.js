/**
 *	CrmFiles		The files of the clients on the surface of the CRM, the script of the package crm-files. It docks to the places the surface offers and to no other: the tab Files of the card of a project (its folder, the
 *					download of its client, the upload, the list of its files), the page Uploads (what the customers put into their upload folders), what needs the owner (a finished project with no file marked Final), a tile
 *					of the overview, an entry of the rail, a key, a section of the settings, the line of the test phase and the sentence of the logbook. What is drawn is the answer of the actions of the package
 *					(crm-files/*, POST /crm/api); the one request that is no JSON - a chunk of an upload - is a form, as the endpoint takes it.
 *
 *					The package knows no approval: a file is Final or it is not, which is the owner's setting. A package that has more to say of a file (crm-mediareview) enters itself through Nino.crm.files, which this
 *					script publishes: addColumn( { key, head, rank, align, cell( kit, file ) } ) adds a column to every list of files, addRow( { key, rank, draw( kit, file ) } ) a line under a file, and
 *					addTitleMark( { key, rank, draw( kit, title, files ) } ) a mark beside the title of the files that are versions of one another. What a package adds to a row of the list it also says to the server (the hook of the
 *					rows), and finds it in file.packages[its key]. A point that throws or draws what is no node leaves its place with a sentence, and the rest of the list stays.
 *
 *					Nothing that came from the server is ever written as markup: the names of folders, files and projects go in with textContent or as the value of a control.
 */

( function( wn, dc ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-files' );
	const KEY = 'crm-files';
	const own = crm.state.own( KEY, { notify : {}, chunk : 0 } );

	// The smallest chunk an upload is cut into when the web server refuses a request with 413: 128 KiB
	const CHUNK_FLOOR = 131072;

	// The flag in the session storage that says the page was read again for a stale token, once
	const RELOAD_KEY = 'crm-files-csrf-reload';
	const POINT_KEY = /^[a-z][a-z0-9-]{0,39}$/;

	// --- What the package offers to the packages that dock to it -------------------------------------------------------

	const columns = [];
	const lines = [];
	const marks = [];

	/**
	 *	Check what a package hands to one of the points and keep it
	 *
	 *	@param		{Array}		list
	 *	@param		{string}	kind
	 *	@param		{Object}	spec						key, rank (500) and the functions the kind needs
	 *	@param		{Array}		functions				The names of the members that are functions
	 *
	 *	@return		{void}										Throws for an entry that is none, or whose key is taken
	 */
	const keep = function( list, kind, spec, functions ) {

		if( spec === null || typeof spec !== 'object' )
			throw new TypeError( 'A '+ kind+ ' of the files is registered with an object' );

		if( typeof spec.key !== 'string' || POINT_KEY.test( spec.key ) === false )
			throw new TypeError( 'The key of a '+ kind+ ' of the files is lower case letters, digits and hyphens' );

		if( spec.rank !== undefined && Number.isFinite( spec.rank ) === false )
			throw new TypeError( 'The rank of the '+ kind+ ' "'+ spec.key+ '" is a number' );

		functions.forEach( function( name ) {
			if( typeof spec[name] !== 'function' )
				throw new TypeError( 'The '+ kind+ ' "'+ spec.key+ '" has a function '+ name );
		} );

		if( list.some( function( one ) { return one.key === spec.key } ) === true )
			throw new Error( 'The '+ kind+ ' "'+ spec.key+ '" of the files is registered already' );

		list.push( Object.assign( {}, spec, { rank : spec.rank ?? 500, at : list.length } ) );
	};

	/**
	 *	@param		{Array}		list
	 *
	 *	@return		{Array}										By rank, by registration for the same rank
	 */
	const ordered = function( list ) {
		return list.slice().sort( function( a, b ) { return a.rank - b.rank || a.at - b.at } );
	};

	/**
	 *	What a point of a package draws: the node, nothing for none, the sentence of the place where it threw or gave what is no node
	 *
	 *	@param		{Object}	entry						The point
	 *	@param		{Function}	run							Draws it
	 *	@param		{string}	word						The key of the sentence for a failure
	 *
	 *	@return		{Object|null}
	 */
	const drawn = function( entry, run, word ) {

		let made = null;

		try {
			made = run();
		}
		catch( error ) {
			console.error( error );
			return kit.el( 'span', { class : 'state-note bad', text : kit.t( word ) } );
		}

		if( made === null || made === undefined )
			return null;

		if( typeof made !== 'object' || typeof made.appendChild !== 'function' ) {
			console.error( new TypeError( 'The point '+ entry.key+ ' of the files drew no node' ) );
			return kit.el( 'span', { class : 'state-note bad', text : kit.t( word ) } );
		}

		return made;
	};

	crm.kit.publish( 'files', {
		addColumn : function( spec ) {

			if( spec !== null && typeof spec === 'object' && typeof spec.head !== 'string' && typeof spec.head !== 'function' )
				throw new TypeError( 'A column of the files has a head' );

			keep( columns, 'column', spec, [ 'cell' ] );
		},
		addRow : function( spec ) { keep( lines, 'row', spec, [ 'draw' ] ) },
		addTitleMark : function( spec ) { keep( marks, 'title mark', spec, [ 'draw' ] ) },
	} );

	// --- Small helpers -------------------------------------------------------------------------------------------------

	/**
	 *	What the server put in the data block of the page: the address the site is served from and the token of the session
	 *
	 *	@return		{Object}									base and csrf; empty texts where the block cannot be read
	 */
	const block = function() {

		const found = dc.getElementById( 'crm-data' );

		try {
			const data = JSON.parse( found.textContent );

			return { base : typeof data.base === 'string' ? data.base : '', csrf : typeof data.csrf === 'string' ? data.csrf : '' };
		}
		catch( e ) {
			return { base : '', csrf : '' };
		}
	};

	/**
	 *	The part of the package in the data block: whether the portal is on
	 *
	 *	@return		{Object}									portal (bool)
	 */
	const setup = function() {

		const data = kit.data( KEY );

		return { portal : data !== null && typeof data === 'object' && data.portal === true };
	};

	/**
	 *	@param		{number}	bytes
	 *
	 *	@return		{string}									1,5 MB in German, 1.5 MB in English
	 */
	const sizeText = function( bytes ) {

		const units = [ 'B', 'KB', 'MB', 'GB' ];
		let value = bytes;
		let at = 0;

		while( value >= 1024 && at < units.length - 1 ) {
			value /= 1024;
			at++;
		}

		const text = at === 0 || value >= 10 ? String( Math.round( value ) ) : String( Math.round( value * 10 ) / 10 );

		return ( kit.format.locale() === 'de_DE' ? text.replace( '.', ',' ) : text )+ ' '+ units[at];
	};

	/**
	 *	The cut of a file: the chunks a size is divided into, every one but the last exactly a chunk long
	 *
	 *	@param		{number}	size
	 *	@param		{number}	chunk						The bytes of a chunk
	 *
	 *	@return		{Array}										[ [ start, end ], ... ], end not included - none for a size or a chunk that is no whole number above 0
	 */
	const chunksOf = function( size, chunk ) {

		const parts = [];

		if( Number.isInteger( size ) === false || Number.isInteger( chunk ) === false || size < 1 || chunk < 1 )
			return parts;

		for( let start = 0; start < size; start += chunk )
			parts.push( [ start, Math.min( start + chunk, size ) ] );

		return parts;
	};

	/**
	 *	The chunk to try after a request of the chunk's size was answered 413: half of it, not below the floor
	 *
	 *	@param		{number}	chunk						The bytes of the chunk that was refused
	 *
	 *	@return		{number}									The smaller chunk; 0 when the chunk is at the floor already
	 */
	const halveChunk = function( chunk ) {
		return Number.isInteger( chunk ) === true && chunk > CHUNK_FLOOR ? Math.max( CHUNK_FLOOR, Math.floor( chunk / 2 ) ) : 0;
	};

	/**
	 *	@param		{Object}	file						A row of a list of files
	 *
	 *	@return		{boolean}									Whether the bytes of the file were removed from the server
	 */
	const isGone = function( file ) {
		return typeof file.gone === 'string' && file.gone !== '';
	};

	/**
	 *	Who put a file there, in words
	 *
	 *	@param		{Object}	file
	 *
	 *	@return		{string}
	 */
	const byText = function( file ) {

		const by = file.by !== null && typeof file.by === 'object' ? file.by : {};

		if( by.kind === 'member' )
			return typeof by.label === 'string' && by.label !== '' ? by.label : kit.t( 'file.by-member' );

		return kit.t( 'file.by-owner' );
	};

	/**
	 *	The sentence of a refusal. The words of the page fill their %s in order only, and the hold of a package that has no code of its own names the package first and its reason second: the reason is put in here
	 *
	 *	@param		{Object}	answer
	 *	@param		{string}	fallback				The key of the word for what failed
	 *
	 *	@return		{string}
	 */
	const refusal = function( answer, fallback ) {

		const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : {};

		if( answer.status === 409 && body.code === 'crm_files_held' && Array.isArray( body.params ) === true && typeof body.params[1] === 'string' )
			return kit.t( 'file.held', body.params[1] );

		return kit.errorText( answer, fallback );
	};

	/**
	 *	Post an action of the page and say a refusal in a toast, unless the page said it already (the session)
	 *
	 *	@param		{Object}	inner
	 *	@param		{string}	action
	 *	@param		{Object}	data
	 *	@param		{string}	fallback				The key of the word for what failed
	 *
	 *	@return		{Promise}									The answer; its ok says whether to go on
	 */
	const act = function( inner, action, data, fallback ) {

		return inner.api( action, data ).then( function( answer ) {

			if( answer.ok !== true && answer.handled !== true )
				kit.toast( refusal( answer, fallback ), true );

			return answer;
		} );
	};

	/**
	 *	Post an action with a chunk of a file as the part chunk: the kit posts JSON only, and a file is the one request of the page that is a form. The answer has the shape api() gives, and a session that ended and a
	 *	token that is stale are handled as the core handles them for every other action - the dialog of the session, and the page read again once - because a request of its own would otherwise say them in a line of the
	 *	progress only
	 *
	 *	@param		{Object}	data						The fields of the chunk
	 *	@param		{Object}	chunk						A Blob
	 *
	 *	@return		{Promise}									{ ok, status, body, handled }; a request that did not arrive has status 0
	 */
	const sendChunk = function( data, chunk ) {

		const form = new wn.FormData();
		const page = block();

		form.append( 'action', 'crm-files/upload' );
		form.append( 'data', JSON.stringify( data ) );
		form.append( 'chunk', chunk );

		return wn.fetch( page.base+ '/crm/api', { method : 'POST', credentials : 'same-origin', headers : { 'X-CSRF-Token' : page.csrf }, body : form } ).then( function( response ) {
			return response.json().then( function( body ) { return body }, function() { return null } ).then( function( body ) {

				const answer = { ok : response.status >= 200 && response.status < 300, status : response.status, body : body, handled : false };
				const code = body !== null && typeof body === 'object' ? body.code : '';

				if( answer.status === 401 && code === 'session' ) {
					answer.handled = true;
					kit.dialog( { title : kit.t( 'session.title' ), text : kit.t( 'session.text' ), link : { href : wn.location.pathname+ wn.location.hash, text : kit.t( 'session.link' ), reload : true } } );
				}

				// A token that is not this session's: the page is read again, once, and what it still gets then is the person's to read
				if( answer.status === 403 && code === 'csrf' ) {

					try {
						if( wn.sessionStorage.getItem( RELOAD_KEY ) !== '1' ) {
							wn.sessionStorage.setItem( RELOAD_KEY, '1' );
							wn.location.reload();
							answer.handled = true;
						}
					}
					catch( e ) {
						answer.handled = false;
					}
				}

				if( answer.ok === true ) {
					try {
						wn.sessionStorage.removeItem( RELOAD_KEY );
					}
					catch( e ) {
						// No storage, no flag was set
					}
				}

				return answer;
			} );
		}, function() {
			return { ok : false, status : 0, body : { code : 'offline' }, handled : false };
		} );
	};

	/**
	 *	The sentence under the box of the notification: whether the customer was mailed
	 *
	 *	@param		{boolean}	asked						Whether the box was ticked
	 *	@param		{number}	mailed					How many accounts the server mailed
	 *
	 *	@return		{string}
	 */
	const informed = function( asked, mailed ) {

		if( asked !== true )
			return kit.t( 'file.not-informed' );

		return mailed > 0 ? kit.t( mailed === 1 ? 'file.informed-one' : 'file.informed-many', mailed ) : kit.t( 'file.informed-none' );
	};

	// --- The list of files -----------------------------------------------------------------------------------------------

	/**
	 *	The cell that shows who may see a file: the switch Visible
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	spec						See fileTable()
	 *	@param		{Object}	file
	 *
	 *	@return		{Object}
	 */
	const visibleCell = function( inner, spec, file ) {

		const box = kit.el( 'input', { type : 'checkbox', role : 'switch', id : 'file-visible-'+ file.id, checked : file.visible === true, disabled : spec.allowed !== true || isGone( file ), 'aria-label' : kit.t( 'file.visible-of', file.name ), on : { change : function() {

			const wanted = box.checked;

			box.disabled = true;

			act( inner, 'crm-files/change', { id : file.id, visible : wanted, notify : spec.notify() }, 'file.error-change' ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				box.disabled = false;

				if( answer.ok !== true ) {
					box.checked = file.visible === true;
					return;
				}

				file.visible = wanted;
				kit.toast( kit.t( wanted === true ? 'file.shown' : 'file.hidden' )+ ( wanted === true ? ' '+ informed( spec.notify(), answer.body.mailed ) : '' ) );
			} );
		} } } );

		return box;
	};

	/**
	 *	The cell that marks a file as Final: the owner's setting, nothing more
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	spec
	 *	@param		{Object}	file
	 *
	 *	@return		{Object}
	 */
	const finalCell = function( inner, spec, file ) {

		const box = kit.el( 'input', { type : 'checkbox', id : 'file-final-'+ file.id, checked : file.final === true, disabled : spec.allowed !== true || isGone( file ), 'aria-label' : kit.t( 'file.final-of', file.name ), on : { change : function() {

			const wanted = box.checked;

			box.disabled = true;

			act( inner, 'crm-files/final', { id : file.id, on : wanted }, 'file.error-change' ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				box.disabled = false;

				if( answer.ok === true )
					file.final = wanted;
				else
					box.checked = file.final === true;
			} );
		} } } );

		return box;
	};

	/**
	 *	The question for a new name of a file. What is typed stays where the server refuses it: the dialog says why and stays open
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	file
	 *	@param		{Function}	done						Called after the name was saved
	 *
	 *	@return		{void}
	 */
	const renameFile = function( inner, file, done ) {

		kit.dialog( { title : kit.t( 'file.rename-title' ), text : kit.t( 'file.rename-text', file.name ), yes : kit.t( 'file.rename' ), fields : [ { name : 'name', label : kit.t( 'file.rename-label' ), value : file.name, maxlength : 255, autocomplete : 'off' } ], run : function( values ) {

			if( values.name.trim() === '' )
				return Promise.resolve( kit.t( 'file.rename-empty' ) );

			if( values.name === file.name )
				return Promise.resolve( null );

			return kit.api( 'crm-files/change', { id : file.id, name : values.name } ).then( function( answer ) {
				return answer.ok === true ? { renamed : true } : refusal( answer, 'file.error-change' );
			} );
		} } ).then( function( values ) {

			if( values !== null && inner.alive() === true && values.name !== file.name )
				done();
		} );
	};

	/**
	 *	The menu of a file: open, download, the rename and what the screen adds
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	spec						See fileTable()
	 *	@param		{Object}	file
	 *
	 *	@return		{Object}
	 */
	const fileMenu = function( inner, spec, file ) {

		const items = [];

		if( isGone( file ) === false && file.url !== '' ) {
			items.push( { label : kit.t( 'file.open' ), href : file.url } );
			items.push( { label : kit.t( 'file.download' ), run : function() { kit.saveFrom( file.url ) } } );
		}

		if( spec.allowed === true && isGone( file ) === false )
			items.push( { label : kit.t( 'file.rename' ), run : function() { renameFile( inner, file, spec.reload ) } } );

		( spec.items === undefined ? [] : spec.items( file ) ).forEach( function( item ) { items.push( item ) } );

		if( spec.allowed === true && spec.removable === true && isGone( file ) === false )
			items.push( 'sep', { label : kit.t( 'file.remove' ), danger : true, run : function() { removeFiles( inner, [ file ], spec.reload ) } } );

		return items.length === 0 ? kit.el( 'span' ) : kit.menu( { label : '⋯', aria : kit.t( 'file.menu', file.name ), items : items } );
	};

	/**
	 *	Remove the bytes of files from the server, after a question that names how many and how much: the entries stay, one after the other, and the first that is refused stops it and says why
	 *
	 *	@param		{Object}	inner
	 *	@param		{Array}		files						Rows of a list of files
	 *	@param		{Function}	done						Called after the files were removed (and where only some were)
	 *
	 *	@return		{void}
	 */
	const removeFiles = function( inner, files, done ) {

		const kept = files.filter( function( file ) { return isGone( file ) === false } );

		if( kept.length === 0 )
			return;

		const bytes = kept.reduce( function( sum, file ) { return sum+ file.size }, 0 );

		kit.ask( { title : kit.t( 'file.remove' ), text : kept.length === 1 ? kit.t( 'file.remove-text-one', kept[0].name, sizeText( bytes ) ) : kit.t( 'file.remove-text-many', kept.length, sizeText( bytes ) ), yes : kit.t( 'file.remove' ), danger : true } ).then( function( yes ) {

			if( yes !== true || inner.alive() !== true )
				return;

			let removed = 0;
			let stopped = false;

			kept.reduce( function( chain, file ) {
				return chain.then( function() {

					if( stopped === true )
						return null;

					return act( inner, 'crm-files/remove', { id : file.id }, 'file.error-remove' ).then( function( answer ) {

						if( answer.ok === true )
							removed++;
						else
							stopped = true;
					} );
				} );
			}, Promise.resolve() ).then( function() {

				if( inner.alive() !== true )
					return;

				// A refusal has said why in a toast of its own: the count of what went does not cover it
				if( removed > 0 && stopped === false )
					kit.toast( kit.t( removed === 1 ? 'file.removed-one' : 'file.removed-many', removed ) );

				done();
			} );
		} );
	};

	/**
	 *	The marks the packages put beside a title
	 *
	 *	@param		{string}	title
	 *	@param		{Array}		files						The files of the title
	 *
	 *	@return		{Array}
	 */
	const titleMarks = function( title, files ) {
		return ordered( marks ).map( function( entry ) { return drawn( entry, function() { return entry.draw( kit, title, files ) }, 'extension.mark-failed' ) } );
	};

	/**
	 *	The head of a column a package added: its text, or the sentence of the place where the head throws or is no text - the rest of the list stays
	 *
	 *	@param		{Object}	entry
	 *
	 *	@return		{string}
	 */
	const headOf = function( entry ) {

		let made = entry.head;

		try {
			made = typeof entry.head === 'function' ? entry.head( kit ) : entry.head;
		}
		catch( error ) {
			console.error( error );
			return kit.t( 'extension.column-failed' );
		}

		return typeof made === 'string' ? made : kit.t( 'extension.column-failed' );
	};

	/**
	 *	A list of files as a table - cards on the phone -, with what the owner does with them: choose, make visible, mark as Final, open, rename and more. The columns and the lines that the packages added are in it.
	 *	Nothing is drawn of a name but its text
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	spec						files (rows of a list), allowed (the owner may change them), notify() (whether a change mails the customer), reload() (draws the list again), id, removable (the bytes can be removed),
	 *																	items( file ) (more items of the menu of a file), bulk ([ { key, label, danger, run( files ) } ]: what is done with the files that are chosen), empty (the sentence of an empty list), client (true: the column of the client)
	 *
	 *	@return		{Object}									The node
	 */
	const fileTable = function( inner, spec ) {

		const picked = new Set();
		const extra = ordered( columns );

		// A head is asked once for the list, not once for a row: a head that throws says so once
		const heads = {};

		extra.forEach( function( entry ) { heads[entry.key] = headOf( entry ) } );
		const names = [ 'pick', 'id', 'sub', 'date', 'vis:l', 'fin:l' ].concat( extra.map( function( entry ) { return 'x-'+ entry.key } ), [ 'menu' ] );
		const total = names.length;
		const buttons = [];
		const count = kit.el( 'span', { class : 'state-note', id : spec.id+ '-count', role : 'status' } );
		const all = kit.el( 'input', { type : 'checkbox', id : spec.id+ '-all', 'aria-label' : kit.t( 'file.pick-all' ), disabled : spec.files.length === 0 } );
		const boxes = [];
		const body = kit.el( 'tbody' );

		const refresh = function() {

			const chosen = spec.files.filter( function( file ) { return picked.has( file.id ) } );

			count.textContent = chosen.length === 0 ? '' : kit.t( 'file.picked', chosen.length );
			all.checked = boxes.length > 0 && boxes.every( function( one ) { return one.box.checked === true } );
			buttons.forEach( function( one ) { one.node.disabled = chosen.length === 0 } );
		};

		all.addEventListener( 'change', function() {

			boxes.forEach( function( one ) {
				one.box.checked = all.checked;

				if( all.checked === true )
					picked.add( one.file.id );
				else
					picked.delete( one.file.id );
			} );

			refresh();
		} );

		( spec.bulk || [] ).forEach( function( one ) {
			buttons.push( { node : kit.el( 'button', { type : 'button', class : 'btn sm'+ ( one.danger === true ? ' danger' : '' ), id : spec.id+ '-'+ one.key, text : one.label, disabled : true, on : { click : function() {
				one.run( spec.files.filter( function( file ) { return picked.has( file.id ) } ) );
			} } } ) } );
		} );

		let group = -1;

		spec.files.forEach( function( file ) {

			// The versions of one title stand together, under a line of their own that carries what the packages say of the title
			if( file.versions > 1 && file.group !== group ) {

				const same = spec.files.filter( function( one ) { return one.group === file.group } );

				body.appendChild( kit.el( 'tr', { class : 'plain file-title', dataset : { group : file.group } }, kit.el( 'td', { colspan : String( total ) }, kit.el( 'b', { text : file.title } ), ' ', kit.el( 'span', { class : 'state-note', text : kit.t( 'file.versions', file.versions ) } ), ' ', titleMarks( file.title, same ) ) ) );
			}

			group = file.group;

			const box = kit.el( 'input', { type : 'checkbox', 'aria-label' : kit.t( 'file.pick-one', file.name ), disabled : isGone( file ), on : { change : function() {

				if( box.checked === true )
					picked.add( file.id );
				else
					picked.delete( file.id );

				refresh();
			} } } );

			boxes.push( { box : box, file : file } );

			const cells = [
				kit.el( 'td', {}, box ),
				kit.el( 'td', {}, kit.el( 'div', { class : 'file-name' },
					isGone( file ) === true || file.url === '' ? kit.el( 'span', { class : 'file-label', text : file.name } ) : kit.el( 'a', { class : 'file-label', href : file.url, target : '_blank', rel : 'noopener', text : file.name } ),
					file.final === true ? kit.badge( 'ok', kit.t( 'file.final' ) ) : null, isGone( file ) === true ? kit.badge( 'warn', kit.t( 'file.gone' ), file.gone ) : null,
					file.versions > 1 ? null : titleMarks( file.title, [ file ] ) ),
					kit.el( 'small', { class : 'state-note block', text : byText( file ) } ) ),
				kit.el( 'td', { class : 'num', text : sizeText( file.size ) } ),
				kit.el( 'td', { class : 'num', text : kit.dmy( file.created ) } ),
				kit.el( 'td', { dataset : { label : kit.t( 'file.col-visible' ) } }, visibleCell( inner, spec, file ) ),
				kit.el( 'td', { dataset : { label : kit.t( 'file.col-final' ) } }, finalCell( inner, spec, file ) )
			].concat( extra.map( function( entry ) {
				return kit.el( 'td', { dataset : { label : heads[entry.key] }, class : entry.align === 'r' ? 'r' : '' }, drawn( entry, function() { return entry.cell( kit, file ) }, 'extension.column-failed' ) );
			} ), [ kit.el( 'td', { class : 'r' }, fileMenu( inner, spec, file ) ) ] );

			body.appendChild( kit.el( 'tr', { dataset : { id : file.id } }, cells ) );

			// What a package says under a file: a line of its own, drawn only where the package has something to say
			const under = ordered( lines ).map( function( entry ) { return drawn( entry, function() { return entry.draw( kit, file ) }, 'file.line-failed' ) } ).filter( function( node ) { return node !== null } );

			if( under.length > 0 )
				body.appendChild( kit.el( 'tr', { class : 'plain file-line', dataset : { of : file.id } }, kit.el( 'td', { colspan : String( total ) }, under ) ) );
		} );

		if( spec.files.length === 0 )
			body.appendChild( kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : String( total ), class : 'muted', text : spec.empty } ) ) );

		const head = [ kit.el( 'th', { scope : 'col', text : '' } ), kit.el( 'th', { scope : 'col', text : kit.t( 'file.col-name' ) } ), kit.el( 'th', { scope : 'col', class : 'r', text : kit.t( 'file.col-size' ) } ),
			kit.el( 'th', { scope : 'col', text : kit.t( 'file.col-date' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'file.col-visible' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'file.col-final' ) } ) ]
			.concat( extra.map( function( entry ) { return kit.el( 'th', { scope : 'col', class : entry.align === 'r' ? 'r' : '', text : heads[entry.key] } ) } ), [ kit.el( 'th', { scope : 'col', text : '' } ) ] );

		const table = kit.cardList( kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl files', id : spec.id }, kit.el( 'thead', {}, kit.el( 'tr', {}, head ) ), body ) ), 'files', names );

		refresh();

		return kit.el( 'div', { class : 'file-list' },
			spec.files.length === 0 ? null : kit.el( 'div', { class : 'file-bar' }, kit.el( 'label', { class : 'check' }, all, ' ', kit.t( 'file.pick-all' ) ), count, buttons.map( function( one ) { return one.node } ) ),
			table );
	};

	// --- The upload ------------------------------------------------------------------------------------------------------

	/**
	 *	Send the files a person chose, one after the other and each in chunks: a post with the action crm-files/upload, the fields of the chunk as the data and the bytes as the part chunk. The progress is drawn per file.
	 *	A file over the largest size, one that would take the group over its room, and an empty one are refused before a byte is sent. A chunk answered 413 starts the file again as a new upload in chunks of half
	 *	the size, down to the floor, where it fails; the size that works is kept for the files after it (own.chunk).
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	spec						folder (the id), limits (chunk, max, quota, used), notify() (whether the customer is mailed once for all of them), done( sent ) (called after the last file)
	 *	@param		{Array}		chosen					The File objects
	 *	@param		{Object}	list						Where the progress is drawn
	 *	@param		{Function}	finish					Called when the run is over, the button is free again
	 *
	 *	@return		{void}
	 */
	const sendFiles = function( inner, spec, chosen, list, finish ) {

		const limits = spec.limits;
		const asked = spec.notify();
		const made = [];
		let used = limits.used;
		let failed = 0;

		kit.clear( list );
		list.hidden = false;

		// Every file has its row from the start: the ones that are not at their turn yet wait in it
		const rows = chosen.map( function( file ) {

			const status = kit.el( 'small', { text : kit.t( 'upload.waiting' ) } );
			const bar = kit.el( 'progress', { max : '100', value : 0 } );
			const row = kit.el( 'li', { class : 'up-row', dataset : { state : 'waiting' } }, kit.el( 'strong', { text : file.name } ), status, bar );

			list.appendChild( row );

			return { row : row, status : status, bar : bar };
		} );

		// The run belongs to no screen: a person who goes to another screen leaves it running, and the files, the mail and the toast that says how it went come all the same. Only what is drawn on the screen asks whether it is still there
		const done = function( sent ) {

			if( inner.alive() === true )
				spec.done( sent, failed );
		};

		const over = function() {

			finish();

			if( made.length === 0 ) {

				if( inner.alive() !== true && failed > 0 )
					kit.toast( kit.t( 'upload.failed' ), true );

				done( 0 );
				return;
			}

			// One mail names all the files of the upload: they were sent without one, and this is the call that mails them
			const told = asked === true ? act( inner, 'crm-files/notify', { ids : made, notify : true }, 'file.error-notify' ) : Promise.resolve( null );

			told.then( function( answer ) {

				const mailed = answer !== null && answer.ok === true && answer.body.mailed > 0 ? answer.body.mailed : 0;

				kit.toast( kit.t( made.length === 1 ? 'upload.sent-one' : 'upload.sent-many', made.length )+ ' '+ informed( asked, mailed ) );
				done( made.length );
			} );
		};

		const go = function( at ) {

			if( at === chosen.length ) {
				over();
				return;
			}

			const file = chosen[at];
			const line = rows[at];
			const fail = function( text ) {
				failed++;
				line.row.dataset.state = 'failed';
				line.status.textContent = text;
				go( at + 1 );
			};

			if( file.size < 1 )
				return fail( kit.t( 'upload.empty' ) );

			if( limits.max > 0 && file.size > limits.max )
				return fail( kit.t( 'upload.large', sizeText( limits.max ) ) );

			if( limits.quota > 0 && used + file.size > limits.quota )
				return fail( kit.t( 'upload.quota', sizeText( limits.quota ) ) );

			let parts = chunksOf( file.size, own.chunk > 0 ? Math.min( own.chunk, limits.chunk ) : limits.chunk );
			let id = '';

			if( parts.length === 0 )
				return fail( kit.t( 'upload.failed' ) );

			line.row.dataset.state = 'sending';
			line.status.textContent = kit.t( 'upload.sending' );

			const next = function( index ) {

				sendChunk( { folder : spec.folder, name : file.name, size : file.size, upload : id, index : index, count : parts.length, visible : true, notify : false }, file.slice( parts[index][0], parts[index][1] ) ).then( function( answer ) {

					if( answer.status === 413 ) {

						const smaller = halveChunk( parts[0][1] - parts[0][0] );

						// A refusal that names its cause (a code with a sentence) says it; one that does not is the web server's
						if( smaller === 0 )
							return fail( answer.body !== null && typeof answer.body === 'object' && typeof answer.body.code === 'string' && kit.has( 'error.'+ answer.body.code ) === true ? refusal( answer, 'upload.failed' ) : kit.t( 'upload.floor' ) );

						own.chunk = smaller;
						parts = chunksOf( file.size, smaller );
						id = '';
						line.bar.value = 0;
						line.status.textContent = kit.t( 'upload.smaller' );
						next( 0 );
						return;
					}

					// The session ended: the dialog of the session is open - once, because the run stops here - and the files that did not go are said, with their number, not dropped
					if( answer.status === 401 && answer.handled === true ) {

						const rest = chosen.length - at;

						failed += rest;
						line.row.dataset.state = 'failed';
						line.status.textContent = kit.t( 'upload.session' );
						rows.slice( at + 1 ).forEach( function( other ) {
							other.row.dataset.state = 'failed';
							other.status.textContent = kit.t( 'upload.not-sent' );
						} );
						kit.toast( kit.t( rest === 1 ? 'upload.cut-one' : 'upload.cut-many', rest ), true );
						over();
						return;
					}

					if( answer.ok !== true )
						return fail( refusal( answer, 'upload.failed' ) );

					if( answer.body !== null && typeof answer.body.upload === 'string' )
						id = answer.body.upload;

					line.bar.value = Math.floor( parts[index][1] * 100 / file.size );

					if( index + 1 < parts.length ) {
						next( index + 1 );
						return;
					}

					line.row.dataset.state = 'done';
					line.status.textContent = kit.t( 'upload.done' );
					used += file.size;
					made.push( answer.body.id );

					go( at + 1 );
				} );
			};

			next( 0 );
		};

		go( 0 );
	};

	/**
	 *	The block of an upload: the file input, the button and the list of the progress. The files can be dropped on the block as well
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	spec						See sendFiles()
	 *
	 *	@return		{Object}
	 */
	const uploadBlock = function( inner, spec ) {

		const input = kit.el( 'input', { type : 'file', multiple : true, id : 'upload-input', 'aria-label' : kit.t( 'upload.choose' ) } );
		const list = kit.el( 'ul', { class : 'up-list', id : 'upload-list', hidden : true } );
		const send = kit.el( 'button', { type : 'button', class : 'btn primary', id : 'upload-send', text : kit.t( 'upload.send' ), disabled : true } );
		let running = false;

		const run = function( chosen ) {

			if( running === true || chosen.length === 0 )
				return;

			running = true;
			send.disabled = true;

			sendFiles( inner, spec, chosen, list, function() {
				running = false;
				input.value = '';
				send.disabled = true;
			} );
		};

		input.addEventListener( 'change', function() { send.disabled = running === true || input.files === null || input.files.length === 0 } );
		send.addEventListener( 'click', function() { run( Array.from( input.files || [] ) ) } );

		const box = kit.el( 'div', { class : 'card pad upload-box', id : 'upload-box', on : {
			dragover : function( event ) { event.preventDefault(); box.classList.add( 'over' ) },
			dragleave : function() { box.classList.remove( 'over' ) },
			drop : function( event ) {
				event.preventDefault();
				box.classList.remove( 'over' );
				run( Array.from( event.dataTransfer === undefined || event.dataTransfer === null ? [] : event.dataTransfer.files ) );
			}
		} }, kit.el( 'h3', { text : kit.t( 'upload.title' ) } ), kit.el( 'p', { class : 'state-note', text : spec.limits.max > 0 ? kit.t( 'upload.hint', sizeText( spec.limits.max ) ) : kit.t( 'upload.hint-open' ) } ), kit.el( 'div', { class : 'actions' }, input, send ), list );

		return box;
	};

	// --- The tab of the card of a project ------------------------------------------------------------------------------

	/**
	 *	The switch of the download: whether the client of the project may download its files
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-files/project has it
	 *
	 *	@return		{Object}
	 */
	const downloadSwitch = function( inner, body ) {

		const project = body.project;
		const box = kit.el( 'input', { type : 'checkbox', role : 'switch', id : 'project-download', checked : project.download === true, disabled : body.allowed !== true, 'aria-label' : kit.t( 'filetab.download' ), on : { change : function() {

			const wanted = box.checked;

			box.disabled = true;

			act( inner, 'crm-files/download', { id : project.id, on : wanted }, 'filetab.error-download' ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				box.disabled = false;

				if( answer.ok !== true ) {
					box.checked = project.download === true;
					return;
				}

				project.download = wanted;
				kit.toast( kit.t( wanted === true ? 'filetab.download-on' : 'filetab.download-off' ) );
			} );
		} } } );

		return kit.el( 'label', { class : 'check', id : 'project-download-label' }, box, ' ', kit.el( 'span', { text : kit.t( 'filetab.download' ) } ) );
	};

	/**
	 *	What the tab shows of a project that has a folder
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	box							Where it stands
	 *	@param		{Object}	body						As crm-files/project has it
	 *	@param		{Function}	load						Reads the tab again: true draws all of it, false only the list - the upload block keeps the list of its progress
	 *
	 *	@return		{Function}									Draws a list of files in its place
	 */
	const drawFolder = function( inner, box, body, load ) {

		const project = body.project;
		const allowed = body.allowed === true;
		const portal = setup().portal;
		const notify = kit.el( 'input', { type : 'checkbox', id : 'project-notify', checked : typeof own.notify[project.id] === 'boolean' ? own.notify[project.id] : body.notify === true, on : { change : function( event ) { own.notify[project.id] = event.target.checked === true } } } );
		const spot = kit.el( 'div', { id : 'project-file-box' } );
		const mails = function() { return portal === true && notify.checked === true };

		box.appendChild( kit.el( 'p', { class : 'state-note', id : 'project-folder', text : kit.t( 'filetab.folder', body.folder.name ) } ) );

		if( allowed === false )
			box.appendChild( kit.note( '', kit.t( 'filetab.forbidden' ) ) );

		// While an offer waits for its order the files are shut for the customer altogether; while the download is off the customer does not get them
		if( portal === true ) {
			if( body.withheld === true )
				box.appendChild( kit.el( 'p', { class : 'state-note', id : 'project-withheld', text : kit.t( 'filetab.withheld' ) } ) );
			else if( project.download !== true )
				box.appendChild( kit.el( 'p', { class : 'state-note', id : 'project-download-note', text : kit.t( 'filetab.download-note' ) } ) );

			box.appendChild( kit.el( 'div', { class : 'actions top' }, downloadSwitch( inner, body ) ) );
		}

		if( allowed === true ) {
			if( portal === true )
				box.appendChild( kit.el( 'label', { class : 'check', id : 'project-notify-label' }, notify, ' ', kit.t( 'filetab.notify' ) ) );

			box.appendChild( uploadBlock( inner, { folder : body.folder.id, limits : body.limits, notify : mails, done : function( sent, failed ) {

				// A run with a refusal is read again as well: what the server holds is what the person has to look at before the next try
				if( sent > 0 || failed > 0 )
					load( false );
			} } ) );
		}

		box.appendChild( spot );

		return function( files ) {

			kit.clear( spot );
			spot.appendChild( fileTable( inner, { id : 'project-files-list', files : files, allowed : allowed, removable : true, notify : mails, reload : function() { load( false ) }, empty : kit.t( 'filetab.empty' ), bulk : allowed === false ? [] : [
				{ key : 'remove', label : kit.t( 'file.remove' ), danger : true, run : function( chosen ) { removeFiles( inner, chosen, function() { load( false ) } ) } } ] } ) );
		};
	};

	/**
	 *	The tab Files of the card of a project: the folder of the project and the files in it
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	record					The card of the project
	 *
	 *	@return		{Object}
	 */
	const projectTab = function( inner, record ) {

		const box = kit.el( 'div', { id : 'project-files' }, kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );
		const id = String( record.project.id );
		let show = null;

		const load = function( whole ) {

			inner.api( 'crm-files/project', { id : id } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					kit.clear( box );
					show = null;
					box.appendChild( kit.note( 'bad', kit.el( 'span', { text : inner.failed( answer, 'error.load' ) } ), kit.el( 'button', { type : 'button', class : 'btn sm', text : kit.t( 'page.retry' ), on : { click : function() { load( true ) } } } ) ) );
					return;
				}

				if( whole === false && show !== null ) {
					show( answer.body.list );
					return;
				}

				kit.clear( box );
				show = null;

				if( answer.body.folder === null ) {
					noFolder( inner, box, answer.body, function() { load( true ) } );
					return;
				}

				show = drawFolder( inner, box, answer.body, load );
				show( answer.body.list );
			} );
		};

		load( true );

		return box;
	};

	/**
	 *	A project with no folder: the sentence, and the button that makes it where the owner may
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	box
	 *	@param		{Object}	body						As crm-files/project has it
	 *	@param		{Function}	again						Reads the tab again
	 *
	 *	@return		{void}
	 */
	const noFolder = function( inner, box, body, again ) {

		box.appendChild( kit.note( '', kit.el( 'span', { id : 'project-folder-none', text : kit.t( body.project.folder === '' ? 'filetab.folder-none' : 'filetab.folder-gone' ) } ) ) );

		if( body.allowed !== true || body.client.active !== true ) {
			box.appendChild( kit.el( 'p', { class : 'state-note', text : kit.t( body.allowed !== true ? 'filetab.forbidden' : 'filetab.folder-off' ) } ) );
			return;
		}

		const make = kit.el( 'button', { type : 'button', class : 'btn', id : 'folder-make', text : kit.t( 'filetab.folder-make' ), on : { click : function() {

			make.disabled = true;

			act( inner, 'crm-files/folder-make', { id : body.project.id }, 'filetab.error-folder' ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				make.disabled = false;

				if( answer.ok === true ) {
					kit.toast( kit.t( 'filetab.folder-made' ) );
					again();
				}
			} );
		} } } );

		box.appendChild( kit.el( 'div', { class : 'actions top' }, make ) );
	};

	crm.cards.addTab( 'project', { key : 'files', word : function() { return kit.t( 'filetab.tab' ) }, rank : 250, count : function( record ) {
		return record.project !== null && typeof record.project === 'object' && Number.isInteger( record.project.files ) === true && record.project.files > 0 ? record.project.files : null;
	}, draw : projectTab } );

	// --- The form of a new project: the folder -------------------------------------------------------------------------------

	// The server of the package hears folder under the key of the package, and makes the folder of the project after the project is made; where it cannot it takes the project back and says why at the field
	( function() {

		let box = null;

		crm.forms.extend( 'project-new', { key : KEY, rank : 600, draw : function( inner, form ) {

			box = kit.el( 'input', { type : 'checkbox', id : 'f-files-folder' } );

			return kit.el( 'div', { class : 'card pad', id : 'project-new-files' }, kit.formList( [ { name : 'folder', label : kit.t( 'newform.folder' ), control : box, hint : kit.t( 'newform.folder-hint' ) } ], form ) );
		}, values : function() {
			return box !== null && box.checked === true ? { folder : true } : null;
		} } );
	} )();

	// --- The card of a client: the upload folder -------------------------------------------------------------------------------

	/**
	 *	The button that makes the upload folder of the client: the folder the members of its group upload into, which the portal is the use of - so it is there where the portal is on, the client is switched on, the account may change files
	 *	and the client has none. What the page knows of the folders is asked of the tree, and the button comes when the answer says that there is none
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	record						The card: client
	 *
	 *	@return		{Object|null}
	 */
	const clientUploadFolder = function( inner, record ) {

		if( setup().portal !== true || record.client === null || typeof record.client !== 'object' || record.client.active !== true )
			return null;

		const id = String( record.client.id );

		// The head of a card is a node that shows something: the button is there from the start and is hidden until the tree says that the client has no upload folder (a node with nothing in it is taken for one that failed)
		const button = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'client-upload-folder', title : kit.t( 'clientcard.upload-folder-hint' ), text : kit.t( 'clientcard.upload-folder' ), on : { click : function() {

			button.disabled = true;

			act( inner, 'crm-files/upload-folder', { client : id }, 'clientcard.upload-folder-error' ).then( function( made ) {

				if( made.ok !== true ) {
					button.disabled = false;
					return;
				}

				kit.toast( kit.t( 'clientcard.upload-folder-done' ) );
				button.remove();
			} );
		} } } );

		button.hidden = true;

		inner.api( 'crm-files/tree', { client : id } ).then( function( answer ) {

			if( answer.ok !== true || inner.alive() !== true || answer.body.allowed !== true || answer.body.folders.some( function( folder ) { return folder.kind === 'uploads' } ) === true ) {
				button.remove();
				return;
			}

			button.hidden = false;
		} );

		return kit.el( 'span', { id : 'client-upload-folder-box' }, button );
	};

	crm.cards.addHead( 'client', { key : KEY, slot : 'actions', rank : 600, draw : clientUploadFolder } );

	// --- The page Uploads ----------------------------------------------------------------------------------------------

	/**
	 *	The line over the list: what the uploads take and how much of it is old
	 *
	 *	@param		{Object}	sum							As crm-files/uploads has it
	 *	@param		{number}	days
	 *
	 *	@return		{Object}
	 */
	const uploadsSummary = function( sum, days ) {

		return kit.el( 'p', { class : 'state-note', id : 'uploads-summary', text : kit.t( 'uploads.summary', sum.count, sizeText( sum.bytes ) )+ ( sum.old_count > 0 ? ' '+ kit.t( 'uploads.old', sum.old_count, sizeText( sum.old_bytes ), days ) : '' ) } );
	};

	/**
	 *	Draw the list of the uploads
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-files/uploads has it
	 *
	 *	@return		{void}
	 */
	const drawUploads = function( inner, body ) {

		const allowed = body.allowed === true;
		const picks = [];
		const rows = body.rows;

		inner.reveal();
		inner.main.appendChild( inner.head( kit.t( 'uploads.title' ), kit.el( 'span', { class : 'sub', text : kit.t( 'uploads.count', body.summary.count ) } ) ) );

		if( body.rows.length === 0 ) {
			inner.main.appendChild( kit.note( '', kit.el( 'span', { id : 'uploads-empty', text : kit.t( 'uploads.empty' ) } ) ) );
			return;
		}

		inner.main.appendChild( uploadsSummary( body.summary, body.old_days ) );

		const table = kit.el( 'div', { class : 'file-list', id : 'uploads-list' } );
		const bar = kit.el( 'div', { class : 'file-bar' } );
		const all = kit.el( 'input', { type : 'checkbox', id : 'uploads-all', 'aria-label' : kit.t( 'file.pick-all' ) } );
		const count = kit.el( 'span', { class : 'state-note', id : 'uploads-picked', role : 'status' } );
		const zip = kit.el( 'button', { type : 'button', class : 'btn sm', id : 'uploads-zip', text : kit.t( 'uploads.zip' ), disabled : true } );
		const remove = kit.el( 'button', { type : 'button', class : 'btn sm danger', id : 'uploads-remove', text : kit.t( 'file.remove' ), disabled : true } );
		const tbody = kit.el( 'tbody' );

		const chosen = function() { return rows.filter( function( row ) { return picks.some( function( one ) { return one.box.checked === true && one.row === row } ) } ) };

		const sync = function() {

			const set = chosen();

			count.textContent = set.length === 0 ? '' : kit.t( 'file.picked', set.length );
			all.checked = picks.length > 0 && picks.every( function( one ) { return one.box.checked === true } );
			zip.disabled = set.length === 0 || set.length > body.limit || body.zip !== true || set.some( function( row ) { return isGone( row ) } );
			remove.disabled = allowed !== true || set.filter( function( row ) { return isGone( row ) === false } ).length === 0;
		};

		all.addEventListener( 'change', function() {
			picks.forEach( function( one ) { one.box.checked = all.checked } );
			sync();
		} );

		zip.addEventListener( 'click', function() {

			const set = chosen();
			const bytes = set.reduce( function( sum, row ) { return sum+ row.size }, 0 );
			const go = function() { kit.saveFrom( block().base+ '/crm/uploads.zip?ids='+ set.map( function( row ) { return row.id } ).join( ',' ) ) };

			if( bytes <= body.large )
				go();
			else
				kit.ask( { title : kit.t( 'uploads.zip' ), text : kit.t( 'uploads.zip-large', sizeText( bytes ) ), yes : kit.t( 'uploads.zip' ) } ).then( function( yes ) { if( yes === true ) go() } );
		} );

		remove.addEventListener( 'click', function() { removeFiles( inner, chosen(), function() { inner.route() } ) } );

		rows.forEach( function( row ) {

			const box = kit.el( 'input', { type : 'checkbox', 'aria-label' : kit.t( 'file.pick-one', row.name ), on : { change : sync } } );

			picks.push( { box : box, row : row } );

			tbody.appendChild( kit.el( 'tr', { dataset : { id : row.id } },
				kit.el( 'td', {}, box ),
				kit.el( 'td', {}, kit.el( 'div', { class : 'file-name' }, isGone( row ) ? kit.el( 'span', { class : 'file-label', text : row.name } ) : kit.el( 'a', { class : 'file-label', href : block().base+ '/.files/'+ row.id, target : '_blank', rel : 'noopener', text : row.name } ), isGone( row ) ? kit.badge( 'warn', kit.t( 'file.gone' ), row.gone ) : null ) ),
				kit.el( 'td', {}, kit.link( '#client-'+ row.client_id, row.client_title ) ),
				kit.el( 'td', { text : byText( row ) } ),
				kit.el( 'td', { class : 'num', text : sizeText( row.size ) } ),
				kit.el( 'td', { class : 'num' }, kit.dmy( row.created ), row.age > body.old_days && isGone( row ) === false ? [ ' ', kit.badge( 'warn', kit.t( 'uploads.age', row.age ) ) ] : null ) ) );
		} );

		bar.appendChild( kit.el( 'label', { class : 'check' }, all, ' ', kit.t( 'file.pick-all' ) ) );
		kit.append( bar, [ count, body.zip === true ? zip : null, allowed === true ? remove : null ] );

		table.appendChild( bar );
		table.appendChild( kit.cardList( kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl files', id : 'uploads-table' },
			kit.el( 'thead', {}, kit.el( 'tr', {}, [ '', kit.t( 'file.col-name' ), kit.t( 'column.client' ), kit.t( 'uploads.col-by' ), kit.t( 'file.col-size' ), kit.t( 'file.col-date' ) ].map( function( word ) { return kit.el( 'th', { scope : 'col', text : word } ) } ) ) ), tbody ) ), 'uploads', [ 'pick', 'id', 'who', 'sub', 'size', 'date' ] ) );

		inner.main.appendChild( table );
		sync();
	};

	crm.pages.add( { key : 'uploads', hash : 'uploads', title : function() { return kit.t( 'uploads.title' ) }, parse : function( text ) { return text === 'uploads' ? { screen : 'list' } : null }, draw : function( inner ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		inner.api( 'crm-files/uploads' ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'error.load', function() { inner.route() } );
				return;
			}

			kit.clear( inner.main );
			drawUploads( inner, answer.body );
		} );

		return null;
	} } );

	crm.menu.add( { key : 'uploads', word : function() { return kit.t( 'nav.uploads' ) }, rank : 70, page : 'uploads' } );

	// --- What needs the owner, the overview, the settings and the places the core names -----------------------------------

	crm.overview.addNeed( { key : 'finals', draw : function( page, need ) {

		return page.el( 'li', { dataset : { project : need.number } }, page.el( 'span', {}, page.el( 'span', { class : 'dot warn' } ), page.link( '#project-'+ need.number+ '-files', page.projectText( need.number, need.title ), { class : 'needs-finals' } ), ' · '+ need.client_title+ ' · '+ page.t( need.count === 1 ? 'files.need-finals-one' : 'files.need-finals-many', need.count ) ) );
	} } );

	crm.overview.addTile( { key : 'files', rank : 40, draw : function( page, overview ) {

		const part = overview.packages !== null && typeof overview.packages === 'object' && overview.packages[KEY] !== undefined ? overview.packages[KEY] : null;

		if( part === null )
			return null;

		const readable = part.index === true;
		const uploads = readable ? part.uploads : { count : 0, old_count : 0 };
		const hint = readable ? page.t( 'files.tile-hint', part.files, uploads.count )+ ( part.stale.count > 0 ? ' '+ page.t( 'files.tile-stale', part.stale.count, sizeText( part.stale.bytes ) ) : '' ) : page.t( 'files.tile-unread' );

		return page.el( 'a', { class : 'card tile', id : 'tile-files', href : '#files' },
			page.el( 'div', { class : 'l', text : page.t( 'files.tile' ) } ), page.el( 'div', { class : 'v', text : readable ? sizeText( part.bytes ) : '–' } ), page.el( 'div', { class : 'h', text : hint } ) );
	} } );

	crm.wipe.addCount( { key : 'files', rank : 70, goes : function() { return kit.t( 'files.wipe-goes' ) }, count : function( page, number ) { return page.t( 'files.wipe-count', number ) } } );

	crm.logbook.addKind( { kind : 'download-released', source : KEY, sentence : function( page, entry ) {
		return page.t( 'files.log-download-released', entry.project === undefined || entry.project === null ? '' : String( entry.project ) );
	}, link : function( page, entry ) {
		return typeof entry.project === 'string' && entry.project !== '' ? { href : '#project-'+ entry.project+ '-files', text : page.t( 'files.log-link' ) } : null;
	} } );

	// --- The browser: the page Files of the surface and the app Files ---------------------------------------------------

	// The addresses: #files (the clients), #files-favorites, #files-<client>, #files-<client>-<folder> and #files-<client>-<folder>-<file> (the text editor). The ids of a folder and of a file are what Files makes: letters and digits
	const BROWSE_ADDRESS = /^files(?:-(favorites)|-([1-9][0-9]{0,9})(?:-([a-z0-9]{1,40})(?:-([a-z0-9]{1,40}))?)?)?$/;

	/**
	 *	The screen an address names
	 *
	 *	@param		{string}	text						The hash without its #
	 *
	 *	@return		{Object|null}							view (clients, favorites, client, folder, file) and the ids it names; null for an address that is none
	 */
	const browseWhere = function( text ) {

		const found = BROWSE_ADDRESS.exec( String( text ) );

		if( found === null )
			return null;

		if( found[1] !== undefined )
			return { view : 'favorites' };

		if( found[2] === undefined )
			return { view : 'clients' };

		if( found[3] === undefined )
			return { view : 'client', client : found[2] };

		if( found[4] === undefined )
			return { view : 'folder', client : found[2], folder : found[3] };

		return { view : 'file', client : found[2], folder : found[3], file : found[4] };
	};

	/**
	 *	@param		{string}	[client]
	 *	@param		{string}	[folder]
	 *	@param		{string}	[file]
	 *
	 *	@return		{string}									The address of the screen: the more that is given, the deeper it goes
	 */
	const browseHash = function( client, folder, file ) {
		return '#files'+ ( client === undefined ? '' : '-'+ client+ ( folder === undefined ? '' : '-'+ folder+ ( file === undefined ? '' : '-'+ file ) ) );
	};

	/**
	 *	The line over a screen that says where it is: the steps are links, the last is the screen
	 *
	 *	@param		{Array}		steps						[ [ href, text ] ]; the last has no href
	 *
	 *	@return		{Object}
	 */
	const browseCrumb = function( steps ) {

		const parts = [];

		steps.forEach( function( step, at ) {

			if( at > 0 )
				parts.push( ' › ' );

			parts.push( step[0] === '' ? step[1] : kit.link( step[0], step[1] ) );
		} );

		return kit.el( 'div', { class : 'crumb', id : 'browse-crumb' }, parts );
	};

	/**
	 *	The two ways in over the clients: all of them, and the projects the owner marked
	 *
	 *	@param		{boolean}	favorites				Whether the favorites are the open one
	 *
	 *	@return		{Object}
	 */
	const browseTabs = function( favorites ) {

		const one = function( href, word, here, id ) {
			return kit.el( 'a', { href : href, id : id, class : here === true ? 'on' : '', 'aria-current' : here === true ? 'page' : null, text : word } );
		};

		return kit.el( 'nav', { class : 'tabs', id : 'browse-tabs', 'aria-label' : kit.t( 'browser.title' ) }, one( browseHash(), kit.t( 'browser.clients' ), favorites === false, 'browse-tab-clients' ), one( '#files-favorites', kit.t( 'browser.favorites' ), favorites === true, 'browse-tab-favorites' ) );
	};

	/**
	 *	The star of a project: the owner's mark, a favorite of the browser
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	project					id, title, favorite
	 *	@param		{Function}	[after]					Called once the mark is stored
	 *
	 *	@return		{Object}
	 */
	const browseStar = function( inner, project, after ) {

		const button = kit.iconButton( 'star', kit.t( project.favorite === true ? 'browser.unstar' : 'browser.star', project.title ), { class : 'btn sm star', dataset : { project : String( project.id ) } } );

		// The star is filled for a favorite and an outline for the others; the name says what a press does
		const set = function() {

			const name = kit.t( project.favorite === true ? 'browser.unstar' : 'browser.star', project.title );

			button.firstChild.setAttribute( 'fill', project.favorite === true ? 'currentColor' : 'none' );
			button.setAttribute( 'aria-pressed', project.favorite === true ? 'true' : 'false' );
			button.setAttribute( 'aria-label', name );
			button.title = name;
		};

		button.addEventListener( 'click', function() {

			button.disabled = true;

			act( inner, 'crm-projects/favorite', { id : project.id, on : project.favorite !== true }, 'browser.error-star' ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				button.disabled = false;

				if( answer.ok !== true )
					return;

				project.favorite = answer.body.favorite === true;
				set();

				if( after !== undefined )
					after();
			} );
		} );

		set();

		return button;
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Function}	run						Draws the screen from the answer
	 *	@param		{string}	action
	 *	@param		{Object}	data
	 *
	 *	@return		{void}										Reads the screen, says why it cannot be read where it cannot, and draws it where it can
	 */
	const browseLoad = function( inner, action, data, run ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		inner.api( action, data ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			kit.clear( inner.main );

			if( answer.ok !== true ) {
				inner.loadFailed( answer, 'error.load', function() { inner.route() } );
				return;
			}

			run( answer.body );
		} );
	};

	/**
	 *	The clients, with what they hold: a search over the number and the name, a line for each
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-files/tree has it
	 *
	 *	@return		{void}
	 */
	const drawBrowseClients = function( inner, body ) {

		const field = kit.el( 'input', { type : 'search', id : 'browse-search', placeholder : kit.t( 'browser.search' ), 'aria-label' : kit.t( 'browser.search' ), autocomplete : 'off' } );
		const list = kit.el( 'ul', { class : 'browse-list', id : 'browse-clients' } );

		const show = function() {

			const query = field.value.trim().toLowerCase();
			const found = body.clients.filter( function( client ) { return query === '' || ( client.title+ ' '+ client.number ).toLowerCase().includes( query ) } );

			kit.clear( list );

			found.forEach( function( client ) {
				list.appendChild( kit.el( 'li', { dataset : { client : String( client.id ) } }, kit.el( 'a', { href : browseHash( String( client.id ) ), class : 'browse-row' },
					kit.el( 'span', { class : 'browse-name', text : client.title } ), kit.el( 'small', { class : 'state-note', text : client.number+ ' · '+ kit.t( 'browser.client-line', client.projects, client.files, sizeText( client.bytes ) ) } ) ) ) );
			} );

			if( found.length === 0 )
				list.appendChild( kit.el( 'li', { class: 'muted', text : kit.t( 'browser.no-clients' ) } ) );
		};

		field.addEventListener( 'input', show );
		inner.main.appendChild( kit.head( kit.t( 'browser.title' ) ) );
		inner.main.appendChild( browseTabs( false ) );
		inner.main.appendChild( kit.el( 'div', { class : 'actions top' }, field ) );
		inner.main.appendChild( list );
		show();
	};

	/**
	 *	The projects the owner marked, each with the folder it keeps its files in
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-files/tree has it
	 *
	 *	@return		{void}
	 */
	const drawBrowseFavorites = function( inner, body ) {

		const list = kit.el( 'ul', { class : 'browse-list', id : 'browse-favorites' } );

		body.favorites.forEach( function( project ) {

			const row = kit.el( 'li', { dataset : { project : String( project.id ) } },
				project.folder === '' ? kit.el( 'span', { class : 'browse-row' }, kit.el( 'span', { class : 'browse-name', text : project.title } ), kit.el( 'small', { class : 'state-note', text : project.client_title } ) )
					: kit.el( 'a', { href : browseHash( String( project.client_id ), project.folder ), class : 'browse-row' }, kit.el( 'span', { class : 'browse-name', text : project.title } ),
						kit.el( 'small', { class : 'state-note', text : project.client_title+ ' · '+ kit.t( 'browser.folder-line', project.files, sizeText( project.bytes ) ) } ) ),
				browseStar( inner, project, function() {

				row.remove();

				if( list.children.length === 0 )
					list.appendChild( kit.el( 'li', { class : 'muted', id : 'browse-no-favorites', text : kit.t( 'browser.no-favorites' ) } ) );
			} ) );

			list.appendChild( row );
		} );

		if( body.favorites.length === 0 )
			list.appendChild( kit.el( 'li', { class : 'muted', id : 'browse-no-favorites', text : kit.t( 'browser.no-favorites' ) } ) );

		inner.main.appendChild( kit.head( kit.t( 'browser.title' ) ) );
		inner.main.appendChild( browseTabs( true ) );
		inner.main.appendChild( list );
	};

	/**
	 *	The question for the name of a folder, for a new one and for a rename; what is typed stays where the server refuses it
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	spec						title, yes, text, value, action, data (the fields besides the name), fallback (the key of the sentence for a failure)
	 *	@param		{Function}	done						Called after the server took the name
	 *
	 *	@return		{void}
	 */
	const browseFolderName = function( inner, spec, done ) {

		kit.dialog( { title : spec.title, text : spec.text, yes : spec.yes, fields : [ { name : 'name', label : kit.t( 'browser.folder-name' ), value : spec.value, maxlength : 120, autocomplete : 'off' } ], run : function( values ) {

			if( values.name.trim() === '' )
				return Promise.resolve( kit.t( 'browser.folder-empty' ) );

			return kit.api( spec.action, Object.assign( { name : values.name }, spec.data ) ).then( function( answer ) {
				return answer.ok === true ? { done : true } : refusal( answer, spec.fallback );
			} );
		} } ).then( function( values ) {

			if( values !== null && inner.alive() === true )
				done();
		} );
	};

	/**
	 *	Delete a folder with what is in it, after a question that names it
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	folder					A folder of crm-files/tree
	 *	@param		{Function}	done
	 *
	 *	@return		{void}
	 */
	const browseFolderDelete = function( inner, folder, done ) {

		kit.ask( { title : kit.t( 'browser.folder-delete' ), text : kit.t( 'browser.folder-delete-text', folder.name, folder.files, sizeText( folder.bytes ) ), yes : kit.t( 'browser.folder-delete' ), danger : true } ).then( function( yes ) {

			if( yes !== true || inner.alive() !== true )
				return;

			act( inner, 'crm-files/folder-delete', { id : folder.folder }, 'browser.error-folder' ).then( function( answer ) {

				if( inner.alive() !== true || answer.ok !== true )
					return;

				kit.toast( kit.t( 'browser.folder-deleted' ) );
				done();
			} );
		} );
	};

	/**
	 *	The folders of a client: its projects, its upload folder and the other folders of its group
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-files/tree has it with a client
	 *	@param		{string}	client					The id of the client
	 *
	 *	@return		{void}
	 */
	const drawBrowseClient = function( inner, body, client ) {

		const list = kit.el( 'ul', { class : 'browse-list', id : 'browse-folders' } );
		const again = function() { inner.route() };

		body.folders.forEach( function( folder ) {

			const name = folder.kind === 'project' ? folder.title : folder.name;
			const open = folder.folder !== '';
			const line = [ kit.el( 'span', { class : 'browse-name', text : name } ), ' ', kit.badge( folder.kind === 'project' ? 'info' : 'muted', kit.t( 'browser.kind-'+ folder.kind ) ),
				kit.el( 'small', { class : 'state-note', text : open ? kit.t( 'browser.folder-line', folder.files, sizeText( folder.bytes ) ) : kit.t( 'browser.folder-none' ) } ) ];
			const tools = [];

			if( folder.kind === 'project' )
				tools.push( browseStar( inner, folder ) );

			if( folder.kind === 'folder' && body.allowed === true )
				tools.push( kit.menu( { label : '⋯', aria : kit.t( 'file.menu', name ), items : [
					{ label : kit.t( 'browser.folder-rename' ), run : function() { browseFolderName( inner, { title : kit.t( 'browser.folder-rename' ), text : kit.t( 'browser.folder-rename-text', name ), yes : kit.t( 'file.rename' ), value : name, action : 'crm-files/folder-rename', data : { id : folder.folder }, fallback : 'browser.error-folder' }, again ) } },
					'sep', { label : kit.t( 'browser.folder-delete' ), danger : true, run : function() { browseFolderDelete( inner, folder, again ) } } ] } ) );

			list.appendChild( kit.el( 'li', { dataset : { folder : folder.folder, kind : folder.kind } }, open ? kit.el( 'a', { href : browseHash( client, folder.folder ), class : 'browse-row' }, line ) : kit.el( 'span', { class : 'browse-row' }, line ), tools ) );
		} );

		if( body.folders.length === 0 )
			list.appendChild( kit.el( 'li', { class : 'muted', id : 'browse-no-folders', text : kit.t( 'browser.no-folders' ) } ) );

		inner.main.appendChild( browseCrumb( [ [ browseHash(), kit.t( 'browser.title' ) ], [ '', body.client.title ] ] ) );
		inner.main.appendChild( kit.head( body.client.title, kit.el( 'span', { class : 'state-note', text : body.client.number } ), body.allowed === true && body.client.active === true
			? kit.el( 'div', { class : 'actions' }, kit.el( 'button', { type : 'button', class : 'btn', id : 'browse-folder-new', text : kit.t( 'browser.folder-new' ), on : { click : function() {
				browseFolderName( inner, { title : kit.t( 'browser.folder-new' ), text : '', yes : kit.t( 'browser.folder-new' ), value : '', action : 'crm-files/folder-add', data : { client : client }, fallback : 'browser.error-folder' }, function() { kit.toast( kit.t( 'browser.folder-made' ) ); again() } );
			} } } ) ) : null ) );
		inner.main.appendChild( list );
	};

	/**
	 *	The folders that files can go to: every folder of the client that has one, as the options of a select
	 *
	 *	@param		{Array}		folders					As crm-files/tree lists them
	 *
	 *	@return		{Array}										[ { value, label } ]
	 */
	const targetOptions = function( folders ) {
		return folders.filter( function( folder ) { return folder.folder !== '' } ).map( function( folder ) { return { value : folder.folder, label : folder.kind === 'project' ? folder.title : folder.name } } );
	};

	/**
	 *	Move or copy files into a folder of any client: the question has the client and the folder, and the folder is read when the client changes. A refusal is said in the dialog, which stays open
	 *
	 *	@param		{Object}	inner
	 *	@param		{string}	kind						move or copy
	 *	@param		{Array}		files					Rows of a list of files
	 *	@param		{Object}	view						client (the id of the client the files are in), folder, clients (as crm-files/tree has them), folders (the folders of that client), reload()
	 *
	 *	@return		{void}
	 */
	const browseTarget = function( inner, kind, files, view ) {

		if( files.length === 0 )
			return;

		const clients = view.clients.map( function( client ) { return { value : String( client.id ), label : client.title+ ' · '+ client.number } } );

		// What went through stays through: a second press sends the files that did not arrive and no other, so that a copy is made once. A run that the person calls off (Escape, the second button) stops after the file
		// that is on its way, and the list is read again in every case where something went - the files that are in another folder now are not in this list any more
		const through = new Set();
		const missing = new Set();
		let running = false;
		let cancelled = false;
		let asked = 0;

		const finishUp = function() {

			const said = [];

			if( through.size > 0 )
				said.push( kit.t( 'browser.'+ kind+ 'd', through.size ) );

			if( missing.size > 0 )
				said.push( kit.t( missing.size === 1 ? 'browser.missing-one' : 'browser.missing-many', missing.size ) );

			if( said.length > 0 )
				kit.toast( said.join( ' ' ) );

			if( inner.alive() === true )
				view.reload();
		};

		kit.dialog( { title : kit.t( 'browser.'+ kind ), text : files.length === 1 ? kit.t( 'browser.'+ kind+ '-one', files[0].name ) : kit.t( 'browser.'+ kind+ '-many', files.length ), yes : kit.t( 'browser.'+ kind ), fields : [
			{ name : 'client', label : kit.t( 'browser.target-client' ), options : clients, value : view.client },
			{ name : 'folder', label : kit.t( 'browser.target-folder' ), options : targetOptions( view.folders ), value : view.folder } ],
		setup : function( controls ) {

			controls.client.addEventListener( 'change', function() {

				// Only the answer for the client that is chosen now counts: a slow answer for the one chosen before it must not offer its folders. The folders are gone while the answer is on its way, so that a yes in between has no folder to go to
				const wanted = controls.client.value;
				const mine = ++asked;

				kit.clear( controls.folder );
				controls.folder.disabled = true;

				kit.api( 'crm-files/tree', { client : wanted } ).then( function( answer ) {

					if( mine !== asked || controls.client.value !== wanted )
						return;

					controls.folder.disabled = false;

					if( answer.ok !== true ) {
						kit.toast( kit.errorText( answer, 'error.load' ), true );
						return;
					}

					targetOptions( answer.body.folders ).forEach( function( option ) { controls.folder.appendChild( kit.el( 'option', { value : option.value, text : option.label } ) ) } );
				} );
			} );
		}, run : function( values ) {

			if( values.folder === '' || values.folder === undefined )
				return Promise.resolve( kit.t( 'browser.target-none' ) );

			const pending = files.filter( function( file ) { return through.has( file.id ) === false && missing.has( file.id ) === false } );
			let said = '';

			running = true;

			return pending.reduce( function( chain, file ) {
				return chain.then( function() {

					if( said !== '' || cancelled === true )
						return null;

					return kit.api( 'crm-files/'+ kind, { id : file.id, folder : values.folder } ).then( function( answer ) {

						if( answer.ok === true )
							through.add( file.id );

						// A file that is not there any more (deleted elsewhere since the choice) is left out and said; it must not hold up the files after it, press after press
						else if( answer.status === 404 && answer.body !== null && typeof answer.body === 'object' && answer.body.code === 'crm_files_unknown' )
							missing.add( file.id );
						else
							said = refusal( answer, 'browser.error-'+ kind );
					} );
				} );
			}, Promise.resolve() ).then( function() {

				running = false;

				if( cancelled === true ) {
					finishUp();
					return { done : through.size };
				}

				if( said === '' )
					return { done : through.size };

				return through.size > 0 ? ( through.size === 1 ? kit.t( 'browser.partial-one', said ) : kit.t( 'browser.partial', through.size, said ) ) : said;
			} );
		} } ).then( function( values ) {

			if( values === null ) {
				cancelled = true;

				// A run that is still on its way finishes up itself when it stops; one that is not has nothing more to wait for
				if( running === false && ( through.size > 0 || missing.size > 0 ) )
					finishUp();

				return;
			}

			finishUp();
		} );
	};

	/**
	 *	Delete files with their entries: the bytes go too. The question names how many and how much; the first refusal stops the run and says why
	 *
	 *	@param		{Object}	inner
	 *	@param		{Array}		files
	 *	@param		{Function}	done
	 *
	 *	@return		{void}
	 */
	const browseDelete = function( inner, files, done ) {

		if( files.length === 0 )
			return;

		const bytes = files.reduce( function( sum, file ) { return sum+ file.size }, 0 );

		kit.ask( { title : kit.t( 'browser.delete' ), text : files.length === 1 ? kit.t( 'browser.delete-one', files[0].name, sizeText( bytes ) ) : kit.t( 'browser.delete-many', files.length, sizeText( bytes ) ), yes : kit.t( 'browser.delete' ), danger : true } ).then( function( yes ) {

			if( yes !== true || inner.alive() !== true )
				return;

			let removed = 0;
			let stopped = false;

			files.reduce( function( chain, file ) {
				return chain.then( function() {

					if( stopped === true )
						return null;

					return act( inner, 'crm-files/delete', { id : file.id }, 'browser.error-delete' ).then( function( answer ) {

						if( answer.ok === true )
							removed++;
						else
							stopped = true;
					} );
				} );
			}, Promise.resolve() ).then( function() {

				if( inner.alive() !== true )
					return;

				if( removed > 0 && stopped === false )
					kit.toast( kit.t( removed === 1 ? 'browser.deleted-one' : 'browser.deleted-many', removed ) );

				done();
			} );
		} );
	};

	/**
	 *	The link a customer opens a file at, in a dialog with a button that copies it: the page is the portal's, and a project that has none says so
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	file
	 *
	 *	@return		{void}
	 */
	const browseShare = function( inner, file ) {

		act( inner, 'crm-files/share', { id : file.id }, 'browser.error-share' ).then( function( answer ) {

			if( answer.ok !== true || inner.alive() !== true )
				return;

			const page = block();
			const link = wn.location.origin+ page.base+ answer.body.target;

			kit.dialog( { title : kit.t( 'browser.share' ), text : kit.t( 'browser.share-text', file.name ), pre : link, yes : kit.t( 'browser.copy-link' ) } ).then( function( values ) {

				if( values !== null )
					kit.copyText( link ).then( function( ok ) { kit.toast( kit.t( ok === true ? 'browser.copied' : 'browser.copy-failed' ), ok !== true ) } );
			} );
		} );
	};

	/**
	 *	The files of a folder: the upload, the table with what the owner does with a file, and the buttons for the files that are chosen
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	body						As crm-files/list has it
	 *	@param		{Object}	clients					As crm-files/tree has them: the targets of a move and a copy
	 *
	 *	@return		{void}
	 */
	const drawBrowseFolder = function( inner, body, clients ) {

		const client = String( body.client.id );
		const folder = body.folder;
		const allowed = body.allowed === true;
		const portal = setup().portal;
		const again = function() { inner.route() };
		const notify = kit.el( 'input', { type : 'checkbox', id : 'browse-notify', checked : body.notify === true } );
		const mails = function() { return portal === true && notify.checked === true };
		const view = { client : client, folder : String( folder.id ), clients : clients, folders : [], reload : again };
		const crumb = [ [ browseHash(), kit.t( 'browser.title' ) ], [ browseHash( client ), body.client.title ], [ '', folder.kind === 'project' ? body.project.title : folder.name ] ];
		const zip = function( files ) {

			if( files.length === 0 )
				return;

			const ids = files.map( function( file ) { return file.id } );

			act( inner, 'crm-files/zip', { ids : ids }, 'browser.error-zip' ).then( function( answer ) {

				if( answer.ok === true && inner.alive() === true )
					kit.saveFrom( block().base+ '/crm/files.zip?ids='+ encodeURIComponent( ids.join( ',' ) ) );
			} );
		};

		inner.main.appendChild( browseCrumb( crumb ) );
		inner.main.appendChild( kit.head( crumb[2][1], folder.kind === 'project' ? browseStar( inner, body.project ) : null, allowed === true ? kit.el( 'div', { class : 'actions' }, kit.el( 'button', { type : 'button', class : 'btn', id : 'browse-text-new', text : kit.t( 'browser.new-text' ), on : { click : function() {

				let made = '';

				kit.dialog( { title : kit.t( 'browser.new-text' ), text : kit.t( 'browser.new-text-hint' ), yes : kit.t( 'browser.new-text' ), fields : [ { name : 'name', label : kit.t( 'browser.new-text-label' ), value : '', maxlength : 120, autocomplete : 'off' } ], run : function( values ) {

					if( values.name.trim() === '' )
						return Promise.resolve( kit.t( 'browser.folder-empty' ) );

					return kit.api( 'crm-files/create', { folder : view.folder, name : values.name } ).then( function( answer ) {

						if( answer.ok !== true )
							return refusal( answer, 'browser.error-create' );

						made = answer.body.file.id;

						return { id : made };
					} );
				} } ).then( function( values ) {

					if( values !== null && made !== '' && inner.alive() === true )
						wn.location.hash = browseHash( client, view.folder, made );
				} );
			} } } ) ) : null ) );

		if( allowed === false )
			inner.main.appendChild( kit.note( '', kit.t( 'filetab.forbidden' ) ) );

		if( allowed === true ) {

			if( portal === true && folder.kind === 'project' )
				inner.main.appendChild( kit.el( 'label', { class : 'check', id : 'browse-notify-label' }, notify, ' ', kit.t( 'filetab.notify' ) ) );

			inner.main.appendChild( uploadBlock( inner, { folder : view.folder, limits : body.limits, notify : mails, done : function( sent, failed ) {

				if( sent > 0 || failed > 0 )
					again();
			} } ) );
		}

		const bulk = body.zip === true ? [ { key : 'zip', label : kit.t( 'browser.zip' ), run : zip } ] : [];

		if( allowed === true )
			bulk.push( { key : 'move', label : kit.t( 'browser.move' ), run : function( files ) { browseTarget( inner, 'move', files, view ) } }, { key : 'copy', label : kit.t( 'browser.copy' ), run : function( files ) { browseTarget( inner, 'copy', files, view ) } },
				{ key : 'delete', label : kit.t( 'browser.delete' ), danger : true, run : function( files ) { browseDelete( inner, files, again ) } } );

		// The folders of the client are what a move and a copy offer first; they are read before the first file is asked for, and the list is drawn where they cannot be read
		const spot = kit.el( 'div', { id : 'browse-file-box' } );

		inner.main.appendChild( spot );

		inner.api( 'crm-files/tree', { client : client } ).then( function( answer ) {

			if( inner.alive() !== true )
				return;

			view.folders = answer.ok === true ? answer.body.folders : [];

			spot.appendChild( fileTable( inner, { id : 'browse-files-list', files : body.list, allowed : allowed, removable : false, notify : mails, reload : again, empty : kit.t( 'browser.empty' ), bulk : bulk, items : function( file ) {

				const items = [];

				if( file.text === true && allowed === true )
					items.push( { label : kit.t( 'browser.edit' ), run : function() { wn.location.hash = browseHash( client, view.folder, file.id ) } } );

				if( allowed === true && isGone( file ) === false )
					items.push( { label : kit.t( 'browser.move' ), run : function() { browseTarget( inner, 'move', [ file ], view ) } }, { label : kit.t( 'browser.copy' ), run : function() { browseTarget( inner, 'copy', [ file ], view ) } } );

				if( portal === true && file.share === true )
					items.push( { label : kit.t( 'browser.share' ), run : function() { browseShare( inner, file ) } } );

				if( allowed === true )
					items.push( 'sep', { label : kit.t( 'browser.delete' ), danger : true, run : function() { browseDelete( inner, [ file ], again ) } } );

				return items;
			} } ) );
		} );
	};

	/**
	 *	The editor with the text of a file: the field, the save and the line that says what became of it
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	where					client, folder and file
	 *	@param		{Object}	place					As crm-files/list has it: the names of the client and of the folder
	 *	@param		{Object}	body						As crm-files/read has it
	 *
	 *	@return		{void}
	 */
	const drawEditorBody = function( inner, where, place, body ) {

		const back = browseHash( where.client, where.folder );

		// A file with Windows line ends is shown the way a field holds text (with \n) and written back the way it was: the editor does not turn a file of the owner into another one
		// A file that has both kinds of line end is written back with Windows ones throughout: the editor does not keep a mixture, and one that has Windows ends in it is a Windows file
		const crlf = body.text.indexOf( '\r\n' ) !== -1;
		const shown = body.text.replace( /\r\n/g, '\n' );
		const field = kit.el( 'textarea', { id : 'editor-text', class : 'editor', rows : 24, spellcheck : 'false', 'aria-label' : body.name, value : shown, readonly : body.editable === true ? null : 'readonly' } );
		const save = kit.el( 'button', { type : 'button', class : 'btn primary', id : 'editor-save', text : kit.t( 'browser.editor-save' ), disabled : true } );
		const note = kit.el( 'p', { class : 'state-note', id : 'editor-note', role : 'status' } );
		const form = inner.formOf();
		let sha = body.sha;
		let stored = shown;
		let busy = false;

		const dirty = function() {
			form.dirty = field.value !== stored;
			save.disabled = busy === true || form.dirty !== true || body.editable !== true;
		};

		const run = function() {

			if( busy === true || field.value === stored || body.editable !== true )
				return;

			busy = true;
			save.disabled = true;

			const sent = field.value;

			kit.api( 'crm-files/write', { id : where.file, text : crlf === true ? sent.replace( /\r?\n/g, '\r\n' ) : sent, sha : sha } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				busy = false;

				// What was typed stays in the field where the save is refused: a file that was changed by somebody else since it was read is said with its own sentence, and the person decides what to do with the text
				if( answer.ok !== true ) {
					note.textContent = answer.status === 409 && answer.body !== null && answer.body.code === 'crm_files_changed' ? kit.t( 'browser.editor-changed' ) : refusal( answer, 'browser.error-write' );
					note.className = 'state-note bad';
					dirty();
					return;
				}

				sha = answer.body.sha;
				stored = sent;
				note.textContent = kit.t( 'browser.editor-saved' );
				note.className = 'state-note';
				dirty();
			} );
		};

		field.addEventListener( 'input', dirty );
		field.addEventListener( 'keydown', function( event ) {

			if( ( event.ctrlKey === true || event.metaKey === true ) && String( event.key ).toLowerCase() === 's' ) {
				event.preventDefault();
				run();
			}
		} );
		save.addEventListener( 'click', run );

		inner.main.appendChild( browseCrumb( [ [ browseHash(), kit.t( 'browser.title' ) ], [ browseHash( where.client ), place.client.title ], [ back, place.folder.kind === 'project' ? place.project.title : place.folder.name ], [ '', body.name ] ] ) );
		inner.main.appendChild( kit.head( body.name, kit.el( 'div', { class : 'actions' }, save, kit.link( back, kit.t( 'browser.editor-back' ), { class : 'btn', id : 'editor-back' } ) ) ) );

		if( body.editable !== true )
			inner.main.appendChild( kit.note( '', kit.t( 'browser.editor-'+ ( body.reason === 'utf8' ? 'utf8' : 'big' ) ) ) );

		inner.main.appendChild( note );
		inner.main.appendChild( field );
	};

	/**
	 *	The text editor of a file of the type txt or md: the names it stands under are read first, then the text with the sha that the save gives back
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	where					client, folder and file
	 *
	 *	@return		{void}
	 */
	const drawBrowseEditor = function( inner, where ) {

		browseLoad( inner, 'crm-files/list', { folder : where.folder }, function( place ) {

			inner.api( 'crm-files/read', { id : where.file } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					inner.loadFailed( answer, 'error.load', function() { inner.route() } );
					return;
				}

				drawEditorBody( inner, where, place, answer.body );
			} );
		} );
	};

	/**
	 *	Draw the screen of an address: the page of the surface and the app draw the same
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	where
	 *
	 *	@return		{void}
	 */
	const drawBrowse = function( inner, where ) {

		if( where.view === 'favorites' || where.view === 'clients' ) {
			browseLoad( inner, 'crm-files/tree', {}, function( body ) { ( where.view === 'clients' ? drawBrowseClients : drawBrowseFavorites )( inner, body ) } );
			return;
		}

		if( where.view === 'client' ) {
			browseLoad( inner, 'crm-files/tree', { client : where.client }, function( body ) { drawBrowseClient( inner, body, where.client ) } );
			return;
		}

		if( where.view === 'file' ) {
			drawBrowseEditor( inner, where );
			return;
		}

		browseLoad( inner, 'crm-files/list', { folder : where.folder }, function( body ) {

			// The clients are asked for after the folder: a folder that is not there is the answer of the first
			inner.api( 'crm-files/tree', {} ).then( function( answer ) {

				if( inner.alive() === true )
					drawBrowseFolder( inner, body, answer.ok === true ? answer.body.clients : [] );
			} );
		} );
	};

	crm.pages.add( { key : 'files', hash : 'files', title : function() { return kit.t( 'browser.title' ) }, parse : browseWhere, draw : function( inner, where ) {
		drawBrowse( inner, where );

		return null;
	} } );

	crm.menu.add( { key : 'files', word : function() { return kit.t( 'browser.title' ) }, rank : 65, page : 'files' } );

	crm.apps.add( { key : 'files', route : '/crm/files', home : 'files.home-', where : function( hash ) { return browseWhere( String( hash || '' ).replace( /^#/, '' ) ) ?? { view : 'clients' } }, draw : function( inner, where ) { drawBrowse( inner, where ) } } );

	crm.keys.add( { key : function() { return kit.t( 'files.key' ) }, href : '#files', word : function() { return kit.t( 'files.key-word' ) } } );

}( window, document ) );

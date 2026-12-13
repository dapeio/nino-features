/**
 *	CrmExercises		The library of exercises on the surface of the CRM, the script of the package crm-exercises. It docks to the places the surface offers and to no other: an entry of the rail and the page Exercises behind it - the list
 *						(#exercises), the form of a new exercise (#exercises-new) and one exercise (#exercise-<name>) - with a strip of tabs of its own (the one tab Exercises). An exercise is an element of the type crm-exercises: its name,
 *						description and "hidden" are read and written with the actions elements/* of the endpoint, which ask for the permission of the Elements panel and carry the two windows (`was`, 409 elements_changed and elements_delete_changed);
 *						the media of an exercise - files and links - and the numbers of its assignments are the answers of crm-exercises/library and crm-exercises/media, and the writes (upload, link, label, order, delete, create and revoke a link)
 *						the actions beside them, which ask for the permission of the panel of Files as well. The one request that is no JSON - a chunk of an upload - is a form, as the endpoint takes it.
 *
 *						The name of an exercise is its short name and is text wherever the script has it ('00002' and '2' are two exercises): it is never turned into a number, never used as the key of a plain object, and every
 *						value that came from the server or from a person - titles, descriptions, labels, file names, addresses - enters the page as text or as the value of a control, never as markup. A permission the account lacks is a sentence and no
 *						button; an exercise or a file that is gone, a type or an index that cannot be read, and a list with nothing in it are four different sentences.
 */

( function( wn, dc ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-exercises' );
	const KEY = 'crm-exercises';
	const TYPE = 'crm-exercises';
	const own = crm.state.own( KEY, { q : '', all : false, chunk : 0 } );

	// The addresses: #exercises, #exercises-new, #exercise-<short name of an exercise>
	const NEW = /^exercises-new$/;
	const ONE = /^exercise-([A-Za-z0-9][A-Za-z0-9_-]{0,99})$/;

	// The route of the bytes of a medium for the owner, below the directory the project is served from
	const FILE = '/.crm/exercises/file/';

	// The smallest chunk an upload is cut into when the web server refuses a request with 413: 128 KiB
	const CHUNK_FLOOR = 131072;

	// The flag in the session storage that says the page was reloaded for a stale token, once
	const RELOAD_KEY = 'crm-exercises-csrf-reload';

	// The fields of an exercise the form holds
	const FIELDS = [ 'title', 'description', 'hidden' ];

	// The icons the surface has no drawing of (Lucide, as the workbench draws them): a link, and the arrow that takes something back
	const ICONS = {
		link : [ 'M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71', 'M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71' ],
		'undo-2' : [ 'M9 14 4 9l5-5', 'M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11' ],
	};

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
	 *	The part of the package in the data block: what the account may do, the language the exercises are written in, the size of a chunk
	 *
	 *	@return		{Object}									elements, files, native, chunk
	 */
	const setup = function() {

		const data = kit.data( KEY );
		const given = data !== null && typeof data === 'object' ? data : {};

		return {
			elements : given.elements === true,
			files : given.files === true,
			native : typeof given.native === 'string' ? given.native : '',
			chunk : Number.isInteger( given.chunk ) === true && given.chunk > 0 ? given.chunk : 0,
		};
	};

	/**
	 *	@param		{string}	uri							As elements/list and elements/save have it: /crm-exercises/00001
	 *
	 *	@return		{string}									The short name, as text
	 */
	const idOf = function( uri ) {
		return String( uri ).split( '/' ).pop();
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
	 *	The icon of a button: one the surface draws, else the package's own drawing of it
	 *
	 *	@param		{string}	name
	 *
	 *	@return		{Object}									The svg
	 */
	const iconOf = function( name ) {

		if( Object.hasOwn( ICONS, name ) === false )
			return kit.icon( name );

		const space = 'http://www.w3.org/2000/svg';
		const svg = dc.createElementNS( space, 'svg' );

		[ [ 'class', 'crm-icon' ], [ 'width', '16' ], [ 'height', '16' ], [ 'viewBox', '0 0 24 24' ], [ 'fill', 'none' ], [ 'stroke', 'currentColor' ], [ 'stroke-width', '2' ], [ 'stroke-linecap', 'round' ], [ 'stroke-linejoin', 'round' ], [ 'aria-hidden', 'true' ], [ 'focusable', 'false' ] ].forEach( function( pair ) { svg.setAttribute( pair[0], pair[1] ) } );

		ICONS[name].forEach( function( path ) {

			const shape = dc.createElementNS( space, 'path' );

			shape.setAttribute( 'd', path );
			svg.appendChild( shape );
		} );

		return svg;
	};

	/**
	 *	A button with an icon and a name: the button of the surface where it has the icon, else the same button with the drawing of the package
	 *
	 *	@param		{string}	name						The icon
	 *	@param		{string}	label						What the button does, and for which entry: its title and its aria-label
	 *	@param		{Object}	attrs						As kit.iconButton() takes them
	 *
	 *	@return		{Object}
	 */
	const iconButton = function( name, label, attrs ) {

		if( Object.hasOwn( ICONS, name ) === false )
			return kit.iconButton( name, label, attrs );

		const given = Object.assign( {}, attrs );
		const danger = given.danger === true;

		delete given.danger;

		return kit.el( 'button', Object.assign( given, { type : 'button', class : [ 'iconbtn', danger === true ? 'danger' : '', given.class ?? '' ].filter( function( one ) { return one !== '' } ).join( ' ' ), title : label, 'aria-label' : label } ), iconOf( name ) );
	};

	/**
	 *	The strip of the tabs of the page: one tab, Exercises
	 *
	 *	@return		{Object}
	 */
	const tabs = function() {
		return kit.el( 'div', { class : 'tabs top', role : 'tablist', id : 'exercises-tabs', 'aria-label' : kit.t( 'exercises.tabs' ) },
			kit.el( 'a', { href : '#exercises', role : 'tab', class : 'on', 'aria-selected' : 'true', dataset : { tab : 'exercises' }, text : kit.t( 'exercises.tab-exercises' ) } ) );
	};

	/**
	 *	A screen that could not be read: the head, the strip, and the sentence of the refusal with a button to retry - never an empty list in its place
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	answer
	 *	@param		{string}	fallback				The key of the word for what failed
	 *
	 *	@return		{void}
	 */
	const failedAt = function( inner, answer, fallback ) {

		inner.reveal();
		inner.main.appendChild( inner.head( kit.t( 'exercises.title' ) ) );
		inner.main.appendChild( tabs() );
		inner.main.appendChild( kit.note( 'bad', kit.el( 'span', { id : 'exercises-state', text : kit.failed( answer, fallback ) } ), kit.el( 'button', { type : 'button', class : 'btn sm', id : 'exercises-retry', text : kit.t( 'page.retry' ), on : { click : function() { inner.route() } } } ) ) );
	};

	/**
	 *	The sentence of a permission the account lacks, in the place of what the permission would give
	 *
	 *	@param		{string}	key							The key of the sentence
	 *	@param		{string}	id
	 *
	 *	@return		{Object}
	 */
	const denied = function( key, id ) {
		return kit.note( '', kit.el( 'span', { id : id, text : kit.t( key ) } ) );
	};

	/**
	 *	The exercises of the page: the list of the library with what the type holds of each
	 *
	 *	@param		{Array}		library					The exercises of crm-exercises/library: id, exists, media, assignments, templates
	 *	@param		{Array}		elements				The rows of elements/list: uri, label, values
	 *
	 *	@return		{Array}										id, title, hidden, exists, media, assignments, templates - by name, the ones the type has first
	 */
	const rowsOf = function( library, elements ) {

		const titles = new Map();

		elements.forEach( function( row ) {
			titles.set( idOf( row.uri ), row );
		} );

		const rows = library.map( function( entry ) {

			const id = String( entry.id );
			const found = titles.get( id );
			const values = found !== undefined && found.values !== null && typeof found.values === 'object' ? found.values : {};

			return {
				id : id,
				title : typeof values.title === 'string' ? values.title : '',
				hidden : values.hidden === true,
				exists : entry.exists === true,
				media : Number( entry.media ) || 0,
				assignments : Number( entry.assignments ) || 0,
				templates : Number( entry.templates ) || 0,
			};
		} );

		return rows.filter( function( row ) { return row.exists === true } ).sort( function( a, b ) {
			return ( a.title || a.id ).toLowerCase().localeCompare( ( b.title || b.id ).toLowerCase(), kit.format.locale() === 'de_DE' ? 'de' : 'en', { numeric : true } ) || ( a.id < b.id ? -1 : ( a.id > b.id ? 1 : 0 ) );
		} ).concat( rows.filter( function( row ) { return row.exists !== true } ) );
	};

	// --- The list ------------------------------------------------------------------------------------------------------

	/**
	 *	@param		{Object}	inner
	 *
	 *	@return		{void}
	 */
	const list = function( inner ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		if( setup().elements !== true ) {
			inner.reveal();
			inner.main.appendChild( inner.head( kit.t( 'exercises.title' ) ) );
			inner.main.appendChild( tabs() );
			inner.main.appendChild( denied( 'exercises.denied-elements', 'exercises-denied' ) );
			return;
		}

		Promise.all( [ inner.api( 'crm-exercises/library' ), inner.api( 'elements/list', { type : TYPE, locale : setup().native } ) ] ).then( function( answers ) {

			if( inner.alive() !== true )
				return;

			const failure = answers.find( function( answer ) { return answer.ok !== true } );

			if( failure !== undefined ) {
				failedAt( inner, failure, 'error.load' );
				return;
			}

			drawList( inner, rowsOf( answers[0].body.exercises, answers[1].body.elements ) );
		} );
	};

	/**
	 *	The rows the search and the switch leave
	 *
	 *	@param		{Array}		rows
	 *
	 *	@return		{Array}
	 */
	const shown = function( rows ) {

		const query = own.q.trim().toLowerCase();

		return rows.filter( function( row ) {
			return ( own.all === true || row.hidden === false ) && ( query === '' || ( row.title+ ' '+ row.id ).toLowerCase().includes( query ) );
		} );
	};

	/**
	 *	The table of the list: a row for each exercise, and a row of its own for a name the tables hold that the type has not
	 *
	 *	@param		{Array}		rows
	 *	@param		{Array}		all							The rows before the search
	 *
	 *	@return		{Object}
	 */
	const table = function( rows, all ) {

		const empty = all.length === 0 ? 'exercises.empty' : ( all.some( function( row ) { return row.hidden === true } ) === true && own.all !== true && own.q.trim() === '' ? 'exercises.none-hidden' : 'exercises.none' );

		return kit.cardList( kit.el( 'div', { class : 'card wrap-x' }, kit.el( 'table', { class : 'tbl', id : 'exercises' },
			kit.el( 'thead', {}, kit.el( 'tr', {},
				kit.el( 'th', { scope : 'col', text : kit.t( 'exercises.column-name' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'exercises.column-media' ) } ), kit.el( 'th', { scope : 'col', text : kit.t( 'exercises.column-assigned' ) } ) ) ),
			kit.el( 'tbody', {}, rows.length === 0
				? kit.el( 'tr', { class : 'plain' }, kit.el( 'td', { colspan : '3', class : 'muted', id : 'exercises-empty', text : kit.t( empty ) } ) )
				: rows.map( function( row ) {

					if( row.exists !== true )
						return kit.el( 'tr', { class : 'plain', dataset : { id : row.id, state : 'missing' } },
							kit.el( 'td', { class : 'wrap' }, kit.el( 'span', { text : kit.t( 'exercises.missing-title', row.id ) } ), kit.el( 'span', { class : 'state-note block', text : kit.t( 'exercises.missing-note' ) } ) ),
							kit.el( 'td', { class : 'num', text : String( row.media ) } ),
							kit.el( 'td', { class : 'num', text : String( row.assignments ) } ) );

					return kit.el( 'tr', { dataset : { id : row.id }, on : { click : function() { wn.location.hash = '#exercise-'+ row.id } } },
						kit.el( 'td', { class : 'wrap' }, kit.link( '#exercise-'+ row.id, row.title !== '' ? row.title : row.id ), row.hidden === true ? [ ' ', kit.badge( 'muted', kit.t( 'exercises.f-hidden' ) ) ] : null ),
						kit.el( 'td', { class : 'num', text : String( row.media ) } ),
						kit.el( 'td', { class : 'num' }, String( row.assignments ), row.templates > 0 ? [ ' ', kit.el( 'span', { class : 'state-note', text : kit.t( row.templates === 1 ? 'exercises.cell-templates-one' : 'exercises.cell-templates-many', row.templates ) } ) ] : null ) );
				} ) ) ) ), 'exercises', [ 'id', 'sub:l', 'who:l' ] );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{Array}		rows
	 *
	 *	@return		{void}
	 */
	const drawList = function( inner, rows ) {

		const count = rows.filter( function( row ) { return row.exists === true } ).length;

		inner.reveal();
		inner.main.appendChild( inner.head( kit.t( 'exercises.title' ), kit.el( 'span', { class : 'sub', text : kit.t( count === 1 ? 'exercises.count-one' : 'exercises.count-many', count ) } ), kit.el( 'span', { class : 'grow' } ),
			inner.search( kit.t( 'exercises.search' ), own.q, { input : function( event ) {
				own.q = event.target.value;
				inner.keepSearch( function() { drawList( inner, rows ) }, true );
			} } ),
			kit.link( '#exercises-new', kit.t( 'exercises.new' ), { class : 'btn primary', id : 'exercises-new' } ) ) );
		inner.main.appendChild( tabs() );
		inner.main.appendChild( kit.el( 'div', { class : 'toolbar' }, kit.el( 'label', { class : 'check', id : 'exercises-all-label' },
			kit.el( 'input', { type : 'checkbox', role : 'switch', id : 'exercises-all', checked : own.all === true, on : { change : function( event ) {
				own.all = event.target.checked === true;
				drawList( inner, rows );
				dc.getElementById( 'exercises-all' ).focus();
			} } } ), ' ', kit.el( 'span', { text : kit.t( 'exercises.all' ) } ) ) ) );
		inner.main.appendChild( table( shown( rows ), rows ) );
	};

	// --- The form ------------------------------------------------------------------------------------------------------

	/**
	 *	The values of the fields of an exercise as the form holds them
	 *
	 *	@param		{Object}	map							The global values of elements/get or the element of elements/save
	 *
	 *	@return		{Object}									title, description, hidden
	 */
	const stampOf = function( map ) {

		const given = map !== null && typeof map === 'object' && Array.isArray( map ) === false ? map : {};

		return { title : typeof given.title === 'string' ? given.title : '', description : typeof given.description === 'string' ? given.description : '', hidden : given.hidden === true };
	};

	/**
	 *	The form of an exercise: its name, its description and Hidden
	 *
	 *	A form of an exercise that is there sends what each field held when it was read as `was`, so that the server refuses a field that another window changed meanwhile (409 elements_changed); take() and mine() are the
	 *	two ways on after such a refusal
	 *
	 *	@param		{Object|null}	known				The values of the exercise as elements/get has them; null for a new one
	 *
	 *	@return		{Object}									form, list, posts(), take(), mine() and learn()
	 */
	const makeForm = function( known ) {

		const form = kit.formOf();
		const isNew = known === null;
		const stored = isNew === true ? { title : '', description : '', hidden : false } : Object.assign( {}, known );
		const rows = [
			{ name : 'title', label : kit.t( 'exercises.f-title' ), control : kit.el( 'input', { id : 'f-title', type : 'text', maxlength : '200', autocomplete : 'off', value : stored.title } ) },
			{ name : 'description', label : kit.t( 'exercises.f-description' ), control : kit.el( 'textarea', { id : 'f-description', rows : 8, maxlength : '5000', value : stored.description } ), hint : kit.t( 'form.optional' ) },
			{ name : 'hidden', label : kit.t( 'exercises.f-hidden' ), control : kit.el( 'input', { id : 'f-hidden', type : 'checkbox', checked : stored.hidden === true } ), hint : kit.t( 'exercises.hint-hidden' ) },
		];
		const fields = kit.formList( rows, form );

		/**
		 *	What the form says, checked: the fields that are changed with the values they were read as, or the control that is wrong
		 *
		 *	@return		{Object}								fields, was and typed; or problem ([ control, key of the sentence ])
		 */
		const posts = function() {

			const values = kit.valuesOfForm( form );
			const title = values.title.trim();

			if( title === '' )
				return { problem : [ 'title', 'exercises.err-title' ] };

			const typed = { title : title, description : values.description, hidden : values.hidden === true };
			const post = { fields : {}, was : {}, typed : typed };

			FIELDS.forEach( function( key ) {

				if( isNew === false && typed[key] === stored[key] )
					return;

				post.fields[key] = typed[key];
				post.was[key] = stored[key];
			} );

			return post;
		};

		/**
		 *	Take the stored version of fields: the controls hold it and the form has read it, so that what was typed in these fields is gone and the save sends them only where they are changed once more
		 *
		 *	@param		{Object}	theirs					The stored values
		 *	@param		{Array}		keys						The fields
		 *
		 *	@return		{void}
		 */
		const take = function( theirs, keys ) {

			const values = stampOf( theirs );

			keys.forEach( function( key ) {

				stored[key] = values[key];

				if( key === 'hidden' )
					form.controls.hidden.checked = values.hidden;
				else
					form.controls[key].value = values[key];
			} );

			// What is typed in the other fields is still to be saved; where nothing is, the form holds nothing unstored and the page does not ask when it is left
			form.dirty = FIELDS.some( function( key ) { return ( key === 'hidden' ? form.controls.hidden.checked === true : form.controls[key].value ) !== stored[key] } );
		};

		/**
		 *	Keep what was typed in fields that another window changed: the form has read the stored version of them, so the next save writes this one over it
		 *
		 *	@param		{Object}	theirs
		 *	@param		{Array}		keys
		 *
		 *	@return		{void}
		 */
		const mine = function( theirs, keys ) {

			const values = stampOf( theirs );

			keys.forEach( function( key ) { stored[key] = values[key] } );
		};

		/**
		 *	What the server says it holds after a save: the form is clean, the controls show what is kept
		 *
		 *	@param		{Object}	element					The element of the answer
		 *	@param		{Array}		keys						The fields that were sent
		 *
		 *	@return		{void}
		 */
		const learn = function( element, keys ) {

			const values = stampOf( element );

			keys.forEach( function( key ) {

				stored[key] = values[key];

				if( key === 'hidden' )
					form.controls.hidden.checked = values.hidden;
				else if( form.controls[key].value !== values[key] )
					form.controls[key].value = values[key];
			} );

			form.dirty = false;
		};

		return { form : form, list : fields, posts : posts, take : take, mine : mine, learn : learn, stored : stored };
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
	 *	A value of a field as a conflict says it: Yes and No for a switch, a field that holds nothing says so
	 *
	 *	@param		{string}	key
	 *	@param		{*}				value
	 *
	 *	@return		{string}
	 */
	const said = function( key, value ) {

		if( key === 'hidden' )
			return kit.t( value === true ? 'exercises.conflict-yes' : 'exercises.conflict-no' );

		const text = typeof value === 'string' ? value : '';

		return text === '' ? kit.t( 'exercises.conflict-empty' ) : text;
	};

	/**
	 *	Say that another window changed the exercise: what stands there and what is held here for each field that differs, and the two ways on. Nothing that was typed is dropped before one of them is pressed
	 *
	 *	@param		{Object}	view
	 *	@param		{Object}	answer					The refusal
	 *	@param		{string}	kind						save or delete
	 *	@param		{Array}		keys						The fields that differ
	 *	@param		{Object}	theirs					What stands there: title, description, hidden
	 *	@param		{Object}	held						What is held here
	 *	@param		{Function}	mine						What the person's own version does
	 *	@param		{Function}	take						What the stored version does
	 *
	 *	@return		{Object}									The head of the box, where the focus is
	 */
	const conflicted = function( view, answer, kind, keys, theirs, held, mine, take ) {

		const title = kit.el( 'h3', { id : 'exercise-conflict-title', tabindex : '-1', text : kit.t( 'exercises.conflict-title' ) } );

		// The refusal lists the fields by their keys: the sentence names them as the form does
		if( answer.body !== null && typeof answer.body === 'object' && Array.isArray( answer.body.params ) === true )
			answer.body.params = answer.body.params.map( function( names ) {
				return String( names ).split( ', ' ).map( function( name ) { return FIELDS.includes( name ) === true ? kit.t( 'exercises.f-'+ name ) : name } ).join( ', ' );
			} );

		const choose = function( button, run ) {
			button.addEventListener( 'click', function() {
				button.disabled = true;
				run();
			} );
			return button;
		};

		kit.clear( view.conflict );
		view.conflict.appendChild( kit.el( 'section', { class : 'card pad', role : 'group', 'aria-labelledby' : 'exercise-conflict-title' }, title,
			kit.note( 'bad', kit.errorText( answer, kind === 'save' ? 'exercises.error-save' : 'exercises.error-delete' ) ),
			kit.el( 'p', { class : 'state-note', text : kit.t( 'exercises.conflict-help-'+ kind ) } ),
			keys.length === 0 ? null : kit.kv( keys.map( function( key ) {
				return [ kit.t( 'exercises.f-'+ key ), kit.el( 'div', {},
					kit.el( 'div', {}, kit.el( 'span', { class : 'state-note', text : kit.t( 'exercises.conflict-theirs' ) } ), ' ', kit.el( 'span', { class : 'pre', text : said( key, theirs[key] ) } ) ),
					kit.el( 'div', {}, kit.el( 'span', { class : 'state-note', text : kit.t( kind === 'save' ? 'exercises.conflict-yours' : 'exercises.conflict-read' ) } ), ' ', kit.el( 'span', { class : 'pre', text : said( key, held[key] ) } ) ) ) ];
			} ) ),
			kit.el( 'div', { class : 'actions top' },
				choose( kit.el( 'button', { type : 'button', class : 'btn '+ ( kind === 'delete' ? 'danger' : 'primary' ), id : 'exercise-conflict-mine', text : kit.t( kind === 'save' ? 'exercises.conflict-mine' : 'exercises.conflict-delete' ) } ), mine ),
				choose( kit.el( 'button', { type : 'button', class : 'btn', id : 'exercise-conflict-take', text : kit.t( kind === 'save' ? 'exercises.conflict-take' : 'exercises.conflict-keep' ) } ), take ) ) ) );
		title.focus();

		return title;
	};

	/**
	 *	Whether an answer is the refusal of a save or a delete that another window made: 409 with what is stored
	 *
	 *	@param		{Object}	answer
	 *	@param		{string}	code
	 *
	 *	@return		{boolean}
	 */
	const changedBy = function( answer, code ) {

		const body = answer.body !== null && typeof answer.body === 'object' ? answer.body : null;

		return answer.ok !== true && answer.status === 409 && body !== null && body.code === code && body.stored !== null && typeof body.stored === 'object';
	};

	// --- A new exercise ------------------------------------------------------------------------------------------------

	/**
	 *	The screen of a new exercise: #exercises-new
	 *
	 *	@param		{Object}	inner
	 *
	 *	@return		{void}
	 */
	const draftNew = function( inner ) {

		const rights = setup();

		inner.reveal();

		if( rights.elements !== true || rights.native === '' ) {
			inner.main.appendChild( inner.head( kit.t( 'exercises.new-title' ) ) );
			inner.main.appendChild( tabs() );
			inner.main.appendChild( denied( 'exercises.denied-elements', 'exercises-denied' ) );
			return;
		}

		const made = makeForm( null );
		const form = made.form;
		const create = kit.el( 'button', { type : 'submit', class : 'btn primary', id : 'exercise-create', title : kit.t( 'save.shortcut' ), text : kit.t( 'exercises.create' ) } );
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

			// The number of a new exercise comes from the type: no name is posted
			inner.api( 'elements/save', { type : TYPE, uri : '', locale : rights.native, isNew : true, fields : result.fields } ).then( function( answer ) {

				creating = false;
				create.disabled = false;

				if( answer.ok !== true ) {
					inner.refuseAt( form, answer, 'exercises.error-save' );
					return;
				}

				kit.toast( kit.t( 'exercises.made', result.typed.title ) );

				if( inner.alive() === true ) {
					form.dirty = false;
					wn.location.hash = '#exercise-'+ idOf( answer.body.element['.uri'] );
				}
			} );
		};

		const box = kit.el( 'form', { id : 'exercise-form', novalidate : 'novalidate', on : { submit : submit } },
			inner.head( kit.t( 'exercises.new-title' ), kit.el( 'span', { class : 'grow' } ), kit.link( '#exercises', kit.t( 'form.cancel' ), { class : 'btn', id : 'exercise-abort' } ), create ),
			kit.el( 'div', { class : 'card pad' }, made.list ) );

		inner.main.appendChild( inner.crumb( '#exercises', kit.t( 'exercises.title' ), kit.t( 'exercises.new-title' ) ) );
		inner.main.appendChild( box );
		kit.submitter( 'new-exercise', box, create, function() { return form.dirty === true } );
		form.controls.title.focus();
	};

	// --- One exercise --------------------------------------------------------------------------------------------------

	/**
	 *	The name a medium is shown by: its label, else the name of its file, else its address
	 *
	 *	@param		{Object}	medium
	 *
	 *	@return		{string}
	 */
	const nameOf = function( medium ) {
		return medium.label !== '' ? medium.label : ( medium.name !== '' ? medium.name : ( medium.url !== '' ? medium.url : String( medium.id ) ) );
	};

	/**
	 *	The address of the bytes of a medium for the owner
	 *
	 *	@param		{Object}	medium
	 *	@param		{boolean}	[saved]					Whether the file is to be saved and not shown
	 *
	 *	@return		{string}
	 */
	const fileHref = function( medium, saved ) {
		return block().base+ FILE+ String( medium.id )+ ( saved === true ? '?download=1' : '' );
	};

	/**
	 *	The address of the link of a medium: the one the server wrote, else the one the page builds from where it is - its origin, the directory of the project and the path the server gave
	 *
	 *	@param		{Object}	share						url and path
	 *
	 *	@return		{string}
	 */
	const linkOf = function( share ) {
		return typeof share.url === 'string' && share.url !== '' ? share.url : wn.location.origin+ block().base+ share.path;
	};

	/**
	 *	A link to a page of the web or to the bytes of a medium, in a tab of its own; an address that is no https address is shown as text and is no link
	 *
	 *	@param		{string}	href
	 *	@param		{string}	text
	 *	@param		{Object}	[attrs]
	 *
	 *	@return		{Object}
	 */
	const outside = function( href, text, attrs ) {

		if( /^(?:https:\/\/|\/)/i.test( href ) === false || href.startsWith( '//' ) === true )
			return kit.el( 'span', { class : 'pre', text : text } );

		return kit.el( 'a', Object.assign( { href : href, target : '_blank', rel : 'noopener noreferrer', text : text }, attrs || {} ) );
	};

	/**
	 *	What a person looks at or plays of a medium: the picture, the player with the way to save the file, the link - or the sentence of why there is nothing to look at
	 *
	 *	@param		{Object}	medium
	 *
	 *	@return		{Object|null}
	 */
	const viewOf = function( medium ) {

		if( medium.kind === 'link' )
			return kit.el( 'p', { class : 'media-view wrap' }, outside( medium.url, medium.url, { class : 'media-open' } ) );

		if( medium.state === 'gone' )
			return kit.el( 'p', { class : 'state-note bad media-view', dataset : { state : 'gone' }, text : kit.t( 'exercises.gone' ) } );

		if( medium.state === 'missing' )
			return kit.el( 'p', { class : 'state-note bad media-view', dataset : { state : 'missing' }, text : kit.t( 'exercises.file-missing' ) } );

		if( medium.state !== 'ok' )
			return kit.el( 'p', { class : 'state-note bad media-view', dataset : { state : 'unreadable' }, text : kit.t( 'exercises.file-unreadable' ) } );

		const src = fileHref( medium, false );
		const name = nameOf( medium );

		if( medium.kind === 'image' )
			return kit.el( 'div', { class : 'media-view' },
				kit.el( 'img', { src : src, alt : name, loading : 'lazy', width : medium.width > 0 ? String( medium.width ) : null, height : medium.height > 0 ? String( medium.height ) : null, class : 'media-image' } ),
				kit.el( 'div', { class : 'media-links' }, outside( src, kit.t( 'exercises.open-image' ), { class : 'media-open' } ) ) );

		if( medium.kind === 'pdf' )
			return kit.el( 'div', { class : 'media-view' }, kit.el( 'div', { class : 'media-links' }, outside( src, kit.t( 'exercises.open-pdf' ), { class : 'media-open' } ), kit.el( 'a', { href : fileHref( medium, true ), class : 'media-save', text : kit.t( 'exercises.download' ) } ) ) );

		// Not every browser plays every format (mov, flac, aiff): the way to save the file stands beside each player. Nothing is loaded before the person asks
		if( medium.kind === 'video' || medium.kind === 'audio' )
			return kit.el( 'div', { class : 'media-view' },
				kit.el( medium.kind === 'video' ? 'video' : 'audio', { src : src, controls : '', preload : 'none', 'aria-label' : name, class : 'media-player' } ),
				kit.el( 'div', { class : 'media-links' }, kit.el( 'a', { href : fileHref( medium, true ), class : 'media-save', text : kit.t( 'exercises.download' ) } ) ) );

		return kit.el( 'p', { class : 'state-note media-view', dataset : { state : 'kind' }, text : kit.t( 'exercises.kind-unknown' ) } );
	};

	/**
	 *	The word of the kind of a medium
	 *
	 *	@param		{string}	kind
	 *
	 *	@return		{string}
	 */
	const kindWord = function( kind ) {
		return kit.has( 'exercises.kind-'+ kind ) === true && [ 'image', 'pdf', 'video', 'audio', 'link' ].includes( kind ) === true ? kit.t( 'exercises.kind-'+ kind ) : kit.t( 'exercises.kind-other' );
	};

	/**
	 *	Post a chunk of a file as the part chunk: the kit posts JSON only, and a file is the one request of the page that is a form. The answer has the shape api() gives, and a session that ended and a token that
	 *	is stale are handled as the core handles them for every other action - the dialog of the session, and the page reloaded once
	 *
	 *	@param		{Object}	data						The fields of the chunk
	 *	@param		{Object}	chunk						A Blob
	 *
	 *	@return		{Promise}									{ ok, status, body, handled }; a request that did not arrive has status 0
	 */
	const sendChunk = function( data, chunk ) {

		const form = new wn.FormData();
		const page = block();

		form.append( 'action', 'crm-exercises/media-upload' );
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

				// A token that is not this session's: the page is reloaded, once, and what it still gets then is the person's to read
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
	 *	Send the files a person chose, one after the other, each in chunks, with the progress of each in its own line. A refusal of Files - the quota, the type, the size - is a sentence of the package that says where to change it
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *	@param		{Array}		chosen					The File objects
	 *	@param		{Object}	progress				Where the progress is drawn
	 *	@param		{Function}	finish					Called when the run is over, the button is free
	 *
	 *	@return		{void}
	 */
	const sendFiles = function( inner, view, chosen, progress, finish ) {

		const rights = setup();
		let sent = 0;
		let failed = 0;

		kit.clear( progress );
		progress.hidden = false;

		// Every file has its line from the start: the ones that are not at their turn yet wait in it
		const lines = chosen.map( function( file ) {

			const status = kit.el( 'small', { text : kit.t( 'exercises.upload-waiting' ) } );
			const bar = kit.el( 'progress', { max : '100', value : 0, 'aria-label' : kit.t( 'exercises.upload-progress', file.name ) } );
			const row = kit.el( 'li', { class : 'up-row', dataset : { state : 'waiting' } }, kit.el( 'strong', { text : file.name } ), status, bar );

			progress.appendChild( row );

			return { row : row, status : status, bar : bar };
		} );

		// The run belongs to no screen: a person who goes to another screen leaves it running, and the toast that says how it went comes all the same. Only what is drawn on the screen asks whether it is still there
		const over = function() {

			finish();

			if( sent > 0 )
				kit.toast( kit.t( sent === 1 ? 'exercises.upload-sent-one' : 'exercises.upload-sent-many', sent ) );
			else if( failed > 0 && inner.alive() !== true )
				kit.toast( kit.t( 'exercises.upload-failed' ), true );

			// What the server holds is what the list shows, in the order it holds it
			if( sent > 0 && inner.alive() === true )
				view.reload();
		};

		const go = function( at ) {

			if( at === chosen.length ) {
				over();
				return;
			}

			const file = chosen[at];
			const line = lines[at];
			const fail = function( text ) {
				failed++;
				line.row.dataset.state = 'failed';
				line.status.textContent = text;
				go( at + 1 );
			};

			if( file.size < 1 )
				return fail( kit.t( 'exercises.upload-empty' ) );

			let parts = chunksOf( file.size, own.chunk > 0 ? Math.min( own.chunk, rights.chunk ) : rights.chunk );
			let id = '';

			if( parts.length === 0 )
				return fail( kit.t( 'exercises.upload-failed' ) );

			line.row.dataset.state = 'sending';
			line.status.textContent = kit.t( 'exercises.upload-sending' );

			const next = function( index ) {

				sendChunk( { exercise : view.id, name : file.name, size : file.size, upload : id, index : index, count : parts.length, label : '' }, file.slice( parts[index][0], parts[index][1] ) ).then( function( answer ) {

					if( answer.status === 413 ) {

						const smaller = halveChunk( parts[0][1] - parts[0][0] );

						// A refusal that names its cause (a code with a sentence) says it; one that does not is the web server's
						if( smaller === 0 )
							return fail( answer.body !== null && typeof answer.body === 'object' && typeof answer.body.code === 'string' && kit.has( 'error.'+ answer.body.code ) === true ? kit.errorText( answer, 'exercises.upload-failed' ) : kit.t( 'exercises.upload-floor' ) );

						own.chunk = smaller;
						parts = chunksOf( file.size, smaller );
						id = '';
						line.bar.value = 0;
						line.status.textContent = kit.t( 'exercises.upload-smaller' );
						next( 0 );
						return;
					}

					// The session ended: the dialog of the session is open - once, because the run stops here - and the files that did not go are said, with their number, not dropped
					if( answer.status === 401 && answer.handled === true ) {

						const rest = chosen.length - at;

						failed += rest;
						line.row.dataset.state = 'failed';
						line.status.textContent = kit.t( 'exercises.upload-session' );
						lines.slice( at + 1 ).forEach( function( other ) {
							other.row.dataset.state = 'failed';
							other.status.textContent = kit.t( 'exercises.upload-not-sent' );
						} );
						kit.toast( kit.t( rest === 1 ? 'exercises.upload-cut-one' : 'exercises.upload-cut-many', rest ), true );
						over();
						return;
					}

					if( answer.ok !== true )
						return fail( kit.errorText( answer, 'exercises.upload-failed' ) );

					if( answer.body !== null && typeof answer.body.upload === 'string' )
						id = answer.body.upload;

					line.bar.value = Math.floor( parts[index][1] * 100 / file.size );

					if( index + 1 < parts.length ) {
						next( index + 1 );
						return;
					}

					line.row.dataset.state = 'done';
					line.status.textContent = kit.t( 'exercises.upload-done' );
					sent++;

					go( at + 1 );
				} );
			};

			next( 0 );
		};

		go( 0 );
	};

	/**
	 *	The box of an upload: the file input, the button and the list of the progress. The files can be dropped on the box as well
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{Object}
	 */
	const uploadBlock = function( inner, view ) {

		const input = kit.el( 'input', { type : 'file', multiple : true, id : 'upload-input', 'aria-label' : kit.t( 'exercises.upload-choose' ) } );
		const progress = kit.el( 'ul', { class : 'up-list', id : 'upload-list', hidden : true } );
		const send = kit.el( 'button', { type : 'button', class : 'btn primary', id : 'upload-send', text : kit.t( 'exercises.upload-send' ), disabled : true } );
		let running = false;

		const run = function( chosen ) {

			if( running === true || chosen.length === 0 )
				return;

			running = true;
			send.disabled = true;

			sendFiles( inner, view, chosen, progress, function() {
				running = false;
				input.value = '';
				send.disabled = true;
			} );
		};

		input.addEventListener( 'change', function() { send.disabled = running === true || input.files === null || input.files.length === 0 } );
		send.addEventListener( 'click', function() { run( Array.from( input.files || [] ) ) } );

		const box = kit.el( 'div', { class : 'upload-box', id : 'upload-box', on : {
			dragover : function( event ) { event.preventDefault(); box.classList.add( 'over' ) },
			dragleave : function() { box.classList.remove( 'over' ) },
			drop : function( event ) {
				event.preventDefault();
				box.classList.remove( 'over' );
				run( Array.from( event.dataTransfer === undefined || event.dataTransfer === null ? [] : event.dataTransfer.files ) );
			}
		} }, kit.el( 'p', { class : 'state-note', text : kit.t( 'exercises.upload-hint' ) } ), kit.el( 'div', { class : 'actions' }, input, send ), progress );

		return box;
	};

	/**
	 *	The card of the media of an exercise: what is uploaded and added, and the list of the media in their order, each with what a person looks at or plays, its label, its place in the order, its link to share and the way to delete it
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view						id, media (as crm-exercises/media has them), mediaFailed (the refusal where they could not be read)
	 *
	 *	@return		{Object}
	 */
	const mediaCard = function( inner, view ) {

		const rights = setup();
		const tools = kit.el( 'div', { id : 'media-tools' } );
		const rows = kit.el( 'div', { id : 'media-rows' } );
		const card = kit.el( 'div', { class : 'card pad', id : 'exercise-media' }, kit.el( 'h3', { text : kit.t( 'exercises.media' ) } ), tools, rows );
		let busy = false;

		/**
		 *	Post a change of the media, one at a time: a second press while the first is out does nothing
		 *
		 *	@param		{string}	action
		 *	@param		{Object}	data
		 *	@param		{string}	fallback
		 *
		 *	@return		{Promise}								The answer; ok false for a request that was not made
		 */
		const change = function( action, data, fallback ) {

			if( busy === true )
				return Promise.resolve( { ok : false, status : 0, body : null, handled : true } );

			busy = true;

			return kit.call( action, data, fallback ).then( function( answer ) {
				busy = false;
				return answer;
			} );
		};

		/**
		 *	The list as the server says it is where a change found it was another: nothing was written, and the person sees what stands there
		 *
		 *	@param		{Object}	answer
		 *
		 *	@return		{boolean}								Whether the answer carried a list that is drawn
		 */
		const reread = function( answer ) {

			if( answer.status !== 409 || answer.body === null || typeof answer.body !== 'object' || Array.isArray( answer.body.media ) === false || inner.alive() !== true )
				return false;

			view.media = answer.body.media;
			drawRows( null );

			return true;
		};

		/**
		 *	@param		{number}	id
		 *
		 *	@return		{Object|undefined}
		 */
		const find = function( id ) {
			return view.media.find( function( medium ) { return medium.id === id } );
		};

		/**
		 *	Draw the list anew, with the focus on a button of a row where the person was
		 *
		 *	@param		{Object|null}	focus				id and act of the button
		 *
		 *	@return		{void}
		 */
		const drawRows = function( focus ) {

			kit.clear( rows );

			if( view.mediaFailed !== null ) {
				rows.appendChild( kit.note( 'bad', kit.el( 'span', { id : 'media-state', text : kit.errorText( view.mediaFailed, 'exercises.error-media' ) } ) ) );
				return;
			}

			if( view.media.length === 0 ) {
				rows.appendChild( kit.el( 'p', { class : 'state-note', id : 'media-empty', text : kit.t( 'exercises.media-empty' ) } ) );
				return;
			}

			rows.appendChild( kit.el( 'ul', { class : 'media-list', id : 'media-list' }, view.media.map( function( medium, at ) { return mediaRow( medium, at ) } ) ) );

			if( focus !== null && focus !== undefined ) {

				const row = Array.from( rows.querySelectorAll( 'li' ) ).find( function( one ) { return one.dataset.id === String( focus.id ) } );

				// The button that was pressed, or - where it is off, as the up of a medium that stands first - the other way of moving it, or the first button of the row that is on: the focus is never left on nothing
				const wanted = [ focus.act, { up : 'down', down : 'up' }[focus.act] ].map( function( act ) { return row === undefined || act === undefined ? null : row.querySelector( '[data-act="'+ act+ '"]' ) } );
				const target = wanted.find( function( one ) { return one !== null && one.disabled !== true } ) ?? ( row === undefined ? null : Array.from( row.querySelectorAll( 'button' ) ).find( function( one ) { return one.disabled !== true } ) );

				if( target !== undefined && target !== null )
					target.focus();
			}
		};

		const move = function( at, step ) {

			const ids = view.media.map( function( medium ) { return medium.id } );
			const was = ids.slice();
			const mine = ids[at];

			ids.splice( at, 1 );
			ids.splice( at + step, 0, mine );

			change( 'crm-exercises/media-move', { exercise : view.id, ids : ids, was : was }, 'exercises.error-move' ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				if( answer.ok !== true ) {
					reread( answer );
					return;
				}

				view.media = answer.body.media;
				kit.toast( kit.t( 'exercises.moved' ) );
				drawRows( { id : mine, act : step < 0 ? 'up' : 'down' } );
			} );
		};

		const relabel = function( medium ) {

			// The label the server held when the person read it: after a refusal it is the one the server holds now, so that the next save is a decision about that one
			let was = medium.label;

			kit.dialog( { title : kit.t( 'exercises.label-change' ), fields : [ { name : 'label', label : kit.t( 'exercises.label-field' ), value : medium.label, maxlength : 200, hint : kit.t( 'exercises.label-hint' ), autocomplete : 'off' } ], yes : kit.t( 'form.save' ), shortcut : true, run : function( values ) {

				return kit.api( 'crm-exercises/media-label', { id : medium.id, label : values.label, was : was } ).then( function( answer ) {

					if( answer.ok === true ) {

						const found = find( medium.id );

						Object.assign( medium, answer.body.media );

						if( found !== undefined )
							Object.assign( found, answer.body.media );

						return true;
					}

					// Another window gave it another label: the dialog keeps what was typed and says what stands there; Save writes this version over it, Cancel keeps the stored one
					if( answer.status === 409 && answer.body !== null && Array.isArray( answer.body.media ) === true ) {

						const stored = answer.body.media.find( function( one ) { return one.id === medium.id } );

						if( inner.alive() === true ) {
							view.media = answer.body.media;
							drawRows( null );
						}

						if( stored !== undefined ) {
							was = stored.label;
							return kit.t( 'exercises.label-conflict', stored.label === '' ? kit.t( 'exercises.conflict-empty' ) : stored.label );
						}
					}

					return kit.errorText( answer, 'exercises.error-label' );
				} );
			} } ).then( function( values ) {

				if( values !== null && inner.alive() === true ) {
					kit.toast( kit.t( 'exercises.label-saved' ) );
					drawRows( { id : medium.id, act : 'label' } );
				}
			} );
		};

		const makeLink = function( medium ) {

			change( 'crm-exercises/share-make', { id : medium.id }, 'exercises.error-share' ).then( function( answer ) {

				if( inner.alive() !== true || answer.ok !== true )
					return;

				const found = find( medium.id );

				if( found !== undefined )
					found.share = { path : answer.body.path, url : answer.body.url };

				kit.toast( kit.t( 'exercises.link-made' ) );
				drawRows( { id : medium.id, act : 'copy' } );
			} );
		};

		const revokeLink = function( medium ) {

			kit.ask( { title : kit.t( 'exercises.link-revoke-title' ), text : kit.t( 'exercises.link-revoke-text' ), yes : kit.t( 'exercises.link-revoke' ), danger : true } ).then( function( yes ) {

				if( yes !== true || inner.alive() !== true )
					return;

				change( 'crm-exercises/share-revoke', { id : medium.id }, 'exercises.error-unshare' ).then( function( answer ) {

					if( inner.alive() !== true || answer.ok !== true )
						return;

					const found = find( medium.id );

					if( found !== undefined )
						found.share = null;

					kit.toast( kit.t( 'exercises.link-revoked' ) );
					drawRows( { id : medium.id, act : 'share' } );
				} );
			} );
		};

		/**
		 *	Put the link of a medium on the clipboard and say so; where the browser has none, show the link selected for the person to copy
		 *
		 *	@param		{Object}	medium
		 *	@param		{Object}	line						Where it is said
		 *
		 *	@return		{void}
		 */
		const copyLink = function( medium, line ) {

			const link = linkOf( medium.share );

			kit.copyText( link ).then( function( copied ) {

				if( inner.alive() !== true )
					return;

				kit.clear( line );

				if( copied === true ) {
					line.textContent = kit.t( 'exercises.link-copied' );
					kit.toast( kit.t( 'exercises.link-copied' ) );
					return;
				}

				const field = kit.el( 'input', { type : 'text', readonly : 'readonly', class : 'media-link', value : link, 'aria-label' : kit.t( 'exercises.link-field' ) } );

				field.readOnly = true;
				line.appendChild( field );
				line.appendChild( kit.el( 'span', { class : 'state-note block', text : kit.t( 'exercises.copy-selected' ) } ) );
				field.focus();
				field.select();
			} );
		};

		const remove = function( medium ) {

			const name = nameOf( medium );

			kit.ask( { title : kit.t( 'exercises.media-delete' ), text : kit.t( medium.kind === 'link' ? 'exercises.media-delete-link' : 'exercises.media-delete-file', name ), yes : kit.t( 'exercises.media-delete' ), danger : true } ).then( function( yes ) {

				if( yes !== true || inner.alive() !== true )
					return;

				change( 'crm-exercises/media-delete', { id : medium.id }, 'exercises.error-remove' ).then( function( answer ) {

					if( inner.alive() !== true )
						return;

					if( answer.ok !== true ) {

						// A medium that is gone already is gone: the list is fetched anew
						if( answer.status === 404 )
							view.reload();

						return;
					}

					view.media = view.media.filter( function( one ) { return one.id !== medium.id } );
					kit.toast( kit.t( answer.body.file === 'kept' ? 'exercises.media-kept' : 'exercises.media-deleted' ), answer.body.file === 'kept' );
					drawRows( null );

					const first = tools.querySelector( 'button, input' );

					if( first !== null && first !== undefined )
						first.focus();
				} );
			} );
		};

		const mediaRow = function( medium, at ) {

			const name = nameOf( medium );
			const named = function( word ) { return kit.t( 'exercises.action-of', word, name ) };
			const line = kit.el( 'div', { class : 'media-copy', role : 'status' } );
			const buttons = [];
			const act = function( icon, word, key, run, attrs ) {

				const button = iconButton( icon, named( word ), Object.assign( { dataset : { act : key }, on : { click : run } }, attrs || {} ) );

				buttons.push( button );

				return button;
			};

			if( rights.files === true )
				act( 'pencil', kit.t( 'exercises.label-change' ), 'label', function() { relabel( medium ) } );

			if( medium.share === null && rights.files === true && medium.kind !== 'link' && medium.state === 'ok' )
				act( 'link', kit.t( 'exercises.link-make' ), 'share', function() { makeLink( medium ) } );

			if( medium.share !== null && typeof medium.share === 'object' )
				act( 'copy', kit.t( 'exercises.link-copy' ), 'copy', function() { copyLink( medium, line ) } );

			if( medium.share !== null && typeof medium.share === 'object' && rights.files === true )
				act( 'undo-2', kit.t( 'exercises.link-revoke' ), 'unshare', function() { revokeLink( medium ) } );

			if( rights.files === true ) {
				act( 'arrow-up', kit.t( 'exercises.media-up' ), 'up', function() { move( at, -1 ) }, { disabled : at === 0 } );
				act( 'arrow-down', kit.t( 'exercises.media-down' ), 'down', function() { move( at, 1 ) }, { disabled : at === view.media.length - 1 } );
				act( 'trash-2', kit.t( 'exercises.media-delete' ), 'delete', function() { remove( medium ) }, { danger : true } );
			}

			return kit.el( 'li', { class : 'media-row', dataset : { id : medium.id, kind : medium.kind, state : medium.state } },
				kit.el( 'div', { class : 'media-head' }, kit.badge( 'muted', kindWord( medium.kind ) ), kit.el( 'strong', { class : 'media-name', text : name } ),
					medium.kind !== 'link' && medium.label !== '' && medium.name !== '' ? kit.el( 'span', { class : 'state-note', text : medium.name+ ( medium.size > 0 ? ' · '+ sizeText( medium.size ) : '' ) } ) : ( medium.kind !== 'link' && medium.size > 0 ? kit.el( 'span', { class : 'state-note', text : sizeText( medium.size ) } ) : null ),
					medium.share !== null && typeof medium.share === 'object' ? kit.badge( 'info', kit.t( 'exercises.link-on' ) ) : null ),
				viewOf( medium ),
				line,
				buttons.length === 0 ? null : kit.el( 'div', { class : 'actions media-actions' }, buttons ) );
		};

		// What the account may do with the files is said in a sentence where it may not, and its buttons are left out
		if( rights.files !== true )
			tools.appendChild( denied( 'exercises.denied-files', 'media-denied' ) );
		else {
			tools.appendChild( uploadBlock( inner, view ) );
			tools.appendChild( kit.el( 'div', { class : 'actions top' }, kit.el( 'button', { type : 'button', class : 'btn', id : 'media-link-add', text : kit.t( 'exercises.link-add' ), on : { click : function() {

				kit.dialog( { title : kit.t( 'exercises.link-add' ), text : kit.t( 'exercises.link-add-text' ), fields : [
					{ name : 'url', label : kit.t( 'exercises.link-address' ), maxlength : 500, hint : kit.t( 'exercises.link-address-hint' ), autocomplete : 'off' },
					{ name : 'label', label : kit.t( 'exercises.label-field' ), maxlength : 200, hint : kit.t( 'form.optional' ), autocomplete : 'off' },
				], yes : kit.t( 'exercises.link-add' ), shortcut : true, run : function( values ) {

					return kit.api( 'crm-exercises/media-link', { exercise : view.id, url : values.url, label : values.label } ).then( function( answer ) {

						if( answer.ok === true ) {

							if( inner.alive() === true )
								view.media.push( answer.body.media );

							return true;
						}

						return kit.errorText( answer, 'exercises.error-link' );
					} );
				} } ).then( function( values ) {

					if( values !== null && inner.alive() === true ) {
						kit.toast( kit.t( 'exercises.link-added' ) );
						drawRows( null );
					}
				} );
			} } } ) ) );
		}

		view.drawMedia = drawRows;
		drawRows( null );

		return card;
	};

	/**
	 *	The card of what the exercise is assigned to: the plans of the clients and the standard plans, so that a refusal to delete it is understood
	 *
	 *	@param		{Object}	entry						The exercise as crm-exercises/library has it, or undefined
	 *
	 *	@return		{Object}
	 */
	const assignedCard = function( entry ) {

		const items = entry === undefined ? 0 : Number( entry.assignments ) || 0;
		const templates = entry === undefined ? 0 : Number( entry.templates ) || 0;

		return kit.el( 'div', { class : 'card pad', id : 'exercise-assigned' }, kit.el( 'h3', { text : kit.t( 'exercises.assigned-title' ) } ),
			items === 0 && templates === 0
				? kit.el( 'p', { class : 'state-note', id : 'exercise-assigned-none', text : kit.t( 'exercises.assigned-none' ) } )
				: [ kit.el( 'ul', { class : 'list-mini', id : 'exercise-assigned-list' },
					items === 0 ? null : kit.el( 'li', {}, kit.el( 'span', { text : kit.t( items === 1 ? 'exercises.assigned-items-one' : 'exercises.assigned-items-many', items ) } ) ),
					templates === 0 ? null : kit.el( 'li', {}, kit.el( 'span', { text : kit.t( templates === 1 ? 'exercises.assigned-templates-one' : 'exercises.assigned-templates-many', templates ) } ) ) ),
					kit.el( 'p', { class : 'state-note', text : kit.t( 'exercises.assigned-note' ) } ) ] );
	};

	/**
	 *	@param		{Object}	inner
	 *	@param		{string}	id							The short name of the exercise, as text
	 *
	 *	@return		{void}
	 */
	const one = function( inner, id ) {

		inner.main.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );

		if( setup().elements !== true ) {
			inner.reveal();
			inner.main.appendChild( inner.head( kit.t( 'exercises.title' ) ) );
			inner.main.appendChild( tabs() );
			inner.main.appendChild( denied( 'exercises.denied-elements', 'exercises-denied' ) );
			return;
		}

		Promise.all( [ inner.api( 'elements/get', { type : TYPE, uri : id } ), inner.api( 'crm-exercises/library' ), inner.api( 'crm-exercises/media', { exercise : id } ) ] ).then( function( answers ) {

			if( inner.alive() !== true )
				return;

			const got = answers[0];

			// An exercise that is not there is said so, with the way back; an exercise that cannot be read is another sentence, with the way to retry
			if( got.status === 404 ) {

				inner.reveal();
				inner.main.appendChild( inner.head( kit.t( 'exercises.title' ) ) );
				inner.main.appendChild( kit.note( 'bad', kit.el( 'span', { id : 'exercise-gone', text : kit.t( 'exercises.exercise-gone' ) } ), ' ', kit.link( '#exercises', kit.t( 'exercises.back' ), { class : 'exercise-back' } ) ) );
				return;
			}

			if( got.ok !== true || answers[1].ok !== true ) {
				failedAt( inner, got.ok !== true ? got : answers[1], 'error.load' );
				return;
			}

			drawOne( inner, {
				id : id,
				stored : stampOf( got.body.global ),
				known : { global : JSON.parse( JSON.stringify( got.body.global ?? {} ) ), locales : JSON.parse( JSON.stringify( got.body.locales ?? {} ) ) },
				entry : answers[1].body.exercises.find( function( one ) { return String( one.id ) === id } ),
				media : answers[2].ok === true ? answers[2].body.media : [],
				mediaFailed : answers[2].ok === true ? null : answers[2],
			} );
		} );
	};

	/**
	 *	The screen of one exercise: its form, its media and what it is assigned to
	 *
	 *	@param		{Object}	inner
	 *	@param		{Object}	view
	 *
	 *	@return		{void}
	 */
	const drawOne = function( inner, view ) {

		const rights = setup();
		const made = makeForm( view.stored );
		const form = made.form;
		const heading = kit.el( 'h1', { id : 'exercise-title', text : view.stored.title !== '' ? view.stored.title : view.id } );
		const mark = kit.el( 'span', { id : 'exercise-hidden' } );
		const save = kit.el( 'button', { type : 'submit', class : 'btn primary', id : 'exercise-save', title : kit.t( 'save.shortcut' ), text : kit.t( 'form.save' ) } );
		let saving = false;

		// The refusal the person has not decided yet: the form keeps what was typed until one of the two ways on is chosen
		let held = null;

		view.conflict = kit.el( 'div', { id : 'exercise-conflict' } );
		view.note = kit.el( 'div', { id : 'exercise-note' } );

		/**
		 *	The head says what the exercise is called and whether it is hidden: what the server holds after a save
		 *
		 *	@return		{void}
		 */
		const paint = function() {

			const kept = made.stored;

			heading.textContent = kept.title !== '' ? kept.title : view.id;
			kit.clear( mark );

			if( kept.hidden === true )
				mark.appendChild( kit.badge( 'muted', kit.t( 'exercises.f-hidden' ) ) );
		};

		// A refusal to save that came from another window, or from the server: where the server holds other values than the form was read from, the person decides
		const send = function() {

			unmark( form );

			const result = made.posts();

			if( result.problem !== undefined ) {
				problemAt( form, result.problem );
				return;
			}

			const keys = Object.keys( result.fields );

			if( keys.length === 0 ) {
				kit.toast( kit.t( 'exercises.no-changes' ) );
				return;
			}

			saving = true;
			save.disabled = true;

			inner.api( 'elements/save', { type : TYPE, uri : view.id, locale : rights.native, isNew : false, fields : result.fields, was : result.was } ).then( function( answer ) {

				saving = false;
				save.disabled = false;

				// Another window changed what this form changes: nothing was saved, and the person says which version stands
				if( changedBy( answer, 'elements_changed' ) === true ) {

					// The fields the other window changed: what is stored differs from what this form read; where the server names none of them that way, every field it sent back
					const theirs = stampOf( answer.body.stored );
					const sent = keys.filter( function( key ) { return Object.hasOwn( answer.body.stored, key ) === true } );
					const changed = sent.filter( function( key ) { return theirs[key] !== result.was[key] } );
					const differs = changed.length > 0 ? changed : sent;

					held = conflicted( view, answer, 'save', differs, theirs, result.typed, function() {
						made.mine( answer.body.stored, differs );
						held = null;
						kit.clear( view.conflict );
						send();
					}, function() {
						made.take( answer.body.stored, differs );
						held = null;
						kit.clear( view.conflict );
						kit.toast( kit.t( 'exercises.conflict-taken' ) );
					} );
					return;
				}

				if( answer.ok !== true ) {
					inner.refuseAt( form, answer, 'exercises.error-save' );
					return;
				}

				made.learn( answer.body.element, keys );
				kit.toast( kit.t( 'exercises.saved' ) );

				if( inner.alive() === true ) {
					view.known = { global : Object.assign( {}, view.known.global, made.stored ), locales : view.known.locales };
					paint();
				}
			} );
		};

		const box = kit.el( 'form', { class : 'card pad', id : 'exercise-form', novalidate : 'novalidate', on : { submit : function( event ) {

			event.preventDefault();

			if( saving === true )
				return;

			// The person has not said yet which of the two versions stands: the save waits for the choice
			if( held !== null ) {
				held.focus();
				return;
			}

			send();
		} } }, kit.el( 'h3', { text : kit.t( 'exercises.card' ) } ), made.list, kit.el( 'div', { class : 'actions top' }, save ) );

		/**
		 *	Delete the exercise as it was read - or as the server said it stands, where the person decided to delete it as it is
		 *
		 *	@param		{Object}	was							global and locales
		 *
		 *	@return		{void}
		 */
		const erase = function( was ) {

			inner.api( 'elements/delete', { type : TYPE, uri : view.id, was : was } ).then( function( answer ) {

				if( answer.ok === true ) {

					if( inner.alive() === true ) {
						form.dirty = false;
						kit.toast( kit.t( 'exercises.deleted' ) );
						wn.location.hash = '#exercises';
					}

					return;
				}

				if( inner.alive() !== true )
					return;

				// Another window changed the exercise since it was read: nothing is deleted. What differs is said, and the person says whether it is deleted as it stands
				if( changedBy( answer, 'elements_delete_changed' ) === true ) {

					const theirs = stampOf( answer.body.stored.global );
					const differs = FIELDS.filter( function( key ) { return theirs[key] !== made.stored[key] } );

					conflicted( view, answer, 'delete', differs, theirs, made.stored, function() { erase( { global : answer.body.stored.global, locales : answer.body.stored.locales ?? {} } ) }, function() { inner.route() } );
					return;
				}

				// A veto of the package is the sentence of the one who holds the exercise back, as it wrote it
				kit.clear( view.note );
				view.note.appendChild( kit.note( 'bad', kit.el( 'span', { id : 'exercise-veto', text : kit.failed( answer, 'exercises.error-delete' ) } ) ) );
			} );
		};

		const remove = function() {

			kit.clear( view.note );

			// An exercise that a plan holds is not deleted: the sentence says why, before anything is asked
			const used = ( view.entry === undefined ? 0 : Number( view.entry.assignments ) || 0 ) + ( view.entry === undefined ? 0 : Number( view.entry.templates ) || 0 );

			if( used > 0 ) {
				view.note.appendChild( kit.note( 'bad', kit.el( 'span', { id : 'exercise-veto', text : kit.t( 'exercises.veto-used' ) } ) ) );
				return;
			}

			kit.ask( { title : kit.t( 'exercises.delete' ), text : kit.t( 'exercises.delete-text', made.stored.title !== '' ? made.stored.title : view.id ), yes : kit.t( 'exercises.delete' ), danger : true } ).then( function( yes ) {

				if( yes !== true || inner.alive() !== true )
					return;

				erase( { global : view.known.global, locales : view.known.locales } );
			} );
		};

		view.reload = function() {

			inner.api( 'crm-exercises/media', { exercise : view.id } ).then( function( answer ) {

				if( inner.alive() !== true )
					return;

				view.media = answer.ok === true ? answer.body.media : view.media;
				view.mediaFailed = answer.ok === true ? null : answer;
				view.drawMedia( null );
			} );
		};

		inner.reveal();
		inner.main.appendChild( inner.crumb( '#exercises', kit.t( 'exercises.title' ), view.stored.title !== '' ? view.stored.title : view.id ) );
		inner.main.appendChild( inner.head( heading, mark, kit.el( 'span', { class : 'grow' } ), kit.iconButton( 'trash-2', kit.t( 'exercises.delete' ), { danger : true, id : 'exercise-delete', on : { click : remove } } ) ) );
		inner.main.appendChild( view.note );
		inner.main.appendChild( view.conflict );
		inner.main.appendChild( box );
		inner.main.appendChild( mediaCard( inner, view ) );
		inner.main.appendChild( assignedCard( view.entry ) );
		kit.submitter( 'exercise', box, save, function() { return form.dirty === true } );
		paint();
	};

	// --- The page ------------------------------------------------------------------------------------------------------

	crm.pages.add( { key : 'exercises', hash : [ 'exercises', 'exercise' ], title : function() { return kit.t( 'exercises.title' ) }, parse : function( text ) {

		if( text === 'exercises' )
			return { screen : 'list' };

		if( NEW.test( text ) === true )
			return { screen : 'new' };

		const found = ONE.exec( text );

		return found === null ? null : { screen : 'one', id : found[1] };
	}, draw : function( inner, where ) {

		if( where.screen === 'new' )
			draftNew( inner );
		else if( where.screen === 'one' )
			one( inner, where.id );
		else
			list( inner );

		return null;
	} } );

	crm.menu.add( { key : 'exercises', word : function() { return kit.t( 'nav.exercises' ) }, rank : 75, page : 'exercises' } );

	// --- The logbook ---------------------------------------------------------------------------------------------------

	/**
	 *	What the logbook says of an assignment that was made, taken out, marked as done or whose mark was taken back: the title of the exercise the server set down in the entry. It is text, and it stays text - the sentence is made with the word of the package and is shown as text
	 *
	 *	@param		{string}	made						The word of the entry with the title in it
	 *	@param		{string}	plain						The word where the entry has no title: the exercise was gone
	 *
	 *	@return		{Function}								sentence( page, entry )
	 */
	const logged = function( made, plain ) {
		return function( page, entry ) {

			const title = entry.data !== null && typeof entry.data === 'object' && typeof entry.data.title === 'string' ? entry.data.title : '';

			return title !== '' ? page.t( made, title ) : page.t( plain );
		};
	};

	crm.logbook.addKind( { kind : 'exercise-assigned', source : KEY, sentence : logged( 'exercises.log-assigned', 'exercises.log-assigned-plain' ) } );
	crm.logbook.addKind( { kind : 'exercise-removed', source : KEY, sentence : logged( 'exercises.log-removed', 'exercises.log-removed-plain' ) } );
	crm.logbook.addKind( { kind : 'exercise-done', source : KEY, sentence : logged( 'exercises.log-done', 'exercises.log-done-plain' ) } );
	crm.logbook.addKind( { kind : 'exercise-undone', source : KEY, sentence : logged( 'exercises.log-undone', 'exercises.log-undone-plain' ) } );

}( window, document ) );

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
 *										The area Tokens lists the tokens of the page and of each group of components the project has, a field for each: the value as the working theme stores it (120%,
 *										3rem, a number, a word), - and + beside it, and "Default", which takes the value away. The stepper is a block of this script: Nino.adminUi.button() and a text
 *										or a number field. What a press does is arithmetic on the text of the value (STEPPER); what the preview measures stands beside the field, from the frame's own
 *										document (:root, in pixels, at the width shown). A value goes into the draft as the part.json of its group - the one text file the part is - and Save writes
 *										the files of the draft through the action save, which the server checks against the kernel's rule for a value.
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
	// of /_admin/theme-lab/area/<key>/empty. What else an area is given: lab.parts (the parts of the address behind the area), lab.onFrame( fn ) (called with the document
	// of the frame each time the frame has loaded), lab.onReset( fn ) (called where the draft is thrown away), lab.onSaved( fn ) (called where the draft was saved), lab.onAdopted( fn ) (called where the draft was laid over a working theme that had moved)
	const AREAS = [
		{ key : 'tokens', render : function( body, lab ) { renderTokens( body, lab ) } },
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
		typing	: null,
		hooks		: { frame : [], reset : [], saved : [], adopted : [] },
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

	// Unsaved input of the screen: the files of the draft, and a value that was typed and that no field takes - it is not in the draft, and it is lost with the screen
	const isDirty = function() {
		return Object.keys( S.files ).length > 0 || Object.keys( T.invalid ).length > 0;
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
	const WORDS = [ 'choice', 'colour', 'font' ];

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
		const min = Number( spec.min ), max = Number( spec.max ), by = Number( spec.step );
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

	// --- the area Tokens --------------------------------------------------------------------------------------------

	// What the area holds while it is on screen: the groups of the answer (the page first), the values each part has in the draft - the tokens of its part.json, by the
	// key the file names them with - and the rows that are drawn, to repaint where the draft changes under them and to measure where the frame has loaded
	const T = { groups : [], values : Object.create( null ), working : Object.create( null ), rows : [], accordion : null, lab : null, invalid : Object.create( null ) };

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

	// The text of the part of a group with the tokens of the draft in it: the part the working theme has, or the part a group begins with - its contract and its tokens
	const draftedPart = function( group ) {

		const entry = T.groups.find( function( one ) { return one.group === group } );
		const json = partOf( entry.part ) ?? { contract : entry.contract };
		const tokens = T.values[group];

		// Tokens that are all taken away leave no key: the form of a part with none is the form it began with
		if( Object.keys( tokens ).length > 0 )
			json.tokens = Object.assign( {}, tokens );
		else
			delete json.tokens;

		return JSON.stringify( json, null, '\t' )+ '\n';
	};

	// The draft of one group: its part.json, or nothing where its tokens are the working theme's
	const draftGroup = function( group ) {

		const entry = T.groups.find( function( one ) { return one.group === group } );
		const same = sameTokens( T.values[group], T.working[group] );

		T.lab.change( 'parts/'+ group+ '/part.json', same === true ? null : draftedPart( group ) );

		if( T.accordion !== null )
			T.accordion.update( group, { summary : summaryOf( group ) } );

		return entry;
	};

	// How many values a group has set, as a word for the closed head of its section
	const summaryOf = function( group ) {

		const count = Object.keys( T.values[group] ).length;

		return count === 0 ? '' : word( 'token/summary', count );
	};

	// The custom properties a text of CSS declares in a rule of :root or html (alone or in a list of selectors), comments cut away: the same scan as the server's
	const declared = function( css ) {

		const names = [];
		const open = [];
		let text = '';

		const take = function() {

			const rule = open.length === 0 ? '' : open[open.length - 1];
			const found = /^\s*(--[A-Za-z0-9_-]+)\s*:/.exec( text );

			if( rule === '' || rule[0] === '@' || found === null )
				return;

			if( rule.split( ',' ).some( function( selector ) { return [ ':root', 'html' ].indexOf( selector.trim().toLowerCase() ) !== -1 } ) === true && names.indexOf( found[1] ) === -1 )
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
	 *
	 *	@return		{Object}									{ text, css } - the measured value, '' for none; css whether the CSS sets it
	 */
	const measureOf = function( doc, spec, component ) {

		try {
			const view = doc.defaultView;
			const root = rootValue( doc, spec );

			if( root === '' )
				return { text : '', css : false };

			// Where is the token used: the elements of its component, the body for the page. A colour is set under every ground by design: it is no override
			const places = component === '' ? [ doc.body ] : Array.prototype.slice.call( doc.querySelectorAll( '.'+ component ), 0, 30 );
			const values = places.filter( function( place ) { return place !== null } ).map( function( place ) { return view.getComputedStyle( place ).getPropertyValue( spec.token ).trim() } );

			if( spec.kind !== 'colour' && overridden( root, values ) === true )
				return { text : '', css : true };

			if( LENGTHS.indexOf( spec.kind ) === -1 )
				return { text : '', css : false };

			if( spec.token === '--page-size' )
				return { text : pixels( view.getComputedStyle( doc.documentElement ).fontSize ), css : false };

			const probe = doc.createElement('div');

			probe.style.position = 'absolute';
			probe.style.visibility = 'hidden';
			probe.style.setProperty( 'letter-spacing', 'var('+ spec.token+ ')' );
			doc.documentElement.appendChild( probe );

			const spacing = view.getComputedStyle( probe ).letterSpacing;

			probe.remove();

			return { text : pixels( spacing ), css : false };
		} catch( e ) {
			return { text : '', css : false };
		}
	};

	// What stands beside a field, from the document of the frame the draft has loaded in: the measured value, or that the CSS sets the token
	const measureRow = function( row, doc ) {

		const measured = setByCss( row.spec ) === true ? { text : '', css : true } : ( doc === null ? { text : '', css : false } : measureOf( doc, row.spec, row.component ) );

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

		const wrong = Object.keys( T.invalid ).length;

		if( S.view !== null )
			S.view.bar.set( { blocked : wrong === 0 ? '' : word('token/blocked'), dirty : isDirty() } );
	};

	/**
	 *	A token drawn as a field: its name, the value, - and + beside it, "Default", and what the preview measures. A field of a word - a choice, a colour, a font - is a list
	 *	to choose from and has no - and +. The value goes into the draft of its group as it is typed or pressed, where it is one the token takes by the coarse check; a typed
	 *	value that is none is said at the field and kept out of the draft, and Save is blocked while one stands
	 *
	 *	@param		{string}		group
	 *	@param		{string}		component
	 *	@param		{Object}		spec				The token as the list answers it
	 *
	 *	@return		{Element}
	 */
	const stepper = function( group, component, spec ) {

		const id = group+ '/'+ spec.key;
		const holder = el( 'div', 'theme-lab-token' );
		const isWord = WORDS.indexOf( spec.kind ) !== -1;
		const name = function( text ) { return spec.kind === 'colour' ? word( 'colour/'+ text ) : ( spec.kind === 'font' ? word( 'font/'+ text ) : text ) };

		const has = function() { return Object.prototype.hasOwnProperty.call( T.values[group], spec.key ) };

		// What the field says where nothing is stored: for a list, the word the default is; for the rest, nothing, and the default as the hint of the empty field
		const shown = function() {

			if( has() === true )
				return T.values[group][spec.key];

			if( isWord === true ) {

				const found = /^var\(--brand-(?:font-)?([a-z-]+)\)$/.exec( spec.default );
				const word_ = found !== null ? found[1] : spec.default;

				return spec.options.some( function( option ) { return option[0] === word_ } ) === true ? word_ : '';
			}

			return '';
		};

		let field;
		let input;

		if( isWord === true ) {

			const options = spec.options.map( function( option ) { return { value : option[0], label : spec.kind === 'choice' ? option[1] : name( option[0] ) } } );

			if( shown() === '' )
				options.unshift( { value : '', label : '' } );

			field = Nino.adminUi.selectField( { key : id, label : spec.label, options : options, value : shown(), onChange : function( value ) { S.typing = null; setValue( value === '' ? null : value ) } } );
			input = field.querySelector('select');
		} else if( spec.kind === 'number' ) {

			field = Nino.adminUi.numberField( { key : id, label : spec.label, value : shown(), min : spec.min, max : spec.max, step : spec.step } );
			input = field.querySelector('input');
		} else {

			field = Nino.adminUi.textField( { key : id, label : spec.label, value : shown(), placeholder : spec.default, maxLength : 40 } );
			input = field.querySelector('input');
		}

		const main = el( 'div', 'theme-lab-token-main' );
		const measure = el( 'span', 'theme-lab-measure' );
		const line = el( 'div', 'theme-lab-token-line' );
		const reset = Nino.adminUi.button( word('token/default'), function() { S.typing = null; setValue( null ); input.focus() }, { kind : 'link', name : word( 'token/default/name', spec.label ) } );

		main.appendChild( field );

		if( isWord === false ) {

			const press = function( direction ) {

				const doc = frameDocument();
				const next = step( spec, has() === true ? T.values[group][spec.key] : '', direction, { measured : doc === null ? '' : rootValue( doc, spec ) } );

				// A press ends what was typed: the field says the value of the press
				S.typing = null;

				if( next !== null )
					setValue( next );
			};

			// The sign is a character of its own: the table of icons has no minus, and a hyphen is no sign of one
			main.appendChild( Nino.adminUi.button( '\u2212', function() { press( -1 ) }, { small : true, name : word( 'token/less', spec.label ), className : 'theme-lab-step' } ) );
			main.appendChild( Nino.adminUi.button( '+', function() { press( 1 ) }, { small : true, name : word( 'token/more', spec.label ), className : 'theme-lab-step' } ) );
		}

		line.appendChild( reset );
		line.appendChild( measure );
		holder.appendChild( main );
		holder.appendChild( line );

		const clear = function() {

			Nino.adminUi.clearFieldErrors( holder );
			delete T.invalid[id];
			blockNote();
		};

		// Where the value of the field is the one of the draft: the field and the buttons say what the draft says
		const paint = function() {

			if( input.value !== shown() && S.typing !== input )
				input.value = shown();

			reset.disabled = has() === false;
			holder.dataset.changed = ( has() === true ? T.values[group][spec.key] : null ) !== ( T.working[group][spec.key] ?? null ) ? 'true' : 'false';
		};

		function setValue( text ) {

			clear();

			if( text === null )
				delete T.values[group][spec.key];
			else
				T.values[group][spec.key] = text;

			paint();
			draftGroup( group );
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

		const row = { spec : spec, component : component, measure : measure, paint : paint, id : id };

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

	/**
	 *	One group of the list as the content of its section: its components, each with the fields of its tokens
	 *
	 *	@param		{Object}		entry						The group of the answer
	 *
	 *	@return		{Element}
	 */
	const groupBody = function( entry ) {

		const body = el( 'div', 'theme-lab-tokens' );

		entry.components.forEach( function( component ) {

			const box = el( 'div', 'theme-lab-component' );

			if( component.label !== '' || component.component !== '' )
				box.appendChild( el( 'h5', 'theme-lab-component-title', component.label !== '' ? component.label : component.component ) );

			component.tokens.forEach( function( spec ) { box.appendChild( stepper( entry.group, component.component, spec ) ) } );
			body.appendChild( box );
		} );

		return body;
	};

	/**
	 *	The area: a section for the page and one for each group that has tokens, each with a field for every token
	 *
	 *	@param		{Element}		body
	 *	@param		{Object}		lab						What the screen gives an area
	 *
	 *	@return		{void}
	 */
	const renderTokens = function( body, lab ) {

		T.groups = lab.data.tokens;
		T.values = Object.create( null );
		T.working = Object.create( null );
		T.rows = [];
		T.invalid = Object.create( null );
		T.lab = lab;

		T.groups.forEach( function( entry ) {

			T.working[entry.group] = tokensOf( partOf( entry.part ) );
			T.values[entry.group] = Object.assign( Object.create( null ), T.working[entry.group] );
		} );

		const open = ( lab.parts[0] ?? '' ).split(',').filter( function( key ) { return T.groups.some( function( entry ) { return entry.group === key } ) } );

		T.accordion = Nino.adminUi.accordion( {
			id				: 'theme-lab-tokens',
			level			: 4,
			multiple	: true,
			open			: open.length > 0 ? open : [ T.groups[0].group ],
			address		: { panel : 'theme-lab', parts : [ 'tokens' ] },
			sections	: T.groups.map( function( entry ) {
				return { key : entry.group, label : entry.group === 'page' ? word('group/page') : entry.label, summary : summaryOf( entry.group ), content : function() { return groupBody( entry ) } };
			} ),
		} );

		body.appendChild( T.accordion.el );

		lab.onFrame( measureAll );

		// The draft is thrown away: every field says what the working theme says
		lab.onReset( function() {

			S.typing = null;

			T.groups.forEach( function( entry ) {
				T.values[entry.group] = Object.assign( Object.create( null ), T.working[entry.group] );
				T.accordion.update( entry.group, { summary : summaryOf( entry.group ) } );
			} );

			T.invalid = Object.create( null );
			T.rows.forEach( function( row ) { row.paint() } );
			blockNote();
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

			T.groups = groups;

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
		} );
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

		if( S.view !== null ) {
			S.view.bar.set( { dirty : false } );
			S.loop.schedule();
		}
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

		S.panel.call( 'save', { stamp : S.stamp, files : S.files }, function( status, response ) {

			if( status === 200 ) {

				S.stamp = response.stamp;
				S.files = Object.create( null );
				S.hooks.saved.forEach( function( fn ) { fn( response.parts ) } );
				S.loop.flush();
				done( true );
				return;
			}

			if( response !== null && typeof response === 'object' && response.code === 'theme-lab_changed' ) {
				Nino.adminUi.say( word('changed'), { kind : 'info' } );
				S.panel.reload();
				done( false );
				return;
			}

			bar.line.error( status, response, '/_admin/theme-lab/error/save' );
			done( false );
		} );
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
			S.hooks.adopted.forEach( function( fn ) { fn( response.tokens ?? [] ) } );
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
		S.typing = null;
		S.hooks = { frame : [], reset : [], saved : [], adopted : [] };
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

		const lab = {
			change		: change,
			isDirty		: isDirty,
			data			: data,
			parts			: at.parts,
			flush			: function() { S.loop.flush() },
			onFrame		: function( fn ) { S.hooks.frame.push( fn ) },
			onReset		: function( fn ) { S.hooks.reset.push( fn ) },
			onSaved		: function( fn ) { S.hooks.saved.push( fn ) },
			onAdopted	: function( fn ) { S.hooks.adopted.push( fn ) },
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

		// The one bar of the panel: the state of the draft and Save, for every area that writes. The draft is one - the files of every area together - and Save writes all
		const bar = Nino.adminUi.saveBar( {
			id			: 'theme-lab-bar',
			restore	: false,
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
			Nino.admin.dirty.register( 'theme-lab', bar.entry( { discard : discard } ) );

		S.view = { level : level, bar : bar, split : split, tools : tools, strip : strip, context : context };

		// The areas measure the page the frame has loaded: the draft was sent, the frame loads it, and the values beside the fields are those of that page
		split.frame.addEventListener( 'load', function() {
			S.hooks.frame.forEach( function( fn ) { fn( frameDocument() ) } );
		} );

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
		model : { state : S, areaOf : areaOf, partsOf : partsOf, change : change, isDirty : isDirty, addressOf : addressOf, shows : shows, firstPage : firstPage, save : save, discard : discard, WIDTHS : WIDTHS },

		// What a press on - or + does to a value, what the browser takes for one, and what the frame's measure says: arithmetic on text, with no page
		stepper : { parse : parse, valid : valid, step : step, base : base, overridden : overridden, pixels : pixels, sharable : sharable },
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

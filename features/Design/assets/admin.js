/**
 *	Nino features
 *	Design						The panel "Design" (#design, see Modules\Design\Admin): the colours, the tone, the mode and the four fonts of the brand, the gradients where the website
 *										paints one (start, end or transparent, and a switch for a brand that has none), the three
 *										sizes, the way to the image places of the logo and the palette that is worked out of the colours - beside the website as the draft
 *										would draw it, and the bar of a work surface that saves it as a whole.
 *
 *										What the project has not set shows what is suggested for it, else the standard; the reset button at the right of the label takes an own
 *										value back, and is off while there is none. The draft is what the screen holds until it is saved: it is sent to the preview once the hand has rested (Nino.adminUi.previewFrame()),
 *										and the answer carries the palette of the draft. A save is made on the stamp the values were opened with; another tab or another person that
 *										wrote them since is a conflict, and the question is the kernel's (Nino.adminUi.conflict()): Overwrite keeps what this tab set and takes
 *										the rest as the other tab saved it. Unsaved values are reported to the registry of the shell, which asks before they are lost.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// The values of the brand and of the sizes, and the sections they stand in
	const FOLLOWING		= [ 'font-text', 'font-button' ];
	const BRAND_KEYS	= [ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button', 'font-mono', 'gradient-1-from', 'gradient-1-to', 'gradient-1-off', 'gradient-2-from', 'gradient-2-to', 'gradient-2-off' ];
	const SIZE_KEYS		= [ 'size', 'text', 'space' ];
	// The keys of the two gradients, and the number each belongs to
	const GRADIENTS		= [ 1, 2 ];
	const GRADIENT_KEYS	= [ 'gradient-1-from', 'gradient-1-to', 'gradient-1-off', 'gradient-2-from', 'gradient-2-to', 'gradient-2-off' ];
	// The sentence behind the (?) of a section, where it has one: the key of the hint
	const HELP				= { colours : 'colour', gradients : 'gradients', type : 'type', mode : 'mode', sizes : 'sizes' };
	const SECTIONS		= [ [ 'colours', [ 'color-1', 'color-2', 'tone' ] ], [ 'gradients', GRADIENT_KEYS ], [ 'type', [ 'font-title', 'font-text', 'font-button', 'font-mono' ] ], [ 'mode', [ 'mode' ] ], [ 'sizes', SIZE_KEYS ], [ 'logo', [] ] ];
	const TONES				= [ 'warm', 'neutral', 'cool' ];
	const MODES				= [ 'light', 'dark', 'auto' ];
	const SIZES				= [ 'small', 'medium', 'large' ];
	const STANDARD_SIZE	= 'medium';

	// The pairs of the palette that are told, by the text and the ground they are made of; the dark mode has the picture under the veil as well
	const PAIR_ROLES		= [ 'ink', 'quiet', 'accent' ];
	const PAIR_GROUNDS	= { light : [ 'base', 'alt', 'tint' ], dark : [ 'base', 'alt', 'tint', 'picture' ] };
	const ROLES					= [ 'base', 'alt', 'tint', 'ink', 'quiet', 'line', 'accent', 'on' ];

	// The mount of the panel, and the name of its entry in the registry of unsaved input
	const MOUNT = 'design-list';
	const ENTRY = 'design';

	// What the screen holds: the answer it was drawn from, the values as they are typed and as they are saved, the stamp of the saved ones, what the draft says (the palette),
	// the colours that are no colour yet, the page the preview shows, whether the second colour is offered, which gradients are offered and the parts of the screen
	const S = {
		data		: null,
		values	: {},
		saved		: {},
		stamp		: '',
		described	: { effective : {}, named : [], unavailable : [], palette : { source : 'reset', colors : {}, contrast : {}, veil : '', gradients : {} } },
		invalid	: {},
		page		: '/',
		rows		: {},
		made		: {},
		second	: true,
		gradients	: [],
		view		: null,
		loop		: null,
		// What the person did with the two accordions of the palette, kept over a redraw of them: the palette is closed at the start, and the pairs are
		// open of themselves where one falls short (null: the person has not pressed them since the verdict last changed)
		paletteOpen	: false,
		pairsOpen		: null,
		pairsShort	: null,
	};

	/**
	 *	A word of the panel in the language of the interface: a fill /_admin/design/<key>
	 *
	 *	@param		{string}		key
	 *	@param		{...*}			params			What goes where the text has %s, %d or %n
	 *
	 *	@return		{string}
	 */
	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/design/'+ key ), ...params );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	const clone = function( value ) {
		return JSON.parse( JSON.stringify( value ) );
	};

	// A map as the server sends it: an empty one comes as a list
	const plain = function( map ) {
		return map === null || typeof map !== 'object' || Array.isArray( map ) === true ? {} : clone( map );
	};

	const call = function( action, payload, done ) {
		Nino.admin.design.call( action, payload, done );
	};

	// What the answer of the server says of a set of values, which is what the screen keeps of it
	const describedOf = function( response ) {
		return { effective : plain( response.effective ), named : Array.isArray( response.named ) === true ? response.named : [], unavailable : Array.isArray( response.unavailable ) === true ? response.unavailable : [], palette : response.palette };
	};

	// --- what a value is ---------------------------------------------------------------------------------------------

	const isSize = function( key ) {
		return SIZE_KEYS.indexOf( key ) !== -1;
	};

	const isGradient = function( key ) {
		return GRADIENT_KEYS.indexOf( key ) !== -1;
	};

	// The number of the gradient a key belongs to, and which part of it the key is: from, to or off
	const numberOf = function( key ) {
		return Number( key.charAt( 9 ) );
	};

	const partOf = function( key ) {
		return key.slice( 11 );
	};

	// The name of a value as the person reads it: the word of its key, and for a part of a gradient the word of the part with the number of the gradient
	const labelOf = function( key ) {
		return isGradient( key ) === true ? word( partOf( key ) === 'off' ? 'label/gradient' : 'label/gradient-'+ partOf( key ), numberOf( key ) ) : word( 'label/'+ key );
	};

	// What the draft says of a gradient: off, start, end, on, adjusted, veil - nothing where the answer holds none
	const gradientOf = function( number ) {
		return ( S.described.palette.gradients ?? {} )[number];
	};

	// The gradient as css: the run from the start to the end with the writing on it laid over nothing - or, where it ends in nothing, the start as a veil of the opacity of the
	// mode over the ground of that mode. The same run as the stylesheet of the brand writes
	const gradientCss = function( gradient, mode ) {

		if( gradient.veil === null || gradient.veil === undefined )
			return 'linear-gradient( 90deg, '+ gradient.start+ ', '+ gradient.end+ ' )';

		const channel = function( at ) { return parseInt( gradient.start.substr( at, 2 ), 16 ) };
		const rgb = channel( 1 )+ ' '+ channel( 3 )+ ' '+ channel( 5 );

		return 'linear-gradient( 90deg, rgb( '+ rgb+ ' / '+ gradient.veil[mode]+ '% ), rgb( '+ rgb+ ' / 0% ) )';
	};

	// The second colour where it follows the first: Brand::derived() of the server - the share of the first colour and the ink that open() tells from the line
	// --brand-second-from-1 of Nino.css, each channel rounded - which is what a page shows for a second colour that is not set where the first one is. Null where
	// the server tells no mix: the panel does not make one up
	const derived = function( color ) {

		const mix = S.data.follow;

		if( mix === null || mix === undefined )
			return null;

		return '#'+ [ 1, 3, 5 ].map( function( at ) {
			return ( '0'+ Math.floor( ( mix.share * parseInt( color.substr( at, 2 ), 16 ) + ( 100 - mix.share ) * parseInt( mix.ink.substr( at, 2 ), 16 ) + 50 ) / 100 ).toString( 16 ) ).slice( -2 );
		} ).join('');
	};

	// The colour a start or an end of a gradient runs from or to where nothing names it: gradient 1 from the first colour to the second, gradient 2 back
	const followedColour = function( key ) {
		return valueOf( ( partOf( key ) === 'from' ) === ( numberOf( key ) === 1 ) ? 'color-1' : 'color-2' );
	};

	// The colour a field of a colour holds for a key: the word transparent is no colour, the field then holds the colour the end follows
	const colourOf = function( key ) {

		const value = valueOf( key );

		return value === 'transparent' ? followedColour( key ) : value;
	};

	// What a value is where the project set none: what is suggested for it, else the standard of the page
	const standardOf = function( key ) {

		if( isSize( key ) === true )
			return STANDARD_SIZE;

		const suggested = ( S.data.suggested ?? {} )[key];

		if( suggested !== undefined )
			return suggested;

		// A gradient the brand does not name is the kernel's: gradient 1 runs from the first colour to the second and gradient 2 back, and the brand has it
		if( isGradient( key ) === true ) {

			if( partOf( key ) === 'off' )
				return 'on';

			return followedColour( key );
		}

		// Where the first colour is the project's own or suggested and the second is neither, the page derives the second from the first (see Design::css(), which writes
		// it as initial), and so the standard of the second is that colour
		if( key === 'color-2' && ( S.values['color-1'] ?? ( S.data.suggested ?? {} )['color-1'] ) !== undefined )
			return derived( valueOf('color-1') ) ?? S.data.defaults[key];

		// The text and the buttons are set in the font of the titles where nothing says otherwise
		return FOLLOWING.indexOf( key ) !== -1 ? valueOf( 'font-title' ) : S.data.defaults[key];
	};

	// The fonts that are the font of the titles until they have a value of their own, and what shows it where the titles change
	const followTitle = function() {

		FOLLOWING.forEach( function( key ) {

			if( isOwn( key ) === false && S.made[key] !== undefined ) {
				S.made[key].set( standardOf( key ) );

				if( S.rows[key] !== undefined )
					S.rows[key]();
			}
		} );
	};

	// The second colour is the derived one until it has a value of its own: it shows the colour of the first
	const followColour = function() {

		if( isOwn('color-2') === false && S.made['color-2'] !== undefined ) {
			S.made['color-2'].set( standardOf('color-2') );

			if( S.rows['color-2'] !== undefined )
				S.rows['color-2']();
		}
	};

	// The start and the end of a gradient are the colours of the brand until they have a value of their own: they show the colour they follow
	const followGradients = function() {

		GRADIENT_KEYS.forEach( function( key ) {

			if( partOf( key ) !== 'off' && isOwn( key ) === false && S.made[key] !== undefined ) {
				S.made[key].set( standardOf( key ) );

				if( S.rows[key] !== undefined )
					S.rows[key]();
			}
		} );
	};

	const valueOf = function( key ) {
		return S.values[key] ?? standardOf( key );
	};

	const isOwn = function( key ) {
		return S.values[key] !== undefined;
	};

	const fontName = function( slug ) {

		const font = S.data.fonts.find( function( candidate ) { return candidate.key === slug } );

		if( font === undefined )
			return slug;

		return font.system === true ? word( 'word/font-'+ slug ) : font.name;
	};

	// A value as a word of the panel; a colour is its code
	const valueName = function( key, value ) {

		if( key === 'tone' )
			return word( 'word/tone-'+ value );

		if( key === 'mode' )
			return word( 'word/mode-'+ value );

		if( isSize( key ) === true )
			return word( 'word/'+ value );

		if( isGradient( key ) === true )
			return partOf( key ) === 'off' ? Nino.content.getText( value === 'none' ? '/_admin/common/label/off' : '/_admin/common/label/on' ) : ( value === 'transparent' ? word('label/gradient-transparent') : String( value ) );

		return key.indexOf('font-') === 0 ? fontName( value ) : String( value );
	};

	// Whether two sets of values are the same: the same keys, the same values
	const same = function( one, other ) {

		const keys = Object.keys( one );

		return keys.length === Object.keys( other ).length && keys.every( function( key ) { return one[key] === other[key] } );
	};

	const isDirty = function() {
		return same( S.values, S.saved ) === false;
	};

	// What keeps the values from being saved: a colour that is typed and is no colour
	const blockedBy = function() {
		return Object.keys( S.invalid ).length > 0 ? word('msg/colour-bad') : '';
	};

	// Whether a section is on the screen: all are, but the gradients, which are where one of them is offered
	const drawn = function( set ) {
		return set[0] !== 'gradients' || S.gradients.length > 0;
	};

	// The bar says what is the case; the heads of the sections say how many values in them are the project's own and which are changed
	const changed = function() {

		if( S.view === null )
			return;

		S.view.bar.set( { dirty : isDirty(), blocked : blockedBy() } );

		SECTIONS.filter( drawn ).forEach( function( set ) {

			const own = set[1].filter( isOwn ).length;
			const differs = set[1].some( function( key ) { return S.values[key] !== S.saved[key] } );

			S.view.accordion.update( set[0], { summary : summary( set[0], own ), badge : differs === true ? word('state/changed-mark') : '' } );
		} );
	};

	// What the closed head of a section says: how many values in it are the project's own
	const summary = function( section, own ) {

		if( section === 'logo' )
			return '/logo · /logo/dark';

		return own === 0 ? word('msg/own-none') : ( own === 1 ? word('msg/own-one') : word( 'msg/own-values', own ) );
	};

	// A value is set: from then on it is the project's own - except a size that is the standard, which is as good as none
	const setValue = function( key, value ) {

		if( isSize( key ) === true && value === STANDARD_SIZE )
			delete S.values[key];
		else
			S.values[key] = value;

		if( S.rows[key] !== undefined )
			S.rows[key]();

		if( key === 'font-title' )
			followTitle();

		if( key === 'color-1' )
			followColour();

		if( key === 'color-1' || key === 'color-2' )
			followGradients();

		changed();
		S.loop.schedule();
	};

	// The values of the controls are what the draft says: after a save, a reload and an answer to a conflict
	const refresh = function() {

		BRAND_KEYS.concat( SIZE_KEYS ).forEach( function( key ) {

			if( S.made[key] !== undefined ) {
				S.made[key].set( valueOf( key ) );

				if( typeof S.made[key].confirm === 'function' )
					S.made[key].confirm();
			}

			if( S.rows[key] !== undefined )
				S.rows[key]();
		} );

		if( typeof S.view.repaint === 'function' )
			S.view.repaint();

		changed();
	};

	// --- the fields ----------------------------------------------------------------------------------------------------

	/**
	 *	One value: the control, with the reset button of the workbench at the right of its label, the way back to the suggestion or the standard - off while
	 *	the value is not the project's own
	 *
	 *	@param		{string}		key
	 *	@param		{Object}		made		{ head, name, input, wide, control, set( value ), focus() } - the control of the value; name the element of its label that the button
	 *											goes into, input the control that a label names (null where a head of its own names the group), wide whether the label is narrower than
	 *											the field
	 *
	 *	@return		{Element}
	 */
	const row = function( key, made ) {

		const root = el( 'div', 'design-field' );
		const end = el( 'span', 'design-labelend' );

		// What the button does, with the name of the value and the one it goes back to: the suggestion where there is one, else the standard
		const backName = function() {

			const suggested = isSize( key ) === false && ( S.data.suggested ?? {} )[key] !== undefined;

			return word( suggested === true ? 'label/reset-suggested' : 'label/reset-standard', labelOf( key ), valueName( key, standardOf( key ) ) );
		};

		const paint = function() {

			const own = isOwn( key );
			const back = backName();

			reset.disabled = own === false;
			reset.title = back;
			reset.setAttribute( 'aria-label', back );
		};

		// The standard is the value: nothing is the project's own
		const reset = Nino.adminUi.resetButton( backName(), function() {

			delete S.values[key];
			made.set( standardOf( key ) );

			if( typeof made.confirm === 'function' )
				made.confirm();

			if( key === 'font-title' )
				followTitle();

			if( key === 'color-1' )
				followColour();

			if( key === 'color-1' || key === 'color-2' )
				followGradients();

			// A gradient that is switched on has its fields and its strips back
			if( isGradient( key ) === true && typeof S.view.gradients === 'function' )
				S.view.gradients();

			paint();
			changed();
			S.loop.schedule();
		}, { id : 'design-reset-'+ key, disabled : true, focus : function() { return made.focus() } } );

		S.made[key] = made;

		if( made.head !== null )
			root.appendChild( made.head );

		root.appendChild( made.control );
		end.appendChild( reset );

		// A switch has no line of a label over its control: its button stands at the end of the row of the switch
		if( made.inline === true ) {
			root.classList.add('design-inline');
			root.appendChild( end );
		}
		else {
			// The button stands in a box in front of the words of the label, floated to its right end, so that the words wrap beside it. The box is no part of the
			// label's words, so that the name of the control is the words alone (aria-labelledby): the button is a control of its own
			root.classList.toggle( 'design-wide', made.wide === true );
			made.name.classList.add('design-labelrow');
			made.name.parentNode.insertBefore( end, made.name );
		}

		if( made.input !== null ) {
			made.name.id = 'design-name-'+ key;
			made.input.setAttribute( 'aria-labelledby', made.name.id );

			// The label has the box as its first child, and a label with no target of its own takes the first control in it for one: the button. A press on the words
			// would reset the value. The label names its control, as the workbench does for the fields it builds
			if( made.name.parentNode.tagName === 'LABEL' )
				made.name.parentNode.htmlFor = made.input.id;
		}

		S.rows[key] = paint;
		paint();

		return root;
	};

	// A colour: the field of the workbench with its code, its picker and the contrast of the text that is written on it. A code that is typed on the way to a
	// colour is a colour for a moment - #123 on the way to #12345 - and the preview may follow it, but the draft keeps the last colour that was left in the field:
	// a field that is no colour at the end puts the draft back to it, and cannot be saved
	const colourField = function( key ) {

		// The writing the contrast is measured against: the one on the colour of the brand, or the one on the gradient the value is a part of
		const on = function() {

			if( isGradient( key ) === false )
				return ( S.described.palette.colors ?? {} )['on-'+ key];

			// A veil has the ink of each mode: no one writing to measure a colour against
			const writing = ( gradientOf( numberOf( key ) ) ?? {} ).on;

			return typeof writing === 'string' ? writing : undefined;
		};
		let confirmed = S.values[key] === 'transparent' ? undefined : S.values[key];

		const field = Nino.adminUi.color( {
			label			: labelOf( key ),
			id				: 'design-'+ key,
			value			: colourOf( key ),
			// The first colour is the brand's; the second is optional - a field left empty is the standard, as the way back sets it
			required	: key === 'color-1',
			against		: on(),
			onChange	: function( value ) {

				delete S.invalid[key];

				if( value !== '' ) {
					setValue( key, value );
					return;
				}

				delete S.values[key];
				field.set( standardOf( key ) );

				if( key === 'color-1' || key === 'color-2' )
					followGradients();

				if( S.rows[key] !== undefined )
					S.rows[key]();

				changed();
				S.loop.schedule();
			},
			onInvalid	: function() {

				S.invalid[key] = true;

				if( confirmed === undefined )
					delete S.values[key];
				else
					S.values[key] = confirmed;

				if( S.rows[key] !== undefined )
					S.rows[key]();

				changed();
				S.loop.schedule();
			},
		} );

		// The field is left with a colour in it: that is the colour of the draft
		field.input.addEventListener( 'change', function() {
			if( S.invalid[key] !== true )
				confirmed = S.values[key];
		} );

		return {
			head		: null,
			// The label of the field of the workbench holds its name as the first element; the button goes into that line
			name		: field.input.parentNode.children[0],
			input		: field.input,
			// The label of a colour stands in the first column of a grid, over the code: the button goes to the end of the field, over the picker and the swatch
			wide		: true,
			control	: field.el,
			set			: function( value ) { field.set( value ) },
			focus		: function() { return field.input },
			// None: the end is nothing, which has no contrast to tell
			against	: function( none ) { field.against( none === true ? '' : on() ) },
			confirm	: function() { confirmed = S.values[key] === 'transparent' ? undefined : S.values[key]; delete S.invalid[key]; },
		};
	};

	// The end of a gradient: a colour, or nothing - transparent, which lets the gradient run out into the page. The word is kept as the value of the end, not as a key of its own:
	// the colour stays in the field, off, while the word is the value, and is the value once the word is taken back
	const gradientEnd = function( key ) {

		const colour = colourField( key );
		const box = el('div');
		const note = el( 'p', 'nino-admin-hint design-adjusted' );
		let last = S.values[key] === 'transparent' ? undefined : S.values[key];

		const tick = Nino.adminUi.checkField( {
			key			: key+ '-transparent',
			id			: 'design-'+ key+ '-transparent',
			label		: word('label/gradient-transparent'),
			help		: word('hint/gradient-transparent'),
			checked	: valueOf( key ) === 'transparent',
			onChange	: function( on ) {

				if( on === true ) {

					last = isOwn( key ) === true && S.values[key] !== 'transparent' ? S.values[key] : last;
					setValue( key, 'transparent' );
				}
				else if( last !== undefined )
					setValue( key, last );
				else {
					delete S.values[key];
					colour.set( standardOf( key ) );
					S.rows[key]();
					changed();
					S.loop.schedule();
				}

				enable();
			},
		} );
		const check = tick.fieldControl;

		// Named by its gradient as every field of the gradients is; the visible word stands in the name
		check.setAttribute( 'aria-label', word( 'label/gradient-transparent-of', numberOf( key ) ) );
		const picker = colour.control.querySelector('.nino-admin-color-picker');

		// The field of the colour is off while the end is nothing
		const enable = function() {

			const off = valueOf( key ) === 'transparent';

			check.checked = off;
			colour.input.disabled = off;
			colour.against( off );

			if( picker !== null )
				picker.disabled = off;
		};

		note.hidden = true;
		note.id = 'design-'+ key+ '-adjusted';
		colour.input.setAttribute( 'aria-describedby', note.id );
		box.appendChild( colour.control );
		box.appendChild( tick );
		box.appendChild( note );
		enable();

		return Object.assign( {}, colour, {
			control	: box,
			note		: note,
			against	: function() { colour.against( valueOf( key ) === 'transparent' ) },
			set			: function( value ) {

				if( value !== 'transparent' ) {
					last = undefined;
					colour.set( value );
				}

				enable();
			},
			confirm	: function() { colour.confirm(); enable(); },
		} );
	};

	// A gradient: the switch "the brand has it", and - where it has - the start, the end and the strips that show it in the light page and in the dark one
	const gradientSwitch = function( number ) {

		const key = 'gradient-'+ number+ '-off';
		const on = Nino.content.getText('/_admin/common/label/on') || 'On';
		const off = Nino.content.getText('/_admin/common/label/off') || 'Off';
		const field = Nino.adminUi.switchField( { key : key, checked : valueOf( key ) !== 'none', label : word( 'label/gradient-off', number ), on : on, off : off } );
		const input = field.querySelector('input');
		const state = field.querySelector('.nino-admin-switch-state');

		input.id = 'design-'+ key;

		return {
			head		: null,
			name		: field.querySelector('.nino-admin-switch-copy').children[0],
			input		: input,
			inline	: true,
			wide		: false,
			control	: field,
			set			: function( value ) {
				input.checked = value !== 'none';
				state.textContent = input.checked === true ? on : off;
			},
			focus		: function() { return input },
		};
	};

	// A choice among a few values - the tone of the grounds, the mode of the page, a size
	const choiceField = function( key, values ) {

		const id = 'design-'+ key;
		const head = el( 'div', 'nino-admin-field-name design-fieldname' );
		const name = el( 'span', '', word( 'label/'+ key ) );
		const strip = Nino.adminUi.steps( {
			labelledby	: id,
			wide				: true,
			standard		: isSize( key ) === true ? STANDARD_SIZE : undefined,
			steps				: values.map( function( value ) { return { value : value, label : valueName( key, value ) } } ),
			value				: valueOf( key ),
			onChange		: function( value ) { setValue( key, value ) },
		} );

		// The group is named by the words of the head alone, not by the button that stands in it
		name.id = id;
		head.appendChild( name );

		return { head : head, name : head, input : null, control : strip.el, set : function( value ) { strip.set( value ) }, focus : function() { return strip.el.querySelector('[aria-checked="true"]') } };
	};

	// The options of a font: the stacks of the system and the folders of public/fonts/ the answer names, and the value where it is none of them
	const fontOptions = function( key ) {

		// The font of the code is offered the fonts of equal width first, each group in the order of the answer; no font is left out
		const fonts = key === 'font-mono' ? S.data.fonts.filter( function( font ) { return font.mono === true } ).concat( S.data.fonts.filter( function( font ) { return font.mono !== true } ) ) : S.data.fonts;
		const options = fonts.map( function( font ) { return { value : font.key, label : fontName( font.key ) } } );
		const shown = valueOf( key );

		// A font that is named and is no folder any more is still the value: it is shown as it is, with a word that it is not there, and the site draws the stack
		// of the system for it until the folder is back
		if( options.some( function( option ) { return option.value === shown } ) === false )
			options.push( { value : shown, label : word( 'msg/font-gone', shown ) } );

		return options;
	};

	// A font: the stacks of the system and the folders of public/fonts/ the answer names
	const fontField = function( key ) {

		const gone = S.described.unavailable.indexOf( key ) !== -1;
		const field = Nino.adminUi.selectField( { key : key, label : word( 'label/'+ key ), options : fontOptions( key ), value : valueOf( key ), onChange : function( value ) { setValue( key, value ) } } );
		const select = field.querySelector('select');
		const control = el('div');

		select.id = 'design-'+ key;
		control.appendChild( field );

		if( gone === true ) {

			const note = Nino.adminUi.hint( word( 'msg/font-gone-note', valueOf( key ) ) );

			note.id = 'design-'+ key+ '-gone';
			select.setAttribute( 'aria-describedby', note.id );
			control.appendChild( note );
		}

		return {
			head		: null,
			name		: select.parentNode.children[0],
			input		: select,
			control	: control,
			set			: function( value ) { select.value = value },
			focus		: function() { return select },
			// The folders of public/fonts/ changed: the options are made once more, the value stays
			options	: function() {

				select.innerHTML = '';
				fontOptions( key ).forEach( function( option ) {

					const item = dc.createElement('option');

					item.value = option.value;
					item.textContent = option.label;
					select.appendChild( item );
				} );
				select.value = valueOf( key );
			},
		};
	};

	// --- the palette -------------------------------------------------------------------------------------------------

	// A contrast as it is said everywhere: cut, not rounded, as the field of the colour cuts it, and written the way the language of the interface writes a number
	const ratioSaid = function( ratio ) {
		return word( 'msg/ratio', Nino.adminUi.colorModel.truncate( ratio ) );
	};

	// One pair of the palette: the text on its ground, the number, and whether it reaches what a text needs - a word and a mark, never the colour alone
	const pairItem = function( label, ratio, ink, ground ) {

		const item = el( 'li', 'design-pair' );
		const enough = ratio >= Nino.adminUi.colorModel.ENOUGH;
		const swatch = el( 'span', 'design-pair-swatch', 'Aa' );
		const mark = el( 'span', '', enough === true ? '✓' : '✕' );

		swatch.setAttribute( 'aria-hidden', 'true' );
		swatch.style.color = ink;

		// The ground of a pair is a colour, and for the writing on a gradient the gradient
		if( ground.indexOf('linear-gradient') === 0 )
			swatch.style.backgroundImage = ground;
		else
			swatch.style.backgroundColor = ground;

		mark.setAttribute( 'aria-hidden', 'true' );
		item.dataset.state = enough === true ? 'ok' : 'error';
		item.appendChild( swatch );
		item.appendChild( el( 'span', 'design-pair-name', label ) );
		item.appendChild( el( 'span', 'design-pair-ratio', ratioSaid( ratio ) ) );
		item.appendChild( mark );
		item.appendChild( el( 'span', 'design-pair-verdict', word( enough === true ? 'word/reaches' : 'word/falls-short' ) ) );

		return item;
	};

	/**
	 *	The palette of the draft: the eight colours of each mode and the contrast of every pair a part reads. Where the draft names no colour and no
	 *	tone, the colours are those of the page as it is
	 *
	 *	@param		{Element}		box
	 *
	 *	@return		{void}
	 */
	const paintPalette = function( box ) {

		const palette = S.described.palette;
		const colors = palette.colors ?? {};

		box.innerHTML = '';

		if( colors.light === undefined || colors.dark === undefined )
			return;

		// The pair on the second colour is told where the colour is offered; where it is not, no pair, no count and no verdict is made of it
		const ratios = Object.keys( palette.contrast ).filter( function( pair ) { return pair !== 'second' || S.second === true } ).map( function( pair ) { return palette.contrast[pair] } );

		// The writing on each gradient that is offered and is on, the least of it along the whole run (the gradient that ends in nothing is a veil, which holds by itself): it
		// counts with the other pairs, and so does the number of those that fall short
		const runs = S.gradients.filter( function( number ) { return gradientOf( number ) !== undefined && gradientOf( number ).off === false && gradientOf( number ).known === true && gradientOf( number ).after !== null } );

		runs.forEach( function( number ) { ratios.push( gradientOf( number ).after ) } );
		const least = Math.min( ...ratios );
		const short = ratios.filter( function( ratio ) { return ratio < Nino.adminUi.colorModel.ENOUGH } ).length;
		const list = el('div');
		const colours = el('div');

		[ 'light', 'dark' ].forEach( function( mode ) {

			const roles = el( 'ul', 'design-roles' );
			const pairs = el( 'ul', 'design-pairs' );

			colours.appendChild( el( 'h5', 'design-palette-mode', word( 'word/mode-'+ mode ) ) );

			ROLES.forEach( function( role ) {

				const color = el( 'li', 'design-role' );
				const swatch = el( 'span', 'design-role-swatch' );

				swatch.setAttribute( 'aria-hidden', 'true' );
				swatch.style.backgroundColor = colors[mode][role];
				color.title = word( 'role/'+ role )+ ' '+ colors[mode][role];
				color.appendChild( swatch );
				color.appendChild( el( 'span', 'nino-admin-sr-only', word( 'role/'+ role )+ ' '+ colors[mode][role] ) );
				roles.appendChild( color );
			} );

			PAIR_GROUNDS[mode].forEach( function( ground ) {
				PAIR_ROLES.forEach( function( role ) {

					const ratio = palette.contrast[mode+ ' '+ role+ '/'+ ground];

					if( ratio !== undefined )
						pairs.appendChild( pairItem( word( 'msg/pair', word( 'role/'+ role ), word( 'role/'+ ground ) ), ratio, colors[mode][role], ground === 'picture' ? palette.veil : colors[mode][ground] ) );
				} );
			} );

			if( palette.contrast[mode+ ' button'] !== undefined )
				pairs.appendChild( pairItem( word('role/on'), palette.contrast[mode+ ' button'], colors[mode].on, colors[mode].accent ) );

			colours.appendChild( roles );
			list.appendChild( el( 'h5', 'design-palette-mode', word( 'word/mode-'+ mode ) ) );
			list.appendChild( pairs );
		} );

		// The colours written on the first and on the second colour, the fills of the weights "main" and "second colour" of a button
		if( palette.contrast.primary !== undefined ) {

			const primary = el( 'ul', 'design-pairs' );

			primary.appendChild( pairItem( word('role/on-primary'), palette.contrast.primary, colors['on-color-1'], colors['color-1'] ) );

			if( S.second === true && palette.contrast.second !== undefined )
				primary.appendChild( pairItem( word('role/on-second'), palette.contrast.second, colors['on-color-2'], colors['color-2'] ) );

			list.appendChild( primary );
		}

		if( runs.length > 0 ) {

			const onGradient = el( 'ul', 'design-pairs' );

			runs.forEach( function( number ) {
				onGradient.appendChild( pairItem( word( 'role/on-gradient', number ), gradientOf( number ).after, gradientOf( number ).on, gradientCss( gradientOf( number ), 'light' ) ) );
			} );
			list.appendChild( onGradient );
		}

		// Two accordions of one section each, the second in step with the verdict: its head says in a word whether every pair reaches, or how many fall short,
		// and its body opens of itself where one does. The person's press is kept over the redraw that every new value brings; where the verdict changes the
		// press is given up, so that a pair that falls short is never left behind a closed head
		if( S.pairsShort !== short > 0 ) {
			S.pairsShort = short > 0;
			S.pairsOpen = null;
		}

		const swatches = Nino.adminUi.accordion( {
			id				: 'design-palette-acc',
			level			: 5,
			collapsible	: true,
			open			: S.paletteOpen === true ? [ 'palette' ] : [],
			sections	: [ { key : 'palette', label : word('label/palette'), help : word('hint/palette'), content : colours } ],
			onToggle	: function( keys ) { S.paletteOpen = keys.length > 0 },
		} );

		list.insertBefore( el( 'p', 'design-least', short === 0 ? word( 'msg/palette-ok', Nino.adminUi.colorModel.truncate( least ) ) : word( 'msg/palette-bad', short, Nino.adminUi.colorModel.truncate( least ) ) ), list.firstChild );

		const contrast = Nino.adminUi.accordion( {
			id				: 'design-pairs-acc',
			level			: 5,
			collapsible	: true,
			open			: ( S.pairsOpen ?? short > 0 ) === true ? [ 'pairs' ] : [],
			sections	: [ { key : 'pairs', label : word('label/pairs'), badge : short === 0 ? word('state/pairs-ok') : word( 'state/pairs-short', short ), content : list } ],
			onToggle	: function( keys ) { S.pairsOpen = keys.length > 0 },
		} );

		// The chip of an accordion is a warning; where every pair reaches it is a calm "OK" - the word says it, the tone only agrees
		contrast.head('pairs').querySelector('.nino-admin-accordion-badge').dataset.state = short === 0 ? 'ok' : 'warn';
		box.appendChild( swatches.el );
		box.appendChild( contrast.el );
	};

	// What was done to colour 1 for the text and the buttons that are drawn with it, where something was: the colour that is read on a ground is not always the
	// colour the project chose, and a person who chose a bright one is told why a button is not that colour
	const adjusted = function() {

		const palette = S.described.palette;

		if( palette.source !== 'brand' || palette.colors.light === undefined )
			return [];

		const model = Nino.adminUi.colorModel;
		const first = palette.colors['color-1'];

		// Only the modes the page shows: a mode that is fixed is the one the sentence is about
		const shown = S.described.effective.mode === 'auto' ? [ 'light', 'dark' ] : [ S.described.effective.mode ];

		return shown.filter( function( mode ) { return palette.colors[mode].accent !== first } ).map( function( mode ) {
			return word( model.luminance( palette.colors[mode].accent ) < model.luminance( first ) ? 'msg/adjust-darker' : 'msg/adjust-lighter', word( 'word/mode-'+ mode ), palette.colors[mode].accent );
		} );
	};

	// --- the sections ------------------------------------------------------------------------------------------------

	// The logo is no value of the brand: it is two image places of the project, and the panel of the images has them
	const logoOne = function() {

		const body = el('div');
		const cell = el( 'span', 'design-action' );

		const open = Nino.adminUi.button( word('label/logo-open'), function() {

			// The images are another panel: what is unsaved here is asked about before the address moves
			Nino.admin.dirty.guard( [ ENTRY ], function() { wn.location.hash = Nino.admin.router.href( 'images', [ 'logo' ] ) } );
		}, { small : true, id : 'design-logo-open' } );

		cell.appendChild( open );
		cell.appendChild( Nino.adminUi.fieldHelp( word('hint/logo'), { field : open, name : word('label/logo-open') } ) );
		body.appendChild( cell );

		return body;
	};

	// Whether the second colour is offered: nobody says which roles of the brand are painted, a feature or the own css of the project paints it, or the project set a value
	// for it. Decided when the screen is drawn, from the values that are saved: a value that is taken back with Reset does not take the field from under the hand, and the
	// next opening of the screen does
	const offersSecond = function( data ) {
		return Array.isArray( data.roles ) === false || data.roles.indexOf('second') !== -1 || plain( data.values )['color-2'] !== undefined;
	};

	// Whether a gradient is offered: nobody says which roles of the brand are painted, a feature or the own css or a template of the project paints it, or the project set a value
	// for one of its keys. Decided when the screen is drawn, from the values that are saved, as for the second colour
	const offersGradient = function( data, number ) {
		return Array.isArray( data.roles ) === false || data.roles.indexOf( 'gradient-'+ number ) !== -1 || GRADIENT_KEYS.some( function( key ) { return numberOf( key ) === number && plain( data.values )[key] !== undefined } );
	};

	// The two strips of a gradient, light and dark: the gradient with the writing on it, over the ground of the mode
	const paintStrips = function( box, number, off ) {

		const gradient = gradientOf( number );
		const colors = S.described.palette.colors ?? {};

		box.innerHTML = '';

		// A gradient with a colour the brand does not know is drawn by the page from colours that Design does not have: no strip is drawn for it, the sentence under it says why
		if( off === true || gradient === undefined || gradient.off === true || gradient.known === false )
			return;

		[ 'light', 'dark' ].forEach( function( mode ) {

			if( colors[mode] === undefined )
				return;

			const strip = el( 'div', 'design-strip' );

			strip.setAttribute( 'aria-hidden', 'true' );
			strip.style.backgroundColor = colors[mode].base;
			strip.style.backgroundImage = gradientCss( gradient, mode );
			strip.style.color = typeof gradient.on === 'object' && gradient.on !== null ? gradient.on[mode] : gradient.on;
			strip.appendChild( el( 'span', 'design-strip-text', word( 'label/gradient', number ) ) );
			strip.appendChild( el( 'span', 'design-strip-mode', word( 'word/mode-'+ mode ) ) );
			box.appendChild( strip );
		} );
	};

	// The gradients: for each the switch "the brand has it", and where it has, its start, its end, what was done to the end and the strips
	const gradientsOne = function() {

		const body = el('div');
		const parts = {};

		S.gradients.forEach( function( number ) {

			const keys = { from : 'gradient-'+ number+ '-from', to : 'gradient-'+ number+ '-to', off : 'gradient-'+ number+ '-off' };
			const group = el( 'div', 'design-gradient' );
			const fields = el( 'div', 'design-gradient-fields' );
			const strips = el( 'div', 'design-strips' );
			const unchecked = el( 'p', 'nino-admin-hint design-unchecked', word('msg/gradient-unchecked') );
			const off = gradientSwitch( number );
			const from = colourField( keys.from );
			const to = gradientEnd( keys.to );

			// The switch is off as the key says none; on, the key is not there - the brand has what the kernel gives it
			off.input.addEventListener( 'change', function() {

				if( off.input.checked === true )
					delete S.values[keys.off];
				else
					S.values[keys.off] = 'none';

				S.rows[keys.off]();
				S.view.gradients();
				changed();
				S.loop.schedule();
			} );

			group.appendChild( row( keys.off, off ) );
			fields.appendChild( row( keys.from, from ) );
			fields.appendChild( row( keys.to, to ) );
			fields.appendChild( strips );
			unchecked.hidden = true;
			unchecked.id = 'design-gradient-'+ number+ '-unchecked';
			fields.appendChild( unchecked );
			group.appendChild( fields );
			body.appendChild( group );
			parts[number] = { fields : fields, strips : strips, unchecked : unchecked, from : from, to : to };
		} );

		// What the draft says of the gradients: a gradient that is off has no fields, the contrast of the colours is the one of the writing on the gradient, and where the end
		// was moved the person is told to what
		S.view.gradients = function() {

			S.gradients.forEach( function( number ) {

				const part = parts[number];
				const gradient = gradientOf( number );
				const said = gradient !== undefined && gradient.off === false && gradient.known === true && gradient.adjusted === true ? word( 'msg/gradient-adjusted', gradient.end ) : '';

				part.fields.hidden = valueOf( 'gradient-'+ number+ '-off' ) === 'none';
				part.from.against();
				part.to.against();
				part.to.note.textContent = said;
				part.to.note.hidden = said === '';
				part.unchecked.hidden = gradient === undefined || gradient.off === true || gradient.known !== false;
				paintStrips( part.strips, number, part.fields.hidden );
			} );
		};
		S.view.gradients();

		return body;
	};

	// The content of a section
	const section = function( key ) {

		const body = el('div');

		if( key === 'logo' )
			return logoOne();

		if( key === 'gradients' )
			return gradientsOne();

		if( key === 'colours' ) {

			const one = colourField('color-1');
			const two = S.second === true ? colourField('color-2') : null;
			const box = el( 'div', 'design-palette' );
			const said = el( 'p', 'nino-admin-hint design-adjusted' );

			body.appendChild( row( 'color-1', one ) );
			body.appendChild( said );

			if( two !== null )
				body.appendChild( row( 'color-2', two ) );

			body.appendChild( row( 'tone', choiceField( 'tone', TONES ) ) );
			body.appendChild( box );

			S.view.repaint = function() {
				paintPalette( box );
				said.textContent = adjusted().join(' ');
				said.hidden = said.textContent === '';
				one.against();

				if( two !== null )
					two.against();

				if( typeof S.view.gradients === 'function' )
					S.view.gradients();
			};
			S.view.repaint();

			return body;
		}

		if( key === 'type' )
			[ 'font-title', 'font-text', 'font-button', 'font-mono' ].forEach( function( font ) { body.appendChild( row( font, fontField( font ) ) ) } );
		else if( key === 'sizes' )
			SIZE_KEYS.forEach( function( size ) { body.appendChild( row( size, choiceField( size, SIZES ) ) ) } );
		else
			body.appendChild( row( 'mode', choiceField( 'mode', MODES ) ) );

		return body;
	};

	// --- save, conflict and preview --------------------------------------------------------------------------------------

	// The draft is given up where the person left the screen without saving it: what the shell's question was answered with
	const discard = function() {

		S.values = clone( S.saved );
		S.invalid = {};
		changed();
	};

	// The values and the stamp of what is saved, as an answer says them
	const adopt = function( response ) {

		S.saved = plain( response.values );
		S.stamp = response.stamp;
		S.data.suggested = plain( response.suggested );
		S.described = describedOf( response );
	};

	/**
	 *	Another tab or another person saved the values since this screen opened them: the question is asked with what is stored. Overwrite keeps what this tab
	 *	set and takes the rest as the other one saved it - the keys both changed are named -, and Reload drops the work of this tab
	 *
	 *	@param		{number}		status
	 *	@param		{Object}		response
	 *	@param		{Function}	done					done( ok )
	 *
	 *	@return		{void}
	 */
	const conflict = function( status, response, done ) {

		const bar = S.view.bar;

		bar.line.error( status, response, '/_admin/design/error/save' );

		call( 'open', {}, function( openStatus, latest ) {

			if( openStatus !== 200 || latest === null || typeof latest.stamp !== 'string' ) {
				bar.line.error( openStatus, latest, '/_admin/design/error/save' );
				done( false );
				return;
			}

			const theirs = plain( latest.values );

			// What both tabs changed, each to a value of its own: the keys the question names
			const both = BRAND_KEYS.concat( SIZE_KEYS ).filter( function( key ) {
				return S.values[key] !== S.saved[key] && theirs[key] !== S.saved[key] && S.values[key] !== theirs[key];
			} );

			Nino.adminUi.conflict( {
				opener			: bar.save,
				message			: Nino.adminUi.api.errorText( status, response, '/_admin/design/error/save' )+ ' '+ word('msg/merge')+ ( both.length === 0 ? '' : ' '+ word( 'msg/both', both.map( labelOf ).join(', ') ) ),
				onCancel		: function() { done( false ) },
				onReload		: function() {
					Nino.admin.design.data = latest;
					render( latest, Nino.admin.design );
					Nino.adminUi.say( word('msg/reloaded'), { kind : 'info' } );
					done( true );
				},
				onOverwrite	: function() {

					// What this tab did not touch is as the other tab saved it; what it set stays
					BRAND_KEYS.concat( SIZE_KEYS ).forEach( function( key ) {

						if( S.values[key] !== S.saved[key] )
							return;

						if( theirs[key] === undefined )
							delete S.values[key];
						else
							S.values[key] = theirs[key];
					} );

					S.saved = theirs;
					S.stamp = latest.stamp;
					refresh();
					save( false, done );
				},
			} );
		} );
	};

	/**
	 *	Save the values: on the stamp they were opened with
	 *
	 *	@param		{boolean}		force
	 *	@param		{Function}	done					done( ok )
	 *
	 *	@return		{void}
	 */
	const save = function( force, done ) {

		const bar = S.view.bar;

		bar.line.saving();

		call( 'save', { values : S.values, base : S.stamp, force : force }, function( status, response ) {

			if( status === 200 ) {

				adopt( response );
				S.values = clone( S.saved );
				refresh();

				// The bar says "Saved" in its badge and in its toast when the save ends well
				done( true );
				return;
			}

			if( response !== null && typeof response === 'object' && response.code === 'design_changed' ) {
				conflict( status, response, done );
				return;
			}

			// The values are stored and the stylesheet could not be built: what is stored is what the screen shows from then on, with its stamp - the next save is no conflict with itself
			if( response !== null && typeof response === 'object' && response.code === 'design_build' && typeof response.stamp === 'string' ) {
				S.saved = plain( response.values );
				S.stamp = response.stamp;
				S.values = clone( S.saved );
				refresh();
			}

			bar.line.error( status, response, '/_admin/design/error/save' );
			done( false );
		} );
	};

	// The address of the page of the preview: a page of this site and nothing else, with the token of the draft
	const addressOf = function( query ) {

		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';
		const page = /^\/(?![\/\\])/.test( S.page ) === true ? S.page : '/';

		return dir+ page+ '?'+ query;
	};

	/**
	 *	The screen: the settings beside the preview, and the bar under them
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
		S.paletteOpen = false;
		S.pairsOpen = null;
		S.pairsShort = null;
		S.rows = {};
		S.made = {};
		mount.innerHTML = '';

		S.data = data;
		S.data.suggested = plain( data.suggested );
		S.values = plain( data.values );
		S.saved = clone( S.values );
		S.stamp = data.stamp;
		S.described = describedOf( data );
		S.second = offersSecond( data );
		S.gradients = GRADIENTS.filter( function( number ) { return offersGradient( data, number ) } );
		S.invalid = {};
		S.page = data.pages.some( function( page ) { return page.path === '/' } ) === true ? '/' : ( data.pages[0] !== undefined ? data.pages[0].path : '/' );

		const level = el( 'div', 'design-level' );
		const bar = Nino.adminUi.saveBar( {
			id			: 'design-bar',
			restore	: false,
			onSave	: function( done ) {

				save( false, function( ok ) {

					done( ok );

					// Save is off while the save is under way: where it ended without a write, Save - which is on when the save has ended - has the focus
					if( ok !== true && ( dc.activeElement === null || dc.activeElement === dc.body ) && bar.save.disabled === false )
						bar.save.focus();
				} );
			},
		} );

		S.view = { level : level, bar : bar, accordion : null, repaint : null, gradients : null, split : null, tools : null };

		const accordion = Nino.adminUi.accordion( {
			id				: 'design-acc',
			level			: 4,
			collapsible	: true,
			open			: [ 'colours' ],
			sections	: SECTIONS.filter( drawn ).map( function( set ) {
				return { key : set[0], label : word( 'word/'+ set[0] ), help : HELP[set[0]] === undefined ? '' : word( 'hint/'+ HELP[set[0]] ), summary : summary( set[0], set[1].filter( isOwn ).length ), badge : '', content : section( set[0] ) };
			} ),
		} );

		const tools = Nino.adminUi.previewTools( {
			pages		: data.pages.map( function( page ) { return { value : page.path, label : page.title === '' ? page.path : page.title+ ' ('+ page.path+ ')' } } ),
			page		: S.page,
			width		: 'desktop',
			onPage	: function( path ) {
				S.page = path;
				S.loop.reload();
			},
			onWidth	: function( name ) { S.loop.width( name ) },
			reload	: false,
		} );

		const split = Nino.adminUi.split( { id : 'design-split', fill : true, settings : accordion.el, tools : tools.el, preview : { src : '', title : word('preview/title') } } );

		// The loop that keeps the preview in step with the draft: it is sent once the hand has rested, and what comes back says what the palette of the draft is
		S.loop = Nino.adminUi.previewFrame( {
			split			: split,
			mark			: 'loose',
			send			: function( token, answered ) { call( 'preview', { values : S.values, token : token }, answered ) },
			address		: addressOf,
			onError		: function( status, response ) {
				bar.line.error( status, response, '/_admin/design/error/preview' );
			},
			onUpdate	: function( response ) {

				S.described = describedOf( response );

				if( S.view !== null && typeof S.view.repaint === 'function' )
					S.view.repaint();
			},
		} );

		S.view.accordion = accordion;
		S.view.split = split;
		S.view.tools = tools;

		// The shell asks the bar about unsaved values and presses its Save for the keyboard
		if( typeof Nino.admin.dirty === 'object' )
			Nino.admin.dirty.register( ENTRY, bar.entry( { discard : discard } ) );

		level.appendChild( split.el );
		level.appendChild( bar.el );
		mount.appendChild( level );
		changed();
		S.loop.flush();
	};

	// The panel, as the workbench asks for it: by its uri. The values are asked for every time it is shown - but not over values that are typed and not saved: those stay
	Nino.admin.design = Nino.adminUi.panel( {
		uri		: 'design',
		mount	: MOUNT,
		action	: 'open',
		show	: 'always',
		render	: render,
	} );

	/**
	 *	The folders of public/fonts/ changed on the tab Fonts: the fonts of the brand are offered what is there, the values as they are typed. Nothing
	 *	is done where the panel was not shown yet - it asks for the fonts itself then
	 *
	 *	@param		{Array}		fonts					[ { key, name, system, mono }, ... ] as the API of the fonts says them
	 *
	 *	@return		{void}
	 */
	Nino.admin.design.fonts = function( fonts ) {

		if( S.data === null || Array.isArray( S.data.fonts ) === false )
			return;

		S.data.fonts.splice( 0, S.data.fonts.length, ...fonts );

		[ 'font-title', 'font-text', 'font-button', 'font-mono' ].forEach( function( key ) {

			if( S.made[key] !== undefined && typeof S.made[key].options === 'function' )
				S.made[key].options();
		} );
	};

	const asked = Nino.admin.design.showCurrent;

	Nino.admin.design.showCurrent = function() {

		if( S.view !== null && isDirty() === true )
			return;

		asked();
	};

} )(window,document);

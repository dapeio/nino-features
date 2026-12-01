/**
 *	Nino features
 *	Themes						The panel of the workbench for the themes: the list of them, one theme as the groups of components and
 *										their parts, the settings of one group - the part it comes from, the standard variant and the knobs of
 *										each component - and the website beside them as the draft draws it. Everything it shows is the
 *										answer of the API (see Modules\Themes\Admin): the saved state of a theme from open, the draft
 *										from preview. A change in the panel is a change of the working mix; the mix is sent to preview
 *										once the hand has rested (Nino.adminUi.previewFrame()), and the page in the frame is loaded once more with the token the answer
 *										gives. Nothing is written before Save.
 *
 *										The address is #themes (the list: the first view of the panel; the word of an origin - #themes/themes/@own - narrows it),
 *										#themes/themes/<theme>/<section> (the first level of a theme: groups, settings or css, the one that is open),
 *										#themes/themes/<theme>/<group>/<component> (the settings of a group, one component open), for the page <group> is page and the
 *										section a set of its knobs, and #themes/themes/<theme>/brand/<section> (the brand of the project: colours, type, mode, logo).
 *										The accordions close: a level whose address names no section is a level with every section closed, and the way in -
 *										a row, a link, the address a page is loaded on - opens the first one. The words of the address are the origins of the list; the
 *										theme, the group and the sections are keys - groups, brand, settings and css are kept from the register, so that no group has one -
 *										and the key of an own theme, own:<key>, is one segment like any other.
 *
 *										The preview shows the page that is chosen for the theme - "Automatically" first: the demo of the group that is open, where
 *										the register has one, else the start page - and a thumbnail on each card of the list shows the start page of that theme.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// The steps of a knob, how long before a token of a thumbnail runs out - in milliseconds - a new one is asked for, and the widths of the preview
	// (the page is laid out at the width of each, which previewFrame() knows)
	const STEPS		= [ -2, -1, 0, 1, 2 ];
	const GRACE		= 5000;
	const WIDTHS	= [ 'mobile', 'tablet', 'desktop' ];

	// Below this width of the preview - in pixels - a person who has chosen no width is shown the page as a phone shows it
	const NARROW	= 520;

	// The page a thumbnail of a theme draws, in pixels, and the box it is drawn into is as high as these two say
	const THUMB		= { width : 1280, height : 800 };

	// The query that asks the website for the demo of a group in place of a page (see Modules\Themes)
	const DEMO		= 'nino-theme-demo';

	// The page has no components: its knobs stand in these sections, in this order, and a knob that is in none stands in 'more'
	const PAGE_SECTIONS	= [ [ 'type', [ 'size', 'text', 'weight' ] ], [ 'measures', [ 'width', 'space', 'radius', 'line', 'density' ] ], [ 'motion', [ 'motion' ] ] ];
	const MORE					= 'more';

	// The names of the sections on the first level of a theme - the groups, the settings, the own css - and of the brand, which has a level of its
	// own. No group of the register takes one of them, and a group that is called one is not shown
	const RESERVED	= [ 'groups', 'brand', 'settings', 'css' ];
	const LEVEL_ONE	= [ 'groups', 'settings', 'css' ];

	// The languages the name and the description of an own theme are said in, and what a version is - as the kernel holds a package to it - and what no name or description may hold
	const LOCALES		= [ 'de_DE', 'en_US' ];
	const VERSION		= /^\d{1,4}\.\d{1,4}\.\d{1,4}(?:-[A-Za-z0-9.]{1,20})?$/;
	const UNSAFE		= /[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]|[<>]|\[\[/u;

	// The values of the brand, and the sections they stand in on its level
	const BRAND_KEYS		= [ 'color-1', 'color-2', 'tone', 'mode', 'font-title', 'font-text', 'font-button' ];
	const BRAND_SECTIONS	= [ [ 'colours', [ 'color-1', 'color-2', 'tone' ] ], [ 'type', [ 'font-title', 'font-text', 'font-button' ] ], [ 'mode', [ 'mode' ] ], [ 'logo', [] ] ];
	const TONES				= [ 'warm', 'neutral', 'cool' ];
	const MODES				= [ 'light', 'dark', 'auto' ];

	// The pairs of the palette that are told, by the text and the ground they are made of; the dark mode has the picture under the veil as well
	const PAIR_ROLES		= [ 'ink', 'quiet', 'accent' ];
	const PAIR_GROUNDS		= { light : [ 'base', 'alt', 'tint' ], dark : [ 'base', 'alt', 'tint', 'picture' ] };
	const ROLES				= [ 'base', 'alt', 'tint', 'ink', 'quiet', 'line', 'accent', 'on' ];

	// How long the hand rests while a text is typed before the draft is asked for
	const TYPING	= 400;

	// A value of a ladder that is written beside the name of its knob as it stands: a length, a number, a share. A calculation is measured
	const PLAIN_VALUE		= /^-?\d*\.?\d+[a-z%]{0,3}$/;
	const CALCULATED		= /calc\(|var\(|min\(|max\(|clamp\(/;
	const LENGTH				= /^-?\d*\.?\d+(?:px|rem|em|ch|vw|vh|pt)$/;
	const REM						= /^(-?\d*\.?\d+)rem$/;

	/**
	 *	What the panel holds: the list, the theme that is open with its saved description and its working mix, the
	 *	description of the draft and the token of its preview
	 */
	const S = {
		list			: null,
		ready			: false,
		key				: '',
		theme			: null,
		saved			: null,
		mix				: null,
		details		: null,
		described	: null,
		active		: null,
		query			: '',
		picked		: {},
		demo			: '',
		cssFaults	: [],
		cssRule		: [],
		cssFindings : [],
		listing		: true,
		from			: 'all',
		find			: '',
		applyFilter	: null,
		markedLabel	: '',
		thumbs		: {},
		looking		: null,
		width			: 'desktop',
		mark			: '',
		structural : null,
		failure		: null,
		view			: null,
		at				: [],
		chosen		: false,
		hints			: [],
		healed		: '',
		said			: false,
		stamp			: '',
		pictureStamp	: '',
		brand			: null,
		brandStamp	: '',
		state			: '',
		canRestore	: false,
		last			: null,
		current		: null,
		invalid		: {},
		inherited	: {},
		blocked		: '',
		leftFor		: '',
		partSteps	: '',
		exported	: null,
		stored		: {},
	};

	/**
	 *	A word of the panel in the language of the interface: a fill /_admin/themes/<key>
	 *
	 *	@param		{string}		key
	 *	@param		{...*}			params			What goes where the text has %s, %d or %n
	 *
	 *	@return		{string}
	 */
	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/themes/'+ key ), ...params );
	};

	// A title inside a section that has a name of its own (the palette), with the sentence that explains what stands under it behind a (?) at the title - never an open paragraph.
	// What explains a whole section stands in the head of the accordion (its option help), and a title that only says the name of its section is not drawn
	const titled = function( title, sentence ) {

		const row = el( 'div', 'nino-admin-field-name themes-fieldname themes-titled' );

		row.appendChild( el( 'span', '', title ) );
		row.appendChild( Nino.adminUi.fieldHelp( sentence, { name : title } ) );

		return row;
	};

	/**
	 *	Why a theme or a part is not used, in the words of the panel: the API sends the code of the reason and what goes into its sentence
	 *
	 *	@param		{Object}		why					{ code, params }
	 *
	 *	@return		{string}
	 */
	const reasonText = function( why ) {
		return word( 'why/'+ why.code, ...why.params );
	};

	/**
	 *	What the API answered, with the part that a refused mix was wrong at said in the word of the panel: the answer carries the key of the group as
	 *	its second param, and the sentence of the part has the label the register gives that group - the English sentence of the refusal is for the log
	 *
	 *	@param		{Object|null}		response			The body of a failed request
	 *
	 *	@return		{Object|null}
	 */
	const spoken = function( response ) {

		if( response === null || typeof response !== 'object' || response.code !== 'themes_mix' || Array.isArray( response.params ) === false || typeof response.params[1] !== 'string' || response.params[1] === '' )
			return response;

		const group = response.params[1];
		const known = S.list === null ? undefined : S.list.groups.find( function( candidate ) { return candidate.key === group } );

		if( group !== 'page' && known === undefined )
			return response;

		return Object.assign( {}, response, { code : 'themes_mix_part', params : [ group === 'page' ? word('word/page') : localized( known.label ) ] } );
	};

	/**
	 *	A text the API sends as a locale => text map, in the language of the interface; the English one where there is
	 *	none of it, else the first
	 *
	 *	@param		{string|Object}		value
	 *
	 *	@return		{string}
	 */
	const localized = function( value ) {

		if( typeof value === 'string' )
			return value;

		if( value === null || typeof value !== 'object' )
			return '';

		const tag			= String( ( dc.documentElement && dc.documentElement.lang ) || '' ).replace( '-', '_' );
		const names		= Object.keys( value );
		const near		= names.find( function( name ) { return tag !== '' && name.slice( 0, 2 ) === tag.slice( 0, 2 ) } );

		return String( value[tag] ?? ( near !== undefined ? value[near] : undefined ) ?? value.en_US ?? value[names[0]] ?? '' );
	};

	const clone = function( value ) {
		return JSON.parse( JSON.stringify( value ) );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	// An element emptied, and the pieces put into it
	const fill = function( parent, ...pieces ) {

		parent.innerHTML = '';
		pieces.forEach( function( piece ) { parent.appendChild( piece ) } );

		return parent;
	};

	// The address of the window: the panel and its parts, whose keys are the keys of the API - the key of an own theme is own:<key>, which the router writes as one segment
	const here = function() {

		const at = Nino.admin.router.current();

		return { panel : at.panel, parts : at.parts };
	};

	// Whether a node is the root or stands below it
	const within = function( root, node ) {

		for( let at = node; at !== null && at !== undefined; at = at.parentNode )
			if( at === root )
				return true;

		return false;
	};

	// --- what the working mix says --------------------------------------------------------------------------

	/**
	 *	A mix as a string that says the same for the same mix: the parts in order, a part that stands for the standard part
	 *	and says nothing more left out, a knob on its middle step left out
	 *
	 *	@param		{Object}		mix
	 *
	 *	@return		{string}
	 */
	const canon = function( mix ) {

		const parts = {};

		Object.keys( mix.parts ?? {} ).sort().forEach( function( group ) {

			const entry		= mix.parts[group];
			const values	= {};
			const standard	= {};

			Object.keys( entry.values ?? {} ).sort().forEach( function( key ) {
				if( entry.values[key] !== 0 )
					values[key] = entry.values[key];
			} );

			Object.keys( entry.standard ?? {} ).sort().forEach( function( key ) {
				standard[key] = entry.standard[key];
			} );

			if( ( entry.from ?? 'standard' ) === 'standard' && Object.keys( values ).length === 0 && Object.keys( standard ).length === 0 && entry.css === undefined )
				return;

			parts[group] = { from : entry.from ?? 'standard', values : values, standard : standard };

			// The css of a part is part of the group only where one was typed for it
			if( entry.css !== undefined )
				parts[group].css = cssOf( entry );
		} );

		return JSON.stringify( { name : mix.name ?? '', css : cssOf( mix ), parts : parts } );
	};

	// The own css as the server keeps it: one line ending, no space round it
	const cssOf = function( mix ) {
		return String( mix.css ?? '' ).replace( /\r\n?/g, '\n' ).trim();
	};

	// The brand as a string that says the same for the same brand: each value, and where it is the project's own, what it is
	const canonBrand = function( brand ) {
		return JSON.stringify( BRAND_KEYS.map( function( key ) { return brand[key].own === true ? [ key, brand[key].value ] : [ key ] } ) );
	};

	const mixDirty = function() {
		return S.ready === true && canon( S.mix ) !== canon( S.saved.mix );
	};

	const brandDirty = function() {
		return S.ready === true && canonBrand( S.brand ) !== canonBrand( S.saved.brand.stored );
	};

	// The details of an own theme as a string that says the same for the same details: the version, the name in the other language, the description in each language and the two texts as the
	// file will hold them - no line end at their end, one kind of line end
	const canonDetails = function( details ) {

		if( details === null || details === undefined )
			return '';

		const text = function( value ) { return String( value ?? '' ).replace( /\r\n?/g, '\n' ).replace( /\s+$/, '' ) };

		return JSON.stringify( [ String( details.version ?? '' ).trim(), String( details.other ?? '' ).trim(), LOCALES.map( function( locale ) { return String( ( details.description ?? {} )[locale] ?? '' ).trim() } ), text( details.licence ), text( details.readme ) ] );
	};

	const detailsDirty = function() {
		return S.ready === true && S.details !== null && canonDetails( S.details ) !== canonDetails( S.saved.details );
	};

	// The draft is the state the server holds: the mix and the brand of an answer
	const draftFrom = function( saved ) {

		S.mix = clone( saved.mix );
		S.mix.parts = S.mix.parts ?? {};
		S.details = saved.details === undefined || saved.details === null ? null : clone( saved.details );
		S.brand = clone( saved.brand.stored );
		S.invalid = {};
		S.inherited = {};
	};

	// The draft is dropped: what the part has of knobs and variants is what the saved state says
	const dropDraft = function() {

		draftFrom( S.saved );
		take( S.saved );
	};

	const isDirty = function() {
		return mixDirty() === true || brandDirty() === true || detailsDirty() === true;
	};

	// The entry of the working mix for a group; one is made for a group the mix does not name
	const partOf = function( group ) {
		S.mix.parts = S.mix.parts ?? {};
		S.mix.parts[group] = S.mix.parts[group] ?? { from : 'standard' };
		return S.mix.parts[group];
	};

	const stepOf = function( mix, group, key ) {
		return ( ( ( mix.parts ?? {} )[group] ?? {} ).values ?? {} )[key] ?? 0;
	};

	// The component of a group a knob belongs to: <component>.<name>
	const componentOf = function( key ) {
		return key.indexOf('.') === -1 ? '' : key.slice( 0, key.indexOf('.') );
	};

	const described = function( group ) {
		return S.described.groups[group];
	};

	// The css the part of a group has, as the panel holds it: what open said, and what a draft said of the group whose part was just changed - the other drafts leave it out
	const storedCss = function( group ) {
		return S.stored[group] ?? '';
	};

	const keepCss = function( answer ) {
		Object.keys( answer.groups ).forEach( function( group ) {
			if( typeof answer.groups[group].css === 'string' )
				S.stored[group] = answer.groups[group].css;
		} );
	};

	// The standard variant of a component as the draft has it: what the mix says, else what the part says
	const standardOf = function( group, name ) {

		const said = ( partOf( group ).standard ?? {} )[name];

		if( said !== undefined )
			return said;

		const found = described( group ).components.find( function( component ) { return component.name === name } );

		return found === undefined ? 'regular' : found.standard;
	};

	const savedStandardOf = function( group, name ) {

		const entry = ( S.saved.groups[group] ?? { components : [] } ).components.find( function( component ) { return component.name === name } );

		return entry === undefined ? 'regular' : entry.standard;
	};

	const groupLabel = function( group ) {
		return group === 'page' ? word('word/page') : localized( described( group ).label );
	};

	const themeName = function( key ) {

		const found = S.list === null ? undefined : S.list.themes.find( function( theme ) { return theme.key === key } );

		return found === undefined ? key : localized( found.name );
	};

	// Where the part of a group comes from, as a name: the standard part, a theme, or the project's copy of one
	const sourceOf = function( group ) {

		const entry = described( group );

		// The part of an own theme that no installed theme has the same of: it is the theme's own, changed from what it was or made by hand
		if( entry.origin === 'own' )
			return word('word/changed');

		if( entry.theme === '' )
			return word('word/standard');

		return themeName( entry.theme )+ ( entry.package === 'missing' ? ' ('+ word('word/copy')+ ')' : '' );
	};

	// Whether a name is one of a group of the register: not one of the sections of the first level, and one the draft describes
	const isGroup = function( name ) {
		return RESERVED.indexOf( name ) === -1 && S.described.groups[name] !== undefined;
	};

	// The groups as a page is read from the top down: the page, the header, the rest by name in the language of the interface, the footer last.
	// The register's order is the order of its keys, which is none of these
	const groupKeys = function() {

		const names = S.list.groups.map( function( group ) { return group.key } ).filter( function( group ) { return group !== 'page' && isGroup( group ) === true && group !== 'header' && group !== 'footer' } );

		names.sort( function( a, b ) { return groupLabel( a ).localeCompare( groupLabel( b ) ) } );

		return [ 'page' ].concat( isGroup('header') === true ? [ 'header' ] : [], names, isGroup('footer') === true ? [ 'footer' ] : [] );
	};

	/**
	 *	The sections of a group, each a set of knobs and, for a component with more than one variant, the choice of its
	 *	standard variant: one for each component, and for the page the sets named above
	 *
	 *	@param		{string}		group
	 *
	 *	@return		{Array}										[ { key, label, component, variants, knobs } ]
	 */
	const sectionsOf = function( group ) {

		const entry = described( group );

		if( group === 'page' ) {

			const taken = [];
			const list = [];

			PAGE_SECTIONS.forEach( function( set ) {

				const knobs = entry.knobs.filter( function( knob ) { return set[1].indexOf( knob.key ) !== -1 } );
				knobs.forEach( function( knob ) { taken.push( knob.key ) } );

				if( knobs.length > 0 )
					list.push( { key : set[0], label : word( 'word/'+ set[0] ), component : null, variants : null, knobs : knobs } );
			} );

			const rest = entry.knobs.filter( function( knob ) { return taken.indexOf( knob.key ) === -1 } );

			if( rest.length > 0 )
				list.push( { key : MORE, label : word('word/more'), component : null, variants : null, knobs : rest } );

			return list;
		}

		const names = entry.components.map( function( component ) { return component.name } );

		// The components in the order their knobs come in, those with none after them in the order of the register
		const rank = function( name ) {
			const at = entry.knobs.findIndex( function( knob ) { return componentOf( knob.key ) === name } );
			return at === -1 ? entry.knobs.length : at;
		};

		const ordered = entry.components.map( function( component, at ) { return [ component, at ] } ).sort( function( x, y ) { return rank( x[0].name ) - rank( y[0].name ) || x[1] - y[1] } ).map( function( pair ) { return pair[0] } );

		const list = ordered.map( function( component ) {
			const label = localized( component.label );

			return {
				key			: component.name,
				// The register may call the group and its component by one word: the component is then told by its name too
				label		: label === groupLabel( group ) ? label+ ' ('+ component.name+ ')' : label,
				component	: component.name,
				variants	: component.variants.length > 1 ? component.variants : null,
				knobs		: entry.knobs.filter( function( knob ) { return componentOf( knob.key ) === component.name } ),
			};
		} );

		// A knob of the part for a component the group has not: it is shown, and not lost
		const rest = entry.knobs.filter( function( knob ) { return names.indexOf( componentOf( knob.key ) ) === -1 } );

		if( rest.length > 0 )
			list.push( { key : MORE, label : word('word/more'), component : null, variants : null, knobs : rest } );

		return list;
	};

	const variantLabel = function( variant ) {

		if( typeof variant.label === 'object' && variant.label !== null )
			return localized( variant.label );

		const known = Nino.content.getText( '/_admin/themes/variant/'+ variant.name );

		return known !== '' ? known : Nino.adminUi.humanize( variant.name );
	};

	// "Soft surface . 1 of 2 knobs changed": what a closed head of a section says
	const summaryOf = function( group, section ) {

		const moved = section.knobs.filter( function( knob ) { return stepOf( S.mix, group, knob.key ) !== 0 } ).length;
		const parts = [];

		if( section.variants !== null ) {
			const chosen = section.variants.find( function( variant ) { return variant.name === standardOf( group, section.component ) } );
			parts.push( chosen === undefined ? standardOf( group, section.component ) : variantLabel( chosen ) );
		}

		if( section.knobs.length > 0 ) {
			if( moved === 0 )
				parts.push( word( section.knobs.length === 1 ? 'msg/knob-one' : 'msg/knobs', section.knobs.length ) );
			else if( section.knobs.length === 1 )
				parts.push( word('msg/moved-one') );
			else
				parts.push( word( 'msg/moved', moved, section.knobs.length ) );
		}
		else if( section.variants === null )
			parts.push( word('msg/follows') );

		return parts.join(' · ');
	};

	// Whether a section differs from the saved state: the same part, and another variant or step in it
	const changedIn = function( group, section ) {

		const entry	= partOf( group );
		const was		= ( S.saved.mix.parts ?? {} )[group] ?? { from : 'standard' };

		if( ( was.from ?? 'standard' ) !== entry.from )
			return false;

		if( section.variants !== null && standardOf( group, section.component ) !== savedStandardOf( group, section.component ) )
			return true;

		return section.knobs.some( function( knob ) { return stepOf( S.mix, group, knob.key ) !== stepOf( S.saved.mix, group, knob.key ) } );
	};

	// Whether a group differs from the saved state: another part, or a section that does
	const groupChanged = function( group ) {

		const was = ( S.saved.mix.parts ?? {} )[group] ?? { from : 'standard' };

		return partOf( group ).from !== ( was.from ?? 'standard' ) || partCssChanged( group ) === true || sectionsOf( group ).some( function( section ) { return changedIn( group, section ) } );
	};

	// Whether css was typed for the part of a group, which is other than the css the part has
	const partCssChanged = function( group ) {
		return ( ( S.mix.parts ?? {} )[group] ?? {} ).css !== undefined;
	};

	// What the ladder of a knob says at a step, where it is a plain length or number: calc() and var() say nothing beside a name
	const valueOf = function( knob, step ) {

		let value = knob.ladder[step + 2];

		if( typeof value === 'object' && value !== null ) {
			const tokens = Object.keys( value );
			value = tokens.length === 1 ? value[tokens[0]] : '';
		}

		return typeof value === 'string' && PLAIN_VALUE.test( value ) === true ? value : '';
	};

	/**
	 *	What a calculation comes to, in pixels: the value is given to a box in the page of the frame, which has the tokens of the draft, and the
	 *	box is measured. Nothing where the frame is not loaded, where the page cannot be read or where the value is none that a box can have
	 *
	 *	@param		{string}		value
	 *
	 *	@return		{string}
	 */
	const measure = function( value ) {

		try {
			const frame = S.view === null ? null : S.view.frame;

			if( frame === null || frame.getAttribute('aria-busy') === 'true' || frame.contentDocument === null || frame.contentDocument === undefined || !frame.contentDocument.body )
				return '';

			const probe = frame.contentDocument.createElement('div');

			probe.style.position = 'absolute';
			probe.style.visibility = 'hidden';
			probe.style.width = value;

			if( probe.style.width === '' )
				return '';

			frame.contentDocument.body.appendChild( probe );

			const width = probe.getBoundingClientRect().width;

			probe.remove();

			return isFinite( width ) === true && width > 0 ? ( Math.round( width * 10 ) / 10 )+ 'px' : '';
		} catch( e ) {
			return '';
		}
	};

	/**
	 *	The size of a rem in the panel, in pixels: 16 where the browser says none
	 *
	 *	@return		{number}
	 */
	const rootSize = function() {

		try {
			const size = parseFloat( wn.getComputedStyle( dc.documentElement ).fontSize );

			return isFinite( size ) === true && size > 0 ? size : 16;
		} catch( e ) {
			return 16;
		}
	};

	// What stands beside the name of a knob at a step: the value that is measured, in pixels, where it is a length or a calculation and the frame
	// has loaded the draft; else the value as it is written, where that is plain
	const hintOf = function( knob, step ) {

		let raw = knob.ladder[step + 2];

		if( typeof raw === 'object' && raw !== null )
			raw = Object.keys( raw ).length === 1 ? raw[Object.keys( raw )[0]] : '';

		if( typeof raw === 'string' && ( LENGTH.test( raw ) === true || CALCULATED.test( raw ) === true ) ) {

			const measured = measure( raw );

			if( measured !== '' )
				return measured;

			// Where nothing can be measured - the preview is hidden or has not loaded - a length in rem comes to the pixels of the root of the panel
			const rem = REM.exec( raw );

			if( rem !== null )
				return ( Math.round( parseFloat( rem[1] ) * rootSize() * 10 ) / 10 )+ 'px';
		}

		return valueOf( knob, step );
	};

	// The values beside the knobs that are on screen, once more: the frame has loaded and has the tokens of the draft
	const refreshHints = function() {

		S.hints.forEach( function( entry ) {
			entry.hint.textContent = hintOf( entry.knob, stepOf( S.mix, entry.group, entry.knob.key ) );
		} );
	};

	// --- the draft --------------------------------------------------------------------------------------------

	/**
	 *	The mix as preview and save take it: the css and the parts of the working mix, and the name where the theme is an own one
	 *
	 *	@return		{Object}
	 */
	const sendable = function() {

		const mix = { parts : clone( S.mix.parts ?? {} ) };

		// The css of a part that the server would refuse is not sent either: the group is drawn with the part it has, and the field says why
		Object.keys( mix.parts ).forEach( function( group ) {
			if( partCssProblem( group ) !== '' )
				delete mix.parts[group].css;
		} );

		// A css that the server would refuse is not sent: the draft is made without it, and the field says why
		if( typeof S.mix.css === 'string' && cssProblem() === '' )
			mix.css = S.mix.css;

		if( S.theme.kind === 'own' )
			mix.name = S.mix.name ?? S.theme.name;

		return mix;
	};

	/**
	 *	What the draft describes, taken in: the groups of the answer and what the mix may keep of them - a step of a knob the
	 *	part has, a variant the component has
	 *
	 *	@param		{Object}		answer				The body of open or of preview
	 *
	 *	@return		{Array}										What the person had set and the part does not have: the names of the knobs and of the variants
	 */
	const take = function( answer ) {

		const old = S.described;
		const dropped = [];

		S.described = answer;

		keepCss( answer );

		Object.keys( S.mix.parts ?? {} ).forEach( function( group ) {

			const entry = S.mix.parts[group];
			const known = answer.groups[group];

			if( known === undefined )
				return;

			// A part that rests for the css that was typed for it has the knobs of the standard part, and what was set for the knobs of the part is what the css is to put right
			if( entry.css !== undefined && known.cssRule.length > 0 )
				return;

			Object.keys( entry.values ?? {} ).forEach( function( key ) {

				if( known.knobs.some( function( knob ) { return knob.key === key } ) === true )
					return;

				// What the person set and the new part has no knob for: told by its name
				const was = old !== null && old !== undefined && old.groups[group] !== undefined ? old.groups[group].knobs.find( function( knob ) { return knob.key === key } ) : undefined;

				if( entry.values[key] !== 0 )
					dropped.push( was === undefined ? key : localized( was.label ) );

				delete entry.values[key];
			} );

			Object.keys( entry.standard ?? {} ).forEach( function( name ) {

				const component = known.components.find( function( candidate ) { return candidate.name === name } );

				if( component !== undefined && component.variants.some( function( variant ) { return variant.name === entry.standard[name] } ) === true )
					return;

				const before = old !== null && old !== undefined && old.groups[group] !== undefined ? old.groups[group].components.find( function( candidate ) { return candidate.name === name } ) : undefined;
				const chosen = before === undefined ? undefined : before.variants.find( function( variant ) { return variant.name === entry.standard[name] } );

				dropped.push( word( 'msg/variant-of', chosen === undefined ? entry.standard[name] : variantLabel( chosen ), before === undefined ? name : localized( before.label ) ) );
				delete entry.standard[name];
			} );
		} );

		return dropped;
	};

	/**
	 *	The page the preview shows: the one the person chose for this theme, or '' where "Automatically" is chosen - the demo of the group that is
	 *	open, or the start page where there is none
	 *
	 *	@return		{string}
	 */
	const pageOf = function() {

		const picked = S.picked[S.key] ?? '';

		return pagePaths().indexOf( picked ) === -1 ? '' : picked;
	};

	// The start page: the home of the site where the list has it, else the first page it names
	const homeOf = function() {
		return pagePaths().indexOf('/') !== -1 ? '/' : ( pagePaths()[0] ?? '/' );
	};

	// The group whose demo the screen shows: the one that is named, where the register has a demo for it and the screen has the group; else ''
	const demoOf = function( group ) {

		const known = S.list.groups.find( function( candidate ) { return candidate.key === group } );

		return known !== undefined && known.demo === true && isGroup( group ) === true ? group : '';
	};

	/**
	 *	The address of the page of the preview: the page, the token of the draft, the component to outline and - where "Automatically" is chosen and
	 *	the group that is open has a demo - the group whose demo is drawn in place of the page
	 *
	 *	@return		{string}
	 */
	const previewUri = function() {

		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';
		const chosen = pageOf();

		// The demo is the answer of the start address of the site and of no other
		const shown = chosen === '' ? ( S.demo !== '' ? '/' : homeOf() ) : chosen;

		// A page of this site and nothing else: a path that starts with one slash, as the list of the API gives them
		const page = /^\/(?![\/\\])/.test( shown ) === true ? shown : '/';

		return dir+ page+ '?'+ S.query+ ( S.mark === '' || chosen === '' ? '' : '&mark='+ encodeURIComponent( S.mark ) )+ ( chosen === '' && S.demo !== '' ? '&'+ DEMO+ '='+ encodeURIComponent( S.demo ) : '' );
	};

	/**
	 *	A page the frame has loaded that is not the draft - a link in the preview was followed: the page is taken for the one that is chosen, where the
	 *	list has it, and loaded with the token; else the chosen page is loaded once more. A page that is loaded without the token twice in a row is
	 *	left as it is, so that a page that sends the frame elsewhere cannot keep it loading for ever
	 *
	 *	@return		{void}
	 */
	const heal = function() {

		if( S.view === null || S.query === '' )
			return;

		// A frame that has no window has no page yet
		if( S.view.frame.contentWindow === null || S.view.frame.contentWindow === undefined )
			return;

		// A page of another site cannot be read: what cannot be read is no page of the preview
		let href = '';
		let path = '';
		let held = false;

		try {
			const at = S.view.frame.contentWindow.location;

			if( at === null || at === undefined )
				return;

			if( String( at.protocol ) === 'about:' )
				return;

			held = String( at.search ).indexOf( S.query ) !== -1;
			href = String( at.href );

			const dir = typeof Nino.dir === 'string' ? Nino.dir : '';

			path = String( at.pathname ).indexOf( dir+ '/' ) === 0 || String( at.pathname ) === dir ? String( at.pathname ).slice( dir.length ) || '/' : String( at.pathname );
		} catch( e ) {
			href = '(unreadable)';
			path = '';
		}

		if( held === true ) {
			S.healed = '';
			return;
		}

		if( href === S.healed )
			return;

		S.healed = href;

		if( pagePaths().indexOf( path ) !== -1 ) {
			S.picked[S.key] = path;
			S.view.tools.pages.value = path;
		}
		else
			S.view.line.idle( word('msg/page-unknown') );

		loop.reload();
	};

	/**
	 *	The loop that keeps the preview in step with the draft (Nino.adminUi.previewFrame()): the draft is the working mix and the brand, the frame the one
	 *	of the screen that is open - none while a theme is being opened, when the first draft is asked for before the screen is drawn. What an answer
	 *	does to the screen is said here: the groups it describes are taken in, a part that changed redraws its settings, and what the part does not have is
	 *	told
	 */
	const loop = Nino.adminUi.previewFrame( {
		split : {
			reload : function( src ) { return S.view === null ? undefined : S.view.split.reload( src ) },
			width : function( px ) { return S.view === null ? undefined : S.view.split.width( px ) },
		},
		send : function( token, done ) {
			// The theme is named so that the server looks up what it suggests for the brand: what is sent as the brand is the project's draft and is never a suggestion
			// The css of a part is named for the group whose part was just changed: the panel holds it for the others
			Nino.admin.themes.call( 'preview', { theme : S.key, mix : sendable(), brand : S.brand, token : token, cssOf : S.structural === null ? [] : [ S.structural ] }, done );
		},
		address : function( query ) {
			S.query = query;
			return previewUri();
		},
		onRenew : function() {
			if( S.view !== null )
				S.view.line.idle( word('msg/preview-renewed') );
		},
		onError : function( status, response ) {
			S.structural = null;
			S.failure = { status : status, response : response };
			failed( status, response );
		},

		// An answer that is no draft is no page to load: the last picture stays, and the bar says that none is drawn for now
		onUnavailable : function() {
			S.structural = null;
			S.failure = { status : 200, response : null };

			if( S.view !== null ) {
				S.view.line.idle( word('msg/preview-unavailable') );
				S.said = true;
			}
		},
		onUpdate : function( response ) {

			S.failure = null;
			S.cssFaults = Array.isArray( response.cssFaults ) === true ? response.cssFaults : [];
			S.cssRule = Array.isArray( response.cssRule ) === true ? response.cssRule : [];
			S.cssFindings = Array.isArray( response.cssFindings ) === true ? response.cssFindings : [];
			paintCssFaults();
			sayCss();
			paintBar();

			// Whether the part of the group that is open rests, before the answer and with it: a part that rests has the knobs of the standard part and a note, which a part that does not has not
			const open = S.view !== null && S.view.kind === 'group' ? S.view.group : '';
			const rested = open !== '' && S.described.groups[open] !== undefined ? S.described.groups[open].problem !== '' : null;
			const dropped = take( response );

			if( S.structural === null && rested !== null && response.groups[open] !== undefined && ( response.groups[open].problem !== '' ) !== rested )
				S.structural = open;

			// What the answer finds in the css of the part that is open is said at its field - the draft's own, which a change of the part draws anew - and in the bar, which says
			// what keeps the draft from being saved: the groups the answer describes are taken in at this point
			if( S.structural === null && open !== '' )
				paintPartCss( open );

			paintBar();

			// The structure of the screen changed with this answer - another part of a group, or the part that is open rests or does not rest since the css that was typed: it is drawn anew,
			// and the field keeps its text, its focus and its caret
			if( S.structural !== null ) {
				const group = S.structural;
				const area = dc.getElementById('themes-part-css');
				const caret = area !== null && dc.activeElement === area ? [ area.selectionStart, area.selectionEnd ] : null;

				S.structural = null;
				draw( group );

				const redrawn = dc.getElementById('themes-part-css');

				if( caret !== null && redrawn !== null && typeof redrawn.setSelectionRange === 'function' )
					redrawn.setSelectionRange( caret[0], caret[1] );
			}

			if( S.view !== null && typeof S.view.repaint === 'function' )
				S.view.repaint();

			// A refusal is told until the state is right again, which it is with a draft that was made; and what the part does not have is said, and the steps that were replaced
			const told = ( dropped.length > 0 ? [ word( 'msg/dropped', dropped.join(', ') ) ] : [] ).concat( S.partSteps !== '' ? [ S.partSteps ] : [] );

			S.partSteps = '';

			if( S.view !== null && told.length > 0 ) {
				S.view.line.idle( told.join(' ') );
				S.said = true;
			}
			else if( S.view !== null && S.blocked === '' && ( S.view.line.state === 'error' || S.said === true ) ) {
				S.view.line.idle();
				S.said = false;
			}
		},
	} );

	// Say what failed in the bar, and keep what is on screen: the mix is the person's, a failed draft takes nothing of it
	const failed = function( status, response ) {

		if( S.view !== null )
			S.view.line.error( status, spoken( response ), '/_admin/themes/error/preview' );
	};

	// --- the screen of one theme -----------------------------------------------------------------------------

	const changed = function() {

		paintBar();
		paintHeads();

		if( typeof Nino.admin.dirty === 'object' && Nino.admin.dirty !== null && typeof Nino.admin.dirty.refresh === 'function' )
			Nino.admin.dirty.refresh();
	};

	/**
	 *	A knob moved to a step: the section says it, the value beside the name follows, and the draft is asked for when the hand rests
	 *
	 *	@return		{void}
	 */
	const setKnob = function( group, section, knob, step, hint ) {

		const entry = partOf( group );

		entry.values = entry.values ?? {};

		if( step === 0 )
			delete entry.values[knob.key];
		else
			entry.values[knob.key] = step;

		hint.textContent = hintOf( knob, step );
		paintSection( group, section );
		changed();
		loop.schedule();
	};

	// A standard variant chosen. Where it is the saved one and the saved mix says nothing, the mix says nothing again
	const setVariant = function( group, section, name ) {

		const entry		= partOf( group );
		const was		= ( S.saved.mix.parts ?? {} )[group] ?? { from : 'standard' };

		entry.standard = entry.standard ?? {};

		if( ( was.from ?? 'standard' ) === entry.from && savedStandardOf( group, section.component ) === name && ( was.standard ?? {} )[section.component] === undefined )
			delete entry.standard[section.component];
		else
			entry.standard[section.component] = name;

		paintSection( group, section );
		changed();
		loop.schedule();
	};

	const paintSection = function( group, section ) {

		if( S.view !== null && S.view.accordion !== null )
			S.view.accordion.update( section.key, { summary : summaryOf( group, section ), badge : changedIn( group, section ) === true ? word('state/changed-mark') : '' } );
	};

	/**
	 *	One section of the settings of a group: the choice of the standard variant and a row of steps for each knob, and
	 *	where there is neither the sentence that the component follows the brand and the page
	 *
	 *	@return		{Element}
	 */
	const bodyOf = function( group, section ) {

		const body = el('div');

		if( section.variants !== null ) {

			const id = 'themes-'+ group+ '-'+ section.key+ '-variant';
			const choices = section.variants.map( function( variant ) { return { value : variant.name, label : variantLabel( variant ) } } );
			const choose = function( value ) { setVariant( group, section, value ) };

			if( choices.length <= 4 ) {
				const name = el( 'div', 'nino-admin-field-name', word('label/variant') );
				name.id = id;
				body.appendChild( name );
				body.appendChild( Nino.adminUi.steps( { labelledby : id, wide : true, steps : choices, value : standardOf( group, section.component ), onChange : choose } ).el );
			}
			else
				body.appendChild( Nino.adminUi.selectField( { key : id, label : word('label/variant'), options : choices, value : standardOf( group, section.component ), onChange : choose } ) );
		}

		section.knobs.forEach( function( knob ) {

			const id = 'themes-'+ group+ '-'+ knob.key.replace( '.', '-' );
			const name = el( 'div', 'nino-admin-field-name', localized( knob.label ) );
			const hint = el( 'span', 'nino-admin-hint themes-value', hintOf( knob, stepOf( S.mix, group, knob.key ) ) );

			S.hints.push( { knob : knob, group : group, hint : hint } );

			name.id = id;

			if( knob.extra === true )
				name.appendChild( el( 'span', 'nino-admin-badge themes-extra', word( 'chip/extra', sourceOf( group ) ) ) );

			name.appendChild( hint );
			body.appendChild( name );
			body.appendChild( Nino.adminUi.steps( { labelledby : id, wide : true, steps : STEPS, value : stepOf( S.mix, group, knob.key ), standard : knob.delivered ?? 0, onChange : function( value ) { setKnob( group, section, knob, value, hint ) } } ).el );
		} );

		if( section.knobs.length === 0 && section.variants === null )
			body.appendChild( Nino.adminUi.hint( word('hint/follows') ) );

		return body;
	};

	// The part a group takes: the standard part and each theme that has one - one that rests is named with the reason and cannot be chosen
	const partChoice = function( group ) {

		const entry		= described( group );
		const options	= [ { value : 'standard', label : word('label/standard-part'), disabled : false } ];
		let current		= entry.from === 'standard' ? 'standard' : entry.from;

		entry.offers.forEach( function( offer ) {

			const value = offer.theme+ '@'+ offer.version;

			options.push( { value : value, label : themeName( offer.theme )+ ( offer.ok === true ? '' : ' ('+ word('word/rests')+ ')' ), disabled : offer.ok === false } );

			if( entry.theme === offer.theme && entry.package === 'installed' )
				current = value;
		} );

		// The part of a theme that is not installed: the project's copy, with the version it was made from
		if( options.some( function( option ) { return option.value === current } ) === false )
			options.push( { value : current, label : sourceOf( group ), disabled : false } );

		const field = Nino.adminUi.selectField( { key : 'part-'+ group, label : word('label/part-of'), options : options, value : current, onChange : function( value ) { choosePart( group, value, select, current ) } } );
		const select = field.querySelector('select');

		select.id = 'themes-part-'+ group;

		Array.from( select.children ).forEach( function( option ) {
			option.disabled = options.find( function( candidate ) { return candidate.value === option.value } ).disabled === true;
		} );

		return field;
	};

	/**
	 *	Another part chosen for a group. Where css was typed for the part that is there, the choice asks first: the css that was written for that part is lost with it - the new part has the css it has -
	 *	and Cancel leaves the choice and the field as they were
	 *
	 *	@param		{string}				group
	 *	@param		{string}				value				The part that was chosen
	 *	@param		{Element}				select			The choice
	 *	@param		{string}				was					The part that stood
	 *
	 *	@return		{void}
	 */
	const choosePart = function( group, value, select, was ) {

		if( partCssChanged( group ) === false ) {
			changePart( group, value );
			return;
		}

		Nino.adminUi.confirm( 'destructive', {
			title		: word('confirm/part-css-title'),
			message	: word( 'confirm/part-css', groupLabel( group ) ),
			yes			: word('label/part-css-drop'),
			no			: Nino.content.getText('/_admin/common/label/cancel'),
			kind		: 'danger',
			opener	: select,
			onChoose	: function( ok ) {

				if( ok === true ) {
					changePart( group, value );
					return;
				}

				select.value = was;
				land( select, S.view.title );
			},
		} );
	};

	/**
	 *	Another part for a group: the mix takes it, and the draft is asked for at once - what the group is made of is in the
	 *	answer, and the screen of the group is drawn from it. A draft that cannot be made leaves the group as it was
	 *
	 *	@return		{void}
	 */
	const changePart = function( group, value ) {

		const entry = partOf( group );
		const before = clone( entry );
		const offer = described( group ).offers.find( function( candidate ) { return candidate.theme+ '@'+ candidate.version === value } );
		const delivered = offer === undefined ? {} : Object.assign( {}, offer.values ?? {} );

		// The part stands as it does in the theme it comes from, until a knob is turned: the steps it is delivered at are the stand of its knobs. Steps that were set for
		// the part that was there are replaced by them - said where the person looks, and the bar takes the group back to what was saved
		const was = {};

		described( group ).knobs.forEach( function( knob ) { was[knob.key] = knob.delivered ?? 0 } );

		// Steps are the person's where they differ from what the part that was there is delivered at, a knob that was turned back to the middle among them
		const set = entry.values ?? {};
		const replaced = Object.keys( Object.assign( {}, set, was ) ).some( function( key ) { return ( set[key] ?? 0 ) !== ( was[key] ?? 0 ) && ( set[key] ?? 0 ) !== ( delivered[key] ?? 0 ) } );

		entry.from = value;

		// The css that was typed was for the part that stood
		delete entry.css;

		if( offer !== undefined || value === 'standard' )
			entry.values = delivered;

		S.structural = group;
		S.partSteps = replaced === true ? word( 'msg/part-steps', groupLabel( group ) ) : '';
		changed();

		loop.flush( function( ok ) {

			if( ok === true )
				return;

			S.partSteps = '';

			S.mix.parts[group] = before;
			S.structural = null;
			changed();
			draw( group );
		} );
	};

	// The note on the screen of a group whose part rests: why, in the words of the rule of mixing
	const restNote = function( group ) {

		const entry = described( group );

		if( entry.problem === '' )
			return null;

		// The part of a theme is told by the theme, the part that is the theme's own - changed by hand, or by css - is no theme to name
		return Nino.adminUi.notice( entry.origin === 'own' ? word( 'msg/rests-own', reasonText( entry.why ) ) : word( 'msg/rests', sourceOf( group ), reasonText( entry.why ) ) );
	};

	/**
	 *	The field of the css of the part of a group: the part.css the part has, or what is typed for it, which is previewed as the hand rests and is written by a save. What the server finds
	 *	in it - as the rule of a part says it - is said at the field, and keeps the draft from being saved
	 *
	 *	@param		{string}		group
	 *
	 *	@return		{Element}
	 */
	const partCssOne = function( group ) {

		const entry = partOf( group );
		const field = Nino.adminUi.codeField( {
			key			: 'part-css-'+ group,
			id			: 'themes-part-css',
			label		: word('label/part-css'),
			note		: word( 'hint/part-css', Math.round( S.list.limits.css / 1024 ) ),
			rows		: 10,
			value		: entry.css ?? storedCss( group ),
			onInput	: function( value ) { typePartCss( group, value, field.querySelector('textarea') ) },
		} );
		const text = field.querySelector('textarea');

		const box = el( 'div', 'themes-part-css' );

		text.classList.add('themes-code');
		text.name = 'part-css';
		text.dataset.described = String( text.getAttribute('aria-describedby') ?? '' );
		box.appendChild( field );
		paintPartCss( group, text );

		return box;
	};

	// The css typed for a part: it is the draft's where it is not the css the part has, and the preview is asked for where the server would take it
	const typePartCss = function( group, value, text ) {

		const entry = partOf( group );

		if( cssOf( { css : value } ) === cssOf( { css : storedCss( group ) } ) )
			delete entry.css;
		else
			entry.css = value;

		paintPartCss( group, text );
		changed();

		if( partCssProblem( group ) === '' )
			loop.schedule( TYPING );
	};

	/**
	 *	What stands at the field of the css of a part: that it is changed, and what is wrong with it - drawn anew where the answer for the draft comes
	 *
	 *	@param		{string}				group
	 *	@param		{Element}			[area]			The textarea, where it is not in the page yet
	 *
	 *	@return		{void}
	 */
	const paintPartCss = function( group, area ) {

		const text = area ?? dc.getElementById('themes-part-css');

		if( text === null )
			return;

		const label = text.closest('label') ?? text.parentNode;
		const name = label.querySelector('span');
		const old = dc.getElementById('themes-part-css-problem');
		const mark = label.querySelector('.themes-part-css-mark');
		const problem = partCssProblem( group ) !== '' ? partCssProblem( group ) : partRuleText( group );

		if( old !== null )
			old.remove();

		text.removeAttribute('aria-invalid');
		text.setAttribute( 'aria-describedby', text.dataset.described );

		if( problem !== '' )
			Nino.adminUi.fieldError( label, text, 'themes-part-css-problem', problem );

		if( partCssChanged( group ) === true && mark === null ) {
			const badge = el( 'span', 'nino-admin-badge themes-part-css-mark', word('state/changed-mark') );
			badge.dataset.state = 'warn';
			name.appendChild( badge );
		}
		else if( partCssChanged( group ) === false && mark !== null )
			mark.remove();
	};

	/**
	 *	The settings of a group - level two: the way back, the part it comes from, and a section for each component
	 *
	 *	@param		{string}		group
	 *	@param		{string|null}	[open]				The key of the section that is open; the first when none is named or there is none of that name; null for none
	 *
	 *	@return		{Element}
	 */
	const settingsOf = function( group, open ) {

		const root		= el( 'div', 'themes-settings' );
		const sections = sectionsOf( group );

		root.appendChild( subhead( backLink( group ), el( 'h3', 'themes-title', groupLabel( group ) ) ) );
		root.appendChild( partChoice( group ) );

		const note = restNote( group );

		if( note !== null )
			root.appendChild( note );

		// The page has no stylesheet: its part is its part.json alone
		if( group !== 'page' )
			root.appendChild( partCssOne( group ) );

		S.view.accordion = null;

		if( sections.length > 0 ) {

			const keys = sections.map( function( section ) { return section.key } );
			const accordion = Nino.adminUi.accordion( {
				id			: 'themes-acc',
				level		: 4,
				collapsible	: true,
				address		: { panel : 'themes', parts : [ S.key, group ] },
				open		: open === null ? [] : ( keys.indexOf( open ) === -1 ? keys[0] : open ),
				sections	: sections.map( function( section ) {
					return { key : section.key, label : section.label, summary : summaryOf( group, section ), badge : changedIn( group, section ) === true ? word('state/changed-mark') : '', content : function() { return bodyOf( group, section ) } };
				} ),
				onToggle	: function( keysOpen ) { marked( group, sections, keysOpen[0] ) },
			} );

			S.view.accordion = accordion;
			root.appendChild( accordion.el );
			marked( group, sections, accordion.get()[0], true );
		}
		else
			root.appendChild( Nino.adminUi.emptyState( word('hint/page-none') ) );

		return root;
	};

	// The component of the section that is open is outlined in the preview
	const marked = function( group, sections, key, quiet ) {

		const section = sections.find( function( candidate ) { return candidate.key === key } );

		S.mark = section === undefined || section.component === null ? '' : section.component;

		S.markedLabel = section === undefined ? '' : section.label;
		paintMarked();

		if( quiet !== true )
			loop.reload();
	};

	/**
	 *	What the line over the preview says: the component that is outlined, where a page is chosen - the demo of a group is all the component, and the
	 *	start page that stands for a group without a demo does not show it, so neither is marked - and what "Automatically" shows
	 *
	 *	@return		{void}
	 */
	const paintMarked = function() {

		if( S.view === null )
			return;

		const chosen = pageOf() !== '';

		// "Automatically" says what it shows beside the choice, in the quiet line, so that the choice itself is short enough for its field
		S.view.marked.textContent = chosen === false ? ( S.demo !== '' ? '' : word('msg/auto-home') ) : ( S.mark === '' ? word('msg/whole-page') : word( 'msg/marked', S.markedLabel ) );
	};

	/**
	 *	The first level of a theme: three sections - the groups, each with the part it comes from and where it rests that and why, the settings
	 *	of the theme and its own css. The brand stands in the groups, before the page
	 *
	 *	@param		{string|null}	[open]				The section that is open, groups where none is named; null for none
	 *
	 *	@return		{Element}
	 */
	const groupsOf = function( open ) {

		const root = el( 'div', 'themes-settings' );
		const list = el( 'ul', 'nino-admin-list themes-groups' );

		list.appendChild( brandRowOf() );

		groupKeys().forEach( function( group ) {

			const item		= el('li');
			const link		= el('a');
			const copy		= el( 'span', 'nino-admin-list-copy' );
			const entry		= described( group );
			const edited	= groupChanged( group );

			link.href = Nino.admin.router.href( 'themes', [ S.key, group ] );
			link.dataset.group = group;
			link.addEventListener( 'click', function( event ) {
				event.preventDefault();
				Nino.admin.themes.go( [ S.key, group ], { focus : 'back' } );
			} );

			copy.appendChild( el( 'strong', '', groupLabel( group ) ) );

			if( entry.problem !== '' )
				copy.appendChild( el( 'small', '', word( 'msg/rests-short', reasonText( entry.why ) ) ) );

			link.appendChild( copy );

			if( edited === true ) {
				const mark = el( 'span', 'nino-admin-badge', word('state/changed-mark') );
				mark.dataset.state = 'warn';
				link.appendChild( mark );
			}

			if( entry.problem !== '' ) {
				const rests = el( 'span', 'nino-admin-badge', word('word/rests') );
				rests.dataset.state = 'warn';
				link.appendChild( rests );
			}

			const source = el( 'span', 'themes-source', sourceOf( group ) );

			source.title = word( 'msg/part-from', sourceOf( group ) );
			link.appendChild( source );
			item.appendChild( link );
			list.appendChild( item );
		} );

		const accordion = Nino.adminUi.accordion( {
			id			: 'themes-groups',
			level		: 4,
			collapsible	: true,
			address		: { panel : 'themes', parts : [ S.key ] },
			open		: open === null ? [] : ( LEVEL_ONE.indexOf( open ) === -1 ? 'groups' : open ),
			sections	: [
				{ key : 'groups', label : word('label/groups'), help : word('hint/groups'), summary : word( 'msg/groups', groupKeys().length + 1 ), content : function() { const box = el('div'); box.appendChild( list ); reservedNotes( box ); return box } },
				{ key : 'settings', label : word('label/settings'), summary : S.mix.name ?? S.theme.name, badge : settingsChanged() === true ? word('state/changed-mark') : '', content : settingsOne },
				{ key : 'css', label : word('label/css'), summary : cssSummary(), badge : cssOf( S.mix ) !== cssOf( S.saved.mix ) ? word('state/changed-mark') : '', content : cssOne },
			],
		} );

		S.view.accordion = accordion;
		root.appendChild( accordion.el );

		return root;
	};

	// A group of the register that is called as a section of the panel is not shown as a group, and not left out unsaid: it is named, with why
	const reservedNotes = function( box ) {

		S.list.groups.filter( function( group ) { return RESERVED.indexOf( group.key ) !== -1 } ).forEach( function( group ) {
			const note = Nino.adminUi.hint( word( 'msg/group-reserved', localized( group.label ), group.key ) );
			note.classList.add('themes-reserved');
			box.appendChild( note );
		} );
	};

	// --- the own css -------------------------------------------------------------------------------------------

	// How many bytes a text comes to as the server counts them: UTF-8, a line ending as it was typed
	const bytesOf = function( text ) {
		return new TextEncoder().encode( text ).length;
	};

	/**
	 *	What is wrong with the own css of the draft, as a sentence; '' where the server takes it. The text is not read: it is too long, or it has a null byte,
	 *	and nothing else is a fault of it
	 *
	 *	@return		{string}
	 */
	const cssProblem = function() {

		const css = String( S.mix.css ?? '' );

		if( css === '' )
			return '';

		if( css.indexOf('\0') !== -1 )
			return word('error/css-null');

		return bytesOf( css ) > S.list.limits.css ? word( 'error/css-long', Math.round( S.list.limits.css / 1024 ) ) : '';
	};

	// What the css of the theme does against the rule of a theme, as the server says it of the draft: every finding in one sentence; '' where it keeps the rule
	const cssRuleText = function() {

		if( S.cssRule.length === 0 )
			return '';

		// Where the kernel gives each finding as a code with its params and its line, each is said in the language of the workbench; a finding with no sentence here - and a kernel that gives
		// no codes - is said with the English sentence of the kernel
		const said = S.cssFindings.length === S.cssRule.length ? S.cssFindings.map( function( found, at ) {

			const sentence = word( 'rule/'+ found.code, ...found.params );

			return sentence === '' ? S.cssRule[at] : sentence+ ( found.line === null || found.line === undefined ? '' : ' ('+ word( 'rule-line', found.line )+ ')' );
		} ) : S.cssRule;

		return Nino.adminUi.format( Nino.content.getText('/_admin/error/themes_css_rule'), said.join('; ') );
	};

	// The sentence at the field of the css: what the browser can tell at once, else what the rule of a theme finds in it - drawn anew where the answer for the draft comes
	const sayCss = function( area ) {

		const text = area ?? dc.getElementById('themes-css');

		if( text === null )
			return;

		const field = text.closest('label') ?? text.parentNode;
		const old = dc.getElementById('themes-css-problem');
		const problem = cssProblem() !== '' ? cssProblem() : cssRuleText();

		if( old !== null )
			old.remove();

		text.removeAttribute('aria-invalid');
		text.setAttribute( 'aria-describedby', 'themes-css-hint' );

		if( problem !== '' )
			Nino.adminUi.fieldError( field, text, 'themes-css-problem', problem );
	};

	/**
	 *  What keeps the draft from being saved, as a sentence; '' where nothing does: a colour that is no colour, or the css that the server would refuse. The
	 *  bar says it whichever section is open
	 *
	 *  @return   {string}
	 */
	const blockReason = function() {

		const colour = BRAND_KEYS.find( function( key ) { return S.invalid[key] === true } );
		const detail = Object.keys( S.invalid ).find( function( key ) { return typeof S.invalid[key] === 'string' } );

		return colour !== undefined ? word( 'error/colour-invalid', word( 'label/'+ colour ) ) : ( detail !== undefined ? S.invalid[detail] : ( cssProblem() !== '' ? cssProblem() : ( cssRuleText() !== '' ? cssRuleText() : partsBlock() ) ) );
	};

	/**
	 *	What keeps the draft from being saved for the css that was typed for a part: the first group whose css is too long, has a null byte, or breaks the rule of a part as the server said of the
	 *	draft. The css a part has is no draft of the person's: a part that rests for what its folder holds is the folder's to put right, and a save that leaves it alone is made
	 *
	 *	@return   {string}
	 */
	const partsBlock = function() {

		const group = Object.keys( S.mix.parts ?? {} ).find( function( key ) { return partCssChanged( key ) === true && ( partCssProblem( key ) !== '' || partRuleText( key ) !== '' ) } );

		return group === undefined ? '' : ( partCssProblem( group ) !== '' ? partCssProblem( group ) : partRuleText( group ) );
	};

	/**
	 *	What is wrong with the css typed for the part of a group, as a sentence the browser can tell at once; '' where the server takes it: it is too long, or it has a null byte
	 *
	 *	@param    {string}    group
	 *
	 *	@return   {string}
	 */
	const partCssProblem = function( group ) {

		const css = String( ( ( S.mix.parts ?? {} )[group] ?? {} ).css ?? '' );

		if( css === '' )
			return '';

		if( css.indexOf('\0') !== -1 )
			return word( 'error/part-css-null', groupLabel( group ) );

		return bytesOf( css ) > S.list.limits.css ? word( 'error/part-css-long', groupLabel( group ), Math.round( S.list.limits.css / 1024 ) ) : '';
	};

	/**
	 *	What the css of the part of a group does against the rule of a part, as the server says it of the draft - or of the part as it is, where it rests: every finding in one sentence, in the
	 *	words of the workbench by its code, and in the sentence of the kernel where it gave none; '' where it keeps the rule
	 *
	 *	@param    {string}    group
	 *
	 *	@return   {string}
	 */
	const partRuleText = function( group ) {

		const entry = S.described.groups[group];

		if( entry === undefined || entry.cssRule.length === 0 )
			return '';

		const said = entry.cssFindings.length === entry.cssRule.length ? entry.cssFindings.map( function( found, at ) {

			const sentence = word( 'rule/'+ found.code, ...found.params );

			return sentence === '' ? entry.cssRule[at] : sentence;
		} ) : entry.cssRule;

		return word( 'msg/part-css-rule', groupLabel( group ), said.join('; ') );
	};

	// What the closed head of the own css says: that there is none, or how many lines
	const cssSummary = function() {

		const css = cssOf( S.mix );

		if( css === '' )
			return word('msg/css-none');

		const lines = css.split('\n').length;

		return lines === 1 ? word('msg/css-line') : word( 'msg/css-lines', lines );
	};

	/**
	 *	The own css - a section of the first level: one field of code, which goes into the website as it is
	 *
	 *	@return		{Element}
	 */
	const cssOne = function() {

		const body = el('div');
		const field = el( 'label', 'nino-admin-field' );
		const text = el( 'textarea', 'nino-admin-input themes-code' );
		const hint = Nino.adminUi.hint( word( 'hint/css', Math.round( S.list.limits.css / 1024 ) ) );
		const help = Nino.adminUi.fieldHelp( word('hint/css-help'), { name : word('label/css') } );

		hint.id = 'themes-css-hint';
		text.id = 'themes-css';
		text.name = 'css';
		text.rows = 14;
		text.value = S.mix.css ?? '';
		text.spellcheck = false;
		text.setAttribute( 'wrap', 'off' );
		text.setAttribute( 'autocomplete', 'off' );
		text.setAttribute( 'autocapitalize', 'off' );
		text.setAttribute( 'aria-describedby', 'themes-css-hint' );
		hint.appendChild( help );
		field.appendChild( text );

		text.addEventListener( 'input', function() {

			S.mix.css = text.value;
			sayCss( text );
			changed();

			if( cssProblem() === '' )
				loop.schedule( TYPING );
		} );

		const faults = el( 'p', 'nino-admin-hint' );

		faults.id = 'themes-css-faults';
		faults.setAttribute( 'role', 'status' );
		text.setAttribute( 'aria-describedby', 'themes-css-hint' );
		body.appendChild( field );
		body.appendChild( faults );
		body.appendChild( hint );
		sayCss( text );
		paintCssFaults( faults );

		return body;
	};

	/**
	 *	What the own css leaves open, said quietly under the field: a hint and no refusal - the css is saved as it is written, and the stylesheet closes
	 *	what is open at its end. Nothing where it closes, which is where a person has not typed yet as well as where all is well
	 *
	 *	@param		{Element}		[node]			The line, where it is not in the page yet
	 *
	 *	@return		{void}
	 */
	const paintCssFaults = function( node ) {

		const line = node ?? dc.getElementById('themes-css-faults');

		if( line === null )
			return;

		const said = {
			'open-block'	: function() { return word('msg/css-open-block') },
			'stray-close'	: function() { return word('msg/css-stray-close') },
			'open-comment'	: function() { return word('msg/css-open-comment') },
			'open-string'	: function() { return word('msg/css-open-string') },
			'open-url'		: function() { return word('msg/css-open-url') },
		};

		line.textContent = S.cssFaults.filter( function( code ) { return said[code] !== undefined } ).map( function( code ) { return said[code]() } ).join(' ');
		line.hidden = line.textContent === '';
	};

	// --- the settings of the theme -------------------------------------------------------------------------------

	// Whether what the settings of an own theme say - its name and its details - is changed in the draft
	const settingsChanged = function() {
		return S.theme.kind === 'own' && ( ( S.mix.name ?? '' ) !== ( S.saved.mix.name ?? '' ) || detailsDirty() === true );
	};

	/**
	 *	The name is changed in the draft: an own theme is renamed by saving it. A name that says nothing is said at the field and not taken
	 *
	 *	@param		{string}		value
	 *
	 *	@return		{void}
	 */
	const renamed = function( value ) {

		const problem = nameCheck( value );

		nameProblem( problem );

		// A name that is refused is in the draft all the same, and keeps the draft from being saved: the name that was the last good one is not saved in its place
		if( problem === '' )
			delete S.invalid['detail:name'];
		else
			S.invalid['detail:name'] = problem;

		delete S.inherited['detail:name'];

		S.mix.name = value.trim();
		changed();
	};

	/**
	 *	What is wrong with a name as the server would refuse it: nothing, a name of more characters than it takes - counted as the server does, in characters and not in the units of the
	 *	browser - or what a package refuses in a name
	 *
	 *	@param		{string}		value
	 *
	 *	@return		{string}										The sentence, '' for none
	 */
	const nameCheck = function( value ) {

		if( value.trim() === '' )
			return word('error/name-empty');

		if( UNSAFE.test( value ) === true )
			return word('error/words');

		return Array.from( value.trim() ).length > S.list.limits.name ? word( 'error/long', S.list.limits.name ) : '';
	};

	/**
	 *  What is wrong with the name of the theme, said at its field: the sentence, or nothing, which takes the last one away
	 *
	 *  @param    {string}    text
	 *
	 *  @return    {void}
	 */
	const nameProblem = function( text ) {

		const input = dc.getElementById('themes-theme-name');
		const old = dc.getElementById('themes-name-error');

		if( input === null )
			return;

		if( old !== null )
			old.remove();

		input.removeAttribute('aria-invalid');
		input.setAttribute( 'aria-describedby', 'themes-name-hint' );

		if( text !== '' )
			Nino.adminUi.fieldError( input.closest('label') ?? input.parentNode, input, 'themes-name-error', text );
	};

	/**
	 *	What is wrong with a detail of an own theme, as the server would refuse it - the version as the kernel holds it, a name or a description of one line without a tag or a call,
	 *	a text of at most what a package holds -, said as a sentence; '' where nothing is
	 *
	 *	@param		{string}		key
	 *	@param		{string}		value
	 *
	 *	@return		{string}
	 */
	const detailProblem = function( key, value ) {

		if( key === 'version' )
			return VERSION.test( value.trim() ) === true ? '' : word('error/version');

		// The length is the server's: characters, and a character that takes two units of the browser is one
		const longest = key === 'other' ? S.list.limits.name : ( key === 'description' ? S.list.limits.description : Infinity );

		if( Array.from( value.trim() ).length > longest )
			return word( 'error/long', longest );

		if( key === 'licence' || key === 'readme' ) {

			let bytes = Infinity;

			// A text with a lone surrogate has no UTF-8 form: the encoder of the browser says so by throwing
			try {
				bytes = encodeURIComponent( value.replace( /\s+$/, '' ) ).replace( /%[0-9A-F]{2}/g, 'x' ).length;
			}
			catch( error ) {
				return word( 'error/text', Math.round( S.list.limits.text / 1024 ) );
			}

			return bytes > S.list.limits.text || value.indexOf('\u0000') !== -1 ? word( 'error/text', Math.round( S.list.limits.text / 1024 ) ) : '';
		}

		return UNSAFE.test( value ) === true ? word('error/words') : '';
	};

	/**
	 *	The details of an own theme as the save posts them: only what is changed - what is not named is as the folder has it - the words in full, as a save of a new theme takes them
	 *
	 *	@param		{boolean}		whole				Whether the name in the other language and the description are sent whether or not they are changed
	 *
	 *	@return		{Object|null}						null where the theme has no details or none is changed
	 */
	const detailsSendable = function( whole ) {

		if( S.details === null )
			return null;

		const saved = S.saved.details;
		const out = {};
		const same = function( key ) { return canonDetails( Object.assign( {}, saved, { [ key ] : S.details[key] } ) ) === canonDetails( saved ) };

		[ 'version', 'other', 'description' ].forEach( function( key ) {

			if( whole === true && key !== 'version' || same( key ) === false )
				out[key] = key === 'description' ? { de_DE : String( S.details.description.de_DE ?? '' ), en_US : String( S.details.description.en_US ?? '' ) } : String( S.details[key] ).trim();
		} );

		// A text is sent when it is changed, and so a file that cannot be read as text stays as it is until a text is put in its place
		if( whole !== true )
			[ 'licence', 'readme' ].forEach( function( key ) {
				if( same( key ) === false )
					out[key] = S.details[key];
			} );

		return Object.keys( out ).length === 0 ? null : out;
	};

	/**
	 *	The details of an own theme: its name in the other language, its version, its description in each language, its licence, its readme and its picture - the fields of the settings
	 *	beside the name. What is typed goes into the draft and is saved with the bar; the picture is a file, which is made and written when it is chosen
	 *
	 *	@return		{Element}
	 */
	const detailsOne = function() {

		const details = S.details;
		const [ work, other ] = details.locales;
		const box = el( 'div', 'themes-details' );
		const saying = {};

		// A value is taken into the draft: what is wrong with it is said at its field, and keeps the draft from being saved
		const take = function( key, value, say ) {

			const problem = detailProblem( key.split('.')[0], value );

			say( problem );

			if( problem === '' )
				delete S.invalid['detail:'+ key];
			else
				S.invalid['detail:'+ key] = problem;

			changed();
		};

		// A field with its error at it: the sentence stands behind the label of the field - where the one before it is taken away - and the field is described by its help alone where there is none
		const said = function( field, input, id ) {

			const described = input.getAttribute('aria-describedby');
			let shown = null;

			return function( text ) {

				if( shown !== null )
					shown.remove();

				shown = null;
				input.removeAttribute('aria-invalid');

				if( described === null )
					input.removeAttribute('aria-describedby');
				else
					input.setAttribute( 'aria-describedby', described );

				if( text !== '' )
					shown = Nino.adminUi.fieldError( field, input, id, text );
			};
		};

		// A line of text of the details: the draft holds what is typed, and what is wrong with it is said at the field. 'where' names the value in the draft - 'other', or 'description.<language>'
		const line = function( key, label, help, value, where ) {

			const field = Nino.adminUi.textField( { label : label, id : 'themes-'+ key, value : value, help : help, onInput : function( text ) {

				if( where.indexOf('.') === -1 )
					details[where] = text;
				else
					details[where.split('.')[0]][where.split('.')[1]] = text;

				take( where, text, saying[key] );
			} } );
			const input = field.querySelector('input');

			input.name = key;
			saying[key] = said( field, input, 'themes-'+ key+ '-error' );
			box.appendChild( field );

			return input;
		};

		line( 'name-other', word( 'label/name-'+ other ), word('hint/name-other'), details.other, 'other' );
		line( 'version', word('label/version'), word('hint/version'), details.version, 'version' );

		// The description in each language, a field for each, named as the names are: the language of the name first
		[ work, other ].forEach( function( locale ) {

			const input = line( 'description-'+ locale, word( 'label/description-'+ locale ), word('hint/description'), details.description[locale] ?? '', 'description.'+ locale );

			input.dataset.key = 'description';
			input.dataset.locale = locale;
		} );

		[ [ 'licence', 'LICENSE.txt' ], [ 'readme', 'README.md' ] ].forEach( function( pair ) {

			const key = pair[0];
			const field = Nino.adminUi.codeField( { label : word( 'label/'+ key ), id : 'themes-'+ key, value : details[key], rows : 8, help : word( 'hint/'+ key ), onInput : function( text ) {
				details[key] = text;
				take( key, text, saying[key] );
			} } );
			const area = field.querySelector('textarea');

			area.name = key;
			saying[key] = said( field, area, 'themes-'+ key+ '-error' );
			box.appendChild( field );

			if( details.unreadable.indexOf( key ) !== -1 ) {

				const kept = Nino.adminUi.hint( word( 'hint/text-kept', pair[1] ) );

				kept.id = 'themes-'+ key+ '-kept';
				box.appendChild( kept );
			}
		} );

		box.appendChild( pictureOne() );

		return box;
	};

	/**
	 *	The picture of an own theme: the one the folder has, a file to choose a screenshot with - the server makes the picture of it when it is chosen - and the way to take it away
	 *
	 *	@return		{Element}
	 */
	const pictureOne = function() {

		const box = el( 'div', 'nino-admin-field themes-picture' );
		const heading = el( 'div', 'nino-admin-field-name themes-fieldname', word('label/picture') );
		const view = el( 'div', 'themes-picture-view' );
		const image = el( 'img', 'themes-picture-image' );
		const none = Nino.adminUi.hint( word('hint/picture-none') );
		const bytes = S.list.limits.picture;
		const file = Nino.adminUi.fileField( { key : 'file', id : 'themes-picture-file', label : word('label/picture-file'), accept : '.png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp', maxBytes : bytes, note : S.list.limits.pictureTypes.length === 1 ? word('hint/picture-limits-webp') : word( 'hint/picture-limits', Nino.adminUi.megabytes( bytes ) ), button : word('label/picture-choose'), onChange : function( chosen ) {
			if( chosen !== null )
				sendPicture( chosen, file );
		} } );
		const away = Nino.adminUi.button( word('label/picture-remove'), function() { removePicture( away ) }, { kind : 'secondary', small : true, id : 'themes-picture-remove' } );
		const help = Nino.adminUi.fieldHelp( word('hint/picture'), { name : word('label/picture') } );

		heading.appendChild( help );
		image.alt = word( 'label/picture-of', S.theme.name );
		none.id = 'themes-picture-none';
		image.id = 'themes-picture-image';

		view.appendChild( image );
		view.appendChild( none );
		box.appendChild( heading );
		box.appendChild( view );
		box.appendChild( file.el );
		box.appendChild( away );

		S.view.picture = { image : image, none : none, remove : away };
		paintPicture();

		return box;
	};

	// The picture the folder has, drawn - or the sentence that there is none
	const paintPicture = function() {

		const one = S.view === null ? null : S.view.picture;

		if( one === null || one === undefined )
			return;

		const has = typeof S.saved.picture === 'string' && S.saved.picture !== '';

		if( has === true )
			one.image.src = S.saved.picture;
		else
			one.image.removeAttribute('src');

		one.image.hidden = has === false;
		one.none.hidden = has === true;
		one.remove.hidden = has === false;
	};

	/**
	 *	A screenshot is chosen: the server makes the picture of the theme of it and writes it into the folder, on the stamp of the theme as it was opened. What is wrong with the file is said at the field
	 *
	 *	@param		{File}				chosen
	 *	@param		{Object}			field				The file field, which is emptied when the picture is written
	 *
	 *	@return		{void}
	 */
	const sendPicture = function( chosen, field ) {

		change( 'picture', function( force ) {
			return { theme : S.key, base : S.stamp, pictureBase : S.pictureStamp, force : force };
		}, function( response ) {

			S.saved.picture = typeof response.picture === 'string' ? response.picture : '';
			S.pictureStamp = typeof response.pictureStamp === 'string' ? response.pictureStamp : S.pictureStamp;
			S.stamp = typeof response.stamp === 'string' ? response.stamp : S.stamp;
			S.view.line.idle();
			field.clear( false );
			paintPicture();
			Nino.adminUi.say( word('msg/picture-saved') );
		}, function() { field.clear( false ) }, function( status, response ) {

			if( status === 409 && response !== null && typeof response === 'object' && response.code === 'themes_picture_changed' ) {
				pictureChanged( status, response );
				field.clear( false );
				return true;
			}

			// A file the server refuses is said at the field - the sentence of its code - and nothing else of the screen is touched
			if( status === 409 || response === null || typeof response !== 'object' || response.field !== 'file' )
				return false;

			S.view.line.idle();
			field.error( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' ) );

			return true;
		}, chosen );
	};

	// The picture is taken away, after the question
	const removePicture = function( opener ) {

		Nino.adminUi.confirm( 'destructive', {
			title		: word( 'confirm/picture-remove-title', S.theme.name ),
			message	: word('confirm/picture-remove'),
			yes			: word('label/picture-remove'),
			no			: Nino.content.getText('/_admin/common/label/cancel'),
			kind		: 'danger',
			opener	: opener,
			onChoose	: function( ok ) {

				if( ok !== true ) {
					land( opener, S.view.title );
					return;
				}

				change( 'picture', function( force ) {
					return { theme : S.key, base : S.stamp, pictureBase : S.pictureStamp, remove : true, force : force };
				}, function( response ) {

					S.saved.picture = '';
					S.pictureStamp = typeof response.pictureStamp === 'string' ? response.pictureStamp : '';
					S.stamp = typeof response.stamp === 'string' ? response.stamp : S.stamp;
					S.view.line.idle();
					paintPicture();
					Nino.adminUi.say( word('msg/picture-removed') );
					land( null, S.view.title );
				}, function() { land( opener, S.view.title ) }, function( status, response ) {

					if( status !== 409 || response === null || typeof response !== 'object' || response.code !== 'themes_picture_changed' )
						return false;

					pictureChanged( status, response );
					land( null, S.view.title );

					return true;
				} );
			},
		} );
	};

	// The picture was written or taken away by another window since this one opened the theme: the sentence says so, and the field shows the picture that holds, as the server has it
	// the draft of the details is as it was
	const pictureChanged = function( status, response ) {

		S.view.line.error( status, response, '/_admin/themes/error/save' );

		Nino.admin.themes.call( 'open', { theme : S.key }, function( openStatus, fresh ) {

			if( openStatus !== 200 )
				return;

			S.saved.picture = typeof fresh.picture === 'string' ? fresh.picture : '';
			S.pictureStamp = typeof fresh.pictureStamp === 'string' ? fresh.pictureStamp : '';
			paintPicture();
		} );
	};

	/**
	 *	The settings of the theme - a section of the first level: its name, what it is made of, and what can be done with it as a whole
	 *
	 *	@return		{Element}
	 */
	const settingsOne = function() {

		const body = el('div');
		const own = S.theme.kind === 'own';
		const sentence = own === true ? word('hint/name-own') : word( 'hint/name-package', S.list.themes.find( function( theme ) { return theme.key === S.key } )?.version ?? '' )+ ' '+ word('hint/delete-package');
		const field = Nino.adminUi.textField( { label : own === true && S.details !== null ? word( 'label/name-'+ S.details.locales[0] ) : word('label/name'), id : 'themes-theme-name', value : own === true ? ( S.mix.name ?? S.theme.name ) : S.theme.name, required : own, help : sentence, onInput : function( value ) { if( own === true ) renamed( value ) } } );
		const input = field.querySelector('input');
		const actions = el( 'div', 'nino-admin-actions themes-actions' );

		// What a button does is told behind a (?) beside it - the sentence is no open paragraph under the row; the sentence is the button's description, and a button that is off says its reason as its title
		const act = function( id, label, onClick, className, plain ) {

			const button = Nino.adminUi.button( label, onClick, { className : 'nino-admin-btn--small'+ ( className ?? '' ), id : 'themes-'+ id } );
			const cell = el( 'span', 'themes-action' );

			cell.appendChild( button );
			actions.appendChild( cell );

			if( plain === true )
				return { button : button, hint : null };

			const help = Nino.adminUi.fieldHelp( '', { name : label } );

			help.sentence.id = 'themes-'+ id+ '-hint';
			help.querySelector('button').setAttribute( 'aria-controls', help.sentence.id );
			button.setAttribute( 'aria-describedby', help.sentence.id );
			cell.appendChild( help );

			return { button : button, hint : help.sentence };
		};

		const sentenceOf = field.querySelector('.nino-admin-help');

		if( sentenceOf !== null && sentenceOf !== undefined && sentenceOf.sentence !== undefined ) {
			sentenceOf.sentence.id = 'themes-name-hint';
			sentenceOf.querySelector('button').setAttribute( 'aria-controls', 'themes-name-hint' );
		}

		input.name = 'name';
		input.readOnly = own === false;
		input.setAttribute( 'aria-describedby', 'themes-name-hint' );

		body.appendChild( field );

		// A theme whose name was taken before a package's rule was held to - a tag, a call, a line break - says at once what is wrong with the name: it is to be changed, and the draft
		// is not saved before it is
		if( own === true && nameCheck( S.mix.name ?? S.theme.name ) !== '' ) {

			const said = S.mix.name === S.saved.mix.name ? word('error/name-old') : nameCheck( S.mix.name );

			S.invalid['detail:name'] = said;
			S.inherited['detail:name'] = true;
			Nino.adminUi.fieldError( field, input, 'themes-name-error', said );
			paintBar();
		}

		S.view.picture = null;

		if( own === true && S.details !== null )
			body.appendChild( detailsOne() );

		body.appendChild( el( 'div', 'nino-admin-field-name themes-fieldname', word('label/mix') ) );
		body.appendChild( Nino.adminUi.hint( mixSummary()+ '.' ) );

		const saveNew = act( 'save-as', word('label/save-as'), function() { saveAsNew( saveNew.button ) }, '', true );
		const copy = act( 'duplicate', word('label/duplicate'), function() { duplicateOpen( copy.button ) } );
		const keep = act( 'keep', word('label/keep'), function() { keepState( keep.button ) } );
		const exported = own === true ? act( 'export', word('label/export'), function() { exportOwn( exported.button ) } ) : null;
		const restoreAct = act( 'restore', word('label/restore'), function() { restore( restoreAct.button ) } );
		const blocksIn = S.list.themes.find( function( theme ) { return theme.key === S.key } )?.blocks ?? 0;
		const blocks = blocksIn > 0 && S.list.blocksTake === true ? act( 'blocks', word('label/blocks-take'), function() { takeBlocks( S.key, blocks.button ) } ) : null;
		const removeAct = own === true ? act( 'delete', word('label/delete'), function() { remove( removeAct.button ) }, ' nino-admin-btn-danger' ) : null;

		body.appendChild( actions );

		if( blocks !== null )
			blocks.hint.textContent = word( 'msg/blocks-in', blocksIn )+ ' '+ word('hint/blocks-take');
		else if( blocksIn > 0 ) {

			// Only the number: it is what the theme holds, no sentence to explain
			const held = Nino.adminUi.hint( word( 'msg/blocks-in', blocksIn ) );

			held.id = 'themes-blocks-hint';
			body.appendChild( held );
		}

		S.view.one = { saveNew : saveNew.button, copy : copy.button, copyHint : copy.hint, keep : keep.button, keepHint : keep.hint, export : exported === null ? null : exported.button, exportHint : exported === null ? null : exported.hint, restore : restoreAct.button, restoreHint : restoreAct.hint, remove : removeAct === null ? null : removeAct.button, removeHint : removeAct === null ? null : removeAct.hint };
		paintSettings();

		return body;
	};

	// The buttons of the settings, as the state is: a restore waits for a state to go back to and for a saved draft, a theme that the website shows is not deleted
	const paintSettings = function() {

		const one = S.view === null ? null : S.view.one;

		if( one === null || one === undefined )
			return;

		const dirty = isDirty();

		one.saveNew.disabled = blockReason() !== '';
		one.copy.disabled = dirty === true;
		one.copyHint.textContent = dirty === true ? word('hint/restore-dirty') : word('hint/duplicate');
		const held = S.current !== null && S.current !== undefined && S.current.theme !== '';
		const said = originSaid();

		one.keep.disabled = held === false || dirty === true;
		one.keepHint.textContent = held === false ? word('hint/keep-none') : ( dirty === true ? word('hint/restore-dirty') : ( said === '' ? word('hint/keep-plain') : word( 'hint/keep-from', said ) ) );
		if( one.export !== null ) {

			const found = S.exported !== null && S.exported.key === S.key && S.exported.stamp === S.stamp ? S.exported : null;

			// What can be exported is what the folder holds: the draft is not in it, and the check of the package is asked of the server for the folder as it is
			one.export.disabled = dirty === true || found === null || found.ok !== true;
			one.exportHint.textContent = dirty === true ? word('hint/restore-dirty') : ( found === null ? word('hint/export-wait') : ( found.ok === true ? word('hint/export') : word( 'hint/export-not', found.why ) ) );

			if( found === null && dirty === false )
				checkExport();
		}

		one.restore.disabled = S.canRestore !== true || dirty === true;
		one.restoreHint.textContent = S.canRestore !== true ? word('hint/restore-none') : ( dirty === true ? word('hint/restore-dirty') : word( 'hint/restore', lastSaid() ) );

		if( one.remove !== null ) {
			one.remove.disabled = isActive() === true;
			one.removeHint.textContent = isActive() === true ? word('hint/delete-active') : word('hint/delete');
		}

		// A button that is off says why as its title: the reason is the sentence of its (?)
		[ [ one.copy, one.copyHint ], [ one.keep, one.keepHint ], [ one.export, one.exportHint ], [ one.restore, one.restoreHint ], [ one.remove, one.removeHint ] ].forEach( function( pair ) {
			if( pair[0] !== null && pair[0] !== undefined )
				pair[0].title = pair[0].disabled === true ? pair[1].textContent : '';
		} );
	};

	// The heads of the sections that say what the draft holds: the name and the css on the first level, the values on the level of the brand
	const paintHeads = function() {

		const view = S.view;

		if( view === null || view.accordion === null || view.kind === 'group' )
			return;

		if( view.kind === 'brand' )
			BRAND_SECTIONS.forEach( function( set ) {
				view.accordion.update( set[0], { summary : brandSummary( set[0] ), badge : brandChangedIn( set[0] ) === true ? word('state/changed-mark') : '' } );
			} );
		else {
			view.accordion.update( 'settings', { summary : S.mix.name ?? S.theme.name, badge : settingsChanged() === true ? word('state/changed-mark') : '' } );
			view.accordion.update( 'css', { summary : cssSummary(), badge : cssOf( S.mix ) !== cssOf( S.saved.mix ) ? word('state/changed-mark') : '' } );
		}

		paintSettings();
	};

	// --- the brand -----------------------------------------------------------------------------------------------

	// The name of the theme that is open: its suggestion stands for the values the project has not set, whatever part its page comes from
	const suggestingTheme = function() {
		return localized( S.theme.name );
	};

	// Whether the open theme is the one the website shows
	const openIsShown = function() {
		return S.active !== null && S.active !== undefined && S.active.theme === S.key;
	};

	// What a value of the brand is where the project has not set it: what the open theme suggests - its theme.json says, whichever part its page comes from - else what Nino.css says
	const themeValue = function( key ) {
		return ( S.described.brand.suggested ?? {} )[key] ?? S.described.brand.defaults[key];
	};

	const brandValue = function( key ) {
		return S.brand[key].own === true ? S.brand[key].value : themeValue( key );
	};

	const fontName = function( slug ) {

		const font = S.list.fonts.find( function( candidate ) { return candidate.key === slug } );

		if( font === undefined )
			return slug;

		const known = font.system === true ? word( 'word/font-'+ slug ) : '';

		return known !== '' ? known : font.name;
	};

	// A value of the brand as a word of the panel; a colour is its code
	const valueName = function( key, value ) {

		if( key === 'tone' )
			return word( 'word/tone-'+ value );

		if( key === 'mode' )
			return word( 'word/mode-'+ value );

		return key.indexOf('font-') === 0 ? fontName( value ) : String( value );
	};

	const brandOne = function( brand, key ) {
		return brand[key].own === true ? brand[key].value : null;
	};

	// Whether a value of two brands is the same: both follow the theme, or both are the project's own and the same
	const brandSame = function( one, other, key ) {
		return one[key].own === other[key].own && brandOne( one, key ) === brandOne( other, key );
	};

	// Whether a section of the brand differs from the saved one
	const brandChangedIn = function( section ) {

		const keys = BRAND_SECTIONS.find( function( set ) { return set[0] === section } )[1];

		return keys.some( function( key ) { return brandSame( S.brand, S.saved.brand.stored, key ) === false } );
	};

	// What the closed head of a section of the brand says: how many values are the project's own
	const brandSummary = function( section ) {

		if( section === 'logo' )
			return '/logo · /logo/dark';

		const keys = BRAND_SECTIONS.find( function( set ) { return set[0] === section } )[1];
		const own = keys.filter( function( key ) { return S.brand[key].own === true } ).length;

		return own === 0 ? word('msg/from-theme') : ( own === 1 ? word('msg/own-one') : word( 'msg/own-values', own ) );
	};

	// A value of the brand is set: from now on it is the project's own
	const setBrand = function( key, value ) {

		S.brand[key] = { own : true, value : value };

		if( S.view.rows[key] !== undefined )
			S.view.rows[key]();

		changed();
		loop.schedule();
	};

	/**
	 *	One value of the brand: the control, and under it whether the value is the project's own or the theme's and the way back to the theme's
	 *
	 *	@param		{string}		key
	 *	@param		{Object}		made		{ head, control, set( value ), focus() } - the control of the value
	 *
	 *	@return		{Element}
	 */
	const brandRow = function( key, made ) {

		const row = el( 'div', 'themes-brand-field' );
		const origin = el( 'div', 'themes-origin' );
		const chip = el( 'span', 'nino-admin-badge' );

		const paint = function() {

			const own = S.brand[key].own === true;
			const suggested = ( S.described.brand.suggested ?? {} )[key] !== undefined;

			chip.textContent = own === true ? word('chip/own-value') : ( suggested === true ? word( 'chip/from-theme', suggestingTheme() ) : word('chip/from-standard') );
			chip.dataset.state = own === true ? 'ok' : 'muted';
			back.hidden = own === false;
			// The value is the open theme's: where that theme is not the website's the label says whose it is - the website follows the theme it shows until this one is applied
			back.textContent = suggested === true ? ( openIsShown() === true ? word( 'label/take-back', valueName( key, themeValue( key ) ) ) : word( 'label/take-back-of', suggestingTheme(), valueName( key, themeValue( key ) ) ) ) : word( 'label/take-back-standard', valueName( key, themeValue( key ) ) );
		};

		// The value of the theme is the value again: nothing is the project's own
		const back = Nino.adminUi.button( '', function() {

			S.brand[key] = { own : false };
			made.set( themeValue( key ) );

			if( typeof made.confirm === 'function' )
				made.confirm();

			paint();
			changed();
			loop.schedule();
			land( made.focus(), S.view.title );
		}, { className : 'nino-admin-btn--small', id : 'themes-brand-back-'+ key } );

		if( made.head !== null )
			row.appendChild( made.head );

		row.appendChild( made.control );
		origin.appendChild( chip );
		origin.appendChild( back );
		row.appendChild( origin );
		S.view.rows[key] = paint;
		paint();

		return row;
	};

	// A colour: the field of the workbench with its code, its picker and the contrast of the text that is written on it. A code that is typed on the way
	// to a colour is a colour for a moment - #123 on the way to #12345 - and the preview may follow it, but the draft keeps the last colour that was left in
	// the field: a field that is no colour at the end puts the draft back to it, and cannot be saved
	const colourField = function( key ) {

		const on = function() { return ( S.described.palette.colors ?? {} )['on-'+ key] ?? undefined };
		let confirmed = clone( S.brand[key] );

		const field = Nino.adminUi.color( {
			label    : word( 'label/'+ key ),
			id      : 'themes-brand-'+ key,
			value    : brandValue( key ),
			// The first colour is the brand's; the second is optional - a field left empty is the value of the theme, as the way back sets it. The server takes a colour that is not the project's own
			required  : key === 'color-1',
			against    : on(),
			onChange  : function( value ) {
				delete S.invalid[key];

				if( value !== '' ) {
					setBrand( key, value );
					return;
				}

				S.brand[key] = { own : false };
				field.set( themeValue( key ) );

				if( S.view.rows[key] !== undefined )
					S.view.rows[key]();

				changed();
				loop.schedule();
			},
			onInvalid  : function() {
				S.invalid[key] = true;
				S.brand[key] = clone( confirmed );

				if( S.view.rows[key] !== undefined )
					S.view.rows[key]();

				changed();
				loop.schedule();
			},
		} );

		// The field is left with a colour in it: that is the colour of the draft
		field.input.addEventListener( 'change', function() {
			if( S.invalid[key] !== true )
				confirmed = clone( S.brand[key] );
		} );

		return {
			head      : null,
			control    : field.el,
			set      : function( value ) { field.set( value ) },
			focus    : function() { return field.input },
			against    : function() { field.against( on() ) },
			confirm    : function() { confirmed = clone( S.brand[key] ); delete S.invalid[key]; },
		};
	};

	// A choice among a few values - the tone of the grounds, the mode of the page
	const choiceField = function( key, values ) {

		const id = 'themes-brand-'+ key;
		const head = el( 'div', 'nino-admin-field-name themes-fieldname', word( 'label/'+ key ) );
		const strip = Nino.adminUi.steps( { labelledby : id, wide : true, steps : values.map( function( value ) { return { value : value, label : valueName( key, value ) } } ), value : brandValue( key ), onChange : function( value ) { setBrand( key, value ) } } );

		head.id = id;

		return { head : head, control : strip.el, set : function( value ) { strip.set( value ) }, focus : function() { return strip.el.querySelector('[aria-checked="true"]') } };
	};

	// A font: the system's stacks and the folders of public/fonts/ the list names
	const fontField = function( key ) {

		const options = S.list.fonts.map( function( font ) { return { value : font.key, label : fontName( font.key ) } } );
		const shown = brandValue( key );

		// A font that is named and is no folder any more is still the value: it is shown as it is, with a word that it is not there, and the site draws the
		// stack of the system for it until the folder is back
		const gone = ( S.described.brand.unavailable ?? [] ).indexOf( key ) !== -1;

		// A font that was gone when the stylesheet was built and is there again is not in it before the next build
		const back = S.active !== null && ( S.active.back ?? {} )[key] === shown;

		if( options.some( function( option ) { return option.value === shown } ) === false )
			options.push( { value : shown, label : word( 'msg/font-gone', shown ) } );

		const field = Nino.adminUi.selectField( { key : key, label : word( 'label/'+ key ), options : options, value : shown, onChange : function( value ) { setBrand( key, value ) } } );
		const select = field.querySelector('select');
		const control = el('div');

		select.id = 'themes-brand-'+ key;
		control.appendChild( field );

		if( gone === true || back === true ) {
			const note = Nino.adminUi.hint( gone === true ? word( 'msg/font-gone-note', shown ) : word( 'msg/font-back', shown ) );

			note.id = 'themes-brand-'+ key+ ( gone === true ? '-gone' : '-back' );
			select.setAttribute( 'aria-describedby', note.id );
			control.appendChild( note );
		}

		return { head : null, control : control, set : function( value ) { select.value = value }, focus : function() { return select } };
	};

	// A contrast as it is said everywhere: cut, not rounded, as the field of the colour cuts it, and written the way the language of the interface writes a number
	const ratioSaid = function( ratio ) {
		return word( 'msg/ratio', Nino.adminUi.colorModel.truncate( ratio ) );
	};

	// One pair of the palette: the text on its ground, the number, and whether it reaches what a text needs - a word and a mark, never the colour alone
	const pairItem = function( label, ratio, ink, ground ) {

		const item = el( 'li', 'themes-pair' );
		const enough = ratio >= Nino.adminUi.colorModel.ENOUGH;
		const swatch = el( 'span', 'themes-pair-swatch', 'Aa' );
		const mark = el( 'span', '', enough === true ? '✓' : '✕' );

		swatch.setAttribute( 'aria-hidden', 'true' );
		swatch.style.color = ink;
		swatch.style.backgroundColor = ground;
		mark.setAttribute( 'aria-hidden', 'true' );
		item.dataset.state = enough === true ? 'ok' : 'error';
		item.appendChild( swatch );
		item.appendChild( el( 'span', 'themes-pair-name', label ) );
		item.appendChild( el( 'span', 'themes-pair-ratio', ratioSaid( ratio ) ) );
		item.appendChild( mark );
		item.appendChild( el( 'span', 'themes-pair-verdict', word( enough === true ? 'word/reaches' : 'word/falls-short' ) ) );

		return item;
	};

	/**
	 *	The palette of the draft: the eight colours of each mode and the contrast of every pair a part reads. Where the brand names no colour and no
	 *	tone, the colours are those of the reset and the section says so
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

		const ratios = Object.keys( palette.contrast ).map( function( pair ) { return palette.contrast[pair] } );
		const least = Math.min( ...ratios );
		const short = ratios.filter( function( ratio ) { return ratio < Nino.adminUi.colorModel.ENOUGH } ).length;
		const list = el( 'details', 'themes-allpairs' );

		box.appendChild( titled( word('label/palette'), word('hint/palette') ) );

		[ 'light', 'dark' ].forEach( function( mode ) {

			const roles = el( 'ul', 'themes-roles' );
			const pairs = el( 'ul', 'themes-pairs' );

			box.appendChild( el( 'h5', 'themes-palette-mode', word( 'word/mode-'+ mode ) ) );

			ROLES.forEach( function( role ) {

				const color = el( 'li', 'themes-role' );
				const swatch = el( 'span', 'themes-role-swatch' );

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

			box.appendChild( roles );
			list.appendChild( el( 'h5', 'themes-palette-mode', word( 'word/mode-'+ mode ) ) );
			list.appendChild( pairs );
		} );

		// The colours written on the first and on the second colour, the fills of the weights "main" and "second colour" of a button
		if( palette.contrast.primary !== undefined ) {

			const primary = el( 'ul', 'themes-pairs' );

			primary.appendChild( pairItem( word('role/on-primary'), palette.contrast.primary, colors['on-color-1'], colors['color-1'] ) );

			if( palette.contrast.second !== undefined )
				primary.appendChild( pairItem( word('role/on-second'), palette.contrast.second, colors['on-color-2'], colors['color-2'] ) );

			list.appendChild( primary );
		}

		// The eight colours and one sentence are what is seen; the pairs are there to be opened, and open of themselves where one of them falls short
		box.appendChild( el( 'p', 'themes-least', short === 0 ? word( 'msg/palette-ok', Nino.adminUi.colorModel.truncate( least ) ) : word( 'msg/palette-bad', short, Nino.adminUi.colorModel.truncate( least ) ) ) );
		list.open = short > 0;
		list.insertBefore( el( 'summary', '', word( 'label/all-pairs', ratios.length ) ), list.firstChild );
		box.appendChild( list );
	};

	// What was done to colour 1 for the text and the buttons that are drawn with it, where something was: the colour that is read on a ground is not always the
	// colour the project chose, and a person who chose a bright one is told why a button is not that colour
	const adjusted = function() {

		const palette = S.described.palette;

		if( palette.source !== 'brand' || palette.colors.light === undefined )
			return [];

		const model = Nino.adminUi.colorModel;
		const first = palette.colors['color-1'];

		// Only the modes the brand shows: a mode that is fixed is the one the sentence is about
		const shown = S.described.brand.effective.mode === 'auto' ? [ 'light', 'dark' ] : [ S.described.brand.effective.mode ];

		return shown.filter( function( mode ) { return palette.colors[mode].accent !== first } ).map( function( mode ) {
			return word( model.luminance( palette.colors[mode].accent ) < model.luminance( first ) ? 'msg/adjust-darker' : 'msg/adjust-lighter', word( 'word/mode-'+ mode ), palette.colors[mode].accent );
		} );
	};

	// The logo is no value of the brand: it is two image places of the project, and the panel of the images has them
	const logoOne = function() {

		const body = el('div');
		const open = el( 'a', 'nino-admin-btn nino-admin-btn--small', word('label/logo-open') );

		open.href = Nino.admin.router.href( 'images', [ 'logo' ] );
		open.id = 'themes-logo-open';

		// The way back from the images ends here, on the link that was followed
		open.addEventListener( 'click', function() { S.leftFor = 'logo' } );

		// What the logo is, behind a (?) beside the link to the images
		const help = Nino.adminUi.fieldHelp( word('hint/logo'), { field : open, name : word('label/logo-open') } );
		const cell = el( 'span', 'themes-action' );

		cell.appendChild( open );
		cell.appendChild( help );
		body.appendChild( cell );

		return body;
	};

	// The content of a section of the brand
	const brandSection = function( section ) {

		const body = el('div');

		if( section === 'logo' )
			return logoOne();

		if( section === 'colours' ) {

			const one = colourField('color-1');
			const two = colourField('color-2');
			const box = el( 'div', 'themes-palette' );

			const said = el( 'p', 'nino-admin-hint themes-adjusted' );

			body.appendChild( brandRow( 'color-1', one ) );
			body.appendChild( said );
			body.appendChild( brandRow( 'color-2', two ) );
			body.appendChild( brandRow( 'tone', choiceField( 'tone', TONES ) ) );
			body.appendChild( box );
			const paintAdjusted = function() {
				said.textContent = adjusted().join(' ');
				said.hidden = said.textContent === '';
			};

			paintPalette( box );
			paintAdjusted();
			S.view.repaint = function() {
				paintPalette( box );
				paintAdjusted();
				one.against();
				two.against();
			};

			return body;
		}

		if( section === 'type' )
			[ 'font-title', 'font-text', 'font-button' ].forEach( function( key ) { body.appendChild( brandRow( key, fontField( key ) ) ) } );
		else
			body.appendChild( brandRow( 'mode', choiceField( 'mode', MODES ) ) );

		return body;
	};

	// The way back to the groups, from the screen of a group or of the brand. It keeps the draft: the shell asks nothing of a back link that says so
	// The way back and the name of the level it is the way back from, in one row: the link, then the title
	const subhead = function( back, title ) {

		const row = el( 'div', 'themes-subhead' );

		row.appendChild( back );
		row.appendChild( title );

		return row;
	};

	const backLink = function( group ) {

		const back = el( 'a', 'nino-admin-back-link', word('label/back-groups') );

		back.href = Nino.admin.router.href( 'themes', [ S.key ] );
		back.id = 'themes-back-groups';
		back.setAttribute( 'data-keep-draft', '' );
		back.addEventListener( 'click', function( event ) {
			event.preventDefault();
			Nino.admin.themes.go( [ S.key ], { from : group } );
		} );

		return back;
	};

	/**
	 *	The brand - level two: the way back, and a section for the colours, the type, the mode and the logo
	 *
	 *	@param		{string|null}	[open]		The key of the section that is open; null for none
	 *
	 *	@return		{Element}
	 */
	const brandOf = function( open ) {

		const root = el( 'div', 'themes-settings' );
		const title = el( 'h3', 'themes-title', word('word/brand') );
		const keys = BRAND_SECTIONS.map( function( set ) { return set[0] } );

		title.appendChild( el( 'span', 'nino-admin-badge themes-project', word('word/project') ) );
		root.appendChild( subhead( backLink( 'brand' ), title ) );
		Nino.adminUi.sectionHelp( title, root, word('hint/brand') );

		// Where no theme is on the website the brand has nothing to hold in: it is saved, and says so, and what to do
		if( nothingShown() === true )
			root.appendChild( Nino.adminUi.notice( word('msg/brand-later') ) );

		const accordion = Nino.adminUi.accordion( {
			id			: 'themes-acc',
			level		: 4,
			collapsible	: true,
			address		: { panel : 'themes', parts : [ S.key, 'brand' ] },
			open		: open === null ? [] : ( keys.indexOf( open ) === -1 ? keys[0] : open ),
			sections	: keys.map( function( key ) {
				return { key : key, label : word( 'word/'+ key ), help : key === 'colours' ? word('hint/colour') : '', summary : brandSummary( key ), badge : brandChangedIn( key ) === true ? word('state/changed-mark') : '', content : function() { return brandSection( key ) } };
			} ),
		} );

		S.view.accordion = accordion;
		root.appendChild( accordion.el );

		return root;
	};

	// The row of the brand in the list of the groups: it is the project's and no theme's, and stands before the page
	const brandRowOf = function() {

		const item = el('li');
		const link = el('a');
		const copy = el( 'span', 'nino-admin-list-copy' );
		const source = el( 'span', 'themes-source', word('word/project') );

		link.href = Nino.admin.router.href( 'themes', [ S.key, 'brand' ] );
		link.dataset.group = 'brand';
		link.addEventListener( 'click', function( event ) {
			event.preventDefault();
			Nino.admin.themes.go( [ S.key, 'brand' ], { focus : 'back' } );
		} );

		copy.appendChild( el( 'strong', '', word('word/brand') ) );
		link.appendChild( copy );

		if( brandDirty() === true ) {
			const mark = el( 'span', 'nino-admin-badge', word('state/changed-mark') );
			mark.dataset.state = 'warn';
			link.appendChild( mark );
		}

		source.title = word('hint/brand-row');
		link.appendChild( source );
		item.appendChild( link );

		return item;
	};

	// --- what is done with the theme as a whole ------------------------------------------------------------------

	// What a request that asks again with the answer of an open takes of it: the stamp of what the refusal was about
	const adopt = function( fresh ) {

		if( fresh === undefined || fresh === null )
			return;

		if( typeof fresh.stamp === 'string' )
			S.stamp = fresh.stamp;

		if( typeof fresh.brandStamp === 'string' )
			S.brandStamp = fresh.brandStamp;

		if( typeof fresh.state === 'string' )
			S.state = fresh.state;

		if( fresh.current !== undefined )
			S.current = fresh.current;
	};

	/**
	 *  The sentence that says what happens to the last state: the one that is kept is replaced by the state as it is now. Nothing where there is none
	 *
	 *  @return   {string}
	 */
	const replacesLast = function( versioned ) {
		return S.canRestore !== true ? '' : ( S.last === null || S.last === undefined ? word('msg/replaces-last-plain') : word( 'msg/replaces-last', lastSaid( versioned ) ) );
	};

	// Where nothing is on the website, what is saved reaches no visitor: the question that says "at once" would be untrue
	const nothingShown = function() {
		return S.active === null;
	};

	/**
	 *  Ask before what is saved reaches the website: the theme that it shows, or the brand, which holds for every theme. Where nothing reaches it, go on -
	 *  and where no theme is on the website the brand reaches nobody yet: it is saved, and the level of the brand says that it holds once a theme is applied
	 *
	 *  @param    {Function}    go
	 *  @param    {Function}    done            Called with false where the answer is no
	 *  @param    {boolean}    [newTheme]      The draft is saved as a theme of its own, which the website does not show: only the brand reaches it
	 *
	 *  @return    {void}
	 */
	const reaching = function( go, done, newTheme, opener ) {

		const brand = brandDirty() === true && nothingShown() === false;

		if( brand === false && ( isActive() === false || newTheme === true ) ) {
			go();
			return;
		}

		Nino.adminUi.confirm( 'big', {
			title    : word( brand === true ? 'confirm/brand-title' : 'confirm/save-title' ),
			message    : ( brand === true ? word('confirm/brand')+ ( openIsShown() === true ? '' : ' '+ word('confirm/brand-follow') ) : word( 'confirm/save', S.theme.name ) )+ ' '+ replacesLast(),
			yes      : word( brand === true ? 'confirm/brand-title' : 'confirm/save-title' ),
			no      : Nino.content.getText('/_admin/common/label/cancel'),
			opener    : opener,
			onChoose  : function( ok ) { if( ok === true ) go(); else done( false ) },
		} );
	};

	/**
	 *  One change of the state, asked of the API, the way every change is: the payload is made for each try - with the stamps the person has now - and
	 *  a refusal is answered by the one way for them all. Overwrite is the answer to a stamp and sends no force; Replace is the answer to a stylesheet that
	 *  is not the feature's and sends the force and takes no stamp
	 *
	 *  @param    {string}    action
	 *  @param    {Function}    build        ( force ) - the payload
	 *  @param    {Function}    after        Called with the answer when it was written
	 *  @param    {Function}    done        Called with false where the change is not made
	 *  @param    {Function}    [early]      ( status, response, force ) - answers a refusal of its own and says so by true
	 *  @param    {File}      [file]       The file the request carries
	 *
	 *  @return    {void}
	 */
	const change = function( action, build, after, done, early, file ) {

		const go = function( force ) {

			// A change that is made from the list has no screen of a theme to say that it is under way
			if( S.view !== null )
				S.view.line.saving();

			Nino.admin.themes.call( action, build( force ), function( status, response ) {

				if( status !== 200 ) {

					if( typeof early === 'function' && early( status, response, force ) === true )
						return;

					refused( status, response, function( fresh ) { adopt( fresh ); go( fresh === undefined ) }, done );
					return;
				}

				settle( response );
				after( response );
			}, file === undefined ? undefined : { file : file } );
		};

		go( false );
	};

	// What the questions of a save give the focus back to when they are left: the Save of the bar, which is off while the save is under way and on again
	// when the answer to the question has ended it
	const saver = function() {
		return S.view === null ? undefined : S.view.save;
	};

	// The brand alone: the draft changed nothing of the theme. It is the project's, so it is written whichever theme is open
	const saveBrand = function( done ) {

		reaching( function() {
			change( 'brand', function( force ) {
				return { theme : S.key, brand : S.brand, brandBase : S.brandStamp, force : force };
			}, function( response ) { afterSave( S.key, response, done ) }, done );
		}, done, false, saver() );
	};

	// "Save as own theme": the draft is a theme of its own under a name, whatever theme is open
	const saveAsNew = function( opener ) {

		const cancelled = function() { land( opener, S.view.title ) };

		reaching( function() {
			askName( S.theme.name+ ' 2', '', function( name ) {
				if( name === null )
					cancelled();
				else
					saveAs( name, function() {} );
			} );
		}, cancelled, true );
	};

	/**
	 *	The name a copy is suggested under: the name and "(copy)", cut to the length a name may have
	 *
	 *	@param		{string}		name
	 *
	 *	@return		{string}
	 */
	const copyName = function( name ) {

		// What a package refuses in a name is not in the name that is suggested: the save takes it
		name = Array.from( name ).filter( function( char ) { return UNSAFE.test( char ) === false } ).join('').replace( /\[\[/g, '' ).trim();

		if( name === '' )
			name = word('label/name');

		// The key a name makes is the slug of the kernel, the one the server makes of it (\Nino\Feature::slug()): an umlaut is ae, oe or ue in both
		const keyOf = function( text, max ) {
			return Nino.slug( text, max );
		};

		// A key as long as its name makes it: longer than any name may be
		const WHOLE = 10000;

		// The names the own themes have, as the server tells two names apart: by the key they make, which is cut at the length of a key
		const taken = S.list.themes.filter( function( theme ) { return theme.kind === 'own' } ).map( function( theme ) { return keyOf( localized( theme.name ), S.list.limits.key ) } );

		for( let number = 1; ; number++ ) {

			const made = function( base ) { return number === 1 ? word( 'msg/copy-name', base ) : word( 'msg/copy-name-n', base, number ) };

			// The name is cut until the whole of the suggestion is in the key and in the length a name may have - a name that is cut at the end of its
			// key is the name it was made from
			const letters = Array.from( name );
			const whole = letters.length;

			// A name that was cut does not end where the cut fell on a space or a mark of punctuation: "Lindner & Sons (copy)", not "Lindner & (copy)"
			const base = function() {
				return letters.length === whole ? letters.join('') : letters.join('').replace( /[\s\p{P}\p{S}]+$/u, '' );
			};

			while( letters.length > 0 && ( Array.from( made( base() ) ).length > S.list.limits.name || keyOf( made( base() ), WHOLE ).length > S.list.limits.key ) )
				letters.pop();

			const suggestion = made( base() );

			if( taken.indexOf( keyOf( suggestion, S.list.limits.key ) ) === -1 )
				return suggestion;
		}
	};

	/**
	 *	A theme is copied as a new own theme, under a name: its mix and its own css as they are saved - not the draft, which "Save as own theme" takes -
	 *	and not the brand, which is the project's. Asked as every other change is, by change(); the stamp is that of the theme as the one who asks saw it
	 *
	 *	@param		{Object}			source			{ key, name, stamp } - stamp is a function that answers the stamp the person has now, '' for a theme of a package
	 *	@param		{Element}			opener
	 *	@param		{Function}		finished		Called with the answer when the copy is written
	 *
	 *	@return		{void}
	 */
	const duplicate = function( source, opener, finished ) {

		// The card the button was on is drawn again where the list was: the button of the same theme in the list as it is now takes the focus
		const cancelled = function() {
			land( S.view === null ? dc.getElementById('themes-list').querySelector( '[data-duplicate="'+ source.key+ '"]' ) ?? opener : opener, S.view === null ? null : S.view.title );
		};

		const about = { title : word('label/duplicate-title'), message : word( 'msg/duplicate', source.name, shownNow() ) };

		const send = function( name ) {

			change( 'duplicate', function( force ) {

				const posted = { theme : source.key, name : name, force : force };

				if( source.stamp() !== '' )
					posted.base = source.stamp();

				return posted;
			}, finished, cancelled, function( status, response ) {

				if( response === null || typeof response !== 'object' )
					return false;

				// A name that is taken, or says nothing, is asked again in the dialog, with the sentence at the field
				if( ( status === 400 || status === 409 ) && response.field === 'name' ) {

					if( S.view !== null )
						S.view.line.idle();

					askName( name, Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' ), function( again ) {
						if( again === null )
							cancelled();
						else
							send( again );
					}, about );

					return true;
				}

				// A theme that is not open and was changed since the list was drawn: the list is drawn again and says so
				if( response.code === 'themes_changed' && ( S.ready !== true || S.key !== source.key ) ) {
					refreshList( function() {
						Nino.admin.themes.say( word( 'msg/changed-list', source.name ) );
						cancelled();
					} );

					return true;
				}

				// A theme that is open was saved otherwise meanwhile: nothing is overwritten by a copy, but what would be copied is not what the person saw
				if( response.code === 'themes_changed' ) {

					Nino.adminUi.choiceDialog( {
						title		: word('confirm/duplicate-changed-title'),
						message		: word( 'msg/duplicate-changed', source.name ),
						escape		: 'cancel',
						choices		: [
							{ value : 'reload', label : word('label/reload'), kind : 'secondary' },
							{ value : 'cancel', label : Nino.content.getText('/_admin/common/label/cancel'), kind : 'secondary' },
							{ value : 'copy', label : word('label/copy-as-saved'), kind : 'primary' },
						],
						onChoose	: function( value ) {

							// Nothing is under way any more: the line that said so says what the theme is
							if( value === 'cancel' ) {
								S.view.line.idle();
								cancelled();
								return;
							}

							Nino.admin.themes.call( 'open', { theme : S.key }, function( openStatus, fresh ) {

								if( openStatus !== 200 ) {
									S.view.line.error( openStatus, fresh, '/_admin/themes/error/save' );
									cancelled();
									return;
								}

								if( value === 'copy' ) {
									adopt( fresh );
									send( name );
									return;
								}

								open( S.key, function() {
									show( S.at, { focus : false } );
									land( null, S.view === null ? null : S.view.title );
								} );
							} );
						},
					} );

					return true;
				}

				return false;
			} );
		};

		askName( copyName( source.name ), '', function( name ) {
			if( name === null )
				cancelled();
			else
				send( name );
		}, about );
	};

	// The theme that is open is copied, as it is saved: the screen goes on to the copy, where the person finds it
	/**
	 *	Where the parts of the theme the website shows come from, as the note beside the state keeps it, in a few words: "Section from Craft 1.0.0 - page from the own theme X".
	 *	Nothing where the state is saved as a theme, which holds them
	 *
	 *	@return		{string}
	 */
	const originSaid = function() {

		const origin = S.current === null || S.current === undefined ? {} : S.current.origin ?? {};
		const by = {};

		Object.keys( origin ).sort().forEach( function( group ) {

			const part = origin[group];

			// What the server sends is whole; a note that is not - a group without a theme - is shown for what it is: nothing
			if( part === null || typeof part !== 'object' || ( typeof part.own !== 'string' && typeof part.theme !== 'string' ) )
				return;

			const source = part.own !== undefined ? word( 'msg/made-of-own', '%s', themeName( 'own:'+ part.own ) ) : word( 'msg/made-of', '%s', themeName( part.theme )+ ' '+ ( part.version ?? '' ) );

			by[source] = ( by[source] ?? [] ).concat( [ groupLabelOf( group ) ] );
		} );

		return Object.keys( by ).map( function( source ) { return source.replace( '%s', function() { return by[source].join(', ') } ) } ).join(' \u00b7 ');
	};

	// The package of an own theme is asked of the server first - the whole check of the kernel - so that a theme that cannot be exported says why on its button, and the download that
	// follows is the file. What was asked is kept for the theme and the stamp of its folder
	const checkExport = function() {

		if( S.theme === null || S.theme.kind !== 'own' || ( S.exported !== null && S.exported.key === S.key && S.exported.stamp === S.stamp ) )
			return;

		const asked = { key : S.key, stamp : S.stamp, ok : null, why : '' };

		S.exported = asked;

		Nino.admin.themes.call( 'export', { theme : S.key, check : true }, function( status, response ) {

			asked.ok = status === 200;
			asked.why = asked.ok === true ? '' : Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/export' );

			if( S.exported === asked )
				paintSettings();
		} );
	};

	// The file is asked of the server by a form that posts into a frame nobody sees: a file that is saved does not load, so what loads there is the refusal
	const download = function( body ) {

		let frame = dc.getElementById('themes-download');

		if( frame === null ) {
			frame = dc.createElement('iframe');
			frame.id = 'themes-download';
			frame.name = 'themes-download';
			frame.hidden = true;
			frame.setAttribute( 'title', word('label/export') );
			frame.setAttribute( 'tabindex', '-1' );
			dc.body.appendChild( frame );
		}

		const fields = { action : 'themes/export', data : JSON.stringify( body ) };
		const csrf = dc.querySelector( 'input[name="_csrf"]' );

		if( csrf !== null )
			fields._csrf = csrf.value;

		const form = dc.createElement('form');

		form.method = 'post';
		form.action = ( typeof Nino.dir === 'string' ? Nino.dir : '' )+ '/_admin'+ '/';
		form.target = 'themes-download';
		form.hidden = true;

		Object.keys( fields ).forEach( function( name ) {

			const input = dc.createElement('input');

			input.type = 'hidden';
			input.name = name;
			input.value = fields[name];
			form.appendChild( input );
		} );

		dc.body.appendChild( form );
		form.submit();
		dc.body.removeChild( form );
	};

	// How big a file is said: whole KiB, or MiB where it is more
	const sizeSaid = function( bytes ) {
		return bytes >= 1048576 ? ( Math.round( bytes / 104857.6 ) / 10 )+ ' MiB' : Math.max( 1, Math.round( bytes / 1024 ) )+ ' KiB';
	};

	// The file asked for with the blocks of the project that were chosen: the question first, so that a refusal is said where it was chosen; where it is none, the file
	const exportFile = function( blocks, say, done ) {

		const ask = { theme : S.key, check : true };

		if( blocks.length > 0 )
			ask.blocks = blocks;

		Nino.admin.themes.call( 'export', ask, function( status, response ) {

			if( status !== 200 ) {
				say( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/export' ), status, response );
				return;
			}

			const fetched = { theme : S.key };

			if( blocks.length > 0 )
				fetched.blocks = blocks;

			download( fetched );
			done( response );
		} );
	};

	// The blocks of the project that may go into the package: one row each, chosen with the box before it, none to begin with; what a block adds to the package is said in its row, and
	// what is too much is said here, before anything is packed. The folder of the theme is not written: the blocks go into the file only
	const askExportBlocks = function( offer, opener ) {

		const holder = el( 'div', 'themes-export-blocks' );
		const box = el( 'div', 'themes-export-table' );
		const problem = el( 'p', 'nino-admin-error themes-export-problem' );
		const carried = offer.carried ?? {};
		let handle = null;

		holder.appendChild( el( 'p', '', word('export/note') ) );
		holder.appendChild( box );
		holder.appendChild( problem );

		// What the package would be with these blocks: the folder's own files, the blocks it carries that no chosen block takes the place of, and the chosen blocks
		const totals = function( keys ) {

			const sums = { files : offer.base.files, bytes : offer.base.bytes };

			Object.keys( carried ).forEach( function( key ) {

				if( keys.indexOf( key ) === -1 ) {
					sums.files += carried[key].files;
					sums.bytes += carried[key].bytes;
				}
			} );

			keys.forEach( function( key ) {

				const block = offer.blocks.find( function( one ) { return one.key === key } );

				if( block !== undefined ) {
					sums.files += block.files;
					sums.bytes += block.bytes;
				}
			} );

			return sums;
		};

		const nameCell = function( value, row ) {

			const cell = el('div');

			cell.appendChild( el( 'span', 'themes-export-name', value ) );

			if( row.reads.length > 0 )
				cell.appendChild( el( 'small', 'nino-admin-hint themes-export-reads', ' '+ word( 'export/reads', row.reads.join(', ') ) ) );

			if( carried[row.key] !== undefined )
				cell.appendChild( el( 'small', 'nino-admin-hint themes-export-replaces', ' '+ word( 'export/replaces', value ) ) );

			return cell;
		};

		Nino.adminUi.table( {
			mount		: box,
			rowKey	: 'key',
			columns	: [
				{ key : 'name', label : word('export/col-name'), type : 'string', render : nameCell },
				{ key : 'kind', label : word('export/col-kind'), type : 'string' },
				{ key : 'files', label : word('export/col-files'), type : 'integer' },
				{ key : 'size', label : word('export/col-size'), type : 'integer', render : function( value ) { return sizeSaid( value ) } },
			],
			rows		: offer.blocks.map( function( block ) { return { key : block.key, name : block.name, kind : block.kind, files : block.files, size : block.bytes, reads : block.reads } } ),
			select	: { label : word('export/pick-head'), rowLabel : function( row ) { return word( 'export/pick', row.name ) }, actions : [ { key : 'export', label : word('export/with'), run : function( keys ) {

				const sums = totals( keys );

				problem.textContent = '';

				// What is too much is said here: the package is not made
				if( sums.files > offer.limits.files ) {
					problem.textContent = word( 'export/too-files', sums.files, offer.limits.files );
					return;
				}

				if( sums.bytes > offer.limits.bytes ) {
					problem.textContent = word( 'export/too-bytes', sizeSaid( sums.bytes ), sizeSaid( offer.limits.bytes ) );
					return;
				}

				exportFile( keys, function( text ) { problem.textContent = text }, function( response ) {

					if( handle !== null )
						handle.close('with');

					if( S.view !== null )
						S.view.line.idle( word( 'msg/exported', response.file )+ ( ( response.replaced ?? [] ).length > 0 ? ' '+ word( 'export/replaced', response.replaced.join(', ') ) : '' ) );
				} );
			} } ] },
			labels	: { search : word('export/search'), empty : word('export/empty'), noMatch : word('export/no-match') },
			search	: true,
		} );

		Nino.adminUi.choiceDialog( {
			title		: word('export/title'),
			content	: holder,
			size		: 'wide',
			opener	: opener,
			choices	: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' }, { value : 'without', label : word('export/without'), kind : 'primary' } ],
			onOpen	: function( opened ) { handle = opened },
			onChoose	: function( value ) {

				if( value === 'without' )
					exportOwn( opener, true );
				else if( value === 'cancel' )
					land( opener, null );
			},
		} );

	};

	// What a theme carries in its folder blocks/, one line for each block: the box before its name, and quietly what it is; where the project has the key, the choice of what is done - a
	// block is skipped or comes in as a copy under a key of its own, and none replaces another
	const blockRows = function( offer, picks, themeKey ) {

		const holder = el( 'div', 'themes-blocks' );

		holder.appendChild( el( 'p', '', word('hint/blocks-take') ) );
		holder.appendChild( el( 'p', 'nino-admin-hint', word( 'blocks/pack', offer.theme ) ) );

		offer.blocks.forEach( function( block ) {

			const row = el( 'div', 'themes-blocks-row' );
			// A key that the block of the theme itself holds is no conflict: the theme is what the project would take from, so the copy under a key of the project's own is the way
			const held = block.state === 'taken' && block.origin === themeKey;
			const pick = { take : true, how : held === true ? 'copy' : 'skip' };
			const tick = Nino.adminUi.checkField( { key : 'take:'+ block.key, label : block.name, checked : true, className : 'nino-admin-field themes-blocks-take', onChange : function( on ) { pick.take = on } } );
			const facts = el( 'small', 'nino-admin-hint themes-blocks-facts', [ block.kind, word( 'blocks/variants', block.variants.length ), word( 'blocks/images', block.images ) ].join(' · ') );

			picks[block.key] = pick;
			row.appendChild( tick );
			row.appendChild( facts );

			if( block.state === 'taken' ) {

				const how = Nino.adminUi.selectField( { key : 'how:'+ block.key, label : held === true ? word('blocks/held-by-theme') : word('blocks/exists'), options : [ { value : 'skip', label : word('blocks/how-skip') }, { value : 'copy', label : word('blocks/how-copy') } ], value : pick.how, className : 'nino-admin-field themes-blocks-how', onChange : function( value ) { pick.how = value } } );

				row.appendChild( how );

				// The sentence that says why the row starts at a copy is read with the choice
				if( held === true ) {

					const why = el( 'small', 'nino-admin-hint themes-blocks-why', word('blocks/copy-why') );

					why.id = 'themes-blocks-why-'+ block.key;
					how.querySelector('select')?.setAttribute( 'aria-describedby', why.id );
					row.appendChild( why );
				}
			}

			holder.appendChild( row );
		} );

		return holder;
	};

	// The result of taking the blocks: a line for each, and where one failed, which and why
	const askBlocksResult = function( results, opener ) {

		const holder = el('div');
		const list = el( 'ul', 'themes-blocks-results' );
		const failed = results.find( function( result ) { return result.result === 'failed' } );

		results.forEach( function( result ) {
			list.appendChild( el( 'li', result.result === 'failed' ? 'is-failed' : '', word( 'blocks/result-'+ result.result, result.name, result.result === 'failed' ? ( result.message ?? '' ) : ( result.as ?? '' ) ) ) );
		} );

		if( failed !== undefined )
			holder.appendChild( el( 'p', 'nino-admin-error', word( 'blocks/stopped', failed.name ) ) );

		holder.appendChild( list );

		Nino.adminUi.choiceDialog( {
			title		: word('blocks/done-title'),
			content	: holder,
			opener	: opener,
			choices	: [ { value : 'close', label : word('blocks/close'), kind : 'primary' } ],
			onChoose	: function() { land( opener, null ) },
		} );
	};

	// The blocks of a theme into the project: shown first - nothing is written - and then taken, by the import of the feature that lists the blocks of the project, which holds them to its
	// own checks; nothing is put on the website by it
	const takeBlocks = function( key, opener ) {

		Nino.admin.themes.call( 'blocks', { theme : key, locale : uploadLocale() }, function( status, response ) {

			if( status !== 200 ) {
				Nino.admin.themes.say( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/blocks' ) );
				return;
			}

			const picks = {};

			Nino.adminUi.choiceDialog( {
				title		: word('blocks/title'),
				content	: blockRows( response, picks, key ),
				size		: 'form',
				opener	: opener,
				choices	: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' }, { value : 'take', label : word('blocks/submit'), kind : 'primary' } ],
				guard		: function( value ) {

					if( value !== 'take' || Object.keys( picks ).some( function( one ) { return picks[one].take === true } ) === true )
						return true;

					Nino.adminUi.say( word('blocks/none'), { kind : 'info' } );

					return false;
				},
				onChoose	: function( value ) {

					if( value !== 'take' )
						return;

					Nino.admin.themes.call( 'blocks-take', { theme : key, items : picks, locale : uploadLocale() }, function( taken, answer ) {

						if( taken !== 200 ) {
							Nino.admin.themes.say( Nino.adminUi.api.errorText( taken, answer, '/_admin/themes/error/blocks' ) );
							return;
						}

						askBlocksResult( answer.results, opener );
					} );
				},
			} );
		} );
	};

	const exportOwn = function( opener, plain, told ) {

		const send = function() {

			// Asked again for the folder as it is now, so that a refusal is said here and the file that follows is the one that was asked about
			exportFile( [], function( text, status, response ) {

				S.exported = { key : S.key, stamp : S.stamp, ok : false, why : text };
				paintSettings();
			}, function( response ) {

				if( S.view !== null )
					S.view.line.idle( word( 'msg/exported', response.file ) );
			} );
		};

		if( plain === true ) {
			send();
			return;
		}

		// A package that carries the key of an installed theme is said so before it is made - a note, not a ban: the upload of it is the one that never replaces unasked
		const same = ( S.list.themes.find( function( theme ) { return theme.key === S.key } ) ?? {} ).sameKey ?? '';

		if( same !== '' && told !== true ) {

			Nino.adminUi.choiceDialog( {
				title		: word('export/key-title'),
				content	: el( 'p', '', word( 'export/key-taken', S.key.replace( /^own:/, '' ), same === 'project' ? word('word/project') : word( 'chip/'+ same ) ) ),
				opener	: opener,
				choices	: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' }, { value : 'go', label : word('export/key-go'), kind : 'primary' } ],
				onChoose	: function( value ) {

					if( value === 'go' )
						exportOwn( opener, plain, true );
					else
						land( opener, null );
				},
			} );

			return;
		}

		// Where the project has blocks that a person who holds the right for them may put in, the dialog asks which; for anybody else, and where there is nothing to choose, it is the folder alone
		Nino.admin.themes.call( 'export-blocks', { theme : S.key, locale : uploadLocale() }, function( status, response ) {

			if( status === 200 && response.available === true && response.blocks.length > 0 )
				askExportBlocks( response, opener );
			else
				send();
		} );
	};

	/**
	 *	The state of the website saved as an own theme: the name is asked, the folder is made of the copy the state holds, and the screen goes on to the theme
	 *
	 *	@param		{Element}		opener
	 *
	 *	@return		{void}
	 */
	const keepState = function( opener ) {

		const cancelled = function() { land( opener, S.view === null ? null : S.view.title ) };
		const about = { title : word('label/keep-title'), message : word('msg/keep'), state : true };

		const send = function( name ) {

			change( 'keep', function( force ) {
				return { name : name, base : S.state, force : force };
			}, function( response ) {

				afterSave( response.theme, response, function() {
					if( S.view !== null )
						S.view.line.idle( word( 'msg/duplicated', themeName( response.theme ) ) );
				} );
			}, cancelled, function( status, response ) {

				if( response === null || typeof response !== 'object' )
					return false;

				// A name that is taken, or says nothing, is asked again in the dialog, with the sentence at the field
				if( ( status === 400 || status === 409 ) && response.field === 'name' ) {

					if( S.view !== null )
						S.view.line.idle();

					askName( name, Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' ), function( again ) {
						if( again === null )
							cancelled();
						else
							send( again );
					}, about );

					return true;
				}

				return false;
			} );
		};

		askName( copyName( S.theme.name ), '', function( name ) {
			if( name === null )
				cancelled();
			else
				send( name );
		}, about );
	};

	const duplicateOpen = function( opener ) {

		duplicate( { key : S.key, name : S.theme.name, stamp : function() { return S.theme.kind === 'own' ? S.stamp : '' } }, opener, function( response ) {
			afterSave( response.theme, response, function() {
				if( S.view !== null )
					S.view.line.idle( word( 'msg/duplicated', themeName( response.theme ) ) );
			} );
		} );
	};

	/**
	 *	Where a theme is left for the list: the screen of it is gone, and what was done is said in the list
	 *
	 *	@param		{string}		message
	 *
	 *	@return		{void}
	 */
	const leaveTheme = function( message ) {

		S.ready = false;
		Nino.admin.router.go( 'themes', [] );
		Nino.admin.themes.follow( {} );
		Nino.admin.themes.say( message );
	};

	/**
	 *  When the last state was saved, and with which theme, as a person says it: "16 Nov 2026, 10:52, with the theme Nino" - or a word that says it is
	 *  not known
	 *
	 *  @param    {boolean}    [versioned]    The version of the theme is said too, where the copy the state holds has one
	 *
	 *  @return    {string}
	 */
	const lastSaid = function( versioned ) {

		if( S.last === null || S.last === undefined )
			return word('msg/last-unknown');

		const lang = String( ( dc.documentElement && dc.documentElement.lang ) || '' ).replace( '_', '-' );
		const when = new Date( S.last.at * 1000 ).toLocaleString( lang === '' ? undefined : lang, { dateStyle : 'medium', timeStyle : 'short' } );

		if( S.last.theme === '' )
			return word( 'msg/last-state', when, word('word/standard-parts') );

		return word( 'msg/last-state', when, versioned === true && typeof S.last.version === 'string' && S.last.version !== '' ? word( 'msg/shown-theme-version', localized( S.last.name ), S.last.version ) : word( 'msg/shown-theme', localized( S.last.name ) ) );
	};

	// The state of before the last save, in place of this one - which becomes the last, so that a second restore is the state as it is now
	const restore = function( opener ) {

		const cancelled = function() { land( opener, S.view.title ) };

		const go = function() {
			change( 'restore', function( force ) {
				return { base : S.state, force : force };
			}, function() {

				refreshList( function() {

					if( S.list.themes.some( function( theme ) { return theme.key === S.key } ) === false ) {
						leaveTheme( word( 'msg/restored-gone', S.theme.name ) );
						return;
					}

					open( S.key, function( ok ) {

						if( ok !== true )
							return;

						show( here().parts, { focus : false } );
						S.view.line.idle( word('msg/restored') );
						land( dc.getElementById('themes-restore'), S.view.title );
					} );
				} );
			}, cancelled );
		};

		Nino.adminUi.confirm( 'big', {
			title    : word('confirm/restore-title'),
			message    : word( 'confirm/restore', lastSaid( true ) ),
			yes      : word('label/restore'),
			no      : Nino.content.getText('/_admin/common/label/cancel'),
			opener    : opener,
			onChoose  : function( ok ) { if( ok === true ) go(); else cancelled() },
		} );
	};

	// An own theme is deleted: asked as a thing that cannot be taken back, and it changes nothing the website shows
	const remove = function( opener ) {

		const name = S.theme.name;
		const cancelled = function() { land( opener, S.view.title ) };

		Nino.adminUi.confirm( 'destructive', {
			title    : word( 'confirm/delete-title', name ),
			message    : word('confirm/delete'),
			yes      : word('label/delete'),
			no      : Nino.content.getText('/_admin/common/label/cancel'),
			kind    : 'danger',
			visitors  : false,
			opener    : opener,
			onChoose  : function( ok ) {

				if( ok !== true ) {
					cancelled();
					return;
				}

				change( 'delete', function( force ) {
					return { theme : S.key, base : S.stamp, force : force };
				}, function() { refreshList( function() { leaveTheme( word( 'msg/deleted', name ) ) } ) }, cancelled );
			},
		} );
	};

	// --- the bar -----------------------------------------------------------------------------------------------

	const isActive = function() {
		return S.active !== null && S.active.theme === S.key;
	};

	/**
	 *  The sentence over the screen that says the folder of the theme is not what the website shows: where the panel puts its notices, and not in the place of the bar that says what is saved.
	 *  Where the stylesheet is old as well, the sentence says both
	 *
	 *  @param    {boolean}    differs
	 *
	 *  @return    {void}
	 */
	const paintDiffers = function( differs ) {

		const view = S.view;

		if( differs === false || view.split === null ) {

			if( view.differs !== undefined && view.differs !== null )
				view.differs.remove();

			view.differs = null;
			return;
		}

		const text = S.active.stale === true ? word('msg/differs-stale') : word('msg/differs');

		if( view.differs === undefined || view.differs === null ) {
			view.differs = Nino.adminUi.notice( text );
			view.level.insertBefore( view.differs, view.split.el );
		}
		else
			view.differs.textContent = text;
	};

	const paintBar = function() {

		const view	= S.view;

		if( view === null )
			return;

		const dirty	= isDirty();

		// A colour that is no colour yet is not in the draft - the draft keeps the last one that was - and is not saved either: the state is not "saved".
		// What keeps the draft from being saved is said in the bar, where the person is looking, whichever section is open; it goes when the cause does
		// A wrong value that the person did not type - the name a theme was given before the rule of a package was held to - is no change: the sentence stands and the save is off, and the state is the saved one
		const unsaved = dirty === true || Object.keys( S.invalid ).some( function( key ) { return S.inherited[key] !== true } );

		S.blocked = blockReason();
		const differs = isActive() === true && S.active.differs === true;

		view.bar.set( { dirty : unsaved, blocked : S.blocked, calm : isActive() === true ? '' : word('state/saved') } );
		paintDiffers( differs );

		// A draft that could not be made is told until the state is right again, which it is where the draft is the saved state: the bar leaves a refusal where it is
		if( unsaved === false && S.blocked === '' && view.line.state === 'error' )
			view.line.idle();

		view.reset.disabled = unsaved === false;
		view.save.textContent = S.theme.kind === 'theme' && mixDirty() === true ? word('label/save-as') : word('label/save');
		view.apply.hidden = isActive() === true && differs === false;
		view.apply.textContent = differs === true ? word('label/apply-folder') : word('label/apply');
		view.apply.disabled = dirty === true;
		view.apply.title = dirty === true ? word('hint/apply-saved') : '';
		// A folder that is not what the website shows is applied once more, which builds the stylesheet as well: the button of the stylesheet waits
		view.rebuild.hidden = isActive() === false || S.active.stale !== true || differs === true;
		view.rebuild.disabled = dirty === true;
		view.rebuild.title = dirty === true ? word('hint/apply-saved') : '';
		fill( view.head, view.title, ...chipsOf() );
		paintSettings();
	};

	// Take what an answer says of the state of the website into the screen
	const settle = function( response ) {

		if( response !== null && typeof response === 'object' && 'active' in response )
			S.active = response.active;

		// The state the answer leaves: what a restore is asked against, and whether there is one to go back to
		if( response !== null && typeof response === 'object' && typeof response.state === 'string' ) {
			S.state = response.state;
			S.canRestore = response.canRestore === true;
			S.last = response.last ?? null;
			S.current = response.current ?? null;
		}
	};

	/**
	 *	Where the focus goes when an action is done: what was pressed, where that is still there and can be operated, else the place that is
	 *	given - the name of the view, which takes the focus without being a stop of the Tab key. One place decides it, for the bar and for the list
	 *
	 *	@param		{Element|null}		preferred			What the person pressed, or null
	 *	@param		{Element|null}		fallback			Where the focus goes where that is gone
	 *
	 *	@return		{void}
	 */
	const land = function( preferred, fallback ) {

		const usable = function( node ) {
			return node !== null && node !== undefined && node.isConnected !== false && node.disabled !== true && node.hidden !== true && typeof node.focus === 'function';
		};

		const target = usable( preferred ) === true ? preferred : fallback;

		if( usable( target ) === false )
			return;

		if( target.hasAttribute('tabindex') === false && /^(A|BUTTON|INPUT|SELECT|TEXTAREA)$/.test( target.tagName ) === false )
			target.setAttribute( 'tabindex', '-1' );

		target.focus();
	};

	/**
	 *	What the draft is made of, in a sentence: the groups whose part comes from another theme than most, and the theme that most come from
	 *	- "Section from Craft, otherwise Nino"
	 *
	 *	@return		{string}
	 */
	const mixSummary = function() {

		const by = {};

		groupKeys().forEach( function( group ) {
			const source = sourceOf( group );
			by[source] = ( by[source] ?? [] ).concat( [ group ] );
		} );

		const sources = Object.keys( by ).sort( function( a, b ) { return by[b].length - by[a].length } );
		const main = sources[0];
		const rest = sources.slice( 1 ).map( function( source ) { return madeBy( by[source].map( groupLabel ).join(', '), source ) } );

		const changed = main === word('word/changed');

		return rest.length === 0 ? ( changed === true ? word('msg/mix-all-changed') : word( 'msg/mix-all', main ) ) : rest.join(', ')+ ', '+ ( changed === true ? word('msg/mix-rest-changed') : word( 'msg/mix-rest', main ) );
	};

	// What the website shows, as a phrase: the theme by its name, or the standard parts where no theme is on
	const shownNow = function() {
		return S.active === null ? word('word/standard-parts') : word( 'msg/shown-theme', themeName( S.active.theme ) );
	};

	/**
	 *	The name of an own theme, asked in the form dialog of the workbench: Enter in the field sends. What was wrong with the last name is said at the field
	 *	and the dialog is drawn once more, so that it stays where it was. The dialog says what is done and - where the brand is saved with the theme, or the dialog is about
	 *	the state of the website, which makes a state of it, and there is a last state that is kept - that it is replaced, as every question of the panel that writes does. A theme that is saved
	 *	or copied alone is a folder and replaces nothing. The dialog is closed before the name is handed on: what is done with it
	 *	may ask a question of its own
	 *
	 *	@param		{string}		suggestion
	 *	@param		{string}		problem				What was wrong with the last name, said at the field; '' for none
	 *	@param		{Function}	then					Called with the name, or null where the dialog was left
	 *	@param		{Object}		[about]				{ title, message } - what the dialog is for; the draft of the theme that is open saved under a name where none is given
	 *	@param		{Element}		[opener]
	 *
	 *	@return		{void}
	 */
	const askName = function( suggestion, problem, then, about, opener ) {

		about = about ?? { title : word('label/save-as'), message : word( 'msg/save-as', S.theme.name, mixSummary(), shownNow() ) };

		const field = Nino.adminUi.textField( { label : word('label/name'), id : 'themes-name', value : suggestion, required : true, maxLength : 60 } );
		const input = field.querySelector('input');
		const body = el('div');

		input.name = 'name';
		body.appendChild( field );

		if( problem !== '' )
			Nino.adminUi.fieldError( field, input, 'themes-name-error', problem );

		Nino.adminUi.formDialog( {
			title		: about.title,
			message	: about.message+ ( ( about.state !== true && brandDirty() === false ) || replacesLast() === '' ? '' : ' '+ replacesLast() ),
			body		: body,
			submit	: about.title,
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: opener,
			onSubmit	: function( values, ctl ) {

				// A name that says nothing is no answer: said at the field, and the dialog stays
				if( input.value.trim() === '' ) {
					Nino.adminUi.fieldError( field, input, 'themes-name-error', word('error/name-empty') );
					input.focus();
					ctl.idle();
					return;
				}

				ctl.close();
				then( input.value.trim() );
			},
			onCancel	: function() { then( null ) },
		} );
	};

	/**
	 *	Save: an own theme is written as it stands; a theme that comes with a package is never written, its draft is saved as an
	 *	own theme under a name
	 *
	 *	@param		{Function}		done				Called with true when it is saved, false where it is not
	 *
	 *	@return		{void}
	 */
	const save = function( done ) {

		if( S.ready === false || isDirty() === false ) {
			done( true );
			return;
		}

		// What keeps it from being saved is in the bar already, and so a save by the keyboard is told no
		if( blockReason() !== '' ) {
			done( false );
			return;
		}

		// A theme of a package is never written: where its mix changed the draft is saved under a name, and where only the brand did, the brand is written
		if( S.theme.kind === 'theme' && mixDirty() === false ) {
			saveBrand( done );
			return;
		}

		if( S.theme.kind === 'theme' ) {
			reaching( function() {
				askName( S.theme.name+ ' 2', '', function( name ) {
					if( name === null ) {
						done( false );
						return;
					}
					saveAs( name, done );
				}, undefined, saver() );
			}, done, true, saver() );
			return;
		}

		reaching( function() {
			change( 'save', function( force ) {

				const posted = { theme : S.key, mix : sendable(), base : S.stamp, force : force };
				const details = detailsSendable( false );

				if( details !== null )
					posted.details = details;

				if( brandDirty() === true ) {
					posted.brand = S.brand;
					posted.brandBase = S.brandStamp;
				}

				return posted;
			}, function( response ) { afterSave( S.key, response, done ) }, done );
		}, done, false, saver() );
	};

	const saveAs = function( name, done ) {

		change( 'save-as', function( force ) {

			const mix = sendable();
			const posted = { theme : S.key, mix : mix, force : force };
			const details = detailsSendable( true );

			mix.name = name;

			// What the draft says of the words goes over to the new theme: the name in the other language and the description
			if( details !== null )
				posted.details = details;

			if( brandDirty() === true ) {
				posted.brand = S.brand;
				posted.brandBase = S.brandStamp;
			}

			return posted;
		}, function( response ) { afterSave( response.theme, response, done ) }, done, function( status, response ) {

			// A name that is taken, or says nothing, is asked again in the dialog, with the sentence at the field
			if( ( status !== 400 && status !== 409 ) || response === null || typeof response !== 'object' || response.field !== 'name' )
				return false;

			S.view.line.idle();
			askName( name, Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' ), function( again ) {
				if( again === null )
					done( false );
				else
					saveAs( again, done );
			}, undefined, saver() );

			return true;
		} );
	};

	/**
	 *	Another tab - or another person - wrote the theme since this one opened it: Overwrite takes the stamp of what is there now and writes over
	 *	it, Reload drops the draft, after a question, and shows what is there, Cancel leaves the draft as it is. The same way is for every change
	 *	of a saved theme that says which state it was made on
	 *
	 *	@param		{number}			status
	 *	@param		{Object}			response
	 *	@param		{Function}		force					Does it once more, with the stamp the refusal was about as the open gave it
	 *	@param		{Function}		[done]
	 *
	 *	@return		{void}
	 */
	const conflict = function( status, response, force, done ) {

		const leave = function( ok ) {
			if( typeof done === 'function' )
				done( ok );
		};

		// No theme is open - a change from the list: there is no draft to settle, the list is drawn as it stands and the change is not made
		if( S.ready !== true || editorShown() === false ) {
			refreshList( function() { leave( false ) } );
			return;
		}

		// What of the brand this tab set and the other one set as well: the values of both, which Overwrite settles for this tab
		const both = function( now ) {
			return BRAND_KEYS.filter( function( key ) {
				return brandSame( S.brand, S.saved.brand.stored, key ) === false && brandSame( now.brand.stored, S.saved.brand.stored, key ) === false && brandSame( S.brand, now.brand.stored, key ) === false;
			} );
		};

		const ask = function( now ) {

			const clash = now === null ? [] : both( now );

			Nino.adminUi.conflict( {
				opener		: saver(),
				message		: Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' )+ ( now === null ? '' : ' '+ word('msg/brand-merge')+ ( clash.length === 0 ? '' : ' '+ word( 'msg/brand-both', clash.map( function( key ) { return word( 'label/'+ key ) } ).join(', ') ) ) ),
				text			: { title : word('confirm/changed-title'), reloadTitle : isDirty() === true ? word('confirm/reload-title') : word('confirm/reload-saved-title'), reloadMessage : isDirty() === true ? word('confirm/reload') : word('confirm/reload-saved') },
				onCancel	: function() { leave( false ) },
				onReload	: function() {
					open( S.key, function() {
						show( S.at, { focus : false } );
						land( null, S.view === null ? null : S.view.title );
						leave( true );
					} );
				},
				onOverwrite : function() {

					// The brand of the other tab is the saved one now; what this tab set stays, what it did not touch is as the other tab saved it
					if( now !== null ) {

						BRAND_KEYS.forEach( function( key ) {
							if( brandSame( S.brand, S.saved.brand.stored, key ) === true )
								S.brand[key] = clone( now.brand.stored[key] );
						} );

						S.saved.brand = Object.assign( {}, S.saved.brand, { stored : clone( now.brand.stored ) } );
						force( { brandStamp : now.brandStamp } );
						return;
					}

					Nino.admin.themes.call( 'open', { theme : S.key }, function( openStatus, fresh ) {

						if( openStatus !== 200 ) {
							S.view.line.error( openStatus, fresh, '/_admin/themes/error/save' );
							leave( false );
							return;
						}

						// Only what the refusal was about is taken over: a stamp the person has not been told is stale stays the one it was
						force( response.code === 'themes_state' ? { state : fresh.state } : { stamp : fresh.stamp } );
					} );
				},
			} );
		};

		if( response.code !== 'themes_brand_changed' ) {
			ask( null );
			return;
		}

		// The brand of the other tab is looked at first: what the two tabs set is told in the question
		Nino.admin.themes.call( 'open', { theme : S.key }, function( openStatus, now ) {

			if( openStatus !== 200 ) {
				S.view.line.error( openStatus, now, '/_admin/themes/error/save' );
				leave( false );
				return;
			}

			ask( now );
		} );
	};

	/**
	 *	A change the server refused: said in the bar, and where the stylesheet of the project is not the feature's own, asked
	 *	whether the last state may keep it
	 *
	 *	@param		{number}			status
	 *	@param		{Object}			response
	 *	@param		{Function}		force					Does it again with the question answered
	 *	@param		{Function}		[done]
	 *
	 *	@return		{void}
	 */
	const refused = function( status, response, force, done ) {

		const code = response !== null && typeof response === 'object' ? response.code : '';

		// Where no theme is open - an apply from the list - the list says it
		if( S.view !== null && S.ready === true )
			S.view.line.error( status, spoken( response ), '/_admin/themes/error/save' );
		else
			Nino.admin.themes.say( Nino.adminUi.api.errorText( status, spoken( response ), '/_admin/themes/error/save' ) );

		// A name that is refused is said at the field of the name too, with the name of the card it collides with, where the field is on the screen
		if( code === 'themes_name_taken' && dc.getElementById('themes-theme-name') !== null )
			nameProblem( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' ) );

		if( code === 'themes_changed' || code === 'themes_brand_changed' || code === 'themes_state' ) {
			conflict( status, response, force, done );
			return;
		}

		// A stylesheet that cannot be read is the same question, with the sentence that what it holds is not kept as the last state
		if( code === 'themes_foreign' || code === 'themes_unreadable' ) {
			Nino.adminUi.confirm( 'destructive', {
				title	: word('confirm/foreign-title'),
				message	: Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' ),
				yes		: word('confirm/foreign-title'),
				no		: Nino.content.getText('/_admin/common/label/cancel'),
				kind	: 'danger',
				onChoose : function( ok ) { if( ok === true ) force(); else if( typeof done === 'function' ) done( false ) },
			} );
			return;
		}

		if( typeof done === 'function' )
			done( false );
	};

	/**
	 *	A theme is saved: what the server holds of it is read once more - the mix it made of the draft - and the screen is that
	 *
	 *	@param		{string}			key						The key of the theme that was written
	 *	@param		{Object}			response			What save or save-as answered
	 *	@param		{Function}		done
	 *
	 *	@return		{void}
	 */
	const afterSave = function( key, response, done ) {

		const moved = key !== S.key;
		const at = [ key, here().parts[1] ?? '', here().parts[2] ?? '' ].filter( function( part ) { return part !== '' } );

		refreshList( function() {

			if( moved === true ) {
				Nino.admin.router.go( 'themes', at );
				open( key, function() {
					show( at, { focus : false } );
					land( null, S.view.title );
					done( true );
				} );
				return;
			}

			open( key, function() {
				show( here().parts, { focus : false } );
				land( null, S.view.title );
				done( true );
			} );
		} );
	};

	/**
	 *	The list asked for again, after something was written: what it says of the active theme and of the own ones is drawn from the
	 *	answer. A list that cannot be had does not hold the screen up - what was done stands, and the next showing asks again
	 *
	 *	@param		{Function}		then
	 *
	 *	@return		{void}
	 */
	const refreshList = function( then ) {

		Nino.admin.themes.call( 'list', {}, function( status, response ) {

			if( status === 200 ) {
				Nino.admin.themes.data = response;
				render( response );
			}

			then();
		} );
	};

	const apply = function( opener ) {

		const name = S.theme === null ? '' : S.theme.name;

		applyKey( S.key, name, opener, function( ok ) {
			if( ok === true && S.view !== null ) {
				paintBar();
				S.view.line.idle( word( 'msg/applied', name ) );
				land( opener, S.view.title );
			}
		}, S.theme !== null && S.theme.kind === 'own' ? S.stamp : undefined, isActive() === true && S.active.differs === true );
	};

	/**
	 *	The stylesheet of the website is built once more from the theme as it is saved - the theme is applied once more, and the state is built when it is written. Offered where the stylesheet is not what the register and the fonts make at present
	 *
	 *	@param		{Element}		opener
	 *
	 *	@return		{void}
	 */
	const rebuild = function( opener ) {

		const cancelled = function() { land( opener, S.view.title ) };

		const finished = function() {
			if( S.view !== null ) {
				paintBar();
				S.view.line.idle( word('msg/rebuilt') );
				land( opener, S.view.title );
			}
		};

		// The theme is the one the website shows and is applied once more - an own theme as the folder is saved, with the stamp it was seen in. It is built and no theme is
		// saved: a save writes the brand that holds into the theme.json, and a build must leave that file as it is
		applyKey( S.key, S.theme.name, opener, function( ok ) { if( ok === true ) finished(); else cancelled() }, S.theme.kind === 'own' ? S.stamp : undefined, true );
	};

	// Whether the screen of a theme is what is shown: its data is the one that is looked at then. After the way back to the list the screen of the theme is gone, though it stays ready
	const editorShown = function() {
		return S.ready === true && here().parts.length > 0;
	};

	/**
	 *  The values of the brand where the theme suggests another value than the one the project has set for itself: what applying the theme would
	 *  change on the website for a value that is the project's own. A value that is not the project's own follows the theme and is no question
	 *
	 *  @param    {string}    key        The key of the theme
	 *
	 *  @return    {Array}              [ { key, theme, site } ] - the key of the brand, what the theme suggests, what the website has
	 */
	const clashesOf = function( key ) {

		const theme = S.list === null ? undefined : S.list.themes.find( function( candidate ) { return candidate.key === key } );
		const stored = editorShown() === true ? S.saved.brand.stored : ( S.list === null ? undefined : S.list.projectBrand );

		if( theme === undefined || theme.brand === undefined || stored === undefined )
			return [];

		return BRAND_KEYS.filter( function( name ) {
			return theme.brand[name] !== undefined && stored[name].own === true && stored[name].value !== theme.brand[name];
		} ).map( function( name ) {
			return { key : name, theme : theme.brand[name], site : stored[name].value };
		} );
	};

	/**
	 *  The website shows a theme: asked first, because visitors see it at once. Where the theme suggests values for the brand that differ from values
	 *  the project has set for itself, the question has three answers: the website takes the theme's values, keeps its own, or the theme is not applied.
	 *  Keeping its own is the one that is offered first - it changes no value of the brand
	 *
	 *  @param    {string}    key
	 *  @param    {string}    name
	 *  @param    {Element}    opener
	 *  @param    {Function}    done        Called with true when it is applied
	 *  @param    {string}    [stamp]      The stamp of the own theme as the one who asks saw it: another tab that saved it since is not applied over unseen
	 *  @param    {boolean}    [built]      The theme is the website's already and is built once more: the values of the project stay its own and nothing of the brand is asked
	 *  @param    {boolean}    [asked]      The one who calls asked the question of applying already: only the question of the brand is asked, where there is one
	 *
	 *  @return    {void}
	 */
	const applyKey = function( key, name, opener, done, stamp, built, asked ) {

		// The theme that is open has the stamp this tab holds now, after an Overwrite
		const stampOf = function() {
			return S.ready === true && S.key === key ? S.stamp : stamp;
		};

		// The stamp of the brand as the one who asks has it: the screen of the theme that is shown, else the list
		const brandStampOf = function() {
			return editorShown() === true ? S.brandStamp : S.list.brandStamp;
		};

		// A part of the theme that rests is not on the website once the theme is applied: the question says which, in the words of the card
		const restingNote = function() {

			const theme = S.list === null ? undefined : S.list.themes.find( function( candidate ) { return candidate.key === key } );

			if( built !== true || theme === undefined || theme.parts === undefined || theme.parts === null )
				return '';

			const resting = Object.keys( theme.parts ).filter( function( group ) { return theme.parts[group].ok === false } );

			return resting.length === 0 ? '' : resting.map( function( group ) { return word( 'msg/card-rests', groupLabelOf( group ), reasonText( theme.parts[group].why ) ).replace( /([^.!?])$/, '$1.' ) } ).join(' ')+ ' '+ word('msg/apply-rests')+ ' ';
		};

		// The question is asked on the brand as it is when it is asked: after a refusal it is asked anew, on the brand that is then the project's
		const ask = function() {

			const clashes = built === true ? [] : clashesOf( key );

			if( clashes.length === 0 && asked === true ) {
				go( false, [] );
				return;
			}

			if( clashes.length === 0 ) {

				Nino.adminUi.confirm( 'big', {
					title    : word( 'confirm/apply-title', name ),
					message    : word('confirm/apply')+ ' '+ restingNote()+ replacesLast(),
					yes      : word('label/apply'),
					no      : Nino.content.getText('/_admin/common/label/cancel'),
					opener    : opener,
					onChoose  : function( ok ) { if( ok === true ) go( false, [] ); else done( false ) },
				} );

				return;
			}

			// The note of the workbench that visitors see the change at once, as a question of the same kind has it
			const mode = Nino.admin.mode;
			const policy = typeof mode === 'object' && mode !== null && typeof mode.policy === 'function' ? mode.policy('big') : { note : '' };

			Nino.adminUi.choiceDialog( {
				title    : word( 'confirm/apply-title', name ),
				message  : word('confirm/apply-brand')+ ' '+ replacesLast(),
				note     : policy.note,
				details  : clashes.map( function( clash ) { return word( 'line/brand-clash', word( 'label/'+ clash.key ), valueName( clash.key, clash.theme ), valueName( clash.key, clash.site ) ) } ),
				opener   : opener,
				escape   : 'cancel',
				choices  : [
					{ value : 'theme', label : word('label/apply-theme-brand'), kind : 'secondary' },
					{ value : 'cancel', label : Nino.content.getText('/_admin/common/label/cancel'), kind : 'secondary' },
					{ value : 'own', label : word('label/apply-own-brand'), kind : 'primary' },
				],
				onChoose : function( value ) {

					if( value === 'theme' )
						go( false, clashes.map( function( clash ) { return clash.key } ) );
					else if( value === 'own' )
						go( false, [] );
					else
						done( false );
				},
			} );
		};

		// The brand was changed since the question was asked: it is said as that - the brand, and not the theme -, the brand is read as it stands and the question is asked on it. The
		// keys that were chosen are not sent a second time: a value that the other window set is not taken back unseen
		const brandChanged = function( status, response ) {

			const said = Nino.adminUi.api.errorText( status, spoken( response ), '/_admin/themes/error/save' );

			refreshList( function() {

				if( editorShown() === false || S.key !== key ) {
					Nino.admin.themes.say( said );
					ask();
					return;
				}

				open( key, function() {
					show( here().parts, { focus : false } );

					if( S.view !== null )
						S.view.line.error( status, spoken( response ), '/_admin/themes/error/save' );

					ask();
				} );
			} );
		};

		const go = function( force, follow ) {

			const posted = { theme : key, force : force };

			if( stampOf() !== undefined )
				posted.base = stampOf();

			if( follow.length > 0 ) {
				posted.follow = follow;
				posted.brandBase = brandStampOf();
			}

			Nino.admin.themes.call( 'apply', posted, function( status, response ) {

				if( status !== 200 ) {

					if( response !== null && typeof response === 'object' && response.code === 'themes_brand_changed' ) {
						brandChanged( status, response );
						return;
					}

					// From the list the theme is not open: what another tab saved is said in the list, which is drawn again to show it
					if( response !== null && typeof response === 'object' && response.code === 'themes_changed' && ( S.ready !== true || S.key !== key ) ) {
						refreshList( function() {
							Nino.admin.themes.say( word( 'msg/changed-list', name ) );
							done( false );
						} );
						return;
					}

					refused( status, response, function( fresh ) { adopt( fresh ); go( fresh === undefined, follow ) }, done );
					return;
				}

				settle( response );

				// The theme that is open drew the brand it had: where values went over to the theme it is opened anew, and is the website's
				refreshList( function() {

					if( follow.length === 0 || S.ready !== true || S.key !== key ) {
						done( true );
						return;
					}

					open( key, function() {
						show( here().parts, { focus : false } );
						done( true );
					} );
				} );
			} );
		};

		ask();
	};

	// The draft is dropped: the working mix is the saved one, and the preview shows it
	const reset = function() {

		dropDraft();
		changed();
		S.view.line.idle( word('msg/reset') );
		draw( here().parts[1] ?? '' );
		loop.flush();
		land( S.view.reset, S.view.title );
	};

	/**
	 *	The bar at the foot of the screen (Nino.adminUi.saveBar()): the state of the theme, what the last action said, and the things to do. Save stands
	 *	after Reset, where the panel has it - the bar puts it last
	 *
	 *	@return		{Object}
	 */
	const barOf = function() {

		const bar = Nino.adminUi.saveBar( {
			id			: 'themes-bar',
			restore	: false,
			text		: { changed : word('state/changed'), saved : word('state/applied') },
			buttons	: [
				{ key : 'reset', label : word('label/reset'), onPress : function() { reset() } },
				{ key : 'rebuild', label : word('label/rebuild'), onPress : function() { rebuild( bar.buttons.rebuild ) } },
				{ key : 'apply', label : word('label/apply'), onPress : function() { apply( bar.buttons.apply ) } },
			],
			onSave	: function( done ) {

				save( function( ok ) {

					done( ok );

					// Save is off while the save is under way, and a question that is left gives the focus back to a button that cannot take it: where the
					// save ended without a write, Save - on again - has it
					if( ok !== true && ( dc.activeElement === null || dc.activeElement === dc.body ) && bar.save.disabled === false )
						bar.save.focus();
				} );
			},
		} );

		bar.el.insertBefore( bar.save, bar.buttons.rebuild );
		bar.save.textContent = word('label/save');

		return bar;
	};

	// The draft is given up where the person left the screen without saving it: what the shell's question was answered with
	const discard = function() {

		if( S.ready === false )
			return;

		dropDraft();
		paintBar();
		draw( here().parts[1] ?? '' );
		loop.flush();
	};

	// --- the tools over the preview ----------------------------------------------------------------------------

	// The paths of the pages the preview may show
	const pagePaths = function() {
		return S.list.pages.map( function( page ) { return page.path } );
	};

	const toolsOf = function() {

		const tools = el( 'div', 'themes-tools' );
		const marked = el( 'span', 'nino-admin-hint themes-marked', '' );
		const pages = el( 'select', 'nino-admin-input themes-page' );

		pages.setAttribute( 'aria-label', word('label/page') );

		// "Automatically" first: the demo of the group that is open, or the start page where there is none
		const auto = el( 'option', '', word('label/page-auto') );

		auto.value = '';
		pages.appendChild( auto );

		// The title of a page with its path behind it, where the page has a title; the path alone where it has none
		S.list.pages.forEach( function( page ) {
			const option = el( 'option', '', page.title === '' ? page.path : page.title+ ' ('+ page.path+ ')' );
			option.value = page.path;
			pages.appendChild( option );
		} );

		pages.value = pageOf();
		pages.addEventListener( 'change', function() {
			S.picked[S.key] = pages.value;
			paintMarked();
			loop.reload();
		} );

		// The widths are a strip of steps, so that the one that is chosen is the one that is filled; where the view is too narrow for
		// the preview beside the settings there is no choice of width (see the stylesheet)
		const caption = el( 'span', 'nino-admin-hint themes-caption', word('word/width') );
		const box = el( 'div', 'themes-widthbox' );

		caption.id = 'themes-width-label';

		const widths = Nino.adminUi.steps( {
			labelledby	: 'themes-width-label',
			steps		: WIDTHS.map( function( name ) { return { value : name, label : word( 'word/'+ name ) } } ),
			value		: S.width,
			onChange	: function( name ) {
				S.width = name;
				S.chosen = true;
				loop.width( S.width );
			},
		} );

		widths.el.classList.add('themes-widths');
		box.appendChild( caption );
		box.appendChild( widths.el );
		tools.appendChild( marked );

		if( S.list.pages.length > 0 )
			tools.appendChild( pages );

		tools.appendChild( box );

		return { el : tools, marked : marked, pages : pages, widths : widths, paint : widths.set };
	};

	// --- one theme: opened, drawn, shown --------------------------------------------------------------------

	/**
	 *	Open a theme: what the server holds of it, and the draft of that - the preview shows the theme and not the website
	 *
	 *	@param		{string}			key
	 *	@param		{Function}		then				Called with true when the screen is built, false where the theme could not be opened
	 *
	 *	@return		{void}
	 */
	const open = function( key, then ) {

		const level = dc.getElementById('themes-theme');

		Nino.admin.themes.call( 'open', { theme : key }, function( status, response ) {

			if( status !== 200 ) {
				fail( level, status, response );
				then( false );
				return;
			}

			S.key			= key;
			S.theme		= { key : response.theme.key, kind : response.theme.kind, name : localized( response.theme.name ) };
			S.saved		= response;
			S.stamp		= typeof response.stamp === 'string' ? response.stamp : '';
			S.brandStamp	= typeof response.brandStamp === 'string' ? response.brandStamp : '';

			// The name of an own theme is part of what is changed and saved: the mix holds it, as the draft does - the name of the language the field of the name is in, where the server says it
			if( S.theme.kind === 'own' && typeof response.mix.name !== 'string' )
				response.mix.name = S.theme.name;

			S.pictureStamp = typeof response.pictureStamp === 'string' ? response.pictureStamp : '';

			draftFrom( response );
			S.described	= response;
			S.stored		= {};
			keepCss( response );
			settle( response );

			// The draft of what was opened is asked for before the screen is drawn: the preview shows the theme and not the website. The screen of the
			// theme that was open is gone by then, and no answer is drawn on it
			S.ready = false;
			S.view = null;
			loop.flush( function( ok ) {

				if( ok !== true ) {
					fail( level, S.failure.status, S.failure.response );
					then( false );
					return;
				}

				S.ready = true;
				build( level );
				then( true );
			} );
		} );
	};

	const fail = function( level, status, response ) {

		S.ready = false;
		S.view = null;
		level.innerHTML = '';

		const back = el( 'a', 'nino-admin-back-link', word('label/back-list') );
		const said = el('div');

		back.href = Nino.admin.router.href( 'themes', [] );
		back.addEventListener( 'click', function( event ) {
			event.preventDefault();
			Nino.admin.themes.go( [], {} );
		} );

		level.appendChild( Nino.adminUi.contextBar( back ) );
		level.appendChild( said );
		Nino.admin.themes.fail( said, status, spoken( response ) );
	};

	// What stands beside the name of the theme in the bar over the screen: its version, quietly, where a package brings one; whether the website shows it; and that it is an own theme
	const chipsOf = function() {

		const pieces = [];
		const chip = function( text, state ) {
			const badge = el( 'span', 'nino-admin-badge', text );
			badge.dataset.state = state;
			pieces.push( badge );
		};
		const version = S.theme.kind === 'own' ? '' : String( S.list.themes.find( function( theme ) { return theme.key === S.key } )?.version ?? '' );

		if( version !== '' )
			pieces.push( el( 'span', 'nino-admin-contextbar-code', version ) );

		if( isActive() === true )
			chip( word('chip/active'), 'ok' );

		if( S.theme.kind === 'own' )
			chip( word('chip/own'), 'muted' );

		return pieces;
	};

	/**
	 *	Build the screen of the theme that is open: the way back, its name, the split view with the settings of a level and the
	 *	preview, and the bar. The settings are drawn once more for each level that is shown (see draw())
	 *
	 *	@param		{Element}		level
	 *
	 *	@return		{void}
	 */
	const build = function( level ) {

		level.innerHTML = '';

		const back = el( 'a', 'nino-admin-back-link', word('label/back-list') );

		back.href = Nino.admin.router.href( 'themes', [] );
		back.id = 'themes-back-list';
		back.addEventListener( 'click', function( event ) {
			event.preventDefault();
			Nino.admin.themes.go( [], {} );
		} );

		// The name of the theme and what stands beside it are the context bar's: one row with the way back
		const head = el( 'div', 'nino-admin-contextbar-name' );
		const title = el( 'h3', 'nino-admin-contextbar-title themes-name', S.theme.name );

		title.title = S.theme.name;

		// The first address of the frame is the one the screen will have: the demo of the group the address names, and nothing outlined
		S.mark = '';
		S.demo = demoOf( here().parts[1] ?? '' );

		const tools = toolsOf();
		const bar = barOf();
		const settings = el( 'div', 'themes-column' );

		S.blocked = '';
		S.view = { level : level, kind : 'groups', rows : {}, one : null, repaint : null, head : head, title : title, tools : tools, settings : settings, accordion : null, group : '', marked : tools.marked, bar : bar, line : bar.line, reset : bar.buttons.reset, save : bar.save, rebuild : bar.buttons.rebuild, apply : bar.buttons.apply, split : null, frame : null };

		// The shell asks the bar about unsaved input and presses its Save for the keyboard: the entry of the screen that is on is the one of its bar
		if( typeof Nino.admin.dirty === 'object' ) Nino.admin.dirty.register( 'themes', bar.entry( { discard : discard } ) );

		// The preview is the page laid out at the width of the choice and scaled to the room there is, which the split view does
		const split = Nino.adminUi.split( { id : 'themes-split', settings : settings, tools : tools.el, preview : { src : previewUri(), title : word('label/preview-title') },
			onLoad : function() {
				heal();
				refreshHints();
			},
			onView : function( view ) {

				// The first look at a preview that is as narrow as a phone's: the page as a phone shows it, unless a width was chosen
				if( view === 'preview' && S.chosen === false && split.frame.parentNode.getBoundingClientRect().width < NARROW ) {
					S.width = 'mobile';
					tools.paint( 'mobile' );
					loop.width( S.width );
				}
			} } );

		S.view.split = split;
		S.view.frame = split.frame;
		loop.width( S.width );

		fill( head, title, ...chipsOf() );
		level.appendChild( Nino.adminUi.contextBar( back, head ) );
		level.appendChild( split.el );
		level.appendChild( bar.el );

		paintBar();
	};

	/**
	 *	Draw the settings of the level the address names into the column of the split view: the groups, or the settings of one
	 *	group
	 *
	 *	@param		{string}		group				'' for the groups
	 *	@param		{string|null}	[open]			The section that is open, null for none; where it is not given, what is open on the screen where it is this level that is drawn
	 *														again, else what the address names
	 *
	 *	@return		{void}
	 */
	const draw = function( group, open ) {

		if( S.view === null || S.ready === false )
			return;

		const view = S.view;
		const held = dc.activeElement;

		S.hints = [];
		const inside = within( view.settings, held ) === true ? held.id : '';
		const kind = group === 'brand' ? 'brand' : ( isGroup( group ) === true ? 'group' : 'groups' );
		const level = kind === 'groups' ? '' : group;
		let wanted = open;

		if( wanted === undefined )
			wanted = view.accordion !== null && view.kind === kind && view.group === level ? ( view.accordion.get()[0] ?? null ) : ( ( kind === 'groups' ? here().parts[1] : here().parts[2] ) ?? '' );

		view.kind = kind;
		view.group = level;
		view.rows = {};
		view.one = null;
		view.repaint = null;
		S.demo = demoOf( level );

		const drawn = kind === 'groups' ? groupsOf( wanted ) : ( kind === 'brand' ? brandOf( wanted ) : settingsOf( group, wanted ) );

		fill( view.settings, drawn );
		view.split.words( { settings : kind === 'groups' ? word('label/groups') : word('label/settings') } );

		if( kind !== 'group' ) {
			S.mark = '';
			S.markedLabel = '';
		}

		paintMarked();

		if( inside !== '' ) {
			const again = dc.getElementById( inside );
			if( again !== null && typeof again.focus === 'function' )
				again.focus();
		}
	};

	/**
	 *	Show what an address names - the groups of a theme, or the settings of a group - and move the focus there where the
	 *	person asked for the move
	 *
	 *	@param		{Array}			parts				[ theme, group, component ]
	 *	@param		{Object}		[options]		{ focus : 'back' - into the settings of a group, from - the group row of the level that is left, false - nowhere }
	 *
	 *	@return		{void}
	 */
	const show = function( parts, options ) {

		options = options ?? {};

		// The images of the logo were opened from the brand, and the way back from them ends on the link that went there
		if( S.leftFor === 'logo' ) {
			S.leftFor = '';

			if( ( parts[1] ?? '' ) === 'brand' && ( parts[2] ?? '' ) === 'logo' && options.focus === false )
				options = { focus : 'logo' };
		}

		// A step of the browser's history between the levels puts the focus where the person's own step does
		if( options.history === true ) {

			const was = S.at[1] ?? '';
			const group = parts[1] ?? '';

			if( ( isGroup( group ) === true || group === 'brand' ) && group !== was )
				options = { focus : 'back' };
			else if( isGroup( group ) === false && group !== 'brand' && ( isGroup( was ) === true || was === 'brand' ) )
				options = { from : was };
		}

		S.at = parts.slice();

		const group = parts[1] ?? '';
		const known = isGroup( group ) === true || group === 'brand';

		const before = previewUri();

		// A level whose address names no section is one with every section closed - unless it is a way in: the address a person opens a theme, a group or
		// the brand by names none, and the first section is what they come to see
		const section = known === true ? ( parts[2] ?? '' ) : group;

		draw( known === true ? group : '', options.entry !== true && section === '' ? null : section );

		if( previewUri() !== before )
			loop.reload();

		// The address says what is open: the section, or the level itself where there is none
		S.at = [ S.key ].concat( known === true ? [ group ] : [], S.view.accordion !== null ? S.view.accordion.get() : [] );
		Nino.admin.router.set( 'themes', S.at );

		Nino.adminUi.showLevel( 'themes-theme', { focus : false } );
		thumbsAway();

		if( options.focus === false )
			return;

		let target = null;

		if( options.focus === 'back' )
			target = dc.getElementById('themes-back-groups');
		else if( options.focus === 'logo' )
			target = dc.getElementById('themes-logo-open');
		else if( options.from !== undefined )
			target = S.view.settings.querySelector( '[data-group="'+ options.from+ '"]' );
		else
			target = S.view.title;

		if( target !== null && typeof target.focus === 'function' ) {
			if( target.hasAttribute('tabindex') === false && /^(A|BUTTON|INPUT|SELECT|TEXTAREA)$/.test( target.tagName ) === false )
				target.setAttribute( 'tabindex', '-1' );
			target.focus();
		}
	};

	// --- the list ----------------------------------------------------------------------------------------------

	/**
	 *	What an own theme is made of, in a line: its groups by the theme their part comes from
	 *
	 *	@param		{Object}		theme				An own theme of the list
	 *
	 *	@return		{string}
	 */
	const madeOf = function( theme ) {

		const by = {};

		Object.keys( theme.from ?? {} ).sort().forEach( function( group ) {

			const from = theme.from[group];
			const source = from === 'standard' ? word('word/standard') : ( from === 'rests' ? word('word/rests') : ( from.indexOf('own:') === 0 ? word('word/changed') : themeName( from.split('@')[0] ) ) );

			by[source] = ( by[source] ?? [] ).concat( [ groupLabelOf( group ) ] );
		} );

		return Object.keys( by ).map( function( source ) { return madeBy( by[source].join(', '), source ) } ).join(' · ');
	};

	// What the groups of a source are, in a few words: "Section from Craft"; the parts that no installed theme has the same of are "changed", whatever they were made from, and a part that rests rests
	const madeBy = function( groups, source ) {

		if( source === word('word/rests') )
			return word( 'msg/made-rests', groups );

		return source === word('word/changed') ? word( 'msg/made-changed', groups ) : word( 'msg/made-of', groups, source );
	};

	// The name of a group as the list has it, before any theme is open
	const groupLabelOf = function( group ) {

		const known = S.list.groups.find( function( candidate ) { return candidate.key === group } );

		return group === 'page' ? word('word/page') : ( known === undefined ? group : localized( known.label ) );
	};

	/**
	 *	The picture of a theme on its card: the start page as the theme draws it, small. Nothing is asked for until the card is on screen; then the API
	 *	makes the page a draft of its own, which is no preview of the person's own, and the frame is given its address. A picture is not a control: it
	 *	takes no focus, says nothing to a screen reader and takes no click (see the stylesheet)
	 *
	 *	@param		{Object}		theme				A theme of the list
	 *
	 *	@return		{Element}
	 */
	const thumbOf = function( theme ) {

		const box = el( 'div', 'themes-thumb' );

		box.setAttribute( 'aria-hidden', 'true' );
		box.dataset.thumb = theme.key;
		box.dataset.seen = theme.kind === 'own' ? theme.stamp : theme.version;

		if( S.looking !== null && S.listing === true )
			S.looking.observe( box );

		return box;
	};

	// The frame of a thumbnail, once there is an address for it
	const thumbFrame = function( box, query ) {

		const frame = el( 'iframe', 'themes-thumb-frame' );
		const dir = typeof Nino.dir === 'string' ? Nino.dir : '';

		frame.setAttribute( 'loading', 'lazy' );
		frame.setAttribute( 'tabindex', '-1' );
		frame.setAttribute( 'aria-hidden', 'true' );
		frame.setAttribute( 'src', dir+ homeOf()+ '?'+ query );
		box.appendChild( frame );
		Nino.adminUi.scaleFrame( frame, box, THUMB.width, THUMB.height );
	};

	// The pictures of the list are the list's: where the screen of a theme or of another view is shown they are taken away - thirty pages are not kept
	// loaded for a list that is not on screen - and no box is watched, so that a theme that is opened by its address asks for none; where the list
	// comes back its boxes are watched, and it draws what is on screen
	const thumbsAway = function() {

		const mount = dc.getElementById('themes-list');

		if( mount === null )
			return;

		Array.from( mount.querySelectorAll('.themes-thumb-frame') ).forEach( function( frame ) { frame.remove() } );

		if( S.looking !== null )
			Array.from( mount.querySelectorAll('.themes-thumb') ).forEach( function( box ) { S.looking.unobserve( box ) } );
	};

	const thumbsBack = function() {

		const mount = dc.getElementById('themes-list');

		if( mount !== null && S.looking !== null )
			Array.from( mount.querySelectorAll('.themes-thumb') ).forEach( function( box ) { S.looking.observe( box ) } );
	};

	// A card is on screen: its picture is asked for - once for as long as the answer holds, whatever is drawn in between
	const thumbAsk = function( box ) {

		const key = box.dataset.thumb+ '|'+ box.dataset.seen;
		const held = S.thumbs[key];

		if( box.querySelector('iframe') !== null )
			return;

		if( held !== undefined && Date.now() < held.until ) {
			thumbFrame( box, held.query );
			return;
		}

		Nino.admin.themes.call( 'thumb', { theme : box.dataset.thumb, token : held === undefined ? '' : held.token }, function( status, response ) {

			if( status !== 200 )
				return;

			S.thumbs[key] = { token : response.token, query : response.query, until : Date.now() + response.ttl * 1000 - GRACE };

			if( box.isConnected !== false && box.querySelector('iframe') === null )
				thumbFrame( box, response.query );
		} );
	};

	// --- a theme package that is chosen: checked and shown, then put in place; and a theme that was uploaded, taken away -----------------

	// The language the names of the package are asked for in: the one the workbench works in, where it has one
	const uploadLocale = function() {
		return typeof Nino.admin.workLocale === 'object' && Nino.admin.workLocale !== null && typeof Nino.admin.workLocale.current === 'string' ? Nino.admin.workLocale.current : '';
	};

	// A text in a field that is read and not changed - its value is text whatever it holds - behind a button that shows it: the licence, and the css the package brings
	const textToggle = function( holder, label, value, id ) {

		const text = el( 'textarea', 'nino-admin-code admin-hidden' );
		const toggle = Nino.adminUi.button( label, function() {

			const shown = text.classList.contains('admin-hidden') === true;

			text.classList.toggle( 'admin-hidden', shown === false );
			toggle.setAttribute( 'aria-expanded', shown === true ? 'true' : 'false' );
		}, { className : 'nino-admin-btn--small' } );

		text.readOnly = true;
		text.rows = 8;
		text.value = value;
		toggle.setAttribute( 'aria-expanded', 'false' );
		toggle.id = id;
		text.setAttribute( 'aria-labelledby', id );
		holder.appendChild( toggle );
		holder.appendChild( text );
	};

	// The keys of the texts of the website that frames read, as a list of text: the (?) says what that means
	const readsOf = function( holder, name, reads, side ) {

		const list = el( 'ul', 'themes-upload-reads' );

		// Each key with what the site says at it today, quietly beside it: the key is for the developer, the text is what a visitor reads
		reads.forEach( function( read ) {

			const item = el( 'li' );

			item.appendChild( el( 'code', '', read.key ) );
			item.appendChild( el( 'small', 'nino-admin-hint', ' '+ ( read.logo === true ? word('upload/reads-logo') : ( read.text === null ? word('upload/reads-none') : read.text ) ) ) );
			list.appendChild( item );
		} );

		const head = el( 'p', 'nino-admin-hint', word( 'upload/reads-'+ ( side === 'footer' ? 'footer' : 'header' ), name ) );

		head.appendChild( Nino.adminUi.fieldHelp( word('upload/reads-help'), { field : list, name : name } ) );
		holder.appendChild( head );
		holder.appendChild( list );
	};

	// Everything the package says of itself is set as text: a name, a description and a licence are the words of whoever made it
	const previewOf = function( theme, pick ) {

		const holder = el( 'div', 'themes-upload' );
		const say = function( text, className ) {

			const line = el( 'p', className ?? 'nino-admin-hint', text );

			holder.appendChild( line );

			return line;
		};

		if( theme.picture !== '' ) {

			const picture = el( 'img', 'themes-upload-picture' );

			picture.alt = word('upload/picture');
			picture.width = 192;
			picture.src = theme.picture;
			holder.appendChild( picture );
		}

		// The name and the version first, set in a strong text
		const pack = say( '', 'themes-upload-pack' );

		pack.appendChild( el( 'strong', '', word( 'upload/pack', theme.name, theme.version ) ) );
		say( word( 'upload/key', theme.key ) );

		if( theme.description !== '' )
			say( theme.description );

		say( word( 'upload/facts', theme.parts.length, theme.blocks.length, theme.frames ) );

		// The css the package brings: how long it is, and the text of it behind a button, as the licence is
		if( theme.css.lines > 0 ) {

			say( theme.css.lines === 1 ? word('upload/css-one') : word( 'upload/css', theme.css.lines ) );

			if( theme.css.text !== '' )
				textToggle( holder, word('upload/css-show'), theme.css.text, 'themes-upload-css-toggle' );
		}

		theme.parts.filter( function( part ) { return part.ok === false } ).forEach( function( part ) {
			say( word( 'upload/part-rests', groupLabelOf( part.group ), reasonText( part.why ) ), 'nino-admin-hint themes-upload-warn' );
		} );

		// What the kernel does with each block of the package, as it asked: it comes into the library, or another origin has the key and the block stays outside
		theme.blocks.forEach( function( block ) {

			if( block.state === 'in' )
				say( word( 'upload/block-in', block.name ) );
			else if( block.state === 'out' )
				say( word( 'upload/block-out', block.name, block.origin ), 'nino-admin-hint themes-upload-warn' );

			if( block.reads.length > 0 )
				readsOf( holder, block.name, block.reads, block.side );
		} );

		// What stands in the way of the write, in the words of the refusal the write would answer with
		theme.refused.forEach( function( why ) {
			say( Nino.adminUi.api.errorText( 409, { code : 'themes_upload_'+ why.code, params : why.params }, '/_admin/themes/error/upload' ), 'nino-admin-error themes-upload-refused' );
		} );

		if( theme.fonts.length > 0 )
			say( word( 'upload/fonts', theme.fonts.join(', ') ), 'nino-admin-hint themes-upload-warn' );

		if( theme.installed !== null ) {

			const there = theme.installed;

			if( there.origin === 'uploaded' )
				say( word( 'upload/there', there.version ), 'nino-admin-hint themes-upload-warn' );

			// The theme the website shows is replaced by the button that applies it as well: there is no box to tick
			if( there.replace === true && pick.shown !== true ) {

				const tick = Nino.adminUi.checkField( { key : 'replace', label : word('upload/replace'), checked : false, className : 'nino-admin-field themes-upload-replace', onChange : function( on ) {
					pick.replace = on;
					pick.ask.textContent = '';
				} } );

				pick.box = tick.querySelector('input');
				pick.ask = el( 'p', 'nino-admin-error themes-upload-ask' );
				holder.appendChild( tick );
				holder.appendChild( pick.ask );
			}
		}

		if( theme.licence !== '' )
			textToggle( holder, word('upload/licence'), theme.licence, 'themes-upload-licence-toggle' );

		return holder;
	};

	// The two answers that say another request holds the themes or the packages while a package is put in place: the server keeps the bytes it holds for the package then, so
	// the same step can be sent once more
	const isBusy = function( status, response ) {
		return response !== null && typeof response === 'object' && ( ( status === 409 && response.code === 'themes_upload_busy' ) || ( status === 400 && response.code === 'themes_upload_package_busy' ) );
	};

	// The button beside the sentence of a refusal that says busy: the line of the list holds one, and the step it sends is the last one that was refused
	const retry = { button : null, text : null, step : null, sending : false };

	// The sentence of the refusal in the line of the list, with the button that sends the refused step once more and the focus on the button. A second refusal in a row changes
	// the sentence and leaves the button where it is
	const sayRetry = function( sentence, step ) {

		const line = dc.getElementById('themes-say');

		if( line === null )
			return;

		retry.sending = false;
		retry.step = step;

		if( retry.button === null || line.contains( retry.button ) === false ) {

			retry.text = el( 'span', 'themes-say-text', '' );
			retry.button = Nino.adminUi.button( word('upload/retry'), function() {

				// One request at a time: the button stays until the answer says what became of the step
				if( retry.sending === true )
					return;

				retry.sending = true;
				retry.step();
			}, { kind : 'secondary', small : true, className : 'themes-say-retry' } );
			line.textContent = '';
			line.appendChild( retry.text );
			line.appendChild( retry.button );
		}

		retry.text.textContent = sentence;
		retry.button.focus();
	};

	// The button and the sentence beside it are taken out of the line of the list
	const dropRetry = function() {

		if( retry.button !== null ) {
			retry.button.remove();
			retry.text.remove();
		}

		retry.sending = false;
		retry.button = null;
	};

	// The line of the list says the sentence of another answer: the button goes with the sentence it stood beside, and the focus it had goes to the button that chooses a package
	const sayPlain = function( sentence ) {

		const held = retry.button !== null && dc.activeElement === retry.button;

		dropRetry();
		Nino.admin.themes.say( sentence );

		if( held === true )
			land( dc.getElementById('themes-upload'), null );
	};

	/**
	 *	One step of the upload that writes - install, replace - sent with the key of the bytes the server holds. Where the server says that another request holds the themes or the
	 *	packages, the sentence stands in the line of the list with the button that sends the same step once more, with the same key and no file chosen; any other answer takes the
	 *	button away
	 *
	 *	@param		{Object}			payload			What upload takes: the key, replace and the language
	 *	@param		{Function}		done				Called with the answer of the server where the step is done
	 *
	 *	@return		{void}
	 */
	const sendUpload = function( payload, done ) {

		Nino.admin.themes.call( 'upload', payload, function( status, response ) {

			// The sentence of a refusal goes with its button; a sentence of anything else that stands in the line is left as it is
			if( status === 200 ) {
				dropRetry();
				done( response );
				return;
			}

			const sentence = Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/upload' );

			if( isBusy( status, response ) === true )
				sayRetry( sentence, function() { sendUpload( payload, done ) } );
			else
				sayPlain( sentence );
		} );
	};

	// What was installed, and what the kernel left out or let rest; a font the theme names that the project has not, with the way to the tab of the fonts
	const askUploadDone = function( done, theme, opener, applied, why ) {

		const holder = el( 'div', 'themes-upload' );
		const choices = [ { value : 'close', label : word('upload/close'), kind : theme.fonts.length > 0 ? 'secondary' : 'primary' } ];

		holder.appendChild( el( 'p', '', done.replaced === true ? ( applied === undefined ? word( 'upload/done-replaced', done.name, done.version ) : ( applied === true ? word( 'upload/done-applied', done.name, done.version ) : ( why === 'changed' ? word( 'upload/done-not-applied-changed', done.name, done.version ) : ( S.active !== null && S.active.differs === true ? word( 'upload/done-not-applied', done.name, done.version ) : word( 'upload/done-not-applied-same', done.name, done.version ) ) ) ) ) : word( 'upload/done', done.name, done.version ) ) );
		holder.appendChild( el( 'p', 'nino-admin-hint', word( 'upload/blocks-in', done.blocks.length ) ) );

		done.parts.forEach( function( part ) {
			holder.appendChild( el( 'p', 'nino-admin-hint themes-upload-warn', word( 'upload/part-rests', groupLabelOf( part.group ), reasonText( part.why ) ) ) );
		} );

		done.left.forEach( function( block ) {
			holder.appendChild( el( 'p', 'nino-admin-hint themes-upload-warn', block.origin !== '' ? word( 'upload/block-out', block.name, block.origin ) : word( 'upload/block-rejected', block.name ) ) );
		} );

		if( theme.fonts.length > 0 ) {
			holder.appendChild( el( 'p', 'nino-admin-hint themes-upload-warn', word( 'upload/fonts', theme.fonts.join(', ') ) ) );
			choices.push( { value : 'fonts', label : word('upload/fonts-link'), kind : 'primary' } );
		}

		Nino.adminUi.choiceDialog( {
			title		: word('upload/done-title'),
			content	: holder,
			opener	: opener,
			choices	: choices,
			onChoose	: function( value ) {

				// The tab of the fonts is a button of the strip of the pane: the shell moves to it as it does for a click
				if( value === 'fonts' ) {

					const tab = dc.getElementById('admin-tabbutton-themes-fonts');

					if( tab !== null ) {
						tab.click();
						tab.focus();
					}

					return;
				}

				land( dc.getElementById('themes-list').querySelector( '[data-edit="'+ done.key+ '"]' ), opener );
			},
		} );
	};

	// The package as it was shown, copied as an own theme under its name or - where that name is taken, or is none an own theme may have - under the one that is asked for
	const copyUploaded = function( preview, theme, opener ) {

		const about = { title : word('upload/own-title'), message : word('upload/own-note') };
		const cancelled = function() {
			Nino.admin.themes.call( 'upload-drop', { id : preview.id }, function() {} );
			land( opener, null );
		};

		const send = function( name ) {

			Nino.admin.themes.call( 'upload-own', { id : preview.id, name : name, locale : uploadLocale() }, function( status, response ) {

				if( status === 200 ) {

					refreshList( function() {
						Nino.admin.themes.say( word( 'msg/imported', themeName( response.theme ) ) );

						// The list was drawn again: the card of the copy is a new one, and its link is where the focus goes
						land( dc.getElementById('themes-list').querySelector( '[data-edit="'+ response.theme+ '"]' ), null );
					} );

					return;
				}

				if( ( status === 400 || status === 409 ) && response !== null && typeof response === 'object' && response.field === 'name' ) {

					askName( name !== '' ? name : localized( theme.name ), Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/upload' ), function( again ) {
						if( again === null )
							cancelled();
						else
							send( again );
					}, about, opener );

					return;
				}

				Nino.admin.themes.say( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/upload' ) );
			} );
		};

		send('');
	};

	/**
	 *	The package of the theme the website shows, put in place over the one that is there and applied: one question that says both what the website shows and what the
	 *	last state becomes, then the two actions of the panel one after the other. Where the second does not happen - the question of the brand is left, the apply is refused -
	 *	the folder is the new version and the card offers to apply it once more, and the dialog says so
	 *
	 *	@param		{Object}			preview			What upload-check answered
	 *	@param		{Object}			theme				The theme of the package
	 *	@param		{Element}			opener
	 *
	 *	@return		{void}
	 */
	const replaceAndApply = function( preview, theme, opener ) {

		const name = themeName( theme.key );

		// The state that becomes the last state is the copy the website shows, whose version is not the one of the folder where the folder differs from it
		const shownVersion = S.current !== null && S.current !== undefined && typeof S.current.version === 'string' ? S.current.version : '';

		// The stamp of the state is the digest of every file of the state - the copy of the theme the website shows, the brand, which theme it is -, so it says whether the
		// website still shows the very state the question named
		const askedState = S.state;

		Nino.adminUi.confirm( 'big', {
			title		: word( 'confirm/replace-apply-title', name ),
			message	: [ word( 'confirm/replace-apply', theme.version, theme.name ), replacesLast( true ), shownVersion === '' ? word( 'confirm/replace-apply-back-plain', name ) : word( 'confirm/replace-apply-back', shownVersion, name ) ].filter( function( part ) { return part !== '' } ).join(' '),
			yes			: word('upload/submit-apply'),
			no			: Nino.content.getText('/_admin/common/label/cancel'),
			opener	: opener,
			onChoose	: function( ok ) {

				if( ok !== true ) {
					Nino.admin.themes.call( 'upload-drop', { id : preview.id }, function() {} );
					land( opener, null );
					return;
				}

				// The chain is sent from its first step where the themes are busy: the question was answered, and what it named is held to the state it was asked on
				sendUpload( { id : preview.id, replace : true, locale : uploadLocale() }, function( response ) {

					refreshList( function() {

						// What the question said holds only while the website shows what it named: another window may have applied something since the list was read
						if( S.state !== askedState ) {
							askUploadDone( response.installed, theme, opener, false, 'changed' );
							return;
						}

						applyKey( theme.key, themeName( theme.key ), opener, function( applied ) { askUploadDone( response.installed, theme, opener, applied === true ) }, undefined, false, true );
					} );
				} );
			},
		} );
	};

	// The package as it was shown: put in place on Install, let go of on anything else
	const askUploadPreview = function( preview, opener ) {

		const theme = preview.theme;
		const replacing = theme.installed !== null && theme.installed.replace === true;

		// The theme the website shows: the package replaces it and is applied in one go, with one question
		const shown = replacing === true && S.active !== null && S.active.theme === theme.key;
		const pick = { replace : shown, shown : shown, box : null, ask : null };
		const choices = [ { value : 'cancel', label : theme.canInstall === true ? Nino.adminUi.text('/_admin/common/label/cancel') : word('upload/close'), kind : theme.canInstall === true ? 'secondary' : 'primary' } ];

		// A package is copied as an own theme where it may not be installed as well - the key of the own theme is its own - and nothing is installed or put on the website by it
		choices.push( { value : 'own', label : word('upload/own'), kind : 'secondary' } );

		// Where the package may not be put in, there is nothing more to press: the preview says why
		if( theme.canInstall === true )
			choices.push( { value : 'install', label : shown === true ? word('upload/submit-apply') : ( replacing === true ? word('upload/submit-replace') : word('upload/submit') ), kind : 'primary' } );

		Nino.adminUi.choiceDialog( {
			title		: word('upload/preview-title'),
			content	: previewOf( theme, pick ),
			size		: 'form',
			opener	: opener,
			choices	: choices,
			guard		: function( value ) {

				// A theme that was uploaded is replaced only on the person's word: the line at the box says so, and the focus is on the box
				if( value === 'install' && replacing === true && pick.replace !== true ) {

					pick.ask.textContent = word('upload/replace-ask');
					pick.box.focus();

					return false;
				}

				return true;
			},
			onChoose	: function( value ) {

				if( value === 'own' ) {
					copyUploaded( preview, theme, opener );
					return;
				}

				// A preview that is left lets go of the bytes that are held for it
				if( value !== 'install' ) {
					Nino.admin.themes.call( 'upload-drop', { id : preview.id }, function() {} );
					return;
				}

				if( shown === true ) {
					replaceAndApply( preview, theme, opener );
					return;
				}

				sendUpload( { id : preview.id, replace : pick.replace === true, locale : uploadLocale() }, function( response ) {
					refreshList( function() { askUploadDone( response.installed, theme, opener ) } );
				} );
			},
		} );
	};

	// The file is chosen in a dialog and read by the server, which answers what is in it and holds the bytes; nothing is written before Install
	const askUpload = function( opener ) {

		const holder = el( 'div', 'themes-upload' );
		const bytes = S.list !== null && S.list.package !== undefined ? S.list.package.bytes : 0;
		const file = Nino.adminUi.fileField( { key : 'file', label : word('upload/file'), accept : '.gz,.tgz,application/gzip', maxBytes : bytes, note : word( 'upload/limits', Math.round( bytes / 1048576 )+ ' MiB' ), button : word('upload/file-button') } );
		let preview = null;

		holder.appendChild( el( 'p', '', word('upload/note') ) );
		holder.appendChild( file.el );

		Nino.adminUi.choiceDialog( {
			title		: word('upload/title'),
			content	: holder,
			size		: 'form',
			focus		: file.button,
			opener	: opener,
			choices	: [ { value : 'cancel', label : Nino.adminUi.text('/_admin/common/label/cancel'), kind : 'secondary' }, { value : 'check', label : word('upload/check'), kind : 'primary' } ],
			guard		: function( value, handle ) {

				if( value !== 'check' || preview !== null )
					return true;

				const chosen = file.value();

				if( chosen === null ) {
					file.error( word('upload/no-file') );
					return false;
				}

				handle.buttons.check.disabled = true;
				file.clearError();

				Nino.admin.themes.call( 'upload-check', { locale : uploadLocale() }, function( status, response ) {

					handle.buttons.check.disabled = false;

					if( status !== 200 ) {
						file.error( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/upload' ) );
						return;
					}

					// The server holds the bytes of this package and none of the one a refusal was about: the button of that refusal goes with its sentence
					dropRetry();
					preview = response;
					handle.close( 'check' );
				}, { file : chosen } );

				return false;
			},
			onChoose	: function( value ) {

				if( value === 'check' && preview !== null )
					askUploadPreview( preview, opener );
			},
		} );
	};

	// A theme that was uploaded here is taken away - asked as the thing it is, and refused by the server where the website shows it or an own theme takes parts from it
	const removeUploaded = function( theme, opener ) {

		const name = localized( theme.name );

		Nino.adminUi.confirm( 'destructive', {
			title		: word( 'confirm/remove-title', name ),
			message	: word('confirm/remove'),
			yes			: word('label/remove'),
			no			: Nino.content.getText('/_admin/common/label/cancel'),
			kind		: 'danger',
			visitors	: false,
			opener	: opener,
			onChoose	: function( ok ) {

				if( ok !== true )
					return;

				Nino.admin.themes.call( 'remove', { theme : theme.key }, function( status, response ) {

					if( status !== 200 ) {
						Nino.admin.themes.say( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/remove' ) );
						return;
					}

					refreshList( function() {

						Nino.admin.themes.say( word( 'msg/removed', name ) );

						// The card is gone, and so is the button that was pressed: the focus is on the button that chooses a package
						land( dc.getElementById('themes-upload'), null );
					} );
				} );
			},
		} );
	};

	// An own theme is deleted from the list: asked as a thing that cannot be taken back, and it changes nothing the website shows; the stamp is the one the list was read with
	const deleteOwn = function( theme, opener ) {

		const name = localized( theme.name );

		Nino.adminUi.confirm( 'destructive', {
			title		: word( 'confirm/delete-title', name ),
			message	: word('confirm/delete'),
			yes			: word('label/delete'),
			no			: Nino.content.getText('/_admin/common/label/cancel'),
			kind		: 'danger',
			visitors	: false,
			opener	: opener,
			onChoose	: function( ok ) {

				if( ok !== true )
					return;

				Nino.admin.themes.call( 'delete', { theme : theme.key, base : theme.stamp ?? '' }, function( status, response ) {

					if( status !== 200 ) {
						Nino.admin.themes.say( Nino.adminUi.api.errorText( status, response, '/_admin/themes/error/save' ) );
						return;
					}

					settle( response );
					refreshList( function() {
						Nino.admin.themes.say( word( 'msg/deleted', name ) );

						// The card is gone, and so is the button that was pressed: the focus is on the button that chooses a package
						land( dc.getElementById('themes-upload'), null );
					} );
				} );
			},
		} );
	};

	const cardOf = function( theme ) {

		const card = el( 'article', 'nino-admin-card themes-card' );
		const head = el( 'div', 'themes-card-head' );
		const resting = theme.kind === 'theme' ? Object.keys( theme.parts ).filter( function( group ) { return theme.parts[group].ok === false } ) : [];

		card.dataset.theme = theme.key;

		// The theme that the website shows is the card that says so, not only a badge
		if( theme.active === true )
			card.dataset.active = 'true';

		card.appendChild( thumbOf( theme ) );

		// The whole card is the way to the editor: ONE link, named by the theme, whose area is stretched over the card by the stylesheet; the buttons of the card stand over it
		const title = el( 'h3', 'themes-card-title' );
		const link = el( 'a', 'themes-card-link' );
		const name = el( 'span', 'themes-card-name', localized( theme.name ) );

		link.href = Nino.admin.router.href( 'themes', [ theme.key ] );
		link.dataset.edit = theme.key;
		link.addEventListener( 'click', function( event ) {
			event.preventDefault();
			Nino.admin.themes.go( [ theme.key ], {} );
		} );

		// A name that is longer than the room it has is cut with an ellipsis; the whole of it is the title of the name, and the text of it is whole for a screen reader
		name.title = localized( theme.name );
		link.appendChild( name );
		title.appendChild( link );

		// The version is a number behind the name, quieter than it; an own theme has none
		if( theme.kind === 'theme' && typeof theme.version === 'string' && theme.version !== '' )
			title.appendChild( el( 'span', 'themes-card-version', theme.version ) );

		head.appendChild( title );

		// What the card is - shown on the website, where it comes from, what rests in it - on the height of the title, at the right
		const badges = el( 'span', 'themes-card-badges' );
		// A badge says its word short and has the whole of it as its title
		const chip = function( text, state, whole ) {
			const badge = el( 'span', 'nino-admin-badge', text );
			badge.dataset.state = state;
			badge.title = whole;
			badges.appendChild( badge );
		};

		if( theme.active === true )
			chip( word('chip/active'), 'ok', word('chip/title/active') );

		if( theme.kind === 'own' )
			chip( word('chip/own'), 'muted', word('chip/title/own') );
		else if( theme.origin !== undefined && theme.origin !== '' )
			chip( word( 'chip/'+ theme.origin ), 'muted', word( 'chip/title/'+ theme.origin ) );

		if( resting.length > 0 )
			chip( word( 'chip/rests', resting.length ), 'warn', word( 'chip/rests', resting.length ) );

		head.appendChild( badges );
		card.appendChild( head );

		// What an own theme is made of is the one line the card has of its own; a theme of a package has no description on the card
		if( theme.kind === 'own' ) {

			const about = el( 'p', 'nino-admin-hint themes-clamp', madeOf( theme ) );

			about.title = about.textContent;
			card.appendChild( about );
		}

		// A part that rests is told once, the first, and the chip counts the others: all of them are in the title
		if( resting.length > 0 ) {

			const note = el( 'p', 'nino-admin-hint themes-rests themes-clamp', word( 'msg/card-rests', groupLabelOf( resting[0] ), reasonText( theme.parts[resting[0]].why ) ) );

			note.title = resting.map( function( group ) { return word( 'msg/card-rests', groupLabelOf( group ), reasonText( theme.parts[group].why ) ) } ).join('\n');
			card.appendChild( note );
		}

		// What the folder of the theme carries of blocks, and - for whoever may put blocks into the project - the way to take them
		if( theme.blocks > 0 ) {

			// The whole card is one link: what has to be pressed on its own stands in a row of the card that stands over it, as the buttons of the card do
			const carries = el( 'div', 'nino-admin-actions themes-card-blocks' );

			carries.appendChild( el( 'span', 'nino-admin-hint', word( 'msg/blocks-in', theme.blocks ) ) );

			if( S.list.blocksTake === true ) {

				const take = Nino.adminUi.button( word('label/blocks-take'), function() { takeBlocks( theme.key, take ) }, { className : 'nino-admin-btn--small' } );

				take.dataset.blocks = theme.key;
				carries.appendChild( take );
			}

			card.appendChild( carries );
		}

		// The css of the theme that is not used, and why: the theme is used without it
		if( theme.kind === 'theme' && theme.css !== undefined && theme.css.why !== null && theme.css.why !== undefined ) {

			const refused = el( 'p', 'nino-admin-hint themes-rests themes-clamp', word( 'msg/card-css', reasonText( theme.css.why ) ) );

			refused.title = refused.textContent;
			card.appendChild( refused );
		}

		// The texts of the website that the frames of the theme read, quietly: a button that shows them, as text
		if( theme.kind === 'theme' && Array.isArray( theme.frames ) === true && theme.frames.length > 0 ) {

			const reads = el( 'div', 'themes-card-reads admin-hidden' );
			const toggle = Nino.adminUi.button( word('card/reads'), function() {

				const shown = reads.classList.contains('admin-hidden') === true;

				reads.classList.toggle( 'admin-hidden', shown === false );
				toggle.setAttribute( 'aria-expanded', shown === true ? 'true' : 'false' );
			}, { className : 'nino-admin-btn--small' } );

			toggle.setAttribute( 'aria-expanded', 'false' );
			toggle.dataset.reads = theme.key;

			theme.frames.forEach( function( frame ) { readsOf( reads, localized( frame.name ), frame.reads, frame.side ) } );
			card.appendChild( toggle );
			card.appendChild( reads );
		}

		// Apply is a button with its word; editing, duplicating and deleting or removing are icons - editing named by its word, the others by the theme they are about
		const actions = el( 'div', 'nino-admin-actions themes-card-actions' );

		const differs = theme.active === true && S.active !== null && S.active.differs === true;

		if( differs === true ) {

			const note = el( 'p', 'nino-admin-hint themes-rests themes-clamp', word('msg/card-differs') );

			note.title = note.textContent;
			card.insertBefore( note, head.nextSibling );
		}

		if( theme.active !== true || differs === true ) {
			const use = Nino.adminUi.button( differs === true ? word('card/apply-folder') : word('card/apply'), function() {
				applyKey( theme.key, localized( theme.name ), use, function( ok ) {
					if( ok !== true )
						return;

					Nino.admin.themes.say( word( 'msg/applied', localized( theme.name ) ) );

					// The list was drawn again: the card of the theme that was applied is a new one, and the link of the card is where the focus goes
					land( dc.getElementById('themes-list').querySelector( '[data-edit="'+ theme.key+ '"]' ), null );
				}, theme.stamp, differs );
			}, { className : 'nino-admin-btn--small' } );
			use.dataset.apply = theme.key;
			actions.appendChild( use );
		}

		const icons = el( 'span', 'themes-card-icons' );
		const edit = Nino.adminUi.iconButton( 'pencil', word('card/edit'), function() { Nino.admin.themes.go( [ theme.key ], {} ) }, { small : true } );

		edit.dataset.editbutton = theme.key;
		icons.appendChild( edit );

		const copy = Nino.adminUi.iconButton( 'copy', word( 'card/duplicate-of', localized( theme.name ) ), function() {
			duplicate( { key : theme.key, name : localized( theme.name ), stamp : function() { return theme.stamp ?? '' } }, copy, function( response ) {
				refreshList( function() {
					Nino.admin.themes.say( word( 'msg/duplicated', themeName( response.theme ) ) );

					// The list was drawn again: the card of the copy is a new one, and its link is where the focus goes
					land( dc.getElementById('themes-list').querySelector( '[data-edit="'+ response.theme+ '"]' ), null );
				} );
			} );
		}, { small : true } );

		copy.dataset.duplicate = theme.key;
		icons.appendChild( copy );

		// An own theme is deleted - the theme of the website is not, and has no button for it; a theme that was uploaded here is removed
		if( theme.kind === 'own' && theme.active !== true ) {

			const gone = Nino.adminUi.iconButton( 'trash-2', word( 'card/delete-of', localized( theme.name ) ), function() { deleteOwn( theme, gone ) }, { small : true, danger : true } );

			gone.dataset.delete = theme.key;
			icons.appendChild( gone );
		}

		if( theme.kind === 'theme' && theme.origin === 'uploaded' ) {

			const away = Nino.adminUi.iconButton( 'trash-2', word( 'card/remove-of', localized( theme.name ) ), function() { removeUploaded( theme, away ) }, { small : true, danger : true } );

			away.dataset.remove = theme.key;
			icons.appendChild( away );
		}

		actions.appendChild( icons );
		card.appendChild( actions );

		return card;
	};

	// Where a theme comes from, as the filter tells it: the own ones, and the origin of a package
	const originOf = function( theme ) {
		return theme.kind === 'own' ? 'own' : ( typeof theme.origin === 'string' ? theme.origin : '' );
	};

	// The choice of the origin is kept in the browser - a convenience of the viewer: where the storage is not there or refuses, it is kept for as long as the page lives
	const KEPT = 'nino-themes-from';
	const keptFrom = function( value ) {

		try {
			if( value === undefined ) {
				const stored = wn.localStorage.getItem( KEPT );

				return typeof stored === 'string' && /^[a-z0-9_-]{1,64}$/i.test( stored ) === true ? stored : 'all';
			}

			wn.localStorage.setItem( KEPT, value );
		}
		catch( error ) {
			return value === undefined ? S.from : value;
		}

		return value;
	};

	// The address of the list: the choice of the origin when it is not the first one - the word @own - and nothing for all themes
	const listParts = function() {
		return S.from === 'all' ? [] : [ Nino.admin.router.word( S.from ) ];
	};

	// The list: the themes that come with a package, then the own ones, and what the website shows
	const render = function( data ) {

		S.list = data;
		S.active = data.active;
		S.canRestore = data.canRestore === true;
		S.last = data.last ?? null;
		S.current = data.current ?? null;
		S.state = typeof data.state === 'string' ? data.state : S.state;

		const mount = dc.getElementById('themes-list');
		const wrap = el( 'div', 'themes-cards' );
		const packaged = data.themes.filter( function( theme ) { return theme.kind === 'theme' } );
		const own = data.themes.filter( function( theme ) { return theme.kind === 'own' } );
		const sorted = function( list ) {
			return list.slice().sort( function( a, b ) { return localized( a.name ).localeCompare( localized( b.name ) ) } );
		};

		mount.innerHTML = '';

		// The cards that are on screen ask for their picture; the ones of the list that was drawn before are no cards any more
		if( S.looking !== null )
			S.looking.disconnect();

		S.listing = here().panel !== 'themes' || here().parts.length === 0;
		S.looking = new wn.IntersectionObserver( function( entries ) {
			entries.forEach( function( entry ) {
				if( entry.isIntersecting === true ) {
					S.looking.unobserve( entry.target );
					thumbAsk( entry.target );
				}
			} );
		}, { rootMargin : '120px' } );

		const say = el( 'p', 'nino-admin-hint themes-say' );

		say.setAttribute( 'role', 'status' );
		say.id = 'themes-say';
		mount.appendChild( say );

		// What narrows the list stands over it: the origin of the themes - only the origins this site has themes of - at the left of the search, and the (?) with what the list is
		const origins = [ 'all', 'own', 'uploaded', 'catalogue', 'shipped', 'project' ].filter( function( origin ) {
			return origin === 'all' || data.themes.some( function( theme ) { return originOf( theme ) === origin } );
		} );

		if( origins.indexOf( S.from ) === -1 )
			S.from = 'all';

		if( data.themes.length > 0 ) {

			// The options of the choice are one list, drawn by the bar of the workbench where it has a select of its own, else by a select field put in front of the search
			const filter = { label : word('list/filter'), options : origins.map( function( origin ) { return { value : origin, label : word( 'list/from/'+ origin ) } } ), value : S.from, onChange : function( value ) {
				S.from = value;
				keptFrom( value );
				Nino.admin.router.set( 'themes', listParts() );
				S.applyFilter();
			} };
			const search = { value : S.find, label : word('list/search'), placeholder : word('list/search'), id : 'themes-search', onInput : function( value ) {
				S.find = value;
				S.applyFilter();
			} };
			const help = Nino.adminUi.fieldHelp( data.active === null ? word('hint/list-none') : word('hint/list'), { name : word('help/list-name') } );
			const drawn = Nino.adminUi.filterBar( { filter : filter, search : search, items : [ help ] } );

			if( drawn.select !== undefined && drawn.select !== null ) {

				drawn.select.dataset.key = 'themes-from';
				drawn.select.classList.add('themes-from');
			}
			else {

				const choice = Nino.adminUi.selectField( { key : 'themes-from', label : filter.label, options : filter.options, value : filter.value, onChange : filter.onChange } );

				// The name of the choice is for a screen reader: the choice stands at the left of the search with no caption over it
				choice.classList.add('themes-from');
				choice.querySelectorAll( ':scope > span' ).forEach( function( caption ) { caption.classList.add('nino-admin-sr-only') } );
				drawn.el.insertBefore( choice, drawn.el.firstChild );
			}

			mount.appendChild( drawn.el );
		}

		if( data.foreign === true )
			mount.appendChild( Nino.adminUi.notice( word( data.unreadable === true ? 'msg/unreadable' : 'msg/foreign' ) ) );

		if( data.active !== null && data.active.stale === true )
			mount.appendChild( Nino.adminUi.notice( data.active.fonts === true ? word('msg/stale-fonts') : word('msg/stale') ) );

		// The theme the website shows is the first card
		const first = function( list ) {
			return list.slice().sort( function( a, b ) { return ( b.active === true ? 1 : 0 ) - ( a.active === true ? 1 : 0 ) } );
		};

		const listed = first( sorted( packaged ).concat( sorted( own ) ) );

		listed.forEach( function( theme ) { wrap.appendChild( cardOf( theme ) ) } );

		if( data.themes.length === 0 )
			mount.appendChild( Nino.adminUi.emptyState( word('msg/none') ) );

		mount.appendChild( wrap );

		// The cards are drawn once and shown or hidden by the choice and the search, so that the pictures stay; no card that fits is a quiet sentence
		const nothing = Nino.adminUi.emptyState( word('list/none') );

		nothing.classList.add('themes-nothing');
		mount.appendChild( nothing );

		S.applyFilter = function() {

			const needle = S.find.trim().toLowerCase();
			let shown = 0;

			Array.from( wrap.children ).forEach( function( card, at ) {

				const theme = listed[at];
				const fits = ( S.from === 'all' || originOf( theme ) === S.from ) && ( needle === '' || localized( theme.name ).toLowerCase().indexOf( needle ) !== -1 );

				card.hidden = fits === false;
				shown += fits === true ? 1 : 0;
			} );

			nothing.hidden = shown > 0 || data.themes.length === 0;
		};

		S.applyFilter();

		data.rejected.forEach( function( rejected ) {
			mount.appendChild( Nino.adminUi.hint( word( 'msg/rejected', rejected.folder, reasonText( rejected.why ) ), 'error' ) );
		} );

		// What the list has to do - the theme package that is chosen - stands in the bar at the foot, as the lists of the other panels have theirs
		const upload = Nino.adminUi.button( word('label/upload'), function() { askUpload( upload ) }, { kind : 'primary', id : 'themes-upload' } );

		mount.appendChild( Nino.adminUi.actionBar( { list : true, primary : upload } ).el );

	};

	// --- the panel --------------------------------------------------------------------------------------------

	Nino.admin.themes = Nino.adminUi.panel( {
		uri		: 'themes',
		mount	: 'themes-list',
		render	: render,
		onError	: function() { Nino.adminUi.showLevel( 'themes-list', { focus : false } ) },
	} );

	Object.assign( Nino.admin.themes, {

		// Where the focus goes when an action is done (see land()): the tab of the fonts, assets/admin-fonts.js, lands the same way
		land : land,

		// The fonts of public/fonts/ changed on the tab of the fonts: the settings of an open theme are drawn again from the list, the draft as it is
		redraw : function() {
			if( S.view !== null )
				draw( S.view.group );
		},

		// A line in the list: what was done
		say : function( text ) {
			const line = dc.getElementById('themes-say');
			if( line !== null )
				line.textContent = text;
		},

		/**
		 *	Move to another level of the panel: the address is written for the person's own move, and a draft that would be lost is asked about
		 *
		 *	@param		{Array}			parts				The address after #themes
		 *	@param		{Object}		options			What show() takes
		 *
		 *	@return		{void}
		 */
		go : function( parts, options ) {

			options = Object.assign( {}, options, { entry : true } );

			const leaves = S.ready === true && ( parts.length === 0 || parts[0] !== S.key );

			Nino.admin.dirty.guard( leaves === true ? [ 'themes' ] : [], function() {
				Nino.admin.router.go( 'themes', parts );
				Nino.admin.themes.follow( options );
			} );
		},

		/**
		 *	Show what the address names. A theme is opened when it is not the one that is open; leaving one with a draft asks first
		 *
		 *	@param		{Object}		[options]
		 *
		 *	@return		{void}
		 */
		follow : function( options ) {

			const parts = here().panel === 'themes' ? here().parts : [];

			// The list, with the choice of the origin the address names - or the one that was kept
			if( parts.length === 0 || Nino.admin.router.wordOf( parts, 0 ) !== '' ) {
				S.ready = false;
				S.view = null;
				S.from = parts.length === 0 ? keptFrom() : Nino.admin.router.wordOf( parts, 0 ).slice( 1 );

				if( S.list !== null && S.list.themes.some( function( theme ) { return originOf( theme ) === S.from } ) === false )
					S.from = 'all';

				dc.getElementById('themes-theme').innerHTML = '';
				Nino.admin.router.set( 'themes', listParts() );

				// The choice of an address that was followed is the choice on screen
				if( S.applyFilter !== null ) {
					const select = dc.getElementById('themes-list').querySelector('.themes-from select, select.themes-from');

					if( select !== null )
						select.value = S.from;

					S.applyFilter();
				}

				Nino.adminUi.showLevel( 'themes-list', { focus : options !== undefined && options.focus === false ? false : true } );
				thumbsBack();
				return;
			}

			if( parts[0] === S.key && S.ready === true ) {
				show( parts, options );
				return;
			}

			open( parts[0], function( ok ) {
				if( ok === true )
					show( parts, options );
				else
					Nino.adminUi.showLevel( 'themes-theme', { focus : false } );
			} );
		},

		showCurrent : function() {

			const at = here();

			// The address names another panel - a tab of the pane was chosen, and the shell has not written its own yet: what is on screen stays, and
			// the address says it, so that a reload shows the same level
			if( Nino.admin.themes.ready === true && at.panel !== 'themes' ) {
				Nino.admin.router.set( 'themes', S.ready === true ? S.at : [] );
				return;
			}

			// The first address of a page is no step of the history: nothing is given the focus when a page is loaded
			const first = Nino.admin.themes.ready === false;
			const proceed = function() { Nino.admin.themes.follow( { focus : false, history : first === false, entry : first === true } ) };

			if( Nino.admin.themes.ready === false ) {
				Nino.admin.themes.init( proceed );
				return;
			}

			const leaving = S.ready === true && ( at.parts.length === 0 || at.parts[0] !== S.key );

			Nino.admin.router.leave( [ 'themes' ], leaving, proceed, function() {
				Nino.admin.router.set( 'themes', S.ready === true ? S.at : [] );
			} );
		},
	} );

} )(window,document);

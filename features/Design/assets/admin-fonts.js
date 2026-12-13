/**
 *	Nino features
 *	Design						The tab "Fonts" of the panel Design (#design-fonts, see Modules\Design\Typefaces): the families that stand in
 *										public/fonts/ with their licence, the place the brand uses them and a button that deletes one, and the signed list
 *										of the repository - loaded when the button is pressed and never on its own - to install a family from.
 *
 *										The two settings of the repository, its address and its public key, are no part of this file: they are settings of
 *										the manifest, and their form is the tab "Settings" the workbench gives the pane. Where the repository cannot be
 *										asked, the tab says why and leads there.
 *
 *										Each half is a list of its own that scrolls in a region of its own, with its title - and for the repository the bar that loads, searches and
 *										filters - standing above it. The name of an installed family is set in the family itself: its files of public/fonts/ are handed to the page as
 *										a FontFace of a name of its own, which the website's faces and the workbench's do not share, and the system face stands in while they load.
 *
 *										A name of the list is shown in its own letters as a picture the server holds: the outline of the name, which the browser draws as an svg
 *										it builds itself (no font is fetched, no file loaded). The pictures are asked for by the page of the list that is shown, once for each family,
 *										and a family that has none stays a name in the face of the system.
 *
 *										Everything it shows is the answer of the API. A change - a load, an install, a delete - is one request, and what
 *										it answers is what the screen is drawn from, once more. The brand picks its font from the list of the fonts of the
 *										panel Design: an install or a delete hands the answer's list to it (Nino.admin.design.fonts()), so that the brand
 *										is offered what is in public/fonts/ at once.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// The mount of the tab, which the workbench renders from the registry
	const MOUNT = 'design-fonts-list';

	// How many families a page of the list shows
	const PAGE = 24;

	// How many names the server draws in one question (Repository::MAX_PREVIEW_SLUGS): a page of the list is asked for in as many questions as it takes
	const PREVIEWS = 12;

	// The namespace of an svg element, which createElementNS() needs and a page of html does not know
	const SVG = 'http://www.w3.org/2000/svg';

	// The categories of the list, in the order the select has them
	const CATEGORIES = [ 'sans', 'serif', 'display', 'handwriting', 'mono', 'other' ];

	// What the screen holds: the answer it is drawn from, the search and the page of the list, the licences that were asked for and which are open,
	// and which draw it is - of two requests for the screen the answer of the later one is drawn
	const F = {
		data		: null,
		query		: '',
		category	: 'all',
		page		: 0,
		licenses	: {},
		open		: {},
		run			: 0,
		// The faces handed to the page for the installed families: key => { stamp, faces }
		faces		: {},
		// The pictures of the names of the list, by slug: the outline, or null for a family that was asked for and has none. A slug that is not here was not asked for.
		// Without a prototype: a slug such as "constructor" would otherwise read as a picture that was answered
		previews	: Object.create( null ),
		// The list the pictures are of - when it was fetched, and whether it has pictures at all - and a count of the lists there were: the answer of a question
		// asked of an earlier list is of no use
		listed		: '',
		lists		: 0,
	};

	/**
	 *	A word of the view in the language of the interface: a fill /_admin/design/fonts/<key>
	 *
	 *	@param		{string}		key
	 *	@param		{...*}			params			What goes where the text has %s, %d or %n
	 *
	 *	@return		{string}
	 */
	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/design/fonts/'+ key ), ...params );
	};

	const el = function( tag, className, text ) {
		return Nino.adminUi.el( tag, className, text );
	};

	/**
	 *	One action of the API of the fonts
	 *
	 *	@param		{string}		action			'fonts', 'fonts-load', 'fonts-previews', 'fonts-install', 'fonts-remove' or 'fonts-license'
	 *	@param		{Object}		payload
	 *	@param		{Function}	done				( status, response )
	 *
	 *	@return		{void}
	 */
	const call = function( action, payload, done ) {
		Nino.adminUi.api.call( 'design/'+ action, payload, done );
	};

	/**
	 *	Where the focus goes when an action is done: what was pressed, where that is still there and can be operated, else the place that is
	 *	given - the name of the view, which takes the focus without being a stop of the Tab key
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

	// The language the page is in, as the tag of a browser says it, for a date and a number
	const lang = function() {
		return String( ( dc.documentElement && dc.documentElement.lang ) || '' ).replace( '_', '-' );
	};

	/**
	 *	The family a card names its title by: the folder, behind a prefix that no font of the website or of the workbench has
	 *
	 *	@param		{string}		key
	 *
	 *	@return		{string}
	 */
	const aliasOf = function( key ) {
		return 'nino-design-'+ key;
	};

	/**
	 *	The faces of the installed families, handed to the page from their folders in public/fonts/ - the files the website loads, from this origin - and the
	 *	faces of a family that is gone or has other files are taken out. A browser without the font API, or a face it cannot read, leaves the card in the face of the system
	 *
	 *	@param		{Array}		installed			The installed families of the answer
	 *
	 *	@return		{void}
	 */
	const offer = function( installed ) {

		const set = dc.fonts;

		if( set === undefined || set === null || typeof wn.FontFace !== 'function' )
			return;

		const keys = installed.map( function( font ) { return font.key } );

		Object.keys( F.faces ).forEach( function( key ) {

			if( keys.indexOf( key ) !== -1 )
				return;

			F.faces[key].faces.forEach( function( face ) { set.delete( face ) } );
			delete F.faces[key];
		} );

		installed.forEach( function( font ) {

			// What the folder holds, and which version it is: a family that was updated is read once more
			const stamp = font.version+ '|'+ JSON.stringify( font.faces );

			if( F.faces[font.key] !== undefined && F.faces[font.key].stamp === stamp )
				return;

			if( F.faces[font.key] !== undefined )
				F.faces[font.key].faces.forEach( function( face ) { set.delete( face ) } );

			F.faces[font.key] = { stamp : stamp, faces : font.faces.map( function( face ) {

				const made = new wn.FontFace( aliasOf( font.key ), 'url("'+ Nino.admin.publicUrl( '/fonts/'+ encodeURIComponent( font.key )+ '/'+ encodeURIComponent( face[2] ) )+ ( font.version !== '' ? '?v='+ encodeURIComponent( font.version ) : '' )+ '")', { weight : String( face[0] ), style : face[1], display : 'swap' } );

				// The page reads a file when a text is set in the face and no earlier: a family of sixty faces costs what the cards show. A file that cannot be read
				// is no failure of the screen, the title stays in the face of the system
				set.add( made );

				return made;
			} ) };
		} );
	};

	/**
	 *	A size in bytes as a person reads it: kilobytes below a megabyte, else megabytes with one decimal
	 *
	 *	@param		{number}		bytes
	 *
	 *	@return		{string}
	 */
	const sizeOf = function( bytes ) {

		const tag = lang() === '' ? undefined : lang();

		if( bytes < 1024 * 1024 )
			return Math.max( 1, Math.round( bytes / 1024 ) ).toLocaleString( tag )+ ' KB';

		return ( Math.round( bytes / 1024 / 1024 * 10 ) / 10 ).toLocaleString( tag )+ ' MB';
	};

	/**
	 *	A weight as it is said: 400, or "variable 100–900" for a file that carries the weight axis
	 *
	 *	@param		{number|string}		weight
	 *
	 *	@return		{string}
	 */
	const weightOf = function( weight ) {
		return typeof weight === 'string' ? word( 'installed/variable', weight.replace( ' ', '–' ) ) : String( weight );
	};

	/**
	 *	The faces of an installed family: "400, 700, 400 italic"
	 *
	 *	@param		{Array}		faces				[ [ weight, style, file ], ... ]
	 *
	 *	@return		{string}
	 */
	const facesOf = function( faces ) {
		return faces.map( function( face ) { return weightOf( face[0] )+ ( face[1] === 'italic' ? ' '+ word('installed/italic') : '' ) } ).join(', ');
	};

	/**
	 *	A line in the view: what was done, or why it was not. Polite, for a screen reader
	 *
	 *	@param		{string}		text
	 *	@param		{boolean}		[failed]
	 *
	 *	@return		{void}
	 */
	const say = function( text, failed ) {

		const line = dc.getElementById('design-fonts-say');

		if( line === null )
			return;

		line.textContent = text;
		line.classList.toggle( 'nino-admin-error', failed === true );
	};

	/**
	 *	The fonts the brand picks from are what the answer says: the panel Design is given the list, and where it holds one that is another than
	 *	this, its fonts of the brand are offered what is in public/fonts/ at once. The panel holds none until it was shown once, and asks for the fonts
	 *	itself then
	 *
	 *	@param		{Object}		response
	 *
	 *	@return		{void}
	 */
	const adopt = function( response ) {

		F.data = response;

		// A list that was fetched has pictures of its own, so what was asked for of the list before it is asked for anew. The tab shown and a family installed leave the list as it is
		const available = response.available ?? null;
		const listed = available === null ? '' : available.fetched+ ( available.previews === true ? ' pictured' : '' );

		if( listed !== F.listed ) {
			F.listed = listed;
			F.lists++;
			F.previews = Object.create( null );
		}

		offer( Array.isArray( response.installed ) === true ? response.installed : [] );

		const panel = wn.Nino.admin.design;

		if( Array.isArray( response.fonts ) === true && typeof panel === 'object' && panel !== null && typeof panel.fonts === 'function' )
			panel.fonts( response.fonts );
	};

	/**
	 *	Whether an answer is the failure of the stylesheet alone: the change was made, and the answer holds the view as it is
	 *
	 *	@param		{Object|null}		response
	 *
	 *	@return		{boolean}
	 */
	const built = function( response ) {
		return response !== null && typeof response === 'object' && response.code === 'design_fonts_build' && typeof response.installed === 'object' && response.installed !== null;
	};

	/**
	 *	The sentence of a repository that cannot be asked, or '' where it can
	 *
	 *	@param		{string}		state				One of the states the API names
	 *
	 *	@return		{string}
	 */
	const stateSaid = function( state ) {
		return state === 'ready' ? '' : word( 'available/'+ state );
	};

	/**
	 *	The way to the settings of the feature, where the workbench has them for the account: the Settings tab of the pane
	 *
	 *	@param		{string}		text
	 *
	 *	@return		{Element}
	 */
	const settingsLink = function( text ) {
		return Nino.adminUi.button( text, function() { wn.location.hash = Nino.admin.router.href( 'design-settings', [] ) }, { kind : 'primary', id : 'design-fonts-settings' } );
	};

	// --- the installed ----------------------------------------------------------------------------------------------

	/**
	 *	One installed family as a card: its name, what it is, the faces it has, where the brand uses it, its licence and the button that deletes it
	 *
	 *	@param		{Object}		font
	 *
	 *	@return		{Element}
	 */
	const cardOf = function( font ) {

		const card = el( 'div', 'nino-admin-card design-fonts-card' );
		const head = el( 'div', 'design-fonts-card-head' );
		const line = el( 'div', 'design-fonts-card-title' );
		const title = el( 'h4', '', font.name );
		const used = font.used.length > 0;

		card.dataset.font = font.key;
		title.id = 'design-fonts-title-'+ font.key;
		title.title = font.name;
		title.tabIndex = -1;
		// The name is set in the family itself; the system face stands in until its file is there, and for a file that is not
		title.style.fontFamily = '"'+ aliasOf( font.key )+ '", system-ui, sans-serif';
		line.appendChild( title );

		// What was put there by hand is not deleted from here (see Typefaces::remove()): the card has no button for it, and says why behind a (?) at its name
		if( font.made === false )
			line.appendChild( Nino.adminUi.fieldHelp( word('installed/own-note'), { name : font.name } ) );

		head.appendChild( line );

		const chip = function( text, state ) {
			const badge = el( 'span', 'nino-admin-badge', text );
			badge.dataset.state = state;
			head.appendChild( badge );
		};

		if( font.made === true )
			chip( word( 'installed/version', font.version ), 'muted' );
		else
			chip( word('installed/own'), 'muted' );

		if( font.category !== '' )
			chip( word( 'category/'+ font.category ), 'muted' );

		if( font.license !== '' )
			chip( font.license, 'muted' );

		card.appendChild( head );
		card.appendChild( el( 'p', 'nino-admin-hint', word( 'installed/faces', facesOf( font.faces ) )+ ' · '+ sizeOf( font.size ) ) );

		const where = el( 'p', 'nino-admin-hint', used === true ? word( 'installed/used', font.used.map( function( key ) { return word( 'role/'+ key ) } ).join(', ') ) : word('installed/unused') );

		where.id = 'design-fonts-used-'+ font.key;
		card.appendChild( where );

		const actions = el( 'div', 'nino-admin-actions' );
		const license = Nino.adminUi.button( word('installed/license-show'), function() { toggleLicense( font, license, holder ) }, { small : true } );
		const holder = el( 'div', 'design-fonts-license' );

		license.setAttribute( 'aria-expanded', F.open[font.key] === true ? 'true' : 'false' );
		license.setAttribute( 'aria-controls', 'design-fonts-license-'+ font.key );
		holder.id = 'design-fonts-license-'+ font.key;
		license.disabled = font.licensed === false;

		if( font.licensed === false )
			license.title = word('installed/license-none');

		actions.appendChild( license );

		if( font.source !== '' ) {

			const source = el( 'a', 'design-fonts-link', word('installed/source') );

			source.href = font.source;
			source.rel = 'noopener noreferrer';
			source.target = '_blank';
			actions.appendChild( source );
		}

		if( font.made === true ) {

			const remove = Nino.adminUi.iconButton( 'trash-2', word('installed/remove'), function() { removeFont( font, remove ) }, { small : true, danger : true, disabled : used } );

			// The title is the word of the action, the label also names the font
			remove.setAttribute( 'aria-label', word( 'installed/remove-title', font.name ) );

			// A button that cannot be pressed says why behind a (?) beside it and as its title; the sentence describes the button for a screen reader
			if( used === true ) {

				const cell = el( 'span', 'design-fonts-action' );

				remove.title = word('installed/used-note');
				cell.appendChild( remove );
				cell.appendChild( Nino.adminUi.fieldHelp( word('installed/used-note'), { field : remove, name : word('installed/remove') } ) );
				actions.appendChild( cell );
			}
			else
				actions.appendChild( remove );
		}
		card.appendChild( actions );
		card.appendChild( holder );

		if( F.open[font.key] === true )
			showLicense( font, license, holder );

		return card;
	};

	/**
	 *	The licence of a family drawn into its holder, as text: asked for once and kept for as long as the view lives
	 *
	 *	@param		{Object}		font
	 *	@param		{Element}		button
	 *	@param		{Element}		holder
	 *
	 *	@return		{void}
	 */
	const showLicense = function( font, button, holder ) {

		const draw = function( text ) {

			holder.innerHTML = '';

			const pre = el( 'pre', 'design-fonts-license-text', text );

			pre.tabIndex = 0;
			pre.setAttribute( 'role', 'region' );
			pre.setAttribute( 'aria-label', word( 'available/license', font.name ) );
			holder.appendChild( pre );
			button.textContent = word('installed/license-hide');
			button.setAttribute( 'aria-expanded', 'true' );
		};

		if( typeof F.licenses[font.key] === 'string' ) {
			draw( F.licenses[font.key] );
			return;
		}

		call( 'fonts-license', { slug : font.key }, function( status, response ) {

			if( status !== 200 || response === null || typeof response.text !== 'string' ) {
				F.open[font.key] = false;
				say( Nino.adminUi.api.errorText( status, response, '/_admin/design/fonts/error/license' ), true );
				return;
			}

			F.licenses[font.key] = response.text;
			draw( response.text );
		} );
	};

	const toggleLicense = function( font, button, holder ) {

		if( F.open[font.key] === true ) {
			F.open[font.key] = false;
			holder.innerHTML = '';
			button.textContent = word('installed/license-show');
			button.setAttribute( 'aria-expanded', 'false' );
			return;
		}

		F.open[font.key] = true;
		showLicense( font, button, holder );
	};

	/**
	 *	Delete a family, after a question: one request, and the screen is drawn once more from its answer
	 *
	 *	@param		{Object}		font
	 *	@param		{Element}		opener
	 *
	 *	@return		{void}
	 */
	const removeFont = function( font, opener ) {

		Nino.adminUi.confirm( 'destructive', {
			title		: word( 'installed/remove-title', font.name ),
			message		: word( 'installed/remove-message', font.name ),
			yes			: word('installed/remove'),
			no			: Nino.content.getText('/_admin/common/label/cancel'),
			kind		: 'danger',
			visitors	: false,
			opener		: opener,
			onChoose	: function( ok ) {

				if( ok !== true )
					return;

				opener.disabled = true;

				call( 'fonts-remove', { slug : font.key }, function( status, response ) {

					// The family is gone and only the stylesheet could not be built: the screen is drawn from the view the answer carries, with the failure said
					if( built( response ) === true ) {
						delete F.licenses[font.key];
						delete F.open[font.key];
						adopt( response );
						draw();
						say( Nino.adminUi.api.errorText( status, response, '/_admin/design/fonts/error/remove' ), true );
						land( null, dc.getElementById('design-fonts-installed-title') );
						return;
					}

					if( status !== 200 || response === null || typeof response.result !== 'object' ) {
						opener.disabled = font.used.length > 0;
						say( Nino.adminUi.api.errorText( status, response, '/_admin/design/fonts/error/remove' ), true );
						land( opener, dc.getElementById('design-fonts-installed-title') );
						return;
					}

					delete F.licenses[font.key];
					delete F.open[font.key];
					adopt( response );
					draw();
					say( word( 'msg/removed', font.name ) );
					land( null, dc.getElementById('design-fonts-installed-title') );
				} );
			},
		} );
	};

	/**
	 *	A region of a half that scrolls on its own, the title and the tools of the half standing above it. What scrolls and has no control a keyboard can stop
	 *	at - a list of cards that have only a link or a disabled button - is a stop itself, with the name of its half, so that it can be scrolled with the arrow keys
	 *
	 *	@param		{string}		name				'installed' or 'available'
	 *	@param		{Element}		content			What scrolls
	 *	@param		{string}		label				The name of the region
	 *
	 *	@return		{Element}
	 */
	const scroller = function( name, content, label ) {

		const region = el( 'div', 'design-fonts-scroll' );

		region.dataset.list = name;
		region.tabIndex = 0;
		region.setAttribute( 'role', 'region' );
		region.setAttribute( 'aria-label', label );
		region.appendChild( content );

		return region;
	};

	/**
	 *	The half of the installed families
	 *
	 *	@return		{Element}
	 */
	const installedHalf = function() {

		const half = el( 'section', 'design-fonts-half' );
		const title = el( 'h3', '', word('installed/title') );

		title.id = 'design-fonts-installed-title';
		title.tabIndex = -1;
		half.appendChild( title );
		Nino.adminUi.sectionHelp( title, half, word('installed/help') );

		if( F.data.installed.length === 0 ) {
			half.appendChild( Nino.adminUi.emptyState( word('installed/empty') ) );
			return half;
		}

		const wrap = el( 'div', 'design-fonts-cards' );

		F.data.installed.slice().sort( function( a, b ) { return a.name.localeCompare( b.name ) } ).forEach( function( font ) { wrap.appendChild( cardOf( font ) ) } );
		half.appendChild( scroller( 'installed', wrap, word('installed/title') ) );

		return half;
	};

	// --- the available ----------------------------------------------------------------------------------------------

	/**
	 *	Load the list: the one request the repository gets until an install, asked for by the button and by nothing else
	 *
	 *	@param		{Element}		opener
	 *
	 *	@return		{void}
	 */
	const load = function( opener ) {

		opener.disabled = true;
		say( word('msg/loading') );

		call( 'fonts-load', {}, function( status, response ) {

			if( status !== 200 || response === null || typeof response.installed !== 'object' ) {

				opener.disabled = false;
				say( Nino.adminUi.api.errorText( status, response, '/_admin/design/fonts/error/load' ), true );
				land( opener, dc.getElementById('design-fonts-available-title') );
				return;
			}

			F.page = 0;
			adopt( response );
			draw();
			say( word( 'msg/loaded', response.loaded ) );

			// What there is to do next is to look for a font
			land( dc.getElementById('design-fonts-search'), dc.getElementById('design-fonts-available-title') );
		} );
	};

	/**
	 *	Install a family - or update the one that is there: one request, and the screen is drawn once more from its answer
	 *
	 *	@param		{Object}		entry				A family of the list
	 *	@param		{Element}		opener
	 *
	 *	@return		{void}
	 */
	const install = function( entry, opener ) {

		opener.disabled = true;
		say( word( 'msg/installing', entry.family ) );

		call( 'fonts-install', { slug : entry.slug }, function( status, response ) {

			// The family is installed and only the stylesheet could not be built: the screen is drawn from the view the answer carries, with the failure said
			if( built( response ) === true ) {
				delete F.licenses[entry.slug];
				adopt( response );
				draw();
				say( Nino.adminUi.api.errorText( status, response, '/_admin/design/fonts/error/install' ), true );
				land( dc.getElementById( 'design-fonts-title-'+ entry.slug ), dc.getElementById('design-fonts-installed-title') );
				return;
			}

			if( status !== 200 || response === null || typeof response.result !== 'object' ) {

				opener.disabled = false;
				say( Nino.adminUi.api.errorText( status, response, '/_admin/design/fonts/error/install' ), true );
				land( opener, dc.getElementById('design-fonts-available-title') );
				return;
			}

			delete F.licenses[entry.slug];
			adopt( response );
			draw();
			// A family the brand uses is built into the stylesheet of the website by the install, with the faces of its folder
			const made = response.installed.find( function( font ) { return font.key === entry.slug } );

			say( response.result.updated !== true ? word( 'msg/installed', entry.family ) : word( made !== undefined && made.used.length > 0 ? 'msg/updated-used' : 'msg/updated', entry.family ) );

			// The result is the card of the family: that is where a person looks for it
			land( dc.getElementById( 'design-fonts-title-'+ entry.slug ), dc.getElementById('design-fonts-installed-title') );
		} );
	};

	/**
	 *	The families of the list that match the search and the category, by name
	 *
	 *	@return		{Array}
	 */
	const matching = function() {

		const query = F.query.trim().toLocaleLowerCase();

		return F.data.available.families.filter( function( entry ) {
			return ( F.category === 'all' || entry.category === F.category ) && ( query === '' || entry.family.toLocaleLowerCase().indexOf( query ) !== -1 || entry.slug.indexOf( query ) !== -1 );
		} ).sort( function( a, b ) { return a.family.localeCompare( b.family ) } );
	};

	/**
	 *	The picture of a name, built here: an svg with the outline for its path - set as an attribute and never read as markup. Its size is the stylesheet's;
	 *	what the name says is the label of the picture
	 *
	 *	@param		{Object}		entry				A family of the list
	 *	@param		{Object}		shape				{ width, ascent, descent, path }
	 *
	 *	@return		{Element}
	 */
	const pictureOf = function( entry, shape ) {

		const svg = dc.createElementNS( SVG, 'svg' );
		const outline = dc.createElementNS( SVG, 'path' );

		svg.setAttribute( 'class', 'design-fonts-preview' );
		svg.setAttribute( 'viewBox', '0 -'+ shape.ascent+ ' '+ shape.width+ ' '+ ( shape.ascent + shape.descent ) );
		svg.setAttribute( 'preserveAspectRatio', 'xMinYMid meet' );
		svg.setAttribute( 'role', 'img' );
		svg.setAttribute( 'aria-label', entry.family );
		outline.setAttribute( 'd', shape.path );
		svg.appendChild( outline );

		return svg;
	};

	/**
	 *	Put the picture of a name above the name, where there is one and the row has none yet
	 *
	 *	@param		{Element}		row
	 *	@param		{Object}		entry				A family of the list
	 *
	 *	@return		{void}
	 */
	const picture = function( row, entry ) {

		const shape = F.previews[entry.slug];
		const text = row.querySelector('.design-fonts-row-text');

		if( shape === undefined || shape === null || text === null || text.querySelector('.design-fonts-preview') !== null )
			return;

		text.insertBefore( pictureOf( entry, shape ), text.firstChild );
	};

	/**
	 *	Ask for the pictures of the names of a page of the list that were not asked for, and put them in the rows that stand when they come. A list that
	 *	says it has none asks nothing; a family is asked for once, whatever the answer was
	 *
	 *	@param		{Array}			page				The families of the page
	 *
	 *	@return		{void}
	 */
	const pictures = function( page ) {

		if( F.data.available.previews !== true )
			return;

		const slugs = page.filter( function( entry ) { return F.previews[entry.slug] === undefined } ).map( function( entry ) { return entry.slug } );

		if( slugs.length === 0 )
			return;

		const lists = F.lists;

		slugs.forEach( function( slug ) { F.previews[slug] = null } );

		// The server answers for the first PREVIEWS slugs of a question and for no others: a page of more is asked for in questions of that size, in the order it stands
		for( let from = 0; from < slugs.length; from += PREVIEWS ) {

			const asked = slugs.slice( from, from + PREVIEWS );

			call( 'fonts-previews', { slugs : asked }, function( status, response ) {

				// Another list while the question was out: its answer is of no use. A failure leaves the names as they are
				if( lists !== F.lists || status !== 200 || response === null || typeof response.previews !== 'object' || response.previews === null )
					return;

				Object.keys( response.previews ).forEach( function( slug ) {

					const shape = response.previews[slug];

					if( asked.indexOf( slug ) !== -1 && typeof shape === 'object' && shape !== null )
						F.previews[slug] = shape;
				} );

				// The rows that stand when the answer comes - the screen may have been drawn once more, or the page turned - and no other
				const mount = dc.getElementById( MOUNT );

				if( mount === null )
					return;

				Array.prototype.forEach.call( mount.querySelectorAll('.design-fonts-row'), function( row ) {

					const entry = F.data.available === null ? undefined : F.data.available.families.find( function( one ) { return one.slug === row.dataset.slug } );

					if( entry !== undefined )
						picture( row, entry );
				} );
			} );
		}
	};

	/**
	 *	One family of the list as a row: what it is and the button that installs it - or what stands in the way
	 *
	 *	@param		{Object}		entry
	 *
	 *	@return		{Element}
	 */
	const rowOf = function( entry ) {

		const row = el( 'li', 'design-fonts-row' );
		const text = el( 'div', 'design-fonts-row-text' );
		const name = el( 'strong', 'nino-admin-hint', entry.family );
		const weights = entry.weights.map( weightOf ).join(', ')+ ( entry.styles.indexOf('italic') !== -1 ? ' '+ word('installed/italic') : '' );

		row.dataset.slug = entry.slug;
		text.appendChild( name );
		text.appendChild( el( 'span', 'nino-admin-hint', word( 'category/'+ entry.category )+ ' · '+ word( 'available/license', entry.license )+ ' · '+ word( 'installed/version', entry.version )+ ' · '+ weights+ ' · '+ word( 'available/size', sizeOf( entry.size ) ) ) );

		if( entry.problem !== '' )
			text.appendChild( el( 'span', 'nino-admin-hint nino-admin-error', word( 'available/problem-'+ entry.problem ) ) );
		else if( entry.foreign === true )
			text.appendChild( el( 'span', 'nino-admin-hint nino-admin-error', word('available/foreign') ) );

		row.appendChild( text );
		picture( row, entry );

		if( entry.problem !== '' || entry.foreign === true )
			return row;

		const actions = el( 'div', 'design-fonts-row-actions' );

		if( entry.installed !== null && entry.installed === entry.version ) {
			const done = el( 'span', 'nino-admin-badge', word('available/installed') );

			done.dataset.state = 'ok';
			actions.appendChild( done );
		}
		else {
			const button = Nino.adminUi.button( entry.installed === null ? word('available/install') : word( 'available/update', entry.version ), function() { install( entry, button ) }, { small : true, disabled : F.data.available.stale === true } );

			// A list that is too old installs nothing: the sentence above the list says to load it once more
			button.setAttribute( 'aria-label', button.textContent+ ': '+ entry.family );
			actions.appendChild( button );
		}

		row.appendChild( actions );

		return row;
	};

	/**
	 *	The search, the category and the page of the list of families, and the pager - drawn once more in place, so that what is typed keeps its focus
	 *
	 *	@param		{Element}		list				Where the rows stand
	 *	@param		{Element}		pager				Where the buttons of the pager stand, at the right of the line that holds the count
	 *	@param		{Element}		count				The line that says how many match, at the left of the buttons
	 *
	 *	@return		{void}
	 */
	const rows = function( list, pager, count ) {

		const found = matching();
		const pages = Math.max( 1, Math.ceil( found.length / PAGE ) );

		F.page = Math.min( F.page, pages - 1 );
		list.innerHTML = '';

		// A page, a search or a category starts at the top of its list
		if( list.parentNode !== null )
			list.parentNode.scrollTop = 0;

		pager.innerHTML = '';
		count.textContent = word( 'available/count', found.length );

		const page = found.slice( F.page * PAGE, ( F.page + 1 ) * PAGE );

		page.forEach( function( entry ) { list.appendChild( rowOf( entry ) ) } );
		pictures( page );

		if( found.length === 0 )
			list.appendChild( el( 'li', 'nino-admin-empty', F.data.available.families.length === 0 ? word('available/none') : word('available/nomatch') ) );

		if( pages < 2 )
			return;

		const step = function( by, text ) {

			// The focus stays on the direction that was pressed where it can be pressed once more, else it goes to the other, else to the line that counts
			return Nino.adminUi.button( text, function() {
				F.page += by;
				rows( list, pager, count );

				const steps = Array.prototype.slice.call( pager.querySelectorAll('[data-step]') ).filter( function( button ) { return button.disabled !== true } );

				land( steps.find( function( button ) { return button.dataset.step === String( by ) } ) ?? steps[0] ?? null, count );
			}, { small : true, disabled : by < 0 ? F.page === 0 : F.page >= pages - 1 } );
		};
		const before = step( -1, word('page/previous') );
		const after = step( 1, word('page/next') );

		before.dataset.step = '-1';
		after.dataset.step = '1';
		pager.appendChild( before );
		pager.appendChild( el( 'span', 'nino-admin-hint', word( 'page/of', F.page + 1, pages ) ) );
		pager.appendChild( after );
	};

	/**
	 *	The half of the repository: its state, the button that loads the list and what the list holds
	 *
	 *	@return		{Element}
	 */
	const availableHalf = function() {

		const half = el( 'section', 'design-fonts-half' );
		const title = el( 'h3', '', word('available/title') );
		const repository = F.data.repository;

		// The title and, at its right, what loads the list and says when it was loaded: one line that wraps under the title where there is no room
		const head = el( 'div', 'design-fonts-head' );

		title.id = 'design-fonts-available-title';
		title.tabIndex = -1;
		head.appendChild( title );
		half.appendChild( head );

		if( repository.state !== 'ready' ) {

			const notice = Nino.adminUi.notice( stateSaid( repository.state ) );

			notice.id = 'design-fonts-off';
			half.appendChild( notice );

			if( repository.settings === true )
				half.appendChild( el( 'div', 'nino-admin-actions' ) ).appendChild( settingsLink( word('available/settings') ) );

			return half;
		}

		const bar = el( 'div', 'nino-admin-actions design-fonts-bar' );
		const available = F.data.available;
		const button = Nino.adminUi.button( available === null ? word('available/load') : word('available/reload'), function() { load( button ) }, { kind : 'primary', small : true, id : 'design-fonts-load' } );

		bar.appendChild( button );

		// Which host the button asks, whether its list is checked with a key of the project's own, and that the list is fetched on the press and not before: behind a (?) at the
		// title, which describes the button for a screen reader. What is the case - nothing loaded, or when it was - stays in view beside the button
		const help = Nino.adminUi.sectionHelp( title, half, word( repository.ownKey === true ? 'available/from-own' : 'available/from', repository.host )+ ' '+ word('available/press') );

		button.setAttribute( 'aria-describedby', help.sentenceId );
		bar.appendChild( el( 'span', 'nino-admin-hint', available === null ? word('available/unloaded') : word( 'available/loaded', new Date( available.fetched * 1000 ).toLocaleString( lang() === '' ? undefined : lang(), { dateStyle : 'medium', timeStyle : 'short' } ) ) ) );
		head.appendChild( bar );

		if( available === null )
			return half;

		if( available.stale === true )
			half.appendChild( Nino.adminUi.notice( word('available/stale') ) );

		// The category and the search in one bar, the category left of the search: no visible labels, each named for a screen reader by its label. The bar only draws
		const tools = Nino.adminUi.filterBar( {
			className	: 'design-fonts-tools',
			filter		: { label : word('available/category'), value : F.category, options : [ { value : 'all', label : word('category/all') } ].concat( CATEGORIES.map( function( category ) { return { value : category, label : word( 'category/'+ category ) } } ) ), onChange : function( value ) { F.category = value; F.page = 0; rows( list, pager, count ) } },
			search		: { label : word('available/search'), value : F.query, id : 'design-fonts-search', onInput : function( value ) { F.query = value; F.page = 0; rows( list, pager, count ) } },
		} );
		const count = el( 'p', 'nino-admin-hint' );
		const list = el( 'ul', 'design-fonts-rows' );
		const foot = el( 'div', 'design-fonts-pager' );
		const pager = el( 'div', 'design-fonts-pager-steps' );

		tools.input.maxLength = 60;
		count.setAttribute( 'role', 'status' );
		foot.appendChild( count );
		foot.appendChild( pager );
		half.appendChild( tools.el );
		half.appendChild( scroller( 'available', list, word('available/title') ) );
		half.appendChild( foot );
		rows( list, pager, count );

		return half;
	};

	/**
	 *	The screen of the fonts, drawn from the answer it holds - the line that says what was done stays, as the box the screen is in does
	 *
	 *	@return		{void}
	 */
	const draw = function() {

		const said = dc.getElementById('design-fonts-say');
		const keep = said === null ? '' : said.textContent;
		const failed = said !== null && said.classList.contains('nino-admin-error');
		const content = dc.getElementById('design-fonts-box');

		if( content === null )
			return;

		// A request that is answered draws both halves once more, and each list stays where it was scrolled to
		const scrolled = {};

		Array.prototype.forEach.call( content.querySelectorAll('.design-fonts-scroll'), function( region ) { scrolled[region.dataset.list] = region.scrollTop } );

		// What the project has and what it can get are two halves of one grid: side by side where the tab is wide enough, one under the other in the order they are needed
		const columns = el( 'div', 'design-fonts-cols' );

		content.innerHTML = '';
		columns.appendChild( installedHalf() );
		columns.appendChild( availableHalf() );
		content.appendChild( columns );

		Array.prototype.forEach.call( content.querySelectorAll('.design-fonts-scroll'), function( region ) { region.scrollTop = scrolled[region.dataset.list] ?? 0 } );

		if( keep !== '' )
			say( keep, failed );
	};

	/**
	 *	The screen of the tab: the mount is made empty with its line, then drawn from what the API says. Asked for every time the tab is shown: where
	 *	the brand uses a family may have changed on the panel
	 *
	 *	@return		{void}
	 */
	const show = function() {

		const mount = dc.getElementById( MOUNT );

		if( mount === null )
			return;

		F.run++;

		const run = F.run;
		const line = el( 'p', 'nino-admin-hint design-fonts-say', '' );
		const content = el( 'div', '' );
		const frame = el( 'div', 'design-fonts-frame' );
		const inner = el( 'div', 'design-fonts-inner' );

		line.id = 'design-fonts-say';
		line.setAttribute( 'role', 'status' );
		content.id = 'design-fonts-box';
		mount.innerHTML = '';
		inner.appendChild( line );
		inner.appendChild( content );
		frame.appendChild( inner );
		mount.appendChild( frame );

		call( 'fonts', {}, function( status, response ) {

			// The tab was shown once more while the request was out: the later answer is the screen
			if( run !== F.run )
				return;

			if( status !== 200 || response === null || typeof response.installed !== 'object' ) {
				Nino.adminUi.showError( content, status, response, '/_admin/design/fonts/error/list' );
				return;
			}

			adopt( response );
			draw();
		} );
	};

	// The tab, as the workbench asks for it: by its uri
	wn.Nino.admin['design-fonts'] = {
		showCurrent : show,
	};

} )(window,document);

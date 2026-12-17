/**
 *	Nino features
 *	Theme lab / Take		What a block that was imported into the working theme leaves to do, in the window of the block pool (see admin-pool.js beside this file, which imports the blocks): the looks the
 *											block names that the working theme has not. The ones the theme it was imported from has too are offered to be imported with the action take - the path of a look -;
 *											the ones it has not are said: the block draws the standard look there. A block of the block pool brings looks of its own: all of them are offered with a list to tick - the ones its templates use are ticked, the
 *											ones the working theme has are shown and stay as they are -, and each one ticked is imported with the kind pool and the block.
 *
 *											The offer is a step of the window of the pool and no dialog of its own: it takes the place of the tiles (win.show), its two buttons stand in its content, and win.leave() gives the tiles
 *											back. Every sentence it says goes through win.say(), which also shows it in the window - a toast does not show above a window that fills the screen.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const word = function( key, ...params ) {
		return Nino.adminUi.format( Nino.content.getText( '/_admin/theme-lab/'+ key ), ...params );
	};

	const panel = function() {
		return Nino.admin['theme-lab'];
	};

	const nameOf = function( one ) {
		return one.name !== '' ? one.name : one.key;
	};

	/**
	 *	The step in the window: the title, the sentence, what there is to choose, a line for what went wrong, and the two buttons. The buttons are in the content, not in the buttons of the window, which
	 *	stay those of the tiles.
	 *
	 *	@param		{Object}		win						The window of the pool
	 *	@param		{Object}		config				{ title, message, body, check, submit, leave, send( ctl ) } - check is the control of the list to tick, if there is one
	 *
	 *	@return		{void}
	 */
	const step = function( win, config ) {

		const node = Nino.adminUi.el( 'div', 'theme-lab-take-step' );
		const error = Nino.adminUi.el( 'p', 'theme-lab-take-step-error' );
		const buttons = Nino.adminUi.el( 'div', 'theme-lab-take-step-buttons' );
		let send = null;
		let leave = null;

		error.setAttribute( 'role', 'alert' );
		error.hidden = true;

		const idle = function( yes ) {
			send.disabled = yes === false;
			leave.disabled = yes === false;
		};

		const ctl = {
			close : function() { win.leave() },
			fail : function( field, text ) {

				idle( true );

				if( field !== null && config.check !== undefined ) {
					config.check.error( text );
					config.check.focus();
					return;
				}

				error.textContent = text;
				error.hidden = false;
			},
		};

		leave = Nino.adminUi.button( config.leave, function() { win.leave() }, { kind : 'secondary', id : 'theme-lab-take-leave' } );
		send = Nino.adminUi.button( config.submit, function() {

			error.hidden = true;
			error.textContent = '';

			if( config.check !== undefined )
				config.check.clear();

			idle( false );
			config.send( ctl );
		}, { kind : 'primary', id : 'theme-lab-take-submit' } );

		buttons.appendChild( leave );
		buttons.appendChild( send );

		node.appendChild( Nino.adminUi.el( 'h3', 'theme-lab-take-step-title', config.title ) );
		node.appendChild( Nino.adminUi.el( 'p', 'theme-lab-take-step-message', config.message ) );
		node.appendChild( config.body );
		node.appendChild( error );
		node.appendChild( buttons );

		win.show( node, function() { ( config.check !== undefined ? config.check : send ).focus() } );
	};

	/**
	 *	The looks of the list are imported one after the other: one request each, the stamp of each answer is the stamp of the next (and the window keeps it, so that the next block imported without
	 *	closing the window is on it). A look the working theme has is no fault, and the step is left after the last one with a sentence for the number that was imported
	 *
	 *	@param		{Object}		lab						The lab's interface the area was given
	 *	@param		{Object}		source				{ kind, key, name, block } - the block is the key of the block in the pool or in the blocks of the features where the source is one of them
	 *	@param		{Array}			list					[ { component, look, group, label } ]
	 *	@param		{string}		stamp					The stamp the import of the block answered
	 *	@param		{Object}		ctl						The handle of the step
	 *	@param		{Object}		win						The window of the pool
	 *
	 *	@return		{void}
	 */
	const takeAll = function( lab, source, list, stamp, ctl, win ) {

		let at = 0;
		let have = stamp;

		const next = function() {

			if( at >= list.length ) {

				ctl.close();

				if( list.length > 0 )
					win.say( source.kind === 'features' ? ( list.length === 1 ? word('take/looks/taken/features/one') : word( 'take/looks/taken/features', list.length ) ) : ( list.length === 1 ? word( 'take/looks/taken/one', nameOf( source ) ) : word( 'take/looks/taken', list.length, nameOf( source ) ) ) );

				return;
			}

			const one = list[at++];
			const asked = { stamp : have, kind : source.kind, key : source.key, group : one.group, component : one.component, look : one.look, hard : false, maintenance : false, how : '' };

			// A look of a block of the pool is looked for in that block
			if( typeof source.block === 'string' )
				asked.block = source.block;

			lab.call( 'take', asked, function( status, response ) {

				const told = response !== null && typeof response === 'object';

				if( status === 200 ) {
					have = told === true && typeof response.stamp === 'string' ? response.stamp : have;
					win.stamp( have );
					next();
					return;
				}

				// The look is in the working theme: there is nothing to import
				if( told === true && response.code === 'theme-lab_taken' ) {
					next();
					return;
				}

				if( told === true && response.code === 'theme-lab_changed' ) {
					win.moved();
					return;
				}

				ctl.fail( null, Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/take' ) );
			} );
		};

		next();
	};

	/**
	 *	The offer of the looks a block of the pool brings with it: the step lists every look of the block's parts - the ones its templates use ticked, the ones the working theme has already said and
	 *	left alone - and imports the ones that are ticked. Where the block brings nothing that the working theme lacks, there is no step and the sentences say what there is to say
	 *
	 *	@param		{Object}		lab						The lab's interface the area was given
	 *	@param		{Object}		source				{ kind, key, name, block }
	 *	@param		{string}		block					The key the copy has
	 *	@param		{Array}			looks					[ { component, look, group, label, fetch, named, have, room, limit } ] - room is how many more looks of the component the part can take, of at most limit
	 *	@param		{string}		stamp					The stamp the import of the block answered
	 *	@param		{Object}		win						The window of the pool
	 *
	 *	@return		{void}
	 */
	const offerPool = function( lab, source, block, looks, stamp, win ) {

		const fetch = looks.filter( function( one ) { return one.fetch === true } );
		const have = looks.filter( function( one ) { return one.have === true } );
		const rest = looks.filter( function( one ) { return one.fetch !== true && one.have !== true } );
		const lookName = function( one ) { return one.component+ '.'+ one.look };

		// Nothing the block brings that the working theme lacks: the block is shown in the standard look where it names a look nobody has, and the looks the theme has stay as they are
		if( fetch.length === 0 ) {

			if( rest.length > 0 )
				win.say( word('pool/looks') );
			else if( have.length > 0 )
				win.say( word( 'pool/take/looks/have', have.map( lookName ).join(', ') ) );

			win.leave();
			return;
		}

		const notes = [];

		if( have.length > 0 )
			notes.push( word( 'pool/take/looks/have', have.map( lookName ).join(', ') ) );

		rest.forEach( function( one ) { notes.push( word( 'pool/take/looks/standard', lookName( one ) ) ) } );

		// A part holds a limited number of looks of one component: only as many are ticked as fit, and the step says how many are free
		const room = {};
		const wanted = {};

		fetch.forEach( function( one ) {
			room[one.component] = typeof one.room === 'number' ? one.room : Infinity;
			wanted[one.component] = ( wanted[one.component] ?? 0 ) + 1;
		} );

		Object.keys( wanted ).forEach( function( component ) {

			if( wanted[component] > room[component] )
				notes.push( word( 'pool/take/looks/room', fetch.find( function( one ) { return one.component === component } ).limit, component, room[component] ) );
		} );

		const ticks = {};
		const preset = fetch.filter( function( one ) {

			ticks[one.component] = ticks[one.component] ?? 0;

			if( one.named !== true || ticks[one.component] >= room[one.component] )
				return false;

			ticks[one.component]++;

			return true;
		} ).map( function( one ) { return one.component+ '/'+ one.look } );

		const options = fetch.concat( have ).map( function( one ) {
			return { value : one.component+ '/'+ one.look, label : lookName( one )+ ( one.label !== '' ? ' - '+ one.label : '' ), state : one.have === true ? word('pool/take/looks/state/have') : ( one.named === true ? word('pool/take/looks/state/named') : '' ), disabled : one.have === true };
		} );

		const check = Nino.adminUi.checklist( { key : 'looks', label : word('pool/take/looks/field'), note : notes.join(' '), options : options, value : preset } );

		step( win, {
			title		: word('take/looks/title'),
			message	: word( 'pool/take/looks/message', block ),
			body		: check.el,
			check		: check,
			submit	: word('take/looks/submit'),
			leave		: word('take/looks/leave'),
			send		: function( ctl ) {

				const ticked = check.value();
				const chosen = fetch.filter( function( one ) { return ticked.indexOf( one.component+ '/'+ one.look ) !== -1 } );
				const count = {};

				for( const one of chosen ) {

					count[one.component] = ( count[one.component] ?? 0 ) + 1;

					if( count[one.component] > room[one.component] ) {
						ctl.fail( 'looks', word( 'pool/take/looks/over', one.component, room[one.component] ) );
						return;
					}
				}

				takeAll( lab, source, chosen, stamp, ctl, win );
			},
		} );
	};

	/**
	 *	The offer of the looks a block names that the working theme has not: the ones the theme has are imported when the step is sent, one request each, the stamp of each answer is the
	 *	stamp of the next; the ones it has not are said
	 *
	 *	@param		{Object}		lab						The lab's interface the area was given
	 *	@param		{Object}		source				{ kind, key, name } - and the key of the block in the pool where the source is the pool
	 *	@param		{string}		block					The key the copy has
	 *	@param		{Array}			looks					[ { component, look, group, label, fetch } ]
	 *	@param		{string}		stamp					The stamp the import of the block answered
	 *	@param		{Object}		win						The window of the pool: { show( node, focus ), leave(), moved(), say( text, kind ), stamp( value ) } - moved() closes the window and reads the lab anew
	 *
	 *	@return		{void}
	 */
	const offer = function( lab, source, block, looks, stamp, win ) {

		// A block of the pool and a block of the features bring their looks in their own folder: the same step lists them to tick
		if( source.kind === 'pool' || source.kind === 'features' ) {
			offerPool( lab, source, block, looks, stamp, win );
			return;
		}

		const fetch = looks.filter( function( one ) { return one.fetch === true } );
		const rest = looks.filter( function( one ) { return one.fetch !== true } );
		const holder = Nino.adminUi.el( 'div', 'theme-lab-take-looks' );
		const list = Nino.adminUi.el( 'ul', 'theme-lab-take-looks-list' );

		fetch.forEach( function( one ) {
			list.appendChild( Nino.adminUi.el( 'li', 'theme-lab-take-looks-fetch', word( 'take/looks/fetch', one.component+ '.'+ one.look, nameOf( source ) ) ) );
		} );

		rest.forEach( function( one ) {
			list.appendChild( Nino.adminUi.el( 'li', 'theme-lab-take-looks-standard', word( 'take/looks/standard', one.component+ '.'+ one.look ) ) );
		} );

		holder.appendChild( list );

		// Nothing the theme could give: the sentences are all there is to say
		if( fetch.length === 0 ) {

			rest.forEach( function( one ) { win.say( word( 'take/looks/standard', one.component+ '.'+ one.look ) ) } );
			win.leave();
			return;
		}

		step( win, {
			title		: word('take/looks/title'),
			message	: word( 'take/looks/message', block ),
			body		: holder,
			submit	: word('take/looks/submit'),
			leave		: word('take/looks/leave'),
			send		: function( ctl ) { takeAll( lab, source, fetch, stamp, ctl, win ) },
		} );
	};

	Object.assign( panel(), { take : { offer : offer } } );

} )(window,document);

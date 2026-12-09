/**
 *	Nino features
 *	Theme lab / Take		What a block that was taken into the working theme leaves to do, in the area Blocks of the panel "Theme lab" (see admin-pool.js beside this file, which takes the blocks): the looks the
 *											block names that the working theme has not. The ones the theme it was taken from has too are offered to be taken with the action take - the path of a look -, in a dialog;
 *											the ones it has not are said: the block draws the standard look there. The lab is read anew when it is done.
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

	const say = function( text, kind ) {
		Nino.adminUi.say( text, { kind : kind ?? 'info' } );
	};

	const nameOf = function( one ) {
		return one.name !== '' ? one.name : one.key;
	};

	/**
	 *	The offer of the looks a block names that the working theme has not: the ones the theme has are taken when the dialog is sent, one request each, the stamp of each answer is the
	 *	stamp of the next; the ones it has not are said
	 *
	 *	@param		{Object}		lab						The lab's interface the area was given
	 *	@param		{Object}		source				{ kind, key, name }
	 *	@param		{string}		block					The key the copy has
	 *	@param		{Array}			looks					[ { component, look, group, label, fetch } ]
	 *	@param		{string}		stamp					The stamp the take of the block answered
	 *
	 *	@return		{void}
	 */
	const offer = function( lab, source, block, looks, stamp ) {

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

			rest.forEach( function( one ) { say( word( 'take/looks/standard', one.component+ '.'+ one.look ) ) } );
			panel().reload();
			return;
		}

		let at = 0;
		let have = stamp;

		const next = function( ctl ) {

			if( at >= fetch.length ) {

				ctl.close();
				say( fetch.length === 1 ? word( 'take/looks/taken/one', nameOf( source ) ) : word( 'take/looks/taken', fetch.length, nameOf( source ) ) );
				return;
			}

			const one = fetch[at++];

			lab.call( 'take', { stamp : have, kind : source.kind, key : source.key, group : one.group, component : one.component, look : one.look, hard : false, maintenance : false, how : '' }, function( status, response ) {

				const told = response !== null && typeof response === 'object';

				if( status === 200 ) {
					have = told === true && typeof response.stamp === 'string' ? response.stamp : have;
					next( ctl );
					return;
				}

				// The look is in the working theme: there is nothing to take
				if( told === true && response.code === 'theme-lab_taken' ) {
					next( ctl );
					return;
				}

				if( told === true && response.code === 'theme-lab_changed' ) {
					ctl.close();
					lab.moved();
					return;
				}

				ctl.fail( null, Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/take' ) );
			} );
		};

		Nino.adminUi.formDialog( {
			title			: word('take/looks/title'),
			message		: word( 'take/looks/message', block ),
			submit		: word('take/looks/submit'),
			cancel		: word('take/looks/leave'),
			size			: 'form',
			body			: holder,
			onSubmit	: function( values, ctl ) { next( ctl ) },
			onClose		: function() { panel().reload() },
		} );
	};

	Object.assign( panel(), { take : { offer : offer } } );

} )(window,document);

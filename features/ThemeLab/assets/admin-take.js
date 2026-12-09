/**
 *	Nino features
 *	Theme lab / Take		Taking a block from another theme, in the area Blocks of the panel "Theme lab" (see admin-blocks.js beside this file): a dialog asks for the theme to take from - as the
 *											tabs of a component do - and for one of its blocks, which is listed with its side and its variants. The block is taken as a copy by the action take-block, soft, on the stamp the
 *											screen read; the answer says the key the copy has (where the key was taken it is -2, -3 ...) and the looks the block names that the working theme has not. Those the theme has too
 *											are offered to be taken with the action take - the path of a look -, those it has not are said: the block draws the standard look there. The lab is read anew when it is done.
 *											The button stands over the table of the blocks beside Create block, with the id theme-lab-blocks-take: the button of a component's group is theme-lab-take-<group>, and a group may be named blocks.
 *
 *	@package					Dape/Nino
 *	@author						David Perchermeier <mail@dape.io>
 *	@link							https://github.com/dapeio/nino
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	// What the dialog holds while it is open: the lab's interface the area was given, and the counter that drops the answer of an earlier choice
	const T = { lab : null, seq : 0 };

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
	 *	@param		{Object}		source				{ kind, key, name }
	 *	@param		{string}		block					The key the copy has
	 *	@param		{Array}			looks					[ { component, look, group, label, fetch } ]
	 *	@param		{string}		stamp					The stamp the take of the block answered
	 *
	 *	@return		{void}
	 */
	const offer = function( source, block, looks, stamp ) {

		const lab = T.lab;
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

	// The dialog: the theme to take from, then a block of it. What the theme has is asked of the server once it is chosen, and an answer of an earlier choice is dropped
	const form = function( sources ) {

		const lab = T.lab;
		const held = { blocks : Object.create( null ), source : null, done : null };
		const holder = Nino.adminUi.el( 'div', 'theme-lab-take-form' );

		const sourceField = Nino.adminUi.selectField( {
			key			: 'source',
			label		: word('take/source'),
			required	: true,
			value		: '',
			options	: [ { value : '', label : word('take/source/choose') } ].concat( sources.map( function( one ) {
				return { value : one.kind+ ':'+ one.key, label : word( 'take/source/option', nameOf( one ), word( 'take/kind/'+ one.kind ), one.version )+ ( one.original === true ? ' '+ word('take/source/original') : '' ) };
			} ) ),
			onChange	: function( value ) { choose( value ) },
		} );

		const blockField = Nino.adminUi.selectField( { key : 'block', label : word('take/block'), required : true, value : '', options : [ { value : '', label : word('take/what/wait') } ] } );
		const sourceSelect = sourceField.querySelector('select');
		const blockSelect = blockField.querySelector('select');

		const offerBlocks = function( options ) {

			blockSelect.innerHTML = '';

			options.forEach( function( option ) {

				const node = dc.createElement('option');

				node.value = option.value;
				node.textContent = option.label;

				// A block the kernel would not read stays in the list, greyed out with its reason
				node.disabled = option.disabled === true;
				blockSelect.appendChild( node );
			} );

			blockSelect.value = ( options.find( function( option ) { return option.disabled !== true } ) ?? options[0] ).value;
		};

		const labelOf = function( block ) {

			const parts = [ word( 'blocks/side/'+ block.side ) ];

			if( block.variants.length > 0 )
				parts.push( block.variants.length === 1 ? word('take/block/variants/one') : word( 'take/block/variants', block.variants.length ) );

			return word( 'take/block/option', block.name !== '' ? block.name : block.key, block.key, parts.join(', ') )+ ( block.reason !== '' ? ' - '+ block.reason : '' );
		};

		const choose = function( value ) {

			const seq = ++T.seq;
			const at = value.indexOf(':');

			held.blocks = Object.create( null );
			held.source = null;
			Nino.adminUi.clearFieldErrors( sourceField );
			offerBlocks( [ { value : '', label : word('take/what/wait') } ] );

			if( at === -1 )
				return;

			const kind = value.slice( 0, at );
			const key = value.slice( at + 1 );

			lab.call( 'take-blocks', { kind : kind, key : key }, function( status, response ) {

				// The choice went on: that answer is about a theme that is not the one chosen
				if( seq !== T.seq )
					return;

				if( status !== 200 || response === null || typeof response !== 'object' || Array.isArray( response.blocks ) === false ) {
					Nino.adminUi.fieldError( sourceField, sourceSelect, 'theme-lab-take-error', Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/source' ) );
					return;
				}

				held.source = { kind : kind, key : key, name : response.source.name };

				const options = response.blocks.map( function( block ) {

					held.blocks[block.key] = block;

					return { value : block.key, label : labelOf( block ), disabled : block.reason !== '' };
				} );

				offerBlocks( options.length > 0 ? options : [ { value : '', label : word('take/block/none') } ] );
			} );
		};

		holder.appendChild( sourceField );
		holder.appendChild( blockField );

		Nino.adminUi.formDialog( {
			title		: word('take'),
			message	: word('take/block/message'),
			submit	: word('take/submit'),
			cancel	: Nino.content.getText('/_admin/common/label/cancel'),
			size		: 'form',
			body		: holder,
			onSubmit	: function( values, ctl ) {

				const chosen = held.blocks[blockSelect.value];

				if( sourceSelect.value === '' || held.source === null || chosen === undefined ) {
					ctl.fail( null, sourceSelect.value === '' ? word('take/source/missing') : word('take/block/missing') );
					return;
				}

				if( lab.isDirty() === true ) {
					ctl.fail( null, word('take/wait') );
					return;
				}

				const source = held.source;

				lab.call( 'take-block', { stamp : lab.stamp(), kind : source.kind, key : source.key, block : chosen.key }, function( status, response ) {

					const told = response !== null && typeof response === 'object';

					if( status !== 200 || told === false ) {

						if( told === true && response.code === 'theme-lab_changed' ) {
							ctl.close();
							lab.moved();
							return;
						}

						ctl.fail( null, Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/take' ) );
						return;
					}

					held.done = response;
					ctl.close();
				} );
			},
			onClose	: function( value ) {

				const response = held.done;

				if( value !== 'submit' || response === null )
					return;

				const from = nameOf( response.taken.source );
				const key = response.taken.block;

				say( ( response.as === key ? word( 'take/block/taken', response.as, from ) : word( 'take/block/taken/as', key, from, response.as ) )+ ( typeof response.named === 'string' && response.named !== '' ? ' '+ word( 'take/block/named', response.named ) : '' ) );

				if( response.looks.length === 0 ) {

					// The lab is read anew and has lost the button of the dialog: the focus is on the button that opened it
					panel().blocks.state.focus = 'theme-lab-blocks-take';
					panel().reload();
					return;
				}

				offer( { kind : held.source.kind, key : held.source.key, name : from }, response.as, response.looks, response.stamp );
			},
		} );
	};

	/**
	 *	Take a block from another theme: the themes there are to take from are asked first, then the dialog is drawn. A draft that stands makes it wait: a block is taken into the saved theme
	 *
	 *	@return		{void}
	 */
	const dialog = function() {

		const lab = T.lab;

		if( lab.isDirty() === true ) {
			say( word('take/wait') );
			return;
		}

		lab.call( 'sources', {}, function( status, response ) {

			if( status !== 200 || response === null || typeof response !== 'object' || Array.isArray( response.sources ) === false ) {
				say( Nino.adminUi.api.errorText( status, response, '/_admin/theme-lab/error/sources' ), 'error' );
				return;
			}

			if( response.sources.length === 0 ) {
				say( word('take/none') );
				return;
			}

			form( response.sources );
		} );
	};

	// The button stands beside Create block, in the row over the table that admin-blocks.js draws: the area is given the same lab
	const entry = panel().areas.find( function( one ) { return one.key === 'blocks' } );

	if( entry !== undefined ) {

		const drawn = entry.render;

		entry.render = function( body, lab ) {

			drawn( body, lab );
			T.lab = lab;

			const head = panel().blocks.state.head;

			if( head === null || head === undefined )
				return;

			// Not theme-lab-take-<group>, which is the button of a component's group: a group may be named blocks
			head.appendChild( Nino.adminUi.button( word('take'), dialog, { kind : 'secondary', id : 'theme-lab-blocks-take' } ) );
		};
	}

} )(window,document);

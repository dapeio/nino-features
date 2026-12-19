/**
 *	Nino features
 *	admin.js		The panel of the Theme feature: which theme the website shows - its name,
 *							version, licence and the source it was taken from - and what the last
 *							build did not take: the parts that rest, the values that were passed over,
 *							the file that makes the folder no theme, the paths of the folder that no
 *							part of a theme names, a stylesheet changed by hand and a brand that
 *							Design refuses (see \Nino\Modules\Theme\Admin beside this file). Drawn with
 *							every showing, so that it is current.
 *
 *							Under them the states of the project - what the website was before a hard
 *							change - each with Restore, Keep in own themes and Delete, and, while the
 *							website shows the maintenance page, the button that ends it. A hard change
 *							is asked in a dialog that offers the colours, fonts and sizes of the state
 *							(not ticked, only for an account that may change Design) and the maintenance mode for the time of the change (ticked, and
 *							only for an account that may switch it). The bar of the workbench is told the
 *							mode after every answer that has it, as the panel Maintenance does.
 *
 *							A website of the setup wizard has no theme, and the panel offers to make it a
 *							theme website: the question says what is replaced, what stays and what to look
 *							at, and offers the maintenance mode as the other hard changes do. What was done
 *							and what stayed is said afterwards at the top of the panel: one box that says it is done, with
 *							the particulars folded into it, and a notice of its own for each thing that did not go well.
 *							Everything the server sends of the files of the project is set as text.
 */

( function(wn,dc) {

	wn.Nino.admin = wn.Nino.admin || {};

	const t = function( key ) { return Nino.content.getText( key ) };
	const el = function( tag, className, text ) { return Nino.adminUi.el( tag, className, text ) };

	// One line of the facts of the theme: the name of the fact and what it is
	const fact = function( label, value ) {

		const row = el( 'div', 'theme-fact' );

		row.appendChild( el( 'dt', 'theme-fact-label', label ) );
		row.appendChild( el( 'dd', 'theme-fact-value', value ) );

		return row;
	};

	// Name, version, licence, source and the time of the last build, in one list of facts
	const facts = function( theme, report ) {

		const list = el( 'dl', 'theme-facts nino-admin-card' );
		const name = theme.name !== '' ? theme.name : theme.key;
		let source = t('/_admin/theme/source/none');

		if( theme.source !== null )
			source = Nino.adminUi.format( t('/_admin/theme/source/of'), theme.source.name !== '' ? theme.source.name : theme.source.key, theme.source.version );

		list.appendChild( fact( t('/_admin/theme/label/name'), name+ ( theme.key !== '' && theme.key !== name ? ' ('+ theme.key+ ')' : '' ) ) );
		list.appendChild( fact( t('/_admin/theme/label/version'), theme.version !== '' ? theme.version : '-' ) );

		if( theme.license !== '' )
			list.appendChild( fact( t('/_admin/theme/label/license'), theme.license ) );

		list.appendChild( fact( t('/_admin/theme/label/source'), source ) );

		if( report.built !== null && report.built > 0 )
			list.appendChild( fact( t('/_admin/theme/label/built'), Nino.adminUi.dateText( new Date( report.built * 1000 ) ) ) );

		return list;
	};

	// A list of rows of the workbench under a title of its section, and the count that was cut where the answer holds less than there are
	const group = function( title, rows, total ) {

		const wrap = el( 'section', 'theme-group' );

		wrap.appendChild( Nino.adminUi.sectionTitle( title ) );
		wrap.appendChild( Nino.adminUi.list( rows ) );

		if( total > rows.length )
			wrap.appendChild( Nino.adminUi.hint( Nino.adminUi.format( t('/_admin/theme/more'), total - rows.length ) ) );

		return wrap;
	};

	// The parts that rest: the part, and what it asks of the project that is not met
	const resting = function( report ) {

		return report.resting.map( function( part ) {
			return {
				key		: part.part,
				title	: part.part,
				detail	: part.why === 'version'
					? Nino.adminUi.format( t('/_admin/theme/resting/version'), part.contract, part.have )
					: Nino.adminUi.format( t('/_admin/theme/resting/feature'), part.contract ),
			};
		} );
	};

	// The values that were passed over: the token of the part and the value, and why it was not written
	const dropped = function( report ) {

		return report.dropped.map( function( value, at ) {
			return {
				key		: String( at ),
				title	: value.part+ ' · '+ value.token+ ' = '+ value.value,
				detail	: t( '/_admin/theme/dropped/'+ value.why ),
			};
		} );
	};

	const lines = function( names ) {
		return names.map( function( name ) { return { key : name, title : name } } );
	};

	// The time of a state as the workbench writes a date
	const when = function( time ) {
		return Nino.adminUi.dateText( new Date( time * 1000 ) );
	};

	// The workbench learns the mode from the panel that switched it: its notice and the weight of its questions. The panel Maintenance has the call that does both, and it is there for
	// an account that has that panel - which the tick and the button require; where it is not, the weight of the questions is all there is to tell
	const tellMode = function( mode ) {

		if( mode === null || typeof mode !== 'object' )
			return;

		if( typeof Nino.admin.maintenance === 'object' && Nino.admin.maintenance !== null && typeof Nino.admin.maintenance.said === 'function' )
			Nino.admin.maintenance.said( mode.on === true );
		else if( typeof Nino.admin.mode === 'object' && Nino.admin.mode !== null && typeof Nino.admin.mode.maintenance === 'function' )
			Nino.admin.mode.maintenance( mode.on === true );
	};

	// The time a state's name holds - 14 digits of the date in UTC, a dash and a number - as a date; the name alone is no word for a person
	const ofName = function( name ) {

		const parts = /^(\d{4})(\d\d)(\d\d)(\d\d)(\d\d)(\d\d)-\d+$/.exec( name );

		return parts === null ? '' : when( Date.UTC( Number( parts[1] ), Number( parts[2] ) - 1, Number( parts[3] ), Number( parts[4] ), Number( parts[5] ), Number( parts[6] ) ) / 1000 );
	};

	// What a state is for, in words: the occasion and what belongs to it. An occasion this script has no words for is said as it is
	const occasion = function( state ) {

		const key = '/_admin/theme/occasion/'+ state.occasion;

		// A hard change that has no words says its name: no text is no word
		if( Nino.content.getText( key ) === '' )
			return state.occasion+ ( state.detail !== '' ? ' '+ state.detail : '' );

		return Nino.adminUi.format( t( key ), state.occasion === 'restore' && ofName( state.detail ) !== '' ? ofName( state.detail ) : state.detail );
	};

	// What stands over the list until it is read: a sentence of what happened that the person has to know, as a notice at the top of the panel
	const announce = function( panel, sentences ) {

		// The body of this panel, or the place another panel marks for the notices of a change it asks the dialog and the answers of this one for
		const body = panel.mount() === null ? null : panel.mount().querySelector('.theme-body, [data-notices]');

		if( body === null || body === undefined )
			return;

		// A sentence is a notice of its own; an element is a box that was built for the answer and is put as it is
		sentences.slice().reverse().forEach( function( sentence ) {
			body.insertBefore( typeof sentence === 'string' ? Nino.adminUi.notice( sentence ) : sentence, body.firstChild );
		} );
	};

	// A change that was refused or failed: the panel is drawn anew whatever the failure was - a change that began has saved a state and may have switched the mode on, and the folder may
	// have changed - and the sentence the server has words for is at the top of it; the bar is told the mode where the answer has it
	const failed = function( panel, status, response, key ) {

		let sentence = Nino.adminUi.api.errorText( status, response, key );
		const said = [];

		// A backup the kernel refused is worded with the kernel's own text of its code where there is one, never with the raw code
		if( response !== null && typeof response === 'object' && response.code === 'theme_backup' && Array.isArray( response.params ) === true && typeof response.params[0] === 'string' && t( '/_admin/error/'+ response.params[0] ) !== '' )
			sentence = Nino.adminUi.api.errorText( status, { code : response.params[0], params : [] }, key );

		if( response !== null && typeof response === 'object' )
			tellMode( response.mode );

		// A conversion that stopped: the params are the code of what stopped it, the backup, and what goes into the words of that code - the cause is worded in the language of the panel
		// like any refusal, and the English sentence of the log is not shown
		if( response !== null && typeof response === 'object' && response.code === 'theme_convert_stopped' && Array.isArray( response.params ) === true && response.params.length >= 2 ) {

			// A file of the project that could not be written was written to after the first ones: its words for a refusal before the first file say that nothing was changed. The server sends the
			// code laid; the sentence of /_admin/error/theme_laid_stopped is composed here from it, and is no code of the server's
			const cause = Nino.adminUi.api.errorText( status, { code : response.params[0] === 'laid' ? 'theme_laid_stopped' : 'theme_'+ response.params[0], params : response.params.slice( 2 ) }, key );

			sentence = Nino.adminUi.format( t('/_admin/error/theme_convert_stopped'), cause, response.params[1] );
		}

		said.push( sentence );

		// A refusal after the backup was made names it
		if( response !== null && typeof response === 'object' && typeof response.backup === 'string' && response.backup !== '' && response.code !== 'theme_convert_stopped' )
			said.push( Nino.adminUi.format( t( response.backupKind === 'late' ? '/_admin/theme/converted/refused-backup-late' : '/_admin/theme/converted/refused-backup' ), response.backup ) );

		panel.reload( function() { announce( panel, said ) } );
	};

	// What the shell asks of a weight: whether it is asked and the note it adds; a page without a shell asks every question
	const weigh = function( level ) {
		return typeof Nino.admin.mode === 'object' && Nino.admin.mode !== null && typeof Nino.admin.mode.policy === 'function' ? Nino.admin.mode.policy( level ) : { ask : true, note : '' };
	};

	// The question before a hard change: what it does, and the two offers - the colours, fonts and sizes of the state, not ticked, and the maintenance mode for the time of the change,
	// ticked, for an account that may switch it. The answer is the two ticks. Putting a state back is asked in every mode, as a restore is (weight destructive, the danger button, the
	// focus on Cancel). A live website that is not in maintenance is told that visitors see the change at once, with the words the shell has for it: not while the tick says the
	// website goes into maintenance, which says the opposite
	const hardDialog = function( options ) {

		const body = el( 'div', 'theme-dialog' );
		const live = weigh( 'big' ).note;

		const weight = weigh( 'destructive' );

		body.appendChild( el( 'p', '', options.message ) );

		( options.notes ?? [] ).forEach( function( note ) { body.appendChild( el( 'p', '', note ) ) } );

		const design = options.design === false ? null : Nino.adminUi.checkField( { key : 'design', label : t('/_admin/theme/restore/design'), checked : false, help : t('/_admin/theme/restore/design-help') } );
		const wait = options.mode.may === true ? Nino.adminUi.checkField( { key : 'maintenance', label : t('/_admin/theme/maintenance/label'), checked : true, help : t('/_admin/theme/maintenance/help') } ) : null;

		if( design !== null )
			body.appendChild( design );

		if( wait !== null )
			body.appendChild( wait );

		if( live !== '' ) {

			const note = Nino.adminUi.hint( live );
			const follow = function() { note.hidden = wait !== null && wait.fieldControl.checked === true };

			follow();

			if( wait !== null )
				wait.fieldControl.addEventListener( 'change', follow );

			body.appendChild( note );
		}

		Nino.adminUi.choiceDialog( {
			title		: options.title,
			message	: options.message,
			content	: body,
			note		: weight.note,
			size		: 'form',
			choices	: [
				{ value : 'no', label : t('/_admin/common/label/cancel'), kind : 'secondary' },
				{ value : 'yes', label : options.title, kind : 'danger' },
			],
			onChoose : function( answer ) {

				if( answer === 'yes' )
					options.onYes( { design : design !== null && design.fieldControl.checked === true, maintenance : wait !== null && wait.fieldControl.checked === true } );
			},
		} );
	};

	// Put a state back, after the question
	const restore = function( state, data, panel ) {

		hardDialog( {
			title		: t('/_admin/theme/restore/title'),
			message	: Nino.adminUi.format( t('/_admin/theme/restore/message'), when( state.time ) ),
			mode		: data.mode,
			design	: data.mode.design === false ? false : undefined,
			onYes		: function( ticks ) {

				panel.call( 'restore', { id : state.id, stamp : data.stamp, design : ticks.design, maintenance : ticks.maintenance }, function( status, response ) {

					if( status !== 200 ) {
						failed( panel, status, response, '/_admin/theme/error/restore' );
						return;
					}

					tellMode( response.mode );

					// What the person has to know about what was done: what did not happen as asked
					const said = [];

					if( response.maintenance === false )
						said.push( t('/_admin/theme/restored/maintenance') );

					if( response.design === false )
						said.push( t('/_admin/theme/restored/design') );

					if( response.unfinished === true )
						said.push( t('/_admin/theme/restored/unfinished') );

					// Each side whose built frame stays as a file of the project, since the state holds none and its theme names none, is said by its own sentence; a side that is not known says nothing
					response.kept.forEach( function( side ) {

						if( side === 'header' || side === 'footer' )
							said.push( t('/_admin/theme/restored/kept-'+ side) );
					} );

					// What the theme that came back lacks of what pages and frames name, and the header or the footer of the project that it took over
					if( response.unmet !== undefined )
						activatedSaid( { state : '', maintenance : true, built : true, resting : [], rejected : [], unmet : response.unmet, more : response.more, frames : response.frames } ).forEach( function( line ) { said.push( line ) } );

					panel.reload( function() {
						announce( panel, said );
						Nino.adminUi.say( t('/_admin/theme/restored') );
					} );
				} );
			},
		} );
	};

	// A list of names as one text, and the number of those that were cut off where the answer holds more than it lists
	const listed = function( names, total ) {
		return names.join( ', ' )+ ( total > names.length ? ' '+ Nino.adminUi.format( t('/_admin/theme/more'), total - names.length ) : '' );
	};

	// What an activation did, in sentences: the state that was saved, what did not happen as asked, the parts that rest, and what pages name that the theme does not have. The server names the
	// state, the parts, the blocks and the looks; the words are the panel's
	const activatedSaid = function( response ) {

		const said = [];
		const entry = function( name, named ) { return name+ ' ('+ ( named.pages + named.frames )+ ')' };

		if( response.state !== '' )
			said.push( Nino.adminUi.format( t('/_admin/theme/activated/state'), ofName( response.state ) !== '' ? ofName( response.state ) : response.state ) );

		if( response.maintenance === false )
			said.push( t('/_admin/theme/activated/maintenance') );

		if( response.built === false )
			said.push( t('/_admin/theme/activated/built') );

		if( response.resting.length > 0 )
			said.push( Nino.adminUi.format( t('/_admin/theme/activated/resting'), listed( response.resting.map( function( part ) { return part.part+ ' ('+ part.contract+ ')' } ), response.more.resting ) ) );

		if( response.rejected.length > 0 )
			said.push( Nino.adminUi.format( t('/_admin/theme/activated/rejected'), listed( response.rejected.map( function( block ) { return block.block+ ' ('+ block.why+ ')' } ), response.more.rejected ) ) );

		if( response.unmet.blocks.length > 0 )
			said.push( Nino.adminUi.format( t('/_admin/theme/activated/blocks'), listed( response.unmet.blocks.map( function( block ) { return entry( block.variant !== '' ? block.block+ ' / '+ block.variant : block.block, block ) } ), response.more.blocks ) ) );

		if( response.unmet.looks.length > 0 )
			said.push( Nino.adminUi.format( t('/_admin/theme/activated/looks'), listed( response.unmet.looks.map( function( look ) { return entry( look.component+ ' / '+ look.look, look ) } ), response.more.looks ) ) );

		if( response.unmet.words !== undefined && response.unmet.words.length > 0 )
			said.push( Nino.adminUi.format( t('/_admin/theme/activated/words'), listed( response.unmet.words.map( function( row ) { return row.side+ ' / '+ row.word+ ' ('+ row.pages+ ')' } ), response.more.words ) ) );

		if( response.frames !== undefined && response.frames.adopted.length > 0 )
			said.push( Nino.adminUi.format( t('/_admin/theme/activated/frames'), response.frames.backup ) );

		return said;
	};

	// What the conversion did: one box that says it is done, which backup holds the website as it was and what to look at, with the particulars folded into it - what was replaced, laid and
	// set aside - and a notice of its own for each thing that is no success: a backup that holds the website after the stop, files the backup lacks, pages that are in no menu, blocks that
	// could not be taken out of private/blocks, a maintenance mode that is not on and a theme that was not built. The server names the files and the keys; the words are the panel's
	const convertSaid = function( response ) {

		const why = function( kept ) {

			if( kept.why === 'shipped' || kept.why === 'files' || kept.why === 'unreadable' || kept.why === 'link' || kept.why === 'key' )
				return t( '/_admin/theme/converted/why/'+ kept.why );

			return Nino.adminUi.format( t('/_admin/theme/converted/why/check'), kept.detail !== '' ? kept.detail : kept.why );
		};

		// The backup of a late conversion holds what the stop left: that is no success, and the box does not say the website can be had back as it was
		const late = response.backupKind === 'late';
		const lines = [];
		const warned = [];

		if( response.replaced.length > 0 )
			lines.push( Nino.adminUi.format( t('/_admin/theme/converted/replaced'), response.replaced.join( ', ' ) ) );

		if( response.absent.length > 0 )
			lines.push( Nino.adminUi.format( t('/_admin/theme/converted/absent'), response.absent.join( ', ' ) ) );

		if( response.before.length > 0 )
			lines.push( Nino.adminUi.format( t('/_admin/theme/converted/before'), response.before.join( ', ' ) ) );

		if( response.style === true )
			lines.push( t('/_admin/theme/converted/style') );

		if( response.texts > 0 )
			lines.push( Nino.adminUi.format( t( response.texts === 1 ? '/_admin/theme/converted/words-one' : '/_admin/theme/converted/words' ), response.texts ) );

		if( response.menus.length > 0 )
			lines.push( Nino.adminUi.format( t('/_admin/theme/converted/menus'), response.menus.map( function( put ) { return put.uri+ ' ('+ put.menus.join( ', ' )+ ')' } ).join( ', ' ) ) );

		if( response.blocks.moved.length > 0 )
			lines.push( Nino.adminUi.format( t('/_admin/theme/converted/blocks'), response.blocks.moved.join( ', ' ) ) );

		if( response.blocks.kept.length > 0 )
			lines.push( Nino.adminUi.format( t('/_admin/theme/converted/blocks-kept'), response.blocks.kept.map( function( kept ) { return kept.key+ ' ('+ why( kept )+ ')' } ).join( '; ' ) ) );

		if( late === true )
			warned.push( Nino.adminUi.format( t('/_admin/theme/converted/backup-late'), response.backup ) );

		if( response.lacking.length > 0 )
			warned.push( Nino.adminUi.format( t('/_admin/theme/converted/lacking'), response.lacking.join( ', ' ) ) );

		if( response.menusFailed.length > 0 )
			warned.push( Nino.adminUi.format( t('/_admin/theme/converted/menus-failed'), response.menusFailed.join( ', ' ) ) );

		if( response.blocks.left.length > 0 )
			warned.push( Nino.adminUi.format( t('/_admin/theme/converted/blocks-left'), response.blocks.left.join( ', ' ) ) );

		if( response.maintenance === false )
			warned.push( t('/_admin/theme/converted/maintenance') );

		if( response.built === false )
			warned.push( t('/_admin/theme/converted/built') );

		const box = el( 'div', 'theme-done' );

		box.setAttribute( 'role', 'status' );
		box.appendChild( el( 'p', 'theme-done-text', [ t('/_admin/theme/converted'), late === true ? '' : Nino.adminUi.format( t('/_admin/theme/converted/backup'), response.backup ), t('/_admin/theme/converted/look') ].filter( function( sentence ) { return sentence !== '' } ).join(' ') ) );

		if( lines.length > 0 ) {

			const more = el( 'details', 'theme-done-more' );
			const list = el( 'ul', 'theme-done-list' );

			more.appendChild( el( 'summary', '', t('/_admin/theme/converted/details') ) );
			lines.forEach( function( line ) { list.appendChild( el( 'li', '', line ) ) } );
			more.appendChild( list );
			box.appendChild( more );
		}

		return [ box ].concat( warned );
	};

	// Make the website a theme website, after the question: what is replaced, what stays, what to look at, and that a backup is made first
	const convert = function( offer, mode, panel ) {

		const notes = [];

		if( offer.replaces.length > 0 )
			notes.push( Nino.adminUi.format( t('/_admin/theme/convert/replaced'), offer.replaces.join( ', ' ) ) );

		notes.push( t('/_admin/theme/convert/stays') );

		if( offer.absent.indexOf( 'page-contact' ) !== -1 )
			notes.push( t('/_admin/theme/convert/no-contact') );
		notes.push( t( offer.style === true ? '/_admin/theme/convert/look-style' : '/_admin/theme/convert/look' ) );
		if( offer.stopped !== null && offer.stopped !== undefined )
			notes.push( offer.stopped.there === true ? Nino.adminUi.format( t('/_admin/theme/convert/backup-first'), offer.stopped.backup ) : t('/_admin/theme/convert/backup-late') );
		else
			notes.push( t('/_admin/theme/convert/backup') );

		hardDialog( {
			title		: t('/_admin/theme/convert/title'),
			message	: t('/_admin/theme/convert/message'),
			notes		: notes,
			design	: false,
			mode		: mode,
			onYes		: function( ticks ) {

				panel.call( 'convert', { maintenance : ticks.maintenance }, function( status, response ) {

					if( status !== 200 ) {
						failed( panel, status, response, '/_admin/theme/error/convert' );
						return;
					}

					tellMode( response.mode );

					panel.reload( function() {
						announce( panel, convertSaid( response ) );
						Nino.adminUi.say( t('/_admin/theme/converted') );
					} );
				} );
			},
		} );
	};

	// Take the theme of a state into the own themes. Where the own themes hold the key, the question is Replace or Keep both - with the version and the date of both; a key that a shipped or
	// an installed theme has is kept under the free key beside it without a question, and the toast says so
	const keep = function( state, panel, holder ) {

		const send = function( how ) {

			panel.call( 'state-keep', { id : state.id, how : how }, function( status, response ) {

				if( status !== 200 ) {
					announce( panel, [ Nino.adminUi.api.errorText( status, response, '/_admin/theme/error/keep' ) ] );
					return;
				}

				draw( holder, response, panel );

				if( response.replaced === true )
					Nino.adminUi.say( Nino.adminUi.format( t('/_admin/theme/kept/replaced'), response.key ) );
				else if( response.key !== state.key )
					Nino.adminUi.say( Nino.adminUi.format( t('/_admin/theme/kept/as'), state.key, response.key ) );
				else
					Nino.adminUi.say( Nino.adminUi.format( t('/_admin/theme/kept'), response.key ) );
			} );
		};

		const target = state.target;

		if( target === null || target === undefined || target.own === null ) {
			send( '' );
			return;
		}

		const version = function( text ) { return text !== '' ? text : t('/_admin/theme/version/none') };

		Nino.adminUi.choiceDialog( {
			title		: t('/_admin/theme/keep/title'),
			message	: Nino.adminUi.format( t('/_admin/theme/keep/taken'), state.key, version( target.own.version ), when( target.own.time ), version( state.version ), when( state.time ) ),
			note		: Nino.adminUi.format( t('/_admin/theme/keep/both-help'), target.as )+ ' '+ t('/_admin/theme/keep/replace-help'),
			// The order of the workbench: Cancel, the Escape answer, at the far left; the further answer and the main one at the right - and one button only that is the main one
			choices	: [
				{ value : 'replace', label : t('/_admin/theme/keep/replace'), kind : 'secondary' },
				{ value : 'no', label : t('/_admin/common/label/cancel'), kind : 'secondary' },
				{ value : 'both', label : t('/_admin/theme/keep/both'), kind : 'primary' },
			],
			escape	: 'no',
			onChoose : function( answer ) {

				if( answer === 'replace' || answer === 'both' )
					send( answer );
			},
		} );
	};

	// Delete a state: it cannot be taken back
	const remove = function( state, data, panel, holder ) {

		Nino.adminUi.confirm( 'destructive', {
			title		: t('/_admin/theme/delete/title'),
			message	: Nino.adminUi.format( t('/_admin/theme/delete/message'), when( state.time ) ),
			yes			: t('/_admin/theme/delete/title'),
			no			: t('/_admin/common/label/cancel'),
			visitors	: false,
			onChoose : function( ok ) {

				if( ok !== true )
					return;

				panel.call( 'state-delete', { id : state.id }, function( status, response ) {

					if( status !== 200 ) {
						announce( panel, [ Nino.adminUi.api.errorText( status, response, '/_admin/theme/error/delete' ) ] );
						return;
					}

					draw( holder, response, panel );
					Nino.adminUi.say( t('/_admin/theme/deleted') );
				} );
			},
		} );
	};

	// The rows of the states: the time, what the state was for and which theme it holds; the buttons of a row
	const stateRows = function( data, panel, holder ) {

		return data.states.map( function( state ) {

			const detail = [ occasion( state ) ];

			if( state.whole === true )
				detail.push( ( state.name !== '' ? state.name : state.key )+ ( state.version !== '' ? ' '+ state.version : '' ) );
			else
				detail.push( t('/_admin/theme/state/design-only') );

			const actions = [];

			if( state.whole === true ) {

				actions.push( Nino.adminUi.button( t('/_admin/common/label/restore'), function() { restore( state, data, panel ) }, { kind : 'secondary', small : true } ) );

				// A state of a change that did not end can be put back and is no theme to keep
				if( state.unfinished !== true )
					actions.push( Nino.adminUi.button( t('/_admin/theme/state/keep'), function() { keep( state, panel, holder ) }, { kind : 'secondary', small : true } ) );
			}

			const drop = Nino.adminUi.iconButton( 'trash-2', t('/_admin/common/label/delete'), function() { remove( state, data, panel, holder ) }, { danger : true, small : true } );

			// The title is the word of the action, the label also names the backup by its time: equal cards stand beside each other
			drop.setAttribute( 'aria-label', Nino.adminUi.format( t('/_admin/theme/state/delete-of'), when( state.time ) ) );
			actions.push( drop );

			return {
				key			: state.id,
				title		: when( state.time ),
				detail	: detail.join(' \u00b7 '),
				badge		: state.unfinished === true ? { text : t('/_admin/theme/state/unfinished'), state : 'warn' } : '',
				actions	: actions,
			};
		} );
	};

	// The maintenance mode that a hard change left on: what it is and the button that ends it, for an account that may
	const maintenance = function( data, panel, holder ) {

		const wrap = el( 'div', 'theme-maintenance' );

		wrap.appendChild( Nino.adminUi.notice( t('/_admin/theme/maintenance/on') ) );

		if( data.mode.may === true )
			wrap.appendChild( Nino.adminUi.button( t('/_admin/theme/maintenance/off'), function() {

				panel.call( 'maintenance', { on : false }, function( status, response ) {

					if( status !== 200 ) {
						announce( panel, [ Nino.adminUi.api.errorText( status, response, '/_admin/theme/error/maintenance' ) ] );
						return;
					}

					tellMode( response.mode );

					// The whole panel is drawn anew: the button of a conversion is locked while the mode is on, and is free when it ends
					panel.reload( function() { Nino.adminUi.say( t('/_admin/theme/maintenance/ended') ) } );
				} );
			}, { kind : 'secondary' } ) );

		return wrap;
	};

	// The states and the maintenance mode, drawn from the answer of theme/states
	const draw = function( holder, data, panel ) {

		holder.innerHTML = '';
		tellMode( data.mode );

		if( data.mode.on === true )
			holder.appendChild( maintenance( data, panel, holder ) );

		const section = el( 'section', 'theme-group' );

		section.appendChild( Nino.adminUi.sectionTitle( t('/_admin/theme/states/title') ) );
		section.appendChild( Nino.adminUi.hint( Nino.adminUi.format( t('/_admin/theme/states/hint'), data.keep ) ) );

		if( data.states.length === 0 )
			section.appendChild( Nino.adminUi.emptyState( t('/_admin/theme/states/empty') ) );
		else
			section.appendChild( Nino.adminUi.list( stateRows( data, panel, holder ) ) );

		holder.appendChild( section );
	};

	// Ask for the states and draw them in their place
	const load = function( holder, panel ) {

		panel.call( 'states', {}, function( status, response ) {

			if( status === 200 )
				draw( holder, response, panel );
			else
				Nino.adminUi.showError( holder, status, response, '/_admin/theme/error/states' );
		} );
	};

	// The words of the question and of the failure of an activation, for the one who asks it: its title, its message with the name and the number of the states that stay, the sentence of what it did, and the key of the sentence of its failure
	const activateWords = function( name, keep ) {
		return {
			title		: t('/_admin/theme/activate/title'),
			message	: Nino.adminUi.format( t('/_admin/theme/activate/message'), name, keep ),
			done		: Nino.adminUi.format( t('/_admin/theme/activated'), name ),
			error		: '/_admin/theme/error/activate',
		};
	};

	// What a feature that makes a hard change of its own - a theme taken from a list - uses of this script: the question with its ticks and the weight of the shell, the workbench told the mode,
	// a refusal or failure drawn anew with its sentence, the notices at the top of a screen (the first element of the mount that is marked data-notices, where it has no .theme-body)
	// and the sentences of an activation, and the words of its question
	const hard = { dialog : hardDialog, tell : tellMode, failed : failed, announce : announce, activated : activatedSaid, words : activateWords };

	Nino.admin.theme = Nino.adminUi.panel( {
		uri		: 'theme',
		mount	: 'theme-list',
		action	: 'open',
		show	: 'always',
		render	: function( data, panel ) {

			const mount = panel.mount();

			mount.innerHTML = '';

			// A project with no theme still has its states: one of them may bring a theme back
			if( data.theme === null ) {

				const bare = el( 'div', 'theme-body' );
				const place = el( 'div', 'theme-states' );

				mount.appendChild( bare );
				bare.appendChild( Nino.adminUi.emptyState( t('/_admin/theme/empty') ) );

				// The conversion is offered where the project has pages of its own
				if( data.convert !== null && data.convert !== undefined ) {

					const offer = el( 'div', 'theme-convert' );

					const stopped = data.convert.stopped;

					if( stopped !== null && stopped !== undefined )
						offer.appendChild( Nino.adminUi.notice( stopped.there === true ? Nino.adminUi.format( t('/_admin/theme/convert/stopped'), stopped.backup ) : t('/_admin/theme/convert/stopped-gone') ) );
					else
						offer.appendChild( Nino.adminUi.hint( t('/_admin/theme/convert/hint') ) );

					// A first conversion with the maintenance mode on is refused by the server before any backup: the button is locked, and the reason stands behind the (?) at it. A conversion that began is ended
					// whatever the mode says, so its button stays
					const locked = data.mode.on === true && ( stopped === null || stopped === undefined );
					const start = Nino.adminUi.button( t('/_admin/theme/convert/button'), function() { convert( data.convert, data.mode, panel ) }, { kind : 'primary', disabled : locked } );

					offer.appendChild( start );

					if( locked === true ) {
						start.title = t('/_admin/theme/convert/mode-on');
						offer.appendChild( Nino.adminUi.fieldHelp( t('/_admin/theme/convert/mode-on'), { field : start, name : t('/_admin/theme/convert/button') } ) );
					}
					bare.appendChild( offer );
				}

				bare.appendChild( place );
				load( place, panel );
				return;
			}

			const report = data.report;
			const body = el( 'div', 'theme-body' );
			let told = false;

			mount.appendChild( body );
			body.appendChild( facts( data.theme, report ) );

			if( data.theme.description !== '' )
				body.appendChild( Nino.adminUi.hint( data.theme.description ) );

			// A folder that is no theme: the file, and that the website shows the last good build; a change of several files that did not end: that nothing is built until it is ended
			if( report.problem !== null ) {

				told = true;
				body.appendChild( Nino.adminUi.notice( report.problem.code === 'unfinished' ? t('/_admin/theme/problem/unfinished') : ( report.problem.path !== '' ? Nino.adminUi.format( t('/_admin/theme/problem'), report.problem.path ) : t('/_admin/theme/problem/folder') ) ) );
				body.appendChild( Nino.adminUi.hint( report.problem.own === true ? t('/_admin/theme/why/'+ report.problem.code) : ( report.problem.message !== '' ? report.problem.message : Nino.adminUi.format( t('/_admin/theme/problem/code'), report.problem.code ) ) ) );
			}

			if( report.brand !== null ) {
				told = true;
				body.appendChild( Nino.adminUi.notice( Nino.adminUi.format( t('/_admin/theme/brand'), report.brand ) ) );
			}

			if( report.foreign === true ) {
				told = true;
				body.appendChild( Nino.adminUi.notice( t('/_admin/theme/foreign') ) );
			}

			if( report.resting.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/resting'), resting( report ), report.more.resting ) );
			}

			if( report.dropped.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/dropped'), dropped( report ), report.more.dropped ) );
			}

			// A block of the theme that the kernel does not list: one line for each, with the kernel's reason
			report.rejected.forEach( function( block ) {
				told = true;
				body.appendChild( Nino.adminUi.notice( Nino.adminUi.format( t('/_admin/theme/rejected'), block.block, block.why ) ) );
			} );

			if( report.more.rejected > report.rejected.length )
				body.appendChild( Nino.adminUi.hint( Nino.adminUi.format( t('/_admin/theme/more'), report.more.rejected - report.rejected.length ) ) );

			if( report.absent.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/absent'), lines( report.absent ), report.more.absent ) );
			}

			if( report.skipped.length > 0 ) {
				told = true;
				body.appendChild( group( t('/_admin/theme/section/skipped'), lines( report.skipped ), report.more.skipped ) );
			}

			if( told === false )
				body.appendChild( Nino.adminUi.hint( t('/_admin/theme/nothing') ) );

			const holder = el( 'div', 'theme-states' );

			body.appendChild( holder );
			load( holder, panel );
		},
	} );

	Nino.admin.theme.hard = hard;

} )( window, document );

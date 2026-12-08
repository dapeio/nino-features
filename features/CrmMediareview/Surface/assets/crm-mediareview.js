/**
 *	CrmMediareview		The comments on the audio and video files of the clients and the approvals of their versions on the surface of the CRM, the script of the package crm-mediareview. It docks to the places the surface and the script of
 *						crm-files offer and to no other: Nino.crm.files (a column that counts the comments of a file, a line under a file that holds the thread of its comments and the mark of its approval, a mark beside a title that says how
 *						many comments are open), the block of the overview, the line of what needs the owner (the approvals of the last days) and a column of the list of the projects. What is drawn is the answer of the actions of the package
 *						(crm-mediareview/*, POST /crm/api) and what the hook of the rows of crm-files said of a file (file.packages['crm-mediareview']: total, open and approved).
 *
 *						The thread of a file is the place the owner hears what a comment says: a comment names a second of a track, the line carries the audio or video element of the browser with the address of the file (file.url of crm-files), and
 *						a click on a time takes the element to that second and plays from there. The owner answers the comment the member spoke last (the mail box says whether that member is mailed), marks a comment of a member done
 *						or open and deletes a comment - it goes with its answers - after a question.
 *
 *						Nothing that came from the server is ever written as markup: the texts of the comments, the names of the members and of the files go in with textContent or as the value of a control. A page that has no data block of the
 *						package, or no Nino.crm.files, draws nothing of it.
 */

( function( wn ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-mediareview' );
	const KEY = 'crm-mediareview';

	// What is typed and what is open outlives the lists that are drawn anew: the answer to a comment by its id, the threads that are open by the id of their file
	const own = crm.state.own( KEY, { replies : {}, shown : {} } );

	// The state of a file as a list drew it, by the object of the row: a list that is read anew has new rows and starts from what the server says
	const states = new WeakMap();

	const PROJECT = /^[A-Za-z0-9][A-Za-z0-9_-]{0,99}$/;

	/**
	 *	@return		{boolean}									Whether the page has the part of the package in its data block: the package is on
	 */
	const on = function() {

		const data = kit.data( KEY );

		return data !== null && typeof data === 'object';
	};

	/**
	 *	@param		{Object}	file						A row of a list of files
	 *
	 *	@return		{boolean}									Whether the file is audio or video, which is all a comment is about
	 */
	const isMedium = function( file ) {
		return file !== null && typeof file === 'object' && typeof file.mime === 'string' && /^(audio|video)\//.test( file.mime ) === true;
	};

	/**
	 *	@param		{*}				address
	 *
	 *	@return		{string}									The address of a file the player may take: a path of the site that is no address of another host, or an https address; '' for anything else
	 */
	const playable = function( address ) {
		return typeof address === 'string' && ( /^\/(?!\/)[^\\\s]*$/.test( address ) === true || /^https:\/\/[^\\\s]+$/.test( address ) === true ) ? address : '';
	};

	/**
	 *	@param		{number}	number
	 *
	 *	@return		{string}									Two digits
	 */
	const pad = function( number ) {
		return String( number ).padStart( 2, '0' );
	};

	/**
	 *	@param		{number}	seconds
	 *
	 *	@return		{string}									m:ss, or h:mm:ss from an hour on
	 */
	const clockText = function( seconds ) {

		const whole = Math.floor( Math.max( 0, seconds ) );
		const hours = Math.floor( whole / 3600 );
		const minutes = Math.floor( whole % 3600 / 60 );

		return ( hours > 0 ? hours+ ':'+ pad( minutes ) : String( minutes ) )+ ':'+ pad( whole % 60 );
	};

	/**
	 *	What the hook of the rows said of a file, as numbers and a text where it is that: the part of the package in file.packages
	 *
	 *	@param		{Object}	file
	 *
	 *	@return		{Object}									total, open and approved ({ at, by } or null)
	 */
	const partOf = function( file ) {

		const part = file.packages !== null && typeof file.packages === 'object' && file.packages[KEY] !== null && typeof file.packages[KEY] === 'object' ? file.packages[KEY] : {};
		const whole = function( value ) { return Number.isInteger( value ) === true && value >= 0 ? value : 0 };
		const said = part.approved !== null && typeof part.approved === 'object' && typeof part.approved.at === 'string' ? part.approved : null;

		return { total : whole( part.total ), open : whole( part.open ), approved : said === null ? null : { at : said.at, by : typeof said.by === 'string' ? said.by : '' } };
	};

	/**
	 *	What the page keeps of one file: its counts, the thread when it was read, and the nodes that show the counts and have to follow them
	 *
	 *	@param		{Object}	file
	 *
	 *	@return		{Object}
	 */
	const stateOf = function( file ) {

		let known = states.get( file );

		if( known === undefined ) {

			const part = partOf( file );

			known = { file : file, total : part.total, open : part.open, approved : part.approved, thread : null, media : null, stale : false, redraw : null, counters : [], marks : [], openers : [], line : null, status : null };
			states.set( file, known );
		}

		return known;
	};

	/**
	 *	What a file keeps of the nodes it was drawn with: the ones that are still on the page, where the browser can say it - a list that was drawn anew leaves its old nodes behind
	 *
	 *	@param		{Array}		list						Nodes, or marks that hold a node
	 *	@param		{Object}	[next]					The one that is added: not kept twice
	 *
	 *	@return		{Array}
	 */
	const alive = function( list, next ) {
		return list.filter( function( one ) { return one !== next && ( one.node === undefined ? one : one.node ).isConnected !== false } );
	};

	/**
	 *	Write the numbers where they stand once more: the counter of the file, the label of its opener and the marks of the titles it is a version of
	 *
	 *	@param		{Object}	st
	 *
	 *	@return		{void}
	 */
	const paint = function( st ) {

		st.counters.forEach( function( node ) {
			node.textContent = kit.t( 'mediareview.count', st.open, st.total );
			node.title = kit.t( 'mediareview.count-title', st.open, st.total );
			node.classList.toggle( 'open', st.open > 0 );
			node.classList.toggle( 'muted', st.total === 0 );
		} );

		st.openers.forEach( function( node ) { node.textContent = openerText( st ) } );
		st.marks.forEach( function( mark ) { paintMark( mark ) } );
	};

	/**
	 *	@param		{Object}	st
	 *
	 *	@return		{string}									The word on the button that opens the thread of a file
	 */
	const openerText = function( st ) {
		return st.total > 0 ? kit.t( 'mediareview.thread-comments', st.total ) : kit.t( 'mediareview.thread-approval' );
	};

	/**
	 *	Write the number of a mark beside a title: the open comments on all its versions; the mark is gone where none is open
	 *
	 *	@param		{Object}	mark						node and the states of the versions
	 *
	 *	@return		{void}
	 */
	const paintMark = function( mark ) {

		const open = mark.states.reduce( function( sum, one ) { return sum+ one.open }, 0 );

		mark.node.textContent = kit.t( 'mediareview.mark-open', open );
		mark.node.hidden = open === 0;
	};

	/**
	 *	The open and the total of the comments of a file, counted from the thread that was read: a comment of a member that the owner has not marked done is open
	 *
	 *	@param		{Object}	st
	 *
	 *	@return		{void}
	 */
	const recount = function( st ) {

		const all = st.thread.comments.reduce( function( list, comment ) { return list.concat( [ comment ], comment.answers ) }, [] );

		st.total = all.length;
		st.open = all.filter( function( comment ) { return comment.by.kind === 'member' && comment.done !== true } ).length;
		paint( st );
	};

	/**
	 *	@param		{*}				body
	 *
	 *	@return		{boolean}									Whether what the server answered for the comments of a file has the form the thread is drawn from
	 */
	const threadShape = function( body ) {

		const one = function( comment ) {
			return comment !== null && typeof comment === 'object' && typeof comment.id === 'string' && typeof comment.text === 'string' && comment.by !== null && typeof comment.by === 'object' && typeof comment.by.kind === 'string'
				&& ( comment.at === null || Number.isFinite( comment.at ) === true ) && ( comment.created === undefined || typeof comment.created === 'string' );
		};

		return body !== null && typeof body === 'object' && Array.isArray( body.comments ) === true && body.comments.every( function( comment ) {
			return one( comment ) === true && Array.isArray( comment.answers ) === true && comment.answers.every( one );
		} );
	};

	/**
	 *	Say what went wrong in the line of the thread, where the person looks, and in the toast
	 *
	 *	@param		{Object}	st
	 *	@param		{Object}	answer					The answer of the endpoint that is no success
	 *	@param		{string}	fallback				The key of the word for what was being done
	 *
	 *	@return		{string}									The sentence
	 */
	const refused = function( st, answer, fallback ) {

		const text = kit.failed( answer, fallback );

		if( st.status !== null ) {
			st.status.textContent = text;
			st.status.hidden = false;
		}

		return text;
	};

	/**
	 *	@param		{Object}	answer					The answer of the endpoint that is no success
	 *
	 *	@return		{boolean}									Whether the server may have done what was asked all the same: the database held when it was written, or no answer came
	 */
	const unsureOf = function( answer ) {
		return answer.status === 0 || ( answer.body !== null && typeof answer.body === 'object' && answer.body.code === 'crm_busy_unsure' );
	};

	/**
	 *	Read the thread of a file from the server once more and draw its list anew - after an answer that does not say whether the server did what was asked. What was typed stays in its field, except a text the server
	 *	has as an answer already. A read that fails leaves the file marked stale: the next press on a button that changes it reads first
	 *
	 *	@param		{Object}	st
	 *	@param		{Object}	[sent]					comment (the id) and text of an answer that was sent
	 *
	 *	@return		{Promise}									Whether the thread was read
	 */
	const reread = function( st, sent ) {

		return kit.api( 'crm-mediareview/comments', { file : st.file.id } ).then( function( answer ) {

			if( answer.ok !== true || threadShape( answer.body ) === false ) {
				st.stale = true;
				return false;
			}

			const known = {};

			st.thread.comments.forEach( function( comment ) { comment.answers.forEach( function( one ) { known[one.id] = true } ) } );
			st.thread = answer.body;
			st.stale = false;

			if( sent !== undefined )
				st.thread.comments.forEach( function( comment ) {
					if( comment.id === sent.comment && comment.answers.some( function( one ) { return known[one.id] !== true && one.by.kind === 'owner' && one.text === sent.text } ) === true )
						delete own.replies[sent.comment];
				} );

			if( st.status !== null ) {
				st.status.textContent = kit.t( 'mediareview.reread' );
				st.status.hidden = false;
			}

			recount( st );

			if( st.redraw !== null )
				st.redraw();

			return true;
		} );
	};

	/**
	 *	The player of a file that cannot be played - the bytes are not there for this account, or are no medium - is a sentence, and the times of the comments are text: nothing is left that does nothing
	 *
	 *	@param		{Object}	st
	 *
	 *	@return		{void}
	 */
	const unplayable = function( st ) {

		const media = st.media;

		if( media === null )
			return;

		const note = kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'mediareview.player-error' ) } );
		const holder = media.parentNode;

		media.replaceWith( note );
		st.media = null;

		if( holder !== null )
			holder.querySelectorAll( 'button[data-seek]' ).forEach( function( button ) {
				button.replaceWith( kit.el( 'span', { class : 'num cm-at', text : button.textContent } ) );
			} );
	};

	/**
	 *	The line that says what went wrong, empty and out of sight until something does
	 *
	 *	@param		{Object}	st
	 *
	 *	@return		{void}
	 */
	const resolved = function( st ) {

		if( st.status !== null ) {
			st.status.textContent = '';
			st.status.hidden = true;
		}
	};

	/**
	 *	Take the player to a second and play from there
	 *
	 *	@param		{Object}	st
	 *	@param		{number}	at							Seconds
	 *
	 *	@return		{void}
	 */
	const seek = function( st, at ) {

		const media = st.media;

		if( media === null || Number.isFinite( at ) === false || at < 0 )
			return;

		media.currentTime = at;

		const played = typeof media.play === 'function' ? media.play() : null;

		// A browser that does not let a page play on its own leaves the player where the click took it
		if( played !== null && played !== undefined && typeof played.catch === 'function' )
			played.catch( function() {} );
	};

	/**
	 *	@param		{Object}	by							kind, id and label of a comment
	 *
	 *	@return		{string}									Who wrote it: the owner, the member by name, a member whose name is not known, or one whose account is gone
	 */
	const whoOf = function( by ) {

		if( by.kind === 'owner' )
			return kit.t( 'mediareview.by-owner' );

		if( typeof by.label === 'string' && by.label !== '' )
			return by.label;

		return kit.t( by.id === '' ? 'mediareview.by-former' : 'mediareview.by-member' );
	};

	/**
	 *	One comment or one answer with the box that settles it - for a comment of a member: what the owner writes is never open, there is nothing to settle - and the button that deletes it
	 *
	 *	@param		{Object}	st
	 *	@param		{Object}	comment					As the action has it: id, by, at, text, done, created and, for a comment, answers
	 *	@param		{Object}	[parent]				The comment this is an answer to
	 *	@param		{Function}	redraw					Draws the thread anew after a deletion
	 *
	 *	@return		{Object}
	 */
	const commentItem = function( st, comment, parent, redraw ) {

		const who = whoOf( comment.by );
		const box = kit.el( 'input', { type : 'checkbox', checked : comment.done === true, dataset : { done : comment.id }, 'aria-label' : kit.t( 'mediareview.done-of', who ), on : { change : function( event ) {

			const input = event.target;

			// A thread that may be out of date is read before a box is changed: what the server holds is what the box shows
			if( st.stale === true ) {
				input.checked = comment.done === true;
				input.disabled = true;
				reread( st ).then( function() { input.disabled = false } );
				return;
			}

			input.disabled = true;

			kit.api( 'crm-mediareview/done', { file : st.file.id, id : comment.id } ).then( function( answer ) {

				input.disabled = false;

				if( answer.ok === true && answer.body !== null && typeof answer.body === 'object' && answer.body.comment !== null && typeof answer.body.comment === 'object' ) {
					comment.done = answer.body.comment.done === true;
					input.checked = comment.done;
					resolved( st );
					recount( st );
					return;
				}

				input.checked = comment.done === true;
				refused( st, answer, 'mediareview.error-done' );

				if( unsureOf( answer ) === true )
					reread( st );
			} );
		} } } );

		const remove = kit.el( 'button', { type : 'button', class : 'btn sm quiet danger', dataset : { delete : comment.id }, text : kit.t( 'mediareview.delete' ), 'aria-label' : kit.t( 'mediareview.delete-of', who ), on : { click : function() {

			const answers = parent === undefined && Array.isArray( comment.answers ) === true ? comment.answers.length : 0;
			let gone = false;

			kit.dialog( { title : kit.t( 'mediareview.delete-title' ), text : kit.t( parent !== undefined ? 'mediareview.delete-text-answer' : ( answers === 0 ? 'mediareview.delete-text' : ( answers === 1 ? 'mediareview.delete-text-one' : 'mediareview.delete-text-many' ) ), who, answers ),
				yes : kit.t( 'mediareview.delete' ), danger : true, run : function() {

					return kit.api( 'crm-mediareview/delete', { file : st.file.id, id : comment.id } ).then( function( answer ) {

						if( answer.ok !== true )
							return kit.errorText( answer, 'mediareview.error-delete' );

						gone = true;
						return true;
					} );
				} } ).then( function() {

				if( gone === false )
					return;

				const list = parent === undefined ? st.thread.comments : parent.answers;
				const at = list.indexOf( comment );

				if( at !== -1 )
					list.splice( at, 1 );

				delete own.replies[comment.id];
				kit.unsaver( 'mediareview-reply-'+ comment.id );
				resolved( st );
				recount( st );

				// The focus goes to the next entry, else the previous one, else the comment the answer was under, else the line that says there is none
				const box = redraw();
				const near = list[at] !== undefined ? list[at] : list[at - 1];
				const target = near !== undefined ? box.querySelector( 'li[data-comment="'+ near.id+ '"]' ) : ( parent !== undefined ? box.querySelector( 'li[data-comment="'+ parent.id+ '"]' ) : box.querySelector( 'p' ) );

				if( target !== null )
					target.focus();

				kit.toast( kit.t( 'mediareview.deleted' ) );
			} );
		} } } );

		const time = comment.at === null || comment.at === undefined ? null : ( st.media === null
			? kit.el( 'span', { class : 'num cm-at', text : clockText( comment.at ) } )
			: kit.el( 'button', { type : 'button', class : 'num cm-at', dataset : { seek : comment.id }, text : clockText( comment.at ), 'aria-label' : kit.t( 'mediareview.seek', clockText( comment.at ) ), on : { click : function() { seek( st, comment.at ) } } } ) );

		return kit.el( 'li', { class : 'cm', tabindex : '-1', dataset : { comment : comment.id } },
			kit.el( 'div', { class : 'cm-head' },
				time,
				kit.el( 'strong', { text : who } ),
				kit.el( 'span', { class : 'muted', text : kit.stamp( comment.created ) } ),
				comment.by.kind === 'member' ? kit.el( 'label', { class : 'check sf' }, box, ' '+ kit.t( 'mediareview.done' ) ) : null,
				remove ),
			kit.el( 'p', { class : 'cm-text', text : comment.text } ) );
	};

	/**
	 *	The member a thread is answered to: the one who spoke last, the comment or its latest answer by a member - null where none of them has an account that is known (the address is the account's, and nobody else is mailed)
	 *
	 *	@param		{Object}	comment					A comment with its answers
	 *
	 *	@return		{Object|null}
	 */
	const answeredTo = function( comment ) {

		const members = [ comment ].concat( comment.answers ).filter( function( each ) { return each.by.kind === 'member' } );
		const last = members.length === 0 ? null : members[members.length - 1];

		return last !== null && last.by.id !== '' ? last : null;
	};

	/**
	 *	One comment of the thread with its answers and the form that answers it: the text, the box that says whether the member is mailed (on, where the settings of the owner say so) and the button. The answer is put in the thread, and
	 *	only this comment is drawn anew, so that what is typed under the others stays; what is typed stays with the page while the answer is not sent
	 *
	 *	@param		{Object}	st
	 *	@param		{Object}	comment
	 *	@param		{Function}	redraw					Draws the whole thread anew
	 *
	 *	@return		{Object}
	 */
	const threadItem = function( st, comment, redraw ) {

		const item = commentItem( st, comment, undefined, redraw );
		const target = answeredTo( comment );
		const length = Number.isInteger( st.thread.length ) === true && st.thread.length > 0 ? st.thread.length : 2000;
		const area = kit.el( 'textarea', { class : 'area', rows : 2, 'aria-label' : kit.t( 'mediareview.reply-text' ), dataset : { reply : comment.id }, value : typeof own.replies[comment.id] === 'string' ? own.replies[comment.id] : '', on : { input : function() {
			own.replies[comment.id] = area.value;
		} } } );
		const slot = 'mediareview-reply-'+ comment.id;
		const mail = kit.el( 'input', { type : 'checkbox', checked : target !== null && st.thread.notify === true, disabled : target === null, dataset : { replyMail : comment.id } } );
		const send = kit.el( 'button', { type : 'button', class : 'btn sm primary', text : kit.t( 'mediareview.reply-send' ), dataset : { replySend : comment.id }, on : { click : function() {

			const text = area.value.trim();

			if( text === '' ) {
				area.focus();
				return;
			}

			// A thread that may be out of date is read first: an answer that went through shows in it, and is not sent twice
			if( st.stale === true ) {
				send.disabled = true;
				reread( st, { comment : comment.id, text : text } ).then( function() { send.disabled = false } );
				return;
			}

			const notify = target !== null && mail.checked === true;

			send.disabled = true;

			kit.api( 'crm-mediareview/answer', { file : st.file.id, parent : ( target === null ? comment : target ).id, text : text, notify : notify } ).then( function( answer ) {

				if( answer.ok !== true || answer.body === null || typeof answer.body !== 'object' || answer.body.comment === null || typeof answer.body.comment !== 'object' ) {
					refused( st, answer, 'mediareview.error-reply' );

					// Whether the answer is saved is not known: the thread is read before the button can send once more
					if( unsureOf( answer ) === true )
						reread( st, { comment : comment.id, text : text } ).then( function() { send.disabled = false } );
					else
						send.disabled = false;

					return;
				}

				send.disabled = false;
				delete own.replies[comment.id];
				kit.unsaver( slot );
				comment.answers.push( Object.assign( { answers : [], done : false, created : '', at : null }, answer.body.comment ) );
				resolved( st );
				recount( st );
				const fresh = threadItem( st, comment, redraw );

				item.replaceWith( fresh );
				fresh.querySelector( 'textarea' ).focus();
				kit.toast( kit.t( notify === false ? 'mediareview.reply-sent' : ( answer.body.mailed > 0 ? 'mediareview.reply-mailed' : 'mediareview.reply-not-mailed' ) ), notify === true && answer.body.mailed === 0 );
			} );
		} } } );

		// What is typed is asked about where the page is left: a link, the reload, the key of the shell
		kit.saver( slot, area, function() { send.click() }, function() { return area.isConnected !== false && area.value.trim() !== '' }, function() { return send.disabled }, true, function() { delete own.replies[comment.id] } );

		if( comment.answers.length > 0 )
			item.appendChild( kit.el( 'ul', { class : 'cm-answers' }, comment.answers.map( function( answer ) { return commentItem( st, answer, comment, redraw ) } ) ) );

		item.appendChild( kit.el( 'div', { class : 'cm-reply' },
			area,
			kit.charCount( area, length, 'cm-count-'+ comment.id ),
			kit.el( 'div', { class : 'cm-reply-bar' },
				kit.el( 'label', { class : 'check sf' }, mail, ' '+ kit.t( 'mediareview.reply-mail' ) ),
				send ) ) );

		return item;
	};

	/**
	 *	The approval of the version, as the thread has it: when, by whom and what the customer wrote
	 *
	 *	@param		{Object}	approval				As the action has it: at, member ( name, email ) and note
	 *
	 *	@return		{Object}
	 */
	const approvalBox = function( approval ) {

		const member = approval.member !== null && typeof approval.member === 'object' ? approval.member : {};
		const by = typeof member.name === 'string' && member.name !== '' ? member.name : ( typeof member.email === 'string' ? member.email : '' );

		return kit.el( 'div', { class : 'cm-approval', dataset : { approval : 'on' } },
			kit.el( 'p', {}, kit.badge( 'ok', kit.t( 'mediareview.approved' ) ), ' ', kit.t( by === '' ? 'mediareview.approved-at' : 'mediareview.approved-line', kit.stamp( approval.at ), by ) ),
			typeof approval.note === 'string' && approval.note !== '' ? kit.el( 'p', { class : 'cm-note' }, kit.el( 'span', { class : 'muted', text : kit.t( 'mediareview.approved-note' )+ ' ' } ), kit.el( 'span', { class : 'cm-text', text : approval.note } ) ) : null,
			kit.el( 'p', { class : 'state-note', text : kit.t( 'mediareview.approved-closed' ) } ) );
	};

	/**
	 *	Draw the thread of a file in its place: the line that says what went wrong, the approval, the player and the list of the comments
	 *
	 *	@param		{Object}	st
	 *	@param		{Object}	holder
	 *
	 *	@return		{void}
	 */
	const drawThread = function( st, holder ) {

		const thread = st.thread;
		const file = st.file;
		const address = playable( file.url );
		const fine = thread.file !== null && typeof thread.file === 'object' && thread.file.playable === true && address !== '';

		kit.clear( holder );

		st.status = kit.el( 'p', { class : 'state-note bad', role : 'alert', hidden : true, dataset : { status : file.id } } );
		holder.appendChild( st.status );

		if( thread.approval !== null && typeof thread.approval === 'object' )
			holder.appendChild( approvalBox( thread.approval ) );

		if( fine === true ) {
			st.media = kit.el( /^video\//.test( file.mime ) === true ? 'video' : 'audio', { class : 'cm-media', controls : '', preload : 'metadata', src : address, 'aria-label' : kit.t( 'mediareview.player', file.name ), dataset : { player : file.id }, on : { error : function() { unplayable( st ) } } } );
			holder.appendChild( st.media );
		}
		else {
			st.media = null;
			holder.appendChild( kit.el( 'p', { class : 'state-note', text : kit.t( 'mediareview.unplayable' ) } ) );
		}

		if( kit.data( KEY ).portal !== true )
			holder.appendChild( kit.el( 'p', { class : 'state-note', text : kit.t( 'mediareview.portal-off' ) } ) );

		const list = kit.el( 'div', { class : 'cm-box' } );
		const redraw = function() { return drawList( st, list ) };

		st.redraw = redraw;
		holder.appendChild( list );
		redraw();
	};

	/**
	 *	The comments of a file in their box, or the line that there are none
	 *
	 *	@param		{Object}	st
	 *	@param		{Object}	box
	 *
	 *	@return		{Object}										The box
	 */
	const drawList = function( st, box ) {

		kit.clear( box );

		if( st.thread.comments.length === 0 ) {
			box.appendChild( kit.el( 'p', { class : 'state-note', tabindex : '-1', text : kit.t( 'mediareview.thread-none' ) } ) );
			return box;
		}

		// The items of the list go through the same function once more after a deletion; the player is not part of the box and keeps playing
		box.appendChild( kit.el( 'ul', { class : 'cm-list' }, st.thread.comments.map( function( comment ) {
			return threadItem( st, comment, function() { return drawList( st, box ) } );
		} ) ) );

		return box;
	};

	/**
	 *	Read the comments of a file and draw them in the holder: the answer is kept with the file, and a read that failed leaves its sentence in the holder, and the next opening of the thread reads it once more
	 *
	 *	@param		{Object}	st
	 *	@param		{Object}	holder
	 *
	 *	@return		{Promise}
	 */
	const readThread = function( st, holder ) {

		if( st.thread === null ) {
			kit.clear( holder );
			holder.appendChild( kit.el( 'p', { class : 'state-note', role : 'status', text : kit.t( 'page.loading' ) } ) );
		}

		return kit.api( 'crm-mediareview/comments', { file : st.file.id } ).then( function( answer ) {

			if( answer.ok !== true || threadShape( answer.body ) === false ) {

				if( st.thread !== null )
					return;

				kit.clear( holder );
				st.status = kit.el( 'p', { class : 'state-note bad', role : 'alert', dataset : { status : st.file.id }, text : answer.ok === true ? kit.t( 'mediareview.error-comments' ) : kit.errorText( answer, 'mediareview.error-comments' ) } );
				holder.appendChild( st.status );

				if( answer.ok !== true && answer.handled !== true )
					kit.toast( st.status.textContent, true );

				return;
			}

			st.thread = answer.body;
			recount( st );
			drawThread( st, holder );
		} );
	};

	/**
	 *	The mark of an approval in the line of a file: the badge and the day and the name of the member, as the rows told it
	 *
	 *	@param		{Object}	approved				at and by
	 *
	 *	@return		{Object}
	 */
	const approvedMark = function( approved ) {

		return kit.el( 'span', { class : 'cm-approved', dataset : { approved : 'on' } },
			kit.badge( 'ok', kit.t( 'mediareview.approved' ) ), ' ',
			kit.el( 'span', { class : 'state-note', text : kit.t( approved.by === '' ? 'mediareview.approved-at' : 'mediareview.approved-line', kit.stamp( approved.at ), approved.by ) } ) );
	};

	/**
	 *	The line under an audio or video file: the mark of its approval and the button that opens the thread of its comments
	 *
	 *	@param		{Object}	file
	 *
	 *	@return		{Object|null}
	 */
	const lineOf = function( file ) {

		if( on() === false || isMedium( file ) === false )
			return null;

		const st = stateOf( file );

		// A file nobody said a word of and nobody approved has no line
		if( st.total === 0 && st.approved === null )
			return null;

		const holder = kit.el( 'div', { class : 'cm-thread', hidden : true, dataset : { thread : file.id } } );
		const opener = kit.el( 'button', { type : 'button', class : 'btn sm quiet', 'aria-expanded' : 'false', dataset : { comments : file.id }, text : openerText( st ) } );

		const show = function( opening ) {

			holder.hidden = opening === false;
			opener.setAttribute( 'aria-expanded', opening === true ? 'true' : 'false' );

			if( opening === true )
				own.shown[file.id] = true;
			else
				delete own.shown[file.id];

			// The thread is read when it is opened, and anew each time: the customers write while the page stands. What is there is kept on the screen while it is read, and a thread that cannot be read leaves what it had
			if( opening === true )
				readThread( st, holder );
		};

		opener.addEventListener( 'click', function() { show( holder.hidden === true ) } );
		st.openers = alive( st.openers, opener ).concat( [ opener ] );

		const line = kit.el( 'div', { class : 'cm-line' },
			kit.el( 'div', { class : 'cm-bar' }, st.approved === null ? null : approvedMark( st.approved ), opener ),
			holder );

		// A thread that was open when the list was drawn anew is open as it was
		if( own.shown[file.id] === true && st.thread !== null ) {
			holder.hidden = false;
			opener.setAttribute( 'aria-expanded', 'true' );
			drawThread( st, holder );
		}
		else if( own.shown[file.id] === true )
			show( true );

		return line;
	};

	/**
	 *	The counter of a file: open and all comments; nothing for a file that is no medium
	 *
	 *	@param		{Object}	file
	 *
	 *	@return		{Object|null}
	 */
	const counterOf = function( file ) {

		if( on() === false || isMedium( file ) === false )
			return null;

		const st = stateOf( file );
		const node = kit.el( 'span', { class : 'cm-count', dataset : { count : file.id } } );

		st.counters = alive( st.counters, node ).concat( [ node ] );
		paint( st );

		return node;
	};

	/**
	 *	The mark beside the title of files: how many comments of its versions are open
	 *
	 *	@param		{string}	title
	 *	@param		{Array}		files						The files of the title
	 *
	 *	@return		{Object|null}
	 */
	const markOf = function( title, files ) {

		const media = Array.isArray( files ) === true ? files.filter( isMedium ) : [];

		if( on() === false || media.length === 0 )
			return null;

		const parts = media.map( stateOf );
		const mark = { node : kit.el( 'span', { class : 'badge b-warn cm-mark', dataset : { mark : 'open' } } ), states : parts };

		parts.forEach( function( one ) { one.marks = alive( one.marks, mark ).concat( [ mark ] ) } );
		paintMark( mark );

		return mark.node;
	};

	// --- The points of crm-files ----------------------------------------------------------------------------------------

	// A page whose crm-files has no such points - the package is on without it - draws no column, line or mark
	if( crm.files !== undefined && crm.files !== null ) {

		crm.files.addColumn( { key : 'comments', head : function( page ) { return page.t( 'mediareview.col-head' ) }, rank : 300, align : 'r', cell : function( page, file ) { return counterOf( file ) } } );
		crm.files.addRow( { key : 'comments', rank : 100, draw : function( page, file ) { return lineOf( file ) } } );
		crm.files.addTitleMark( { key : 'comments-open', rank : 100, draw : function( page, title, files ) { return markOf( title, files ) } } );
	}

	// --- The list of the projects ---------------------------------------------------------------------------------------

	// The open comments of the files of a project, which the server says with the figure comments_open of each row: no number where the index of the files cannot be read
	crm.lists.addColumn( 'project', { key : 'comments', head : function( page ) { return page.t( 'mediareview.col-head' ) }, rank : 300, align : 'r', cell : function( page, row ) {

		if( on() === false )
			return null;

		if( Number.isInteger( row.comments_open ) === false )
			return page.el( 'span', { class : 'muted', title : page.t( 'mediareview.col-unknown' ), text : '–' } );

		return page.el( 'span', { class : 'cm-count'+ ( row.comments_open > 0 ? ' open' : ' muted' ), title : page.t( 'mediareview.col-open-title', row.comments_open ), dataset : { comments : String( row.id ) }, text : String( row.comments_open ) } );
	} } );

	// --- The overview ---------------------------------------------------------------------------------------------------

	crm.overview.addBlock( { key : 'mediareview-comments', rank : 450, size : 'full', draw : function( page, overview ) {

		const part = overview.packages !== null && typeof overview.packages === 'object' && overview.packages[KEY] !== null && typeof overview.packages[KEY] === 'object' ? overview.packages[KEY] : null;

		if( on() === false || part === null )
			return null;

		if( part.index !== true )
			return page.el( 'div', { class : 'card pad', id : 'mediareview-comments' }, page.el( 'h3', { text : page.t( 'mediareview.block-title' ) } ), page.el( 'p', { class : 'state-note', text : page.t( 'mediareview.block-unread' ) } ) );

		if( Number.isInteger( part.count ) === false || part.count === 0 || Array.isArray( part.list ) === false )
			return null;

		return page.el( 'div', { class : 'card pad', id : 'mediareview-comments' },
			page.el( 'h3', { text : page.t( 'mediareview.block-title' ) } ),
			page.el( 'p', { class : 'state-note', text : page.t( part.count === 1 ? 'mediareview.block-one' : ( part.files === 1 ? 'mediareview.block-few' : 'mediareview.block-many' ), part.count, part.files ) } ),
			page.el( 'ul', { class : 'list-mini' }, part.list.map( function( one ) {

				const text = typeof one.project_title === 'string' && one.project_title !== '' ? String( one.name )+ ' · '+ one.project_title : String( one.name );

				return page.el( 'li', { dataset : { file : String( one.file ) } },
					page.el( 'span', {}, typeof one.project === 'string' && PROJECT.test( one.project ) === true ? page.link( '#project-'+ one.project+ '-files', text ) : text ),
					page.el( 'span', { class : 'r', text : page.t( 'mediareview.mark-open', one.count ) } ) );
			} ) ) );
	} } );

	// The approvals of the last days: one line that counts them, and under it a line for each of the newest versions with the project it is in
	crm.overview.addNeed( { key : 'approved', draw : function( page, need ) {

		if( on() === false || Array.isArray( need.items ) === false )
			return null;

		const lines = [ page.el( 'li', { id : 'needs-approved' }, page.el( 'span', {}, page.el( 'span', { class : 'dot good' } ), page.t( need.count === 1 ? 'mediareview.need-approved-one' : 'mediareview.need-approved-many', need.count ), ' · '+ page.t( 'mediareview.need-days', need.days ) ) ) ];

		need.items.forEach( function( one ) {

			const text = typeof one.project_title === 'string' && one.project_title !== '' ? String( one.name )+ ' · '+ one.project_title : String( one.name );

			lines.push( page.el( 'li', { class : 'sub', dataset : { file : String( one.file ) } },
				page.el( 'span', {}, typeof one.project === 'string' && PROJECT.test( one.project ) === true ? page.link( '#project-'+ one.project+ '-files', text ) : text,
					typeof one.client_title === 'string' && one.client_title !== '' ? page.el( 'span', { class : 'muted', text : ' · '+ one.client_title } ) : null,
					page.el( 'span', { class : 'muted', text : ' · '+ page.stamp( one.at ) } ) ) ) );
		} );

		return lines;
	} } );

}( window ) );

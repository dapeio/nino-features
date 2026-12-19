/**
 *	CrmPortal		The portal of the clients on the surface of the CRM, the script of the package crm-portal. It docks to the places the surface offers and to no other: the tab Portal, the settings of the portal (a tab of its own), what the head
 *					of the card of a client says of the portal (the agreement to the privacy text, the message of the owner, the links to the pages of the portal, a note where data of the client are missing) and the mark of the list of the
 *					clients, the card of what the clients did in the portal and the line of the clients that have no account on the overview, the step of the setup, the invitation of the first account in the form of a new client, the page of a
 *					project on the customer's side, the kinds of record and of the logbook the portal writes and the line of the test phase. It hands the packages after it the helpers a link for the customer is made with
 *					(linkButton, inviteHere, reachable).
 *
 *					What is drawn is the answer of the actions of the package (crm-portal/accounts, unlinked, invite, account-*, message, records, activity) and of the settings of the core; an account of Members is the server's,
 *					and a sentence the server says (a refusal with its code, a database that another process holds) is said as the core says it. What a person typed or the server holds - names, addresses, the message of the owner, the
 *					greeting, the text of a problem - is put into the page as text, never as markup, and never into an attribute that is read as an address or as code.
 */

( function( wn ) {

	'use strict';

	const crm = wn.Nino.crm;
	const kit = crm.kit.make( 'crm-portal' );
	const KEY = 'crm-portal';

	// An invitation that did not go out is said under its account until it is sent; the text of its personal message is kept for the next try
	const own = crm.state.own( KEY, { unsent : {}, unsentMessage : {} } );

	// The longest personal message of a mail and the longest message to a client, as the server counts them (characters), and the longest name of the app
	const MESSAGE_MAX = 2000;
	const PRIVACY_MAX = 20000;
	const NAME_MAX = 40;

	// The places a client may report a problem of the portal, in the order the select lists them
	const BUG_PLACES = [ 'nav', 'data', 'off' ];

	// --- What the server says to the page -------------------------------------------------------------------------------

	/**
	 *	@param		{Object}	[page]					The kit of the page; the kit of the script where none is given
	 *
	 *	@return		{Object}									What the server put into the data block of the page for the package: perm (the account holds the permission of Members, which a link that is shown and not mailed needs), members (Members is on), pages
	 */
	const data = function( page ) {

		const found = ( page ?? kit ).data( KEY );

		return found !== null && typeof found === 'object' ? found : {};
	};

	/**
	 *	The address of a page of the portal as the server takes it for a link; '' where the project has no route for it
	 *
	 *	@param		{string}	name						start, projects, data or privacy
	 *	@param		{Object}	[page]
	 *
	 *	@return		{string}
	 */
	const addressOf = function( name, page ) {

		const pages = data( page ).pages !== null && typeof data( page ).pages === 'object' ? data( page ).pages : {};

		return typeof pages[name] === 'string' && /^\/[A-Za-z0-9._~\/-]*$/.test( pages[name] ) === true ? pages[name] : '';
	};

	/**
	 *	@param		{Object}	client					As crm-clients/get has it
	 *
	 *	@return		{Object}									What the portal added to the client: accounts, active, signed, members, privacy, message, ready, consents, problems - {} where there is nothing
	 */
	const partOf = function( client ) {

		const all = client !== null && typeof client === 'object' && client.packages !== null && typeof client.packages === 'object' ? client.packages : {};

		return all[KEY] !== null && typeof all[KEY] === 'object' ? all[KEY] : {};
	};

	/**
	 *	Whether the account may make a link that is shown and not mailed: the permission of Members
	 *
	 *	@return		{boolean}
	 */
	const quiet = function() {
		return data().perm === true;
	};

	/**
	 *	The box of a link that may be shown and not mailed: only where the account holds the permission of Members, as a link that is shown signs in whoever has it
	 *
	 *	@return		{Array}										The fields of a dialog: the box, or none
	 */
	const quietField = function() {
		return quiet() === true ? [ { name : 'notify', label : kit.t( 'invite.notify' ), type : 'checkbox', value : true } ] : [];
	};

	/**
	 *	The name an account goes by
	 *
	 *	@param		{Object}	account
	 *
	 *	@return		{string}									Its name, its address where it has no name; a row that is gone the last four characters of its id
	 */
	const whoIs = function( account ) {

		if( account.gone === true )
			return kit.t( 'acc.gone', String( account.id ).slice( -4 ) );

		return account.name !== '' ? account.name : account.email;
	};

	/**
	 *	The sentence of how long a link stays good
	 *
	 *	@param		{number}	seconds
	 *
	 *	@return		{string}
	 */
	const validText = function( seconds ) {

		if( seconds >= 86400 && seconds % 86400 === 0 )
			return kit.t( seconds === 86400 ? 'plink.valid-day' : 'plink.valid-days', seconds / 86400 );

		return kit.t( 'plink.valid-minutes', Math.max( 1, Math.round( seconds / 60 ) ) );
	};

	/**
	 *	Whether the mail of a release reaches anybody: the client has an account that is on
	 *
	 *	@param		{Array}		accounts				The accounts of the client, as crm-portal/accounts has them
	 *
	 *	@return		{boolean}
	 */
	const reachable = function( accounts ) {
		return Array.isArray( accounts ) === true && accounts.some( function( account ) { return account.active === true } );
	};

	/**
	 *	Show a link the server made without a mail, once, in a dialog of its own: it is in no screen and in no list
	 *
	 *	@param		{string}	kind						invite or login
	 *	@param		{string}	link
	 *
	 *	@return		{Promise}
	 */
	const showLink = function( kind, link ) {

		if( typeof link !== 'string' || link === '' )
			return Promise.resolve( null );

		return kit.dialog( { title : kit.t( 'plink.shown-title-'+ ( kind === 'invite' ? 'invite' : 'login' ) ), text : kit.t( 'plink.shown-text-'+ ( kind === 'invite' ? 'invite' : 'login' ) ), secret : { label : kit.t( 'plink.field' ), value : link, note : kit.t( 'plink.once' ) }, close : true } );
	};

	// --- The link for the customer --------------------------------------------------------------------------------------

	/**
	 *	Invite the customer here: ask which of the active accounts of the client are sent a link that leads to a page of the portal - the invitation for an account that never signed in, a link to sign in for the others -, then send one link to
	 *	each, by mail. The answer is how many were sent
	 *
	 *	@param		{number}	clientId
	 *	@param		{string}	target					A page of the portal, as the server takes it
	 *	@param		{string}	where						The words of the page the links lead to, for the sentence of the dialog
	 *
	 *	@return		{Promise}
	 */
	const inviteHere = function( clientId, target, where ) {

		return kit.call( 'crm-portal/accounts', { id : String( clientId ) }, 'acc.error-load' ).then( function( answer ) {

			if( answer.ok !== true )
				return null;

			const accounts = answer.body.accounts.filter( function( account ) { return account.gone !== true && account.active === true } );

			if( accounts.length === 0 ) {
				kit.toast( kit.t( 'here.none' ), true );
				return null;
			}

			return kit.dialog( { title : kit.t( 'here.title' ), text : kit.t( 'here.text', where ), yes : kit.t( 'here.yes' ), fields : accounts.map( function( account ) {
				return { name : 'a-'+ account.id, type : 'checkbox', value : true, label : whoIs( account )+ ' · '+ kit.t( account.login === null ? 'here.invite' : 'here.login' ) };
			} ) } ).then( function( values ) {

				if( values === null )
					return null;

				const chosen = accounts.filter( function( account ) { return values['a-'+ account.id] === true } );
				let sent = 0;

				if( chosen.length === 0 ) {
					kit.toast( kit.t( 'here.nobody' ), true );
					return null;
				}

				// One link after the other: the cap of mails of the kernel counts a call, and a refusal of one is said once
				return chosen.reduce( function( chain, account ) {
					return chain.then( function() {
						return kit.call( 'crm-portal/account-resend', { id : String( clientId ), account : account.id, target : target }, 'acc.error-resend' ).then( function( result ) {
							sent += result.ok === true ? 1 : 0;
						} );
					} );
				}, Promise.resolve() ).then( function() {

					if( sent > 0 )
						kit.toast( sent === 1 ? kit.t( 'here.sent-one' ) : kit.t( 'here.sent-many', sent ) );

					return sent;
				} );
			} );
		} );
	};

	/**
	 *	The link for the customer: ask for which of the active accounts of the client a link is made that leads to a page of the portal - the account is chosen where there are several -, and whether the account is mailed the link (off at first).
	 *	The yes makes the link by the action of the card of the client; without the mail the link is shown once, with the sentence of how long it stays good. A refusal is said in the dialog
	 *
	 *	@param		{Object}	spec						client (the id of the client), target (a page of the portal, as the server takes it) and object (the words of what the link is about); direct (true: where the client has one account that may be given a link without
	 *														a mail, the link is made and put on the clipboard at once, with no dialog)
	 *
	 *	@return		{Promise}
	 */
	const linkFor = function( spec ) {

		return kit.call( 'crm-portal/accounts', { id : String( spec.client ) }, 'acc.error-load' ).then( function( answer ) {

			if( answer.ok !== true )
				return null;

			const accounts = answer.body.accounts.filter( function( account ) { return account.gone !== true && account.active === true } );
			const mailOnly = quiet() !== true;

			if( accounts.length === 0 ) {
				kit.toast( kit.t( 'here.none' ), true );
				return null;
			}

			const line = function( account ) { return account.name !== '' ? account.name+ ' · '+ account.email : account.email };
			const facts = [ [ kit.t( 'plink.object' ), spec.object ], [ kit.t( 'plink.target' ), kit.el( 'code', { id : 'dlg-target', text : spec.target } ) ] ];
			const fields = accounts.length === 1 ? [] : [ { name : 'account', type : 'radio', label : kit.t( 'plink.account' ), options : accounts.map( function( account ) { return { value : account.id, label : line( account ) } } ) } ];

			// The link of a thing goes onto the clipboard at once where the client has one account and the account may make a link without a mail; the dialog is for the rest
			if( spec.direct === true && accounts.length === 1 && mailOnly === false )
				return kit.api( 'crm-portal/account-resend', { id : String( spec.client ), account : accounts[0].id, target : spec.target, notify : false } ).then( function( result ) {

					if( result.ok !== true ) {
						kit.failed( result, 'acc.error-resend' );
						return null;
					}

					return kit.copyText( result.body.link ).then( function( copied ) {

						// A browser that keeps the clipboard from the page is shown the link once, as every link without a mail is
						if( copied === true )
							kit.toast( kit.t( 'plink.copied', validText( result.body.expires ) ) );
						else
							showLink( result.body.kind === 'invite' ? 'invite' : 'login', result.body.link );

						return null;
					} );
				} );

			if( accounts.length === 1 )
				facts.push( [ kit.t( 'plink.account' ), line( accounts[0] ) ] );

			if( mailOnly === false )
				fields.push( { name : 'mail', label : kit.t( 'plink.mail' ), type : 'checkbox', value : false } );

			return kit.dialog( { title : kit.t( 'plink.title' ), text : mailOnly === true ? kit.t( 'invite.noperm' ) : undefined, facts : facts, fields : fields, yes : kit.t( mailOnly === true ? 'plink.send' : 'plink.make' ), follow : { field : 'mail', on : kit.t( 'plink.send' ), off : kit.t( 'plink.make' ) }, run : function( values ) {

				const account = accounts.length === 1 ? accounts[0].id : values.account;
				const mail = mailOnly === true || values.mail === true;

				return kit.api( 'crm-portal/account-resend', { id : String( spec.client ), account : account, target : spec.target, notify : mail } ).then( function( result ) {

					if( result.ok !== true )
						return kit.errorText( result, 'acc.error-resend' );

					if( typeof result.body.link !== 'string' || result.body.link === '' ) {
						kit.toast( kit.t( result.body.kind === 'invite' ? 'acc.resent-invite' : 'acc.resent-login' ) );
						return null;
					}

					return { secret : { label : kit.t( 'plink.field' ), value : result.body.link, note : kit.t( 'plink.once' ) }, note : typeof result.body.expires === 'number' ? validText( result.body.expires ) : '' };
				} );
			} } );
		} );
	};

	/**
	 *	The button of the link for the customer: an icon with a word, which opens the dialog for the page of the portal that is its target
	 *
	 *	@param		{Object}	spec						See linkFor()
	 *	@param		{string}	id
	 *	@param		{boolean}	[short]					The short word, for a row of a table
	 *
	 *	@return		{Object}
	 */
	const linkButton = function( spec, id, short ) {

		return kit.el( 'button', { type : 'button', class : 'btn link-btn', id : id, title : kit.t( 'plink.button' ), 'aria-label' : kit.t( 'plink.button' )+ ': '+ spec.object, dataset : { target : spec.target }, on : { click : function() { linkFor( spec ) } } },
			kit.el( 'span', { class : 'link-icon', 'aria-hidden' : 'true' } ), kit.el( 'span', { text : kit.t( short === true ? 'plink.short' : 'plink.button' ) } ) );
	};

	crm.kit.add( 'linkButton', linkButton );
	crm.kit.add( 'inviteHere', inviteHere );
	crm.kit.add( 'reachable', reachable );

	// --- The accounts of a client ---------------------------------------------------------------------------------------

	/**
	 *	One account of a client: its state, its name and when it signed in last, with the menu of what can be done with it
	 *
	 *	@param		{Object}	page						The kit of the page
	 *	@param		{Object}	st							The state of the card: client, accounts, redraw()
	 *	@param		{Object}	account
	 *
	 *	@return		{Object}
	 */
	const accountRow = function( page, st, account ) {

		const client = st.client;
		const gone = account.gone === true;
		const post = function() { return { id : String( client.id ), account : account.id } };
		const swap = function( change ) {
			st.accounts = change( st.accounts );
			st.redraw();
		};
		const items = [];

		if( gone === false ) {

			if( account.active === true && client.active === true )
				items.push( { label : page.t( account.login === null ? 'acc.resend-invite' : 'acc.resend-login' ), run : function() {

					// The box says whether the account is mailed (it is, at first); without the mail the link is shown, once. The message of the owner is for the mail: with the box unticked the field is gone.
					// A refusal of the message is said in the dialog, which stays open with what was typed; any other refusal is the toast, and the dialog closes
					let done = null;
					const invite = account.login === null;
					const text = invite ? 'acc.resend-invite-text' : 'acc.resend-login-text';

					page.dialog( { title : page.t( invite ? 'acc.resend-invite' : 'acc.resend-login' ), text : quiet() === true ? page.t( text ) : page.t( text+ '-plain' )+ ' '+ page.t( 'invite.noperm' ), yes : page.t( invite ? 'acc.resend-yes-invite' : 'acc.resend-yes-login' ), shortcut : true,
						fields : quietField().concat( [ { name : 'message', label : page.t( 'mailmsg.label' ), type : 'textarea', rows : 4, value : '', needs : 'notify', hide : true, hint : page.t( invite ? 'mailmsg.hint' : 'mailmsg.hint-link' ), count : MESSAGE_MAX } ] ),
						follow : { field : 'notify', on : page.t( invite ? 'acc.resend-yes-invite' : 'acc.resend-yes-login' ), off : page.t( 'acc.resend-show' ) }, run : function( values ) {

							const body = Object.assign( post(), { notify : values.notify !== false } );
							const message = String( values.message ).trim();

							if( body.notify === true && message !== '' )
								body.message = message;

							return page.api( 'crm-portal/account-resend', body ).then( function( answer ) {

								if( answer.ok !== true ) {

									const sentence = page.failed( answer, 'acc.error-resend' );

									if( answer.body === null || typeof answer.body !== 'object' || answer.body.field !== 'message' )
										return null;

									const area = wn.document.getElementById( 'dlg-message' );

									if( area !== null ) {
										area.classList.add( 'err' );
										area.setAttribute( 'aria-invalid', 'true' );
										area.addEventListener( 'input', function() { area.classList.remove( 'err' ); area.removeAttribute( 'aria-invalid' ) }, { once : true } );
										area.focus();
									}

									return sentence;
								}

								done = answer.body;

								return null;
							} );
						} } ).then( function( values ) {

						if( values === null || done === null )
							return;

						if( typeof done.link === 'string' ) {
							showLink( done.kind === 'invite' ? 'invite' : 'login', done.link );
							page.toast( page.t( done.kind === 'invite' ? 'acc.resent-invite-quiet' : 'acc.resent-login-quiet' ) );
							return;
						}

						page.toast( page.t( done.kind === 'invite' ? 'acc.resent-invite' : 'acc.resent-login' ) );
					} );
				} } );

			// A refusal of a name or of an address is said in the dialog, which stays open with what was typed
			items.push( { label : page.t( 'acc.rename' ), run : function() {
				page.dialog( { title : page.t( 'acc.rename' ), text : page.t( 'acc.rename-text' ), yes : page.t( 'acc.rename-yes' ), shortcut : true, fields : [ { name : 'name', label : page.t( 'acc.rename-field' ), value : account.name } ], run : function( values ) {
					return page.api( 'crm-portal/account-name', Object.assign( post(), { name : values.name } ) ).then( function( answer ) {

						if( answer.ok !== true )
							return page.errorText( answer, 'acc.error-name' );

						swap( function( list ) { return list.map( function( each ) { return each.id === account.id ? answer.body.account : each } ) } );
						page.toast( page.t( 'acc.renamed' ) );

						return null;
					} );
				} } );
			} } );

			// Where the account signs in is the owner's to change - and, as with a link without the mail, only for whoever holds the permission of Members: the new address is where the next code goes. The box enters it as the
			// client's own address as well, off at first: the two are not the same thing
			if( quiet() === true )
				items.push( { label : page.t( 'acc.email' ), run : function() {
					page.dialog( { title : page.t( 'acc.email' ), text : page.t( 'acc.email-text' ), yes : page.t( 'acc.email-yes' ), shortcut : true,
						fields : [ { name : 'email', label : page.t( 'acc.email-field' ), value : account.email, type : 'email' }, { name : 'master', label : page.t( 'acc.email-master' ), type : 'checkbox', value : false } ], run : function( values ) {
							return page.api( 'crm-portal/account-email', { id : String( client.id ), member : account.id, email : values.email, master : values.master === true } ).then( function( answer ) {

								if( answer.ok !== true )
									return page.errorText( answer, 'acc.error-email' );

								swap( function( list ) { return list.map( function( each ) { return each.id === account.id ? answer.body.account : each } ) } );
								page.toast( page.t( 'acc.email-done' ) );

								// The address of the client is on its card too: the screen is drawn anew with what the server has
								if( values.master === true )
									page.route();

								return null;
							} );
						} } );
				} } );

			if( account.active === true || client.active === true )
				items.push( { label : page.t( account.active === true ? 'acc.switch-off' : 'acc.switch-on' ), run : function() {
					page.call( 'crm-portal/account-active', Object.assign( post(), { active : account.active === false } ), 'acc.error-active' ).then( function( answer ) {
						if( answer.ok === true ) {
							swap( function( list ) { return list.map( function( each ) { return each.id === account.id ? answer.body.account : each } ) } );
							page.toast( page.t( account.active === true ? 'acc.switched-off' : 'acc.switched-on' ) );
						}
					} );
				} } );

			// Every device the account stays signed in on, and every session of it, ends: where a laptop was lost, or a member left
			items.push( { label : page.t( 'acc.forget' ), run : function() {
				page.ask( { title : page.t( 'acc.forget' ), text : page.t( 'acc.forget-text', whoIs( account ) ), yes : page.t( 'acc.forget-yes' ) } ).then( function( yes ) {

					if( yes !== true )
						return;

					page.call( 'crm-portal/account-forget', post(), 'acc.error-forget' ).then( function( answer ) {
						if( answer.ok === true )
							page.toast( page.t( 'acc.forgotten' ) );
					} );
				} );
			} } );

			// The deletion below needs the permission of Members, as the server asks it: without it the separator has nothing to separate
			if( quiet() === true )
				items.push( 'sep' );
		}

		// A row whose account is gone from Members is only a row: it says so, and only the row goes. A user without the permission is not offered a button that is always refused
		if( quiet() === true )
			items.push( { label : page.t( gone === true ? 'acc.remove-row' : 'acc.delete' ), danger : true, run : function() {
			page.ask( { title : page.t( gone === true ? 'acc.remove-row' : 'acc.delete-title' ), text : gone === true ? page.t( 'acc.remove-row-text' ) : page.t( 'acc.delete-text', whoIs( account ) ), yes : page.t( gone === true ? 'acc.remove-row' : 'acc.delete' ), danger : true } ).then( function( yes ) {

				if( yes !== true )
					return;

				page.call( 'crm-portal/account-remove', post(), 'acc.error-remove' ).then( function( answer ) {
					if( answer.ok === true ) {
						swap( function( list ) { return list.filter( function( each ) { return each.id !== account.id } ) } );
						page.toast( page.t( gone === true ? 'acc.row-removed' : 'acc.deleted' ) );
					}
				} );
			} );
		} } );

		const login = gone === true ? '' : page.dmy( account.login );
		const tone = { signed : 'paid', invited : 'open', off : 'draft', gone : 'draft' }[account.state];

		// An invitation that did not go out - the page saw the mail fail - stands in red under the account until it is sent
		const unsentRow = account.state === 'invited' && own.unsent[account.id] === true
			? page.el( 'div', { class : 'failed', id : 'unsent-'+ account.id, role : 'alert' }, page.el( 'span', { text : page.t( 'acc.unsent' ) } ),
				page.el( 'button', { type : 'button', class : 'btn sm', dataset : { retry : account.id }, text : page.t( 'acc.unsent-retry' ), on : { click : function( event ) {

					event.target.disabled = true;

					const kept = own.unsentMessage[account.id];

					page.call( 'crm-portal/account-resend', Object.assign( post(), { notify : true }, typeof kept === 'string' ? { message : kept } : {} ), 'acc.error-resend' ).then( function( answer ) {

						event.target.disabled = false;

						if( answer.ok !== true )
							return;

						delete own.unsent[account.id];
						delete own.unsentMessage[account.id];
						page.toast( page.t( 'acc.resent-invite' ) );
						st.redraw();
					} );
				} } } ) )
			: null;

		return page.el( 'div', { class : 'acc', dataset : { id : account.id } },
			page.el( 'div', { class : 'who' }, page.el( 'b', { text : whoIs( account ) } ), ' ', page.badge( tone === undefined ? 'draft' : tone, page.t( 'acc.state-'+ ( [ 'signed', 'invited', 'off', 'gone' ].includes( account.state ) === true ? account.state : 'off' ) ) ),
				gone === true ? null : page.el( 'div', { text : ( account.name !== '' ? account.email+ ' · ' : '' )+ ( login === '' ? page.t( 'acc.never' ) : page.t( 'acc.last', login ) ) } ) ),
			items.length === 0 ? null : page.menu( { label : '⋯', button : 'sm', aria : page.t( 'acc.menu' ), items : items } ), unsentRow );
	};

	/**
	 *	The form that invites an account: an address and a name, in the card of the accounts
	 *
	 *	@param		{Object}	page
	 *	@param		{Object}	st
	 *
	 *	@return		{Object}
	 */
	const inviteForm = function( page, st ) {

		const form = { controls : {}, notes : {}, dirty : false, form : true };
		const rows = [
			{ name : 'email', label : page.t( 'invite.email' ), control : page.el( 'input', { id : 'f-invite-email', type : 'email', maxlength : '160', autocomplete : 'off' } ) },
			{ name : 'name', label : page.t( 'invite.name' ), control : page.el( 'input', { id : 'f-invite-name', type : 'text', maxlength : '120', autocomplete : 'off' } ) },
		];
		const area = page.el( 'textarea', { id : 'f-invite-message', rows : '4', spellcheck : 'true' } );
		const problem = page.el( 'span', { class : 'state-note bad', role : 'alert' } );
		const message = page.el( 'div', { class : 'msg-field', id : 'invite-message' }, page.el( 'label', { for : 'f-invite-message', text : page.t( 'mailmsg.label' ) } ), area, page.el( 'span', { class : 'state-note', text : page.t( 'mailmsg.hint' ) } ), page.charCount( area, MESSAGE_MAX, 'f-invite-message-count' ), problem );
		const send = page.el( 'button', { type : 'submit', class : 'btn sm primary', id : 'invite-send', title : page.t( 'save.shortcut' ), text : page.t( 'invite.send' ) } );

		// The message is for the mail: with the box unticked there is no mail, and no field
		const mailed = function() { return notify === null || notify.checked === true };
		const showMessage = function() { message.hidden = mailed() === false };
		const notify = quiet() === true ? page.el( 'input', { type : 'checkbox', id : 'f-invite-notify', checked : true, on : { change : function() { send.textContent = page.t( notify.checked === true ? 'invite.send' : 'invite.show' ); showMessage() } } } ) : null;

		const box = page.el( 'form', { id : 'invite', novalidate : 'novalidate', on : { submit : function( event ) {

			event.preventDefault();
			send.disabled = true;

			const body = { id : String( st.client.id ), email : form.controls.email.value, name : form.controls.name.value, notify : mailed() };
			const typed = form.controls.message.value.trim();

			if( mailed() === true && typed !== '' )
				body.message = typed;

			page.api( 'crm-portal/invite', body ).then( function( answer ) {

				send.disabled = false;

				if( page.alive() === false )
					return;

				if( answer.ok !== true ) {
					page.refuseAt( form, answer, 'acc.error-invite' );
					return;
				}

				st.inviting = false;
				st.invite = null;
				page.release( form );
				st.accounts = st.accounts.concat( [ answer.body.account ] );
				st.redraw();

				if( typeof answer.body.link === 'string' ) {
					showLink( 'invite', answer.body.link );
					page.toast( page.t( 'invite.sent-quiet' ) );
					return;
				}

				page.toast( page.t( answer.body.mailed === true ? 'invite.sent' : 'invite.not-mailed' ), answer.body.mailed !== true );

				if( answer.body.mailed !== true ) {
					own.unsent[answer.body.account.id] = true;

					if( body.message !== undefined )
						own.unsentMessage[answer.body.account.id] = body.message;

					st.redraw();
				}
			} );
		} } }, page.formList( rows, form ), message, notify === null ? page.el( 'p', { class : 'state-note', id : 'invite-noquiet', text : page.t( 'invite.noperm' ) } ) : page.el( 'label', { class : 'check' }, notify, ' '+ page.t( 'invite.notify' ) ), page.el( 'div', { class : 'actions top' }, send,
			page.el( 'button', { type : 'button', class : 'btn sm', id : 'invite-cancel', text : page.t( 'invite.cancel' ), on : { click : function() { st.inviting = false; st.invite = null; page.release( form ); st.redraw() } } } ) ) );

		// What is typed in it is unsaved input like that of any form: the guard of the page asks before the screen is left; the message is a control of the form as the others are, so that a refusal is said beside it
		form.controls.message = area;
		form.notes.message = problem;
		area.addEventListener( 'input', function() { area.classList.remove( 'err' ); area.removeAttribute( 'aria-invalid' ); problem.textContent = ''; form.dirty = true } );
		showMessage();
		Object.keys( form.controls ).forEach( function( name ) {
			form.controls[name].addEventListener( 'input', function() { page.arm( form ) } );
		} );

		page.submitter( 'invite', box, send, function() { return form.dirty === true } );

		// Opened from the overview the cursor is in the form already
		wn.setTimeout( function() { if( form.controls.email.parentNode !== null && page.alive() === true ) form.controls.email.focus() }, 0 );

		return box;
	};

	/**
	 *	Ask which account of Members that no client holds is linked to the client, then link it
	 *
	 *	@param		{Object}	page
	 *	@param		{Object}	st
	 *
	 *	@return		{void}
	 */
	const askLink = function( page, st ) {

		page.call( 'crm-portal/unlinked', {}, 'acc.error-unlinked' ).then( function( answer ) {

			if( answer.ok !== true )
				return;

			if( answer.body.accounts.length === 0 ) {
				page.toast( page.t( 'link.none' ) );
				return;
			}

			page.dialog( { title : page.t( 'link.title' ), text : page.t( 'link.text' ), yes : page.t( 'link.yes' ), fields : [
				{ name : 'account', label : page.t( 'link.field' ), options : answer.body.accounts.map( function( account ) { return { value : account.id, label : account.name !== '' ? account.name+ ' · '+ account.email : account.email } } ), value : answer.body.accounts[0].id },
			] } ).then( function( values ) {

				if( values === null )
					return;

				page.call( 'crm-portal/account-link', { id : String( st.client.id ), account : values.account }, 'acc.error-link' ).then( function( linked ) {
					if( linked.ok === true && page.alive() === true ) {
						st.accounts = st.accounts.concat( [ linked.body.account ] );
						st.redraw();
						page.toast( page.t( 'link.done' ) );
					}
				} );
			} );
		} );
	};

	/**
	 *	The accounts of the client: each a row with its state and the menu of what can be done with it, the buttons that invite and link, and the sentence that stands in place of all of it where Members is off or the client is
	 *
	 *	@param		{Object}	page
	 *	@param		{Object}	record					The card of the client
	 *
	 *	@return		{Object}
	 */
	const accountsCard = function( page, record ) {

		const client = record.client;
		const body = page.el( 'div', { id : 'accounts-body' } );
		const box = page.el( 'div', { class : 'card pad accounts', id : 'accounts' }, page.el( 'h3', { text : page.t( 'acc.title' ) } ), body );
		const st = { client : client, accounts : null, inviting : record.inviting === true, invite : null, redraw : null };

		const members = page.link( page.workbench+ '#members', page.t( 'acc.members-link' ), { target : '_blank', rel : 'noopener' } );

		st.redraw = function() {

			page.clear( body );

			if( st.inviting !== true || client.active === false )
				page.unsaver( 'invite' );

			// Without the feature Members nothing is known of the accounts: one sentence in the place of rows that would all read "deleted"
			if( st.accounts.some( function( account ) { return account.state === 'members-off' } ) === true ) {
				body.appendChild( page.el( 'p', { class : 'state-note', text : page.t( 'acc.members-off' ) } ) );
				return;
			}

			if( st.accounts.length === 0 )
				body.appendChild( page.el( 'p', { class : 'state-note', text : page.t( 'acc.none' ) } ) );
			else
				st.accounts.forEach( function( account ) { body.appendChild( accountRow( page, st, account ) ) } );

			// A client that is off takes no account, no link and no switch-on: the card says so once and does not offer them
			if( client.active === false ) {
				body.appendChild( page.el( 'p', { class : 'state-note', text : page.t( 'acc.inactive' ) } ) );
				body.appendChild( page.el( 'p', { class : 'state-note' }, members ) );
				return;
			}

			body.appendChild( page.el( 'div', { class : 'actions top' },
				page.el( 'button', { type : 'button', class : 'btn sm primary', id : 'invite-open', text : page.t( 'acc.invite' ), on : { click : function() { st.inviting = true; st.invite = null; st.redraw() } } } ),
				quiet() === true ? page.el( 'button', { type : 'button', class : 'btn sm', id : 'link-open', text : page.t( 'acc.link' ), on : { click : function() { askLink( page, st ) } } } ) : null ) );

			// The form stays the one that was opened while it is open, so that what was typed in it survives a step on another account
			if( st.inviting === true )
				body.appendChild( st.invite = st.invite ?? inviteForm( page, st ) );

			body.appendChild( page.el( 'p', { class : 'state-note' }, members ) );
		};

		body.appendChild( page.el( 'p', { class : 'state-note', role : 'status', text : page.t( 'acc.loading' ) } ) );

		page.call( 'crm-portal/accounts', { id : String( client.id ) }, 'acc.error-load' ).then( function( answer ) {

			if( page.alive() === false )
				return;

			// Accounts that cannot be read are no "no accounts": the card says so
			if( answer.ok !== true ) {
				page.clear( body );
				body.appendChild( page.el( 'p', { class : 'state-note bad', role : 'alert', id : 'accounts-error', text : page.t( 'acc.error-load' ) } ) );
				return;
			}

			st.accounts = answer.body.accounts;
			st.redraw();
		} );

		return box;
	};


	// --- The message to one client --------------------------------------------------------------------------------------

	/**
	 *	The card of the message to one client: what it says and since when, with the buttons that write, change and remove it. The message is read by the client on every page of the portal until it is removed
	 *
	 *	@param		{Object}	page						The kit of the page
	 *	@param		{Object}	record					The card of the client
	 *
	 *	@return		{Object}
	 */
	const messageCard = function( page, record ) {

		const client = record.client;
		const body = page.el( 'div', { id: 'message-body' } );
		const box = page.el( 'div', { class: 'card pad message-card', id: 'client-message' }, page.el( 'h3', { text: page.t( 'message.title' ) } ), body );

		const held = function() {

			const found = partOf( client ).message;

			return found !== null && typeof found === 'object' ? found : { text : '', at : '' };
		};

		const draw = function() {

			const current = held();

			page.clear( body );

			// The text is put in as text in a block that keeps its line breaks
			if( current.text === '' )
				body.appendChild( page.el( 'p', { class : 'state-note', id : 'message-empty', text : page.t( 'message.empty' ) } ) );
			else
				body.appendChild( page.el( 'div', {}, page.el( 'p', { class : 'message-text', id : 'message-text', text : current.text } ), current.at === '' ? null : page.el( 'p', { class : 'state-note', text : page.t( 'message.since', page.dmy( current.at ) ) } ) ) );

			body.appendChild( page.el( 'div', { class : 'actions top' },
				// Writing the first message keeps its words; editing and removing a written one are the standard icon buttons
				current.text === '' ? page.el( 'button', { type : 'button', class : 'btn sm primary', id : 'message-edit', text : page.t( 'message.write' ), on : { click : function() { write( current.text ) } } } )
					: page.iconButton( 'pencil', page.t( 'message.edit' ), { class : 'btn sm', id : 'message-edit', on : { click : function() { write( current.text ) } } } ),
				current.text === '' ? null : page.iconButton( 'trash-2', page.t( 'message.remove' ), { class : 'btn sm', danger : true, id : 'message-remove', on : { click : remove } } ) ) );
		};

		// The answer is what the server keeps: the card of the client holds it until the screen is drawn from the server anew
		const keep = function( saved ) {

			if( client.packages === null || typeof client.packages !== 'object' )
				client.packages = {};

			client.packages[KEY] = Object.assign( {}, partOf( client ), { message : { text : saved.text, at : saved.written ?? saved.at ?? '' } } );
			draw();
		};

		const write = function( text ) {

			page.dialog( { title : page.t( 'message.dialog' ), text : page.t( 'message.dialog-text' ), yes : page.t( 'message.save' ), shortcut : true,
				fields : [ { name : 'text', label : page.t( 'message.field' ), type : 'textarea', rows : 6, value : text, count : MESSAGE_MAX } ],
				run : function( values ) {

					return page.api( 'crm-portal/message', { id : String( client.id ), text : values.text } ).then( function( answer ) {

						// The refusal is said in the dialog, which stays open with what was typed
						if( answer.ok !== true )
							return page.errorText( answer, 'message.error' );

						keep( answer.body.message );
						page.toast( page.t( answer.body.message.text === '' ? 'message.removed' : 'message.saved' ) );

						return null;
					} );
				} } );
		};

		const remove = function() {

			page.ask( { title : page.t( 'message.remove-title' ), text : page.t( 'message.remove-text' ), yes : page.t( 'message.remove' ), danger : true } ).then( function( yes ) {

				if( yes !== true )
					return;

				page.call( 'crm-portal/message', { id : String( client.id ), text : '' }, 'message.error' ).then( function( answer ) {

					if( answer.ok !== true || page.alive() === false )
						return;

					keep( answer.body.message );
					page.toast( page.t( 'message.removed' ) );
				} );
			} );
		};

		draw();

		return box;
	};

	// --- The head of the card of a client ---------------------------------------------------------------------------------

	// What the portal adds to a client is in the answer of crm-clients/get under packages; the card of the core is drawn from the client of that answer alone. The head asks the answer once for a card and keeps the
	// part in the client, where partOf() reads it - a core that hands the parts over with the client is believed, and nothing is asked
	const parts = new WeakMap();

	/**
	 *	@param		{Object}	page
	 *	@param		{Object}	record					The card of the client
	 *
	 *	@return		{Promise}									The part of the portal of the client; null where the answer could not be read
	 */
	const partFor = function( page, record ) {

		if( partOf( record.client ).accounts !== undefined )
			return Promise.resolve( partOf( record.client ) );

		if( parts.has( record ) === false )
			parts.set( record, page.api( 'crm-clients/get', { id : String( record.client.id ) } ).then( function( answer ) {

				const found = answer.ok === true && answer.body.packages !== null && typeof answer.body.packages === 'object' ? answer.body.packages[KEY] : undefined;

				if( found === undefined || found === null || typeof found !== 'object' )
					return null;

				record.client.packages = Object.assign( {}, record.client.packages, { [KEY] : found } );

				return found;
			} ) );

		return parts.get( record );
	};

	/**
	 *	A place in the head that is filled when the part of the portal is read: nothing stands there until then, and nothing where it cannot be read
	 *
	 *	@param		{Object}		page
	 *	@param		{Object}		record
	 *	@param		{string}		id
	 *	@param		{Function}	build				( part ) the node, or null for none
	 *
	 *	@return		{Object}
	 */
	const inHead = function( page, record, id, build ) {

		// The core takes a place with nothing in it for a failure: the holder has an empty mark until it is filled, and the mark goes when the part is read
		const holder = page.el( 'div', { id : id }, page.el( 'span', { class : 'part-wait', 'aria-hidden' : 'true' } ) );

		partFor( page, record ).then( function( part ) {

			if( page.alive() === false )
				return;

			page.clear( holder );

			if( part === null )
				return;

			const node = build( part );

			if( node !== null )
				holder.appendChild( node );
		} );

		return holder;
	};

	crm.cards.addHead( 'client', { key : 'portal-privacy', slot : 'notes', rank : 100, draw : function( page, record ) {
		return inHead( page, record, 'client-privacy-line', function( part ) {

			const privacy = part.privacy !== null && typeof part.privacy === 'object' ? part.privacy : {};

			// Without an account nobody can take note of the text, and without a text there is nothing to take note of
			if( privacy.asked !== true || ( Number( part.accounts ) === 0 && privacy.agreed !== true ) )
				return null;

			const text = privacy.agreed === true ? page.t( 'privacy.head-agreed', page.dmy( privacy.at ), typeof privacy.member_name === 'string' ? privacy.member_name : '' ) : page.t( 'privacy.head-open' );

			return page.el( 'p', { class : 'state-note portal-privacy', id : 'client-privacy', dataset : { agreed : privacy.agreed === true ? 'true' : 'false' } }, page.el( 'span', { class : 'dot '+ ( privacy.agreed === true ? 'good' : 'warn' ), 'aria-hidden' : 'true' } ), ' '+ text );
		} );
	} } );

	crm.cards.addHead( 'client', { key : 'portal-message', slot : 'notes', rank : 110, draw : function( page, record ) {
		return record.client.active === true ? inHead( page, record, 'client-message-place', function() { return messageCard( page, record ) } ) : null;
	} } );

	crm.cards.addHead( 'client', { key : 'portal-unready', slot : 'notes', rank : 120, draw : function( page, record ) {
		return inHead( page, record, 'client-unready-place', function( part ) {

			// A client without an account fills nothing in
			return part.ready === false && Number( part.active ) > 0 ? page.el( 'p', { class : 'state-note', id : 'client-unready', text : page.t( 'cportal.unready' ) } ) : null;
		} );
	} } );

	// A link to a page of the portal is for a client that is on; whether it has an account that is on is asked where the link is made, and said there
	crm.cards.addHead( 'client', { key : 'portal-pages', slot : 'menu', rank : 100, draw : function( page, record ) {

		if( record.client.active !== true )
			return [];

		const items = [];

		[ [ 'data', 'plink.page-data', 'plink.menu-data' ], [ 'privacy', 'plink.page-privacy', 'plink.menu-privacy' ] ].forEach( function( one ) {

			const target = addressOf( one[0], page );

			if( target !== '' )
				items.push( { label : page.t( one[2] ), run : function() { linkFor( { client : record.client.id, target : target, object : page.t( one[1] ) } ) } } );
		} );

		return items.length === 0 ? [] : items.concat( [ 'sep' ] );
	} } );

	// --- The tab Portal ---------------------------------------------------------------------------------------------------

	/**
	 *	What the portal recorded of a client: the agreements to the privacy text and the consents with their revocations, each with a button that shows what the person was shown
	 *
	 *	@param		{Object}	page
	 *	@param		{Object}	record
	 *
	 *	@return		{Object}
	 */
	const recordsCard = function( page, record ) {

		const list = page.el( 'ul', { class : 'list-mini', id : 'client-records' }, page.el( 'li', { class : 'muted', role : 'status', text : page.t( 'page.loading' ) } ) );
		const box = page.el( 'div', { class : 'card pad', id : 'client-portal' }, page.el( 'h3', { text : page.t( 'cportal.records' ) } ), list );

		page.call( 'crm-portal/records', { id : String( record.client.id ) }, 'cportal.error-records' ).then( function( answer ) {

			if( page.alive() === false )
				return;

			page.clear( list );

			// Records that cannot be read are no "nothing yet"
			if( answer.ok !== true ) {
				list.appendChild( page.el( 'li', { class : 'bad', id : 'records-error', role : 'alert', text : page.t( 'cportal.error-records' ) } ) );
				return;
			}

			if( answer.body.records.length === 0 )
				list.appendChild( page.el( 'li', { class : 'muted', text : page.t( 'cportal.records-none' ) } ) );

			answer.body.records.forEach( function( one ) {

				const purpose = typeof one.purpose === 'string' && page.has( 'consent.purpose-'+ one.purpose ) === true ? page.t( 'consent.purpose-'+ one.purpose ) : '';

				list.appendChild( page.el( 'li', { dataset : { kind : one.kind } },
					page.el( 'span', {}, page.el( 'b', { text : kindWord( page, one.kind ) } ), ' · '+ page.stamp( one.at )+ ' · '+ page.recordWho( one ), purpose === '' ? null : page.el( 'span', { class : 'record-purpose', text : ' · '+ purpose } ) ),
					page.el( 'span', { class : 'r' }, page.el( 'button', { type : 'button', class : 'btn sm quiet', text : page.t( 'cportal.record-show' ), on : { click : function() { page.showRecord( one ) } } } ) ) ) );
			} );
		} );

		return box;
	};

	/**
	 *	@param		{Object}	page
	 *	@param		{string}	kind
	 *
	 *	@return		{string}									The word of an event of the portal; a kind nobody has a word for is written as it is
	 */
	const kindWord = function( page, kind ) {
		return page.has( 'activity.kind-'+ kind ) === true ? page.t( 'activity.kind-'+ kind ) : kind;
	};

	crm.cards.addTab( 'client', { key : 'portal', rank : 300, word : function( page ) { return page.t( 'portal.title' ) }, draw : function( page, record ) {
		return page.el( 'div', { id : 'client-portal-tab', class : 'gap' }, accountsCard( page, record ), recordsCard( page, record ) );
	} } );

	// The list of the clients: a mark for a client that has a message waiting
	crm.lists.addMark( 'client', { key : 'portal-message', rank : 300, draw : function( page, row ) {
		return partOf( row ).message === true ? page.el( 'span', { class : 'mark mark-message', title : page.t( 'message.mark' ), 'aria-label' : page.t( 'message.mark' ), dataset : { mark : 'message' } }, page.el( 'span', { class : 'mark-icon', 'aria-hidden' : 'true' } ) ) : null;
	} } );

	// The consent to the references of the owner, on the rows of the project list: the server says it with the figure consent_social. The mark is drawn with the style sheet of the package: the surface has no icon of a megaphone to borrow
	crm.lists.addMark( 'project', { key : 'portal-consent', rank : 300, draw : function( page, row ) {
		return row.consent_social === true ? page.el( 'span', { class : 'mark mark-consent', title : page.t( 'consent.mark-title' ), 'aria-label' : page.t( 'consent.mark-title' ), role : 'img', dataset : { mark : 'consent' } }, page.el( 'span', { class : 'mark-icon', 'aria-hidden' : 'true' } ) ) : null;
	} } );

	// --- The overview -----------------------------------------------------------------------------------------------------

	/**
	 *	The place a line of the activity leads to: the project it was about, the text of a problem as text, the client for the rest. What another package added with a kind of object of its own is its label, as text
	 *
	 *	@param		{Object}	page
	 *	@param		{Object}	row						A row of crm-portal/activity
	 *
	 *	@return		{Object}
	 */
	const activityTarget = function( page, row ) {

		const object = row.object;

		if( object.type === 'project' )
			return page.link( '#project-'+ object.id, object.label );

		if( object.type === 'problem' )
			return page.el( 'span', {}, object.page !== undefined && object.page !== '' ? page.el( 'span', { class : 'muted', text : object.page+ ' · ' } ) : null, object.label );

		if( object.type === 'client' )
			return page.link( '#client-'+ row.client_id+ '-portal', page.t( 'portal.title' ) );

		return page.el( 'span', { text : object.label } );
	};

	crm.overview.addBlock( { key : 'portal-activity', rank : 500, size : 'full', draw : function( page ) {

		const list = page.el( 'ul', { class : 'list-mini', id : 'activity-list' }, page.el( 'li', { class : 'muted', role : 'status', text : page.t( 'page.loading' ) } ) );
		const box = page.el( 'div', { class : 'card pad', id : 'portal-activity' }, page.el( 'h3', { text : page.t( 'activity.title' ) } ), list );

		page.call( 'crm-portal/activity', {}, 'activity.error' ).then( function( answer ) {

			if( page.alive() === false )
				return;

			page.clear( list );

			if( answer.ok !== true ) {
				list.appendChild( page.el( 'li', { class : 'bad', id : 'activity-error', role : 'alert', text : page.t( 'activity.error' ) } ) );
				return;
			}

			if( answer.body.rows.length === 0 )
				list.appendChild( page.el( 'li', { class : 'muted', text : page.t( 'activity.none' ) } ) );

			answer.body.rows.forEach( function( row ) {
				list.appendChild( page.el( 'li', { dataset : { kind : row.kind } },
					page.el( 'span', {}, page.el( 'b', { class : 'kind', text : kindWord( page, row.kind ) } ), ' · ', page.link( '#client-'+ row.client_id, row.client_title ), row.account !== '' ? page.el( 'span', { class : 'muted', text : ' · '+ row.account } ) : null, ' · ', activityTarget( page, row ) ),
					page.el( 'span', { class : 'r', text : page.stamp( row.at ) } ) ) );
			} );
		} );

		return box;
	} } );

	crm.overview.addNeed( { key : 'account', draw : function( page, need ) {
		return page.el( 'li', { dataset : { client : String( need.client_id ) } }, page.el( 'span', {}, page.el( 'span', { class : 'dot warn' } ), page.link( '#client-'+ need.client_id+ '-portal', need.client_title ), ' · '+ page.t( 'portal.need-account' ) ) );
	} } );

	// --- The page of a project on the customer's side ----------------------------------------------------------------------

	crm.sites.define( 'project' );
	crm.sites.add( { key : 'project', address : function( page, project ) {

		const base = addressOf( 'projects', page );

		return base === '' || project === null || typeof project !== 'object' || /^[A-Za-z0-9_-]{1,40}$/.test( String( project.id ) ) === false ? null : base+ '?project='+ encodeURIComponent( String( project.id ) );
	} } );

	crm.cards.addHead( 'project', { key : 'portal-pages', slot : 'menu', rank : 100, draw : function( page, record ) {

		const target = page.sitePage( 'project', record.project );

		if( target === null || record.client === null || record.client === undefined || record.client.active !== true )
			return [];

		return [ { label : page.t( 'plink.button' ), run : function() { linkFor( { client : record.client.id, target : target, object : page.t( 'plink.object-project' ) } ) } },
			{ label : page.t( 'here.menu' ), run : function() { inviteHere( record.client.id, target, page.t( 'here.page-project' ) ) } }, 'sep' ];
	} } );

	// --- The setup, the extras, the test phase -----------------------------------------------------------------------------

	// The accounts the portal has: the line portal-accounts of the status, which the server reads each time the setup is drawn - the page data is as old as the page, and a step that is closed on the page would stay open.
	// A line that is not there or does not know (state error) draws no row
	const accountsLine = function( status ) {
		return Array.isArray( status.lines ) === true ? status.lines.find( function( line ) { return line.key === 'portal-accounts' } ) ?? null : null;
	};

	crm.setup.addStep( { key : 'portal-accounts', rank : 700, word : function( page ) { return page.t( 'portal.step' ) }, done : function( status ) {

		const line = accountsLine( status );

		return line === null || ( line.state !== 'ok' && line.state !== 'none' ) ? null : line.state === 'ok';
	}, hint : function( status ) { return accountsLine( status )?.state === 'none' }, draw : function( page, status ) {
		return page.el( 'span', { class : 'state-note block', text : page.t( accountsLine( status )?.state === 'ok' ? 'portal.step-ok' : 'portal.step-todo' ) } );
	} } );

	crm.extras.add( { key : 'crm-host-note', word : function( page ) { return ' '+ page.t( 'portal-extra.crm-host-note' ) } } );
	crm.extras.add( { key : 'projects-missing', word : function( page ) { return ' '+ page.t( 'portal-extra.projects-missing' ) } } );
	crm.extras.add( { key : 'values-no-types', word : function( page ) { return ' '+ page.t( 'portal-extra.values-no-types' ) } } );

	crm.wipe.addCount( { key : 'portal', rank : 40, goes : function( page ) { return page.t( 'portal.wipe-goes' ) }, count : function( page, number ) { return page.t( 'portal.wipe-count', number ) } } );

	// --- Records and the logbook ---------------------------------------------------------------------------------------------

	crm.records.addKind( { kind : 'privacy', title : function( page ) { return page.t( 'privacy.record-title' ) } } );
	crm.records.addKind( { kind : 'consent', title : function( page ) { return page.t( 'consent.title' ) }, body : function( page, record ) {
		return page.has( 'consent.purpose-'+ record.purpose ) === true ? [ [ page.t( 'consent.purpose' ), page.t( 'consent.purpose-'+ record.purpose ) ] ] : [];
	} } );
	crm.records.addKind( { kind : 'revocation', title : function( page ) { return page.t( 'consent.title-revocation' ) }, body : function( page, record ) {
		return page.has( 'consent.purpose-'+ record.purpose ) === true ? [ [ page.t( 'consent.purpose' ), page.t( 'consent.purpose-'+ record.purpose ) ] ] : [];
	} } );

	/**
	 *	What the logbook says of an entry the portal wrote: the sentence of its kind and, where the entry names it, the label (the page a problem was reported on), as text
	 *
	 *	@param		{Object}	page
	 *	@param		{Object}	entry
	 *
	 *	@return		{string}
	 */
	const logged = function( page, entry ) {

		const label = entry.data !== null && typeof entry.data === 'object' && typeof entry.data.label === 'string' ? entry.data.label : '';

		return label === '' ? page.t( 'activity.logbook-'+ entry.kind ) : page.t( 'activity.logbook-with', page.t( 'activity.logbook-'+ entry.kind ), label );
	};

	[ 'problem-reported', 'privacy-agreed', 'consent-given', 'consent-revoked' ].forEach( function( kind ) {
		crm.logbook.addKind( { kind : kind, source : KEY, sentence : logged } );
	} );

	// --- The invitation of a first account in the form of a new client ---------------------------------------------------------

	// What was typed in the form that is open: the values the form posts and the answer is told of
	const fresh = { email : null, name : null, message : null, notify : null };

	crm.forms.extend( 'client-new', { key : KEY, rank : 600, draw : function( page, form ) {

		const note = page.el( 'p', { class : 'state-note', id : 'newclient-portal-text', text : page.t( 'invite.new-note' ) } );

		fresh.email = page.el( 'input', { id : 'f-portal-email', type : 'email', maxlength : '160', autocomplete : 'off' } );
		fresh.name = page.el( 'input', { id : 'f-portal-name', type : 'text', maxlength : '120', autocomplete : 'off' } );
		fresh.message = page.el( 'textarea', { id : 'f-portal-message', rows : '3', maxlength : String( MESSAGE_MAX ), spellcheck : 'true' } );
		fresh.notify = quiet() === true ? page.el( 'input', { type : 'checkbox', id : 'f-portal-notify', checked : true } ) : null;

		const rows = [
			{ name : 'portal_email', label : page.t( 'invite.email' ), control : fresh.email, hint : page.t( 'invite.new-hint' ) },
			{ name : 'portal_name', label : page.t( 'invite.name' ), control : fresh.name },
			{ name : 'portal_message', label : page.t( 'mailmsg.label' ), control : fresh.message, hint : page.t( 'mailmsg.hint' ) },
		];

		return page.el( 'div', { class : 'card pad', id : 'newclient-portal' }, page.el( 'h3', { text : page.t( 'invite.new-title' ) } ), note, page.formList( rows, form ),
			fresh.notify === null ? page.el( 'p', { class : 'state-note', id : 'invite-noquiet', text : page.t( 'invite.noperm' ) } ) : page.el( 'label', { class : 'check' }, fresh.notify, ' '+ page.t( 'invite.notify' ) ) );
	}, values : function() {

		if( fresh.email === null || fresh.email.value.trim() === '' )
			return null;

		const posted = { email : fresh.email.value.trim(), name : fresh.name.value, notify : fresh.notify === null ? true : fresh.notify.checked === true };

		if( posted.notify === true && fresh.message.value.trim() !== '' )
			posted.message = fresh.message.value.trim();

		return posted;
	}, done : function( page, answer ) {

		const told = answer.body.packages !== null && typeof answer.body.packages === 'object' ? answer.body.packages[KEY] : undefined;

		if( told === undefined || told === null )
			return;

		// The client is made whatever the account did: a refusal of the account is said, and the client's card is where it is tried once more
		if( typeof told.refused === 'string' && told.refused !== '' ) {
			page.toast( refusedSentence( page, told.refused ), true );
			return;
		}

		if( typeof told.link === 'string' && told.link !== '' ) {
			showLink( 'invite', told.link );
			page.toast( page.t( 'invite.sent-quiet' ) );
			return;
		}

		page.toast( page.t( told.mailed === true ? 'invite.sent' : 'invite.not-mailed' ), told.mailed !== true );
	} } );

	/**
	 *	The sentence of a code the server gave for an invitation that was not made
	 *
	 *	@param		{Object}	page
	 *	@param		{string}	code						As Accounts::invite() has it
	 *
	 *	@return		{string}
	 */
	const refusedSentence = function( page, code ) {

		const words = { invalid : 'crm_clients_email', long : 'crm_clients_long', message_long : 'crm_clients_long', message_format : 'crm_clients_format', format : 'crm_clients_format', unknown : 'crm_clients_unknown', database : 'crm_database' };
		const key = 'error.'+ ( words[code] ?? 'crm_portal_'+ code );

		return page.has( key ) === true ? page.t( key, code === 'message_long' ? MESSAGE_MAX : 120 ) : page.t( 'invite.refused' );
	};

	// --- The settings -----------------------------------------------------------------------------------------------------

	/**
	 *	A block of the settings with one Save: the fields of one or more settings of the portal, each a text, a switch or a choice. What is saved is what was changed, as the server takes it (a switch is 1 or 0), and a refusal
	 *	is said at the field it names with the typed text kept
	 *
	 *	@param		{Object}	page						The kit of the section
	 *	@param		{Object}	spec						id, title, note, fields ([ { key, label, hint, type : area | check | select, max, rows, options : [ [ value, word ] ] } ]), save, saves, saved and the sentences under the note (rows : [ [ word, value ] ])
	 *
	 *	@return		{Object}
	 */
	const settingsBlock = function( page, spec ) {

		const form = { controls : {}, notes : {}, dirty : false, form : true };
		const settings = page.settings;
		const mine = page.mine;
		const stored = {};
		const inputs = {};
		const save = page.el( 'button', { type : 'submit', class : 'btn primary', id : spec.id+ '-save', title : page.t( 'save.shortcut' ), text : page.t( 'settings.save' ) } );

		spec.fields.forEach( function( field ) {

			stored[field.key] = String( settings[field.key] ?? '' );

			if( field.type === 'check' )
				inputs[field.key] = page.el( 'input', { id : 'f-'+ field.key, type : 'checkbox', checked : stored[field.key] === '1' } );
			else if( field.type === 'select' )
				inputs[field.key] = page.el( 'select', { id : 'f-'+ field.key }, field.options.map( function( option ) { return page.el( 'option', { value : option[0], selected : option[0] === stored[field.key], text : option[1] } ) } ) );
			else if( field.type === 'line' )
				inputs[field.key] = page.el( 'input', { id : 'f-'+ field.key, type : 'text', maxlength : String( field.max ), autocomplete : 'off', value : stored[field.key] } );
			else
				inputs[field.key] = page.el( 'textarea', { id : 'f-'+ field.key, rows : String( field.rows ?? 6 ), maxlength : String( field.max ), spellcheck : 'true', value : stored[field.key] } );
		} );

		const valueOf = function( field ) { return field.type === 'check' ? ( inputs[field.key].checked === true ? '1' : '0' ) : inputs[field.key].value };
		const changed = function() { return spec.fields.some( function( field ) { return valueOf( field ) !== stored[field.key] } ) };

		const list = page.formList( spec.fields.map( function( field ) {
			return { name : field.key, label : page.t( field.label ), control : inputs[field.key], hint : field.hint === undefined ? undefined : page.t( field.hint ), extra : field.max === undefined ? undefined : page.charCount( inputs[field.key], field.max, 'f-'+ field.key+ '-count' ) };
		} ), form );

		spec.fields.forEach( function( field ) {
			[ 'input', 'change' ].forEach( function( name ) {
				inputs[field.key].addEventListener( name, function() {
					form.dirty = changed();

					if( form.dirty === true )
						page.arm( form );
					else
						page.release( form );
				} );
			} );
		} );

		const box = page.el( 'form', { class : 'card pad gap', id : spec.id, novalidate : 'novalidate', on : { submit : function( event ) {

			event.preventDefault();

			if( changed() === false ) {
				page.toast( page.t( 'portal.same' ) );
				return;
			}

			const posted = {};

			spec.fields.forEach( function( field ) {
				if( valueOf( field ) !== stored[field.key] )
					posted[field.key] = valueOf( field );
			} );

			save.disabled = true;

			page.api( 'crm/settings-save', posted ).then( function( answer ) {

				save.disabled = false;

				if( page.mine !== mine || page.alive() === false )
					return;

				if( answer.ok !== true ) {
					page.refuseAt( form, answer, 'error.settings' );
					return;
				}

				spec.fields.forEach( function( field ) {

					stored[field.key] = String( answer.body.settings[field.key] ?? '' );
					settings[field.key] = stored[field.key];

					if( field.type === 'check' )
						inputs[field.key].checked = stored[field.key] === '1';
					else
						inputs[field.key].value = stored[field.key];

					form.notes[field.key].textContent = '';
					inputs[field.key].classList.remove( 'err' );
					inputs[field.key].removeAttribute( 'aria-invalid' );
				} );

				form.dirty = false;
				page.release( form );

				// A text that was emptied is removed, and the toast says so
				page.toast( page.t( spec.removed !== undefined && spec.fields.every( function( field ) { return stored[field.key] === '' } ) ? spec.removed : spec.saved ) );

				if( typeof spec.after === 'function' )
					spec.after( stored );
			} );
		} } },
			page.el( 'h3', { text : page.t( spec.title ) } ), page.el( 'p', { class : 'state-note', text : page.t( spec.note ) } ), spec.top === undefined ? null : spec.top( settings ), list,
			page.el( 'div', { class : 'actions top' }, save, page.el( 'span', { class : 'state-note save-what', text : page.t( spec.saves ) } ) ) );

		page.submitter( spec.id, box, save, changed );

		return box;
	};

	/**
	 *	The line under the note of a text of the settings: when it changed last, or that it never was written
	 *
	 *	@param		{Object}	page
	 *	@param		{string}	key						The setting of the text
	 *	@param		{string}	when						The time the portal kept for it, '' for never
	 *	@param		{string}	never						The word of "never"
	 *	@param		{string}	since						The word of the day, with %s
	 *
	 *	@return		{Object}
	 */
	const writtenText = function( page, when, never, since ) {
		return when === '' ? page.t( never ) : page.t( since, page.dmy( when ) );
	};
	const writtenLine = function( page, when, never, since ) {
		return page.el( 'p', { class : 'state-note', id : 'written-'+ never.replace( /[^a-z-]/g, '' ), text : writtenText( page, when, never, since ) } );
	};

	/**
	 *	Ask once more what the server tells of the portal, when a setting is saved: the answer of the save holds the settings and nothing the portal adds to them (the day a text last changed, the address of the portal)
	 *
	 *	@param		{Object}	page
	 *
	 *	@return		{Promise}									What the server tells of the portal, as told() has it; the old one where the answer does not come
	 */
	const reread = function( page ) {

		return page.api( 'crm/settings-get', {} ).then( function( answer ) {

			if( answer.ok === true && page.alive() === true && answer.body !== null && typeof answer.body === 'object' && answer.body.packages !== null && typeof answer.body.packages === 'object' )
				page.view.packages = answer.body.packages;

			return told( page );
		} );
	};

	/**
	 *	What the server tells the owner of the portal besides the settings: the pages and the settings of Members that shape it
	 *
	 *	@param		{Object}	page
	 *
	 *	@return		{Object}									address, pages, members, mail_cap, privacy_changed, message_at; {} where the server said nothing
	 */
	const told = function( page ) {

		const found = page.view.packages !== null && typeof page.view.packages === 'object' ? page.view.packages[KEY] : undefined;

		return found !== null && typeof found === 'object' ? found : {};
	};

	/**
	 *	The card of the portal: where the clients find it, the pages it needs and whether the project has a route for each, the settings of Members that shape it
	 *
	 *	@param		{Object}	page
	 *
	 *	@return		{Object}
	 */
	const portalCard = function( page ) {

		const part = told( page );
		const pages = Array.isArray( part.pages ) === true ? part.pages : [];
		const members = Array.isArray( part.members ) === true ? part.members : [];
		const rows = [
			[ page.t( 'portal.address' ), part.address === undefined || part.address === '' ? page.t( 'portal.address-none' ) : part.address ],
			[ page.t( 'portal.mail-cap' ), typeof part.mail_cap === 'number' ? page.t( 'portal.mail-cap-value', part.mail_cap ) : page.t( 'portal.mail-cap-none' ) ],
		];

		return page.el( 'div', { class : 'card pad gap', id : 'portal' },
			page.el( 'h3', { text : page.t( 'portal.card-title' ) } ), page.el( 'p', { class : 'state-note', text : page.t( 'portal.card-note' ) } ), page.kv( rows ),
			page.el( 'h4', { text : page.t( 'portal.pages' ) } ),
			page.el( 'ul', { class : 'list-mini', id : 'portal-pages' }, pages.map( function( one ) {
				return page.el( 'li', { dataset : { present : one.present === true ? 'true' : 'false' } }, page.el( 'span', {}, page.el( 'code', { text : one.uri } ), one.address === '' ? '' : ' → '+ one.address ), page.badge( one.present === true ? 'signed' : 'warn', page.t( one.present === true ? 'portal.page-ok' : 'portal.page-missing' ) ) );
			} ) ),
			members.length === 0 ? page.el( 'p', { class : 'state-note', id : 'portal-members', text : page.t( 'portal.members-none' ) } ) : [ page.el( 'h4', { text : page.t( 'portal.members' ) } ), page.kv( members.map( function( one ) { return [ one.label, one.value+ ( page.has( 'portal.unit-'+ one.unit ) === true ? ' '+ page.t( 'portal.unit-'+ one.unit ) : '' ) ] } ) ) ] );
	};

	// The node of the card of the portal that is on the screen, for the block of the host to draw it anew
	const drawn = { card : null };

	crm.settings.addTab( { key : 'portal', rank : 450, word : function( page ) { return page.t( 'portal.title' ) } } );

	// The sections in the order the owner meets them: what the portal is, what it says (message, privacy, consents, greeting), what it shows, and where it lives
	[
		{ key : 'portal-card', rank : 10, word : 'portal.jump', build : portalCard },
		{ key : 'portal-message', rank : 20, word : 'message-all.title', build : function( page ) {
			let line = null;

			return settingsBlock( page, { id : 'message-all', title : 'message-all.title', note : 'message-all.note', saves : 'message-all.saves', saved : 'message-all.saved', removed : 'message-all.removed',
				fields : [ { key : 'portal_message', label : 'message-all.label', hint : 'message-all.hint', type : 'area', max : MESSAGE_MAX, rows : 5 } ],
				top : function() { line = writtenLine( page, told( page ).message_at ?? '', 'message-all.never', 'message-all.changed' ); return line },
				after : function() { reread( page ).then( function( part ) { line.textContent = writtenText( page, part.message_at ?? '', 'message-all.never', 'message-all.changed' ) } ) } } );
		} },
		{ key : 'portal-privacy', rank : 30, word : 'privacy.title', build : function( page ) {
			let line = null;

			return settingsBlock( page, { id : 'privacy', title : 'privacy.title', note : 'privacy.note', saves : 'privacy.saves', saved : 'privacy.saved',
				fields : [ { key : 'privacy_text', label : 'privacy.label', hint : 'privacy.hint', type : 'area', max : PRIVACY_MAX, rows : 12 } ],
				top : function() { line = writtenLine( page, told( page ).privacy_changed ?? '', 'privacy.never', 'privacy.changed' ); return line },
				after : function() { reread( page ).then( function( part ) { line.textContent = writtenText( page, part.privacy_changed ?? '', 'privacy.never', 'privacy.changed' ) } ) } } );
		} },
		{ key : 'portal-consents', rank : 40, word : 'consents.title', build : function( page ) {
			return settingsBlock( page, { id : 'consents', title : 'consents.title', note : 'consents.note', saves : 'consents.saves', saved : 'consents.saved',
				fields : [ { key : 'consent_social', label : 'consents.label-social', hint : 'consents.hint-social', type : 'area', max : MESSAGE_MAX, rows : 4 }, { key : 'consent_archive', label : 'consents.label-archive', hint : 'consents.hint-archive', type : 'area', max : MESSAGE_MAX, rows : 4 } ] } );
		} },
		{ key : 'portal-legal', rank : 50, word : 'portal-legal.title', build : function( page ) {
			return settingsBlock( page, { id : 'portal-legal', title : 'portal-legal.title', note : 'portal-legal.note', saves : 'portal-legal.saves', saved : 'portal-legal.saved',
				fields : [ { key : 'portal_legal', label : 'portal-legal.label', hint : 'portal-legal.hint', type : 'check' } ] } );
		} },
		{ key : 'portal-greeting', rank : 60, word : 'greeting.title', build : function( page ) {
			return settingsBlock( page, { id : 'greeting', title : 'greeting.title', note : 'greeting.note', saves : 'greeting.saves', saved : 'greeting.saved', fields : [
				{ key : 'greet_hello', label : 'greeting.hello', hint : 'greeting.hint-hello', type : 'check' }, { key : 'greet_sentence', label : 'greeting.sentence', hint : 'greeting.hint-sentence', type : 'check' },
				{ key : 'greet_facts', label : 'greeting.facts', hint : 'greeting.hint-facts', type : 'check' }, { key : 'welcome', label : 'greeting.welcome', hint : 'greeting.hint-welcome', type : 'check' } ] } );
		} },
		{ key : 'portal-bug-report', rank : 70, word : 'bug-report.title', build : function( page ) {
			return settingsBlock( page, { id : 'bug-report', title : 'bug-report.title', note : 'bug-report.note', saves : 'bug-report.saves', saved : 'bug-report.saved',
				fields : [ { key : 'bug_report', label : 'bug-report.label', hint : 'bug-report.hint', type : 'select', options : BUG_PLACES.map( function( place ) { return [ place, page.t( 'bug-report.'+ place ) ] } ) } ] } );
		} },
		{ key : 'portal-app-name', rank : 80, word : 'cportal.app-title', build : function( page ) {
			return settingsBlock( page, { id : 'app-name', title : 'cportal.app-title', note : 'cportal.app-note', saves : 'cportal.app-saves', saved : 'cportal.app-saved',
				fields : [ { key : 'app_name', label : 'cportal.app-label', hint : 'cportal.app-hint', type : 'line', max : NAME_MAX } ] } );
		} },
		{ key : 'portal-style', rank : 85, word : 'portal-style.title', build : function( page ) {

			// The styles the server offers, in its order; each has its word 'portal-style.<key>' in both languages
			const styles = Array.isArray( data( page ).styles ) === true ? data( page ).styles.filter( function( key ) { return typeof key === 'string' && page.has( 'portal-style.'+ key ) === true } ) : [];

			return settingsBlock( page, { id : 'portal-style', title : 'portal-style.title', note : 'portal-style.note', saves : 'portal-style.saves', saved : 'portal-style.saved',
				fields : [ { key : 'portal_style', label : 'portal-style.label', type : 'select', options : styles.map( function( key ) { return [ key, page.t( 'portal-style.'+ key ) ] } ) } ] } );
		} },
		{ key : 'portal-host', rank : 90, word : 'portal-host.title', build : function( page ) {

			// The sentence that says where the links and mails go: the address the server reports for the start page, which is the host once it is saved
			const live = function( part, host ) { return host === '' || part.address === undefined || part.address === '' ? '' : page.t( 'portal-host.live', part.address ) };
			const note = page.el( 'p', { class : 'state-note', id : 'portal-host-live', text : live( told( page ), String( page.settings.portal_host ?? '' ) ) } );

			return settingsBlock( page, { id : 'portal-host', title : 'portal-host.title', note : 'portal-host.note', saves : 'portal-host.saves', saved : 'portal-host.saved',
				fields : [ { key : 'portal_host', label : 'portal-host.label', hint : 'portal-host.hint', type : 'line', max : 253 } ], top : function() { return note },
				after : function( stored ) {
					reread( page ).then( function( part ) {

						note.textContent = live( part, stored.portal_host );

						// The card shows the address the links and mails take once the host is saved, and the pages under it
						if( drawn.card !== null ) {
							const fresh = portalCard( page );
							fresh.id = 'portal-card';
							drawn.card.replaceWith( fresh );
							drawn.card = fresh;
						}
					} );
				} } );
		} },
	].forEach( function( one ) {

		// The pill of the bar jumps to the block whose id is the key of the section: the node is given it where it was made with another
		crm.settings.addSection( { key : one.key, tab : 'portal', rank : one.rank, word : function( page ) { return page.t( one.word ) }, build : function( page ) {

			const node = one.build( page );

			node.id = one.key;

			if( one.key === 'portal-card' )
				drawn.card = node;

			return node;
		} } );
	} );

}( window ) );

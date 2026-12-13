/**
 *	Crm - Exercises in the portal
 *	portal-exercises.js		The script of the page of the exercises of the portal, in the bundle /.cache/crm-portal.js. The page works without it: the form of an exercise is a post that loads the page once more with the sentence of the answer. With it the form is sent
 *											without leaving the page, and what the server answers is put in place: the card of the exercise, its line in the list and - in the calendar - the sign of its day and the sentence a screen reader is told of the day.
 *
 *											NOTHING IS SHOWN AS DONE THAT THE SERVER HAS NOT SAID: the state of the page changes only for the answer 200 that names the exercise of the form and says done or undone. Every other answer - the page was open too long, too many tries, a day that does not fit, an
 *											exercise that is not there, a server that does not answer, an answer that is no answer of the form - leaves the page as it is and says why in the sentence of the page, in the card of the exercise. A page that was open too long sends the form the plain way, which
 *											loads the page with a token that is good. A form that is being sent is not sent a second time: the second click or key stroke of a double click does nothing.
 *
 *											Every word the script shows comes with the page, in the data attributes of the live region and of the form; it is put in as text and never as markup, and nothing else of the page - no title, no text of the owner - is read into a sentence. Every event is
 *											taken at the document, so that nothing is bound to an element that the page may draw a second time.
 */
( function() {

	'use strict';

	/**	The class a card, a row and a button wear for the state, and the classes of the two tones of the button	*/
	const CARD = 'crm-ex__card--done';
	const ROW = 'crm-ex__row--done';
	const PRIMARY = 'crm-btn--primary';
	const SECONDARY = 'crm-btn--secondary';

	/**
	 *	The value of a field of a form
	 *
	 *	@param		{Element}	form
	 *	@param		{string}	name
	 *
	 *	@return		{string}									'' where the form has no such field
	 */
	const field = function( form, name ) {

		const input = form.querySelector( 'input[name="' + name + '"]' );

		return input === null ? '' : String( input.value );
	};

	/**
	 *	The live region of the page, which carries the words as well
	 *
	 *	@return		{Element|null}
	 */
	const region = function() {

		return document.querySelector( '[data-ex-live]' );
	};

	/**
	 *	A word of the page
	 *
	 *	@param		{string}	name
	 *
	 *	@return		{string}
	 */
	const word = function( name ) {

		const live = region();

		return live === null ? '' : String( live.getAttribute( 'data-ex-' + name ) || '' );
	};

	/**
	 *	Say something to a screen reader
	 *
	 *	@param		{string}	text
	 *
	 *	@return		{void}
	 */
	const say = function( text ) {

		const live = region();

		if( live === null )
			return;

		live.textContent = '';
		live.textContent = text;
	};

	/**
	 *	Say why nothing was saved, in the card of the exercise; where the card has no place for it, to the screen reader
	 *
	 *	@param		{Element}	form
	 *	@param		{string}	text
	 *
	 *	@return		{void}
	 */
	const problem = function( form, text ) {

		const line = form.querySelector( '[data-ex-problem]' );
		const place = line === null ? null : line.querySelector( '[data-ex-problem-text]' );

		if( line === null || place === null ) {
			say( text );

			return;
		}

		place.textContent = text;
		line.hidden = false;
	};

	/**
	 *	Take the sentences of an earlier answer out of the card: the one the script said and the one a post left on the page
	 *
	 *	@param		{Element}	form
	 *
	 *	@return		{void}
	 */
	const clear = function( form ) {

		const line = form.querySelector( '[data-ex-problem]' );
		const card = form.closest( '[data-exercise-item]' );

		if( line !== null )
			line.hidden = true;

		if( card !== null )
			Array.from( card.querySelectorAll( '.crm-ex__note' ) ).forEach( function( note ) {
				note.hidden = true;
			} );
	};

	/**
	 *	The days of the overview that the mark of the form moves: every day for the mark of an assignment with no day, the day of the mark for any other. A day says "all done" when everything on it that is ticked off is done
	 *
	 *	@param		{string}	day							The day of the mark of the form, '' for the mark of the assignment as a whole
	 *	@param		{number}	step						1 for a mark that was given, -1 for one that was taken back
	 *
	 *	@return		{void}
	 */
	const days = function( day, step ) {

		Array.from( document.querySelectorAll( '[data-ex-day]' ) ).forEach( function( cell ) {

			if( day !== '' && cell.getAttribute( 'data-ex-day' ) !== day )
				return;

			const check = Number( cell.getAttribute( 'data-ex-check' ) );
			const done = Math.max( 0, Math.min( check, Number( cell.getAttribute( 'data-ex-done' ) ) + step ) );
			const all = check > 0 && done === check;
			const sign = cell.querySelector( '[data-ex-sign]' );
			const said = cell.querySelector( '[data-ex-said]' );

			cell.setAttribute( 'data-ex-done', String( done ) );

			if( sign !== null )
				sign.hidden = all === false;

			if( said !== null )
				said.textContent = said.getAttribute( all === true ? 'data-ex-said-all' : 'data-ex-said' ) || '';
		} );
	};

	/**
	 *	Put the state the server has confirmed in the page: the card, the line of the list, the button of the form and, in the calendar, the days
	 *
	 *	@param		{Element}	form
	 *	@param		{boolean}	done						Whether the exercise is done
	 *
	 *	@return		{void}
	 */
	const apply = function( form, done ) {

		const was = field( form, 'on' ) === '0';
		const item = field( form, 'item' );
		const day = field( form, 'day' );
		const card = form.closest( '[data-exercise-item]' );
		const button = form.querySelector( '[data-ex-button]' );
		const on = form.querySelector( 'input[name="on"]' );

		if( card !== null ) {
			card.classList.toggle( CARD, done );

			const badge = card.querySelector( '[data-ex-badge]' );

			if( badge !== null )
				badge.hidden = done === false;
		}

		Array.from( document.querySelectorAll( '[data-exercise-row]' ) ).forEach( function( row ) {

			if( row.getAttribute( 'data-exercise-row' ) !== item )
				return;

			row.classList.toggle( ROW, done );

			const badge = row.querySelector( '[data-ex-badge]' );

			if( badge !== null )
				badge.hidden = done === false;
		} );

		// The form asks for the other state next
		if( on !== null )
			on.value = done === true ? '0' : '1';

		if( button !== null ) {

			const label = button.querySelector( '[data-ex-label]' );
			const text = button.getAttribute( done === true ? 'data-ex-word-done' : 'data-ex-word-open' );

			button.classList.toggle( PRIMARY, done === false );
			button.classList.toggle( SECONDARY, done === true );

			Array.from( button.querySelectorAll( '[data-ex-icon]' ) ).forEach( function( mark ) {
				mark.hidden = ( mark.getAttribute( 'data-ex-icon' ) === 'done' ) !== done;
			} );

			if( label !== null && text !== null )
				label.textContent = text;
		}

		if( was !== done )
			days( day, done === true ? 1 : -1 );
	};

	/**
	 *	What an answer of the server means for the page
	 *
	 *	@param		{Element}				form
	 *	@param		{number}				status
	 *	@param		{Object|null}		data						The json of the answer; null where it is none
	 *
	 *	@return		{void}
	 */
	const settle = function( form, status, data ) {

		const code = data !== null && typeof data === 'object' && typeof data.code === 'string' ? data.code : '';

		// The answer of the form: the exercise of this form, and a state that says what it is
		if( status === 200 && data !== null && typeof data === 'object' && ( data.state === 'done' || data.state === 'undone' ) && String( data.item ) === field( form, 'item' ) && data.done === ( data.state === 'done' ) ) {
			apply( form, data.done );
			say( word( 'saved' ) );

			return;
		}

		// A page that was open too long: the plain post loads it with a token that is good, and says so
		if( status === 409 && code === 'crm_exercises_expired' ) {
			form.submit();

			return;
		}

		if( status === 429 && code === 'crm_exercises_limit' )
			problem( form, word( 'limit' ) );
		else if( ( status === 409 && code === 'crm_exercises_day' ) || ( status === 400 && code === 'crm_exercises_on' ) )
			problem( form, word( 'invalid' ) );
		else if( status === 404 )
			problem( form, word( 'missing' ) );
		else
			problem( form, word( 'failed' ) );
	};

	/**
	 *	Send a form with fetch. The page changes for the answer of the server and for nothing else
	 *
	 *	@param		{Element}	form
	 *
	 *	@return		{void}
	 */
	const send = function( form ) {

		const body = new window.FormData( form );

		body.append( 'script', '1' );
		clear( form );
		form.setAttribute( 'data-ex-sending', '1' );
		form.setAttribute( 'aria-busy', 'true' );

		const free = function() {
			form.removeAttribute( 'data-ex-sending' );
			form.removeAttribute( 'aria-busy' );
		};

		window.fetch( form.getAttribute( 'action' ), { method : 'POST', body : body, credentials : 'same-origin', headers : { 'Accept' : 'application/json' } } ).then( function( response ) {

			return response.json().then( function( data ) {
				return [ response.status, data ];
			}, function() {
				return [ response.status, null ];
			} );
		} ).then( function( answer ) {
			free();
			settle( form, answer[0], answer[1] );
		}, function() {
			free();
			problem( form, word( 'failed' ) );
		} );
	};

	document.addEventListener( 'submit', function( event ) {

		const form = event.target instanceof Element ? event.target.closest( '[data-ex-form]' ) : null;

		// A browser that cannot do it posts the form as it always did
		if( form === null || event.defaultPrevented === true || typeof window.fetch !== 'function' || typeof window.FormData !== 'function' )
			return;

		event.preventDefault();

		if( form.getAttribute( 'data-ex-sending' ) === '1' )
			return;

		send( form );
	} );
}() );

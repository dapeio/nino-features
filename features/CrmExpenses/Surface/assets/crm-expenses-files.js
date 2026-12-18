/**
 *	CrmExpenses		The rules of the attachments in the browser, the second script of the package crm-expenses: what is done with a file a person chose before it is sent, how an answer of the server is read, and which version a form goes on with. It
 *					holds no node, asks no browser for anything and calls nothing but the one name it publishes, so that every branch of it is run by the suite without a browser. The script of the page (crm-expenses.js) reads the picture, the canvas and
 *					the request and asks these functions what to do with what it got.
 *
 *					THE RULES, in one place: a PDF and an XML invoice are never touched and go as they are, or are refused where they are over the limit. A JPEG that is at most 2000 pixels on its longer side and fits the limit goes as it is; any
 *					other JPEG is drawn at 2000 pixels on its longer side as a JPEG of quality 0.8 (measured with a photograph of an A4 invoice: 140 to 180 KB, the smallest print of the invoice is still legible; 1600 pixels at 0.7 is not for a page that fills
 *					little of the photograph). A PNG that fits the limit and is at most 20 megapixels goes as it is - a screenshot of an invoice keeps its sharp text -, any other PNG becomes a JPEG on white ground at the same size and quality. Any other
 *					kind of file is refused with the reason, and so is a copy that is over the limit still: there is no second pass. A picture the browser cannot decode is sent as it is where it fits - the server decides what it is - and never as an empty copy.
 *
 *	@package		Dape/Nino
 */

( function( wn ) {

	'use strict';

	// The longer side of a picture that is redrawn, and the quality of the JPEG it is drawn as
	const EDGE = 2000;
	const QUALITY = 0.8;

	// The pixels of the largest PNG that is sent as it is: the number of pixels the server decodes
	const PIXELS = 20000000;

	// The codes of a 413 that say a file is too large for the server: the post that is over post_max_size (no fields arrive), the file over upload_max_filesize and the file over the limit of the package
	const LARGE = [ 'post_too_large', 'upload_too_large', 'crm_expenses_file_too_large' ];

	const KINDS = { 'image/jpeg' : 'jpeg', 'image/png' : 'png', 'application/pdf' : 'pdf', 'text/xml' : 'xml', 'application/xml' : 'xml' };
	const ENDINGS = { jpg : 'jpeg', jpeg : 'jpeg', png : 'png', pdf : 'pdf', xml : 'xml' };

	/**
	 *	What a file is for the browser's rules: by the type the browser gave and, where it gave none (a phone gives none for a file of the Files app), by the ending of the name. The server reads the bytes and has the last word
	 *
	 *	@param		{string}	type						The type of the file, '' where there is none
	 *	@param		{string}	name
	 *
	 *	@return		{string}									jpeg, png, pdf or xml; '' for any other
	 */
	const kindOf = function( type, name ) {

		const typed = String( type ).toLowerCase().trim();

		if( Object.hasOwn( KINDS, typed ) === true )
			return KINDS[typed];

		if( typed !== '' && typed !== 'application/octet-stream' )
			return '';

		const ending = /\.([A-Za-z0-9]{1,5})$/.exec( String( name ) );

		return ending !== null && Object.hasOwn( ENDINGS, ending[1].toLowerCase() ) === true ? ENDINGS[ending[1].toLowerCase()] : '';
	};

	/**
	 *	What is to be done with a file before it is sent
	 *
	 *	@param		{Object}	given						type, name, bytes (the size of the file), limit (the most bytes the page may send) and, for a picture the browser could read, width and height in pixels (as the person sees it: turned upright)
	 *
	 *	@return		{Object}									{ action : 'send' } for the file as it is; { action : 'shrink', edge, type, quality } for a copy that is drawn at most `edge` pixels on its longer side as `type`; { action : 'refuse', reason } with the reason empty (no bytes), type (a kind the package does not take) or size (more than the limit)
	 */
	const plan = function( given ) {

		const bytes = Number( given.bytes );
		const limit = Number( given.limit );
		const kind = kindOf( given.type ?? '', given.name ?? '' );
		const width = Number( given.width );
		const height = Number( given.height );

		if( Number.isFinite( bytes ) === false || bytes <= 0 )
			return { action : 'refuse', reason : 'empty' };

		if( kind === '' )
			return { action : 'refuse', reason : 'type' };

		const fits = Number.isFinite( limit ) === false || limit <= 0 || bytes <= limit;

		// A PDF and an XML invoice are not touched; a picture the browser could not read is sent where it fits and the server says what it is
		if( kind === 'pdf' || kind === 'xml' || ( width > 0 && height > 0 ) === false )
			return fits === true ? { action : 'send' } : { action : 'refuse', reason : 'size' };

		const longest = Math.max( width, height );
		const copy = { action : 'shrink', edge : Math.min( EDGE, longest ), type : 'image/jpeg', quality : QUALITY };

		if( kind === 'jpeg' )
			return longest <= EDGE && fits === true ? { action : 'send' } : copy;

		return width * height <= PIXELS && fits === true ? { action : 'send' } : copy;
	};

	/**
	 *	What is done with the copy that was drawn
	 *
	 *	@param		{number}	bytes						The size of the copy; 0 for a copy the browser could not make
	 *	@param		{number}	limit
	 *
	 *	@return		{Object}									{ action : 'send' } for the copy, or { action : 'refuse', reason : 'size' } where it is still over the limit - there is no second pass; { action : 'original' } for no copy
	 */
	const fitted = function( bytes, limit ) {

		if( Number.isFinite( Number( bytes ) ) === false || Number( bytes ) <= 0 )
			return { action : 'original' };

		return Number( limit ) > 0 && Number( bytes ) > Number( limit ) ? { action : 'refuse', reason : 'size' } : { action : 'send' };
	};

	/**
	 *	Whether an answer says that a file is too large, and for how many megabytes: the three answers a file over a limit gets, read the same way, and none of them a lost session or a stale token
	 *
	 *	@param		{Object}	answer					status and body of the answer
	 *	@param		{number}	[fallback]			The megabytes to name where the answer names none
	 *
	 *	@return		{number|null}							The megabytes (the first param of the answer, else the fallback; 0 where there is neither); null for any other answer
	 */
	const tooLarge = function( answer, fallback ) {

		const body = answer !== null && typeof answer === 'object' && answer.body !== null && typeof answer.body === 'object' ? answer.body : {};

		if( answer === null || typeof answer !== 'object' || answer.status !== 413 || LARGE.includes( body.code ) === false )
			return null;

		const named = Array.isArray( body.params ) === true ? Number( body.params[0] ) : NaN;

		return Number.isFinite( named ) === true && named > 0 ? named : ( Number.isFinite( Number( fallback ) ) === true ? Number( fallback ) : 0 );
	};

	/**
	 *	The version a form goes on with after an answer: a file that was added or taken moves the version of the entry, and a save with the old one would be refused as a change made elsewhere
	 *
	 *	@param		{Object}	answer
	 *	@param		{number}	version					The version the form had
	 *
	 *	@return		{number}									The version of the entry of the answer; the one the form had where the answer has none
	 */
	const versionAfter = function( answer, version ) {

		const body = answer !== null && typeof answer === 'object' && answer.ok === true && answer.body !== null && typeof answer.body === 'object' ? answer.body : {};
		const next = body.entry !== null && typeof body.entry === 'object' ? body.entry.version : undefined;

		return Number.isInteger( next ) === true && next > 0 ? next : version;
	};

	/**
	 *	How many more files an entry takes
	 *
	 *	@param		{number}	max							The most an entry has
	 *	@param		{number}	taken						The files it has and those that wait to be sent
	 *
	 *	@return		{number}
	 */
	const room = function( max, taken ) {
		return Math.max( 0, Number( max ) - Number( taken ) );
	};

	wn.Nino.crm.kit.publish( 'crm-expenses', Object.freeze( { EDGE : EDGE, QUALITY : QUALITY, PIXELS : PIXELS, kindOf : kindOf, plan : plan, fitted : fitted, tooLarge : tooLarge, versionAfter : versionAfter, room : room } ) );

}( window ) );

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;

	/**
	 *	Gate		The gate of the client: before a client reads a page of the portal it has taken note of the privacy text it is asked for and given the data a package needs of it (the conditions entered with
	 *							Slots::ready()), in this order. pending() says which step is next; callbackPending() sends a signed-in member whose client has one pending to the page of it (303, with ?next=<the page the member wanted>)
	 *							and onward() is the one place that decides whether a next from a request is a page to go on to: a path below the base of the portal, with a short query and a place on the page, and nothing else - no host,
	 *							no scheme, no second slash, no backslash, no dot segment, no encoded character in the path, no control character. A visitor, a member of no client and a client with nothing pending are not touched, and a
	 *							request that is no GET of a page of the portal never opens the database. A step whose page the project has no route for cannot be shown: the page the client asked for answers 404 then - the gate does not
	 *							let a client through for want of a page to send it to - and the line of the status names the page that is missing.
	 *
	 *							Where Members is off the portal has no member and the gate has nobody to ask: no page of the portal is answered with a client, and nothing here fails.
	 *
	 *	@package						Dape/Nino
	 */
	class Gate {

		/**	The steps of the gate	*/
		public const string PRIVACY = 'privacy';
		public const string DATA = 'data';

		/**	The longest page to go on to a request may name, the shape of the place on a page, and of one word of the query	*/
		public const int ONWARD_MAX = 300;
		private const string FRAGMENT = '/^[A-Za-z0-9_-]{1,64}$/D';

		/**
		 *	What a client has to do before it may read the pages of the portal
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	string										'privacy' while the privacy text is set and the client has not taken note of the text of now; else 'data' while the client has not given what a package needs of it; else ''
		 */
		public static function pending( array &$appData, array $client ): string {

			$standing = Privacy::standing( $appData, (int) $client['id'] );

			if( $standing['asked'] === true && $standing['agreed'] === false )
				return self::PRIVACY;

			return Slots::dataReady( $appData, $client ) === false ? self::DATA : '';
		}

		/**
		 *	Whether the entry of the privacy text stands in the navigation: the client has not agreed to the text it is asked for
		 *
		 *	@param		array 		&$appData
		 *	@param		array|null	$client				null for none
		 *
		 *	@return 	bool
		 */
		public static function privacyOpen( array &$appData, ?array $client ): bool {

			return $client !== null && self::pending( $appData, $client ) === self::PRIVACY;
		}

		/**
		 *	The page to go on to, as a request names it (?next= or the field next of a form): a path below the base of the portal and nothing else - with its query and, after it, the place on the page
		 *	(#offer-15). A host, a scheme, a second slash, a backslash, a dot segment, an encoded character in the path, a control character or a null byte make it none, and so does a path that is not below the
		 *	base. The query is the characters a query is written with; the place is letters, digits, hyphens and underscores - one # only, and nothing else behind it
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			$posted
		 *
		 *	@return 	string										The path with its query and place; '' for none
		 */
		public static function onward( array &$appData, mixed $posted ): string {

			if( is_string( $posted ) === false || $posted === '' || strlen( $posted ) > self::ONWARD_MAX )
				return '';

			[ $page, $place ] = array_pad( explode( '#', $posted, 2 ), 2, null );

			if( $place !== null && preg_match( self::FRAGMENT, $place ) !== 1 )
				return '';

			[ $path, $query ] = array_pad( explode( '?', $page, 2 ), 2, '' );
			$base = Pages::base( $appData );

			if( $base === '' || ( $path !== $base && str_starts_with( $path, $base. '/' ) === false ) || preg_match( '#^'. preg_quote( $base, '#' ). '(?:/[A-Za-z0-9]+(?:[._~-][A-Za-z0-9]+)*)*$#D', $path ) !== 1
				|| ( $query !== '' && preg_match( '/^[A-Za-z0-9_.~%=&+-]+$/D', $query ) !== 1 ) )
				return '';

			return $posted;
		}

		/**
		 *	The address of a step of the gate, with the page to go on to after it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$step					privacy or data
		 *	@param		string		$onward				As onward() has it; '' for none
		 *
		 *	@return 	string										A path; '' where the project has no page for the step
		 */
		public static function stepAddress( array &$appData, string $step, string $onward = '' ): string {

			$page = Pages::address( $appData, $step === self::PRIVACY ? Pages::PRIVACY : Pages::DATA );

			return $page === '' ? '' : $page. ( $onward === '' ? '' : '?next='. rawurlencode( $onward ) );
		}

		/**
		 *	Where a form of a step goes on to once it has done its work: the step that is pending next, else the page the member wanted
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it, read again after the form changed it
		 *	@param		string		$onward				As onward() has it
		 *
		 *	@return 	string										A path; '' for the page of the form, which answers with its state
		 */
		public static function proceed( array &$appData, array $client, string $onward ): string {

			$pending = self::pending( $appData, $client );

			if( $pending === '' )
				return $onward;

			$step = self::stepAddress( $appData, $pending );

			// A page to go on to that is the pending step itself is not wrapped in it again
			return $step === '' || preg_split( '/[?#]/', $onward, 2 )[0] === $step ? $onward : self::stepAddress( $appData, $pending, $onward );
		}

		/**
		 *	An address of the portal with the state saved in its query: the pages a client is led to after the last step of the gate say it once. The place on the page is left out - an anchor would scroll the note out of sight
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$address			A path of the portal with its query and place; '' for the start page
		 *
		 *	@return 	string										A path below the base; '' where the portal has no start page
		 */
		public static function saved( array &$appData, string $address ): string {

			$page = explode( '#', $address === '' ? Pages::base( $appData ) : $address, 2 )[0];

			return $page === '' ? '' : $page. ( str_contains( $page, '?' ) === true ? '&' : '?' ). 'state=saved';
		}

		/**
		 *	'/members/start': a sign-in that names a page - a link with a target, or the page the gate kept for a visitor - goes there, unless the gate has a step pending for the client: then the step comes first, with
		 *	that page as its next. A sign-in that names none - an invitation, a code asked for at the door - leads a client to the start page of the portal, where the start page of the website is no page of his; one that names only the start page of the portal itself (a bookmark, which the gate of Members keeps as the target) is led there by Members.
		 *	A member of no client, a sign-in that comes when Members is off and a client whose books cannot be read are left as they are: the sign-in does not fail for want of a place to go on to
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				account, target and to, as Members fires them
		 *
		 *	@return 	void
		 */
		public static function callbackStart( array &$appData, array &$args ): void {

			$target = (string) ( $args['target'] ?? '' );

			if( is_string( $args['account']['id'] ?? null ) === false || \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false || $target === Pages::base( $appData ) )
				return;

			try {
				$client = Accounts::ofMember( $appData, $args['account']['id'] );

				// A sign-in that names no page - an invitation, a code asked for at the door - leads a client to the portal, where the start page of the website is no page of his
				if( $target === '' ) {

					if( $client !== null && Pages::base( $appData ) !== '' )
						$args['to'] = Pages::base( $appData );

					return;
				}

				$pending = $client === null ? '' : self::pending( $appData, $client );
				$onward = self::onward( $appData, $target );
				$step = $pending === '' ? '' : self::stepAddress( $appData, $pending, $onward );

				// While the gate has a step pending for the client the step comes first, with the page - and the place on it - as its next, where the gate would lead the request there in a second answer and lose the place
				if( $step !== '' && $onward !== '' && preg_split( '/[?#]/', $target, 2 )[0] !== self::stepAddress( $appData, $pending ) )
					$args['to'] = $step;
			}
			catch( \PDOException $e ) {
				return;
			}
		}

		/**
		 *	'/members/farewell': a client who signs out ends on the portal, with the door of its sign-in, where the start page of the website is no page of his. A member of no client, a portal with no start page and a client whose books cannot be read are left as Members has them
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				account and to, as Members fires them
		 *
		 *	@return 	void
		 */
		public static function callbackFarewell( array &$appData, array &$args ): void {

			if( is_string( $args['account']['id'] ?? null ) === false || \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false || Pages::base( $appData ) === '' )
				return;

			try {
				if( Accounts::ofMember( $appData, $args['account']['id'] ) !== null )
					$args['to'] = Pages::base( $appData );
			}
			catch( \PDOException $e ) {
				return;
			}
		}

		/**
		 *	'/nino/http/response': the gate of the client. A member whose client has a step pending is answered 303 on every page of the portal but the pages of the steps themselves - the privacy page, and the page of the data while
		 *	the data is the step that is next; the sign-out is an endpoint of Members and no page of the portal. The Location is the page of the step with ?next=<the page the member wanted, path and query> where that is a page of the portal.
		 *	A client that still has to take note of the privacy text is sent there from the page of the data as well
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackPending( array &$appData, array &$request ): void {

			$route = (string) ( $request['/nino/http/response']['uri'] ?? '' );

			// The manifest, the icons, the robots file and the fonts of the style sheet are answers of the portal that look at nobody: their uris have a dot or a star, and are no page (Pages::inside())
			if( Pages::inside( $route ) === false || ( $request['/nino/http/request']['method'] ?? '' ) !== 'GET' || ( $request['/nino/http/response']['statusCode'] ?? 200 ) !== 200 )
				return;

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false || \Nino\Modules\Members::current( $appData ) === null )
				return;

			try {
				// The account of a client that is off reaches no page of the portal
				if( Accounts::switchedOff( $appData ) === true ) {
					self::notFound( $request );

					return;
				}

				$client = Accounts::current( $appData );
				$pending = $client === null ? '' : self::pending( $appData, $client );
			}
			catch( \PDOException $e ) {

				// A client whose books cannot be read is not let through for it: the page is not answered. A database that another process holds is no client that is not there: the page is asked for again
				if( Write::busy( $e ) === true )
					self::busy( $appData, $request );
				else
					self::notFound( $request );

				return;
			}

			if( $pending === '' || $route === Pages::PRIVACY || ( $route === Pages::DATA && $pending === self::DATA ) )
				return;

			// The page the member wanted: its path and its query, a next of its own among them - it is kept on the way to the same place and checked by onward() once more
			$query = $request['/nino/http/request']['query'] ?? [];
			$flat = [];

			foreach( is_array( $query ) === true ? $query : [] as $name => $value )
				if( is_string( $value ) === true && preg_match( '/^[A-Za-z0-9_-]{1,40}$/D', (string) $name ) === 1 )
					$flat[(string) $name] = $value;

			$wanted = self::onward( $appData, (string) ( $request['/nino/http/request']['uri'] ?? '' ). ( $flat === [] ? '' : '?'. http_build_query( $flat, '', '&', PHP_QUERY_RFC3986 ) ) );
			$step = self::stepAddress( $appData, $pending, $wanted === Pages::base( $appData ) ? '' : $wanted );

			if( $step === '' ) {
				self::notFound( $request );

				return;
			}

			// The start page is where the gate leads after its steps anyway: no next for it
			\Nino\Http::redirect( $appData, $request, $step, 303 );
		}

		/**
		 *	The privacy text comes first: of the forms of the portal only the agreement itself, the sign-out and the language go through before it is confirmed. Any other form of a client that has not confirmed it is sent to the
		 *	page of the text, and nothing is written, mailed or asked for
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	bool											True where the answer is the redirect, and the form is to go no further
		 */
		public static function privacyFirst( array &$appData, array &$request, array $client ): bool {

			if( self::pending( $appData, $client ) !== self::PRIVACY )
				return false;

			self::redirect( $appData, $request, self::stepAddress( $appData, self::PRIVACY ) );

			return true;
		}

		/**
		 *	An address of the portal with a state in its query: the page of a form after it was posted says what became of it once. The place on the page stays, the state is put in front of it
		 *
		 *	@param		string		$page					A path with its query and place
		 *	@param		string		$state				The value of ?state=
		 *
		 *	@return 	string
		 */
		public static function withState( string $page, string $state ): string {

			[ $address, $place ] = array_pad( explode( '#', $page, 2 ), 2, null );

			return $address. ( str_contains( $address, '?' ) === true ? '&' : '?' ). 'state='. $state. ( $place === null ? '' : '#'. $place );
		}

		/**
		 *	The answer of a form: 303 to a page of the portal; where the portal has no page for it - the project's routes lack it - there is nowhere to go and the answer is 404
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$to						A path of the site, '' for none
		 *
		 *	@return 	void
		 */
		public static function redirect( array &$appData, array &$request, string $to ): void {

			if( $to === '' ) {
				self::notFound( $request );

				return;
			}

			\Nino\Http::redirect( $appData, $request, $to, 303 );
		}

		/**
		 *	A plain answer in no cache: the 404 of a page the gate cannot let through and cannot send on, of a form posted by nobody it is for, and the other short answers of the routes of the portal
		 *
		 *	@param		array 		&$request
		 *	@param		int				$status
		 *	@param		string		$body
		 *
		 *	@return 	void
		 */
		public static function answer( array &$request, int $status, string $body ): void {

			$request['/nino/http/response']['statusCode']								= $status;
			$request['/nino/http/response']['body']										= $body;
			$request['/nino/http/response']['header']['Content-Type']		= 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control']	= 'no-store';
			unset( $request['/nino/http/response']['header']['Location'] );
		}

		/**
		 *	The answer to a post that could not be taken because the database is held by another process: 503 with Retry-After and a sentence that says to send it once more, in no cache and in the language of the request (the word
		 *	/feature/crm-portal/form/busy of the project; the English one where the project lacks it). It is said where the post wrote nothing: the lock is not got before the step begins, or the step wrote nothing in the database
		 *	and what it did in Members stands (Write::inAccount(), $writes)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function busy( array &$appData, array &$request ): void {

			$text = \Nino\Html::resolveTextfill( $appData, Mail::WORDS. 'form/busy' );

			self::answer( $request, 503, $text !== null && trim( $text ) !== '' ? $text : 'The portal is busy at the moment and has kept nothing of this - please send it once more.' );
			$request['/nino/http/response']['header']['Retry-After'] = '5';

			// In the frame of the portal where the project has the page: the sentence is what a person reads, with the way back to what was typed (the page it came from keeps it in the browser). The title of the page is the one of the start page
			if( $text !== null && trim( $text ) !== '' && \Nino\Feature::template( $appData, '/templates', 'page-portal-busy' ) !== '' ) {
				$request['/nino/http/response']['body'] = '[template /templates/page-portal-busy]';
				$request['/nino/http/response']['uri'] = Pages::HOME;
				$request['/nino/http/response']['header']['Content-Type'] = 'text/html; charset=utf-8';
			}
		}

		/**
		 *	The answer to a post by somebody it is not for: a visitor, a member of no client, and Members off are told nothing of what the route is
		 *
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function notFound( array &$request ): void {

			self::answer( $request, 404, 'Not Found' );
		}
	}
}

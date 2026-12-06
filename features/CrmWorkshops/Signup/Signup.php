<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Signup	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {

	use Nino\Modules\Crm\Records;
	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\Pages;
	use Nino\Modules\CrmPortal\Privacy;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Signup						The public side of an event: its page at /<path>/<uid> (the setting path, events where nothing is saved) and the sign-up in two steps. The page is a page of the website in the frame of the portal
	 *										(its template page-workshops-card: the head and the foot of the portal, no gate - a visitor has no account) and Blocks draws what is in it. Only where the portal is on (CrmWorkshops::init() asks):
	 *										without it no route is registered, and every address under /<path> is the 404 of the project.
	 *
	 *										Where it answers. With the portal under a host of its own (the setting of the portal) the page is that host's and no other host's: the portal maps /<path>/<uid> into its path space as
	 *										<base>/<path>/<uid> (CrmPortal\Host), the routes of this class are registered for both, and a get on the site's host is sent to the portal host with 301 (a post is a 404). Without a host of the portal the page is the
	 *										site's, at /<path>/<uid>, and <base>/<path>/<uid> is not there. The paths are opened for the gate of Members ('/members/open'), so that the page needs no sign-in under the protected prefix /portal.
	 *										The portal's own path space is <base> = /portal: a project that gave the start page of the portal another address has no page on the portal host.
	 *
	 *										GET   /<path>/<uid>											the page. A draft and a uid nobody has are the same 404 (the site's own, one lookup each); the other states are told: open, full (the waiting list),
	 *																												cancelled and closed with the sentence, over and past the last day to sign up with the sentence and without the form. ?state=sent is the answer of
	 *																												the first step. Every answer under /<path> carries X-Robots-Tag noindex, nofollow, whatever the state and whichever host
	 *										POST  /<path>/<uid>/signup							the first step: the address, the token of the form and a honeypot. Whatever the address is - unknown, a client, registered, waiting, cancelled, rate
	 *																												limited - the answer is the same redirect to ?state=sent and it goes out before any work is done: the counting (10 tries an hour for a visitor, 3 for
	 *																												an address at one event, 6 for a mailbox, the "+tag" of an address not counted), the row or the link and the mail come after the answer (later()), so
	 *																												that what the answer costs says nothing of the address. No mail goes to an address that was not counted
	 *										GET   /<path>/<uid>/r/<token>						the second step: it shows and changes nothing (a mail scanner opens links). A pending registration: the state of the seats and - for an address that
	 *																												belongs to a client - the name cut to a first name and an initial, the terms with a box and the button; for any other the fields of a client, the
	 *																												privacy policy of the portal and the terms with boxes. A finished one: its state and the cancellation. A token that is none, unknown or run out, one of
	 *																												another event: the page of the event with the sentence that the link is not valid (404). Never indexed, never cached, never sent on in a Referer
	 *										POST  /<path>/<uid>/r/<token>						do=complete finishes it, do=cancel gives the seat back (until the last day to cancel). Each in one transaction (Registrations); the answer is a
	 *																												redirect to the page with ?state=...
	 *
	 *										The guard of the kernel refuses a post without the token of the session (403, the page is shown a second time with a sentence). Every state is a value of the query that is looked up in a list, never written out.
	 *										An address that belongs to several active clients is the first one's (the lowest id): the visitor is asked nothing and is shown the first name and the initial of that client only, as for one.
	 *										The mails the visitor sets off are of the kind CLIENT (Mails::queue()); a person gets none that the counter did not allow.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Signup {

		/**	The word of the address below the directory of the project where the setting says nothing, the names a setting may not take, and the start of the path space of the portal	*/
		public const string DEFAULT_PATH = 'events';
		private const array RESERVED = [ 'portal', 'crm', 'nino', 'features', 'data', 'images', 'templates', 'assets', 'members', 'files', 'api' ];
		public const string PORTAL = '/portal';

		/**	The template every public page is drawn in (the project's own copy)	*/
		public const string PAGE = '/templates/page-workshops-card';

		/**	What the shortcodes read of the request: the event, the kind of page and what it says	*/
		public const string VIEW = './crm-workshops/view';

		/**	The set of the request: the mark a response carries, that it is of this page, for the output callback	*/
		private const string ANSWER = './crm-workshops/answer';
		private const string PUBLIC = './crm-workshops/public';

		/**	The tags the head of the portal has no place for: the canonical address, the description and the picture of the sharing, each with its one value	*/
		private const string TAGS_CANONICAL = '<link rel="canonical" href="[[value]]"><meta property="og:url" content="[[value]]">';
		private const string TAGS_DESCRIPTION = '<meta name="description" content="[[value]]"><meta property="og:description" content="[[value]]">';
		private const string TAGS_IMAGE = '<meta property="og:image" content="[[value]]"><meta name="twitter:image" content="[[value]]">';

		/**	The counters of the first step, one for each purpose: the visitor (its address), the address at one event, the mailbox over all events, and the lines of the log of a mail that was lost	*/
		private const string BY_VISITOR = 'workshops-visitor';
		private const string BY_ADDRESS = 'workshops-address';
		private const string BY_MAILBOX = 'workshops-mailbox';
		private const string BY_LOG = 'workshops-lost';

		/**	How many tries of the first step a visitor and an address at one event get in an hour, and how many mails an hour one mailbox gets over all events	*/
		private const int PER_VISITOR = 10;
		private const int PER_ADDRESS = 3;
		private const int PER_MAILBOX = 6;

		/**	The states a page may say through ?state=	*/
		private const array STATES = [ 'sent', 'invalid', 'done', 'cancelled' ];

		/**
		 *	The word the public address is below the directory of the project: the setting path, read without the database
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Without slashes
		 */
		public static function word( array &$appData ): string {

			$word = \Nino\Features::setting( $appData, \Nino\Modules\CrmWorkshops::KEY, 'path', self::DEFAULT_PATH );

			return is_string( $word ) === true && preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $word ) === 1 && in_array( $word, self::RESERVED, true ) === false ? $word : self::DEFAULT_PATH;
		}

		/**
		 *	The routes, the callbacks and the shortcodes of the public side; the word of the address is read once here
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			$word = self::word( $appData );

			foreach( [ '/'. $word, self::PORTAL. '/'. $word ] as $base ) {

				$appData['/nino/http/routes']['GET:/'. $base. '/*'] = [ 'uri' => $base. '/*' ];
				$appData['/nino/http/routes']['POST:/'. $base. '/*'] = [ 'uri' => $base. '/*' ];

				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. $base. '/*', [ self::class, 'callbackGet' ] );
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/POST:/'. $base. '/*', [ self::class, 'callbackPost' ] );
			}

			\Nino\Callbacks::registerCallback( $appData, '/members/open', [ self::class, 'callbackOpen' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/output', [ self::class, 'callbackOutput' ] );

			// The words of the markup parts are the words of the package in the language of the request, and the style sheet of the page is a part of the style sheet of the portal
			$package = [ 'package' => \Nino\Modules\CrmWorkshops::KEY ];
			\Nino\Modules\CrmPortal\Slots::words( $appData, $package + [ 'key' => 'workshops', 'root' => '/feature/'. \Nino\Modules\CrmWorkshops::KEY. '/' ] );
			\Nino\Modules\CrmPortal\Slots::style( $appData, $package + [ 'key' => 'workshops', 'file' => '/features/CrmWorkshops/assets/workshops-site.css' ] );

			Blocks::init( $appData );
		}

		/**
		 *	'/members/open': the page needs no sign-in, though it lies below the protected prefix /portal of the gate of Members
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$list
		 *
		 *	@return 	void
		 */
		public static function callbackOpen( array &$appData, array &$list ): void {

			$list[] = self::PORTAL. '/'. self::word( $appData ). '/*';
		}

		/**
		 *	GET: the page of an event and the page a link opens
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackGet( array &$appData, array &$request ): void {

			$where = self::resolve( $appData, $request );

			if( $where === null )
				return;

			[ $event, $token, $signup ] = $where;

			if( $signup === true ) {
				self::notFound( $appData, $request );
				return;
			}

			$query = is_array( $request['/nino/http/request']['query'] ?? null ) === true ? $request['/nino/http/request']['query'] : [];
			$state = is_string( $query['state'] ?? null ) === true && in_array( $query['state'], self::STATES, true ) === true ? $query['state'] : '';

			if( $token === null ) {
				self::show( $appData, $request, $event, [ 'kind' => 'event', 'state' => $state ] );
				return;
			}

			$registration = Registrations::byToken( $appData, $token, \Nino\Modules\CrmWorkshops::clock( $appData ) );

			if( $registration === null || (int) $registration['event_id'] !== (int) $event['id'] ) {
				self::show( $appData, $request, $event, [ 'kind' => 'invalid' ], 404 );
				return;
			}

			self::show( $appData, $request, $event, self::viewOf( $appData, $event, $registration, $token ) + [ 'state' => $state ] );
		}

		/**
		 *	POST: the first step, and what the page of a link does
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackPost( array &$appData, array &$request ): void {

			$where = self::resolve( $appData, $request );

			if( $where === null )
				return;

			[ $event, $token, $signup ] = $where;

			// A post goes to the first step or to the page of a link, and to nothing else
			if( $token === null && $signup === false ) {
				self::notFound( $appData, $request );
				return;
			}

			// The guard of the kernel refused the token of the session: the page is shown a second time, with the sentence that the page was open too long
			if( \Nino\Csrf::blocked( $request ) === true ) {

				$registration = $token === null ? null : Registrations::byToken( $appData, $token, \Nino\Modules\CrmWorkshops::clock( $appData ) );
				$view = $registration !== null && (int) $registration['event_id'] === (int) $event['id'] ? self::viewOf( $appData, $event, $registration, (string) $token ) : [ 'kind' => 'event' ];
				self::show( $appData, $request, $event, $view + [ 'state' => '', 'expired' => true ], 403 );

				return;
			}

			if( $token === null ) {
				self::first( $appData, $request, $event );
				return;
			}

			$registration = Registrations::byToken( $appData, $token, \Nino\Modules\CrmWorkshops::clock( $appData ) );

			if( $registration === null || (int) $registration['event_id'] !== (int) $event['id'] ) {
				self::show( $appData, $request, $event, [ 'kind' => 'invalid' ], 404 );
				return;
			}

			$do = is_string( $_POST['do'] ?? null ) === true ? $_POST['do'] : '';

			if( $do === 'cancel' )
				self::cancel( $appData, $request, $event, $registration, $token );
			else if( $do === 'complete' )
				self::complete( $appData, $request, $event, $registration, $token );
			else
				self::show( $appData, $request, $event, self::viewOf( $appData, $event, $registration, $token ), 400 );
		}

		/**
		 *	'/nino/http/output': the answers of this page are told apart from the others by the mark the response carries. None is for a search engine, whichever host answers; a page of the event
		 *	is never cached and sends nothing on in a Referer; the head of the portal has no canonical link, no og:url and no picture of the sharing, so the page puts them in: the canonical address and og:url
		 *	are the event's (the token of a link is the credential of one person), the picture is the banner where there is one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackOutput( array &$appData, array &$request ): void {

			// The language picker answers a switch with a redirect to the route of the page, and the route of this page is a pattern (/<path>/*): the redirect goes back to the address that was asked for
			$to = $request['/nino/http/response']['header']['Location'] ?? null;
			$word = preg_quote( self::word( $appData ), '~' );

			if( is_string( $to ) === true && preg_match( '~/'. $word. '/\*$~D', $to ) === 1 ) {

				$path = (string) strtok( (string) ( $request['REQUEST_URI'] ?? '' ), '?' );

				if( preg_match( '~^(?:/[A-Za-z0-9_.-]+)*/'. $word. '/[a-z2-7]{16}(?:/r/[A-Za-z0-9_-]{43})?$~D', $path ) === 1 )
					$request['/nino/http/response']['header']['Location'] = $path;
			}

			if( ( $request[self::ANSWER] ?? false ) === true )
				$request['/nino/http/response']['header']['X-Robots-Tag'] = 'noindex, nofollow';

			$mark = $request[self::PUBLIC] ?? null;

			if( is_array( $mark ) === false )
				return;

			$response = &$request['/nino/http/response'];
			$response['header']['Referrer-Policy'] = 'no-referrer';
			$response['header']['Cache-Control'] = 'private, no-store';

			if( is_string( $response['body'] ?? null ) === false || \Nino\Http::answersHtml( $response ) === false )
				return;

			$escape = static fn( string $value ): string => View::esc( $value );
			$tags = '';
			$canonical = (string) $mark['canonical'];

			if( $canonical !== '' )
				$tags .= strtr( self::TAGS_CANONICAL, [ '[[value]]' => $escape( $canonical ) ] );

			if( (string) $mark['description'] !== '' )
				$tags .= strtr( self::TAGS_DESCRIPTION, [ '[[value]]' => $escape( (string) $mark['description'] ) ] );

			if( (string) $mark['image'] !== '' )
				$tags .= strtr( self::TAGS_IMAGE, [ '[[value]]' => $escape( (string) $mark['image'] ) ] );

			// One replacement, at the first closing tag of the head: the bracket of a value never starts a call, the values are escaped above
			$response['body'] = $tags === '' ? $response['body'] : (string) preg_replace_callback( '~</head>~i', static fn( array $found ): string => $tags. $found[0], $response['body'], 1 );
		}

		/**
		 *	The event a request names, after the checks that decide whether this host and this request answer it at all: the template of the page is there, the host is the right one, the path is
		 *	/<path>/<uid> or /<path>/<uid>/r/<token> (or /<path>/<uid>/signup for a post), the uid is an event that is visible. Everything else is the 404 of the site
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	array|null								[ the event, the token or null, whether the path is the one of the first step ]; null with the response made
		 */
		private static function resolve( array &$appData, array &$request ): ?array {

			// Every answer under /<path> is marked: none is for a search engine (see callbackOutput())
			$request[self::ANSWER] = true;

			// An answer made before this one - the redirect of the language picker - is the answer
			if( (int) ( $request['/nino/http/response']['statusCode'] ?? 200 ) >= 300 && (int) ( $request['/nino/http/response']['statusCode'] ?? 200 ) < 400 )
				return null;

			// The code was uploaded and the project has not the template of the page yet (the update has not run): no page is drawn from nothing. Every answer is the same 503, which says nothing of an event
			if( \Nino\Filesystem::fileExists( $appData, self::PAGE. '.tpl' ) === false ) {

				trigger_error( 'Workshops: the template '. self::PAGE. '.tpl is missing, so no page of an event is drawn - run the update of the feature in the Features panel', E_USER_WARNING );
				self::plain( $request, 503, 'Service Unavailable' );
				$request['/nino/http/response']['header']['Retry-After'] = '600';

				return null;
			}

			$word = self::word( $appData );
			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$portal = str_starts_with( $uri, self::PORTAL. '/'. $word. '/' );
			$hosted = Host::configured( $appData ) !== '';

			// The page is the portal host's where there is one - whichever way its path is spelt there - and the site's where there is none
			if( $hosted === true ? Host::active( $appData, $request ) === false : $portal === true ) {

				// A link in a mail from before the host was set is the site's: a get on the site's own host is sent to the host of the portal, with the path of the link (a post is not)
				if( $portal === false && ( $request['/nino/http/request']['method'] ?? '' ) === 'GET' && Host::onSite( $appData, $request ) === true && preg_match( '~^/'. preg_quote( $word, '~' ). '/[a-z2-7]{16}(?:/r/[A-Za-z0-9_-]{43})?$~D', $uri ) === 1 ) {

					$to = \Nino\Html::absoluteUrl( $appData, Pages::base( $appData ). $uri );

					if( $to !== '' && Pages::base( $appData ) !== '' ) {
						\Nino\Http::redirect( $appData, $request, $to, 301 );
						return null;
					}
				}

				self::notFound( $appData, $request );
				return null;
			}

			$rest = substr( $uri, strlen( $portal === true ? self::PORTAL. '/'. $word : '/'. $word ) );

			if( preg_match( '~^/([a-z2-7]{16})(?:/(signup)|/r/([A-Za-z0-9_-]{43}))?$~D', $rest, $found ) !== 1 ) {
				self::notFound( $appData, $request );
				return null;
			}

			try {
				$event = Store::get( $appData, $found[1] );

				// What nobody needs any more goes when a page is read as well as when one is written: the sign-ups that were never finished, the links that ran out
				if( ( $request['/nino/http/request']['method'] ?? '' ) === 'GET' )
					Registrations::tidy( $appData, \Nino\Modules\CrmWorkshops::clock( $appData ) );
			}
			catch( \PDOException $e ) {
				trigger_error( 'Workshops: '. $e->getMessage(), E_USER_WARNING );
				self::plain( $request, 503, 'Service Unavailable' );
				$request['/nino/http/response']['header']['Retry-After'] = '60';

				return null;
			}

			// A draft is not there; the answer is the one for a uid nobody has
			if( $event === null || $event['state'] === 'draft' ) {
				self::notFound( $appData, $request );
				return null;
			}

			return [ $event, $found[3] ?? null, ( $found[2] ?? '' ) === 'signup' ];
		}

		/**
		 *	The first step: the address
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$event
		 *
		 *	@return 	void
		 */
		private static function first( array &$appData, array &$request, array $event ): void {

			$clock = \Nino\Modules\CrmWorkshops::clock( $appData );
			$to = self::path( $appData, $event ). '?state=';

			// The sign-up of an event nobody can sign up for is nothing: the page says why
			if( Rules::closed( $event, $clock ) !== null ) {
				\Nino\Http::redirect( $appData, $request, self::path( $appData, $event ), 303 );
				return;
			}

			// A honeypot: a field no person sees. A bot that fills it is answered as everybody is
			if( ( $_POST['homepage'] ?? '' ) !== '' ) {
				\Nino\Http::redirect( $appData, $request, $to. 'sent', 303 );
				return;
			}

			$address = Rules::email( $_POST['email'] ?? null );

			if( $address === null ) {
				\Nino\Http::redirect( $appData, $request, $to. 'invalid', 303 );
				return;
			}

			// From here the answer is the same whoever the address is, and it goes out before any of the work is done - the counting, the row, the mail - so that how long the answer takes
			// says nothing of the address or of the limits (see later())
			$ip = \Nino\Http::getClientIp( $appData );
			$locale = \Nino\Locales::getCurrentLocale( $appData );

			// The limit of an address is the one of the person: the "+tag" in front of the @ is the same mailbox, and it holds for one event, so that three tries of a stranger hold back the sign-up
			// for that event alone
			$base = (string) preg_replace( '/\+[^@]*@/', '@', $address['key'] );

			self::later( $appData, static function() use ( &$appData, $event, $address, $locale, $clock, $ip, $base ): void {

				$visitor = \Nino\Feature::count( $appData, self::BY_VISITOR, $ip, self::PER_VISITOR, 3600 );
				$perEvent = \Nino\Feature::count( $appData, self::BY_ADDRESS, $event['uid']. ':'. $base, self::PER_ADDRESS, 3600 );
				$perMailbox = \Nino\Feature::count( $appData, self::BY_MAILBOX, $base, self::PER_MAILBOX, 3600 );

				// A try over a limit makes no row, no link and no mail
				if( $perEvent === false || $perMailbox === false || $visitor === false )
					return;

				try {
					$asked = Registrations::ask( $appData, $event, $address, $locale, $clock );
					$registration = $asked['registration'];
					$kind = $registration['state'] === 'pending' ? 'link' : 'status';

					// The key is the registration and the moment of this ask: a link asked for a second time is a mail of its own, and the same ask twice is one mail
					$sent = Mails::queue( $appData, $kind, $event, $registration, [ 'token' => $asked['token'] ], \Nino\Modules\CrmWorkshops::KEY. '/'. $kind. '-'. $registration['uid']. '-'. max( (int) $registration['updated_at'], $clock ), \Nino\Mail::CLIENT );

					if( $sent['queued'] === false )
						self::lost( $appData, $kind, $event, $registration, $sent['reason'] );
				}
				catch( \PDOException $e ) {
					trigger_error( 'Workshops: '. $e->getMessage(), E_USER_WARNING );
				}
			} );

			\Nino\Http::redirect( $appData, $request, $to. 'sent', 303 );
		}

		/**
		 *	Do work after the answer has gone out: where PHP can hand the answer to the client before the script ends (fastcgi_finish_request(), php-fpm and the likes) the client has it at
		 *	once and the work runs after; the session is let go first, so that the next request of the visitor does not wait for the work on its lock. Where there is no such function
		 *	(php -S, mod_php) the answer waits for the work, and what the POST takes shows whether a limit was reached - and nothing more. A process that dies in the work says so in the error
		 *	log of PHP and sends no mail; the row or the link it wrote stands. A test sets './crm-workshops/sync' to have the work done where it stands
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$work
		 *
		 *	@return 	void
		 */
		private static function later( array &$appData, callable $work ): void {

			if( ( $appData['./crm-workshops/sync'] ?? false ) === true ) {
				$work();
				return;
			}

			register_shutdown_function( static function() use ( $work ): void {

				// The session is let go before the answer is: nothing in the work writes to it, and a lock held to the end of the script would make the next request of the same visitor
				// wait for the work, which shows how long it takes
				if( session_status() === PHP_SESSION_ACTIVE )
					session_write_close();

				if( function_exists( 'fastcgi_finish_request' ) === true )
					fastcgi_finish_request();

				try {
					$work();
				}
				catch( \Throwable $e ) {
					trigger_error( 'Workshops: '. $e->getMessage(), E_USER_WARNING );
				}
			} );
		}

		/**
		 *	The circumstances of the request, as a sign-up keeps them: the address of the network and the name of the browser on one line, cut to what a record of the CRM keeps
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$request
		 *
		 *	@return 	array											ip and agent
		 */
		private static function circumstances( array &$appData, array $request ): array {

			$header = $request['/nino/http/request']['header'] ?? [];
			$agent = is_array( $header ) === true && is_string( $header['User-Agent'] ?? null ) === true ? $header['User-Agent'] : '';

			return [
				'ip'    => \Nino\Http::getClientIp( $appData ),
				'agent' => mb_substr( trim( (string) preg_replace( '/[\s\p{C}]+/u', ' ', $agent ) ), 0, Records::AGENT, 'UTF-8' ),
			];
		}

		/**
		 *	The second step: finish the sign-up
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$event
		 *	@param		array 		$registration
		 *	@param		string		$token
		 *
		 *	@return 	void
		 */
		private static function complete( array &$appData, array &$request, array $event, array $registration, string $token ): void {

			$clock = \Nino\Modules\CrmWorkshops::clock( $appData );
			$view = self::viewOf( $appData, $event, $registration, $token );

			// Only a pending registration of an event that can be signed up for is finished by this; the page says the rest
			if( $view['kind'] !== 'join' ) {
				\Nino\Http::redirect( $appData, $request, self::path( $appData, $event, $token ), 303 );
				return;
			}

			$errors = [];
			$typed = [];
			$person = [];
			$terms = (string) $event['terms'];
			$privacy = self::privacyFor( $appData, $view['client'] ?? null );
			$proofs = [ 'terms_hash' => null, 'terms_at' => null, 'privacy_hash' => null, 'privacy_at' => null ] + self::circumstances( $appData, $request );

			// What the person read is what is kept: the form carries the hashes of the texts it showed, and a text that was changed meanwhile is not agreed to by a click on the old one
			$shown = static fn( string $field ): ?string => is_string( $_POST[$field] ?? null ) === true ? $_POST[$field] : null;
			$changed = ( $terms !== '' && $shown( 'terms_shown' ) !== Rules::hash( $terms ) ) || ( $privacy !== '' && $shown( 'privacy_shown' ) !== Rules::hash( $privacy ) );

			if( $terms !== '' ) {

				if( ( $_POST['terms'] ?? null ) !== '1' )
					$errors['terms'] = 'terms';

				$proofs['terms_hash'] = Rules::hash( $terms );
				$proofs['terms_at'] = $clock;
			}

			if( $privacy !== '' ) {

				if( ( $_POST['privacy'] ?? null ) !== '1' )
					$errors['privacy'] = 'privacy';

				$proofs['privacy_hash'] = Rules::hash( $privacy );
				$proofs['privacy_at'] = $clock;
			}

			if( $view['known'] === false ) {

				$checked = Rules::person( $_POST, \Nino\Modules\Crm\Clients::COUNTRIES );
				$person = $checked['values'];

				// What was typed goes back into the fields as it was typed, the fields after a refused one included
				foreach( array_keys( Rules::PERSON_LIMITS ) as $field )
					$typed[$field] = is_string( $_POST[$field] ?? null ) === true ? mb_substr( $_POST[$field], 0, Rules::PERSON_LIMITS[$field] + 1 ) : '';

				foreach( $checked['errors'] as $field => $refused )
					$errors[$field] = (string) $refused[2];

				if( $checked['errors'] === [] && \Nino\Modules\Crm\Clients::complete( $person ) === false )
					$errors['name'] = 'crm_workshops_field_missing';
			}

			if( $changed === true ) {
				self::show( $appData, $request, $event, $view + [ 'state' => '', 'changed' => true, 'typed' => $typed, 'errors' => $errors ], 409 );
				return;
			}

			if( $errors !== [] ) {
				// A field to put right is a page to read, not a failure of the request: the answer is the page, 200
				self::show( $appData, $request, $event, $view + [ 'state' => '', 'typed' => $typed, 'errors' => $errors ] );
				return;
			}

			try {
				// The client of an address that belongs to several is the first one: the visitor is never asked, and never told that there are more
				$done = Registrations::complete( $appData, (int) $registration['id'], $person, $proofs, $clock, $view['client']['id'] ?? null );
			}
			catch( \PDOException $e ) {
				trigger_error( 'Workshops: '. $e->getMessage(), E_USER_WARNING );
				self::show( $appData, $request, $event, $view + [ 'state' => '', 'errors' => [ 'client' => 'client' ] ], 503 );
				return;
			}

			if( in_array( $done['status'], [ 'client', 'client_gone', 'ambiguous' ], true ) === true ) {
				\Nino\Modules\Crm\Api::record( $appData, 'The sign-up '. $registration['uid']. ' of the event '. $event['uid']. ' was not finished: the client could not be made ('. ( $done['error'] ?? $done['status'] ). ')' );
				self::show( $appData, $request, $event, $view + [ 'state' => '', 'typed' => $typed, 'errors' => [ 'client' => 'client' ] ], 500 );
				return;
			}

			if( $done['status'] === 'done' ) {

				$kind = $done['seat'] === 'confirmed' ? 'confirmed' : 'waiting';

				// What the sign-up leaves with the client in the CRM: the proof of the privacy policy that was shown, and the line of the logbook
				Journal::privacy( $appData, $done['registration'] );
				Journal::say( $appData, 'signed-up-'. $done['seat'], $done['event'], $done['registration'], 'visitor' );

				$sent = Mails::queue( $appData, $kind, $done['event'], $done['registration'], [ 'token' => $done['token'] ], '', \Nino\Mail::CLIENT );

				\Nino\Modules\Crm\Api::record( $appData, 'The sign-up '. $registration['uid']. ' of the event '. $event['uid']. ' is '. $done['seat']. ( $done['created'] === true ? ', a client was made' : '' ) );

				if( $sent['queued'] === false )
					self::lost( $appData, $kind, $event, $done['registration'], $sent['reason'] );
			}

			\Nino\Http::redirect( $appData, $request, self::path( $appData, $event, $token ). ( $done['status'] === 'done' ? '?state=done' : '' ), 303 );
		}

		/**
		 *	The cancellation by the participant
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$event
		 *	@param		array 		$registration
		 *	@param		string		$token
		 *
		 *	@return 	void
		 */
		private static function cancel( array &$appData, array &$request, array $event, array $registration, string $token ): void {

			$clock = \Nino\Modules\CrmWorkshops::clock( $appData );
			$view = self::viewOf( $appData, $event, $registration, $token );

			if( $view['kind'] !== 'status' || $view['cancel'] === false ) {
				self::show( $appData, $request, $event, $view + [ 'state' => '' ], 409 );
				return;
			}

			try {
				$done = Registrations::cancel( $appData, (int) $registration['id'], 'participant', $clock, Rules::cancelBy( $event ) );
			}
			catch( \PDOException $e ) {
				trigger_error( 'Workshops: '. $e->getMessage(), E_USER_WARNING );
				self::show( $appData, $request, $event, $view + [ 'state' => '' ], 503 );
				return;
			}

			if( $done['status'] === 'late' ) {
				self::show( $appData, $request, $event, $view + [ 'state' => '', 'cancel' => false, 'late' => true ], 409 );
				return;
			}

			if( $done['status'] === 'done' ) {

				\Nino\Modules\Crm\Api::record( $appData, 'The sign-up '. $registration['uid']. ' of the event '. $event['uid']. ' was cancelled by the participant' );
				Journal::say( $appData, 'cancelled-participant', $event, $registration, 'visitor' );
				$sent = Mails::queue( $appData, 'cancelled', $event, $registration, [ 'by' => 'participant', 'token' => '' ], '', \Nino\Mail::CLIENT );

				if( $sent['queued'] === false )
					self::lost( $appData, 'cancelled', $event, $registration, $sent['reason'] );

				self::moved( $appData, $event, $done['promoted'] );
			}

			\Nino\Http::redirect( $appData, $request, self::path( $appData, $event, $token ). ( $done['status'] === 'done' ? '?state=cancelled' : '' ), 303 );
		}

		/**
		 *	The people who moved up into a seat, told: a mail each (of the kind CLIENT: the visitor who gave the seat back set it off) and a line of the activity log
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$promoted			As Registrations::rebalance() has them
		 *
		 *	@return 	int												How many mails were queued
		 */
		public static function moved( array &$appData, array $event, array $promoted ): int {

			$sent = 0;

			foreach( $promoted as $row ) {

				$mail = Mails::queue( $appData, 'promoted', $event, $row, [ 'token' => (string) $row['token'] ], '', \Nino\Mail::CLIENT );
				\Nino\Modules\Crm\Api::record( $appData, 'The sign-up '. $row['uid']. ' of the event '. $event['uid']. ' moved up from the waiting list' );
				Journal::say( $appData, 'moved-auto', $event, $row, 'system' );

				if( $mail['queued'] === true )
					$sent++;
				else
					self::lost( $appData, 'promoted', $event, $row, $mail['reason'] );
			}

			return $sent;
		}

		/**
		 *	A mail that did not go out, in the activity log: which mail, for which sign-up, and why. At most one line an hour for each reason for the mails of the first step, which a stranger
		 *	can ask for as often as the limits allow
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind
		 *	@param		array 		$event
		 *	@param		array 		$registration
		 *	@param		string		$reason
		 *
		 *	@return 	void
		 */
		public static function lost( array &$appData, string $kind, array $event, array $registration, string $reason ): void {

			if( in_array( $kind, [ 'link', 'status' ], true ) === true && \Nino\Feature::count( $appData, self::BY_LOG, $kind. ':'. md5( $reason ), 1, 3600 ) === false )
				return;

			\Nino\Modules\Crm\Api::record( $appData, 'The mail "'. $kind. '" of the sign-up '. ( $registration['uid'] ?? '' ). ' of the event '. $event['uid']. ' was not sent: '. $reason );
		}

		/**
		 *	The text of the privacy policy a person has to take note of: the text of the portal, where the client the address belongs to has not agreed to that very text, and for a person with no client
		 *
		 *	@param		array 		&$appData
		 *	@param		array|null	$client				As Persons::shape() has it
		 *
		 *	@return 	string										'' where there is nothing to agree to
		 */
		public static function privacyFor( array &$appData, ?array $client ): string {

			return $client === null || Privacy::agreed( $appData, (int) $client['id'] ) === false ? Privacy::text( $appData ) : '';
		}

		/**
		 *	What a page of a link is: the sign-up to finish (join, with whether the address is a client's), the state of a finished one (status, with whether it can be cancelled), or
		 *	a registration of an event that cannot be signed up for (closed)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		array 		$registration
		 *	@param		string		$token
		 *
		 *	@return 	array											kind, registration, token and the rest of the kind
		 */
		public static function viewOf( array &$appData, array $event, array $registration, string $token ): array {

			$clock = \Nino\Modules\CrmWorkshops::clock( $appData );
			$closed = Rules::closed( $event, $clock );
			$base = [ 'registration' => $registration, 'token' => $token, 'closed' => $closed ];

			if( $registration['state'] === 'pending' ) {

				if( $closed !== null )
					return [ 'kind' => 'closed' ] + $base;

				// The first of the active clients of the address, the lowest id: the person is shown the first name and the initial of that one and nothing else
				$client = Persons::find( $appData, (string) $registration['email'] )[0] ?? null;
				$counts = Registrations::counts( $appData, (int) $event['id'] );
				$free = Rules::free( $event['capacity'] === null ? null : (int) $event['capacity'], $counts['confirmed'] );

				return [ 'kind' => 'join', 'known' => $client !== null, 'client' => $client, 'waiting' => ( $free !== null && $free < 1 ) || $counts['waiting'] > 0 ] + $base;
			}

			// Whether it can be cancelled: it is a live registration of an event that takes place, and the last day to cancel the owner set is not past (an event with none cannot be
			// cancelled by the participant)
			$by = Rules::cancelBy( $event );
			$can = $registration['state'] !== 'cancelled' && $closed === null && $by !== null && $clock <= $by;
			$late = $registration['state'] !== 'cancelled' && $closed === null && $can === false;

			return [ 'kind' => 'status', 'cancel' => $can, 'late' => $late ] + $base;
		}

		/**
		 *	Make the page: the view for the shortcodes, the title and the description of the head, the template, the marks for the output
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$event
		 *	@param		array 		$view
		 *	@param		int				$status
		 *
		 *	@return 	void
		 */
		private static function show( array &$appData, array &$request, array $event, array $view, int $status = 200 ): void {

			$appData[self::VIEW] = [ 'event' => $event ] + $view;

			$word = self::word( $appData );
			$portal = str_starts_with( (string) ( $request['/nino/http/request']['uri'] ?? '' ), self::PORTAL. '/'. $word. '/' );
			$uri = $portal === true ? self::PORTAL. '/'. $word : '/'. $word;
			$images = Banner::urls( $appData, (string) $event['image'] );
			$description = Display::excerpt( (string) $event['description'] !== '' ? (string) $event['description'] : (string) $event['title'] );

			// The head of the portal reads the title of the page by its uri; this page has none of its own in the text files. A value that holds a bracket is written as an entity: no fill reads it
			\Nino\Html::addFills( $appData, [
				'[[/_nino/webpage'. $uri. '/title]]'       => View::esc( (string) $event['title'] ),
				'[[/_nino/webpage'. $uri. '/description]]' => View::esc( $description ),
			], '*' );

			$request['/nino/http/response']['uri'] = $uri;
			$request['/nino/http/response']['statusCode'] = $status;
			$request['/nino/http/response']['body'] = '[template '. self::PAGE. ']';
			$request['/nino/http/response']['header']['Content-Type'] = 'text/html; charset=utf-8';
			$request[self::PUBLIC] = [
				'canonical'   => self::address( $appData, $event ),
				'description' => $description,
				'image'       => $images === [] ? '' : self::absoluteImage( $appData, (string) reset( $images ) ),
			];
		}

		/**
		 *	The absolute address of a file of the banner: the site's address, or - with the portal host - the host the page is on
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$url					As Banner::urls() has it
		 *
		 *	@return 	string										'' where the site has no address
		 */
		private static function absoluteImage( array &$appData, string $url ): string {

			$site = \Nino\Html::absoluteUrl( $appData );

			return $site === '' ? '' : rtrim( $site, '/' ). '/'. ltrim( $url, '/' );
		}

		/**
		 *	The path of the page of an event, or of the page of a link, as a link of a page writes it: below the directory of the project, on the host the page is on
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		string		$token
		 *
		 *	@return 	string
		 */
		public static function path( array &$appData, array $event, string $token = '' ): string {

			return rtrim( \Nino\Filesystem::getDir( $appData ), '/' ). '/'. self::word( $appData ). '/'. $event['uid']. ( $token === '' ? '' : '/r/'. $token );
		}

		/**
		 *	The absolute address of the page of an event or of a link, for a mail and for the head of a page: on the host of the portal where there is one, else on the site
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		string		$token
		 *
		 *	@return 	string										'' where the site has no address to build it from
		 */
		public static function address( array &$appData, array $event, string $token = '' ): string {

			$tail = '/'. self::word( $appData ). '/'. $event['uid']. ( $token === '' ? '' : '/r/'. $token );
			$hosted = Host::configured( $appData ) !== '' && Pages::base( $appData ) !== '';

			return \Nino\Html::absoluteUrl( $appData, $hosted === true ? Pages::base( $appData ). $tail : $tail );
		}

		/**
		 *	The 404 of the site: the page its route /404 renders, with the status
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		private static function notFound( array &$appData, array &$request ): void {

			$route = \Nino\Http::requestRoute( $appData, '/404', 'GET' );

			if( $route === null ) {
				self::plain( $request, 404, 'Not Found' );
				return;
			}

			$request['/nino/http/response'] = array_merge( $request['/nino/http/response'], $route, [ 'statusCode' => 404 ] );
			$request['/nino/http/response']['header']['Cache-Control'] = 'no-store';
		}

		/**
		 *	@param		array 		&$request
		 *	@param		int				$status
		 *	@param		string		$body
		 *
		 *	@return 	void
		 */
		private static function plain( array &$request, int $status, string $body ): void {

			$request['/nino/http/response']['statusCode'] = $status;
			$request['/nino/http/response']['body'] = $body;
			$request['/nino/http/response']['header']['Content-Type'] = 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control'] = 'no-store';
		}
	}
}

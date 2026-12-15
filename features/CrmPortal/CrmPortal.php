<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmPortal		see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\Activity;
	use Nino\Modules\CrmPortal\Consent;
	use Nino\Modules\CrmPortal\Erasure;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\Greeting;
	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\Language;
	use Nino\Modules\CrmPortal\Message;
	use Nino\Modules\CrmPortal\Overview;
	use Nino\Modules\CrmPortal\Pages;
	use Nino\Modules\CrmPortal\Privacy;
	use Nino\Modules\CrmPortal\Problem;
	use Nino\Modules\CrmPortal\Profile;
	use Nino\Modules\CrmPortal\Setup;
	use Nino\Modules\CrmPortal\Surface;
	use Nino\Modules\CrmPortal\Welcome;
	use Nino\Modules\CrmPortal\Write;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmPortal					The portal of the clients, the server of it: the accounts of the clients - accounts of Members in the group of the client, with what the portal keeps of them -, the gate every client passes before it reads a page (the privacy
	 *											text it takes note of, the data a package needs of it), the evidence of what a client agreed to and took back, the message of the owner, the report of a problem, the language of an account, the welcome, what the owner is told of
	 *											what a client did there (three mails, each a message to the owner that a visitor set off), the host the portal is served under, and what goes with a client that is deleted and with the test phase. The page of the portal and
	 *											its surface in the CRM are other parts of the package.
	 *
	 *											The package docks to the core the way every package does (see Crm): its tables are a schema of its own in the database of the core, its settings are keys of the settings of the core, its actions are entered at the endpoint of the
	 *											CRM, what it holds of a client enters the deletion of the client and the test phase, the lines of its status are lines of the status of the core, the kinds of record it writes are entered as kinds of the core's evidence and what it
	 *											adds to a client and to the list of clients is answered to the two hooks that ask for it. What it asks of Members it asks through its PHP interface and its hooks - never through its files - and only while Members is on:
	 *											Crm::featureOn( $appData, 'members' ) is asked before the first call of every path, and where it says no the portal has no member, no client and no account, and nothing of it fails.
	 *
	 *											Whether an account of Members is signed in is Members' own state, and nothing the kernel's account of the workbench (\Nino\Auth::getCurrentUser()) knows: a member of the portal is no account of the workbench. What a client sets off in
	 *											the portal is a visitor's request, so its mails to the owner are CLIENT mails of the outbox; the mails the owner sets off at clients (the release of a document, a round mail) are OWNER, which the outbox takes only from an account of the workbench.
	 *											The mails of Members to the accounts - the invitation, the link, the code - are Members' own and stay as they are. What waits in the outbox when a client is deleted or the test phase runs goes with it: the three mails to the owner (their keys
	 *											are kept in rows of portal_state, see Mail) and the notices of Members to the old addresses of the accounts (Members::withdrawNotices()) are taken out of the outbox by the step of the deletion, which is not done while one of them waits
	 *											(Erasure); the codes that Members mails to an address stay, they name nobody and lapse with the code.
	 *
	 *											A sentence of the greeting may name a division: the portal checks the key at the door of the type of the sentences (the hooks of the kernel for a write, which the Elements panel passes as well) and holds the division against its deletion
	 *											while a sentence names it (Greeting).
	 *
	 *											Another package may ask of the portal the day and the zone of the site, Greeting::zone( array &$appData ): \DateTimeZone and Greeting::clock( array &$appData ): int (the moment of the request, which a test sets), and the accounts of a client,
	 *											Accounts::accountsDetailed( array &$appData, int $id ): array (each as that method lists it).
	 *
	 *											init() registers behaviour and writes nothing: the database is opened on first use, never in an init(). It begins with the question every package begins with, whether the core is on, and asks as well whether the package itself is -
	 *											where a package it requires is not installed it has a problem and is on for nobody, and a call to the places of the core would be refused with a warning at every request.
	 *
	 *	@package					Dape/Nino
	 */
	class CrmPortal {

		/**	The key of the package	*/
		public const string KEY = 'crm-portal';

		/**	The tables of the package in the file of the CRM	*/
		public const array TABLES = [ 'client_accounts', 'portal_messages', 'portal_dismissals', 'portal_problems', 'portal_state' ];

		/**
		 *	Register what the package enters in the core, the routes of its forms and the hooks it answers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			if( Crm::featureOn( $appData, 'crm' ) === false || Crm::featureOn( $appData, self::KEY ) === false )
				return;

			$package = [ 'package' => self::KEY ];

			self::schema( $appData );
			Setup::settings( $appData );
			Setup::status( $appData );

			\Nino\Modules\Crm\Mail::addWords( $appData, '/feature/'. self::KEY. '/', $package );
			\Nino\Modules\Crm\Logbook::addKinds( $appData, [ 'privacy-agreed', 'consent-given', 'consent-revoked', 'problem-reported' ], $package );

			// What the portal keeps as evidence: the agreement to the privacy text (also for a person that has no account: a package that has one keeps its proof in the same kind), the consent with its purposes, and the revocation that names the consent it takes back
			\Nino\Modules\Crm\Records::addKind( $appData, $package + [ 'kind' => Privacy::KIND, 'thing' => '', 'purposes' => [], 'logbook' => 'privacy-agreed', 'foreign' => true ] );
			\Nino\Modules\Crm\Records::addKind( $appData, $package + [ 'kind' => Consent::KIND, 'thing' => '', 'purposes' => Consent::PURPOSES, 'logbook' => 'consent-given' ] );
			\Nino\Modules\Crm\Records::addKind( $appData, $package + [ 'kind' => Consent::REVOCATION, 'thing' => '', 'purposes' => [], 'parent' => Consent::KIND, 'logbook' => 'consent-revoked' ] );

			\Nino\Modules\Crm\Api::add( $appData, \Nino\Modules\CrmPortal\Accounts\Api::actions(), $package + [ 'reads' => [ 'crm-portal/accounts', 'crm-portal/unlinked', 'crm-portal/records', 'crm-portal/activity' ] ] );

			// What goes with a client that is deleted, and with the test phase
			\Nino\Modules\Crm\Erasure::add( $appData, $package + [ 'key' => Erasure::KEY, 'count' => [ Erasure::class, 'count' ], 'gather' => [ Erasure::class, 'gather' ], 'rows' => [ Erasure::class, 'rows' ], 'finish' => [ Erasure::class, 'finish' ], 'perm' => Accounts::LINK_PERM ] );
			\Nino\Modules\Crm\Wipe::add( $appData, $package + [ 'key' => Erasure::KEY, 'count' => true, 'rows_before' => 'clients', 'rows' => [ Erasure::class, 'rowsAll' ], 'gather' => [ Erasure::class, 'gatherAll' ], 'leftover' => [ Erasure::class, 'leftover' ], 'perm' => Accounts::LINK_PERM ] );

			\Nino\Modules\Crm\Surface::addTexts( $appData, __DIR__. '/Surface/text', $package );
			\Nino\Modules\Crm\Surface\Scripts::addStyle( $appData, 'crm-portal.css', __DIR__. '/Surface/assets/crm-portal.css', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-portal.js', __DIR__. '/Surface/assets/crm-portal.js', $package );
			\Nino\Modules\Crm\Surface\Data::add( $appData, [ Surface::class, 'data' ], $package );

			// The forms of the portal post to the routes below /.crm/portal/: each answers a signed-in member of a client, and a token that is not the session's with a redirect. Each route names the answer it gives where a lock stops it after its write: the answer
			// it gives with no lock, for the state of a form that was saved
			foreach( [
				Privacy::ROUTE => [ [ Privacy::class, 'callbackAgree' ], [ Privacy::class, 'kept' ] ], Profile::ROUTE => [ [ Profile::class, 'callbackSave' ], [ Profile::class, 'keptData' ] ],
				Profile::ROUTE_LOGIN => [ [ Profile::class, 'callbackLogin' ], [ Profile::class, 'keptLogin' ] ], Profile::ROUTE_CODE => [ [ Profile::class, 'callbackCode' ], [ Profile::class, 'keptCode' ] ],
				Profile::ROUTE_DEVICES => [ [ Profile::class, 'callbackDevices' ], [ Profile::class, 'keptDevices' ] ], Language::ROUTE => [ [ Language::class, 'callbackSave' ], [ Language::class, 'kept' ] ],
				Consent::ROUTE => [ [ Consent::class, 'callbackRevoke' ], [ Consent::class, 'kept' ] ], Message::ROUTE => [ [ Message::class, 'callbackDismiss' ], [ Message::class, 'kept' ] ],
				Problem::ROUTE => [ [ Problem::class, 'callbackProblem' ], [ Problem::class, 'kept' ] ], Welcome::ROUTE => [ [ Welcome::class, 'callbackWelcomed' ], [ Welcome::class, 'kept' ] ],
			] as $route => [ $callback, $kept ] ) {
				$appData['/nino/http/routes']['POST:/'. $route] = [ 'uri' => $route, 'maintenance' => false ];

				// A route that cannot even look at the account because another process holds the database answers that it is busy - never 500, never 404 - and nothing was written: the look is the first thing each route does, and the lock is
				// thrown before the write begins. A lock that comes after the COMMIT of a write transaction (Write::run() says so in Write::KEPT: the language is read back after it is written, the next step of the gate is looked up after the agreement
				// is kept) finds the form kept, and is answered as the form answers where it was saved, with a warning that what follows was not done - never "has kept nothing of this"
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/POST:/'. $route, static function( array &$appData, array &$request ) use ( $callback, $kept ): void {

					unset( $appData[Write::KEPT] );

					try {
						$callback( $appData, $request );
					}
					catch( \PDOException $e ) {

						if( Write::busy( $e ) === false )
							throw $e;

						if( ( $appData[Write::KEPT] ?? false ) === true ) {
							trigger_error( 'CrmPortal: the post was kept, the database was held for what follows', E_USER_WARNING );
							$kept( $appData, $request );

							return;
						}

						Gate::busy( $appData, $request );
					}
				} );
			}

			// Members tells what happens to an account: a sign-in is a visit, a sign-out and a sign-in change who is here, an account that is gone takes its row with it, an address the member changed is told to the owner; the sign-in goes on to the gate's step first
			\Nino\Callbacks::registerCallback( $appData, '/members/login', [ Accounts::class, 'callbackVisit' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/logout', [ Accounts::class, 'callbackSession' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/removed', [ Accounts::class, 'callbackRemoved' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/changed', [ Profile::class, 'callbackChanged' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/start', [ Gate::class, 'callbackStart' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/farewell', [ Gate::class, 'callbackFarewell' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/language', [ Language::class, 'callbackMail' ] );

			// The gate of the client, and the language of the account for every page of the portal and every answer of its routes
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ Gate::class, 'callbackPending' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ Language::class, 'callbackLocale' ], 8 );

			// What the core asks of a package: a client was made, was switched on or off, may be deleted; what is added to its card and to the list; the settings
			\Nino\Callbacks::registerCallback( $appData, '/crm/client/added', [ Accounts::class, 'callbackAdded' ] );
			\Nino\Callbacks::registerCallback( $appData, '/crm/client/active', [ Accounts::class, 'callbackActive' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Erasure::HOLDS, [ Accounts::class, 'callbackHolds' ] );
			\Nino\Callbacks::registerCallback( $appData, Clients::VIEW, [ Accounts::class, 'callbackView' ] );
			\Nino\Callbacks::registerCallback( $appData, Clients::VIEWS, [ Accounts::class, 'callbackViews' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Projects::FIGURES, [ Consent::class, 'callbackFigures' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Overview::HOOK, [ Overview::class, 'callbackOverview' ] );
			\Nino\Callbacks::registerCallback( $appData, '/crm/settings/view', [ Setup::class, 'callbackView' ] );
			\Nino\Callbacks::registerCallback( $appData, '/crm/settings/save', [ Setup::class, 'callbackSave' ] );
			\Nino\Callbacks::registerCallback( $appData, '/crm/settings/changed', [ Setup::class, 'callbackChanged' ] );

			// The division of a sentence of the greeting: checked at the door of its type, and held against the deletion of the division
			Greeting::register( $appData );

			// The pages of the portal and the sign-in of its clients answer while the site is in maintenance
			Pages::open( $appData );

			// The frame, the pages and the door of the portal
			Chrome::init( $appData );

			// The portal under a host of its own
			Host::init( $appData );
		}

		/**
		 *	Raise the tables of the package to the schema of this version. The schema is entered first - an update does not run init() before it -, and the database is made and raised in a transaction of its own; a file that cannot be
		 *	raised refuses the update, and the kernel asks again at the next activation. Idempotent
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$fromVersion	The version the project had
		 *
		 *	@return 	bool											false refuses the update
		 */
		public static function upgrade( array &$appData, string $fromVersion ): bool {

			if( Crm::featureOn( $appData, 'crm' ) === false )
				return true;

			self::schema( $appData );

			try {
				Db::ensure( $appData );
			}
			catch( \PDOException $e ) {
				trigger_error( 'CrmPortal: the database could not be raised to the schema of this version', E_USER_WARNING );

				return false;
			}

			return true;
		}

		/**
		 *	Enter the four tables of the package in the file of the core
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		private static function schema( array &$appData ): bool {

			return Db::addSchema( $appData, [ 'package' => self::KEY, 'version' => 1, 'tables' => self::TABLES, 'file' => __DIR__. '/schema.php' ] );
		}
	}
}

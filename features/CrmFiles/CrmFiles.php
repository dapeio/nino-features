<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmFiles		see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Hosts;
	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Browser;
	use Nino\Modules\CrmFiles\Dock;
	use Nino\Modules\CrmFiles\Project;
	use Nino\Modules\CrmFiles\Erase;
	use Nino\Modules\CrmFiles\Finals;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\CrmFiles\Held;
	use Nino\Modules\CrmFiles\Open;
	use Nino\Modules\CrmFiles\Overview;
	use Nino\Modules\CrmFiles\Release;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\CrmFiles\Status;
	use Nino\Modules\CrmFiles\Uploads;
	use Nino\Modules\CrmFiles\Zip;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmFiles					The files of the clients in the CRM: the folders and files of the feature Files, which keeps them for the groups of Members, seen as the folders of the clients (the group of a client is its number, k-0001), with the folder of
	 *											a project, the upload folder of a client, the download of a project for its client, the mark Final, the files of the customers that were uploaded, and the ZIPs of a choice of them. The data is Files': the index
	 *											/data/files.php and the bytes below /data/files; what the package keeps of its own is three tables in the database of the CRM - the folder a project keeps its files in, whether its client may download them, and the grave stone of a group whose client was deleted - and nothing
	 *											below /data. The package knows no approval, no player and no comment: a package that has them (crm-mediareview) enters itself through the hooks below, and the portal that shows the files to the customers is another package
	 *											that docks to these.
	 *
	 *											The package docks to the core the way every package does (see Crm): its tables are a schema of its own, its actions are entered at the endpoint (every action is named crm-files/<name>), what it holds of a client enters the
	 *											deletion of the client and the test phase, and the lines of its status are lines of the status of the core. What it needs of Files is its declared interface - the folders, the files, the owner's operations and the store.
	 *											It begins every init() with the question whether the core and Files are on, and does nothing where one is not: a package is initialised whether or not the core is on. Where Files is switched off or removed
	 *											the package is not on (the kernel refuses to switch off a feature another requires; where it is gone all the same, nothing answers, and the tables stay in the database until the owner removes the data of the package).
	 *											Where the portal is not on, nothing of the customers' side exists: no route for them, no upload by a customer, no link for a customer to a file, no place in the portal; the owner works as ever, and a member of a client's
	 *											group reaches the files of the group by Files' own route, held to the rules of Access. Where it is on (Crm::featureOn( 'crm-portal' )) the package enters the places of the portal (see Dock): the card, the key figure and what is new
	 *											on the start page and the count beside each project (Start), the page where a customer sends files (Upload, the shortcode crm-files-upload on /portal/upload), its style and its script. The list of the files
	 *											of a project in its page is another part.
	 *
	 *											WHAT THE PACKAGE OFFERS to those that dock to it (the portal, the review of media, workshops): Folders::of() and ::projectsOf() (the folder of a project and the projects of a folder), Folders::make() (the folder
	 *											of a project, made in the order that keeps it whole), Release::on() and ::set() (the download), Access::reach(), ::medium() and ::guestFile(), Scope::folderOf() and ::fileOf() (what is a client's), Uploads::read(),
	 *											Zip::packable() and ::pack(); the hook '/crm-files/held' (see Held: a package keeps a file or a folder from being deleted, removed from the server, moved, written over or renamed), the hook '/crm/files/rows' (see Rows: what a package adds to the rows of
	 *											the list of files, asked once for the whole list) and the hook '/crm-files/page' (the page of the portal a link for a customer to a file leads to).
	 *											WHAT IT HEARS: '/crm/project/added' (a folder is made where the form of the project says folder), '/crm/project/removed' (the rows of the project go, and its folder where it is empty), '/crm/client/added' (the upload folder where the form
	 *											of the client says upload), '/crm/project/figures', '/crm/overview', '/crm/client/holds', '/files/allowed', '/files/folder-allowed' and '/files/opened' (see Access) and - where the portal is on - '/files/granted' (what a guest of a released project reads, see Access) and its own answer to '/crm-files/page' (Browser::callbackPage()), '/files/held' (see Held) and - where crm-documents is on - '/crm-documents/released'. That last one is PREPARED, not used: crm-documents of this catalogue
	 *											fires it nowhere yet and will with its part for the portal; the listener opens the download of the project of a released document in the transaction of the release, and what is held of it is the suite's own call of the hook. It listens
	 *											to the documents only; the PDF files of a document are no business of this package.
	 *
	 *											init() registers behaviour and writes nothing: the database is opened on first use, never in an init().
	 *
	 *	@package					Dape/Nino
	 */
	class CrmFiles {

		/**	The key of the package	*/
		public const string KEY = 'crm-files';

		/**	The kinds of entry the package writes in the logbook; the key of the package is their source	*/
		public const array KINDS = [ 'download-released' ];

		/**
		 *	Register what the package enters in the core, the routes of its ZIPs and the hooks it answers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// The package that is not on - a feature it requires is not installed - registers nothing, and says nothing: the core would refuse every place it enters
			if( Crm::featureOn( $appData, 'crm' ) === false || Crm::featureOn( $appData, self::KEY ) === false )
				return;

			// The tables are entered whether Files is on or not: they hold rows that name clients, and a package that is on and has no files to work on is no package that is gone - the core must not take its tables for the
			// data of a package that is removed. What the package holds of a client keeps the client from being deleted while Files cannot be asked (see Erase): the steps are entered all the same, and say that they are not done
			self::schema( $appData );

			$package = [ 'package' => self::KEY ];

			\Nino\Modules\Crm\Erasure::add( $appData, $package + [ 'key' => Erase::KEY, 'count' => [ Erase::class, 'count' ], 'rows' => [ Erase::class, 'rows' ], 'gather' => [ Erase::class, 'gather' ], 'finish' => [ Erase::class, 'finish' ], 'perm' => Files::MANAGE_PERM ] );
			\Nino\Modules\Crm\Wipe::add( $appData, $package + [ 'key' => Erase::KEY, 'count' => true, 'rows' => [ Erase::class, 'rowsAll' ], 'rows_before' => 'clients', 'gather' => [ Erase::class, 'gatherAll' ], 'leftover' => [ Erase::class, 'leftover' ], 'perm' => Files::MANAGE_PERM ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Erasure::HOLDS, [ Erase::class, 'callbackHolds' ] );
			Status::register( $appData );
			\Nino\Modules\Crm\Surface\Texts::add( $appData, __DIR__. '/Surface/text', $package );

			// The page of the customers' upload is drawn by a shortcode of the package, whether Files is on or not and whether the portal is on or not (its route is the project's, which keeps it when the portal is switched off or removed, and a page whose shortcode is not there
			// would show it as text and say so in the log on each visit): where Files is off the page says that the upload is not reachable, and where the portal is not on the route answers as a page that is not there
			Dock::shortcode( $appData );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://portal/upload', [ \Nino\Modules\CrmFiles\Upload::class, 'callbackResponse' ] );

			if( Crm::featureOn( $appData, 'files' ) === false )
				return;

			$portal = Crm::featureOn( $appData, 'crm-portal' );

			// The script draws nothing of the files where Files is not on: its actions are not there either
			\Nino\Modules\Crm\Surface\Scripts::addStyle( $appData, 'crm-files.css', __DIR__. '/Surface/assets/crm-files.css', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-files.js', __DIR__. '/Surface/assets/crm-files.js', $package );

			// The default of the mail to the customers is a box that only a page with the portal has: the script that adds it is no script of a page without one
			if( $portal === true )
				\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-files-settings.js', __DIR__. '/Surface/assets/crm-files-settings.js', $package );

			\Nino\Modules\Crm\Surface\Data::add( $appData, [ \Nino\Modules\CrmFiles\Surface::class, 'data' ], $package );
			\Nino\Modules\CrmFiles\Surface::init( $appData );

			\Nino\Modules\Crm\Settings::add( $appData, [ $package + [ 'key' => 'notify_files', 'default' => '0', 'clean' => [ self::class, 'cleanFlag' ] ] ] );
			\Nino\Modules\Crm\Logbook::addKinds( $appData, self::KINDS, $package );

			// What the owner of Files switches in its settings is shown with the others of the notifications, and written through Files
			\Nino\Modules\Crm\Notifications::add( $appData, $package + [ 'key' => 'files_owner', 'rank' => 700, 'read' => [ self::class, 'readOwner' ], 'write' => [ self::class, 'writeOwner' ] ] );
			\Nino\Modules\Crm\Notifications::add( $appData, $package + [ 'key' => 'files_members', 'rank' => 710, 'read' => [ self::class, 'readMembers' ], 'write' => [ self::class, 'writeMembers' ] ] );

			// The files are the owner's on every host - the route of Files decides by the session
			Hosts::share( $appData, [ '/.files/' ], [], $package );

			// The surface opens and plays the files, and a client of the portal downloads and uploads them: while the site is in maintenance the routes of Files answer a request that is one of the CRM (a folder of the group of a client) and no other
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ Open::class, 'callbackResponse' ], 0 );

			\Nino\Modules\Crm\Api::add( $appData, Browser::actions( $portal ) + Project::actions() + Uploads::actions(), $package + [ 'files' => [ 'crm-files/upload' ], 'reads' => array_merge( [ 'crm-files/tree', 'crm-files/list', 'crm-files/read', 'crm-files/zip', 'crm-files/project', 'crm-files/overview', 'crm-files/uploads' ], $portal === true ? [ 'crm-files/share' ] : [] ) ] );

			\Nino\Callbacks::registerCallback( $appData, '/crm/project/added', [ Folders::class, 'callbackAdded' ] );
			\Nino\Callbacks::registerCallback( $appData, '/crm/project/removed', [ Folders::class, 'callbackRemoved' ] );
			\Nino\Callbacks::registerCallback( $appData, '/crm/client/added', [ Folders::class, 'callbackClientAdded' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Projects::FIGURES, [ Overview::class, 'callbackFigures' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Overview::HOOK, [ Overview::class, 'callbackOverview' ] );
			\Nino\Callbacks::registerCallback( $appData, '/files/allowed', [ Access::class, 'callbackAllowed' ] );
			\Nino\Callbacks::registerCallback( $appData, '/files/opened', [ Access::class, 'callbackOpened' ] );

			// The portal answers for its own: what a guest of a released project reads, and the page a link for a customer to a file leads to; and the package enters its places in the portal
			if( $portal === true ) {
				Dock::enter( $appData );
				\Nino\Callbacks::registerCallback( $appData, '/files/granted', [ Access::class, 'callbackGranted' ] );
				\Nino\Callbacks::registerCallback( $appData, Browser::PAGE, [ Browser::class, 'callbackPage' ] );

				// The final files of a project as one ZIP, for its client: a route of the portal host (the prefix is owned in Dock)
				$appData['/nino/http/routes']['GET:/'. Finals::ROUTE] = [ 'uri' => Finals::ROUTE, 'maintenance' => false ];
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. Finals::ROUTE, [ Finals::class, 'callback' ] );
			}

			// What Files asks of the packages: whether a member may know of a folder, and - under the lock of its index, right before a file or folder is changed - whether a package holds it. The second is passed on to the hook of the packages of this package
			\Nino\Callbacks::registerCallback( $appData, '/files/folder-allowed', [ Access::class, 'callbackFolder' ] );
			\Nino\Callbacks::registerCallback( $appData, '/files/held', [ Held::class, 'callbackFiles' ] );

			// A document that is released may open the download of its project: heard where the documents are on, and nowhere else
			if( Crm::featureOn( $appData, 'crm-documents' ) === true )
				\Nino\Callbacks::registerCallback( $appData, '/crm-documents/released', [ Release::class, 'callbackReleased' ] );

			// The ZIPs of a choice of files: the owner's, with the permissions of the CRM and of Files
			foreach( [ 'files.zip', 'uploads.zip' ] as $name ) {
				$appData['/nino/http/routes']['GET://crm/'. $name] = [ 'uri' => '/crm/'. $name, 'maintenance' => false ];
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://crm/'. $name, [ Zip::class, 'callback' ] );
			}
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
				trigger_error( 'CrmFiles: the database could not be raised to the schema of this version', E_USER_WARNING );

				return false;
			}

			return true;
		}

		/**
		 *	The rule of the setting notify_files: 0 or 1
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		public static function cleanFlag( string $key, string $value ): string|array {

			return in_array( $value, [ '0', '1' ], true ) === true ? $value : [ 'value:'. $key ];
		}

		/**
		 *	Whether Files mails the contact address when a member uploads a file
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function readOwner( array &$appData ): bool {

			return \Nino\Features::setting( $appData, 'files', 'notifyOwner', false ) === true;
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		bool			$on
		 *
		 *	@return 	true|string
		 */
		public static function writeOwner( array &$appData, bool $on ): true|string {

			return self::save( $appData, 'notifyOwner', $on );
		}

		/**
		 *	Whether Files mails the group when the owner makes files visible
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function readMembers( array &$appData ): bool {

			return \Nino\Features::setting( $appData, 'files', 'notifyMembers', false ) === true;
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		bool			$on
		 *
		 *	@return 	true|string
		 */
		public static function writeMembers( array &$appData, bool $on ): true|string {

			return self::save( $appData, 'notifyMembers', $on );
		}

		/**
		 *	Write one setting of Files, as its panel writes it: validated by the kernel, nothing written where anything is wrong
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		bool			$on
		 *
		 *	@return 	true|string								true where it is written; else the reason
		 */
		private static function save( array &$appData, string $name, bool $on ): true|string {

			// A switch that is as it was is saved: nothing is written, and nothing is refused
			if( \Nino\Features::setting( $appData, 'files', $name, false ) === $on )
				return true;

			// The settings are Files': the account that writes them holds the permission of its panel, as it does for every other change of Files. The core answers a write that is not true with 500 crm_notify_write: a 403 is
			// the core's to give (wish)
			if( \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ) === false )
				return 'denied';

			$problems = [];

			return \Nino\Features::saveSettings( $appData, 'files', [ $name => $on ], $problems ) === [] ? true : 'failed';
		}

		/**
		 *	Enter the three tables of the package in the file of the core
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		private static function schema( array &$appData ): bool {

			return Db::addSchema( $appData, [ 'package' => self::KEY, 'version' => 1, 'tables' => [ 'files_folders', 'files_downloads', 'files_closing' ], 'file' => __DIR__. '/schema.php' ] );
		}
	}
}

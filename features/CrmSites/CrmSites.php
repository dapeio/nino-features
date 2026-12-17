<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmSites		see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Overview as CoreOverview;
	use Nino\Modules\Crm\Surface\Data;
	use Nino\Modules\Crm\Surface\Scripts;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\CrmSites\Admin;
	use Nino\Modules\CrmSites\Api;
	use Nino\Modules\CrmSites\Erasure;
	use Nino\Modules\CrmSites\Findings;
	use Nino\Modules\CrmSites\Hooks;
	use Nino\Modules\CrmSites\Overview;
	use Nino\Modules\CrmSites\Poll;
	use Nino\Modules\CrmSites\Surface;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmSites					The websites of the clients in the CRM: a directory with one row for each website a client has - its host, whether it is planned, live or ended, the day it goes live, the package the client has it on at the
	 *										reseller, the day its domain is paid until and a note - and the key the website is asked for its status with. The rows are one table in the database of the CRM (sites, schema.php) and nothing below /data: a website
	 *										is a client's, and it goes with the client (Erasure) - except while it is live, which holds the deletion of its client. The directory holds what the owner writes down; what a website reports of itself is not kept here.
	 *
	 *										WHAT THE OWNER'S SIDE IS: six actions of the endpoint of the CRM (Api) - crm-sites/list and crm-sites/client, which only read, and crm-sites/save, delete, key and fetch. The permission of the CRM reads them; to write, delete
	 *										or make a key an account holds the permission of the panel of this package as well (PERM, Admin): an account with the right of the CRM and none of the panel reads the directory and nothing more. The directory holds
	 *										LIMIT websites, and the one after them is refused with a code of its own, counted under the write lock.
	 *
	 *										THE KEY of a website is 32 random bytes, kept as 64 hexadecimal characters, and crm-sites/key answers it once: the answer that makes it is the one place it is told. After that no answer of the package or of the core carries it -
	 *										not the list, the client, the card and the list of the clients (Hooks), the overview, the preview of a deletion, the data of the page and the lines of the activity log - only the day it was made (key_set_at).
	 *										A second key replaces the first. The key is in the database and so in its backup.
	 *
	 *										THE PLACES THE PACKAGE DOCKS TO in the core are the actions, the step of the deletion of a client and of the test phase (Erasure), the hold on the deletion of a client with a live website (Erasure::callbackHolds()),
	 *										the part of the card and of the list of the clients (Hooks), the need of the overview - a domain that is paid until a day in the next DAYS days or that ran out (Overview), no task: a domain is no work of a project -, the
	 *										style sheet, script, words and data of the surface, and the panel of the workbench that carries the permission (Admin).
	 *
	 *										THE STATUS OF THE WEBSITES is fetched by the package itself (Poll): after the response of a request to the CRM, at most one website in two minutes, each at most every quarter of an hour, and where nobody opens the CRM
	 *										nobody fetches. What a website answers (Answer) is kept in a file of its own (Status), never in the database; a website that stays down, and one that reports a warning or an error, is brought to the report of the Sysadmin
	 *										feature of this site (Findings). The sixth action, crm-sites/fetch, asks one website at once; the lists carry the status of each website and the versions of this site.
	 *
	 *										init() registers behaviour and writes nothing: the database is opened on first use, never in an init(). The one thing it reads is the small file of the time of the last run (Poll).
	 *
	 *	@package					Dape/Nino
	 */
	class CrmSites {

		/**	The key of the package	*/
		public const string KEY = 'crm-sites';

		/**	The permission of the panel of the package: with the permission of the CRM it lets an account write, delete and make a key; the permission of the CRM alone reads	*/
		public const string PERM = '/_admin/crm-sites/manage';

		/**	How many websites the directory holds	*/
		public const int LIMIT = 50;

		/**	How many days ahead a domain that runs out is a need of the overview	*/
		public const int DAYS = 30;

		/**
		 *	Register what the package enters in the core and the hooks it answers. A package that is not on - the core is not - registers nothing and says nothing: the core would refuse every place it enters
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			if( Crm::featureOn( $appData, 'crm' ) === false || Crm::featureOn( $appData, self::KEY ) === false )
				return;

			self::schema( $appData );

			$package = [ 'package' => self::KEY ];

			\Nino\Modules\Crm\Api::add( $appData, Api::actions(), $package + [ 'reads' => [ Api::KEY. '/list', Api::KEY. '/client' ] ] );

			\Nino\Modules\Crm\Erasure::add( $appData, $package + [ 'key' => Erasure::KEY, 'count' => [ Erasure::class, 'count' ], 'rows' => [ Erasure::class, 'rows' ], 'perm' => self::PERM ] );
			\Nino\Modules\Crm\Wipe::add( $appData, $package + [ 'key' => Erasure::KEY, 'count' => true, 'rows_before' => 'clients', 'rows' => [ Erasure::class, 'rowsAll' ], 'perm' => self::PERM ] );

			Texts::add( $appData, __DIR__. '/Surface/text', $package );
			Scripts::addStyle( $appData, 'crm-sites.css', __DIR__. '/Surface/assets/crm-sites.css', $package );
			Scripts::add( $appData, 'crm-sites.js', __DIR__. '/Surface/assets/crm-sites.js', $package );
			Data::add( $appData, [ Surface::class, 'data' ], $package );

			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Erasure::HOLDS, [ Erasure::class, 'callbackHolds' ] );
			\Nino\Callbacks::registerCallback( $appData, Clients::VIEW, [ Hooks::class, 'callbackClientView' ] );
			\Nino\Callbacks::registerCallback( $appData, Clients::VIEWS, [ Hooks::class, 'callbackClientsView' ] );
			\Nino\Callbacks::registerCallback( $appData, CoreOverview::HOOK, [ Overview::class, 'callbackOverview' ] );
			\Nino\Callbacks::registerCallback( $appData, '/sysadmin/findings', [ Findings::class, 'callbackFindings' ] );

			// The status of the websites is asked for after the response, one website at a time (Poll)
			Poll::init( $appData );
		}

		/**
		 *	The panel of the workbench that carries the permission of the package, while the feature is active
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {

			return [ Admin::class ];
		}

		/**
		 *	Raise the table of the package to the schema of this version. The schema is entered first - an update does not run init() before it -, and the database is made and raised in a transaction of its own; a file that cannot be
		 *	raised refuses the update, and the kernel asks once more at the next activation. Idempotent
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
				trigger_error( 'CrmSites: the database could not be raised to the schema of this version', E_USER_WARNING );

				return false;
			}

			return true;
		}

		/**
		 *	Enter the table of the package in the file of the core
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		private static function schema( array &$appData ): bool {

			return Db::addSchema( $appData, [ 'package' => self::KEY, 'version' => 1, 'tables' => [ 'sites' ], 'file' => __DIR__. '/schema.php' ] );
		}
	}
}

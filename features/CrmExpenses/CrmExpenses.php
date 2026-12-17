<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmExpenses	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\CrmExpenses\Admin;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmExpenses				The expenses of a business and the income that has no invoice in the CRM, one row for each, counted in a tax year: the day the money moved, the amount in cents, a category, who was paid or who paid, what it was for and
	 *										a number of its own. The rows are three tables in the database of the CRM (entries, entry_files, handovers, schema.php) and nothing below /data. An entry is nobody's: it names no client and no project, so that the deletion
	 *										of a client touches none of the package.
	 *
	 *										WHAT THE PACKAGE HOLDS: the entries, the files that belong to an entry and the handovers, each time the owner hands a year over. The permission of the package (PERM, Admin) is the right to see and to write any of it: the
	 *										figures are the finances of the owner, so that an account with the right of the CRM and none of the panel sees no menu entry, no page and no number.
	 *
	 *										init() registers behaviour and writes nothing: it enters the schema when the core and the package are on, and the database is opened on first use, never in an init().
	 *
	 *	@package					Dape/Nino
	 */
	class CrmExpenses {

		/**	The key of the package	*/
		public const string KEY = 'crm-expenses';

		/**	The permission of the panel of the package: the right to see and to write the expenses and the income	*/
		public const string PERM = '/_admin/crm-expenses/manage';

		/**
		 *	Register what the package enters in the core. A package that is not on - the core is not - registers nothing and says nothing: the core would refuse every place it enters
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			if( Crm::featureOn( $appData, 'crm' ) === false || Crm::featureOn( $appData, self::KEY ) === false )
				return;

			self::schema( $appData );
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
		 *	Raise the tables of the package to the schema of this version. The schema is entered first - an update does not run init() before it -, and the database is made and raised in a transaction of its own; a file that cannot be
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
				trigger_error( 'CrmExpenses: the database could not be raised to the schema of this version', E_USER_WARNING );

				return false;
			}

			return true;
		}

		/**
		 *	Enter the tables of the package in the file of the core
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		private static function schema( array &$appData ): bool {

			return Db::addSchema( $appData, [ 'package' => self::KEY, 'version' => 1, 'tables' => [ 'entries', 'entry_files', 'handovers' ], 'file' => __DIR__. '/schema.php' ] );
		}
	}
}

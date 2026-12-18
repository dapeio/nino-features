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
	use Nino\Modules\Crm\Sequences;
	use Nino\Modules\Crm\Surface\Data;
	use Nino\Modules\Crm\Surface\Scripts;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\Crm\Wipe;
	use Nino\Modules\CrmExpenses\Admin;
	use Nino\Modules\CrmExpenses\Api;
	use Nino\Modules\CrmExpenses\Erasure;
	use Nino\Modules\CrmExpenses\Export;
	use Nino\Modules\CrmExpenses\Hooks;
	use Nino\Modules\CrmExpenses\Receipts;
	use Nino\Modules\CrmExpenses\Status;
	use Nino\Modules\CrmExpenses\Surface;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmExpenses				The expenses of a business and the income that has no invoice in the CRM, one row for each, counted in a tax year: the day the money moved, the amount in cents, a category, who was paid or who paid, what it was for and
	 *										a number of its own. The rows are three tables in the database of the CRM (entries, entry_files, handovers, schema.php); the files of the entries lie below /data/crm/receipts (Receipts). An entry is nobody's: it names no client and no project, so that the deletion
	 *										of a client touches none of the package.
	 *
	 *										WHAT THE PACKAGE HOLDS: the entries, the files that belong to an entry (up to five: a PDF, a JPEG, a PNG or an XML invoice, recognised by their bytes and handed out only by the route /crm/receipt/<id> to an account with both permissions) and the handovers, each time the owner hands a year over. The permission of the package (PERM, Admin) is the right to see and to write any of it: the
	 *										figures are the finances of the owner, so that an account with the right of the CRM and none of the panel sees no menu entry, no page and no number.
	 *
	 *										THE RULES: the categories are a fixed list in the code (Categories), an amount is cents in whole numbers (Money), and the entries are made, changed, deleted or cancelled, copied and listed by Entries behind the actions of Api. An entry is numbered 'B<year>-<4 digits>' by
	 *										the sequences of the core, one counter for each tax year (the category expense-entry). Deleting an entry whose year was handed over cancels it and keeps its files; deleting any other takes its files with it. The test phase takes every row of the three tables (Erasure), and an entry keeps the division it names from
	 *										being deleted (Hooks). What the page gets of the package is Surface::data(): nothing but allowed: false for an account that lacks the permission of the CRM or of the package.
	 *
	 *										THE SURFACE: the page Expenses of the CRM (#expenses, the form #expense-new, #expense-new-income and #expense-<id>) is Surface/assets/crm-expenses.js, entered after the documents in the menu. Its script reads an amount as the server does, in whole cents, and shows the sums of
	 *										the answer of crm-expenses/list, never sums of its own.
	 *
	 *										WHAT IT CALLS ELSEWHERE: the core alone, through the calls its docblock offers (Api, Db, Sequences, Divisions, Wipe, Values, Surface, Status::add(), Crm::featureOn() and Crm::restore(), which the restore of the files asks to know whether the database of the archive is the live one), the kernel's \Nino\Backup::freeSpace()
	 *										for the room of a ZIP, and, behind Crm::featureOn() and pinned by reflection in the suite of the package,
	 *										CrmDocuments\Figures::ledger() for the income of the invoices (Ledger, once for a year) and Pdf::compose() and Pdf::unprintableHtml() for the overview of the export of a tax year (Overview).
	 *
	 *										THE LEDGER: what a tax year counts is worked out by one class, Ledger - the entries with what each counts for, the income of the invoices, the sums by category, the result and the notes for the adviser - and the sums of the list of the page are its sums of the rows the filters keep. A handover (Handovers) records the figures of a year at a moment and fixes the tax year of the entries it covers.
	 *
	 *										THE EXPORT: the card of a tax year hands the adviser the journal of the year as a CSV (Journal, Csv: one line for each invoice and each entry, with what each counts for) and, where the package of the PDF is on, its overview as a PDF (Overview), and ONE ZIP of both and the attachments of the year
	 *										(Zip: uebersicht.pdf, journal.csv, anhaenge/<name of the stored path>, fehlt.txt for what is not in it), behind the route /crm/euer/<year>.csv, .pdf and .zip (Export) for an account that has both permissions. None of them writes to the database, and all read the ledger and the files of the entries
	 *										and nothing else. The ZIP lies for the one request in /data/crm-zip as euer-<hex>.zip, which the package takes away when the request ends and sweeps when an interrupted request left it; more than 1 500 files or 400 MiB are refused (413, ?files=0 leaves the attachments out).
	 *
	 *										THE FILES AND THE BACKUP: the folder /data/crm/receipts is named in the manifest, so that the daily backup holds the files with the database; a restore puts the files of the archive back where the database of the archive is the one that
	 *										lives afterwards, and leaves the files of the entries as they are where the database stays (Hooks::callbackRestore()). The test phase takes the entries, and then the files that no entry names (Hooks::wipeFiles()). The status tells whether
	 *										the folder can be written, whether the files the rows name are there and no other lies there, and what the files weigh in the backup (Status): to an account without the permission of the package it says ok or warning and no number.
	 *										Removing the package takes the tables and leaves the files.
	 *
	 *										init() registers behaviour and writes nothing: it enters the schema, the actions, the numbers, the step of the test phase, the lines of the status, the restore, the words and the data of the page and the hook when the core and the package are on, and the database is opened on first use, never in an init().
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

			$package = [ 'package' => self::KEY ];

			// The numbers of the entries are drawn for each tax year under this category; a package gives the category and the package, nothing of a format or a start (the core refuses both)
			Sequences::add( $appData, [ 'category' => 'expense-entry' ] + $package );
			\Nino\Modules\Crm\Api::add( $appData, Api::actions(), $package + [ 'reads' => Api::reads(), 'files' => Api::files() ] );

			// The test phase takes every entry and, once it is through, the files that no entry names; the deletion of a client has no step, as no entry names a client
			Wipe::add( $appData, $package + [ 'key' => Erasure::KEY, 'count' => true, 'rows' => [ Erasure::class, 'rowsAll' ], 'leftover' => [ Hooks::class, 'wipeFiles' ], 'perm' => self::PERM ] );
			Status::register( $appData );

			Texts::add( $appData, __DIR__. '/Surface/text', $package );
			Scripts::addStyle( $appData, 'crm-expenses.css', __DIR__. '/Surface/assets/crm-expenses.css', $package );
			Scripts::add( $appData, 'crm-expenses-files.js', __DIR__. '/Surface/assets/crm-expenses-files.js', $package );
			Scripts::add( $appData, 'crm-expenses.js', __DIR__. '/Surface/assets/crm-expenses.js', $package );
			Data::add( $appData, [ Surface::class, 'data' ], $package );

			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Divisions::HOLDS, [ Hooks::class, 'callbackDivisionHolds' ] );

			// The files of the entries follow the database of a restore (the manifest names the hook, the kernel asks it)
			\Nino\Callbacks::registerCallback( $appData, '/nino/admin/restore', [ Hooks::class, 'callbackRestore' ] );

			// The files of the entries are handed out by one route, to the accounts that have both permissions; it is not shared with the other hosts of the project (Hosts::share() is not called) and answers where /crm does
			$appData['/nino/http/routes']['GET://crm/receipt/*'] = [ 'uri' => '/crm/receipt/*', 'maintenance' => false ];
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://crm/receipt/*', [ Receipts::class, 'callbackDownload' ] );

			// The journal and the overview of a tax year: one route, for the accounts that have both permissions, not shared with the other hosts (Hosts::share() is not called) and answering where /crm does
			$appData['/nino/http/routes']['GET://crm/euer/*'] = [ 'uri' => '/crm/euer/*', 'maintenance' => false ];
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://crm/euer/*', [ Export::class, 'callback' ] );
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

<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops		see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmWorkshops			The events of the owner - workshops, courses, evenings for a group - kept on a page of the CRM, and the people at them. An event has a title, a banner, a text, a price, a place, a begin and an end, a
	 *										number of seats, a last day to sign up and one to cancel, a state and free terms; a person at an event is a client of the CRM, taken in by the owner by hand or on the day at the check-in. This is the part
	 *										of the package that is managed in the CRM alone, and it is whole without any other package: the public page of an event and the sign-up (the portal), the invoices and the project of an event (documents,
	 *										files) are parts that come beside it and are not needed for it.
	 *
	 *										Where the parts live: the data in the database of the CRM (six tables of its own, prefix workshop_, entered with Db::addSchema(): the daily backup of the core carries them, and the deletion of a client
	 *										and the test phase take what they hold of a client in their own transaction), the pictures of the events below images/workshops/<uid>/ (they belong to the rows that name them and are carried by the
	 *										backup of the images), the page of the owner at /crm/workshops - an app of the surface of the CRM (Surface), with the check-in on the day as one of its screens -, its words, its script and its style sheet
	 *										through the places the surface offers, and its actions behind the endpoint of the CRM (Api). What the owner does to the people of an event - a seat given by hand, a seat given back, a person moved up, a
	 *										message to the people - is a mail of the owner through the outbox of the kernel (Mails, Messages), and a message to 200 people needs a cron job that runs every minute: the status line of the package
	 *										says when the cron job of the outbox last ran and the tab Workshops of the settings gives the entry of the crontab (Cron).
	 *
	 *										The project of an event (Projects) is the files of a workshop in one project of the CRM, made with the one client the settings name (the table workshop_host) and released to the clients of the people at the event; the CRM's own
	 *										Projects::add(), share() and unshare() do it, a lock of the kernel for each event keeps two presses to one project, and the logbook of the CRM - not the number the event holds - says that the project is the event's.
	 *
	 *										init() docks to the core with the places it offers and writes nothing: the database is opened on first use. A package begins with the question whether the core is on.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class CrmWorkshops {

		/**	The key of the feature	*/
		public const string KEY = 'crm-workshops';

		/**	The clock of the request in the app data, a number of seconds: a test sets it, nothing else does	*/
		public const string CLOCK = './crm-workshops/now';

		/**	The tables of the package, in the file of the CRM	*/
		public const array TABLES = [ 'workshop_events', 'workshop_registrations', 'workshop_tokens', 'workshop_messages', 'workshop_recipients', 'workshop_host' ];

		/**
		 *	Dock to the core: the schema, the actions, the kinds of the logbook, the words of the mails, the line of the status, the steps of the deletion of a client and of the test phase, the app with its words, script,
		 *	style sheet and data, and the callback of the restore of a backup. Nothing is read or written here
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// The core is on, and so is this package: where a package it requires is not installed it has a problem and is on for nobody, and a call to the places of the core would be refused with a warning for each request
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm' ) === false || \Nino\Modules\Crm::featureOn( $appData, self::KEY ) === false )
				return;

			$package = [ 'package' => self::KEY ];

			\Nino\Modules\Crm\Db::addSchema( $appData, $package + [ 'version' => 2, 'tables' => self::TABLES, 'file' => __DIR__. '/schema.php' ] );
			\Nino\Modules\Crm\Api::add( $appData, \Nino\Modules\CrmWorkshops\Api::actions( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) ), $package + [ 'files' => \Nino\Modules\CrmWorkshops\Api::FILE_ACTIONS, 'reads' => [ 'crm-workshops/messages', 'crm-workshops/message', 'crm-workshops/invoices', 'crm-workshops/settings', 'crm-workshops/checkin-list', 'crm-workshops/checkin-lookup', 'crm-workshops/cron' ] ] );
			// The fixing of the drafts is of crm-documents: the endpoint answers 409 crm_documents_off for it where the package is off. The closing is not: an event with no price is closed without one
			\Nino\Modules\Crm\Api::add( $appData, \Nino\Modules\CrmWorkshops\Api::documenting(), $package + [ 'needs' => 'crm-documents' ] );
			\Nino\Modules\Crm\Logbook::addKinds( $appData, \Nino\Modules\CrmWorkshops\Journal::kinds(), $package );
			\Nino\Modules\Crm\Mail::addWords( $appData, '/feature/'. self::KEY. '/', $package );

			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => \Nino\Modules\CrmWorkshops\Status::MAIL, 'rank' => 540, 'hint' => true, 'state' => [ \Nino\Modules\CrmWorkshops\Status::class, 'mail' ] ] );

			\Nino\Modules\Crm\Erasure::add( $appData, $package + [ 'key' => \Nino\Modules\CrmWorkshops\Erasure::KEY, 'count' => [ \Nino\Modules\CrmWorkshops\Erasure::class, 'count' ], 'rows' => [ \Nino\Modules\CrmWorkshops\Erasure::class, 'rows' ] ] );
			\Nino\Modules\Crm\Erasure::add( $appData, $package + [ 'key' => \Nino\Modules\CrmWorkshops\Erasure::HOST, 'count' => [ \Nino\Modules\CrmWorkshops\Erasure::class, 'hosting' ], 'reason' => \Nino\Modules\CrmWorkshops\Erasure::HOST, 'answer' => [ 409, 'the client is the one the projects of the events lie with', 'crm_workshops_project_client' ] ] );
			\Nino\Modules\Crm\Wipe::add( $appData, $package + [ 'key' => \Nino\Modules\CrmWorkshops\Erasure::KEY, 'count' => true, 'rows_before' => 'clients', 'rows' => [ \Nino\Modules\CrmWorkshops\Erasure::class, 'rowsAll' ] ] );

			\Nino\Modules\Crm\Surface\Texts::add( $appData, __DIR__. '/Surface/text', $package );
			\Nino\Modules\Crm\Surface\Scripts::addStyle( $appData, 'crm-workshops.css', __DIR__. '/Surface/assets/crm-workshops.css', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-workshops.js', __DIR__. '/Surface/assets/crm-workshops.js', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-workshops-checkin.js', __DIR__. '/Surface/assets/crm-workshops-checkin.js', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-workshops-settings.js', __DIR__. '/Surface/assets/crm-workshops-settings.js', $package );
			\Nino\Modules\Crm\Surface\Data::add( $appData, [ \Nino\Modules\CrmWorkshops\Surface::class, 'data' ], $package );
			\Nino\Modules\CrmWorkshops\Surface::init( $appData );
			// The public page of an event and the sign-up are the portal's: without it there is no route of them, no mail of the first step and no proof of a privacy policy
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true )
				\Nino\Modules\CrmWorkshops\Signup::init( $appData );

			// A restore of the daily backup copies the images over the ones there are and deletes none: the callback takes away what the restored events do not name
			\Nino\Callbacks::registerCallback( $appData, '/nino/admin/restore', [ self::class, 'callbackRestore' ] );
		}

		/**
		 *	'/nino/admin/restore': the Backups panel and the recovery page call it with the live data directory and the extracted backup, before the backup is copied over the project. The pictures of the events lie
		 *	below images/, which the kernel copies over what is there and removes nothing of, so the banner of an event that the restored database does not know would stay. The package asks the core what became of
		 *	the database (Crm::restore(), whichever order the kernel asks the callbacks in): where the live database is now the one of the archive, the files below images/workshops/ that none of its events names
		 *	are deleted - only files of the name Banner makes, and the directory of an event that is not in it. Where the live database stays ('kept' - or the core is off), the banners of the archive are taken out of the staging, so that none is copied over a live one (Banner::unstage()); where the events cannot be read, nothing either
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				dataDir and staging
		 *
		 *	@return 	void
		 */
		public static function callbackRestore( array &$appData, array &$args ): void {

			if( is_string( $args['staging'] ?? null ) === false || $args['staging'] === '' )
				throw new \RuntimeException( 'the restore did not say where the copy lies' );

			// A database that stays as it is - held by a process, refused, the core off - leaves the banners of the archive with nothing to name them: they do not go over the live ones
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm' ) === false || \Nino\Modules\Crm::restore( $appData, $args ) !== 'restored' ) {

				\Nino\Modules\CrmWorkshops\Banner::unstage( $args['staging'] );

				return;
			}

			try {
				$rows = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT uid, image FROM workshop_events' );
			}
			catch( \PDOException $e ) {
				// A database that cannot be read says nothing about what to keep
				return;
			}

			$keep = [];

			foreach( $rows as $row )
				if( \Nino\Modules\CrmWorkshops\Banner::stem( (string) $row['image'] ) !== '' )
					$keep[(string) $row['uid']][] = \Nino\Modules\CrmWorkshops\Banner::stem( (string) $row['image'] );

			\Nino\Modules\CrmWorkshops\Banner::sweepAll( $appData, $keep );
		}

		/**
		 *	The timezone of the website, which is the zone of an event that is made now (an event keeps the zone it was made in): the zone of the feature Events where that is on, else the one php runs in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	\DateTimeZone
		 */
		public static function zone( array &$appData ): \DateTimeZone {

			if( class_exists( '\Nino\Modules\Events' ) === true && \Nino\Modules\Crm::featureOn( $appData, 'events' ) === true )
				return \Nino\Modules\Events::zone( $appData );

			return new \DateTimeZone( date_default_timezone_get() );
		}

		/**
		 *	The clock of this request, in seconds
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int
		 */
		public static function clock( array &$appData ): int {

			return is_int( $appData[self::CLOCK] ?? null ) === true ? $appData[self::CLOCK] : time();
		}

		/**
		 *	The clock of this request in a timezone, as the text a moment is kept as: 2026-12-10T18:30
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		\DateTimeZone|null	$zone	The zone of the website where left out
		 *
		 *	@return 	string
		 */
		public static function now( array &$appData, ?\DateTimeZone $zone = null ): string {

			return ( new \DateTimeImmutable( '@'. self::clock( $appData ) ) )->setTimezone( $zone ?? self::zone( $appData ) )->format( 'Y-m-d\TH:i' );
		}
	}
}

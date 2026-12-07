<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmMediareview	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Hosts;
	use Nino\Modules\CrmMediareview\Approval;
	use Nino\Modules\CrmMediareview\Approve;
	use Nino\Modules\CrmMediareview\Comments;
	use Nino\Modules\CrmMediareview\Dock;
	use Nino\Modules\CrmMediareview\Erase;
	use Nino\Modules\CrmMediareview\Hooks;
	use Nino\Modules\CrmMediareview\Overview;
	use Nino\Modules\CrmMediareview\Player;
	use Nino\Modules\CrmMediareview\Post;
	use Nino\Modules\CrmMediareview\Protect;
	use Nino\Modules\CrmMediareview\Status;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmMediareview		The comments on the audio and video files of the clients in the CRM, and the approval of a version. A customer who is signed in to the portal writes a comment at a second of a track; the owner answers it, marks it done, deletes it and
	 *											hears the place it names, and a comment can become a task of its project. The comments are one table in the database of the CRM (media_comments) and nothing below /data: the files they speak of are the
	 *											ones of CRM files, which keeps the folders of the clients in Files, and a comment names a file by its id and no client - a file can be moved to the folder of another client, so the client is read from
	 *											the file, its folder and the group of the folder when the question is asked. The customer approves a version of a title: that is evidence of the core (a record of the kind approval, see Approval), no table of this package.
	 *
	 *											The package docks to the core the way every package does (see Crm) and to CRM files through what that package offers (Scope, Access, Folders and the hooks of the list of files). It begins every init() with the
	 *											question whether the core, CRM files and Files are on, and does nothing where one is not: a package is initialised whether or not the core is on. Where the portal is not on, nothing of the customers' side exists:
	 *											no route for the form, no shared path; the owner works as ever through the endpoint of the CRM, and the comments that were written stay where they are.
	 *
	 *											WHAT THE CUSTOMER'S SIDE IS: POST /.crm/mediareview/comment (see Post), answered with a redirect that says what became of the post - sent, long, limit, expired or invalid - and, for a visitor, a member of another
	 *											client and a file nobody has, with one identical 404. WHAT THE OWNER'S SIDE IS: five actions of the endpoint, crm-mediareview/comments, answer, done, delete and approvals (which only reads), for the permission of the CRM and for files in the
	 *											folders of clients only. THE SURFACE: the script and the style sheet of /crm (Surface/assets) dock to the places of CRM files - a counter for each file, the line under it with the thread of its comments, the player that plays the place a comment names and the mark of the approval, a mark beside
	 *											the title - and to the overview, the list of the projects and what needs the owner. The player of the customers' side and the pages of the portal are another part.
	 *
	 *											THE APPROVAL of a version: POST /.crm/mediareview/approve (see Approve), entered with the comments' route while the portal is on, and the action crm-mediareview/approvals for the surface. An approved version takes no comment
	 *											(Comments::closed()), is kept from being deleted, moved, renamed and written over through the hook of CRM files '/crm-files/held', and keeps its project from being deleted (the hold crm_project_approved of
	 *											'/crm/project/holds'); see Protect. The owner is mailed of an approval, and the logbook of the client says it. The records of the approvals go with their client and with the test phase: the core deletes every record of a client,
	 *											so that this package has no step of its own for them. WITHOUT this package - switched off or gone - nobody keeps an approved file as it is.
	 *
	 *											init() registers behaviour and writes nothing: the database is opened on first use, never in an init().
	 *
	 *	@package					Dape/Nino
	 */
	class CrmMediareview {

		/**	The key of the package	*/
		public const string KEY = 'crm-mediareview';

		/**	The settings of the package: mail the owner of a comment, mail the member whose comment the owner answers (the default of the switch of the answer), the longest comment and the comments one address may send an hour	*/
		public const string NOTIFY_OWNER = 'mediareview_notify_owner';
		public const string NOTIFY_MEMBERS = 'mediareview_notify_members';
		public const string LENGTH = 'mediareview_length';
		public const string ATTEMPTS = 'mediareview_attempts';

		/**
		 *	Register what the package enters in the core, the route of the form of the portal and the hooks it answers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// The package that is not on - a feature it requires is not installed - registers nothing, and says nothing: the core would refuse every place it enters
			if( Crm::featureOn( $appData, 'crm' ) === false || Crm::featureOn( $appData, self::KEY ) === false )
				return;

			// The table is entered whether Files is on or not: it holds rows that name files, and a package that is on and has no files to work on is no package that is gone - the core must not take its table for the data of a package that is removed
			self::schema( $appData );

			$package = [ 'package' => self::KEY ];

			// The kind of record and of the logbook entry are entered whether Files is on or not: the records of the approvals stay in the database, and a project they name is held as long as they do
			Approval::register( $appData );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Projects::HOLDS, [ Protect::class, 'callbackProject' ] );

			\Nino\Modules\Crm\Erasure::add( $appData, $package + [ 'key' => Erase::KEY, 'count' => [ Erase::class, 'count' ], 'rows' => [ Erase::class, 'rows' ] ] );
			\Nino\Modules\Crm\Wipe::add( $appData, $package + [ 'key' => Erase::KEY, 'count' => true, 'rows' => [ Erase::class, 'rowsAll' ] ] );
			\Nino\Modules\Crm\Surface\Texts::add( $appData, __DIR__. '/Surface/text', $package );
			Status::register( $appData );

			if( Crm::featureOn( $appData, 'crm-files' ) === false || Crm::featureOn( $appData, 'files' ) === false )
				return;

			\Nino\Modules\Crm\Settings::add( $appData, [
				$package + [ 'key' => self::NOTIFY_OWNER, 'default' => '0', 'clean' => [ self::class, 'cleanFlag' ] ],
				$package + [ 'key' => self::NOTIFY_MEMBERS, 'default' => '0', 'clean' => [ self::class, 'cleanFlag' ] ],
				$package + [ 'key' => self::LENGTH, 'default' => (string) Comments::DEFAULT_LENGTH, 'clean' => [ self::class, 'cleanLength' ] ],
				$package + [ 'key' => self::ATTEMPTS, 'default' => (string) Post::DEFAULT_ATTEMPTS, 'clean' => [ self::class, 'cleanAttempts' ] ],
			] );
			\Nino\Modules\Crm\Mail::addWords( $appData, '/feature/'. self::KEY. '/', $package );
			\Nino\Modules\Crm\Surface\Data::add( $appData, [ \Nino\Modules\CrmMediareview\Surface::class, 'data' ], $package );

			// The script docks to Nino.crm.files, which the script of CRM files publishes: it is added where that package's script is, after it
			\Nino\Modules\Crm\Surface\Scripts::addStyle( $appData, 'crm-mediareview.css', __DIR__. '/Surface/assets/crm-mediareview.css', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-mediareview.js', __DIR__. '/Surface/assets/crm-mediareview.js', $package );

			// What the owner switches with the other notifications of the surface
			\Nino\Modules\Crm\Notifications::add( $appData, $package + [ 'key' => 'mediareview_owner', 'rank' => 720, 'read' => [ self::class, 'readOwner' ], 'write' => [ self::class, 'writeOwner' ] ] );
			\Nino\Modules\Crm\Notifications::add( $appData, $package + [ 'key' => 'mediareview_members', 'rank' => 730, 'read' => [ self::class, 'readMembers' ], 'write' => [ self::class, 'writeMembers' ] ] );

			\Nino\Modules\Crm\Api::add( $appData, \Nino\Modules\CrmMediareview\Comments\Api::actions() + \Nino\Modules\CrmMediareview\Approval\Api::actions(), $package + [ 'reads' => [ 'crm-mediareview/comments', 'crm-mediareview/approvals' ] ] );

			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Overview::HOOK, [ Overview::class, 'callbackOverview' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Projects::FIGURES, [ Overview::class, 'callbackFigures' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\CrmFiles\Rows::HOOK, [ Overview::class, 'callbackRows' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Erasure::HOLDS, [ Erase::class, 'callbackHolds' ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\CrmFiles\Held::HOOK, [ Protect::class, 'callbackHeld' ] );
			\Nino\Callbacks::registerCallback( $appData, '/members/removed', [ Hooks::class, 'callbackRemoved' ] );
			\Nino\Callbacks::registerCallback( $appData, '/files/delete', [ Hooks::class, 'callbackDeleted' ] );

			// The customers' side exists while the portal that shows the player is on, and nowhere else: no route, no path that every host answers
			if( Crm::featureOn( $appData, 'crm-portal' ) === true ) {
				$appData['/nino/http/routes']['POST:/'. Post::ROUTE] = [ 'uri' => Post::ROUTE, 'maintenance' => false ];
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/POST:/'. Post::ROUTE, [ Post::class, 'callback' ] );
				$appData['/nino/http/routes']['POST:/'. Approve::ROUTE] = [ 'uri' => Approve::ROUTE, 'maintenance' => false ];
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/POST:/'. Approve::ROUTE, [ Approve::class, 'callback' ] );
				Hosts::share( $appData, [ Post::SHARE ], [], $package );
				\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\CrmFiles\Tabs::PLAYER, [ Player::class, 'callbackPlayer' ] );
				Dock::enter( $appData );
			}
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
				trigger_error( 'CrmMediareview: the database could not be raised to the schema of this version', E_USER_WARNING );

				return false;
			}

			return true;
		}

		/**
		 *	The rule of a switch: 0 or 1
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		public static function cleanFlag( string $key, string $value ): string|array {

			return \Nino\Modules\Crm\Settings::flag( $key, $value );
		}

		/**
		 *	The rule of the longest comment: a whole number from MIN_LENGTH to MAX_LENGTH
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		public static function cleanLength( string $key, string $value ): string|array {

			return self::whole( $key, $value, Comments::MIN_LENGTH, Comments::MAX_LENGTH );
		}

		/**
		 *	The rule of the comments one address may send an hour: a whole number from 1 to 300
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		public static function cleanAttempts( string $key, string $value ): string|array {

			return self::whole( $key, $value, 1, Post::MAX_ATTEMPTS );
		}

		/**
		 *	Whether the owner is mailed of a comment
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function readOwner( array &$appData ): bool {

			return self::flag( $appData, self::NOTIFY_OWNER );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		bool			$on
		 *
		 *	@return 	true|string
		 */
		public static function writeOwner( array &$appData, bool $on ): true|string {

			return self::save( $appData, self::NOTIFY_OWNER, $on );
		}

		/**
		 *	Whether the answer of the owner mails the member by default
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function readMembers( array &$appData ): bool {

			return self::flag( $appData, self::NOTIFY_MEMBERS );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		bool			$on
		 *
		 *	@return 	true|string
		 */
		public static function writeMembers( array &$appData, bool $on ): true|string {

			return self::save( $appData, self::NOTIFY_MEMBERS, $on );
		}

		/**
		 *	Whether a switch is on
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	bool
		 */
		public static function flag( array &$appData, string $key ): bool {

			return \Nino\Modules\Crm\Settings::get( $appData, $key ) === '1';
		}

		/**
		 *	Write a switch: the setting of the package, checked by its rule. The account that writes holds the permission of the CRM - the endpoint of the switches asked for it - and the package asks it too, so that no other caller writes it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *	@param		bool			$on
		 *
		 *	@return 	true|string								true where it is written; else the reason
		 */
		private static function save( array &$appData, string $key, bool $on ): true|string {

			if( \Nino\Auth::checkPermission( $appData, Crm::MANAGE_PERM ) === false )
				return 'denied';

			return \Nino\Modules\Crm\Settings::set( $appData, $key, $on === true ? '1' : '0' );
		}

		/**
		 *	A whole number between two bounds as the text of a setting
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *	@param		int				$least
		 *	@param		int				$most
		 *
		 *	@return 	string|array
		 */
		private static function whole( string $key, string $value, int $least, int $most ): string|array {

			// No leading zero, no sign, at most five digits: what the text of a number is, and no other text that a cast would take for one
			if( preg_match( '/^[1-9][0-9]{0,4}$/D', $value ) !== 1 || (int) $value < $least || (int) $value > $most )
				return [ 'value:'. $key ];

			return $value;
		}

		/**
		 *	Enter the table of the package in the file of the core
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		private static function schema( array &$appData ): bool {

			return Db::addSchema( $appData, [ 'package' => self::KEY, 'version' => 1, 'tables' => [ 'media_comments' ], 'file' => __DIR__. '/schema.php' ] );
		}
	}
}

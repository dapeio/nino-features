<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmExercises	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	CrmExercises			The exercises of the clients of the CRM. An exercise is an element of the type /crm-exercises (name, description, hidden), served by the actions elements/* of the endpoint of the core; the media
	 *										of an exercise - files and links - and everything about the clients are rows of the tables exercise_* in the database of the CRM (schema.php), all of them made in the first version of the schema: the
	 *										media with their links to share, the plan of a client with its assignments and the ticks of its accounts, and the standard plans. An exercise is named by its short name ('00012'), which is text in every
	 *										table, since a name of digits is a whole number as soon as it is an array key.
	 *
	 *										The files of the media are files of the feature Files, in the folders of the reserved group crm-exercises (Library::GROUP): a group that fits the slug Files wants and never the form of the groups of the
	 *										clients (Clients::GROUP), so that no list of the folders of a client holds it. The library is every folder of that group; the folder the package uploads into is the oldest of them (Library::folder()),
	 *										and where the index of Files cannot be read there is none to name - an index that is unreadable is not an index without the folder.
	 *
	 *										The package docks to the core with the places the core offers and calls of another package only what the package declares for others - of Files indexState(), folders(), files(), file(), path(), disposition(), upload(), deleteFile(), MANAGE_PERM and
	 *										the data layer Store (addFolder(), deleteFile(), folder(), inline(), cleanName(), types(), chunkBytes()), of the portal Accounts::actor(), Accounts::accountsDetailed(), Gate::pending(), Greeting::zone() and clock() and Slots::owned(), and for its page and its form Chrome (guarded(), standing(), gated(), query(), emptyState(), doActions()), View (draw(), esc(), text(), icon(), note(), address()), Host::href(), Pages::address(), Gate (notFound(), busy(), redirect()), Write (asAccount(), busy(), KEPT) and the points words(), style(), icon() and area() of Slots: the schema (Db::addSchema), the element type (Values::addType, screen own), the five lines of the
	 *										status - the type of the exercises is whole, the folder of the library is there, which Fix makes, the files no medium names, the media with no file, the assignments whose exercise is gone - (Status), the actions of the library at the endpoint (Api), the page of the library and the tab Exercises of the card of a client, with their scripts, style sheet and part of the data block (Surface), and what goes with a client that is deleted and with the test phase: the ticks, the
	 *										assignments and the plan of the client, in this order (Erasure), and the ticks of an account that is deleted. The library, the media, the links and the standard plans belong to no client and stay. Where the core or this package is off the package enters nothing.
	 *
	 *										THE PLAN. The plan of a client is read and kept by the owner over the endpoint (PlanApi), and the answer is one form (Plan): the view and the text of the page, the assignments in their order with the title of their exercise, and the stand of each account of the
	 *										client. When an assignment is due is one rule of calendar days (Schedule: pure functions, no database and no clock; the day of the server is Plan::today()). A write is one transaction with the state of the plan the window read in it (Items): two windows never
	 *										overwrite one another, and a client that is deleted at the same moment is deleted whole or not written for. The plan needs no file, so its actions are entered where Files is off; the actions of the media are not.
	 *
	 *										THE STANDARD PLANS. A standard plan is a title and a list of lines in the shape of the assignments of a plan, with a distance in days from a start day in place of a day (Template, TemplateItems, TemplateApi): it belongs to no client, is read and kept by the owner over the endpoint and is copied to
	 *										the end of the plan of a client by plan-apply (PlanApi, Items::apply()), once, as assignments of their own - later changes of the standard plan reach no client. Every write of a standard plan is one transaction with the state the window read in it, as the plan's;
	 *										a plan-apply asks the state of the plan and of the standard plan both, and writes the assignments, the state of the plan and one line of the logbook (plan-applied) together or not at all. The standard plans stay with the deletion of a client and the test phase,
	 *										and an exercise that a line of one names is not deleted (Removal).
	 *										On the surface the standard plans are the second tab of the page Exercises (crm-exercises.js): the list, a plan with its title and lines - the fields of an assignment with the distance in days where the plan has a date, no rhythm and no times without one - written in the order title,
	 *										lines, each with the state the answer before it gave, and the 409 that keeps what was typed. The tab Exercises of a client has the button "Standard plan" (crm-exercises-plan.js): it asks first where the tab holds input that was not saved, reads the plan that is chosen whole,
	 *										asks for the start day only where a line has a distance, sends the state of the plan and of the standard plan, draws the plan from the answer and says the lines that were left out. The logbook sentence of plan-applied stands beside those of the assignments; the card of an
	 *										exercise names the standard plans it is in. The package writes no new stored structure for this.
	 *
	 *										THE MEDIA. A medium is a file of Files in the folder of the library or an address (Media); its bytes reach nobody through /.files/<id> - the folders of the group are withheld from every member and a file a medium names is held (Hold) - but through two
	 *										routes of the package alone: /.crm/exercises/file/<id> for the owner and a client whose plan has the exercise, decided in one place (Access::may()), and /.crm/exercises/shared/<token> for whoever holds the link of a file (Share); every no is one
	 *										404 (Download). An exercise that is deleted takes its media with it (Removal), and where the media are deleted by the owner the row goes first, then the file - nothing of Files is ever called inside a transaction of the database, since Files asks
	 *										'/files/held' under the lock of its index and that answer reads the database.
	 *
	 *										THE PORTAL. A client sees its plan on the page /portal/exercises (Portal, Card) in the view the owner chose for the plan. The list - on the left, on a phone above, the assignments in the order of the plan with their marks, on the right, below, the exercise that is chosen with the text of the owner, its description and its media, which the
	 *										routes of THE MEDIA bring to it - or the calendar (Calendar): an overview of days, a week, a month or a list of the days of a month, and below it every exercise of the chosen day, each drawn as in the list. An assignment that is ticked off is marked as done and the mark is taken back with a form of its own (Done, POST /.crm/exercises/done: one row of exercise_done for the
	 *										account that is signed in; the day is empty for the mark of the assignment as a whole, which the list reads and writes for every assignment and the calendar for one with no day, and the day of an occurrence for one with a day, which only the calendar reads and writes and the route takes only where Schedule says the assignment is due on that day). The page reads the type, the plan, the
	 *										assignments, the marks of the account and the media of what it shows once each, however long the plan is; an assignment whose exercise is gone is left out, and a type that cannot be read is said to be unreadable and never "no plan". Every answer of the form to a request that is not a client's own is one 404 (Gate::notFound()).
	 *										The start page of the portal has a card of the exercises of today (calendar) or the ones to do (list), a key figure over the cards and the news since the last visit (Start; what it reads is read once for the page, by the helpers of the page), and the script of the page marks without a reload. Both need no file and are there where Files is off; the portal is the only package they need besides the core.
	 *
	 *										THE SETTINGS. The three settings of the package - the tries an hour of an address at the form of a mark (Done::ATTEMPTS), whether a mark is written into the logbook (Done::LOGGED) and the fetches an hour of an address at the links to files (Share::HITS, entered only where Files is on) - are
	 *										set in the tab Exercises of the settings of the CRM, one section with one Save, by the script crm-exercises-settings.js. The script is on the page where Files is off as well, since the first two settings are the portal's; it shows the fields of the keys the server entered and no others, and it is the only
	 *										script of the package the page has without Files.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class CrmExercises {

		/**	The key of the feature	*/
		public const string KEY = 'crm-exercises';

		/**
		 *	Dock to the core: the schema, the element type, the lines of the status, the steps of the deletion of a client and of the test phase, and the words of the surface. A package begins with the question whether the core is on.
		 *	Nothing is read or written here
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

			\Nino\Modules\Crm\Db::addSchema( $appData, $package + [ 'version' => 1, 'tables' => \Nino\Modules\CrmExercises\Library::TABLES, 'file' => __DIR__. '/schema.php' ] );

			\Nino\Modules\Crm\Values::addType( $appData, $package + [ 'type' => 'crm-exercises', 'screen' => 'own', 'rank' => 400 ] );

			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => \Nino\Modules\CrmExercises\Status::TYPE, 'rank' => 550, 'state' => [ \Nino\Modules\CrmExercises\Status::class, 'type' ] ] );
			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => \Nino\Modules\CrmExercises\Status::LIBRARY, 'rank' => 551, 'state' => [ \Nino\Modules\CrmExercises\Status::class, 'library' ], 'fix' => [ \Nino\Modules\CrmExercises\Status::class, 'fixLibrary' ] ] );

			\Nino\Modules\Crm\Erasure::add( $appData, $package + [ 'key' => \Nino\Modules\CrmExercises\Erasure::KEY, 'count' => [ \Nino\Modules\CrmExercises\Erasure::class, 'count' ], 'rows' => [ \Nino\Modules\CrmExercises\Erasure::class, 'rows' ] ] );
			\Nino\Modules\Crm\Wipe::add( $appData, $package + [ 'key' => \Nino\Modules\CrmExercises\Erasure::KEY, 'count' => true, 'rows_before' => 'clients', 'rows' => [ \Nino\Modules\CrmExercises\Erasure::class, 'rowsAll' ] ] );

			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => \Nino\Modules\CrmExercises\Status::MISSING, 'rank' => 554, 'hint' => true, 'state' => [ \Nino\Modules\CrmExercises\Status::class, 'missing' ] ] );

			// The plan of a client and the standard plans: their actions need no file, so they are there where Files is off; the kinds of the logbook the owner's steps write; the ticks of an account that is deleted go with it
			\Nino\Modules\Crm\Api::add( $appData, \Nino\Modules\CrmExercises\PlanApi::actions(), $package + [ 'reads' => \Nino\Modules\CrmExercises\PlanApi::reads() ] );
			\Nino\Modules\Crm\Api::add( $appData, \Nino\Modules\CrmExercises\TemplateApi::actions(), $package + [ 'reads' => \Nino\Modules\CrmExercises\TemplateApi::reads() ] );
			\Nino\Modules\Crm\Logbook::addKinds( $appData, \Nino\Modules\CrmExercises\Items::KINDS, $package );
			\Nino\Callbacks::registerCallback( $appData, '/members/removed', [ \Nino\Modules\CrmExercises\Erasure::class, 'callbackRemoved' ] );

			\Nino\Modules\Crm\Surface\Texts::add( $appData, __DIR__. '/Surface/text', $package );

			// What a client does in the portal needs no file either: the marks it gives an assignment, with the kinds of the logbook they write and the settings that hold them in check, the script of the settings that shows them to the owner, and the page that shows the plan. The shortcode of the page is there whether the portal is on or not
			// (a page of the project may hold it); the entries of the portal and the route of the form are made only where it is on
			\Nino\Modules\Crm\Logbook::addKinds( $appData, \Nino\Modules\CrmExercises\Done::KINDS, $package );
			\Nino\Modules\Crm\Settings::add( $appData, [
				$package + [ 'key' => \Nino\Modules\CrmExercises\Done::ATTEMPTS, 'default' => (string) \Nino\Modules\CrmExercises\Done::DEFAULT_ATTEMPTS, 'clean' => [ \Nino\Modules\CrmExercises\Done::class, 'cleanAttempts' ] ],
				$package + [ 'key' => \Nino\Modules\CrmExercises\Done::LOGGED, 'default' => '1', 'clean' => [ \Nino\Modules\CrmExercises\Done::class, 'cleanLogged' ] ],
			] );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-exercises-settings.js', __DIR__. '/Surface/assets/crm-exercises-settings.js', $package );
			\Nino\Modules\CrmExercises\Dock::shortcode( $appData );

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true )
				\Nino\Modules\CrmExercises\Dock::enter( $appData );

			// What goes with the deletion of an exercise, in the surface and in the panel Elements alike: the veto of an exercise that is assigned, the clearing of its media once it is gone
			\Nino\Callbacks::registerCallback( $appData, '/nino/elements/delete'. \Nino\Modules\CrmExercises\Library::TYPE, [ \Nino\Modules\CrmExercises\Removal::class, 'callbackDelete' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/elements/committed', [ \Nino\Modules\CrmExercises\Removal::class, 'callbackCommitted' ] );

			// The media are files of Files: without it there is nothing of them to enter
			if( \Nino\Modules\Crm::featureOn( $appData, 'files' ) === false )
				return;

			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => \Nino\Modules\CrmExercises\Status::FILES, 'rank' => 552, 'hint' => true, 'state' => [ \Nino\Modules\CrmExercises\Status::class, 'files' ] ] );
			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => \Nino\Modules\CrmExercises\Status::LOST, 'rank' => 553, 'hint' => true, 'state' => [ \Nino\Modules\CrmExercises\Status::class, 'lost' ] ] );

			\Nino\Modules\Crm\Settings::add( $appData, [ $package + [ 'key' => \Nino\Modules\CrmExercises\Share::HITS, 'default' => (string) \Nino\Modules\CrmExercises\Share::DEFAULT_HITS, 'clean' => [ \Nino\Modules\CrmExercises\Share::class, 'cleanHits' ] ] ] );
			\Nino\Modules\Crm\Api::add( $appData, \Nino\Modules\CrmExercises\Api::actions(), $package + [ 'files' => [ 'crm-exercises/media-upload' ], 'reads' => \Nino\Modules\CrmExercises\Api::reads() ] );

			// The page of the library: its script, style sheet and part of the data block. The words are entered above, with those of the status
			\Nino\Modules\Crm\Surface\Scripts::addStyle( $appData, 'crm-exercises.css', __DIR__. '/Surface/assets/crm-exercises.css', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-exercises.js', __DIR__. '/Surface/assets/crm-exercises.js', $package );
			\Nino\Modules\Crm\Surface\Scripts::add( $appData, 'crm-exercises-plan.js', __DIR__. '/Surface/assets/crm-exercises-plan.js', $package );
			\Nino\Modules\Crm\Surface\Data::add( $appData, [ \Nino\Modules\CrmExercises\Surface::class, 'data' ], $package );

			// The bytes of a medium come through the two routes of the package and no other: the folder is withheld from every member and a file a medium names is held. The routes are open while the site is in maintenance, as those of the files of the CRM are,
			// and every host answers them - the owner and the client use the same address - the host of the portal as the portal's own path
			\Nino\Callbacks::registerCallback( $appData, '/files/folder-allowed', [ \Nino\Modules\CrmExercises\Hold::class, 'callbackFolder' ] );
			\Nino\Callbacks::registerCallback( $appData, '/files/held', [ \Nino\Modules\CrmExercises\Hold::class, 'callbackHeld' ] );

			foreach( [ \Nino\Modules\CrmExercises\Download::FILE => 'callbackFile', \Nino\Modules\CrmExercises\Download::SHARED => 'callbackShared' ] as $path => $method ) {
				$appData['/nino/http/routes']['GET:/'. $path. '*'] = [ 'uri' => $path. '*', 'maintenance' => false ];
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET:/'. $path. '*', [ \Nino\Modules\CrmExercises\Download::class, $method ] );
			}

			\Nino\Modules\Crm\Hosts::share( $appData, [ \Nino\Modules\CrmExercises\Download::SHARE ], [], $package );
		}
	}
}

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
	 *										The package docks to the core with the places the core offers and calls of another package only what Files declares for others (indexState(), folders(), MANAGE_PERM and Store::addFolder()): the schema (Db::addSchema), the element type (Values::addType, screen own), the two lines of the
	 *										status - the type of the exercises is whole, the folder of the library is there, which Fix makes - (Status), and what goes with a client that is deleted and with the test phase: the ticks, the assignments and the
	 *										plan of the client, in this order (Erasure). The library, the media, the links and the standard plans belong to no client and stay. Where the core or this package is off the package enters nothing.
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

			\Nino\Modules\Crm\Surface\Texts::add( $appData, __DIR__. '/Surface/text', $package );
		}
	}
}

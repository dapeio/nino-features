<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Erasure		What the package holds of a client that goes with its deletion and with the test phase. Everything the package keeps of a person is in the database of the CRM, so it goes in the transaction of the database step - the locks of the kernel that the package takes are a fixed number of files by a hash (Locks, 256 for each family) and hold nothing of a person, and nothing is left on the disk that says whether an address was ever signed up:
	 *						a client that is deleted is gone with its registrations, their links and the rows of the messages that were written to it - the messages stay with their events -, and the state of the
	 *						events follows the seats without a person moving up and without a mail; the test phase deletes the registrations of every client, and with them what a person gave, in one step. The events themselves are
	 *						the owner's offers and no data of a client: they stay, with their pictures. The key to the client restricts, so that no row is left that names one that is gone (see the schema).
	 *
	 *						WHAT STAYS. A mail that was handed to the outbox of the kernel before the deletion is not the package's any more: it holds the address, the name and the text of the person, and no call of the kernel
	 *						takes a mail back (a wish to the kernel). It is delivered at the next run of the outbox, or it expires there - for a mail that cannot be delivered after the last try, after two days at the most. Of a
	 *						message that was not handed over entirely, nothing more is handed to a person that is gone: its row went with the registration, and the next row the hand-over reads is the next person's. A deletion that commits between the choice of a row and the hand-over of its mail leaves that one mail in the outbox - the order is handed over, then deleted - and no line of the logbook of a client that is gone.
	 *
	 *						The client the projects of the events lie with is no client to delete while the settings name it (409 crm_workshops_project_client): the owner chooses another or none first. The test phase takes the row of the host and the names of the projects away before the clients; the projects themselves are the core's and go with the clients.
	 *
	 *						Where the package is off or gone, its rows are there: the core keeps the deletion and the test phase from going on (crm_package_off), and says so.
	 *
	 *	@package						Dape/Nino
	 */
	class Erasure {

		/**	The key of the step of the deletion and of the test phase: the name of its count	*/
		public const string KEY = 'workshops';

		/**	The key of the hold of the client the projects of the events lie with: the name of its count and its reason	*/
		public const string HOST = 'workshopshost';

		/**
		 *	How many registrations the client has, in every state
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, array $client ): int {

			return Registrations::held( $appData, $client );
		}

		/**
		 *	The registrations of the client, inside the transaction of the database step: the client row goes after them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int												How many registrations went
		 */
		public static function rows( array &$appData, callable $run, array $client ): int {

			return Registrations::erase( $run, $client );
		}

		/**
		 *	The registrations of every client, inside the transaction of the database step of the test phase: the clients go after them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *
		 *	@return 	int												How many registrations went
		 */
		public static function rowsAll( array &$appData, callable $run ): int {

			// The projects the events name are the test phase's to delete with the clients: the events forget them and the host row goes, before the clients do (the key of the file would refuse their deletion)
			$run( 'UPDATE workshop_events SET project = NULL WHERE project IS NOT NULL' );
			$run( 'DELETE FROM workshop_host' );

			return Registrations::eraseAll( $run );
		}

		/**
		 *	Whether the client is the one the projects of the events lie with: 1 where it is, else 0
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int
		 */
		public static function hosting( array &$appData, array $client ): int {

			return Projects::hosts( $appData, (int) $client['id'] ) === true ? 1 : 0;
		}
	}
}

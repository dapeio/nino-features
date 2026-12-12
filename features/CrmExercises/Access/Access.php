<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;

	/**
	 *	Access		The one place that decides who may have the bytes of a medium of the library through the route GET /.crm/exercises/file/<id> (Download): may().
	 *							1. An account of the workbench with the permission of the CRM may have the file of every medium of the library.
	 *							2. The account of a client may have it where the client is active (CrmPortal\Accounts::actor() is not null), has no step of the gate of the portal to take (Gate::pending() is empty) and has at least one assignment of the
	 *								exercise of the medium in ITS OWN plan - the question is asked of exercise_items with the id of the client of the account and with nothing else, so that the plan of another client and an exercise that is assigned to somebody else
	 *								give nothing. An assignment that is hidden from the choice (the exercise is hidden) counts as one, as does one that is permanent, done or not.
	 *							3. Nobody else: a visitor, a member of no client, a member of the group of the library (the group is no group of members, Hold), the account of another client.
	 *							The answer is a bool and says nothing of why: the route answers every no with the same 404, so that nothing tells a medium that is there from one that is not. A question that cannot be answered - the database is held - is
	 *							not a no but a failure: the \PDOException goes to the route, which answers 503.
	 *
	 *							The link of a file (Share) is no account and no rule of this class: the token is the right, and the route of it asks the table of the links.
	 *
	 *	@package						Dape/Nino
	 */
	class Access {

		/**
		 *	Whether the account that is signed in may have the file of a medium
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$media				A row of exercise_media: it names the exercise
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							The database is held or cannot be read
		 */
		public static function may( array &$appData, array $media ): bool {

			$exercise = (string) ( $media['exercise'] ?? '' );

			if( $exercise === '' )
				return false;

			// 1. The owner: the permission of the CRM, held by the session of the workbench
			if( \Nino\Auth::checkPermission( $appData, \Nino\Modules\Crm::MANAGE_PERM ) === true )
				return true;

			// 2. A client: where the portal is on, the account is one of an active client, the gate is passed, and the plan of that client has the exercise
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return false;

			$who = \Nino\Modules\CrmPortal\Accounts::actor( $appData );

			if( $who === null || \Nino\Modules\CrmPortal\Gate::pending( $appData, $who[0] ) !== '' )
				return false;

			return Db::row( $appData, 'SELECT id FROM exercise_items WHERE client_id = :client AND exercise = :exercise LIMIT 1', [ 'client' => (int) $who[0]['id'], 'exercise' => $exercise ] ) !== null;
		}
	}
}

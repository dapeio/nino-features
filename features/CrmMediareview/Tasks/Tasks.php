<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\Files;

	/**
	 *	Tasks		A comment of a customer becomes a task of the project whose folder the file is in: at the top of the open tasks, with the sentence "<name> commented on <title> v<version> (<m:ss>): <text>" - or "replied to" for an answer -, the key of the package
	 *							as its source and <file>:<comment> as its reference, which makes it once (Tasks::addFrom() of the core). The text carries the NAME of the member and the text of the comment: it is a copy that is not taken back when the account
	 *							is deleted, and the privacy section says so; the comment itself stays with no account. A task that cannot be made - the project holds the most tasks, the sentence is none, the database is held - is a warning and never a failure
	 *							of the comment: the comment is written before, and the customer is told it was sent.
	 *
	 *	@package						Dape/Nino
	 */
	class Tasks {

		/**	The source of the tasks the package makes: its key	*/
		public const string SOURCE = 'crm-mediareview';

		/**
		 *	The project whose folder a file is in, for a client: the first project of that client that names the folder
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$folder				The id of the folder
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	string										The id of the project; '' for a folder no project of the client names
		 */
		public static function projectOf( array &$appData, string $folder, array $client ): string {

			foreach( Folders::projectsOf( $appData, $folder ) as $project )
				if( ( $project['client'] ?? null ) === $client['number'] )
					return (string) $project['id'];

			return '';
		}

		/**
		 *	Make the task of a comment of a member. Nothing is made for a comment of the owner or for a file in a folder no project names
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$file					The entry of the file
		 *	@param		array 		$comment			As Comments::add() answers it
		 *	@param		string		$project			The id of the project, as projectOf() answers it
		 *	@param		array 		$member				The account that wrote the comment: name and email
		 *
		 *	@return 	string										'' where a task was made; else why not (the answer of Tasks::addFrom() of the core, or none for a comment that is no task)
		 */
		public static function fromComment( array &$appData, array $file, array $comment, string $project, array $member ): string {

			if( $project === '' || ( $comment['by']['kind'] ?? '' ) !== 'member' )
				return 'none';

			try {
				$name = \Nino\Modules\Crm\Tasks::scrub( (string) ( $member['name'] ?? '' ) !== '' ? (string) $member['name'] : (string) ( $member['email'] ?? '' ) );
				$version = Files::version( (string) $file['name'] );
				$at = $comment['at'] === null ? '' : ' ('. Comments::clock( (float) $comment['at'] ). ')';
				$lead = sprintf( Texts::word( $appData, $comment['parent'] === '' ? 'mediareview.task-comment' : 'mediareview.task-reply' ), $name === '' ? Texts::word( $appData, 'mediareview.task-someone' ) : $name, \Nino\Modules\Crm\Tasks::scrub( (string) $version['title'] ) )
					. ( (string) $version['version'] === '' ? '' : ' v'. $version['version'] ). $at;
				$text = \Nino\Modules\Crm\Tasks::scrub( $lead. ': '. \Nino\Modules\Crm\Tasks::scrub( (string) $comment['text'] ) );

				$made = \Nino\Modules\Crm\Tasks::addFrom( $appData, $project, $text, self::SOURCE, $comment['file']. ':'. $comment['id'], '' );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				$made = 'failed';
			}

			if( $made !== '' )
				trigger_error( 'CrmMediareview: the comment '. $comment['id']. ' was not made a task ('. $made. ')', E_USER_WARNING );

			return $made;
		}
	}
}

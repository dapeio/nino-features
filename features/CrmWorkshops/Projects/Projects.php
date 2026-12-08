<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Projects	The project of an event: the files of a workshop in one project of the CRM, which the people of the event see in their portal. The owner chooses the client the projects lie with once (a client made for the purpose, say
	 *						"Workshops", that only hosts the files; one row in workshop_host); the card of an event then offers "make the project", which makes a project with that client - titled with the title and the day of the event, with a
	 *						folder in Files where Files is on - and writes its id into the event, and "match the releases", which releases the project to the clients of the people of the event and takes the release back from those who do not count.
	 *
	 *						Who counts: the clients of the confirmed people of the event. Once the event is closed (the closing is the owner's word that it is over, and the people ticked off are who gets an invoice), only the confirmed people
	 *						who were ticked off. A person on the waiting list, a link that was never finished and a cancelled sign-up never count; a person on the waiting list who is ticked off at the check-in is confirmed by it and counts. A
	 *						sign-up has the client in a key of the database, so a client the CRM does not have is no case here; a person with no client at all is counted (gone) and released to nobody.
	 *
	 *						A project is the project of an event where the CRM can show that this package made it for that event: the line of the logbook that Projects::add() wrote (kind project-added, source this package, the uid of the event as its
	 *						reference) names it. The number of a project that stands in the event proves nothing: the test phase of the CRM deletes the projects and numbers the next ones from 00001. Reading never writes: where the proof is
	 *						missing the card shows no project, and the event forgets it only in make(), under its lock.
	 *
	 *						THE ORDERS. The CRM calls (Projects::add() writes its element, its line and asks the listeners of the hook, the folder of Files among them) cannot stand inside a transaction of this package: a lock of the kernel, one for each
	 *						event, makes the steps of make() and of match() one after the other for that event, and the steps of the database are single statements. make(): (1) the lock; (2) the proof of a project of this event that no event
	 *						names (a process that died after the project was made left one); (3) Projects::add(); (4) one conditional statement, UPDATE ... SET project WHERE uid AND project IS NULL. A process that dies between (3) and (4) leaves a
	 *						project and its line and no name: (2) of the next press takes it over. Two presses at the same moment wait for the lock one after the other, and the second finds the project the first named. The deletion of the client
	 *						of the projects is refused by the CRM as long as the row of the host names it (the reason of the entry of the deletion) and by the key of the file; the test phase deletes the row and forgets the projects of the events
	 *						before it deletes the clients. match() releases and takes back one client at a time: each call of the CRM is its own step and tells by its answer whether it changed anything.
	 *
	 *	@package					Dape/Nino
	 */
	class Projects {

		/**	The states of the events a project is made for	*/
		public const array STATES = [ 'open', 'full', 'closed' ];

		/**	The family of the locks of the kernel: one for each event	*/
		public const string LOCK = 'event';

		/**	A step a test stops at, told the uid of the event: after the project is made in the CRM and before its id is written into the event	*/
		public const string HOLD_KEY = './crm-workshops/project/after-make';

		/**	The kind of the line of the logbook that proves a project was made for an event: the CRM's own, written under the key of this package	*/
		public const string KIND = 'project-added';

		/**
		 *	The client the projects lie with, as the CRM has it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								As Persons::shape() has it; null where none is set
		 */
		public static function host( array &$appData ): ?array {

			$row = \Nino\Modules\Crm\Db::row( $appData, 'SELECT client_id FROM workshop_host WHERE id = 1' );

			return $row === null ? null : Persons::byId( $appData, (int) $row['client_id'] );
		}

		/**
		 *	Whether a client is the one the projects lie with: the hold on its deletion asks
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	bool
		 */
		public static function hosts( array &$appData, int $id ): bool {

			return \Nino\Modules\Crm\Db::row( $appData, 'SELECT 1 AS one FROM workshop_host WHERE client_id = :id', [ 'id' => $id ] ) !== null;
		}

		/**
		 *	Set the client the projects lie with, or '' to switch the function off. The client is checked: it is there and it is switched on. One statement writes it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$number				K-0001, or ''
		 *	@param		int				$now
		 *
		 *	@return 	string										'' when it is set; else client (no such client) or inactive
		 */
		public static function choose( array &$appData, string $number, int $now ): string {

			if( $number === '' ) {
				\Nino\Modules\Crm\Db::exec( $appData, 'DELETE FROM workshop_host' );

				return '';
			}

			$client = \Nino\Modules\Crm\Clients::byNumber( $appData, $number );

			if( $client === null )
				return 'client';

			if( $client['active'] !== true )
				return 'inactive';

			try {
				\Nino\Modules\Crm\Db::exec( $appData, 'INSERT INTO workshop_host ( id, client_id, since ) VALUES ( 1, :client, :now ) ON CONFLICT ( id ) DO UPDATE SET client_id = excluded.client_id, since = excluded.since', [ 'client' => (int) $client['id'], 'now' => $now ] );
			}
			catch( \PDOException $e ) {

				// The client was deleted between the look at it and the statement: the key of the file refuses a host that is not there
				if( \Nino\Modules\Crm\Clients::get( $appData, (int) $client['id'] ) === null )
					return 'client';

				throw $e;
			}

			return '';
		}

		/**
		 *	The setting for the screen of the settings
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											client (the number, '' for none), title, exists (always where a client is set: the key of the file holds it), active
		 */
		public static function setting( array &$appData ): array {

			$host = self::host( $appData );

			return [ 'client' => $host === null ? '' : $host['number'], 'title' => $host === null ? '' : $host['title'], 'exists' => $host !== null, 'active' => $host !== null && $host['active'] === true ];
		}

		/**
		 *	Whether the card of an event has something to say about a project: a client is set, or the event has one
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	bool
		 */
		public static function concerns( array &$appData, array $event ): bool {

			return $event['project'] !== null || \Nino\Modules\Crm\Db::row( $appData, 'SELECT 1 AS one FROM workshop_host WHERE id = 1' ) !== null;
		}

		/**
		 *	The title of the project of an event: the title and the day, as the invoice line writes the two (in the language the site is written in), as one line the CRM takes
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	string
		 */
		public static function title( array &$appData, array $event ): string {

			$day = $event['starts_at'] === null ? '' : Display::day( (string) $event['starts_at'], (string) $event['timezone'], \Nino\Locales::getNativeLocale( $appData ) );
			$title = Persons::plain( (string) $event['title'], 200 );

			return Persons::plain( $title. ( $title === '' || $day === '' ? '' : ', ' ). $day, 200 );
		}

		/**
		 *	The people who count for the project of an event: the confirmed sign-ups - and once the event is closed those of them who were ticked off
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *	@param		string|null	$as						The state to count for (closed or not): the state of the event where left out
		 *
		 *	@return 	array											wanted (the ids of the clients, each once, in the order of the sign-ups) and gone (how many people have no client)
		 */
		public static function people( array &$appData, array $event, ?string $as = null ): array {

			$where = 'event_id = :event AND state = \'confirmed\''. ( ( $as ?? $event['state'] ) === 'closed' ? ' AND attended_at IS NOT NULL' : '' );
			$rows = \Nino\Modules\Crm\Db::rows( $appData, 'SELECT client_id FROM workshop_registrations WHERE '. $where. ' ORDER BY id', [ 'event' => $event['id'] ] );
			$wanted = [];
			$gone = 0;

			foreach( $rows as $row ) {

				if( $row['client_id'] === null )
					$gone++;
				else
					$wanted[(int) $row['client_id']] = true;
			}

			return [ 'wanted' => array_keys( $wanted ), 'gone' => $gone ];
		}

		/**
		 *	The project of an event as the CRM has it, where it is the project of this event: the CRM has it and the line of its logbook names this event. Nothing is written here
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array|null								As Projects::get() has it, with client_id; null for an event without a project, one the CRM does not show, or one it was not made for
		 */
		public static function of( array &$appData, array $event ): ?array {

			if( $event['project'] === null )
				return null;

			$project = \Nino\Modules\Crm\Projects::get( $appData, (string) $event['project'] );

			if( $project === null || self::made( $appData, (string) $event['uid'], (string) $event['project'] ) === false )
				return null;

			$client = \Nino\Modules\Crm\Clients::byNumber( $appData, (string) $project['client'] );

			return $client === null ? null : $project + [ 'client_id' => (int) $client['id'] ];
		}

		/**
		 *	Whether the logbook of the CRM says this package made the project for the event
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *	@param		string		$project
		 *
		 *	@return 	bool
		 */
		private static function made( array &$appData, string $uid, string $project ): bool {

			foreach( \Nino\Modules\Crm\Logbook::find( $appData, \Nino\Modules\CrmWorkshops::KEY, self::KIND, [ 'ref' => $uid ], \Nino\Modules\Crm\Logbook::MOST ) as $entry )
				if( (string) $entry['project'] === $project )
					return true;

			return false;
		}

		/**
		 *	How the project of an event stands, for its card
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array											setting, project (id, title, link, client, client_title, client_active, files), differs (the setting names another client than the project lies with), can (whether "make the project" is offered), basis (confirmed or attended), cancelled, people, shares, ours, others, idle, no_account, to_add, to_remove, owner, gone, files (whether Files is on) and lost (the event names a project the CRM does not show)
		 */
		public static function standing( array &$appData, array $event ): array {

			$setting = self::setting( $appData );
			$project = self::of( $appData, $event );
			$filesOn = \Nino\Modules\Crm::featureOn( $appData, 'crm-files' ) === true && \Nino\Modules\Crm::featureOn( $appData, 'files' ) === true;
			$stand = [
				'setting'   => $setting,
				'project'   => null,
				'differs'   => false,
				'can'       => $project === null && $setting['client'] !== '' && $setting['active'] === true && in_array( $event['state'], self::STATES, true ) === true,
				'lost'      => $event['project'] !== null && $project === null,
				'basis'     => $event['state'] === 'closed' ? 'attended' : 'confirmed', 'cancelled' => $event['state'] === 'cancelled', 'files_on' => $filesOn,
				'people'    => 0, 'shares' => 0, 'ours' => 0, 'others' => 0, 'idle' => 0, 'no_account' => 0, 'to_add' => 0, 'to_remove' => 0, 'owner' => 0, 'gone' => 0,
			];

			$people = self::people( $appData, $event );
			$stand['people'] = count( $people['wanted'] );
			$stand['gone'] = $people['gone'];

			if( $project === null )
				return $stand;

			$client = \Nino\Modules\Crm\Clients::get( $appData, (int) $project['client_id'] );
			$folder = $filesOn === true && class_exists( '\\Nino\\Modules\\CrmFiles\\Folders' ) === true ? \Nino\Modules\CrmFiles\Folders::of( $appData, (string) $project['id'] ) : '';

			$stand['project'] = [
				'id' => (string) $project['id'], 'title' => (string) $project['title'], 'link' => '/crm#project-'. $project['id'], 'client' => (string) $project['client'],
				'client_title' => $client === null ? '' : (string) $client['title'], 'client_active' => $client !== null && $client['active'] === true, 'files' => $folder !== '',
			];
			$stand['differs'] = $setting['client'] !== '' && $setting['client'] !== (string) $project['client'];

			$shares = \Nino\Modules\Crm\Projects::sharesOf( $appData, (string) $project['id'] );
			$have = array_column( $shares, null, 'client_id' );
			$ours = array_filter( $shares, static fn( array $share ): bool => $share['source'] === \Nino\Modules\CrmWorkshops::KEY && $share['ref'] === $event['uid'] );

			foreach( $people['wanted'] as $id ) {

				if( $id === (int) $project['client_id'] )
					$stand['owner']++;
				else if( isset( $have[$id] ) === false )
					$stand['to_add']++;
			}

			$stand['to_remove'] = count( array_filter( $ours, static fn( array $share ): bool => in_array( $share['client_id'], $people['wanted'], true ) === false ) );
			$stand['shares'] = count( $shares );
			$stand['ours'] = count( $ours );
			$stand['others'] = count( $shares ) - count( $ours );
			$stand['idle'] = count( array_filter( $shares, static fn( array $share ): bool => $share['active'] === false ) );
			$stand['no_account'] = 0;

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true )
				foreach( $shares as $share )
					if( $share['active'] === true && self::access( $appData, (int) $share['client_id'] ) === false )
						$stand['no_account']++;

			return $stand;
		}

		/**
		 *	Whether a client has a way into the portal: an account that can sign in
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	bool
		 */
		private static function access( array &$appData, int $id ): bool {

			foreach( \Nino\Modules\CrmPortal\Accounts::accountsDetailed( $appData, $id ) as $account )
				if( in_array( $account['state'] ?? '', [ 'invited', 'signed' ], true ) === true )
					return true;

			return false;
		}

		/**
		 *	What closing the event does to the releases of its project: who keeps the project, who loses it and who is released to, counted for the people who are ticked off at this moment
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event
		 *
		 *	@return 	array|null								keep, lose and gain (counts); null for an event without a project or one that is closed already
		 */
		public static function closing( array &$appData, array $event ): ?array {

			$project = $event['state'] === 'closed' ? null : self::of( $appData, $event );

			if( $project === null )
				return null;

			$after = self::people( $appData, $event, 'closed' )['wanted'];
			$shares = \Nino\Modules\Crm\Projects::sharesOf( $appData, (string) $project['id'] );
			$ours = array_column( array_filter( $shares, static fn( array $share ): bool => $share['source'] === \Nino\Modules\CrmWorkshops::KEY && $share['ref'] === $event['uid'] ), 'client_id' );
			$have = array_column( $shares, 'client_id' );

			return [
				'keep' => count( array_filter( $ours, static fn( int $id ): bool => in_array( $id, $after, true ) === true ) ),
				'lose' => count( array_filter( $ours, static fn( int $id ): bool => in_array( $id, $after, true ) === false ) ),
				'gain' => count( array_filter( $after, static fn( int $id ): bool => $id !== (int) $project['client_id'] && in_array( $id, $have, true ) === false ) ),
			];
		}

		/**
		 *	Make the project of an event, once. Two presses at the same moment make one project: the second waits for the lock of the event and finds what the first made (the orders are in the description of the class)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *
		 *	@return 	array											status - made | adopted (a project left by a process that died was taken over) | exists (the event has a project) | off (no client is set) | state (not an event a project is made for) | unknown | client (the client is gone) | inactive | files (the account may not make the folder in Files) | refused (a listener of the CRM refused it: the folder of Files, say) | wiping (a run of the test phase is not finished) | type (the CRM has no projects) | write (the CRM could not write it) | busy | locks - and project (the id) where there is one
		 */
		public static function make( array &$appData, string $uid ): array {

			return Locks::held( $appData, self::LOCK, $uid, static function() use ( &$appData, $uid ): array {

				$event = Store::get( $appData, $uid );

				if( $event === null )
					return [ 'status' => 'unknown' ];

				if( $event['project'] !== null ) {

					if( self::of( $appData, $event ) !== null )
						return [ 'status' => 'exists', 'project' => (string) $event['project'] ];

					// A name the CRM cannot prove is the event's - the project was deleted there, the numbers began anew after the test phase and the number is another project's at this moment - is forgotten here, where the lock is held and one statement names what it expects
					\Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_events SET project = NULL WHERE uid = :uid AND project = :project', [ 'uid' => $uid, 'project' => $event['project'] ] );
				}

				$host = self::host( $appData );

				if( $host === null )
					return [ 'status' => 'off' ];

				if( in_array( $event['state'], self::STATES, true ) === false )
					return [ 'status' => 'state' ];

				// What a process that died after the project was made left: a project the logbook says was made for this event and that no event names
				foreach( \Nino\Modules\Crm\Logbook::find( $appData, \Nino\Modules\CrmWorkshops::KEY, self::KIND, [ 'ref' => $uid ], \Nino\Modules\Crm\Logbook::MOST ) as $entry ) {

					$id = (string) $entry['project'];

					if( $id === '' || \Nino\Modules\Crm\Db::row( $appData, 'SELECT 1 AS one FROM workshop_events WHERE project = :project', [ 'project' => $id ] ) !== null || \Nino\Modules\Crm\Projects::get( $appData, $id ) === null )
						continue;

					if( \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_events SET project = :project WHERE uid = :uid AND project IS NULL', [ 'project' => $id, 'uid' => $uid ] ) === 1 )
						return [ 'status' => 'adopted', 'project' => $id ];
				}

				if( $host['active'] === false )
					return [ 'status' => 'inactive' ];

				$title = self::title( $appData, $event );
				$packages = \Nino\Modules\Crm::featureOn( $appData, 'crm-files' ) === true && \Nino\Modules\Crm::featureOn( $appData, 'files' ) === true ? [ 'crm-files' => [ 'folder' => true ] ] : [];

				// The folder in Files is made for a person who may make it: the CRM takes the project back where it cannot be made, so the question is asked here and answered with its own word
				if( $packages !== [] && class_exists( '\\Nino\\Modules\\Files' ) === true && \Nino\Auth::checkPermission( $appData, \Nino\Modules\Files::MANAGE_PERM ) === false )
					return [ 'status' => 'files' ];

				$made = \Nino\Modules\Crm\Projects::add( $appData, (int) $host['id'], [ 'title' => $title, 'started' => $event['starts_at'] === null ? '' : substr( (string) $event['starts_at'], 0, 10 ), 'packages' => $packages ], [
					'source' => \Nino\Modules\CrmWorkshops::KEY, 'text' => sprintf( \Nino\Modules\Crm\Surface\Texts::word( $appData, 'workshops.logbook.project' ), $title === '' ? (string) $uid : $title ), 'ref' => $uid,
				] );

				if( is_string( $made ) === true )
					return [ 'status' => match( $made ) { 'client', 'inactive', 'refused', 'wiping', 'type' => $made, default => 'write' } ];

				$id = (string) $made['project']['id'];

				if( is_callable( $appData[self::HOLD_KEY] ?? null ) === true )
					$appData[self::HOLD_KEY]( $uid );

				// One statement that names what it expects: the event has no project. A row that is not written leaves the project and its line, found by the proof at the next press
				if( \Nino\Modules\Crm\Db::exec( $appData, 'UPDATE workshop_events SET project = :project WHERE uid = :uid AND project IS NULL', [ 'project' => $id, 'uid' => $uid ] ) === 0 )
					return [ 'status' => 'write' ];

				return [ 'status' => 'made', 'project' => $id ];
			} );
		}

		/**
		 *	Match the releases of the project of an event to the people who count: release it to the clients that lack it, take the release back from the clients this package released it to for this event and who do not count
		 *	any more. A release of another source or another event is not looked at, and a project this package did not make for this event is none of the event's. The steps of the CRM are one client at a time, each by its own answer
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *
		 *	@return 	array											status - done | none (the event has no project) | unknown | busy | locks - and added, removed, kept (clients that had the project already), owner (people whose client is the project's own), gone (people with no client), refused (releases the CRM refused)
		 */
		public static function match( array &$appData, string $uid ): array {

			$ran = Locks::held( $appData, self::LOCK, $uid, static function() use ( &$appData, $uid ): array {

				$event = Store::get( $appData, $uid );

				if( $event === null )
					return [ 'status' => 'unknown' ];

				$project = self::of( $appData, $event );

				if( $project === null )
					return [ 'status' => 'none' ];

				$people = self::people( $appData, $event );
				$wanted = $people['wanted'];
				$shares = \Nino\Modules\Crm\Projects::sharesOf( $appData, (string) $project['id'] );
				$have = array_column( $shares, null, 'client_id' );
				$done = [ 'status' => 'done', 'added' => 0, 'removed' => 0, 'kept' => 0, 'owner' => 0, 'gone' => $people['gone'], 'refused' => 0 ];

				foreach( $wanted as $id ) {

					if( $id === (int) $project['client_id'] ) {
						$done['owner']++;
						continue;
					}

					if( isset( $have[$id] ) === true ) {
						$done['kept']++;
						continue;
					}

					$shared = \Nino\Modules\Crm\Projects::share( $appData, (string) $project['id'], $id, [ 'source' => \Nino\Modules\CrmWorkshops::KEY, 'ref' => $uid ] );

					if( is_array( $shared ) === false )
						$done['refused']++;
					else if( $shared['created'] === true )
						$done['added']++;
					else
						$done['kept']++;
				}

				foreach( $shares as $share ) {

					if( $share['source'] !== \Nino\Modules\CrmWorkshops::KEY || $share['ref'] !== $uid || in_array( $share['client_id'], $wanted, true ) === true )
						continue;

					$taken = \Nino\Modules\Crm\Projects::unshare( $appData, (string) $project['id'], (int) $share['client_id'] );

					if( is_array( $taken ) === true && $taken['removed'] === true )
						$done['removed']++;
				}

				return $done;
			} );

			// Every answer has the counts, so that the page that reads them needs no case for the ones that were not done
			return $ran + [ 'added' => 0, 'removed' => 0, 'kept' => 0, 'owner' => 0, 'gone' => 0, 'refused' => 0 ];
		}
	}
}

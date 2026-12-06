<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Projects as Core;
	use Nino\Modules\CrmPortal\Fresh;
	use Nino\Modules\CrmPortal\Pages;
	use Nino\Modules\CrmPortal\Projects;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\Files;

	/**
	 *	Start		What the portal says of the files on its start page and in the list of its projects: the card of the files, the key figure of the new files, what is new since the visit before this one, the count beside each project and the reading all of them go through
	 *						(read()). Every figure comes from the files the signed-in member may list (Files::allowed(), listing): the folder of each project of the client, the projects released to it as well - what a guest of a project reads is what the rules of Access
	 *						let it read - and nothing of a project whose files something holds back or whose gate step is pending: the question is Files', and what it cannot answer is not counted. A file the member put there itself is no news to the member, and
	 *						a file whose bytes were removed is none to anybody; with no mark of a visit (the first one) the files of the last NEW_DAYS days are the new ones, as the card and the key figure count them, and the number of what is new since the visit
	 *						before this one is the one the point fresh says. Nothing is stored: each place that asks reads the files, so that what it says is what is true when the page is drawn.
	 *
	 *	@package						Dape/Nino
	 */
	class Start {

		/**	The key of the package's entries at the points of the portal, which is where the card finds what load() read	*/
		public const string KEY = 'files';

		/**	How far back files count as new where there is no visit to go by	*/
		public const int NEW_DAYS = 14;

		/**	The most projects the card of the files lists without the way to the list of the projects under it	*/
		public const int PROJECTS_BUTTON = 3;

		/**
		 *	The files of the projects of a client that the member signed in may list, for each project that has some
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	array											A list of project (the id), title, guest (whether it is released to the client and no project of its own), files (how many the member may list), last (the day of the newest, Y-m-d), new (how many came in the last NEW_DAYS days) and fresh (how many came after the visit before this one); the files of the member itself and the files whose bytes were removed are in files and in none of the others
	 *
	 *	@throws		\PDOException							The database is held by another process for longer than the core waits: nothing is known
	 */
		public static function read( array &$appData, array $client ): array {

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null )
				return [];

			// A page asks for it from the card, the key figure, the number of what is new, the place that number leads to and the count of the list: it is read once for the request, and a write of the core or a change of the projects drops it
			return (array) \Nino\Modules\Crm\Db::kept( $appData, 'projects', 'crm-files|start|'. (string) $member['id']. '|'. (string) ( $client['id'] ?? '' ), fn(): array => self::compute( $appData, $client, $member ) );
		}

		/**
		 *	read() for a member that is signed in: every file of every project of the client is asked of Files
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *
		 *	@return 	array											As read() has it
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits
		 */
		private static function compute( array &$appData, array $client, array $member ): array {

			$limit = time() - self::NEW_DAYS * 86400;
			$news = [];

			foreach( Projects::of( $appData, $client ) as $project ) {

				$id = (string) $project['id'];
				$folder = Folders::of( $appData, $id );

				if( $folder === '' )
					continue;

				$entry = [ 'project' => $id, 'title' => str_replace( "\0", '', (string) $project['title'] ), 'guest' => $project['guest'] === true, 'files' => 0, 'last' => '', 'new' => 0, 'fresh' => 0 ];

				foreach( Files::files( $appData, $folder ) as $file ) {

					if( Files::allowed( $appData, $file, false, true ) === false )
						continue;

					$created = (string) $file['created'];
					$entry['files']++;
					$entry['last'] = max( $entry['last'], substr( $created, 0, 10 ) );

					// What the member put there is not news to the member, and a file whose bytes are gone is none to anybody
					if( isset( $file['gone'] ) === true || ( ( $file['by']['kind'] ?? '' ) === 'member' && ( $file['by']['id'] ?? '' ) === $member['id'] ) )
						continue;

					$moment = strtotime( $created );
					$entry['new'] += $moment !== false && $moment > $limit ? 1 : 0;
					$entry['fresh'] += Fresh::isNew( $appData, $created ) === true ? 1 : 0;
				}

				if( $entry['files'] > 0 )
					$news[] = $entry;
			}

			return $news;
		}

		/**
		 *	The projects the card and the key figure count, each with the number they say: what is new since the visit before this one where there is one to go by, else what came in the last NEW_DAYS days; a project with none is left out
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$news					As read() has it
		 *
		 *	@return 	array											Each as read() has it, with number
		 */
		public static function shown( array &$appData, array $news ): array {

			$marked = Fresh::since( $appData ) !== null;
			$shown = [];

			foreach( $news as $entry ) {
				$number = $marked === true ? $entry['fresh'] : $entry['new'];

				if( $number > 0 )
					$shown[] = $entry + [ 'number' => $number ];
			}

			return $shown;
		}

		/**
		 *	What the package reads once for the start page (the point gather): the card and the key figure take it from the context
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	array											As read() has it
		 */
		public static function load( array &$appData, array $client, ?array $project ): array {

			return self::read( $appData, $client );
		}

		/**
		 *	The card of the files: a row for each project that has new files, the way to the projects under it where there are more than PROJECTS_BUTTON
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context			The context of the page, with what load() read in packages
		 *
		 *	@return 	string										'' where nothing is new
		 */
		public static function card( array &$appData, array &$context ): string {

			$shown = self::shown( $appData, self::news( $appData, $context ) );
			$rows = [];

			foreach( array_slice( $shown, 0, \Nino\Modules\CrmPortal\Start::ROWS ) as $entry ) {

				$address = Projects::address( $appData, $entry['project'] );

				if( $address === '' )
					continue;

				$rows[] = \Nino\Modules\CrmPortal\Start::row( $appData, [
					'title'			=> Core::named( $entry['project'], $entry['title'] ),
					'href'			=> $address,
					'meta'			=> '',
					'extra'			=> View::plain( $appData, '/feature/crm-files/card/new-'. ( $entry['number'] === 1 ? 'one' : 'many' ), [ '{count}' => (string) $entry['number'] ] ),
					'pill'			=> '',
					'important'	=> false,
					'new'				=> $entry['fresh'] > 0,
				] );
			}

			if( $rows === [] )
				return '';

			$more = count( $shown ) > self::PROJECTS_BUTTON && View::address( $appData, Pages::PROJECTS ) !== '' ? View::draw( $appData, 'start-projects', [ '[[href]]' => View::esc( View::address( $appData, Pages::PROJECTS ) ) ] ) : '';

			return View::draw( $appData, 'start-list', [ '[[rows]]' => implode( "\n\t\t\t\t", $rows ) ] ). $more;
		}

		/**
		 *	The key figure of the new files: how many, in how many projects, with the way to the list of the projects
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null								href, value and sub; null where nothing is new or the portal has no page for the projects
		 */
		public static function tile( array &$appData, array &$context ): ?array {

			$shown = self::shown( $appData, self::news( $appData, $context ) );
			$number = array_sum( array_column( $shown, 'number' ) );
			$href = View::address( $appData, Pages::PROJECTS );

			if( $number === 0 || $href === '' )
				return null;

			return [ 'href' => $href, 'value' => (string) $number, 'sub' => View::plain( $appData, '/feature/crm-files/tile/project-'. ( count( $shown ) === 1 ? 'one' : 'many' ), [ '{count}' => (string) count( $shown ) ] ) ];
		}

		/**
		 *	What came in since the visit before this one: the files that are new by the mark of that visit
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	int
		 */
		public static function fresh( array &$appData, array $client ): int {

			return Fresh::since( $appData ) === null ? 0 : array_sum( array_column( self::read( $appData, $client ), 'fresh' ) );
		}

		/**
		 *	Where what is new is: the page of the project that has it where there is one, else the list of the projects
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string										A path of the portal; '' for the start page
		 */
		public static function href( array &$appData, array $client ): string {

			$where = array_values( array_filter( self::read( $appData, $client ), static fn( array $entry ): bool => $entry['fresh'] > 0 ) );

			return count( $where ) === 1 ? Projects::address( $appData, $where[0]['project'] ) : View::address( $appData, Pages::PROJECTS );
		}

		/**
		 *	The count beside each project of the list: how many files the member may list in it and the day of the newest
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array											The id of the project => count and last
		 */
		public static function counts( array &$appData, array $client ): array {

			$counts = [];

			foreach( self::read( $appData, $client ) as $entry )
				$counts[$entry['project']] = [ 'count' => $entry['files'], 'last' => $entry['last'] ];

			return $counts;
		}

		/**
		 *	What the page was given to read (the point gather), or what this page has to read itself where it was not given any
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array
		 */
		private static function news( array &$appData, array &$context ): array {

			return is_array( $context['packages'][self::KEY] ?? null ) === true ? $context['packages'][self::KEY] : self::read( $appData, $context['client'] );
		}
	}
}

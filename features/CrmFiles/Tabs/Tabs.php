<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Format;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\Fragments;
	use Nino\Modules\CrmPortal\Fresh;
	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\Projects;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Tabs		The files on the page of a project of the portal, in three tabs: the preview (audio and video that are not final: the titles and, beside them, the player of the title that is open with its versions), the files (the final files, with the way
	 *						to take them all home as one ZIP, Finals) and the media (every other file). What is in them is what the member may list (Files::allowed(), listing; the rules of Access are asked through it): a file the member may not list is not
	 *						drawn and not counted, a file whose bytes were removed is drawn with a sentence that says so and no way to open it, and a file the member may list but not save has no link to save it, and a sentence that the download is not open. A tab is shown
	 *						where the member has a file of its kind. The file the address names (?file=) opens the tab its kind belongs to (claims()) and, in the preview, the player of its title. The player of a file is asked for by the page on its own where the script
	 *						is there (fragment(): GET /.crm/portal/fragment?key=files-player&project=&file=) and is the same markup the page draws; a package that plays what a browser does not - or plays it with more - answers the hook PLAYER, a listener of a feature
	 *						that is on, with two pieces of markup: html stands in the place of the audio or video element, and after stands under it in the pane, before the name of the file (a thread of comments, a form, a button). The two have a bound each
	 *						(PLAYER_BYTES, AFTER_BYTES), and the bound of one does not take the other away: an html over its bound is no answer of that listener, an after over its bound is left out and the html stands. The listener keeps what it draws
	 *						below the bounds itself - what it has to cut it cuts, and what the member must always find (a form, a button) it draws last. The member's files are read once for the page (read()); nothing is stored beyond the request.
	 *
	 *	@package						Dape/Nino
	 */
	class Tabs {

		/**	The hook a package that plays the files answers: file, project (the id), html, '' for the plain player, and after, '' for nothing under the player	*/
		public const string PLAYER = '/crm-files/player';

		/**	The key of the fragment of the player	*/
		public const string FRAGMENT = 'files-player';

		/**	The tabs and what each lists	*/
		public const array KINDS = [ 'preview', 'files', 'media' ];

		/**	Where the read of the page is kept for the length of the request	*/
		private const string READ = '/crm-files/portal/read';

		/**	The longest piece of markup a listener of the hook of the player may put in the place of the element	*/
		private const int PLAYER_BYTES = 65536;

		/**	The longest piece of markup a listener of the hook of the player may put under the player: what the pane of a title with a long thread of comments carries	*/
		public const int AFTER_BYTES = 2097152;

		/**
		 *	Which tab a file belongs to: the final files, the audio and video that are not final, the rest
		 *
		 *	@param		array 		$file					As Files has it
		 *
		 *	@return 	string										files, preview or media
		 */
		public static function kind( array $file ): string {

			return match( true ) {
				( $file['final'] ?? false ) === true => 'files',
				Access::medium( (string) ( $file['mime'] ?? '' ) ) === true => 'preview',
				default => 'media',
			};
		}

		/**
		 *	The files of a project the member signed in may list, sorted into the tabs. Read once for the request
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$project			As Projects::find() has it
		 *
		 *	@return 	array|null								folder, member, and the lists preview, files and media (the newest first); null where the project has no folder, no member is signed in or Files is off
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits: nothing is known
		 */
		public static function read( array &$appData, array $client, array $project ): ?array {

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null || \Nino\Modules\Crm::featureOn( $appData, 'files' ) === false )
				return null;

			$id = (string) $project['id'];
			$key = $client['number']. '|'. $member['id']. '|'. $id;

			// What the page asks four times over - the tab, its count, what is new, its content - is read once; the key names whose read it is
			if( ( $appData[self::READ]['key'] ?? null ) === $key )
				return $appData[self::READ]['read'];

			$folder = Folders::of( $appData, $id );
			$read = null;

			if( $folder !== '' ) {

				$read = [ 'folder' => $folder, 'member' => $member, 'preview' => [], 'files' => [], 'media' => [] ];

				foreach( Files::files( $appData, $folder ) as $file )
					if( Files::allowed( $appData, $file, false, true ) === true )
						$read[self::kind( $file )][] = $file;
			}

			$appData[self::READ] = [ 'key' => $key, 'read' => $read ];

			return $read;
		}

		/**
		 *	Whether a file is news to the member: it came after the visit before this one, its bytes are there and the member did not put it there itself
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		array 		$file
		 *
		 *	@return 	bool
		 */
		private static function isNew( array &$appData, array $member, array $file ): bool {

			if( isset( $file['gone'] ) === true || ( ( $file['by']['kind'] ?? '' ) === 'member' && ( $file['by']['id'] ?? '' ) === $member['id'] ) )
				return false;

			return Fresh::isNew( $appData, (string) $file['created'] );
		}

		/**
		 *	The files of a tab the member may list, as a count, as news or as a condition
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		string		$tab					preview, files or media
		 *
		 *	@return 	array											The files of the tab; the member is in 'member' of read()
		 */
		private static function listed( array &$appData, array $client, array $project, string $tab ): array {

			return self::read( $appData, $client, $project )[$tab] ?? [];
		}

		/**
		 *	How many files of a tab are on the server: the number beside the tab (a file whose bytes were removed has its row and is not counted)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		string		$tab
		 *
		 *	@return 	int
		 */
		private static function present( array &$appData, array $client, array $project, string $tab ): int {

			return count( array_filter( self::listed( $appData, $client, $project, $tab ), static fn( array $file ): bool => isset( $file['gone'] ) === false ) );
		}

		/**
		 *	How many files of a tab are new to the member
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		string		$tab
		 *
		 *	@return 	int
		 */
		private static function news( array &$appData, array $client, array $project, string $tab ): int {

			$member = self::read( $appData, $client, $project )['member'] ?? null;

			return $member === null ? 0 : count( array_filter( self::listed( $appData, $client, $project, $tab ), static fn( array $file ): bool => self::isNew( $appData, $member, $file ) === true ) );
		}

		/**
		 *	Whether the address names a file of a tab the member may list and the project has: the file the query says (?file=), a name of twelve hexadecimal characters
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$query
		 *	@param		array 		&$context			The context of the page: client and project
		 *	@param		string		$tab
		 *
		 *	@return 	bool
		 */
		private static function claims( array &$appData, array $query, array &$context, string $tab ): bool {

			$asked = $query['file'] ?? '';

			if( is_string( $asked ) === false || preg_match( Store::ID, $asked ) !== 1 || is_array( $context['project'] ?? null ) === false )
				return false;

			return in_array( $asked, array_column( self::listed( $appData, $context['client'], $context['project'], $tab ), 'id' ), true );
		}

		// What the three tabs ask of the package, one method each: the points of the portal take a method of the package and no argument that says which tab it is
		public static function whenPreview( array &$appData, array $client, array $project ): bool { return self::listed( $appData, $client, $project, 'preview' ) !== []; }
		public static function whenFiles( array &$appData, array $client, array $project ): bool { return self::listed( $appData, $client, $project, 'files' ) !== []; }
		public static function whenMedia( array &$appData, array $client, array $project ): bool { return self::listed( $appData, $client, $project, 'media' ) !== []; }
		public static function countPreview( array &$appData, array $client, array $project ): int { return self::present( $appData, $client, $project, 'preview' ); }
		public static function countFiles( array &$appData, array $client, array $project ): int { return self::present( $appData, $client, $project, 'files' ); }
		public static function countMedia( array &$appData, array $client, array $project ): int { return self::present( $appData, $client, $project, 'media' ); }
		public static function freshPreview( array &$appData, array $client, array $project ): int { return self::news( $appData, $client, $project, 'preview' ); }
		public static function freshFiles( array &$appData, array $client, array $project ): int { return self::news( $appData, $client, $project, 'files' ); }
		public static function freshMedia( array &$appData, array $client, array $project ): int { return self::news( $appData, $client, $project, 'media' ); }
		public static function claimsPreview( array &$appData, array $query, array &$context ): bool { return self::claims( $appData, $query, $context, 'preview' ); }
		public static function claimsFiles( array &$appData, array $query, array &$context ): bool { return self::claims( $appData, $query, $context, 'files' ); }
		public static function claimsMedia( array &$appData, array $query, array &$context ): bool { return self::claims( $appData, $query, $context, 'media' ); }
		public static function contentFiles( array &$appData, array $client, array $project, array &$context ): string { return self::rows( $appData, $client, $project, 'files' ); }
		public static function contentMedia( array &$appData, array $client, array $project, array &$context ): string { return self::rows( $appData, $client, $project, 'media' ); }

		/**
		 *	The tab of the preview: the titles and the player of the one that is open
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function contentPreview( array &$appData, array $client, array $project, array &$context ): string {

			$titles = Files::grouped( self::listed( $appData, $client, $project, 'preview' ) );

			if( $titles === [] )
				return '';

			$asked = self::named( $appData );
			$open = self::open( $titles, $asked );
			$id = (string) $project['id'];
			$member = self::read( $appData, $client, $project )['member'] ?? null;
			$items = '';

			foreach( $titles as $index => $title ) {

				$shown = self::shown( $title );
				$items .= View::draw( $appData, 'project-title', [
					'[[id]]'			=> View::esc( (string) $shown['id'] ),
					'[[href]]'		=> View::esc( Projects::address( $appData, $id, 'preview' ). '&file='. rawurlencode( (string) $shown['id'] ) ),
					'[[current]]'	=> $index === $open ? ' aria-current="true"' : '',
					'[[icon]]'		=> View::icon( $appData, Upload::icon( (string) $shown['mime'] ) ),
					'[[name]]'		=> View::esc( (string) $title['title'] ),
					'[[meta]]'		=> View::esc( Format::day( substr( (string) $shown['created'], 0, 10 ), \Nino\Locales::getCurrentLocale( $appData ) ) ),
					'[[new]]'			=> $member !== null && self::titleNew( $appData, $member, $title ) === true ? View::draw( $appData, 'upload-new', [], [], Upload::DIRECTORY ) : '',
				], [], Upload::DIRECTORY );
			}

			return View::draw( $appData, 'project-preview', [
				'[[fragment]]'	=> View::esc( Host::href( $appData, Fragments::ROUTE ) ),
				'[[project]]'		=> View::esc( $id ),
				'[[titles]]'		=> $items,
				'[[pane]]'			=> self::pane( $appData, $project, $titles, $open, $asked ),
			], [], Upload::DIRECTORY );
		}

		/**
		 *	The player of one file of the project, as the page asks for it on its own (the point fragment): the pane of the title the file is a version of
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$query				project (the id) and file (the id)
		 *
		 *	@return 	string|null								null for a project that is none of the client's and for a file that is no file of the preview the member may list
		 */
		public static function fragment( array &$appData, array $client, array $query ): ?string {

			$asked = $query['project'] ?? '';
			$project = is_string( $asked ) === true ? Projects::find( $appData, $client, $asked ) : null;
			$file = $query['file'] ?? '';

			if( $project === null || is_string( $file ) === false || preg_match( Store::ID, $file ) !== 1 )
				return null;

			$titles = Files::grouped( self::listed( $appData, $client, $project, 'preview' ) );
			$open = self::open( $titles, $file );

			return $open === null || self::shownFile( $titles[$open], $file ) === null ? null : self::pane( $appData, $project, $titles, $open, $file );
		}

		/**
		 *	The file the address names (?file=)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' for none and for what is no id of a file
		 */
		private static function named( array &$appData ): string {

			$asked = Chrome::query( $appData, 'file' );

			return preg_match( Store::ID, $asked ) === 1 ? $asked : '';
		}

		/**
		 *	The index of the title that is open: the one that has the file the address names, else the first
		 *
		 *	@param		array 		$titles				As Files::grouped() has them
		 *	@param		string		$asked				The id of a file; '' for none
		 *
		 *	@return 	int|null									null where there is no title
		 */
		private static function open( array $titles, string $asked ): ?int {

			foreach( $titles as $index => $title )
				if( $asked !== '' && self::shownFile( $title, $asked ) !== null )
					return $index;

			return $titles === [] ? null : 0;
		}

		/**
		 *	The version of a title that stands first in the list: the highest that is on the server, else the highest
		 *
		 *	@param		array 		$title
		 *
		 *	@return 	array
		 */
		private static function shown( array $title ): array {

			foreach( $title['versions'] as $file )
				if( isset( $file['gone'] ) === false )
					return $file;

			return $title['versions'][0];
		}

		/**
		 *	The version of a title with an id
		 *
		 *	@param		array 		$title
		 *	@param		string		$id
		 *
		 *	@return 	array|null
		 */
		private static function shownFile( array $title, string $id ): ?array {

			foreach( $title['versions'] as $file )
				if( $file['id'] === $id )
					return $file;

			return null;
		}

		/**
		 *	Whether a version of a title is new to the member
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		array 		$title
		 *
		 *	@return 	bool
		 */
		private static function titleNew( array &$appData, array $member, array $title ): bool {

			foreach( $title['versions'] as $file )
				if( self::isNew( $appData, $member, $file ) === true )
					return true;

			return false;
		}

		/**
		 *	The pane of a title: the version that is open - the one the address names, else the one that stands first - with its player, the way to save it where the member may, and the versions
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project
		 *	@param		array 		$titles				As Files::grouped() has them
		 *	@param		int|null	$open					The index of the title
		 *	@param		string		$asked				The id of the file the address names; '' for none
		 *
		 *	@return 	string
		 */
		private static function pane( array &$appData, array $project, array $titles, ?int $open, string $asked ): string {

			if( $open === null )
				return '';

			$title = $titles[$open];
			$file = self::shownFile( $title, $asked ) ?? self::shown( $title );
			$id = (string) $project['id'];
			$url = Files::url( $appData, (string) $file['id'] );
			$gone = isset( $file['gone'] ) === true;
			$play = $gone === false && $url !== '' && Files::allowed( $appData, $file ) === true;
			$save = $play === true && Files::allowed( $appData, $file, true ) === true;
			$played = $play === true ? self::player( $appData, $project, $file, $url ) : [ '', '' ];
			$versions = '';

			foreach( $title['versions'] as $version ) {

				$versions .= View::draw( $appData, 'project-version', [
					'[[id]]'				=> View::esc( (string) $version['id'] ),
					'[[href]]'			=> View::esc( Projects::address( $appData, $id, 'preview' ). '&file='. rawurlencode( (string) $version['id'] ) ),
					'[[current]]'		=> $version['id'] === $file['id'] ? ' aria-current="true"' : '',
					'[[label]]'			=> View::esc( (string) $version['name'] ),
					'[[date]]'			=> View::esc( Format::day( substr( (string) $version['created'], 0, 10 ), \Nino\Locales::getCurrentLocale( $appData ) ) ),
					'[[created]]'		=> View::esc( (string) $version['created'] ),
					'[[gone]]'			=> isset( $version['gone'] ) === true ? View::draw( $appData, 'project-version-gone', [], [], Upload::DIRECTORY ) : '',
				], [], Upload::DIRECTORY );
			}

			return View::draw( $appData, 'project-pane', [
				'[[title]]'			=> View::esc( (string) $title['title'] ),
				'[[name]]'			=> View::esc( (string) $file['name'] ),
				'[[player]]'		=> $play === true ? $played[0] : View::draw( $appData, 'project-pane-note', [ '[[text]]' => View::text( $appData, '/feature/crm-files/'. ( $gone === true ? 'upload/gone' : 'project/unplayable' ) ) ], [], Upload::DIRECTORY ),
				'[[after]]'			=> $played[1],
				'[[download]]'	=> $save === true ? View::draw( $appData, 'upload-download', [ '[[url]]' => View::esc( $url ), '[[label]]' => View::esc( (string) $file['name'] ) ], [], Upload::DIRECTORY ) : '',
				'[[locked]]'		=> $play === true && $save === false ? View::draw( $appData, 'project-pane-note', [ '[[text]]' => View::text( $appData, '/feature/crm-files/project/locked-one' ) ], [], Upload::DIRECTORY ) : '',
				'[[versions]]'	=> $versions,
			], [], Upload::DIRECTORY );
		}

		/**
		 *	The player of a file: what a package that plays it says, else the audio or video element of the browser with the route of Files as its source, and what the package puts under it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project
		 *	@param		array 		$file
		 *	@param		string		$url
		 *
		 *	@return 	array											[ the markup of the player, the markup under it ('' for none) ]
		 */
		private static function player( array &$appData, array $project, array $file, string $url ): array {

			$listeners = \Nino\Callbacks::registered( $appData, self::PLAYER );
			$html = '';
			$after = '';

			foreach( \Nino\Modules\Crm\Api::asked( $appData, self::PLAYER, [ 'file' => $file, 'project' => (string) $project['id'], 'html' => '', 'after' => '' ] ) as $at => $answer )
				if( is_array( $answer ) === true && Held::owner( $appData, $listeners[$at] ?? null ) !== '' && is_string( $answer['html'] ?? null ) === true && strlen( $answer['html'] ) <= self::PLAYER_BYTES ) {
					$html = $answer['html'];

					// The two pieces have a bound each: an after over its bound is none, and the html of the same answer stands
					$after = is_string( $answer['after'] ?? null ) === true && strlen( $answer['after'] ) <= self::AFTER_BYTES ? $answer['after'] : '';
				}

			return [ $html !== '' ? $html : View::draw( $appData, 'project-'. ( str_starts_with( (string) $file['mime'], 'video/' ) === true ? 'video' : 'audio' ), [ '[[url]]' => View::esc( $url ), '[[label]]' => View::esc( (string) $file['name'] ) ], [], Upload::DIRECTORY ), $after ];
		}

		/**
		 *	The rows of the final files or of the media: the way to take the final files home where there is one, a sentence where the download is closed, and a row for each file
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		string		$tab					files or media
		 *
		 *	@return 	string
		 */
		private static function rows( array &$appData, array $client, array $project, string $tab ): string {

			$read = self::read( $appData, $client, $project );
			$files = $read[$tab] ?? [];

			if( $files === [] )
				return '';

			$words = [];

			foreach( [ 'b' => 'byte', 'kb' => 'kilobyte', 'mb' => 'megabyte', 'gb' => 'gigabyte', 'separator' => 'separator' ] as $key => $name )
				$words[$key] = (string) \Nino\Html::resolveTextfill( $appData, '/feature/files/unit/'. $name );

			$asked = self::named( $appData );
			$rows = '';
			$locked = Release::on( $appData, (string) $project['id'] ) === false;

			foreach( $files as $file )
				$rows .= self::row( $appData, $read['member'], $file, $words, $asked );

			$all = $tab === 'files' && Finals::offered( $appData, $client, $project ) === true ? View::draw( $appData, 'project-all', [ '[[href]]' => View::esc( Host::href( $appData, Finals::ROUTE. '?project='. rawurlencode( (string) $project['id'] ) ) ), '[[icon]]' => View::icon( $appData, 'download' ) ], [], Upload::DIRECTORY ) : '';

			return View::draw( $appData, 'project-files', [
				'[[locked]]'	=> $locked === true ? View::draw( $appData, 'project-pane-note', [ '[[text]]' => View::text( $appData, '/feature/crm-files/project/locked' ) ], [], Upload::DIRECTORY ) : '',
				'[[all]]'			=> $all,
				'[[list]]'		=> View::draw( $appData, 'upload-list', [ '[[rows]]' => $rows ], [], Upload::DIRECTORY ),
			], [], Upload::DIRECTORY );
		}

		/**
		 *	One row of a list: the icon of the kind, the name, the size and the day, the way to show the file where a browser does, and the way to save it where the member may
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		array 		$file
		 *	@param		array 		$words				The words of a size, as Files writes them
		 *	@param		string		$asked				The id of the file the address names; '' for none
		 *
		 *	@return 	string
		 */
		private static function row( array &$appData, array $member, array $file, array $words, string $asked ): string {

			$url = Files::url( $appData, (string) $file['id'] );

			if( $url === '' )
				return '';

			$name = View::esc( (string) $file['name'] );
			$created = (string) $file['created'];
			$tokens = [
				'[[id]]'				=> View::esc( (string) $file['id'] ),
				'[[icon]]'			=> View::icon( $appData, Upload::icon( (string) $file['mime'] ) ),
				'[[name]]'			=> $name,
				'[[size]]'			=> View::esc( Store::size( (int) $file['size'], $words ) ),
				'[[created]]'		=> View::esc( $created ),
				'[[date]]'			=> View::esc( Format::day( substr( $created, 0, 10 ), \Nino\Locales::getCurrentLocale( $appData ) ) ),
				'[[current]]'		=> $asked !== '' && $asked === (string) $file['id'] ? ' aria-current="true"' : '',
			];

			if( isset( $file['gone'] ) === true )
				return View::draw( $appData, 'upload-row-gone', $tokens, [], Upload::DIRECTORY );

			return View::draw( $appData, 'upload-row', $tokens + [
				'[[new]]'				=> self::isNew( $appData, $member, $file ) === true ? View::draw( $appData, 'upload-new', [], [], Upload::DIRECTORY ) : '',
				'[[view]]'			=> Store::inline( (string) $file['mime'] ) === true && Files::allowed( $appData, $file ) === true ? View::draw( $appData, 'upload-view', [ '[[url]]' => View::esc( $url ), '[[label]]' => $name ], [], Upload::DIRECTORY ) : '',
				'[[download]]'	=> Files::allowed( $appData, $file, true ) === true ? View::draw( $appData, 'upload-download', [ '[[url]]' => View::esc( $url ), '[[label]]' => $name ], [], Upload::DIRECTORY ) : '',
			], [], Upload::DIRECTORY );
		}
	}
}

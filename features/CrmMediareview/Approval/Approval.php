<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Logbook;
	use Nino\Modules\Crm\Projects;
	use Nino\Modules\Crm\Records;
	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Approval		A customer accepts a version of a title: the evidence that it did is a record of the core (Records, kind approval, purpose title) that is about a file (thing file, the id of the version) and keeps what the page showed - a text of JSON with the project,
	 *									the title, the version with its id, name and SHA-256, and the note the customer wrote - beside the account, the time, the address and the browser. A TITLE is the versions of one name in one folder (Files::grouped()); a later version of a
	 *									title that was approved can be approved as well, an older one cannot, and the newest approval of a title is the one a list shows. Whether the project is done stays the owner's step: the approval only says what the customer accepted.
	 *
	 *									WHAT AN APPROVAL IS FOR. An approved version takes no comment (Comments::closed(), crm_mediareview_closed), keeps the file from being deleted, moved, renamed or written over (Protect: the hook '/crm-files/held', code
	 *									crm_mediareview_approved) and keeps its project from being deleted or given to another client (the hold crm_project_approved). The bytes of an approved file can still be removed from the server: the evidence names the SHA-256 of the
	 *									version and stays. Nothing of this is there without this package: it is the package that enters the kind, listens to the hook and holds the project, and where it is switched off or gone nobody keeps an approved file from being
	 *									deleted (the records stay, and the core refuses to delete the project they name).
	 *
	 *									THE ORDERS that can meet. An approval is written under TWO locks, taken in the order that every other way through Files and the database has: the lock of the index of Files, then the write lock of the database. Files asks the
	 *									hook '/crm-files/held' INSIDE the write of its index, under that lock, and reads the approvals then; an approval that is written while the index is not locked could be written after that question and before the change, and
	 *									name a file that is gone or moved - so approve() takes the lock of the index first (\Nino\Filesystem::mutate() of it, which writes nothing), asks every question about the file and the project there, and commits the record before it
	 *									lets go. Of an approval and a change of the file one comes first: either the approval is committed when Files asks, and the change is refused (409 crm_mediareview_approved), or the change is done when the approval looks at the file,
	 *									and it finds the file gone, moved, renamed or written over (the file route answers 404, or the state invalid or changed). The deletion of a client and the test phase take the write lock of the database: where the client is gone when
	 *									the record is written, Records refuses it ('client'); where the record is written first, the deletion deletes it with the client (it deletes every record of the client). The project is looked at inside the write lock, but
	 *									the project is an element file with a lock of its own that is not held: a project that is deleted in the instant between the question and the commit is deleted with a record that names it - the record stays and names a project that is gone, and holding() lets
	 *									the file go (a project that is not there holds nothing); the folder of it stays with the file until the file is deleted (Folders::callbackRemoved() deletes only an empty folder).
	 *
	 *	@package						Dape/Nino
	 */
	class Approval {

		/**	The kind of the record, what it is about, its purpose and the kind of entry of the logbook it writes	*/
		public const string KIND = 'approval';
		public const string THING = 'file';
		public const string PURPOSE = 'title';
		public const string LOG = 'approved';

		/**	The longest note a customer may write, in characters	*/
		public const int NOTE = 500;

		/**	How many days an approval stays among the needs of the first screen	*/
		public const int DAYS = 30;

		/**
		 *	Enter the kind of the records the package writes and the kind of the logbook entry that goes with it: the entry is written with the record, in its transaction, and the source of the entry is the package
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether both were taken
		 */
		public static function register( array &$appData ): bool {

			$package = [ 'package' => \Nino\Modules\CrmMediareview::KEY ];
			$logged = Logbook::addKinds( $appData, [ self::LOG ], $package );

			return Records::addKind( $appData, $package + [ 'kind' => self::KIND, 'thing' => self::THING, 'purposes' => [ self::PURPOSE ], 'logbook' => self::LOG, 'owner' => [ self::class, 'clientOf' ], 'label' => [ self::class, 'label' ] ] ) === true && $logged === true;
		}

		/**
		 *	The client that holds a file, as the core asks it before it keeps a record about the file: a record of a file of another client is refused. A file that lies in no folder of a client is nobody's
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The id of a file
		 *
		 *	@return 	int|null									The id of the client; null for a file that is none of a client's
		 */
		public static function clientOf( array &$appData, string $id ): ?int {

			$found = preg_match( Store::ID, $id ) === 1 ? Scope::fileOf( $appData, $id ) : null;

			return $found === null ? null : (int) $found[2]['id'];
		}

		/**
		 *	The file in a few words for the entry of the logbook
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id
		 *
		 *	@return 	string										The name; '' for a file that is none
		 */
		public static function label( array &$appData, string $id ): string {

			$file = preg_match( Store::ID, $id ) === 1 ? Files::file( $appData, $id ) : null;

			return $file === null ? '' : (string) $file['name'];
		}

		/**
		 *	The note a customer wrote, as it is kept: line breaks as \n, trimmed, and no control character but the line break and the tab, and no invisible mark of direction
		 *
		 *	@param		mixed			$posted
		 *
		 *	@return 	string|null								The note, '' for none; null for one that is no text, no UTF-8 or longer than NOTE characters
		 */
		public static function reason( mixed $posted ): ?string {

			if( $posted === null )
				return '';

			if( is_string( $posted ) === false || mb_check_encoding( $posted, 'UTF-8' ) === false )
				return null;

			$text = trim( (string) preg_replace( '/[^\P{Cc}\n\t]|[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', str_replace( [ "\r\n", "\r" ], "\n", $posted ) ) );

			return mb_strlen( $text, 'UTF-8' ) > self::NOTE ? null : $text;
		}

		/**
		 *	What the approval of a version shows: the JSON of the project, the title, the version with the id, the name and the SHA-256 of its file, and the note. The same version gives the same text for the same note, so that the form can
		 *	carry the hash of what it showed (with an empty note) and the post be compared with it
		 *
		 *	@param		array 		$project			id and title
		 *	@param		array 		$file					As Files::file() has it, with its id
		 *	@param		string		$note					As reason() has it
		 *
		 *	@return 	string										JSON
		 */
		public static function shown( array $project, array $file, string $note ): string {

			$read = Files::version( (string) $file['name'] );

			return (string) json_encode( [
				'project' => [ 'id' => (string) $project['id'], 'title' => (string) $project['title'] ],
				'title'   => $read['title'],
				'file'    => [ 'id' => (string) $file['id'], 'version' => $read['version'], 'name' => (string) $file['name'], 'sha256' => (string) $file['sha256'] ],
				'note'    => $note,
			], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR );
		}

		/**
		 *	The hash the form of a version carries: what the page shows, with an empty note
		 *
		 *	@param		array 		$project			id and title
		 *	@param		array 		$file					As Files::file() has it, with its id
		 *
		 *	@return 	string										64 hexadecimal characters
		 */
		public static function hash( array $project, array $file ): string {

			return Records::hash( self::shown( $project, $file, '' ) );
		}

		/**
		 *	The approvals of the versions of a project, the newest first
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$project			The id of the project
		 *
		 *	@return 	array											As shape() has them
		 */
		public static function ofProject( array &$appData, string $project ): array {

			return array_values( array_map( [ self::class, 'shape' ], array_filter( Records::ofProject( $appData, $project ), static fn( array $record ): bool => $record['kind'] === self::KIND && $record['purpose'] === self::PURPOSE ) ) );
		}

		/**
		 *	The approvals of every project, in one read, the newest first within a project
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											project id => the approvals as shape() has them; a project without one is not in it
		 */
		public static function all( array &$appData ): array {

			$by = [];

			foreach( Records::ofClients( $appData, array_column( Clients::list( $appData ), 'id' ), self::KIND ) as $records )
				foreach( $records as $record )
					if( $record['purpose'] === self::PURPOSE && $record['project'] !== '' )
						$by[(string) $record['project']][] = self::shape( $record );

			foreach( $by as $project => $list )
				usort( $by[$project], static fn( array $a, array $b ): int => $b['id'] <=> $a['id'] );

			return $by;
		}

		/**
		 *	The approvals of the files, by file: an approval is of one version, and a version can have been approved once
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$files				The ids of files
		 *
		 *	@return 	array											file id => the newest approval of it as shape() has it; a file that was not approved is not in it
		 */
		public static function ofFiles( array &$appData, array $files ): array {

			$found = [];

			foreach( Records::forThings( $appData, self::THING, array_values( array_filter( $files, 'is_string' ) ) ) as $record )
				if( $record['kind'] === self::KIND && isset( $found[(string) $record['thing_id']] ) === false )
					$found[(string) $record['thing_id']] = self::shape( $record );

			return $found;
		}

		/**
		 *	Whether a version was approved: any approval that names the file
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file					The id of the file
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							The database cannot be read: nobody knows, and the caller does not take it for a no
		 */
		public static function approved( array &$appData, string $file ): bool {

			return Records::forThing( $appData, self::THING, $file, self::KIND ) !== [];
		}

		/**
		 *	Whether an approval keeps a file as it is: an approval names the file AND the project it was given in, and a project that is gone keeps nothing - the deletion of a project that is made between the question of the core and
		 *	the writing of its file (the window the class says) must not leave a file that nobody can free for ever. An approval with no project, and a project that cannot be told (Projects::exists() throws where the type of the projects cannot be read),
		 *	hold the file: what cannot be judged is not given
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file					The id of the file
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							The database cannot be read
		 *	@throws		\RuntimeException					Nobody knows which projects there are
		 */
		public static function holding( array &$appData, string $file ): bool {

			foreach( Records::forThing( $appData, self::THING, $file, self::KIND ) as $record )
				if( (string) $record['project'] === '' || Projects::exists( $appData, (string) $record['project'] ) === true )
					return true;

			return false;
		}

		/**
		 *	The newest approval of a title: of any of its versions
		 *
		 *	@param		array 		$approvals		As ofProject() has them
		 *	@param		array 		$title				As Files::grouped() has it
		 *
		 *	@return 	array|null
		 */
		public static function ofTitle( array $approvals, array $title ): ?array {

			$ids = array_column( $title['versions'], 'id' );

			foreach( $approvals as $record )
				if( in_array( $record['file'], $ids, true ) === true )
					return $record;

			return null;
		}

		/**
		 *	The approval of one version
		 *
		 *	@param		array 		$approvals		As ofProject() has them
		 *	@param		string		$file					The id of the file
		 *
		 *	@return 	array|null
		 */
		public static function ofFile( array $approvals, string $file ): ?array {

			foreach( $approvals as $record )
				if( $record['file'] === $file )
					return $record;

			return null;
		}

		/**
		 *	The titles of a list of files whose newest version on the server has no approval: the ones that wait for the customer
		 *
		 *	@param		array 		$titles				As Files::grouped() has them, of the files a customer may approve
		 *	@param		array 		$approvals		As ofProject() has them
		 *
		 *	@return 	int
		 */
		public static function waiting( array $titles, array $approvals ): int {

			$open = 0;

			foreach( $titles as $title ) {

				$newest = null;

				foreach( $title['versions'] as $version )
					if( isset( $version['gone'] ) === false ) {
						$newest = $version;

						break;
					}

				if( $newest !== null && self::ofFile( $approvals, (string) $newest['id'] ) === null )
					$open++;
			}

			return $open;
		}

		/**
		 *	The files of a folder a customer can approve a version of: the audio and video files that are visible, are no final files and have their bytes on the server, as the titles Files::grouped() makes of them
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$folder				The id of the folder
		 *
		 *	@return 	array											A list of titles
		 */
		public static function titles( array &$appData, string $folder ): array {

			return Files::grouped( array_values( array_filter( Store::files( $appData, $folder ), static fn( array $file ): bool => ( $file['visible'] ?? false ) === true && ( $file['final'] ?? false ) === false && isset( $file['gone'] ) === false && Access::medium( (string) $file['mime'] ) === true ) ) );
		}

		/**
		 *	How many titles of a project the customer approved and how many are open
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$folder				The id of the folder of the project; '' for none
		 *	@param		array 		$approvals		As ofProject() has them
		 *
		 *	@return 	array											approved and open
		 */
		public static function count( array &$appData, string $folder, array $approvals ): array {

			$done = 0;
			$open = 0;

			foreach( $folder === '' ? [] : self::titles( $appData, $folder ) as $title ) {
				if( self::ofTitle( $approvals, $title ) !== null )
					$done++;
				else
					$open++;
			}

			return [ 'approved' => $done, 'open' => $open ];
		}

		/**
		 *	Whether a version of the title of the file that is higher than the file was approved: the title is read from the names the files have at the time of the question, so a file that was renamed counts under its new name, and a version without a number is the lowest
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$file					As Files::file() has it
		 *	@param		array 		$approvals		As ofProject() has them
		 *
		 *	@return 	bool
		 */
		private static function older( array &$appData, array $file, array $approvals ): bool {

			$name = Files::version( (string) $file['name'] );
			$mine = (int) ( $name['number'] ?? 0 );

			foreach( $approvals as $record ) {

				$kept = Files::file( $appData, (string) $record['file'] );

				if( $kept === null || $kept['folder'] !== $file['folder'] || $kept['ext'] !== $file['ext'] )
					continue;

				$other = Files::version( (string) $kept['name'] );

				if( $other['title'] === $name['title'] && (int) ( $other['number'] ?? 0 ) > $mine )
					return true;
			}

			return false;
		}

		/**
		 *	Whether a customer may approve a version at the time of the question: the project is open, nothing holds the files of the project back from the client (the offer that waits for the order), and the file is an audio or video file that is no final file, is on the
		 *	server, was not approved and is no older than a version of its title that was
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$project			As Projects::get() has it
		 *	@param		array 		$file					As Files::file() has it
		 *	@param		array 		$approvals		As ofProject() has them
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							The database cannot be read
		 */
		public static function open( array &$appData, array $client, array $project, array $file, array $approvals ): bool {

			return $project['done'] === false && Access::withheld( $appData, (string) $project['id'], (int) $client['id'] ) === false && Access::medium( (string) $file['mime'] ) === true
				&& ( $file['final'] ?? false ) === false && isset( $file['gone'] ) === false && Files::path( $appData, (string) $file['id'] ) !== null
				&& self::ofFile( $approvals, (string) $file['id'] ) === null && self::older( $appData, $file, $approvals ) === false;
		}

		/**
		 *	Approve a version for a customer: every question about the file and the project is asked under the lock of the index of Files, and the record is committed before the lock is let go (see the class). The questions, in this order, and what each refusal is:
		 *	the file is a file of the client's folders that the member may see, with an id of the form of an id (file); the member is a member of the group of the folder and no guest (guest); the file is audio or video (invalid); the project is the project of
		 *	that folder for that client, is there, is not done, and nothing holds its files back (invalid); the file is no final file, is on the server, was not approved and no later version of its title was (invalid); what the form showed is what the file
		 *	is (changed); the note is a text of at most NOTE characters (note). Then the record is written, with the entry of the logbook, in one transaction in which the run of the test phase that is not finished (wiping) and a project that is gone
		 *	(unknown) are asked once more, and where the core refuses the record - the client is gone - the answer is file
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member				The account: id, email, name and group
		 *	@param		array 		$client				The client of the account, as Clients::get() has it
		 *	@param		string		$id						The id of the file as posted
		 *	@param		string		$posted				The id of the project as posted
		 *	@param		string		$hash					What the form showed, as hash() has it
		 *	@param		mixed			$note					As posted
		 *	@param		array 		$source				ip and agent, see Records::source()
		 *
		 *	@return 	array											state: approved, or one of file, guest, invalid, changed, note, index (the lock of the index could not be had); and, as far as it was known when the question was refused, file (the entry), folder, project (the id) and, for approved, record
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits, or cannot be read: nothing was written
		 */
		public static function approve( array &$appData, array $member, array $client, string $id, string $posted, string $hash, mixed $note, array $source ): array {

			// Asked once before the lock is taken, so that a post that cannot succeed - a stranger's, a file nobody has - does not make the writers of Files wait
			$known = self::ask( $appData, $member, $client, $id, $posted, $hash, $note );

			if( $known['state'] !== 'approved' )
				return $known;

			$answer = [ 'state' => 'index' ] + $known;
			$ran = false;

			\Nino\Filesystem::mutate( $appData, Store::INDEX, static function( mixed $state ) use ( &$appData, $member, $client, $id, $posted, $hash, $note, $source, &$answer, &$ran ): ?array {

				$ran = true;
				$asked = self::ask( $appData, $member, $client, $id, $posted, $hash, $note );

				if( $asked['state'] !== 'approved' ) {
					$answer = $asked;

					return null;
				}

				$answer = Db::transaction( $appData, static function() use ( &$appData, $member, $client, $asked, $source ): array {

					$project = $asked['project'];

					// The run of the test phase that is not finished, and a project that is gone: asked under the write lock, so that the answer is true of the moment the record is written
					if( Scope::blocked( $appData, $project ) !== null )
						return [ 'state' => 'invalid' ] + $asked;

					$approvals = self::ofProject( $appData, $project );
					$entry = $asked['file'];
					$of = Scope::get( $appData, $project );

					if( $of === null || self::open( $appData, $client, $of, $entry, $approvals ) === false )
						return [ 'state' => 'invalid' ] + $asked;

					$record = Records::add( $appData, [
						'kind' => self::KIND, 'origin' => \Nino\Modules\CrmMediareview::KEY, 'source' => \Nino\Modules\CrmMediareview::KEY, 'client_id' => (int) $client['id'], 'member' => [ 'id' => (string) $member['id'], 'email' => (string) $member['email'], 'name' => (string) $member['name'] ],
						'shown' => self::shown( $of, $entry, (string) $asked['note'] ), 'thing' => self::THING, 'thing_id' => (string) $entry['id'], 'project' => $project, 'purpose' => self::PURPOSE,
						'ip' => (string) ( $source['ip'] ?? '' ), 'agent' => (string) ( $source['agent'] ?? '' ),
					] );

					// The client was deleted, or the file is no file of its folders any more: the answer of a file that is none. Anything else the core refuses is a record that cannot be kept
					if( is_string( $record ) === true )
						return [ 'state' => $record === 'client' || $record === 'thing' ? 'file' : 'invalid' ] + $asked;

					return [ 'state' => 'approved', 'record' => self::shape( $record ) ] + $asked;
				} );

				return null;
			}, [] );

			return $ran === true ? $answer : [ 'state' => 'index' ] + $known;
		}

		/**
		 *	The questions of approve(), in their order
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		array 		$client
		 *	@param		string		$id
		 *	@param		string		$posted
		 *	@param		string		$hash
		 *	@param		mixed			$note
		 *
		 *	@return 	array											state (approved where nothing refuses it), file, folder, project and note
		 */
		private static function ask( array &$appData, array $member, array $client, string $id, string $posted, string $hash, mixed $note ): array {

			$none = [ 'state' => 'file', 'file' => null, 'folder' => null, 'project' => '', 'note' => '' ];
			$entry = preg_match( Store::ID, $id ) === 1 ? Files::file( $appData, $id ) : null;
			$found = $entry === null || Files::allowed( $appData, $entry ) === false ? null : Scope::fileOf( $appData, $id );

			if( $found === null )
				return $none;

			[ $entry, $folder ] = $found;
			$known = [ 'file' => $entry, 'folder' => $folder, 'project' => '', 'note' => '' ] + $none;

			// The member of the question is a member of the group of the folder: a guest of a released project reads and does not approve
			$own = Clients::ofGroup( $appData, (string) $member['group'] );

			if( $own === null || (int) $own['id'] !== (int) $client['id'] || Access::reach( $appData, $own, (string) $folder['id'] )['as'] !== 'own' )
				return [ 'state' => 'guest' ] + $known;

			$project = '';

			foreach( Folders::projectsOf( $appData, (string) $folder['id'] ) as $named )
				if( ( $named['client'] ?? null ) === $client['number'] && (string) $named['id'] === $posted )
					$project = $posted;

			if( $project === '' || Access::medium( (string) $entry['mime'] ) === false )
				return [ 'state' => 'invalid' ] + $known;

			$known['project'] = $project;
			$of = Scope::get( $appData, $project );

			if( $of === null || self::open( $appData, $client, $of, $entry, self::ofProject( $appData, $project ) ) === false )
				return [ 'state' => 'invalid' ] + $known;

			// What the customer read is what is kept: the form carries the hash of the version as the page showed it, and a file that was replaced, renamed or moved meanwhile is not approved by a click on the old page
			if( hash_equals( self::hash( $of, $entry ), $hash ) === false )
				return [ 'state' => 'changed' ] + $known;

			$kept = self::reason( $note );

			if( $kept === null )
				return [ 'state' => 'note' ] + $known;

			return [ 'state' => 'approved', 'note' => $kept ] + $known;
		}

		/**
		 *	An approval as the surface and the pages have it: the record without the address and the browser, with what the record shows read out of it
		 *
		 *	@param		array 		$record				As Records has it
		 *
		 *	@return 	array											id, file (the id of the version), project, title, version, name, sha256 (of the file), note, at, member (id, email, name), client_id
		 */
		public static function shape( array $record ): array {

			$shown = json_decode( (string) $record['shown'], true );
			$shown = is_array( $shown ) === true ? $shown : [];
			$file = is_array( $shown['file'] ?? null ) === true ? $shown['file'] : [];
			$text = static fn( mixed $value ): string => is_string( $value ) === true ? $value : '';

			return [
				'id'        => (int) $record['id'],
				'file'      => (string) $record['thing_id'],
				'project'   => (string) $record['project'],
				'title'     => $text( $shown['title'] ?? null ),
				'version'   => $text( $file['version'] ?? null ),
				'name'      => $text( $file['name'] ?? null ),
				'sha256'    => $text( $file['sha256'] ?? null ),
				'note'      => $text( $shown['note'] ?? null ),
				'at'        => (string) $record['at'],
				'member'    => [ 'id' => (string) $record['member_id'], 'email' => (string) $record['member_email'], 'name' => (string) $record['member_name'] ],
				'client_id' => (int) $record['client_id'],
			];
		}
	}
}

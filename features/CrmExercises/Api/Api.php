<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Api		The actions of the library at the endpoint of the CRM (POST /crm/api), all asking the permission of the CRM first: crm-exercises/library and crm-exercises/media only read; crm-exercises/media-upload (one chunk of a file per request, the fields of Files'
	 *						upload and the chunk as the file part), media-link, media-label, media-move, media-delete, share-make and share-revoke write, and ask the permission of the panel of Files as well - a 403 with the code crm_exercises_files_denied
	 *						and a sentence of its own for an account that has the first and lacks the second, never a 500. What the name, the description and "hidden" of an exercise are is the elements/* of the endpoint's (Values::addType()), nothing of it is here.
	 *
	 *						WHAT IS ASKED OF AN EXERCISE: it is there. The type of the exercises is read (Library::exists()): a type that cannot be read is the 503 crm_exercises_type, never "there is no such exercise" (404 crm_exercises_unknown, which is only said of a type that is
	 *						whole and has no such name). The name of an exercise is text ('00002' and '2' are two exercises) and is checked against the shape the kernel takes for an element's name before it reaches a query.
	 *
	 *						UPLOAD. The kind of the file is its extension's (Media::kindOf()); a name of no kind and an image whose size, as the fields say it, is above Images::MAX_UPLOAD_BYTES are refused with the first chunk - and with every later one, which cost nothing - before a
	 *						byte is stored. The folder is the oldest of the library (Library::folder()): none is a 409 that says where it is made (the status of the CRM), an index of Files that cannot be read the 503 crm_exercises_index. The file is put into the folder
	 *						with Files::upload() - not visible to any member, nobody mailed; the quota, the types and the size of the setting of Files hold, and what Files answers of them is said in sentences of the package, which say where to change it. Where the last chunk
	 *						makes the file, the row is written in a transaction of its own (Db::transaction()), after the question once more whether the exercise is still there - the window between the file and the row is the only one in which an exercise can be deleted, and the answer
	 *						is true: the file is deleted and the answer says why. THE ORDER OF THE LOCKS IS BINDING: nothing of Files is called inside a transaction of the database, because Files asks '/files/held' under the lock of its index, and that answer
	 *						reads the database (Hold). A request that ends between the file and the row leaves a file no row names: the status counts it and nothing deletes it.
	 *
	 *						DELETE of a medium is: the row and its link, COMMIT, then the file - and nothing holds the file by then (Hold). Where the file cannot be deleted after the row has gone, the answer says it stayed (file kept) and the status counts it.
	 *
	 *						TWO WINDOWS: media-move sends the whole order - the ids of every medium of the exercise - and the order it was read in (was, the ids in the order the window had them), and media-label the label it was written over (was): where the set of the ids is not the set of the media, or the order is not the one that is stored, or the label is not the one that is there, nothing is
	 *						written and the answer is the 409 crm_exercises_media_changed with the list as it is.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**	The most ids a new order may name	*/
		public const int ORDER = 1000;

		/**
		 *	The actions of the package
		 *
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				'crm-exercises/library'			=> [ self::class, 'apiLibrary' ],
				'crm-exercises/media'				=> [ self::class, 'apiMedia' ],
				'crm-exercises/media-upload'	=> [ self::class, 'apiUpload' ],
				'crm-exercises/media-link'		=> [ self::class, 'apiLink' ],
				'crm-exercises/media-label'		=> [ self::class, 'apiLabel' ],
				'crm-exercises/media-move'		=> [ self::class, 'apiMove' ],
				'crm-exercises/media-delete'	=> [ self::class, 'apiDelete' ],
				'crm-exercises/share-make'		=> [ self::class, 'apiShareMake' ],
				'crm-exercises/share-revoke'	=> [ self::class, 'apiShareRevoke' ],
			];
		}

		/**
		 *	The actions that only read
		 *
		 *	@return 	array
		 */
		public static function reads(): array {

			return [ 'crm-exercises/library', 'crm-exercises/media' ];
		}

		/**
		 *	The exercises with the numbers of their media, assignments and standard plans: those the type has, and - with exists false - names the tables carry that the type has not (an exercise that is gone with its rows left behind). Each entry has
		 *	id, exists, media, assignments, templates (how many standard plans have a line with the exercise) and plans: those standard plans, each id and title, by title; what "assigned to" says of an exercise is the assignments (their number) and these plans (their titles)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiLibrary( array &$appData, array &$request ): void {

			if( self::reading( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$ids = Library::ids( $appData );

				if( $ids === null ) {
					\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );

					return;
				}

				// A name of digits is a whole number as an array key: the lists are keyed by the name with a letter before it
				$rows = [];

				foreach( $ids as $id )
					$rows['x'. $id] = [ 'id' => $id, 'exists' => true, 'media' => 0, 'assignments' => 0, 'templates' => 0, 'plans' => [] ];

				foreach( [
					'media'				=> 'SELECT exercise, COUNT(*) AS n FROM exercise_media GROUP BY exercise',
					'assignments'	=> 'SELECT exercise, COUNT(*) AS n FROM exercise_items GROUP BY exercise',
					'templates'		=> 'SELECT exercise, COUNT(DISTINCT template) AS n FROM exercise_template_items GROUP BY exercise',
				] as $field => $sql )
					foreach( Db::rows( $appData, $sql ) as $row ) {

						$key = 'x'. (string) $row['exercise'];
						$rows[$key] ??= [ 'id' => (string) $row['exercise'], 'exists' => false, 'media' => 0, 'assignments' => 0, 'templates' => 0, 'plans' => [] ];
						$rows[$key][$field] = (int) $row['n'];
					}

				// The standard plans an exercise is in, one line for each plan however many lines of it the exercise has
				foreach( Db::rows( $appData, 'SELECT DISTINCT i.exercise, t.id, t.title FROM exercise_template_items i JOIN exercise_templates t ON t.id = i.template ORDER BY t.title COLLATE NOCASE, t.title, t.id' ) as $row ) {

					$key = 'x'. (string) $row['exercise'];
					$rows[$key] ??= [ 'id' => (string) $row['exercise'], 'exists' => false, 'media' => 0, 'assignments' => 0, 'templates' => 0, 'plans' => [] ];
					$rows[$key]['plans'][] = [ 'id' => (int) $row['id'], 'title' => (string) $row['title'] ];
				}

				uasort( $rows, static fn( array $a, array $b ): int => strnatcmp( $a['id'], $b['id'] ) );

				\Nino\Http::ok( $request, [ 'exercises' => array_values( $rows ) ] );
			}, true );
		}

		/**
		 *	The media of an exercise: exercise
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiMedia( array &$appData, array &$request ): void {

			if( self::reading( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$exercise = self::exercise( $appData, $request, Values::posted() );

				if( $exercise === null || self::indexed( $appData, $request ) === false )
					return;

				\Nino\Http::ok( $request, [ 'exercise' => $exercise, 'media' => Media::listing( $appData, $exercise ) ] );
			}, true );
		}

		/**
		 *	One chunk of the upload of a file to an exercise: the fields of Files' upload - name, size, upload, index and count - with exercise and label, and the bytes as the file part chunk. The answer to a chunk that is taken is its upload id and its index;
		 *	to the last one the medium
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiUpload( array &$appData, array &$request ): void {

			if( self::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$exercise = self::exercise( $appData, $request, $data );

				if( $exercise === null )
					return;

				$label = Media::label( $data['label'] ?? '' );

				if( $label['problem'] !== '' ) {
					self::refuseLabel( $request, $label['problem'] );

					return;
				}

				// What is refused by what the fields say is refused with the first chunk: before a byte is stored
				[ , $ext ] = Store::cleanName( is_string( $data['name'] ?? null ) === true ? $data['name'] : '' );
				$kind = Media::kindOf( $ext );

				if( $kind === null ) {
					\Nino\Http::fail( $request, 400, 'this kind of file is not a medium', 'crm_exercises_kind', [], 'name' );

					return;
				}

				if( $kind === 'image' && preg_match( '/^[0-9]{1,15}$/D', Values::string( $data, 'size' ) ) === 1 && (int) Values::string( $data, 'size' ) > \Nino\Images::MAX_UPLOAD_BYTES ) {
					\Nino\Http::fail( $request, 400, 'the image is larger than the limit', 'crm_exercises_image_size', [ intdiv( \Nino\Images::MAX_UPLOAD_BYTES, 1048576 ) ], 'size' );

					return;
				}

				if( self::indexed( $appData, $request ) === false )
					return;

				$folder = Library::folder( $appData );

				if( $folder === null ) {
					\Nino\Http::fail( $request, 409, 'the folder of the exercises is missing', 'crm_exercises_folder', [], 'exercise' );

					return;
				}

				// Not visible to any member, and nobody is mailed
				$result = Files::upload( $appData, (string) $folder['id'], $data, $_FILES['chunk'] ?? null, false, false );

				if( is_string( $result ) === true ) {
					\Nino\Http::fail( $request, 403, 'not allowed', 'crm_exercises_files_denied' );

					return;
				}

				if( isset( $result['fail'] ) === true ) {
					self::refuseUpload( $request, $result['fail'] );

					return;
				}

				if( isset( $result['part'] ) === true ) {
					\Nino\Http::ok( $request, [ 'upload' => $result['part']['upload'], 'index' => $result['part']['index'] ] );

					return;
				}

				$entry = $result['file'];
				$size = [ 'width' => 0, 'height' => 0 ];

				if( $kind === 'image' ) {

					$path = Files::path( $appData, (string) $entry['id'] );
					$bytes = $path === null ? false : @file_get_contents( $path );
					$measured = $bytes === false ? false : \Nino\Images::size( $bytes );
					$size = is_array( $measured ) === true ? [ 'width' => (int) $measured['width'], 'height' => (int) $measured['height'] ] : $size;
				}

				// The file is in. The row is written in a transaction of its own, with no call of Files in it; where the row is not written the file is deleted (after the transaction), and the answer says why
				try {
					$made = self::insert( $appData, $exercise, [ 'kind' => $kind, 'file' => (string) $entry['id'], 'url' => '', 'label' => $label['text'] ] + $size );
				}
				catch( \Throwable $e ) {
					self::discard( $appData, (string) $entry['id'] );

					throw $e;
				}

				if( is_string( $made ) === true ) {
					self::discard( $appData, (string) $entry['id'] );
					self::refuseExercise( $request, $made );

					return;
				}

				Endpoint::made( $appData, 'Uploaded medium '. $made['id'] );
				\Nino\Http::ok( $request, [ 'media' => Media::one( $appData, $made['id'] ) ] );
			} );
		}

		/**
		 *	Add a link to an exercise: exercise, url and label
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiLink( array &$appData, array &$request ): void {

			if( self::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$exercise = self::exercise( $appData, $request, $data );

				if( $exercise === null )
					return;

				$url = Media::url( $data['url'] ?? null );

				if( $url['problem'] !== '' ) {
					\Nino\Http::fail( $request, 400, $url['problem'] === 'long' ? 'the address is too long' : 'the address is not an https address', $url['problem'] === 'long' ? 'crm_exercises_url_long' : 'crm_exercises_url', $url['problem'] === 'long' ? [ Media::URL ] : [], 'url' );

					return;
				}

				$label = Media::label( $data['label'] ?? '' );

				if( $label['problem'] !== '' ) {
					self::refuseLabel( $request, $label['problem'] );

					return;
				}

				$made = self::insert( $appData, $exercise, [ 'kind' => 'link', 'file' => '', 'url' => $url['text'], 'label' => $label['text'], 'width' => 0, 'height' => 0 ] );

				if( is_string( $made ) === true ) {
					self::refuseExercise( $request, $made );

					return;
				}

				Endpoint::made( $appData, 'Added link '. $made['id'] );
				\Nino\Http::ok( $request, [ 'media' => Media::one( $appData, $made['id'] ) ] );
			} );
		}

		/**
		 *	Give a medium another label: id, label and was, the label as the window read it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiLabel( array &$appData, array &$request ): void {

			if( self::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$id = Endpoint::id( $request, $data, 'crm_exercises_media_id' );

				if( $id === null )
					return;

				if( is_string( $data['was'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'the label as it was read is missing', 'crm_exercises_was', [], 'was' );

					return;
				}

				$label = Media::label( $data['label'] ?? null );

				if( $label['problem'] !== '' ) {
					self::refuseLabel( $request, $label['problem'] );

					return;
				}

				$answer = Db::transaction( $appData, static function() use ( &$appData, $id, $data, $label ): string {

					$row = Media::row( $appData, $id );

					if( $row === null )
						return 'unknown';

					if( (string) $row['label'] !== $data['was'] )
						return 'changed';

					Db::exec( $appData, 'UPDATE exercise_media SET label = :label WHERE id = :id', [ 'label' => $label['text'], 'id' => (string) $id ] );

					return '';
				} );

				if( $answer !== '' ) {
					self::refuseMedium( $appData, $request, $answer, $id );

					return;
				}

				Endpoint::made( $appData, 'Renamed medium '. $id );
				\Nino\Http::ok( $request, [ 'media' => Media::one( $appData, $id ) ] );
			} );
		}

		/**
		 *	Put the media of an exercise in another order: exercise, ids (the ids of every medium of the exercise in the new order) and was (the ids in the order the window read them)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiMove( array &$appData, array &$request ): void {

			if( self::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$exercise = self::exercise( $appData, $request, $data );

				if( $exercise === null )
					return;

				$ids = self::idList( $data['ids'] ?? null );
				$was = self::idList( $data['was'] ?? null );

				if( $ids === null || $was === null ) {
					\Nino\Http::fail( $request, 400, 'the order is a list of ids', 'crm_exercises_ids', [], $ids === null ? 'ids' : 'was' );

					return;
				}

				// The set of the ids is the set of the media the exercise has at that moment, and `was` is the order they have: both asked under the lock, and any other is a window that read an older list - a window whose order is
				// older than the one stored must not write its own over it, though it names the same media
				$changed = Db::transaction( $appData, static function() use ( &$appData, $exercise, $ids, $was ): bool {

					$order = array_map( 'intval', array_column( Db::rows( $appData, 'SELECT id FROM exercise_media WHERE exercise = :exercise ORDER BY position, id', [ 'exercise' => $exercise ] ), 'id' ) );
					$have = $order;
					sort( $have );
					$want = $ids;
					sort( $want );

					if( $have !== $want || $order !== $was )
						return true;

					foreach( $ids as $position => $id )
						Db::exec( $appData, 'UPDATE exercise_media SET position = :position WHERE id = :id', [ 'position' => $position, 'id' => (string) $id ] );

					return false;
				} );

				if( $changed === true ) {
					self::refuseMedium( $appData, $request, 'changed', 0, $exercise );

					return;
				}

				Endpoint::made( $appData, 'Ordered the media of an exercise' );
				\Nino\Http::ok( $request, [ 'exercise' => $exercise, 'media' => Media::listing( $appData, $exercise ) ] );
			} );
		}

		/**
		 *	Delete a medium: id. The row and its link first, COMMIT, then the file
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( self::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$id = Endpoint::id( $request, Values::posted(), 'crm_exercises_media_id' );

				if( $id === null )
					return;

				$row = Media::row( $appData, $id );

				if( $row === null ) {
					self::refuseMedium( $appData, $request, 'unknown', $id );

					return;
				}

				// A file is deleted from an index that can be read, or not at all: the row stays where it cannot be
				if( (string) $row['file'] !== '' && self::indexed( $appData, $request ) === false )
					return;

				$gone = Db::transaction( $appData, static function() use ( &$appData, $id ): ?array {

					$row = Media::row( $appData, $id );

					if( $row === null )
						return null;

					Db::exec( $appData, 'DELETE FROM exercise_shares WHERE media = :id', [ 'id' => (string) $id ] );
					Db::exec( $appData, 'DELETE FROM exercise_media WHERE id = :id', [ 'id' => (string) $id ] );
					Media::renumber( $appData, (string) $row['exercise'] );

					return $row;
				} );

				if( $gone === null ) {
					self::refuseMedium( $appData, $request, 'unknown', $id );

					return;
				}

				// The row is gone and committed: nothing names the file, nothing holds it (Hold), and Files is asked next
				$file = 'none';

				if( (string) $gone['file'] !== '' ) {

					$deleted = Files::deleteFile( $appData, (string) $gone['file'] );
					$file = is_array( $deleted ) === true ? 'deleted' : ( $deleted === 'unknown' ? 'none' : 'kept' );
				}

				Endpoint::made( $appData, 'Deleted medium '. $id );
				\Nino\Http::ok( $request, [ 'id' => $id, 'file' => $file ] );
			} );
		}

		/**
		 *	Create the link of a medium, or give the one it has: id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiShareMake( array &$appData, array &$request ): void {

			if( self::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$id = Endpoint::id( $request, Values::posted(), 'crm_exercises_media_id' );

				if( $id === null )
					return;

				$made = Share::make( $appData, $id );

				if( is_string( $made ) === true ) {
					self::refuseMedium( $appData, $request, $made, $id );

					return;
				}

				if( $made['made'] === true )
					Endpoint::made( $appData, 'Created the link of medium '. $id );

				\Nino\Http::ok( $request, [ 'id' => $id, 'made' => $made['made'], 'path' => Share::path( $made['token'] ), 'url' => Share::url( $appData, $made['token'] ) ] );
			} );
		}

		/**
		 *	Take the link of a medium back: id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiShareRevoke( array &$appData, array &$request ): void {

			if( self::changing( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$id = Endpoint::id( $request, Values::posted(), 'crm_exercises_media_id' );

				if( $id === null )
					return;

				$revoked = Share::revoke( $appData, $id );

				if( $revoked === null ) {
					self::refuseMedium( $appData, $request, 'unknown', $id );

					return;
				}

				if( $revoked === true )
					Endpoint::made( $appData, 'Took back the link of medium '. $id );

				\Nino\Http::ok( $request, [ 'id' => $id, 'revoked' => $revoked ] );
			} );
		}

		/**
		 *	A list of ids of media as an order has it
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	array|null								The ids as whole numbers; null for what is no list of at most ORDER ids that are ids, or has one twice
		 */
		private static function idList( mixed $value ): ?array {

			if( is_array( $value ) === false || count( $value ) > self::ORDER )
				return null;

			$ids = [];

			foreach( $value as $id ) {

				$text = is_int( $id ) === true || is_string( $id ) === true ? (string) $id : '';

				if( preg_match( Media::ID, $text ) !== 1 )
					return null;

				$ids[] = (int) $text;
			}

			return count( array_unique( $ids ) ) === count( $ids ) ? $ids : null;
		}

		/**
		 *	The guard of what only reads: the permission of the CRM
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool
		 */
		private static function reading( array &$appData, array &$request ): bool {

			return Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM );
		}

		/**
		 *	The guard of what writes: the permission of the CRM, then that of the panel of Files, which the files of the media are under - a 403 with the code of the package where it is missing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool
		 */
		private static function changing( array &$appData, array &$request ): bool {

			if( self::reading( $appData, $request ) === false )
				return false;

			if( \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ) === false ) {
				\Nino\Http::fail( $request, 403, 'the permission of the panel of Files is missing', 'crm_exercises_files_denied' );

				return false;
			}

			return true;
		}

		/**
		 *	The index of Files can be read: where it cannot, the 503 is written - an index that cannot be read is no index without the file
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	bool
		 */
		private static function indexed( array &$appData, array &$request ): bool {

			if( Files::indexState( $appData ) !== 'unreadable' )
				return true;

			\Nino\Http::fail( $request, 503, 'the index of Files cannot be read', 'crm_exercises_index' );

			return false;
		}

		/**
		 *	The exercise an action names: its short name as text, in the shape the kernel takes for a name, and there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	string|null								Null once the answer is written: 400 (no such shape), 404 (the type is whole and has no such exercise) or 503 (the type cannot be read)
		 */
		private static function exercise( array &$appData, array &$request, array $data ): ?string {

			$id = Values::string( $data, 'exercise' );

			if( preg_match( Library::ID, $id ) !== 1 ) {
				\Nino\Http::fail( $request, 400, 'the name of the exercise is not valid', 'crm_exercises_exercise', [], 'exercise' );

				return null;
			}

			$there = Library::exists( $appData, $id );

			if( $there !== 'yes' ) {
				self::refuseExercise( $request, $there );

				return null;
			}

			return $id;
		}

		/**
		 *	The answer where an exercise is not there
		 *
		 *	@param		array 		&$request
		 *	@param		string		$there				no or unreadable
		 *
		 *	@return 	void
		 */
		private static function refuseExercise( array &$request, string $there ): void {

			if( $there === 'unreadable' )
				\Nino\Http::fail( $request, 503, 'the type of the exercises cannot be read', 'crm_exercises_type' );
			else
				\Nino\Http::fail( $request, 404, 'there is no such exercise', 'crm_exercises_unknown', [], 'exercise' );
		}

		/**
		 *	The answer where a label is none
		 *
		 *	@param		array 		&$request
		 *	@param		string		$problem			label or long
		 *
		 *	@return 	void
		 */
		private static function refuseLabel( array &$request, string $problem ): void {

			if( $problem === 'long' )
				\Nino\Http::fail( $request, 400, 'the label is too long', 'crm_exercises_label_long', [ Media::LABEL ], 'label' );
			else
				\Nino\Http::fail( $request, 400, 'the label is one line of text', 'crm_exercises_label', [], 'label' );
		}

		/**
		 *	The answer where a medium is not as the window thought: there is none (404), or the window read an older state (409, with the list as it is)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$why					unknown, link or changed
		 *	@param		int				$id						The medium
		 *	@param		string		$exercise			The exercise of a change that names none
		 *
		 *	@return 	void
		 */
		private static function refuseMedium( array &$appData, array &$request, string $why, int $id, string $exercise = '' ): void {

			if( $why === 'unknown' ) {
				\Nino\Http::fail( $request, 404, 'there is no such medium', 'crm_exercises_media', [], 'id' );

				return;
			}

			if( $why === 'link' ) {
				\Nino\Http::fail( $request, 409, 'a link to a page has no file to share', 'crm_exercises_not_file', [], 'id' );

				return;
			}

			$exercise = $exercise !== '' ? $exercise : (string) ( Media::row( $appData, $id )['exercise'] ?? '' );

			\Nino\Http::fail( $request, 409, 'the media were changed since they were read', 'crm_exercises_media_changed' );
			$request['/nino/http/response']['body']['media'] = $exercise === '' ? [] : Media::listing( $appData, $exercise );
		}

		/**
		 *	What Files refused of an upload, in the sentences of the package: the type, the size and the quota are the settings of Files, and the sentence says so
		 *
		 *	@param		array 		&$request
		 *	@param		array 		$fail					status, error, code, params and field, as Files has them
		 *
		 *	@return 	void
		 */
		private static function refuseUpload( array &$request, array $fail ): void {

			$code = (string) ( $fail[2] ?? '' );
			$params = is_array( $fail[3] ?? null ) === true ? $fail[3] : [];

			match( $code ) {
				'files_type'		=> \Nino\Http::fail( $request, 400, 'this kind of file is not accepted by Files', 'crm_exercises_files_type', [], 'name' ),
				'files_size'		=> \Nino\Http::fail( $request, 400, 'the file is larger than Files allows', 'crm_exercises_files_size', $params, 'size' ),
				'files_quota'		=> \Nino\Http::fail( $request, 400, 'the quota of the group of the exercises is used up', 'crm_exercises_files_quota', $params ),
				'files_chunk'		=> \Nino\Http::fail( $request, 400, 'the chunk does not fit the upload', 'crm_exercises_chunk' ),
				'files_folder'	=> \Nino\Http::fail( $request, 409, 'the folder of the exercises is missing', 'crm_exercises_folder' ),
				default					=> \Nino\Http::fail( $request, 500, 'the file could not be stored', 'crm_exercises_write' ),
			};
		}

		/**
		 *	Write the row of a medium, at the end of the exercise: in one transaction that asks once more whether the exercise is there
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$exercise
		 *	@param		array 		$fields				kind, file, url, label, width and height
		 *
		 *	@return 	array|string							id; or no or unreadable where the exercise is not there (nothing is written)
		 *
		 *	@throws		\PDOException
		 */
		private static function insert( array &$appData, string $exercise, array $fields ): array|string {

			return Db::transaction( $appData, static function() use ( &$appData, $exercise, $fields ): array|string {

				$there = Library::exists( $appData, $exercise );

				if( $there !== 'yes' )
					return $there;

				$position = (int) ( Db::row( $appData, 'SELECT COALESCE( MAX( position ), -1 ) + 1 AS next FROM exercise_media WHERE exercise = :exercise', [ 'exercise' => $exercise ] )['next'] ?? 0 );

				Db::exec( $appData, 'INSERT INTO exercise_media ( exercise, kind, file, url, label, width, height, position, created ) VALUES ( :exercise, :kind, :file, :url, :label, :width, :height, :position, :now )',
					[ 'exercise' => $exercise, 'kind' => $fields['kind'], 'file' => $fields['file'], 'url' => $fields['url'], 'label' => $fields['label'], 'width' => $fields['width'], 'height' => $fields['height'], 'position' => $position, 'now' => gmdate( 'Y-m-d\TH:i:s\Z' ) ] );

				return [ 'id' => Db::lastId( $appData ) ];
			} );
		}

		/**
		 *	Delete a file that was uploaded and got no row: after the transaction, never inside it. Where Files does not delete it the file stays, which the status counts
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file
		 *
		 *	@return 	void
		 */
		private static function discard( array &$appData, string $file ): void {

			Files::deleteFile( $appData, $file );
		}
	}
}

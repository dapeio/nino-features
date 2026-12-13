<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	/**
	 *	Library		What the package holds of the library of the exercises outside its tables: the element type they are kept in and the folder of Files their files lie in. Both are things somebody else writes - the unit of the
	 *							package, the index of Files - and neither may be taken for "nothing" where it cannot be read: state() and folderState() answer a word, and every caller says it to the person.
	 *
	 *							THE GROUP. The folders of the library are the folders of the group GROUP in the index of Files. The group fits the slug Files wants of a group (Store::GROUP) and never the form of the groups of the
	 *							clients (Clients::GROUP, k-0001): a package that lists the folders of a client by that form never meets it. The library is every folder of the group - the owner may have made another by hand -, and the folder the
	 *							package uploads into is the OLDEST of them (the time it was created, then its id), the same one every time.
	 *
	 *							THE FOLDER IS MADE under the write lock of the database (Db::transaction()), after the question whether it is there is asked once more inside it: two presses of Fix at once, in two windows, make one folder - the
	 *							one that comes second finds the first. An index of Files that cannot be read is never taken for one without the folder: nothing is made then.
	 *
	 *	@package						Dape/Nino
	 */
	class Library {

		/**	The element type of the exercises, and the file the kernel keeps it in	*/
		public const string TYPE = '/crm-exercises';
		public const string FILE = '/elements/crm-exercises.php';

		/**	The reserved group of Files the folders of the library are in	*/
		public const string GROUP = 'crm-exercises';

		/**	The shape of the short name of an exercise: what the kernel takes for the name of an element, written as text wherever it is kept	*/
		public const string ID = '/^[A-Za-z0-9][A-Za-z0-9_-]{0,99}$/D';

		/**	The tables of the package	*/
		public const array TABLES = [ 'exercise_media', 'exercise_shares', 'exercise_plans', 'exercise_items', 'exercise_done', 'exercise_templates', 'exercise_template_items' ];

		// What the model of the type has to say of the fields this package reads: a type that lacks one, or has another kind of it, is broken
		private const array MODEL = [ 'title' => 'string', 'description' => 'string', 'hidden' => 'boolean' ];

		// The keys of the type file that are no bucket of elements
		private const array BESIDES = [ 'model', 'title', 'autoincrement' ];

		/**
		 *	Whether the exercises may be read and written: the type is there and whole. The answer is a word and never a guess: a type that is missing and one that cannot be read are not "no exercises"
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										ok; missing (the type has no file); broken (the file cannot be read, has no model of the fields, a field of another kind, or a bucket that is no list)
		 */
		public static function state( array &$appData ): string {

			if( \Nino\Filesystem::fileExists( $appData, self::FILE ) === false )
				return 'missing';

			try {
				$file = \Nino\Filesystem::getFileContent( $appData, self::FILE, false );
			}
			catch( \Throwable $e ) {

				// A request that is ended is not a type that is broken
				if( $e instanceof \Nino\Failure )
					throw $e;

				return 'broken';
			}

			if( is_array( $file ) === false || is_array( $file['model'] ?? null ) === false )
				return 'broken';

			foreach( self::MODEL as $field => $type )
				if( is_array( $file['model'][$field] ?? null ) === false || ( $file['model'][$field]['type'] ?? null ) !== $type )
					return 'broken';

			foreach( $file as $key => $bucket ) {

				if( in_array( $key, self::BESIDES, true ) === true )
					continue;

				if( is_array( $bucket ) === false || array_filter( $bucket, static fn( mixed $fields ): bool => is_array( $fields ) === false ) !== [] )
					return 'broken';
			}

			return 'ok';
		}

		/**
		 *	The short names of the exercises that are there, in any language: the type file is read and every bucket of it - the one for all and each of the languages - is a list of elements. A name of digits is a whole number
		 *	as soon as it is an array key ('2' and '00002' are two exercises), so every name is made text here and nowhere else
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								The names, as text; null where the type is missing or broken (state()): nothing is known of the exercises then
		 */
		public static function ids( array &$appData ): ?array {

			if( self::state( $appData ) !== 'ok' )
				return null;

			try {
				$file = \Nino\Filesystem::getFileContent( $appData, self::FILE, false );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				return null;
			}

			if( is_array( $file ) === false )
				return null;

			$ids = [];

			foreach( $file as $key => $bucket ) {

				if( in_array( $key, self::BESIDES, true ) === true || is_array( $bucket ) === false )
					continue;

				foreach( array_keys( $bucket ) as $id )
					if( $id !== '*' )
						$ids[(string) $id] = true;
			}

			return array_map( 'strval', array_keys( $ids ) );
		}

		/**
		 *	The exercises that are there with what an assignment shows of them: their title and whether they are hidden. The type file is read as ids() reads it; the defaults of a bucket (its entry '*') stand for a field an exercise does not carry, and an exercise
		 *	that more than one bucket has is the first bucket's
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								A list of [ id (text), title, hidden ] in the order of the file; null where the type is missing or broken (state()): nothing is known of the exercises then
		 */
		public static function exercises( array &$appData ): ?array {

			$read = self::read( $appData );

			return $read === null ? null : array_map( static fn( array $exercise ): array => [ 'id' => $exercise['id'], 'title' => $exercise['title'], 'hidden' => $exercise['hidden'] ], $read['exercises'] );
		}

		/**
		 *	The exercises with what the portal shows of them, read from the type file once: the title, the description, whether the exercise is hidden - and the field of the model that the description is kept in, which says how it is written out
		 *	(\Nino\Html::fieldValue())
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								field (the model of the description) and exercises (a list of [ id (text), title, description, hidden ], in the order of exercises()); null where the type is missing or broken (state()): nothing is known of the exercises then
		 */
		public static function catalogue( array &$appData ): ?array {

			return self::read( $appData );
		}

		/**
		 *	Whether an exercise is there: said apart from "the type cannot be read", which is no "there is no such exercise"
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The short name
		 *
		 *	@return 	string										yes; no (the type is whole and has no such element); unreadable (nothing is known)
		 */
		public static function exists( array &$appData, string $id ): string {

			$ids = self::ids( $appData );

			if( $ids === null )
				return 'unreadable';

			return in_array( $id, $ids, true ) === true ? 'yes' : 'no';
		}

		/**
		 *	What the type file holds of the exercises, read once: every bucket is a list of elements, a field an exercise does not carry is the default of its bucket, and an exercise that more than one bucket has is the first bucket's
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								field and exercises as catalogue() says; null where the type is missing or broken
		 */
		private static function read( array &$appData ): ?array {

			if( self::state( $appData ) !== 'ok' )
				return null;

			try {
				$file = \Nino\Filesystem::getFileContent( $appData, self::FILE, false );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				return null;
			}

			if( is_array( $file ) === false )
				return null;

			$found = [];

			foreach( $file as $key => $bucket ) {

				if( in_array( $key, self::BESIDES, true ) === true || is_array( $bucket ) === false )
					continue;

				$defaults = is_array( $bucket['*'] ?? null ) === true ? $bucket['*'] : [];

				foreach( $bucket as $id => $fields ) {

					$id = (string) $id;

					if( $id === '*' || isset( $found[$id] ) === true || is_array( $fields ) === false )
						continue;

					$title = $fields['title'] ?? $defaults['title'] ?? '';
					$description = $fields['description'] ?? $defaults['description'] ?? '';
					$found[$id] = [ 'id' => $id, 'title' => is_string( $title ) === true ? $title : '', 'description' => is_string( $description ) === true ? $description : '', 'hidden' => ( $fields['hidden'] ?? $defaults['hidden'] ?? false ) === true ];
				}
			}

			return [ 'field' => (array) $file['model']['description'], 'exercises' => array_values( $found ) ];
		}

		/**
		 *	Whether the folder of the library is there: asked of the index of Files, which says apart what it cannot read
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										ok; missing (the index is readable, or there is none yet, and no folder has the group); unreadable (the index is there and cannot be read: nothing is known of the folder); off (the feature Files is not on)
		 */
		public static function folderState( array &$appData ): string {

			if( \Nino\Modules\Crm::featureOn( $appData, 'files' ) === false )
				return 'off';

			$index = \Nino\Modules\Files::indexState( $appData );

			if( $index === 'unreadable' )
				return 'unreadable';

			return $index === 'readable' && self::folders( $appData ) !== [] ? 'ok' : 'missing';
		}

		/**
		 *	The folder the package uploads into: the oldest folder of the group
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|null								The folder as Files has it, with its id (group, name, upload, created); null where there is none and where the index of Files is unreadable or Files is off
		 */
		public static function folder( array &$appData ): ?array {

			return self::folders( $appData )[0] ?? null;
		}

		/**
		 *	The folders of the library, the oldest first: [] where the index cannot be read or Files is off - that is no knowledge, and a caller that must tell it from "none" asks folderState()
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											A list of folders, each with its id
		 */
		public static function folders( array &$appData ): array {

			if( \Nino\Modules\Crm::featureOn( $appData, 'files' ) === false || \Nino\Modules\Files::indexState( $appData ) !== 'readable' )
				return [];

			$folders = \Nino\Modules\Files::folders( $appData, self::GROUP );
			usort( $folders, static fn( array $a, array $b ): int => [ (string) $a['created'], (string) $a['id'] ] <=> [ (string) $b['created'], (string) $b['id'] ] );

			return $folders;
		}

		/**
		 *	The name the folder is made with: the word of the package in the language of the project, English where the project's language has none
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		public static function name( array &$appData ): string {

			$native = preg_replace( '/[^A-Za-z_]/', '', \Nino\Locales::getNativeLocale( $appData ) );
			$file = dirname( __DIR__ ). '/Surface/text/'. $native. '.php';
			$words = (array) require ( is_file( $file ) === true ? $file : dirname( __DIR__ ). '/Surface/text/en_US.php' );

			return (string) ( $words['exercises.folder-name'] ?? 'Exercises' );
		}

		/**
		 *	Make the folder of the library where there is none
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	true|string								true where the library has a folder (one that was there is no second one); else why not: files (Files is off), Status::DENIED (the account may not manage Files), index (the index cannot be read, nothing is made) or write - never unreadable, the word with which the endpoint of the core answers for the projects
		 */
		public static function make( array &$appData ): true|string {

			if( \Nino\Modules\Crm::featureOn( $appData, 'files' ) === false )
				return 'files';

			// The index of Files is the owner of Files': making a folder in it is what its panel does, and the right of that panel is asked
			if( \Nino\Auth::checkPermission( $appData, \Nino\Modules\Files::MANAGE_PERM ) !== true )
				return \Nino\Modules\Crm\Status::DENIED;

			return \Nino\Modules\Crm\Db::transaction( $appData, static function() use ( &$appData ): true|string {

				$state = \Nino\Modules\Files::indexState( $appData );

				// The word of a fix is the reason of the press: unreadable is the endpoint's for the projects (503 crm_projects_unreadable), so this is index, as the fix of CrmFiles says it
				if( $state === 'unreadable' )
					return 'index';

				if( $state === 'readable' && self::folders( $appData ) !== [] )
					return true;

				return is_array( \Nino\Modules\Files\Store::addFolder( $appData, self::GROUP, self::name( $appData ) ) ) === true ? true : 'write';
			} );
		}
	}
}

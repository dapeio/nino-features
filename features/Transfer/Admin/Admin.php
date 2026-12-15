<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Nino\Modules\Transfer\Admin	The /_admin panel of the Transfer feature
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Transfer {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Transfer\Admin		The element types of the website with the number of their elements, and the elements
	 *										of one type as the rows of a CSV file. The server answers the head and the text of every
	 *										cell (see \Nino\Modules\Transfer); the browser writes the file, so that nothing of it
	 *										is on the server afterwards. The way back: the browser reads a file and sends its rows,
	 *										at most Transfer::BATCH at a time; 'transfer/check' says for every row what saving it would
	 *										do and writes nothing, 'transfer/apply' saves the rows with \Nino\Elements::save() alone,
	 *										so that every right, every check and every callback of the panel Elements holds. Nothing
	 *										here deletes an element or empties a field the file does not name.
	 *
	 *										Every action needs two rights: the panel's own and the one of the panel Elements. An
	 *										export gives away what the elements hold, people among it, so an account that may
	 *										not open the Elements panel may not take its content out through this one.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		public const string MANAGE_PERM = '/_admin/transfer/manage';

		/**	The right of the panel Elements, the second door of every action	*/
		public const string ELEMENTS_PERM = '/_admin/elements/manage';

		public static function actions(): array {
			return [
				'transfer/types'	=> [ self::class, 'apiTypes' ],
				'transfer/export'	=> [ self::class, 'apiExport' ],
				'transfer/check'	=> [ self::class, 'apiCheck' ],
				'transfer/apply'	=> [ self::class, 'apiApply' ],
			];
		}

		public static function nav(): array {
			return [ 'transfer', '/_admin/transfer/nav', 80 ];
		}

		public static function perm(): string {
			return self::MANAGE_PERM;
		}

		// The reader of a file first: the script of the panel finds it in Nino.admin.transferReader when it is loaded
		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/reader.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ) ];
		}

		// The list of the types and the view of an import, which replaces the list while a file is worked on
		public static function panes(): array {
			return [ 'transfer-list', 'transfer-import' ];
		}

		// Lucide arrow-left-right: geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>';
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The two doors of every action: the panel's own right and the one of the panel Elements. The one that is
		 *	missing answers 403, as every panel does
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	bool										If the request may proceed
		 */
		private static function _guard( array &$appData, array &$request ): bool {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return false;

			return \Nino\Admin\Admin::guardPerm( $appData, $request, self::ELEMENTS_PERM );
		}

		/**
		 *	Whether an import into a type can do anything for the account: the file can be read (no field key clashes with a column) and
		 *	the account may add an element or change a field - one of an image never counts, a file does not carry it. The same rights
		 *	plan() holds every row to, so that the list offers no import that every row of it would be refused
		 *
		 *	@param		array 		$type					A row of readTypes()
		 *
		 *	@return 	bool
		 */
		private static function _importable( array $type ): bool {

			if( \Nino\Modules\Transfer::clashingKeys( (array) $type['model'] ) !== [] )
				return false;

			if( ( $type['rights']['insert'] ?? false ) === true )
				return true;

			foreach( (array) ( $type['rights']['update'] ?? [] ) as $key => $may )
				if( $may === true && ( ( (array) ( $type['model'][$key] ?? [] ) )['type'] ?? 'string' ) !== 'image' )
					return true;

			return false;
		}

		/**
		 *	Every type that readTypes() lists - those of the features and of the kernel included, as the panel Elements shows
		 *	them - with its key, its title in the language of the workbench, the number of its elements and whether the account
		 *	may import into it (see _importable()), and the most rows one request of the check or the import takes: the browser
		 *	cuts the rows of a file into bundles of that size
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTypes( array &$appData, array &$request ): void {

			if( self::_guard( $appData, $request ) === false )
				return;

			$types = [];

			foreach( \Nino\Elements::readTypes( $appData, [ 'locale' => \Nino\Admin\Admin::sessionLocale( $appData ) ] )['types'] as $type )
				$types[] = [ 'type' => $type['type'], 'title' => $type['title'], 'count' => $type['count'], 'importable' => self::_importable( $type ) ];

			\Nino\Http::ok( $request, [ 'types' => $types, 'batch' => \Nino\Modules\Transfer::BATCH ] );
		}

		/**
		 *	The head and the rows of one type, every cell as text (see \Nino\Modules\Transfer::cell()). One line goes to the
		 *	activity log: the type and the number of elements, nothing of what they hold
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiExport( array &$appData, array &$request ): void {

			if( self::_guard( $appData, $request ) === false )
				return;

			$type = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'type' );
			$model = null;

			foreach( \Nino\Elements::readTypes( $appData )['types'] as $row )
				if( $row['type'] === $type )
					$model = $row['model'];

			if( $model !== null && \Nino\Modules\Transfer::clashingKeys( $model ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'a field key clashes with a column of the file', 'transfer_keys' );
				return;
			}

			// 'full' gives each row the values of the element as stored, 'global' and 'locales': its 'values' hold the text of
			// another language where one is missing, and a file with that text in the wrong column would be read back as a translation
			$list = $model === null ? [ 'ok' => false ] : \Nino\Elements::readList( $appData, $type, [ 'full' => true ] );

			if( $list['ok'] !== true ) {
				\Nino\Http::fail( $request, 404, 'unknown type', 'transfer_type' );
				return;
			}

			$locales = \Nino\Locales::getAvailableLocales( $appData );
			$rows = [];

			foreach( $list['elements'] as $element )
				$rows[] = \Nino\Modules\Transfer::row( $model, $locales, $element );

			\Nino\Activity::record( $appData, 'transfer', 'Export of element type '. $type. ': '. count( $rows ). ' elements' );

			\Nino\Http::ok( $request, [ 'type' => $type, 'columns' => \Nino\Modules\Transfer::columns( $model, $locales ), 'rows' => $rows ] );
		}

		/**
		 *	The type, the head and the rows of a request of 'transfer/check' or 'transfer/apply', every one of them judged as
		 *	foreign: a request that is no list of rows of strings is refused, as are more than Transfer::BATCH rows (a bundle is
		 *	cut so that a request stays short: ten rows in two languages into a type of 2 000 elements with Search took 1.8 s),
		 *	a type the website has not, one with a field the file cannot carry and a head that cannot be read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	array|null								[ 'type' => a row of readTypes(), 'head' => heading(), 'locales' => the languages, 'rows' => list of [ 'line', 'cells', 'was' ] ]; null where the request is answered
		 */
		private static function _batch( array &$appData, array &$request ): ?array {

			if( self::_guard( $appData, $request ) === false )
				return null;

			$data = \Nino\Admin\Admin::postData();
			$type = null;

			foreach( \Nino\Elements::readTypes( $appData, [ 'locale' => \Nino\Admin\Admin::sessionLocale( $appData ) ] )['types'] as $row )
				if( $row['type'] === \Nino\Admin\Admin::postString( $data, 'type' ) )
					$type = $row;

			if( $type === null ) {
				\Nino\Http::fail( $request, 404, 'unknown type', 'transfer_type' );
				return null;
			}

			if( \Nino\Modules\Transfer::clashingKeys( (array) $type['model'] ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'a field key clashes with a column of the file', 'transfer_keys' );
				return null;
			}

			$columns = $data['columns'] ?? null;
			$rows = $data['rows'] ?? null;
			$strings = static fn( mixed $list ): bool => is_array( $list ) === true && array_is_list( $list ) === true && array_filter( $list, 'is_string' ) === $list;

			if( $strings( $columns ) === false || is_array( $rows ) === false || array_is_list( $rows ) === false ) {
				\Nino\Http::fail( $request, 400, 'columns and rows are lists', 'invalid_value' );
				return null;
			}

			// Counted before a row is read: nothing of a bundle that is too long is looked at, and nothing is written
			if( count( $rows ) > \Nino\Modules\Transfer::BATCH ) {
				\Nino\Http::fail( $request, 400, 'at most '. \Nino\Modules\Transfer::BATCH. ' rows in a request', 'transfer_batch', [ \Nino\Modules\Transfer::BATCH ] );
				return null;
			}

			$list = [];

			foreach( $rows as $row )
				if( is_array( $row ) === false || is_int( $row['line'] ?? null ) === false || $strings( $row['cells'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'a row is a line number and a list of cells', 'invalid_value' );
					return null;
				}
				else
					$list[] = [ 'line' => $row['line'], 'cells' => $row['cells'], 'was' => $row['was'] ?? null ];

			$locales = \Nino\Locales::getAvailableLocales( $appData );
			$head = \Nino\Modules\Transfer::heading( (array) $type['model'], $locales, $columns );

			if( $head['ok'] !== true ) {
				\Nino\Http::fail( $request, 400, 'the head has no column uri, or a column twice', 'transfer_columns' );
				return null;
			}

			return [ 'type' => $type, 'head' => $head, 'locales' => $locales, 'rows' => $list ];
		}

		/**
		 *	One row of a batch judged by \Nino\Modules\Transfer::plan(): the same for the preview and for the import. A name
		 *	that an earlier row of the request has is refused: two rows of one file for one element would be two saves of it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$batch				_batch()
		 *	@param		array 		$row					One of its rows
		 *	@param		array 		&$seen				(reference) The names of the rows before this one
		 *
		 *	@return 	array										plan()
		 */
		private static function _plan( array &$appData, array $batch, array $row, array &$seen ): array {

			$name = count( $row['cells'] ) === $batch['head']['count'] ? trim( $row['cells'][$batch['head']['uri']] ) : '';

			if( $name !== '' && isset( $seen[$name] ) === true )
				return [ 'uri' => $name, 'state' => 'refused', 'exists' => false, 'errors' => [ [ 'field' => '', 'locale' => '', 'code' => 'transfer_duplicate', 'params' => [ $name ] ] ], 'changes' => [], 'was' => [ 'global' => [], 'locales' => [] ], 'values' => [ 'global' => [], 'locales' => [] ], 'first' => '' ];

			$seen[$name] = true;

			return \Nino\Modules\Transfer::plan( $appData, $batch['type'], $batch['head'], $batch['locales'], $row['cells'] );
		}

		/**
		 *	An empty list as an empty object, so that the browser reads the values of a row as a map whether it has any or not
		 *
		 *	@param		array 		$map
		 *
		 *	@return 	array|\stdClass
		 */
		private static function _map( array $map ): array|\stdClass {
			return $map === [] ? new \stdClass() : $map;
		}

		/**
		 *	The values of a row as they were stored, for the fields that change: { global: {...}, locales: { de_DE: {...} } }
		 *
		 *	@param		array 		$was					The 'was' of plan()
		 *
		 *	@return 	array
		 */
		private static function _was( array $was ): array {
			return [ 'global' => self::_map( $was['global'] ), 'locales' => self::_map( array_map( [ self::class, '_map' ], $was['locales'] ) ) ];
		}

		/**
		 *	What a row of the preview says: where it stands, what changes in which field and language (old and new as the cell
		 *	of the file shows them), why it is refused, and the values the import has to hold the element against. A callback of a
		 *	type (Hours, the CRM) refuses only where the element is written, and the preview does not say it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiCheck( array &$appData, array &$request ): void {

			$batch = self::_batch( $appData, $request );

			if( $batch === null )
				return;

			$rows = [];
			$seen = [];
			$counts = [ 'new' => 0, 'changed' => 0, 'same' => 0, 'refused' => 0 ];

			foreach( $batch['rows'] as $row ) {

				$plan = self::_plan( $appData, $batch, $row, $seen );
				$counts[$plan['state']]++;
				$rows[] = [ 'line' => $row['line'], 'uri' => $plan['uri'], 'state' => $plan['state'], 'changes' => $plan['changes'], 'errors' => $plan['errors'], 'was' => self::_was( $plan['was'] ) ];
			}

			\Nino\Http::ok( $request, [ 'type' => $batch['type']['type'], 'ignored' => $batch['head']['ignored'], 'rows' => $rows, 'counts' => $counts ] );
		}

		/**
		 *	The values the import holds an element against, from what the browser sent: the value of every field that is to be
		 *	written, as the preview read it. The browser's word is foreign: only the keys of the fields that change are taken, and a
		 *	field that has none is no row to write (a file that was not checked first has nothing to hold the element against)
		 *
		 *	@param		mixed			$was					What the row says
		 *	@param		array 		$needed				The 'was' of plan(): the fields that change, with the values that are stored at the moment
		 *
		 *	@return 	array|null								[ 'global' => field => value, 'locales' => locale => field => value ]; null where a value is missing
		 */
		private static function _stamp( mixed $was, array $needed ): ?array {

			if( is_array( $was ) === false )
				return null;

			$stamp = [ 'global' => [], 'locales' => [] ];

			foreach( array_keys( $needed['global'] ) as $key ) {

				if( is_array( $was['global'] ?? null ) === false || array_key_exists( $key, $was['global'] ) === false )
					return null;

				$stamp['global'][$key] = $was['global'][$key];
			}

			foreach( $needed['locales'] as $locale => $values )
				foreach( array_keys( $values ) as $key ) {

					if( is_array( $was['locales'] ?? null ) === false || is_array( $was['locales'][$locale] ?? null ) === false || array_key_exists( $key, $was['locales'][$locale] ) === false )
						return null;

					$stamp['locales'][$locale][$key] = $was['locales'][$locale][$key];
				}

			return $stamp;
		}

		/**
		 *	Whether the values of a row hold anything: the preview of an element that was there answers at least one field it changes
		 *
		 *	@param		mixed			$was					What the row says
		 *
		 *	@return 	bool
		 */
		private static function _hasStamp( mixed $was ): bool {
			return is_array( $was ) === true && ( ( is_array( $was['global'] ?? null ) === true && $was['global'] !== [] ) || ( is_array( $was['locales'] ?? null ) === true && array_filter( $was['locales'], static fn( mixed $values ): bool => is_array( $values ) === true && $values !== [] ) !== [] ) );
		}

		/**
		 *	What a refusal of save() says of a row: one entry for each field it names, the sentence of the callback where a
		 *	callback refused (elements_vetoed and the codes of the features have no sentence in the workbench but the one they
		 *	bring), the languages and the fields of a 409 as the single entry the sentence of the Elements has
		 *
		 *	@param		array 		$result				The refusal of save()
		 *	@param		string		$locale				The language the save was for
		 *
		 *	@return 	array										A list of [ 'field', 'locale', 'code', 'params' ] and 'error' where the sentence is the callback's
		 */
		private static function _refused( array $result, string $locale ): array {

			$entries = [];
			$code = (string) ( $result['code'] ?? '' );

			if( ( $result['status'] ?? 0 ) === 409 || (array) ( $result['fields'] ?? [] ) === [] )
				$entries[] = [ 'field' => (string) ( $result['field'] ?? '' ), 'locale' => $locale, 'code' => $code, 'params' => (array) ( $result['params'] ?? [] ), 'error' => (string) ( $result['error'] ?? '' ) ];
			else
				foreach( (array) $result['fields'] as $one )
					$entries[] = [ 'field' => (string) ( $one['field'] ?? '' ), 'locale' => $locale, 'code' => (string) ( $one['code'] ?? '' ) !== '' ? (string) $one['code'] : $code, 'params' => [], 'error' => (string) ( $one['error'] ?? '' ) ];

			// The sentences of the codes of the Elements are in the workbench's words; the sentence of a callback is the only one there is
			return array_map( static function( array $entry ): array {
				if( str_starts_with( $entry['code'], 'elements_' ) === true && $entry['code'] !== 'elements_vetoed' )
					unset( $entry['error'] );
				return $entry;
			}, $entries );
		}

		/**
		 *	Save one row with save() alone and say what became of it. The first save carries the fields without a language and the
		 *	fields of the first language that has one; every further language only its own (a field without a language is
		 *	compared with the stored value in every save that carries it, so the second one would find what the first wrote
		 *	and answer 409). A save is one language: where a later one fails, the earlier ones stay and the row says so
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$type					The bare name of the type
		 *	@param		array 		$plan					plan() of a row that is new or changed
		 *	@param		array|null	$stamp				_stamp(); null for a new element
		 *
		 *	@return 	array										[ 'state' => created|updated|changed_since|refused|partial, 'uri' => the name, 'errors' => list, 'saved' => the languages saved ]
		 */
		private static function _write( array &$appData, string $type, array $plan, ?array $stamp ): array {

			$uri = $plan['uri'];
			$saved = [];
			$order = array_values( array_unique( array_merge( [ $plan['first'] ], array_keys( $plan['values']['locales'] ) ) ) );

			foreach( $order as $at => $locale ) {

				$fields = $plan['values']['locales'][$locale] ?? [];
				$was = $stamp['locales'][$locale] ?? [];

				if( $at === 0 ) {
					$fields = $plan['values']['global'] + $fields;
					$was = ( $stamp['global'] ?? [] ) + $was;
				}

				// A new element is inserted by its first save, and a numbered type gives it its name there: the other languages are saves of that name
				$options = $plan['exists'] === false && $at === 0 ? [ 'new' => true ] : ( $plan['exists'] === true ? [ 'was' => $was ] : [] );
				$result = \Nino\Elements::save( $appData, $type, $uri, $locale, $fields, $options );

				if( $result['ok'] !== true ) {

					$state = $at > 0 ? 'partial' : ( ( $result['status'] ?? 0 ) === 409 && ( $result['code'] ?? '' ) === 'elements_changed' ? 'changed_since' : 'refused' );

					return [ 'state' => $state, 'uri' => $uri, 'errors' => self::_refused( $result, $locale ), 'saved' => $saved ];
				}

				$saved[] = $locale;

				// The uri a numbered type assigned is in the element the save answers
				if( $uri === '' )
					$uri = basename( (string) ( $result['element']['.uri'] ?? '' ) );
			}

			return [ 'state' => $plan['exists'] === true ? 'updated' : 'created', 'uri' => $uri, 'errors' => [], 'saved' => $saved ];
		}

		/**
		 *	Import the rows of a bundle, each through save(). The server works everything out from what is stored at the moment of the import and
		 *	takes from the browser only the 'was' of each row - the values the preview read for the fields that change - which
		 *	save() holds the element against: an element that someone changed since is answered 'changed_since' and not
		 *	overwritten. A row without the values for a field it changes is refused: there is no import without the check
		 *
		 *	A row that is new and has no name in a type that numbers its elements has nothing the file could know it by, so
		 *	the same file sent twice makes such a row twice. That is how it stays; every other row of a bundle sent twice is 'same'
		 *	the second time. One line goes to the activity log: the type and the numbers, nothing of what the rows hold
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiApply( array &$appData, array &$request ): void {

			$batch = self::_batch( $appData, $request );

			if( $batch === null )
				return;

			$type = (string) $batch['type']['type'];
			$rows = [];
			$seen = [];
			$counts = [ 'created' => 0, 'updated' => 0, 'same' => 0, 'refused' => 0, 'changed_since' => 0, 'partial' => 0 ];

			foreach( $batch['rows'] as $row ) {

				$plan = self::_plan( $appData, $batch, $row, $seen );
				$result = [ 'state' => 'refused', 'uri' => $plan['uri'], 'errors' => $plan['errors'], 'saved' => [] ];

				if( $plan['state'] === 'same' )
					$result = [ 'state' => 'same', 'uri' => $plan['uri'], 'errors' => [], 'saved' => [] ];
				elseif( $plan['state'] !== 'refused' ) {

					$stamp = $plan['exists'] === true ? self::_stamp( $row['was'], $plan['was'] ) : null;

					// A row that comes with values to hold an element against was read from an element at the check: where it is gone
					// since, the row is held back and not made anew (the form of the Elements panel is answered 404 in that case)
					if( $plan['exists'] === false && self::_hasStamp( $row['was'] ) === true )
						$result = [ 'state' => 'changed_since', 'uri' => $plan['uri'], 'errors' => [ [ 'field' => '', 'locale' => '', 'code' => 'elements_unknown', 'params' => [] ] ], 'saved' => [] ];
					elseif( $plan['exists'] === true && $stamp === null )
						$result['errors'] = [ [ 'field' => '', 'locale' => '', 'code' => 'transfer_stamp', 'params' => [] ] ];
					else
						$result = self::_write( $appData, $type, $plan, $stamp );
				}

				$counts[$result['state']]++;
				$rows[] = [ 'line' => $row['line'] ] + $result;
			}

			\Nino\Activity::record( $appData, 'transfer', 'Import of element type '. $type. ': '. $counts['created']. ' created, '. $counts['updated']. ' updated, '. $counts['same']. ' without change, '. ( $counts['refused'] + $counts['changed_since'] + $counts['partial'] ). ' not saved' );

			\Nino\Http::ok( $request, [ 'type' => $type, 'ignored' => $batch['head']['ignored'], 'rows' => $rows, 'counts' => $counts ] );
		}
	}
}

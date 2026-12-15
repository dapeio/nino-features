<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	Import & export - the elements of a type as a CSV file. The class owns the shape of the file: the columns of a type
	 *	and the text of every cell (the panel in Admin/Admin.php asks for them and the browser writes the file). The
	 *	feature keeps no data, draws nothing on the website and registers nothing in init()
	 */
	class Transfer {

		/**	What separates the values of one cell of an array or of a reference with several targets	*/
		public const string SEPARATOR = ' | ';

		/**	The most rows one request of the check or the import holds: ten rows in two languages saved into a type of 2 000 elements with Search switched on took 1.8 s, twenty-five took 4.5 to 5.5 s	*/
		public const int BATCH = 10;

		/**
		 *	The panels this module answers; the workbench reads them while the feature is on
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array						The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\Transfer\Admin::class ];
		}

		/**
		 *	The field keys of a model that the file cannot carry: 'uri' is the first column and names the element, so a field
		 *	with that key would be a second column of the same name; a key of digits only is an integer-like property name in
		 *	the browser, where the rows are objects, and JavaScript lists those before every other key, which moves the column
		 *	out of its place (and 'uri' from the first one). A type with such a key is not exported, and not imported either
		 *
		 *	@param		array 		$model				The model of a type
		 *
		 *	@return 	array										The keys that clash, [] where the type can be exported
		 */
		public static function clashingKeys( array $model ): array {
			return array_values( array_filter( array_map( 'strval', array_keys( $model ) ), static fn( string $key ): bool => $key === 'uri' || preg_match( '/^\d+$/', $key ) === 1 ) );
		}

		/**
		 *	The head of the file: 'uri', then the fields of the model in its order, each by its key. A field with a language
		 *	has one column for each language of the website, 'title[de_DE]'
		 *
		 *	@param		array 		$model				The model of a type, as readTypes() answers it
		 *	@param		array 		$locales			The languages of the website
		 *
		 *	@return 	array										The names of the columns
		 */
		public static function columns( array $model, array $locales ): array {

			$columns = [ 'uri' ];

			foreach( $model as $key => $field )
				if( ( $field['locale'] ?? false ) === true )
					foreach( $locales as $locale )
						$columns[] = $key. '['. $locale. ']';
				else
					$columns[] = (string) $key;

			return $columns;
		}

		/**
		 *	One element as a row of strings, in the order of columns(). The values are those of the row's 'global' and 'locales'
		 *	of readList( ..., [ 'full' => true ] ): never its 'values', which hold the text of another language where one is
		 *	missing, so that a field with text in one language only is empty in the other
		 *
		 *	@param		array 		$model				The model of a type
		 *	@param		array 		$locales			The languages of the website
		 *	@param		array 		$element			A row of readList() with the option 'full'
		 *
		 *	@return 	array										One string for each column
		 */
		public static function row( array $model, array $locales, array $element ): array {

			$row = [ (string) ( $element['uri'] ?? '' ) ];

			foreach( $model as $key => $field )
				if( ( $field['locale'] ?? false ) === true )
					foreach( $locales as $locale )
						$row[] = self::cell( $field, $element['locales'][$locale][$key] ?? null );
				else
					$row[] = self::cell( $field, $element['global'][$key] ?? null );

			return $row;
		}

		/**
		 *	The text of one value, with fixed patterns: no locale of the server is asked (on musl a locale turns a decimal point
		 *	or a date into something else). A string is as it is stored, a html field as its source; a number has digits and a
		 *	point and never an exponent; a boolean is 1 or 0 and a field that was never set is empty; a datetime is stored
		 *	'2026-12-24T18:30' and is written '2026-12-24 18:30'; an array has its values, a reference the name of the element
		 *	in its type (without '/type/'), several references their names, an image its file name - each list with SEPARATOR
		 *
		 *	A value that holds SEPARATOR itself cannot be told from two values and is written as it is: the cell is not
		 *	changed to hide it, and whoever reads the file back has to decide what such a cell means
		 *
		 *	@param		array 		$field				The model of the field
		 *	@param		mixed			$value				What read() answers for it
		 *
		 *	@return 	string
		 */
		public static function cell( array $field, mixed $value ): string {

			if( $value === null )
				return '';

			$type = (string) ( $field['type'] ?? 'string' );

			if( is_array( $value ) === true )
				return implode( self::SEPARATOR, array_map( static fn( mixed $one ): string => self::cell( [ 'type' => $type === 'element' ? 'element' : 'string' ], $one ), array_values( $value ) ) );

			if( $type === 'element' && is_string( $value ) === true )
				return basename( $value );

			if( $type === 'datetime' && is_string( $value ) === true && preg_match( '/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})$/', $value, $part ) === 1 )
				return $part[1]. ' '. $part[2];

			return self::_scalar( $value );
		}

		/**
		 *	A scalar as text: a boolean 1 or 0, an integer with its digits, a double with a point and no exponent
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	string
		 */
		private static function _scalar( mixed $value ): string {

			if( is_bool( $value ) === true )
				return $value === true ? '1' : '0';

			if( is_int( $value ) === true )
				return (string) $value;

			if( is_float( $value ) === true )
				return self::_decimal( $value );

			return is_string( $value ) === true ? $value : '';
		}

		/**
		 *	A double as digits with a point: the shortest text that reads back as the same number (json_encode() uses
		 *	serialize_precision -1 and never asks the locale), written out where it has an exponent - 1.0e+25 and 1.0e-7
		 *	are no digits a spreadsheet or a person reads as a number - and without a '.0' where the number is whole
		 *
		 *	@param		float			$value
		 *
		 *	@return 	string
		 */
		private static function _decimal( float $value ): string {

			// serialize_precision is a setting of the host: -1 is the shortest text that reads back as the same number
			$was = ini_set( 'serialize_precision', '-1' );
			$text = is_finite( $value ) === true ? json_encode( $value ) : false;

			if( $was !== false )
				ini_set( 'serialize_precision', $was );

			if( is_string( $text ) === false )
				return '';

			if( preg_match( '/^(-?)(\d+)(?:\.(\d+))?[eE]([+-]?\d+)$/', $text, $part ) === 1 ) {

				$digits = $part[2]. $part[3];
				$point = strlen( $part[2] ) + (int) $part[4];

				$text = $part[1]. ( $point <= 0 ? '0.'. str_repeat( '0', -$point ). $digits : ( $point >= strlen( $digits ) ? $digits. str_repeat( '0', $point - strlen( $digits ) ) : substr( $digits, 0, $point ). '.'. substr( $digits, $point ) ) );
			}

			return str_contains( $text, '.' ) === true ? rtrim( rtrim( $text, '0' ), '.' ) : $text;
		}

		/**
		 *	The head of a file read back: where the column 'uri' is, which column is which field of the model and in which language,
		 *	and the columns that are left out with the reason. A column that holds no field of the model, a field of a language
		 *	the website does not have, a field with a language without one in the name (and the other way round) and the column
		 *	of an image field change nothing: an image is set by an upload and never by a name. A file without the column 'uri', or
		 *	with one column twice, cannot be read: the rows would be put on the wrong fields
		 *
		 *	@param		array 		$model				The model of a type, as readTypes() answers it
		 *	@param		array 		$locales			The languages of the website
		 *	@param		array 		$columns			The head of the file, as the browser read it
		 *
		 *	@return 	array										[ 'ok' => bool, 'uri' => the index of the column 'uri', 'fields' => index => [ 'key' => string, 'locale' => string|null ], 'ignored' => list of [ 'column' => string, 'reason' => 'field'|'locale'|'image' ], 'count' => the number of columns ]
		 */
		public static function heading( array $model, array $locales, array $columns ): array {

			$head = [ 'ok' => false, 'uri' => -1, 'fields' => [], 'ignored' => [], 'count' => count( $columns ) ];
			$seen = [];

			foreach( array_values( $columns ) as $index => $column ) {

				$column = (string) $column;

				// An empty name is a column a spreadsheet adds at the end of a row and is no second column of the same name
				if( $column !== '' && isset( $seen[$column] ) === true )
					return $head;

				$seen[$column] = true;

				if( $column === 'uri' ) {
					$head['uri'] = $index;
					continue;
				}

				$key = $column;
				$locale = null;

				if( preg_match( '/^(.+)\[([^\[\]]+)\]$/', $column, $part ) === 1 ) {
					$key = $part[1];
					$locale = $part[2];
				}

				$field = array_key_exists( $key, $model ) === true && is_array( $model[$key] ) === true ? $model[$key] : null;
				$perLocale = $field !== null && ( $field['locale'] ?? false ) === true;
				$reason = '';

				if( $field === null )
					$reason = 'field';
				elseif( $perLocale !== ( $locale !== null ) )
					$reason = ( $field['type'] ?? '' ) === 'image' ? 'image' : 'field';
				elseif( ( $field['type'] ?? '' ) === 'image' )
					$reason = 'image';
				elseif( $locale !== null && in_array( $locale, $locales, true ) === false )
					$reason = 'locale';

				if( $reason !== '' )
					$head['ignored'][] = [ 'column' => $column, 'reason' => $reason ];
				else
					$head['fields'][$index] = [ 'key' => (string) $key, 'locale' => $locale ];
			}

			$head['ok'] = $head['uri'] >= 0;

			return $head;
		}

		/**
		 *	A cell as the value it holds: the apostrophe that csvCell() of the workbench puts before a text that a spreadsheet
		 *	would take for a formula - one that begins, behind blanks, with '=', '+', '-' or '@' - is taken off, once and only
		 *	there: a text that really begins with an apostrophe has none more than it was typed with. Twin of the browser's csvCell()
		 *
		 *	A stored text that itself begins with an apostrophe and a formula sign ("'=x") is written by csvCell() as it is, and
		 *	cannot be told from the text "=x" that got its apostrophe; plan() does not read a cell that is the text of the export
		 *	as it stands, so that such a text is not changed by an import that does not touch it
		 *
		 *	@param		string		$text					The cell as the file holds it
		 *
		 *	@return 	string
		 */
		public static function plain( string $text ): string {
			return preg_match( '/^\'[\t\r\n ]*[=+\-@]/', $text ) === 1 ? substr( $text, 1 ) : $text;
		}

		/**
		 *	The value of one cell, with fixed patterns and never the locale of the server: the twin of cell(), which writes what this
		 *	reads. An empty cell empties the field: '' for a text, null for a number, [] for a list, false for a yes or no, '' for a
		 *	reference. A number is digits with a sign, a double also takes a comma as its point (a dot and a comma together are
		 *	no number: a thousands mark is not guessed), a yes or no is 1, 0, ja, nein, yes, no, true or false in any case, a date is
		 *	'2026-12-24' or '24.12.2026', a datetime '2026-12-24 18:30', '2026-12-24T18:30' or '24.12.2026 18:30' and is kept as the
		 *	form saves it, '2026-12-24T18:30'; an array and a reference with several targets are split at SEPARATOR with the blanks
		 *	of every value taken off and the empty ones dropped; a reference is the name of an element of the type the field
		 *	points into, which has to be there; a text with 'html' goes through the same sanitising save() makes, so that the value
		 *	is the one that would be stored. The options and the maxlength of a text are held here: save() asks neither
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$field				The model of the field
		 *	@param		string		$text					The cell, as plain() leaves it
		 *
		 *	@return 	array										[ 'ok' => true, 'value' => the value ], or [ 'ok' => false, 'code' => 'transfer_value'|'transfer_reference', 'expected' => what the cell should look like ]
		 */
		public static function read( array &$appData, array $field, string $text ): array {

			$type = (string) ( $field['type'] ?? 'string' );
			$bad = static fn( string $expected, string $code = 'transfer_value' ): array => [ 'ok' => false, 'code' => $code, 'expected' => $expected ];
			$good = static fn( mixed $value ): array => [ 'ok' => true, 'value' => $value ];
			$trimmed = trim( $text );

			switch( $type ) {

				case 'integer':

					if( $trimmed === '' )
						return $good( null );

					if( preg_match( '/^([+-]?)(\d+)$/', $trimmed, $part ) !== 1 )
						return $bad( '-12' );

					// "+5" and "007" are numbers, a digit string too long for an integer is none
					$int = filter_var( ( $part[1] === '-' && ltrim( $part[2], '0' ) !== '' ? '-' : '' ). ( ltrim( $part[2], '0' ) === '' ? '0' : ltrim( $part[2], '0' ) ), FILTER_VALIDATE_INT );

					return $int === false ? $bad( '-12' ) : $good( $int );

				case 'double':

					if( $trimmed === '' )
						return $good( null );

					$number = preg_match( '/^[+-]?(?:\d+(?:[.,]\d+)?|[.,]\d+)$/', $trimmed ) === 1 ? (float) str_replace( ',', '.', $trimmed ) : null;

					return $number !== null && is_finite( $number ) === true ? $good( $number ) : $bad( '1.5' );

				case 'boolean':

					$word = strtolower( $trimmed );

					if( in_array( $word, [ '1', 'ja', 'yes', 'true' ], true ) === true )
						return $good( true );

					// An empty cell is no: a yes or no cannot be emptied, and a field that was never set is exported empty
					return in_array( $word, [ '', '0', 'nein', 'no', 'false' ], true ) === true ? $good( false ) : $bad( '1, 0' );

				case 'date':

					if( $trimmed === '' )
						return $good( '' );

					$day = self::_day( $trimmed );

					return $day === null ? $bad( '2026-12-24' ) : $good( $day );

				case 'datetime':

					if( $trimmed === '' )
						return $good( '' );

					if( preg_match( '/^(\d{4}-\d{2}-\d{2})[ T](\d{2}):(\d{2})$/', $trimmed, $part ) !== 1 && preg_match( '/^(\d{1,2}\.\d{1,2}\.\d{4}) (\d{1,2}):(\d{2})$/', $trimmed, $part ) !== 1 )
						return $bad( '2026-12-24 18:30' );

					$day = self::_day( $part[1] );

					return $day === null || (int) $part[2] > 23 || (int) $part[3] > 59 ? $bad( '2026-12-24 18:30' ) : $good( $day. 'T'. sprintf( '%02d:%02d', (int) $part[2], (int) $part[3] ) );

				case 'array':

					return $good( self::_list( $text ) );

				case 'element':

					$names = \Nino\Elements::isMultiElement( $field ) === true ? self::_list( $text ) : ( $trimmed === '' ? [] : [ $trimmed ] );
					$target = trim( (string) ( $field['elementType'] ?? '' ), '/' );
					$uris = [];

					foreach( $names as $name ) {

						// The file holds the name of an element in the type the field points into, as cell() writes it. '*' is the bucket of the defaults, which read() answers as an element
						if( self::_refusesName( $name ) === true )
							return $bad( 'name' );

						// A target is looked for among the elements that are stored: the elements of the same file are no target before they are saved
						if( \Nino\Elements::read( $appData, $target, $name )['ok'] !== true )
							return $bad( '/'. $target. '/'. $name, 'transfer_reference' );

						$uris[] = '/'. $target. '/'. $name;
					}

					return $good( \Nino\Elements::isMultiElement( $field ) === true ? $uris : ( $uris[0] ?? '' ) );

				case 'image':

					// An image is set by an upload: a column of one is left out, and never reaches this
					return $bad( '' );
			}

			if( ( $field['html'] ?? false ) === true )
				return $good( \Nino\Html::sanitizeHtml( $text, \Nino\Html::fieldFormat( $field ) ) );

			if( isset( $field['options'] ) === true && is_array( $field['options'] ) === true && $text !== '' && in_array( $text, array_map( 'strval', $field['options'] ), true ) === false )
				return $bad( implode( ', ', array_map( 'strval', $field['options'] ) ) );

			if( isset( $field['maxlength'] ) === true && is_int( $field['maxlength'] ) === true && mb_strlen( $text ) > $field['maxlength'] )
				return $bad( '≤ '. $field['maxlength'] );

			return $good( $text );
		}

		/**
		 *	One row of the file held against the element it names, without writing anything: what the element would become and
		 *	whether the row may be saved. The element is read as it is stored at the moment, so that the answer is the same for the preview
		 *	and for the import, which asks the same question. A field that is as exported (its cell is the text cell() writes for the
		 *	stored value) is not read at all, so that a value the form would not take - an old date, an option that is gone -
		 *	does not refuse a row that changes nothing else
		 *
		 *	The element is 'new' where its name is not there (a name of a type with numbers, or none, only where the type numbers
		 *	its elements), 'changed' where a field differs by same(), 'same' where none does and 'refused' where a cell is no
		 *	value of its field, a reference has no target, a required field would be empty or the account may not do it. The
		 *	rights are those of \Nino\Elements::rights(), and only a field that changes needs its right
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$type					A row of readTypes(): 'type', 'model', 'rights', 'autoincrement'
		 *	@param		array 		$head					heading() of the file
		 *	@param		array 		$locales			The languages of the website, in their order
		 *	@param		array 		$cells				The cells of the row, as many as the head has
		 *
		 *	@return 	array										[ 'uri' => the name as the row gave it, 'state' => 'new'|'changed'|'same'|'refused', 'exists' => bool, 'errors' => list of [ 'field', 'locale', 'code', 'params' ], 'changes' => list of [ 'field', 'locale', 'old', 'new' ] as cells, 'was' => [ 'global' => field => value, 'locales' => locale => field => value ] the stored values of the fields that change, 'values' => the same shape with the values to write, 'first' => the language the first save is made in ]
		 */
		public static function plan( array &$appData, array $type, array $head, array $locales, array $cells ): array {

			$model = (array) $type['model'];
			$plan = [ 'uri' => '', 'state' => 'refused', 'exists' => false, 'errors' => [], 'changes' => [], 'was' => [ 'global' => [], 'locales' => [] ], 'values' => [ 'global' => [], 'locales' => [] ], 'first' => '' ];
			$refuse = static function( array $plan, string $code, string $field = '', string $locale = '', array $params = [] ): array {
				$plan['errors'][] = [ 'field' => $field, 'locale' => $locale, 'code' => $code, 'params' => $params ];
				return $plan;
			};

			if( count( $cells ) !== $head['count'] )
				return $refuse( $plan, 'transfer_columns' );

			$name = trim( (string) $cells[$head['uri']] );
			$plan['uri'] = $name;
			$numbered = ( $type['autoincrement'] ?? false ) === true;
			// '*' is the bucket of the defaults, which read() answers as an element: a name that no element can have is not looked for
			$read = $name === '' || self::_refusesName( $name ) === true ? null : \Nino\Elements::read( $appData, (string) $type['type'], $name );
			$read = is_array( $read ) === true && $read['ok'] === true ? $read : null;
			$exists = $read !== null;

			// Without a name the element is new and the type numbers it; with one that is not there it is new where the type
			// names its elements, and a type with numbers hands them out itself, so a number nobody has is a mistake of the file
			if( $exists === false && ( $numbered === true ? $name !== '' : ( preg_match( '/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $name ) !== 1 || self::_refusesName( $name, true ) === true ) ) )
				return $refuse( $plan, 'transfer_uri' );

			$plan['exists'] = $exists;
			$given = [];

			foreach( $head['fields'] as $index => $map ) {

				$key = $map['key'];
				$locale = $map['locale'];
				$field = (array) $model[$key];
				$text = self::plain( (string) $cells[$index] );
				$old = $exists === false ? null : ( $locale === null ? ( $read['global'][$key] ?? null ) : ( $read['locales'][$locale][$key] ?? null ) );

				// The cell as the file holds it counts as well as the one after plain(): a stored text that begins with an apostrophe
				// and a formula sign ("'=x") is written by the export as it is, since csvCell() puts none before a text that begins
				// with an apostrophe, and plain() would take that one off
				$shown = self::cell( $field, $old );

				if( $exists === true && ( self::_sameText( $text, $shown ) === true || self::_sameText( (string) $cells[$index], $shown ) === true ) )
					continue;

				$value = self::read( $appData, $field, $text );
				$column = $locale === null ? $key : $key. '['. $locale. ']';

				if( $value['ok'] !== true ) {
					$plan = $refuse( $plan, $value['code'], $key, (string) $locale, [ $column, $value['expected'] ] );
					continue;
				}

				// The rules of a value that save() makes as well: the lists of a field and what a reference may point to. The type of the value is the one read() made
				if( $value['value'] !== null && self::same( $field, $old, $value['value'] ) === false && ( $error = \Nino\Elements::valueError( $field, $value['value'], $key ) ) !== null ) {
					$plan = $refuse( $plan, str_starts_with( $error, 'Element reference' ) === true ? 'elements_reference' : ( str_starts_with( $error, 'Wrong var type' ) === true ? 'elements_wrong_type' : 'elements_value_refused' ), $key, (string) $locale, [ $key ] );
					continue;
				}

				$given[] = [ 'key' => $key, 'locale' => $locale, 'field' => $field, 'old' => $old, 'value' => $value['value'] ];
			}

			foreach( $given as $one ) {

				$differs = self::same( $one['field'], $one['old'], $one['value'] ) === false;

				// A new element needs a required yes or no even where it says no: the write asks for the key
				$required = ( $one['field']['required'] ?? false ) === true && ( $one['field']['type'] ?? '' ) === 'boolean' && $one['value'] !== null;

				if( $differs === false && ( $exists === true || $required === false ) )
					continue;

				if( $one['locale'] === null )
					$plan['values']['global'][$one['key']] = $one['value'];
				else
					$plan['values']['locales'][$one['locale']][$one['key']] = $one['value'];

				if( $differs === false )
					continue;

				$plan['changes'][] = [ 'field' => $one['key'], 'locale' => (string) $one['locale'], 'old' => self::cell( $one['field'], $one['old'] ), 'new' => self::cell( $one['field'], $one['value'] ) ];

				if( $exists === true )
					if( $one['locale'] === null )
						$plan['was']['global'][$one['key']] = $one['old'];
					else
						$plan['was']['locales'][$one['locale']][$one['key']] = $one['old'];
			}

			// The language the first save is made in: the first one of the website that has a field of its own to write; for
			// global fields alone, one that holds the element (a save in a language it is not in would leave an empty entry)
			$written = array_values( array_filter( $locales, static fn( string $locale ): bool => isset( $plan['values']['locales'][$locale] ) === true ) );
			$held = $exists === true ? array_values( array_intersect( $locales, array_keys( (array) $read['raw'] ) ) ) : [];
			$plan['first'] = (string) ( $written[0] ?? $held[0] ?? $locales[0] ?? '' );

			// The rights: a new element needs the right to add one, and every field that is written the right to change it
			if( $exists === false && ( $type['rights']['insert'] ?? false ) !== true )
				$plan = $refuse( $plan, 'elements_insert_not_allowed' );

			$keys = array_keys( $plan['values']['global'] );

			foreach( $plan['values']['locales'] as $values )
				$keys = array_merge( $keys, array_keys( $values ) );

			foreach( array_unique( array_map( 'strval', $keys ) ) as $key )
				if( ( $type['rights']['update'][$key] ?? false ) !== true )
					$plan = $refuse( $plan, 'elements_fields_not_allowed', $key, '', [ $key ] );

			// A required field that is empty is refused by the write: one that is emptied, and for a new element every one the first save does not give
			$requires = static fn( array $field ): bool => ( $field['required'] ?? false ) === true && ( $field['type'] ?? '' ) !== 'image';

			if( $exists === true ) {

				foreach( array_merge( [ '' => $plan['values']['global'] ], $plan['values']['locales'] ) as $locale => $values )
					foreach( $values as $key => $value )
						if( $requires( (array) $model[$key] ) === true && self::_empty( (array) $model[$key], $value ) === true )
							$plan = $refuse( $plan, 'elements_missing_key', (string) $key, (string) $locale, [ (string) $key ] );
			}
			else
				foreach( $model as $key => $field ) {

					$perLocale = ( $field['locale'] ?? false ) === true;
					$bucket = $perLocale === true ? ( $plan['values']['locales'][$plan['first']] ?? [] ) : $plan['values']['global'];

					if( $requires( (array) $field ) === true && ( array_key_exists( $key, $bucket ) === false || self::_empty( (array) $field, $bucket[$key] ) === true ) )
						$plan = $refuse( $plan, 'elements_missing_key', (string) $key, $perLocale === true ? $plan['first'] : '', [ (string) $key ] );
				}

			$plan['state'] = $plan['errors'] !== [] ? 'refused' : ( $exists === false ? 'new' : ( $plan['changes'] !== [] ? 'changed' : 'same' ) );

			return $plan;
		}

		/**
		 *	Whether a name cannot be the name of an element: none, '*' (the row of the defaults, which read() answers as an element) and one
		 *	with a '/'; for the name of a new element also '.' and '..', a control character, U+0085, U+202E and bytes that are no UTF-8.
		 *	Twin of \Nino\Elements::refusesName() of the kernel, whose rule this is word for word
		 *
		 *	@param		string		$slug					The name within the type
		 *	@param		bool			$forNew				The name of a new element
		 *
		 *	@return 	bool										true where the name is refused
		 */
		private static function _refusesName( string $slug, bool $forNew = false ): bool {
			return $slug === '' || $slug === '*' || str_contains( $slug, '/' ) === true
				|| ( $forNew === true && ( $slug === '.' || $slug === '..' || preg_match( '/^[^\x00-\x1f\x7f\x{85}\x{202e}]+$/u', $slug ) !== 1 ) );
		}

		/**
		 *	The values of a list cell: split at SEPARATOR, the blanks of every value taken off, the empty ones dropped
		 *
		 *	@param		string		$text
		 *
		 *	@return 	array
		 */
		private static function _list( string $text ): array {
			return array_values( array_filter( array_map( 'trim', explode( self::SEPARATOR, $text ) ), static fn( string $value ): bool => $value !== '' ) );
		}

		/**
		 *	A date as '2026-12-24', from that form or from '24.12.2026' (one digit for a day or a month is read too); null for a
		 *	day the calendar does not have
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string|null
		 */
		private static function _day( string $text ): ?string {

			if( preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $text, $part ) === 1 )
				$parts = [ (int) $part[1], (int) $part[2], (int) $part[3] ];
			elseif( preg_match( '/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $text, $part ) === 1 )
				$parts = [ (int) $part[3], (int) $part[2], (int) $part[1] ];
			else
				return null;

			return checkdate( $parts[1], $parts[2], $parts[0] ) === true && $parts[0] > 0 ? sprintf( '%04d-%02d-%02d', $parts[0], $parts[1], $parts[2] ) : null;
		}

		/**
		 *	Whether two values of a field read the same, by the rule of the Elements (a stamp compares like this): nothing and ''
		 *	for a text, a date or a picture; nothing and false for a yes or no; 5 and 5.0; nothing and an empty list. The value
		 *	the file holds is compared with the one the element holds, so that an element exported and imported as it was is the same
		 *
		 *	@param		array 		$field				The model of the field
		 *	@param		mixed			$one
		 *	@param		mixed			$other
		 *
		 *	@return 	bool
		 */
		public static function same( array $field, mixed $one, mixed $other ): bool {
			return self::_comparable( $field, $one ) === self::_comparable( $field, $other );
		}

		/**
		 *	One value in the form two values of a field are compared in (see same())
		 *
		 *	@param		array 		$field
		 *	@param		mixed			$value
		 *
		 *	@return 	mixed
		 */
		private static function _comparable( array $field, mixed $value ): mixed {

			$type = (string) ( $field['type'] ?? '' );
			$list = $type === 'array' || \Nino\Elements::isMultiElement( $field ) === true;

			if( $type === 'boolean' )
				return $value === true || $value === 1 || $value === '1';

			if( ( $type === 'integer' || $type === 'double' ) && ( is_int( $value ) === true || is_float( $value ) === true || ( is_string( $value ) === true && is_numeric( $value ) === true ) ) ) {

				$number = $value + 0;

				if( abs( $number ) >= 9007199254740992.0 )
					return (float) $number;

				return is_float( $number ) === true && floor( $number ) === $number ? (int) $number : $number;
			}

			if( $value === null )
				return $list === true ? '[]' : '';

			if( is_string( $value ) === true && $list === false )
				return $value;

			$json = json_encode( $value, JSON_INVALID_UTF8_SUBSTITUTE );

			return $json === false ? serialize( $value ) : $json;
		}

		/**
		 *	Whether a value is empty for the rule of a required field: nothing, an empty text, an empty list; a yes or no and a
		 *	number are there where they are not null
		 *
		 *	@param		array 		$field
		 *	@param		mixed			$value
		 *
		 *	@return 	bool
		 */
		private static function _empty( array $field, mixed $value ): bool {

			if( $value === null )
				return true;

			if( in_array( $field['type'] ?? '', [ 'boolean', 'integer', 'double' ], true ) === true )
				return false;

			return is_array( $value ) === true ? count( $value ) === 0 : $value === '';
		}

		/**
		 *	The text of two cells compared for "nothing changed": the lines of a cell may end in CRLF, CR or LF (a spreadsheet
		 *	writes what it likes, csvCell() of the workbench writes LF), and a text with another one is not another text
		 *
		 *	@param		string		$one
		 *	@param		string		$other
		 *
		 *	@return 	bool
		 */
		private static function _sameText( string $one, string $other ): bool {
			return str_replace( [ "\r\n", "\r" ], "\n", $one ) === str_replace( [ "\r\n", "\r" ], "\n", $other );
		}
	}
}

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
	}
}

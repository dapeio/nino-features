<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	/**
	 *	CrmDocuments\Items		What the owner sells, read from the elements of the type /crm-items. The items are made, changed and removed in
	 *								the screen Values of the surface (its tab Items) and in the Elements panel (the surface drives the panel's own actions for this type, see
	 *								the core's Values) and a page of the site may draw them; this class only reads them, in the site's native
	 *								language and with \Nino\Elements::getElementWithFallback(), so a field that has no text in it shows the
	 *								text of another language. A line of a document copies the words and numbers of an item when the editor
	 *								adds it and never follows the element afterwards.
	 *
	 *								An item may name a division (the field division, the key of an element of the type /crm-divisions of the core; '' is every division). The editor of a draft offers the items that fit its division, the ones
	 *								for every division and the ones of the draft's own: fits(). A project whose type has no such field - the install unit is add-only - reads every item as one for every division. What is stored
	 *								as the division of an item is a key or '': a key that no division has any more stays on the item and fits only a draft of exactly that key and a draft that has none. The value is checked at both doors
	 *								of the type, which ask divisionRefused(): the endpoint of the CRM (the hook '/crm/element/check') and the kernel (the hooks of the type for an insert and an update, which also see the Elements panel). A key the
	 *								item has already stays valid as long as the write does not change it; any other key must be one of a division that is there. The two doors read the type file and never an element: the kernel
	 *								asks them while it holds the lock of the type.
	 *
	 *								The type itself is brought by the install unit of the module (install/crm-items.php, applied when the feature is activated): missing() says whether it is there, and while it is not, list() has nothing.
	 *								Reading a type that is not there is an error of the kernel, which is why the type is asked for first.
	 */
	class Items {

		// The element type, and the file the kernel keeps it in
		public const string TYPE = '/crm-items';
		private const string FILE = '/elements/crm-items.php';

		// The hooks of the kernel for a write of the type: the check of an insert and of an update
		private const string WRITE = '/nino/elements/crm-items';

		// The longest value of a number in hundredths, beyond which a line refuses the price in any case
		private const int LIMIT = Money::MAX_PRICE + 1;

		/**
		 *	Whether the type is not there
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function missing( array &$appData ): bool {

			return \Nino\Filesystem::fileExists( $appData, self::FILE ) === false;
		}

		/**
		 *	Whether the type has the field unit_code: a project that had the type before the field came keeps the type as it was (the install unit is add-only)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function hasUnitCode( array &$appData ): bool {

			return self::missing( $appData ) === false && isset( \Nino\Elements::getElementModel( $appData, self::TYPE )['unit_code'] ) === true;
		}

		/**
		 *	Enter the checks of the division of an item: the hook of the endpoint of the CRM and the two hooks of the kernel for a write of the type. Nothing is read or written
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function register( array &$appData ): void {

			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Values::CHECK, [ self::class, 'callbackCheck' ] );
			\Nino\Callbacks::registerCallback( $appData, self::WRITE. '/insert', [ self::class, 'callbackWrite' ] );
			\Nino\Callbacks::registerCallback( $appData, self::WRITE. '/update', [ self::class, 'callbackWrite' ] );
		}

		/**
		 *	Whether an item fits a division: the item is for every division, the draft has none, or both name the same key
		 *
		 *	@param		string		$item					The division of the item
		 *	@param		string		$division			The division of the draft; '' is none
		 *
		 *	@return 	bool
		 */
		public static function fits( string $item, string $division ): bool {

			return $item === '' || $division === '' || $item === $division;
		}

		/**
		 *	Whether the division a write gives an item is refused: it is no text, or it is neither '', nor the one the item has stored already, nor the key of a division that is there. Reads the type file, never an element
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The name of the element
		 *	@param		mixed			$division			What the write holds as the division
		 *
		 *	@return 	bool
		 */
		public static function divisionRefused( array &$appData, string $id, mixed $division ): bool {

			if( is_string( $division ) === false )
				return true;

			$stored = self::stored( $appData )[$id]['division'] ?? '';

			return $division !== '' && $division !== $stored && \Nino\Modules\Crm\Divisions::known( $appData, $division ) === false;
		}

		/**
		 *	How many items name a division
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	int
		 *
		 *	@throws		\UnexpectedValueException		Where the type file is there and is no list of items: a caller that decides by the answer treats it as in use
		 */
		public static function naming( array &$appData, string $key ): int {

			if( $key === '' || self::missing( $appData ) === true )
				return 0;

			return count( array_filter( self::stored( $appData ), static fn( array $fields ): bool => ( $fields['division'] ?? '' ) === $key ) );
		}

		/**
		 *	'/crm/element/check': the division of an item the screen of the values saves is refused with 400 crm_documents_item_division at the field division where it is none of the above (divisionRefused())
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				type, data and refusal
		 *
		 *	@return 	void
		 */
		public static function callbackCheck( array &$appData, array &$args ): void {

			if( ( $args['type'] ?? null ) !== 'crm-items' || is_array( $args['data'] ?? null ) === false || is_array( $args['data']['fields'] ?? null ) === false || array_key_exists( 'division', $args['data']['fields'] ) === false )
				return;

			if( self::divisionRefused( $appData, is_string( $args['data']['uri'] ?? null ) === true ? $args['data']['uri'] : '', $args['data']['fields']['division'] ) === true )
				$args['refusal'] = [ 'status' => 400, 'message' => 'there is no such division', 'code' => 'crm_documents_item_division', 'params' => [], 'field' => 'division' ];
		}

		/**
		 *	The veto of the kernel for an insert and an update in the type ('/nino/elements/crm-items/insert' and '.../update'): the Elements panel of the workbench is asked what the endpoint of the CRM is. Only an item whose write holds
		 *	a division is looked at
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$typeData		The type file after the write
		 *
		 *	@return 	mixed											false vetoes; the type file otherwise
		 */
		public static function callbackWrite( array &$appData, mixed &$typeData ): mixed {

			if( is_array( $typeData ) === false || is_array( $typeData['*'] ?? null ) === false )
				return $typeData;

			foreach( $typeData['*'] as $id => $fields ) {

				if( $id === '*' || is_array( $fields ) === false || array_key_exists( 'division', $fields ) === false )
					continue;

				if( self::divisionRefused( $appData, (string) $id, $fields['division'] ) === true ) {
					trigger_error( sprintf( \Nino\Modules\Crm\Surface\Texts::word( $appData, 'veto.item-division' ), (string) $id ) );
					return false;
				}
			}

			return $typeData;
		}

		/**
		 *	The items in the order of their field sort, in the native language
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$search				Part of the title (case does not matter, no wildcards)
		 *	@param		bool			$activeOnly		Leave out the items whose field hidden is on (the row's active is its opposite)
		 *	@param		string		$division			The division of the draft the items are for; the items that fit it (fits()), all of them for ''
		 *
		 *	@return 	array											id, title, description, unit, unit_code, price (cents), vat (hundredths), active, sort, division of each
		 */
		public static function list( array &$appData, string $search = '', bool $activeOnly = true, string $division = '' ): array {

			if( self::missing( $appData ) === true )
				return [];

			$native = \Nino\Locales::getNativeLocale( $appData );
			$hits = \Nino\Elements::queryElements( $appData, self::TYPE, $activeOnly === true ? [ 'hidden' => '0' ] : [], $native, [], [ 'sort' => 'sort' ] );
			$search = trim( $search );
			$items = [];

			foreach( $hits as $hit ) {

				$element = \Nino\Elements::getElementWithFallback( $appData, (string) $hit['.uri'], $native );

				if( $element === false )
					continue;

				$item = self::shape( $element );

				if( self::fits( $item['division'], $division ) === true && ( $search === '' || mb_stripos( $item['title'], $search, 0, 'UTF-8' ) !== false ) )
					$items[] = $item;
			}

			return $items;
		}

		/**
		 *	Every item, hidden ones too, in the order of their field sort, with its words in each language of the site - exactly what the
		 *	element holds in that language, without the fallback to another (a language that has no text shows empty, which is what the
		 *	Elements panel shows as well). The numbers are global
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											id, sort (null for an item that has none), unit_code, division, price (cents), vat (hundredths), active and words ( locale => title, description, unit ) of each
		 */
		public static function all( array &$appData ): array {

			if( self::missing( $appData ) === true )
				return [];

			$locales = \Nino\Locales::getAvailableLocales( $appData );
			$hits = \Nino\Elements::queryElements( $appData, self::TYPE, [], '*', [], [ 'sort' => 'sort' ] );
			$items = [];

			foreach( is_array( $hits ) === true ? $hits : [] as $hit ) {

				$uri = (string) $hit['.uri'];
				$first = \Nino\Elements::getElement( $appData, $uri, '*' );

				if( is_array( $first ) === false )
					continue;

				$item = self::shape( $first + [ '.uri' => $uri ] );
				$words = [];

				foreach( $locales as $locale ) {

					$element = \Nino\Elements::getElement( $appData, $uri, (string) $locale );
					$words[$locale] = self::shape( is_array( $element ) === true ? $element + [ '.uri' => $uri ] : [ '.uri' => $uri ] );
					$words[$locale] = array_intersect_key( $words[$locale], [ 'title' => 1, 'description' => 1, 'unit' => 1 ] );
				}

				$items[] = [ 'id' => $item['id'], 'sort' => is_int( $first['sort'] ?? null ) === true ? $item['sort'] : null, 'unit_code' => $item['unit_code'], 'division' => $item['division'], 'price' => $item['price'], 'vat' => $item['vat'], 'active' => $item['active'], 'words' => $words ];
			}

			return $items;
		}

		/**
		 *	One item
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The name of the element, the last part of its uri
		 *
		 *	@return 	array|null								As list() has it; null for none
		 */
		public static function get( array &$appData, string $id ): ?array {

			if( self::missing( $appData ) === true )
				return null;

			$element = \Nino\Elements::getElementWithFallback( $appData, self::TYPE. '/'. $id, \Nino\Locales::getNativeLocale( $appData ) );

			return $element === false ? null : self::shape( $element );
		}

		/**
		 *	@param		array 		$element			As getElementWithFallback() answers it
		 *
		 *	@return 	array
		 */
		private static function shape( array $element ): array {

			$text = static fn( mixed $value ): string => is_string( $value ) === true ? trim( $value ) : '';

			return [
				'id'          => (string) \Nino\Elements::getElementUriFromUri( (string) $element['.uri'] ),
				'title'       => $text( $element['title'] ?? '' ),
				'description' => $text( $element['description'] ?? '' ),
				'unit'        => $text( $element['unit'] ?? '' ),
				'unit_code'   => in_array( $element['unit_code'] ?? null, Lines::UNIT_CODES, true ) === true ? $element['unit_code'] : '',
				'price'       => self::hundredths( $element['price'] ?? 0 ),
				'vat'         => self::hundredths( $element['vat'] ?? 0 ),
				'active'      => ( $element['hidden'] ?? false ) !== true,
				'sort'        => is_int( $element['sort'] ?? null ) === true ? $element['sort'] : 0,
				'division'    => is_string( $element['division'] ?? null ) === true ? $element['division'] : '',
			];
		}

		/**
		 *	The fields of every item as the type file holds them, for all languages
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											id => fields; none where the file is not there
		 *
		 *	@throws		\UnexpectedValueException		Where the file is there and holds no array
		 */
		private static function stored( array &$appData ): array {

			$file = \Nino\Filesystem::getFileContent( $appData, self::FILE, [] );

			if( is_array( $file ) === false )
				throw new \UnexpectedValueException( 'CrmDocuments: the type of the items is no list' );

			$bucket = is_array( $file['*'] ?? null ) === true ? $file['*'] : [];
			unset( $bucket['*'] );

			return array_filter( $bucket, 'is_array' );
		}

		/**
		 *	A number of the element in hundredths: euros in cents, percent in hundredths of a percent. Rounded half away from zero, and
		 *	kept inside the range a line takes, so that the line refuses what is beyond it
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	int
		 */
		private static function hundredths( mixed $value ): int {

			if( is_int( $value ) === false && is_float( $value ) === false )
				return 0;

			return (int) max( -self::LIMIT, min( self::LIMIT, round( $value * 100 ) ) );
		}
	}
}

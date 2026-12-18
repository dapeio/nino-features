<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Categories		The fixed list of the categories of an entry, in the order of the annex of the income statement: the key, the kind it belongs to (expense or income), the percent of an amount that counts (share) and whether the category counts
	 *								at all (counts) and whether an entry of it is expected to have an attachment (receipt). It is a list of the code and not of the data: nobody adds a category, and the title of each is a text of the surface (Surface/text), never a text of this class. An entry copies the share of its category when it
	 *								is made and when its category changes, so that a later change of the list leaves the entries as they were.
	 *
	 *								assets (an acquisition of fixed assets) counts for nothing: it is listed and not summed, the depreciation is a line of its own. hospitality counts for 70 percent.
	 *
	 *	@package						Dape/Nino
	 */
	class Categories {

		/**	The kinds of an entry	*/
		public const array KINDS = [ 'expense', 'income' ];

		/**	key => kind, share (percent that counts), counts (whether the category is summed) and receipt (whether an entry of it has a file to show: a depreciation, an allowance, a mileage, a day of the home office and a private use are figures with no invoice)	*/
		private const array LIST = [
			'goods' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'services' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'staff' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'assets' => [ 'kind' => 'expense', 'share' => 100, 'counts' => false, 'receipt' => true ],
			'depreciation' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => false ],
			'low-value' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'rent' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'premises' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'home-office' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => false ],
			'telecom' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'travel' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'meals-allowance' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => false ],
			'training' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'advice' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'leasing' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'repairs' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'insurance' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'it' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'supplies' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'shipping' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'advertising' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'interest' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'vat-paid' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'gifts' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'hospitality' => [ 'kind' => 'expense', 'share' => 70, 'counts' => true, 'receipt' => true ],
			'vehicle' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'transport' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'mileage' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => false ],
			'other' => [ 'kind' => 'expense', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'income' => [ 'kind' => 'income', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'vat-refund' => [ 'kind' => 'income', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'asset-sale' => [ 'kind' => 'income', 'share' => 100, 'counts' => true, 'receipt' => true ],
			'private-use' => [ 'kind' => 'income', 'share' => 100, 'counts' => true, 'receipt' => false ],
		];

		/**
		 *	@param		string		$key
		 *
		 *	@return 	array|null								key, kind, share and counts; null for a key that is none
		 */
		public static function of( string $key ): ?array {

			return array_key_exists( $key, self::LIST ) === true ? [ 'key' => $key ] + self::LIST[$key] : null;
		}

		/**
		 *	@param		string		$kind
		 *	@param		string		$key
		 *
		 *	@return 	bool											Whether the key is a category of that kind
		 */
		public static function known( string $kind, string $key ): bool {

			return array_key_exists( $key, self::LIST ) === true && self::LIST[$key]['kind'] === $kind;
		}

		/**
		 *	@return 	array											The keys of the categories whose entries are expected to have an attachment, in the order of the list
		 */
		public static function expecting(): array {

			return array_keys( array_filter( self::LIST, static fn( array $one ): bool => $one['receipt'] === true ) );
		}

		/**
		 *	@return 	array											Every category in the order of the list, each as of() gives it
		 */
		public static function all(): array {

			return array_map( static fn( string $key ): array => [ 'key' => $key ] + self::LIST[$key], array_keys( self::LIST ) );
		}
	}
}

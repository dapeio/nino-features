<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Surface		What the package gives the page /crm besides its words: its part of the data block, which the script reads with kit.data( 'crm-expenses' ). An account that lacks the permission of the CRM or the one of the panel
	 *						gets allowed: false and nothing else - no category, no year, no figure. An account with both gets allowed: true, today (the day of the clock), the categories (key, kind, counts, share, receipt - no title: the titles are words of
	 *						the surface), the years that have entries (newest first), the categories used last for each kind (up to five, the one written last first), pdf (whether the package of the PDF is on, which the overview of the card needs), zip (whether php has the zip extension, which the package for the adviser needs) and receipts: the most bytes one file may have for the page and the most files an entry has. No amount and no name is in it.
	 *
	 *						receipts.bytes is what the server takes of a file (Images::limits()) and, where php sets a limit for a whole request, that limit less the room the fields of the request need - a file that is as large as the limit of the request alone is refused by php before any
	 *						field arrives (measured: 2 097 000 bytes against post_max_size of 2M), and the page would take the answer for a lost session. The page checks a file against it before it sends, the server checks it as well.
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**	The bytes of a request that are not the file: the fields and the boundaries of the multipart body, with room to spare (the same room the files of the CRM keep, Files\Store::HEADROOM)	*/
		public const int ROOM = 65536;

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											allowed, and for an account that is allowed today, categories, years, recent, pdf, zip and receipts (bytes, max)
		 */
		public static function data( array &$appData ): array {

			if( \Nino\Auth::checkPermission( $appData, \Nino\Modules\Crm::MANAGE_PERM ) !== true || \Nino\Auth::checkPermission( $appData, \Nino\Modules\CrmExpenses::PERM ) !== true )
				return [ 'allowed' => false ];

			return [ 'allowed' => true, 'today' => Clock::today(), 'categories' => Categories::all(), 'years' => Entries::years( $appData ), 'recent' => Entries::recent( $appData ), 'pdf' => \Nino\Modules\Crm::featureOn( $appData, 'pdf' ), 'zip' => Zip::available(), 'receipts' => [ 'bytes' => self::bytes( \Nino\Images::limits() ), 'max' => Receipts::MAX ] ];
		}

		/**
		 *	The most bytes one file may have for the page
		 *
		 *	@param		array 		$limits						\Nino\Images::limits(): bytes, and post (0 where php sets no limit for a request)
		 *
		 *	@return 	int												bytes, less ROOM where post is smaller than that by it: the fields of the request (action, data and the name of the file, about 470 bytes) and the boundaries need room, and a request over post is dropped by php whole
		 */
		public static function bytes( array $limits ): int {

			return $limits['post'] > 0 ? max( 1, min( $limits['bytes'], $limits['post'] - self::ROOM ) ) : $limits['bytes'];
		}
	}
}

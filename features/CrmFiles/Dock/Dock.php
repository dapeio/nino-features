<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	/**
	 *	Dock		What the package enters in the portal (CrmPortal\Slots) where the portal is on: the card and the key figure of the files on the start page, what is new since the visit before this one, the count beside each project of the
	 *						list - a guest of a released project is counted too -, what the start page reads once (gather), the page where a customer sends files (the area /portal/upload and its shortcode), the style sheet and the script of those, the
	 *						root of the words the parts are drawn with, the picture the card has and the path below which the portal host answers for the files (/.files: the download and the upload of Files). The entries are made from init() and write nothing;
	 *						a portal that refuses one says so in the log, and the page is drawn without it.
	 *
	 *	@package						Dape/Nino
	 */
	class Dock {

		/**
		 *	Enter the shortcode of the page of the uploads: it is the page the route of the package draws, and a page whose shortcode is not there would show it as text. Where Files is off the page says that the upload is not reachable
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function shortcode( array &$appData ): void {

			\Nino\Feature::shortcode( $appData, 'crm-files-upload', [ Upload::class, 'doUpload' ], false );
		}

		/**
		 *	Enter the places of the package in the portal
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function enter( array &$appData ): void {

			$slots = \Nino\Modules\CrmPortal\Slots::class;
			$package = [ 'package' => \Nino\Modules\CrmFiles::KEY ];
			$key = [ 'key' => Start::KEY ];

			$slots::icon( $appData, $package + [ 'key' => 'files', 'name' => 'files', 'parts' => [ [ 'path', [ 'd' => 'M20 7h-3a2 2 0 0 1-2-2V2' ] ], [ 'path', [ 'd' => 'M9 18a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h7l4 4v10a2 2 0 0 1-2 2Z' ] ], [ 'path', [ 'd' => 'M3 7.6v12.8A1.6 1.6 0 0 0 4.6 22h9.8' ] ] ] ] );
			$slots::words( $appData, $package + [ 'key' => 'files', 'root' => '/feature/crm-files/' ] );
			$slots::style( $appData, $package + [ 'key' => 'files', 'file' => '/features/CrmFiles/assets/portal.css' ] );
			$slots::script( $appData, $package + [ 'key' => 'files', 'file' => '/features/CrmFiles/assets/portal.js' ] );
			$slots::owned( $appData, $package + [ 'key' => 'files', 'prefixes' => [ '/.files' ] ] );
			$slots::gather( $appData, $package + $key + [ 'page' => 'start', 'load' => [ Start::class, 'load' ] ] );
			$slots::card( $appData, $package + $key + [ 'icon' => 'files', 'title' => '/feature/crm-files/card/title', 'content' => [ Start::class, 'card' ], 'rank' => 300 ] );
			$slots::tile( $appData, $package + $key + [ 'label' => '/feature/crm-files/tile/label', 'tile' => [ Start::class, 'tile' ], 'rank' => 300 ] );
			$slots::fresh( $appData, $package + $key + [ 'words' => [ 'one' => '/feature/crm-files/fresh/files-one', 'many' => '/feature/crm-files/fresh/files-many' ], 'count' => [ Start::class, 'fresh' ], 'href' => [ Start::class, 'href' ], 'rank' => 300,
				'fact' => [ 'one' => '/feature/crm-files/fresh/fact-one', 'many' => '/feature/crm-files/fresh/fact-many' ] ] );
			$slots::pill( $appData, $package + $key + [ 'word' => '/feature/crm-files/pill/file', 'counts' => [ Start::class, 'counts' ], 'guest' => true, 'rank' => 300 ] );
			$slots::area( $appData, $package + [ 'key' => 'upload', 'icon' => 'upload', 'uri' => Browser::UPLOAD_PAGE, 'rank' => 400, 'when' => [ Upload::class, 'shown' ] ] );
		}
	}
}

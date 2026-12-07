<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	/**
	 *	Dock		What the package enters in the portal (CrmPortal\Slots) where the portal is on: the root of the words the parts are drawn with, the style sheet and the script of the player, the path below which the portal host answers for
	 *						the form of a comment and the approval, on the start page the row of a version that is ready for the approval and the news of the answers of the owner, on the overview of a project the line of the new files, and, on the list of the projects, the sentence for a post that ended before a file was known. The entries are made from init() and write nothing; a portal that refuses one says so in the
	 *						log, and the page is drawn without it.
	 *
	 *	@package						Dape/Nino
	 */
	class Dock {

		/**
		 *	Enter the places of the package in the portal
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function enter( array &$appData ): void {

			$slots = \Nino\Modules\CrmPortal\Slots::class;
			$package = [ 'package' => \Nino\Modules\CrmMediareview::KEY ];

			$slots::words( $appData, $package + [ 'key' => 'mediareview', 'root' => '/feature/crm-mediareview/' ] );
			$slots::style( $appData, $package + [ 'key' => 'mediareview', 'file' => '/features/CrmMediareview/assets/portal.css' ] );
			$slots::script( $appData, $package + [ 'key' => 'mediareview', 'file' => '/features/CrmMediareview/assets/portal.js' ] );
			$slots::owned( $appData, $package + [ 'key' => 'mediareview', 'prefixes' => [ '/.crm/mediareview' ] ] );
			$slots::action( $appData, $package + [ 'key' => 'approval', 'rows' => [ Start::class, 'rows' ], 'rank' => 300 ] );
			$slots::need( $appData, $package + [ 'key' => 'approval', 'items' => [ Start::class, 'items' ], 'rank' => 300 ] );
			$slots::fresh( $appData, $package + [ 'key' => 'answers', 'words' => [ 'one' => '/feature/crm-mediareview/fresh/answers-one', 'many' => '/feature/crm-mediareview/fresh/answers-many' ], 'count' => [ Start::class, 'fresh' ], 'href' => [ Start::class, 'href' ], 'rank' => 310 ] );
			$slots::headAction( $appData, $package + [ 'key' => 'states', 'area' => \Nino\Modules\CrmPortal\Pages::PROJECTS, 'button' => [ Player::class, 'note' ] ] );
		}
	}
}

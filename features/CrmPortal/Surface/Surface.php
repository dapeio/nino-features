<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Db;

	/**
	 *	Surface		What the package gives the page /crm besides its script, style sheet and words: its part of the data block, which the script reads with kit.data( 'crm-portal' ). It holds perm (the account holds the permission
	 *						of Members, which a link that is shown and not mailed and the address of an account need), members (Members is on), pages (the address of each page of the portal a link of the surface may lead to, in the
	 *						native language of the site: start, projects, data and privacy; '' where the project has no route for it) and accounts (how many accounts the portal has; null where the database could not be read, which
	 *						the surface takes for "not known"). It holds nothing of a client: what the portal says of a client is the part it adds to the client (Accounts::callbackView()).
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**	The names of the pages in the data block and the Element-URI each stands for	*/
		public const array PAGES = [ 'start' => Pages::HOME, 'projects' => Pages::PROJECTS, 'data' => Pages::DATA, 'privacy' => Pages::PRIVACY ];

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											perm, members, pages and accounts
		 */
		public static function data( array &$appData ): array {

			$native = \Nino\Locales::getNativeLocale( $appData );
			$pages = [];

			// A link for the customer lies below the base of the portal, which is the address of the start page in the native language: the other pages are asked in that language too
			foreach( self::PAGES as $name => $uri )
				$pages[$name] = Pages::address( $appData, $uri, $native );

			return [
				'perm'     => \Nino\Auth::checkPermission( $appData, Accounts::LINK_PERM ) === true,
				'members'  => \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true,
				'pages'    => $pages,
				'accounts' => self::accounts( $appData ),
			];
		}

		/**
		 *	How many accounts the portal has
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int|null									null where the rows cannot be read (the database is held by another process or is damaged): the page is made all the same
		 */
		private static function accounts( array &$appData ): ?int {

			try {
				return (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM client_accounts' )['n'] ?? 0 );
			}
			catch( \Throwable $e ) {
				return null;
			}
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Hooks		What the package answers of the hooks of the core: '/crm/division/holds' - the entries that name a division, cancelled ones included, keep it from being deleted.
	 *
	 *	@package						Dape/Nino
	 */
	class Hooks {

		/**
		 *	'/crm/division/holds': the entries that hold a division, in every state, keep it from being deleted. A division that no entry holds adds nothing - the core takes a count of 0 for an answer it cannot use. The sentence and the name
		 *	of the hold are words of the surface in the language of the request. Reads only
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args				division and holds
		 *
		 *	@return 	void
		 */
		public static function callbackDivisionHolds( array &$appData, array &$args ): void {

			if( is_string( $args['division'] ?? null ) === false || $args['division'] === '' || is_array( $args['holds'] ?? null ) === false )
				return;

			$count = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM entries WHERE division = :division', [ 'division' => $args['division'] ] )['n'] ?? 0 );

			if( $count > 0 )
				$args['holds'][] = [ 'key' => \Nino\Modules\CrmExpenses::KEY, 'count' => $count, 'why' => Texts::word( $appData, 'expenses.division-hold-why' ), 'names' => Texts::word( $appData, 'expenses.division-hold-names' ) ];
		}
	}
}

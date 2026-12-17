<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Admin		The panel of the workbench that carries the permission of the package: the roles tab offers a permission through the panel that names it, and the package has no screen of its own. The expenses are worked on
	 *						at /crm, on the page Expenses; the permission here is what lets an account that holds the permission of the CRM see and write them at all. The panel has no action and no script: what it answers is the permission
	 *						and its name in the rail, and its pane is a template with one sentence that says where the expenses are worked on.
	 *
	 *	@package						Dape/Nino
	 */
	class Admin {

		/**
		 *	@return 	string										The permission of the panel
		 */
		public static function perm(): string {

			return \Nino\Modules\CrmExpenses::PERM;
		}

		/**
		 *	@return 	array											The panels have no actions of their own
		 */
		public static function actions(): array {

			return [];
		}

		/**
		 *	@return 	array											uri, the key of the label and the weight in the rail
		 */
		public static function nav(): array {

			return [ 'crm-expenses', '/_admin/crm-expenses/nav', 32 ];
		}

		/**
		 *	@return 	string										The template of the pane: a sentence, with no mount point and no script
		 */
		public static function template(): string {

			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/templates/panel' );
		}

		/**
		 *	@return 	string										An inline svg: Lucide wallet
		 */
		public static function icon(): string {

			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>';
		}

		/**
		 *	@return 	string										The folder of the words of the panel
		 */
		public static function text(): string {

			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	/**
	 *	Admin		The panel of the workbench that carries the permission of the package: the roles tab offers a permission through the panel that names it, and the package has no screen of its own. The websites are worked on
	 *						at /crm; the permission here is what lets an account that holds the permission of the CRM write, delete and make a key as well. The panel has no action and no script: what it answers is the permission and its name
	 *						in the rail, and its pane is a template with one sentence that says where the websites are worked on.
	 *
	 *	@package						Dape/Nino
	 */
	class Admin {

		/**
		 *	@return 	string										The permission of the panel
		 */
		public static function perm(): string {

			return \Nino\Modules\CrmSites::PERM;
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

			return [ 'crm-sites', '/_admin/crm-sites/nav', 31 ];
		}

		/**
		 *	@return 	string										The template of the pane: a sentence, with no mount point and no script
		 */
		public static function template(): string {

			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/templates/panel' );
		}

		/**
		 *	@return 	string										An inline svg: Lucide globe
		 */
		public static function icon(): string {

			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>';
		}

		/**
		 *	@return 	string										The folder of the words of the panel
		 */
		public static function text(): string {

			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}
	}
}

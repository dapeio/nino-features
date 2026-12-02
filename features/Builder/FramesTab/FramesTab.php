<?php
declare(strict_types=1);
/**
 *	Nino										A compact filesystembased php framework
 *	Modules\Builder\FramesTab	see _nino/Nino/Modules/Modules.php for the
 *														package-level docblock
 *
 *	@package								Dape/Nino
 *	@author									David Perchermeier <mail@dape.io>
 *	@link										https://github.com/dapeio/nino
 */
namespace Nino\Modules\Builder {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Builder		The tab "Header/footer" of the pane of the pages (#builder/frames, the tab builder-frames): the header and the footer of the site and the frames the site has beside them - the list of
	 *										them, made, renamed, chosen, taken away and kept as a block, and the editor of one (assets/admin-frames.js). It is a tab of the kernel's own kind (see
	 *										Admin::tabs()): its uri, its word, its two mounts - the list and the sheet of the editor - and its files, under the right of the design of the panel (see perm());
	 *										the actions are the panel's own (builder/frame-<x>, see Admin::actions() and Frames), each of which asks for the door and the step itself
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class FramesTab {

		public static function nav(): array {
			return [ 'builder-frames', '/_admin/builder/tab/frames', 10 ];
		}

		// The tab is for the accounts that design: the right of the step. It has no scope of the kernel's own kind - the account that holds the door alone is not given it, as it is not given the design
		public static function perm(): string {
			return \Nino\Modules\Builder::DESIGN;
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin-frames.js' ) ];
		}

		// The mounts of the tab: the list of the frames and the sheet of the editor of one
		public static function template(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/templates/frames' );
		}

		// The words of the tab are those of the panel
		public static function text(): string {
			return Admin::text();
		}

		public static function actions(): array {
			return [];
		}

		public static function log( string $action, array $data ): string {
			return '';
		}
	}
}

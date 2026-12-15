<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Nino\Modules\Transfer\Admin	The /_admin panel of the Transfer feature
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Transfer {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Transfer\Admin		The element types of the website with the number of their elements, and the elements
	 *										of one type as the rows of a CSV file. The server answers the head and the text of every
	 *										cell (see \Nino\Modules\Transfer); the browser writes the file, so that nothing of it
	 *										is on the server afterwards.
	 *
	 *										Every action needs two rights: the panel's own and the one of the panel Elements. An
	 *										export gives away what the elements hold, people among it, so an account that may
	 *										not open the Elements panel may not take its content out through this one.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		public const string MANAGE_PERM = '/_admin/transfer/manage';

		/**	The right of the panel Elements, the second door of every action	*/
		public const string ELEMENTS_PERM = '/_admin/elements/manage';

		public static function actions(): array {
			return [
				'transfer/types'	=> [ self::class, 'apiTypes' ],
				'transfer/export'	=> [ self::class, 'apiExport' ],
			];
		}

		public static function nav(): array {
			return [ 'transfer', '/_admin/transfer/nav', 80 ];
		}

		public static function perm(): string {
			return self::MANAGE_PERM;
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ) ];
		}

		// Lucide arrow-left-right: geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>';
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The two doors of every action: the panel's own right and the one of the panel Elements. The one that is
		 *	missing answers 403, as every panel does
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	bool										If the request may proceed
		 */
		private static function _guard( array &$appData, array &$request ): bool {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return false;

			return \Nino\Admin\Admin::guardPerm( $appData, $request, self::ELEMENTS_PERM );
		}

		/**
		 *	Every type that readTypes() lists - those of the features and of the kernel included, as the panel Elements shows
		 *	them - with its key, its title in the language of the workbench and the number of its elements
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiTypes( array &$appData, array &$request ): void {

			if( self::_guard( $appData, $request ) === false )
				return;

			$types = [];

			foreach( \Nino\Elements::readTypes( $appData, [ 'locale' => \Nino\Admin\Admin::sessionLocale( $appData ) ] )['types'] as $type )
				$types[] = [ 'type' => $type['type'], 'title' => $type['title'], 'count' => $type['count'] ];

			\Nino\Http::ok( $request, [ 'types' => $types ] );
		}

		/**
		 *	The head and the rows of one type, every cell as text (see \Nino\Modules\Transfer::cell()). One line goes to the
		 *	activity log: the type and the number of elements, nothing of what they hold
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiExport( array &$appData, array &$request ): void {

			if( self::_guard( $appData, $request ) === false )
				return;

			$type = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'type' );
			$model = null;

			foreach( \Nino\Elements::readTypes( $appData )['types'] as $row )
				if( $row['type'] === $type )
					$model = $row['model'];

			if( $model !== null && \Nino\Modules\Transfer::clashingKeys( $model ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'a field key clashes with a column of the file', 'transfer_keys' );
				return;
			}

			// 'full' gives each row the values of the element as stored, 'global' and 'locales': its 'values' hold the text of
			// another language where one is missing, and a file with that text in the wrong column would be read back as a translation
			$list = $model === null ? [ 'ok' => false ] : \Nino\Elements::readList( $appData, $type, [ 'full' => true ] );

			if( $list['ok'] !== true ) {
				\Nino\Http::fail( $request, 404, 'unknown type', 'transfer_type' );
				return;
			}

			$locales = \Nino\Locales::getAvailableLocales( $appData );
			$rows = [];

			foreach( $list['elements'] as $element )
				$rows[] = \Nino\Modules\Transfer::row( $model, $locales, $element );

			\Nino\Activity::record( $appData, 'transfer', 'Export of element type '. $type. ': '. count( $rows ). ' elements' );

			\Nino\Http::ok( $request, [ 'type' => $type, 'columns' => \Nino\Modules\Transfer::columns( $model, $locales ), 'rows' => $rows ] );
		}
	}
}

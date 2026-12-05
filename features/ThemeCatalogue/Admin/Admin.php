<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\ThemeCatalogue\Admin	The /_admin panel of the ThemeCatalogue feature - see docs/features.md, "The panel"
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\ThemeCatalogue {

	use Nino\Modules\Theme;
	use Nino\Modules\ThemeCatalogue as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeCatalogue\Admin	The panel "Theme catalogue": the themes of the project as cards with a picture each, and the activation of one of them
	 *
	 *										theme-catalogue/list answers the themes - delivered, installed and of the project -, whether the website is a theme website, the stamp of the working theme
	 *										that an activation is sent with, and the maintenance mode; theme-catalogue/picture answers the picture of one theme as a data address, which the screen asks
	 *										for once for each card after it has drawn the list. Looking changes nothing on the website. theme-catalogue/activate takes a theme as the working theme
	 *										(Theme::activate()): the request says the theme, the stamp and whether the dialog's tick puts the website into the maintenance mode, which an account
	 *										without the right of the module Maintenance is refused. A refusal is worded by the panel of Theme - the code theme_<code> - and the answer to
	 *										an activation is what Theme\Admin::activated() tells of it. A website that is no theme website refuses an activation with the code theme-catalogue_no_theme.
	 *										Every action asks for the right of the panel
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		// The words a name and a key are cut to, and the start of the data address of a picture
		private const int NAME = 120;
		private const string PICTURE = 'data:image/webp;base64,';

		public static function perm(): string {
			return Feature::PERM;
		}

		public static function actions(): array {

			return [
				'theme-catalogue/list'			=> [ self::class, 'apiList' ],
				'theme-catalogue/picture'		=> [ self::class, 'apiPicture' ],
				'theme-catalogue/activate'	=> [ self::class, 'apiActivate' ],
			];
		}

		public static function nav(): array {
			return [ 'theme-catalogue', '/_admin/theme-catalogue/nav', 57 ];
		}

		// The sign of the rail entry: Lucide layout-grid, geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>';
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ) ];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The screen: the themes, and what an activation is sent with. Nothing is changed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			\Nino\Http::ok( $request, [
				'website'	=> Theme::working( $appData ),
				'stamp'		=> Theme::stamp( $appData ),
				'keep'		=> Theme\States::KEEP,
				'mode'		=> Theme\Admin::mode( $appData ),
				'stock'	=> array_map( static fn( array $theme ): array => [
					'kind'			=> $theme['kind'],
					'key'				=> self::_shown( $theme['key'] ),
					'name'			=> self::_shown( \Nino\Features::localized( $theme['name'], $locale ) ),
					'version'		=> self::_shown( $theme['version'] ),
					'license'		=> self::_shown( $theme['license'], 32 ),
					'picture'		=> $theme['preview'],
					'working'		=> $theme['working'],
				], Feature::themes( $appData ) ),
			] );
		}

		/**
		 *	The picture of one theme, for its card: a data address of its preview.webp, null for a theme with none or one that is not there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiPicture( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$bytes = Theme::preview( $appData, \Nino\Admin\Admin::postString( $data, 'kind' ), \Nino\Admin\Admin::postString( $data, 'key' ) );

			\Nino\Http::ok( $request, [ 'picture' => $bytes === null ? null : self::PICTURE. base64_encode( $bytes ) ] );
		}

		/**
		 *	Take a theme as the working theme. The request names the kind and the key of the theme, the stamp of the working theme that the screen read and whether the maintenance mode is
		 *	to be switched on for the time of the change. The answer tells what was done and the screen says it in its words
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiActivate( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$maintenance = ( $data['maintenance'] ?? false ) === true;

			if( $maintenance === true && Theme::maintenanceMay( $appData ) === false ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			// A website that is no theme website is made one by the conversion of the Theme panel: an activation would write a working theme where the website has the pages of the wizard
			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the website is no theme website: the conversion in the Theme panel comes first', 'theme-catalogue_no_theme' );
				return;
			}

			$done = Theme::activate( $appData, \Nino\Admin\Admin::postString( $data, 'kind' ), \Nino\Admin\Admin::postString( $data, 'key' ), \Nino\Admin\Admin::postString( $data, 'stamp' ), $maintenance );

			// A change that failed after it began has saved a state and may have switched the mode on: the screen is told both, whatever the failure was
			if( $done['problem'] !== null ) {
				Theme\Admin::refuse( $request, $done['problem'], [ 'state' => $done['state'], 'mode' => Theme\Admin::mode( $appData ) ] );
				return;
			}

			\Nino\Http::ok( $request, Theme\Admin::activated( $appData, $done ) );
		}

		/**
		 *	A name, a key or a word of a file of the project as the screen may carry it: valid text, cut, and without what is no text. The screen sets it with textContent
		 *
		 *	@param		string		$text
		 *	@param		int				$length
		 *
		 *	@return 	string
		 */
		private static function _shown( string $text, int $length = self::NAME ): string {
			return mb_substr( preg_replace( '/[\p{Cc}\p{Cf}]/u', '', mb_scrub( $text ) ) ?? '', 0, $length );
		}
	}
}

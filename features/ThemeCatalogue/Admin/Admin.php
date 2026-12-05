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
	use Nino\Modules\Theme\Sources;
	use Nino\Modules\ThemeCatalogue as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeCatalogue\Admin	The panel "Theme catalogue": the themes of the project as cards with a picture each, and the activation of one of them
	 *
	 *										theme-catalogue/list answers the themes - delivered, installed and of the project -, whether the website is a theme website, whether the account holds the
	 *										second right of the catalogue on the net, the stamp of the working theme
	 *										that an activation is sent with, and the maintenance mode; theme-catalogue/picture answers the picture of one theme as a data address, which the screen asks
	 *										for once for each card after it has drawn the list. Looking changes nothing on the website. theme-catalogue/activate takes a theme as the working theme
	 *										(Theme::activate()): the request says the theme, the stamp and whether the dialog's tick puts the website into the maintenance mode, which an account
	 *										without the right of the module Maintenance is refused. A refusal is worded by the panel of Theme - the code theme_<code> - and the answer to
	 *										an activation is what Theme\Admin::activated() tells of it. A website that is no theme website refuses an activation with the code theme-catalogue_no_theme.
	 *										A theme file is taken in two steps. theme-catalogue/upload-check reads the file that was chosen in memory, holds it to the rule of a theme (Theme::read()), has Theme
	 *										hold the bytes (Theme::stage()) and answers what the file holds and what stands in the way of its key - nothing is kept. theme-catalogue/upload takes the
	 *										name of the held file and the choice for a key that is taken ('replace' or 'both'), and nothing of the file: Theme reads and checks the held bytes once more and
	 *										keeps them (Theme::keep()); theme-catalogue/upload-drop lets go of a file that was not wanted. theme-catalogue/download answers a theme of the own themes as the file
	 *										Theme packs (Theme::pack()), a POST that the screen sends into a frame it reads back, so that a refusal is said; theme-catalogue/delete takes a theme out of the own themes
	 *										(Theme::removeOwn()), never the working theme. Every action asks for the right of the panel.
	 *										The catalogue on the net is read, installed from and taken away from with a second right beside the one of the panel: the right of the Features panel, which is
	 *										the one that places features and packages - an install places the features the theme needs and switches them on. theme-catalogue/offers answers the themes
	 *										\Nino\Catalogue::offers() lists, each with whether it has a picture (the picture itself is asked for per theme by theme-catalogue/offer-picture); the catalogue that cannot be read - switched off, unreachable, not signed with the
	 *										key of the project - is a refusal with a sentence, never a half list. theme-catalogue/install places a theme into private/packages/themes/<key> (\Nino\Catalogue::install(), which
	 *										installs a newer version over an older one) and switches on the features it placed as the Features panel does after an install of a package, all under the lock of the
	 *										features. theme-catalogue/remove takes an installed theme away (\Nino\Catalogue::remove()), never the working theme: the website holds a copy of it, but a theme that is in use is
	 *										not taken away. The codes of the kernel's own panel are used for what the kernel's panel refuses with, so that a refusal has the same words in both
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
				'theme-catalogue/upload-check'	=> [ self::class, 'apiUploadCheck' ],
				'theme-catalogue/upload-drop'	=> [ self::class, 'apiUploadDrop' ],
				'theme-catalogue/upload'		=> [ self::class, 'apiUpload' ],
				'theme-catalogue/download'	=> [ self::class, 'apiDownload' ],
				'theme-catalogue/delete'		=> [ self::class, 'apiDelete' ],
				'theme-catalogue/offers'		=> [ self::class, 'apiOffers' ],
				'theme-catalogue/install'		=> [ self::class, 'apiInstall' ],
				'theme-catalogue/remove'		=> [ self::class, 'apiRemove' ],
				'theme-catalogue/offer-picture'	=> [ self::class, 'apiOfferPicture' ],
			];
		}

		public static function nav(): array {
			return [ 'theme-catalogue', '/_admin/theme-catalogue/nav', 57 ];
		}

		/**
		 *	The line of the activity log for an action that was made: the shell asks for it after an answer with status 200 and writes it. The line is English, and names what the request names;
		 *	the reads - the list, the pictures, the offers, the check of a file, the download - and the release of a held file write none
		 *
		 *	@param		string		$action				The action of the request
		 *	@param		array 		$data					What the request posted
		 *
		 *	@return 	string										The line, '' for an action that changes nothing
		 */
		public static function log( string $action, array $data ): string {

			$key = \Nino\Admin\Admin::postString( $data, 'key' );
			$version = \Nino\Admin\Admin::postString( $data, 'version' );

			return match( $action ) {
				'theme-catalogue/activate'	=> 'Activate theme "'. $key. '"'. ( \Nino\Admin\Admin::postString( $data, 'kind' ) !== '' ? ' ('. \Nino\Admin\Admin::postString( $data, 'kind' ). ')' : '' ),
				'theme-catalogue/upload'		=> 'Keep an uploaded theme as an own theme'. ( in_array( $data['how'] ?? null, [ 'replace', 'both' ], true ) === true ? ' ('. $data['how']. ')' : '' ),
				'theme-catalogue/delete'		=> 'Delete own theme "'. $key. '"',
				'theme-catalogue/install'		=> 'Install theme "'. $key. '"'. ( $version !== '' ? ' '. $version : '' ),
				'theme-catalogue/remove'		=> 'Remove theme "'. $key. '"',
				default											=> '',
			};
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
				'limit'		=> \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME],
				'catalogue'	=> self::_mayPlace( $appData ),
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
		 *	A theme file that was chosen: read in memory and held to the rule of a theme, held for the session (Theme::stage()) and shown. Nothing is kept. The answer names the held file, how
		 *	long it is held, and what the file holds: the name, the version, the licence, the picture as a data address, how many files, parts, styles and blocks, the groups of its parts that
		 *	this project has not, and what stands in the way of its key - the own theme of that key with its version and its date, whether a delivered or an installed theme has the key, and the
		 *	key the file is kept under where it is not kept under its own
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiUploadCheck( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			Theme::sweepStages( $appData );

			$failure = \Nino\Admin\Admin::uploadError( $_FILES['file'] ?? null );

			if( $failure !== null ) {
				\Nino\Http::fail( $request, $failure['status'], $failure['error'], $failure['code'], $failure['params'] );
				return;
			}

			$tmp = $_FILES['file']['tmp_name'] ?? null;
			$size = is_string( $tmp ) === true ? (int) @filesize( $tmp ) : 0;

			if( $size < 1 ) {
				\Nino\Http::fail( $request, 400, 'no file uploaded', 'upload_missing' );
				return;
			}

			// A file over the size of an archive of a theme is not read at all
			if( $size > \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] ) {
				Theme\Admin::refuse( $request, [ 'code' => 'archive-large', 'path' => '', 'params' => [ \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] ] ] );
				return;
			}

			// Read from where php put it and never written by this request: Theme holds the bytes, and no name of the request is a path
			$bytes = (string) @file_get_contents( $tmp );
			$read = Theme::read( $appData, $bytes );

			if( $read['problem'] !== null ) {
				Theme\Admin::refuse( $request, $read['problem'] );
				return;
			}

			$staged = Theme::stage( $appData, $bytes );

			if( $staged['problem'] !== null ) {
				Theme\Admin::refuse( $request, $staged['problem'] );
				return;
			}

			$asked = \Nino\Admin\Admin::postData()['modified'] ?? 0;

			\Nino\Http::ok( $request, [ 'id' => $staged['id'], 'seconds' => $staged['seconds'], 'theme' => self::_preview( $appData, $read, is_int( $asked ) === true && $asked > 0 && $asked <= time() + 86400 ? $asked : 0 ) ] );
		}

		/**
		 *	A file that was shown and is not wanted: what is held for it is let go of
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiUploadDrop( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			Theme::sweepStages( $appData );
			Theme::unstage( $appData, \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'id' ) );

			\Nino\Http::ok( $request );
		}

		/**
		 *	The file that was shown, kept in the own themes: the request names the held file and what to do where the key of the theme is taken - 'replace' or 'both', none asks - and nothing of the
		 *	file. The bytes are read from the hold and read and checked a second time, whatever the preview said. What is held is let go of once the theme is kept or the file is refused; it is held on where another change holds the lock or the key was taken since the preview, and then the answer to a taken key carries the preview once more
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiUpload( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$id = \Nino\Admin\Admin::postString( $data, 'id' );
			$how = \Nino\Admin\Admin::postString( $data, 'how' );
			$bytes = Theme::staged( $appData, $id );

			if( $bytes === null ) {
				Theme\Admin::refuse( $request, [ 'code' => 'unstaged', 'path' => '', 'params' => [] ] );
				return;
			}

			$read = Theme::read( $appData, $bytes );
			$done = $read['problem'] === null ? Theme::keep( $appData, $read['files'], in_array( $how, [ 'replace', 'both' ], true ) === true ? $how : '' ) : $read;

			$code = $done['problem']['code'] ?? '';

			// The file is held on while the theme may still be kept: another change holds the lock, or the key was taken since it was shown - the screen asks once more with what the
			// preview says then. Everything else - kept, or a file that is refused - lets go of it
			if( in_array( $code, [ 'busy', 'unlockable', 'exists' ], true ) === false )
				Theme::unstage( $appData, $id );

			if( $done['problem'] !== null ) {
				Theme\Admin::refuse( $request, $done['problem'], $code === 'exists' ? [ 'theme' => self::_preview( $appData, $read, 0 ) ] : [] );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => self::_shown( $done['key'] ), 'asked' => self::_shown( $read['key'] ), 'version' => self::_shown( $done['version'] ), 'replaced' => $done['replaced'] ] );
		}

		/**
		 *	A theme of the own themes as the file Theme packs: the answer is the file, with the name <key>-<version>.tar.gz, and the same bytes for the same files. A theme that is not there
		 *	- taken away after the list was drawn - is refused with the code of an activation that finds none, in the words of the Theme panel: the screen reads what the frame shows
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDownload( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$key = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'key' );
			$source = Sources::get( $appData, Sources::OWN, $key );

			if( $source === null ) {
				Theme\Admin::refuse( $request, [ 'code' => 'source', 'path' => '', 'params' => [ $key, Sources::OWN ] ] );
				return;
			}

			$packed = Theme::pack( $appData, $source['dir'] );

			if( $packed['problem'] !== null ) {
				Theme\Admin::refuse( $request, $packed['problem'] );
				return;
			}

			\Nino\Http::download( $request, $packed['bytes'], $packed['file'], 'application/gzip' );
		}

		/**
		 *	Take a theme out of the own themes. The working theme is never taken out (Theme::removeOwn() asks under its lock); one that is not there any more is refused with the words of
		 *	an activation that finds none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$done = Theme::removeOwn( $appData, \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'key' ) );

			if( $done['problem'] !== null ) {
				Theme\Admin::refuse( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => self::_shown( $done['key'] ) ] );
		}

		/**
		 *	The themes the catalogue on the net offers, for the dialog "From the catalogue": the catalogue is fetched when the dialog is asked for - two requests, believed with the signature - and what it offers of
		 *	the kind theme is listed as \Nino\Catalogue::offers() works it out against what is installed and which features are there. Nothing is changed. The answer is
		 *	'offers' => [ { key, name, description, version, state (available, current, upgrade or incompatible), local (the installed version or ''), features (the features it asks for
		 *	that the project has not: they are installed with it), fonts (the fonts it asks for that the project has not: they are not), blocked (the features it asks for that cannot be had),
		 *	nino (the Nino it is written for), fits (whether this Nino is one of them), picture (whether it has a picture to ask for) } ]. A
		 *	catalogue that is switched off or cannot be read is refused with its code and the reason the kernel gives
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOffers( array &$appData, array &$request ): void {

			if( self::_guardPlace( $appData, $request ) === false )
				return;

			if( \Nino\Catalogue::url( $appData ) === '' ) {
				\Nino\Http::fail( $request, 400, 'the catalogue is switched off', 'theme-catalogue_catalogue_off' );
				return;
			}

			$catalogue = \Nino\Catalogue::fetch( $appData );

			if( is_string( $catalogue ) === true ) {
				\Nino\Http::fail( $request, 400, $catalogue, 'theme-catalogue_catalogue', [ self::_shown( $catalogue, 300 ) ] );
				return;
			}

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$offers = [];

			foreach( \Nino\Catalogue::offers( $appData, $catalogue, \Nino\Packages::THEME ) as $offer ) {

				$plan = $offer['state'] === 'incompatible' ? [] : self::_needed( $appData, $catalogue, (array) $offer['requires'], [] );

				$offers[] = [
					'key'					=> self::_shown( $offer['key'] ),
					'name'				=> self::_shown( \Nino\Features::localized( $offer['name'], $locale ) ),
					'description'	=> self::_shown( \Nino\Features::localized( $offer['description'], $locale ), 400 ),
					'version'			=> self::_shown( $offer['version'], 32 ),
					'state'				=> $offer['state'],
					'local'				=> self::_shown( (string) ( $offer['local'] ?? '' ), 32 ),
					'features'		=> $offer['state'] === 'incompatible'
						? array_map( static fn( string $key ): string => self::_shown( $key ), array_values( (array) $offer['needs']['features'] ) )
						: array_map( static fn( array $entry ): string => self::_shown( $entry['key'] ), $plan ),
					'names'				=> $offer['state'] === 'incompatible'
						? array_map( static fn( string $key ): string => self::_shown( $key ), array_values( (array) $offer['needs']['features'] ) )
						: array_map( static fn( array $entry ): string => self::_shown( \Nino\Features::localized( $entry['name'], $locale ) ?: $entry['key'] ), $plan ),
					'fonts'				=> array_map( static fn( string $font ): string => self::_shown( $font ), array_values( (array) $offer['needs']['fonts'] ) ),
					'blocked'			=> array_map( static fn( string $key ): string => self::_shown( $key ), array_values( (array) $offer['blocked'] ) ),
					'nino'				=> self::_shown( (string) $offer['nino'], 64 ),
					'fits'				=> $offer['fits'] === true,
					'picture'			=> is_array( $offer['preview'] ?? null ),
				];
			}

			\Nino\Http::ok( $request, [ 'offers' => $offers ] );
		}

		/**
		 *	The picture of one offer, for its card: a data address of the picture the signed catalogue promised, null for a theme with none, one the catalogue does not offer or a picture that cannot be had at
		 *	the moment. The kernel keeps a picture it fetched, and reads the catalogue that the offers fetched last (\Nino\Catalogue::preview()), so this is asked for after theme-catalogue/offers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOfferPicture( array &$appData, array &$request ): void {

			if( self::_guardPlace( $appData, $request ) === false )
				return;

			$key = self::_key( \Nino\Admin\Admin::postData() );
			$picture = $key === null ? null : \Nino\Catalogue::preview( $appData, \Nino\Packages::THEME, $key );

			\Nino\Http::ok( $request, [ 'picture' => is_array( $picture ) === true ? self::PICTURE. base64_encode( $picture['bytes'] ) : null ] );
		}

		/**
		 *	Install a theme of the catalogue, or update the one that is installed to the newest version that fits this Nino: the kernel downloads, verifies and places it into
		 *	private/packages/themes/<key> with the features the project has not that it asks for (\Nino\Catalogue::install()), and this switches the features that were placed on, the way the
		 *	Features panel does after the install of a package. The whole is one change under the lock of the features. A theme that is installed changes nothing of the website: it is a
		 *	theme to activate. The request names the key and the version that was shown, and the features that come with it: what the catalogue offers at the time of the request has to be that, else 409 and nothing is placed; a theme that is there in that version or a newer one, or does not fit, is refused with 409 too. The answer the theme, its version, whether it was an update and the features that are on after it and were not
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiInstall( array &$appData, array &$request ): void {

			if( self::_guardPlace( $appData, $request ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$key = self::_key( $data );

			if( $key === null ) {
				\Nino\Http::fail( $request, 400, 'no key of a theme posted', 'features_package_invalid' );
				return;
			}

			$version = $data['version'] ?? '';
			$shown = $data['features'] ?? null;

			if( is_string( $version ) === false || strlen( $version ) > 32 || ( $shown !== null && ( is_array( $shown ) === false || count( $shown ) > 64 || count( array_filter( $shown, 'is_string' ) ) !== count( $shown ) ) ) ) {
				\Nino\Http::fail( $request, 400, 'the version or the features posted are no text', 'features_package_invalid' );
				return;
			}

			self::_changing( $appData, $request, static function( array &$appData, array &$request ) use ( $key, $version, $shown ): void {

				// What the question showed is what is installed: the offer of the catalogue as it is read for this request has to be the one that was shown - the version, and the features that come with it
				$catalogue = \Nino\Catalogue::fetch( $appData );
				$offer = is_array( $catalogue ) === true ? ( \Nino\Catalogue::offers( $appData, $catalogue, \Nino\Packages::THEME )[$key] ?? null ) : null;

				if( $offer !== null ) {

					if( in_array( $offer['state'], [ 'available', 'upgrade' ], true ) === false ) {
						\Nino\Http::fail( $request, 409, 'the offer is '. $offer['state'], 'theme-catalogue_offer', [ self::_shown( $key, 64 ) ] );
						return;
					}

					$plan = array_map( static fn( array $entry ): string => $entry['key'], self::_needed( $appData, $catalogue, (array) $offer['requires'], [] ) );

					if( ( $version !== '' && $version !== $offer['version'] ) || ( $shown !== null && $shown !== $plan ) ) {
						\Nino\Http::fail( $request, 409, 'the offer is not the one shown', 'theme-catalogue_changed', [ self::_shown( $key, 64 ), self::_shown( $offer['version'], 32 ) ] );
						return;
					}
				}

				$updated = ( \Nino\Packages::installed( $appData, \Nino\Packages::THEME )[$key] ?? null ) !== null;
				$had = array_keys( \Nino\Features::all( $appData ) );
				$wasOn = self::_active( $appData );

				$result = \Nino\Catalogue::install( $appData, \Nino\Packages::THEME, $key, $version );

				if( $result !== true ) {
					\Nino\Http::fail( $request, 400, $result, 'features_package_failed', [ self::_shown( $result, 300 ) ] );
					return;
				}

				// What was placed and was not there is switched on, the features the theme asks for first: a feature that is there is left as it is, whatever version it has
				foreach( (array) ( $appData['./nino/catalogue/placed'] ?? [] ) as $placed ) {

					if( $placed['kind'] !== \Nino\Packages::FEATURE || in_array( $placed['key'], $had, true ) === true )
						continue;

					$unitReport = [];
					$activated = \Nino\Features::activate( $appData, $placed['key'], [], $unitReport );
					self::_recordUnit( $appData, $placed['key'], $unitReport );

					if( $activated !== true ) {

						$actor = \Nino\Auth::getCurrentUser( $appData );

						if( $actor !== false )
							\Nino\Admin\Admin::record( $appData, $actor['mail'], 'Theme "'. $key. '" installed, feature "'. $placed['key']. '" not activated: '. $activated );

						\Nino\Http::fail( $request, 400, $activated, 'features_install_inactive', [ self::_shown( $activated, 300 ) ] );
						return;
					}
				}

				$locale = \Nino\Admin\Admin::sessionLocale( $appData );
				$source = Sources::get( $appData, Sources::INSTALLED, $key );
				$on = [];

				foreach( \Nino\Features::all( $appData ) as $feature )
					if( $feature['active'] === true && in_array( $feature['key'], $wasOn, true ) === false )
						$on[] = [ 'key' => self::_shown( $feature['key'] ), 'name' => self::_shown( \Nino\Features::localized( $feature['name'], $locale ) ) ];

				\Nino\Http::ok( $request, [
					'key'				=> self::_shown( $key ),
					'name'			=> self::_shown( \Nino\Features::localized( $source['name'] ?? $key, $locale ) ),
					'version'		=> self::_shown( (string) ( $source['version'] ?? '' ), 32 ),
					'updated'		=> $updated,
					'switchedOn'	=> $on,
				] );
			} );
		}

		/**
		 *	Take an installed theme away (\Nino\Catalogue::remove()): the folder below private/packages/themes. The working theme is never taken away - the website holds a copy of its files, but
		 *	a theme that is in use stays, as it does among the own themes - and one that is not there any more, taken away by the Features panel after the list was drawn, is refused with the code
		 *	of an activation that finds none. Under the lock of the features
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRemove( array &$appData, array &$request ): void {

			if( self::_guardPlace( $appData, $request ) === false )
				return;

			$key = self::_key( \Nino\Admin\Admin::postData() );

			if( $key === null ) {
				\Nino\Http::fail( $request, 400, 'no key of a theme posted', 'features_package_invalid' );
				return;
			}

			self::_changing( $appData, $request, static function( array &$appData, array &$request ) use ( $key ): void {

				if( ( \Nino\Packages::installed( $appData, \Nino\Packages::THEME )[$key] ?? null ) === null ) {
					Theme\Admin::refuse( $request, [ 'code' => 'source', 'path' => '', 'params' => [ $key, Sources::INSTALLED ] ] );
					return;
				}

				// The flag of the list: the working theme is the first of the own themes, the installed ones and the delivered one that has its key and its version
				foreach( Feature::themes( $appData ) as $theme )
					if( $theme['kind'] === Sources::INSTALLED && $theme['key'] === $key && $theme['working'] === true ) {
						Theme\Admin::refuse( $request, [ 'code' => 'working', 'path' => '', 'params' => [ $key ] ] );
						return;
					}

				$result = \Nino\Catalogue::remove( $appData, \Nino\Packages::THEME, $key );

				if( $result !== true ) {
					\Nino\Http::fail( $request, 400, $result, 'features_package_remove_failed', [ self::_shown( $result, 300 ) ] );
					return;
				}

				\Nino\Http::ok( $request, [ 'key' => self::_shown( $key ) ] );
			} );
		}

		/**
		 *	Whether the account holds the right to place packages and features, which the catalogue on the net asks beside the right of the panel
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		private static function _mayPlace( array &$appData ): bool {

			// A delivery may drop the Features panel, and with it the right: nobody places then
			return \Nino\Admin\Admin::permitted( $appData, self::perm() ) === true && class_exists( '\\Nino\\Modules\\Features\\Admin' ) === true && \Nino\Admin\Admin::permitted( $appData, \Nino\Modules\Features\Admin::MANAGE_PERM ) === true;
		}

		/**
		 *	What the unit of a feature that was switched on did, in the activity log: the unit that was left out because the project has pages, and the pages it put into a menu or was not allowed to.
		 *	The lines are the ones the Features panel writes for the same; nothing is said on the screen
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The feature
		 *	@param		array|null	$report				The report of the application of the unit, see \Nino\Features::activate()
		 *
		 *	@return 	void
		 */
		private static function _recordUnit( array &$appData, string $key, ?array $report ): void {

			$actor = \Nino\Auth::getCurrentUser( $appData );

			if( $actor === false )
				return;

			if( ( $report['skipped'] ?? '' ) === 'pages' )
				\Nino\Admin\Admin::record( $appData, $actor['mail'], 'The unit of feature "'. $key. '" was left out: the project has pages' );

			// The feature and the ones it switched on with it, which its report carries
			foreach( array_merge( is_array( $report['menus'] ?? null ) === true ? [ $key => $report['menus'] ] : [], (array) ( $report['required'] ?? [] ) ) as $featureKey => $menus ) {

				if( is_array( $menus ) === false )
					continue;

				if( ( $menus['denied'] ?? false ) === true ) {
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'The unit of feature "'. $featureKey. '" offered pages to menus and was not allowed to: the account may not change menus' );
					continue;
				}

				foreach( (array) ( $menus['in'] ?? [] ) as $nav => $uris )
					foreach( (array) $uris as $uri )
						\Nino\Admin\Admin::record( $appData, $actor['mail'], 'The unit of feature "'. $featureKey. '" put "'. $uri. '" into the menu "'. $nav. '"' );
			}
		}

		/**
		 *	The guard of the actions of the catalogue on the net: the right of the panel and the right of the Features panel, each of them alone is refused with 403
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	bool											Whether the request may go on
		 */
		private static function _guardPlace( array &$appData, array &$request ): bool {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return false;

			// Without the Features panel nobody holds its right: the actions on the net are refused, the panel itself opens
			if( class_exists( '\\Nino\\Modules\\Features\\Admin' ) === false || \Nino\Admin\Admin::permitted( $appData, \Nino\Modules\Features\Admin::MANAGE_PERM ) === false ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return false;
			}

			return true;
		}

		/**
		 *	Run one change of the packages under the lock of the features (\Nino\Features::lock()), as the Features panel does: what is looked at and what is written after are one step.
		 *	One that finds the lock taken is refused with 409 and does nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		callable	$change				function( array &$appData, array &$request ): void
		 *
		 *	@return 	void
		 */
		private static function _changing( array &$appData, array &$request, callable $change ): void {

			$locked = \Nino\Features::lock( $appData );

			if( $locked !== true ) {

				if( $locked === \Nino\Features::BUSY )
					\Nino\Http::fail( $request, 409, $locked, 'features_busy' );
				else
					\Nino\Http::fail( $request, 500, $locked, 'features_lock_failed' );

				return;
			}

			try {
				$change( $appData, $request );
			}
			finally {
				\Nino\Features::unlock( $appData );
			}
		}

		/**
		 *	The features an install of a theme places: those of its requirements the project has not, and what they ask for, deepest first - the order and the choice of the version are the
		 *	ones of the kernel's plan (\Nino\Catalogue::install()), which is what is placed and switched on. A requirement the catalogue cannot serve is left out: the install refuses it with words
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$catalogue		A parsed catalogue
		 *	@param		array 		$requires			Feature keys
		 *	@param		array 		$chain				What the plan has so far, 'feature:key'
		 *
		 *	@return 	array											Entries of features of the catalogue
		 */
		private static function _needed( array &$appData, array $catalogue, array $requires, array $chain ): array {

			$plan = [];

			foreach( $requires as $required ) {

				if( in_array( 'feature:'. $required, $chain, true ) === true || \Nino\Features::get( $appData, $required ) !== null )
					continue;

				$entry = null;

				foreach( $catalogue['packages'] as $candidate )
					if( $candidate['kind'] === \Nino\Packages::FEATURE && $candidate['key'] === $required && \Nino\Features::satisfies( $candidate['nino'] ) === true
						&& array_filter( (array) $candidate['php']['ext'], static fn( string $ext ): bool => extension_loaded( $ext ) === false ) === [] )
						if( $entry === null || version_compare( preg_replace( '/-.*$/', '', $candidate['version'] ) ?? '', preg_replace( '/-.*$/', '', $entry['version'] ) ?? '' ) > 0 )
							$entry = $candidate;

				if( $entry === null )
					continue;

				foreach( [ ...self::_needed( $appData, $catalogue, (array) $entry['requires'], [ ...$chain, 'feature:'. $required ] ), $entry ] as $sub ) {
					$chain[] = 'feature:'. $sub['key'];
					$plan[] = $sub;
				}
			}

			return $plan;
		}

		/**
		 *	The keys of the features that are switched on
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											Feature keys
		 */
		private static function _active( array &$appData ): array {

			$keys = [];

			foreach( \Nino\Features::all( $appData ) as $feature )
				if( $feature['active'] === true )
					$keys[] = $feature['key'];

			return $keys;
		}

		/**
		 *	The posted key of a theme, or null where it is none
		 *
		 *	@param		array 		$data					The posted payload
		 *
		 *	@return 	string|null
		 */
		private static function _key( array $data ): ?string {

			$key = $data['key'] ?? null;

			return is_string( $key ) === true && strlen( $key ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $key ) === 1 ? $key : null;
		}

		/**
		 *	What a theme file holds and what stands in the way of its key, for the question before it is kept
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$read					What Theme::read() answered
		 *	@param		int				$modified			The time the file was last changed on the machine it was chosen on, in seconds, as the browser says it; 0 where it says none. It is only shown
		 *
		 *	@return 	array											'key', 'name', 'description', 'version', 'license', 'picture' (a data address or null), 'files', 'parts', 'styles', 'blocks', 'groups' => the groups of its parts
		 *																this project has not, 'taken' => null or [ 'version', 'time' ] of the own theme of the key, 'other' => whether a delivered or an installed theme has the key, 'as' => the key the
		 *																file is kept under where the key is not free for it - '' where it is, 'modified'
		 */
		private static function _preview( array &$appData, array $read, int $modified ): array {

			$files = $read['files'];
			$theme = (array) json_decode( (string) $files['theme.json'], true );
			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$target = Theme::keepTarget( $appData, $read['key'] );
			$groups = [];
			$parts = $styles = $blocks = 0;

			foreach( array_keys( $files ) as $path )
				if( preg_match( '~^parts/([a-z0-9-]+)/part\.json$~D', (string) $path, $found ) === 1 ) {

					$parts++;

					// The page is no group of a feature
					if( $found[1] !== 'page' && isset( \Nino\Components::groups( $appData )[$found[1]] ) === false )
						$groups[] = $found[1];
				}
				elseif( preg_match( '~^parts/[a-z0-9-]+/looks/[^/]+\.css$~D', (string) $path ) === 1 )
					$styles++;
				elseif( preg_match( '~^blocks/[a-z0-9-]+/block\.json$~D', (string) $path ) === 1 )
					$blocks++;

			sort( $groups, SORT_STRING );

			return [
				'key'					=> self::_shown( $read['key'] ),
				'name'				=> self::_shown( \Nino\Features::localized( $theme['name'] ?? '', $locale ) ),
				'description'	=> self::_shown( \Nino\Features::localized( $theme['description'] ?? '', $locale ), 400 ),
				'version'			=> self::_shown( $read['version'] ),
				'license'			=> self::_shown( is_string( $theme['license'] ?? null ) === true ? $theme['license'] : '', 32 ),
				'picture'			=> isset( $files['preview.webp'] ) === true ? self::PICTURE. base64_encode( $files['preview.webp'] ) : null,
				'files'				=> count( $files ),
				'parts'				=> $parts,
				'styles'			=> $styles,
				'blocks'			=> $blocks,
				'groups'			=> array_map( static fn( string $group ): string => self::_shown( $group ), array_slice( $groups, 0, 20 ) ),
				'taken'				=> $target['own'] === null ? null : [ 'version' => self::_shown( $target['own']['version'] ), 'time' => $target['own']['time'] ],
				'other'				=> $target['other'],
				'as'					=> $target['own'] !== null || $target['other'] === true ? Theme::keepFree( $appData, $read['key'] ) : '',
				'modified'		=> $modified,
			];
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

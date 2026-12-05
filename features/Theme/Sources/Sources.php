<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Sources	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			The sources a theme can be taken from: the theme delivered with this feature, the themes installed as packages and the themes of the project
	 *
	 *										A source is a folder in the form of a theme and is only read. The working theme is a copy, taken from a source by Theme::activate();
	 *										what happens to a source afterwards - an installed package that is updated or removed, an own theme that is deleted - does not touch the
	 *										working theme.
	 *
	 *										shipped		features/Theme/install/data/theme/start/ - the one theme the feature delivers; where the folder is not there, it is not listed
	 *										installed	private/packages/themes/<key>/ - what \Nino\Packages::installed() names
	 *										own				private/data/theme/own/<key>/ - a folder whose theme.json says the key of the folder
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Sources {

		// The kinds of source
		public const string SHIPPED = 'shipped';
		public const string INSTALLED = 'installed';
		public const string OWN = 'own';
		public const array KINDS = [ self::SHIPPED, self::INSTALLED, self::OWN ];

		/**
		 *	The sources there are: the shipped one first, then the installed ones and the own ones, each by key
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'kind', 'key', 'version', 'name' (text or locale => text), 'description', 'license', 'preview', 'dir' (absolute) ], ... ]
		 */
		public static function all( array &$appData ): array {

			$list = [];

			foreach( self::KINDS as $kind )
				foreach( self::_keys( $appData, $kind ) as $key )
					if( ( $source = self::get( $appData, $kind, $key ) ) !== null )
						$list[] = $source;

			return $list;
		}

		/**
		 *	How many themes of a kind there are: the folders that are listed by their names, whatever is in them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					One of KINDS
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, string $kind ): int {
			return count( self::_keys( $appData, $kind ) );
		}

		/**
		 *	One source
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					One of KINDS
		 *	@param		string		$key					The key of the theme
		 *
		 *	@return 	array|null								As all() lists it; null where the kind is none or there is no such theme in it. 'license' is the word theme.json says, '' for none; 'preview' says
		 *																whether the folder has a picture: a preview.webp that is a file, no link, no larger than \Nino\Packages::MAX_PREVIEW and a WebP of the size a picture of a theme has - preview() gives it
		 */
		public static function get( array &$appData, string $kind, string $key ): ?array {

			$dir = self::dir( $appData, $kind, $key );
			$file = $dir. '/theme.json';

			if( $dir === '' || is_dir( $dir ) === false || is_link( $dir ) === true || is_file( $file ) === false || is_link( $file ) === true || (int) filesize( $file ) > \Nino\Packages::MAX_JSON )
				return null;

			$bytes = @file_get_contents( $file );
			$says = $bytes === false ? null : \Nino\Packages::identity( \Nino\Packages::THEME, [ 'theme.json' => $bytes ] );

			// The key a theme says is the key it is listed by: the folder of an installed or an own theme is named for it
			if( $says === null || $says['key'] !== $key )
				return null;

			$json = (array) json_decode( (string) $bytes, true );

			return [
				'kind'				=> $kind,
				'key'					=> $key,
				'version'			=> $says['version'],
				'name'				=> $json['name'] ?? $key,
				'description'	=> $json['description'] ?? '',
				'license'			=> is_string( $json['license'] ?? null ) === true ? $json['license'] : '',
				'preview'			=> self::_picture( $dir ) !== null,
				'dir'					=> $dir,
			];
		}

		/**
		 *	The picture of a source: the bytes of its preview.webp, as a package may hold one - a WebP of at most \Nino\Packages::MAX_PREVIEW bytes and \Nino\Blocks::MAX_SIDE
		 *	pixels on a side. A file that is no such picture, as a folder of the own themes may hold one that was put there by hand, is none; the file is a link or larger than the
		 *	limit and is not read at all
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					One of KINDS
		 *	@param		string		$key					The key of the theme
		 *
		 *	@return 	string|null								The bytes; null where there is no such theme, it has no picture or the picture is none
		 */
		public static function preview( array &$appData, string $kind, string $key ): ?string {

			$source = self::get( $appData, $kind, $key );

			return $source === null ? null : self::_picture( $source['dir'] );
		}

		/**
		 *	The bytes of the picture of a folder: the one rule that says a source has a picture and that gives it
		 *
		 *	@param		string		$dir					The folder of a source
		 *
		 *	@return 	string|null								null for a folder with no picture, or one that is no picture
		 */
		private static function _picture( string $dir ): ?string {

			$file = self::_previewFile( $dir );

			if( $file === '' )
				return null;

			$bytes = @file_get_contents( $file, false, null, 0, \Nino\Packages::MAX_PREVIEW );

			return is_string( $bytes ) === true && Picture::fits( $bytes ) === true ? $bytes : null;
		}

		/**
		 *	The file of the picture of a folder, where it is there to be read
		 *
		 *	@param		string		$dir					The folder of a source
		 *
		 *	@return 	string										The path; '' for a folder with no preview.webp that is a file, no link, not empty and within the limit
		 */
		private static function _previewFile( string $dir ): string {

			$file = $dir. '/preview.webp';

			return is_file( $file ) === true && is_link( $file ) === false && (int) filesize( $file ) > 0 && (int) filesize( $file ) <= \Nino\Packages::MAX_PREVIEW ? $file : '';
		}

		/**
		 *	The folder of a source, absolute
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$kind					One of KINDS
		 *	@param		string		$key					The key of the theme; of the shipped theme, the key its theme.json says
		 *
		 *	@return 	string										'' for a kind that is none or a key that is no name of a folder
		 */
		public static function dir( array &$appData, string $kind, string $key ): string {

			if( strlen( $key ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $key ) !== 1 )
				return '';

			return match( $kind ) {
				self::SHIPPED		=> self::shipped(),
				self::INSTALLED	=> \Nino\Packages::dir( $appData, \Nino\Packages::THEME, $key ),
				self::OWN				=> \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::OWN. '/'. $key ),
				default					=> '',
			};
		}

		/**
		 *	The folder of the theme this feature delivers
		 *
		 *	@return 	string
		 */
		public static function shipped(): string {
			return \Nino\Features::dir(). '/Theme'. \Nino\Modules\Theme::SHIPPED;
		}

		/**
		 *	The keys of the themes of a kind: of the shipped one, the key of its theme.json
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind
		 *
		 *	@return 	array
		 */
		private static function _keys( array &$appData, string $kind ): array {

			if( $kind === self::INSTALLED )
				return array_map( 'strval', array_keys( \Nino\Packages::installed( $appData, \Nino\Packages::THEME ) ) );

			if( $kind === self::SHIPPED ) {

				$file = self::shipped(). '/theme.json';
				$bytes = is_file( $file ) === true && is_link( $file ) === false && (int) filesize( $file ) <= \Nino\Packages::MAX_JSON ? @file_get_contents( $file ) : false;
				$says = $bytes === false ? null : \Nino\Packages::identity( \Nino\Packages::THEME, [ 'theme.json' => $bytes ] );

				return $says === null ? [] : [ $says['key'] ];
			}

			$parent = \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::OWN );
			$keys = [];

			foreach( is_dir( $parent ) === true ? (array) scandir( $parent ) : [] as $name )
				if( is_string( $name ) === true && $name !== '' && $name[0] !== '.' && is_link( $parent. '/'. $name ) === false && is_dir( $parent. '/'. $name ) === true )
					$keys[] = $name;

			sort( $keys, SORT_STRING );

			return $keys;
		}
	}
}

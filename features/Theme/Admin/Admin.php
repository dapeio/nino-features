<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Admin		The /_admin panel of the Theme feature - see docs/features.md, "The panel"
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	use Nino\Modules\Theme as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Theme\Admin				The panel "Theme": which theme the website shows - its name, version and the source it was taken from - and what the last build did not take
	 *
	 *										theme/open answers the working theme and the report of the build: the parts that rest, the values that were passed over, the file that makes
	 *										the folder no theme, the paths no part of a theme names, a stylesheet that was changed by hand and a brand that Design refuses. Where the folder
	 *										holds no theme the answer says so and nothing else. The panel reads and changes nothing but what a request of the workbench changes anyway:
	 *										where the stamp of the folder is not the one of the report, the answer is made after a build
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		// The most entries of a list the answer carries; the number there are is in the answer as well
		private const int MOST = 50;

		// The codes of a problem of the folder that the texts of the panel have words for, in each language of the panel
		private const array OWN = [ 'unreadable', 'empty', 'swap', 'busy', 'unlockable', 'unfinished' ];

		public static function perm(): string {
			return Feature::PERM;
		}

		public static function actions(): array {
			return [ 'theme/open' => [ self::class, 'apiOpen' ] ];
		}

		public static function nav(): array {
			return [ 'theme', '/_admin/theme/nav', 56 ];
		}

		// The sign of the rail entry: Lucide swatch-book, geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 17a4 4 0 0 1-8 0V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2Z"/><path d="M16.7 13H19a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2H7"/><path d="M 7 17h.01"/><path d="m11 8 2.3-2.3a2 2 0 0 1 2.8 0l2.4 2.4a2 2 0 0 1 0 2.8L15 16"/></svg>';
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ) ];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The screen: the working theme and the report of the build. The build the stamp asks for is made first, as for any request of the workbench
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOpen( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			Feature::refresh( $appData, true );

			if( Feature::working( $appData ) === false ) {
				\Nino\Http::ok( $request, [ 'theme' => null, 'report' => null ] );
				return;
			}

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$report = Feature::report( $appData );

			// The theme the website shows is the one of the last good build, the one its report holds. theme.json on the disk is read only where there is no build yet; where it is another
			// than the build - a change by hand that is not built or was refused - the problem of the report says so, and the panel names the theme of the build
			$file = Store::dir( $appData ). '/theme.json';
			$bytes = is_file( $file ) === true && is_link( $file ) === false && (int) filesize( $file ) <= \Nino\Packages::MAX_JSON ? @file_get_contents( $file ) : false;
			$disk = $bytes === false ? null : json_decode( $bytes, true );
			$built = is_array( $report['theme'] ?? null ) === true && $report['theme'] !== [] ? $report['theme'] : null;
			$theme = $built ?? ( is_array( $disk ) === true ? $disk : [] );

			// The description and the license are not in the report: they are the ones of the disk where the disk says what the build says, and none where it does not
			$same = is_array( $disk ) === true;

			foreach( $built ?? [] as $key => $value )
				if( $value !== null && $value !== '' && json_encode( $disk[$key] ?? null ) !== json_encode( $value ) )
					$same = false;

			if( $same === true )
				$theme += (array) $disk;

			$source = is_array( $theme['source'] ?? null ) === true ? $theme['source'] : null;
			$problem = is_array( $report['problem'] ?? null ) === true ? $report['problem'] : null;

			// A file that is missing is named by the checker in its params and not in its path
			if( $problem !== null && ( $problem['path'] ?? '' ) === '' && ( $problem['code'] ?? '' ) === 'missing' && is_string( $problem['params'][1] ?? null ) === true )
				$problem['path'] = $problem['params'][1];
			$resting = array_values( array_filter( (array) ( $report['resting'] ?? [] ), 'is_array' ) );
			$dropped = array_values( array_filter( (array) ( $report['dropped'] ?? [] ), 'is_array' ) );
			$absent = array_values( array_filter( (array) ( $report['absent'] ?? [] ), 'is_string' ) );
			$skipped = array_values( array_filter( (array) ( $report['skipped'] ?? [] ), 'is_string' ) );
			$brand = is_array( $report['brand'] ?? null ) === true ? $report['brand'] : null;

			\Nino\Http::ok( $request, [
				'theme'		=> [
					'key'					=> self::_shown( (string) ( $theme['key'] ?? '' ) ),
					'name'				=> self::_words( $theme['name'] ?? '', $locale ),
					'version'			=> self::_shown( (string) ( $theme['version'] ?? '' ) ),
					'description'	=> self::_words( $theme['description'] ?? '', $locale ),
					'license'			=> self::_shown( (string) ( $theme['license'] ?? '' ) ),
					'source'			=> $source === null ? null : [ 'key' => self::_shown( (string) ( $source['theme'] ?? '' ) ), 'name' => self::_words( $source['name'] ?? '', $locale ), 'version' => self::_shown( (string) ( $source['version'] ?? '' ) ) ],
				],
				'report'	=> [
					'built'			=> is_array( $report['built'] ?? null ) === true ? (int) ( $report['built']['at'] ?? 0 ) : null,
					'problem'		=> $problem === null ? null : self::_problem( $problem, $locale ),
					'resting'		=> array_map( static fn( array $part ): array => [ 'part' => self::_shown( (string) ( $part['part'] ?? '' ) ), 'contract' => self::_shown( (string) ( $part['contract'] ?? '' ) ), 'why' => (string) ( $part['why'] ?? '' ) === 'version' ? 'version' : 'feature', 'have' => self::_shown( (string) ( $part['have'] ?? '' ) ) ], array_slice( $resting, 0, self::MOST ) ),
					'dropped'		=> array_map( static fn( array $value ): array => [ 'part' => self::_shown( (string) ( $value['part'] ?? '' ) ), 'token' => self::_shown( (string) ( $value['token'] ?? '' ) ), 'value' => self::_shown( (string) ( $value['value'] ?? '' ) ), 'why' => in_array( $value['why'] ?? '', [ 'token', 'value', 'standard' ], true ) === true ? $value['why'] : 'value' ], array_slice( $dropped, 0, self::MOST ) ),
					'absent'		=> array_map( static fn( string $name ): string => self::_shown( $name ), array_slice( $absent, 0, self::MOST ) ),
					'skipped'		=> array_map( static fn( string $path ): string => self::_shown( $path ), array_slice( $skipped, 0, self::MOST ) ),
					'more'			=> [ 'resting' => count( $resting ), 'dropped' => count( $dropped ), 'absent' => count( $absent ), 'skipped' => count( $skipped ) ],
					'foreign'		=> ( $report['foreign'] ?? false ) === true,
					'brand'			=> $brand === null ? null : self::_shown( (string) ( $brand['key'] ?? '' ) ),
				],
			] );
		}

		/**
		 *	The problem of the folder as the panel says it. The words of this feature's own codes are in the texts of the panel, in each of its languages. A code of the kernel is said
		 *	with its file and its code, and with the English sentence of the log only where the panel is English
		 *
		 *	@param		array			$problem			The problem of the report
		 *	@param		string		$locale
		 *
		 *	@return 	array											[ 'path', 'code', 'own' => whether the panel has the words, 'message' => the English sentence, '' for none ]
		 */
		private static function _problem( array $problem, string $locale ): array {

			$code = (string) ( $problem['code'] ?? '' );
			$own = in_array( $code, self::OWN, true );

			return [
				'path'			=> self::_shown( (string) ( $problem['path'] ?? '' ) ),
				'code'			=> self::_shown( $code, 40 ),
				'own'				=> $own,
				'message'		=> $own === false && str_starts_with( $locale, 'en' ) === true ? self::_shown( (string) ( $problem['message'] ?? '' ), 300 ) : '',
			];
		}

		/**
		 *	A text of a file of the project as the panel says it: a name or a description is a text or a map of language => text
		 *
		 *	@param		mixed			$value
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function _words( mixed $value, string $locale ): string {
			return self::_shown( is_string( $value ) === true || is_array( $value ) === true ? \Nino\Features::localized( $value, $locale ) : '', 400 );
		}

		/**
		 *	A name, a path or a value of a file of the project as a sentence may carry it: valid text, cut, and without what is no text. It stays text for the panel,
		 *	which sets it with textContent
		 *
		 *	@param		string		$text
		 *	@param		int				$length
		 *
		 *	@return 	string
		 */
		private static function _shown( string $text, int $length = 120 ): string {
			return mb_substr( preg_replace( '/[\p{Cc}\p{Cf}]/u', '', mb_scrub( $text ) ) ?? '', 0, $length );
		}
	}
}

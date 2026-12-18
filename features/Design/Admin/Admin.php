<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Design\Admin	The /_admin panel of the Design feature - see docs/features.md, "The panel"
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\Design {

	use Nino\Modules\Design as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Design\Admin			The panel "Design": the colours, the tone, the mode and the four fonts of the brand, the three sizes, the way to the
	 *										image places of the logo and the palette that is worked out of the colours - beside a preview of the site that
	 *										shows the draft, and one bar that saves it as a whole
	 *
	 *										design/open answers the values the project set, the suggestion, the standard, the roles of the brand that are painted - which say whether
	 *										the second colour is offered, see Design::roles() - and what the draft would be; design/preview takes
	 *										a draft - the values as they stand on the screen - and answers the token of its preview, and what the palette of the draft is;
	 *										design/save writes the values under the lock of their file on the stamp they were read with, and builds the stylesheet.
	 *										All three are guarded with the right of the panel, which no role gets by itself. A draft is never written to a file of the project
	 *
	 *										The pane has a tab beside the screen: Fonts (Typefaces), the families of public/fonts/ and the repository to install them from, under
	 *										the same right
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		// The most pages a preview offers
		private const int PAGES = 100;

		public static function perm(): string {
			return Feature::PERM;
		}

		public static function actions(): array {
			return [
				'design/open'		=> [ self::class, 'apiOpen' ],
				'design/save'		=> [ self::class, 'apiSave' ],
				'design/preview'	=> [ self::class, 'apiPreview' ],
			];
		}

		public static function nav(): array {
			return [ 'design', '/_admin/design/nav', 55 ];
		}

		// The tabs the panel brings, each with a right of its own: the fonts of the project (see Typefaces) and its own stylesheet (see ProjectCss). The tab of the settings, which the registry attaches to a feature that declares some,
		// comes after it
		public static function tabs(): array {
			return [ Typefaces::class, ProjectCss::class ];
		}

		// The sign of the rail entry: Lucide palette, geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.9 0 1.6-.7 1.6-1.6 0-.4-.2-.8-.5-1.1-.3-.3-.4-.7-.4-1.1 0-.9.7-1.6 1.6-1.6H16c3.1 0 6-2.5 6-5.5C22 6 17.5 2 12 2z"/></svg>';
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ) ];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		public static function log( string $action, array $data ): string {

			return match( $action ) {
				'design/save'	=> 'Save Design',
				default				=> '',
			};
		}

		/**
		 *	The pages of the site a preview may show: the paths of the routes that answer html, as the kernel lists them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'path' => ..., 'title' => ... ], ... ], at most PAGES
		 */
		public static function pages( array &$appData ): array {

			$pages = [];

			foreach( \Nino\Http::pages( (array) ( $appData['/nino/http/routes'] ?? [] ) ) as $page )
				if( $page['html'] === true && $page['wildcard'] === false && $page['status'] < 400 && isset( $pages[$page['path']] ) === false )
					$pages[$page['path']] = [ 'path' => $page['path'], 'title' => trim( \Nino\Html::renderTextfill( $appData, '/_nino/webpage'. $page['uri']. '/title' ) ) ];

			return array_slice( array_values( $pages ), 0, self::PAGES );
		}

		/**
		 *	The screen: what the project set, the suggestion, the standard, the fonts there are, the pages a preview may show, the roles that are painted
		 *	(null where nobody says) and what the values say
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOpen( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$values = Feature::values( $appData );
			$suggestion = Feature::suggestion( $appData );

			\Nino\Http::ok( $request, [
				'values'		=> (object) $values,
				'stamp'			=> Feature::stamp( $values ),
				'suggested'	=> (object) $suggestion,
				'defaults'	=> Brand::defaults( $appData ),
				'follow'		=> Brand::mix( $appData ),
				'sizes'			=> array_map( 'array_keys', Feature::FACTORS ),
				'fonts'			=> self::_fonts( $appData ),
				'pages'			=> self::pages( $appData ),
				'roles'			=> Feature::roles( $appData ),
			] + self::_describe( $appData, $values, $suggestion ) );
		}

		/**
		 *	Save the values as a whole: written under the lock of their file, on the stamp they were read with - another tab or another person that
		 *	wrote them since is a conflict, and Overwrite of the panel saves once more on the stamp of what is stored, after the values of the other tab that it did not touch were taken (a request that says force writes over whatever is there) - and the stylesheet is built from them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiSave( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$force = ( $data['force'] ?? false ) === true;
			$base = \Nino\Admin\Admin::postString( $data, 'base' );
			$failure = null;
			$clean = [];

			// Values are always sent, an empty map included: a request with none is no save of nothing
			if( is_array( $data['values'] ?? null ) === false ) {
				\Nino\Http::fail( $request, 400, 'there are no values to save', 'design_values', [ 'values' ], 'values' );
				return;
			}

			$written = \Nino\Filesystem::mutate( $appData, Feature::VALUES, static function( mixed $state, array &$appData ) use ( $data, $force, $base, &$failure, &$clean ): array|object|null {

				$stored = Feature::read( $appData, $state );

				if( $force === false && hash_equals( Feature::stamp( $stored ), $base ) === false ) {
					$failure = [ 409, 'the values were changed since they were opened', 'design_changed', [], 'values' ];
					return null;
				}

				$clean = Feature::clean( $appData, $data['values'], $stored );

				if( is_string( $clean ) === true ) {
					$failure = [ 400, 'the value of '. addcslashes( $clean, "\0..\37" ). ' is refused', 'design_values', [ self::_shown( $clean ) ], 'values' ];
					return null;
				}

				return Feature::stored( $clean );
			} );

			if( $failure !== null ) {
				\Nino\Http::fail( $request, ...$failure );
				return;
			}

			if( $written === false ) {
				\Nino\Http::fail( $request, 500, 'the values could not be written' );
				return;
			}

			// The values are stored at this point: a build that fails says so with the stamp they have, so that the next save of the screen is no conflict with its own values
			if( Feature::build( $appData ) === false ) {

				\Nino\Http::fail( $request, 500, 'the values were saved and the stylesheet could not be built', 'design_build' );
				$request['/nino/http/response']['body'] += [ 'values' => (object) $clean, 'stamp' => Feature::stamp( $clean ) ];
				return;
			}

			$suggestion = Feature::suggestion( $appData );

			\Nino\Http::ok( $request, [ 'values' => (object) $clean, 'stamp' => Feature::stamp( $clean ), 'suggested' => (object) $suggestion ] + self::_describe( $appData, $clean, $suggestion ) );
		}

		/**
		 *	The draft of the values as a preview: its stylesheet is a draft of the kernel of the kind Design::KIND, which a page that is asked for with
		 *	the token shows in place of the stylesheet of the brand. Nothing of it is written to a file of the project. The answer is what the palette of
		 *	the draft says; the values of the draft are the screen's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiPreview( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$stored = Feature::values( $appData );
			$values = array_key_exists( 'values', $data ) === true ? Feature::clean( $appData, $data['values'], $stored ) : $stored;

			if( is_string( $values ) === true ) {
				\Nino\Http::fail( $request, 400, 'the value of '. addcslashes( $values, "\0..\37" ). ' is refused', 'design_values', [ self::_shown( $values ) ], 'values' );
				return;
			}

			$suggestion = Feature::suggestion( $appData );
			$token = \Nino\Preview::issue( $appData, Feature::KIND, self::perm(), [ 'css' => Feature::css( $appData, $values, $suggestion ) ], \Nino\Admin\Admin::postString( $data, 'token' ), Feature::PREVIEWS_MAX );

			if( $token === '' ) {
				\Nino\Http::fail( $request, 500, 'the preview could not be written' );
				return;
			}

			\Nino\Http::ok( $request, [ 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL ] + self::_describe( $appData, $values, $suggestion ) );
		}

		/**
		 *	What a set of values says: each value as it stands, which keys are named, the fonts that are named and no folder has, and the palette -
		 *	worked out of the colours where one is named, the reset's otherwise - and the reset's tint, accent and on-accent where the first colour is not named - with the contrast of every pair a part reads
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$values				As Design::values() answers it
		 *	@param		array			$suggestion		As Design::suggestion() answers it
		 *
		 *	@return 	array											effective, named, unavailable, palette; palette.gradients is '1' and '2' => off, start, end (as the stylesheet writes it:
		 *																			the end the brand named or the kernel's, moved where the writing did not hold along the run), chosen (whether the brand named the end),
		 *																			known (whether the start and the end - for a veil the start - are the brand's own: a gradient is corrected only where they are), on (the writing on the start; for a veil an object light and dark, the ink of that mode on the ground base, which is what the stylesheet writes as the ink of the page), adjusted (whether the end that is written is another one than the end that was chosen), before and after (the least contrast of the writing over the run, with the end as it was and
		 *																			as it is written; null for a veil and a gradient that is off), veil (null, or the opacity in percent for light and dark; null for a veil whose start the brand does not know, whose on is then null as well)
		 */
		private static function _describe( array &$appData, array $values, array $suggestion ): array {

			$effective = Brand::effective( $appData, $values, $suggestion );
			$named = Brand::named( $values, $suggestion );

			if( isset( $effective['color-2'] ) === true && Brand::colours( $effective, $named ) === true ) {

				$source = 'brand';
				$palette = Palette::make( $effective['color-1'], $effective['color-2'], $effective['tone'] );
				$palette['color-1'] = $effective['color-1'];
				$palette['color-2'] = $effective['color-2'];

				// Where the first colour is not named the stylesheet writes no tint, accent and on-accent (see Design::css()): the page has the reset's,
				// and so the palette shows the reset's, and the contrast figures are theirs
				if( in_array( 'color-1', $named, true ) === false && ( $reset = Brand::reset( $appData ) ) !== [] )
					foreach( [ 'light', 'dark' ] as $mode )
						foreach( [ 'tint', 'accent', 'on' ] as $role )
							$palette[$mode][$role] = $reset[$mode][$role];
			}
			else {
				$source = 'reset';
				$palette = Brand::reset( $appData );
			}

			// The fonts that are named and that no folder has: they stay the value, and the stylesheet draws the stack of the system for them
			$fonts = Brand::fonts( $appData );
			$unavailable = array_values( array_filter( [ 'font-title', 'font-text', 'font-button', 'font-mono' ], static fn( string $key ): bool => in_array( $key, $named, true ) === true && isset( $fonts[$effective[$key]] ) === false ) );

			// What the writing on each gradient does along its run, and what a veil allows: the figures the stylesheet is written from. Contrast is floored to two places as in 'contrast'
			$floor = static fn( ?float $ratio ): ?float => $ratio === null ? null : floor( $ratio * 100 + 1e-9 ) / 100;
			$gradients = [];

			// Where Nino.css gives no colour to work with (Brand::effective()) there is no gradient to show either
			foreach( isset( $effective['color-1'], $effective['color-2'] ) === true ? Feature::gradients( $effective, $named ) : [] as $number => $gradient )
				$gradients[$number] = [ 'off' => $gradient['off'], 'start' => $gradient['start'], 'end' => $gradient['end'], 'chosen' => $gradient['chosen'], 'known' => $gradient['known'], 'on' => $gradient['on'], 'adjusted' => $gradient['adjusted'],
					'before' => $floor( $gradient['before'] ), 'after' => $floor( $gradient['after'] ),
					'veil' => $gradient['veil'] === null ? null : [ 'light' => $gradient['veil']['light']['opacity'], 'dark' => $gradient['veil']['dark']['opacity'] ] ];

			return [
				'effective'		=> $effective,
				'named'				=> $named,
				'unavailable'	=> $unavailable,
				'palette'			=> [
					'source'		=> $source,
					'veil'			=> Palette::VEIL,
					'colors'		=> (object) $palette,
					'contrast'	=> (object) ( $palette === [] ? [] : array_map( static fn( float $ratio ): float => floor( $ratio * 100 + 1e-9 ) / 100, Palette::pairs( $palette, $palette['color-1'], $palette['color-2'] ) ) ),
					// The gradients are no pair of 'contrast': the badge of the panel counts those
					'gradients'	=> (object) $gradients,
				],
			];
		}

		/**
		 *	The fonts the screen offers: the stacks of the system and every folder of public/fonts/
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ [ 'key' => ..., 'name' => ..., 'system' => bool, 'mono' => bool ], ... ]
		 */
		private static function _fonts( array &$appData ): array {

			$list = [];

			foreach( Brand::fonts( $appData ) as $slug => $font )
				$list[] = [ 'key' => $slug, 'name' => $font['name'], 'system' => $font['system'], 'mono' => $font['mono'] ];

			return $list;
		}

		/**
		 *	A key or a value as a sentence may carry it: cut, and without what is no text
		 *
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		private static function _shown( string $text ): string {
			return mb_substr( preg_replace( '/[\p{Cc}\p{Cf}]/u', '', $text ) ?? '', 0, 60 );
		}
	}
}

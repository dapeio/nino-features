<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\ThemeLab\Admin	The /_admin panel of the ThemeLab feature - see docs/features.md, "The panel"
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Theme;
	use Nino\Modules\ThemeLab as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Admin		The panel "Theme lab": the work surface at the working theme and the draft that its preview draws
	 *
	 *										theme-lab/list answers whether the website is a theme website, the working theme (key, name, version), its stamp, the pages the preview may show and the groups
	 *										of components that have a demo. Looking changes nothing. theme-lab/preview takes the draft - the text files that differ from the working theme, and the stamp they were
	 *										made on - and hands it to the kernel's preview (\Nino\Preview::issue(), the kind Feature::KIND), which answers the token and the query that make a request for a page
	 *										of the website draw the draft; the token the screen holds goes with the next draft, so that it is renewed and not made anew. A website that is no theme website refuses
	 *										it with the code theme-lab_no_theme; a stamp that is not the one of the working theme with theme-lab_changed, after which the screen reads the theme anew; files that
	 *										are no text files, or that make no theme laid over the working theme, with theme-lab_files and theme-lab_refused; a draft larger than the preview keeps with
	 *										theme-lab_large. theme-lab/list also answers the tokens of the page and of every group that has components with tokens, with the part.json of the working theme, and cssSet, the custom properties that the stylesheets of the working theme declare (a token among them is set by the CSS of the theme). theme-lab/save writes the changed
	 *										part.json files of the draft (parts/<group>/part.json and parts/page/part.json, and in them only the tokens) through Theme::write(), soft and on the stamp the screen read - a part that holds only its contract is removed and a part with no tokens has no key tokens (Feature::emptied()); a value that
	 *										\Nino\Components::validValue() refuses is 400 at the field files, and a stamp that is not the working theme's is 409 theme-lab_changed. The preview writes nothing to the working
	 *										theme. The save writes the theme.css of the draft whole or not at all: the rule of the kernel for the css of a theme says its findings, with their lines, in the answer
	 *										(theme-lab_css), and theme-lab/css asks the same rule without writing; and the theme.json of the draft, whose key and source are the working theme's and whose brand is the working
	 *										theme's, none, or the values the project holds in Design - the one way they come into a theme. theme-lab/list answers the bytes of both files, the picture as a data address, the
	 *										values of Design and the languages of the site. theme-lab/picture makes the preview.webp of a screenshot (Theme::picture()) and writes it, soft. theme-lab/keep keeps the working
	 *										theme under the key its new name makes (Theme::keep()): a key that is taken is theme-lab_exists with what is there, and how = replace puts the new one in its place. theme-lab/download answers
	 *										the working theme as the file Theme packs (Theme::pack()). Every writing action carries the stamp the screen read, and every action asks for the right of the panel
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		// The words a name and a key are cut to
		private const int NAME = 120;

		public static function perm(): string {
			return Feature::PERM;
		}

		public static function actions(): array {

			return [
				'theme-lab/list'		=> [ self::class, 'apiList' ],
				'theme-lab/preview'	=> [ self::class, 'apiPreview' ],
				'theme-lab/save'		=> [ self::class, 'apiSave' ],
				'theme-lab/css'			=> [ self::class, 'apiCss' ],
				'theme-lab/picture'	=> [ self::class, 'apiPicture' ],
				'theme-lab/keep'		=> [ self::class, 'apiKeep' ],
				'theme-lab/download'	=> [ self::class, 'apiDownload' ],
			];
		}

		public static function nav(): array {
			return [ 'theme-lab', '/_admin/theme-lab/nav', 58 ];
		}

		// The sign of the rail entry: Lucide flask-conical, geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2v6a2 2 0 0 0 .245.96l5.51 10.08A2 2 0 0 1 18 22H6a2 2 0 0 1-1.755-2.96l5.51-10.08A2 2 0 0 0 10 8V2"/><path d="M6.453 15h11.094"/><path d="M8.5 2h7"/></svg>';
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ) ];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The screen: the working theme and what the preview may show. Nothing is changed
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
			$website = Theme::working( $appData );
			$theme = $website === true ? Theme::current( $appData )['theme'] : null;
			$stamp = Theme::stamp( $appData );

			\Nino\Http::ok( $request, [
				'website'	=> $website,
				'stamp'		=> $stamp,
				'theme'		=> $website === false ? null : [
					'key'			=> self::_shown( is_array( $theme ) === true ? $theme['key'] ?? '' : '' ),
					'name'		=> self::_shown( is_array( $theme ) === true ? \Nino\Features::localized( $theme['name'] ?? '', $locale ) : '' ),
					'version'	=> self::_shown( is_array( $theme ) === true ? $theme['version'] ?? '' : '', 32 ),
				],
				'pages'		=> array_map( static fn( array $page ): array => [ 'path' => $page['path'], 'title' => self::_shown( $page['title'] ) ] + ( isset( $page['portal'] ) === true ? [ 'portal' => true ] : [] ), $website === true ? Feature::pages( $appData ) : [] ),
				'demos'		=> array_map( static fn( array $demo ): array => [ 'key' => $demo['key'], 'label' => self::_shown( $demo['label'] ) ], $website === true ? Feature::demos( $appData, $locale ) : [] ),
				'tokens'	=> $website === true ? Feature::tokens( $appData, $locale ) : [],
				'cssSet'	=> $website === true ? Feature::cssSet( $appData ) : [],
			] + ( $website === true ? Feature::details( $appData ) : [] ) );
		}

		/**
		 *	The draft as a preview: the token the screen draws the website with. The files are the text files that differ from the working theme; laid over it they have to make a
		 *	theme, which the kernel's check of a theme says. Nothing of it is written to the working theme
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

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return;
			}

			if( \Nino\Admin\Admin::postString( $data, 'stamp' ) !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			$files = $data['files'] ?? [];

			if( is_array( $files ) === false || array_filter( $files, static fn( mixed $bytes, mixed $path ): bool => is_string( $bytes ) === false || is_string( $path ) === false || $path === '', ARRAY_FILTER_USE_BOTH ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'the files of the draft are no text files', 'theme-lab_files', [], 'files' );
				return;
			}

			$draft = [ 'files' => $files, 'stamp' => Theme::stamp( $appData ) ];
			$encoded = json_encode( $draft, JSON_UNESCAPED_SLASHES );

			if( $encoded === false || strlen( $encoded ) > \Nino\Preview::MAX_BYTES ) {
				\Nino\Http::fail( $request, 413, 'the draft is larger than a preview keeps', 'theme-lab_large', [ (int) ( \Nino\Preview::MAX_BYTES / 1048576 ) ], 'files' );
				return;
			}

			// What is laid over the working theme has to be a theme: the check is the one of the kernel, over the files as the preview will have them
			if( $files !== [] && ( $problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, array_replace( Theme::current( $appData )['files'], $files ) ) ) !== null ) {
				\Nino\Http::fail( $request, 400, 'the files of the draft make no theme: '. Theme::why( $problem ), 'theme-lab_refused', [ self::_shown( (string) ( $problem['path'] ?? '' ), 120 ), self::_shown( (string) ( $problem['code'] ?? '' ), 40 ) ], 'files' );
				return;
			}

			$token = \Nino\Preview::issue( $appData, Feature::KIND, self::perm(), $draft, \Nino\Admin\Admin::postString( $data, 'token' ) );

			if( $token === '' ) {
				\Nino\Http::fail( $request, 500, 'the preview could not be written' );
				return;
			}

			\Nino\Http::ok( $request, [ 'token' => $token, 'query' => \Nino\Preview::QUERY. '='. $token, 'ttl' => \Nino\Preview::TTL ] );
		}

		/**
		 *	Save the draft: the files that differ from the working theme are written to it, as they are, and the website is built from the result. No question and no state - the
		 *	change is soft. The screen says the stamp it read; a working theme that is not as it was then is not written to and the answer is theme-lab_changed. What is written is
		 *	checked first, and a draft that holds a file this screen does not save, a part that differs in more than its tokens, a token the project does not have or a value its
		 *	kind does not take is refused whole (theme-lab_path, theme-lab_part, theme-lab_token, theme-lab_value). The files are written by Theme in their one form, so that a draft
		 *	that changes nothing changes no byte. Only files of the working theme are written: nothing of Design and nothing of the project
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

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return;
			}

			// The stamp the screen read goes to the write, which is checked under the lock of the writers
			$stamp = \Nino\Admin\Admin::postString( $data, 'stamp' );

			if( $stamp !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return;
			}

			$files = $data['files'] ?? [];

			if( is_array( $files ) === false || array_filter( $files, static fn( mixed $bytes, mixed $path ): bool => is_string( $bytes ) === false || is_string( $path ) === false || $path === '', ARRAY_FILTER_USE_BOTH ) !== [] ) {
				\Nino\Http::fail( $request, 400, 'the files of the draft are no text files', 'theme-lab_files', [], 'files' );
				return;
			}

			if( ( $problem = Feature::problem( $appData, $files ) ) !== null ) {
				self::_refused( $request, $problem );
				return;
			}

			$files = Feature::emptied( $appData, $files );
			$done = $files === [] ? [ 'problem' => null, 'written' => [] ] : Theme::write( $appData, $files, $stamp );

			if( $done['problem'] !== null ) {
				self::_failed( $request, $done['problem'] );
				return;
			}

			$details = Feature::details( $appData );

			\Nino\Http::ok( $request, [ 'stamp' => Theme::stamp( $appData ), 'written' => array_values( array_map( 'strval', $done['written'] ) ), 'parts' => Feature::parts( $appData ), 'info' => $details['info'], 'css' => $details['css'] ] );
		}

		/**
		 *	What the rule of the kernel finds in a css: nothing is changed, nothing is drawn. The screen asks it once the hand has rested, so that a css the rule refuses is said at the
		 *	field, with the lines, and is kept out of the draft. A css larger than a theme holds is refused with its own code
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiCss( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$problem = Feature::cssProblem( \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'css' ) );

			if( $problem !== null && $problem['code'] === 'theme-lab_css_large' ) {
				self::_refused( $request, $problem );
				return;
			}

			\Nino\Http::ok( $request, [ 'findings' => $problem['findings'] ?? [] ] );
		}

		/**
		 *	The picture of the theme: a screenshot is made a preview.webp by Theme (Theme::picture()) and written to the working theme, soft, on the stamp the screen read. A file that
		 *	did not arrive, one above what the kernel takes for an upload and one Theme cannot make a picture of are refused with their words, and nothing is written. The picture is
		 *	no part of the draft - a text file is - it is a file that is sent, and the answer carries the stamp after the write, which the draft the screen holds goes on with
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiPicture( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$failure = \Nino\Admin\Admin::uploadError( $_FILES['file'] ?? null );

			if( $failure !== null ) {
				\Nino\Http::fail( $request, $failure['status'], $failure['error'], $failure['code'], $failure['params'] );
				return;
			}

			$tmp = $_FILES['file']['tmp_name'] ?? null;
			$size = is_string( $tmp ) === true ? (int) @filesize( $tmp ) : 0;

			// The size is looked at before the file is read: a file above what the kernel takes is never in memory
			if( $size > \Nino\Images::MAX_UPLOAD_BYTES ) {
				\Nino\Http::fail( $request, 400, 'the picture is refused: image_too_large', 'image_too_large', [ \Nino\Images::MAX_UPLOAD_BYTES / 1048576 ] );
				return;
			}

			$made = $size < 1 ? [ 'failure' => [ 400, 'the file is empty', 'theme_picture_empty', [] ] ] : Theme::picture( $appData, (string) @file_get_contents( (string) $tmp ) );

			if( isset( $made['webp'] ) === false ) {

				[ $status, $message, $code, $params ] = $made['failure'];

				\Nino\Http::fail( $request, (int) $status, (string) $message, str_starts_with( (string) $code, 'theme_picture_' ) === true ? 'theme-lab_'. substr( (string) $code, 6 ) : (string) $code, array_map( 'strval', (array) $params ) );
				return;
			}

			$done = Theme::write( $appData, [ Feature::PICTURE => $made['webp'] ], $stamp );

			if( $done['problem'] !== null ) {
				self::_failed( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'stamp' => Theme::stamp( $appData ), 'picture' => Feature::address( $made['webp'] ) ] );
		}

		/**
		 *	Keep the working theme as a theme of its own: its name, as a person gave it, makes the key (\Nino\Feature::slug()), and Theme keeps the files of the working theme - as they
		 *	are on the disk, with every part, style and block, and not the draft of the screen - below the own themes (Theme::keep()). The lab names no catalogue: where the key is taken the
		 *	answer is theme-lab_exists with what is there, and the screen asks whether to replace it or to give another name (how = replace). A key a shipped or an installed theme has is
		 *	never taken over: Theme keeps the theme under the next free one, which the answer says. The working theme stays what it was. On the stamp the screen read
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiKeep( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$name = trim( self::_shown( \Nino\Admin\Admin::postString( $data, 'name' ) ) );
			$key = \Nino\Feature::slug( $name, \Nino\Components::NAME_LENGTH );

			if( $key === '' ) {
				\Nino\Http::fail( $request, 400, 'the name makes no key: it has no letter or digit', 'theme-lab_name', [], 'name' );
				return;
			}

			$how = \Nino\Admin\Admin::postString( $data, 'how' ) === 'replace' ? 'replace' : '';
			$working = Theme::current( $appData );

			if( $working['problem'] !== null ) {
				Theme\Admin::refuse( $request, $working['problem'] );
				return;
			}

			$done = Theme::keep( $appData, Feature::named( $working['files'], $key, $name ), $how );

			if( ( $done['problem']['code'] ?? '' ) === 'exists' ) {

				\Nino\Http::fail( $request, 409, 'a theme of the own themes has the key '. $key, 'theme-lab_exists', [ $key ], 'name' );
				$request['/nino/http/response']['body'] += [ 'taken' => [ 'key' => $key, 'version' => self::_shown( (string) ( $done['taken']['version'] ?? '' ), 32 ), 'time' => (int) ( $done['taken']['time'] ?? 0 ) ] ];
				return;
			}

			if( $done['problem'] !== null ) {
				self::_failed( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => self::_shown( $done['key'] ), 'asked' => $key, 'version' => self::_shown( $done['version'], 32 ), 'replaced' => $done['replaced'] ] );
		}

		/**
		 *	The working theme as a file: the files of the folder as Theme packs them (Theme::pack()), the same bytes for the same files, under the name <key>-<version>.tar.gz. A POST that
		 *	the screen sends into a frame it reads back, so that a refusal - a stamp that is not the working theme's among them - is said. On the stamp the screen read: what is
		 *	downloaded is the theme the screen shows. Nothing is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiDownload( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$stamp = self::_stamp( $appData, $request );

			if( $stamp === null )
				return;

			$working = Theme::current( $appData );

			if( $working['problem'] !== null ) {
				Theme\Admin::refuse( $request, $working['problem'] );
				return;
			}

			$packed = Theme::pack( $appData, $working['dir'] );

			if( $packed['problem'] !== null ) {
				self::_failed( $request, $packed['problem'] );
				return;
			}

			\Nino\Http::download( $request, $packed['bytes'], $packed['file'], 'application/gzip' );
		}

		/**
		 *	The stamp a writing request carries, held to the working theme: the answer where the project is no theme website or the stamp is not the working theme's is the refusal
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	string|null								The stamp; null where the request was answered with a refusal
		 */
		private static function _stamp( array &$appData, array &$request ): ?string {

			if( Theme::working( $appData ) === false ) {
				\Nino\Http::fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return null;
			}

			$stamp = \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'stamp' );

			if( $stamp !== Theme::stamp( $appData ) ) {
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
				return null;
			}

			return $stamp;
		}

		/**
		 *	A refusal of Theme answered as the panel Theme says it, a stamp that was not the working theme's by the code of the lab
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$problem			What a method of Theme answered under 'problem'
		 *
		 *	@return 	void
		 */
		private static function _failed( array &$request, array $problem ): void {

			if( ( $problem['code'] ?? '' ) === 'changed' )
				\Nino\Http::fail( $request, 409, 'the working theme was changed meanwhile', 'theme-lab_changed' );
			else
				Theme\Admin::refuse( $request, $problem );
		}

		/**
		 *	The refusal of a draft that cannot be saved: its code and words at the field files, and the findings of the rule for a css that holds them
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$problem			As ThemeLab::problem() answers it
		 *
		 *	@return 	void
		 */
		private static function _refused( array &$request, array $problem ): void {

			\Nino\Http::fail( $request, 400, 'the draft cannot be saved: '. $problem['code'], $problem['code'], array_map( 'strval', $problem['params'] ), 'files' );

			if( isset( $problem['findings'] ) === true )
				$request['/nino/http/response']['body'] += [ 'findings' => $problem['findings'] ];
		}

		/**
		 *	A text of the project as the screen is given it: cut, and with no control character
		 *
		 *	@param		mixed			$text
		 *	@param		int				$most					The characters it is cut to
		 *
		 *	@return 	string
		 */
		private static function _shown( mixed $text, int $most = self::NAME ): string {
			return is_string( $text ) === true ? mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ), 0, $most ) : '';
		}
	}
}

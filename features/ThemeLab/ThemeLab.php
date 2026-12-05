<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\ThemeLab			see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab					The workshop at the working theme: a work surface with the website beside it, drawn with the changes of the lab that are not saved yet
	 *
	 *										The lab holds one draft of the kind KIND: the text files that differ from the working theme and the stamp of the working theme they were made on - Theme lays
	 *										them over the files of the working theme when a request carries the token of the draft (Theme::draftFor()), and draws the stylesheet and the looks from the result.
	 *										A visitor and an account without the right of the lab are never given a draft; a draft that is made on another stamp than the stamp of the working theme draws the
	 *										working theme. The draft is written by the panel (ThemeLab\Admin) and kept by the kernel (\Nino\Preview), and nothing of it is written to the working theme.
	 *
	 *										The demo of a group of components - the piece of a page its groups/<group>/demo.tpl brings - is a page of the lab's own: a request for the start page that holds the
	 *										draft of the lab and says nino-demo=<group> is answered with a page that holds the demo, drawn with the bundle of the draft. A request that is not the lab's has
	 *										the start page as it is. The feature registers no stylesheet and no script for the website and writes no file of the project: where it is switched off the website
	 *										is as it was
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class ThemeLab {

		// The right to work in the panel and through its actions, which no role gets by itself, and the kind of the draft of the preview: { files: path => bytes, the text files
		// that differ from the working theme, stamp: the stamp of the working theme they were made on }
		public const string PERM = '/_admin/theme-lab/manage';
		public const string KIND = 'theme-lab';

		// The word of the query that asks for the demo of a group, and the folder of the page that draws it
		public const string DEMO = 'nino-demo';
		private const string TEMPLATES = '/features/ThemeLab/templates';

		// The most pages the preview offers
		public const int PAGES = 60;

		// The name of the part of the page: its tokens are the kernel's, and it is no group of the register
		public const string PAGE = 'page';

		// The group whose demo the request names, '' for none
		private static string $_demo = '';

		/**
		 *	Says the kind and the right of the draft to Theme, and watches the first stage of a request for a demo
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			self::$_demo = '';

			\Nino\Modules\Theme::draftFor( $appData, self::KIND, self::PERM, true );

			if( in_array( [ self::class, 'request' ], \Nino\Callbacks::registered( $appData, '/nino/http/request' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/request', [ self::class, 'request' ] );
		}

		/**
		 *	The panels of this feature
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											The classes of the panels
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\ThemeLab\Admin::class ];
		}

		/**
		 *	The first stage of a request: does it ask for the demo of a group, and may it have it. Only a request that holds the draft of the lab - the token of this session, of the
		 *	account that is signed in and holds the right of the lab - is answered with a demo, and only for the name of a group that the register has with a demo: the text of the demo
		 *	is the register's and nothing of the request ever is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function request( array &$appData, array &$request ): void {

			self::$_demo = '';

			$demo = $request['/nino/http/request']['query'][self::DEMO] ?? null;

			if( is_string( $demo ) === false || strlen( $demo ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $demo ) !== 1
				|| ( \Nino\Components::groups( $appData )[$demo]['demo'] ?? '' ) === '' || \Nino\Preview::held( $appData, $request, self::KIND, self::PERM ) === null )
				return;

			self::$_demo = $demo;

			if( in_array( [ self::class, 'demo' ], \Nino\Callbacks::registered( $appData, '/nino/http/response' ), true ) === false )
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response', [ self::class, 'demo' ] );
		}

		/**
		 *	The answer of a request that asks for the demo of a group: a page of its own in place of the start page. The header and the footer are drawn where a group is
		 *	one, the other groups in the main part. Drawn by the response like any page, so that the bundle is the one of the draft (Theme::previewCss()); not kept, and none for a
		 *	search engine
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request
		 *
		 *	@return 	void
		 */
		public static function demo( array &$appData, array &$request ): void {

			// The start address of the site and no other: a page of the preview is any page, the demo is the answer of one
			if( self::$_demo === '' || ( $request['/nino/http/request']['uri'] ?? '' ) !== '/' || ( $request['/nino/http/request']['method'] ?? '' ) !== 'GET' )
				return;

			$source = (string) ( \Nino\Components::groups( $appData )[self::$_demo]['demo'] ?? '' );
			$page = $source === '' ? '' : \Nino\Feature::template( $appData, self::TEMPLATES, 'demo' );

			if( $page === '' )
				return;

			$at = [ 'header' => '[[before]]', 'footer' => '[[after]]' ][self::$_demo] ?? '[[main]]';

			// One pass: what the demo holds is no template of this page
			$request['/nino/http/response']['body'] = strtr( $page, [ '[[before]]' => $at === '[[before]]' ? $source : '', '[[main]]' => $at === '[[main]]' ? $source : '', '[[after]]' => $at === '[[after]]' ? $source : '', '[[hidden]]' => $at === '[[main]]' ? '' : ' hidden' ] );
			$request['/nino/http/response']['statusCode'] = 200;
			$request['/nino/http/response']['header'] = [ 'Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex' ] + (array) ( $request['/nino/http/response']['header'] ?? [] );
		}

		/**
		 *	The pages of the site the preview may show: the paths of the routes that answer html, as the kernel lists them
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
		 *	The tokens the screen offers, in the order of the lists the kernel keeps: first the page, then each group of the project that has tokens - each with its components and
		 *	their tokens - and for each of them the part the working theme has (the bytes of its part.json, '' where it has none) and the contract a part of it that is new is made with.
		 *	Only what the project has: a group of a feature that is off is not in the register
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the labels
		 *
		 *	@return 	array											[ [ 'group' => 'page' or a group, 'label' => its name, 'contract', 'part', 'components' => [ [ 'component', 'label', 'tokens' => [ token, ... ] ], ... ] ], ... ];
		 *																	a token is [ 'key' => as part.json names it, 'token' => the custom property, 'label', 'kind', 'default' => what it is without a theme, and 'min', 'max', 'step',
		 *																	'options' => [ [ word, label ], ... ], 'signed' where its kind has them ]
		 */
		public static function tokens( array &$appData, string $locale ): array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$labels = [];

			foreach( \Nino\Components::components( $appData ) as $name => $schema )
				$labels[(string) $name] = \Nino\Features::localized( $schema['label'] ?? '', $locale );

			$page = [];

			foreach( \Nino\Components::PAGE as $token => $declared )
				$page[] = self::_token( substr( $token, 7 ), $token, $declared + [ 'default' => $declared['value'] ], $locale );

			$answer = [ [ 'group' => self::PAGE, 'label' => '', 'contract' => self::contract( $appData, self::PAGE ), 'part' => (string) ( $files[self::partPath( self::PAGE )] ?? '' ), 'components' => [ [ 'component' => '', 'label' => '', 'tokens' => $page ] ] ] ];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared ) {

				if( (array) ( $declared['tokens'] ?? [] ) === [] )
					continue;

				$components = [];

				foreach( (array) $declared['tokens'] as $key => $token ) {

					$component = explode( '.', (string) $key )[0];
					$components[$component] ??= [ 'component' => $component, 'label' => $labels[$component] ?? '', 'tokens' => [] ];
					$components[$component]['tokens'][] = self::_token( (string) $key, (string) $token['token'], $token, $locale );
				}

				$answer[] = [ 'group' => (string) $group, 'label' => \Nino\Features::localized( $declared['label'] ?? '', $locale ), 'contract' => self::contract( $appData, (string) $group ),
					'part' => (string) ( $files[self::partPath( (string) $group )] ?? '' ), 'components' => array_values( $components ) ];
			}

			return $answer;
		}

		/**
		 *	The parts of the working theme that hold tokens, as they are on the disk: for the screen that has saved, to read them anew
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											group => the bytes of its part.json, '' where it has none; the page and each group that has tokens
		 */
		public static function parts( array &$appData ): array {

			$files = \Nino\Modules\Theme::current( $appData )['files'];
			$parts = [ self::PAGE => (string) ( $files[self::partPath( self::PAGE )] ?? '' ) ];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared )
				if( (array) ( $declared['tokens'] ?? [] ) !== [] )
					$parts[(string) $group] = (string) ( $files[self::partPath( (string) $group )] ?? '' );

			return $parts;
		}

		/**
		 *	The form of the draft as it is written: a part whose tokens are empty has no key tokens, and a part that holds nothing else - no key but its contract, no looks, no
		 *	stylesheet and no file of its own in its folder - is no part: it is removed where this save has emptied it (the working theme has it with tokens, or it is new), so that a value that was set
		 *	and taken away is back at the start in the files as well; a part with its contract alone that the theme came with stays.
		 *	The files are the draft's, checked by problem()
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$files				[ path => bytes ]
		 *
		 *	@return 	array											[ path => bytes or null where the file is removed ]
		 */
		public static function emptied( array &$appData, array $files ): array {

			$working = \Nino\Modules\Theme::current( $appData )['files'];
			$out = [];

			foreach( $files as $path => $bytes ) {

				$json = json_decode( (string) $bytes, true );

				if( is_array( $json ) === true && array_key_exists( 'tokens', $json ) === true && (array) $json['tokens'] === [] ) {

					unset( $json['tokens'] );
					$bytes = (string) json_encode( $json === [] ? new \stdClass() : $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
				}

				$alone = is_array( $json ) === true && array_keys( $json ) === [ 'contract' ];

				// Only a part that this save empties is removed: one the working theme has with tokens, or one that is new - not a part with its contract alone that the theme came with
				$was = json_decode( (string) ( $working[(string) $path] ?? '' ), true );

				if( isset( $working[(string) $path] ) === true && ( is_array( $was ) === false || (array) ( $was['tokens'] ?? [] ) === [] ) )
					$alone = false;

				foreach( $alone === true ? array_keys( $working ) : [] as $other )
					if( (string) $other !== (string) $path && str_starts_with( (string) $other, dirname( (string) $path ). '/' ) === true )
						$alone = false;

				$out[(string) $path] = $alone === true ? null : $bytes;
			}

			return $out;
		}

		/**
		 *	The custom properties that the CSS of the working theme sets on :root: the declarations in the rules of its stylesheets - the theme's, its parts' and its looks' - whose
		 *	selector is :root or html, alone or as one of a list. A token that is among them is set by the CSS of the theme for every element, and a value of the lab does not move
		 *	what the preview measures. A setting at an element (a look, a class) is not among them: the frame's element check tells it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ '--section-title-size', ... ], sorted, each once
		 */
		public static function cssSet( array &$appData ): array {

			$names = [];

			foreach( \Nino\Modules\Theme::current( $appData )['files'] as $path => $bytes )
				if( str_ends_with( (string) $path, '.css' ) === true )
					foreach( self::declared( (string) $bytes ) as $name )
						$names[$name] = true;

			$names = array_keys( $names );
			sort( $names );

			return array_slice( $names, 0, 2000 );
		}

		/**
		 *	The custom properties a text of CSS declares in a rule of :root or html, comments cut away: the names that stand before a colon in the block of such a rule, at any depth of
		 *	at-rules (a media query, a layer) around it
		 *
		 *	@param		string		$css
		 *
		 *	@return 	array											[ '--name', ... ], each once
		 */
		public static function declared( string $css ): array {

			$css = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
			$names = [];
			$open = [];
			$text = '';

			$take = static function( string $text, array $open ) use ( &$names ): void {

				$rule = $open === [] ? '' : (string) end( $open );

				if( $rule === '' || $rule[0] === '@' || preg_match( '/^\s*(--[A-Za-z0-9_-]+)\s*:/', $text, $found ) !== 1 )
					return;

				foreach( explode( ',', $rule ) as $selector )
					if( in_array( strtolower( trim( $selector ) ), [ ':root', 'html' ], true ) === true ) {
						$names[$found[1]] = true;
						return;
					}
			};

			for( $at = 0, $end = strlen( $css ); $at < $end; $at++ ) {

				$char = $css[$at];

				if( $char === '{' ) {
					$open[] = trim( $text );
					$text = '';
				} elseif( $char === '}' ) {
					$take( $text, $open );
					array_pop( $open );
					$text = '';
				} elseif( $char === ';' ) {
					$take( $text, $open );
					$text = '';
				} else
					$text .= $char;
			}

			$take( $text, $open );

			return array_keys( $names );
		}

		/**
		 *	A token as the screen is given it
		 *
		 *	@param		string		$key					As part.json names it
		 *	@param		string		$token				The custom property
		 *	@param		array			$declared			The token of a group, or of the page with its value as 'default'
		 *	@param		string		$locale
		 *
		 *	@return 	array
		 */
		private static function _token( string $key, string $token, array $declared, string $locale ): array {

			$one = [ 'key' => $key, 'token' => $token, 'label' => \Nino\Features::localized( $declared['label'] ?? '', $locale ), 'kind' => (string) $declared['kind'], 'default' => (string) ( $declared['default'] ?? '' ) ];

			foreach( [ 'min', 'max', 'step' ] as $limit )
				if( isset( $declared[$limit] ) === true )
					$one[$limit] = $declared[$limit];

			if( $declared['kind'] === 'choice' )
				$one['options'] = array_map( static fn( string $word, mixed $label ): array => [ $word, \Nino\Features::localized( $label, $locale ) ], array_map( 'strval', array_keys( (array) $declared['options'] ) ), array_values( (array) $declared['options'] ) );
			else if( $declared['kind'] === 'colour' )
				$one['options'] = array_map( static fn( string $word ): array => [ $word, '' ], \Nino\Components::COLOURS );
			else if( $declared['kind'] === 'font' )
				$one['options'] = array_map( static fn( string $word ): array => [ $word, '' ], \Nino\Components::FONTS );

			if( ( $declared['signed'] ?? false ) === true )
				$one['signed'] = true;

			return $one;
		}

		/**
		 *	The token a part of the working theme names, as the register declares it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				PAGE or a group
		 *	@param		string		$key					As part.json names it: the name of a token of the page, <component>.<name> of a group
		 *
		 *	@return 	array|null								The token with 'token' (the custom property) and 'default'; null where the project has none of that name
		 */
		public static function spec( array &$appData, string $group, string $key ): ?array {

			if( $group === self::PAGE )
				return isset( \Nino\Components::PAGE['--page-'. $key] ) === true ? \Nino\Components::PAGE['--page-'. $key] + [ 'token' => '--page-'. $key, 'default' => \Nino\Components::PAGE['--page-'. $key]['value'] ] : null;

			$token = \Nino\Components::groups( $appData )[$group]['tokens'][$key] ?? null;

			return is_array( $token ) === true ? $token : null;
		}

		/**
		 *	A map with its keys sorted, at every depth, so that two maps are compared by what they say and not by the order they say it in
		 *
		 *	@param		array			$map
		 *
		 *	@return 	array
		 */
		private static function _sorted( array $map ): array {

			ksort( $map );

			return array_map( static fn( mixed $value ): mixed => is_array( $value ) === true ? self::_sorted( $value ) : $value, $map );
		}

		/**
		 *	The path of the part of a group in the working theme
		 *
		 *	@param		string		$group				PAGE or a group
		 *
		 *	@return 	string
		 */
		public static function partPath( string $group ): string {
			return 'parts/'. $group. '/part.json';
		}

		/**
		 *	The contract a part of a group that is new is made with: the feature of the group at its major version, the kernel for the page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$group				PAGE or a group
		 *
		 *	@return 	string
		 */
		public static function contract( array &$appData, string $group ): string {

			$feature = $group === self::PAGE ? 'kernel' : (string) ( \Nino\Components::groups( $appData )[$group]['feature'] ?? '' );
			$version = $feature === 'kernel' ? \Nino\VERSION : (string) ( \Nino\Features::get( $appData, $feature )['version'] ?? '' );

			return $feature. '@^'. ( (int) $version ). '.0';
		}

		/**
		 *	What is wrong with the part files of a draft that is to be saved, the first fault: each file is the part.json of the page or of a group that has tokens, holds
		 *	what the working theme's part holds and only its tokens differ, and each token that differs from the working theme's is one of the project with a value its kind takes -
		 *	\Nino\Components::validValue(), which is the check; the browser checks coarsely
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes, the files of the draft
		 *
		 *	@return 	array|null								null where all is as it should be; else [ 'code' => the code of the refusal, 'params' => its words ]
		 */
		public static function problem( array &$appData, array $files ): ?array {

			$working = \Nino\Modules\Theme::current( $appData )['files'];

			foreach( $files as $path => $bytes ) {

				$path = (string) $path;
				$group = preg_match( '#^parts/([a-z][a-z0-9]*(?:-[a-z0-9]+)*)/part\.json$#D', $path, $found ) === 1 ? $found[1] : '';

				if( $group === '' || ( $group !== self::PAGE && (array) ( \Nino\Components::groups( $appData )[$group]['tokens'] ?? [] ) === [] ) )
					return [ 'code' => 'theme-lab_path', 'params' => [ $path ] ];

				$now = json_decode( (string) ( $working[$path] ?? '' ), true );
				$now = is_array( $now ) === true ? $now : [ 'contract' => self::contract( $appData, $group ) ];
				$json = json_decode( (string) $bytes, true );

				if( is_array( $json ) === false || ( array_is_list( $json ) === true && $json !== [] ) || is_array( $json['tokens'] ?? [] ) === false )
					return [ 'code' => 'theme-lab_part', 'params' => [ $path ] ];

				// What the screen changes of a part is its tokens: the rest of the file is the working theme's
				$rest = array_diff_key( $json, [ 'tokens' => 1 ] );

				if( self::_sorted( $rest ) !== self::_sorted( array_diff_key( $now, [ 'tokens' => 1 ] ) ) )
					return [ 'code' => 'theme-lab_part', 'params' => [ $path ] ];

				$had = (array) ( $now['tokens'] ?? [] );

				foreach( (array) ( $json['tokens'] ?? [] ) as $key => $value ) {

					// A value the working theme has already is left as it is, whatever the project makes of it: the compiler names what it drops
					if( array_key_exists( $key, $had ) === true && $had[$key] === $value )
						continue;

					$spec = is_string( $key ) === true ? self::spec( $appData, $group, $key ) : null;

					if( $spec === null )
						return [ 'code' => 'theme-lab_token', 'params' => [ (string) $key ] ];

					if( \Nino\Components::validValue( $spec, $value ) === false )
						return [ 'code' => 'theme-lab_value', 'params' => [ (string) $key, mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', is_string( $value ) === true ? $value : (string) json_encode( $value ) ), 0, 60 ) ] ];
				}
			}

			return null;
		}

		/**
		 *	The groups of components that have a demo, for the choice of what the preview shows
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale				The language of the labels
		 *
		 *	@return 	array											[ [ 'key' => the group, 'label' => its name ], ... ] in the order they were registered
		 */
		public static function demos( array &$appData, string $locale ): array {

			$demos = [];

			foreach( \Nino\Components::groups( $appData ) as $group => $declared )
				if( $declared['demo'] !== '' )
					$demos[] = [ 'key' => (string) $group, 'label' => \Nino\Features::localized( $declared['label'], $locale ) ];

			return $demos;
		}
	}
}

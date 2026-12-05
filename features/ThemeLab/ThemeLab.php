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

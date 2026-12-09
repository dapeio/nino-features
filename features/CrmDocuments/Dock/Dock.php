<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	/**
	 *	Dock		Where the package enters the portal: the shortcode of the page /portal/documents, its answer where the portal is not on and for a document or a project of the query that is not the client's, the places on the start page, in the list of the projects and on the page of a project (among them the button to the documents of a project and the sentence where an offer holds its files back), the words, and - where
	 *							the portal is on, and nowhere else - the routes of the customer (the posts and the download). The files of the page (style, script) come with the portal's own bundles.
	 *
	 *	@package						Dape/Nino
	 */
	class Dock {

		/**	The routes that exist where the portal is on: the method, the route, the class and the method that answers	*/
		public const array ROUTES = [
			[ 'POST', Post::ORDER, Post::class, 'callbackOrder' ],
			[ 'POST', Post::DECLINE, Post::class, 'callbackDecline' ],
			[ 'POST', Post::PAYMENT, Post::class, 'callbackPayment' ],
			[ 'GET', Download::PDF. '*', Download::class, 'callback' ],
			[ 'GET', Download::XML. '*', Download::class, 'callback' ],
		];

		/**
		 *	The shortcode and the answer of the route of the page: whether the portal is on or not (a page whose shortcode is not there would be shown as text; the route answers only while the portal is on)
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function shortcode( array &$appData ): void {

			\Nino\Feature::shortcode( $appData, 'crm-documents-portal', [ Page::class, 'doDocuments' ], false );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://portal/documents', [ Page::class, 'callbackResponse' ] );
		}

		/**
		 *	The routes of the customer, entered only where the portal is on
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function routes( array &$appData ): void {

			foreach( self::ROUTES as [ $method, $route, $class, $callback ] ) {

				$appData['/nino/http/routes'][$method. ':/'. $route] = [ 'uri' => $route, 'maintenance' => false ];
				\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/'. $method. ':/'. $route, [ $class, $callback ] );
			}
		}

		/**
		 *	The tokens /site/portal and /site/login of a document: the start page of the portal (as the mails link it) and the way in (Host::login), both absolute; where the project has no address for the first it is the way in. Only with the portal on
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$ask					document and tokens, which this adds its own to
		 *
		 *	@return 	void
		 */
		public static function tokens( array &$appData, array &$ask ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false || is_array( $ask['tokens'] ?? null ) === false )
				return;

			$home = \Nino\Modules\CrmPortal\Pages::address( $appData, \Nino\Modules\CrmPortal\Pages::HOME );
			$login = \Nino\Modules\CrmPortal\Host::login( $appData );

			$ask['tokens']['/site/login'] = $login;
			$ask['tokens']['/site/portal'] = $home === '' ? $login : \Nino\Html::absoluteUrl( $appData, $home );
		}

		/**
		 *	The places in the portal
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function enter( array &$appData ): void {

			$slots = \Nino\Modules\CrmPortal\Slots::class;
			$package = [ 'package' => \Nino\Modules\CrmDocuments::KEY ];
			$key = [ 'key' => Start::KEY ];
			$words = '/feature/crm-documents/';

			\Nino\Callbacks::registerCallback( $appData, Render::TOKENS, [ self::class, 'tokens' ] );
			$slots::words( $appData, $package + [ 'key' => 'documents', 'root' => $words ] );
			$slots::style( $appData, $package + [ 'key' => 'documents', 'file' => '/features/CrmDocuments/assets/portal-documents.css' ] );
			$slots::script( $appData, $package + [ 'key' => 'documents', 'file' => '/features/CrmDocuments/assets/portal-documents.js' ] );
			$slots::owned( $appData, $package + [ 'key' => 'documents', 'prefixes' => [ '/.crm/documents' ] ] );
			$slots::gather( $appData, $package + $key + [ 'page' => 'start', 'load' => [ Start::class, 'load' ] ] );
			$slots::card( $appData, $package + $key + [ 'icon' => 'receipt', 'title' => $words. 'card/title', 'content' => [ Start::class, 'card' ], 'rank' => 200 ] );
			$slots::tile( $appData, $package + $key + [ 'label' => $words. 'tile/label', 'tile' => [ Start::class, 'tile' ], 'rank' => 200 ] );
			$slots::fresh( $appData, $package + $key + [ 'words' => [ 'one' => $words. 'fresh/documents-one', 'many' => $words. 'fresh/documents-many' ], 'count' => [ Start::class, 'fresh' ], 'href' => [ Start::class, 'href' ], 'rank' => 200,
				'fact' => [ 'one' => $words. 'fresh/fact-one', 'many' => $words. 'fresh/fact-many' ] ] );
			$slots::pill( $appData, $package + $key + [ 'word' => $words. 'pill/document', 'counts' => [ Start::class, 'counts' ], 'rank' => 200 ] );
			$slots::need( $appData, $package + $key + [ 'items' => [ Start::class, 'items' ], 'rank' => 200 ] );
			$slots::tab( $appData, $package + $key + [ 'word' => $words. 'tab/documents', 'icon' => 'receipt', 'rank' => 200, 'content' => [ Start::class, 'content' ], 'when' => [ Start::class, 'when' ], 'count' => [ Start::class, 'count' ], 'fresh' => [ Start::class, 'freshTab' ] ] );
			$slots::button( $appData, $package + $key + [ 'button' => [ Start::class, 'button' ], 'rank' => 200 ] );
			$slots::hold( $appData, $package + [ 'key' => \Nino\Modules\CrmDocuments::KEY, 'note' => [ Start::class, 'note' ] ] );
			$slots::area( $appData, $package + [ 'key' => 'page', 'icon' => 'receipt', 'uri' => Page::URI, 'rank' => 200 ] );
		}
	}
}

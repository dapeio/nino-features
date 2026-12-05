<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmSurfaceSite		A feature of the suite of the surface, made in the sandbox of the suite and never a feature of the catalogue: two pages of a website, the start page and /hostpage. A page that holds a draft of the kind KIND
	 *										(\Nino\Preview::held(), for the right PERM) says what the draft holds, any other request is given the page the visitors have
	 */
	class CrmSurfaceSite {

		// The kind of the drafts of the suite and the right to hold one
		public const string KIND = 'crm-surface-site';
		public const string PERM = '/_admin/crm/manage';

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			$appData['/nino/http/routes']['GET://'] = [ 'uri' => '/' ];
			$appData['/nino/http/routes']['GET://hostpage'] = [ 'uri' => '/hostpage' ];

			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://', [ self::class, 'callbackPage' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://hostpage', [ self::class, 'callbackPage' ] );
		}

		/**
		 *	The page: what the draft holds where the request holds one, else the word of the page of the visitors
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackPage( array &$appData, array &$request ): void {

			$held = \Nino\Preview::held( $appData, $request, self::KIND, self::PERM );

			$request['/nino/http/response']['statusCode'] = 200;
			$request['/nino/http/response']['header']['Content-Type'] = 'text/html; charset=utf-8';
			$request['/nino/http/response']['body'] = '<!DOCTYPE html><html><body><p id="site">'. ( $held === null ? 'the page of the visitors' : 'the draft: '. (string) ( $held['data']['text'] ?? '' ) ). '</p></body></html>';
		}
	}
}

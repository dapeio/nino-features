<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Language		The language of an account of a client. The member chooses it in the block of the page of the data - a select of the languages of the site, each named in its own tongue (the names of the kernel), and a button - and it is
	 *									kept in the column locale of client_accounts (empty for an account that never chose: the portal and the mails are then in the language of the sign-in, and the block starts at it). POST /.crm/portal/language
	 *									takes the form: only the signed-in member of a client may post (a visitor and a member of no client are answered 404, and so is a member whose client was deleted while the form was on its way), a token that is not the session's is the redirect with ?language=expired, a language that is
	 *									none of the site's - a text with markup, an array, nothing - is a 400 and writes nothing; else the language is written for the account that posted and the answer is the redirect to the block with ?language=saved.
	 *
	 *									While an account that has a language is signed in, every page of the portal and every answer of its routes is in it (callbackLocale(), '/nino/http/response' after the gate of Members and after the choice of the language the
	 *									visitor made with the picker; the pages of the site outside the portal follow the picker, and the workbench keeps its own language; the posts of the offers of CrmDocuments, whose routes lie outside the portal, take it with adopt()): the language is set for the request alone and is never written into the session, so
	 *									that the next account that signs in on the same browser reads its own. The mails to the account are in it as well: callbackMail() answers '/members/language', which Members and the packages that mail an account ask
	 *									(Members::mailLocale()). A page for a visitor never opens the database.
	 *
	 *	@package						Dape/Nino
	 */
	class Language {

		/**	The route the form posts to, and the states the block says	*/
		public const string ROUTE = '/.crm/portal/language';
		public const array STATES = [ 'saved', 'expired' ];

		/**
		 *	The language an account chose: a locale of the site, else nothing. A language the site has dropped since is none
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId			The id of the account of Members
		 *
		 *	@return 	string										A locale such as en_US; '' for an account that chose none and for one that is no client's
		 */
		public static function of( array &$appData, string $memberId ): string {

			$locale = Accounts::accountGet( $appData, $memberId, [ 'locale' ] )['locale'] ?? '';

			return $locale !== '' && \Nino\Locales::verifyLocale( $appData, $locale ) === true ? $locale : '';
		}

		/**
		 *	Keep the language of an account of a client, in a write transaction that begins with the look at the row of the account at the client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		int				$clientId
		 *	@param		string		$memberId
		 *	@param		string		$locale				A locale of the site
		 *
		 *	@return 	bool|null									Whether the account has the language after the write: false for a language that is none of the site's; null where the request is answered already - the 404 of an account that is not this client's or the 503 of a busy database - and nothing was written
		 */
		public static function set( array &$appData, array &$request, int $clientId, string $memberId, string $locale ): ?bool {

			if( \Nino\Locales::verifyLocale( $appData, $locale ) === false )
				return false;

			$kept = Write::asAccount( $appData, $request, $clientId, $memberId, static function() use ( &$appData, $memberId, $locale ): bool {

				Accounts::accountSet( $appData, $memberId, [ 'locale' => $locale ] );

				return true;
			} );

			return $kept === null ? null : self::of( $appData, $memberId ) === $locale;
		}

		/**
		 *	'/nino/http/response': a member who is signed in reads every page of the portal - the pages below /portal, and the routes under /.crm/portal/ - in the language of the account; the pages of the site outside the portal follow the picker
		 *	of the site, and the workbench keeps its own language. After the gate of Members (which signs a device in that stays signed in) and after the picker of the site, which a signed-in member may use all the same: the language of the
		 *	account is the one of the request, and the response says so (the kernel puts the language back to the one the response names). Nothing is written to the session
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackLocale( array &$appData, array &$request ): void {

			$route = (string) ( $request['/nino/http/response']['uri'] ?? '' );

			if( Pages::inside( $route ) === false && str_starts_with( $route, '/.crm/portal/' ) === false )
				return;

			self::adopt( $appData, $request );
		}

		/**
		 *	The language of the account is the language of the request: for a member who is signed in and has a language, the language of the request is the one of the account and the response says so (the kernel puts the language back to the one the response
		 *	names). A route outside the portal that answers an account and works on what the account read - the order of an offer, which holds the hash of the page the account read - asks for it before it computes anything. Nothing is written to the session
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function adopt( array &$appData, array &$request ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return;

			$member = \Nino\Modules\Members::current( $appData );

			if( $member === null )
				return;

			// A database that another process holds leaves the language as the request has it: the page itself says it is busy (Gate::callbackPending(), the routes)
			try {
				$locale = self::of( $appData, (string) $member['id'] );
			}
			catch( \PDOException $e ) {

				if( Write::busy( $e ) === false )
					throw $e;

				return;
			}

			if( $locale === '' )
				return;

			$request['/nino/http/response']['locale'] = \Nino\Locales::useLocale( $appData, $locale );
		}

		/**
		 *	'/members/language': the language a mail to an account is written in
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$ask					account (the id) and locale, which is set here
		 *
		 *	@return 	void
		 */
		public static function callbackMail( array &$appData, array &$ask ): void {

			if( is_string( $ask['account'] ?? null ) === true && $ask['account'] !== '' )
				$ask['locale'] = self::of( $appData, $ask['account'] );
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/language': the form of the block of the language. A visitor and a member of no client are answered 404; a token that is not the session's is the redirect with ?language=expired; a language that
		 *	is none of the site's is a 400 and nothing is written. Else the language of the account is written and the answer is the redirect to the block with ?language=saved - the page it leads to is in the new language
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackSave( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			if( \Nino\Csrf::blocked( $request ) === true ) {
				self::redirect( $appData, $request, 'expired' );

				return;
			}

			$locale = $_POST['locale'] ?? null;

			if( is_string( $locale ) === false || in_array( $locale, \Nino\Locales::getAvailableLocales( $appData ), true ) === false ) {
				Gate::answer( $request, 400, 'Bad Request' );

				return;
			}

			$kept = self::set( $appData, $request, (int) $who[0]['id'], (string) $who[1]['id'], $locale );

			if( $kept === null )
				return;

			if( $kept === false ) {
				Gate::answer( $request, 500, 'Internal Server Error' );

				return;
			}

			self::redirect( $appData, $request, 'saved' );
		}

		/**
		 *	The answer of the form where a lock stops what follows the write of the language: the redirect to the block with ?language=saved, as callbackSave() answers it, and the language is written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function kept( array &$appData, array &$request ): void {

			self::redirect( $appData, $request, 'saved' );
		}

		/**
		 *	The redirect to the block with a state
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$state				One of STATES
		 *
		 *	@return 	void
		 */
		private static function redirect( array &$appData, array &$request, string $state ): void {

			$page = Pages::address( $appData, Pages::DATA );

			Gate::redirect( $appData, $request, $page === '' ? '' : $page. '?language='. $state. '#crm-language' );
		}
	}
}

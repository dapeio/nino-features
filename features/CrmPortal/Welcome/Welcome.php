<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Settings;

	/**
	 *	Welcome		What the portal keeps of the lightbox that greets a client at its first sign-in. Whether it is drawn is the owner's switch in the settings (welcome: 1, the default, or 0) and the account's own state: the
	 *							lightbox is due for an account whose sign-in before the one that is going on is none (visited_before is empty: this is its first) and that has not closed it yet (welcomed is empty). The page draws it; this class says
	 *							whether it is due (due()) and keeps that it was closed: POST /.crm/portal/welcome writes the time as welcomed for the account of the member who posted and nothing else, whatever the post names. Only the
	 *							signed-in member of a client may post (a visitor and a member of no client are answered 404, and so is a member whose client was deleted while the form was on its way); a token that is not the session's is the redirect with ?state=expired and keeps nothing. The answer is a redirect to the
	 *							page the form stood on (page, see Gate::onward()), the start page of the portal where it names none.
	 *
	 *	@package						Dape/Nino
	 */
	class Welcome {

		/**	The route the form posts to, the setting that switches the lightbox, and the query that asks for it once more without keeping anything	*/
		public const string ROUTE = '/.crm/portal/welcome';
		public const string SETTING = 'welcome';
		public const string QUERY = 'welcome';

		/**
		 *	Whether the owner has the lightbox on
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function on( array &$appData ): bool {

			return Settings::get( $appData, self::SETTING ) === '1';
		}

		/**
		 *	Whether the lightbox is due for an account: it is on, this is the first sign-in of the account and it has not been closed. The account of a member that no client holds has no row and is given none
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$memberId			The id of the account of Members
		 *
		 *	@return 	bool
		 */
		public static function due( array &$appData, string $memberId ): bool {

			$row = Accounts::accountGet( $appData, $memberId, [ 'visited_before', 'welcomed' ] );

			return $row !== null && self::on( $appData ) === true && $row['visited_before'] === '' && $row['welcomed'] === '';
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/welcome': the buttons of the lightbox
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackWelcomed( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			$onward = Gate::onward( $appData, $_POST['page'] ?? null );
			$page = $onward === '' ? Pages::base( $appData ) : $onward;

			// The token comes first, whether the project has a start page or not: with none the answer is the 404 of a page that is not there, and nothing is written
			if( \Nino\Csrf::blocked( $request ) === true ) {
				Gate::redirect( $appData, $request, $page === '' ? '' : Gate::withState( $page, 'expired' ) );

				return;
			}

			// The privacy text comes first
			if( Gate::privacyFirst( $appData, $request, $who[0] ) === true )
				return;

			// The time is written for the account of this client alone: where the account is not the client's at the write - the client was deleted - nothing is written and the answer is that of a page that is not there
			$kept = Write::asAccount( $appData, $request, (int) $who[0]['id'], (string) $who[1]['id'], static function() use ( &$appData, $who ): bool {

				Accounts::accountSet( $appData, (string) $who[1]['id'], [ 'welcomed' => gmdate( 'Y-m-d\TH:i:s\Z' ) ], [], [ 'welcomed' => '' ] );

				return true;
			} );

			if( $kept === null )
				return;

			Gate::redirect( $appData, $request, $page );
		}
	}
}

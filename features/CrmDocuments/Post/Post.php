<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Records;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Gate;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Post		The three posts of the customer's page - POST /.crm/documents/order, /decline and /payment on the host of the portal, entered only where the portal is on. Each asks in one order and stops at the first that says no:
	 *							1. the token of the form (a post the guard refused goes back to the page with the state 'expired'), 2. the account (a visitor and an account of no client are told 404), 3. the gate of the portal (a client with a step pending is sent to
	 *							the page of the step and nothing is written), 4. the document (the client's, released and finalised: another client's, a draft, one whose release was taken back and one that is none are told 404, all the same), 5. the step
	 *							(Orders::order(), ::decline(), ::payment()), whose refusals go back to the page with a state. The language of the account is the language of the request from the first step on (Language::adopt()): the hash of what the page showed is made of the text in the language the page was read in, and what is kept and mailed is in it. A database another process holds is the 503 of the portal with Retry-After; nothing was written then.
	 *
	 *	@package						Dape/Nino
	 */
	class Post {

		public const string ORDER = '/.crm/documents/order';
		public const string DECLINE = '/.crm/documents/decline';
		public const string PAYMENT = '/.crm/documents/payment';

		/**
		 *	'/nino/http/response/POST://.crm/documents/order'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackOrder( array &$appData, array &$request ): void {

			self::run( $appData, $request, Orders::ORDER );
		}

		/**
		 *	'/nino/http/response/POST://.crm/documents/decline'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackDecline( array &$appData, array &$request ): void {

			self::run( $appData, $request, Orders::DECLINE );
		}

		/**
		 *	'/nino/http/response/POST://.crm/documents/payment'
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackPayment( array &$appData, array &$request ): void {

			self::run( $appData, $request, Orders::PAYMENT );
		}

		private static function run( array &$appData, array &$request, string $step ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false ) {
				Gate::notFound( $request );

				return;
			}

			try {
				// The page was read in the language of the account, and the hash of what it showed is made of the text in that language: the step is computed in it, whatever language the session has
				\Nino\Modules\CrmPortal\Language::adopt( $appData, $request );
				self::answer( $appData, $request, $step );
			}
			catch( \PDOException $e ) {

				// A database that another process holds is a wait; any other is a fault, and nothing is said of it but that - nothing was written
				if( Db::occupied( $e ) === true ) {
					Gate::busy( $appData, $request );

					return;
				}

				Gate::answer( $request, 500, 'Internal Server Error' );
			}
		}

		private static function answer( array &$appData, array &$request, string $step ): void {

			$id = Customer::id( $_POST['document'] ?? null );

			// 1. A post whose token the guard refused
			if( \Nino\Form::blocked( $request ) === true ) {
				self::back( $appData, $request, 'expired', 0 );

				return;
			}

			// 2. Who: a visitor and an account of no client are told nothing of what the route is
			$who = Customer::who( $appData );

			if( $who === null ) {
				Gate::notFound( $request );

				return;
			}

			[ $client, $member, $pending ] = $who;

			// 3. The gate: the step that is pending first, and nothing is written or mailed
			if( $pending !== '' ) {
				Gate::redirect( $appData, $request, Gate::stepAddress( $appData, $pending ) );

				return;
			}

			// 4. The document: the client's, released and finalised - the same answer for each that is not
			$document = $id === 0 ? null : Customer::find( $appData, $client, $id );

			if( $document === null ) {
				Gate::notFound( $request );

				return;
			}

			$account = [ 'id' => $member['id'], 'email' => $member['email'], 'name' => $member['name'] ];
			$source = Accounts::source( $appData, $request );
			$hash = is_string( $_POST['shown'] ?? null ) === true ? $_POST['shown'] : '';

			// 5. The step
			if( $step === Orders::ORDER ) {

				if( ( $_POST['agree'] ?? null ) !== '1' ) {
					self::back( $appData, $request, 'unchecked', $id );

					return;
				}

				$offered = Customer::offered( $appData, $client, (string) $document['project'] );
				$done = Orders::order( $appData, $client, $account, $id, Customer::sentence( $appData, $document ), $offered, Customer::ticked( $offered ), $source, $hash );
				$state = is_array( $done ) === true ? ( is_int( $done['mailed'] ) === true && $done['mailed'] > 0 ? 'ordered' : 'nomail' ) : null;
			}
			elseif( $step === Orders::DECLINE ) {

				$reason = Orders::reason( $_POST['reason'] ?? null );

				if( $reason === null ) {
					self::back( $appData, $request, 'reason', $id );

					return;
				}

				$done = Orders::decline( $appData, $client, $account, $id, $reason, $source, $hash );
				$state = is_array( $done ) === true ? 'declined' : null;
			}
			else {
				$done = Orders::payment( $appData, $client, $account, $id, $source );
				$state = is_array( $done ) === true ? 'paid' : null;
			}

			if( $done === null || $done === 'unknown' || $done === 'gone' ) {
				Gate::notFound( $request );

				return;
			}

			if( is_array( $done ) === true ) {
				self::back( $appData, $request, (string) $state, $id );

				return;
			}

			self::back( $appData, $request, match( $done ) { 'shown' => 'changed', 'reason' => 'reason', 'again' => 'paid', default => 'invalid' }, $id );
		}

		/**
		 *	Back to the page with what became of the post
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$state				A key of Page::STATES
		 *	@param		int				$id						The document the post was about, 0 for none
		 *
		 *	@return 	void
		 */
		private static function back( array &$appData, array &$request, string $state, int $id ): void {

			$named = $id > 0 && $state !== 'invalid' ? '&document='. $id. '#document-'. $id : '';

			Gate::redirect( $appData, $request, View::address( $appData, Page::URI, '?state='. $state. $named ) );
		}
	}
}

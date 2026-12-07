<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Records;
	use Nino\Modules\Crm\Surface as Page;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\CrmPortal\Accounts;

	/**
	 *	Approve		POST /.crm/mediareview/approve, the form a signed-in customer approves a version with: the fields project, file, shown (the hash of what the page showed, Approval::hash()), note (at most Approval::NOTE characters, it may stay empty)
	 *							and the token of the form. The route is entered only while the portal is on, and the path that every host answers is the one of the comments (Post::SHARE); the page that draws the dialog and the button is the portal's - this package
	 *							is the server - and the hash it needs is Approval::hash().
	 *
	 *							THE ORDER OF THE QUESTIONS is the security of the route, and each answer is the same for every visitor who asks it:
	 *							1. The token of the form (\Nino\Form::blocked()): a post the guard refused - a session that ran out under a form that stayed open - is a 303 with the state expired.
	 *							2. The account: a visitor, an account of no client, the account of a client that is switched off (CrmPortal\Accounts::actor(), the one place every way into the portal asks: the client of an account is read there and nowhere else, and it is none
	 *							   where the client is off), a file that nobody has, one the account may not see (Files::allowed()) and one that lies in no folder of a client are ONE answer, a 404 in plain text that is not kept by a cache. A member who
	 *							   asks while the index of Files cannot be read is told 503 with Retry-After and the file is not looked up.
	 *							3. A guest - an account whose client is not the client of the folder, which the portal gave a project that was released to it - may read and may not approve: crm_mediareview_guest. The answer to the post of the script of the portal
	 *							   (the field script is 1) is the 409 with that code; the answer to any other post is the redirect to the page of the file with the state guest.
	 *							4. Approval::approve(): what is no audio or video file, a project that is none of the client's folder, is done or whose files are held back, a file that is final, has no bytes or was approved, and a version when a later one of its title was
	 *							   approved are invalid; a file that is no more what the form showed is changed; a note that is no text or is too long is note. Else the record is kept, under the lock of the index of Files and in the transaction of the database.
	 *
	 *							The answer is a redirect, 303, to the page of the portal the file belongs to - which the portal says through the hook '/crm-files/page' of CRM files - with ?review=<file>&approval-state=<state>, and the state is approved, nomail
	 *							(the approval is kept; the owner could not be mailed), invalid, expired, changed, note or guest. A field that names the page is none. A state that is said before the file is known (expired) goes to the page the hook says for no file.
	 *
	 *							The owner is mailed after the record is committed (Notify::approval(), the kind CLIENT, one mail for a record): a mail that is not taken by the outbox, or that cannot be made, is a warning and no fault of the approval - the
	 *							customer is told nomail. A client that has a step of the gate of the portal pending (the privacy text it has not taken note of, the data a package needs) is sent to the page of the step with a 303, and nothing is written or mailed (Gate::pending() is asked after the account and before the file).
	 *
	 *	@package						Dape/Nino
	 */
	class Approve {

		/**	The route of the form	*/
		public const string ROUTE = '/.crm/mediareview/approve';

		/**	The name of the query field the redirect carries the state in, and the states it says	*/
		public const string FIELD = 'approval-state';
		public const array STATES = [ 'approved', 'nomail', 'invalid', 'expired', 'changed', 'note', 'guest' ];

		/**
		 *	The route
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callback( array &$appData, array &$request ): void {

			$file = self::posted( 'file' );

			// 1. A post whose token the guard refused: said
			if( \Nino\Form::blocked( $request ) === true ) {
				Post::redirect( $appData, $request, Post::page( $appData, null ), $file, 'expired', self::FIELD );

				return;
			}

			try {
				self::approve( $appData, $request, $file );
			}
			catch( \PDOException $e ) {

				// A database another process holds is a wait; any other is a fault, and nothing is said of it but that - nothing was written
				if( \Nino\Modules\Crm\Db::occupied( $e ) === true ) {
					Page::plain( $request, 503, 'Service Unavailable' );
					$request['/nino/http/response']['header']['Retry-After'] = '5';

					return;
				}

				Page::plain( $request, 500, 'Internal Server Error' );
			}
		}

		/**
		 *	What the route does for a post that passed the token
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$file					The id the visitor posted
		 *
		 *	@return 	void
		 *
		 *	@throws		\PDOException							The database is held or cannot be read
		 */
		private static function approve( array &$appData, array &$request, string $file ): void {

			// 2. Who and what: one answer for a visitor, an account of no client or of a client that is off, a file nobody has and a file the account may not see. The client is the one the portal says (Accounts::actor()): the group of the account
			// says no more than that it was in the group once - the account of a client the owner switched off is in it still, and the portal answers it with its 404 on every page (measured: an approval of such an account was kept, with its mail)
			$who = class_exists( Accounts::class ) === true ? Accounts::actor( $appData ) : null;

			if( $who === null ) {
				Page::plain( $request, 404, 'Not Found' );

				return;
			}

			[ $client, $member ] = $who;

			// The index that cannot be read is no list of nothing: the member is known, it is told to try later
			if( in_array( \Nino\Modules\CrmFiles\Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true ) {
				Page::plain( $request, 503, 'Service Unavailable' );
				$request['/nino/http/response']['header']['Retry-After'] = '5';

				return;
			}

			// The gate of the portal: a client that has a step pending - the privacy text it has not taken note of, the data a package needs - approves nothing before it has done it, as it reads no page of the portal before. The
			// portal's own forms ask the same question (Gate::pending()) and send the client to the page of the step; nothing is written, mailed or asked for. The class is the portal's and the package does not require the portal: the route is only entered with the portal on (the client is the portal's), so the class is there where this runs, and class_exists() guards a world without it. Gate is no interface the portal has declared - a hook of the portal for the question is to be asked of crm-portal
			if( class_exists( \Nino\Modules\CrmPortal\Gate::class ) === true ) {

				$step = \Nino\Modules\CrmPortal\Gate::pending( $appData, $client );

				if( $step !== '' ) {
					\Nino\Modules\CrmPortal\Gate::redirect( $appData, $request, \Nino\Modules\CrmPortal\Gate::stepAddress( $appData, $step ) );

					return;
				}
			}

			$answer = Approval::approve( $appData, $member, $client, $file, self::posted( 'project' ), self::posted( 'shown' ), $_POST['note'] ?? null, Records::source( $appData, $request ) );
			$state = $answer['state'];

			if( $state === 'file' ) {
				Page::plain( $request, 404, 'Not Found' );

				return;
			}

			if( $state === 'index' ) {
				Page::plain( $request, 503, 'Service Unavailable' );
				$request['/nino/http/response']['header']['Retry-After'] = '5';

				return;
			}

			// 3. A guest reads and does not approve. The project is the one the form named where it is one of the folder's: the page of a guest is the page of the project that was released to it
			if( $state === 'guest' ) {
				$named = '';

				foreach( Folders::projectsOf( $appData, (string) $answer['folder']['id'] ) as $of )
					if( (string) $of['id'] === self::posted( 'project' ) )
						$named = (string) $of['id'];

				Post::refuse( $appData, $request, Post::page( $appData, [ $answer['file'], $answer['folder'], $named ] ), $file, 'guest', 'crm_mediareview_guest', 'a guest of a project does not approve versions' );

				return;
			}

			$page = Post::page( $appData, [ $answer['file'], $answer['folder'], $answer['project'] ] );

			if( $state !== 'approved' ) {
				Post::redirect( $appData, $request, $page, $file, $state, self::FIELD );

				return;
			}

			// The mail follows the approval and never fails it
			$mailed = 0;

			try {
				$mailed = Notify::approval( $appData, $answer['file'], $answer['record'], $answer['project'], $client );
			}
			catch( \Throwable $e ) {

				if( $e instanceof \Nino\Failure )
					throw $e;

				trigger_error( 'CrmMediareview: the mail about the approval '. $answer['record']['id']. ' was not sent', E_USER_WARNING );
			}

			Post::redirect( $appData, $request, $page, $file, is_int( $mailed ) === true && $mailed > 0 ? 'approved' : 'nomail', self::FIELD );
		}

		/**
		 *	A field of the post as a text: what is no text is ''
		 *
		 *	@param		string		$key
		 *
		 *	@return 	string
		 */
		private static function posted( string $key ): string {

			return is_string( $_POST[$key] ?? null ) === true ? $_POST[$key] : '';
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\Crm\Surface as Page;
	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Held;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Pages;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\Files;

	/**
	 *	Post		POST /.crm/mediareview/comment, the form of the portal a signed-in customer writes a comment on a track with: the fields file, text, at (a second, m:ss or h:mm:ss; empty for none) and parent (the comment answered; empty for none) and the
	 *							token of the form. The route is entered only while the portal is on, and so is the path that every host answers (Hosts::share()); the page that draws the form is the portal's, and nothing of it is here.
	 *
	 *							THE ORDER OF THE QUESTIONS is the security of the route, and each answer is the same for every visitor who asks it:
	 *							1. The token of the form (\Nino\Form::blocked()): a post the guard refused - a session that ran out under a form that stayed open - is a 303 with the state expired and is not counted.
	 *							2. The address of the visitor is counted, whoever it is (\Nino\Feature::count() with a counter of its own, the bare address as the key, the setting mediareview_attempts an hour): over the number the state is limit. Nothing was looked at before:
	 *							   the answer says nothing of the file, the account or the session.
	 *							3. The account: a visitor, an account of no client, the account of a client that is switched off (CrmPortal\Accounts::actor(), the one place every way into the portal asks: the client of an account is read there and nowhere else, and it
	 *							   is none where the client is off), an account that cannot see the file (Files::allowed(), which holds the group of the folder, the upload of the member itself and the narrowing of the packages), an id that is none and a file that lies in no folder
	 *							   of a client are ONE answer, a 404 in plain text that is not kept by a cache - nothing tells that a file exists. A member who asks while the index of Files cannot be read is told 503 with Retry-After and the file is not looked up: an index that cannot be read is no list of nothing.
	 *							4. A guest - an account whose client is not the client of the folder, which the portal gave a project that was released to it - may read and may not write: crm_mediareview_hidden. A file that takes no comment (Comments::closed()):
	 *							   crm_mediareview_closed, and nothing is stored. The answer to the post of the script of the portal - the field script is 1 - is the 409 with that code; the answer to any other post, a form that was sent without the script, is the
	 *							   redirect to the page of the file with the state hidden or closed, so that nobody is shown a page of the kernel where the page of the portal belongs.
	 *							5. What is no medium - a file that is no audio or video file, one whose bytes were taken from the server - and a time that is typed and is none are invalid; a text over the setting is long; the comment is written in one transaction
	 *							   that asks once more whether the client is still there (Comments::add(), the race with the deletion of a client: the answer is then the 404 of 3).
	 *
	 *							The answer is a redirect, 303, to the page of the portal the file belongs to - which the portal says through the hook '/crm-files/page' of CRM files, for the project whose folder the file is in - with ?review=<file>&review-state=<state>;
	 *							a field that names the page is none, so no address a visitor wrote is ever a target. A state that is said before the file is known (expired, limit) goes to the page the hook says for no file at all, and to the list of the projects of the portal
	 *							where it says none (the page says the state in a sentence, see Player::note()): it must not tell a file that is there from one that is not.
	 *
	 *							A comment that is written is made a task of its project (Tasks) and mailed to the owner where the setting says so (Notify), each in a try that only warns: the customer is told sent.
	 *
	 *	@package						Dape/Nino
	 */
	class Post {

		/**	The route of the form, and the path that every host answers	*/
		public const string ROUTE = '/.crm/mediareview/comment';
		public const string SHARE = '/.crm/mediareview/';

		/**	The counter of the tries of an address, and how long a window of it lasts in seconds	*/
		public const string COUNTER = 'crm-mediareview-comments';
		public const int WINDOW = 3600;

		/**	The comments one address may send in a window: the default and the most the setting takes	*/
		public const int DEFAULT_ATTEMPTS = 60;
		public const int MAX_ATTEMPTS = 300;

		/**	The states the redirect carries	*/
		public const array STATES = [ 'sent', 'long', 'limit', 'expired', 'invalid', 'closed', 'hidden' ];

		/**	The field the script of the portal adds to its post: the answers of a file that takes no comment and of a guest are then the 409 with a code, which the script reads; a form that is sent without it is answered with the redirect	*/
		public const string SCRIPT = 'script';

		/**
		 *	The comments an address may send in a window, as the setting says it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int
		 */
		public static function attempts( array &$appData ): int {

			$value = Settings::get( $appData, \Nino\Modules\CrmMediareview::ATTEMPTS );

			return preg_match( '/^[1-9][0-9]{0,4}$/D', $value ) === 1 && (int) $value <= self::MAX_ATTEMPTS ? (int) $value : self::DEFAULT_ATTEMPTS;
		}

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

			// 1. A post whose token the guard refused: said, and not counted
			if( \Nino\Form::blocked( $request ) === true ) {
				self::redirect( $appData, $request, self::page( $appData, null ), $file, 'expired' );

				return;
			}

			// 2. Counted before anything is looked at: a visitor who is no member is counted as well. The bare address is the key, so that the kernel counts a network as one
			if( \Nino\Feature::count( $appData, self::COUNTER, \Nino\Http::getClientIp( $appData ), self::attempts( $appData ), self::WINDOW ) === false ) {
				self::redirect( $appData, $request, self::page( $appData, null ), $file, 'limit' );

				return;
			}

			try {
				self::comment( $appData, $request, $file );
			}
			catch( \PDOException $e ) {

				// A database another process holds is a wait; any other is a fault, and nothing is said of it but that - the comment is not written
				if( \Nino\Modules\Crm\Db::occupied( $e ) === true ) {
					Page::plain( $request, 503, 'Service Unavailable' );
					$request['/nino/http/response']['header']['Retry-After'] = '5';

					return;
				}

				Page::plain( $request, 500, 'Internal Server Error' );
			}
		}

		/**
		 *	What the route does for a post that passed the token and the count
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$file					The id the visitor posted
		 *
		 *	@return 	void
		 *
		 *	@throws		\PDOException							The database is held or cannot be read
		 */
		private static function comment( array &$appData, array &$request, string $file ): void {

			// 3. Who and what: one answer for a visitor, an account of no client or of a client that is off, a file nobody has, a file the account may not see and a file of no client's folder. The client is the one the portal says (Accounts::actor()): the group of
			// the account says no more than that it was in the group once - the account of a client the owner switched off is in it still, and the portal answers it with its 404 on every page (measured: a post of such an account was kept, task and mail with it)
			$who = class_exists( Accounts::class ) === true ? Accounts::actor( $appData ) : null;
			$member = $who === null ? null : $who[1];

			// The index that cannot be read is no list of nothing: the member is known, it is told to try later, and the file is not looked up - a visitor is asked nothing of it (the 404 below)
			if( $member !== null && in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true ) {
				Page::plain( $request, 503, 'Service Unavailable' );
				$request['/nino/http/response']['header']['Retry-After'] = '5';

				return;
			}

			$entry = $member === null || preg_match( Comments::ID, $file ) !== 1 ? null : Files::file( $appData, $file );

			if( $who === null || $member === null || $entry === null || Files::allowed( $appData, $entry ) === false || ( $found = Scope::fileOf( $appData, $file ) ) === null ) {
				Page::plain( $request, 404, 'Not Found' );

				return;
			}

			[ , $folder, $client ] = $found;
			$project = Tasks::projectOf( $appData, (string) $folder['id'], $client );
			$page = self::page( $appData, [ $entry, $folder, $project ] );

			// 4. A guest reads and does not write; the client of the account is the client of the folder or the account writes nothing
			if( Access::reach( $appData, $who[0], (string) $folder['id'] )['as'] !== 'own' ) {
				self::refuse( $appData, $request, $page, $file, 'hidden', 'crm_mediareview_hidden', 'a guest of a project does not write comments' );

				return;
			}

			if( Comments::closed( $appData, $file ) === true ) {
				self::refuse( $appData, $request, $page, $file, 'closed', 'crm_mediareview_closed', 'the file takes no comment' );

				return;
			}

			$typed = trim( self::posted( 'at' ) );
			$at = $typed === '' ? null : Comments::seconds( $typed );

			// 5. What is no medium with bytes and a time that is none
			if( Access::medium( (string) $entry['mime'] ) === false || isset( $entry['gone'] ) === true || ( $typed !== '' && $at === null ) ) {
				self::redirect( $appData, $request, $page, $file, 'invalid' );

				return;
			}

			$comment = Comments::add( $appData, $file, [ 'kind' => 'member', 'id' => (string) $member['id'], 'group' => (string) $member['group'] ], $at, self::posted( 'text' ), self::posted( 'parent' ), $page );

			if( is_string( $comment ) === true ) {

				// The client went or the folder was moved while the post was on its way: the answer of a file that is none
				if( $comment === 'file' || $comment === 'by' ) {
					Page::plain( $request, 404, 'Not Found' );

					return;
				}

				// The version was approved between the question above and the write: the answer of a file that takes no comment
				if( $comment === 'closed' ) {
					self::refuse( $appData, $request, $page, $file, 'closed', 'crm_mediareview_closed', 'the file takes no comment' );

					return;
				}

				self::redirect( $appData, $request, $page, $file, $comment === 'long' ? 'long' : 'invalid' );

				return;
			}

			// The task and the mail follow the comment and never fail it
			Tasks::fromComment( $appData, $entry, $comment, $project, $member );

			try {
				Notify::comment( $appData, $entry, $comment, $member, $project );
			}
			catch( \Throwable $e ) {

				trigger_error( 'CrmMediareview: the mail about the comment '. $comment['id']. ' was not sent', E_USER_WARNING );
			}

			self::redirect( $appData, $request, $page, $file, 'sent' );
		}

		/**
		 *	The answer to a post that is refused for a reason the page can say: the 409 with its code for the script of the portal, which reads the code and says the sentence in the page it is on, and for a form that was sent without the script
		 *	the redirect to the page of the file with the state, so that the sentence is said by the page of the portal and the visitor is shown no page of the kernel. Nothing was written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$page					The page of the file, as page() has it
		 *	@param		string		$file					The id that was posted
		 *	@param		string		$state				One of STATES
		 *	@param		string		$code					The code of the 409
		 *	@param		string		$message			What the 409 says in the log
		 *
		 *	@return 	void
		 */
		public static function refuse( array &$appData, array &$request, string $page, string $file, string $state, string $code, string $message ): void {

			if( self::posted( self::SCRIPT ) === '1' ) {
				\Nino\Http::fail( $request, 409, $message, $code, [], 'file' );

				return;
			}

			self::redirect( $appData, $request, $page, $file, $state, $state === 'guest' ? Approve::FIELD : 'review-state' );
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

		/**
		 *	The page of the portal a file belongs to, as the portal says it: the answer of the hook '/crm-files/page' of CRM files - a path of the project's own, one slash at the front and none behind it, no backslash, no blank; the last answer of that
		 *	shape counts, and a listener that is no code of a package that is on is not read. For no file the hook is asked for none, and where nobody answers the page is the list of the projects of the portal where it has one, else the site's
		 *
		 *	@param		array 		&$appData
		 *	@param		array|null	$of						[ the entry of the file, its folder, the id of the project ]; null for no file
		 *
		 *	@return 	string										A path, never ''
		 */
		public static function page( array &$appData, ?array $of ): string {

			$listeners = \Nino\Callbacks::registered( $appData, \Nino\Modules\CrmFiles\Browser::PAGE );
			$target = '';
			$asked = $of === null ? [ 'project' => '', 'file' => [], 'upload' => false, 'page' => '' ] : [ 'project' => $of[2], 'file' => $of[0], 'upload' => $of[1]['upload'] === true, 'page' => '' ];

			foreach( Endpoint::asked( $appData, \Nino\Modules\CrmFiles\Browser::PAGE, $asked ) as $at => $answer )
				if( is_array( $answer ) === true && Held::owner( $appData, $listeners[$at] ?? null ) !== '' && is_string( $answer['page'] ?? null ) === true && preg_match( '~^/(?![/\\\\])[^\s\\\\]*$~D', $answer['page'] ) === 1 )
					$target = $answer['page'];

			// A state that is said before a file is known has no page of a file: the list of the projects of the portal says it, where the portal has that page - a path of the project's own, as the answers of the hook are
			if( $target === '' && $of === null && class_exists( View::class ) === true ) {
				$list = View::address( $appData, Pages::PROJECTS );
				$target = preg_match( '~^/(?![/\\\\])[^\s\\\\]*$~D', $list ) === 1 ? $list : '';
			}

			return $target === '' ? '/' : $target;
		}

		/**
		 *	Answer with the redirect to the page, with the file and the state in its query
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$page					A path of the site, as page() has it
		 *	@param		string		$file					The id that was posted: named only where it has the shape of an id
		 *	@param		string		$state				One of STATES
		 *	@param		string		$name					The name of the query field that carries the state: review-state for a comment, approval-state for an approval
		 *
		 *	@return 	void
		 */
		public static function redirect( array &$appData, array &$request, string $page, string $file, string $state, string $name = 'review-state' ): void {

			$anchor = strpos( $page, '#' );
			$path = $anchor === false ? $page : substr( $page, 0, $anchor );
			$rest = $anchor === false ? '' : substr( $page, $anchor );
			$query = ( preg_match( Comments::ID, $file ) === 1 ? 'review='. $file. '&' : '' ). $name. '='. $state;

			\Nino\Http::redirect( $appData, $request, $path. ( str_contains( $path, '?' ) === true ? '&' : '?' ). $query. $rest, 303 );
		}
	}
}

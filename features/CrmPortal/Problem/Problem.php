<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Logbook;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Problem		The way a client tells the owner that something in the portal does not work: a form with one field, the words of the client, which becomes a row of portal_problems - which the card of the surface lists
	 *								(Activity) - and a mail to the owner (Mail::problem()). The setting bug_report says where the form is: nav (the default) - a button in the bar of the application -, data - the block on the page of the data of
	 *								the client alone - or off, which draws neither and answers the route 404. Where the form is drawn is the pages' (they ask mode()); what this class keeps is the route and what becomes of a post.
	 *
	 *								The form posts the text and the page it was written on (page, the path and the query of the page without the parts a page says once) to POST /.crm/portal/problem. Only the signed-in member of a client may post (a visitor
	 *								and a member of no client are answered 404, as is every post while the setting is off). A token that is not the session's is the redirect to the page with ?state=problem-expired and keeps nothing. The text is trimmed,
	 *								MIN to MAX characters of valid UTF-8, line breaks allowed (a tab is a blank) and no other character of the class C, no separator of lines or paragraphs: anything else is the redirect with ?state=problem-invalid. An account
	 *								may report LIMIT problems an hour (the row is written only while fewer are in the table, in one statement - two posts at once do not both pass): the next is ?state=problem-limit. A valid report keeps its row (client,
	 *								account, text, page, the browser on one line of AGENT characters at most, the time), writes the line of the logbook, mails the owner - a mail that cannot go out leaves the row and the line and a warning, and the client
	 *								is told the report is there all the same - and goes back to the page with ?state=problem-sent. Nothing of the post chooses the client or the account.
	 *
	 *	@package						Dape/Nino
	 */
	class Problem {

		/**	The route the form posts to, the setting and the mode it has where the table holds nothing	*/
		public const string ROUTE = '/.crm/portal/problem';
		public const string SETTING = 'bug_report';
		public const string STANDARD = 'nav';

		/**	Where a client reports a problem of the portal (the setting): a button in the bar (and the block on the page of the data), the block alone, or nowhere	*/
		public const array MODES = [ 'nav', 'data', 'off' ];

		/**	The text: fewest and most characters, the problems an account may report in LIMIT_SECONDS, the longest browser name	*/
		public const int MIN = 10;
		public const int MAX = 2000;
		public const int LIMIT = 5;
		public const int LIMIT_SECONDS = 3600;
		public const int AGENT = 200;

		/**	The states a page says after a post	*/
		public const array STATES = [ 'problem-sent', 'problem-invalid', 'problem-limit', 'problem-expired' ];

		private const string TIME = 'Y-m-d\TH:i:s\Z';

		/**
		 *	Where the problems are reported
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										nav, data or off. A value that is none of the three is the standard
		 */
		public static function mode( array &$appData ): string {

			$value = Settings::get( $appData, self::SETTING );

			return in_array( $value, self::MODES, true ) === true ? $value : self::STANDARD;
		}

		/**
		 *	How many reports a client has made: the count of the preview of the deletion of a client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id
		 *
		 *	@return 	int
		 */
		public static function countOf( array &$appData, array $client ): int {

			return (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM portal_problems WHERE client_id = :id', [ 'id' => $client['id'] ] )['n'] ?? 0 );
		}

		/**
		 *	The text of a post, as it is kept
		 *
		 *	@param		mixed			$posted
		 *
		 *	@return 	string|null								null where it is no text, holds a character that is no part of a text (a control character other than the line break, a separator of lines or paragraphs, a mark of
		 *																		direction, a byte that is no UTF-8) or is shorter than MIN or longer than MAX characters once the blanks at its ends and the carriage returns are gone
		 */
		public static function clean( mixed $posted ): ?string {

			if( is_string( $posted ) === false || mb_check_encoding( $posted, 'UTF-8' ) === false )
				return null;

			$text = str_replace( [ "\r\n", "\r", "\t" ], [ "\n", "\n", ' ' ], $posted );
			$text = (string) preg_replace( '/^[\p{Zs}\s]+|[\p{Zs}\s]+$/u', '', $text );
			$length = mb_strlen( $text, 'UTF-8' );

			if( $length < self::MIN || $length > self::MAX || preg_match( '/[^\P{C}\n\x{200C}\x{200D}]|[\p{Zl}\p{Zp}]/u', $text ) !== 0 )
				return null;

			return $text;
		}

		/**
		 *	The page of a post without the parts of the query a page says once (the ones Message::TRANSIENT names), as the page may have been written by anyone: the pairs by their decoded names, a list of such a name too
		 *
		 *	@param		string		$page					As Gate::onward() has it, '' for none
		 *
		 *	@return 	string										The path with the rest of its query and its place; '' for none
		 */
		public static function without( string $page ): string {

			if( $page === '' )
				return '';

			[ $address, $place ] = array_pad( explode( '#', $page, 2 ), 2, null );
			[ $path, $query ] = array_pad( explode( '?', $address, 2 ), 2, '' );
			$kept = array_values( array_filter( $query === '' ? [] : explode( '&', $query ), static fn( string $pair ): bool => $pair !== '' && in_array( (string) preg_replace( '/\[.*$/s', '', rawurldecode( explode( '=', $pair, 2 )[0] ) ), Message::TRANSIENT, true ) === false ) );

			return $path. ( $kept === [] ? '' : '?'. implode( '&', $kept ) ). ( $place === null ? '' : '#'. $place );
		}

		/**
		 *	'/nino/http/response/POST://.crm/portal/problem': the form. Nothing of the post chooses the client or the account; they are those of the signed-in member
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackProblem( array &$appData, array &$request ): void {

			$who = Accounts::actor( $appData );

			if( $who === null || self::mode( $appData ) === 'off' ) {
				Gate::notFound( $request );

				return;
			}

			[ $client, $member ] = $who;

			// A page that is no page of the portal is none; what stays of an address is the path and the query, the place is the page's own
			$page = self::without( Gate::onward( $appData, $_POST['page'] ?? null ) );
			$to = static function( string $state ) use ( &$appData, $page ): string {

				return self::to( $appData, $page, $state );
			};

			if( \Nino\Csrf::blocked( $request ) === true ) {
				Gate::redirect( $appData, $request, $to( 'problem-expired' ) );

				return;
			}

			// The privacy text comes first
			if( Gate::privacyFirst( $appData, $request, $client ) === true )
				return;

			$text = self::clean( $_POST['text'] ?? null );

			if( $text === null ) {
				Gate::redirect( $appData, $request, $to( 'problem-invalid' ) );

				return;
			}

			$now = time();
			$at = gmdate( self::TIME, $now );
			$where = explode( '#', $page, 2 )[0];
			$agent = self::agent( $request );

			// The report and the line of the logbook are one write transaction: the row of this account at this client is looked for in it, the cap is counted in it and two posts at once do not both pass it, and the logbook's own check joins it.
			// Orders against the deletion of the client: the report is written and deleted with the client, or the client goes first and nothing is written - 404, never 'sent'; a deletion that runs meanwhile waits for the commit
			$row = Write::asAccount( $appData, $request, (int) $client['id'], (string) $member['id'], static function( \PDO $pdo ) use ( &$appData, $client, $member, $text, $where, $agent, $at, $now ): int|string|false {

				$made = $pdo->prepare( 'INSERT INTO portal_problems ( client_id, member_id, text, page, agent, created )
					SELECT :client, :member, :text, :page, :agent, :created WHERE ( SELECT COUNT(*) FROM portal_problems WHERE member_id = :asked AND created > :since ) < '. self::LIMIT );
				$made->execute( [
					'client' => $client['id'], 'member' => (string) $member['id'], 'text' => $text, 'page' => $where, 'agent' => $agent, 'created' => $at,
					'asked'  => (string) $member['id'], 'since' => gmdate( self::TIME, $now - self::LIMIT_SECONDS ),
				] );

				if( $made->rowCount() === 0 )
					return 'limit';

				$row = (int) $pdo->lastInsertId();
				$by = (string) $member['email'] !== '' ? mb_substr( (string) $member['email'], 0, Logbook::VALUE, 'UTF-8' ) : 'visitor';
				$logged = Logbook::add( $appData, [ 'source' => \Nino\Modules\CrmPortal::KEY, 'kind' => 'problem-reported', 'client_id' => (int) $client['id'], 'ref' => (string) $row, 'at' => $at, 'by' => $by, 'data' => [ 'label' => mb_substr( Logbook::scrub( $where ), 0, Logbook::VALUE, 'UTF-8' ) ] ] );

				// The line says the client is not there: the report goes back with it. That cannot happen under the lock - the row of the account holds the client by its key, and the look at it was this transaction's first - so no pin reaches it; it is the way out that is right if it did
				if( $logged === 'client' )
					return false;

				// A line that cannot be written is a warning for the log and no reason to lose the report
				if( is_string( $logged ) === true )
					trigger_error( 'CrmPortal: the logbook entry of a problem report was not written ('. $logged. ')', E_USER_WARNING );

				// The key of the mail to the owner is kept in this transaction: where the COMMIT is refused the report and the row go back together, and no mail is made for a report that is not there
				if( Mail::keepIn( $appData, $client, Mail::problemKey( $row ) ) === false )
					return false;

				return $row;
			} );

			if( $row === null )
				return;

			if( $row === 'limit' ) {
				Gate::redirect( $appData, $request, $to( 'problem-limit' ) );

				return;
			}

			if( is_int( $row ) === false ) {
				Gate::notFound( $request );

				return;
			}

			// Neither the mail nor the line can take the report back: what does not go out is a warning, and the client is told the report is there
			Mail::problem( $appData, $client, [ 'member_name' => (string) $member['name'], 'member_email' => (string) $member['email'] ], $text, $where, $agent, $at, $row, true );

			Gate::redirect( $appData, $request, $to( 'problem-sent' ) );
		}

		/**
		 *	The page a state of the form is told on: the page the report was written on, or the start page of the portal
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$page					As without() has it; '' for none
		 *	@param		string		$state				The value of ?state=
		 *
		 *	@return 	string										A path of the portal with the state; '' where the portal has no start page
		 */
		private static function to( array &$appData, string $page, string $state ): string {

			$back = $page === '' ? Pages::base( $appData ) : $page;

			return $back === '' ? '' : Gate::withState( $back, $state );
		}

		/**
		 *	The answer of the form where a lock stops what follows the write of the report - the mail to the owner: the report is kept and the client is told so, as callbackProblem() answers it where the mail does not go out
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function kept( array &$appData, array &$request ): void {

			Gate::redirect( $appData, $request, self::to( $appData, self::without( Gate::onward( $appData, $_POST['page'] ?? null ) ), 'problem-sent' ) );
		}

		/**
		 *	The browser of the request on one line
		 *
		 *	@param		array 		$request
		 *
		 *	@return 	string										At most AGENT characters, no control character; '' for none
		 */
		private static function agent( array $request ): string {

			$header = $request['/nino/http/request']['header'] ?? [];
			$agent = is_array( $header ) === true && is_string( $header['User-Agent'] ?? null ) === true ? $header['User-Agent'] : '';

			return mb_substr( trim( (string) preg_replace( '/[\s\p{C}\p{Zl}\p{Zp}]+/u', ' ', $agent ) ), 0, self::AGENT, 'UTF-8' );
		}
	}
}

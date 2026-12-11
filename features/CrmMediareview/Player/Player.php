<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Folders;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\CrmFiles\Tabs;
	use Nino\Modules\CrmPortal\Accounts;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\Files;

	/**
	 *	Player		What a customer finds where the page of a project plays a file: the audio or video element the script reads the time of, and under it - in the part of the answer CRM files draws below the player - the approval of the version, the sentence a post
	 *						ended with, the form of a comment and the thread of the comments. The listener of '/crm-files/player' answers for a member of the client whose project it is, whose group reaches the folder as its own, and for nobody else: a guest of a released
	 *						project, a member of another client, a visitor and an account of a client that is switched off get what CRM files draws, and nothing of this package. The client is the one the portal says (CrmPortal\Accounts), never one the request names.
	 *
	 *						Everything is drawn from the parts of /templates/crm-mediareview-portal in one pass of the portal's View; the comments reach the page as escaped text with the breaks of the lines between them, the names of the authors are the names
	 *						of the accounts. The part under the player has a bound of its own (Tabs::AFTER_BYTES): a thread that does not fit is cut at its older end - the form and the approval always stand - and the heading says how many comments there are.
	 *
	 *	@package						Dape/Nino
	 */
	class Player {

		/**	The parts the player is drawn from	*/
		public const string TEMPLATES = '/templates/crm-mediareview-portal';

		/**	What the part under the player may weigh at most before the thread is cut: the bound of CRM files less what the frame of the part and the sentence of the cut need	*/
		public const int ROOM = 8192;

		/**
		 *	The listener of '/crm-files/player': the medium, and under it the approval, the state, the form and the thread
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$asked						file (the entry of Files), project (the id), html and after
		 *
		 *	@return 	mixed
		 */
		public static function callbackPlayer( array &$appData, mixed &$asked ): mixed {

			if( is_array( $asked ) === false || is_array( $asked['file'] ?? null ) === false || is_string( $asked['project'] ?? null ) === false || class_exists( Accounts::class ) === false )
				return $asked;

			$entry = $asked['file'];
			$id = (string) ( $entry['id'] ?? '' );
			$who = Accounts::actor( $appData );
			$found = $who === null || preg_match( \Nino\Modules\Files\Store::ID, $id ) !== 1 ? null : Scope::fileOf( $appData, $id );

			// Nothing of this package for a visitor, a member of another client and a file in no folder of a client
			if( $who === null || $found === null || Access::medium( (string) $entry['mime'] ) === false || isset( $entry['gone'] ) === true || (int) $found[2]['id'] !== (int) $who[0]['id'] )
				return $asked;

			$client = $who[0];
			[ , $folder ] = $found;

			// A guest of a released project reads what CRM files draws: no form, no button, no thread
			if( Access::reach( $appData, $client, (string) $folder['id'] )['as'] !== 'own' )
				return $asked;

			$project = null;

			foreach( Folders::projectsOf( $appData, (string) $folder['id'] ) as $named )
				if( ( $named['client'] ?? null ) === $client['number'] && (string) $named['id'] === $asked['project'] )
					$project = Scope::get( $appData, (string) $named['id'] );

			if( $project === null )
				return $asked;

			$url = Files::url( $appData, $id );
			$media = View::draw( $appData, 'media-'. ( str_starts_with( (string) $entry['mime'], 'video/' ) === true ? 'video' : 'audio' ), [ '[[url]]' => View::esc( $url ), '[[label]]' => View::esc( (string) $entry['name'] ) ], [], self::TEMPLATES );
			$asked['html'] = $media;
			$asked['after'] = self::after( $appData, $client, $folder, $project, $entry, $url );

			return $asked;
		}

		/**
		 *	What stands under the player of a version
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$folder				The folder of the file
		 *	@param		array 		$project			As Projects::get() has it
		 *	@param		array 		$entry				The file
		 *	@param		string		$url					The address of the file
		 *
		 *	@return 	string
		 */
		private static function after( array &$appData, array $client, array $folder, array $project, array $entry, string $url ): string {

			$id = (string) $entry['id'];
			$approval = Approval::ofFiles( $appData, [ $id ] )[$id] ?? null;
			$closed = $approval !== null || Comments::closed( $appData, $id ) === true;
			$page = Post::page( $appData, [ $entry, $folder, (string) $project['id'] ] );
			$asked = Chrome::query( $appData, 'review' ) === $id;
			$state = $asked === true ? Chrome::query( $appData, 'review-state' ) : '';
			$decided = $asked === true ? Chrome::query( $appData, 'approval-state' ) : '';

			if( $approval !== null )
				$block = self::done( $appData, $approval );
			elseif( Approval::open( $appData, $client, $project, $entry, Approval::ofProject( $appData, (string) $project['id'] ) ) === true )
				$block = self::open( $appData, $project, $entry, $page );
			else
				$block = '';

			$compose = $closed === true
				? View::draw( $appData, 'closed', [], [], self::TEMPLATES )
				: View::draw( $appData, 'form', [ '[[file]]' => View::esc( $id ), '[[action]]' => View::esc( Host::href( $appData, Post::ROUTE ) ), '[[length]]' => (string) Comments::length( $appData ) ], [], self::TEMPLATES );

			$fixed = $block. $compose;
			$thread = self::thread( $appData, $id, $url, max( 0, Tabs::AFTER_BYTES - self::ROOM - strlen( $fixed ) ), $closed === false );

			return View::draw( $appData, 'after', [
				'[[file]]'			=> View::esc( $id ),
				'[[approval]]'	=> $block,
				'[[states]]'		=> self::states( $appData, $state, $decided ),
				'[[compose]]'		=> $compose,
				'[[thread]]'		=> $thread,
			], [], self::TEMPLATES );
		}

		/**
		 *	The line of an approval that was given
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$approval			As Approval::shape() has it
		 *
		 *	@return 	string
		 */
		private static function done( array &$appData, array $approval ): string {

			$name = $approval['member']['name'] !== '' ? $approval['member']['name'] : View::plain( $appData, '/feature/crm-mediareview/thread/member' );

			return View::draw( $appData, 'approval-done', [
				'[[file]]'	=> View::esc( $approval['file'] ),
				'[[iso]]'		=> View::esc( $approval['at'] ),
				'[[date]]'	=> View::esc( self::day( $appData, $approval['at'] ) ),
				'[[name]]'	=> View::esc( $name ),
				'[[note]]'	=> $approval['note'] === '' ? '' : View::draw( $appData, 'approval-note', [ '[[note]]' => self::lines( $appData, $approval['note'] ) ], [], self::TEMPLATES ),
			], [], self::TEMPLATES );
		}

		/**
		 *	The button of the approval and the dialog it opens: the button is a link to the same page with the dialog open, which the script takes over
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project
		 *	@param		array 		$entry
		 *	@param		string		$page					The address of the page of the file
		 *
		 *	@return 	string
		 */
		private static function open( array &$appData, array $project, array $entry, string $page ): string {

			$id = (string) $entry['id'];
			$anchor = strpos( $page, '#' );
			$path = $anchor === false ? $page : substr( $page, 0, $anchor );

			return View::draw( $appData, 'approval-open', [
				'[[file]]'		=> View::esc( $id ),
				'[[project]]'	=> View::esc( (string) $project['id'] ),
				'[[hash]]'		=> View::esc( Approval::hash( $project, $entry ) ),
				'[[action]]'	=> View::esc( Host::href( $appData, Approve::ROUTE ) ),
				'[[length]]'	=> (string) Approval::NOTE,
				'[[open]]'		=> View::esc( $path. ( str_contains( $path, '?' ) === true ? '&' : '?' ). 'approve='. $id. '#crm-mr-approve-'. $id ),
				'[[back]]'		=> View::esc( $path ),
				'[[shown]]'		=> Chrome::query( $appData, 'approve' ) === $id ? ' open' : '',
			], [], self::TEMPLATES );
		}

		/**
		 *	The sentence a post ended with
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$state				What the query says of a comment
		 *	@param		string		$decided			What the query says of an approval
		 *
		 *	@return 	string
		 */
		private static function states( array &$appData, string $state, string $decided ): string {

			$key = in_array( $decided, Approve::STATES, true ) === true ? '/feature/crm-mediareview/approval/state-'. $decided : ( in_array( $state, Post::STATES, true ) === true ? '/feature/crm-mediareview/state/'. $state : '' );
			$text = $key === '' ? '' : View::text( $appData, $key );

			if( $text === '' )
				return '';

			$good = in_array( $decided !== '' ? $decided : $state, [ 'approved', 'nomail', 'sent' ], true ) === true;

			return View::note( $appData, $good === true ? 'success' : 'warning', $good === true ? 'circle-check' : 'triangle-alert', $text );
		}

		/**
		 *	The sentence on the list of the projects for a post that ended before a file was known: the page was open too long, or too many comments were sent
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		public static function note( array &$appData, array $client ): string {

			$key = '';
			$state = Chrome::query( $appData, 'review-state' );
			$decided = Chrome::query( $appData, 'approval-state' );

			if( in_array( $state, [ 'expired', 'limit' ], true ) === true )
				$key = '/feature/crm-mediareview/state/'. $state;
			elseif( $decided === 'expired' )
				$key = '/feature/crm-mediareview/approval/state-expired';

			return $key === '' ? '' : View::draw( $appData, 'lost', [ '[[note]]' => View::note( $appData, 'warning', 'triangle-alert', View::text( $appData, $key ) ) ], [], self::TEMPLATES );
		}

		/**
		 *	The thread of the comments of a file, as much of it as the bound allows: the newest comments stay, the oldest are left out and counted
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file
		 *	@param		string		$url					The address of the file, where a time of a comment links to
		 *	@param		int				$room					The bytes the thread may have
		 *	@param		bool			$reply				Whether a comment has the button to answer it
		 *
		 *	@return 	string
		 */
		private static function thread( array &$appData, string $file, string $url, int $room, bool $reply ): string {

			$comments = Comments::of( $appData, $file );

			if( $comments === [] )
				return View::draw( $appData, 'none', [], [], self::TEMPLATES );

			$names = [];
			$total = 0;
			$built = [];

			foreach( $comments as $position => $comment ) {

				$answers = '';

				foreach( $comment['answers'] as $answer ) {
					$answers .= self::item( $appData, $answer, $url, '', $reply, $names );
					$total++;
				}

				$total++;
				$built[$position] = self::item( $appData, $comment, $url, $answers === '' ? '' : View::draw( $appData, 'answers', [ '[[items]]' => $answers ], [], self::TEMPLATES ), $reply, $names );
			}

			// The newest first until the room is used; what is left out is the oldest
			$order = array_keys( $comments );
			usort( $order, static fn( int $a, int $b ): int => [ $comments[$b]['created'], $b ] <=> [ $comments[$a]['created'], $a ] );
			$keep = [];
			$used = 0;
			$left = 0;

			foreach( $order as $position ) {

				if( $used + strlen( $built[$position] ) > $room ) {
					$left += 1 + count( $comments[$position]['answers'] );

					continue;
				}

				$used += strlen( $built[$position] );
				$keep[$position] = true;
			}

			$items = '';

			foreach( $built as $position => $html )
				if( isset( $keep[$position] ) === true )
					$items .= $html;

			return View::draw( $appData, 'comments', [
				'[[count]]'	=> (string) $total,
				'[[cut]]'		=> $left === 0 ? '' : View::draw( $appData, 'cut', [ '[[text]]' => View::text( $appData, '/feature/crm-mediareview/thread/cut', [ '{count}' => (string) $left ] ) ], [], self::TEMPLATES ),
				'[[items]]'	=> $items,
			], [], self::TEMPLATES );
		}

		/**
		 *	One comment or answer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$comment			As Comments::of() has it
		 *	@param		string		$url
		 *	@param		string		$answers			The markup of its answers
		 *	@param		bool			$reply
		 *	@param		array 		&$names				The names of the accounts that were asked for
		 *
		 *	@return 	string
		 */
		private static function item( array &$appData, array $comment, string $url, string $answers, bool $reply, array &$names ): string {

			$at = $comment['at'] === null ? '' : (string) $comment['at'];

			return View::draw( $appData, 'comment', [
				'[[modifier]]'	=> $comment['done'] === true ? ' crm-mr__item--done' : '',
				'[[id]]'				=> View::esc( $comment['id'] ),
				'[[who]]'				=> View::esc( self::name( $appData, $comment['by'], $names ) ),
				'[[created]]'		=> View::esc( $comment['created'] ),
				'[[date]]'			=> View::esc( self::day( $appData, $comment['created'] ) ),
				'[[text]]'			=> self::lines( $appData, $comment['text'] ),
				'[[at]]'				=> $at === '' ? '' : View::draw( $appData, 'at', [ '[[at]]' => View::esc( $at ) ], [], self::TEMPLATES ),
				'[[time]]'			=> $at === '' ? '' : View::draw( $appData, 'time', [ '[[src]]' => View::esc( $url ), '[[at]]' => View::esc( $at ), '[[clock]]' => View::esc( Comments::clock( (float) $comment['at'] ) ) ], [], self::TEMPLATES ),
				'[[mark]]'			=> $comment['done'] === true ? View::draw( $appData, 'done', [], [], self::TEMPLATES ) : '',
				'[[reply]]'			=> $reply === true ? View::draw( $appData, 'reply', [], [], self::TEMPLATES ) : '',
				'[[answers]]'		=> $answers,
			], [], self::TEMPLATES );
		}

		/**
		 *	How the author of a comment is named: the owner by the word of the site, a member by the name of the account - never by the address - and a member who has gone, or has no name, by a word
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$by						kind and id
		 *	@param		array 		&$names				What was asked for already
		 *
		 *	@return 	string										Not escaped
		 */
		private static function name( array &$appData, array $by, array &$names ): string {

			if( $by['kind'] === 'owner' )
				return View::plain( $appData, '/feature/crm-mediareview/thread/owner' );

			if( isset( $names[$by['id']] ) === false ) {

				$account = \Nino\Modules\Members::account( $appData, $by['id'] );
				$names[$by['id']] = $account === null ? View::plain( $appData, '/feature/crm-mediareview/thread/gone' ) : ( $account['name'] !== '' ? $account['name'] : View::plain( $appData, '/feature/crm-mediareview/thread/member' ) );
			}

			return $names[$by['id']];
		}

		/**
		 *	A text with its line breaks: every line escaped, the breaks between them the part's
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$text
		 *
		 *	@return 	string
		 */
		private static function lines( array &$appData, string $text ): string {

			return implode( View::draw( $appData, 'break', [], [], self::TEMPLATES ), array_map( static fn( string $line ): string => View::esc( $line ), explode( "\n", $text ) ) );
		}

		/**
		 *	The day of a time as the language of the page writes it: 06.11.2026 for German, 11/06/2026 for American English, 06/11/2026 for another English, 2026-11-06 for the others
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$time					As the store has it
		 *
		 *	@return 	string
		 */
		private static function day( array &$appData, string $time ): string {

			$day = substr( $time, 0, 10 );
			$written = \Nino\Modules\Crm\Format::day( $day, \Nino\Locales::getCurrentLocale( $appData ) );

			return $written !== '' ? $written : $day;
		}
	}
}

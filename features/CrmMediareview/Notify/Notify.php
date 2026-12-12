<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Mail;
	use Nino\Modules\CrmFiles\Scope;

	/**
	 *	Notify		The three mails of the package. A customer's comment is mailed to the owner (the contact address of the company) where the setting mediareview_notify_owner is on: it is set off by a visitor, so it is a mail of the kind CLIENT, which
	 *						counts one try of the cap of mails an hour of the address that wrote - a visitor cannot make the site mail without end - and its key is crm-mediareview/comment-<id of the comment>, so that the same post twice is one mail. Its
	 *						markup is the package's own template (templates/mail-comment.tpl), in the native language of the website: the owner reads it in that, whatever language the customer wrote in. The owner's answer is mailed to the member
	 *						whose comment it answers where the owner says so (the switch of the answer): it is set off by an account of the workbench in a POST, so it is a mail of the kind OWNER, which counts against no cap, and its key is
	 *						crm-mediareview/answer-<id of the answer>. Its markup is a file of the PROJECT (templates/mail/crm-mediareview-answer.tpl, so that it can look like the project, with the band [mail-head]), its words are texts of the project
	 *						below /feature/crm-mediareview/mail-answer/ in the language of the member (Members::mailLocale(), else the native language), and the reply goes to the contact address.
	 *
	 *						Nothing a person wrote is ever read as markup, a fill or a shortcode: the template is rendered first, with the words of the language, and the values go in afterwards in ONE pass (strtr), escaped, the text of a comment
	 *						with its line breaks made breaks. A mail whose template or word the project lacks is not sent - a warning names the mail, never a person - and the answer is 0; the comment or the answer is written all the same.
	 *
	 *						The owner is told of every approval of a version (the template templates/mail-approval.tpl, the same kind and language as the mail about a comment, the key crm-mediareview/approval-<id of the record>): it is the customer's act, and there is no switch.
	 *
	 *						No mail is needed inside the request that writes: no page waits for one, and a mail that is not taken by the outbox is a warning and no fault of the comment. What the package cannot take back: a mail that waits in the
	 *						outbox when its client is deleted (the outbox of the kernel is no part of the database of the CRM) goes out after the deletion; it holds the text of a comment and the name of the file.
	 *
	 *	@package						Dape/Nino
	 */
	class Notify {

		/**	The words of the mails: the root the package entered with Mail::addWords()	*/
		public const string WORDS = '/feature/crm-mediareview/';

		/**	The folder of the package's own templates, as \Nino\Filesystem resolves it	*/
		public const string TEMPLATES = '/features/CrmMediareview/templates';

		/**	The name of the template of the answer, a file of the project below /templates/mail/	*/
		public const string ANSWER = 'crm-mediareview-answer';

		/**
		 *	Tell the owner of a customer's comment, where the setting is on
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$file					The entry of the file, as Files has it
		 *	@param		array 		$comment			As Comments::add() answers it
		 *	@param		array 		$member				The account that wrote it: id, email and name
		 *	@param		string		$project			The id of the project whose folder the file is in; '' for none
		 *
		 *	@return 	int|string								How many mails the outbox took (0 where the setting is off or the mail could not be made); 'limit' where the cap of mails an hour refused it
		 */
		public static function comment( array &$appData, array $file, array $comment, array $member, string $project ): int|string {

			if( \Nino\Modules\CrmMediareview::flag( $appData, \Nino\Modules\CrmMediareview::NOTIFY_OWNER ) === false )
				return 0;

			$to = self::contact( $appData );
			$link = \Nino\Html::absoluteUrl( $appData, '/crm'. ( $project === '' ? '' : '#project-'. $project. '-files' ) );

			if( $to === '' || $link === '' ) {
				trigger_error( 'CrmMediareview: the mail to the owner about the comment '. $comment['id']. ' was not sent: '. ( $to === '' ? 'the company has no contact address' : 'the site has no address to link to' ), E_USER_WARNING );

				return 0;
			}

			$about = 'the comment '. $comment['id']. ' on the file '. $file['id'];

			return Mail::attempt( $appData, $about, 0, static function() use ( &$appData, $file, $comment, $member, $link, $to, $about ): int|string {

				$before = Mail::speak( $appData, \Nino\Locales::getNativeLocale( $appData ) );

				try {
					$name = Scope::line( (string) $file['name'] );
					$who = Scope::line( (string) ( $member['name'] ?? '' ) !== '' ? (string) $member['name'] : (string) ( $member['email'] ?? '' ) );
					// A function that holds $appData by reference: an arrow function takes a copy of it at the moment it is made, and what Mail::text() keeps in the app data would be lost with the copy
					$words = static function( string $key, string ...$params ) use ( &$appData ): string { return Mail::text( $appData, self::WORDS. 'mail-comment/'. $key, ...$params ); };
					$values = [
						'[[heading]]'    => $words( 'title' ),
						'[[intro]]'      => $words( 'intro' ),
						'[[label-file]]' => $words( 'label-file' ),
						'[[file]]'       => $name,
						'[[label-time]]' => $words( 'label-time' ),
						'[[time]]'       => $comment['at'] === null ? $words( 'none' ) : Comments::clock( (float) $comment['at'] ),
						'[[label-who]]'  => $words( 'label-who' ),
						'[[who]]'        => $who,
						'[[link]]'       => $link,
						'[[cta]]'        => $words( 'button' ),
						'[[notice]]'     => $words( 'notice' ),
					];

					$body = self::fill( self::render( $appData, self::template( $appData, 'mail-comment' ) ), $values, [ '[[comment]]' => (string) $comment['text'] ], self::template( $appData, 'mail-line' ) );
					$subject = $words( 'subject', $name );
				}
				finally {
					Mail::resume( $appData, $before );
				}

				$email = (string) ( $member['email'] ?? '' );

				return Mail::deliver( $appData, [ [ 'to' => $to, 'subject' => $subject, 'body' => $body, 'replyTo' => filter_var( $email, FILTER_VALIDATE_EMAIL ) === false ? '' : $email ] ], 'the mail about '. $about, false,
					\Nino\Modules\CrmMediareview::KEY. '/comment-'. $comment['id'], \Nino\Mail::CLIENT );
			} );
		}

		/**
		 *	Tell the member of the owner's answer to its comment: one mail of the kind OWNER, in the language of the member. Nothing is sent to an author that is the owner, an account that was deleted or one that is switched off
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$file					The entry of the file
		 *	@param		array 		$answer				The owner's comment, as Comments::add() answers it
		 *	@param		array 		$answered			The comment it answers, as Comments::get() has it: its second is the one the mail names
		 *
		 *	@return 	int|string								How many mails the outbox took (0 where there is nobody to mail or the mail could not be made)
		 */
		public static function answer( array &$appData, array $file, array $answer, array $answered ): int|string {

			$account = $answered['by']['kind'] === 'member' && $answered['by']['id'] !== '' ? \Nino\Modules\Members::account( $appData, (string) $answered['by']['id'] ) : null;

			if( $account === null || $account['active'] !== true || filter_var( (string) $account['email'], FILTER_VALIDATE_EMAIL ) === false )
				return 0;

			// The page that showed the player when the comment was written, with its own query (the project and the file of the portal) and the file named; a comment with no page leads to the site
			$page = (string) $answered['page'];
			$link = \Nino\Html::absoluteUrl( $appData, $page === '' ? '' : $page. ( str_contains( $page, '?' ) === true ? '&' : '?' ). 'review='. $file['id'] );
			$about = 'the answer '. $answer['id']. ' on the file '. $file['id'];

			if( $link === '' ) {
				trigger_error( 'CrmMediareview: the mail about '. $about. ' was not sent: the site has no address to link to', E_USER_WARNING );

				return 0;
			}

			return Mail::attempt( $appData, $about, 0, static function() use ( &$appData, $file, $answer, $answered, $account, $link, $about ): int|string {

				$before = Mail::speak( $appData, \Nino\Modules\Members::mailLocale( $appData, (string) $account['id'] ) );

				try {
					$name = Scope::line( (string) $file['name'] );
					$called = Scope::line( (string) $account['name'] !== '' ? (string) $account['name'] : (string) $account['email'] );
					// A function that holds $appData by reference: an arrow function takes a copy of it at the moment it is made, and what Mail::text() keeps in the app data would be lost with the copy
					$words = static function( string $key, string ...$params ) use ( &$appData ): string { return Mail::text( $appData, self::WORDS. 'mail-answer/'. $key, ...$params ); };
					$values = [
						'[[heading]]'    => $words( 'title' ),
						'[[greeting]]'   => $words( 'greeting', $called ),
						'[[intro]]'      => $words( 'intro', $name ),
						'[[label-time]]' => $words( 'label-time' ),
						'[[time]]'       => $answered['at'] === null ? $words( 'none' ) : Comments::clock( (float) $answered['at'] ),
						'[[link]]'       => $link,
						'[[cta]]'        => $words( 'button' ),
						'[[notice]]'     => $words( 'notice' ),
						'[[closing]]'    => $words( 'closing' ),
					];

					$body = self::fill( self::render( $appData, Mail::body( $appData, self::ANSWER ) ), $values, [ '[[answer]]' => (string) $answer['text'] ], self::template( $appData, 'mail-line' ) );
					$subject = $words( 'subject', $name );
				}
				finally {
					Mail::resume( $appData, $before );
				}

				$contact = self::contact( $appData );

				return Mail::deliver( $appData, [ [ 'to' => (string) $account['email'], 'subject' => $subject, 'body' => $body, 'replyTo' => $contact ] ], 'the mail about '. $about, false,
					\Nino\Modules\CrmMediareview::KEY. '/answer-'. $answer['id'], \Nino\Mail::OWNER );
			} );
		}

		/**
		 *	Tell the owner of an approval: one mail of the kind CLIENT - a visitor's request sets it off, so it counts one try of the cap of mails an hour of the address that wrote - with the key crm-mediareview/approval-<id of the record>, so that the same record is
		 *	one mail. Markup and language are those of the mail about a comment (the package's own template, the native language of the website); the reply goes to the address of the account. The note the customer wrote is a text of a person: it goes in as
		 *	escaped lines. Nothing is asked of a setting: the owner is told of every approval
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$file					The entry of the file, as Files has it
		 *	@param		array 		$record				As Approval::shape() has it
		 *	@param		string		$project			The id of the project the version was approved in
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	int|string								How many mails the outbox took (0 where the mail could not be made); 'limit' where the cap of mails an hour refused it
		 */
		public static function approval( array &$appData, array $file, array $record, string $project, array $client ): int|string {

			$to = self::contact( $appData );
			$link = \Nino\Html::absoluteUrl( $appData, '/crm#project-'. $project. '-files' );
			$about = 'the approval '. $record['id']. ' of the file '. $file['id'];

			if( $to === '' || $link === '' ) {
				trigger_error( 'CrmMediareview: the mail to the owner about the approval '. $record['id']. ' was not sent: '. ( $to === '' ? 'the company has no contact address' : 'the site has no address to link to' ), E_USER_WARNING );

				return 0;
			}

			return Mail::attempt( $appData, $about, 0, static function() use ( &$appData, $record, $project, $client, $link, $to, $about ): int|string {

				$before = Mail::speak( $appData, \Nino\Locales::getNativeLocale( $appData ) );

				try {
					$version = Scope::line( (string) $record['title'] ). ( (string) $record['version'] === '' ? '' : ' v'. Scope::line( (string) $record['version'] ) );
					$title = (string) ( \Nino\Modules\Crm\Projects::get( $appData, $project )['title'] ?? '' );
					$named = Scope::line( \Nino\Modules\Crm\Projects::label( $project ). ( $title === '' ? '' : ' '. $title ) );
					$customer = Scope::line( (string) $client['number']. ' '. \Nino\Modules\Crm\Clients::title( $client ) );
					$member = $record['member'];
					$who = Scope::line( (string) $member['name'] !== '' ? $member['name']. ' <'. $member['email']. '>' : (string) $member['email'] );
					// A function that holds $appData by reference: an arrow function takes a copy of it at the moment it is made, and what Mail::text() keeps in the app data would be lost with the copy
					$words = static function( string $key, string ...$params ) use ( &$appData ): string { return Mail::text( $appData, self::WORDS. 'mail-approval/'. $key, ...$params ); };
					$values = [
						'[[heading]]'       => $words( 'title' ),
						'[[intro]]'         => $words( 'intro' ),
						'[[label-file]]'    => $words( 'label-file' ),
						'[[file]]'          => $version,
						'[[label-project]]' => $words( 'label-project' ),
						'[[project]]'       => $named,
						'[[label-client]]'  => $words( 'label-client' ),
						'[[client]]'        => $customer,
						'[[label-who]]'     => $words( 'label-who' ),
						'[[who]]'           => $who,
						'[[label-note]]'    => $words( 'label-note' ),
						'[[link]]'          => $link,
						'[[cta]]'           => $words( 'button' ),
						'[[notice]]'        => $words( 'notice' ),
					];

					// An empty note says so in a word of the project, and a note is the text of the customer
					if( (string) $record['note'] === '' )
						$values['[[note]]'] = $words( 'note-none' );

					$body = self::fill( self::render( $appData, self::template( $appData, 'mail-approval' ) ), $values, (string) $record['note'] === '' ? [] : [ '[[note]]' => (string) $record['note'] ], self::template( $appData, 'mail-line' ) );
					$subject = $words( 'subject', $version, $named );
				}
				finally {
					Mail::resume( $appData, $before );
				}

				$email = (string) $record['member']['email'];

				return Mail::deliver( $appData, [ [ 'to' => $to, 'subject' => $subject, 'body' => $body, 'replyTo' => filter_var( $email, FILTER_VALIDATE_EMAIL ) === false ? '' : $email ] ], 'the mail about '. $about, false,
					\Nino\Modules\CrmMediareview::KEY. '/approval-'. $record['id'], \Nino\Mail::CLIENT );
			} );
		}

		/**
		 *	The markup of a template with its fills and shortcodes rendered - the band [mail-head], the colours of the project, the name of the company - and the tokens of the mail left as they stand
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$markup
		 *
		 *	@return 	string
		 */
		private static function render( array &$appData, string $markup ): string {

			return \Nino\Html::renderHtml( $appData, $markup );
		}

		/**
		 *	Put the values into a markup in ONE pass: the plain values escaped, and the texts of people - each token of $free - as escaped lines, a line break made a break. Nothing that a value holds is read as markup
		 *
		 *	@param		string		$markup
		 *	@param		array 		$values				token => plain text
		 *	@param		array 		$free					token => text with line breaks
		 *	@param		string		$line					The markup of one line, with the token [[line]]
		 *
		 *	@return 	string
		 */
		private static function fill( string $markup, array $values, array $free, string $line ): string {

			$tokens = array_map( static fn( string $text ): string => \Nino\Components::escape( $text ), $values );

			foreach( $free as $token => $text ) {

				$tokens[$token] = '';

				foreach( explode( "\n", str_replace( [ "\r\n", "\r" ], "\n", $text ) ) as $each )
					$tokens[$token] .= strtr( $line, [ '[[line]]' => \Nino\Components::escape( $each ) ] );
			}

			return strtr( $markup, $tokens );
		}

		/**
		 *	A markup of the package's own, a file of its folder templates/
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *
		 *	@return 	string
		 *
		 *	@throws		\OutOfBoundsException			The template is missing or empty
		 */
		private static function template( array &$appData, string $name ): string {

			$markup = \Nino\Feature::template( $appData, self::TEMPLATES, $name );

			if( $markup === '' )
				throw new \OutOfBoundsException( 'the template '. self::TEMPLATES. '/'. $name. '.tpl is missing or empty' );

			return $markup;
		}

		/**
		 *	The contact address of the company, as the owner wrote it
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where there is none that is an address
		 */
		private static function contact( array &$appData ): string {

			$owner = trim( (string) \Nino\Html::resolveTextfill( $appData, '/project/company/contact/email' ) );

			return filter_var( $owner, FILTER_VALIDATE_EMAIL ) === false ? '' : $owner;
		}
	}
}

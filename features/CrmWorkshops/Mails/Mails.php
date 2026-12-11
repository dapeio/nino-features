<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Mails	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {


	/**
	 *	Nino							A compact filesystembased php framework
	 *	Mails							The mails to the people of an event that the owner sets off: a seat given by hand (confirmed, waiting), a person moved up (promoted), a seat given back (cancelled) and the owner's message to
	 *										the people of an event (message). Each is a mail of the kind OWNER of the outbox of the kernel (\Nino\Mail::OWNER), taken from the account that is signed in in a POST, delivered after the response
	 *										by a request or by the cron job of the outbox, never inside the request. Its markup is the project's - /templates/mail/crm-workshops-<kind>.tpl, with the band of the mails of the CRM
	 *										([mail-head]) - and its words are texts of the project, /feature/crm-workshops/mail/<kind>-... in its text files; the unit brings both add-only and a project that changes one has its own. The
	 *										package enters the root of the words with Mail::addWords() of the core.
	 *
	 *										The key of a mail is crm-workshops/<kind>-<uid of the registration>-<its updated_at>: the same press twice is the same mail, and the next thing that happens to the person - another seat, another
	 *										state - is a mail of its own. The message of the owner has its own key (Messages::key()).
	 *
	 *										The mails of the owner have no link: they are the ones without the button and the address of a page. The mails that lead a person to the public page of an event - the link that finishes
	 *										a sign-up (link), the state of a sign-up the address of which was typed in a second time (status), and the confirmed, waiting, promoted and cancelled of what the person does on that page - are
	 *										set off by the visitor: all but promoted go to an address the visitor typed or a link proved and are of the kind CONFIRM, promoted goes to another person and is of the kind CLIENT. The option token says the mail has the link (the address of the page of the link, or of the event where the token is '' - cancelled), and
	 *										the template of that mail is crm-workshops-<kind>-button. The mail of the first step carries an expiry as long as the link (Registrations::PENDING_TTL).
	 *
	 *										The language of a mail is the language of the page the person signed up on, kept with the registration: a person that moves up and an owner that cancels write in it, whatever language the request
	 *										that triggers the mail is in. A language the site does not have is the native language.
	 *
	 *										A mail that cannot be built whole is not queued: a template that is missing or empty, a word of the template or of the subject that has no text in the language (nor in another, the fills chain
	 *										of the kernel). The reason is the answer, and the caller puts it into the answer of the action. No value of a person is ever read as markup, a fill or a shortcode: the template and the subject are
	 *										rendered first, in the language of the mail, and the values are put in afterwards, escaped (the title, the place, the name and - in a message - the subject and the text are the only texts of
	 *										people in them; the text of a message keeps its line breaks as breaks and is nothing else but text).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Mails {

		// Where the project keeps the markup of the mails, and the start of the name of the files of this package
		public const string TEMPLATES = '/templates/mail';
		public const string PREFIX = 'crm-workshops-';

		// The mails, and the key of the words their templates and subjects hold
		public const array KINDS = [ 'link', 'status', 'confirmed', 'waiting', 'promoted', 'cancelled', 'message' ];
		// The kinds that have a mail with the link to the page of the event as well (the kinds link and status are nothing without it, and have no other mail)
		private const array WITH_LINK = [ 'confirmed', 'waiting', 'promoted', 'cancelled' ];
		private const string BUTTON = '-button';
		public const string WORDS = '/feature/crm-workshops/mail/';

		// The facts of an event a mail lists, each a row of crm-workshops-facts.tpl with the word label-<fact>
		private const array FACTS = [ 'date', 'place', 'price' ];

		/**	The end of a line of the text of a message, with the line it ends: the break is the one place a mail of the owner needs markup that no template holds	*/
		private const string BREAK = '[[line]]<br>';

		/**
		 *	The mail of a kind to a registration, built and handed to the outbox: a mail of the owner (the default) or, with $class, one a visitor set off
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind					One of KINDS
		 *	@param		array 		$event				A row of workshop_events
		 *	@param		array 		$registration	A row of workshop_registrations
		 *	@param		array 		$options			by: who gave the seat back (cancelled: participant or owner); subject and text: what the owner wrote (message); token: the token of the link the mail carries, '' for the page of the event
		 *	@param		string		$key					The key of the mail in the outbox; '' for the key of the kind and the registration
		 *	@param		string		$class				The kind of the mail of the kernel: \Nino\Mail::OWNER for what the owner does in the CRM, \Nino\Mail::CONFIRM for a mail to the address a visitor typed or a link proved, \Nino\Mail::CLIENT for any other mail a visitor sets off
		 *
		 *	@return 	array											[ 'queued' => bool, 'id' => the id of the outbox, 'reason' => '' or why not, 'code' => '' or the word for the page: session, method, full, invalid, conflict, unwritable, kind, address, template, word ]
		 */
		public static function queue( array &$appData, string $kind, array $event, array $registration, array $options = [], string $key = '', string $class = \Nino\Mail::OWNER ): array {
			$built = self::build( $appData, $kind, $event, $registration, $options );
			if( is_string( $built ) === true )
				return [ 'queued' => false, 'id' => '', 'reason' => $built, 'code' => self::codeOf( $built ) ];
			$key = $key !== '' ? $key : \Nino\Modules\CrmWorkshops::KEY. '/'. $kind. '-'. $registration['uid']. '-'. $registration['updated_at'];
			$ids = [];
			$taken = \Nino\Modules\Crm\Mail::deliver( $appData, [ $built ], 'a workshop', false, $key, $class, $ids );
			if( $taken === 1 && is_string( $ids[0] ?? null ) === true && $ids[0] !== '' )
				return [ 'queued' => true, 'id' => $ids[0], 'reason' => '', 'code' => '' ];
			$why = \Nino\Mail::queueRefused( $appData );
			return [ 'queued' => false, 'id' => '', 'reason' => 'the outbox did not take the mail ('. ( $why === '' ? 'refused' : $why ). ')', 'code' => $why === '' ? 'invalid' : $why ];
		}
		// An empty tag that offers a place for a line break and draws nothing: the break is put in where the token stands
		private const string BARRIER = '<span[[break]]></span>';

		// The longest line of the body in bytes: the kernel hands the body to the transport as it is (8 bit, no transfer encoding), and a line of a mail may not pass 998 bytes
		private const int LINE = 800;

		/**
		 *	The escaped text of a message with no line longer than LINE bytes, and the same to look at: a line is cut at the last blank before the limit - a line break in HTML is a blank - and a
		 *	run with no blank in it where a character ends, never inside a character or a character reference, with a line break inside an empty <span> tag, which draws nothing and offers no break
		 *
		 *	@param		string		$html					One line of the escaped text, with no tag in it: the breaks between the lines are put in after the fold, so that no cut can fall into one
		 *
		 *	@return 	string
		 */
		private static function fold( string $html ): string {

			$lines = explode( "\n", $html );

			foreach( $lines as $at => $line ) {

				$out = [];

				while( strlen( $line ) > self::LINE ) {

					$blank = strrpos( substr( $line, 0, self::LINE + 1 ), ' ' );

					if( $blank !== false && $blank > 0 ) {
						$out[] = substr( $line, 0, $blank );
						$line = substr( $line, $blank + 1 );
						continue;
					}

					// No blank: cut where a character ends and no reference begun by & is open
					$cut = self::LINE;

					while( $cut > 0 && ( ord( $line[$cut] ) & 0xC0 ) === 0x80 )
						$cut--;

					$open = strrpos( substr( $line, 0, $cut ), '&' );

					if( $open !== false && strpos( substr( $line, $open, $cut - $open ), ';' ) === false )
						$cut = $open;

					[ $before, $after ] = explode( "\n", strtr( self::BARRIER, [ '[[break]]' => "\n" ] ) );
					$out[] = substr( $line, 0, $cut ). $before;
					$line = $after. substr( $line, $cut );
				}

				$out[] = $line;
				$lines[$at] = implode( "\n", $out );
			}

			return implode( "\n", $lines );
		}

		/**
		 *	The code of a reason a mail could not be built, for the page of the owner to say in its own words
		 *
		 *	@param		string		$reason
		 *
		 *	@return 	string										kind, address, template, word
		 */
		public static function codeOf( string $reason ): string {

			return match( true ) {
				str_starts_with( $reason, 'there is no mail' )	=> 'kind',
				str_contains( $reason, 'has no address' )			=> 'address',
				str_starts_with( $reason, 'the template' )			=> 'template',
				default																				=> 'word',
			};
		}

		/**
		 *	The mail made, nothing handed over
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$kind
		 *	@param		array 		$event
		 *	@param		array 		$registration
		 *	@param		array 		$options
		 *
		 *	@return 	array|string							to, subject, body and replyTo; or the reason it cannot be built
		 */
		public static function build( array &$appData, string $kind, array $event, array $registration, array $options = [] ): array|string {

			if( in_array( $kind, self::KINDS, true ) === false )
				return 'there is no mail "'. $kind. '"';

			if( filter_var( (string) $registration['email'], FILTER_VALIDATE_EMAIL ) === false )
				return 'the registration has no address that is one';

			// A person that is a client and typed no name is greeted by the name the page shows of her, a first name and an initial
			if( trim( (string) $registration['name'] ) === '' && is_int( $registration['client_id'] ?? null ) === true )
				$registration['name'] = (string) ( Persons::byId( $appData, $registration['client_id'] )['label'] ?? '' );

			// The token of the link the mail carries: '' is the page of the event, null is no link at all
			$token = is_string( $options['token'] ?? null ) === true ? $options['token'] : null;

			$native = \Nino\Locales::getNativeLocale( $appData );
			$wanted = (string) $registration['locale'];
			$locale = $wanted !== '' && \Nino\Locales::verifyLocale( $appData, $wanted ) === true ? $wanted : $native;

			$name = self::PREFIX. $kind. ( $token !== null && in_array( $kind, self::WITH_LINK, true ) === true ? self::BUTTON : '' );
			$template = \Nino\Feature::template( $appData, self::TEMPLATES, $name );
			$note = $token === null ? '' : \Nino\Feature::template( $appData, self::TEMPLATES, self::PREFIX. 'note' );
			$facts = \Nino\Feature::template( $appData, self::TEMPLATES, self::PREFIX. 'facts' );

			if( $template === '' )
				return 'the template '. self::TEMPLATES. '/'. $name. '.tpl is missing or empty';

			if( $facts === '' || ( $token !== null && $note === '' ) )
				return 'the template '. self::TEMPLATES. '/'. self::PREFIX. ( $facts === '' ? 'facts' : 'note' ). '.tpl is missing or empty';

			// Every word of the template and the subject must have a text in the language of the mail: a mail with a key in it, or an empty line, is no better than none
			// A person that gave no name is greeted without one
			$greeting = trim( (string) $registration['name'] ) === '' ? 'greeting' : 'greeting-name';
			$detail = match( $kind ) {
				'status'		=> 'status-'. $registration['state'],
				'cancelled'	=> 'cancelled-'. ( ( $options['by'] ?? '' ) === 'owner' ? 'owner' : 'participant' ),
				default			=> '',
			};
			// The line that asks to cancel in time is told where there is a last day to cancel: the one the owner set, or else the start of the event
			$cancel = $token !== null && in_array( $kind, [ 'confirmed', 'promoted' ], true ) === true && Rules::cancelBy( $event ) !== null;
			$keys = [ self::WORDS. $kind. '-subject' => true, self::WORDS. $greeting => true ];
			if( $cancel === true )
				$keys[self::WORDS. $kind. '-cancel'] = true;
			if( $token !== null )
				$keys[self::WORDS. 'fallback'] = true;

			if( $detail !== '' )
				$keys[self::WORDS. $detail] = true;

			$shown = $token === null || $kind === 'cancelled' ? self::FACTS : array_merge( self::FACTS, [ 'deadline' ] );

			foreach( $shown as $fact )
				$keys[self::WORDS. 'label-'. $fact] = true;

			if( preg_match_all( '~\[\[(/feature/crm-workshops/[a-z0-9-]+/[a-z0-9-]+)\]\]~', $template. $facts, $found ) > 0 )
				foreach( $found[1] as $key )
					$keys[$key] = true;

			$fills = \Nino\Html::getFills( $appData, $locale );

			foreach( array_keys( $keys ) as $key )
				if( is_string( $fills['[['. $key. ']]'] ?? null ) === false || trim( $fills['[['. $key. ']]'] ) === '' )
					return 'the word '. $key. ' has no text in '. $locale. ' (nor in another language of the site)';

			$before = \Nino\Locales::getCurrentLocale( $appData );
			\Nino\Locales::useLocale( $appData, $locale );

			try {
				$body = \Nino\Html::renderHtml( $appData, $template );
				$subject = \Nino\Html::renderHtml( $appData, '[['. self::WORDS. $kind. '-subject]]' );
				$replyTo = \Nino\Html::renderHtml( $appData, '[[/project/mail/address/owner]]' );
				$owner = \Nino\Html::renderHtml( $appData, '[[/project/company/general/name]]' );
				$row = \Nino\Html::renderHtml( $appData, $facts );
				$hello = \Nino\Html::renderHtml( $appData, '[['. self::WORDS. $greeting. ']]' );
				$more = $detail === '' ? '' : \Nino\Html::renderHtml( $appData, '[['. self::WORDS. $detail. ']]' );
				$ask = $cancel === true ? \Nino\Html::renderHtml( $appData, '[['. self::WORDS. $kind. '-cancel]]' ) : '';
				$paragraph = $cancel === true ? \Nino\Html::renderHtml( $appData, $note ) : '';
				$labels = [];

				foreach( $shown as $fact )
					$labels[$fact] = \Nino\Html::renderHtml( $appData, '[['. self::WORDS. 'label-'. $fact. ']]' );
			}
			finally {
				\Nino\Locales::useLocale( $appData, $before );
			}

			// What the words say with {...} is filled with the values; the text of a person goes in escaped, and nothing is rendered after it
			$escape = static fn( string $value ): string => \Nino\Components::escape( $value );
			$when = Display::range( $event, $locale );
			$by = Rules::cancelBy( $event );
			$deadline = $by === null ? '' : Display::moment( (string) ( $event['cancel_until'] ?? $event['starts_at'] ), (string) $event['timezone'], $locale );
			$price = (int) $event['price_cents'] === 0 ? '' : Display::price( (int) $event['price_cents'], $locale );

			// The address of the link: the page of the link of the registration, the page of the event for ''. A mail with a button has no use without one
			$link = $token === null ? '' : Signup::address( $appData, $event, $token );

			if( $token !== null && $link === '' )
				return 'the site has no address to build the link of the page from';

			$words = static fn( bool $plain ): array => [
				'{link}'     => $plain === true ? $link : $escape( $link ),
				'{title}'    => $plain === true ? (string) $event['title'] : $escape( (string) $event['title'] ),
				'{name}'     => $plain === true ? (string) $registration['name'] : $escape( (string) $registration['name'] ),
				'{owner}'    => $plain === true ? $owner : $escape( $owner ),
				'{deadline}' => $plain === true ? $deadline : $escape( $deadline ),
				'{date}'     => $plain === true ? $when : $escape( $when ),
				'{subject}'  => $plain === true ? (string) ( $options['subject'] ?? '' ) : $escape( (string) ( $options['subject'] ?? '' ) ),
			];

			// The text of a message is the owner's: text, escaped, its line breaks breaks - and nothing in it is read as a place for a value, a fill or a shortcode
			$own = $kind === 'message' ? [ '{text}' => self::lines( array_map( [ self::class, 'fold' ], explode( "\n", str_replace( "\r", '', $escape( (string) ( $options['text'] ?? '' ) ) ) ) ) ) ] : [];

			// A fact with no value is no row
			$rows = '';

			// A fact with no value is no row, and the last day to cancel is none of a mail that does not send the person to the page where she cancels
			foreach( [ 'date' => $when, 'place' => (string) $event['location'], 'price' => $price ] + ( $token === null || $kind === 'cancelled' ? [] : [ 'deadline' => $deadline ] ) as $fact => $value )
				if( $value !== '' )
					$rows .= strtr( $row, [ '{label}' => $escape( $labels[$fact] ), '{value}' => $escape( $value ) ] );

			// The line that asks to cancel in time is a paragraph of the template of the note with the sentence in it, the last day filled in and escaped; where there is none, the line of the template that holds its place goes with it
			$ask = $cancel === true ? strtr( $paragraph, [ '{text}' => strtr( $ask, $words( false ) ) ] ) : '';
			$body = $cancel === true ? $body : (string) preg_replace( '~^[ \t]*\{cancel\}[ \t]*\R?~m', '', $body );
			$body = strtr( $body, $words( false ) + $own + [ '{facts}' => $rows, '{greeting}' => strtr( $hello, $words( false ) ), '{detail}' => strtr( $more, $words( false ) ), '{cancel}' => $ask ] );

			// A link mail is worth nothing once the link has run out: the outbox drops it, and its text with the address of the link is nowhere
			return [ 'to' => (string) $registration['email'], 'subject' => trim( strtr( $subject, $words( true ) ) ), 'body' => $body, 'replyTo' => trim( $replyTo ) ] + ( $kind === 'link' ? [ 'expires' => Registrations::PENDING_TTL ] : [] );
		}

		/**
		 *	The lines of a text, escaped and folded, as one piece of markup: every line but the last ends in a break and a line feed
		 *
		 *	@param		array 		$lines
		 *
		 *	@return 	string
		 */
		private static function lines( array $lines ): string {

			$last = (string) array_pop( $lines );

			return implode( '', array_map( static fn( string $line ): string => strtr( self::BREAK, [ '[[line]]' => $line ] ). "\n", array_map( 'strval', $lines ) ) ). $last;
		}
	}
}

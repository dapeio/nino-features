<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Settings;

	/**
	 *	Welcome		The lightbox that greets a client at its first sign-in: a dialog over the page, with a title and slides the owner wrote as a template of the project (/templates/portal-welcome.tpl, which the unit brings and never
	 *							overwrites; portal-welcome-en.tpl for an account that reads the portal in English, where the project has it). The owner edits it as html: an h2 is the title, whatever stands between it and the first section is
	 *							the lead (it opens the first slide), and every section is a slide - a h3 and paragraphs or lists, not nested. Comments (one that is not closed runs to the end of the template), and whatever stands outside the h2
	 *							and the sections but the lead, are not drawn, and there are at most SLIDES_MAX slides. The template is drawn once, as every template of the project is (its fills and shortcodes are the page's own; {owner} is the name
	 *							of the site); [[name]] - the name of the account as the greeting says it, for an account with no name the place and the space before it are left out, so that "Hello [[name]]," reads "Hello," - and [[contact]] - a
	 *							sentence with the address of the owner as a link, or nothing where the site has none - are put in after it, escaped, and never read as anything.
	 *
	 *							Whether it is drawn is the owner's switch in the settings (welcome: 1, the default, or 0) - taking the template away does not switch it off: the unit brings it back - and the account's own state: the
	 *							lightbox is due for an account whose sign-in before the one that is going on is none (visited_before is empty: this is its first) and that has not closed it yet (welcomed is empty); the address ?welcome=1 of a member
	 *							of a client draws it once more without keeping anything. The page draws it (dialog(): the bar does, so that it stands on whichever page the client comes to first), with the slides one under the other in a dialog
	 *							that is open in the page as long as no script is there; portal.js makes it a window, shows one slide at a time and puts the controls in (the dots, Back and Next - hidden in the markup). This class says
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

		/**	The templates of the project: the one the owner writes, and the one for the English portal	*/
		public const string TEMPLATE = '/templates/portal-welcome.tpl';
		public const string TEMPLATE_EN = '/templates/portal-welcome-en.tpl';

		/**	The most slides a template makes, and the places the template leaves to the page: where it is drawn they stand as these, and are filled after the drawing	*/
		public const int SLIDES_MAX = 20;
		private const string NAME = '&#91;&#91;crm-name&#93;&#93;';
		private const string CONTACT = '&#91;&#91;crm-contact&#93;&#93;';

		/**	The modes: the first sign-in of the account (the form keeps the time) and the look the member asked for (nothing is kept)	*/
		public const string FIRST = 'first';
		public const string REPEAT = 'repeat';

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
		 *	The template of the lightbox for the language the portal is read in, and the language it is written in: the English template where the portal is read in English and the project has that file (empty, it is the
		 *	answer: no lightbox - the native one is not read in its place), else the template of the project, which is written in the native language of the site
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The html of the template ('' where the project has none or it holds nothing) and the primary language subtag it is written in
		 */
		private static function chosen( array &$appData ): array {

			$english = str_starts_with( \Nino\Locales::getCurrentLocale( $appData ), 'en' ) === true;
			$files = $english === true ? [ self::TEMPLATE_EN => 'en', self::TEMPLATE => (string) strtok( \Nino\Locales::getNativeLocale( $appData ), '_' ) ] : [ self::TEMPLATE => (string) strtok( \Nino\Locales::getNativeLocale( $appData ), '_' ) ];

			foreach( $files as $file => $language ) {

				if( \Nino\Filesystem::fileExists( $appData, $file ) === false )
					continue;

				$html = \Nino\Filesystem::getFileContent( $appData, $file, '' );

				return [ is_string( $html ) === true && trim( $html ) !== '' ? $html : '', $language ];
			}

			return [ '', '' ];
		}

		/**
		 *	Whether the template makes a lightbox: it holds a slide, a section with something in it or a lead - not only notes, a title or empty sections
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function has( array &$appData ): bool {

			return self::parts( $appData, self::chosen( $appData )[0], '' )['slides'] !== [];
		}

		/**
		 *	Whether the lightbox is drawn for the member of this request, and in which mode
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										FIRST, REPEAT or '' for none (the owner switched it off, a visitor, a member of no client, an account that has been welcomed or was there before). The template is not read here: the cheap questions come first
		 */
		public static function mode( array &$appData ): string {

			if( self::on( $appData ) === false )
				return '';

			$who = Accounts::actor( $appData );

			// A client that has a step of the gate to take is not greeted over it: the form of the lightbox is turned away until the privacy text is confirmed, so it would keep nothing, and the step is what the client came for
			if( $who === null || Gate::pending( $appData, $who[0] ) !== '' )
				return '';

			if( Chrome::query( $appData, self::QUERY ) === '1' )
				return self::REPEAT;

			// A sign-in before this one is a mark: the account is no newcomer
			return Fresh::since( $appData ) === null && self::due( $appData, (string) $who[1]['id'] ) === true ? self::FIRST : '';
		}

		/**
		 *	The block of the page of the data that leads to the lightbox
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Markup; '' where the owner switched the lightbox off, or the template makes none
		 */
		public static function link( array &$appData ): string {

			if( self::on( $appData ) === false || self::has( $appData ) === false )
				return '';

			return View::draw( $appData, 'data-welcome', [ '[[href]]' => View::esc( View::address( $appData, Pages::HOME, '?'. self::QUERY. '=1' ) ) ] );
		}

		/**
		 *	The lightbox
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Markup; '' where mode() says none or the template holds neither a title nor a slide
		 */
		public static function dialog( array &$appData ): string {

			$mode = self::mode( $appData );

			if( $mode === '' )
				return '';

			$who = Accounts::actor( $appData );
			[ $html, $language ] = self::chosen( $appData );
			$parts = self::parts( $appData, $html, $who === null ? '' : Greeting::name( $who[1] ) );

			if( $parts['slides'] === [] )
				return '';

			$total = count( $parts['slides'] );
			$slides = '';
			$dots = '';

			foreach( $parts['slides'] as $at => $slide ) {
				$slides .= View::draw( $appData, 'welcome-slide', [ '[[n]]' => (string) ( $at + 1 ), '[[slide]]' => $slide ] );
				$dots .= View::draw( $appData, 'welcome-dot', [ '[[n]]' => (string) ( $at + 1 ), '[[label]]' => View::text( $appData, '/feature/crm-portal/welcome/dot', [ '{number}' => (string) ( $at + 1 ), '{total}' => (string) $total ] ), '[[current]]' => $at === 0 ? 'true' : 'false' ] );
			}

			// The page the buttons go back to: the page the lightbox stands on, without the query that asked for it (a part of the query a page says once is none of the page: Message::TRANSIENT)
			$page = Gate::onward( $appData, Chrome::currentPath( $appData ) );
			$back = View::esc( $page === '' ? View::address( $appData, Pages::HOME ) : Host::href( $appData, $page ) );
			$keep = $mode === self::FIRST;

			return View::draw( $appData, 'welcome', [
				'[[mode]]'	=> $mode,
				'[[lang]]'	=> $language !== '' && preg_match( '/^[a-z]{2,3}$/D', $language ) === 1 && str_starts_with( \Nino\Locales::getCurrentLocale( $appData ), $language ) === false ? ' lang="'. $language. '"' : '',
				'[[title]]'	=> $parts['title'],
				'[[slides]]'	=> $slides,
				'[[dots]]'	=> $total > 1 ? $dots : '',
				'[[count]]'	=> (string) $total,
				'[[skip]]'	=> View::draw( $appData, $keep === true ? 'welcome-skip-keep' : 'welcome-skip-back', [ '[[back]]' => $back ] ),
				'[[done]]'	=> View::draw( $appData, $keep === true ? 'welcome-done-keep' : 'welcome-done-back', [ '[[back]]' => $back ] ),
				'[[form]]'	=> $keep === true ? View::draw( $appData, 'welcome-form', [ '[[action]]' => View::esc( Host::href( $appData, self::ROUTE ) ), '[[page]]' => View::esc( $page ) ] ) : '',
			] );
		}

		/**
		 *	The title and the slides of a template
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$html					The template
		 *	@param		string		$name					The name of the account as Greeting::name() has it; '' for none
		 *
		 *	@return 	array											title (markup; the word of the portal where the template has no h2) and slides (a list of markup, at most SLIDES_MAX)
		 */
		public static function parts( array &$appData, string $html, string $name ): array {

			if( trim( $html ) === '' )
				return [ 'title' => '', 'slides' => [] ];

			// A comment is the owner's note to himself, one that is not closed runs to the end; a name that is left out takes the space before it
			$html = (string) preg_replace( '/<!--.*?(?:-->|$)/s', '', $html );

			if( $name === '' )
				$html = (string) preg_replace( '/[ \t]*\[\[name\]\]/', '', $html );

			// The template is drawn once, as every template of the project is: what it holds of its own - the fills of the site, shortcodes - is the page's. The name of the account is no part of what is drawn: its place is
			// a mark that no reading takes for anything, and it is filled in after
			$html = \Nino\Html::renderSource( $appData, strtr( $html, [ '[[name]]' => self::NAME, '[[contact]]' => self::CONTACT, '{owner}' => View::esc( \Nino\Modules\Crm::siteName( $appData ) ) ] ), \Nino\Html::context( $appData ) );
			$fill = [ self::NAME => View::esc( $name ), self::CONTACT => self::contact( $appData ) ];

			$hasTitle = preg_match( '~<h2\b[^>]*>(.*?)</h2>~is', $html, $found, PREG_OFFSET_CAPTURE ) === 1;
			$title = $hasTitle === true ? trim( $found[1][0] ) : '';
			$rest = $hasTitle === true ? substr( $html, $found[0][1] + strlen( $found[0][0] ) ) : $html;
			$count = preg_match_all( '~<section\b[^>]*>(.*?)</section>~is', $rest, $sections, PREG_OFFSET_CAPTURE );
			$lead = trim( $count > 0 ? substr( $rest, 0, $sections[0][0][1] ) : $rest );
			$slides = $count > 0 ? array_slice( array_map( static fn( array $section ): string => trim( $section[0] ), $sections[1] ), 0, self::SLIDES_MAX ) : [];

			if( $lead !== '' )
				$slides[0] = trim( $lead. "\n". ( $slides[0] ?? '' ) );

			return [ 'title' => $title === '' ? View::text( $appData, '/feature/crm-portal/welcome/title' ) : strtr( $title, $fill ), 'slides' => array_values( array_map( static fn( string $slide ): string => strtr( $slide, $fill ), array_filter( $slides, static fn( string $slide ): bool => $slide !== '' ) ) ) ];
		}

		/**
		 *	The sentence that gives the address of the owner, for the place [[contact]]
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Markup; '' where the site has no address
		 */
		private static function contact( array &$appData ): string {

			$mail = Chrome::contactMail( $appData );

			if( $mail === '' )
				return '';

			$parts = explode( '{mail}', html_entity_decode( (string) \Nino\Html::resolveTextfill( $appData, '/feature/crm-portal/welcome/contact' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 2 );
			$link = View::draw( $appData, 'welcome-mail', [ '[[address]]' => View::esc( $mail ) ] );

			return View::esc( $parts[0] ). ( count( $parts ) === 2 ? $link. View::esc( $parts[1] ) : '' );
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

		/**
		 *	The answer of the form where a lock stops what follows the write of the time: the redirect to the page the member came from, as callbackWelcomed() answers it, and the time is written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function kept( array &$appData, array &$request ): void {

			$onward = Gate::onward( $appData, $_POST['page'] ?? null );

			Gate::redirect( $appData, $request, $onward === '' ? Pages::base( $appData ) : $onward );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	View		The one that draws a part of the portal: a template of the project below /templates/portal/, read through the filesystem, and filled in ONE pass. What a template holds is read once and nothing that is put in
	 *							is read again (the kernel reads nothing twice), so a value that is typed - a name, a message, a text of the owner - stands in the page as the characters it is and never as a shortcode or a text.
	 *							The places of a template:
	 *							[[/feature/crm-portal/<part>/<name>]]		a text of the package, resolved and escaped; {owner} in it is the name of the site
	 *							[[icon:<name>]]													an icon of Icons, decorative
	 *							[[csrf]]																the hidden field of the token of the session
	 *							[[call:<name>]]													what a real call of the kernel draws (a navigation, the language picker): the source is given with the call, drawn with
	 *																								\Nino\Html::renderSource() on its own - never with a value of a visitor in it
	 *							[[<name>]]															a token the caller gives, html that is escaped already (esc() writes a [ as &#91;, so that nothing that is read
	 *																								later takes a value of a visitor for a call)
	 *							A template that is not in the project is no part: it is drawn as nothing.
	 *
	 *							What a package that draws a part itself may ask of the class: draw(), text(), esc(), note(), icon() (an icon of the portal or of a package), address() (the address of a page of the portal) and noted() (whether
	 *							another note than the one it names is on the page, so that two notes do not stand one over the other).
	 *
	 *	@package						Dape/Nino
	 */
	class View {

		/**	Where the parts of the portal are, as files of the project	*/
		public const string DIRECTORY = '/templates/portal';

		/**	What the notes of the request that told their key are: the key of each	*/
		private const string NOTED = './crm/portal/noted';

		/**
		 *	A value of a visitor or of the owner, made safe for a place in html: the characters of html are written as entities, and so is the bracket that opens a shortcode or a text
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string
		 */
		public static function esc( string $value ): string {

			return strtr( htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), [ '[' => '&#91;' ] );
		}

		/**
		 *	A text of the package as the characters it is: resolved in the language of the request, with its places filled in ONE pass - {owner} the name of the site and what $places says ('{count}' => '3') - not escaped, for a
		 *	place that escapes it itself (a row of a card, an attribute). What is put in is read by nobody
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					/feature/<key>/<part>/<name>
		 *	@param		array 		$places				'{count}' => the text it takes
		 *
		 *	@return 	string										'' for a text the project does not have
		 */
		public static function plain( array &$appData, string $key, array $places = [] ): string {

			$text = (string) \Nino\Html::resolveTextfill( $appData, $key );

			return str_contains( $text, '{' ) === true ? strtr( $text, [ '{owner}' => \Nino\Modules\Crm::siteName( $appData ) ] + $places ) : $text;
		}

		/**
		 *	A text of the package, as the page shows it: resolved in the language of the request, its places filled in one pass, escaped
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					/feature/<key>/<part>/<name>
		 *	@param		array 		$places				As plain() has it
		 *
		 *	@return 	string										Escaped; '' for a text the project does not have
		 */
		public static function text( array &$appData, string $key, array $places = [] ): string {

			return self::esc( self::plain( $appData, $key, $places ) );
		}

		/**
		 *	Draw a part
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name					The part, a slug: the file /templates/portal/<name>.tpl of the project
		 *	@param		array 		$tokens				'[[name]]' => html that is escaped already
		 *	@param		array 		$calls				name => the source of a call of the kernel, which [[call:<name>]] draws
		 *	@param		string		$directory		Another place the parts are, a virtual path
		 *
		 *	@return 	string
		 */
		public static function draw( array &$appData, string $name, array $tokens = [], array $calls = [], string $directory = self::DIRECTORY ): string {

			$source = \Nino\Feature::template( $appData, $directory, $name );

			if( $source === '' )
				return '';

			$map = [];

			// The texts of the package and of the packages that entered a root of words
			preg_match_all( '~\[\[(/feature/[a-z0-9-]+/[a-z0-9-]+/[a-z0-9-]+)\]\]~', $source, $found );

			foreach( array_unique( $found[1] ) as $key )
				if( str_starts_with( $key, '/feature/'. \Nino\Modules\CrmPortal::KEY. '/' ) === true || Slots::rooted( $appData, $key ) === true )
					$map['[['. $key. ']]'] = self::text( $appData, $key );

			preg_match_all( '~\[\[icon:([a-z0-9-]+)\]\]~', $source, $found );

			foreach( array_unique( $found[1] ) as $icon )
				$map['[[icon:'. $icon. ']]'] = Icons::of( $appData, $icon );

			if( str_contains( $source, '[[csrf]]' ) === true )
				$map['[[csrf]]'] = self::draw( $appData, 'csrf', [ '[[token]]' => self::esc( \Nino\Csrf::getToken( $appData ) ) ] );

			preg_match_all( '~\[\[call:([a-z0-9-]+)\]\]~', $source, $found );

			foreach( array_unique( $found[1] ) as $call )
				$map['[[call:'. $call. ']]'] = isset( $calls[$call] ) === true ? \Nino\Html::renderSource( $appData, (string) $calls[$call], \Nino\Html::context( $appData ) ) : '';

			// The tokens of the caller last: a place of the template that a token names is the caller's
			return strtr( $source, $map + $tokens );
		}

		/**
		 *	An icon of the portal or of a package as inline SVG
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		string		$label				What the icon says; '' for a decoration
		 *
		 *	@return 	string										'' for a name that is no icon
		 */
		public static function icon( array &$appData, string $name, string $label = '' ): string {

			return Icons::of( $appData, $name, $label );
		}

		/**
		 *	The address of a page of the portal, as a link on this request writes it: below the directory of the project, or the path of the host of the portal
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uri					The Element-URI of the page, /portal or below
		 *	@param		string		$query				The query and the place, with their ? and #
		 *
		 *	@return 	string										Not escaped; '' where the project has no route for the page
		 */
		public static function address( array &$appData, string $uri, string $query = '' ): string {

			$path = Pages::address( $appData, $uri );

			return $path === '' ? '' : Host::href( $appData, $path. $query );
		}

		/**
		 *	Whether a note other than the one the key names is on the page: a package asks before it draws one of its own, so that two notes do not stand one over the other
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$except				The key of the note that asks; '' for any
		 *
		 *	@return 	bool
		 */
		public static function noted( array &$appData, string $except = '' ): bool {

			return array_diff( array_keys( (array) ( $appData[self::NOTED] ?? [] ) ), [ $except ] ) !== [];
		}

		/**
		 *	A note: a line of words with an icon in a tone
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$tone					info, success, warning, error or muted
		 *	@param		string		$icon					A name of Icons
		 *	@param		string		$text					Escaped
		 *	@param		string		$classes			Classes of the place the note stands in
		 *	@param		string		$key					The name the note is told by to noted(); '' for a note nobody asks about
		 *
		 *	@return 	string
		 */
		public static function note( array &$appData, string $tone, string $icon, string $text, string $classes = '', string $key = '' ): string {

			if( $key !== '' )
				$appData[self::NOTED][$key] = true;

			return self::draw( $appData, 'note', [
				'[[classes]]'	=> self::esc( $classes ),
				'[[tone]]'		=> self::esc( $tone ),
				'[[role]]'		=> $tone === 'error' ? 'alert' : 'status',
				'[[icon]]'		=> Icons::of( $appData, $icon ),
				'[[text]]'		=> $text,
			] );
		}
	}
}

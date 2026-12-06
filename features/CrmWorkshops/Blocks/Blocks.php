<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Blocks	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {

	use Nino\Modules\CrmPortal\View;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Blocks						The parts of the public page of an event, as shortcodes the page template of the project places: [crm-workshops-head] (the banner and the title), [crm-workshops-facts] (when, where, what
	 *										it costs, the seats, the last days), [crm-workshops-text] (the description and the terms of the event) and [crm-workshops-action] (what a visitor can do here: the form of the first step,
	 *										the form of the second, the state of a sign-up and its cancellation, the sentence why nothing can be done). They read what the request is about from Signup::VIEW and draw nothing on a request
	 *										that is none of the feature's.
	 *										Their markup is the project's: every block is a template below /templates/crm-workshops (block-*.tpl), drawn by View::draw() of the portal, which puts the words of the package into it
	 *										(/feature/crm-workshops/...) and the values the block hands it. Nothing a block gives back is read a second time by the kernel, so a word is resolved here and a value that is the text of a person is
	 *										escaped where it is put in - the title, the description, the terms, the place, a name typed in a field, an error - and a bracket is written as an entity. A block whose template is missing
	 *										draws nothing.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Blocks {

		/**	Where the parts are, as files of the project	*/
		public const string DIRECTORY = '/templates/crm-workshops';

		// The shortcodes and the methods that draw them
		private const array SHORTCODES = [
			'crm-workshops-head'   => 'head',
			'crm-workshops-facts'  => 'facts',
			'crm-workshops-text'   => 'text',
			'crm-workshops-action' => 'action',
		];

		// The fields of the second step in the order of the form, and the autocomplete value of each
		private const array FIELDS = [
			'name'    => 'name',
			'company' => 'organization',
			'street'  => 'street-address',
			'zip'     => 'postal-code',
			'city'    => 'address-level2',
			'country' => 'country',
		];

		// The word of the line under a field for the code of the refusal
		private const array ERRORS = [ 'crm_workshops_field_missing' => 'missing', 'crm_workshops_text_long' => 'long' ];

		/**	The attributes of a field that was typed wrongly	*/
		private const string INVALID = ' aria-invalid="true" aria-describedby="workshops-[[name]]-error"[[focus]]';

		/**
		 *	Register the shortcodes
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			foreach( self::SHORTCODES as $name => $method )
				\Nino\Feature::shortcode( $appData, $name, static fn( array &$appData, array $args ): string => self::draw( $appData, $method ), false );
		}

		/**
		 *	One block, for the request that is being answered
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$method				head, facts, text or action
		 *
		 *	@return 	string
		 */
		private static function draw( array &$appData, string $method ): string {

			$view = $appData[Signup::VIEW] ?? null;

			if( is_array( $view ) === false )
				return '';

			return match( $method ) {
				'head'   => self::head( $appData, $view ),
				'facts'  => self::facts( $appData, $view ),
				'text'   => self::text( $appData, $view ),
				default  => self::action( $appData, $view ),
			};
		}

		/**
		 *	[crm-workshops-head]: the banner with its alternative text and the title; a sentence-badge where the event is full, cancelled or closed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$view
		 *
		 *	@return 	string
		 */
		private static function head( array &$appData, array $view ): string {

			$event = $view['event'];
			$images = Banner::urls( $appData, (string) $event['image'] );
			$banner = '';

			if( $images !== [] ) {

				$srcset = [];

				foreach( $images as $width => $url )
					$srcset[] = (string) $url. ' '. (int) $width. 'w';

				$largest = (int) max( array_keys( $images ) );
				$banner = self::part( $appData, 'block-banner', [
					'[[src]]'    => View::esc( (string) end( $images ) ),
					'[[srcset]]' => View::esc( implode( ', ', $srcset ) ),
					'[[width]]'  => (string) $largest,
					'[[height]]' => (string) (int) round( $largest * Banner::SIZES[0][1] / Banner::SIZES[0][0] ),
					'[[alt]]'    => View::esc( (string) $event['image_alt'] ),
				] );
			}

			$badge = [ 'cancelled' => 'cancelled', 'closed' => 'closed', 'full' => 'full' ][$event['state']] ?? '';

			return self::part( $appData, 'block-head', [
				'[[banner]]' => $banner,
				'[[title]]'  => View::esc( (string) $event['title'] ),
				'[[badge]]'  => $badge === '' ? '' : self::part( $appData, 'block-badge', [ '[[state]]' => $badge, '[[text]]' => View::text( $appData, '/feature/crm-workshops/head/badge-'. $badge ) ] ),
			] );
		}

		/**
		 *	[crm-workshops-facts]: the list of what a visitor wants to know first - when, where, the price as the final price, the seats, the last day to sign up and to cancel
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$view
		 *
		 *	@return 	string
		 */
		private static function facts( array &$appData, array $view ): string {

			$event = $view['event'];
			$locale = \Nino\Locales::getCurrentLocale( $appData );
			$zone = (string) $event['timezone'];
			$rows = [];

			if( $event['starts_at'] !== null )
				$rows['date'] = View::esc( Display::range( $event, $locale ) ). ( $zone !== \Nino\Modules\CrmWorkshops::zone( $appData )->getName() ? ' '. self::part( $appData, 'block-aside', [ '[[role]]' => 'facts__zone', '[[text]]' => View::esc( $zone ) ] ) : '' );

			if( (string) $event['location'] !== '' )
				$rows['place'] = View::esc( (string) $event['location'] );

			$rows['price'] = (int) $event['price_cents'] === 0 ? View::text( $appData, '/feature/crm-workshops/facts/free' ) : View::esc( Display::price( (int) $event['price_cents'], $locale ) ). ' '. self::part( $appData, 'block-aside', [ '[[role]]' => 'facts__note', '[[text]]' => View::text( $appData, '/feature/crm-workshops/facts/final' ) ] );

			$counts = Registrations::counts( $appData, (int) $event['id'] );
			$free = Rules::free( $event['capacity'] === null ? null : (int) $event['capacity'], $counts['confirmed'] );

			// The places are told where a person can still sign up for one; an event nobody can sign up for has none to tell of
			if( Rules::closed( $event, \Nino\Modules\CrmWorkshops::clock( $appData ) ) === null ) {

				if( $free === null )
					$rows['seats'] = View::text( $appData, '/feature/crm-workshops/facts/seats-unlimited' );
				else if( $free > 0 )
					$rows['seats'] = View::text( $appData, '/feature/crm-workshops/facts/seats-'. ( $free === 1 ? 'one' : 'many' ), [ '{count}' => (string) $free ] );
				else
					$rows['seats'] = View::text( $appData, '/feature/crm-workshops/facts/seats-full' );
			}

			if( $event['signup_until'] !== null )
				$rows['signup'] = View::esc( Display::moment( (string) $event['signup_until'], $zone, $locale ) );

			if( $event['starts_at'] !== null )
				$rows['cancel'] = View::esc( Display::moment( (string) ( $event['cancel_until'] ?? $event['starts_at'] ), $zone, $locale ) );

			$list = '';

			foreach( $rows as $name => $value )
				$list .= self::part( $appData, 'block-fact', [ '[[label]]' => View::text( $appData, '/feature/crm-workshops/facts/'. $name ), '[[value]]' => $value, '[[name]]' => $name ] );

			return self::part( $appData, 'block-facts', [ '[[rows]]' => $list ] );
		}

		/**
		 *	[crm-workshops-text]: the description and the terms of the event, on the page of the event and nowhere else (the second step shows the terms beside the box that agrees to them)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$view
		 *
		 *	@return 	string
		 */
		private static function text( array &$appData, array $view ): string {

			if( $view['kind'] !== 'event' )
				return '';

			$parts = '';

			foreach( [ 'description', 'terms' ] as $field )
				if( (string) $view['event'][$field] !== '' )
					$parts .= self::part( $appData, 'block-text-part', [ '[[heading]]' => View::text( $appData, '/feature/crm-workshops/text/'. $field ), '[[body]]' => Display::paragraphs( (string) $view['event'][$field] ), '[[name]]' => $field ] );

			return $parts === '' ? '' : self::part( $appData, 'block-text', [ '[[parts]]' => $parts ] );
		}

		/**
		 *	[crm-workshops-action]: the part of the page that does something
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$view
		 *
		 *	@return 	string
		 */
		private static function action( array &$appData, array $view ): string {

			$event = $view['event'];

			switch( $view['kind'] ) {

				case 'invalid':
					return self::part( $appData, 'block-invalid', [ '[[back]]' => View::esc( Signup::path( $appData, $event ) ) ] );

				case 'join':
					return self::join( $appData, $view );

				case 'status':
					return self::status( $appData, $view );

				case 'closed':
					return self::note( $appData, 'state/'. $view['closed'], 'info', 'status' );
			}

			// The page of the event: the form of the first step, or why there is none
			$closed = Rules::closed( $event, \Nino\Modules\CrmWorkshops::clock( $appData ) );

			if( $closed !== null )
				return self::note( $appData, 'state/'. $closed, 'info', 'status' );

			if( ( $view['state'] ?? '' ) === 'sent' )
				return self::part( $appData, 'block-sent', [ '[[back]]' => View::esc( Signup::path( $appData, $event ) ) ] );

			return self::part( $appData, 'block-form', [
				'[[action]]' => View::esc( Signup::path( $appData, $event ). '/signup' ),
				'[[note]]'   => ( $view['expired'] ?? false ) === true ? self::note( $appData, 'form/expired', 'error', 'alert' ) : ( ( $view['state'] ?? '' ) === 'invalid' ? self::note( $appData, 'form/invalid', 'error', 'alert' ) : '' ),
			] );
		}

		/**
		 *	The second step: the seat that is waiting for the person, and the form that finishes the sign-up - the person's name cut short and the terms for a client, the fields of a
		 *	client (and the privacy policy where the client has not agreed to the text that stands), the fields of a client, the privacy policy and the terms for any other
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$view
		 *
		 *	@return 	string
		 */
		private static function join( array &$appData, array $view ): string {

			$event = $view['event'];
			$locale = \Nino\Locales::getCurrentLocale( $appData );
			$errors = (array) ( $view['errors'] ?? [] );
			$typed = (array) ( $view['typed'] ?? [] );
			$known = $view['known'] === true;
			$terms = (string) $event['terms'];
			$privacy = Signup::privacyFor( $appData, $view['client'] ?? null );
			$notes = '';

			if( ( $view['changed'] ?? false ) === true )
				$notes .= self::note( $appData, 'join/changed', 'warning', 'alert' );

			if( ( $view['expired'] ?? false ) === true )
				$notes .= self::note( $appData, 'form/expired', 'error', 'alert' );

			if( isset( $errors['client'] ) === true )
				$notes .= self::note( $appData, 'join/error-client', 'error', 'alert' );

			// The first control that is refused takes the focus when the page comes: the order is the order of the form
			$focus = '';

			foreach( array_merge( array_keys( self::FIELDS ), [ 'privacy', 'terms' ] ) as $name )
				if( $focus === '' && isset( $errors[$name] ) === true )
					$focus = $name;

			$fields = '';

			if( $known === false )
				foreach( self::FIELDS as $name => $autocomplete )
					$fields .= self::field( $appData, $name, $autocomplete, (string) ( $typed[$name] ?? '' ), (string) ( $errors[$name] ?? '' ), $locale, $focus === $name );

			$boxes = '';

			foreach( [ 'privacy' => $privacy, 'terms' => $terms ] as $name => $text )
				if( $text !== '' )
					$boxes .= self::part( $appData, 'block-agree', [
						'[[name]]'    => $name,
						'[[heading]]' => View::text( $appData, '/feature/crm-workshops/join/'. $name. '-heading' ),
						'[[summary]]' => View::text( $appData, '/feature/crm-workshops/join/'. $name. '-summary' ),
						'[[text]]'    => Display::paragraphs( $text ),
						'[[check]]'   => View::text( $appData, '/feature/crm-workshops/join/'. $name. '-check' ),
						'[[shown]]'   => View::esc( Rules::hash( $text ) ),
						'[[error]]'   => isset( $errors[$name] ) === true ? self::error( $appData, $name, 'join/error-'. $name ) : '',
						'[[invalid]]' => isset( $errors[$name] ) === true ? strtr( self::INVALID, [ '[[name]]' => $name, '[[focus]]' => $focus === $name ? ' autofocus' : '' ] ) : '',
					] );

			$waiting = $view['waiting'] === true;

			return self::part( $appData, $known === true ? 'block-join-known' : 'block-join-new', [
				'[[action]]' => View::esc( Signup::path( $appData, $event, (string) $view['token'] ) ),
				'[[notes]]'  => $notes,
				'[[seat]]'   => self::note( $appData, 'join/seat-'. ( $waiting === true ? 'waiting' : 'free' ), $waiting === true ? 'warning' : 'info', 'status' ),
				'[[lead]]'   => View::text( $appData, '/feature/crm-workshops/join/'. ( $known === true ? 'known' : 'new' ), [ '{name}' => (string) ( $view['client']['label'] ?? '' ) ] ),
				'[[fields]]' => $fields,
				'[[boxes]]'  => $boxes,
				'[[submit]]' => View::text( $appData, '/feature/crm-workshops/join/submit-'. ( $waiting === true ? 'waiting' : 'seat' ) ),
				'[[errors]]' => $errors === [] || isset( $errors['client'] ) === true && count( $errors ) === 1 ? '' : self::note( $appData, 'join/errors', 'error', 'alert' ),
			] );
		}

		/**
		 *	The state of a finished sign-up: confirmed, waiting or cancelled, what the link has just done (a note over it), and the cancellation - the button while the last day to cancel is
		 *	not past, the sentence when it is
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$view
		 *
		 *	@return 	string
		 */
		private static function status( array &$appData, array $view ): string {

			$event = $view['event'];
			$registration = $view['registration'];
			$locale = \Nino\Locales::getCurrentLocale( $appData );
			$note = ( $view['state'] ?? '' ) === 'done' ? self::note( $appData, 'status/done', 'success', 'status' ) : ( ( $view['state'] ?? '' ) === 'cancelled' ? self::note( $appData, 'status/cancelled-done', 'success', 'status' ) : '' );

			if( ( $view['expired'] ?? false ) === true )
				$note .= self::note( $appData, 'form/expired', 'error', 'alert' );

			$cancel = '';
			$by = (string) ( $event['cancel_until'] ?? $event['starts_at'] );
			$date = $by === '' ? '' : Display::moment( $by, (string) $event['timezone'], $locale );

			if( $view['cancel'] === true )
				$cancel = self::part( $appData, 'block-cancel', [
					'[[action]]' => View::esc( Signup::path( $appData, $event, (string) $view['token'] ) ),
					'[[text]]'   => View::text( $appData, '/feature/crm-workshops/cancel/text', [ '{date}' => $date ] ),
				] );
			else if( $view['late'] === true )
				$cancel = self::note( $appData, 'cancel/late', 'warning', 'status', [ '{date}' => $date ] );
			else if( $view['closed'] !== null && $registration['state'] !== 'cancelled' )
				$cancel = self::note( $appData, 'state/'. $view['closed'], 'info', 'status' );

			return self::part( $appData, 'block-status', [
				'[[state]]'   => View::esc( (string) $registration['state'] ),
				'[[heading]]' => View::text( $appData, '/feature/crm-workshops/status/'. $registration['state']. '-heading' ),
				'[[text]]'    => View::text( $appData, '/feature/crm-workshops/status/'. $registration['state']. '-text' ),
				'[[note]]'    => $note,
				'[[cancel]]'  => $cancel,
				'[[back]]'    => View::esc( Signup::path( $appData, $event ) ),
			] );
		}

		/**
		 *	One field of the form of a client: a text field, or the select of the countries
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		string		$autocomplete
		 *	@param		string		$value				What was typed
		 *	@param		string		$error				The code of the refusal, '' for none
		 *	@param		string		$locale
		 *	@param		bool			$focus
		 *
		 *	@return 	string
		 */
		private static function field( array &$appData, string $name, string $autocomplete, string $value, string $error, string $locale, bool $focus = false ): string {

			$options = '';

			if( $name === 'country' ) {

				$selected = $value !== '' ? $value : 'DE';

				foreach( \Nino\Modules\Crm\Clients::COUNTRIES as $code )
					$options .= self::part( $appData, 'block-option', [ '[[value]]' => View::esc( $code ), '[[selected]]' => $code === $selected ? ' selected' : '', '[[label]]' => View::esc( Display::country( $code, $locale ) ) ] );
			}

			return self::part( $appData, $name === 'country' ? 'block-select' : 'block-field', [
				'[[name]]'         => $name,
				'[[label]]'        => View::text( $appData, '/feature/crm-workshops/join/'. $name ),
				'[[value]]'        => View::esc( $value ),
				'[[options]]'      => $options,
				'[[autocomplete]]' => $autocomplete,
				'[[required]]'     => $name !== 'company' ? ' required' : '',
				'[[max]]'          => (string) ( Rules::PERSON_LIMITS[$name] ?? 120 ),
				'[[invalid]]'      => $error === '' ? '' : strtr( self::INVALID, [ '[[name]]' => $name, '[[focus]]' => $focus === true ? ' autofocus' : '' ] ),
				'[[error]]'        => $error === '' ? '' : self::error( $appData, $name, 'join/error-'. ( self::ERRORS[$error] ?? 'invalid' ) ),
			] );
		}

		/**
		 *	A sentence in a note
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The word, below /feature/crm-workshops/
		 *	@param		string		$tone					info, success, warning or error
		 *	@param		string		$role					status or alert
		 *	@param		array 		$places				'{date}' => the text it takes
		 *
		 *	@return 	string
		 */
		private static function note( array &$appData, string $key, string $tone, string $role, array $places = [] ): string {

			return self::part( $appData, 'block-note', [ '[[tone]]' => $tone, '[[role]]' => $role, '[[text]]' => View::text( $appData, '/feature/crm-workshops/'. $key, $places ) ] );
		}

		/**
		 *	The error line under a field
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$field
		 *	@param		string		$key
		 *
		 *	@return 	string
		 */
		private static function error( array &$appData, string $field, string $key ): string {

			return self::part( $appData, 'block-error', [ '[[name]]' => $field, '[[text]]' => View::text( $appData, '/feature/crm-workshops/'. $key ) ] );
		}

		/**
		 *	A part, the project's, with the words of the package and the tokens in it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		array 		$tokens				'[[name]]' => html that is escaped
		 *
		 *	@return 	string										'' where the project has no such part
		 */
		private static function part( array &$appData, string $name, array $tokens = [] ): string {

			return View::draw( $appData, $name, $tokens, [], self::DIRECTORY );
		}
	}
}

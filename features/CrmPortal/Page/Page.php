<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Format;

	/**
	 *	Page		The bodies of the two pages the first part of the portal has besides the frame: the data of the client and the privacy policy. They draw what the server of the package decides - the standing with the privacy text, the
	 *							consents the records hold, the language of the account - and what a form said after it was posted (the state in the query of the address); the forms post to the routes of the server.
	 *
	 *	@package						Dape/Nino
	 */
	class Page {

		/**
		 *	The member and the client of the request, or what the page says instead
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array|string							[ client, member ]; the html of the page for a visitor (the door) and for a member of no client (a note)
		 */
		private static function who( array &$appData ): array|string {

			$who = Accounts::actor( $appData );

			if( $who !== null )
				return $who;

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true && \Nino\Modules\Members::current( $appData ) !== null )
				return View::note( $appData, 'info', 'info', View::text( $appData, '/feature/crm-portal/data/none' ) );

			return Chrome::doDoor( $appData, [] );
		}

		/**
		 *	A date of a record as the page writes it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$at						As the record keeps it, UTC
		 *
		 *	@return 	string										Escaped, in the language the page is written in
		 */
		private static function day( array &$appData, string $at ): string {

			return View::esc( Format::day( substr( $at, 0, 10 ), \Nino\Locales::getCurrentLocale( $appData ) ) );
		}

		/**
		 *	The page to go on to, as the query names it: kept in the forms
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										Escaped
		 */
		private static function next( array &$appData ): string {

			return View::esc( Gate::onward( $appData, Chrome::query( $appData, 'next' ) ) );
		}

		/**
		 *	A card of the page: a title with its icon and what stands in it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The place on the page, '' for none
		 *	@param		string		$icon
		 *	@param		string		$title				A text key
		 *	@param		string		$body					Html
		 *	@param		string		$pill					Html
		 *
		 *	@return 	string
		 */
		private static function card( array &$appData, string $id, string $icon, string $title, string $body, string $pill = '' ): string {

			return View::draw( $appData, 'card', [
				'[[classes]]'	=> 'crm-data__'. ( $id === '' ? 'block' : ( str_starts_with( $id, 'crm-' ) === true ? substr( $id, 4 ) : $id ) ),
				'[[id]]'			=> $id === '' ? '' : ' id="'. View::esc( $id ). '"',
				'[[heading]]'	=> 'crm-heading-'. ( $id === '' ? 'block' : $id ),
				'[[icon]]'		=> Icons::svg( $icon ),
				'[[title]]'		=> View::text( $appData, $title ),
				'[[pill]]'		=> $pill,
				'[[body]]'		=> $body,
			] );
		}

		/**
		 *	[crm-portal-data]: the page of the data of the client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doData( array &$appData, array $args ): string {

			$who = self::who( $appData );

			if( is_string( $who ) === true )
				return $who;

			[ $client, $member ] = $who;

			$state = Chrome::query( $appData, 'state' );
			$field = Chrome::query( $appData, 'field' );
			$why = Chrome::query( $appData, 'why' );
			$login = Chrome::query( $appData, 'login' );
			$next = self::next( $appData );
			$kept = Profile::kept( $appData );
			// What was typed in a form that was refused is put back for the page that says so (?state=invalid for a field of the form, or expired) and for no other: a page that is not that state shows what is stored, so that nobody takes what was not saved for saved
			$typedForm = ( $state === 'invalid' && $field !== 'login' ) || ( $state === 'expired' && in_array( $login, [ 'change', 'code' ], true ) === false );
			$form = $typedForm === true && is_array( $kept['form'] ?? null ) === true ? $kept['form'] : [];
			$pending = Gate::pending( $appData, $client );

			$fields = '';

			foreach( Profile::FIELDS as $name => $spec ) {

				$value = is_string( $form[$name] ?? null ) === true ? (string) $form[$name] : (string) ( $client[$name] ?? '' );
				$invalid = $state === 'invalid' && $field === $name;
				$id = str_replace( '_', '-', $name );
				$required = $spec['required'] === true ? ' required aria-required="true"' : '';
				$described = $invalid === true ? ' aria-invalid="true" aria-describedby="crm-data-'. $id. '-error"' : '';

				if( $spec['type'] === 'select' ) {

					$options = View::draw( $appData, 'option', [ '[[value]]' => '', '[[selected]]' => '', '[[name]]' => '' ] );
					$locale = \Nino\Locales::getCurrentLocale( $appData );

					foreach( Clients::COUNTRIES as $code )
						$options .= View::draw( $appData, 'option', [ '[[value]]' => View::esc( $code ), '[[selected]]' => $value === $code ? ' selected' : '', '[[name]]' => View::esc( Format::country( $code, $locale ) ) ] );

					$input = View::draw( $appData, 'data-select', [ '[[name]]' => $id, '[[field]]' => View::esc( $name ), '[[autocomplete]]' => View::esc( $spec['autocomplete'] ), '[[described]]' => $described. $required, '[[options]]' => $options ] );
				}
				else
					$input = View::draw( $appData, 'data-input', [ '[[name]]' => $id, '[[field]]' => View::esc( $name ), '[[type]]' => View::esc( $spec['type'] ), '[[value]]' => View::esc( $value ), '[[max]]' => (string) Clients::FIELDS[$name], '[[autocomplete]]' => View::esc( $spec['autocomplete'] ), '[[described]]' => $described. $required ] );

				$sentence = in_array( $why, [ 'required', 'name', 'long', 'format' ], true ) === true ? $why : 'format';

				$fields .= View::draw( $appData, 'data-field', [
					'[[name]]'		=> $id,
					'[[wide]]'		=> $spec['wide'] === true ? ' crm-field--wide' : '',
					'[[invalid]]'	=> $invalid === true ? ' crm-field--invalid' : '',
					'[[label]]'		=> View::text( $appData, '/feature/crm-portal/data/field-'. $id ),
					'[[star]]'		=> $spec['required'] === true ? View::draw( $appData, 'star' ) : '',
					'[[input]]'		=> $input,
					'[[error]]'		=> $invalid === true ? View::draw( $appData, 'data-error', [ '[[name]]' => $id, '[[sentence]]' => View::text( $appData, '/feature/crm-portal/data/why-'. $sentence ) ] ) : '',
				] );
			}

			$note = '';

			if( $state === 'saved' )
				$note = View::note( $appData, 'success', 'circle-check', View::text( $appData, '/feature/crm-portal/data/state-saved' ), 'crm-data__state' );
			else if( $state === 'expired' && in_array( $login, [ 'change', 'code' ], true ) === false )
				$note = View::note( $appData, 'warning', 'triangle-alert', View::text( $appData, '/feature/crm-portal/data/state-expired' ), 'crm-data__state' );
			else if( $state === 'invalid' && $field !== 'login' && isset( Profile::FIELDS[$field] ) === true )
				$note = View::note( $appData, 'error', 'circle-alert', View::text( $appData, '/feature/crm-portal/data/state-invalid' ). ' '. View::draw( $appData, 'strong', [ '[[text]]' => View::text( $appData, '/feature/crm-portal/data/field-'. str_replace( '_', '-', $field ) ) ] ), 'crm-data__state' );

			$gate = $pending === Gate::DATA ? View::note( $appData, 'warning', 'info', View::text( $appData, '/feature/crm-portal/gate/data' ), 'crm-data__gate' ) : '';
			$email = (string) ( $client['email'] ?? '' );
			$also = $email !== '' && mb_strtolower( $email, 'UTF-8' ) !== mb_strtolower( (string) ( $member['email'] ?? '' ), 'UTF-8' ) ? View::draw( $appData, 'data-also', [ '[[address]]' => View::esc( $email ) ] ) : '';

			$blocks = self::login( $appData, $member, $state, $field, $login, ( ( $state === 'invalid' && $field === 'login' ) || ( $state === 'expired' && $login === 'change' ) ) ? (string) ( $kept['email'] ?? '' ) : '', $next ). self::standing( $appData, $client ). self::consents( $appData, $client ). self::language( $appData, $member, $next ). self::legal( $appData ). Welcome::link( $appData );

			// Where the owner wants the report of a problem on the page of the data (the mode data) the page has the button and the form; the mode nav has them in the bar
			if( Problem::mode( $appData ) === 'data' )
				$blocks .= self::card( $appData, 'problem', 'triangle-alert', '/feature/crm-portal/problem/title', View::draw( $appData, 'problem-button' ). Chrome::dialog( $appData ) );

			foreach( Slots::list( $appData, 'block' ) as $entry ) {

				if( $entry['page'] !== 'my-data' )
					continue;

				try {
					$blocks .= (string) call_user_func_array( $entry['content'], [ &$appData, $client, $member ] );
				}
				catch( \Throwable $e ) {

					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'CrmPortal: a block of the page of the data ('. $entry['key']. ') could not be drawn ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
				}
			}

			return View::draw( $appData, 'data', [
				'[[gate]]'		=> $gate,
				'[[action]]'	=> View::esc( Host::href( $appData, Profile::ROUTE ) ),
				'[[state]]'		=> $note,
				'[[next]]'		=> $next,
				'[[fields]]'	=> $fields,
				'[[also]]'		=> $also,
				'[[blocks]]'	=> $blocks,
			] );
		}

		/**
		 *	The card of the sign-in address: the address, the way to change it in two steps, the sign-out of every other device
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		string		$state
		 *	@param		string		$field
		 *	@param		string		$step					'', change or code
		 *	@param		string		$typed				The address that was typed when the form was refused
		 *	@param		string		$next					Escaped
		 *
		 *	@return 	string
		 */
		private static function login( array &$appData, array $member, string $state, string $field, string $step, string $typed, string $next ): string {

			$address = View::esc( (string) ( $member['email'] ?? '' ) );
			$data = Pages::address( $appData, Pages::DATA );
			$invalid = $state === 'invalid' && $field === 'login';

			$tones = [ 'login-changed' => [ 'success', 'circle-check' ], 'devices' => [ 'success', 'circle-check' ], 'devices-failed' => [ 'error', 'circle-alert' ], 'same' => [ 'info', 'info' ], 'limit' => [ 'warning', 'triangle-alert' ], 'gone' => [ 'warning', 'triangle-alert' ], 'wrong' => [ 'error', 'circle-alert' ], 'expired' => [ 'warning', 'triangle-alert' ] ];
			$note = '';

			if( isset( $tones[$state] ) === true && ( $state !== 'expired' || in_array( $step, [ 'change', 'code' ], true ) === true ) )
				$note = View::note( $appData, $tones[$state][0], $tones[$state][1], View::text( $appData, '/feature/crm-portal/data/state-'. $state ), 'crm-login__state' );

			if( $invalid === true )
				$note = View::note( $appData, 'error', 'circle-alert', View::text( $appData, '/feature/crm-portal/data/why-format' ), 'crm-login__state' );

			// The address a code is on its way to is the one Members holds as the change that is under way for this account - never what the request says. Where there is none (the code was spent, the session is new, the link is old) the page is the first step with
			// the sentence that says the change is gone
			$under = $step === 'code' ? \Nino\Modules\Members::changePending( $appData, $member ) : null;

			if( $step === 'code' && $under === null ) {
				$step = 'change';
				$state = 'gone';
				$note = View::note( $appData, $tones['gone'][0], $tones['gone'][1], View::text( $appData, '/feature/crm-portal/data/state-gone' ), 'crm-login__state' );
			}

			if( $step === 'code' )
				$stepHtml = View::draw( $appData, 'login-code', [ '[[action]]' => View::esc( Host::href( $appData, Profile::ROUTE_CODE ) ), '[[next]]' => $next, '[[address]]' => View::esc( (string) $under ), '[[invalid]]' => $state === 'wrong' ? ' crm-field--invalid' : '', '[[cancel]]' => View::esc( Host::href( $appData, $data ) ) ] );
			else
				$stepHtml = View::draw( $appData, 'login-change', [ '[[open]]' => $step === 'change' || $invalid === true ? ' open' : '', '[[action]]' => View::esc( Host::href( $appData, Profile::ROUTE_LOGIN ) ), '[[next]]' => $next, '[[invalid]]' => $invalid === true ? ' crm-field--invalid' : '', '[[typed]]' => View::esc( $typed ) ] );

			$body = View::draw( $appData, 'login', [ '[[address]]' => $address, '[[state]]' => $note, '[[step]]' => $stepHtml, '[[devices]]' => View::esc( Host::href( $appData, Profile::ROUTE_DEVICES ) ), '[[next]]' => $next ] );

			return self::card( $appData, 'login', 'mail', '/feature/crm-portal/data/login-title', $body );
		}

		/**
		 *	The card of the privacy policy on the page of the data: where the client stands with it, and the way to the page
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		private static function standing( array &$appData, array $client ): string {

			$standing = Privacy::standing( $appData, (int) $client['id'] );
			$path = Pages::address( $appData, Pages::PRIVACY );

			if( $standing['asked'] === false || $path === '' )
				return self::card( $appData, 'privacy', 'shield-check', '/feature/crm-portal/data/privacy-title', View::note( $appData, 'muted', 'info', View::text( $appData, '/feature/crm-portal/data/privacy-none' ) ) );

			$agreed = $standing['agreed'] === true;
			$text = $agreed === true ? View::text( $appData, '/feature/crm-portal/privacy/agreed-on' ). ' '. self::day( $appData, (string) $standing['at'] ). ' '. View::text( $appData, '/feature/crm-portal/privacy/agreed-by' ). ' '. View::esc( (string) $standing['member_name'] ). '.' : View::text( $appData, '/feature/crm-portal/privacy/open' );

			return self::card( $appData, 'privacy', 'shield-check', '/feature/crm-portal/data/privacy-title', View::draw( $appData, 'data-privacy', [
				'[[standing]]'	=> $text,
				'[[href]]'			=> View::esc( Host::href( $appData, $path ) ),
				'[[link]]'			=> View::text( $appData, '/feature/crm-portal/data/privacy-'. ( $agreed === true ? 'view' : 'link' ) ),
				'[[icon]]'			=> Icons::svg( 'arrow-right' ),
			] ), View::draw( $appData, 'pill', [ '[[tone]]' => $agreed === true ? 'success' : 'warning', '[[text]]' => View::text( $appData, '/feature/crm-portal/data/privacy-'. ( $agreed === true ? 'agreed' : 'open' ) ) ] ) );
		}

		/**
		 *	The card of the consents: each with what it was given for and when, and the way to take it back
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		private static function consents( array &$appData, array $client ): string {

			$consents = Consent::of( $appData, (int) $client['id'] );

			if( $consents === [] )
				return '';

			$rows = '';

			foreach( $consents as $consent ) {

				$revoked = $consent['revoked'];
				$purpose = in_array( $consent['purpose'], Consent::PURPOSES, true ) === true ? (string) $consent['purpose'] : '';

				$after = $revoked === null
					? View::draw( $appData, 'consent-form', [ '[[action]]' => View::esc( Host::href( $appData, Consent::ROUTE ) ), '[[id]]' => (string) (int) $consent['id'] ] )
					: View::draw( $appData, 'consent-revoked', [ '[[iso]]' => View::esc( (string) $revoked['at'] ), '[[date]]' => self::day( $appData, (string) $revoked['at'] ), '[[name]]' => View::esc( (string) $revoked['member_name'] ) ] );

				$rows .= View::draw( $appData, 'consent-row', [
					'[[id]]'					=> (string) (int) $consent['id'],
					'[[purpose]]'			=> View::esc( $purpose ),
					'[[state]]'				=> $revoked === null ? 'holds' : 'revoked',
					'[[purpose-text]]'	=> $purpose === '' ? '' : View::text( $appData, '/feature/crm-portal/consent/purpose-'. $purpose ),
					'[[iso]]'					=> View::esc( (string) $consent['at'] ),
					'[[date]]'				=> self::day( $appData, (string) $consent['at'] ),
					'[[name]]'				=> View::esc( (string) $consent['member_name'] ),
					'[[sentence]]'		=> View::esc( (string) ( $consent['shown'] ?? '' ) ),
					'[[after]]'				=> $after,
				] );
			}

			$state = Chrome::query( $appData, 'consent' ) === '1' ? Chrome::query( $appData, 'state' ) : '';
			$note = '';

			if( in_array( $state, Consent::STATES, true ) === true )
				$note = View::note( $appData, in_array( $state, [ 'revoked', 'nomail' ], true ) === true ? 'success' : 'warning', in_array( $state, [ 'revoked', 'nomail' ], true ) === true ? 'circle-check' : 'triangle-alert', View::text( $appData, '/feature/crm-portal/consent/state-'. $state ), 'crm-consent__state' );

			return self::card( $appData, Consent::ANCHOR, 'shield-check', '/feature/crm-portal/consent/title', View::draw( $appData, 'consents', [ '[[state]]' => $note, '[[rows]]' => $rows ] ) );
		}

		/**
		 *	The card of the links of the law of the site: the navigation 'legal' of the kernel, in tabs of their own
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string										'' where the kernel has no navigation
		 */
		private static function legal( array &$appData ): string {

			return Chrome::drawn( $appData, 'navigation' ) === true ? View::draw( $appData, 'data-legal', [], [ 'legal' => '[navigation nav="legal" id="crm-data-legal" callback="/crm/portal/legal"][/navigation]' ] ) : '';
		}

		/**
		 *	The card of the language of the account
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		string		$next					Escaped
		 *
		 *	@return 	string
		 */
		private static function language( array &$appData, array $member, string $next ): string {

			$chosen = Language::of( $appData, (string) $member['id'] );
			$chosen = $chosen === '' ? \Nino\Locales::getCurrentLocale( $appData ) : $chosen;
			$options = '';

			foreach( \Nino\Locales::getAvailableLocales( $appData ) as $locale ) {

				// The language written in itself, where the intl extension is there; its id where it is not
				$name = class_exists( \Locale::class ) === true ? (string) \Locale::getDisplayName( (string) $locale, (string) $locale ) : '';
				$options .= View::draw( $appData, 'option', [ '[[value]]' => View::esc( (string) $locale ), '[[selected]]' => (string) $locale === $chosen ? ' selected' : '', '[[name]]' => View::esc( $name === '' ? (string) $locale : $name ) ] );
			}

			$state = Chrome::query( $appData, 'language' );
			$note = $state === 'saved' ? View::note( $appData, 'success', 'circle-check', View::text( $appData, '/feature/crm-portal/language/state-saved' ), 'crm-language__state' ) : ( $state === 'expired' ? View::note( $appData, 'warning', 'triangle-alert', View::text( $appData, '/feature/crm-portal/language/state-expired' ), 'crm-language__state' ) : '' );

			return self::card( $appData, 'crm-language', 'globe', '/feature/crm-portal/language/title', View::draw( $appData, 'language', [ '[[state]]' => $note, '[[action]]' => View::esc( Host::href( $appData, Language::ROUTE ) ), '[[next]]' => $next, '[[options]]' => $options ] ) );
		}

		/**
		 *	[crm-portal-privacy]: the page of the privacy policy
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doPrivacy( array &$appData, array $args ): string {

			$who = self::who( $appData );

			if( is_string( $who ) === true )
				return $who;

			[ $client ] = $who;

			$text = Privacy::text( $appData );
			$standing = Privacy::standing( $appData, (int) $client['id'] );
			$state = Chrome::query( $appData, 'state' );
			$note = '';

			if( in_array( $state, Privacy::STATES, true ) === true )
				$note = View::note( $appData, $state === 'agreed' ? 'success' : 'warning', $state === 'agreed' ? 'circle-check' : 'triangle-alert', View::text( $appData, '/feature/crm-portal/privacy/state-'. $state ), 'crm-privacy__state' );

			if( $text === '' )
				return View::draw( $appData, 'privacy', [ '[[state]]' => $note, '[[text]]' => View::text( $appData, '/feature/crm-portal/privacy/empty' ), '[[box]]' => '' ] );

			if( $standing['agreed'] === true ) {

				$line = View::text( $appData, '/feature/crm-portal/privacy/agreed-on' ). ' '. self::day( $appData, (string) $standing['at'] ). ' '. View::text( $appData, '/feature/crm-portal/privacy/agreed-by' ). ' '. View::esc( (string) $standing['member_name'] ). '.';
				$block = View::draw( $appData, 'privacy-standing', [ '[[kind]]' => 'agreed', '[[icon]]' => Icons::svg( 'circle-check' ), '[[text]]' => $line ] );
				$form = '';
			}
			else {

				$block = View::draw( $appData, 'privacy-standing', [ '[[kind]]' => 'open', '[[icon]]' => Icons::svg( 'shield-check' ), '[[text]]' => View::text( $appData, '/feature/crm-portal/privacy/open' ) ] );
				$form = View::draw( $appData, 'privacy-form', [ '[[action]]' => View::esc( Host::href( $appData, Privacy::ROUTE ) ), '[[next]]' => self::next( $appData ), '[[hash]]' => View::esc( Privacy::hash( $text ) ) ] );
			}

			return View::draw( $appData, 'privacy', [ '[[state]]' => $note, '[[text]]' => View::esc( $text ), '[[box]]' => View::draw( $appData, 'privacy-box', [ '[[standing]]' => $block, '[[form]]' => $form ] ) ] );
		}
	}
}

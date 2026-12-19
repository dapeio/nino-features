<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Settings;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Setup		The places of the portal in the settings and the status of the core: the keys of the settings the package owns, the four lines it adds to the status and what the owner is told of the portal in the settings.
	 *
	 *							The settings: portal_message (the message to every client) (the time it was written is kept by the package in portal_state), privacy_text (the text of the privacy policy the clients take note of; the day it
	 *							changed is kept in portal_state), consent_social and consent_archive (the sentences beside the boxes of a consent), portal_legal, greet_hello, greet_sentence, greet_facts and welcome (switches, 1 or 0), app_name (the name of the app on the
	 *							home screen), portal_style (the style of the portal: one of Chrome::STYLES), portal_host (the host the portal is served under: a name other than the website's, the CRM's and the app's, and only while every page of the portal lies below its base) and bug_report (nav, data or off).
	 *
	 *							The status: portal-accounts (whether the portal has an account: read whenever the setup is drawn, so that the step of the setup of the same key stands as the accounts do; only a hint, so that a project without accounts is still whole), portal-pages (every page of the portal the gate and the redirects name has a route in the project: Pages::NEEDED), portal-members (the base of the portal is a protected path of Members and the start page
	 *							after the sign-in; the fix writes both into the settings of Members, which only the owner who presses the button does - the core never writes the settings of another feature) and portal-host (with a portal host set, no page of
	 *							the portal lies outside the base the host maps). A line is a read: nothing is made, a line that fails is 'error' and nothing else breaks.
	 *
	 *	@package						Dape/Nino
	 */
	class Setup {

		/**	The longest name of the app on the home screen	*/
		public const int NAME_MAX = 40;

		/**	The keys of the status	*/
		public const string PAGES = 'portal-pages';
		public const string MEMBERS = 'portal-members';
		public const string HOST = 'portal-host';
		public const string ACCOUNTS = 'portal-accounts';

		/**
		 *	Enter the settings of the portal in the settings of the core, each with its default and its rule, in the place the screen shows it. Where the portal is not on there are no such keys
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether the settings took them (Settings::add())
		 */
		public static function settings( array &$appData ): bool {

			$rule = [ self::class, 'clean' ];
			$package = [ 'package' => \Nino\Modules\CrmPortal::KEY, 'clean' => $rule ];

			return Settings::add( $appData, [
				$package + [ 'key' => 'portal_message', 'default' => '', 'before' => 'brand_word', 'rank' => 10, 'written' => [ Message::class, 'written' ], 'refusal' => 'crm_portal_message' ],
				$package + [ 'key' => 'privacy_text', 'default' => '', 'before' => 'brand_word', 'rank' => 30, 'written' => [ Privacy::class, 'written' ], 'refusal' => 'crm_portal_privacy_text' ],
				$package + [ 'key' => 'consent_social', 'default' => '', 'before' => 'brand_word', 'rank' => 50, 'refusal' => 'crm_portal_consent' ],
				$package + [ 'key' => 'consent_archive', 'default' => '', 'before' => 'brand_word', 'rank' => 60, 'refusal' => 'crm_portal_consent' ],
				$package + [ 'key' => 'portal_legal', 'default' => '0', 'before' => 'brand_word', 'rank' => 100 ],
				$package + [ 'key' => 'greet_hello', 'default' => '1', 'before' => 'crm_host', 'rank' => 300 ],
				$package + [ 'key' => 'greet_sentence', 'default' => '1', 'before' => 'crm_host', 'rank' => 310 ],
				$package + [ 'key' => 'greet_facts', 'default' => '1', 'before' => 'crm_host', 'rank' => 320 ],
				$package + [ 'key' => 'welcome', 'default' => '1', 'before' => 'crm_host', 'rank' => 325 ],
				$package + [ 'key' => 'app_name', 'default' => '', 'before' => 'crm_host', 'rank' => 330, 'refusal' => 'crm_portal_app_name' ],
				$package + [ 'key' => 'portal_host', 'default' => '', 'before' => 'crm_host', 'rank' => 340, 'host' => true, 'refusal' => 'crm_portal_host' ],
				$package + [ 'key' => 'bug_report', 'default' => 'nav', 'refusal' => 'crm_portal_bug_report' ],
				$package + [ 'key' => Chrome::STYLE_SETTING, 'default' => Chrome::STYLE_STANDARD, 'refusal' => 'crm_portal_style' ],
			] );
		}

		/**
		 *	The rule of a setting of the portal (Settings::add())
		 *
		 *	@param		string		$key
		 *	@param		string		$value				Trimmed
		 *
		 *	@return 	string|array							The text to store; or [ 'value:<key>' ]
		 */
		public static function clean( string $key, string $value ): string|array {

			return match( $key ) {
				'portal_message' => Settings::note( $key, $value ),
				'privacy_text' => self::text( $key, $value ),
				'consent_social', 'consent_archive' => Settings::note( $key, $value ),
				'portal_legal', 'greet_hello', 'greet_sentence', 'greet_facts', 'welcome' => Settings::flag( $key, $value ),
				'app_name' => Settings::line( $key, $value, self::NAME_MAX ),
				'portal_host' => Settings::host( $key, $value ),
				'bug_report' => Settings::oneOf( $key, $value, Problem::MODES ),
				Chrome::STYLE_SETTING => Settings::oneOf( $key, $value, array_keys( Chrome::STYLES ) ),
				default => [ 'value:'. $key ],
			};
		}

		/**
		 *	The text of the privacy policy is the one multi-line setting that may be long: line breaks are kept as \n, nothing else that is a control character
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		private static function text( string $key, string $value ): string|array {

			$value = trim( str_replace( [ "\r\n", "\r" ], "\n", $value ) );

			return mb_strlen( $value, 'UTF-8' ) <= Privacy::MAX && preg_match( '/[^\P{C}\n\t]/u', $value ) === 0 ? $value : [ 'value:'. $key ];
		}

		/**
		 *	'/crm/settings/changed': a setting the package keeps a copy of for the request is dropped when it is written (the host)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$told					key and value, as written
		 *
		 *	@return 	void
		 */
		public static function callbackChanged( array &$appData, array &$told ): void {

			if( ( $told['key'] ?? null ) === Host::KEY )
				Host::forget( $appData );
		}

		/**
		 *	'/crm/settings/save': a portal host is refused while a page of the portal lies outside the base the host maps - the host could not reach it. A host that is taken away is no such refusal
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$args					posted, clean and refusal
		 *
		 *	@return 	void
		 */
		public static function callbackSave( array &$appData, array &$args ): void {

			$host = $args['clean'][Host::KEY] ?? '';

			if( is_array( $args['refusal'] ?? null ) === true || is_string( $host ) === false || $host === '' )
				return;

			if( Host::outside( $appData ) !== [] )
				$args['refusal'] = [ 'status' => 409, 'message' => 'a page of the portal lies outside its base', 'code' => 'crm_portal_host_outside', 'params' => [], 'field' => Host::KEY ];
		}

		/**
		 *	The lines the package adds to the status
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function status( array &$appData ): void {

			$package = [ 'package' => \Nino\Modules\CrmPortal::KEY ];

			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => self::ACCOUNTS, 'rank' => 630, 'hint' => true, 'state' => [ self::class, 'stateAccounts' ] ] );
			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => self::PAGES, 'rank' => 600, 'state' => [ self::class, 'statePages' ] ] );
			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => self::MEMBERS, 'rank' => 610, 'state' => [ self::class, 'stateMembers' ], 'fix' => [ self::class, 'fixMembers' ] ] );
			\Nino\Modules\Crm\Status::add( $appData, $package + [ 'key' => self::HOST, 'rank' => 620, 'state' => [ self::class, 'stateHost' ] ] );
		}

		/**
		 *	The line portal-accounts: whether the portal has an account. The count is not caught here: where it throws (the table is gone) the status makes the state 'error' of the line, and the surface draws no row
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (ok or none), label and detail
		 */
		public static function stateAccounts( array &$appData ): array {

			$has = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM client_accounts' )['n'] ?? 0 ) > 0;

			return [
				'state'  => $has === true ? 'ok' : 'none',
				'label'  => Texts::word( $appData, 'portal.step' ),
				'detail' => Texts::word( $appData, $has === true ? 'portal.step-ok' : 'portal.step-todo' ),
			];
		}

		/**
		 *	The line portal-pages: which pages of the portal the project has no route for
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (ok or missing), label and detail
		 */
		public static function statePages( array &$appData ): array {

			$missing = array_values( array_filter( Pages::NEEDED, static function( string $uri ) use ( &$appData ): bool {

				return Pages::address( $appData, $uri ) === '';
			} ) );

			return [
				'state'  => $missing === [] ? 'ok' : 'missing',
				'label'  => Texts::word( $appData, 'portal.status-pages-label' ),
				'detail' => $missing === [] ? Texts::word( $appData, 'portal.status-pages-ok' ) : sprintf( Texts::word( $appData, 'portal.status-pages-missing' ), implode( ', ', $missing ) ),
			];
		}

		/**
		 *	The line portal-members: whether the base of the portal is a protected path of Members and its start page
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (ok or missing), label and detail
		 */
		public static function stateMembers( array &$appData ): array {

			$label = Texts::word( $appData, 'portal.status-members-label' );
			$base = Pages::base( $appData );

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return [ 'state' => 'missing', 'label' => $label, 'detail' => Texts::word( $appData, 'portal.status-members-off' ) ];

			if( $base === '' )
				return [ 'state' => 'missing', 'label' => $label, 'detail' => Texts::word( $appData, 'portal.status-members-nobase' ) ];

			$paths = array_filter( (array) \Nino\Features::setting( $appData, 'members', 'paths', [] ), 'is_string' );
			$start = \Nino\Features::setting( $appData, 'members', 'start', '/' );
			$whole = in_array( $base, $paths, true ) === true && in_array( $start, [ '', '/' ], true ) === false;

			if( $whole === false && \Nino\Auth::checkPermission( $appData, Accounts::LINK_PERM ) !== true )
				return [ 'state' => 'missing', 'label' => $label, 'detail' => Texts::word( $appData, 'portal.status-members-perm' ), 'fixable' => false ];

			return [ 'state' => $whole === true ? 'ok' : 'missing', 'label' => $label, 'detail' => Texts::word( $appData, $whole === true ? 'portal.status-members-ok' : 'portal.status-members-missing' ) ];
		}

		/**
		 *	The fix of portal-members: the base is a protected path and the start page of Members where the project has none - the paths the owner has stay, and a start page he chose
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	true|string								Why not: members (Members is not on), Status::DENIED (the account may not manage Members), pages (the portal has no start page) or write (the settings of Members could not be written)
		 */
		public static function fixMembers( array &$appData ): true|string {

			$base = Pages::base( $appData );

			if( \Nino\Modules\Crm::featureOn( $appData, 'members' ) === false )
				return 'members';

			// The settings of Members are the owner's of Members
			if( \Nino\Auth::checkPermission( $appData, Accounts::LINK_PERM ) !== true )
				return \Nino\Modules\Crm\Status::DENIED;

			if( $base === '' )
				return 'pages';

			$paths = array_values( array_filter( (array) \Nino\Features::setting( $appData, 'members', 'paths', [] ), 'is_string' ) );
			$posted = [];

			if( in_array( $base, $paths, true ) === false )
				$posted['paths'] = array_merge( $paths, [ $base ] );

			if( in_array( \Nino\Features::setting( $appData, 'members', 'start', '/' ), [ '', '/' ], true ) === true )
				$posted['start'] = $base;

			return $posted === [] || \Nino\Features::saveSettings( $appData, 'members', $posted ) === [] ? true : 'write';
		}

		/**
		 *	The line portal-host: with a portal host set, whether a page of the portal lies outside the base the host maps
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (ok or error), label and detail
		 */
		public static function stateHost( array &$appData ): array {

			$outside = Host::configured( $appData ) === '' ? [] : Host::outside( $appData );

			return [
				'state'  => $outside === [] ? 'ok' : 'error',
				'label'  => Texts::word( $appData, 'portal.status-host-label' ),
				'detail' => $outside === [] ? Texts::word( $appData, 'portal.status-host-ok' ) : sprintf( Texts::word( $appData, 'portal.status-host-outside' ), implode( ', ', $outside ) ),
			];
		}

		/**
		 *	'/crm/settings/view': what the owner is told of the portal in the settings (packages.crm-portal), none of it a setting of the CRM: the address of its start page, its pages and whether the project has a route for each, the settings of
		 *	Members that shape it and the cap of mails the kernel keeps. All of it is read, none is written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$argument			packages
		 *
		 *	@return 	void
		 */
		public static function callbackView( array &$appData, array &$argument ): void {

			$pages = [];

			foreach( Pages::NEEDED as $uri )
				$pages[] = [ 'uri' => $uri, 'address' => Pages::address( $appData, $uri ), 'present' => Pages::address( $appData, $uri ) !== '' ];

			$members = [];
			$feature = \Nino\Modules\Crm::featureOn( $appData, 'members' ) === true ? \Nino\Features::get( $appData, 'members' ) : null;
			$locale = Texts::locale( $appData );

			if( $feature !== null )
				foreach( \Nino\Features::settings( $appData, 'members' ) as $name => $value ) {

					$label = \Nino\Features::localized( (array) ( $feature['settings'][$name]['label'] ?? [] ), $locale );

					$members[] = [ 'key' => (string) $name, 'label' => $label !== '' ? $label : (string) $name, 'value' => is_array( $value ) === true ? implode( ', ', array_map( 'strval', $value ) ) : (string) $value, 'unit' => (string) ( $feature['settings'][$name]['unit'] ?? '' ) ];
				}

			$argument['packages'][\Nino\Modules\CrmPortal::KEY] = [
				'address'  => Pages::base( $appData ) === '' ? '' : \Nino\Html::absoluteUrl( $appData, Pages::base( $appData ) ),
				'pages'    => $pages,
				'members'  => $members,
				'mail_cap' => isset( $appData['/nino/mail/cap'] ) === true ? (int) $appData['/nino/mail/cap'] : null,
				'privacy_changed' => Message::state( $appData, 'privacy_changed' ),
				'message_at' => Message::state( $appData, 'message_at' ),
			];
		}
	}
}

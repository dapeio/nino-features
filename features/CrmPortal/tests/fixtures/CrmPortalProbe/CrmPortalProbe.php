<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmPortalProbe	A package of the suite of the portal: it enters what another package enters in the portal, once the portal is on. Never a feature of the catalogue
	 */
	class CrmPortalProbe {

		public const string KEY = 'crm-portal-probe';

		public static function init( array &$appData ): void {

			if( Crm::featureOn( $appData, 'crm' ) === false || Crm::featureOn( $appData, 'crm-portal' ) === false || Crm::featureOn( $appData, self::KEY ) === false )
				return;

			$package = [ 'package' => self::KEY ];

			// A client with no complete master data has to give it first, and only where the owner switched the condition on
			if( ( $appData['./crm-portal-probe/ready'] ?? true ) === true )
				\Nino\Modules\CrmPortal\Slots::ready( $appData, $package + [ 'key' => 'invoice', 'ready' => [ self::class, 'ready' ] ] );

			// What the surface of the portal takes: a page in the navigation, a block on the page of the data, a style and a script for the bundles, and a root of words - only where the suite asks for it
			if( ( $appData['./crm-portal-probe/surface'] ?? false ) === true ) {

				\Nino\Modules\CrmPortal\Slots::area( $appData, $package + [ 'key' => 'probe', 'icon' => 'folder', 'uri' => '/portal/probe', 'rank' => 300, 'dot' => [ self::class, 'dot' ] ] );
				\Nino\Modules\CrmPortal\Slots::area( $appData, $package + [ 'key' => 'probe-hidden', 'icon' => 'folder', 'uri' => '/portal/hidden', 'rank' => 310, 'when' => [ self::class, 'never' ] ] );
				\Nino\Modules\CrmPortal\Slots::area( $appData, $package + [ 'key' => 'probe-dotfail', 'icon' => 'folder', 'uri' => '/portal/dotfail', 'rank' => 320, 'dot' => [ self::class, 'dotFail' ] ] );
				\Nino\Modules\CrmPortal\Slots::headAction( $appData, $package + [ 'key' => 'probe', 'area' => '/portal/my-data', 'button' => [ self::class, 'action' ] ] );
				\Nino\Modules\CrmPortal\Slots::block( $appData, $package + [ 'key' => 'probe', 'page' => 'my-data', 'content' => [ self::class, 'block' ], 'rank' => 700 ] );
				\Nino\Modules\CrmPortal\Slots::block( $appData, $package + [ 'key' => 'probe-broken', 'page' => 'my-data', 'content' => [ self::class, 'broken' ], 'rank' => 100 ] );
				\Nino\Modules\CrmPortal\Slots::style( $appData, $package + [ 'key' => 'probe', 'file' => '/features/CrmPortalProbe/assets/probe.css' ] );
				\Nino\Modules\CrmPortal\Slots::script( $appData, $package + [ 'key' => 'probe', 'file' => '/features/CrmPortalProbe/assets/probe.js' ] );
				\Nino\Modules\CrmPortal\Slots::style( $appData, $package + [ 'key' => 'probe-early', 'file' => '/features/CrmPortalProbe/assets/probe-early.css', 'rank' => 100 ] );
				\Nino\Modules\CrmPortal\Slots::words( $appData, $package + [ 'key' => 'probe', 'root' => '/feature/crm-portal-probe/' ] );
			}

			// A second process that takes the database in the middle of the request, after the gate has let the client in: the buttons of the head of the three pages ask it to - only where the suite says so
			if( ( $appData['./crm-portal-probe/hold-db'] ?? null ) !== null )
				foreach( [ '/portal', '/portal/projects', '/portal/my-data', '/portal/privacy' ] as $at => $uri )
					\Nino\Modules\CrmPortal\Slots::headAction( $appData, $package + [ 'key' => 'holder'. $at, 'area' => $uri, 'button' => [ self::class, 'holdDatabase' ] ] );

			// What the start page and the page of a project take: a card, key figures, rows of what to do, what is new, a pill beside each project, what the project page shows and a tab with its fragment - only where the suite asks for it
			if( ( $appData['./crm-portal-probe/start'] ?? false ) === true ) {

				$slots = '\\Nino\\Modules\\CrmPortal\\Slots';
				$slots::icon( $appData, $package + [ 'key' => 'star', 'name' => 'probe-star', 'parts' => [ [ 'path', [ 'd' => 'M12 2l3 7h7l-5.5 4.5L18 21l-6-4-6 4 1.5-7.5L2 9h7z' ] ] ] ] );
				$slots::gather( $appData, $package + [ 'key' => 'probe', 'page' => 'start', 'load' => [ self::class, 'load' ] ] );
				$slots::gather( $appData, $package + [ 'key' => 'probe-project', 'page' => 'project', 'load' => [ self::class, 'loadProject' ] ] );
				$slots::gather( $appData, $package + [ 'key' => 'probe-broken', 'page' => 'start', 'load' => [ self::class, 'brokenLoad' ] ] );
				$slots::card( $appData, $package + [ 'key' => 'probe', 'icon' => 'probe-star', 'title' => '/feature/crm-portal-probe/card/title', 'content' => [ self::class, 'card' ], 'rank' => 400, 'accent' => true ] );
				$slots::card( $appData, $package + [ 'key' => 'probe-empty', 'icon' => 'folder', 'title' => '/feature/crm-portal-probe/card/title', 'content' => [ self::class, 'nothing' ], 'rank' => 410 ] );
				$slots::card( $appData, $package + [ 'key' => 'probe-broken', 'icon' => 'folder', 'title' => '/feature/crm-portal-probe/card/title', 'content' => [ self::class, 'brokenCard' ], 'rank' => 420 ] );
				$slots::tile( $appData, $package + [ 'key' => 'probe', 'label' => '/feature/crm-portal-probe/tile/label', 'tile' => [ self::class, 'tile' ], 'rank' => 300, 'solo' => ( $appData['./crm-portal-probe/solo'] ?? true ) === true ] );
				$slots::tile( $appData, $package + [ 'key' => 'probe-none', 'label' => '/feature/crm-portal-probe/tile/label', 'tile' => [ self::class, 'noTile' ], 'rank' => 310 ] );
				$slots::tile( $appData, $package + [ 'key' => 'probe-bad', 'label' => '/feature/crm-portal-probe/tile/label', 'tile' => [ self::class, 'badTile' ], 'rank' => 320 ] );
				$slots::tile( $appData, $package + [ 'key' => 'probe-broken', 'label' => '/feature/crm-portal-probe/tile/label', 'tile' => [ self::class, 'brokenTile' ], 'rank' => 330 ] );
				$slots::action( $appData, $package + [ 'key' => 'probe', 'rows' => [ self::class, 'rows' ] ] );
				$slots::action( $appData, $package + [ 'key' => 'probe-bad', 'rows' => [ self::class, 'badRows' ], 'rank' => 600 ] );
				$slots::fresh( $appData, $package + [ 'key' => 'probe', 'words' => [ 'one' => '/feature/crm-portal-probe/fresh/thing-one', 'many' => '/feature/crm-portal-probe/fresh/thing-many' ], 'count' => [ self::class, 'fresh' ], 'href' => [ self::class, 'freshHref' ], 'fact' => [ 'one' => '/feature/crm-portal-probe/fresh/fact-one', 'many' => '/feature/crm-portal-probe/fresh/fact-many' ] ] );
				$slots::fresh( $appData, $package + [ 'key' => 'probe-broken', 'words' => [ 'one' => '/feature/crm-portal-probe/fresh/thing-one', 'many' => '/feature/crm-portal-probe/fresh/thing-many' ], 'count' => [ self::class, 'brokenCount' ], 'href' => [ self::class, 'freshHref' ], 'rank' => 600 ] );
				$slots::pill( $appData, $package + [ 'key' => 'probe', 'word' => '/feature/crm-portal-probe/pill/thing', 'counts' => [ self::class, 'counts' ] ] );
				$slots::pill( $appData, $package + [ 'key' => 'probe-guest', 'word' => '/feature/crm-portal-probe/pill/guest', 'counts' => [ self::class, 'counts' ], 'guest' => true, 'rank' => 600 ] );
				$slots::need( $appData, $package + [ 'key' => 'probe', 'items' => [ self::class, 'need' ] ] );
				$slots::need( $appData, $package + [ 'key' => 'probe-broken', 'items' => [ self::class, 'brokenProject' ], 'rank' => 600 ] );
				$slots::fact( $appData, $package + [ 'key' => 'probe', 'label' => '/feature/crm-portal-probe/fact/label', 'value' => [ self::class, 'fact' ] ] );
				$slots::button( $appData, $package + [ 'key' => 'probe', 'button' => [ self::class, 'button' ] ] );
				$slots::hold( $appData, $package + [ 'key' => 'probe', 'note' => [ self::class, 'hold' ] ] );
				$slots::tab( $appData, $package + [ 'key' => 'probe', 'word' => '/feature/crm-portal-probe/tab/word', 'content' => [ self::class, 'tab' ], 'rank' => 400, 'icon' => 'probe-star', 'count' => [ self::class, 'tabCount' ], 'fresh' => [ self::class, 'tabFresh' ], 'claims' => [ self::class, 'claims' ] ] );
				$slots::tab( $appData, $package + [ 'key' => 'probe-hidden', 'word' => '/feature/crm-portal-probe/tab/word', 'content' => [ self::class, 'tab' ], 'rank' => 410, 'when' => [ self::class, 'noTab' ] ] );
				$slots::tab( $appData, $package + [ 'key' => 'probe-broken', 'word' => '/feature/crm-portal-probe/tab/word', 'content' => [ self::class, 'brokenProject' ], 'rank' => 420 ] );
				$slots::tab( $appData, $package + [ 'key' => 'probe-shy', 'word' => '/feature/crm-portal-probe/tab/word', 'content' => [ self::class, 'tab' ], 'rank' => 430, 'when' => [ self::class, 'shyWhen' ] ] );
				$slots::fragment( $appData, $package + [ 'key' => 'probe', 'answer' => [ self::class, 'fragment' ] ] );
				$slots::fragment( $appData, $package + [ 'key' => 'probe-none', 'answer' => [ self::class, 'noFragment' ] ] );
				$slots::fragment( $appData, $package + [ 'key' => 'probe-broken', 'answer' => [ self::class, 'brokenFragment' ] ] );
				\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Crm\Projects::WITHHELD, [ self::class, 'callbackWithheld' ] );
			}

			\Nino\Modules\CrmPortal\Slots::owned( $appData, $package + [ 'key' => 'files', 'prefixes' => [ '/.files', '/.review' ] ] );
			\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\CrmPortal\Activity::HOOK, [ self::class, 'callbackActivity' ] );
		}

		/**
		 *	The entry of the navigation has the dot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function dot( array &$appData, array $client ): bool {

			return true;
		}

		/**
		 *	A dot that cannot be told
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function dotFail( array &$appData, array $client ): bool {

			throw new \RuntimeException( 'the dot of the probe fails' );
		}

		/**
		 *	An entry that is never shown
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function never( array &$appData, array $client ): bool {

			return false;
		}

		/**
		 *	A button in the head of the page of the data
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		public static function action( array &$appData, array $client ): string {

			return '<a class="probe-action" href="#probe">Probe action</a>';
		}

		/**
		 *	A block of the page of the data: the company of the client, as the package writes it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *
		 *	@return 	string
		 */
		public static function block( array &$appData, array $client, array $member ): string {

			return '<p class="probe-block">'. htmlspecialchars( (string) $client['company'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</p>';
		}

		/**
		 *	A block that fails: the page is drawn without it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$member
		 *
		 *	@return 	string
		 */
		public static function broken( array &$appData, array $client, array $member ): string {

			throw new \RuntimeException( 'the block of the probe fails' );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function ready( array &$appData, array $client ): bool {

			return \Nino\Modules\Crm\Clients::complete( $client );
		}

		/**
		 *	A button that takes the database away from the rest of the request: another process holds it until the suite lets go
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		public static function holdDatabase( array &$appData, array $client ): string {

			[ $file, $directory ] = $appData['./crm-portal-probe/hold-db'];
			$id = bin2hex( random_bytes( 4 ) );
			$code = '[ , $file, $ready, $release ] = $argv; $p = new PDO( "sqlite:". $file ); $p->exec( "PRAGMA busy_timeout = 20000" ); $p->exec( "BEGIN EXCLUSIVE" ); touch( $ready ); while( is_file( $release ) === false ) usleep( 500 ); $p->exec( "ROLLBACK" );';
			$pipes = [];
			$GLOBALS['ptHolders'][] = [ proc_open( [ PHP_BINARY, '-r', $code, $file, $directory. '/ready-'. $id, $directory. '/release-'. $id ], [ 1 => [ 'pipe', 'w' ], 2 => [ 'pipe', 'w' ] ], $pipes ), $directory. '/release-'. $id, $pipes ];

			for( $until = microtime( true ) + 30; microtime( true ) < $until && is_file( $directory. '/ready-'. $id ) === false; )
				usleep( 1000 );

			return '';
		}

		/**
		 *	What the package reads once for the start page
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	mixed
		 */
		public static function load( array &$appData, array $client, ?array $project ): mixed {

			return [ 'company' => (string) $client['company'] ];
		}

		/**
		 *	What the package reads once for the page of a project
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	mixed
		 */
		public static function loadProject( array &$appData, array $client, ?array $project ): mixed {

			return [ 'title' => (string) ( $project['title'] ?? '' ) ];
		}

		/**
		 *	A reading that fails: the page is drawn without it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	mixed
		 */
		public static function brokenLoad( array &$appData, array $client, ?array $project ): mixed {

			throw new \RuntimeException( 'the reading of the probe fails' );
		}

		/**
		 *	A card: what the package gathered, and the company of the client
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function card( array &$appData, array &$context ): string {

			$esc = static fn( string $text ): string => str_replace( '[', '&#91;', htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) );

			return '<p class="probe-card">'. $esc( (string) ( $context['packages']['probe']['company'] ?? 'NOT GATHERED' ) ). '|'. $esc( (string) $context['page'] ). '|'. count( $context['packages'] ). '</p>';
		}

		/**
		 *	A card with nothing in it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function nothing( array &$appData, array &$context ): string {

			return '  ';
		}

		/**
		 *	A card that fails
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function brokenCard( array &$appData, array &$context ): string {

			if( ( $appData['./crm-portal-probe/sql'] ?? false ) === true )
				throw new \PDOException( 'the database of the probe says no' );

			throw new \RuntimeException( 'the card of the probe fails' );
		}

		/**
		 *	A key figure
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null
		 */
		public static function tile( array &$appData, array &$context ): ?array {

			return [ 'href' => '/portal/probe', 'value' => '7 <b>', 'sub' => 'things [csrf]', 'warn' => true ];
		}

		/**
		 *	A key figure that has nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null
		 */
		public static function noTile( array &$appData, array &$context ): ?array {

			return null;
		}

		/**
		 *	A key figure that is no key figure
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null
		 */
		public static function badTile( array &$appData, array &$context ): ?array {

			return [ 'href' => 'https://evil.example/', 'value' => '1' ];
		}

		/**
		 *	A key figure that fails
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array|null
		 */
		public static function brokenTile( array &$appData, array &$context ): ?array {

			throw new \RuntimeException( 'the tile of the probe fails' );
		}

		/**
		 *	Rows of what the client has to do: as many as the suite asks for
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array
		 */
		public static function rows( array &$appData, array &$context ): array {

			$rows = [];

			for( $at = 1; $at <= (int) ( $appData['./crm-portal-probe/rows'] ?? 1 ); $at++ )
				$rows[] = [ 'title' => 'Do <script>alert(1)</script> '. $at. ' [csrf]', 'href' => '/portal/probe?row='. $at, 'meta' => 'meta [[/project/company/general/name]]', 'extra' => 'extra', 'pill' => 'Important', 'important' => $at === 1, 'new' => $at === 2 ];

			return $rows;
		}

		/**
		 *	Rows that are no rows: one has no title, one an address that leaves the portal, one a pill that is no text
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	array
		 */
		public static function badRows( array &$appData, array &$context ): array {

			return [ [ 'title' => '', 'href' => '/portal/x' ], [ 'title' => 'Away', 'href' => 'https://evil.example/' ], [ 'title' => 'Pill', 'href' => '/portal/x', 'pill' => [ 1 ] ], 'no row' ];
		}

		/**
		 *	What is new: as many as the suite says
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	int
		 */
		public static function fresh( array &$appData, array $client ): int {

			return (int) ( $appData['./crm-portal-probe/fresh'] ?? 0 );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string
		 */
		public static function freshHref( array &$appData, array $client ): string {

			return (string) ( $appData['./crm-portal-probe/fresh-href'] ?? '/portal/probe?new=1' );
		}

		/**
		 *	A count that fails
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	int
		 */
		public static function brokenCount( array &$appData, array $client ): int {

			throw new \RuntimeException( 'what is new in the probe fails' );
		}

		/**
		 *	A count for each project the suite names
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array
		 */
		public static function counts( array &$appData, array $client ): array {

			return (array) ( $appData['./crm-portal-probe/counts'] ?? [] );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function need( array &$appData, array $client, array $project, array &$context ): string {

			return '<span class="probe-need">'. htmlspecialchars( (string) ( $context['packages']['probe-project']['title'] ?? 'NOT GATHERED' ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</span>';
		}

		/**
		 *	Something of the project page that fails
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function brokenProject( array &$appData, array $client, array $project, array &$context ): string {

			throw new \RuntimeException( 'the probe fails on the project' );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function fact( array &$appData, array $client, array $project, array &$context ): string {

			return '<span class="probe-fact">fact</span>';
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function button( array &$appData, array $client, array $project, array &$context ): string {

			return '<a class="probe-button" href="#probe">Probe</a>';
		}

		/**
		 *	What holds the files of a project back, in the words of the package
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$project
		 *	@param		array 		$held
		 *
		 *	@return 	array
		 */
		public static function hold( array &$appData, array $project, array $held ): array {

			return [ 'text' => 'Held by the probe: '. (string) $held['label'], 'href' => '/portal/probe', 'link' => 'To the probe' ];
		}

		/**
		 *	'/crm/project/withheld': the files of every project are held back where the suite says so
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$ask
		 *
		 *	@return 	void
		 */
		public static function callbackWithheld( array &$appData, array &$ask ): void {

			if( ( $appData['./crm-portal-probe/hold'] ?? false ) === true )
				$ask['withheld'][] = [ 'key' => (string) ( $appData['./crm-portal-probe/hold-key'] ?? 'probe' ), 'id' => 1, 'label' => 'Probe <b>hold</b>', 'detail' => [] ];
		}

		/**
		 *	A tab
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string
		 */
		public static function tab( array &$appData, array $client, array $project, array &$context ): string {

			return '<p class="probe-tab">'. htmlspecialchars( (string) $project['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '</p>';
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	int
		 */
		public static function tabCount( array &$appData, array $client, array $project ): int {

			return 3;
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	int
		 */
		public static function tabFresh( array &$appData, array $client, array $project ): int {

			return (int) ( $appData['./crm-portal-probe/tab-fresh'] ?? 0 );
		}

		/**
		 *	Whether the tab is shown, which cannot be told
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	bool
		 */
		public static function shyWhen( array &$appData, array $client, array $project ): bool {

			throw new \RuntimeException( 'the probe cannot tell whether its tab is shown' );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *
		 *	@return 	bool
		 */
		public static function noTab( array &$appData, array $client, array $project ): bool {

			return false;
		}

		/**
		 *	The tab claims the address that names its file
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$query
		 *	@param		array 		&$context
		 *
		 *	@return 	bool
		 */
		public static function claims( array &$appData, array $query, array &$context ): bool {

			return isset( $query['file'] );
		}

		/**
		 *	A piece of a page: the company of the client and what the query said
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$query
		 *
		 *	@return 	string|null
		 */
		public static function fragment( array &$appData, array $client, array $query ): ?string {

			return '<p class="probe-fragment">'. htmlspecialchars( (string) $client['company'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '|'. htmlspecialchars( (string) ( $query['x'] ?? '' ), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ). '|'. count( $query ). '</p>';
		}

		/**
		 *	A piece that says nothing
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$query
		 *
		 *	@return 	string|null
		 */
		public static function noFragment( array &$appData, array $client, array $query ): ?string {

			return null;
		}

		/**
		 *	A piece that fails
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$query
		 *
		 *	@return 	string|null
		 */
		public static function brokenFragment( array &$appData, array $client, array $query ): ?string {

			throw new \RuntimeException( 'the piece of the probe fails' );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$ask
		 *
		 *	@return 	void
		 */
		public static function callbackActivity( array &$appData, array &$ask ): void {

			$ask['rows'][] = [ 'at' => '2099-01-02T03:04:05Z', 'kind' => 'order', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => 'yesterday', 'kind' => 'order', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2026-01-02T03:04:06Z', 'kind' => 'Not A Slug', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:07Z', 'kind' => 'bad-client', 'client_id' => '1', 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:08Z', 'kind' => 'bad-title', 'client_id' => 1, 'client_title' => 5, 'account' => 'Ada', 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:09Z', 'kind' => 'bad-account', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => null, 'object' => [ 'type' => 'document', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = [ 'at' => '2098-01-02T03:04:10Z', 'kind' => 'bad-type', 'client_id' => 1, 'client_title' => 'Ada Ltd', 'account' => 'Ada', 'object' => [ 'type' => 'Not A Type', 'id' => '7', 'label' => 'R-1' ] ];
			$ask['rows'][] = 'no row';
		}
	}
}

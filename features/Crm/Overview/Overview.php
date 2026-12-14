<?php
declare(strict_types=1);

namespace Nino\Modules\Crm {

	/**
	 *	Overview		The first screen of the surface: what the core knows at a glance - how many clients are active - and what the packages add to it. The hook OVERVIEW ('/crm/overview') is asked with
	 *									[ 'packages' => [], 'needs' => [], 'division' => null|''|key, 'filtered' => [] ]: a listener puts its part under packages, under its key (a list of small values: the summary of the documents, the open comments), and what needs the owner
	 *									into needs, each [ kind, package, ... ] (a kind is a slug, the package its key). An answer that is not the shape asked for - a key that is no slug, a part that is no list, a need that is no list
	 *									or has no kind - is left out. The action crm/overview answers summary (clients), needs, packages, division and filtered; the core has no need of its own.
	 *
	 *									The overview may be narrowed to a division: the request names it (without the word division all the divisions - null -, '' the clients and documents that have none, a key of the form of the key of a division:
	 *									those that hold exactly that key, also a key no division has any more; any other value is the 400 crm_overview_division), the argument division of the hook carries it, and the answer says it (division, null for all).
	 *									What a part does with it is the part's own: a listener that narrows what it puts under packages and needs to the division adds its key to the list filtered of the argument, and one that does not leaves it
	 *									out and shows what it shows for all the divisions. The answer filtered holds the keys of the parts that were narrowed - the core's own, crm (its count of the active clients, by the default division of the client), first, and then
	 *									those of the listeners in the order they said it, each once and only where it also has its part under packages; it is empty where no division was asked for. So the screen can tell the parts that follow the division from
	 *									the ones that do not.
	 *
	 *	@package						Dape/Nino
	 */
	class Overview {

		/**	The hook the packages add to the overview with	*/
		public const string HOOK = '/crm/overview';

		/**	The most needs the overview carries, and the most a need may hold	*/
		public const int NEEDS = 50;

		/**
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [ 'crm/overview' => [ self::class, 'apiOverview' ] ];
		}

		/**
		 *	What the overview holds
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$division			null for all the divisions, '' for the clients without one, else a key
		 *
		 *	@return 	array											summary ([ clients => how many are active ]), needs, packages, division (as asked) and filtered (the keys of the parts that were narrowed to the division)
		 */
		public static function read( array &$appData, ?string $division = null ): array {

			$ask = [ 'packages' => [], 'needs' => [], 'division' => $division, 'filtered' => [] ];

			\Nino\Callbacks::doCallbacks( $appData, self::HOOK, $ask );

			$packages = [];
			$needs = [];

			foreach( is_array( $ask ) === true && is_array( $ask['packages'] ?? null ) === true ? $ask['packages'] : [] as $key => $part )
				if( Register::word( (string) $key ) === true && is_array( $part ) === true )
					$packages[(string) $key] = $part;

			foreach( is_array( $ask ) === true && is_array( $ask['needs'] ?? null ) === true ? $ask['needs'] : [] as $need )
				if( is_array( $need ) === true && is_string( $need['kind'] ?? null ) === true && Register::word( $need['kind'] ) === true && is_string( $need['package'] ?? null ) === true && Register::word( $need['package'] ) === true && count( $needs ) < self::NEEDS )
					$needs[] = $need;

			// A part is named narrowed only where it has a part: a key that stands for nothing on the screen is left out, as is everything where no division was asked for
			$filtered = $division === null ? [] : [ 'crm' ];

			foreach( $division !== null && is_array( $ask ) === true && is_array( $ask['filtered'] ?? null ) === true ? $ask['filtered'] : [] as $key )
				if( is_string( $key ) === true && isset( $packages[$key] ) === true && in_array( $key, $filtered, true ) === false )
					$filtered[] = $key;

			return [ 'summary' => [ 'clients' => Clients::countActive( $appData, $division ) ], 'needs' => $needs, 'packages' => (object) $packages, 'division' => $division, 'filtered' => $filtered ];
		}

		/**
		 *	crm/overview: the division of the request is the one the overview is narrowed to (see the class)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiOverview( array &$appData, array &$request ): void {

			if( \Nino\Modules\Crm\Values::permit( $appData, $request, \Nino\Modules\Crm::MANAGE_PERM ) === false )
				return;

			$data = Values::posted();
			$division = null;

			// No word of it is all the divisions; a value that is no key is no leave to show all
			if( array_key_exists( 'division', $data ) === true ) {

				if( is_string( $data['division'] ) === false || ( $data['division'] !== '' && preg_match( Projects::PHASE_KEY, $data['division'] ) !== 1 ) ) {
					\Nino\Http::fail( $request, 400, 'the division is not valid', 'crm_overview_division', [], 'division' );
					return;
				}

				$division = $data['division'];
			}

			Api::run( $request, static function() use ( &$appData, &$request, $division ): void {
				\Nino\Http::ok( $request, self::read( $appData, $division ) );
			}, true );
		}
	}
}

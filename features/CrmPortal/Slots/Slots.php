<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Slots		The places where another package enters what it shows or asks in the portal, entered from its own init() once the portal is on (Crm::featureOn( $appData, 'crm-portal' )); a package that is not there
	 *							has no entry, and the portal runs without it. A point is entered with add() - the same description again is as good as the first time, a key another package has is refused, with a warning -
	 *							and read with list() and find(); the order is the rank, 500 by default, then the order they were entered in. The portal names no package: what it asks of an entry it asks through the
	 *							callable the package gave, which has to be a method of a class of the package that enters it (Register::owned()).
	 *
	 *							This part holds the two points the server needs: ready - a condition the client has to meet before it reads the pages, the data a package needs of it (key, ready( &$appData, array $client ): bool).
	 *							A condition that does not answer true - it says no, it throws, it answers what is no flag - is not met: the client is asked for its data, and a warning says why (a condition that cannot be told is never
	 *							taken for a condition that holds) - and owned: the paths below which a package has endpoints that the client uses on the host of the portal (key, prefixes: a list of paths such as /.files), which the host
	 *							of the portal answers for the client and turns away on every other name it has set.
	 *
	 *	@package						Dape/Nino
	 */
	class Slots {

		/**	The points, each with the fields a description has beyond package and key: name => [ field => the number of arguments of the callable it holds, or 0 for a plain field ] and the references among them	*/
		public const array POINTS = [
			'ready' => [ 'ready' => [ 2, [ 0 ] ] ],
			'owned' => [ 'prefixes' => null ],
		];

		private const string REGISTER = './crm/portal/slots';

		/**
		 *	Enter an entry at a point
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$point				A key of POINTS
		 *	@param		array 		$spec					package, key and the fields of the point; the callables are [ class, method ]
		 *
		 *	@return 	bool											false, with a warning, where the entry is refused: no such point, a field that is none or a callable that is no method of the package, a key another package has
		 */
		public static function add( array &$appData, string $point, array $spec ): bool {

			$fields = self::POINTS[$point] ?? null;
			$package = $spec['package'] ?? null;
			$key = $spec['key'] ?? null;
			$known = \Nino\Modules\Crm\Register::package( $appData, $package );

			$bad = match( true ) {
				$fields === null => 'point',
				$known === null || is_string( $package ) === false => 'package',
				is_string( $key ) === false || \Nino\Modules\Crm\Register::word( $key ) === false => 'key',
				array_diff( array_keys( $spec ), array_merge( [ 'package', 'key' ], array_keys( $fields ) ) ) !== [] || array_diff( array_keys( $fields ), array_keys( $spec ) ) !== [] => 'fields',
				default => '',
			};

			foreach( $bad === '' ? $fields : [] as $name => $callable )
				if( $callable === null ? self::plain( $point, $name, $spec[$name] ) === false : \Nino\Modules\Crm\Register::owned( $appData, (string) $package, $spec[$name], $callable[0], $callable[1] ) === false )
					$bad = $name;

			if( $bad === '' ) {

				// The same description again is as good as the first, whatever order its fields are written in
				$held = $appData[self::REGISTER][$point][$key] ?? null;

				if( $held !== null ) {

					$again = $spec;
					ksort( $held );
					ksort( $again );

					if( $held !== $again )
						$bad = 'taken';
				}
			}

			if( $bad !== '' ) {
				trigger_error( 'CrmPortal: an entry of the portal ('. $point. ') was refused ('. $bad. ')', E_USER_WARNING );

				return false;
			}

			$appData[self::REGISTER][$point][(string) $key] = $spec;

			return true;
		}

		/**
		 *	Whether the value of a field that is no callable is what the point says: for owned, a list of paths of lower case segments, with a dot at the front of the first one at most - /.files, /portal/x -, each a name of its own
		 *
		 *	@param		string		$point
		 *	@param		string		$field
		 *	@param		mixed			$value
		 *
		 *	@return 	bool
		 */
		private static function plain( string $point, string $field, mixed $value ): bool {

			if( $point === 'owned' && $field === 'prefixes' )
				return is_array( $value ) === true && array_is_list( $value ) === true && $value !== [] && count( $value ) <= 20
					&& array_filter( $value, static fn( mixed $path ): bool => is_string( $path ) === false || preg_match( '#^/\.?[a-z0-9]+(?:[.-][a-z0-9]+)*(?:/[a-z0-9]+(?:[.-][a-z0-9]+)*)*$#D', $path ) !== 1 ) === [];

			return false;
		}

		/**
		 *	The entries of a point
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$point
		 *
		 *	@return 	array											A list of descriptions, in the order they were entered
		 */
		public static function list( array &$appData, string $point ): array {

			return array_values( (array) ( $appData[self::REGISTER][$point] ?? [] ) );
		}

		/**
		 *	One entry of a point
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$point
		 *	@param		string		$key
		 *
		 *	@return 	array|null
		 */
		public static function find( array &$appData, string $point, string $key ): ?array {

			$entry = $appData[self::REGISTER][$point][$key] ?? null;

			return is_array( $entry ) === true ? $entry : null;
		}

		/**
		 *	Enter a condition the client has to meet: the data a package needs of it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and ready ( &$appData, array $client ): bool
		 *
		 *	@return 	bool
		 */
		public static function ready( array &$appData, array $spec ): bool {

			return self::add( $appData, 'ready', $spec );
		}

		/**
		 *	Enter the paths below which a package has endpoints the client uses on the host of the portal
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and prefixes
		 *
		 *	@return 	bool
		 */
		public static function owned( array &$appData, array $spec ): bool {

			return self::add( $appData, 'owned', $spec );
		}

		/**
		 *	Whether the client has given what the packages need of its data: every condition says yes, none entered is none to meet
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *
		 *	@return 	bool
		 */
		public static function dataReady( array &$appData, array $client ): bool {

			foreach( self::list( $appData, 'ready' ) as $entry ) {

				try {
					$met = call_user_func_array( $entry['ready'], [ &$appData, $client ] );
				}
				catch( \Throwable $e ) {

					// A failure of the kernel ends the request: it is no condition that could not be told
					if( $e instanceof \Nino\Failure )
						throw $e;

					trigger_error( 'CrmPortal: a condition of the data of a client ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );

					return false;
				}

				if( $met !== true ) {

					if( $met !== false )
						trigger_error( 'CrmPortal: a condition of the data of a client ('. $entry['key']. ') answered no flag', E_USER_WARNING );

					return false;
				}
			}

			return true;
		}
	}
}

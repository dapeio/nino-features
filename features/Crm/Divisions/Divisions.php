<?php
declare(strict_types=1);

namespace Nino\Modules\Crm {

	/**
	 *	Divisions		The divisions of the business, read from the elements of the type /crm-divisions: a division sorts the clients and the projects (and what a package keeps of them) into the kinds of work the owner does.
	 *								The type is brought by the unit of the core and is empty; the divisions are made, changed and deleted in the screen of the values of the surface and in the Elements panel of the workbench, and this
	 *								class reads them. The core knows no division by name: a key is whatever the owner called the element.
	 *
	 *								The name of an element - the last part of its uri, of the form Projects::PHASE_KEY - is the key, and the rows of the clients and of the projects hold it in their column division ('' is none, never NULL).
	 *								The key does not change once the division is made. A key that is stored and has no element (the element was deleted while the feature was off, a package that held it was off or did not
	 *								answer, a file that was changed by hand) stays stored and is shown: title() gives it as "Unknown (<key>)" and nothing reads it as none. Where the type is not there, or has no element, list() and keys() are empty.
	 *
	 *								Two vetoes of the kernel keep the divisions whole wherever an element of the type is written - in the Elements panel of the workbench as at the endpoint of the CRM: the key of a new division, the title of each
	 *								language and the order are of the shape the surface takes (the rules of the phases: Projects::phaseTitleOk(), Projects::phaseOrderOk()), and a write that renames a division is refused; and a division that is in
	 *								use is not deleted. It is in use where a client, a project (a row of project_states) or a phase names it, or a package says so through the hook HOLDS '/crm/division/holds': every listener is asked on its
	 *								own (Api::asked()) and adds entries (key - the slug of the package -, count - a whole number from 1 -, why and names - one line each) to the list holds of its argument; a listener can add a hold and
	 *								take none away. A listener that does not answer holds the division (fail closed: a refusal that cannot be read is no leave to delete): one that throws, one whose answer is no array or has no list, and an entry
	 *								of no form (a key that is no slug or is crm, a count that is no whole number from 1) each are one entry of the core, key crm, count 1, after the entries of the packages. A division that a package names and
	 *								that is gone is shown as unknown, never as none: what hangs on a division is sums.
	 *
	 *								What was read stands in $appData for the request and never in a static field; a write of the type, and forget(), drop it.
	 *
	 *	@package						Dape/Nino
	 */
	class Divisions {

		public const string TYPE = '/crm-divisions';
		private const string FILE = '/elements/crm-divisions.php';

		/**	The hook that asks a package what it holds of a division (see the class)	*/
		public const string HOLDS = '/crm/division/holds';

		// The element type of the phases, which may name a division, and the file the kernel keeps it in
		private const string PHASE_FILE = '/elements/crm-phases.php';

		// What the request kept of the divisions
		private const string LOOKUPS = './crm/divisions/lookups';

		// The most characters of the sentence of a hold
		private const int WHY = 300;

		/**
		 *	The vetoes of the divisions, which the kernel asks wherever an element of the type is written, and the notice that makes the list be read anew. Nothing is read or written
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			// A division that is in use is not deleted, and a division the panel writes has the key, the title and the order the surface asks of one and keeps its name
			\Nino\Callbacks::registerCallback( $appData, '/nino/elements/delete'. self::TYPE, [ self::class, 'callbackDelete' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/elements'. self::TYPE. '/insert', [ self::class, 'callbackWrite' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/elements'. self::TYPE. '/update', [ self::class, 'callbackWrite' ] );
			\Nino\Callbacks::registerCallback( $appData, '/nino/elements/committed', [ self::class, 'callbackCommitted' ] );
		}

		/**
		 *	Whether the type is not there
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function missing( array &$appData ): bool {

			return \Nino\Filesystem::fileExists( $appData, self::FILE ) === false;
		}

		/**
		 *	The divisions: the elements of the type by their field order (two of one order by their key)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$locale				The language of the titles; '' for the current one. A language that has no title takes it from another, as the kernel does
		 *
		 *	@return 	array											key, title (the key where the division has none) and order of each; none where the type is not there or has no element
		 */
		public static function list( array &$appData, string $locale = '' ): array {

			return (array) self::remember( $appData, 'list|'. $locale, static function() use ( &$appData, $locale ): array {

				if( self::missing( $appData ) === true )
					return [];

				$divisions = [];
				$hits = \Nino\Elements::queryElements( $appData, self::TYPE, [], '*', [] );

				foreach( is_array( $hits ) === true ? $hits : [] as $hit ) {

					$uri = (string) ( $hit['.uri'] ?? '' );
					$key = \Nino\Elements::getElementUriFromUri( $uri );

					if( preg_match( Projects::PHASE_KEY, $key ) !== 1 )
						continue;

					$element = \Nino\Elements::getElementWithFallback( $appData, $uri, $locale );
					$order = is_array( $element ) === true && is_int( $element['order'] ?? null ) === true ? $element['order'] : ( is_int( $hit['order'] ?? null ) === true ? $hit['order'] : 0 );
					$title = is_array( $element ) === true && is_string( $element['title'] ?? null ) === true ? trim( $element['title'] ) : '';
					$divisions[] = [ 'key' => $key, 'title' => $title === '' ? $key : $title, 'order' => $order ];
				}

				usort( $divisions, static fn( array $a, array $b ): int => [ $a['order'], $a['key'] ] <=> [ $b['order'], $b['key'] ] );

				return $divisions;
			} );
		}

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The keys of the divisions, in the order of list()
		 */
		public static function keys( array &$appData ): array {

			return array_column( self::list( $appData ), 'key' );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	bool											Whether a division has this key; '' is none
		 */
		public static function known( array &$appData, string $key ): bool {

			return $key !== '' && in_array( $key, self::keys( $appData ), true );
		}

		/**
		 *	How a division is called
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *	@param		string		$locale				The language of the title; '' for the current one
		 *
		 *	@return 	string										The title of a division that is there (its key where it has none); "Unknown (<key>)" - in the language of the request - for a key no division has; '' for ''
		 */
		public static function title( array &$appData, string $key, string $locale = '' ): string {

			if( $key === '' )
				return '';

			foreach( self::list( $appData, $locale ) as $division )
				if( $division['key'] === $key )
					return $division['title'];

			return sprintf( Surface\Texts::word( $appData, 'division.unknown' ), $key );
		}

		/**
		 *	What names a division, in numbers: the clients and the projects of the database, the phases of the type, and what a package says through the hook HOLDS
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					A key of the form of Projects::PHASE_KEY; any other is named by nothing
		 *
		 *	@return 	array											clients, projects, phases, other (the sum of the counts of the entries of holds), holds (as holds() has them) and used (whether any of them is above 0)
		 *
		 *	@throws		\PDOException							Where the database cannot be read: a caller that decides by the answer treats it as in use
		 */
		public static function used( array &$appData, string $key ): array {

			if( preg_match( Projects::PHASE_KEY, $key ) !== 1 )
				return [ 'clients' => 0, 'projects' => 0, 'phases' => 0, 'other' => 0, 'holds' => [], 'used' => false ];

			$clients = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM clients WHERE division = :division', [ 'division' => $key ] )['n'] ?? 0 );
			$projects = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM project_states WHERE division = :division', [ 'division' => $key ] )['n'] ?? 0 );
			$phases = self::phasesOf( $appData, $key );
			$holds = self::holds( $appData, $key );
			$other = (int) array_sum( array_column( $holds, 'count' ) );

			return [ 'clients' => $clients, 'projects' => $projects, 'phases' => $phases, 'other' => $other, 'holds' => $holds, 'used' => $clients + $projects + $phases + $other > 0 ];
		}

		/**
		 *	What the packages hold of a division: each listener of the hook HOLDS is asked on its own, and the answers are put together (see the class)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	array											key, count, why and names of each, by key, the entry of the core (key crm, count 1) last where a listener did not answer; none where no package holds it
		 */
		public static function holds( array &$appData, string $key ): array {

			$found = [];
			$unanswered = false;

			foreach( Api::asked( $appData, self::HOLDS, [ 'division' => $key, 'holds' => [] ] ) as $answer ) {

				// A listener that did not answer (null), took away the list it was handed or left something that is no list: the division is held (fail closed)
				if( is_array( $answer ) === false || array_key_exists( 'holds', $answer ) === false || is_array( $answer['holds'] ) === false ) {
					$unanswered = true;
					continue;
				}

				foreach( $answer['holds'] as $hold ) {

					$slug = is_array( $hold ) === true && is_string( $hold['key'] ?? null ) === true ? $hold['key'] : '';
					$count = is_array( $hold ) === true ? ( $hold['count'] ?? null ) : null;

					// The key of the core is the core's: an entry under it is no entry of a package
					if( $slug === Api::CORE )
						trigger_error( 'Crm: a listener of '. self::HOLDS. ' answered under the key of the core: its answer is not counted', E_USER_WARNING );

					if( preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug ) !== 1 || $slug === Api::CORE || is_int( $count ) === false || $count < 1 ) {
						$unanswered = true;
						continue;
					}

					$one = [ 'key' => $slug, 'count' => $count, 'why' => self::line( $hold['why'] ?? '' ), 'names' => self::line( $hold['names'] ?? '' ) ];
					$one['names'] = $one['names'] === '' ? ucfirst( str_replace( '-', ' ', $slug ) ) : $one['names'];

					// Entries of one key are one entry: the greatest count, the first sentence and the first names there are
					if( isset( $found[$slug] ) === true )
						$one = [ 'key' => $slug, 'count' => max( $one['count'], $found[$slug]['count'] ), 'why' => $found[$slug]['why'] !== '' ? $found[$slug]['why'] : $one['why'], 'names' => $found[$slug]['names'] ];

					$found[$slug] = $one;
				}
			}

			ksort( $found );

			return array_merge( array_values( $found ), $unanswered === false ? [] : [ [ 'key' => Api::CORE, 'count' => 1, 'why' => self::veto( $appData, 'division-unanswered', $key ), 'names' => ucfirst( Api::CORE ) ] ] );
		}

		/**
		 *	Forget what the request kept of the divisions
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	void
		 */
		public static function forget( array &$appData ): void {

			unset( $appData[self::LOOKUPS] );
		}

		/**
		 *	The veto of the kernel for a delete in the type ('/nino/elements/delete/crm-divisions'): a division that is in use is not deleted - in the Elements panel of the workbench as in the surface. The kernel hands over the
		 *	type file as it will be written; what is gone from it is what is being deleted. A database that cannot be read is no answer that nothing names the division: it stays
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$typeData		The type file after the delete
		 *
		 *	@return 	mixed											false vetoes; the type file otherwise
		 */
		public static function callbackDelete( array &$appData, mixed &$typeData ): mixed {

			if( is_array( $typeData ) === false )
				return $typeData;

			try {
				foreach( array_diff( array_keys( self::bucketOf( self::file( $appData ) ) ), array_keys( self::bucketOf( $typeData ) ) ) as $key ) {

					$used = self::used( $appData, (string) $key );

					if( $used['used'] === true ) {
						trigger_error( self::veto( $appData, 'division-used', (string) $key, (string) $used['clients'], (string) $used['projects'], (string) $used['phases'], (string) $used['other'] ) );
						return false;
					}
				}
			}
			catch( \PDOException $e ) {
				return false;
			}

			return $typeData;
		}

		/**
		 *	The veto of the kernel for an insert and an update in the type ('/nino/elements/crm-divisions/insert' and '.../update'): what the endpoint of the surface asks of a division the Elements panel is asked too - the key of
		 *	a new division, the title of each language, the order. Only a division that this write changes is looked at. A write that renames a division is refused: the name is the key the rows of the clients and of the
		 *	projects hold, and the kernel renames an element where a callback of a field of the type changes its uri (\Nino\Elements::writing(), previousUri) - a type that a hand has given such a callback would orphan every row
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$typeData		The type file after the write
		 *
		 *	@return 	mixed											false vetoes; the type file otherwise
		 */
		public static function callbackWrite( array &$appData, mixed &$typeData ): mixed {

			if( is_array( $typeData ) === false )
				return $typeData;

			$write = \Nino\Elements::writing( $appData );

			if( is_array( $write ) === true && is_string( $write['previousUri'] ?? null ) === true ) {
				trigger_error( self::veto( $appData, 'division-renamed', \Nino\Elements::getElementUriFromUri( $write['previousUri'] ) ) );
				return false;
			}

			$was = self::file( $appData );
			$before = self::bucketOf( $was );

			foreach( self::bucketOf( $typeData ) as $key => $fields ) {

				$key = (string) $key;

				if( isset( $before[$key] ) === false && preg_match( Projects::PHASE_KEY, $key ) !== 1 ) {
					trigger_error( self::veto( $appData, 'division-key', $key ) );
					return false;
				}

				if( array_key_exists( 'order', $fields ) === true && ( $before[$key]['order'] ?? null ) !== $fields['order'] && Projects::phaseOrderOk( $fields['order'] ) === false ) {
					trigger_error( self::veto( $appData, 'division-order', $key, (string) Projects::PHASE_ORDER ) );
					return false;
				}
			}

			foreach( $typeData as $locale => $bucket ) {

				if( $locale === '*' || is_array( $bucket ) === false )
					continue;

				foreach( $bucket as $key => $fields ) {

					$title = is_array( $fields ) === true ? ( $fields['title'] ?? null ) : null;

					if( is_string( $title ) === true && $title !== ( $was[$locale][$key]['title'] ?? null ) && Projects::phaseTitleOk( $title ) === false ) {
						trigger_error( self::veto( $appData, 'division-title', (string) $key, (string) Projects::PHASE_TITLE ) );
						return false;
					}
				}
			}

			return $typeData;
		}

		/**
		 *	The notification of the kernel that an element was written or deleted ('/nino/elements/committed'): a division that is written or deleted makes the list be read anew
		 *
		 *	@param		array 		&$appData
		 *	@param		mixed			&$change			operation, type and uri
		 *
		 *	@return 	void
		 */
		public static function callbackCommitted( array &$appData, mixed &$change ): void {

			if( is_array( $change ) === true && ( $change['type'] ?? '' ) === self::TYPE )
				self::forget( $appData );
		}

		/**
		 *	How many phases name a division: the phase carries it in the field division, the same in all languages ('' is every division, and a phase without the field is one for every division)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	int
		 */
		private static function phasesOf( array &$appData, string $key ): int {

			$file = \Nino\Filesystem::getFileContent( $appData, self::PHASE_FILE, [] );

			return count( array_filter( is_array( $file ) === true ? self::bucketOf( $file ) : [], static fn( array $fields ): bool => ( $fields['division'] ?? '' ) === $key ) );
		}

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											The type file as it is stored; none where it is not there
		 */
		private static function file( array &$appData ): array {

			$file = \Nino\Filesystem::getFileContent( $appData, self::FILE, [] );

			return is_array( $file ) === true ? $file : [];
		}

		/**
		 *	@param		array 		$typeData
		 *
		 *	@return 	array											key => fields of the bucket for all (a division has no field per language but its title)
		 */
		private static function bucketOf( array $typeData ): array {

			$bucket = is_array( $typeData['*'] ?? null ) === true ? $typeData['*'] : [];
			unset( $bucket['*'] );

			return array_filter( $bucket, 'is_array' );
		}

		/**
		 *	What was read for the request: the answer is kept with the question it was read for, so that a second request in the same process (a test, a worker) never gets the answer of the first
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *	@param		callable	$read
		 *
		 *	@return 	array
		 */
		private static function remember( array &$appData, string $key, callable $read ): array {

			if( array_key_exists( $key, $appData[self::LOOKUPS] ?? [] ) === true )
				return $appData[self::LOOKUPS][$key];

			return $appData[self::LOOKUPS][$key] = $read();
		}

		/**
		 *	A word of a package as one line of plain text, cut to a length
		 *
		 *	@param		mixed			$text
		 *
		 *	@return 	string
		 */
		private static function line( mixed $text ): string {

			return mb_substr( trim( (string) preg_replace( '/\s{2,}/u', ' ', (string) preg_replace( '/[\x{0}-\x{1F}\x{7F}-\x{9F}\x{2028}\x{2029}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', is_string( $text ) === true ? $text : '' ) ) ), 0, self::WHY, 'UTF-8' );
		}

		/**
		 *	The sentence a veto of the core gives: a word of the surface (veto.<name>) in the language of the request, with the values put in
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name
		 *	@param		string		...$values
		 *
		 *	@return 	string
		 */
		private static function veto( array &$appData, string $name, string ...$values ): string {

			return vsprintf( Surface\Texts::word( $appData, 'veto.'. $name ), $values );
		}
	}
}

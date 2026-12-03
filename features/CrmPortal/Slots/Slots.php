<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	/**
	 *	Slots		The places where another package enters what it shows or asks in the portal, entered from its own init() once the portal is on (Crm::featureOn( $appData, 'crm-portal' )); a package that is not there
	 *							has no entry, and the portal runs without it. A point is entered with add() - the same description again is as good as the first time, a key another package has is refused, with a warning -
	 *							and read with list() and find(); the order is the rank, 500 by default, then the order they were entered in. The portal names no package: what it asks of an entry it asks through the
	 *							callable the package gave, which has to be a method of a class of the package that enters it (Register::owned()).
	 *
	 *							The points the server needs: ready - a condition the client has to meet before it reads the pages, the data a package needs of it (key, ready( &$appData, array $client ): bool).
	 *							A condition that does not answer true - it says no, it throws, it answers what is no flag - is not met: the client is asked for its data, and a warning says why (a condition that cannot be told is never
	 *							taken for a condition that holds) - and owned: the paths below which a package has endpoints that the client uses on the host of the portal (key, prefixes: a list of paths such as /.files), which the host
	 *							of the portal answers for the client and turns away on every other name it has set.
	 *
	 *							What an entry names is a package's own word, not checked against the others: a card with the key projects, action or fresh stands beside the portal's, a hold with a key another package holds is answered for by
	 *							the one who enters it, and a text key may be one of the portal's - the packages of one project are the owner's own (the same holds for the root of words and the files of a style).
	 *
	 *							The points of the surface: area (a page in the navigation), style and script (a file for the bundles), words (a root of texts), headAction (a button in the head of a page) and block (a block of the page of
	 *							the data) - and the points of the start page and of the page of a project:
	 *								card		a card of the start page: key, icon, title (a text), content( &$appData, array &$context ): string, rank, accent
	 *								action	rows that ask the client to do something, in the card of that name: key, rows( &$appData, array &$context ): array of title, href and optional meta, extra, pill, important
	 *								tile		a key figure over the cards: key, label (a text), tile( &$appData, array &$context ): ?array of href, value and optional sub, warn; rank, solo
	 *								fresh		what came in since the last visit: key, words (one and many, texts with a number in them), count( &$appData, array $client ): int, href( &$appData, array $client ): string; rank, fact (one and many, for the greeting)
	 *								pill		a count beside each project of the list: key, word (the stem of two texts, <stem>-one and <stem>-many), counts( &$appData, array $client ): array of project id => count and last day; guest, rank
	 *								need		what the client has to do in a project: key, items( &$appData, array $client, array $project, array &$context ): string; rank
	 *								fact		a line of the details of a project: key, label (a text), value( &$appData, array $client, array $project, array &$context ): string; rank
	 *								button	a button of a project: key, button( &$appData, array $client, array $project, array &$context ): string; rank
	 *								hold		the sentence that stands where the files of a project are held back: key (the key of the hold the core names), note( &$appData, array $project, array $held ): array of text and optional href, link
	 *								tab			a tab of the page of a project: key, word (a text), content( &$appData, array $client, array $project, array &$context ): string; rank, icon, count, fresh, when, claims
	 *								gather	what a package reads once for a page: key, page (start or project), load( &$appData, array $client, ?array $project ): mixed, which a card, a tile or a tab finds in $context['packages'][ key ]
	 *								fragment	a piece of a page that the page asks for on its own: key, answer( &$appData, array $client, array $query ): ?string, served at the route of the fragments for a client that may read the pages
	 *								icon		a picture for the icons of the surface: key, name, parts (a list of [ tag, attributes ] of Lucide's shapes)
	 *
	 *	@package						Dape/Nino
	 */
	class Slots {

		/**	The points, each with the fields a description has beyond package and key: name => [ field => the number of arguments of the callable it holds, or 0 for a plain field ] and the references among them	*/
		public const array POINTS = [
			'ready' => [ 'ready' => [ 2, [ 0 ] ] ],
			'owned' => [ 'prefixes' => null ],
			'area' => [ 'icon' => null, 'uri' => null ],
			'style' => [ 'file' => null ],
			'script' => [ 'file' => null ],
			'words' => [ 'root' => null ],
			'headAction' => [ 'area' => null, 'button' => [ 2, [ 0 ] ] ],
			'block' => [ 'page' => null, 'content' => [ 3, [ 0 ] ] ],
			'card' => [ 'icon' => null, 'title' => null, 'content' => [ 2, [ 0, 1 ] ] ],
			'action' => [ 'rows' => [ 2, [ 0, 1 ] ] ],
			'tile' => [ 'label' => null, 'tile' => [ 2, [ 0, 1 ] ] ],
			'fresh' => [ 'words' => null, 'count' => [ 2, [ 0 ] ], 'href' => [ 2, [ 0 ] ] ],
			'pill' => [ 'word' => null, 'counts' => [ 2, [ 0 ] ] ],
			'need' => [ 'items' => [ 4, [ 0, 3 ] ] ],
			'fact' => [ 'label' => null, 'value' => [ 4, [ 0, 3 ] ] ],
			'button' => [ 'button' => [ 4, [ 0, 3 ] ] ],
			'hold' => [ 'note' => [ 3, [ 0 ] ] ],
			'tab' => [ 'word' => null, 'content' => [ 4, [ 0, 3 ] ] ],
			'gather' => [ 'page' => null, 'load' => [ 3, [ 0 ] ] ],
			'fragment' => [ 'answer' => [ 3, [ 0 ] ] ],
			'icon' => [ 'name' => null, 'parts' => null ],
		];

		/**	The fields a point may have besides the ones it needs: rank (the order, 500 where none is given) for the points the surface draws, and for an area what is asked of the entry besides - also (more pages it is the current one for), when and dot (callables of ( &$appData, array $client ): bool)	*/
		public const array OPTIONAL = [
			'area' => [ 'rank' => null, 'also' => null, 'when' => [ 2, [ 0 ] ], 'dot' => [ 2, [ 0 ] ] ],
			'style' => [ 'rank' => null ],
			'script' => [ 'rank' => null ],
			'words' => [ 'rank' => null ],
			'headAction' => [ 'rank' => null ],
			'block' => [ 'rank' => null ],
			'card' => [ 'rank' => null, 'accent' => null ],
			'action' => [ 'rank' => null ],
			'tile' => [ 'rank' => null, 'solo' => null ],
			'fresh' => [ 'rank' => null, 'fact' => null ],
			'pill' => [ 'rank' => null, 'guest' => null ],
			'need' => [ 'rank' => null ],
			'fact' => [ 'rank' => null ],
			'button' => [ 'rank' => null ],
			'tab' => [ 'rank' => null, 'icon' => null, 'count' => [ 3, [ 0 ] ], 'fresh' => [ 3, [ 0 ] ], 'when' => [ 3, [ 0 ] ], 'claims' => [ 3, [ 0, 2 ] ] ],
		];

		/**	The rank of an entry that gives none	*/
		public const int RANK = 500;

		/**	The shape of a text a point names: a text of a package, in a part of its own	*/
		public const string TEXT = '~^/feature/[a-z0-9]+(?:-[a-z0-9]+)*/[a-z0-9]+(?:-[a-z0-9]+)*/[a-z0-9]+(?:-[a-z0-9]+)*$~D';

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
				is_string( $key ) === false || \Nino\Modules\Crm\Register::word( $key ) === false || ( $point === 'tab' && $key === 'overview' ) => 'key',
				array_diff( array_keys( $spec ), array_merge( [ 'package', 'key' ], array_keys( $fields ), array_keys( self::OPTIONAL[$point] ?? [] ) ) ) !== [] || array_diff( array_keys( $fields ), array_keys( $spec ) ) !== [] => 'fields',
				default => '',
			};

			// What is checked of a field is what the point says of it: a callable is a method of the package, a plain field is the shape the point asks
			foreach( $bad === '' ? $fields + ( self::OPTIONAL[$point] ?? [] ) : [] as $name => $callable )
				if( array_key_exists( $name, $spec ) === true && ( $callable === null ? self::plain( $appData, $point, $name, $spec[$name] ) === false : \Nino\Modules\Crm\Register::owned( $appData, (string) $package, $spec[$name], $callable[0], $callable[1] ) === false ) )
					$bad = $name;

			if( $bad === '' ) {

				// The same description again is as good as the first, whatever order its fields are written in
				$held = $appData[self::REGISTER][$point][$key] ?? null;

				// A picture is told by its name: the name another entry has is that entry's
				if( $point === 'icon' )
					foreach( (array) ( $appData[self::REGISTER]['icon'] ?? [] ) as $other => $entry )
						if( (string) $other !== (string) $key && ( $entry['name'] ?? '' ) === ( $spec['name'] ?? null ) )
							$bad = 'name';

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
		private static function plain( array &$appData, string $point, string $field, mixed $value ): bool {

			if( $field === 'rank' )
				return is_int( $value ) === true && $value >= 0 && $value <= 1000;

			if( $field === 'icon' && $point !== 'icon' )
				return is_string( $value ) === true && Icons::known( $appData, $value ) === true;

			if( in_array( $field, [ 'accent', 'solo', 'guest' ], true ) === true )
				return is_bool( $value );

			// The texts a point names: a text of a package, /feature/<key>/<part>/<name>, which the portal resolves in the language of the request
			if( in_array( $field, [ 'title', 'label', 'word' ], true ) === true )
				return is_string( $value ) === true && preg_match( self::TEXT, $value ) === 1;

			// What a card says of a number: one and many, or - for the greeting - a pair of texts as well
			if( in_array( $field, [ 'words', 'fact' ], true ) === true )
				return is_array( $value ) === true && array_keys( $value ) === [ 'one', 'many' ] && array_filter( $value, static fn( mixed $text ): bool => is_string( $text ) === false || preg_match( self::TEXT, $text ) !== 1 ) === [];

			if( $point === 'gather' && $field === 'page' )
				return in_array( $value, [ 'start', 'project' ], true );

			if( $point === 'icon' && $field === 'name' )
				return is_string( $value ) === true && preg_match( '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $value ) === 1 && strlen( $value ) <= 40 && isset( Icons::ICONS[$value] ) === false;

			if( $point === 'icon' && $field === 'parts' )
				return Icons::partsOk( $value );

			if( $point === 'area' && $field === 'uri' )
				return is_string( $value ) === true && Pages::inside( $value ) === true;

			if( $point === 'area' && $field === 'also' )
				return is_array( $value ) === true && array_is_list( $value ) === true && count( $value ) <= 10 && array_filter( $value, static fn( mixed $uri ): bool => is_string( $uri ) === false || Pages::inside( $uri ) === false ) === [];

			if( $point === 'headAction' && $field === 'area' )
				return is_string( $value ) === true && Pages::inside( $value ) === true;

			if( $point === 'block' && $field === 'page' )
				return in_array( $value, [ 'my-data' ], true );

			// The root of words and the file of a style or a script are the shape of a path and not tied to the package that enters them: a package may name /feature/crm-portal/ or a file of another package. That is allowed on purpose - the packages of one project are the owner's
			// own, a package that enters a root of words is how another one gets its texts drawn, and a file must be in /features/<Name>/ and there (style() and script() look); what a package must not do is write outside these two folders
			if( $point === 'words' && $field === 'root' )
				return is_string( $value ) === true && preg_match( '#^/feature/[a-z0-9]+(?:-[a-z0-9]+)*/$#D', $value ) === 1;

			// A file of a package, as a path of the project: /features/<Name>/... a style or a script, no dot segment
			if( in_array( $point, [ 'style', 'script' ], true ) === true && $field === 'file' )
				return is_string( $value ) === true && preg_match( '#^/features/[A-Za-z0-9-]+/[A-Za-z0-9._/-]+\.'. ( $point === 'style' ? 'css' : 'js' ). '$#D', $value ) === 1 && str_contains( $value, '..' ) === false;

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

			$entries = array_values( (array) ( $appData[self::REGISTER][$point] ?? [] ) );

			// The rank orders them, and the order they were entered in does for the same rank: usort() is stable
			usort( $entries, static fn( array $a, array $b ): int => ( $a['rank'] ?? self::RANK ) <=> ( $b['rank'] ?? self::RANK ) );

			return $entries;
		}

		/**
		 *	Whether a text of the portal's surface is one whose root a package entered for its words: the key is below /feature/<key>/ of an entry of the point words
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					A text key
		 *
		 *	@return 	bool
		 */
		public static function rooted( array &$appData, string $key ): bool {

			foreach( self::list( $appData, 'words' ) as $entry )
				if( str_starts_with( $key, (string) $entry['root'] ) === true )
					return true;

			return false;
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
		 *	Enter an entry of the navigation: key, icon, uri (the page it leads to) and, where it matters, rank, also, when and dot
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function area( array &$appData, array $spec ): bool {

			return self::add( $appData, 'area', $spec );
		}

		/**
		 *	Enter a style sheet the portal bundles into its own: key, file (a path of the project, /features/<Name>/...) and rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function style( array &$appData, array $spec ): bool {

			if( self::add( $appData, 'style', $spec ) === false )
				return false;

			// The file joins the bundle of the portal, which only the pages of the portal link; a file that is not there is no entry
			if( is_file( \Nino\Filesystem::path( $appData, (string) $spec['file'] ) ) === false ) {
				unset( $appData[self::REGISTER]['style'][(string) $spec['key']] );
				trigger_error( 'CrmPortal: an entry of the portal (style) was refused (file)', E_USER_WARNING );

				return false;
			}

			\Nino\Html::addAsset( $appData, '/.cache/crm-portal.css', (string) $spec['file'] );

			return true;
		}

		/**
		 *	Enter a script the portal bundles into its own: key, file (a path of the project, /features/<Name>/...) and rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function script( array &$appData, array $spec ): bool {

			if( self::add( $appData, 'script', $spec ) === false )
				return false;

			// The file joins the bundle of the portal, which only the pages of the portal link; a file that is not there is no entry
			if( is_file( \Nino\Filesystem::path( $appData, (string) $spec['file'] ) ) === false ) {
				unset( $appData[self::REGISTER]['script'][(string) $spec['key']] );
				trigger_error( 'CrmPortal: an entry of the portal (script) was refused (file)', E_USER_WARNING );

				return false;
			}

			\Nino\Html::addAsset( $appData, '/.cache/crm-portal.js', (string) $spec['file'] );

			return true;
		}

		/**
		 *	Enter the root of the texts of a package, in which {owner} is the name of the site: key, root (/feature/<key>/)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function words( array &$appData, array $spec ): bool {

			return self::add( $appData, 'words', $spec );
		}

		/**
		 *	Enter a button at the head of a page of an area: key, area (the Element-URI of the page), button( &$appData, array $client ): string
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function headAction( array &$appData, array $spec ): bool {

			return self::add( $appData, 'headAction', $spec );
		}

		/**
		 *	Enter a block on a page of the portal: key, page (my-data), content( &$appData, array $client, array $member ): string
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function block( array &$appData, array $spec ): bool {

			return self::add( $appData, 'block', $spec );
		}

		/**
		 *	Enter a card of the start page: key, icon, title, content( &$appData, array &$context ): string, and where it matters rank and accent
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function card( array &$appData, array $spec ): bool {

			return self::add( $appData, 'card', $spec );
		}

		/**
		 *	Enter rows of the card of what the client has to do: key, rows( &$appData, array &$context ): array, and rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function action( array &$appData, array $spec ): bool {

			return self::add( $appData, 'action', $spec );
		}

		/**
		 *	Enter a key figure over the cards: key, label, tile( &$appData, array &$context ): ?array, and rank and solo
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function tile( array &$appData, array $spec ): bool {

			return self::add( $appData, 'tile', $spec );
		}

		/**
		 *	Enter what came in since the last visit: key, words (one and many), count( &$appData, array $client ): int, href( &$appData, array $client ): string, and rank and fact
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function fresh( array &$appData, array $spec ): bool {

			return self::add( $appData, 'fresh', $spec );
		}

		/**
		 *	Enter a count beside each project of the list: key, word, counts( &$appData, array $client ): array, and guest and rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function pill( array &$appData, array $spec ): bool {

			return self::add( $appData, 'pill', $spec );
		}

		/**
		 *	Enter what the client has to do in a project: key, items( &$appData, array $client, array $project, array &$context ): string, and rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function need( array &$appData, array $spec ): bool {

			return self::add( $appData, 'need', $spec );
		}

		/**
		 *	Enter a line of the details of a project: key, label, value( &$appData, array $client, array $project, array &$context ): string, and rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function fact( array &$appData, array $spec ): bool {

			return self::add( $appData, 'fact', $spec );
		}

		/**
		 *	Enter a button of a project: key, button( &$appData, array $client, array $project, array &$context ): string, and rank
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function button( array &$appData, array $spec ): bool {

			return self::add( $appData, 'button', $spec );
		}

		/**
		 *	Enter the sentence where the files of a project are held back: key, note( &$appData, array $project, array $held ): array
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function hold( array &$appData, array $spec ): bool {

			return self::add( $appData, 'hold', $spec );
		}

		/**
		 *	Enter a tab of the page of a project: key, word, content( &$appData, array $client, array $project, array &$context ): string, and rank, icon, count, fresh, when and claims
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function tab( array &$appData, array $spec ): bool {

			return self::add( $appData, 'tab', $spec );
		}

		/**
		 *	Enter what a package reads once for a page: key, page (start or project), load( &$appData, array $client, ?array $project ): mixed
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function gather( array &$appData, array $spec ): bool {

			return self::add( $appData, 'gather', $spec );
		}

		/**
		 *	Enter a piece of a page the page asks for on its own: key, answer( &$appData, array $client, array $query ): ?string
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function fragment( array &$appData, array $spec ): bool {

			return self::add( $appData, 'fragment', $spec );
		}

		/**
		 *	Enter a picture for the icons of the portal: key, name, parts
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$spec					package, key and the fields of the point
		 *
		 *	@return 	bool
		 */
		public static function icon( array &$appData, array $spec ): bool {

			return self::add( $appData, 'icon', $spec );
		}

		/**
		 *	Whether what an entry of a package threw ends the page and not just the entry: a failure of the kernel ends the request, and so does a database that another process holds (the page answers that it is busy, see Chrome::guarded()).
		 *	Any other throw - a statement of the package that fails, a table that is not there - takes the entry out of the page, with a warning, as every throwing callable does
		 *
		 *	@param		\Throwable	$e
		 *
		 *	@return 	bool
		 */
		public static function rethrows( \Throwable $e ): bool {

			return $e instanceof \Nino\Failure || Write::busy( $e ) === true;
		}

		/**
		 *	The context of a page of the start or of a project: the client and the account, the page, the project and what the packages read once for it (the point gather). A package that cannot read what it
		 *	gathers is left out with a warning, and what a card or a tab asks for in $context['packages'] is then not there
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				As Clients::get() has it
		 *	@param		array 		$member				As Members::current() has it
		 *	@param		string		$page					start or project
		 *	@param		array|null	$project			The project of the page, null for the start
		 *
		 *	@return 	array											client, member, page, project and packages (the key of each entry => what it read)
		 */
		public static function context( array &$appData, array $client, array $member, string $page, ?array $project = null ): array {

			$context = [ 'client' => $client, 'member' => $member, 'page' => $page, 'project' => $project, 'packages' => [] ];

			foreach( self::list( $appData, 'gather' ) as $entry ) {

				if( $entry['page'] !== $page )
					continue;

				try {
					$context['packages'][(string) $entry['key']] = call_user_func_array( $entry['load'], [ &$appData, $client, $project ] );
				}
				catch( \Throwable $e ) {

					// A failure of the kernel ends the request; a database that is held is the answer of the page
					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: what a package reads for a page ('. $entry['key']. ') could not be read ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
				}
			}

			return $context;
		}

		/**
		 *	The rows of the entries of a point, by rank: the callable of each is asked with the context and answers a list; an entry that cannot say, or answers no list, is left out with a warning
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$point
		 *	@param		string		$field				The field that holds the callable
		 *	@param		array 		&$context
		 *
		 *	@return 	array											The lists of the entries one after the other, each row with the key of its entry
		 */
		public static function asked( array &$appData, string $point, string $field, array &$context ): array {

			$rows = [];

			foreach( self::list( $appData, $point ) as $entry ) {

				try {
					$answer = call_user_func_array( $entry[$field], [ &$appData, &$context ] );
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: an entry of the point '. $point. ' ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
					continue;
				}

				if( is_array( $answer ) === false ) {
					trigger_error( 'CrmPortal: an entry of the point '. $point. ' ('. $entry['key']. ') answered no list', E_USER_WARNING );
					continue;
				}

				foreach( $answer as $row )
					$rows[] = [ 'key' => $entry['key'], 'row' => $row ];
			}

			return $rows;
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

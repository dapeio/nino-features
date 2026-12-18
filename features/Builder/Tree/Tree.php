<?php
declare(strict_types=1);

namespace Nino\Modules\Builder {

	// A template as the Builder holds it: the tree \Nino\Markup reads, the blocks on its top level, the places where a text is read, and the one rule
	// that says what a person with the right "content" may change in it. Pure over the register: nothing is read from a file or written to one
	//
	// A node is as \Nino\Markup has it - 't', 'f' or 'n' with 's', 'a' and 'c' - without the offset 'o'. A tree that the Builder takes from a person is
	// canonical: it is what \Nino\Markup reads from what it writes, so that the position of a node on a page that is drawn from a draft - the dotted
	// indices of the trace - is the position of the node in the tree the person holds
	class Tree {

		// The most calls a template of the Builder holds, how deep a block may be, how long a fixed text may be and an id
		public const int MAX_CALLS = 2000;
		public const int MAX_TEXT = 1000;
		public const int MAX_ID = 64;
		public const int MAX_BLANKS = 2000;
		public const string ID = '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D';

		// What a source is written like: ~name, .field, and the type of elements a loop names as its first word
		private const string NAMED = '/^~[a-z0-9]+(?:-[a-z0-9]+)*$/D';
		private const string FIELD = '/^\.[A-Za-z][A-Za-z0-9_-]*$/D';
		private const string TYPE = '/^\/[a-z][a-z0-9_-]{0,63}$/D';
		private const string SHAPE = '/^[^\s\[\]\x00-\x1F\x7F]+$/D';

		// The word of a look: lower case letters, digits and hyphens, and it may begin with a digit (2col) - the rule of the register for the look of a component, which is no name of a component
		private const string LOOK = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';

		// The words of a mod: each of them written as a look, one blank between two
		private const string MOD = '/^[a-z0-9]+(?:-[a-z0-9]+)*(?: [a-z0-9]+(?:-[a-z0-9]+)*)*$/D';

		// What a block that is not a block says it is: free markup, or a call that has no schema
		public const string FREE = 'free';
		public const string CALL = 'call';

		/**
		 *	The nodes of a source without their offsets
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$source
		 *	@param		array			&$notes				(reference) What \Nino\Markup noticed
		 *
		 *	@return 	array
		 */
		public static function read( array &$appData, string $source, array &$notes = [] ): array {
			return self::strip( \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ), $notes ) );
		}

		/**
		 *	Where a source stops being read as it stands: the line where the reading noticed something it could not take, or the first byte where the source written from its nodes is not the
		 *	source. The one rule that says a template is read as it is written - the editor and the keeping refuse a template that is not, and the list of the frames says so for each
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$source
		 *	@param		array			$nodes				read( $source ) with its notes
		 *	@param		array			$notes				What \Nino\Markup noticed while reading
		 *
		 *	@return 	int|null									null where the template is read and written as it is
		 */
		public static function stops( array &$appData, string $source, array $nodes, array $notes ): ?int {

			$written = \Nino\Markup::write( $nodes, \Nino\Components::containers( $appData ) );

			if( $notes === [] && $written === $source )
				return null;

			return $notes !== [] ? (int) ( $notes[0]['offset'] ?? 0 ) : strspn( $source ^ $written, "\0" );
		}

		/**
		 *	The nodes without the offsets of the read
		 *
		 *	@param		array			$nodes
		 *
		 *	@return 	array
		 */
		public static function strip( array $nodes ): array {

			$clean = [];

			foreach( $nodes as $node ) {

				if( is_array( $node ) === false )
					continue;

				unset( $node['o'] );

				if( is_array( $node['c'] ?? null ) === true )
					$node['c'] = self::strip( $node['c'] );

				$clean[] = $node;
			}

			return $clean;
		}

		/**
		 *	What a tree from a person is written as, and the tree that stands for it: the source and the nodes read from it. A tree whose reading is not itself - a
		 *	node the notation cannot write, two texts in a row, a text that ends in a backslash - is none the Builder takes, nor is one with too many calls
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$tree
		 *
		 *	@return 	array|null								[ source, nodes ]
		 */
		public static function canonical( array &$appData, mixed $tree ): ?array {

			if( is_array( $tree ) === false || array_is_list( $tree ) === false )
				return null;

			$containers = \Nino\Components::containers( $appData );
			$source = \Nino\Markup::write( $tree, $containers );

			if( strlen( $source ) > \Nino\Modules\Template::MAX_BYTES )
				return null;

			$notes = [];
			$read = self::read( $appData, $source, $notes );

			if( $notes !== [] || json_encode( $read ) !== json_encode( $tree ) || self::count( $read ) > self::MAX_CALLS || self::blanks( $read ) === false )
				return null;

			return [ $source, $read ];
		}

		/**
		 *	Whether the blanks of a tree are layout: no text of nothing but blanks is longer than MAX_BLANKS, which is what a template written by hand has
		 *	between its calls by a wide margin
		 *
		 *	@param		array			$nodes
		 *
		 *	@return 	bool
		 */
		public static function blanks( array $nodes ): bool {

			foreach( $nodes as $node ) {

				if( isset( $node['t'] ) === true && strlen( $node['t'] ) > self::MAX_BLANKS && trim( $node['t'], " \t\r\n" ) === '' )
					return false;

				if( is_array( $node['c'] ?? null ) === true && self::blanks( $node['c'] ) === false )
					return false;
			}

			return true;
		}

		/**
		 *	How many calls a tree holds
		 *
		 *	@param		array			$nodes
		 *
		 *	@return 	int
		 */
		public static function count( array $nodes ): int {

			$count = 0;

			foreach( $nodes as $node )
				if( isset( $node['n'] ) === true )
					$count += 1 + ( is_array( $node['c'] ?? null ) === true ? self::count( $node['c'] ) : 0 );

			return $count;
		}

		/**
		 *	What a node of the top level is: a gap (text of blanks), free markup (any other text, a fill), a call that has no schema, or a block
		 *
		 *	@param		array			$node
		 *	@param		array			$registry			The schemas
		 *
		 *	@return 	string										'gap', self::FREE, self::CALL or 'block'
		 */
		public static function kind( array $node, array $registry ): string {

			if( isset( $node['n'] ) === true )
				return isset( $registry[$node['n']] ) === true ? 'block' : self::CALL;

			if( isset( $node['t'] ) === true && trim( (string) $node['t'], " \t\r\n" ) === '' )
				return 'gap';

			return self::FREE;
		}

		/**
		 *	The first attribute of a component that is an id: what the sources below a call are read under
		 *
		 *	@param		array			$schema
		 *
		 *	@return 	string										'' for none
		 */
		public static function idAttribute( array $schema ): string {

			foreach( (array) ( $schema['attributes'] ?? [] ) as $name => $declared )
				if( ( $declared['type'] ?? '' ) === 'id' )
					return (string) $name;

			return '';
		}

		/**
		 *	Whether a value is an id: a word, at most MAX_ID long
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	bool
		 */
		public static function isId( mixed $value ): bool {
			return is_string( $value ) === true && strlen( $value ) <= self::MAX_ID && preg_match( self::ID, $value ) === 1;
		}

		/**
		 *	The places where a call reads a value, in the order the register reads them, each with the position of the call in the tree
		 *
		 *	A source written ~name is the key /template/<template>/<id of the nearest call above that has one>/name, one written with a slash is as it is
		 *	written. Only a key of the namespace of the template that holds text is one the Builder writes ('editable'); a fixed text="..." is one too, with no key
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry			The schemas
		 *	@param		string		$template			The name of the template: page-home
		 *
		 *	@return 	array											[ [ path, name, kind, written, key, attribute, format, editable ], ... ] - kind text, image or link; 'fixed' for text="..."
		 */
		public static function sources( array $nodes, array $registry, string $template ): array {

			$found = [];
			self::_sources( $nodes, $registry, $template, '', '', 0, $found );

			return $found;
		}

		private static function _sources( array $nodes, array $registry, string $template, string $scope, string $path, int $depth, array &$found ): void {

			if( $depth > \Nino\Markup::MAX_DEPTH )
				return;

			foreach( $nodes as $at => $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				$here = $path === '' ? (string) $at : $path. '.'. $at;
				$inner = $scope;
				$schema = $registry[$node['n']] ?? null;

				if( $schema !== null ) {

					$given = is_array( $node['a'] ?? null ) === true ? $node['a'] : [];
					$idName = self::idAttribute( $schema );

					if( $idName !== '' && self::isId( $given[$idName] ?? null ) === true )
						$inner = (string) $given[$idName];

					$source = (string) ( $schema['source'] ?? 'none' );
					$format = is_string( $given['format'] ?? null ) === true && in_array( $given['format'], \Nino\Html::FORMATS, true ) === true ? $given['format'] : (string) ( $schema['format'] ?? 'plain' );

					if( $source !== 'none' ) {

						if( $source === 'text' && is_string( $given['text'] ?? null ) === true )
							$found[] = [ 'path' => $here, 'name' => $node['n'], 'kind' => 'fixed', 'written' => 'text', 'key' => '', 'attribute' => '', 'format' => $format, 'editable' => true ];
						else {

							$written = is_string( $node['s'] ?? null ) === true ? $node['s'] : '';
							$key = self::key( $written, $source, $template, $inner );

							if( $key !== null )
								$found[] = [ 'path' => $here, 'name' => $node['n'], 'kind' => $source, 'written' => $written, 'key' => $key, 'attribute' => '', 'format' => $format, 'editable' => $source === 'text' && self::own( $key, $template ) ];
						}
					}

					foreach( (array) ( $schema['attributes'] ?? [] ) as $attribute => $declared ) {

						if( in_array( $declared['type'] ?? '', [ 'text', 'image', 'link' ], true ) === false )
							continue;

						$written = is_string( $given[$attribute] ?? null ) === true ? $given[$attribute] : (string) ( $declared['default'] ?? '' );
						$key = self::key( $written, (string) $declared['type'], $template, $inner );

						if( $key !== null )
							$found[] = [ 'path' => $here, 'name' => $node['n'], 'kind' => (string) $declared['type'], 'written' => $written, 'key' => $key, 'attribute' => (string) $attribute, 'format' => 'plain', 'editable' => false ];
					}
				}

				if( is_array( $node['c'] ?? null ) === true )
					self::_sources( $node['c'], $registry, $template, $inner, $here, $depth + 1, $found );
			}
		}

		/**
		 *	The key a written source names
		 *
		 *	@param		string		$written
		 *	@param		string		$kind
		 *	@param		string		$template
		 *	@param		string		$scope
		 *
		 *	@return 	string|null
		 */
		public static function key( string $written, string $kind, string $template, string $scope ): ?string {

			if( $written === '' || ( $written[0] !== '~' && $written[0] !== '/' ) )
				return null;

			if( $written[0] === '/' )
				$key = $kind === 'link' ? '' : $written;
			else
				$key = $scope === '' || $written === '~' ? '' : '/template/'. $template. '/'. $scope. '/'. substr( $written, 1 );

			return $key !== '' && \Nino\Text::isGrammarKey( $key ) === true ? $key : null;
		}

		/**
		 *	Whether a key is in the namespace of a template: the only keys the Builder writes
		 *
		 *	@param		string		$key
		 *	@param		string		$template
		 *
		 *	@return 	bool
		 */
		public static function own( string $key, string $template ): bool {
			return str_starts_with( $key, '/template/'. $template. '/' ) === true && \Nino\Text::isGrammarKey( $key ) === true;
		}

		/**
		 *	The keys a source still reads or writes in its text: the sources, and every key of the namespace that is written out in it - a fill in free markup
		 *	reads one the sources do not tell of
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		string		$template
		 *	@param		string		$source				The written template
		 *
		 *	@return 	array											The keys
		 */
		public static function readKeys( array $nodes, array $registry, string $template, string $source ): array {

			$keys = [];

			foreach( self::sources( $nodes, $registry, $template ) as $entry )
				if( $entry['key'] !== '' )
					$keys[$entry['key']] = true;

			if( preg_match_all( '#/template/'. preg_quote( $template, '#' ). '/[a-z0-9/-]+#', $source, $found ) > 0 )
				foreach( $found[0] as $key )
					$keys[$key] = true;

			return array_keys( $keys );
		}

		/**
		 *	The names of the calls in a tree
		 *
		 *	@param		array			$nodes
		 *	@param		array			&$names				(reference) name => true
		 *
		 *	@return 	void
		 */
		public static function names( array $nodes, array &$names ): void {

			foreach( $nodes as $node )
				if( isset( $node['n'] ) === true ) {

					$names[$node['n']] = true;

					if( is_array( $node['c'] ?? null ) === true )
						self::names( $node['c'], $names );
				}
		}

		/**
		 *	What the screen knows of the calls of a tree: for each name the register has, its label, the icon of its type and the attribute that is its id
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *
		 *	@return 	array											name => [ 'label' => ..., 'icon' => name of an icon or '', 'id' => attribute or '', 'source' => text, image, link or none ]
		 */
		public static function known( array $nodes, array $registry ): array {

			$names = [];
			self::names( $nodes, $names );
			$known = [];

			foreach( array_keys( $names ) as $name )
				if( isset( $registry[$name] ) === true )
					$known[$name] = [ 'label' => $registry[$name]['label'], 'icon' => (string) ( $registry[$name]['icon'] ?? '' ), 'id' => self::idAttribute( $registry[$name] ), 'source' => (string) ( $registry[$name]['source'] ?? 'none' ) ];

			return $known;
		}

		/**
		 *	What the screen knows of one component to show its settings: its label, group, where it holds calls, what its source is, its attributes as the schema
		 *	declares them - with the options a method answered, and whether a method did - and its looks, the schema's and what the callbacks of the theme add, with the standard, and the additions the theme has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$registry
		 *	@param		string		$name
		 *
		 *	@return 	array											'label', 'group', 'icon', 'container', 'markup', 'side', 'loop', 'through', 'source', 'format', 'id', 'attributes', 'looks', 'lookLabels', 'standard', 'mods', 'modAxes'
		 */
		public static function schema( array &$appData, array $registry, string $name ): array {

			$schema = $registry[$name];
			$attributes = [];

			foreach( (array) ( $schema['attributes'] ?? [] ) as $attribute => $declared )
				$attributes[(string) $attribute] = [
					'type'				=> (string) $declared['type'],
					'label'				=> $declared['label'] ?? (string) $attribute,
					'hint'				=> $declared['hint'] ?? '',
					'default'			=> $declared['default'] ?? '',
					'options'			=> is_array( $declared['options'] ?? null ) === true ? array_values( $declared['options'] ) : null,
					'optionLabels'	=> is_array( $declared['optionLabels'] ?? null ) === true ? $declared['optionLabels'] : ( is_array( $declared['labels'] ?? null ) === true ? $declared['labels'] : null ),
					// Whether a method answered the options (the kernel writes optionLabels for that case only; a static choice keeps its words under labels, which the line above folds into optionLabels): the screen says of a stray value of such a choice that the thing is missing
					'listed'			=> is_array( $declared['optionLabels'] ?? null ) === true,
					'responsive'	=> ( $declared['responsive'] ?? false ) === true,
					'min'					=> $declared['min'] ?? null,
					'max'					=> $declared['max'] ?? null,
					// Whether the register writes it as a class of the component: a look, which a variant of a block may set
					'class'				=> ( $declared['class'] ?? false ) === true,
				];

			[ $looks, $standard, $lookLabels, $mods ] = self::looks( $appData, $name );

			return [
				'label'				=> $schema['label'],
				'group'				=> (string) ( $schema['group'] ?? '' ),
				'icon'				=> (string) ( $schema['icon'] ?? '' ),
				'container'		=> isset( $schema['offers'] ) === true && ( $schema['markup'] ?? false ) !== true,
				'markup'			=> ( $schema['markup'] ?? false ) === true,
				// The side of a page a block with this component as its root stands on - page, header or footer - and '' for a component that is no root: the screen asks it of the schema, no name
				'side'				=> \Nino\Blocks::wraps( $appData )[$name] ?? '',
				'loop'				=> self::_loops( $schema ),
				// Whether the component draws no element of its own and what it holds is taken as held by the container around it: the screen goes up past it to choose what a collection in it takes
				'through'			=> ( $schema['through'] ?? false ) === true,
				'preview'			=> (string) ( $schema['preview'] ?? '' ),
				'source'			=> (string) ( $schema['source'] ?? 'none' ),
				'format'			=> (string) ( $schema['format'] ?? '' ),
				'id'					=> self::idAttribute( $schema ),
				'attributes'	=> $attributes,
				'looks'		=> $looks,
				'lookLabels'	=> $lookLabels,
				'standard'		=> $standard,
				// The additions the theme has for the component: axis => its words, in the order of Components::MODS, only the axes the theme has a word of - an empty map for none, so the screen reads an object either way
				'mods'				=> $mods === [] ? new \stdClass() : $mods,
				// Word => axis of every word of Components::MODS, in its order, whatever the theme has: the axis of a word of a call that the theme does not have is told by this, the screen has no list of its own
				'modAxes'			=> self::_modAxes(),
			];
		}

		/**
		 *	The axis of each word of Components::MODS, in the order of MODS
		 *
		 *	@return 	array											word => axis
		 */
		private static function _modAxes(): array {

			$axes = [];

			foreach( \Nino\Components::MODS as $axis => $of )
				foreach( $of as $word )
					$axes[$word] = $axis;

			return $axes;
		}

		/**
		 *	Whether a component is a loop over elements: it holds nodes that it draws for each element, and it says which elements and how many - the sort, the window and the
		 *	query of a loop - as its attributes. A container that holds nodes and draws no element of its own (`through`) is not one of itself: a filter holds the loop that
		 *	is, and has neither of those attributes
		 *
		 *	@param		array			$schema				The schema the register has
		 *
		 *	@return 	bool
		 */
		private static function _loops( array $schema ): bool {

			$attributes = is_array( $schema['attributes'] ?? null ) === true ? $schema['attributes'] : [];

			return ( $schema['children'] ?? '' ) === 'nodes' && isset( $attributes['sort'] ) === true && isset( $attributes['limit'] ) === true && isset( $attributes['offset'] ) === true && isset( $attributes['query'] ) === true;
		}

		/**
		 *	The schemas of the calls of a tree, and of the names that are asked for besides
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		array			$more					Names to add
		 *
		 *	@return 	array											name => schema()
		 */
		public static function schemas( array &$appData, array $nodes, array $registry, array $more = [] ): array {

			$names = [];
			self::names( $nodes, $names );
			$out = [];

			foreach( array_merge( array_keys( $names ), $more ) as $name )
				if( isset( $registry[$name] ) === true )
					$out[(string) $name] = self::schema( $appData, $registry, (string) $name );

			return $out;
		}

		/**
		 *	The looks of a component, the standard one and the label of each that has one - as the register reads them: the schema's, what the callbacks of the
		 *	looks add, and the labels of both - and the additions the theme has for it, by axis
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name
		 *
		 *	@return 	array											[ the looks, the standard, look => label (a text or a locale => text map), axis => the words of that axis the component has, in the order of Components::MODS ]
		 */
		public static function looks( array &$appData, string $name ): array {

			$answer = \Nino\Components::looks( $appData, $name );
			$labels = [];

			foreach( $answer['looks'] as $word => $label )
				if( $label !== null )
					$labels[(string) $word] = $label;

			$mods = [];

			foreach( \Nino\Components::MODS as $axis => $of ) {

				$has = array_values( array_intersect( $of, $answer['mods'] ) );

				if( $has !== [] )
					$mods[$axis] = $has;
			}

			return [ array_map( 'strval', array_keys( $answer['looks'] ) ), $answer['standard'], $labels, $mods ];
		}

		/**
		 *	The node a position names, '0.1.0': the index in each level, the blanks counted
		 *
		 *	@param		array			$nodes
		 *	@param		string		$position
		 *
		 *	@return 	array|null
		 */
		public static function at( array $nodes, string $position ): ?array {

			if( preg_match( '/^\d+(?:\.\d+)*$/D', $position ) !== 1 )
				return null;

			$node = null;

			foreach( explode( '.', $position ) as $index ) {

				$node = $nodes[(int) $index] ?? null;

				if( is_array( $node ) === false )
					return null;

				$nodes = is_array( $node['c'] ?? null ) === true ? $node['c'] : [];
			}

			return $node;
		}

		/**
		 *	The names of the calls from the top of a tree down to the node a position names, the node itself last - the path the register asks for
		 *
		 *	@param		array			$nodes
		 *	@param		string		$position
		 *
		 *	@return 	array|null								null where the position names no call
		 */
		public static function route( array $nodes, string $position ): ?array {

			if( preg_match( '/^\d+(?:\.\d+)*$/D', $position ) !== 1 )
				return null;

			$names = [];

			foreach( explode( '.', $position ) as $index ) {

				$node = $nodes[(int) $index] ?? null;

				if( is_array( $node ) === false || is_string( $node['n'] ?? null ) === false )
					return null;

				$names[] = $node['n'];
				$nodes = is_array( $node['c'] ?? null ) === true ? $node['c'] : [];
			}

			return $names;
		}

		/**
		 *	A call as the first line of its notation: its name and attributes, with no content and no end
		 *
		 *	@param		array			$node
		 *	@param		array			$containers		As \Nino\Components::containers() answers
		 *
		 *	@return 	string
		 */
		public static function opening( array $node, array $containers ): string {

			$name = (string) ( $node['n'] ?? '' );
			$written = \Nino\Markup::write( [ [ 'c' => ( $containers[$name] ?? false ) === true ? [] : null ] + $node ], $containers );

			return ( $containers[$name] ?? false ) === true && str_ends_with( $written, '[/'. $name. ']' ) === true ? substr( $written, 0, -strlen( '[/'. $name. ']' ) ) : $written;
		}

		/**
		 *	What check() finds in a tree, as the screen says it: position => [ [ code, detail, and for a component of a feature that is off the name of the feature ], ... ] - the findings of the pieces that are locked and of the call of html
		 *	are left out, the screen shows those as locked
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes
		 *
		 *	@return 	array
		 */
		public static function findings( array &$appData, array $nodes ): array {

			$out = [];
			$skip = [ \Nino\Components::CODE_BARE, \Nino\Components::CODE_FREE, \Nino\Components::CODE_HTML ];

			$absent = null;

			foreach( \Nino\Components::check( $appData, $nodes ) as $position => $found )
				foreach( $found as $finding ) {

					if( in_array( $finding['code'], $skip, true ) === true )
						continue;

					// A component that no feature that is on brings is said with the feature that is off and has it, where there is one
					if( $finding['code'] === \Nino\Components::CODE_UNKNOWN && ( $absent ??= self::absent( $appData ) ) !== [] && isset( $absent[$finding['detail']] ) === true )
						$out[(string) $position][] = [ $finding['code'], $finding['detail'], $absent[$finding['detail']] ];
					else
						$out[(string) $position][] = [ $finding['code'], $finding['detail'] ];
				}

			return $out;
		}

		/**
		 *	The components that the features which are off bring, each with the name of its feature, as the manifest has it: a call of one is a name nobody registered
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											component => the name of the feature, a text or a locale => text map
		 */
		public static function absent( array &$appData ): array {

			$absent = [];

			foreach( \Nino\Features::all( $appData ) as $feature ) {

				if( $feature['active'] === true || is_dir( $feature['dir']. '/components' ) === false )
					continue;

				foreach( @scandir( $feature['dir']. '/components' ) ?: [] as $entry )
					if( $entry[0] !== '.' && preg_match( \Nino\Components::NAME, $entry ) === 1 && isset( $absent[$entry] ) === false && is_dir( $feature['dir']. '/components/'. $entry ) === true )
						$absent[$entry] = $feature['name'];
			}

			return $absent;
		}

		/**
		 *	A tree as a draft draws it: the source of each picture that has no file yet is the picture the kernel brings for it, so that the page shows what it will
		 *	have and nothing is written for it
		 *
		 *	@param		array			$nodes
		 *	@param		array			$sources			As sources() answers them for the nodes
		 *	@param		array			$pictures			key of a picture => the reference of the kernel's picture
		 *
		 *	@return 	array
		 */
		public static function shown( array $nodes, array $sources, array $pictures ): array {

			foreach( $sources as $entry )
				if( $entry['kind'] === 'image' && isset( $pictures[$entry['key']] ) === true )
					$nodes = self::_put( $nodes, array_map( 'intval', explode( '.', (string) $entry['path'] ) ), (string) $entry['attribute'], (string) $pictures[$entry['key']] );

			return $nodes;
		}

		private static function _put( array $nodes, array $path, string $attribute, string $value ): array {

			$at = array_shift( $path );

			if( isset( $nodes[$at] ) === false )
				return $nodes;

			if( $path !== [] )
				$nodes[$at]['c'] = is_array( $nodes[$at]['c'] ?? null ) === true ? self::_put( $nodes[$at]['c'], $path, $attribute, $value ) : ( $nodes[$at]['c'] ?? null );
			else if( $attribute === '' )
				$nodes[$at]['s'] = $value;
			else
				$nodes[$at]['a'][$attribute] = $value;

			return $nodes;
		}

		/**
		 *	The ids of the ids a tree names, the first of them for each call that has any: what must be told apart. A second one is the answer, null where all differ
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *
		 *	@return 	string|null								The first id that stands twice
		 */
		public static function twice( array $nodes, array $registry ): ?string {

			$seen = [];

			return self::_twice( $nodes, $registry, $seen );
		}

		private static function _twice( array $nodes, array $registry, array &$seen ): ?string {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				if( isset( $registry[$node['n']] ) === true ) {

					$name = self::idAttribute( $registry[$node['n']] );
					$id = $name === '' ? '' : (string) ( $node['a'][$name] ?? '' );

					if( $id !== '' ) {

						if( isset( $seen[$id] ) === true )
							return $id;

						$seen[$id] = true;
					}
				}

				if( is_array( $node['c'] ?? null ) === true && ( $again = self::_twice( $node['c'], $registry, $seen ) ) !== null )
					return $again;
			}

			return null;
		}

		/**
		 *	The id the copy of an inner id has: it begins with the id of the new root and a hyphen, and what followed the old root and a hyphen follows it
		 *
		 *	@param		string		$id						The id inside the block
		 *	@param		string		$root					The id of the root it had
		 *	@param		string		$new					The id of the root of the copy
		 *
		 *	@return 	string
		 */
		public static function inner( string $id, string $root, string $new ): string {
			return str_starts_with( $id, $root. '-' ) === true ? $new. substr( $id, strlen( $root ) ) : $new. '-'. $id;
		}

		/**
		 *	Every id a tree names, and with $keys - the keys of the words and the slots of the page - every scope that stands in them: what a new id must not be
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		array			$keys
		 *
		 *	@return 	array											The ids
		 */
		public static function taken( array $nodes, array $registry, array $keys ): array {

			$taken = [];
			self::_taken( $nodes, $registry, $taken );

			foreach( $keys as $key )
				if( count( $parts = explode( '/', (string) $key ) ) === 5 )
					$taken[$parts[3]] = true;

			return array_keys( $taken );
		}

		private static function _taken( array $nodes, array $registry, array &$taken ): void {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				if( isset( $registry[$node['n']] ) === true ) {

					$name = self::idAttribute( $registry[$node['n']] );

					if( $name !== '' && is_string( $node['a'][$name] ?? null ) === true && $node['a'][$name] !== '' )
						$taken[$node['a'][$name]] = true;
				}

				if( is_array( $node['c'] ?? null ) === true )
					self::_taken( $node['c'], $registry, $taken );
			}
		}

		/**
		 *	What a person who may change the content of a page may do to its template - the one rule, for the draft, the save and the last state
		 *
		 *	The content of the blocks that stand there is theirs - the words, the pictures - and the build of the page is not: the top level of the new tree is the old one
		 *	but for the fixed texts of the calls. Every piece that is not a block - free markup, a call that has no schema - and every block, in number and order, to the byte
		 *	but for the fixed texts of its calls and the blanks round it (the layout) and for where a link goes (the value of an attribute that is a link, written as an address; see linked()),
		 *	stands where it stood: no block is put in, copied, moved or left out, and what is between two of them stays between them. The ids of the blocks are the old ones
		 *
		 *	@param		array			$old
		 *	@param		array			$new
		 *	@param		array			$registry			The schemas
		 *	@param		array|null	&$moved				Gets the new address of every link of a block that stands whose address is another (see linked())
		 *
		 *	@return 	string|null								What is refused: 'ids', 'free', 'block' or 'copy'; null where it is the old page made new
		 */
		public static function refused( array $old, array $new, array $registry, ?array &$moved = null ): ?string {

			$moved ??= [];

			if( self::twice( $new, $registry ) !== null )
				return 'ids';

			$kept = [ [], [] ];
			$runs = [ [ [] ], [ [] ] ];

			foreach( [ $old, $new ] as $at => $nodes )
				foreach( $nodes as $node ) {

					$kind = self::kind( $node, $registry );

					if( $kind === 'block' && self::_free( $node, $registry ) === false )
						$runs[$at][count( $runs[$at] ) - 1][] = $node;
					else if( $kind !== 'gap' ) {
						$kept[$at][] = isset( $node['t'] ) === true ? [ 't' => trim( $node['t'], " \t\r\n" ) ] : $node;
						$runs[$at][] = [];
					}
				}

			if( count( $kept[0] ) !== count( $kept[1] ) )
				return 'free';

			foreach( $kept[0] as $at => $piece ) {

				$other = $kept[1][$at];

				if( isset( $piece['n'] ) === true && isset( $registry[$piece['n']] ) === true ? ( isset( $other['n'] ) === false || self::_alike( $piece, $other, $registry, [ self::_id( $piece, $registry ), self::_id( $piece, $registry ) ] ) === false ) : json_encode( $piece ) !== json_encode( $other ) )
					return 'free';
			}

			if( count( $runs[0] ) !== count( $runs[1] ) )
				return 'block';

			foreach( $runs[0] as $run => $olds ) {

				if( count( $olds ) !== count( $runs[1][$run] ) )
					return 'block';

				foreach( $olds as $at => $original ) {

					$ids = [ self::_id( $original, $registry ), self::_id( $runs[1][$run][$at], $registry ) ];

					if( $ids[0] !== $ids[1] || self::_alike( $original, $runs[1][$run][$at], $registry, $ids, $moved ) === false )
						return 'block';
				}
			}

			return null;
		}

		/**
		 *	What a person who may build may do to the template of a page - the rule for the draft, the save and the last state of that step, between the content's (refused()) and the design's (designed())
		 *
		 *	The pieces that are no blocks - free markup, a call that has no schema, a block that holds free markup, the calls of the head and the foot of the page and the choice of a frame - stay as
		 *	they are, to the byte but for the fixed texts of their calls, in number and order, and the head stays the first and the foot the last. Between them stand the blocks, and a block of
		 *	the new page is one of three: a block the old page has in that place of it - the same id, the old block to the byte but for the fixed texts and the blanks round it, put anywhere
		 *	among the blocks of its place, any of them left out -; a block that is new - the id is none of the page's and none of its words or slots - which is the template the library offers for the
		 *	block and the variant its root claims, or a copy of a block the old page has and keeps; or a block of the old page whose root carries the marks of another variant of the same block, which is
		 *	the template of that variant under the id it has. Nothing else is taken: no attribute, no source, no look, no call and no markup changes by any other way than the template of a
		 *	block says, but where a link of a block that stands goes (see linked())
		 *
		 *	@param		array			$old					The tree the page has
		 *	@param		array			$new					The tree that is asked for
		 *	@param		array			$registry			The schemas
		 *	@param		array			$taken				What the old page uses as an id, see taken()
		 *	@param		array			$claims				id of a root => the block as Library::block() answers it for the key and the variant the root claims: the blocks that were put in and the roots that were switched
		 *	@param		array|null	&$moved				Gets the new address of every link of a block that stands whose address is another (see linked())
		 *
		 *	@return 	string|null								What is refused: 'ids', 'free', 'frame', 'id' or 'built'; null where the page is the old one built anew
		 */
		public static function built( array $old, array $new, array $registry, array $taken, array $claims, ?array &$moved = null ): ?string {

			$moved ??= [];

			if( self::twice( $new, $registry ) !== null )
				return 'ids';

			$kept = [ [], [] ];
			$runs = [ [ [] ], [ [] ] ];

			foreach( [ $old, $new ] as $at => $nodes )
				foreach( $nodes as $node ) {

					$kind = self::kind( $node, $registry );
					$framed = ( ( $node['n'] ?? '' ) === 'template' && in_array( $node['s'] ?? '', self::FRAME_CALLS, true ) === true ) || self::frameChoice( $node ) !== null;

					if( $kind === 'block' && $framed === false && self::_free( $node, $registry ) === false )
						$runs[$at][count( $runs[$at] ) - 1][] = $node;
					else if( $kind !== 'gap' ) {
						$kept[$at][] = isset( $node['t'] ) === true ? [ 't' => trim( $node['t'], " \t\r\n" ) ] : $node;
						$runs[$at][] = [];
					}
				}

			if( count( $kept[0] ) !== count( $kept[1] ) )
				return 'free';

			foreach( $kept[0] as $at => $piece ) {

				$other = $kept[1][$at];

				if( isset( $piece['n'] ) === true && isset( $registry[$piece['n']] ) === true ? ( isset( $other['n'] ) === false || self::_alike( $piece, $other, $registry, [ self::_id( $piece, $registry ), self::_id( $piece, $registry ) ] ) === false ) : json_encode( $piece ) !== json_encode( $other ) )
					return 'free';
			}

			if( self::_framed( self::unframed( $old ), self::unframed( $new ) ) === null )
				return 'frame';

			// A block is new where its id is none of the old page's; the ids of the old page, wherever they stand. The original of a copy stays in the page: a block put under another id and
			// the old one taken out is a change of the id, which is the design's
			$here = self::taken( $old, $registry, [] );
			$all = array_merge( ...$runs[0] );
			$stays = array_map( fn( array $node ): string => self::_id( $node, $registry ), array_merge( ...$runs[1] ) );

			foreach( $runs[1] as $run => $nodes ) {

				$was = [];

				foreach( $runs[0][$run] as $original )
					$was[self::_id( $original, $registry )][] = $original;

				foreach( $nodes as $node ) {

					$id = self::_id( $node, $registry );
					$template = isset( $claims[$id] ) === true && $id !== '' ? ( $claims[$id]['tree'][0] ?? null ) : null;
					$original = null;

					// The block the old page has under this id in this place, or without an id the first of those that is the same
					foreach( $was[$id] ?? [] as $at => $candidate ) {

						$seen = [];

						if( $id !== '' || self::_alike( $candidate, $node, $registry, [ '', '' ], $seen ) === true ) {
							$original = $candidate;
							unset( $was[$id][$at] );
							break;
						}
					}

					if( $original !== null ) {

						$marksOld = self::marks( $original );
						$marksNew = self::marks( $node );

						// The root of another variant of its block: the template of that variant under the id the root has
						if( $template !== null && $marksOld !== null && $marksNew !== null && $marksOld['block'] === $marksNew['block'] && $marksOld['variant'] !== $marksNew['variant'] )
							$like = self::likeBlock( $node, $template, $registry );
						else
							$like = self::_alike( $original, $node, $registry, [ $id, $id ], $moved );

						if( $like === false )
							return 'built';

						continue;
					}

					// An id the old page has in another place - a block moved across what is not a block - is no new block, and one without an id is none that can be told from another
					if( $id === '' || in_array( $id, $here, true ) === true )
						return 'built';

					if( $template !== null ) {

						if( self::likeBlock( $node, $template, $registry ) === false )
							return 'built';

						continue;
					}

					$copy = false;

					foreach( $all as $candidate )
						if( self::likeBlock( $node, $candidate, $registry ) === true && in_array( self::_id( $candidate, $registry ), $stays, true ) === true ) {
							$copy = true;
							break;
						}

					if( $copy === false )
						return 'built';
				}

				// What is left of the old blocks of this place is left out
			}

			// No id of the new page is one that the words and the pictures of the old page stand under, or a word that is none
			foreach( self::taken( $new, $registry, [] ) as $id )
				if( in_array( $id, $here, true ) === false && ( self::isId( $id ) === false || in_array( $id, $taken, true ) === true ) )
					return 'id';

			return null;
		}

		/**
		 *	What a person who may design may do to a template: the new tree differs from the old as far as it likes, in what the register
		 *	holds, and in nothing else. The register is asked of both (\Nino\Components::check()) and the new tree may have nothing against it that the old one had not
		 *	by the same name and attributes - but for a look the active mix has not got, which is a hint for each step. Free markup and calls without a schema - and the call of html and what it holds - are
		 *	pieces of the old tree to the byte, and the pieces that follow one another are one unit - but for a call of a frame that follows another, which is a unit of its
		 *	own, so that the first block of an empty page goes between the header and the footer - : it stays in its container, whole and in its order, and is moved
		 *	or taken out as a whole, never split, never put in another container, never made twice. No id stands twice, a new id is no id of the page and has no
		 *	words or slots. An address that runs a script or leaves the site and a textfill in a value are the old ones or none, where old means the same attribute of
		 *	a call of the same name. A target a person changes names a page that exists; one that the old tree holds at a call of the same name and the same attribute, or that the
		 *	template of a block put in holds there and that stands inside the root of that block, is held to the form of a target only, and so is every target of a last state brought back.
		 *	The size, the number of calls and the depth are the canonical reading's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$old					The tree the page has
		 *	@param		array			$new					The tree that is asked for
		 *	@param		array			$registry
		 *	@param		array			$taken				What the old page uses as an id, see taken()
		 *	@param		array			$claims				The blocks of the library the page claims to put in, by id, each with its template as 'tree'
		 *	@param		bool			$back					Whether the new tree is a last state brought back: every target it holds is held to the form of a target only
		 *
		 *	@return 	string|null								What is refused: 'ids', 'html', 'free', 'unit', 'check', 'link', 'value', 'look', 'mod', 'image' or 'id'; null where the tree is taken
		 */
		public static function designed( array &$appData, array $old, array $new, array $registry, array $taken, array $claims = [], bool $back = false ): ?string {

			if( self::twice( $new, $registry ) !== null )
				return 'ids';

			// The call of the frame of a page - [frame /templates/frame-header-landing] - is the call of its head or of its foot with a choice in it: the choice is the server's to check, the
			// call is the same call as the scaffold's for every rule below
			if( self::framesRefused( $appData, $old, $new ) === true )
				return 'frame';

			// The line that chooses the look of the page - [page look="narrow"] - is the design's to write and to take out: the word is the theme's to say, and what is left of the page
			// is held to the rest of the rules without it, as a line that is no piece of the page
			if( self::looksRefused( $appData, $old, $new ) === true )
				return 'page';

			$old = self::unchosen( $old );
			$new = self::unchosen( $new );

			$old = self::unframed( $old );
			$new = self::unframed( $new );

			// The calls of the head and of the foot of the site are the page's frame: no step leaves them out, and where one is missing it is put back - once, and where it belongs
			$put = self::_framed( $old, $new );

			if( $put === null )
				return 'frame';

			$new = $put;
			$was = [];
			$now = [];
			$wasUnits = [];
			$nowUnits = [];
			self::_pieces( $old, $registry, $was, $wasUnits );
			self::_pieces( $new, $registry, $now, $nowUnits );
			$had = array_count_values( array_column( $was, 0 ) );

			foreach( $now as $piece ) {

				if( ( $had[$piece[0]] ?? 0 ) > 0 )
					$had[$piece[0]]--;
				else
					return $piece[1] === true ? 'html' : 'free';
			}

			$had = array_count_values( $wasUnits );

			foreach( $nowUnits as $unit ) {

				if( ( $had[$unit] ?? 0 ) > 0 )
					$had[$unit]--;
				else
					return 'unit';
			}

			$stood = array_count_values( self::_marks( $appData, $old ) );

			foreach( array_count_values( self::_marks( $appData, $new ) ) as $mark => $count )
				if( $count > ( $stood[$mark] ?? 0 ) )
					return 'check';

			if( self::_sourced( $appData, $old, $new, $registry ) === false )
				return 'source';

			// What stands and what a block brings may name a page the site has not: a target that the old tree holds at a call of the same name and the same attribute - a copy of a block keeps
			// it - is held to the form of a target only, and so is a target of the template of a block that is put in where the new tree holds it inside the root that came of that claim; a claim
			// with no root in the tree exempts nothing, and a target a person types is a page that exists. Inside the root only the calls the template has count - the same name and the same first word
			// -, whatever else a person gave the root: a block put in whose button reads another key than the template's is a typed change, and its target is a page that exists. A person who types a
			// target equal to a stale one that the page already holds at the same call and attribute is taken here (200) where the steps below refuse it (403); measured with a save that types
			// page:/gone into one button of a page whose other button holds page:/gone
			$stood = [];
			self::_values( $old, $registry, $stood );
			$stood = array_flip( array_column( array_filter( $stood, static fn( array $entry ): bool => $entry[2] === true ), 0 ) );
			$brought = [];

			foreach( $claims as $id => $block ) {

				if( ( $root = self::_root( $new, $registry, (string) $id ) ) === null )
					continue;

				$template = [];
				$held = [];
				self::_values( (array) ( $block['tree'] ?? [] ), $registry, $template );
				$calls = [];
				self::_calls( (array) ( $block['tree'] ?? [] ), $calls );
				self::_valuesOf( [ $root ], $calls, $registry, $held );
				$template = array_flip( array_column( array_filter( $template, static fn( array $entry ): bool => $entry[2] === true ), 0 ) );

				foreach( $held as $entry )
					if( $entry[2] === true && isset( $template[$entry[0]] ) === true )
						$brought[$entry[0]] = ( $brought[$entry[0]] ?? 0 ) + 1;
			}

			foreach( self::_fresh( $old, $new, $registry ) as [ $held, $value, $link, $picture, $look, $mod ] ) {

				if( str_contains( $value, '[[' ) === true )
					return 'value';

				// What a block brings is used up as it is met: a target typed beside it is one more than the block has
				$there = $back === false && isset( $stood[$held] ) === false;

				if( $there === true && ( $brought[$held] ?? 0 ) > 0 ) {

					$brought[$held]--;
					$there = false;
				}

				if( $link === true && self::linkTarget( $appData, $value, $there ) === false )
					return 'link';

				// A look is a word of the register: as long as a name may be and written as the register writes a look
				if( $look === true && ( strlen( $value ) > \Nino\Components::NAME_LENGTH || preg_match( self::LOOK, $value ) !== 1 ) )
					return 'look';

				// A mod is words written as a look, each as long as a name may be
				if( $mod === true && ( preg_match( self::MOD, $value ) !== 1 || max( array_map( 'strlen', explode( ' ', $value ) ) ) > \Nino\Components::NAME_LENGTH ) )
					return 'mod';

				// A picture is a place for a picture: the page draws none from an address, so a new one is no picture the page would show
				if( $picture === true && preg_match( '#^\s*(?:[a-z][a-z0-9+.\-]*:|//)#i', $value ) === 1 )
					return 'image';
			}

			$here = self::taken( $old, $registry, [] );

			foreach( self::taken( $new, $registry, [] ) as $id )
				if( in_array( $id, $here, true ) === false && ( self::isId( $id ) === false || in_array( $id, $taken, true ) === true ) )
					return 'id';

			return null;
		}

		/**
		 *	Whether the addresses that a person wrote in place of those of the links of the blocks that stand - the ones refused() and built() collect as $moved - go where the rule for a target
		 *	says: a page of the site written page:/path is one the site has. An address that stands, that a copy of a block brings or that a block put in brings is none of them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$moved				The new addresses, as refused() and built() give them
		 *
		 *	@return 	string|null								'link' for the first address that is no target; null where every address is taken
		 */
		public static function linked( array &$appData, array $moved ): ?string {

			foreach( $moved as $value ) {

				if( self::linkTarget( $appData, $value ) === false )
					return 'link';
			}

			return null;
		}

		/**
		 *	The values of the attributes of the calls of a new tree that the old tree did not hold - each value as often as the old tree held it is left out, whatever else changed
		 *
		 *	@param		array			$old
		 *	@param		array			$new
		 *	@param		array			$registry
		 *
		 *	@return 	array											The entries of _values()
		 */
		private static function _fresh( array $old, array $new, array $registry ): array {

			$known = [];
			$given = [];
			self::_values( $old, $registry, $known );
			self::_values( $new, $registry, $given );
			$known = array_count_values( array_column( $known, 0 ) );
			$fresh = [];

			foreach( $given as $entry ) {

				if( ( $known[$entry[0]] ?? 0 ) > 0 )
					$known[$entry[0]]--;
				else
					$fresh[] = $entry;
			}

			return $fresh;
		}

		/**
		 *	The call of a tree that carries an id, wherever it stands: the tree is searched whole. That is safe because what the root frees is only the values of the calls the template of the
		 *	claim has - _valuesOf() - so naming an element of the page the root of a claim frees no target of it
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		string		$id
		 *
		 *	@return 	array|null									The node, or null where no call of the tree has that id
		 */
		private static function _root( array $nodes, array $registry, string $id ): ?array {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === true && isset( $registry[$node['n']] ) === true && ( $name = self::idAttribute( $registry[$node['n']] ) ) !== '' && ( $node['a'][$name] ?? null ) === $id )
					return $node;

				if( is_array( $node['c'] ?? null ) === true && ( $found = self::_root( $node['c'], $registry, $id ) ) !== null )
					return $found;
			}

			return null;
		}

		/**
		 *	The calls of a tree, each by its name and its first word
		 *
		 *	@param		array			$nodes
		 *	@param		array			&$out					(reference) [ name, "\0" and first word => true, ... ]
		 *
		 *	@return 	void
		 */
		private static function _calls( array $nodes, array &$out ): void {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				$out[$node['n']. "\0". ( is_string( $node['s'] ?? null ) === true ? $node['s'] : '' )] = true;

				if( is_array( $node['c'] ?? null ) === true )
					self::_calls( $node['c'], $out );
			}
		}

		/**
		 *	The values of the attributes of the calls of a tree that are among the calls given, as _values() reads them
		 *
		 *	@param		array			$nodes
		 *	@param		array			$calls				As _calls() reads them
		 *	@param		array			$registry
		 *	@param		array			&$out					(reference) The entries of _values()
		 *
		 *	@return 	void
		 */
		private static function _valuesOf( array $nodes, array $calls, array $registry, array &$out ): void {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				if( isset( $calls[$node['n']. "\0". ( is_string( $node['s'] ?? null ) === true ? $node['s'] : '' )] ) === true )
					self::_values( [ array_merge( $node, [ 'c' => null ] ) ], $registry, $out );

				if( is_array( $node['c'] ?? null ) === true )
					self::_valuesOf( $node['c'], $calls, $registry, $out );
			}
		}

		// The calls a page has for the head and the foot of the site, by the template they name
		public const array FRAME_CALLS = [ '/templates/html-header', '/templates/html-footer' ];

		/**
		 *	The side and the choice a call of the frame of a page says - [frame /templates/frame-header-landing] -: the argument is the whole of what is read, in the form of a frame and of no
		 *	other, and the call has no attribute and holds nothing
		 *
		 *	@param		array			$node
		 *
		 *	@return 	array|null								[ 'header' or 'footer', 'default', 'none' or the word ]; null for a node that is no such call
		 */
		public static function frameChoice( array $node ): ?array {

			if( ( $node['n'] ?? '' ) !== 'frame' || is_string( $node['s'] ?? null ) === false || ( $node['a'] ?? [] ) !== [] || ( $node['c'] ?? null ) !== null )
				return null;

			if( preg_match( '#^/templates/frame-(header|footer)(?:-([a-z0-9]+(?:-[a-z0-9]+)*))?$#D', $node['s'], $found ) !== 1 )
				return null;

			$word = $found[2] ?? 'default';

			return $word === 'default' && isset( $found[2] ) === true || strlen( $word ) > \Nino\Modules\Builder\Store::FRAME_WORD_MAX ? null : [ $found[1], $word ];
		}

		/**
		 *	Whether the tree has a call of a frame that is none the site has: a call that is not in the old tree to the byte must be the call of a frame of the form - the standard one, none, or a
		 *	word of a frame that the site has - and the call that is there is left as it is
		 */
		public static function framesRefused( array &$appData, array $old, array $new ): bool {

			$was = [];

			foreach( $old as $node )
				if( ( $node['n'] ?? '' ) === 'frame' )
					$was[(string) json_encode( $node )] = ( $was[(string) json_encode( $node )] ?? 0 ) + 1;

			$words = [ 'header' => [], 'footer' => [] ];

			foreach( \Nino\Modules\Builder\Store::frames( $appData ) as $template )
				$words[(string) \Nino\Modules\Builder\Store::side( $template )][] = substr( $template, strlen( 'frame-'. \Nino\Modules\Builder\Store::side( $template ) ) + 1 );

			foreach( $new as $node ) {

				if( ( $node['n'] ?? '' ) !== 'frame' )
					continue;

				$code = (string) json_encode( $node );

				if( ( $was[$code] ?? 0 ) > 0 ) {
					$was[$code]--;
					continue;
				}

				$choice = self::frameChoice( $node );

				if( $choice === null || ( $choice[1] !== 'default' && $choice[1] !== 'none' && in_array( $choice[1], $words[$choice[0]], true ) === false ) )
					return true;
			}

			return false;
		}

		/**
		 *	The look a call chooses for the page - [page look="narrow"] -: the argument is the whole of what is read, in the form of the kernel's call (\Nino\Modules\Template::doPage()), exactly
		 *	one attribute, look, with a word of lower-case letters, digits and hyphens that starts with a letter, and no source and no content. Any other call of page is a piece of the page like
		 *	every call that has no schema
		 *
		 *	@param		array			$node
		 *
		 *	@return 	string|null								The word; null for a node that is no such call
		 */
		public static function lookChoice( array $node ): ?string {

			if( ( $node['n'] ?? '' ) !== 'page' || ( $node['s'] ?? '' ) !== '' || ( $node['c'] ?? null ) !== null || is_array( $node['a'] ?? null ) === false || array_keys( $node['a'] ) !== [ 'look' ] )
				return null;

			$look = $node['a']['look'];

			return is_string( $look ) === true && strlen( $look ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $look ) === 1 ? $look : null;
		}

		/**
		 *	Whether the tree has a call that chooses the look of the page and is none the site may have: a call of page that is not in the old tree to the byte must be the call of a look - a word
		 *	of the looks the theme brings, hidden or not - and there is at most one, or as many as the old tree has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$old
		 *	@param		array			$new
		 *
		 *	@return 	bool
		 */
		public static function looksRefused( array &$appData, array $old, array $new ): bool {

			$was = [];
			$chosen = 0;
			$stood = 0;

			foreach( $old as $node ) {

				if( ( $node['n'] ?? '' ) !== 'page' )
					continue;

				$was[(string) json_encode( $node )] = ( $was[(string) json_encode( $node )] ?? 0 ) + 1;
				$stood += self::lookChoice( $node ) === null ? 0 : 1;
			}

			$known = null;

			foreach( $new as $node ) {

				if( ( $node['n'] ?? '' ) !== 'page' )
					continue;

				$chosen += self::lookChoice( $node ) === null ? 0 : 1;
				$code = (string) json_encode( $node );

				if( ( $was[$code] ?? 0 ) > 0 ) {
					$was[$code]--;
					continue;
				}

				$known ??= \Nino\Components::pageLooks( $appData )['looks'];
				$word = self::lookChoice( $node );

				if( $word === null || array_key_exists( $word, $known ) === false )
					return true;
			}

			return $chosen > max( 1, $stood );
		}

		/**
		 *	The top level of a tree without the calls that choose the look of the page, for the rules that ask what the page is made of
		 *
		 *	@param		array			$nodes
		 *
		 *	@return 	array
		 */
		public static function unchosen( array $nodes ): array {
			return array_values( array_filter( $nodes, static fn( array $node ): bool => self::lookChoice( $node ) === null ) );
		}

		/**
		 *	The top level of a tree with every call of a frame read as the call of the scaffold of its side - the head or the foot - for the rules that ask where the head and the foot
		 *	are and what a page leaves of the pieces of the old one
		 */
		public static function unframed( array $nodes ): array {

			foreach( $nodes as $at => $node )
				if( ( $side = self::frameChoice( $node )[0] ?? null ) !== null ) {
					$nodes[$at]['n'] = 'template';
					$nodes[$at]['s'] = self::FRAME_CALLS[$side === 'header' ? 0 : 1];
				}

			return $nodes;
		}

		/**
		 *	The frame of a page - the call of its head and the call of its foot - as a person who designs leaves it: every call of the frame that the old tree has is in the new one,
		 *	and a call that the old tree has not may be put in, once: the head before everything but the words of the page, the foot behind everything. What was put in is taken out of
		 *	the tree that is returned, so that the rest of the rule is asked of what the person made and not of what the frame is
		 *
		 *	@param		array			$old
		 *	@param		array			$new
		 *
		 *	@return 	array|null								The new tree without the calls that were put back; null where a call of the frame is left out or put in where it does not belong
		 */
		private static function _framed( array $old, array $new ): ?array {

			$count = static function( array $nodes ): array {

				$list = [];

				foreach( $nodes as $node )
					if( ( $node['n'] ?? '' ) === 'template' && in_array( $node['s'] ?? '', self::FRAME_CALLS, true ) === true )
						$list[$node['s']] = ( $list[$node['s']] ?? 0 ) + 1;

				return $list;
			};
			$was = $count( $old );
			$now = $count( $new );

			foreach( $was as $call => $number )
				if( ( $now[$call] ?? 0 ) < $number )
					return null;

			foreach( $now as $call => $number )
				if( $number > max( 1, $was[$call] ?? 0 ) )
					return null;

			// The head stays the first call of the page and the foot the last, wherever they stand now: a page that has them elsewhere is saved as it is, and a page that has them in
			// their place keeps them there - between the blocks of a page there is no foot
			$stands = static function( array $nodes, string $call ): ?bool {

				foreach( $nodes as $at => $node )
					if( ( $node['n'] ?? '' ) === 'template' && ( $node['s'] ?? '' ) === $call ) {

						foreach( $nodes as $other => $between )
							if( isset( $between['n'] ) === true && ( $call === self::FRAME_CALLS[0] ? $other < $at : $other > $at ) )
								return false;

						return true;
					}

				return null;
			};

			foreach( array_keys( $was ) as $call )
				if( $stands( $old, $call ) === true && $stands( $new, $call ) !== true )
					return null;

			$out = [];
			$last = null;

			foreach( $new as $at => $node )
				if( ( $node['n'] ?? '' ) === 'template' && in_array( $node['s'] ?? '', self::FRAME_CALLS, true ) === true && isset( $was[$node['s']] ) === false ) {

					// The head stands before every call of the page, the foot behind them
					foreach( $new as $other => $between )
						if( ( $node['s'] === self::FRAME_CALLS[0] && $other < $at && isset( $between['n'] ) === true ) || ( $node['s'] === self::FRAME_CALLS[1] && $other > $at && isset( $between['n'] ) === true ) )
							return null;

					$last = $at;
				}
				else
					$out[] = $node;

			return $last === null ? $new : $out;
		}

		/**
		 *	The pieces of a tree that a person who designs does not write: free markup, a fill, a call that has no schema, and html with what it holds. A piece is the text without its blanks, or the node as it is written. The pieces that follow one another in a container,
		 *	with nothing but blanks between, are a unit - a call of a frame that follows another is the start of one of its own -; it is told by the container it stands in - the names of the calls it stands in, from the top of the page down, so that it never gets an ancestor it did not have: no loop, no other kind of container - and what it holds
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		array			&$pieces			(reference) [ [ the piece as it is compared, whether it is the call of html ], ... ]
		 *	@param		array			&$units				(reference) The units, each as a string
		 *	@param		string		$parent				The names of the calls the nodes stand in, from the top down
		 *
		 *	@return 	void
		 */
		private static function _pieces( array $nodes, array $registry, array &$pieces, array &$units, string $parent = '' ): void {

			$run = [];
			$framed = false;

			foreach( $nodes as $node ) {

				$piece = null;

				if( isset( $node['n'] ) === true ) {

					if( isset( $registry[$node['n']] ) === true && ( $registry[$node['n']]['markup'] ?? false ) !== true ) {

						if( $run !== [] )
							$units[] = (string) json_encode( [ $parent, $run ] );

						$run = [];
						$framed = false;

						if( is_array( $node['c'] ?? null ) === true )
							self::_pieces( $node['c'], $registry, $pieces, $units, $parent. '/'. $node['n'] );

						continue;
					}

					// A call of a frame that follows another is a unit of its own: the header and the footer are two units whether a block stands between them or not, so that the first
					// block of a page - the place between them is the only one an empty page has - splits no unit, and the last one taken out joins none
					if( $node['n'] === 'template' && $framed === true && $run !== [] ) {

						$units[] = (string) json_encode( [ $parent, $run ] );
						$run = [];
					}

					$piece = [ (string) json_encode( $node ), ( $registry[$node['n']]['markup'] ?? false ) === true ];
				}
				else if( isset( $node['f'] ) === true )
					$piece = [ (string) json_encode( $node ), false ];
				else if( isset( $node['t'] ) === true && trim( (string) $node['t'], " \t\r\n" ) !== '' )
					$piece = [ (string) json_encode( [ 't' => trim( (string) $node['t'], " \t\r\n" ) ] ), false ];

				if( $piece !== null ) {
					$pieces[] = $piece;
					$run[] = $piece[0];
					$framed = isset( $node['n'] ) === true && $node['n'] === 'template';
				}
			}

			if( $run !== [] )
				$units[] = (string) json_encode( [ $parent, $run ] );
		}

		/**
		 *	What the register has against a tree, as marks that do not depend on the place: the code, what it is about and - for a value that is none of its attribute's
		 *	and for an attribute that is none - the value, so that the same wrong value is the same mark wherever it stands and a new one is a new mark
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes
		 *
		 *	@return 	array											A list of marks, one for each finding
		 */
		private static function _marks( array &$appData, array $nodes ): array {

			$marks = [];

			foreach( \Nino\Components::check( $appData, $nodes ) as $position => $found ) {

				$node = self::at( $nodes, (string) $position ) ?? [];

				foreach( $found as $finding ) {

					// What is not in the register - html, a call without a schema, free markup - is the pieces' rule. A look the active mix has not got is a hint, never a
					// refusal, for any step of permission: the call keeps its word, the page draws the standard look, and a word that is drawn as nothing but a choice among the
					// register's own cannot carry anything onto the page. So a block of a theme that is not active is put in, saved, copied and restored like any other. An addition
					// the active theme lacks is the same: the call keeps its word of mod and the page draws no class for it
					if( in_array( $finding['code'], [ \Nino\Components::CODE_HTML, \Nino\Components::CODE_BARE, \Nino\Components::CODE_FREE, \Nino\Components::CODE_UNKNOWN, \Nino\Components::CODE_LOOK, \Nino\Components::CODE_MOD ], true ) === true )
						continue;

					$value = in_array( $finding['code'], [ \Nino\Components::CODE_OUTSIDE, \Nino\Components::CODE_FOREIGN ], true ) === true ? (string) json_encode( $node['a'][$finding['detail']] ?? null ) : '';
					$marks[] = $finding['code']. '|'. $finding['detail']. '|'. $value;
				}
			}

			return $marks;
		}

		/**
		 *	The places where a call names its value by a source - the first word of the call and each attribute of the type text, image or link that is written like
		 *	one - with what the place needs to say whether the source is one: the id above it, whose scope a ~name is read in, and the type of elements of the loop it
		 *	stands in, whose fields a .field is one of
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		string		$scope				The id of the nearest call above that has one
		 *	@param		string|null	$loop					The type of elements of the loop the nodes stand in
		 *	@param		array			&$out					(reference) [ [ call, attribute or '' for the first word, what is written, kind, scope, loop ], ... ]
		 *
		 *	@return 	void
		 */
		private static function _references( array $nodes, array $registry, string $scope, ?string $loop, array &$out ): void {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false || isset( $registry[$node['n']] ) === false )
					continue;

				$schema = $registry[$node['n']];
				$given = is_array( $node['a'] ?? null ) === true ? $node['a'] : [];
				$idName = self::idAttribute( $schema );
				$inner = $idName !== '' && self::isId( $given[$idName] ?? null ) === true ? (string) $given[$idName] : $scope;
				$source = (string) ( $schema['source'] ?? 'none' );

				// What a loop shows is a type of elements, and a type the project has. A call that holds nodes and has a source of its own - the table, whose first word is a text - is no loop:
				// the first word of a loop is its type because the loop has no source
				$loops = ( $schema['children'] ?? '' ) === 'nodes' && $source === 'none';

				if( $loops === true && is_string( $node['s'] ?? null ) === true && $node['s'] !== '' )
					$out[] = [ $node['n'], '', $node['s'], 'type', $inner, $loop ];

				// The text="..." of a call is its first word and no source: what it was before is not read
				if( $source !== 'none' && ( $source !== 'text' || is_string( $given['text'] ?? null ) === false ) && is_string( $node['s'] ?? null ) === true && $node['s'] !== '' )
					$out[] = [ $node['n'], '', $node['s'], $source, $inner, $loop ];

				foreach( (array) ( $schema['attributes'] ?? [] ) as $attribute => $declared )
					if( in_array( $declared['type'] ?? '', [ 'text', 'image', 'link' ], true ) === true && is_string( $given[$attribute] ?? null ) === true && $given[$attribute] !== '' && ( strpos( '~./', $given[$attribute][0] ) !== false || str_starts_with( $given[$attribute], 'page:' ) === true ) )
						$out[] = [ $node['n'], (string) $attribute, $given[$attribute], (string) $declared['type'], $inner, $loop ];

				// A loop is a call that holds calls and names a type of elements as its first word
				$type = $loops === true && is_string( $node['s'] ?? null ) === true && ( preg_match( self::TYPE, $node['s'] ) === 1 || isset( \Nino\Elements::PLACEHOLDERS[$node['s']] ) === true ) ? $node['s'] : $loop;

				if( is_array( $node['c'] ?? null ) === true )
					self::_references( $node['c'], $registry, $inner, $type, $out );
			}
		}

		/**
		 *	The fields of the elements of a type, with their types, as a source may name them: the three of every element and the ones its model has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$type					'/services'
		 *
		 *	@return 	array											field => type of the field - 'string' for the number, the uri and the slug of an element
		 */
		public static function fields( array &$appData, string $type ): array {

			$fields = [ 'id' => 'string', 'uri' => 'string', 'slug' => 'string' ];

			foreach( \Nino\Elements::getElementModel( $appData, $type ) as $name => $field )
				if( is_string( $name ) === true && preg_match( '/^[A-Za-z][A-Za-z0-9_-]*$/D', $name ) === 1 )
					$fields[$name] = (string) ( $field['type'] ?? 'string' );

			return $fields;
		}

		/**
		 *	Whether the account signed in may read the elements of the types of the project: the door of the Elements panel, the one check of what that panel lists and
		 *	finds - no type has a right of its own to be read. A loop draws its elements for every visitor of the page, so only such an account is offered the types and
		 *	may name one in a loop that is new; what a page holds already stays. Measured: an account of the builder alone looped the projects of the CRM onto a public page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	bool
		 */
		public static function readsTypes( array &$appData ): bool {
			return \Nino\Auth::checkPermission( $appData, \Nino\Modules\Elements\Admin::MANAGE_PERM );
		}

		/**
		 *	Whether a source is one: a name of the form ~word in a place that has an id above it, a key of four words, the address of a picture, or a field of the
		 *	loop the place stands in - a field of the type of that loop, and of a type that suits what is read there. A link takes an address as well, and a page of the
		 *	site written page:/path. What is written for a text or a picture and is none of these is no source
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$written
		 *	@param		string		$kind					text, image or link
		 *	@param		bool			$first				The first word of the call, and not an attribute
		 *	@param		string		$scope
		 *	@param		string|null	$loop
		 *
		 *	@return 	bool
		 */
		public static function sourced( array &$appData, string $written, string $kind, bool $first, string $scope, ?string $loop ): bool {

			if( $written === '' )
				return true;

			if( $kind === 'type' )
				// The type of example elements the kernel brings is one as well - a block that loops it is put in, and the person chooses what it shows after that.
				// Its name is none a type of the project has, so it is asked for by itself
				return isset( \Nino\Elements::PLACEHOLDERS[$written] ) === true || ( preg_match( self::TYPE, $written ) === 1 && \Nino\Elements::getElementModel( $appData, $written ) !== [] && self::readsTypes( $appData ) === true );

			// An attribute that is written like no reference - a space in it, a dot and no field - is the text it is
			if( $first === false && $written[0] !== '.' && preg_match( self::SHAPE, $written ) !== 1 )
				return true;

			if( $written[0] === '~' )
				return $scope !== '' && strlen( $written ) <= 1 + 2 * \Nino\Components::NAME_LENGTH && preg_match( self::NAMED, $written ) === 1;

			if( $written[0] === '.' ) {

				if( preg_match( self::FIELD, $written ) !== 1 )
					return $first === false;

				$fields = $loop === null ? [] : self::fields( $appData, $loop );
				$type = $fields[substr( $written, 1 )] ?? null;

				return $type !== null && ( $kind === 'image' ? $type === 'image' : in_array( $type, [ 'string', 'integer', 'double', 'boolean', 'date', 'datetime' ], true ) === true );
			}

			if( $written[0] === '/' )
				return $kind === 'link' || ( $kind === 'image' ? \Nino\Images::isSlotUri( $written ) === true : \Nino\Text::isGrammarKey( $written ) === true );

			return $first === false && $kind !== 'image';
		}

		/**
		 *	Whether a value may be where a link goes - the one rule for it, asked wherever a target can come from: the value of an attribute that is a link, the text of a
		 *	key such an attribute reads, the links of a block that is saved and of the block a page begins with. What is written is read as a browser reads it first - the
		 *	entities decoded, the blanks and control characters gone - and no target that runs a script (javascript:, data:, vbscript:) or goes to another host without
		 *	saying so (//host, \host) is one. A page of the site written page:/path is a page the site has, and no path climbs. A source (~name, .field) is no target and
		 *	has its own rule
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$value
		 *
		 *	@return 	bool
		 */
		public static function linkTarget( array &$appData, string $value, bool $there = true ): bool {

			if( $value === '' || $value[0] === '~' || preg_match( self::FIELD, $value ) === 1 )
				return true;

			$plain = $value;

			for( $round = 0; $round < 3; $round++ ) {

				$next = html_entity_decode( $plain, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

				if( $next === $plain )
					break;

				$plain = $next;
			}

			$plain = strtolower( (string) preg_replace( '/[\x00-\x20\x7F]+/u', '', $plain ) );

			if( preg_match( '#^(?:(?:javascript|data|vbscript):|[/\\\\]{2})#', $plain ) === 1 )
				return false;

			if( str_starts_with( $plain, 'page:' ) === false )
				return true;

			// A page is written as the register draws it - lower case, no slash at the end, then what the address may carry behind it, a query or a place on the page - or it is
			// not taken: a target that would be drawn as no link is none
			if( preg_match( '#^page:((?:/[a-z0-9._~-]+)+)(?:[?\#]\S*)?$#D', $value, $found ) !== 1 || str_contains( $found[1], '..' ) === true )
				return false;

			$path = $found[1];

			// What a block brings names a page the site may not have - the contact page of the blocks of Basis: the register draws no link for it
			// until the page is there, and that is no reason to keep the block from the site. A target a person sets is one that exists
			if( $there === false )
				return true;

			foreach( \Nino\Pages::all( $appData ) as $page )
				if( strtolower( rtrim( (string) $page['uri'], '/' ) ) === $path )
					return true;

			return false;
		}

		/**
		 *	Whether every link a tree holds goes to a target the rule takes - the value of each attribute that is a link and the first word of a call that reads an address
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *
		 *	@return 	bool
		 */
		public static function linksOk( array &$appData, array $nodes, array $registry, bool $there = true ): bool {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false || isset( $registry[$node['n']] ) === false )
					continue;

				$schema = $registry[$node['n']];

				if( ( $schema['source'] ?? 'none' ) === 'link' && is_string( $node['s'] ?? null ) === true && self::linkTarget( $appData, $node['s'], $there ) === false )
					return false;


				foreach( (array) ( $node['a'] ?? [] ) as $name => $value )
					if( is_string( $value ) === true && ( $schema['attributes'][$name]['type'] ?? '' ) === 'link' && self::linkTarget( $appData, $value, $there ) === false )
						return false;


				if( is_array( $node['c'] ?? null ) === true && self::linksOk( $appData, $node['c'], $registry, $there ) === false )
					return false;
			}

			return true;
		}

		/**
		 *	Whether every source a tree names that the old tree did not name - by the call, the attribute, what is written and the block it stands in - is a source (see sourced()). What stood
		 *	there is left as it is: the register draws it as it does. Neither a key of the wrong form nor a field outside a loop nor a field the type has no such field
		 *	of is written
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$old
		 *	@param		array			$new
		 *	@param		array			$registry
		 *
		 *	@return 	bool
		 */
		private static function _sourced( array &$appData, array $old, array $new, array $registry ): bool {

			$was = [];
			$now = [];
			self::_references( $old, $registry, '', null, $was );
			self::_references( $new, $registry, '', null, $now );
			$copies = self::_copies( $old, $new, $registry );
			$had = array_count_values( array_map( static fn( array $reference ): string => $reference[0]. "\0". $reference[1]. "\0". $reference[2]. "\0". $reference[4], $was ) );
			$used = [];

			foreach( $now as [ $name, $attribute, $written, $kind, $scope, $loop ] ) {

				// What the old tree read at a call is known to that call and to the copies of the block it stands in - the copy has the scope of its own id - and to no other call
				$mark = $name. "\0". $attribute. "\0". $written. "\0";
				$used[$mark. $scope] = ( $used[$mark. $scope] ?? 0 ) + 1;

				if( $used[$mark. $scope] <= ( $had[$mark. ( $copies[$scope] ?? $scope )] ?? 0 ) )
					continue;

				if( self::sourced( $appData, $written, $kind, $attribute === '', $scope, $loop ) === false )
					return false;
			}

			return true;
		}

		/**
		 *	Which id of a block that is new is which id of the block of the old tree that it is a copy of, and of the calls inside it
		 *
		 *	@param		array			$old
		 *	@param		array			$new
		 *	@param		array			$registry
		 *
		 *	@return 	array											id of the copy => id of the original
		 */
		private static function _copies( array $old, array $new, array $registry ): array {

			$here = self::taken( $old, $registry, [] );
			$pairs = [];

			foreach( $new as $node )
				if( isset( $node['n'] ) === true && ( $id = self::_id( $node, $registry ) ) !== '' && in_array( $id, $here, true ) === false )
					foreach( $old as $original )
						if( isset( $original['n'] ) === true && self::likeBlock( $node, $original, $registry ) === true ) {
							$pairs += self::pairs( $original, $node, $registry );
							break;
						}

			return $pairs;
		}

		/**
		 *	The values of the attributes of the calls of a tree that have a schema, each with the name of the call and of the attribute - which is what makes it
		 *	known - and whether the attribute is a link and whether it is a picture
		 *
		 *	@param		array			$nodes
		 *	@param		array			$registry
		 *	@param		array			&$out					(reference) [ [ call, attribute and value as one string, value, link, picture, look, mod ], ... ]
		 *
		 *	@return 	void
		 */
		private static function _values( array $nodes, array $registry, array &$out ): void {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false || isset( $registry[$node['n']] ) === false )
					continue;

				// The first word of a call that reads an address is held to the same rule as the value of an attribute that does
				if( is_string( $node['s'] ?? null ) === true && $node['s'] !== '' && ( $registry[$node['n']]['source'] ?? 'none' ) === 'link' )
					$out[] = [ $node['n']. "\0\0". $node['s'], $node['s'], true, false, false, false ];

				foreach( (array) ( $node['a'] ?? [] ) as $name => $value )
					if( is_string( $value ) === true )
						$out[] = [ $node['n']. "\0". $name. "\0". $value, $value, ( $registry[$node['n']]['attributes'][$name]['type'] ?? '' ) === 'link', ( $registry[$node['n']]['attributes'][$name]['type'] ?? '' ) === 'image', $name === 'look', $name === 'mod' ];

				if( is_array( $node['c'] ?? null ) === true )
					self::_values( $node['c'], $registry, $out );
			}
		}

		/**
		 *	The fixed texts of a tree that hold the start of a textfill, by the call they are of: what a text may keep that it had
		 *
		 *	@param		array			$nodes
		 *
		 *	@return 	array											call and text as one string => how many
		 */
		public static function fills( array $nodes ): array {

			$out = [];

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				if( is_string( $node['a']['text'] ?? null ) === true && str_contains( $node['a']['text'], '[[' ) === true ) {
					$key = $node['n']. "\0". $node['a']['text'];
					$out[$key] = ( $out[$key] ?? 0 ) + 1;
				}

				if( is_array( $node['c'] ?? null ) === true )
					foreach( self::fills( $node['c'] ) as $key => $count )
						$out[$key] = ( $out[$key] ?? 0 ) + $count;
			}

			return $out;
		}

		/**
		 *	Whether a block is a block of the catalogue that was put in: the tree of the block but for the ids, which are the root's new one and what follows it, and
		 *	the fixed texts
		 *
		 *	@param		array			$block				A block of the page
		 *	@param		array			$expected			The root of the block of the catalogue
		 *	@param		array			$registry
		 *
		 *	@return 	bool
		 */
		public static function likeBlock( array $block, array $expected, array $registry ): bool {
			return self::_alike( $expected, $block, $registry, [ self::_id( $expected, $registry ), self::_id( $block, $registry ) ] );
		}

		// The two attributes a tool writes at the root of a block it puts into a page: the key of the block and, for a template under variants/, the name of the variant
		public const string MARK_BLOCK = 'block';
		public const string MARK_VARIANT = 'variant';

		/**
		 *	The block and the variant a root says it is: the marks it carries, nothing is told from its form
		 *
		 *	@param		array			$node					A call
		 *
		 *	@return 	array|null								[ 'block' => the key, 'variant' => the name, '' for the template block.tpl ]; null for a call that carries no mark of a block
		 */
		public static function marks( array $node ): ?array {

			$block = $node['a'][self::MARK_BLOCK] ?? null;
			$variant = $node['a'][self::MARK_VARIANT] ?? '';

			return is_string( $block ) === true && $block !== '' ? [ 'block' => $block, 'variant' => is_string( $variant ) === true ? $variant : '' ] : null;
		}

		/**
		 *	A root of a block with its marks: block after the id, variant behind it where the template is one of variants/
		 *
		 *	@param		array			$node					The root of the template
		 *	@param		array			$registry
		 *	@param		string		$key					The block
		 *	@param		string		$variant			The variant, '' for block.tpl
		 *
		 *	@return 	array
		 */
		public static function marked( array $node, array $registry, string $key, string $variant ): array {

			$idName = isset( $registry[$node['n'] ?? ''] ) === true ? self::idAttribute( $registry[$node['n']] ) : '';
			$marks = [ self::MARK_BLOCK => $key ] + ( $variant === '' ? [] : [ self::MARK_VARIANT => $variant ] );
			$attributes = [];
			$put = false;

			foreach( self::unmarked( $node )['a'] ?? [] as $name => $value ) {

				$attributes[$name] = $value;

				if( $name === $idName && $put === false ) {
					$attributes += $marks;
					$put = true;
				}
			}

			$node['a'] = $put === true ? $attributes : $marks + $attributes;

			return $node;
		}

		/**
		 *	A call without the marks of a block at its root
		 *
		 *	@param		array			$node
		 *
		 *	@return 	array
		 */
		public static function unmarked( array $node ): array {

			if( is_array( $node['a'] ?? null ) === true )
				$node['a'] = array_diff_key( $node['a'], [ self::MARK_BLOCK => 1, self::MARK_VARIANT => 1 ] );

			return $node;
		}

		/**
		 *	A block under another root id: the id of the root and every id inside it that begins with it - what a copy and a variant that is put in place of another are made by
		 *
		 *	@param		array			$node					The root of the block
		 *	@param		array			$registry
		 *	@param		string		$from					The id the root has
		 *	@param		string		$to						The id it is to have
		 *
		 *	@return 	array
		 */
		public static function renamed( array $node, array $registry, string $from, string $to ): array {

			if( isset( $node['n'] ) === false )
				return $node;

			$idName = isset( $registry[$node['n']] ) === true ? self::idAttribute( $registry[$node['n']] ) : '';

			if( $idName !== '' && is_string( $node['a'][$idName] ?? null ) === true )
				$node['a'][$idName] = $node['a'][$idName] === $from ? $to : self::inner( $node['a'][$idName], $from, $to );

			if( is_array( $node['c'] ?? null ) === true )
				foreach( $node['c'] as $at => $inner )
					$node['c'][$at] = self::renamed( $inner, $registry, $from, $to );

			return $node;
		}

		/**
		 *	Which id of a copy is which id of the original: a block and its copy have the same calls, so the ids come in pairs
		 *
		 *	@param		array			$old					The original
		 *	@param		array			$new					The copy
		 *	@param		array			$registry
		 *
		 *	@return 	array											id of the copy => id of the original
		 */
		public static function pairs( array $old, array $new, array $registry ): array {

			$pairs = [];
			$one = self::_id( $old, $registry );
			$two = self::_id( $new, $registry );

			if( $one !== '' && $two !== '' )
				$pairs[$two] = $one;

			foreach( (array) ( $old['c'] ?? [] ) as $at => $node )
				if( isset( $node['n'] ) === true && isset( $new['c'][$at]['n'] ) === true )
					$pairs += self::pairs( $node, $new['c'][$at], $registry );

			return $pairs;
		}

		private static function _id( array $block, array $registry ): string {

			$name = isset( $registry[$block['n']] ) === true ? self::idAttribute( $registry[$block['n']] ) : '';

			return $name === '' ? '' : (string) ( $block['a'][$name] ?? '' );
		}

		/**
		 *	Whether a block holds free markup, a fill or a call that has no schema anywhere inside it
		 *
		 *	@param		array			$block
		 *	@param		array			$registry
		 *
		 *	@return 	bool
		 */
		private static function _free( array $block, array $registry ): bool {

			foreach( (array) ( $block['c'] ?? [] ) as $node ) {

				if( isset( $node['f'] ) === true || ( isset( $node['t'] ) === true && trim( $node['t'], " \t\r\n" ) !== '' ) )
					return true;

				if( isset( $node['n'] ) === true && ( isset( $registry[$node['n']] ) === false || self::_free( $node, $registry ) === true ) )
					return true;
			}

			return false;
		}

		/**
		 *	Whether the value of an attribute that is a link is an address as it is written: no source (~name, .field) and no start of a textfill
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	bool
		 */
		private static function _address( mixed $value ): bool {
			return is_string( $value ) === true && str_contains( $value, '[[' ) === false && ( $value === '' || $value[0] !== '~' ) && preg_match( self::FIELD, $value ) !== 1;
		}

		/**
		 *	Whether a block is an old one: the same calls with the same sources and attributes in the same order - but for the ids, which are the old ones or the
		 *	copy's, the fixed texts and, where $moved is given, the address of an attribute that is a link - and the same text between them to the byte
		 *
		 *	@param		array			$old
		 *	@param		array			$new
		 *	@param		array			$registry
		 *	@param		array			$ids					[ the id of the old root, that of the new ]
		 *	@param		array|null	&$moved				Null: every value is compared. An array: the value of an attribute that is a link may be another address for an address - where a link goes and no other change -, and each such new address is added to it
		 *
		 *	@return 	bool
		 */
		private static function _alike( array $old, array $new, array $registry, array $ids, ?array &$moved = null ): bool {

			if( ( $old['n'] ?? null ) !== ( $new['n'] ?? null ) || ( $old['s'] ?? '' ) !== ( $new['s'] ?? '' ) )
				return false;

			$schema = $registry[$old['n']] ?? null;
			$idName = $schema === null ? '' : self::idAttribute( $schema );
			$was = (array) ( $old['a'] ?? [] );
			$now = (array) ( $new['a'] ?? [] );

			if( array_keys( $was ) !== array_keys( $now ) )
				return false;

			foreach( $was as $name => $value ) {

				if( $name === 'text' && $schema !== null && is_string( $value ) === true && is_string( $now[$name] ) === true )
					continue;

				if( $name === $idName && $idName !== '' && is_string( $value ) === true ) {

					// The root has the id it was given; what is inside has the root's new id in front
					$expected = $ids[0] === $ids[1] ? $value : ( $value === $ids[0] ? $ids[1] : self::inner( $value, $ids[0], $ids[1] ) );

					if( $now[$name] !== $expected )
						return false;

					continue;
				}

				// Where a link goes is one value of the attribute, written as an address on both sides: the link that reads a key of the page (~name) or a field is a source, which stays the design's,
				// and what the key says is no part of the tree. The window of a link is another attribute, and is compared like every other
				if( $moved !== null && ( $registry[$old['n']]['attributes'][$name]['type'] ?? '' ) === 'link' && self::_address( $value ) === true && self::_address( $now[$name] ) === true ) {

					if( $now[$name] !== $value )
						$moved[] = $now[$name];

					continue;
				}

				if( $now[$name] !== $value )
					return false;
			}

			if( is_array( $old['c'] ?? null ) !== is_array( $new['c'] ?? null ) )
				return false;

			if( is_array( $old['c'] ?? null ) === false )
				return true;

			if( count( $old['c'] ) !== count( $new['c'] ) )
				return false;

			foreach( $old['c'] as $at => $node ) {

				$other = $new['c'][$at];

				if( isset( $node['n'] ) === true ) {

					if( isset( $other['n'] ) === false || self::_alike( $node, $other, $registry, $ids, $moved ) === false )
						return false;
				}
				else if( json_encode( $node ) !== json_encode( $other ) )
					return false;
			}

			return true;
		}
	}
}

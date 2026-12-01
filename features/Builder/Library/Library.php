<?php
declare(strict_types=1);

namespace Nino\Modules\Builder {

	// The blocks the Builder puts into a page: what \Nino\Blocks offers now, as the dialog lists them, as one block is put in and as a tile of the dialog draws it.
	// Nothing is written here and nothing is trusted that a person sent: a block is a key of \Nino\Blocks, whatever else a request says of it
	class Library {

		// What the drafts of the tiles are called in \Nino\Preview, and how many of them a session holds: a dialog shows the blocks of one category
		public const string KIND = 'builder-tile';
		public const int TILES = 12;

		// The side of a page a block stands on, as the schema of its root says it (\Nino\Components::SIDES): the blocks of a header and of a footer are blocks too, and are no part of a page
		public const string PAGE = 'page';

		// The groups the dialog "Insert block" shows, in its order: the categories of the kernel that are those of a page, and the dynamic content - a block with a loop - between the static and the proof
		public const array GROUPS = [ 'intro', 'content', 'dynamic', 'trust', 'offer', 'action', 'contact' ];

		/**
		 *	The blocks of the dialog: each that \Nino\Blocks offers for a page - one that lacks the components of a feature that is off with the names of the features, to be shown grey
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'blocks' => [ key, name, description, category, origin, own, source, applied, variants, hint, off ], 'categories' => the words of the categories, in the order of the dialog ]
		 */
		public static function all( array &$appData, string $side = self::PAGE ): array {

			$features = \Nino\Features::all( $appData );
			$list = [];

			// The theme in use, which a dialog names before the others: only the Themes know it
			$applied = ( $features['themes']['active'] ?? false ) === true && class_exists( \Nino\Modules\Themes\Store::class ) === true ? (string) ( \Nino\Modules\Themes\Store::read( $appData )['active']['theme'] ?? '' ) : '';

			foreach( \Nino\Blocks::all( $appData ) as $key => $block ) {

				if( $block['side'] !== $side || ( ( $block['missing'] ?? [] ) === [] && self::block( $appData, (string) $key, $side ) === null ) )
					continue;

				// A block that lacks the components of a feature that is off says which features: the entry is grey and is not put in
				$missing = [];

				foreach( (array) ( $block['missing'] ?? [] ) as $feature )
					$missing[] = isset( $features[$feature]['name'] ) === true ? $features[$feature]['name'] : (string) $feature;

				$list[] = [
					'key'					=> (string) $key,
					'name'				=> $block['name'],
					'description'	=> $block['description'],
					'category'		=> $block['category'],
					'group'				=> self::group( $appData, (string) $key, $block ),
					'origin'			=> self::_origin( $features, (string) $block['origin'], $block['label'] ?? null ),
					'own'					=> (string) $block['origin'] === 'project',
					'source'			=> (string) $block['origin'],
					'applied'			=> $applied !== '' && (string) $block['origin'] === $applied,
					'variants'		=> count( (array) ( $block['alternatives'] ?? [] ) ),
					'hint'				=> $missing === [] ? self::hint( $appData, $block, ( $features['themes']['active'] ?? false ) === true ) : null,
					'off'					=> $missing === [] ? null : $missing,
				];
			}

			return [ 'blocks' => $list, 'categories' => self::GROUPS ];
		}

		/**
		 *	The side a block must be of to stand in a template: the page for a page, the header for the frame of the head, the footer for the frame of the foot - the side of the root
		 *	that the schema of its component says, never the name of the component
		 *
		 *	@param		string		$template
		 *
		 *	@return 	string										page, header or footer
		 */
		public static function sideOf( string $template ): string {

			return Store::side( $template ) ?? self::PAGE;
		}

		/**
		 *	The categories a block of a side may have, by the rule of the kernel: the side itself for a header and for a footer, any other for a page
		 *
		 *	@param		string		$side					page, header or footer
		 *
		 *	@return 	array
		 */
		public static function categories( string $side ): array {
			return $side === self::PAGE ? array_values( array_diff( \Nino\Blocks::CATEGORIES, [ 'header', 'footer' ] ) ) : [ $side ];
		}

		/**
		 *	The side of a page the root of a block stands on, by the schema of the component: the one \Nino\Blocks::wraps() lists it with
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$name					The component
		 *
		 *	@return 	string|null								page, header or footer; null for a component that is no root of a block
		 */
		public static function sideOfRoot( array &$appData, string $name ): ?string {

			return \Nino\Blocks::wraps( $appData )[$name] ?? null;
		}

		/**
		 *	The group a block is shown in: 'dynamic' where its template has a loop - the same recognition as the register's schema makes - whatever category block.json says, else the
		 *	category. Nothing is written: the category in block.json is the one the block has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		array			$block				As \Nino\Blocks::all() has it
		 *
		 *	@return 	string
		 */
		public static function group( array &$appData, string $key, array $block ): string {

			$registry = \Nino\Components::components( $appData );
			$looped = static function( array $nodes ) use ( &$looped, &$appData, $registry ): bool {

				foreach( $nodes as $node ) {

					if( isset( $node['n'] ) === false )
						continue;

					if( isset( $registry[$node['n']] ) === true && ( Tree::schema( $appData, $registry, (string) $node['n'] )['loop'] ?? false ) === true )
						return true;

					if( is_array( $node['c'] ?? null ) === true && $looped( $node['c'] ) === true )
						return true;
				}

				return false;
			};

			return $looped( Tree::read( $appData, (string) ( \Nino\Blocks::get( $appData, $key )['source'] ?? '' ) ) ) === true ? 'dynamic' : (string) $block['category'];
		}

		/**
		 *	One block as it is put into a page: the root of its template laid out the way the kernel writes a template, what the calls of it are, the texts of it in every
		 *	language it has and the places of its sources
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		string		$side				The side the block is of: the page, or the header or the footer for a frame
		 *
		 *	@return 	array|null								[ 'key', 'id', 'tree', 'known', 'texts', 'slots' => [ [ name, scope, word, kind ] ], 'images' => name => [ placeholder, width, height, label ] ]; null for a key that \Nino\Blocks does not offer for a page
		 */
		public static function block( array &$appData, string $key, string $side = self::PAGE ): ?array {

			$block = \Nino\Blocks::get( $appData, $key );

			if( $block === null || $block['side'] !== $side || ( $block['missing'] ?? [] ) !== [] )
				return null;

			$root = null;

			foreach( Tree::read( $appData, (string) $block['source'] ) as $node )
				if( isset( $node['n'] ) === true && $root === null )
					$root = $node;

			if( $root === null )
				return null;

			$tree = Tree::strip( \Nino\Markup::layout( [ $root ], 0 ) );
			$slots = [];

			// A block is offered by one rule for where a link goes, whoever made it: a target in its tree or in a text a link of it reads that the rule does not take is no block to offer
			$registry = \Nino\Components::components( $appData );

			if( Tree::linksOk( $appData, $tree, $registry, false ) === false )
				return null;

			foreach( $block['slots'] as $slot )
				if( $slot['kind'] === 'link' )
					foreach( $block['texts'] as $words )
						if( is_string( $words[$slot['name']] ?? null ) === true && Tree::linkTarget( $appData, $words[$slot['name']], false ) === false )
							return null;

			foreach( $block['slots'] as $slot )
				$slots[] = [ 'name' => $slot['name'], 'scope' => $slot['scope'], 'word' => substr( (string) $slot['source'], 1 ), 'kind' => $slot['kind'] === 'image' ? 'image' : 'text' ];

			return [ 'key' => $key, 'id' => $block['id'], 'tree' => $tree, 'known' => Tree::known( $tree, \Nino\Components::components( $appData ) ), 'texts' => $block['texts'], 'slots' => $slots, 'images' => $block['images'] ];
		}

		/**
		 *	Whether the kernel takes a text of the site as the source of a call in a block of a frame: the one rule it has, asked of it with a block of a header that reads the key - what it refuses
		 *	(a key under no root a frame may read, a key of a form it does not know) is not offered. There is no list of the feature's own
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	bool
		 */
		public static function frameReads( array &$appData, string $key ): bool {

			static $known = [];

			if( isset( $known[$key] ) === true )
				return $known[$key];

			$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
			$name = [ \Nino\Blocks::FALLBACK => 'Probe' ];
			$parts = [
				'json'	=> json_encode( [ 'name' => $name, 'description' => $name, 'category' => 'header', 'rank' => 0 ], $flags ). "\n",
				'tpl'		=> "[header-wrap id=\"probe\"]\n\t[header-actions]\n\t\t[button ". $key. "]\n\t[/header-actions]\n[/header-wrap]\n",
				'texts'	=> [ \Nino\Blocks::FALLBACK => "{}\n" ],
			];

			return $known[$key] = ( preg_match( '/^\/[A-Za-z0-9_\/-]{1,200}$/D', $key ) === 1 && is_array( \Nino\Blocks::validate( $appData, 'probe', $parts ) ) === true );
		}

		/**
		 *	The picture a block has of its own for a slot, as the server reads it from the folder of the block - the bytes never come from a request. A svg is the picture that
		 *	\Nino\Images::cleanSvg() rebuilds of it; a raster picture is read against the type its ending says and the size the kernel allows a picture of a block
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The block, as \Nino\Blocks lists it
		 *	@param		string		$slot					The name of the slot of block.json
		 *
		 *	@return 	array|null								[ 'bytes', 'type' (svg, webp, png or jpg) ]; null where the block has no picture of its own for the slot or it cannot be read
		 */
		public static function picture( array &$appData, string $key, string $slot ): ?array {

			$block = \Nino\Blocks::get( $appData, $key );
			$relative = $block === null ? null : ( $block['pictures'][$slot] ?? null );

			if( is_string( $relative ) === false || preg_match( '#^images/([a-z0-9]+(?:-[a-z0-9]+)*)\.(svg|webp|png|jpg)$#D', $relative, $found ) !== 1 || $found[1] !== $slot )
				return null;

			$origin = (string) ( \Nino\Blocks::all( $appData )[$key]['origin'] ?? '' );

			foreach( \Nino\Blocks::roots( $appData ) as $root ) {

				if( (string) $root['origin'] !== $origin )
					continue;

				$dir = realpath( rtrim( (string) $root['dir'], '/' ). '/'. $key );
				$own = (string) ( $root['own'] ?? '' ) === '' ? '' : realpath( (string) $root['own'] );
				$path = $dir === false ? false : realpath( $dir. '/'. $relative );

				if( $dir === false || $path === false || is_link( $dir. '/'. $relative ) === true || str_starts_with( $path, $dir. '/images/' ) === false || ( $own !== '' && $own !== false && str_starts_with( $dir, $own. '/' ) === false ) || is_file( $path ) === false )
					return null;

				$size = (int) @filesize( $path );
				$bytes = $size > 0 && $size <= \Nino\Blocks::MAX_PICTURE ? @file_get_contents( $path ) : false;

				if( is_string( $bytes ) === false )
					return null;

				if( $found[2] === 'svg' ) {

					$clean = \Nino\Images::cleanSvg( $bytes );

					return $clean === null ? null : [ 'bytes' => $clean, 'type' => 'svg' ];
				}

				$info = \Nino\Images::size( $bytes );
				$types = [ 'webp' => IMAGETYPE_WEBP, 'png' => IMAGETYPE_PNG, 'jpg' => IMAGETYPE_JPEG ];

				return $info !== false && $info['type'] === $types[$found[2]] && $info['width'] <= \Nino\Blocks::MAX_SIDE && $info['height'] <= \Nino\Blocks::MAX_SIDE ? [ 'bytes' => $bytes, 'type' => $found[2] ] : null;
			}

			return null;
		}

		/**
		 *	Which block of the catalogue a block of a page is, for a block that has variants: a block that \Nino\Blocks offers for a page that has variants, whose places the tree has and
		 *	whose calls it is - the rule of the Tree for a block that was put in, with the attributes left out. It is told from the tree; a request may only name which of the blocks of
		 *	that form it put in, and only one of them is taken. Where several blocks have the form, the one put in this session is it, else the one whose root has the id of the block of the page - with the number of a copy - else the one whose
		 *	variant the calls are in; where that does not decide and the blocks have variants of their own there is no
		 *	answer, never the variants of a block the page does not have. A block with a call put in, taken out or named another, or another source, is none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$node					The root of a block of the page
		 *	@param		array			$registry
		 *	@param		array			$inserted			id of the root of a block put in this session => its key
		 *
		 *	@return 	array|null								[ 'key', 'block' (as \Nino\Blocks::get() answers it), 'current' (the name of the variant, null where it is its own), 'items' => [ [ name, label ] ] ] - null where no block of the catalogue with variants is it
		 */
		public static function origin( array &$appData, array $node, array $registry, array $inserted = [] ): ?array {

			if( self::sideOfRoot( $appData, (string) ( $node['n'] ?? '' ) ) !== self::PAGE || isset( $node['a'] ) === false )
				return null;

			$name = isset( $registry[$node['n']] ) === true ? Tree::idAttribute( $registry[$node['n']] ) : '';
			$page = $name === '' ? '' : (string) ( $node['a'][$name] ?? '' );
			$found = [];

			foreach( \Nino\Blocks::all( $appData ) as $key => $listed ) {

				if( ( $listed['alternatives'] ?? [] ) === [] || ( $listed['side'] ?? '' ) !== self::PAGE )
					continue;

				$block = \Nino\Blocks::get( $appData, (string) $key );
				$own = self::block( $appData, (string) $key );

				if( $block === null || $own === null || \Nino\Blocks::variantsFit( $block, [ $node ] ) === false )
					continue;

				// The block is the block of the catalogue when its calls are the calls of the template with the same sources - what the attributes say, a look a person gave it
				// among them, is no part of that: it is what the variants are about
				if( Tree::likeBlock( self::_shape( $node, $registry ), self::_shape( $own['tree'][0], $registry ), $registry ) === false )
					continue;

				$found[(string) $key] = [ 'block' => $block, 'id' => (string) $own['id'] ];
			}

			if( $found === [] )
				return null;

			// Blocks of one form are told apart by the block that was put in this very session, then by the id of the root - the one a block that is put in has, with the number of a copy -
			// then by the one whose variant the calls are in. Where that does not decide and the blocks have variants of
			// their own, no block is chosen: the variants of a block that the page does not have are worse than none
			if( count( $found ) > 1 ) {

				$hinted = $page !== '' && is_string( $inserted[$page] ?? null ) === true ? (string) $inserted[$page] : '';

				if( $hinted !== '' && isset( $found[$hinted] ) === true )
					$found = [ $hinted => $found[$hinted] ];
				else {

					// A block that is put in has the id of its root, or that with the number a copy has: the block whose root is the id itself comes first, then the one whose root it
					// is with a number
					$exact = array_filter( $found, static fn( array $one ): bool => $page !== '' && $page === $one['id'] );
					$by = $exact !== [] ? $exact : array_filter( $found, static fn( array $one ): bool => $page !== '' && preg_match( '/^'. preg_quote( (string) preg_replace( '/-\d+$/', '', $one['id'] ), '/' ). '-\d+$/D', $page ) === 1 );

					if( $by !== [] )
						$found = $by;
				}
			}

			if( count( $found ) > 1 ) {

				$named = array_filter( $found, static fn( array $one ): bool => \Nino\Blocks::variantOf( $one['block'], [ $node ] ) !== null );
				$pool = count( $named ) === 1 ? $named : ( $named === [] ? $found : $named );
				$sets = array_unique( array_map( static fn( array $one ): string => (string) json_encode( $one['block']['alternatives'] ), $pool ) );

				if( count( $pool ) > 1 && count( $sets ) > 1 )
					return null;

				$found = [ array_key_first( $pool ) => reset( $pool ) ];
			}

			$key = (string) array_key_first( $found );
			$block = $found[$key]['block'];
			$items = [];

			foreach( $block['alternatives'] as $one => $variant )
				$items[] = [ (string) $one, $variant['label'] ];

			return [ 'key' => $key, 'block' => $block, 'current' => \Nino\Blocks::variantOf( $block, [ $node ] ), 'items' => $items ];
		}

		/**
		 *	Which block of the project a block of a page is built like: the first block of the project, by key, whose call is the call of the block - the attributes left out, what a
		 *	look a person gave it is. It is told from the tree and from nothing a request names; null where no block of the project is it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$node					The root of a block of the page
		 *	@param		array			$registry
		 *
		 *	@return 	string|null
		 */
		public static function sameAs( array &$appData, array $node, array $registry ): ?string {

			if( self::sideOfRoot( $appData, (string) ( $node['n'] ?? '' ) ) !== self::PAGE )
				return null;

			foreach( \Nino\Blocks::all( $appData ) as $key => $listed ) {

				if( ( $listed['origin'] ?? '' ) !== 'project' || ( $listed['side'] ?? '' ) !== self::PAGE )
					continue;

				$own = self::block( $appData, (string) $key );

				if( $own !== null && Tree::likeBlock( self::_shape( $node, $registry ), self::_shape( $own['tree'][0], $registry ), $registry ) === true )
					return (string) $key;
			}

			return null;
		}

		/**
		 *	The blocks of a page that are built like a block of the project, for the one who may go to the editor of the blocks: the id of each top-level block and the key of
		 *	that block - what the bridge "open in the editor of the blocks" has
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes				The tree of the page
		 *	@param		array			$registry
		 *
		 *	@return 	array											id => key
		 */
		public static function owned( array &$appData, array $nodes, array $registry ): array {

			$owned = [];

			foreach( $nodes as $node ) {

				$id = isset( $node['n'] ) === true && isset( $registry[$node['n']] ) === true ? (string) ( $node['a'][Tree::idAttribute( $registry[$node['n']] )] ?? '' ) : '';
				$key = $id === '' ? null : self::sameAs( $appData, $node, $registry );

				if( $key !== null )
					$owned[$id] = $key;
			}

			return $owned;
		}

		/**
		 *	The blocks of a page that have a choice of variants, for the screen of the one who designs: where the block stands, which catalogue block it is, which variant it has
		 *	and the names of the variants with their labels, in the order of the block
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes				The tree of the page
		 *	@param		array			$registry
		 *
		 *	@return 	array											[ [ at, key, current, items => [ [ name, label ] ] ] ]
		 */
		public static function variants( array &$appData, array $nodes, array $registry, array $inserted = [] ): array {

			$out = [];

			foreach( $nodes as $at => $node )
				if( isset( $node['n'] ) === true && ( $origin = self::origin( $appData, $node, $registry, $inserted ) ) !== null )
					$out[] = [ 'at' => (int) $at, 'key' => $origin['key'], 'current' => $origin['current'], 'items' => $origin['items'] ];

			return $out;
		}

		/**
		 *	A block as the calls it is made of: every call with its source and nothing of its attributes but the id, which the rule for a block that was put in holds to its own form
		 *
		 *	@param		array			$node
		 *	@param		array			$registry
		 *
		 *	@return 	array
		 */
		private static function _shape( array $node, array $registry ): array {

			$name = isset( $registry[$node['n'] ?? ''] ) === true ? Tree::idAttribute( $registry[$node['n']] ) : '';

			$node['a'] = $name !== '' && isset( $node['a'][$name] ) === true ? [ $name => $node['a'][$name] ] : [];

			if( is_array( $node['c'] ?? null ) === true )
				foreach( $node['c'] as $at => $inner )
					if( isset( $inner['n'] ) === true )
						$node['c'][$at] = self::_shape( $inner, $registry );

			return $node;
		}

		/**
		 *	The keys and the pictures a block has when its root has an id: below the namespace of the template, each in the scope of the id that holds it
		 *
		 *	@param		array			$block				As block() answers it
		 *	@param		string		$id						The id the root has
		 *	@param		string		$template
		 *
		 *	@return 	array											[ [ key, kind, name, word ], ... ]
		 */
		public static function places( array $block, string $id, string $template ): array {

			$places = [];

			foreach( $block['slots'] as $slot )
				$places[] = [ 'key' => '/template/'. $template. '/'. ( $slot['scope'] === '' ? $id : $id. '-'. $slot['scope'] ). '/'. $slot['word'], 'kind' => $slot['kind'], 'name' => $slot['name'], 'word' => $slot['word'] ];

			return $places;
		}

		/**
		 *	The picture places of a block that is put in a template under an id - the one rule for every way a block comes in: the editor's insert, a new page, a new frame, a
		 *	frame that is given the block. A place that the block has a picture of its own for (and $own says the account may use it) is a slot with that picture, made as
		 *	an upload is made and staged under a name that comes of its bytes; any other place is a slot with the placeholder of the kernel as its file. Nothing is written
		 *	here but the staged pictures: the slots and the placeholder files are the caller's to write (Pictures::put())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$block				As block() answers it
		 *	@param		string		$id						The id the root has
		 *	@param		string		$template
		 *	@param		string		$locale				The language of the labels of the slots
		 *	@param		bool			$own					Whether the pictures a block has of its own are made - for the one who designs
		 *	@param		array|null								$only					The keys of the places to make, key => true; null for every picture place of the block
		 *	@param		array			$leave				The keys of the places that stay as they are, key => anything
		 *
		 *	@return 	array											'slots' (uri => slot), 'files' (placeholder file => the reference of the picture of the kernel), 'drafts' (uri => the reference a draft draws), 'staged' (the files of the own pictures)
		 */
		public static function pictures( array &$appData, array $block, string $id, string $template, string $locale, bool $own, ?array $only = null, array $leave = [] ): array {

			$made = [ 'slots' => [], 'files' => [], 'drafts' => [], 'staged' => [] ];

			foreach( self::places( $block, $id, $template ) as $place ) {

				$spec = $block['images'][$place['name']] ?? null;

				if( $place['kind'] !== 'image' || $spec === null || ( $only !== null && isset( $only[$place['key']] ) === false ) || isset( $leave[$place['key']] ) === true )
					continue;

				$label = (string) ( $spec['label'][$locale] ?? $spec['label'][\Nino\Blocks::FALLBACK] ?? reset( $spec['label'] ) );
				$picture = $own === true ? self::picture( $appData, (string) $block['key'], (string) $place['name'] ) : null;
				$file = $picture === null ? false : Pictures::stageOwn( $appData, $place['key'], $picture, (int) $spec['width'], (int) $spec['height'] );

				if( $file !== false ) {

					$made['slots'][$place['key']] = [ 'label' => $label, 'width' => $spec['width'], 'height' => $spec['height'], 'filename' => $file ];
					$made['staged'][] = $file;
					continue;
				}

				$file = ltrim( $place['key'], '/' ). '.svg';
				$made['slots'][$place['key']] = [ 'label' => $label, 'width' => $spec['width'], 'height' => $spec['height'], 'filename' => $file ];
				$made['files'][$file] = $spec['placeholder'];
				$made['drafts'][$place['key']] = $spec['placeholder'];
			}

			return $made;
		}

		/**
		 *	A tile of the dialog: the block alone, on a bare page that has the stylesheet of the site and nothing of the header or the footer, for a draft that is drawn
		 *	small. The texts are those of the language of the view - or the English ones, where the block has none in it -, the pictures are the kernel's
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			The page the dialog is on, whose place in the site the draft takes
		 *	@param		string		$key
		 *	@param		string		$locale
		 *	@param		bool			$own					Whether the pictures a block has of its own are drawn - for the one who may put the block in
		 *	@param		string		$side					The side the block is of: the page, or the header or the footer for a frame
		 *
		 *	@return 	array|null								[ 'template', 'source', 'fills', 'slots', 'locale' ], the draft; null for a key that \Nino\Blocks does not offer for a page
		 */
		public static function tile( array &$appData, string $template, string $key, string $locale, bool $own = false, string $side = self::PAGE ): ?array {

			$block = self::block( $appData, $key, $side );

			if( $block === null )
				return null;

			$registry = \Nino\Components::components( $appData );
			$fills = [];
			$pictures = [];
			$slots = [];

			foreach( self::places( $block, (string) $block['id'], $template ) as $place ) {

				if( $place['kind'] === 'image' ) {

					// The picture a block has of its own for a slot is the picture of the tile, for the one who may put the block in: made as the page makes it, under a name that comes of the bytes
					$spec = $block['images'][$place['name']] ?? null;
					$picture = $own === true && $spec !== null ? self::picture( $appData, $key, (string) $place['name'] ) : null;
					$file = $picture === null ? false : Pictures::stageOwn( $appData, $place['key'], $picture, (int) $spec['width'], (int) $spec['height'] );

					if( $file !== false )
						$slots[$place['key']] = [ 'label' => (string) ( $spec['label'][$locale] ?? reset( $spec['label'] ) ), 'width' => $spec['width'], 'height' => $spec['height'], 'filename' => $file ];
					else
						$pictures[$place['key']] = (string) ( $spec['placeholder'] ?? '' );

					continue;
				}

				$text = $block['texts'][$locale][$place['name']] ?? $block['texts'][\Nino\Blocks::FALLBACK][$place['name']] ?? '';

				if( is_string( $text ) === true && $text !== '' )
					$fills[$place['key']] = $text;
			}

			$root = Tree::shown( $block['tree'], Tree::sources( $block['tree'], $registry, $template ), array_filter( $pictures ) );
			$page = \Nino\Feature::template( $appData, '/features/Builder/templates', 'tile' );

			return [ 'template' => $template, 'source' => str_replace( '[[block]]', \Nino\Markup::write( $root, \Nino\Components::containers( $appData ) ), $page ), 'fills' => $fills, 'slots' => $slots, 'locale' => $locale ];
		}

		/**
		 *	Where a block comes from, as the kernel labels it: the kind - basis, project, feature or theme - and the label the origin has, a text or a locale => text map
		 *
		 *	@param		array			$features			\Nino\Features::all()
		 *	@param		string		$origin				What \Nino\Blocks says
		 *	@param		mixed			$label				What \Nino\Blocks says a person reads for the origin
		 *
		 *	@return 	array											[ 'kind' => basis, project, feature or theme, 'label' => the label ]
		 */
		private static function _origin( array $features, string $origin, mixed $label ): array {

			$kind = $origin === 'project' ? 'project' : ( $origin === 'basis' ? 'basis' : ( isset( $features[$origin] ) === true ? 'feature' : 'theme' ) );

			return [ 'kind' => $kind, 'label' => is_array( $label ) === true || is_string( $label ) === true ? $label : $origin ];
		}

		/**
		 *	What the tile says of a block that names a variant the active mix does not have: the word of the variant and the one it is drawn as. Only a feature that
		 *	tells the register of variants - the Themes - gives it a thing to say, so that with it off there is none
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$block				As \Nino\Blocks::all() has it
		 *	@param		bool			$themes				Whether the Themes are on
		 *
		 *	@return 	array|null								[ 'variant', 'standard', 'labels' => [ 'variant', 'standard' ] - the label the register has for each, a text or a locale => text map, or null ]
		 */
		public static function hint( array &$appData, array $block, bool $themes ): ?array {

			if( $themes === false )
				return null;

			$registry = \Nino\Components::components( $appData );

			foreach( (array) $block['variants'] as $name => $words ) {

				$schema = $registry[$name] ?? null;

				if( $schema === null )
					continue;

				[ $list, $standard, $labels ] = Tree::variants( $appData, (string) $name );

				foreach( (array) $words as $word )
					if( in_array( $word, $list, true ) === false )
						return [ 'variant' => (string) $word, 'standard' => $standard, 'labels' => [ 'variant' => $labels[(string) $word] ?? null, 'standard' => $labels[$standard] ?? null ] ];
			}

			return null;
		}
	}
}

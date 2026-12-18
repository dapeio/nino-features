<?php
declare(strict_types=1);

namespace Nino\Modules\Builder {

	// The blocks the Builder puts into a page: what \Nino\Blocks offers now, as the dialog lists them, as one block is put in and as a tile of the dialog draws it.
	// Nothing is written here and nothing is trusted that a person sent: a block is a key of \Nino\Blocks, whatever else a request says of it
	class Library {

		// What the drafts of the tiles are called in \Nino\Preview, and how many of them a session holds: a dialog shows the blocks of one category
		public const string KIND = 'builder-tile';
		public const int TILES = 12;

		// The folder below /images/template/ in which the pictures of the tiles are made, before the key of the block: tile-<key>, never the name of a page
		public const string TILE_SPACE = 'tile-';

		// The side of a page a block stands on, as the schema of its root says it (\Nino\Components::SIDES): the blocks of a header and of a footer are blocks too, and are no part of a page
		public const string PAGE = 'page';

		// The groups the dialog "Insert block" shows, in its order: the categories of the kernel that are those of a page, and the dynamic content - a block with a loop - between the static and the proof
		public const array GROUPS = [ 'intro', 'content', 'dynamic', 'trust', 'offer', 'action', 'contact' ];

		/**
		 *	The blocks of the dialog: each that \Nino\Blocks offers for a page - one that lacks the components of a feature that is off with the names of the features, to be shown grey. A block
		 *	that has variants lists the forms it can be put in as: the standard form first, then block.tpl, under the label block.json gives it, and each variant that can be put in - a hidden form is no choice of the page
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$side					page, header or footer
		 *	@param		bool			$sees					Whether the account sees what is left out of the choice of a page: the blocks that block.json marks unlisted and the forms it hides. A block of that kind carries 'unlisted' => true and a form of
		 *																	that kind a fourth item, true; for an account that does not see them they are left out and the answer has no such mark
		 *
		 *	@return 	array											[ 'blocks' => [ key, name, description, category, origin, own, source, variants, off ], 'categories' => the words of the categories, in the order of the dialog, 'note' => a word of Builder::NOTES, only where a feature took blocks out of the dialog of a page ] - variants: [ [ name, label, missing ], ... ], the name '' for block.tpl, [] for a block without a choice
		 */
		public static function all( array &$appData, string $side = self::PAGE, bool $sees = false ): array {

			$features = \Nino\Features::all( $appData );
			$list = [];

			foreach( \Nino\Blocks::all( $appData ) as $key => $block ) {

				if( $block['side'] !== $side || ( ( $block['missing'] ?? [] ) === [] && self::block( $appData, (string) $key, '', $side ) === null ) )
					continue;

				// A block that block.json marks unlisted is no choice of a page: the blocks of a header and of a footer have no such mark that counts
				if( $side === self::PAGE && $sees === false && ( $block['unlisted'] ?? false ) === true )
					continue;

				// A block that lacks the components of a feature that is off says which features: the entry is grey and is not put in
				$missing = [];

				foreach( (array) ( $block['missing'] ?? [] ) as $feature )
					$missing[] = isset( $features[$feature]['name'] ) === true ? $features[$feature]['name'] : (string) $feature;

				// Only the form that needs it is grey: a block whose block.tpl lacks a feature is put in as a variant that lacks none
				// The dialog of the page offers no hidden form; the frames of the head and the foot put block.tpl in whatever they list, so their list is left whole
				$forms = self::forms( $appData, (string) $key, $block, $side, $side === self::PAGE, null, $sees );
				$open = array_filter( $forms, static fn( array $form ): bool => $form[2] === [] );

				$list[] = [
					'key'					=> (string) $key,
					'name'				=> $block['name'],
					'description'	=> $block['description'],
					'category'		=> $block['category'],
					'group'				=> self::group( $appData, (string) $key, $block ),
					'origin'			=> self::_origin( $features, (string) $block['origin'], $block['label'] ?? null ),
					'own'					=> (string) $block['origin'] === 'project',
					'source'			=> (string) $block['origin'],
					'variants'		=> $missing === [] || $open !== [] ? $forms : [],
					'off'					=> $missing === [] || $open !== [] ? null : $missing,
				] + ( $side === self::PAGE && $sees === true && ( $block['unlisted'] ?? false ) === true ? [ 'unlisted' => true ] : [] );
			}

			// What a feature takes out of the dialog of a page (see Builder::OFFER): the entries that stay, and the word that says why where something is gone
			if( $side === self::PAGE ) {
				$offer = \Nino\Modules\Builder::offer( $appData, $side, $list );
				$list = $offer['blocks'];
			}

			return [ 'blocks' => $list, 'categories' => self::GROUPS ] + ( ( $offer['note'] ?? '' ) === '' ? [] : [ 'note' => $offer['note'] ] );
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
		 *	One block as it is put into a page: the root of its template - block.tpl or the template of a variant - laid out the way the kernel writes a template and carrying the marks
		 *	of the block it is, what the calls of it are, the texts of it in every language it has and the places of its sources
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		string		$variant			The name of the variant; '' for block.tpl
		 *	@param		string		$side					The side the block is of: the page, or the header or the footer for a frame
		 *
		 *	@return 	array|null								[ 'key', 'variant', 'id', 'tree', 'known', 'texts', 'slots' => [ [ name, scope, word, kind ] ], 'images' => name => [ placeholder, width, height, label ] ]; null for a key that \Nino\Blocks does not offer for a page, for a variant it has not and for a form - block.tpl or a variant - that needs a feature that is off
		 */
		public static function block( array &$appData, string $key, string $variant, string $side = self::PAGE ): ?array {

			return self::blockOf( $appData, \Nino\Blocks::get( $appData, $key ), $key, $variant, $side );
		}

		/**
		 *	One block as it is put into a page, made of a block that is read already: what block() answers for the block \Nino\Blocks::get() gives, or for one that \Nino\Blocks::validate() answers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array|null	$block				The block as \Nino\Blocks::get() or validate() answers it
		 *	@param		string		$key
		 *	@param		string		$variant			The name of the variant; '' for block.tpl
		 *	@param		string		$side					The side the block is of: the page, or the header or the footer for a frame
		 *
		 *	@return 	array|null								As block() answers; null for a block that is not one of this side, for a variant it has not and for a form - block.tpl or a variant - that needs a feature that is off
		 */
		public static function blockOf( array &$appData, ?array $block, string $key, string $variant, string $side ): ?array {

			// A block whose block.tpl needs a feature that is off is no block to put in as it is; a variant of it that needs none is
			if( $block === null || $block['side'] !== $side || ( $variant === '' && ( $block['missing'] ?? [] ) !== [] ) )
				return null;

			// A block whose block.tpl is missing is answered by the kernel without its texts, slots and source: a variant of it brings what it reads itself
			$source = (string) ( $block['source'] ?? '' );
			$read = is_array( $block['slots'] ?? null ) === true ? $block['slots'] : [];
			$texts = is_array( $block['texts'] ?? null ) === true ? $block['texts'] : [];

			if( $variant !== '' ) {

				$one = $block['variants'][$variant] ?? null;

				if( is_array( $one ) === false || ( $one['missing'] ?? [] ) !== [] || is_string( $one['source'] ?? null ) === false )
					return null;

				$source = $one['source'];
				$read = $one['slots'];
				$texts = $texts === [] && is_array( $one['texts'] ?? null ) === true ? $one['texts'] : $texts;
			}

			$root = null;

			foreach( Tree::read( $appData, $source ) as $node )
				if( isset( $node['n'] ) === true && $root === null )
					$root = $node;

			if( $root === null )
				return null;

			$registry = \Nino\Components::components( $appData );
			$tree = Tree::strip( \Nino\Markup::layout( [ Tree::marked( $root, $registry, $key, $variant ) ], 0 ) );
			$slots = [];

			// A block is offered by one rule for where a link goes, whoever made it: a target in its tree or in a text a link of it reads that the rule does not take is no block to offer
			if( Tree::linksOk( $appData, $tree, $registry, false ) === false )
				return null;

			foreach( $read as $slot )
				if( $slot['kind'] === 'link' )
					foreach( $texts as $words )
						if( is_string( $words[$slot['name']] ?? null ) === true && Tree::linkTarget( $appData, $words[$slot['name']], false ) === false )
							return null;

			foreach( $read as $slot )
				$slots[] = [ 'name' => $slot['name'], 'scope' => $slot['scope'], 'word' => substr( (string) $slot['source'], 1 ), 'kind' => $slot['kind'] === 'image' ? 'image' : 'text' ];

			// The id of the root is the one its template gives it: the marks stand behind it
			$idName = isset( $registry[$root['n']] ) === true ? Tree::idAttribute( $registry[$root['n']] ) : '';
			$id = $idName === '' ? '' : (string) ( $root['a'][$idName] ?? '' );

			return [ 'key' => $key, 'variant' => $variant, 'id' => $id, 'tree' => $tree, 'known' => Tree::known( $tree, $registry ), 'texts' => $texts, 'slots' => $slots, 'images' => $block['images'] ?? [] ];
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

				// A root that has no folder of the key - the roots of one origin are many, the key lives in one - or no such file is skipped: the next root may hold it
				if( $dir === false || $path === false || is_file( $path ) === false )
					continue;

				if( is_link( $dir. '/'. $relative ) === true || str_starts_with( $path, $dir. '/images/' ) === false || ( $own !== '' && $own !== false && str_starts_with( $dir, $own. '/' ) === false ) )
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
		 *	Whether a block and one of its forms are a choice for the account that puts a block into a page: the block is not unlisted and the form is not hidden - block.tpl for '' -, or the account sees what is
		 *	hidden. It is the rule of the dialog applied to what a request names; block() and blockOf() stay out of it, for the Theme lab puts in the blocks it works on whatever they say
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The block
		 *	@param		string		$variant			The form: '' for block.tpl
		 *	@param		bool			$sees					Whether the account sees what is hidden
		 *	@param		bool			$has					Whether the page has the block already: an unlisted block is then no obstacle, its forms that are hidden still are
		 *
		 *	@return 	bool
		 */
		public static function offered( array &$appData, string $key, string $variant, bool $sees, bool $has = false ): bool {

			if( $sees === true )
				return true;

			$block = \Nino\Blocks::all( $appData )[$key] ?? null;

			if( $block === null || ( $has === false && ( $block['unlisted'] ?? false ) === true ) )
				return false;

			return ( $variant === '' ? ( $block['hidden'] ?? false ) : ( $block['variants'][$variant]['hidden'] ?? false ) ) !== true;
		}

		/**
		 *	The forms a block has: the standard form first, then block.tpl and the variants in the order of block.json, each under its label - what the one who puts a block in chooses from. A variant whose
		 *	template needs a feature that is off - block.tpl as well - is listed with the keys of the features it lacks, to be shown grey and not chosen. A block that has no variant has no choice. Where the
		 *	list is for a choice, the forms that block.json hides are left out - but the one a section has at the moment ($keep) stays, so that a section never loses its own form from its choice
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *	@param		array			$block				As \Nino\Blocks::all() has it
		 *	@param		string		$side
		 *	@param		bool			$hide					Leave out the forms that are hidden
		 *	@param		string|null	$keep				The form that stays in the list though it is hidden: '' for block.tpl; null for none
		 *	@param		bool			$sees					Whether the account sees the forms that are hidden: with $hide they stay in the list, each with a fourth item, true
		 *
		 *	@return 	array											[ [ name, label, missing ], ... ], the name '' for block.tpl, missing the keys of the features a variant lacks, [] for a form that can be put in; [] where the block has no variant
		 */
		public static function forms( array &$appData, string $key, array $block, string $side = self::PAGE, bool $hide = false, ?string $keep = null, bool $sees = false ): array {

			if( ( $block['variants'] ?? [] ) === [] )
				return [];

			$forms = [];

			if( $hide === false || ( $block['hidden'] ?? false ) !== true || $keep === '' || $sees === true )
				$forms[] = [ '', $block['form'], array_values( (array) ( $block['missing'] ?? [] ) ) ] + ( $hide === true && $sees === true && ( $block['hidden'] ?? false ) === true ? [ 3 => true ] : [] );

			foreach( $block['variants'] as $name => $variant ) {

				$lacks = array_values( (array) ( $variant['missing'] ?? [] ) );

				if( $hide === true && ( $variant['hidden'] ?? false ) === true && $keep !== (string) $name && $sees === false )
					continue;

				if( $lacks !== [] || self::block( $appData, $key, (string) $name, $side ) !== null )
					$forms[] = [ (string) $name, $variant['label'], $lacks ] + ( $hide === true && $sees === true && ( $variant['hidden'] ?? false ) === true ? [ 3 => true ] : [] );
			}

			// The standard form stands first in a list of choices; the others keep their order
			$standard = (string) ( $block['standard'] ?? '' );

			if( $hide === true )
				usort( $forms, static fn( array $one, array $other ): int => ( $other[0] === $standard ) <=> ( $one[0] === $standard ) );

			return $forms;
		}

		/**
		 *	The blocks of a page as the marks of their roots say it, for the screen of the one who builds and the one who designs: where the block stands and what it is. A root that carries the marks of a block the
		 *	project has is that block in the variant its mark names, with the forms it can be put in; one whose block the project does not have is told so - no choice, the page stays as it is; one
		 *	without marks was built by hand or before the marks were written: its own layout. Nothing is told from the form of the tree
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$nodes				The tree of the page
		 *	@param		array			$registry
		 *	@param		string		$side					The side the roots are of: the page, or the header or the footer for a frame
		 *	@param		bool			$sees					Whether the account sees the forms that are hidden: the items of a block of the page have them, as forms() marks them
		 *
		 *	@return 	array											[ [ at, state ('block', 'gone' or 'own'), and for the first two key, for 'block' name (locale => text), current (the variant, '' for block.tpl), items (as forms() has them), unknown (true where the mark names a variant the block has not) ] ]
		 */
		public static function shown( array &$appData, array $nodes, array $registry, string $side = self::PAGE, bool $sees = false ): array {

			$out = [];
			$listed = null;

			foreach( $nodes as $at => $node ) {

				if( isset( $node['n'] ) === false || self::sideOfRoot( $appData, (string) $node['n'] ) !== $side )
					continue;

				$marks = Tree::marks( $node );

				if( $marks === null ) {
					$out[] = [ 'at' => (int) $at, 'state' => 'own' ];
					continue;
				}

				$listed ??= \Nino\Blocks::all( $appData );
				$block = $listed[$marks['block']] ?? null;

				if( $block === null || $block['side'] !== $side ) {
					$out[] = [ 'at' => (int) $at, 'state' => 'gone', 'key' => $marks['block'] ];
					continue;
				}

				$entry = [ 'at' => (int) $at, 'state' => 'block', 'key' => $marks['block'], 'name' => $block['name'], 'current' => $marks['variant'], 'items' => self::forms( $appData, $marks['block'], $block, $side, $side === self::PAGE, $marks['variant'], $sees ) ];

				// A mark that names a variant the block has not is told so, and not shown as the word it is
				if( $marks['variant'] !== '' && isset( $block['variants'][$marks['variant']] ) === false )
					$entry['unknown'] = true;

				$out[] = $entry;
			}

			return $out;
		}

		/**
		 *	The root of a block of a page in another variant of its block: the tree of that template under the id the root has, with the marks of the block. What stands under the root is the template's;
		 *	the id of the root and the ids inside it that begin with it are kept, so that a word that both templates read has the same key
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$node					The root of the page
		 *	@param		array			$registry
		 *	@param		string		$name					The variant, '' for block.tpl
		 *	@param		string		$side					The side the block is of: the page, or the header or the footer for a frame
		 *	@param		bool			$sees					Whether the account sees the forms that are hidden: it may change to one
		 *
		 *	@return 	array|string							[ 'node' => the new root, 'block' => as block() answers it for the variant, 'was' => the marks the root had ] - or why there is none: 'own' for a root that carries no marks or has no id, 'gone' for a block the project has not, 'variant' for a variant it has not and for a hidden form the root does not have
		 */
		public static function variant( array &$appData, array $node, array $registry, string $name, string $side = self::PAGE, bool $sees = false ): array|string {

			$marks = Tree::marks( $node );
			$idName = isset( $registry[$node['n'] ?? ''] ) === true ? Tree::idAttribute( $registry[$node['n']] ) : '';
			$id = $idName === '' ? '' : (string) ( $node['a'][$idName] ?? '' );

			if( $marks === null || $id === '' )
				return 'own';

			$listed = \Nino\Blocks::all( $appData )[$marks['block']] ?? null;

			if( $listed === null || $listed['side'] !== $side )
				return 'gone';

			$block = self::block( $appData, $marks['block'], $name, $side );

			if( $block === null )
				return 'variant';

			// A form that is hidden is not a choice of a page: the section that has it keeps it, and no other section changes to it - unless the account sees what is hidden. The frames of the head and the foot hide nothing
			if( $side === self::PAGE && $sees === false && $name !== $marks['variant'] && ( $name === '' ? ( $listed['hidden'] ?? false ) : ( $listed['variants'][$name]['hidden'] ?? false ) ) === true )
				return 'variant';

			return [ 'node' => Tree::renamed( $block['tree'][0], $registry, $block['id'], $id ), 'block' => $block, 'was' => $marks ];
		}

		/**
		 *	What the pages of the site use: for each block and each of its variants the page templates whose roots carry the marks - as they stand, and the last state the Builder kept of each -
		 *	so that a change to a block can say where it is in use; and the templates of a header or a footer as they stand. A root without marks is counted nowhere; nothing is told from the form
		 *	of a tree. The theme builds its header and footer without marks, so only a frame of the project counts: one made by hand or by the Builder of a site before the frames of the theme.
		 *	It reads what is on disk and writes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											block => variant ('' for block.tpl) => [ 'pages' => how many page templates, 'frames' => how many templates of a header or a footer, 'last' => how many of them only in the last state, 'other' => how many of the other templates of the folder, 'templates' => template => [ 'live' => bool, 'last' => bool ] ]
		 */
		public static function uses( array &$appData ): array {

			$found = [];
			$frames = array_values( array_filter( self::_names( $appData, true ), static fn( string $name ): bool => Store::side( $name ) !== null ) );

			foreach( array_unique( array_merge( self::_names( $appData ), $frames ) ) as $name ) {

				$live = \Nino\Filesystem::getFileContent( $appData, '/templates/'. $name. '.tpl', null );
				$last = Store::side( $name ) === null ? Store::previous( $appData, $name )['source'] ?? null : null;

				foreach( [ 'live' => $live, 'last' => $last ] as $when => $source ) {

					if( is_string( $source ) === false )
						continue;

					foreach( Tree::read( $appData, $source ) as $node ) {

						$marks = isset( $node['n'] ) === true ? Tree::marks( $node ) : null;

						// Only a key and a variant that are words like those of a block are counted: any other mark is under no block
						if( $marks !== null && strlen( $marks['block'] ) <= \Nino\Components::NAME_LENGTH && preg_match( \Nino\Components::NAME, $marks['block'] ) === 1
							&& ( $marks['variant'] === '' || ( strlen( $marks['variant'] ) <= \Nino\Components::NAME_LENGTH && preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $marks['variant'] ) === 1 ) ) )
							$found[$marks['block']][$marks['variant']][$name][$when] = true;
					}
				}
			}

			$out = [];

			foreach( $found as $block => $variants )
				foreach( $variants as $variant => $templates ) {

					$entry = [ 'pages' => 0, 'frames' => 0, 'last' => 0, 'templates' => [] ];

					foreach( $templates as $name => $when ) {

						$entry['templates'][$name] = [ 'live' => isset( $when['live'] ), 'last' => isset( $when['last'] ) ];
						$entry[Store::side( (string) $name ) === null ? 'pages' : 'frames'] += isset( $when['live'] ) ? 1 : 0;
						$entry['last'] += isset( $when['live'] ) ? 0 : 1;
					}

					$out[$block][$variant] = $entry;
				}

			foreach( $out as $block => $variants )
				ksort( $out[$block], SORT_STRING );

			ksort( $out, SORT_STRING );

			return $out;
		}

		/**
		 *	The forms of the header and the footer the pages choose: for each side the words of the calls [frame /templates/frame-<side>-<word>] the page templates have as they stand, with how
		 *	many pages call each - a page once. The standard (no word) and none are no form and are not counted. It reads what is on disk and writes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											side => word => how many page templates; a side no page chooses a form for has no entry
		 */
		public static function words( array &$appData ): array {

			$out = [];

			foreach( self::_names( $appData ) as $name ) {

				$source = \Nino\Filesystem::getFileContent( $appData, '/templates/'. $name. '.tpl', null );

				if( is_string( $source ) === false )
					continue;

				$seen = [];

				foreach( Tree::read( $appData, $source ) as $node ) {

					$choice = isset( $node['n'] ) === true ? Tree::frameChoice( $node ) : null;

					if( $choice !== null && in_array( $choice[1], [ 'default', 'none' ], true ) === false && isset( $seen[$choice[0]. "\0". $choice[1]] ) === false ) {
						$seen[$choice[0]. "\0". $choice[1]] = true;
						$out[$choice[0]][$choice[1]] = ( $out[$choice[0]][$choice[1]] ?? 0 ) + 1;
					}
				}
			}

			return $out;
		}

		/**
		 *	The names of the templates the finders read: the page templates as they stand, and those of which the Builder kept a last state,
		 *	sorted; with $all every template of the folder - what a feature laid and a part a page includes as well - as it stands
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$all					Whether the templates the Builder cannot open are read too
		 *
		 *	@return 	array											[ name, ... ]
		 */
		private static function _names( array &$appData, bool $all = false ): array {

			$dir = \Nino\Filesystem::path( $appData, '/templates' );
			$names = [];

			foreach( $dir === '' ? [] : (array) glob( $dir. '/*.tpl' ) as $file ) {

				$name = basename( (string) $file, '.tpl' );

				if( is_link( (string) $file ) === false && ( $all === true || Store::named( $name ) !== null ) && preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]{0,79}$/D', $name ) === 1 )
					$names[$name] = true;
			}

			$kept = \Nino\Filesystem::path( $appData, Store::PREVIOUS );

			foreach( $kept === '' ? [] : (array) glob( $kept. '/*.php' ) as $file ) {

				$name = basename( (string) $file, '.php' );

				if( Store::named( $name ) !== null )
					$names[$name] = true;
			}

			ksort( $names );

			return array_map( 'strval', array_keys( $names ) );
		}

		/**
		 *	The looks the templates of the site name: for each component and each look the templates - every template below templates/, the page templates and the templates of a header or a
		 *	footer, those a feature laid and the parts a page includes, as they stand, and the last state the Builder kept of each page and frame, so that a look a last state holds is not taken away unseen - that have a call of the component with that look, at any depth of the tree,
		 *	counted once for a template; for each component the calls that name no look, which draw its standard, under 'bare'; and for each component the words of its additions - the words of Components::MODS a call
		 *	writes in mod - counted the same way under 'mods'. A look a call does not write is none and is not among the looks; nothing is told from the form of a tree. It reads what is on disk and writes nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'looks' => component => look => entry, 'bare' => component => entry, 'mods' => component => word => entry ]; an entry is [ 'pages' => how many page templates, 'frames' => how many templates of a header or a footer,
		 *																	'last' => how many of them only in the last state, 'other' => how many of the other templates of the folder, 'templates' => template => [ 'live' => bool, 'last' => bool ] ], and that of 'bare' has 'calls' as well: how many calls in the templates as they stand
		 */
		public static function looks( array &$appData ): array {

			$registry = \Nino\Components::components( $appData );
			$found = [];
			$bare = [];
			$added = [];

			foreach( self::_names( $appData, true ) as $name ) {

				$last = Store::named( $name ) === null ? null : Store::previous( $appData, $name )['source'] ?? null;

				foreach( [ 'live' => \Nino\Filesystem::getFileContent( $appData, '/templates/'. $name. '.tpl', null ), 'last' => $last ] as $when => $source ) {

					if( is_string( $source ) === false )
						continue;

					$named = [];
					$none = [];
					$words = [];
					self::_looksOf( Tree::read( $appData, $source ), $named, $none, $registry, $words );

					foreach( array_keys( $named ) as $key ) {

						[ $component, $look ] = explode( "\0", (string) $key );
						$found[$component][$look][$name][$when] = 1;
					}

					foreach( $none as $component => $calls )
						$bare[$component][$name][$when] = $calls;

					foreach( array_keys( $words ) as $key ) {

						[ $component, $word ] = explode( "\0", (string) $key );
						$added[$component][$word][$name][$when] = 1;
					}
				}
			}

			// A template is counted once, as a page or as a frame where its live source has the call, and as 'last' where only the last state of it has
			$entry = static function( array $templates ): array {

				$out = [ 'pages' => 0, 'frames' => 0, 'last' => 0, 'other' => 0, 'templates' => [] ];

				foreach( $templates as $name => $when ) {

					$out['templates'][$name] = [ 'live' => isset( $when['live'] ), 'last' => isset( $when['last'] ) ];

					if( isset( $when['live'] ) === false )
						$out['last']++;
					else if( Store::side( (string) $name ) !== null )
						$out['frames']++;
					else if( Store::named( (string) $name ) === null )
						$out['other']++;
					else
						$out['pages']++;
				}

				return $out;
			};

			$looks = [];
			$calls = [];

			foreach( $found as $component => $words )
				foreach( $words as $look => $templates ) {

					ksort( $templates, SORT_STRING );
					$looks[$component][$look] = $entry( $templates );
				}

			foreach( $bare as $component => $templates ) {

				ksort( $templates, SORT_STRING );
				$calls[$component] = $entry( $templates ) + [ 'calls' => array_sum( array_column( $templates, 'live' ) ) ];
			}

			$mods = [];

			foreach( $added as $component => $words )
				foreach( $words as $word => $templates ) {

					ksort( $templates, SORT_STRING );
					$mods[$component][$word] = $entry( $templates );
				}

			foreach( array_keys( $looks ) as $component )
				ksort( $looks[$component], SORT_STRING );

			foreach( array_keys( $mods ) as $component )
				ksort( $mods[$component], SORT_STRING );

			ksort( $looks, SORT_STRING );
			ksort( $calls, SORT_STRING );
			ksort( $mods, SORT_STRING );

			return [ 'looks' => $looks, 'bare' => $calls, 'mods' => $mods ];
		}

		/**
		 *	The looks the calls of a tree write, with the calls below them, the calls of a component that write none, and the additions they write in mod
		 *
		 *	@param		array			$nodes
		 *	@param		array			&$named				(reference) component, a null byte and the look => true
		 *	@param		array			&$none				(reference) component => how many calls of it write no look at all
		 *	@param		array			$registry			The components of the register, name => schema: a name that is none is no call of a component
		 *	@param		array			&$words				(reference) component, a null byte and the word of an addition => true: each word of MODS the call writes in mod
		 *
		 *	@return 	void
		 */
		private static function _looksOf( array $nodes, array &$named, array &$none, array $registry, array &$words ): void {

			foreach( $nodes as $node ) {

				if( isset( $node['n'] ) === false )
					continue;

				$look = $node['a']['look'] ?? null;

				if( is_string( $look ) === true && is_string( $node['n'] ) === true && strlen( $look ) <= \Nino\Components::NAME_LENGTH && preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $look ) === 1 )
					$named[$node['n']. "\0". $look] = true;
				else if( ( $look === null || $look === '' ) && is_string( $node['n'] ) === true && isset( $registry[$node['n']] ) === true )
					$none[$node['n']] = ( $none[$node['n']] ?? 0 ) + 1;

				// The words of mod are the words of MODS, as the kernel reads them: split at white space, any other word is none
				if( is_string( $node['n'] ) === true && is_string( $node['a']['mod'] ?? null ) === true )
					foreach( (array) preg_split( '/\s+/', $node['a']['mod'], -1, PREG_SPLIT_NO_EMPTY ) as $word )
						if( in_array( $word, array_merge( ...array_values( \Nino\Components::MODS ) ), true ) === true )
							$words[$node['n']. "\0". $word] = true;

				if( is_array( $node['c'] ?? null ) === true )
					self::_looksOf( $node['c'], $named, $none, $registry, $words );
			}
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
		 *	small. The texts are those of the language of the view - or the English ones, where the block has none in it -, the pictures are the kernel's. A picture the block has of its own
		 *	is made for the tile under the name TILE_SPACE and the key of the block, a folder of its own: no page's folder holds a file of a tile, and the same picture is the same file
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			The page the dialog is on, whose place in the site the draft takes
		 *	@param		string		$key
		 *	@param		string		$variant			The variant that is drawn, '' for block.tpl
		 *	@param		string		$locale
		 *	@param		bool			$own					Whether the pictures a block has of its own are drawn - for the one who may put the block in
		 *	@param		string		$side					The side the block is of: the page, or the header or the footer for a frame
		 *
		 *	@return 	array|null								[ 'template', 'source', 'fills', 'slots', 'locale' ], the draft; null for a key that \Nino\Blocks does not offer for a page
		 */
		public static function tile( array &$appData, string $template, string $key, string $variant, string $locale, bool $own = false, string $side = self::PAGE ): ?array {

			$block = self::block( $appData, $key, $variant, $side );

			return $block === null ? null : self::_tile( $appData, $template, $block, $locale, $own );
		}

		/**
		 *	The draft of the tile of a block that is not one of the register - one the theme lab keeps in its pool - made of the block as \Nino\Blocks::validate() answers it. The pictures
		 *	of the tile are the placeholders of the kernel: a picture a block has of its own is read from the register, which does not know this block. A block of the key of one of the register
		 *	gets the marks of that key
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			The page the dialog is on, whose place in the site the draft takes
		 *	@param		array			$block				The block as \Nino\Blocks::validate() answers it
		 *	@param		string		$locale
		 *	@param		string		$side					The side the block is of: the page, or the header or the footer for a frame
		 *	@param		string		$form					The form that is drawn: the name of a variant, '' for block.tpl
		 *
		 *	@return 	array|null								As tile() answers; null for a block that is not of this side, for a variant it has not (a name that is none of its variants, whatever it looks like) or that needs a feature that is off
		 */
		public static function tileOf( array &$appData, string $template, array $block, string $locale, string $side, string $form = '' ): ?array {

			$drawn = self::blockOf( $appData, $block, (string) ( $block['key'] ?? '' ), $form, $side );

			return $drawn === null ? null : self::_tile( $appData, $template, $drawn, $locale, false );
		}

		/**
		 *	The draft of a tile, made of a block as block() answers it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$template			The page the dialog is on
		 *	@param		array			$block				As block() answers
		 *	@param		string		$locale
		 *	@param		bool			$own					Whether the pictures a block has of its own are drawn
		 *
		 *	@return 	array											As tile() answers
		 */
		private static function _tile( array &$appData, string $template, array $block, string $locale, bool $own ): array {

			$key = (string) $block['key'];
			$registry = \Nino\Components::components( $appData );
			$fills = [];
			$pictures = [];
			$slots = [];

			foreach( self::places( $block, (string) $block['id'], $template ) as $place ) {

				if( $place['kind'] === 'image' ) {

					// The picture a block has of its own for a slot is the picture of the tile, for the one who may put the block in: made as the page makes it, under a name that comes of the bytes
					$spec = $block['images'][$place['name']] ?? null;
					$picture = $own === true && $spec !== null ? self::picture( $appData, $key, (string) $place['name'] ) : null;
					$file = $picture === null ? false : Pictures::stageOwn( $appData, $place['key'], $picture, (int) $spec['width'], (int) $spec['height'], '/template/'. self::TILE_SPACE. $key. '/'. $block['id']. '/'. $place['word'] );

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
	}
}

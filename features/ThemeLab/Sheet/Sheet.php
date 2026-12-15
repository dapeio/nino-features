<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Builder\Library;
	use Nino\Modules\Builder\Pictures;
	use Nino\Modules\Builder\Tree;
	use Nino\Modules\Theme;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Sheet		What a block of the working theme is for the lab: the folder blocks/<key>/ of the working theme, the list of them, and the sheet of the editor of the Builder that one of
	 *										them is - the draft of the Builder for one block, with the two calls of the frame of the site round it so that the page that draws it has its head and its foot, and the words
	 *										and the picture slots of the block in the namespace of a page of the site, the one the draft is drawn on. Nothing is kept here: a sheet is made from the files of the
	 *										working theme and from nothing a request names, and a block is written by Theme (Theme::write(), Theme::change()) and by nothing else
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Sheet {

		// The folder of the blocks in the working theme
		public const string DIR = 'blocks/';

		// The two calls every page of the site has round its blocks, and what the draft of a block has round it
		public const array FRAMES = Tree::FRAME_CALLS;

		// The longest id a root has: the kernel's rule for the id of the root of a block (the constant of \Nino\Blocks is private)
		public const int ID = 32;

		// The most blocks the list gives its screen
		public const int MOST = 200;

		// What the key of a variant is begun with where its name does not begin with a letter
		public const string VARIANT = 'variant-';

		// The name of the form that block.tpl is: no variant
		public const string PLAIN = '';

		// The size of a picture slot that is made without one: width and height of a picture of a page
		public const array PICTURE = [ 1200, 800 ];

		// What a section, a row and a column begin with in a new block: what the blocks of the basis write there, read from their templates. Padding, gap and the alignments
		// are the schema's own and are written nowhere
		public const array BEGIN = [ 'section-wrap' => [ 'ground' => 'base' ], 'section-row' => [ 'width' => 'narrow' ], 'section-col' => [] ];

		// What the kernel says of a block of a feature that a block of the working theme hides: the key of the other block is the winner's already
		private const string HIDDEN = '/^the key is the one of the block of "([^"]*)" already$/D';

		/**
		 *	The page a draft of a block is drawn on: the first page of the site, whose template gives the words of the draft their namespace and whose address is where the
		 *	preview is asked for
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$locale
		 *
		 *	@return 	array|null								[ 'template', 'address' ]; null where the site has no page
		 */
		public static function shell( array &$appData, string $locale ): ?array {

			foreach( \Nino\Modules\Builder\Pages::all( $appData, $locale ) as $page )
				if( preg_match( '/^page-[a-z0-9]+(?:-[a-z0-9]+)*$/D', (string) $page['template'] ) === 1 )
					return [ 'template' => (string) $page['template'], 'address' => (string) $page['path'] ];

			return null;
		}

		/**
		 *	The key a name makes: lower case letters, digits and hyphens - the umlauts written out - at most as long as a key may be, starting with a letter
		 *
		 *	@param		string		$name
		 *	@param		string		$prefix				What a name that does not begin with a letter is put behind: block- for a block, variant- for a variant
		 *
		 *	@return 	string										'' where the name has no letter and no digit
		 */
		public static function keyOf( string $name, string $prefix = 'block-' ): string {

			$key = \Nino\Feature::slug( trim( $name ), \Nino\Components::NAME_LENGTH );

			if( $key === '' )
				return '';

			if( preg_match( '/^[a-z]/', $key ) !== 1 )
				$key = rtrim( substr( $prefix. $key, 0, \Nino\Components::NAME_LENGTH ), '-' );

			return $key;
		}

		/**
		 *	The files of a block in a list of the files of the working theme: the path below blocks/<key>/ => the bytes
		 *
		 *	@param		array			$files				As Theme::current() answers them
		 *	@param		string		$key
		 *
		 *	@return 	array
		 */
		public static function folder( array $files, string $key ): array {

			$out = [];
			$stem = self::DIR. $key. '/';

			foreach( $files as $path => $bytes )
				if( str_starts_with( (string) $path, $stem ) === true )
					$out[substr( (string) $path, strlen( $stem ) )] = (string) $bytes;

			return $out;
		}

		/**
		 *	The keys the working theme has a folder of, the blocks the kernel does not list among them
		 *
		 *	@param		array			$files				As Theme::current() answers them
		 *
		 *	@return 	array											[ key, ... ], in the order of the paths
		 */
		public static function keys( array $files ): array {

			$keys = [];

			foreach( array_keys( $files ) as $path )
				if( preg_match( '#^blocks/([^/]+)/#', (string) $path, $found ) === 1 )
					$keys[$found[1]] = $found[1];

			return array_values( $keys );
		}

		/**
		 *	Who holds a key: the working theme (a folder of it), the project (a block of private/blocks/, listed or refused) and the features whose block of the key the kernel lists or hides
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	array											[ 'theme' => bool, 'project' => bool, 'features' => [ origin => label ] ]
		 */
		public static function held( array &$appData, string $key ): array {

			$listed = \Nino\Blocks::all( $appData )[$key] ?? null;
			$folder = (string) ( $appData['./nino/filesystem/contentpath'] ?? '' ). \Nino\Blocks::OWN. '/'. $key;
			$held = [ 'theme' => self::folder( Theme::current( $appData )['files'], $key ) !== [], 'project' => file_exists( $folder ) === true || is_link( $folder ) === true, 'features' => [] ];

			if( is_array( $listed ) === true ) {

				$origin = (string) $listed['origin'];

				if( $origin === 'project' )
					$held['project'] = true;
				else if( $origin === 'theme' )
					$held['theme'] = true;
				else
					$held['features'][$origin] = self::_label( $listed['label'] ?? $origin );
			}

			foreach( \Nino\Blocks::rejected( $appData ) as $where => $why ) {

				[ $origin, $name ] = array_pad( explode( '/', (string) $where, 2 ), 2, '' );

				if( $name !== $key )
					continue;

				if( $origin === 'project' )
					$held['project'] = true;
				else if( $origin === 'theme' )
					$held['theme'] = true;
				else if( preg_match( self::HIDDEN, (string) $why ) === 1 )
					$held['features'][$origin] = $held['features'][$origin] ?? self::_featureLabel( $appData, $origin );
			}

			return $held;
		}

		/**
		 *	The name of a feature as the register of the features has it, in English: what a hint says a block is hidden of
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$origin				The key of the feature
		 *
		 *	@return 	string
		 */
		private static function _featureLabel( array &$appData, string $origin ): string {
			return self::_label( \Nino\Features::all( $appData )[$origin]['name'] ?? $origin );
		}

		/**
		 *	A label of an origin as one line: the English text of a map, else its first
		 *
		 *	@param		mixed			$label
		 *
		 *	@return 	string
		 */
		private static function _label( mixed $label ): string {

			if( is_array( $label ) === true )
				$label = $label[\Nino\Blocks::FALLBACK] ?? reset( $label );

			return mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', is_string( $label ) === true ? $label : '' ), 0, 120 );
		}

		/**
		 *	The blocks of the working theme for the list, by the folder of the working theme and not by what the kernel lists: a block that a block of the project hides, or that the kernel
		 *	refuses, is a folder of the working theme and is listed with its state. Each block says what it hides: the blocks of features whose key it has
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$locale
		 *
		 *	@return 	array											[ [ key, name, names (locale => name), description, descriptions, category, side, variants (how many), forms (see forms()), unlisted (whether the block is left out of the choice of the pages), state => ok, hidden or refused, why, hides => [ [ origin, label ], ... ], looks => [ component => [ look, ... ] ] ], ... ] at most MOST, by the rank and the key
		 */
		public static function listed( array &$appData, string $locale ): array {

			$files = Theme::current( $appData )['files'];
			$all = \Nino\Blocks::all( $appData );
			$rejected = \Nino\Blocks::rejected( $appData );
			$out = [];

			foreach( self::keys( $files ) as $key ) {

				if( strlen( $key ) > \Nino\Components::NAME_LENGTH || preg_match( \Nino\Components::NAME, $key ) !== 1 )
					continue;

				$block = $all[$key] ?? null;
				$entry = [ 'key' => $key, 'name' => $key, 'names' => new \stdClass(), 'description' => '', 'descriptions' => new \stdClass(), 'category' => '', 'side' => Library::PAGE, 'variants' => 0, 'forms' => [], 'rank' => 0, 'unlisted' => false, 'state' => 'refused', 'why' => '', 'hides' => [], 'looks' => [] ];

				if( is_array( $block ) === true && (string) $block['origin'] === 'theme' ) {

					$entry['name'] = self::_localized( $block['name'], $locale, $key );
					$entry['description'] = self::_localized( $block['description'], $locale, '' );
					$entry['names'] = (object) array_map( 'strval', (array) $block['name'] );
					$entry['descriptions'] = (object) array_map( 'strval', (array) $block['description'] );
					$entry['category'] = (string) $block['category'];
					$entry['side'] = (string) $block['side'];
					$entry['variants'] = count( (array) ( $block['variants'] ?? [] ) );
					$entry['forms'] = self::forms( $block, $locale );
					$entry['rank'] = (int) $block['rank'];
					$entry['unlisted'] = ( $block['unlisted'] ?? false ) === true;
					$entry['state'] = ( $block['missing'] ?? [] ) === [] ? 'ok' : 'resting';
					$entry['looks'] = (array) ( $block['looks'] ?? [] );

					foreach( $rejected as $where => $why )
						if( str_ends_with( (string) $where, '/'. $key ) === true && str_starts_with( (string) $where, 'theme/' ) === false && str_starts_with( (string) $where, 'project/' ) === false
							&& preg_match( self::HIDDEN, (string) $why, $found ) === 1 && $found[1] === 'theme' ) {

							$origin = substr( (string) $where, 0, -strlen( '/'. $key ) );
							$entry['hides'][] = [ 'origin' => $origin, 'label' => self::_featureLabel( $appData, $origin ) ];
						}
				}
				else {

					$why = (string) ( $rejected['theme/'. $key] ?? '' );
					$entry['state'] = preg_match( self::HIDDEN, $why, $found ) === 1 ? 'hidden' : 'refused';
					$entry['why'] = $entry['state'] === 'hidden' ? (string) $found[1] : mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $why ), 0, 300 );
					$entry['name'] = self::_nameOf( $files, $key, $locale );
				}

				$out[] = $entry;
			}

			usort( $out, static fn( array $one, array $other ): int => [ $one['side'], $one['rank'], $one['key'] ] <=> [ $other['side'], $other['rank'], $other['key'] ] );

			return array_slice( $out, 0, self::MOST );
		}

		/**
		 *	The forms a block has for the screen: block.tpl under the name '' and then each variant in the order of block.json, each with its label in each language and the features it lacks
		 *
		 *	@param		array			$block				As \Nino\Blocks::all() lists it
		 *	@param		string		$locale
		 *
		 *	@return 	array											[ [ 'name', 'label', 'labels' => locale => label, 'missing' => [ feature, ... ], 'standard' => whether it is the standard form, 'concealed' => whether it is hidden from the choice ], ... ]; [] where the block has no variant
		 */
		public static function forms( array $block, string $locale ): array {

			if( (array) ( $block['variants'] ?? [] ) === [] )
				return [];

			$standard = (string) ( $block['standard'] ?? '' );
			$forms = [ [ 'name' => '', 'label' => self::_localized( $block['form'] ?? null, $locale, '' ), 'labels' => (object) array_map( 'strval', (array) ( $block['form'] ?? [] ) ), 'missing' => array_values( array_map( 'strval', (array) ( $block['missing'] ?? [] ) ) ), 'standard' => $standard === '', 'concealed' => ( $block['hidden'] ?? false ) === true ] ];

			foreach( (array) $block['variants'] as $name => $variant )
				$forms[] = [ 'name' => (string) $name, 'label' => self::_localized( $variant['label'] ?? null, $locale, (string) $name ), 'labels' => (object) array_map( 'strval', (array) ( $variant['label'] ?? [] ) ), 'missing' => array_values( array_map( 'strval', (array) ( $variant['missing'] ?? [] ) ) ), 'standard' => $standard === (string) $name, 'concealed' => ( $variant['hidden'] ?? false ) === true ];

			return $forms;
		}

		/**
		 *	A text of a map of languages as a screen has it: the language, else English, else the first
		 *
		 *	@param		mixed			$map
		 *	@param		string		$locale
		 *	@param		string		$none					What a map that has nothing is
		 *
		 *	@return 	string
		 */
		private static function _localized( mixed $map, string $locale, string $none ): string {

			if( is_array( $map ) === false )
				return is_string( $map ) === true ? mb_substr( $map, 0, 240 ) : $none;

			$text = $map[$locale] ?? $map[\Nino\Blocks::FALLBACK] ?? ( $map === [] ? '' : reset( $map ) );

			return is_string( $text ) === true && $text !== '' ? mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ), 0, 240 ) : $none;
		}

		/**
		 *	The name a block has in its block.json, for a block that the kernel does not list
		 *
		 *	@param		array			$files
		 *	@param		string		$key
		 *	@param		string		$locale
		 *
		 *	@return 	string										The key where the file says no name
		 */
		private static function _nameOf( array $files, string $key, string $locale ): string {

			$meta = json_decode( (string) ( $files[self::DIR. $key. '/block.json'] ?? '' ), true );

			return is_array( $meta ) === true ? self::_localized( $meta['name'] ?? null, $locale, $key ) : $key;
		}

		/**
		 *	The id of the root a block gets from its key: the key cut to the length of an id, and - where another block of the library has the id - the first of -b, -c ... that is free,
		 *	the stem cut so that it fits. The blocks of one form are told apart by the id of their root, which a block that is put in on a page keeps. The id of a block of a page does not end in
		 *	-<number>, however many of them the key ends in: that is the number a copy has on a page, which saving the block takes off the root (Custom::parts), and an id that ended so would be another one after the first save
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *	@param		string		$except				A key whose id does not count - the block that is renamed
		 *
		 *	@return 	string
		 */
		public static function rootId( array &$appData, string $key, string $except = '', string $side = Library::PAGE ): string {

			$stem = rtrim( substr( $key, 0, self::ID ), '-' );

			// Saving takes off one -<number> after another until none is left, so the id is cut the same way
			while( $side === Library::PAGE && preg_match( '/-\d+$/', $stem ) === 1 )
				$stem = rtrim( (string) preg_replace( '/-\d+$/', '', $stem ), '-' );

			$taken = [];

			foreach( array_keys( \Nino\Blocks::all( $appData ) ) as $other ) {

				$id = (string) ( \Nino\Blocks::get( $appData, (string) $other )['id'] ?? '' );

				if( $id !== '' && (string) $other !== $except )
					$taken[$id] = true;
			}

			if( isset( $taken[$stem] ) === false )
				return $stem;

			for( $number = 2; $number < 1000; $number++ ) {

				// Letters, not a number: -b, -c ... -z, -ba ...
				$tail = '-'. ( $number <= 26 ? chr( 96 + $number ) : chr( 96 + intdiv( $number - 1, 26 ) ). chr( 97 + ( $number - 1 ) % 26 ) );
				$id = rtrim( substr( $stem, 0, self::ID - strlen( $tail ) ), '-' ). $tail;

				if( isset( $taken[$id] ) === false )
					return $id;
			}

			return $stem;
		}

		/**
		 *	A block with a root of a section - a header or a footer for the block of that side -, a row and a column and nothing in them, as Library::block() answers a block
		 *
		 *	@param		string		$id						The id of the root
		 *	@param		string		$side					page, header or footer
		 *
		 *	@return 	array
		 */
		public static function blank( string $id, string $side = Library::PAGE ): array {

			$wrap = [ Library::PAGE => 'section-wrap', 'header' => 'header-wrap', 'footer' => 'footer-wrap' ][$side] ?? 'section-wrap';
			$begin = self::BEGIN[$wrap] ?? [];
			$root = [ 'n' => $wrap, 's' => '', 'a' => [ 'id' => $id ] + $begin, 'c' => [ [ 'n' => 'section-row', 's' => '', 'a' => self::BEGIN['section-row'], 'c' => [ [ 'n' => 'section-col', 's' => '', 'a' => self::BEGIN['section-col'], 'c' => [] ] ] ] ] ];

			return [ 'key' => '', 'id' => $id, 'tree' => Tree::strip( \Nino\Markup::layout( [ $root ], 0 ) ), 'known' => [], 'texts' => [ \Nino\Blocks::FALLBACK => [] ], 'slots' => [], 'images' => [] ];
		}

		/**
		 *	The template of a form that has nothing in it yet: the root of the side with a row and a column
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The id of the root
		 *	@param		string		$side					page, header or footer
		 *
		 *	@return 	string
		 */
		public static function template( array &$appData, string $id, string $side = Library::PAGE ): string {
			return rtrim( \Nino\Markup::write( self::blank( $id, $side )['tree'], \Nino\Components::containers( $appData ) ) ). "\n";
		}

		/**
		 *	The id of the root of a template, as the file has it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$source				The template
		 *
		 *	@return 	string										'' where the template has no root with an id
		 */
		public static function idOf( array &$appData, string $source ): string {

			foreach( \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ) ) as $node )
				if( is_string( $node['n'] ?? null ) === true )
					return is_string( $node['a']['id'] ?? null ) === true ? $node['a']['id'] : '';

			return '';
		}

		/**
		 *	The parts of a new block that has nothing in it yet: block.json, block.tpl and an empty text file for each language
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$id						The id of the root
		 *	@param		array			$names				locale => name
		 *	@param		string		$category
		 *	@param		string		$side					page, header or footer
		 *
		 *	@return 	array											[ 'json', 'tpl', 'texts' ]
		 */
		public static function begun( array &$appData, string $id, array $names, string $category, string $side = Library::PAGE ): array {

			$flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
			$meta = [ 'name' => $names, 'description' => $names, 'category' => $category, 'rank' => \Nino\Modules\Builder\Custom::RANK ];
			$parts = [ 'json' => json_encode( $meta, $flags ). "\n", 'tpl' => self::template( $appData, $id, $side ), 'texts' => [] ];

			foreach( array_keys( $names ) as $locale )
				$parts['texts'][(string) $locale] = "{}\n";

			return $parts;
		}

		/**
		 *	The parts of a block of the working theme as its folder holds them: block.json, block.tpl, the words of each language, the pictures and the templates of its variants
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	array|null								[ 'json', 'tpl', 'texts' => locale => text, 'pictures' => file => bytes, 'variants' => name => text ]; null where the folder has no block.json or no block.tpl
		 */
		public static function partsOf( array &$appData, string $key ): ?array {

			$own = self::folder( Theme::current( $appData )['files'], $key );

			if( isset( $own['block.json'], $own['block.tpl'] ) === false )
				return null;

			$parts = [ 'json' => $own['block.json'], 'tpl' => $own['block.tpl'], 'texts' => [], 'pictures' => [], 'variants' => [] ];

			foreach( $own as $path => $bytes ) {

				if( preg_match( '#^text/([a-z]{2}_[A-Z]{2})\.json$#D', (string) $path, $found ) === 1 )
					$parts['texts'][$found[1]] = $bytes;
				else if( preg_match( '#^images/([a-z0-9]+(?:-[a-z0-9]+)*\.(?:svg|webp|png|jpg))$#D', (string) $path, $found ) === 1 )
					$parts['pictures'][$found[1]] = $bytes;
				else if( preg_match( '#^variants/([a-z0-9]+(?:-[a-z0-9]+)*)\.tpl$#D', (string) $path, $found ) === 1 )
					$parts['variants'][$found[1]] = $bytes;
			}

			return $parts;
		}

		/**
		 *	What the files of a block are to be after a write: the paths of blocks/<key>/ that the parts make, and null for each file of the block that the parts take away - a picture of a
		 *	slot that is gone, a language that has no words any more, a variant the parts do not name. Parts that have no 'variants' leave the templates of the variants as they are
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *	@param		array			$parts				'json', 'tpl', 'texts', 'pictures', and 'variants' (name => template) where the parts say which variants there are
		 *
		 *	@return 	array											path => bytes, or null
		 */
		public static function files( array &$appData, string $key, array $parts ): array {

			$stem = self::DIR. $key. '/';
			$files = [ $stem. 'block.json' => (string) $parts['json'], $stem. 'block.tpl' => (string) $parts['tpl'] ];

			foreach( (array) $parts['texts'] as $locale => $text )
				$files[$stem. 'text/'. $locale. '.json'] = (string) $text;

			foreach( (array) ( $parts['pictures'] ?? [] ) as $file => $bytes )
				$files[$stem. 'images/'. $file] = (string) $bytes;

			foreach( is_array( $parts['variants'] ?? null ) === true ? $parts['variants'] : [] as $name => $source )
				$files[$stem. 'variants/'. $name. '.tpl'] = (string) $source;

			$named = is_array( $parts['variants'] ?? null ) === true;

			foreach( self::folder( Theme::current( $appData )['files'], $key ) as $path => $bytes )
				if( ( str_starts_with( $path, 'text/' ) === true || str_starts_with( $path, 'images/' ) === true || ( $named === true && str_starts_with( $path, 'variants/' ) === true ) ) && isset( $files[$stem. $path] ) === false )
					$files[$stem. $path] = null;

			return $files;
		}

		/**
		 *	The names a template of a block reads, as the kernel reads them: the names of its texts and of its pictures, by the name they have in the files of the block. A template that needs a
		 *	feature that is off is not read to the end by the kernel; every source it names - a word that begins with ~ - counts for both there, by the id above it as the kernel reads such a template
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The block, as the kernel lists it
		 *	@param		string		$form					'' for block.tpl, else the name of a variant
		 *	@param		string		$source				The template as the folder has it
		 *
		 *	@return 	array											[ 'texts' => [ name => true ], 'images' => [ name => true ] ]
		 */
		public static function reads( array &$appData, string $key, string $form, string $source ): array {

			$listed = \Nino\Blocks::get( $appData, $key );
			$slots = $form === '' ? ( $listed['slots'] ?? null ) : ( $listed['variants'][$form]['slots'] ?? null );
			$out = [ 'texts' => [], 'images' => [] ];

			if( is_array( $slots ) === true ) {

				foreach( $slots as $slot )
					$out[$slot['kind'] === 'image' ? 'images' : 'texts'][(string) $slot['name']] = true;

				return $out;
			}

			$names = [];
			self::_sources( \Nino\Markup::parse( $source, \Nino\Components::containers( $appData ) ), self::idOf( $appData, $source ), '', 0, $names );

			foreach( $names as $name )
				$out['texts'][$name] = $out['images'][$name] = true;

			return $out;
		}

		/**
		 *	The names of the sources a template names, below the id of its root, as the kernel reads a template whose components it does not know
		 *
		 *	@param		array			$nodes
		 *	@param		string		$root					The id of the root
		 *	@param		string		$scope				The id of the call above
		 *	@param		int				$depth
		 *	@param		array			$names				(reference) the names, in the order they are found
		 */
		private static function _sources( array $nodes, string $root, string $scope, int $depth, array &$names ): void {

			if( $depth > \Nino\Markup::MAX_DEPTH )
				return;

			foreach( $nodes as $node ) {

				if( is_array( $node ) === false || is_string( $node['n'] ?? null ) === false )
					continue;

				$here = is_string( $node['a']['id'] ?? null ) === true ? $node['a']['id'] : $scope;
				$inner = $here === $root || str_starts_with( $here, $root. '-' ) === false ? '' : substr( $here, strlen( $root ) + 1 );

				foreach( array_merge( [ $node['s'] ?? null ], array_values( (array) ( $node['a'] ?? [] ) ) ) as $word )
					if( is_string( $word ) === true && $word !== '' && $word[0] === '~' )
						$names[] = ( $inner === '' ? '' : $inner. '-' ). substr( $word, 1 );

				if( is_array( $node['c'] ?? null ) === true )
					self::_sources( $node['c'], $root, $here, $depth + 1, $names );
			}
		}

		/**
		 *	The texts and the picture slots of a block after the template of one form was saved: texts and pictures belong to the block, and the templates of its forms share them. What the
		 *	saved template reads is what the sheet says - a text two templates read has one value, the sheet's; what only another template reads stays as the block has it; what only the
		 *	saved template read in the file that was there and no template reads in the new one goes. The words of a language the sheet has none of are those of English
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The block
		 *	@param		string		$form					'' for block.tpl, else the name of the variant that was saved
		 *	@param		array			$old					partsOf() of the block before
		 *	@param		array			$made					'json' and 'texts' as Custom::parts() made them from the sheet
		 *
		 *	@return 	array											[ 'images' => the slots of block.json, 'texts' => locale => the bytes of the file ]
		 */
		public static function united( array &$appData, string $key, string $form, array $old, array $made ): array {

			$before = self::reads( $appData, $key, $form, $form === '' ? (string) $old['tpl'] : (string) ( $old['variants'][$form] ?? '' ) );
			$others = self::others( $appData, $key, $form, $old );

			// A name goes where the saved template read it in the old file, no other template reads it, and the sheet has not got it
			$goes = static fn( string $name, string $kind ): bool => isset( $before[$kind][$name] ) === true && isset( $others[$kind][$name] ) === false;

			$meta = json_decode( (string) $made['json'], true );
			$was = json_decode( (string) $old['json'], true );
			$images = is_array( $meta['images'] ?? null ) === true ? $meta['images'] : [];

			foreach( (array) ( is_array( $was ) === true ? ( $was['images'] ?? [] ) : [] ) as $name => $slot )
				if( isset( $images[$name] ) === false && $goes( (string) $name, 'images' ) === false )
					$images[$name] = $slot;

			$had = [];

			foreach( $old['texts'] as $locale => $bytes ) {

				$words = json_decode( (string) $bytes, true );
				$had[(string) $locale] = is_array( $words ) === true ? $words : [];
			}

			$texts = [];

			foreach( (array) $made['texts'] as $locale => $bytes ) {

				$words = json_decode( (string) $bytes, true );
				$words = is_array( $words ) === true ? $words : [];

				foreach( $had[\Nino\Blocks::FALLBACK] ?? [] as $name => $text )
					if( isset( $words[$name] ) === false && $goes( (string) $name, 'texts' ) === false )
						$words[$name] = $had[$locale][$name] ?? $text;

				$texts[(string) $locale] = $words === [] ? "{}\n" : json_encode( $words, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n";
			}

			return [ 'images' => $images, 'texts' => $texts ];
		}

		/**
		 *	What the other templates of the block read: the names of the texts and the places of the pictures, each with true
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The block
		 *	@param		string		$form					The template that is not asked: '' for block.tpl, else the name of a variant
		 *	@param		array			$old					partsOf() of the block
		 *
		 *	@return 	array											[ 'texts' => name => true, 'images' => name => true ]
		 */
		private static function others( array &$appData, string $key, string $form, array $old ): array {

			$others = [ 'texts' => [], 'images' => [] ];

			foreach( array_merge( [ '' => (string) $old['tpl'] ], (array) $old['variants'] ) as $name => $source )
				if( (string) $name !== $form )
					foreach( self::reads( $appData, $key, (string) $name, (string) $source ) as $kind => $names )
						$others[$kind] += $names;

			return $others;
		}

		/**
		 *	The names a sheet may not give to a text or a picture place of its own: those the other templates of the block read. A name is the block's, whatever template reads it, so a new
		 *	text of a template that is called as one of another template would be that text; the sheet is told these names and takes others
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The block
		 *	@param		string		$form					The template the sheet is: '' for block.tpl
		 *
		 *	@return 	array											The names, in the order the blocks read them
		 */
		public static function taken( array &$appData, string $key, string $form ): array {

			$others = self::others( $appData, $key, $form, self::partsOf( $appData, $key ) );

			return array_map( 'strval', array_keys( $others['texts'] + $others['images'] ) );
		}

		/**
		 *	The parts of a block without one of its variants: the template is gone, and so is every text and every picture slot that no other template reads, with the file of its picture
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					The block
		 *	@param		string		$variant			The variant that goes
		 *	@param		array			$old					partsOf() of the block before
		 *
		 *	@return 	array											'json', 'tpl', 'texts', 'pictures', 'variants' as partsOf() has them
		 */
		public static function without( array &$appData, string $key, string $variant, array $old ): array {

			$before = self::reads( $appData, $key, $variant, (string) ( $old['variants'][$variant] ?? '' ) );
			$others = [ 'texts' => [], 'images' => [] ];

			foreach( array_merge( [ '' => (string) $old['tpl'] ], array_diff_key( (array) $old['variants'], [ $variant => 1 ] ) ) as $name => $source )
				foreach( self::reads( $appData, $key, (string) $name, (string) $source ) as $kind => $names )
					$others[$kind] += $names;

			$goes = array_diff_key( $before['texts'], $others['texts'] );
			$slots = array_diff_key( $before['images'], $others['images'] );
			$meta = json_decode( (string) $old['json'], true );
			$meta = is_array( $meta ) === true ? $meta : [];
			$parts = [ 'json' => '', 'tpl' => $old['tpl'], 'texts' => [], 'pictures' => [], 'variants' => array_diff_key( (array) $old['variants'], [ $variant => 1 ] ) ];

			unset( $meta['variants'][$variant] );

			// block.tpl is the standard form where the standard form goes, and the standard form is always offered
			if( (string) ( $meta['standard'] ?? '' ) === $variant )
				unset( $meta['standard'], $meta['hidden'] );

			// The one form that is left is block.tpl and the standard form
			if( ( $meta['variants'] ?? [] ) === [] )
				unset( $meta['variants'], $meta['label'], $meta['standard'], $meta['hidden'] );

			if( isset( $meta['images'] ) === true ) {

				$meta['images'] = array_diff_key( (array) $meta['images'], $slots );

				if( $meta['images'] === [] )
					unset( $meta['images'] );
			}

			foreach( (array) $old['texts'] as $locale => $bytes ) {

				$words = array_diff_key( (array) json_decode( (string) $bytes, true ), $goes );
				$parts['texts'][(string) $locale] = $words === [] ? "{}\n" : json_encode( $words, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n";
			}

			foreach( (array) $old['pictures'] as $file => $bytes )
				if( isset( $slots[(string) preg_replace( '/\.[a-z]+$/D', '', (string) $file )] ) === false )
					$parts['pictures'][(string) $file] = $bytes;

			$parts['json'] = json_encode( $meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ). "\n";

			return $parts;
		}

		/**
		 *	Every file of a block as a removal: the paths of its folder, each null
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *
		 *	@return 	array											path => null
		 */
		public static function removal( array &$appData, string $key ): array {

			$out = [];

			foreach( array_keys( self::folder( Theme::current( $appData )['files'], $key ) ) as $path )
				$out[self::DIR. $key. '/'. $path] = null;

			return $out;
		}

		/**
		 *	The words and the slots of a block as the page they are drawn on has them: the key of each text and picture is below the namespace of the page and the id of its scope
		 *
		 *	@param		array			$block				As Library::block() answers it
		 *	@param		string		$template			The page
		 *	@param		string		$locale
		 *
		 *	@return 	array											'texts' => key => language => text, 'slots' => uri => [ label, labels (language => label), width, height, filename ]
		 */
		public static function state( array $block, string $template, string $locale ): array {

			$texts = [];
			$slots = [];

			foreach( Library::places( $block, (string) $block['id'], $template ) as $place ) {

				if( $place['kind'] === 'image' ) {

					$image = (array) ( $block['images'][$place['name']] ?? [] );
					$labels = is_array( $image['label'] ?? null ) === true ? array_map( 'strval', $image['label'] ) : [];
					$label = $labels !== [] ? (string) ( $labels[$locale] ?? $labels[\Nino\Blocks::FALLBACK] ?? reset( $labels ) ) : (string) ( $image['label'] ?? $place['word'] );
					$slots[$place['key']] = [ 'label' => $label, 'labels' => $labels, 'width' => (int) ( $image['width'] ?? 0 ), 'height' => (int) ( $image['height'] ?? 0 ), 'filename' => null ];
					continue;
				}

				foreach( (array) $block['texts'] as $language => $words )
					if( is_string( $words[$place['name']] ?? null ) === true )
						$texts[$place['key']][(string) $language] = $words[$place['name']];
			}

			ksort( $texts );
			ksort( $slots );

			return [ 'texts' => $texts, 'slots' => $slots ];
		}

		/**
		 *	The draft of a block as it is drawn for the person who works on it: a column with nothing in it holds a quiet place with a sentence - where a component goes - and is
		 *	no empty hole. What is drawn is for the preview alone; the tree of the sheet and what is saved have no such place
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$nodes				A list of nodes of the tree
		 *	@param		string		$hint					The sentence; none leaves the nodes as they are
		 *
		 *	@return 	array
		 */
		public static function hinted( array &$appData, array $nodes, string $hint ): array {

			$hint = trim( mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F<>&"\[\]]+/u', ' ', strip_tags( $hint ) ), 0, 80, 'UTF-8' ) );

			if( $hint === '' )
				return $nodes;

			$place = str_replace( '[[hint]]', htmlspecialchars( $hint, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ), rtrim( \Nino\Feature::template( $appData, \Nino\Modules\ThemeLab::TEMPLATES, 'place' ) ) );

			return self::_placed( $nodes, $place );
		}

		/**
		 *	The nodes with the place put in each column that has nothing in it
		 *
		 *	@param		array			$nodes
		 *	@param		string		$place				The markup of the place
		 *
		 *	@return 	array
		 */
		private static function _placed( array $nodes, string $place ): array {

			foreach( $nodes as $index => $node ) {

				if( isset( $node['n'] ) === false || is_array( $node['c'] ?? null ) === false )
					continue;

				$node['c'] = self::_placed( $node['c'], $place );

				$pieces = array_filter( $node['c'], static fn( array $inner ): bool => isset( $inner['n'] ) === true || isset( $inner['f'] ) === true || trim( (string) ( $inner['t'] ?? '' ), " \t\r\n" ) !== '' );

				if( $node['n'] === 'section-col' && $pieces === [] )
					$node['c'] = [ [ 't' => "\n" ], [ 't' => $place ], [ 't' => "\n" ] ];

				$nodes[$index] = $node;
			}

			return $nodes;
		}

		/**
		 *	The template a draft of a block is: the two calls of the frame and the block between them, each on a line of its own, as the kernel writes a template
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$tree					The tree of the block, laid out and stripped
		 *
		 *	@return 	string
		 */
		public static function source( array &$appData, array $tree ): string {
			return '['. 'template '. self::FRAMES[0]. "]\n". rtrim( \Nino\Markup::write( $tree, \Nino\Components::containers( $appData ) ) ). "\n[template ". self::FRAMES[1]. "]\n";
		}

		/**
		 *	The block of the library as the sheet has it: the marks of a block that is put in a page are not the block's, so the root is without them
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key
		 *	@param		string		$side
		 *	@param		string		$variant			The variant whose template is the sheet; '' for block.tpl
		 *
		 *	@return 	array|null								Library::block() of the block, its root unmarked; null where the kernel offers no such block or the template needs a feature that is off
		 */
		public static function block( array &$appData, string $key, string $side, string $variant = self::PLAIN ): ?array {

			$block = Library::block( $appData, $key, $variant, $side );

			if( $block === null )
				return null;

			foreach( $block['tree'] as $at => $node )
				if( isset( $node['n'] ) === true )
					$block['tree'][$at] = Tree::unmarked( $node );

			return $block;
		}

		/**
		 *	The sheet of a block, in the form of the answer of an opened page: what the editor of the Builder takes to draw it and work on it
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$block				As block() answers it, or blank()
		 *	@param		array			$shell				As shell() answers it
		 *	@param		string		$locale
		 *	@param		string		$key					'' for a draft of a block that is not there yet
		 *	@param		string		$side
		 *	@param		string		$variant			The template the sheet is: the name of a variant, '' for block.tpl
		 *
		 *	@return 	array
		 */
		public static function draft( array &$appData, array $block, array $shell, string $locale, string $key, string $side, string $variant = self::PLAIN ): array {

			$registry = \Nino\Components::components( $appData );
			$template = $shell['template'];
			$nodes = Tree::read( $appData, self::source( $appData, $block['tree'] ) );
			$state = self::state( $block, $template, $locale );
			$sources = Tree::sources( $nodes, $registry, $template );
			$links = [];

			foreach( \Nino\Pages::all( $appData ) as $page )
				if( preg_match( '#^/(?:[A-Za-z0-9._~-]+(?:/[A-Za-z0-9._~-]+)*)?$#D', (string) $page['uri'] ) === 1 )
					$links[] = [ 'uri' => (string) $page['uri'], 'name' => (string) ( $page['names'][$locale] ?? '' ) !== '' ? (string) $page['names'][$locale] : (string) $page['uri'] ];

			return [
				'template'		=> $template,
				'frame'				=> false,
				'side'				=> $side,
				'tree'				=> $nodes,
				'sources'			=> $sources,
				'shared'			=> self::shared( $appData, $sources, $template, $locale ),
				'uses'				=> new \stdClass(),
				// No text at all is an empty map, not the empty list a PHP array of nothing is in JSON: the editor adds a key to it
				'texts'				=> $state['texts'] === [] ? new \stdClass() : $state['texts'],
				'known'				=> Tree::known( $nodes, $registry ),
				'slots'				=> array_keys( $state['slots'] ),
				'images'			=> Pictures::shown( $appData, $state['slots'] ),
				'own'					=> self::own( $appData, $key ),
				'address'			=> $shell['address'],
				'last'				=> 0,
				'unback'			=> '',
				'schemas'			=> Tree::schemas( $appData, $nodes, $registry ),
				'findings'		=> Tree::findings( $appData, $nodes ),
				'links'				=> $links,
				'variants'		=> [],
				'form'				=> $variant,
				'taken'				=> self::taken( $appData, $key, $variant ),
				'details'			=> self::details( $appData, $key, $block ),
				'titles'			=> new \stdClass(),
				'contentLocale'	=> $locale,
				'native'			=> \Nino\Locales::getNativeLocale( $appData ),
				'locales'			=> \Nino\Admin\Admin::textLocales( $appData ),
				'dir'					=> (string) ( $appData['/nino/dir'] ?? '' ),
				'level'				=> \Nino\Modules\Builder::LEVEL_DESIGN,
				'dim'					=> (string) \Nino\Features::setting( $appData, 'builder', 'dim', 'frame' ),
			];
		}

		/**
		 *	The texts of the site a sheet reads - a block of a frame names a key of the text store as the source of a call: what it says in the language of the sheet, as the editor shows it
		 *	at the component. The words of the block itself are the sheet's own
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$sources			As Tree::sources() answers them
		 *	@param		string		$template			The page the sheet is drawn on
		 *	@param		string		$locale
		 *
		 *	@return 	array|\stdClass							key => text
		 */
		public static function shared( array &$appData, array $sources, string $template, string $locale ): array|\stdClass {

			$out = [];

			foreach( $sources as $entry ) {

				$key = (string) ( $entry['key'] ?? '' );

				if( ( $entry['kind'] ?? '' ) !== 'text' || $key === '' || $key[0] !== '/' || str_starts_with( $key, '/template/'. $template. '/' ) === true || isset( $out[$key] ) === true )
					continue;

				$words = (array) ( \Nino\Text::entry( $appData, $key, false )['values'] ?? [] );
				$text = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( strip_tags( (string) ( $words[$locale] ?? $words['*'] ?? ( $words === [] ? '' : reset( $words ) ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );

				if( $text !== '' )
					$out[$key] = mb_substr( $text, 0, 120 );
			}

			return $out === [] ? new \stdClass() : $out;
		}

		/**
		 *	The pictures a block of the working theme has of its own, by the place they are for
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					'' for a block that is not there yet
		 *
		 *	@return 	array|\stdClass							place => 'png', 'jpg', 'webp' or 'svg'
		 */
		public static function own( array &$appData, string $key ): array|\stdClass {

			$list = [];

			foreach( array_keys( $key === '' ? [] : ( self::partsOf( $appData, $key )['pictures'] ?? [] ) ) as $file )
				if( preg_match( '/^([a-z0-9]+(?:-[a-z0-9]+)*)\.(svg|webp|png|jpg)$/D', (string) $file, $found ) === 1 )
					$list[$found[1]] = $found[2];

			return $list === [] ? new \stdClass() : $list;
		}

		/**
		 *	The details of a block as the editor shows them: the name and the description in each language, the category, the rank and the places of the pictures, each with the
		 *	words of its label, its kind of placeholder and its size, and whether a call of the block still reads it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$key					'' for a draft of a block that is not there yet
		 *	@param		array			$block				As block() answers it
		 *
		 *	@return 	array
		 */
		public static function details( array &$appData, string $key, array $block ): array {

			$listed = $key === '' ? null : \Nino\Blocks::get( $appData, $key );
			$side = (string) ( $listed['side'] ?? Library::PAGE );

			if( $listed === null )
				return [ 'side' => $side, 'names' => new \stdClass(), 'descriptions' => new \stdClass(), 'category' => 'content', 'rank' => 0, 'images' => new \stdClass(), 'locales' => array_keys( (array) ( $block['texts'] ?? [] ) ), 'placeholders' => array_keys( \Nino\Images::PLACEHOLDERS ) ];

			$read = [];

			foreach( (array) ( $block['slots'] ?? [] ) as $slot )
				if( ( $slot['kind'] ?? '' ) === 'image' )
					$read[(string) $slot['name']] = true;

			$images = [];

			foreach( (array) ( $listed['images'] ?? [] ) as $name => $image )
				$images[(string) $name] = [ 'placeholder' => (string) $image['placeholder'], 'width' => (int) $image['width'], 'height' => (int) $image['height'], 'label' => (object) array_map( 'strval', (array) $image['label'] ), 'used' => isset( $read[(string) $name] ) ];

			return [
				'side'					=> $side,
				'reads'					=> \Nino\Blocks::reads( $listed ),
				'names'					=> (object) array_map( 'strval', (array) $listed['name'] ),
				'descriptions'	=> (object) array_map( 'strval', (array) $listed['description'] ),
				'category'			=> (string) $listed['category'],
				'rank'					=> (int) $listed['rank'],
				'images'				=> $images === [] ? new \stdClass() : $images,
				'locales'				=> array_map( 'strval', (array) $listed['locales'] ),
				'placeholders'	=> array_keys( \Nino\Images::PLACEHOLDERS ),
			];
		}

		/**
		 *	The index of the block in the top level of a tree that is a sheet - the two calls of the frame, the block and blanks and nothing else - null for any other tree. The block is
		 *	the root of the side that is asked for: a component whose schema says that side
		 *
		 *	@param		array 		&$appData
		 *	@param		array			$nodes
		 *	@param		string		$side					page, header or footer
		 *
		 *	@return 	int|null
		 */
		public static function rootAt( array &$appData, array $nodes, string $side = Library::PAGE ): ?int {

			$at = null;
			$frames = [];

			foreach( $nodes as $index => $node ) {

				if( isset( $node['n'] ) === false ) {

					if( isset( $node['f'] ) === true || trim( (string) ( $node['t'] ?? '.' ), " \t\r\n" ) !== '' )
						return null;

					continue;
				}

				if( $at === null && Library::sideOfRoot( $appData, (string) $node['n'] ) === $side )
					$at = (int) $index;
				else if( $node['n'] === 'template' && in_array( (string) ( $node['s'] ?? '' ), self::FRAMES, true ) === true && ( $node['a'] ?? [] ) === [] && isset( $frames[$node['s']] ) === false )
					$frames[$node['s']] = true;
				else
					return null;
			}

			return $at !== null && count( $frames ) === count( self::FRAMES ) ? $at : null;
		}
	}
}

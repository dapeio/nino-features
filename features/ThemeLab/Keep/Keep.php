<?php
declare(strict_types=1);

namespace Nino\Modules\ThemeLab {

	use Nino\Modules\Builder;
	use Nino\Modules\Builder\Custom;
	use Nino\Modules\Builder\Frames;
	use Nino\Modules\Builder\Library;
	use Nino\Modules\Builder\Pictures;
	use Nino\Modules\Builder\Store;
	use Nino\Modules\Builder\Tree;
	use Nino\Modules\Theme;
	use Nino\Modules\ThemeLab as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	ThemeLab\Keep			The answer of the lab to the hook /builder/keep: the block of a page - or of a frame of the site - kept as a block of the working theme. The Builder asks whether the account may
	 *										keep one (it may where it holds the right of the lab and the website is a theme website) and, once the person has named the block, hands the request over. The block is made from the
	 *										page as the Builder's own rule makes a block of it (Custom::parts(): the template, the words of each language, the places of the pictures), gets the id of its root from its key, brings
	 *										the pictures the page has for its places as images/<slot> of its folder - the file of the slot of the page, or the one that was chosen and not saved yet - and is written by Theme
	 *										into blocks/<key>/ of the working theme, soft, on the stamp read in the same request. Nothing of the page is changed, and nothing is written to the blocks of the project
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Keep {

		/**
		 *	The listener of the hook: with check set it says whether this account may keep a block, without it it answers the request
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$event				(reference) 'check' => bool, 'allowed' => bool, 'frame' => bool, 'data' => what the request posted, 'request' => the request, 'answered' => bool
		 *
		 *	@return 	void
		 */
		public static function listen( array &$appData, array &$event ): void {

			if( ( $event['check'] ?? false ) === true ) {
				$event['allowed'] = ( $event['allowed'] ?? false ) === true || ( Theme::working( $appData ) === true && \Nino\Auth::checkPermission( $appData, Feature::PERM ) === true );
				return;
			}

			$event['answered'] = true;
			self::_keep( $appData, $event['request'], ( $event['frame'] ?? false ) === true );
		}

		private static function _fail( array &$request, int $status, string $message, string $code, array $params = [], string $field = '' ): void {
			\Nino\Http::fail( $request, $status, $message, $code, $params, $field );
		}

		/**
		 *	The failure of a step of Custom, as the panel of the pages answers it
		 *
		 *	@param		array			$failure			[ status, message, code, params, field ]
		 */
		private static function _failed( array &$request, array $failure ): void {
			self::_fail( $request, $failure[0], $failure[1], (string) $failure[2], (array) $failure[3], (string) $failure[4] );
		}

		/**
		 *	The door: the right of the lab, a theme website, the door of the panel of the pages and the step the account has for a page - the content - or for a frame - the design
		 *
		 *	@return 	bool											False after the answer
		 */
		private static function _gate( array &$appData, array &$request, bool $frame ): bool {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, Feature::PERM ) === false )
				return false;

			if( Theme::working( $appData ) === false ) {
				self::_fail( $request, 409, 'the project is no theme website', 'theme-lab_no_theme' );
				return false;
			}

			if( $frame === true )
				return Frames::door( $appData, $request ) !== null;

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, Builder::PERM ) === false )
				return false;

			if( Builder::level( $appData ) < Builder::LEVEL_CONTENT ) {
				self::_fail( $request, 403, 'the account does not hold the right for this', 'builder_level' );
				return false;
			}

			return true;
		}

		/**
		 *	Keep the block of the request
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			&$request			(reference) The request: the answer is put in it
		 *	@param		bool			$frame				Whether the event says the request is about a frame of the site
		 *
		 *	@return 	void
		 */
		private static function _keep( array &$appData, array &$request, bool $frame ): void {

			if( self::_gate( $appData, $request, $frame ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$locale = \Nino\Admin\Admin::postString( $data, 'locale' );
			$template = \Nino\Admin\Admin::postString( $data, 'template' );
			$named = Store::named( $template );

			if( $locale === '' || in_array( $locale, \Nino\Locales::getTextLocales( $appData ), true ) === false ) {
				self::_fail( $request, 400, 'the request names no language of the website', 'builder_language', [], 'locale' );
				return;
			}

			$state = $named === null ? null : Store::state( $appData, $template );

			// A frame is kept by the request of a frame and a page by the request of a page, whatever the account holds
			if( $named === null || $named['frame'] !== $frame || $state === null ) {
				self::_fail( $request, 404, 'there is no such page', 'builder_unknown', [ Store::shown( $template ) ], 'template' );
				return;
			}

			$notes = [];
			$saved = Tree::read( $appData, $state['source'], $notes );
			$offset = Tree::stops( $appData, $state['source'], $saved, $notes );

			// A template that is not written as it was read would be changed by being saved: it is left to the one who wrote it
			if( $offset !== null ) {
				self::_fail( $request, 409, 'the template cannot be read as it stands', 'builder_unreadable', [ Store::shown( $template ), Store::line( $state['source'], $offset ) ], 'template' );
				return;
			}

			$side = Library::sideOf( $template );
			$input = $data;
			unset( $input['lenient'] );

			// The page is what the person has in the editor; a frame is the one that is saved
			if( $frame === true ) {

				$nodes = $saved;
				$at = Custom::frameRoot( $nodes );

				if( $at === null ) {
					self::_fail( $request, 409, 'the frame holds no block', 'builder_unreadable', [ Store::shown( $template ), '' ], 'template' );
					return;
				}

				// A name and a description are a text, or a text for each language: the one of the language of the request stands for the ones that are not given
				$words = static function( mixed $given ) use ( $locale ): array {

					$map = is_array( $given ) === true ? array_filter( $given, 'is_string' ) : [];

					return [ is_string( $given ) === true ? trim( $given ) : trim( (string) ( $map[$locale] ?? '' ) ), $map ];
				};
				[ $name, $names ] = $words( $data['name'] ?? '' );
				[ $about, $abouts ] = $words( $data['description'] ?? '' );
				$input = [ 'at' => (string) $at, 'key' => \Nino\Admin\Admin::postString( $data, 'key' ), 'name' => $name, 'names' => $names, 'description' => $about, 'descriptions' => $abouts, 'category' => $side, 'locale' => $locale, 'fill' => \Nino\Admin\Admin::postString( $data, 'fill' ), 'check' => ( $data['check'] ?? false ) === true ];
			}
			else {

				$canonical = Tree::canonical( $appData, $data['tree'] ?? null );

				if( $canonical === null ) {
					self::_fail( $request, 400, 'the tree is none the Builder takes', 'builder_tree', [], 'tree' );
					return;
				}

				$nodes = $canonical[1];
			}

			$made = Custom::parts( $appData, $template, $state, $nodes, $input );

			if( isset( $made['failure'] ) === true ) {
				self::_failed( $request, $made['failure'] );
				return;
			}

			// A question which languages lack a text, and whether the frame can be a block: nothing is written
			if( isset( $made['gaps'] ) === true ) {
				\Nino\Http::ok( $request, [ 'key' => $made['key'], 'checked' => true, 'gaps' => $made['gaps'] ] );
				return;
			}

			$key = (string) $made['key'];
			$taken = Sheet::held( $appData, $key );

			// A key that the working theme, the project or a block of a feature holds is taken: the block of a feature would be hidden by the new one
			if( $taken['theme'] === true || $taken['project'] === true || $taken['features'] !== [] ) {
				self::_fail( $request, 409, 'there is a block of that name already', $frame === true ? 'builder_frame_taken' : 'builder_own_taken', [], 'key' );
				return;
			}

			// The name is the block's own among the tiles of the dialog "Insert block": a name another block of the library has, in a language both have, is refused at the field of the name
			$held = self::_nameHeld( $appData, json_decode( (string) ( $made['parts']['json'] ?? '' ), true ) );

			if( $held !== '' ) {
				self::_fail( $request, 409, 'the name is taken', 'theme-lab_block_name_taken', [ mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $held ), 0, 120 ) ], 'name' );
				return;
			}

			$parts = self::_rooted( $appData, $made['parts'], $key, $side );
			$kept = self::_pictures( $appData, $parts, $template, $state, $nodes, (int) ( $input['at'] ?? -1 ), is_array( $data['pictures'] ?? null ) === true ? $data['pictures'] : [] );
			$parts['pictures'] = $kept['files'];
			$reason = \Nino\Blocks::validate( $appData, $key, $parts );

			if( is_string( $reason ) === true ) {
				self::_fail( $request, 400, 'the block is not valid: '. $reason, $frame === true ? 'builder_frame_invalid' : 'builder_own_invalid', [], 'at' );
				return;
			}

			$stem = Sheet::DIR. $key. '/';
			$files = [ $stem. 'block.json' => (string) $parts['json'], $stem. 'block.tpl' => (string) $parts['tpl'] ];

			foreach( (array) $parts['texts'] as $text => $json )
				$files[$stem. 'text/'. $text. '.json'] = (string) $json;

			foreach( $kept['files'] as $file => $bytes )
				$files[$stem. 'images/'. $file] = $bytes;

			// The stamp is the working theme's at this moment: the request of the Builder knows none, and what is written is a block that is new
			$done = Theme::write( $appData, $files, Theme::stamp( $appData ) );

			if( $done['problem'] !== null ) {
				\Nino\Modules\Theme\Admin::refuse( $request, $done['problem'] );
				return;
			}

			$answer = [ 'key' => $key, 'pictures' => [ 'kept' => array_keys( $kept['files'] ), 'left' => $kept['left'] ] ];

			// A picture that the block cannot hold is said, with the words of the lab: the Builder says what the answer's code says
			if( $kept['left'] !== [] )
				$answer['note'] = [ 'code' => 'theme-lab_keep_placeholder', 'params' => [ implode( ', ', array_map( static fn( string $slot ): string => mb_substr( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $slot ), 0, 60 ), $kept['left'] ) ) ] ];

			\Nino\Http::ok( $request, $answer );
		}

		/**
		 *	The name of the block that another block of the library has too - of any source, in a language both have
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		mixed			$json					The block.json that is to be written
		 *
		 *	@return 	string										The name as the block gives it; '' where no block has it
		 */
		private static function _nameHeld( array &$appData, mixed $json ): string {

			$name = is_array( $json ) === true ? ( $json['name'] ?? '' ) : '';
			$names = is_array( $name ) === true ? $name : [ \Nino\Blocks::FALLBACK => $name ];

			foreach( \Nino\Blocks::all( $appData ) as $block ) {

				$has = is_array( $block['name'] ?? null ) === true ? $block['name'] : [ \Nino\Blocks::FALLBACK => (string) ( $block['name'] ?? '' ) ];

				foreach( $names as $locale => $text )
					if( is_string( $text ) === true && trim( $text ) !== '' && is_string( $has[$locale] ?? null ) === true && mb_strtolower( trim( $has[$locale] ), 'UTF-8' ) === mb_strtolower( trim( $text ), 'UTF-8' ) )
						return $text;
			}

			return '';
		}

		/**
		 *	The parts of the block with the id of the root it has by its key: the id the key makes, cut and told apart from the ids of the other blocks, in place of the one the page had. What is
		 *	inside begins with it, as the kernel asks, and the words and the places of the pictures are named from what stands behind the id of the root, so that they stay as they are
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$parts				As Custom::parts() answers them
		 *	@param		string		$key
		 *	@param		string		$side					page, header or footer
		 *
		 *	@return 	array											The parts
		 */
		private static function _rooted( array &$appData, array $parts, string $key, string $side ): array {

			$registry = \Nino\Components::components( $appData );
			$nodes = Tree::read( $appData, (string) $parts['tpl'] );
			$at = Custom::frameRoot( $nodes );
			$name = $at === null || isset( $registry[$nodes[$at]['n']] ) === false ? '' : Tree::idAttribute( $registry[$nodes[$at]['n']] );
			$was = $name === '' ? '' : (string) ( $nodes[$at]['a'][$name] ?? '' );
			$id = Sheet::rootId( $appData, $key, '', $side );

			if( $was === '' || $was === $id )
				return $parts;

			$nodes[$at] = Tree::renamed( $nodes[$at], $registry, $was, $id );
			$parts['tpl'] = \Nino\Markup::write( $nodes, \Nino\Components::containers( $appData ) );

			return $parts;
		}

		/**
		 *	The pictures of the block: for each place the block names a picture of its own - the file the page has for the place, or the one a person chose for it and did not save yet - as the
		 *	file images/<slot> of the block, where the kernel takes it. A picture over what the kernel takes, or of a kind it does not, is left out and the place is named: the block keeps the
		 *	placeholder there. Only a place of the block is looked at, and only a file that is the page's own for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$parts				As Custom::parts() answers them
		 *	@param		string		$template			The page
		 *	@param		array			$state				The page as it is saved
		 *	@param		array			$nodes				The tree the block was made of
		 *	@param		int				$at						The place of its root
		 *	@param		array			$chosen				uri of a place => [ label, width, height, file ] as the editor sends the pictures it holds
		 *
		 *	@return 	array											'files' => the name of the file below images/ => bytes, 'left' => [ slot, ... ]
		 */
		private static function _pictures( array &$appData, array $parts, string $template, array $state, array $nodes, int $at, array $chosen ): array {

			$out = [ 'files' => [], 'left' => [] ];
			$slots = array_keys( (array) ( json_decode( (string) $parts['json'], true )['images'] ?? [] ) );

			if( $slots === [] )
				return $out;

			$registry = \Nino\Components::components( $appData );
			$root = $nodes[$at] ?? [];
			$name = isset( $root['n'], $registry[$root['n']] ) === true ? Tree::idAttribute( $registry[$root['n']] ) : '';
			$id = $name === '' ? '' : (string) ( $root['a'][$name] ?? '' );
			$places = [];

			// The place of the page that a slot of the block is: the key the page files the picture under, behind the id of the root and the id of the part of the block it is in
			foreach( array_unique( array_merge( array_keys( $state['slots'] ), array_keys( $chosen ) ) ) as $uri )
				if( $id !== '' && preg_match( '#^/template/'. preg_quote( $template, '#' ). '/([^/]+)/([^/]+)$#D', (string) $uri, $found ) === 1 ) {

					if( $found[1] === $id )
						$places[$found[2]] = (string) $uri;
					else if( str_starts_with( $found[1], $id. '-' ) === true )
						$places[substr( $found[1], strlen( $id ) + 1 ). '-'. $found[2]] = (string) $uri;
				}

			foreach( $slots as $slot ) {

				$uri = $places[(string) $slot] ?? '';
				$file = '';

				if( $uri !== '' && is_array( $chosen[$uri] ?? null ) === true && is_string( $chosen[$uri]['file'] ?? null ) === true && Pictures::isStaged( $uri, $chosen[$uri]['file'] ) === true )
					$file = $chosen[$uri]['file'];
				else if( $uri !== '' && is_string( $state['slots'][$uri]['filename'] ?? null ) === true )
					$file = $state['slots'][$uri]['filename'];

				$bytes = $file === '' ? false : \Nino\Images::read( $appData, $file );

				if( $bytes === false )
					continue;

				$type = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
				$size = $type === 'svg' ? null : \Nino\Images::size( $bytes );

				// What the kernel takes of a picture of a block: its size in bytes and in pixels, and the kind the ending says
				if( strlen( $bytes ) > \Nino\Blocks::MAX_PICTURE || isset( \Nino\Blocks::PICTURE_TYPES[$type] ) === false && $type !== 'svg'
					|| ( $type !== 'svg' && ( $size === false || $size['type'] !== \Nino\Blocks::PICTURE_TYPES[$type] || $size['width'] > \Nino\Blocks::MAX_SIDE || $size['height'] > \Nino\Blocks::MAX_SIDE ) ) ) {
					$out['left'][] = (string) $slot;
					continue;
				}

				$out['files'][$slot. '.'. $type] = $bytes;
			}

			return $out;
		}
	}
}

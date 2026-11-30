<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm;
	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Rows		The files of a folder as the screens of the owner draw them: the files of one title together, the titles newest first and the versions of a title from the highest number down (Files::grouped()), each with the address it is
	 *							downloaded at, who put it there and the marks the owner set. What a package adds to a row - a count, a mark - it says through the hook '/crm/files/rows', asked ONCE for the whole list: the argument is files (the ids of the
	 *							list) and packages (an empty list), and a listener answers with its part under packages, under the key of its own package and under no other: a map of the id of a file to a small value (texts, whole numbers, floats,
	 *							booleans, null and lists of them, three levels deep and at most 2 KB as json). A part that is none of that, for a key that is not the listener's, or for an id that is not in the list is left out, and the row of a file
	 *							the part names no entry for has none.
	 *
	 *	@package						Dape/Nino
	 */
	class Rows {

		/**	The hook the packages add to the rows with	*/
		public const string HOOK = '/crm/files/rows';

		/**	The most bytes of the value of one file in a part, as json	*/
		public const int PART_BYTES = 2048;

		/**	The most a part may nest	*/
		public const int PART_DEPTH = 3;

		/**
		 *	The files as rows
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$files				As Files has them
		 *
		 *	@return 	array											id, name, ext, size, mime, created, visible, final, gone, by (kind, label), url, title, version, versions, group, inline, text and packages (key of the package => its value) of each
		 */
		public static function shown( array &$appData, array $files ): array {

			$labels = [];
			$ordered = [];
			$parts = self::parts( $appData, array_map( static fn( array $file ): string => (string) $file['id'], $files ) );

			foreach( Files::grouped( $files ) as $index => $title )
				foreach( $title['versions'] as $file )
					$ordered[] = $file + [ 'group' => $index, 'title' => $title['title'], 'count' => count( $title['versions'] ) ];

			$rows = [];

			foreach( $ordered as $file ) {

				$kind = (string) ( $file['by']['kind'] ?? '' );
				$who = (string) ( $file['by']['id'] ?? '' );

				if( $kind === 'member' && isset( $labels[$who] ) === false ) {
					$account = Crm::featureOn( $appData, 'members' ) === true ? \Nino\Modules\Members::account( $appData, $who ) : null;
					$labels[$who] = $account === null ? '' : ( $account['name'] !== '' ? $account['name'] : $account['email'] );
				}

				$id = (string) $file['id'];
				$gone = (string) ( $file['gone'] ?? '' );
				$packages = [];

				foreach( $parts as $key => $part )
					if( array_key_exists( $id, $part ) === true )
						$packages[$key] = $part[$id];

				$rows[] = [
					'id'       => $id,
					'folder'   => (string) $file['folder'],
					'name'     => (string) $file['name'],
					'ext'      => (string) $file['ext'],
					'size'     => (int) $file['size'],
					'mime'     => (string) $file['mime'],
					'created'  => (string) $file['created'],
					'visible'  => ( $file['visible'] ?? false ) === true,
					'final'    => ( $file['final'] ?? false ) === true,
					'gone'     => $gone,
					'by'       => [ 'kind' => $kind, 'label' => $kind === 'member' ? $labels[$who] : '' ],
					'url'      => Files::url( $appData, $id ),
					'title'    => (string) $file['title'],
					'version'  => (string) $file['version'],
					'versions' => (int) $file['count'],
					'group'    => (int) $file['group'],
					'inline'   => $gone === '' && Store::inline( (string) $file['mime'] ) === true,
					'packages' => (object) $packages,
				];
			}

			return $rows;
		}

		/**
		 *	One file as a row
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$file
		 *
		 *	@return 	array
		 */
		public static function one( array &$appData, array $file ): array {

			return self::shown( $appData, [ $file ] )[0];
		}

		/**
		 *	What the packages say of a list of files: key of the package => ( id of a file => value ). Each listener is asked on its own, with an argument of its own
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$ids
		 *
		 *	@return 	array
		 */
		private static function parts( array &$appData, array $ids ): array {

			$parts = [];
			$listeners = \Nino\Callbacks::registered( $appData, self::HOOK );

			// Every listener is asked on its own (Api::asked()), and what a listener that belongs to no package that is on answers is not read: a part is the part of the package whose code answers
			foreach( Endpoint::asked( $appData, self::HOOK, [ 'files' => $ids, 'packages' => [] ] ) as $at => $answer ) {

				$owner = Held::owner( $appData, $listeners[$at] ?? null );

				if( $owner === '' || $answer === null )
					continue;

				$part = is_array( $answer['packages'] ?? null ) === true ? ( $answer['packages'][$owner] ?? null ) : null;

				if( $part === null )
					continue;

				$clean = self::clean( $part, $ids );

				if( $clean === null ) {
					trigger_error( 'CrmFiles: the part of a package for the rows of the files was left out', E_USER_WARNING );

					continue;
				}

				if( isset( $parts[$owner] ) === false )
					$parts[$owner] = $clean;
			}

			return $parts;
		}

		/**
		 *	A part, checked and copied value by value
		 *
		 *	@param		mixed			$part
		 *	@param		array 		$ids
		 *
		 *	@return 	array|null								id => value; null for a part that is none
		 */
		private static function clean( mixed $part, array $ids ): ?array {

			if( is_array( $part ) === false )
				return null;

			$clean = [];

			foreach( $part as $id => $value ) {

				if( in_array( (string) $id, $ids, true ) === false )
					continue;

				$copy = self::plain( $value, self::PART_DEPTH );

				if( $copy === null && $value !== null )
					return null;

				$json = json_encode( $copy );

				if( $json === false || strlen( $json ) > self::PART_BYTES )
					return null;

				$clean[(string) $id] = $copy;
			}

			return $clean;
		}

		/**
		 *	A plain value, copied: texts of valid UTF-8, whole numbers, finite floats, booleans, null and lists of them, down to a depth
		 *
		 *	@param		mixed			$value
		 *	@param		int				$depth
		 *
		 *	@return 	mixed											The copy; null for a value that is none of them (and for null)
		 */
		private static function plain( mixed $value, int $depth ): mixed {

			if( is_string( $value ) === true )
				return preg_match( '//u', $value ) === 1 ? $value : null;

			if( is_int( $value ) === true || is_bool( $value ) === true )
				return $value;

			if( is_float( $value ) === true )
				return is_finite( $value ) === true ? $value : null;

			if( is_array( $value ) === false || $depth < 1 )
				return null;

			$copy = [];

			foreach( $value as $key => $one ) {

				$plain = self::plain( $one, $depth - 1 );

				if( $plain === null && $one !== null )
					return null;

				$copy[is_int( $key ) === true ? $key : (string) $key] = $plain;
			}

			return $copy;
		}
	}
}

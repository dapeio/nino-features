<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Banner	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Banner						The picture of an event, through \Nino\Images (the checks, the orientation, the re-encoding: the bytes of an
	 *										upload are never stored as they came). It lies below public/images/workshops/<uid>/, so that the page of
	 *										the event can show it to a visitor and the backup of the images carries it.
	 *
	 *										Ratio and sizes. A banner is the wide head of a page: 21:9, a ratio between the film strip (too low on a
	 *										phone) and the 16:9 of a video (too high to leave room for the title beside it); it is cut from the middle
	 *										of the picture (Images::process()). Three widths, 1680 x 720, 840 x 360 and 420 x 180: the largest for a
	 *										screen of 1680 CSS pixels or a phone at double density, the middle for a tablet and a desktop window, the
	 *										smallest for a card and for the list of the owner - the page of the event will offer them as a srcset. A
	 *										picture smaller than 840 x 360 is refused (it would be blown up to the head of a page), and a width the
	 *										picture cannot fill from its middle is left out rather than made by blowing it up.
	 *
	 *										Every upload is a new set of files under a name that holds eight random hex digits - no file is written over
	 *										another, a set the event does not name is never read, and the old set goes only after the new one is kept
	 *										(Api does it in that order). The name the browser gave the file is never used; a name in the database that
	 *										does not look like the ones made here, or lies under the uid of another event, is not touched.
	 *
	 *										THE NAME COMES AFTER THE COMMIT. A set is written under pending names - <8 hex>.pending-<12 hex>.<w>x<h>.<ext>, the final name with the word pending and a number of its own in it, still the
	 *										name of a picture, so that the backup of the images packs it and the restore of it with a typed key takes it (a name that is no picture's refuses the whole archive) - which no event names and no
	 *										page can show (NAME_PATTERN never matches them); the row of the event is written with the final name (setImage(), its own commit), and only then does publish() give the files their final names, taking the
	 *										pending name away. A name that is taken is never replaced. The way is a hard link where the disk has them, else rename(), else a copy and a delete - the copy is written under a name of its own, <8 hex>.<w>x<h>.copying-<12 hex>.<ext>, and given the final name by rename(), so that a process that dies in it leaves no half file at a final name, only one that sweep() takes away: never no banner without a word - where no way
	 *										works, a warning says so, and the next look at the banner tries again. A process that dies before the row is written has left files under pending names that nothing names: sweep() takes them away, as far
	 *										as they are older than the request that sweeps. A process that dies after the row - before publish() or in the middle of it - has left a row whose files lie under pending names of its stem, some
	 *										perhaps at their names already: settle() gives the rest their names, and it is asked at every look at a banner that has files under pending names, so that the banner is whole at the next look and not
	 *										at the next upload. A backup restored over the images with a database that does not name a set leaves it to sweepAll(), also for the sets that lie under pending names; a restore that keeps the live
	 *										database ('kept') takes the files of the archive that this database does not name away from the staging before they are copied (see CrmWorkshops::callbackRestore()).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Banner {

		// The sizes, the largest first
		public const array SIZES = [ [ 1680, 720 ], [ 840, 360 ], [ 420, 180 ] ];

		// The least a picture has to be, in pixels as it is shown
		public const int MIN_WIDTH = 840;
		public const int MIN_HEIGHT = 360;

		// The directory below /images/
		public const string DIRECTORY = 'workshops';

		// A name this class made: workshops/<uid>/<8 hex>.<width>x<height>.<extension>
		private const string NAME_PATTERN = '~^workshops/([a-z2-7]{16})/([0-9a-f]{8})\.(\d{3,4})x(\d{3,4})\.(webp|png|jpg)$~D';

		// A name before the commit: workshops/<uid>/<8 hex of the final name>.pending-<12 hex>.<width>x<height>.<extension>
		private const string PENDING_PATTERN = '~^workshops/([a-z2-7]{16})/([0-9a-f]{8})\.pending-([0-9a-f]{12})\.(\d{3,4})x(\d{3,4})\.(webp|png|jpg)$~D';

		// The key of the app data that sets the ways a pending file is given its name, in the order they are tried: link, rename, copy - a test sets it to make one of them the one that is used
		public const string WAYS_KEY = './crm-workshops/banner/ways';

		/**
		 *	Why the picture is refused, before anything is made of it
		 *
		 *	@param		string		$bytes
		 *
		 *	@return 	array|null								[ status, message, code, params ]; null for a picture that can be taken
		 */
		public static function refusal( string $bytes ): ?array {

			$why = \Nino\Images::reject( $bytes );

			if( $why !== null )
				return match( (string) $why['code'] ) {
					'image_too_large'       => [ 413, 'the picture is too large', 'crm_workshops_image_large', (array) $why['params'] ],
					'image_too_many_pixels' => [ 400, 'the picture has too many pixels', 'crm_workshops_image_pixels', (array) $why['params'] ],
					default                 => [ 400, 'the file is no picture of a type that is taken', 'crm_workshops_image_type', [] ],
				};

			$size = \Nino\Images::size( $bytes );

			if( $size === false )
				return [ 400, 'the file is no picture of a type that is taken', 'crm_workshops_image_type', [] ];

			if( $size['width'] < self::MIN_WIDTH || $size['height'] < self::MIN_HEIGHT )
				return [ 400, 'the picture is too small', 'crm_workshops_image_small', [ self::MIN_WIDTH, self::MIN_HEIGHT ] ];

			return null;
		}

		/**
		 *	Make the files of a banner for an event, under pending names: the final name is the one the row is to carry, and the files do not have it until publish()
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *	@param		string		$bytes				A picture refusal() takes
		 *
		 *	@return 	array|false								image (the final file of the largest size below /images/) and files (pending name => final name); false where the files could not be made (nothing is left)
		 */
		public static function stage( array &$appData, string $uid, string $bytes ): array|false
		{
			$size = \Nino\Images::size( $bytes );

			if( $size === false || preg_match( Store::UID_PATTERN, $uid ) !== 1 )
				return false;

			// The widest rectangle of the ratio the picture holds in its middle, in the pixels it has
			$room = (int) min( $size['width'], intdiv( $size['height'] * self::SIZES[0][0], self::SIZES[0][1] ) );
			$stem = bin2hex( random_bytes( 4 ) );
			$base = self::DIRECTORY. '/'. $uid. '/'. $stem. '.pending-'. bin2hex( random_bytes( 6 ) );
			$made = [];

			foreach( self::SIZES as [ $width, $height ] ) {

				if( $width > $room )
					continue;

				$file = \Nino\Images::process( $appData, $bytes, $width, $height, $base );

				// A name that is not the one asked for (a feature that renders its own way) is no pending name of this class: it is taken away and nothing is made
				$final = $file === false ? '' : self::finalOf( $file );

				if( $file === false || $final === '' ) {

					if( $file !== false )
						\Nino\Images::delete( $appData, $file );

					self::discard( $appData, [ 'files' => $made ] );

					return false;
				}

				$made[$file] = $final;
			}

			return $made === [] ? false : [ 'image' => (string) reset( $made ), 'files' => $made ];
		}

		/**
		 *	The final name of a pending name
		 *
		 *	@param		string		$pending
		 *
		 *	@return 	string										'' for a name that is not pending
		 */
		private static function finalOf( string $pending ): string
		{
			return preg_match( self::PENDING_PATTERN, $pending, $found ) === 1 ? self::DIRECTORY. '/'. $found[1]. '/'. $found[2]. '.'. $found[4]. 'x'. $found[5]. '.'. $found[6] : '';
		}

		/**
		 *	Give the files of a set their final names: the row that names them is committed. A file is linked to its name where that is free - a name that is taken is never replaced - and the pending name goes
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$staged				As stage() or copy() answered it
		 *
		 *	@return 	bool											Whether every file lies at its final name now
		 */
		public static function publish( array &$appData, array $staged ): bool
		{
			$all = true;

			foreach( (array) ( $staged['files'] ?? [] ) as $pending => $final )
				if( self::finalOf( (string) $pending ) !== $final || self::give( $appData, (string) $pending, (string) $final ) === false )
					$all = false;

			return $all;
		}

		/**
		 *	Whether nothing lies at a path
		 *
		 *	@param		string		$path
		 *
		 *	@return 	bool
		 */
		private static function free( string $path ): bool
		{
			// Not what an earlier look at the name cached: another request may have given it since
			clearstatcache( true, $path );

			return is_file( $path ) === false && is_link( $path ) === false;
		}

		/**
		 *	Give one pending file its final name and take the pending name away: by a hard link, else by rename(), else by a copy (beside the name, then renamed) and a delete - each only where the final name is free
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$pending
		 *	@param		string		$final
		 *
		 *	@return 	bool											Whether a file lies at the final name
		 */
		private static function give( array &$appData, string $pending, string $final ): bool
		{
			$from = \Nino\Filesystem::path( $appData, '/images/'. $pending );
			$to = \Nino\Filesystem::path( $appData, '/images/'. $final );

			// Asked before each way and again before a rename: another request may have given the name meanwhile, and a name that is taken is never replaced
			$there = is_file( $from ) === true && is_link( $from ) === false;
			$ways = is_array( $appData[self::WAYS_KEY] ?? null ) === true ? $appData[self::WAYS_KEY] : [ 'link', 'rename', 'copy' ];

			foreach( $ways as $way ) {

				if( $there === false )
					break;

				if( $way === 'link' && @link( $from, $to ) === true ) {
					@unlink( $from );

					return true;
				}

				if( $way === 'rename' && self::free( $to ) === true && @rename( $from, $to ) === true )
					return true;

				// A copy is written beside the name under a name of its own and given the name by rename(), which is whole or not there: a process that dies in the copy (killed, out of disk, past its file size limit) leaves a file that
				// no name has and that the sweep takes away - never half a banner at its name. The name of the copy is the final name with the word copying: still the name of a picture, so that a backup that is taken meanwhile packs it
				// and a restore with a typed key takes the archive. Stumbling stone: the copy must never be written to $to itself - a half file at the final name is a banner of the page for good, because every sweep keeps a file of a stem the row names
				if( $way === 'copy' ) {

					$temp = dirname( $to ). '/'. preg_replace( '/\.(webp|png|jpg)$/D', '.copying-'. bin2hex( random_bytes( 6 ) ). '.$1', basename( $to ), 1, $renamed );

					if( $renamed === 1 && $temp !== $to && @copy( $from, $temp ) === true ) {

						// rename() replaces what lies at the name: the name was free before the copy, which took time, and is asked again - what another request gave the name meanwhile is the same bytes (a pending name has one final name and one set), so the window that is left costs nothing
						if( self::free( $to ) === true && @rename( $temp, $to ) === true ) {
							@unlink( $from );

							return true;
						}

						@unlink( $temp );
					}
				}
			}

			// The name is taken: what lies there is what there is, and a pending name beside it goes. A pending file that no way could give its name is said - never no banner without a word
			if( self::free( $to ) === false ) {

				$named = is_file( $to ) === true && is_link( $to ) === false;

				if( $named === true && $there === true )
					@unlink( $from );

				return $named;
			}

			if( $there === true )
				trigger_error( 'Banner: a file of a banner could not be given its name (no hard link, no rename, no copy worked below images/'. self::DIRECTORY. ')', E_USER_WARNING );

			return false;
		}

		/**
		 *	Take a set away that was staged and is not to be: the row was not written
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$staged				As stage() or copy() answered it
		 *
		 *	@return 	void
		 */
		public static function discard( array &$appData, array $staged ): void
		{
			$uid = '';

			foreach( array_keys( (array) ( $staged['files'] ?? [] ) ) as $pending ) {

				if( preg_match( self::PENDING_PATTERN, (string) $pending, $found ) === 1 ) {
					$uid = $found[1];
					\Nino\Images::delete( $appData, (string) $pending );
				}
			}

			if( $uid !== '' )
				self::tidy( $appData, $uid );
		}

		/**
		 *	Give the files of the banner a row names their final names where the process that wrote the row died before it did: the files that lie under pending names of the stem of the row are linked
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *	@param		string		$image				The file the row names
		 *
		 *	@return 	bool											Whether the banner has files at its names now
		 */
		public static function settle( array &$appData, string $uid, string $image ): bool
		{
			if( preg_match( self::NAME_PATTERN, $image, $found ) !== 1 || $found[1] !== $uid )
				return false;

			foreach( glob( \Nino\Filesystem::path( $appData, '/images/'. self::DIRECTORY. '/'. $uid ). '/'. $found[2]. '.pending-*' ) ?: [] as $path ) {

				$name = self::DIRECTORY. '/'. $uid. '/'. basename( $path );
				$final = is_link( $path ) === true ? '' : self::finalOf( $name );

				if( $final !== '' )
					self::give( $appData, $name, $final );
			}

			return self::names( $appData, $image ) !== [];
		}

		/**
		 *	The files of a banner that are there, by width
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$image				The file of the event, as make() answered it
		 *
		 *	@return 	array											width => file below /images/, the smallest last
		 */
		public static function names( array &$appData, string $image ): array {

			if( preg_match( self::NAME_PATTERN, $image, $found ) !== 1 )
				return [];

			$names = [];

			foreach( self::SIZES as [ $width, $height ] ) {

				$name = self::DIRECTORY. '/'. $found[1]. '/'. $found[2]. '.'. $width. 'x'. $height. '.'. $found[5];

				if( is_file( \Nino\Filesystem::path( $appData, '/images/'. $name ) ) === true )
					$names[$width] = $name;
			}

			return $names;
		}

		/**
		 *	The addresses of the files of a banner, by width
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$image
		 *
		 *	@return 	array											width => address, the smallest last
		 */
		public static function urls( array &$appData, string $image ): array {

			// A banner the row names that has files under pending names of its stem - a process died between the row and the names, or is in the middle of giving them: the rest is given its name at this look.
			// Stumbling stone: this look comes BEFORE the names are read. A reader that read the names first and looked for pending names after it found two of three at their names, saw nothing pending when the
			// writer gave the third its name between the two looks, and answered two (measured with a second process stopped between the two looks and the writer stopped after its second name)
			if( preg_match( self::NAME_PATTERN, $image, $found ) === 1 && ( glob( \Nino\Filesystem::path( $appData, '/images/'. self::DIRECTORY. '/'. $found[1] ). '/'. $found[2]. '.pending-*' ) ?: [] ) !== [] )
				self::settle( $appData, $found[1], $image );

			return array_map( static function( string $name ) use ( &$appData ): string { return \Nino\Images::getUrl( $appData, $name ); }, self::names( $appData, $image ) );
		}

		/**
		 *	The addresses of the banner an event has at the time of the look, by width: a whole set - the one the row named when it was read, or the one that replaced it - and never a part of one. The set a row names is taken away after the
		 *	row names another (replacing, taking off), so a reader that read the row before and looks at the files after finds a set that is cut down file by file. Where fewer files than sizes are there the row is read a second time
		 *	behind the files (a set that is whole - all the sizes there - is the set of the row as it was read, and costs no second reading), and where it names another set the files of that one are read. The row that is answered is the
		 *	one the addresses belong to, so that what else the page tells of the banner (its text for those who cannot see it) is of the same set
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$row					The row of the event as it was read
		 *
		 *	@return 	array											urls (as urls() answers) and row (the row they belong to: the one given, or the one read behind the files)
		 */
		public static function seen( array &$appData, array $row ): array {

			$urls = self::urls( $appData, (string) $row['image'] );

			// No banner is a whole set, and a banner that is set while the reader looks is the next look's
			if( (string) $row['image'] === '' )
				return [ 'urls' => [], 'row' => $row ];

			// Every round is one replacement the reader was overtaken by: three are more than one reader meets, and the last round's urls are what there is
			for( $round = 0; $round < 3 && count( $urls ) < count( self::SIZES ); $round++ ) {

				$read = Store::get( $appData, (string) $row['uid'] );

				if( $read === null || (string) $read['image'] === (string) $row['image'] )
					break;

				$row = $read;
				$urls = self::urls( $appData, (string) $row['image'] );
			}

			return [ 'urls' => $urls, 'row' => $row ];
		}

		/**
		 *	Delete the files of the banner of an event, and the directory when nothing else is in it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid					The event it belongs to: a banner that lies under another uid is not touched
		 *	@param		string		$image
		 *
		 *	@return 	void
		 */
		public static function remove( array &$appData, string $uid, string $image ): void {

			if( preg_match( self::NAME_PATTERN, $image, $found ) !== 1 || $found[1] !== $uid )
				return;

			foreach( self::names( $appData, $image ) as $name )
				\Nino\Images::delete( $appData, $name );

			foreach( glob( \Nino\Filesystem::path( $appData, '/images/'. self::DIRECTORY. '/'. $uid ). '/'. $found[2]. '.pending-*' ) ?: [] as $path )
				if( is_link( $path ) === false && preg_match( self::PENDING_PATTERN, self::DIRECTORY. '/'. $uid. '/'. basename( $path ) ) === 1 )
					\Nino\Images::delete( $appData, self::DIRECTORY. '/'. $uid. '/'. basename( $path ) );

			self::tidy( $appData, $uid );
		}

		/**
		 *	Copy the files of a banner for another event, under pending names and a stem of their own (publish() gives them the names)
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$from					The uid of the event the banner belongs to
		 *	@param		string		$image				Its file
		 *	@param		string		$to						The uid of the copy
		 *
		 *	@return 	array|false								As stage() answers; false where it could not be made (nothing is left)
		 */
		public static function copy( array &$appData, string $from, string $image, string $to ): array|false
		{
			if( preg_match( self::NAME_PATTERN, $image, $found ) !== 1 || $found[1] !== $from || preg_match( Store::UID_PATTERN, $to ) !== 1 )
				return false;

			$stem = bin2hex( random_bytes( 4 ) );
			$pendingStem = $stem. '.pending-'. bin2hex( random_bytes( 6 ) );
			$made = [];

			foreach( self::names( $appData, $image ) as $name ) {

				$bytes = \Nino\Images::read( $appData, $name );
				$pending = self::DIRECTORY. '/'. $to. '/'. $pendingStem. substr( $name, strlen( self::DIRECTORY. '/'. $from. '/'. $found[2] ) );
				$final = self::finalOf( $pending );

				if( $bytes === false || $final === '' || \Nino\Images::restore( $appData, $pending, $bytes ) === false ) {

					self::discard( $appData, [ 'files' => $made + [ $pending => $final ] ] );

					return false;
				}

				$made[$pending] = $final;
			}

			return $made === [] ? false : [ 'image' => (string) reset( $made ), 'files' => $made ];
		}

		/**
		 *	The stem of a banner: the part of its file name the sizes share, <uid>/<8 hex>
		 *
		 *	@param		string		$image				The file of an event
		 *
		 *	@return 	string										'' for a name this class did not make
		 */
		public static function stem( string $image ): string {

			return preg_match( self::NAME_PATTERN, $image, $found ) === 1 ? $found[1]. '/'. $found[2] : '';
		}

		/**
		 *	Delete the files below the directory of an event that no banner of the event names: what the replaced banner left, the sets of an upload that did not come to an end
		 *	- and with $keep empty all of them. Only a file of the name this class makes is touched, in the directory the uid names, and never a link; the directory goes where
		 *	nothing else is in it. With $before only a file last written ahead of that second goes: an upload sweeps what was there when its request began and leaves the set
		 *	another upload of the same event is writing meanwhile, which may yet become the banner - what is as young as the request is taken by the next sweep
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *	@param		array 		$keep					The stems (stem()) that stay
		 *	@param		int				$before				A unix time: files written at or after it stay; 0 for no such limit
		 *
		 *	@return 	int												How many files were deleted
		 */
		public static function sweep( array &$appData, string $uid, array $keep = [], int $before = 0 ): int {

			if( preg_match( Store::UID_PATTERN, $uid ) !== 1 )
				return 0;

			$deleted = 0;

			foreach( glob( \Nino\Filesystem::path( $appData, '/images/'. self::DIRECTORY. '/'. $uid ). '/*' ) ?: [] as $path ) {

				$name = self::DIRECTORY. '/'. $uid. '/'. basename( $path );

				// What a copy that was cut off left: a name of its own, no name of a banner - it goes as soon as it is older than the request that sweeps
				if( is_link( $path ) === false && preg_match( '/^[0-9a-f]{8}\.\d{3,4}x\d{3,4}\.copying-[0-9a-f]{12}\.(webp|png|jpg)$/D', basename( $path ) ) === 1 && ( $before === 0 || (int) @filemtime( $path ) < $before ) ) {
					\Nino\Images::delete( $appData, $name );
					$deleted++;
					continue;
				}

				$stem = preg_match( self::NAME_PATTERN, $name, $found ) === 1 || preg_match( self::PENDING_PATTERN, $name, $found ) === 1 ? $found[2] : '';

				if( is_link( $path ) === true || $stem === '' || in_array( $uid. '/'. $stem, $keep, true ) === true )
					continue;

				if( $before > 0 && (int) @filemtime( $path ) >= $before )
					continue;

				\Nino\Images::delete( $appData, $name );
				$deleted++;
			}

			self::tidy( $appData, $uid );

			return $deleted;
		}

		/**
		 *	Sweep every directory below workshops/: what the banners of the events given do not name goes - the files of an event nobody has any more, and the directory of it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$keep					uid => the stems that stay
		 *
		 *	@return 	int												How many files were deleted
		 */
		public static function sweepAll( array &$appData, array $keep ): int {

			$deleted = 0;

			foreach( glob( \Nino\Filesystem::path( $appData, '/images/'. self::DIRECTORY ). '/*', GLOB_ONLYDIR ) ?: [] as $path ) {

				$uid = basename( $path );

				if( is_link( $path ) === false && preg_match( Store::UID_PATTERN, $uid ) === 1 )
					$deleted += self::sweep( $appData, $uid, $keep[$uid] ?? [] );
			}

			return $deleted;
		}

		/**
		 *	Take the banners out of the staging of a restore that does not write the database back: the kernel copies what lies below images/ in the extracted archive over the live images, and a banner
		 *	of the archive that this database does not name would stay for good. Nothing outside the folder workshops/ of the staging is touched
		 *
		 *	@param		string		$staging			The folder of the extracted archive
		 *
		 *	@return 	void
		 *
		 *	@throws		\RuntimeException				A file of it could not be taken away
		 */
		public static function unstage( string $staging ): void
		{
			$folder = rtrim( $staging, '/' ). '/images/'. self::DIRECTORY;

			if( is_link( $folder ) === true ) {

				if( @unlink( $folder ) === false )
					throw new \RuntimeException( 'the banners could not be taken out of the staging of the restore' );

				return;
			}

			if( is_dir( $folder ) === false )
				return;

			foreach( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $folder, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $entry )
				if( ( $entry->isDir() === true && $entry->isLink() === false ? @rmdir( $entry->getPathname() ) : @unlink( $entry->getPathname() ) ) === false )
					throw new \RuntimeException( 'the banners could not be taken out of the staging of the restore' );

			if( @rmdir( $folder ) === false )
				throw new \RuntimeException( 'the banners could not be taken out of the staging of the restore' );
		}

		/**
		 *	Take the directory of an event away where nothing is in it any more
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$uid
		 *
		 *	@return 	void
		 */
		public static function tidy( array &$appData, string $uid ): void {

			if( preg_match( Store::UID_PATTERN, $uid ) === 1 )
				@rmdir( \Nino\Filesystem::path( $appData, '/images/'. self::DIRECTORY. '/'. $uid ) );
		}
	}
}

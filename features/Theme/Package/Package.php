<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Package	see _nino/Nino/Modules/Modules.php for the
 *												package-level docblock
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Theme			A theme as a file, to give away and to take: the folder of a theme packed as a .tar.gz, and a file unpacked into a folder
	 *
	 *										Which files are in a theme is the list of the kernel's \Nino\Packages, here as everywhere: a folder is read by \Nino\Packages::read(),
	 *										held to \Nino\Packages::check() and packed with \Nino\Archive::write() with the time 0, so that the same files are the same bytes. What the
	 *										list does not know (.git, a note) is not packed. What is packed is read back and has to be the files that went in; where the caller asks, a theme.json whose source
	 *										names the theme itself (the same key) goes without it, the source of another theme stays. A file is unpacked by
	 *										\Nino\Archive::read() within the limits of a theme (\Nino\Packages::LIMITS), checked, and written into a folder that is not there yet.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Package {

		/**
		 *	The folder of a theme as a file
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$dir					The folder, absolute
		 *	@param		bool			$dropOwnSource	Whether a source of the theme.json that names the theme itself is left out of the file: a theme that says it was taken from itself says nothing
		 *
		 *	@return 	array											'problem' => null, or [ 'code', 'path', 'params' ]; 'bytes' => the .tar.gz; 'file' => its name, <key>-<version>.tar.gz; 'files' => how many files it holds;
		 *																'unpacked' => their bytes together; 'skipped' => what the folder holds that is no file of a theme and is not packed
		 */
		public static function pack( array &$appData, string $dir, bool $dropOwnSource = false ): array {

			$answer = [ 'problem' => null, 'bytes' => '', 'file' => '', 'files' => 0, 'unpacked' => 0, 'skipped' => [] ];
			$read = Store::readDir( $appData, $dir );

			if( $read['problem'] !== null )
				return [ 'problem' => $read['problem'], 'skipped' => $read['skipped'] ] + $answer;

			$says = \Nino\Packages::identity( \Nino\Packages::THEME, $read['files'] );

			if( $says === null )
				return [ 'problem' => [ 'code' => 'json', 'path' => 'theme.json', 'params' => [ \Nino\Packages::DEPTH ] ] ] + $answer;

			$files = $read['files'];
			$info = json_decode( (string) ( $files['theme.json'] ?? '' ), true );

			if( $dropOwnSource === true && is_array( $info ) === true && is_array( $info['source'] ?? null ) === true && ( $info['source']['theme'] ?? null ) === $says['key'] ) {

				unset( $info['source'] );
				$files['theme.json'] = Store::form( 'theme.json', (string) json_encode( $info ) );
			}

			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];
			$bytes = \Nino\Archive::write( $says['key'], $files, \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, $limits['bytes'], 0 );

			if( is_array( $bytes ) === true )
				return [ 'problem' => [ 'code' => 'archive', 'path' => (string) $bytes['path'], 'params' => [ (string) $bytes['code'] ] ] ] + $answer;

			if( strlen( $bytes ) > \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] )
				return [ 'problem' => [ 'code' => 'archive-large', 'path' => '', 'params' => [ \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] ] ] ] + $answer;

			// What leaves is what a reader takes back as the same files
			$back = \Nino\Archive::read( $bytes, $says['key'], \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, $limits['bytes'] );

			if( is_array( $back ) === false || $back != $files )
				return [ 'problem' => [ 'code' => 'archive', 'path' => '', 'params' => [ 'different' ] ] ] + $answer;

			return [
				'problem'		=> null,
				'bytes'			=> $bytes,
				'file'			=> $says['key']. '-'. $says['version']. '.tar.gz',
				'files'			=> count( $files ),
				'unpacked'	=> array_sum( array_map( 'strlen', $files ) ),
				'skipped'		=> $read['skipped'],
			];
		}

		/**
		 *	The files of a theme out of a file, read and checked and written nowhere: the archive is held to the size of an archive of a theme and read within the limits of a theme, the files
		 *	to the check of the kernel, and they have to say a key and a version
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The .tar.gz
		 *
		 *	@return 	array											'problem' => null, or [ 'code', 'path', 'params' ] - archive-large, archive (the reason of \Nino\Archive in 'params'), json or what \Nino\Packages::check() says; 'files' => path => bytes; 'key', 'version' => what the theme says
		 */
		public static function read( array &$appData, string $bytes ): array {

			$answer = [ 'problem' => null, 'files' => [], 'key' => '', 'version' => '' ];
			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];

			if( strlen( $bytes ) > \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] )
				return [ 'problem' => [ 'code' => 'archive-large', 'path' => '', 'params' => [ \Nino\Catalogue::ARCHIVE_BYTES[\Nino\Packages::THEME] ] ] ] + $answer;

			$files = \Nino\Archive::read( $bytes, null, \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, $limits['bytes'], null, $path );

			if( is_string( $files ) === true )
				return [ 'problem' => [ 'code' => 'archive', 'path' => (string) $path, 'params' => [ $files ] ] ] + $answer;

			$problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $files );

			if( $problem !== null )
				return [ 'problem' => $problem ] + $answer;

			$says = \Nino\Packages::identity( \Nino\Packages::THEME, $files );

			if( $says === null )
				return [ 'problem' => [ 'code' => 'json', 'path' => 'theme.json', 'params' => [ \Nino\Packages::DEPTH ] ] ] + $answer;

			return [ 'files' => $files, 'key' => $says['key'], 'version' => $says['version'] ] + $answer;
		}

		/**
		 *	A file of a theme, taken: read within the limits of a theme, held to the check of the kernel and written into a folder that is not there. The files are
		 *	written beside the folder and the folder is renamed into its place, so that a folder is there whole or not at all
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$bytes				The .tar.gz
		 *	@param		string|null								$dir					Where to put the folder, absolute; null for the folder of the own themes of the project that the key of the theme names
		 *
		 *	@return 	array											'problem' => null, or [ 'code', 'path', 'params' ]; 'key', 'version' => what the theme says; 'dir' => the folder it is in; 'files' => how many files
		 */
		public static function unpack( array &$appData, string $bytes, ?string $dir = null ): array {

			$answer = [ 'problem' => null, 'key' => '', 'version' => '', 'dir' => '', 'files' => 0 ];
			$limits = \Nino\Packages::LIMITS[\Nino\Packages::THEME];
			$files = \Nino\Archive::read( $bytes, null, \Nino\Packages::entries( \Nino\Packages::THEME ), \Nino\Blocks::MAX_PICTURE, $limits['bytes'], null, $path );

			if( is_string( $files ) === true )
				return [ 'problem' => [ 'code' => 'archive', 'path' => (string) $path, 'params' => [ $files ] ] ] + $answer;

			return self::place( $appData, $files, $dir );
		}

		/**
		 *	The files of a theme, checked and written into a folder that is not there. The files are written beside the folder and the folder is renamed into its place, so that a folder is
		 *	there whole or not at all. It is the rule of the own themes of the project, whoever the files come from: an archive that is unpacked, a state that is kept
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$files				path => bytes
		 *	@param		string|null								$dir					Where to put the folder, absolute; null for the folder of the own themes of the project that the key of the theme names
		 *
		 *	@return 	array											'problem' => null, or [ 'code', 'path', 'params' ]; 'key', 'version' => what the theme says; 'dir' => the folder it is in; 'files' => how many files
		 */
		public static function place( array &$appData, array $files, ?string $dir = null ): array {

			$answer = [ 'problem' => null, 'key' => '', 'version' => '', 'dir' => '', 'files' => 0 ];
			$problem = \Nino\Packages::check( $appData, \Nino\Packages::THEME, $files );

			if( $problem !== null )
				return [ 'problem' => $problem ] + $answer;

			$says = \Nino\Packages::identity( \Nino\Packages::THEME, $files );

			if( $says === null )
				return [ 'problem' => [ 'code' => 'json', 'path' => 'theme.json', 'params' => [ \Nino\Packages::DEPTH ] ] ] + $answer;

			$dir ??= \Nino\Filesystem::path( $appData, \Nino\Modules\Theme::OWN. '/'. $says['key'] );

			if( file_exists( $dir ) === true || is_link( $dir ) === true )
				return [ 'problem' => [ 'code' => 'exists', 'path' => '', 'params' => [ $says['key'] ] ] ] + $answer;

			// The stage carries a dot at the front of its name, as the stages of a replace do: the sweep of the own themes (Theme::_sweepOwn()) takes a stage that begins with a dot, and one a
			// stopped request left - measured: a stage named <key>.<hex>.tmp stayed in own/ after the sweep - would never be removed. A folder that is a stage already keeps its one dot
			$base = basename( $dir );
			$stage = dirname( $dir ). '/'. ( $base[0] === '.' ? '' : '.' ). $base. '.'. bin2hex( random_bytes( 6 ) ). '.tmp';

			if( is_dir( dirname( $dir ) ) === false && @mkdir( dirname( $dir ), 0755, true ) === false && is_dir( dirname( $dir ) ) === false )
				return [ 'problem' => [ 'code' => 'write', 'path' => '', 'params' => [] ] ] + $answer;

			$problem = self::write( $stage, $files );

			if( $problem === null && @rename( $stage, $dir ) === false )
				$problem = [ 'code' => 'write', 'path' => '', 'params' => [] ];

			if( $problem !== null ) {

				\Nino\Filesystem::removeDir( $stage );

				return [ 'problem' => $problem ] + $answer;
			}

			return [ 'problem' => null, 'key' => $says['key'], 'version' => $says['version'], 'dir' => $dir, 'files' => count( $files ) ];
		}

		/**
		 *	Write the files of a theme below a folder
		 *
		 *	@param		string		$folder				Absolute; made here
		 *	@param		array			$files				path => bytes, paths of the forms of a theme
		 *
		 *	@return 	array|null								null where all is written; else [ 'code' => 'write', 'path' => the file ]
		 */
		public static function write( string $folder, array $files ): ?array {

			foreach( $files as $path => $bytes ) {

				$file = $folder. '/'. $path;

				if( is_dir( dirname( $file ) ) === false && @mkdir( dirname( $file ), 0755, true ) === false && is_dir( dirname( $file ) ) === false )
					return [ 'code' => 'write', 'path' => (string) $path, 'params' => [] ];

				if( @file_put_contents( $file, $bytes ) !== strlen( (string) $bytes ) )
					return [ 'code' => 'write', 'path' => (string) $path, 'params' => [] ];
			}

			return null;
		}
	}
}

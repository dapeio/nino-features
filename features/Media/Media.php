<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\Media				see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Media							Files that every visitor may load, kept in folders: a
	 *										price list, a menu, the statutes, a piece of sound, a
	 *										film. An editor uploads them in the workbench (see
	 *										Media\Admin), and each has an address of its own,
	 *										/.media/<id>/<name>, which a button or a link takes.
	 *
	 *										The index (INDEX) is written only through
	 *										\Nino\Filesystem::mutate(), and the bytes of a file lie
	 *										below BYTES under the id of the file. Who uploads is an
	 *										account of the workbench with a permission, often an
	 *										editor of the customer: a file that a browser opens as
	 *										a page of the website would be a way from "editor" to
	 *										"everything". So a file is accepted only for an
	 *										extension of TYPES, only where finfo names a type of that
	 *										row for its bytes whatever its name says, and it is
	 *										answered with nosniff, the type of the row and a policy
	 *										of its own, under a name the index holds and never one
	 *										the request said.
	 *
	 *										No file has a permission of its own - what is here is
	 *										public. Whatever needs rights, members or uploads of
	 *										visitors belongs to Files.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Media {

		// The folders with their files. Written through change() only
		public const string INDEX = '/data/media.php';

		// Where the bytes of the files are: <id>.<ext> for the file as it was uploaded, <id>-<rev>.<ext> for the one that replaced it,
		// the rev being eight hex characters made by chance (see bytes())
		public const string BYTES = '/data/media';

		// The id of a file: twelve hex characters, made by chance and never from the name. The D modifier makes an id end where the
		// string does: $ alone also matches before a final newline
		public const string ID_PATTERN = '/^[a-f0-9]{12}$/D';

		// A folder key, as Gallery has it for an album key
		public const string KEY_PATTERN = '/^[a-z][a-z0-9-]*$/D';
		public const string EXTENSION = '/^[a-z0-9]{1,8}$/D';
		public const string REVISION_PATTERN = '/^(?:[a-f0-9]{8})?$/D';
		public const string TIME = 'Y-m-d\TH:i:s\Z';

		// What the panel takes: the folders there may be and the files in one folder. A folder that holds more from before goes on
		// working - only what is added is held to them
		public const int MAX_FOLDERS = 50;
		public const int MAX_FILES = 200;
		public const int MAX_KEY = 64;
		public const int MAX_NAME = 120;
		public const int MAX_TITLE = 300;

		// The longest name of a file, extension included
		public const int NAME_LENGTH = 160;

		public const int MEGABYTE = 1048576;

		public const array KINDS = [ 'audio', 'video', 'document' ];

		// The pieces of markup the components are made of: a row of downloads, the sentence of a component that has nothing to draw (in the preview), the link of audio, the subtitles and the still of video, the address of a player
		public const string TEMPLATES = '/features/Media/templates';

		// The id of the section the demo of the group stands in, and the rows that a call in it draws in a preview: title, extension, bytes
		public const string EXAMPLE_SCOPE = 'downloads-example';
		public const array EXAMPLE = [ [ 'Price list', 'pdf', 245760 ], [ 'Menu', 'pdf', 1258291 ], [ 'Statutes', 'docx', 88064 ] ];

		// What a call of audio and of video draws in that section, in a preview: a player with no address, the title of the sound, the name and
		// the still of the film (a picture of the kernel, as a data: address, so that no file of the project is there)
		public const string EXAMPLE_SOUND = 'Radio interview';
		public const string EXAMPLE_FILM = 'Opening film';
		public const string EXAMPLE_STILL = '/nino/placeholder/landscape';

		// What a file is by its extension, not by what finfo says: finfo names video/mp4 for an m4a and video/webm for a webm that holds
		// sound only (measured), so the type cannot tell sound from film. webm counts as film. What is in neither list is a document
		private const array AUDIO = [ 'mp3', 'm4a', 'ogg', 'opus', 'wav', 'flac', 'aac' ];
		private const array VIDEO = [ 'mp4', 'm4v', 'webm' ];

		/*	The extensions the feature knows and the MIME types a file of each may be: what finfo says of the bytes has to be one of
			them, whatever the name claims. An extension that is not here is refused whatever the setting types says - the setting
			chooses among these. The list of an extension holds the names libmagic has used for it over time - and the one it gives a
			text of comma-separated lines, whatever the name of the file says. Nothing a browser executes is in it: no html, no svg,
			no xml, no script, and no picture (a picture belongs in a picture slot, and an original carries the place it was made
			in). mov and aiff are left out because only Safari plays them.
			The rows are those of \Nino\Modules\Files\Store::MIME word for word, and vtt (subtitles) is added. Twin: when a row
			there changes, it changes here	*/
		public const array TYPES = [
			'pdf'		=> [ 'application/pdf' ],
			'docx'	=> [ 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ],
			'xlsx'	=> [ 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ],
			'pptx'	=> [ 'application/vnd.openxmlformats-officedocument.presentationml.presentation' ],
			'odt'		=> [ 'application/vnd.oasis.opendocument.text' ],
			'ods'		=> [ 'application/vnd.oasis.opendocument.spreadsheet' ],
			'odp'		=> [ 'application/vnd.oasis.opendocument.presentation' ],
			'txt'		=> [ 'text/plain', 'text/csv' ],
			'csv'		=> [ 'text/csv', 'text/plain' ],
			'zip'		=> [ 'application/zip', 'application/x-zip-compressed', 'application/x-zip' ],
			'mp3'		=> [ 'audio/mpeg' ],
			'm4a'		=> [ 'audio/x-m4a', 'audio/mp4', 'video/mp4' ],
			'ogg'		=> [ 'audio/ogg', 'application/ogg', 'video/ogg' ],
			'opus'	=> [ 'audio/ogg', 'application/ogg' ],
			'wav'		=> [ 'audio/x-wav', 'audio/wav', 'audio/vnd.wave' ],
			'flac'	=> [ 'audio/flac', 'audio/x-flac' ],
			'aac'		=> [ 'audio/aac', 'audio/x-hx-aac-adts' ],
			'mp4'		=> [ 'video/mp4' ],
			'm4v'		=> [ 'video/x-m4v', 'video/mp4' ],
			'webm'	=> [ 'video/webm', 'audio/webm' ],
			'vtt'		=> [ 'text/vtt', 'text/plain' ],
		];

		/**
		 *	The panel this feature brings along
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		public static function adminPanels( array &$appData ): array {
			return [ \Nino\Modules\Media\Admin::class ];
		}

		/**
		 *	The address of a file: one route for every file, whose callback finds the file by the id and the name. Mind the dot
		 *	before the name of the path: the page cache stores nothing below a path that starts with it and the statistics count
		 *	nothing there (measured), and the address has three segments, not four, because the Builder reads an address of four
		 *	as a text key. The route is a route only while the feature is on ('feature'): off, the kernel's own 404 page answers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	void
		 */
		public static function init( array &$appData ): void {

			$appData['/nino/http/routes']['GET://.media/*'] = [ 'uri' => '/.media/*', 'feature' => 'media' ];

			\Nino\Callbacks::registerCallback( $appData, '/nino/http/response/GET://.media/*', [ self::class, 'callbackServe' ] );
		}

		/**
		 *	GET /.media/<id>/<name>: answer a file. The route is a wildcard, so the address is read here: exactly two segments, the
		 *	first an id the index has and the second the name the index holds for it, else the answer is the 404 page of the website
		 *	(notFound()) - the same for an unknown id, a wrong name, a deeper path and a file whose bytes are gone, so that nothing
		 *	says which of them it was. The file is named for the kernel to stream (the absolute path of the bytes this class resolved
		 *	itself, never a path the request said) with the type of the index. It is shown for pdf, sound and film and saved for the
		 *	rest, and always saved with ?download=1. The files are public, so the browser may keep one for the time of the setting
		 *	cache.
		 *
		 *	The headers are those of Files::callbackDownload() (twin) apart from Cache-Control: nosniff, and a policy of its own for
		 *	each answer: a pdf that is shown is shown in a sandbox, so that nothing in it runs as this site; anything else lets the
		 *	bytes run nothing at all. A file that is gone is looked for with is_file() here, because the kernel answers a named file
		 *	that is not there with a bare 404 of its own that does not look like the page of the website (measured)
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function callbackServe( array &$appData, array &$request ): void {

			$uri		= (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$parts	= str_starts_with( $uri, '/.media/' ) === true ? explode( '/', substr( $uri, 8 ) ) : [];
			$file		= count( $parts ) === 2 && preg_match( self::ID_PATTERN, $parts[0] ) === 1 ? self::file( $appData, $parts[0] ) : null;

			// The name of the address is what the index holds, byte for byte: the address is percent-encoded and the name is not
			if( $file === null || rawurldecode( $parts[1] ) !== $file['name'] ) {
				self::notFound( $appData, $request );
				return;
			}

			$path = self::path( $appData, $file );

			if( $path === null || is_file( $path ) === false ) {
				self::notFound( $appData, $request );
				return;
			}

			$query	= $request['/nino/http/request']['query'] ?? [];
			$saved	= is_array( $query ) === true && ( $query['download'] ?? null ) === '1';
			$shown	= $saved === false && self::inline( $file );

			$request['/nino/http/response']['file']															= $path;
			$request['/nino/http/response']['header']['Content-Type']						= $file['mime'];
			$request['/nino/http/response']['header']['Content-Disposition']		= self::disposition( $file['name'], $shown );
			$request['/nino/http/response']['header']['Cache-Control']					= 'public, max-age='. self::cacheSeconds( $appData );
			$request['/nino/http/response']['header']['X-Content-Type-Options']	= 'nosniff';

			// What a browser may do with the bytes: a pdf that is shown is shown in a sandbox, so that nothing in it - a script of its own among it - runs as this site; anything else is let run nothing at all
			$request['/nino/http/response']['header']['Content-Security-Policy']	= $file['ext'] === 'pdf' && $shown === true ? 'sandbox' : "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox allow-same-origin";
		}

		/**
		 *	The 404 page of the website as the answer: the route of /404 with the status 404, the pattern of Posts::_notFound() (twin).
		 *	The kernel answers a path nothing has the same way, with the same page; where a project has no such page the answer is the
		 *	kernel's own bare 404
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function notFound( array &$appData, array &$request ): void {

			$route = \Nino\Http::requestRoute( $appData, '/404', 'GET' ) ?? [ 'uri' => '/404' ];

			$request['/nino/http/response'] = array_merge( $request['/nino/http/response'], $route, [ 'statusCode' => 404 ] );
		}

		/**
		 *	The value of the header Content-Disposition for a file: shown (inline) or saved (attachment), with the name twice - the
		 *	plain one for a browser that knows no better, cut down to letters, digits and a few signs, and the one of RFC 5987 with the
		 *	whole UTF-8 name percent-encoded. Built from the name of the index and never from what a request or an editor typed.
		 *	Twin of \Nino\Modules\Files::disposition()
		 *
		 *	@param		string		$name					The name a file is kept under
		 *	@param		bool			$inline
		 *
		 *	@return 	string
		 */
		public static function disposition( string $name, bool $inline ): string {

			$plain = trim( (string) preg_replace( '/[^A-Za-z0-9._ -]+/', '_', $name ) );

			return ( $inline === true ? 'inline' : 'attachment' ). '; filename="'. ( $plain === '' ? 'file' : $plain ). '"; filename*=UTF-8\'\''. rawurlencode( $name );
		}

		/**
		 *	Whether a file is shown in the browser rather than saved: pdf, sound and film, by the extension. Nothing else is: a text is
		 *	saved, and so is every document of an office. (Twin of \Nino\Modules\Files\Store::inline(), which decides by the type)
		 *
		 *	@param		array 		$file					A file of the index
		 *
		 *	@return 	bool
		 */
		public static function inline( array $file ): bool {

			return $file['ext'] === 'pdf' || $file['kind'] === 'audio' || $file['kind'] === 'video';
		}

		/**
		 *	What a file is, by the extension: audio, video or document (see AUDIO)
		 *
		 *	@param		string		$ext
		 *
		 *	@return 	string
		 */
		public static function kind( string $ext ): string {

			return in_array( $ext, self::AUDIO, true ) === true ? 'audio' : ( in_array( $ext, self::VIDEO, true ) === true ? 'video' : 'document' );
		}

		/**
		 *	The extensions that may be uploaded: the lines of the setting types that are rows of TYPES, in the order of the setting.
		 *	The setting chooses among the rows and never goes beyond them
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		public static function types( array &$appData ): array {

			$types = [];

			foreach( (array) \Nino\Features::setting( $appData, 'media', 'types', [] ) as $line ) {

				$ext = is_string( $line ) === true ? strtolower( ltrim( trim( $line ), '.' ) ) : '';

				if( preg_match( self::EXTENSION, $ext ) === 1 && isset( self::TYPES[$ext] ) === true && in_array( $ext, $types, true ) === false )
					$types[] = $ext;
			}

			return $types;
		}

		/**
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int											The largest file by the setting, in bytes
		 */
		public static function maxBytes( array &$appData ): int {

			return max( 1, (int) \Nino\Features::setting( $appData, 'media', 'maxSize', 32 ) ) * self::MEGABYTE;
		}

		/**
		 *	The largest file one upload can really be: the smaller of the setting and what php takes in one request (upload_max_filesize
		 *	and post_max_size, which the host sets and an editor cannot see). A file is sent whole, so php decides
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int											In bytes
		 */
		public static function limit( array &$appData ): int {

			$php = \Nino\Images::limits()['php'];

			return $php > 0 ? min( self::maxBytes( $appData ), $php ) : self::maxBytes( $appData );
		}

		/**
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int											What all the files together may take up, in bytes
		 */
		public static function quotaBytes( array &$appData ): int {

			return max( 1, (int) \Nino\Features::setting( $appData, 'media', 'quota', 250 ) ) * self::MEGABYTE;
		}

		/**
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	int											How long a browser may keep a file, in seconds
		 */
		public static function cacheSeconds( array &$appData ): int {

			return max( 0, (int) \Nino\Features::setting( $appData, 'media', 'cache', 300 ) );
		}

		/**
		 *	The name a browser sent made into the name a file is kept under: no path (a backslash is a separator as well), no control
		 *	character and no format character that turns a name around, in lower case (a file system that tells upper and lower case
		 *	apart is not every one the project is copied to), at most NAME_LENGTH characters with the extension kept whole. The
		 *	extension has to be 1 to 8 letters and digits and the name something before it. Twin of
		 *	\Nino\Modules\Files\Store::cleanName(), which keeps the case of the name
		 *
		 *	@param		string		$raw
		 *
		 *	@return 	array										[ name, extension ] - both '' for a name that is none
		 */
		public static function cleanName( string $raw ): array {

			// One pass can leave a name that the next pass changes (trimming a blank can bring a dot to the front: '. .a.pdf'), and
			// a name that is stored must be one that reads back, so the pass is repeated until it changes nothing
			$name = $raw;

			for( $pass = 0; $pass < 8; $pass++ ) {

				$clean = self::_cleanOnce( $name );

				if( $clean[0] === $name )
					return $clean;

				if( $clean[0] === '' )
					return [ '', '' ];

				$name = $clean[0];
			}

			return [ '', '' ];
		}

		/**
		 *	One pass of cleanName()
		 *
		 *	@param		string		$raw
		 *
		 *	@return 	array
		 */
		private static function _cleanOnce( string $raw ): array {

			$name = str_replace( '\\', '/', $raw );
			$name = substr( $name, strrpos( $name, '/' ) === false ? 0 : strrpos( $name, '/' ) + 1 );
			$name = (string) preg_replace( '/[\x00-\x1f\x7f]+/', '', $name );
			$name = mb_scrub( $name, 'UTF-8' );
			$name = (string) preg_replace( '/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $name );
			$name = mb_strtolower( ltrim( trim( $name ), '.' ), 'UTF-8' );

			$dot = strrpos( $name, '.' );
			$ext = $dot === false ? '' : substr( $name, $dot + 1 );
			$base = $dot === false ? '' : trim( substr( $name, 0, $dot ) );

			if( preg_match( self::EXTENSION, $ext ) !== 1 || $base === '' )
				return [ '', '' ];

			$base = rtrim( mb_substr( $base, 0, self::NAME_LENGTH - 1 - strlen( $ext ), 'UTF-8' ) );

			return [ $base. '.'. $ext, $ext ];
		}

		/**
		 *	The type finfo names for the bytes of a file, when it is one of the types of the extension. finfo is the one judge of what
		 *	a file is: the name says what an editor hoped
		 *
		 *	@param		string		$path
		 *	@param		string		$ext
		 *
		 *	@return 	string										The type; '' where the bytes are something else, and where finfo is not there (see canSniff())
		 */
		public static function sniff( string $path, string $ext ): string {

			if( self::canSniff() === false )
				return '';

			$finfo	= @finfo_open( FILEINFO_MIME_TYPE );
			$mime		= $finfo === false ? false : @finfo_file( $finfo, $path );

			return is_string( $mime ) === true && in_array( $mime, self::TYPES[$ext] ?? [], true ) === true ? $mime : '';
		}

		/**
		 *	Whether the bytes of a file can be looked at: the php extension fileinfo is there. A host without it takes no upload at
		 *	all - never "then without looking" - and the panel says so. Asked by the functions of the extension, which a host may
		 *	switch off one by one (disable_functions) as well as leave out
		 *
		 *	@return 	bool
		 */
		public static function canSniff(): bool {

			return function_exists( 'finfo_open' ) === true && function_exists( 'finfo_file' ) === true;
		}

		/**
		 *	A byte count the way a person reads one, in whole units: the largest of GB, MB and KB that holds it exactly, else KB.
		 *	Twin of \Nino\Modules\Gallery::formatBytes()
		 *
		 *	@param		int				$bytes
		 *
		 *	@return 	string
		 */
		public static function formatBytes( int $bytes ): string {

			foreach( [ 'GB' => 1024 ** 3, 'MB' => 1024 ** 2, 'KB' => 1024 ] as $unit => $size )
				if( $bytes >= $size && $bytes % $size === 0 )
					return ( $bytes / $size ). ' '. $unit;

			return $bytes >= 1024 ? round( $bytes / 1024 ). ' KB' : $bytes. ' B';
		}

		/**
		 *	Every folder this project has, validated, in the order they are stored. A folder or a file that does not validate is left
		 *	out rather than half-read - the panel writes this file, but a hand edit is a project's right
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		public static function folders( array &$appData ): array {

			return self::fromState( \Nino\Filesystem::getFileContent( $appData, self::INDEX, [] ) );
		}

		/**
		 *	The folders a stored state holds, validated. What folders() makes of the file, and what a change made under the lock (see
		 *	change()) starts from
		 *
		 *	@param		mixed			$state				The content of the index
		 *
		 *	@return 	array
		 */
		public static function fromState( mixed $state ): array {

			$folders	= [];
			$seen			= [];

			foreach( (array) $state as $entry )
				if( is_array( $entry ) === true && ( $folder = self::normalize( $entry ) ) !== null && isset( $seen[$folder['key']] ) === false ) {
					$seen[$folder['key']] = true;
					$folders[] = $folder;
				}

			return $folders;
		}

		/**
		 *	Change the index, and write it back whole, under the lock of its file: the lock is taken, the file read afresh and handed
		 *	to $change as folders, and what it answers is written - so two people on two screens saving two things are two changes one
		 *	after the other, the second starting from what the first left. What depends on the files there are - the quota, the room
		 *	in a folder, a name that is taken - is decided inside $change, never before it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		callable	$change				function( array $folders, array &$appData ): ?array - the folders as folders() has them; answers the folders to keep, or null to leave the file as it is
		 *
		 *	@return 	bool											Whether the index was written; false where the file could not be locked, where $change answered null and where the write failed
		 */
		public static function change( array &$appData, callable $change ): bool {

			return \Nino\Filesystem::mutate( $appData, self::INDEX, static function( mixed $state, array &$appData ) use ( $change ): ?array {

				$folders = $change( self::fromState( $state ), $appData );

				return $folders === null ? null : array_values( $folders );
			}, [] );
		}

		/**
		 *	One folder by key, or - for an empty key - the first one
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key
		 *
		 *	@return 	array|null
		 */
		public static function folder( array &$appData, string $key = '' ): ?array {

			$folders = self::folders( $appData );

			if( $key === '' )
				return $folders[0] ?? null;

			foreach( $folders as $folder )
				if( $folder['key'] === $key )
					return $folder;

			return null;
		}

		/**
		 *	One file by id, with the key of the folder it lies in
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *
		 *	@return 	array|null								The file of the index and 'folder'; null for an id nobody has
		 */
		public static function file( array &$appData, string $id ): ?array {

			foreach( self::folders( $appData ) as $folder )
				foreach( $folder['files'] as $file )
					if( $file['id'] === $id )
						return $file + [ 'folder' => $folder['key'] ];

			return null;
		}

		/**
		 *	One stored folder read into the shape everything here expects, or null when it is not one. A file that is not read the same
		 *	way is dropped
		 *
		 *	@param		array 		$entry
		 *
		 *	@return 	array|null
		 */
		public static function normalize( array $entry ): ?array {

			$key = $entry['key'] ?? null;

			if( is_string( $key ) === false || preg_match( self::KEY_PATTERN, $key ) !== 1 )
				return null;

			$name		= is_string( $entry['name'] ?? null ) === true ? mb_strcut( trim( $entry['name'] ), 0, self::MAX_NAME, 'UTF-8' ) : '';
			$files	= [];
			$seen		= [];

			foreach( (array) ( $entry['files'] ?? [] ) as $stored )
				if( is_array( $stored ) === true && ( $file = self::normalizeFile( $stored ) ) !== null && isset( $seen[$file['id']] ) === false ) {
					$seen[$file['id']] = true;
					$files[] = $file;
				}

			return [ 'key' => $key, 'name' => $name !== '' ? $name : $key, 'files' => $files ];
		}

		/**
		 *	One stored file read into the shape everything here expects, or null when it is not one: an id of twelve hex characters, a
		 *	name that is what cleanName() makes of it, an extension that is a row of TYPES and a type of that row, a size, a hash and
		 *	two times. A hand edit that would make the address answer something the table does not allow is a file that is not there
		 *
		 *	@param		array 		$entry
		 *
		 *	@return 	array|null
		 */
		public static function normalizeFile( array $entry ): ?array {

			$id			= $entry['id'] ?? null;
			$name		= $entry['name'] ?? null;
			$ext		= $entry['ext'] ?? null;
			$mime		= $entry['mime'] ?? null;
			$sha		= $entry['sha256'] ?? null;
			$time		= static fn( mixed $value ): string => is_string( $value ) === true && preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $value ) === 1 ? $value : '';
			$rev		= $entry['rev'] ?? '';

			if( is_string( $id ) === false || preg_match( self::ID_PATTERN, $id ) !== 1 || is_string( $name ) === false || is_string( $ext ) === false || isset( self::TYPES[$ext] ) === false
				|| self::cleanName( $name ) !== [ $name, $ext ] || is_string( $mime ) === false || in_array( $mime, self::TYPES[$ext], true ) === false
				|| is_int( $entry['size'] ?? null ) === false || $entry['size'] < 0 || is_string( $sha ) === false || preg_match( '/^[a-f0-9]{64}$/D', $sha ) !== 1
				|| is_string( $rev ) === false || preg_match( self::REVISION_PATTERN, $rev ) !== 1 )
				return null;

			return [
				'id'			=> $id,
				'name'		=> $name,
				'title'		=> self::text( $entry['title'] ?? '' ),
				'ext'			=> $ext,
				'mime'		=> $mime,
				'kind'		=> self::kind( $ext ),
				'size'		=> $entry['size'],
				'sha256'	=> $sha,
				'rev'			=> $rev,
				'created'	=> $time( $entry['created'] ?? null ),
				'modified'=> $time( $entry['modified'] ?? null ),
			];
		}

		/**
		 *	One stored title read into either of its two shapes: a string, which is every language, or a map of locale => string. Anything
		 *	else is '' rather than a cast: a map must never reach (string), which php answers with a fatal 'Array to string conversion'.
		 *	Every text is cut to MAX_TITLE on a character boundary, and a locale without one is not kept. Twin of
		 *	\Nino\Modules\Gallery::text()
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	string|array
		 */
		public static function text( mixed $value ): string|array {

			$cut = static fn( mixed $text ): string => is_string( $text ) === true ? mb_strcut( trim( $text ), 0, self::MAX_TITLE, 'UTF-8' ) : '';

			if( is_array( $value ) === false )
				return $cut( $value );

			$map = [];

			foreach( $value as $locale => $text )
				if( is_string( $locale ) === true && $locale !== '' && ( $text = $cut( $text ) ) !== '' )
					$map[$locale] = $text;

			return $map === [] ? '' : $map;
		}

		/**
		 *	What a stored title says in one language: the current one, else the site's native one, else the first that has anything at
		 *	all. A plain string is every language. Twin of \Nino\Modules\Gallery::localized()
		 *
		 *	@param		mixed			$value				A string or a locale => string map (see text())
		 *	@param		string		$locale				The wanted locale
		 *	@param		string		$native				The site's native locale
		 *
		 *	@return 	string
		 */
		public static function localized( mixed $value, string $locale, string $native ): string {

			if( is_string( $value ) === true )
				return $value;

			if( is_array( $value ) === false )
				return '';

			foreach( [ $locale, $native ] as $wanted )
				if( is_string( $value[$wanted] ?? null ) === true && $value[$wanted] !== '' )
					return $value[$wanted];

			foreach( $value as $text )
				if( is_string( $text ) === true && $text !== '' )
					return $text;

			return '';
		}

		/**
		 *	A stored title with one language changed. A plain string is first made into a map by giving every available locale that
		 *	string, so the first translation does not take the others' text away, and an empty $text takes the locale away. Twin of
		 *	\Nino\Modules\Gallery::withLocale()
		 *
		 *	@param		mixed			$value				What is stored (see text())
		 *	@param		string		$locale				The locale being edited
		 *	@param		string		$text					Its new text
		 *	@param		array 		$available		Every locale the project has
		 *
		 *	@return 	string|array
		 */
		public static function withLocale( mixed $value, string $locale, string $text, array $available ): string|array {

			$value = self::text( $value );

			if( is_string( $value ) === true )
				$value = $value === '' ? [] : array_fill_keys( $available, $value );

			$value[$locale] = $text;

			return self::text( $value );
		}

		/**
		 *	What all the files together take up
		 *
		 *	@param		array 		$folders			As folders() has them
		 *
		 *	@return 	int											In bytes
		 */
		public static function used( array $folders ): int {

			$bytes = 0;

			foreach( $folders as $folder )
				foreach( $folder['files'] as $file )
					$bytes += $file['size'];

			return $bytes;
		}

		/**
		 *	Where the bytes of a file are, built from the id, the revision and the extension of the index and nothing else. A file that
		 *	is replaced gets its bytes beside the old ones under a new revision (<id>-<rev>.<ext>), so that the index is written
		 *	before the old bytes go (\Nino\Modules\Media\Admin::apiReplace())
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$id
		 *	@param		string		$ext
		 *	@param		string		$rev					'' for the file as it was uploaded
		 *
		 *	@return 	string|null								Null for an id, an extension or a revision that is none
		 */
		public static function bytes( array &$appData, string $id, string $ext, string $rev = '' ): ?string {

			if( preg_match( self::ID_PATTERN, $id ) !== 1 || preg_match( self::EXTENSION, $ext ) !== 1 || preg_match( self::REVISION_PATTERN, $rev ) !== 1 )
				return null;

			return \Nino\Filesystem::path( $appData, self::BYTES ). '/'. $id. ( $rev !== '' ? '-'. $rev : '' ). '.'. $ext;
		}

		/**
		 *	The absolute path of the bytes of a file of the index. It may not be a file: whether it is one is the caller's to ask
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					A file of the index
		 *
		 *	@return 	string|null
		 */
		public static function path( array &$appData, array $file ): ?string {

			return self::bytes( $appData, $file['id'], $file['ext'], $file['rev'] );
		}

		/**
		 *	Take the bytes of a file off the disk, only where the path is the one the index makes for it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					A file of the index
		 *
		 *	@return 	void
		 */
		public static function forget( array &$appData, array $file ): void {

			$path = self::path( $appData, $file );

			if( $path !== null && is_file( $path ) === true )
				@unlink( $path );
		}

		/**
		 *	The address of a file, from the directory the project is served from, the name percent-encoded: a button or a link takes it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$file					A file of the index
		 *
		 *	@return 	string
		 */
		public static function url( array &$appData, array $file ): string {

			return \Nino\Filesystem::getDir( $appData ). '/.media/'. $file['id']. '/'. rawurlencode( $file['name'] );
		}

		/**
		 *	The folders a project has, as the choices of the attribute folder of the component that lists one: the empty choice, no
		 *	folder, first and as the default, then each folder by its key with its name. A key that is no choice (a folder that was
		 *	deleted) is read by the register as the default, so it draws what no choice draws: nothing. The register asks for it when the first
		 *	drawing or the first tool needs it (the schema names this method in 'options')
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks, folder
		 *
		 *	@return 	array											key => label, '' first
		 */
		public static function folderOptions( array &$appData, string $attribute ): array {

			$options = [ '' => [ 'de_DE' => 'Kein Ordner', 'en_US' => 'No folder' ] ];

			foreach( self::folders( $appData ) as $folder )
				$options[$folder['key']] = $folder['name'] !== '' ? $folder['name'] : $folder['key'];

			return $options;
		}

		/**
		 *	The sound files a project has, as the choices of the attribute file of the component audio: the empty choice, no file, first
		 *	and as the default, then every file whose extension is sound (kind(), not what finfo says) by its id, labelled with the name of
		 *	its folder and its file name, in the order of the folders and, in a folder, of the files. An id that is no choice - a file that
		 *	was deleted, or one that is no sound - is read by the register as the default, so it draws what no choice draws: nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks, file
		 *
		 *	@return 	array											id => label, '' first
		 */
		public static function audioOptions( array &$appData, string $attribute ): array {

			return self::_fileOptions( $appData, [ 'de_DE' => 'Keine Datei', 'en_US' => 'No file' ], static fn( array $file ): bool => $file['kind'] === 'audio' );
		}

		/**
		 *	The film files a project has, as the choices of the attribute file of the component video: the empty choice first and as the
		 *	default, then every file whose extension is film (kind(), not what finfo says: a webm that holds only sound is film here) by its
		 *	id, labelled like the choices of audio. An id that is no choice is read by the register as the default: nothing is drawn
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks, file
		 *
		 *	@return 	array											id => label, '' first
		 */
		public static function videoOptions( array &$appData, string $attribute ): array {

			return self::_fileOptions( $appData, [ 'de_DE' => 'Keine Datei', 'en_US' => 'No file' ], static fn( array $file ): bool => $file['kind'] === 'video' );
		}

		/**
		 *	The subtitle files a project has, as the choices of the attribute captions of the component video: the empty choice, no
		 *	subtitles, first and as the default, then every file whose extension is vtt by its id, labelled like the choices of audio. A
		 *	vtt is a document to kind(), so the extension is asked, not the kind
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$attribute		The attribute that asks, captions
		 *
		 *	@return 	array											id => label, '' first
		 */
		public static function captionOptions( array &$appData, string $attribute ): array {

			return self::_fileOptions( $appData, [ 'de_DE' => 'Keine Untertitel', 'en_US' => 'No subtitles' ], static fn( array $file ): bool => $file['ext'] === 'vtt' );
		}

		/**
		 *	The files of the folders that a filter lets through, as the choices of an attribute: the empty choice first, then id => the
		 *	name of the folder (its key where it has no name), a slash and the file name, in the order of the folders and of the files
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$none					The label of the empty choice, per locale
		 *	@param		callable	$accepts			Takes a file of the index, answers whether it is a choice
		 *
		 *	@return 	array											id => label, '' first
		 */
		private static function _fileOptions( array &$appData, array $none, callable $accepts ): array {

			$options = [ '' => $none ];

			foreach( self::folders( $appData ) as $folder )
				foreach( $folder['files'] as $file )
					if( $accepts( $file ) === true )
						$options[$file['id']] = ( $folder['name'] !== '' ? $folder['name'] : $folder['key'] ). ' / '. $file['name'];

			return $options;
		}

		/**
		 *	A byte count the way a page writes one next to a link: whole bytes under 1 KB, whole KB under 1 MB, then MB and GB with
		 *	one decimal where there is one, in the separators of the language of the page (\Nino\Format::number()). Not
		 *	formatBytes(), which is the panel's and writes the units a size fills exactly
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int				$bytes
		 *
		 *	@return 	string
		 */
		public static function sizeLabel( array &$appData, int $bytes ): string {

			$bytes = max( 0, $bytes );

			if( $bytes < 1024 )
				return $bytes. ' B';

			// 1023.6 KB is 1024 KB once rounded, and reads as 1 MB
			$units = [ 'KB' => 1024, 'MB' => 1024 ** 2, 'GB' => 1024 ** 3 ];
			$value = 0.0;
			$unit = 'KB';

			foreach( $units as $name => $size ) {

				$value = $name === 'KB' ? round( $bytes / $size ) : round( $bytes / $size, 1 );
				$unit = $name;

				if( $value < 1024 || $name === 'GB' )
					break;
			}

			return ( \Nino\Format::number( $appData, $value ) ?? (string) $value ). ' '. $unit;
		}

		/**
		 *	The renderer of the component downloads, [downloads folder="forms" meta="1"]: the files of one folder as a list of links,
		 *	each with its title in the language of the page - else the site's native language, else any, else the name of the file -
		 *	and, with meta, its kind and size ("PDF, 240 KB"). No folder chosen - which is also what a key of a folder that is gone
		 *	becomes in the register - and a folder with no file draw nothing on the website; in the preview of the Builder (a request that holds a draft, which only an
		 *	account of the workbench can make) they draw a sentence that says so, so that the component can be found and mended. The
		 *	register has made the attributes ready, so they arrive escaped; the key is read back to look it up, and only a key of the
		 *	pattern is looked up.
		 *
		 *	A title is editor text and stays text: it is escaped and put in as a token of the renderer, which the register fills in
		 *	one pass and reads nothing of it a second time, so a call, a fill or a tag in it is only characters. The address is the one of the
		 *	file (url()), percent-encoded. The component carries no script: a link opens or saves the file by the headers of its answer.
		 *
		 *	The demo of the group (groups/media/demo.tpl) has to show the list without a folder of the project, and a demo reads nothing
		 *	of the project: its call stands in a section whose id is EXAMPLE_SCOPE, and a call there, in a preview, draws the three fixed
		 *	rows of EXAMPLE in place of a folder. On the website - no draft - the id means nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The attributes of the call
		 *	@param		string		$content			Nothing: the component holds nothing
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string											The list, a sentence for the preview, or '' where there is nothing to draw
		 */
		public static function componentDownloads( array &$appData, array $args, string $content, array $context ): string {

			$rows	= [];

			if( ( $context['scope'] ?? '' ) === self::EXAMPLE_SCOPE && \Nino\Preview::active( $appData ) === true ) {

				foreach( self::EXAMPLE as [ $title, $ext, $size ] )
					$rows[] = [ '#', $title, strtoupper( $ext ). ', '. self::sizeLabel( $appData, $size ) ];
			}
			else {

				$key		= html_entity_decode( (string) ( $args['folder'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$folder	= $key !== '' && preg_match( self::KEY_PATTERN, $key ) === 1 ? self::folder( $appData, $key ) : null;

				if( $folder === null || $folder['files'] === [] )
					return self::_note( $appData, 'downloads', $folder === null ? 'no-folder' : 'no-files' );

				$locale	= \Nino\Locales::getCurrentLocale( $appData );
				$native	= \Nino\Locales::getNativeLocale( $appData );

				foreach( $folder['files'] as $file ) {

					$title = trim( self::localized( $file['title'], $locale, $native ) );
					$rows[] = [ self::url( $appData, $file ), $title !== '' ? $title : $file['name'], strtoupper( $file['ext'] ). ', '. self::sizeLabel( $appData, $file['size'] ) ];
				}
			}

			$meta		= ( $args['meta'] ?? '1' ) === '1';
			$row		= \Nino\Feature::template( $appData, self::TEMPLATES, 'downloads-item' );
			$kind		= \Nino\Feature::template( $appData, self::TEMPLATES, 'downloads-meta' );
			$items	= '';

			foreach( $rows as [ $href, $title, $about ] )
				$items .= str_replace(
					[ '[[href]]', '[[title]]', '[[meta]]' ],
					[ \Nino\Components::escape( $href ), \Nino\Components::escape( $title ), $meta === true ? str_replace( '[[kind]]', \Nino\Components::escape( $about ), $kind ) : '' ],
					$row
				);

			// The rows go in as a token of the renderer: the register fills the template in one pass and reads nothing it put in
			return \Nino\Components::fill( $appData, 'downloads', $args, $content, [ '[[items]]' => $items ] );
		}

		/**
		 *	The renderer of the component audio, [audio file="0cf45840a2eb" title="" link="1"]: a sound file of the panel as a player with the
		 *	controls of the browser, its title below it and, with link, a link that saves the file. The player has controls, preload none
		 *	and the address of the file, and nothing else: autoplay, loop and muted are not attributes of the component and the markup of
		 *	the template has none, so no call can switch them on. The title is the one of the call; where the call has none, the title of the
		 *	file in the language of the page - else the site's native language, else any, else the name of the file (as in downloads).
		 *	No file chosen - which is also what an id of a file that is gone, or of one that is no sound, becomes in the register - and a
		 *	file whose bytes are gone draw nothing on the website; in the preview of the Builder they draw a sentence that says so, so
		 *	that the component can be found and mended. The register has made the attributes ready, so they arrive escaped; the id is read
		 *	back to look it up, and only an id of the pattern is looked up.
		 *
		 *	A title is text and stays text: it is escaped and put in as a token of the renderer, which the register fills in one pass and
		 *	reads nothing of it a second time. The component carries no script
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The attributes of the call
		 *	@param		string		$content			Nothing: the component holds nothing
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string											The player, a sentence for the preview, or '' where there is nothing to play
		 */
		public static function componentAudio( array &$appData, array $args, string $content, array $context ): string {

			if( self::_example( $appData, $context ) === true )
				return \Nino\Components::fill( $appData, 'audio', $args, $content, [ '[[src]]' => '', '[[caption]]' => \Nino\Components::escape( self::EXAMPLE_SOUND ), '[[download]]' => '' ] );

			$id = html_entity_decode( (string) ( $args['file'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			if( $id === '' )
				return self::_note( $appData, 'audio', 'no-file' );

			$file = preg_match( self::ID_PATTERN, $id ) === 1 ? self::file( $appData, $id ) : null;
			$path = $file !== null && $file['kind'] === 'audio' ? self::path( $appData, $file ) : null;

			if( $file === null || $path === null || is_file( $path ) === false )
				return self::_note( $appData, 'audio', 'no-sound' );

			$title = self::_title( $appData, (string) ( $args['title'] ?? '' ), $file );

			$url = self::url( $appData, $file );
			$link = '';

			if( ( $args['link'] ?? '0' ) === '1' )
				$link = str_replace(
					[ '[[href]]', '[[label]]' ],
					[ \Nino\Components::escape( $url. '?download=1' ), \Nino\Components::escape( \Nino\Html::renderHtml( $appData, '[[/feature/media/audio/download]]' ) ) ],
					\Nino\Feature::template( $appData, self::TEMPLATES, 'audio-link' )
				);

			// The title and the link go in as tokens of the renderer: the register fills the template in one pass and reads nothing it put in
			return \Nino\Components::fill( $appData, 'audio', $args, $content, [ '[[src]]' => self::_source( $appData, $url ), '[[caption]]' => $title, '[[download]]' => $link ] );
		}

		/**
		 *	The renderer of the component video, [video file="0cf45840a2eb" poster="/images/still" captions="9d3a7c1e5b20" title="Opening" ratio="4-3"]:
		 *	a film file of the panel as a player with the controls of the browser. The player has controls, playsinline, preload none, the
		 *	address of the file and the name for a screen reader (the title of the call, else the title of the file as audio has it), and
		 *	nothing else: autoplay, loop and muted are not attributes of the component and the template has none, so no call can switch
		 *	them on. A picture slot in poster is the still before the start (as the embed has it: an empty slot, or one that has no
		 *	picture, draws none); a vtt in captions is a track of subtitles, switched on, in the language tag of the site's own language - one
		 *	file is the one of every language of the site - and labelled with the title of the file. A vtt that is gone, or a file that is no
		 *	vtt, leaves the film without a track; the film does not stand or fall with it. The ratio is the class the register writes.
		 *	No file chosen - which is also what an id of a file that is gone, or of one that is no film, becomes in the register - and a file
		 *	whose bytes are gone draw nothing on the website; in the preview of the Builder they draw a sentence that says so, so that the
		 *	component can be found and mended. The register has made the attributes ready, so they arrive escaped; an id is read back to
		 *	look it up, and only an id of the pattern is looked up.
		 *
		 *	A title is text and stays text: it is escaped and put in as a token of the renderer, which the register fills in one pass and
		 *	reads nothing of it a second time. The component carries no script
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$args					The attributes of the call
		 *	@param		string		$content			Nothing: the component holds nothing
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	string											The player, a sentence for the preview, or '' where there is nothing to play
		 */
		public static function componentVideo( array &$appData, array $args, string $content, array $context ): string {

			if( self::_example( $appData, $context ) === true ) {

				$picture = \Nino\Images::picture( $appData, self::EXAMPLE_STILL, null );

				return \Nino\Components::fill( $appData, 'video', $args, $content, [ '[[src]]' => '', '[[name]]' => \Nino\Components::escape( self::EXAMPLE_FILM ), '[[track]]' => '',
					'[[still]]' => $picture === null ? '' : str_replace( '[[src]]', \Nino\Components::escape( $picture['url'] ), \Nino\Feature::template( $appData, self::TEMPLATES, 'video-poster' ) ) ] );
			}

			$id = html_entity_decode( (string) ( $args['file'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			if( $id === '' )
				return self::_note( $appData, 'video', 'no-file' );

			$file = preg_match( self::ID_PATTERN, $id ) === 1 ? self::file( $appData, $id ) : null;
			$path = $file !== null && $file['kind'] === 'video' ? self::path( $appData, $file ) : null;

			if( $file === null || $path === null || is_file( $path ) === false )
				return self::_note( $appData, 'video', 'no-film' );

			$still = '';
			$picture = \Nino\Images::picture( $appData, html_entity_decode( (string) ( $args['poster'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), null );

			if( $picture !== null )
				$still = str_replace( '[[src]]', \Nino\Components::escape( $picture['url'] ), \Nino\Feature::template( $appData, self::TEMPLATES, 'video-poster' ) );

			$track = '';
			$subtitlesId = html_entity_decode( (string) ( $args['captions'] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$subtitles = preg_match( self::ID_PATTERN, $subtitlesId ) === 1 ? self::file( $appData, $subtitlesId ) : null;
			$subtitlesPath = $subtitles !== null && $subtitles['ext'] === 'vtt' ? self::path( $appData, $subtitles ) : null;

			if( $subtitles !== null && $subtitlesPath !== null && is_file( $subtitlesPath ) === true )
				$track = str_replace(
					[ '[[src]]', '[[lang]]', '[[label]]' ],
					[ \Nino\Components::escape( self::url( $appData, $subtitles ) ), \Nino\Components::escape( \Nino\Locales::languageTag( \Nino\Locales::getNativeLocale( $appData ) ) ), self::_title( $appData, '', $subtitles ) ],
					\Nino\Feature::template( $appData, self::TEMPLATES, 'video-track' )
				);

			// The name, the still and the track go in as tokens of the renderer: the register fills the template in one pass and reads nothing it put in
			return \Nino\Components::fill( $appData, 'video', $args, $content, [ '[[src]]' => self::_source( $appData, self::url( $appData, $file ) ), '[[name]]' => self::_title( $appData, (string) ( $args['title'] ?? '' ), $file ), '[[still]]' => $still, '[[track]]' => $track ] );
		}

		/**
		 *	Whether a call stands in the section of the demo of the group and in a preview: there audio and video draw a player with no address
		 *	(measured: the browser draws its controls for one, greyed out) in place of a file, as downloads draws its fixed rows. On the website
		 *	the id of the section means nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$context			Where the call stands
		 *
		 *	@return 	bool												True for the example
		 */
		private static function _example( array &$appData, array $context ): bool {

			return ( $context['scope'] ?? '' ) === self::EXAMPLE_SCOPE && \Nino\Preview::active( $appData ) === true;
		}

		/**
		 *	The address of a file as the attribute of a player, ready for the template
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$url					The address of the file
		 *
		 *	@return 	string											The attribute, escaped, with the space before it
		 */
		private static function _source( array &$appData, string $url ): string {

			return str_replace( '[[src]]', \Nino\Components::escape( $url ), \Nino\Feature::template( $appData, self::TEMPLATES, 'media-src' ) );
		}

		/**
		 *	The title of a file for a page: the one of a call, which the register has escaped, else the title of the file in the language
		 *	of the page - else the site's native language, else any, else the name of the file - escaped here, since it is text of the index
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$written			The title of the call, escaped
		 *	@param		array			$file					The file of the index
		 *
		 *	@return 	string											Escaped, never empty
		 */
		private static function _title( array &$appData, string $written, array $file ): string {

			$title = trim( $written );

			if( $title !== '' )
				return $title;

			$title = trim( self::localized( $file['title'], \Nino\Locales::getCurrentLocale( $appData ), \Nino\Locales::getNativeLocale( $appData ) ) );

			return \Nino\Components::escape( $title !== '' ? $title : $file['name'] );
		}

		/**
		 *	The sentence a component of this feature draws where it has nothing to draw, and only in the preview of the Builder: on
		 *	the website that is nothing. It is a word of the project's (a text key the unit delivers), put in through the fill engine
		 *	here - what a renderer returns is not read for fills a second time - and escaped
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$component		downloads, audio or video
		 *	@param		string		$word					no-folder or no-files of downloads, no-file or no-sound of audio, no-file or no-film of video
		 *
		 *	@return 	string											The sentence in its markup; '' on the website
		 */
		private static function _note( array &$appData, string $component, string $word ): string {

			if( \Nino\Preview::active( $appData ) === false )
				return '';

			return str_replace( '[[note]]', \Nino\Components::escape( \Nino\Html::renderHtml( $appData, '[[/feature/media/'. $component. '/'. $word. ']]' ) ), \Nino\Feature::template( $appData, self::TEMPLATES, 'downloads-note' ) );
		}
	}
}

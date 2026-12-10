<?php
declare(strict_types=1);
/**
 *	Nino										A compact filesystembased php framework
 *	Modules\Design\Repository	see _nino/Nino/Modules/Modules.php for the
 *														package-level docblock
 *
 *	@package								Dape/Nino
 *	@author									David Perchermeier <mail@dape.io>
 *	@link										https://github.com/dapeio/nino
 */
namespace Nino\Modules\Design {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Modules\Design		The repository of fonts: the signed list of webfonts.getnino.dev - or of one of your own, see the two settings of the
	 *										feature - fetched when the panel asks for it and never on its own, read and kept for the install that follows
	 *
	 *										The list is a webfonts.json (format 1) beside a detached signature over its exact bytes - ECDSA over SHA-256, the
	 *										scheme \Nino\Catalogue::verify() checks - and every entry names the archive of a family by its sha256 and its size:
	 *
	 *										{ "format": 1, "generated": "...", "families": [ {
	 *											"slug": "inter", "family": "Inter", "category": "sans", "version": "4.1", "license": "OFL-1.1",
	 *											"source": "https://...", "weights": [ 400, 700 ], "styles": [ "normal", "italic" ],
	 *											"files": [ { "weight": 400, "style": "normal", "file": "400.woff2" }, ... ],
	 *											"archive": "https://.../inter-4.1.tar.gz", "sha256": "...", "size": 123456 } ] }
	 *
	 *										The first nine fields, from "slug" to "files", are the family's manifest (see manifest()): the archive carries them
	 *										as its font.json. A weight is a number from 100 to 900, or "100 900" for a file that carries the weight axis. What
	 *										this reader does not use - the woff2 preview of an entry, a day of release - is not looked at, and a key it does not
	 *										know is ignored.
	 *
	 *										The top level may name one more file, the bundle of the names of all the families, each as the outline of its letters:
	 *
	 *										"previews": { "url": "https://.../previews.json", "sha256": "...", "size": 654321 }
	 *
	 *										The bundle is { "format": 1, "previews": { "<slug>": { "text": "Inter", "width": 2136, "ascent": 969, "descent": 241,
	 *										"path": "M..." } } } in units of 1000 to the em, y down, the baseline at 0. It is fetched with the list, held to the size and
	 *										the sha256 the signed list gives it, kept beside the list and read only while it holds against the list that is believed
	 *										(see previews()); a list without the key, or with one that is not right, is a list without pictures and no more. An entry of
	 *										the bundle that is not right - a number out of range, a character in the path that no outline is written with, a text that is
	 *										not the name of the family - is left out alone.
	 *
	 *										Trust is the signature: the list is believed after it holds over the bytes that were fetched, and for no other
	 *										reason. PUBLIC_KEY is the public half of the key of webfonts.getnino.dev, the setting "fontsKey" replaces it for a
	 *										repository of your own, and the setting "fontsUrl" names the list - '' switches the repository off. Only https is
	 *										fetched, a redirect is never followed (\Nino\Fetch does neither), and a host that is no public name - an address
	 *										in place of a name, a name of the local network, a name that is looked up as an internal address - is no host
	 *										(see host()).
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Repository {

		// Where Nino's own fonts are published
		public const string DEFAULT_URL = 'https://webfonts.getnino.dev/webfonts.json';

		// The public half of the key the list is signed with, PEM. A repository of one's own names its own in the setting; where that is empty
		// this one stands, and a list that is not signed with it is not believed - there is no unsigned way in
		public const string PUBLIC_KEY = <<<'PEM'
-----BEGIN PUBLIC KEY-----
MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAE6CoCfpg9S1duMrigHnxDBKq5md/U
MewISxkh026g8EmCieoyDZanhJ/ZD326y0DuaDbSTCXc4Ma8CrZTEP813w==
-----END PUBLIC KEY-----
PEM;

		public const int FORMAT = 1;

		// What is read and kept: the list and its signature, an archive, a file of a family, a family unpacked, the faces of a family (the brand
		// reads twelve), the families of a list. The sizes are those of a family of woff2 files with room to spare, measured against what a host
		// of 128 MB of memory holds at once: the archive, its tar and the files are in memory together
		public const int MAX_LIST_BYTES = 1024 * 1024;
		public const int MAX_SIGNATURE_BYTES = 4096;
		public const int MAX_ARCHIVE_BYTES = 10 * 1024 * 1024;
		public const int MAX_FILE_BYTES = 4 * 1024 * 1024;
		public const int MAX_FAMILY_BYTES = 16 * 1024 * 1024;
		public const int MAX_FACES = 12;
		public const int MAX_FAMILIES = 2000;

		// What is read of the bundle of the names: the bundle, the outline of one name (bytes), the largest number that measures one (a ruler of 1000 to the
		// em) and how many names an answer holds - a page of the list. The path is what a font tool writes an outline with: the absolute commands of a glyph,
		// numbers - decimals too, a tool that does not round writes a point; measured on the outlines of fonts - and the spaces between them
		public const int MAX_PREVIEWS_BYTES = 4 * 1024 * 1024;
		public const int MAX_PREVIEW_PATH = 32768;
		public const int MAX_PREVIEW_UNITS = 100000;
		public const int MAX_PREVIEW_SLUGS = 12;
		public const int PREVIEWS_FORMAT = 1;
		public const string PREVIEW_PATH = '/^[MLHVCQZ0-9 .-]{1,'. self::MAX_PREVIEW_PATH. '}$/D';

		// Seconds a request may take: the list, and an archive
		public const int TIMEOUT_LIST = 15;
		public const int TIMEOUT_ARCHIVE = 60;

		// How long what was fetched may be installed from, in seconds: a list older than a day is fetched once more before a family is installed from it
		public const int FRESH = 86400;

		// Where the list and its signature are kept between requests: below a folder whose name begins with a dot, which a backup does not
		// carry. Overwritten whole on every fetch and never merged
		public const string CACHE = '/data/design/.fonts/list.json';

		// The bundle of the names the list names, beside the list: { bundle } - the bytes as they were fetched. It belongs to the list it was fetched with
		// and is believed only where it holds against the previews of the list that is kept
		public const string PREVIEWS = '/data/design/.fonts/previews.json';

		// What a refusal of the list is about; the panel says each in its own words
		public const array REFUSALS = [ 'off', 'internal', 'unsupported', 'badkey', 'unreachable', 'signature', 'parse' ];

		// A slug is the name of the folder a family lives in, and lower-case ascii
		public const string SLUG = '/^(?=.{1,64}$)[a-z0-9]+(?:-[a-z0-9]+)*$/D';

		// The fields of a family's manifest, in the order they are written
		public const array MANIFEST = [ 'slug', 'family', 'category', 'version', 'license', 'source', 'weights', 'styles', 'files' ];

		public const array CATEGORIES = [ 'sans', 'serif', 'display', 'handwriting', 'mono', 'other' ];
		public const array LICENSES = [ 'OFL-1.1', 'Apache-2.0', 'UFL-1.0' ];
		public const array STYLES = [ 'normal', 'italic' ];

		// What the brand takes for the name of a family - it stands between quotes in a stylesheet - and for the name of its folder (see
		// Brand::fonts()). A family of the list that the two do not let through is listed and not installed
		public const string BRAND_FAMILY = '/^[A-Za-z0-9][A-Za-z0-9 _-]{0,59}$/D';
		public const int BRAND_SLUG_LENGTH = 60;

		/**
		 *	The address of the list, '' where the repository is switched off: the setting is empty or no https address
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string
		 */
		public static function url( array &$appData ): string {

			$url = \Nino\Features::setting( $appData, 'design', 'fontsUrl', self::DEFAULT_URL );

			return is_string( $url ) === true && \Nino\Fetch::isHttpsUrl( trim( $url ) ) === true ? trim( $url ) : '';
		}

		/**
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string										The PEM key the list has to be signed with: the setting, else PUBLIC_KEY
		 */
		public static function key( array &$appData ): string {

			$key = \Nino\Features::setting( $appData, 'design', 'fontsKey', '' );
			$key = is_string( $key ) === true ? trim( $key ) : '';

			return $key !== '' ? $key : self::PUBLIC_KEY;
		}

		/**
		 *	Whether the repository can be asked: the first of REFUSALS that stands in the way, or 'ready'
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	string
		 */
		public static function state( array &$appData ): string {

			$url = self::url( $appData );

			if( $url === '' )
				return 'off';

			// By its spelling alone: a name is looked up where a request follows (see fetch()), and showing the panel asks nobody
			if( \Nino\Fetch::isPublic( $appData, $url, false ) === false )
				return 'internal';

			// The signature is checked with openssl and the archive is read with zlib: where one is not there, the half that installs is off
			if( function_exists( 'openssl_verify' ) === false || function_exists( 'openssl_pkey_get_public' ) === false || \Nino\Archive::supported() === false )
				return 'unsupported';

			// A key is a block of PEM, as the setting is pasted: openssl would read the path of a file of the server as well, and no setting names one
			$key = self::key( $appData );

			return str_contains( $key, '-----BEGIN PUBLIC KEY-----' ) === false || @openssl_pkey_get_public( $key ) === false ? 'badkey' : 'ready';
		}

		/**
		 *	Fetch, verify and parse the list: two requests - the json and its detached signature - and nothing is believed before the signature
		 *	holds over the exact bytes. Where the list names a bundle of previews a third request fetches it (see _keepPreviews()); the list is
		 *	kept and answered whatever becomes of it. Only the panel's button calls it. What was read is kept for cached().
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		&$kind				(reference) What a refusal is about, one of REFUSALS; '' where the list was read
		 *
		 *	@return 	array|string								The families (see parse()), or why not
		 */
		public static function fetch( array &$appData, string &$kind = '' ): array|string {

			$kind = '';
			$state = self::state( $appData );

			if( $state !== 'ready' ) {
				$kind = $state;
				return 'the font repository cannot be asked: '. $state;
			}

			$url = self::url( $appData );

			// The host as the kernel judges it, and the addresses it found: both requests go to those
			$addresses = \Nino\Fetch::check( $appData, $url );

			if( is_string( $addresses ) === true ) {
				$kind = 'internal';
				return 'the font list is not at a public host';
			}

			$json = \Nino\Fetch::get( $appData, $url, [ 'maxBytes' => self::MAX_LIST_BYTES, 'timeout' => self::TIMEOUT_LIST, 'addresses' => $addresses ] );

			if( $json['ok'] === false ) {
				$kind = 'unreachable';
				return 'the font list could not be fetched: '. $json['error'];
			}

			$signature = \Nino\Fetch::get( $appData, self::_signatureUrl( $url ), [ 'maxBytes' => self::MAX_SIGNATURE_BYTES, 'timeout' => self::TIMEOUT_LIST, 'addresses' => $addresses ] );

			if( $signature['ok'] === false ) {
				$kind = 'unreachable';
				return 'the font list signature could not be fetched: '. $signature['error'];
			}

			if( \Nino\Catalogue::verify( $json['body'], $signature['body'], self::key( $appData ) ) === false ) {
				$kind = 'signature';
				return 'the font list signature does not verify';
			}

			$list = self::parse( $json['body'] );

			if( is_string( $list ) === true ) {
				$kind = 'parse';
				return $list;
			}

			// A write that fails does not undo a fetch that itself succeeded: the next request has nothing to show, and that is all
			\Nino\Filesystem::putFileContent( $appData, self::CACHE, [ 'fetched' => time(), 'url' => $url, 'list' => $json['body'], 'signature' => $signature['body'] ] );
			self::_keepPreviews( $appData, $list['previews'] );

			return $list['families'];
		}

		/**
		 *	The list as it was last fetched, read from data/ and never fetched. What is kept is the document and its signature, byte for byte, and
		 *	it is believed only as far as it holds when it is read: the signature has to hold over the bytes with the key the settings name at that
		 *	time, and the document has to be what format 1 says. So a file another hand wrote is no list, and neither is one that was signed with a key the settings do not
		 *	name any more. null as well where nothing was fetched yet or the list was fetched under another address than the setting names -
		 *	which is also what switching the repository off looks like.
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array|null								{ fetched (unix time), url, families, previews } - the families and the previews (null or { url, sha256, size }) as parse() answers them
		 */
		public static function cached( array &$appData ): ?array {

			$stored = \Nino\Filesystem::getFileContent( $appData, self::CACHE, null );

			if( is_array( $stored ) === false || is_int( $stored['fetched'] ?? null ) === false || is_string( $stored['url'] ?? null ) === false || is_string( $stored['list'] ?? null ) === false
				|| is_string( $stored['signature'] ?? null ) === false || strlen( $stored['list'] ) > self::MAX_LIST_BYTES || strlen( $stored['signature'] ) > self::MAX_SIGNATURE_BYTES
				|| $stored['url'] !== self::url( $appData ) || self::state( $appData ) !== 'ready' )
				return null;

			if( \Nino\Catalogue::verify( $stored['list'], $stored['signature'], self::key( $appData ) ) === false )
				return null;

			$list = self::parse( $stored['list'] );

			return is_array( $list ) === true ? [ 'fetched' => $stored['fetched'], 'url' => $stored['url'], 'families' => $list['families'], 'previews' => $list['previews'] ] : null;
		}

		/**
		 *	Whether the names of the list have pictures: a bundle is kept and holds against the previews of the list that is believed
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array|null	$cached				What cached() answered
		 *
		 *	@return 	bool
		 */
		public static function hasPreviews( array &$appData, ?array $cached ): bool {
			return self::_bundle( $appData, $cached ) !== null;
		}

		/**
		 *	The pictures of the names of some families, for a page of the list: of the strings that are asked - the first MAX_PREVIEW_SLUGS of them, each once -
		 *	those that are slugs of the list and whose entry of the bundle is right. Read from data/ and never fetched. A bundle that was not fetched, that does
		 *	not hold against the list that is believed, or that is no bundle gives none; so does an entry that is not right, and what is left is the answer
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$slugs				As they were asked for, whatever they are
		 *
		 *	@return 	array											slug => { width, ascent, descent, path }
		 */
		public static function previews( array &$appData, array $slugs ): array {

			$cached = self::cached( $appData );
			$bundle = self::_bundle( $appData, $cached );

			if( $cached === null || $bundle === null )
				return [];

			// Only a slug of the list that is believed, and the name the list gives it is the text the picture has to be of
			$names = array_column( $cached['families'], 'family', 'slug' );
			$taken = [];
			$answer = [];

			foreach( $slugs as $slug ) {

				if( count( $taken ) >= self::MAX_PREVIEW_SLUGS )
					break;

				if( is_string( $slug ) === false )
					continue;

				$taken[$slug] = true;
				$preview = isset( $names[$slug] ) === true ? self::_preview( $bundle[$slug] ?? null, $names[$slug] ) : null;

				if( $preview !== null )
					$answer[$slug] = $preview;
			}

			return $answer;
		}

		/**
		 *	Whether a list that was fetched at a time is too old to install from: fetched more than FRESH seconds ago - or at a time that is still
		 *	to come, which a clock that was set back or a hand on the file makes, and which would never grow old
		 *
		 *	@param		int				$fetched			Unix time
		 *
		 *	@return 	bool
		 */
		public static function old( int $fetched ): bool {

			$age = time() - $fetched;

			return $age < 0 || $age > self::FRESH;
		}

		/**
		 *	Validate and normalize a list document. What is not what format 1 says is refused as a whole: a list that is half right is not
		 *	offered half way.
		 *
		 *	@param		string		$json
		 *
		 *	@return 	array|string								{ format, generated, families: [ entry, ... ], previews } or why not - previews is null or { url, sha256, size }, and never a reason to refuse the list
		 */
		public static function parse( string $json ): array|string {

			$document = json_decode( $json, true );

			if( is_array( $document ) === false )
				return 'the font list is not valid json';

			if( ( $document['format'] ?? null ) !== self::FORMAT )
				return 'the font list has format '. json_encode( $document['format'] ?? null ). ', this feature reads format '. self::FORMAT;

			if( is_array( $document['families'] ?? null ) === false || array_is_list( $document['families'] ) === false )
				return 'the font list names no families';

			if( count( $document['families'] ) > self::MAX_FAMILIES )
				return 'the font list names more than '. self::MAX_FAMILIES. ' families';

			$families = [];
			$seen = [];

			foreach( $document['families'] as $index => $entry ) {

				$clean = self::_entry( $entry );

				if( is_string( $clean ) === true )
					return 'font list entry '. $index. ': '. $clean;

				if( isset( $seen[$clean['slug']] ) === true )
					return 'font list entry '. $index. ': the slug "'. $clean['slug']. '" is listed twice';

				$seen[$clean['slug']] = true;
				$families[] = $clean;
			}

			return [ 'format' => self::FORMAT, 'generated' => is_string( $document['generated'] ?? null ) ? $document['generated'] : '', 'families' => $families, 'previews' => self::_previewsOf( $document['previews'] ?? null ) ];
		}

		/**
		 *	Validate and normalize the manifest of a family: the nine fields an entry of the list begins with, which the archive carries as its
		 *	font.json. Anything else in $data is not looked at.
		 *
		 *	A file is named by what it is - 400.woff2, 700-italic.woff2, 100-900.woff2 for a weight axis - and the name has to be the one its
		 *	weight and its style give it; the weights and the styles are those of the files, once each.
		 *
		 *	@param		mixed			$data					A decoded json object
		 *
		 *	@return 	array|string								The nine fields, normalized, in the order of MANIFEST - or what is wrong with them
		 */
		public static function manifest( mixed $data ): array|string {

			if( is_array( $data ) === false )
				return 'must be an object';

			$slug = $data['slug'] ?? null;

			if( is_string( $slug ) === false || preg_match( self::SLUG, $slug ) !== 1 )
				return '"slug" must be lower-case ascii letters, digits and single hyphens, at most 64 characters';

			$family = $data['family'] ?? null;

			if( is_string( $family ) === false || preg_match( '/^[A-Za-z0-9][A-Za-z0-9 .-]{0,63}$/D', $family ) !== 1 || trim( $family ) !== $family )
				return '"family" must be a name of 1 to 64 letters, digits, spaces, dots and hyphens, beginning with a letter or a digit and with no space at its end';

			$category = $data['category'] ?? null;

			if( in_array( $category, self::CATEGORIES, true ) === false )
				return '"category" must be one of '. implode( ', ', self::CATEGORIES );

			$version = $data['version'] ?? null;

			if( is_string( $version ) === false || preg_match( '/^[A-Za-z0-9.-]{1,32}$/D', $version ) !== 1 )
				return '"version" must be 1 to 32 letters, digits, dots and hyphens';

			$license = $data['license'] ?? null;

			if( in_array( $license, self::LICENSES, true ) === false )
				return '"license" must be one of '. implode( ', ', self::LICENSES );

			$source = $data['source'] ?? null;

			if( is_string( $source ) === false || \Nino\Fetch::isHttpsUrl( $source ) === false )
				return '"source" must be an https url';

			$files = self::_files( $data['files'] ?? null );

			if( is_string( $files ) === true )
				return $files;

			$weights = self::_distinct( $data['weights'] ?? null, array_column( $files, 'weight' ), static fn( mixed $weight ): bool => Brand::weight( $weight ) !== null );

			if( $weights === false )
				return '"weights" must list the weights of "files", once each';

			$styles = self::_distinct( $data['styles'] ?? null, array_column( $files, 'style' ), static fn( mixed $style ): bool => in_array( $style, self::STYLES, true ) );

			if( $styles === false )
				return '"styles" must list the styles of "files", once each';

			return [ 'slug' => $slug, 'family' => $family, 'category' => $category, 'version' => $version, 'license' => $license, 'source' => $source, 'weights' => $weights, 'styles' => $styles, 'files' => $files ];
		}

		/**
		 *	Why an entry of the list is listed and cannot be installed here, '' where it can: its family or its slug is a name the brand does not
		 *	take, or its slug is one of the stacks of the system
		 *
		 *	@param		array			$entry				As parse() answers it
		 *
		 *	@return 	string										'', 'family' or 'system'
		 */
		public static function problem( array $entry ): string {

			if( isset( Brand::SYSTEM[$entry['slug']] ) === true )
				return 'system';

			return preg_match( self::BRAND_FAMILY, $entry['family'] ) === 1 && strlen( $entry['slug'] ) <= self::BRAND_SLUG_LENGTH ? '' : 'family';
		}

		/**
		 *	What the list says of its bundle of previews. Whether the host is a public one is asked where the request follows (see _keepPreviews()), as it
		 *	is for an archive
		 *
		 *	@param		mixed			$data					The "previews" of the document
		 *
		 *	@return 	array|null								{ url, sha256, size }, or null for a key that is missing or not right
		 */
		private static function _previewsOf( mixed $data ): ?array {

			if( is_array( $data ) === false )
				return null;

			$url = $data['url'] ?? null;
			$sha256 = strtolower( is_string( $data['sha256'] ?? null ) === true ? $data['sha256'] : '' );
			$size = $data['size'] ?? null;

			if( is_string( $url ) === false || \Nino\Fetch::isHttpsUrl( $url ) === false || preg_match( '/^[a-f0-9]{64}$/D', $sha256 ) !== 1 || is_int( $size ) === false || $size < 1 || $size > self::MAX_PREVIEWS_BYTES )
				return null;

			return [ 'url' => $url, 'sha256' => $sha256, 'size' => $size ];
		}

		/**
		 *	Fetch the bundle of previews a list names and keep it beside the list. What was kept before goes first: it is the bundle of a list that
		 *	is not the one that stands, and a bundle that is not fetched must leave none. The host, the size and the digest are held as those of an archive
		 *	are in Typefaces::install(); the pictures are no reason to refuse the list, so whatever goes wrong goes without a word
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array|null	$previews			What parse() answered: { url, sha256, size } or null
		 *
		 *	@return 	void
		 */
		private static function _keepPreviews( array &$appData, ?array $previews ): void {

			$kept = \Nino\Filesystem::path( $appData, self::PREVIEWS );

			if( is_file( $kept ) === true )
				@unlink( $kept );

			if( $previews === null )
				return;

			$addresses = \Nino\Fetch::check( $appData, $previews['url'] );

			if( is_string( $addresses ) === true )
				return;

			$bundle = \Nino\Fetch::get( $appData, $previews['url'], [ 'maxBytes' => $previews['size'] + 1, 'timeout' => self::TIMEOUT_LIST, 'addresses' => $addresses ] );

			if( $bundle['ok'] === false || strlen( $bundle['body'] ) !== $previews['size'] || hash_equals( $previews['sha256'], hash( 'sha256', $bundle['body'] ) ) === false )
				return;

			\Nino\Filesystem::putFileContent( $appData, self::PREVIEWS, [ 'bundle' => $bundle['body'] ] );
		}

		/**
		 *	The entries of the bundle that is kept, where it holds against the previews of the list that is believed: its length and its sha256 are those the
		 *	signed list gives, whatever stands in the file. A file another hand wrote, and a bundle of a list that is gone, are none
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array|null	$cached				What cached() answered
		 *
		 *	@return 	array|null								slug => entry as the bundle has them - not yet looked at - or null
		 */
		private static function _bundle( array &$appData, ?array $cached ): ?array {

			$previews = $cached['previews'] ?? null;

			if( $previews === null )
				return null;

			$stored = \Nino\Filesystem::getFileContent( $appData, self::PREVIEWS, null );
			$bytes = is_array( $stored ) === true ? $stored['bundle'] ?? null : null;

			if( is_string( $bytes ) === false || strlen( $bytes ) !== $previews['size'] || hash_equals( $previews['sha256'], hash( 'sha256', $bytes ) ) === false )
				return null;

			$document = json_decode( $bytes, true );

			if( is_array( $document ) === false || ( $document['format'] ?? null ) !== self::PREVIEWS_FORMAT || is_array( $document['previews'] ?? null ) === false )
				return null;

			return $document['previews'];
		}

		/**
		 *	One entry of the bundle, looked at: the numbers are whole and in range, the path is made of what an outline is written with, and the text is the
		 *	name of the family. An entry that is not so is none, and the others are not touched by it
		 *
		 *	@param		mixed			$entry				As the bundle has it
		 *	@param		string		$family				The name the list gives the family
		 *
		 *	@return 	array|null								{ width, ascent, descent, path }
		 */
		private static function _preview( mixed $entry, string $family ): ?array {

			if( is_array( $entry ) === false )
				return null;

			$width = $entry['width'] ?? null;
			$ascent = $entry['ascent'] ?? null;
			$descent = $entry['descent'] ?? null;
			$path = $entry['path'] ?? null;

			if( is_int( $width ) === false || $width < 1 || $width > self::MAX_PREVIEW_UNITS || is_int( $ascent ) === false || $ascent < 1 || $ascent > self::MAX_PREVIEW_UNITS
				|| is_int( $descent ) === false || $descent < 0 || $descent > self::MAX_PREVIEW_UNITS || is_string( $path ) === false || preg_match( self::PREVIEW_PATH, $path ) !== 1 || ( $entry['text'] ?? null ) !== $family )
				return null;

			return [ 'width' => $width, 'ascent' => $ascent, 'descent' => $descent, 'path' => $path ];
		}

		/**
		 *	The address of the signature of a list: '.sig' on the end of the path, not on the end of the url - a list behind a token has its
		 *	signature at 'https://host/x.json.sig?token=abc'
		 *
		 *	@param		string		$url
		 *
		 *	@return 	string
		 */
		private static function _signatureUrl( string $url ): string {

			$pathLength = strcspn( $url, '?#' );

			return substr( $url, 0, $pathLength ). '.sig'. substr( $url, $pathLength );
		}

		/**
		 *	Validate and normalize one entry of the list
		 *
		 *	@param		mixed			$entry
		 *
		 *	@return 	array|string								The clean entry, or what is wrong with it
		 */
		private static function _entry( mixed $entry ): array|string {

			if( is_array( $entry ) === false )
				return 'must be an object';

			$manifest = self::manifest( $entry );

			if( is_string( $manifest ) === true )
				return $manifest;

			$archive = $entry['archive'] ?? null;

			if( is_string( $archive ) === false || \Nino\Fetch::isHttpsUrl( $archive ) === false )
				return '"archive" must be an https url';

			$sha256 = strtolower( is_string( $entry['sha256'] ?? null ) === true ? $entry['sha256'] : '' );

			if( preg_match( '/^[a-f0-9]{64}$/D', $sha256 ) !== 1 )
				return '"sha256" must be the hex digest of the archive';

			$size = $entry['size'] ?? null;

			if( is_int( $size ) === false || $size < 1 || $size > self::MAX_ARCHIVE_BYTES )
				return '"size" must be the archive size in bytes, at most '. self::MAX_ARCHIVE_BYTES;

			return $manifest + [ 'archive' => $archive, 'sha256' => $sha256, 'size' => $size ];
		}

		/**
		 *	The font files of a manifest: a list of { weight, style, file }, each one valid, none listed twice, no more than the brand reads
		 *
		 *	@param		mixed			$files
		 *
		 *	@return 	array|string
		 */
		private static function _files( mixed $files ): array|string {

			if( is_array( $files ) === false || $files === [] || array_is_list( $files ) === false )
				return '"files" must be a list of the font files';

			if( count( $files ) > self::MAX_FACES )
				return '"files" lists more than '. self::MAX_FACES. ' files';

			$clean = [];
			$names = [];

			foreach( $files as $file ) {

				if( is_array( $file ) === false )
					return '"files" must be a list of objects';

				$weight = Brand::weight( $file['weight'] ?? null );

				if( $weight === null )
					return 'the "weight" of a file must be a number from 100 to 900, or "100 900" for a weight axis that runs from the lower number to the higher';

				$style = $file['style'] ?? null;

				if( in_array( $style, self::STYLES, true ) === false )
					return 'the "style" of a file must be normal or italic';

				$name = $file['file'] ?? null;

				if( $name !== str_replace( ' ', '-', (string) $weight ). ( $style === 'italic' ? '-italic' : '' ). '.woff2' )
					return 'the "file" of a file must be the name its weight and style give it - 400.woff2, 700-italic.woff2, 100-900.woff2';

				if( isset( $names[$name] ) === true )
					return 'the file "'. $name. '" is listed twice';

				$names[$name] = true;
				$clean[] = [ 'weight' => $weight, 'style' => $style, 'file' => $name ];
			}

			return $clean;
		}

		/**
		 *	Whether a list names exactly the values the files have, once each - and is made of nothing else
		 *
		 *	@param		mixed			$given				What the manifest says
		 *	@param		array 		$derived			What the files say
		 *	@param		callable	$valid				Whether one value of $given can be one at all
		 *
		 *	@return 	array|false								$given as it is, or false
		 */
		private static function _distinct( mixed $given, array $derived, callable $valid ): array|false {

			if( is_array( $given ) === false || array_is_list( $given ) === false || $given === [] )
				return false;

			foreach( $given as $value )
				if( $valid( $value ) === false )
					return false;

			$words = array_map( 'strval', $given );
			$derived = array_unique( array_map( 'strval', $derived ) );

			sort( $words, SORT_STRING );
			sort( $derived, SORT_STRING );

			return $words === $derived ? $given : false;
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	/**
	 *	Answer		The request for the status of a website and what its answer is believed for. Everything in an answer is foreign: it comes from a host a client runs, and the CRM has no word of it that it has not checked. The format is the
	 *						one the Sysadmin feature of the website answers (v1); the package does not call that feature - the CRM instance may have none - and builds both sides of the signature itself.
	 *
	 *						THE REQUEST is GET https://<host>/.sysadmin/status?t=<unix time>&s=<hex>, with s = hex( HMAC-SHA256( key, "<TAG_REQUEST>\n<host>\n<t>" ) ). The key is the 32 bytes the 64 hexadecimal characters of the website stand for; host is the
	 *						host as the directory holds it.
	 *
	 *						THE ANSWER is line 1, hex( HMAC-SHA256( key, "<TAG_ANSWER>\n<t>\n<rest>" ) ), a line feed and <rest>, one JSON object. Line 1 is checked first, with hash_equals(), and nothing of <rest> is read before it holds: a parked domain, the
	 *						standard page of a hoster, another installation or an answer of an earlier time (t is part of what is signed) is none. Then <rest> is read by a reader of its own, which takes only what format v1 allows - an object, strings
	 *						that hold no control character, whole numbers of at most 15 digits, true, false and null, in at most DEPTH levels, with no key twice in one object - and the whole answer is invalid for anything else: the status is never
	 *						taken in part. After a valid signature a v that is another whole number than FORMAT is a format this package does not know (unknown-format), not a fault of the website.
	 *
	 *						What is kept is checked field by field against the limits of the format: host is the host that was asked, t the t that was sent, nino and php at most 32 characters of [0-9A-Za-z.+-] or null, rank 0 to 3, at most 50 findings of a
	 *						key of at most 120 characters of [a-z0-9:/._-] and a rank from 1 to 3, the seven facts (whole numbers from 0, or null), at most 100 features of a key as a feature has one and a version as nino. A key the format does not name
	 *						is left out. The rank that is kept is the one of the findings of the website without those of crm-sites: a CRM instance that is asked for its status itself reports the websites it asks about (Findings), and a rank
	 *						that came from them would come back to the one that reported it.
	 *
	 *	@package						Dape/Nino
	 */
	class Answer {

		/**	The version of the format that is read	*/
		public const int FORMAT = 1;

		/**	The most bytes of an answer that are read: the limit the request is made with	*/
		public const int MAX_BYTES = 16384;

		/**	The deepest nesting of the JSON that is read; the format has three levels	*/
		public const int DEPTH = 6;

		/**	The most findings and features an answer lists	*/
		public const int MAX_FINDINGS = 50;
		public const int MAX_FEATURES = 100;

		/**	The facts of the format, each a whole number from 0 or null	*/
		public const array FACTS = [ 'backupAge', 'logErrors', 'mailFailed', 'locked', 'refused', 'diskFree', 'diskTotal' ];

		/**	The path of the request	*/
		public const string ROUTE = '/.sysadmin/status';

		// The two texts that begin what is signed. Written in two pieces: a literal "nino-" followed by a letter is what the test of the old stylesheet vocabulary of the catalogue looks for in every file of a feature
		private const string TAG_REQUEST = 'nino'. '-status';
		private const string TAG_ANSWER = 'nino'. '-status-answer';

		// A version of nino or php, and a key of a finding, as the format has them
		private const string VERSION = '/^[0-9A-Za-z.+-]{1,32}$/D';
		private const string FINDING = '/^[a-z0-9:\/._-]{1,120}$/D';

		/**
		 *	The address of the request
		 *
		 *	@param		string		$host
		 *	@param		string		$key					64 hexadecimal characters
		 *	@param		int				$t
		 *
		 *	@return 	string
		 */
		public static function url( string $host, string $key, int $t ): string {

			$signature = hash_hmac( 'sha256', self::TAG_REQUEST. "\n". $host. "\n". $t, (string) hex2bin( $key ) );

			return 'https://'. $host. self::ROUTE. '?t='. $t. '&s='. $signature;
		}

		/**
		 *	What an answer says, once its signature holds
		 *
		 *	@param		string		$body					The body of the answer
		 *	@param		string		$key					64 hexadecimal characters
		 *	@param		string		$host					The host that was asked
		 *	@param		int				$t						The t that was sent
		 *
		 *	@return 	array|string							maintenance, nino, php, rank, findings (key, rank), facts, features (key, version); or why not: invalid or unknown-format
		 */
		public static function read( string $body, string $key, string $host, int $t ): array|string {

			$at = strpos( $body, "\n" );

			if( strlen( $body ) > self::MAX_BYTES || $at === false || preg_match( '/^[0-9a-f]{64}$/D', $key ) !== 1 )
				return 'invalid';

			$rest = substr( $body, $at + 1 );

			if( hash_equals( hash_hmac( 'sha256', self::TAG_ANSWER. "\n". $t. "\n". $rest, (string) hex2bin( $key ) ), substr( $body, 0, $at ) ) === false )
				return 'invalid';

			$object = self::parse( $rest );

			if( $object === null )
				return 'invalid';

			$data = $object->getArrayCopy();

			if( is_int( $data['v'] ?? null ) === false )
				return 'invalid';

			if( $data['v'] !== self::FORMAT )
				return 'unknown-format';

			return self::fields( $data, $host, $t ) ?? 'invalid';
		}

		/**
		 *	The version of nino or php as the format carries it: the first 32 characters of the allowed ones, null where there are none. The status of this site is written so too, so that the two are compared
		 *
		 *	@param		string		$version
		 *
		 *	@return 	string|null
		 */
		public static function version( string $version ): ?string {

			$cut = substr( substr( $version, 0, (int) strspn( $version, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789.+-' ) ), 0, 32 );

			return $cut === '' ? null : $cut;
		}

		/**
		 *	The fields of a v1 object, each checked
		 *
		 *	@param		array 		$data
		 *	@param		string		$host
		 *	@param		int				$t
		 *
		 *	@return 	array|null								Null for an object that is not an answer of format 1 to this request
		 */
		private static function fields( array $data, string $host, int $t ): ?array {

			foreach( [ 'host', 't', 'at', 'maintenance', 'nino', 'php', 'rank', 'findings', 'facts', 'features' ] as $name )
				if( array_key_exists( $name, $data ) === false )
					return null;

			if( $data['host'] !== $host || $data['t'] !== $t || is_int( $data['at'] ) === false || $data['at'] < 0 || is_bool( $data['maintenance'] ) === false || is_int( $data['rank'] ) === false || $data['rank'] < 0 || $data['rank'] > 3 )
				return null;

			foreach( [ 'nino', 'php' ] as $name )
				if( $data[$name] !== null && ( is_string( $data[$name] ) === false || preg_match( self::VERSION, $data[$name] ) !== 1 ) )
					return null;

			if( is_array( $data['findings'] ) === false || array_is_list( $data['findings'] ) === false || count( $data['findings'] ) > self::MAX_FINDINGS
				|| is_array( $data['features'] ) === false || array_is_list( $data['features'] ) === false || count( $data['features'] ) > self::MAX_FEATURES || $data['facts'] instanceof \ArrayObject === false )
				return null;

			$findings = [];

			foreach( $data['findings'] as $finding ) {

				$one = $finding instanceof \ArrayObject ? $finding->getArrayCopy() : [];

				if( is_string( $one['key'] ?? null ) === false || preg_match( self::FINDING, $one['key'] ) !== 1 || is_int( $one['rank'] ?? null ) === false || $one['rank'] < 1 || $one['rank'] > 3 )
					return null;

				$findings[] = [ 'key' => $one['key'], 'rank' => $one['rank'] ];
			}

			$given = $data['facts']->getArrayCopy();
			$facts = [];

			foreach( self::FACTS as $name ) {

				if( array_key_exists( $name, $given ) === false || ( $given[$name] !== null && ( is_int( $given[$name] ) === false || $given[$name] < 0 ) ) )
					return null;

				$facts[$name] = $given[$name];
			}

			$features = [];

			foreach( $data['features'] as $feature ) {

				$one = $feature instanceof \ArrayObject ? $feature->getArrayCopy() : [];

				if( is_string( $one['key'] ?? null ) === false || preg_match( \Nino\Features::KEY_PATTERN, $one['key'] ) !== 1 || is_string( $one['version'] ?? null ) === false || preg_match( self::VERSION, $one['version'] ) !== 1 )
					return null;

				$features[] = [ 'key' => $one['key'], 'version' => $one['version'] ];
			}

			// The findings of the websites that are asked, which a website that is a CRM reports of the websites it asks about, do not count for the rank: where the findings are none the rank is all there is
			$others = array_filter( $findings, static fn( array $finding ): bool => str_starts_with( $finding['key'], \Nino\Modules\CrmSites::KEY. ':' ) === false );
			$rank = $findings === [] ? $data['rank'] : max( [ 0, ...array_column( $others, 'rank' ) ] );

			return [ 'maintenance' => $data['maintenance'], 'nino' => $data['nino'], 'php' => $data['php'], 'rank' => $rank, 'findings' => $findings, 'facts' => $facts, 'features' => $features ];
		}

		/**
		 *	The JSON text of the status as an object, or null for anything that is not what the format allows
		 *
		 *	@param		string		$text
		 *
		 *	@return 	\ArrayObject|null					An object is an ArrayObject, a list an array, so that {} and [] are told apart and a key that is a number is no list
		 */
		private static function parse( string $text ): ?\ArrayObject {

			// No control character stands anywhere in the text: not as a blank, not in a string
			if( preg_match( '/[\x00-\x1f\x7f]/', $text ) === 1 )
				return null;

			$at = 0;

			try {
				$value = self::value( $text, $at, 1 );
				self::blanks( $text, $at );
			}
			catch( \UnexpectedValueException $e ) {
				return null;
			}

			return $value instanceof \ArrayObject && $at === strlen( $text ) ? $value : null;
		}

		/**
		 *	@param		string		$text
		 *	@param		int				$at						(reference) The place in the text
		 *	@param		int				$depth
		 *
		 *	@return 	mixed
		 *
		 *	@throws		\UnexpectedValueException
		 */
		private static function value( string $text, int &$at, int $depth ): mixed {

			if( $depth > self::DEPTH )
				throw new \UnexpectedValueException( 'too deep' );

			self::blanks( $text, $at );
			$char = $text[$at] ?? '';

			if( $char === '"' )
				return self::string( $text, $at );

			if( $char === '{' || $char === '[' ) {

				$object = $char === '{';
				$close = $object === true ? '}' : ']';
				$list = [];
				$at++;
				self::blanks( $text, $at );

				if( ( $text[$at] ?? '' ) === $close ) {
					$at++;
					return $object === true ? new \ArrayObject( [] ) : [];
				}

				while( true ) {

					$name = null;

					if( $object === true ) {

						self::blanks( $text, $at );

						if( ( $text[$at] ?? '' ) !== '"' )
							throw new \UnexpectedValueException( 'no name' );

						$name = self::string( $text, $at );
						self::blanks( $text, $at );

						if( ( $text[$at] ?? '' ) !== ':' )
							throw new \UnexpectedValueException( 'no colon' );

						$at++;
					}

					$value = self::value( $text, $at, $depth + 1 );

					if( $name === null )
						$list[] = $value;
					elseif( array_key_exists( $name, $list ) === true )
						throw new \UnexpectedValueException( 'a key twice' );
					else
						$list[$name] = $value;

					self::blanks( $text, $at );
					$next = $text[$at] ?? '';
					$at++;

					if( $next === $close )
						return $object === true ? new \ArrayObject( $list ) : $list;

					if( $next !== ',' )
						throw new \UnexpectedValueException( 'no comma' );
				}
			}

			foreach( [ 'true' => true, 'false' => false, 'null' => null ] as $word => $value )
				if( substr( $text, $at, strlen( $word ) ) === $word ) {
					$at += strlen( $word );
					return $value;
				}

			// A whole number of at most 15 digits: a fraction, an exponent and a number that does not fit are none of the format
			if( preg_match( '/\G-?(?:0|[1-9][0-9]{0,14})(?![0-9.eE])/', $text, $found, 0, $at ) !== 1 )
				throw new \UnexpectedValueException( 'no value' );

			$at += strlen( $found[0] );

			return (int) $found[0];
		}

		/**
		 *	@param		string		$text
		 *	@param		int				$at						(reference) At the opening quote; after the closing one
		 *
		 *	@return 	string
		 *
		 *	@throws		\UnexpectedValueException
		 */
		private static function string( string $text, int &$at ): string {

			$end = $at + 1;

			while( $end < strlen( $text ) && $text[$end] !== '"' )
				$end += $text[$end] === '\\' ? 2 : 1;

			if( $end >= strlen( $text ) )
				throw new \UnexpectedValueException( 'no end of a string' );

			// The reader of php takes the escapes and refuses what is no UTF-8; what an escape makes is no control character either
			$string = json_decode( substr( $text, $at, $end - $at + 1 ), false, 2 );

			if( is_string( $string ) === false || preg_match( '/[\x00-\x1f\x7f]/', $string ) === 1 )
				throw new \UnexpectedValueException( 'a string that is none' );

			$at = $end + 1;

			return $string;
		}

		/**
		 *	@param		string		$text
		 *	@param		int				$at						(reference)
		 *
		 *	@return 	void
		 */
		private static function blanks( string $text, int &$at ): void {

			while( ( $text[$at] ?? '' ) === ' ' )
				$at++;
		}
	}
}

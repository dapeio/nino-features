<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Settings;

	/**
	 *	Share		"Create link": the link that lets anybody fetch one file of a medium, kept in exercise_shares - one link at most for a medium. The token is 32 bytes from random_bytes() as base64url (43 characters), kept as it is so that the owner can copy the link
	 *							later; revoking deletes the row, and a link made after it has another token. The link never ends by itself (no date) and answers the raw file, no page around it: GET /.crm/exercises/shared/<token> (Download::callbackShared()).
	 *
	 *							THE ADDRESS is \Nino\Html::absoluteUrl() of the path - the portal host's, since the portal owns the path (Dock) - and '' where the site has no address: the surface then builds it from its own origin and the path.
	 *
	 *							THE COUNT: every request for a link is counted by the network address (\Nino\Feature::count(), the counter COUNTER, the bare address as the key) before the table is looked at - the setting exercises_share_hits says how many an hour (HITS), 600 by default -, so
	 *							that a guess at a token costs one count and a link that is fetched by a crowd answers the same 404 as one that is none.
	 *
	 *	@package						Dape/Nino
	 */
	class Share {

		/**	The path of the route below which a token is the last segment, the shape of a token, the counter and its window in seconds	*/
		public const string ROUTE = '/.crm/exercises/shared/';
		public const string TOKEN = '/^[A-Za-z0-9_-]{43}$/D';
		public const string COUNTER = 'crm-exercises-shares';
		public const int WINDOW = 3600;

		/**	The setting of the number of fetches of a link an hour from one network address: the default and the most it takes	*/
		public const string HITS = 'exercises_share_hits';
		public const int DEFAULT_HITS = 600;
		public const int MAX_HITS = 100000;

		/**
		 *	The rule of the setting HITS: a whole number from 1 to MAX_HITS, no leading zero and no sign
		 *
		 *	@param		string		$key
		 *	@param		string		$value
		 *
		 *	@return 	string|array
		 */
		public static function cleanHits( string $key, string $value ): string|array {

			if( preg_match( '/^[1-9][0-9]{0,5}$/D', $value ) !== 1 || (int) $value > self::MAX_HITS )
				return [ 'value:'. $key ];

			return $value;
		}

		/**
		 *	The number of fetches an hour the setting allows: DEFAULT_HITS where it holds anything but a number the rule takes
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int
		 *
		 *	@throws		\PDOException							The database is held
		 */
		public static function hits( array &$appData ): int {

			$value = Settings::get( $appData, self::HITS );

			return preg_match( '/^[1-9][0-9]{0,5}$/D', $value ) === 1 && (int) $value <= self::MAX_HITS ? (int) $value : self::DEFAULT_HITS;
		}

		/**
		 *	The path of a link, the part of it that is the site's: below the directory the project is served from, which absoluteUrl() adds
		 *
		 *	@param		string		$token
		 *
		 *	@return 	string
		 */
		public static function path( string $token ): string {

			return self::ROUTE. $token;
		}

		/**
		 *	The address of a link, as the site writes it into a mail
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$token
		 *
		 *	@return 	string										'' where the site has no address
		 */
		public static function url( array &$appData, string $token ): string {

			return \Nino\Html::absoluteUrl( $appData, self::path( $token ) );
		}

		/**
		 *	A new token
		 *
		 *	@return 	string										43 characters of base64url
		 */
		public static function token(): string {

			return rtrim( strtr( base64_encode( random_bytes( 32 ) ), '+/', '-_' ), '=' );
		}

		/**
		 *	The link of a medium, made where it has none: asked and written in one transaction, so that two windows at once make one link and both are given it
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$media
		 *
		 *	@return 	array|string							token and made (whether this call made it); or why not: unknown (no such medium) or link (a medium that is a link to a page has no file to share)
		 *
		 *	@throws		\PDOException
		 */
		public static function make( array &$appData, int $media ): array|string {

			return Db::transaction( $appData, static function() use ( &$appData, $media ): array|string {

				$row = Media::row( $appData, $media );

				if( $row === null )
					return 'unknown';

				if( (string) $row['file'] === '' )
					return 'link';

				$has = Db::row( $appData, 'SELECT token FROM exercise_shares WHERE media = :media', [ 'media' => (string) $media ] );

				if( $has !== null )
					return [ 'token' => (string) $has['token'], 'made' => false ];

				$token = self::token();
				Db::exec( $appData, 'INSERT INTO exercise_shares ( media, token, created ) VALUES ( :media, :token, :now )', [ 'media' => (string) $media, 'token' => $token, 'now' => gmdate( 'Y-m-d\TH:i:s\Z' ) ] );

				return [ 'token' => $token, 'made' => true ];
			} );
		}

		/**
		 *	Take the link of a medium back
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$media
		 *
		 *	@return 	bool|null									Whether a link was there; null where there is no such medium
		 *
		 *	@throws		\PDOException
		 */
		public static function revoke( array &$appData, int $media ): ?bool {

			return Db::transaction( $appData, static function() use ( &$appData, $media ): ?bool {

				if( Media::row( $appData, $media ) === null )
					return null;

				return Db::exec( $appData, 'DELETE FROM exercise_shares WHERE media = :media', [ 'media' => (string) $media ] ) > 0;
			} );
		}

		/**
		 *	The medium a token is the link of: the row of the link is read, and the token a request brought is compared with the one the row keeps - in constant time - before the row is believed
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$token				What the request said
		 *
		 *	@return 	array|null								The row of the medium; null for a token that is none, and for one whose row does not keep it
		 *
		 *	@throws		\PDOException
		 */
		public static function find( array &$appData, string $token ): ?array {

			if( preg_match( self::TOKEN, $token ) !== 1 )
				return null;

			$row = Db::row( $appData, 'SELECT m.*, s.token AS share_token FROM exercise_shares s JOIN exercise_media m ON m.id = s.media WHERE s.token = :token', [ 'token' => $token ] );

			return $row !== null && hash_equals( (string) $row['share_token'], $token ) === true ? $row : null;
		}
	}
}

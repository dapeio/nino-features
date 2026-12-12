<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Media		What the package holds of the media of an exercise: the rows of exercise_media (a file of Files or a link) in the order the owner gave them, what a row says of its file, and the rules a label, a link and a file name have to meet.
	 *							A row names a file by the id Files gave it (file) or an address (url, for a link). The bytes are Files', in the folder of the library (Library::folder()); a row is written after the file is in and taken away before the file
	 *							goes (Api, Removal), so that a row never names a file that was never there and a file that no row names is a leftover the status counts and nothing deletes by itself.
	 *
	 *							THE KIND comes from the extension of the name of the file and from nothing else (kindOf()): the MIME type is Files' to check against the extension, and a file of the kind m4a comes as video/mp4.
	 *							A name that is none of the kinds is refused where the first chunk of the upload says it, and an image above Images::MAX_UPLOAD_BYTES likewise.
	 *
	 *							A LABEL is text of one line: no control or format character, at most LABEL characters, trimmed; a LINK is an address with the scheme https, a host, no user or password and no blank or backslash in it, at most URL
	 *							characters (parse_url()). Neither is ever read as markup or as a shortcode here: they are data, and the answers carry them as json.
	 *
	 *	@package						Dape/Nino
	 */
	class Media {

		/**	The kinds of a medium by the extensions of a file of that kind	*/
		public const array KINDS = [
			'image'	=> [ 'jpg', 'jpeg', 'png', 'gif', 'webp' ],
			'pdf'		=> [ 'pdf' ],
			'video'	=> [ 'mp4', 'm4v', 'mov', 'webm' ],
			'audio'	=> [ 'mp3', 'm4a', 'wav', 'flac', 'aiff', 'aif', 'ogg', 'opus', 'aac' ],
		];

		/**	The longest label and the longest address, in characters	*/
		public const int LABEL = 200;
		public const int URL = 500;

		/**	The shape of the id of a medium a post names	*/
		public const string ID = '/^[1-9][0-9]{0,9}$/D';

		/**
		 *	The kind of a file by its extension
		 *
		 *	@param		string		$ext					In lower case, as Files keeps it
		 *
		 *	@return 	string|null								image, pdf, video or audio; null for any other extension
		 */
		public static function kindOf( string $ext ): ?string {

			foreach( self::KINDS as $kind => $list )
				if( in_array( $ext, $list, true ) === true )
					return $kind;

			return null;
		}

		/**
		 *	A label as it is kept: trimmed. Refused where it is no text, is not UTF-8, has a control character, a line or paragraph separator or one of the characters that turn a text around, or is longer than LABEL characters
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	array											text and problem - '' for none, label (not a line of text) or long
		 */
		public static function label( mixed $value ): array {

			if( is_string( $value ) === false )
				return [ 'text' => '', 'problem' => 'label' ];

			$text = trim( $value );

			if( preg_match( '//u', $text ) !== 1 || preg_match( '/[\p{Cc}\p{Zl}\p{Zp}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', $text ) === 1 )
				return [ 'text' => '', 'problem' => 'label' ];

			return [ 'text' => $text, 'problem' => mb_strlen( $text, 'UTF-8' ) > self::LABEL ? 'long' : '' ];
		}

		/**
		 *	An address as it is kept: trimmed. It has the scheme https, a host and no user or password, nothing that parse_url() cannot read, no blank, control character or backslash in it, and at most URL characters
		 *
		 *	@param		mixed			$value
		 *
		 *	@return 	array											text and problem - '' for none, url (not an address of that kind) or long
		 */
		public static function url( mixed $value ): array {

			if( is_string( $value ) === false )
				return [ 'text' => '', 'problem' => 'url' ];

			$text = trim( $value );

			if( preg_match( '//u', $text ) !== 1 || preg_match( '/[\x00-\x20\x7f\\\\]|\p{Cc}|\p{Zl}|\p{Zp}/u', $text ) === 1 || preg_match( '~^https://~i', $text ) !== 1 )
				return [ 'text' => '', 'problem' => 'url' ];

			if( mb_strlen( $text, 'UTF-8' ) > self::URL )
				return [ 'text' => '', 'problem' => 'long' ];

			$parts = parse_url( $text );

			if( is_array( $parts ) === false || strtolower( (string) ( $parts['scheme'] ?? '' ) ) !== 'https' || ( $parts['host'] ?? '' ) === '' || isset( $parts['user'] ) === true || isset( $parts['pass'] ) === true )
				return [ 'text' => '', 'problem' => 'url' ];

			return [ 'text' => $text, 'problem' => '' ];
		}

		/**
		 *	One medium
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|null								The row; null for an id nobody has
		 *
		 *	@throws		\PDOException
		 */
		public static function row( array &$appData, int $id ): ?array {

			return Db::row( $appData, 'SELECT * FROM exercise_media WHERE id = :id', [ 'id' => (string) $id ] );
		}

		/**
		 *	One medium as the owner is told of it (shape()), with the token of its link where it has one
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$id
		 *
		 *	@return 	array|null								Null for an id nobody has
		 *
		 *	@throws		\PDOException
		 */
		public static function one( array &$appData, int $id ): ?array {

			$row = Db::row( $appData, 'SELECT m.*, s.token AS share_token, s.created AS share_created FROM exercise_media m LEFT JOIN exercise_shares s ON s.media = m.id WHERE m.id = :id', [ 'id' => (string) $id ] );

			return $row === null ? null : self::shape( $appData, $row );
		}

		/**
		 *	The media of an exercise in the order the owner gave them, each with the token of its link where it has one
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$exercise			The short name, as text
		 *
		 *	@return 	array											The rows
		 *
		 *	@throws		\PDOException
		 */
		public static function rows( array &$appData, string $exercise ): array {

			return Db::rows( $appData, 'SELECT m.*, s.token AS share_token, s.created AS share_created FROM exercise_media m LEFT JOIN exercise_shares s ON s.media = m.id WHERE m.exercise = :exercise ORDER BY m.position, m.id', [ 'exercise' => $exercise ] );
		}

		/**
		 *	What the owner is told of a medium: its row, what Files says of its file - the name, the size, the type - and its link. The state of a medium with a file is ok, gone (Files says the bytes were removed) or missing (Files does not
		 *	know the file, or its bytes are not on the server); the index of Files has to be readable, which the caller has asked
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$row					A row of rows()
		 *
		 *	@return 	array
		 */
		public static function shape( array &$appData, array $row ): array {

			$entry = (string) $row['file'] !== '' ? Files::file( $appData, (string) $row['file'] ) : null;
			$state = 'ok';

			if( (string) $row['file'] !== '' )
				$state = $entry === null ? 'missing' : ( isset( $entry['gone'] ) === true ? 'gone' : ( Files::path( $appData, (string) $row['file'] ) === null ? 'missing' : 'ok' ) );

			$token = is_string( $row['share_token'] ?? null ) === true ? $row['share_token'] : null;

			return [
				'id'			=> (int) $row['id'],
				'exercise'	=> (string) $row['exercise'],
				'kind'		=> (string) $row['kind'],
				'label'		=> (string) $row['label'],
				'url'			=> (string) $row['url'],
				'file'		=> (string) $row['file'],
				'name'		=> (string) ( $entry['name'] ?? '' ),
				'ext'			=> (string) ( $entry['ext'] ?? '' ),
				'size'		=> (int) ( $entry['size'] ?? 0 ),
				'mime'		=> (string) ( $entry['mime'] ?? '' ),
				'width'		=> (int) $row['width'],
				'height'	=> (int) $row['height'],
				'position'	=> (int) $row['position'],
				'created'	=> (string) $row['created'],
				'state'		=> $state,
				'share'		=> $token === null ? null : [ 'path' => Share::path( $token ), 'url' => Share::url( $appData, $token ), 'created' => (string) ( $row['share_created'] ?? '' ) ],
			];
		}

		/**
		 *	The list the owner sees: every medium of the exercise, shaped
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$exercise
		 *
		 *	@return 	array
		 *
		 *	@throws		\PDOException
		 */
		public static function listing( array &$appData, string $exercise ): array {

			return array_map( static function( array $row ) use ( &$appData ): array {
				return self::shape( $appData, $row );
			}, self::rows( $appData, $exercise ) );
		}

		/**
		 *	Make the positions of the media of an exercise 0, 1, 2 ... in the order they have, inside the transaction the caller holds
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$exercise
		 *
		 *	@return 	void
		 */
		public static function renumber( array &$appData, string $exercise ): void {

			foreach( Db::rows( $appData, 'SELECT id FROM exercise_media WHERE exercise = :exercise ORDER BY position, id', [ 'exercise' => $exercise ] ) as $position => $row )
				Db::exec( $appData, 'UPDATE exercise_media SET position = :position WHERE id = :id AND position <> :position', [ 'position' => $position, 'id' => (string) $row['id'] ] );
		}

		/**
		 *	Take the rows of the media of an exercise and their links away, in the transaction of the caller: nothing of Files is touched here
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$exercise
		 *
		 *	@return 	array											The ids of the files the rows named, as text
		 */
		public static function dropOf( array &$appData, string $exercise ): array {

			$files = [];

			foreach( Db::rows( $appData, 'SELECT id, file FROM exercise_media WHERE exercise = :exercise', [ 'exercise' => $exercise ] ) as $row ) {

				Db::exec( $appData, 'DELETE FROM exercise_shares WHERE media = :id', [ 'id' => (string) $row['id'] ] );
				Db::exec( $appData, 'DELETE FROM exercise_media WHERE id = :id', [ 'id' => (string) $row['id'] ] );

				if( (string) $row['file'] !== '' )
					$files[] = (string) $row['file'];
			}

			return $files;
		}

		/**
		 *	Whether the file of Files is one the library holds: it lies in a folder of the reserved group
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$entry				A file as Files has it
		 *
		 *	@return 	bool
		 */
		public static function inLibrary( array &$appData, array $entry ): bool {

			$folder = Store::folder( $appData, (string) ( $entry['folder'] ?? '' ) );

			return $folder !== null && $folder['group'] === Library::GROUP;
		}
	}
}

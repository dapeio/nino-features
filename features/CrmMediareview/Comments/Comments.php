<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Scope;

	/**
	 *	Comments		The comments on the audio and video files of the clients: a comment is a row of media_comments - the file it speaks of (an id of Files; the table has no key to the index of Files, which is a php file), who wrote it (the
	 *								owner, or a member by the id of its account), the second of the track it names or none, its text, whether the owner has dealt with it, when it was written and the page of the portal that showed the player - and an answer is a
	 *								comment whose parent is the comment it answers. There is ONE level: an answer to an answer is an answer to the comment that one answers, so the parent of a row is always a row that has none.
	 *
	 *								THE ORDERS that can meet. A comment is written inside ONE transaction (Db::transaction(), the write lock of the database) that asks, under the lock, whether the file is a file of a client at all - it lies in a folder whose
	 *								group is a group of a client that is there (Scope::fileOf(), Clients::ofGroup()) -, whether it is a medium with bytes where a member writes, whether the member still has the group of the folder (a folder that was moved
	 *								to another client's group between the question of the route and the insert), whether the version was approved meanwhile, and whether the parent is a comment of the same file. The deletion of a client and the test phase delete their rows in a transaction of their own
	 *								(Erase), so that of a comment and a deletion one comes first: either the comment is in the database when the deletion looks, and the deletion takes it, or the client is gone when the comment looks, and nothing is
	 *								written. A file that is deleted afterwards takes its comments with it (Hooks::callbackDeleted()); a comment whose parent is deleted at the same moment is refused ('parent') or goes with the parent, never left without it.
	 *								The row with the foreign key - the answer - is written after the row it names, in the same transaction that has read it.
	 *
	 *								A database that another process holds for longer than the connection waits is a \PDOException that goes on to the caller: the actions answer it with Api::run(), the route of the customer with a 503.
	 *
	 *	@package						Dape/Nino
	 */
	class Comments {

		/**	The shape of an id of a file and of a comment: 12 hex characters, as Files and Members have theirs	*/
		public const string ID = '/^[0-9a-f]{12}$/D';

		/**	The latest second a comment can name: 99:59:59 and nine tenths	*/
		public const float LAST = 359999.9;

		/**	The longest a comment may be in characters, as the setting has it: the default and the bounds of the setting	*/
		public const int DEFAULT_LENGTH = 2000;
		public const int MIN_LENGTH = 100;
		public const int MAX_LENGTH = 5000;

		/**	The time of a row, as the tables of the core write it	*/
		public const string TIME = 'Y-m-d\TH:i:s\Z';

		/**	The most places a statement with a list of ids gets: the library of SQLite takes some hundreds at the least	*/
		public const int CHUNK = 400;

		/**
		 *	A time typed by a person - or written by the script - as seconds: m:ss, h:mm:ss or a plain number, with a point or a comma before the decimals, round to one decimal. The seconds of a clock are below 60, and a time is at most
		 *	99:59:59 and nine tenths
		 *
		 *	@param		string		$input				eg. '1:05', '0:03.5', '75', '1:02:03'
		 *
		 *	@return 	float|null								null for nothing, and for anything that is no time
		 */
		public static function seconds( string $input ): ?float {

			$text = str_replace( ',', '.', trim( $input ) );

			if( preg_match( '/^(\d+):([0-5]\d):([0-5]\d)(\.\d+)?$/D', $text, $found ) === 1 )
				$value = (int) $found[1] * 3600 + (int) $found[2] * 60 + (int) $found[3] + (float) ( $found[4] ?? 0 );
			else if( preg_match( '/^(\d+):([0-5]?\d)(\.\d+)?$/D', $text, $found ) === 1 )
				$value = (int) $found[1] * 60 + (int) $found[2] + (float) ( $found[3] ?? 0 );
			else if( preg_match( '/^\d+(?:\.\d+)?$/D', $text ) === 1 )
				$value = (float) $text;
			else
				return null;

			return is_finite( $value ) === true && $value <= self::LAST ? round( $value, 1 ) : null;
		}

		/**
		 *	A time in the form a page shows it: m:ss, the minutes as many as there are and the decimals left out
		 *
		 *	@param		float			$seconds
		 *
		 *	@return 	string										eg. '1:05'
		 */
		public static function clock( float $seconds ): string {

			$whole = (int) floor( max( 0.0, $seconds ) );

			return intdiv( $whole, 60 ). ':'. sprintf( '%02d', $whole % 60 );
		}

		/**
		 *	A text a person wrote, as it is kept: valid UTF-8, the line breaks of every system as one, no control character but the line break and the tab, no blank space at its ends
		 *
		 *	@param		string		$raw
		 *
		 *	@return 	string
		 */
		public static function clean( string $raw ): string {

			$text = str_replace( [ "\r\n", "\r" ], "\n", mb_scrub( $raw, 'UTF-8' ) );

			return trim( (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/', '', $text ) );
		}

		/**
		 *	The longest comment, in characters, line breaks counted: the setting, and the default where the stored text is none that the rule of the setting takes
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	int
		 */
		public static function length( array &$appData ): int {

			$value = \Nino\Modules\Crm\Settings::get( $appData, \Nino\Modules\CrmMediareview::LENGTH );

			return preg_match( '/^[1-9][0-9]{0,4}$/D', $value ) === 1 && (int) $value >= self::MIN_LENGTH && (int) $value <= self::MAX_LENGTH ? (int) $value : self::DEFAULT_LENGTH;
		}

		/**
		 *	Whether a file takes no comment: a version that was approved (Approval) takes none, and the answer of a customer's post is then 409 with the code crm_mediareview_closed. The route of the customer asks it before anything is written, and
		 *	add() asks it a second time for a member inside the write lock, so that an approval and a comment meet in one of two orders: the comment is in the database when the approval is written, or the file is closed when the comment looks.
		 *	The owner answers on a closed file all the same: the conversation of the project goes on
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file					The id of the file
		 *
		 *	@return 	bool
		 *
		 *	@throws		\PDOException							The approvals cannot be read: nobody knows, and the caller writes nothing
		 */
		public static function closed( array &$appData, string $file ): bool {

			return Approval::approved( $appData, $file );
		}

		/**
		 *	The path of a page of the portal, as it is kept with a comment: one slash at the front, no scheme, no host, no anchor, no control character, no more than 300 characters; the query stays, because the page of a file needs it (the project and the file the portal names); '' for anything else
		 *
		 *	@param		string		$page
		 *
		 *	@return 	string
		 */
		public static function pathOf( string $page ): string {

			$path = (string) preg_replace( '/#.*$/Ds', '', $page );

			return strlen( $path ) <= 300 && \Nino\Http::isSitePath( $path ) === true && mb_check_encoding( $path, 'UTF-8' ) === true ? $path : '';
		}

		/**
		 *	Write a comment on a file, in one transaction (see the class). The file has to be a file of a client's folder and a medium (audio or video), a member's comment needs its bytes on the server and the group of the member to be the group of
		 *	the folder; the text is cleaned and has to be there and at most the setting length, the time is none or between 0 and 99:59:59 and nine tenths, and a parent has to be a comment of the same file - an answer to an answer is an answer to the
		 *	comment that one answers. Whether a MEMBER may see the file (Files::allowed()), and the rate, are the caller's to ask: the question needs the session
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file					The id of a file
		 *	@param		array 		$by						[ 'kind' => 'member', 'id' => the id of the account, 'group' => its group ] or [ 'kind' => 'owner' ]
		 *	@param		float|null	$at						The second in the track; null for none
		 *	@param		string		$text
		 *	@param		string		$parent				The comment this one answers; '' for none
		 *	@param		string		$page					The path of the page that showed the player; '' for none
		 *
		 *	@return 	array|string							The comment as of() has it, without the answers; or why not: 'file', 'by', 'empty', 'long', 'time', 'parent', 'closed' (a version that was approved takes no comment of a customer)
		 *
		 *	@throws		\PDOException							The database cannot be written
		 */
		public static function add( array &$appData, string $file, array $by, ?float $at, string $text, string $parent = '', string $page = '' ): array|string {

			$kind = $by['kind'] ?? null;
			$who = is_string( $by['id'] ?? null ) === true ? $by['id'] : '';
			$group = is_string( $by['group'] ?? null ) === true ? $by['group'] : '';

			if( ( $kind !== 'owner' && $kind !== 'member' ) || ( $kind === 'member' && ( preg_match( self::ID, $who ) !== 1 || $group === '' ) ) )
				return 'by';

			if( preg_match( self::ID, $file ) !== 1 )
				return 'file';

			$text = self::clean( $text );

			if( $text === '' )
				return 'empty';

			if( mb_strlen( $text, 'UTF-8' ) > self::length( $appData ) )
				return 'long';

			// A time that is not finite, below nothing or past the last second is no second of a track; a column of REAL has no check of its own
			if( $at !== null && ( is_finite( $at ) === false || $at < 0 || $at > self::LAST ) )
				return 'time';

			if( $parent !== '' && preg_match( self::ID, $parent ) !== 1 )
				return 'parent';

			$path = self::pathOf( $page );

			return Db::transaction( $appData, static function() use ( &$appData, $file, $kind, $who, $group, $at, $text, $parent, $path ): array|string {

				$found = Scope::fileOf( $appData, $file );

				if( $found === null || Access::medium( (string) $found[0]['mime'] ) === false )
					return 'file';

				// A version that was approved takes no comment of a customer: asked under the write lock that the approval is written under
				if( $kind === 'member' && self::closed( $appData, $file ) === true )
					return 'closed';

				// The member of the question is the member of the folder's group at this write: the folder may have been moved to another group between the question of the route and this write, and a file that lost its bytes takes no comment of a member
				if( $kind === 'member' && ( isset( $found[0]['gone'] ) === true || (string) $found[1]['group'] !== $group ) )
					return 'file';

				$root = '';

				if( $parent !== '' ) {

					$row = Db::row( $appData, 'SELECT id, parent FROM media_comments WHERE id = :id AND file = :file', [ 'id' => $parent, 'file' => $file ] );

					if( $row === null )
						return 'parent';

					// One level: the answer to an answer belongs to the comment that one answers
					$root = is_string( $row['parent'] ) === true ? $row['parent'] : (string) $row['id'];
				}

				do
					$id = bin2hex( random_bytes( 6 ) );
				while( Db::row( $appData, 'SELECT id FROM media_comments WHERE id = :id', [ 'id' => $id ] ) !== null );

				$created = gmdate( self::TIME );
				$at = $at === null ? null : round( $at, 1 );

				Db::exec( $appData, 'INSERT INTO media_comments ( id, file, parent, author, member_id, at, text, done, created, page ) VALUES ( :id, :file, :parent, :author, :member, :at, :text, 0, :created, :page )', [
					'id' => $id, 'file' => $file, 'parent' => $root === '' ? null : $root, 'author' => $kind, 'member' => $kind === 'member' ? $who : '', 'at' => $at, 'text' => $text, 'created' => $created, 'page' => $path,
				] );

				return [ 'id' => $id, 'file' => $file, 'parent' => $root, 'by' => [ 'kind' => $kind, 'id' => $kind === 'member' ? $who : '' ], 'at' => $at, 'text' => $text, 'done' => false, 'created' => $created, 'page' => $path ];
			} );
		}

		/**
		 *	One row of the table as a comment
		 *
		 *	@param		array 		$row
		 *
		 *	@return 	array											id, file, parent ('' for none), by (kind, id), at (float or null), text, done, created, page
		 */
		private static function shape( array $row ): array {

			return [
				'id'      => (string) $row['id'],
				'file'    => (string) $row['file'],
				'parent'  => is_string( $row['parent'] ) === true ? $row['parent'] : '',
				'by'      => [ 'kind' => (string) $row['author'], 'id' => (string) $row['member_id'] ],
				'at'      => $row['at'] === null ? null : round( (float) $row['at'], 1 ),
				'text'    => (string) $row['text'],
				'done'    => (int) $row['done'] === 1,
				'created' => (string) $row['created'],
				'page'    => (string) $row['page'],
			];
		}

		/**
		 *	The comments on a file in the order of the track: those with a time by that time, then those without one in the order they were written, each with its answers under it in the order they were written
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file					The id of a file
		 *
		 *	@return 	array											A list of comments as shape() has them, each with answers - a list of the same without answers
		 */
		public static function of( array &$appData, string $file ): array {

			$top = [];
			$answers = [];

			foreach( Db::rows( $appData, 'SELECT * FROM media_comments WHERE file = :file ORDER BY created, id', [ 'file' => $file ] ) as $row ) {

				$item = self::shape( $row );

				if( $item['parent'] === '' )
					$top[] = $item + [ 'answers' => [] ];
				else
					$answers[$item['parent']][] = $item;
			}

			// The rows come in the order they were written; a stable sort keeps comments of the same second in it
			usort( $top, static fn( array $a, array $b ): int => [ $a['at'] === null ? 1 : 0, $a['at'] ?? 0.0 ] <=> [ $b['at'] === null ? 1 : 0, $b['at'] ?? 0.0 ] );

			foreach( $top as $position => $item )
				$top[$position]['answers'] = $answers[$item['id']] ?? [];

			return $top;
		}

		/**
		 *	One comment of a file
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file
		 *	@param		string		$id
		 *
		 *	@return 	array|null								As shape() has it; null for an id of no comment of that file
		 */
		public static function get( array &$appData, string $file, string $id ): ?array {

			if( preg_match( self::ID, $id ) !== 1 )
				return null;

			$row = Db::row( $appData, 'SELECT * FROM media_comments WHERE id = :id AND file = :file', [ 'id' => $id, 'file' => $file ] );

			return $row === null ? null : self::shape( $row );
		}

		/**
		 *	Turn done around: a comment the owner has dealt with is reopened, an open one is done. One statement, so that two turns at once are two turns
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file
		 *	@param		string		$id
		 *
		 *	@return 	array|string							The comment as it is after the turn; or 'unknown'
		 */
		public static function toggle( array &$appData, string $file, string $id ): array|string {

			if( preg_match( self::ID, $id ) !== 1 )
				return 'unknown';

			return Db::transaction( $appData, static function() use ( &$appData, $file, $id ): array|string {

				if( Db::exec( $appData, 'UPDATE media_comments SET done = 1 - done WHERE id = :id AND file = :file', [ 'id' => $id, 'file' => $file ] ) !== 1 )
					return 'unknown';

				return self::get( $appData, $file, $id ) ?? 'unknown';
			} );
		}

		/**
		 *	Delete a comment and the answers to it
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file
		 *	@param		string		$id
		 *
		 *	@return 	array|string							The ids that are gone, the comment first; or 'unknown'
		 */
		public static function remove( array &$appData, string $file, string $id ): array|string {

			if( preg_match( self::ID, $id ) !== 1 )
				return 'unknown';

			return Db::transaction( $appData, static function() use ( &$appData, $file, $id ): array|string {

				if( self::get( $appData, $file, $id ) === null )
					return 'unknown';

				$gone = [ $id ];

				foreach( Db::rows( $appData, 'SELECT id FROM media_comments WHERE parent = :id AND file = :file ORDER BY created, id', [ 'id' => $id, 'file' => $file ] ) as $row )
					$gone[] = (string) $row['id'];

				// The answers first, then the comment: nothing is left that names a row that is gone, whether or not the database enforces the key
				Db::exec( $appData, 'DELETE FROM media_comments WHERE parent = :id AND file = :file', [ 'id' => $id, 'file' => $file ] );
				Db::exec( $appData, 'DELETE FROM media_comments WHERE id = :id AND file = :file', [ 'id' => $id, 'file' => $file ] );

				return $gone;
			} );
		}

		/**
		 *	Drop the comments on a file: the file is gone, and nothing can show them any more
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$file
		 *
		 *	@return 	int												How many rows went
		 */
		public static function purge( array &$appData, string $file ): int {

			if( preg_match( self::ID, $file ) !== 1 )
				return 0;

			return Db::exec( $appData, 'DELETE FROM media_comments WHERE file = :file', [ 'file' => $file ] );
		}

		/**
		 *	Take the account from the comments of a member that was deleted: the comments stay, as the conversation of the project, and say it was a member's
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$account			The id of the account
		 *
		 *	@return 	int												How many rows were changed
		 */
		public static function forget( array &$appData, string $account ): int {

			if( preg_match( self::ID, $account ) !== 1 )
				return 0;

			return Db::exec( $appData, 'UPDATE media_comments SET member_id = \'\' WHERE member_id = :id', [ 'id' => $account ] );
		}

		/**
		 *	How many comments files have and how many of them are open - a member's comment the owner has not marked as done -, read once for all of them
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$files				The ids of files
		 *
		 *	@return 	array											[ <id> => [ 'total' => ..., 'open' => ... ] ] - zeros for a file without comments, and for an id that is none
		 */
		public static function counts( array &$appData, array $files ): array {

			$counts = [];
			$ids = [];

			foreach( $files as $file )
				if( is_string( $file ) === true ) {
					$counts[$file] = [ 'total' => 0, 'open' => 0 ];

					if( preg_match( self::ID, $file ) === 1 )
						$ids[] = $file;
				}

			foreach( array_chunk( array_values( array_unique( $ids ) ), self::CHUNK ) as $chunk )
				foreach( Db::rows( $appData, 'SELECT file, COUNT(*) AS total, SUM( CASE WHEN author = \'member\' AND done = 0 THEN 1 ELSE 0 END ) AS open FROM media_comments WHERE file IN ( '. implode( ', ', array_fill( 0, count( $chunk ), '?' ) ). ' ) GROUP BY file', $chunk ) as $row )
					$counts[(string) $row['file']] = [ 'total' => (int) $row['total'], 'open' => (int) $row['open'] ];

			return $counts;
		}

		/**
		 *	The files that have open comments, each with how many: a member's comment the owner has not marked as done
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											file (the id) => count
		 */
		public static function open( array &$appData ): array {

			$open = [];

			foreach( Db::rows( $appData, 'SELECT file, COUNT(*) AS n FROM media_comments WHERE author = \'member\' AND done = 0 GROUP BY file' ) as $row )
				$open[(string) $row['file']] = (int) $row['n'];

			return $open;
		}
	}
}

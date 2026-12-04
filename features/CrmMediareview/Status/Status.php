<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\Files\Store;

	/**
	 *	Status		The line of the status of the CRM that is the comments' (mediareview-comments): every comment names a file Files has an entry of. A comment whose file is gone - an older backup of the database was restored, a file that Files
	 *								deleted while the hook that drops its comments could not write - is nobody's: nothing can show it, and no client's deletion would find it. The line says how many files they are on; the fix deletes them. Where the index of Files cannot be
	 *								read the line says index and the fix refuses: a file that is not found there is no file that is gone. A state is a read: nothing here writes.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**
		 *	Enter the line
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool											Whether the line was taken
		 */
		public static function register( array &$appData ): bool {

			return \Nino\Modules\Crm\Status::add( $appData, [ 'package' => \Nino\Modules\CrmMediareview::KEY, 'key' => 'mediareview-comments', 'rank' => 660, 'state' => [ self::class, 'comments' ], 'fix' => [ self::class, 'fixComments' ] ] );
		}

		/**
		 *	The comments of files Files does not have
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state ok, loose (with count: the files) or index (the index cannot be read, or Files is off: nothing is judged)
		 */
		public static function comments( array &$appData ): array {

			if( self::judged( $appData ) === false )
				return self::line( $appData, Scope::state( $appData ) === 'off' ? 'off' : 'index' ) + [ 'fixable' => false ];

			$loose = self::loose( $appData );

			return self::line( $appData, $loose === [] ? 'ok' : 'loose', [ 'count' => count( $loose ) ], [ (string) count( $loose ) ] ) + ( $loose === [] ? [ 'fixable' => false ] : [] );
		}

		/**
		 *	Delete the comments of the files Files does not have
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	true|string								true where they are deleted; else index (the index of Files cannot be read: nothing is deleted)
		 */
		public static function fixComments( array &$appData ): true|string {

			// The index is read inside the transaction, under the lock that Comments::add() takes too: a comment on a file that was added after the read cannot be written until the fix is done, and then it finds the file in the index
			return Db::transaction( $appData, static function() use ( &$appData ): true|string {

				if( self::judged( $appData ) === false )
					return 'index';

				foreach( array_chunk( self::loose( $appData ), Comments::CHUNK ) as $chunk )
					Db::exec( $appData, 'DELETE FROM media_comments WHERE file IN ( '. implode( ', ', array_fill( 0, count( $chunk ), '?' ) ). ' )', $chunk );

				return true;
			} );
		}

		/**
		 *	Whether the index of Files says anything about the files: it is read, or there is no file yet and no comment either. An index that is not there, cannot be read or belongs to Files that is off is no list of nothing, where comments are written
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	bool
		 */
		public static function judged( array &$appData ): bool {

			$state = Scope::state( $appData );

			if( $state === 'ok' )
				return true;

			return $state === 'none' && (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM media_comments' )['n'] ?? 1 ) === 0;
		}

		/**
		 *	The ids of the files that have comments and that the index of Files does not have
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											A list of ids
		 */
		private static function loose( array &$appData ): array {

			$files = Store::read( $appData )['files'];
			$loose = [];

			foreach( Db::rows( $appData, 'SELECT DISTINCT file FROM media_comments ORDER BY file' ) as $row )
				if( isset( $files[(string) $row['file']] ) === false )
					$loose[] = (string) $row['file'];

			return $loose;
		}

		/**
		 *	One line as the status draws it: the state, its label and its sentence in the language of the person who looks
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$state
		 *	@param		array 		$values				More values the screens may use
		 *	@param		array 		$params				The values of the sentence
		 *
		 *	@return 	array
		 */
		private static function line( array &$appData, string $state, array $values = [], array $params = [] ): array {

			$sentence = Texts::word( $appData, 'mediareview.detail-mediareview-comments-'. $state );

			return [ 'state' => $state, 'label' => Texts::word( $appData, 'mediareview.line-mediareview-comments' ), 'detail' => $params === [] ? $sentence : vsprintf( $sentence, $params ) ] + $values;
		}
	}
}

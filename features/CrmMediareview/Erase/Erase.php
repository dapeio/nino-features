<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Db;
	use Nino\Modules\Crm\Surface\Texts;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\Files\Store;

	/**
	 *	Erase		What the package holds of a client that goes with its deletion and with the test phase: the comments. The step of the deletion of a client (Erasure::add() of the core, key comments) counts the comments on the files in the
	 *							folders of the group of the client and the comments written by accounts of that group, and deletes them in the transaction of the database step, in which the client row goes last. It has no step after the commit:
	 *							the files go afterwards in CRM files, which fires the hook '/files/delete' for each, and that hook finds no comment of them left (Hooks). The step of the test phase deletes every comment, in its transaction.
	 *
	 *							The rows run in the write transaction of the core: they write only through the statement the core hands them and open no database of their own; they read the index of Files and the accounts of Members, which are
	 *							php files, and a file that cannot be read stops the step with an exception - the transaction goes back and nothing is deleted: "I cannot read it" is no "there is nothing". CRM files holds the client back while its
	 *							index cannot be read, so the deletion does not come to this step with an index that is not readable.
	 *
	 *							Concurrency. A comment that is written while the client is deleted comes before the commit of the deletion - then the rows of the step, which read the index and the database under the lock, find it and delete it - or after
	 *							it - then the client is gone, and the write finds no client for the group of the folder and refuses (Comments::add()). Every order is one of the two.
	 *
	 *	@package						Dape/Nino
	 */
	class Erase {

		/**	The key of the step of the deletion and of the test phase: the name of its count	*/
		public const string KEY = 'comments';

		/**
		 *	How many comments the client has: those on the files in the folders of its group, those of the accounts of its group, and the answers to them
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int												0 where Files or the accounts cannot be read: the preview only counts, and the step that deletes (rows()) is the one that refuses - it does not delete what it cannot find
		 */
		public static function count( array &$appData, array $client ): int {

			try {
				return count( self::found( $appData, $client ) );
			}
			catch( \RuntimeException $e ) {
				return 0;
			}
		}

		/**
		 *	The hook '/crm/client/holds': a client is held back while the accounts of the members cannot be read - the comments of its members could not be found, and nothing may be taken for nothing. The index of Files is the hold of CRM files
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$asked				id, number, emails and holds, to which an entry is added
		 *
		 *	@return 	void
		 */
		public static function callbackHolds( array &$appData, array &$asked ): void {

			if( is_array( $asked['holds'] ?? null ) === false || \Nino\Modules\Members::accountsRead( $appData ) !== null )
				return;

			$asked['holds'][] = [ 'key' => \Nino\Modules\CrmMediareview::KEY, 'label' => Texts::word( $appData, 'mediareview.hold-label' ), 'count' => 0, 'blocks' => true, 'why' => Texts::word( $appData, 'mediareview.hold-accounts' ) ];
		}

		/**
		 *	The comments of the client, inside the transaction of the database step: the client row goes after them
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	int												How many comments went
		 */
		public static function rows( array &$appData, callable $run, array $client ): int {

			$found = self::found( $appData, $client );
			$gone = 0;

			// The answers first, then the comments they answer: nothing is left that names a row that is gone, whether or not the database enforces the key
			foreach( [ true, false ] as $answers )
				foreach( array_chunk( array_keys( array_filter( $found, static fn( bool $answer ): bool => $answer === $answers ) ), Comments::CHUNK ) as $chunk )
					$gone += (int) $run( 'DELETE FROM media_comments WHERE id IN ( '. implode( ', ', array_fill( 0, count( $chunk ), '?' ) ). ' )', array_map( 'strval', $chunk ) );

			return $gone;
		}

		/**
		 *	The step of the test phase that has rows: every comment goes
		 *
		 *	@param		array 		&$appData
		 *	@param		callable	$run					A statement of the transaction
		 *
		 *	@return 	int												How many comments went
		 */
		public static function rowsAll( array &$appData, callable $run ): int {

			$count = (int) ( Db::row( $appData, 'SELECT COUNT(*) AS n FROM media_comments' )['n'] ?? 0 );
			$run( 'DELETE FROM media_comments WHERE parent IS NOT NULL' );
			$run( 'DELETE FROM media_comments' );

			return $count;
		}

		/**
		 *	The ids of the comments of a client, each with whether it is an answer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client				id, number and email
		 *
		 *	@return 	array											id => bool (an answer)
		 *
		 *	@throws		\RuntimeException					The index of Files or the file of the accounts cannot be read
		 */
		private static function found( array &$appData, array $client ): array {

			$group = is_string( $client['number'] ?? null ) === true ? Clients::group( $client['number'] ) : '';

			if( $group === '' )
				return [];

			// A client has no comment where Files cannot be asked what it has - and a step that cannot ask says so, and does not take it for nothing
			if( in_array( Scope::state( $appData ), [ 'unreadable', 'off' ], true ) === true )
				throw new \RuntimeException( 'the index of Files cannot be read' );

			$accounts = \Nino\Modules\Members::accountsRead( $appData );

			if( $accounts === null )
				throw new \RuntimeException( 'the accounts of the members cannot be read' );

			$folders = array_map( 'strval', array_column( Store::folders( $appData, $group ), 'id' ) );
			$files = [];

			foreach( Store::read( $appData )['files'] as $id => $file )
				if( in_array( (string) $file['folder'], $folders, true ) === true )
					$files[] = (string) $id;

			$members = array_column( array_filter( $accounts, static fn( array $account ): bool => $account['group'] === $group ), 'id' );
			$found = [];

			foreach( array_chunk( $files, Comments::CHUNK ) as $chunk )
				foreach( Db::rows( $appData, 'SELECT id, parent FROM media_comments WHERE file IN ( '. implode( ', ', array_fill( 0, count( $chunk ), '?' ) ). ' )', $chunk ) as $row )
					$found[(string) $row['id']] = is_string( $row['parent'] );

			foreach( array_chunk( array_map( 'strval', $members ), Comments::CHUNK ) as $chunk )
				foreach( Db::rows( $appData, 'SELECT id, parent FROM media_comments WHERE member_id IN ( '. implode( ', ', array_fill( 0, count( $chunk ), '?' ) ). ' )', $chunk ) as $row )
					$found[(string) $row['id']] = is_string( $row['parent'] );

			// The answers to a comment that goes, whoever wrote them: they cannot stand without it
			$open = array_keys( array_filter( $found, static fn( bool $answer ): bool => $answer === false ) );

			foreach( array_chunk( $open, Comments::CHUNK ) as $chunk )
				foreach( Db::rows( $appData, 'SELECT id FROM media_comments WHERE parent IN ( '. implode( ', ', array_fill( 0, count( $chunk ), '?' ) ). ' )', array_map( 'strval', $chunk ) ) as $row )
					$found[(string) $row['id']] = true;

			return $found;
		}
	}
}

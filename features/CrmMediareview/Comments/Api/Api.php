<?php
declare(strict_types=1);

namespace Nino\Modules\CrmMediareview\Comments {

	use Nino\Modules\Crm\Api as Endpoint;
	use Nino\Modules\Crm\Values;
	use Nino\Modules\CrmFiles\Access;
	use Nino\Modules\CrmFiles\Guard;
	use Nino\Modules\CrmFiles\Scope;
	use Nino\Modules\CrmMediareview\Approval;
	use Nino\Modules\CrmMediareview\Comments;
	use Nino\Modules\CrmMediareview\Notify;
	use Nino\Modules\Files;

	/**
	 *	Api		The four actions of the endpoint of the CRM that are the comments': crm-mediareview/comments (the comments on a file), answer, done and delete. Each is for the permission of the CRM and for no other - the owner works
	 *						in /crm, and no panel of the workbench is left to carry a permission of its own - and for FILES IN THE FOLDERS OF CLIENTS only: a file of the site's own folders, a file nobody has and a file that is no audio or video
	 *						file are the one answer, 404 crm_mediareview_unknown, so that no code says which of them it was. The first thing each asks is the guard of CRM files (the permission, and an index of Files that can be read: 503
	 *						crm_files_index, since an index that cannot be read is no list of nothing). The reads run through Api::run() with reads true, so that a held database is a 503 crm_busy; the writes say crm_busy_unsure.
	 *
	 *						WHAT THE OWNER WRITES: an answer to a comment - parent is required, the answer has no second of its own (a posted at is not read) and the member whose comment it answers is mailed only where notify is the boolean true
	 *						(a string, a number or none is no switch: nothing is sent). The owner writes no comment of its own on a file at a second: that stays the customers' to write, and the answer is the owner's word. Every text is
	 *						plain text: the answers carry it as it is, and the script that draws it sets it as text, never as markup.
	 *
	 *						The comments of a file carry the approval of that version (approval: the record as Approval::shape() has it, or null).
	 *
	 *						Codes: 400 crm_mediareview_empty, crm_mediareview_long (with the length), crm_mediareview_format (a field that is no text, notify that is no boolean); 404 crm_mediareview_unknown. An answer to a comment on a file whose bytes
	 *						were taken from the server is written all the same: the conversation of the project goes on.
	 *
	 *	@package						Dape/Nino
	 */
	class Api {

		/**
		 *	@return 	array											action => [ class, method ]
		 */
		public static function actions(): array {

			return [
				'crm-mediareview/comments' => [ self::class, 'apiComments' ],
				'crm-mediareview/answer'   => [ self::class, 'apiAnswer' ],
				'crm-mediareview/done'     => [ self::class, 'apiDone' ],
				'crm-mediareview/delete'   => [ self::class, 'apiDelete' ],
			];
		}

		/**
		 *	The comments on a file: file (an id)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiComments( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Guard::run( $request, static function() use ( &$appData, &$request ): void {

				$found = self::fileOf( $appData, $request, Values::posted() );

				if( $found === null )
					return;

				$entry = $found[0];
				$labels = [];

				// The name of the one who wrote it: the owner has none, and an account that was deleted has none - the page says the word for a former member
				$label = static function( array $by ) use ( &$appData, &$labels ): string {

					if( $by['kind'] !== 'member' || $by['id'] === '' )
						return '';

					if( isset( $labels[$by['id']] ) === false ) {
						$account = \Nino\Modules\Members::account( $appData, $by['id'] );
						$labels[$by['id']] = $account === null ? '' : ( $account['name'] !== '' ? $account['name'] : $account['email'] );
					}

					return $labels[$by['id']];
				};

				$comments = array_map( static function( array $comment ) use ( $label ): array {

					$comment['by']['label'] = $label( $comment['by'] );
					$comment['answers'] = array_map( static function( array $answer ) use ( $label ): array {
						$answer['by']['label'] = $label( $answer['by'] );

						return $answer;
					}, $comment['answers'] );

					return $comment;
				}, Comments::of( $appData, (string) $entry['id'] ) );

				\Nino\Http::ok( $request, [
					'file'     => [
						'id'       => (string) $entry['id'],
						'name'     => (string) $entry['name'],
						'kind'     => str_starts_with( (string) $entry['mime'], 'video/' ) === true ? 'video' : 'audio',
						'url'      => Files::url( $appData, (string) $entry['id'] ),
						'playable' => isset( $entry['gone'] ) === false && Files::path( $appData, (string) $entry['id'] ) !== null,
						'gone'     => (string) ( $entry['gone'] ?? '' ),
					],
					'comments' => $comments,
					// The approval of this version, if the customer gave one: the thread of a closed file says so
					'approval' => Approval::ofFiles( $appData, [ (string) $entry['id'] ] )[(string) $entry['id']] ?? null,
					'length'   => Comments::length( $appData ),
					'notify'   => \Nino\Modules\CrmMediareview::flag( $appData, \Nino\Modules\CrmMediareview::NOTIFY_MEMBERS ),
				] );
			} );
		}

		/**
		 *	The owner's answer to a comment: file, parent (the comment answered), text and notify (a boolean: true mails the member whose comment it is)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiAnswer( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();

				// Only the boolean true is a yes: a text, a number or nothing sends nothing
				if( ( array_key_exists( 'notify', $data ) === true && is_bool( $data['notify'] ) === false ) || is_string( $data['text'] ?? null ) === false ) {
					\Nino\Http::fail( $request, 400, 'the text is missing, or notify is not true or false', 'crm_mediareview_format', [], is_string( $data['text'] ?? null ) === false ? 'text' : 'notify' );

					return;
				}

				$found = self::fileOf( $appData, $request, $data );

				if( $found === null )
					return;

				$parent = Values::string( $data, 'parent' );
				$answered = $parent === '' ? null : Comments::get( $appData, (string) $found[0]['id'], $parent );

				// No parent would be a comment of the owner's own on the file at a second, which the owner does not write: the answer needs a comment to answer
				if( $answered === null ) {
					self::unknown( $request, 'parent' );

					return;
				}

				$made = Comments::add( $appData, (string) $found[0]['id'], [ 'kind' => 'owner' ], null, $data['text'], $parent );

				if( is_string( $made ) === true ) {
					self::refuse( $appData, $request, $made );

					return;
				}

				$mailed = ( $data['notify'] ?? false ) === true ? Notify::answer( $appData, $found[0], $made, $answered ) : 0;

				Endpoint::made( $appData, 'Answered comment '. $made['parent']. ' on file '. $made['file']. ' with comment '. $made['id'] );
				\Nino\Http::ok( $request, [ 'comment' => $made, 'mailed' => is_int( $mailed ) === true ? $mailed : 0 ] );
			} );
		}

		/**
		 *	Turn done around: file and id of a comment
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDone( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = self::fileOf( $appData, $request, $data );

				if( $found === null )
					return;

				$comment = Comments::toggle( $appData, (string) $found[0]['id'], Values::string( $data, 'id' ) );

				if( is_string( $comment ) === true ) {
					self::unknown( $request, 'id' );

					return;
				}

				Endpoint::made( $appData, 'Marked comment '. $comment['id']. ' on file '. $comment['file']. ( $comment['done'] === true ? ' as done' : ' as open' ) );
				\Nino\Http::ok( $request, [ 'comment' => [ 'id' => $comment['id'], 'done' => $comment['done'] ] ] );
			} );
		}

		/**
		 *	Delete a comment and the answers to it: file and id
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function apiDelete( array &$appData, array &$request ): void {

			if( Guard::reading( $appData, $request ) === false )
				return;

			Endpoint::run( $request, static function() use ( &$appData, &$request ): void {

				$data = Values::posted();
				$found = self::fileOf( $appData, $request, $data );

				if( $found === null )
					return;

				$gone = Comments::remove( $appData, (string) $found[0]['id'], Values::string( $data, 'id' ) );

				if( is_string( $gone ) === true ) {
					self::unknown( $request, 'id' );

					return;
				}

				Endpoint::made( $appData, 'Deleted comment '. $gone[0]. ' on file '. $found[0]['id']. ' with '. ( count( $gone ) - 1 ). ' answers' );
				\Nino\Http::ok( $request, [ 'deleted' => count( $gone ) ] );
			} );
		}

		/**
		 *	The file an action names: a medium in a folder of a client. A file nobody has, one of the site's folders and one that is no audio or video file are the same answer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		array 		$data
		 *
		 *	@return 	array|null								[ file, folder, client ]; null once the 404 is written
		 */
		private static function fileOf( array &$appData, array &$request, array $data ): ?array {

			$found = Scope::fileOf( $appData, Values::string( $data, 'file' ) );

			if( $found === null || Access::medium( (string) $found[0]['mime'] ) === false ) {
				self::unknown( $request, 'file' );

				return null;
			}

			return $found;
		}

		/**
		 *	The 404 of a file or a comment that is none
		 *
		 *	@param		array 		&$request
		 *	@param		string		$field
		 *
		 *	@return 	void
		 */
		private static function unknown( array &$request, string $field ): void {

			\Nino\Http::fail( $request, 404, 'there is no such audio or video file or comment among those of the clients', 'crm_mediareview_unknown', [], $field );
		}

		/**
		 *	The answer to a comment that Comments::add() refused
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		string		$why
		 *
		 *	@return 	void
		 */
		private static function refuse( array &$appData, array &$request, string $why ): void {

			match( $why ) {
				'empty'  => \Nino\Http::fail( $request, 400, 'the text is empty', 'crm_mediareview_empty', [], 'text' ),
				'long'   => \Nino\Http::fail( $request, 400, 'the text is too long', 'crm_mediareview_long', [ Comments::length( $appData ) ], 'text' ),
				default  => self::unknown( $request, $why === 'parent' ? 'parent' : 'file' ),
			};
		}
	}
}

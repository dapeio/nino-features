<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Nino\Modules\Media\Admin	The /_admin panel of the Media feature
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Media {

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Media\Admin				The folders a project has and the files in them: a folder
	 *										is made, renamed, ordered and deleted; a file is
	 *										uploaded - one in a request, never in parts -, replaced,
	 *										renamed, given a title in each language, moved,
	 *										ordered and deleted. The screen is the script of the
	 *										panel; this class is what it calls.
	 *
	 *										\Nino\Modules\Media (Media.php beside this) owns the
	 *										shape of the index, the table of the types and the
	 *										answer at the address; this reads and writes through
	 *										that class, so what the panel stores is what the
	 *										address answers. A refusal a person can cause answers
	 *										with a code, and the script says it in the interface
	 *										language with the sentence the panel's text has for it.
	 *
	 *										Every action is guarded with the permission of the
	 *										panel, and the token is the workbench's own. The line
	 *										of the activity log of a deed is written by the shell
	 *										from log() below: one line for each, and none of
	 *										these calls \Nino\Activity itself.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		public const string MANAGE_PERM = '/_admin/media/manage';

		public static function actions(): array {
			return [
				'media/list'					=> [ self::class, 'apiList' ],
				'media/limits'				=> [ self::class, 'apiLimits' ],
				'media/folder-save'		=> [ self::class, 'apiFolderSave' ],
				'media/folder-delete'	=> [ self::class, 'apiFolderDelete' ],
				'media/folder-reorder'=> [ self::class, 'apiFolderReorder' ],
				'media/upload'				=> [ self::class, 'apiUpload' ],
				'media/replace'				=> [ self::class, 'apiReplace' ],
				'media/file-rename'		=> [ self::class, 'apiFileRename' ],
				'media/file-title'		=> [ self::class, 'apiFileTitle' ],
				'media/file-move'			=> [ self::class, 'apiFileMove' ],
				'media/file-reorder'	=> [ self::class, 'apiFileReorder' ],
				'media/file-delete'		=> [ self::class, 'apiFileDelete' ],
			];
		}

		// No group is named here: a panel a feature brought always lands in
		// the rail's own "features" group (see \Nino\Admin\Panels)
		public static function nav(): array {
			return [ 'media', '/_admin/nav/media', 56 ];
		}

		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-folder-icon lucide-folder"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>';
		}

		public static function perm(): string {
			return self::MANAGE_PERM;
		}

		public static function panes(): array {
			return [ 'media-list', 'media-folder' ];
		}

		public static function assets(): array {
			return [
				\Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ),
			];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		public static function summary( array &$appData ): array {

			$files = 0;
			foreach( \Nino\Modules\Media::folders( $appData ) as $folder )
				$files += count( $folder['files'] );

			return [ 'value' => $files, 'label' => '/_admin/media/label/files' ];
		}

		/**
		 *	The line of the activity log for one deed, or '' for a read. It names the key of a folder and the id of a file - read back
		 *	through their patterns, so that what a request typed never gets into the log - and no name, no title and no path
		 *
		 *	@param		string		$action
		 *	@param		array 		$data					What the request posted
		 *
		 *	@return 	string
		 */
		public static function log( string $action, array $data ): string {

			$key	= self::_key( $data['folder'] ?? null );
			$id		= self::_id( $data['id'] ?? null );

			return match( $action ) {
				'media/folder-save'		=> 'Save media folder "'. $key. '"',
				'media/folder-delete'	=> 'Delete media folder "'. $key. '" and its files',
				'media/folder-reorder'=> 'Reorder the media folders',
				'media/upload'				=> 'Upload a file to media folder "'. $key. '"',
				'media/replace'				=> 'Replace media file "'. $id. '"',
				'media/file-rename'		=> 'Rename media file "'. $id. '"',
				'media/file-title'		=> 'Change the title of media file "'. $id. '"',
				'media/file-move'			=> 'Move media file "'. $id. '" to folder "'. $key. '"',
				'media/file-reorder'	=> 'Reorder the files of media folder "'. $key. '"',
				'media/file-delete'		=> 'Delete media file "'. $id. '"',
				default								=> '',
			};
		}

		/**
		 *	Every folder with its files, the address of each file, and what the screen needs to edit them: the limits (see _limits())
		 *	and the native language
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			\Nino\Http::ok( $request, self::_state( $appData ) + [
				'limits'	=> self::_limits( $appData ),
				'native'	=> \Nino\Locales::getNativeLocale( $appData ),
			] );
		}

		/**
		 *	The limits an upload is held to, for the screen to say before a file is chosen: the real size of the largest file (the
		 *	smaller of the setting and what php takes in one request), the types that are allowed, the room that is left and whether the
		 *	server can look at the bytes of a file at all
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiLimits( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			\Nino\Http::ok( $request, self::_limits( $appData ) );
		}

		/**
		 *	Create one folder or rename it. The key is what a folder is called in a component and never changes; a request that says it
		 *	is new is a creation, and a key that is taken is refused rather than renamed. A key longer than MAX_KEY is refused, and so
		 *	is a new folder past MAX_FOLDERS: only a new folder is held to them. What depends on the folders there are is decided
		 *	under the lock of the index, where it is read afresh
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFolderSave( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$data		= \Nino\Admin\Admin::postData();
			$key		= self::_key( $data['folder'] ?? null );
			// mb_strcut, not substr: the cap is in bytes, and a cut through the middle of a multibyte character leaves a sequence that is
			// not utf-8 - which json_encode() answers with false, so the whole answer of the panel came back empty
			$name		= mb_strcut( trim( \Nino\Admin\Admin::postString( $data, 'name' ) ), 0, \Nino\Modules\Media::MAX_NAME, 'UTF-8' );
			$isNew	= ( $data['isNew'] ?? false ) === true;

			if( $key === '' ) {
				\Nino\Http::fail( $request, 400, 'a folder key is a slug: lower case, starting with a letter', 'media_key' );
				return;
			}

			$refusal = null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $key, $name, $isNew, &$refusal ): ?array {

				$index = self::_indexOf( $folders, $key );

				if( $index === null && count( $folders ) >= \Nino\Modules\Media::MAX_FOLDERS ) {
					$refusal = [ 400, 'there are '. \Nino\Modules\Media::MAX_FOLDERS. ' folders already, which is the most', 'media_folders_full', [ \Nino\Modules\Media::MAX_FOLDERS ] ];
					return null;
				}

				if( $index === null && strlen( $key ) > \Nino\Modules\Media::MAX_KEY ) {
					$refusal = [ 400, 'the key of a new folder has at most '. \Nino\Modules\Media::MAX_KEY. ' characters', 'media_long', [ \Nino\Modules\Media::MAX_KEY ] ];
					return null;
				}

				if( $index !== null && $isNew === true ) {
					$refusal = [ 400, 'there is a folder with this key already', 'media_taken' ];
					return null;
				}

				if( $index === null )
					$folders[] = [ 'key' => $key, 'name' => $name !== '' ? $name : $key, 'files' => [] ];
				else
					$folders[$index]['name'] = $name !== '' ? $name : $folders[$index]['name'];

				return $folders;
			} );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	Delete one folder and every file in it: nothing else points at them, and a file left behind is a file nobody can reach from
		 *	the workbench any more. The bytes go after the index is written, never before: a file removed for an index that then failed to
		 *	save is an address that answers nothing
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFolderDelete( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$key		= self::_key( \Nino\Admin\Admin::postData()['folder'] ?? null );
			$gone		= null;
			$refusal	= null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $key, &$gone, &$refusal ): ?array {

				$kept = [];

				foreach( $folders as $folder )
					$folder['key'] === $key ? $gone = $folder : $kept[] = $folder;

				if( $gone === null ) {
					$refusal = [ 400, 'there is no folder with this key', 'media_folder' ];
					return null;
				}

				return $kept;
			} );

			if( $refusal === null && $written === true )
				foreach( $gone['files'] as $file )
					\Nino\Modules\Media::forget( $appData, $file );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	The order of the folders, posted whole as a list of keys. A key the project does not have is the whole request refused: a
		 *	partial order would silently drop whatever the browser and the disk disagreed about
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFolderReorder( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$posted		= (array) ( \Nino\Admin\Admin::postData()['order'] ?? [] );
			$refusal	= null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $posted, &$refusal ): ?array {

				$byKey	= array_column( $folders, null, 'key' );
				$order	= [];

				foreach( $posted as $key ) {

					$key = self::_key( $key );

					if( $key === '' || isset( $byKey[$key] ) === false ) {
						$refusal = [ 400, 'there is no folder with this key', 'media_folder' ];
						return null;
					}

					$order[] = $byKey[$key];
					unset( $byKey[$key] );
				}

				if( $byKey !== [] ) {
					$refusal = [ 400, 'the order did not name every folder', 'media_folder_order' ];
					return null;
				}

				return $order;
			} );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	Add one uploaded file to a folder. The checks run in this order and the first that fails answers (see _receive()): the
		 *	right and the token, which the shell and guardPerm() hold, that the file is an upload php made, its extension against the
		 *	table and the setting, its size against the setting and against what php takes, its bytes against the extension, and the
		 *	quota under the lock of the index. The folder - that there is one, and room in it - is asked before the file is looked at.
		 *
		 *	The bytes are put in place under their id first and the index written after; where the index is refused or cannot be
		 *	written, the bytes are removed, so that nothing is left on the disk that no folder holds
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiUpload( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$key		= self::_key( \Nino\Admin\Admin::postData()['folder'] ?? null );
			$folders	= \Nino\Modules\Media::folders( $appData );
			$index		= $key === '' ? null : self::_indexOf( $folders, $key );

			if( $index === null ) {
				\Nino\Http::fail( $request, 400, 'there is no folder with this key', 'media_folder' );
				return;
			}

			// Before anything is read: a full folder takes no more, whatever the file is
			if( count( $folders[$index]['files'] ) >= \Nino\Modules\Media::MAX_FILES ) {
				\Nino\Http::fail( $request, 400, 'the folder holds '. \Nino\Modules\Media::MAX_FILES. ' files already, which is the most', 'media_files_full', [ \Nino\Modules\Media::MAX_FILES ] );
				return;
			}

			$received = self::_receive( $appData, null );

			if( isset( $received['refusal'] ) === true ) {
				\Nino\Http::fail( $request, ...$received['refusal'] );
				return;
			}

			$id		= self::_newId( $appData, $received['ext'] );
			$stamp	= gmdate( \Nino\Modules\Media::TIME );
			$file	= [
				'id'			=> $id,
				'name'		=> $received['name'],
				'title'		=> '',
				'ext'			=> $received['ext'],
				'mime'		=> $received['mime'],
				'kind'		=> \Nino\Modules\Media::kind( $received['ext'] ),
				'size'		=> $received['size'],
				'sha256'	=> $received['sha256'],
				'rev'			=> '',
				'created'	=> $stamp,
				'modified'=> $stamp,
			];

			if( self::_place( $appData, $received['tmp'], $file ) === false ) {
				\Nino\Http::fail( $request, 500, 'the file could not be written', 'media_write' );
				return;
			}

			$refusal	= null;
			$quota		= \Nino\Modules\Media::quotaBytes( $appData );

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $key, $file, $quota, &$refusal ): ?array {

				$index = self::_indexOf( $folders, $key );

				if( $index === null ) {
					$refusal = [ 400, 'there is no folder with this key', 'media_folder' ];
					return null;
				}

				// Held a second time under the lock: two uploads at the same moment are two requests one after the other
				if( count( $folders[$index]['files'] ) >= \Nino\Modules\Media::MAX_FILES ) {
					$refusal = [ 400, 'the folder holds '. \Nino\Modules\Media::MAX_FILES. ' files already, which is the most', 'media_files_full', [ \Nino\Modules\Media::MAX_FILES ] ];
					return null;
				}

				if( self::_named( $folders[$index], $file['name'], '' ) === true ) {
					$refusal = [ 400, 'there is a file with this name in the folder already', 'media_name_taken' ];
					return null;
				}

				// The quota is asked here and not before the lock: what the files take is read from the index as it stands at that point, so
				// that two uploads that each fit alone cannot both be let in
				if( \Nino\Modules\Media::used( $folders ) + $file['size'] > $quota ) {
					$refusal = [ 400, 'the files would take up more than the quota of '. \Nino\Modules\Media::formatBytes( $quota ), 'media_quota', [ \Nino\Modules\Media::formatBytes( $quota ) ] ];
					return null;
				}

				$folders[$index]['files'][] = $file;

				return $folders;
			} );

			if( $refusal !== null || $written === false ) {

				// The bytes are on the disk already and nothing points at them, so they are removed rather than sit there unreachable
				\Nino\Modules\Media::forget( $appData, $file );
			}

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	Give a file other bytes and keep everything else: the id, the extension, the name and so the address. The new bytes are put
		 *	beside the old ones (under a revision of their own, see \Nino\Modules\Media::bytes()), the index is written, and only then
		 *	the old bytes go. A file of another extension is refused: that is another file. The quota is asked under the lock of the
		 *	index with the size of the old bytes taken off
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiReplace( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$id		= self::_id( \Nino\Admin\Admin::postData()['id'] ?? null );
			$old	= $id === '' ? null : \Nino\Modules\Media::file( $appData, $id );

			if( $old === null ) {
				\Nino\Http::fail( $request, 400, 'there is no file with this id', 'media_file' );
				return;
			}

			$received = self::_receive( $appData, $old['ext'] );

			if( isset( $received['refusal'] ) === true ) {
				\Nino\Http::fail( $request, ...$received['refusal'] );
				return;
			}

			$revision = bin2hex( random_bytes( 4 ) );
			$new			= [ 'mime' => $received['mime'], 'size' => $received['size'], 'sha256' => $received['sha256'], 'rev' => $revision, 'modified' => gmdate( \Nino\Modules\Media::TIME ) ] + $old;

			if( self::_place( $appData, $received['tmp'], $new ) === false ) {
				\Nino\Http::fail( $request, 500, 'the file could not be written', 'media_write' );
				return;
			}

			$refusal	= null;
			$gone			= null;
			$quota		= \Nino\Modules\Media::quotaBytes( $appData );

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $id, $new, $quota, &$refusal, &$gone ): ?array {

				$at = self::_find( $folders, $id );

				if( $at === null ) {
					$refusal = [ 400, 'there is no file with this id', 'media_file' ];
					return null;
				}

				[ $folder, $position ] = $at;
				$current = $folders[$folder]['files'][$position];

				if( \Nino\Modules\Media::used( $folders ) - $current['size'] + $new['size'] > $quota ) {
					$refusal = [ 400, 'the files would take up more than the quota of '. \Nino\Modules\Media::formatBytes( $quota ), 'media_quota', [ \Nino\Modules\Media::formatBytes( $quota ) ] ];
					return null;
				}

				// What the file is - its name, its title, where it lies - stays; the bytes are the new ones
				$gone = $current;
				$folders[$folder]['files'][$position] = array_replace( $current, array_intersect_key( $new, array_flip( [ 'mime', 'size', 'sha256', 'rev', 'modified' ] ) ) );

				return $folders;
			} );

			if( $refusal !== null || $written === false )
				\Nino\Modules\Media::forget( $appData, $new );
			else
				// After the write, never before: the old bytes are what the address answered until the index named the new ones
				\Nino\Modules\Media::forget( $appData, (array) $gone );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	Give a file another name, and so another address: the id stays, the name is the one the index holds and the address of
		 *	the old name answers the 404 page from then on. The extension stays: a name of another extension is another file. A name
		 *	that another file of the folder has is refused
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFileRename( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$data			= \Nino\Admin\Admin::postData();
			$id				= self::_id( $data['id'] ?? null );
			[ $name, $ext ]	= \Nino\Modules\Media::cleanName( \Nino\Admin\Admin::postString( $data, 'name' ) );
			$refusal	= null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $id, $name, $ext, &$refusal ): ?array {

				$at = self::_find( $folders, $id );

				if( $at === null ) {
					$refusal = [ 400, 'there is no file with this id', 'media_file' ];
					return null;
				}

				[ $folder, $position ] = $at;

				if( $name === '' ) {
					$refusal = [ 400, 'the name has to be a name with an extension', 'media_name', [], 'name' ];
					return null;
				}

				if( $ext !== $folders[$folder]['files'][$position]['ext'] ) {
					$refusal = [ 400, 'the extension of a file does not change', 'media_ext_changed', [ $folders[$folder]['files'][$position]['ext'] ], 'name' ];
					return null;
				}

				if( self::_named( $folders[$folder], $name, $id ) === true ) {
					$refusal = [ 400, 'there is a file with this name in the folder already', 'media_name_taken', [], 'name' ];
					return null;
				}

				$folders[$folder]['files'][$position]['name']			= $name;
				$folders[$folder]['files'][$position]['modified']	= gmdate( \Nino\Modules\Media::TIME );

				return $folders;
			} );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	The title of one file in one language. A title is one string for every language until the first translation is saved, then
		 *	a locale => string map (see \Nino\Modules\Media::withLocale()). Written under the lock of the index, like every change
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFileTitle( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$data		= \Nino\Admin\Admin::postData();
			$id			= self::_id( $data['id'] ?? null );
			$locale	= \Nino\Admin\Admin::postString( $data, 'locale' );

			if( \Nino\Locales::verifyLocale( $appData, $locale ) === false ) {
				\Nino\Http::fail( $request, 400, 'that language is not available', 'media_locale' );
				return;
			}

			// text() is what cuts it to MAX_TITLE, on a character boundary: see apiFolderSave() for why that is not substr()
			$title		= (string) \Nino\Modules\Media::text( \Nino\Admin\Admin::postString( $data, 'title' ) );
			$available	= \Nino\Locales::getAvailableLocales( $appData );
			$refusal	= null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $id, $locale, $title, $available, &$refusal ): ?array {

				$at = self::_find( $folders, $id );

				if( $at === null ) {
					$refusal = [ 400, 'there is no file with this id', 'media_file' ];
					return null;
				}

				[ $folder, $position ] = $at;
				$file = $folders[$folder]['files'][$position];

				$folders[$folder]['files'][$position]['title']		= \Nino\Modules\Media::withLocale( $file['title'], $locale, $title, $available );
				$folders[$folder]['files'][$position]['modified']	= gmdate( \Nino\Modules\Media::TIME );

				return $folders;
			} );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	Move one file to the end of another folder. The id and the name stay, so the address does; the target has room, and no
		 *	file of the same name. A file moved to the folder it is in stays where it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFileMove( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$data			= \Nino\Admin\Admin::postData();
			$id				= self::_id( $data['id'] ?? null );
			$key			= self::_key( $data['folder'] ?? null );
			$refusal	= null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $id, $key, &$refusal ): ?array {

				$at = self::_find( $folders, $id );

				if( $at === null ) {
					$refusal = [ 400, 'there is no file with this id', 'media_file' ];
					return null;
				}

				$target = $key === '' ? null : self::_indexOf( $folders, $key );

				if( $target === null ) {
					$refusal = [ 400, 'there is no folder with this key', 'media_folder' ];
					return null;
				}

				[ $folder, $position ] = $at;

				if( $folder === $target )
					return $folders;

				$file = $folders[$folder]['files'][$position];

				if( count( $folders[$target]['files'] ) >= \Nino\Modules\Media::MAX_FILES ) {
					$refusal = [ 400, 'the folder holds '. \Nino\Modules\Media::MAX_FILES. ' files already, which is the most', 'media_files_full', [ \Nino\Modules\Media::MAX_FILES ] ];
					return null;
				}

				if( self::_named( $folders[$target], $file['name'], '' ) === true ) {
					$refusal = [ 400, 'there is a file with this name in that folder already', 'media_name_taken' ];
					return null;
				}

				array_splice( $folders[$folder]['files'], $position, 1 );
				$folders[$target]['files'][] = $file;

				return $folders;
			} );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	The order of one folder's files, posted whole as a list of ids. An id the folder does not have is the whole request
		 *	refused, and so is an order that leaves a file out
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFileReorder( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$data		= \Nino\Admin\Admin::postData();
			$key		= self::_key( $data['folder'] ?? null );
			$posted	= (array) ( $data['order'] ?? [] );
			$refusal	= null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $key, $posted, &$refusal ): ?array {

				$index = self::_indexOf( $folders, $key );

				if( $index === null ) {
					$refusal = [ 400, 'there is no folder with this key', 'media_folder' ];
					return null;
				}

				$byId		= array_column( $folders[$index]['files'], null, 'id' );
				$order	= [];

				foreach( $posted as $id ) {

					$id = self::_id( $id );

					if( $id === '' || isset( $byId[$id] ) === false ) {
						$refusal = [ 400, 'that file is not in this folder', 'media_file' ];
						return null;
					}

					$order[] = $byId[$id];
					unset( $byId[$id] );
				}

				if( $byId !== [] ) {
					$refusal = [ 400, 'the order did not name every file of the folder', 'media_order' ];
					return null;
				}

				$folders[$index]['files'] = $order;

				return $folders;
			} );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	Delete one file, its bytes too. The bytes go after the index is written, never before
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiFileDelete( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::MANAGE_PERM ) === false )
				return;

			$id				= self::_id( \Nino\Admin\Admin::postData()['id'] ?? null );
			$gone			= null;
			$refusal	= null;

			$written = \Nino\Modules\Media::change( $appData, static function( array $folders ) use ( $id, &$gone, &$refusal ): ?array {

				$at = self::_find( $folders, $id );

				if( $at === null ) {
					$refusal = [ 400, 'there is no file with this id', 'media_file' ];
					return null;
				}

				[ $folder, $position ] = $at;
				$gone = $folders[$folder]['files'][$position];
				array_splice( $folders[$folder]['files'], $position, 1 );

				return $folders;
			} );

			if( $refusal === null && $written === true )
				\Nino\Modules\Media::forget( $appData, (array) $gone );

			self::_answer( $appData, $request, $refusal, $written );
		}

		/**
		 *	The file of a request as far as the checks that need no index go, in the order of the list below; the first that fails is the
		 *	answer:
		 *	1. $_FILES['file'] is there and php took it (\Nino\Admin\Admin::uploadError()) - except a file over upload_max_filesize,
		 *	   which php does not keep and which is the size check's to say;
		 *	2. it is a file php made from an upload: is_uploaded_file() - a path that was put into $_FILES by anything else is none;
		 *	3. the extension of the name it was sent under is a row of the table and in the setting types (and, for a file that is
		 *	   replaced, the extension it has);
		 *	4. its size is within the smaller of the setting and what php takes;
		 *	5. finfo is there, and names a type of the row for its bytes - whatever the name says.
		 *	The name that is kept is the cleaned one, and nothing of the request but the cleaned name and the extension is ever part of
		 *	a path
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string|null	$required		The extension a replacing file has to have, null for a new file
		 *
		 *	@return 	array											[ 'refusal' => [ status, error, code, params ] ] or the file: tmp, name, ext, mime, size, sha256
		 */
		private static function _receive( array &$appData, ?string $required ): array {

			$sent		= $_FILES['file'] ?? null;
			$error	= \Nino\Admin\Admin::uploadError( $sent );

			if( $error !== null && $error['code'] !== 'upload_too_large' )
				return [ 'refusal' => [ $error['status'], $error['error'], $error['code'], $error['params'] ] ];

			$tmp = $error === null && is_array( $sent ) === true && is_string( $sent['tmp_name'] ?? null ) === true ? $sent['tmp_name'] : '';

			if( $error === null && ( $tmp === '' || is_uploaded_file( $tmp ) === false ) )
				return [ 'refusal' => [ 400, 'the file did not arrive as an upload', 'media_arrived', [] ] ];

			[ $name, $ext ] = \Nino\Modules\Media::cleanName( is_array( $sent ) === true && is_string( $sent['name'] ?? null ) === true ? $sent['name'] : '' );
			$types = \Nino\Modules\Media::types( $appData );

			if( $name === '' || in_array( $ext, $types, true ) === false )
				return [ 'refusal' => [ 400, 'this extension is not allowed', 'media_ext', [ implode( ', ', $types ) ], 'file' ] ];

			if( $required !== null && $ext !== $required )
				return [ 'refusal' => [ 400, 'the extension of a file does not change', 'media_ext_changed', [ $required ], 'file' ] ];

			if( $error !== null )
				return [ 'refusal' => [ $error['status'], $error['error'], $error['code'], $error['params'] ] ];

			$limit	= \Nino\Modules\Media::limit( $appData );
			$size		= (int) @filesize( $tmp );

			if( $size > $limit )
				return [ 'refusal' => [ 413, 'the file is larger than '. \Nino\Modules\Media::formatBytes( $limit ), 'media_size', [ \Nino\Modules\Media::formatBytes( $limit ) ], 'file' ] ];

			// Without finfo nothing can say what a file is, and a file nobody has looked at is not taken: never "then without the check"
			if( \Nino\Modules\Media::canSniff() === false )
				return [ 'refusal' => [ 400, 'this server cannot look at the content of a file (the php extension fileinfo)', 'media_finfo', [] ] ];

			$mime = \Nino\Modules\Media::sniff( $tmp, $ext );

			if( $mime === '' )
				return [ 'refusal' => [ 400, 'the content of the file is not what its extension says', 'media_type', [ $ext ], 'file' ] ];

			$hash = hash_file( 'sha256', $tmp );

			if( $hash === false )
				return [ 'refusal' => [ 400, 'the file could not be read', 'upload_missing', [] ] ];

			return [ 'tmp' => $tmp, 'name' => $name, 'ext' => $ext, 'mime' => $mime, 'size' => $size, 'sha256' => $hash ];
		}

		/**
		 *	Put the bytes of a file where the index will say they are: copied to a name with a dot before it, which a backup does not
		 *	carry, and renamed into place, so that the address never answers half a file
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$source				The uploaded file
		 *	@param		array 		$file					The file as the index will hold it
		 *
		 *	@return 	bool
		 */
		private static function _place( array &$appData, string $source, array $file ): bool {

			$target = \Nino\Modules\Media::path( $appData, $file );

			if( $target === null )
				return false;

			\Nino\Filesystem::forceDir( $appData, \Nino\Modules\Media::BYTES );

			$part = dirname( $target ). '/.'. bin2hex( random_bytes( 8 ) ). '.part';

			if( @copy( $source, $part ) === false ) {
				@unlink( $part );
				return false;
			}

			if( @rename( $part, $target ) === false ) {
				@unlink( $part );
				return false;
			}

			return true;
		}

		/**
		 *	An id no file has, in the index or on the disk
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$ext
		 *
		 *	@return 	string
		 */
		private static function _newId( array &$appData, string $ext ): string {

			do
				$id = bin2hex( random_bytes( 6 ) );
			while( \Nino\Modules\Media::file( $appData, $id ) !== null || is_file( (string) \Nino\Modules\Media::bytes( $appData, $id, $ext ) ) === true );

			return $id;
		}

		/**
		 *	@param		array 		$folder				One folder
		 *	@param		string		$name					A cleaned name
		 *	@param		string		$except				The id of a file that does not count - the one that is being renamed
		 *
		 *	@return 	bool											Whether a file of the folder has the name
		 */
		private static function _named( array $folder, string $name, string $except ): bool {

			foreach( $folder['files'] as $file )
				if( $file['name'] === $name && $file['id'] !== $except )
					return true;

			return false;
		}

		/**
		 *	@param		array 		$folders
		 *	@param		string		$id
		 *
		 *	@return 	array|null								[ the position of the folder, the position of the file in it ], or null
		 */
		private static function _find( array $folders, string $id ): ?array {

			if( $id === '' )
				return null;

			foreach( $folders as $folder => $each )
				foreach( $each['files'] as $position => $file )
					if( $file['id'] === $id )
						return [ (int) $folder, (int) $position ];

			return null;
		}

		/**
		 *	The answer of an action that changed the index: the refusal where there is one, a failure where the index could not be
		 *	written, else the folders as they stand
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array|null	$refusal			[ status, error, code, params, field ] - what the closure under the lock said
		 *	@param		bool			$written			What \Nino\Modules\Media::change() answered
		 *
		 *	@return 	void
		 */
		private static function _answer( array &$appData, array &$request, ?array $refusal, bool $written ): void {

			if( $refusal !== null )
				\Nino\Http::fail( $request, ...$refusal );
			else if( $written === false )
				\Nino\Http::fail( $request, 500, 'the index of the files could not be written', 'media_write' );
			else
				\Nino\Http::ok( $request, self::_state( $appData ) );
		}

		/**
		 *	The folders as the panel needs them: the stored shape plus the address of each file, so the script builds none of its
		 *	own, and what all the files take up
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		private static function _state( array &$appData ): array {

			$folders = \Nino\Modules\Media::folders( $appData );
			$used		= \Nino\Modules\Media::used( $folders );

			foreach( $folders as $at => $folder )
				foreach( $folder['files'] as $position => $file )
					$folders[$at]['files'][$position]['url'] = \Nino\Modules\Media::url( $appData, $file );

			return [ 'folders' => $folders, 'used' => $used ];
		}

		/**
		 *	The limits: the real size of the largest file - the smaller of the setting and what php takes in one request, which the
		 *	setting cannot go beyond - with the two it comes from, the quota and what is used of it, the types, the kind of each, the
		 *	sizes of the index and whether finfo is there
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array
		 */
		private static function _limits( array &$appData ): array {

			$types = \Nino\Modules\Media::types( $appData );

			return [
				'maxBytes'		=> \Nino\Modules\Media::limit( $appData ),
				'setting'			=> \Nino\Modules\Media::maxBytes( $appData ),
				'php'					=> \Nino\Images::limits()['php'],
				'quota'				=> \Nino\Modules\Media::quotaBytes( $appData ),
				'used'				=> \Nino\Modules\Media::used( \Nino\Modules\Media::folders( $appData ) ),
				'types'				=> $types,
				'kinds'				=> array_combine( $types, array_map( static fn( string $ext ): string => \Nino\Modules\Media::kind( $ext ), $types ) ),
				'finfo'				=> \Nino\Modules\Media::canSniff(),
				'maxFolders'	=> \Nino\Modules\Media::MAX_FOLDERS,
				'maxFiles'		=> \Nino\Modules\Media::MAX_FILES,
				'maxKey'			=> \Nino\Modules\Media::MAX_KEY,
				'maxName'			=> \Nino\Modules\Media::NAME_LENGTH,
				'maxTitle'		=> \Nino\Modules\Media::MAX_TITLE,
			];
		}

		/**
		 *	@param		array 		$folders
		 *	@param		string		$key
		 *
		 *	@return 	int|null										Where that folder is, or null
		 */
		private static function _indexOf( array $folders, string $key ): ?int {

			foreach( $folders as $index => $folder )
				if( $folder['key'] === $key )
					return (int) $index;

			return null;
		}

		/**
		 *	@param		mixed			$value
		 *
		 *	@return 	string										A validated folder key, '' when it is not one
		 */
		private static function _key( mixed $value ): string {

			return is_string( $value ) === true && preg_match( \Nino\Modules\Media::KEY_PATTERN, $value ) === 1 ? $value : '';
		}

		/**
		 *	@param		mixed			$value
		 *
		 *	@return 	string										A validated file id, '' when it is not one
		 */
		private static function _id( mixed $value ): string {

			return is_string( $value ) === true && preg_match( \Nino\Modules\Media::ID_PATTERN, $value ) === 1 ? $value : '';
		}
	}
}

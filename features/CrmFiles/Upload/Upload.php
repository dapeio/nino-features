<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Format;
	use Nino\Modules\CrmPortal\Chrome;
	use Nino\Modules\CrmPortal\Fresh;
	use Nino\Modules\CrmPortal\View;
	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Upload		The page of the portal where a customer sends files: [crm-files-upload], on the page /portal/upload (the area of the navigation, shown to a client whose group has an upload folder that Files lets the member use). The form is the one of Files
	 *							([files-upload]: the chunks, the size and the types, its own token and its own route /.files/upload), put into the upload folder of the group of the member; under it stand the files of that folder the member may list,
	 *							the newest first - a file the member put there is the member's, and every file of the folder is saved from there, whatever the download of a project says. The folder is Files' to give: where the member
	 *							may not use it (a step of the gate is pending, the group is being closed) the page says that the upload is being set up, and where Files is off that it is not reachable. The page is the portal's: a visitor is shown its door,
	 *							a client with a step of the gate to take the sentence of that step, and a database another process holds is the portal's busy answer. A link for a customer to a file of the folder (Browser::callbackPage()) names the file
	 *							in ?file= and the page marks its row. Nothing is stored here and every value enters the markup escaped.
	 *
	 *	@package						Dape/Nino
	 */
	class Upload {

		/**	Where the parts of the page are, as files of the project	*/
		public const string DIRECTORY = '/templates/crm-files-portal';

		/**
		 *	The upload folder the member uses: the first folder of its group that is marked for uploads and that Files lets the member upload into
		 *
		 *	@param		array 		&$appData
		 *	@param		array|null	$member				As Members::current() has it
		 *
		 *	@return 	array|null								The folder as Files has it; null for a member of no group, a group with none and a folder that is withheld from the member
		 */
		public static function folder( array &$appData, ?array $member ): ?array {

			if( $member === null || ( $member['group'] ?? '' ) === '' )
				return null;

			foreach( Store::folders( $appData, (string) $member['group'] ) as $folder )
				if( $folder['upload'] === true && Files::folderAllowed( $appData, $folder, $member, 'upload' ) === true )
					return $folder;

			return null;
		}

		/**
		 *	Whether the group of the member has a folder for uploads, whether Files lets the member use it or not
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *
		 *	@return 	bool
		 */
		private static function made( array &$appData, array $member ): bool {

			if( ( $member['group'] ?? '' ) === '' )
				return false;

			foreach( Store::folders( $appData, (string) $member['group'] ) as $folder )
				if( $folder['upload'] === true )
					return true;

			return false;
		}

		/**
		 *	Whether the entry of the navigation is shown: the client has a folder to upload into
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	bool
		 */
		public static function shown( array &$appData, array $client ): bool {

			return self::folder( $appData, \Nino\Modules\Members::current( $appData ) ) !== null;
		}

		/**
		 *	[crm-files-upload]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doUpload( array &$appData, array $args ): string {

			// The classes of the portal are not there where it is removed: the shortcode draws nothing then, on a page of the project as well
			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return '';

			return Chrome::guarded( $appData, static function() use ( &$appData ): string {

				[ $client, $pending ] = Chrome::standing( $appData );

				// The portal's own gate (Chrome::gated()) answers for a visitor and a client with a step pending below as well; the sentence stays so that the head with the actions is not drawn for either, and no question about the folder is asked for them
				if( $client === null || $pending !== '' )
					return Chrome::gated( $appData, static fn( array $client ): string => '' );

				$head = View::draw( $appData, 'head', [ '[[title]]' => View::esc( (string) \Nino\Html::resolveTextfill( $appData, '/_nino/webpage'. Browser::UPLOAD_PAGE. '/title' ) ), '[[actions]]' => Chrome::doActions( $appData, [] ) ] );

				return $head. Chrome::gated( $appData, static fn( array $client ): string => self::page( $appData ) );
			} );
		}

		/**
		 *	'/nino/http/response/GET://portal/upload': where the portal is not on the route is a page that is not there - the answer is a 404 with no page in it. The route the unit installs names the features and the kernel does not
		 *	answer it then; a route of a project that does not name them reaches this answer
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callbackResponse( array &$appData, array &$request ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === true )
				return;

			$request['/nino/http/response']['statusCode'] = 404;
			$request['/nino/http/response']['body'] = '';
		}

		/**
		 *	The page for a client that may read it: the form and the list, or the sentence that says why there is none
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	string
		 */
		private static function page( array &$appData ): string {

			if( \Nino\Modules\Crm::featureOn( $appData, 'files' ) === false )
				return self::message( $appData, 'off' );

			$member = \Nino\Modules\Members::current( $appData );
			$folder = self::folder( $appData, $member );

			// The area is being set up where the group has no folder for uploads yet; where it has one that Files does not let the member use (the group is being closed, something holds the folder back) the upload cannot be reached
			if( $member === null || $folder === null )
				return self::message( $appData, $member !== null && self::made( $appData, $member ) === true ? 'off' : 'preparing' );

			// The class replaces the one of the component, and the script of Files takes over the forms that have files-upload: the class of the portal comes after it, never instead
			$form = Files::componentFilesUpload( $appData, [ 'class' => 'files-upload crm-upload' ], '', [] );

			if( $form === '' )
				return self::message( $appData, 'preparing' );

			$rows = self::rows( $appData, $member, $folder );

			return View::draw( $appData, 'upload', [
				'[[form]]'	=> $form,
				'[[list]]'	=> $rows === '' ? View::draw( $appData, 'upload-empty', [ '[[icon]]' => View::icon( $appData, 'inbox' ) ], [], self::DIRECTORY ) : View::draw( $appData, 'upload-list', [ '[[rows]]' => $rows ], [], self::DIRECTORY ),
			], [], self::DIRECTORY );
		}

		/**
		 *	A sentence in the place of the page: the upload is being set up, or it is not reachable
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$name					preparing or off
		 *
		 *	@return 	string
		 */
		private static function message( array &$appData, string $name ): string {

			return View::draw( $appData, 'upload-message', [ '[[empty]]' => Chrome::emptyState( $appData, 'inbox', View::text( $appData, '/feature/crm-files/upload/'. $name ), 'crm-up__empty' ) ], [], self::DIRECTORY );
		}

		/**
		 *	The rows of the files of the folder the member may list, the newest first. The file the address names (?file=) is marked
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		array 		$folder
		 *
		 *	@return 	string										'' for none
		 */
		private static function rows( array &$appData, array $member, array $folder ): string {

			$words = [];

			foreach( [ 'b' => 'byte', 'kb' => 'kilobyte', 'mb' => 'megabyte', 'gb' => 'gigabyte', 'separator' => 'separator' ] as $key => $name )
				$words[$key] = (string) \Nino\Html::resolveTextfill( $appData, '/feature/files/unit/'. $name );

			$asked = Chrome::query( $appData, 'file' );
			$rows = '';

			foreach( Files::files( $appData, (string) $folder['id'] ) as $file )
				if( Files::allowed( $appData, $file, false, true ) === true )
					$rows .= self::row( $appData, $member, $file, $words, $asked );

			return $rows;
		}

		/**
		 *	One row: the icon of the kind, the name, the size and the day, the way to show the file where a browser does and the download
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$member
		 *	@param		array 		$file					As Files has it
		 *	@param		array 		$words				The words of a size, as Files writes them
		 *	@param		string		$asked				The id of the file the address names; '' for none
		 *
		 *	@return 	string
		 */
		private static function row( array &$appData, array $member, array $file, array $words, string $asked ): string {

			$url = Files::url( $appData, (string) $file['id'] );

			if( $url === '' )
				return '';

			$name = View::esc( (string) $file['name'] );
			$created = (string) $file['created'];
			$own = ( $file['by']['kind'] ?? '' ) === 'member' && ( $file['by']['id'] ?? '' ) === $member['id'];
			$gone = isset( $file['gone'] ) === true;
			$tokens = [
				'[[id]]'				=> View::esc( (string) $file['id'] ),
				'[[icon]]'			=> View::icon( $appData, self::icon( (string) $file['mime'] ) ),
				'[[name]]'			=> $name,
				'[[size]]'			=> View::esc( Store::size( (int) $file['size'], $words ) ),
				'[[created]]'		=> View::esc( $created ),
				'[[date]]'			=> View::esc( Format::day( substr( $created, 0, 10 ), \Nino\Locales::getCurrentLocale( $appData ) ) ),
				'[[current]]'		=> $asked !== '' && $asked === (string) $file['id'] ? ' aria-current="true"' : '',
			];

			if( $gone === true )
				return View::draw( $appData, 'upload-row-gone', $tokens, [], self::DIRECTORY );

			return View::draw( $appData, 'upload-row', $tokens + [
				'[[new]]'				=> $own === false && Fresh::isNew( $appData, $created ) === true ? View::draw( $appData, 'upload-new', [], [], self::DIRECTORY ) : '',
				'[[view]]'			=> Store::inline( (string) $file['mime'] ) === true ? View::draw( $appData, 'upload-view', [ '[[url]]' => View::esc( $url ), '[[label]]' => $name ], [], self::DIRECTORY ) : '',
				'[[download]]'	=> View::draw( $appData, 'upload-download', [ '[[url]]' => View::esc( $url ), '[[label]]' => $name ], [], self::DIRECTORY ),
			], [], self::DIRECTORY );
		}

		/**
		 *	The icon of the kind of a file
		 *
		 *	@param		string		$mime
		 *
		 *	@return 	string										A name of the icons of the portal
		 */
		public static function icon( string $mime ): string {

			return match( true ) {
				str_starts_with( $mime, 'audio/' ) => 'file-headphone',
				str_starts_with( $mime, 'video/' ) => 'file-play',
				str_starts_with( $mime, 'image/' ) => 'file-image',
				str_starts_with( $mime, 'text/' ), $mime === 'application/pdf' => 'file-text',
				default => 'file',
			};
		}
	}
}

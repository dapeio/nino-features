<?php
declare(strict_types=1);

namespace Nino\Modules\CrmFiles {

	use Nino\Modules\Crm\Clients;
	use Nino\Modules\Crm\Format;
	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Download		What the package says on the overview of a project of the portal about the download of the final files: the line Download among the details and the button of the final files. Both are told from one state, read once for the page
	 *								(load(): the gather of the page of a project). The state is none for a project that has no folder the member may reach (nothing is drawn); else it is the first that holds of waiting (something holds the files of the project
	 *								back from the client it belongs to: Access::withheld() is asked for that client and not for the member, who may be a guest), off (the owner has not opened the download), none (open, and there is no final file to take) and free
	 *								(open, with the day of the first opening). The button is the way to the ZIP of the final files where there is one to make, the same way the tab of the files has; it is grey, with the reason beside it, where the download is closed
	 *								or there is nothing to take, and none where the files are held back and where the server cannot make a ZIP.
	 *
	 *	@package						Dape/Nino
	 */
	class Download {

		public const string KEY = 'download';

		/**
		 *	'gather' of the page of a project: the state of the download for the member, as it is read here once
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array|null	$project
		 *
		 *	@return 	array											state ('' for nothing to say, else waiting, off, none or free), at (the day of the first opening, '' for none), present (whether the folder lists a final file whose bytes are there) and offered (whether the ZIP is there to take)
		 *
		 *	@throws		\PDOException							The database is held by another process for longer than the core waits: nothing is known
		 */
		public static function load( array &$appData, array $client, ?array $project ): array {

			$none = [ 'state' => '', 'at' => '', 'present' => false, 'offered' => false ];
			$read = $project === null ? null : Tabs::read( $appData, $client, $project );

			if( $project === null || $read === null || Access::reach( $appData, $client, $read['folder'] )['as'] === 'none' )
				return $none;

			$id = (string) $project['id'];

			// Whether something holds the files back is the question about the client the project belongs to, as Access asks it for the folder: a guest of the project is held back as the client is. Without that client it cannot be told
			$owner = $project['guest'] === false ? $client : Clients::byNumber( $appData, (string) $project['client'] );

			if( $owner === null )
				return $none;

			$present = array_filter( $read['files'], static fn( array $file ): bool => isset( $file['gone'] ) === false ) !== [];

			if( Access::withheld( $appData, $id, (int) $owner['id'] ) === true )
				return [ 'state' => 'waiting' ] + $none;

			// One read of the row says whether the download is open: it is for the client the project belongs to, which is the owner found above
			$row = Release::row( $appData, $id );

			if( $row === null || (int) $row['client_id'] !== (int) $owner['id'] )
				return [ 'state' => 'off', 'present' => $present ] + $none;

			if( Finals::files( $appData, $client, $project ) === [] )
				return [ 'state' => 'none' ] + $none;

			return [ 'state' => 'free', 'at' => substr( (string) $row['at'], 0, 10 ), 'present' => $present, 'offered' => Zip::available() ];
		}

		/**
		 *	The state the page reads once, or read here where the page has not
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	array											As load() has it
		 */
		private static function state( array &$appData, array $client, array $project, array &$context ): array {

			return is_array( $context['packages'][self::KEY] ?? null ) === true ? $context['packages'][self::KEY] : self::load( $appData, $client, $project );
		}

		/**
		 *	'fact': the line Download
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string										'' where the project has no folder the member may reach
		 */
		public static function fact( array &$appData, array $client, array $project, array &$context ): string {

			$state = self::state( $appData, $client, $project, $context );

			if( $state['state'] === '' )
				return '';

			$day = $state['state'] === 'free' ? Format::day( $state['at'], \Nino\Locales::getCurrentLocale( $appData ) ) : '';
			$word = $state['state'] === 'free' && $day !== '' ? 'since' : $state['state']. ( $state['state'] === 'waiting' && $project['guest'] !== false ? '-guest' : '' );
			$since = $day === '' ? '' : ' '. View::draw( $appData, 'project-since', [ '[[iso]]' => View::esc( $state['at'] ), '[[date]]' => View::esc( $day ) ], [], Upload::DIRECTORY );

			return View::draw( $appData, 'project-download', [ '[[state]]' => View::esc( $state['state'] ), '[[text]]' => View::text( $appData, '/feature/crm-files/fact/download-'. $word ). $since ], [], Upload::DIRECTORY );
		}

		/**
		 *	'button': the way to the ZIP of the final files, or the grey button with its reason
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *	@param		array 		$project
		 *	@param		array 		&$context
		 *
		 *	@return 	string										'' where the project has no folder the member may reach, where the files are held back and where the ZIP is not there to make
		 */
		public static function button( array &$appData, array $client, array $project, array &$context ): string {

			$state = self::state( $appData, $client, $project, $context );
			$icon = View::icon( $appData, 'download' );

			if( $state['state'] === 'free' && $state['offered'] === true )
				return View::draw( $appData, 'project-final', [ '[[href]]' => View::esc( Host::href( $appData, Finals::ROUTE. '?project='. rawurlencode( (string) $project['id'] ) ) ), '[[icon]]' => $icon ], [], Upload::DIRECTORY );

			// An open download with files to take and no ZIP to make is no button: the files tab has each file
			$why = match( true ) {
				$state['state'] === 'off' && $state['present'] === true => 'final-locked',
				$state['state'] === 'off', $state['state'] === 'none' => 'final-none',
				default => '',
			};

			return $why === '' ? '' : View::draw( $appData, 'project-final-off', [ '[[icon]]' => $icon, '[[why]]' => View::text( $appData, '/feature/crm-files/button/'. $why ) ], [], Upload::DIRECTORY );
		}
	}
}

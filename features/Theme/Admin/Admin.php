<?php
declare(strict_types=1);
/**
 *	Nino									A compact filesystembased php framework
 *	Modules\Theme\Admin		The /_admin panel of the Theme feature - see docs/features.md, "The panel"
 *
 *	@package							Dape/Nino
 *	@author								David Perchermeier <mail@dape.io>
 *	@link									https://github.com/dapeio/nino
 */
namespace Nino\Modules\Theme {

	use Nino\Modules\Theme as Feature;

	/**
	 *	Nino							A compact filesystembased php framework
	 *	Theme\Admin				The panel "Theme": which theme the website shows - its name, version and the source it was taken from - and what the last build did not take
	 *
	 *										theme/open answers the working theme and the report of the build: the parts that rest, the values that were passed over, the file that makes
	 *										the folder no theme, the paths no part of a theme names, a stylesheet that was changed by hand and a brand that Design refuses. Where the folder
	 *										holds no theme the answer says so, and what the conversion of the website to a theme website would do (theme/convert), where it is offered, and the maintenance mode.
	 *										Opening changes nothing but what a request of the workbench changes anyway:
	 *										where the stamp of the folder is not the one of the report, the answer is made after a build
	 *
	 *										The states of the project - what it was before a hard change - are listed by theme/states and are put back (theme/restore), taken into the own
	 *										themes of the project (theme/state-keep) or deleted (theme/state-delete). A hard change goes through the dialog that offers to put the website
	 *										into the maintenance mode while it is made, and the mode stays on until theme/maintenance ends it: it is switched by an account that holds the right
	 *										of the module Maintenance as well, and the screen shows the button only to it. The conversion of a website of the setup wizard to a theme website,
	 *										theme/convert, is one of the hard changes and is made once, after a backup of the kernel. Every action asks for the right of the panel
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Admin {

		// The most entries of a list the answer carries; the number there are is in the answer as well
		private const int MOST = 50;

		// The codes of a problem of the folder that the texts of the panel have words for, in each language of the panel
		private const array OWN = [ 'unreadable', 'empty', 'swap', 'busy', 'unlockable', 'unfinished' ];

		// The refusals of a change and the status of each; the texts of the workbench have words for every one (/_admin/error/theme_<code>), and the test of the texts is held to this list.
		// A fault of a theme as the kernel says it - a file that is no theme, a limit - is the code fault, with the file and the kernel's code in its words
		private const array REFUSED = [
			'busy' => 409, 'unlockable' => 500, 'changed' => 409, 'state' => 500, 'nostate' => 404, 'notheme' => 409, 'exists' => 409, 'write' => 500, 'keepwrite' => 500, 'remove' => 500, 'swap' => 500,
			'mark' => 409, 'unfinished' => 409, 'state_unfinished' => 409, 'fault' => 409,
			'source' => 409, 'many' => 409, 'working' => 409, 'stage' => 500, 'unstaged' => 409, 'ownremove' => 500,
			'archive_broken' => 400, 'archive_limit' => 400, 'archive_form' => 400, 'archive_unsupported' => 500, 'archive_large' => 413,
			'frames_mode' => 409, 'converted' => 409, 'convert_mode' => 409, 'convert_mode_on' => 409, 'convert_open' => 409, 'unit' => 500, 'backup' => 409, 'backup_busy' => 409, 'backup_disk' => 507, 'laid' => 500,
		];

		public static function perm(): string {
			return Feature::PERM;
		}

		/**
		 *	Answer the refusal of a change with the words of this panel: for a feature that makes a change of the working theme with its own door and wants no second table of the codes
		 *	and no second set of words. The status, the sentence of the log and the code of the words are the ones a refusal of this panel has
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$problem			[ 'code', 'path', 'params' ] as a method of Theme answers it
		 *	@param		array			$more					What the screen is to know besides the refusal
		 *
		 *	@return 	void
		 */
		public static function refuse( array &$request, array $problem, array $more = [] ): void {
			self::_refuse( $request, $problem, $more );
		}

		/**
		 *	The maintenance mode as the screen needs it, for the answer of a feature that makes a hard change with its own door
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											[ 'on' => bool, 'may' => bool ]
		 */
		public static function mode( array &$appData ): array {
			return self::_mode( $appData );
		}

		/**
		 *	What the screen is told of an activation that was made: the state that was saved, the maintenance mode, whether the theme was built, the parts that rest and what the pages
		 *	and the frames name that the new theme lacks. The lists are cut to what the screen shows and the number there are is in 'more'
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array			$done					What Theme::activate() answered where it made the change
		 *
		 *	@return 	array											'activated' => [ 'key', 'name', 'version' ], 'state', 'maintenance', 'built', 'resting' (as theme/open lists them), 'rejected' (as theme/open lists them: the blocks of the theme the kernel does not list, after the build), 'unmet' => [ 'blocks', 'looks' ], 'more' => [ 'resting', 'rejected', 'blocks', 'looks' ], 'mode' => as mode() answers
		 */
		public static function activated( array &$appData, array $done ): array {

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$source = is_array( $done['source'] ?? null ) === true ? $done['source'] : [];
			$report = is_array( $done['report'] ?? null ) === true ? $done['report'] : [];
			$resting = array_values( array_filter( (array) ( $report['resting'] ?? [] ), 'is_array' ) );
			$blocks = (array) ( $done['unmet']['blocks'] ?? [] );
			$looks = (array) ( $done['unmet']['looks'] ?? [] );
			$frameWords = array_values( array_filter( (array) ( $done['unmet']['words'] ?? [] ), static fn( mixed $row ): bool => is_array( $row ) === true && is_string( $row['side'] ?? null ) === true && is_string( $row['word'] ?? null ) === true ) );
			$rejected = array_values( array_filter( (array) ( $report['rejected'] ?? [] ), static fn( mixed $block ): bool => is_array( $block ) === true && is_string( $block['block'] ?? null ) === true && is_string( $block['why'] ?? null ) === true ) );

			$answer = [
				'activated'		=> [ 'key' => self::_shown( (string) ( $source['key'] ?? '' ) ), 'name' => self::_words( $source['name'] ?? '', $locale ), 'version' => self::_shown( (string) ( $source['version'] ?? '' ) ) ],
				'state'				=> (string) $done['state'],
				'maintenance'	=> $done['maintenance'],
				'built'				=> $done['report'] !== null && ( $report['problem'] ?? null ) === null,
				'resting'			=> self::_resting( $resting ),
				'rejected'		=> array_map( static fn( array $block ): array => [ 'block' => self::_shown( $block['block'] ), 'why' => self::_shown( $block['why'], 300 ) ], array_slice( $rejected, 0, self::MOST ) ),
				'unmet'				=> [
					'blocks'	=> array_map( static fn( array $block ): array => [ 'block' => self::_shown( (string) $block['block'] ), 'variant' => self::_shown( (string) $block['variant'] ), 'pages' => (int) $block['pages'], 'frames' => (int) $block['frames'] ], array_slice( $blocks, 0, self::MOST ) ),
					'looks'		=> array_map( static fn( array $look ): array => [ 'component' => self::_shown( (string) $look['component'] ), 'look' => self::_shown( (string) $look['look'] ), 'pages' => (int) $look['pages'], 'frames' => (int) $look['frames'] ], array_slice( $looks, 0, self::MOST ) ),
				],
				'more'				=> [ 'resting' => count( $resting ), 'rejected' => count( $rejected ), 'blocks' => count( $blocks ), 'looks' => count( $looks ) ],
				'mode'				=> self::_mode( $appData ),
			];

			// What Theme says of the header and the footer is in the answer only where there is something to say: the words of frames that pages choose and the theme has no frame for, and the sides it took over
			if( $frameWords !== [] ) {

				$answer['unmet']['words'] = array_map( static fn( array $row ): array => [ 'side' => $row['side'], 'word' => self::_shown( $row['word'] ), 'pages' => (int) ( $row['pages'] ?? 0 ) ], array_slice( $frameWords, 0, self::MOST ) );
				$answer['more']['words'] = count( $frameWords );
			}

			$adopted = array_values( array_intersect( (array) ( $done['adopted'] ?? [] ), Feature::SIDES ) );

			if( $adopted !== [] )
				$answer['frames'] = [ 'adopted' => $adopted, 'backup' => self::_shown( (string) ( $done['backup'] ?? '' ) ) ];

			return $answer;
		}

		public static function actions(): array {

			return [
				'theme/open'					=> [ self::class, 'apiOpen' ],
				'theme/states'				=> [ self::class, 'apiStates' ],
				'theme/restore'				=> [ self::class, 'apiRestore' ],
				'theme/state-keep'		=> [ self::class, 'apiStateKeep' ],
				'theme/state-delete'	=> [ self::class, 'apiStateDelete' ],
				'theme/maintenance'		=> [ self::class, 'apiMaintenance' ],
				'theme/convert'				=> [ self::class, 'apiConvert' ],
			];
		}

		public static function nav(): array {
			return [ 'theme', '/_admin/theme/nav', 56 ];
		}

		/**
		 *	The line of the activity log for an action that was made: the shell asks for it after an answer with status 200 and writes it. The line is English, and names what the request names.
		 *	A change that failed after it began is written where it fails (see apiRestore() and apiConvert()), the maintenance mode by the module that switches it
		 *
		 *	@param		string		$action				The action of the request
		 *	@param		array 		$data					What the request posted
		 *
		 *	@return 	string										The line, '' for an action that changes nothing
		 */
		public static function log( string $action, array $data ): string {

			$id = \Nino\Admin\Admin::postString( $data, 'id' );

			return match( $action ) {
				'theme/convert'				=> 'Convert the website to a theme website',
				'theme/restore'				=> 'Restore theme state "'. $id. '"',
				'theme/state-keep'		=> 'Keep theme state "'. $id. '" as an own theme'. ( in_array( $data['how'] ?? null, [ 'replace', 'both' ], true ) === true ? ' ('. $data['how']. ')' : '' ),
				'theme/state-delete'	=> 'Delete theme state "'. $id. '"',
				default								=> '',
			};
		}

		// The sign of the rail entry: Lucide swatch-book, geometry and no view
		public static function icon(): string {
			return '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 17a4 4 0 0 1-8 0V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2Z"/><path d="M16.7 13H19a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2H7"/><path d="M 7 17h.01"/><path d="m11 8 2.3-2.3a2 2 0 0 1 2.8 0l2.4 2.4a2 2 0 0 1 0 2.8L15 16"/></svg>';
		}

		public static function assets(): array {
			return [ \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.js' ), \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/assets/admin.css' ) ];
		}

		public static function text(): string {
			return \Nino\Admin\Panels::relative( dirname( __DIR__ ). '/text' );
		}

		/**
		 *	The screen: the working theme and the report of the build. The build the stamp asks for is made first, as for any request of the workbench
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiOpen( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			Feature::refresh( $appData, true );

			if( Feature::working( $appData ) === false ) {
				\Nino\Http::ok( $request, [ 'theme' => null, 'report' => null, 'convert' => Feature::offer( $appData ), 'mode' => self::_mode( $appData, true ) ] );
				return;
			}

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );
			$report = Feature::report( $appData );

			// The theme the website shows is the one of the last good build, the one its report holds. theme.json on the disk is read only where there is no build yet; where it is another
			// than the build - a change by hand that is not built or was refused - the problem of the report says so, and the panel names the theme of the build
			$file = Store::dir( $appData ). '/theme.json';
			$bytes = is_file( $file ) === true && is_link( $file ) === false && (int) filesize( $file ) <= \Nino\Packages::MAX_JSON ? @file_get_contents( $file ) : false;
			$disk = $bytes === false ? null : json_decode( $bytes, true );
			$built = is_array( $report['theme'] ?? null ) === true && $report['theme'] !== [] ? $report['theme'] : null;
			$theme = $built ?? ( is_array( $disk ) === true ? $disk : [] );

			// The description and the license are not in the report: they are the ones of the disk where the disk says what the build says, and none where it does not
			$same = is_array( $disk ) === true;

			foreach( $built ?? [] as $key => $value )
				if( $value !== null && $value !== '' && json_encode( $disk[$key] ?? null ) !== json_encode( $value ) )
					$same = false;

			if( $same === true )
				$theme += (array) $disk;

			$source = is_array( $theme['source'] ?? null ) === true ? $theme['source'] : null;
			$problem = is_array( $report['problem'] ?? null ) === true ? $report['problem'] : null;

			// A file that is missing is named by the checker in its params and not in its path
			if( $problem !== null && ( $problem['path'] ?? '' ) === '' && ( $problem['code'] ?? '' ) === 'missing' && is_string( $problem['params'][1] ?? null ) === true )
				$problem['path'] = $problem['params'][1];
			$resting = array_values( array_filter( (array) ( $report['resting'] ?? [] ), 'is_array' ) );
			$dropped = array_values( array_filter( (array) ( $report['dropped'] ?? [] ), 'is_array' ) );
			$absent = array_values( array_filter( (array) ( $report['absent'] ?? [] ), 'is_string' ) );
			$skipped = array_values( array_filter( (array) ( $report['skipped'] ?? [] ), 'is_string' ) );
			$rejected = array_values( array_filter( (array) ( $report['rejected'] ?? [] ), static fn( mixed $block ): bool => is_array( $block ) === true && is_string( $block['block'] ?? null ) === true && is_string( $block['why'] ?? null ) === true ) );
			$brand = is_array( $report['brand'] ?? null ) === true ? $report['brand'] : null;

			\Nino\Http::ok( $request, [
				'theme'		=> [
					'key'					=> self::_shown( (string) ( $theme['key'] ?? '' ) ),
					'name'				=> self::_words( $theme['name'] ?? '', $locale ),
					'version'			=> self::_shown( (string) ( $theme['version'] ?? '' ) ),
					'description'	=> self::_words( $theme['description'] ?? '', $locale ),
					'license'			=> self::_shown( (string) ( $theme['license'] ?? '' ) ),
					'source'			=> $source === null ? null : [ 'key' => self::_shown( (string) ( $source['theme'] ?? '' ) ), 'name' => self::_words( $source['name'] ?? '', $locale ), 'version' => self::_shown( (string) ( $source['version'] ?? '' ) ) ],
				],
				'report'	=> [
					'built'			=> is_array( $report['built'] ?? null ) === true ? (int) ( $report['built']['at'] ?? 0 ) : null,
					'problem'		=> $problem === null ? null : self::_problem( $problem, $locale ),
					'resting'		=> self::_resting( $resting ),
					'dropped'		=> array_map( static fn( array $value ): array => [ 'part' => self::_shown( (string) ( $value['part'] ?? '' ) ), 'token' => self::_shown( (string) ( $value['token'] ?? '' ) ), 'value' => self::_shown( (string) ( $value['value'] ?? '' ) ), 'why' => in_array( $value['why'] ?? '', [ 'token', 'value', 'standard' ], true ) === true ? $value['why'] : 'value' ], array_slice( $dropped, 0, self::MOST ) ),
					'absent'		=> array_map( static fn( string $name ): string => self::_shown( $name ), array_slice( $absent, 0, self::MOST ) ),
					'skipped'		=> array_map( static fn( string $path ): string => self::_shown( $path ), array_slice( $skipped, 0, self::MOST ) ),
					'rejected'	=> array_map( static fn( array $block ): array => [ 'block' => self::_shown( $block['block'] ), 'why' => self::_shown( $block['why'], 300 ) ], array_slice( $rejected, 0, self::MOST ) ),
					'more'			=> [ 'resting' => count( $resting ), 'dropped' => count( $dropped ), 'absent' => count( $absent ), 'skipped' => count( $skipped ), 'rejected' => count( $rejected ) ],
					'foreign'		=> ( $report['foreign'] ?? false ) === true,
					'brand'			=> $brand === null ? null : self::_shown( (string) ( $brand['key'] ?? '' ) ),
				],
			] );
		}

		/**
		 *	The states and what the screen needs to draw them: the stamp of the working theme that a change is sent with, and the maintenance mode - whether it is on, and whether this
		 *	account may switch it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiStates( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			\Nino\Http::ok( $request, self::_states( $appData ) );
		}

		/**
		 *	Put a state back. The request names the state, the stamp of the working theme the screen read, and what the dialog asked: the colours, fonts and sizes of the state too - which an account without the right of Design is refused - and the
		 *	maintenance mode while it is made - which an account without the right of the module Maintenance is refused. The answer tells what was done and the screen draws it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiRestore( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$maintenance = ( $data['maintenance'] ?? false ) === true;
			$design = ( $data['design'] ?? false ) === true;

			// Both ticks reach what another right guards: the maintenance mode, and the values of Design
			if( ( $maintenance === true && Feature::maintenanceMay( $appData ) === false ) || ( $design === true && \Nino\Admin\Admin::permitted( $appData, \Nino\Modules\Design::PERM ) === false ) ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			$done = Feature::restore( $appData, \Nino\Admin\Admin::postString( $data, 'id' ), \Nino\Admin\Admin::postString( $data, 'stamp' ), $design, $maintenance );

			// A change that failed after it began has saved a state and may have switched the mode on: the screen is told both, whatever the failure was
			if( $done['problem'] !== null ) {

				// A state that was saved says that the change began: the shell writes no line for a refusal, so this one is written here
				$actor = \Nino\Auth::getCurrentUser( $appData );

				if( $done['state'] !== '' && $actor !== false )
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'Restore theme state "'. $done['restored']. '" failed: '. Feature::why( $done['problem'] ) );

				self::_refuse( $request, $done['problem'], [ 'state' => $done['state'], 'mode' => self::_mode( $appData, true ) ] );
				return;
			}

			\Nino\Http::ok( $request, [
				'restored'		=> $done['restored'],
				'state'				=> $done['state'],
				'maintenance'	=> $done['maintenance'],
				'design'			=> $done['design'],
				'unfinished'	=> $done['unfinished'],
				'built'				=> $done['report'] !== null && ( $done['report']['problem'] ?? null ) === null,
				'kept'				=> array_map( static fn( string $side ): string => self::_shown( $side, 40 ), $done['kept'] ),
			] + array_intersect_key( self::activated( $appData, $done ), [ 'unmet' => 1, 'more' => 1, 'frames' => 1 ] ) + self::_states( $appData ) );
		}

		/**
		 *	Take the theme of a state into the own themes of the project
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiStateKeep( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$data = \Nino\Admin\Admin::postData();
			$how = \Nino\Admin\Admin::postString( $data, 'how' );
			$done = Feature::keepState( $appData, \Nino\Admin\Admin::postString( $data, 'id' ), in_array( $how, [ 'replace', 'both' ], true ) === true ? $how : '' );

			if( $done['problem'] !== null ) {
				self::_refuse( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, [ 'key' => self::_shown( $done['key'] ), 'version' => self::_shown( $done['version'] ), 'replaced' => $done['replaced'] ] + self::_states( $appData ) );
		}

		/**
		 *	Delete a state
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiStateDelete( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$done = Feature::removeState( $appData, \Nino\Admin\Admin::postString( \Nino\Admin\Admin::postData(), 'id' ) );

			if( $done['problem'] !== null ) {
				self::_refuse( $request, $done['problem'] );
				return;
			}

			\Nino\Http::ok( $request, self::_states( $appData ) );
		}

		/**
		 *	Switch the maintenance mode, which a hard change leaves on: for an account that holds the right of the module Maintenance too. The answer says the mode as it is, for the screen
		 *	and for the bar of the workbench, which the module's own panel is the only one to tell
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiMaintenance( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			if( Feature::maintenanceMay( $appData ) === false ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			if( Feature::maintenance( $appData, ( \Nino\Admin\Admin::postData()['on'] ?? false ) === true ) === false ) {
				\Nino\Http::fail( $request, 500, 'the maintenance mode could not be switched', 'theme_maintenance' );
				return;
			}

			\Nino\Http::ok( $request, [ 'mode' => self::_mode( $appData ) ] );
		}

		/**
		 *	Make the website a theme website: the backup of the kernel, a state, the templates, the words, the menus and the blocks, the theme Nino as the working theme, built. The request
		 *	says whether the dialog's tick put the website into the maintenance mode for the time, which an account without the right of the module Maintenance is refused. The answer tells
		 *	what was done and what stayed, and the screen says it in its words. A conversion that stopped after it had changed a file is answered with theme_convert_stopped, which names the
		 *	backup: the project is as far converted as the files say, and the panel shows the working theme as it is
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiConvert( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$maintenance = ( \Nino\Admin\Admin::postData()['maintenance'] ?? false ) === true;

			if( $maintenance === true && Feature::maintenanceMay( $appData ) === false ) {
				\Nino\Http::fail( $request, 403, 'not allowed', 'not_allowed' );
				return;
			}

			$done = Feature::convert( $appData, $maintenance );

			if( $done['problem'] !== null && $done['written'] !== [] ) {

				// The cause is told by its code, as a refusal is, and the panel words it in its language: the params are the code, the backup that holds the website as it was, and what goes into the words of the code
				[ $inner, $words ] = self::_worded( $done['problem'] );
				$actor = \Nino\Auth::getCurrentUser( $appData );

				if( $actor !== false )
					\Nino\Admin\Admin::record( $appData, $actor['mail'], 'The conversion to a theme website stopped: '. Feature::why( $done['problem'] ). ' (backup '. self::_shown( $done['backup'] ). ')' );

				\Nino\Http::fail( $request, 500, 'the conversion stopped: '. Feature::why( $done['problem'] ), 'theme_convert_stopped', array_merge( [ $inner, self::_shown( $done['backup'] ) ], $words ) );
				return;
			}

			// A refusal after the backup was made names it
			if( $done['problem'] !== null ) {
				self::_refuse( $request, $done['problem'], $done['backup'] !== '' ? [ 'backup' => self::_shown( $done['backup'] ), 'backupKind' => $done['backupKind'] ] : [] );
				return;
			}

			$laid = (array) $done['laid'];
			$blocks = (array) $done['blocks'];
			$shown = static fn( mixed $list ): array => array_map( static fn( mixed $name ): string => self::_shown( (string) $name ), array_values( (array) $list ) );

			\Nino\Http::ok( $request, [
				'converted'		=> true,
				'backup'			=> self::_shown( $done['backup'] ),
				'backupKind'	=> $done['backupKind'],
				'lacking'			=> $shown( $done['lacking'] ),
				'state'				=> $done['state'],
				'maintenance'	=> $done['maintenance'],
				'built'				=> $done['report'] !== null && ( $done['report']['problem'] ?? null ) === null,
				'replaced'		=> $shown( $laid['replaced'] ?? [] ),
				'absent'			=> $shown( $laid['absent'] ?? [] ),
				'before'			=> $shown( $laid['before'] ?? [] ),
				'style'				=> ( $laid['style'] ?? false ) === true,
				'texts'				=> (int) ( $laid['texts'] ?? 0 ),
				'menus'				=> array_map( static fn( array $put ): array => [ 'uri' => self::_shown( (string) $put['uri'] ), 'menus' => $shown( $put['menus'] ) ], (array) ( $laid['menus'] ?? [] ) ),
				'menusFailed'	=> $shown( $laid['menusFailed'] ?? [] ),
				'blocks'			=> [
					'moved'		=> $shown( $blocks['moved'] ?? [] ),
					'kept'		=> array_map( static fn( array $kept ): array => [ 'key' => self::_shown( (string) $kept['key'] ), 'why' => self::_shown( (string) $kept['why'], 40 ), 'detail' => self::_shown( (string) $kept['detail'], 200 ) ], (array) ( $blocks['kept'] ?? [] ) ),
					'left'		=> $shown( $blocks['left'] ?? [] ),
				],
			] + self::_states( $appData ) );
		}

		/**
		 *	What the screen of the states is drawn from
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *
		 *	@return 	array											'states' => [ [ 'id', 'time', 'occasion', 'detail', 'key', 'name', 'version', 'account', 'unfinished', 'whole', 'target' ], ... ], the youngest first; 'keep' => how many stay; 'stamp'; 'mode'
		 */
		private static function _states( array &$appData ): array {

			$locale = \Nino\Admin\Admin::sessionLocale( $appData );

			return [
				'states'	=> array_map( static fn( array $state ): array => [
					'id'					=> $state['id'],
					'time'				=> $state['time'],
					'occasion'		=> self::_shown( $state['occasion'], 40 ),
					'detail'			=> self::_shown( $state['detail'], 120 ),
					'key'					=> self::_shown( (string) ( $state['theme']['key'] ?? '' ) ),
					'name'				=> self::_words( $state['theme']['name'] ?? '', $locale ),
					'version'			=> self::_shown( (string) ( $state['theme']['version'] ?? '' ) ),
					'account'			=> self::_shown( $state['account'] ),
					'unfinished'	=> $state['unfinished'],
					'whole'				=> $state['whole'],
					'target'			=> $state['whole'] === true ? self::_target( $appData, (string) ( $state['theme']['key'] ?? '' ) ) : null,
				], Feature::states( $appData ) ),
				'keep'		=> States::KEEP,
				'stamp'		=> Feature::stamp( $appData ),
				'mode'		=> self::_mode( $appData, true ),
			];
		}

		/**
		 *	What keeping a state under its key would meet, for the question of the screen: the own theme of that key - its version and the time of its folder -, and the key that is free beside it
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		string		$key					The key of the theme of the state
		 *
		 *	@return 	array|null								null where the key is free; else [ 'own' => null or [ 'version', 'time' ], 'other' => whether a shipped or an installed theme has the key, 'as' => the free key beside it ]
		 */
		private static function _target( array &$appData, string $key ): ?array {

			$target = Feature::keepTarget( $appData, $key );

			if( $target['own'] === null && $target['other'] === false )
				return null;

			return [
				'own'		=> $target['own'] === null ? null : [ 'version' => self::_shown( $target['own']['version'] ), 'time' => $target['own']['time'] ],
				'other'	=> $target['other'],
				'as'		=> self::_shown( Feature::keepFree( $appData, $key ) ),
			];
		}

		/**
		 *	The maintenance mode as the screen needs it: whether the website shows the maintenance page, and whether this account may switch it from here. The screen of this panel is told as well
		 *	whether the account may put the values of Design back, which the dialog of a restore offers
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		bool			$design				Whether the answer says what the account may of Design
		 *
		 *	@return 	array											[ 'on' => bool, 'may' => bool ], and 'design' => bool where $design asks for it
		 */
		private static function _mode( array &$appData, bool $design = false ): array {

			$mode = [ 'on' => Feature::maintenanceOn( $appData ), 'may' => Feature::maintenanceMay( $appData ) ];

			if( $design === true )
				$mode['design'] = \Nino\Admin\Admin::permitted( $appData, \Nino\Modules\Design::PERM );

			return $mode;
		}

		/**
		 *	The parts that rest as the screen lists them, the first MOST of them
		 *
		 *	@param		array			$resting			The entries of the report
		 *
		 *	@return 	array											[ [ 'part', 'contract', 'why' => version or feature, 'have' ], ... ]
		 */
		private static function _resting( array $resting ): array {
			return array_map( static fn( array $part ): array => [ 'part' => self::_shown( (string) ( $part['part'] ?? '' ) ), 'contract' => self::_shown( (string) ( $part['contract'] ?? '' ) ), 'why' => (string) ( $part['why'] ?? '' ) === 'version' ? 'version' : 'feature', 'have' => self::_shown( (string) ( $part['have'] ?? '' ) ) ], array_slice( $resting, 0, self::MOST ) );
		}

		/**
		 *	The code of a problem as the workbench has words for it, and what goes into the words
		 *
		 *	@param		array			$problem			[ 'code', 'path', 'params' ]
		 *
		 *	@return 	array											[ the code of REFUSED, the strings of the words ]
		 */
		private static function _worded( array $problem ): array {

			$kernel = (string) ( $problem['code'] ?? '' );

			// A file that is no archive of a theme is told by what is wrong with it, in four sentences and the one of a file that is too large: the reasons of \Nino\Archive are grouped
			if( $kernel === 'archive' || $kernel === 'archive-large' )
				$kernel = $kernel === 'archive-large' ? 'archive_large' : match( (string) ( $problem['params'][0] ?? '' ) ) {
					\Nino\Archive::UNSUPPORTED => 'archive_unsupported',
					\Nino\Archive::BOMB, \Nino\Archive::COUNT, \Nino\Archive::FILE_SIZE, \Nino\Archive::TOTAL_SIZE, \Nino\Archive::DEPTH => 'archive_limit',
					\Nino\Archive::PATH, \Nino\Archive::FOLDER, \Nino\Archive::DUPLICATE, \Nino\Archive::NAME => 'archive_form',
					default => 'archive_broken',
				};

			$code = isset( self::REFUSED[$kernel] ) === true ? $kernel : 'fault';
			$path = self::_shown( (string) ( $problem['path'] ?? '' ) ) !== '' ? self::_shown( (string) ( $problem['path'] ?? '' ) ) : '-';

			return [ $code, match( $code ) {
				'state', 'write', 'keepwrite', 'remove', 'mark', 'laid'	=> [ $path ],
				'nostate', 'notheme', 'exists', 'backup', 'source', 'working', 'ownremove'	=> [ self::_shown( (string) ( $problem['params'][0] ?? '' ) ) ],
				'many'	=> [ (string) (int) ( $problem['params'][0] ?? 0 ) ],
				'archive_large'	=> [ (string) intdiv( (int) ( $problem['params'][0] ?? 0 ), 1048576 ) ],
				'archive_form'	=> [ $path ],
				'backup_disk'	=> [ (string) (int) ( $problem['params'][0] ?? 0 ), (string) (int) ( $problem['params'][1] ?? 0 ) ],
				'fault'	=> [ $path, self::_shown( $kernel !== '' ? $kernel : '-', 40 ) ],
				default	=> [],
			} ];
		}

		/**
		 *	Answer the refusal of a change: its status, its English sentence for the log and its code and words for the panel
		 *
		 *	@param		array 		&$request			(reference) Current server request
		 *	@param		array			$problem			[ 'code', 'path', 'params' ]
		 *	@param		array			$more					What the screen is to know besides the refusal
		 *
		 *	@return 	void
		 */
		private static function _refuse( array &$request, array $problem, array $more = [] ): void {

			[ $code, $params ] = self::_worded( $problem );

			\Nino\Http::fail( $request, self::REFUSED[$code], Feature::why( $problem ), 'theme_'. $code, $params );

			// What the screen is to know besides the refusal: the body is the one fail() made
			if( $more !== [] && is_array( $request['/nino/http/response']['body'] ?? null ) === true )
				$request['/nino/http/response']['body'] += $more;
		}

		/**
		 *	The problem of the folder as the panel says it. The words of this feature's own codes are in the texts of the panel, in each of its languages. A code of the kernel is said
		 *	with its file and its code, and with the English sentence of the log only where the panel is English
		 *
		 *	@param		array			$problem			The problem of the report
		 *	@param		string		$locale
		 *
		 *	@return 	array											[ 'path', 'code', 'own' => whether the panel has the words, 'message' => the English sentence, '' for none ]
		 */
		private static function _problem( array $problem, string $locale ): array {

			$code = (string) ( $problem['code'] ?? '' );
			$own = in_array( $code, self::OWN, true );

			return [
				'path'			=> self::_shown( (string) ( $problem['path'] ?? '' ) ),
				'code'			=> self::_shown( $code, 40 ),
				'own'				=> $own,
				'message'		=> $own === false && str_starts_with( $locale, 'en' ) === true ? self::_shown( (string) ( $problem['message'] ?? '' ), 300 ) : '',
			];
		}

		/**
		 *	A text of a file of the project as the panel says it: a name or a description is a text or a map of language => text
		 *
		 *	@param		mixed			$value
		 *	@param		string		$locale
		 *
		 *	@return 	string
		 */
		private static function _words( mixed $value, string $locale ): string {
			return self::_shown( is_string( $value ) === true || is_array( $value ) === true ? \Nino\Features::localized( $value, $locale ) : '', 400 );
		}

		/**
		 *	A name, a path or a value of a file of the project as a sentence may carry it: valid text, cut, and without what is no text. It stays text for the panel,
		 *	which sets it with textContent
		 *
		 *	@param		string		$text
		 *	@param		int				$length
		 *
		 *	@return 	string
		 */
		private static function _shown( string $text, int $length = 120 ): string {
			return mb_substr( preg_replace( '/[\p{Cc}\p{Cf}]/u', '', mb_scrub( $text ) ) ?? '', 0, $length );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\Sysadmin {

	/**
	 *	Nino features					Sysadmin, the tab Errors: the entries of the error log of the website, newest first -
	 *												the time, what kind of entry it is (error, warning or notice), the message and where it
	 *												happened -, and the cell Errors of the Dashboard's state row: how many errors the last
	 *												day brought, with the way to this tab.
	 *
	 *												The log is the kernel's: /data/logs.<Y-m>.php, one file for each month, written by
	 *												\Nino\Runtime and kept for a few months. The tab only reads it. A kind is told by
	 *												Report::level(), the one place that decides what an error is - the cell counts errors
	 *												and no warnings, since a website with many features on logs a warning for each of
	 *												them. The cell reads the two files that the last day can touch and nothing else.
	 *
	 *												The tab shares the right of the panel (Admin::MANAGE_PERM). Its action is its own,
	 *												named after the tab's uri
	 */
	class Errors {

		// The tab's uri; the cell of the Dashboard leads to it
		public const string TAB = 'sysadmin-errors';

		// The key of the cell in the state row of the Dashboard
		public const string CELL = 'errors';

		// What the cell counts: the errors of this many seconds
		public const int WINDOW = 86400;

		// How many entries the tab lists at most - as many as one month's log keeps
		public const int LIMIT = 1000;

		// How many months back the tab reads, the current one included: the kernel keeps the log of three months and the one before
		public const int MONTHS = 4;

		// The longest message the tab sends, in characters
		public const int MESSAGE_LENGTH = 1000;

		/**
		 *	The tab sits after the panel's own screen and before the tab of the settings the registry attaches
		 *
		 *	@return 	array										[ uri, label, weight ]
		 */
		public static function nav(): array {
			return [ self::TAB, '/_admin/sysadmin/errors/nav', 20 ];
		}

		public static function perm(): string {
			return \Nino\Modules\Sysadmin\Admin::MANAGE_PERM;
		}

		public static function actions(): array {
			return [ self::TAB. '/list' => [ self::class, 'apiList' ] ];
		}

		public static function panes(): array {
			return [ self::TAB. '-list' ];
		}

		// The script and the stylesheet of the tab are the panel's
		public static function assets(): array {
			return \Nino\Modules\Sysadmin\Admin::assets();
		}

		public static function text(): string {
			return \Nino\Modules\Sysadmin\Admin::text();
		}

		/**
		 *	The entries of the log, newest first: { entries: [ { date, level, message, place } ], total }, at most LIMIT of them
		 *	and in `total` how many the log of those months holds
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$request			(reference) Current server request
		 *
		 *	@return 	void
		 */
		public static function apiList( array &$appData, array &$request ): void {

			if( \Nino\Admin\Admin::guardPerm( $appData, $request, self::perm() ) === false )
				return;

			$now			= \Nino\Modules\Sysadmin::now( $appData );
			$months		= [];

			for( $back = 0; $back < self::MONTHS; $back++ )
				$months[] = date( 'Y-m', mktime( 12, 0, 0, (int) date( 'n', $now ) - $back, 1, (int) date( 'Y', $now ) ) );

			$entries	= self::read( $appData, $months, $now );
			$root			= dirname( \Nino\Filesystem::path( $appData, '/data' ), 2 );

			\Nino\Http::ok( $request, [
				'entries'	=> array_map( static fn( array $entry ): array => [
					'date'		=> $entry['date'],
					'level'		=> $entry['level'],
					'message'	=> mb_substr( $entry['message'], 0, self::MESSAGE_LENGTH, 'UTF-8' ),
					'place'		=> self::place( $entry, $root ),
				], array_slice( $entries, 0, self::LIMIT ) ),
				'total'		=> count( $entries ),
			] );
		}

		/**
		 *	The entries of the log files of some months that are not later than a time, newest first: { date, level, message, file, line }.
		 *	An entry that is none - the file is a php array that a hand may have written - or has no date or a type that is none is left out
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		$months				The months as 'Y-m'
		 *	@param		int			$now					The clock: what is later than this is no entry yet
		 *
		 *	@return 	array
		 */
		public static function read( array &$appData, array $months, int $now ): array {

			$until	= date( 'Y-m-d H:i:s', $now );
			$found	= [];

			foreach( array_unique( $months ) as $month ) {

				$entries = \Nino\Filesystem::getFileContent( $appData, '/data/logs.'. $month. '.php', [] );

				// A file is in the order the entries came in: the last of it is the newest, and of two of a second the later is shown first
				foreach( array_reverse( is_array( $entries ) === true ? $entries : [] ) as $entry ) {

					$level = is_array( $entry ) === true ? \Nino\Modules\Sysadmin\Report::level( $entry['type'] ?? null ) : null;

					if( $level === null || is_string( $entry['date'] ?? null ) === false || $entry['date'] > $until )
						continue;

					$found[] = [
						'date'		=> $entry['date'],
						'level'		=> $level,
						'message'	=> is_string( $entry['message'] ?? null ) === true ? $entry['message'] : '',
						'file'		=> is_string( $entry['file'] ?? null ) === true ? $entry['file'] : '',
						'line'		=> is_int( $entry['line'] ?? null ) === true ? $entry['line'] : 0,
					];
				}
			}

			// The months are read in any order and a file may hold a time that is out of its place: the order is the time's, and the sort keeps what came later first
			usort( $found, static fn( array $a, array $b ): int => strcmp( $b['date'], $a['date'] ) );

			return $found;
		}

		/**
		 *	Where an entry happened: its file, the project's own directory taken off, and its line
		 *
		 *	@param		array 		$entry				An entry of read()
		 *	@param		string		$root					The project's directory
		 *
		 *	@return 	string										'' where the entry names no file
		 */
		public static function place( array $entry, string $root ): string {

			$file = $entry['file'];

			if( $file === '' )
				return '';

			if( $root !== '' && $root !== '/' && $root !== '.' && str_starts_with( $file, $root. '/' ) === true )
				$file = substr( $file, strlen( $root ) );

			return $file. ( $entry['line'] > 0 ? ':'. $entry['line'] : '' );
		}

		/**
		 *	How many errors - no warnings, no notices - the last WINDOW seconds brought. Reads the files of the months the time touches:
		 *	two at most
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		int			$now					The clock
		 *
		 *	@return 	int
		 */
		public static function count( array &$appData, int $now ): int {

			$from		= date( 'Y-m-d H:i:s', $now - self::WINDOW );
			$count	= 0;

			foreach( self::read( $appData, [ date( 'Y-m', $now ), date( 'Y-m', $now - self::WINDOW ) ], $now ) as $entry )
				if( $entry['level'] === 'error' && $entry['date'] >= $from )
					$count++;

			return $count;
		}

		/**
		 *	The cell Errors of the state row of the Dashboard (the callback of \Nino\Modules\Dashboard\Admin::STATE): the number of errors
		 *	of the last day, calm at none, and the tab that lists them. Nothing is read for an account that may not open the tab - the kernel
		 *	asks for the right of a cell as well, but after the callback has answered
		 *
		 *	@param		array 		&$appData			(reference) Array with current app data
		 *	@param		array 		&$cells				(reference) The cells so far
		 *
		 *	@return 	array										The cells of the feature
		 */
		public static function callbackState( array &$appData, array &$cells ): array {

			if( \Nino\Admin\Admin::permitted( $appData, self::perm() ) === false )
				return [];

			$count = self::count( $appData, \Nino\Modules\Sysadmin::now( $appData ) );

			return [ self::CELL => [
				'label'		=> '/_admin/sysadmin/errors/cell',
				'value'		=> $count,
				'state'		=> $count === 0 ? 'ok' : 'warn',
				'address'	=> \Nino\AdminAddress::of( 'sysadmin', [], self::TAB ),
				'perm'		=> self::perm(),
			] ];
		}
	}
}

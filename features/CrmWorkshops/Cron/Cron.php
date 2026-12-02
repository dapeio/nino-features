<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Cron		Whether the cron job of the outbox of the kernel runs, and the entry of the crontab that does it. A round mail to the people of an event is a wave of mails of the kind OWNER, which the outbox delivers
	 *						at a pace of MailQueue::OWNER_BURST at once and one for each MailQueue::OWNER_GAP seconds - 20 a minute for a cron job that runs every minute: 200 mails need ten runs, 500 need twenty-five. Without a cron
	 *						job a request of the site delivers a few mails after its response and never more than the pace allows, so that a wave of a site that is not visited waits for the next visitor.
	 *
	 *						The command of the outbox notes the second of each of its runs, and \Nino\Mail::cron() answers it: so the state says what is known and no more - never (no run is noted: \Nino\Mail::cron() answers null for a command that has not run and for a project with no folder to note it in), unread (the note is there and no second can be read from it - its owner or its mode keeps this process out, or it holds no number - which \Nino\Mail::cronUnreadable() tells from a note that was never written: the cron job may run, and the file is what to look at), ahead (the note lies ahead of the clock: it was set back or the note is from a machine with another clock, and no age can be told), stalled (the last run is older than \Nino\Mail::CRON_STALE seconds: it stayed away) or running (the last run is not older than that) - and says it of an outbox that holds no
	 *						mail as well as of one that does. A run says nothing of the mails: what waits, what was given up on and whether a file of the outbox cannot be read are facts beside the state, never the state - a
	 *						mail that waits for its next try after a failure is no sign of a missing cron job, and a cron job that runs is no sign that every mail was delivered. The dashboard of the kernel says nothing of a note that lies ahead of the clock and gives it no tolerance; neither does this: a note that lies ahead at all is ahead, never a run that is fresh. The entry is the one the manual of the kernel gives, made of what the
	 *						kernel knows of this installation: the path of the command below the kernel that is running, the directories the entry point of the site defines (NINO_PRIVATE_DIR and the others, where it defines them), and the
	 *						PHP of the command line - the binary that runs this request where this request is the command line, else the word php with the sentence that the path is the hoster's to check: under php-fpm or Apache
	 *						PHP_BINARY is the binary of the web server and no command line, and the directory of the PHP of this build (PHP_BINDIR) may hold a php that another version has taken the name of. A crontab reads
	 *						a percent sign as a line feed, so every one in the entry is written \% ; a path with a control character in it (a line feed, a carriage return, a null byte) or a backslash cannot be written in one line of a
	 *						crontab so that every cron reads it the same - a backslash before a percent sign is read as a backslash and a line feed by some, as a percent sign by others - and then no entry is given, only the word that says why.
	 *
	 *	@package						Dape/Nino
	 */
	class Cron {

		/**	The states of the cron job as the page tells them	*/
		public const array STATES = [ 'never', 'unread', 'ahead', 'stalled', 'running' ];

		/**	The command of the outbox below the root of the kernel	*/
		public const string COMMAND = '_nino/Nino/MailQueue/deliver.php';

		/**	The names of the directories an entry point of the site may define, which the command is given the same value of from the environment	*/
		public const array DIRECTORIES = [ 'NINO_PRIVATE_DIR', 'NINO_CONFIG_DIR', 'NINO_APP_DIR', 'NINO_FEATURES_DIR' ];

		/**
		 *	What the cron job and the outbox look like at the time of the call
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (one of STATES), last (the minute of the last run, 'Y-m-d H:i', or null for never), stale (minutes a run may be old and still count as one), waiting, failed, unreadable (true where a file of the outbox cannot be read: what is counted is what could be read), oldest (the minute, 'Y-m-d H:i', or null), pace (mails a minute the outbox delivers of the owner's), minutes (how long the mails that wait need at that pace, at the most: the others that wait are not of the owner)
		 */
		public static function state( array &$appData ): array {

			$counts = \Nino\Mail::queued( $appData );
			$pace = intdiv( 60, max( 1, \Nino\MailQueue::OWNER_GAP ) );
			$waiting = (int) $counts['waiting'];
			$oldest = is_string( $counts['oldest'] ) === true ? $counts['oldest'] : null;
			$last = \Nino\Mail::cron( $appData );
			$state = match( true ) {
				$last === null => \Nino\Mail::cronUnreadable( $appData ) === true ? 'unread' : 'never',
				$last > \Nino\MailQueue::now( $appData ) => 'ahead',
				\Nino\MailQueue::now( $appData ) - $last > \Nino\Mail::CRON_STALE => 'stalled',
				default => 'running',
			};

			return [
				'state'			=> $state,
				'last'			=> $last === null ? null : date( 'Y-m-d H:i', $last ),
				'stale'			=> intdiv( \Nino\Mail::CRON_STALE, 60 ),
				'waiting'		=> $waiting,
				'failed'		=> (int) $counts['failed'],
				'unreadable'	=> $counts['unreadable'] === true,
				'oldest'		=> $oldest,
				'pace'			=> $pace,
				'minutes'		=> (int) ceil( $waiting / $pace ),
			];
		}

		/**
		 *	The entry of the crontab for the outbox of this installation
		 *
		 *	@param		array 		&$appData
		 *	@param		string|null	$sapi				The way PHP runs this request; PHP_SAPI where left out (a test says another)
		 *	@param		string|null	$binary			The binary that runs this request; PHP_BINARY where left out
		 *
		 *	@return 	array											line (the entry, one line; null where a path holds a control character or a backslash), problem (control for that, else null), command (the path of deliver.php), binary (what stands for php in the line), sure (whether the binary is the command line's: true only where this request is the command line), version (the major and minor version of this PHP), directories (name => value of those the entry point defines)
		 */
		public static function entry( array &$appData, ?string $sapi = null, ?string $binary = null ): array {

			$sapi = $sapi ?? PHP_SAPI;
			$binary = $binary ?? PHP_BINARY;
			$command = self::command();
			$sure = $sapi === 'cli' && $binary !== '' && str_contains( $binary, "\0" ) === false;
			$php = $sure === true ? $binary : 'php';
			$directories = [];

			foreach( self::DIRECTORIES as $name )
				if( defined( $name ) === true && is_string( constant( $name ) ) === true && constant( $name ) !== '' )
					$directories[$name] = (string) constant( $name );

			$environment = '';
			$control = preg_match( '/[\x00-\x1F\x7F\\\\]/', implode( " ", array_merge( [ $php, $command ], $directories ) ) ) === 1;

			foreach( $directories as $name => $value )
				$environment .= $name. '='. escapeshellarg( $value ). ' ';

			return [
				// A percent sign is a line feed to a crontab, whatever the quotes round it: it is written \%
				'line'				=> $control === true ? null : str_replace( '%', '\\%', '* * * * * '. $environment. self::quoted( $php ). ' '. self::quoted( $command ) ),
				'problem'			=> $control === true ? 'control' : null,
				'command'			=> $command,
				'binary'			=> $php,
				'sure'				=> $sure,
				'version'			=> PHP_MAJOR_VERSION. '.'. PHP_MINOR_VERSION,
				'directories'	=> $directories,
			];
		}

		/**
		 *	The path of the command of the outbox: the file that sits beside the class of the outbox of the kernel that is running, so that it is the path of this installation and never a guess from a name
		 *
		 *	@return 	string
		 */
		private static function command(): string {

			$file = ( new \ReflectionClass( \Nino\MailQueue::class ) )->getFileName();

			return $file === false ? self::COMMAND : dirname( $file ). '/deliver.php';
		}

		/**
		 *	A word of the line, quoted for a shell where it needs it: what is only letters, digits and path signs stays as it is
		 *
		 *	@param		string		$value
		 *
		 *	@return 	string
		 */
		private static function quoted( string $value ): string {

			return preg_match( '~^[A-Za-z0-9_./-]+$~D', $value ) === 1 ? $value : escapeshellarg( $value );
		}
	}
}

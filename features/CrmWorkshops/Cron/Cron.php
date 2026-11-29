<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Cron		Whether the outbox of the kernel is delivered regularly, and the entry of the crontab that does it. A round mail to the people of an event is a wave of mails of the kind OWNER, which the outbox delivers
	 *						at a pace of MailQueue::OWNER_BURST at once and one for each MailQueue::OWNER_GAP seconds - 20 a minute for a cron job that runs every minute: 200 mails need ten runs, 500 need twenty-five. Without a cron
	 *						job a request of the site delivers a few mails after its response and never more than the pace allows, so that a wave of a site that is not visited waits for the next visitor.
	 *
	 *						What the kernel says in public of its outbox is \Nino\Mail::queued() - how many mails wait, how many were given up on, the minute the oldest that waits was queued - and nothing of the last run of a
	 *						command: nothing says that a cron job ran. So the line claims what it knows and no more. It says stalled only for a mail that waits longer than any mail can wait that is delivered by a cron job and
	 *						tried again at the intervals of the kernel (MailQueue::BACKOFF) at the pace - a mail that waits for its next try after a failure is no sign of a missing cron job. It says unknown for every other
	 *						outbox that holds mails - mails wait, and whether anything delivers them cannot be told from here, as little as that nothing does - and for a clock that stands before the minute the oldest mail was
	 *						queued (set back: no age can be told). Where nothing waits there is nothing to judge (quiet) - an empty outbox is what a site with a good cron job and one with none both look like. Nothing here says
	 *						ok. The entry is the one the manual of the kernel gives, made of what the
	 *						kernel knows of this installation: the path of the command below the kernel that is running, the directories the entry point of the site defines (NINO_PRIVATE_DIR and the others, where it defines them), and the
	 *						PHP of the command line - the binary that runs this request where this request is the command line, else the word php with the sentence that the path is the hoster's to check: under php-fpm or Apache
	 *						PHP_BINARY is the binary of the web server and no command line, and the directory of the PHP of this build (PHP_BINDIR) may hold a php that another version has taken the name of. A crontab reads
	 *						a percent sign as a line feed, so every one in the entry is written \% ; a path with a control character in it (a line feed, a carriage return, a null byte) or a backslash cannot be written in one line of a
	 *						crontab so that every cron reads it the same - a backslash before a percent sign is read as a backslash and a line feed by some, as a percent sign by others - and then no entry is given, only the word that says why.
	 *
	 *	@package						Dape/Nino
	 */
	class Cron {

		/**	The states of the outbox as the page tells them	*/
		public const array STATES = [ 'quiet', 'unknown', 'stalled', 'failed', 'unreadable' ];

		/**	How long the oldest mail that waits may be older than the pace and the tries need, in seconds, before the outbox counts as not delivered: a run that is late, a request that finds the mail due	*/
		public const int GRACE = 300;

		/**	The command of the outbox below the root of the kernel	*/
		public const string COMMAND = '_nino/Nino/MailQueue/deliver.php';

		/**	The names of the directories an entry point of the site may define, which the command is given the same value of from the environment	*/
		public const array DIRECTORIES = [ 'NINO_PRIVATE_DIR', 'NINO_CONFIG_DIR', 'NINO_APP_DIR', 'NINO_FEATURES_DIR' ];

		/**
		 *	What the outbox looks like now
		 *
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state (one of STATES), waiting, failed, oldest (the minute, 'Y-m-d H:i', or null), age (seconds the oldest has waited, null for none or for a clock that stands before it), clock (true where it does), pace (mails a minute the outbox delivers of the owner's), minutes (how long the mails that wait need at that pace, at the most: the others that wait are not of the owner)
		 */
		public static function state( array &$appData ): array {

			$counts = \Nino\Mail::queued( $appData );
			$pace = intdiv( 60, max( 1, \Nino\MailQueue::OWNER_GAP ) );
			$waiting = (int) $counts['waiting'];
			$oldest = is_string( $counts['oldest'] ) === true ? $counts['oldest'] : null;
			$queued = $oldest === null ? false : strtotime( $oldest );
			$now = \Nino\MailQueue::now( $appData );

			// The minute is cut to the minute: a mail queued at 10:00:59 is 'queued' at 10:00, so a clock that is a minute before it is still the same minute
			$clock = $queued !== false && $queued > $now + 60;
			$age = $queued === false || $clock === true ? null : max( 0, $now - $queued );
			$minutes = (int) ceil( $waiting / $pace );
			$longest = (int) array_sum( \Nino\MailQueue::BACKOFF ) + $minutes * 60 + self::GRACE + 60;
			$state = match( true ) {
				$counts['unreadable'] === true => 'unreadable',
				$waiting === 0 => (int) $counts['failed'] > 0 ? 'failed' : 'quiet',
				$age !== null && $age > $longest => 'stalled',
				default => 'unknown',
			};

			return [ 'state' => $state, 'waiting' => $waiting, 'failed' => (int) $counts['failed'], 'oldest' => $oldest, 'age' => $age, 'clock' => $clock, 'pace' => $pace, 'minutes' => $minutes ];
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

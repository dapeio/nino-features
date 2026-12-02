<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Status		The line of the status of the CRM that this package enters: workshops-mail, whether the cron job of the outbox of the kernel runs, which the round mails to the people of an event need - a wave of 200 mails is
	 *						ten runs of a cron job that runs every minute. It is a hint only (it never keeps the CRM from being whole) and it has no fix - the crontab is the owner's. The kernel notes each run of the command
	 *						of the outbox (see Cron), so the line says what is known: missing where no run is noted, where the last one is ahead of the clock (nothing can be judged) or stayed away and nothing waits, stuck where it stayed away and mails wait, ok where it ran in time - unless mails
	 *						were given up on (failed) or a file of the outbox cannot be read (unreadable): a run is no sign that every mail was delivered. The label and the sentence are the words of the surface in the language of
	 *						the account; the entry of the crontab is on the tab Workshops of the settings.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**	The key of the line	*/
		public const string MAIL = 'workshops-mail';

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state, label, detail and the numbers
		 */
		public static function mail( array &$appData ): array {

			$outbox = Cron::state( $appData );
			$word = static function( string $key, string ...$values ) use ( &$appData ): string { return vsprintf( \Nino\Modules\Crm\Surface\Texts::word( $appData, $key ), $values ); };
			$last = (string) $outbox['last'];
			$stale = (string) $outbox['stale'];
			$sentences = [ match( $outbox['state'] ) {
				'never'		=> $word( 'workshops.cron.never', (string) (int) ceil( 200 / $outbox['pace'] ), (string) $outbox['pace'] ),
				'unread'	=> $word( 'workshops.cron.unread' ),
				'stalled'	=> $word( 'workshops.cron.stalled', $last, $stale ),
				'ahead'		=> $word( 'workshops.cron.ahead', $last ),
				default		=> $word( 'workshops.cron.running', $last, $stale ),
			} ];

			if( $outbox['waiting'] > 0 )
				$sentences[] = $word( 'workshops.cron.waiting', (string) $outbox['waiting'], (string) $outbox['oldest'] );

			// How long the rest needs is told of a cron job that runs: where it does not, the pace says nothing
			if( $outbox['waiting'] > 0 && $outbox['state'] === 'running' )
				$sentences[] = $word( 'workshops.cron.pace', (string) $outbox['pace'], (string) $outbox['minutes'] );

			// What cannot be read is not empty: the counts are those of what could be read
			if( $outbox['waiting'] === 0 && $outbox['state'] === 'running' && $outbox['unreadable'] === false )
				$sentences[] = $word( 'workshops.cron.empty' );

			if( $outbox['failed'] > 0 )
				$sentences[] = $word( 'workshops.cron.failed', (string) $outbox['failed'] );

			if( $outbox['unreadable'] === true )
				$sentences[] = $word( 'workshops.cron.unreadable' );

			$state = match( true ) {
				$outbox['state'] === 'stalled' && $outbox['waiting'] > 0 => 'stuck',
				// A note of the run that cannot be read is a file to look at, not a cron job that is missing
				$outbox['state'] === 'unread' => 'unreadable',
				$outbox['state'] !== 'running' => 'missing',
				$outbox['failed'] > 0 => 'failed',
				$outbox['unreadable'] === true => 'unreadable',
				default => 'ok',
			};

			return [ 'state' => $state, 'label' => $word( 'workshops.cron.label' ), 'detail' => implode( ' ', $sentences ), 'waiting' => $outbox['waiting'], 'failed' => $outbox['failed'] ];
		}
	}
}

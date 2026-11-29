<?php
declare(strict_types=1);

namespace Nino\Modules\CrmWorkshops {

	/**
	 *	Status		The line of the status of the CRM that this package enters: workshops-mail, whether the outbox of the kernel is delivered regularly, which the round mails to the people of an event need - a wave of 200 mails is
	 *						ten runs of a cron job that runs every minute. It is a hint only (it never keeps the CRM from being whole), it has no fix - the crontab is the owner's - and it says what it concludes, not what it knows:
	 *						the kernel tells how many mails wait and when the oldest was queued, and nothing of the last run of a command (see Cron), so the line is never ok. The label and the sentence are the words of the surface in the language of the account;
	 *						the entry of the crontab is on the tab Workshops of the settings.
	 *
	 *	@package						Dape/Nino
	 */
	class Status {

		/**	The key of the line	*/
		public const string MAIL = 'workshops-mail';

		/**	The state of the line by the state of the outbox: the states the surface has a word for - stuck, failed, unreadable and other (nothing is known: an empty outbox, mails that wait with nothing to tell whether they are delivered, a clock that cannot be read against them) - never ok, which nothing here can know	*/
		private const array STATES = [ 'unknown' => 'other', 'stalled' => 'stuck', 'failed' => 'failed', 'unreadable' => 'unreadable', 'quiet' => 'other' ];

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											state, label, detail and the numbers
		 */
		public static function mail( array &$appData ): array {

			$outbox = Cron::state( $appData );
			$word = static function( string $key, string ...$values ) use ( &$appData ): string { return vsprintf( \Nino\Modules\Crm\Surface\Texts::word( $appData, $key ), $values ); };
			$detail = match( $outbox['state'] ) {
				'unknown'		=> $outbox['clock'] === true ? $word( 'workshops.cron.clock', (string) $outbox['oldest'] ) : $word( 'workshops.cron.unknown', (string) $outbox['waiting'], (string) $outbox['oldest'], (string) $outbox['pace'], (string) $outbox['minutes'] ),
				'stalled'		=> $word( 'workshops.cron.stalled', (string) $outbox['waiting'], (string) $outbox['oldest'] ),
				'failed'		=> $word( 'workshops.cron.failed', (string) $outbox['failed'] ),
				'unreadable'	=> $word( 'workshops.cron.unreadable' ),
				default			=> $word( 'workshops.cron.quiet', (string) (int) ceil( 200 / $outbox['pace'] ), (string) $outbox['pace'] ),
			};

			return [ 'state' => self::STATES[$outbox['state']], 'label' => $word( 'workshops.cron.label' ), 'detail' => $detail, 'waiting' => $outbox['waiting'], 'failed' => $outbox['failed'] ];
		}
	}
}

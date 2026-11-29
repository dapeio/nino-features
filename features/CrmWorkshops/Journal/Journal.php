<?php
declare(strict_types=1);
/**
 *	Nino								A compact filesystembased php framework
 *	Modules\CrmWorkshops\Journal	see _nino/Nino/Modules/Modules.php for the
 *											package-level docblock
 *
 *	@package						Dape/Nino
 *	@author							David Perchermeier <mail@dape.io>
 *	@link								https://github.com/dapeio/nino
 */
namespace Nino\Modules\CrmWorkshops {


	/**
	 *	Nino							A compact filesystembased php framework
	 *	Journal						What a sign-up leaves with the client in the CRM, written after the step has been kept in the database: a line of the logbook of the client for each thing that happened to the sign-up. The
	 *										kinds are the package's (KINDS, entered with Logbook::addKinds()) and the lines carry no sentence: the surface says each in its own words, in the language of the person who reads - a word
	 *										of the surface for each thing that happened (logbook.<what>) with the title of the event and its day, which are the values of the line (data) as they were when it was written.
	 *
	 *										A line is written for: signed up (confirmed or waiting), added by the owner, moved up (by itself or by the owner), cancelled (by the participant or by the owner), attended (ticked off, or taken
	 *										back), joined on the day, and a message to the person (one for each mail handed to the outbox). Its reference is the uid of the registration. None is written for a sign-up that has no client, none
	 *										where the step failed (the callers write after it has been kept), and a line that cannot be written is the CRM's warning and no failure of the step.
	 *
	 *	@package					Dape/Nino
	 *	@author						David Perchermeier <mail@dape.io>
	 *	@link							https://github.com/dapeio/nino
	 */
	class Journal {

		// The thing that happened and the kind of the line: the kinds are entered with the core, the thing is the word the surface says it in
		public const array WHAT = [
			'signed-up-confirmed' => 'signed-up', 'signed-up-waiting' => 'signed-up', 'signed-up' => 'signed-up',
			'added-confirmed' => 'added', 'added-waiting' => 'added', 'added' => 'added',
			'moved-auto' => 'moved-up', 'moved-owner' => 'moved-up',
			'cancelled-participant' => 'cancelled', 'cancelled-owner' => 'cancelled',
			'attended' => 'attended', 'attended-undone' => 'attended-undone',
			'onsite' => 'checked-in',
			'message' => 'message',
		];

		/**
		 *	The kinds of the lines the package writes
		 *
		 *	@return 	array
		 */
		public static function kinds(): array {

			return array_values( array_unique( array_values( self::WHAT ) ) );
		}

		/**
		 *	Write the line of the logbook for something that happened to a sign-up
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$what					A key of WHAT
		 *	@param		array 		$event				uid, title and starts_at
		 *	@param		array 		$registration	uid and client_id
		 *	@param		string		$by						The address of the account, visitor or system
		 *	@param		int|null	$at						The moment, in seconds; now where left out
		 *	@param		array 		$more					Small values beside the event in the data of the line (a message names its subject)
		 *
		 *	@return 	bool											Whether the line was written
		 */
		public static function say( array &$appData, string $what, array $event, array $registration, string $by, ?int $at = null, array $more = [] ): bool {

			$client = $registration['client_id'] ?? null;

			if( is_int( $client ) === false || isset( self::WHAT[$what] ) === false )
				return false;

			$data = [ 'what' => $what, 'event' => (string) ( $event['uid'] ?? '' ), 'title' => Persons::line( (string) ( $event['title'] ?? '' ) ), 'day' => self::day( $event ) ] + $more;
			$entry = [ 'source' => \Nino\Modules\CrmWorkshops::KEY, 'kind' => self::WHAT[$what], 'client_id' => $client, 'ref' => (string) $registration['uid'], 'by' => Persons::line( $by ) === '' ? 'system' : Persons::line( $by ), 'data' => $data ];

			if( $at !== null )
				$entry['at'] = gmdate( 'Y-m-d\TH:i:s\Z', $at );

			$written = \Nino\Modules\Crm\Logbook::add( $appData, $entry );

			// A refusal of the logbook for what it is given is a warning (a database that refuses has said so itself, in the core's own warning); the step goes on
			if( is_string( $written ) === true && $written !== 'write' )
				trigger_error( 'Workshops: the logbook of the CRM refused the line '. $what. ' of the sign-up '. (string) $registration['uid']. ' ('. $written. ')', E_USER_WARNING );

			return is_array( $written );
		}

		/**
		 *	Write the line of the logbook for a message that went to a person: the subject with the title of the event; the reference is the uid of the sign-up (a person gets several messages, so no line is
		 *	looked up before it is written - the row of the message that was open is what keeps it to one)
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$event				uid, title and starts_at
		 *	@param		array 		$message			uid and subject
		 *	@param		array 		$registration	uid and client_id
		 *	@param		string		$by						The account that sent it
		 *	@param		int|null	$at
		 *
		 *	@return 	bool											Whether the line was written
		 */
		public static function message( array &$appData, array $event, array $message, array $registration, string $by, ?int $at = null ): bool {

			return self::say( $appData, 'message', $event, $registration, $by, $at, [ 'subject' => Persons::line( (string) $message['subject'] ), 'message' => (string) $message['uid'] ] );
		}

		/**
		 *	The day of an event as a sentence of the logbook writes it: 2026-11-20; '' for an event with no day. The surface writes it in the form of its language
		 *
		 *	@param		array 		$event
		 *
		 *	@return 	string
		 */
		public static function day( array $event ): string {

			$made = is_string( $event['starts_at'] ?? null ) === true ? \DateTimeImmutable::createFromFormat( '!Y-m-d', substr( $event['starts_at'], 0, 10 ) ) : false;

			return $made === false ? '' : $made->format( 'Y-m-d' );
		}
	}
}

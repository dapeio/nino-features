<?php
declare(strict_types=1);

namespace Nino\Modules\CrmDocuments {

	/**
	 *	CrmDocuments\Clock		The one place the package asks what day it is: the day of a new document, the latest day of a payment, the year that is current - and so the year that is over -, the overdue and the expired, the months of the
	 *											figures, the time a document is finalised at. A suite gives the day with the constant NINO_CRM_DOCUMENTS_DAY (Y-m-d), defined before the package is used, so that it does not depend on the calendar and
	 *											a run has one day from its start to its end; in a running site the constant is not there, and nothing else of the package reads the day from anywhere but here.
	 */
	class Clock {

		// The name of the constant a suite defines
		public const string DAY = 'NINO_CRM_DOCUMENTS_DAY';

		/**
		 *	@return 	string										Y-m-d
		 */
		public static function today(): string {

			return self::fixed() ?? date( 'Y-m-d' );
		}

		/**
		 *	@return 	string|null								The day a suite defined; null where none is
		 */
		private static function fixed(): ?string {

			return defined( self::DAY ) === true && is_string( constant( self::DAY ) ) === true && self::valid( constant( self::DAY ) ) === true ? constant( self::DAY ) : null;
		}

		/**
		 *	Whether a text is a day of the calendar, Y-m-d: a clock that is none is not taken, and the package has the clock of the machine
		 *
		 *	@param		string		$day
		 *
		 *	@return 	bool
		 */
		public static function valid( string $day ): bool {

			return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $day, $found ) === 1 && checkdate( (int) $found[2], (int) $found[3], (int) $found[1] ) === true;
		}

		/**
		 *	The day, by the clock of the site, a time of the rows (UTC) falls on: the day the clock calls today at that time. A document finalised at the evening of a zone west of UTC is finalised that day, and not the day of UTC
		 *
		 *	@param		string		$time					Documents::TIME
		 *
		 *	@return 	string										Y-m-d; '' for a time that is none
		 */
		public static function dayOf( string $time ): string {

			if( preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $time ) !== 1 )
				return '';

			try {
				return ( new \DateTimeImmutable( $time, new \DateTimeZone( 'UTC' ) ) )->setTimezone( new \DateTimeZone( date_default_timezone_get() ) )->format( 'Y-m-d' );
			}
			catch( \Exception $e ) {
				return '';
			}
		}

		/**
		 *	@return 	int												The current year
		 */
		public static function year(): int {

			return (int) substr( self::today(), 0, 4 );
		}

		/**
		 *	The time of a write in the format of the rows. It is the time of the machine under every clock: a time is a fact of the machine (the logbook of the core refuses one that is to come), only the days the package decides with
		 *	are the clock's
		 *
		 *	@return 	string										Documents::TIME in UTC
		 */
		public static function time(): string {

			return gmdate( Documents::TIME );
		}
	}
}

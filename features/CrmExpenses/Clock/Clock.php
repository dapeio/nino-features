<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	/**
	 *	Clock		The one place the package asks what day it is: the day of an entry may not lie after tomorrow, a copy of an entry is paid today. A suite gives the day with the constant NINO_CRM_EXPENSES_DAY (Y-m-d), defined before the
	 *						package is used, so that it does not depend on the calendar and a run has one day from its start to its end; in a running site the constant is not there, and nothing else of the package reads the day from anywhere
	 *						but here. The clock of the server is UTC: between 0 and 1 o'clock on the first of January in Germany it still says the 31st of December, which is why an entry may be dated one day ahead.
	 *
	 *	@package						Dape/Nino
	 */
	class Clock {

		/**	The name of the constant a suite defines	*/
		public const string DAY = 'NINO_CRM_EXPENSES_DAY';

		/**
		 *	@return 	string										Y-m-d
		 */
		public static function today(): string {

			return defined( self::DAY ) === true && is_string( constant( self::DAY ) ) === true && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', constant( self::DAY ) ) === 1 ? constant( self::DAY ) : gmdate( 'Y-m-d' );
		}

		/**
		 *	@return 	string										Y-m-d\TH:i:s\Z, UTC: the day of the clock with the time of the server
		 */
		public static function now(): string {

			// One read of the clock of the server where the suite gives no day, so that the day and the time are of one moment
			return defined( self::DAY ) === true && self::today() === constant( self::DAY ) ? self::today(). gmdate( '\TH:i:s\Z' ) : gmdate( 'Y-m-d\TH:i:s\Z' );
		}

		/**
		 *	The day that is the given number of days after another
		 *
		 *	@param		string		$day					Y-m-d
		 *	@param		int				$days
		 *
		 *	@return 	string										Y-m-d
		 */
		public static function after( string $day, int $days ): string {

			return ( new \DateTimeImmutable( $day. ' 00:00:00', new \DateTimeZone( 'UTC' ) ) )->modify( ( $days < 0 ? '' : '+' ). $days. ' days' )->format( 'Y-m-d' );
		}
	}
}

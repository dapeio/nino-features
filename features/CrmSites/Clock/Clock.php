<?php
declare(strict_types=1);

namespace Nino\Modules\CrmSites {

	/**
	 *	Clock		The one place the package asks what day it is: the domains that run out are counted from it. A suite gives the day with the constant NINO_CRM_SITES_DAY (Y-m-d), defined before the package is used, so that it does not
	 *						depend on the calendar and a run has one day from its start to its end; in a running site the constant is not there, and nothing else of the package reads the day from anywhere but here.
	 *
	 *	@package						Dape/Nino
	 */
	class Clock {

		/**	The name of the constant a suite defines	*/
		public const string DAY = 'NINO_CRM_SITES_DAY';

		/**
		 *	@return 	string										Y-m-d
		 */
		public static function today(): string {

			return defined( self::DAY ) === true && is_string( constant( self::DAY ) ) === true && Sites::day( constant( self::DAY ) ) === true ? constant( self::DAY ) : date( 'Y-m-d' );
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

		/**
		 *	How many days a day lies after another: negative for a day before it
		 *
		 *	@param		string		$from					Y-m-d
		 *	@param		string		$to						Y-m-d
		 *
		 *	@return 	int
		 */
		public static function between( string $from, string $to ): int {

			$zone = new \DateTimeZone( 'UTC' );

			return (int) ( new \DateTimeImmutable( $from. ' 00:00:00', $zone ) )->diff( new \DateTimeImmutable( $to. ' 00:00:00', $zone ) )->format( '%r%a' );
		}
	}
}

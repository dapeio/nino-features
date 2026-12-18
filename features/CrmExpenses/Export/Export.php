<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExpenses {

	use Nino\Modules\Crm\Divisions;
	use Nino\Modules\Crm\Surface\Texts;

	/**
	 *	Export		What the card of a tax year hands to the adviser: the journal as a CSV and the overview as a PDF. For an account that has the permission of the CRM AND the one of the package - the figures are the finances of the owner, so that the permission of the package is needed to read them as it
	 *						is to write: 401 for nobody, 403 for an account that lacks either; every answer, a file or a refusal, is not stored by anything that is shared and is not read as another type (Cache-Control private, no-store, X-Content-Type-Options nosniff), and the log of the workbench gets one line
	 *						that counts - "Exported the income statement of 2026 as a csv" - and names no number and no amount. The request writes nothing to the database: it reads the ledger of the year (Ledger::year()) and answers.
	 *
	 *						GET /crm/euer/2026.csv		the journal of the year (Journal): EUER-2026-journal.csv, text/csv, an attachment
	 *						GET /crm/euer/2026.pdf		the overview of the year (Overview): EUER-2026-uebersicht.pdf, an attachment; only where the package of the PDF is on, else 404 with a sentence
	 *
	 *						The year is four digits, anything else - another name, another ending, a year of five digits - is 404, after the permissions are checked: a visitor learns nothing from the answer. The names of the files have no umlaut (a server without iconv). The route is not shared with
	 *						the other hosts of the project (Hosts::share() is not called) and answers where /crm does, also while the site is under maintenance for visitors ('maintenance' => false: a signed-in account is let through anyway, and a visitor is told 401).
	 *						A database that cannot be read is 503 and no file. The same bytes are answered for the same rows (the journal has no time in it, the overview has the day of the clock).
	 *
	 *	@package						Dape/Nino
	 */
	class Export {

		/**	The route of the exports	*/
		public const string ROUTE = '/crm/euer/';

		/**
		 *	GET /crm/euer/<year>.csv and .pdf
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *
		 *	@return 	void
		 */
		public static function callback( array &$appData, array &$request ): void {

			if( \Nino\Auth::getCurrentUser( $appData ) === false ) {
				self::answer( $request, 401, Texts::word( $appData, 'exp.out-session' ) );

				return;
			}

			if( \Nino\Auth::checkPermission( $appData, \Nino\Modules\Crm::MANAGE_PERM ) !== true || \Nino\Auth::checkPermission( $appData, \Nino\Modules\CrmExpenses::PERM ) !== true ) {
				self::answer( $request, 403, Texts::word( $appData, 'error.forbidden' ) );

				return;
			}

			$uri = (string) ( $request['/nino/http/request']['uri'] ?? '' );
			$name = str_starts_with( $uri, self::ROUTE ) === true ? substr( $uri, strlen( self::ROUTE ) ) : '';

			if( preg_match( '/^([0-9]{4})\.(csv|pdf)$/D', $name, $found ) !== 1 ) {
				self::answer( $request, 404, Texts::word( $appData, 'exp.out-unknown' ) );

				return;
			}

			$year = (int) $found[1];

			try {
				if( $found[2] === 'csv' )
					self::sendCsv( $appData, $request, $year );
				else
					self::sendPdf( $appData, $request, $year );
			}
			catch( \PDOException $e ) {
				self::answer( $request, 503, Texts::word( $appData, 'error.crm_database' ) );
			}
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		int				$year
		 *
		 *	@return 	void
		 */
		private static function sendCsv( array &$appData, array &$request, int $year ): void {

			// The titles of the divisions are the ones of the native language of the site: the file is for the books of the adviser, whatever language the person who asked reads
			$divisions = array_column( Divisions::list( $appData, \Nino\Locales::getNativeLocale( $appData ) ), 'title', 'key' );

			\Nino\Http::download( $request, Journal::csv( Ledger::year( $appData, $year ), Texts::all( $appData ), $divisions ), 'EUER-'. $year. '-journal.csv', 'text/csv; charset=utf-8' );

			\Nino\Modules\Crm\Api::record( $appData, 'Exported the EÜR of '. $year. ' as a csv' );
		}

		/**
		 *	@param		array 		&$appData
		 *	@param		array 		&$request
		 *	@param		int				$year
		 *
		 *	@return 	void
		 */
		private static function sendPdf( array &$appData, array &$request, int $year ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'pdf' ) === false ) {
				self::answer( $request, 404, Texts::word( $appData, 'exp.out-pdf-off' ) );

				return;
			}

			\Nino\Http::download( $request, Overview::pdf( $appData, $year ), 'EUER-'. $year. '-uebersicht.pdf', 'application/pdf' );

			\Nino\Modules\Crm\Api::record( $appData, 'Exported the EÜR of '. $year. ' as a pdf' );
		}

		/**
		 *	A plain-text answer that is no file, with the headers of the route
		 *
		 *	@param		array 		&$request
		 *	@param		int				$status
		 *	@param		string		$body
		 *
		 *	@return 	void
		 */
		private static function answer( array &$request, int $status, string $body ): void {

			$request['/nino/http/response']['statusCode'] = $status;
			$request['/nino/http/response']['body'] = $body;
			$request['/nino/http/response']['raw'] = true;
			$request['/nino/http/response']['header']['Content-Type'] = 'text/plain; charset=utf-8';
			$request['/nino/http/response']['header']['Cache-Control'] = 'private, no-store';
			$request['/nino/http/response']['header']['X-Content-Type-Options'] = 'nosniff';
		}
	}
}

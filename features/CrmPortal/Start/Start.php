<?php
declare(strict_types=1);

namespace Nino\Modules\CrmPortal {

	use Nino\Modules\Crm\Format;
	use Nino\Modules\Crm\Projects as Core;

	/**
	 *	Start		The shortcode [crm-portal-start] of the start page of the portal. The page opens with the greeting (Greeting), a card of its own, and then "What is up for you": a row of key figures over a grid of cards, two columns of half the
	 *							width each from 768px and one column under it, every card of a row as high as the highest of the row. A card stands only where it has a row, in this order: what the client has to do (the point action; one row for each case, the
	 *							tone of the success), what came in since the visit before this one (the point fresh, by Fresh; no card at the first visit), the cards the packages entered (the point card, by rank), and the card of the projects of the client,
	 *							the newest ones with the way to all of them where there are more than SHORT. Over the cards stands a row of key figures, each tile a link: the tiles the packages entered (the point tile, by rank); the row stands only where one
	 *							tile is one that stands alone, and a tile that has nothing in it is left out. Where nothing applies it is one sentence. The portal draws no figure and no card of a package it does not know: what a package says is asked
	 *							in a try, and an entry that cannot say is left out with a warning, the page is drawn. Every value that is said as data - a title, a count, an address - enters the markup escaped; what a card or a tile draws is the markup of
	 *							the package that entered it.
	 *
	 *							The rows of the card of what is to do and of what is new carry plain text: a title, an address of the portal, and where they say it a line under the title, a text at the right, a pill and whether the pill says it is important
	 *							or new. The data a package reads once for the page is in $context['packages'][ key ] (the point gather). Nothing here is stored or sent. A visitor and a member of no client get nothing.
	 *
	 *	@package						Dape/Nino
	 */
	class Start {

		/**	The most rows a card lists before the line "and n more", and the most projects the card of the projects lists	*/
		public const int ROWS = 5;

		/**
		 *	[crm-portal-start]
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$args
		 *
		 *	@return 	string
		 */
		public static function doStart( array &$appData, array $args ): string {

			$who = Accounts::actor( $appData );

			if( $who === null )
				return '';

			[ $client, $member ] = $who;
			$context = Slots::context( $appData, $client, $member, 'start' );
			$cards = [];

			$action = self::rows( $appData, Slots::asked( $appData, 'action', 'rows', $context ) );

			if( $action !== [] )
				$cards[] = [ 'name' => 'action', 'icon' => 'circle-check', 'title' => View::text( $appData, '/feature/crm-portal/start/title-action' ), 'tone' => ' crm-card--action', 'content' => self::list( $appData, array_slice( $action, 0, self::ROWS ) ). ( count( $action ) > self::ROWS ? self::more( $appData, count( $action ) - self::ROWS, $action[self::ROWS]['href'] ) : '' ) ];

			$fresh = self::fresh( $appData, $client );

			if( $fresh !== [] )
				$cards[] = [ 'name' => 'fresh', 'icon' => 'sparkles', 'title' => View::text( $appData, '/feature/crm-portal/start/title-fresh' ), 'tone' => '', 'content' => self::list( $appData, $fresh ) ];

			foreach( Slots::list( $appData, 'card' ) as $entry ) {

				try {
					$content = call_user_func_array( $entry['content'], [ &$appData, &$context ] );
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: a card of the start page ('. $entry['key']. ') could not be drawn ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
					continue;
				}

				if( is_string( $content ) === false ) {
					trigger_error( 'CrmPortal: a card of the start page ('. $entry['key']. ') answered no text', E_USER_WARNING );
					continue;
				}

				if( trim( $content ) !== '' )
					$cards[] = [ 'name' => (string) $entry['key'], 'icon' => (string) $entry['icon'], 'title' => View::text( $appData, (string) $entry['title'] ), 'tone' => ( $entry['accent'] ?? false ) === true ? ' crm-card--action' : '', 'content' => $content ];
			}

			$projects = self::projects( $appData, $client );

			if( $projects !== '' )
				$cards[] = [ 'name' => 'projects', 'icon' => 'folder', 'title' => View::text( $appData, '/feature/crm-portal/start/title-projects' ), 'tone' => '', 'content' => $projects ];

			$html = '';

			foreach( $cards as $card )
				$html .= View::draw( $appData, 'start-card', [ '[[name]]' => View::esc( $card['name'] ), '[[icon]]' => View::icon( $appData, $card['icon'] ), '[[title]]' => $card['title'], '[[tone]]' => $card['tone'], '[[content]]' => $card['content'] ] );

			$kpis = self::figures( $appData, $context );

			// The row of key figures says what waits; with it and without a card the section has no grid, and with neither it says that nothing is up. The greeting opens the page
			return Greeting::card( $appData, $client, $member ). App::note( $appData ). View::draw( $appData, 'start', [
				'[[classes]]'	=> \Nino\Feature::classes( $args ),
				'[[kpis]]'		=> $kpis,
				'[[grid]]'		=> $html === '' && $kpis !== '' ? '' : View::draw( $appData, 'start-grid', [ '[[cards]]' => $html !== '' ? $html : View::draw( $appData, 'start-nothing' ) ] ),
			] );
		}

		/**
		 *	The rows an entry says, as the card draws them: what has no title or no address of the portal is left out with a warning
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$asked				As Slots::asked() has it
		 *
		 *	@return 	array											A list of title, href (not escaped), meta, extra, pill and whether it is important or new
		 */
		private static function rows( array &$appData, array $asked ): array {

			$rows = [];

			foreach( $asked as $one ) {

				$row = $one['row'];

				if( is_array( $row ) === false || is_string( $row['title'] ?? null ) === false || trim( $row['title'] ) === '' || is_string( $row['href'] ?? null ) === false || Host::local( $row['href'] ) === false ) {
					trigger_error( 'CrmPortal: a row of the start page ('. $one['key']. ') has no title or no address of the portal', E_USER_WARNING );
					continue;
				}

				foreach( [ 'meta', 'extra', 'pill' ] as $name )
					if( isset( $row[$name] ) === true && is_string( $row[$name] ) === false ) {
						trigger_error( 'CrmPortal: a row of the start page ('. $one['key']. ') has a '. $name. ' that is no text', E_USER_WARNING );
						continue 2;
					}

				$rows[] = [ 'title' => $row['title'], 'href' => $row['href'], 'meta' => (string) ( $row['meta'] ?? '' ), 'extra' => (string) ( $row['extra'] ?? '' ), 'pill' => (string) ( $row['pill'] ?? '' ), 'important' => ( $row['important'] ?? false ) === true, 'new' => ( $row['new'] ?? false ) === true ];
			}

			return $rows;
		}

		/**
		 *	The rows of the card of what came in since the visit before this one: a row for each entry of the point fresh that has more than nothing; none at the first visit, which has no mark
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	array											Rows as rows() has them
		 */
		private static function fresh( array &$appData, array $client ): array {

			$rows = [];

			foreach( Fresh::counts( $appData, $client ) as $news ) {

				$address = $news['href'] === '' ? View::address( $appData, Pages::HOME ) : $news['href'];

				if( Host::local( $address ) === false )
					continue;

				$rows[] = [ 'title' => View::plain( $appData, $news['words'][$news['count'] === 1 ? 'one' : 'many'], [ '{count}' => (string) $news['count'] ] ), 'href' => $address, 'meta' => '', 'extra' => '', 'pill' => '', 'important' => false, 'new' => false ];
			}

			return $rows;
		}

		/**
		 *	A list of rows
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$rows					As rows() has them
		 *
		 *	@return 	string
		 */
		private static function list( array &$appData, array $rows ): string {

			$html = [];

			foreach( $rows as $row )
				$html[] = self::row( $appData, $row );

			return View::draw( $appData, 'start-list', [ '[[rows]]' => implode( "\n\t\t\t\t", $html ) ] );
		}

		/**
		 *	One row of a card: the title, what stands beside it, the line under it
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$row					As rows() has it
		 *
		 *	@return 	string
		 */
		public static function row( array &$appData, array $row ): string {

			$pills = '';

			if( $row['pill'] !== '' )
				$pills .= View::draw( $appData, 'start-pill', [ '[[tone]]' => $row['important'] === true ? 'danger' : 'info', '[[word]]' => View::esc( $row['pill'] ) ] );

			if( $row['new'] === true )
				$pills .= View::draw( $appData, 'start-pill', [ '[[tone]]' => 'success', '[[word]]' => View::text( $appData, '/feature/crm-portal/start/pill-new' ) ] );

			return View::draw( $appData, 'start-row', [
				'[[href]]'		=> View::esc( $row['href'] ),
				'[[title]]'		=> View::esc( $row['title'] ),
				'[[pills]]'		=> $pills,
				'[[extra]]'		=> $row['extra'] === '' ? '' : View::draw( $appData, 'start-extra', [ '[[extra]]' => View::esc( $row['extra'] ) ] ),
				'[[meta]]'		=> View::esc( $row['meta'] ),
			] );
		}

		/**
		 *	The line "and n more" under a card that lists only the first rows
		 *
		 *	@param		array 		&$appData
		 *	@param		int				$more					How many rows are left out
		 *	@param		string		$href					Not escaped
		 *
		 *	@return 	string
		 */
		private static function more( array &$appData, int $more, string $href ): string {

			return View::draw( $appData, 'start-more', [ '[[href]]' => View::esc( $href ), '[[text]]' => View::text( $appData, '/feature/crm-portal/start/action-more', [ '{count}' => (string) $more ] ) ] );
		}

		/**
		 *	The card of the projects: the newest ones of the client, a row each, with the way to all of them where there are more
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$client
		 *
		 *	@return 	string										'' where the client has no project
		 */
		private static function projects( array &$appData, array $client ): string {

			$projects = Projects::ranked( $appData, $client );

			if( $projects === [] )
				return '';

			$rows = [];

			foreach( array_slice( $projects, 0, self::ROWS ) as $project ) {

				$day = Format::day( (string) $project['started'], \Nino\Locales::getCurrentLocale( $appData ) );
				$state = $project['done'] === true ? '' : View::text( $appData, '/feature/crm-portal/projects/state-open' );
				$address = Projects::address( $appData, (string) $project['id'] );

				if( $address === '' )
					continue;

				$rows[] = [ 'title' => str_replace( "\0", '', (string) $project['title'] ), 'href' => $address, 'meta' => Core::label( (string) $project['id'] ), 'extra' => $day, 'pill' => '', 'important' => false, 'new' => false ];
			}

			return $rows === [] ? '' : self::list( $appData, $rows ). ( count( $projects ) > self::ROWS && View::address( $appData, Pages::PROJECTS ) !== '' ? View::draw( $appData, 'start-projects', [ '[[href]]' => View::esc( View::address( $appData, Pages::PROJECTS ) ) ] ) : '' );
		}

		/**
		 *	The row of key figures: the tiles the packages entered, each a link. Nothing where no tile is one that stands alone (a figure that is no more than a date makes no row, a client with nothing to do reads no row of zeros); a tile that has nothing in it
		 *	is left out
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		&$context
		 *
		 *	@return 	string										Markup, '' for no row
		 */
		private static function figures( array &$appData, array &$context ): string {

			$tiles = [];
			$alone = false;

			foreach( Slots::list( $appData, 'tile' ) as $entry ) {

				try {
					$tile = call_user_func_array( $entry['tile'], [ &$appData, &$context ] );
				}
				catch( \Throwable $e ) {

					if( Slots::rethrows( $e ) === true )
						throw $e;

					trigger_error( 'CrmPortal: a tile of the start page ('. $entry['key']. ') could not be told ('. strtok( get_class( $e ), "\0" ). ')', E_USER_WARNING );
					continue;
				}

				if( $tile === null )
					continue;

				if( is_array( $tile ) === false || is_string( $tile['href'] ?? null ) === false || Host::local( $tile['href'] ) === false || is_string( $tile['value'] ?? null ) === false || trim( $tile['value'] ) === '' || is_string( $tile['sub'] ?? '' ) === false ) {
					trigger_error( 'CrmPortal: a tile of the start page ('. $entry['key']. ') answered no address and no figure', E_USER_WARNING );
					continue;
				}

				$tiles[] = [ 'name' => (string) $entry['key'], 'label' => (string) $entry['label'], 'href' => $tile['href'], 'value' => $tile['value'], 'sub' => (string) ( $tile['sub'] ?? '' ), 'warn' => ( $tile['warn'] ?? false ) === true ];
				$alone = $alone === true || ( $entry['solo'] ?? true ) === true;
			}

			if( $tiles === [] || $alone === false )
				return '';

			$html = '';

			foreach( $tiles as $tile )
				$html .= View::draw( $appData, 'start-kpi', [ '[[name]]' => View::esc( $tile['name'] ), '[[label]]' => View::text( $appData, $tile['label'] ), '[[href]]' => View::esc( $tile['href'] ), '[[tone]]' => $tile['warn'] === true ? ' crm-kpi--warn' : '', '[[value]]' => View::esc( $tile['value'] ), '[[sub]]' => View::esc( $tile['sub'] ) ] );

			return View::draw( $appData, 'start-kpis', [ '[[tiles]]' => $html ] );
		}
	}
}

<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\CrmPortal\Host;
	use Nino\Modules\CrmPortal\View;

	/**
	 *	Card		One exercise as the portal shows it, in a card: the title, the text the owner gave this assignment, the description, the media and - for an assignment that is ticked off - the form that marks it as done and takes the mark back. The one set of parts
	 *						(the templates of the project below /templates/crm-exercises-portal) that every view of the portal draws an exercise with; the view decides which assignment it shows and what it knows of it (Portal::read()), the card draws.
	 *
	 *						WHAT THE CARD IS GIVEN (the argument shown of draw()): item (the assignment: id, text, mode), exercise (title and description), field (the field of the model of the type that the description is kept in, which says how it is written out), media
	 *						(the media of the exercise as Portal::media() has them, in the owner's order), done (whether the account has marked the assignment), state (a state of Done::STATES the page was reached with, or '') and files (whether the files of the media can be told
	 *						of: readable, or unreadable where Files cannot be read at the moment) - and, where a view asks for it, level (the level of the heading of the card, 2 by default: the calendar draws its cards below the heading of the day), mark (the day of the mark the form of the card
	 *						gives, '' for the mark of the assignment as a whole) and back (the show, from and at the form sends along, which lead the post back to the calendar's page; none for the list).
	 *
	 *						EVERY VALUE THAT IS TYPED - the title, the description, the text of the assignment, the label and the address of a medium, the name of a file - enters the markup in ONE pass and as the characters it is: the parts are filled by View::draw(), whose last step is one
	 *						strtr(), and a value is escaped before it is a token (View::esc(); \Nino\Html::fieldValue() for the description and the text of the owner, which write out their line breaks too). What a part has put in is read by nobody, so a bracket, a tag or a shortcode in a value
	 *						is text on the page and in nothing else.
	 *
	 *						THE MEDIA. The images stand in a grid, each a link to the file and an <img> with loading=lazy and its size where the row has one, so that the page does not jump. A film and a sound have their player (controls, preload none) and, always, the link that saves
	 *						the file: not every browser plays every kind (mov, flac, aiff, ogg), and nothing is converted. A pdf and a link are a list; a link opens in a new tab with rel noopener noreferrer and is never embedded, and an address that is no https address of the rules of a link
	 *						(Media::url()) is shown as text. A medium whose file Files carries as gone, or does not know, says so in a sentence in place of the player and the link: the address of the file is not offered, since the route would answer 404. The bytes are the route's
	 *						(Download::FILE, Access::may()); this class names the address and decides nothing of who may have the file.
	 *
	 *	@package						Dape/Nino
	 */
	class Card {

		/**
		 *	The card of one assignment
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$shown				As the class says
		 *
		 *	@return 	string
		 */
		public static function draw( array &$appData, array $shown ): string {

			$item = $shown['item'];
			$anchor = Portal::ANCHOR. (string) $item['id'];
			$done = $shown['done'] === true;
			$text = (string) $item['text'];
			$description = (string) $shown['exercise']['description'];
			$level = max( 2, min( 5, (int) ( $shown['level'] ?? 2 ) ) );

			return View::draw( $appData, 'card', [
				'[[state]]'				=> $done === true ? ' crm-ex__card--done' : '',
				'[[level]]'				=> (string) $level,
				'[[anchor]]'			=> View::esc( $anchor ),
				'[[item]]'				=> View::esc( (string) $item['id'] ),
				'[[title]]'				=> View::esc( (string) $shown['exercise']['title'] ),
				'[[done]]'				=> (string) $item['mode'] === 'check' ? View::draw( $appData, 'done', [ '[[hidden]]' => $done === true ? '' : ' hidden' ], [], Portal::DIRECTORY ) : '',
				'[[notes]]'				=> self::note( $appData, (string) $shown['state'] ),
				'[[text]]'				=> $text === '' ? '' : View::draw( $appData, 'card-text', [ '[[text]]' => \Nino\Html::fieldValue( $text, Portal::PLAIN ) ], [], Portal::DIRECTORY ),
				'[[description]]'	=> trim( $description ) === '' ? '' : View::draw( $appData, 'description', [ '[[description]]' => \Nino\Html::fieldValue( $description, $shown['field'] ) ], [], Portal::DIRECTORY ),
				'[[media]]'				=> self::media( $appData, $shown, $anchor, $level + 1 ),
				'[[form]]'				=> (string) $item['mode'] === 'check' ? self::form( $appData, $item, $done, (string) ( $shown['mark'] ?? '' ), (array) ( $shown['back'] ?? [] ) ) : '',
			], [], Portal::DIRECTORY );
		}

		/**
		 *	The sentence a post has left on the page: said in the card of the assignment, where the visitor is taken back to
		 *
		 *	@param		array 		&$appData
		 *	@param		string		$state
		 *
		 *	@return 	string										'' where there is none
		 */
		private static function note( array &$appData, string $state ): string {

			if( in_array( $state, Done::STATES, true ) === false )
				return '';

			$good = in_array( $state, [ 'done', 'undone' ], true );

			return View::note( $appData, $good === true ? 'success' : 'warning', $good === true ? 'circle-check' : 'triangle-alert', View::text( $appData, Portal::WORDS. 'portal/state-'. $state ), 'crm-ex__note' );
		}

		/**
		 *	The form of an assignment that is ticked off: a button of its own in a form of its own, with the token of the session - the same hidden field in every form of the page - and the state that the post asks for, which the word of the button says
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$item
		 *	@param		bool			$done
		 *	@param		string		$day					The day of the mark the post gives or takes back, '' for the mark of the assignment as a whole
		 *	@param		array 		$back					The fields that lead the post back to the page of a calendar: show, from and at; none for the list
		 *
		 *	@return 	string
		 */
		private static function form( array &$appData, array $item, bool $done, string $day, array $back ): string {

			$fields = '';

			foreach( $back as $name => $value )
				$fields .= View::draw( $appData, 'form-back', [ '[[name]]' => View::esc( (string) $name ), '[[value]]' => View::esc( (string) $value ) ], [], Portal::DIRECTORY );

			return View::draw( $appData, 'form', [
				'[[action]]'	=> View::esc( Host::href( $appData, Done::ROUTE ) ),
				'[[item]]'		=> View::esc( (string) $item['id'] ),
				'[[day]]'			=> View::esc( $day ),
				'[[back]]'		=> $fields,
				'[[on]]'			=> $done === true ? '0' : '1',
				'[[tone]]'		=> $done === true ? 'crm-btn--secondary' : 'crm-btn--primary',
				'[[hide-open]]'	=> $done === true ? ' hidden' : '',
				'[[hide-done]]'	=> $done === true ? '' : ' hidden',
				'[[label]]'		=> View::text( $appData, Portal::WORDS. 'portal/'. ( $done === true ? 'take-back' : 'mark-done' ) ),
			], [], Portal::DIRECTORY );
		}

		/**
		 *	The media of the exercise: the grid of the images, then the list of the rest in the owner's order
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$shown
		 *	@param		string		$anchor				The id of the card
		 *	@param		int				$level				The level of the heading of the section
		 *
		 *	@return 	string										'' where the exercise has no medium
		 */
		private static function media( array &$appData, array $shown, string $anchor, int $level ): string {

			$images = '';
			$files = '';
			$unreadable = false;

			foreach( $shown['media'] as $medium ) {

				// The link to a page has no file and needs none; a file that cannot be told of is said once, apart
				if( (string) $medium['file'] !== '' && $shown['files'] === false ) {
					$unreadable = true;

					continue;
				}

				if( $medium['kind'] === 'image' && $medium['state'] === 'ok' )
					$images .= self::image( $appData, $medium );
				else
					$files .= self::file( $appData, $medium );
			}

			if( $images === '' && $files === '' && $unreadable === false )
				return '';

			return View::draw( $appData, 'media', [
				'[[anchor]]'	=> View::esc( $anchor ),
				'[[level]]'		=> (string) $level,
				'[[notes]]'		=> $unreadable === true ? View::note( $appData, 'warning', 'triangle-alert', View::text( $appData, Portal::WORDS. 'portal/files-unreadable' ), 'crm-ex__note' ) : '',
				'[[images]]'	=> $images === '' ? '' : View::draw( $appData, 'images', [ '[[items]]' => $images ], [], Portal::DIRECTORY ),
				'[[files]]'		=> $files === '' ? '' : View::draw( $appData, 'files', [ '[[items]]' => $files ], [], Portal::DIRECTORY ),
			], [], Portal::DIRECTORY );
		}

		/**
		 *	One image of the grid
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$medium
		 *
		 *	@return 	string
		 */
		private static function image( array &$appData, array $medium ): string {

			$size = (int) $medium['width'] > 0 && (int) $medium['height'] > 0 ? ' width="'. (int) $medium['width']. '" height="'. (int) $medium['height']. '"' : '';

			return View::draw( $appData, 'image', [
				'[[href]]'	=> View::esc( Host::href( $appData, Download::FILE. (string) $medium['id'] ) ),
				'[[label]]'	=> View::esc( self::label( $medium ) ),
				'[[size]]'	=> $size,
			], [], Portal::DIRECTORY );
		}

		/**
		 *	One line of the list of the files: a film, a sound, a pdf, a link - or the sentence that the file is not there any more
		 *
		 *	@param		array 		&$appData
		 *	@param		array 		$medium
		 *
		 *	@return 	string
		 */
		private static function file( array &$appData, array $medium ): string {

			$label = View::esc( self::label( $medium ) );

			if( $medium['kind'] === 'link' ) {

				// An address that is no address a link may have is no link: it stays text, which nobody can follow
				if( Media::url( $medium['url'] )['problem'] !== '' )
					return View::draw( $appData, 'link-text', [ '[[label]]' => $label ], [], Portal::DIRECTORY );

				return View::draw( $appData, 'link', [ '[[href]]' => View::esc( (string) $medium['url'] ), '[[label]]' => $label, '[[name]]' => View::text( $appData, Portal::WORDS. 'portal/open-new-tab', [ '{label}' => self::label( $medium ) ] ) ], [], Portal::DIRECTORY );
			}

			if( $medium['state'] !== 'ok' )
				return View::draw( $appData, 'gone', [ '[[label]]' => $label ], [], Portal::DIRECTORY );

			$href = View::esc( Host::href( $appData, Download::FILE. (string) $medium['id'] ) );
			$download = View::draw( $appData, 'download', [ '[[href]]' => View::esc( Host::href( $appData, Download::FILE. (string) $medium['id'] ) ). '?download=1' ], [], Portal::DIRECTORY );

			// A kind that has no part of its own is drawn as the pdf is, a link to the file and the link that saves it
			return View::draw( $appData, in_array( $medium['kind'], [ 'video', 'audio' ], true ) === true ? (string) $medium['kind'] : 'pdf', [ '[[href]]' => $href, '[[label]]' => $label, '[[name]]' => View::text( $appData, Portal::WORDS. 'portal/open-new-tab', [ '{label}' => self::label( $medium ) ] ), '[[download]]' => $download ], [], Portal::DIRECTORY );
		}

		/**
		 *	What a medium is called: its label, else the name of its file, else the address of a link
		 *
		 *	@param		array 		$medium
		 *
		 *	@return 	string										Not escaped
		 */
		private static function label( array $medium ): string {

			foreach( [ 'label', 'name', 'url' ] as $field )
				if( trim( (string) $medium[$field] ) !== '' )
					return (string) $medium[$field];

			return '';
		}
	}
}

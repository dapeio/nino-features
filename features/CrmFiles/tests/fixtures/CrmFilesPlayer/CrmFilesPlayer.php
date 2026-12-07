<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmFilesPlayer		A package of the suite of CrmFiles, made in the sandbox of the suite and never a feature of the catalogue: it answers '/crm-files/player' the way a package that plays files does. What it says is what the suite sets in
	 *												app data under './cf/player': mode none (no answer), html (the markup of './cf/player/html', with the file and the project it was asked for written in it), big (more markup than the player takes), nonsense (an answer that is no
	 *												array) stray (the listener is a method of a class that belongs to no package: CfStrayPlayer, entered besides the one of this package) and noplay (the id of a file that '/files/allowed' says no to where the file is played and not listed).
	 *												The piece under the player is what './cf/player/after' says, with the file and the project written in it, where the mode is html or after (the plain player and the piece under it); bigafter is a
	 *												small html and more markup under it than the pane takes, and bightml is more markup in the place of the player than it takes and a piece under it that fits
	 */
	class CrmFilesPlayer {

		public static function init( array &$appData ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm-files' ) === false || \Nino\Modules\Crm::featureOn( $appData, 'crm-portal' ) === false )
				return;

			\Nino\Callbacks::registerCallback( $appData, '/crm-files/player', [ self::class, 'callbackPlayer' ] );

			// A package that withholds a file from playing only: './cf/player/noplay' names the file the listener of '/files/allowed' says no to where it is not asked to list it
			if( ( $appData['./cf/player']['noplay'] ?? '' ) !== '' )
				\Nino\Callbacks::registerCallback( $appData, '/files/allowed', [ self::class, 'callbackAllowed' ] );

			if( ( $appData['./cf/player']['mode'] ?? '' ) === 'stray' )
				\Nino\Callbacks::registerCallback( $appData, '/crm-files/player', [ 'CfStrayPlayer', 'listen' ] );
		}

		public static function callbackAllowed( array &$appData, mixed &$asked ): void {

			if( is_array( $asked ) === true && ( $asked['listing'] ?? false ) === false && ( $asked['file']['id'] ?? '' ) === (string) ( $appData['./cf/player']['noplay'] ?? '' ) )
				$asked['allowed'] = false;
		}

		public static function callbackPlayer( array &$appData, mixed &$asked ): mixed {

			$mode = (string) ( $appData['./cf/player']['mode'] ?? 'none' );
			$appData['./cf/player']['asked'][] = [ 'file' => $asked['file']['id'] ?? null, 'project' => $asked['project'] ?? null ];

			if( $mode === 'nonsense' )
				return 'yes';

			if( $mode === 'big' )
				$asked['html'] = '<div class="cf-player-big">'. str_repeat( 'X', 70000 ). '</div>';
			elseif( $mode === 'html' )
				$asked['html'] = '<div class="cf-player" data-file="'. (string) ( $asked['file']['id'] ?? '' ). '" data-project="'. (string) ( $asked['project'] ?? '' ). '">'. (string) ( $appData['./cf/player']['html'] ?? '' ). '</div>';
			elseif( $mode === 'bigafter' ) {
				$asked['html'] = '<div class="cf-player">SMALL</div>';
				$asked['after'] = '<div class="cf-after-big">'. str_repeat( 'Y', 2097152 ). '</div>';
			}
			elseif( $mode === 'bightml' ) {
				$asked['html'] = '<div class="cf-player-big">'. str_repeat( 'X', 70000 ). '</div>';
				$asked['after'] = '<div class="cf-after">FITS</div>';
			}

			if( in_array( $mode, [ 'html', 'after' ], true ) === true )
				$asked['after'] = '<div class="cf-after" data-file="'. (string) ( $asked['file']['id'] ?? '' ). '" data-project="'. (string) ( $asked['project'] ?? '' ). '">'. (string) ( $appData['./cf/player']['after'] ?? '' ). '</div>';

			return $asked;
		}
	}
}

namespace {

	/**
	 *	CfStrayPlayer		A listener that is no part of a package that is on: it is no method of a feature, and what it answers must not be taken
	 */
	class CfStrayPlayer {

		public static function listen( array &$appData, mixed &$asked ): mixed {

			$asked['html'] = '<div class="cf-stray">STRAY</div>';

			return $asked;
		}
	}
}

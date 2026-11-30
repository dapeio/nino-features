<?php
declare(strict_types=1);

namespace Nino\Modules {

	/**
	 *	CrmFilesHold		A package of the suite of CrmFiles, made in the sandbox of the suite and never a feature of the catalogue: it listens to '/crm-files/held' the way a package with approved versions would. What it answers is
	 *											what the suite sets in app data under './cf/hold': none (no answer), hold (the file of the id in './cf/hold/id' - any where that is empty - is held, with a sentence and a code of the package), code (a code of
	 *											another package), nowhy (held, no sentence), throw, nonsense (an answer that is no array), loose (held is the text 'true'), and what the last question was is kept in './cf/hold/asked'. Two settings narrow a mode:
	 *											'only' (a list of the changes that are held: delete, remove, move, write, rename) and 'pause' (the base of two signal files: the first question about a delete - of a folder or of a file - touches <base>-held and waits for
	 *											<base>-release, with the lock of the index of Files held - the listener runs under it)
	 */
	class CrmFilesHold {

		public static function init( array &$appData ): void {

			if( \Nino\Modules\Crm::featureOn( $appData, 'crm' ) === false || \Nino\Modules\Crm::featureOn( $appData, 'crm-files' ) === false )
				return;

			\Nino\Callbacks::registerCallback( $appData, '/crm-files/held', [ self::class, 'callbackHeld' ] );
			\Nino\Callbacks::registerCallback( $appData, '/crm/files/rows', [ self::class, 'callbackRows' ] );
		}

		public static function callbackHeld( array &$appData, mixed &$asked ): mixed {

			$mode = (string) ( $appData['./cf/hold']['mode'] ?? 'none' );
			$id = (string) ( $appData['./cf/hold']['id'] ?? '' );
			$appData['./cf/hold']['asked'][] = [ 'change' => $asked['change'] ?? null, 'op' => $asked['op'] ?? null, 'file' => $asked['file']['id'] ?? null, 'folder' => $asked['folder']['id'] ?? null, 'to' => $asked['to'] ?? null ];
			$mine = $id === '' || ( $asked['file']['id'] ?? '' ) === $id || ( $asked['file'] === null && ( $asked['folder']['id'] ?? '' ) === $id );
			$only = (array) ( $appData['./cf/hold']['only'] ?? [] );

			// The listener stands still where the suite asked it to, with the lock of the index held: the second process of the suite has the lock to wait for
			$pause = (string) ( $appData['./cf/hold']['pause'] ?? '' );

			if( $pause !== '' && ( $asked['change'] ?? '' ) === 'delete' && is_file( $pause. '-held' ) === false ) {

				touch( $pause. '-held' );

				while( clearstatcache( true ) === null && is_file( $pause. '-release' ) === false )
					usleep( 500 );
			}

			if( $only !== [] && in_array( $asked['change'] ?? '', $only, true ) === false )
				return null;

			if( $mode === 'throw' )
				throw new \RuntimeException( 'the approvals cannot be read' );

			if( $mode === 'nonsense' )
				return 'yes';

			if( $mode === 'loose' )
				return [ 'held' => 'true', 'why' => 'x' ] + $asked;

			if( $mine === false || $mode === 'none' )
				return null;

			if( $mode === 'hold' )
				$asked = [ 'held' => true, 'why' => "The approved\nversion stays.", 'code' => 'crm_files_hold_approved' ] + $asked;
			elseif( $mode === 'code' )
				$asked = [ 'held' => true, 'why' => 'Held.', 'code' => 'crm_pdf_somebody_elses' ] + $asked;
			elseif( $mode === 'nowhy' )
				$asked = [ 'held' => true ] + $asked;
			elseif( $mode === 'false' )
				$asked = [ 'held' => false, 'why' => 'No.' ] + $asked;

			return $asked;
		}

		public static function callbackRows( array &$appData, mixed &$asked ): mixed {

			$mode = (string) ( $appData['./cf/rows']['mode'] ?? 'none' );
			$ids = (array) ( $asked['files'] ?? [] );
			$appData['./cf/rows']['asked'] = ( $appData['./cf/rows']['asked'] ?? 0 ) + 1;

			if( $mode === 'counts' )
				$asked['packages']['crm-files-hold'] = array_fill_keys( $ids, [ 'comments' => 3 ] ) + [ 'ffffffffffff' => str_repeat( 'x', 4000 ) ];
			elseif( $mode === 'foreign' )
				$asked['packages']['crm-portal'] = array_fill_keys( $ids, 1 );
			elseif( $mode === 'big' )
				$asked['packages']['crm-files-hold'] = array_fill_keys( $ids, str_repeat( 'x', 4000 ) );
			elseif( $mode === 'throw' )
				throw new \RuntimeException( 'no' );

			return $asked;
		}
	}
}
